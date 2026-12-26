<?php
declare(strict_types=1);

/**
 * Travel trading. Buy where a thing is made, carry it, sell it where it is wanted, and bring something back.
 *
 * Three kinds of goods:
 *   staple  every city makes three, on the shelf all day: an everyday one, a better one and a fine one, which open with level
 *   lot     every city has one thing that comes in by the lot, at published times. A lot is a few dozen crates for
 *           everybody, there is a limit to each player's share, and what is left after an hour goes elsewhere
 *   hot     contraband: worth more, with a chance of a customs search on landing (engine/mods/Travel.php)
 *
 * What a good fetches away from home is its price there plus a margin. The margin is the good's own (small on dear
 * goods), larger the further it has come, a little different in every city, and drifts through the day; crates sold
 * there lately push it down until they are forgotten. All of it is worked out from the city, the good and the clock,
 * and every price a player could fly to is on the page. Where a price goes next is on nobody's: its turns are worked out
 * with the game's own secret, or whoever reads this file would know the best hour of every day beforehand. At home a good
 * fetches a fifth less than it cost, whatever the hour, so there is nothing in standing still.
 *
 * WHAT IT IS WORTH (tests/v4/island.py plays it out and fails if it drifts)
 * The yardstick is crimes, as in engine/mods/Heist.php: $80 + $4 a level for a point of brave, 2.4 a level + 9.6 brave
 * an hour. A best player, who reads every price and spends the whole day's customs allowance, makes about what one to
 * two hours of crimes pay, in a quarter to three quarters of an hour on the move, and then the allowance is gone until tomorrow. The
 * allowance is loads, and grows with level; a bigger hold makes each load bigger; a faster plane gets it done sooner.
 * One player's sales also press the price down for everybody, so the second hour in the same city is worth less.
 */
/**
 * key => [name, price where it is made, how many a city holds when full, level needed to buy, kind, margin in tenths of a percent].
 * City number n in the list of cities makes the n-th of each group, so adding a city never changes what the others make.
 */
const MCC_TRADE_GOODS = [
    // the everyday ones
    'cigars' => ['Hand-rolled cigars', 600, 120, 1, 'staple', 232], 'coffee' => ['Coffee beans', 400, 150, 1, 'staple', 318], 'tea' => ['Tea chests', 500, 140, 1, 'staple', 262], 'vinyl' => ['Rare records', 800, 100, 1, 'staple', 168],
    'lamps' => ['Storm lamps', 450, 140, 1, 'staple', 288], 'boots' => ['Work boots', 550, 130, 1, 'staple', 244], 'sardines' => ['Tinned sardines', 380, 150, 1, 'staple', 338], 'soap' => ['Green soap', 420, 150, 1, 'staple', 312],
    'cards' => ['Playing cards', 480, 140, 1, 'staple', 276], 'rope' => ['Harbour rope', 430, 150, 1, 'staple', 306], 'honey' => ['Heather honey', 560, 130, 1, 'staple', 238], 'ink' => ['Printer\'s ink', 520, 130, 1, 'staple', 256],
    'hats' => ['Felt hats', 620, 120, 1, 'staple', 218], 'salt' => ['Smoked salt', 390, 150, 1, 'staple', 332],
    // the better ones
    'silk' => ['Bolts of silk', 900, 100, 20, 'staple', 144], 'whisky' => ['Single malt whisky', 1500, 80, 20, 'staple', 90], 'leather' => ['Leather jackets', 1200, 90, 20, 'staple', 110], 'perfume' => ['Perfume', 2000, 80, 20, 'staple', 68],
    'radios' => ['Valve radios', 1100, 90, 20, 'staple', 120], 'cameras' => ['Folding cameras', 1400, 80, 20, 'staple', 94], 'fiddles' => ['Fiddles', 1300, 80, 20, 'staple', 102], 'cutlery' => ['Silver cutlery', 1600, 80, 20, 'staple', 84],
    'rugs' => ['Knotted rugs', 1700, 80, 20, 'staple', 80], 'typewriters' => ['Typewriters', 1000, 90, 20, 'staple', 132], 'brandy' => ['Plum brandy', 1250, 90, 20, 'staple', 104], 'lenses' => ['Ground lenses', 1450, 80, 20, 'staple', 92],
    'cheese' => ['Cave-aged cheese', 950, 100, 20, 'staple', 138], 'clocks' => ['Mantel clocks', 1550, 80, 20, 'staple', 88],
    // the fine ones
    'watches' => ['Imitation watches', 2500, 60, 75, 'staple', 105], 'jade' => ['Carved jade', 5000, 50, 75, 'staple', 53], 'spice' => ['Saffron', 3500, 60, 75, 'staple', 74], 'caviar' => ['Caviar', 4200, 50, 75, 'staple', 63],
    'truffles' => ['White truffles', 3800, 50, 75, 'staple', 69], 'furs' => ['Winter furs', 3000, 60, 75, 'staple', 87], 'opals' => ['Black opals', 4500, 50, 75, 'staple', 59], 'scripts' => ['Signed manuscripts', 2800, 60, 75, 'staple', 92],
    'amber' => ['Sea amber', 3200, 60, 75, 'staple', 81], 'porcelain' => ['Bone porcelain', 2600, 60, 75, 'staple', 99], 'telescopes' => ['Brass telescopes', 2900, 60, 75, 'staple', 90], 'pearls' => ['Grey pearls', 4000, 50, 75, 'staple', 66],
    'port' => ['Vintage port', 2700, 60, 75, 'staple', 96], 'orchids' => ['Night orchids', 3400, 60, 75, 'staple', 76],
    // what comes in by the lot
    'oysters' => ['Oysters on ice', 900, 32, 1, 'lot', 250], 'reels' => ['First-run film reels', 1200, 28, 1, 'lot', 185], 'bulbs' => ['Tulip bulbs', 800, 36, 1, 'lot', 280], 'dresses' => ['Next season\'s dresses', 1300, 28, 1, 'lot', 175],
    'tyres' => ['New tyres', 950, 32, 1, 'lot', 235], 'lobsters' => ['Live lobsters', 1100, 30, 1, 'lot', 205], 'champagne' => ['Champagne', 1400, 26, 1, 'lot', 160], 'trumpets' => ['Trumpets', 1000, 32, 1, 'lot', 225],
    'peaches' => ['Hothouse peaches', 850, 36, 1, 'lot', 265], 'blueprints' => ['Engine blueprints', 1250, 28, 1, 'lot', 180], 'wigs' => ['Theatre wigs', 900, 32, 1, 'lot', 250], 'maps' => ['Survey maps', 1050, 30, 1, 'lot', 215],
    'fireworks' => ['Fireworks', 1150, 30, 1, 'lot', 195], 'pigeons' => ['Racing pigeons', 1200, 28, 1, 'lot', 185],
    // contraband
    'gin' => ['Unstamped gin', 600, 40, 5, 'hot', 505], 'stamps' => ['Forged ration stamps', 750, 36, 5, 'hot', 405], 'dice' => ['Loaded dice', 650, 40, 5, 'hot', 470], 'passes' => ['Blank travel passes', 900, 34, 5, 'hot', 350],
    'labels' => ['False labels', 550, 44, 5, 'hot', 540], 'keys' => ['Hotel master keys', 800, 36, 5, 'hot', 385], 'valves' => ['Stolen valves', 700, 38, 5, 'hot', 430], 'seals' => ['Copied customs seals', 1000, 32, 30, 'hot', 380],
    'coins' => ['Coins from a dig', 1100, 32, 30, 'hot', 360], 'ledgers' => ['Somebody else\'s ledgers', 1300, 30, 30, 'hot', 315], 'bonds' => ['Unsigned bonds', 1500, 28, 30, 'hot', 290], 'plates' => ['Engraver\'s plates', 1600, 28, 60, 'hot', 340],
    'stones' => ['Uncut stones', 1900, 26, 60, 'hot', 305], 'canvases' => ['Canvases cut from frames', 2400, 24, 60, 'hot', 260],
];
const MCC_TRADE_CITIES = 14;               // cities that make something; any more only buy
const MCC_TRADE_HOME_PERCENT = 80;         // what a good fetches where it was made, whatever it costs there at the time
const MCC_TRADE_HOME_SWING = 4;            // the price at home moves this many percent either way through the day
const MCC_TRADE_NEAR = 0.55;               // the part of its margin a good makes next door...
const MCC_TRADE_FAR = 1.0;                 // ...and at MCC_TRADE_FAR_MILES or more
const MCC_TRADE_FAR_MILES = 650;
const MCC_TRADE_TASTE = 0.12;              // each city likes each thing this much more or less than most
const MCC_TRADE_DRIFT = 0.30;              // the margin drifts by this part of itself through the day
const MCC_TRADE_DRIFT_HOURS = 3;           // a new turn about this often
const MCC_TRADE_KEYED = 1798761600;        // from here on (1 January 2027) the turns need the game's secret; those before stay as they were, so no price jumped
const MCC_TRADE_WANT = 1.08;               // the most a city that is short of something adds to its margin
const MCC_TRADE_GLUT = 260;                // crates sold in a city that wipe out the margin there...
const MCC_TRADE_GLUT_HALF = 5400;          // ...half forgotten after this many seconds
const MCC_TRADE_RESTOCK_HOURS = 6;         // an empty shelf is full again after this long
const MCC_TRADE_CARRY_BASE = 10;           // crates a player can carry by hand...
const MCC_TRADE_CARRY_PER_LEVEL = 1;       // ...plus this per level...
const MCC_TRADE_CARRY_MAX = 60;            // ...up to this. What they drive or fly adds its hold
const MCC_TRADE_LOADS_A_DAY = 3;           // customs: a player may buy this many full loads a day...
const MCC_TRADE_LOADS_LEVELS = 15;         // ...and one more for each of these many levels...
const MCC_TRADE_LOADS_MAX = 9;             // ...up to this
const MCC_LOT_EVERY = 10800;               // each city has a lot in every three hours, at a different minute each time...
const MCC_LOT_LASTS = 3600;                // ...which is gone after an hour, or sooner when it is busy
const MCC_LOT_SHARE = 4;                   // one player may have a quarter of what they can carry from one lot...
const MCC_LOT_SHARE_MIN = 3;               // ...and at least this many

// ---- the sums: no database, so the pages and the tests can ask about any city at any hour ----------------------------

/** What a player carries by hand. */
function trade_capacity(int $level): int
{
    return min(MCC_TRADE_CARRY_MAX, MCC_TRADE_CARRY_BASE + MCC_TRADE_CARRY_PER_LEVEL * max(1, $level));
}

/** How many full loads customs pass a player in a day. */
function trade_loads(int $level): int
{
    return min(MCC_TRADE_LOADS_MAX, MCC_TRADE_LOADS_A_DAY + intdiv(max(1, $level), MCC_TRADE_LOADS_LEVELS));
}

/** Goods of one kind, or of any: [key => row of MCC_TRADE_GOODS]. */
function trade_kind(string $kind): array
{
    static $by = null;
    if ($by === null) {
        $by = ['staple' => [], 'lot' => [], 'hot' => []];
        foreach (MCC_TRADE_GOODS as $key => $g) {
            $by[$g[4]][$key] = $g;
        }
    }
    return $by[$kind];
}

/** Which of these cities makes what: [good => city]. */
function trade_deal(array $cities): array
{
    $out = [];
    $cities = array_slice(array_values($cities), 0, MCC_TRADE_CITIES);
    if (count($cities) < 2) {
        return [];                          // one city has nowhere to trade with
    }
    $i = 0;
    foreach (MCC_TRADE_GOODS as $key => $g) {
        $n = $i++ % MCC_TRADE_CITIES;       // the groups are fourteen long, one after the other
        if (isset($cities[$n])) {
            $out[$key] = $cities[$n];
        }
    }
    return $out;
}

/** A number from -1 to 1 that wanders with the clock, the same for everybody: a new turn every few hours, with no jumps between. */
function trade_drift(string $what, int $now): float
{
    global $_CONFIG;
    $code = (string)($_CONFIG['code'] ?? '');                                 // none in the sums of tools/dev and tests, which have no game
    $span = MCC_TRADE_DRIFT_HOURS * 3600;
    $shift = crc32("{$what}|shift") % $span;                                  // not everything turns at the same minute
    $k = intdiv($now + $shift, $span);
    $at = fn (int $k): float => ($code === '' || $k * $span < MCC_TRADE_KEYED ? crc32("{$what}|{$k}") : (int)hexdec(substr(hash_hmac('sha256', "trade|{$what}|{$k}", $code), 0, 7))) % 2001 / 1000 - 1;
    $x = (1 - cos(M_PI * (($now + $shift) % $span) / $span)) / 2;
    return $at($k) * (1 - $x) + $at($k + 1) * $x;
}

/** What a good costs where it is made, now. */
function trade_buy_price(string $good, int $now): int
{
    return (int)round(MCC_TRADE_GOODS[$good][1] * (1 + trade_drift("{$good}|home", $now) * MCC_TRADE_HOME_SWING / 100));
}

/**
 * What one crate fetches in a city now. $glut is crates of it sold there lately. In the city that makes it, it is a
 * fifth under its usual price: less than it can ever have cost there. $want: how much more of its margin a city that is short of
 * it pays, 1.0 as usual (econ_crate()): whoever quotes a price and whoever pays it pass the same. It never takes any away.
 */
function trade_sell_price(string $good, int $home, int $city, int $now, float $glut = 0.0, float $want = 1.0): int
{
    [, $price, , , , $margin] = MCC_TRADE_GOODS[$good];
    if ($home === $city) {
        return intdiv($price * MCC_TRADE_HOME_PERCENT, 100);
    }
    $far = $home === 0 ? 0 : min(1, travel_miles(travel_place($home), travel_place($city)) / MCC_TRADE_FAR_MILES);       // 0: something no city makes any more
    $taste = 1 + (crc32("{$good}|{$city}|taste") % 2001 / 1000 - 1) * MCC_TRADE_TASTE;
    $part = (MCC_TRADE_NEAR + (MCC_TRADE_FAR - MCC_TRADE_NEAR) * $far) * $taste * (1 + MCC_TRADE_DRIFT * trade_drift("{$good}|{$city}", $now));
    $left = max(-0.25, 1 - $glut / MCC_TRADE_GLUT);
    $part *= $left > 0 ? max(1.0, min(MCC_TRADE_WANT, $want)) : 1.0;
    return (int)round($price * (1 + $margin / 1000 * $part * $left));
}

/** Crates sold a while ago count for less. */
function trade_glut_now(float $crates, int $at, int $now): float
{
    return $crates < 0.5 ? 0.0 : $crates * 0.5 ** (max(0, $now - $at) / MCC_TRADE_GLUT_HALF);
}

/** The lot of one three-hour slot in a city: ['slot', 'at' => when it comes in, 'ends', 'size']. */
function trade_lot(int $city, string $good, int $slot): array
{
    $n = crc32("lot|{$city}|{$slot}");
    $at = $slot * MCC_LOT_EVERY + $n % 25 * 300;                              // on the five minutes, and over before the next slot
    $full = MCC_TRADE_GOODS[$good][2];
    return ['slot' => $slot, 'at' => $at, 'ends' => $at + MCC_LOT_LASTS, 'size' => $full - 6 + intdiv($n, 97) % 13];
}

/** The most one player may have from one lot, by what they can carry. */
function trade_lot_share(int $room): int
{
    return max(MCC_LOT_SHARE_MIN, intdiv($room, MCC_LOT_SHARE));
}

// ---- the shelves ---------------------------------------------------------------------------------------------------

/** [good => city that makes it], every kind. Empty with only one city. */
function trade_homes(): array
{
    global $db;
    static $out = null;
    if ($out === null) {
        $ids = array_map('intval', array_keys(city_names()));
        sort($ids);
        $out = trade_deal(array_slice($ids, 0, MCC_TRADE_CITIES));
    }
    return $out;
}

/** [good => city that makes it], for what is on the shelves all day. */
function trade_origins(): array
{
    return array_filter(trade_homes(), fn ($g) => MCC_TRADE_GOODS[$g][4] === 'staple', ARRAY_FILTER_USE_KEY);
}

/** A shelf refills a little at a time, worked out when looked at: [stock now, the time that count is good for]. */
function trade_shelf(string $good, ?array $row, int $now): array
{
    $full = MCC_TRADE_GOODS[$good][2];
    if ($row === null || (int)$row['stock'] >= $full) {
        return [$full, $now];
    }
    $each = MCC_TRADE_RESTOCK_HOURS * 3600 / $full;
    $grown = (int)floor(max(0, $now - (int)$row['at']) / $each);
    return (int)$row['stock'] + $grown >= $full ? [$full, $now] : [(int)$row['stock'] + $grown, (int)round((int)$row['at'] + $grown * $each)];
}

/** What is on the shelves now, in every city or in one: [good => stock], contraband included. One query. */
function trade_stock(int $city = 0, ?int $now = null): array
{
    global $db;
    $now ??= time();
    $rows = [];
    foreach ($db->all('SELECT `city`, `good`, `stock`, `at` FROM `v3_trade_stock`' . ($city > 0 ? ' WHERE `city` = ?' : ''), $city > 0 ? [$city] : []) as $r) {
        $rows[$r['good']][(int)$r['city']] = $r;
    }
    $out = [];
    foreach (trade_homes() as $good => $home) {
        if (($city === 0 || $home === $city) && MCC_TRADE_GOODS[$good][4] !== 'lot') {
            $out[$good] = trade_shelf($good, $rows[$good][$home] ?? null, $now)[0];
        }
    }
    return $out;
}

/** Crates sold lately: [city => [good => crates]]. One query. */
function trade_glut(?int $now = null): array
{
    global $db;
    $now ??= time();
    $out = [];
    foreach ($db->all('SELECT `city`, `good`, `crates`, `at` FROM `v4_trade_glut` WHERE `at` > ?', [$now - 8 * MCC_TRADE_GLUT_HALF]) as $r) {
        $out[(int)$r['city']][$r['good']] = trade_glut_now((float)$r['crates'], (int)$r['at'], $now);
    }
    return $out;
}

/**
 * The published schedule: the lot open now in each city and the next ones due, soonest first.
 * [['city', 'good', 'slot', 'at', 'ends', 'size', 'left' => crates, 'had' => by this player, 'open'], ...]. One query.
 */
function trade_schedule(int $userid, ?int $now = null, int $hours = 6): array
{
    global $db;
    $now ??= time();
    $first = intdiv($now, MCC_LOT_EVERY) - 1;
    $sold = [];
    foreach ($db->all('SELECT `l`.`city`, `l`.`slot`, `l`.`stock`, `b`.`qty` FROM `v4_trade_lots` AS `l` LEFT JOIN `v4_trade_lot_buys` AS `b` ON `b`.`city` = `l`.`city` AND `b`.`slot` = `l`.`slot` AND `b`.`userid` = ? WHERE `l`.`slot` >= ?', [$userid, $first]) as $r) {
        $sold[(int)$r['city']][(int)$r['slot']] = [(int)$r['stock'], (int)$r['qty']];
    }
    $out = [];
    foreach (trade_homes() as $good => $city) {
        if (MCC_TRADE_GOODS[$good][4] !== 'lot') {
            continue;
        }
        for ($slot = $first; $slot * MCC_LOT_EVERY < $now + $hours * 3600; $slot++) {
            $l = trade_lot($city, $good, $slot);
            if ($l['ends'] > $now && $l['at'] < $now + $hours * 3600) {
                $out[] = $l + ['city' => $city, 'good' => $good, 'left' => $sold[$city][$slot][0] ?? $l['size'], 'had' => $sold[$city][$slot][1] ?? 0, 'open' => $l['at'] <= $now];
            }
        }
    }
    usort($out, fn ($a, $b) => [$a['at'], $a['city']] <=> [$b['at'], $b['city']]);
    return $out;
}

/** What a player is carrying: [good => ['qty' => , 'paid' => ]]. */
function trade_cargo(int $userid): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT `good`, `qty`, `paid` FROM `v3_trade_cargo` WHERE `userid` = ? AND `qty` > 0 ORDER BY `good`', [$userid]) as $r) {
        if (isset(MCC_TRADE_GOODS[$r['good']])) {
            $out[$r['good']] = ['qty' => (int)$r['qty'], 'paid' => (int)$r['paid']];
        }
    }
    return $out;
}

/** How many crates a player can load: by hand and in their own hold, or in a charter's when they mean to take one. */
function trade_room(array $me, string $for = ''): int
{
    return $me['by_hand'] + ($for === 'charter' ? MCC_TRAVEL_WAYS['charter']['hold'] : ($me['vehicle'] !== null && $for !== 'rail' && $for !== 'seat' ? MCC_VEHICLES[$me['vehicle']]['hold'] : 0));
}

/** What customs pass this player in a day, in crates. A hired hold does not raise it. */
function trade_allowance(array $me): int
{
    return trade_loads($me['level']) * trade_room($me);
}

// ---- buying and selling --------------------------------------------------------------------------------------------

/** Money in or out with a line in the ledger that says what for. False, and nothing changes, if they do not have it. */
function trade_money(int $userid, int $amount, string $note): bool
{
    return heist_money($userid, $amount, $note);
}

/** Buy goods in the city the player is in. $for is how they mean to leave ('charter' lends its hold). Null when bought, or why not. */
function trade_buy(int $userid, string $good, int $qty, ?string $today = null, string $for = '', ?int $now = null): ?string
{
    global $db;
    if ($qty < 1 || !isset(MCC_TRADE_GOODS[$good])) {
        return 'Say what, and how many.';
    }
    $now ??= time();
    $why = 'That could not be bought.';
    $ok = $db->attempt(function () use ($db, $userid, $good, $qty, $today, $for, $now, &$why) {
        // the player's own row is locked first, so their purchases happen one at a time and the limits below hold
        $db->row('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $me = travel_me($userid, $now);
        [$name, , , $level, $kind] = MCC_TRADE_GOODS[$good];
        if ($me['trip'] || $me['there'] || (trade_homes()[$good] ?? 0) !== $me['location']) {
            $why = $me['trip'] ? 'You are on the road.' : 'That is not sold here.';
            return false;
        }
        if ($me['level'] < $level) {
            $why = "They sell {$name} to people they know. Come back at level {$level}.";
            return false;
        }
        $cap = trade_room($me, $for);
        if ($me['crates'] + $qty > $cap) {
            $why = "You can carry {$cap} and are carrying {$me['crates']}.";
            return false;
        }
        $today ??= date('Y-m-d');
        $most = trade_allowance($me);
        $db->run('INSERT IGNORE INTO `v3_perk_uses` (`userid`, `day`, `perk`, `uses`) VALUES (?, ?, ?, 0)', [$userid, $today, 'trade_units']);
        if ($db->exec('UPDATE `v3_perk_uses` SET `uses` = `uses` + ? WHERE `userid` = ? AND `day` = ? AND `perk` = ? AND `uses` + ? <= ?', [$qty, $userid, $today, 'trade_units', $qty, $most]) !== 1) {
            $why = "Customs allow you {$most} crates a day, and that would take you over.";
            return false;
        }
        $why = $kind === 'lot' ? trade_take_lot($userid, $good, $me, $qty, $cap, $now) : trade_take_shelf($good, $me['location'], $qty, $now);
        if ($why !== null) {
            return false;
        }
        $cost = trade_buy_price($good, $now) * $qty;
        if (!trade_money($userid, -$cost, "{$qty} x {$name}")) {
            $why = 'That comes to ' . money_formatter($cost) . '.';
            return false;
        }
        $db->run('INSERT INTO `v3_trade_cargo` (`userid`, `good`, `qty`, `paid`) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE `qty` = `qty` + VALUES(`qty`), `paid` = `paid` + VALUES(`paid`)', [$userid, $good, $qty, $cost]);
        return true;
    });
    return $ok ? null : $why;
}

/** Take crates off a shelf, which is shared with everyone: its row is held while it is counted. Null, or why not. */
function trade_take_shelf(string $good, int $city, int $qty, int $now): ?string
{
    global $db;
    $db->run('INSERT INTO `v3_trade_stock` (`city`, `good`, `stock`, `at`) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE `city` = `city`', [$city, $good, MCC_TRADE_GOODS[$good][2], $now]);
    [$stock, $at] = trade_shelf($good, $db->row('SELECT `stock`, `at` FROM `v3_trade_stock` WHERE `city` = ? AND `good` = ? FOR UPDATE', [$city, $good]), $now);
    if ($stock < $qty) {
        return 'There are not that many left. More arrive through the day.';
    }
    $db->exec('UPDATE `v3_trade_stock` SET `stock` = ?, `at` = ? WHERE `city` = ? AND `good` = ?', [$stock - $qty, $at, $city, $good]);
    return null;
}

/** Take crates from the lot that is in, within the player's share. Null, or why not. */
function trade_take_lot(int $userid, string $good, array $me, int $qty, int $cap, int $now): ?string
{
    global $db;
    $city = $me['location'];
    $slot = intdiv($now, MCC_LOT_EVERY);
    $lot = trade_lot($city, $good, $slot);
    if ($now < $lot['at'] || $now >= $lot['ends']) {
        return 'There is no lot in. The next one is on the board.';
    }
    if ($db->exec('INSERT IGNORE INTO `v4_trade_lots` (`city`, `slot`, `stock`) VALUES (?, ?, ?)', [$city, $slot, $lot['size']]) === 1) {
        $db->exec('DELETE FROM `v4_trade_lots` WHERE `slot` < ?', [$slot - 16]);              // the first sale of a lot clears away the old ones
        $db->exec('DELETE FROM `v4_trade_lot_buys` WHERE `slot` < ?', [$slot - 16]);
    }
    if ($db->exec('UPDATE `v4_trade_lots` SET `stock` = `stock` - ? WHERE `city` = ? AND `slot` = ? AND `stock` >= ?', [$qty, $city, $slot, $qty]) !== 1) {
        return 'Somebody got there first. There are not that many left.';
    }
    $share = trade_lot_share($cap);
    $db->run('INSERT IGNORE INTO `v4_trade_lot_buys` (`city`, `slot`, `userid`, `qty`) VALUES (?, ?, ?, 0)', [$city, $slot, $userid]);
    if ($db->exec('UPDATE `v4_trade_lot_buys` SET `qty` = `qty` + ? WHERE `city` = ? AND `slot` = ? AND `userid` = ? AND `qty` + ? <= ?', [$qty, $city, $slot, $userid, $qty, $share]) !== 1) {
        return "Nobody gets more than their share: {$share} crates of each lot for you.";
    }
    return null;
}

/** Sell goods in the city the player is in. Returns ['got' => , 'profit' => , 'each' => ] or why not. */
function trade_sell(int $userid, string $good, int $qty, ?int $now = null): array|string
{
    global $db;
    if ($qty < 1 || !isset(MCC_TRADE_GOODS[$good])) {
        return 'Say what, and how many.';
    }
    $now ??= time();
    $out = 'You are not carrying that many.';
    $run = [0, 0];
    $db->attempt(function () use ($db, $userid, $good, $qty, $now, &$out, &$run) {
        $u = $db->row('SELECT `u`.`location`, `t`.`userid` AS `trip`, `i`.`there` FROM `users` AS `u` LEFT JOIN `v3_travel` AS `t` ON `t`.`userid` = `u`.`userid` LEFT JOIN `v4_islands` AS `i` ON `i`.`userid` = `u`.`userid` WHERE `u`.`userid` = ? FOR UPDATE', [$userid]);
        if ($u === null || $u['trip'] !== null || island_is_there((int)$u['there'], $now)) {
            $out = 'There is nobody here to sell to.';
            return false;
        }
        $city = (int)$u['location'];
        $c = $db->row('SELECT `qty`, `paid` FROM `v3_trade_cargo` WHERE `userid` = ? AND `good` = ? FOR UPDATE', [$userid, $good]);
        if ($c === null || (int)$c['qty'] < $qty) {
            return false;
        }
        $home = trade_homes()[$good] ?? 0;
        $g = $db->row('SELECT `crates`, `at` FROM `v4_trade_glut` WHERE `city` = ? AND `good` = ? FOR UPDATE', [$city, $good]);
        $each = trade_sell_price($good, $home, $city, $now, $g === null ? 0.0 : trade_glut_now((float)$g['crates'], (int)$g['at'], $now), econ_crate($good, $city));
        $part = intdiv((int)$c['paid'] * $qty, (int)$c['qty']);
        $db->exec('UPDATE `v3_trade_cargo` SET `qty` = `qty` - ?, `paid` = `paid` - ? WHERE `userid` = ? AND `good` = ?', [$qty, $part, $userid, $good]);
        trade_money($userid, $each * $qty, "sold {$qty} x " . MCC_TRADE_GOODS[$good][0]);
        if ($home !== $city) {
            $db->run('INSERT INTO `v4_trade_glut` (`city`, `good`, `crates`, `at`) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE `crates` = `crates` * POW(0.5, GREATEST(0, VALUES(`at`) - `at`) / ' . MCC_TRADE_GLUT_HALF . ') + VALUES(`crates`), `at` = VALUES(`at`)', [$city, $good, $qty, $now]);
            $run = trade_run_note($userid, $city, $qty, $part, $each * $qty, $now);
        }
        $out = ['got' => $each * $qty, 'profit' => $each * $qty - $part, 'each' => $each];
        return true;
    });
    if (is_array($out) && $out['profit'] > 0) {
        progress_add($userid, 'trade_profit', $out['profit']);
    }
    if (is_array($out)) {
        progress_add($userid, 'runs', $run[0]);
        progress_add($userid, 'run_profit', $run[1]);
    }
    return $out;
}

/** Throw a player's contraband away. Returns how many crates there were. The caller holds the player's row. */
function trade_drop_hot(int $userid): int
{
    global $db;
    $hot = array_keys(trade_kind('hot'));
    $in = implode(', ', array_fill(0, count($hot), '?'));
    $n = (int)$db->value("SELECT COALESCE(SUM(`qty`), 0) FROM `v3_trade_cargo` WHERE `userid` = ? AND `good` IN ({$in})", [$userid, ...$hot]);
    $db->exec("DELETE FROM `v3_trade_cargo` WHERE `userid` = ? AND `good` IN ({$in})", [$userid, ...$hot]);
    return $n;
}

// ---- runs ----------------------------------------------------------------------------------------------------------

/**
 * A run is everything sold after one landing, with the fare that got the player there. Returns [1 if this sale began
 * one, how much further it took the run into profit], for the counters. The caller holds the player's row.
 */
function trade_run_note(int $userid, int $city, int $qty, int $paid, int $got, int $now): array
{
    global $db;
    $t = travel_landed($userid);
    if ($t === null || (int)$t['city'] !== $city) {
        return [0, 0];                      // they have not landed here since runs were counted
    }
    $r = $db->row('SELECT `id`, `profit` FROM `v4_runs` WHERE `userid` = ? AND `trip` = ?', [$userid, (int)$t['trips']]);
    $before = $r === null ? -(int)$t['fare'] : (int)$r['profit'];
    $after = $before + $got - $paid;
    if ($r === null) {
        $db->insert('v4_runs', ['userid' => $userid, 'trip' => (int)$t['trips'], 'origin' => (int)$t['origin'], 'city' => $city, 'way' => $t['way'], 'miles' => (int)$t['miles'], 'crates' => $qty, 'fare' => (int)$t['fare'],
            'paid' => $paid, 'got' => $got, 'profit' => $after, 'at' => $now, 'week' => date('o-\WW', $now)]);
    } else {
        $db->exec('UPDATE `v4_runs` SET `crates` = `crates` + ?, `paid` = `paid` + ?, `got` = `got` + ?, `profit` = ? WHERE `id` = ?', [$qty, $paid, $got, $after, (int)$r['id']]);
    }
    return [$r === null ? 1 : 0, max(0, $after) - max(0, $before)];
}

/** A player's last runs, newest first. */
function trade_runs(int $userid, int $limit = 20): array
{
    global $db;
    return $db->all('SELECT * FROM `v4_runs` WHERE `userid` = ? ORDER BY `trip` DESC LIMIT ' . max(1, min(100, $limit)), [$userid]);
}

/** The best run of each player this week, best first. */
function trade_board(int $limit = 10, ?int $now = null): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT `r`.*, `u`.`username` FROM `v4_runs` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`week` = ? AND `r`.`profit` > 0 ORDER BY `r`.`profit` DESC, `r`.`id` LIMIT 200', [date('o-\WW', $now ?? time())]) as $r) {
        $out[(int)$r['userid']] ??= $r;
    }
    return array_slice(array_values($out), 0, $limit);
}

/**
 * The planner's sums for one leg: the best things to load in $from for $to, by what a crate should make there.
 * $m is the state of the market: ['homes', 'stock', 'glut', 'lots' => [city => open lot]]. Contraband is left out: a
 * gamble is not a plan. Returns ['load' => [good => [qty, buy, sell]], 'crates', 'cost', 'profit'].
 */
function trade_pack(array $m, int $level, int $from, int $to, int $room, int $cash, int $buy_at, int $sell_at): array
{
    $picks = [];
    foreach (array_keys($m['homes'], $from, true) as $good) {
        [, , , $need, $kind] = MCC_TRADE_GOODS[$good];
        if ($need > $level || $kind === 'hot') {
            continue;
        }
        $there = $kind === 'lot' ? max(0, min($m['lots'][$from]['left'] ?? 0, trade_lot_share($room) - ($m['lots'][$from]['had'] ?? 0))) : ($m['stock'][$good] ?? 0);
        $buy = trade_buy_price($good, $buy_at);
        $sell = trade_sell_price($good, $from, $to, $sell_at, $m['glut'][$to][$good] ?? 0.0, econ_crate($good, $to));
        if ($there > 0 && $sell > $buy) {
            $picks[$good] = [$there, $buy, $sell];
        }
    }
    uasort($picks, fn ($a, $b) => $b[2] - $b[1] <=> $a[2] - $a[1]);
    $out = ['load' => [], 'crates' => 0, 'cost' => 0, 'profit' => 0];
    foreach ($picks as $good => [$there, $buy, $sell]) {
        $n = min($there, $room - $out['crates'], intdiv(max(0, $cash - $out['cost']), $buy));
        if ($n > 0) {
            $out['load'][$good] = [$n, $buy, $sell];
            $out['crates'] += $n;
            $out['cost'] += $n * $buy;
            $out['profit'] += $n * ($sell - $buy);
        }
    }
    return $out;
}

/**
 * Round trips from a city, best first: out with what it makes, home with what the other place makes.
 * $cities: [id => ['name', 'level']]. Each: ['city', 'miles', 'out', 'back' => packs, 'seconds', 'fares', 'profit', 'hour', 'why'].
 */
function trade_routes(array $m, array $me, array $cities, int $from, string $way, int $now): array
{
    $out = [];
    $room = trade_room($me, $way);
    $me = array_merge($me, ['crates' => 0, 'hot' => 0, 'hot_paid' => 0, 'place' => travel_place($from), 'there' => false]);
    foreach ($cities as $id => $c) {
        if ($id === $from || $c['level'] > $me['level']) {
            continue;
        }
        $miles = travel_miles(travel_place($from), travel_place($id));
        $q = travel_quote(['money' => PHP_INT_MAX, 'crates' => min($room, $me['by_hand'] + 1)] + $me, $way, $miles);     // with freight aboard, whatever is in the pocket
        if ($q['why'] !== null) {
            $out[] = ['city' => $id, 'miles' => $miles, 'why' => $q['why'], 'hour' => PHP_INT_MIN, 'profit' => 0];
            continue;
        }
        $there = $now + $q['seconds'];
        $a = trade_pack($m, $me['level'], $from, $id, $room, $me['money'] - $q['cost'], $now, $there);
        $b = trade_pack($m, $me['level'], $id, $from, $room, $me['money'] - 2 * $q['cost'] + $a['profit'], $there, $there + $q['seconds']);
        $profit = $a['profit'] + $b['profit'] - 2 * $q['cost'];
        $out[] = ['city' => $id, 'miles' => $miles, 'why' => null, 'out' => $a, 'back' => $b, 'seconds' => 2 * $q['seconds'], 'fares' => 2 * $q['cost'], 'profit' => $profit, 'hour' => (int)round($profit * 3600 / (2 * $q['seconds']))];
    }
    usort($out, fn ($x, $y) => $y['hour'] <=> $x['hour']);
    return $out;
}

/** The market as it stands, for the planner and the price lists. Three queries. */
function trade_market(int $userid, int $now): array
{
    $schedule = trade_schedule($userid, $now);
    $lots = [];
    foreach ($schedule as $l) {
        if ($l['open']) {
            $lots[$l['city']] = $l;
        }
    }
    return ['homes' => trade_homes(), 'stock' => trade_stock(0, $now), 'glut' => trade_glut($now), 'lots' => $lots, 'schedule' => $schedule];
}
