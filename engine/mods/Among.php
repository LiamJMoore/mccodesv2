<?php
declare(strict_types=1);

/**
 * LMCodes: a life among them. What the residents are to a real player, and what that player is to them. This is the ground the four parts stand on:
 *
 *   the name     (AmongName.php)      what a player has done in each city, and which doors that opens there
 *   the trouble  (AmongTrouble.php)   what residents ask of them, out of their own lives
 *   the block    (AmongBlock.php)     who lives round about, and who is new or gone
 *   the first    (AmongFirst.php)     three people somebody new is met by
 *
 * THE NAME IS WRITTEN HERE, from what is reported already. living_deed() (Living.php) hears of nearly everything a player does and passes it on to
 * among_deed(); the few things it does not hear of call among_did() where they are settled: a night's wages (Business.php), work in a crisis (Crisis.php), a bail and a
 * bust (Locked.php) and a day at a company's post (the counter, below). Two figures come of it for each city, trust and fear, up to MCC_AMONG_TOP. The nearer the
 * top the less a deed adds, only so many of a kind count in a day, and half of it is gone in MCC_AMONG_HALF days. Nothing of it can be bought.
 *
 * WORK GROWS WITH THE PLAYERS, NOT WITH THE RESIDENTS. There is one step in the residents' minute (resident_house_step, 'among'). It looks after the few
 * players whose time has come, and asks the parts what they want to do for them (among_on_turn). Whoever has not been seen for three days is left
 * alone until they do something.
 *
 * WHERE THEY LIVE. Every resident has a number from 0 to MCC_AMONG_LOTS - 1 in their home city (v4_residents.lot), which the database works out from who they are;
 * `flat` is another one, for whoever has moved. Forty numbers make a street (among_address). A player's block is as many numbers in a row as hold about MCC_AMONG_BLOCK people.
 */
const MCC_AMONG_TOP = 1000;
const MCC_AMONG_HALF = 60;                      // days in which a name nobody adds to is half forgotten
/** What it does to a name in the city it is done in: [trust, fear, how many of them count in a day]. Those on their own line are told here, the others are lines of MCC_DEEDS (Living.php). */
const MCC_AMONG_DEEDS = [
    'crimes' => [-0.5, 2, 10], 'mug' => [-8, 8, 4], 'hospitalise' => [-5, 12, 4], 'leave' => [6, 4, 4], 'bounties' => [5, 8, 3], 'heists' => [-3, 14, 2], 'bosses' => [12, 8, 2], 'barrels' => [2, 0, 8],
    'cars_stolen' => [-2, 3, 5], 'races_won' => [2, 1, 4], 'errands' => [0, 2, 4], 'cases' => [14, 0, 1], 'votes_cast' => [10, 0, 1], 'hunts' => [8, 5, 2], 'trade_profit' => [3, 0, 2], 'ship' => [3, 0, 3], 'payroll' => [8, 0, 1],
    'sprung' => [6, 8, 1], 'hid' => [5, 0, 2], 'honest' => [5, 0, 1], 'prowl' => [-6, 3, 1], 'returned' => [12, 0, 2], 'night' => [0, 14, 1], 'stood' => [10, 0, 1], 'gave_back' => [10, 0, 2], 'leaned' => [-8, 9, 2], 'conned' => [-8, 4, 1],
    'outran' => [0, 3, 3], 'lamps' => [4, 0, 2], 'exposed' => [-8, 0, 1],
    'wages' => [9, 0, 1],                       // a night's wages, paid in full by a company of theirs
    'post' => [3, 0, 1],                        // a day at a post in somebody's company
    'crisis' => [7, 0, 3],                      // work done at a front, by hand
    'freed' => [7, 1, 2],                       // got somebody out of a cell
    'kept' => [22, 0, 1],                       // did for a resident what they said they would
    'broke' => [-16, 0, 2],                     // and did not
];
/** From how much on somebody is what: [figure, key]. The words for them are the name's own. */
const MCC_AMONG_BANDS = [0 => 'nobody', 40 => 'face', 150 => 'known', 350 => 'name', 650 => 'great'];
const MCC_AMONG_LOTS = 960;                     // schema step 512 has the number too
const MCC_AMONG_STREETS = 24;
const MCC_AMONG_BLOCK = 14;                     // people on a block, about
const MCC_AMONG_AWAY = 3 * 86400;               // not seen for this long: nothing is done for them until they are back
const MCC_AMONG_EVERY = 6 * 3600;               // between two times that a player is looked after
const MCC_AMONG_FEW = 1;                        // players a time, and two minutes for each: what is heavy waits for the second. It is enough for 180 who are about; with more, each has a turn less often
const MCC_AMONG_FEE = 2.0;                      // percent of an ordinary day that a resident in trouble can pay for all of it, once a day for one pair of hands
const MCC_AMONG_KEEP = ['memory' => 150 * 86400, 'news' => 45 * 86400, 'hand' => 3 * 86400, 'over' => 120 * 86400];      // what is old is thrown away after this long

/* ---- what the four parts hang on ---- */

$GLOBALS['mcc_among_turns'] ??= [];
$GLOBALS['mcc_among_heavy'] ??= [];

/** Something to do for a player when their time comes round, four times a day while they are about: $do(int $player, int $now): void. $key is the part's. $heavy: it is done a minute after the others, by itself. */
function among_on_turn(string $key, callable $do, bool $heavy = false): void
{
    $GLOBALS['mcc_among_turns'][$key] = $do;
    $heavy && $GLOBALS['mcc_among_heavy'][$key] = true;
}

/* ---- the name ---- */

/** From living_deed(): something a player did, wherever they are. */
function among_deed(int $player, string $deed, int $times = 1): void
{
    among_did($player, $deed, 0, $times);
}

/**
 * A player did something people will talk about. $deed: a line of MCC_AMONG_DEEDS, others are nothing. $city: where, 0 for wherever they are. $about: a company or a street it was
 * about, plain, and never another player: residents say it out loud. It is written down once the page has gone, and forgotten if what it was part of is undone.
 */
function among_did(int $player, string $deed, int $city = 0, int $times = 1, string $about = ''): void
{
    static $told = false;
    if ($player < 1 || $times < 1 || !isset(MCC_AMONG_DEEDS[$deed])) {
        return;
    }
    if (!$told) {
        $told = true;
        register_shutdown_function(fn () => backstage(fn () => among_flush()));
    }
    $was = $GLOBALS['mcc_among_later'][$player][$city][$deed] ?? [0, ''];           // a name that DbPrepared.php puts back when it starts a transaction again
    $GLOBALS['mcc_among_later'][$player][$city][$deed] = [$was[0] + $times, $about !== '' ? $about : $was[1]];
}

/** Write down what was reported: one short transaction for each player and city. */
function among_flush(?int $only = null): void
{
    global $db, $ir;
    $todo = $GLOBALS['mcc_among_later'] ?? [];
    $GLOBALS['mcc_among_later'] = $only === null ? [] : array_diff_key($todo, [$only => 1]);
    $todo = $only === null ? $todo : array_intersect_key($todo, [$only => 1]);
    ksort($todo);
    foreach ($todo as $player => $places) {
        $u = isset($ir['userid'], $ir['user_level']) && (int)$ir['userid'] === $player ? $ir : $db->row('SELECT `location`, `user_level` FROM `users` WHERE `userid` = ?', [$player]);
        if ($u === null || (int)$u['user_level'] === 0) {
            continue;                                                   // gone, or one of the residents
        }
        foreach ($places[0] ?? [] as $deed => [$n, $about]) {
            $was = $places[(int)$u['location']][$deed] ?? [0, ''];
            $places[(int)$u['location']][$deed] = [$was[0] + $n, $about !== '' ? $about : $was[1]];
        }
        unset($places[0]);                                              // on a train nobody sees
        ksort($places);
        $any = false;
        foreach ($places as $city => $deeds) {
            $any = $db->transaction(fn (): bool => among_write($player, $city, $deeds, time())) || $any;
        }
        !$any || among_wake($player);
    }
}

/** What one player did in one city, onto their name there. False when all of it was more than counts in a day. In a transaction. */
function among_write(int $player, int $city, array $deeds, int $now): bool
{
    global $db;
    $db->run("INSERT IGNORE INTO `v4_among_name` (`userid`, `city`, `since`, `at`, `today`) VALUES (?, ?, ?, ?, '')", [$player, $city, $now, $now]);
    $r = $db->row('SELECT * FROM `v4_among_name` WHERE `userid` = ? AND `city` = ? FOR UPDATE', [$player, $city]);
    $today = $r['day'] === date('Y-m-d', $now) ? (json_decode($r['today'], true) ?: []) : [];
    $v = [among_faded((float)$r['trust'], (int)$r['at'], $now), among_faded((float)$r['fear'], (int)$r['at'], $now)];
    $rows = [];
    foreach ($deeds as $deed => [$n, $about]) {
        [$trust, $fear, $most] = MCC_AMONG_DEEDS[$deed];
        $n = min($n, $most - (int)($today[$deed] ?? 0));
        if ($n < 1) {
            continue;
        }
        $today[$deed] = (int)($today[$deed] ?? 0) + $n;
        foreach ([$trust, $fear] as $i => $by) {
            $v[$i] = max(0.0, min((float)MCC_AMONG_TOP, $v[$i] + $by * $n * ($by > 0 ? 1 - $v[$i] / MCC_AMONG_TOP : 1)));
        }
        array_push($rows, $player, $city, $deed, $n, $now, substr($about, 0, 80));
    }
    if (!$rows) {
        return false;
    }
    $db->exec('UPDATE `v4_among_name` SET `trust` = ?, `fear` = ?, `at` = ?, `day` = ?, `today` = ? WHERE `userid` = ? AND `city` = ?', [round($v[0], 3), round($v[1], 3), $now, date('Y-m-d', $now), json_encode($today), $player, $city]);
    $db->run('INSERT INTO `v4_among_deeds` (`userid`, `city`, `deed`, `n`, `at`, `about`) VALUES ' . implode(', ', array_fill(0, intdiv(count($rows), 6), '(?, ?, ?, ?, ?, ?)'))
        . " ON DUPLICATE KEY UPDATE `n` = `n` + VALUES(`n`), `at` = VALUES(`at`), `about` = IF(VALUES(`about`) = '', `about`, VALUES(`about`))", $rows);
    return true;
}

/** What is left now of a figure that was right at $at. */
function among_faded(float $v, int $at, int $now): float
{
    return $v * 0.5 ** (max(0, $now - $at) / (MCC_AMONG_HALF * 86400));
}

/** A name, out of a row's trust, fear and at: ['trust', 'fear' (whole numbers), 'band' (0 to 4), 'key' (of MCC_AMONG_BANDS), 'lean' ('trust', 'fear', 'both', or '' for nobody)]. */
function among_name_read(float $trust, float $fear, int $at, ?int $now = null): array
{
    $now ??= time();
    [$t, $f] = [(int)round(among_faded($trust, $at, $now)), (int)round(among_faded($fear, $at, $now))];
    $band = 0;
    foreach (array_keys(MCC_AMONG_BANDS) as $i => $from) {
        $band = max($t, $f) >= $from ? $i : $band;
    }
    return ['trust' => $t, 'fear' => $f, 'band' => $band, 'key' => array_values(MCC_AMONG_BANDS)[$band], 'lean' => $band === 0 ? '' : ($t >= 1.5 * $f ? 'trust' : ($f >= 1.5 * $t ? 'fear' : 'both'))];
}

/** A player's name in one city, as among_name_read() has it. One query. */
function among_name_of(int $player, int $city): array
{
    global $db;
    $r = $db->row('SELECT `trust`, `fear`, `at` FROM `v4_among_name` WHERE `userid` = ? AND `city` = ?', [$player, $city]);
    return among_name_read((float)($r['trust'] ?? 0), (float)($r['fear'] ?? 0), (int)($r['at'] ?? 0));
}

/** The same for every city they have one in: [city => name + 'since']. One query. */
function among_names(int $player): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT `city`, `trust`, `fear`, `at`, `since` FROM `v4_among_name` WHERE `userid` = ? ORDER BY `city`', [$player]) as $r) {
        $out[(int)$r['city']] = among_name_read((float)$r['trust'], (float)$r['fear'], (int)$r['at']) + ['since' => (int)$r['since']];
    }
    return $out;
}

/** What it is for, the latest first: [['deed', 'n', 'at', 'about'], ...]. $city 0: in every city, with 'city'. One query. */
function among_deeds_of(int $player, int $city = 0, int $most = 40): array
{
    global $db;
    return array_map(fn (array $r): array => ['city' => (int)$r['city'], 'deed' => $r['deed'], 'n' => (int)$r['n'], 'at' => (int)$r['at'], 'about' => $r['about']],
        $db->all('SELECT * FROM `v4_among_deeds` WHERE `userid` = ?' . ($city > 0 ? ' AND `city` = ?' : '') . ' ORDER BY `at` DESC, `city`, `deed` LIMIT ' . max(1, min(500, $most)), $city > 0 ? [$player, $city] : [$player]));
}

/* ---- one pair of hands ---- */

/** Do it while nobody else decides the same: two accounts of one person that press together are counted one after the other. Null when it could not be had. Not from inside a transaction. */
function among_alone(callable $do): mixed
{
    global $db;
    if ((int)$db->value("SELECT GET_LOCK(CONCAT('mcc_among', '_', LEFT(MD5(DATABASE()), 16)), 4)") !== 1) {
        return null;
    }
    try {
        return $do();
    } finally {
        $db->run("DO RELEASE_LOCK(CONCAT('mcc_among', '_', LEFT(MD5(DATABASE()), 16)))");
    }
}

/** Whether this player, or any other account that looks like the same person's (accounts_kin), has had $what today. $what: 'fee', or a word of the part's own, twelve letters at most. */
function among_hand_used(int $player, string $what): bool
{
    global $db;
    $who = array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_among_hand` WHERE `day` = ? AND `what` = ?', [date('Y-m-d'), $what]), 'userid'));
    return in_array($player, $who, true) || ($who && accounts_kin($player, $who) !== []);
}

/** Take $what for today. False when it has been had. Inside among_alone(). */
function among_hand_take(int $player, string $what): bool
{
    global $db;
    return !among_hand_used($player, $what) && $db->exec('INSERT IGNORE INTO `v4_among_hand` (`day`, `what`, `userid`) VALUES (?, ?, ?)', [date('Y-m-d'), $what, $player]) === 1;
}

/* ---- money, from somebody to somebody ---- */

/** What a resident gives a player of this level for seeing a trouble through. */
function among_fee(int $level): int
{
    $sum = ordinary_day($level) * MCC_AMONG_FEE / 100;
    $step = $sum < 1000 ? 5 : ($sum < 10000 ? 50 : 100);
    return max(5, (int)(round($sum / $step) * $step));
}

/** A resident pays a player, out of their own pocket and no more than is in it. Returns what it was. Once a day for one pair of hands is the caller's to see to: among_hand_take($player, 'fee'). */
function among_pays(int $resident, int $player, int $sum): int
{
    global $db;
    return $sum < 1 ? 0 : (int)$db->transaction(function () use ($db, $resident, $player, $sum): int {
        players_lock($resident, $player);
        $sum = min($sum, max(0, (int)$db->value('SELECT `money` FROM `users` WHERE `userid` = ? AND `user_level` = 0', [$resident], 0)));
        return $sum > 0 && resident_pay($resident, -$sum, 'trouble') && wallet_give($player, 'money', $sum) ? $sum : 0;
    });
}

/** A player hands a resident money, having said so on the page. False, and nothing changes, when they do not have it. */
function among_gives(int $player, int $resident, int $sum): bool
{
    global $db;
    return $sum > 0 && $db->attempt(function () use ($db, $player, $resident, $sum): bool {
        players_lock($resident, $player);
        return $db->value('SELECT 1 FROM `users` WHERE `userid` = ? AND `user_level` = 0', [$resident]) !== null && wallet_take($player, 'money', $sum) && resident_pay($resident, $sum, 'helped');
    });
}

/** One resident pays another, no more than is in their pocket. Returns what it was. */
function among_passes(int $from, int $to, int $sum): int
{
    global $db;
    return $sum < 1 ? 0 : (int)$db->transaction(function () use ($db, $from, $to, $sum): int {
        players_lock($from, $to);
        $sum = min($sum, max(0, (int)$db->value('SELECT `money` FROM `users` WHERE `userid` = ? AND `user_level` = 0', [$from], 0)));
        if ($sum < 1 || $db->value('SELECT 1 FROM `users` WHERE `userid` = ? AND `user_level` = 0', [$to]) === null) {
            return 0;
        }
        wallet_take($from, 'money', $sum) && wallet_give($to, 'money', $sum);
        resident_book('between');
        return $sum;
    });
}

/* ---- the residents in it ---- */

/**
 * Who they really are, for words and for deciding: [id => row], only those who are in the game. In a row, besides the columns of `v4_residents`: username, name (plain, without the mark), gender,
 * level, money, location, hospital, jail, jail_reason, gang, gang_name; spouse, sweet, parent, heir, house (ids or 0), spouse_name; rival_name;
 * firm, firm_name, firm_kind, firm_city, post, wage. Names of companies and gangs are as they were typed. One query.
 */
function among_people(array $ids): array
{
    global $db;
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids), fn (int $id): bool => $id > 0)));
    if (!$ids) {
        return [];
    }
    $out = [];
    foreach ($db->all('SELECT `r`.*, `u`.`username`, `u`.`gender`, `u`.`level`, `u`.`money`, `u`.`location`, `u`.`hospital`, `u`.`jail`, `u`.`jail_reason`, `u`.`gang`, `g`.`gangNAME` AS `gang_name`, COALESCE(`l`.`spouse`, 0) AS `spouse`, COALESCE(`l`.`sweet`, 0) AS `sweet`,
            COALESCE(`l`.`parent`, 0) AS `parent`, COALESCE(`l`.`heir`, 0) AS `heir`, COALESCE(`l`.`house`, 0) AS `house`, `m`.`username` AS `spouse_name`, `v`.`username` AS `rival_name`,
            COALESCE(`f`.`id`, 0) AS `firm`, `f`.`name` AS `firm_name`, `f`.`kind` AS `firm_kind`, COALESCE(`f`.`city`, 0) AS `firm_city`, `s`.`post`, COALESCE(`s`.`wage`, `h`.`wage`, 0) AS `wage`
        FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` LEFT JOIN `gangs` AS `g` ON `g`.`gangID` = `u`.`gang` LEFT JOIN `v4_lives` AS `l` ON `l`.`userid` = `r`.`userid`
        LEFT JOIN `users` AS `m` ON `m`.`userid` = `l`.`spouse` LEFT JOIN `users` AS `v` ON `v`.`userid` = `r`.`rival` LEFT JOIN `v4_firm_staff` AS `s` ON `s`.`userid` = `r`.`userid` LEFT JOIN `v4_resident_hands` AS `h` ON `h`.`userid` = `r`.`userid`
        LEFT JOIN `v4_firms` AS `f` ON `f`.`id` = COALESCE(`s`.`firm`, `h`.`firm`) WHERE `r`.`userid` IN (' . implode(', ', $ids) . ')') as $r) {
        foreach (['userid', 'state', 'due', 'starts', 'home', 'lot', 'rival', 'came', 'level', 'money', 'location', 'hospital', 'jail', 'gang', 'spouse', 'sweet', 'parent', 'heir', 'house', 'firm', 'firm_city', 'wage'] as $k) {
            $r[$k] = (int)$r[$k];
        }
        $out[$r['userid']] = $r + ['name' => resident_plain((string)$r['username'])];
    }
    return $out;
}

/** Whether a day's pay in a player's company is one the city would hear of: some of it went to a resident, or to a player who is a stranger to $owner. $paid: [userid => money], $npc: the residents among them, by number. */
function among_wages_real(int $owner, array $paid, array $npc): bool
{
    $paid = array_filter($paid, fn (int|float $n): bool => $n > 0);
    if (array_intersect_key($paid, $npc)) {
        return true;
    }
    foreach (array_keys($paid) as $who) {
        if (nw_strangers($owner, (int)$who)) {
            return true;
        }
    }
    return false;
}

/** Somebody does not leave the city before $until: a player is in the middle of something with them. $why is the part's own word. False when they are not here any more. */
function among_keep(int $resident, int $player, string $why, int $until): bool
{
    global $db;
    return $db->transaction(function () use ($db, $resident, $player, $why, $until): bool {
        if ($db->value('SELECT 1 FROM `v4_residents` WHERE `userid` = ? AND `state` = 1 FOR UPDATE', [$resident]) === null) {
            return false;
        }
        $db->run('INSERT INTO `v4_among_kept` (`resident`, `userid`, `why`, `until`) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE `until` = GREATEST(`until`, VALUES(`until`))', [$resident, $player, $why, $until]);
        return true;
    });
}

/** They may go where they like again, as far as this is concerned. $resident 0: everybody kept for this player and this reason. */
function among_release(int $resident, int $player, string $why): void
{
    global $db;
    $db->exec('DELETE FROM `v4_among_kept` WHERE `userid` = ? AND `why` = ?' . ($resident > 0 ? ' AND `resident` = ?' : ''), $resident > 0 ? [$player, $why, $resident] : [$player, $why]);
}

/**
 * A resident will remember something a player did for them, or did to them, and those closest to them will too: whoever they are married to or seeing, a parent and an heir. $mine and $theirs are plain
 * sentences said to the player's face, $theirs by one of the family ('' when they need not know). $kind: the trouble's. $tone: 1 or -1. $trouble: its number, so that one thing is remembered once.
 * What they think of the player moves with it, for the family half as far. Returns how many will remember.
 */
function among_remember(int $resident, int $player, string $kind, int $tone, string $mine, string $theirs = '', int $trouble = 0, int $by = 3): int
{
    global $db;
    $now = time();
    $who = [$resident => $mine];
    if ($theirs !== '') {
        $l = $db->row('SELECT `spouse`, `sweet`, `parent`, `heir` FROM `v4_lives` WHERE `userid` = ?', [$resident]) ?? [];
        $kin = array_values(array_unique(array_filter(array_map('intval', $l), fn (int $id): bool => $id > 0 && $id !== $resident)));
        foreach ($kin ? $db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 AND `userid` IN (' . implode(', ', $kin) . ') ORDER BY `userid`') : [] as $r) {
            $who[(int)$r['userid']] = $theirs;
        }
    }
    ksort($who);
    foreach ($who as $id => $text) {
        $db->run('INSERT INTO `v4_among_memory` (`resident`, `userid`, `trouble`, `kind`, `about`, `tone`, `text`, `at`) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE `kind` = VALUES(`kind`), `tone` = VALUES(`tone`), `text` = VALUES(`text`), `at` = VALUES(`at`), `told` = 0', [$id, $player, $trouble, $kind, $id === $resident ? 0 : $resident, $tone, substr($text, 0, 255), $now]);
        resident_bond($id, $player, $tone * ($id === $resident ? $by : max(1, intdiv($by, 2))), $id === $resident ? ($tone > 0 ? 'stoodby' : 'letdown') : ($tone > 0 ? 'kinhelp' : 'kinhurt'));
    }
    return count($who);
}

/**
 * What keeps somebody from packing a bag tonight, if player $for asks them to: '' nothing. 'no': something that lasts. Others depend on them where they are (a gang, a company, a post, an office), somebody new was told that they
 * live round the corner, or another player stands behind them (Kingmaker.php). For a while only: 'jail', 'hospital', 'road', or 'busy' when another player has something open with them. One query.
 */
function among_move_bar(int $resident, int $for = 0): string
{
    global $db;
    return (string)$db->value("SELECT CASE
            WHEN `u`.`gang` <> 0 OR EXISTS (SELECT 1 FROM `v4_among_kept` AS `k` WHERE `k`.`resident` = `r`.`userid` AND `k`.`why` = 'first') OR EXISTS (SELECT 1 FROM `v4_king_patrons` AS `p` WHERE `p`.`climber` = `r`.`userid` AND `p`.`userid` <> ?)
                OR EXISTS (SELECT 1 FROM `v4_firms` AS `f` WHERE `f`.`owner` = `r`.`userid` AND `f`.`state` <> 'closed') OR EXISTS (SELECT 1 FROM `v4_firm_staff` AS `s` WHERE `s`.`userid` = `r`.`userid`)
                OR EXISTS (SELECT 1 FROM `v4_hall_terms` AS `ht` WHERE `ht`.`userid` = `r`.`userid` AND `ht`.`closed` = 0) OR EXISTS (SELECT 1 FROM `v4_hall_candidates` AS `hc` WHERE `hc`.`userid` = `r`.`userid` AND `hc`.`settled` = 0) THEN 'no'
            WHEN `u`.`jail` > 0 THEN 'jail' WHEN `u`.`hospital` > 0 THEN 'hospital' WHEN EXISTS (SELECT 1 FROM `v3_travel` AS `t` WHERE `t`.`userid` = `r`.`userid`) THEN 'road'
            WHEN EXISTS (SELECT 1 FROM `v4_among_kept` AS `d` WHERE `d`.`resident` = `r`.`userid` AND `d`.`userid` <> ? AND `d`.`until` > ?) THEN 'busy' ELSE '' END
        FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`userid` = ? AND `r`.`state` = 1", [$for, $for, time(), $resident], 'no');
}

/** Whether they could go this minute. */
function among_may_move(int $resident, int $for = 0): bool
{
    return among_move_bar($resident, $for) === '';
}

/** They live in another city from now on, and are there. A wage in the old one is over. $beside: whose door they move in at, if anybody's. $for: the player who asked it of them. False when they cannot (among_may_move). */
function among_moves(int $resident, int $city, int $beside = 0, int $for = 0): bool
{
    global $db;
    return isset(city_names()[$city]) && $db->attempt(function () use ($db, $resident, $city, $beside, $for): bool {
        players_lock($resident);
        if (!among_may_move($resident, $for)) {
            return false;
        }
        $lot = $beside > 0 ? $db->value('SELECT `lot` FROM `v4_residents` WHERE `userid` = ? AND `state` = 1 AND `home` = ?', [$beside, $city]) : null;
        $db->exec('UPDATE `v4_residents` SET `home` = ?, `flat` = ? WHERE `userid` = ?', [$city, $lot, $resident]);
        $db->exec('UPDATE `users` SET `location` = ? WHERE `userid` = ? AND `user_level` = 0', [$city, $resident]);
        resident_hands_moved($resident);
        return true;
    });
}

/** Two who have married live at one door: $b moves in with $a (life_wed in ResidentLives.php). In a transaction. */
function among_moves_in(int $a, int $b): void
{
    global $db;
    $lot = $db->value('SELECT `lot` FROM `v4_residents` WHERE `userid` = ?', [$a]);
    $lot === null || $db->exec('UPDATE `v4_residents` SET `flat` = ? WHERE `userid` = ?', [(int)$lot, $b]);
}

/** And whoever had moved goes back to a number of their own when it is over (life_part). In a transaction. */
function among_moves_out(int $a, int $b): void
{
    global $db;
    $db->exec('UPDATE `v4_residents` SET `flat` = NULL WHERE `userid` IN (?, ?) AND `flat` IS NOT NULL', [min($a, $b), max($a, $b)]);
}

/* ---- streets and doors ---- */

/** Where a number in a city is: ['street' => 'Tallow Street', 'no' => 14, 'of' => which of the city's streets]. */
function among_address(int $city, int $lot): array
{
    static $w = null;
    $w ??= require dirname(__DIR__) . '/among/streets.php';
    $long = intdiv(MCC_AMONG_LOTS, MCC_AMONG_STREETS);
    $of = intdiv($lot % MCC_AMONG_LOTS, $long);
    $name = $city * 7 + $of;
    return ['street' => $w['names'][$name % count($w['names'])] . ' ' . $w['kinds'][($city * 3 + $of * 5) % count($w['kinds'])], 'no' => $lot % $long + 1, 'of' => $of];
}

/** The numbers a player's block runs over in a city: [lot, wide]. About MCC_AMONG_BLOCK people, on one street where the city is big enough. One query. */
function among_plot(int $player, int $city): array
{
    global $db;
    $n = (int)$db->value('SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 1 AND `home` = ?', [$city], 0);
    $wide = min(MCC_AMONG_LOTS, (int)ceil(MCC_AMONG_LOTS * MCC_AMONG_BLOCK / max(MCC_AMONG_BLOCK, $n)));
    $long = intdiv(MCC_AMONG_LOTS, MCC_AMONG_STREETS);
    $at = crc32("among {$player} {$city}");
    return $wide <= $long ? [$at % MCC_AMONG_STREETS * $long + intdiv($at, MCC_AMONG_STREETS) % ($long - $wide + 1), $wide] : [$at % (MCC_AMONG_LOTS - $wide + 1), $wide];
}

/** What is kept for a player: the row of v4_among_me, its figures as numbers and `seen` as an array. The first time, a block is found for them in the city they are in: that is for our own use, and nobody else is told of it until they have taken it (`taken`, among_block_take()). One query, or four that once. */
function among_me(int $player): array
{
    global $db;
    $ask = fn (): ?array => $db->row('SELECT * FROM `v4_among_me` WHERE `userid` = ?', [$player]);
    $r = $ask();
    if ($r === null || (int)$r['city'] === 0) {
        among_settle($player, max(1, (int)$db->value('SELECT `location` FROM `users` WHERE `userid` = ?', [$player], 1)));
        $r = $ask() ?? [];
    }
    $r += ['userid' => $player, 'next' => 0, 'city' => 1, 'lot' => 0, 'wide' => 1, 'moved' => 0, 'taken' => 0, 'seen' => '', 'at' => 0];
    return ['seen' => living_unpack((string)$r['seen']) ?: []] + array_map('intval', array_diff_key($r, ['seen' => 1]));
}

/** A player's block is in this city from now on. Whom they knew on the last one is forgotten. */
function among_settle(int $player, int $city): void
{
    global $db;
    [$lot, $wide] = among_plot($player, $city);
    $db->run("INSERT INTO `v4_among_me` (`userid`, `next`, `city`, `lot`, `wide`, `moved`, `seen`) VALUES (?, ?, ?, ?, ?, ?, '') ON DUPLICATE KEY UPDATE `city` = VALUES(`city`), `lot` = VALUES(`lot`), `wide` = VALUES(`wide`), `moved` = VALUES(`moved`), `seen` = '', `at` = 0",
        [$player, time(), $city, $lot, $wide, time()]);
}

/** SQL for everybody who lives on this player's block, on `v4_residents` under this alias. $me: among_me(). It has an index of its own, `lives_at`. */
function among_block_sql(array $me, string $r = 'r'): string
{
    return sprintf('`%1$s`.`home` = %2$d AND `%1$s`.`lot` BETWEEN %3$d AND %4$d AND `%1$s`.`state` = 1', $r, $me['city'], $me['lot'], $me['lot'] + $me['wide'] - 1);
}

/* ---- the one step in the residents' minute ---- */

/** This player is about, and is to be looked after: at once, or when their time comes if it is set already. */
function among_wake(int $player): void
{
    global $db;
    $db->run("INSERT INTO `v4_among_me` (`userid`, `next`, `seen`) VALUES (?, ?, '') ON DUPLICATE KEY UPDATE `next` = IF(`next` = 0, VALUES(`next`), `next`)", [$player, time()]);
}

/** Is there anything to do? $m: the residents' marks. 'among_rest' in them is who has the heavy half to come, and until when it is worth doing. */
function among_due(array $m = []): bool
{
    global $db;
    $now = time();
    return ($m['among_rest'][1] ?? 0) > $now || $db->value('SELECT 1 FROM `v4_among_me` WHERE `next` > 0 AND `next` <= ? LIMIT 1', [$now]) !== null || $db->value('SELECT 1 FROM `v4_among_kept` WHERE `until` <= ? LIMIT 1', [$now]) !== null;
}

/** Look after whoever has waited longest, MCC_AMONG_FEW at a time, and once a day throw away what is old. The heavy half of a player's turn is the next round. */
function among_round(array &$m): void
{
    global $db;
    $now = time();
    // each part by itself: one in trouble takes nothing from the others
    $turn = function (int $player, array $parts) use ($now): void {
        foreach ($parts as $do) {
            resident_quietly(fn () => $do($player, $now));
        }
    };
    [$rest, $until] = $m['among_rest'] ?? [0, 0];
    unset($m['among_rest']);
    if ($until > $now) {
        $turn($rest, array_intersect_key($GLOBALS['mcc_among_turns'], $GLOBALS['mcc_among_heavy']));
        return;
    }
    $db->exec('DELETE FROM `v4_among_kept` WHERE `until` <= ? ORDER BY `until` LIMIT 200', [$now]);
    foreach ($db->all('SELECT `m`.`userid`, `u`.`laston` FROM `v4_among_me` AS `m` LEFT JOIN `users` AS `u` ON `u`.`userid` = `m`.`userid` WHERE `m`.`next` > 0 AND `m`.`next` <= ? ORDER BY `m`.`next` LIMIT ' . MCC_AMONG_FEW, [$now]) as $r) {
        $player = (int)$r['userid'];
        $about = (int)$r['laston'] > $now - MCC_AMONG_AWAY;
        $db->exec('UPDATE `v4_among_me` SET `next` = ? WHERE `userid` = ?', [$about ? $now + MCC_AMONG_EVERY + $player % 1800 : 0, $player]);      // before it starts, so that one that goes wrong does not come back every minute
        if ($about) {
            $turn($player, array_diff_key($GLOBALS['mcc_among_turns'], $GLOBALS['mcc_among_heavy']));
            $m['among_rest'] = [$player, $now + 900];
        }
    }
    if (($m['among_tidy'] ?? '') !== date('Y-m-d', $now)) {
        $m['among_tidy'] = date('Y-m-d', $now);
        $db->exec('DELETE FROM `v4_among_memory` WHERE `at` < ? ORDER BY `at` LIMIT 1000', [$now - MCC_AMONG_KEEP['memory']]);
        $db->exec('DELETE FROM `v4_among_news` WHERE `at` < ? ORDER BY `at` LIMIT 1000', [$now - MCC_AMONG_KEEP['news']]);
        $db->exec('DELETE FROM `v4_among_hand` WHERE `day` < ?', [date('Y-m-d', $now - MCC_AMONG_KEEP['hand'])]);
        $db->exec('DELETE FROM `v4_among_trouble` WHERE `ended` BETWEEN 1 AND ? ORDER BY `ended` LIMIT 1000', [$now - MCC_AMONG_KEEP['over']]);
        $db->exec("DELETE FROM `v4_among_doors` WHERE `state` IN ('used', 'gone', 'open') AND `ends` < ? LIMIT 1000", [$now - MCC_AMONG_KEEP['news']]);
    }
}

resident_house_step('among', 60, among_round(...), among_due(...));
resident_on_depart(among_gone(...));
progress_listen(function (int $userid, string $stat, int $added, int $total): void {
    $stat !== 'shifts' || among_did($userid, 'post', 0, $added);
});

/** A resident has left the city. What was open with them is over, and what they remembered stays with them: they may be back. */
function among_gone(int $id): void
{
    global $db;
    $now = time();
    // 'self' is a word under 'gone' in engine/among/trouble.php. Not with JSON_SET(): MySQL would write an accented letter back as one byte, and nobody could read the row again
    foreach ($db->all("SELECT `id`, `facts` FROM `v4_among_trouble` WHERE `resident` = ? AND `state` IN ('offered', 'open') FOR UPDATE", [$id]) as $t) {
        $db->exec("UPDATE `v4_among_trouble` SET `state` = 'gone', `ended` = ?, `facts` = ? WHERE `id` = ?", [$now, living_pack(['why' => 'self'] + (living_unpack((string)$t['facts']) ?? [])), (int)$t['id']]);
    }
    $db->exec("UPDATE `v4_among_trouble` SET `state` = 'gone', `ended` = ? WHERE `other` = ? AND `state` = 'offered'", [$now, $id]);
    $db->exec("UPDATE `v4_among_doors` SET `state` = 'gone' WHERE `resident` = ? AND `state` = 'open'", [$id]);
    $db->exec('DELETE FROM `v4_among_kept` WHERE `resident` = ?', [$id]);
}

/** An account is being removed (staff_users.php): nothing of it is left here. In the same transaction. */
function among_forget(int $player): void
{
    global $db;
    foreach (['name', 'deeds', 'doors', 'trouble', 'memory', 'me', 'kept', 'first', 'news'] as $t) {
        $db->exec("DELETE FROM `v4_among_{$t}` WHERE `userid` = ?", [$player]);
    }
    unset($GLOBALS['mcc_among_later'][$player]);
}

/* ---- what other pages call. Each is one line there ---- */

/** For resident_panel() (ResidentView.php): columns for its own query, where `r` is the resident, so that a profile takes no query more. $me is a number of ours. */
function among_view_sql(int $me): string
{
    return "(SELECT CONCAT_WS(' ', `n`.`trust`, `n`.`fear`, `n`.`at`) FROM `v4_among_name` AS `n` WHERE `n`.`userid` = {$me} AND `n`.`city` = `r`.`home`) AS `a_name`,
        (SELECT GROUP_CONCAT(`d`.`deed` ORDER BY `d`.`at` DESC) FROM `v4_among_deeds` AS `d` WHERE `d`.`userid` = {$me} AND `d`.`city` = `r`.`home`) AS `a_deeds`,
        (SELECT `o`.`kind` FROM `v4_among_doors` AS `o` WHERE `o`.`resident` = `r`.`userid` AND `o`.`userid` = {$me} AND `o`.`state` = 'open' AND `o`.`ends` > UNIX_TIMESTAMP() ORDER BY `o`.`id` DESC LIMIT 1) AS `a_door`,
        (SELECT CONCAT_WS(' ', `q`.`id`, `q`.`state`) FROM `v4_among_trouble` AS `q` WHERE `q`.`resident` = `r`.`userid` AND `q`.`userid` = {$me} AND `q`.`state` IN ('offered', 'open') AND `q`.`ends` > UNIX_TIMESTAMP() ORDER BY `q`.`id` DESC LIMIT 1) AS `a_trouble`,
        (SELECT CONCAT_WS('|', `y`.`tone`, `y`.`at`, `y`.`about`, `y`.`kind`, `y`.`text`) FROM `v4_among_memory` AS `y` WHERE `y`.`resident` = `r`.`userid` AND `y`.`userid` = {$me} ORDER BY `y`.`at` DESC LIMIT 1) AS `a_memory`,
        (SELECT CONCAT_WS(' ', `z`.`city`, `z`.`lot`, `z`.`wide`) FROM `v4_among_me` AS `z` WHERE `z`.`userid` = {$me}) AS `a_block`";
}

/**
 * What those columns say: ['name' => among_name_read() for the resident's city, 'deeds' => what the player has done there, the latest first, 'trouble' => ['id', 'state'] or null, 'memory' => ['tone', 'at', 'about', 'kind', 'text'] or null,
 * 'near' => whether they live on the player's block, 'address' => among_address()]. Without the columns, nothing is known.
 */
function among_view(array $r): array
{
    $n = explode(' ', (string)($r['a_name'] ?? '')) + ['0', '0', '0'];
    $t = explode(' ', (string)($r['a_trouble'] ?? ''));
    $y = explode('|', (string)($r['a_memory'] ?? ''), 5);
    $b = array_map('intval', explode(' ', (string)($r['a_block'] ?? '')) + ['0', '0', '0']);
    $lot = (int)($r['lot'] ?? 0);
    return ['name' => among_name_read((float)$n[0], (float)$n[1], (int)$n[2]), 'deeds' => array_filter(explode(',', (string)($r['a_deeds'] ?? ''))), 'trouble' => count($t) === 2 ? ['id' => (int)$t[0], 'state' => $t[1]] : null,
        'memory' => count($y) === 5 ? ['tone' => (int)$y[0], 'at' => (int)$y[1], 'about' => (int)$y[2], 'kind' => $y[3], 'text' => $y[4]] : null,
        'near' => $b[0] > 0 && $b[0] === (int)$r['home'] && $lot >= $b[1] && $lot < $b[1] + $b[2], 'address' => among_address((int)$r['home'], $lot)];
}

/** What a resident says when a player looks in, from resident_panel(): $line as it was, or the player's name in that city, or what is between them. $line and what comes back are HTML. No query. */
function among_say(array $r, array $me, string $line): string
{
    $view = among_view($r);
    return among_trouble_say($r, $view, $me, among_name_say($r, $view, $me, $line));
}

/** The part of a resident's profile that is ours. No query. */
function among_panel(array $r, array $me): string
{
    $view = among_view($r);
    return among_trouble_panel($r, $view, $me) . among_name_panel($r, $view, $me) . among_block_panel($r, $view, $me);
}

/** For today_mine() (CityToday.php): who is waiting for a word, and whose door is open, as lines of its own form. One query. */
function among_today(int $player, int $now): array
{
    global $db;
    $say = ['open' => ' is waiting to hear from you', 'offered' => ' would like a word with you', 'table' => ' is keeping a table for you', 'tip' => ' has a tip for you', 'job' => ' has spoken for you at work', 'warning' => ' has a warning for you'];
    return array_map(fn (array $t): array => ['c' => (int)$t['city'], 'w' => ['open' => 72, 'offered' => 68, 'warning' => 70][$t['state']] ?? 64, 't' => today_text((string)$t['username']) . $say[$t['state']],
        'h' => $t['id'] > 0 ? "known.php?t={$t['id']}" : "known.php?city={$t['city']}", 'from' => 0, 'until' => $now + 60, 'lv' => 1],
        $db->all("(SELECT `t`.`id`, `t`.`state`, `t`.`city`, `u`.`username` FROM `v4_among_trouble` AS `t` INNER JOIN `users` AS `u` ON `u`.`userid` = `t`.`resident` WHERE `t`.`userid` = ? AND `t`.`state` IN ('offered', 'open') AND `t`.`ends` > ? AND `t`.`due` <= ? ORDER BY `t`.`state` = 'open' DESC, `t`.`id` LIMIT 3)
            UNION ALL (SELECT 0, `d`.`kind`, `d`.`city`, `u`.`username` FROM `v4_among_doors` AS `d` INNER JOIN `users` AS `u` ON `u`.`userid` = `d`.`resident` WHERE `d`.`userid` = ? AND `d`.`state` = 'open' AND `d`.`ends` > ? ORDER BY `d`.`id` DESC LIMIT 3)", [$player, $now, $now, $player, $now]));
}
