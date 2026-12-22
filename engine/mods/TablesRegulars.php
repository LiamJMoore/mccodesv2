<?php
declare(strict_types=1);

/**
 * LMCodes: the regulars of the card rooms. Twenty named people the computer plays, always marked as such at the table.
 *
 * They play fair. tables_think() is given what any player in that chair could see: the public table and its own two cards.
 * It has no way to ask for more, and tests/v4/tables.py checks that changing every other card changes nothing it does.
 *
 * They are people. Each plays by the six numbers in engine/cards/regulars.php. Losing a big pot puts them on tilt, by their
 * temper, and it wears off in half an hour. They bring money from a purse of their own; when it is empty they stay at home until
 * it fills, a bit each day. They remember every player: what is between them in money, and whether they like them. And each
 * has a tell, in what they say when they bet, for anybody who sits with them long enough to notice.
 */
const MCC_REG_FACE = 900000;               // added to a regular's number to draw their face
const MCC_REG_EXTRA = 100;                 // from this number on: house players without a name, when the regulars are busy
const MCC_REG_PURSE = 6;                   // a full purse, in the biggest buy-ins of their dearest room...
const MCC_REG_INCOME = 1;                  // ...and how many of those come in each day
const MCC_REG_TILT_FADE = 2;               // points of tilt lost a minute
const MCC_REG_SAMPLES = 60;                // boards a regular imagines before a bet; few enough that they misjudge like people
const MCC_REG_KNOW = [25, 90];             // hands together before you know how they play, and before you know their tell
const MCC_REG_SHIFT = 10800;               // seconds before a different four are in

/** Everybody: [1 => ['key', 'name', 'job', 'rooms', 'loose', 'aggr', 'bluff', 'sticky', 'temper', 'honest', 'is', 'tell', 'hello' => [...], ...]]. */
function regulars(): array
{
    return once('card_regulars', function (): array {
        $out = [];
        $n = 0;
        foreach (preg_split('/\R/', (string)require dirname(__DIR__) . '/cards/regulars.php') as $line) {
            if (str_starts_with($line, '@')) {
                [$key, $name, $job, $rooms, $nums] = array_map('trim', explode('|', ltrim($line, '@ ')));
                $out[++$n] = ['key' => $key, 'name' => $name, 'job' => $job, 'rooms' => explode(' ', $rooms)] + array_combine(['loose', 'aggr', 'bluff', 'sticky', 'temper', 'honest'], array_map('intval', explode(' ', $nums)));
            } elseif (preg_match('/^(\w+): (.+)$/', $line, $m)) {
                $out[$n][$m[1]] = in_array($m[1], ['is', 'tell'], true) ? $m[2] : array_map('trim', explode(' | ', $m[2]));
            }
        }
        return $out;
    });
}

/** One of them, or a house player for a number past MCC_REG_EXTRA. */
function regular(int $id): array
{
    return regulars()[$id] ?? ['key' => '', 'name' => 'House player ' . max(1, $id - MCC_REG_EXTRA), 'job' => 'fills a chair', 'rooms' => [], 'loose' => 34, 'aggr' => 45, 'bluff' => 20, 'sticky' => 45, 'temper' => 0, 'honest' => 0,
        'is' => 'Paid by the hour to fill a chair.', 'tell' => ''];
}

/** Something they say, or '' (a house player says nothing). */
function regular_line(int $id, string $kind): string
{
    $lines = regular($id)[$kind] ?? [];
    return $lines ? $lines[random_int(0, count($lines) - 1)] : '';
}

/** Who is in this room at this hour, in order. Worked out from the clock, so everybody sees the same faces and nobody has to be moved about. */
function regulars_tonight(string $room, ?int $now = null): array
{
    $ids = array_keys(array_filter(regulars(), fn (array $p): bool => in_array($room, $p['rooms'], true)));
    $slot = intdiv($now ?? time(), MCC_REG_SHIFT);
    usort($ids, fn (int $a, int $b): int => crc32("{$room}{$slot}-{$a}") <=> crc32("{$room}{$slot}-{$b}"));
    return $ids;
}

/** Their own rows, with the purse filled up and the temper cooled to this moment: [id => ['purse', 'tilt']]. Those never seen before are at rest and full. */
function regulars_state(array $ids, int $now): array
{
    global $db;
    $out = [];
    foreach ($ids as $id) {
        $out[$id] = ['purse' => $id >= MCC_REG_EXTRA ? PHP_INT_MAX : regular_purse($id), 'tilt' => 0];
    }
    if ($ids) {
        foreach ($db->all('SELECT * FROM `v4_table_regulars` WHERE `id` IN (' . implode(', ', array_fill(0, count($ids), '?')) . ')', array_values($ids)) as $r) {
            $full = regular_purse((int)$r['id']);
            $days = max(0, $now - (int)$r['at']) / 86400;
            $out[(int)$r['id']] = ['purse' => (int)min($full, (int)$r['purse'] + $days * $full / MCC_REG_PURSE * MCC_REG_INCOME), 'tilt' => (int)max(0, (int)$r['tilt'] - ($now - (int)$r['at']) / 60 * MCC_REG_TILT_FADE)];
        }
    }
    return $out;
}

/** What a full purse is for them. */
function regular_purse(int $id): int
{
    return MCC_REG_PURSE * max([0, ...array_map(fn (string $r): int => MCC_TABLE_ROOMS[$r]['max'], regular($id)['rooms'])]);
}

/** Money and temper after something happened to them. */
function regular_move(int $id, int $money, int $tilt, int $now): void
{
    global $db;
    if ($id >= MCC_REG_EXTRA || ($money === 0 && $tilt === 0)) {
        return;
    }
    $is = regulars_state([$id], $now)[$id];
    $db->run('INSERT INTO `v4_table_regulars` (`id`, `purse`, `tilt`, `at`) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE `purse` = VALUES(`purse`), `tilt` = VALUES(`tilt`), `at` = VALUES(`at`)',
        [$id, max(0, $is['purse'] + $money), max(0, min(100, $is['tilt'] + $tilt)), $now]);
}

// ---- how they play ---------------------------------------------------------------------------------------------------

function regular_chance(float $percent): bool
{
    return random_int(1, 10000) <= $percent * 100;
}

/** Where two cards stand among all 1,326, as a percent from the best: aces 0.5, seven-two about 98. */
function tables_top(array $two): float
{
    static $below = null;
    $score = function (int $a, int $b): float {                // a rule of thumb: high cards, pairs, suits and closeness
        [$x, $y] = [$a % 13 ?: 13, $b % 13 ?: 13];             // 1 is a deuce, 13 an ace
        [$h, $l] = [max($x, $y), min($x, $y)];
        $v = [9 => 5.0, 10 => 6.0, 11 => 7.0, 12 => 8.0, 13 => 10.0][$h] ?? ($h + 1) / 2;
        if ($h === $l) {
            return max(5.0, $v * 2) + $h / 100;
        }
        $gap = $h - $l - 1;
        $v += intdiv($a, 13) === intdiv($b, 13) ? 2 : 0;
        $v -= [0, 1, 2, 4][$gap] ?? 5;
        return $v + ($gap < 2 && $h < 11 ? 1 : 0) + $h / 100 + $l / 10000;
    };
    if ($below === null) {
        $all = [];
        for ($a = 0; $a < 52; $a++) {
            for ($b = $a + 1; $b < 52; $b++) {
                $k = (string)$score($a, $b);
                $all[$k] = ($all[$k] ?? 0) + 1;
            }
        }
        krsort($all, SORT_NUMERIC);
        $sum = 0;
        foreach ($all as $k => $n) {
            $sum += $n;
            $below[$k] = $sum / 13.26;
        }
    }
    return $below[(string)$score($two[0], $two[1])];
}

/** How often two cards win from here against this many others holding anything, by imagining $times finished boards. */
function tables_odds(array $mine, array $board, int $others, int $times = MCC_REG_SAMPLES): float
{
    $rest = array_values(array_diff(range(0, 51), $mine, $board));
    $top = count($rest) - 1;
    $need = 5 - count($board);
    $won = 0.0;
    for ($t = 0; $t < $times; $t++) {
        for ($i = 0, $n = $need + 2 * $others; $i < $n; $i++) {
            $j = random_int($i, $top);
            [$rest[$i], $rest[$j]] = [$rest[$j], $rest[$i]];
        }
        $full = [...$board, ...array_slice($rest, 0, $need)];
        $me = tables_rank([...$mine, ...$full]);
        $best = 0;
        for ($o = 0; $o < $others; $o++) {
            $best = max($best, tables_rank([$rest[$need + 2 * $o], $rest[$need + 2 * $o + 1], ...$full]));
        }
        $won += $me > $best ? 1 : ($me === $best ? .5 : 0);
    }
    return $won / $times;
}

/**
 * What the regular in chair $n does: ['do' => fold, check, call or raise, 'to' => total, 'mood' => 'strong', 'weak' or ''].
 * $s is the public table, $mine their own two cards, $who how they play, $tilt how badly they are taking it.
 */
function tables_think(array $s, int $n, array $mine, array $who, int $tilt = 0): array
{
    $l = tables_legal($s, $n);
    $me = $s['seats'][$n];
    $live = array_values(array_filter(tables_live($s), fn (int $i): bool => $i !== $n));
    $pot = tables_pot($s);
    $bb = $s['bb'];
    $dealt = count(array_filter($s['seats'], fn ($p): bool => $p !== null && $p['in']));
    $loose = min(92, $who['loose'] + $tilt * .35 + (6 - $dealt) * 7);
    $aggr = min(95, $who['aggr'] + $tilt * .4);
    $bluff = min(80, $who['bluff'] + $tilt * .3);
    // the people still in, as this regular has seen them play: how many hands they enter and how often they give up to a bet
    $reads = array_map(fn (int $i): array => $s['seats'][$i]['read'], $live);
    $gives = $reads ? array_sum(array_column($reads, 0)) / count($reads) : 50;
    $wild = $reads ? array_sum(array_column($reads, 1)) / count($reads) : 30;
    $bluff *= .5 + $gives / 100;
    $size = function (float $share) use ($s, $l, $pot, $bb): int {               // a bet of this share of the pot, in tidy chips
        $to = $s['to'] + (int)round(($pot + $l['to_call']) * $share);
        $unit = max(1, intdiv($bb, 2));
        $to = max($l['min'], intdiv($to + $unit - 1, $unit) * $unit);
        return $to * 1.35 >= $l['max'] ? $l['max'] : $to;                       // no sense leaving a few chips behind
    };
    $pass = $l['to_call'] === 0 ? 'check' : 'fold';
    $may = $l['max'] > 0;

    if ($s['street'] === 0) {
        $top = tables_top($mine);
        $deep = ($me['chips'] + $me['bet']) / $bb;
        $behind = count(array_filter($live, fn (int $i): bool => !$s['seats'][$i]['acted'] && $s['seats'][$i]['chips'] > 0));
        $raised = $s['to'] > $bb;
        if ($deep <= 12) {                                     // few chips: all of it or nothing
            $jam = 10 + (12 - $deep) * 2.6 + $loose * .22 + ($behind < 3 ? 8 : 0);
            if ($raised) {
                $jam = max($jam * .62, $l['to_call'] / max(1, $pot + $l['to_call']) < .25 ? 60 : 0);
            }
            if ($top <= $jam) {
                return ['do' => $may ? 'raise' : 'call', 'to' => $l['max'], 'mood' => $top < 8 ? 'strong' : ''];
            }
            return ['do' => $pass, 'to' => 0, 'mood' => ''];
        }
        if (!$raised) {
            $enter = $loose * (.62 + .5 * (1 - $behind / 6));
            if ($top <= $enter && $may && (regular_chance(30 + $aggr * .8) || $top < 5)) {
                $in = count(array_filter($live, fn (int $i): bool => $s['seats'][$i]['did'] === 'call'));
                return ['do' => 'raise', 'to' => min($l['max'], max($l['min'], (int)round($bb * (random_int(22, 32) / 10 + $in)))), 'mood' => $top < 4 ? 'strong' : ''];
            }
            if ($top <= $enter * 1.15 || $l['to_call'] === 0 || ($me['bet'] > 0 && $top < 70)) {
                return ['do' => $l['to_call'] === 0 ? 'check' : 'call', 'to' => 0, 'mood' => ''];
            }
            if ($behind <= 2 && $may && regular_chance($bluff * .5)) {
                return ['do' => 'raise', 'to' => min($l['max'], (int)round($bb * 2.5)), 'mood' => 'weak'];
            }
            return ['do' => $pass, 'to' => 0, 'mood' => ''];
        }
        $cost = $l['to_call'] / $bb;
        $steep = 1 + log(max(1, $s['to'] / $bb), 2) * .42;      // the more it costs, the better the cards have to be
        $call = ($loose * .8 + $who['sticky'] * .12 + ($wild - 30) * .15) / $steep + ($me['bet'] >= $bb ? 6 : 0);
        $price = $l['to_call'] / max(1, $pot + $l['to_call']);
        if ($cost > 25) {
            $call *= .5;                                       // most of a stack before the flop is for the best hands
        } elseif ($price < .2) {
            $call *= 1.5;
        }
        $again = (2 + $aggr * .06) / max(1, ($steep - .4) ** 1.6);
        if ($may && ($top <= $again || ($cost < 5 && regular_chance($bluff * .07)))) {
            return ['do' => 'raise', 'to' => $size(random_int(70, 95) / 100), 'mood' => $top <= $again ? 'strong' : 'weak'];
        }
        return ['do' => $top <= $call ? 'call' : $pass, 'to' => 0, 'mood' => ''];
    }

    // after the flop: the chance of winning against two unknown cards each, marked down for every bet, since people bet for reasons
    $raises = count(array_filter($s['log'], fn (array $e): bool => $e[1] !== $n && in_array($e[2], ['bet', 'raise', 'allin'], true)));
    $now = count(array_filter($s['log'], fn (array $e): bool => $e[1] !== $n && $e[0] === $s['street'] && in_array($e[2], ['bet', 'raise', 'allin'], true)));
    $win = tables_odds($mine, $s['board'], min(3, max(1, count($live))));
    $big = min(1.5, $l['call'] / max(1, $pot - $l['call']));       // how big the bet is beside the pot it was made into
    $deep = min(1, $l['call'] / (40 * $bb));                       // and how much of an evening it is
    $win -= min(.42, $raises * .04 + $now * .05 + $big * .09 + $deep * .16) * (1.25 - $wild / 100) * ($win < .93 ? 1 : .35);
    if ($l['to_call'] === 0) {
        $want = .6 - $aggr / 900 - (count($live) === 1 ? .04 : 0);
        if ($may && $win > $want && regular_chance(38 + $aggr * .6)) {
            return ['do' => 'raise', 'to' => $size(random_int(40, 80) / 100), 'mood' => $win > .78 ? 'strong' : ''];
        }
        if ($may && $win < .38 && count($live) < 3 && regular_chance($bluff * ($s['street'] === 3 ? .55 : .75))) {
            return ['do' => 'raise', 'to' => $size(random_int(45, 85) / 100), 'mood' => 'weak'];
        }
        return ['do' => 'check', 'to' => 0, 'mood' => ''];
    }
    $price = $l['call'] / max(1, $pot + $l['call']);
    if ($may && $win > .8 - $aggr / 1000 && regular_chance(30 + $aggr * .6)) {
        return ['do' => 'raise', 'to' => $size(random_int(55, 95) / 100), 'mood' => 'strong'];
    }
    if ($may && $win < .35 && $s['street'] < 3 && count($live) === 1 && regular_chance($bluff * .16)) {
        return ['do' => 'raise', 'to' => $size(.8), 'mood' => 'weak'];
    }
    $slack = ($who['sticky'] - 45) / 500 + $tilt / 700 + ($s['street'] < 3 ? .03 : 0);
    if ($win + $slack > $price + ($price > .3 ? .05 : 0)) {
        return ['do' => 'call', 'to' => 0, 'mood' => ''];
    }
    return ['do' => 'fold', 'to' => 0, 'mood' => ''];
}
