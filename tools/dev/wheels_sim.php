<?php
declare(strict_types=1);
/**
 * LMCodes: what a getaway car does to the chance of getting away, and what a player's run on the start line does to a race.
 *     php tools/dev/wheels_sim.php          needs no database
 * The chases are played by somebody who always takes the best way out for the car they are in. The races are run twice over
 * the same courses: against three regulars, and with one of them standing aside for another player's run.
 */
if (PHP_SAPI !== 'cli') {
    exit;
}
$root = dirname(__DIR__, 2);
foreach (['helpers', 'Bonus', 'Progress', 'Art', 'mods/Heat', 'mods/Chase', 'mods/Streets', 'mods/ModernCars', 'mods/Motors', 'mods/MotorsClassics'] as $f) {
    if (is_file("{$root}/engine/{$f}.php")) {
        require_once "{$root}/engine/{$f}.php";
    }
}
$car = fn (string $model, int $cond, string $engine = 'stock', string $tyres = 'stock', string $brakes = 'stock', string $frame = 'stock'): array => compact('model', 'cond', 'engine', 'tyres', 'brakes', 'frame') + ['paint' => 'navy', 'trim' => 'plain', 'ceiling' => 100];
$cars = ['none picked out' => null, 'Whitlock Six, fair' => $car('six', 80), 'Halloran Pup, tired' => $car('pup', 40), 'Vesper, as built' => $car('vesper', 85), 'Vesper, for bends' => $car('vesper', 90, 'short', 'soft', 'big', 'gutted'),
    'Hex GTI, as built' => $car('hexgti', 85), 'RR-Q Eight, air' => $car('rsq8', 95, 'remap', 'runflat', 'discs', 'air'), 'Otto Rosso, low' => $car('cavallo', 95, 'turbo', 'slicks', 'carbon', 'coils'),
    'Payroll Van, braced' => $car('payroll', 90, 'short', 'hard', 'stock', 'braced'), 'Carrow, all out' => $car('carrow', 95, 'blown', 'soft', 'light', 'gutted'), 'Embassy, as built' => $car('embassy', 90)];
$turns = array_values(array_filter(chase_turns(), fn (array $t): bool => $t['mode'] === 'car'));
$n = (int)($argv[1] ?? 20000);
echo "Getting away, in percent (clean / caught), and the dents a chase leaves, in points of condition\n";
foreach ($cars as $name => $c) {
    $points = $c === null ? [] : chase_points($c);
    $tough = $c === null ? 50 : motors_stats($c)['stats']['tough'];
    echo str_pad($name, 22);
    foreach ([2, 4] as $heat) {
        $end = ['clean' => 0, 'caught' => 0, 'scrape' => 0];
        $dents = 0;
        for ($i = 0; $i < $n; $i++) {
            $keys = (array)array_rand($turns, MCC_CHASE_STEPS[1]);
            shuffle($keys);
            $gap = MCC_CHASE_START[$heat];
            foreach ($keys as $s => $k) {
                $best = null;
                foreach ($turns[$k]['ways'] as $w) {
                    $odds = $w['odds'] - MCC_CHASE_HOT * ($heat - 2) + ($points[$w['car']] ?? 0);
                    $worth = $odds * ($w['gain'] + $w['loss']) - 100 * $w['loss'];
                    $best = !$w['foot'] && !$w['cost'] && ($best === null || $worth > $best[0]) ? [$worth, $odds, $w] : $best;
                }
                [, $odds, $w] = $best;
                $ok = random_int(1, 100) <= $odds;
                $gap = max($s + 1 < MCC_CHASE_STEPS[0] ? 1 : 0, min(MCC_CHASE_CLEAR, $gap + ($ok ? $w['gain'] : -$w['loss'])));
                if ($c !== null && $w['car'] !== '') {
                    $d = MCC_CHASE_DENTS[$w['car'] === 'tough' ? ($ok ? 'ram' : 'rammed') : ($ok ? 'won' : 'lost')];
                    $dents += $d === 0 ? 0 : max(1, $d - intdiv(max(0, $tough - 50), MCC_CHASE_DENT_TOUGH));
                }
                if ($s + 1 >= MCC_CHASE_STEPS[0] && ($gap === 0 || $gap === MCC_CHASE_CLEAR)) {
                    break;
                }
            }
            $end[$gap === MCC_CHASE_CLEAR ? 'clean' : ($gap === 0 ? 'caught' : 'scrape')]++;
        }
        printf('  heat %d: %4.1f / %4.1f, %3.1f', $heat, $end['clean'] * 100 / $n, $end['caught'] * 100 / $n, $dents / $n);
    }
    echo $c === null ? "\n" : '  $' . number_format((int)round(MCC_MOTORS_MODELS[$c['model']][3] * MCC_MOTORS_REPAIR * $dents / $n)) . " to mend\n";
}

echo "\nRacing: won, in percent, and what a race leaves after the entry (before repairs), without and with a player's run on the line.\nLast, the slowest run that could ever get there, as two friends would like it.\n";
$n = max(20, intdiv($n, 60));
foreach (['Whitlock Six' => $car('six', 85), 'Hex GTI' => $car('hexgti', 85), 'Mark Three, bends' => $car('volta3', 90, 'launch', 'slicks', 'carbon', 'coils'), 'Ronin R, bends' => $car('roninr', 90, 'exhaust', 'slicks', 'discs', 'bare'), 'Otto Rosso' => $car('cavallo', 90, 'turbo'), 'Vesper, for bends' => $car('vesper', 90, 'short', 'soft', 'big', 'gutted'), 'Embassy' => $car('embassy', 90, 'long')] as $name => $c) {
    $class = MCC_MOTORS_MODELS[$c['model']][1];
    $models = array_keys(array_filter(MCC_MOTORS_MODELS, fn (array $m): bool => $m[1] === $class));
    $fee = MCC_MOTORS_FEE[$class];
    $sum = ['alone' => [0, 0, 0], 'met' => [0, 0, 0], 'soft' => [0, 0, 0]];
    $found = $tried = 0;
    for ($d = 0; $d < $n; $d++) {
        foreach (motors_courses(date('Y-m-d', 1767225600 + $d * 86400)) as $course) {
            $usual = array_column(motors_run($course, motors_rivals($course, $class), false), 'total');
            $near = [];
            for ($k = 0; $k < 24; $k++) {                     // two dozen others, in whatever they have
                $ran = motors_run($course, [motors_entrant('x', $car($models[array_rand($models)], random_int(50, 100), array_rand(MCC_MOTORS_FITTINGS['engine']['options']), array_rand(MCC_MOTORS_FITTINGS['tyres']['options'])), (string)array_rand(MCC_MOTORS_PLANS))])[0];
                $off = array_map(fn (int $t): float => abs($ran['total'] - $t) * 100 / $t, $usual);
                if (array_filter($usual, fn (int $t): bool => $ran['total'] >= $t * (1 - MCC_MOTORS_REAL_NEAR[0] / 100) && $ran['total'] <= $t * (1 + MCC_MOTORS_REAL_NEAR[1] / 100))) {
                    $near[] = [(int)array_search(min($off), $off, true), $ran];
                }
            }
            $tried += 24;
            $found += count($near);
            if (!$near) {
                continue;
            }
            $last = (int)array_search(max($usual), $usual, true);
            $slow = ['times' => [1], 'total' => (int)floor(max($usual) * (1 + MCC_MOTORS_REAL_NEAR[1] / 100))];
            for ($k = 0; $k < 6; $k++) {
                $you = motors_entrant('You', $c, ['save', 'hard', 'cut'][$k % 3]);
                foreach (['alone' => null, 'met' => $near[array_rand($near)], 'soft' => [$last, $slow]] as $how => $r) {
                    $field = motors_rivals($course, $class);
                    if ($r !== null) {
                        $field[$r[0]] = $r[1];
                    }
                    $place = motors_place(motors_run($course, [$you, ...$field]), 0);
                    $sum[$how][0]++;
                    $sum[$how][1] += (int)($place === 1);
                    $sum[$how][2] += ($place === 1 ? $fee * MCC_MOTORS_PURSE[$course['grade']] : ($place === 2 ? 2 * $fee : 0)) - $fee;
                }
            }
        }
    }
    printf("%-20s %s   (%d%% of runs are near enough to be used)\n", $name, implode('   ', array_map(fn (string $k): string => sprintf('%s %4.1f%% $%s', $k, $sum[$k][1] * 100 / $sum[$k][0], number_format($sum[$k][2] / $sum[$k][0])), array_keys($sum))), $found * 100 / $tried);
}

echo "\nThe street: what four quick cars a day go to the fence for, cold and dearly, with only the classics out as it was, and with the modern cars among them.\nThen what the collectors add: one classic a week, made ready, over what the fence would have given.\n";
$sold = function (int $class, bool $modern, string $phase): float {
    $in = motors_parked($class, $modern, $phase);
    return array_sum(array_map(fn (string $k): int => MCC_MOTORS_MODELS[$k][3], $in)) / count($in);
};
$at = fn (float $book, int $cond): float => $book * MCC_MOTORS_FENCE_PERCENT / 100 * (.3 + .7 * $cond / 100) * (1 + .25 * MCC_MOTORS_WANT_PERCENT / 100);
foreach ([5, 20, 50] as $level) {
    $top = motors_class_for($level);
    [$was, $now] = [0.0, 0.0];
    foreach (['dawn', 'day', 'dusk', 'night'] as $phase) {
        foreach ([[$top, .25], [max(1, $top - 1), .4], [max(1, $top - 2), .35]] as [$class, $share]) {
            $won = (MCC_MOTORS_CHANCE['quiet'] - MCC_MOTORS_CHANCE_CLASS * ($class - 1) + min(10, intdiv($level, 5))) / 100;
            [$old, $new, $p] = [$sold($class, false, $phase), $sold($class, true, $phase), MCC_MOTORS_MODERN_OUT[$phase] / 100];
            $was += $share * $won * $at($old, 71);
            $now += $share * $won * $at($old * (1 - $p) + $new * $p, 71);
        }
    }
    $more = 0.0;
    for ($w = 0; $w < 400; $w++) {
        foreach (motors_briefs(2, $level, "sim {$w}") as $who => $b) {
            $book = MCC_MOTORS_MODELS[$b['model']][3];
            $more += ($b['pays'] - $at($book, 71) - $book * (MCC_MOTORS_REPAIR * max(0, $b['cond'] - 71) + ['quillam' => 0, 'tusk' => MCC_MOTORS_PAINT, 'dibble' => MCC_MOTORS_FIT][$who])) / 1200 / 7;
        }
    }
    printf("level %2d: was $%s a day, is $%s; the collectors add $%s\n", $level, number_format($was), number_format($now), number_format($more));
}
