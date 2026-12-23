<?php
declare(strict_types=1);
/**
 * LMCodes: the skill tree, drawn as a map of three underground lines, and what stands at the end of each (engine/mods/Ability.php).
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$said = '';
$open = in_choice('s', array_keys(MCC_SKILLS), '');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_choice('do', ['learn', 'reset', 'be', 'way', 'turn', 'use', 'fetch'], '', $_POST);
    if (!verify_csrf_code($do === 'use' ? 'ability' : 'skills', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } elseif ($do === 'learn') {
        $key = in_str('s', 20, '', $_POST);
        $why = skill_buy($userid, $key);
        if ($why === null) {
            $n = skill_ranks($userid)[$key];
            $s = MCC_SKILLS[$key];
            $said = play_outcome($n === $s['ranks'] && $s['ranks'] === 1 ? 'jackpot' : 'win', e($s['name']) . ($s['ranks'] > 1 ? ", rank {$n}" : ''), 'You now have: ' . str_replace('<br />', ', ', skill_words($key, $n)) . '.');
        } else {
            $said = play_outcome('info', 'Not learned', e($why));
        }
    } elseif ($do === 'reset') {
        $price = in_int('price', -1, $_POST);
        $why = skill_reset($userid, $price);
        $said = $why === null ? play_outcome('win', 'Clean slate', 'Every point is back in your hands.', ['crystals' => -$price]) : play_outcome('info', 'Nothing was reset', e($why));
        $ir['crystals'] -= $why === null ? $price : 0;
    } elseif ($do === 'be' || $do === 'way') {
        $key = in_choice('a', array_keys(MCC_ABILITIES), 'talk', $_POST);
        $way = in_int('way', 0, $_POST);
        $why = $do === 'be' ? ability_choose($userid, $key) : ability_learn($userid, $key, $way);
        $said = $why !== null ? play_outcome('info', $do === 'be' ? 'Not yet' : 'Not learned', $why) : ($do === 'be'
            ? play_outcome('jackpot', 'You are known for ' . MCC_ABILITIES[$key]['name'], MCC_ABILITIES[$key]['when'] . ' Once a day. You can be known for something else in a week.')
            : play_outcome('win', MCC_ABILITIES[$key]['ways'][$way][0], MCC_ABILITIES[$key]['ways'][$way][1] . ' It is yours for good, and you change between the ways you know as you like.'));
    } elseif ($do === 'turn') {
        $why = ability_turn($userid, in_int('way', 0, $_POST));
        $said = $why === null ? '' : play_outcome('info', 'Not that way', $why);
    } elseif ($do === 'use') {
        $r = ability_use($userid, in_choice('a', array_keys(MCC_ABILITIES), '', $_POST));
        player_refresh();
        $back = in_choice('back', ['criminal.php', 'jail.php', 'chase.php'], '', $_POST);
        $to = $back === 'chase.php' ? ['streets.php', 'Back to the streets'] : ((int)$ir['jail'] > 0 ? ['jail.php', 'Back to your cell'] : ['criminal.php', 'Back to crimes']);
        $said = (isset($r['why']) ? play_outcome('info', 'Not now', $r['why']) : play_outcome(...$r)) . ($back !== '' ? "<p class='ab-back'><a class='btn' href='{$to[0]}'>{$to[1]}</a></p>" : '');
    } elseif ($do === 'fetch') {
        $got = ability_fetch($userid);
        player_refresh();
        $said = is_int($got) ? play_outcome('win', 'He did better for it', 'He counts it out twice, to show you he can.', ['money' => $got]) : play_outcome('info', 'Not now', $got);
    }
}
$rows = ability_rows($userid);
$known = ability_row($userid);
$now = time();
$ranks = array_intersect_key($rows, MCC_SKILLS);
$spent = skill_spent($rows);
$points = max(0, (int)$ir['level'] - $spent);
$price = skill_reset_price(skill_resets($userid));
$token = request_csrf_code('skills');
if ($open === '') {
    // start on something the player can buy now, or else on the first station
    $open = 'fingers';
    foreach (array_keys(MCC_SKILLS) as $key) {
        if (skill_blocked($key, $ranks, $points) === null) {
            $open = $key;
            break;
        }
    }
}
$line = MCC_SKILLS[$open]['line'];

echo '<h3>Skills</h3>' . $said . "<div class='sk-top'><p class='sk-points'><b>{$points}</b> " . ($points === 1 ? 'point' : 'points') . " to spend<small>One for every level. You have used {$spent} of " . (int)$ir['level'] . '.</small></p>';
$sum = skill_sum($ranks);
if ($sum) {
    echo "<details class='sk-sum' id='sk-sum'><summary>What your skills add up to</summary><ul>";
    foreach (MCC_SKILL_WORDS as $kind => [$sign, $rest]) {
        if (isset($sum[$kind])) {
            echo "<li><b>{$sign}{$sum[$kind]}" . (str_starts_with($rest, '%') ? '%</b>' . substr($rest, 1) : '</b>' . $rest) . '</li>';
        }
    }
    echo '</ul></details>';
}
$is = ability_in($rows);
$end = ability_board($rows, $known, (int)$ir['level'], $token, $now);
$there = $is === null && (bool)array_filter(array_keys(MCC_SKILL_LINES), fn (string $l): bool => isset($rows[ability_end($l)]));
echo '</div>' . ability_css() . ability_kept($known, $token, $now) . ($is !== null ? ability_now($is, $rows, $known, $token, $now) : '') . ($there ? $end : '') . "<nav class='sk-tabs' aria-label='Lines'>";
foreach (MCC_SKILL_LINES as $k => $l) {
    $first = array_key_first(array_filter(MCC_SKILLS, fn ($s) => $s['line'] === $k));
    echo "<a href='skills.php?s={$first}' data-line='{$k}'" . ($k === $line ? " aria-current='true'" : '') . '>' . ui_icon($l['icon'], 18) . "{$l['name']}</a>";
}
echo "</nav><div class='sk' data-line='{$line}'>";
foreach (MCC_SKILL_LINES as $k => $l) {
    $mine = array_filter(MCC_SKILLS, fn ($s) => $s['line'] === $k);
    $have = array_sum(array_intersect_key($ranks, $mine));
    $total = array_sum(array_column($mine, 'ranks'));
    // the track: a station every 100 units down; it runs straight, then slants across to the next station
    $track = $lit = '';
    foreach ($mine as $s) {
        foreach ($s['needs'] as $need => $n) {
            [$x1, $y1] = MCC_SKILLS[$need]['at'];
            [$x2, $y2] = $s['at'];
            $slant = min(34, abs($x2 - $x1) * 1.4);
            $d = 'M' . $x1 . ' ' . ($y1 * 100 + 50) . 'V' . ($y2 * 100 + 6 - $slant) . "L{$x2} " . ($y2 * 100 + 6) . 'V' . ($y2 * 100 + 50);
            $track .= $d;
            $lit .= ($ranks[$need] ?? 0) >= $n ? $d : '';
        }
    }
    echo "<section class='sk-line l-{$k}' aria-labelledby='l-{$k}'><header>" . ui_icon($l['icon'], 24) . "<h4 id='l-{$k}'>{$l['name']}</h4><span class='sk-have'>{$have} / {$total}</span><p>{$l['text']}</p></header>
<div class='sk-map'><svg viewBox='0 0 100 500' preserveAspectRatio='none' aria-hidden='true'><path class='track' d='{$track}'/><path class='track lit' d='{$lit}'/></svg>";
    foreach ($mine as $key => $s) {
        $n = $ranks[$key] ?? 0;
        $why = skill_blocked($key, $ranks, $points);
        $shut = (bool)array_filter($s['needs'], fn ($need, $k2) => ($ranks[$k2] ?? 0) < $need, ARRAY_FILTER_USE_BOTH);
        $state = $n >= $s['ranks'] ? 'full' : ($shut ? 'shut' : ($why === null ? 'ready' : 'open'));
        $says = ['full' => 'complete', 'shut' => 'locked', 'ready' => 'you can learn this', 'open' => 'needs a point'][$state];
        echo "<a class='sk-stop is-{$state}" . ($n > 0 ? ' has' : '') . "' href='skills.php?s={$key}' data-skill='{$key}' style='--x:{$s['at'][0]}%;--row:{$s['at'][1]}'" . ($key === $open ? " aria-current='true'" : '') . "><i>" . ui_icon($shut ? 'lock' : ($n >= $s['ranks'] ? 'check' : $s['icon']), 22)
            . "</i><b>{$s['name']}</b><small>{$n}/{$s['ranks']}<span class='sr'>, {$says}</span></small></a>";
    }
    echo '</div></section>';
}
echo "<aside class='sk-side' aria-live='polite'>";
foreach (MCC_SKILLS as $key => $s) {
    $n = $ranks[$key] ?? 0;
    $why = skill_blocked($key, $ranks, $points);
    echo "<section class='sk-card l-{$s['line']}' data-card='{$key}'" . ($key === $open ? '' : ' hidden') . '><header>' . ui_icon($s['icon'], 26) . "<h4>{$s['name']}</h4></header><p class='sk-text'>{$s['text']}</p>
<ol class='sk-ranks'>";
    for ($i = 1; $i <= $s['ranks']; $i++) {
        echo "<li class='" . ($i <= $n ? 'got' : ($i === $n + 1 ? 'next' : '')) . "'><span>" . ($s['ranks'] === 1 ? 'Gives' : "Rank {$i}") . '</span><div>' . skill_words($key, $i) . '</div><em>' . ($i <= $n ? ui_icon('check', 16) . 'yours' : ($i === $n + 1 ? 'next' : '')) . '</em></li>';
    }
    echo '</ol>';
    if ($why === null) {
        echo play_form('skills.php', 'skills', "<button class='big'>Learn it for 1 point</button>", ['do' => 'learn', 's' => $key], '', $token);
    } else {
        echo "<p class='sk-why'>" . ui_icon($n >= $s['ranks'] ? 'check' : 'lock', 18) . e($why) . '</p>';
    }
    echo '</section>';
}
echo '</aside></div>' . ($there ? '' : $end);
if ($spent > 0) {
    echo "<details class='sk-reset' id='sk-reset'><summary>Start again</summary><p>Hands back all {$spent} points to spend differently, and what you are known for with them. Gold does not hurry that: a new choice still waits for its week. "
        . ($price === 0 ? 'The first time is free. After that it costs ' . MCC_SKILL_RESET_STEP . ' gold, then ' . MCC_SKILL_RESET_STEP . ' more each time, and never over ' . MCC_SKILL_RESET_CAP . '.' : "This costs {$price} gold. It never costs more than " . MCC_SKILL_RESET_CAP . '.') . '</p>'
        . ((int)$ir['crystals'] >= $price ? play_form('skills.php', 'skills', "<button class='danger'>" . ($price === 0 ? 'Reset for free' : "Reset for {$price} gold") . '</button>', ['do' => 'reset', 'price' => $price], '', $token) : "<p class='quiet'>You have " . (int)$ir['crystals'] . '.</p>') . '</details>';
}
$h->endpage();
