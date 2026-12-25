<?php
declare(strict_types=1);
/**
 * LMCodes: the card rooms. Poker for six, the tournaments, the wall, and what the rooms make of you (engine/mods/Tables.php).
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$level = (int)$ir['level'];
$tab = in_choice('t', ['rooms', 'cups', 'call', 'wall', 'name'], 'rooms', $_GET);
$id = in_int('table', 0, $_GET);
$said = '';
$since = 0;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_choice('do', ['sit', 'enter', 'leave', 'topup', 'lend', 'refuse', 'call', 'yes', 'no', 'off', 'chair', 'deal'], '', $_POST);
    $why = null;
    $game = in_int('game', 0, $_POST);
    if (!verify_csrf_code('cardroom', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } elseif ($do === 'sit' || $do === 'enter') {
        $got = $do === 'sit' ? tables_sit($ir, in_str('room', 5, '', $_POST), in_int('buy', 0, $_POST)) : tables_enter($ir, in_str('room', 5, '', $_POST));
        $why = $got['why'] ?? null;
        $id = $got['table'] ?? $id;
    } elseif ($do === 'leave') {
        $why = tables_leave($userid, $id);
        if ($why === null) {
            if (tables_chair_of(tables_get($id)['s'] ?? ['seats' => []], $userid) >= 0) {
                $said = play_outcome('info', 'When this hand is over', 'There is nothing left in it for you to decide. As soon as the pot is paid you are up, and your chips are in your pocket with whatever you win.');
            } else {
                $said = tables_parting(tables_person($userid)) ?: play_outcome('info', 'You get up', 'Your entry is back in your pocket.');
                $id = 0;
            }
        }
    } elseif ($do === 'call') {
        [$ask, $why] = tables_call_named(in_str('names', 400, '', $_POST));
        foreach (array_keys($_POST) as $k) {
            if (preg_match('/^ask(\d{1,10})$/', (string)$k, $m)) {
                $ask[] = (int)$m[1];
            }
        }
        $got = $why === null ? tables_call_make($ir, in_int('starts', 0, $_POST), in_int('fee', 0, $_POST), in_str('list', 5, '', $_POST), $ask) : [];
        $why ??= $got['why'] ?? null;
        if ($why === null) {
            $said = play_outcome('info', 'The word is out', 'A chair is kept for you. You pay when you sit down: the door opens ' . intdiv(MCC_TABLE_CALL['door'], 60) . ' minutes before, and you will be told.');
        }
    } elseif ($do === 'yes' || $do === 'no') {
        $why = tables_call_answer($ir, $game, $do === 'yes');
        if ($why === null) {
            $said = $do === 'yes' ? play_outcome('info', 'A chair is kept for you', 'You will be told when the door opens. You pay when you sit down, and nothing if you do not come.') : play_outcome('info', 'Not this time', 'Your chair goes to somebody else.');
        }
    } elseif ($do === 'off') {
        $why = tables_call_off($ir, $game);
        $said = $why === null ? play_outcome('info', 'Called off', 'Those who said yes have been told. Nobody had paid.') : '';
    } elseif ($do === 'chair') {
        $got = tables_call_sit($ir, $game);
        $why = $got['why'] ?? null;
        $id = $got['table'] ?? $id;
    } elseif ($do === 'deal') {
        $why = tables_call_deal($userid, $id);
    } elseif ($do === 'topup') {
        $why = tables_topup($ir, $id, in_int('amount', 0, $_POST));
    } elseif ($do === 'lend' || $do === 'refuse') {
        $why = tables_marker_answer($ir, in_int('marker', 0, $_POST), $do === 'lend');
        if ($why === null) {
            $said = $do === 'lend' ? play_outcome('info', 'You peel it off the roll', 'They fold it away without counting it. You will hear in a day or three.') : play_outcome('info', 'You say no', 'They nod, slowly, as if writing something down.');
        }
    } else {
        $why = tables_post($userid, $id);
    }
    if ($why !== null) {
        $said = play_outcome('info', 'Nothing doing', $why);
    }
}
$token = tables_token();
$form = fn (string $do, string $inner, array $hidden = [], string $class = '', string $to = 'cardroom.php'): string => play_form($to, 'cardroom', $inner, ['do' => $do] + $hidden, $class, $token);
$markers = function () use ($userid, $form, $id, $tab): string {
    $o = '';
    foreach (tables_markers($userid) as $m) {
        $who = regular((int)$m['regular']);
        if ($m['state'] === 'ask') {
            $to = $id > 0 ? "cardroom.php?table={$id}" : "cardroom.php?t={$tab}";
            $o .= "<section class='cr-marker'>" . tables_face(['k' => 'r', 'id' => (int)$m['regular']], 56) . '<div><p><b>' . e($who['name']) . '</b> has nothing left and has caught your sleeve. &quot;' . e($who['ask'][0]) . '&quot;</p><p class=\'quiet\'>'
                . money_formatter($m['amount']) . ', out of today&#39;s loss limit until it comes back. Most people pay, with a little over. They will remember either answer.</p>'
                . $form('lend', '<button>Lend ' . money_formatter($m['amount']) . '</button>', ['marker' => (int)$m['id']], '', $to) . $form('refuse', "<button class='ghost'>Say no</button>", ['marker' => (int)$m['id']], '', $to) . '</div></section>';
        }
    }
    return $o;
};

// ---- a table ---------------------------------------------------------------------------------------------------------
if ($id > 0) {
    tables_tick($id);
    $t = tables_get($id);
    if ($t === null) {
        page_stop('That table has gone', 'They folded it up and put the chairs on top.', 'cards', 'cardroom.php', 'The card rooms');
    }
    $seat = tables_chair_of($t['s'], $userid);
    $gone = $seat < 0 && $said === '' && !isset($t['s']['cup']) ? tables_parting(tables_person($userid)) : '';
    echo "<div class='cr at-table' data-verf='{$token}'>{$said}{$gone}" . tables_html($t, $seat, tables_mine($t, $seat), 0, $token) . $markers()
        . "<p class='cr-back'><a href='cardroom.php'>The card rooms</a>" . ($seat >= 0 ? '<span class="quiet">Your chair is kept while you look round, but the clock still runs.</span>' : '') . '</p></div>';
    $h->endpage();
    exit;
}

// ---- the rooms -------------------------------------------------------------------------------------------------------
$mine = tables_seats_of($userid);
$me = tables_person($userid);
$today = backroom_today($userid, $level);
$money = (int)($_SERVER['REQUEST_METHOD'] === 'POST' ? $db->value('SELECT `money` FROM `users` WHERE `userid` = ?', [$userid], 0) : $ir['money']);
echo "<div class='cr' data-verf='{$token}'><h3>The card rooms</h3><p class='lede'>Four games under one roof, behind the Back Room. You play the others, not the house.</p><nav class='tabs' aria-label='The card rooms'>";
foreach (['rooms' => 'Rooms', 'cups' => 'Tournaments', 'call' => 'Call a game', 'wall' => 'The wall', 'name' => 'Your name'] as $k => $name) {
    echo "<a href='cardroom.php" . ($k === 'rooms' ? '' : "?t={$k}") . "'" . ($k === $tab ? " class='on' aria-current='page'" : '') . ">{$name}</a>";
}
echo "<a href='crosstown.php'>Crosstown</a></nav>{$said}";
foreach ($mine as $c) {
    echo "<p class='cr-chair'><a class='btn' href='cardroom.php?table={$c['table_id']}'>Back to your chair</a><span>" . tables_title($c['room']) . '. The clock is running.</span></p>';
}
if (!$mine && $said === '') {
    echo tables_parting($me);
}
echo $markers();

if ($tab === 'rooms') {
    $open = [];
    foreach ($db->all("SELECT `id`, `room`, `people`, `state` FROM `v4_tables` WHERE `status` = 'open' AND `people` > 0 AND `room` IN ('k', 'b', 'm', 'v') ORDER BY `people` DESC, `id` LIMIT 24") as $r) {
        $open[$r['room']][] = $r;
    }
    $door = tables_door($ir);
    echo "<div class='cr-house'>";
    foreach (['v', 'm', 'k', 'b'] as $k) {
        $r = MCC_TABLE_ROOMS[$k];
        $tables = $open[$k] ?? [];
        $least = $r['bb'] * MCC_TABLE_LEAST;
        $most = min($r['max'], $today['left'], $money);
        $most -= $most % MCC_BACK_STAKE_STEP;
        echo "<section class='cr-floor f-{$k}'>" . tables_room_art($k) . "<div class='cr-text'><h4>{$r['name']}</h4><p>{$r['text']}</p><p class='cr-stakes'><b>" . money_formatter($r['sb']) . ' / ' . money_formatter($r['bb']) . '</b> blinds, ' . money_formatter($least) . ' to ' . money_formatter($r['max']) . " to sit</p></div><div class='cr-in'>";
        $faces = '';
        if ($tables) {
            foreach (array_slice($tables, 0, 3) as $x) {
                $s = tables_unpack($x['state']);
                $list = [];
                foreach (array_filter($s['seats']) as $p) {
                    if (!$p['gone']) {
                        $faces .= $p['k'] === 'u' || count($tables) === 1 ? tables_face($p, 40) : '';
                        $list[] = $p['k'] === 'u' ? "<a href='viewuser.php?u={$p['id']}'>" . e($p['name']) . '</a>' : e($p['name']);
                    }
                }
                $faces .= '<small>' . implode(', ', array_slice($list, 0, 6)) . ". <a href='cardroom.php?table={$x['id']}'>Watch</a></small>";
            }
        } else {
            $names = [];
            foreach (array_slice(regulars_tonight($k), 0, 4) as $n) {
                $faces .= tables_face(['k' => 'r', 'id' => $n], 40);
                $names[] = e(regular($n)['name']);
            }
            $faces .= '<small>In at this hour: ' . implode(', ', $names) . '. All computer players.</small>';
        }
        echo "<div class='cr-faces'>{$faces}</div>";
        if ($level < $r['level']) {
            echo "<p class='cr-no'>" . ui_icon('lock', 18) . "Level {$r['level']} and up</p>";
        } elseif (array_diff_key($mine, ['final' => 1])) {
            echo "<p class='cr-no'>One chair at a time</p>";
        } elseif ($door !== null) {
            echo "<p class='cr-no'>Not tonight</p>";
        } elseif ($most < $least) {
            echo "<p class='cr-no'>" . ($today['left'] < $least ? 'Past your loss limit for today' : 'You need ' . money_formatter($least) . ' on you') . '</p>';
        } else {
            echo $form('sit', "<label for='buy-{$k}'>Bring</label><input id='buy-{$k}' type='number' name='buy' min='{$least}' max='{$most}' step='" . MCC_BACK_STAKE_STEP . "' value='{$least}' inputmode='numeric' required /><button>Sit down</button>", ['room' => $k], 'cr-sit');
        }
        echo '</div></section>';
    }
    echo '</div>';
    if ($door !== null) {
        echo "<p class='cr-door'>{$door}</p>";
    }
    echo "<section class='cr-rules'><h4>House rules</h4><ul><li>Hold&#39;em, no limit. Two cards each, five on the board, the best five of seven.</li>
    <li>The house keeps " . MCC_TABLE_RAKE[0] . '% of a pot that sees a flop, and never more than ' . MCC_TABLE_RAKE[1] . ' big blinds.</li><li>' . MCC_TABLE_CLOCK[0] / 1000 . ' seconds a move when somebody is waiting on you, ' . MCC_TABLE_CLOCK[1] / 1000 . " when only the house is. Run out and you check if you can, or fold.</li>
    <li>Regulars marked &quot;computer&quot; are played by the game. They see what you would see in their chair and nothing else. Beat them for " . money_formatter(tables_beat($level)) . ' in a day, at your level, and they go home.</li>
    <li>You have ' . money_formatter($today['left']) . ' left of today&#39;s loss limit. It is the same one as in <a href="backroom.php?t=book">the Back Room</a>, and you can lower it there.</li>
    <li>Two people on one device, or one address, are never dealt in together.</li></ul></section>';
} elseif ($tab === 'cups') {
    $week = tables_week();
    $entries = array_column($db->all('SELECT * FROM `v4_table_entries` WHERE `userid` = ? AND `cup` IN (?, ?)', [$userid, date('Y-m-d'), $week['cup']]), null, 'cup');
    $night = $entries[date('Y-m-d')] ?? null;
    $heat = $entries[$week['cup']] ?? null;
    $pay = tables_shares(intdiv(MCC_TABLE_NIGHT['fee'] * MCC_TABLE_SEATS * (100 - MCC_TABLE_HOUSE), 100), MCC_TABLE_NIGHT['pay']);
    $busy = (bool)array_diff_key($mine, ['final' => 1]);
    echo "<div class='cr-cups'><section class='cr-night'><svg viewBox='0 0 300 120' aria-hidden='true'><circle class='moon' cx='232' cy='40' r='24'/><path class='roof' d='M0 120V84h40V60h34v24h30V44h12v40h46V70l22-18 22 18v14h94v36z'/><path class='lit' d='M16 94h10v12H16zM124 94h10v12h-10zM178 78h12v14h-12z'/></svg><h4>The Nightly</h4>
    <p>One table, once a day, whenever you turn up. There are no windows down there, so it is always tonight.</p>
    <dl class='facts'><div><dt>To enter</dt><dd>" . money_formatter(MCC_TABLE_NIGHT['fee']) . '</dd></div><div><dt>First</dt><dd>' . money_formatter($pay[0]) . '</dd></div><div><dt>Second</dt><dd>' . money_formatter($pay[1]) . '</dd></div></dl>';
    if ($night !== null && (int)$night['tries'] > 0) {
        echo "<p class='cr-no'>" . (isset($mine['cup']) && $mine['cup']['room'] === 'night' ? 'You are playing it now.' : ((int)$night['place'] > 0 ? 'You finished ' . [1 => 'first', 'second', 'third', 'fourth', 'fifth', 'sixth'][(int)$night['place']] . ' tonight' . ((int)$night['prize'] > 0 ? ', for ' . money_formatter($night['prize']) : '') . '. There is another tomorrow.' : 'You have played tonight&#39;s.')) . '</p>';
    } else {
        echo $busy ? "<p class='cr-no'>One chair at a time</p>" : $form('enter', "<button class='big'>Take a chair</button><small>About twenty minutes. Regulars fill the empty chairs after " . MCC_TABLE_NIGHT['wait'] . ' seconds.</small>', ['room' => 'night'], '', 'cardroom.php?t=cups');
    }
    $cup = $db->row('SELECT * FROM `v4_table_cups` WHERE `cup` = ?', [$week['cup']]);
    $in = $db->all('SELECT `e`.`userid`, `u`.`username` FROM `v4_table_entries` AS `e` INNER JOIN `users` AS `u` ON `u`.`userid` = `e`.`userid` WHERE `e`.`cup` = ? AND `e`.`won` = 1 ORDER BY `e`.`userid` LIMIT 30', [$week['cup']]);
    echo "</section><section class='cr-sunday'><h4>Sunday</h4><p>Play a heat any time this week. Win it and you have a chair in the final on " . date('l', $week['starts']) . ' at ' . date('H:i', $week['starts']) . ', city time. Come second and your entry comes back.</p>';
    $left = $week['starts'] - time();
    echo "<dl class='facts'><div><dt>A heat</dt><dd>" . money_formatter(MCC_TABLE_WEEK['fee']) . '</dd></div><div><dt>First on Sunday, at least</dt><dd>' . money_formatter(tables_shares(6 * (intdiv(MCC_TABLE_WEEK['fee'] * 6 * (100 - MCC_TABLE_HOUSE), 100) - MCC_TABLE_WEEK['fee']), MCC_TABLE_WEEK['pay'])[0]) . '</dd></div><div><dt>' . ($left > 0 ? 'The final is in' : 'The final') . '</dt><dd>'
        . ($left > 86400 ? intdiv($left, 86400) . ' days' : ($left > 0 ? city_clock($left, true) : (($cup['state'] ?? '') === 'done' ? 'over' : ($cup !== null ? 'on now' : 'none this week')))) . '</dd></div></dl>';
    if ($heat !== null && (int)$heat['won'] === 1) {
        echo "<p class='cr-yes'>" . ui_icon('check', 20) . 'You have a chair on Sunday.</p>';
    } elseif (!$week['open']) {
        echo "<p class='cr-no'>The heats are over. New ones start on Monday.</p>";
    } elseif ((int)($heat['tries'] ?? 0) >= MCC_TABLE_WEEK['tries']) {
        echo "<p class='cr-no'>You have played both your heats this week.</p>";
    } else {
        echo $busy ? "<p class='cr-no'>One chair at a time</p>" : $form('enter', "<button class='big'>Play a heat</button><small>" . (MCC_TABLE_WEEK['tries'] - (int)($heat['tries'] ?? 0)) . ' left this week.</small>', ['room' => 'heat'], '', 'cardroom.php?t=cups');
    }
    echo '<h5>Through to the final</h5>' . ($in ? '<p>' . implode(', ', array_map(fn (array $u): string => "<a href='viewuser.php?u={$u['userid']}'>" . e($u['username']) . '</a>', $in)) . '.</p>' : "<p class='quiet'>Nobody yet. Regulars take the chairs that are left.</p>");
    $past = $db->all("SELECT `cup`, `winner`, `winner_id`, `prize`, `starts` FROM `v4_table_cups` WHERE `state` = 'done' ORDER BY `starts` DESC LIMIT 6");
    if ($past) {
        echo "<h5>Won it</h5><ol class='cr-past'>";
        foreach ($past as $p) {
            echo '<li><span>' . date('j F', (int)$p['starts']) . '</span><b>' . ((int)$p['winner_id'] > 0 ? "<a href='viewuser.php?u={$p['winner_id']}'>" . e($p['winner']) . '</a>' : e($p['winner'])) . '</b>' . money_formatter($p['prize']) . '</li>';
        }
        echo '</ol>';
    }
    echo "</section></div><p class='cr-also'>Rather play people you know, at an hour that suits you? <a href='cardroom.php?t=call'>Call a game</a>.</p>";
} elseif ($tab === 'call') {
    tables_call_tick();
    $calls = tables_calls($userid, (int)$ir['gang']);
    $due = array_filter($calls, fn (array $c): bool => $c['state'] === 'door' && (int)$c['starts'] <= time());
    if ($due) {                                                // the hour has come and nobody has looked at the table yet
        array_map(fn (array $c): bool => tables_tick((int)$c['table_id']), $due);
        $calls = tables_calls($userid, (int)$ir['gang']);
    }
    $here = fn (string $do, string $inner, array $hidden = [], string $class = ''): string => $form($do, $inner, $hidden, $class, 'cardroom.php?t=call');
    $own = (bool)array_filter($calls, fn (array $c): bool => (int)$c['host'] === $userid);
    echo "<div class='cg-list'>" . implode('', array_map(fn (array $c): string => tables_call_html($c, $userid, $level, $here), $calls)) . '</div>';
    echo "<div class='cr-call'>";
    if (!$own) {
        echo "<section class='cc-card'><h4>Call a game</h4><p>Name the hour and who you want to see across the table. You all put in the same, and the last of you still in takes the pot. Regulars fill what chairs are left.</p>"
            . tables_call_form($ir, tables_call_known($userid, (int)$ir['gang']), $here, $_SERVER['REQUEST_METHOD'] === 'POST' && isset($do, $why) && $do === 'call' ? $_POST : []) . '</section>';
    }
    $wall = tables_call_wall(5);
    echo "<aside class='cc-rules'><h4>How it goes</h4><ul><li>Saying yes keeps you a chair and costs nothing. You pay when you sit down, so whoever stays away has paid nothing.</li>
    <li>The door opens " . intdiv(MCC_TABLE_CALL['door'], 60) . ' minutes before. Two minutes before, a chair nobody has come for is anybody&#39;s.</li>
    <li>The pot is what you all put in, less ' . MCC_TABLE_HOUSE . '% for the house. Two of you: the winner has it all. Three or more: ' . MCC_TABLE_CALL['pay'][0] . '% and ' . MCC_TABLE_CALL['pay'][1] . '%.</li>
    <li>Regulars are computer players. Here they pay nothing and win nothing, and it ends when one of you is left, whoever else is at the table.</li>
    <li>If nobody else comes, your money goes back and the regulars play you for nothing.</li>
    <li>One called game a day each, and it counts towards your loss limit. You have ' . money_formatter($today['left']) . ' of that left today.</li></ul>' . ($wall !== '' ? "<h4>Lately</h4>{$wall}" : '') . '</aside></div>';
} elseif ($tab === 'wall') {
    $f = $db->all('SELECT * FROM `v4_table_famous` ORDER BY `id` DESC LIMIT 18');
    $best = $db->all('SELECT `p`.`userid`, `p`.`rep`, `p`.`biggest`, `p`.`nights`, `p`.`cups`, `u`.`username` FROM `v4_table_people` AS `p` INNER JOIN `users` AS `u` ON `u`.`userid` = `p`.`userid` WHERE `p`.`rep` > 0 ORDER BY `p`.`rep` DESC, `p`.`userid` LIMIT 10');
    $plates = tables_call_wall();
    echo ($plates !== '' ? "<section class='cg-wall'><h4>Called games</h4>{$plates}</section>" : '') . "<div class='cr-wall'><div class='wall-pins'>" . ($f ? implode('', array_map('tables_famous_html', $f)) : "<p class='quiet'>Nothing pinned up yet. It takes four of a kind, a straight flush, a great hand beaten, the biggest pot of the week, or a win with seven-two.</p>") . "</div><aside><h4>Names</h4>";
    if ($best) {
        echo "<ol class='cr-names'>";
        foreach ($best as $b) {
            echo '<li>' . art_face_img((int)$b['userid'], 40) . "<span><a href='viewuser.php?u={$b['userid']}'>" . e($b['username']) . '</a><small>' . tables_rep_title((int)$b['rep']) . ((int)$b['cups'] > 0 ? ", {$b['cups']} Sunday" . ((int)$b['cups'] === 1 ? '' : 's') : '') . ((int)$b['nights'] > 0 ? ", {$b['nights']} " . ((int)$b['nights'] === 1 ? 'Nightly' : 'Nightlies') : '') . "</small></span><b>{$b['rep']}</b></li>";
        }
        echo '</ol>';
    } else {
        echo "<p class='quiet'>Nobody has one yet.</p>";
    }
    echo '</aside></div>';
} else {
    $rep = (int)$me['rep'];
    $at = $next = 0;
    foreach (array_keys(MCC_TABLE_TITLES) as $from) {
        if ($rep >= $from) {
            $at = $from;
        } elseif ($next === 0) {
            $next = $from;
        }
    }
    echo "<section class='cr-name'><h4>" . tables_rep_title($rep) . '</h4><p>' . tables_style($me) . '</p>' . ($next > 0 ? "<span class='bar'><i style='--v:" . (int)round(($rep - $at) / ($next - $at) * 100) . "%'></i></span><p class='quiet'>{$rep} of {$next} towards &quot;" . MCC_TABLE_TITLES[$next] . '&quot;.</p>' : '')
        . "<dl class='facts'><div><dt>Hands</dt><dd>" . number_format((int)$me['hands']) . '</dd></div><div><dt>Pots won</dt><dd>' . number_format((int)$me['pots']) . '</dd></div><div><dt>Biggest</dt><dd>' . money_formatter($me['biggest']) . '</dd></div><div><dt>Nightlies won</dt><dd>' . $me['nights'] . '</dd></div><div><dt>Sundays won</dt><dd>' . $me['cups'] . '</dd></div><div><dt>Called games won</dt><dd>' . $me['called'] . "</dd></div></dl>
        <p class='quiet'>Hands played, tournaments and honest dealings add to it. Walking out on a pot takes from it. With " . MCC_TABLE_SIDE . ' the side door is open to you when the street is too hot for the front.</p></section>';
    $ties = $db->all('SELECT * FROM `v4_table_ties` WHERE `userid` = ? ORDER BY `hands` DESC LIMIT 24', [$userid]);
    $owed = array_column(array_filter(tables_markers($userid), fn (array $m): bool => $m['state'] === 'owed'), null, 'regular');
    echo "<section class='cr-book'><h4>What you know about the regulars</h4>";
    if (!$ties) {
        echo "<p class='quiet'>Nothing yet. Sit with somebody for a while and you find out how they play. Sit longer and you find out how they lie.</p>";
    }
    echo '<ul>';
    foreach ($ties as $r) {
        $n = (int)$r['regular'];
        $who = regular($n);
        $net = (int)$r['net'];
        $like = (int)$r['mood'];
        echo '<li>' . tables_face(['k' => 'r', 'id' => $n], 56) . '<div><b>' . e($who['name']) . '</b> <small>' . e($who['job']) . ', computer</small><p>' . ((int)$r['hands'] >= MCC_REG_KNOW[0] || $like >= 5 ? e($who['is']) : 'You have hardly sat with them.') . '</p>'
            . ((int)$r['hands'] >= MCC_REG_KNOW[1] || $like >= 8 ? "<p class='tell'>" . ui_icon('eye', 18) . '<span>' . e($who['tell']) . '</span></p>' : ((int)$r['hands'] >= MCC_REG_KNOW[0] ? "<p class='quiet'>There is something they do. " . (MCC_REG_KNOW[1] - (int)$r['hands']) . ' more hands and you will have it.</p>' : ''))
            . '<p class="cr-net">' . number_format((int)$r['hands']) . ' hands. ' . ($net === 0 ? 'You are level.' : 'You are ' . ($net > 0 ? 'up' : 'down') . ' <b>' . money_formatter(abs($net)) . '</b> on them.') . ($like >= 3 ? ' They like you.' : ($like <= -3 ? ' They do not like you.' : ''))
            . (isset($owed[$n]) ? ' They owe you ' . money_formatter($owed[$n]['amount']) . '.' : '') . ((int)$r['shy_until'] > time() ? ' They are avoiding you.' : '') . '</p></div></li>';
    }
    echo '</ul></section>';
}
echo '</div>';
$h->endpage();
