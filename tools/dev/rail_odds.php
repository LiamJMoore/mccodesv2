<?php
/**
 * LMCodes: what the Night Mail comes to, robbed and guarded a great many times:  php tools/dev/rail_odds.php [--n=2000]
 *
 * Every robbery is played by standing orders on both sides, as it is for players who are away; somebody at the table does
 * a little better. The money is worked out by the same functions as in the game, at levels 5, 20 and 50. It needs no database.
 * It ends with an error if guarding a train for a friend to rob would gain two accounts anything.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
$root = dirname(__DIR__, 2);
require_once "{$root}/engine/helpers.php";
spl_autoload_register(function (): void {
});
foreach (['Art', 'Bonus', 'Economy', 'mods/ScorePlaces', 'mods/RailRun', 'mods/Rail'] as $f) {
    require_once "{$root}/engine/{$f}.php";
}
if (!function_exists('ordinary_day')) {
    foreach (glob("{$root}/engine/{*,mods/*}.php", GLOB_BRACE) as $f) {
        if (str_contains((string)file_get_contents($f), 'function ordinary_day(')) {
            require_once $f;
        }
    }
}
$_CONFIG = ['code' => 'odds'];
once('rail_cities', fn (): array => array_combine(range(1, 14), array_map(fn (int $i): string => "City {$i}", range(1, 14))));
$times = max(100, (int)(getopt('', ['n::'])['n'] ?? 2000));

/** What a chase costs, on average, somebody who drives it: clean one time in three, a scrape in two, caught in the rest. */
function odds_chase(array $s, array $b): int
{
    if ($s['over'] === 'caught') {
        return 100;
    }
    if ($s['over'] !== 'away') {
        return MCC_RAIL_LOSE['half'];
    }
    return $s['alarm'] && $s['bag'] > 0 ? max(0, [0, 0, 20, 20, 20, 60][random_int(0, 5)] - (in_array('truck', $b['kit'], true) ? 10 : 0)) : 0;
}

function odds_night(array $guards, array $band, string $cargo, int $hands): array
{
    $s = rail_run($guards, $band, ['cargo' => $cargo, 'left' => 100, 'hands' => $hands, 'down' => 0, 'fog' => false]);
    while ($s['over'] === '') {
        rail_minute($s, rail_think_robber($s, $band), rail_think_guard($s, $guards));
    }
    return $s;
}

/** What a robber with some sense brings to a door: powder for the armour, if nothing behind it can be spoilt. */
function odds_kit(array $g, string $cargo, int $aim): array
{
    $soft = in_array($cargo, ['painting', 'prisoner'], true);
    return $aim === $g['strong'] && !$soft ? ['powder', $cargo === 'bullion' ? 'truck' : 'uniforms'] : ['uniforms', $cargo === 'bullion' ? 'truck' : 'torch'];
}

/** Plans for a robber who has $looks at the train they are after. */
$robbers = [
    'has not looked' => function (array $g, string $cargo): array {
        return ['place' => 'junction', 'how' => 'flag', 'door' => $g['strong'], 'kit' => ['powder', 'truck'], 'aims' => [$g['strong']], 'style' => 'quick', 'spare' => 1];
    },
    'uniforms, no looking' => function (array $g, string $cargo): array {
        return ['place' => 'water', 'how' => 'wait', 'door' => 3, 'kit' => ['uniforms', 'torch'], 'aims' => [], 'style' => 'quiet', 'spare' => 1];
    },
    'yard and porter' => function (array $g, string $cargo): array {
        $r = random_int(...);
        $car = rail_look('yard', $g, $cargo, $r)['car'];
        $not = rail_look('porter', $g, $cargo, $r)['not'];
        $aims = in_array($car, $not, true) ? array_values(array_diff([$g['strong'], $g['story'], 1, 2, 3, 4, 5], $not)) : [$car, ...array_diff([$g['strong']], [$car], $not)];
        $aims = array_values(array_unique($aims));
        return ['place' => 'junction', 'how' => 'points', 'door' => $aims[0], 'kit' => odds_kit($g, $cargo, $aims[0]), 'aims' => $aims, 'style' => in_array('powder', odds_kit($g, $cargo, $aims[0]), true) ? 'quick' : 'quiet', 'spare' => 1];
    },
    'the same, and the box' => function (array $g, string $cargo) use (&$robbers): array {
        $b = $robbers['yard and porter']($g, $cargo);
        $box = rail_look('box', $g, $cargo, random_int(...));
        return array_merge($b, $box['ware'] === 'dogs' || $box['engine'] ? ['place' => 'junction', 'how' => 'points'] : ['place' => 'tunnel', 'how' => 'flag']);
    },
    'told everything' => function (array $g, string $cargo): array {
        return ['place' => 'junction', 'how' => 'points', 'door' => $g['real'], 'kit' => odds_kit($g, $cargo, $g['real']), 'aims' => [$g['real']], 'style' => in_array('powder', odds_kit($g, $cargo, $g['real']), true) ? 'quick' : 'quiet', 'spare' => 1];
    },
];
$line = "%-24s %5s %6s %6s %6s %6s %6s | %8s %8s %8s\n";
printf("ROBBING A TRAIN THE COMPANY GUARDS, alone\n" . $line, '', 'home%', 'alarm', 'caught', 'late', 'nothing', 'mins', 'lv 5', 'lv 20', 'lv 50');
$day = fn (int $lv, float $x): string => number_format($x) . ' ' . round(100 * $x / ordinary_day($lv)) . '%';
foreach ([[1, 4], [4, 7]] as [$n, $hands]) {
    foreach ($robbers as $name => $plan) {
        $a = array_fill_keys(['home', 'alarm', 'caught', 'late', 'none', 'mins', 5, 20, 50], 0.0);
        for ($i = 0; $i < $times; $i++) {
            $t = rail_times(1000 + $i);
            $g = rail_company_plan(1000 + $i);
            $b = $plan($g, $t['cargo']);
            $s = odds_night($g, $b, $t['cargo'], $hands);
            $lose = odds_chase($s, $b);
            $home = $s['bag'] * (100 - $lose) / 100;
            $a['home'] += $home;
            $a['alarm'] += $s['alarm'] * 100;
            $a['caught'] += $s['over'] === 'caught' ? 100 : 0;
            $a['late'] += in_array($s['over'], ['late', 'driven'], true) ? 100 : 0;
            $a['none'] += $home < 1 ? 100 : 0;
            $a['mins'] += $s['beat'];
            foreach ([5, 20, 50] as $lv) {
                $a[$lv] += rail_take($lv, $t['cargo'], $s['bag'], $lose, $s['spoilt'], $n, 0, false);
            }
        }
        $a = array_map(fn (float $v): float => $v / $times, $a);
        printf($line, "{$name}" . ($n > 1 ? " ({$n})" : ''), round($a['home']), round($a['alarm']), round($a['caught']), round($a['late']), round($a['none']), round($a['mins'], 1), $day(5, $a[5]), $day(20, $a[20]), $day(50, $a[50]));
    }
}

echo "\nBY CAPTAIN, yard and porter, percent home\n";
foreach (rail_words()['captains'] as $c => $who) {
    $sum = array_fill_keys(array_keys(MCC_RAIL_WORTH), [0, 0]);
    for ($i = 0; $i < $times; $i++) {
        $cargo = array_keys($sum)[$i % 4];
        $g = rail_company_plan(5000 + $i, $c);
        $b = $robbers['yard and porter']($g, $cargo);
        $s = odds_night($g, $b, $cargo, 4);
        $sum[$cargo][0] += $s['bag'] * (100 - odds_chase($s, $b)) / 100;
        $sum[$cargo][1]++;
    }
    echo sprintf('%-20s', $who[0]) . implode('  ', array_map(fn (string $k): string => "{$k} " . round($sum[$k][0] / max(1, $sum[$k][1])), array_keys($sum))) . "\n";
}

// guarding, against whoever residents send and against players who have looked
$guards = [
    'as it comes' => rail_first_plan(),
    'all on one door' => ['men' => ['e' => 0, 'r' => 0, 1 => 1, 2 => 0, 3 => 3, 4 => 2, 5 => 0], 'real' => 3, 'strong' => 4, 'story' => 4, 'kit' => ['wire', 'tele'], 'alarm' => 'gather', 'look' => 3],
    'armour, and a lie' => ['men' => ['e' => 1, 'r' => 1, 1 => 1, 2 => 1, 3 => 0, 4 => 1, 5 => 1], 'real' => 4, 'strong' => 4, 'story' => 2, 'kit' => ['wire', 'tele'], 'alarm' => 'steam', 'look' => 2],
    'nobody with it' => ['men' => ['e' => 3, 'r' => 3, 1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0], 'real' => 5, 'strong' => 1, 'story' => 5, 'kit' => [], 'alarm' => 'meet', 'look' => 1],
];
echo "\nGUARDING, alone, " . MCC_RAIL_RESIDENTS[0] . " trains in a hundred attacked\n" . sprintf("%-22s %10s %14s %8s %8s %8s\n", '', 'residents', 'yard, porter', 'lv 5', 'lv 20', 'lv 50');
foreach ($guards as $name => $g) {
    $kept = [0, 0];
    $pay = [5 => 0.0, 20 => 0.0, 50 => 0.0];
    for ($i = 0; $i < $times; $i++) {
        $n = 9000 + $i;
        $cargo = rail_times($n)['cargo'];
        $fate = rail_fate($n, true);
        $left = 100;
        if ($fate !== null) {
            $left = odds_night($g, rail_residents_plan($n, $fate, $g), $cargo, 5)['left'];
        }
        $kept[0] += $left;
        $kept[1] += odds_night($g, $robbers['yard and porter']($g, $cargo), $cargo, 4)['left'];
        foreach ($pay as $lv => $_) {
            $w = rail_wage($lv, rail_bond($lv), $left, $fate === null ? 0 : -1);
            $pay[$lv] += $w['fee'] + $w['bonus'] + $w['bond'] - rail_bond($lv);
        }
    }
    printf("%-22s %9d%% %13d%% %8s %8s %8s\n", $name, $kept[0] / $times, $kept[1] / $times, ...array_map(fn (int $lv): string => $day($lv, $pay[$lv] / $times), [5, 20, 50]));
}

// one person with accounts on both sides: the guards tell the robbers everything, and leave the door open. Nothing at all goes wrong.
echo "\nONE PERSON ON BOTH SIDES, everything going right, compared with simply guarding it\n";
$bad = false;
foreach ([5, 20, 50] as $lv) {
    foreach (MCC_RAIL_WORTH as $cargo => $_) {
        $best = PHP_INT_MIN;
        for ($g = 1; $g <= MCC_RAIL_CREW; $g++) {
            for ($n = 1; $n <= MCC_RAIL_CREW; $n++) {
                foreach ([0, 20, 50, 100] as $bag) {
                    $w = rail_wage($lv, rail_bond($lv), 100 - $bag, 100);
                    $alone = rail_fee($lv) + rail_wage($lv, 0, 100, -1)['bonus'] * MCC_RAIL_RESIDENTS[0] / 100;       // what each would have had without the act
                    $takes = min(rail_pool(array_fill(0, $g, $lv), $bag), $n * rail_take(100, $cargo, $bag, 0, 0, $n, $lv, false));
                    $best = max($best, $takes + $g * ($w['fee'] + $w['bonus'] + $w['bond'] - rail_bond($lv) - $alone));
                }
            }
        }
        printf("lv %-3d %-9s the best of all crews: %s against bringing it in\n", $lv, $cargo, number_format($best));
        $bad = $bad || $best > 4;                              // coins lost in rounding
    }
}
echo $bad ? "It pays to be on both sides. That must not be.\n" : "It never pays more than guarding the train and bringing it in.\n";
exit($bad ? 1 : 0);
