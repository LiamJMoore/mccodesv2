<?php
declare(strict_types=1);

/**
 * LMCodes: the Grid. The electricity of fourteen cities as one system, half hour by half hour.
 *
 * WHAT IS WANTED follows the clock, the day of the week, the cold, the heat and the dark (grid_demand). WHAT IS THERE follows the
 * wind and the sun over each city (engine/mods/Weather.php), which stations are down (grid_out), and what players own. The two
 * meet in the merit order: the cheapest runs first, and the last one needed sets the price that everybody is paid (grid_clear).
 * When there is little to spare the price climbs steeply, and when there is not enough some of the city goes dark.
 *
 * FREQUENCY is 50 Hz while what is made and what is used are equal. A big set that trips takes it down in seconds: how far
 * depends on how much heavy machinery is spinning (inertia) and how much is standing by (reserve). Players sell reserve.
 *
 * ONCE. Each half hour is worked out as it begins, by whoever is about, with the house's row locked, and never changes after
 * that (v4_grid_slots). So what is owed for it is a plain sum anybody can do again later: engine/mods/GridMarket.php does it
 * for the plant of one player when that player looks. What they change counts from the next half hour.
 *
 * For other parts of the game:
 *     grid_now()                       ['hz', 'price' (dollars for a MWh), 'demand', 'supply' (MW), 'state' => easy, tight or short, 'why']
 *     grid_deed($userid, $what, $n)    somebody balanced, restored, sold, stole or trained: it leans on the next half hours
 *     lab_power(), blackout_next()     are asked, if they are there
 */
const MCC_GRID_SLOT = 1800;                // half an hour
const MCC_GRID_KEEP = 40;                  // days of half hours that are kept
const MCC_GRID_FIRST = 96;                 // half hours a new system opens with behind it
const MCC_GRID_BATCH = 336;                // the most worked out in one go: nobody has been about for a week
const MCC_GRID_TOP = 900;                  // dollars for a MWh, when some of the city is dark
const MCC_GRID_LOW = -60;                  // and when nobody wants it
const MCC_GRID_STATES = ['easy', 'tight', 'short'];
/** Fuels: [name, colour, one line]. In the order they are drawn, from the bottom. */
const MCC_GRID_FUELS = [
    'nuke' => ['Nuclear', '#A58BDB', 'Runs flat out, day and night, whatever you think of it.'],
    'water' => ['Water', '#3E9C96', 'A dam in the hills. Cheap, and there is never quite enough of it.'],
    'wind' => ['Wind', '#5AA9D6', 'Costs nothing to run. Turns up when it likes.'],
    'sun' => ['Sun', '#E3B53A', 'Costs nothing either, and keeps office hours.'],
    'gas' => ['Gas', '#C9713A', 'Does what it is told, for the price of its fuel. Usually the one that sets the price.'],
    'cable' => ['The cable', '#CC6795', 'Under the water to the Far Shore. They sell to us, or we sell to them.'],
    'store' => ['Storage', '#4CC38A', 'Bought in the night, sold at tea time.'],
    'coal' => ['Coal', '#8D857A', 'The last one. It has been closing for eleven years.'],
    'peak' => ['Peakers', '#EF6A62', 'Jet engines bolted to the floor. Dear, loud, and here in five minutes.'],
];
/** The stations the cities own: key => [name, fuel, city, MW, what it asks as a multiple of the gas price, or in dollars when that is over 5]. */
const MCC_GRID_STATIONS = [
    'anchor' => ['Anchor Point', 'nuke', 2, 1200, 8], 'anchorb' => ['Anchor Point B', 'nuke', 2, 1200, 8], 'halcyon' => ['Halcyon Head', 'nuke', 12, 1150, 8], 'dam' => ['Highmere Dam', 'water', 5, 500, 22],
    'corder' => ['Corder Lane', 'gas', 4, 1400, 0.92], 'lantern' => ['Lantern Reach', 'gas', 1, 1350, 0.96], 'tallow' => ['Tallow Marsh', 'gas', 6, 1250, 1.0], 'carrow' => ['Carrow Cut', 'gas', 11, 1250, 1.05], 'brass' => ['Brasswater', 'gas', 3, 1200, 1.1],
    'slag' => ['Slagworth South', 'gas', 9, 1150, 1.16], 'thorn' => ['Thorn Basin', 'gas', 8, 1100, 1.22], 'flats' => ['Quillon Flats', 'gas', 13, 1000, 1.3], 'gantry' => ['Old Gantry', 'gas', 4, 900, 1.42],
    'cinder' => ['Cinder Hill', 'coal', 9, 1300, 1.75], 'kettles' => ['The Kettles', 'peak', 1, 800, 2.5], 'jets' => ['Meridian Jets', 'peak', 6, 600, 3.6], 'diesels' => ['The hospital diesels', 'peak', 3, 900, 6.0],
];
const MCC_GRID_WIND = [2 => 1700, 7 => 2900, 12 => 2600, 14 => 1500, 10 => 1400, 6 => 1100, 5 => 700, 1 => 500];             // the cities' own turbines, MW by city
const MCC_GRID_SUN = [13 => 2400, 3 => 1300, 6 => 1200, 11 => 1100, 5 => 900, 4 => 700, 1 => 700, 8 => 500];                 // and panels
const MCC_GRID_USE = [1 => 16, 3 => 11, 4 => 11, 9 => 9, 6 => 9, 8 => 8, 11 => 8, 2 => 7, 5 => 6, 13 => 5, 12 => 4, 7 => 3, 10 => 2, 14 => 1];   // who uses it, percent
const MCC_GRID_BREEZE = [1 => 6.6, 2 => 8.4, 3 => 6.4, 4 => 6.3, 5 => 7.4, 6 => 7.4, 7 => 9.2, 8 => 6.7, 9 => 6.5, 10 => 7.9, 11 => 6.2, 12 => 8.9, 13 => 5.9, 14 => 8.6];          // metres a second in an ordinary hour
const MCC_GRID_NAMES = [1 => 'Harrow Cross', 'Saltgate', 'Vesper', 'Cinderford', 'Highmere', 'Port Meridian', 'Skerrin', 'Saint Orrin', 'Slagworth', 'Aldervane', 'Carrow', 'Halcyon Sound', 'Quillon', 'Zero Halt'];
const MCC_GRID_CABLE = 1100;               // MW under the water, either way
const MCC_GRID_PUMP = [700, 900];          // The Hollow: MW it drinks at night and gives back in the evening
const MCC_GRID_STANDBY = 900;              // MW the city itself keeps standing by
/** The shape of a working day and of a Sunday, hour by hour, in percent of the way from the quietest to the busiest. */
const MCC_GRID_DAY = [22, 13, 7, 3, 1, 8, 32, 58, 70, 70, 68, 68, 69, 66, 64, 67, 79, 97, 100, 93, 82, 70, 54, 36];
const MCC_GRID_REST = [28, 18, 11, 6, 3, 3, 8, 20, 36, 50, 58, 63, 66, 61, 55, 54, 64, 84, 89, 82, 73, 62, 48, 34];
/** What people can do that the system feels: [the most it counts for in a day, MW for each]. */
const MCC_GRID_DEEDS = ['balanced' => [300, 10], 'restored' => [300, 15], 'sold' => [0, 0], 'stolen' => [200, 1], 'trained' => [0, 0]];

function grid_slot_of(int $now): int
{
    return intdiv($now, MCC_GRID_SLOT);
}

function grid_name(int $city): string
{
    return MCC_GRID_NAMES[$city] ?? (city_name($city) ?: 'the line');
}

/** A number from 0 to 1 that belongs to a label, and that nobody can work out from this file. */
function grid_luck(string $label): float
{
    return weather_random('grid|' . $label)(0, 999999) / 999999;
}

/** A slow wander between -1 and 1: a new figure every $every half hours and a smooth way between them. */
function grid_drift(string $label, int $slot, int $every): float
{
    static $kept = [];
    $n = intdiv($slot, $every);
    if (count($kept) > 6000) {
        $kept = [];
    }
    $a = $kept["{$label}|{$n}"] ??= grid_luck("{$label}|{$n}");
    $b = $kept["{$label}|" . ($n + 1)] ??= grid_luck("{$label}|" . ($n + 1));
    $x = (1 - cos(M_PI * ($slot - $n * $every) / $every)) / 2;
    return ($a + ($b - $a) * $x) * 2 - 1;
}

// ---- the sky

/** Metres a second at the height of a turbine. $guess leaves out what nobody could know yet. */
function grid_breeze(int $city, int $slot, bool $guess = false): float
{
    $now = $slot * MCC_GRID_SLOT;
    $w = weather_at($city, $guess ? min($now, time()) : $now);
    $v = (MCC_GRID_BREEZE[$city] ?? 6.8) * [1.17, 1.0, 0.82, 1.03][weather_season($now)];
    $near = $guess ? 0.55 * exp(-max(0, $slot - grid_slot_of(time())) / 30) : 1.0;            // what is blowing now says less about each hour after it
    $at = $guess ? min($slot, grid_slot_of(time())) : $slot;
    $v *= 1 + $near * (0.42 * grid_drift('blow', $at, 52) + 0.26 * grid_drift("wind{$city}", $at, 13) + 0.08 * grid_drift("gust{$city}", $at, 3));
    $lift = ['storm' => 1.65, 'rain' => 1.24, 'snow' => 1.12, 'cloud' => 1.04, 'clear' => 0.9, 'fog' => 0.42, 'heat' => 0.72][$w['as'] ?? $w['key']] ?? 1.0;
    return max(0.0, $v * ($guess ? 1 + ($lift - 1) * $near : $lift));
}

/** How hard that is for a turbine: 0 to 1 is the share of its full output, up to 1.5 is full output with the blades straining, and 1.5 is where they all stop to save themselves. */
function grid_blow(float $v): float
{
    return $v < 3 ? 0.0 : ($v < 12.5 ? (($v ** 3) - 27) / (12.5 ** 3 - 27) : min(1.5, 1 + ($v - 12.5) / 25));
}

/** The share of full output a turbine gives at that, if it is stopped at $cut. */
function grid_wind_share(float $blow, float $cut = 1.5): float
{
    return $blow >= $cut ? 0.0 : min(1.0, $blow);
}

/** How much of the sun a panel meets, by the hour and the date alone. $split: half of them face the morning and half the evening, so less in all, and more at breakfast and tea. */
function grid_sun_height(int $city, int $slot, bool $split = false): float
{
    $now = $slot * MCC_GRID_SLOT + 900;
    $tilt = deg2rad(23.44) * sin(2 * M_PI * ((int)date('z', $now) - 80) / 365);
    $hour = (int)date('G', $now) + (int)date('i', $now) / 60;
    $lat = deg2rad(MCC_GRID_LAT[$city] ?? 50);
    $up = fn (float $h): float => max(0.0, sin($lat) * sin($tilt) + cos($lat) * cos($tilt) * cos(deg2rad(15 * ($h - 12))));
    return $up($hour) <= 0 ? 0.0 : min(1.0, 1.02 * ($split ? 0.55 * ($up($hour - 2.2) + $up($hour + 2.2)) : $up($hour)) ** 1.1);
}

/** And what gets through to it. */
function grid_sun_share(int $city, int $slot, bool $guess = false): float
{
    $now = $slot * MCC_GRID_SLOT;
    $w = weather_at($city, $guess ? min($now, time()) : $now);
    $through = ['clear' => 1.0, 'heat' => 0.97, 'cloud' => 0.42, 'rain' => 0.24, 'snow' => 0.22, 'fog' => 0.18, 'storm' => 0.14][$w['as'] ?? $w['key']] ?? 0.5;
    if ($guess) {
        $through = 0.55 + ($through - 0.55) * exp(-max(0, $slot - grid_slot_of(time())) / 30);
    }
    return grid_sun_height($city, $slot) * $through;
}
const MCC_GRID_LAT = [1 => 51, 2 => 51, 3 => 48, 4 => 52, 5 => 46, 6 => 41, 7 => 56, 8 => 52, 9 => 53, 10 => 59, 11 => 47, 12 => 55, 13 => 36, 14 => 62];

/** The sky over all of it: ['wind' => [city => grid_blow()], 'sun' => [city => share], 'temp' => what it feels like where the people are]. */
function grid_sky(int $slot, bool $guess = false): array
{
    $out = ['wind' => [], 'sun' => [], 'temp' => 0.0];
    foreach (MCC_GRID_USE as $city => $use) {
        $out['wind'][$city] = grid_blow(grid_breeze($city, $slot, $guess));
        $out['sun'][$city] = grid_sun_share($city, $slot, $guess);
        $now = $slot * MCC_GRID_SLOT;
        $out['temp'] += $use / 100 * weather_at($city, $guess ? min($now, time()) : $now)['temp'];
    }
    return $out;
}

// ---- what is wanted, and what is there

function grid_demand(int $slot, float $temp, float $sun): float
{
    $now = $slot * MCC_GRID_SLOT;
    $h = (int)date('G', $now) + (int)date('i', $now) / 60;
    $day = (int)date('N', $now);
    $curve = $day >= 6 ? MCC_GRID_REST : MCC_GRID_DAY;
    $n = (int)floor($h);
    $shape = ($curve[$n] + ($curve[($n + 1) % 24] - $curve[$n]) * ($h - $n)) / 100;
    $dark = max(0.0, 1 - $sun * 5);
    return 8300 + ($day === 7 ? 6700 : 7500) * $shape
        + 370 * max(0, 15.5 - $temp) * (0.62 + 0.38 * $shape)            // heating
        + 230 * max(0, $temp - 23) * (0.4 + 0.6 * $shape)                 // fans, and ice
        + 850 * $dark * min(1, $shape * 1.4);                             // lamps
}

/** What a MWh of gas-fired power costs in fuel, this week more or less. */
function grid_gas(int $slot): float
{
    return 61 * (1 + 0.16 * grid_drift('gas', $slot, 48 * 9) + 0.06 * grid_drift('gasd', $slot, 48 * 2)) * [1.08, 0.97, 0.92, 1.0][weather_season($slot * MCC_GRID_SLOT)];
}

/** The price over the water. They get up an hour before us, eat later, and have a wind of their own. */
function grid_far(int $slot, bool $guess = false): float
{
    $h = (int)date('G', $slot * MCC_GRID_SLOT + 3600) + (int)date('i', $slot * MCC_GRID_SLOT) / 60;
    $shape = [30, 24, 20, 18, 20, 34, 62, 84, 88, 72, 58, 50, 44, 40, 42, 50, 64, 82, 98, 100, 90, 70, 52, 40][(int)$h];
    $blow = $guess ? 0.5 * grid_drift('farwind', min($slot, grid_slot_of(time())), 40) : grid_drift('farwind', $slot, 40);
    return max(-20, grid_gas($slot) * (0.6 + 0.95 * $shape / 100) * (1 - 0.34 * $blow));
}

/**
 * Whether a station is down in a half hour: null, or ['kind' => 'works' (planned, a fortnight between April and September) or 'trip', 'from', 'to'].
 * Each stretch of four days has a chance of a trip in it, and nobody knows before it happens.
 */
function grid_out(string $key, int $slot): ?array
{
    static $kept = [];
    $i = (int)array_search($key, array_keys(MCC_GRID_STATIONS), true);
    $year = (int)date('Y', $slot * MCC_GRID_SLOT);
    $from = $kept["w{$i}|{$year}"] ??= grid_slot_of((int)strtotime("{$year}-04-03 06:00") + ($i * 5 % 17) * 9 * 86400);
    if ($slot >= $from && $slot < $from + 14 * 48) {
        return ['kind' => 'works', 'from' => $from, 'to' => $from + 14 * 48];
    }
    $n = intdiv($slot, 192);
    foreach ([$n, $n - 1] as $k) {
        $t = $kept["{$key}|{$k}"] ??= (function () use ($key, $k): array {
            $r = weather_random("grid|trip|{$key}|{$k}");
            return $r(1, 1000) <= 130 ? [$at = $k * 192 + $r(0, 191), $at + $r(14, 70), $r(2, 24)] : [0, 0, 0];
        })();
        if ($slot >= $t[0] && $slot <= $t[1] && $t[0] > 0) {
            return ['kind' => 'trip', 'from' => $t[0], 'to' => $t[1] + 1, 'minute' => $t[2]];
        }
    }
    return null;
}

/**
 * The merit order. $offers: [[price, MW, fuel, key], ...]; $wants: the MW that must be met; $bids: [[price, MW, fuel], ...] who would buy if it is cheap
 * enough. Returns ['price', 'made' => [fuel => MW], 'by' => [key => MW], 'taken' => [fuel => MW bought by the bids], 'last' => the key that set the price, 'room', 'supply'].
 */
function grid_clear(float $wants, array $offers, array $bids = []): array
{
    foreach ($bids as [$price, $mw, $fuel]) {                    // somebody who buys under a price is the same as somebody who always buys, and sells back above it
        $offers[] = [$price, $mw, $fuel, '!' . $fuel];
    }
    usort($offers, fn (array $a, array $b): int => $a[0] <=> $b[0] ?: strcmp($a[3], $b[3]));
    $left = $need = $wants + array_sum(array_column($bids, 1));
    $made = $by = $taken = [];
    $room = -$wants;
    foreach ($bids as [, $mw, $fuel]) {
        $taken[$fuel] = ($taken[$fuel] ?? 0) + $mw;
    }
    [$price, $last] = [MCC_GRID_LOW, ''];
    foreach ($offers as [$ask, $mw, $fuel, $key]) {
        $bid = $key[0] === '!';
        $room += $bid ? 0 : $mw;
        $run = min($mw, max(0.0, $left));
        if ($run <= 0) {
            continue;
        }
        $left -= $run;
        $of = $ask + abs($ask) * 0.09 * $run / max(1, $mw);                             // the last few megawatts of a station are its worst
        if ($of >= $price) {                                                          // and may ask more than the next one's first: wanting more never makes it cheaper
            [$price, $last] = [$of, $key];
        }
        if ($bid) {
            $taken[$fuel] -= $run;
        } else {
            $made[$fuel] = ($made[$fuel] ?? 0) + $run;
            $by[$key] = ($by[$key] ?? 0) + $run;
        }
    }
    $thin = $room / max(1, $wants);
    if ($thin < 0.075) {
        $price += 450 * ((0.075 - max(0, $thin)) / 0.075) ** 2.6;             // little to spare: whoever is left can name a figure
    }
    if ($left > 0.5) {
        $price = MCC_GRID_TOP;
    }
    return ['price' => max(MCC_GRID_LOW, min(MCC_GRID_TOP, $price)), 'made' => $made, 'by' => $by, 'taken' => array_filter($taken, fn ($v) => $v > 0.5), 'last' => $last, 'room' => $room, 'supply' => $need - max(0, $left) - array_sum($taken)];
}

/** What a power of Living.php that holds a city adds to what a gas or coal station there asks: [station => power]. */
function grid_sway(): array
{
    if (!function_exists('living_on') || !living_on()) {
        return [];
    }
    $held = living_state()['c'] ?? [];
    $out = [];
    foreach (MCC_GRID_STATIONS as $key => [, $fuel, $city]) {
        $by = (string)($held[$city]['h'] ?? '');
        if (in_array($fuel, ['gas', 'coal'], true) && isset(MCC_POWERS[$by])) {
            $out[$key] = $by;
        }
    }
    return $out;
}

/**
 * One half hour, whole. A plain function of its arguments and the city's secret. $own is grid_owned(); $in: 'lab' MW, 'deeds' => [what => n], 'sway',
 * 'dark' => the share of the city that is cut off by something else tonight, and why; 'guess' for a half hour that has not come.
 */
function grid_work(int $slot, array $own = [], array $in = []): array
{
    $guess = $in['guess'] ?? false;
    $sky = $in['sky'] ?? grid_sky($slot, $guess);
    $gas = grid_gas($slot);
    $far = grid_far($slot, $guess);
    $now = $slot * MCC_GRID_SLOT;
    $half = (int)date('G', $now) * 2 + intdiv((int)date('i', $now), 30);
    $deeds = $in['deeds'] ?? [];
    $lean = fn (string $what): float => min(MCC_GRID_DEEDS[$what][0], MCC_GRID_DEEDS[$what][1] * ($deeds[$what] ?? 0));
    $wants = grid_demand($slot, $sky['temp'], $sky['sun'][1]) * ($guess ? 1 : 1 + 0.014 * grid_drift('use', $slot, 5)) + ($in['lab'] ?? 0) + $lean('stolen');
    $offers = $bids = [];
    $made = ['wind' => 0.0, 'sun' => 0.0];
    foreach (MCC_GRID_WIND as $city => $mw) {
        $made['wind'] += $mw * grid_wind_share($sky['wind'][$city]);
    }
    foreach (MCC_GRID_SUN as $city => $mw) {
        $made['sun'] += $mw * $sky['sun'][$city];
    }
    $made['wind'] += $mine['wind'] = array_sum(array_map(fn (int $c, float $mw): float => $mw * grid_wind_share($sky['wind'][$c] ?? 0), array_keys($own['wind'] ?? []), $own['wind'] ?? []));
    $made['sun'] += $mine['sun'] = array_sum(array_map(fn (int $c, float $mw): float => $mw * ($sky['sun'][$c] ?? 0), array_keys($own['solar'] ?? []), $own['solar'] ?? []));
    $offers[] = [-12, $made['wind'], 'wind', 'wind'];
    $offers[] = [-4, $made['sun'], 'sun', 'sun'];
    $trip = null;
    $down = [];
    $sway = $in['sway'] ?? [];
    foreach (MCC_GRID_STATIONS as $key => [$name, $fuel, $city, $mw, $ask]) {
        $out = grid_out($key, $slot);
        if ($guess && $out !== null && $out['kind'] === 'trip' && $out['from'] > grid_slot_of(time())) {
            $out = null;
        }
        if ($out !== null && $out['kind'] === 'trip' && $out['from'] === $slot) {
            $trip ??= [$key, $mw, $out['minute']];                 // it was there when the half hour was sold
        } elseif ($out !== null) {
            $down[$key] = $out['kind'];
            continue;
        }
        $offers[] = [($fuel === 'nuke' ? -40 : ($ask > 5 && $fuel === 'water' ? $ask : $ask * $gas)) * (isset($sway[$key]) ? 1.05 : 1), $mw, $fuel, $key];
    }
    $offers[] = [$far + 4, MCC_GRID_CABLE, 'cable', 'cable'];
    $bids[] = [$far - 4, MCC_GRID_CABLE, 'cable'];
    $half >= 32 && $half < 42 ? $offers[] = [$gas * 1.5, MCC_GRID_PUMP[1], 'store', 'hollow'] : null;
    $half >= 1 && $half < 12 ? $bids[] = [$gas * 0.93, MCC_GRID_PUMP[0], 'store'] : null;
    // what players have told their plant to do
    foreach ($own['peak'] ?? [] as [$bid, $mw]) {
        $offers[] = [$bid, $mw, 'peak', "own{$bid}"];
    }
    $net = $own['batt'][$half] ?? 0;
    $net > 0 ? $offers[] = [-50, $net, 'store', 'ownbatt'] : $wants -= $net;
    $net = $own['cable'][intdiv($half, 12)] ?? 0;
    $net > 0 ? $offers[] = [-50, $net, 'cable', 'owncable'] : $wants -= $net;
    $extra = $lean('restored');
    $extra > 0 ? $offers[] = [$gas * 1.2, $extra, 'gas', 'crews'] : null;

    $c = grid_clear($wants, $offers, $bids);
    // how heavy the system is: big machines turning keep the frequency up by their own weight. Wind, sun and cables weigh nothing
    $heavy = array_sum(array_intersect_key($c['made'], ['nuke' => 1, 'gas' => 1, 'coal' => 1, 'water' => 1, 'peak' => 1])) * 5 + 14000;
    $stand = MCC_GRID_STANDBY + ($own['reserve'] ?? 0) + $lean('balanced');
    $biggest = 1200;
    $need = $biggest * (52000 / $heavy) ** 0.7;
    $pay = 88 * max(0.3, min(4, ($need / $stand) ** 2.6));                    // cents for a MW for an hour of standing by
    $hz = 49950 + (int)round(40 * grid_luck("hz|{$slot}"));
    if ($trip !== null && ($c['by'][$trip[0]] ?? 0) < 200) {
        $trip = null;                                                             // it was not running, so nobody noticed
    }
    if ($trip !== null) {
        $hz = (int)round(50000 - 470 * ($c['by'][$trip[0]] / 1000) * (1100 / $stand) * (52000 / $heavy) ** 0.5);
    }
    $thin = $c['room'] / max(1, $wants);
    if ($thin < 0) {
        $hz = min($hz, (int)max(48750, 49600 + 9000 * $thin));
    }
    $state = $thin < 0 || $hz < 48900 ? 2 : ($thin < 0.075 || $trip !== null ? 1 : 0);
    $supply = $c['supply'];
    if (($in['dark'] ?? 0) > 0) {
        $state = 2;
        $supply *= 1 - $in['dark'];
    }
    $mix = [];
    foreach (array_keys(MCC_GRID_FUELS) as $f) {
        $v = (int)round(($c['made'][$f] ?? 0) - ($c['taken'][$f] ?? 0));
        $v !== 0 && $mix[$f] = $v;
    }
    if (($own['batt'][$half] ?? 0) < 0) {
        $mix['store'] = (int)round(($mix['store'] ?? 0) + $own['batt'][$half]);
    }
    if (($own['cable'][intdiv($half, 12)] ?? 0) < 0) {
        $mix['cable'] = (int)round(($mix['cable'] ?? 0) + $own['cable'][intdiv($half, 12)]);
    }
    $row = ['slot' => $slot, 'demand' => (int)round($wants), 'supply' => (int)round(min($wants, $supply)), 'room' => (int)round($c['room']), 'price' => (int)round($c['price']), 'hz' => $hz, 'state' => $state,
        'trip' => $trip[0] ?? '', 'trip_at' => $trip[2] ?? 0, 'wind' => $sky['wind'], 'sun' => $sky['sun'], 'far' => (int)round($far), 'gas' => (int)round($gas), 'res' => (int)round($pay), 'mix' => $mix, 'by' => array_map(fn ($v): int => (int)round($v), $c['by']), 'last' => $c['last'], 'temp' => $sky['temp'], 'down' => $down, 'why' => ''];
    $row['why'] = ($in['dark'] ?? 0) > 0 ? (string)$in['dark_why'] : grid_why($row);
    return $row;
}

/** Why it is as it is, in a sentence. */
function grid_why(array $r): string
{
    $share = fn (string $f): float => ($r['mix'][$f] ?? 0) / max(1, $r['demand']);
    $pick = fn (array $of): string => $of[(int)(grid_luck('why|' . intdiv($r['slot'], 5)) * (count($of) - 0.001))];
    $green = $share('wind') + $share('sun');
    $down = count($r['down']);
    return match (true) {
        $r['trip'] !== '' => MCC_GRID_STATIONS[$r['trip']][0] . $pick([' has tripped. Everything still turning has slowed down a little to cover for it.', ' fell off the bars without a word. The reserve caught it.', ' has gone, all of it, in the time it takes to say so.']),
        $r['room'] < 0 => $pick(['There is not enough. Some streets are taking turns in the dark.', 'More is wanted than there is. The control room is choosing who waits.', 'Every station that can run is running, and it does not reach.']),
        $r['state'] === 1 => $r['temp'] < 6 && $share('wind') < 0.1 ? $pick(['Cold, dark and hardly a breath of wind. There is very little to spare.', 'Everybody has the heating on and the turbines are standing still.', 'A still frost. The dear stations have been got out of bed.'])
            : ($down > 2 ? "{$down} stations are down at once, and the rest are being asked nicely." : $pick(['There is not much to spare. Kettles are being counted.', 'It adds up, but only just.', 'The margin would fit in a van.'])),
        $r['price'] <= 0 => $pick(['There is more than anybody wants. They will pay you to leave the oven on.', 'The wind does not know when to stop. Power is worth less than nothing.', 'Too much sun and nobody home. The price has gone through the floor.']),
        $green > 0.6 => $share('sun') > $share('wind') ? $pick(['The sun is doing most of it, and wants no thanks.', 'Every roof with a panel on it is earning.']) : $pick(['The wind is doing most of it.', 'It is blowing hard and the gas stations are mostly watching.', 'A good night to be a turbine.']),
        ($r['mix']['cable'] ?? 0) < -900 => $pick(['We are selling to the Far Shore. They are paying more than we are.', 'It is going out under the water as fast as the cable will take it.']),
        ($r['mix']['cable'] ?? 0) > 1200 && $r['price'] > $r['gas'] => $pick(['A good part of it is coming under the water, from people who had it to spare.', 'The Far Shore is lighting one street in ten tonight.']),
        $r['price'] > $r['gas'] * 1.5 => $pick(['Busy. ' . (MCC_GRID_STATIONS[$r['last']][0] ?? 'Somebody dear') . ' is running, and everybody is paid what the last one asked.', 'The cheap ones are flat out, so the dear ones have been woken.']),
        $r['demand'] < 11500 => $pick(['Hardly anybody is up. The big sets hum to themselves.', 'The city is asleep with the fridge on.', 'A quiet hour. Batteries are filling.']),
        default => $pick(['An ordinary half hour. ' . (MCC_GRID_STATIONS[$r['last']][0] ?? 'A gas station') . ' is setting the price.', 'Steady. Gas is filling in whatever the weather leaves out.', 'Nothing to report, which is how the control room likes it.']),
    };
}

// ---- keeping it

/** The plant players have running, added up as the system sees it. Whatever nobody has looked at for a fortnight has shut itself down (GridMarket.php), and so has what owes all it may. */
function grid_owned(int $slot): array
{
    global $db;
    $out = ['wind' => [], 'solar' => [], 'peak' => [], 'batt' => array_fill(0, 48, 0.0), 'cable' => [0.0, 0.0, 0.0, 0.0], 'reserve' => 0.0];
    $rows = $db->all("SELECT `kind`, `city`, `mode`, `bid`, `plan`, SUM(`kw`) / 1000 AS `mw` FROM `v4_grid_plants` WHERE `settled` >= ? AND NOT (`out_from` <= ? AND `out_to` > ?) AND `kind` <> 'nuke' AND `due` > -`paid` * " . MCC_GRID_OWES . " GROUP BY `kind`, `city`, `mode`, `bid`, `plan`", [max(0, $slot - MCC_GRID_AWAY), $slot, $slot]);
    foreach ($rows as $r) {
        $mw = 0.95 * (float)$r['mw'];
        if ($r['mode'] === 'reserve') {
            $out['reserve'] += $mw;
            continue;
        }
        switch ($r['kind']) {
            case 'wind':
            case 'solar':
                $out[$r['kind']][(int)$r['city']] = ($out[$r['kind']][(int)$r['city']] ?? 0) + $mw;
                break;
            case 'peak':
                $out['peak'][] = [(int)$r['bid'], $mw];
                break;
            case 'batt':
                foreach (grid_battery_plan((string)$r['plan']) as $half => $way) {
                    $out['batt'][$half] += $way * $mw;
                }
                break;
            case 'cable':
                for ($i = 0; $i < 4; $i++) {
                    $out['cable'][$i] += $mw * (['i' => 1, 'o' => -1][$r['plan'][$i] ?? '-'] ?? 0);
                }
        }
    }
    return $out;
}

/** What else is going on that the system feels in a half hour. Only for the one that is beginning: nobody writes down what the laboratories drew last Tuesday. */
function grid_around(int $slot, bool $live): array
{
    global $db;
    $now = $slot * MCC_GRID_SLOT;
    $in = ['lab' => function_exists('lab_power') ? max(0, min(2500, (int)backstage(fn () => lab_power($live ? time() : $now), 0))) : 0, 'deeds' => []];
    foreach ($db->all('SELECT `what`, SUM(`n`) AS `n` FROM `v4_grid_deeds` WHERE `day` = ? GROUP BY `what`', [intdiv($now, 86400)]) as $d) {
        $in['deeds'][$d['what']] = (int)$d['n'];
    }
    if ((happening_now($now)['key'] ?? '') === 'blackout') {
        $in += ['dark' => 0.12, 'dark_why' => 'A substation has gone, and the lights with it, from the river to the hill. The stations are fine. They have nobody to send it to.'];
    }
    $night = $live && function_exists('blackout_next') && !blackout_shut() ? backstage(fn () => blackout_next()) : null;
    if ($night !== null && $night['starts'] <= time() && $night['ends'] > time()) {
        $in = ['dark' => 0.6, 'dark_why' => 'The power is out across the city. Every station is sitting on its own bars, waiting to be asked back on, one street at a time.'] + $in;
    }
    return $in;
}

/** Work out the half hours that have begun since anybody last did, each once. Returns how many. */
function grid_tick(?int $now = null): int
{
    global $db, $set;
    $now ??= time();
    $slot = grid_slot_of($now);
    $did = $db->transaction(function () use ($db, $slot): array {
        $house = $db->row('SELECT * FROM `v4_grid_house` WHERE `id` = 1 FOR UPDATE');
        $last = (int)($house['slot'] ?? 0);
        if ($house === null || $last >= $slot) {
            return [0, null];
        }
        $from = $last === 0 ? $slot - MCC_GRID_FIRST + 1 : $last + 1;
        $to = min($slot, $from + MCC_GRID_BATCH - 1);
        $sway = grid_sway();
        $rows = [];
        $row = [];
        for ($s = $from; $s <= $to; $s++) {
            $row = grid_work($s, grid_owned_at($s, $from), grid_around($s, $s === $slot) + ['sway' => $sway]);
            array_push($rows, ...grid_pack($row));
        }
        foreach (array_chunk($rows, 16 * 60) as $some) {
            $db->run('INSERT IGNORE INTO `v4_grid_slots` (`slot`, `demand`, `supply`, `room`, `price`, `hz`, `state`, `trip`, `trip_at`, `wind`, `sun`, `far`, `gas`, `res`, `mix`, `why`) VALUES ' . implode(', ', array_fill(0, intdiv(count($some), 16), '(' . implode(', ', array_fill(0, 16, '?')) . ')')), $some);
        }
        $top = $row['price'] > (int)$house['top'] || (int)$house['top_at'] < $slot - 48 * 30;       // the dearest half hour for a month
        [$said, $news] = grid_news($row, json_decode((string)$house['said'], true) ?: [], $last > 0 && $to === $slot);
        $db->exec('UPDATE `v4_grid_house` SET `slot` = ?, `top` = ?, `top_at` = ?, `said` = ? WHERE `id` = 1', [$to, $top ? $row['price'] : (int)$house['top'], $top ? $row['slot'] : (int)$house['top_at'], json_encode($said)]);
        $to % 48 === 0 && $db->exec('DELETE FROM `v4_grid_slots` WHERE `slot` < ?', [$to - MCC_GRID_KEEP * 48]) + $db->exec('DELETE FROM `v4_grid_deeds` WHERE `day` < ?', [intdiv($to, 48) - 60]);
        return [$to - $from + 1, $row, $news, $to];
    });
    if ($did[0] > 0) {
        $did[2] !== '' && !isset(city_shut()['grid']) && wire_post('event', 0, $did[2]);
        $due = (string)($did[3] === $slot ? ($slot + 1) * MCC_GRID_SLOT : $now);
        $note = $did[3] === $slot ? grid_note_key($did[1]) : '';
        foreach (['engine_grid_due' => $due, 'engine_grid_note' => $note] as $k => $v) {
            if (($set[$k] ?? null) !== $v) {
                $db->exec('UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = ?', [$v, $k]);
                $set[$k] = $v;
            }
        }
    }
    return $did[0];
}

/** grid_owned() asked once for all the half hours of one go: nothing players do can fall between them, because whatever they do brings the clock up to date first. */
function grid_owned_at(int $slot, int $from): array
{
    static $kept = [];
    if (($kept[0] ?? null) !== $from || $slot === $from) {
        $kept = [$from, grid_owned($slot)];
    }
    return $kept[1];
}

/** All the way up to now. For anything that changes plant: what was set before must have counted for every half hour that has begun. */
function grid_up_to_date(?int $now = null): void
{
    for ($i = 0; $i < 60 && grid_tick($now) === MCC_GRID_BATCH; $i++) {
        continue;
    }
}

/** The values of a row, in the order of the table. */
function grid_pack(array $r): array
{
    $hundred = fn (array $of): string => implode(',', array_map(fn (int $c): int => (int)round(100 * ($of[$c] ?? 0)), range(1, 14)));
    return [$r['slot'], $r['demand'], $r['supply'], $r['room'], $r['price'], $r['hz'], $r['state'], $r['trip'], $r['trip_at'], $hundred($r['wind']), $hundred($r['sun']), $r['far'], $r['gas'], $r['res'], json_encode(['m' => $r['mix'], 'b' => array_filter(array_intersect_key($r['by'], MCC_GRID_STATIONS + ['hollow' => 1]))]), substr($r['why'], 0, 200)];
}

/** And back: numbers as numbers, wind and sun as shares by city, 'mix' and 'by'. */
function grid_unpack(array $r): array
{
    foreach (['slot', 'demand', 'supply', 'room', 'price', 'hz', 'state', 'trip_at', 'far', 'gas', 'res'] as $k) {
        $r[$k] = (int)$r[$k];
    }
    foreach (['wind', 'sun'] as $k) {
        $r[$k] = array_combine(range(1, 14), array_map(fn ($v): float => (int)$v / 100, array_pad(array_slice(explode(',', (string)$r[$k]), 0, 14), 14, 0)));
    }
    $mix = json_decode((string)$r['mix'], true) ?: [];
    $r['mix'] = $mix['m'] ?? [];
    $r['by'] = $mix['b'] ?? [];
    return $r;
}

/** The half hour we are in, whole. One question to the database; without a row (nobody has been about) it is worked out without players' plant. */
function grid_row(?int $now = null): array
{
    global $db;
    static $kept = [];
    $slot = grid_slot_of($now ?? time());
    if (!isset($kept[$slot])) {
        $r = $db->row('SELECT * FROM `v4_grid_slots` WHERE `slot` = ?', [$slot]);
        if ($r === null) {
            return grid_work($slot, [], ['lab' => function_exists('lab_power') ? max(0, min(2500, (int)lab_power($now))) : 0]);
        }
        $kept = [$slot => grid_unpack($r)];
    }
    return $kept[$slot];
}

/** The state of the system for anybody who asks: see the head of this file. */
function grid_now(?int $now = null): array
{
    $now ??= time();
    $r = grid_row($now);
    return ['hz' => grid_hz($r, $now), 'price' => $r['price'], 'demand' => $r['demand'], 'supply' => $r['supply'], 'state' => MCC_GRID_STATES[$r['state']], 'why' => $r['why']];
}

/** The frequency at a second of a half hour. It is never still: people switch things on. After a trip it falls in ten seconds and takes minutes to come back. */
function grid_hz(array $r, int $now): float
{
    $base = 50.0 + 0.045 * sin($now / 23.0) + 0.03 * sin($now / 7.3 + 1) + 0.025 * sin($now / 61.0 + 2);
    if ($r['trip'] !== '') {
        $t = $now - $r['slot'] * MCC_GRID_SLOT - $r['trip_at'] * 60;
        $deep = 50 - $r['hz'] / 1000;
        if ($t >= 0) {
            $base -= $deep * ($t < 10 ? $t / 10 : ($t < 70 ? 1 - 0.55 * ($t - 10) / 60 : 0.45 * exp(-($t - 70) / 200)));
        }
    } elseif ($r['room'] < 0) {
        $base -= 50 - $r['hz'] / 1000;
    }
    return round(max(48.5, min(50.3, $base)), 3);
}

/** What somebody did for the system or against it. Kept by the day, and felt from the next half hour. */
function grid_deed(int $userid, string $what, int $n): void
{
    global $db;
    if (!isset(MCC_GRID_DEEDS[$what]) || $n < 1) {
        return;
    }
    $db->run('INSERT INTO `v4_grid_deeds` (`day`, `what`, `userid`, `n`) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE `n` = LEAST(1000000, `n` + VALUES(`n`))', [intdiv(time(), 86400), $what, $userid, min($n, 1000000)]);
}

// ---- what the city hears

/** The skyline's note for a half hour, kept in the settings so that no page asks for it: "slot|kind|figure|station". */
function grid_note_key(array $r): string
{
    $kind = match (true) { ($r['trip'] !== '') => 'trip', $r['state'] === 2 => $r['room'] < 0 ? 'short' : '', $r['state'] === 1 && $r['price'] >= 200 => 'tight', $r['price'] <= 0 => 'free', $r['price'] >= 200 => 'dear', default => '' };
    return $kind === '' ? '' : "{$r['slot']}|{$kind}|{$r['price']}|{$r['trip']}";
}

const MCC_GRID_LINES = [
    'trip' => ['{s} has tripped. The lamps dipped, and came back looking guilty', 'Every light in the city blinked. That was {s}', '{s} is off. Somebody in a control room has put down a sandwich'],
    'short' => ['There is not enough power to go round. Your street is on the list', 'They are switching districts off by turns. Have a candle ready', 'The city wants more than there is. ${p} a megawatt hour, and rising'],
    'tight' => ['Power is short tonight: ${p} a megawatt hour', 'The lamps are a little yellow. There is not much to spare', 'Everybody has the heating on. The dear stations are running'],
    'dear' => ['Electricity is ${p} a megawatt hour. Somebody is having a good evening', 'Power is dear: ${p}. Turn something off'],
    'free' => ['They are paying people to use electricity. Leave the oven on', 'Too much wind, and nobody to sell it to. Power is free', 'The price of power has gone below nothing. Put the big light on'],
];

/** The line on the skyline. It costs nothing: the note came with the settings. */
function grid_scene(array $ir): string
{
    global $set;
    [$slot, $kind, $price, $station] = array_pad(explode('|', (string)($set['engine_grid_note'] ?? '')), 4, '');
    $now = time();
    if ((int)$slot !== grid_slot_of($now) || !isset(MCC_GRID_LINES[$kind]) || isset(city_shut()['grid'])) {
        return '';
    }
    $lines = MCC_GRID_LINES[$kind];
    return "<a href='grid.php'>" . strtr($lines[(int)$slot % count($lines)], ['{p}' => number_format((int)$price), '{s}' => MCC_GRID_STATIONS[$station][0] ?? 'A station']) . '</a>';
}

/** What goes on the Wire: once in twenty hours for each kind of thing, and only what is happening now. Returns [when each was said last, the line or '']. */
function grid_news(array $r, array $said, bool $live): array
{
    $kind = $live ? explode('|', grid_note_key($r) . '|')[1] : '';
    if (!in_array($kind, ['trip', 'short', 'free'], true) || ($said[$kind] ?? 0) > $r['slot'] - 40) {
        return [$said, ''];
    }
    $n = ($said['n'] ?? 0) + 1;
    $name = MCC_GRID_STATIONS[$r['trip']][0] ?? '';
    $of = ['trip' => ["{$name} went off the bars at full load. The lights dipped from the harbour to the hills and stayed on", "{$name} has tripped. The frequency touched " . number_format($r['hz'] / 1000, 2) . ' and somebody at the control room touched wood', "Lost: one power station, answering to {$name}. The reserve caught it before most people had looked up"],
        'short' => ['There is not enough electricity. Districts are being switched off by turns, an hour each, and nobody agrees whose turn it is', 'The control room has started shedding streets. Power is changing hands at $' . number_format($r['price']) . ' a megawatt hour'],
        'free' => ['There is so much wind and sun that electricity costs less than nothing. The laundries are running empty for the money', 'Power has gone below zero. Owners of batteries are being insufferable about it', 'They are paying people to take electricity away. Bring a bucket']][$kind];
    return [[$kind => $r['slot'], 'n' => $n] + $said, $of[$n % count($of)]];
}

/** Whoever loads the first page of a half hour has it worked out when their page has gone. */
function grid_clock(array $ir): string
{
    global $set;
    if (isset($set['engine_grid_due']) && time() >= (int)$set['engine_grid_due']) {
        register_shutdown_function(fn () => backstage(fn () => grid_tick()));
    }
    return '';
}

$GLOBALS['mcc_scene_notes'] ??= [];
array_unshift($GLOBALS['mcc_scene_notes'], 'grid_clock');
$GLOBALS['mcc_scene_notes'][] = 'grid_scene';
