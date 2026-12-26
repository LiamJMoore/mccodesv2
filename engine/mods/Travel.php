<?php
declare(strict_types=1);

/**
 * Getting about: between cities, and out to a private island (engine/mods/Island.php).
 *
 * A journey is a row in v3_travel. Until it ends the player is still counted in the city they left, cannot be
 * attacked, and can only use pages that make sense from a seat (mail, events, the forums, their account).
 * They arrive the next time they, or the live update in their browser, load a page after the arrival time.
 *
 * There is always the monorail: one fare, five minutes to anywhere. Your own vehicle on the road takes the same time
 * to every city too. Whatever flies takes as long as the distance: each city has a fixed place on the chart, worked
 * out from its number, so A to B is as far as B to A and never changes. You can buy a seat, charter a plane, or own
 * one; planes differ in pace, in how many crates go in the hold, in what a mile costs and in how far they reach.
 * A player owns one vehicle at a time; buying another trades the old one in.
 *
 * On some flights something comes up, and the player may answer it once. The rolls are made here, never in the browser.
 */
const MCC_TRAVEL_FARE = 1000;             // the monorail ticket, as it has always been
const MCC_TRAVEL_SECONDS = 300;           // the monorail
const MCC_VEHICLE_RESALE_PERCENT = 50;
/**
 * The garage. 'seconds' is the whole journey; for a plane it is taking off and landing, and 'pace' the seconds each
 * hundred miles adds. 'hold' is crates on top of what the player carries by hand, 'fuel' dollars a mile, 'range' miles
 * (0: anywhere). 'strip' is the island airstrip it needs. The jet costs nothing to run without freight: it never did.
 */
const MCC_VEHICLES = [
    'bike' => ['name' => 'Motorbike', 'price' => 50000, 'seconds' => 240, 'hold' => 0, 'line' => 'No boot, no ticket, no waiting on a platform.'],
    'car' => ['name' => 'Saloon', 'price' => 250000, 'seconds' => 180, 'hold' => 5, 'line' => 'Room in the boot, and nobody looks twice at it.'],
    'kestrel' => ['name' => 'Kestrel', 'price' => 600000, 'seconds' => 40, 'pace' => 14, 'hold' => 10, 'fuel' => 0.8, 'range' => 650, 'strip' => 1, 'line' => 'One engine and a canvas roof. Lands on grass. Will not cross the whole chart.'],
    'sports' => ['name' => 'Sports Car', 'price' => 1500000, 'seconds' => 120, 'hold' => 2, 'line' => 'Two seats and a rumour of luggage space.'],
    'dray' => ['name' => 'Dray', 'price' => 3000000, 'seconds' => 55, 'pace' => 17, 'hold' => 35, 'fuel' => 1.6, 'range' => 0, 'strip' => 2, 'line' => 'A twin-engined freighter. Slow for a plane, and it carries everything.'],
    'jet' => ['name' => 'Private Jet', 'price' => 10000000, 'seconds' => 20, 'pace' => 3.8, 'hold' => 20, 'fuel' => 2, 'range' => 0, 'strip' => 2, 'line' => 'Anywhere on the chart inside a minute. Fuel is only charged when there is freight in the hold.'],
];
/** What anybody can pay to use. 'fare' and so much a mile; the launch goes only to an island (see travel_quote). */
const MCC_TRAVEL_WAYS = [
    'rail' => ['name' => 'Monorail', 'fare' => MCC_TRAVEL_FARE, 'mile' => 0, 'seconds' => MCC_TRAVEL_SECONDS, 'pace' => 0, 'hold' => 0],
    'seat' => ['name' => 'Scheduled flight', 'fare' => 1200, 'mile' => 1.5, 'seconds' => 70, 'pace' => 14, 'hold' => 0],
    'charter' => ['name' => 'Charter', 'fare' => 2000, 'mile' => 2, 'seconds' => 45, 'pace' => 10, 'hold' => 25],
    'boat' => ['name' => 'Launch', 'fare' => 2000, 'mile' => 0, 'seconds' => 480, 'pace' => 0, 'hold' => 0],
];
const MCC_TRAVEL_ISLAND = 0;              // the destination that is not a city: the traveller's own island
const MCC_CHART = [1000, 620];            // the chart, in units...
const MCC_CHART_MILE = 1.2;               // ...and the miles in one
const MCC_VEHICLE_FIT_PERCENT = 6;        // a hidden compartment, as part of the vehicle's price...
const MCC_VEHICLE_FIT_MIN = 15000;        // ...and at least this
const MCC_CUSTOMS_BASE = 5;               // the chance of a customs search with contraband aboard, in points...
const MCC_CUSTOMS_PER_CRATE = 0.7;        // ...this much more for each crate of it
const MCC_CUSTOMS_MAX = 60;
const MCC_CUSTOMS_FITTED = 60;            // percent of the chance left with a hidden compartment
const MCC_CUSTOMS_SEAT = 130;             // percent of it at an airport terminal, where they have time to look
const MCC_CUSTOMS_BRIBE = 12;             // a bribe, as percent of what the contraband cost; it cuts the chance to a third
const MCC_CUSTOMS_FINE = 50;              // the fine, as percent of what the contraband cost, or what is in the pocket if less
const MCC_STORM_CHANCE = 22;              // percent of flights that meet weather, under a grey sky (see weather_rough)
/** Pages a player can use while travelling. Everything else waits until they arrive. */
const MCC_TRAVEL_PAGES = ['index.php', 'loggedin.php', 'monorail.php', 'vehicles.php', 'events.php', 'mailbox.php', 'chat.php', 'contactlist.php', 'friendslist.php', 'blacklist.php', 'forums.php', 'newspaper.php',
    'announcements.php', 'viewuser.php', 'userlist.php', 'usersonline.php', 'stafflist.php', 'search.php', 'searchname.php', 'searchlocation.php', 'targets.php', 'notebook.php', 'halloffame.php', 'stats.php', 'preferences.php', 'app.php', 'preport.php',
    'tickets.php', 'ledger.php', 'books.php', 'merits.php', 'achievements.php', 'plates.php', 'edge.php', 'record.php', 'apikey.php', 'api.php', 'logout.php', 'helptutorial.php', 'gamerules.php', 'polling.php', 'polls_view.php', 'donator.php', 'store.php', 'purchases.php', 'rush.php', 'crystalshop.php',
    'fame.php', 'inventory.php', 'iteminfo.php', 'season.php', 'explore.php', 'hub.php', 'trade.php', 'island.php', 'contests.php', 'heat.php', 'phone.php', 'feed.php', 'weather.php', 'world.php',
'disaster.php',
    'wire.php', 'stories.php', 'story.php', 'saga.php', 'skills.php', 'museum.php', 'cases.php', 'outfit.php', 'hunter.php', 'dossier.php',
    'welcome.php', 'mentors.php', 'back.php', 'prompt.php', 'ladders.php', 'year.php', 'press.php', 'apidocs.php', 'vaults.php'];

/** The key of the player's vehicle, or null. */
function vehicle_of(int $userid): ?string
{
    global $db;
    $v = $db->value('SELECT `vehicle` FROM `v3_vehicles` WHERE `userid` = ?', [$userid]);
    return is_string($v) && isset(MCC_VEHICLES[$v]) ? $v : null;
}

function vehicle_resale(string $vehicle): int
{
    return intdiv(MCC_VEHICLES[$vehicle]['price'] * MCC_VEHICLE_RESALE_PERCENT, 100);
}

/** Buy a vehicle, trading in the one the player has. Null when bought, or why not. */
function vehicle_buy(int $userid, string $vehicle): ?string
{
    global $db;
    if (!isset(MCC_VEHICLES[$vehicle])) {
        return 'There is no such vehicle.';
    }
    $why = 'You cannot afford it.';
    $db->attempt(function () use ($db, $userid, $vehicle, &$why) {
        $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);       // one purchase at a time
        $old = vehicle_of($userid);
        if ($old === $vehicle) {
            $why = 'You already own one.';
            return false;
        }
        $net = MCC_VEHICLES[$vehicle]['price'] - ($old === null ? 0 : vehicle_resale($old));
        if ($net > 0 ? !wallet_take($userid, 'money', $net) : ($net < 0 && !wallet_give($userid, 'money', -$net))) {
            return false;
        }
        $db->exec('INSERT INTO `v3_vehicles` (`userid`, `vehicle`, `bought`) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `vehicle` = VALUES(`vehicle`), `bought` = VALUES(`bought`), `fitted` = 0', [$userid, $vehicle, time()]);
        $why = null;
        return true;
    });
    return $why;
}

/** Sell the player's vehicle for its resale value. Returns what was paid, or 0. */
function vehicle_sell(int $userid): int
{
    global $db;
    $paid = 0;
    $db->attempt(function () use ($db, $userid, &$paid) {
        $v = $db->value('SELECT `vehicle` FROM `v3_vehicles` WHERE `userid` = ? FOR UPDATE', [$userid]);
        if ($v === null || $db->exec('DELETE FROM `v3_vehicles` WHERE `userid` = ?', [$userid]) !== 1) {
            return false;
        }
        $paid = isset(MCC_VEHICLES[$v]) ? vehicle_resale($v) : 0;
        return $paid === 0 || wallet_give($userid, 'money', $paid);
    });
    return $paid;
}

function vehicle_flies(?string $vehicle): bool
{
    return $vehicle !== null && isset(MCC_VEHICLES[$vehicle]['pace']);
}

function vehicle_fit_price(string $vehicle): int
{
    return max(MCC_VEHICLE_FIT_MIN, intdiv(MCC_VEHICLES[$vehicle]['price'] * MCC_VEHICLE_FIT_PERCENT, 100));
}

/** Have a hidden compartment built into the player's vehicle. Null when it is in, or why not. */
function vehicle_fit(int $userid): ?string
{
    global $db;
    $why = 'You cannot afford it.';
    $db->attempt(function () use ($db, $userid, &$why) {
        $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $v = $db->row('SELECT `vehicle`, `fitted` FROM `v3_vehicles` WHERE `userid` = ?', [$userid]);
        if ($v === null || !isset(MCC_VEHICLES[$v['vehicle']]) || (int)$v['fitted'] > 0) {
            $why = $v === null ? 'You have nothing to build it into.' : 'It has one already.';
            return false;
        }
        if (!trade_money($userid, -vehicle_fit_price($v['vehicle']), 'hidden compartment') || $db->exec('UPDATE `v3_vehicles` SET `fitted` = 1 WHERE `userid` = ? AND `fitted` = 0', [$userid]) !== 1) {
            return false;
        }
        $why = null;
        return true;
    });
    return $why;
}

// ---- the chart -----------------------------------------------------------------------------------------------------

/**
 * Where a city is on the chart: [x, y]. Worked out from its number alone, by steps that never land two of them close
 * together, so nothing is stored, a new city moves nobody, and a renamed one stays where it is.
 */
function travel_place(int $city): array
{
    $r = art_random($city * 83 + 15);
    return [110 + (int)round(fmod(0.5 + $city * 0.7548776662, 1.0) * 780) + $r(-44, 44), 110 + (int)round(fmod(0.5 + $city * 0.5698402910, 1.0) * 390) + $r(-36, 36)];
}

/** Where an island is: somewhere along the edge of the chart, where no city can be. */
function travel_island_place(int $seed): array
{
    $r = art_random($seed * 7 + 3);
    return match ($r(0, 3)) {
        0 => [$r(90, 910), $r(34, 52)],
        1 => [$r(90, 910), $r(560, 582)],
        2 => [$r(38, 56), $r(90, 530)],
        default => [$r(944, 962), $r(90, 530)],
    };
}

/** @param array $a and $b: places, as [x, y] */
function travel_miles(array $a, array $b): int
{
    return max(60, (int)round(hypot($a[0] - $b[0], $a[1] - $b[1]) * MCC_CHART_MILE));
}

/**
 * The traveller, as every question about a journey needs them: where they stand, what they drive, what they carry.
 * ['level', 'money', 'location', 'there' => on their island, 'place', 'vehicle', 'fitted', 'isle' => the island or null,
 *  'crates', 'hot' => crates of contraband, 'hot_paid', 'by_hand', 'trip' => under way].
 */
function travel_me(int $userid, ?int $now = null): array
{
    global $db;
    $now ??= time();
    $u = $db->row('SELECT `u`.`level`, `u`.`money`, `u`.`location`, `v`.`vehicle`, `v`.`fitted`, `i`.`seed`, `i`.`name`, `i`.`there`, `i`.`jetty`, `i`.`airstrip`, `i`.`guards`, `i`.`paid_until`, `i`.`yacht`, `i`.`pilot`, `i`.`wages_until`, (`t`.`userid` IS NOT NULL) AS `trip`
                   FROM `users` AS `u` LEFT JOIN `v3_vehicles` AS `v` ON `v`.`userid` = `u`.`userid` LEFT JOIN `v4_islands` AS `i` ON `i`.`userid` = `u`.`userid` LEFT JOIN `v3_travel` AS `t` ON `t`.`userid` = `u`.`userid`
                   WHERE `u`.`userid` = ?', [$userid]);
    if ((int)$u['pilot'] > 0 && (int)$u['wages_until'] <= $now && island_wages($userid, $now)) {               // the pilot is paid by the day
        $u = ['wages_until' => (int)$db->value('SELECT `wages_until` FROM `v4_islands` WHERE `userid` = ? AND `pilot` > 0', [$userid], 0), 'money' => $db->value('SELECT `money` FROM `users` WHERE `userid` = ?', [$userid])] + $u;
    }
    $isle = $u['seed'] === null ? null : ['seed' => (int)$u['seed'], 'name' => (string)$u['name'], 'jetty' => (int)$u['jetty'], 'airstrip' => (int)$u['airstrip'],
        'guards' => (int)$u['paid_until'] > $now ? (int)$u['guards'] : 0, 'yacht' => (int)$u['yacht'], 'pilot' => (int)$u['pilot'] > 0 && min((int)$u['paid_until'], (int)$u['wages_until']) > $now, 'place' => travel_island_place((int)$u['seed'])];
    $there = $isle !== null && island_is_there((int)$u['there'], $now);
    $me = ['level' => (int)$u['level'], 'money' => (int)$u['money'], 'location' => (int)$u['location'], 'there' => $there, 'place' => $there ? $isle['place'] : travel_place((int)$u['location']),
        'vehicle' => isset(MCC_VEHICLES[$u['vehicle'] ?? '']) ? $u['vehicle'] : null, 'fitted' => (int)$u['fitted'] > 0, 'isle' => $isle, 'crates' => 0, 'hot' => 0, 'hot_paid' => 0,
        'by_hand' => trade_capacity((int)$u['level']), 'trip' => (bool)$u['trip']];
    foreach (trade_cargo($userid) as $good => $c) {
        $me['crates'] += $c['qty'];
        if ((MCC_TRADE_GOODS[$good][4] ?? '') === 'hot') {
            $me['hot'] += $c['qty'];
            $me['hot_paid'] += $c['paid'];
        }
    }
    return $me;
}

/** The way a traveller goes if they do not say: their own vehicle when it gets there, else the public one. */
function travel_usual(array $me, int $miles, bool $isle, int $dest = 0): string
{
    return $me['vehicle'] !== null && travel_quote($me, 'own', $miles, $isle, $dest)['why'] === null ? 'own' : ($isle ? 'boat' : 'rail');
}

/**
 * What one way costs this traveller: ['way' => what is stored, 'name', 'seconds', 'cost', 'hold', 'room' => crates it
 * takes in all, 'flies', 'why' => null or what stops it]. $isle is true when either end is their island. The weather is
 * asked about where they stand, and at $dest if it is a city: a storm at either end keeps planes down, and a bad road is slow.
 */
function travel_quote(array $me, string $way, int $miles, bool $isle = false, int $dest = 0): array
{
    $own = $way === 'own' ? $me['vehicle'] : null;
    $w = $own !== null ? MCC_VEHICLES[$own] : (MCC_TRAVEL_WAYS[$way] ?? null);
    if ($w === null) {
        return ['way' => '', 'name' => 'Your own', 'seconds' => 0, 'cost' => 0, 'hold' => 0, 'room' => $me['by_hand'], 'flies' => false, 'why' => $way === 'own' ? 'You have no vehicle.' : 'Nothing goes that way.'];
    }
    $flies = isset($w['pace']) && $w['pace'] > 0;
    $q = ['way' => $own ?? $way, 'name' => $w['name'], 'seconds' => (int)round($w['seconds'] + ($w['pace'] ?? 0) * $miles / 100), 'hold' => $w['hold'], 'flies' => $flies, 'why' => null];
    $from = ($me['there'] ?? false) ? 0 : (int)($me['location'] ?? 0);
    if ($own !== null && !$flies && $from > 0) {
        $q['seconds'] = (int)round($q['seconds'] * (100 + weather_at($from)['roads']) / 100);
    }
    if ($flies && $way !== 'seat' && ($me['isle']['pilot'] ?? false)) {
        $q['seconds'] = (int)ceil($q['seconds'] * (100 - MCC_ISLAND_PILOT) / 100);
    }
    $jetty = $me['isle']['jetty'] ?? 0;
    if ($way === 'boat') {
        [$q['seconds'], $q['cost'], $q['hold']] = MCC_ISLAND_LAUNCH[$jetty];
        $q['seconds'] = MCC_ISLAND_YACHT[$me['isle']['yacht'] ?? 0] ?: $q['seconds'];
    } elseif ($own !== null) {
        $light = $own === 'jet' && $me['crates'] <= $me['by_hand'];
        $q['cost'] = $light ? 0 : (int)round(($w['fuel'] ?? 0) * $miles);
    } else {
        $q['cost'] = (int)round($w['fare'] + $w['mile'] * $miles);
    }
    $q['room'] = $me['by_hand'] + $q['hold'];
    $strip = $me['isle']['airstrip'] ?? 0;
    $q['why'] = match (true) {
        $isle !== ($way === 'boat') && !$flies => $isle ? 'It cannot cross water.' : 'The launch only goes to the island.',
        $isle && $flies && $way === 'seat' => 'No airline flies there.',
        $isle && $flies && $strip < ($w['strip'] ?? 1) => $strip === 0 ? 'The island has no airstrip.' : 'The strip is too short for it.',
        $flies && $from + $dest > 0 && ($down = weather_grounds($from, $dest)) !== null => $down,
        ($w['range'] ?? 0) > 0 && $miles > $w['range'] => 'Too far for it: ' . number_format($w['range']) . ' miles at most.',
        $me['crates'] > $q['room'] => "You have {$me['crates']} crates and it takes {$q['room']}.",
        $me['money'] < $q['cost'] => 'You are ' . money_formatter($q['cost'] - $me['money']) . ' short.',
        default => null,
    };
    return $q;
}

/** The chance of a search on landing, in percent, with this many crates of contraband. */
function customs_chance(int $crates, string $way, bool $fitted, int $guards = 0): int
{
    if ($crates < 1) {
        return 0;
    }
    $p = MCC_CUSTOMS_BASE + MCC_CUSTOMS_PER_CRATE * $crates;
    $p = $p * ($way === 'seat' ? MCC_CUSTOMS_SEAT : 100) / 100 * ($fitted && isset(MCC_VEHICLES[$way]) ? MCC_CUSTOMS_FITTED : 100) / 100;
    return (int)max(2, min(MCC_CUSTOMS_MAX, round($p) - $guards));
}

/** What it costs to have customs look the other way. */
function customs_bribe(int $hot_paid): int
{
    return max(200, intdiv($hot_paid * MCC_CUSTOMS_BRIBE, 100));
}

// ---- the journey ---------------------------------------------------------------------------------------------------

/** What to call a place on a journey: a city, or the traveller's island. */
function travel_name(int $dest, ?array $isle): string
{
    return $dest === MCC_TRAVEL_ISLAND ? ($isle['name'] ?? 'your island') : city_name($dest);
}

/** The journey a player is on, or null: ['dest', 'cityname', 'arrives', 'left' => seconds to go, 'left_at', 'way', 'origin', 'event', ...]. */
function travel_of(int $userid, ?int $now = null): ?array
{
    global $db;
    $now ??= time();
    $t = $db->row('SELECT `t`.*, `c`.`cityname`, `i`.`name` AS `isle` FROM `v3_travel` AS `t` LEFT JOIN `cities` AS `c` ON `c`.`cityid` = `t`.`dest` LEFT JOIN `v4_islands` AS `i` ON `i`.`userid` = `t`.`userid` WHERE `t`.`userid` = ? AND `t`.`arrives` > ?', [$userid, $now]);
    return $t === null ? null : travel_row($t, $now);
}

function travel_row(array $t, int $now): array
{
    return ['dest' => (int)$t['dest'], 'cityname' => (string)((int)$t['dest'] === MCC_TRAVEL_ISLAND ? $t['isle'] : $t['cityname']), 'arrives' => (int)$t['arrives'], 'left' => (int)$t['arrives'] - $now, 'left_at' => (int)$t['left_at'],
        'way' => (string)$t['way'], 'origin' => (int)$t['origin'], 'fare' => (int)$t['fare'], 'miles' => (int)$t['miles'], 'event' => (string)$t['event'], 'choice' => (string)$t['choice'], 'chance' => (int)$t['chance'], 'note' => (string)$t['note']];
}

/** Where the player is, for the start of every page: [the journey, finished or not, or null; their island if they are on it, or null]. One query. */
function travel_state(int $userid): array
{
    global $db;
    $now = time();
    $t = $db->row('SELECT `t`.*, `c`.`cityname`, `i`.`name` AS `isle`, `i`.`there`, `i`.`seed` FROM (SELECT ? AS `who`) AS `w` LEFT JOIN `v3_travel` AS `t` ON `t`.`userid` = `w`.`who`
                   LEFT JOIN `cities` AS `c` ON `c`.`cityid` = `t`.`dest` LEFT JOIN `v4_islands` AS `i` ON `i`.`userid` = `w`.`who`', [$userid]);
    return [$t['dest'] === null ? null : travel_row($t, $now),
        $t['seed'] !== null && island_is_there((int)$t['there'], $now) ? ['name' => (string)$t['isle'], 'seed' => (int)$t['seed'], 'left' => (int)$t['there'] + MCC_ISLAND_STAY - $now] : null];
}

/**
 * Set off for a city, or for the player's island (MCC_TRAVEL_ISLAND). Null when under way, or a string saying why not.
 * The fare (when there is one) and the journey are one piece of work, and a player can only be on one journey.
 * $way is 'own', a key of MCC_TRAVEL_WAYS, or '' for the usual one.
 */
function travel_start(int $userid, int $dest, ?int $now = null, string $way = ''): ?string
{
    global $db;
    $now ??= time();
    $why = null;
    $db->attempt(function () use ($db, $userid, $dest, $now, $way, &$why) {
        $u = $db->row('SELECT `jail`, `hospital` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        travel_arrive($userid, $now);
        $me = travel_me($userid, $now);
        $to_isle = $dest === MCC_TRAVEL_ISLAND;
        if ((int)$u['jail'] > 0 || (int)$u['hospital'] > 0) {
            $why = 'You cannot travel from ' . ((int)$u['jail'] > 0 ? 'jail' : 'hospital') . '.';
        } elseif ($me['trip']) {
            $why = 'You are already on your way somewhere.';
        } elseif ($to_isle ? $me['there'] : (!$me['there'] && $me['location'] === $dest)) {
            $why = 'You are already here.';
        } elseif ($to_isle ? $me['isle'] === null : $db->value('SELECT 1 FROM `cities` WHERE `cityid` = ? AND `cityminlevel` <= ?', [$dest, $me['level']]) === null) {
            $why = $to_isle ? 'You have no island to go to.' : 'This city either does not exist or you cannot go there.';
        }
        if ($why !== null) {
            return false;
        }
        $isle = $to_isle || $me['there'];
        $miles = travel_miles($me['place'], $to_isle ? $me['isle']['place'] : travel_place($dest));
        $q = travel_quote($me, $way === '' ? travel_usual($me, $miles, $isle, $dest) : $way, $miles, $isle, $dest);
        if ($q['why'] !== null || !trade_money($userid, -$q['cost'], $q['name'] . ' to ' . travel_name($dest, $me['isle']))) {
            $why = $q['why'] ?? 'You cannot pay for it.';
            return false;
        }
        $hot = !$to_isle && $me['hot'] > 0;
        $event = $hot ? 'customs' : (($q['flies'] || $q['way'] === 'boat') && $q['seconds'] >= 50 && random_int(1, 100) <= weather_rough($me['there'] ? 0 : $me['location'], $dest) ? 'storm' : '');
        $db->insert('v3_travel', ['userid' => $userid, 'dest' => $dest, 'left_at' => $now, 'arrives' => $now + $q['seconds'], 'way' => $q['way'], 'origin' => $me['there'] ? MCC_TRAVEL_ISLAND : $me['location'], 'fare' => $q['cost'],
            'miles' => $miles, 'event' => $event, 'chance' => $hot ? customs_chance($me['hot'], $q['way'], $me['fitted'], $me['there'] ? MCC_ISLAND_GUARDS[$me['isle']['guards']] : 0) : 0]);
        if ($me['there']) {
            $db->exec('UPDATE `v4_islands` SET `there` = 0 WHERE `userid` = ?', [$userid]);
        }
        return true;
    });
    return $why;
}

/**
 * Answer what came up on the way. Null when it is settled (what happened is in the journey's note), or why not. The
 * journey's row is held and the answer is written with the roll, so it is given once however often it is sent.
 *   customs: 'talk' (take the chance as it stands), 'bribe' (pay, and it falls to a third), 'dump' (over the side)
 *   storm:   'hold' (sit it out), 'climb' (pay, and gain a fifth of what is left), 'through' (gain or lose two fifths)
 */
function travel_decide(int $userid, string $choice, ?int $now = null): ?string
{
    global $db;
    $now ??= time();
    $why = 'Too late. It has been settled.';
    $db->attempt(function () use ($db, $userid, $choice, $now, &$why) {
        $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $t = travel_of($userid, $now);
        if ($t === null || $t['event'] === '' || $t['choice'] !== '') {
            return false;
        }
        if (!in_array($choice, $t['event'] === 'customs' ? ['talk', 'bribe', 'dump'] : ['hold', 'climb', 'through'], true)) {
            $why = 'That is not one of the choices.';
            return false;
        }
        $set = ['choice' => $choice, 'chance' => $t['chance'], 'arrives' => $t['arrives']];
        if ($choice === 'talk') {
            $set['note'] = 'You gave them a flight number and a pleasant voice. They may still look.';
        } elseif ($choice === 'bribe') {
            $price = customs_bribe(travel_me($userid, $now)['hot_paid']);
            if (!trade_money($userid, -$price, 'a word with customs')) {
                $why = 'They want ' . money_formatter($price) . ', and you do not have it on you.';
                return false;
            }
            $set['chance'] = max(1, intdiv($t['chance'], 3));
            $set['note'] = 'An envelope will be waiting for the right man. The chance of a search is down to ' . $set['chance'] . '%.';
        } elseif ($choice === 'dump') {
            $n = trade_drop_hot($userid);
            $set['chance'] = 0;
            $set['note'] = $n . ($n === 1 ? ' crate went' : ' crates went') . ' over the side. There is nothing left to find.';
        } elseif ($choice === 'hold') {
            $set['note'] = 'You sat it out. Nothing gained, nothing lost.';
        } elseif ($choice === 'climb') {
            if (!trade_money($userid, -travel_climb_price($t), 'climbing over weather')) {
                $why = 'That much fuel costs ' . money_formatter(travel_climb_price($t)) . ', and you do not have it.';
                return false;
            }
            $set['arrives'] = $now + max(1, (int)round($t['left'] * 0.8));
            $set['note'] = 'Above it there were stars. You will be there sooner.';
        } elseif (random_int(1, 100) <= 60) {
            $set['arrives'] = $now + max(1, (int)round($t['left'] * 0.6));
            $set['note'] = 'You came out of the other side with a wind behind you.';
        } else {
            $set['arrives'] = $now + (int)round($t['left'] * 1.4);
            $set['note'] = 'It threw you about and pushed you off course. You are late, and bruised.';
            $db->exec('UPDATE `users` SET `hp` = GREATEST(1, `hp` - CEIL(`maxhp` / 10)) WHERE `userid` = ?', [$userid]);
        }
        $db->exec('UPDATE `v3_travel` SET `choice` = ?, `chance` = ?, `arrives` = ?, `note` = ? WHERE `userid` = ?', [...array_values($set), $userid]);
        $why = null;
        return true;
    });
    return $why;
}

function travel_climb_price(array $trip): int
{
    return 200 + (int)round($trip['miles'] * 0.8);
}

/**
 * If the player's journey is over, put them where they were going. Returns the city they arrived in (0 for their
 * island), or null. Customs meet them here: the landing and the search are one piece of work, done once.
 */
function travel_arrive(int $userid, ?int $now = null): ?int
{
    global $db;
    $now ??= time();
    if ($db->value('SELECT 1 FROM `v3_travel` WHERE `userid` = ? AND `arrives` <= ?', [$userid, $now]) === null) {
        return null;                        // nearly every page load ends here
    }
    $arrived = null;
    $db->attempt(function () use ($db, $userid, $now, &$arrived) {
        $me = $db->row('SELECT `location`, `money` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $t = $db->row('SELECT * FROM `v3_travel` WHERE `userid` = ? AND `arrives` <= ?', [$userid, $now]);
        if ($t === null || $db->exec('DELETE FROM `v3_travel` WHERE `userid` = ? AND `arrives` <= ?', [$userid, $now]) !== 1) {
            return false;                   // another request got them off the train
        }
        $dest = (int)$t['dest'];
        $news = '';
        $bad = 0;
        if ($dest === MCC_TRAVEL_ISLAND) {
            $db->exec('UPDATE `v4_islands` SET `there` = ? WHERE `userid` = ?', [$now, $userid]);
        } else {
            $db->exec('UPDATE `users` SET `location` = ? WHERE `userid` = ?', [$dest, $userid]);
            if ($t['event'] === 'customs' && $t['choice'] !== 'dump') {
                [$news, $bad] = customs_meet($userid, (int)$t['chance'], (int)$me['money'], city_name($dest));
            }
        }
        $db->run('INSERT INTO `v4_travellers` (`userid`, `trips`, `origin`, `city`, `way`, `fare`, `miles`, `landed`, `news`, `bad`) VALUES (?, 1, ?, ?, ?, ?, ?, ?, ?, ?)
                  ON DUPLICATE KEY UPDATE `trips` = `trips` + 1, `origin` = VALUES(`origin`), `city` = VALUES(`city`), `way` = VALUES(`way`), `fare` = VALUES(`fare`), `miles` = VALUES(`miles`), `landed` = VALUES(`landed`), `news` = VALUES(`news`), `bad` = VALUES(`bad`)',
            [$userid, (int)$t['origin'] >= 0 ? (int)$t['origin'] : (int)$me['location'], $dest, (string)$t['way'], (int)$t['fare'], (int)$t['miles'], $now, $news, $bad]);
        $arrived = $dest;
        return true;
    });
    if ($arrived !== null) {
        progress_add($userid, 'travel');
    }
    return $arrived;
}

/** Customs, on the ground. Returns [what happened, 1 if they found it]. The caller holds the player's row. */
function customs_meet(int $userid, int $chance, int $money, string $city): array
{
    $hot = array_filter(trade_cargo($userid), fn ($g) => (MCC_TRADE_GOODS[$g][4] ?? '') === 'hot', ARRAY_FILTER_USE_KEY);
    if (!$hot) {
        return ['', 0];
    }
    if (random_int(1, 100) > $chance) {
        return ["Customs at {$city} looked at your papers, not in your crates.", 0];
    }
    $fine = min($money, intdiv(array_sum(array_column($hot, 'paid')) * MCC_CUSTOMS_FINE, 100));
    $n = trade_drop_hot($userid);
    trade_money($userid, -$fine, "customs fine, {$city}");
    $said = "Customs at {$city} opened everything. They kept {$n} " . ($n === 1 ? 'crate' : 'crates') . ' of contraband' . ($fine > 0 ? ' and fined you ' . money_formatter($fine) : '') . '.';
    event_add($userid, e($said));
    return [$said, 1];
}

/** A player's last landing, or null: ['trips', 'origin', 'city', 'landed', 'news', 'bad', ...]. */
function travel_landed(int $userid): ?array
{
    global $db;
    return $db->row('SELECT * FROM `v4_travellers` WHERE `userid` = ?', [$userid]);
}

function travel_clock(int $seconds): string
{
    return intdiv($seconds, 60) . 'm ' . str_pad((string)($seconds % 60), 2, '0', STR_PAD_LEFT) . 's';
}
