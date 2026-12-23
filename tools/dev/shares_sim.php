<?php
/**
 * Whether anything beats buying and holding on the exchange:  php tools/dev/shares_sim.php [--markets=40] [--days=120]
 *
 * Plays the real model (engine/mods/SharesModel.php) over many separate markets, and has traders who see everything a player
 * can see act on it at every move, paying the broker's fee both ways. Each is told in percent a day on the money they had to
 * play with, with the standard error, and against somebody who held the same shares all along ("edge"). Before the fee, every one
 * of them should come out at MCC_SHARE_GAIN for the time it was in the market, which is the last column: anything clearly
 * above it would mean that the past says something about the next price. Exits 1 if so.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
require dirname(__DIR__, 2) . '/engine/mods/SharesModel.php';
$o = getopt('', ['markets::', 'days::']);
[$markets, $days] = [max(5, (int)($o['markets'] ?? 40)), max(30, (int)($o['days'] ?? 120))];
const FEE = 0.015;
preg_match_all("/\('([A-Z]+)', '[^']+', (\d+), \d+, \d+, (\d+)\)/", file_get_contents(dirname(__DIR__, 2) . '/engine/Schema.php') . file_get_contents(dirname(__DIR__, 2) . '/engine/schema/148-shares.php'), $m, PREG_SET_ORDER);
$board = [];
foreach ($m as $i => [, $symbol, $price, $swing]) {
    $board[$i + 1] = ['id' => $i + 1, 'price' => (int)$price, 'prev' => (int)$price, 'base' => (int)$price, 'swing' => (int)$swing, 'trade' => array_keys(MCC_SHARE_TRADES)[$i % 5], 'yield' => $swing <= 20 ? 55 : ($swing <= 30 ? 40 : 22)];
}
if (count($board) !== 20) {
    exit('The companies could not be read: ' . count($board) . "\n");
}
/**
 * Each says, for a company, whether they want to be in: true, false, or null to leave it. $h is its last 96 prices, newest last.
 * They keep one lot of each company, worth the same, and never borrow.
 */
$ways = [
    'hold' => fn (array $h, float $p, ?float $paid, int $at, int $id, array $st): ?bool => true,
    'buy the dip (day -6%), sell at +4%' => fn ($h, $p, $paid, $at, $id, $st) => $paid === null ? ($p < $h[0] * .94 ? true : null) : ($p > $paid * 1.04 ? false : null),
    'momentum (day +6%), out at -3%' => fn ($h, $p, $paid, $at, $id, $st) => $paid === null ? ($p > $h[0] * 1.06 ? true : null) : ($p < $h[0] * .97 ? false : null),
    'below its 24-hour average by 4%' => fn ($h, $p, $paid, $at, $id, $st) => ($a = array_sum($h) / 96) > 0 && $p < $a * .96 ? true : ($p > $a ? false : null),
    'grid: buy each -3%, sell each +3%' => fn ($h, $p, $paid, $at, $id, $st) => $paid === null ? ($p < $h[72] * .97 ? true : null) : ($p > $paid * 1.03 ? false : null),
    'dividend hopping' => fn ($h, $p, $paid, $at, $id, $st) => share_pays($id, $at + 900) ? true : (share_pays($id, $at) ? false : null),
    'in before every report' => fn ($h, $p, $paid, $at, $id, $st) => share_reports($id, $at + 900) ? true : (share_reports($id, $at) ? false : null),
    'after a good report, a week' => fn ($h, $p, $paid, $at, $id, $st) => share_reports($id, $at) ? $p > end($h) : (share_reports($id, $at - 7 * 86400) ? false : null),
    'only in a bull market' => fn ($h, $p, $paid, $at, $id, $st) => $st['spell'] === 'bull',
    'only in a bear market' => fn ($h, $p, $paid, $at, $id, $st) => $st['spell'] === 'bear',
    'only when it is calm' => fn ($h, $p, $paid, $at, $id, $st) => $st['nerves']['all'] === 'calm',
    'under two thirds of its first price' => fn ($h, $p, $paid, $at, $id, $st) => $p < $GLOBALS['board'][$id]['base'] * .67 ? true : ($p > $GLOBALS['board'][$id]['base'] ? false : null),
    'last move down: buy, up: sell' => fn ($h, $p, $paid, $at, $id, $st) => $p < end($h) ? true : ($p > end($h) ? false : null),
];
$net = $gross = $in = array_fill_keys(array_keys($ways), []);
$n = count($board);
$spells = $splits = 0;
$moves = [];
$began = microtime(true);
for ($k = 0; $k < $markets; $k++) {
    [$b, $st] = [$board, share_state(null)];
    $h = array_map(fn (array $s): array => array_fill(0, 96, (float)$s['price']), $b);
    $adj = array_fill_keys(array_keys($b), 1.0);                     // shares there are now for each at the start: splits
    $lot = array_fill_keys(array_keys($ways), array_fill(1, $n, null));          // way => company => [shares, paid each, in split-adjusted terms]
    $gain = $free = $time = array_fill_keys(array_keys($ways), 0.0);
    for ($t = 1; $t <= $days * 96; $t++) {
        $at = 1700006400 + $t * 900;
        $events = share_tick($b, $st, $at);
        $pays = [];
        foreach ($events as $e) {
            if ($e['kind'] === 'pays') {
                $pays[$e['stock']] = $e['n'] / 100 * $adj[$e['stock']];
            } elseif ($e['kind'] === 'split' || $e['kind'] === 'merge') {
                $adj[$e['stock']] *= $e['kind'] === 'split' ? 2 : .5;
                $splits++;
            } elseif ($e['stock'] === 0) {
                $spells++;
            }
        }
        foreach ($b as $id => $s) {
            $p = $s['price'] * $adj[$id];                             // one of the first shares, whatever has become of it
            foreach ($ways as $w => $want) {
                $l = $lot[$w][$id];
                if ($l !== null) {
                    $time[$w]++;
                    $free[$w] += (($pays[$id] ?? 0) + $p - end($h[$id])) / $l;             // on a lot of 1 bought at $l
                    $gain[$w] += (($pays[$id] ?? 0) + $p - end($h[$id])) / $l;
                }
                $go = $want($h[$id], $p, $l, $at, $id, $st);
                if ($go === true && $l === null) {
                    $lot[$w][$id] = $p;
                    $gain[$w] -= FEE;
                } elseif ($go === false && $l !== null) {
                    $gain[$w] -= FEE * $p / $l;
                    $lot[$w][$id] = null;
                }
            }
            if ($t % 96 === 0) {
                $moves[$id][] = ($p / $h[$id][0] - 1) ** 2;
            }
            array_shift($h[$id]);
            $h[$id][] = $p;
        }
    }
    foreach ($ways as $w => $_) {
        foreach ($lot[$w] as $id => $l) {
            $gain[$w] -= $l === null ? 0 : FEE * end($h[$id]) / $l;                         // everybody sells up at the end
        }
        $net[$w][] = 100 * $gain[$w] / $n / $days;
        $gross[$w][] = [100 * $free[$w], $time[$w] / 96];
        $in[$w][] = $time[$w] / $n / $days / 96;
    }
}
$mean = fn (array $a): float => array_sum($a) / count($a);
$err = fn (array $a): float => sqrt(array_sum(array_map(fn (float $x): float => ($x - $mean($a)) ** 2, $a)) / max(1, count($a) - 1) / count($a));
printf("%d markets of %d days, %d companies, fee %.1f%% each way. Percent a day; +- is one standard error.\n\n%-40s%18s%12s%22s\n", $markets, $days, $n, FEE * 100, '', 'after fees', 'time in', 'before fees, while in');
// a rate over all the markets together: some traders are hardly ever in, and a market where they were not says nothing
$rate = function (array $a): array {
    [$g, $t] = [array_sum(array_column($a, 0)), max(1e-9, array_sum(array_column($a, 1)))];
    return [$g / $t, sqrt(array_sum(array_map(fn (array $x): float => ($x[0] - $g / $t * $x[1]) ** 2, $a))) / $t];
};
$bad = [];
foreach ($ways as $w => $_) {
    [$r, $re] = $rate($gross[$w]);
    printf("%-40s%+9.3f +-%.3f%11.0f%%%+13.3f +-%.3f\n", $w, $mean($net[$w]), $err($net[$w]), 100 * $mean($in[$w]), $r, $re);
    $d = array_map(fn (float $a, float $b): float => $a - $b, $net[$w], $net['hold']);
    if ($w !== 'hold' && $mean($d) > 3 * $err($d) || $r - 100 * MCC_SHARE_GAIN > 4 * $re) {
        $bad[] = $w;
    }
}
printf("\nThe model promises %+.3f a day. A usual day moves a price", MCC_SHARE_GAIN * 100);
$usual = array_map(fn (array $a): float => 100 * sqrt($mean($a)), $moves);
printf(" %.1f%% (the quietest) to %.1f%% (the wildest). A bull or bear market is called every %.0f days, a split or a merger every %.0f, over the whole board.\n", min($usual), max($usual), $markets * $days / max(1, $spells), $markets * $days / max(1, $splits));
printf("A big holding of every company at level 20, 50 and 100, at the first prices: %s; holding it brings %s a day.\n", implode(', ', array_map(fn (int $l): string => '$' . number_format($l * 25 * array_sum(array_column($board, 'base'))), [20, 50, 100])),
    implode(', ', array_map(fn (int $l): string => '$' . number_format($l * 25 * array_sum(array_column($board, 'base')) * MCC_SHARE_GAIN), [20, 50, 100])));
printf("%.0f seconds.\n%s\n", microtime(true) - $began, $bad ? 'BEATS HOLDING: ' . implode('; ', $bad) : 'Nothing beats holding.');
exit($bad ? 1 : 0);
