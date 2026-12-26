<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
/**
 * A year of the economy, without a database: a quiet one, and one for each thing that can be done to it on the sixtieth day.
 *
 *     php tools/dev/economy_year.php                  every year there is, a line every ten days
 *     php tools/dev/economy_year.php --only=print     that one, and the quiet one beside it
 *     php tools/dev/economy_year.php --cities         also how the cities differ at the end of the quiet year, and what moves prices there
 *     php tools/dev/economy_year.php --quick          no tables, only the checks. Exits 1 when one fails, so tests/v4/economy_engine.php runs it
 *
 * It runs econ_model() (engine/mods/EconomyDay.php) exactly as the game does. What the game would count is made up here: companies that open and close, wages that are saved and lived on, payrolls that follow trade
 * and wages as resident_hands_want() does, people who move, and a strike now and then. So it says how the sum behaves, and not how much money there is in anybody's game.
 */
chdir(dirname(__DIR__, 2));
foreach (['Economy', 'EconomyDay'] as $f) {
    function_exists('resident_house_step') || require_once 'engine/ResidentHooks.php';
    require_once "engine/mods/{$f}.php";
}
const YEAR_FOLK = [1 => 4796, 2 => 1757, 3 => 1106, 4 => 733, 5 => 444, 6 => 237, 7 => 350, 8 => 198, 9 => 143, 10 => 98, 11 => 66, 12 => 42, 13 => 23, 14 => 7];
const YEAR_TRADE = ['stand' => 28, 'cart' => 27, 'garage' => 24, 'laundry' => 21, 'press' => 17, 'brewery' => 15, 'club' => 15, 'trucks' => 13, 'studio' => 10, 'ships' => 9, 'mine' => 5, 'airline' => 5, 'casino' => 5, 'rig' => 4];
const YEAR_WHAT = [
    'calm' => 'A quiet year', 'print' => 'Prints a tenth of all the money there is, over ten days', 'burn' => 'Burns a tenth of it, over ten days', 'dear' => 'The rate goes from 5 to 20, half a point a day', 'cheap' => 'The rate goes to nothing',
    'cap' => 'Bread is held at 95 in the hundred for thirty days, everywhere', 'holiday' => 'Companies pay the city half for twenty days, and then a little more', 'fail' => 'A savings house fails: a twentieth of all savings, and nobody lends for two weeks',
    'strike' => 'The carters and hauliers of the first city are out for nine days', 'freight' => 'Players bring 300 crates a day into the fourth city for a month', 'shut' => 'A third of the companies close in a week',
];
const YEAR_DAY = 60;                       // when it happens

/** One year: [day => rows by city]. */
function year_run(string $what, int $seed, array $people = YEAR_FOLK, int $days = 365): array
{
    $of = array_sum($people);
    $luck = fn (string $for): float => (int)hexdec(substr(md5("{$seed}/{$for}"), 0, 7)) / 0x10000000;       // by name, so that two years differ only by what was done to them
    $kinds = [];
    foreach (YEAR_TRADE as $kind => $n) {
        array_push($kinds, ...array_fill(0, $n, $kind));
    }
    $some = function (string $for) use ($people, $of, $luck): int {
        $n = $luck($for) * $of;
        foreach ($people as $city => $folk) {
            if (($n -= $folk) < 0) {
                return $city;
            }
        }
        return 1;
    };
    $firms = [];
    foreach (YEAR_TRADE as $kind => $n) {
        for ($i = 0; $i < round($n * $of / 10000); $i++) {
            $firms[] = [$kind, $some("home/{$kind}/{$i}"), 0.6 + 0.8 * $luck("pull/{$kind}/{$i}")];
        }
    }
    $full = count($firms);
    $part = array_map(fn (int $city): float => 0.23 + 0.10 * $luck("jobs/{$city}"), array_combine(array_keys($people), array_keys($people)));
    $part[1] = 0.29;
    $jobs = array_map(fn (float $x, int $n): float => $x * $n, $part, $people);
    $jobs = array_combine(array_keys($people), $jobs);
    $saved = array_map(fn (int $n, int $city): float => 400000.0 * $n * (0.7 + 0.06 * $city), $people, array_keys($people));
    $saved = array_combine(array_keys($people), $saved);
    $in = array_map(fn (float $n): float => 0.025 * $n, $saved);
    $struck = [];
    $was = [];
    $rate = 50;
    $anchor = 0;
    $miles = [];
    foreach ($people as $a => $_) {
        foreach ($people as $b => $_) {
            $miles[$a][$b] = $a === $b ? 0 : 60 + ($a * 37 + $b * 37 + abs($a - $b) * 53) % 560;
        }
    }
    $out = [];
    $begin = 20600;
    for ($d = 0; $d < $days; $d++) {
        $day = $begin + $d;
        $t = $d - YEAR_DAY;
        // companies come and go
        foreach ($firms as $i => $f) {
            $firms[$i][2] = max(0.3, min(2.2, $f[2] + 0.03 * ($luck("wander/{$i}/{$d}") - 0.5)));
            if ($luck("shut/{$i}/{$d}") < 1 / 200 || ($what === 'shut' && $t >= 0 && $t < 7 && $luck("bad/{$i}/{$d}") < 0.055)) {
                unset($firms[$i]);
            }
        }
        for ($n = 0; $n < 3; $n++) {
            if ($luck("open/{$n}/{$d}") < (1.12 * $full - count($firms)) / 60) {
                $firms[] = [$kinds[(int)($luck("kind/{$n}/{$d}") * count($kinds))], $some("where/{$n}/{$d}"), 0.8];
            }
        }
        $rows = array_fill_keys(array_keys($people), ['firms' => []]);
        foreach ($firms as [$kind, $city, $pull]) {
            $rows[$city]['firms'][$kind] = ($rows[$city]['firms'][$kind] ?? 0) + $pull;
        }
        // now and then a trade has had enough
        if ($luck("strike/{$d}") < 1 / 40) {
            $struck[$some("struck/{$d}")][$kinds[(int)($luck("trade/{$d}") * count($kinds))]] = $d + 3 + (int)(5 * $luck("long/{$d}"));
        }
        if ($what === 'strike' && $t === 0) {
            foreach (['cart', 'brewery', 'trucks', 'ships'] as $kind) {
                $struck[1][$kind] = $d + 8;
            }
        }
        foreach ($struck as $city => $out_there) {
            $struck[$city] = array_filter($out_there, fn (int $to): bool => $to >= $d);
        }
        $money = array_sum($saved);
        $share = count($firms) / max(1, $full);
        foreach ($people as $city => $folk) {
            $r = $was[$city] ?? ['cost' => 1000, 'wage' => 1000, 'trade' => 1000, 'folk' => $folk, 'able' => 1, 'jobs' => 1];
            // a payroll goes after trade and after what a wage is worth, a tenth of the way a day
            $jobs[$city] += 0.1 * ($part[$city] * $folk * (0.4 + 0.6 * $share) * exp(1.3 * log($r['trade'] / 1000) - 1.0 * log($r['wage'] / $r['cost'])) - $jobs[$city]) + 0.004 * $folk * ($luck("hands/{$city}/{$d}") - 0.5);
            $save = (int)($was[0]['st']['save'] ?? 1000) / 1000;
            $saved[$city] += $in[$city] * $folk / YEAR_FOLK[$city] * $r['wage'] / 1000 - 0.025 * $saved[$city] * $r['cost'] / 1000 * $save;
            if ($t >= 0 && $t < 10 && $what === 'print') {
                $saved[$city] += 0.01 * $money * $folk / $of;
            }
            if ($t >= 0 && $t < 10 && $what === 'burn') {
                $saved[$city] *= 0.99;
            }
            if ($t >= 0 && $t < 5 && $what === 'fail') {
                $saved[$city] *= 0.99;
            }
            $rows[$city] += ['folk' => $people[$city], 'jobs' => (int)max(0, round($jobs[$city])), 'money' => (int)($saved[$city] + 60000 * $folk), 'ill' => (int)round($folk * (0.03 + 0.01 * $luck("ill/{$city}/{$d}"))), 'struck' => $struck[$city] ?? [],
                'crates' => $what === 'freight' && $city === 4 && $t >= 0 && $t < 30 ? ['sardines' => 150, 'soap' => 150] : [],
                'market' => ['food' => [[0.05 * (intdiv($day + $city, 2) * 7 % 5 - 2) / 2, 'The weather']], 'fuel' => [[0.08 * (intdiv($day + $city, 2) * 3 % 5 - 2) / 2, 'The weather']]]];
        }
        // some of those without go where there is more
        foreach ($people as $city => $folk) {
            $to = $some("to/{$city}/{$d}");
            if (isset($was[$to]['able']) && $to !== $city && $folk > 5 && econ_idle($was[$city]) > econ_idle($was[$to]) + 3 && $luck("go/{$city}/{$d}") < 0.5) {
                $go = max(1, (int)round(0.0012 * $folk));
                $people[$city] -= $go;
                $people[$to] += $go;
            }
        }
        $rate = match ($what) { 'dear' => $t >= 0 ? min(200, $rate + 5) : $rate, 'cheap' => $t >= 0 ? max(0, $rate - 5) : $rate, default => $rate };
        $fx = ['caps' => $what === 'cap' && $t >= 0 && $t < 30 ? [0 => ['bread' => 950]] : [], 'fees' => $what === 'holiday' && $t >= 0 ? [0 => $t < 20 ? 500 : ($t < 40 ? 1100 : 1000)] : [], 'credit' => $what === 'fail' && $t >= 0 && $t < 14 ? 0.3 : 1.0];
        $was = econ_model(['day' => $day, 'was' => $was, 'now' => $rows, 'miles' => $miles, 'anchor' => $anchor, 'rate' => $rate, 'calm' => $what === 'fail' && $t >= 0 && $t < 40 ? 45 : 70, 'fx' => $fx]);
        $anchor = $was[0]['st']['anchor'];
        $out[$d] = $was;
    }
    return $out;
}

$o = getopt('', ['only:', 'quick', 'cities', 'seed:']);
$quick = isset($o['quick']);
$seed = (int)($o['seed'] ?? 7);
$bad = [];
$check = function (bool $ok, string $what) use (&$bad): void {
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . "\n";
    $ok || $bad[] = $what;
};
$years = [];
$steepest = fn (array $year, int $city, string $col): float => max(array_map(fn (int $d): float => abs(log($year[$d][$city][$col] / $year[$d - 1][$city][$col])), range(1, count($year) - 1)));
foreach (YEAR_WHAT as $what => $words) {
    if (isset($o['only']) && !in_array($what, ['calm', $o['only']], true)) {
        continue;
    }
    $years[$what] = $y = year_run($what, $seed);
    if (!$quick) {
        echo "\n{$words}\n" . ($what === 'calm' ? '' : "(day " . YEAR_DAY . "; in brackets: against the quiet year)\n") . sprintf("%5s %7s %7s %7s %7s %14s %6s %14s %14s %12s %8s %6s\n", 'day', 'bread', 'rent', 'fuel', 'medic.', 'living', 'week%', 'wages', 'trade', 'idle%', 'building', 'money');
        for ($d = 0; $d < 365; $d += $d >= 50 && $d < 130 && $what !== 'calm' ? 5 : 20) {
            $r = $y[$d][0];
            $c = $years['calm'][$d][0];
            $by = fn (string $col): string => $what === 'calm' ? '' : sprintf('(%+d)', $r[$col] - $c[$col]);
            printf("%5d %7d %7d %7d %7d %7d%7s %6s %7d%7s %7d%7s %6.1f%6s %8d %6d\n", $d, $r['bread'], $r['rent'], $r['fuel'], $r['medicine'], $r['cost'], $by('cost'), $d < 7 ? '' : sprintf('%+.1f', 100 * ($r['cost'] / $y[$d - 7][0]['cost'] - 1)),
                $r['wage'], $by('wage'), $r['trade'], $by('trade'), econ_idle($r), $what === 'calm' ? '' : sprintf('(%+.1f)', econ_idle($r) - econ_idle($c)), $r['building'], intdiv($r['money'], 1000000));
        }
    }
    // what must be so of any year
    $most = $edge = 0;
    foreach (array_keys(YEAR_FOLK) as $city) {
        foreach (array_keys(MCC_ECON_GOODS) as $good) {
            $most = max($most, $steepest($y, $city, $good));
            $run = 0;
            foreach ($y as $rows) {
                $run = $rows[$city][$good] <= MCC_ECON_LOW || $rows[$city][$good] >= MCC_ECON_HIGH ? $run + 1 : 0;
                $edge = max($edge, $run);
            }
        }
    }
    $check($most <= ($what === 'cap' ? MCC_ECON_LOOSE : MCC_ECON_MOVE) + 0.002, sprintf('%s: no price anywhere moves more than %.1f%% in a day', $what, 100 * (exp($most) - 1)));
    $check($edge === 0, "{$what}: no price is ever at the end of its rope ({$edge} days)");
}
if (isset($o['cities']) || !$quick) {
    echo "\nThe cities, at the end of a quiet year\n" . sprintf("%5s %7s %7s %7s %7s %7s %7s %7s %7s %7s  %s\n", 'city', 'people', 'bread', 'rent', 'fuel', 'medic.', 'living', 'wages', 'trade', 'idle%', 'why');
    foreach (array_slice(end($years['calm']), 0, null, true) as $city => $r) {
        printf("%5d %7d %7d %7d %7d %7d %7d %7d %7d %7.1f  %s\n", $city, $r['folk'], $r['bread'], $r['rent'], $r['fuel'], $r['medicine'], $r['cost'], $r['wage'], $r['trade'], econ_idle($r), implode('; ', array_map(fn (array $w): string => "{$w[2]}: {$w[0]} ({$w[1]})", array_slice($r['st']['why'], 0, 2))));
    }
}
// and of a quiet one
$c = $years['calm'];
$of = fn (string $col, int $city = 0, int $from = 40): array => array_map(fn (array $r): int => $r[$city][$col], array_slice($c, $from));
$cost = $of('cost');
$check(min($cost) > 850 && max($cost) < 1180, 'calm: living stays near the usual, ' . min($cost) . ' to ' . max($cost));
$check(max($cost) - min($cost) >= 20, 'calm: and it is not a flat line');
$idle = array_map(fn (array $r): float => econ_idle($r[0]), array_slice($c, 40));
$check(min($idle) > 4 && max($idle) < 17, 'calm: idle between ' . min($idle) . ' and ' . max($idle) . ' in the hundred');
$check(min($of('trade')) > MCC_ECON_TRADE[0] + 10 && max($of('trade')) < MCC_ECON_TRADE[1] - 5, 'calm: trade between ' . min($of('trade')) . ' and ' . max($of('trade')));
$turns = 0;
$bread = $of('bread', 1);
$moves = array_values(array_filter(array_map(fn (int $i): int => $bread[$i + 1] - $bread[$i], range(0, count($bread) - 2)), fn (int $n): bool => abs($n) > 1));
foreach ($moves as $i => $n) {
    $turns += $i > 0 && ($n > 0) !== ($moves[$i - 1] > 0) ? 1 : 0;
}
$check($turns < 80, "calm: bread changes its mind {$turns} times in 325 days");
$last = array_diff_key(end($c), [0 => 1]);
$check(max(array_column($last, 'cost')) - min(array_column($last, 'cost')) >= 40, 'calm: the dearest city is ' . (max(array_column($last, 'cost')) - min(array_column($last, 'cost'))) . ' above the cheapest');
$gap = fn (string $what, string $col, int $after, int $city = 0): float => isset($years[$what]) ? ($col === 'idle' ? econ_idle($years[$what][YEAR_DAY + $after][$city]) - econ_idle($c[YEAR_DAY + $after][$city]) : $years[$what][YEAR_DAY + $after][$city][$col] - $c[YEAR_DAY + $after][$city][$col]) : 0.0;
foreach ([
    ['print', 'cost', 2, 25, 1, 'money printed is dearer living, but not at once'], ['print', 'trade', 0, 8, 1, 'and trade is better for it to begin with'], ['burn', 'cost', 2, 25, -1, 'money burnt is cheaper living'], ['burn', 'trade', 0, 10, -1, 'and worse trade'],
    ['dear', 'cost', 3, 60, -1, 'a dear rate brings prices down'], ['dear', 'idle', 3, 40, 1, 'and puts people out of work'], ['cheap', 'cost', 3, 40, 1, 'a cheap one does the opposite'], ['cap', 'bread', 0, 20, -1, 'a cap holds the price'],
    ['cap', 'bread', 0, 36, 1, 'and afterwards it is dearer than it would have been'], ['holiday', 'trade', 1, 15, 1, 'a holiday is good for trade'], ['holiday', 'trade', -1, 38, -1, 'and is paid for'], ['fail', 'trade', 0, 14, -1, 'a house that fails takes trade with it'],
    ['strike', 'bread', 0, 8, 1, 'a strike makes bread dear'], ['shut', 'bread', -1, 12, 1, 'so do companies that close'], ['shut', 'idle', 0, 15, 1, 'and there is less work'],
] as [$what, $col, $soon, $late, $sign, $words]) {
    if (!isset($years[$what])) {
        continue;
    }
    $city = $what === 'strike' ? 1 : 0;
    [$a, $b] = [$gap($what, $col, $soon, $city), $gap($what, $col, $late, $city)];
    $check($b * $sign > ($col === 'idle' ? 0.5 : 3) && ($what === 'cap' || abs($a) < max(6, abs($b) / 2)), sprintf('%s: %s (%s %+.1f after %d days, %+.1f after %d)', $what, $words, $col, $a, $soon, $b, $late));
}
if (isset($years['freight'])) {
    $check($gap('freight', 'bread', 20, 4) < -20, sprintf('freight: bread in the city that got it is %+d', $gap('freight', 'bread', 20, 4)));
    $check(abs($gap('freight', 'bread', 70, 4)) < 15, 'freight: and as it was when it stops');
}
echo $bad ? "\n" . count($bad) . " not as it should be.\n" : "\nAll as it should be.\n";
exit($bad ? 1 : 0);
