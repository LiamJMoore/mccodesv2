<?php
declare(strict_types=1);

/**
 * LMCodes: the meter. What a player's home, companies, cellar, coin wallet and island use in a week, and one bill for all of it (meter.php).
 *
 * NOBODY IS BILLED WHO HAS NOT SIGNED. Until then the city pays, as it always has, and the page says what it would come to. Below level
 * MCC_METER_LEVEL there is nothing to sign. Whoever signs gets a bill once a week, and with it whatever a supply of their own is good for:
 * the choice of a deal, insulation, panels, a battery in the garage that keeps a window lit in a blackout, and a shorter stay in hospital.
 *
 * ONE BILL AT A TIME. The meter is read up to the end of the week it is in, whenever its owner next looks, and stops there until that bill is
 * paid. So weeks away are never added up, there is no interest, and nobody can owe more than one bill. The city also caps it: a week never comes to
 * more than MCC_METER_CAP percent of one day's work at the player's level, whatever they own. Not paying costs the good things, and nothing else.
 *
 * THE SUMS are those of a real electricity market, made small. A half hour is the unit. What a MWh costs in it is set by the last power station
 * that had to run (meter_model()): cheap when it blows or in the small hours, dear on a still, cold evening. With engine/mods/Grid.php there the
 * price is its price: the first person to look in a half hour writes it down (v4_meter_prices), and bills are made of that. Each thing that uses
 * power has its own shape over the day, some of which can be moved; panels make what the sky lets them; a battery fills in the cheapest hours and
 * empties in the dearest. meter_day() does all of it for one day and is a plain function, so the page can say what the same week would have cost on
 * another deal, or with thicker walls, and be right.
 *
 * Whole days only are ever put on the meter, at whatever was chosen at the end of them. So looking often costs nothing.
 *
 * For other parts of the game:
 *     meter_use($userid, 'lab', 1.5)    put 1.5 MWh on somebody's bill at their own price now; the dollars added
 *     meter_good($userid)               true while they have signed and owe nothing old. What runs on a bill should stop when this is false
 *     meter_lit($userid)                their window stays lit when the city's do not
 *
 * Going round the meter is MeterWire.php, the railway MeterLine.php, the drawings MeterArt.php, the words engine/meter/words.php.
 * tools/dev/meter_sim.php prints what it all comes to beside a day's work.
 */
require_once __DIR__ . '/Payday.php';
const MCC_METER_LEVEL = 5;
const MCC_METER_CAP = 10;                  // percent of ONE day's work: the most that a whole week can come to
const MCC_METER_CAP_USE = 300;             // the same for all of a bill, with what meter_use() put on it
const MCC_METER_GRACE = 3 * 86400;         // a bill this old and not paid, and the good things stop
const MCC_METER_LATE = 7 * 86400;          // and after this it is called late, to their face
const MCC_METER_SWITCH = 7 * 86400;        // between changes of deal
const MCC_METER_FIX = 28;                  // days a fixed price is good for
const MCC_METER_LEAVE = 0.4;               // percent of a day's work, to get out of it early
const MCC_METER_STAND = ['home' => 110, 'cellar' => 60, 'firm' => 180, 'late' => 180, 'isle' => 350, 'coin' => 0];     // cents a day, for being connected
/** What a home uses in a week, by its will bar, in kWh: old houses, all electric, and draughty. Between two of them, a straight line. */
const MCC_METER_HOMES = [100 => 180, 150 => 260, 220 => 360, 320 => 560, 450 => 900, 620 => 1700, 850 => 3000, 1200 => 6000, 1700 => 14000, 2500 => 30000, 3350 => 55000, 3850 => 90000, 4400 => 120000, 5000 => 180000];
/** A company of size 1 in a week, in kWh, and whether it lives at night. */
const MCC_METER_FIRMS = ['stand' => [120, 0], 'cart' => [200, 0], 'garage' => [1200, 0], 'laundry' => [4500, 0], 'press' => [5500, 1], 'brewery' => [7000, 0], 'club' => [6000, 1], 'trucks' => [5000, 0], 'studio' => [14000, 0],
    'ships' => [16000, 0], 'mine' => [70000, 0], 'airline' => [45000, 0], 'casino' => [60000, 1], 'rig' => [3000, 0]];
const MCC_METER_CELLAR = [500, 350];       // kWh a week: the place, and each barrel in it
const MCC_METER_COIN = 90;                 // the small machine in the corner that keeps a wallet in step
const MCC_METER_ISLE = [1500, 3000];       // kWh a week for the deed, and dollars spent on it for one more
/** Name, what can be moved to another hour (percent), and how much of the day's use falls in each hour. */
const MCC_METER_KINDS = [
    'home' => ['Your home', 30, [55, 50, 45, 45, 45, 50, 80, 120, 125, 100, 90, 90, 100, 95, 90, 105, 140, 180, 190, 175, 150, 130, 100, 75]],
    'cellar' => ['The cellar', 60, [100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100]],
    'firm' => ['Your companies, by day', 15, [30, 30, 30, 30, 30, 45, 90, 150, 185, 190, 190, 185, 170, 180, 185, 180, 165, 130, 80, 55, 45, 40, 35, 30]],
    'late' => ['Your companies, by night', 5, [190, 185, 160, 110, 60, 35, 30, 30, 35, 45, 55, 60, 70, 75, 80, 85, 95, 110, 130, 150, 170, 185, 195, 195]],
    'coin' => ['Your coin wallet', 80, [100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100]],
    'isle' => ['Your island', 40, [60, 55, 55, 55, 55, 60, 75, 95, 110, 115, 125, 130, 130, 130, 125, 120, 120, 130, 140, 140, 125, 105, 85, 70]],
];
/** What other parts of the game may put on a bill: what it is called there. Anything else is "Other machines". */
const MCC_METER_USES = ['lab' => 'The halls', 'mate' => 'Your machine', 'coins' => 'Coins', 'control' => 'The control room'];
const MCC_METER_HABITS = ['any' => ['Whenever', 'The kettle goes on when you want tea.'], 'night' => ['In the small hours', 'Washing, barrels and boilers between midnight and seven.'], 'watch' => ['When it is cheapest', 'The seven cheapest hours of each day, whatever they are.']];
const MCC_METER_MOVES = 7;                 // hours a day that things are moved into
/** What is done to the house: prices are for each step. Insulation is priced by the size of the house: tenths of a cent for each of its kWh a week, and percent off. */
const MCC_METER_LAMPS = [200, 8];
const MCC_METER_LAG = [1 => [260, 10, 'Draught strips'], 2 => [520, 20, 'The loft, done properly'], 3 => [780, 30, 'The walls']];
const MCC_METER_PANELS = [1 => [450, 2, 'Two panels on the shed'], 2 => [1600, 8, 'A roof of them'], 3 => [7500, 40, 'Every roof you have'], 4 => [42000, 250, 'A field, and some sheep']];        // price, kW in full sun
const MCC_METER_BATTERY = [1 => [500, 6, 'A box on the garage wall'], 2 => [2600, 40, 'A cabinet where the bicycle was'], 3 => [14000, 250, 'The whole back of the garage']];                      // price, kWh
const MCC_METER_KEEPS = 90;                // percent of what goes into a battery that comes out
const MCC_METER_SENT = 4.0;                // cents for a kWh sent back
const MCC_METER_SKY = ['clear' => 100, 'heat' => 100, 'cloud' => 45, 'rain' => 25, 'fog' => 30, 'storm' => 20, 'snow' => 20];       // percent of the sun that gets through
const MCC_METER_BLOW = ['storm' => 95, 'rain' => 62, 'snow' => 40, 'cloud' => 48, 'clear' => 30, 'heat' => 14, 'fog' => 6];         // how hard it blows, for a kind of sky
const MCC_METER_TOP = 75.0;                // cents a kWh: the most Loose Volt may ask

function meter_words(string $of): array
{
    static $words = null;
    $words ??= require dirname(__DIR__) . '/meter/words.php';
    return $words[$of];
}

/** One of a list, by the week: the same for everybody, and never the same two weeks running. */
function meter_weekly(array $list, int $now, int $plus = 0): string
{
    return $list[(meter_week_no($now) + $plus) % count($list)];
}

/** Weeks since a Monday long ago. */
function meter_week_no(int $now): int
{
    return intdiv((int)round((meter_monday($now) - (int)strtotime('2024-01-01')) / 86400), 7);
}

function meter_monday(int $now): int
{
    return (int)strtotime('monday this week', $now);
}

function meter_midnight(int $now): int
{
    return (int)strtotime('today', $now);
}

/** Cents as money: "$1,240", or "$3.20" while it is small. */
function meter_cash(float $cents): string
{
    $d = $cents / 100;
    return ($d < 0 ? '&minus;' : '') . '$' . number_format(abs($d), abs($d) < 20 ? 2 : 0);
}

/** "26.4c", for a kWh. */
function meter_c(float $cents): string
{
    return ($cents < 0 ? '&minus;' : '') . number_format(abs($cents), 1) . 'c';
}

// ---------------------------------------------------------------- what the city pays

/**
 * Dollars for a MWh in the half hour that begins at $at, by the ordinary rules of a market: how much is wanted at that hour, on that weekday, at that
 * time of year; less what the wind and the sun are giving, which costs nothing to run; and the rest from whatever is next cheapest, of which the
 * last one needed sets the price for everybody. A plain function of the time and the weather.
 */
function meter_model(int $at): float
{
    static $want = [66, 63, 61, 60, 61, 65, 75, 88, 93, 92, 91, 91, 91, 90, 89, 91, 97, 100, 99, 96, 91, 85, 77, 70];
    $h = (int)date('G', $at);
    $doy = (int)date('z', $at);
    $need = $want[$h] / 100 * (1 + 0.16 * cos(2 * M_PI * ($doy - 15) / 365)) * ((int)date('N', $at) > 5 ? 0.9 : 1);
    $sky = meter_sky($at);
    $r = art_random(intdiv($at, 21600) * 7 + 3);
    $wind = 0.6 * MCC_METER_BLOW[$sky] / 100 + 0.4 * $r(0, 100) / 100;
    $rest = $need - 0.36 * $wind - 0.2 * meter_sun($at) * MCC_METER_SKY[$sky] / 100;
    $price = 26 + 95 * max(0, $rest) ** 2.6 + ($rest > 1 ? 1300 * ($rest - 1) : 0) - ($rest < 0.36 ? 420 * (0.36 - $rest) : 0);
    return round(max(-30, min(400, $price)), 1);
}

function meter_sky(int $at): string
{
    $k = weather_sky(1, intdiv($at, 3600))[0];
    return isset(MCC_METER_SKY[$k]) ? $k : 'cloud';
}

/** How much sun there would be under a clear sky, 0 to 1, by the hour and the time of year. */
function meter_sun(int $at): float
{
    $year = cos(2 * M_PI * ((int)date('z', $at) - 172) / 365);
    $long = 12 + 4.4 * $year;
    $from = (int)date('G', $at) + (int)date('i', $at) / 60 + 0.25 - 12.5;
    return abs($from) >= $long / 2 ? 0.0 : cos(M_PI * $from / $long) * (0.525 + 0.275 * $year);
}

/** What the grid says this half hour, if there is one: grid_now(), or null. Never lets a fault of its own through. */
function meter_grid(?int $now = null): ?array
{
    if (!function_exists('grid_now')) {
        return null;
    }
    return once('meter_grid|' . intdiv($now ?? time(), 1800), function () use ($now): ?array {
        $g = grid_now($now);
        return is_array($g) && isset($g['price']) ? $g : null;
    });
}

/** Write down what a MWh is going for, for the bills. Once in a half hour, by whoever looks first. */
function meter_note_price(int $now): void
{
    global $db;
    $g = meter_grid($now);
    if ($g !== null) {
        $n = $db->exec('INSERT IGNORE INTO `v4_meter_prices` (`slot`, `price`) VALUES (?, ?)', [intdiv($now, 1800), max(-50, min(1500, (int)$g['price']))]);
        if ($n === 1) {
            unset($GLOBALS['mcc_meter_weeks']);
            if ($now % 7 === 0) {
                $db->exec('DELETE FROM `v4_meter_prices` WHERE `slot` < ?', [intdiv($now, 1800) - 48 * 70]);
            }
        }
    }
}

/**
 * Every half hour of a week, as [half hour => dollars a MWh]: what was written down, and for the rest the model, raised or lowered to
 * run level with what was. Half hours that are over are never written to afterwards, so a week that is over stays as it is.
 */
function meter_week(int $monday): array
{
    global $db;
    if (isset($GLOBALS['mcc_meter_weeks'][$monday])) {
        return $GLOBALS['mcc_meter_weeks'][$monday];
    }
    $end = (int)strtotime('+7 days', $monday);
    $seen = function_exists('grid_now') || isset($GLOBALS['mcc_meter_test'])
        ? array_column($db->all('SELECT `slot`, `price` FROM `v4_meter_prices` WHERE `slot` >= ? AND `slot` < ?', [intdiv($monday, 1800), intdiv($end, 1800)]), 'price', 'slot') : [];
    $out = [];
    $was = $is = 0.0;
    for ($t = $monday; $t < $end; $t += 1800) {
        $s = intdiv($t, 1800);
        $out[$s] = meter_model($t);
        if (isset($seen[$s])) {
            $was += $out[$s];
            $is += (int)$seen[$s];
        }
    }
    $k = count($seen) >= 12 && $was > 0 ? max(0.5, min(2.5, $is / $was)) : 1.0;
    foreach ($out as $s => $p) {
        $out[$s] = isset($seen[$s]) ? (float)$seen[$s] : $p * $k;
    }
    return $GLOBALS['mcc_meter_weeks'][$monday] = $out;
}

function meter_wholesale(int $at): float
{
    return meter_week(meter_monday($at))[intdiv($at, 1800)] ?? meter_model($at);
}

/**
 * What the sellers ask in the week that $at is in, in cents a kWh: they strike it on Monday, from what the week before cost them.
 * About a third of a price is the electricity. The rest is the poles, the wires, the losses, and Maureen.
 */
function meter_rates(int $at): array
{
    static $kept = [];
    $monday = meter_monday($at);
    $week = meter_week((int)strtotime('-7 days', $monday));
    $id = $monday . '|' . round(array_sum($week));
    if (isset($kept[$id])) {
        return $kept[$id];
    }
    $night = $day = [];
    foreach ($week as $s => $p) {
        if ((int)date('G', $s * 1800) < 7) {
            $night[] = $p;
        } else {
            $day[] = $p;
        }
    }
    [$n, $d] = [array_sum($night) / max(1, count($night)) / 10, array_sum($day) / max(1, count($day)) / 10];
    $all = array_sum($week) / max(1, count($week)) / 10;
    $r = fn (float $c): float => round(max(5, min(60, $c)), 1);
    return $kept[$id] = ['board' => $r(1.12 * $all + 19), 'fix' => $r(1.05 * $all + 16.6), 'night' => [$r(1.05 * $n + 8.5), $r(1.12 * $d + 19.2)], 'was' => $all];
}

/** What a player on this deal pays for a kWh in the half hour that begins at $at, in cents. $as is a deal to try on instead of their own. */
function meter_rate(array $a, int $at, ?string $as = null): float
{
    $on = $as ?? ($a['tariff'] === 'fix' && $at >= (int)$a['fixed_to'] ? 'board' : $a['tariff']);
    $r = meter_rates($at);
    return match ($on) {
        'fix' => $as === null ? (int)$a['fixed'] / 10 : $r['fix'],
        'night' => $r['night'][(int)date('G', $at) < 7 ? 0 : 1],
        'grid' => round(min(MCC_METER_TOP, 1.15 * meter_wholesale($at) / 10 + 14.2), 1),
        default => $r['board'],
    };
}

// ---------------------------------------------------------------- what is used

function meter_home(int $will): int
{
    $from = 100;
    foreach (MCC_METER_HOMES as $w => $k) {
        if ($will <= $w) {
            $low = MCC_METER_HOMES[$from];
            return $w === $from ? $k : (int)round($low + ($k - $low) * ($will - $from) / ($w - $from));
        }
        $from = $w;
    }
    return $k;
}

function meter_firm(array $f): int
{
    return (int)round((MCC_METER_FIRMS[$f['kind']][0] ?? 1000) * (0.5 + 0.5 * max(1, (int)$f['size'])) * ($f['state'] === 'quiet' ? 0.1 : 1));
}

/** Everything about a player that uses power: a row, with `firms` in it. Two queries. */
function meter_facts(int $userid): ?array
{
    global $db;
    $f = $db->row('SELECT `u`.`userid`, `u`.`level`, `u`.`maxwill`, `u`.`gang`, `u`.`location`, `c`.`city` AS `cellar`, `c`.`wire`, `c`.`wire_card`, `c`.`paid_until`, (SELECT COUNT(*) FROM `v4_barrels` WHERE `userid` = `u`.`userid` AND `state` = \'ageing\') AS `barrels`,
        (SELECT 1 FROM `v4_coin_wallets` WHERE `userid` = `u`.`userid`) AS `coin`, (SELECT `spent` FROM `v4_islands` WHERE `userid` = `u`.`userid`) AS `isle` FROM `users` AS `u` LEFT JOIN `v4_cellars` AS `c` ON `c`.`userid` = `u`.`userid` WHERE `u`.`userid` = ?', [$userid]);
    if ($f !== null) {
        $f['firms'] = $db->all("SELECT `name`, `kind`, `size`, `state` FROM `v4_firms` WHERE `owner` = ? AND `state` <> 'closed' ORDER BY `id` LIMIT 12", [$userid]);
    }
    return $f;
}

/** kWh in an ordinary week, by kind, before anything is done about it. A cellar whose meter has been gone round is not on it, until there is a card through the door. */
function meter_uses(array $f): array
{
    $out = ['home' => meter_home((int)$f['maxwill'])];
    if ($f['cellar'] !== null && ((int)$f['wire'] === 0 || (int)$f['wire_card'] > 0)) {
        $out['cellar'] = MCC_METER_CELLAR[0] + MCC_METER_CELLAR[1] * (int)$f['barrels'];
    }
    foreach ($f['firms'] as $c) {
        $k = (MCC_METER_FIRMS[$c['kind']][1] ?? 0) ? 'late' : 'firm';
        $out[$k] = ($out[$k] ?? 0) + meter_firm($c);
    }
    if ($f['coin'] !== null) {
        $out['coin'] = MCC_METER_COIN;
    }
    if ($f['isle'] !== null) {
        $out['isle'] = MCC_METER_ISLE[0] + intdiv((int)$f['isle'], MCC_METER_ISLE[1]);
    }
    return $out;
}

/** Percent more or less of it that a home needs, by the time of year. */
function meter_cold(int $day): float
{
    return 1 + 0.25 * cos(2 * M_PI * ((int)date('z', $day) - 20) / 365);
}

/** What a home needs in a week with the lamps changed and the walls done, in kWh. */
function meter_home_after(array $a, float $kwh): float
{
    $kwh *= (int)$a['lamps'] > 0 ? 1 - MCC_METER_LAMPS[1] / 100 : 1;
    return $kwh - min($kwh, (int)$a['lag_kwh']) * (MCC_METER_LAG[(int)$a['lag']][1] ?? 0) / 100;
}

/** An empty meter: kWh and cents by kind, what being connected costs, what the panels and the battery took off, and what was sent back. */
function meter_none(): array
{
    return ['kwh' => [], 'cents' => [], 'stand' => 0.0, 'panel' => 0.0, 'battery' => 0.0, 'sent' => 0.0, 'days' => 0];
}

function meter_add(array $sum, array $day): array
{
    foreach (['kwh', 'cents'] as $of) {
        foreach ($day[$of] as $k => $n) {
            $sum[$of][$k] = round(($sum[$of][$k] ?? 0) + $n, 2);
        }
    }
    foreach (['stand', 'panel', 'battery', 'sent', 'days'] as $of) {
        $sum[$of] = round(($sum[$of] ?? 0) + $day[$of], 2);
    }
    return $sum;
}

/** What it comes to, in cents, and never less than nothing. */
function meter_total(array $sum): float
{
    return max(0.0, array_sum($sum['cents']) + $sum['stand'] - $sum['panel'] - $sum['battery'] - $sum['sent'] * MCC_METER_SENT);
}

/**
 * One whole day, from the midnight $day: what each thing used and what it cost, half hour by half hour. $a is their row of v4_meter, $uses comes from
 * meter_uses(), $levy is cents a day that everybody pays for streets that are being mended, $as a deal to try on.
 */
function meter_day(array $a, array $uses, int $day, int $levy = 0, ?string $as = null): array
{
    $end = (int)strtotime('+1 day', $day);
    $rate = $hour = [];
    for ($t = $day; $t < $end; $t += 1800) {
        $rate[] = meter_rate($a, $t, $as);
        $hour[] = (int)date('G', $t);
    }
    $n = count($rate);
    // the hours that what can wait is moved into
    $into = [];
    if ($a['habit'] === 'night') {
        $into = array_keys(array_filter($hour, fn (int $h): bool => $h < MCC_METER_MOVES));
    } elseif ($a['habit'] === 'watch') {
        $by = $rate;
        asort($by);
        $into = array_slice(array_keys($by), 0, 2 * MCC_METER_MOVES);
    }
    $into = array_flip($into);
    $out = meter_none();
    $out['days'] = 1;
    $load = array_fill(0, $n, 0.0);
    $home = 0.0;
    foreach ($uses as $kind => $week) {
        [, $part, $shape] = MCC_METER_KINDS[$kind];
        $need = $week / 7;
        if ($kind === 'home') {
            $need = meter_home_after($a, $week * meter_cold($day)) / 7;
            $home = $need;
        }
        $part = $into ? $part / 100 : 0;
        $sum = 0;
        foreach ($hour as $h) {
            $sum += $shape[$h];
        }
        $kwh = $cents = 0.0;
        for ($i = 0; $i < $n; $i++) {
            $x = $need * ((1 - $part) * $shape[$hour[$i]] / $sum + (isset($into[$i]) ? $part / count($into) : 0));
            $load[$i] += $x;
            $kwh += $x;
            $cents += $x * $rate[$i];
        }
        $out['kwh'][$kind] = $kwh;
        $out['cents'][$kind] = $cents;
        $out['stand'] += MCC_METER_STAND[$kind];
    }
    $out['stand'] += $levy;
    // what the roof makes is used first; what is over fills the battery, and then goes back up the wire
    $over = 0.0;
    if ((int)$a['panels'] > 0) {
        $kw = MCC_METER_PANELS[(int)$a['panels']][1];
        for ($i = 0; $i < $n; $i++) {
            $made = $kw * 0.5 * meter_sun($day + $i * 1800) * MCC_METER_SKY[meter_sky($day + $i * 1800)] / 100;
            $here = min($made, $load[$i]);
            $out['panel'] += max(0, $here * $rate[$i]);
            $load[$i] -= $here;
            $over += $made - $here;
        }
    }
    if ((int)$a['battery'] > 0) {
        $holds = MCC_METER_BATTERY[(int)$a['battery']][1];
        $by = $rate;
        asort($by);
        $order = array_keys($by);
        $cheap = array_sum(array_slice($by, 0, 8)) / 8;
        $free = min($over, $holds);
        $over -= $free;
        $left = min($holds * MCC_METER_KEEPS / 100, $home);          // it feeds the house, and only what the house would have bought
        $free *= MCC_METER_KEEPS / 100;
        for ($i = $n - 1; $i >= 0 && $left > 0.001; $i--) {
            $gives = min($load[$order[$i]], $left, $holds / 8);
            $mine = min($free, $gives);
            $won = $gives * $by[$order[$i]] - ($gives - $mine) * $cheap * 100 / MCC_METER_KEEPS;
            if ($won <= 0) {
                break;
            }
            $out['battery'] += $won;
            $free -= $mine;
            $left -= $gives;
        }
    }
    $out['sent'] = $over;
    return $out;
}

/** Several days of it, from the midnight $from. */
function meter_days(array $a, array $uses, int $from, int $days, int $levy = 0, ?string $as = null): array
{
    $sum = meter_none();
    for ($i = 0; $i < $days; $i++) {
        $sum = meter_add($sum, meter_day($a, $uses, (int)strtotime("+{$i} days", $from), $levy, $as));
    }
    return $sum;
}

// ---------------------------------------------------------------- the row, the week and the bill

/** A player who has never signed, as a row. */
function meter_new(int $userid): array
{
    return ['userid' => $userid, 'signed' => 0, 'tariff' => 'board', 'tariff_at' => 0, 'fixed' => 0, 'fixed_to' => 0, 'habit' => 'any', 'habit_at' => 0, 'lamps' => 0, 'lag' => 0, 'lag_kwh' => 0, 'panels' => 0, 'battery' => 0,
        'since' => 0, 'mark' => 0, 'acc' => null, 'due' => 0, 'due_sum' => 0, 'due_at' => 0, 'trust' => 0, 'book' => null, 'knock' => 0, 'line_at' => 0];
}

function meter_row(int $userid, bool $lock = false): array
{
    global $db;
    $a = $db->row('SELECT * FROM `v4_meter` WHERE `userid` = ?' . ($lock ? ' FOR UPDATE' : ''), [$userid]) ?? meter_new($userid);
    foreach ($a as $k => $v) {
        $a[$k] = in_array($k, ['tariff', 'habit', 'acc', 'book'], true) ? $v : (int)$v;
    }
    return $a;
}

/** Save these fields of a row that is locked, and put them in $a. */
function meter_save(array &$a, array $set): void
{
    global $db;
    $db->exec('UPDATE `v4_meter` SET ' . implode(', ', array_map(fn (string $k): string => "`{$k}` = ?", array_keys($set))) . ' WHERE `userid` = ?', [...array_values($set), $a['userid']]);
    $a = array_replace($a, $set);
}

function meter_sum_of(?string $text): array
{
    $s = json_decode((string)$text, true);
    return is_array($s) && isset($s['kwh'], $s['cents']) && is_array($s['kwh']) && is_array($s['cents']) ? $s + meter_none() : meter_none();
}

/** The end of the week that a bill is for. */
function meter_until(array $a): int
{
    return (int)strtotime('+7 days', $a['since']);
}

/**
 * Bring the meter up to last midnight, or to the end of its week if that comes first, and draw the bill if it does. The row is locked.
 */
function meter_read(array &$a, int $now): void
{
    global $db;
    if ($a['signed'] < 1 || $a['due'] > 0 || $a['since'] < 1) {
        return;
    }
    $end = meter_until($a);
    $to = min($end, meter_midnight($now));
    if ($a['mark'] >= $to) {
        return;
    }
    $f = meter_facts($a['userid']);
    if ($f === null) {
        return;
    }
    $uses = meter_uses($f);
    $levy = meter_levy($now);
    $sum = meter_sum_of($a['acc']);
    for ($d = $a['mark']; $d < $to; $d = (int)strtotime('+1 day', $d)) {
        $sum = meter_add($sum, meter_day($a, $uses, $d, $levy));
    }
    $set = ['mark' => $to, 'acc' => json_encode($sum)];
    if ($to === $end) {
        [$bill, $data] = meter_bill($a['userid'], $sum, (int)$f['level']);
        $data['tariff'] = $a['tariff'];
        $db->exec('DELETE FROM `v4_meter_use` WHERE `userid` = ?', [$a['userid']]);
        $id = $db->insert('v4_meter_bills', ['userid' => $a['userid'], 'from_at' => $a['since'], 'drawn' => $now, 'paid' => $bill === 0 ? $now : 0, 'sum' => $bill, 'kwh' => (int)round(array_sum($sum['kwh'])), 'data' => json_encode($data)]);
        $db->exec('DELETE FROM `v4_meter_bills` WHERE `userid` = ? AND `drawn` < ?', [$a['userid'], $now - 400 * 86400]);
        $set = ['acc' => null, 'mark' => $end] + ($bill === 0 ? ['since' => meter_next($end, $now), 'mark' => meter_next($end, $now)] : ['due' => $id, 'due_sum' => $bill, 'due_at' => $now]);
    }
    meter_save($a, $set);
}

/** When the next week begins: where the last one ended, or for somebody who has been away, tonight. */
function meter_next(int $end, int $now): int
{
    return $now < $end + 2 * 86400 ? $end : (int)strtotime('tomorrow', $now);
}

/** What a week comes to: [dollars, the sums with `off` (cents over the cap) and `more` (what others put on it) in them]. The player's rows of v4_meter_use are read, and locked. */
function meter_bill(int $userid, array $sum, int $level): array
{
    global $db;
    $cents = meter_total($sum);
    $cap = days_work($level) * MCC_METER_CAP;            // a hundredth of it in dollars is a percent; in cents, the same number again
    $sum['off'] = round(max(0, $cents - $cap), 2);
    $cents = min($cents, $cap);
    $sum['more'] = [];
    foreach ($db->all('SELECT * FROM `v4_meter_use` WHERE `userid` = ? ORDER BY `what` FOR UPDATE', [$userid]) as $r) {
        $sum['more'][$r['what']] = [(int)$r['kwh'], (int)$r['cents']];
        $cents += (int)$r['cents'];
    }
    $most = days_work($level) * MCC_METER_CAP_USE;
    $sum['off'] += round(max(0, $cents - $most), 2);
    return [(int)round(min($cents, $most) / 100), $sum];
}

/**
 * One thing a player does about their meter. Their own row of users is locked first, then the meter, then whatever else, so the same press from two
 * browsers happens in turn. $work gets the meter by reference and the player, and returns an array when it is done, or a sentence saying why not,
 * having changed nothing.
 */
function meter_do(int $userid, callable $work, ?int $now = null): array|string
{
    global $db;
    $now ??= time();
    $out = 'You have no meter.';
    $db->attempt(function () use ($db, $userid, $work, $now, &$out) {
        $u = $db->row('SELECT `userid`, `level`, `money`, `maxwill`, `gang`, `location`, `energy`, `maxenergy`, `brave`, `maxbrave`, `jail`, `hospital` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $a = meter_row($userid, true);
        if ($u === null) {
            return false;
        }
        meter_read($a, $now);
        $out = $work($a, $u, $now);
        return true;
    });
    return $out;
}

/** The meter as it is now, read up to date if there is anything to read. */
function meter_look(int $userid, ?int $now = null): array
{
    $now ??= time();
    $a = meter_row($userid);
    if ($a['signed'] > 0 && $a['due'] === 0 && $a['mark'] < min(meter_until($a), meter_midnight($now))) {
        meter_do($userid, fn (): array => [], $now);
        $a = meter_row($userid);
    }
    return $a;
}

function meter_sign(int $userid, ?int $now = null): array|string
{
    return meter_do($userid, function (array &$a, array $u, int $now) use ($userid): array|string {
        global $db;
        if ((int)$u['level'] < MCC_METER_LEVEL) {
            return 'Below level ' . MCC_METER_LEVEL . ' the city pays, and does not want to talk about it.';
        }
        if ($a['signed'] > 0) {
            return 'You have signed. It is in a drawer somewhere.';
        }
        $db->run('INSERT IGNORE INTO `v4_meter` (`userid`) VALUES (?)', [$userid]);
        $from = (int)strtotime('tomorrow', $now);
        meter_save($a, ['signed' => $now, 'since' => $from, 'mark' => $from]);
        meter_write($a, 'signed', 0, $now);
        return ['from' => $from];
    }, $now);
}

/** Pay the bill that was on the page. */
function meter_pay(int $userid, int $bill, ?int $now = null): array|string
{
    return meter_do($userid, function (array &$a, array $u, int $now) use ($userid, $bill): array|string {
        global $db;
        if ($a['due'] < 1 || $a['due'] !== $bill) {
            return 'There is nothing to pay.';
        }
        $sum = $a['due_sum'];
        if (!trade_money($userid, -$sum, 'a week of electricity')) {
            return 'It is ' . money_formatter($sum) . ', and you do not have it on you. It will keep. It does not grow.';
        }
        $db->exec('UPDATE `v4_meter_bills` SET `paid` = ? WHERE `id` = ? AND `userid` = ?', [$now, $bill, $userid]);
        $late = $now - $a['due_at'] > MCC_METER_LATE;
        $next = meter_next(meter_until($a), $now);
        meter_save($a, ['due' => 0, 'due_sum' => 0, 'due_at' => 0, 'since' => $next, 'mark' => $next]);
        if ($late) {
            meter_write($a, 'late', -2, $now);
        } elseif ($a['trust'] < 30) {
            meter_save($a, ['trust' => $a['trust'] + 1]);
        }
        return ['money' => -$sum, 'late' => $late];
    }, $now);
}

/** Something about their supply is as it should be: signed, and nothing old owing. */
function meter_is_good(array $a, ?int $now = null): bool
{
    return (int)($a['signed'] ?? 0) > 0 && ((int)$a['due'] === 0 || (int)$a['due_at'] > ($now ?? time()) - MCC_METER_GRACE);
}

/** The few fields the rest of the game asks about, once in a page. */
function meter_brief(int $userid): ?array
{
    global $db;
    return once("meter_brief|{$userid}", fn (): ?array => $db->row('SELECT * FROM `v4_meter` WHERE `userid` = ?', [$userid]));
}

/** False only for somebody with a bill that is old and not paid. Whoever has not signed owes nothing. */
function meter_good(int $userid): bool
{
    $a = meter_brief($userid);
    return $a === null || (int)$a['due'] === 0 || meter_is_good($a);
}

function meter_lit(int $userid): bool
{
    $a = meter_brief($userid);
    return $a !== null && (int)$a['battery'] > 0 && meter_is_good($a);
}

/** Percent off a stay in hospital, for a house that is warm: one for each step of the walls, one less for somebody who does the washing at three. */
function meter_bonus(int $userid, string $kind): int
{
    if ($kind !== 'hospital_time') {
        return 0;
    }
    $a = meter_brief($userid);
    return $a === null || !meter_is_good($a) ? 0 : max(0, (int)$a['lag'] - ($a['habit'] === 'any' ? 0 : 1));
}

/**
 * Put power on somebody's bill at what they pay for it now. Returns the dollars added. Safe inside another transaction: one row, added to where it is.
 * Below level MCC_METER_LEVEL nothing is ever charged. Somebody who has not signed pays the Board's price, on the first bill they get.
 */
function meter_use(int $userid, string $what, float $mwh): int
{
    global $db;
    $level = (int)$db->value('SELECT `level` FROM `users` WHERE `userid` = ?', [$userid], 0);
    if ($mwh <= 0 || !is_finite($mwh) || $level < MCC_METER_LEVEL) {
        return 0;
    }
    $kwh = (int)min(1e9, round($mwh * 1000));
    $cents = (int)max(0, round($kwh * meter_rate(meter_row($userid), time())));
    $db->exec('INSERT INTO `v4_meter_use` (`userid`, `what`, `kwh`, `cents`) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE `kwh` = `kwh` + VALUES(`kwh`), `cents` = `cents` + VALUES(`cents`)', [$userid, isset(MCC_METER_USES[$what]) ? $what : 'other', $kwh, $cents]);
    return (int)round($cents / 100);
}

// ---------------------------------------------------------------- what a player can choose

/** Change who sells it. $seen is the price on the page, in tenths of a cent, for the one that is struck: if it has moved, nothing is signed. */
function meter_deal(int $userid, string $to, int $seen = 0, ?int $now = null): array|string
{
    if (!isset(meter_words('firms')[$to])) {
        return 'Nobody sells that.';
    }
    return meter_do($userid, function (array &$a, array $u, int $now) use ($userid, $to, $seen): array|string {
        if ($a['signed'] < 1) {
            return 'Sign for a supply first.';
        }
        $tied = $a['tariff'] === 'fix' && $a['fixed_to'] > $now;
        if ($a['tariff'] === $to && !($to === 'fix' && $a['fixed_to'] < $now + 3 * 86400)) {
            return 'That is the deal you are on.';
        }
        if (!$tied && $a['tariff'] !== 'fix' && $a['tariff_at'] > $now - MCC_METER_SWITCH) {
            return 'You can change once a week. The next time is ' . date('l, H:i', $a['tariff_at'] + MCC_METER_SWITCH) . '.';
        }
        $price = (int)round(meter_rates($now)['fix'] * 10);
        if ($to === 'fix' && $seen !== $price) {
            return 'The price has been struck again since you looked: it is ' . number_format($price / 10, 1) . 'c now. Look at it, and then decide.';
        }
        $fee = $tied && $to !== 'fix' ? days_share(MCC_METER_LEAVE, (int)$u['level']) : 0;
        if ($fee > 0 && !trade_money($userid, -$fee, 'leaving a fixed price early')) {
            return 'To get out of it early is ' . money_formatter($fee) . ', and you do not have it on you.';
        }
        $from = $to === 'fix' ? max($tied ? $a['fixed_to'] : 0, meter_midnight($now)) : 0;
        meter_save($a, ['tariff' => $to, 'tariff_at' => $now] + ($to === 'fix' ? ['fixed' => $price, 'fixed_to' => (int)strtotime('+' . MCC_METER_FIX . ' days', $from)] : ['fixed' => 0, 'fixed_to' => 0]));
        return ['money' => -$fee, 'price' => $price, 'to' => $a['fixed_to']];
    }, $now);
}

function meter_habit(int $userid, string $to, ?int $now = null): array|string
{
    if (!isset(MCC_METER_HABITS[$to])) {
        return 'Nobody lives like that.';
    }
    return meter_do($userid, function (array &$a, array $u, int $now) use ($to): array|string {
        if ($a['signed'] < 1) {
            return 'Sign for a supply first.';
        }
        if ($a['habit'] === $to) {
            return 'You do that already.';
        }
        if ($a['habit_at'] >= meter_midnight($now)) {
            return 'You changed your ways today. Give the house until midnight to believe you.';
        }
        meter_save($a, ['habit' => $to, 'habit_at' => $now]);
        return [];
    }, $now);
}

/**
 * The next step of each thing that can be done to the house: what => null when there is no more, or ['name', 'price', 'to' (the grade after it), 'grows' (the
 * same walls, for a bigger house)]. $home is what the house uses in a week.
 */
function meter_kit(array $a, int $home): array
{
    $lag = (int)$a['lag'];
    $rate = fn (int $to): int => array_sum(array_map(fn (int $g): int => MCC_METER_LAG[$g][0], $to > 0 ? range(1, $to) : []));
    $grown = $lag > 0 && $home > $a['lag_kwh'] * 1.05;
    $price = fn (int $kwh, int $r): int => max(20, (int)round($kwh * $r / 1000));
    return [
        'lamps' => (int)$a['lamps'] > 0 ? null : ['name' => 'Better bulbs', 'price' => $price($home, MCC_METER_LAMPS[0]), 'to' => 1, 'grows' => false],
        'lag' => $grown ? ['name' => MCC_METER_LAG[$lag][2] . ', for the bigger house', 'price' => $price($home - $a['lag_kwh'], $rate($lag)), 'to' => $lag, 'grows' => true]
            : (isset(MCC_METER_LAG[$lag + 1]) ? ['name' => MCC_METER_LAG[$lag + 1][2], 'price' => $price(max($home, (int)$a['lag_kwh']), MCC_METER_LAG[$lag + 1][0]), 'to' => $lag + 1, 'grows' => false] : null),
        'panels' => isset(MCC_METER_PANELS[$a['panels'] + 1]) ? ['name' => MCC_METER_PANELS[$a['panels'] + 1][2], 'price' => MCC_METER_PANELS[$a['panels'] + 1][0], 'to' => $a['panels'] + 1, 'grows' => false] : null,
        'battery' => isset(MCC_METER_BATTERY[$a['battery'] + 1]) ? ['name' => MCC_METER_BATTERY[$a['battery'] + 1][2], 'price' => MCC_METER_BATTERY[$a['battery'] + 1][0], 'to' => $a['battery'] + 1, 'grows' => false] : null,
    ];
}

/** The row as it would be with the next step of something done. */
function meter_with(array $a, string $what, array $k, int $home): array
{
    $a[$what] = $k['to'];
    return $what === 'lag' ? ['lag_kwh' => max($home, (int)$a['lag_kwh'])] + $a : $a;
}

/** Have the next step done. $from is the grade the page showed, and $seen its price: whatever comes from the browser is only compared. */
function meter_fit(int $userid, string $what, int $from, int $seen, ?int $now = null): array|string
{
    return meter_do($userid, function (array &$a, array $u, int $now) use ($userid, $what, $from, $seen): array|string {
        if ($a['signed'] < 1) {
            return 'Sign for a supply first.';
        }
        $home = meter_home((int)$u['maxwill']);
        $kit = meter_kit($a, $home);
        $k = $kit[$what] ?? null;
        if ($k === null) {
            return array_key_exists($what, $kit) ? 'There is nothing more to do there.' : 'Nobody knows how to do that.';
        }
        if ($from !== (int)$a[$what] || $seen !== $k['price']) {
            return 'Something has changed since you looked. Look again, and then decide.';
        }
        if (!trade_money($userid, -$k['price'], strtolower($k['name']))) {
            return 'It costs ' . money_formatter($k['price']) . ', and you do not have it on you.';
        }
        meter_save($a, [$what => $k['to']] + ($what === 'lag' ? ['lag_kwh' => max($home, $a['lag_kwh'])] : []));
        return ['money' => -$k['price'], 'name' => $k['name']];
    }, $now);
}

// ---------------------------------------------------------------- Miss Quorn

/** Something for her book, and what it did to her opinion. $a is locked. */
function meter_write(array &$a, string $what, int $trust, int $now): void
{
    $book = meter_book($a);
    array_unshift($book, [$now, $what, random_int(0, 2)]);
    if (isset($book[1]) && $book[1][1] === $what && $book[1][2] === $book[0][2]) {
        $book[0][2] = ($book[0][2] + 1) % 3;
    }
    meter_save($a, ['book' => json_encode(array_slice($book, 0, 8)), 'trust' => max(-100, min(100, $a['trust'] + $trust))]);
}

/** Her book: [[when, what, which way of putting it], ...], the newest first. */
function meter_book(array $a): array
{
    $b = json_decode((string)$a['book'], true);
    return is_array($b) ? array_values(array_filter($b, fn ($r): bool => is_array($r) && isset($r[0], $r[1], $r[2]) && isset(meter_words('book')[$r[1]][(int)$r[2]]))) : [];
}

function meter_thinks(int $trust): string
{
    foreach (meter_words('quorn') as [$from, $line]) {
        if ($trust >= $from) {
            return $line;
        }
    }
    return $line;
}

/** Who is at the door this week: [the week's number, which of them, the entry], or null if she has been. */
function meter_knock(array $a, int $now): ?array
{
    $week = meter_week_no($now);
    if ($a['signed'] < 1 || $a['knock'] >= $week) {
        return null;
    }
    $all = meter_words('knocks');
    $n = ($week + $a['userid'] * 5) % count($all);
    return [$week, $n, $all[$n]];
}

function meter_answer(int $userid, int $week, int $way, ?int $now = null): array|string
{
    return meter_do($userid, function (array &$a, array $u, int $now) use ($userid, $week, $way): array|string {
        $k = meter_knock($a, $now);
        if ($k === null || $k[0] !== $week) {
            return 'She has gone.';
        }
        if (!isset($k[2][2][$way])) {
            return 'That was not one of the answers.';
        }
        [, $trust, $percent, $after] = $k[2][2][$way];
        $money = $percent < 0 ? -max(10, days_share(-$percent, (int)$u['level'])) : days_share($percent, (int)$u['level']);
        if ($money !== 0 && !trade_money($userid, $money, 'the inspector at the door')) {
            return 'That would take ' . money_formatter(-$money) . ', and you do not have it on you.';
        }
        meter_save($a, ['knock' => $week]);
        if ($trust >= 5 || $trust < -2) {
            meter_write($a, $trust > 0 ? 'kind' : 'hard', $trust, $now);
        } else {
            meter_save($a, ['trust' => max(-100, min(100, $a['trust'] + $trust))]);
        }
        return ['money' => $money, 'after' => $after, 'trust' => $trust];
    }, $now);
}

bonus_provide('meter_bonus', 'A warm house', 'meter.php?at=house');
// this file is read before Ready.php, which lets the others write to its list themselves
$GLOBALS['mcc_ready']['meter'] = [
    'cols' => ['mt_since' => '`mt`.`since`', 'mt_due' => '`mt`.`due`', 'mt_sum' => '`mt`.`due_sum`', 'mt_at' => '`mt`.`due_at`', 'mt_card' => '(SELECT `wire_card` FROM `v4_cellars` WHERE `userid` = {me})'],
    'join' => 'LEFT JOIN `v4_meter` AS `mt` ON `mt`.`userid` = {me} AND `mt`.`signed` > 0',
    'lines' => function (array $r, int $now): array {
        $l = ['href' => 'meter.php', 'icon' => 'bolt', 'weight' => 40];
        $out = (int)$r['mt_card'] > 0 && $r['mt_since'] !== null ? [['href' => 'meter.php?at=back', 'title' => 'A card through the cellar door', 'text' => 'It is signed H. Quorn.', 'since' => (int)$r['mt_card'], 'weight' => 70] + $l] : [];
        if ($r['mt_since'] === null) {
            return $out;
        }
        return [...$out, ...((int)$r['mt_due'] > 0 ? [$l + ['title' => 'Your electricity bill', 'text' => money_formatter((int)$r['mt_sum']) . ' for the week.', 'since' => (int)$r['mt_at']]]
            : ((int)$r['mt_since'] > 0 && (int)$r['mt_since'] + 7 * 86400 <= $now ? [$l + ['title' => 'The meter has been read', 'text' => 'There is a week on it.', 'since' => (int)$r['mt_since'] + 7 * 86400]] : []))];
    },
];
