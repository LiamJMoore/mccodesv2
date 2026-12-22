<?php
/**
 * What the ready-made city is like to live in, level by level:  php tools/dev/economy.php [--bars=8] [--all]
 *
 * A rough model of one steady player: they empty their brave and energy bars --bars times over a waking day, always on
 * the crime that is worth most to them, take the daily reward and the missions, train strength, agility and guard
 * evenly, and put a third of what they earn into a weapon, a sixth into armour and a third into the best house those
 * will reach, in shops they are high enough to travel to. It leaves out what a player may or may not bother with (wages,
 * a business, trading, heists, bonuses, a drink to get the will back, and experience from fights), so real players go
 * faster.
 *
 * Three tables: the life itself, with the chance against each challenge bot; what there is to want next at each stage,
 * and how many days of saving for nothing else it takes; and every weapon and piece of armour against the price curve.
 * Every fifth level is printed; --all prints them all. It reads engine/world/ and needs no database; the sums follow
 * docrime.php, gym.php, attack.php, estate.php and check_level().
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
$root = dirname(__DIR__, 2);
require $root . '/engine/Formula.php';
require $root . '/engine/world/World.php';
require $root . '/engine/Progress.php';
foreach (['Payday', 'Daily', 'Missions'] as $mod) {
    require $root . "/engine/mods/{$mod}.php";
}
$o = getopt('', ['bars::', 'all']);
$bars = max(1, (int)($o['bars'] ?? 8));
$w = world_data();
mt_srand(1);
$crimes = array_merge(...array_values($w['crimes']));
$worth = fn (?string $key): int => $key === null ? 0 : $w['items'][$key][3];
$short = fn (float $n): string => $n >= 1e6 ? rtrim(rtrim(number_format($n / 1e6, 2), '0'), '.') . 'm' : ($n >= 1e4 ? round($n / 1e3) . 'k' : number_format($n));

// the level at which each thing can first be bought, which is when its first city opens
$opens = [];
foreach ($w['shops'] as [$city, , , $stock]) {
    foreach ($stock as $key) {
        $opens[$key] = min($opens[$key] ?? 999, $w['cities'][$city][1]);
    }
}
// and what a thing costs. The workshop counts too, once every part of a recipe is in a shop
$price = array_map(fn ($i) => $i[2], $w['items']);
for ($again = 0; $again < 3; $again++) {
    foreach ($w['recipes'] as [, $makes, , $from, , $needs]) {
        if (!isset($opens[$makes]) && !array_diff_key($needs, $opens)) {
            $opens[$makes] = max($from, ...array_map(fn ($part) => $opens[$part], array_keys($needs)));
            $price[$makes] = world_cost($w, $makes);
        }
    }
}
/** What a player of this level could buy that is $what (weapon or armor), weakest first: [key => strength]. */
$rack = function (string $what, int $level) use ($w, $opens): array {
    $out = [];
    foreach ($opens as $key => $from) {
        if ($from <= $level && ($w['items'][$key][5][$what] ?? 0) > 0) {
            $out[$key] = $w['items'][$key][5][$what];
        }
    }
    asort($out);
    return $out;
};
$best = function (string $what, int $level, float $budget) use ($price, $rack): ?string {
    $pick = null;
    foreach ($rack($what, $level) as $key => $n) {
        $pick = $price[$key] <= $budget ? $key : $pick;
    }
    return $pick;
};
/** The next thing up from $have, cheapest first, that is at least 8% better: [name, price less what the old one fetches], or null. */
$next = function (string $what, int $level, ?string $have) use ($w, $price, $rack, $worth): ?array {
    $out = null;
    $now = $have === null ? 0 : $w['items'][$have][5][$what];
    foreach ($rack($what, $level) as $key => $n) {
        $net = $price[$key] - $worth($have);
        if ($n >= max($now + 1, $now * 1.08) && ($out === null || $net < $out[1])) {
            $out = [$w['items'][$key][1], $net];
        }
    }
    return $out;
};
$houses = $w['houses'];
usort($houses, fn ($a, $b) => $a[2] <=> $b[2]);
/** Points of stat a day from the gym: bars spread over sixteen waking hours, will coming back ten every five minutes. */
$will = 100;
$gym = function (int $level, int $house, float $days) use ($bars, &$will): float {
    for ($day = 0; $day < max(1, round($days)); $day++) {
        $gain = 0.0;
        for ($b = 0; $b < $bars; $b++) {
            for ($i = 0; $i < 10 + 2 * $level; $i++) {
                $gain += 2.0 * ($will + 20) / 150;
                $will = max(0, $will - 2);
            }
            $will = min($house, $will + 120 * ($b === $bars - 1 ? 8 + 16 / $bars : 16 / $bars));
        }
    }
    return $gain;
};
$fight = function (array $me, array $bot) use ($w): float {
    $wins = 0;
    for ($i = 0; $i < 120; $i++) {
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
    return $wins / 1.2;
};
usort($w['bots'], fn ($a, $b) => $a[2] <=> $b[2]);
printf("%d bars a day. Bots, by level: %s\n%5s %5s %6s  %-36s %4s %9s %9s %5s %8s %5s %5s %5s  %s\n", $bars, implode(' ', array_column($w['bots'], 2)), 'level', 'days', 'total', 'best crime', 'odds', 'crime/day', 'other/day', 'share', 'stat', 'weap', 'arm', 'will', 'chance against the bots around this level');
$day = 0.0;
$xp = 0.0;
$stat = 10.0;
$earned = 100.0;
$wants = '';
$worst = [0, 0, ''];
for ($level = 1; $level <= 100; $level++) {
    $brave = 3 + 2 * $level;
    $crime = null;
    foreach ($crimes as $c) {
        if ($c[1] <= $brave) {
            $odds = formula_value(world_formula($c[1], $c[3]), ['LEVEL' => $level, 'CRIMEXP' => $xp, 'WILL' => 60]) / 100;
            $each = $odds * ($c[2] + (isset($c[10]['item']) ? $worth($c[10]['item']) : 0)) / $c[1];
            if ($crime === null || $each > $crime['each']) {
                $crime = ['name' => $c[0], 'odds' => $odds, 'each' => $each, 'exp' => $odds * $c[2] / $c[1] / 8];
            }
        }
    }
    $from_crime = $crime['each'] * $brave * $bars;
    // thirty daily rewards averaged, and three missions of which six in ten get finished
    $other = array_sum(array_map(fn ($d) => daily_reward($d, $level)['money'], range(1, 30))) / 30 + 0.6 * array_sum(array_map(fn ($size) => mission_pay($size, $level), [0, 1, 2]));
    $income = $from_crime + $other;
    $days = 2.2 * ($level + 1) ** 3 / ($crime['exp'] * $brave * $bars);
    $weapon = $best('weapon', $level, $earned / 3) ?? 'bottle';
    $armour = $best('armor', $level, $earned / 6);
    $home = 0;
    foreach ($houses as $i => $h) {
        $home = $h[1] <= $earned / 3 ? $i : $home;
    }
    $me = ['hp' => 50 + 50 * $level, 'stat' => $stat, 'weapon' => $w['items'][$weapon][5]['weapon'], 'armor' => $armour === null ? 0 : $w['items'][$armour][5]['armor']];
    if (isset($o['all']) || $level < 6 || $level % 5 === 0) {
        $around = array_filter($w['bots'], fn ($b) => $b[2] >= $level * 0.6 - 2 && $b[2] <= $level * 1.3 + 3);
        printf("%5d %5.1f %6.0f  %-36s %3d%% %9s %9s %4d%% %8s %5d %5d %5d  %s\n", $level, $days, $day, $crime['name'], $crime['odds'] * 100, $short($from_crime), $short($other), $other / $from_crime * 100, $short($stat), $me['weapon'], $me['armor'], $houses[$home][2],
            implode(' ', array_map(fn ($b) => $b[2] . ':' . round($fight($me, $b)) . '%', $around)));
    }
    $up = isset($houses[$home + 1]) ? [$houses[$home + 1][0], $houses[$home + 1][1] - $houses[$home][1]] : null;
    $soonest = 9999;
    $soon = 9999;          // the same for what is not on sale yet: it can be saved for while they wait for its city to open
    $line = '';
    foreach (['weapon' => $weapon, 'armor' => $armour, 'house' => $up] as $what => $have) {
        $want = $what === 'house' ? $have : $next($what, $level, $have);
        if ($want !== null) {
            $line .= sprintf('  %-27.27s %7s %5.1f days', $want[0], $short($want[1]), $want[1] / $income);
            $soonest = min($soonest, $want[1] / $income);
            continue;
        }
        for ($later = $level + 1; $what !== 'house' && $later <= 100 && $next($what, $later, $have) === null; $later++);
        if ($what !== 'house' && $later <= 100) {
            $soon = min($soon, max(($later - $level) * $days, $next($what, $later, $have)[1] / $income));
        }
        $line .= sprintf('  %-44s', $what === 'house' || $later > 100 ? '(owns the best there is)' : "(the next is sold from level {$later})");
    }
    $soonest = $soonest === 9999 ? $soon : $soonest;
    $worst = $soonest > $worst[1] ? [$level, $soonest] : $worst;
    if (in_array($level, [1, 5, 10, 20, 35, 50, 75, 100], true) || isset($o['all'])) {
        $wants .= sprintf("%5d %8s%s\n", $level, $short($income), $line);
    }
    $day += $days;
    $xp += $brave * $bars * $days * $crime['odds'];
    $earned += $income * $days;
    $stat += $gym($level, $houses[$home][2], $days) * $days / 3;
}
printf("Level 100 after %.0f days, having earned %s.\n\nWhat there is to want, and days of saving for nothing else (what you own is traded in)\n%5s %8s  %-44s  %-44s  %s\n%s", $day, $short($earned), 'level', 'a day', 'next weapon', 'next armour', 'next house', $wants);
printf("The longest anybody waits for the nearest of the three: %.1f days, at level %d.\n", $worst[1], $worst[0]);

// ---- every weapon and piece of armour, against a smooth curve through the shop prices
echo "\nStrength for the price, against the curve (100 is on it), with what it fetches second-hand\n";
foreach (['weapon', 'armor'] as $what) {
    $rows = array_filter($w['items'], fn ($i) => ($i[5][$what] ?? 0) > 0);
    $cost = fn (string $key) => $w['items'][$key][2] ?: world_cost($w, $key);
    foreach ($rows as $key => $i) {
        $rows[$key]['cost'] = $cost($key);
    }
    uasort($rows, fn ($a, $b) => $a['cost'] <=> $b['cost']);
    foreach ($rows as $key => $i) {
        $should = economy_curve($what, $i['cost']);
        if ($i['cost'] > 0) {
            printf("  %-6s %-30s %9s  %4d  %4d%%  resale %2d%%%s\n", $i[0], $i[1], $short($i['cost']), $i[5][$what], 100 * $i[5][$what] / max(1, $should), 100 * $i[3] / $i['cost'], $i[2] > 0 ? '' : '  (made)');
        }
    }
}

/** What a thing costs to have made, taking shop prices for its parts and second-hand prices for what only crime supplies. */
function world_cost(array $w, string $key): int
{
    foreach ($w['recipes'] as [, $makes, $qty, , $fee, $needs]) {
        if ($makes === $key) {
            foreach ($needs as $part => $n) {
                $i = $w['items'][$part];
                $fee += $n * ($i[2] > 0 ? $i[2] : (world_cost($w, $part) ?: $i[3]));
            }
            return intdiv($fee, $qty);
        }
    }
    return 0;
}

/** The strength a price should buy, read off a line through these points on a log scale. */
function economy_curve(string $what, float $price): float
{
    $points = $what === 'weapon'
        ? [90 => 4, 400 => 7, 1400 => 10, 3800 => 14, 13000 => 21, 38000 => 30, 95000 => 41, 210000 => 54, 360000 => 64, 800000 => 82, 1800000 => 105, 4500000 => 135, 11000000 => 170, 20000000 => 200, 40000000 => 244, 76000000 => 290, 120000000 => 338, 190000000 => 388, 270000000 => 431, 320000000 => 455]
        : [280 => 2, 1600 => 4, 7000 => 8, 20000 => 12, 55000 => 17, 110000 => 23, 260000 => 30, 650000 => 40, 2200000 => 56, 7500000 => 78, 14000000 => 95, 25000000 => 112, 54000000 => 140, 100000000 => 168, 155000000 => 190, 230000000 => 215];
    $was = null;
    foreach ($points as $p => $n) {
        if ($price <= $p) {
            return $was === null ? $n : exp(log($was[1]) + (log($n) - log($was[1])) * (log($price) - log($was[0])) / (log($p) - log($was[0])));
        }
        $was = [$p, $n];
    }
    return (float)$was[1];
}
