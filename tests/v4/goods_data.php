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

// ---- how many, and where from
$items = $new['items'];
$name = fn (string $key): string => $items[$key][1];
$cities = array_count_values(array_column($new['shops'], 0));
$stock = array_unique(array_merge(...array_column($new['shops'], 3)));
$tip = array_merge(...MCC_TIP_LOCAL);
$ask('there are a hundred and fifty new things at the least, in 8 to 12 new shops, two of them at most in one city', array_filter([
    count($items) < 150 ? count($items) . ' things' : '', count($new['shops']) < 8 || count($new['shops']) > 12 ? count($new['shops']) . ' shops' : '', max($cities) > 2 || count($cities) < 8 ? count($cities) . ' cities' : '']));
$wrong = [];
foreach ($items as $key => $i) {
    $ways = (in_array($key, $stock, true) ? 1 : 0) + (in_array($i[1], $tip, true) ? 1 : 0) + (in_array($key, array_column($new['recipes'], 1), true) ? 1 : 0);
    $ways !== 1 && $wrong[] = "{$key} comes from {$ways} places";
    ($i[2] > 0) !== in_array($key, $stock, true) && $wrong[] = "{$key} is priced and not sold, or sold and not priced";
}
$ask('each is sold, found or made, and only one of the three', [...$wrong, ...array_map(fn ($n) => "{$n} is on the Tip and nowhere else", array_diff($tip, array_column($items, 1)))]);
$ask('what is on the Tip can be dug out of it: every heap has something for a hole half as deep as it goes', array_filter(array_map(function (int $heap) use ($items): string {
    $sells = array_intersect_key(array_column($items, 3, 1), array_flip(MCC_TIP_LOCAL[$heap]));
    return max($sells) > MCC_TIP_WORTH * MCC_TIP_DEEP ** 2 || min($sells) > MCC_TIP_WORTH * (MCC_TIP_DEEP / 2) ** 2 ? "heap {$heap}" : '';
}, array_keys(MCC_TIP_HEAPS))));
$ask('every heap on the Tip has a list', array_keys(MCC_TIP_LOCAL) === array_keys(MCC_TIP_HEAPS) ? [] : ['no']);

// ---- worth
$wrong = [];
foreach ($items as $key => $i) {
    if (($i[5]['does'] ?? []) && $i[2] > 0) {
        $much = $i[2] / max(1.0, $worth($i));
        ($much < .97 || $much > 1.6) && $wrong[] = sprintf('%s %d%%', $key, 100 * $much);
        array_filter($i[5]['does'], fn ($d) => $d[0] === 'brave' && $d[1] > 0) && $wrong[] = "{$key} gives brave";
    }
}
$ask('food, medicine and lessons cost by the point what the old ones do, and none gives brave', $wrong);
$wrong = [];
foreach (['weapon', 'armor'] as $side) {
    $curve = [];                                                             // the best there was for the money
    foreach ($old as $i) {
        $i[2] > 0 && ($i[5][$side] ?? 0) > 0 && $curve[] = [$i[2], $i[5][$side]];
    }
    $top = max(array_column($curve, 1));
    foreach ($items as $key => $i) {
        $much = $i[5][$side] ?? 0;
        if ($much > 0) {
            $better = array_filter($curve, fn ($c) => $c[1] >= $much);
            $cheapest = $better ? min(array_column($better, 0)) : PHP_INT_MAX;
            $below = array_filter($curve, fn ($c) => $c[1] < $much);
            $floor = $below ? max(array_map(fn ($c) => $c[0], array_filter($below, fn ($c) => $c[1] === max(array_column($below, 1))))) : 0;
            $much * 2 > $top && $wrong[] = "{$key} is over half of the best there is";
            $i[2] < min($floor, $cheapest) && $wrong[] = "{$key} at {$i[2]} undercuts {$floor}";
        }
    }
}
$ask('no weapon or armour is over half as strong as the best, or cheaper than the old one below it', $wrong);
$ask('nothing sells for more than ninety in the hundred of its price, and nothing useful for more than fifty', array_keys(array_filter($items, fn ($i) => $i[2] > 0 && $i[3] > $i[2] * ($i[5] === [] ? .9 : .5))));

// ---- drawings and words
$drawn = array_map(fn ($i) => item_art_kind(['itmname' => $i[1]]), $items);
$ask('each has a drawing of its own, and it is one of the new ones', [...array_keys(array_filter($drawn, fn ($s) => !isset(MCC_ITEM_MODERN[$s]))), ...array_map(fn ($s) => "{$s} twice", array_keys(array_filter(array_count_values($drawn), fn ($n) => $n > 1)))]);
$ask('no two are the same shape in other colours', (function (): array {
    $seen = $wrong = [];
    foreach (MCC_ITEM_MODERN as $shape => $pieces) {
        $form = preg_replace('/(^|;|\\|)[a-zA-Z](?=[ -])/', '$1', $pieces);
        isset($seen[$form]) && $wrong[] = "{$shape} is {$seen[$form]}";
        $seen[$form] = $shape;
        substr_count($pieces, ';') < 4 && $wrong[] = "{$shape} is hardly drawn";
    }
    return $wrong;
})());
$ask('every name in the list of drawings is a thing there is', array_values(array_diff(array_keys(MCC_ITEM_MODERN_NAMES), array_map(fn ($i) => trim(preg_replace('/[^a-z0-9]+/', ' ', strtolower($i[1]))), $items))));
$wrong = [];
$words = [];
foreach ($items as $key => [, $title, , , $says]) {
    foreach ([$title, $says] as $text) {
        preg_match('/[^\x20-\x7E]|[<>&"\\\\?]|--/', $text) && $wrong[] = "{$key} has something in it that would trip: {$text}";
    }
    strlen($title) > 40 && $wrong[] = "{$key} has a long name";
    (strlen($says) < 15 || strlen($says) > 130) && $wrong[] = "{$key} says " . strlen($says) . ' letters';
    $words[strtolower($says)][] = $key;
}
$ask('each has a line of its own, short, in plain letters', [...$wrong, ...array_map(fn ($k) => implode(' and ', $k) . ' say the same', array_filter($words, fn ($k) => count($k) > 1))]);
$makers = array_filter(['Nearly', 'Blimey', 'Haar', 'Whippet', 'Plinth', 'Thumbs', 'Nosy', 'Brenda', 'Bodger', 'Snord', 'Nigel', 'Serenity', 'Skedaddle', 'Grimsditch', 'Stillhere', 'Gribbly', 'Quenby'], fn ($m) => count(array_filter($items, fn ($i) => str_contains($i[1], $m))) < 2);
$ask('no maker is met only once', array_values($makers));
$real = '/\\b(apple|iphone|samsung|nike|adidas|puma|sony|nintendo|xbox|playstation|gucci|prada|rolex|omega|dyson|ninja|dewalt|makita|ikea|amazon|alexa|google|tesco|aldi|lidl|greggs|red bull|monster|lego|funko|pokemon|dji|gopro|louis|chanel|kfc|heinz)\\b/i';
$ask('nothing carries the name of a real maker', array_keys(array_filter($items, fn ($i) => preg_match($real, $i[1] . ' ' . $i[4]) === 1)));
