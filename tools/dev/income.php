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
foreach (['helpers', 'Bonus', 'Progress', 'mods/Payday', 'mods/Season', 'mods/Heist', 'mods/SharesModel', 'mods/Stocks', 'mods/Work', 'mods/Careers', 'mods/SyndicatePlans', 'mods/Syndicate', 'mods/ResidentFirms'] as $f) {
    require_once "{$root}/engine/{$f}.php";
}
/** What a day of it cleared, at levels 5, 20 and 50, when it was measured: dollars, between them a straight line, and past 50 the last. */
const MEASURED = ['Cars and races' => [8000, 18000, 60000], 'The garden' => [2200, 4500, 7500], 'Rackets' => [900, 7700, 36000], 'Card rooms' => [1500, 6000, 15000], 'Horses' => [230, 3500, 22000], 'Pets, well read' => [240, 240, 240]];
/** The same for what is paid by pay_level(): dollars for each of those levels. */
const BY_LEVEL = ['The still' => 800, 'The outfit' => 695, 'The Underground' => 1000, 'The case file' => 700, 'The powers' => 320];
/** And what is written as a share of an ordinary day: percent. Plant on the Grid is not here, as the Investment Bank is not: the same money brings much the same in either (tools/dev/grid_sim.php). */
const BY_DAY = ['Hunting' => 6, 'The port' => 6.6, 'The corner' => 6, 'The club' => 6, 'People you know' => 2.8, 'The phone' => 10.6, 'The long con' => 5, 'Big scores' => 7, 'Nights over a precinct' => 2.4, 'Weather, arms, a crisis' => 5, 'Darkroom, funny money' => 4, 'Spying' => 5, 'The Drafting Room' => 3, 'Breaking in' => 4.3, 'The Night Mail' => 7, 'The night roads' => 6, 'Night work' => 4.1, 'Landmarks' => 4.7, 'Housebreaking' => 5.7, 'Letting to residents' => 1.8,
    'Machine halls' => 12, 'Grid control' => 4.3, 'Margin\'s sheet' => 1.5, 'The railway\'s copper' => 1.5, 'Cars, to those who ask' => 0.7];
/** The day on which tools/dev/economy.php has a steady player reach each level. What shares bring depends on what has been put by, so on time. */
const REACHED = [1 => 0, 5 => 1, 10 => 7, 15 => 19, 20 => 39, 30 => 93, 40 => 154, 50 => 218, 75 => 389, 100 => 577];

/**
 * A day's wage in the city by level: from tools/dev/careers_sim.php, the career that pays best at about that time. The wage itself is as old as
 * crime and asks for no more, so it counts as part of the ordinary day; what shifts add to it is a line of its own.
 */
const CITY_JOB = [1 => 350, 5 => 900, 10 => 1850, 15 => 7600, 20 => 18000, 30 => 39000, 50 => 70000, 75 => 165000, 100 => 230000];
/** The first level at which there is any of it. */
const FROM_LEVEL = ['Breaking in' => 12, 'Landmarks' => 22, 'Housebreaking' => 4, 'The night roads' => 5, 'The long con' => 12, 'Machine halls' => 12, 'Grid control' => 12, 'Margin\'s sheet' => 12, 'The railway\'s copper' => 12, 'Cars, to those who ask' => 12];

$measured = function (array $m, int $level): float {
    if ($level <= 5) {
        return $m[0] * $level / 5;
    }
    return $level <= 20 ? $m[0] + ($m[1] - $m[0]) * ($level - 5) / 15 : $m[1] + ($m[2] - $m[1]) * (min(50, $level) - 20) / 30;
};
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
    foreach (MEASURED as $name => $m) {
        $rows[$name][$l] = $measured($m, $l);
    }
    foreach (BY_LEVEL as $name => $each) {
        $rows[$name][$l] = $each * pay_level($l, 50);
    }
    foreach (BY_DAY as $name => $percent) {
        $rows[$name][$l] = $l < (FROM_LEVEL[$name] ?? 1) ? 0 : ordinary_day($l) * $percent / 100;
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
