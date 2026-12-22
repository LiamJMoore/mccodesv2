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
/** stat => [one, many, where it is done]. A counter that is not here can still be used, under its own name. */
const MCC_CONTEST_WORDS = [
    'crimes' => ['crime', 'crimes', 'criminal.php'], 'crime_money' => ['$', '$', 'criminal.php'], 'gym' => ['session', 'sessions', 'gym.php'], 'shop_buy' => ['item', 'items', 'shops.php'],
    'fights_won' => ['fight', 'fights', 'userlist.php'], 'level' => ['level', 'levels', 'criminal.php'], 'missions' => ['mission', 'missions', 'missions.php'], 'bounties' => ['bounty', 'bounties', 'bounties.php'],
    'crafted' => ['item', 'items', 'craft.php'], 'trade_profit' => ['$', '$', 'trade.php'], 'heists' => ['heist', 'heists', 'heist.php'], 'heist_money' => ['$', '$', 'heist.php'],
    'boss_damage' => ['damage', 'damage', 'wanted.php'], 'bosses' => ['target', 'targets', 'wanted.php'], 'cars_stolen' => ['car', 'cars', 'motors.php'], 'races_won' => ['race', 'races', 'motors.php'],
    'barrels' => ['barrel', 'barrels', 'still.php'], 'errands' => ['errand', 'errands', 'outfit.php'], 'relics' => ['relic', 'relics', 'under.php'], 'cases' => ['case', 'cases', 'cases.php'], 'courses' => ['course', 'courses', 'education.php'],
];
/** Counters that make a poor contest, and why: staff are told, and may still choose them. */
const MCC_CONTEST_POOR = ['chat' => 'rewards talking for the sake of it', 'daily' => 'once a day at most', 'streak' => 'cannot be hurried', 'votes_cast' => 'one a week at most', 'story' => 'old players have finished it'];

/** What a score is, in words: "14 heists", "$2,000". Plain text. */
function contest_score(string $stat, int $score): string
{
    [$one, $many] = MCC_CONTEST_WORDS[$stat] ?? ['point', 'points'];
    return $one === '$' ? '$' . number_format($score) : number_format($score) . ' ' . ($score === 1 ? $one : $many);
}

/** The contests in the setting every page has read: [[id, stat, starts, ends], ...]. */
function contest_kept(): array
{
    global $set;
    static $from = null, $list = [];
    $now = (string)($set['engine_contests'] ?? '');
    if ($now !== $from) {
        $from = $now;
        $list = array_map(fn (string $c): array => (function (array $p): array {
            return [(int)$p[0], (string)($p[1] ?? ''), (int)($p[2] ?? 0), (int)($p[3] ?? 0)];
        })(explode(':', $c)), array_filter(explode(',', $now)));
    }
    return $list;
}

/** Listens to every counter (engine/Progress.php). */
function contest_count(int $userid, string $stat, int $added, int $total): void
{
    global $db;
    foreach (contest_kept() as [$id, $what, $starts, $ends]) {
        $ms = (int)(microtime(true) * 1000);
        if ($what !== $stat || $ms < $starts * 1000 || $ms >= $ends * 1000) {
            continue;
        }
        // a high-water counter met for the first time jumps from nothing to the player's level: that is one step, not twelve
        $points = in_array($stat, ['level', 'streak'], true) && $added === $total ? 1 : $added;
        $db->run('INSERT INTO `v4_contest_scores` (`contest`, `userid`, `score`, `reached`, `barred`) SELECT ?, ?, ?, ?, EXISTS(SELECT 1 FROM `users_roles` WHERE `userid` = ? AND `staff_role` > 0)
            ON DUPLICATE KEY UPDATE `score` = `score` + VALUES(`score`), `reached` = VALUES(`reached`), `barred` = GREATEST(`barred`, VALUES(`barred`))', [$id, $userid, $points, $ms, $userid]);
    }
}

/** Who may be placed: not staff, now or while they scored; not whoever set it up; not anybody locked up by staff. */
const MCC_CONTEST_FAIR = '`s`.`contest` = ? AND `s`.`barred` = 0 AND `s`.`score` > 0 AND `s`.`userid` <> `c`.`made_by` AND `u`.`user_level` > 0 AND `u`.`fedjail` = 0
    AND NOT EXISTS (SELECT 1 FROM `users_roles` AS `ur` WHERE `ur`.`userid` = `s`.`userid` AND `ur`.`staff_role` > 0)';

/** The leaders: userid, username, level, score, reached. */
function contest_board(int $id, int $limit = MCC_CONTEST_BOARD): array
{
    global $db;
    return $db->all('SELECT `s`.`userid`, `s`.`score`, `s`.`reached`, `u`.`username`, `u`.`level` FROM `v4_contest_scores` AS `s` INNER JOIN `v4_contests` AS `c` ON `c`.`id` = `s`.`contest` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid`
        WHERE ' . MCC_CONTEST_FAIR . ' ORDER BY `s`.`score` DESC, `s`.`reached`, `s`.`userid` LIMIT ?', [$id, $limit]);
}

/** One player's own line: ['score', 'place' (0 if they cannot be placed)], or null when they have not scored. */
function contest_mine(int $id, int $userid): ?array
{
    global $db;
    $me = $db->row('SELECT `score`, `reached` FROM `v4_contest_scores` WHERE `contest` = ? AND `userid` = ?', [$id, $userid]);
    if ($me === null) {
        return null;
    }
    $fair = $db->value('SELECT 1 FROM `v4_contest_scores` AS `s` INNER JOIN `v4_contests` AS `c` ON `c`.`id` = `s`.`contest` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` WHERE ' . MCC_CONTEST_FAIR . ' AND `s`.`userid` = ?', [$id, $userid]) !== null;
    $ahead = !$fair ? -1 : (int)$db->value('SELECT COUNT(*) FROM `v4_contest_scores` AS `s` INNER JOIN `v4_contests` AS `c` ON `c`.`id` = `s`.`contest` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid`
        WHERE ' . MCC_CONTEST_FAIR . ' AND (`s`.`score`, -`s`.`reached`, -`s`.`userid`) > (?, ?, ?)', [$id, (int)$me['score'], -(int)$me['reached'], -$userid]);
    return ['score' => (int)$me['score'], 'place' => $ahead + 1];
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
    return $c;
}

/** A prize in words: "$50,000, 20 crystals and 2 x Crowbar". Plain text. */
function contest_prize(array $p): string
{
    $out = [];
    if ($p['money'] > 0) {
        $out[] = '$' . number_format($p['money']);
    }
    if ($p['crystals'] > 0) {
        $out[] = number_format($p['crystals']) . ($p['crystals'] === 1 ? ' crystal' : ' crystals');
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
    foreach ($db->all("SELECT `id`, `stat`, `starts`, `ends`, `said` FROM `v4_contests` WHERE `status` = 'open' ORDER BY `id`") as $c) {
        $list[] = "{$c['id']}:{$c['stat']}:{$c['starts']}:{$c['ends']}";
        $due    = min($due, (int)$c['said'] ? (int)$c['ends'] + MCC_CONTEST_GRACE : (int)$c['starts']);
    }
    foreach (['engine_contests' => implode(',', $list), 'engine_contest_due' => (string)$due] as $name => $value) {
        $db->exec('UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = ?', [$value, $name]);
        $set[$name] = $value;
    }
}

/**
 * Set up a contest. $prizes is [place => ['money', 'crystals', 'item', 'qty']]. Returns its id, or why not.
 */
function contest_make(string $name, string $words, string $stat, int $starts, int $ends, array $prizes, int $by, ?int $now = null): int|string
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
    $held = [];
    for ($place = 1; $place <= MCC_CONTEST_PLACES; $place++) {
        $p = array_map('intval', ($prizes[$place] ?? []) + ['money' => 0, 'crystals' => 0, 'item' => 0, 'qty' => 0]);
        if ($p['money'] < 0 || $p['money'] > MCC_CONTEST_MAX_MONEY || $p['crystals'] < 0 || $p['crystals'] > MCC_CONTEST_MAX_CRYSTALS) {
            return 'One prize holds at most $' . number_format(MCC_CONTEST_MAX_MONEY) . ' and ' . number_format(MCC_CONTEST_MAX_CRYSTALS) . ' crystals.';
        }
        $item = null;
        if ($p['item'] > 0) {
            $item = $db->row('SELECT `itmname`, `itmbuyprice`, `itmsellprice` FROM `items` WHERE `itmid` = ?', [$p['item']]);
            if ($item === null || $p['qty'] < 1 || $p['qty'] > MCC_CONTEST_MAX_QTY) {
                return 'Choose an item that exists, and 1 to ' . MCC_CONTEST_MAX_QTY . ' of it.';
            }
        }
        if ($p['money'] + $p['crystals'] + $p['item'] === 0) {
            if ($place === 1) {
                return 'First place needs a prize.';
            }
            continue;
        }
        if (count($held) !== $place - 1) {
            return 'Fill the places in order: there is a prize for place ' . $place . ' and none for the one above it.';
        }
        // the item's name and price are kept too: if it is ever deleted from the game, the winner gets its price
        $held[$place] = ['money' => $p['money'], 'crystals' => $p['crystals'], 'item' => $p['item'] > 0 ? $p['item'] : 0, 'qty' => $p['item'] > 0 ? $p['qty'] : 0,
            'name' => $item === null ? '' : typed_keep((string)$item['itmname']), 'worth' => $item === null ? 0 : max((int)$item['itmbuyprice'], (int)$item['itmsellprice'])];
    }
    return contest_alone(fn (): int|string => $db->transaction(function () use ($db, $name, $words, $stat, $starts, $ends, $held, $by, $now): int|string {
        if ((int)$db->value("SELECT COUNT(*) FROM `v4_contests` WHERE `status` = 'open'") >= MCC_CONTEST_AT_ONCE) {
            return 'There are already ' . MCC_CONTEST_AT_ONCE . ' contests on or to come. Wait for one to end.';
        }
        if ($db->value("SELECT `id` FROM `v4_contests` WHERE `status` = 'open' AND (`name` = ? OR (`stat` = ? AND `starts` < ? AND `ends` > ?))", [$name, $stat, $ends, $starts]) !== null) {
            return 'There is already a contest with that name, or one that counts the same thing at the same time.';
        }
        $soon = $starts <= $now + 60;
        $id   = $db->insert('v4_contests', ['name' => $name, 'words' => $words, 'stat' => $stat, 'starts' => $starts, 'ends' => $ends, 'prizes' => json_encode($held), 'said' => $soon ? 1 : 0, 'made_by' => $by, 'made_at' => $now]);
        wire_post('event', 0, $soon ? contest_news($name, $stat, $ends, $held[1]) : "A contest is coming: {$name}. It starts " . date('l j F, H:i', $starts) . '. First prize: ' . contest_prize($held[1]) . '.');
        contest_keep();
        return $id;
    })) ?? 'Somebody else is changing the contests. Try again.';
}

function contest_news(string $name, string $stat, int $ends, array $first): string
{
    return "Contest on: {$name}. " . MCC_PROGRESS[$stat] . ' count until ' . date('l H:i', $ends) . '. First prize: ' . contest_prize($first) . '.';
}

/** Call a contest off. Nobody is paid. '' when done, or why not. */
function contest_cancel(int $id): string
{
    global $db;
    return contest_alone(fn (): string => (string)$db->transaction(function () use ($db, $id): string {
        $c = $db->row("SELECT `name`, `ends` FROM `v4_contests` WHERE `id` = ? AND `status` = 'open' FOR UPDATE", [$id]);
        if ($c === null || (int)$c['ends'] <= time()) {
            return 'That contest is over, or was already called off.';
        }
        $db->exec("UPDATE `v4_contests` SET `status` = 'cancelled', `closed_at` = ? WHERE `id` = ?", [time(), $id]);
        wire_post('event', 0, "The contest {$c['name']} has been called off. No prizes are given.");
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
        $told  = '';
        foreach (contest_board($id, count($c['prizes'])) as $w) {
            $place++;
            $who = (int)$w['userid'];
            $p   = $c['prizes'][$place];
            $db->insert('v4_contest_wins', ['contest' => $id, 'place' => $place, 'userid' => $who, 'score' => (int)$w['score'], 'at' => $now]);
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
                    $db->insert('v3_ledger', ['userid' => $who, 'wallet' => $wallet, 'delta' => $n, 'at' => $now, 'page' => 'contests.php', 'note' => contest_place($place) . ' in ' . $c['name']]);
                }
            }
            event_add($who, "You came " . contest_place($place) . ' in ' . e($c['name']) . ' with ' . e(contest_score($c['stat'], (int)$w['score'])) . '. Your prize: ' . e(contest_prize($p)) . ". <a href='contests.php'>The final board</a>");
            if ($place === 1) {
                $told = 'won ' . $c['name'] . ' with ' . contest_score($c['stat'], (int)$w['score']) . ' and takes ' . contest_prize($p);
                wire_post('event', $who, $told);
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
                wire_post('event', 0, contest_news($c['name'], $c['stat'], (int)$c['ends'], contest_open_up($c)['prizes'][1]));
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

/** The board as HTML: contests.php draws it, and js/page/contests.js asks for it again while it is on screen. */
function contest_board_html(array $c, int $userid): string
{
    $rows = contest_board((int)$c['id']);
    $mine = contest_mine((int)$c['id'], $userid);
    if (!$rows) {
        $out = "<p class='ct-none'>The board is empty. One " . e(rtrim(MCC_CONTEST_WORDS[$c['stat']][0] ?? 'point', '$') ?: 'dollar') . ' puts you top of it.</p>';
    } else {
        $best = max(1, (int)$rows[0]['score']);
        $out  = "<ol class='ct-board'>";
        foreach ($rows as $i => $r) {
            $me   = (int)$r['userid'] === $userid;
            $won  = isset($c['prizes'][$i + 1]);
            $out .= "<li class='" . ($won ? 'won' : '') . ($me ? ' me' : '') . "' style='--v:" . max(2, (int)round((int)$r['score'] * 100 / $best)) . "%'><b>" . ($i + 1) . '</b>' . art_face_img((int)$r['userid'], 40)
                . "<span><a href='viewuser.php?u=" . (int)$r['userid'] . "'>" . e($r['username']) . '</a>' . ($me ? ' <small>You</small>' : '') . '<i></i></span><em>' . e(contest_score($c['stat'], (int)$r['score'])) . '</em></li>';
        }
        $out .= '</ol>';
    }
    $over = $c['status'] !== 'open' || (int)$c['ends'] <= time();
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
    return $out . ($say !== '' ? "<p class='ct-you'>{$say}</p>" : '');
}

$GLOBALS['mcc_progress_listeners'][] = 'contest_count';       // as progress_listen(), whichever file is loaded first
$GLOBALS['mcc_scene_notes'][] = 'contest_scene';
