<?php
/**
 * LMCodes: what racing a pet pays:  php tools/dev/pet_sim.php [days]
 *
 * Keepers of four kinds look after each of the six animals for ninety days: feed it, train it eight times a day and enter
 * ten races a day. One presses anything; one always sits behind; one reads the card (the animal's own ground and distance,
 * and the order that fits how the others usually run); one works out every choice to the last percent, which nobody does.
 * Beside them, the same ninety days by the rules before the animals differed. No database. Exits 1 if reading the card does
 * not beat pressing anything, or pays more than it should.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
$root = dirname(__DIR__, 2);
foreach (['Bonus', 'mods/Perks', 'mods/Pets'] as $f) {
    require_once "{$root}/engine/{$f}.php";
}
const TRAIN = 8;
const MOST = 1500;                    // dollars a day, for somebody who reads the card
$days = max(10, (int)($argv[1] ?? 60));
mt_srand(7);

/** What the keeper does next: [race, way], or null to stop for the day. */
$choose = function (string $kind, array $p, array $card, array $runs, string $day): ?array {
    $open = array_keys(array_filter($runs, fn (int $n): bool => $n < MCC_PET_RUNS));
    if ($kind === 'anyhow' || $kind === 'sits') {
        return [$open[mt_rand(0, count($open) - 1)], $kind === 'sits' ? 'sit' : array_keys(MCC_PET_WAYS)[mt_rand(0, 2)]];
    }
    $best = null;
    foreach ($open as $k) {
        $field = pet_field($day, $k, $runs[$k]);
        $fast = count(array_filter($field, fn (array $f): bool => $f['way'] === 'fast'));
        foreach (array_keys(MCC_PET_WAYS) as $way) {
            $n = pet_pace($way, $fast) + array_sum(array_intersect_key(MCC_PET_SUITS, array_flip(pet_suits($p['type'], $card[$k], $way))));
            if ($kind === 'exact') {
                $n += pet_lean((int)$p['speed'], (int)$p['stamina'], $card[$k]['dist']) - 0.6 * array_sum(array_column($field, 'good')) / 5;
            }
            $best = $best === null || $n > $best[2] ? [$k, $way, $n] : $best;
        }
    }
    return $best;
};
$grow = function (array &$p, int $xp): void {
    $p['xp'] += $xp;
    if ($p['xp'] >= MCC_PET_XP_PER_LEVEL) {
        $p['xp'] -= MCC_PET_XP_PER_LEVEL;
        $p['level']++;
    }
};
$bad = false;
$mean = [];
printf("%-12s%14s%14s%14s%14s   (dollars a day; in brackets: what comes back for each dollar of fees)\n", '', 'anyhow', 'sits', 'reads', 'exact');
foreach (MCC_PET_TYPES as $type => $label) {
    printf('%-12s', $label);
    foreach (['anyhow', 'sits', 'reads', 'exact'] as $kind) {
        [$money, $fees, $lives] = [0, 0, 6];
        for ($life = 0; $life < $lives; $life++) {
            $p = ['name' => 'Yours', 'type' => $type, 'level' => 1, 'xp' => 0, 'speed' => 10, 'stamina' => 10, 'full' => 100];
            for ($d = 0; $d < $days; $d++) {
                $day = "sim-{$life}-{$d}";
                for ($i = 0; $i < TRAIN; $i++) {
                    // somebody who reads the card trains for the animal's own distance; the others take what comes
                    $like = ['short' => 'speed', 'long' => 'stamina'][MCC_PET_NATURE[$type]['dist']] ?? '';
                    $p[in_array($kind, ['reads', 'exact'], true) && $like !== '' && mt_rand(1, 3) < 3 ? $like : (mt_rand(0, 1) ? 'speed' : 'stamina')] += mt_rand(1, 3);
                    $grow($p, 10);
                }
                $runs = [0, 0, 0];
                $card = pet_card($day);
                for ($i = 0; $i < MCC_PET_RACES_A_DAY; $i++) {
                    [$k, $way] = $choose($kind, $p, $card, $runs, $day);
                    $all = pet_heat($p, $card[$k], pet_field($day, $k, $runs[$k]), $way);
                    $runs[$k]++;
                    $place = 1 + (int)array_search(true, array_column($all, 'you'), true);
                    $fee = MCC_PET_FEE_PER_LEVEL * min(MCC_PET_FEE_TOP, $p['level']);
                    $fees += $fee;
                    $money += $fee * ((MCC_PET_PRIZES[$place] ?? 0) - 1);
                    $grow($p, $place === 1 ? 15 : 5);
                }
            }
        }
        $a_day = $money / $lives / $days - 2 * MCC_PET_FEED_PRICE;
        $mean[$kind][] = $a_day;
        printf('%14s', number_format($a_day) . sprintf(' (%.2f)', 1 + $money / $fees));
    }
    echo "\n";
}
$mean = array_map(fn (array $n): float => array_sum($n) / count($n), $mean);
printf("%-12s%14s%14s%14s%14s\n", 'All six', ...array_map(fn (float $n): string => number_format($n), array_values($mean)));
$bad = $mean['reads'] < $mean['anyhow'] + 500 || $mean['reads'] > MOST || $mean['anyhow'] > 0;

// a pet kept up to its level, on one race run in the plainest way: by the old rules, and by these
$old = $new = 0.0;
$n = 20000;
$p = ['name' => 'Yours', 'type' => 'none', 'level' => 10, 'xp' => 0, 'speed' => 110, 'stamina' => 110, 'full' => 100];
for ($i = 0; $i < $n; $i++) {
    $me = pet_run(110, 110, MCC_PET_FED_BONUS);
    $place = 1;
    for ($k = 0; $k < 5; $k++) {
        $place += pet_run((int)round(110 * mt_rand(85, 115) / 100), (int)round(110 * mt_rand(85, 115) / 100)) > $me ? 1 : 0;
    }
    $old += MCC_PET_PRIZES[$place] ?? 0;
    $new += MCC_PET_PRIZES[1 + (int)array_search(true, array_column(pet_heat($p, pet_card("p{$i}")[1], pet_field("p{$i}", 1, 0), 'sit'), 'you'), true)] ?? 0;
}
printf("A pet as good as its level, sitting behind: %.2f back for each dollar by the old rules, %.2f now.\n", $old / $n, $new / $n);
$bad = $bad || $new < $old - 0.06 * $n;
echo $bad ? "NOT AS MEANT\n" : "Within bounds.\n";
exit($bad ? 1 : 0);
