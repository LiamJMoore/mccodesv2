<?php
/**
 * The ready-made city, read as data: does everything in it lead somewhere, and is it worth what it says? Run by
 * atlas.py; prints one "ok" or "FAIL" line for each question and needs no database.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
$root = dirname(__DIR__, 2);
require $root . '/engine/Formula.php';
require $root . '/engine/world/World.php';
require $root . '/engine/mods/Tip.php';
$w = world_data();
$items = $w['items'];
$crimes = array_merge(...array_values($w['crimes']));
$ask = function (string $what, array $wrong): void {
    echo ($wrong ? 'FAIL  ' : 'ok    ') . $what . ($wrong ? "\n      " . substr(implode('; ', $wrong), 0, 600) : '') . "\n";
};

$short = [];
foreach (['cities' => 14, 'items' => 230, 'shops' => 48, 'crimes' => 70, 'houses' => 18, 'jobs' => 12, 'courses' => 30, 'bots' => 24, 'recipes' => 40, 'gang_crimes' => 12] as $what => $least) {
    $n = $what === 'crimes' ? count($crimes) : count($w[$what]);
    $n < $least && $short[] = "{$what} {$n} of {$least}";
}
$ask('the city is as big as it is meant to be', $short);

// ---- names
$wrong = [];
$lists = ['cities' => array_column($w['cities'], 0), 'items' => array_column($items, 1), 'shops' => array_column($w['shops'], 1), 'crimes' => array_column($crimes, 0), 'houses' => array_column($w['houses'], 0), 'jobs' => array_column($w['jobs'], 0),
    'courses' => array_column($w['courses'], 0), 'bots' => array_column($w['bots'], 0), 'recipes' => array_column($w['recipes'], 0), 'gang crimes' => array_column($w['gang_crimes'], 0), 'what crimes and groups are called' => [...array_keys($w['crimes']), ...array_column($crimes, 0)],
    'what items say' => array_column($items, 4), 'house wills' => array_column($w['houses'], 2)];
foreach ($lists as $what => $names) {
    foreach (array_count_values(array_map(fn ($n) => strtolower((string)$n), $names)) as $name => $n) {
        $n > 1 && $wrong[] = "{$what}: {$name} {$n} times";
    }
}
$ask('no name, description or will is used twice', $wrong);
$wrong = [];
foreach (array_diff_key($lists, ['what items say' => 1, 'house wills' => 1, 'shops' => 1, 'recipes' => 1]) as $what => $names) {        // those two forms take anything
    foreach ($names as $name) {
        preg_match('/^[A-Za-z0-9_-]+( [A-Za-z0-9_-]+)*$/D', (string)$name) || $wrong[] = "{$what}: {$name}";
    }
}
$ask('the staff forms would take every name', $wrong);
$wrong = [];
array_walk_recursive($w, function ($text, $key) use (&$wrong): void {
    is_string($text) && preg_match('/[^\x20-\x7e]/', $text) && $wrong[] = substr($text, 0, 60);
});
// these are printed between single quotes in staff forms
foreach (array_merge(array_column($items, 4), array_column($w['cities'], 2), array_column($w['courses'], 8), array_column($w['jobs'], 2), array_column($crimes, 5)) as $text) {
    preg_match('/[\'"<>&]/', (string)$text) && $wrong[] = substr((string)$text, 0, 60);
}
foreach ($w['jobs'] as $j) {
    strlen($j[2]) > 255 && $wrong[] = $j[0] . ' says too much';
}
$ask('every text is plain ASCII, and has no quotes where a staff form would break on them', $wrong);

// ---- where each thing comes from. A crafted thing counts once all its parts can be had
$from = [];
$sold = [];
foreach ($w['shops'] as [$city, $shop, , $stock]) {
    foreach ($stock as $key) {
        $from[$key] = true;
        $sold[$key] = min($sold[$key] ?? 999, $w['cities'][$city][1]);
    }
}
$wrong = array_map(fn ($key) => "{$key} has no price", array_keys(array_filter($sold, fn ($l, $key) => $items[$key][2] < 1, ARRAY_FILTER_USE_BOTH)));
foreach ($items as $key => $i) {
    $i[2] > 0 && !isset($sold[$key]) && $wrong[] = "{$key} has a price and no shop";
}
$ask('everything in a shop has a price, and everything with a price is in a shop', $wrong);
foreach ($crimes as $c) {
    isset($c[10]['item']) && $from[$c[10]['item']] = true;
}
$named = array_map(fn ($i) => $i[1], $items);
foreach (array_merge(...MCC_TIP_LOCAL) as $name) {                  // what a heap on the Tip has of its own
    $key = array_search($name, $named, true);
    $key !== false && $items[$key][3] <= MCC_TIP_WORTH * MCC_TIP_DEEP ** 2 && $from[$key] = true;
}
do {
    $before = count($from);
    foreach ($w['recipes'] as [, $makes, , , , $needs]) {
        !array_diff_key($needs, $from) && $from[$makes] = true;
    }
} while (count($from) > $before);
$ask('everything can be had: from a shop, a crime, the Tip or a recipe that can be made', array_keys(array_diff_key($items, $from)));
$wrong = [];
$part = [];
foreach ($w['recipes'] as $r) {
    $part += $r[5];
}
foreach ($items as $key => $i) {
    $x = $i[5];
    if (in_array($i[0], ['melee', 'gun', 'armour'], true)) {
        ($x['weapon'] ?? 0) + ($x['armor'] ?? 0) > 0 || $wrong[] = "{$key} is no use in a fight";
    } elseif (in_array($i[0], ['food', 'medical', 'tonic'], true)) {
        ($x['does'] ?? []) || isset($part[$key]) || $wrong[] = "{$key} does nothing";
    } elseif ($i[0] === 'part') {
        isset($part[$key]) || $wrong[] = "{$key} is a part of nothing";
    }
}
$ask('everything is good for something', $wrong);
$ask('there is a shop in every city and one thing at least that is sold only there', array_values(array_filter(array_map(function ($id) use ($w) {
    $here = $else = [];
    foreach ($w['shops'] as $s) {
        $s[0] === $id ? $here = [...$here, ...$s[3]] : $else = [...$else, ...$s[3]];
    }
    return array_diff($here, $else) ? null : $w['cities'][$id][0];
}, array_keys($w['cities'])))));

// ---- money loops
$wrong = [];
foreach ($items as $key => $i) {
    $i[2] > 0 && $i[3] >= $i[2] && $wrong[] = $key;
}
$ask('nothing sells for what it costs', $wrong);
// the least a thing can be had for without a crime: null when it takes one
$cost = array_map(fn ($i) => $i[2] > 0 ? $i[2] : null, $items);
$wrong = [];
for ($again = 0; $again < 6; $again++) {
    foreach ($w['recipes'] as [$name, $makes, $qty, , $fee, $needs]) {
        $sum = $fee;
        foreach ($needs as $key => $n) {
            $sum = $sum === null || $cost[$key] === null ? null : $sum + $n * $cost[$key];
        }
        $sum !== null && $sum <= $qty * $items[$makes][3] && $wrong[$name] = "{$name} costs {$sum} and fetches " . $qty * $items[$makes][3];
        if ($sum !== null && ($cost[$makes] === null || $sum / $qty < $cost[$makes])) {
            $cost[$makes] = $sum / $qty;
        }
    }
}
foreach ($w['recipes'] as [$name, $makes, $qty, , $fee, $needs]) {
    $stolen = $fee;
    foreach ($needs as $key => $n) {
        $stolen += $n * ($items[$key][2] ?: $items[$key][3]);
    }
    $stolen <= $qty * $items[$makes][3] && $wrong[$name] = "{$name} makes money out of what the parts would fetch";
}
$ask('no recipe makes money, from a shop or out of stolen parts', $wrong);
$best = max(array_map(fn ($c) => 0.95 * ($c[2] + (isset($c[10]['item']) ? $items[$c[10]['item']][3] : 0)) / $c[1], $crimes));
$wrong = [];
foreach ($items as $key => $i) {
    foreach ($i[5]['does'] ?? [] as [$stat, $n]) {
        $stat === 'brave' && $n > 0 && $cost[$key] !== null && $cost[$key] < $n * $best && $wrong[] = "{$key}: {$n} brave for {$cost[$key]}";
    }
}
$ask('no brave can be bought for less than a crime makes of it', $wrong);
$dear = [];
foreach ($items as $key => $i) {
    max($i[2], $i[3]) > 2000000000 && $dear[] = $key;
}
$ask('every price fits its column', $dear);

// ---- crimes
$wrong = [];
$last = [0, 0.0];
usort($crimes, fn ($a, $b) => $a[1] <=> $b[1]);
foreach ($crimes as $c) {
    [$name, $brave, $cash, $chance, $jail] = $c;
    $formula = world_formula($brave, $chance);
    $opens = max(1, (int)ceil(($brave - 3) / 2));
    $at = fn (int $level, int $xp, int $will): float => formula_value($formula, ['LEVEL' => $level, 'CRIMEXP' => $xp, 'WILL' => $will]);
    $weak = $at($opens, 0, 0);
    $plain = $at($opens, $brave * 40, 100);
    $strong = $at(100, 5000000, 5000);
    $weak >= 40 && $weak <= 85 && $plain >= $weak && $plain <= 90 && $strong >= $plain && $strong <= 95 || $wrong[] = sprintf('%s: %.0f, %.0f, %.0f', $name, $weak, $plain, $strong);
    $at(1, 0, 0) <= 85 || $wrong[] = "{$name}: too easy at level 1";
    $jail > 0 && $jail <= 240 || $wrong[] = "{$name}: {$jail} minutes in jail";
    str_contains($c[7], '{money}') || $wrong[] = "{$name}: does not say what it paid";
}
$ask('every crime is a fair risk when it opens, better with practice, and never certain', $wrong);
$wrong = [];
$braves = array_column($crimes, 1);
for ($level = 1; $level < 100; $level++) {
    array_filter($braves, fn ($b) => $b > 3 + 2 * ($level - 5) && $b <= 3 + 2 * $level) || $wrong[] = "level {$level}";
}
$ask('there is a new crime every five levels at the most, all the way to 100', $wrong);
$wrong = [];
$pays = fn (array $c): float => $c[3] * $c[2] / $c[1];
foreach ($crimes as $c) {
    isset($c[10]['item']) && $items[$c[10]['item']][3] > $c[2] && $wrong[] = "{$c[0]} is worth more for the thing than the cash";
    foreach ($crimes as $d) {
        $d[1] >= $c[1] * 1.5 && $d[1] > 5 && $pays($d) <= $pays($c) && $wrong[] = "{$d[0]} pays no better than {$c[0]}";
    }
}
$ask('a crime half as hard again pays better for its brave, and what it leaves in the bag is the smaller part', $wrong);

// ---- cities, bots, jobs, houses
$wrong = [];
$levels = array_column($w['cities'], 1);
sort($levels);
foreach ($levels as $i => $l) {
    $i && $l - $levels[$i - 1] > 14 && $wrong[] = "nothing between {$levels[$i - 1]} and {$l}";
}
$levels[0] === 1 && end($levels) <= 100 || $wrong[] = 'the first or the last';
foreach ($w['bots'] as $b) {
    $w['cities'][$b[1]][1] <= $b[2] || $wrong[] = "{$b[0]} is in a city that opens later";
    ($items[$b[6]][5]['weapon'] ?? 0) > 0 && ($b[7] === null || ($items[$b[7]][5]['armor'] ?? 0) > 0) || $wrong[] = "{$b[0]} is holding the wrong thing";
}
$ask('the cities open one after another, and every bot is where a player of its level can go, properly dressed', $wrong);
$wrong = [];
foreach ($w['jobs'] as $j) {
    foreach ($j[3] as $i => $r) {
        $i && $r[1] <= $j[3][$i - 1][1] && $wrong[] = "{$j[0]}: {$r[0]} is no rise";
        max($r[5], $r[6], $r[7]) > 99999 && $wrong[] = "{$j[0]}: {$r[0]} asks too much for the form";
    }
}
$houses = $w['houses'];
usort($houses, fn ($a, $b) => $a[2] <=> $b[2]);
foreach ($houses as $i => $h) {
    $i && $h[1] <= $houses[$i - 1][1] && $wrong[] = "{$h[0]} is better than {$houses[$i - 1][0]} and cheaper";
}
foreach ($w['gang_crimes'] as $g) {
    $g[2] > 0 && $g[3] > $g[2] && str_contains($g[5], '{muny}') || $wrong[] = $g[0];
}
$ask('promotions pay more, bigger houses cost more, gang crimes say what they took', $wrong);
