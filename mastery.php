<?php
declare(strict_types=1);
/**
 * LMCodes: the book of masters. Six pages, ten lines on each, and at the second line a small convenience that is used here.
 * The rules are in engine/mods/Mastery.php.
 */
global $db, $ir, $userid, $h;
// "The usual" commits crimes: a player with the check switched on passes it first, as on criminal.php
if (($_POST['do'] ?? '') === 'crimes') {
    $macropage = 'mastery.php';
}
require_once('globals.php');
$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_choice('do', ['open', 'sign', 'wear', 'choose', 'crimes', 'train', 'mend', 'calls'], '', $_POST);
    $book = mastery_book($userid);
    $craft = in_str('craft', 8, '', $_POST);
    $desk = ['crimes' => 'crime', 'choose' => 'crime', 'train' => 'iron', 'mend' => 'wheel', 'calls' => 'ear'][$do] ?? '';
    if (!verify_csrf_code('mastery', in_str('verf', 64, '', $_POST)) || $do === '') {
        $said = play_expired();
    } elseif ($do === 'open') {
        $why = mastery_open($userid);
        $said = $why === null ? play_outcome('win', 'Your name is in the book', 'Six pages, all empty. Everything from here on counts.') : play_outcome('info', 'Not today', e($why));
    } elseif ($do === 'sign') {
        $why = mastery_sign($userid, $craft);
        if ($why === null) {
            $rank = mastery_book($userid)['ranks'][$craft];
            $titles = array_values(mastery_titles($craft, $rank));
            $said = play_outcome($rank % 5 === 0 ? 'jackpot' : 'win', MCC_CRAFTS[$craft]['name'] . ', ' . $rank . ' of ' . count(MCC_MASTERY_RANKS), $rank % 2 === 0 ? 'You may call yourself <b>' . e(end($titles)) . '</b>.' . ($rank === MCC_MASTERY_DESK ? ' And there is something new on the page below.' : '') : 'The landlord turns the lamp up while you sign.');
        } else {
            $said = play_outcome('info', 'Not signed', e($why));
        }
    } elseif ($do === 'wear') {
        $why = mastery_wear($userid, in_str('title', 16, '', $_POST));
        $said = $why === null ? play_outcome('win', 'So be it', in_str('title', 16, '', $_POST) === '' ? 'You go by your name, and nothing else.' : 'It is under your name for anybody who looks.') : play_outcome('info', 'Not yours', e($why));
    } elseif (!mastery_can($book, $desk)) {
        $said = play_outcome('info', 'Not on your page', 'That comes with the second line of its craft.');
    } elseif ($do === 'choose') {
        $crime = in_int('crime', 0, $_POST);
        $ok = $db->value('SELECT `crimeID` FROM `crimes` WHERE `crimeID` = ?', [$crime]) !== null;
        $ok && $db->exec('UPDATE `v4_masters` SET `crime` = ? WHERE `userid` = ?', [$crime, $userid]);
        $said = play_outcome('info', $ok ? 'The usual it is' : 'No such crime', $ok ? 'They will know what you want when you walk in.' : '');
    } elseif ($do === 'crimes') {
        page_needs_freedom();
        $r = mastery_crimes($userid, $book['crime']);
        $said = is_string($r) ? play_outcome('info', 'Nothing doing', e($r)) : play_outcome($r['jail'] > 0 ? 'lose' : ($r['won'] > 0 ? 'win' : 'info'), $r['won'] . ' of ' . $r['done'] . ' came off', e($r['end']), ['money' => $r['money'], 'crystals' => $r['crystals'], 'exp' => $r['exp'], 'jail' => $r['jail']]);
    } elseif ($do === 'train') {
        $r = mastery_train($userid);
        $said = is_string($r) ? play_outcome('info', 'Not now', e($r)) : play_outcome('win', 'All of it, three ways', 'You leave by the side door, slowly.', array_map(fn ($n) => round($n, 2), $r));
    } elseif ($do === 'mend') {
        $r = mastery_mend($userid);
        $said = is_string($r) ? play_outcome('info', 'Nothing done', e($r)) : play_outcome('win', $r['cars'] === 1 ? 'One car mended' : $r['cars'] . ' cars mended', 'The mechanic has sent the bill and a spare hubcap. It is not from any of your cars.', ['money' => -$r['money']]);
    } else {
        $r = mastery_calls($userid);
        $said = is_string($r) ? play_outcome('info', 'Nobody to ring', e($r)) : play_outcome('win', $r['jobs'] === 1 ? 'One call, one envelope' : $r['jobs'] . ' calls, ' . $r['jobs'] . ' envelopes', 'You say very little. It saves time.', ['money' => $r['money'], 'exp' => $r['exp']]);
    }
    player_refresh();
}
$book = mastery_book($userid);
$now = progress_all($userid);
$token = request_csrf_code('mastery');
$form = fn (string $inner, array $hidden, string $class = ''): string => play_form('mastery.php', 'mastery', $inner, $hidden, $class, $token);

echo "<h3>The book of masters</h3>{$said}";
if ($book === null) {
    $may = max($now['level'], (int)$ir['level']) >= MCC_MASTERY_LEVEL;
    echo "<p class='lede'>It is kept behind a bar that has no name. Six crafts, ten lines to each. Nobody gets stronger by signing it. They get known.</p>";
    echo $may ? $form("<button class='big'>Open it at an empty page</button><small>Everything you do from that moment counts. What you did to get here is how you got here.</small>", ['do' => 'open'], 'begin')
        : "<p class='needs'>" . ui_icon('lock', 18) . ' It opens at level ' . MCC_MASTERY_LEVEL . '. You are level ' . (int)$ir['level'] . '.</p>';
    echo "<ul class='index'>";
    foreach (MCC_CRAFTS as $c) {
        echo '<li>' . ui_icon($c['icon'], 26) . "<div><b>{$c['name']}</b><small>" . e($c['line']) . "</small></div><p>{$c['desk'][0]}<small>" . e($c['desk'][1]) . '</small></p></li>';
    }
    echo '</ul>';
    $h->endpage();
    exit;
}
$points = mastery_points($book, $now);
$worn = mastery_title($book['title']);
$own = [];
foreach (MCC_CRAFTS as $key => $c) {
    $own += mastery_titles($key, $book['ranks'][$key] ?? 0);
}
echo "<p class='lede'>In your name since " . date('j F Y', $book['opened']) . '.' . ($worn !== '' ? ' You go by <b>' . e($worn) . '</b>.' : '') . '</p>';
if ($own) {
    $opts = "<option value=''>No title</option>";
    foreach ($own as $k => $words) {
        $opts .= "<option value='{$k}'" . ($k === $book['title'] ? ' selected' : '') . '>' . e($words) . '</option>';
    }
    echo $form("<label for='title'>The title on your profile</label><select id='title' name='title'>{$opts}</select><button class='ghost'>Wear it</button>", ['do' => 'wear'], 'wear');
}

/** What a craft's convenience shows: its button, or the thing itself. */
$desk = function (string $key) use ($db, $ir, $userid, $book, $form): string {
    switch ($key) {
        case 'crime':
            $list = $db->all('SELECT `crimeID`, `crimeNAME`, `crimeBRAVE` FROM `crimes` ORDER BY `crimeBRAVE` DESC, `crimeID` DESC');
            $opts = '';
            $brave = 0;
            foreach ($list as $c) {
                $on = (int)$c['crimeID'] === $book['crime'];
                $brave = $on ? (int)$c['crimeBRAVE'] : $brave;
                $opts .= (int)$c['crimeBRAVE'] <= (int)$ir['maxbrave'] || $on ? "<option value='{$c['crimeID']}'" . ($on ? ' selected' : '') . '>' . e(html_entity_decode((string)$c['crimeNAME'], ENT_QUOTES, 'ISO-8859-1')) . ", {$c['crimeBRAVE']} brave</option>" : '';
            }
            $times = $brave > 0 ? min(MCC_MASTERY_CRIMES, intdiv((int)$ir['brave'], $brave)) : 0;
            return ($times > 0 ? $form('<button>The usual, ' . ($times === 1 ? 'once' : "up to {$times} times") . '</button>', ['do' => 'crimes']) : ($brave > 0 ? "<p class='quiet'>Not the brave for it just now.</p>" : ''))
                . $form("<label class='sr' for='usual'>Your usual crime</label><select id='usual' name='crime'>{$opts}</select><button class='ghost'>Make it the usual</button>", ['do' => 'choose'], 'choose');
        case 'iron':
            return $form('<button' . ((int)$ir['energy'] < 3 ? ' disabled' : '') . '>Train all three, ' . (int)$ir['energy'] . ' energy</button>', ['do' => 'train']);
        case 'wheel':
            $cost = array_sum(array_map(motors_repair_cost(...), motors_cars($userid)));
            return $cost > 0 ? $form('<button>Mend everything for ' . money_formatter($cost) . '</button>', ['do' => 'mend']) : "<p class='quiet'>Nothing in the lock-up wants mending.</p>";
        case 'ear':
            $n = (int)$db->value("SELECT COUNT(*) FROM `v4_phone_jobs` WHERE `userid` = ? AND `state` = 'done'", [$userid]);
            return $n > 0 ? $form('<button>Ring round, ' . ($n === 1 ? 'one is' : "{$n} are") . ' waiting</button>', ['do' => 'calls']) : "<p class='quiet'>Nobody is waiting to hear from you. <a href='phone.php'>The phone</a></p>";
        case 'fight':
            $out = '';
            foreach (mastery_form($userid) as $r) {
                $ready = (int)$r['hospital'] === 0 && (int)$r['jail'] === 0;
                $near = (int)$r['location'] === (int)$ir['location'];
                $out .= "<li><a href='viewuser.php?u={$r['userid']}'>" . e((string)$r['username']) . "</a><small>level {$r['level']}, " . ((int)$r['hospital'] > 0 ? 'in hospital' : ((int)$r['jail'] > 0 ? 'in jail' : ($near ? 'here' : 'in ' . e((string)$r['cityname'])))) . '</small>' . ($ready && $near ? "<a class='btn ghost' href='attack.php?ID={$r['userid']}'>Fight</a>" : '') . '</li>';
            }
            return $out !== '' ? "<ul class='card'>{$out}</ul>" : "<p class='quiet'>You have not fought anybody lately.</p>";
        default:
            $at = time();
            $me = travel_me($userid, $at);
            if ($me['trip'] || $me['there']) {
                return "<p class='quiet'>It comes to a city address. Be in one.</p>";
            }
            $cities = travel_cities(false);
            $out = '';
            foreach (array_slice(array_filter(trade_routes(trade_market($userid, $at), $me, $cities, (int)$ir['location'], $me['vehicle'] !== null ? 'own' : 'rail', $at), fn ($r) => $r['why'] === null && $r['profit'] > 0), 0, 3) as $r) {
                $load = implode(', ', array_map(fn ($g) => strtolower(MCC_TRADE_GOODS[$g][0]), array_keys($r['out']['load'])));
                $out .= '<li><b>' . e($cities[$r['city']]['name']) . '</b><small>' . e($load !== '' ? $load . ' out' : 'nothing out') . ', ' . travel_clock($r['seconds']) . ' there and back</small><span>+' . money_formatter($r['profit']) . '</span></li>';
            }
            return ($out !== '' ? "<ul class='card'>{$out}</ul>" : "<p class='quiet'>Nothing pays its way from here this minute.</p>") . "<p><a href='trade.php'>The trading post</a></p>";
    }
};
foreach (MCC_CRAFTS as $key => $c) {
    $signed = $book['ranks'][$key] ?? 0;
    $rank = mastery_rank($points[$key]);
    $next = MCC_MASTERY_RANKS[$rank + 1] ?? null;
    $from = MCC_MASTERY_RANKS[$rank] ?? 0;
    $marks = '';
    foreach (MCC_MASTERY_RANKS as $r => $need) {
        $marks .= "<i class='" . ($r <= $signed ? 'in' : ($r <= $rank ? 'due' : '')) . "'></i>";
    }
    $coming = $c['titles'][intdiv($signed, 2)] ?? null;
    echo "<section class='craft' id='{$key}'><header>" . ui_icon($c['icon'], 30) . "<div><h4>{$c['name']}</h4><p>" . e($c['line']) . "</p></div><div class='marks'><span role='img' aria-label='Signed {$signed} of 10'>{$marks}</span><small>" . number_format($points[$key]) . ($next !== null ? ' of ' . number_format($next) . ' points' : ' points') . '</small></div></header>
<div class="row"><div>' . ($rank > $signed ? $form("<button class='big'>Sign line " . ($signed + 1) . '</button>', ['do' => 'sign', 'craft' => $key]) : ($next !== null ? "<span class='bar' style='--v:" . (int)(($points[$key] - $from) * 100 / ($next - $from)) . "%'><i></i></span>" : ''))
        . ($coming !== null ? "<p class='quiet'>Line " . (2 * (intdiv($signed, 2) + 1)) . ': &ldquo;' . e($coming) . '&rdquo;</p>' : '<p>The page is full.</p>') . "<p class='quiet'>" . mastery_counts($key) . "</p></div><div class='desk'><h5>{$c['desk'][0]}</h5><p>" . e($c['desk'][1]) . '</p>' . (mastery_can($book, $key) ? $desk($key) : "<p class='needs'>" . ui_icon('lock', 16) . ' Yours at the second line</p>') . '</div></div></section>';
}
$h->endpage();
