<?php
/**
 * What trading is worth, played out from the game's own sums: no database. A best player starts a day at the first of
 * fourteen cities, of which their level opens some, with a whole customs allowance and money enough, reads every price, and always takes the leg that
 * makes the most for its time (looking one leg further). Everything they sell presses its price down, everything they buy leaves
 * its shelf, lots come in on the published times. Run by tests/v4/island.py.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
$root = dirname(__DIR__, 2);
foreach (['Art', 'Bonus', 'mods/Travel', 'mods/Trade', 'mods/Economy', 'mods/EconomyPeople', 'mods/Island'] as $f) {
    require_once "{$root}/engine/{$f}.php";
}

function crimes_an_hour(int $level): float
{
    return (2.4 * $level + 9.6) * (80 + 4 * $level);
}

/** One day's allowance, flown as well as it can be. [profit after fares, seconds, legs]. */
function play(int $level, string $way, int $t0, array $cities, bool $hot = false, ?array $open = null): array
{
    $vehicle = isset(MCC_VEHICLES[$way]) ? $way : null;
    $me = ['level' => $level, 'money' => PHP_INT_MAX >> 1, 'vehicle' => $vehicle, 'by_hand' => trade_capacity($level), 'isle' => null, 'fitted' => $vehicle !== null, 'crates' => 0, 'there' => false];
    $for = $vehicle !== null ? 'own' : $way;
    $homes = trade_deal($cities);
    $cities = $open ?? $cities;                                               // what they make does not depend on who may go there
    $left = trade_allowance($me);
    $room = trade_room($me, $for);
    $stock = $glut = $had = [];
    [$at, $now, $made, $legs] = [$cities[0], $t0, 0, 0];
    $leg = function (int $from, int $to, int $now, int $room) use (&$stock, &$glut, &$had, $me, $for, $homes, $level, $hot): array {
        $miles = travel_miles(travel_place($from), travel_place($to));
        $q = travel_quote(['crates' => min($room, $me['by_hand'] + 1)] + $me, $for, $miles);
        if ($q['why'] !== null) {
            return [-INF, 0, []];
        }
        $lots = [];
        foreach (array_keys($homes, $from, true) as $good) {
            if (MCC_TRADE_GOODS[$good][4] === 'lot') {
                $c = $from;
                $l = trade_lot($c, $good, intdiv($now, MCC_LOT_EVERY));
                $lots[$c] = ['left' => $l['at'] <= $now && $now < $l['ends'] ? $l['size'] : 0, 'had' => $had[$c][$l['slot']] ?? 0];
            }
        }
        $shelves = [];
        foreach (array_keys($homes, $from, true) as $good) {
            $shelves[$good] = trade_shelf($good, $stock[$good] ?? null, $now)[0];
        }
        $g = [$to => array_map(fn ($x) => trade_glut_now($x[0], $x[1], $now + $q['seconds']), $glut[$to] ?? [])];
        $p = trade_pack(['homes' => $homes, 'stock' => $shelves, 'glut' => $g, 'lots' => $lots], $level, $from, $to, $room, $me['money'], $now, $now + $q['seconds']);
        if ($hot) {                                                           // a dozen crates of contraband in place of the poorest, if it pays with the risk counted
            $n = min(12, $room);
            $good = array_search($from, array_filter($homes, fn ($x) => MCC_TRADE_GOODS[$x][4] === 'hot', ARRAY_FILTER_USE_KEY), true);
            if ($good !== false && MCC_TRADE_GOODS[$good][3] <= $level && $shelves[$good] >= $n) {
                $buy = trade_buy_price($good, $now);
                $sell = trade_sell_price($good, $from, $to, $now + $q['seconds'], $g[$to][$good] ?? 0.0);
                $risk = customs_chance($n, $q['way'], $me['fitted']) / 100;
                $worth = (1 - $risk) * $n * ($sell - $buy) - $risk * $n * $buy * (1 + MCC_CUSTOMS_FINE / 100);
                $rest = trade_pack(['homes' => $homes, 'stock' => $shelves, 'glut' => $g, 'lots' => $lots], $level, $from, $to, $room - $n, $me['money'], $now, $now + $q['seconds']);
                if ($rest['profit'] + $worth > $p['profit']) {
                    $p = ['profit' => $rest['profit'] + $worth, 'load' => $rest['load'] + [$good => [$n, $buy, $sell]], 'crates' => $rest['crates'] + $n] + $p;
                }
            }
        }
        return [$p['profit'] - $q['cost'], $q['seconds'], $p['load']];
    };
    while ($left > 0) {
        $best = null;
        foreach ($cities as $to) {
            if ($to === $at) {
                continue;
            }
            [$won, $took, $load] = $leg($at, $to, $now, min($room, $left));
            if ($won === -INF) {
                continue;
            }
            $next = 0.0;
            foreach ($cities as $on) {
                if ($on !== $to && $left > $room) {
                    [$w, $s] = $leg($to, $on, $now + $took, min($room, $left));
                    $next = $w === -INF ? $next : max($next, $w / $s);
                }
            }
            $score = $won / $took + $next;
            if ($best === null || $score > $best[0]) {
                $best = [$score, $to, $won, $took, $load];
            }
        }
        if ($best === null || $best[2] <= 0 && $legs > 40) {
            break;
        }
        [, $to, $won, $took, $load] = $best;
        if ($won <= 0) {                                                      // nothing worth a ticket: a good player stops
            break;
        }
        foreach ($load as $good => [$n]) {
            if (MCC_TRADE_GOODS[$good][4] === 'lot') {
                $slot = intdiv($now, MCC_LOT_EVERY);
                $had[$at][$slot] = ($had[$at][$slot] ?? 0) + $n;
            } else {
                [$is, $when] = trade_shelf($good, $stock[$good] ?? null, $now);
                $stock[$good] = ['stock' => $is - $n, 'at' => $when];
            }
            $g = $glut[$to][$good] ?? [0.0, $now];
            $glut[$to][$good] = [trade_glut_now($g[0], $g[1], $now + $took) + $n, $now + $took];
            $left -= $n;
        }
        $made += $won;
        $now += $took;
        $at = $to;
        $legs++;
    }
    return [(int)$made, max(1, $now - $t0), $legs];
}

$out = [];
// the ready-made world's cities, by the level each opens at; a new player's second city opens at 3
$opens = [1, 3, 8, 14, 22, 35, 28, 42, 50, 58, 67, 76, 86, 97];
$cities = range(1, 14);
$ways = ['rail', 'seat', 'charter', ...array_keys(MCC_VEHICLES)];
foreach ([1, 10, 25, 50, 100] as $level) {
    foreach ($ways as $way) {
        foreach ([false, true] as $hot) {
            [$made, $took, $legs] = [0, 0, 0];
            $days = 4;
            for ($d = 0; $d < $days; $d++) {
                [$m, $s, $l] = play($level, $way, 1800000000 + $d * 93700, $cities, $hot, array_values(array_filter($cities, fn ($c) => $opens[$c - 1] <= max(3, $level))));
                $made += $m;
                $took += $s;
                $legs += $l;
            }
            $out[$level][$way][$hot ? 'hot' : 'clean'] = ['day' => intdiv($made, $days), 'minutes' => round($took / $days / 60, 1), 'legs' => round($legs / $days, 1)];
        }
    }
    $out[$level]['crimes'] = (int)crimes_an_hour($level);
}
// standing still, at every hour of a month: what one crate loses
$worst = PHP_INT_MAX;
foreach (trade_deal($cities) as $good => $home) {
    $sell = trade_sell_price($good, $home, $home, 0);
    for ($t = 1800000000; $t < 1800000000 + 30 * 86400; $t += 7200) {
        $worst = min($worst, trade_buy_price($good, $t) - $sell);
    }
}
$out['standing_still'] = $worst;
if (in_array('--table', $argv, true)) {
    foreach ([1, 10, 25, 50, 100] as $level) {
        $c = $out[$level]['crimes'];
        printf("\nLevel %d: an hour of crimes \$%s\n", $level, number_format($c));
        foreach ($ways as $way) {
            $r = $out[$level][$way];
            printf("  %-8s day \$%-9s %5.1f min %4.1f legs  = %.2f h of crimes | with contraband \$%-9s = %.2f h\n", $way, number_format($r['clean']['day']), $r['clean']['minutes'], $r['clean']['legs'], $r['clean']['day'] / $c, number_format($r['hot']['day']), $r['hot']['day'] / $c);
        }
    }
    exit;
}
echo json_encode($out);
