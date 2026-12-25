<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
/**
 * LMCodes: tens of thousands of fights against somebody with standing orders (engine/mods/FightOrders.php), against the Battle
 * Tent's habits and in its return matches (engine/mods/Tent.php). No database: the rules are the game's own, fight_round().
 *
 *     php tests/v4/orders_odds.php          exits 1 if any set of orders is best against everybody, or worth more than it may be
 *     php tests/v4/orders_odds.php 4        four times the fights
 *
 * The dice are the game's own and cannot be seeded, so every limit is at least four standard errors away from what is measured.
 */
function bonus_provide(callable $f): void {}
function beside(string $name, string $columns, string $joins, callable $keep): void {}
function fight_listen(callable $f): void {}
$dir = dirname(__DIR__, 2) . '/engine/mods/';
foreach (['Fight', 'Minders', 'FightOrders', 'Tent'] as $mod) {
    require $dir . "{$mod}.php";
}
$times = max(1, (int)($argv[1] ?? 1));
$bad = 0;
$check = function (bool $ok, string $what) use (&$bad): void {
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . "\n";
    $bad += $ok ? 0 : 1;
};
function kit(float $s, float $a, float $g, int $level = 20): array
{
    $b = 60 * $level;
    return ['level' => $level, 'strength' => $b * $s, 'agility' => $b * $a, 'guard' => $b * $g, 'max' => 50 + 50 * $level, 'weapons' => ['primary' => [1, 4 * $level - 4]], 'armour_id' => 0, 'armour' => 1.5 * $level, 'damage_bonus' => 0, 'guard_bonus' => 0];
}
/** Ways to attack. The last two look at the tell. */
$ways = [
    'plain strikes' => fn (array $f): string => 'strike',
    'heavy swings' => fn (array $f): string => 'heavy',
    'covers up, then swings' => fn (array $f): string => $f['a_edge'] ? 'heavy' : 'guard',
    // covers up under a heavy one and hits back into the gap, looks for the weak spot of a guard, and spoils an aim with a strike
    'answers the tell' => fn (array $f): string => $f['tell'] === 'heavy' && $f['a_edge'] < 2 ? 'guard' : ($f['a_edge'] > 0 ? 'heavy' : ($f['tell'] === 'guard' ? 'aim' : 'strike')),
];
/** Percent of $n fights the defender is standing at the end of. $with goes into their kit. */
function stands(array $a, array $d, callable $way, array $with, int $n): float
{
    $w = 0;
    $k = ['a' => $a, 'd' => $d + $with];
    $new = ['state' => 'on', 'turn' => 0, 'a_hp' => $a['max'], 'd_hp' => $d['max'], 'a_max' => $a['max'], 'd_max' => $d['max'], 'a_edge' => 0, 'd_edge' => 0, 'tell' => '', 'pace' => fight_pace($a, $d), 'kit' => $k, 'log' => []];
    for ($i = 0; $i < $n; $i++) {
        $f = $new;
        $f['tell'] = fight_policy($f);
        while ($f['state'] === 'on' && $f['turn'] < 90) {
            $f = fight_round($f, $way($f), 'primary');
            $f['log'] = [];
        }
        $w += $f['state'] === 'lost' ? 1 : 0;
    }
    return 100 * $w / $n;
}

// ---- nobody who has left no orders is any different: the weights are the ones there were before there were orders
$old = function (array $f): array {
    $me = $f['kit']['d'];
    $you = $f['kit']['a'];
    $hit = fight_hit($me, $you);
    $hurt = $f['d_hp'] / max(1, $f['d_max']);
    return ['strike' => 45, 'heavy' => 18 + ($hit > 70 ? 14 : 0) + ($f['d_edge'] ? 14 : 0), 'aim' => (int)max(4, min(40, 14 + 30 * ($me['agility'] / max(0.01, $you['agility']) - 1))), 'guard' => $f['tell'] === 'guard' || $f['d_edge'] ? 0 : 14 + ($hurt < 0.4 ? 16 : 0)];
};
$same = $fixed = $twice = $n = 0;
foreach ([[1, 1, 1], [.5, 2, 1], [2, .3, 1], [1, 4, .2]] as $b) {
    foreach (['', 'strike', 'heavy', 'aim', 'guard'] as $tell) {
        foreach ([0, 1, 2] as $edge) {
            foreach ([1, .5, .39, .05] as $hp) {
                foreach ([1, .3] as $their) {
                    $f = ['kit' => ['a' => kit(1, 1, 1), 'd' => kit(...$b)], 'd_hp' => 1050 * $hp, 'd_max' => 1050, 'a_hp' => 1050 * $their, 'a_max' => 1050, 'd_edge' => $edge, 'tell' => $tell, 'turn' => 1];
                    $n++;
                    $same += fight_wants($f) === $old($f) && orders_lean($f, $old($f)) === $old($f) ? 1 : 0;
                    foreach (array_keys(MCC_ORDER_PLANS) as $p) {
                        $f['kit']['d']['orders'] = ['first' => $p, 'hurt' => $p, 'them' => $p];
                        $w = orders_lean($f, fight_wants($f));
                        $fixed += max($w) / array_sum($w) > .85 || count(array_filter($w)) < 2 ? 1 : 0;
                        $twice += ($tell === 'guard' || $edge) && $w['guard'] > 0 ? 1 : 0;
                    }
                }
            }
        }
    }
}
$check($same === $n, "without orders the weights are the old ones, in {$same} of {$n} states of a fight");
$check($fixed === 0 && $twice === 0, "no plan fixes a move or guards twice running ({$fixed}, {$twice})");
$at = ['d_hp' => 100, 'd_max' => 100, 'a_hp' => 100, 'a_max' => 100];
$check(orders_moment($at) === 'first' && orders_moment(['d_hp' => 39] + $at) === 'hurt' && orders_moment(['a_hp' => 39] + $at) === 'them' && orders_moment(['a_hp' => 39, 'd_hp' => 39] + $at) === 'hurt' && orders_moment(['d_hp' => 40] + $at) === 'first', 'your own trouble comes before theirs, and two fifths is not yet trouble');

// ---- what each set is worth, against each way of attacking and by three kinds of defender
$sets = ['guard' => ['guard', 'guard', 'guard'], 'hard' => ['hard', 'hard', 'hard'], 'spot' => ['spot', 'spot', 'spot'], 'guard, guard, hard' => ['guard', 'guard', 'hard'], 'spot, guard, spot' => ['spot', 'guard', 'spot'], 'mixed, guard, spot' => ['mixed', 'guard', 'spot']];
foreach ((require dirname(__DIR__, 2) . '/engine/residents/words.php')['tempers'] as $temper => $t) {      // and how the city's residents fight
    in_array($p = array_values($t[5]), $sets, true) || $sets["a resident, {$temper}"] = $p;
}
$builds = ['even' => [1, 1, 1], 'quick' => [.87, 1.3, .87], 'solid' => [.87, .87, 1.3]];
$each = 2500 * $times;
$gain = [];
foreach ($builds as $who => $b) {
    foreach ($ways as $way => $fn) {
        $none = stands(kit(1, 1, 1), kit(...$b), $fn, [], 3 * $each);
        foreach ($sets as $set => $p) {
            $gain[$set][$way][$who] = stands(kit(1, 1, 1), kit(...$b), $fn, ['orders' => ['first' => $p[0], 'hurt' => $p[1], 'them' => $p[2]]], $each) - $none;
        }
    }
}
$mean = fn (array $x): float => array_sum($x) / count($x);
$se = 100 * sqrt(.25 / $each + .25 / (3 * $each));
printf("%-24s%s     all\n", '', implode('', array_map(fn ($w) => sprintf('%24s', $w), array_keys($ways))));
$over = [];
foreach ($gain as $set => $by) {
    $row = array_map($mean, $by);
    $over[$set] = $mean($row);
    printf("%-24s%s  %+6.1f\n", $set, implode('', array_map(fn ($g) => sprintf('%+24.1f', $g), $row)), $over[$set]);
}
$cells = array_merge(...array_map(fn ($by) => array_merge(...array_map('array_values', array_values($by))), array_values($gain)));
$check(max($cells) < 9 + 4 * $se, sprintf('the most any set is worth to anybody against anything is %.1f points', max($cells)));
$check(max($over) < 3 + 2 * $se, sprintf('and over every kind of attacker together %.1f', max($over)));
// plain strikes tell the sets apart by the least, and are what most people do: those get many more fights
$many = 30000 * $times;
$fine = 100 * sqrt(.5 / $many);
$struck = [];
foreach (array_unique(['hard', 'guard', 'spot', 'guard, guard, hard', ...array_filter(array_keys($sets), fn (string $k): bool => str_starts_with($k, 'a resident'))]) as $set) {
    $struck[$set] = stands(kit(1, 1, 1), kit(1, 1, 1), $ways['plain strikes'], ['orders' => array_combine(['first', 'hurt', 'them'], $sets[$set])], $many);
}
$check($struck['hard'] - max($struck['guard'], $struck['spot'], $struck['guard, guard, hard']) > 2 * $fine, sprintf('against plain strikes swinging hard is the best of them, at %.1f%%: behind the guard %.1f%%, the weak spot %.1f%%, both kinds of guard and then hard %.1f%%', ...array_values($struck)));
foreach ($gain as $set => $by) {
    // somewhere there is a way of attacking against which another set, or none, does clearly better
    $behind = [];
    foreach ($by as $way => $g) {
        $behind[$way] = max(0, max(array_map(fn ($o) => $mean($o[$way]), $gain))) - $mean($g);
    }
    if (isset($struck[$set]) && $set !== 'hard') {
        $behind['plain strikes'] = max($struck) - $struck[$set];
    }
    $check(max($behind) > 2 * $fine, sprintf('%s is not the best against everything: %.1f points behind against %s', $set, max($behind), array_search(max($behind), $behind, true)));
}
$check($mean($gain['guard']['heavy swings']) > 1 && $mean($gain['guard']['covers up, then swings']) > 1, 'staying behind a guard is good against heavy swings and people who wait for theirs, as the page says');
$check($mean($gain['hard']['covers up, then swings']) < -3 && $mean($gain['hard']['answers the tell']) < 0, 'swinging hard is poor against anybody who covers up');
$check($mean($gain['spot']['covers up, then swings']) > 0, 'the weak spot is good against a guard');
// ---- the tent: a habit is worth little to whoever has it, and gives something to whoever knows
$knows = $ways['answers the tell'];
foreach (array_keys(MCC_TENT_HABITS) as $habit) {
    $a = $b = 0;
    foreach (['plain strikes', 'answers the tell'] as $way) {
        $x = stands(kit(1, 1, 1), kit(1, 1, 1), $ways[$way], [], 2 * $each) - stands(kit(1, 1, 1), kit(1, 1, 1), $ways[$way], ['habit' => $habit], $each * 2);
        $way === 'plain strikes' ? $a = $x : $b = $x;
    }
    $e = 100 * sqrt(.5 / (2 * $each));
    $check($a > -5 - 3 * $e && $b > -4 - 3 * $e, sprintf('%-9s is worth %+5.1f to somebody who only trades blows, %+5.1f to somebody who answers what they see', $habit, $a, $b));
}
// first fights are as easy as they were: a beginner against somebody well under them
foreach (['swinger', 'opener'] as $habit) {
    $easy = 100 - stands(kit(1.5, 1.5, 1.5, 3), kit(1, 1, 1, 2), $ways['plain strikes'], ['habit' => $habit], $each);
    $was = 100 - stands(kit(1.5, 1.5, 1.5, 3), kit(1, 1, 1, 2), $ways['plain strikes'], [], $each);
    $check($easy > $was - 4, sprintf('a beginner who should win still does, %s: %.1f%%, before %.1f%%', $habit, $easy, $was));
}
// return matches: whoever you are, they are about you and a little over
$me = kit(1, 1, 1);
foreach (['even' => kit(1, 1, 1, 5), 'quick and thin' => kit(.4, 3, .4, 40), 'an ox' => kit(4, .3, 1, 60)] as $who => $npc) {
    $them = tent_measure($me, $npc);
    $over = ($them['strength'] * $them['agility'] * $them['guard'] / ($me['strength'] * $me['agility'] * $me['guard'])) ** (1 / 3);
    $lose = stands($me, $them, $ways['plain strikes'], [], 2 * $each);
    $wins = 100 - stands($me, $them, $knows, ['habit' => 'swinger'], 2 * $each);
    $check(abs($over - MCC_TENT_OVER) < .001 && $them['max'] === $me['max'] && $them['level'] === 20 && $lose > 44 && $lose < 72 && $wins > 38, sprintf('a return match against %s: %.1f%% theirs if you only strike, %.1f%% yours if you answer what you see', $who, $lose, $wins));
}
$check($me === kit(1, 1, 1) && tent_measure(kit(0.0001, 0.0001, 0.0001, 5), kit(1, 1, 1))['strength'] > 0, 'and nothing of yours is changed by it, however little you have');
exit($bad ? 1 : 0);
