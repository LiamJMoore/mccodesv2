<?php
/**
 * LMCodes: a year of owning plant on the Grid:  php tools/dev/grid_sim.php [seeds]
 *
 * Works out every half hour of a year under a few different secrets, and takes each kind of plant through it: left as it was bought, minded
 * sensibly by somebody who reads the page once a day, and as well as the page's own figures allow. Then what a player who fills their ceiling makes a day at levels 5, 20 and 50.
 * No database. Exits 1 if the best a careful owner can do is more than a tenth over the Investment Bank's best term on the same money.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
$root = dirname(__DIR__, 2);
foreach (['helpers', 'Bonus', 'Art', 'mods/Travel', 'mods/Weather', 'mods/Happenings', 'mods/Payday', 'mods/Invest', 'mods/Grid', 'mods/GridMarket'] as $f) {
    require_once "{$root}/engine/{$f}.php";
}
$seeds = max(1, min(8, (int)($argv[1] ?? 2)));
$from = grid_slot_of((int)strtotime('2027-01-04'));
$bank = max(array_map(fn (int $d, int $r): float => $r / 10 / $d, array_keys(MCC_INVEST_TERMS), MCC_INVEST_TERMS));       // percent a day
/** How each kind is minded: [name => fn(plant, today's rows, yesterday's rows): plant]. It sees only what the page shows: what has been. */
$hours = function (array $rows, int $n, bool $dear): int {           // the first of $n half hours together that were cheapest, or dearest
    $best = null;
    foreach (range(0, 48 - $n) as $i) {
        $v = array_sum(array_column(array_slice($rows, $i, $n), 'price'));
        if ($best === null || ($dear ? $v > $best[0] : $v < $best[0])) {
            $best = [$v, $i];
        }
    }
    return $best[1];
};
$mind = [
    'solar' => ['turned for the evening' => fn ($p, $y) => ['mode' => 'split'] + $p],
    'wind' => ['up in every gale' => fn ($p, $y) => ['mode' => 'late'] + $p],
    'batt' => ['by yesterday\'s prices' => function ($p, $y) use ($hours) { $p['plan'] = sprintf('%02d-%02d', $hours($y, 5, false), $hours($y, 4, true)); return $p; },
        'standing by' => fn ($p, $y) => ['mode' => 'reserve'] + $p,
        'whichever paid more' => function ($p, $y) use ($hours) {
            [$in, $out] = [$hours($y, 5, false), $hours($y, 4, true)];
            $trade = 2 * array_sum(array_column(array_slice($y, $out, 4), 'price')) / 4 - 2.27 * array_sum(array_column(array_slice($y, $in, 5), 'price')) / 5;
            $wait = array_sum(array_column($y, 'res')) / 200;
            $p['mode'] = $wait > $trade ? 'reserve' : 'trade';
            $p['plan'] = sprintf('%02d-%02d', $in, $out);
            return $p;
        }],
    'peak' => ['starts at fuel and a fifth' => fn ($p, $y) => ['bid' => (int)($y[47]['gas'] * 1.4 * 1.2)] + $p, 'starts at 60' => fn ($p, $y) => ['bid' => 60] + $p, 'standing by' => fn ($p, $y) => ['mode' => 'reserve'] + $p],
    'nuke' => ['always a week ahead' => function ($p, $y, $week) { if ($p['mode'] !== 'ahead') { [$p['mode'], $p['fix'], $p['fix_to']] = ['ahead', grid_ahead_price(array_sum(array_column($week, 'price')) / count($week), end($week)['gas']), $p['settled'] + 1 + MCC_GRID_AHEAD]; } return $p; }],
    'cable' => ['whichever way paid yesterday' => function ($p, $y) {
        $p['plan'] = '';
        foreach (array_chunk($y, 12) as $q) {
            $d = array_sum(array_column($q, 'price')) - array_sum(array_column($q, 'far'));
            $p['plan'] .= abs($d) < 24 ? '-' : ($d > 0 ? 'i' : 'o');
        }
        return $p;
    }],
];
$sum = [];
$season = [];
for ($seed = 1; $seed <= $seeds; $seed++) {
    $GLOBALS['set'] = ['engine_weather' => '', 'engine_weather_key' => 'sim' . $seed, 'engine_weather_cities' => '1,2,3,4,5,6,7,8,9,10,11,12,13,14', 'engine_happening' => 'off'];
    $year = [];
    for ($s = $from; $s < $from + 366 * 48; $s++) {
        $year[intdiv($s - $from, 48)][] = grid_work($s);
    }
    foreach (MCC_GRID_KINDS as $kind => $k) {
        foreach (['left alone' => null] + $mind[$kind] as $how => $do) {
            foreach ($k['cities'] as $city => $more) {
                [$mode, $bid, $plan] = grid_starts_as($kind);
                [, $kw, $price] = $k['sizes'][2];
                $kw = intdiv($kw * $more, 100);
                $p = ['id' => $city + 3, 'kind' => $kind, 'city' => $city, 'kw' => $kw, 'paid' => $price, 'mode' => $mode, 'bid' => $bid, 'plan' => $plan, 'fix' => 0, 'fix_to' => 0, 'cond' => 100000, 'soc' => 0, 'hot' => 0,
                    'out_from' => 0, 'out_to' => 0, 'out_why' => '', 'due' => 0, 'earned' => 0, 'mwh' => 0, 'book' => '', 'settled' => $from + 47];
                $works = 0;
                $worst = [];
                for ($d = 1; $d < 366; $d++) {
                    $do !== null && $p = $do($p, $year[$d - 1], array_merge(...array_slice($year, max(0, $d - 7), min(7, $d))));
                    if ($k['works'][0] > 0 && $p['cond'] < 72000 && $p['out_why'] === '') {
                        $works += grid_works_price($p);
                        [$p['out_from'], $p['out_to'], $p['out_why']] = [$p['settled'] + 1, $p['settled'] + 1 + $k['works'][0], 'works'];
                    }
                    $was = $p['earned'];
                    $p = grid_run($p, $year[$d], $p['settled'] + 48);
                    $worst[intdiv($d, 7)] = ($worst[intdiv($d, 7)] ?? 0) + $p['earned'] - $was;
                    $season[$kind][$how][intdiv((int)date('n', $p['settled'] * 1800) % 12, 3)][] = ($p['earned'] - $was) / $price;
                }
                sort($worst);
                $sum[$kind][$how][$city][] = [($p['earned'] / 100 - $works) / $price / 365 * 100, $worst[2] / $price / 7, end($worst) / $price / 7];
            }
        }
    }
}
$avg = fn (array $a): float => array_sum($a) / max(1, count($a));
$best = $lazy = [];
printf("%-34s%10s%10s%10s   %s\n", 'Percent of its price, a day', 'a year', 'bad week', 'best week', 'winter, spring, summer, autumn; by city');
foreach ($sum as $kind => $hows) {
    foreach ($hows as $how => $cities) {
        $all = array_merge(...array_values($cities));
        $by = array_map(fn ($c) => $avg(array_column($c, 0)), $cities);
        $year = max($by);                                               // whoever reads the page picks the better place
        printf("%-34s%10.3f%10.3f%10.3f   %s; %s\n", "{$kind}, {$how}", $avg($by), $avg(array_column($all, 1)), $avg(array_column($all, 2)), implode(' ', array_map(fn ($q) => number_format($avg($season[$kind][$how][$q]), 2), range(0, 3))), implode(' ', array_map(fn ($c, $v) => "{$c}:" . number_format($v, 2), array_keys($by), $by)));
        $how === 'left alone' ? $lazy[$kind] = $avg($by) : 0;
        $best[$kind] = max($best[$kind] ?? 0, $year);
    }
}
rsort($best);
$top = $avg(array_slice($best, 0, 3));                                    // two each of the three best kinds: six plants
// somebody who sells everything twice a year and buys what suits the season: the three best kinds of each half, less what selling costs
$half = 0;
foreach ([[0, 3], [1, 2]] as $qs) {
    $each = [];
    foreach ($season as $kind => $hows) {
        $each[] = max(array_map(fn (array $q): float => $avg(array_map(fn (int $i): float => $avg($q[$i]), $qs)), $hows));
    }
    rsort($each);
    $half += array_sum(array_slice($each, 0, 3)) / 6;
}
$half -= 2 * (100 - MCC_GRID_BACK) / 365;
printf("\nSelling up twice a year for what suits the season: %.3f.", $half);
printf("\nThe Investment Bank's best term: %.3f. The three best kinds, best placed and minded: %.3f. Everything left as bought: %.3f.\n\n", $bank, $top, $avg($lazy));
foreach ([5, 20, 50, 100] as $l) {
    printf("Level %-4d ceiling $%s: $%s a day well minded (%.1f%% of an ordinary day), $%s left alone; the bank on the same money $%s\n", $l, number_format(grid_cap($l)), number_format(grid_cap($l) * $top / 100), grid_cap($l) * $top / ordinary_day($l), number_format(grid_cap($l) * $avg($lazy) / 100), number_format(grid_cap($l) * $bank / 100));
}
$bad = $top > $bank * 1.1 || $half > $bank * 1.1 || max($best) > $bank * 1.25;
echo $bad ? "TOO MUCH.\n" : "Within bounds.\n";
exit($bad ? 1 : 0);
