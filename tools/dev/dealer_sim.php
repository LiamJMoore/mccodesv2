<?php
declare(strict_types=1);
/**
 * LMCodes: what the showroom puts into a pocket and what it takes out.
 *     php tools/dev/dealer_sim.php          needs no database
 * In: Norris pays more than the fence for two cars a week that were taken off the street, and nothing else here pays anybody.
 * Out: what a car costs to buy and what is lost when it is sold again, whatever way out is taken: the fence, the ship, or letting it go back.
 */
if (PHP_SAPI !== 'cli') {
    exit;
}
$root = dirname(__DIR__, 2);
foreach (['helpers', 'Formula', 'Economy', 'mods/Payday', 'Bonus', 'Progress', 'Art', 'mods/Turf', 'mods/Heat', 'mods/Chase', 'mods/Streets', 'mods/ModernCars', 'mods/Motors', 'mods/Port', 'mods/PortDeal', 'mods/ShowroomTalk', 'mods/Showroom'] as $f) {
    if (is_file("{$root}/engine/{$f}.php")) {
        require_once "{$root}/engine/{$f}.php";
    }
}
mt_srand(7);
$say = fn (float $n): string => str_pad('$' . number_format($n), 14, ' ', STR_PAD_LEFT);
$start = strtotime('2026-01-05 12:00:00');
$bad = 0;

echo "What Norris adds, a day, for somebody who takes him both cars every week (the car itself is what the four jobs a day always paid)\n";
foreach ([5, 20, 50] as $level) {
    $sum = $best = 0;
    for ($w = 0; $w < 520; $w++) {
        $now = $start + $w * 7 * 86400;
        $week = 0;
        foreach (array_keys(showroom_slate($w % 40 + 1, motors_class_for($level), '', turf_week($now))) as $model) {
            $car = ['model' => $model, 'cond' => 50 + mt_rand(0, 40), 'hot_until' => 0, 'paint' => 'navy', 'trim' => 'plain'];
            $week += showroom_slate_price($car, $now) - motors_price($car, $now);
        }
        $sum += $week;
        $best = max($best, $week);
    }
    $day = ordinary_day($level);
    $mean = $sum / 520 / 7;
    $bad += $mean > $day * 0.02 ? 1 : 0;
    echo "  level {$level}:" . $say($mean) . '   ' . round($mean * 100 / $day, 2) . '% of an ordinary day of ' . trim($say($day)) . ', and in the best week of ten years ' . trim($say($best / 7)) . "\n";
}

echo "\nThe most that ever comes back for a car bought new, as a share of its price with nothing added to it\n";
$most = 0;
foreach (MCC_MODERN_CARS as $model => $c) {
    if (isset(MCC_MOTORS_MODELS[$model])) {
        for ($d = 0; $d < 400; $d++) {
            $car = ['model' => $model, 'cond' => 100, 'hot_until' => 0, 'papers' => 1];
            $most = max($most, motors_price($car, $start + $d * 86400) * max(100, ...MCC_PORT_CAR_PAYS) / 100 / $c[4]);
        }
    } else {
        $most = max($most, 0.35);                              // what the showroom allows until the lock-up knows the modern cars
    }
}
for ($paid = 0; $paid < MCC_SHOWROOM_WEEKS; $paid++) {      // and by letting it go back after so many weeks
    $list = 100000;
    $t = showroom_terms($list);
    $owed = $t['owed'] - $paid * $t['weekly'];
    $over = max(0, $list * MCC_SHOWROOM_BACK / 100 - showroom_off(['owed' => $owed]));
    $bad += $over >= $t['down'] + $paid * $t['weekly'] ? 1 : 0;
    $given = $t['down'] + $paid * $t['weekly'];
    echo '  back after ' . $paid . ' weeks: paid ' . trim($say($given)) . ' of ' . trim($say($list)) . ', ' . trim($say($over)) . " comes back, nothing is owed\n";
}
echo '  sold, on the best day there is: ' . round($most * 100) . "%\n";
$bad += $most >= 1 ? 1 : 0;

echo "\nWhat it takes out: the dearest on the floor for each level, with everything on it, in ordinary days\n";
foreach ([5, 20, 50] as $level) {
    $cars = array_filter(MCC_MODERN_CARS, fn (array $c, string $k): bool => $c[3] <= motors_class_for($level) && !in_array($k, MCC_SHOWROOM_RARE, true), ARRAY_FILTER_USE_BOTH);
    uasort($cars, fn (array $a, array $b): int => $b[4] <=> $a[4]);
    $model = array_key_first($cars);
    $bill = showroom_bill($model, showroom_picks($model, ['coat' => 'plum', 'rims' => 'gold', 'seats' => 'cream', 'extras' => ['stars', 'tint', 'sound', 'heat', 'glow']]));
    echo "  level {$level}: " . $cars[$model][1] . ',' . $say($bill['total']) . ', which is ' . round($bill['total'] / ordinary_day($level), 1) . " days\n";
}
echo $bad ? "\nOUT OF BOUNDS.\n" : "\nWithin bounds.\n";
exit($bad ? 1 : 0);
