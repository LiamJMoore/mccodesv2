<?php
/**
 * LMCodes: what going out while a happening is on pays in a day, beside a day's crime and what the happening's own bonus is worth.
 *
 *     php tools/dev/tonight_sim.php
 *
 * The bonus: somebody who empties their brave eight times a day does it once or twice in three hours. This counts once for each of the day's two.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
chdir(dirname(__DIR__, 2));
require 'engine/mods/Payday.php';
require 'engine/mods/Tonight.php';
$book = tonight_book();
$half = function (array $ways, int $level, string $how): float {       // the mean of the things there are to do, or the safest, or the boldest
    $worth = array_map(fn (array $w): float => MCC_TONIGHT_KINDS[$w['kind']][0] / 100 * tonight_pay($w['kind'], $level), $ways);
    return $how === 'mean' ? array_sum($worth) / count($worth) : ($how === 'least' ? min($worth) : max($worth));
};
printf("%5s %12s %10s %10s %10s %9s %16s\n", 'level', "day's crime", 'least', 'mean', 'most', '% of day', '+20% on 2 of 8');
foreach ([1, 5, 20, 50, 100] as $level) {
    $sum = ['least' => 0.0, 'mean' => 0.0, 'most' => 0.0];
    foreach ($sum as $how => $_) {
        foreach ($book as $b) {
            $after = array_map(fn (array $t): float => $half($t['ways'], $level, $how), $b['turns']);
            $sum[$how] += 2 * ($half($b['ways'], $level, $how) + array_sum($after) / 3) / count($book);        // two happenings a day, both halves of each
        }
    }
    $day = days_work($level);
    printf("%5d %12s %10s %10s %10s %8.1f%% %16s\n", $level, number_format($day), number_format($sum['least']), number_format($sum['mean']), number_format($sum['most']), 100 * $sum['most'] / ordinary_day($level), number_format($day * 0.2 * 2 / 8));
}
echo "It costs four times " . MCC_TONIGHT_ENERGY . "% of a full bar of energy. No experience, no gold, nothing that can be passed on.\n";
