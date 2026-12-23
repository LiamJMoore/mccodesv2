<?php
declare(strict_types=1);

/**
 * LMCodes: a fault on a feeder (control.php). A street has gone off, and somebody has to go out in a van and find where.
 *
 * WHAT IS PLAYED. A cable leaves one big substation and goes from small one to small one until it meets the end of another. Between them is a switch that is
 * kept open. The breaker has tripped: one length of cable is broken, and everything on it is dark. The player drives, reads flags, opens and closes
 * switches, asks the desk to try the breaker, and says at the end which length to dig up. What counts is home-minutes: how many people
 * were dark, for how long.
 *
 * WHAT IS TRUE IN IT. A flag says that the current of a fault went by. It has gone by every station between the breaker and the break, and none
 * after. Some have flat batteries. The insulation tester says whether a dead length, from here to the next open switch, is sound. A switch closed on to a
 * fault trips whatever was feeding it. With the bad length open at both ends, the near side comes back from its own breaker and the
 * far side from the open point.
 *
 * Stations are numbered from 1. 0 is the breaker at one end and count + 1 the breaker at the other. Length j lies between j and j + 1.
 */
const MCC_FAULT_MIN = ['flag' => 1, 'switch' => 2, 'far' => 1, 'try' => 1, 'test' => 4, 'dig' => 45];
const MCC_FAULT_REST = 80;                 // minutes that anybody left dark at the end goes on being dark
const MCC_FAULT_MOST = 60;                 // things that can be done before the shift is over whatever has happened

/** The feeder. $hard: 0 to 3. */
function fault_new(int $hard, array $streets, callable $rnd): array
{
    $dark = 4 + min(2, $hard) + $rnd(0, 1);                            // stations on the dead side
    $count = $dark + 2;
    for ($i = count($streets) - 1; $i > 0; $i--) {
        $j = $rnd(0, $i);
        [$streets[$i], $streets[$j]] = [$streets[$j], $streets[$i]];
    }
    $bad = $rnd($hard > 0 ? 1 : 2, $dark - 1);
    $st = [];
    for ($i = 1; $i <= $count; $i++) {
        $st[$i] = ['name' => $streets[$i - 1], 'homes' => $rnd(6, 34) * 10, 'l' => true, 'r' => $i !== $dark, 'far' => $rnd(1, 100) <= 22, 'flag' => $i <= $bad ? 'yes' : 'no', 'read' => false];
    }
    $duds = $hard < 1 ? 0 : 1 + ($hard > 2 ? 1 : 0);
    for ($i = 0; $i < $duds; $i++) {
        $st[max(1, min($dark, $bad + $rnd(-1, 2)))]['flag'] = 'dud';
    }
    $legs = [];
    for ($i = 0; $i <= $count; $i++) {
        $legs[$i] = $rnd(3, 8);
    }
    return ['is' => 'fault', 'st' => $st, 'legs' => $legs, 'bad' => $bad, 'open' => $dark, 'a' => false, 'b' => true, 'at' => intdiv($dark, 2) >= 2 ? 1 : 0, 'min' => 0, 'lost' => 0, 'bangs' => 0, 'digs' => 0, 'n' => 0, 'known' => [], 'told' => [], 'log' => [], 'over' => false];
}

/** Which stations have light: from the breaker on the left as far as the switches are closed, and from the one on the right. ['live' => [i => 'a' or 'b'], 'hit' => 'a', 'b' or ''] */
function fault_live(array $s): array
{
    $n = count($s['st']);
    $live = [];
    $hit = '';
    if ($s['a']) {
        for ($i = 0; $i <= $n; $i++) {
            if ($i > 0 && !$s['st'][$i]['r']) {
                break;
            }
            if ($i === $s['bad']) {                                    // the broken length begins at a closed switch
                $hit = 'a';
                break;
            }
            if ($i === $n || !$s['st'][$i + 1]['l']) {
                break;
            }
            $live[$i + 1] = 'a';
        }
    }
    if ($s['b']) {
        for ($i = $n + 1; $i >= 1; $i--) {
            if ($i <= $n && !$s['st'][$i]['l']) {
                break;
            }
            if ($i - 1 === $s['bad']) {
                $hit .= 'b';
                break;
            }
            if ($i === 1 || !$s['st'][$i - 1]['r']) {
                break;
            }
            $live[$i - 1] = 'b';
        }
    }
    return ['live' => $live, 'hit' => $hit];
}

function fault_dark(array $s): int
{
    $live = fault_live($s)['live'];
    return array_sum(array_map(fn (int $i): int => isset($live[$i]) ? 0 : $s['st'][$i]['homes'], array_keys($s['st'])));
}

function fault_drive(array $s, int $to): int
{
    $sum = 0;
    for ($i = min($s['at'], $to); $i < max($s['at'], $to); $i++) {
        $sum += $s['legs'][$i];
    }
    return $sum;
}

/** The lengths that are open at both ends, and so could be dug up: [j, ...]. */
function fault_loose(array $s): array
{
    $n = count($s['st']);
    $out = [];
    for ($j = 0; $j <= $n; $j++) {
        if (($j === 0 ? !$s['a'] : !$s['st'][$j]['r']) && ($j === $n ? !$s['b'] : !$s['st'][$j + 1]['l'])) {
            $out[] = $j;
        }
    }
    return $out;
}

/** Everything that can be done from here: key => minutes. */
function fault_ways(array $s): array
{
    $n = count($s['st']);
    $out = [];
    foreach ($s['st'] as $i => $p) {
        if ($i !== $s['at']) {
            $out["go{$i}"] = fault_drive($s, $i);
        }
        if ($p['far'] && $i !== $s['at']) {
            $out["l{$i}"] = $out["r{$i}"] = MCC_FAULT_MIN['far'];
        }
    }
    $i = $s['at'];
    if (isset($s['st'][$i])) {
        $live = fault_live($s)['live'];
        if (!$s['st'][$i]['read']) {
            $out['flag'] = MCC_FAULT_MIN['flag'];
        }
        $out["l{$i}"] = $out["r{$i}"] = MCC_FAULT_MIN['switch'];
        if (!$s['st'][$i]['l'] && !isset($live[$i - 1])) {
            $out['tl'] = MCC_FAULT_MIN['test'];
        }
        if (!$s['st'][$i]['r'] && !isset($live[$i + 1]) && $i < $n) {
            $out['tr'] = MCC_FAULT_MIN['test'];
        }
    }
    if (!$s['a']) {
        $out['a'] = MCC_FAULT_MIN['try'];
    }
    if (!$s['b']) {
        $out['b'] = MCC_FAULT_MIN['try'];
    }
    foreach (fault_loose($s) as $j) {
        $out["dig{$j}"] = 0;
    }
    return $out;
}

function fault_name(array $s, int $i): string
{
    return $s['st'][$i]['name'] ?? ($i === 0 ? 'Hangman Lane' : 'Marketgate');
}

/** Do one thing: [state, ['tone', 'key', 'about', ...]] or [state, null]. */
function fault_do(array $s, string $key): array
{
    $ways = fault_ways($s);
    if ($s['over'] || !isset($ways[$key])) {
        return [$s, null];
    }
    $pass = function (int $min) use (&$s): void {
        $s['min'] += $min;
        $s['lost'] += $min * fault_dark($s);
    };
    $say = ['tone' => 'info', 'key' => '', 'about' => '', 'min' => $ways[$key]];
    $s['n']++;
    $was = fault_live($s)['live'];
    if (str_starts_with($key, 'go')) {
        $to = (int)substr($key, 2);
        $pass($ways[$key]);
        $s['at'] = $to;
        $say = ['key' => 'go', 'about' => $s['st'][$to]['name']] + $say;
    } elseif ($key === 'flag') {
        $pass(1);
        $s['st'][$s['at']]['read'] = true;
        $say = ['key' => 'flag_' . $s['st'][$s['at']]['flag'], 'about' => $s['st'][$s['at']]['name']] + $say;
    } elseif ($key === 'tl' || $key === 'tr') {
        $pass(MCC_FAULT_MIN['test']);
        [$from, $to] = [$s['at'], $s['at']];
        if ($key === 'tl') {
            for ($i = $s['at'] - 1; $i >= 0 && ($i === $s['at'] - 1 || $s['st'][$i + 1]['l']); $i--) {
                $from = $i;
                if ($i === 0 || !$s['st'][$i]['r']) {
                    break;
                }
            }
            $bad = $s['bad'] >= $from && $s['bad'] < $s['at'];
        } else {
            for ($i = $s['at'] + 1; $i <= count($s['st']); $i++) {
                $to = $i;
                if (!$s['st'][$i]['l'] || !$s['st'][$i]['r']) {
                    break;
                }
            }
            $bad = $s['bad'] >= $s['at'] && $s['bad'] < $to;
        }
        $say = ['key' => $bad ? 'test_bad' : 'test_good', 'about' => fault_name($s, $key === 'tl' ? $from : $to), 'tone' => 'info'] + $say;
        $s['told'][] = [$key === 'tl' ? $from : $s['at'], $key === 'tl' ? $s['at'] : $to, $bad];
    } elseif (str_starts_with($key, 'dig')) {
        $j = (int)substr($key, 3);
        if ($j === $s['bad']) {
            $left = fault_dark($s);
            $s['left'] = $left;
            $s['lost'] += $left * MCC_FAULT_REST;
            $s['over'] = true;
            $say = ['key' => $left > 0 ? 'found_dark' : 'found', 'tone' => 'win', 'about' => fault_name($s, $j) . ' and ' . fault_name($s, $j + 1)] + $say;
        } else {
            $pass(MCC_FAULT_MIN['dig']);
            $s['digs']++;
            $s['known'][] = $j;
            $say = ['key' => 'clean', 'tone' => 'lose', 'about' => fault_name($s, $j) . ' and ' . fault_name($s, $j + 1), 'min' => MCC_FAULT_MIN['dig']] + $say;
            if ($s['digs'] >= 2) {
                $s['over'] = true;
                $s['left'] = fault_dark($s);
                $s['lost'] += $s['left'] * MCC_FAULT_REST;
            }
        }
    } else {                                                           // something is opened or closed
        $close = true;
        if ($key === 'a' || $key === 'b') {
            $s[$key] = true;
            $say['about'] = $key === 'a' ? 'Hangman Lane' : 'Marketgate';
        } else {
            $i = (int)substr($key, 1);
            $close = !$s['st'][$i][$key[0]];
            $s['st'][$i][$key[0]] = $close;
            $say['about'] = $s['st'][$i]['name'];
        }
        $now = fault_live($s);
        if ($now['hit'] !== '') {
            $s['bangs']++;
            foreach (str_split($now['hit']) as $end) {
                $s[$end] = false;
            }
            $say = ['key' => $key === 'a' || $key === 'b' ? 'trip' : ($now['hit'] === 'a' ? 'bang' : 'bang_b'), 'tone' => 'lose'] + $say;
        } else {
            $more = count($now['live']) - count($was);
            $say = ['key' => $more > 0 ? 'light' : ($more < 0 ? 'darker' : ($close ? 'closed' : 'opened')), 'tone' => $more > 0 ? 'win' : 'info', 'homes' => array_sum(array_map(fn (int $i): int => $s['st'][$i]['homes'], array_keys(array_diff_key($more > 0 ? $now['live'] : $was, $more > 0 ? $was : $now['live']))))] + $say;
        }
        $pass($ways[$key]);
    }
    if ($s['n'] >= MCC_FAULT_MOST && !$s['over']) {
        $s['over'] = true;
        $s['left'] = fault_dark($s);
        $s['lost'] += $s['left'] * MCC_FAULT_REST;
        $say['late'] = true;
    }
    return [$s, $say];
}

/** Somebody who knows the work, and nothing that the player does not: the state as they leave it. */
function fault_par(array $s): array
{
    $from = 0;
    $to = $s['open'] - 1;                                              // the lengths it may be
    $go = function (int $i) use (&$s): void {
        if ($s['at'] !== $i && $i >= 1 && $i <= count($s['st'])) {
            [$s] = fault_do($s, "go{$i}");
        }
    };
    while ($from < $to) {
        $best = null;
        for ($i = $from + 1; $i <= $to; $i++) {                        // the station that halves it best for the driving
            $cost = max($i - $from, $to + 1 - $i) * 12 + fault_drive($s, $i);
            $best = $best === null || $cost < $best[0] ? [$cost, $i] : $best;
        }
        $i = $best[1];
        $go($i);
        if (!$s['st'][$i]['read']) {
            [$s, $say] = fault_do($s, 'flag');
        }
        $flag = $s['st'][$i]['flag'];
        if ($flag === 'dud') {
            if ($s['st'][$i]['l']) {
                [$s] = fault_do($s, "l{$i}");
            }
            [$s, $say] = fault_do($s, 'tl');
            $flag = ($say['key'] ?? '') === 'test_bad' ? 'no' : 'yes';
            if ($flag === 'yes') {
                [$s] = fault_do($s, "l{$i}");
            }
        }
        if ($flag === 'yes') {
            $from = $i;
        } else {
            $to = $i - 1;
        }
    }
    $j = $from;
    $ends = [[$j, 'r'], [$j + 1, 'l']];
    if (abs($s['at'] - $j) > abs($s['at'] - $j - 1)) {
        $ends = array_reverse($ends);
    }
    foreach ($ends as [$i, $side]) {
        if ($i >= 1 && $s['st'][$i][$side]) {
            if (!$s['st'][$i]['far']) {
                $go($i);
            }
            [$s] = fault_do($s, "{$side}{$i}");
            if ($side === 'r') {
                [$s] = fault_do($s, 'a');
            }
        }
    }
    if ($j < $s['open'] - 0 && !$s['st'][$s['open']]['r']) {
        if (!$s['st'][$s['open']]['far']) {
            $go($s['open']);
        }
        [$s] = fault_do($s, "r{$s['open']}");
    }
    [$s] = fault_do($s, "dig{$j}");
    return $s;
}

/** What it came to. $par: the home-minutes it cost somebody who knows the work. */
function fault_score(array $s, float $par): array
{
    $found = ($s['left'] ?? null) !== null && in_array($s['bad'], fault_loose($s), true) && $s['digs'] < 2;
    $quick = min(1.0, 1.12 * $par / max(1, $s['lost']));
    $parts = ['quick' => 60 * $quick, 'found' => $found ? 25 - 15 * $s['digs'] : 0, 'calm' => max(0, 15 - 8 * $s['bangs'])];
    return ['score' => (int)round($found ? array_sum($parts) - max(0, $s['bangs'] - 1) * 6 : min(20, array_sum($parts))) , 'parts' => array_map(fn (float $v): int => (int)round($v), $parts), 'homes' => $s['lost'], 'par' => (int)$par, 'min' => $s['min'], 'black' => false];
}
