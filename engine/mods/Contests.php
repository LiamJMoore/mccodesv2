<?php
declare(strict_types=1);

/**
 * Contests: for a set time, one of the counters in engine/Progress.php is a race. Who pulls off the most heists this
 * weekend? Staff set one up on staff_contests.php; players follow it on contests.php.
 *
 *   - Prizes are put aside when the contest is made and cannot be changed after that, by anybody. Calling a contest
 *     off is the only way out, and everybody can see that it happened.
 *   - Only what is done between the start and the end counts. Whoever got to a score first is ahead of whoever
 *     equals it later: the moment is kept in milliseconds.
 *   - Staff cannot win. Anybody who holds a staff role at any point while scoring is out of that contest for good, and
 *     so is whoever set it up.
 *   - It is settled by the first page anybody opens after the end, once (contest_tick, called from engine/boot.php).
 *
 * The contests that are on are kept in one setting, which every page has already read, so a page asks the database
 * nothing while there is no contest, and an action that scores in one costs a single statement.
 *
 * THREE KINDS. 'one': one board for everybody. 'band': a board for each band of levels (MCC_CONTEST_BANDS), each with the same prizes; a
 * player stays in the band they were in when they first scored. 'gang': gang against gang. What the best MCC_CONTEST_FIVE of a gang have
 * scored for it counts, so a small gang is not beaten by a crowd; somebody who changes gang leaves what they scored behind, and scores for
 * nobody else; and the prize goes into the gang's vault. A gang whose president is on the staff is not placed.
 *
 * THE MARK, in any kind: a score that pays everybody who reaches it, there and then, until so many have been paid. One person has it once,
 * whatever number of accounts they play from the same browser. All of it together stays within what ONE prize may hold, and so do the same
 * place's prizes in all the bands together, so that no kind of contest costs more than the staff form has always allowed.
 *
 * Prizes are new money. For scale, a day of missions at level 20 pays $66,000; the limits below stop a slip
 * of the finger, not a decision.
 */
const MCC_CONTEST_PLACES = 3;
const MCC_CONTEST_MAX_MONEY = 5000000;     // in one prize
const MCC_CONTEST_MAX_CRYSTALS = 1000;
const MCC_CONTEST_MAX_QTY = 50;
const MCC_CONTEST_AT_ONCE = 3;             // running or to come
const MCC_CONTEST_SHORTEST = 1800;         // seconds
const MCC_CONTEST_LONGEST = 31 * 86400;
const MCC_CONTEST_AHEAD = 60 * 86400;      // how far off a start may be
const MCC_CONTEST_GRACE = 5;               // seconds after the end before it is settled, for what was under way
const MCC_CONTEST_BOARD = 10;
const MCC_CONTEST_NEVER = '4000000000';
const MCC_CONTEST_KINDS = ['one' => 'Everybody on one board', 'band' => 'A board for each band of levels', 'gang' => 'Gang against gang'];
/** band => [from, to] a level. Never change what a number means while a contest runs. */
const MCC_CONTEST_BANDS = [1 => [1, 9], 2 => [10, 24], 3 => [25, 49], 4 => [50, 0]];
const MCC_CONTEST_FIVE = 5;                // of a gang, whose scores count
const MCC_CONTEST_MARK_CAP = 200;          // the most that a mark can pay
const MCC_CONTEST_DAYS = [12 => 'Twelve hours', 24 => 'A day', 48 => 'Two days', 72 => 'Three days', 120 => 'Five days', 168 => 'A week', 336 => 'Two weeks'];
/**
 * Contests that are ready to run: name, the line about it, what is counted, kind, hours, [money, gold] for each place, the mark, what it
 * pays, and how many it pays. A day at level 20 brings in about $87,000 and at level 5 about $14,000 (tools/dev/economy.php).
 */
const MCC_CONTEST_READY = [
    'bread' => ['name' => 'Bread and butter', 'words' => 'Nothing clever. Whoever does the most of what we all do.', 'stat' => 'crimes', 'kind' => 'one', 'hours' => 48, 'prizes' => [[50000, 10], [25000, 5], [10000, 0]], 'mark' => 30, 'gives' => [3000, 0], 'cap' => 60],
    'ladders' => ['name' => 'Four ladders', 'words' => 'You climb against people your own size.', 'stat' => 'fights_won', 'kind' => 'band', 'hours' => 72, 'prizes' => [[40000, 8], [20000, 4], [10000, 0]], 'mark' => 8, 'gives' => [3000, 0], 'cap' => 60],
    'house' => ['name' => 'House against house', 'words' => 'The five who do the most count for their gang. Choose who sleeps.', 'stat' => 'crimes', 'kind' => 'gang', 'hours' => 120, 'prizes' => [[400000, 40], [200000, 20], [100000, 10]], 'mark' => 60, 'gives' => [4000, 0], 'cap' => 60],
    'corners' => ['name' => 'The long walk', 'words' => 'Go out, and see who is under the lamp.', 'stat' => 'encounters', 'kind' => 'band', 'hours' => 72, 'prizes' => [[30000, 6], [15000, 3], [8000, 0]], 'mark' => 12, 'gives' => [2500, 0], 'cap' => 80],
    'iron' => ['name' => 'Iron week', 'words' => 'The gym opens early and shuts late.', 'stat' => 'gym', 'kind' => 'band', 'hours' => 168, 'prizes' => [[50000, 10], [25000, 5], [10000, 0]], 'mark' => 150, 'gives' => [4000, 0], 'cap' => 60],
    'errand' => ['name' => 'Odd jobs', 'words' => 'Finish what is on your list, and then the next one.', 'stat' => 'missions', 'kind' => 'one', 'hours' => 168, 'prizes' => [[60000, 12], [30000, 6], [15000, 3]], 'mark' => 10, 'gives' => [5000, 1], 'cap' => 60],
    'wanted' => ['name' => 'Dead or alive', 'words' => 'The Most Wanted will not hurt themselves.', 'stat' => 'boss_damage', 'kind' => 'gang', 'hours' => 72, 'prizes' => [[300000, 30], [150000, 15], [75000, 8]], 'mark' => 0, 'gives' => [0, 0], 'cap' => 0],
    'vault' => ['name' => 'One good night', 'words' => 'Twelve hours. Bring people you trust.', 'stat' => 'heists', 'kind' => 'one', 'hours' => 12, 'prizes' => [[60000, 12], [30000, 6], [15000, 3]], 'mark' => 1, 'gives' => [4000, 0], 'cap' => 50],
];
/** stat => [one, many, where it is done]. A counter that is not here can still be used, under its own name. */
const MCC_CONTEST_WORDS = [
    'crimes' => ['crime', 'crimes', 'criminal.php'], 'crime_money' => ['$', '$', 'criminal.php'], 'gym' => ['session', 'sessions', 'gym.php'], 'shop_buy' => ['item', 'items', 'shops.php'],
    'fights_won' => ['fight', 'fights', 'userlist.php'], 'level' => ['level', 'levels', 'criminal.php'], 'missions' => ['mission', 'missions', 'missions.php'], 'bounties' => ['bounty', 'bounties', 'bounties.php'],
    'crafted' => ['item', 'items', 'craft.php'], 'trade_profit' => ['$', '$', 'trade.php'], 'heists' => ['heist', 'heists', 'heist.php'], 'heist_money' => ['$', '$', 'heist.php'],
    'boss_damage' => ['damage', 'damage', 'wanted.php'], 'bosses' => ['target', 'targets', 'wanted.php'], 'cars_stolen' => ['car', 'cars', 'motors.php'], 'races_won' => ['race', 'races', 'motors.php'],
    'encounters' => ['encounter', 'encounters', 'streets.php'], 'runs' => ['run', 'runs', 'trade.php'], 'prowls' => ['house', 'houses', 'prowl.php'], 'chases' => ['chase', 'chases', 'criminal.php'],
    'barrels' => ['barrel', 'barrels', 'still.php'], 'errands' => ['errand', 'errands', 'outfit.php'], 'relics' => ['relic', 'relics', 'under.php'], 'cases' => ['case', 'cases', 'cases.php'], 'courses' => ['course', 'courses', 'education.php'],
];
/** Counters that make a poor contest, and why: staff are told, and may still choose them. */
const MCC_CONTEST_POOR = ['chat' => 'rewards talking for the sake of it', 'daily' => 'once a day at most', 'streak' => 'cannot be hurried', 'votes_cast' => 'one a week at most', 'shop_buy' => 'can be bought by the thousand', 'crafted' => 'can be made by the hundred', 'story' => 'old players have finished it'];

/** What a score is, in words: "14 heists", "$2,000". Plain text. */
function contest_score(string $stat, int $score): string
{
    [$one, $many] = MCC_CONTEST_WORDS[$stat] ?? ['point', 'points'];
    return $one === '$' ? '$' . number_format($score) : number_format($score) . ' ' . ($score === 1 ? $one : $many);
}

/** Which band of levels a level is in. */
function contest_band(int $level): int
{
    foreach (array_reverse(MCC_CONTEST_BANDS, true) as $band => [$from]) {
        if ($level >= $from) {
            return $band;
        }
    }
    return 1;
}

function contest_band_name(int $band): string
{
    [$from, $to] = MCC_CONTEST_BANDS[$band];
    return $to > 0 ? "Levels {$from} to {$to}" : "Level {$from} and up";
}

/** The contests in the setting every page has read: [[id, stat, starts, ends, kind, mark], ...]. */
function contest_kept(): array
{
    global $set;
    static $from = null, $list = [];
    $now = (string)($set['engine_contests'] ?? '');
    if ($now !== $from) {
        $from = $now;
        $list = array_map(fn (string $c): array => (function (array $p): array {
            return [(int)$p[0], (string)($p[1] ?? ''), (int)($p[2] ?? 0), (int)($p[3] ?? 0), (string)($p[4] ?? 'one'), (int)($p[5] ?? 0)];
        })(explode(':', $c)), array_filter(explode(',', $now)));
    }
    return $list;
}

/** Listens to every counter (engine/Progress.php). */
function contest_count(int $userid, string $stat, int $added, int $total): void
{
    global $db;
    foreach (contest_kept() as [$id, $what, $starts, $ends, $kind, $mark]) {
        $ms = (int)(microtime(true) * 1000);
        if ($what !== $stat || $ms < $starts * 1000 || $ms >= $ends * 1000) {
            continue;
        }
        // a high-water counter met for the first time jumps from nothing to the player's level: that is one step, not twelve
        $points = in_array($stat, ['level', 'streak'], true) && $added === $total ? 1 : $added;
        if ($kind !== 'one') {
            // the band and the gang are those of the first time they score. What is scored after a change of gang is their own, and no gang's
            $bands = '';
            foreach (array_reverse(MCC_CONTEST_BANDS, true) as $band => [$from]) {
                $bands .= " WHEN `u`.`level` >= {$from} THEN {$band}";
            }
            $db->run("INSERT INTO `v4_contest_scores` (`contest`, `userid`, `score`, `reached`, `barred`, `band`, `gang`, `given`)
                SELECT ?, ?, ?, ?, EXISTS(SELECT 1 FROM `users_roles` WHERE `userid` = ? AND `staff_role` > 0), CASE{$bands} ELSE 1 END, `u`.`gang`, IF(`u`.`gang` > 0, ?, 0) FROM `users` AS `u` WHERE `u`.`userid` = ?
                ON DUPLICATE KEY UPDATE `score` = `score` + VALUES(`score`), `given` = `given` + IF(`v4_contest_scores`.`gang` IN (0, VALUES(`gang`)), VALUES(`given`), 0), `gang` = IF(`v4_contest_scores`.`gang` = 0, VALUES(`gang`), `v4_contest_scores`.`gang`),
                `reached` = VALUES(`reached`), `barred` = GREATEST(`barred`, VALUES(`barred`))", [$id, $userid, $points, $ms, $userid, $points, $userid]);
            if ($mark > 0) {
                contest_mark($id, $userid, $mark);
            }
            continue;
        }
        $db->run('INSERT INTO `v4_contest_scores` (`contest`, `userid`, `score`, `reached`, `barred`) SELECT ?, ?, ?, ?, EXISTS(SELECT 1 FROM `users_roles` WHERE `userid` = ? AND `staff_role` > 0)
            ON DUPLICATE KEY UPDATE `score` = `score` + VALUES(`score`), `reached` = VALUES(`reached`), `barred` = GREATEST(`barred`, VALUES(`barred`))', [$id, $userid, $points, $ms, $userid]);
        if ($mark > 0) {
            contest_mark($id, $userid, $mark);
        }
    }
}

/**
 * Pay somebody who has reached the mark, if there is any left. True if this call paid them. The player's row is locked before the
 * contest's, as everywhere, and the contest's row keeps the count: the last one is given once, whoever asks at the same moment.
 */
function contest_mark(int $id, int $userid, int $mark, ?int $now = null): bool
{
    global $db;
    $now ??= time();
    $me = $db->row('SELECT `s`.`score`, `s`.`marked`, `s`.`barred`, `c`.`mark_cap` - `c`.`mark_paid` AS `left` FROM `v4_contest_scores` AS `s` INNER JOIN `v4_contests` AS `c` ON `c`.`id` = `s`.`contest` WHERE `s`.`contest` = ? AND `s`.`userid` = ?', [$id, $userid]);        // no locks for those who cannot have it
    if ($me === null || (int)$me['score'] < $mark || (int)$me['marked'] > 0 || (int)$me['barred'] > 0 || (int)$me['left'] <= 0) {
        return false;
    }
    return $db->attempt(function () use ($db, $id, $userid, $now): bool {
        players_lock($userid);
        $c = $db->row("SELECT * FROM `v4_contests` WHERE `id` = ? AND `status` = 'open' AND `mark` > 0 AND `mark_paid` < `mark_cap` FOR UPDATE", [$id]);
        if ($c === null || $db->value('SELECT 1 FROM `v4_contest_scores` AS `s` INNER JOIN `v4_contests` AS `c` ON `c`.`id` = `s`.`contest` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` WHERE ' . contest_fair() . ' AND `s`.`userid` = ? AND `s`.`score` >= `c`.`mark`', [$id, $userid]) === null) {
            return false;
        }
        $others = array_map('intval', array_column($db->all('SELECT DISTINCT `b`.`userid` FROM `v4_marks` AS `a` INNER JOIN `v4_marks` AS `b` ON `b`.`mark` = `a`.`mark` AND `b`.`userid` <> `a`.`userid` WHERE `a`.`userid` = ?', [$userid]), 'userid'));
        // read with a lock, so that it is what is true now: the page this is a part of may have begun its reading before the other one was paid
        foreach ($others ? $db->all('SELECT `userid` FROM `v4_contest_scores` WHERE `contest` = ? AND `marked` > 0 AND `userid` IN (' . implode(', ', $others) . ') LOCK IN SHARE MODE', [$id]) : [] as $r) {
            if (!household_same([$userid, (int)$r['userid']])) {
                return false;                      // another account from the same browser has had it, and staff have not said they are two people
            }
        }
        if ($db->exec('UPDATE `v4_contest_scores` SET `marked` = ? WHERE `contest` = ? AND `userid` = ? AND `marked` = 0', [$now, $id, $userid]) !== 1) {
            return false;
        }
        $db->exec('UPDATE `v4_contests` SET `mark_paid` = `mark_paid` + 1 WHERE `id` = ?', [$id]);
        $c = contest_open_up($c);
        contest_pay($userid, $c['mark_prize'], 'the mark in ' . $c['name'], $now);
        event_add($userid, 'You got to ' . e(contest_score($c['stat'], (int)$c['mark'])) . ' in ' . e($c['name']) . ' and have been paid ' . e(contest_prize($c['mark_prize'])) . ". <a href='contests.php'>The board</a>");
        return true;
    });
}

/** Put a prize in somebody's hands, with a line in the ledger that says what for. Inside a transaction. */
function contest_pay(int $who, array $p, string $note, int $now): void
{
    global $db;
    $money = $p['money'];
    if ($p['item'] > 0) {
        if ($db->value('SELECT `itmid` FROM `items` WHERE `itmid` = ?', [$p['item']]) !== null) {
            item_add($who, $p['item'], $p['qty']);
        } else {
            $money += $p['worth'] * $p['qty'];
        }
    }
    // one statement, and the ledger says what it was for: the page this runs on has nothing to do with it
    $db->exec('UPDATE `users` SET `money` = `money` + ?, `crystals` = `crystals` + ? WHERE `userid` = ?', [$money, $p['crystals'], $who]);
    foreach (['money' => $money, 'crystals' => $p['crystals']] as $wallet => $n) {
        if ($n > 0) {
            $db->insert('v3_ledger', ['userid' => $who, 'wallet' => $wallet, 'delta' => $n, 'at' => $now, 'page' => 'contests.php', 'note' => substr($note, 0, 80)]);
        }
    }
}

/** Who may be placed: not staff, now or while they scored; not whoever set it up; not anybody locked up by staff. */
const MCC_CONTEST_FAIR = '`s`.`contest` = ? AND `s`.`barred` = 0 AND `s`.`score` > 0 AND `s`.`userid` <> `c`.`made_by` AND `u`.`user_level` > 0 AND `u`.`fedjail` = 0
    AND NOT EXISTS (SELECT 1 FROM `users_roles` AS `ur` WHERE `ur`.`userid` = `s`.`userid` AND `ur`.`staff_role` > 0)';

/** The same, and none of the Twelve (Cast.php): a prize a player could have had is not for them. */
function contest_fair(): string
{
    return MCC_CONTEST_FAIR . cast_not_sql('`s`.`userid`');
}

/** The leaders: userid, username, level, score, reached. With $band, those of one band of levels. */
function contest_board(int $id, int $limit = MCC_CONTEST_BOARD, int $band = 0): array
{
    global $db;
    return $db->all('SELECT `s`.`userid`, `s`.`score`, `s`.`reached`, `u`.`username`, `u`.`level` FROM `v4_contest_scores` AS `s` INNER JOIN `v4_contests` AS `c` ON `c`.`id` = `s`.`contest` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid`
        WHERE ' . contest_fair() . ($band > 0 ? " AND `s`.`band` = {$band}" : '') . ' ORDER BY `s`.`score` DESC, `s`.`reached`, `s`.`userid` LIMIT ?', [$id, $limit]);
}

/** The first few of every band: band => rows as in contest_board(). One query. */
function contest_bands(int $id, int $limit = 1): array
{
    global $db;
    $out = array_fill_keys(array_keys(MCC_CONTEST_BANDS), []);
    foreach ($db->all('SELECT * FROM (SELECT `s`.`band`, `s`.`userid`, `s`.`score`, `s`.`reached`, `u`.`username`, `u`.`level`, ROW_NUMBER() OVER (PARTITION BY `s`.`band` ORDER BY `s`.`score` DESC, `s`.`reached`, `s`.`userid`) AS `nth`
        FROM `v4_contest_scores` AS `s` INNER JOIN `v4_contests` AS `c` ON `c`.`id` = `s`.`contest` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` WHERE ' . contest_fair() . ') AS `x` WHERE `nth` <= ? ORDER BY `band`, `nth`', [$id, $limit]) as $r) {
        $out[(int)$r['band']][] = $r;
    }
    return $out;
}

/** The gangs, first to last: gang, name, score (what its best five have given), n (how many of the five there are), reached, best (who gave the most). */
function contest_gangs(int $id, int $limit = 200): array
{
    global $db;
    return $db->all('SELECT `x`.`gang`, `g`.`gangNAME` AS `name`, SUM(`x`.`given`) AS `score`, MAX(`x`.`reached`) AS `reached`, COUNT(*) AS `n`, MAX(IF(`x`.`nth` = 1, `x`.`userid`, 0)) AS `best`, MAX(`ge`.`emblem`) AS `emblem` FROM (
            SELECT `s`.`gang`, `s`.`userid`, `s`.`given`, `s`.`reached`, ROW_NUMBER() OVER (PARTITION BY `s`.`gang` ORDER BY `s`.`given` DESC, `s`.`reached`, `s`.`userid`) AS `nth`
            FROM `v4_contest_scores` AS `s` INNER JOIN `v4_contests` AS `c` ON `c`.`id` = `s`.`contest` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` WHERE ' . contest_fair() . ' AND `s`.`gang` > 0 AND `s`.`given` > 0) AS `x`
        INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang` LEFT JOIN `v4_gang` AS `ge` ON `ge`.`gang` = `x`.`gang` WHERE `x`.`nth` <= ' . MCC_CONTEST_FIVE . ' AND NOT EXISTS (SELECT 1 FROM `users_roles` AS `gr` WHERE `gr`.`userid` = `g`.`gangPRESIDENT` AND `gr`.`staff_role` > 0)
        GROUP BY `x`.`gang`, `g`.`gangNAME` ORDER BY `score` DESC, `reached`, `x`.`gang` LIMIT ?', [$id, $limit]);
}

/** One player's own line: ['score', 'place' (0 if they cannot be placed; in a contest of bands, in their own), 'band', 'gang', 'given', 'marked'], or null when they have not scored. */
function contest_mine(int $id, int $userid): ?array
{
    global $db;
    $me = $db->row('SELECT `me`.`score`, `me`.`reached`, `me`.`band`, `me`.`gang`, `me`.`given`, `me`.`marked`, EXISTS (SELECT 1 FROM `v4_contest_scores` AS `s` INNER JOIN `v4_contests` AS `c` ON `c`.`id` = `s`.`contest` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid`
        WHERE ' . contest_fair() . ' AND `s`.`userid` = `me`.`userid`) AS `fair` FROM `v4_contest_scores` AS `me` WHERE `me`.`contest` = ? AND `me`.`userid` = ?', [$id, $id, $userid]);
    if ($me === null) {
        return null;
    }
    $ahead = (int)$me['fair'] === 0 ? -1 : (int)$db->value('SELECT COUNT(*) FROM `v4_contest_scores` AS `s` INNER JOIN `v4_contests` AS `c` ON `c`.`id` = `s`.`contest` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid`
        WHERE ' . contest_fair() . ((int)$me['band'] > 0 ? ' AND `s`.`band` = ' . (int)$me['band'] : '') . ' AND (`s`.`score`, -`s`.`reached`, -`s`.`userid`) > (?, ?, ?)', [$id, (int)$me['score'], -(int)$me['reached'], -$userid]);
    return ['score' => (int)$me['score'], 'place' => $ahead + 1, 'band' => (int)$me['band'], 'gang' => (int)$me['gang'], 'given' => (int)$me['given'], 'marked' => (int)$me['marked']];
}

/** Contests with their prizes unpacked. */
function contest_list(string $status, int $limit = 20): array
{
    global $db;
    return array_map('contest_open_up', $db->all('SELECT * FROM `v4_contests` WHERE `status` = ? ORDER BY ' . ($status === 'open' ? '`ends`' : '`closed_at` DESC, `id` DESC') . ' LIMIT ?', [$status, $limit]));
}

function contest_open_up(array $c): array
{
    $c['prizes'] = json_decode((string)$c['prizes'], true) ?: [];
    if (isset($c['mark_prize'])) {
        $c['mark_prize'] = json_decode((string)$c['mark_prize'], true) ?: [];
    }
    return $c;
}

/** A prize in words: "$50,000, 20 gold and 2 x Crowbar". Plain text. */
function contest_prize(array $p): string
{
    $out = [];
    if ($p['money'] > 0) {
        $out[] = '$' . number_format($p['money']);
    }
    if ($p['crystals'] > 0) {
        $out[] = number_format($p['crystals']) . ' gold';
    }
    if ($p['item'] > 0) {
        $out[] = ($p['qty'] > 1 ? "{$p['qty']} x " : '') . typed_back($p['name']);
    }
    $last = array_pop($out);
    return $out ? implode(', ', $out) . ' and ' . $last : (string)$last;
}

/** Contests are made, called off and settled one at a time. Null if the lock is not free. */
function contest_alone(callable $work): mixed
{
    global $db;
    if ((int)$db->value("SELECT GET_LOCK(CONCAT('mcc_contests', '_', LEFT(MD5(DATABASE()), 16)), 10)") !== 1) {
        return null;
    }
    try {
        return $work();
    } finally {
        $db->run("SELECT RELEASE_LOCK(CONCAT('mcc_contests', '_', LEFT(MD5(DATABASE()), 16)))");
    }
}

/** Write down which contests are on or to come, and when something next has to happen. */
function contest_keep(): void
{
    global $db, $set;
    $list = [];
    $due  = (int)MCC_CONTEST_NEVER;
    foreach ($db->all("SELECT `id`, `stat`, `starts`, `ends`, `said`, `kind`, `mark` FROM `v4_contests` WHERE `status` = 'open' ORDER BY `id`") as $c) {
        $list[] = "{$c['id']}:{$c['stat']}:{$c['starts']}:{$c['ends']}" . ($c['kind'] !== 'one' || (int)$c['mark'] > 0 ? ":{$c['kind']}:{$c['mark']}" : '');
        $due    = min($due, (int)$c['said'] ? (int)$c['ends'] + MCC_CONTEST_GRACE : (int)$c['starts']);
    }
    foreach (['engine_contests' => implode(',', $list), 'engine_contest_due' => (string)$due] as $name => $value) {
        $db->exec('UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = ?', [$value, $name]);
        $set[$name] = $value;
    }
}

/** A prize as it is kept, from what a form asked for: the array, null when there is nothing in it, or why not. */
function contest_hold(array $asked): array|string|null
{
    global $db;
    $p = array_map('intval', $asked + ['money' => 0, 'crystals' => 0, 'item' => 0, 'qty' => 0]);
    if ($p['money'] < 0 || $p['money'] > MCC_CONTEST_MAX_MONEY || $p['crystals'] < 0 || $p['crystals'] > MCC_CONTEST_MAX_CRYSTALS) {
        return 'One prize holds at most $' . number_format(MCC_CONTEST_MAX_MONEY) . ' and ' . number_format(MCC_CONTEST_MAX_CRYSTALS) . ' gold.';
    }
    $item = null;
    if ($p['item'] > 0) {
        $item = $db->row('SELECT `itmname`, `itmbuyprice`, `itmsellprice` FROM `items` WHERE `itmid` = ?', [$p['item']]);
        if ($item === null || $p['qty'] < 1 || $p['qty'] > MCC_CONTEST_MAX_QTY) {
            return 'Choose an item that exists, and 1 to ' . MCC_CONTEST_MAX_QTY . ' of it.';
        }
    }
    // the item's name and price are kept too: if it is ever deleted from the game, the winner gets its price
    return $p['money'] + $p['crystals'] + $p['item'] === 0 ? null : ['money' => $p['money'], 'crystals' => $p['crystals'], 'item' => $p['item'] > 0 ? $p['item'] : 0, 'qty' => $p['item'] > 0 ? $p['qty'] : 0,
        'name' => $item === null ? '' : typed_keep((string)$item['itmname']), 'worth' => $item === null ? 0 : max((int)$item['itmbuyprice'], (int)$item['itmsellprice'])];
}

/** Whether so many of one prize together are more than one prize may hold. */
function contest_too_much(array $p, int $times): bool
{
    return $p['money'] * $times > MCC_CONTEST_MAX_MONEY || $p['crystals'] * $times > MCC_CONTEST_MAX_CRYSTALS || $p['qty'] * $times > MCC_CONTEST_MAX_QTY;
}

/** The most money and gold a contest can cost: ['money', 'crystals']. $c needs kind, prizes, mark_prize and mark_cap. */
function contest_cost(array $c): array
{
    $times = $c['kind'] === 'band' ? count(MCC_CONTEST_BANDS) : 1;
    $out = [];
    foreach (['money', 'crystals'] as $w) {
        $out[$w] = array_sum(array_column($c['prizes'], $w)) * $times + (int)($c['mark_prize'][$w] ?? 0) * (int)$c['mark_cap'];
    }
    return $out;
}

/**
 * Set up a contest. $prizes is [place => ['money', 'crystals', 'item', 'qty']]. $more: 'kind', 'mark' (the score that pays everybody),
 * 'mark_prize' (one of the same) and 'mark_cap'. Returns its id, or why not.
 */
function contest_make(string $name, string $words, string $stat, int $starts, int $ends, array $prizes, int $by, ?int $now = null, array $more = []): int|string
{
    global $db;
    $now ??= time();
    $name  = trim((string)preg_replace('/\s+/', ' ', $name));
    $words = typed_keep($words);
    if (!preg_match("/^[A-Za-z0-9][A-Za-z0-9 .,:!?'&-]{2,59}$/", $name)) {
        return 'Give it a name of 3 to 60 plain letters, numbers and ordinary punctuation.';
    }
    if (strlen($words) > 300) {
        return 'Keep the description under 300 characters.';
    }
    if (!isset(MCC_PROGRESS[$stat])) {
        return 'Choose what is counted.';
    }
    if ($starts < $now - 120 || $starts > $now + MCC_CONTEST_AHEAD) {
        return 'It has to start between now and ' . intdiv(MCC_CONTEST_AHEAD, 86400) . ' days from now.';
    }
    $starts = max($starts, $now);
    if ($ends - $starts < MCC_CONTEST_SHORTEST - 120 || $ends - $starts > MCC_CONTEST_LONGEST) {
        return 'It has to last between half an hour and ' . intdiv(MCC_CONTEST_LONGEST, 86400) . ' days.';
    }
    $kind = (string)($more['kind'] ?? 'one');
    if (!isset(MCC_CONTEST_KINDS[$kind])) {
        return 'Choose who is up against whom.';
    }
    $held = [];
    for ($place = 1; $place <= MCC_CONTEST_PLACES; $place++) {
        $p = contest_hold($prizes[$place] ?? []);
        if (is_string($p)) {
            return $p;
        }
        if ($p === null) {
            if ($place === 1) {
                return 'First place needs a prize.';
            }
            continue;
        }
        if (count($held) !== $place - 1) {
            return 'Fill the places in order: there is a prize for place ' . $place . ' and none for the one above it.';
        }
        if ($kind === 'gang' && $p['item'] > 0) {
            return 'A gang is paid into its vault, which holds money and gold. Leave the items out.';
        }
        if ($kind === 'band' && contest_too_much($p, count(MCC_CONTEST_BANDS))) {
            return 'Each prize is given in all ' . count(MCC_CONTEST_BANDS) . ' bands, and together they may not be more than one prize can hold: $' . number_format(intdiv(MCC_CONTEST_MAX_MONEY, count(MCC_CONTEST_BANDS))) . ', '
                . intdiv(MCC_CONTEST_MAX_CRYSTALS, count(MCC_CONTEST_BANDS)) . ' gold and ' . intdiv(MCC_CONTEST_MAX_QTY, count(MCC_CONTEST_BANDS)) . ' of an item in each.';
        }
        $held[$place] = $p;
    }
    $mark = (int)($more['mark'] ?? 0);
    $cap  = (int)($more['mark_cap'] ?? 0);
    $gift = contest_hold($more['mark_prize'] ?? []);
    if (is_string($gift)) {
        return $gift;
    }
    if ($mark !== 0 || $gift !== null) {
        if ($mark < 1 || $mark > 1000000000 || $gift === null || $cap < 1 || $cap > MCC_CONTEST_MARK_CAP) {
            return 'For the mark, say what score it is, what it pays, and how many it pays: 1 to ' . MCC_CONTEST_MARK_CAP . '.';
        }
        if (contest_too_much($gift, $cap)) {
            return 'What the mark pays, to all of them together, may not be more than one prize can hold: $' . number_format(MCC_CONTEST_MAX_MONEY) . ', ' . number_format(MCC_CONTEST_MAX_CRYSTALS) . ' gold and ' . MCC_CONTEST_MAX_QTY . ' of an item.';
        }
    } else {
        $cap = 0;
    }
    return contest_alone(fn (): int|string => $db->transaction(function () use ($db, $name, $words, $stat, $starts, $ends, $held, $by, $now, $kind, $mark, $cap, $gift): int|string {
        if ((int)$db->value("SELECT COUNT(*) FROM `v4_contests` WHERE `status` = 'open'") >= MCC_CONTEST_AT_ONCE) {
            return 'There are already ' . MCC_CONTEST_AT_ONCE . ' contests on or to come. Wait for one to end.';
        }
        if ($db->value("SELECT `id` FROM `v4_contests` WHERE `status` = 'open' AND (`name` = ? OR (`stat` = ? AND `starts` < ? AND `ends` > ?))", [$name, $stat, $ends, $starts]) !== null) {
            return 'There is already a contest with that name, or one that counts the same thing at the same time.';
        }
        $soon = $starts <= $now + 60;
        $id   = $db->insert('v4_contests', ['name' => $name, 'words' => $words, 'stat' => $stat, 'starts' => $starts, 'ends' => $ends, 'prizes' => json_encode($held), 'said' => $soon ? 1 : 0, 'made_by' => $by, 'made_at' => $now,
            'kind' => $kind, 'mark' => $mark, 'mark_prize' => $gift === null ? '' : json_encode($gift), 'mark_cap' => $cap]);
        wire_post('event', 0, $soon ? contest_news($name, $stat, $ends, $held[1], $kind, $gift === null ? 0 : $mark, $gift ?? []) : "A contest is coming: {$name}. It starts " . date('l j F, H:i', $starts) . '. First prize: ' . contest_prize($held[1]) . '.');
        contest_keep();
        return $id;
    })) ?? 'Somebody else is changing the contests. Try again.';
}

function contest_news(string $name, string $stat, int $ends, array $first, string $kind = 'one', int $mark = 0, array $gift = []): string
{
    $say = "Contest on: {$name}. " . MCC_PROGRESS[$stat] . ' count until ' . date('l H:i', $ends) . '. ' . ['one' => 'First prize: ', 'band' => 'First prize for each band of levels: ', 'gang' => 'Gang against gang. First prize: '][$kind] . contest_prize($first) . '.';
    $more = $mark > 0 ? ' Whoever gets to ' . contest_score($stat, $mark) . ' has ' . contest_prize($gift) . ', while it lasts.' : '';
    return strlen($say . $more) <= 200 ? $say . $more : $say;            // a line on the Wire holds no more
}

/**
 * Run a contest that is ready made, or one there has been: $from is a key of MCC_CONTEST_READY or the number of an old one. It starts now, or
 * at $starts, and lasts $hours, or as long as it did. Returns its id, or why not.
 */
function contest_again(string $from, int $by, int $hours = 0, int $starts = 0, ?int $now = null): int|string
{
    $now ??= time();
    $c = contest_pattern($from);
    if ($c === null) {
        return 'There is no such contest to run again.';
    }
    $starts = $starts > 0 ? $starts : $now;
    return contest_make($c['name'], $c['words'], $c['stat'], $starts, $starts + ($hours > 0 ? $hours * 3600 : $c['length']), $c['prizes'], $by, $now, $c);
}

/** The next Friday evening at six. */
function contest_friday(?int $now = null): int
{
    $now ??= time();
    $at = (int)strtotime('friday 18:00', $now);
    return $at > $now ? $at : (int)strtotime('+1 week', $at);
}

/** What contest_again() goes by, and what the form is filled in from: name, words, stat, length in seconds, prizes, kind, mark, mark_prize, mark_cap. */
function contest_pattern(string $from): ?array
{
    global $db;
    $none = ['money' => 0, 'crystals' => 0, 'item' => 0, 'qty' => 0];
    if (isset(MCC_CONTEST_READY[$from])) {
        $r = MCC_CONTEST_READY[$from];
        $prize = fn (array $p): array => ['money' => $p[0], 'crystals' => $p[1]] + $none;
        return ['name' => $r['name'], 'words' => $r['words'], 'stat' => $r['stat'], 'length' => $r['hours'] * 3600, 'prizes' => array_combine(range(1, count($r['prizes'])), array_map($prize, $r['prizes'])),
            'kind' => $r['kind'], 'mark' => $r['mark'], 'mark_prize' => $prize($r['gives']), 'mark_cap' => $r['cap']];
    }
    $c = ctype_digit($from) && strlen($from) < 10 ? $db->row('SELECT * FROM `v4_contests` WHERE `id` = ?', [(int)$from]) : null;
    if ($c === null) {
        return null;
    }
    $c = contest_open_up($c);
    return ['name' => $c['name'], 'words' => typed_back((string)$c['words']), 'stat' => $c['stat'], 'length' => max(MCC_CONTEST_SHORTEST, (int)$c['ends'] - (int)$c['starts']), 'prizes' => $c['prizes'],
        'kind' => $c['kind'], 'mark' => (int)$c['mark'], 'mark_prize' => $c['mark_prize'] ?: $none, 'mark_cap' => (int)$c['mark_cap']];
}

/** Call a contest off. Nobody is paid. '' when done, or why not. */
function contest_cancel(int $id): string
{
    global $db;
    return contest_alone(fn (): string => (string)$db->transaction(function () use ($db, $id): string {
        $c = $db->row("SELECT `name`, `ends`, `mark_paid` FROM `v4_contests` WHERE `id` = ? AND `status` = 'open' FOR UPDATE", [$id]);
        if ($c === null || (int)$c['ends'] <= time()) {
            return 'That contest is over, or was already called off.';
        }
        $db->exec("UPDATE `v4_contests` SET `status` = 'cancelled', `closed_at` = ? WHERE `id` = ?", [time(), $id]);
        wire_post('event', 0, "The contest {$c['name']}" . ' has been called off. ' . ((int)$c['mark_paid'] > 0 ? 'Whoever got to the mark keeps what they had, and there are no other prizes.' : 'No prizes are given.'));
        contest_keep();
        return '';
    })) ?? 'Somebody else is changing the contests. Try again.';
}

/** Pay one contest that has ended. True if this call did it: the row decides, so it happens once. */
function contest_settle(int $id, int $now): bool
{
    global $db;
    return (bool)$db->transaction(function () use ($db, $id, $now): bool {
        $c = $db->row("SELECT * FROM `v4_contests` WHERE `id` = ? AND `status` = 'open' AND `ends` + ? <= ? FOR UPDATE", [$id, MCC_CONTEST_GRACE, $now]);
        if ($c === null) {
            return false;
        }
        $c = contest_open_up($c);
        $db->exec("UPDATE `v4_contests` SET `status` = 'paid', `closed_at` = ? WHERE `id` = ?", [$now, $id]);
        $place = 0;
        if ($c['kind'] === 'gang') {
            foreach (contest_gangs($id, count($c['prizes'])) as $w) {
                $place++;
                $gang = (int)$w['gang'];
                $p    = $c['prizes'][$place];
                $name = typed_back((string)$w['name']);
                $db->insert('v4_contest_wins', ['contest' => $id, 'place' => 100 + $place, 'userid' => (int)$w['best'], 'score' => (int)$w['score'], 'at' => $now, 'gang' => $gang, 'gang_name' => (string)$w['name']]);
                vault_why('prize', (int)$w['best']);
                vault_give($gang, $p['money'], $p['crystals']);
                $say = 'Your gang came ' . contest_place($place) . ' in ' . e($c['name']) . ' with ' . e(contest_score($c['stat'], (int)$w['score'])) . '. ' . e(contest_prize($p)) . ' is in the vault. ';
                foreach ($db->all('SELECT `s`.`userid`, `s`.`given` FROM `v4_contest_scores` AS `s` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` WHERE `s`.`contest` = ? AND `s`.`gang` = ? AND `s`.`given` > 0 AND `u`.`gang` = `s`.`gang` ORDER BY `s`.`userid`', [$id, $gang]) as $m) {
                    event_add((int)$m['userid'], $say . 'You gave ' . e(contest_score($c['stat'], (int)$m['given'])) . ". <a href='contests.php'>The final board</a>");
                }
                if ($place === 1) {
                    wire_post('event', 0, "{$name} won {$c['name']} with " . contest_score($c['stat'], (int)$w['score']) . ' between them. ' . contest_prize($p) . ' goes in the vault.');
                }
            }
        }
        $boards = $c['kind'] === 'gang' ? [] : ($c['kind'] === 'band' ? contest_bands($id, count($c['prizes'])) : [0 => contest_board($id, count($c['prizes']))]);
        foreach ($boards as $band => $rows) {
            foreach ($rows as $i => $w) {
                $place++;
                $who = (int)$w['userid'];
                $p   = $c['prizes'][$i + 1];
                $in  = $band > 0 ? ' of ' . lcfirst(contest_band_name($band)) : '';
                $db->insert('v4_contest_wins', ['contest' => $id, 'place' => $band * 10 + $i + 1, 'userid' => $who, 'score' => (int)$w['score'], 'at' => $now]);
                contest_pay($who, $p, contest_place($i + 1) . ' in ' . $c['name'], $now);
                event_add($who, 'You came ' . contest_place($i + 1) . "{$in} in " . e($c['name']) . ' with ' . e(contest_score($c['stat'], (int)$w['score'])) . '. Your prize: ' . e(contest_prize($p)) . ". <a href='contests.php'>The final board</a>");
                if ($i === 0) {
                    wire_post('event', $who, "won {$c['name']}" . ($band > 0 ? ' for ' . lcfirst(contest_band_name($band)) : '') . ' with ' . contest_score($c['stat'], (int)$w['score']) . ' and takes ' . contest_prize($p));
                }
            }
        }
        if ($place === 0) {
            wire_post('event', 0, "{$c['name']} is over and nobody scored. The prizes stay in the drawer.");
        }
        return true;
    });
}

function contest_place(int $n): string
{
    return [1 => 'first', 2 => 'second', 3 => 'third'][$n] ?? "number {$n}";
}

/** Start and settle whatever is due. engine/boot.php calls it when the time in the 'engine_contest_due' setting has passed. */
function contest_tick(?int $now = null): bool
{
    global $db, $set;
    $now ??= time();
    $due = (string)$db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_contest_due'", [], MCC_CONTEST_NEVER);
    // one page does the work. If it dies half way, another has a go in a minute
    if ((int)$due > $now || $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_contest_due' AND `conf_value` = ?", [(string)($now + 60), $due]) !== 1) {
        return false;
    }
    return (bool)contest_alone(function () use ($db, $now): bool {
        foreach ($db->all("SELECT * FROM `v4_contests` WHERE `status` = 'open'") as $c) {
            if ((int)$c['ends'] + MCC_CONTEST_GRACE <= $now) {
                contest_settle((int)$c['id'], $now);
            } elseif ((int)$c['starts'] <= $now && $db->exec('UPDATE `v4_contests` SET `said` = 1 WHERE `id` = ? AND `said` = 0', [$c['id']]) === 1) {
                $c = contest_open_up($c);
                wire_post('event', 0, contest_news($c['name'], $c['stat'], (int)$c['ends'], $c['prizes'][1], $c['kind'], (int)$c['mark'], $c['mark_prize']));
            }
        }
        contest_keep();
        return true;
    });
}

/** The line under the skyline while a contest is on. No query. */
function contest_scene(array $ir): string
{
    $now = time();
    foreach (contest_kept() as [, $stat, $starts, $ends]) {
        if ($starts <= $now && $now < $ends && isset(MCC_PROGRESS[$stat])) {
            return "<a href='contests.php'>A contest is on</a>: " . lcfirst(e(MCC_PROGRESS[$stat]));
        }
    }
    return '';
}

/** One line of a board. $face and $name are HTML. */
function contest_line(int $n, bool $won, bool $me, string $face, string $name, string $score, int $of_best): string
{
    return "<li class='" . ($won ? 'won' : '') . ($me ? ' me' : '') . "' style='--v:" . max(2, $of_best) . "%'><b>{$n}</b>{$face}<span>{$name}<i></i></span><em>" . e($score) . '</em></li>';
}

/** Rows of players as a board. $prizes: how many of them are paid. */
function contest_players(array $rows, string $stat, int $prizes, int $userid): string
{
    $best = max(1, (int)($rows[0]['score'] ?? 1));
    $out  = "<ol class='ct-board'>";
    foreach ($rows as $i => $r) {
        $me   = (int)$r['userid'] === $userid;
        $out .= contest_line($i + 1, $i < $prizes, $me, art_face_img((int)$r['userid'], 40), "<a href='viewuser.php?u=" . (int)$r['userid'] . "'>" . e($r['username']) . '</a>' . ($me ? ' <small>You</small>' : ''),
            contest_score($stat, (int)$r['score']), (int)round((int)$r['score'] * 100 / $best));
    }
    return $out . '</ol>';
}

/** The board as HTML: contests.php draws it, and js/page/contests.js asks for it again while it is on screen. */
function contest_board_html(array $c, int $userid): string
{
    global $ir;
    $id   = (int)$c['id'];
    $mine = contest_mine($id, $userid);
    $over = $c['status'] !== 'open' || (int)$c['ends'] <= time();
    $none = "<p class='ct-none'>%s One " . e(rtrim(MCC_CONTEST_WORDS[$c['stat']][0] ?? 'point', '$') ?: 'dollar') . ' puts you top of it.</p>';
    $mark = contest_mark_html($c, $mine, $over);
    if ($c['kind'] === 'gang') {
        return contest_gangs_html($c, $mine, $over, $userid) . $mark;
    }
    $band = $c['kind'] === 'band' ? ($mine['band'] ?? contest_band((int)$ir['level'])) : 0;
    $all  = $band > 0 ? contest_bands($id, MCC_CONTEST_BOARD) : [];
    $rows = $band > 0 ? $all[$band] : contest_board($id);
    $out  = $band > 0 ? "<h5 class='ct-band'>" . contest_band_name($band) . '<small>' . ($mine === null ? 'Where you are now' : 'You stay on this board to the end') . '</small></h5>' : '';
    $out .= $rows ? contest_players($rows, $c['stat'], count($c['prizes']), $userid) : sprintf($none, $band > 0 ? 'Nobody your size has started.' : 'The board is empty.');
    $say  = '';
    if ($mine !== null && $mine['place'] === 0) {
        $say = 'You have ' . e(contest_score($c['stat'], $mine['score'])) . ', but staff cannot be placed.';
    } elseif ($mine !== null) {
        $prized = count($c['prizes']);
        $last   = $rows[min($prized, count($rows)) - 1] ?? null;
        $say = 'You are ' . ($mine['place'] === 1 ? '<b>out in front</b>' : '<b>number ' . number_format($mine['place']) . '</b>') . ' with ' . e(contest_score($c['stat'], $mine['score'])) . '.';
        if (!$over && $mine['place'] > $prized && $last !== null) {
            $say .= ' ' . e(contest_score($c['stat'], (int)$last['score'] - $mine['score'] + 1)) . ' more puts you in the prizes.';
        } elseif (!$over && $mine['place'] > 1) {
            $say .= ' You are ' . e(contest_score($c['stat'], (int)$rows[0]['score'] - $mine['score'])) . ' behind the lead.';
        }
    } elseif (!$over) {
        $say = 'You are not on the board yet.';
    }
    $out .= $say !== '' ? "<p class='ct-you'>{$say}</p>" : '';
    if ($band > 0) {
        $out .= "<ul class='ct-others'>";
        foreach ($all as $b => $top) {
            $out .= $b === $band ? '' : '<li><b>' . contest_band_name($b) . '</b><span>' . ($top ? "<a href='viewuser.php?u=" . (int)$top[0]['userid'] . "'>" . e($top[0]['username']) . '</a> leads with ' . e(contest_score($c['stat'], (int)$top[0]['score'])) : 'Nobody yet') . '</span></li>';
        }
        $out .= '</ul>';
    }
    return $out . $mark;
}

/** Gang against gang: the board, and what this player has given. */
function contest_gangs_html(array $c, ?array $mine, bool $over, int $userid): string
{
    global $ir;
    $rows = contest_gangs((int)$c['id']);
    $here = (int)$ir['gang'];
    $ours = null;
    $out  = "<ol class='ct-board ct-gangs'>";
    $best = max(1, (int)($rows[0]['score'] ?? 1));
    foreach ($rows as $i => $r) {
        $me = (int)$r['gang'] === $here;
        $ours = $me ? $r + ['place' => $i + 1] : $ours;
        if ($i < MCC_CONTEST_BOARD) {
            $n    = (int)$r['n'];
            $out .= contest_line($i + 1, isset($c['prizes'][$i + 1]), $me, "<span class='ct-crest'>" . (($crest = menu_crest($r['emblem'])) === 'users' ? ui_icon('users', 24) : $crest) . '</span>', "<a href='gangs.php?action=view&amp;ID=" . (int)$r['gang'] . "'>" . gang_show($r['name']) . '</a> <small>' . ($me ? 'Yours, ' : '') . ($n === 1 ? 'one scoring' : "{$n} scoring") . '</small>',
                contest_score($c['stat'], (int)$r['score']), (int)round((int)$r['score'] * 100 / $best));
        }
    }
    $out = $rows ? $out . '</ol>' : "<p class='ct-none'>No gang has scored. The first to lift a finger leads.</p>";
    if ($here === 0) {
        return $out . "<p class='ct-you'>You are in no gang, so what you do counts for " . ((int)$c['mark'] > 0 ? 'the mark alone.' : 'nobody.') . ($over ? '' : (($mine['gang'] ?? 0) > 0 ? ' What you scored stays with the gang you scored it for, and no other can have you this time.'
            : " <a href='gangcentral.php'>Find a gang</a>, and what you do from then on counts for it.")) . '</p>';
    }
    if ($ours !== null) {
        $say = 'Your gang is ' . ($ours['place'] === 1 ? '<b>out in front</b>' : '<b>number ' . number_format($ours['place']) . '</b>') . '. ';
    } else {
        $say = ($over ? 'Your gang was not placed. ' : 'Your gang has nothing on the board yet. ');
    }
    if ($mine === null) {
        $say .= $over ? '' : 'You have not scored.';
    } elseif ($mine['gang'] === 0) {
        $say .= $over ? '' : 'What you did before you joined is your own. What you do from now on counts for it.';
    } elseif ($mine['gang'] !== $here) {
        $say .= 'You scored for another gang first, so what you do counts for no gang this time.';
    } else {
        $say .= 'You have given it ' . e(contest_score($c['stat'], $mine['given'])) . '.';
    }
    return $out . "<p class='ct-you'>{$say}</p>";
}

/** The mark: what it pays, how many are left, and how far this player has to go. '' when there is none. */
function contest_mark_html(array $c, ?array $mine, bool $over): string
{
    if ((int)$c['mark'] === 0) {
        return '';
    }
    $have  = min((int)$c['mark'], $mine['score'] ?? 0);
    $left  = max(0, (int)$c['mark_cap'] - (int)$c['mark_paid']);
    $score = e(contest_score($c['stat'], (int)$c['mark']));
    $prize = e(contest_prize($c['mark_prize']));
    if (($mine['marked'] ?? 0) > 0) {
        $say = "<b>Yours.</b> You got to {$score} and have had {$prize}.";
    } elseif ($left === 0) {
        $say = "All " . number_format((int)$c['mark_cap']) . ' have gone.';
    } elseif ($over) {
        $say = number_format((int)$c['mark_paid']) . ' got there.';
    } elseif ($mine !== null && $mine['place'] === 0) {
        $say = 'Staff cannot have it.';
    } elseif ($have >= (int)$c['mark']) {
        $say = 'You are there. One person has it once, and it has gone to another account played from the same browser.';
    } else {
        $say = 'You have ' . e(contest_score($c['stat'], $have)) . '. ' . number_format($left) . ' of ' . number_format((int)$c['mark_cap']) . ' left.';
    }
    return "<section class='ct-mark" . (($mine['marked'] ?? 0) > 0 ? ' got' : '') . "'><h5>" . ui_icon(($mine['marked'] ?? 0) > 0 ? 'check' : 'flag', 20) . "<span>{$prize} for everybody who gets to {$score}</span></h5><i class='bar'><i style='--v:" . (int)floor($have * 100 / (int)$c['mark']) . "%'></i></i><p>{$say}</p></section>";
}

/** Who won one, in words. $wins are its rows of v4_contest_wins with `username`. HTML; $who makes a player's link. */
function contest_won_words(array $c, array $wins, callable $who, string $between = '. '): string
{
    $say = [];
    $band = 0;
    foreach ($wins as $w) {
        $place = (int)$w['place'];
        $with = ' with ' . e(contest_score($c['stat'], (int)$w['score']));
        if ($place > 100) {
            $say[] = ucfirst(contest_place($place - 100)) . ', ' . gang_show($w['gang_name']) . $with;
            continue;
        }
        $say[] = ($place > 10 && intdiv($place, 10) !== $band ? '<b>' . contest_band_name($band = intdiv($place, 10)) . '</b>: ' : '') . ucfirst(contest_place($place > 10 ? $place % 10 : $place)) . ', ' . $who($w) . $with;
    }
    return implode($between, $say);
}

$GLOBALS['mcc_progress_listeners'][] = 'contest_count';       // as progress_listen(), whichever file is loaded first
$GLOBALS['mcc_scene_notes'][] = 'contest_scene';
