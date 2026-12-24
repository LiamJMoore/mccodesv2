<?php
declare(strict_types=1);

/**
 * LMCodes: a shift at the desk of the control room (control.php). Fifty hertz, and everything that would like it to be something else.
 *
 * WHAT IS PLAYED. An hour of the city's clock in steps of five minutes. The page has what demand is expected to do and what every kind of plant can
 * give; the player says what each should be doing at the end of the next five minutes, and the clock runs. If something happens the clock
 * stops a few seconds after it, and what is quick enough can be sent for before the rest of the five minutes is played.
 *
 * WHAT IS TRUE IN IT. The frequency is worked out twice a second from the swing equation: the difference between what is made and what is used, over
 * the energy in everything that is turning. Machines lean on it by themselves (response): the battery in half a second, water in four seconds,
 * gas in eight, each only as far as it has room. Demand falls a little when the frequency does. At 48.8 the relays start to put
 * districts off, a slice at a time, and below 47.5 the sets save themselves and it is dark. What a steady error says is how far out the player's sum was:
 * about a tenth of a hertz for every hundred megawatts, while there is response left.
 *
 * WHO DECIDES. Everything that is going to happen is settled when the shift begins and kept in the player's row. The page is given the forecast
 * and never the truth, and the browser sends which buttons were chosen and nothing else.
 *
 * Megawatts, seconds, and dollars for a megawatt-hour that are nobody's: they only make the score. A shift is measured against the machine in the
 * corner (desk_machine()), which plays the same hour from the same forecast.
 */
const MCC_DESK_STEP = 300;
const MCC_DESK_DT = 0.5;
const MCC_DESK_BASE = 620;                 // Marrow Fen: always there, never less, never more
const MCC_DESK_SET = [130, 330];           // the least and the most of one gas set
const MCC_DESK_RAMP = 10;                  // MW a minute for each set
const MCC_DESK_WATER = [-150, 300, 170];   // pumping, all four gates, and the MWh behind them to begin with
const MCC_DESK_LAKE = 240;                 // the most the lake holds
const MCC_DESK_CELLS = [100, 40];          // the battery: MW and MWh
const MCC_DESK_CABLE = 300;
const MCC_DESK_OLD = 140;                  // Old Florence
const MCC_DESK_DOWN = [90, 3, 2];          // turn-down: MW, for how many steps, how often in a shift
const MCC_DESK_COST = ['gas' => 62, 'water' => 90, 'pump' => 45, 'cells' => 120, 'cable' => 96, 'sold' => 35, 'old' => 330, 'wake' => 1500, 'down' => 260, 'trim' => 70];
const MCC_DESK_ENERGY = 15500;             // MWs turning beyond this desk; each gas set adds 1800, water 1200, Old Florence 400
const MCC_DESK_SLICE = 0.06;               // of demand, put off by each stage of the relays
const MCC_DESK_HOMES = 480;                // homes to a megawatt

/** The hours there are to sit through. dem and wind are at the start and then at the end of each step; what lies between is on a straight line. */
function desk_hours(): array
{
    static $all = null;
    return $all ??= require dirname(__DIR__) . '/control/hours.php';
}

/** Values for $n steps out of a list of any length: [first, ..., last]. */
function desk_line(array $points, int $n): array
{
    $out = [];
    $last = count($points) - 1;
    for ($i = 0; $i <= $n; $i++) {
        $x = $i * $last / $n;
        $a = (int)floor($x);
        $b = min($last, $a + 1);
        $out[] = $points[$a] + ($points[$b] - $points[$a]) * ($x - $a);
    }
    return $out;
}

/** An hour made ready. $steps: how many fives. $rnd(from, to) is a roll. */
function desk_new(string $hour, int $steps, callable $rnd): array
{
    $h = desk_hours()[$hour];
    $steps = $h['big'] ?? false ? 14 : $steps;
    $shift = $rnd(-30, 30);
    $dem = array_map(fn (float $v): int => (int)round($v + $shift + $rnd(-9, 9)), desk_line($h['dem'], $steps));
    $wind = array_map(fn (float $v): int => max(0, (int)round($v + $rnd(-8, 8))), desk_line($h['wind'], $steps));
    $miss = $rnd(0, 1) ? 1 : -1;                                       // which way the forecast is wrong tonight
    $off = [];
    for ($i = 0; $i <= $steps; $i++) {                                 // [demand, wind]: how wrong it is about each step, seen from an hour away
        $off[] = [$miss * $rnd(5, 45), (int)round($h['blind'] * $rnd(60, 130) / 100 * $i / $steps)];
    }
    $events = [];
    foreach ($h['events'] as $e) {
        $at = max(1, min($steps - 2, (int)round($e['at'] * $steps) + $rnd(-1, 1)));
        while (isset($events[$at])) {
            $at = $at + 1 < $steps ? $at + 1 : 1;
        }
        $size = (int)round($e['mw'] * $rnd(88, 112) / 100);
        $events[$at] = ['kind' => $e['kind'], 'sec' => $rnd(40, 170), 'mw' => $size, 'line' => $rnd(0, 99)] + (isset($e['told']) ? ['told' => max(1, min($steps - 2, (int)round($e['at'] * $steps)))] : []);
    }
    ksort($events);
    $u = $h['start'];
    $gas = $dem[0] - MCC_DESK_BASE - $wind[0] - $u['water'] - $u['cable'];
    $u['gas'] = max($u['sets'] * MCC_DESK_SET[0], min($u['sets'] * MCC_DESK_SET[1], $gas));
    $u['cable'] += $gas - $u['gas'];                                   // it begins level
    return ['is' => 'desk', 'hour' => $hour, 'steps' => $steps, 't' => 0, 'sec' => 0.0, 'f' => 50.0, 'dem' => $dem, 'wind' => $wind, 'off' => $off, 'events' => $events, 'now' => null,
        'u' => $u + ['cells' => 0, 'old' => 0, 'oldmw' => 0.0, 'trim' => 0, 'down' => 0, 'downs' => MCC_DESK_DOWN[2], 'next' => $u['cable'], 'out' => 0],
        'lake' => (float)($h['lake'] ?? MCC_DESK_WATER[2]), 'charge' => (float)($h['charge'] ?? 26), 'plans' => [], 'shed' => 0.0, 'cost' => 0.0,
        'secs' => 0.0, 'wide' => 0.0, 'wild' => 0.0, 'dark' => 0.0, 'cover' => 0, 'low' => 50.0, 'high' => 50.0, 'trace' => [], 'all' => [], 'over' => false];
}

/** What a list of happenings adds to demand (or takes from what is made) at the end of step $t. */
function desk_extra(array $plans, string $side, int $t): float
{
    $sum = 0.0;
    foreach ($plans as $p) {
        if ($p['side'] === $side && $t >= $p['t']) {
            $sum += $p['plan'][min($t - $p['t'], count($p['plan']) - 1)];
        }
    }
    return $sum;
}

/** What is expected at the end of step $t (0 is now): ['dem', 'wind', 'band']. It gets better as the time comes nearer. */
function desk_forecast(array $s, int $t): array
{
    $far = max(0, $t - $s['t']);
    $part = min(1.0, max(0, $far - 1) / 5 + ($far > 0 ? 0.12 : 0));
    $dem = $s['dem'][$t] + desk_extra($s['plans'], 'dem', $t - 1) + $s['off'][$t][0] * $part;
    foreach ($s['events'] as $at => $e) {                              // a thing that everybody knows is coming, at the time it is due
        if (isset($e['told']) && $at >= $s['t'] && !isset($e['done'])) {
            $dem += [1 => 0.92, 2 => 0.4][$t - $e['told']] ?? 0 ? ($e['mw'] * [1 => 0.92, 2 => 0.4][$t - $e['told']]) : 0;
        }
    }
    return ['dem' => (int)round($dem / 5) * 5, 'wind' => max(0, (int)round(($s['wind'][$t] - desk_extra($s['plans'], 'wind', $t - 1) + $s['off'][$t][1] * $part) / 5) * 5), 'band' => (int)round(8 + 34 * $part)];
}

/** What the buttons for each kind of plant are: key => [value => MW it will be giving when these five minutes are up]. Empty where there is nothing to say. */
function desk_ways(array $s): array
{
    $u = $s['u'];
    $left = (MCC_DESK_STEP - $s['sec']) / 60;
    $out = ['gas' => []];
    foreach ([-2, -1, 0, 1, 2] as $g) {
        $out['gas'][$g] = (int)round(max($u['sets'] * MCC_DESK_SET[0], min($u['sets'] * MCC_DESK_SET[1], $u['gas'] + $g / 2 * $u['sets'] * MCC_DESK_RAMP * $left)));
    }
    foreach ([-150, 0, 100, 200, 300] as $w) {
        if (($w <= 0 || $s['lake'] > 0.5) && ($w >= 0 || $s['lake'] < MCC_DESK_LAKE - 1)) {
            $out['water'][$w] = $w;
        }
    }
    foreach ([-100, -50, 0, 50, 100] as $c) {
        if (($c <= 0 || $s['charge'] > 0.5) && ($c >= 0 || $s['charge'] < MCC_DESK_CELLS[1] - 0.5)) {
            $out['cells'][$c] = $c;
        }
    }
    if ($s['t'] < $u['out']) {
        $out['cable'] = [];
    } else {
        foreach ([-300, -150, 0, 150, 300] as $c) {
            $out['cable'][$c] = (int)$u['next'];                       // what is asked for now comes in five minutes
        }
    }
    $wake = $u['old'] === 0 ? 0 : min(3, $u['old'] + ($s['sec'] > 0 ? 0 : 1));
    $out['old'] = [0 => 0, 1 => $wake >= 3 ? MCC_DESK_OLD : 0];
    $on = $u['down'] > 0;
    $out['down'] = $on || $u['downs'] < 1 ? [] : [0 => 0, 1 => MCC_DESK_DOWN[0]];
    $out['trim'] = $s['wind'][$s['t']] >= 150 ? [0 => 0, 100 => -100, 200 => -200] : ($u['trim'] ? [0 => 0, $u['trim'] => -$u['trim']] : []);
    if ($s['shed'] > 0) {
        $out['back'] = [0 => 0, 1 => (int)round($s['shed'] / 2), 2 => (int)round($s['shed'])];
    }
    return $out;
}

/** Which button each plant is on if nobody touches it. */
function desk_stand(array $s): array
{
    $u = $s['u'];
    $near = fn (float $v, array $of): int => array_reduce(array_keys($of), fn (?int $c, int $k): int => $c === null || abs($k - $v) < abs($c - $v) ? $k : $c) ?? 0;
    $ways = desk_ways($s);
    $out = ['gas' => 0, 'water' => $near($u['water'], $ways['water']), 'cells' => $near($u['cells'], $ways['cells']), 'cable' => $ways['cable'] ? $near($u['next'], $ways['cable']) : 0, 'old' => $u['old'] > 0 ? 1 : 0, 'down' => 0, 'trim' => $u['trim']];
    return $out + ($s['shed'] > 0 ? ['back' => 0] : []);
}

/** What came from the browser, as orders: only what there is a button for. */
function desk_orders(array $s, array $from): array
{
    $out = desk_stand($s);
    foreach (desk_ways($s) as $key => $ways) {
        $v = $from[$key] ?? null;
        if (is_string($v) && preg_match('/^-?\d{1,3}$/', $v) && isset($ways[(int)$v])) {
            $out[$key] = (int)$v;
        }
    }
    return $out;
}

/** What will be made at the end of these five minutes with these orders, without the wind. */
function desk_made(array $s, array $orders): int
{
    $sum = MCC_DESK_BASE;
    $ways = desk_ways($s);
    foreach ($ways as $key => $w) {
        if ($key !== 'back') {
            $sum += $w[$orders[$key]] ?? 0;
        }
    }
    return $sum + ($s['u']['down'] > ($s['sec'] > 0 ? 0 : 1) ? MCC_DESK_DOWN[0] : 0);
}

/** The energy in everything that is turning, in MWs. */
function desk_turning(array $u): float
{
    return MCC_DESK_ENERGY + 1800 * $u['sets'] + ($u['water'] != 0 ? 1200 : 0) + ($u['oldmw'] > 1 ? 400 : 0);
}

/**
 * The clock runs with these orders, to the end of the five minutes or to a few seconds after something happens. Returns [the shift, what there is to say about
 * it: 'event', 'stage' => relays that went, 'pumps', 'was' => frequency before].
 */
function desk_run(array $s, array $orders, bool $fast = false): array
{
    $u = $s['u'];
    $t = $s['t'];
    $say = ['was' => round($s['f'], 3), 'event' => null, 'stage' => 0, 'pumps' => false];
    $ways = desk_ways($s);
    $fresh = $s['sec'] <= 0;
    $dt = MCC_DESK_DT * ($fast ? 2 : 1);
    if ($fresh) {
        $u['cable'] = $t < $u['out'] ? 0 : $u['cable'];
    }
    $from = ['gas' => (float)$u['gas'], 'water' => (float)$u['water'], 'cells' => (float)$u['cells'], 'cable' => (float)$u['cable'], 'oldmw' => (float)$u['oldmw'], 'trim' => (float)$u['trim']];
    $to = ['gas' => (float)$ways['gas'][$orders['gas']], 'water' => (float)$orders['water'], 'cells' => (float)$orders['cells'], 'cable' => $t < $u['out'] ? 0.0 : (float)$u['next'], 'trim' => (float)$orders['trim']];
    if ($t >= $u['out'] && $ways['cable']) {
        $u['next'] = $orders['cable'];
    }
    // Old Florence: two steps to wake, and she comes up in the third
    if ($orders['old'] === 0) {
        $u['old'] = 0;
    } elseif ($u['old'] === 0) {
        $u['old'] = 1;
        $s['cost'] += MCC_DESK_COST['wake'];
    } elseif ($fresh) {
        $u['old'] = min(3, $u['old'] + 1);
    }
    $to['oldmw'] = $u['old'] === 3 ? (float)MCC_DESK_OLD : 0.0;
    // turn-down
    $downfrom = $u['downmw'] ?? 0.0;
    if ($orders['down'] === 1 && $ways['down']) {
        $u['down'] = MCC_DESK_DOWN[1];
        $u['downs']--;
    } elseif ($fresh && $u['down'] > 0) {
        $u['down']--;
    }
    $downto = $u['down'] > 0 ? (float)MCC_DESK_DOWN[0] : 0.0;
    $shed0 = $s['shed'];
    $give = $s['shed'] > 0 ? [0.0, $s['shed'] / 2, $s['shed']][$orders['back'] ?? 0] : 0.0;

    $event = $fresh && isset($s['events'][$t]) && !isset($s['events'][$t]['done']) ? $s['events'][$t] : null;
    $at = $event ? (float)$event['sec'] : 1e9;
    $stop = $event ? $at + 12 : (float)MCC_DESK_STEP;
    $begin = $s['sec'];
    $span = MCC_DESK_STEP - $begin;
    $d0 = $s['dem'][$t];
    $d1 = $s['dem'][$t + 1];
    $w0 = $s['wind'][$t];
    $w1 = $s['wind'][$t + 1];
    $steps = [];                                                       // happenings: from what to what, and how quickly
    $settle = function () use (&$s, &$steps, $t): void {
        $steps = [];
        foreach ($s['plans'] as $p) {
            $i = $t - $p['t'];
            $n = count($p['plan']) - 1;
            $steps[] = ['side' => $p['side'], 'a' => $i > 0 ? $p['plan'][min($i - 1, $n)] : 0, 'b' => $p['plan'][min($i, $n)], 'from' => $i > 0 ? 0.0 : $p['sec'], 'len' => $i > 0 ? (float)MCC_DESK_STEP : $p['len']];
        }
    };
    $settle();
    $f = (float)$s['f'];
    [$rg, $rw, $rc] = $s['lean'] ?? [0.0, 0.0, 0.0];
    $energy = desk_turning($u);
    $quick = !$fresh;                                                  // called for in a hurry: water in twenty seconds, the battery at once
    $trace = [];
    $wide = $wild = $dark = $cost = 0.0;
    $highfor = 0.0;
    for ($sec = $begin; $sec < $stop - 1e-6; $sec += $dt) {
        if ($event && $sec >= $at) {
            $say['event'] = ['t' => $t] + $event;
            $s['events'][$t]['done'] = true;
            if ($event['kind'] === 'trip') {
                $say['event']['mw'] = (int)round($from['gas'] + ($to['gas'] - $from['gas']) * ($sec - $begin) / $span) / max(1, $u['sets']);
                $k = ($u['sets'] - 1) / max(1, $u['sets']);
                $from['gas'] *= $k;
                $to['gas'] *= $k;
                $rg *= $k;
                $u['sets']--;
                $energy = desk_turning($u);
            } elseif ($event['kind'] === 'cable') {
                $say['event']['mw'] = (int)round(abs($from['cable'] + ($to['cable'] - $from['cable']) * ($sec - $begin) / $span));
                $say['event']['way'] = $to['cable'] >= 0 ? 1 : -1;
                $from['cable'] = $to['cable'] = 0.0;
                $u['next'] = 0;
                $u['out'] = $t + 4;
            } else {
                [$side, $plan, $len] = match ($event['kind']) {
                    'kettles' => ['dem', [0.92, 0.4, 0.0], 60], 'load' => ['dem', [1.0], 30], 'lost' => ['dem', [-1.0, -1.0, -0.6, -0.3, 0.0], 2],
                    'crash' => ['dem', [-1.0], 2], 'cloud' => ['wind', [0.8, 1.0], 120], default => ['wind', [1.0, 1.0, 0.7, 0.4, 0.1], 25],
                };
                $s['plans'][] = ['side' => $side, 't' => $t, 'sec' => $at, 'len' => (float)$len, 'plan' => array_map(fn (float $x): float => $x * $event['mw'], $plan)];
                $settle();
            }
            $event = null;
        }
        $x = ($sec - $begin + $dt) / $span;
        $xw = $quick ? min(1.0, ($sec - $begin) / 20) : $x;
        $xc = $quick ? min(1.0, ($sec - $begin) / 1.5) : $x;
        $gas = $from['gas'] + ($to['gas'] - $from['gas']) * $x;
        $water = $from['water'] + ($to['water'] - $from['water']) * $xw;
        $cells = $from['cells'] + ($to['cells'] - $from['cells']) * $xc;
        $cable = $from['cable'] + ($to['cable'] - $from['cable']) * $x;
        $old = $from['oldmw'] + ($to['oldmw'] - $from['oldmw']) * $x;
        $trim = $from['trim'] + ($to['trim'] - $from['trim']) * $xw;
        $down = $downfrom + ($downto - $downfrom) * min(1.0, ($sec - $begin) / 90);
        $dem = $d0 + ($d1 - $d0) * $sec / MCC_DESK_STEP;
        $wind = $w0 + ($w1 - $w0) * $sec / MCC_DESK_STEP;
        foreach ($steps as $p) {
            $v = $p['a'] + ($p['b'] - $p['a']) * max(0.0, min(1.0, ($sec - $p['from']) / $p['len']));
            if ($p['side'] === 'dem') {
                $dem += $v;
            } else {
                $wind -= $v;
            }
        }
        $wind = max(0.0, $wind - $trim);
        // what there is to go on with
        if ($water > 0 && $s['lake'] <= 0) {
            $water = 0.0;
        } elseif ($water < 0 && $s['lake'] >= MCC_DESK_LAKE) {
            $water = 0.0;
        }
        if (($cells > 0 && $s['charge'] <= 0) || ($cells < 0 && $s['charge'] >= MCC_DESK_CELLS[1])) {
            $cells = 0.0;
        }
        // the machines lean on it
        $e = $f - 50.0;
        $err = abs($e) < 0.015 ? 0.0 : $e;
        $room = $u['sets'] * 50;
        $rg += (max(-$room, min(min($room, $u['sets'] * MCC_DESK_SET[1] - $gas), -$err * 120 * $u['sets'])) - $rg) * $dt / 8;
        $rw += (($water > 0 ? max(-$water, min(MCC_DESK_WATER[1] - $water, -$err * 260)) : 0.0) - $rw) * $dt / 4;
        $free = $s['charge'] > 0 ? MCC_DESK_CELLS[0] - $cells : 0.0;
        $rc += (max($s['charge'] < MCC_DESK_CELLS[1] ? -MCC_DESK_CELLS[0] - $cells : 0.0, min($free, -$err * 500)) - $rc) * min(1.0, $dt / 0.6);
        if ($water < 0 && $f < 49.6) {                                 // the pumps have a relay of their own
            $from['water'] = $to['water'] = $water = 0.0;
            $say['pumps'] = true;
        }
        if ($give > 0 && $f > 49.75) {
            $s['shed'] = max($shed0 - $give, $s['shed'] - $give * $dt / 60);
        }
        $use = max(0.0, $dem * (1 + 0.025 * $e) - $s['shed']);
        $make = MCC_DESK_BASE + $gas + $rg + $water + $rw + $cells + $rc + $cable + $old + $down + $wind;
        $f += ($make - $use) * 50 / (2 * $energy) * $dt;
        if ($f < 48.8 - 0.2 * $say['stage'] - 0.0 && $say['stage'] < 7) {
            $say['stage']++;
            $s['shed'] += MCC_DESK_SLICE * $dem;
            $shed0 = $s['shed'];
            $give = 0.0;
        }
        if ($f > 51.0) {                                               // the wind farms let go before anything breaks
            $highfor += $dt;
            if ($highfor > 3 && $to['trim'] < 200) {
                $from['trim'] = $to['trim'] = 200.0;
                $say['gust'] = true;
            }
        }
        if ($f < 47.5 || $f > 52.2) {
            $s['over'] = true;
            $say['black'] = true;
            $trace[] = 47.4;
            $f = $f < 50 ? 47.4 : 52.2;
            $sec += $dt;
            break;
        }
        $h = $dt / 3600;
        $s['lake'] = max(0.0, min((float)MCC_DESK_LAKE, $s['lake'] - ($water > 0 ? $water + $rw : $water * 0.78) * $h));
        $s['charge'] = max(0.0, min((float)MCC_DESK_CELLS[1], $s['charge'] - ($cells + $rc) * $h));
        $c = MCC_DESK_COST;
        $cost += $h * (($gas + $rg) * $c['gas'] + ($water > 0 ? $water * $c['water'] : -$water * $c['pump']) + max(0, $cells) * $c['cells'] + ($cable > 0 ? $cable * $c['cable'] : $cable * $c['sold']) + $old * $c['old'] + $down * $c['down'] + $trim * $c['trim']);
        $wide += abs($f - 50) > 0.2 ? $dt : 0;
        $wild += abs($f - 50) > 0.5 ? $dt : 0;
        $dark += $s['shed'] * $dt;
        if (!$fast && fmod($sec, 2.5) < $dt / 2) {
            $trace[] = round($f, 3);
        }
        $s['low'] = min($s['low'], $f);
        $s['high'] = max($s['high'], $f);
    }
    $s['secs'] += $sec - $begin;
    $s['wide'] += $wide;
    $s['wild'] += $wild;
    $s['dark'] += $dark;
    $s['cost'] += $cost;
    $s['f'] = $f;
    $s['lean'] = [$rg, $rw, $rc];
    $s['low'] = round($s['low'], 3);
    $s['high'] = round($s['high'], 3);
    if (!$fast) {
        $s['trace'] = $trace;
        foreach ($trace as $i => $v) {
            if ($i % 8 === 0) {
                $s['all'][] = round($v, 2);
            }
        }
    }
    foreach (['gas' => $gas ?? 0, 'water' => $water ?? 0, 'cells' => $cells ?? 0, 'cable' => $cable ?? 0, 'oldmw' => $old ?? 0, 'downmw' => $down ?? 0] as $k => $v) {
        $u[$k] = round($v, 1);
    }
    $u['trim'] = (int)$to['trim'];
    if ($sec >= MCC_DESK_STEP - 1e-6 || $s['over']) {
        $u['cable'] = $to['cable'];
        $u['water'] = ($u['water'] == 0.0) ? 0 : (int)$to['water'];
        $u['cells'] = ($u['cells'] == 0.0) ? 0 : (int)$to['cells'];
        $s['t']++;
        $s['sec'] = 0.0;
        $s['now'] = null;
        $s['u'] = $u;
        $s['cover'] += !$s['over'] && desk_cover($s)[1] >= 49.2 ? 1 : 0;
        if ($s['t'] >= $s['steps']) {
            $s['over'] = true;
        }
    } else {
        $s['sec'] = round($sec, 1);
        $s['now'] = $say['event'];
        $s['u'] = $u;
    }
    return [$s, $say];
}

/** If the largest thing on the system were to go now: [how many MW it is, how far the frequency would fall in the first half minute]. */
function desk_cover(array $s): array
{
    $u = $s['u'];
    $mw = max($u['sets'] > 0 ? $u['gas'] / $u['sets'] : 0, $u['cable'], 60);
    $f = 50.0;
    $rg = $rw = $rc = 0.0;
    $sets = max(0, $u['sets'] - ($mw > $u['cable'] ? 1 : 0));
    $gas = $u['sets'] > 0 ? $u['gas'] / $u['sets'] : 0;
    $energy = desk_turning(['sets' => $sets] + $u);
    $low = 50.0;
    for ($i = 0; $i < 60; $i++) {
        $e = $f - 50;
        $rg += (min($sets * 50, $sets * (MCC_DESK_SET[1] - $gas), -$e * 120 * $sets) - $rg) * 0.0625;
        $rw += (($u['water'] > 0 && $s['lake'] > 0 ? min(MCC_DESK_WATER[1] - $u['water'], -$e * 260) : 0) - $rw) * 0.125;
        $rc += (($s['charge'] > 0.3 ? min(MCC_DESK_CELLS[0] - $u['cells'], -$e * 500) : 0) - $rc) * 0.83;
        $f += ($rg + $rw + $rc - $mw - $s['dem'][$s['t']] * 0.025 * $e + ($u['water'] < 0 && $f < 49.6 ? -$u['water'] : 0)) * 50 / (2 * $energy) * 0.5;
        $low = min($low, $f);
    }
    return [(int)round($mw), round(max(47.0, $low), 2)];
}

/**
 * The machine in the corner: what it would order, from the forecast and nothing else. It is a careful clerk, not a clever one: it adds up, and takes the
 * cheapest thing that is quick enough.
 */
function desk_machine(array $s): array
{
    $o = desk_stand($s);
    $ways = desk_ways($s);
    $next = $s['t'] + 1;
    $see = fn (int $t): array => desk_forecast($s, min($t, $s['steps']));
    $now = $see($next);
    if (isset($o['back']) && $s['f'] > 49.8) {
        $o['back'] = 1;
    }
    $need = fn (array $o): float => $now['dem'] - $s['shed'] + ($ways['back'][$o['back'] ?? 0] ?? 0) - $now['wind'] - desk_made($s, $o) + ($s['sec'] > 0 ? 0 : 0);
    // further ahead: how short it will be if gas goes as hard as it can
    $far = $see($next + 2);
    $top = $s['u']['sets'] * MCC_DESK_SET[1];
    $late = $far['dem'] - $far['wind'] - MCC_DESK_BASE - $top;
    if ($ways['cable']) {
        $o['cable'] = $late > 180 ? 300 : ($late > 0 ? 150 : ($far['dem'] - $far['wind'] - MCC_DESK_BASE < $s['u']['sets'] * MCC_DESK_SET[0] + 60 ? -150 : 0));
    }
    $o['old'] = $late - ($ways['cable'] ? 300 : 0) > 60 || $s['u']['sets'] < 2 && $late > 300 ? 1 : 0;
    $o['water'] = isset($ways['water'][100]) ? 100 : 0;
    $o['cells'] = 0;
    $best = null;
    foreach ($ways['gas'] as $g => $mw) {
        foreach ($ways['water'] as $w => $x) {
            foreach ($ways['cells'] as $c => $y) {
                foreach ($ways['trim'] ?: [0 => 0] as $tr => $z) {
                    $try = ['gas' => $g, 'water' => $w, 'cells' => $c, 'trim' => $ways['trim'] ? $tr : $o['trim']] + $o;
                    $off = abs($need($try));
                    $mark = $off * ($off > 60 ? 3 : 1) + ($w === 100 ? 0 : abs($w - 100) * 0.09) + abs($c) * 0.25 + $tr * 0.4 + ($s['charge'] < 12 && $c >= 0 ? 6 : 0);
                    if ($best === null || $mark < $best[0]) {
                        $best = [$mark, $try];
                    }
                }
            }
        }
    }
    $o = $best[1];
    if ($need($o) > 70 && $ways['down']) {
        $o['down'] = 1;
    }
    return $o;
}

/** Let the machine sit through a whole hour: the shift as it leaves it. */
function desk_par(array $s): array
{
    for ($i = 0; $i < 60 && !$s['over']; $i++) {
        [$s] = desk_run($s, desk_machine($s), true);
    }
    return $s;
}

/** What an hour came to: 'score' out of 100, and what it is made of. $par is what it cost the machine. */
function desk_score(array $s, float $par): array
{
    $secs = max(1.0, $s['steps'] * MCC_DESK_STEP);
    $hold = max(0.0, 1 - 1.6 * $s['wide'] / $secs - 4 * $s['wild'] / $secs);
    $done = $s['secs'] / $secs;
    $cheap = max(0.0, min(1.0, (1.45 - $s['cost'] / max(1.0, $par * $done)) / 0.45));
    $cover = $s['cover'] / $s['steps'];
    $homes = (int)round($s['dark'] / 60 * MCC_DESK_HOMES);              // home-minutes
    $lit = max(0.0, 1 - $s['dark'] / 60000);
    $black = $s['t'] < $s['steps'] || $s['f'] <= 47.5 || $s['f'] >= 52.2;
    $parts = ['hold' => 50 * $hold, 'cheap' => 20 * $cheap, 'cover' => 15 * $cover, 'lit' => 15 * $lit];
    $score = (int)round(array_sum($parts));
    if ($homes > 0) {
        $score = min($score, 84);                                      // nobody calls it clean who put a street out
    }
    return ['score' => $black ? min(8, $score) : $score, 'parts' => array_map(fn (float $v): int => (int)round($v), $parts), 'homes' => $homes, 'black' => $black, 'par' => (int)round($par), 'cost' => (int)round($s['cost'])];
}
