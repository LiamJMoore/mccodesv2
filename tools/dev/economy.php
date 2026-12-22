<?php
/**
 * What the ready-made city is like to live in, level by level:  php tools/dev/economy.php [--bars=8] [--levels=20]
 *
 * A rough model of one steady player: they empty their brave and energy bars --bars times a day, always on the crime
 * that is worth most to them, take the daily reward and the missions, train strength, agility and guard evenly, and
 * spend half of what they earn on the best weapon and armour it will buy. Then it fights them against each challenge
 * bot. It reads engine/world/ and needs no database; the sums follow docrime.php, gym.php, attack.php and check_level().
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
$root = dirname(__DIR__, 2);
require $root . '/engine/Formula.php';
require $root . '/engine/world/World.php';
require $root . '/engine/Progress.php';
require $root . '/engine/mods/Payday.php';
require $root . '/engine/mods/Daily.php';
require $root . '/engine/mods/Missions.php';
$opt = getopt('', ['bars::', 'levels::']);
$bars = (int)($opt['bars'] ?? 8);
$levels = max(1, min(100, (int)($opt['levels'] ?? 20)));
$w = world_data();
mt_srand(1);
$crimes = array_merge(...array_values($w['crimes']));
$gear = fn (string $what, float $budget): int => max([0] + array_map(fn ($i) => $i[5][$what] ?? 0, array_filter($w['items'], fn ($i) => $i[2] > 0 && $i[2] <= $budget)));
$fight = function (array $me, array $bot) use ($w): float {
    $wins = 0;
    for ($i = 0; $i < 300; $i++) {
        [$a, $b] = [$me['hp'], 50 + 50 * $bot[2]];
        while (true) {
            if (mt_rand(1, 100) <= max(10, min(95, 60 * $me['stat'] / $bot[4]))) {
                $b -= max(1, (int)($me['weapon'] * $me['stat'] / ($bot[5] / 1.5) * mt_rand(8000, 12000) / 10000) - ($bot[7] ? $w['items'][$bot[7]][5]['armor'] : 0));
            }
            if ($b <= 0) {
                $wins++;
                break;
            }
            if (mt_rand(1, 100) <= max(10, min(95, 60 * $bot[4] / $me['stat']))) {
                $a -= max(1, (int)($w['items'][$bot[6]][5]['weapon'] * $bot[3] / ($me['stat'] / 1.5) * mt_rand(8000, 12000) / 10000) - $me['armor']);
            }
            if ($a <= 0) {
                break;
            }
        }
    }
    return $wins / 3;
};
printf("%d bars a day\n%5s %7s %6s  %-34s %5s %9s %9s %5s %7s %6s %6s  %s\n", $bars, 'level', 'days', 'total', 'best crime', 'odds', 'crime/day', 'other/day', 'share', 'stat', 'weapon', 'armour', 'chance against each bot');
$day = 0.0;
$xp = 0.0;
$stat = 10.0;
$earned = 100.0;
for ($level = 1; $level <= $levels; $level++) {
    $brave = 3 + 2 * $level;
    $best = null;
    foreach ($crimes as $c) {
        if ($c[1] <= $brave) {
            $odds = formula_value(world_formula($c[1], $c[3]), ['LEVEL' => $level, 'CRIMEXP' => $xp, 'WILL' => 60]) / 100;
            $each = $odds * $c[2] / $c[1];
            if ($best === null || $each > $best['each']) {
                $best = ['name' => $c[0], 'odds' => $odds, 'each' => $each];
            }
        }
    }
    $from_crime = $best['each'] * $brave * $bars;
    // thirty daily rewards averaged, and three missions of which six in ten get finished
    $other = array_sum(array_map(fn ($d) => daily_reward($d, $level)['money'], range(1, 30))) / 30 + 0.6 * array_sum(array_map(fn ($size) => mission_pay($size, $level), [0, 1, 2]));
    $days = 2.2 * ($level + 1) ** 3 / ($from_crime / 8);
    $me = ['hp' => 50 + 50 * $level, 'stat' => $stat, 'weapon' => max(4, $gear('weapon', $earned / 3)), 'armor' => $gear('armor', $earned / 6)];
    printf("%5d %7.2f %6.1f  %-34s %4d%% %9s %9s %4d%% %7d %6d %6d  %s\n", $level, $days, $day, $best['name'], $best['odds'] * 100, number_format($from_crime), number_format($other), $other / $from_crime * 100, $stat, $me['weapon'], $me['armor'],
        implode(' ', array_map(fn ($b) => sprintf('%3d', $fight($me, $b)), $w['bots'])));
    $day += $days;
    $xp += $brave * $bars * $days * $best['odds'];
    $earned += ($from_crime + $other) * $days;
    $stat += (10 + 2 * $level) * $bars * $days * 2 * 0.55 / 3;       // will falls as you train, so a point of energy gives about half a point more than it would fresh
}
printf("Level {$levels} after %.0f days.\n", $day);
