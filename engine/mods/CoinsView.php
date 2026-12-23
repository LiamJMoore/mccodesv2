<?php
declare(strict_types=1);

/** LMCodes: what crypto.php draws: the coins, the candles, and sums of money too small for whole dollars. The rules are in Coins.php. */

const MCC_COIN_RANGES = ['d' => ['Day', 900, 86400], 'w' => ['Week', 7200, 7 * 86400], 'm' => ['Month', 28800, 30 * 86400]];
/** The faces struck on the coins, on a square of 40. */
const MCC_COIN_FACES = [
    'crown' => 'M10 27l-2-13 7 6 5-9 5 9 7-6-2 13z', 'lamp' => 'M16 9h8l4 13H12zM18 24h4v4h-4zM14 29h12v2H14z', 'moon' => 'M25 9a12 12 0 100 22 10 10 0 010-22z', 'flame' => 'M20 8c1 6 8 8 8 15a8 8 0 01-16 0c0-4 3-5 4-9 2 1 3 2 3 4 1-3 1-6 1-10z',
    'toast' => 'M11 12c0-4 18-4 18 0 2 2 0 5-1 5v13H12V17c-1 0-3-3-1-5zM16 17v8h2v-8zM22 17v8h2v-8z', 'pit' => 'M9 10h22v3H9zM12 15h3v16h-3zM25 15h3v16h-3zM18 15h4v9l2 0-4 5-4-5 2 0z', 'drop' => 'M20 8c5 7 8 11 8 15a8 8 0 01-16 0c0-4 3-8 8-15z',
    'wave' => 'M8 16c4-5 8-5 12 0s8 5 12 0v4c-4 5-8 5-12 0s-8-5-12 0zM8 24c4-5 8-5 12 0s8 5 12 0v4c-4 5-8 5-12 0s-8-5-12 0z', 'ring' => 'M20 9a11 11 0 100 22 11 11 0 000-22zM20 14a6 6 0 110 12 6 6 0 010-12z',
    'brick' => 'M8 12h11v7H8zM21 12h11v7H21zM8 21h5v7H8zM15 21h10v7H15zM27 21h5v7h-5z', 'umbrella' => 'M20 8c8 0 12 6 12 12H8c0-6 4-12 12-12zM19 20h2v8a3 3 0 01-6 0h2a1 1 0 002 0z',
];

/** A price in dollars, with as many figures after the point as it needs. */
function coin_money(int $price): string
{
    $d = $price / 100000;
    return '$' . number_format($d, $d >= 1000 ? 0 : ($d >= 1 ? 2 : ($d >= .01 ? 4 : 5)));
}

/** How many coins. */
function coin_many(int $qty): string
{
    $n = $qty / 10000;
    return $n >= 1000 ? number_format($n) : rtrim(rtrim(number_format($n, 4), '0'), '.');
}

function coin_face(string $symbol, int $size = 32): string
{
    [, , , , $colour, $face] = coin_book()[$symbol] ?? ['', 0, 0, 0, '#A9B4BD', 'ring'];
    $dark = px_mix($colour, '#0B0B0D', .55);
    $light = px_mix($colour, '#FFFFFF', .35);
    return "<svg class='coin-face' width='{$size}' height='{$size}' viewBox='0 0 40 40' aria-hidden='true'><circle cx='20' cy='20' r='20' fill='{$dark}'/><circle cx='20' cy='19' r='18.500' fill='{$colour}'/><circle cx='20' cy='19' r='15.500' fill='none' stroke='{$dark}' stroke-width='1.200' stroke-dasharray='1.500 1.700'/>"
        . "<path d='M4 13A18 18 0 0127 2' fill='none' stroke='{$light}' stroke-width='1.600' stroke-linecap='round'/><path d='" . MCC_COIN_FACES[$face] . "' fill='{$dark}' fill-rule='evenodd' transform='translate(3 2) scale(.85)'/></svg>";
}

/** The day so far, small, for the board. */
function coin_spark(array $closes, bool $up): string
{
    if (count($closes) < 2) {
        return "<svg class='spark' viewBox='0 0 120 30' aria-hidden='true'></svg>";
    }
    [$low, $high] = [min($closes), max($closes)];
    $pts = '';
    foreach (array_values($closes) as $i => $p) {
        $pts .= round(120 * $i / (count($closes) - 1), 1) . ',' . round(27 - 24 * ($p - $low) / max(1, $high - $low), 1) . ' ';
    }
    return "<svg class='spark " . ($up ? 'up' : 'down') . "' viewBox='0 0 120 30' preserveAspectRatio='none' aria-hidden='true'><polygon points='0,30 {$pts}120,30'/><polyline points='{$pts}'/></svg>";
}

/** The candles for one coin over one range, oldest first: [[at, open, high, low, close], ...]. */
function coin_candles(int $coin, string $range, ?int $now = null): array
{
    global $db;
    [, $span, $back] = MCC_COIN_RANGES[$range];
    return array_map(fn (array $c): array => array_map('intval', array_values($c)), $db->all('SELECT `at`, `o`, `h`, `l`, `c` FROM `v4_coin_candles` WHERE `coin` = ? AND `span` = ? AND `at` > ? ORDER BY `at`', [$coin, $span, ($now ?? time()) - $back - $span]));
}

/** Drawn twice, like the stock market's: wide, and for a phone. $avg is what each coin cost the player, or 0; $marks are prices they are waiting for. */
function coin_chart(array $c, array $candles, float $avg, array $marks, string $range): string
{
    if (count($candles) < 2) {
        return "<div class='cc none'><p>It has only just opened. There is something to draw after the first half hour.</p></div>";
    }
    [, $span] = MCC_COIN_RANGES[$range];
    [$low, $high] = [min(array_column($candles, 3)), max(array_column($candles, 2))];
    $near = fn (float $p): bool => $p > $low * .85 && $p < $high * 1.15;
    $lines = array_values(array_filter($marks, fn (array $m): bool => $near($m[0])));
    foreach (array_merge($avg > 0 && $near($avg) ? [$avg] : [], array_column($lines, 0)) as $p) {
        [$low, $high] = [min($low, $p), max($high, $p)];
    }
    $pad = max(1, ($high - $low) * .07);
    [$min, $max] = [max(0, $low - $pad), $high + $pad];
    $step = 10 ** floor(log10(($max - $min) / 3));
    foreach ([1, 2, 5, 10] as $m) {
        if (($max - $min) / ($step * $m) <= 5) {
            $step *= $m;
            break;
        }
    }
    $first = $candles[0];
    $last = $candles[count($candles) - 1];
    $up = $last[4] >= $first[1];
    $out = '';
    foreach (['wide' => [780, 360, 4, 72, 16, 30], 'narrow' => [380, 290, 2, 62, 14, 28]] as $kind => [$w, $h, $l, $r, $t, $b]) {
        [$t0, $t1] = [$first[0], $last[0] + $span];
        $x = fn (int $at): float => round($l + ($w - $l - $r) * ($at - $t0) / ($t1 - $t0), 1);
        $y = fn (float $p): float => round($t + ($h - $t - $b) * (1 - ($p - $min) / ($max - $min)), 1);
        $g = '';
        for ($p = ceil($min / $step) * $step; $p <= $max; $p += $step) {
            $g .= "<path d='M{$l} {$y($p)}H" . ($w - $r) . "' class='g'/>" . (abs($y($p) - $y($last[4])) > 17 ? "<text x='" . ($w - $r + 8) . "' y='" . ($y($p) + 5) . "'>" . coin_money((int)$p) . '</text>' : '');
        }
        $every = ['d' => 21600, 'w' => 86400, 'm' => 7 * 86400][$range];
        for ($at = (intdiv($t0, $every) + 1) * $every; $at < $t1; $at += $every) {
            if ($x($at) > 24 && $x($at) < $w - $r - 20) {
                $g .= "<path d='M{$x($at)} {$t}V" . ($h - $b) . "' class='g'/><text x='{$x($at)}' y='" . ($h - 8) . "' text-anchor='middle'>" . date(['d' => 'H:i', 'w' => 'D', 'm' => 'j M'][$range], $at) . '</text>';
            }
        }
        $wick = ['up' => '', 'down' => ''];
        $body = ['up' => '', 'down' => ''];
        $wide = max(1.4, ($w - $l - $r) * $span / ($t1 - $t0) * .68);
        foreach ($candles as [$at, $o, $hi, $lo, $cl]) {
            $way = $cl >= $o ? 'up' : 'down';
            $mid = $x($at + intdiv($span, 2));
            $wick[$way] .= "M{$mid} {$y($hi)}V{$y($lo)}";
            $top = $y(max($o, $cl));
            $body[$way] .= 'M' . round($mid - $wide / 2, 1) . " {$top}h" . round($wide, 1) . 'v' . round(max(1.2, $y(min($o, $cl)) - $top), 1) . 'h-' . round($wide, 1) . 'z';
        }
        $mine = '';
        foreach ($lines as [$p, $say]) {
            $mine .= "<path d='M{$l} {$y($p)}H" . ($w - $r) . "' class='wait'/><text x='" . ($w - $r - 6) . "' y='" . ($y($p) - 6) . "' text-anchor='end' class='wait-t'>{$say}</text>";
        }
        if ($avg > 0 && $near($avg)) {
            $mine .= "<path d='M{$l} {$y($avg)}H" . ($w - $r) . "' class='paid'/><text x='" . ($l + 6) . "' y='" . ($y($avg) - 7) . "' class='paid-t'>You paid " . coin_money((int)$avg) . '</text>';
        }
        $out .= "<svg class='{$kind}' viewBox='0 0 {$w} {$h}' data-box='{$l},{$t}," . ($w - $l - $r) . ',' . ($h - $t - $b) . "' role='img' aria-label='" . e(coin_name($c['symbol']) . ': from ' . coin_money($first[1]) . ' to ' . coin_money($last[4]) . ', lowest ' . coin_money((int)round($low)) . ', highest ' . coin_money((int)round($high))) . "'>{$g}
<path d='{$wick['up']}' class='wick up'/><path d='{$wick['down']}' class='wick down'/><path d='{$body['up']}' class='body up'/><path d='{$body['down']}' class='body down'/>{$mine}<path d='M{$l} {$y($last[4])}H" . ($w - $r) . "' class='now'/><g class='tag-now'><rect x='" . ($w - $r + 3) . "' y='" . ($y($last[4]) - 12) . "' width='" . ($r - 4) . "' height='24' rx='4'/><text x='" . ($w - $r / 2 + 1) . "' y='" . ($y($last[4]) + 5) . "' text-anchor='middle'>" . coin_money($last[4]) . "</text></g><path class='read' hidden d='M0 {$t}V" . ($h - $b) . "'/></svg>";
    }
    $points = array_map(fn (array $k): array => [$k[0], $k[1] / 100000, $k[2] / 100000, $k[3] / 100000, $k[4] / 100000], $candles);
    return "<div class='cc " . ($up ? 'up' : 'down') . "' data-span='{$span}' data-points='" . e((string)json_encode($points)) . "'>{$out}<p class='readout' aria-hidden='true'></p></div>";
}

/** "up 2.1%", with an arrow: never by colour alone. */
function coin_moved(int $from, int $to): string
{
    $pc = $from > 0 ? ($to - $from) / $from * 100 : 0.0;
    $say = number_format(abs($pc), abs($pc) >= 100 ? 0 : 1);
    return $say === '0.0' ? "<span class='flat'>no change</span>" : ($pc > 0 ? "<span class='up'>&#9650; {$say}%</span>" : "<span class='down'>&#9660; {$say}%</span>");
}

/** Profit or loss in dollars, the same way. */
function coin_gain(int $n): string
{
    return $n >= 0 ? "<span class='up'>&#9650; " . money_formatter($n) . '</span>' : "<span class='down'>&#9660; " . money_formatter(-$n) . '</span>';
}

/** The four words, shown the one time they are ever shown. */
function coin_words_card(array $words): string
{
    $o = '';
    foreach ($words as $w) {
        $o .= "<li>{$w}</li>";
    }
    return "<section class='four' role='status'><h4>Write these down</h4><ol>{$o}</ol><p>These four words, in this order, open your wallet. This is the only time you will see them, and nobody here can look them up for you. If you lose them, the locksmith takes " . MCC_COIN_SMITH_DAYS . ' days and ' . MCC_COIN_SMITH_CUT / 10 . '% of what is inside.</p></section>';
}
