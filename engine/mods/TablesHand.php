<?php
declare(strict_types=1);

/**
 * LMCodes: the rules of a hand at the card rooms. Nothing here touches the database or the clock; engine/mods/Tables.php does.
 *
 * A table is two things. $s is what everybody may know: who sits where, their chips, the bets, the board. $x is what nobody
 * may: the rest of the deck and the cards in each hand. They are stored apart and only two functions carry anything from $x
 * to $s: tables_street() (the board) and tables_award() (hands that have to be shown). tables_view() in TablesView.php adds
 * a player's own two cards, and that is everything the browser is ever sent.
 *
 * Cards are numbered as in the Back Room: 0 to 51, thirteen of each suit from the ace up.
 *
 * The rules, where houses differ:
 *   - the big blind moves one seat every hand and nobody misses it. The small blind and the button follow it, and stay on an
 *     empty chair if that is where they fall (a "dead" button). With two players the button is the small blind;
 *   - a raise is at least as big as the last one. An all-in for less does not let somebody who has already acted raise again,
 *     unless such all-ins add up to a full raise;
 *   - a bet nobody can match comes back. Pots are split to the dollar, and the odd dollars go to the first winner on the
 *     button's left;
 *   - when nobody can bet any more, the hands still in are turned over before the rest of the board;
 *   - at a showdown the last to bet on the river shows first, and a beaten hand may be thrown away unseen;
 *   - the house takes its share only from pots that saw a flop, and only from money that was called.
 */
const MCC_TABLE_SEATS = 6;
const MCC_TABLE_NAMES = ['High card', 'A pair', 'Two pair', 'Three of a kind', 'Straight', 'Flush', 'Full house', 'Four of a kind', 'Straight flush'];
const MCC_TABLE_WORDS = [2 => ['two', 'twos'], ['three', 'threes'], ['four', 'fours'], ['five', 'fives'], ['six', 'sixes'], ['seven', 'sevens'], ['eight', 'eights'], ['nine', 'nines'], ['ten', 'tens'], ['jack', 'jacks'], ['queen', 'queens'], ['king', 'kings'], ['ace', 'aces']];

/** What five to seven cards are worth. A higher number is a better hand; equal numbers tie. */
function tables_rank(array $cards): int
{
    $count = array_fill(0, 15, 0);
    $suits = [0, 0, 0, 0];
    $all = 0;
    foreach ($cards as $c) {
        $r = $c % 13;
        $r = $r === 0 ? 14 : $r + 1;
        $count[$r]++;
        $all |= 1 << $r;
        $suits[intdiv($c, 13)] |= 1 << $r;
    }
    $run = function (int $mask): int {                        // the top card of a straight in this mask, or 0
        for ($r = 14; $r >= 6; $r--) {
            if ((($mask >> ($r - 4)) & 31) === 31) {
                return $r;
            }
        }
        return ($mask & 16444) === 16444 ? 5 : 0;             // ace to five: 2, 3, 4, 5 and the ace
    };
    $top = function (int $mask, int $n): int {                // the $n highest, four bits each
        $v = 0;
        for ($r = 14; $r >= 2 && $n > 0; $r--) {
            if ($mask & (1 << $r)) {
                $v = ($v << 4) | $r;
                $n--;
            }
        }
        return $v << (4 * $n);
    };
    $flush = 0;
    foreach ($suits as $m) {
        $n = 0;
        for ($b = $m; $b; $b &= $b - 1) {
            $n++;
        }
        if ($n >= 5) {
            $flush = $m;
        }
    }
    if ($flush && ($h = $run($flush))) {
        return (8 << 20) | ($h << 16);
    }
    $four = $three = 0;
    $pairs = [];
    for ($r = 14; $r >= 2; $r--) {
        if ($count[$r] === 4) {
            $four = $four ?: $r;
        } elseif ($count[$r] === 3 && !$three) {
            $three = $r;
        } elseif ($count[$r] >= 2) {
            $pairs[] = $r;
        }
    }
    if ($four) {
        return (7 << 20) | ($four << 16) | ($top($all & ~(1 << $four), 1) << 12);
    }
    if ($three && $pairs) {
        return (6 << 20) | ($three << 16) | ($pairs[0] << 12);
    }
    if ($flush) {
        return (5 << 20) | $top($flush, 5);
    }
    if ($h = $run($all)) {
        return (4 << 20) | ($h << 16);
    }
    if ($three) {
        return (3 << 20) | ($three << 16) | ($top($all & ~(1 << $three), 2) << 8);
    }
    if (count($pairs) > 1) {
        return (2 << 20) | ($pairs[0] << 16) | ($pairs[1] << 12) | ($top($all & ~(1 << $pairs[0]) & ~(1 << $pairs[1]), 1) << 8);
    }
    if ($pairs) {
        return (1 << 20) | ($pairs[0] << 16) | ($top($all & ~(1 << $pairs[0]), 3) << 4);
    }
    return $top($all, 5);
}

/** A hand in words: "full house, nines over fours". */
function tables_hand_name(int $rank): string
{
    $k = $rank >> 20;
    $a = MCC_TABLE_WORDS[($rank >> 16) & 15] ?? ['', ''];
    $b = MCC_TABLE_WORDS[($rank >> 12) & 15] ?? ['', ''];
    return match ($k) {
        8 => $a[0] === 'ace' ? 'a royal flush' : "a straight flush to the {$a[0]}",
        7 => "four {$a[1]}",
        6 => "a full house, {$a[1]} over {$b[1]}",
        5 => "a flush, {$a[0]} high",
        4 => "a straight to the {$a[0]}",
        3 => "three {$a[1]}",
        2 => "two pair, {$a[1]} and {$b[1]}",
        1 => "a pair of {$a[1]}",
        default => "{$a[0]} high",
    };
}

// ---- the seats -------------------------------------------------------------------------------------------------------

/** A chair with somebody in it. $k is 'u' for a player and 'r' for one of the house's regulars. */
function tables_chair(string $k, int $id, string $name, int $chips): array
{
    return ['k' => $k, 'id' => $id, 'name' => $name, 'chips' => $chips, 'in' => 0, 'fold' => 0, 'bet' => 0, 'put' => 0, 'acted' => 0, 'seen' => 0, 'away' => 0, 'late' => 0, 'gone' => 0, 'owes' => 1,
        'did' => '', 'did_n' => 0, 'did_at' => 0, 'say' => '', 'say_at' => 0, 'since' => 0, 'from' => 0, 'crew' => '', 'read' => [50, 30]];
}

function tables_blank(int $sb, int $bb): array
{
    return ['seats' => array_fill(0, MCC_TABLE_SEATS, null), 'hand' => 0, 'step' => 1, 'sb' => $sb, 'bb' => $bb, 'btn' => -1, 'sbs' => -1, 'bbs' => -1, 'street' => 'idle', 'board' => [], 'board_at' => [],
        'turn' => -1, 'tn' => 0, 'to' => 0, 'raise' => $bb, 'agg' => -1, 'run' => 0, 'show' => [], 'end' => null, 'next' => '', 'dealt_at' => 0, 'began' => 0, 'rake' => 0, 'log' => []];
}

/** The next chair round the table after $from for which $ok holds, or -1. */
function tables_after(array $s, int $from, callable $ok): int
{
    for ($i = 1; $i <= MCC_TABLE_SEATS; $i++) {
        $n = ($from + $i + MCC_TABLE_SEATS) % MCC_TABLE_SEATS;
        if ($s['seats'][$n] !== null && $ok($s['seats'][$n], $n)) {
            return $n;
        }
    }
    return -1;
}

/** Chairs still in the hand, folded ones left out. */
function tables_live(array $s): array
{
    return array_keys(array_filter($s['seats'], fn ($p): bool => $p !== null && $p['in'] && !$p['fold']));
}

function tables_pot(array $s): int
{
    return array_sum(array_map(fn ($p): int => $p === null ? 0 : $p['put'], $s['seats']));
}

/** Put chips in, up to what the chair has. */
function tables_put(array &$s, int $n, int $amount): int
{
    $amount = min($amount, $s['seats'][$n]['chips']);
    $s['seats'][$n]['chips'] -= $amount;
    $s['seats'][$n]['bet'] += $amount;
    $s['seats'][$n]['put'] += $amount;
    return $amount;
}

function tables_did(array &$s, int $n, string $what, int $amount = 0): void
{
    $s['seats'][$n]['did'] = $what;
    $s['seats'][$n]['did_n'] = $amount;
    $s['seats'][$n]['did_at'] = $s['step'];
    $s['log'][] = [$s['street'], $n, $what, $amount];
}

// ---- a hand ----------------------------------------------------------------------------------------------------------

/**
 * Deal a hand to these chairs (two or more, all with chips) off this deck. Whatever was on the table is cleared.
 */
function tables_deal(array &$s, array &$x, array $who, array $deck): void
{
    $s['step']++;
    $s['hand']++;
    foreach ($s['seats'] as $n => &$p) {
        if ($p !== null) {
            $p = ['in' => in_array($n, $who, true) ? 1 : 0, 'fold' => 0, 'bet' => 0, 'put' => 0, 'acted' => 0, 'seen' => 0, 'did' => '', 'did_n' => 0, 'from' => $p['chips']] + $p;
        }
    }
    unset($p);
    $s = ['board' => [], 'board_at' => [], 'show' => [], 'end' => null, 'run' => 0, 'agg' => -1, 'street' => 0, 'to' => $s['bb'], 'raise' => $s['bb'], 'rake' => 0, 'log' => [], 'dealt_at' => $s['step']] + $s;
    $in = fn (array $p): bool => $p['in'] === 1;

    // the big blind moves to the next chair; the small blind and the button follow, to an empty chair if need be
    $first = $s['bbs'] < 0;
    if ($first) {                                              // the first hand: draw for the button
        $s['btn'] = $who[random_int(0, count($who) - 1)];
        $s['sbs'] = count($who) === 2 ? $s['btn'] : tables_after($s, $s['btn'], $in);
        $s['bbs'] = tables_after($s, $s['sbs'], $in);
    } else {
        [$sb, $bb] = [$s['sbs'], $s['bbs']];
        $s['bbs'] = tables_after($s, $bb, $in);
        if (count($who) === 2) {
            $s['btn'] = $s['sbs'] = tables_after($s, $s['bbs'], $in);
        } else {
            $s['sbs'] = $bb;
            $s['btn'] = $sb;
            if ($s['btn'] === $s['bbs'] || $s['btn'] === $s['sbs'] || $s['btn'] < 0) {        // two players became three: the button is whoever acts last
                for ($i = 1; $i <= MCC_TABLE_SEATS; $i++) {
                    $n = ($s['sbs'] - $i + MCC_TABLE_SEATS) % MCC_TABLE_SEATS;
                    if ($n !== $s['bbs'] && ($s['seats'][$n]['in'] ?? 0) === 1) {
                        $s['btn'] = $n;
                        break;
                    }
                }
            }
        }
    }
    foreach ($who as $n) {
        $owes = $s['seats'][$n]['owes'];
        $s['seats'][$n]['owes'] = 0;
        if ($n === $s['bbs'] || ($owes && !$first)) {   // somebody who has just sat down pays the big blind to be dealt in
            tables_did($s, $n, 'blind', tables_put($s, $n, $s['bb']));
        } elseif ($n === $s['sbs']) {
            tables_did($s, $n, 'blind', tables_put($s, $n, $s['sb']));
        }
    }
    $x = ['deck' => $deck, 'hole' => []];
    for ($round = 0, $from = $s['btn']; $round < 2; $round++) {
        for ($i = 1; $i <= MCC_TABLE_SEATS; $i++) {
            $n = ($from + $i) % MCC_TABLE_SEATS;
            if (($s['seats'][$n]['in'] ?? 0) === 1) {
                $x['hole'][$n][] = array_shift($x['deck']);
            }
        }
    }
    $s['turn'] = $s['bbs'];
    tables_turn($s);
}

/** What the chair may do now: ['to_call', 'call' => what calling costs, 'min' and 'max' => the total a raise may go to, or 0]. */
function tables_legal(array $s, int $n): array
{
    $p = $s['seats'][$n];
    $owe = max(0, $s['to'] - $p['bet']);
    $most = $p['bet'] + $p['chips'];
    $others = array_filter(tables_live($s), fn (int $i): bool => $i !== $n && $s['seats'][$i]['chips'] > 0);
    $open = !$p['acted'] || $s['to'] - $p['seen'] >= $s['raise'];
    $can = $most > $s['to'] && $others && $open;
    return ['to_call' => $owe, 'call' => min($owe, $p['chips']), 'min' => $can ? min($most, $s['to'] + $s['raise']) : 0, 'max' => $can ? $most : 0];
}

/** fold, check, call, or raise to a total of $to. Null when it was done, or why not. Betting is a raise from nothing. */
function tables_act(array &$s, int $n, string $do, int $to = 0): ?string
{
    if ($s['turn'] !== $n || $n < 0) {
        return 'It is not your turn.';
    }
    $l = tables_legal($s, $n);
    $p = &$s['seats'][$n];
    if ($do === 'check' && $l['to_call'] > 0) {
        return 'There is a bet to you. Call, raise or fold.';
    }
    if ($do === 'raise') {
        if ($l['max'] === 0) {
            return 'You cannot raise here.';
        }
        if ($to < $l['min'] || $to > $l['max']) {
            return $l['min'] === $l['max'] ? 'The only raise you can make is all of it.' : 'A raise here is between ' . number_format($l['min']) . ' and ' . number_format($l['max']) . '.';
        }
    } elseif (!in_array($do, ['fold', 'check', 'call'], true)) {
        return 'That is not a move.';
    }
    $s['step']++;
    if ($do === 'fold') {
        $p['fold'] = 1;
        tables_did($s, $n, 'fold');
    } elseif ($do === 'raise') {
        $first = $s['to'] === 0;
        $by = $to - $s['to'];
        tables_put($s, $n, $to - $p['bet']);
        $s['raise'] = max($s['raise'], $by);                   // a short all-in leaves the size of a full raise as it was
        $s['to'] = $to;
        $s['agg'] = $n;
        tables_did($s, $n, $p['chips'] === 0 ? 'allin' : ($first ? 'bet' : 'raise'), $to);
    } elseif ($l['to_call'] === 0) {
        tables_did($s, $n, 'check');
    } else {
        tables_put($s, $n, $l['call']);
        tables_did($s, $n, $p['chips'] === 0 ? 'allin' : 'call', $p['bet']);
    }
    $p['acted'] = 1;
    $p['seen'] = $s['to'];
    unset($p);
    tables_turn($s);
    return null;
}

/** Fold a hand out of its turn, for somebody who gets up. Not for a player who is all in: their cards play to the end. */
function tables_quit(array &$s, int $n): void
{
    $s['step']++;
    $s['seats'][$n]['fold'] = 1;
    tables_did($s, $n, 'fold');
    if ($s['turn'] === $n || count(tables_live($s)) === 1) {
        tables_turn($s);
    }
}

/** After a move: whose turn it is, or what comes next ('street' for more cards, 'show' for the end). */
function tables_turn(array &$s): void
{
    $live = tables_live($s);
    $due = fn (array $p, int $n): bool => $p['in'] && !$p['fold'] && $p['chips'] > 0 && (!$p['acted'] || $p['bet'] < $s['to']);
    $n = count($live) > 1 ? tables_after($s, $s['turn'], $due) : -1;
    if ($n >= 0 && $s['seats'][$n]['bet'] >= $s['to'] && count(array_filter($live, fn (int $i): bool => $s['seats'][$i]['chips'] > 0)) === 1) {
        $n = -1;                                               // everybody else is all in, and there is nothing to call
    }
    $s['tn']++;
    $s['turn'] = $n;
    if ($n >= 0) {
        $s['next'] = 'act';
        return;
    }
    // the betting is over: anything nobody matched goes back
    $puts = [];
    foreach ($s['seats'] as $i => $p) {
        if ($p !== null && $p['put'] > 0) {
            $puts[$i] = $p['put'];
        }
    }
    arsort($puts);
    $top = array_key_first($puts);
    $extra = $top === null ? 0 : $puts[$top] - (array_values($puts)[1] ?? 0);
    if ($extra > 0 && !$s['seats'][$top]['fold']) {
        $s['seats'][$top]['chips'] += $extra;
        $s['seats'][$top]['put'] -= $extra;
        $s['seats'][$top]['bet'] = max(0, $s['seats'][$top]['bet'] - $extra);
        $s['log'][] = [$s['street'], $top, 'back', $extra];
    }
    $s['run'] = count($live) > 1 && count(array_filter($live, fn (int $i): bool => $s['seats'][$i]['chips'] > 0)) <= 1 ? 1 : 0;
    $s['next'] = count($live) > 1 && $s['street'] < 3 ? 'street' : 'show';
}

/** The next cards on the board, and a new round of betting if anybody can bet. */
function tables_street(array &$s, array &$x): void
{
    $s['step']++;
    if ($s['run']) {
        foreach (tables_live($s) as $n) {                      // no more betting: these hands lie open
            $s['show'][$n] ??= $x['hole'][$n];
        }
    }
    array_shift($x['deck']);                                   // one card burnt, as the house does it
    for ($i = $s['street'] === 0 ? 3 : 1; $i > 0; $i--) {
        $s['board'][] = array_shift($x['deck']);
        $s['board_at'][] = $s['step'];
    }
    $s['street']++;
    $s['to'] = 0;
    $s['raise'] = $s['bb'];
    $s['agg'] = -1;
    foreach ($s['seats'] as &$p) {
        if ($p !== null) {
            $p = ['bet' => 0, 'acted' => 0, 'seen' => 0, 'did' => $p['fold'] || ($p['in'] && $p['chips'] === 0) ? $p['did'] : ''] + $p;
        }
    }
    unset($p);
    if ($s['run']) {
        $s['next'] = $s['street'] < 3 ? 'street' : 'show';
        return;
    }
    $s['turn'] = $s['btn'];
    tables_turn($s);
}

/** The pots, main one first: [['sum' => 300, 'who' => [chairs that can win it], 'from' => [chair => what it paid]], ...]. */
function tables_pots(array $s): array
{
    $live = [];
    foreach (tables_live($s) as $n) {
        $live[$n] = $s['seats'][$n]['put'];
    }
    $levels = array_values(array_unique(array_filter($live)));
    sort($levels);
    $levels = $levels ?: ($live ? [0] : []);                   // whoever is left had nothing in yet: all that the others put in is theirs
    $pots = [];
    $was = 0;
    foreach ($levels as $i => $level) {
        $cap = $i === count($levels) - 1 ? PHP_INT_MAX : $level;           // chips a folded player left above every live bet belong to the last pot
        $pot = ['sum' => 0, 'who' => array_keys(array_filter($live, fn (int $v): bool => $v >= $level)), 'from' => []];
        foreach ($s['seats'] as $n => $p) {
            $part = $p === null ? 0 : min($p['put'], $cap) - min($p['put'], $was);
            if ($part > 0) {
                $pot['sum'] += $part;
                $pot['from'][$n] = $part;
            }
        }
        $pots[] = $pot;
        $was = $level;
    }
    return $pots;
}

/**
 * End the hand: show what has to be shown and pay the pots. $rake is [percent, the most].
 * $s['end'] = ['pots' => [['sum', 'win' => [chair => amount]]], 'won' => [chair => amount], 'name' => [chair => words], 'rank' => [chair => number],
 *              'flow' => [[from chair, to chair, amount], ...], 'how' => 'show' or 'fold'].
 */
function tables_award(array &$s, array $x, array $rake): void
{
    $s['step']++;
    $live = tables_live($s);
    $end = ['pots' => [], 'won' => [], 'name' => [], 'rank' => [], 'flow' => [], 'how' => count($live) > 1 ? 'show' : 'fold'];
    $rank = [];
    if (count($live) > 1) {
        foreach ($live as $n) {
            $rank[$n] = tables_rank([...$x['hole'][$n], ...$s['board']]);
        }
        // the last to bet on the river shows first, or whoever is first on the button's left; then round the table
        $order = [];
        $at = $s['agg'] >= 0 && in_array($s['agg'], $live, true) ? $s['agg'] - 1 : $s['btn'];
        for ($i = 1; $i <= MCC_TABLE_SEATS; $i++) {
            $n = ($at + $i + MCC_TABLE_SEATS) % MCC_TABLE_SEATS;
            if (in_array($n, $live, true)) {
                $order[] = $n;
            }
        }
        $pots = tables_pots($s);
        foreach ($order as $n) {
            $must = $s['run'] === 1;
            foreach ($pots as $pot) {                          // it has to be shown only if it could still win one of the pots it is in for
                $best = max([0, ...array_map(fn (int $i): int => isset($s['show'][$i]) ? $rank[$i] : 0, $pot['who'])]);
                $must = $must || (in_array($n, $pot['who'], true) && $rank[$n] >= $best);
            }
            if ($must) {
                $s['show'][$n] ??= $x['hole'][$n];
                $end['name'][$n] = tables_hand_name($rank[$n]);
                $end['rank'][$n] = $rank[$n];
            } else {
                tables_did($s, $n, 'muck');
            }
        }
    }
    $left = $s['board'] && $rake[0] > 0 ? $rake[1] : 0;
    foreach (tables_pots($s) as $pot) {
        $cut = min($left, intdiv($pot['sum'] * $rake[0], 100));
        $left -= $cut;
        $s['rake'] += $cut;
        $best = count($live) > 1 ? max(array_map(fn (int $n): int => $rank[$n], $pot['who'])) : 0;
        $win = count($live) > 1 ? array_values(array_filter($pot['who'], fn (int $n): bool => $rank[$n] === $best)) : $live;
        usort($win, fn (int $a, int $b): int => (($a - $s['btn'] + 5) % MCC_TABLE_SEATS) <=> (($b - $s['btn'] + 5) % MCC_TABLE_SEATS));       // first on the button's left first
        $sum = $pot['sum'] - $cut;
        $each = intdiv($sum, count($win));
        $odd = $sum % count($win);
        $got = [];
        foreach ($win as $i => $n) {
            $got[$n] = $each + ($i < $odd ? 1 : 0);
            $s['seats'][$n]['chips'] += $got[$n];
            $end['won'][$n] = ($end['won'][$n] ?? 0) + $got[$n];
        }
        foreach ($pot['from'] as $from => $paid) {             // whose money went to whom, for the limits between people
            foreach ($win as $n) {
                if (!in_array($from, $win, true)) {
                    $end['flow'][] = [$from, $n, intdiv($paid, count($win))];
                }
            }
        }
        $end['pots'][] = ['sum' => $sum, 'win' => $got];
    }
    $s['end'] = $end;
    $s['turn'] = -1;
    $s['tn']++;
    $s['street'] = 'over';
    $s['next'] = 'deal';
}
