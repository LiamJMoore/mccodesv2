<?php
declare(strict_types=1);

/**
 * LMCodes: owning a part of the Grid (engine/mods/Grid.php).
 *
 * Six kinds of plant, each with a character of its own and something to decide:
 *   solar   which way the panels face: all of the noon, or less in all and more when it is worth more
 *   wind    whether to feather the blades early in a gale, or stay up there earning and shake itself to bits
 *   batt    when to fill it and when to empty it, or to stand by for the frequency instead
 *   peak    the price it starts at, or standing by. Under the price of its fuel it loses money politely
 *   nuke    a share in a great set: take each half hour as it comes, or sell a week ahead at one price
 *   cable   which way your slice of the Far Shore cable runs in each quarter of the day
 * and for all but the share, when to take it out for works: they wear, a worn one gives less and trips, and works take hours that
 * would have earned.
 *
 * PAID ONCE. A plant carries the last half hour it has been paid for (`settled`). When its owner looks, grid_run() goes through the half
 * hours since, which are written down and never change, and all of it is saved with the owner's row locked. Any change is made after
 * that, so it counts from the next half hour. What a plant makes stays on the plant until its owner takes it. It can owe a little
 * (MCC_GRID_OWES of its price) and then stops: nothing is ever taken from somebody's pocket.
 *
 * AWAY. After a fortnight without its owner a plant shuts itself down, unhurt, and waits.
 *
 * MONEY. A plant is bought at a game's price: here it earns in a month what a real one would take two years over. The prices were set with
 * tools/dev/grid_sim.php so that a year of it, well minded, brings what the Investment Bank's best term does on the same money, and
 * less if nobody minds it. What one player can have in plant is MCC_GRID_CAP percent of an ordinary day at their level.
 */
const MCC_GRID_AWAY = 672;                 // half hours: fourteen days
const MCC_GRID_PLANTS = 6;                 // how many one player can have...
const MCC_GRID_ALIKE = 2;                  // ...and of one kind
const MCC_GRID_CAP = 350;                  // percent of an ordinary day (Payday.php): the most a player can have in plant, at what they paid
const MCC_GRID_BACK = 80;                  // percent of its price a perfect plant fetches when it is sold
const MCC_GRID_OWES = 3;                   // percent of its price a plant can owe before it stops itself
const MCC_GRID_TURN = 48;                  // half hours before panels can be turned again, and a battery, a peaker or a cable be told something else: set afresh each half hour, a cable made three times what the bank does
const MCC_GRID_AHEAD = 336;                // half hours in a week sold ahead
/** sizes: [what it is called, kW, dollars]. cities: where, and how much of it the money buys there, in percent: where the sky is poorer the ground is cheaper. works: [half hours it is out, dollars for each point put back, in millionths of its price]. */
const MCC_GRID_KINDS = [
    'solar' => ['name' => 'Rooftop solar', 'fuel' => 'sun', 'cities' => [13 => 100, 6 => 112, 3 => 134, 1 => 140], 'works' => [8, 700],
        'line' => 'Sits there. Earns when the sun is out, and so does everybody else&#39;s, which is the trouble with it.',
        'sizes' => [['A terrace of roofs', 130, 5000], ['A school and its gym', 1000, 40000], ['A mile of warehouses', 7600, 300000], ['A valley of glass', 25000, 1000000]]],
    'wind' => ['name' => 'Wind turbine', 'fuel' => 'wind', 'cities' => [7 => 102, 12 => 104, 2 => 118, 5 => 146], 'works' => [24, 700],
        'line' => 'Rich for three days, idle for four. Hates a gale and is paid best in one.',
        'sizes' => [['One on a farm', 75, 7000], ['A tall one', 600, 56000], ['Four on a ridge', 3700, 350000], ['A row at sea', 12000, 1150000]]],
    'batt' => ['name' => 'Battery', 'fuel' => 'store', 'cities' => [1 => 100, 4 => 100, 11 => 100, 8 => 100], 'works' => [16, 700],
        'line' => 'Two hours of power in a box that hums. Buy it cheap, sell it dear, or be paid to wait.',
        'sizes' => [['A box behind a shop', 640, 6000], ['Two containers', 4800, 45000], ['A yard of them', 34600, 325000], ['A field of them', 111000, 1050000]]],
    'peak' => ['name' => 'Gas peaker', 'fuel' => 'peak', 'cities' => [4 => 100, 9 => 100, 3 => 100, 6 => 100], 'works' => [24, 700],
        'line' => 'An old jet engine on a slab. Paid a little for being there and a lot on six evenings a year.',
        'sizes' => [['A diesel in a shed', 450, 9000], ['A secondhand turbine', 3000, 60000], ['A pair, nearly matching', 19000, 380000], ['A row of six', 55000, 1100000]]],
    'nuke' => ['name' => 'Share in a great set', 'fuel' => 'nuke', 'cities' => [2 => 100, 12 => 100], 'works' => [0, 0],
        'line' => 'Somebody else runs it, in slippers, behind nine doors. You get your slice of whatever the hour is worth.',
        'sizes' => [['A certificate', 50, 12000], ['A bundle of them', 420, 100000], ['A seat at the meeting', 1700, 400000], ['A vote at the meeting', 5200, 1250000]]],
    'cable' => ['name' => 'Slot on the cable', 'fuel' => 'cable', 'cities' => [7 => 100], 'works' => [36, 700],
        'line' => 'A slice of the line under the water. Send power whichever way the price is higher. Guess wrong and you pay to.',
        'sizes' => [['A thread of it', 460, 8000], ['A strand', 3100, 55000], ['A core', 19500, 350000], ['A good half', 61000, 1100000]]],
];
const MCC_GRID_QUARTERS = ['Midnight to 6', '6 to noon', 'Noon to 6', '6 to midnight'];
const MCC_GRID_SITES = ['solar' => 'the roofs', 'wind' => 'the ridge', 'batt' => 'the yard', 'peak' => 'the sidings', 'nuke' => 'the great set', 'cable' => 'the landing'];

function grid_cap(int $level): int
{
    return (int)(round(ordinary_day($level) * MCC_GRID_CAP / 100000) * 1000);
}

/** What one is called, so that two of them can be told apart: worked out from its number. */
function grid_plant_name(array $p): string
{
    $first = ['Dunmore', 'Lark', 'Pepper', 'Old Mill', 'Fenwick', 'Tinker&#39;s', 'Coldharbour', 'Magpie', 'Barrow', 'Candle', 'Parsonage', 'Hobb&#39;s', 'Juniper', 'Ferry', 'Rook', 'Sixpenny', 'Willow', 'Long Acre', 'Copper', 'Vicar&#39;s'];
    $last = ['solar' => ['Roofs', 'Terrace', 'Sheds'], 'wind' => ['Ridge', 'Down', 'Hill'], 'batt' => ['Yard', 'Lane', 'Depot'], 'peak' => ['Sidings', 'Works', 'Slab'], 'cable' => ['Landing', 'Slip', 'Strand']][$p['kind']] ?? null;
    return $last === null ? MCC_GRID_STATIONS[grid_set_of((int)$p['city'])][0] : $first[(int)$p['id'] * 7 % 20] . ' ' . $last[intdiv((int)$p['id'], 20) % 3];
}

/** The great set a share is in, by where it stands. */
function grid_set_of(int $city): string
{
    return $city === 12 ? 'halcyon' : 'anchorb';
}

/** How a new one is set: [mode, bid, plan]. All of it sensible, none of it the best. */
function grid_starts_as(string $kind): array
{
    return ['solar' => ['noon', 0, ''], 'wind' => ['early', 0, ''], 'batt' => ['trade', 0, '06-34'], 'peak' => ['run', 110, ''], 'nuke' => ['spot', 0, ''], 'cable' => ['', 0, '--i-']][$kind];
}

/** What a battery does in each half hour of the day, from its plan ("06-34", or "06-34,24-38" for two rounds): 1 gives, -1 takes. It has two hours in it, and takes a little longer than it gives. */
function grid_battery_plan(string $plan): array
{
    $day = array_fill(0, 48, 0);
    foreach (array_slice(array_filter(explode(',', $plan)), 0, 2) as $round) {
        [$in, $out] = array_map('intval', explode('-', $round . '-0'));
        for ($i = 0; $i < 5; $i++) {
            $day[($in + $i) % 48] = $i === 4 ? -0.55 : -1;
        }
        for ($i = 0; $i < 4; $i++) {
            $day[($out + $i) % 48] = 1;
        }
    }
    return $day;
}
const MCC_GRID_KEEPS = 0.88;               // of what goes into a battery, the share that comes out again

/** The share of its work a plant can still do. Down to 80 nobody would notice. */
function grid_fit(int $cond): float
{
    return min(1.0, 0.6 + 0.4 * $cond / 80000);
}

/**
 * Take a plant through the half hours in $rows (grid_unpack(), in order), those after `settled` and up to $to. A plain function: the same plant and the same rows
 * always come to the same thing. Returns the plant as it is then, with 'log' => [what happened, in words, with the slot]. A half hour that is missing pays nothing.
 */
function grid_run(array $p, array $rows, int $to): array
{
    $kw = (int)$p['kw'];
    $city = (int)$p['city'];
    $kind = $p['kind'];
    $start = (int)$p['settled'];
    $stop = min($to, $start + MCC_GRID_AWAY);
    $limit = -intdiv((int)$p['paid'] * 100 * MCC_GRID_OWES, 100);
    $days = [];
    foreach (array_filter(explode(',', (string)$p['book'])) as $d) {
        [$day, $sum] = explode(':', $d);
        $days[(int)$day] = (int)$sum;
    }
    $plan = $kind === 'batt' ? grid_battery_plan((string)$p['plan']) : [];
    $full = $kw * 2000;                                              // a battery's two hours, in watt hours; soc is in thousandths of a percent of that
    $p['log'] = [];
    foreach ($rows as $r) {
        $s = $r['slot'];
        if ($s <= $start || $s > $stop) {
            continue;
        }
        if ($p['out_why'] !== '' && $s >= $p['out_to']) {
            if ($p['out_why'] === 'works') {
                $p['cond'] = 100000;
                $p['log'][] = [$s, 'back from works, as good as new'];
            }
            $p['out_from'] = $p['out_to'] = 0;
            $p['out_why'] = '';
        }
        if ($p['out_why'] !== '' && $s >= $p['out_from']) {
            $p['hot'] = 0;
            continue;
        }
        if ($p['due'] <= $limit) {                                   // it owes all it may, and has stopped itself
            continue;
        }
        $half = (int)date('G', $s * MCC_GRID_SLOT) * 2 + intdiv((int)date('i', $s * MCC_GRID_SLOT), 30);
        $fit = grid_fit((int)$p['cond']);
        $cents = 0.0;                                                // what this half hour brought
        $wh = 0.0;                                                   // and what it put on the wires
        $wear = 0;                                                   // thousandths of a point
        $price = $r['price'];
        $each = $kw * 0.05;                                          // cents for the half hour, for each dollar a MWh
        $by = $p['mode'] === 'reserve';
        if ($by) {
            $cents = $kw / 1000 * $r['res'] / 2 * $fit + ($kind === 'peak' ? $kw / 1000 * MCC_GRID_STANDS : 0);
            $wear = $kind === 'batt' ? 5 : 3;
            if ($r['trip'] !== '') {                                 // the call. This is what it was for
                $wh = $kw * 250;
                $cents += $kw / 1000 * 5000 * $fit;
                $wear += 250;
            }
        }
        switch ($by ? '' : $kind) {
            case 'solar':
                $share = $r['sun'][$city] ?? 0;
                if ($p['mode'] === 'split' && $share > 0) {
                    $share = min(1, $share * grid_sun_height($city, $s, true) / max(0.02, grid_sun_height($city, $s)));
                }
                $wh = $price > 0 ? $kw * 500 * $share * $fit : 0;    // nobody pays to give it away: under nothing it switches itself off
                $cents = $wh * $price / 10000;
                $wear = 5;
                break;
            case 'wind':
                $blow = $r['wind'][$city] ?? 0;
                $share = grid_wind_share($blow, $p['mode'] === 'late' ? 1.5 : 1.16);
                $wh = $price > 0 ? $kw * 500 * $share * $fit : 0;
                $cents = $wh * $price / 10000;
                $wear = 5 + (int)round(12 * $share) + ($share > 0 && $blow >= 1.16 ? 330 : 0);
                break;
            case 'batt':
                if ($plan[$half] < 0 && $p['soc'] < 100000) {
                    $in = min($kw * 500 * -$plan[$half], (100000 - $p['soc']) / 100000 * $full / MCC_GRID_KEEPS);
                    $p['soc'] = min(100000, $p['soc'] + (int)round($in * MCC_GRID_KEEPS / $full * 100000));
                    $cents = -$in * $price / 10000;
                    $wear = 60;
                } elseif ($plan[$half] > 0 && $p['soc'] > 0) {
                    $wh = min($kw * 500, $p['soc'] / 100000 * $full);
                    $p['soc'] = max(0, $p['soc'] - (int)round($wh / $full * 100000));
                    $wh *= $fit;
                    $cents = $wh * $price / 10000;
                    $wear = 90;
                }
                break;
            case 'peak':
                $cents = $kw / 1000 * MCC_GRID_STANDS;               // for being there at all
                $wear = 3;
                if ($price >= $p['bid']) {
                    $wh = $kw * 500 * $fit;
                    $cents += $wh / 10000 * ($price - $r['gas'] * 1.4) - ($p['hot'] ? 0 : $kw / 1000 * 900);
                    $wear = 70 + ($p['hot'] ? 0 : 350);
                }
                $p['hot'] = $price >= $p['bid'] ? 1 : 0;
                break;
            case 'nuke':
                $set = grid_set_of($city);
                $wh = $kw * 500 * min(1, ($r['by'][$set] ?? 0) / MCC_GRID_STATIONS[$set][3]);
                $cents = $wh / 10000 * (($p['mode'] === 'ahead' && $s < $p['fix_to'] ? $p['fix'] : $price)) * 0.94;       // the rest is for taking it down again one day
                if ($p['mode'] === 'ahead' && $s >= $p['fix_to']) {
                    $p['mode'] = 'spot';
                    $p['log'][] = [$s, 'the week you had sold ahead is over'];
                }
                break;
            case 'cable':
                $way = $p['plan'][intdiv($half, 12)] ?? '-';
                if ($way !== '-') {
                    $wh = $kw * 500 * $fit;
                    $cents = $wh / 10000 * ($way === 'i' ? $price - $r['far'] : $r['far'] - $price) - $wh / 10000 * max(0, $price) * 0.01;
                    $wear = 16;
                }
        }
        $cents = (int)round($cents);
        $p['due'] += $cents;
        $p['earned'] += $cents;
        $p['mwh'] += (int)round($wh / 1000);                         // kWh, in truth
        $p['cond'] = max(0, $p['cond'] - $wear);
        $day = intdiv($s, 48);
        $days[$day] = ($days[$day] ?? 0) + $cents;
        if ($p['due'] <= $limit) {
            $p['log'][] = [$s, 'stopped itself: it owes all that a plant may'];
        }
        if ($p['cond'] < 55000 && $kind !== 'nuke' && $p['out_why'] === '' && grid_luck("own|{$p['id']}|{$s}") < 0.018 * ((55000 - $p['cond']) / 55000) + 0.002) {
            [$p['out_from'], $p['out_to'], $p['out_why']] = [$s + 1, $s + 17, 'trip'];
            $p['log'][] = [$s, 'tripped, and will be eight hours cooling its heels. It wants works'];
        }
    }
    if ($p['out_why'] !== '' && $to >= $p['out_to']) {               // it came back while there was nothing to pay
        $p['cond'] = $p['out_why'] === 'works' ? 100000 : $p['cond'];
        $p['out_from'] = $p['out_to'] = 0;
        $p['out_why'] = '';
    }
    ksort($days);
    $p['book'] = implode(',', array_map(fn (int $d, int $c): string => "{$d}:{$c}", array_keys(array_slice($days, -8, null, true)), array_slice($days, -8)));
    $p['slept'] = $to > $stop;
    $p['settled'] = max($start, $to);
    return $p;
}
const MCC_GRID_STANDS = 130;               // cents a half hour that a peaker is paid for each MW, for being there

/** Works put back every point that is missing: what that costs, in dollars. */
function grid_works_price(array $p): int
{
    return max(10, (int)ceil((100000 - (int)$p['cond']) / 1000 * (int)$p['paid'] * MCC_GRID_KINDS[$p['kind']]['works'][1] / 1000000));
}

/** A week of nuclear, sold today at one price: what the last week averaged, less a little for the certainty, and never far above what gas can explain. */
function grid_ahead_price(float $average, int $gas): int
{
    return (int)round(min($average * 0.96, $gas * 1.3));
}

// ---- the owner's side: all of it with the owner's row locked, and the clock brought up to date first

/** What the page reads a plant's numbers as. */
function grid_plant_row(array $p): array
{
    foreach ($p as $k => $v) {
        $p[$k] = in_array($k, ['kind', 'mode', 'plan', 'out_why', 'book'], true) ? (string)$v : (int)$v;
    }
    return $p;
}

/**
 * Every plant somebody has, paid up to the last half hour that has begun: [id => plant]. The half hours are read once, whatever they have, and nothing is written when
 * there is nothing new. Two requests at once wait for each other at the owner's row, and the second finds it done.
 */
function grid_mine(int $userid, bool $locked = false): array
{
    global $db;
    if (!$locked) {
        $rows = $db->all('SELECT `p`.*, `h`.`slot` AS `now` FROM `v4_grid_plants` AS `p` INNER JOIN `v4_grid_house` AS `h` ON `h`.`id` = 1 WHERE `p`.`userid` = ? ORDER BY `p`.`id`', [$userid]);
        $behind = array_filter($rows, fn (array $p): bool => (int)$p['settled'] < (int)$p['now']);
        if (!$behind) {
            return array_map(grid_plant_row(...), array_column($rows, null, 'id'));
        }
        return $db->transaction(fn (): array => grid_mine($userid, true));
    }
    $db->row('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
    $mine = array_map(grid_plant_row(...), array_column($db->all('SELECT * FROM `v4_grid_plants` WHERE `userid` = ? ORDER BY `id` FOR UPDATE', [$userid]), null, 'id'));
    $to = grid_last();
    $from = $mine ? min(array_column($mine, 'settled')) : $to;
    if ($from >= $to) {
        return $mine;
    }
    $rows = array_map(grid_unpack(...), $db->all('SELECT `slot`, `price`, `hz`, `state`, `trip`, `trip_at`, `wind`, `sun`, `far`, `gas`, `res`, `mix`, `demand`, `supply`, `room` FROM `v4_grid_slots` WHERE `slot` > ? AND `slot` <= ? ORDER BY `slot`', [$from, min($to, $from + MCC_GRID_AWAY + max(array_column($mine, 'settled')) - $from)]));
    $keep = ['id', 'userid', 'kind', 'size', 'city', 'kw', 'paid', 'bought', 'mode', 'bid', 'plan', 'fix', 'fix_to', 'turned', 'cond', 'soc', 'hot', 'out_from', 'out_to', 'out_why', 'due', 'earned', 'mwh', 'book', 'settled'];
    $values = [];
    foreach ($mine as $id => $p) {
        if ($p['settled'] < $to) {
            $mine[$id] = $p = grid_run($p, $rows, $to);
            array_push($values, ...array_map(fn (string $k): mixed => $p[$k], $keep));
        }
    }
    $db->run('INSERT INTO `v4_grid_plants` (`' . implode('`, `', $keep) . '`) VALUES ' . implode(', ', array_fill(0, intdiv(count($values), count($keep)), '(' . implode(', ', array_fill(0, count($keep), '?')) . ')'))
        . ' ON DUPLICATE KEY UPDATE ' . implode(', ', array_map(fn (string $k): string => "`{$k}` = VALUES(`{$k}`)", ['mode', 'cond', 'soc', 'hot', 'out_from', 'out_to', 'out_why', 'due', 'earned', 'mwh', 'book', 'settled'])), $values);
    return $mine;
}

/** The last half hour that is written down. */
function grid_last(): int
{
    global $db;
    return (int)$db->value('SELECT `slot` FROM `v4_grid_house` WHERE `id` = 1', [], 0);
}

/** Do something to one plant: $change gets it, paid up, and gives back the columns to write, or why not. Returns null, or why not. */
function grid_change(int $userid, int $id, callable $change): ?string
{
    global $db;
    grid_up_to_date();
    $why = null;
    $db->attempt(function () use ($db, $userid, $id, $change, &$why): bool {
        $why = null;
        $p = grid_mine($userid, true)[$id] ?? null;
        $set = $p === null ? 'That is not one of yours.' : $change($p);
        if (is_string($set)) {
            $why = $set;
            return $p !== null;                                       // a refusal keeps what was paid up on the way
        }
        if ($set) {
            $db->run('UPDATE `v4_grid_plants` SET ' . implode(', ', array_map(fn (string $k): string => "`{$k}` = ?", array_keys($set))) . ' WHERE `id` = ? AND `userid` = ?', [...array_values($set), $id, $userid]);
        }
        return true;
    });
    return $why;
}

/** Buy one. Returns its number, or why not. The price, the size and the place are the game's own: the browser only says which. */
function grid_buy(int $userid, int $level, string $kind, int $size, int $city): int|string
{
    global $db;
    $k = MCC_GRID_KINDS[$kind] ?? null;
    if ($k === null || !isset($k['sizes'][$size], $k['cities'][$city])) {
        return 'Nobody is selling that.';
    }
    [, $kw, $price] = $k['sizes'][$size];
    grid_up_to_date();
    $out = 'You do not have ' . money_formatter($price) . ' on you.';
    $db->attempt(function () use ($db, $userid, $level, $kind, $size, $city, $k, $kw, $price, &$out): bool {
        $out = 'You do not have ' . money_formatter($price) . ' on you.';
        $mine = grid_mine($userid, true);
        if (count($mine) >= MCC_GRID_PLANTS) {
            $out = 'You have ' . MCC_GRID_PLANTS . ' already, and that is as many as one name can hold. Sell one first.';
        } elseif (count(array_filter($mine, fn (array $p): bool => $p['kind'] === $kind)) >= MCC_GRID_ALIKE) {
            $out = 'You have two of those. A third would only be the same mistake again.';
        } elseif (array_sum(array_column($mine, 'paid')) + $price > grid_cap($level)) {
            $out = 'At your level nobody will connect more than ' . money_formatter(grid_cap($level)) . ' of plant under one name.';
        } elseif (wallet_take($userid, 'money', $price)) {
            [$mode, $bid, $plan] = grid_starts_as($kind);
            $kind === 'peak' ? $bid = (int)round(grid_gas(grid_last()) * 1.4 * 1.15) : null;
            $out = $db->insert('v4_grid_plants', ['userid' => $userid, 'kind' => $kind, 'size' => $size, 'city' => $city, 'kw' => intdiv($kw * $k['cities'][$city], 100), 'paid' => $price, 'bought' => time(), 'mode' => $mode, 'bid' => $bid, 'plan' => $plan, 'settled' => grid_last()]);
            return true;
        }
        return true;
    });
    return $out;
}

/** What it would fetch today: less for the wear, and what it owes comes off. In dollars. */
function grid_resale(array $p): int
{
    return max(0, intdiv(intdiv((int)$p['paid'] * MCC_GRID_BACK, 100) * (50000 + intdiv((int)$p['cond'], 2)), 100000) + (int)floor(min(0, $p['due']) / 100));
}

/** Sell one, with whatever it has made. Returns [dollars, the plant], or why not. */
function grid_sell(int $userid, int $id): array|string
{
    global $db;
    $out = [];
    $why = grid_change($userid, $id, function (array $p) use ($db, $userid, $id, &$out): array|string {
        if ($p['mode'] === 'ahead') {
            return 'You have sold its week ahead. Whoever bought that expects to get it: wait until ' . date('l H:i', $p['fix_to'] * MCC_GRID_SLOT) . '.';
        }
        $sum = grid_resale($p) + max(0, intdiv($p['due'], 100));
        if ($db->exec('DELETE FROM `v4_grid_plants` WHERE `id` = ? AND `userid` = ?', [$id, $userid]) !== 1) {
            return 'That is not one of yours.';
        }
        wallet_give($userid, 'money', $sum);
        $out = [$sum, $p];
        return [];
    });
    return $why ?? $out;
}

/** Take what everything has made, in whole dollars. Returns how much. */
function grid_take(int $userid): int
{
    global $db;
    grid_up_to_date();
    return (int)$db->transaction(function () use ($db, $userid): int {
        $sum = 0;
        foreach (grid_mine($userid, true) as $id => $p) {
            $d = intdiv(max(0, $p['due']), 100);
            if ($d > 0) {
                $db->exec('UPDATE `v4_grid_plants` SET `due` = `due` - ? WHERE `id` = ?', [$d * 100, $id]);
                $sum += $d;
            }
        }
        $sum > 0 && wallet_give($userid, 'money', $sum);
        return $sum;
    });
}

/** Pay what one owes, so that it runs again. */
function grid_pay(int $userid, int $id): ?string
{
    return grid_change($userid, $id, function (array $p) use ($userid): array|string {
        $owes = (int)ceil(max(0, -$p['due']) / 100);
        return $owes === 0 ? 'It owes nothing.' : (wallet_take($userid, 'money', $owes) ? ['due' => 0] : 'It owes ' . money_formatter($owes) . ', and you do not have it on you.');
    });
}

/** When works may begin: [key => [words, slot]]. */
function grid_works_when(int $last): array
{
    $next = function (int $half) use ($last): int {
        for ($s = $last + 1; (int)date('G', $s * MCC_GRID_SLOT) * 2 + intdiv((int)date('i', $s * MCC_GRID_SLOT), 30) !== $half; $s++) {
            continue;
        }
        return $s;
    };
    return ['now' => ['Now', $last + 1], 'night' => ['At 9 tonight', $next(42)], 'dawn' => ['At 4 in the morning', $next(8)], 'late' => ['At 10 in the morning', $next(20)]];
}

/** Send the fitters in. Paid for as they are booked. */
function grid_works(int $userid, int $id, string $when): ?string
{
    return grid_change($userid, $id, function (array $p) use ($userid, $when): array|string {
        $long = MCC_GRID_KINDS[$p['kind']]['works'][0];
        $from = grid_works_when($p['settled'])[$when][1] ?? 0;
        if ($long === 0 || $from === 0) {
            return 'That is not yours to take apart.';
        }
        if ($p['out_why'] === 'works') {
            return 'The fitters are booked already.';
        }
        if ($p['cond'] > 97000) {
            return 'There is nothing wrong with it. The fitters would only drink the tea.';
        }
        $sum = grid_works_price($p);
        return wallet_take($userid, 'money', $sum) ? ['out_from' => $from, 'out_to' => $from + $long, 'out_why' => 'works'] : 'The fitters want ' . money_formatter($sum) . ' before they get out of the van.';
    });
}

/** Tell one how to run. $post is what the form sent: nothing in it is believed until it has been looked at. */
function grid_set(int $userid, int $id, array $post): ?string
{
    return grid_change($userid, $id, function (array $p) use ($post): array|string {
        $set = grid_told($p, $post);
        if (is_string($set) || !in_array($p['kind'], MCC_GRID_DAILY, true)) {
            return $set;
        }
        if (!array_diff_assoc(array_diff_key($set, ['hot' => 1]), $p)) {
            return [];                                                // as it was: that is not a change
        }
        return grid_wait($p) > 0 ? 'The control room has its plans for the day already. One change a day is all they will write down: ask again after ' . date('l H:i', ($p['settled'] + grid_wait($p)) * MCC_GRID_SLOT) . '.' : $set + ['turned' => $p['settled']];
    });
}
const MCC_GRID_DAILY = ['batt', 'peak', 'cable'];

/** Half hours before a plant that is told once a day can be told again. */
function grid_wait(array $p): int
{
    return $p['turned'] > 0 ? max(0, MCC_GRID_TURN - ($p['settled'] - $p['turned'])) : 0;
}

/** What the form asks for, as the columns to write, or why not. */
function grid_told(array $p, array $post): array|string
{
    $mode = in_str('mode', 8, '', $post);
    switch ($p['kind']) {
        case 'solar':
            if (!in_array($mode, ['noon', 'split'], true) || $mode === $p['mode']) {
                return 'They face that way already.';
            }
            if ($p['settled'] - $p['turned'] < MCC_GRID_TURN) {
                return 'The crew who turned them are still having a sit down. Once a day is enough.';
            }
            return ['mode' => $mode, 'turned' => $p['settled']];
        case 'wind':
            return in_array($mode, ['early', 'late'], true) ? ['mode' => $mode] : 'The blades know two ways to behave.';
        case 'peak':
            $bid = in_int('bid', 0, $post);
            if (!in_array($mode, ['run', 'reserve'], true) || ($mode === 'run' && ($bid < 1 || $bid > MCC_GRID_TOP))) {
                return 'Name a price from $1 to $' . number_format(MCC_GRID_TOP) . '.';
            }
            return ['mode' => $mode, 'hot' => 0] + ($mode === 'run' ? ['bid' => $bid] : []);
        case 'batt':
            if ($mode === 'reserve') {
                return ['mode' => $mode];
            }
            $rounds = [[in_int('in1', -1, $post), in_int('out1', -1, $post)]];
            in_int('in2', -1, $post) >= 0 ? $rounds[] = [in_int('in2', -1, $post), in_int('out2', -1, $post)] : null;
            $busy = [];
            foreach ($rounds as [$in, $out]) {
                if ($mode !== 'trade' || $in < 0 || $in > 47 || $out < 0 || $out > 47) {
                    return 'Pick an hour to fill it and an hour to empty it.';
                }
                array_push($busy, ...array_map(fn (int $i): int => ($in + $i) % 48, range(0, 4)), ...array_map(fn (int $i): int => ($out + $i) % 48, range(0, 3)));
            }
            if (count(array_unique($busy)) < count($busy)) {
                return 'It cannot fill and empty at once. Filling takes two and a half hours, emptying two.';
            }
            return ['mode' => 'trade', 'plan' => implode(',', array_map(fn (array $r): string => sprintf('%02d-%02d', ...$r), $rounds))];
        case 'nuke':
            if ($p['mode'] === 'ahead') {
                return 'Its week is sold already, until ' . date('l H:i', $p['fix_to'] * MCC_GRID_SLOT) . '.';
            }
            if ($mode !== 'ahead') {
                return 'It takes each half hour as it comes. That is how it is set.';
            }
            $fix = grid_ahead_now($p['settled']);
            return $fix < 1 ? 'Nobody is buying weeks today.' : ['mode' => 'ahead', 'fix' => $fix, 'fix_to' => $p['settled'] + 1 + MCC_GRID_AHEAD];
        default:
            $plan = '';
            for ($i = 0; $i < 4; $i++) {
                $plan .= in_choice("q{$i}", ['i', 'o', '-'], '?', $post);
            }
            return str_contains($plan, '?') ? 'Say in, out or neither for each quarter of the day.' : ['plan' => $plan];
    }
}

/** What a week ahead fetches at the desk now. */
function grid_ahead_now(int $last): int
{
    global $db;
    $r = $db->row('SELECT AVG(`price`) AS `a`, COUNT(*) AS `n` FROM `v4_grid_slots` WHERE `slot` > ? AND `slot` <= ?', [$last - MCC_GRID_AHEAD, $last]);
    return (int)$r['n'] < 1 ? 0 : grid_ahead_price((float)$r['a'], (int)round(grid_gas($last)));
}
