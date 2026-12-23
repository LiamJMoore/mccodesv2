<?php
declare(strict_types=1);
/**
 * What the streets, a chase and the phone come to, worked out from the encounters as they are written.
 *     php tools/dev/roam_money.php          needs no database
 * It plays the best choice open to anybody (nothing owned, nobody known), for somebody whose stats are usual for their level.
 */
if (PHP_SAPI !== 'cli') {
    exit;
}
$root = dirname(__DIR__, 2);
foreach (['helpers', 'Bonus', 'Progress', 'mods/Heat', 'mods/Chase', 'mods/Streets', 'mods/Phone'] as $f) {
    require_once "{$root}/engine/{$f}.php";
}
$say = fn (float $n): string => str_pad('$' . number_format($n), 14, ' ', STR_PAD_LEFT);
// $city: the general encounters and that city's own, each as likely as it is when it is drawn; 0 for the general ones alone, evenly
$best = function (int $level, int $heat, int $city = 0) : array {
    $sum = ['money' => 0.0, 'all' => 0.0, 'n' => 0, 'heat' => 0.0, 'jail' => 0.0];
    $of = 0;
    foreach (streets_book() as $e) {
        if ((isset($e['face']) && $e['city'] !== (string)$city) || (isset($e['lv']) && ($level < $e['lv'][0] || $level > $e['lv'][1])) || (isset($e['heat']) && ($heat < $e['heat'][0] || $heat > $e['heat'][1])) || isset($e['mem'])) {
            continue;
        }
        $top = null;
        foreach ($e['ways'] as $w) {
            if ($w['need']) {
                continue;
            }
            $worth = streets_worth($w);
            if ($top === null || $worth['all'] > $top[0]['all']) {
                $top = [$worth, $w];
            }
        }
        $p = min(100, $top[1]['odds']) / 100;
        $n = $city === 0 ? 1 : streets_weight($e) * ($e['at'] === ['any'] ? 6 : count($e['at']));
        $of += $n;
        $sum['money'] += $n * $top[0]['money'];
        $sum['all'] += $n * $top[0]['all'];
        $sum['heat'] += $n * ($p * (streets_effects($top[1]['f2'])['h'] ?? 0) + (1 - $p) * ($p < 1 ? streets_effects($top[1]['f3'])['h'] ?? 0 : 0));
        $sum['jail'] += $n * (1 - $p) * ($p < 1 ? streets_effects($top[1]['f3'])['j'] ?? 0 : 0);
        $sum['n']++;
    }
    foreach (['money', 'all', 'heat', 'jail'] as $k) {
        $sum[$k] /= $of;
    }
    return $sum;
};
echo "A day: four bars of energy on the streets, three jobs from the chains, the daily and a seventh of the weekly.\nBeside it, four bars of brave on crimes, by the yardstick, and the missions.\n\n";
echo " level   encounters   units/walk     heat     jail        streets          phone       together   crimes+missions  a bar of walks / of brave\n";
foreach ([1, 5, 20, 50, 100] as $l) {
    $b = $best($l, 1);
    $unit = streets_unit($l);
    $streets = $unit * min(MCC_STREETS_DAY, 4 * MCC_STREETS_WALKS * $b['money']);
    $phone = MCC_PHONE_CHAINS * phone_pay('chain', $l) + phone_pay('day', $l) + phone_pay('week', $l) / 7;
    $bar = (3 + 2 * $l) * (80 + 4 * $l);
    printf("%6d %12d %12.2f %8.1f %8.1f %s %s %s %s %14.0f%%\n", $l, $b['n'], $b['money'], $b['heat'], $b['jail'], $say($streets), $say($phone), $say($streets + $phone), $say(phone_day($l)), 100 * $unit * MCC_STREETS_WALKS * $b['money'] / $bar);
}
echo "\nThe most the streets can pay in a day (before heat's percentage): ";
echo implode(', ', array_map(fn (int $l): string => "level {$l} $" . number_format(streets_unit($l) * MCC_STREETS_DAY), [1, 5, 20, 50, 100])) . "\n";
echo "Units a walk in each city, with its own people in it (level 20): " . implode('  ', array_map(fn (int $c): string => $c . ': ' . number_format($best(20, 1, $c)['money'], 2), range(1, MCC_STREETS_CITIES))) . "\n";
if (in_array('-v', $argv, true)) {
    foreach (streets_book() as $id => $e) {
        echo str_pad($id, 14) . implode('  ', array_map(fn (array $w): string => sprintf('%3d%% %5.2f %5.2f%s', $w['odds'], streets_worth($w)['money'], streets_worth($w)['all'], $w['need'] ? '*' : ''), $e['ways'])) . "\n";
    }
}
// a chase, played by somebody who always takes the likeliest way out, with the gap as it is written
foreach ([[2, 'car'], [3, ''], [5, 'car'], [5, '']] as [$heat, $ride]) {
    $n = ['clean' => 0, 'scrape' => 0, 'caught' => 0];
    for ($i = 0; $i < 4000; $i++) {
        $turns = array_values(array_filter(chase_turns(), fn (array $t): bool => $t['mode'] === ($ride === '' ? 'foot' : 'car')));
        shuffle($turns);
        $gap = MCC_CHASE_START[$heat];
        for ($s = 0; $s < MCC_CHASE_STEPS[1]; $s++) {
            $ways = array_filter($turns[$s]['ways'], fn (array $w): bool => !$w['foot'] && !$w['cost']);
            usort($ways, fn (array $a, array $b): int => $b['odds'] * ($b['gain'] + $b['loss']) - 100 * $b['loss'] <=> $a['odds'] * ($a['gain'] + $a['loss']) - 100 * $a['loss']);
            $gap += random_int(1, 100) <= $ways[0]['odds'] - MCC_CHASE_HOT * ($heat - 2) ? $ways[0]['gain'] : -$ways[0]['loss'];
            $gap = max($s + 1 < MCC_CHASE_STEPS[0] ? 1 : 0, min(MCC_CHASE_CLEAR, $gap));
            if ($s + 1 >= MCC_CHASE_STEPS[0] && ($gap === 0 || $gap === MCC_CHASE_CLEAR)) {
                break;
            }
        }
        $n[$gap === MCC_CHASE_CLEAR ? 'clean' : ($gap === 0 ? 'caught' : 'scrape')]++;
    }
    echo "Chased at heat {$heat}, " . ($ride === '' ? 'on foot' : 'in a car') . ': ' . implode(', ', array_map(fn (string $k): string => round($n[$k] / 40) . "% {$k}", array_keys($n))) . "\n";
}
