<?php
declare(strict_types=1);

/**
 * LMCodes: residents, the computer-run people of the city, so that there is somebody to trade with, run into and fight
 * from the first day.
 *
 * They are honest about it. The mark is part of the name ("Ada Finch (resident)"), so it is there wherever a name is
 * printed; a player's name cannot hold brackets, so nobody can imitate it. They have user_level 0 and never a time
 * they were last seen, so no count of players or of who is online has them in it: lists that show them (userlist.php,
 * usersonline.php) count them apart. They write no mail and no
 * chat, hold no gold, and take no part in leaderboards, contests, elections, the lottery or prizes.
 *
 * They live by the players' rules: every step goes through the same functions a page calls. A few of them get a turn
 * each minute from the one-minute job (resident_tick), inside a time limit, whoever's request that job rides on.
 *
 * ResidentTrade.php: prices, the market, auctions, shares. ResidentLife.php: work, the gym, travel, fights, memory, jobs
 * for players. ResidentGangs.php: their gangs. ResidentTies.php: feuds, and who hangs up their coat. ResidentView.php: what is shown. engine/residents/words.php: the words.
 *
 * ANOTHER MODULE JOINS IN by calling these as it loads (engine/ResidentHooks.php):
 *
 * resident_does('crime', 2, fn (array $r, array $u, array $marks): bool => ..., 'Up to something')
 *     One more thing to do with a turn. The number is its weight in the draw beside those in resident_live() (work, train and market
 *     come to about 6), or one for each trade: ['boxer' => 4, '' => 1]. $r is their row in v4_residents, $u in `users`, both from before the
 *     turn. It runs as them (resident_as), inside the turn's transaction, and never waits for a lock: a held row undoes the whole turn. True: it
 *     was done, and is what they were last seen doing, in the words given. False: they do something else. The names in resident_live() are taken.
 * resident_house_step('firms', 3600, function (array &$m): void { ... })
 *     Work that is nobody's turn, at most once in so many seconds. It runs outside any transaction and as nobody in particular, one a round,
 *     whichever has waited longest, holding the residents' lock: so keep it short, and open transactions of its own. A held row is not waited
 *     for here either. $m are the marks (one short JSON row): keep a value under your own key, and leave the others be. When it goes
 *     wrong what it did to them is dropped, and it is tried again within five minutes.
 * resident_on_depart(function (int $id): void { ... })
 *     Clear up after one who leaves, inside the departure's transaction. They are locked and still in their city and their gang. Players it has
 *     to lock come lowest number first. If it throws, they stay.
 */
const MCC_RESIDENT_MARK = '(resident)';
const MCC_RESIDENT_TARGET = 1000;          // residents in an empty city, unless the staff page says otherwise
const MCC_RESIDENT_MOST = 1000;            // the staff page takes no more than this
const MCC_RESIDENT_ROOM = 50;              // players seen in the last MCC_RESIDENT_ACTIVE_DAYS there is room for besides...
const MCC_RESIDENT_PER_PLAYER = 1;         // ...and residents who make way for each one after that
const MCC_RESIDENT_ACTIVE_DAYS = 3;
const MCC_RESIDENT_TICK_MS = 3.0;          // no new turn is begun after this long when the job rides on a player's page...
const MCC_RESIDENT_CRON_MS = 60.0;         // ...or when it runs from the timer, with nobody waiting
const MCC_RESIDENT_TURN = [1800, 3600];    // seconds between one resident's turns, when there is time for them all
const MCC_RESIDENT_AWAKE = 15;             // hours of the day they are about
const MCC_RESIDENT_MOVE = 120;             // seconds between one arrival or departure and the next
const MCC_RESIDENT_LEVELS = [[1, 5, 18], [6, 12, 20], [13, 22, 18], [23, 35, 15], [36, 55, 13], [56, 75, 9], [76, 100, 7]];      // from, to, how many in a hundred
/** Strength, agility or guard to expect at a level: between two of these it is read off the line. From the battle tent's fighters. */
const MCC_RESIDENT_CURVE = [1 => 8, 3 => 24, 5 => 58, 10 => 270, 15 => 780, 20 => 1750, 28 => 8300, 36 => 30000, 46 => 98000, 62 => 370000, 80 => 1000000, 100 => 2800000];

/** Whether a name is a resident's or a gang of theirs. No query: the mark is in the name. */
function resident_named(?string $name): bool
{
    return $name !== null && (str_ends_with($name, MCC_RESIDENT_MARK) || str_ends_with($name, '(residents)'));
}

/** Whether a name somebody has typed has the residents' mark in it, or the beginning of it. For names players choose. */
function resident_marked(string $name): bool
{
    return preg_match('/\(\s*resident/i', $name) === 1;
}

/** The name without its mark: only for places that show the mark themselves. */
function resident_plain(string $name): string
{
    return trim(str_replace([MCC_RESIDENT_MARK, '(residents)'], '', $name));
}

function resident_words(): array
{
    static $words = null;
    return $words ??= require dirname(__DIR__) . '/residents/words.php';
}

/** What the staff page sets, read from the table: this runs before the page has loaded its settings. */
function resident_settings(): array
{
    global $db;
    $s = array_column($db->all("SELECT `conf_name`, `conf_value` FROM `settings` WHERE `conf_name` IN ('resident_target', 'resident_paused', 'resident_marks')"), 'conf_value', 'conf_name');
    return ['ready' => isset($s['resident_marks']), 'target' => max(0, min(MCC_RESIDENT_MOST, (int)($s['resident_target'] ?? 0))), 'paused' => (int)($s['resident_paused'] ?? 0) === 1, 'marks' => json_decode($s['resident_marks'] ?? '{}', true) ?: []];
}

function resident_set(string $name, string $value): void
{
    global $db;
    $db->exec('UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = ?', [$value, $name]);
}

function resident_marks_keep(array $marks): void
{
    resident_set('resident_marks', (string)json_encode($marks));
}

/** Players seen lately. Residents and bots have user_level 0. */
function resident_players(): int
{
    global $db;
    return (int)$db->value('SELECT COUNT(*) FROM `users` WHERE `laston` > ? AND `user_level` <> 0', [time() - MCC_RESIDENT_ACTIVE_DAYS * 86400]);
}

/** How many residents there should be with this many players about. */
function resident_want(int $target, int $players): int
{
    return max(0, $target - MCC_RESIDENT_PER_PLAYER * max(0, $players - MCC_RESIDENT_ROOM));
}

/** One line a day for each kind of thing they do. $money: above nothing is money they brought into the game, below it money they took out. */
function resident_book(string $kind, int $money = 0, int $n = 1): void
{
    global $db;
    $db->run('INSERT INTO `v4_resident_book` (`day`, `kind`, `n`, `money`) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE `n` = `n` + VALUES(`n`), `money` = `money` + VALUES(`money`)', [date('Y-m-d'), $kind, $n, $money]);
}

/** Money made for a resident to spend, or spent and gone. */
function resident_pay(int $id, int $amount, string $kind): bool
{
    if ($amount === 0) {
        return true;
    }
    if (!($amount > 0 ? wallet_give($id, 'money', $amount) : wallet_take($id, 'money', -$amount))) {
        return false;
    }
    resident_book($kind, $amount);
    return true;
}

/** What one carries at most: enough to deal with players of their own level, and little to a mugger (who gets a twentieth of it at best). */
function resident_pocket(int $level): int
{
    return 2000 + 60 * $level * $level;
}

function resident_stat(int $level): float
{
    [$a, $x] = [1, 8.0];
    foreach (MCC_RESIDENT_CURVE as $b => $y) {
        if ($level <= $b) {
            return $b === $a ? (float)$y : $x * ($y / $x) ** (($level - $a) / ($b - $a));
        }
        [$a, $x] = [$b, (float)$y];
    }
    return $x;
}

/** The level the city is shortest of: the part of MCC_RESIDENT_LEVELS furthest behind its share, and in it a level fewest have. */
function resident_level_new(): int
{
    global $db;
    $have = array_column($db->all('SELECT `u`.`level`, COUNT(*) AS `n` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`state` = 1 GROUP BY `u`.`level`'), 'n', 'level');
    $all = array_sum($have) + 1;
    [$most, $in] = [-INF, []];
    foreach (MCC_RESIDENT_LEVELS as [$from, $to, $share]) {
        $at = [];
        foreach (range($from, $to) as $l) {
            $at[$l] = (int)($have[$l] ?? 0);
        }
        $short = $all * $share / 100 - array_sum($at);
        if ($short > $most) {
            [$most, $in] = [$short, $at];
        }
    }
    $few = array_keys($in, min($in), true);
    return $few[random_int(0, count($few) - 1)];
}

/** Whether they are up at this hour. */
function resident_awake(int $starts, ?int $now = null): bool
{
    return ((int)date('G', $now ?? time()) - $starts + 24) % 24 < MCC_RESIDENT_AWAKE;
}

/**
 * Do something as this resident: the page's own player is put aside, the ledger says "residents", and nobody who counts
 * players' deeds (missions, contests, turf, rolls, the season) is told. Everything is put back however it ends.
 */
function resident_as(array $user, callable $do): mixed
{
    $keep = [];
    foreach (['ir', 'userid', 'mcc_fight_listeners', 'mcc_progress_listeners', 'mcc_ledger_page'] as $k) {
        $keep[$k] = [array_key_exists($k, $GLOBALS), $GLOBALS[$k] ?? null];
    }
    $GLOBALS['ir'] = $user;
    $GLOBALS['userid'] = (int)$user['userid'];
    $GLOBALS['mcc_fight_listeners'] = $GLOBALS['mcc_progress_listeners'] = [];
    $GLOBALS['mcc_ledger_page'] = 'residents';
    try {
        return $do();
    } finally {
        foreach ($keep as $k => [$had, $was]) {
            if ($had) {
                $GLOBALS[$k] = $was;
            } else {
                unset($GLOBALS[$k]);
            }
        }
    }
}

/**
 * The minute's work. One request at a time does it; it never waits for a player's row (a turn that would is given up and
 * comes round again), and a turn that goes wrong is undone and noted, not shown to whoever is waiting for the page.
 * Returns how many turns were taken.
 */
function resident_tick(?float $ms = null): int
{
    global $db;
    $began = hrtime(true);
    $left = fn (): float => ($ms ?? (PHP_SAPI === 'cli' ? MCC_RESIDENT_CRON_MS : MCC_RESIDENT_TICK_MS)) - (hrtime(true) - $began) / 1e6;
    $s = resident_settings();
    if (!$s['ready'] || $s['paused'] || ($s['target'] === 0 && $db->value('SELECT 1 FROM `v4_residents` WHERE `state` = 1 LIMIT 1') === null) || (int)$db->value("SELECT GET_LOCK(CONCAT('mcc_residents', '_', LEFT(MD5(DATABASE()), 16)), 0)") !== 1) {
        return 0;
    }
    $turns = 0;
    try {
        resident_quietly(function () use ($s): void {
            resident_housekeeping($s);
        });
        resident_steps();
        foreach ($db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 AND `due` <= ? ORDER BY `due` LIMIT ' . ($ms === null && PHP_SAPI !== 'cli' ? 4 : 60), [time()]) as $r) {
            if ($left() <= 0) {
                break;
            }
            resident_quietly(fn () => resident_turn((int)$r['userid']));
            $turns++;
        }
    } finally {
        $db->run("DO RELEASE_LOCK(CONCAT('mcc_residents', '_', LEFT(MD5(DATABASE()), 16)))");
    }
    return $turns;
}

/** Run some of the residents' business without waiting for locks, and without its trouble becoming the page's. */
function resident_quietly(callable $do): mixed
{
    global $db;
    $was = $GLOBALS['mcc_db_throw'] ?? false;
    $GLOBALS['mcc_db_throw'] = true;
    try {
        $db->run('SET SESSION innodb_lock_wait_timeout = 0');
        return $do();
    } catch (Throwable $e) {
        // 1205: somebody else holds the row. That is ordinary, and their turn comes round again
        if (!str_starts_with($e->getMessage(), '1205') && !str_starts_with($e->getMessage(), '1213')) {
            error_log('Residents: ' . $e->getMessage() . ' in ' . basename($e->getFile()) . ':' . $e->getLine());
        }
        return null;
    } finally {
        $GLOBALS['mcc_db_throw'] = $was;
        $db->run('SET SESSION innodb_lock_wait_timeout = DEFAULT');
    }
}

/** The one piece of work other modules have asked for (resident_house_step) that is due and has waited longest. Returns its key, or ''. Call it holding the residents' lock and outside any transaction. */
function resident_steps(): string
{
    if (!$GLOBALS['mcc_resident_steps']) {
        return '';
    }
    $now = time();
    $m = resident_settings()['marks'];                                   // read again: housekeeping may just have changed them
    $late = [];
    foreach ($GLOBALS['mcc_resident_steps'] as $key => $step) {
        $wait = $now - (int)($m['step'][$key] ?? 0) - $step['every'];
        if ($wait >= 0) {
            $late[$key] = $wait;
        }
    }
    if (!$late) {
        return '';
    }
    $key = (string)array_search(max($late), $late, true);
    ['every' => $every, 'do' => $do] = $GLOBALS['mcc_resident_steps'][$key];
    $m['step'][$key] = $now;
    resident_marks_keep($m);                                             // before it starts, so that one that dies does not come back every minute
    $was = $m;
    $done = false;
    resident_quietly(function () use ($do, &$m, &$done): void {
        $do($m);
        $done = true;
    });
    if (!$done) {
        $m = $was;
        $m['step'][$key] = $now - $every + min($every, 300);
    }
    if ($m !== $was) {
        resident_marks_keep($m);
    }
    return $key;
}

/** At most one of these a minute: somebody arrives or leaves, prices are worked out again, or old lines are cleared. */
function resident_housekeeping(array $s): void
{
    global $db;
    $now = time();
    $m = $s['marks'];
    if (empty($m['filled'])) {                                          // a new game should not stand empty for its first players: ten a minute until it is full, or forty from the timer
        $here = (int)$db->value('SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 1');
        $want = resident_want($s['target'], resident_players());
        for ($n = max(0, min(PHP_SAPI === 'cli' ? 40 : 10, $want - $here)); $n > 0; $n--) {
            resident_arrive($here++);
        }
        $m['filled'] = $here >= $want ? 1 : 0;
        resident_marks_keep($m);
        return;
    }
    if (($m['seen'][2] ?? 0) < $now - MCC_RESIDENT_WAIT) {              // listings up to seen[0] have been there long enough for players to have had first pick
        $m['seen'] = [$m['seen'][1] ?? 0, (int)$db->value('SELECT COALESCE(MAX(`imID`), 0) FROM `itemmarket`'), $now];
        $m['players'] = resident_players();
        resident_marks_keep($m);
        return;
    }
    if (resident_news_out($m)) {
        return;
    }
    if (($m['prices'] ?? 0) < $now - 6 * 3600) {
        resident_prices_keep();
        $m['prices'] = $now;
        resident_marks_keep($m);
        return;
    }
    if (($m['tidy'] ?? '') !== date('Y-m-d')) {
        $old = date('Y-m-d', $now - 40 * 86400);
        $db->exec('DELETE FROM `v4_resident_sales` WHERE `day` < ?', [date('Y-m-d', $now - 2 * 86400)]);
        $db->exec('DELETE FROM `v4_resident_book` WHERE `day` < ?', [$old]);
        $db->exec("UPDATE `v4_resident_jobs` SET `state` = 'late' WHERE `state` = 'open' AND `ends` < ?", [$now]);
        $m['tidy'] = date('Y-m-d');
        resident_marks_keep($m);
        return;
    }
    if (($m['move'] ?? 0) <= $now - MCC_RESIDENT_MOVE) {
        $here = (int)$db->value('SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 1');
        $want = resident_want($s['target'], (int)($m['players'] ?? 0));
        if ($here !== $want) {
            $here < $want ? resident_arrive($here) : resident_depart();
            $m['move'] = $now;
            resident_marks_keep($m);
            return;
        }
        resident_gangs_form($here);
    }
}

/** Bring one in: somebody who left before, if there is anybody, or else somebody new. Returns their number, or 0. */
function resident_arrive(int $here): int
{
    global $db;
    $back = $db->row('SELECT `r`.`userid`, `r`.`home` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`state` = 0 ORDER BY `r`.`due` LIMIT 1');
    if ($back !== null) {
        $db->transaction(function () use ($db, $back): void {
            $db->exec('UPDATE `users` SET `location` = ?, `hp` = `maxhp`, `energy` = `maxenergy` WHERE `userid` = ?', [(int)$back['home'], (int)$back['userid']]);
            $db->exec("UPDATE `v4_residents` SET `state` = 1, `due` = ?, `doing` = '' WHERE `userid` = ?", [time() + random_int(30, 1800), (int)$back['userid']]);
        });
        return (int)$back['userid'];
    }
    $w = resident_words();
    $cities = $db->all('SELECT `cityid`, `cityminlevel` FROM `cities` ORDER BY `cityminlevel`, `cityid`');
    if (!$cities) {
        return 0;
    }
    $level = resident_level_new();
    // one in four lives where newcomers are for certain; the rest wherever they are allowed to
    $may = array_values(array_filter($cities, fn (array $c): bool => (int)$c['cityminlevel'] <= $level));
    $home = (int)($may ? $may[random_int(1, 4) === 1 ? 0 : random_int(0, count($may) - 1)] : $cities[0])['cityid'];
    $woman = random_int(0, 1) === 1;
    for ($try = 0; $try < 6; $try++) {
        $first = $w[$woman ? 'women' : 'men'];
        $name = $first[random_int(0, count($first) - 1)] . ' ' . $w['last'][random_int(0, count($w['last']) - 1)];
        $full = $name . ' ' . MCC_RESIDENT_MARK;
        // not the name of a player either, with or without the mark
        if ($db->value('SELECT 1 FROM `users` WHERE `username` IN (?, ?) LIMIT 1', [$full, $name]) === null) {
            break;
        }
        $full = '';
    }
    if ($full === '') {
        return 0;
    }
    $pick = fn (array $of): string => (string)array_keys($of)[random_int(0, count($of) - 1)];
    [$trade, $temper, $ambition] = [$pick($w['trades']), $pick($w['tempers']), $pick($w['ambitions'])];
    $gear = fn (string $what): int => (int)$db->value("SELECT `itmid` FROM `items` WHERE `{$what}` > 0 AND `itmbuyable` = 1 AND `itmbuyprice` BETWEEN 1 AND ? ORDER BY `itmbuyprice` DESC LIMIT 1 OFFSET " . random_int(0, 2), [300 + 22 * $level ** 3], 0);
    [$weapon, $armour] = [$gear('weapon'), $gear('armor')];
    return (int)$db->transaction(function () use ($db, $full, $level, $home, $woman, $weapon, $armour, $trade, $temper, $ambition, $w): int {
        $hp = 50 + 50 * $level;
        $now = time();
        // a password nobody was ever told, and a login name no form accepts: nobody can log in as a resident
        $id = $db->insert('users', ['username' => $full, 'login_name' => 'npc_' . bin2hex(random_bytes(6)), 'userpass' => bin2hex(random_bytes(30)), 'level' => $level, 'user_level' => 0, 'money' => intdiv(resident_pocket($level), 3), 'energy' => 10 + 2 * $level, 'maxenergy' => 10 + 2 * $level,
            'will' => 100, 'maxwill' => 100, 'brave' => 3 + 2 * $level, 'maxbrave' => 3 + 2 * $level, 'hp' => $hp, 'maxhp' => $hp, 'location' => $home, 'gender' => $woman ? 'Female' : 'Male', 'signedup' => $now, 'bankmoney' => -1,
            'equip_primary' => $weapon, 'equip_armor' => $armour, 'display_pic' => '', 'staffnotes' => '', 'voted' => '', 'user_notepad' => '']);
        $stats = ['userid' => $id];
        foreach (['strength', 'agility', 'guard'] as $s) {
            $stats[$s] = round(resident_stat($level) * random_int(60, 95) / 100 * ($w['tempers'][$temper][2] === $s ? 1.15 : 1), 4);
        }
        $db->insert('userstats', $stats + ['labour' => 10 + 5 * $level, 'IQ' => 10 + 5 * $level]);
        $job = $w['ambitions'][$ambition];
        $rival = (int)$db->value('SELECT `r`.`userid` FROM `v4_residents` AS `r` WHERE `r`.`state` = 1 AND `r`.`home` = ? ORDER BY `r`.`rival` > 0, RAND() LIMIT 1', [$home], 0);
        $db->insert('v4_residents', ['userid' => $id, 'state' => 1, 'due' => $now + random_int(30, 1800), 'trade' => $trade, 'temper' => $temper, 'ambition' => $ambition, 'goal' => random_int($job[2], $job[3]), 'starts' => random_int(0, 23), 'home' => $home, 'rival' => $rival, 'came' => $now]);
        if ($rival > 0) {
            $db->exec('UPDATE `v4_residents` SET `rival` = ? WHERE `userid` = ? AND `rival` = 0', [$id, $rival]);
        }
        if (random_int(1, 3) === 1) {
            resident_car($id, $level);
        }
        resident_book('arrived', intdiv(resident_pocket($level), 3));
        return $id;
    });
}

/** Nobody is counting on `r`, a resident: no lot with their bid on it or a bid on theirs, no job a player has on that needs them, and no fight they are in. */
const MCC_RESIDENT_FREE_SQL = "NOT EXISTS (SELECT 1 FROM `v3_auctions` AS `a` WHERE `a`.`status` = 'open' AND (`a`.`bidder` = `r`.`userid` OR (`a`.`seller` = `r`.`userid` AND `a`.`bidder` > 0)))
            AND NOT EXISTS (SELECT 1 FROM `v4_resident_jobs` AS `j` WHERE `j`.`state` = 'open' AND (`j`.`resident` = `r`.`userid` OR (`j`.`kind` = 'settle' AND `j`.`ref` = `r`.`userid`)))
            AND NOT EXISTS (SELECT 1 FROM `v4_fights` AS `f` WHERE `f`.`defender` = `r`.`userid` AND `f`.`state` IN ('on', 'won'))";

/** Send one away, those no player knows first. They take their goods off the market and are not seen again until the city needs them. */
function resident_depart(int $id = 0): int
{
    global $db;
    if ($id === 0) {
        // not while they hold the top bid on a lot, and presidents last: their gang has to be seen to
        $id = (int)$db->value("SELECT `r`.`userid` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` LEFT JOIN `gangs` AS `g` ON `g`.`gangPRESIDENT` = `r`.`userid`
            WHERE `r`.`state` = 1 AND " . MCC_RESIDENT_FREE_SQL . "
            ORDER BY `g`.`gangID` IS NOT NULL, (SELECT COUNT(*) FROM `v4_resident_bonds` AS `b` WHERE `b`.`resident` = `r`.`userid`), `r`.`came` DESC LIMIT 1", [], 0);
    }
    if ($id === 0) {
        return 0;
    }
    $gang = (int)$db->value('SELECT `gangID` FROM `gangs` WHERE `gangPRESIDENT` = ?', [$id], 0);
    if ($gang > 0) {
        resident_gang_fold($gang);
    }
    $open = "`status` = 'open' AND (`target` = ? OR `placer` = ?)";
    $placed = array_map('intval', array_column($db->all("SELECT DISTINCT `placer` FROM `v3_bounties` WHERE {$open}", [$id, $id]), 'placer'));
    $db->transaction(function () use ($db, $id, $open, $placed): void {
        bounty_lock($id, ...$placed);                                    // their money is on its way back to them
        $u = $db->row('SELECT `userid`, `username`, `gang`, `money` FROM `users` WHERE `userid` = ? FOR UPDATE', [$id]);
        foreach ($db->all("SELECT * FROM `v3_bounties` WHERE {$open} ORDER BY `id` FOR UPDATE", [$id, $id]) as $b) {
            bounty_end($b, 'withdrawn', e((string)$u['username']) . ' has left the city, and the poster has come down.');
        }
        foreach ($GLOBALS['mcc_resident_departs'] as $clear) {
            $clear($id);
        }
        $db->exec('DELETE FROM `v3_stall_stock` WHERE `userid` = ?', [$id]);
        $db->exec('DELETE FROM `v3_stalls` WHERE `userid` = ?', [$id]);
        $db->exec('DELETE FROM `itemmarket` WHERE `imADDER` = ?', [$id]);
        want_drop($id);
        $db->exec("UPDATE `v3_auctions` SET `status` = 'cancelled' WHERE `seller` = ? AND `status` = 'open' AND `bidder` = 0", [$id]);
        $db->exec('DELETE FROM `inventory` WHERE `inv_userid` = ?', [$id]);
        $db->exec('DELETE FROM `v3_stock_holdings` WHERE `userid` = ?', [$id]);
        $db->exec('DELETE FROM `v4_share_orders` WHERE `userid` = ?', [$id]);
        $db->exec('DELETE FROM `v3_travel` WHERE `userid` = ?', [$id]);
        $db->exec('DELETE FROM `events` WHERE `evUSER` = ?', [$id]);
        if ((int)$u['gang'] > 0) {
            $g = $db->row('SELECT * FROM `gangs` WHERE `gangID` = ? FOR UPDATE', [(int)$u['gang']]);
            if ($g !== null) {
                gang_remove($g, $id);
            }
        }
        // nowhere: no list of a city's people, no street and no fight can reach them
        $db->exec('UPDATE `users` SET `location` = 0, `gang` = 0, `hospital` = 0, `jail` = 0, `new_events` = 0 WHERE `userid` = ?', [$id]);
        $db->exec("UPDATE `v4_residents` SET `state` = 0, `due` = ?, `doing` = '' WHERE `userid` = ?", [time(), $id]);
        resident_book('left');
    });
    return $id;
}

/** For the staff page: up to $n arrivals or departures at once. Returns how the number changed. */
function resident_move_in(int $n): int
{
    global $db;
    $s = resident_settings();
    $done = 0;
    $db->run("SELECT GET_LOCK(CONCAT('mcc_residents', '_', LEFT(MD5(DATABASE()), 16)), 5)");
    $db->transaction(function () use ($db, $s, $n, &$done): void {
        $here = (int)$db->value('SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 1');
        $want = resident_want($s['target'], resident_players());
        while ($n-- > 0 && $here !== $want && ($here < $want ? resident_arrive($here) : resident_depart()) > 0) {
            $done += $here < $want ? 1 : -1;
            $here += $here < $want ? 1 : -1;
        }
    });
    $db->run("DO RELEASE_LOCK(CONCAT('mcc_residents', '_', LEFT(MD5(DATABASE()), 16)))");
    return $done;
}
