<?php
declare(strict_types=1);

/**
 * The Still: a rented cellar, barrels that age in real time, and four tastes that the cities want by turns.
 *
 * A barrel climbs to a peak and then goes off. Roughly when is known; exactly when is not, because no two casks are
 * alike. What it fetches depends on the city and the day: each city has a favourite taste today and another tomorrow,
 * and both are on the page. So the question is always the same and never has the same answer: bottle now, or wait?
 *
 * Every barrel laid down and sold draws attention, which fades by itself. At midnight the law may come. The chance is
 * worked out from the attention at that moment and is shown beforehand.
 *
 * What it earns a day, net of grain, casks, rent and bribes (worked out over 200 days, bottling near the peak and
 * selling in the better of two cities, whatever the cask and proof):
 *   level 5, 3 places: $4,500 to $7,600.   Level 20, 5 places: $8,000 to $21,000.   Level 50, 8 places: $32,000 to $74,000.
 * The daily missions alone pay $16,500, $66,000 and $165,000. The caps are the places in the cellar, the price
 * falling with each barrel sold in a city in a day, and attention: raids shut the cellar, and at 100 nothing more can
 * be laid down. A quicker trade is noticed more, so it does not earn more.
 * Any dollars quoted above were measured before the pay below level 25 came down (ordinary_day() in Payday.php): there it is less
 * now, by up to two fifths. tools/dev/income.php adds up the whole game.
 */
require_once __DIR__ . '/Payday.php';
const MCC_STILL_LEVEL = 3;                 // to rent a cellar
const MCC_STILL_WORTH = [900, 110];        // a plain barrel at its best: this, plus this for each level...
const MCC_STILL_LEVEL_CAP = 50;            // ...up to here
const MCC_STILL_TASTES = ['sweet' => 'Sweet', 'smoke' => 'Smoke', 'dark' => 'Dark', 'salt' => 'Salt'];
/** cost is a percent of a plain barrel's worth; worth is a percent of the same. All of it is invented. */
const MCC_STILL_GRAINS = [
    'corn' => ['name' => 'Marsh corn', 'taste' => 'sweet', 'cost' => 24, 'worth' => 92],
    'ash' => ['name' => 'Ash rye', 'taste' => 'smoke', 'cost' => 30, 'worth' => 100],
    'black' => ['name' => 'Black barley', 'taste' => 'dark', 'cost' => 40, 'worth' => 114],
    'salt' => ['name' => 'Saltgrass', 'taste' => 'salt', 'cost' => 34, 'worth' => 106],
];
/** peak: hours to its best, give or take; worth: percent at the peak; fall: points lost over as long again. */
const MCC_STILL_CASKS = [
    'pine' => ['name' => 'Pine tub', 'peak' => 6, 'worth' => 100, 'cost' => 5, 'fall' => 90],
    'oak' => ['name' => 'Old oak', 'peak' => 20, 'worth' => 150, 'cost' => 15, 'fall' => 60],
    'cherry' => ['name' => 'Cherry wood', 'peak' => 46, 'worth' => 230, 'cost' => 35, 'fall' => 45],
];
const MCC_STILL_PROOFS = [
    'cut' => ['name' => 'Cut', 'worth' => 82, 'heat' => 50, 'fall' => 70, 'what' => 'Half the attention, and slower to spoil'],
    'straight' => ['name' => 'Straight', 'worth' => 100, 'heat' => 100, 'fall' => 100, 'what' => 'As it comes'],
    'over' => ['name' => 'Overproof', 'worth' => 128, 'heat' => 180, 'fall' => 150, 'what' => 'Worth more, noticed more, spoils faster'],
];
const MCC_STILL_LABELS = [                 // what the bottle says
    'corn' => ['pine' => "Ferryman's Milk", 'oak' => 'Sunday Gold', 'cherry' => 'Orchard Road'],
    'ash' => ['pine' => 'Chimney Rat', 'oak' => 'Lamplighter', 'cherry' => "Widow's Coat"],
    'black' => ['pine' => 'Coal Cellar', 'oak' => 'The Long Shift', 'cherry' => 'Black Letter'],
    'salt' => ['pine' => 'Harbour Rinse', 'oak' => 'Cold Anchor', 'cherry' => 'Last Boat Home'],
];
const MCC_STILL_PEAK_SPREAD = [85, 120];   // a barrel's own peak, as a percent of what its cask promises
const MCC_STILL_START = 15;                // what a new barrel is worth, as a percent of its best, and the least it falls to
const MCC_STILL_DEMAND = [150, 115, 90, 65];   // percent paid for a city's favourite taste, its second, third and last
const MCC_STILL_DEPTH = [5, 60];           // each barrel you sold in a city today takes this many points off the next, down to this
const MCC_STILL_CARRY = ['' => 4, 'bike' => 4, 'car' => 8, 'sports' => 6, 'jet' => 10];     // bottled loads, by vehicle

const MCC_STILL_HEAT = ['lay' => 3, 'sell' => 3];
const MCC_STILL_FADE = 100;                // attention lost in an hour, in hundredths of a point
const MCC_STILL_LOW_HOURS = 12;            // lying low: nothing laid down, bottled or sold, and attention fades...
const MCC_STILL_LOW_TIMES = 3;             // ...this many times as fast
const MCC_STILL_RAID_FROM = 40;            // no raid at or under this much attention
const MCC_STILL_RAID_STEP = 80;            // over it, hundredths of a percent of chance for each hundredth of a point
const MCC_STILL_RAID_LOSS = [50, 34, 20];  // percent of the barrels lost, by back door
const MCC_STILL_RAID_AFTER = 40;           // attention once the law has been...
const MCC_STILL_RAID_SHUT = 24;            // ...and the hours the hatch is sealed, which is the real price for a busy cellar
const MCC_STILL_FULL = 100;                // at this much attention nothing more can be laid down
const MCC_STILL_BRIBE = [30, 1500, 450];   // points off; price: this, plus this for each level. Once a day
const MCC_STILL_MOVE = [4000, 700, 10, 10];    // price: this, plus this for each level; attention after; percent off every barrel for the shaking
const MCC_STILL_RENT = [1000, 200, 7];     // this, plus this for each level, for this many days
const MCC_STILL_RACKS = 3;                 // places in a new cellar
/** What can be done to the cellar. Prices are for each step in turn. */
const MCC_STILL_WORKS = [
    'racks' => ['name' => 'Dig it out', 'what' => 'One more place for a barrel', 'price' => [10000, 25000, 70000, 160000, 320000]],
    'wall' => ['name' => 'A front upstairs', 'what' => 'A laundry over the hatch. 15% less attention from every barrel, each time', 'price' => [15000, 60000, 200000]],
    'door' => ['name' => 'Back door', 'what' => 'A raid finds less: half your barrels, then a third, then a fifth', 'price' => [20000, 90000]],
    'cool' => ['name' => 'Cold stone', 'what' => 'Barrels past their best go off a quarter slower, each time', 'price' => [25000, 100000]],
];
const MCC_STILL_KEEP_DAYS = 14;            // sold and seized barrels are kept this long

function still_scale(array $n, int $level): int
{
    return $n[0] + $n[1] * pay_level($level, MCC_STILL_LEVEL_CAP);
}

/** What a kind of barrel costs to lay down, and what it is worth at its best, at a player's level. */
function still_quote(string $grain, string $cask, string $proof, int $level): array
{
    $w = still_scale(MCC_STILL_WORTH, $level);
    return ['cost' => 10 * (int)round($w * (MCC_STILL_GRAINS[$grain]['cost'] + MCC_STILL_CASKS[$cask]['cost']) / 1000),
        'top' => 10 * (int)round($w * MCC_STILL_GRAINS[$grain]['worth'] * MCC_STILL_CASKS[$cask]['worth'] * MCC_STILL_PROOFS[$proof]['worth'] / 10000000)];
}

/** How good a barrel is at a moment, as a percent of its best: a slow start, a climb, a short flat top, and down. */
function still_grade(array $b, int $at, int $cool = 0): int
{
    if ($b['state'] !== 'ageing') {
        return (int)$b['grade'];
    }
    $x = max(0, $at - (int)$b['laid']) / max(1, (int)$b['peak']);
    if ($x <= 1) {
        return (int)round(MCC_STILL_START + (100 - MCC_STILL_START) * $x * $x * (3 - 2 * $x));
    }
    $fall = MCC_STILL_CASKS[$b['cask']]['fall'] * MCC_STILL_PROOFS[$b['proof']]['fall'] / 100 * (0.75 ** $cool);
    return max(MCC_STILL_START, (int)round(100 - $fall * ($x - 1) ** 1.3));
}

/** What a city pays for each taste on a day, in percent: ['sweet' => 150, 'smoke' => 65, ...]. The same for everyone. */
function still_demand(int $city, ?string $day = null): array
{
    $h = hash('sha256', 'still|' . $city . '|' . ($day ?? date('Y-m-d')));
    $order = array_keys(MCC_STILL_TASTES);
    for ($i = 3; $i > 0; $i--) {
        $j = hexdec(substr($h, $i * 4, 4)) % ($i + 1);
        [$order[$i], $order[$j]] = [$order[$j], $order[$i]];
    }
    $out = array_combine($order, MCC_STILL_DEMAND);
    return array_replace(MCC_STILL_TASTES, $out);
}

/** What the next barrel sold in a city today is paid, as a percent, when $sold have been sold there already. */
function still_depth(int $sold): int
{
    return max(MCC_STILL_DEPTH[1], 100 - MCC_STILL_DEPTH[0] * $sold);
}

function still_price(array $b, int $grade, int $demand, int $sold, int $city = 0): int
{
    return (int)round((int)$b['top'] * $grade / 100 * $demand / 100 * still_depth($sold) / 100 * ($city > 0 ? market_soft('drink', $city, 0.5) : 1));
}

function still_label(array $b): string
{
    return MCC_STILL_LABELS[$b['grain']][$b['cask']];
}

/** Attention at a moment, in hundredths: it fades steadily, and faster while the player lies low. */
function still_heat(array $c, int $at): int
{
    $from = (int)$c['heat_at'];
    $span = max(0, $at - $from);
    $low = max(0, min($at, (int)$c['low_until']) - $from);
    return max(0, (int)$c['heat'] - intdiv(($span + $low * (MCC_STILL_LOW_TIMES - 1)) * MCC_STILL_FADE, 3600));
}

/** The chance of a raid, in hundredths of a percent, for attention in hundredths of a point. */
function still_raid_chance(int $heat): int
{
    return max(0, intdiv((min($heat, MCC_STILL_FULL * 100) - MCC_STILL_RAID_FROM * 100) * MCC_STILL_RAID_STEP, 100));
}

function still_midnight(int $after): int
{
    return (int)strtotime('tomorrow', $after);
}

function still_places(array $c): int
{
    return MCC_STILL_RACKS + (int)$c['racks'];
}

/** Attention a barrel brings, in hundredths, after its proof, the front upstairs, and a meter that does not turn (engine/mods/MeterWire.php). */
function still_heat_of(string $what, string $proof, array $c): int
{
    return (int)round(MCC_STILL_HEAT[$what] * MCC_STILL_PROOFS[$proof]['heat'] * (100 - 15 * (int)$c['wall']) / 100 * (bypass_quiet($c) ? 1 - MCC_BYPASS_QUIET / 100 : 1));
}

function still_cellar(int $userid, bool $lock = false): ?array
{
    global $db;
    return $db->row('SELECT * FROM `v4_cellars` WHERE `userid` = ?' . ($lock ? ' FOR UPDATE' : ''), [$userid]);
}

/** The player's barrels, ageing or bottled, oldest first. */
function still_barrels(int $userid): array
{
    global $db;
    return $db->all("SELECT * FROM `v4_barrels` WHERE `userid` = ? AND `state` IN ('ageing', 'bottled') ORDER BY `id`", [$userid]);
}

/** How many barrels the player has sold today, by city. */
function still_sold_today(int $userid): array
{
    global $db;
    return array_map('intval', array_column($db->all("SELECT `city`, COUNT(*) AS `n` FROM `v4_barrels` WHERE `userid` = ? AND `state` = 'sold' AND `done_at` >= ? GROUP BY `city`", [$userid, (int)strtotime('today')]), 'n', 'city'));
}

/**
 * The midnights since anyone last looked: at each, the law may come. Worked out on the next visit, one midnight at a
 * time with the attention there was then, so it comes to the same as if it had happened at the time.
 * Call with the cellar's row locked. Returns the barrels lost, or null if the law did not come.
 */
function still_nights(array &$c, int $now): ?array
{
    global $db;
    $lost = null;
    $uid = (int)$c['userid'];
    $m = still_midnight((int)$c['checked']);
    if ($m > $now) {
        return $lost;
    }
    for ($i = 0; $m <= $now && $i < 60; $i++, $m = still_midnight($m)) {
        $chance = still_raid_chance(still_heat($c, $m));
        if ($chance === 0) {
            break;                         // attention only fades from here, so the nights after are quiet too
        }
        if (random_int(1, 10000) > $chance) {
            continue;
        }
        $here = $db->all("SELECT * FROM `v4_barrels` WHERE `userid` = ? AND `state` = 'ageing' AND `laid` <= ? ORDER BY `id`", [$uid, $m]);
        $lost = [];
        $take = (int)ceil(count($here) * MCC_STILL_RAID_LOSS[(int)$c['door']] / 100);
        for (; $take > 0; $take--) {
            $b = array_splice($here, random_int(0, count($here) - 1), 1)[0];
            $db->exec("UPDATE `v4_barrels` SET `state` = 'seized', `grade` = ?, `done_at` = ? WHERE `id` = ? AND `state` = 'ageing'", [still_grade($b, $m, (int)$c['cool']), $m, (int)$b['id']]);
            $lost[] = still_label($b);
        }
        [$c['heat'], $c['heat_at'], $c['low_until']] = [MCC_STILL_RAID_AFTER * 100, $m, $m + MCC_STILL_RAID_SHUT * 3600];
        $n = count($lost);
        event_add($uid, 'The law came down the steps of your cellar in ' . e(city_name((int)$c['city'])) . ($n ? ' and took an axe to ' . ($n === 1 ? 'a barrel' : "{$n} barrels") : ' and found nothing') . ". <a href='still.php'>The Still</a>");
    }
    $c['checked'] = $now;
    $db->exec('UPDATE `v4_cellars` SET `heat` = ?, `heat_at` = ?, `low_until` = ?, `checked` = ? WHERE `userid` = ?', [(int)$c['heat'], (int)$c['heat_at'], (int)$c['low_until'], $now, $uid]);
    if ($lost) {
        wire_post('crime', $uid, 'lost ' . (count($lost) === 1 ? 'a barrel' : count($lost) . ' barrels') . ' when the law raided a cellar', (int)$c['city']);
    }
    return $lost;
}

/** Bring the cellar up to date on a visit. Returns the barrels the law took, if it came since the last one, or null. */
function still_catch_up(int $userid, ?int $now = null): ?array
{
    global $db;
    $now ??= time();
    $c = still_cellar($userid);
    if ($c === null || still_midnight((int)$c['checked']) > $now) {
        return null;
    }
    return $db->transaction(function () use ($userid, $now) {
        $c = still_cellar($userid, true);
        return $c === null ? null : still_nights($c, $now);
    });
}

/**
 * One piece of work in the cellar. The player's own row is locked first, then the cellar, so whatever is sent from
 * several devices happens in turn. $work gets the player and the cellar and returns what happened as an array, or a
 * sentence saying why not, in which case nothing has changed.
 */
function still_do(int $userid, callable $work, ?int $now = null): array|string
{
    global $db;
    $now ??= time();
    $out = 'You have no cellar.';
    $db->attempt(function () use ($db, $userid, $work, $now, &$out) {
        $u = $db->row('SELECT `level`, `location` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $c = still_cellar($userid, true);
        if ($u === null || $c === null) {
            return false;
        }
        still_nights($c, $now);
        $out = $work($u, $c, $now);
        return true;                       // a refusal is given before anything is changed; what the night did stands
    });
    return $out;
}

/** Add to (or take from) the attention, in hundredths of a point. */
function still_heat_add(array $c, int $by, int $now): int
{
    global $db;
    $heat = max(0, min(2 * MCC_STILL_FULL * 100, still_heat($c, $now) + $by));
    $db->exec('UPDATE `v4_cellars` SET `heat` = ?, `heat_at` = ? WHERE `userid` = ?', [$heat, $now, (int)$c['userid']]);
    return $heat;
}

/** Why no work can be done, or null. $inside is for work that needs the player in the cellar. */
function still_blocked(array $u, array $c, int $now, bool $inside = true): ?string
{
    if ((int)$c['low_until'] > $now) {
        return 'The hatch is shut. Nothing moves until ' . date('H:i', (int)$c['low_until']) . '.';
    }
    if ($inside && (int)$c['paid_until'] <= $now) {
        return 'The rent has run out and the landlord has changed the lock.';
    }
    if ($inside && (int)$c['city'] !== (int)$u['location']) {
        return 'Your cellar is in ' . e(city_name((int)$c['city'])) . ', and you are not.';
    }
    return null;
}

/** Rent a cellar where the player is standing. */
function still_open(int $userid, ?int $now = null): array|string
{
    global $db;
    $now ??= time();
    $out = 'You already have a cellar.';
    $db->attempt(function () use ($db, $userid, $now, &$out) {
        $u = $db->row('SELECT `level`, `location` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        if ($u === null || still_cellar($userid) !== null) {
            return false;
        }
        if ((int)$u['level'] < MCC_STILL_LEVEL) {
            $out = 'Nobody will rent you a cellar before level ' . MCC_STILL_LEVEL . '.';
            return false;
        }
        $rent = still_scale(MCC_STILL_RENT, (int)$u['level']);
        if (!wallet_take($userid, 'money', $rent)) {
            $out = 'The first week is ' . money_formatter($rent) . ', and you do not have it on you.';
            return false;
        }
        $db->insert('v4_cellars', ['userid' => $userid, 'city' => (int)$u['location'], 'paid_until' => $now + MCC_STILL_RENT[2] * 86400, 'heat_at' => $now, 'checked' => $now, 'opened' => $now]);
        $out = ['money' => -$rent];
        return true;
    });
    return $out;
}

function still_lay(int $userid, string $grain, string $cask, string $proof, ?int $now = null): array|string
{
    global $db;
    if (!isset(MCC_STILL_GRAINS[$grain], MCC_STILL_CASKS[$cask], MCC_STILL_PROOFS[$proof])) {
        return 'Choose a grain, a cask and a proof.';
    }
    return still_do($userid, function (array $u, array $c, int $now) use ($db, $userid, $grain, $cask, $proof) {
        $why = still_blocked($u, $c, $now);
        if ($why !== null) {
            return $why;
        }
        if ((int)$db->value("SELECT COUNT(*) FROM `v4_barrels` WHERE `userid` = ? AND `state` = 'ageing'", [$userid]) >= still_places($c)) {
            return 'There is no place left in the cellar.';
        }
        if (still_heat($c, $now) >= MCC_STILL_FULL * 100) {
            return 'Too many eyes on the hatch. Nobody will carry a barrel past them until attention drops under ' . MCC_STILL_FULL . '.';
        }
        $q = still_quote($grain, $cask, $proof, (int)$u['level']);
        if (!wallet_take($userid, 'money', $q['cost'])) {
            return 'That comes to ' . money_formatter($q['cost']) . ', and you do not have it on you.';
        }
        $peak = MCC_STILL_CASKS[$cask]['peak'] * 36 * random_int(MCC_STILL_PEAK_SPREAD[0], MCC_STILL_PEAK_SPREAD[1]);
        $id = $db->insert('v4_barrels', ['userid' => $userid, 'grain' => $grain, 'cask' => $cask, 'proof' => $proof, 'laid' => $now, 'peak' => $peak, 'top' => $q['top'], 'cost' => $q['cost']]);
        still_heat_add($c, still_heat_of('lay', $proof, $c), $now);
        $db->exec("DELETE FROM `v4_barrels` WHERE `userid` = ? AND `state` IN ('sold', 'seized') AND `done_at` < ?", [$userid, $now - MCC_STILL_KEEP_DAYS * 86400]);
        return ['money' => -$q['cost'], 'id' => $id, 'label' => MCC_STILL_LABELS[$grain][$cask]];
    }, $now);
}

function still_carry(int $userid): int
{
    return MCC_STILL_CARRY[(string)vehicle_of($userid)] ?? MCC_STILL_CARRY[''];
}

/** Take a barrel out of the cellar. From here it neither gains nor loses. */
function still_bottle(int $userid, int $id, ?int $now = null): array|string
{
    global $db;
    return still_do($userid, function (array $u, array $c, int $now) use ($db, $userid, $id) {
        $why = still_blocked($u, $c, $now);
        if ($why !== null) {
            return $why;
        }
        $b = $db->row("SELECT * FROM `v4_barrels` WHERE `id` = ? AND `userid` = ? AND `state` = 'ageing' FOR UPDATE", [$id, $userid]);
        if ($b === null) {
            return 'That barrel is not in your cellar.';
        }
        $carry = still_carry($userid);
        if ((int)$db->value("SELECT COUNT(*) FROM `v4_barrels` WHERE `userid` = ? AND `state` = 'bottled'", [$userid]) >= $carry) {
            return "You can carry {$carry} loads, and you are. Sell something first.";
        }
        $grade = still_grade($b, $now, (int)$c['cool']);
        $db->exec("UPDATE `v4_barrels` SET `state` = 'bottled', `grade` = ?, `done_at` = ? WHERE `id` = ?", [$grade, $now, $id]);
        return ['grade' => $grade, 'label' => still_label($b), 'early' => $now - (int)$b['laid'] < (int)$b['peak']];
    }, $now);
}

/** Sell one bottled load where the player is standing, or all of them ($id 0), dearest first. */
function still_sell(int $userid, int $id, ?int $now = null): array|string
{
    global $db;
    $out = still_do($userid, function (array $u, array $c, int $now) use ($db, $userid, $id) {
        $why = still_blocked($u, $c, $now, false);
        if ($why !== null) {
            return $why;
        }
        $city = (int)$u['location'];
        $all = $db->all("SELECT * FROM `v4_barrels` WHERE `userid` = ? AND `state` = 'bottled'" . ($id > 0 ? ' AND `id` = ?' : '') . ' ORDER BY `id` FOR UPDATE', $id > 0 ? [$userid, $id] : [$userid]);
        if (!$all) {
            return $id > 0 ? 'You are not carrying that.' : 'You are not carrying anything.';
        }
        $want = still_demand($city, date('Y-m-d', $now));
        $all = still_dearest($all, $want);
        $sold = still_sold_today($userid)[$city] ?? 0;
        [$money, $heat, $best] = [0, 0, false];
        foreach ($all as $b) {
            $d = $want[MCC_STILL_GRAINS[$b['grain']]['taste']];
            $got = still_price($b, (int)$b['grade'], $d, $sold++, $city);
            $db->exec("UPDATE `v4_barrels` SET `state` = 'sold', `done_at` = ?, `city` = ?, `got` = ? WHERE `id` = ?", [$now, $city, $got, (int)$b['id']]);
            $money += $got;
            $heat += still_heat_of('sell', $b['proof'], $c);
            $best = $best || ((int)$b['grade'] >= 97 && $d === MCC_STILL_DEMAND[0]);
        }
        wallet_give($userid, 'money', $money);
        still_heat_add($c, $heat, $now);
        return ['money' => $money, 'count' => count($all), 'label' => still_label($all[0]), 'best' => $best, 'cost' => array_sum(array_column($all, 'cost'))];
    }, $now);
    if (is_array($out)) {
        progress_add($userid, 'barrels', $out['count']);
        heat_add($userid, 6, 'sold drink out of a van');
    }
    return $out;
}

/** Loads in the order they should be sold: the one worth most first, since each sale lowers the next price. */
function still_dearest(array $loads, array $want): array
{
    $v = fn (array $b): int => (int)$b['top'] * (int)$b['grade'] * $want[MCC_STILL_GRAINS[$b['grain']]['taste']];
    usort($loads, fn (array $a, array $b): int => $v($b) <=> $v($a) ?: (int)$a['id'] <=> (int)$b['id']);
    return $loads;
}

function still_rent(int $userid, ?int $now = null): array|string
{
    global $db;
    return still_do($userid, function (array $u, array $c, int $now) use ($db, $userid) {
        if ((int)$c['paid_until'] > $now + MCC_STILL_RENT[2] * 86400) {
            return 'The landlord takes two weeks at most.';
        }
        $rent = still_scale(MCC_STILL_RENT, (int)$u['level']);
        if (!wallet_take($userid, 'money', $rent)) {
            return 'A week is ' . money_formatter($rent) . ', and you do not have it on you.';
        }
        $until = max($now, (int)$c['paid_until']) + MCC_STILL_RENT[2] * 86400;
        $db->exec('UPDATE `v4_cellars` SET `paid_until` = ? WHERE `userid` = ?', [$until, $userid]);
        return ['money' => -$rent, 'until' => $until];
    }, $now);
}

function still_lie_low(int $userid, ?int $now = null): array|string
{
    global $db;
    return still_do($userid, function (array $u, array $c, int $now) use ($db, $userid) {
        if ((int)$c['low_until'] > $now) {
            return 'The hatch is shut already.';
        }
        still_heat_add($c, 0, $now);       // what has faded so far is settled at the old rate
        $db->exec('UPDATE `v4_cellars` SET `low_until` = ? WHERE `userid` = ?', [$now + MCC_STILL_LOW_HOURS * 3600, $userid]);
        return ['until' => $now + MCC_STILL_LOW_HOURS * 3600];
    }, $now);
}

function still_bribe(int $userid, ?int $now = null): array|string
{
    global $db;
    return still_do($userid, function (array $u, array $c, int $now) use ($db, $userid) {
        $today = date('Y-m-d', $now);
        if ($c['bribed'] === $today) {
            return 'The captain has had an envelope today. Another would look like panic.';
        }
        if (still_heat($c, $now) < 100) {
            return 'Nobody is looking at you. Keep your money.';
        }
        $price = still_scale([MCC_STILL_BRIBE[1], MCC_STILL_BRIBE[2]], (int)$u['level']);
        if (!wallet_take($userid, 'money', $price)) {
            return 'The captain wants ' . money_formatter($price) . ' in cash.';
        }
        $db->exec('UPDATE `v4_cellars` SET `bribed` = ? WHERE `userid` = ?', [$today, $userid]);
        return ['money' => -$price, 'heat' => still_heat_add($c, -MCC_STILL_BRIBE[0] * 100, $now)];
    }, $now);
}

/** Move everything to a cellar in the city the player is in. */
function still_move(int $userid, ?int $now = null): array|string
{
    global $db;
    return still_do($userid, function (array $u, array $c, int $now) use ($db, $userid) {
        $why = still_blocked($u, $c, $now, false);
        if ($why !== null) {
            return $why;
        }
        if ((int)$c['city'] === (int)$u['location']) {
            return 'Your cellar is in this city. Go to the one you want it in.';
        }
        if ((int)$c['paid_until'] <= $now) {
            return 'The landlord wants the rent before anything leaves the building.';
        }
        $price = still_scale(MCC_STILL_MOVE, (int)$u['level']);
        if (!wallet_take($userid, 'money', $price)) {
            return 'The carters want ' . money_formatter($price) . ', and you do not have it on you.';
        }
        $heat = min(MCC_STILL_MOVE[2] * 100, still_heat($c, $now));
        $db->exec('UPDATE `v4_cellars` SET `city` = ?, `heat` = ?, `heat_at` = ? WHERE `userid` = ?', [(int)$u['location'], $heat, $now, $userid]);
        $n = $db->exec("UPDATE `v4_barrels` SET `top` = FLOOR(`top` * ? / 100) WHERE `userid` = ? AND `state` = 'ageing'", [100 - MCC_STILL_MOVE[3], $userid]);
        return ['money' => -$price, 'barrels' => $n];
    }, $now);
}

function still_work(int $userid, string $work, ?int $now = null): array|string
{
    global $db;
    if (!isset(MCC_STILL_WORKS[$work])) {
        return 'Nobody knows how to do that.';
    }
    return still_do($userid, function (array $u, array $c, int $now) use ($db, $userid, $work) {
        $why = still_blocked($u, $c, $now);
        if ($why !== null) {
            return $why;
        }
        $price = MCC_STILL_WORKS[$work]['price'][(int)$c[$work]] ?? null;
        if ($price === null) {
            return 'There is nothing more to do there.';
        }
        if (!wallet_take($userid, 'money', $price)) {
            return 'The work costs ' . money_formatter($price) . ', and you do not have it on you.';
        }
        $db->exec("UPDATE `v4_cellars` SET `{$work}` = `{$work}` + 1 WHERE `userid` = ?", [$userid]);
        return ['money' => -$price];
    }, $now);
}

/** Take some attention off a player's cellar (a fixer's favour). Returns the points taken off, 0 with no cellar. */
function still_cool(int $userid, int $points, ?int $now = null): int
{
    $out = still_do($userid, function (array $u, array $c, int $now) use ($points) {
        $before = still_heat($c, $now);
        return ['off' => intdiv($before - still_heat_add($c, -$points * 100, $now) + 99, 100)];
    }, $now);
    return is_array($out) ? $out['off'] : 0;
}
