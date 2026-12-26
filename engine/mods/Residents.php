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
 * chat, hold no gold, and take no part in leaderboards, contests, the lottery or prizes.
 * They do stand for Don, vote and govern, by the players' rules (ResidentHall.php).
 *
 * They live by the players' rules: every step goes through the same functions a page calls. A few of them get a turn
 * each round (resident_round, engine/mods/Clock.php), inside a time limit, whoever's request that round follows.
 *
 * ResidentTrade.php: prices, the market, auctions, shares. ResidentLife.php: work, the gym, travel, fights, memory, jobs
 * for players. ResidentWork.php: who has a job for you today. ResidentGangs.php: their gangs. ResidentWars.php: and their wars. ResidentGear.php: how strong they are and what they carry. ResidentCare.php: medicine. ResidentTies.php: feuds, and who hangs up their coat. ResidentRaces.php: the race wall. ResidentPawns.php: the pawnbroker's window. ResidentLives.php and ResidentHouses.php: whom they marry, who comes after them, and the great houses. ResidentView.php: what is shown. engine/residents/words.php: the words.
 *
 * ANOTHER MODULE JOINS IN by calling these as it loads (engine/ResidentHooks.php):
 *
 * resident_does('crime', 2, fn (array $r, array $u, array $marks): bool => ..., 'Up to something')
 *     One more thing to do with a turn. The number is its weight in the draw beside those in resident_live() (work, train and market
 *     come to about 6), or one for each trade: ['boxer' => 4, '' => 1]. $r is their row in v4_residents, $u in `users`, both from before the
 *     turn. It runs as them (resident_as), inside the turn's transaction, and never waits for a lock: a held row undoes the whole turn. True: it
 *     was done, and is what they were last seen doing, in the words given. False: they do something else. The names in resident_live() are taken.
 * resident_house_step('firms', 3600, function (array &$m): void { ... })
 *     Work that is nobody's turn, at most once in so many seconds. It runs outside any transaction and as nobody in particular, up to three a round,
 *     whichever has waited longest, holding the residents' lock: so keep it short, and open transactions of its own. A held row is not waited
 *     for here either. $m are the marks (one short JSON row): keep a value under your own key, and leave the others be. When it goes
 *     wrong what it did to them is dropped, and it is tried again within five minutes.
 * resident_on_depart(function (int $id): void { ... })
 *     Clear up after one who leaves, inside the departure's transaction. They are locked and still in their city and their gang. Players it has
 *     to lock come lowest number first. If it throws, they stay.
 */
const MCC_RESIDENT_MARK = '(resident)';
const MCC_RESIDENT_TARGET = 10000;         // residents in an empty city, unless the staff page says otherwise
const MCC_RESIDENT_MOST = 10000;           // there are never more than this...
const MCC_RESIDENT_MOST_ALONE = 1000;      // ...and nobody comes to join this many while clock.php is not running, or cannot keep up (resident_may_come())
const MCC_RESIDENT_ROOM = 50;              // players seen in the last MCC_RESIDENT_ACTIVE_DAYS there is room for besides...
const MCC_RESIDENT_PER_PLAYER = 1;         // ...and residents who make way for each one after that
const MCC_RESIDENT_ACTIVE_DAYS = 3;
const MCC_RESIDENT_TURN = [1800, 3600];    // seconds between one resident's turns, when there is time for them all...
const MCC_RESIDENT_CROWD = [400, [2700, 5400]];        // ...and when there are more than so many of them...
const MCC_RESIDENT_THRONG = 4000;          // ...and from here on the time between turns grows with their number, so that a host never has more than some forty a minute to see to, unless it has shown that it can carry more (MCC_RESIDENT_PACE). Those in a gang keep the pace of a crowd, a war waits for nobody, until more than this are in one
const MCC_RESIDENT_PACE = [2.5, 0.1, 0.3, 0.5];     // a throng lives up to this many times as fast, never faster than a crowd does; every ten minutes it is so much more at most, or so much less, and the turns may take this part of the timer's round (resident_pace_next())
const MCC_RESIDENT_LATE = 20;              // nobody new comes while more than one in so many is ten minutes late for their turn: the host has as many as it can carry
const MCC_RESIDENT_AWAKE = 15;             // hours of the day they are about
const MCC_RESIDENT_MOVE = 120;             // seconds between one arrival or departure and the next...
const MCC_RESIDENT_RUSH = [20, 3, 40];     // ...but when more than so many are missing or too many, this many come or go in every round, or this many when the timer does it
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
    return (int)$db->value('SELECT COUNT(*) FROM `users` WHERE `laston` > ? AND `user_level` <> 0' . cast_not_sql('`userid`'), [time() - MCC_RESIDENT_ACTIVE_DAYS * 86400]);
}

/** How many residents are here now. Counted once, however often it is asked, until one comes or goes (resident_here_new()) or a round begins or ends (resident_run). */
function resident_here_count(): int
{
    global $db;
    return $GLOBALS['mcc_resident_here'] ??= (int)$db->value('SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 1', [], 0);
}

/** One has come or gone: whoever asks next counts again. */
function resident_here_new(): void
{
    unset($GLOBALS['mcc_resident_here']);
}

/** How many residents there should be with this many players about. */
function resident_want(int $target, int $players): int
{
    return max(0, $target - MCC_RESIDENT_PER_PLAYER * max(0, $players - MCC_RESIDENT_ROOM));
}

/**
 * $n residents picked blind, each as likely as the next: their numbers, in no order. $and: what else is asked of them, as SQL about `r` (v4_residents)
 * and `u` (users), with its values. A handful of numbers is drawn and looked up by key, so ten thousand of them cost no more than a hundred;
 * only when too few of those will do is everybody asked.
 */
function resident_some(int $n, string $and = '', array $with = []): array
{
    global $db;
    $ends = $db->row('SELECT MIN(`userid`) AS `first`, MAX(`userid`) AS `last` FROM `v4_residents`');
    if ($n < 1 || $ends === null || $ends['last'] === null) {
        return [];
    }
    $sql = 'SELECT `r`.`userid` FROM `v4_residents` AS `r`' . (str_contains($and, '`u`.') ? ' INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid`' : '') . ' WHERE `r`.`state` = 1' . ($and === '' ? '' : " AND {$and}");
    $draw = [];
    for ($i = 28 + 12 * $n; $i > 0; $i--) {
        $draw[random_int((int)$ends['first'], (int)$ends['last'])] = true;
    }
    $got = $db->all($sql . ' AND `r`.`userid` IN (' . implode(', ', array_keys($draw)) . ')', $with);
    shuffle($got);
    if (count($got) < $n) {
        $got = $db->all($sql . " ORDER BY RAND() LIMIT {$n}", $with);
    }
    return array_map('intval', array_column(array_slice($got, 0, $n), 'userid'));
}

/** Up to $n residents who are in this city now: rows of userid and username. The same $seed picks the same ones, for as long as they are here; another picks others. */
function resident_locals(int $city, string $seed, int $n): array
{
    global $db;
    // the tent's fighters are in the same key, and drop out afterwards: hence a few more than are asked for
    return $db->all('SELECT `u`.`userid`, `u`.`username` FROM (SELECT `userid`, CRC32(CONCAT(`userid`, ?)) AS `lot` FROM `users` WHERE `location` = ? AND `user_level` = 0 ORDER BY `lot` LIMIT ' . ($n + 40) . ') AS `one`
        INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `one`.`userid` AND `r`.`state` = 1 INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` ORDER BY `one`.`lot` LIMIT ' . $n, ["|{$seed}", $city]);
}

/** Whether this is the host's timer at work and nobody's page: clock.php, also where the host can only fetch its address, or an older line for the command line. */
function resident_timed(): bool
{
    return PHP_SAPI === 'cli' || defined('MCC_CITY_CLOCK');
}

/** Whether the city can take one more than $here. Up to a thousand always; after that only while the host's timer runs, and only as long as nobody has to wait for their turn. */
function resident_may_come(int $here): bool
{
    global $db;
    if ($here < MCC_RESIDENT_MOST_ALONE) {
        return true;
    }
    $now = time();
    return (int)$db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_clock_at'", [], 0) > $now - MCC_CLOCK_SEEN
        && (int)$db->value('SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 1 AND `due` <= ?', [$now - 600]) * MCC_RESIDENT_LATE <= $here;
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
    static $have = [], $read = 0.0;
    if (microtime(true) - $read > 3) {                                  // one who has just come is counted below: forty of them at once need not go through ten thousand rows each
        $have = array_column($db->all('SELECT `u`.`level`, COUNT(*) AS `n` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`state` = 1 GROUP BY `u`.`level`'), 'n', 'level');
        $read = microtime(true);
    }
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
    $level = $few[random_int(0, count($few) - 1)];
    $have[$level] = ($have[$level] ?? 0) + 1;
    return $level;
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

/** Run some of the residents' business without waiting for locks, and without its trouble becoming the page's. Inside another of these the database is not told again, nor told to wait before the outer one is over. */
function resident_quietly(callable $do): mixed
{
    global $db;
    $was = $GLOBALS['mcc_db_throw'] ?? false;
    $inside = $GLOBALS['mcc_resident_hush'] ?? false;
    $GLOBALS['mcc_db_throw'] = $GLOBALS['mcc_resident_hush'] = true;
    try {
        $inside || $db->run('SET SESSION innodb_lock_wait_timeout = 0');
        return $do();
    } catch (Throwable $e) {
        // 1205: somebody else holds the row. That is ordinary, and their turn comes round again
        if (!str_starts_with($e->getMessage(), '1205') && !str_starts_with($e->getMessage(), '1213')) {
            error_log('Residents: ' . $e->getMessage() . ' in ' . basename($e->getFile()) . ':' . $e->getLine());
        }
        return null;
    } finally {
        $GLOBALS['mcc_db_throw'] = $was;
        $GLOBALS['mcc_resident_hush'] = $inside;
        $inside || $db->run('SET SESSION innodb_lock_wait_timeout = ' . MCC_DB_WAIT);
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
    arsort($late);
    foreach ($late as $key => $_) {                                      // one that says it has nothing to do gives up its place, and is asked again next time
        $due = $GLOBALS['mcc_resident_steps'][$key]['due'] ?? null;
        if ($due !== null && !$due($m)) {
            unset($late[$key]);
            continue;
        }
        break;
    }
    if (!$late) {
        return '';
    }
    $key = (string)array_key_first($late);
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

/** At most one of these a round: people arrive, somebody leaves, prices are worked out again, or old lines are cleared. $left: how much time there is for arrivals; without it there is enough. */
function resident_housekeeping(array $s, ?callable $left = null): void
{
    global $db;
    $now = time();
    $m = $s['marks'];
    $left ??= fn (): float => 1.0;
    if (empty($m['filled']) && ($m['fill'] ?? 0) <= $now - 60) {                                          // a new game should not stand empty for its first players: ten a minute until it is full, or forty from the timer
        $here = resident_here_count();
        $want = min(MCC_RESIDENT_MOST_ALONE, resident_want($s['target'], resident_players()));       // the rest of a throng comes further down, beside all the other work
        for ($n = max(0, min(resident_timed() ? 40 : 10, $want - $here)); $n > 0 && $left() > 0; $n--) {
            resident_arrive($here++);
        }
        $m['filled'] = $here >= $want ? 1 : 0;
        $m['fill'] = $now;
        resident_marks_keep($m);
        return;
    }
    if (($m['seen'][2] ?? 0) < $now - MCC_RESIDENT_WAIT) {              // listings up to seen[0] have been there long enough for players to have had first pick
        $m['seen'] = [$m['seen'][1] ?? 0, (int)$db->value('SELECT COALESCE(MAX(`imID`), 0) FROM `itemmarket`'), $now];
        $m['players'] = resident_players();
        $m['ganged'] = (int)$db->value('SELECT COUNT(*) FROM `users` FORCE INDEX (`v5_seek`) WHERE `user_level` = 0 AND `gang` > 0');         // for resident_gap()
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
    $here = resident_here_count();
    $want = resident_want($s['target'], (int)($m['players'] ?? 0));
    if ($here < $want && !resident_may_come($here)) {
        return;
    }
    if (!empty($m['filled']) && abs($want - $here) > MCC_RESIDENT_RUSH[0]) {
        $n = min(abs($want - $here), MCC_RESIDENT_RUSH[resident_timed() ? 2 : 1]);                      // never past the number there should be: the same people would come and go for ever
        if ($here < $want && $here < MCC_RESIDENT_MOST_ALONE) {
            $n = min($n, MCC_RESIDENT_MOST_ALONE - $here);              // whether there may be more is asked again there
        }
        for (; $n > 0 && $left() > 0 && ($here < $want ? resident_arrive($here) : resident_depart()) > 0; $n--);
        return;
    }
    if (($m['move'] ?? 0) <= $now - MCC_RESIDENT_MOVE) {
        if ($here !== $want) {
            $here < $want ? resident_arrive($here) : resident_depart();
            $m['move'] = $now;
            resident_marks_keep($m);
        }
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
        resident_here_new();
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
    [$weapon, $armour] = [resident_gear_pick('weapon', $level, $trade), resident_gear_pick('armor', $level, $trade)];
    $id = (int)$db->transaction(function () use ($db, $full, $level, $home, $woman, $weapon, $armour, $trade, $temper, $ambition, $w): int {
        $hp = 50 + 50 * $level;
        $now = time();
        // a password nobody was ever told, and a login name no form accepts: nobody can log in as a resident
        $id = $db->insert('users', ['username' => $full, 'login_name' => 'npc_' . bin2hex(random_bytes(6)), 'userpass' => bin2hex(random_bytes(30)), 'level' => $level, 'exp' => random_int(0, (int)(resident_exp_need($level) * 0.9)), 'user_level' => 0, 'money' => intdiv(resident_pocket($level), 3), 'energy' => 10 + 2 * $level, 'maxenergy' => 10 + 2 * $level,
            'will' => 100, 'maxwill' => 100, 'brave' => 3 + 2 * $level, 'maxbrave' => 3 + 2 * $level, 'hp' => $hp, 'maxhp' => $hp, 'location' => $home, 'gender' => $woman ? 'Female' : 'Male', 'signedup' => $now, 'bankmoney' => -1,
            'equip_primary' => $weapon, 'equip_armor' => $armour, 'display_pic' => '', 'staffnotes' => '', 'voted' => '', 'user_notepad' => '']);
        if (resident_second($id, $level)) {
            $db->exec('UPDATE `users` SET `equip_secondary` = ? WHERE `userid` = ?', [resident_gear_pick('weapon', $level, $trade, $weapon), $id]);
        }
        $db->insert('userstats', ['userid' => $id] + resident_stats(resident_grade($id, $level), $level, $w['tempers'][$temper][2]) + ['labour' => 10 + 5 * $level, 'IQ' => 10 + 5 * $level]);
        $job = $w['ambitions'][$ambition];
        $rival = (int)($db->value('SELECT `userid` FROM `v4_residents` WHERE `rival` = 0 AND `state` = 1 AND `home` = ? ORDER BY RAND() LIMIT 1', [$home]) ?? resident_some(1, '`r`.`home` = ?', [$home])[0] ?? 0);      // somebody with nobody to dislike, before anybody else: there are never many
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
    resident_here_new();
    return $id;
}

/** Nobody is counting on `r`, a resident: nothing a player is in the middle of with them (engine/mods/Among.php), no lot with their bid on it or a bid on theirs, no job a player has on that needs them, no fight they are in, no ballot they are on and no office they hold. */
const MCC_RESIDENT_FREE_SQL = "NOT EXISTS (SELECT 1 FROM `v4_among_kept` AS `ak` WHERE `ak`.`resident` = `r`.`userid`) AND `r`.`userid` NOT IN (SELECT `ab`.`bidder` FROM `v3_auctions` AS `ab` WHERE `ab`.`status` = 'open') AND `r`.`userid` NOT IN (SELECT `ac`.`seller` FROM `v3_auctions` AS `ac` WHERE `ac`.`status` = 'open' AND `ac`.`bidder` > 0)
            AND NOT EXISTS (SELECT 1 FROM `v4_resident_jobs` AS `j` WHERE `j`.`state` = 'open' AND `j`.`resident` = `r`.`userid`) AND NOT EXISTS (SELECT 1 FROM `v4_resident_jobs` AS `js` WHERE `js`.`state` = 'open' AND `js`.`kind` = 'settle' AND `js`.`ref` = `r`.`userid`)
            AND NOT EXISTS (SELECT 1 FROM `v4_fights` AS `f` WHERE `f`.`defender` = `r`.`userid` AND `f`.`state` IN ('on', 'won'))
            AND NOT EXISTS (SELECT 1 FROM `v4_hall_candidates` AS `hc` WHERE `hc`.`userid` = `r`.`userid` AND `hc`.`settled` = 0) AND NOT EXISTS (SELECT 1 FROM `v4_hall_terms` AS `ht` WHERE `ht`.`userid` = `r`.`userid` AND `ht`.`closed` = 0 AND `ht`.`ousted` = 0)";
/** And nobody is watching them (GodChosen.php): asked of whoever is to leave the city for good, and of nobody else. */
const MCC_RESIDENT_GO_SQL = MCC_RESIDENT_FREE_SQL . '
            AND NOT EXISTS (SELECT 1 FROM `v4_god_chosen` AS `gc` WHERE `gc`.`userid` = `r`.`userid` AND `gc`.`ended` = 0)';

/** Send one away, those no player knows first. They take their goods off the market and are not seen again until the city needs them. */
function resident_depart(int $id = 0): int
{
    global $db;
    if ($id === 0) {
        // nearly always there is somebody no player has met, with nothing to look after: the last of those to come
        $id = (int)$db->value("SELECT `r`.`userid` FROM `v4_residents` AS `r` WHERE `r`.`state` = 1 AND " . MCC_RESIDENT_GO_SQL . "
            AND NOT EXISTS (SELECT 1 FROM `v4_resident_bonds` AS `b` WHERE `b`.`resident` = `r`.`userid`) AND NOT EXISTS (SELECT 1 FROM `gangs` AS `g` WHERE `g`.`gangPRESIDENT` = `r`.`userid`)
            AND NOT EXISTS (SELECT 1 FROM `v4_firms` AS `o` WHERE `o`.`owner` = `r`.`userid`) AND NOT EXISTS (SELECT 1 FROM `v3_bounties` AS `y` WHERE `y`.`target` = `r`.`userid` AND `y`.`status` = 'open') ORDER BY `r`.`came` DESC, `r`.`userid` DESC LIMIT 1", [], 0);
    }
    if ($id === 0) {
        // not while they hold the top bid on a lot, whoever a player has paid a fee to have found last of all, and presidents late, and owners of companies before them: their people have to be seen to
        $id = (int)$db->value("SELECT `r`.`userid` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` LEFT JOIN `gangs` AS `g` ON `g`.`gangPRESIDENT` = `r`.`userid`
            WHERE `r`.`state` = 1 AND " . MCC_RESIDENT_GO_SQL . "
            ORDER BY EXISTS (SELECT 1 FROM `v3_bounties` AS `y` WHERE `y`.`target` = `r`.`userid` AND `y`.`status` = 'open' AND `y`.`placer` NOT IN (SELECT `userid` FROM `v4_residents`)), `g`.`gangID` IS NOT NULL, EXISTS (SELECT 1 FROM `v4_firms` AS `o` WHERE `o`.`owner` = `r`.`userid`), (SELECT COUNT(*) FROM `v4_resident_bonds` AS `b` WHERE `b`.`resident` = `r`.`userid`), `r`.`came` DESC LIMIT 1", [], 0);
    }
    if ($id === 0) {
        return 0;
    }
    life_hand_over($id);                                                 // to whom they picked, if they had picked somebody (engine/mods/ResidentLives.php)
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
    resident_here_new();
    return $id;
}

/** For the staff page: up to $n arrivals or departures at once, each a piece of work of its own, for twenty seconds at most. Returns how the number changed. */
function resident_move_in(int $n): int
{
    global $db;
    $s = resident_settings();
    $done = 0;
    if ((int)$db->value("SELECT GET_LOCK(CONCAT('mcc_residents', '_', LEFT(MD5(DATABASE()), 16)), 5)") !== 1) {
        return 0;
    }
    try {
        $until = microtime(true) + 20;
        resident_here_new();                                             // as it is now that nobody else moves them
        $here = resident_here_count();
        $want = resident_want($s['target'], resident_players());
        if ($here < $want && $here + $n > MCC_RESIDENT_MOST_ALONE && !resident_may_come(max($here, MCC_RESIDENT_MOST_ALONE))) {
            $n = max(0, MCC_RESIDENT_MOST_ALONE - $here);
        }
        while ($n-- > 0 && $here !== $want && microtime(true) < $until && ($here < $want ? resident_arrive($here) : resident_depart()) > 0) {
            $done += $here < $want ? 1 : -1;
            $here += $here < $want ? 1 : -1;
        }
    } finally {
        $db->run("DO RELEASE_LOCK(CONCAT('mcc_residents', '_', LEFT(MD5(DATABASE()), 16)))");
    }
    return $done;
}
