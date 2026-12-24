<?php
declare(strict_types=1);
/**
 * LMCodes: the Big Blackout, one night the whole city plays at once (engine/mods/Blackout.php).
 * blackout.php?live=1 answers with who is where in the bell that is running, for js/page/blackout.js. ?night=N is one that is over.
 */
global $db, $ir, $userid, $set, $h;
if (isset($_GET['live'])) {
    $nohdr = true;
}
require_once('globals.php');
$now = time();
$words = blackout_words();
$next = blackout_next();
$n = null;
if ($next !== null && $next['starts'] <= $now) {
    // bring it up to the bell: whoever is first does it, and the others find it done
    $n = $db->row('SELECT * FROM `v4_blackouts` WHERE `id` = ?', [$next['id']]);
    if ($n !== null && ($n['state'] === 'told' || ($n['state'] === 'on' && $now >= (int)$n['starts'] + ((int)$n['bell'] + 1) * MCC_BO_BELL + MCC_BO_GRACE))) {
        $n = blackout_settle($next['id'], $now, 3);
    }
}
$on = $n !== null && $n['state'] === 'on';
$bell = $on ? min(MCC_BO_BELLS, (int)$n['bell'] + 1) : 0;
/** Who is where in the bell that is running: [[place => [side => n]], everybody]. */
$here = function () use ($db, &$n, &$bell): array {
    $hands = [];
    $all = 0;
    foreach ($db->all('SELECT `place`, `side`, SUM(`n`) AS `n` FROM `v4_blackout_tally` WHERE `night` = ? AND `bell` = ? GROUP BY `place`, `side`', [$n['id'] ?? 0, $bell]) as $r) {
        $hands[(int)$r['place']][(int)$r['side']] = (int)$r['n'];
        $all += (int)$r['n'];
    }
    return [$hands, $all];
};
if (isset($_GET['live'])) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    [$hands, $out] = $on ? $here() : [[], 0];
    exit(json_encode(['bell' => $on ? "{$n['id']}.{$bell}" : '', 'hands' => array_map(fn (int $p): string => ($hands[$p][0] ?? 0) . ' and ' . ($hands[$p][1] ?? 0), range(0, 8)), 'out' => $out]));
}

// ---- something was pressed
$said = '';
$pick = -1;
$sent = fn (string $form): bool => verify_csrf_code($form, in_str('verf', 64, '', $_POST));
$place = in_int('place', -1, $_POST);
$side = isset($_POST['side']) ? in_int('side', -1, $_POST) : -1;
$id = in_int('id', 0, $_POST);
if (isset($_POST['go'])) {
    [$pick, $how] = preg_match('/^([0-8])\.(careful|bold|guard|look|water)$/', in_str('go', 12, '', $_POST), $m) ? [(int)$m[1], $m[2]] : [-1, ''];
    if ($how === 'look') {
        $pick = in_int('at', $pick, $_POST);
        $pick = isset(MCC_BO_PLACES[$pick]) ? $pick : 0;
    }
    if (!$sent('blackout_go')) {
        $said = play_expired();
    } else {
        $r = blackout_turn($userid, $id, in_int('bell', 0, $_POST), $pick, $how, isset($_POST['oil']));
        if ($r['error'] !== '') {
            $said = play_outcome('info', 'Not this time', e($r['error']));
        } else {
            $where = MCC_BO_PLACES[$r['place']][1];
            $unit = ['bold' => $r['side'] === 0 ? 'light' : 'dark', 'careful' => $r['side'] === 0 ? 'light' : 'dark', 'guard' => 'on guard', 'water' => 'off the fire'][$how] ?? '';
            $title = $how === 'look' ? ($r['found'] === 1 ? 'A can of oil' : "{$r['found']} cans of oil") : ($r['ok'] ? "{$where}: {$r['power']} {$unit}" : "{$where}: nothing");
            $more = ($r['how'] === 'bold' ? " It was {$r['chance']} in 100." : '') . ($r['oil'] ? ' The oil helped.' : '') . ($r['miss'] ? ' You will miss the next bell.' : '') . ($r['heat'] > 0 ? ' Somebody saw your face.' : '')
                . ($r['met'] !== '' ? ' ' . e(blackout_captain($r['side'], $r['met'])[0]) . ' saw you there, and nodded.' : '') . ($r['turns'] === MCC_BO_FULL ? ' That is a whole share. Anything from here is for the city.' : '');
            $said = play_outcome($r['ok'] ? 'win' : 'lose', $title, 'You ' . e($r['did']) . $more, ['exp' => $r['exp'], 'hp' => -$r['hurt']] + ($r['cost'][0] === '' ? [] : [$r['cost'][0] => -$r['cost'][1]]));
        }
    }
} elseif (isset($_POST['join'])) {
    $why = $sent('blackout_join') ? blackout_join($userid, $id, in_int('join', -1, $_POST)) : false;
    $said = $why === false ? play_expired() : ($why === null ? '' : play_outcome('info', 'Not that', $why));
} elseif (isset($_POST['cross'])) {
    $why = $sent('blackout_cross') ? blackout_cross($userid, $id) : false;
    $said = $why === false ? play_expired() : ($why === null ? play_outcome('info', 'You have changed sides', 'Some of them clapped. It is not clear which.') : play_outcome('info', 'Not that', $why));
} elseif (isset($_POST['ready'])) {
    $what = in_str('ready', 8, '', $_POST);
    if (!$sent('blackout_ready')) {
        $said = play_expired();
    } elseif ($what === 'gang') {
        $why = blackout_gang_plan($userid, $id, $side, $place);
        $said = $why === null ? play_outcome('win', 'The gang has a plan', 'It is in the gang\'s log, and it will be on the map when the lights go.') : play_outcome('info', 'No plan', $why);
    } else {
        $r = blackout_ready($userid, $id, $what, $side, $place);
        $said = $r['error'] !== '' ? play_outcome('info', 'Not yet', $r['error']) : ($what === 'oil' ? play_outcome('win', 'A can of oil', 'It is under the stairs. Do not smoke.', ['money' => -$r['cost']])
            : play_outcome('win', 'Your name is down', 'You walked every street of ' . MCC_BO_PLACES[$place][2] . ' with a pencil. On the night, chances you take there come off more often.', ['energy' => -$r['cost']]));
    }
}
if ($_POST !== []) {
    // the bars were drawn before; read again what this page shows
    $ir = array_merge($ir, $db->row('SELECT `energy`, `brave`, `hp`, `hospital`, `jail`, `money`, `level`, `gang` FROM `users` WHERE `userid` = ?', [$userid]));
}
$gang = (int)$ir['gang'];

if (blackout_off()) {
    page_stop('The power is steady', 'Nothing of the kind is planned.', 'lamp');
}

// ---- a night that is over
if (isset($_GET['night']) && !$on) {
    $old = $db->row("SELECT * FROM `v4_blackouts` WHERE `id` = ? AND `state` = 'over'", [in_int('night', 0, $_GET)]);
    if ($old === null) {
        page_stop('No such night', 'Nobody remembers that one.', 'moon', 'blackout.php', 'The ones they do');
    }
    echo "<div class='bo'>" . blackout_told($old, $userid) . blackout_past($userid, 1, (int)$old['id']) . '</div>';
    $h->endpage();
    exit;
}

if ($on) {
    // ------------------------------------------------ it is dark
    $id = (int)$n['id'];
    $act = blackout_act($bell);
    [$hands, $out] = $here();
    $bells = [];
    foreach ($db->all('SELECT `bell`, `data` FROM `v4_blackout_bells` WHERE `night` = ? AND `bell` >= ? ORDER BY `bell`', [$id, $bell - 4]) as $r) {
        $bells[(int)$r['bell']] = json_decode((string)$r['data'], true);
    }
    $s = $bells[$bell - 1];
    $me = blackout_mine($id, $userid);
    $plan = blackout_plan($id, $gang);
    $left = max(1, (int)$n['starts'] + $bell * MCC_BO_BELL + MCC_BO_GRACE + 1 - $now);
    [$title, $text] = $words['act'][$act];
    if ($act === 2) {
        [$title, $text, $rule] = $words['middle'][$s['m']];
        $burning = MCC_BO_PLACES[$s['f'][0] ?? $s['fo'] ?? 0][2];
        $text = match ($s['m']) {
            'fire' => $s['f'] !== null ? sprintf($text, $burning) . ' ' . sprintf($rule, $burning) : 'The fire in ' . $burning . ' is out, and everybody is back to what they were doing.',
            'surge' => $text . ' ' . sprintf($rule, ...MCC_BO_FUSE),
            'march' => $text . ' ' . sprintf($rule, MCC_BO_GUARD[1], MCC_BO_GUARD[0]),
            default => "{$text} {$rule}",
        };
    } elseif ($act === 3) {
        $text .= ' ' . MCC_BO_PLACES[$s['x']][1] . ' counts for three.';
    }
    echo "<div class='bo on' data-bell='{$id}.{$bell}'><header class='bo-head'><div><h3>" . e($title) . "</h3><p class='bo-sub'>" . e($text) . "</p></div><p class='bo-score'>" . blackout_score(blackout_count($s)) . '</p></header>
        <div class="bo-time"><p><b>' . city_clock($left, true) . "</b><small>to the next bell</small></p>" . blackout_ribbon($s['z'], $bell) . "<p><b>{$bell}<i>/" . MCC_BO_BELLS . '</i></b><small>it ends at ' . date('H:i', (int)$n['ends']) . '</small></p></div>' . $said;
    $pins = ['calls' => $s['c'], 'gang' => $plan !== null ? (int)$plan['place'] : -1];
    $log = "<section class='bo-log'><h4>What went on</h4>" . blackout_log(array_slice($bells, -3, null, true), (int)$n['starts']) . '</section>';
    if ($me === null) {
        $many = [0, 0];
        foreach ($db->all('SELECT `side`, COUNT(*) AS `n` FROM `v4_blackout_people` WHERE `night` = ? GROUP BY `side`', [$id]) as $r) {
            $many[(int)$r['side']] = (int)$r['n'];
        }
        $cards = '';
        foreach ([0, 1] as $i) {
            $c = blackout_captain($i, $s['c'][$i][0]);
            $cards .= "<div class='bo-side s{$i}'>" . souls_face($s['c'][$i][0], 84) . '<div><h4>' . blackout_sides($i) . ' ' . $words['sides'][$i]['name'] . '</h4><p>' . e($words['sides'][$i]['aim']) . ' <i>' . e($words['sides'][$i]['why']) . '</i></p><p><b>' . e($c[0]) . '</b> is out for them, with ' . e($c[3]) . '. ' . ($many[$i] === 0 ? 'No players yet.' : ($many[$i] === 1 ? 'One player.' : number_format($many[$i]) . ' players.'))
                . ($plan !== null && (int)$plan['side'] === $i ? ' <b>Your gang is on this side, in ' . MCC_BO_PLACES[(int)$plan['place']][2] . '.</b>' : '') . "</p></div><button name='join' value='{$i}'>Come out for " . lcfirst($words['sides'][$i]['name']) . '</button></div>';
        }
        echo play_form('blackout.php', 'blackout_join', "<h4 class='bo-ask'>Whose side are you on tonight?</h4><div class='bo-pair'>{$cards}</div><p class='bo-note'>Both are paid the same, whoever wins. It is for turns taken, and a beginner's turn weighs as much as anybody's.</p>", ['id' => $id], 'bo-join')
            . "<div class='bo-map'>" . blackout_map($s, $id) . blackout_pins($s, $pins) . '</div>';
    } else {
        $held = $ir['hospital'] > 0 ? 1 : ($ir['jail'] > 0 ? 7 : -1);
        $why = $me['last'] >= $bell ? 'That was your turn for this bell.' : ($me['out_to'] >= $bell ? 'You are picking yourself up. You are back at the next bell.' : '');
        if (!isset(MCC_BO_PLACES[$pick])) {
            $pick = $held >= 0 ? $held : ($plan !== null && (int)$plan['side'] === $me['side'] && $bell <= 3 ? (int)$plan['place'] : ($s['x'] >= 0 ? $s['x'] : ($s['f'][0] ?? $s['c'][$me['side']][1])));
        }
        $doors = $radio = '';
        foreach (array_keys(MCC_BO_PLACES) as $p) {
            $radio .= "<input type='radio' class='bo-r' name='at' id='bo{$p}' value='{$p}'" . ($p === $pick ? ' checked' : '') . " aria-label='" . MCC_BO_PLACES[$p][1] . "'>";
            $stop = $why !== '' ? $why : ($held >= 0 && $p !== $held ? 'no' : '');
            $doors .= blackout_door($s, $n, $bell, $p, $me, $ir, $plan, $hands, $stop);
        }
        $oil = $me['oil'];
        $looked = $me['last'] === $bell - 1 && $bell > 1 && $db->value('SELECT `how` FROM `v4_blackout_moves` WHERE `night` = ? AND `bell` = ? AND `userid` = ?', [$id, $bell - 1, $userid]) === 'look';
        $kit = "<div class='bo-kit'><label class='bo-oil'><input type='checkbox' name='oil' value='1'" . ($oil < 1 || $why !== '' ? ' disabled' : '') . "><span>" . ($oil < 1 ? 'No oil left' : ($oil === 1 ? 'Use your can of oil' : "Use one of your {$oil} cans of oil")) . '<small>' . ($s['m'] === 'sale' ? 'Doubles' : 'Half as much again on') . " a careful turn, a chance or a bucket</small></span></label>
            <button name='go' value='0.look' class='bo-look'" . ($why !== '' || $held >= 0 || $looked || $oil >= MCC_BO_OIL[1] ? ' disabled' : '') . '>' . $words['how']['look'][0][0] . '<small>' . ($looked ? 'You looked last bell' : ($oil >= MCC_BO_OIL[1] ? 'You can carry no more' : 'Free. Uses your turn')) . '</small></button></div>';
        $state = "<p class='bo-me s{$me['side']}'>" . blackout_sides($me['side']) . ' <b>You are ' . $words['sides'][$me['side']]['who'] . '.</b> ' . ($held >= 0 ? ($held === 1 ? 'From this bed you can guard downtown, and nothing else.' : 'From this cell you can guard Courthouse Square, and nothing else.') : ($why !== '' ? $why . ' The next bell is in ' . city_clock($left) . '.' : 'Pick a district on the map. One turn a bell.')) . '</p>';
        echo play_form('blackout.php', 'blackout_go', $radio . "<div class='bo-map'>" . blackout_map($s, $id, $_POST !== []) . blackout_pins($s, $pins + ['pick' => $pick]) . "</div><div class='bo-side-by'>{$state}<div class='bo-doors'>{$doors}</div>{$kit}</div>{$log}", ['id' => $id, 'bell' => $bell], 'bo-play');
    }
    $mine = '';
    if ($me !== null) {
        $sum = min(MCC_BO_FULL, $me['before'] + $me['turns']);
        $share = blackout_share($sum, (int)$ir['level']);
        $full = blackout_share(MCC_BO_FULL, (int)$ir['level']);
        $mine = "<section class='bo-mine'><h4>Your night</h4><p class='bo-turns'><b>{$me['turns']}</b> " . ($me['turns'] === 1 ? 'turn' : 'turns') . ' taken' . ($me['before'] > 0 ? ", and {$me['before']} on the first night" : '') . "</p><div class='bo-bar' role='progressbar' aria-label='Your share' aria-valuemin='0' aria-valuemax='" . MCC_BO_FULL . "' aria-valuenow='{$sum}'>" . str_repeat('<i class="in"></i>', $sum) . str_repeat('<i></i>', MCC_BO_FULL - $sum) . '</div>
            <p>' . ($sum >= MCC_BO_FULL ? 'A whole share: ' . money_formatter($full['money']) . " and {$full['gold']} gold, paid when it is over." : 'So far ' . money_formatter($share['money']) . ' of ' . money_formatter($full['money']) . ", paid when it is over. A whole share is " . MCC_BO_FULL . ' turns.') . ' ' . ($me['turns'] >= MCC_BO_REAL ? 'You will have something to keep, too.' : MCC_BO_REAL . ' turns get you something to keep.') . '</p>'
            . ($me['crossed'] === 0 && $me['turns'] > 0 && $act < 3 ? play_form('blackout.php', 'blackout_cross', "<button name='cross' value='1' class='bo-quiet'>Go over to " . lcfirst($words['sides'][1 - $me['side']]['name']) . '</button> <small>Once a night, and it cannot be taken back.</small>', ['id' => $id]) : '') . '</section>';
    }
    echo "<div class='bo-lower'>" . ($me === null ? $log : $mine) . "<div><section><h4>Out there</h4><p class='bo-note'>Turns taken by players in this bell: <b data-is='out'>" . $out . '</b>.</p>' . meter_windows($userid) . blackout_rules() . '</section></div></div></div>';
    $h->endpage();
    exit;
}

// ------------------------------------------------ the lights are on
$next = blackout_next();
$left = blackout_left($now);
$page = max(1, in_int('page', 1, $_GET));
$last = $db->row("SELECT * FROM `v4_blackouts` WHERE `state` = 'over' ORDER BY `starts` DESC, `id` DESC LIMIT 1");
echo "<div class='bo'>";
$fresh = $last !== null && $page === 1 && $now - (int)$last['ends'] < 43200;
if ($fresh && $next !== null && $_POST === [] && !isset($_GET['next'])) {
    // the morning after the first of the two: how it ended is what everybody came for
    echo blackout_told($last, $userid) . "<p class='bo-again'>It goes again on <b>" . date('l \a\t H:i', $next['starts']) . "</b>. <a class='btn' href='blackout.php?next=1'>Get ready for it</a></p>";
} elseif ($next !== null) {
    $id = $next['id'];
    $me = blackout_mine($id, $userid);
    $posts = blackout_posts($id);
    $many = [array_sum(array_column($posts, 0)), array_sum(array_column($posts, 1))];
    $s = blackout_open($id, $posts);
    $s['l'] = array_fill(0, 9, 97);                                          // it is still on
    echo "<header class='bo-head'><div><h3>The power goes " . (date('Ymd', $next['starts']) === date('Ymd', $now) ? 'today' : date('l', $next['starts'])) . '</h3><p class="bo-sub">' . date('l j F', $next['starts']) . ', ' . date('H:i', $next['starts']) . ' to ' . date('H:i', $next['ends']) . ', city time. All of it, all at once.' . ($next['part'] === 2 ? ' This is the second night, for whoever slept through the first.' : '') . '</p></div>
        <p class="bo-until"><b>' . city_clock($next['starts'] - $now, true) . '</b><small>of light left</small></p></header>' . $said;
    $second = $next['part'] === 1 ? $db->row("SELECT `starts` FROM `v4_blackouts` WHERE `pair` = ? AND `part` = 2 AND `state` = 'told'", [$id]) : null;
    if ($second !== null) {
        echo '<p class="bo-again">It goes again on <b>' . date('l \a\t H:i', (int)$second['starts']) . '</b>, for whoever is asleep for this one. Turns on both nights count towards the same share.</p>';
    }
    $pins = '';
    echo "<div class='bo-map'>" . blackout_map($s, $id, true) . "<ul class='bo-posts'>";
    foreach (MCC_BO_PLACES as $p => [, $name]) {
        [$x, $y] = blackout_at($p, 0.5, 0.9);
        [$l, $d] = $posts[$p] ?? [0, 0];
        echo "<li style='left:" . round(100 * $x / MCC_BO_MAP[0], 1) . '%;top:' . round(100 * $y / MCC_BO_MAP[1], 1) . "%'" . ($me !== null && $me['post'] === $p ? " class='me'" : '') . "><b>{$name}</b><small>" . ($l + $d === 0 ? 'nobody yet' : "{$l} and {$d}") . '</small></li>';
    }
    echo "</ul></div><p class='bo-note'>Who has said they will be where: the Lamps first, then the Dark. {$many[0]} and {$many[1]} so far. Whichever side has more waiting in a district starts a little ahead there.</p>";
    $energy = blackout_cost('careful', (int)$ir['maxenergy']);
    $price = blackout_oil_price((int)$ir['level']);
    echo "<div class='bo-ready'><section><h4>" . ($me === null ? 'Put your name down' : 'Your name is down') . '</h4><p>' . ($me === null ? 'Nobody has to: you can walk in on the night. But whoever has walked the ground knows where the ditches are.' : 'You are ' . $words['sides'][$me['side']]['who'] . ', and you will be in ' . MCC_BO_PLACES[max(0, $me['post'])][2] . '. You can still think again.') . ' Chances you take there on the night come off more often.</p>'
        . play_form('blackout.php', 'blackout_ready', blackout_choose('bo-post', 'Where you will be', $me['side'] ?? -1, $me['post'] ?? -1) . "<button name='ready' value='name'>" . ($me === null ? 'Walk the ground' : 'Walk it again') . "</button><small>{$energy} energy</small>", ['id' => $id], '', $token = request_csrf_code('blackout_ready')) . '</section><section><h4>Oil</h4>';
    if ($me === null) {
        echo meter_windows($userid) . '<p>Everybody has one can in the house. Put your name down and somebody will sell you another.</p>';
    } elseif (($me['ready'] & 1) === 1) {
        echo "<p>You have <b>{$me['oil']} cans</b> under the stairs. One more each is all there is to be had.</p>";
    } else {
        echo '<p>You have ' . ($me['oil'] === 1 ? 'one can' : "{$me['oil']} cans, one of them by courtesy of the battery in your garage") . '. A turn with oil behind it is worth half as much again.</p>' . play_form('blackout.php', 'blackout_ready', "<button name='ready' value='oil'" . ((int)$ir['money'] < $price ? ' disabled' : '') . '>Buy a can</button><small>' . money_formatter($price) . '</small>', ['id' => $id], '', $token);
    }
    echo '</section>';
    if ($gang > 0) {
        $plan = blackout_plan($id, $gang);
        $g = $db->row('SELECT * FROM `gangs` WHERE `gangID` = ?', [$gang]);
        $may = $g !== null && gang_can(gang_powers($g, $userid), 'jobs');
        echo '<section><h4>Your gang</h4><p>' . ($plan === null ? ($may ? 'Your people are waiting to be told where to stand.' : 'Nobody who runs operations has said where you will be.') : 'The plan is <b>' . MCC_BO_PLACES[(int)$plan['place']][2] . '</b>, for ' . lcfirst($words['sides'][(int)$plan['side']]['name']) . '.') . ' Chances the gang takes there, on that side, come off more often.</p>'
            . ($may ? play_form('blackout.php', 'blackout_ready', blackout_choose('bo-gang', 'Where the gang will be', (int)($plan['side'] ?? -1), (int)($plan['place'] ?? -1)) . "<button name='ready' value='gang' class='bo-quiet'>" . ($plan === null ? 'Tell them' : 'Change it') . '</button>', ['id' => $id], '', $token) : '') . '</section>';
    }
    echo '</div>';
} elseif ($left === null || $last === null) {
    $s = blackout_open(1);
    $s['l'] = $left['lights'] ?? array_fill(0, 9, 97);
    echo "<header class='bo-head'><div><h3>The lights are on</h3><p class='bo-sub'>" . e($words['quiet'][0]) . ' You will be told a day before.</p></div></header>' . $said . "<div class='bo-map'>" . blackout_map($s, 1, true) . '</div>';
}
if ($left !== null) {
    $end = $words['ending'][$left['ending']];
    echo "<section class='bo-after'>" . blackout_stamp($left['lights'], $left['burnt'], 84) . '<div><h4>What the last one left behind</h4><p>' . e($end[4]) . ' <b>' . e($end[3]) . '</b>, for everybody, for another ' . wanted_span($left['until'] - $now) . '.</p></div></section>';
}
if ($next === null) {
    echo ($left !== null || $fresh) && $last !== null && $page === 1 ? $said . blackout_told($last, $userid) : '';
}
echo blackout_past($userid, $page) . blackout_rules() . '</div>';
$h->endpage();
