<?php
declare(strict_types=1);

/**
 * How prices on the exchange move. No database and no clock of its own, so tools/dev/shares_sim.php can play years of it.
 *
 * THE RULE: the price on the board is worth, on average, exactly itself plus a small steady gain (MCC_SHARE_GAIN), whatever it
 * has done before, whatever day it is and whatever the paper says. Nothing pulls a price back after a fall or carries it on
 * after a rise, so there is nothing in the past to trade on, and since every trade costs the broker's 1.5% each way, nothing
 * beats buying and holding. What makes it look alive is how far prices move, and which ones move together:
 *
 *     the market     everybody's prices share a part of each move, and each trade (docks, night, money...) shares another
 *     nerves         some weeks are calm and some are nervous. It changes how far prices go, never which way
 *     reports        once every 28 days a company reads out its figures, and the price jumps, up as often as down
 *     dividends      paid once a week to whoever holds, and the price drops by what was paid
 *     splits         a share that has got too dear is cut in two, and two that have got too cheap are made one
 *
 * Prices are whole dollars. They are rounded up or down by chance, in proportion, because always rounding to the nearest would
 * leave a trace of what was cut off, and a cheap share's trace is worth more than the broker's fee.
 */
const MCC_SHARE_GAIN = 0.001;              // what holding is worth in a day, dividends and all: a tenth of a percent
const MCC_SHARE_DAY = 0.0013;              // how far a price goes in a usual day, for each point of its swing
const MCC_SHARE_COMMON = 0.45;             // how much of a move is everybody's...
const MCC_SHARE_TRADE = 0.35;              // ...how much its trade's; the rest is its own
const MCC_SHARE_NERVES = ['calm' => 0.65, 'usual' => 1.0, 'nervous' => 1.7];
const MCC_SHARE_NERVES_FOR = 400;          // ticks a mood lasts, on average: four days
const MCC_SHARE_REPORT_DAYS = 28;
const MCC_SHARE_SPELL = 0.12;              // the index this far off its lowest makes a bull market, and off its highest a bear one
const MCC_SHARE_TRADES = ['dock' => 'Docks and works', 'night' => 'The night trade', 'money' => 'Money and locks', 'road' => 'Road, rail and air', 'body' => 'Body and mind'];
const MCC_SHARE_INDEX = 10000;             // what the index stood at the day the board was put up

/** A whole number near $x, which on average is $x. */
function share_round(float $x): int
{
    $low = (int)floor($x);
    return $low + (random_int(0, 999999) < ($x - $low) * 1000000 ? 1 : 0);
}

/** A move of usual size 1 either way. One in $rare is $far times as big. */
function share_shock(int $rare, float $far): float
{
    $z = random_int(-1000000, 1000000) / 1000000 * sqrt(3) * (random_int(1, $rare) === 1 ? $far : 1);
    return $z / sqrt(1 + ($far * $far - 1) / $rare);
}

/** One price after a move of $x (0.01 is a hundredth). It never reaches nothing. */
function stock_step(int $price, float $x): int
{
    return max(1, share_round($price * (1 + max(-0.6, $x))));
}

/** Whether a company reads its figures, or pays its dividend, at a moment. Both are known to everybody beforehand. */
function share_reports(int $id, int $at): bool
{
    return $at % 86400 === 32400 && (intdiv($at, 86400) + $id * 11) % MCC_SHARE_REPORT_DAYS === 0;
}

function share_pays(int $id, int $at): bool
{
    return $at % 86400 === 43200 && (intdiv($at, 86400) + $id) % 7 === 0;
}

/** The next moment after $now that $when (one of the two above) is true of a company. */
function share_next(callable $when, int $id, int $now): int
{
    for ($day = intdiv($now, 86400), $i = 0; $i <= MCC_SHARE_REPORT_DAYS; $i++) {
        foreach ([32400, 43200] as $s) {
            $at = ($day + $i) * 86400 + $s;
            if ($at > $now && $when($id, $at)) {
                return $at;
            }
        }
    }
    return 0;
}

/** The state of the market, whole, from whatever is kept of it. */
function share_state(?string $kept): array
{
    $s = json_decode((string)$kept, true) ?: [];
    $s += ['index' => MCC_SHARE_INDEX, 'spell' => '', 'since' => 0, 'nerves' => []];
    $s += ['top' => $s['index'], 'low' => $s['index']];
    foreach (['all', ...array_keys(MCC_SHARE_TRADES)] as $k) {
        $s['nerves'][$k] ??= 'usual';
    }
    return $s;
}

/**
 * One move of the whole board. $stocks is id => ['id', 'price', 'prev', 'base', 'swing', 'trade', 'yield'] and $st the state; both are
 * changed. $at is the moment. Returns what happened beside the prices: [['kind', 'stock', 'from', 'to', 'n'], ...], in order.
 */
function share_tick(array &$stocks, array &$st, int $at): array
{
    $out = [];
    foreach ($st['nerves'] as $k => $now) {
        if (random_int(1, MCC_SHARE_NERVES_FOR) === 1) {
            $st['nerves'][$k] = $now === 'usual' ? (random_int(0, 1) === 1 ? 'calm' : 'nervous') : 'usual';
        }
    }
    $all = share_shock(300, 6) * MCC_SHARE_NERVES[$st['nerves']['all']];
    $trade = [];
    foreach (MCC_SHARE_TRADES as $k => $_) {
        $trade[$k] = share_shock(200, 5) * MCC_SHARE_NERVES[$st['nerves'][$k]];
    }
    $own = sqrt(1 - MCC_SHARE_COMMON ** 2 - MCC_SHARE_TRADE ** 2);
    $sum = 0.0;
    foreach ($stocks as $id => &$s) {
        $from = $s['price'];
        $usual = $s['swing'] * MCC_SHARE_DAY / sqrt(96);
        $x = MCC_SHARE_GAIN / 96 - $s['yield'] / 10000 / 672 + $usual * (MCC_SHARE_COMMON * $all + MCC_SHARE_TRADE * ($trade[$s['trade']] ?? 0) + $own * share_shock(50, 5));
        $report = share_reports($id, $at);
        if ($report) {
            $jump = (random_int(0, 1) === 1 ? 1 : -1) * random_int(200, 600) / 10000 * $s['swing'] / 25;
            $x += $jump;
        }
        $price = stock_step($from, $x);
        if ($report) {
            $was = $s['yield'];
            $s['yield'] = max(10, min(70, $was + ($jump > 0 ? 1 : -1) * random_int(2, 14)));
            $out[] = ['kind' => $jump > 0 ? 'good' : 'bad', 'stock' => $id, 'from' => $from, 'to' => $price, 'n' => $s['yield']];
        }
        $paid = 0;
        if (share_pays($id, $at)) {
            $paid = share_round($price * $s['yield'] / 100);                            // cents a share
            $before = $price;
            $price = max(1, share_round($price - $paid / 100));
            $out[] = ['kind' => 'pays', 'stock' => $id, 'from' => $before, 'to' => $price, 'n' => $paid];
        }
        $sum += ($price + $paid / 100) / $from - 1;
        if ($at % 86400 === 0 && $price >= 3 * $s['base']) {
            $out[] = ['kind' => 'split', 'stock' => $id, 'from' => $price, 'to' => $new = share_round($price / 2), 'n' => 2];
            [$from, $price] = [max(1, intdiv($from, 2)), $new];
        } elseif ($at % 86400 === 0 && $price < max(30, intdiv($s['base'], 3))) {
            $out[] = ['kind' => 'merge', 'stock' => $id, 'from' => $price, 'to' => 2 * $price, 'n' => 2];
            [$from, $price] = [2 * $from, 2 * $price];
        }
        [$s['prev'], $s['price']] = [$from, $price];
    }
    unset($s);
    $st['index'] *= 1 + $sum / max(1, count($stocks));
    $st['top'] = max($st['top'], $st['index']);
    $st['low'] = min($st['low'], $st['index']);
    // a bull or a bear market is a name for what the index has already done. When one is called, the count starts again from there
    if ($st['spell'] !== 'bull' && $st['index'] >= $st['low'] * (1 + MCC_SHARE_SPELL)) {
        $out[] = ['kind' => 'bull', 'stock' => 0, 'from' => (int)$st['low'], 'to' => (int)$st['index'], 'n' => 0];
        [$st['spell'], $st['since'], $st['top']] = ['bull', $at, $st['index']];
    } elseif ($st['spell'] !== 'bear' && $st['index'] <= $st['top'] * (1 - MCC_SHARE_SPELL)) {
        $out[] = ['kind' => 'bear', 'stock' => 0, 'from' => (int)$st['top'], 'to' => (int)$st['index'], 'n' => 0];
        [$st['spell'], $st['since'], $st['low']] = ['bear', $at, $st['index']];
    }
    return $out;
}
