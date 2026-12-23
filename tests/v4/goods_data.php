<?php
/**
 * The modern things, read as data: is each worth what it costs beside the old things, does it come from somewhere, has it
 * a drawing of its own, and is it well said? Run by up_goods.py; prints one "ok" or "FAIL" line a question and needs no
 * database. With --fair it prints every price beside what the old things would make it.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
$root = dirname(__DIR__, 2);
require $root . '/engine/world/World.php';
require $root . '/engine/ItemArt.php';
require $root . '/engine/mods/Tip.php';
$w = world_data();
$new = (require $root . '/engine/world/more/modern.php') + ['recipes' => []];
$old = array_diff_key($w['items'], $new['items']);
$ask = function (string $what, array $wrong): void {
    echo ($wrong ? 'FAIL  ' : 'ok    ') . $what . ($wrong ? "\n      " . substr(implode('; ', $wrong), 0, 900) : '') . "\n";
};

// ---- what a point of anything costs, from the old things in shops that do that and nothing else: [stat => [how much => dollars]]
$points = [];
foreach ($old as $i) {
    if ($i[2] > 0 && count($i[5]['does'] ?? []) === 1) {
        [$stat, $n] = $i[5]['does'][0];
        $n = is_string($n) ? (int)$n . '%' : abs($n);
        $points[$stat][$n] = min($points[$stat][$n] ?? PHP_INT_MAX, $i[2]);
    }
}
/** What this much of a stat costs among the old things: on a line between the two nearest sizes, by the point outside them. */
$fair = function (string $stat, int|string $n) use (&$points): float {
    if (is_string($n)) {
        return (int)$n >= 100 ? 3500.0 : 300.0 * (int)$n / 25;          // a bandage is a quarter for 300; all of it at once is what the bottled cure charges
    }
    $on = array_filter($points[$stat] ?? [], 'is_int', ARRAY_FILTER_USE_KEY);
    ksort($on);
    $was = null;
    foreach ($on as $much => $cost) {
        if (abs($n) <= $much) {
            return $was === null ? $cost * abs($n) / $much : $was[1] + ($cost - $was[1]) * (abs($n) - $was[0]) / ($much - $was[0]);
        }
        $was = [$much, $cost];
    }
    return $was === null ? 0.0 : $was[1] * abs($n) / $was[0];
};
// an old thing that does this and more, for less than the line above would have it, brings the line down
foreach ($old as $i) {
    $does = $i[5]['does'] ?? [];
    if ($i[2] > 0 && count($does) > 1 && is_int($does[0][1]) && isset($points[$does[0][0]]) && !array_filter($does, fn ($d) => in_array($d[0], ['jail', 'hospital'], true) ? (int)$d[1] > 0 : (int)$d[1] < 0) && $fair(...$does[0]) > $i[2]) {
        $points[$does[0][0]][abs($does[0][1])] = $i[2];
    }
}
$worth = function (array $i) use ($fair): float {
    $sum = 0.0;
    foreach ($i[5]['does'] ?? [] as [$stat, $n]) {
        $good = in_array($stat, ['jail', 'hospital'], true) ? (int)$n < 0 : (int)$n > 0;
        $sum += ($good ? 1 : -1) * $fair($stat, $n);
    }
    return $sum;
};
if (in_array('--fair', $argv, true)) {
    foreach ($new['items'] as $key => $i) {
        if (($i[5]['does'] ?? []) && $i[2] > 0) {
            printf("%-16s %8d  fair %8.0f  %4d%%  resale %d%%\n", $key, $i[2], $f = $worth($i), 100 * $i[2] / $f, 100 * $i[3] / $i[2]);
        }
    }
    exit;
}
