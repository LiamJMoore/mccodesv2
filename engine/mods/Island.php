<?php
declare(strict_types=1);

/**
 * Private islands. A player buys the deed to one, off the edge of the chart, and builds it up.
 *
 * It is a place, not a city: users.location never changes. The player flies or sails there (engine/mods/Travel.php,
 * destination MCC_TRAVEL_ISLAND), v4_islands.there says when they landed, and for an hour after that they are on it.
 * While they are, nobody can reach them, and only the island, the gym and what can be done from a seat are open
 * (MCC_ISLAND_PAGES). Then the launch runs back and they are in the city they came from: nothing has to be written.
 *
 * What it gives:
 *   - better gym gains, everywhere, and better still while on the island
 *   - a vault. Money goes in and out only by the owner's own hand, on the island. It earns nothing
 *   - a warehouse, to hold goods until the price is right
 *   - one rest a day, in the garden or the beach house; and friends can be asked over for a swim
 * Upkeep is taken once a week from the vault, or from the pocket if the vault is short, the first time the island is
 * looked at after it falls due. Weeks away are not added up. Unpaid, everything above but the vault and the warehouse
 * doors stops until it is paid; nothing is ever lost.
 *
 * What it costs: $350,000 for the deed and about $30 million to finish, none of which comes back. A player of level 15
 * has crimes, missions and a heist worth roughly $80,000 a day; at 50, $350,000; at 100, a million. So a deed is most
 * of a week's saving, each stage is days, and the last ones are for people who have run out of other things to want.
 */
const MCC_ISLAND_PRICE = 350000;
const MCC_ISLAND_LEVEL = 15;
const MCC_ISLAND_STAY = 3600;              // seconds a visit lasts
const MCC_ISLAND_UPKEEP = 5000;            // a week, for the deed...
const MCC_ISLAND_UPKEEP_PERMILLE = 5;      // ...and this part of everything spent on it since
/** What can stand on it. For each level: [price, the owner's level it needs, what it does]. */
const MCC_ISLAND_PARTS = [
    'jetty' => ['Jetty', 'anchor', [
        [60000, 15, 'The launch takes 5 minutes, not 8, for $500. Nothing else can be landed without it.'],
        [400000, 30, 'A boathouse: your own launch, 3 minutes, no fare, and room for 15 crates more.']]],
    'ground' => ['Training ground', 'dumbbell', [
        [120000, 15, 'A yard, a bar and a bag.'],
        [500000, 25, 'A ring under canvas.'],
        [1500000, 40, 'A track, cut into the hill.'],
        [4000000, 55, 'A trainer who has seen worse than you.']]],
    'house' => ['Beach house', 'home', [
        [150000, 15, 'A roof and a hammock.'],
        [600000, 30, 'A veranda. Nobody can see you on it.'],
        [2000000, 50, 'Glass on the sea side, and a bed worth the trip.']]],
    'safe' => ['Vault', 'vault', [
        [80000, 15, 'Holds $1,000,000.'],
        [300000, 25, 'Holds $4,000,000.'],
        [1000000, 35, 'Holds $15,000,000.'],
        [3000000, 50, 'Holds $60,000,000.'],
        [8000000, 70, 'Holds $250,000,000.']]],
    'airstrip' => ['Airstrip', 'plane', [
        [500000, 20, 'Grass. A charter or a Kestrel can land on it.'],
        [2000000, 35, 'Paved, with lights. Anything can land on it.']]],
    'store' => ['Warehouse', 'crate', [
        [100000, 18, 'Holds 60 crates.'],
        [500000, 30, 'Holds 150 crates.'],
        [1500000, 45, 'Holds 300 crates.']]],
    'guards' => ['Guards', 'shield', [
        [200000, 25, 'Two men and a dog. Contraband can go in the warehouse.'],
        [700000, 40, 'A boat goes ahead of you: landing from the island, the chance of a search is 4 points lower.'],
        [2000000, 55, 'They know the harbour masters by name: 8 points lower.']]],
    'garden' => ['Garden', 'leaf', [
        [50000, 15, 'Lemons, and something to do with your hands.'],
        [200000, 25, 'Beehives and a wall against the wind.'],
        [600000, 40, 'An orchard.']]],
];
const MCC_ISLAND_LAUNCH = [[480, 2000, 0], [300, 500, 0], [180, 0, 15]];                 // by jetty: seconds, fare, hold
const MCC_ISLAND_VAULT = [0, 1000000, 4000000, 15000000, 60000000, 250000000];           // by vault
const MCC_ISLAND_STORE = [0, 60, 150, 300];                                              // by warehouse
const MCC_ISLAND_GUARDS = [0, 0, 4, 8];                                                  // by guards: points off a search
const MCC_ISLAND_GYM = [3, 6, 9, 12, 15];                                                // by training ground: percent, wherever the owner trains...
const MCC_ISLAND_GYM_THERE = [2, 4, 6, 8, 10];                                           // ...and this much more on the island. 25 at most
const MCC_ISLAND_REST = 10;                // the daily rest: percent of the bar for each level of the garden or the house
const MCC_ISLAND_SWIM = 5;                 // a swim, for the owner of an empty island: percent of will
const MCC_ISLAND_GUEST_SWIM = 10;          // and for a guest, once a day, whoever's island it is
const MCC_ISLAND_GUESTS = 20;              // friends an owner can have on the list
const MCC_ISLAND_PAGES = ['gym.php'];      // open on the island, besides MCC_TRAVEL_PAGES

function island_is_there(int $landed, ?int $now = null): bool
{
    return $landed > 0 && $landed + MCC_ISLAND_STAY > ($now ?? time());
}

/** Is this player on their island? */
function island_there(int $userid): bool
{
    global $db;
    return island_is_there((int)$db->value('SELECT `there` FROM `v4_islands` WHERE `userid` = ?', [$userid], 0));
}

/**
 * A player's island, or null. Upkeep that has fallen due is taken on the way. Everything is a whole number but 'name';
 * besides the columns: 'on' (they are there), 'left' (seconds before the launch goes back), 'paid' (upkeep), 'upkeep'.
 */
function island_of(int $userid, ?int $now = null): ?array
{
    global $db;
    $now ??= time();
    $i = $db->row('SELECT * FROM `v4_islands` WHERE `userid` = ?', [$userid]);
    if ($i === null) {
        return null;
    }
    if ((int)$i['paid_until'] <= $now && island_settle($userid, $now)) {
        $i = $db->row('SELECT * FROM `v4_islands` WHERE `userid` = ?', [$userid]);
    }
    $out = ['name' => (string)$i['name'], 'rested' => (string)$i['rested']];
    foreach ($i as $k => $v) {
        $out[$k] ??= (int)$v;
    }
    $out['on'] = island_is_there($out['there'], $now);
    $out['left'] = $out['on'] ? $out['there'] + MCC_ISLAND_STAY - $now : 0;
    $out['paid'] = $out['paid_until'] > $now;
    $out['upkeep'] = island_upkeep($out['spent']);
    return $out;
}

/** A week's upkeep for an island that much has been spent on. */
function island_upkeep(int $spent): int
{
    return MCC_ISLAND_UPKEEP + intdiv($spent * MCC_ISLAND_UPKEEP_PERMILLE, 1000);
}

/** Take a week's upkeep if it is due: from the vault, else from the pocket. True if it was paid now. The date moves in the same step, so it is paid once. */
function island_settle(int $userid, ?int $now = null): bool
{
    global $db;
    $now ??= time();
    return $db->attempt(function () use ($db, $userid, $now) {
        $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $i = $db->row('SELECT `name`, `spent`, `vault`, `paid_until` FROM `v4_islands` WHERE `userid` = ? FOR UPDATE', [$userid]);
        if ($i === null || (int)$i['paid_until'] > $now) {
            return false;
        }
        $due = island_upkeep((int)$i['spent']);
        $vault = (int)$i['vault'] >= $due;
        if (!$vault && !trade_money($userid, -$due, 'a week of upkeep')) {
            return false;
        }
        if ($vault) {
            ledger_add($userid, 'vault', -$due, 'a week of upkeep');
        }
        $db->exec('UPDATE `v4_islands` SET `paid_until` = ?, `vault` = `vault` - ? WHERE `userid` = ?', [$now + 7 * 86400, $vault ? $due : 0, $userid]);
        event_add($userid, 'A week of upkeep on ' . e($i['name']) . ' came to ' . money_formatter($due) . ', out of ' . ($vault ? 'the vault' : 'your pocket') . '.');
        return true;
    });
}

/** What the island adds to its owner's gym gains, in percent. */
function island_gym(array $isle, ?bool $on = null): int
{
    return $isle['paid'] ? MCC_ISLAND_GYM[$isle['ground']] + ($on ?? $isle['on'] ? MCC_ISLAND_GYM_THERE[$isle['ground']] : 0) : 0;
}

bonus_provide(function (int $userid, string $kind): int {
    if ($kind !== 'gym_gain') {
        return 0;
    }
    $isle = island_of($userid);
    return $isle === null ? 0 : island_gym($isle);
}, 'The gym on your island', 'island.php');

/** A name for an island: letters, digits, spaces and a little punctuation, or '' if nothing is left. */
function island_name(string $name): string
{
    $name = trim((string)preg_replace('/\s+/', ' ', (string)preg_replace("/[^A-Za-z0-9 '&.\x2d]/", '', $name)));
    return strlen($name) >= 2 ? substr($name, 0, 24) : '';
}

/** Buy the deed. Null when it is theirs, or why not. */
function island_buy(int $userid, string $name, ?int $now = null): ?string
{
    global $db;
    $now ??= time();
    $name = island_name($name);
    if ($name === '') {
        return 'Give it a name of two to 24 letters.';
    }
    $why = 'The deed is ' . money_formatter(MCC_ISLAND_PRICE) . ', and you do not have it on you.';
    $ok = $db->attempt(function () use ($db, $userid, $name, $now, &$why) {
        $level = (int)$db->value('SELECT `level` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        if ($level < MCC_ISLAND_LEVEL) {
            $why = 'Nobody will sell you one before level ' . MCC_ISLAND_LEVEL . '.';
            return false;
        }
        if ($db->value('SELECT 1 FROM `v4_islands` WHERE `userid` = ?', [$userid]) !== null) {
            $why = 'You have one already.';
            return false;
        }
        if (!trade_money($userid, -MCC_ISLAND_PRICE, 'the deed to an island')) {
            return false;
        }
        $db->insert('v4_islands', ['userid' => $userid, 'seed' => $userid, 'name' => $name, 'bought' => $now, 'paid_until' => $now + 7 * 86400]);
        return true;
    });
    if ($ok) {
        wire_post('money', $userid, "bought an island and called it {$name}");
    }
    return $ok ? null : $why;
}

function island_rename(int $userid, string $name): ?string
{
    global $db;
    $name = island_name($name);
    if ($name === '') {
        return 'Give it a name of two to 24 letters.';
    }
    $db->exec('UPDATE `v4_islands` SET `name` = ? WHERE `userid` = ?', [$name, $userid]);
    return null;
}

/** Everything is built. */
function island_done(array $isle): bool
{
    foreach (MCC_ISLAND_PARTS as $key => $p) {
        if ($isle[$key] < count($p[2])) {
            return false;
        }
    }
    return true;
}

/** Why the next level of a part cannot be built yet, or null. Money is left out: the page says that by itself. */
function island_blocked(array $isle, string $part, int $level): ?string
{
    $next = MCC_ISLAND_PARTS[$part][2][$isle[$part]] ?? null;
    return match (true) {
        $next === null => 'There is nothing left to add.',
        $level < $next[1] => "Opens at level {$next[1]}.",
        $part !== 'jetty' && $isle['jetty'] === 0 => 'Needs a jetty to land the timber.',
        default => null,
    };
}

/**
 * Build the next level of a part. $from is the level the player was looking at: if it has changed since, nothing
 * happens, so an order is filled once however often it is sent. Null when it is built, or why not.
 */
function island_build(int $userid, string $part, int $from, ?int $now = null): ?string
{
    global $db;
    if (!isset(MCC_ISLAND_PARTS[$part])) {
        return 'Nobody builds that.';
    }
    $now ??= time();
    $why = 'That has been built already.';
    $done = false;
    $ok = $db->attempt(function () use ($db, $userid, $part, $from, $now, &$why, &$done) {
        $level = (int)$db->value('SELECT `level` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $isle = island_of($userid, $now);
        if ($isle === null || $isle[$part] !== $from) {
            $why = $isle === null ? 'You have no island to build on.' : $why;
            return false;
        }
        $why = island_blocked($isle, $part, $level);
        if ($why !== null) {
            return false;
        }
        [$price] = MCC_ISLAND_PARTS[$part][2][$from];
        if (!trade_money($userid, -$price, MCC_ISLAND_PARTS[$part][0] . ', ' . $isle['name'])) {
            $why = 'The builders want ' . money_formatter($price) . ' up front, and you do not have it on you.';
            return false;
        }
        $db->exec("UPDATE `v4_islands` SET `{$part}` = `{$part}` + 1, `spent` = `spent` + ? WHERE `userid` = ? AND `{$part}` = ?", [$price, $userid, $from]);
        $isle[$part]++;
        $done = island_done($isle) && $db->exec('UPDATE `v4_islands` SET `finished` = ? WHERE `userid` = ? AND `finished` = 0', [$now, $userid]) === 1;
        return true;
    });
    if ($done) {
        wire_post('money', $userid, 'finished ' . $db->value('SELECT `name` FROM `v4_islands` WHERE `userid` = ?', [$userid]) . '. There is nothing left to build on it');
    }
    return $ok ? null : $why;
}

/** Do $work with the owner's rows held, if they are on their island. $work gets the island and returns why not, or null. */
function island_ashore(int $userid, callable $work, ?int $now = null): ?string
{
    global $db;
    $why = 'You have no island.';
    $db->attempt(function () use ($db, $userid, $work, $now, &$why) {
        $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $isle = island_of($userid, $now);
        $why = $isle === null ? $why : (!$isle['on'] ? 'You have to be on the island for that.' : $work($isle));
        return $why === null;
    });
    return $why;
}

/**
 * Money into the vault (a positive amount) or out of it. Only on the island, only by its owner, and there is no other
 * way to it: nothing else in the game reads or writes this balance but the weekly upkeep.
 */
function island_money(int $userid, int $amount, ?int $now = null): ?string
{
    return island_ashore($userid, function (array $isle) use ($userid, $amount) {
        global $db;
        $holds = MCC_ISLAND_VAULT[$isle['safe']];
        if ($amount === 0) {
            return 'Say how much.';
        }
        if ($amount > 0 && $isle['vault'] + $amount > $holds) {
            return $holds === 0 ? 'There is no vault yet.' : 'It holds ' . money_formatter($holds) . '. There is room for ' . money_formatter(max(0, $holds - $isle['vault'])) . '.';
        }
        if ($amount < 0 && $isle['vault'] < -$amount) {
            return 'There is ' . money_formatter($isle['vault']) . ' in it.';
        }
        if (!trade_money($userid, -$amount, $amount > 0 ? 'into the vault' : 'out of the vault')) {
            return 'You do not have that much on you.';
        }
        ledger_add($userid, 'vault', $amount);
        return $db->exec('UPDATE `v4_islands` SET `vault` = `vault` + ? WHERE `userid` = ? AND `vault` + ? >= 0', [$amount, $userid, $amount]) === 1 ? null : 'That could not be done.';
    }, $now);
}

/** What is in the warehouse: [good => ['qty', 'paid']]. */
function island_goods(int $userid): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT `good`, `qty`, `paid` FROM `v4_island_store` WHERE `userid` = ? AND `qty` > 0 ORDER BY `good`', [$userid]) as $r) {
        if (isset(MCC_TRADE_GOODS[$r['good']])) {
            $out[$r['good']] = ['qty' => (int)$r['qty'], 'paid' => (int)$r['paid']];
        }
    }
    return $out;
}

/** Crates into the warehouse (a positive number) or out to be carried. What was paid for them goes with them. */
function island_move(int $userid, string $good, int $qty, ?int $now = null): ?string
{
    return island_ashore($userid, function (array $isle) use ($userid, $good, $qty) {
        global $db;
        $in = $qty > 0;
        $n = abs($qty);
        if ($n === 0 || !isset(MCC_TRADE_GOODS[$good])) {
            return 'Say what, and how many.';
        }
        [$from, $to] = $in ? ['v3_trade_cargo', 'v4_island_store'] : ['v4_island_store', 'v3_trade_cargo'];
        $row = $db->row("SELECT `qty`, `paid` FROM `{$from}` WHERE `userid` = ? AND `good` = ? FOR UPDATE", [$userid, $good]);
        if ($row === null || (int)$row['qty'] < $n) {
            return $in ? 'You are not carrying that many.' : 'There are not that many in there.';
        }
        if ($in) {
            $holds = MCC_ISLAND_STORE[$isle['store']];
            $free = $holds - array_sum(array_column(island_goods($userid), 'qty'));
            if ($n > $free) {
                return $holds === 0 ? 'There is no warehouse yet.' : "It holds {$holds} crates. There is room for " . max(0, $free) . '.';
            }
            if (MCC_TRADE_GOODS[$good][4] === 'hot' && $isle['guards'] === 0) {
                return 'Nobody is there to watch it. Contraband needs guards.';
            }
        } else {
            $me = travel_me($userid);
            $room = $me['by_hand'] + max($me['vehicle'] !== null && $isle['airstrip'] >= (MCC_VEHICLES[$me['vehicle']]['strip'] ?? 9) ? MCC_VEHICLES[$me['vehicle']]['hold'] : 0,
                $isle['airstrip'] > 0 ? MCC_TRAVEL_WAYS['charter']['hold'] : 0, MCC_ISLAND_LAUNCH[$isle['jetty']][2]);
            if ($me['crates'] + $n > $room) {
                return "Nothing that leaves from here takes more than {$room} crates, and you have {$me['crates']}.";
            }
        }
        $part = intdiv((int)$row['paid'] * $n, (int)$row['qty']);
        $db->exec("UPDATE `{$from}` SET `qty` = `qty` - ?, `paid` = `paid` - ? WHERE `userid` = ? AND `good` = ?", [$n, $part, $userid, $good]);
        $db->run("INSERT INTO `{$to}` (`userid`, `good`, `qty`, `paid`) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE `qty` = `qty` + VALUES(`qty`), `paid` = `paid` + VALUES(`paid`)", [$userid, $good, $n, $part]);
        return null;
    }, $now);
}

/** The rests on offer: [key => ['name', 'bar', 'percent', 'line']]. */
function island_rests(array $isle): array
{
    $out = [];
    if ($isle['house'] > 0) {
        $out['house'] = ['name' => 'Sleep in', 'bar' => 'will', 'percent' => $isle['house'] * MCC_ISLAND_REST, 'line' => 'The beach house, shutters closed.'];
    }
    if ($isle['garden'] > 0) {
        $out['garden'] = ['name' => 'Eat from the garden', 'bar' => 'energy', 'percent' => $isle['garden'] * MCC_ISLAND_REST, 'line' => 'Whatever is ripe, standing up.'];
    }
    return $out ?: ['swim' => ['name' => 'Swim', 'bar' => 'will', 'percent' => MCC_ISLAND_SWIM, 'line' => 'It is only sand and water so far, but it is yours.']];
}

/** Put part of a bar back, never past its end. Returns how much was added. */
function island_fill(int $userid, string $bar, int $percent): int
{
    global $db;
    if (!in_array($bar, ['will', 'energy'], true)) {
        throw new InvalidArgumentException('Not a bar a rest fills.');
    }
    $u = $db->row("SELECT `{$bar}` AS `has`, `max{$bar}` AS `most` FROM `users` WHERE `userid` = ? FOR UPDATE", [$userid]);
    $n = max(0, min((int)ceil((int)$u['most'] * $percent / 100), (int)$u['most'] - (int)$u['has']));
    $db->exec("UPDATE `users` SET `{$bar}` = `{$bar}` + ? WHERE `userid` = ?", [$n, $userid]);
    return $n;
}

/** The day's rest, one of them, once. Returns ['bar' => , 'n' => ] or why not. */
function island_rest(int $userid, string $which, ?int $now = null): array|string
{
    $got = null;
    $why = island_ashore($userid, function (array $isle) use ($userid, $which, $now, &$got) {
        global $db;
        $rest = island_rests($isle)[$which] ?? null;
        $day = date('Y-m-d', $now ?? time());
        if ($rest === null || !$isle['paid']) {
            return $rest === null ? 'There is nowhere to do that yet.' : 'Nobody has been paid, so nobody has made the bed.';
        }
        if ($db->exec('UPDATE `v4_islands` SET `rested` = ? WHERE `userid` = ? AND (`rested` IS NULL OR `rested` <> ?)', [$day, $userid, $day]) !== 1) {
            return 'You have had your rest today.';
        }
        $got = ['bar' => $rest['bar'], 'n' => island_fill($userid, $rest['bar'], $rest['percent'])];
        return null;
    }, $now);
    return $why ?? $got;
}

// ---- guests --------------------------------------------------------------------------------------------------------

/** Friends on an owner's list: [['userid', 'username'], ...]. */
function island_guests(int $owner): array
{
    global $db;
    return $db->all('SELECT `u`.`userid`, `u`.`username` FROM `v4_island_guests` AS `g` INNER JOIN `users` AS `u` ON `u`.`userid` = `g`.`guest` WHERE `g`.`owner` = ? ORDER BY `u`.`username`', [$owner]);
}

/** Islands a player has been asked to: [['userid', 'username', 'name'], ...]. */
function island_invites(int $guest): array
{
    global $db;
    return $db->all('SELECT `i`.`userid`, `u`.`username`, `i`.`name`, `i`.`seed` FROM `v4_island_guests` AS `g` INNER JOIN `v4_islands` AS `i` ON `i`.`userid` = `g`.`owner` INNER JOIN `users` AS `u` ON `u`.`userid` = `g`.`owner` WHERE `g`.`guest` = ? ORDER BY `g`.`at` DESC LIMIT 20', [$guest]);
}

/** Ask a friend over, by name or number. Null when they are on the list, or why not. */
function island_invite(int $owner, string $who): ?string
{
    global $db;
    $why = 'You have no island to ask them to.';
    $db->attempt(function () use ($db, $owner, $who, &$why) {
        $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$owner]);
        $isle = $db->row('SELECT `i`.`name`, `u`.`username` FROM `v4_islands` AS `i` INNER JOIN `users` AS `u` ON `u`.`userid` = `i`.`userid` WHERE `i`.`userid` = ?', [$owner]);
        if ($isle === null) {
            return false;
        }
        $them = (int)$db->value('SELECT `userid` FROM `users` WHERE ' . (ctype_digit($who) ? '`userid`' : '`username`') . ' = ? AND `user_level` <> 0 LIMIT 1', [$who], 0);
        if ($them === 0 || $them === $owner) {
            $why = $them === 0 ? 'Nobody goes by that name.' : 'You need no invitation.';
            return false;
        }
        if ((int)$db->value('SELECT COUNT(*) FROM `v4_island_guests` WHERE `owner` = ?', [$owner]) >= MCC_ISLAND_GUESTS) {
            $why = 'The list is full at ' . MCC_ISLAND_GUESTS . '. Take somebody off it first.';
            return false;
        }
        if ($db->exec('INSERT IGNORE INTO `v4_island_guests` (`owner`, `guest`, `at`) VALUES (?, ?, ?)', [$owner, $them, time()]) !== 1) {
            $why = 'They are on the list already.';
            return false;
        }
        event_add($them, "<a href='viewuser.php?u={$owner}'>" . e($isle['username']) . "</a> has asked you over to <a href='island.php?u={$owner}'>" . e($isle['name']) . '</a>, their island.');
        $why = null;
        return true;
    });
    return $why;
}

function island_uninvite(int $owner, int $guest): bool
{
    global $db;
    return $db->exec('DELETE FROM `v4_island_guests` WHERE `owner` = ? AND `guest` = ?', [$owner, $guest]) === 1;
}

function island_invited(int $owner, int $guest): bool
{
    global $db;
    return $db->value('SELECT 1 FROM `v4_island_guests` WHERE `owner` = ? AND `guest` = ?', [$owner, $guest]) !== null;
}

/** A guest's swim: once a day, whoever's island. Returns the will it gave back, or why not. */
function island_guest_swim(int $guest, int $owner): int|string
{
    global $db;
    $out = 'You are not on the list any more.';
    $db->attempt(function () use ($db, $guest, $owner, &$out) {
        $u = $db->row('SELECT `jail`, `hospital` FROM `users` WHERE `userid` = ? FOR UPDATE', [$guest]);
        if (!island_invited($owner, $guest)) {
            return false;
        }
        if ((int)$u['jail'] > 0 || (int)$u['hospital'] > 0 || $db->value('SELECT 1 FROM `v3_travel` WHERE `userid` = ?', [$guest]) !== null) {
            $out = 'You cannot get there from where you are.';
            return false;
        }
        if (!perk_use($guest, 'island_swim', 1)) {
            $out = 'You have had your swim today. The sea will be there tomorrow.';
            return false;
        }
        $out = island_fill($guest, 'will', MCC_ISLAND_GUEST_SWIM);
        return true;
    });
    return $out;
}
