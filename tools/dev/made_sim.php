<?php
/**
 * LMCodes: what the house brings a gang:  php tools/dev/made_sim.php [--years=200] [--each]
 *
 * Plays years at the table with everybody leaning one way, and prints what a member's day is worth from it at levels 5, 20 and 50, in dollars
 * and experience, beside a day's work (crimes, missions and the rest: MCC_DAYS_WORK, which tools/dev/income.php measures). The vault is
 * taken to hold enough. --each prints what every matter comes to, way by way, in percent of the gang's day. The words and the numbers are the
 * game's own (engine/gang/). Needs no database.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
$engine = dirname(__DIR__, 2) . '/engine';
require_once "{$engine}/helpers.php";
$GLOBALS['mcc_scene_notes'] = [];
foreach (['Payday', 'GangHouse', 'GangTable', 'GangOrders'] as $f) {
    require_once "{$engine}/mods/{$f}.php";
}
$o = getopt('', ['years::', 'each']);
$years = max(1, (int)($o['years'] ?? 200));
mt_srand(7);
$book = table_book();
$v = fn (string $fx): float => preg_match_all('/(?:^| )v([+-][\d.]+)/', $fx, $m) ? array_sum(array_map('floatval', $m[1])) : 0.0;
$next = fn (string $fx): ?array => preg_match('/next:(\w+):(\d+)/', $fx, $m) ? [$m[1], (int)$m[2]] : null;
/** What a way comes to on average, with every chapter it leads to at its average way. */
$worth = function (string $key, string $way) use (&$worth, $book, $v, $next): float {
    [, $cost, , , $fx, $laters] = $book[$key][7][$way];
    $after = fn (string $fx): float => ($n = $next($fx)) === null ? 0.0 : array_sum(array_map(fn ($w): float => $worth($n[0], (string)$w), array_keys($book[$n[0]][7]))) / count($book[$n[0]][7]);
    $sum = -$cost + $v($fx) + $after($fx);
    $all = array_sum(array_column($laters, 0));
    foreach ($laters as [$weight, , , $then]) {
        $sum += $weight / $all * ($v($then) + $after($then));
    }
    return $sum;
};
if (isset($o['each'])) {
    foreach ($book as $key => $m) {
        printf("%-10s", $key);
        foreach ($m[7] as $way => $w) {
            printf("  %s %5.2f (costs %.1f)", $way, $worth($key, (string)$way), $w[1]);
        }
        echo "\n";
    }
    echo "\n";
}
$lean = [
    'anything at all' => fn (string $k): string => (string)array_rand($book[$k][7]),
    'always the cheapest' => function (string $k) use ($book): string { $c = array_column($book[$k][7], 1); return (string)array_keys($book[$k][7])[array_search(min($c), $c)]; },
    'always the dearest' => function (string $k) use ($book): string { $c = array_column($book[$k][7], 1); return (string)array_keys($book[$k][7])[array_search(max($c), $c)]; },
    'always the best, by heart' => function (string $k) use ($book, $worth): string { $c = array_map(fn ($w): float => $worth($k, (string)$w), array_keys($book[$k][7])); return (string)array_keys($book[$k][7])[array_search(max($c), $c)]; },
    'always the worst' => function (string $k) use ($book, $worth): string { $c = array_map(fn ($w): float => $worth($k, (string)$w), array_keys($book[$k][7])); return (string)array_keys($book[$k][7])[array_search(min($c), $c)]; },
];
echo "The table, in percent of a member's day's work, a day:\n";
$of = [];
foreach ($lean as $name => $pick) {
    $sum = $matters = 0;
    for ($y = 0; $y < $years; $y++) {
        $queue = $seen = [];
        for ($day = 0.0; $day < 365;) {
            $day += (MCC_GTABLE_VOTE / 3600 + mt_rand(...MCC_GTABLE_GAP)) / 24;
            $key = null;
            foreach ($queue as $i => [$k, $at]) {
                if ($at <= $day) {
                    $key = $k;
                    unset($queue[$i]);
                    break;
                }
            }
            if ($key === null) {
                $can = array_keys(array_filter($book, fn (array $m, string $k): bool => table_may($m[3], 5, (int)$day) && ($seen[$k] ?? -999) < $day - MCC_GTABLE_AGAIN, ARRAY_FILTER_USE_BOTH));
                if (!$can) {
                    continue;
                }
                $key = $can[array_rand($can)];
            }
            $seen[$key] = $day;
            $matters++;
            [, $cost, , , $fx, $laters] = $book[$key][7][$pick($key)];
            $sum += $v($fx) - $cost;
            $all = [$fx];
            if ($laters) {
                $roll = mt_rand(1, (int)array_sum(array_column($laters, 0)));
                foreach ($laters as [$weight, , , $then]) {
                    if (($roll -= $weight) <= 0) {
                        $sum += $v($then);
                        $all[] = $then;
                        break;
                    }
                }
            }
            foreach ($all as $f) {
                if (($n = $next($f)) !== null) {
                    $queue[] = [$n[0], $day + $n[1]];
                }
            }
        }
    }
    $of[$name] = $sum / $years / 365;
    printf("  %-28s %+.2f%%   (%.1f matters a week)\n", $name, $of[$name], $matters / $years / 365 * 7);
}
echo "\nA day, for each member (all of it into the vault, none of it experience):\n";
printf("  %-8s %14s %12s %12s %14s\n", 'level', "day's work", 'the table', 'the slate', 'both, of it');
foreach ([5, 20, 50] as $level) {
    $table = days_work($level) * $of['anything at all'] / 100;
    $slate = days_share(MCC_SLATE_PAY, $level);
    printf("  %-8d %14s %12s %12s %13.2f%%\n", $level, '$' . number_format(days_work($level)), '$' . number_format($table), '$' . number_format($slate), 100 * ($table + $slate) / days_work($level));
}
echo "\nOrders pay out of the vault what somebody put there: they make no money.\n";
