<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
/**
 * What the Underground pays, played sensibly: the same code the game runs, thousands of trips, no database.
 *     php tests/v4/under_odds.php [trips]        run by tests/v4/under.py, which checks the figures it prints
 * The player here does what the field guide allows: weighs the signs shown, carries the tool for the day's trouble and
 * one other, turns back while there is oil for the walk, and values a relic at what the desk pays for a spare.
 */
$root = dirname(__DIR__, 2);
require $root . '/engine/mods/Relics.php';
require $root . '/engine/mods/Under.php';
$db = new class {
    public function all(string $sql, array $p = []): array
    {
        return [['cityid' => 1], ['cityid' => 2], ['cityid' => 3]];
    }
};
$trips = (int)($argv[1] ?? 1500);

function odds_find(int $d, string $danger, bool $trouble, bool $long, int $L): float
{
    $scrap = $L * (MCC_UNDER_SCRAP[0] + MCC_UNDER_SCRAP[1] * $d * $d) * ($danger === '' ? 1 : ($trouble ? 2 : 1.5)) * ($long ? 1.5 : 1);
    return 0.5 * $scrap + ($danger === '' ? 0.08 + $d / 100 : 0.27 + $d / 100) * 2000;
}

function odds_trip(int $L, bool $can): array
{
    $trouble = array_keys(MCC_UNDER_DANGERS)[random_int(0, 3)];
    $tool_for = array_combine(array_column(MCC_UNDER_TOOLS, 1), array_keys(MCC_UNDER_TOOLS));
    $kit = [$trouble => 1];
    foreach (array_keys(MCC_UNDER_DANGERS) as $d) {
        if (count($kit) < MCC_UNDER_POCKETS) {
            $kit[$d] = 1;
        }
    }
    $cost = under_kit_price(array_map(fn ($d) => $tool_for[$d], array_keys($kit)), $can, $L);
    $oil = MCC_UNDER_OIL + ($can ? MCC_UNDER_CAN : 0);
    [$depth, $knocks, $money, $relics, $energy] = [0, 0, 0, [], 0];
    while (true) {
        $ways = under_ways($depth, 1, $L, $trouble);
        $best = null;
        $most = 0.0;
        $d = $depth + 1;
        $bag = $money + 2000 * count($relics);
        foreach ($ways as $w) {
            $burn = $w['long'] ? 2 : 1;
            if ($oil - $burn < under_way_out($d)) {
                continue;
            }
            $p = under_odds($d, $trouble);
            foreach (array_keys(MCC_UNDER_SIGNS) as $s) {
                if ($s !== $w['miss']) {
                    foreach ($p as $k => $v) {
                        $p[$k] = $v * MCC_UNDER_SIGNS[$s][$w['signs'][$s][0]][$k];
                    }
                }
            }
            $sum = array_sum($p);
            $ev = 0.0;
            foreach ($p as $k => $v) {
                $safe = $k === '' || isset($kit[$k]);
                $ev += $v / $sum * ($safe ? odds_find($d, $k, $k === $trouble, $w['long'], $L) : ($knocks + under_hurt($d) >= MCC_UNDER_KNOCKS ? -$bag - 40 * $L : -80 * $L * under_hurt($d)));
            }
            if ($ev > $most) {
                [$best, $most] = [$w, $ev];
            }
        }
        if ($best === null) {
            break;
        }
        $oil -= $best['long'] ? 2 : 1;
        $energy += under_energy($d);
        $depth++;
        if ($best['danger'] !== '') {
            if (!isset($kit[$best['danger']])) {
                $knocks += under_hurt($depth);
                if ($knocks >= MCC_UNDER_KNOCKS) {
                    return [-$cost, [], $depth, true, $energy];
                }
                continue;
            }
            unset($kit[$best['danger']]);
        }
        if ($best['find'] === 'scrap') {
            $money += $best['what'];
        } elseif ($best['find'] === 'relic') {
            $relics[] = $best['what'];
        } elseif ($best['find'] === 'oil') {
            $oil = min(MCC_UNDER_OIL_MAX, $oil + 2);
        }
    }
    return [$money - $cost, $relics, $depth, false, $energy];
}

foreach ([1, 5, 20, 50] as $L) {
    foreach ([false, true] as $can) {
        $sum = ['cash' => 0, 'relics' => 0, 'value' => 0, 'rare' => 0, 'depth' => 0, 'lost' => 0, 'energy' => 0];
        for ($i = 0; $i < $trips; $i++) {
            [$cash, $relics, $depth, $dead, $energy] = odds_trip($L, $can);
            $sum['cash'] += $cash;
            $sum['relics'] += count($relics);
            foreach ($relics as $k) {
                $sum['value'] += MCC_MUSEUM_PRICES[MCC_RELICS[$k][1]];
                $sum['rare'] += MCC_RELICS[$k][1] === 3 ? 1 : 0;
            }
            $sum['depth'] += $depth;
            $sum['lost'] += $dead ? 1 : 0;
            $sum['energy'] += $energy;
        }
        // cash, relics, spares and rare are for a day of three trips; the rest for one trip
        printf("level %d can %d cash %d relics %.2f spares %d rare %.3f depth %.1f lost %.2f energy %.1f\n", $L, $can ? 1 : 0, $sum['cash'] / $trips * MCC_UNDER_TRIPS, $sum['relics'] / $trips * MCC_UNDER_TRIPS,
            $sum['value'] / $trips * MCC_UNDER_TRIPS, $sum['rare'] / $trips * MCC_UNDER_TRIPS, $sum['depth'] / $trips, $sum['lost'] / $trips, $sum['energy'] / $trips);
    }
}
