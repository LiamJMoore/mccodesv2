<?php
/**
 * LMCodes: what halls of machines bring in a day (engine/mods/Lab.php):  php tools/dev/lab_sim.php [years]
 *
 * Plays the game's own days (lab_close()) for owners at levels 12, 20, 30 and 50, in the largest place their level may have: one who
 * looks in and does nothing, one who takes customers, and one who trains and hires out models with some care as well. What is printed is
 * dollars a day after power, rent, people, wear, new racks and what they lose in value. Beside it, what the same money would bring in a
 * company of the city and in the investment bank. No database. At level 5 there is nothing: it opens at 12.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
$root = dirname(__DIR__, 2);
foreach (['helpers', 'Art', 'Bonus', 'Progress', 'mods/Payday', 'mods/Invest', 'mods/FirmMarket', 'mods/FirmDay', 'mods/FirmKinds', 'mods/Happenings', 'mods/Travel', 'mods/Weather', 'mods/Lab'] as $f) {
    require_once "{$root}/engine/{$f}.php";
}
$set = ['engine_weather' => ''];
$years = max(1, (int)($argv[1] ?? 2));
$seed = 20;
mt_srand($seed);
$r = fn (int $a, int $b): int => mt_rand($a, $b);
$from = MCC_LAB_FROM + 3 * MCC_LAB_AGE + 3;

/** Bring the racks up to $want of the newest two kinds, sell the oldest; returns what it cost. */
function sim_racks(array &$L, int $want, int $day): float
{
    $cost = 0.0;
    $g = lab_gen($day);
    foreach ($L['racks'] as $k => $lot) {
        if ($k < $g - 2) {
            $cost -= $lot[0] * lab_rack_resale($k, $lot[1], $day);
            unset($L['racks'][$k]);
        }
    }
    $n = $want - lab_racks($L);
    if ($n > 0) {
        $had = $L['racks'][$g] ?? [0, 0, 1];
        $L['racks'][$g] = [$had[0] + $n, (int)($had[0] * $had[1] / ($had[0] + $n)), 1];
        $cost += $n * lab_rack_price($g, $day);
    }
    return $cost;
}
function sim_value(array $L, int $day): float
{
    $v = 0.0;
    foreach ($L['racks'] as $k => $lot) {
        $v += $lot[0] * lab_rack_resale($k, $lot[1], $day);
    }
    return $v;
}
printf("%-8s%-34s%12s%12s%12s%12s%10s\n", 'Level', 'Owner', 'a day', 'put in', 'a day of it', 'share', 'mistakes');
foreach ([12 => 0, 20 => 1, 30 => 2, 50 => 3] as $level => $place) {
    foreach (['idle' => 'looks in, does nothing', 'lets' => 'takes customers', 'models' => 'customers and models'] as $how => $says) {
        $P = MCC_LAB_PLACES[$place];
        $L = ['userid' => 7, 'city' => 1, 'place' => $place, 'cool' => $how === 'idle' ? 0 : 1, 'till' => 1 << 40, 'day' => $from, 'seen' => $from, 'night' => (int)($how !== 'idle'), 'lead' => (int)($how === 'models'), 'sales' => (int)($how !== 'idle'), 'racks' => [], 'diary' => [], 'ver' => 1];
        $spent = $P['price'] + MCC_LAB_COOL[$L['cool']]['price'] * $P['racks'];
        $gross = $spent * -1.0;
        $lets = $models = [];
        $id = $slips = $works = 0;
        $start = $L['till'];
        $first = null;
        for ($d = $from; $d < $from + 365 * $years; $d++) {
            $c = sim_racks($L, $P['racks'], $d);
            $first ??= $c + $spent;
            $gross -= $c;
            $worn = max(array_column($L['racks'], 1) ?: [0]);
            if ($worn > 2500) {
                $gross -= lab_service($L, $d);
                foreach ($L['racks'] as &$x) {
                    $x[1] = 0;
                }
                unset($x);
            }
            if ($how === 'models') {
                $trade = array_keys(MCC_LAB_TRADES)[$r(0, 3)];
                $src = ['words' => 'press', 'sums' => 'books', 'faces' => 'plates', 'odds' => 'wheel'][$trade];
                $free = lab_cap($L, $d) - lab_booked($lets, $models);
                $th = (int)floor(lab_cap($L, $d) * 0.5);
                if (count($models) < $P['shelf'] && $free >= $th) {
                    $gross -= lab_data_cost($src, $th, 5);
                    $models[] = ['id' => ++$id, 'name' => 'M', 'trade' => $trade, 'source' => $src, 'manner' => ['plain', 'sure', 'humble'][$r(0, 2)], 'state' => 'training', 'thrums' => $th, 'days_left' => 5, 'done' => 0, 'skill' => lab_skill($src, $trade, 5, true), 'seed' => $id, 'habits' => '', 'ask' => '',
                        'made' => 0, 'client' => '', 'fee' => 0, 'strikes' => 0, 'slips' => 0, 'earned' => 0, 'claim' => 0, 'up' => 0, 'up_until' => 0];
                }
                $busy = array_filter(array_column($models, 'client'));
                foreach ($models as $i => &$m) {
                    if ($m['state'] === 'training' && $m['ask'] !== '' && !str_ends_with($m['ask'], '!')) {
                        $m['ask'] .= '!';
                        $m['days_left']++;
                    }
                    if ($m['state'] !== 'shelf') {
                        continue;
                    }
                    $m['client'] = '';
                    unset($m['left']);
                    $best = null;
                    foreach (lab_words('clients') as $k => $cl) {
                        $fee = lab_fee($m, $k, $d, ['days' => 21]);
                        if ($fee !== null && !in_array($k, $busy, true) && ($best === null || $fee > $best[1])) {
                            $best = [$k, $fee, $cl['days']];
                        }
                    }
                    if ($best !== null) {
                        [$m['client'], $m['fee'], $m['days_left'], $m['state'], $m['strikes']] = [$best[0], $best[1], $best[2], 'hired', 0];
                        $busy[] = $best[0];
                    } elseif (lab_fresh($m, $d) < MCC_LAB_FRESH[2]) {
                        $slips += $m['slips'];
                        $works++;
                        unset($models[$i]);
                    }
                }
                unset($m);
            }
            if ($how !== 'idle') {
                $free = lab_cap($L, $d) - lab_booked($lets, $models) - ($how === 'models' && count($models) < $P['shelf'] ? lab_cap($L, $d) * 0.2 : 0);
                $os = lab_offers($L, $d);
                usort($os, fn (array $a, array $b): int => $b['rate'] <=> $a['rate']);
                foreach ($os as $o) {
                    if ($o['way'] !== 'shady' && $o['thrums'] <= $free) {
                        $free -= $o['thrums'];
                        $lets[] = ['who' => $o['who'], 'thrums' => $o['thrums'], 'rate' => $o['rate'], 'days_left' => $o['days'], 'held' => 0];
                    }
                }
            }
            $b = lab_close($L, $models, $lets, $d, lab_temp(1, $d), lab_price($d), $r);
            foreach ($models as &$m) {
                unset($m['left']);
            }
            unset($m);
            $lets = array_values(array_filter($lets, fn (array $l): bool => empty($l['over'])));
        }
        $net = ($gross + ($L['till'] - $start) + sim_value($L, $d)) / (365 * $years);
        printf("%-8d%-34s%12s%12s%11.2f%%%11.1f%%%10s\n", $level, $says, number_format($net), number_format($first), 100 * $net / $first, 100 * $net / ordinary_day($level), $works ? round($slips / $works, 1) : '');
    }
}
echo "\nThe investment bank pays at most ", 100 * max(array_map(fn (int $d, int $r): float => $r / 1000 / $d, array_keys(MCC_INVEST_TERMS), MCC_INVEST_TERMS)), "% a day. A garage, run normally by its owner, brings $7,700 a day (tools/dev/firms.php) for ", number_format(MCC_FIRMS['garage']['price'] ?? 0), ".\n";
