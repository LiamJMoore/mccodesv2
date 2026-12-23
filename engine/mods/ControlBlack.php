<?php
declare(strict_types=1);

/**
 * LMCodes: black start (control.php). Everything is off, and it has to be put back from one hillside.
 *
 * WHAT IS PLAYED. Nineteen moves of five minutes. A move makes one line live, or gives one block of people their light back, or waits. Water at
 * Quarry Hill can start with nothing but gravity; every other station needs power from somebody before it can make any.
 *
 * WHAT IS TRUE IN IT. A small system can only take a small bite: each kind of running plant adds to the bite (black_bite()), and the page prints
 * it. Blocks that have been cold want more than they usually do. A bite a little too large is thrown off by its own relay; one much too large
 * takes everything down and it begins again, with the clock still running. A gas set must have something to push against within ten minutes of coming on. A
 * long line with nothing on the end of it rises in voltage and lets go. Another live system may only be joined with the needle near twelve and
 * creeping clockwise.
 *
 * One line is on the ground, a different one each time, so that the way round is not the same twice running.
 * Hospitals and the like have a tank of diesel each. The page says how long it lasts. The order is the whole of the game.
 */
const MCC_BLACK_MOVES = 19;
const MCC_BLACK_LINES = ['qh' => ['q', 'h', 0], 'qt' => ['q', 't', 0], 'hm' => ['h', 'm', 0], 'tg' => ['t', 'g', 0], 'gm' => ['g', 'm', 0], 'gd' => ['g', 'd', 0], 'md' => ['m', 'd', 0], 'hf' => ['h', 'f', 90], 'dc' => ['d', 'c', 150]];    // from, to, and the load it wants on the system first
const MCC_BLACK_PLACES = ['q' => ['Quarry Hill', 84, 66], 'h' => ['Hangman Lane', 250, 92], 'f' => ['Marrow Fen', 424, 60], 't' => ['Tannery Lane', 88, 214], 'm' => ['Marketgate', 292, 214], 'g' => ['Gallows Road', 172, 330], 'd' => ['Docks', 356, 336], 'c' => ['The counties', 440, 210]];
/** Blocks: place, name, usual MW, how many times that when cold, homes, diesel in moves (0: none), what it is. */
const MCC_BLACK_BLOCKS = [
    'hosp' => ['h', 'St Brannoc&rsquo;s Hospital', 14, 1.0, 0, 3, 'Two theatres, and nineteen people on machines that breathe'],
    'pumps' => ['f', 'The pumps at Marrow Fen', 30, 1.0, 0, 11, 'They cool something that ought to be cooled'],
    'water' => ['t', 'The waterworks', 26, 1.0, 0, 6, 'When the tower is empty it is empty for two days'],
    'phone' => ['m', 'The telephone exchange', 8, 1.0, 0, 8, 'Nobody can ring to complain, which has its good side'],
    'own' => ['g', 'Gallows Road&rsquo;s own pumps', 20, 1.0, 0, 0, 'Fans and pumps. Give it this, and in fifteen minutes it can give you a set'],
    'north' => ['h', 'Homes on the north side', 55, 1.5, 21000, 0, ''],
    'south' => ['g', 'Homes on the south side', 70, 1.5, 27000, 0, ''],
    'trams' => ['m', 'The trams', 40, 1.1, 0, 0, 'Eleven of them, stopped where they were'],
    'shops' => ['m', 'Marketgate and the Strip', 75, 1.3, 9000, 0, 'Every fridge in every kitchen, all at once'],
    'cold' => ['d', 'The cold stores', 45, 1.6, 0, 0, 'Eight thousand tons of fish, thinking about it'],
    'dock' => ['d', 'Homes by the water', 60, 1.5, 24000, 0, ''],
    'hill' => ['t', 'Homes on the hill', 50, 1.5, 19000, 0, ''],
];

function black_new(callable $rnd): array
{
    $s = ['is' => 'black', 't' => 0, 'steps' => MCC_BLACK_MOVES, 'live' => ['q'], 'lines' => [], 'on' => [], 'first' => [], 'sets' => [], 'own' => -1, 'bangs' => 0, 'falls' => 0, 'lit' => 0, 'missed' => [], 'tie' => false, 'dial' => null, 'over' => false, 'down' => ['tg', 'hm', 'gd', 'gm', 'md'][$rnd(0, 4)], 'size' => [], 'tank' => [], 'log' => []];
    foreach (MCC_BLACK_BLOCKS as $k => $b) {
        $s['size'][$k] = [(int)round($b[2] * $rnd(92, 108) / 100), (int)round($b[2] * $b[3] * $rnd(94, 106) / 100)];
        if ($b[5] > 0) {
            $s['tank'][$k] = $b[5] + $rnd(0, 1);
        }
    }
    return $s;
}

/** The sets at Gallows Road that are running at move $t. */
function black_sets(array $s): int
{
    return count(array_filter($s['sets'], fn (int $at): bool => $at <= $s['t']));
}

/** The largest block the system can take at once, in MW, and what makes it so: [MW, [[what, MW], ...]]. */
function black_bite(array $s): array
{
    $of = [['Water at Quarry Hill', 36]];
    if (in_array('t', $s['live'], true)) {
        $of[] = ['The battery at Tannery Lane', 24];
    }
    if (($n = black_sets($s)) > 0) {
        $of[] = [$n === 1 ? 'One gas set' : "{$n} gas sets", 28 * $n];
    }
    if ($s['tie']) {
        $of[] = ['The counties, on the end of the line', 400];
    }
    return [array_sum(array_column($of, 1)), $of];
}

function black_load(array $s): int
{
    return array_sum(array_map(fn (string $k): int => $s['size'][$k][0], $s['on']));
}

function black_room(array $s): int
{
    return 290 + 320 * black_sets($s) + ($s['tie'] ? 600 : 0);
}

/** What can be done now: key => ['kind' => 'line', 'block' or 'wait', 'name', 'mw', 'why']. */
function black_ways(array $s): array
{
    $out = [];
    if ($s['dial'] !== null) {
        return ['dial0' => ['kind' => 'dial'], 'dial1' => ['kind' => 'dial'], 'dial2' => ['kind' => 'dial'], 'wait' => ['kind' => 'wait']];
    }
    foreach (MCC_BLACK_BLOCKS as $k => $b) {
        if (in_array($b[0], $s['live'], true) && !in_array($k, $s['on'], true)) {
            $out[$k] = ['kind' => 'block'];
        }
    }
    foreach (MCC_BLACK_LINES as $k => [$a, $z]) {
        if ($k !== $s['down'] && !in_array($k, $s['lines'], true) && (in_array($a, $s['live'], true) || in_array($z, $s['live'], true)) && $k !== 'dc') {
            $out[$k] = ['kind' => 'line'];
        }
    }
    if (!$s['tie'] && in_array('d', $s['live'], true)) {
        $out['dc'] = ['kind' => 'line'];
    }
    return $out + ['wait' => ['kind' => 'wait']];
}

/** One move. [the state, ['tone', 'key' => which words, 'about' => name]] or [state, null] when there is no such move. $rnd draws the needle when there is one. */
function black_move(array $s, string $key, callable $rnd): array
{
    $ways = black_ways($s);
    if ($s['over'] || !isset($ways[$key])) {
        return [$s, null];
    }
    $say = ['tone' => 'info', 'key' => 'wait', 'about' => ''];
    $drop = function (array &$s): void {                               // everything goes
        $s['live'] = ['q'];
        $s['lines'] = $s['on'] = $s['sets'] = [];
        $s['own'] = -1;
        $s['tie'] = false;
        $s['dial'] = null;
        $s['falls']++;
    };
    [$bite] = black_bite($s);
    if ($ways[$key]['kind'] === 'block') {
        $b = MCC_BLACK_BLOCKS[$key];
        $want = $s['size'][$key][1];
        $say['about'] = $b[1];
        $say['mw'] = $want;
        if ($want > $bite * 1.45 || black_load($s) + $want > black_room($s) * 1.15) {
            $drop($s);
            $say = ['tone' => 'lose', 'key' => 'fall'] + $say;
        } elseif ($want > $bite || black_load($s) + $want > black_room($s)) {
            $s['bangs']++;
            $say = ['tone' => 'lose', 'key' => 'off'] + $say;
        } else {
            $s['on'][] = $key;
            if (!isset($s['first'][$key])) {
                $s['first'][$key] = $s['t'];
            }
            if ($key === 'own') {
                $s['own'] = $s['t'];
                $s['sets'] = [$s['t'] + 3, $s['t'] + 6];
            }
            $say = ['tone' => 'win', 'key' => isset(MCC_BLACK_BLOCKS[$key]) && $b[5] > 0 ? 'saved' : ($key === 'own' ? 'own' : 'on')] + $say;
        }
    } elseif ($ways[$key]['kind'] === 'line') {
        [$a, $z, $wants] = MCC_BLACK_LINES[$key];
        $new = in_array($a, $s['live'], true) ? $z : $a;
        $say['about'] = MCC_BLACK_PLACES[$new][0];
        if (black_load($s) < $wants) {
            $s['bangs']++;
            $say = ['tone' => 'lose', 'key' => 'rise'] + $say;
        } elseif ($key === 'dc') {
            $s['dial'] = black_dials($rnd);
            $say['key'] = 'dial';
        } else {
            $s['lines'][] = $key;
            $s['live'] = array_values(array_unique([...$s['live'], $new]));
            $say = ['tone' => 'win', 'key' => 'line'] + $say;
        }
    } elseif ($ways[$key]['kind'] === 'dial') {
        $d = $s['dial'][(int)substr($key, 4)];
        $s['dial'] = null;
        if ($d[2]) {
            $s['tie'] = true;
            $s['lines'][] = 'dc';
            $s['live'][] = 'c';
            $say = ['tone' => 'win', 'key' => 'tie', 'about' => 'The counties'];
        } else {
            $s['bangs']++;
            $s['bangs']++;
            $say = ['tone' => 'lose', 'key' => 'clash', 'about' => 'The counties'];
        }
    }
    $s['t']++;
    // a set with nothing to push against
    foreach ($s['sets'] as $i => $at) {
        if ($s['t'] === $at + 2 && black_load($s) < 70 * ($i + 1)) {
            $s['sets'][$i] = $s['t'] + 3;
            $say['idle'] = true;
        }
        if ($s['t'] === $at) {
            $say['set'] = $i + 1;
        }
    }
    foreach ($s['tank'] as $k => $moves) {
        if (!in_array($k, $s['on'], true) && !in_array($k, $s['missed'], true) && $s['t'] >= $moves + (isset($s['first'][$k]) ? 5 : 0)) {
            $s['missed'][] = $k;
            $say['dry'] = $k;
        }
    }
    foreach ($s['on'] as $k) {
        $s['lit'] += MCC_BLACK_BLOCKS[$k][4];
    }
    if ($s['t'] >= $s['steps'] || count($s['on']) === count(MCC_BLACK_BLOCKS)) {
        $left = $s['steps'] - $s['t'];
        $s['lit'] += $left * array_sum(array_map(fn (string $k): int => MCC_BLACK_BLOCKS[$k][4], $s['on']));
        $s['over'] = true;
    }
    return [$s, $say];
}

/** Three moments to close the breaker: [degrees from twelve, which way and how fast the needle goes, whether it is the right one]. Only the picture goes to the page. */
function black_dials(callable $rnd): array
{
    $out = [[-12 - $rnd(0, 6), 1, true], [$rnd(150, 200), 1, false], [-10 + $rnd(0, 18), $rnd(0, 1) ? 5 : -4, false]];
    for ($i = 2; $i > 0; $i--) {
        $j = $rnd(0, $i);
        [$out[$i], $out[$j]] = [$out[$j], $out[$i]];
    }
    return $out;
}

/** The first line to make live on the shortest way to a place, or '' when it is live or cannot be reached. */
function black_way(array $s, string $to): string
{
    $seen = array_fill_keys($s['live'], '');
    $next = $s['live'];
    while ($next && !isset($seen[$to])) {
        $at = array_shift($next);
        foreach (MCC_BLACK_LINES as $k => [$a, $z, $wants]) {
            $other = $a === $at ? $z : ($z === $at ? $a : '');
            if ($other !== '' && $wants === 0 && $k !== $s['down'] && !isset($seen[$other])) {
                $seen[$other] = $seen[$at] === '' ? $k : $seen[$at];
                $next[] = $other;
            }
        }
    }
    return $seen[$to] ?? '';
}

/** What the machine in the corner would do next: whoever is short of diesel, then power for Gallows Road, then whatever fits. */
function black_machine(array $s): string
{
    if ($s['dial'] !== null) {
        return 'dial' . array_search(true, array_column($s['dial'], 2), true);
    }
    $ways = black_ways($s);
    [$bite] = black_bite($s);
    $fits = fn (string $k): bool => isset($ways[$k]) && $s['size'][$k][1] <= $bite && black_load($s) + $s['size'][$k][1] <= black_room($s);
    foreach (['hosp', 'own', 'water', 'phone'] as $k) {
        if ($fits($k)) {
            return $k;
        }
        if (!in_array($k, $s['on'], true) && ($line = black_way($s, MCC_BLACK_BLOCKS[$k][0])) !== '') {
            return $line;
        }
    }
    if (black_load($s) >= 90 && isset($ways['hf'])) {
        return 'hf';
    }
    $blocks = array_filter(['pumps', 'south', 'dock', 'north', 'hill', 'shops', 'trams', 'cold'], $fits);
    if ($blocks) {
        return array_values($blocks)[0];
    }
    if (($line = black_way($s, 'd')) !== '') {
        return $line;
    }
    return black_load($s) >= 150 && isset($ways['dc']) ? 'dc' : 'wait';
}

function black_par(array $s): array
{
    $rnd = fn (int $a, int $b): int => $a;
    while (!$s['over']) {
        [$s] = black_move($s, black_machine($s), $rnd);
    }
    return $s;
}

/** What a black start came to. $par is the home-moves the machine lit. */
function black_score(array $s, float $par): array
{
    $of = array_keys($s['tank']);
    $kept = count($of) - count($s['missed']);
    $lit = min(1.0, $s['lit'] / max(1.0, $par));
    $parts = ['kept' => 40 * $kept / count($of), 'homes' => 45 * $lit, 'calm' => max(0, 15 - 5 * $s['bangs'] - 15 * $s['falls'])];
    return ['score' => (int)round(max(0, array_sum($parts) - 12 * $s['falls'])), 'parts' => array_map(fn (float $v): int => (int)round($v), $parts), 'kept' => $kept, 'of' => count($of), 'homes' => array_sum(array_map(fn (string $k): int => MCC_BLACK_BLOCKS[$k][4], $s['on'])), 'black' => $s['on'] === []];
}
