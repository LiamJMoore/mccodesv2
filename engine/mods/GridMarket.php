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
const MCC_GRID_BACK = 88;                  // percent of its price a perfect plant fetches when it is sold
const MCC_GRID_OWES = 3;                   // percent of its price a plant can owe before it stops itself
const MCC_GRID_TURN = 48;                  // half hours before panels can be turned again: it is a day's work for a crew
const MCC_GRID_AHEAD = 336;                // half hours in a week sold ahead
/** sizes: [what it is called, kW, dollars]. works: [half hours it is out, dollars for each point put back, in millionths of its price]. */
const MCC_GRID_KINDS = [
    'solar' => ['name' => 'Rooftop solar', 'fuel' => 'sun', 'cities' => [13, 3, 6, 1], 'works' => [8, 700],
        'line' => 'Sits there. Earns when the sun is out, and so does everybody else&#39;s, which is the trouble with it.',
        'sizes' => [['A terrace of roofs', 130, 5000], ['A school and its gym', 1000, 40000], ['A mile of warehouses', 7600, 300000], ['A valley of glass', 25000, 1000000]]],
    'wind' => ['name' => 'Wind turbine', 'fuel' => 'wind', 'cities' => [7, 12, 2, 5], 'works' => [24, 700],
        'line' => 'Rich for three days, idle for four. Hates a gale and is paid best in one.',
        'sizes' => [['One on a farm', 75, 7000], ['A tall one', 600, 56000], ['Four on a ridge', 3700, 350000], ['A row at sea', 12000, 1150000]]],
    'batt' => ['name' => 'Battery', 'fuel' => 'store', 'cities' => [1, 4, 11, 8], 'works' => [16, 700],
        'line' => 'Two hours of power in a box that hums. Buy it cheap, sell it dear, or be paid to wait.',
        'sizes' => [['A box behind a shop', 500, 6000], ['Two containers', 3750, 45000], ['A yard of them', 27000, 325000], ['A field of them', 87000, 1050000]]],
    'peak' => ['name' => 'Gas peaker', 'fuel' => 'peak', 'cities' => [4, 9, 3, 6], 'works' => [24, 700],
        'line' => 'An old jet engine on a slab. Paid a little for being there and a lot on six evenings a year.',
        'sizes' => [['A diesel in a shed', 450, 9000], ['A secondhand turbine', 3000, 60000], ['A pair, nearly matching', 19000, 380000], ['A row of six', 55000, 1100000]]],
    'nuke' => ['name' => 'Share in a great set', 'fuel' => 'nuke', 'cities' => [2, 12], 'works' => [0, 0],
        'line' => 'Somebody else runs it, in slippers, behind nine doors. You get your slice of whatever the hour is worth.',
        'sizes' => [['A certificate', 50, 12000], ['A bundle of them', 420, 100000], ['A seat at the meeting', 1700, 400000], ['A vote at the meeting', 5200, 1250000]]],
    'cable' => ['name' => 'Slot on the cable', 'fuel' => 'cable', 'cities' => [7], 'works' => [36, 700],
        'line' => 'A slice of the line under the water. Send power whichever way the price is higher. Guess wrong and you pay to.',
        'sizes' => [['A thread of it', 560, 8000], ['A strand', 3800, 55000], ['A core', 24000, 350000], ['A good half', 76000, 1100000]]],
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
        if ($p['cond'] < 55000 && $kind !== 'nuke' && grid_luck("own|{$p['id']}|{$s}") < 0.018 * ((55000 - $p['cond']) / 55000) + 0.002) {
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
function grid_ahead_price(array $rows): int
{
    if (!$rows) {
        return 0;
    }
    $prices = array_column($rows, 'price');
    return (int)round(min(array_sum($prices) / count($prices) * 0.96, end($rows)['gas'] * 1.3));
}
