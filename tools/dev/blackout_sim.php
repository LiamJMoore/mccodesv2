<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
/**
 * LMCodes: the Big Blackout (engine/mods/Blackout.php) by its own rules: who wins, how it ends and what it pays, played many times.
 * Run: php tools/dev/blackout_sim.php [nights]
 * It writes nothing. What to watch: somebody alone who thinks should win more often than somebody who does not, but not nearly always; with
 * equal crowds it should be even; and a whole share should be about an evening of ordinary play at every level.
 */
$MCC_BOOT = 'public';
$_SERVER['SCRIPT_NAME'] = '/blackout_sim.php';
require dirname(__DIR__, 2) . '/engine/boot.php';
$n = max(20, (int)($argv[1] ?? 400));

/** Where somebody goes, and how: [place, how, oil]. $wit: 0 anywhere at all, 1 where it matters, 2 where it matters and reads the board. */
function sim_go(array $s, int $night, int $bell, int $side, int $wit, int $oil, bool $looked): array
{
    $fire = $s['f'][0] ?? -1;
    if ($wit === 0) {
        do {
            $p = random_int(0, 8);
        } while ($p === $s['b']);
        return [$p, $p === $fire ? 'water' : ['careful', 'careful', 'bold', 'guard', $looked ? 'careful' : 'look'][random_int(0, 4)], $oil > 0 && random_int(0, 2) === 0];
    }
    $all = [];
    foreach ($s['l'] as $p => $light) {
        if ($p === $s['b'] || $p === $fire) {
            continue;
        }
        $far = abs(50 - $light);
        $want = ($p === $s['x'] ? 3 : 1) * max(1, 45 - $far) * ($side === 0 ? ($light < 50 ? 1.15 : 1) : ($light >= 50 ? 1.15 : 1));
        $want *= $s['c'][$side][1] === $p ? ($wit === 2 ? 0.8 : 1) : 1;
        $how = 'careful';
        if ($wit === 2) {
            $odds = blackout_chance($s, $night, $bell, $p, ['side' => $side, 'gang' => false, 'post' => false])['chance'];
            $foe = blackout_words()['captains'][1 - $side][$s['c'][1 - $side][0]][0];
            if ($odds >= 53) {
                $how = 'bold';
                $want *= $odds / 40;
            } elseif ($s['c'][1 - $side][1] === $p && $foe >= 70 && $far < 25) {
                $how = 'guard';
                $want *= 1.3;
            }
        } elseif (random_int(0, 3) === 0) {
            $how = 'bold';
        }
        $all[] = [$want ** 3, $p, $how];                                  // the better it looks the more likely, or a hundred people would all go to one door
    }
    $at = random_int(0, 1000000) / 1000000 * array_sum(array_column($all, 0));
    foreach ($all as $best) {
        if (($at -= $best[0]) <= 0) {
            break;
        }
    }
    if ($wit === 2 && $oil === 0 && !$looked && $bell < MCC_BO_BELLS - 6 && random_int(0, 2) === 0) {
        return [$best[1], 'look', false];
    }
    return [$best[1], $best[2], $oil > 0 && ($wit < 2 || blackout_act($bell) === 3 || $oil > 3) && $best[2] !== 'guard'];
}

/** One night. $people is [[side, wit, percent of bells they turn up for], ...]. Returns how it stood, and how it stood at each bell. */
function sim_night(int $night, array $people): array
{
    $s = blackout_open($night);
    $oil = array_fill(0, count($people), 1);
    $out = $looked = array_fill(0, count($people), 0);
    $all = [];
    for ($b = 1; $b <= MCC_BO_BELLS; $b++) {
        $hands = [];
        foreach ($people as $i => [$side, $wit, $there]) {
            if ($out[$i] >= $b || random_int(1, 100) > $there) {
                continue;
            }
            [$p, $how, $with] = sim_go($s, $night, $b, $side, $wit, $oil[$i], $looked[$i] === $b - 1);
            $ok = $how !== 'bold' || random_int(1, 100) <= blackout_chance($s, $night, $b, $p, ['side' => $side, 'gang' => false, 'post' => false])['chance'];
            $with = $with && in_array($how, ['careful', 'bold', 'water'], true);
            $w = $ok ? blackout_worth($s, $side, $how, $with) : 0;
            $oil[$i] = min(MCC_BO_OIL[1], $oil[$i] - ($with ? 1 : 0) + ($how === 'look' ? 1 : 0));
            $looked[$i] = $how === 'look' ? $b : $looked[$i];
            $out[$i] = $ok ? 0 : $b + 1;
            $h = &$hands[$p][$side];
            $h ??= ['n' => 0, 'power' => 0, 'bold' => 0, 'guard' => 0, 'water' => 0];
            $h['n']++;
            $h['power'] += in_array($how, ['careful', 'bold'], true) ? $w : 0;
            $h['bold'] += $how === 'bold' ? $w : 0;
            $h['guard'] += $how === 'guard' ? $w : 0;
            $h['water'] += $how === 'water' ? $w : 0;
            unset($h);
        }
        $s = blackout_ring($s, $night, $b, $hands);
        $all[] = $s;
    }
    return [$s, $all];
}

if (($argv[0] ?? '') !== '' && realpath($argv[0]) === __FILE__) {
    $crowd = fn (int $l, int $d, int $wit, int $there = 60): array => array_merge(array_fill(0, $l, [0, $wit, $there]), array_fill(0, $d, [1, $wit, $there]));
    $tests = ['nobody at all' => [], 'one of the Lamps, thinking' => [[0, 2, 95]], 'one of the Dark, thinking' => [[1, 2, 95]], 'one of the Lamps, anyhow' => [[0, 0, 95]], 'one of the Dark, anyhow' => [[1, 0, 95]],
        'one of each, both thinking' => [[0, 2, 95], [1, 2, 95]], '10 against 10' => $crowd(10, 10, 1), '14 against 6' => $crowd(14, 6, 1), '100 against 100' => $crowd(100, 100, 1), '100 thinking against 100 anyhow' => array_merge($crowd(100, 0, 2), $crowd(0, 100, 0)), '150 against 50' => $crowd(150, 50, 1)];
    printf("%-33s %5s %5s %5s   %-46s %-40s %s\n", $n . ' nights each', 'Lamps', 'even', 'Dark', 'how it ended', 'what the middle was', 'moved a bell, turned a night');
    foreach ($tests as $name => $people) {
        $m = count($people) > 50 ? max(20, intdiv($n, 8)) : $n;
        $won = [0, 0, 0];
        $end = $mid = [];
        $moved = $turned = 0;
        for ($i = 1; $i <= $m; $i++) {
            [$s, $all] = sim_night($i * 7 + 1, $people);
            [$l, $d] = blackout_count($s);
            $won[$l > $d ? 0 : ($l === $d ? 1 : 2)]++;
            $end[$e = blackout_ending($s)] = ($end[$e] ?? 0) + 1;
            $k = $s['m'] === 'fire' ? ($s['b'] >= 0 ? 'fire lost' : 'fire out') : $s['m'];
            $mid[$k] = ($mid[$k] ?? 0) + 1;
            foreach ($all as $a) {
                $moved += array_sum(array_map(abs(...), $a['d'])) / 9;
                $turned += count(array_filter($a['a'], fn (array $x): bool => $x[0] === 't' && in_array($x[1], ['lit', 'dark'], true)));
            }
        }
        $say = fn (array $x): string => implode(', ', array_map(fn (string $k, int $v): string => $k . ' ' . round(100 * $v / $m), array_keys($x), $x));
        ksort($end);
        ksort($mid);
        printf("%-33s %4d%% %4d%% %4d%%   %-46s %-40s %.1f, %d\n", $name, 100 * $won[0] / $m, 100 * $won[1] / $m, 100 * $won[2] / $m, $say($end), $say($mid), $moved / $m / MCC_BO_BELLS, $turned / $m);
    }
    echo "\nWhat a whole share is (", MCC_BO_FULL, " turns, once in about two weeks)\n";
    printf("%5s %12s %6s %12s %14s %18s %20s %16s\n", 'level', 'money', 'gold', 'EXP', 'of a level', 'crime, a day', 'crime and missions', 'a day on average');
    foreach ([1, 3, 5, 20, 50, 60, 100] as $level) {
        $sh = blackout_share(MCC_BO_FULL, $level);
        $exp = blackout_exp($level) * MCC_BO_FULL;
        printf("%5d %12s %6d %12s %13.1f%% %18s %20s %16s\n", $level, '$' . number_format($sh['money']), $sh['gold'], number_format($exp), 100 * $exp / level_need($level), '$' . number_format(days_work($level)), '$' . number_format(ordinary_day($level)), '$' . number_format($sh['money'] / 14));
    }
}
