<?php
declare(strict_types=1);
/**
 * Engine v4: Your Outfit. The rules and the numbers are in engine/mods/Outfit.php.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$now = time();
$level = (int)$ir['level'];
$here = (int)$ir['location'];
$say = '';
$at = in_int('m', 0);

if (isset($_POST['do'])) {
    if (!verify_csrf_code('outfit', in_str('verf', 64, '', $_POST))) {
        $say = play_expired();
    } else {
        $do = in_choice('do', ['hire', 'send', 'collect', 'hear', 'again', 'answer', 'pay', 'bail', 'round', 'right', 'work', 'leave'], '', $_POST);
        $id = in_int('m', 0, $_POST);
        [$errand, $hours] = array_pad(explode(':', in_str('go', 24, '', $_POST), 2), 2, '');
        $r = match ($do) {
            'hire' => outfit_hire($userid, in_int('place', 99, $_POST)),
            'hear' => outfit_hear_all($userid),
            'again' => outfit_again($userid),
            'answer' => outfit_answer($userid, $id, in_int('way', 0, $_POST)),
            'send' => $errand === 'job' ? outfit_take($userid, $id, $hours) : outfit_send($userid, $id, $errand, ctype_digit($hours) ? (int)$hours : 0),
            'collect' => outfit_collect($userid, $id),
            'pay' => outfit_pay($userid, $id),
            'bail' => outfit_bail($userid, $id),
            'round' => outfit_round($userid),
            'right' => outfit_right_hand($userid, $id, true),
            'work' => outfit_right_hand($userid, $id, false),
            'leave' => outfit_let_go($userid, $id),
            default => 'Nobody understands you.',
        };
        $name = is_array($r) && isset($r['name']) ? e($r['name']) : '';
        $say = is_string($r) ? play_outcome('info', 'No', $r) : match ($do) {
            'hire' => play_outcome('win', "{$name} works for you", 'Paid until this time tomorrow.', ['money' => $r['money']]),
            'send' => play_outcome('info', "{$name} is on the way", 'Back at ' . date('H:i', $r['ends']) . '.'),
            'hear' => play_outcome($r['gains']['money'] > 0 ? 'win' : 'lose', count($r['heard']) === 1 ? '1 back, and heard' : count($r['heard']) . ' back, and heard', '', $r['gains'])
                . "<ul class='heard'>" . implode('', array_map(fn (array $x): string => "<li class='t-{$x['tone']}'>" . art_face_img($x['face'], 56) . '<p><b>' . e($x['name']) . '</b> ' . e($x['text']) . '</p>' . (($x['gains']['money'] ?? 0) > 0 ? '<strong>' . money_formatter($x['gains']['money']) . '</strong>' : '<strong>' . ($x['caught'] ? 'In a cell' : 'Nothing') . '</strong>') . '</li>', $r['heard'])) . '</ul>',
            'again' => play_outcome('win', count($r['sent']) === 1 ? e($r['sent'][0]['name']) . ' is on the way' : count($r['sent']) . ' on the way', implode(' ', array_map(fn (array $x): string => '<b>' . e(strtok($x['name'], ' ')) . '</b> back at ' . date('H:i', $x['ends']) . '.', $r['sent']))),
            'answer' => play_outcome('info', "{$name} has your answer", e($r['label']) . '.'),
            'collect' => play_outcome($r['tone'], $name, e($r['text']), $r['gains']),
            'pay' => play_outcome('win', $r['count'] === 1 ? "{$name} is paid" : 'Everyone is paid', 'Another day covered.', ['money' => $r['money']]),
            'bail' => play_outcome('win', "{$name} is out", 'They will remember that.', ['money' => $r['money']]),
            'round' => play_outcome('win', 'A round for the table', 'Everyone thinks a little better of you.', ['money' => $r['money']]),
            'right' => play_outcome('win', "{$name} is at your right hand", 'No errands while they are.'),
            'work' => play_outcome('info', "{$name} is back with the others"),
            'leave' => play_outcome('info', "{$name} is gone", 'No hard feelings, or none they mention.'),
        };
        $at = $do === 'hire' && is_array($r) ? (int)$r['id'] : (in_array($do, ['hear', 'again'], true) ? 0 : $id);
    }
}
$gone = outfit_settle($userid);
if ($gone) {
    $say = play_outcome('lose', count($gone) === 1 ? e($gone[0]) . ' has left' : 'Some of them have left', (count($gone) > 1 ? e(implode(', ', $gone)) . '. ' : '') . 'Nobody waits for their money for ever.') . $say;
}

$people = outfit_members($userid);
$places = outfit_places($level);
$places += $places > 0 ? patron_extra($userid, 'place') : 0;
$token = request_csrf_code('outfit');
$form = fn (string $inner, array $hidden, string $class = ''): string => play_form('outfit.php', 'outfit', $inner, $hidden, $class, $token);

// who to show: the one asked for, else whoever needs the player most
$order = ['asks' => -1, 'back' => 0, 'free' => 1, 'cells' => 2, 'out' => 3, 'right' => 4, 'post' => 5];
$pull = fn (array $m): int => $order[outfit_asks($m, $now) !== null ? 'asks' : outfit_state($m, $now)];
$who = null;
foreach ($people as $m) {
    if ((int)$m['id'] === $at) {
        $who = $m;
        break;
    }
    $who = $who === null || $pull($m) < $pull($who) ? $m : $who;
}

echo "<h3>Your Outfit</h3>{$say}";
if ($places === 0) {
    echo "<p class='lede'>Nobody will work for you before level " . MCC_OUTFIT_LEVEL . '. Come back with a name.</p>';
} elseif (!$people) {
    echo "<p class='lede'>People who work for you: hire them, pay them, send them out, and hear what they bring back. You can keep {$places} at your level.</p>";
}

// ---- the line-up
echo "<ol class='lineup'>";
foreach ($people as $m) {
    $state = outfit_state($m, $now);
    $first = e(strtok($m['name'], ' '));
    $left = fn (int $t): string => "<time data-left='{$t}' data-reload>" . ($t >= 3600 ? gmdate('G:i:s', $t) : ltrim(gmdate('i:s', $t), '0')) . '</time>';
    $on = $who !== null && $m['id'] === $who['id'];
    $unpaid = (int)$m['paid_until'] <= $now;
    echo "<li class='s-{$state}" . ($on ? ' on' : '') . "'><a href='outfit.php?m={$m['id']}'" . ($on ? " aria-current='true'" : '') . '>' . art_face_img((int)$m['face'], 112) . "<b>{$first}</b><small>"
        . match ($state) { 'back' => "<span class='tag gold'>Back</span>", 'out' => (outfit_asks($m, $now) !== null ? "<span class='tag gold'>Asks</span>" : ui_icon('clock', 14)) . $left((int)$m['ends'] - $now), 'cells' => ui_icon('bars', 14) . $left((int)$m['cells_until'] - $now), 'right' => ui_icon('star', 14) . 'Right hand', 'post' => ui_icon('flag', 14) . 'On a corner', default => 'Free' }
        . '</small>' . ($unpaid ? "<small class='owed'>Unpaid</small>" : '') . '</a></li>';
}
for ($i = count($people); $i < max($places, 2); $i++) {
    echo "<li class='empty'><svg viewBox='0 0 96 96' aria-hidden='true'><path d='M8 96q2 -24 28 -28h24q26 4 28 28zM31 40q0 -17 17 -17t17 17q0 26 -17 28q-17 -2 -17 -28z'/></svg><b>Nobody</b><small>Vacant</small></li>";
}
echo '</ol>';

// ---- the round: hear them all, and send them all
$back = array_filter($people, fn (array $m): bool => outfit_state($m, $now) === 'back');
$plan = outfit_again_plan($people, $now);
$go = array_filter($plan, fn (array $x): bool => $x['why'] === '');
if ($back || $go) {
    $lines = array_map(fn (array $x): string => '<li><b>' . e(strtok($x['name'], ' ')) . '</b> ' . ($x['why'] === '' ? MCC_OUTFIT_ERRANDS[$x['errand']]['name'] . ", {$x['hours']} hour" . ($x['hours'] === 1 ? '' : 's') . ($x['less'] ? ', all that is left of the day' : '') : "<em>stays: {$x['why']}</em>") . '</li>', $plan);
    echo "<section class='round'>" . ($back ? $form("<button class='big'>" . (count($back) === 1 ? 'Hear ' . e(strtok(current($back)['name'], ' ')) : 'Hear them all, ' . count($back) . ' back') . '</button>', ['do' => 'hear']) . "<p class='quiet'>Then the same again, if you like how it went.</p>" : '')
        . (!$back ? $form("<button class='big'>Same again" . (count($go) > 1 ? ', all ' . count($go) : '') . '</button>', ['do' => 'again']) : '')
        . ($back ? '' : '<ul>' . implode('', $lines) . '</ul>') . '</section>';
}

// ---- the one in front
if ($who !== null) {
    $m = $who;
    $id = (int)$m['id'];
    $state = outfit_state($m, $now);
    $trade = MCC_OUTFIT_TRADES[$m['trade']];
    $lv = (int)$m['level'];
    $loyal = (int)$m['loyalty'];
    $worked = outfit_worked($m, $now);
    $unpaid = (int)$m['paid_until'] <= $now;
    [, $gift] = outfit_gift($m);
    echo "<section class='sheet'><header><h4>" . e($m['name']) . '</h4><p>' . ui_icon($trade['icon']) . " {$trade['name']}, level {$lv}</p></header><div class='sheet-side'><dl class='traits'><div><dt>" . MCC_OUTFIT_STRENGTHS[$m['strength']][0] . '</dt><dd>' . MCC_OUTFIT_STRENGTHS[$m['strength']][1]
        . '</dd></div><div><dt>' . MCC_OUTFIT_FLAWS[$m['flaw']][0] . '</dt><dd>' . MCC_OUTFIT_FLAWS[$m['flaw']][1] . "</dd></div></dl>
<div class='gauge'><span>Loyalty</span><b>{$loyal}</b><span class='bar' style='--v:{$loyal}%;--c:" . ($loyal < MCC_OUTFIT_SHAKY ? 'var(--bad)' : 'var(--good)') . "'><i></i></span>" . ($loyal < MCC_OUTFIT_SHAKY ? '<small>The money may go missing: ' . MCC_OUTFIT_SHAKY_CHANCE . '% of the time</small>' : '') . '</div>'
        . ($lv < MCC_OUTFIT_MAX ? "<div class='gauge'><span>To level " . ($lv + 1) . '</span><b>' . (int)$m['xp'] . '/' . outfit_xp_needed($lv) . "</b><span class='bar' style='--v:" . intdiv((int)$m['xp'] * 100, outfit_xp_needed($lv)) . "%;--c:var(--c-exp)'><i></i></span><small>Hours at work. The wrong work counts half</small></div>" : '')
        . "<p class='pay-line'>" . ($unpaid ? '<b>Unpaid.</b> Loyalty falls every six hours until they are.' : 'Paid until ' . date('j M, H:i', (int)$m['paid_until']) . '.') . '</p>'
        . $form("<button class='" . ($unpaid ? '' : 'ghost') . "'" . ((int)$m['paid_until'] > $now + (MCC_OUTFIT_PAY_AHEAD - 1) * 86400 ? ' disabled' : '') . '>Pay a day, ' . money_formatter(outfit_wage($m, $level)) . '</button>', ['do' => 'pay', 'm' => $id])
        . "</div><div class='sheet-main'>";
    if ($state === 'back') {
        echo '<p>' . e(outfit_job((string)$m['job'])['name'] ?? MCC_OUTFIT_ERRANDS[$m['errand']]['name']) . ": done, one way or another.</p>" . $form("<button class='big'>Hear it</button>", ['do' => 'collect', 'm' => $id]);
    } elseif ($state === 'out') {
        $odds = outfit_odds($m, $m['errand'], (int)$m['hours'], $level);
        $ask = outfit_asks($m, $now);
        if ($ask !== null) {
            $ways = '';
            foreach ([0, 1] as $n) {
                $w = outfit_way($ask, $n, $m);
                $o = outfit_odds(['job_pay' => (int)$m['job_pay'] + $w['pay'], 'job_risk' => (int)$m['job_risk'] + $w['risk']] + $m, $m['errand'], (int)$m['hours'], $level);
                $ways .= $form('<button><b>' . e($w['label']) . '</b><small>About ' . money_formatter(intdiv($o['lo'] + $o['hi'], 2)) . ", {$o['risk']}% risk" . ($w['loyal'] !== 0 ? ', loyalty ' . ($w['loyal'] > 0 ? '+' : '&minus;') . abs($w['loyal']) : '') . ($w['bad'] ? '. Not like them' : ($w['good'] ? '. Just like them' : '')) . '</small></button>', ['do' => 'answer', 'm' => $id, 'way' => $n + 1]);
            }
            echo "<div class='word'><p>&ldquo;" . e($ask['say']) . "&rdquo;</p>{$ways}<small>Say nothing, and they do as they would have done. The job stays as it is below.</small></div>";
        }
        echo "<p class='away'>" . ui_icon('clock', 22) . '<span><b>' . e(outfit_job((string)$m['job'])['name'] ?? MCC_OUTFIT_ERRANDS[$m['errand']]['name']) . '</b>. Back at ' . date('H:i', (int)$m['ends']) . ' with ' . money_formatter($odds['lo']) . ' to ' . money_formatter($odds['hi']) . ", unless they are picked up: {$odds['risk']}%.</span></p>" . rush_button('errand', $id, (int)$m['ends'] - $now, "outfit.php?m={$id}");
    } elseif ($state === 'cells') {
        echo "<p class='away'>" . ui_icon('bars', 22) . '<span>In a cell until ' . date('H:i', (int)$m['cells_until']) . '. Buy them out and they will not forget it.</span></p>' . $form('<button>Pay ' . money_formatter(outfit_bail_price($m, $level)) . '</button>', ['do' => 'bail', 'm' => $id]);
    } elseif ($state === 'post') {
        echo "<p class='away'>" . ui_icon('flag', 22) . '<span><b>On the corner of ' . e(racket_block((int)$m['posted'])['name'] ?? 'a block') . ".</b> No errands while they are. They want their wage all the same, and stand there only as long as it is paid.</span></p><a class='btn ghost' href='turf.php?block=" . (int)$m['posted'] . "'>See the block</a>";
    } elseif ($state === 'right') {
        echo "<p class='away'>" . ui_icon('star', 22) . "<span><b>At your right hand.</b> {$gift}" . ($trade['gives'][0] === 'crime_success' ? ($gift === 1 ? ' point' : ' points') : '%') . " {$trade['what']}, for as long as they are paid. It grows with their level, and they learn nothing standing here.</span></p>" . $form("<button class='ghost'>Send them back to work</button>", ['do' => 'work', 'm' => $id]);
    } else {
        $rest = MCC_OUTFIT_DAY_HOURS - $worked;
        echo "<p class='quiet'>Pick an errand and how long. " . ($unpaid ? 'They want paying first.' : ($rest > 0 ? "They have {$rest} hours of work left in them today." : 'They have done all they can today.')) . "</p><form action='outfit.php' method='post' data-play class='play errands'><input type='hidden' name='verf' value='{$token}' /><input type='hidden' name='do' value='send' /><input type='hidden' name='m' value='{$id}' />";
        // ---- what the city has going today
        $took = outfit_jobs_taken($userid, $now);
        $wet = outfit_wet($here, $now);
        echo "<section class='jobs'><h5>Going in " . e(city_name($here)) . ' today</h5><ul>';
        foreach (outfit_jobs($here, date('Y-m-d', $now)) as $j) {
            $for = outfit_job_for($j, $m, $wet);
            $o = outfit_odds(['job_pay' => $for['pay'], 'job_risk' => $for['risk']] + $m, $j['kind'], $j['hours'], $level);
            $gone = isset($took["{$here}:{$j['key']}"]);
            $fit = $o['fit'];
            $notes = array_filter([$fit === 'best' ? "<span class='tag good'>Their trade</span>" : ($fit === 'poor' ? "<span class='tag bad'>Wrong work</span>" : ''), $for['suits'] ? "<span class='tag good'>" . MCC_OUTFIT_STRENGTHS[$j['suits']][0] . '</span>' : '',
                $for['spoils'] ? "<span class='tag bad'>" . MCC_OUTFIT_FLAWS[$j['spoils']][0] . '</span>' : '', $for['wet'] ? "<span class='tag bad'>It is wet out</span>" : '']);
            echo "<li><div><b>" . e($j['name']) . '</b> ' . implode(' ', $notes) . '<p>' . e($j['line']) . '</p><small>' . ($for['spoils'] ? e($j['why']) . '.' : MCC_OUTFIT_TRADES[MCC_OUTFIT_ERRANDS[$j['kind']]['best']]['name'] . '&rsquo;s work. Wants somebody ' . ['steady' => 'steady', 'quick' => 'quick', 'loyal' => 'old-fashioned', 'fingers' => 'with light fingers', 'earner' => 'who earns'][$j['suits']] . ', and not ' . ['loud' => 'loud', 'greedy' => 'greedy', 'proud' => 'proud', 'sticky' => 'with sticky palms', 'homebody' => 'a homebody'][$j['spoils']] . '.') . '</small></div>'
                . ($gone ? "<span class='quiet'>One of yours took it</span>" : "<button class='ghost go' name='go' value='job:{$j['key']}'" . ($unpaid || $j['hours'] > $rest || $took['n'] >= MCC_OUTFIT_JOBS_A_DAY ? ' disabled' : '') . '><b>' . money_formatter(intdiv($o['lo'] + $o['hi'], 2)) . "</b><small>{$j['hours']} hour" . ($j['hours'] === 1 ? '' : 's') . ", {$o['risk']}% risk</small></button>") . '</li>';
        }
        echo '</ul>' . ($took['n'] >= MCC_OUTFIT_JOBS_A_DAY ? "<p class='quiet'>That is your " . MCC_OUTFIT_JOBS_A_DAY . ' for today. The rest is always there:</p>' : '') . "</section>
<table class='table'><tr><th>Errand</th>";
        foreach (MCC_OUTFIT_HOURS as $hrs => $_) {
            echo "<th>{$hrs} hour" . ($hrs === 1 ? '' : 's') . '</th>';
        }
        echo '</tr>';
        foreach (MCC_OUTFIT_ERRANDS as $k => $e) {
            $fit = outfit_fit($m['trade'], $k);
            echo "<tr class='fit-{$fit}'><td><b>{$e['name']}</b> " . ['best' => "<span class='tag good'>Their trade</span>", 'ok' => '', 'poor' => "<span class='tag bad'>Wrong work</span>"][$fit] . "<small>{$e['what']}</small></td>";
            foreach (MCC_OUTFIT_HOURS as $hrs => $_) {
                $o = outfit_odds($m, $k, $hrs, $level);
                echo "<td><button class='ghost go' name='go' value='{$k}:{$hrs}'" . ($unpaid || $hrs > $rest ? ' disabled' : '') . " aria-label='{$e['name']}, {$hrs} hours'><b>" . money_formatter(intdiv($o['lo'] + $o['hi'], 2)) . "</b><small>{$o['risk']}% risk</small></button></td>";
            }
            echo '</tr>';
        }
        echo "</table></form><p class='quiet'>The money is about right, give or take a fifth. The risk is of a night in the cells. The wrong work costs loyalty.</p>";
        echo "<div class='aside'>" . $form("<button class='ghost'>Keep at your right hand</button><small>{$gift}" . ($trade['gives'][0] === 'crime_success' ? ($gift === 1 ? ' point' : ' points') : '%') . " {$trade['what']}, and no errands</small>", ['do' => 'right', 'm' => $id]) . '</div>';
    }
    if ($m['last'] !== '' && $state !== 'back') {
        echo "<p class='last'><b>Last time:</b> " . e($m['last']) . '</p>';
    }
    if ($m['errand'] === '') {
        echo "<details class='leave' id='leave{$id}'><summary>Let them go</summary>" . $form("<button class='danger'>Let " . e($m['name']) . ' go</button>', ['do' => 'leave', 'm' => $id]) . '</details>';
    }
    echo '</div></section>';

    // ---- the table
    $due = outfit_due($people, $now);
    $wages = array_sum(array_map(fn (array $x): int => outfit_wage($x, $level), $due));
    $drunk = (int)$db->value("SELECT `uses` FROM `v3_perk_uses` WHERE `userid` = ? AND `day` = ? AND `perk` = 'outfit_round'", [$userid, date('Y-m-d', $now)], 0) > 0;
    echo "<div class='table-top'>" . $form("<button class='ghost'" . ($due ? '' : ' disabled') . '>' . ($due ? 'Pay ' . (count($due) === 1 ? 'the one' : 'the ' . count($due)) . ' due a day, ' . money_formatter($wages) : 'Everyone is paid up') . '</button><small>A day each, for anyone with less than a day left</small>', ['do' => 'pay', 'm' => 0])
        . $form("<button class='ghost'" . ($drunk ? ' disabled' : '') . '>Buy a round, ' . money_formatter(outfit_round_price($people, $level)) . '</button><small>' . ($drunk ? 'You already have today' : 'Loyalty up by ' . MCC_OUTFIT_LOYALTY['round'] . ' all round, once a day') . '</small>', ['do' => 'round']) . '</div>';
}

// ---- who is looking for work
if ($places > 0) {
    $full = count($people) >= $places;
    $next = array_filter(array_keys(MCC_OUTFIT_PLACES), fn (int $l): bool => $l > $level);
    $held = $ir['jail'] > 0 || $ir['hospital'] > 0;
    $taken = outfit_hired_today($userid, $here, $now);
    echo '<h4>Looking for work in ' . e(city_name($here)) . "</h4><p class='quiet'>Different faces tomorrow, and in every city. " . ($full ? 'You have as many as you can keep' . ($next ? '. There is room for another at level ' . min($next) : '') . '.' : 'You have room for ' . ($places - count($people)) . ' more.') . "</p><ul class='pool'>";
    foreach (outfit_recruits($userid, $here) as $i => $r) {
        $t = MCC_OUTFIT_TRADES[$r['trade']];
        echo '<li>' . art_face_img($r['face'], 72) . '<div><b>' . e($r['name']) . '</b><span>' . ui_icon($t['icon'], 16) . " {$t['name']}" . ($r['level'] > 1 ? ", level {$r['level']}" : '') . '</span></div><p><b>' . MCC_OUTFIT_STRENGTHS[$r['strength']][0] . '.</b> ' . MCC_OUTFIT_STRENGTHS[$r['strength']][1] . '.<br /><b>'
            . MCC_OUTFIT_FLAWS[$r['flaw']][0] . '.</b> ' . MCC_OUTFIT_FLAWS[$r['flaw']][1] . '.</p>'
            . (isset($taken[$i]) ? "<span class='quiet'>Hired</span>" : $form("<button class='" . ($people ? 'ghost' : '') . "'" . ($full || $held ? ' disabled' : '') . '>Hire for ' . money_formatter(outfit_hire_price($r, $level)) . '</button><small>then ' . money_formatter(outfit_wage($r, $level)) . ' a day</small>', ['do' => 'hire', 'place' => $i])) . '</li>';
    }
    echo '</ul>';
}
echo "<p class='quiet'>If it is somebody to stand beside you that you want, that is another room: <a href='bodyguards.php'>bodyguards</a>.</p>";
$h->endpage();
