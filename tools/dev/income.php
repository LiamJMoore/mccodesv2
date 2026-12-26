<?php
/**
 * LMCodes: everything the game pays in a day, side by side:  php tools/dev/income.php
 *
 * For somebody who does all of it, every day, sensibly: nobody does. It is here because each part of the game was
 * weighed by itself, and a dozen things that each pay "a tenth of a day" are a day. Where a part has a function that says
 * what it pays, that is what is used; the others are the figures from the head of their own file, which came from playing
 * them (see MEASURED). Left out: companies, which have costs and a yard of their own (firms.php), and the streets, which take
 * the energy the gym would have had (roam_money.php). No database. Exits 1 if the total runs away from the table in engine/mods/Payday.php, and
 * tests/engine.php runs it. Add a line here with anything new that pays money.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
$root = dirname(__DIR__, 2);
foreach (['helpers', 'Bonus', 'Progress', 'mods/Payday', 'mods/Season', 'mods/Heist', 'mods/SharesModel', 'mods/Stocks', 'mods/Work', 'mods/Careers', 'mods/SyndicatePlans', 'mods/Syndicate', 'mods/ResidentFirms', 'mods/Streets', 'mods/WeatherStation', 'mods/ScorePlaces', 'mods/ScoreNight', 'mods/Score'] as $f) {
    require_once "{$root}/engine/{$f}.php";
}
/** What a day of it cleared, at levels 5, 20 and 50, when it was measured: dollars, between them a straight line, and past 50 the last. */
const MEASURED = ['Cars and races' => [8000, 18000, 60000], 'The garden' => [2200, 4500, 7500], 'Card rooms' => [1500, 6000, 15000], 'Horses' => [230, 3500, 22000], 'Pets, well read' => [240, 240, 240]];
/** What does not follow such a line: the level it was measured at and what a day of it cleared. The first is where it opens; past the last it stays as it is. */
const MEASURED_AT = [
    'Rackets' => [2 => 480, 5 => 1380, 10 => 2920, 14 => 4580, 15 => 7100, 20 => 10870, 50 => 48660],    // tools/dev/rackets_money.php, with the block a gang adds, as everybody here is in one
    'Hunting' => [8 => 1160, 10 => 1560, 20 => 4760, 35 => 16600, 50 => 26000, 100 => 51400],    // php tests/v4/hunter_cases.php sums
    'The club' => [5 => 580, 10 => 1600, 15 => 2550, 20 => 6300, 50 => 29300],    // tests/v4/club_sums.php, with the house such an owner would have by then
    'The corner' => [1 => 0, 5 => 560, 10 => 1890, 15 => 3470, 20 => 5300, 50 => 23300],    // tools/dev/corner_sim.php --life
    'Machine halls' => [12 => 2200, 20 => 7300, 30 => 19000, 50 => 41000],    // the best that is known, from the head of engine/mods/Lab.php
];
/** The same for what is paid by pay_level(): dollars for each of those levels. */
const BY_LEVEL = ['The still' => 800, 'The outfit' => 695, 'The Underground' => 1000, 'The case file' => 700, 'The powers' => 320];
/** And what is written as a share of an ordinary day: percent. Plant on the Grid is not here, as the Investment Bank is not: the same money brings much the same in either (tools/dev/grid_sim.php). */
const BY_DAY = ['The port' => 6.6, 'People you know' => 2.8, 'The phone' => 10.6, 'The long con' => 5, 'Nights over a precinct' => 2.4, 'What Grist wants to see' => 1.2, 'Darkroom, funny money' => 4, 'The Drafting Room' => 3, 'Breaking in' => 4.3, 'The Night Mail' => 7, 'The night roads' => 6, 'Night work' => 2.8, 'Names unmasked' => 1.3, 'Landmarks' => 4.7, 'Housebreaking' => 5.7, 'Letting to residents' => 1.8,
    'Grid control' => 4.3, 'Cars, to those who ask' => 0.7, 'Residents in trouble' => 2];
/** The same, for what is paid by days_share(): percent of a day's work, which past level 40 is more than an ordinary day. */
const BY_WORK = ['Spying' => 5.5, 'A crisis' => 3.2, 'Margin\'s sheet' => 1.5, 'The railway\'s copper' => 1.5];
/** Percent of its whole haul that one careful player with three hired hands brings home from each place, before anybody is paid: tools/dev/score_odds.php. */
const SCORE_KEPT = ['meridew' => 75, 'corvane' => 69, 'ashmoor' => 62, 'aurelia' => 65, 'mint' => 62, 'halcyon' => 49, 'greywater' => 41, 'hardcastle' => 62, 'evangeline' => 60];
/** The day on which tools/dev/economy.php has a steady player reach each level. What shares bring depends on what has been put by, so on time. */
const REACHED = [1 => 0, 5 => 1, 10 => 7, 15 => 19, 20 => 39, 30 => 93, 40 => 154, 50 => 218, 75 => 389, 100 => 577];

/**
 * A day's wage in the city by level: from tools/dev/careers_sim.php, the career that pays best at about that time. The wage itself is as old as
 * crime and asks for no more, so it counts as part of the ordinary day; what shifts add to it is a line of its own.
 */
const CITY_JOB = [1 => 350, 5 => 900, 10 => 1850, 15 => 7600, 20 => 18000, 30 => 39000, 50 => 70000, 75 => 165000, 100 => 230000];
/** The first level at which there is any of it. */
const FROM_LEVEL = ['Spying' => 5, 'The Night Mail' => 5, 'Night work' => 10, 'Names unmasked' => 5, 'Breaking in' => 12, 'Landmarks' => 22, 'Housebreaking' => 4, 'The night roads' => 5, 'The long con' => 12, 'Grid control' => 12, 'Margin\'s sheet' => 12, 'The railway\'s copper' => 12, 'Cars, to those who ask' => 12];

$measured = function (array $m, int $level): float {
    if ($level <= 5) {
        return $m[0] * $level / 5;
    }
    return $level <= 20 ? $m[0] + ($m[1] - $m[0]) * ($level - 5) / 15 : $m[1] + ($m[2] - $m[1]) * (min(50, $level) - 20) / 30;
};
$between = function (array $at, int $level): float {
    [$from, $was] = [0, 0.0];
    foreach ($at as $l => $pays) {
        if ($level <= $l) {
            return $level === $l ? (float)$pays : ($from === 0 ? 0.0 : $was + ($pays - $was) * ($level - $from) / ($l - $from));
        }
        [$from, $was] = [$l, (float)$pays];
    }
    return $was;
};
/** What the best of the big scores a level is let into comes to in a day: the game's own stake, less the hired hands, whoever is inside, and what can only be bought beforehand. */
function score_a_day(int $level): float
{
    $best = 0.0;
    $cut = MCC_SCORE_INSIDE_CUT + array_sum(array_map(fn (string $who): int => score_people()[$who]['cut'], ['ada', 'boxer', 'swann']));
    foreach (SCORE_KEPT as $job => $kept) {
        if (score_place($job)['level'] <= $level) {
            $best = max($best, score_stake($job) * $kept / 100 * (100 - $cut) / 100 - score_prep_price($job, 'van') - score_prep_price($job, 'insider'));
        }
    }
    return $best * 86400 / MCC_SCORE_REST;
}
function city_wage(int $level): int
{
    $wage = 0;
    foreach (CITY_JOB as $from => $pay) {
        $wage = $level >= $from ? $pay : $wage;
    }
    return $wage;
}
$levels = [1, 5, 10, 15, 20, 30, 40, 50, 75, 100];
$rows = [];
foreach ($levels as $l) {
    $brave = 3 * (2.4 * $l + 9.6) * (80 + 4 * $l);                     // the yardstick at the head of engine/mods/Heist.php
    $rows['Heists, four a day'][$l] = 4 * 1.22 * $brave * MCC_HEIST_PAY_PERCENT / 100;
    $rows['Gang operations'][$l] = syn_day($l);
    $rows['Season pass, the free side'][$l] = array_sum(array_map(fn (int $t): int => season_reward($t, $l)['free']['money'], range(1, MCC_SEASON_TIERS))) / 30;
    $rows['A good shift, well liked'][$l] = city_wage($l) * (MCC_CAREER_LIKED_PAY + MCC_CAREER_MARKS[3][1]) / 100;
    $rows['A law on wages'][$l] = city_wage($l) * 3 / 100 * 14 / 28;    // engine/mods/NationLaws.php: three percent for two weeks at the very most, and then not again for two
    foreach (MEASURED as $name => $m) {
        $rows[$name][$l] = $measured($m, $l);
    }
    foreach (MEASURED_AT as $name => $at) {
        $rows[$name][$l] = $between($at, $l);
    }
    $rows['Big scores'][$l] = score_a_day($l);
    $rows['The weather'][$l] = 2.7 * streets_unit($l);                 // a usual day of it: the head of engine/mods/WeatherStation.php
    foreach (BY_LEVEL as $name => $each) {
        $rows[$name][$l] = $each * pay_level($l, 50);
    }
    foreach (BY_DAY as $name => $percent) {
        $rows[$name][$l] = $l < (FROM_LEVEL[$name] ?? 1) ? 0 : ordinary_day($l) * $percent / 100;
    }
    foreach (BY_WORK as $name => $percent) {
        $rows[$name][$l] = $l < (FROM_LEVEL[$name] ?? 1) ? 0 : days_work($l) * $percent / 100;
    }
}
// Shares: somebody who keeps half of all they ever earned in them, and spends the other half, up to what their level may hold. Nobody keeps so much
$put = $was = 0.0;
$before = 1;
foreach ($levels as $l) {
    $all = days_work($l) * 1.63 + array_sum(array_column($rows, $l));
    $put += (REACHED[$l] - REACHED[$before]) * ($was + $all) / 2 / 2;
    $rows['Shares, held'][$l] = MCC_SHARE_GAIN * $put;
    [$was, $before] = [$all, $l];
}
$print = function (string $name, array $r) use ($levels): void {
    printf("%-28s%s\n", $name, implode('', array_map(fn (int $l): string => str_pad(number_format($r[$l]), 12, ' ', STR_PAD_LEFT), $levels)));
};
$print('Level', array_combine($levels, $levels));
$day = array_combine($levels, array_map(fn (int $l): float => days_work($l) * 1.63 + city_wage($l), $levels));
$print('Crime, missions, daily, wage', $day);
$sum = array_fill_keys($levels, 0.0);
$bad = [];
foreach ($rows as $name => $r) {
    $print("  {$name}", $r);
    foreach ($levels as $l) {
        $sum[$l] += $r[$l];
    }
}
$print('All of that beside it', $sum);
// a wage too, for a post in a resident's company (engine/mods/ResidentFirms.php): it asks for nothing, like the city's. Shown and judged by itself, so that it makes no room
// for anything else: the rest must be within bounds without it, and all of it together with it
$post = array_combine($levels, array_map(fn (int $l): float => ordinary_day($l) * MCC_RESIDENT_POST_PAY / 100, $levels));
$print("A post in a resident's company", $post);
echo str_pad('  as a share of the day', 28);
foreach ($levels as $l) {
    $share = $sum[$l] / $day[$l];
    echo str_pad(round($share * 100) . '%', 12, ' ', STR_PAD_LEFT);
    // the first levels are over in a day or two; from ten on, everything at once may be about three ordinary days. The figures are measured, not exact, so there is a little room
    if ($share > ($l < 10 ? 3.75 : 3.25)) {
        $bad[] = $l;
    }
    if (($sum[$l] + $post[$l]) / ($day[$l] + $post[$l]) > ($l < 10 ? 3.75 : 3.25) || $post[$l] > 0.05 * $day[$l]) {
        $bad[] = "{$l} (the post)";
    }
    foreach ($rows as $name => $r) {
        if ($l >= 10 && $r[$l] > 1.25 * $day[$l]) {
            $bad[] = "{$l} ({$name})";
        }
    }
}
echo "\n", str_pad('  and with the post', 28), implode('', array_map(fn (int $l): string => str_pad(round(($sum[$l] + $post[$l]) / $day[$l] * 100) . '%', 12, ' ', STR_PAD_LEFT), $levels));
echo "\n", $bad ? 'TOO MUCH at level ' . implode(', ', $bad) . "\n" : "Within bounds.\n";
exit($bad ? 1 : 0);
