<?php
declare(strict_types=1);

/**
 * LMCodes: work going today. Who in this city has a job for this player, and the three kinds of job that send them to a place
 * of the game: the workbench ('make'), the lock-ups ('race') and a house on the street ('house').
 *
 * What a job is, what it pays and how it is handed in are in ResidentLife.php (resident_offer and what follows it). No kind pays
 * more than another: MCC_RESIDENT_JOB_PAY percent of an ordinary day, and what the thing asked for costs to make or to buy.
 */
const MCC_RESIDENT_WORK_ROWS = 3;          // offers on residents.php
const MCC_RESIDENT_WORK_ASKED = 5;         // people asked, to find that many
const MCC_RESIDENT_WORK_MAKE = 6;          // a thing to make costs no more than this many percent of an ordinary day
const MCC_RESIDENT_WORK_LEVELS = [2, 15];  // the home page mentions that somebody has work between these levels
const MCC_RESIDENT_RACE_LEVEL = 4;
/** What is asked for, by the day's number. 'fetch' is a third of them, and is what is asked instead when another kind does not suit the player. */
const MCC_RESIDENT_WORK_KINDS = ['fetch', 'settle', 'make', 'carry', 'fetch', 'race', 'settle', 'fetch', 'house', 'carry', 'fetch', 'make'];

/**
 * SQL: residents who might have work for this player now: ['from', 'where', 'with' => the parameters of both, in that order]. In the player's
 * city, up, on their feet, on good enough terms (`b` is what they think of the player), and nobody whose whereabouts are not told.
 */
function resident_work_sql(array $me): array
{
    $now = time();
    return ['from' => '`users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` LEFT JOIN `v4_resident_bonds` AS `b` ON `b`.`resident` = `r`.`userid` AND `b`.`userid` = ?',
        'where' => resident_up_sql('r', 'u') . ' AND `u`.`location` = ? AND COALESCE(`b`.`standing`, 0) >= -2 AND NOT (' . seek_unseen_sql('u', $now) . ' OR ' . seek_away_sql('u', $now) . ')',
        'with' => [(int)$me['userid'], (int)date('G'), (int)$me['location']]];
}

/**
 * Up to $most residents near this player's level who want something done: their rows, with the job under 'offer'. None for somebody who
 * has a job on or has had today's. Who they are is settled for the day, but for who is up and in the city. Eight queries at most, with the offers.
 */
function resident_work(array $me, int $most = MCC_RESIDENT_WORK_ROWS): array
{
    global $db;
    $w = resident_work_sql($me);
    $out = [];
    $ask = fn (int $from, int $to): array => $db->all("SELECT `r`.*, `u`.`username`, `u`.`level`, `u`.`location`, COALESCE(`b`.`standing`, 0) AS `standing`, `v`.`username` AS `rival_name`, `v`.`level` AS `rival_level`
        FROM {$w['from']} LEFT JOIN `v4_residents` AS `x` ON `x`.`userid` = `r`.`rival` AND `x`.`state` = 1 LEFT JOIN `users` AS `v` ON `v`.`userid` = `x`.`userid`
        WHERE {$w['where']} AND `u`.`user_level` = 0 AND `u`.`level` BETWEEN ? AND ? AND NOT EXISTS (SELECT 1 FROM `v4_resident_jobs` AS `j` WHERE `j`.`userid` = ? AND (`j`.`day` = ? OR (`j`.`state` = 'open' AND `j`.`ends` >= ?)))
        ORDER BY ABS(CAST(`u`.`level` AS SIGNED) - ?), CRC32(CONCAT(`u`.`userid`, ?)), `u`.`userid` LIMIT " . MCC_RESIDENT_WORK_ASKED,
        [...$w['with'], $from, $to, (int)$me['userid'], date('Y-m-d'), time(), (int)$me['level'], date('Y-m-d')]);
    foreach (resident_nearest((int)$me['level'], MCC_RESIDENT_WORK_ASKED, $ask) as $r) {
        $offer = count($out) < $most ? resident_offer($r, $r, $me) : null;
        if ($offer !== null) {
            $out[] = $r + ['offer' => $offer];
        }
    }
    return $out;
}

/**
 * For home_facts(): one number about work, and its parameters. More than 1: a job is on, until then. 1: today's is over. 0: nobody in
 * the city has any. -1: somebody has.
 */
function resident_work_home_sql(array $me): array
{
    $w = resident_work_sql($me);
    $now = time();
    return ["COALESCE((SELECT MAX(IF(`j`.`state` = 'open' AND `j`.`ends` >= ?, `j`.`ends`, 1)) FROM `v4_resident_jobs` AS `j` WHERE `j`.`userid` = ? AND (`j`.`day` = ? OR (`j`.`state` = 'open' AND `j`.`ends` >= ?))),
        -EXISTS (SELECT 1 FROM {$w['from']} WHERE {$w['where']}))", [$now, (int)$me['userid'], date('Y-m-d'), $now, ...$w['with']]];
}

/* ---- what can be asked of this player: each is read once a page, however many residents are asked ---- */

/** What a shop in a city this player can go to has on its shelves, for no more than residents send somebody shopping for. */
function resident_work_goods(int $level): array
{
    return once("resident_work_goods_{$level}", function () use ($level): array {
        global $db;
        return $db->all('SELECT `p`.`item`, `p`.`cost`, `i`.`itmname` FROM `v4_resident_prices` AS `p` INNER JOIN `items` AS `i` ON `i`.`itmid` = `p`.`item` WHERE `i`.`itmbuyable` = 1 AND `p`.`cost` BETWEEN 1 AND ? AND `p`.`item` IN (' . MCC_RESIDENT_WORK_SOLD . ') ORDER BY `p`.`cost` DESC, `p`.`item` LIMIT 25', [40 + $level * 60, $level]);
    });
}

/** Every item sold in a city that takes a player of this level (the ?). */
const MCC_RESIDENT_WORK_SOLD = 'SELECT `k`.`sitemITEMID` FROM `shopitems` AS `k` INNER JOIN `shops` AS `s` ON `s`.`shopID` = `k`.`sitemSHOP` INNER JOIN `cities` AS `c` ON `c`.`cityid` = `s`.`shopLOCATION` WHERE `c`.`cityminlevel` <= ?';

/**
 * Things this player could make at the workbench: one comes out, every part is in a shop they can go to, and `making` is what the parts and the
 * bench cost. Nothing that a shop has for less than that, or the pay for making it would be more than its price.
 */
function resident_work_makes(int $level): array
{
    return once("resident_work_makes_{$level}", function () use ($level): array {
        global $db;
        return $db->all('SELECT `r`.`id`, `r`.`result_item` AS `item`, `i`.`itmname`, `r`.`cost` + SUM(`p`.`qty` * `q`.`itmbuyprice`) AS `making`
            FROM `v3_recipes` AS `r` INNER JOIN `items` AS `i` ON `i`.`itmid` = `r`.`result_item` INNER JOIN `v3_recipe_parts` AS `p` ON `p`.`recipe` = `r`.`id` LEFT JOIN `items` AS `q` ON `q`.`itmid` = `p`.`item`
            WHERE `r`.`enabled` = 1 AND `r`.`result_qty` = 1 AND `r`.`min_level` <= ?
            GROUP BY `r`.`id`, `r`.`result_item`, `r`.`cost`, `i`.`itmname`, `i`.`itmbuyable`, `i`.`itmbuyprice`
            HAVING SUM(CASE WHEN `q`.`itmbuyable` = 1 AND `q`.`itmbuyprice` > 0 AND `q`.`itmid` IN (' . MCC_RESIDENT_WORK_SOLD . ') THEN 1 ELSE 0 END) = COUNT(*) AND `making` BETWEEN 1 AND ? AND (`i`.`itmbuyable` = 0 OR `i`.`itmbuyprice` <= 0 OR `i`.`itmbuyprice` >= `making`)
            ORDER BY `making` DESC, `r`.`id` LIMIT 12', [$level, $level, (int)floor(phone_day($level) * MCC_RESIDENT_WORK_MAKE / 100)]);
    });
}

/** The cities that take a player of this level. */
function resident_work_cities(int $level): array
{
    return once("resident_work_cities_{$level}", function () use ($level): array {
        global $db;
        return $db->all('SELECT `cityid`, `cityname` FROM `cities` WHERE `cityminlevel` <= ? ORDER BY `cityid`', [$level]);
    });
}

/** What this player could be sent to do tonight: ['race' => has a car that would start and a course left to run, 'house' => could go out to a house]. */
function resident_work_can(int $player, int $level): array
{
    return once("resident_work_can_{$player}_{$level}", function () use ($player, $level): array {
        global $db;
        $r = $db->row('SELECT EXISTS (SELECT 1 FROM `v4_motor_cars` WHERE `userid` = ? AND `duel` = 0 AND `cond` >= ?) AS `car`, (SELECT COUNT(*) FROM `v4_motor_races` WHERE `userid` = ? AND `day` = ?) AS `raced`, COALESCE((SELECT `last` FROM `v4_prowl` WHERE `userid` = ?), 0) AS `last`',
            [$player, MCC_MOTORS_MIN_COND, $player, date('Y-m-d'), $player]);
        return ['race' => $level >= MCC_RESIDENT_RACE_LEVEL && (int)$r['car'] === 1 && (int)$r['raced'] < count(motors_courses()), 'house' => $level >= MCC_PROWL_LEVEL && prowl_rest(['last' => (int)$r['last']], time()) === 0];
    });
}

/** Whether a race was run, or a house done and got away from, since the job was taken. A night begun before it does not count. */
function resident_work_done(array $j): bool
{
    global $db;
    return $db->value($j['kind'] === 'race' ? 'SELECT 1 FROM `v4_motor_races` WHERE `userid` = ? AND `at` >= ? LIMIT 1'
        : "SELECT 1 FROM `v4_prowl_jobs` WHERE `userid` = ? AND `at` >= ? AND `ended` > 0 AND `state` IN ('clear', 'seen') LIMIT 1", [(int)$j['userid'], (int)$j['taken']]) !== null;
}

/** The section on residents.php: who has work, what it is and what it pays. '' when nobody has. */
function resident_work_html(array $work, string $token): string
{
    if (!$work) {
        return '';
    }
    $out = "<section class='rs-work' id='work'><h4>Work going today</h4><p class='quiet'>One job a day, whoever it is for. You have " . MCC_RESIDENT_JOB_HOURS . ' hours to do it.</p><ul>';
    foreach ($work as $r) {
        $o = $r['offer'];
        $out .= '<li>' . art_face_img((int)$r['userid'], 48) . "<div><a href='viewuser.php?u={$r['userid']}'>" . e((string)$r['username']) . "</a><small>Level {$r['level']}</small><p>" . resident_offer_text($o) . '</p></div>'
            . play_form('residents.php', 'residents', '<button>Take it, for ' . money_formatter($o['pay']) . '</button>', ['do' => 'take', 'who' => (int)$r['userid'], 'job' => $o['is']], '', $token) . '</li>';
    }
    return $out . '</ul></section>';
}
