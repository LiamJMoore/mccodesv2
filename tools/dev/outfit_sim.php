<?php
/**
 * LMCodes: what a day of its own is worth to an outfit:  php tools/dev/outfit_sim.php
 *
 * At levels 5, 20 and 50, a full outfit of people drawn as the game draws them, each worked for four errands of four hours a day at
 * whatever pays that person best. First on the five errands, as it always was. Then with the day's jobs of one city taken by whoever does them
 * best, and then with every question answered the better way too. An errand that ends in a cell is counted as lost. No database, no luck but
 * who is hired and what is going. Exits 1 if all of it adds more than ten percent, or nothing.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
$root = dirname(__DIR__, 2);
$GLOBALS['mcc_swift_clocks'] = [];
foreach (['helpers', 'Bonus', 'mods/Outfit'] as $f) {
    require_once "{$root}/engine/{$f}.php";
}
$level_of = [5 => 2, 20 => 4, 50 => 7];
$worth = function (array $m, string $errand, int $hours, int $level): float {
    $o = outfit_odds($m, $errand, $hours, $level);
    return ($o['lo'] + $o['hi']) / 2 * (100 - $o['risk']) / 100;
};
$bad = false;
printf("%-8s%16s%16s%16s%10s\n", 'Level', 'five errands', "with the day's", 'and answers', 'more');
foreach ($level_of as $level => $grade) {
    [$old, $jobs, $asks] = [0.0, 0.0, 0.0];
    for ($d = 0; $d < 400; $d++) {
        $people = [];
        for ($i = 0; $i < outfit_places($level); $i++) {
            $people[] = ['level' => $grade, 'loyalty' => 85, 'job_pay' => 0, 'job_risk' => 0] + outfit_recruits($i, $d, "sim-{$d}")[0];
        }
        $best = array_map(fn (array $m): float => max(array_map(fn (string $e): float => $worth($m, $e, 4, $level), array_keys(MCC_OUTFIT_ERRANDS))), $people);
        $base = 4 * array_sum($best);
        $more = 0.0;
        $free = array_fill_keys(array_keys($people), 16);
        foreach (outfit_jobs(1 + $d % 14, "sim-{$d}") as $j) {
            $top = [0.0, null];
            foreach ($people as $i => $m) {
                $for = outfit_job_for($j, $m, $d % 3 === 0);
                $gain = $worth(['job_pay' => $for['pay'], 'job_risk' => $for['risk']] + $m, $j['kind'], $j['hours'], $level) - $best[$i] * $j['hours'] / 4;
                $top = $free[$i] >= $j['hours'] && $gain > $top[0] ? [$gain, $i] : $top;
            }
            if ($top[1] !== null) {
                $free[$top[1]] -= $j['hours'];
                $more += $top[0];
            }
        }
        // the questions, on the errand each does best
        $said = 0.0;
        foreach ($people as $i => $m) {
            $kind = array_search(true, array_map(fn (string $e): bool => $worth($m, $e, 4, $level) === $best[$i], array_combine(array_keys(MCC_OUTFIT_ERRANDS), array_keys(MCC_OUTFIT_ERRANDS))), true);
            $all = array_filter(outfit_book()['asks'], fn (array $a): bool => in_array($kind, $a['of'], true));
            foreach ($all as $a) {
                $ways = array_map(function (int $n) use ($a, $m, $worth, $kind, $level): float {
                    $w = outfit_way($a, $n, $m);
                    return $worth(['job_pay' => $w['pay'], 'job_risk' => $w['risk']] + $m, $kind, 4, $level);
                }, [0, 1]);
                $said += (max($ways) - $best[$i]) / count($all) * 4 * MCC_OUTFIT_ASK / 100;
            }
        }
        $old += $base;
        $jobs += $base + $more;
        $asks += $base + $more + $said;
    }
    printf("%-8d%16s%16s%16s%9.1f%%\n", $level, number_format($old / 400), number_format($jobs / 400), number_format($asks / 400), 100 * ($asks / $old - 1));
    $bad = $bad || $asks > 1.10 * $old || $asks <= $old;
}
echo $bad ? "NOT AS MEANT\n" : "Within bounds.\n";
exit($bad ? 1 : 0);
