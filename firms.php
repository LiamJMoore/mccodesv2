<?php
declare(strict_types=1);
/**
 * Engine v4: the city's companies, from the outside: who is hiring, any one of them up close, and the post you hold.
 * The rules are in engine/mods/Business.php and FirmTrade.php; the trades one by one are in FirmBoard.php, and what a post teaches in FirmLearn.php.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$say = '';
$do = in_str('do', 12, '', $_POST);
if ($do !== '') {
    if (!verify_csrf_code('firms', in_str('verf', 64, '', $_POST))) {
        $say = play_expired();
    } else {
        [$n, $x] = [in_int('n', 0, $_POST), in_int('x', 0, $_POST)];
        [$r, $good] = match ($do) {
            'ask' => [firm_ask($userid, $n, in_str('post', 10, '', $_POST), $x), fn ($r) => play_outcome('win', 'Your name is in', e($r['name']) . ' has it, and will say yes or no. ' . (resident_named($r['name']) ? 'They answer within half an hour.' : 'You will hear.'))],
            'accept' => [firm_accept($userid, $n, $x), fn ($r) => play_outcome('win', 'You start now', $r['post'] . ' at ' . e($r['name']) . ', ' . money_formatter($r['wage']) . ' a day, paid at midnight.')],
            'drop' => [firm_ask_drop($n, $userid) ? [] : 'That has been settled already.', fn ($r) => play_outcome('info', 'Off the list')],
            'leave' => [firm_leave($userid), fn ($r) => play_outcome('info', 'You walked out', e($r['name']) . ($r['money'] > 0 ? ' paid you for the hours of today.' : ' is behind you.'), ['money' => $r['money']])],
            'turn' => [firm_turn_do($userid, $x, in_str('k', 8, '', $_POST), $n), fn ($r) => play_outcome($r['won'] === 0 ? 'lose' : 'win', e($r['title']), e($r['said']) . ($r['learned'] !== '' ? ' You have <b>' . e($r['learned']) . '</b> from it.' : ''))],
            'offer' => [firm_offer($userid, $n, $x), fn ($r) => play_outcome('win', 'The money is on the table', 'It is held for ' . MCC_OFFER_HOURS . ' hours at most. If they say no, or nothing, it comes back to you.', ['money' => $r['money']])],
            'unoffer' => [firm_offer_end($n, $userid) ? [] : 'That offer is gone.', fn ($r) => play_outcome('info', 'Taken back', 'The money is in your pocket again.')],
            default => ['Nobody here knows how to do that.', null],
        };
        $say = is_string($r) ? play_outcome('info', 'No', $r) : $good($r);
    }
}
firm_sweep();
tenders_sweep();
$see = in_int('f', 0, $_GET) ?: in_int('f', 0, $_POST);
$tab = in_choice('t', ['hiring', 'all', 'trades', 'sale', 'post'], 'hiring', $_GET);
$token = request_csrf_code('firms');
$at = $see > 0 ? "firms.php?f={$see}" : "firms.php?t={$tab}";
$form = fn (string $inner, array $hidden, string $class = ''): string => play_form($at, 'firms', $inner, $hidden, $class, $token);

if ($see > 0) {
    $f = firm_get($see);
    if ($f !== null && $f['state'] === 'open' && $f['day'] < firm_today() - 1 && firm_settle($see)) {
        $f = firm_get($see);
    }
    if ($f === null || $f['state'] === 'closed') {
        page_stop('It is gone', 'That company has closed its doors for good.', 'briefcase', 'firms.php', 'See the others');
    }
    $k = MCC_FIRMS[$f['kind']];
    $staff = firm_staff($see, $f['kind']);
    $me = $db->row('SELECT `us`.*, COALESCE(`k`.`skill`, 0) AS `skill`, (SELECT `username` FROM `users` WHERE `userid` = ?) AS `boss`, (SELECT `firm` FROM `v4_firm_staff` WHERE `userid` = `us`.`userid`) AS `works`, (SELECT 1 FROM `v4_follow` WHERE `userid` = `us`.`userid` AND `kind` = \'f\' AND `target` = ?) AS `follows` FROM `userstats` AS `us` LEFT JOIN `v4_firm_skill` AS `k` ON `k`.`userid` = `us`.`userid` AND `k`.`kind` = ? WHERE `us`.`userid` = ?', [$f['owner'], $see, $f['kind'], $userid]);
    $works = (int)$me['works'];
    $between = $db->row('SELECT * FROM `v4_firm_asks` WHERE `firm` = ? AND `userid` = ?', [$see, $userid]);
    echo '<h3>' . e($f['name']) . "</h3>{$say}<div class='co-scene'>" . firm_scene($f, firm_world()[firm_today()]['sky'], art_phase()) . "</div><p class='lede under'>{$k['name']} in " . e(city_name($f['city'])) . ", run by <a href='viewuser.php?u={$f['owner']}'>" . e((string)$me['boss']) . '</a>' . ($f['state'] === 'quiet' ? '. The shutters are down.' : '.') . "</p>
<dl class='facts'><div><dt>size</dt><dd>{$f['size']}</dd></div><div><dt>standing</dt><dd>{$f['stars']}<small> of 10</small></dd></div><div><dt>open for</dt><dd>" . number_format($days = max(1, intdiv(time() - $f['opened'], 86400))) . '<small> ' . ($days === 1 ? 'day' : 'days') . '</small></dd></div>' . ($k['shop'] ? "<div><dt>price</dt><dd>{$f['price']}<small>% of usual</small></dd></div>" : '') . '</dl>';
    if ($f['hiring'] !== '') {
        echo "<p class='card-in-window'>" . e($f['hiring']) . '</p>';
    }
    echo $f['owner'] === $userid ? '' : follow_button('f', $see, $me['follows'] !== null, $me['follows'] !== null ? 'Stop following it' : 'Follow this company');
    if (group_of($f) !== null) {
        echo "<p class='note'>" . ui_icon('star') . '<span>A ' . group_line($f) . '. Residents of the city run it and work there.</span></p>' . group_stars_html(group_of($f));
    }
    echo line_front($f) . tender_front($f['id']);
    $places = firm_places($f['kind'], $f['size']);
    $open = $f['npc'] ? resident_firm_places($f['kind'])[$f['kind']][$see]['posts'] ?? array_fill_keys(array_keys($places), 0) : [];
    if ($f['npc']) {
        echo "<p class='note'>" . ui_icon('users') . '<span>A residents&#39; company: the computer plays the owner. It has room for ' . (($room = min(resident_firm_posts((int)$f['size']), array_sum($places))) === 1 ? 'one player' : "{$room} players") . ', pays by your level, and takes no customers from players&#39; companies.</span></p>';
    }
    echo "<h4>Posts</h4><p class='quiet'>Serve here and you learn the trade. While you hold the post it gives you " . firm_perk($f['kind'], 0) . '% to ' . $k['perk'][1] . '% ' . MCC_FIRM_PERKS[$k['perk'][0]] . ". <a href='firms.php?t=trades&amp;k={$f['kind']}'>All about the trade</a></p><ul class='posts'>";
    $opts = [];
    foreach ($k['posts'] as $key => $p) {
        $here = array_filter($staff, fn (array $s): bool => $s['post'] === $key);
        $free = $f['npc'] ? $open[$key] : max(0, $places[$key] - count($here));
        $q = firm_quality((float)$me[$p[1]], $p[2], (int)$me['skill'], 0, false);
        echo "<li><div class='post'><b>{$p[0]}</b><small>" . ($p[1] === 'IQ' ? 'IQ' : ucfirst($p[1])) . ' suits it. You would be worth ' . fv_quality($q) . '. ' . ($free ? ($free === 1 ? 'One place' : "{$free} places") . ' free; ' . ($f['npc'] ? 'you would get ' . money_formatter(resident_post_wage($f['kind'], $key, (int)$ir['level'])) : 'a hired hand gets ' . money_formatter($p[4])) . ' a day.' : 'Full.') . ' A whole day here teaches you about ' . firm_lesson_words(firm_lesson_for(['IQ' => $me['IQ']] + $ir, $f['kind'], $key, (int)$me['skill']), $p[1]) . '.</small></div>';
        if ($here) {
            echo "<p class='faces'>";
            foreach ($here as $s) {
                echo "<a href='viewuser.php?u={$s['userid']}'>" . art_face_img($s['userid'], 32) . e($s['username']) . '</a>';
            }
            echo '</p>';
        }
        echo '</li>';
        if ($free) {
            $opts[] = [$key, "{$p[0]} (up to " . money_formatter(intdiv($p[4] * MCC_FIRM_WAGE_MAX, 100)) . ')', false];
        }
    }
    echo '</ul>' . ($f['npc'] ? resident_hands_html($f) : '');
    if ($f['owner'] === $userid) {
        echo "<p><a class='btn' href='business.php?f={$see}'>To the floor</a></p>";
    } elseif ($between !== null) {
        echo "<div class='row'><div><b>" . ($between['side'] === 'asks' ? 'You have asked for a post' : 'They have asked you') . "</b><small>{$k['posts'][$between['post']][0]}, " . money_formatter($f['npc'] ? resident_post_wage($f['kind'], $between['post'], (int)$ir['level']) : (int)$between['wage']) . " a day</small></div><div class='acts'>" . ($between['side'] === 'invited' ? $form('<button>Say yes</button>', ['do' => 'accept', 'n' => $between['id'], 'x' => $between['wage'], 'f' => $see]) : '')
            . $form("<button class='ghost'>" . ($between['side'] === 'asks' ? 'Take it back' : 'Say no') . '</button>', ['do' => 'drop', 'n' => $between['id'], 'f' => $see]) . '</div></div>';
    } elseif ($works === $see) {
        echo "<p><a class='btn' href='firms.php?t=post'>Your post here</a></p>";
    } elseif ($f['npc'] && $f['state'] === 'open' && $works === 0) {
        echo resident_firm_ask_html($f, $staff, (int)$ir['level'], $form);
    } elseif ($opts && $f['state'] === 'open' && $works === 0) {
        echo '<h4>Ask for a post</h4>' . $form('<label>Post ' . fv_select('post', $opts, '', 'Post') . "</label><label>Wage a day, $<input type='number' name='x' min='1' value='" . (int)round(array_values($k['posts'])[0][4] * 1.2) . "' inputmode='numeric' /></label><button>Ask</button>", ['do' => 'ask', 'n' => $see, 'f' => $see], 'inline') . "<p class='quiet'>You are paid at midnight, and can leave whenever you like, paid to the hour. It does not touch your city job.</p>";
    } elseif ($works > 0) {
        echo "<p class='quiet'>You have <a href='firms.php?t=post'>a post</a> already. One is all there are hours for.</p>";
    }
    if ($f['ask'] > 0 && $f['owner'] !== $userid) {
        $mine = $db->row("SELECT * FROM `v4_firm_offers` WHERE `firm` = ? AND `buyer` = ? AND `state` = 'open'", [$see, $userid]);
        echo '<h4>For sale</h4><p>They ask ' . money_formatter($f['ask']) . '. What is here cost ' . money_formatter(firm_worth($f)) . ' to build. It comes with its goods and its people, and an empty till.</p>' . ($mine !== null
            ? "<div class='row'><div><b>Your offer: " . money_formatter((int)$mine['amount']) . '</b><small>Held until ' . date('D H:i', (int)$mine['until']) . '</small></div>' . $form("<button class='ghost'>Take it back</button>", ['do' => 'unoffer', 'n' => $mine['id'], 'f' => $see]) . '</div>'
            : $form("<label>Offer $<input type='number' name='x' min='1000' value='{$f['ask']}' inputmode='numeric' /></label><button>Put it on the table</button>", ['do' => 'offer', 'n' => $see, 'f' => $see], 'inline'));
    }
    $h->endpage();
    exit;
}

echo "<h3>Companies</h3>{$say}<p class='lede'>Work in one and be paid each midnight, or <a href='business.php'>run your own</a>. Residents' companies are run by the computer, and hire players too.</p><nav class='tabs' aria-label='Companies'>";
$lists = ['hiring', 'all', 'sale'];                                      // these three are one list, and what was asked of it goes along from one to the next
$kind = in_choice('k', array_keys(MCC_FIRMS), '', $_GET);
$who = folk_asked('who', 'all');
$asked = in_array($tab, $lists, true) ? ($kind !== '' ? "&amp;k={$kind}" : '') . ($who !== 'all' ? "&amp;who={$who}" : '') : '';
foreach (['hiring' => 'Hiring', 'all' => 'All of them', 'trades' => 'The trades', 'sale' => 'For sale', 'post' => 'Your post'] as $key => $name) {
    echo "<a href='firms.php?t={$key}" . (in_array($key, $lists, true) ? $asked : '') . "'" . ($key === $tab ? " class='on' aria-current='page'" : '') . ">{$name}</a>";
}
echo '</nav>';

if ($tab === 'trades') {
    $me = $db->row('SELECT `u`.`userid`, `u`.`level`, `u`.`maxenergy`, `u`.`maxwill`, `us`.`strength`, `us`.`agility`, `us`.`guard`, `us`.`labour`, `us`.`IQ` FROM `users` AS `u` INNER JOIN `userstats` AS `us` ON `us`.`userid` = `u`.`userid` WHERE `u`.`userid` = ?', [$userid]);
    echo $kind === '' ? firm_trades_html($me) : "<p class='tr-back'><a href='firms.php?t=trades'>Every trade</a></p>" . firm_trade_html($kind, $me, max(1, in_int('p', 1, $_GET)));
    $h->endpage();
    exit;
}

if ($tab === 'post') {
    $p = firm_post_of($userid);
    if ($p !== null && firm_settle((int)$p['firm']) > 0) {
        $p = firm_post_of($userid);
    }
    if ($p === null) {
        echo "<p>You have no post. <a href='firms.php'>See who is hiring</a>.</p>";
    } else {
        $k = MCC_FIRMS[$p['kind']];
        $f = firm_get((int)$p['firm']);
        $skill = (int)$p['skill'];
        echo "<div class='co-scene'>" . firm_scene($f, firm_world()[firm_today()]['sky'], art_phase()) . "</div><div class='co-title'><h4>{$k['posts'][$p['post']][0]} at <a href='firms.php?f={$p['firm']}'>" . e($p['name']) . '</a></h4><p>' . ($p['state'] === 'open' ? 'Paid at midnight, whether or not you do anything else here. The longer you serve, the better you are at it.' : 'The shutters are down. Nobody is paid until they open; you may prefer to leave.')
            . (!$f['npc'] ? '' : (!empty($f['st']['down']) ? ' They close for good on ' . firm_date($f['st']['down'], 'l') . ", unless another resident buys the place. <a href='firms.php'>See who else is hiring</a>." : ' They pay by your level, and look at it once a day. Two days without a sign of you and the post goes to somebody else.')) . '</p></div>' . firm_turn_html($p, $f, $ir, $form) . ($f['npc'] ? among_name_work($userid, (int)$p['firm'], (int)$f['city'], (string)$ir['username']) : '') . "
<dl class='facts'><div><dt>a day</dt><dd>" . money_formatter((int)$p['wage']) . '</dd></div><div><dt>earned here</dt><dd>' . money_formatter((int)$p['earned']) . "</dd></div><div><dt>of the trade</dt><dd>{$skill}<small>%</small></dd></div><div><dt>your perk</dt><dd class='word'>" . firm_perk($p['kind'], $skill) . '% ' . MCC_FIRM_PERKS[$k['perk'][0]] . '</dd></div></dl>'
            . '<p>What you learn stays with you: go to another ' . strtolower($k['name']) . ' and you start as good as you left. The perk starts after your first day and grows to ' . $k['perk'][1] . '%.</p>'
            . firm_lesson_html($p, $ir) . ((int)$p['manager'] === $userid ? "<p><a class='btn' href='business.php?f={$p['firm']}'>You are the manager: to the floor</a></p>" : "<p><a class='btn' href='business.php?f={$p['firm']}&amp;t=crew'>" . ui_icon('users') . ' The others</a></p>') . $form("<button class='ghost'>Walk out</button><small class='quiet'>Paid to the hour. They cannot stop you.</small>", ['do' => 'leave'], 'inline');
    }
    $owed = $db->all('SELECT `o`.`amount`, `f`.`name` FROM `v4_firm_owed` AS `o` INNER JOIN `v4_firms` AS `f` ON `f`.`id` = `o`.`firm` WHERE `o`.`userid` = ?', [$userid]);
    foreach ($owed as $o) {
        echo "<p class='note'>" . ui_icon('alert') . '<span>' . e($o['name']) . ' owes you <b>' . money_formatter((int)$o['amount']) . '</b>. It is paid before the owner can take anything out, and whether or not you still work there.</span></p>';
    }
    $asks = $db->all("SELECT `a`.*, `f`.`name`, `f`.`kind`, `f`.`npc` FROM `v4_firm_asks` AS `a` INNER JOIN `v4_firms` AS `f` ON `f`.`id` = `a`.`firm` WHERE `a`.`userid` = ? ORDER BY `a`.`side` DESC, `a`.`at`", [$userid]);
    if ($asks) {
        echo '<h4>On the table</h4>';
        foreach ($asks as $a) {
            echo "<div class='row'><div><b><a href='firms.php?f={$a['firm']}'>" . e($a['name']) . '</a></b><small>' . ($a['side'] === 'asks' ? 'You asked: ' : 'They want you: ') . MCC_FIRMS[$a['kind']]['posts'][$a['post']][0] . ', ' . money_formatter((int)$a['npc'] ? resident_post_wage($a['kind'], $a['post'], (int)$ir['level']) : (int)$a['wage']) . " a day</small></div><div class='acts'>" . ($a['side'] === 'invited' ? $form('<button>Say yes</button>', ['do' => 'accept', 'n' => $a['id'], 'x' => $a['wage']]) : '') . $form("<button class='ghost'>" . ($a['side'] === 'asks' ? 'Take it back' : 'Say no') . '</button>', ['do' => 'drop', 'n' => $a['id']]) . '</div></div>';
        }
    }
    $offers = $db->all("SELECT `o`.*, `f`.`name` FROM `v4_firm_offers` AS `o` INNER JOIN `v4_firms` AS `f` ON `f`.`id` = `o`.`firm` WHERE `o`.`buyer` = ? AND `o`.`state` = 'open'", [$userid]);
    foreach ($offers as $o) {
        echo "<div class='row'><div><b><a href='firms.php?f={$o['firm']}'>" . e($o['name']) . '</a></b><small>Your offer to buy it: ' . money_formatter((int)$o['amount']) . ', held until ' . date('D H:i', (int)$o['until']) . '</small></div>' . $form("<button class='ghost'>Take it back</button>", ['do' => 'unoffer', 'n' => $o['id']]) . '</div>';
    }
    $h->endpage();
    exit;
}

$which = $kind !== '' ? [$kind] : [];
// a player's company with a place free is hiring, whether or not its owner has written a card; one that is full, and has none up, is not
$full = $tab !== 'hiring' || $who === 'residents' ? [] : array_column(array_filter($db->all("SELECT `f`.`id`, `f`.`kind`, `f`.`size`, (SELECT COUNT(*) FROM `v4_firm_staff` AS `s` WHERE `s`.`firm` = `f`.`id`) AS `staff` FROM `v4_firms` AS `f` WHERE `f`.`npc` = 0 AND `f`.`state` = 'open' AND `f`.`hiring` = ''"),
    fn (array $f): bool => array_sum(firm_places($f['kind'], (int)$f['size'])) <= (int)$f['staff']), 'id');
$where = ['players' => '`f`.`npc` = 0 AND ', 'residents' => '`f`.`npc` = 1 AND ', 'all' => ''][$who] . ['hiring' => "(`f`.`hiring` <> '' OR `f`.`npc` = 0) AND ", 'sale' => '`f`.`ask` > 0 AND ', 'all' => ''][$tab] . ($kind !== '' ? '`f`.`kind` = ? AND ' : '')
    . ($full ? '`f`.`id` NOT IN (' . implode(', ', array_map('intval', $full)) . ') AND ' : '');
$pages = max(1, (int)ceil((int)$db->value("SELECT COUNT(*) FROM `v4_firms` AS `f` WHERE {$where} `f`.`state` = 'open'", $which, 0) / 40));
$page = max(1, min($pages, in_int('p', 1, $_GET)));
$rows = $db->all("SELECT `f`.`id`, `f`.`name`, `f`.`kind`, `f`.`size`, `f`.`stars`, `f`.`hiring`, `f`.`ask`, `f`.`city`, `f`.`owner`, `f`.`npc`, `u`.`username`, (SELECT COUNT(*) FROM `v4_firm_staff` AS `s` WHERE `s`.`firm` = `f`.`id`) AS `staff` FROM `v4_firms` AS `f` INNER JOIN `users` AS `u` ON `u`.`userid` = `f`.`owner`
    WHERE {$where} `f`.`state` = 'open' ORDER BY `f`.`npc`, `f`.`stars` DESC, `f`.`pull` DESC, `f`.`id` LIMIT 40 OFFSET " . (40 * ($page - 1)), $which);
$free = fn (array $f): int => max(0, array_sum(firm_places($f['kind'], (int)$f['size'])) - (int)$f['staff']);
$npc = in_array(1, array_map('intval', array_column($rows, 'npc')), true) ? resident_firm_places($kind) : [];
echo "<form method='get' action='firms.php' class='inline kinds'><input type='hidden' name='t' value='{$tab}' /><label>Trade " . fv_select('k', [['', 'Any', false], ...array_map(fn (string $x): array => [$x, MCC_FIRMS[$x]['name'], false], array_keys(MCC_FIRMS))], $kind, 'Trade') . '</label><label>Run by ' . fv_select('who', [['all', 'Anybody', false], ['players', 'Players', false], ['residents', 'Residents', false]], $who, 'Run by') . "</label><button class='ghost'>Show</button></form>";
if (!$rows) {
    echo "<p class='quiet'>" . ($who === 'players' ? "No player's company here just now. <a href='firms.php?t={$tab}'>Look at everybody's</a>, or <a href='business.php'>open one</a>." : ['hiring' => 'Nobody has a card in the window just now. Look at <a href="firms.php?t=all">all of them</a> and ask anyway.', 'sale' => 'Nothing is for sale.', 'all' => 'Nobody has opened one yet. <a href="business.php">Be the first</a>.'][$tab]) . '</p>';
} else {
    $was = null;
    $both = count(array_unique(array_column($rows, 'npc'))) > 1;
    foreach ($rows as $f) {
        if ($was !== (int)$f['npc']) {
            echo ($was === null ? '' : '</ul>') . ($both ? '<h4>Run by ' . ((int)$f['npc'] ? 'residents' : 'players') . '</h4>' : '') . "<ul class='directory'>";
            $was = (int)$f['npc'];
        }
        $k = MCC_FIRMS[$f['kind']];
        $n = $npc[$f['kind']][(int)$f['id']]['free'] ?? $free($f);
        $stats = array_unique(array_map(fn (array $p): string => $p[1] === 'IQ' ? 'IQ' : $p[1], $k['posts']));
        echo "<li><a href='firms.php?f={$f['id']}'><b>" . e($f['name']) . "</b><small>{$k['name']}, size {$f['size']}. " . ((int)$f['npc'] ? e(resident_plain((string)$f['username'])) : e($f['username']) . '&#39;s') . '</small></a>' . ($f['hiring'] !== '' && $tab !== 'sale' ? '<q>' . e($f['hiring']) . '</q>' : ($tab === 'hiring' ? "<small class='quiet'>No card up. Ask anyway.</small>" : '<span></span>'))
            . '<div>' . ($tab === 'sale' ? '<strong>' . money_formatter((int)$f['ask']) . '</strong> <small>asked</small>' : "<strong>{$n}</strong> <small>" . ($n === 1 ? 'place' : 'places') . ' free. Wants ' . implode(', ', $stats) . ((int)$f['npc'] && $n ? '. Pays you up to ' . money_formatter(max(array_map(fn (string $p): int => resident_post_wage($f['kind'], $p, (int)$ir['level']), array_keys($k['posts'])))) . ' a day' : '') . '</small>') . "</div><div><strong>{$f['stars']}</strong><small>of 10</small></div></li>";
    }
    echo '</ul>' . talk_pager($page, $pages, fn (int $n): string => "firms.php?t={$tab}&k={$kind}&who={$who}&p={$n}");
}
$h->endpage();
