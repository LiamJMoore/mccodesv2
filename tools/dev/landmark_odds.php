<?php
/**
 * LMCodes: how hard the four landmarks with a mark to beat are:  php tools/dev/landmark_odds.php
 *
 * Plays each a few thousand times as somebody careless and as somebody who thinks, and prints what they score and how often
 * the best of three beats the house. Exits 1 if thinking does not pay, or if either is hopeless or certain. No database.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
$root = dirname(__DIR__, 2);
require $root . '/engine/Art.php';
require $root . '/engine/mods/LandmarkGames.php';
mt_srand(7);
$roll = fn (int $a, int $b): int => mt_rand($a, $b);
$any = [4 => fn (array $s): int => mt_rand(0, 2), 8 => fn (array $s): int => mt_rand(0, 2), 12 => fn (array $s): int => mt_rand(20, 99), 13 => fn (array $s): int => $s['out'] >= 2 && mt_rand(0, 3) === 0 ? 9 : $s['tells'][1]];
$think = [
    // as far down as is safe, and stop when the smallest pull could break it
    4 => function (array $s): int {
        foreach (MCC_HAMMER_PULLS as $i => [, , $most]) {
            if ($most <= $s['up']) {
                return $i;
            }
        }
        return 9;
    },
    // the fastest thing that usually stays under what the corner will take, with an eye on the next
    8 => function (array $s, int $week): int {
        $c = landmark_corners($week);
        $take = 0;
        foreach (MCC_BELL_MOVES as $i => [, $a, $b]) {
            if (max(6, $s['mph'] + ($a + $b) / 2) <= $c[$s['n']] + 1 && (!isset($c[$s['n'] + 1]) || $s['mph'] + ($a + $b) / 2 - 12 <= $c[$s['n'] + 1] + 2)) {
                $take = $i;
            }
        }
        return $take;
    },
    // halve what is left, and let the edges out by how far it can have moved
    12 => function (array $s): int {
        [$lo, $hi] = [34, 85];
        foreach ($s['shots'] as [$at, $call]) {
            [$a, $b] = [3 => [15, 60], 2 => [6, 14], 1 => [2, 5], 0 => [0, 1]][abs($call)];
            [$lo, $hi] = $call < 0 ? [max($lo, $at + $a), min($hi, $at + $b)] : [max($lo, $at - $b), min($hi, $at - $a)];
            [$lo, $hi] = [$lo - 3, $hi + 3];
        }
        return max(20, min(99, intdiv($lo + $hi, 2)));
    },
    // go with his eyes; when his foot says otherwise and there is something to lose, stop
    13 => fn (array $s): int => $s['tells'][0] !== $s['tells'][1] && $s['out'] >= 3 ? 9 : $s['tells'][0],
];
$bad = 0;
foreach (MCC_MARKS as $city => [$most]) {
    foreach (['careless' => $any, 'careful' => $think] as $who => $how) {
        $sum = $beat = 0;
        $top = 0;
        for ($i = 0; $i < 4000; $i++) {
            $week = 202600 + $i % 52;
            $best = 0;
            for ($t = 0; $t < MCC_MARK_TRIES; $t++) {
                $s = landmark_run_new($city, $roll);
                while (!$s['over']) {
                    $s = landmark_run_step($city, $s, $how[$city](landmark_run_shown($s), $week), $week, $roll) ?? $s;
                }
                $sum += $s['score'];
                $best = max($best, $s['score']);
            }
            $top = max($top, $best);
            $beat += $best > landmark_house($city, $week)[0] ? 1 : 0;
        }
        $rate[$who] = $beat / 4000;
        printf("%2d  %-9s mean %6.1f of %4d, best seen %4d, beats the house in %3d weeks of 100\n", $city, $who, $sum / 12000, $most, $top, round(100 * $rate[$who]));
    }
    $bad += $rate['careful'] < .2 || $rate['careful'] > .85 || $rate['careless'] > .6 * $rate['careful'] ? 1 : 0;
}
exit($bad ? 1 : 0);
