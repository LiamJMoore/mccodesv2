<?php
/**
 * Does any way of trading coins come out ahead? Plays the prices of engine/mods/Coins.php (the same coin_step(), the same ends,
 * the same fee) and the ideas people have about them, thousands of times over.
 *
 *     php tools/dev/coins_sim.php [--runs=3200] [--days=30] [--jobs=2]
 *
 * Each run is one month of one coin, which may be new or half way through its life. Every idea sees only what a player sees:
 * the prices up to now, how jumpy the coin is, and the news. Buying is once per visit, a visit is an hour, and the prices
 * between visits only reach standing orders. A line is the average result per dollar put in at a time, with twice its
 * standard error. "No fee" adds the fees back: it is what would show an edge, and it has to be nothing. Exits 1 if one is found.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
$root = dirname(__DIR__, 2);
function days_share(float $p, int $l): int { return (int)($p * $l); }                    // the game is not needed, only its sums
require "{$root}/engine/mods/Coins.php";
$o = getopt('', ['runs::', 'days::', 'jobs::', 'part::']) + ['runs' => 3200, 'days' => 30, 'jobs' => 2];
[$runs, $days, $jobs] = [(int)$o['runs'], (int)$o['days'], max(1, (int)$o['jobs'])];

/** Every idea: fn(prices so far by the hour, position [coins, cash spent, price paid], mood, hours) => how much of its dollar to have in the coin, or null to leave it. */
$ideas = [
    'buy and hold' => fn ($p, $in, $at, $mood) => 1.0,
    'buy the dip (down 10% in a day), sell 10% up' => fn ($p, $in, $at, $mood) => $in > 0 ? (end($p) > $at * 1.1 ? 0.0 : null) : (count($p) > 24 && end($p) < $p[count($p) - 25] * .9 ? 1.0 : null),
    'buy the crash (down 30% in two days), hold three days' => fn ($p, $in, $at, $mood, $held) => $in > 0 ? ($held >= 72 ? 0.0 : null) : (count($p) > 48 && end($p) < $p[count($p) - 49] * .7 ? 1.0 : null),
    'momentum (up 5% in six hours), out when it turns' => fn ($p, $in, $at, $mood) => count($p) < 7 ? null : ($in > 0 ? (end($p) < $p[count($p) - 7] ? 0.0 : null) : (end($p) > $p[count($p) - 7] * 1.05 ? 1.0 : null)),
    'moving averages (6 over 48 hours)' => fn ($p, $in, $at, $mood) => count($p) < 48 ? null : (array_sum(array_slice($p, -6)) / 6 > array_sum(array_slice($p, -48)) / 48 ? 1.0 : 0.0),
    'grid (a tenth more for each 3% down, less for each 3% up)' => fn ($p, $in, $at, $mood) => max(0.0, min(1.0, .5 - .1 * round(log(end($p) / $p[0]) / .03))),
    'sell at +5%, hold losers' => fn ($p, $in, $at, $mood) => $in > 0 ? (end($p) > $at * 1.05 ? 0.0 : null) : 1.0,
    'stop at -5%, let winners run' => fn ($p, $in, $at, $mood) => $in > 0 ? (end($p) < $at * .95 ? 0.0 : null) : 1.0,
    'only when it is wild' => fn ($p, $in, $at, $mood) => $mood === 2 ? 1.0 : 0.0,
    'only when it is quiet' => fn ($p, $in, $at, $mood) => $mood === 0 ? 1.0 : 0.0,
    'buy on good news, sell on bad' => fn ($p, $in, $at, $mood, $held, $news) => $news === 0 ? null : ($news > 0 ? 1.0 : 0.0),
    'buy on bad news, sell on good' => fn ($p, $in, $at, $mood, $held, $news) => $news === 0 ? null : ($news > 0 ? 0.0 : 1.0),
    'wait for it to be nearly bought up or closed' => fn ($p, $in, $at, $mood) => end($p) > 8 || end($p) < .125 ? 1.0 : 0.0,
    'back whatever the last day did' => fn ($p, $in, $at, $mood) => count($p) < 25 ? null : (end($p) > $p[count($p) - 25] ? 1.0 : 0.0),
    'double after a loss' => null, 'standing orders: buy 4% down, sell 4% up' => null,
];

function sim_part(array $ideas, int $runs, int $days): array
{
    $fee = MCC_COIN_FEE / 1000;
    $sum = array_fill_keys(array_keys($ideas), [0, 0.0, 0.0, 0.0, 0.0]);         // runs, net, net squared, before fees, squared
    $book = array_values(array_slice(coin_book(), 0, 8));
    $ends = ['months' => 0, 'dead' => 0, 'closed' => 0, 'bought' => 0];
    $move = [];
    for ($r = 0; $r < $runs; $r++) {
        $b = $book[$r % count($book)];
        [$price, $mood, $path, $moods, $end] = [exp(1.2 * coin_bell()), 1, [], [], null];      // 1 is the first price it ever had: this one may be on its way
        if ($price <= 1 / MCC_COIN_FLOOR * 1.05 || $price >= MCC_COIN_ROOF * .95) {
            $price = 1.0;
        }
        $path[] = $price;
        $moods[] = $mood;
        for ($t = 1; $t <= $days * MCC_COIN_DAY; $t++) {
            $price = coin_step($price, $b, $mood, coin_bell());
            $path[] = $price;
            $moods[] = $mood;
            if ($price <= 1 / MCC_COIN_FLOOR || $price >= MCC_COIN_ROOF) {
                $end = $price == 0 ? 'dead' : ($price < 1 ? 'closed' : 'bought');
                $ends[$end]++;
                break;
            }
        }
        $ends['months']++;
        $n = count($path) - 1;
        for ($t = MCC_COIN_DAY; $t <= $n && $path[$t] > 0; $t += MCC_COIN_DAY) {
            $move[$b[0]][] = log($path[$t] / $path[$t - MCC_COIN_DAY]);
        }
        foreach ($ideas as $name => $idea) {
            $cash = $paid = 0.0;                                       // what has gone in and out, and the fees among it
            $have = $at = 0.0;
            $trade = function (float $want, float $p) use (&$cash, &$paid, &$have, &$at, $fee): void {      // dollars' worth to hold
                $d = $want - $have * $p;
                if ($d > .01) {
                    $at = ($have * $at + $d) / ($have + $d / $p);
                    $have += $d / $p;
                } elseif ($d < -.01) {
                    $have = $want <= 0 ? 0.0 : $want / $p;
                } else {
                    return;
                }
                $cash -= $d;
                $paid += abs($d) * $fee;
            };
            if ($idea !== null) {
                $seen = [];
                $since = 0;
                for ($t = 0; $t <= $n && $path[$t] > 0 && !($end !== null && $t === $n); $t += 12) {
                    $seen[] = $path[$t];
                    $news = 0;
                    if ($t % 24 === 0 && $t >= 24) {
                        $m = log($path[$t] / $path[$t - 24]);
                        $news = abs($m) > $b[1] * .55 ? ($m <=> 0) : 0;
                    }
                    $want = $idea($seen, $have, $at, $moods[$t], $since, $news);
                    if ($want !== null && ($want === 0.0 || $have == 0 || ($want < 1.0 && abs($want - $have * $path[$t]) > .08))) {
                        $was = $have;
                        $trade($want, $path[$t]);
                        $since = $was == 0 ? 0 : $since;
                    }
                    $since++;
                }
            } elseif ($name === 'double after a loss') {              // a day at a time, up to eight times the stake
                $stake = .125;
                for ($t = 0; $t < $n; $t += MCC_COIN_DAY) {
                    $trade($stake, $path[$t]);
                    if ($t + MCC_COIN_DAY > $n || ($end !== null && $t + MCC_COIN_DAY === $n)) {
                        break;                                         // it ended with the stake in it: paid below, whatever that is
                    }
                    $to = $path[$t + MCC_COIN_DAY];
                    $won = $to > $path[$t] * (1 + 2 * $fee);
                    $trade(0, $to);
                    $stake = $won ? .125 : min(1.0, $stake * 2);
                }
            } else {                                                   // every five minutes, at the price of the move that got there
                $mark = $path[0];
                for ($t = 1; $t <= $n && $path[$t] > 0 && !($end !== null && $t === $n); $t++) {
                    if ($have == 0 ? $path[$t] <= $mark * .96 : $path[$t] >= $mark * 1.04) {
                        $trade($have == 0 ? 1.0 : 0.0, $path[$t]);
                        $mark = $path[$t];
                    }
                }
            }
            if ($have > 0) {
                $last = $have * $path[$n];
                $cash += $last;
                $paid += $end === null ? $last * $fee : 0;             // a coin that comes off the board pays without one
            }
            $s = &$sum[$name];
            $s = [$s[0] + 1, $s[1] + $cash - $paid, $s[2] + ($cash - $paid) ** 2, $s[3] + $cash, $s[4] + $cash ** 2];
            unset($s);
        }
    }
    return [$sum, $ends, array_map(fn (array $m): array => [count($m), array_sum(array_map(abs(...), $m)), count(array_filter($m, fn ($x) => abs($x) > .3))], $move)];
}

if (isset($o['part'])) {
    echo json_encode(sim_part($ideas, $runs, $days));
    exit;
}
$began = microtime(true);
$procs = [];
for ($i = 0; $i < $jobs; $i++) {
    $procs[] = popen(PHP_BINARY . ' ' . escapeshellarg(__FILE__) . ' --part=1 --runs=' . intdiv($runs, $jobs) . " --days={$days}", 'r');
}
[$sum, $ends, $move] = [[], [], []];
foreach ($procs as $p) {
    [$s, $e, $m] = json_decode(stream_get_contents($p), true);
    pclose($p);
    foreach ($s as $k => $v) {
        $sum[$k] = array_map(fn ($a, $b) => $a + $b, $sum[$k] ?? [0, 0, 0, 0, 0], $v);
    }
    foreach ($e as $k => $v) {
        $ends[$k] = ($ends[$k] ?? 0) + $v;
    }
    foreach ($m as $k => $v) {
        $move[$k] = array_map(fn ($a, $b) => $a + $b, $move[$k] ?? [0, 0, 0], $v);
    }
}
echo "What a day does to a coin\n";
foreach ($move as $k => [$n, $abs, $big]) {
    printf("  %-18s moves %4.1f%% on average, and more than 30%% on %4.1f days in a hundred\n", $k, 100 * $abs / $n, 100 * $big / $n);
}
printf("In %d months: %d died, %d were taken off the board, %d were bought up\n\n%-60s %18s %18s\n", $ends['months'], $ends['dead'], $ends['closed'], $ends['bought'], "What a month of each idea makes, in cents for a dollar", 'after fees', 'no fee');
$bad = [];
foreach ($sum as $k => [$n, $a, $aa, $c, $cc]) {
    $se = fn (float $x, float $xx): float => sqrt(max(0, $xx / $n - ($x / $n) ** 2) / $n);
    printf("%-60s %+8.1f +- %-6.1f %+8.1f +- %-6.1f\n", $k, 100 * $a / $n, 200 * $se($a, $aa), 100 * $c / $n, 200 * $se($c, $cc));
    if ($a / $n > 3.5 * $se($a, $aa) || $c / $n > 4 * $se($c, $cc)) {
        $bad[] = $k;
    }
}
printf("\n%s (%.0f seconds)\n", $bad ? 'AN EDGE, or a leak: ' . implode('; ', $bad) : 'ok    none of them comes out ahead, and before fees every one is worth nothing either way', microtime(true) - $began);
exit($bad ? 1 : 0);
