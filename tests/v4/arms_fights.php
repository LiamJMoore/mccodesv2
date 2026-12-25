<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
/**
 * Thousands of fights with pieces from the gunsmith (engine/mods/Arms.php) against the same things off the stack. No
 * database: the rules are the game's own, fight_round() and arms_kit().
 *
 *     php tests/v4/arms_fights.php          exits 1 if a piece is worth more than it may be
 *     php tests/v4/arms_fights.php 4000     more fights for each line
 *
 * The question at each level is what a player would gain by the next weapon on the shelf (tools/dev/economy.php: 15% to
 * 20% more power). The best that can be done with parts, in the place it suits best, must stay below that.
 */
function bonus_provide(callable $f): void {}
function beside(string $name, string $columns, string $joins, callable $keep): void {}
function fight_listen(callable $f): void {}
$dir = dirname(__DIR__, 2) . '/engine/';
foreach (['Bag', 'Talk', 'Fight', 'Minders', 'ArmsText', 'Arms'] as $mod) {
    require $dir . "mods/{$mod}.php";
}
require $dir . 'ItemArt.php';

$n = max(200, (int)($argv[1] ?? 1200));
$bad = 0;
$check = function (bool $ok, string $what) use (&$bad): void {
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . "\n";
    $bad += $ok ? 0 : 1;
};

/** A piece as arms_piece() makes one, without its item. */
function made(string $class, string $maker, array $parts, int $quality = 50, int $cond = 100, array $more = []): array
{
    static $id = 0;
    [, $side, , $shapes] = MCC_ARMS_CLASSES[$class];
    $p = arms_piece(['id' => ++$id, 'item' => 1, 'owner' => 1, 'spot' => 0, 'quality' => $quality, 'cond' => $cond, 'wins' => 0, 'born' => 0, 'legend' => null, 'maker' => $maker, 'name' => '', 'fitted' => implode(',', $parts), 'have' => '',
        'itmname' => 'x', 'weapon' => $side === 'weapon' ? 10 : 0, 'armor' => $side === 'armour' ? 10 : 0, 'itmbuyprice' => 100, 'itmsellprice' => 50] + $more);
    $add = [MCC_ARMS_CLASSES[$class][2], MCC_ARMS_MAKERS[$maker][1]];
    foreach ($p['parts'] as $k) {
        $add[] = MCC_ARMS_PARTS[$k][2];
    }
    $t = array_fill_keys(array_keys(MCC_ARMS_TRAITS), 0);
    foreach ($add as $a) {
        foreach ($a as $k => $v) {
            $t[$k] += $v;
        }
    }
    return ['class' => $class, 'shape' => explode(' ', $shapes)[0], 'dry' => array_filter($parts, fn ($k) => MCC_ARMS_PARTS[$k][6] ?? false) !== [], 'traits' => array_map(fn ($v) => max(-5, min(5, $v)), $t)] + $p;
}

function sets(string $side): array
{
    $by = [];
    foreach (MCC_ARMS_PARTS as $k => $p) {
        $by[$p[1]][] = $k;
    }
    $out = [[]];
    foreach (array_keys(MCC_ARMS_PLACES[$side]) as $place) {
        $next = [];
        foreach ($out as $s) {
            foreach (array_merge([null], $by[$place]) as $k) {
                $next[] = $k === null ? $s : [...$s, $k];
            }
        }
        $out = $next;
    }
    return $out;
}

function kit(int $level, float $weapon, float $armour, array $pieces = [], array $at = MCC_ARMS_PLACES_ORDINARY): array
{
    $stat = 10.0 * $level;
    return arms_kit(['level' => $level, 'strength' => $stat, 'agility' => $stat, 'guard' => $stat, 'max' => 50 + 50 * $level, 'weapons' => ['primary' => [1, $weapon]], 'armour_id' => 1, 'armour' => $armour, 'damage_bonus' => 0, 'guard_bonus' => 0], $pieces, $at);
}

/** What somebody who reads the tell would do. */
function answer(array $f): string
{
    return match (true) {
        $f['tell'] === 'heavy' && $f['a_edge'] < 2 => 'guard',
        $f['a_edge'] > 0 => 'heavy',
        $f['tell'] === 'guard' => 'aim',
        default => ['strike', 'strike', 'heavy', 'aim'][random_int(0, 3)],
    };
}

/** Percent won by the first, who attacks half of the time. */
function duel(array $a, array $d, int $n): float
{
    $won = 0;
    for ($i = 0; $i < $n; $i++) {
        [$x, $y] = $i % 2 ? [$d, $a] : [$a, $d];
        $f = ['turn' => 0, 'state' => 'on', 'log' => [], 'kit' => ['a' => $x, 'd' => $y], 'a_hp' => $x['max'], 'a_max' => $x['max'], 'd_hp' => $y['max'], 'd_max' => $y['max'], 'a_edge' => $x['open'], 'd_edge' => $y['open'], 'tell' => '', 'pace' => fight_pace($x, $y)];
        $f['tell'] = fight_policy($f);
        while ($f['state'] === 'on' && $f['turn'] < 200) {
            $f = fight_round($f, answer($f), 'primary');
            $f['log'] = [];
        }
        $won += ($f['state'] === 'won') === ($i % 2 === 0) ? 1 : 0;
    }
    return 100 * $won / $n;
}

$dry = MCC_ARMS_PLACES_ORDINARY;
$places = ['dry street' => $dry, 'night' => ['night' => true] + $dry, 'rain' => ['rain' => true] + $dry, 'indoors' => ['in' => true] + $dry, 'wet night' => ['night' => true, 'rain' => true, 'in' => false]];

echo "Every set of parts, by the yardstick (100 is the plain thing)\n";
$top = [];
foreach (['weapon', 'armour'] as $side) {
    foreach ($places as $where => $at) {
        $top[$side][$where] = [0, null, 999, null];
        foreach (MCC_ARMS_CLASSES as $class => [, $of]) {
            foreach ($of === $side ? array_keys(MCC_ARMS_MAKERS) : [] as $maker) {
                foreach (sets($side) as $parts) {
                    $p = made($class, $maker, $parts, 100);
                    $v = 100 * arms_index($side, arms_effect($p, $at));
                    if ($v > $top[$side][$where][0]) {
                        [$top[$side][$where][0], $top[$side][$where][1]] = [$v, $p];
                    }
                    if ($v < $top[$side][$where][2]) {
                        [$top[$side][$where][2], $top[$side][$where][3]] = [$v, $p];
                    }
                }
            }
        }
        [$hi, $p, $lo, $q] = $top[$side][$where];
        printf("  %-7s %-10s best %5.1f  %-34s worst %5.1f  %s\n", $side, $where, $hi, "{$p['class']} {$p['maker']} " . implode(' ', $p['parts']), $lo, "{$q['class']} {$q['maker']} " . implode(' ', $q['parts']));
    }
}
$most = max(array_map(fn (array $t): float => max(array_column($t, 0)), $top));
$check($top['weapon']['dry street'][0] <= 103.5 && $top['armour']['dry street'][0] <= 103.5, 'on a dry street no set of parts is worth more than its quality');
$check($most < 115, sprintf('and nowhere more than %.1f%%', $most));

echo "Won against an equal with the same things off the stack, {$n} fights each\n";
$curve = [1 => [4, 0], 5 => [13, 4], 10 => [30, 12], 20 => [76, 30], 35 => [135, 56], 50 => [186, 79], 75 => [275, 124], 100 => [431, 170]];
printf("  %-6s %7s %7s %7s %7s %7s %7s %7s %7s\n", 'level', 'plain', 'shelf', 'rough', 'fine', 'worn', 'weapon', 'armour', 'both');
$sum = array_fill(0, 8, 0.0);
foreach ($curve as $level => [$w, $a]) {
    $plain = kit($level, $w, $a);
    $bestw = $besta = [0, null, null];
    foreach ($places as $where => $at) {
        if ($top['weapon'][$where][0] > $bestw[0]) {
            $bestw = [$top['weapon'][$where][0], $top['weapon'][$where][1], $at];
        }
        if ($top['armour'][$where][0] > $besta[0]) {
            $besta = [$top['armour'][$where][0], $top['armour'][$where][1], $at];
        }
    }
    $row = [
        duel($plain, $plain, $n),
        duel(kit($level, $w * 1.18, $a), $plain, 10 * $n),
        duel(kit($level, $w, $a, ['primary' => made('hand', 'pell', [], 5), 'armour' => made('coat', 'pell', [], 5)]), $plain, $n),
        duel(kit($level, $w, $a, ['primary' => made('hand', 'oster', ['heron', 'bone'], 90), 'armour' => made('vest', 'hask', ['high'], 90)]), $plain, $n),
        duel(kit($level, $w, $a, ['primary' => made('hand', 'pell', [], 50, 0), 'armour' => made('coat', 'pell', [], 50, 0)]), $plain, $n),
        duel(kit($level, $w, $a, ['primary' => $bestw[1]], $bestw[2]), $plain, $n),
        duel(kit($level, $w, $a, ['armour' => $besta[1]], $besta[2]), $plain, $n),
        duel(kit($level, $w, $a, ['primary' => $top['weapon']['indoors'][1], 'armour' => $top['armour']['indoors'][1]], $places['indoors']), $plain, 10 * $n),        // held against the next weapon below, within two in a hundred: both are measured closely
    ];
    foreach ($row as $i => $v) {
        $sum[$i] += $v / count($curve);
    }
    printf("  %-6d" . str_repeat(' %7.1f', 8) . "\n", $level, ...$row);
}
printf("  %-6s" . str_repeat(' %7.1f', 8) . "\n", 'all', ...$sum);
$check(abs($sum[0] - 50) < 3, 'equals are equal');
$check($sum[3] < $sum[1], 'a fine outfit is worth less than the next weapon on the shelf');
$check($sum[5] < $sum[1] + 2 && $sum[6] < $sum[1] + 2, 'the best weapon or the best armour, in its best place, is worth no more than that weapon');
$check($sum[7] < $sum[1] + 2, 'nor are both together, in the one place that suits both');
$check($sum[4] < $sum[0] - 4, 'letting them wear out costs you');

echo "The people and the legends, at level 20, against somebody plain\n";
$who = [];
foreach (MCC_ARMS_PEOPLE as $key => $d) {
    $base = kit(20, 76, 30);
    $rules = arms_rules(null, null, $key);
    $k = ['taken' => ['guard' => $rules['guard'], 'heavy' => $rules['heavy']], 'edge' => $rules['edge'], 'thick' => $rules['thick'], 'brace' => $rules['brace'], 'steady' => $rules['steady'] > 0, 'open' => $rules['wet'] > 0 ? 1 : 0] + $base;
    $who[$key] = duel($k, kit(20, 76, 30), 2 * $n);
}
foreach (MCC_ARMS_LEGENDS as $key => $d) {
    $p = made($d['class'], 'none', [], 100, 100, ['legend' => $key]);
    $p = ['traits' => $d['traits'] + array_fill_keys(array_keys(MCC_ARMS_TRAITS), 0)] + $p;
    $who[$key] = duel(kit(20, 76, 30, [$d['side'] === 'weapon' ? 'primary' : 'armour' => $p]), kit(20, 76, 30), 2 * $n);
}
echo '  ' . implode(', ', array_map(fn ($k, $v) => $k . ' ' . round($v, 1), array_keys($who), $who)) . "\n";
$check(max($who) < 64, sprintf('none of them wins more than %.1f in a hundred against an equal', max($who)));

echo "A claim on a legend\n";
require $dir . 'mods/Legends.php';
$took = 0;
for ($i = 0; $i < 20000; $i++) {
    $took += array_sum(legend_compare(legend_hand_drawn(), legend_hand_drawn())) > 0 ? 1 : 0;
}
printf("  drawn hands: the challenger takes it %.1f times in a hundred\n", $took / 200);
$check($took > 7000 && $took < 9200, 'the holder has the better of it, not by much');
exit($bad > 0 ? 1 : 0);
