<?php
declare(strict_types=1);

/**
 * Your Place. The house a player owns has rooms, and each room takes one fitting. A bigger house has more rooms and
 * takes better fittings, but never enough rooms for all ten, so what goes in is a choice.
 *
 * Two rooms share each floor, and the wall between them is thin. A quiet fitting next to a loud one works one level
 * lower, so where things go matters too. Moving things around inside the house is free.
 *
 * A fitting serves whoever lives in the house. A player living at their spouse's place (engine/mods/Marriage.php) gets
 * that house's fittings, and their own wait for them.
 *
 * Changing house. The house is the will bar, and it is sold on estate.php, which knows nothing about this. So the
 * house the fittings were put into is remembered here and compared. A bigger house: everything moves with you. A
 * smaller one: everything goes into storage, whole, and serves nobody until it is fitted again for 10% of its worth.
 *
 * Money. Fittings are the sink: $10,000 to $30,000 for a level 1, up to $1.1m for a level 5, half back on resale. The
 * garden is the only cash source: at the average price $1,500 a day for each level it has. The house caps the level,
 * so expect about $1,500 to $3,000 a day at level 5, $4,500 at level 20 and $7,500 at level 50 (a day of missions
 * there pays $16,500, $66,000 and $165,000). A garden takes 13 days to pay for level 1 and seven months for level 5.
 */
const MCC_HIDE_ROOMS = [0 => 2, 150 => 3, 250 => 4, 400 => 5, 650 => 6, 1000 => 7, 1600 => 8, 5400 => 9, 6600 => 10];     // will bar of the house => rooms
const MCC_HIDE_MAX_LEVEL = 5;              // and never above the number of rooms the house has
const MCC_HIDE_STEPS = [1 => 1, 2 => 3, 3 => 8, 4 => 20, 5 => 45];    // the price of each level, in times the base price
const MCC_HIDE_RESALE_PERCENT = 50;        // of everything paid for it
const MCC_HIDE_REFIT_PERCENT = 10;         // to bring a fitting back out of storage

/**
 * 'does' is bonus kind => percent for each level (engine/Bonus.php). The garden, the safe and the bar have none: what
 * they do is in the functions below. 'noise' is loud or quiet.
 */
const MCC_FITTINGS = [
    'gym' => ['name' => 'Gym corner', 'price' => 20000, 'noise' => 'loud', 'does' => ['gym_gain' => 2], 'line' => 'A bag, a bench, a mirror you avoid.'],
    'range' => ['name' => 'Shooting range', 'price' => 25000, 'noise' => 'loud', 'does' => ['fight_damage' => 2, 'jail_time' => -2], 'line' => 'You hit more. The neighbours write it all down.'],
    'bar' => ['name' => 'Home bar', 'price' => 15000, 'noise' => 'loud', 'does' => [], 'line' => 'One pour a day. It finds you some brave and takes some will.'],
    'radio' => ['name' => 'Police radio', 'price' => 15000, 'noise' => 'loud', 'does' => ['jail_time' => 4], 'line' => 'You hear them coming.'],
    'study' => ['name' => 'Study', 'price' => 30000, 'noise' => 'quiet', 'does' => ['exp_gain' => 1], 'line' => 'Maps, ledgers, other people\'s letters.'],
    'sickbed' => ['name' => 'Sick room', 'price' => 15000, 'noise' => 'quiet', 'does' => ['hospital_time' => 4], 'line' => 'Clean sheets and a doctor who takes cash.'],
    'darkroom' => ['name' => 'Darkroom', 'price' => 25000, 'noise' => 'quiet', 'does' => ['crime_pay' => 2, 'hospital_time' => -1], 'line' => 'Photographs make people generous. The fumes stay with you.'],
    'door' => ['name' => 'Steel door', 'price' => 20000, 'noise' => '', 'does' => ['fight_guard' => 2], 'line' => 'You sleep. It shows.'],
    'safe' => ['name' => 'Wall safe', 'price' => 10000, 'noise' => '', 'does' => [], 'line' => 'Cash in here cannot be mugged off you, and there is no bank fee.'],
    'garden' => ['name' => 'Terrace garden', 'price' => 20000, 'noise' => '', 'does' => [], 'line' => 'Plant, wait, pick. Prices change at midnight.'],
];
const MCC_HIDE_SAFE_HOLDS = [1 => 25000, 2 => 50000, 3 => 100000, 4 => 200000, 5 => 400000];
const MCC_HIDE_POUR_WAIT = 72000;          // 20 hours between drinks
const MCC_HIDE_POUR_BRAVE = 12;            // percent of the brave bar for each level
const MCC_HIDE_POUR_WILL = 20;             // percent of the will bar it costs
/** 'cash' is for each level of the garden, at a price of 100%; 'will' is percent of the bar for each level. */
const MCC_HIDE_CROPS = [
    'mint' => ['name' => 'Mint', 'hours' => 4, 'cash' => 250, 'will' => 0, 'line' => 'Quick and cheap.'],
    'tobacco' => ['name' => 'Tobacco', 'hours' => 20, 'cash' => 1250, 'will' => 0, 'line' => 'Slow, and worth the wait if the price is right.'],
    'valerian' => ['name' => 'Valerian', 'hours' => 10, 'cash' => 0, 'will' => 10, 'line' => 'Not for sale. A tea that gives you back your will.'],
];
const MCC_HIDE_PRICE_LOW = 70;             // the day's price, percent
const MCC_HIDE_PRICE_HIGH = 130;
const MCC_HIDE_WILT_HOURS = 72;            // after this long ripe, it is worth half
const MCC_BOOK_LENGTH = 140;
const MCC_BOOK_A_DAY = 5;                  // lines one player can leave in a day, one to a house

function hide_rooms(int $will): int
{
    $n = 2;
    foreach (MCC_HIDE_ROOMS as $from => $rooms) {
        if ($will >= $from) {
            $n = $rooms;
        }
    }
    return $n;
}

function hide_max_level(int $will): int
{
    return min(MCC_HIDE_MAX_LEVEL, hide_rooms($will));
}

/** The will bar at which a house has one more room, or 0 if it has them all. */
function hide_next_house(int $will): int
{
    foreach (array_keys(MCC_HIDE_ROOMS) as $from) {
        if ($from > $will) {
            return $from;
        }
    }
    return 0;
}

function hide_price(string $kind, int $level): int
{
    return MCC_FITTINGS[$kind]['price'] * MCC_HIDE_STEPS[$level];
}

/** Everything paid for a fitting up to this level. */
function hide_worth(string $kind, int $level): int
{
    $sum = 0;
    for ($i = 1; $i <= $level; $i++) {
        $sum += hide_price($kind, $i);
    }
    return $sum;
}

/** The other room on the same floor: 1 and 2, 3 and 4, and so on. */
function hide_next_door(int $room): int
{
    return $room % 2 === 1 ? $room + 1 : $room - 1;
}

/** What a kind does at a level, in words, for the page. */
function hide_does(string $kind, int $level): array
{
    return match ($kind) {
        'safe' => [[true, 'Holds ' . money_formatter(MCC_HIDE_SAFE_HOLDS[max(1, $level)])]],
        'garden' => [[true, "{$level} " . ($level === 1 ? 'bed' : 'beds')]],
        'bar' => [[true, '+' . MCC_HIDE_POUR_BRAVE * $level . '% brave'], [false, '-' . MCC_HIDE_POUR_WILL . '% will']],
        default => hall_effects(array_map(fn (int $n): int => $n * $level, MCC_FITTINGS[$kind]['does'])),
    };
}

/** Fittings as they stand: [kind => ['level', 'room', 'works' => the level it works at]], from rows of kind, level and room. */
function hide_working(array $rows, int $will): array
{
    $in = [];
    foreach ($rows as $f) {
        if ($f['room'] !== null && isset(MCC_FITTINGS[$f['kind']])) {
            $in[(int)$f['room']] = $f['kind'];
        }
    }
    $out = [];
    foreach ($rows as $f) {
        if (!isset(MCC_FITTINGS[$f['kind']])) {
            continue;
        }
        $room = $f['room'] === null ? 0 : (int)$f['room'];
        $works = $room === 0 || $room > hide_rooms($will) ? 0 : min((int)$f['level'], hide_max_level($will));
        $beside = $room > 0 ? ($in[hide_next_door($room)] ?? null) : null;
        $noisy = $works > 0 && MCC_FITTINGS[$f['kind']]['noise'] === 'quiet' && $beside !== null && MCC_FITTINGS[$beside]['noise'] === 'loud';
        $out[$f['kind']] = ['level' => (int)$f['level'], 'room' => $room, 'works' => $noisy ? $works - 1 : $works, 'noisy' => $noisy];
    }
    return $out;
}

/** The bonus from the place where a player lives: their own, or their spouse's if they moved in. One query a player, kept. */
function hide_bonus(int $userid, string $kind): int
{
    static $kinds = null;
    $kinds ??= array_merge(...array_values(array_map(fn ($f) => $f['does'], MCC_FITTINGS)));
    if (!isset($kinds[$kind])) {
        return 0;
    }
    $gen = $GLOBALS['mcc_hide_changes'] ?? 0;                  // counted up by every change, so an answer from before one is not used after it
    if (($GLOBALS['mcc_hide_kept'][$userid][0] ?? -1) !== $gen) {
        beside_row('hide', $userid);
    }
    return $GLOBALS['mcc_hide_kept'][$userid][1][$kind] ?? 0;
}
beside('hide', "`hh`.`will`, `ho`.`maxwill`, (SELECT GROUP_CONCAT(`hf`.`kind`, ':', `hf`.`level`, ':', `hf`.`room`) FROM `v4_home_fittings` AS `hf` WHERE `hf`.`userid` = `hh`.`userid` AND `hf`.`room` IS NOT NULL) AS `fitted`",
    'LEFT JOIN `v3_spouses` AS `hs` ON `hs`.`userid` = `u`.`userid` AND `hs`.`own_will` IS NOT NULL LEFT JOIN `users` AS `ho` ON `ho`.`userid` = COALESCE(`hs`.`spouse`, `u`.`userid`) LEFT JOIN `v4_home` AS `hh` ON `hh`.`userid` = `ho`.`userid`', function (int $id, array $r): void {
        $gen = $GLOBALS['mcc_hide_changes'] ?? 0;
        if (($GLOBALS['mcc_hide_kept'][$id][0] ?? -1) === $gen) {
            return;
        }
        $rows = array_map(fn (string $f): array => array_combine(['kind', 'level', 'room'], explode(':', $f)), array_filter(explode(',', (string)$r['fitted'])));
        $sum = [];
        // a smaller house than the one they were fitted in: they are as good as in storage, even before anyone has looked
        if ($rows && (int)$r['maxwill'] >= (int)$r['will']) {
            foreach (hide_working($rows, (int)$r['maxwill']) as $k => $f) {
                foreach (MCC_FITTINGS[$k]['does'] as $what => $n) {
                    $sum[$what] = ($sum[$what] ?? 0) + $n * $f['works'];
                }
            }
        }
        $GLOBALS['mcc_hide_kept'][$id] = [$gen, $sum];
    });

bonus_provide('hide_bonus', 'What you have fitted at home', 'home.php');

/**
 * A player's own place, brought up to date with the house they own now. Null if there is no such player.
 * ['owner', 'name', 'will', 'house', 'rooms', 'max', 'fittings' => hide_working(), 'home' => row or null, 'guest_of' => spouse's id or 0, 'packed' => true if it was packed just now].
 */
function hide_place(int $userid): ?array
{
    global $db;
    $u = $db->row('SELECT `u`.`userid`, `u`.`username`, `u`.`maxwill`, `s`.`spouse`, `s`.`own_will`, `h`.`will` AS `fitted`, `h`.`stash`, `h`.`crop`, `h`.`planted`, `h`.`poured` FROM `users` AS `u`
                   LEFT JOIN `v3_spouses` AS `s` ON `s`.`userid` = `u`.`userid` LEFT JOIN `v4_home` AS `h` ON `h`.`userid` = `u`.`userid` WHERE `u`.`userid` = ?', [$userid]);
    if ($u === null) {
        return null;
    }
    $will = (int)($u['own_will'] ?? $u['maxwill']);
    $packed = $u['fitted'] !== null && (int)$u['fitted'] !== $will && hide_moved($userid);
    $rows = $db->all('SELECT `kind`, `level`, `room` FROM `v4_home_fittings` WHERE `userid` = ? ORDER BY `room`, `kind`', [$userid]);
    return ['owner' => $userid, 'name' => (string)$u['username'], 'will' => $will, 'house' => (string)$db->value('SELECT `hNAME` FROM `houses` WHERE `hWILL` = ? LIMIT 1', [$will], 'A house'),
        'rooms' => hide_rooms($will), 'max' => hide_max_level($will), 'fittings' => hide_working($rows, $will), 'home' => $u, 'guest_of' => $u['own_will'] !== null ? (int)$u['spouse'] : 0, 'packed' => $packed];
}

/** Lock the player and their place for a change: ['will' => the house they own, 'home' => row]. Everything that changes a place starts here. */
function hide_lock(int $userid): array
{
    global $db;
    $will = (int)$db->value('SELECT `maxwill` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
    $own = $db->value('SELECT `own_will` FROM `v3_spouses` WHERE `userid` = ?', [$userid]);
    $will = $own !== null ? (int)$own : $will;
    $db->run('INSERT IGNORE INTO `v4_home` (`userid`, `will`) VALUES (?, ?)', [$userid, $will]);
    return ['will' => $will, 'home' => $db->row('SELECT * FROM `v4_home` WHERE `userid` = ? FOR UPDATE', [$userid])];
}

/** The player owns a different house from the one their fittings are in: move them along, or into storage. True if anything was packed. */
function hide_moved(int $userid): bool
{
    global $db;
    $packed = 0;
    $db->transaction(function () use ($db, $userid, &$packed) {
        $at = hide_lock($userid);
        if ((int)$at['home']['will'] === $at['will']) {
            return;                                    // another page has dealt with it
        }
        if ($at['will'] < (int)$at['home']['will']) {
            $packed = $db->exec('UPDATE `v4_home_fittings` SET `room` = NULL WHERE `userid` = ? AND `room` IS NOT NULL', [$userid]);
        }
        $db->exec('UPDATE `v4_home` SET `will` = ? WHERE `userid` = ?', [$at['will'], $userid]);
        if ($packed > 0) {
            event_add($userid, "You moved somewhere smaller. {$packed} " . ($packed === 1 ? 'fitting is' : 'fittings are') . " in storage, whole. <a href='home.php'>Fit out your place</a>");
        }
    });
    $GLOBALS['mcc_hide_changes'] = ($GLOBALS['mcc_hide_changes'] ?? 0) + 1;
    return $packed > 0;
}

/** Run one change to a player's place under its lock. $work gets the place and returns null, or why not (and then nothing is changed). */
function hide_change(int $userid, callable $work): ?string
{
    global $db;
    $why = null;
    $db->attempt(function () use ($userid, $work, &$why) {
        $at = hide_lock($userid);
        $why = (int)$at['home']['will'] > $at['will'] ? 'You have moved house. Look around first.' : $work($at);
        return $why === null;
    });
    $GLOBALS['mcc_hide_changes'] = ($GLOBALS['mcc_hide_changes'] ?? 0) + 1;
    return $why;
}

/** One of the player's fittings, or null. $placed: only if it is in a room. */
function hide_have(int $userid, string $kind, bool $placed = false): ?array
{
    global $db;
    $f = $db->row('SELECT `kind`, `level`, `room` FROM `v4_home_fittings` WHERE `userid` = ? AND `kind` = ?', [$userid, $kind]);
    return $f !== null && $placed && $f['room'] === null ? null : $f;
}

/** Put a fitting in an empty room: a new one at level 1, or one from storage. */
function hide_fit(int $userid, string $kind, int $room): ?string
{
    global $db;
    if (!isset(MCC_FITTINGS[$kind])) {
        return 'Nobody sells that.';
    }
    return hide_change($userid, function (array $at) use ($db, $userid, $kind, $room): ?string {
        if ($room < 1 || $room > hide_rooms($at['will'])) {
            return 'Your house has no such room.';
        }
        if ($db->value('SELECT `kind` FROM `v4_home_fittings` WHERE `userid` = ? AND `room` = ?', [$userid, $room]) !== null) {
            return 'There is something in that room already.';
        }
        $f = hide_have($userid, $kind);
        if ($f !== null && $f['room'] !== null) {
            return 'You have one of those already.';
        }
        $cost = $f === null ? hide_price($kind, 1) : intdiv(hide_worth($kind, (int)$f['level']) * MCC_HIDE_REFIT_PERCENT, 100);
        if (!wallet_take($userid, 'money', $cost)) {
            return 'It costs ' . money_formatter($cost) . ' and you do not have that on you.';
        }
        $f === null ? $db->insert('v4_home_fittings', ['userid' => $userid, 'kind' => $kind, 'level' => 1, 'room' => $room])
            : $db->exec('UPDATE `v4_home_fittings` SET `room` = ? WHERE `userid` = ? AND `kind` = ?', [$room, $userid, $kind]);
        return null;
    });
}

/** Raise a fitting from $from to the next level. $from is the level the player saw, so the same request sent twice buys one level. */
function hide_upgrade(int $userid, string $kind, int $from): ?string
{
    global $db;
    return hide_change($userid, function (array $at) use ($db, $userid, $kind, $from): ?string {
        $f = hide_have($userid, $kind, true);
        if ($f === null) {
            return 'That is not in any of your rooms.';
        }
        if ((int)$f['level'] !== $from) {
            return 'That has been done already.';
        }
        if ($from >= MCC_HIDE_MAX_LEVEL) {
            return 'It does not get better than that.';
        }
        if ($from >= hide_max_level($at['will'])) {
            return 'This house will not take anything better. A bigger one will.';
        }
        $cost = hide_price($kind, $from + 1);
        if (!wallet_take($userid, 'money', $cost)) {
            return 'It costs ' . money_formatter($cost) . ' and you do not have that on you.';
        }
        return $db->exec('UPDATE `v4_home_fittings` SET `level` = `level` + 1 WHERE `userid` = ? AND `kind` = ? AND `level` = ?', [$userid, $kind, $from]) === 1 ? null : 'That has been done already.';
    });
}

/** Move a fitting to another room, free. If the room is taken the two change places. */
function hide_move(int $userid, string $kind, int $room): ?string
{
    global $db;
    return hide_change($userid, function (array $at) use ($db, $userid, $kind, $room): ?string {
        $f = hide_have($userid, $kind, true);
        if ($f === null) {
            return 'That is not in any of your rooms.';
        }
        if ($room < 1 || $room > hide_rooms($at['will']) || $room === (int)$f['room']) {
            return 'Pick another room.';
        }
        $other = $db->value('SELECT `kind` FROM `v4_home_fittings` WHERE `userid` = ? AND `room` = ?', [$userid, $room]);
        // out of the way first: two fittings are never in one room, not even for a moment
        $db->exec('UPDATE `v4_home_fittings` SET `room` = NULL WHERE `userid` = ? AND `kind` = ?', [$userid, $kind]);
        if ($other !== null) {
            $db->exec('UPDATE `v4_home_fittings` SET `room` = ? WHERE `userid` = ? AND `kind` = ?', [(int)$f['room'], $userid, $other]);
        }
        $db->exec('UPDATE `v4_home_fittings` SET `room` = ? WHERE `userid` = ? AND `kind` = ?', [$room, $userid, $kind]);
        return null;
    });
}

/** Take a fitting out of its room and into storage. */
function hide_store(int $userid, string $kind): ?string
{
    global $db;
    return hide_change($userid, fn (array $at): ?string => $db->exec('UPDATE `v4_home_fittings` SET `room` = NULL WHERE `userid` = ? AND `kind` = ? AND `room` IS NOT NULL', [$userid, $kind]) === 1 ? null : 'That is not in any of your rooms.');
}

/** Sell a fitting for half of what went into it. $got is set to the money paid. */
function hide_sell(int $userid, string $kind, int &$got = 0): ?string
{
    global $db;
    return hide_change($userid, function (array $at) use ($db, $userid, $kind, &$got): ?string {
        $f = hide_have($userid, $kind);
        if ($f === null || !isset(MCC_FITTINGS[$kind])) {
            return 'You do not have one of those.';
        }
        if ($kind === 'safe' && (int)$at['home']['stash'] > 0) {
            return 'There is still money in the safe. Empty it first.';
        }
        if ($kind === 'garden' && $at['home']['crop'] !== '') {
            return 'There is something growing in it. Pick it first.';
        }
        if ($db->exec('DELETE FROM `v4_home_fittings` WHERE `userid` = ? AND `kind` = ?', [$userid, $kind]) !== 1) {
            return 'You do not have one of those.';
        }
        $got = intdiv(hide_worth($kind, (int)$f['level']) * MCC_HIDE_RESALE_PERCENT, 100);
        return wallet_give($userid, 'money', $got) ? null : 'The buyer walked away.';
    });
}

/** Put money in the safe ($in) or take it out. It can always be taken out, even from a safe in storage. */
function hide_stash(int $userid, int $amount, bool $in): ?string
{
    global $db;
    if ($amount < 1) {
        return 'How much?';
    }
    return hide_change($userid, function (array $at) use ($db, $userid, $amount, $in): ?string {
        if (!$in) {
            return $db->exec('UPDATE `v4_home` SET `stash` = `stash` - ? WHERE `userid` = ? AND `stash` >= ?', [$amount, $userid, $amount]) === 1 && wallet_give($userid, 'money', $amount) ? null : 'There is not that much in there.';
        }
        $f = hide_have($userid, 'safe', true);
        if ($f === null) {
            return 'You need a safe in the wall first.';
        }
        $holds = intdiv(MCC_HIDE_SAFE_HOLDS[min((int)$f['level'], hide_max_level($at['will']))] * (100 + patron_extra($userid, 'safe')), 100);
        if ((int)$at['home']['stash'] + $amount > $holds) {
            return 'It holds ' . money_formatter($holds) . ' and no more.';
        }
        return wallet_take($userid, 'money', $amount) && $db->exec('UPDATE `v4_home` SET `stash` = `stash` + ? WHERE `userid` = ?', [$amount, $userid]) === 1 ? null : 'You do not have that much on you.';
    });
}

/** Today's price for what the garden sells, in percent: the same for everybody, new at midnight. */
function hide_market(string $crop, ?int $now = null): int
{
    $r = art_random((int)date('Ymd', $now ?? time()) * 7 + (int)array_search($crop, array_keys(MCC_HIDE_CROPS), true) * 131);
    $r(0, 9);
    return $r(MCC_HIDE_PRICE_LOW, MCC_HIDE_PRICE_HIGH);
}

/** The garden: ['crop' => key or '', 'left' => seconds until ripe, 'wilted' => bool, 'cash', 'will' => percent] for a garden working at $level. */
function hide_garden(array $home, int $level, ?int $now = null): array
{
    $now ??= time();
    $crop = (string)$home['crop'];
    $c = MCC_HIDE_CROPS[$crop] ?? null;
    if ($c === null) {
        return ['crop' => '', 'left' => 0, 'wilted' => false, 'cash' => 0, 'will' => 0];
    }
    $ripe = (int)$home['planted'] + $c['hours'] * 3600;
    $wilted = $now > $ripe + MCC_HIDE_WILT_HOURS * 3600;
    $half = $wilted ? 2 : 1;
    return ['crop' => $crop, 'left' => max(0, $ripe - $now), 'wilted' => $wilted, 'cash' => intdiv(intdiv($c['cash'] * $level * hide_market($crop, $now), 100), $half), 'will' => intdiv($c['will'] * $level, $half)];
}

function hide_plant(int $userid, string $crop): ?string
{
    global $db;
    if (!isset(MCC_HIDE_CROPS[$crop])) {
        return 'Nobody has seeds for that.';
    }
    return hide_change($userid, function (array $at) use ($db, $userid, $crop): ?string {
        if (hide_have($userid, 'garden', true) === null) {
            return 'You need a garden first.';
        }
        return $db->exec("UPDATE `v4_home` SET `crop` = ?, `planted` = ? WHERE `userid` = ? AND `crop` = ''", [$crop, time(), $userid]) === 1 ? null : 'The beds are full.';
    });
}

/** Pick what is ripe. $got is filled with hide_garden()'s answer. */
function hide_pick(int $userid, ?array &$got = null): ?string
{
    global $db;
    return hide_change($userid, function (array $at) use ($db, $userid, &$got): ?string {
        $f = hide_have($userid, 'garden', true);
        if ($f === null) {
            return 'You need the garden in a room to pick from it.';
        }
        $got = hide_garden($at['home'], min((int)$f['level'], hide_max_level($at['will'])));
        if ($got['crop'] === '') {
            return 'Nothing is planted.';
        }
        if ($got['left'] > 0) {
            return 'It is not ready yet.';
        }
        $db->exec("UPDATE `v4_home` SET `crop` = '', `planted` = 0 WHERE `userid` = ?", [$userid]);
        if ($got['will'] > 0) {
            $db->exec('UPDATE `users` SET `will` = LEAST(`maxwill`, `will` + CEIL(`maxwill` * ? / 100)) WHERE `userid` = ? AND `will` < `maxwill`', [$got['will'], $userid]);
        }
        return wallet_give($userid, 'money', $got['cash']) ? null : 'The buyer walked away.';
    });
}

/** One drink a day from the home bar: brave for will. $got is set to the brave gained and the will spent. */
function hide_pour(int $userid, ?array &$got = null): ?string
{
    global $db;
    return hide_change($userid, function (array $at) use ($db, $userid, &$got): ?string {
        $f = hide_have($userid, 'bar', true);
        if ($f === null) {
            return 'You need a bar first.';
        }
        $now = time();
        if ((int)$at['home']['poured'] > $now - MCC_HIDE_POUR_WAIT) {
            return 'One a day. That is the rule of the house.';
        }
        $u = $db->row('SELECT `brave`, `maxbrave`, `will`, `maxwill` FROM `users` WHERE `userid` = ?', [$userid]);
        $cost = (int)ceil((int)$u['maxwill'] * MCC_HIDE_POUR_WILL / 100);
        if ((int)$u['brave'] >= (int)$u['maxbrave']) {
            return 'You are brave enough already.';
        }
        if (!bar_spend($userid, 'will', $cost)) {
            return "It takes {$cost} will and you do not have it.";
        }
        $brave = min((int)$u['maxbrave'] - (int)$u['brave'], (int)ceil((int)$u['maxbrave'] * MCC_HIDE_POUR_BRAVE * min((int)$f['level'], hide_max_level($at['will'])) / 100));
        $db->exec('UPDATE `users` SET `brave` = `brave` + ? WHERE `userid` = ?', [$brave, $userid]);
        $db->exec('UPDATE `v4_home` SET `poured` = ? WHERE `userid` = ?', [$now, $userid]);
        $got = ['brave' => $brave, 'will' => -$cost];
        return null;
    });
}

/** Leave a line in somebody's guest book: one a house a day, five a day in all. A line the owner took out still counts. */
function hide_sign(int $author, int $home, string $text): ?string
{
    global $db;
    $text = trim((string)preg_replace('/[\x00-\x1f\x7f]+|\s+/', ' ', $text));
    if ($text === '') {
        return 'The pen is dry. Write something.';
    }
    if ($author === $home) {
        return 'It is your own book.';
    }
    $why = null;
    $ok = $db->attempt(function () use ($db, $author, $home, $text, &$why) {
        // the author's row is held, so lines sent together are counted one after the other
        $me = $db->row('SELECT `mailban` FROM `users` WHERE `userid` = ? FOR UPDATE', [$author]);
        if ((int)$me['mailban'] > 0) {
            $why = 'You are not allowed to write to people at the moment.';
        } elseif ($db->value('SELECT `userid` FROM `users` WHERE `userid` = ?', [$home]) === null) {
            $why = 'Nobody lives there.';
        } elseif ($db->value('SELECT `bl_ID` FROM `blacklist` WHERE `bl_ADDER` = ? AND `bl_ADDED` = ? LIMIT 1', [$home, $author]) !== null) {
            $why = 'You are not welcome here.';
        } elseif ((int)$db->value('SELECT COUNT(*) FROM `v4_home_book` WHERE `author` = ? AND `day` = ?', [$author, date('Y-m-d')]) >= MCC_BOOK_A_DAY) {
            $why = 'You have signed ' . MCC_BOOK_A_DAY . ' books today. Go home.';
        } elseif ($db->exec('INSERT IGNORE INTO `v4_home_book` (`home`, `author`, `day`, `text`, `at`) VALUES (?, ?, ?, ?, ?)', [$home, $author, date('Y-m-d'), substr($text, 0, MCC_BOOK_LENGTH), time()]) !== 1) {
            $why = 'You have signed this book today.';
        }
        return $why === null;
    });
    if ($ok) {
        event_add($home, "<a href='viewuser.php?u={$author}'>" . e((string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$author])) . "</a> came by and signed your guest book. <a href='home.php'>Your place</a>");
    }
    return $why;
}

/** The owner of a book takes a line out of it. */
function hide_unsign(int $owner, int $line): bool
{
    global $db;
    return $db->exec("UPDATE `v4_home_book` SET `gone` = 1, `text` = '' WHERE `id` = ? AND `home` = ? AND `gone` = 0", [$line, $owner]) === 1;
}

/** One room, 360 by 200, drawn from the front with its wall cut away. $kind '' is an empty room; more things appear as the level rises. */
function hide_room_art(int $userid, int $room, string $kind, int $level, string $crop = '', bool $ripe = false): string
{
    $r = art_random($userid * 53 + $room * 977);
    [$wall, $trim, $floor] = [['#2E3A38', '#22302E', '#4A3524'], ['#46302F', '#372524', '#3F2C1F'], ['#3B3A2C', '#2D2C20', '#503A27'], ['#2C3346', '#212739', '#46321F'], ['#403246', '#312537', '#3C2A20'], ['#4A3F2C', '#3A3121', '#3A281B']][$r(0, 5)];
    if ($kind === 'darkroom') {
        [$wall, $trim, $floor] = ['#4B1311', '#360C0B', '#2A0D0B'];
    } elseif ($kind === 'garden') {
        [$wall, $trim, $floor] = ['#1C2740', '#1C2740', '#3A3A3E'];
    } elseif ($kind === 'sickbed') {
        [$wall, $trim] = ['#5C6E6B', '#46565A'];
    }
    $n = max(1, min(5, $level));
    $o = "<svg viewBox='0 0 360 200' preserveAspectRatio='xMidYMax slice' aria-hidden='true'><path d='M0 0h360v170H0z' fill='{$wall}'/>";
    if ($kind !== 'garden' && $kind !== 'range') {
        for ($x = $r(10, 24), $s = $r(26, 40); $x < 360; $x += $s) {                       // wallpaper
            $o .= "<path d='M{$x} 0v128' stroke='{$trim}' stroke-width='" . ($room % 2 ? 3 : 9) . "' opacity='.55'/>";
        }
        $o .= "<path d='M0 128h360v42H0z' fill='{$trim}'/><path d='M0 126h360v4H0z' fill='#0006'/>";
    }
    $o .= "<path d='M0 170h360v30H0z' fill='{$floor}'/><path d='M0 170h360v3H0z' fill='#0005'/>";
    $lamp = fn (int $x): string => "<path d='M{$x} 0v24' stroke='#0B0B0D' stroke-width='3'/><path d='M" . ($x - 18) . " 38l10 -15h16l10 15z' fill='#0B0B0D'/><path d='M" . ($x - 7) . " 38a7 6 0 0014 0z' fill='#FFE9AE'/><path d='M" . ($x - 18) . " 38h36l58 132h-152z' fill='#FFE19A' opacity='.12'/>";
    $o .= match ($kind) {
        'gym' => $lamp(120) . "<path d='M250 40h84v92h-84z' fill='#8FA6A8'/><path d='M250 40h84v92h-84z' fill='none' stroke='#1A1613' stroke-width='5'/><path d='M262 118l44 -64M286 122l38 -56' stroke='#fff' stroke-width='5' opacity='.25'/>"
            . "<path d='M120 24v26' stroke='#0B0B0D' stroke-width='3'/><path d='M106 50h28q6 40 0 76q-14 7 -28 0q-6 -36 0 -76z' fill='#7C2F22'/><path d='M104 70h32M104 104h32' stroke='#4E1B13' stroke-width='4'/>"
            . "<path d='M182 146h70v8h-70zM190 154h6v20h-6zM238 154h6v20h-6z' fill='#17130F'/><path d='M178 140h78v7h-78z' fill='#7A4A2A'/>"
            . "<path d='M176 122h82' stroke='#B9BCC0' stroke-width='4'/><path d='M176 106h7v32h-7zM251 106h7v32h-7z' fill='#0B0B0D'/><path d='M184 126h4v20h-4zM246 126h4v20h-4z' fill='#0B0B0D'/>"
            . implode('', array_map(fn ($i) => "<path d='M" . (20 + $i * 17) . " " . (164 - ($i % 2) * 3) . "h5v10h-5zM" . (31 + $i * 17) . " " . (164 - ($i % 2) * 3) . "h5v10h-5zM" . (24 + $i * 17) . " 168h8v3h-8z' fill='#C9CCD0'/>", range(0, $n - 1))),
        'range' => "<path d='M0 0h360v170H0z' fill='#26241F'/><path d='M40 20h280v112H40z' fill='#38342B'/><path d='M0 0l40 20v112L0 170zM360 0l-40 20v112l40 38z' fill='#1B1916'/>"
            . implode('', array_map(fn ($i) => "<path d='M" . (64 + $i * 50) . " 20v14' stroke='#0B0B0D' stroke-width='2'/><path d='M" . (48 + $i * 50) . " 34h32v52h-32z' fill='#E6DAB9'/><circle cx='" . (64 + $i * 50) . "' cy='46' r='7' fill='#17130F'/><path d='M" . (52 + $i * 50) . " 86v-18q0 -12 12 -12q12 0 12 12v18z' fill='#17130F'/><circle cx='" . (64 + $i * 50 + $i * 3 - 4) . "' cy='" . (66 + ($i % 3) * 5) . "' r='2.5' fill='#E6DAB9'/>", range(0, $n - 1)))
            . "<path d='M0 142h360v14H0z' fill='#6B4A2B'/><path d='M0 156h360v14H0z' fill='#3E2A18'/><path d='M150 136h34v5h-22l-3 10h-9z' fill='#0B0B0D'/><path d='M210 130h22v12h-22zM214 126h14v4h-14z' fill='#8C6A22'/><path d='M96 118a13 13 0 0126 0' fill='none' stroke='#A63A2E' stroke-width='4'/><path d='M91 116h9v18h-9zM118 116h9v18h-9z' fill='#A63A2E'/>",
        'bar' => $lamp(90) . $lamp(258) . "<path d='M96 50h170v7H96zM96 88h170v7H96z' fill='#7A5030'/>"
            . implode('', array_map(fn ($i) => ($i < $n * 3 ? "<path d='M" . (104 + ($i % 8) * 20) . ' ' . ($i < 8 ? 50 : 88) . "v-18q0 -4 3 -5v-8h5v8q3 1 3 5v18z' fill='" . ['#8A3B1E', '#2F5D46', '#B98A2F', '#3E4E6C'][$i % 4] . "'/>" : ''), range(0, 15)))
            . "<path d='M70 120h222v10H70z' fill='#8A5A33'/><path d='M80 130h202v42H80z' fill='#4A2D1A'/><path d='M96 138h48v28H96zM156 138h48v28h-48zM216 138h48v28h-48z' fill='#3A2213'/><path d='M176 106h16l-2 14h-12z' fill='#D7C9A0' opacity='.8'/><path d='M178 112h12l-1 8h-10z' fill='#C07A22'/>"
            . "<path d='M112 146h26v6h-26zM123 152h4v24h-4zM228 146h26v6h-26zM239 152h4v24h-4z' fill='#0E0B09'/><path d='M110 141h30v6h-30zM226 141h30v6h-30z' fill='#8E2B22'/>",
        'radio' => $lamp(286) . "<path d='M48 116h190v9H48z' fill='#7A5030'/><path d='M58 125h8v48h-8zM220 125h8v48h-8z' fill='#4A2D1A'/><path d='M78 62h100v54H78z' fill='#5B3A20'/><path d='M84 68h54v42H84z' fill='#20160D'/><path d='M88 74h46M88 80h46M88 86h46M88 92h46M88 98h46M88 104h46' stroke='#6E4A2A' stroke-width='2'/><circle cx='158' cy='80' r='11' fill='#F2D27A'/><path d='M158 80l6 -7' stroke='#7C2F22' stroke-width='2'/><circle cx='151' cy='103' r='4.500' fill='#D9A93A'/><circle cx='166' cy='103' r='4.500' fill='#D9A93A'/>"
            . "<path d='M170 62L206 " . (40 - $n * 6) . "' stroke='#B9BCC0' stroke-width='2.500'/>" . implode('', array_map(fn ($i) => "<path d='M" . (212 + $i * 9) . ' ' . (22 - $i * 5) . "q" . (8 + $i * 2) . " " . (8 + $i * 4) . " 0 " . (18 + $i * 9) . "' fill='none' stroke='#F2CF6B' stroke-width='2.500' opacity='.75'/>", range(0, $n - 1)))
            . "<path d='M196 100h22v16h-22z' fill='#E6DAB9'/><path d='M200 105h14M200 110h10' stroke='#4A4238' stroke-width='1.500'/><path d='M268 128h42v7h-42zM274 135h6v38h-6zM298 135h6v38h-6zM268 84h7v46h-7z' fill='#0E0B09'/><path d='M20 30h34v44H20z' fill='#C8B98E'/><path d='M24 40l12 8l8 -10l6 22M26 62l14 6' stroke='#8E2B22' stroke-width='1.800' fill='none'/>",
        'study' => "<path d='M22 26h120v146H22z' fill='#4A2D1A'/><path d='M28 32h108v36H28zM28 74h108v36H28zM28 116h108v36H28z' fill='#20140B'/>"
            . implode('', array_map(fn ($i) => $i < $n * 8 ? "<path d='M" . (30 + ($i % 14) * 7.5) . ' ' . (68 + intdiv($i, 14) * 42) . 'v-' . (24 + ($i * 7) % 9) . "h6v" . (24 + ($i * 7) % 9) . "z' fill='" . ['#8E2B22', '#2F5D46', '#B98A2F', '#3E4E6C', '#C8B98E'][($i * 3) % 5] . "'/>" : '', range(0, 41)))
            . "<path d='M186 120h148v9H186z' fill='#8A5A33'/><path d='M194 129h34v44h-34zM292 129h34v44h-34z' fill='#5B3A20'/><path d='M198 136h26v12h-26zM296 136h26v12h-26z' fill='#3A2213'/><path d='M298 120v-20' stroke='#B98A2F' stroke-width='4'/><path d='M280 100q18 -20 36 0z' fill='#2F6B4C'/><path d='M280 100h36l22 72h-80z' fill='#FFE19A' opacity='.13'/><path d='M214 116l34 -5l8 8h-40z' fill='#E6DAB9'/><path d='M240 134h34v8h-34zM254 142h6v32h-6zM238 96h38v38h-38z' fill='#5A1F19'/><path d='M200 34h90v48h-90z' fill='#C8B98E'/><path d='M206 60l22 -14l16 18l30 -20M224 40v36M262 38v40' stroke='#7A6A48' stroke-width='2' fill='none'/><circle cx='244' cy='63' r='4' fill='#8E2B22'/>",
        'sickbed' => "<path d='M230 30h84v70h-84z' fill='#16203A'/><path d='M230 30h84v70h-84zM272 30v70M230 64h84' fill='none' stroke='#E8E4D6' stroke-width='5'/><circle cx='292' cy='48' r='8' fill='#E9E3CF'/><path d='M40 92h8v80h-8zM206 112h8v60h-8zM40 140h170v10H40z' fill='#C9CCD0'/><path d='M48 124h160v18H48z' fill='#EFEBDD'/><path d='M50 110h40v16H50z' fill='#fff'/><path d='M104 118h104v24H104z' fill='#6F9A92'/><path d='M104 118h12v24h-12z' fill='#EFEBDD'/>"
            . "<path d='M112 24h52v50h-52z' fill='#EFEBDD'/><path d='M133 34h10v10h10v10h-10v10h-10v-10h-10v-10h10z' fill='#B8352D'/><path d='M22 44v128M14 172h16' stroke='#C9CCD0' stroke-width='3'/><path d='M22 48h12v26q-6 5 -12 0z' fill='#D9E9E6'/><path d='M28 76q0 40 30 48' stroke='#D9E9E6' stroke-width='1.500' fill='none'/><path d='M236 132h70v6h-70zM242 138h5v36h-5zM295 138h5v36h-5z' fill='#C9CCD0'/>"
            . implode('', array_map(fn ($i) => "<path d='M" . (240 + $i * 13) . " 132v-14h2v-5h6v5h2v14z' fill='" . ['#8A3B1E', '#D9E9E6', '#2F5D46', '#B98A2F', '#3E4E6C'][$i] . "'/>", range(0, $n - 1))),
        'darkroom' => "<path d='M180 0v18' stroke='#0B0B0D' stroke-width='3'/><path d='M166 32l6 -14h16l6 14z' fill='#0B0B0D'/><circle cx='180' cy='34' r='7' fill='#FF6A4D'/><path d='M168 34h24l90 136h-204z' fill='#FF5A3C' opacity='.14'/><path d='M14 52q166 22 332 0' stroke='#1A0605' stroke-width='2' fill='none'/>"
            . implode('', array_map(fn ($i) => $i < $n * 2 ? "<g transform='rotate(" . (($i % 3) * 3 - 3) . ' ' . (34 + $i * 31) . " 60)'><path d='M" . (22 + $i * 31) . " 60h24v30h-24z' fill='#E9B7A4'/><path d='M" . (25 + $i * 31) . " 63h18v20h-18z' fill='#5C1B17'/><path d='M" . (29 + $i * 31) . " 83q5 -14 10 0z' fill='#1A0605'/><circle cx='" . (34 + $i * 31) . "' cy='71' r='3.500' fill='#1A0605'/><path d='M" . (32 + $i * 31) . " 56h4v7h-4z' fill='#1A0605'/></g>" : '', range(0, 9)))
            . "<path d='M30 128h300v9H30z' fill='#2A0A08'/><path d='M40 137h10v36H40zM310 137h10v36h-10z' fill='#1A0605'/><path d='M54 116h52l-5 12h-42zM116 116h52l-5 12h-42zM178 116h52l-5 12h-42z' fill='#9A3A2C'/><path d='M58 118h44v3H58zM120 118h44v3h-44zM182 118h44v3h-44z' fill='#E98A6E'/><path d='M262 128v-50h8v50zM250 72h34v16h-34zM256 88h22l-5 10h-12zM246 122h50v6h-50z' fill='#140504'/>",
        'door' => $lamp(66) . "<path d='M126 26h112v146H126z' fill='#1A1B1E'/><path d='M134 34h96v138h-96z' fill='#6C7378'/><path d='M142 42h80v52h-80zM142 102h80v62h-80z' fill='#5A6167'/>"
            . implode('', array_map(fn ($i) => "<path d='M118 " . (44 + $i * 25) . "h34v9h-34zM212 " . (44 + $i * 25) . "h34v9h-34z' fill='#C9CCD0'/><path d='M118 " . (50 + $i * 25) . "h34v3h-34zM212 " . (50 + $i * 25) . "h34v3h-34z' fill='#7D8489'/>", range(0, $n - 1)))
            . "<path d='M160 62h44v12h-44z' fill='#0B0B0D'/><path d='M168 66h10M186 66h10' stroke='#F2CF6B' stroke-width='3'/><circle cx='182' cy='116' r='14' fill='none' stroke='#D9A93A' stroke-width='5'/><path d='M182 102v28M168 116h28' stroke='#D9A93A' stroke-width='4'/><path d='M280 58h8v60h-8zM280 58h26v5h-26z' fill='#4A2D1A'/><path d='M286 64h24l10 56q-20 8 -40 0z' fill='#26221C'/><path d='M284 56q14 -14 28 0q8 1 8 4h-44q0 -3 8 -4z' fill='#17130F'/><path d='M112 172h140v5H112z' fill='#7A2E1D'/>",
        'safe' => $lamp(60) . "<path d='M112 22h126v110H112z' fill='#1C1D20'/><path d='M120 30h110v94H120z' fill='#5E666B'/><path d='M128 38h94v78h-94z' fill='#4C5358'/><circle cx='176' cy='77' r='26' fill='#C9CCD0'/><circle cx='176' cy='77' r='18' fill='#2A2D30'/><path d='M176 60v8M193 77h-8M176 94v-8M159 77h8' stroke='#F2CF6B' stroke-width='3'/><path d='M176 77l8 -8' stroke='#fff' stroke-width='3'/><path d='M208 66h8v22h-8z' fill='#D9A93A'/><path d='M112 44h8v14h-8zM112 96h8v14h-8z' fill='#8A9297'/><path d='M100 14l18 10l-4 70l-20 -8z' fill='#7A5030'/><path d='M102 22l12 7l-3 54l-13 -6z' fill='#3E5B6C'/>"
            . "<path d='M252 138h86v8h-86zM260 146h6v28h-6zM324 146h6v28h-6z' fill='#4A2D1A'/>" . implode('', array_map(fn ($i) => "<path d='M" . (258 + ($i % 3) * 25) . ' ' . (128 - intdiv($i, 3) * 10) . "h22v9h-22z' fill='#6C8F5E'/><path d='M" . (266 + ($i % 3) * 25) . ' ' . (128 - intdiv($i, 3) * 10) . "h6v9h-6z' fill='#E6DAB9'/>", range(0, $n - 1))),
        'garden' => "<path d='M22 20h2M70 38h2M130 16h2M190 44h2M330 60h2M300 22h2M250 34h2' stroke='#fff' stroke-width='2' opacity='.7'/><circle cx='286' cy='42' r='15' fill='#E9E3CF'/><circle cx='292' cy='38' r='13' fill='#1C2740'/><path d='M0 170V120h34v-26h30v40h28v-58h38v74h46v-34h30v24h36v-50h30v62h34v-30h30v14h24v34z' fill='#131A2B'/><path d='M44 104h5v7h-5zM100 88h5v7h-5zM114 100h5v7h-5zM218 112h5v7h-5zM252 102h5v7h-5zM264 118h5v7h-5zM318 134h5v7h-5z' fill='#F2C14E'/><path d='M0 150h360v5H0zM10 150h4v20h-4zM60 150h4v20h-4zM110 150h4v20h-4zM160 150h4v20h-4zM210 150h4v20h-4zM260 150h4v20h-4zM310 150h4v20h-4z' fill='#0C0F18'/>"
            . implode('', array_map(function (int $i) use ($crop, $ripe): string {
                $x = 18 + $i * 67;
                $leaf = ['mint' => '#4F9A62', 'tobacco' => '#7FA045', 'valerian' => '#5C8F7A'][$crop] ?? '';
                $tall = $ripe ? 34 : 15;
                $plants = '';
                foreach ($leaf === '' ? [] : [10, 28, 46] as $p) {
                    $c = $x + $p;
                    $plants .= "<path d='M{$c} 166v-{$tall}' stroke='#2F5D3A' stroke-width='2.500'/><path d='M{$c} " . (166 - intdiv($tall, 3)) . "q-12 -2 -11 -11q10 0 11 11q1 -11 11 -11q1 9 -11 11z' fill='{$leaf}'/>"
                        . ($ripe ? "<path d='M{$c} 148q-13 -2 -12 -13q11 0 12 13q1 -13 12 -13q1 11 -12 13z' fill='{$leaf}'/><circle cx='{$c}' cy='130' r='4.500' fill='" . ['mint' => '#BFE3C6', 'tobacco' => '#E9A7B4', 'valerian' => '#EFEBDD'][$crop] . "'/>" : '');
                }
                return $plants . "<path d='M{$x} 164h56l-4 22h-48z' fill='#8A5A33'/><path d='M{$x} 164h56v5h-56z' fill='#2A1C11'/>";
            }, range(0, $n - 1))),
        default => ($r(0, 1) ? $lamp(180) : "<path d='M180 0v34' stroke='#0B0B0D' stroke-width='2'/><circle cx='180' cy='39' r='6' fill='#FFE9AE'/>") . "<path d='M" . ($a = $r(40, 90)) . " 138h44v34h-44zM" . ($a + 20) . " 112h36v26h-36z' fill='#7A5A36'/><path d='M{$a} 150h44M" . ($a + 20) . " 122h36' stroke='#B49A6A' stroke-width='4'/><path d='M" . ($b = $r(220, 260)) . " 58h64v44h-64z' fill='#0006'/><path d='M" . ($b + 6) . " 172l22 -58h8l22 58h-7l-7 -20h-24l-7 20zM" . ($b + 22) . " 146h20l-10 -26z' fill='#5B4028'/>",
    };
    return $o . '</svg>';
}
