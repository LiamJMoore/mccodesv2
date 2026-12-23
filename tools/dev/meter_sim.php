<?php
declare(strict_types=1);

/**
 * LMCodes: what the meter (engine/mods/Meter.php and its neighbours) comes to beside a day's work, for people of several levels, over a whole year of
 * weather and prices: the bill on each deal, what the choices are worth, what going round it is worth against what it risks, and a night on the railway.
 *
 *     php tools/dev/meter_sim.php
 *
 * It only reads. Bills are sinks: nothing here makes money but the railway, whose figure is the last column of the last table.
 */
if (PHP_SAPI !== 'cli') {
    exit;
}
$MCC_BOOT = 'public';
chdir(dirname(__DIR__, 2));
require 'engine/boot.php';
$from = (int)strtotime('2026-01-05');
$people = [
    5 => ['home' => 260], 10 => ['home' => 360, 'firm' => 200], 20 => ['home' => 900, 'cellar' => 500 + 350 * 3, 'firm' => 1200], 35 => ['home' => 6000, 'cellar' => 500 + 350 * 6, 'firm' => 1800, 'late' => 9000, 'coin' => 90],
    50 => ['home' => 30000, 'cellar' => 500 + 350 * 8, 'firm' => 10000, 'late' => 12000, 'coin' => 90, 'isle' => 4000], 90 => ['home' => 120000, 'cellar' => 3300, 'firm' => 140000, 'late' => 120000, 'coin' => 90, 'isle' => 30000],
];
$year = function (array $a, array $uses, ?string $as = null) use ($from): array {
    $all = [];
    for ($w = 0; $w < 52; $w += 4) {
        $all[] = meter_total(meter_days($a, $uses, (int)strtotime("+{$w} weeks", $from), 7, 50, $as)) / 100;
    }
    return [array_sum($all) / count($all), max($all)];
};
echo "A week of electricity, over a year: dollars, and in brackets percent of ONE day's work\n";
printf("%-6s %10s  %18s %18s %18s %18s %10s\n", 'level', "day's work", 'the Board', 'fixed', 'night, by the key', 'grid, by the price', 'worst week');
$base = meter_new(0);
$bad = 0;
foreach ($people as $level => $uses) {
    $day = days_work($level);
    $row = [];
    $worst = 0;
    foreach (['board' => 'any', 'fix' => 'any', 'night' => 'night', 'grid' => 'watch'] as $as => $habit) {
        [$n, $m] = $year(['habit' => $habit] + $base, $uses, $as);
        $row[] = sprintf('%s (%.1f%%)', number_format(min($n, $day * MCC_METER_CAP / 100)), min(MCC_METER_CAP, 100 * $n / $day));
        $worst = max($worst, $m);
    }
    printf("%-6d %10s  %18s %18s %18s %18s %9.1f%%\n", $level, number_format($day), ...[...$row, min(MCC_METER_CAP, 100 * $worst / $day)]);
    $bad += min(MCC_METER_CAP, 100 * $worst / $day) > MCC_METER_CAP ? 1 : 0;
}

echo "\nWeeks before each thing has paid for itself, on the deal it suits\n";
printf("%-6s %8s %8s %8s %8s %10s %10s\n", 'level', 'bulbs', 'strips', 'loft', 'walls', 'panels', 'battery');
foreach ($people as $level => $uses) {
    $a = ['habit' => 'any'] + $base;
    $out = [];
    foreach (['lamps', 'lag', 'lag', 'lag', 'panels', 'battery'] as $what) {
        $k = meter_kit($a, $uses['home'])[$what];
        $as = $what === 'battery' ? 'grid' : 'board';
        $b = meter_with($a, $what, $k, $uses['home']);
        $saves = $year($a, $uses, $as)[0] - $year($b, $uses, $as)[0];
        $out[] = $saves > 0 ? (string)round($k['price'] / $saves) : 'never';
        $a = $b;
    }
    printf("%-6d %8s %8s %8s %8s %10s %10s\n", $level, ...$out);
}

echo "\nRound the meter of a cellar: nights it is in, and what a player with a clean page can expect, in percent of a day's work (they own up when there is a card)\n";
foreach ([20, 50] as $level) {
    $rate = meter_rates($from)['board'] / 100;
    $saved = ($people[$level]['cellar'] / 7 * $rate) * 100 / days_work($level);
    foreach ([1, 3, 6, 12] as $nights) {
        $free = 1.0;
        $gain = -MCC_BYPASS_PRICE;
        for ($n = 1; $n <= $nights; $n++) {
            $gain += $free * $saved;
            $p = bypass_chance($n, 0) / 100;
            $gain -= $free * $p * MCC_BYPASS_FINE['own'];
            $free *= 1 - $p;
        }
        printf("level %-3d %2d nights: %+.2f%% on the bill, %d in 100 noticed. What it is for is %d%% less attention on the barrels\n", $level, $nights, $gain, round(100 * (1 - $free)), MCC_BYPASS_QUIET);
    }
}

echo "\nThe railway, once in " . MCC_CABLE_REST / 86400 . " days: what a visit pays on average, dollars a day, percent of a day's work, and what the same brave is worth in crimes\n";
foreach ([8, 20, 50] as $level) {
    foreach (['go', 'watch'] as $way) {
        $sum = 0;
        foreach (meter_words('nights') as $night) {
            $o = cable_odds($way, $night, $level, 100);
            $sum += $o['pay'] * (100 - $o['hurt'] - $o['caught']) / 100;
        }
        $each = $sum / count(meter_words('nights'));
        printf("level %-3d %-6s %9s a visit, %8s a day (%.2f%% of a day's work), for %d%% of a full bar of brave\n", $level, $way, number_format($each), number_format($each * 86400 / MCC_CABLE_REST), 100 * $each * 86400 / MCC_CABLE_REST / days_work($level), MCC_CABLE_WAYS[$way][1]);
    }
}
echo $bad ? "\nA week came to more than its cap.\n" : "\nNo week comes to more than " . MCC_METER_CAP . "% of one day's work.\n";
exit($bad ? 1 : 0);
