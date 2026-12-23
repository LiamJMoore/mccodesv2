<?php
/**
 * LMCodes: what a night on the road comes to, driven and waited for a great many times:  php tools/dev/convoy_sim.php [--n=3000]
 *
 * Every run goes by standing orders, as for players who are away. The money is worked out by the functions the game uses, at levels 5, 20
 * and 50. It needs no database. It ends with an error if two accounts could gain anything by one robbing the other.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
$root = dirname(__DIR__, 2);
require_once "{$root}/engine/helpers.php";
spl_autoload_register(function (): void {
});
foreach (['Art', 'Bonus', 'Economy', 'mods/ScorePlaces', 'mods/Payday', 'mods/ConvoyRoads', 'mods/ConvoyFight', 'mods/ConvoyRun'] as $f) {
    require_once "{$root}/engine/{$f}.php";
}
$times = max(200, (int)(getopt('', ['n::'])['n'] ?? 3000));
$levels = [5, 20, 50];

/** Lorries for a plan: each is [sort, 1 for goods, 1 for a man in the back]. Drivers are ordinary people. */
function sim_cars(array $list): array
{
    $out = [];
    foreach ($list as $i => [$sort, $full, $man]) {
        $out[$i + 1] = ['lorry' => $i, 'driver' => $i, 'sort' => $sort, 'temper' => array_keys(convoy_words()['tempers'])[random_int(0, 7)], 'load' => $full, 'man' => $man, 'road' => random_int(1, 4), 'nerve' => random_int(2, 4), 'wear' => 0];
    }
    return convoy_stow($out);
}

/** One night. $party: null for whoever happens to be out, or a player's plan with its stretch. Gives ['kept', 'late', 'cash', 'met', 'hit' => percent taken by a hold-up, 'minutes', 'wear']. */
function sim_night(array $plan, ?array $party = null, bool $residents = true, bool $events = true): array
{
    $cars = $plan['cars'];
    $luck = convoy_fresh();
    $clock = 0;
    $met = false;
    $hit = 0;
    $watch = random_int(0, 1) ? 0 : 3;                    // people send lorries by night
    $out = convoy_out($watch, random_int(...));
    foreach ($plan['way'] as $road) {
        $clock += convoy_seconds($road, $cars);
        $ev = $events ? convoy_happens($road, $luck, $cars, random_int(0, 1) === 1) : null;
        $do = function () use (&$cars, &$luck, &$ev, &$clock, $plan): void {
            $kind = convoy_happenings()[$ev['key']]['order'];
            $clock += 60 * convoy_choose($cars, $luck, $ev, $plan['orders'][$kind])[1];
            $ev = null;
        };
        if ($ev !== null && $ev['part'] < 500) {
            $do();
        }
        if (!$met) {
            $r = $party !== null && $party['road'] === $road ? $party : null;
            if ($r === null && $residents) {
                foreach ($out as $k => $w) {
                    if ($w['road'] === $road && random_int(1, 100) <= MCC_CONVOY_MEET) {
                        if ($plan['ahead'] && random_int(1, 100) <= MCC_CONVOY_SPIED) {
                            $luck['late'] += MCC_CONVOY_HEDGE;
                            $clock += 60 * MCC_CONVOY_HEDGE;
                        } else {
                            $r = convoy_waiter_plan($k, []);
                        }
                        break;
                    }
                }
            }
            if ($r !== null) {
                $met = true;
                $s = convoy_fight(convoy_line_up($cars), $r, ['road' => $road, 'ahead' => $plan['ahead'] || $luck['warn'], 'lie' => $plan['orders']['lie'], 'cn' => $luck['nerve'], 'rn' => $r['nerve'] ?? 0, 'dark' => true, 'fog' => random_int(1, 5) === 1]);
                while ($s['over'] === '') {
                    convoy_turn($s, convoy_think_r($s, $r), convoy_think_c($s, $plan['orders']));
                }
                $hit = convoy_after($cars, $s);
                $luck['warn'] = $luck['nerve'] = 0;
            }
        }
        $ev === null || $do();
    }
    return ['kept' => max(0, array_sum(array_column($cars, 'load'))), 'late' => $luck['late'], 'cash' => $luck['cash'], 'met' => $met, 'hit' => $hit, 'minutes' => intdiv($clock, 60), 'wear' => array_sum(array_column($cars, 'wear'))];
}

$kind = ['stop' => 'brake', 'look' => 'man', 'take' => 'keys', 'lie' => 1, 'law' => 'papers', 'strangers' => 'pass', 'trouble' => 'careful'];
$plans = [
    'a van, nothing else' => [['van', 1, 0]], 'a van and a decoy' => [['van', 0, 0], ['van', 1, 0]], 'three, a man in the back' => [['lorry', 0, 0], ['lorry', 1, 1], ['lorry', 0, 0]], 'the load in three' => [['van', 1, 0], ['lorry', 1, 1], ['van', 1, 0]],
];
$make = fn (array $cars, int $from, int $to, int $which, array $more = []): array => $more + ['way' => convoy_ways($from, $to)[$which], 'decoy' => [], 'cars' => sim_cars($cars), 'ahead' => 0, 'insured' => 0, 'orders' => $kind];
$day = fn (int $lv, float $x): string => number_format($x) . ' ' . number_format(100 * $x / ordinary_day($lv), 1) . '%';

printf("A RUN, a whole share, by standing orders, with whichever characters are out. Dollars a night over what was put in, and percent of an ordinary day\n%-44s %5s %5s %5s %5s  %12s %12s %14s\n", '', 'kept%', 'met%', 'late', 'hours', 'level 5', 'level 20', 'level 50');
$best = 0.0;
foreach ($plans as $name => $cars) {
    foreach ([['', []], [', rider', ['ahead' => 1]], [', rider, insured', ['ahead' => 1, 'insured' => 1]]] as [$with, $more]) {
        foreach (['quickest way' => 0, 'long way round' => 2] as $by => $which) {
            $a = array_fill_keys(['kept', 'met', 'late', 'minutes', 5, 20, 50], 0.0);
            for ($i = 0; $i < $times; $i++) {
                $from = random_int(1, 6);
                $to = ($from + random_int(0, 4)) % 6 + 1;
                $plan = $make($cars, $from, $to, $which, $more);
                $n = sim_night($plan);
                foreach (['kept', 'met', 'late', 'minutes'] as $k) {
                    $a[$k] += $n[$k];
                }
                foreach ($levels as $lv) {
                    $put = convoy_put($lv, 'full');
                    $a[$lv] += convoy_wage($put, intdiv($put * convoy_costs($plan), 100), convoy_margin($from, $to, 1.0, 1.0), $n['kept'], $n['late'], $n['cash'], (bool)$plan['insured'], false)['won'];
                }
            }
            $a = array_map(fn (float $v): float => $v / $times, $a);
            $best = max($best, 100 * $a[20] / ordinary_day(20));
            printf("%-44s %5d %5d %5d %5.1f  %12s %12s %14s\n", $name . $with . ', ' . $by, round($a['kept']), round(100 * $a['met']), round($a['late']), $a['minutes'] / 60, $day(5, $a[5]), $day(20, $a[20]), $day(50, $a[50]));
        }
    }
}
printf("Experience a night at an eighth of what is won: about %d, %d and %d. The best of these is %.1f%% of a day.\n", ...array_map(fn (int $lv): int => (int)(ordinary_day($lv) * $best / 800), $levels), ...[$best]);

echo "\nBY WHAT THE ORDERS SAY about people and trouble (a van, quickest way), percent kept and minutes late\n";
foreach (['strangers' => ['help', 'pass'], 'trouble' => ['careful', 'press'], 'law' => ['pay', 'papers', 'run']] as $k => $ways) {
    foreach ($ways as $w) {
        $a = [0, 0, 0.0, 0.0];
        for ($i = 0; $i < $times; $i++) {
            $plan = $make([['van', 1, 0]], random_int(1, 3), random_int(4, 6), 0);
            $plan['orders'][$k] = $w;
            $n = sim_night($plan);
            $a[0] += $n['kept'];
            $a[1] += $n['late'];
            $a[2] += $n['cash'];
            $a[3] += $n['wear'];
        }
        printf("  %-10s %-8s kept %d, late %d, money %+.2f%%, wear %.1f\n", $k, $w, $a[0] / $times, $a[1] / $times, $a[2] / $times, $a[3] / $times);
    }
}

echo "\nWAITING FOR A HAULIER, the right stretch: percent of the load brought home, and dollars at 5, 20 and 50 for one alone\n";
$parties = [
    'tree, ahead, the low one, bags' => ['trick' => 'tree', 'post' => 'ahead', 'cut' => 1, 'read' => 'low', 'end' => 'bag'], 'lamp, behind, the low one, drive' => ['trick' => 'lamp', 'post' => 'behind', 'cut' => 1, 'read' => 'low', 'end' => 'drive'],
    'car, behind, ask, more' => ['trick' => 'car', 'post' => 'behind', 'cut' => 1, 'read' => 'ask', 'end' => 'more'], 'nails, ahead, last, bags' => ['trick' => 'nails', 'post' => 'ahead', 'cut' => 1, 'read' => 'last', 'end' => 'bag'],
];
$sum = 0.0;
printf("%-36s", '');
foreach (convoy_words()['hauliers'] as $k => $_) {
    printf('%10s', $k);
}
echo "\n";
foreach ($parties as $name => $p) {
    printf('%-36s', $name);
    $all = 0.0;
    foreach (convoy_words()['hauliers'] as $k => $_) {
        $got = 0;
        for ($i = 0; $i < $times / 2; $i++) {
            $from = random_int(1, 6);
            $plan = convoy_haulier_plan($k, $from, ($from + random_int(0, 4)) % 6 + 1, random_int(...));
            $got += sim_night($plan, ['road' => $plan['way'][0]] + $p, false, false)['hit'];
        }
        printf('%10d', $got / ($times / 2));
        $all += $got / ($times / 2) / 6;
    }
    $sum += $all / count($parties);
    echo '   ' . implode('  ', array_map(fn (int $lv): string => $day($lv, convoy_haul($lv) * $all / 100), $levels)) . "\n";
}
printf("If two nights in three are spent on the right stretch, that is %.1f%% of a day, for a fifth of the brave each night.\n", $sum * MCC_CONVOY_HAUL / 150);

echo "\nBESIDE IT, a day of crimes (the brave emptied eight times) and of the missions with the daily reward, from tools/dev/economy.php\n";
$exp = [5 => 680, 20 => 4160, 50 => 44900];                                    // what crime teaches in such a day, by the same table
foreach ($levels as $lv) {
    printf("level %-3d crimes $%s and %s exp   missions $%s   a good night on the road $%s and %s exp\n", $lv, number_format(days_work($lv)), number_format($exp[$lv]), number_format(days_work($lv) * .63), number_format(ordinary_day($lv) * .061), number_format(ordinary_day($lv) * .061 / 8));
}

echo "\nTWO ACCOUNTS, ONE PERSON: the lorries are left open for a friend. Against simply bringing it in, all of the load, the best of any crews\n";
$bad = false;
foreach ($levels as $lv) {
    $worst = PHP_INT_MIN;
    foreach (range(1, MCC_CONVOY_CREW) as $crew) {
        foreach (range(1, MCC_CONVOY_PARTY) as $party) {
            foreach (['full', 'half'] as $size) {
                foreach ([20, 60, 100] as $pct) {
                    foreach ([false, true] as $ins) {
                        $put = convoy_put($lv, $size);
                        $a = convoy_wage($put, 0, 31, 100, 0, 0.0, $ins, false)['won'];
                        $b = convoy_wage($put, 0, 31, 100 - $pct, 0, 0.0, $ins, false)['won'];
                        $worst = max($worst, $crew * ($b - $a) + array_sum(convoy_loot(array_fill(0, $party, 100), $pct, array_fill(0, $crew, $put), $lv, false)));
                    }
                }
            }
        }
    }
    printf("level %-3d %s\n", $lv, number_format($worst));
    $bad = $bad || $worst >= 0;
}
$put = convoy_put(20, 'full');
printf("Of every \$100 that is lost, whoever took it has \$%d at most, and the insurance gives back \$%d.\n", MCC_CONVOY_POOL, MCC_CONVOY_COVER);
echo $bad ? "It pays to rob a friend. That must not be.\n" : "It never pays to rob a friend.\n";
exit($bad ? 1 : 0);
