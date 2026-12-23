<?php
declare(strict_types=1);
/**
 * The school: what marks people get in each kind of examination, by how many pages of notes they have and how well they play, what all the grades add to
 * the stats of a whole school, and what a day at school pays next to crimes and missions (nothing).
 *     php tools/dev/school_sim.php          needs no database
 */
if (PHP_SAPI !== 'cli') {
    exit;
}
$root = dirname(__DIR__, 2);
foreach (['version', 'helpers', 'Ui', 'Art', 'Play', 'Bonus', 'Wire', 'Economy', 'Items', 'Formula', 'Combat', 'Schema', 'Progress'] as $f) {
    require_once "{$root}/engine/{$f}.php";
}
foreach (glob("{$root}/engine/mods/*.php") as $f) {
    require_once $f;
}
/** Somebody who plays it well: $skill is the share of the time that they do not slip. */
function sim_sit(string $kind, int $notes, float $skill, float $knows): int
{
    $x = school_deal($kind, 'trades');
    $luck = fn (float $p): bool => mt_rand() / mt_getrandmax() < $p;
    $lean = null;
    $means = [];
    $all = [];
    for ($a = 0; $a < 625; $a++) {
        $all[] = [intdiv($a, 125) + 1, intdiv($a, 25) % 5 + 1, intdiv($a, 5) % 5 + 1, $a % 5 + 1];
    }
    while (true) {
        $n = school_rounds($kind, $x)[0];
        if ($kind === 'paper') {
            [, , $right] = school_ask($x['qs'][$n]);
            $sure = isset($x['qs'][$n]['s']) ? $luck($skill) : $luck($knows);
            if (!$sure && $notes > 0) {
                school_hint($kind, $x);
                $notes--;
            }
            $left = array_values(array_diff([0, 1, 2], $x['struck']));
            $in = ['pick' => $sure ? $right : $left[array_rand($left)]];
        } elseif ($kind === 'lock') {
            if ($notes > 0 && $n > 0 && !is_string(school_hint($kind, $x))) {
                $notes--;
            }
            $fit = array_values(array_filter($all, function (array $c) use ($x): bool {
                foreach ($x['open'] as $i) {
                    if ($c[$i] !== $x['code'][$i]) {
                        return false;
                    }
                }
                foreach ($x['log'] as [$t, $p, $m]) {
                    if (school_feel($c, $t) !== [$p, $m]) {
                        return false;
                    }
                }
                return true;
            }));
            $in = ['set' => $n === 0 ? [1, 1, 2, 3] : ($luck($skill) ? $fit[array_rand($fit)] : $all[array_rand($all)])];
        } elseif ($kind === 'bench') {
            $load = school_load($x);
            $lean = $n === 3 ? null : ($n > 0 ? school_lean($x, $n) : $lean);
            $sum = array_sum(array_map(fn (array $l): int => $l[0] * $l[1], $load['left']));
            if ($notes > 0 && $lean === null) {
                school_hint($kind, $x);
                $notes--;
                $lean = school_lean($x, $n);
            }
            $in = ['pick' => $luck($skill) ? max(1, min(9, (int)round(($sum + ($lean ?? 0)) / $load['w']))) : random_int(3, 7)];
        } elseif ($kind === 'bout') {
            $sign = $x['signs'][$n];
            $sure = isset($means[$sign]) && $luck($skill);
            if (!$sure && $notes > 0) {
                $notes--;
                $sure = true;
                $means[$sign] = $x['means'][$sign];
            }
            $left = array_values(array_diff([0, 1, 2, 3, 4], $means));
            $in = ['pick' => $sure ? $means[$sign] : $left[array_rand($left ?: [2])] ?? 0];
            $means[$sign] = $x['means'][$sign];
        } else {
            $look = school_look($x);
            if ($notes > 0) {
                $notes--;
                school_hint($kind, $x);
                $look = $x['waves'][$n];
            }
            $spare = $x['wind'] - 0.9 * (7 - $n);
            $in = ['pick' => min($x['wind'], $luck($skill) ? ($spare >= $look ? $look : max(0, $look - 1)) : random_int(0, 2))];
        }
        $got = school_move($kind, $x, $in);
        if (isset($got['mark'])) {
            return $got['mark'];
        }
    }
}
$many = (int)($argv[1] ?? 3000);
echo "Marks out of 100, {$many} sittings each. Pass 40, merit 60, first 80.\n";
printf("%-7s %-26s %6s %8s %7s %7s %7s\n", 'kind', 'who', 'notes', 'average', 'failed', 'merit+', 'first');
foreach (['paper', 'lock', 'bench', 'bout', 'stand'] as $kind) {
    foreach (['never came, pays no heed' => [0, .3, .1], 'never came, plays well' => [0, .95, .4], 'came twice, plays well' => [2, .95, .5], 'came to all, plays fair' => [5, .8, .6], 'came to all, plays well' => [5, .95, .7]] as $who => [$notes, $skill, $knows]) {
        $m = [];
        for ($i = 0; $i < $many; $i++) {
            $m[] = sim_sit($kind, $notes, $skill, $knows);
        }
        $share = fn (callable $f): string => round(100 * count(array_filter($m, $f)) / $many) . '%';
        printf("%-7s %-26s %6d %8.1f %7s %7s %7s\n", $kind, $who, $notes, array_sum($m) / $many, $share(fn ($x) => $x < 40), $share(fn ($x) => $x >= 60), $share(fn ($x) => $x >= 80));
    }
}
$all = $extra = 0;
foreach ([require "{$root}/engine/world/places.php", require "{$root}/engine/world/more/cities.php"] as $w) {
    foreach ($w['courses'] as $c) {
        $row = array_combine(['crNAME', 'crCOST', 'crDAYS', 'crSTR', 'crGUARD', 'crLABOUR', 'crAGIL', 'crIQ', 'crDESC'], $c);
        $all += array_sum(array_intersect_key($row, MCC_COURSE_GAINS));
        $extra += array_sum(school_extra($row, 3));
    }
}
printf("\nEvery course in the world gives %s points of stats. A first in every one adds %s, which is %.2f%%.\n\n", number_format($all), number_format($extra), 100 * $extra / $all);
printf("%-6s %16s %14s %14s %16s\n", 'level', 'an ordinary day', 'school pays', 'school exp', 'a degree costs');
foreach ([5, 20, 50] as $level) {
    printf("%-6d %16s %14s %14s %16s\n", $level, '$' . number_format(ordinary_day($level)), '$0', '0', '$' . number_format(days_share(MCC_SCHOOL_DEGREE_FEE, $level)));
}
