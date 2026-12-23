<?php
declare(strict_types=1);

/**
 * LMCodes: the Drafting Room by ear. What a night looks like, in words, for whoever cannot see the drawing or finds it small.
 * Everything here is made from two things only: draft_floor(), which anybody may see from the street, and draft_view(), which is what the browser
 * is given anyway. So no sentence can give away a plate, a board or a round that the player has not come across.
 */

/** Which way and how far one square is from another: "8 north and 3 west". */
function draft_off(int $from, int $to): string
{
    $x = $to % MCC_DRAFT_W - $from % MCC_DRAFT_W;
    $y = intdiv($to, MCC_DRAFT_W) - intdiv($from, MCC_DRAFT_W);
    return implode(' and ', array_filter([$y === 0 ? '' : abs($y) . ($y < 0 ? ' north' : ' south'), $x === 0 ? '' : abs($x) . ($x < 0 ? ' west' : ' east')])) ?: 'here';
}

/** What is in a square, as somebody standing by it would say. $view: null before anybody has gone in. */
function draft_thing(string $floor, int $at, ?array $view = null): string
{
    $done = $at < 0 || $view === null ? 0 : (array_column($view['work'], 1, 0)[$at] ?? 0);
    $trap = $view === null ? '' : (array_column($view['traps'], 1, 0)[$at] ?? '');
    return match ($at < 0 ? '#' : $floor[$at]) {
        '#' => 'a wall',
        '=' => 'glass',
        'd' => 'a door',
        'l' => $done >= MCC_DRAFT_PICK ? 'a door, unlocked' : 'a locked door' . ($done > 0 ? ', ' . (MCC_DRAFT_PICK - $done) . ' more to pick it' : ''),
        's' => $view !== null && $view['key'] ? 'a steel door, and you have the key' : 'a steel door',
        'V' => $view !== null && $view['loot'] ? 'the vault, empty' : 'the vault' . ($done > 0 ? ', ' . (MCC_DRAFT_CRACK - $done) . ' more to open it' : ''),
        'K' => $view !== null && $view['key'] ? 'floor' : 'the key',
        'P' => $view !== null && $view['pulled'] ? 'the switch, used' : 'the switch',
        'E' => 'the door you came in by',
        'X' => 'the other way out',
        default => $trap === 't' ? 'a plate that rings' : ($trap === 'b' ? 'a loose board' : 'floor'),
    };
}

/**
 * A look round: ['at' => where you are, 'sides' => what is on each side, 'who' => [a sentence for each guard and camera], 'lies' => [the vault,
 * the doors and whatever else is worth walking to]].
 */
function draft_ear(string $floor, array $v): array
{
    $me = $v['at'];
    $name = fn (int $k): string => ($v['watch'][$k]['k'] === 'g' ? 'guard ' : 'camera ') . (count(array_filter(array_slice($v['watch'], 0, $k), fn (array $w): bool => $w['k'] === $v['watch'][$k]['k'])) + 1);
    $safe = str_contains('EX', $floor[$me]);
    $eyes = function (int $c) use ($v, $name): string {                        // who can see a square as things stand
        $who = array_keys(array_filter($v['watch'], fn (array $w): bool => in_array($c, $w['sees'], true)));
        return implode(' and ', array_map($name, $who));
    };
    $sides = $care = [];
    foreach (MCC_DRAFT_SIDES as $d => $side) {
        $c = draft_next($me, $d);
        $guard = array_values(array_filter(array_keys($v['watch']), fn (int $k): bool => $v['watch'][$k]['k'] === 'g' && $v['watch'][$k]['at'] === $c));
        $thing = $guard ? $name($guard[0]) : draft_thing($floor, $c, $v);
        if ($thing === 'floor') {                                               // as far as it is open, and what stops it
            for ($n = 1, $on = draft_next($c, $d); $on >= 0 && $floor[$on] === '.' && draft_thing($floor, $on, $v) === 'floor'; $on = draft_next($on, $d)) {
                $n++;
            }
            $thing = ($n === 1 ? 'one step of floor' : "{$n} steps of floor") . ', then ' . draft_thing($floor, $on, $v);
        }
        $sides[] = ucfirst($side) . ": {$thing}.";
        if ($c >= 0 && !$guard && !str_contains('#=VP', $floor[$c]) && ($seen = $eyes($c)) !== '') {
            $care[$seen][] = $side;
        }
    }
    foreach ($care as $seen => $where) {
        $last = array_pop($where);
        $sides[] = ucfirst($seen) . ' can see the square to the ' . ($where ? implode(', ', $where) . ' and ' : '') . $last . '.';
    }
    $who = [];
    foreach ($v['watch'] as $k => $w) {
        $say = ucfirst($name($k)) . ' is at ' . draft_square($w['at']) . ', ' . draft_off($me, $w['at']) . ', looking ' . MCC_DRAFT_SIDES[$w['dir']];
        if ($w['k'] === 'c' && $v['dark'] > 0) {
            $say .= ', and blind';
        } elseif ($w['hark'] > 0) {
            $say .= ', listening';
        }
        $say .= !$safe && in_array($me, $w['sees'], true) ? '. It can see you' : '';
        if (isset($w['next'])) {                                                // only for as much of the round as has been watched
            $say .= $w['next'][0] !== $w['at'] ? '. Next it goes to ' . draft_square($w['next'][0]) : ($w['next'][1] !== $w['dir'] ? '. Next it turns ' . MCC_DRAFT_SIDES[$w['next'][1]] : '. Next it stays as it is');
        }
        $who[] = $say . '.';
    }
    $lies = [];
    // the way on foot, with nobody minded: the walls are on the paper
    $shut = array_filter(array_column($v['traps'], 1, 0), fn (string $t): bool => $t === 't');
    $goals = $v['loot'] ? array_values(array_filter([strpos($floor, 'E'), strpos($floor, 'X')], 'is_int')) : [(int)strpos($floor, 'V')];
    $far = draft_far($floor, $goals, $v['key'], array_column($v['work'], 1, 0), $shut);
    $to = $v['loot'] ? 'The nearest way out' : 'The vault';
    if (!isset($far[$me]) && !$v['key'] && str_contains($floor, 'K')) {
        $far = draft_far($floor, [(int)strpos($floor, 'K')], false, array_column($v['work'], 1, 0), $shut);
        $to = 'The key';
    }
    if (isset($far[$me]) && $far[$me] > 0) {
        $best = [999, -1];
        for ($d = 0; $d < 4; $d++) {
            $c = draft_next($me, $d);
            $step = $c >= 0 && isset($far[$c]) ? $far[$c] + ($floor[$c] === 'l' ? max(0, MCC_DRAFT_PICK - (array_column($v['work'], 1, 0)[$c] ?? 0)) : 0) : 999;
            $best = $step < $best[0] ? [$step, $d] : $best;
        }
        $lies[] = $to . ' is ' . $far[$me] . ($far[$me] === 1 ? ' turn' : ' turns') . ' away on foot, starting ' . MCC_DRAFT_SIDES[max(0, $best[1])] . ', if nobody were in the way.';
    }
    $say = ['V' => $v['loot'] ? '' : 'The vault', 'K' => $v['key'] ? '' : 'The key', 'P' => $v['pulled'] ? '' : 'The switch', 'E' => 'The way in, which is a way out,', 'X' => 'The other way out'];
    foreach ($say as $tile => $what) {
        if ($what !== '' && ($c = strpos($floor, $tile)) !== false && $c !== $me) {
            $lies[] = "{$what} is at " . draft_square($c) . ', ' . draft_off($me, $c) . '.';
        }
    }
    foreach ($v['traps'] as [$c, $t]) {
        $lies[] = ($t === 't' ? 'A plate that rings' : 'A loose board') . ' at ' . draft_square($c) . ', ' . draft_off($me, $c) . '.';
    }
    return ['at' => 'You are at ' . draft_square($me) . ', facing ' . MCC_DRAFT_SIDES[$v['dir']] . ($safe ? ', in a street door, where nobody sees you.' : '.'), 'sides' => implode(' ', $sides), 'who' => $who, 'lies' => $lies];
}

/** The drawing's own label during a night: where you are and who is about. */
function draft_ear_label(array $ear): string
{
    return 'The plan. ' . $ear['at'] . ' ' . implode(' ', $ear['who']);
}

/** A building before anybody goes in: how it is laid out, and what is where. */
function draft_ear_plan(string $floor, array $watch, array $traps = []): string
{
    $at = function (string $tile) use ($floor): array {
        return array_map('draft_square', array_keys(array_filter(str_split($floor), fn (string $t): bool => $t === $tile)));
    };
    $say = ['Twelve squares across, A to L from the west, and fourteen down, 1 to 14 from the north.'];
    foreach (['E' => ['The way in is at'], 'V' => ['The vault is at'], 'X' => ['Another way out is at'], 'K' => ['The key is at'], 'P' => ['The switch is at'], 'd' => ['A door at', 'Doors at'], 'l' => ['A locked door at', 'Locked doors at'], 's' => ['A steel door at', 'Steel doors at'], '=' => ['Glass at']] as $tile => $words) {
        $is = $at((string)$tile);
        if ($is) {
            $say[] = (count($is) > 1 ? end($words) : $words[0]) . ' ' . implode(', ', $is) . '.';
        }
    }
    foreach ($watch as $w) {
        $say[] = ($w['k'] === 'g' ? 'A guard' : 'A camera') . ' at ' . draft_square($w['at']) . ', looking ' . MCC_DRAFT_SIDES[$w['dir']] . '.';
    }
    foreach ($traps as [$c, $t]) {
        $say[] = ($t === 't' ? 'A plate that rings' : 'A loose board') . ' at ' . draft_square($c) . '.';
    }
    return implode(' ', $say);
}

/** The look round as HTML, for under the drawing. js/page/vaults-play.js fills the same element again after every step. */
function draft_ear_html(array $ear): string
{
    return '<p>' . e($ear['at']) . ' ' . e($ear['sides']) . '</p><ul>' . implode('', array_map(fn (string $s): string => '<li>' . e($s) . '</li>', [...$ear['who'], ...$ear['lies']])) . '</ul>';
}
