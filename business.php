<?php
declare(strict_types=1);
/**
 * Engine v4: your companies, from the owner's or the manager's side. The kinds are in engine/mods/FirmKinds.php, the
 * rules in Business.php, what can be posted here in FirmDesk.php and what is drawn in FirmView.php and FirmArt.php.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$say = '';
$now = time();
$do = in_str('do', 12, '', $_POST);
$fresh = $do !== '' && verify_csrf_code('business', in_str('verf', 64, '', $_POST));
$say = $do !== '' && !$fresh ? play_expired() : '';
firm_sweep();
tenders_sweep();
if ($fresh && $do === 'open') {
    $kind = in_str('kind', 10, '', $_POST);
    $r = firm_open($userid, $kind, in_str('name', 40, '', $_POST));
    $say = is_string($r) ? play_outcome('info', 'Not yet', $r) : play_outcome('jackpot', 'It is yours', e($r['name']) . ' is open. It runs itself tonight; everything you can change is below.', ['money' => $r['money']]);
    if (is_array($r)) {
        $_GET['f'] = (string)$r['id'];
    }
}
$mine = firm_mine($userid);
$want = in_int('f', 0, $_POST) ?: in_int('f', 0, $_GET);
$f = array_values(array_filter($mine, fn (array $x): bool => $x['id'] === $want))[0] ?? null;
if ($f === null && $want > 0 && ($post = firm_post_of($userid)) !== null && (int)$post['firm'] === $want) {          // somebody who works there: the same place, from where they stand
    firm_settle($want, 31);
    if ($fresh && $do === 'say') {
        $r = firm_have_say($userid, $want, in_int('n', 0, $_POST), in_str('k', 12, '', $_POST), max(0, in_int('x', 0, $_POST)));
        $say = is_string($r) ? play_outcome('info', 'No', e($r)) : play_outcome('info', 'It is said', e(ucfirst($ir['username'] . ' ' . $r['said'])));
    }
    $post = firm_post_of($userid);
    $place = firm_get($want);
    if ($post !== null && $place !== null) {
        echo firm_staff_page($place, ['userid' => $userid, 'username' => $ir['username'], 'post' => $post['post'], 'wage' => (int)$post['wage'], 'waits' => firm_turn_waits($post)], $say);
        $h->endpage();
        exit;
    }
}
if ($f === null && !isset($_GET['new'])) {
    $f = $mine[0] ?? null;
}
$token = request_csrf_code('business');
$classes = array_column(array_filter($mine, fn (array $x): bool => $x['owner'] === $userid), 'class');

if ($f === null) {
    $level = (int)$ir['level'];
    $pick = in_choice('k', array_keys(MCC_FIRMS), '', $_GET) ?: in_choice('kind', array_keys(MCC_FIRMS), '', $_POST);
    if ($pick === '') {                                          // the biggest thing they could sign for today, or the first rung
        foreach (MCC_FIRMS as $key => $k) {
            if ($pick === '' || ($level >= $k['level'] && !in_array($k['class'], $classes, true) && (int)$ir['money'] >= $k['price'])) {
                $pick = $key;
            }
        }
    }
    $k = MCC_FIRMS[$pick];
    $draw = ['id' => 0, 'kind' => $pick, 'name' => 'Your name here', 'size' => 1, 'wa' => 0, 'wb' => 0, 'state' => 'open', 'pull' => 100, 'wash' => 0, 'st' => firm_state_new($pick)];
    $price = firm_prices();
    $uses = $k['uses'] !== null ? MCC_FIRM_GOODS[$k['uses'][0]] : null;
    $makes = $k['makes'] !== null ? MCC_FIRM_GOODS[$k['makes']] : null;
    $posts = [];
    foreach ($k['posts'] as $p) {
        $posts[] = $p[3] === 1 ? strtolower($p[0]) : "{$p[3]} &times; " . strtolower($p[0]);
    }
    echo '<h3>Go into business</h3>' . $say . "<div class='co-scene'>" . firm_scene($draw, firm_world()[firm_today()]['sky'], art_phase()) . '</div>'
        . "<div class='co-title'><h4>{$k['name']}</h4><p>{$k['line']}</p></div><dl class='facts'><div><dt>to open</dt><dd>" . money_formatter($k['price']) . '</dd></div><div><dt>an ordinary day&#39;s sales</dt><dd>' . money_formatter($k['gross']) . "</dd></div><div><dt>needs</dt><dd>Level {$k['level']}</dd></div></dl>"
        . "<ul class='plain'><li>" . intdiv($k['float'] * 1, 1) . '% of the price is in the till on the first morning.</li><li>' . ($uses !== null ? "Uses {$uses['name']}. " : 'Buys nothing in. ') . ($makes !== null ? 'Makes ' . strtolower($makes['name']) . ', for the city or for other companies.' : '') . '</li><li>Posts: ' . implode(', ', $posts) . '. Hired hands fill them until players do.</li>'
        . '<li>Out of the sales come goods, wages, rent and whatever breaks. ' . ($pick === 'rig' ? 'A rig earns nothing until it strikes, so bring two or three million more.' : 'Left alone it makes a little; looked after it makes a good deal more.') . '</li></ul>';
    if (in_array($k['class'], $classes, true)) {
        echo "<p class='quiet'>You already run " . ($k['class'] === 2 ? 'a giant' : 'a company') . '. You can own one company and one giant.</p>';
    } elseif ($level < $k['level']) {
        echo "<p class='quiet'>You are level {$level}. Nobody will sign the papers before level {$k['level']}.</p>";
    } else {
        echo play_form('business.php', 'business', "<label>What is it called? <input type='text' name='name' maxlength='30' required /></label><button class='big'>Open for " . money_formatter($k['price']) . '</button>', ['do' => 'open', 'kind' => $pick], 'inline opening', $token) . ((int)$ir['money'] < $k['price'] ? "<p class='quiet'>You are carrying " . money_formatter((int)$ir['money']) . '.</p>' : '');
    }
    foreach ([1 => ['Companies', 'You can own one of these.'], 2 => ['Giants', 'And one of these beside it. They take months to build and everybody hears about it.']] as $class => [$title, $text]) {
        echo "<h4>{$title}</h4><p class='quiet'>{$text}</p><ul class='ladder'>";
        foreach (MCC_FIRMS as $key => $x) {
            if ($x['class'] === $class) {
                echo "<li><a href='business.php?new&amp;k={$key}'" . ($key === $pick ? " class='on' aria-current='true'" : '') . "><b>{$x['name']}</b><span>" . money_formatter($x['price']) . '</span><small>' . ($level >= $x['level'] ? 'Open to you' : "Level {$x['level']}") . '</small></a></li>';
            }
        }
        echo '</ul>';
    }
    echo "<p>Or work for somebody else first: <a href='firms.php'>see who is hiring</a>." . ($mine ? " <a href='business.php'>Back to {$mine[0]['name']}</a>" : '') . '</p>';
    $h->endpage();
    exit;
}

// the books are closed up to last night before anything is shown or changed
$id = $f['id'];
$changed = $f['state'] === 'open' && $f['day'] < firm_today() - 1 && firm_settle($id, 31) > 0;
$f = $changed ? firm_get($id) : $f;
$f = rig_catch_up($f);
if ($fresh && $do !== 'open') {
    $say = str_starts_with($do, 'g-') ? group_do($id, $userid, $do, $_POST) : (str_starts_with($do, 'l-') ? line_do($id, $userid, $do, $_POST) : firm_do($id, $userid, $do, $_POST));
    $mine = firm_mine($userid);
    $f = array_values(array_filter($mine, fn (array $x): bool => $x['id'] === $id))[0] ?? null;
    if ($f === null) {
        echo "<h3>Companies</h3>{$say}<p><a class='btn' href='business.php'>" . ($mine ? 'To ' . e($mine[0]['name']) : 'Start something else') . "</a> <a class='btn ghost' href='firms.php'>See who is hiring</a></p>";
        $h->endpage();
        exit;
    }
}
$owner = $f['owner'] === $userid;
if ($f['tended'] < firm_today()) {                               // looking in counts
    $db->exec('UPDATE `v4_firms` SET `tended` = ? WHERE `id` = ? AND `tended` < ?', [firm_today(), $id, firm_today()]);
    $f['tended'] = firm_today();
}
$tabs = array_diff_key(MCC_FIRM_TABS, $f['kind'] === 'rig' ? [] : ['sea' => 1, 'group' => 1]);
$tab = in_choice('t', array_keys($tabs), '', $_POST) ?: in_choice('t', array_keys($tabs), group_of($f) !== null ? 'group' : 'floor', $_GET);
$staff = firm_staff($id, $f['kind']);
$form = fn (string $inner, array $hidden, string $class = ''): string => play_form("business.php?f={$id}&t={$tab}", 'business', $inner, $hidden + ['f' => $id, 'v' => $f['ver'], 't' => $tab], $class, $token);
$c = ['f' => $f, 'owner' => $owner, 'staff' => $staff, 'crew' => firm_crew($f, $staff), 'days' => firm_world(), 'form' => $form];
$n = $db->row("SELECT (SELECT COALESCE(SUM(`amount`), 0) FROM `v4_firm_owed` WHERE `firm` = ?) AS `owed`, (SELECT COUNT(*) FROM `v4_firm_asks` WHERE `firm` = ? AND `side` = 'asks') AS `asks`, (SELECT COUNT(*) FROM `v4_firm_offers` WHERE `firm` = ? AND `state` = 'open') AS `offers`,
    (SELECT COUNT(*) FROM `v4_firm_deals` WHERE `state` = 'open' AND ((`buyer` = ? AND `by_seller` = 1) OR (`seller` = ? AND `by_seller` = 0))) AS `deals`,
    (SELECT COUNT(*) FROM `v4_firm_deals` WHERE `state` = 'open' AND (`buyer` = ? OR `seller` = ?)) AS `papers`, (SELECT COUNT(*) FROM `v4_firm_guards` WHERE `on_firm` = ? AND `until` > ?) AS `guards`", [...array_fill(0, 8, $id), $now]);
$n = array_map('intval', $n);

$k = MCC_FIRMS[$f['kind']];
echo '<h3>' . e($f['name']) . "</h3><p class='lede'>{$k['name']}, size {$f['size']}" . (($line = group_line($f)) !== '' ? ". {$line}" : '') . ($owner ? '' : '. You are the manager') . '</p>';
if (count($mine) > 1 || count($classes) < 2) {
    echo "<nav class='co-mine' aria-label='Your companies'>";
    foreach ($mine as $x) {
        echo "<a href='business.php?f={$x['id']}'" . ($x['id'] === $id ? " class='on' aria-current='page'" : '') . '>' . e($x['name']) . '</a>';
    }
    echo (count($classes) < 2 ? "<a class='more' href='business.php?new'>Open " . (in_array(1, $classes, true) ? 'a giant' : (in_array(2, $classes, true) ? 'a company' : 'your own')) . '</a>' : '') . "<a class='more' href='firms.php'>All companies</a></nav>";
}
echo $say . ($tab === 'floor' ? "<div class='co-scene'>" . firm_scene($f, $c['days'][firm_today()]['sky'], art_phase()) . '</div>' : ($tab === 'group' && group_of($f) !== null ? "<div class='co-scene'>" . group_scene($f, $c['days'][firm_today()]['sky'], art_phase()) . '</div>' : '')) . fv_head($c);
if ($f['was'] !== null && $owner && $tab === 'floor' && $f['ver'] < 12) {
    echo "<p class='note'>" . ui_icon('briefcase') . '<span>Your old business is a company now. Everything you paid for it is here, as size or as money in the till, and it can do a great deal more than fill up.</span></p>';
}
$marks = ['floor' => ($f['st']['event'] ?? null) || (!empty($f['st']['thread']) && empty($f['st']['thread']['done'])) ? 1 : 0, 'crew' => $n['asks'], 'trade' => $owner ? $n['deals'] : 0, 'office' => $owner ? $n['offers'] : 0, 'line' => $owner ? line_waits($f) : 0];
echo "<nav class='tabs' aria-label='Company'>";
foreach ($tabs as $key => $name) {
    echo "<a href='business.php?f={$id}&amp;t={$key}'" . ($key === $tab ? " class='on' aria-current='page'" : '') . ">{$name}" . (!empty($marks[$key]) ? " <b class='mark'>{$marks[$key]}</b>" : '') . '</a>';
}
echo "</nav>" . ($owner && in_array($tab, ['trade', 'line'], true) ? "<p class='note'>" . ui_icon('hammer') . "<span>The city wants things done, and asks for sealed offers. <a href='tenders.php'>See the tenders</a>.</span></p>" : '') . "<div class='co co-{$tab}'>" . match ($tab) {
    'group' => group_tab($c), 'work' => firm_tab_work($c), 'sea' => firm_tab_sea($c), 'crew' => firm_tab_crew($c), 'books' => firm_tab_books($c), 'line' => line_tab($c), 'trade' => firm_tab_trade($c, $n), 'office' => firm_tab_office($c), default => firm_tab_floor($c, $n),
} . '</div>';
$h->endpage();
