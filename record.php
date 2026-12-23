<?php
declare(strict_types=1);
/**
 * LMCodes: a player's record as the police keep it (their counters and where they rank), and the leaderboards.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
/** The charge sheet's headings and the counters under each. A counter that is in none of them goes under the last. */
const RECORD_SHEET = [
    'Theft and robbery' => ['crimes', 'crime_money', 'heists', 'heist_money', 'cars_stolen'],
    'Violence' => ['fights_won', 'bounties', 'bosses', 'boss_damage'],
    'Trade and industry' => ['trade_profit', 'barrels', 'crafted', 'errands', 'shop_buy'],
    'Habits and associates' => ['gym', 'courses', 'story', 'missions', 'daily', 'streak'],
];
$who = in_int('u', 0, $_GET) ?: $userid;
$p = api_player($who);
if ($p === null) {
    page_stop('No file on them', 'Nobody in the city answers to that number.', 'search', 'record.php', 'Your own record');
}
if ($who === $userid) {
    progress_max($userid, 'level', (int)$ir['level']);
}
$totals = progress_all($who);
$ranks = api_ranks($who);
$fights = $db->row("SELECT SUM(`attacker` = ? AND `result` = 'won') AS `won`, SUM(`attacker` = ? AND `result` = 'lost') AS `lost`, SUM(`attacked` = ? AND `result` = 'lost') AS `defended`,
                           SUM(`attacked` = ? AND `result` = 'won') AS `beaten`, COALESCE(SUM(IF(`attacker` = ? AND `stole` > 0, `stole`, 0)), 0) AS `mugged`
                    FROM `attacklogs` WHERE `attacker` = ? OR `attacked` = ?", [$who, $who, $who, $who, $who, $who, $who]);
echo '<h3>' . ($who === $userid ? 'Your Record' : 'Record of ' . e($p['name'])) . "</h3>
<article class='file'><div class='tab'>File " . str_pad((string)$who, 6, '0', STR_PAD_LEFT) . "</div><header><figure>" . art_face_img($who, 150) . "<figcaption>{$who}<small>" . ($p['joined'] > 0 ? date('d.m.Y', $p['joined']) : '') . '</small></figcaption></figure>
<dl><div><dt>Name</dt><dd>' . perk_name($who, $p['name']) . "</dd></div><div><dt>Level</dt><dd>{$p['level']}</dd></div><div><dt>Last seen in</dt><dd>" . e((string)($p['city']['name'] ?? 'Parts unknown')) . '</dd></div>
<div><dt>Known associates</dt><dd>' . ($p['gang'] ? "<a href='gangs.php?action=view&amp;ID={$p['gang']['id']}'>" . e($p['gang']['name']) . '</a>' : 'None') . '</dd></div>
<div><dt>Medals</dt><dd>' . "<a href='achievements.php?u={$who}'>{$p['achievements']}</a>" . '</dd></div><div><dt>On their head</dt><dd>' . ($p['bounty'] > 0 ? money_formatter($p['bounty']) : 'Nothing') . "</dd></div></dl></header>
<div class='sheet'>";
echo $who === $userid ? bests_sheet($userid) : '';
$sheet = RECORD_SHEET;
$rest = array_diff(array_keys(MCC_PROGRESS), array_merge(['level'], ...array_values($sheet)));
array_push($sheet['Habits and associates'], ...array_values(array_filter($rest, fn (string $s): bool => (counter_here($s) || $totals[$s] > 0) && ($who === $userid || !in_array($s, MCC_QUIET_COUNTERS, true)))));
foreach ($sheet as $title => $stats) {
    echo "<section><h4>{$title}</h4><ul>";
    foreach ($stats as $stat) {
        if ($totals[$stat] === 0 && !counter_here($stat)) {
            continue;
        }
        $rank = $ranks[$stat] ?? null;
        echo '<li' . ($totals[$stat] === 0 ? " class='nil'" : '') . '><span>' . e(MCC_PROGRESS[$stat]) . '</span><b>' . (in_array($stat, ['crime_money', 'heist_money', 'trade_profit', 'run_profit'], true) ? money_formatter($totals[$stat]) : number_format($totals[$stat]))
            . '</b><small' . ($rank !== null && $rank <= 3 ? " class='high'" : '') . '>' . ($rank === null ? '' : '#' . number_format($rank)) . '</small></li>';
    }
    echo '</ul></section>';
}
$n = fn (string $k): string => number_format((int)($fights[$k] ?? 0));
echo "</div><p class='brawls'>Picked <b>" . number_format((int)$fights['won'] + (int)$fights['lost']) . '</b> fights and won <b>' . $n('won') . '</b>. Was set upon <b>' . number_format((int)$fights['defended'] + (int)$fights['beaten']) . '</b> times and saw off <b>' . $n('defended') . '</b>. Took <b>' . money_formatter((int)$fights['mugged']) . '</b> from people lying down.</p></article>
<p class="also">' . ($who === $userid ? "<a href='apidocs.php'>Read this from your own tools</a>" : "<a href='viewuser.php?u={$who}'>Their profile</a> <a href='record.php'>Your own record</a>") . '</p>';

$by = in_choice('by', array_keys(MCC_API_TOP), 'level', $_GET);
echo "<h3 id='boards'>Leaderboards</h3><nav class='tabs' aria-label='Leaderboards'>";
foreach (MCC_API_TOP as $k => $label) {
    echo "<a href='record.php?u={$who}&amp;by={$k}#boards'" . ($k === $by ? " class='on' aria-current='page'" : '') . '>' . e($label) . '</a>';
}
echo '</nav>';
$top = api_top($by, 20);
people_prime(array_column($top, 'id'));
echo $top ? "<ol class='people'>" : talk_empty('chart', 'Nobody yet', 'The first name on this board stays there until somebody does better.');
$most = max(1, $top[0]['value'] ?? 1);
foreach ($top as $r) {
    echo people_row(['userid' => $r['id'], 'username' => $r['name']], "<i class='bar'><i style='--v:" . max(1, (int)round($r['value'] / $most * 100)) . "%'></i></i>", '<b>' . number_format($r['value']) . '</b>', "<b class='num'>{$r['rank']}</b>", $r['id'] === $userid);
}
echo $top ? '</ol>' : '';
$h->endpage();
