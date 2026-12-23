<?php
declare(strict_types=1);

/**
 * Honours: a level in everything a player does over and over, which never stops climbing. A medal is won once; an honour
 * is a number that goes up. It pays nothing and helps with nothing: it is there to be seen.
 *
 * Nothing is stored. The level follows from the counters in engine/Progress.php, so everybody has had theirs since the day
 * they joined. To give a counter an honour, add a line; to change how fast one climbs, change its first step.
 */
/** counter => [what it is called, how many for the first level, its icon] */
const MCC_HONOURS = [
    'crimes' => ['Crime', 10, 'mask'], 'capers' => ['Craft', 5, 'check'], 'heists' => ['Heists', 1, 'vault'], 'fights_won' => ['Fighting', 2, 'fist'], 'bounties' => ['Bounties', 1, 'crosshair'],
    'bosses' => ['Most Wanted', 1, 'target'], 'hunts' => ['Manhunts', 1, 'eye'], 'gym' => ['Training', 25, 'dumbbell'], 'missions' => ['Missions', 3, 'flag'], 'cars_stolen' => ['Car theft', 2, 'car'],
    'races_won' => ['Racing', 1, 'clock'], 'runs' => ['Smuggling', 2, 'crate'], 'travel' => ['Travel', 3, 'plane'], 'barrels' => ['Distilling', 2, 'barrel'], 'shifts' => ['Company work', 3, 'briefcase'],
    'crafted' => ['Making', 2, 'hammer'], 'relics' => ['Digging', 2, 'pick'], 'cases' => ['Detection', 1, 'book'], 'errands' => ['Running a crew', 4, 'users'], 'pots' => ['Cards', 2, 'star'],
];
const MCC_HONOUR_GROWTH = 1.2;             // each level asks for this much more than the one before
const MCC_HONOUR_SHOWN = 6;                // on a profile
const MCC_HONOUR_METALS = [0, 10, 25, 50]; // from which level it is bronze, silver, gold and black (engine/mods/Medals.php)

/** How many it takes in all to reach a level. */
function honour_needs(string $stat, int $level): int
{
    return $level < 1 ? 0 : (int)ceil(round(MCC_HONOURS[$stat][1] * (MCC_HONOUR_GROWTH ** $level - 1) / (MCC_HONOUR_GROWTH - 1), 6));
}

/** The level a count has reached. */
function honour_level(string $stat, int $done): int
{
    if ($done < MCC_HONOURS[$stat][1]) {
        return 0;
    }
    $level = (int)floor(log(1 + $done * (MCC_HONOUR_GROWTH - 1) / MCC_HONOURS[$stat][1], MCC_HONOUR_GROWTH));
    while (honour_needs($stat, $level + 1) <= $done) {          // the sum above is out by a hair now and then
        $level++;
    }
    while ($level > 0 && honour_needs($stat, $level) > $done) {
        $level--;
    }
    return $level;
}

/** A player's honours, highest first: [counter => ['level', 'done', 'from', 'next']]. $totals is what progress_all() returns. With $all, those not begun too, when their page is in the game. */
function honours(array $totals, bool $all = false): array
{
    $out = [];
    foreach (MCC_HONOURS as $stat => $h) {
        $done = (int)($totals[$stat] ?? 0);
        $level = honour_level($stat, $done);
        if ($level > 0 || ($all && counter_here($stat))) {
            $out[$stat] = ['level' => $level, 'done' => $done, 'from' => honour_needs($stat, $level), 'next' => honour_needs($stat, $level + 1)];
        }
    }
    uasort($out, fn (array $a, array $b): int => $b['level'] <=> $a['level']);
    return $out;
}

/** One honour, drawn: an enamel plate with its picture, and the level on a brass tab below. $part, 0 to 1, draws how far it is to the next. */
function honour_svg(string $stat, int $level, int $size = 64, ?float $part = null): string
{
    $metal = 0;
    foreach (MCC_HONOUR_METALS as $i => $from) {
        $metal = $level >= $from ? $i : $metal;
    }
    [, $face, $edge, $mark] = $level > 0 ? MCC_MEDAL_METALS[$metal] : ['', '#2A2A2F', '#3B3A3C', '#7D7A72'];
    [$cloth] = MCC_MEDAL_SHELVES[medal_shelf($stat)][2] ?? ['#2F3A46'];
    $cloth = $level > 0 ? $cloth : '#1D1D21';
    $plate = 'M36 3L64 14V40Q64 58 36 70 8 58 8 40V14z';
    $arc = $part === null ? '' : "<path d='{$plate}' pathLength='100' fill='none' stroke='#F2CF6B' stroke-width='4' stroke-dasharray='" . round(max(0, min(1, $part)) * 100, 1) . " 100' stroke-linejoin='round'/>";
    return "<svg class='honour-art' viewBox='0 0 72 88' width='{$size}' height='" . (int)round($size * 88 / 72) . "' aria-hidden='true'><path d='{$plate}' fill='{$cloth}' stroke='{$edge}' stroke-width='4' stroke-linejoin='round'/>"
        . "<path d='M36 10L58 18.500V32Q36 24 14 32V18.500z' fill='#fff' opacity='.09'/>{$arc}<g transform='translate(20.400 15) scale(1.3)' fill='none' stroke='" . ($level > 0 ? '#F1EDE2' : '#7D7A72') . "' stroke-width='1.9' stroke-linecap='round' stroke-linejoin='round'><path d='" . MCC_ICONS[MCC_HONOURS[$stat][2]] . "'/></g>"
        . "<path d='M15 58h42l5 11-5 15H15l-5-15z' fill='{$face}' stroke='{$edge}' stroke-width='2' stroke-linejoin='round'/><text x='36' y='78.500' text-anchor='middle' font-size='22' font-weight='900' fill='{$mark}' font-family='var(--disp)'>{$level}</text></svg>";
}

/** The highest of them, for a profile. The page of medals has them all. How far the next one is stays the player's own business. */
function honours_row(int $id, array $totals): string
{
    $have = honours($totals);
    if (!$have) {
        return '';
    }
    $o = '';
    foreach (array_slice($have, 0, MCC_HONOUR_SHOWN, true) as $stat => $h) {
        $o .= '<li>' . honour_svg($stat, $h['level'], 60) . '<span>' . MCC_HONOURS[$stat][0] . "</span><em class='vh'> level {$h['level']}</em></li>";
    }
    return "<ul class='honours'>{$o}" . (count($have) > MCC_HONOUR_SHOWN ? "<li class='more'><a href='achievements.php?u={$id}#honours'>all " . count($have) . '</a></li>' : '') . '</ul>';
}
