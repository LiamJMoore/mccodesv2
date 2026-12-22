<?php
declare(strict_types=1);
/**
 * LMCodes: the control room, for the great events the whole city faces together (engine/mods/Crisis.php).
 * crisis.php?live=1 answers with the figures, the news and the board only, for js/page/crisis.js.
 */
global $db, $ir, $userid, $set, $h;
if (isset($_GET['live'])) {
    $nohdr = true;
}
require_once('globals.php');
$now = time();
if ($now >= (int)$set['engine_crisis_due']) {
    crisis_tick($now);                  // elsewhere this waits until the page has gone; here it is what the page is about
}

/** The crisis on the wall: the one that is on, or the last there was. */
$wall = fn (): ?array => $db->row("SELECT `c`.*, (SELECT COUNT(*) FROM `v4_crisis_help` WHERE `crisis` = `c`.`id`) AS `helpers` FROM `v4_crises` AS `c` WHERE `c`.`status` IN ('on', 'over') ORDER BY `c`.`status` = 'on' DESC, `c`.`id` DESC LIMIT 1");
$state = fn (?array $c, array $fronts): string => $c === null ? '' : "{$c['id']}.{$c['status']}.{$c['phase']}{$c['branch']}." . count(array_filter($fronts, fn (array $f): bool => $f['held_at'] > 0));

if (isset($_GET['live'])) {
    $c = $wall();
    $fronts = $c === null ? [] : crisis_fronts((int)$c['id'], (int)$c['phase']);
    $out = ['state' => $state($c, $fronts)];
    if ($c !== null && $c['status'] === 'on') {
        $gone = crisis_gone($c, $now);
        $needle = crisis_needle($c, $fronts, $now);
        $out += ['needle' => $needle[0], 'words' => $needle[1], 'people' => number_format((int)$c['helpers']), 'log' => crisis_log_html((int)$c['id']), 'board' => crisis_board($c, $userid, crisis_mine((int)$c['id'], $userid)), 'time' => round(100 * $gone, 1),
            'fronts' => array_map(fn (array $f): array => ['p' => crisis_percent($f), 'tone' => crisis_stand($f, $gone)[0], 'word' => crisis_stand($f, $gone)[1]], $fronts)];
    }
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    exit(json_encode($out, JSON_INVALID_UTF8_SUBSTITUTE));
}

// ---- something was pressed
$said = '';
if (isset($_POST['go'])) {
    if (!verify_csrf_code('crisis_go', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } else {
        [$front, $job, $how] = preg_match('/^([1-3])\.([01])\.(steady|bold)$/', in_str('go', 12, '', $_POST), $m) ? [(int)$m[1], (int)$m[2], $m[3]] : [0, 0, ''];
        $r = crisis_shift($userid, in_int('id', 0, $_POST), in_int('phase', 0, $_POST), $front, $job, $how === 'bold');
        if ($r['error'] !== '') {
            $said = play_outcome('info', 'Not this time', e($r['error']));
        } else {
            $gains = [$r['cost'][0] => -$r['cost'][1] - ($r['wrong'][$r['cost'][0]] ?? 0), 'exp' => $r['exp']] + array_map(fn (int $n): int => -$n, array_intersect_key($r['wrong'], ['hp' => 1, 'will' => 1]));
            if (isset($r['wrong']['hospital'])) {
                $gains['hospital'] = $r['wrong']['hospital'];
            }
            $where = $r['front'] === 0 ? 'in the stores for what comes next' : 'at ' . e($r['where']);
            $title = $r['held'] ? e($r['where']) . ', held' : "+{$r['points']} effort {$where}";
            $said = play_outcome($r['held'] ? 'jackpot' : ($r['ok'] ? 'win' : 'lose'), $title, e($r['line']) . ($r['held'] ? ' You finished it: +' . $r['points'] . ' effort.' . ($r['all'] ? ' That was the last of the three.' : '') : ($r['ok'] && $r['wanted'] ? ' Just what they needed.' : '')) . (isset($r['wrong']['heat']) ? ' People are looking for you now.' : ''), $gains);
        }
    }
} elseif (isset($_POST['side'])) {
    $why = verify_csrf_code('crisis_vote', in_str('verf', 64, '', $_POST)) ? crisis_vote($userid, in_int('id', 0, $_POST), in_str('side', 2, '', $_POST)) : false;
    $said = $why === false ? play_expired() : ($why === null ? play_outcome('win', 'Your hand is up', 'It is counted. Now go and do something about it.') : play_outcome('info', 'Not counted', $why));
} elseif (isset($_POST['lay'])) {
    if (!verify_csrf_code('crisis_lay', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } else {
        $what = in_str('lay', 8, '', $_POST);
        $r = crisis_lay_by($userid, $what);
        $said = $r['error'] !== '' ? play_outcome('info', 'Nothing done', $r['error'])
            : play_outcome(($r['held'] ?? false) ? 'jackpot' : 'win', $what === 'watch' ? 'A quiet hour' : 'One crate, paid for', ($what === 'watch' ? 'You watched the river, the road and a cat. Nothing came. That is the job.' : 'Rope, lamp oil, bandages, tea. Mostly tea.') . " +{$r['points']} effort" . (crisis_on() ? '.' : ' in the stores.'), ['money' => -$r['money'], 'energy' => -$r['energy'], 'exp' => $r['exp']]);
    }
}
if ($said !== '') {
    // the bars were drawn before; read again what this page shows
    $ir = array_merge($ir, $db->row('SELECT `energy`, `brave`, `will`, `hp`, `hospital`, `jail`, `money`, `level` FROM `users` WHERE `userid` = ?', [$userid]));
}

$c = $wall();
$on = $c !== null && $c['status'] === 'on';
$fronts = $c === null ? [] : crisis_fronts((int)$c['id'], (int)$c['phase']);
$mine = $c === null ? [] : crisis_mine((int)$c['id'], $userid);
$book = $c === null ? null : crisis_book()[$c['what']];
$level = (int)$ir['level'];
$busy = $ir['hospital'] > 0 ? 'You are in hospital. They will have to manage.' : ($ir['jail'] > 0 ? 'You are in jail. They will have to manage.' : '');
echo "<div class='cr" . ($on ? ' on' : '') . "' data-state='" . $state($c, $fronts) . "'>";

if ($on) {
    // ------------------------------------------------ it is happening
    [$title, $text] = crisis_phase($c['what'], (int)$c['phase'], $c['branch']);
    $left = max(0, MCC_CRISIS_SHIFTS - (int)$mine['today']);
    $all = crisis_near($fronts) === 0;
    $kit = crisis_kit($userid);
    $today = crisis_today($userid);
    echo "<header class='cr-head'><div><h3>" . e($book['name']) . "</h3><p class='cr-title'>" . e($title) . '</p></div><p class="cr-left"><b>' . city_clock((int)$c['phase_ends'] - $now, true) . '</b><small>until ' . ((int)$c['phase'] === 3 ? 'the end' : ((int)$c['phase'] === 2 ? 'the turning point' : 'it gets worse')) . '</small></p></header>'
        . crisis_wall($c, $fronts, $now) . crisis_steps($c) . "<p class='cr-story'>" . e($text) . "</p>
        <div class='cr-dash'>" . crisis_gauge(crisis_needle($c, $fronts, $now)) . "<dl><div><dt>lending a hand</dt><dd data-is='people'>" . number_format((int)$c['helpers']) . "</dd></div><div><dt>your effort</dt><dd>" . number_format((int)$mine['effort']) . '</dd></div><div><dt>' . ($left === 1 ? 'shift' : 'shifts') . " left today</dt><dd>{$left}</dd></div></dl><p class='cr-while'>" . e($book['while'][1]) . "</p></div>{$said}";
    $why = $busy ?: ($left < 1 ? 'You have done your ' . MCC_CRISIS_SHIFTS . ' shifts for today. More in ' . city_clock((int)strtotime('tomorrow') - $now, true) . '.' : '');
    echo ($why !== '' ? "<p class='cr-why'><b>{$why}</b></p>" : '') . ($all ? "<p class='cr-why'><b>All three are held.</b> It moves on in " . wanted_span((int)$c['phase_ends'] - $now) . '. Work done until then gives the city a start on what comes next.</p>' : '');
    $board = '';
    $order = array_keys($fronts);
    usort($order, fn (int $a, int $b): int => [$fronts[$a]['held_at'] > 0, $a] <=> [$fronts[$b]['held_at'] > 0, $b]);
    foreach ($order as $n) {
        $board .= crisis_switch($c, $fronts, $n, $kit, $ir, $why, $now);
    }
    echo play_form('crisis.php', 'crisis_go', $board, ['id' => $c['id'], 'phase' => $c['phase']], 'cr-switch') . crisis_ask($c, $fronts, $mine);
    $price = crisis_goods_price($level);
    echo "<div class='cr-lower'><div><section><h4>What is coming in</h4><div data-is='log'>" . crisis_log_html((int)$c['id']) . "</div></section></div><div><section><h4>Who is out there</h4><div data-is='board'>" . crisis_board($c, $userid, $mine) . '</div></section></div></div>'
        . "<div class='cr-lower'>" . crisis_terms($mine, $level) . '<div>' . crisis_kit_html($kit) . play_form('crisis.php', 'crisis_lay', "<div class='cr-crate'>" . ui_icon('crate', 28) . '<div><b>Send a crate</b><small>Rope, oil, bandages. Once a day, +' . MCC_CRISIS_GOODS[1] . " effort where it helps soonest.</small></div><button name='lay' value='goods'" . ($busy !== '' || $today['goods'] || (int)$ir['money'] < $price ? ' disabled' : '') . '>' . ($today['goods'] ? 'Sent today' : money_formatter($price)) . '</button></div>') . '</div></div>'
        . crisis_before($userid);
} else {
    // ------------------------------------------------ it is quiet
    $next = crisis_coming();
    $fresh = $c !== null && (int)$c['closed_at'] + MCC_CRISIS_SCAR_DAYS * 86400 > $now;
    if ($fresh) {
        $end = $book['ends'][$c['ending']];
        echo "<header class='cr-head'><div><h3>" . e($end[0]) . "</h3><p class='cr-title'>" . e($book['name']) . ', ' . date('j F', (int)$c['began']) . ' to ' . date('j F', (int)$c['closed_at']) . '</p></div></header>' . crisis_wall($c, [], $now) . "<p class='cr-story'>" . e($end[1]) . '</p>';
        if ((int)$mine['effort'] > 0) {
            $kept = (int)$mine['effort'] >= MCC_CRISIS_REAL;
            echo "<section class='cr-yours'>" . ($kept ? crisis_keep_svg($c['what'], $c['ending'], 104) : '') . '<div><h4>' . ($kept ? e($book['keep'][0]) : 'You lent a hand') . '</h4><p>' . ($kept ? e($book['keep'][1]) . ' ' : '') . 'You were ' . (($role = crisis_role(crisis_trade($mine))) === 'On watch' ? 'on watch' : 'a ' . lcfirst($role)) . ', with ' . number_format((int)$mine['effort']) . ' effort.'
                . ((int)$mine['paid'] === 1 ? ' Your share was ' . money_formatter((int)$mine['money']) . ((int)$mine['crystals'] > 0 ? " and {$mine['crystals']} crystals" : '') . '.' : ' Your share is on its way.') . '</p></div></section>';
        }
    } else {
        echo "<header class='cr-head'><div><h3>The control room</h3><p class='cr-title'>Nothing on the board tonight</p></div></header>" . "<div class='cr-wall'>" . crisis_map('dark', ['ending' => 'a', 'good' => 1.0, 'phase' => 3, 'branch' => 'a']) . "</div><p class='cr-story'>Every couple of weeks something happens to this city that no one person can put right. When it does, this is where people come. Fighters, drivers, smugglers, builders, thinkers and thieves: there is a job for each.</p>";
    }
    echo $said;
    $scars = crisis_scars();
    if ($scars) {
        echo "<section class='cr-scars'><h4>Still to be seen</h4><ul>";
        foreach ($scars as $s) {
            echo '<li><b>' . e($s['mark']) . '</b><p>' . e($s['words']) . '</p><small>For another ' . wanted_span($s['until'] - $now) . '</small></li>';
        }
        echo '</ul></section>';
    }
    $stores = crisis_stores($now);
    $today = crisis_today($userid);
    $full = $stores['have'] >= $stores['most'];
    $p = min(100, intdiv(100 * $stores['have'], max(1, $stores['most'])));
    $energy = crisis_cost((int)$ir['maxenergy']);
    $price = crisis_goods_price($level);
    echo "<section class='cr-stores'><div><h4>" . ($next !== null && $next['told'] ? 'Something is coming' : 'Before the next one') . '</h4><p>' . ($next !== null && $next['told'] ? e($next['rumour']) . ' <b>Not long now: ' . ($next['at'] - $now > 86400 ? 'a day or two' : 'within the day') . '.</b>' : 'Nobody has heard anything. That is usually how it starts. What is put by now gives the city a start, and your name goes on it.') . "</p></div>
        <div class='cr-shelves'><div class='cr-bar' role='progressbar' aria-label='The stores' aria-valuemin='0' aria-valuemax='100' aria-valuenow='{$p}'><i style='--v:{$p}%'></i></div><p>The stores are " . ($full ? '<b>full</b>' : "<b>{$p}%</b> full") . '.</p>'
        . play_form('crisis.php', 'crisis_lay', "<div class='cr-crate'>" . ui_icon('eye', 28) . '<div><b>Stand watch</b><small>An hour on the wall. Once a day, +' . MCC_CRISIS_WATCH . " in the stores.</small></div><button name='lay' value='watch'" . ($busy !== '' || $full || $today['watch'] || (int)$ir['energy'] < $energy ? ' disabled' : '') . '>' . ($today['watch'] ? 'Done today' : "{$energy} energy") . "</button></div>
            <div class='cr-crate'>" . ui_icon('crate', 28) . '<div><b>Send a crate</b><small>Rope, oil, bandages. Once a day, +' . MCC_CRISIS_GOODS[1] . " in the stores.</small></div><button name='lay' value='goods'" . ($busy !== '' || $full || $today['goods'] || (int)$ir['money'] < $price ? ' disabled' : '') . '>' . ($today['goods'] ? 'Sent today' : money_formatter($price)) . '</button></div>') . '</div></section>';
    if ($fresh) {
        echo "<div class='cr-lower'><div><section><h4>How it went</h4>" . crisis_log_html((int)$c['id'], 14) . '</section></div><div><section><h4>Who was out there</h4>' . crisis_board($c, $userid, $mine, 12) . '</section></div></div>';
    }
    echo crisis_before($userid, $fresh ? (int)$c['id'] : 0);
}
echo '</div>';
$h->endpage();
