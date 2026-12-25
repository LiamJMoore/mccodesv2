<?php
declare(strict_types=1);
/**
 * LMCodes: achievements, as medals in a case. Shows your own, or another player's with ?u=<id>; ?m=<medal> takes one out to look at.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$who = in_int('u', 0, $_GET) ?: $userid;
$name = $who === $userid ? null : $db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$who]);
if ($who !== $userid && $name === null) {
    page_stop('No such player', 'Nobody in the city answers to that number.', 'user', 'achievements.php', 'Your own medals');
}
if ($who === $userid) {
    progress_max($userid, 'level', (int)$ir['level']);       // players from before v3 get credit for the level they are on
}
$mine = $who === $userid;
$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_code('medals', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } elseif (in_choice('do', ['past', 'wear'], '', $_POST) === 'past') {
        $paid = achievements_past_take($userid);
        $said = $paid > 0 ? play_outcome('win', 'For services rendered', 'Somebody kept count after all.', ['money' => $paid]) : play_outcome('info', 'Nothing waiting', 'That has been paid.');
    } else {
        $why = medal_wear($userid, in_str('m', 32, '', $_POST));
        $said = $why === null ? play_outcome('win', 'It is on your profile', "Everybody who looks you up sees it. <a href='viewuser.php?u={$userid}'>Your profile</a>") : play_outcome('info', 'Not worn', e($why));
    }
}
$earned = array_intersect_key(achievements_earned($who), MCC_ACHIEVEMENTS);
if (!$mine) {
    $earned = achievements_public($earned);
}
$totals = progress_all($who);
$case = medal_case($earned, $mine ? $totals : []);
if (!$mine) {
    unset($case['quiet']);
}
$metals = medal_metals();
$token = $mine ? request_csrf_code('medals') : '';          // one for both forms: a second would end the first
$of = array_sum(array_map('count', $case));
$counts = progress_for_medals($who, $totals);                // what is said of a medal goes by these, and the honours by all of it
$done = fn (array $a): float => min(1, ($counts[$a['stat']] ?? 0) / $a['target']);
$worth = fn (string $k): string => money_formatter(MCC_ACHIEVEMENTS[$k]['money']) . (MCC_ACHIEVEMENTS[$k]['crystals'] ? ' and ' . MCC_ACHIEVEMENTS[$k]['crystals'] . ' gold' : '') . (achievement_merit($k) ? ', and a merit' : '');
$short = fn (int $n): string => $n >= 1000000 ? rtrim(rtrim(number_format(floor($n / 10000) / 100, 2), '0'), '.') . 'm' : ($n >= 10000 ? number_format(intdiv($n, 1000)) . 'k' : number_format($n));

echo "<header class='case-top'>" . ($name === null ? '' : art_face_img($who, 64)) . '<div><h3>' . ($name === null ? 'Your Achievements' : 'Achievements of ' . e((string)$name)) . "</h3><p class='lede'>" . count($earned) . " of {$of} medals."
    . ($name === null ? " The older ones are worth a merit: <a href='merits.php'>spend your merits</a>." : " <a href='viewuser.php?u={$who}'>Their profile</a>") . '</p></div></header>' . $said;

// one medal, taken out of the case
$one = in_choice('m', $case ? array_merge(...array_values($case)) : [], '', $_GET);
if ($one !== '') {
    $a = MCC_ACHIEVEMENTS[$one];
    $have = isset($earned[$one]);
    [$n, $people] = achievement_holders($one);
    $quiet = in_array($a['stat'], MCC_QUIET_COUNTERS, true);
    echo "<section class='one' id='one'>" . medal_svg($one, $have, 190) . '<div><h4>' . e($a['name']) . '</h4><p>' . e(achievement_goal($a)) . '.</p><dl><div><dt>' . MCC_MEDAL_METALS[$metals[$one]][0] . '</dt><dd>'
        . ($n === 0 ? 'Nobody has it yet' : ($have && $n === 1 ? ($mine ? 'Nobody else has it' : 'Only they have it') : number_format($n) . ' of ' . number_format($people) . ' people have it')) . "</dd></div><div><dt>Worth</dt><dd>" . $worth($one) . '</dd></div>'
        . ($have ? '<div><dt>' . ($mine ? 'Yours since' : 'Theirs since') . '</dt><dd>' . date('j F Y', $earned[$one]) . '</dd></div>' : ($mine ? '<div><dt>So far</dt><dd>' . $short(min($a['target'], $counts[$a['stat']] ?? 0)) . ' of ' . $short($a['target']) . '</dd></div>' : '')) . '</dl>';
    if ($have && $mine) {
        echo $quiet ? "<p class='quiet'>Nobody else is shown this one.</p>" : (medal_worn($userid) === $one ? "<p class='quiet'>You are known by it, on your profile.</p>" : play_form('achievements.php?m=' . $one, 'medals', '<button>Be known as ' . e($a['name']) . '</button>', ['do' => 'wear', 'm' => $one], '', $token));
    }
    echo "<p><a href='achievements.php" . ($mine ? '' : "?u={$who}") . "'>Put it back</a></p></div></section>";
}
[$old, $owed] = $mine ? achievements_past($userid) : [0, 0];
if ($owed > 0) {
    echo "<section class='owedm'><div><h4>For what you had already done</h4><p>" . ($old === 1 ? 'One medal was made' : number_format($old) . ' medals were made') . ' after you had earned ' . ($old === 1 ? 'it' : 'them') . '. On the wall, and paid for once.</p></div>'
        . play_form('achievements.php', 'medals', '<button>Take ' . money_formatter($owed) . '</button>', ['do' => 'past'], '', $token) . '</section>';
}

// what is nearly in reach, or, in another player's case, nothing: their near misses are their own business
if ($name === null && $one === '') {
    $near = [];
    foreach ($case as $keys) {
        foreach ($keys as $key) {
            if (!isset($earned[$key]) && $done(MCC_ACHIEVEMENTS[$key]) > 0) {
                $near[$key] = $done(MCC_ACHIEVEMENTS[$key]);
            }
        }
    }
    arsort($near);
    if ($near) {
        echo "<section class='near'><h4>Nearly yours</h4><ul>";
        foreach (array_slice($near, 0, 3, true) as $key => $part) {
            $a = MCC_ACHIEVEMENTS[$key];
            echo '<li>' . medal_svg($key, false, 44) . '<div><b>' . e($a['name']) . '</b><span>' . e(achievement_goal($a)) . "</span><i class='bar'><i style='--v:" . (int)floor($part * 100) . "%'></i></i></div></li>";
        }
        echo '</ul></section>';
    }
}
$rows = honours($totals, $name === null);
if ($rows) {
    echo "<section class='near' id='honours'><h4>Honours</h4><p class='lede'>" . ($name === null ? 'A level in everything you do. They never stop climbing, and everybody sees your highest on your profile.' : 'A level in everything they do.') . "</p><ul class='honours'>";
    foreach ($rows as $stat => $r) {
        echo '<li' . ($r['level'] < 1 ? " class='none'" : '') . '>' . honour_svg($stat, $r['level'], 72, $name === null ? ($r['done'] - $r['from']) / max(1, $r['next'] - $r['from']) : null) . '<span>' . MCC_HONOURS[$stat][0] . "</span><em class='vh'> level {$r['level']}</em>"
            . ($name === null ? '<small>' . $short($r['next'] - $r['done']) . ' more for ' . ($r['level'] + 1) . '</small>' : '') . '</li>';
    }
    echo '</ul></section>';
}
echo "<div class='case'>";
foreach ($case as $shelf => $keys) {
    $here = count(array_intersect($keys, array_keys($earned)));
    echo "<section><ul>";
    foreach ($keys as $key) {
        $a = MCC_ACHIEVEMENTS[$key];
        $have = isset($earned[$key]);
        $now = min($a['target'], $counts[$a['stat']] ?? 0);
        echo '<li class="' . ($have ? 'have' : 'want') . '">' . medal_svg($key, $have) . "<b><a href='achievements.php?" . ($mine ? '' : "u={$who}&amp;") . "m={$key}'>" . e($a['name']) . '</a></b><span>' . e(achievement_goal($a)) . '</span><small>'
            . ($have ? 'Unlocked ' . date('j M Y', $earned[$key]) . "<em class='vh'>, " . strtolower(MCC_MEDAL_METALS[$metals[$key]][0]) . '</em>' : ($now > 0 && $a['target'] > 1 ? $short($now) . ' of ' . $short($a['target']) . '. ' : '') . 'Pays ' . $worth($key)) . '</small></li>';
    }
    echo '</ul><h4><span>' . (MCC_MEDAL_SHELVES[$shelf][0] ?? 'Odds and ends') . "</span> <small>{$here} of " . count($keys) . '</small></h4></section>';
}
echo '</div>';
$h->endpage();
