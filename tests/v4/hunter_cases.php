<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
/**
 * LMCodes: hunts by the thousand, for tests/v4/hunter.py to work out by its own reckoning. No database.
 *     php tests/v4/hunter_cases.php cases 300     that many of every kind for every number of cities, one a line, as JSON
 *     php tests/v4/hunter_cases.php career 400    one hunter's contracts, one after another, with what they have seen kept off
 *     php tests/v4/hunter_cases.php sums          what the trade is worth a day, by level
 */
$root = dirname(__DIR__, 2);
foreach (['helpers', 'Art', 'Bonus', 'Ui', 'CityMap', 'mods/Travel', 'mods/Heat', 'mods/Phone', 'mods/Streets', 'mods/Chase', 'mods/HunterText', 'mods/HunterCase', 'mods/Hunter', 'mods/HunterMeet'] as $f) {
    require_once "{$root}/engine/{$f}.php";
}
const NAMES = ['Harrow Cross', 'Saltgate', 'Vesper', 'Cinderford', 'Highmere', 'Port Meridian', 'Skerrin', 'Saint Orrin', 'Slagworth', 'Aldervane', 'Carrow', 'Halcyon Sound', 'Quillon', 'Zero Halt'];
foreach (NAMES as $i => $n) {
    once('city_name_' . ($i + 1), fn (): string => $n);
}
$rng = new Random\Randomizer(new Random\Engine\Mt19937(41));

/** A case with what a player can see on the page and the solver needs: what each city is like. */
function shown(array $h): array
{
    foreach ($h['stops'] as $i => $s) {
        if ($i > 0) {
            foreach ($h['cities'] as $c) {
                $h['stops'][$i]['like'][$c] = $c === $h['stops'][$i - 1]['city'] ? null : hunt_city($h['stops'][$i - 1]['city'], $c);
            }
        }
    }
    $h['nights'] = MCC_HUNT_VICES[$h['who']['vice']][1];
    $h['traits'] = array_map(fn (array $t): array => $t[1], MCC_HUNT_TRAITS);
    return $h;
}

$mode = $argv[1] ?? 'sums';
$many = (int)($argv[2] ?? 300);
if ($mode === 'cases') {
    foreach (['evening' => [3, 4, 6, 14], 'nights' => [5, 8, 14], 'legend' => [7, 10, 14]] as $kind => $counts) {
        foreach ($counts as $cities) {
            for ($i = 0; $i < $many; $i++) {
                $now = 1766000000 + $rng->getInt(0, 4000000);
                $list = $rng->shuffleArray(range(1, $cities));
                $t = hrtime(true);
                $h = hunt_make($kind, $list, $now, "{$kind}{$cities}{$i}");
                $ms = (hrtime(true) - $t) / 1e6;
                echo json_encode(shown($h) + ['open' => $now, 'n' => $cities, 'ms' => $ms, 'again' => $i % 25 > 0 || json_encode($h) === json_encode(hunt_make($kind, $list, $now, "{$kind}{$cities}{$i}"))], JSON_THROW_ON_ERROR), "\n";
            }
        }
    }
} elseif ($mode === 'career') {
    $used = [];
    $now = 1766000000;
    for ($i = 0; $i < $many; $i++) {
        $kind = $i % 9 === 8 ? 'legend' : ($i % 9 === 4 ? 'nights' : 'evening');
        $h = hunt_make($kind, $rng->shuffleArray(range(1, 10)), $now, "career{$i}", $used);
        $used = hunt_marks($h['used'], $used);
        $text = [];
        foreach ($h['stops'] as $s) {
            foreach ([...($s['leg'] ?? []), ...($s['den'] ?? [])] as $l) {
                $text[] = $l['text'];
            }
        }
        echo json_encode(['name' => $h['who']['first'] . ' ' . $h['who']['last'], 'crime' => $h['who']['crime'][0], 'plan' => $h['who']['plan'][0], 'answer' => array_map(fn (array $s): string => $s['city'] . ($s['day'] ?? '') . ($s['night'] ?? ''), $h['stops']), 'text' => $text], JSON_THROW_ON_ERROR), "\n";
        $now += 43200;
    }
} else {
    // how often somebody is held, for a player with the usual stats for their level, taking the best way each time, on foot
    $turns = [];
    foreach (meet_turns() as $t) {
        $turns[$t['mode']][] = $t;
    }
    $held = [];
    foreach (['foot', 'car', 'brawl'] as $mode) {
        foreach (['evening' => 0, 'nights' => 1, 'legend' => 3] as $kind => $hard) {
            $won = 0;
            for ($i = 0; $i < 4000; $i++) {
                $gap = MCC_MEET_START['near'];
                foreach ($rng->shuffleArray($turns[$mode]) as $n => $t) {
                    $best = null;
                    foreach ($t['ways'] as $w) {
                        $p = max(8, min(94, $w['odds'] - MCC_MEET_HARD - MCC_CHASE_HOT * $hard)) / 100;
                        $worth = $p * $w['gain'] - (1 - $p) * $w['loss'];
                        $best = $best === null || $worth > $best[0] ? [$worth, $p, $w] : $best;
                    }
                    $gap = max($n + 1 < MCC_MEET_STEPS[0] ? 1 : 0, min(MCC_MEET_CLOSE, $gap + ($rng->getInt(1, 10000) <= $best[1] * 10000 ? $best[2]['gain'] : -$best[2]['loss'])));
                    if ($n + 1 >= MCC_MEET_STEPS[0] && ($gap === 0 || $gap === MCC_MEET_CLOSE) || $n + 1 === MCC_MEET_STEPS[1]) {
                        break;
                    }
                }
                $won += $gap >= MCC_MEET_HELD ? 1 : 0;
            }
            $held[$mode][$kind] = round($won / 4000, 3);
        }
    }
    // the most there is: everything found, two evenings a day, and the long ones as often as they come. Then somebody ordinary: one evening in five and one
    // long one in three lost, two evenings every other day, and a wire for every third lead
    $total = [8 => 23000, 10 => 31000, 20 => 87000, 35 => 242000, 50 => 660000, 100 => 4290000];       // tools/dev/economy.php; level 8 read off between 5 and 10
    $rows = [];
    foreach ($total as $level => $all) {
        $cities = $level < 35 ? ($level < 14 ? 3 : 4) : 8;
        $rank = [8 => 0, 10 => 1, 20 => 3][$level] ?? 5;
        $long = max($cities >= 5 && $rank >= 1 ? hunt_pay('nights', $level, $rank) / MCC_HUNT_GAP['nights'] : 0, $cities >= 7 && $rank >= 3 ? hunt_pay('legend', $level, $rank) / MCC_HUNT_GAP['legend'] : 0);
        $licence = $long > 0 ? MCC_HUNT_LICENCE[0] * $level / MCC_HUNT_LICENCE[1] : 0;
        $best = MCC_HUNT_EVENINGS * hunt_pay('evening', $level, $rank) + $long - $licence;
        $usual = 1.0 * 0.8 * hunt_pay('evening', $level, $rank) + $long * 0.66 - $licence - 3 * hunt_wire_price($level, []);
        $rows[$level] = ['rank' => $rank, 'best' => (int)$best, 'usual' => (int)$usual, 'day' => $all, 'share' => round($best / $all, 4)];
    }
    echo json_encode(['held' => $held, 'rows' => $rows]), "\n";
}
