<?php
declare(strict_types=1);

/**
 * LMCodes: the insider. What an honest job lets somebody do that nobody else in the city can.
 *
 * 1. WHAT YOU KNOW. A shift (Careers.php), and in a smaller way a day at a player's company (Business.php), brings points; at 100
 *    something turns up: a tip, a key, a uniform, a blind eye or a paper, that is true, dated, and has one owner (v4_insider_know).
 *    Which sort depends on where at work they keep their eyes. It is good for one thing, once (MCC_INSIDER_FORMS):
 *      a heist     points on every phase they lead, on that heist and no other, through bonus_provide(). The cap is Bonus.php's.
 *      a score     one of its preparations, done; it takes one of the five places as any other would
 *      the gang    turns at one strand of the operation, one such piece an operation; a strand stops at 100 as ever
 *      a trial     one piece of evidence that stands is shaken, one a case
 *      the law     a little heat off; or their own inside job, one a job; or sold; or given to the boss; or kept quiet about, which is noticed too
 *
 * 2. THE DOUBLE LIFE. The big job at their own workplace. Every shift gives an hour to get ready in, and gives the place's own detective
 *    a day. What is done leaves a trace, which is laid at somebody's door: theirs, as often as the button says, or a colleague's. A
 *    detective counts one sort of trace for more, and the page says which. At MCC_INSIDER_TAKEN a colleague is taken for it, and the
 *    player speaks up or does not; whoever is let go comes back weeks later to talk about it. Then a night of three moments, and
 *    three more shifts to sit through, or a door to leave by. Ends: 'stay' rich and still employed, 'gone', 'sacked', 'court'.
 *
 * 3. REQUESTS. Somebody without the job posts what they are looking for. The money is held here. Whoever works there answers without a
 *    name, until they choose to give one. Nothing in a request is typed. After MCC_INSIDER_NPC_AFTER somebody computer-run answers.
 *
 * NO ROUTE FOR WEALTH. An answer pays at most MCC_INSIDER_PAY_MOST of the answerer's own day's work and loses a tenth, accounts that share a
 * device or an address cannot answer each other (Accounts.php; neither is told who the other is), the same two can deal once in a week,
 * and what was bought cannot be sold again. Company tills are never touched: the big job is only for the city's own firms.
 *
 * MONEY. Something turns up every second or third shift and is worth 5 to 8% of a day's work sold, more to a buyer who wants it that day. The
 * big job is MCC_INSIDER_HAUL days' work for about twelve shifts, three of them sat out, and two weeks' rest; a careful player keeps two
 * thirds of it. tools/dev/insider_sim.php plays it: about an eighth of a day's work a day in all, some two fifths of what the big scores bring.
 *
 * Every change locks the player, then their row here. The page sends `seq`, so what is pressed twice happens once.
 */
const MCC_INSIDER_FORMS = [      // name; percent of a day's work it sells for; points on a heist; what it is on a score; the strand it helps in an operation; whether a court and the law care; days it keeps
    'tip' => ['name' => 'A tip', 'worth' => 7, 'heist' => 7, 'prep' => 'insider', 'strand' => 'scout', 'court' => false, 'heat' => false, 'keeps' => [3, 5]],
    'key' => ['name' => 'A key', 'worth' => 8, 'heist' => 6, 'prep' => 'key', 'strand' => 'tools', 'court' => false, 'heat' => false, 'keeps' => [4, 7]],
    'coat' => ['name' => 'A uniform', 'worth' => 5, 'heist' => 5, 'prep' => 'uniform', 'strand' => 'scout', 'court' => false, 'heat' => false, 'keeps' => [5, 8]],
    'eye' => ['name' => 'A blind eye', 'worth' => 6, 'heist' => 0, 'prep' => 'barrel', 'strand' => 'away', 'court' => true, 'heat' => true, 'keeps' => [3, 5]],
    'file' => ['name' => 'A paper', 'worth' => 7, 'heist' => 4, 'prep' => '', 'strand' => 'away', 'court' => true, 'heat' => false, 'keeps' => [6, 9]],
];
const MCC_INSIDER_LOCKER = 4;                 // pieces from work that can be held at once
const MCC_INSIDER_START = 75;                 // points on the first day here, so the first shift brings something
const MCC_INSIDER_SHIFT = [20, 0.3];          // points for a shift, and for each of standing
const MCC_INSIDER_DAY = 15;                   // points for a day at a company
const MCC_INSIDER_BEHIND = 7;                 // shifts that count at most, when somebody has not looked for a while
const MCC_INSIDER_SPOT = 75;                  // percent that it is from where they were looking
const MCC_INSIDER_TURN = 30;                  // tenths of a turn it is worth to an operation
const MCC_INSIDER_COOL = 15;                  // points of heat
const MCC_INSIDER_WARN = [6, 10];             // standing for telling the boss, and talk it takes away
const MCC_INSIDER_KEEP = [2, 25];             // standing for saying nothing, and points towards the next
/** Who buys: name, face, percent of the worth, talk it makes, one time in a hundred they are seen, what they are like. */
const MCC_INSIDER_BUYERS = [
    'sable' => ['Osric Sable', 117, 120, 12, 0, 'Imports things. Pays best, and does it within the week, so that everybody at work can count back to you.'],
    'bell' => ['Mrs Bell Tarrant', 80, 75, 2, 0, 'Lends on jewellery. Pays less, waits a month, and has never known your name.'],
    'boy' => ['The boy with the bicycle', 146, 100, 0, 25, 'Works for somebody. Does not say whom, and whistles.'],
];
const MCC_INSIDER_WANTS = 40;                 // percent more for what a buyer is after today
const MCC_INSIDER_SEEN = 25;                  // talk when the boy is seen with you
// requests
const MCC_INSIDER_ASK_LEVEL = 3;
const MCC_INSIDER_ASK_PAYS = [6, 10, 16];     // percent of the asker's day's work
const MCC_INSIDER_ASK_OPEN = 2;               // requests at a time
const MCC_INSIDER_PAY_MOST = 20;              // percent of a day's work of whoever answers; what is over goes back
const MCC_INSIDER_PAY_CUT = 10;               // percent that stays with whoever carries the envelope
const MCC_INSIDER_PAIR = 7 * 86400;           // between two dealings of the same two people
const MCC_INSIDER_NPC_AFTER = 20 * 3600;
const MCC_INSIDER_BOUGHT_KEEPS = 5;           // days
// the big job
const MCC_INSIDER_BIG = ['level' => 5, 'standing' => 45, 'here' => 4];
const MCC_INSIDER_HAUL = 4;                   // days' work, if everything goes quietly
const MCC_INSIDER_HOURS = 2;                  // hours to get ready in that can be saved up
const MCC_INSIDER_ENERGY = 10;                // percent of the bar for one
const MCC_INSIDER_BRAVE = 50;                 // percent of the bar for the night
const MCC_INSIDER_TOP = 4;                    // how ready one thing can be...
const MCC_INSIDER_READY = 6;                  // ...and all three together before anybody goes, with none at nothing
const MCC_INSIDER_TRACE = [[8, 40], [18, 55]];           // careful and bold: how much it weighs, and percent that it is laid at your door
const MCC_INSIDER_METHOD = 1.6;               // times as much, when it is the sort the detective is good at
const MCC_INSIDER_PLANT = [20, 15, 70];       // laid at a colleague's door, off yours, percent that it works; if not it is on you
const MCC_INSIDER_LOW = 12;                   // off you, for an hour of plain work
const MCC_INSIDER_TAKEN = 60;                 // on a colleague, and they are taken for it
const MCC_INSIDER_SPOKE = 15;                 // on you, for speaking up
const MCC_INSIDER_LET = 30;                   // off you, for not
const MCC_INSIDER_NIGHT = [44, 10, 5, 6, -16];           // the chance: to begin with, for each step of readiness, one point off for this many on you, a colleague who owes you, the greedy way
const MCC_INSIDER_PARTS = [25, 45, 30];       // percent of the haul in each moment
const MCC_INSIDER_WAYS = [100, 135, 40];      // percent of that: quietly, greedily, and when it goes wrong
const MCC_INSIDER_SLIP = 15;                  // on you, for the first thing that goes wrong. The second is a hand on the shoulder
const MCC_INSIDER_SIT = 3;                    // shifts to sit through
const MCC_INSIDER_WAITS = 12 * 86400;         // after which it is settled whether they came to work or not
const MCC_INSIDER_COURT = 60;                 // named with this much on them, it is a court; under it, the door
const MCC_INSIDER_GONE = 80;                  // percent that somebody in a hurry gets for it
const MCC_INSIDER_REST = [14 * 86400, 3 * 86400];        // after a job, and after giving one up
const MCC_INSIDER_METHODS = ['things' => ['Counts things', 'Anything that moves an inch is worth more than half as much again.'], 'people' => ['Talks to people', 'Whatever you do with people is worth more than half as much again.'],
    'hours' => ['Watches the clock', 'Every minute that you cannot account for is worth more than half as much again.'], 'paper' => ['Reads everything', 'Whatever leaves a paper behind it is worth more than half as much again.']];
const MCC_INSIDER_ENDS = ['stay' => 'Rich, and still employed', 'gone' => 'Rich, and gone', 'sacked' => 'Shown the door', 'court' => 'Up before a judge', 'stop' => 'Thought better of it'];

function insider_book(): array
{
    return once('insider_book', fn (): array => require dirname(__DIR__) . '/insider/book.php');
}

function insider_folk(string $of): array
{
    return once('insider_folk', fn (): array => require dirname(__DIR__) . '/insider/folk.php')[$of];
}

/** A piece by its place in the books, "docks.0.2" or "f.club.1": ['form', 'name', 'text', 'trade' ('' for a company's), 'small'], or null. */
function insider_piece(string $what): ?array
{
    $at = explode('.', $what);
    $small = $at[0] === 'f';
    $p = $small ? (insider_folk('firms')[$at[1] ?? ''][(int)($at[2] ?? 0)] ?? null) : (insider_book()[$at[0]]['spots'][(int)($at[1] ?? 0)][2][(int)($at[2] ?? 0)] ?? null);
    return $p === null ? null : ['form' => $p[0], 'name' => $p[1], 'text' => $p[2], 'trade' => $small ? '' : $at[0], 'small' => $small];
}

/** The sorts of thing one trade can turn up. */
function insider_forms_of(string $trade): array
{
    return array_values(array_unique(array_merge(...array_map(fn (array $s): array => array_column($s[2], 0), insider_book()[$trade]['spots']))));
}

// ---- the rows

/** The player, their work, and their row here, in one query. Without $lock it only reads. 'j' is the city job they hold now (0 if none), 'f' the kind of company they have a post in. */
function insider_me(int $userid, bool $lock = false): array
{
    global $db;
    $new = false;
    if ($lock) {
        $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $new = $db->exec("INSERT IGNORE INTO `v4_insider` (`userid`, `points`, `plan`) VALUES (?, ?, '')", [$userid, MCC_INSIDER_START]) === 1;
        $db->value('SELECT `userid` FROM `v4_insider` WHERE `userid` = ? FOR UPDATE', [$userid]);
    }
    $r = $db->row("SELECT `u`.`username`, `u`.`level`, `u`.`job` AS `j`, `u`.`jail`, `u`.`hospital`, `u`.`energy`, `u`.`maxenergy`, `u`.`brave`, `u`.`maxbrave`, `u`.`gang`, `u`.`location`, `j`.`jNAME` AS `firm`,
            `c`.`job` AS `cjob`, `c`.`trade`, `c`.`standing`, `c`.`here`, `c`.`total`, `c`.`shift` <> '' AS `busy`, COALESCE(`p`.`amount`, 0) AS `worked`, `f`.`kind` AS `f`, `f`.`name` AS `company`, `i`.*
        FROM `users` AS `u` LEFT JOIN `jobs` AS `j` ON `j`.`jID` = `u`.`job` LEFT JOIN `v4_career` AS `c` ON `c`.`userid` = `u`.`userid` LEFT JOIN `v3_progress` AS `p` ON `p`.`userid` = `u`.`userid` AND `p`.`stat` = 'shifts'
        LEFT JOIN `v4_firm_staff` AS `s` ON `s`.`userid` = `u`.`userid` LEFT JOIN `v4_firms` AS `f` ON `f`.`id` = `s`.`firm` LEFT JOIN `v4_insider` AS `i` ON `i`.`userid` = `u`.`userid` WHERE `u`.`userid` = ?", [$userid]) ?? [];
    $out = ['userid' => $userid, 'new' => $new || ($r['userid'] ?? null) === null];
    foreach (['level', 'j', 'jail', 'hospital', 'energy', 'maxenergy', 'brave', 'maxbrave', 'gang', 'location', 'cjob', 'standing', 'here', 'total', 'busy', 'worked', 'eye', 'shifts', 'days', 'points', 'talk', 'rest', 'seq'] as $k) {
        $out[$k] = (int)($r[$k] ?? 0);
    }
    foreach (['username', 'firm', 'trade', 'f', 'company'] as $k) {
        $out[$k] = (string)($r[$k] ?? '');
    }
    foreach (['folk', 'seen'] as $k) {
        $out[$k] = json_decode((string)($r[$k] ?? ''), true) ?: [];
    }
    $out['plan'] = living_unpack($r['plan'] ?? '') ?? [];                              // the firm's name is in it, which may have an accent
    $out['employed'] = $out['j'] > 0 && $out['cjob'] === $out['j'] && isset(insider_book()[$out['trade']]);
    $out['done'] = $out['total'] - $out['busy'];                                       // shifts that are over
    if ($out['new']) {
        $out['points'] = MCC_INSIDER_START;
        $out['shifts'] = max(0, $out['done'] - 1);                                     // the last one counts: somebody who has worked here for years saw something yesterday
        $out['days'] = max(0, $out['worked'] - 1);
    }
    return $out;
}

function insider_save(array $me): void
{
    global $db;
    $db->exec('UPDATE `v4_insider` SET `eye` = ?, `shifts` = ?, `days` = ?, `points` = ?, `talk` = ?, `rest` = ?, `seq` = `seq` + 1, `folk` = ?, `seen` = ?, `plan` = ? WHERE `userid` = ?',
        [$me['eye'], $me['shifts'], $me['days'], $me['points'], max(0, min(100, $me['talk'])), $me['rest'], json_encode((object)$me['folk']), json_encode(array_values($me['seen'])), $me['plan'] ? living_pack($me['plan']) : '', $me['userid']]);
}

/**
 * Change something, once. $work gets the player's locked row and a list for what is to happen once it is settled. It returns what
 * came of it, as an array, or a sentence saying why not, which undoes all that it did. $also: other players to lock, all in order of number.
 * What the shifts since the last look brought is settled first and stays settled, whatever $work says: a verdict that a refusal undid could be
 * rolled again. It is left in $GLOBALS['mcc_insider_news'] for the page to tell.
 */
function insider_do(int $userid, ?int $seq, callable $work, array $also = []): array|string
{
    global $db;
    $out = 'Nothing happened.';
    $after = [];
    $news = null;
    $db->attempt(function () use ($db, $userid, $seq, $work, $also, &$out, &$after, &$news): bool {
        $after = $later = [];
        $news = null;
        if ($also) {
            $ids = array_values(array_unique([$userid, ...array_map('intval', $also)]));
            $db->all('SELECT `userid` FROM `users` WHERE `userid` IN (' . implode(', ', array_fill(0, count($ids), '?')) . ') ORDER BY `userid` FOR UPDATE', $ids);
        }
        $me = insider_me($userid, true);
        if ($seq !== null && $me['seq'] !== $seq) {
            $out = 'That had already happened. This is how things stand now.';
            return false;
        }
        $behind = insider_behind($me);
        insider_notice($me, $later);
        $news = $me['news'];
        $settled = [$me, $later];
        $db->attempt(function () use ($work, &$me, &$later, &$out): bool {
            $out = $work($me, $later);
            return is_array($out);
        });
        if (!is_array($out)) {
            if (!$behind) {
                return false;
            }
            [$me, $later] = $settled;
        }
        insider_save($me);
        $after = $later;
        return true;
    });
    if ($news !== null) {
        $GLOBALS['mcc_insider_news'] = $news;
    }
    array_map(fn (callable $f) => $f(), $after);
    return $out;
}

/** Whether there is anything to count since the last look: no query, for a page that has just read insider_me(). */
function insider_behind(array $me): bool
{
    return $me['new'] || ($me['employed'] && $me['done'] > $me['shifts']) || ($me['f'] !== '' && $me['worked'] > $me['days'])
        || ($me['plan'] && ($me['plan']['job'] !== ($me['employed'] ? $me['j'] : 0) || insider_over($me['plan'])));
}

/** Whether the time to sit through is up by the calendar. */
function insider_over(array $plan): bool
{
    return $plan['step'] === 'after' && $plan['night_at'] < time() - MCC_INSIDER_WAITS;
}

/** Look around. Returns what turned up: pieces, and what became of the big job. */
function insider_arrive(int $userid): array
{
    $got = insider_do($userid, null, fn (array &$me): array => $me['news'] ?? []);
    return is_array($got) ? $got : [];
}

/** Count the shifts since the last look: what was seen, an hour each to get ready in, and a day each for the detective. */
function insider_notice(array &$me, array &$later): void
{
    global $db;
    $shifts = $me['employed'] ? max(0, min(MCC_INSIDER_BEHIND, $me['done'] - $me['shifts'])) : 0;
    $days = $me['f'] !== '' ? max(0, min(MCC_INSIDER_BEHIND, $me['worked'] - $me['days'])) : 0;
    $me['shifts'] = $me['done'];
    $me['days'] = $me['worked'];
    $me['news'] = ['found' => [], 'end' => null, 'full' => false];
    $me['points'] += $shifts * (int)round(MCC_INSIDER_SHIFT[0] + MCC_INSIDER_SHIFT[1] * $me['standing']) + $days * MCC_INSIDER_DAY;
    $me['talk'] = max(0, $me['talk'] - 3 * $shifts);
    if ($shifts + $days > 0 && $me['points'] >= 100) {
        $held = (int)$db->value("SELECT COUNT(*) FROM `v4_insider_know` WHERE `userid` = ? AND `state` = 'held' AND `bought` = 0 AND `until` > ?", [$me['userid'], time()], 0);
        while ($me['points'] >= 100 && $held < MCC_INSIDER_LOCKER) {
            $what = insider_turns_up($me, $shifts > 0);
            if ($what === null) {
                break;
            }
            $me['points'] -= 100;
            $me['news']['found'][] = insider_give($me['userid'], $what);
            $held++;
        }
        $me['news']['full'] = $held >= MCC_INSIDER_LOCKER && $me['points'] >= 100;
    }
    $me['points'] = min(100, $me['points']);
    if ($me['plan']) {
        insider_days($me, $shifts, $later);
    }
}

/** Pick something they have not seen lately, from where they were looking if possible. */
function insider_turns_up(array &$me, bool $trade): ?string
{
    if (!$trade) {
        $all = array_map(fn (int $i): string => "f.{$me['f']}.{$i}", array_keys(insider_folk('firms')[$me['f']] ?? []));
    } else {
        $spots = insider_book()[$me['trade']]['spots'];
        $s = random_int(1, 100) <= MCC_INSIDER_SPOT ? min($me['eye'], count($spots) - 1) : array_rand($spots);
        $all = array_map(fn (int $i): string => "{$me['trade']}.{$s}.{$i}", array_keys($spots[$s][2]));
    }
    if (!$all) {
        return null;
    }
    $new = array_values(array_diff($all, $me['seen'])) ?: [$all[0]];
    $what = $new[random_int(0, count($new) - 1)];
    $me['seen'] = array_slice([...array_diff($me['seen'], [$what]), $what], $trade ? -9 : -1);
    return $what;
}

function insider_give(int $userid, string $what, int $bought = 0, ?int $until = null): int
{
    global $db;
    [$from, $to] = MCC_INSIDER_FORMS[insider_piece($what)['form']]['keeps'];
    return $db->insert('v4_insider_know', ['userid' => $userid, 'what' => $what, 'got' => time(), 'until' => $until ?? time() + random_int($from * 24, $to * 24) * 3600, 'bought' => $bought]);
}

/** What they hold: id => row with its piece. Anything promised to a heist that never happened, or that they left, comes back first. */
function insider_held(int $userid): array
{
    global $db;
    $now = time();
    $rows = $db->all("SELECT `k`.*, `c`.`role` FROM `v4_insider_know` AS `k` LEFT JOIN `v4_heist_crew` AS `c` ON `c`.`heist` = `k`.`ref` AND `c`.`userid` = `k`.`userid` AND `k`.`how` = 'heist'
        WHERE `k`.`userid` = ? AND `k`.`until` > ? AND (`k`.`state` = 'held' OR (`k`.`state` = 'used' AND `k`.`how` = 'heist')) ORDER BY `k`.`until`", [$userid, $now]);
    $out = [];
    foreach ($rows as $r) {
        if ($r['state'] === 'used' && ($r['role'] !== null || $db->exec("UPDATE `v4_insider_know` SET `state` = 'held', `how` = '', `ref` = 0, `mark` = NULL WHERE `id` = ? AND `state` = 'used'", [$r['id']]) !== 1)) {
            continue;
        }
        if (($p = insider_piece($r['what'])) !== null) {
            $out[(int)$r['id']] = ['id' => (int)$r['id'], 'until' => (int)$r['until'], 'bought' => (int)$r['bought']] + $p;
        }
    }
    return $out;
}

/** What came of the last few. */
function insider_past(int $userid, int $limit = 6): array
{
    global $db;
    return $db->all("SELECT `what`, `how`, `used` FROM `v4_insider_know` WHERE `userid` = ? AND `state` = 'used' ORDER BY `used` DESC LIMIT " . max(1, min(20, $limit)), [$userid]);
}

/** What a piece brings from a buyer today. Something from a company is half a thing. */
function insider_price(array $piece, string $buyer, int $level, int $times = 0): int
{
    $p = MCC_INSIDER_FORMS[$piece['form']]['worth'] * MCC_INSIDER_BUYERS[$buyer][2] / 100 * ($piece['small'] ? .5 : 1) * (insider_wants($buyer) === $piece['form'] ? 1 + MCC_INSIDER_WANTS / 100 : 1);
    return days_share($p * (1 + min(10, $times) / 100), $level);
}

/** The sort of thing a buyer is after today. */
function insider_wants(string $buyer, ?int $now = null): string
{
    return array_keys(MCC_INSIDER_FORMS)[crc32(date('Y-m-d', $now ?? time()) . $buyer) % count(MCC_INSIDER_FORMS)];
}

/** Take a piece in hand, inside the lock. Null if it is gone, or was somebody's already. */
function insider_take(int $userid, int $id): ?array
{
    global $db;
    $r = $db->row("SELECT * FROM `v4_insider_know` WHERE `id` = ? AND `userid` = ? AND `state` = 'held' AND `until` > ? FOR UPDATE", [$id, $userid, time()]);
    $p = $r === null ? null : insider_piece($r['what']);
    return $p === null ? null : ['id' => $id, 'what' => $r['what'], 'until' => (int)$r['until'], 'bought' => (int)$r['bought']] + $p;
}

/** Write down what it was spent on. False if something was used there before: $mark can only be there once. */
function insider_spend(int $id, string $how, int $ref = 0, ?string $mark = null): bool
{
    global $db;
    return ($mark === null || $db->value('SELECT 1 FROM `v4_insider_know` WHERE `mark` = ?', [$mark]) === null)
        && $db->exec("UPDATE `v4_insider_know` SET `state` = 'used', `how` = ?, `ref` = ?, `used` = ?, `mark` = ? WHERE `id` = ? AND `state` = 'held'", [$how, $ref, time(), $mark, $id]) === 1;
}

// ---- what it is good for

/** Everything a piece could be used for by this player: how => null if it can be, or why not now. Uses that never fit are left out. $at from insider_chances(). */
function insider_uses(array $k, array $me, array $at): array
{
    $f = MCC_INSIDER_FORMS[$k['form']];
    $out = [];
    if ($f['heist'] > 0) {
        $out['heist'] = $at['heist'] === 0 ? 'You are not in a crew that is getting ready.' : ($at['heist_has'] ? 'You have brought something to this one already.' : null);
    }
    if ($f['prep'] !== '' && !$k['small']) {
        $out['score'] = $at['score'] === 0 ? 'You are not planning a score.' : null;
    }
    $out['gang'] = $me['gang'] === 0 ? 'You have no gang.' : ($at['op'] === null ? 'Your gang is not getting ready for anything.' : ($at['op_has'] ? 'Somebody has brought something from inside to this one already.' : null));
    if ($f['court'] && !$k['small']) {
        $out['court'] = $at['case'] === 0 ? 'You are not waiting for a trial.' : ($at['case_has'] ? 'You have used something on this case already.' : null);
    }
    if ($f['heat']) {
        $out['heat'] = $at['heat'] < 1 ? 'Nobody is looking for you.' : null;
    }
    if ($me['plan'] && $me['plan']['step'] === 'prep') {
        $out['mine'] = empty($me['plan']['inside']) ? null : 'You have used something on the big one already.';
    }
    return $out;
}

/** Where a piece could go now: ['heist', 'heist_has', 'score', 'op' => row or null, 'op_has', 'case', 'case_has', 'heat']. Two or three queries. */
function insider_chances(int $userid, int $gang): array
{
    global $db;
    $r = $db->row("SELECT COALESCE((SELECT `h`.`id` FROM `v4_heist_players` AS `p` INNER JOIN `v4_heists` AS `h` ON `h`.`id` = `p`.`heist` WHERE `p`.`userid` = ? AND `h`.`state` = 'lobby'), 0) AS `heist`,
        COALESCE((SELECT `s`.`id` FROM `v4_score_players` AS `p` INNER JOIN `v4_scores` AS `s` ON `s`.`id` = `p`.`score` WHERE `p`.`userid` = ? AND `s`.`state` = 'plan'), 0) AS `score`,
        COALESCE((SELECT `case_id` FROM `v4_law` WHERE `userid` = ? AND `state` = 'open'), 0) AS `case_id`", [$userid, $userid, $userid]);
    $op = $gang > 0 ? syn_now($gang) : null;
    $op = $op !== null && $op['state'] === 'prep' ? $op : null;
    $at = ['heist' => (int)$r['heist'], 'score' => (int)$r['score'], 'case' => (int)$r['case_id'], 'op' => $op, 'heat' => heat_facts($userid)['level']];
    $has = array_column($db->all('SELECT `mark` FROM `v4_insider_know` WHERE `mark` IN (?, ?, ?)', ["heist:{$at['heist']}:{$userid}", 'op:' . (int)($op['id'] ?? 0), "case:{$at['case']}"]), 'mark');
    return $at + ['heist_has' => in_array("heist:{$at['heist']}:{$userid}", $has, true), 'op_has' => $op !== null && in_array("op:{$op['id']}", $has, true), 'case_has' => $at['case'] > 0 && in_array("case:{$at['case']}", $has, true)];
}

/** Points a piece is worth on a heist. */
function insider_heist_points(array $piece): int
{
    return (int)ceil(MCC_INSIDER_FORMS[$piece['form']]['heist'] * ($piece['small'] ? .5 : 1));
}

/** Use a piece. $with: the buyer for 'sell', the thing to get ready (0 to 2) for 'mine'. */
function insider_use(int $userid, int $id, string $how, string $with = ''): array|string
{
    $out = insider_do($userid, null, function (array &$me, array &$later) use ($userid, $id, $how, $with): array|string {
        global $db;
        $k = insider_take($userid, $id);
        if ($k === null) {
            return 'It is not in your locker any more. Things like that do not keep.';
        }
        $f = MCC_INSIDER_FORMS[$k['form']];
        $said = ['how' => $how, 'piece' => $k];
        $gone = 'Something from inside has been used there already. Twice would be noticed.';
        switch ($how) {
            case 'heist':
                $at = insider_chances($userid, 0);
                if ($f['heist'] < 1 || $at['heist'] === 0) {
                    return 'You are not in a crew that is getting ready.';
                }
                $GLOBALS['mcc_insider_heist'] = [];
                return insider_spend($id, 'heist', $at['heist'], "heist:{$at['heist']}:{$userid}") ? $said + ['points' => insider_heist_points($k)] : $gone;
            case 'score':
                $s = score_me($userid)['score'];
                if ($f['prep'] === '' || $k['small'] || $s === 0) {
                    return 'You are not planning a score.';
                }
                $why = score_locked($userid, $s, 'plan', function (array $s) use ($userid, $f, $k): ?string {
                    if (isset($s['prep'][$f['prep']])) {
                        return 'That is in hand already. Drop it from the plan first, if you would rather have yours.';
                    }
                    if (count($s['prep']) >= MCC_SCORE_PREPS) {
                        return 'Five things to remember is as many as anybody can. Drop one first.';
                    }
                    $s['prep'][$f['prep']] = ['by' => $userid, 'at' => time(), 'done' => time(), 'name' => $k['name']];
                    score_save($s['id'], ['prep' => $s['prep']]);
                    return null;
                });
                return $why ?? (insider_spend($id, 'score', $s) ? $said + ['prep' => MCC_SCORE_PREP[$f['prep']][0], 'does' => MCC_SCORE_PREP[$f['prep']][2]] : $gone);
            case 'gang':
                if ($me['gang'] === 0) {
                    return 'You have no gang.';
                }
                $r = syn_act($me['gang'], $userid, 'member', function (array $g, array $op, array $plan, array $crew, array $people) use ($db, $me, $userid, $id, $f, $k, $gone): array {
                    if ($op['state'] !== 'prep') {
                        gang_refuse($op['state'] === 'crew' ? 'The crew is not complete yet. Bring it when they are getting ready.' : 'It is too late for that. It is happening.');
                    }
                    $strand = $f['strand'];
                    if (syn_strands($op, $plan, $crew)[$strand] >= 100) {
                        gang_refuse(MCC_SYN_PREP[$strand][0] . ' is as good as it can be. Keep yours for something else.');
                    }
                    if (!insider_spend($id, 'gang', (int)$op['id'], "op:{$op['id']}")) {
                        gang_refuse($gone);
                    }
                    $db->exec("UPDATE `v4_gang_ops` SET `{$strand}` = `{$strand}` + ? WHERE `id` = ?", [$k['small'] ? intdiv(MCC_INSIDER_TURN, 2) : MCC_INSIDER_TURN, (int)$op['id']]);       // one of three names, from the list at the head of this file
                    gang_deed($me['gang'], $userid, 'shift', $k['small'] ? 1 : 2);
                    gang_log($me['gang'], gang_player_link($userid, $people[$userid]['username']) . ' brought something from work for ' . e($op['name']) . ': ' . e(lcfirst($k['name'])) . '.');
                    $op[$strand] += $k['small'] ? intdiv(MCC_INSIDER_TURN, 2) : MCC_INSIDER_TURN;
                    return ['strand' => MCC_SYN_PREP[$strand][0], 'now' => syn_strands($op, $plan, $crew)[$strand], 'op' => $op['name']];
                });
                return $r['ok'] ? $said + $r : $r['why'];
            case 'court':
                if (!$f['court'] || $k['small']) {
                    return 'A court would not know what to do with it.';
                }
                $why = 'You are not waiting for a trial.';
                $hit = '';
                law_do($userid, null, function (array $who, array &$p, ?array &$c) use ($id, $k, $gone, &$why, &$hit): string {
                    if ($c === null || $p['state'] !== 'open') {
                        return '';
                    }
                    $i = law_worst($c, fn (array $e): bool => $e['st'] === 'stands');
                    if ($i === null) {
                        $why = 'There is nothing left in the file that still stands up.';
                        return '';
                    }
                    if (!insider_spend($id, 'court', $c['id'], "case:{$c['id']}")) {
                        $why = $gone;
                        return '';
                    }
                    $c['evidence'][$i]['st'] = 'shaken';
                    $hit = law_called($c['evidence'][$i]);
                    law_diary($c, 'Something came to light at work. ' . ucfirst($hit) . ' does not look what it was.');
                    $why = null;
                    return '<section>';
                });
                return $why ?? $said + ['hit' => $hit];
            case 'heat':
                if (!$f['heat'] || heat_facts($userid)['level'] < 1) {
                    return 'Nobody is looking for you.';
                }
                $by = $k['small'] ? intdiv(MCC_INSIDER_COOL, 2) : MCC_INSIDER_COOL;
                $later[] = fn () => heat_cool($userid, $by);
                return insider_spend($id, 'heat') ? $said + ['by' => $by] : $gone;
            case 'mine':
                $i = (int)$with;
                if (!$me['plan'] || $me['plan']['step'] !== 'prep' || !isset($me['plan']['pips'][$i]) || !in_array($with, ['0', '1', '2'], true)) {
                    return 'You have nothing of your own on.';
                }
                if (!empty($me['plan']['inside'])) {
                    return $gone;
                }
                if ($me['plan']['pips'][$i] >= MCC_INSIDER_TOP) {
                    return 'That is as ready as it will ever be.';
                }
                $me['plan']['inside'] = true;
                $me['plan']['pips'][$i] = min(MCC_INSIDER_TOP, $me['plan']['pips'][$i] + ($k['small'] ? 1 : 2));
                return insider_spend($id, 'mine') ? $said + ['of' => insider_book()[$me['plan']['trade']]['job'][2][$i][0]] : $gone;
        }
        if ($k['bought']) {
            return 'You bought it. It is for using.';
        }
        if ($how === 'sell') {
            $b = MCC_INSIDER_BUYERS[$with] ?? null;
            if ($b === null) {
                return 'Nobody of that name buys.';
            }
            $pay = insider_price($k, $with, $me['level'], (int)($me['folk'][$with] ?? 0));
            $me['folk'][$with] = min(99, (int)($me['folk'][$with] ?? 0) + 1);
            $seen = $b[4] > 0 && random_int(1, 100) <= $b[4];
            $me['talk'] += $seen ? MCC_INSIDER_SEEN : $b[3];
            if ($me['plan'] && $me['plan']['step'] !== 'night' && ($seen || $b[3] >= 10)) {
                $me['plan']['you'] = min(99, $me['plan']['you'] + 5);
                insider_write($me['plan'], 'You have been seen talking to somebody that nobody here talks to.', 5);
            }
            return insider_spend($id, 'sell') && heist_money($userid, $pay, 'something from work, to ' . $b[0]) ? $said + ['pay' => $pay, 'who' => $b[0], 'seen' => $seen] : $gone;
        }
        if (($how === 'warn' || $how === 'keep') && !$k['small'] && $me['employed'] && $me['trade'] === $k['trade']) {
            [$up, $n] = $how === 'warn' ? MCC_INSIDER_WARN : MCC_INSIDER_KEEP;
            $db->exec('UPDATE `v4_career` SET `standing` = LEAST(100, `standing` + ?) WHERE `userid` = ? AND `job` = ?', [$up, $userid, $me['j']]);
            if ($how === 'warn') {
                $me['talk'] -= $n;
                if ($me['plan'] && $me['plan']['step'] !== 'night') {
                    $me['plan']['you'] = max(0, $me['plan']['you'] - 8);
                    insider_write($me['plan'], 'You were the one who told the boss. It counts for something.', -8);
                }
            } else {
                $me['points'] = min(100, $me['points'] + $n);
            }
            return insider_spend($id, $how) ? $said + ['up' => $up] : $gone;
        }
        return $how === 'drop' ? (insider_spend($id, 'drop') ? $said : $gone) : 'That is not something to do with it.';
    });
    is_array($out) && $how !== 'drop' && progress_add($userid, 'insides');              // sold counts: it was got, and it was put to use
    return $out;
}

/** Points on a heist, for the one crew it was promised to. One small query, only when a chance is worked out; a big score is another matter, and has its own way of using these. */
function insider_bonus(int $userid, string $kind): int
{
    global $db;
    if ($kind !== 'heist_success' || ui_here() === 'score.php') {
        return 0;
    }
    if (!isset($GLOBALS['mcc_insider_heist'][$userid])) {
        $what = $db->value("SELECT `k`.`what` FROM `v4_heist_players` AS `p` INNER JOIN `v4_insider_know` AS `k` ON `k`.`mark` = CONCAT('heist:', `p`.`heist`, ':', `p`.`userid`) WHERE `p`.`userid` = ? AND `p`.`heist` > 0", [$userid]);
        $piece = $what === null ? null : insider_piece((string)$what);
        $GLOBALS['mcc_insider_heist'][$userid] = $piece === null ? 0 : insider_heist_points($piece);
    }
    return $GLOBALS['mcc_insider_heist'][$userid];
}
bonus_provide('insider_bonus', 'Something you know from work', 'insider.php');

function insider_look_at(int $userid, int $spot): array|string
{
    return insider_do($userid, null, function (array &$me) use ($spot): array|string {
        if ($spot < 0 || $spot > 2 || !$me['employed']) {
            return 'There is nowhere like that to look.';
        }
        $me['eye'] = $spot;
        return ['spot' => insider_book()[$me['trade']]['spots'][$spot][0]];
    });
}
