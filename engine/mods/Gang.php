<?php
declare(strict_types=1);

/**
 * Running a gang: who is in it, what is in the vault, who it is at war with, what job it is planning.
 *
 * v2 read the gang when the page opened, checked against that, and then wrote. So two clicks together paid a member
 * twice, declared one war five times, or let two people into the last place. Everything here goes through gang_act():
 * it locks the players and gangs involved, reads them again, checks that the person acting still holds the role, and
 * only then does the work. If anything is not right, nothing happens and the reason comes back as a sentence.
 *
 * Who may give which order is decided here too, and nowhere else: a page may hide a button, but gang_act() is what
 * refuses. The rest of a gang's life is in the files beside this one: GangHq.php (the building, levels, the week),
 * GangArmoury.php, GangWar.php, GangRoll.php (rolls and the ladder), GangArt.php (what is drawn), GangView.php (the
 * rooms of yourgang.php), and the Syndicate*.php files: operations, loans, and the vault's book.
 *
 * Names in `gangs`, and the lines in `gangevents`, are stored as HTML (v2 did, and other pages print them as they are).
 */
const MCC_GANG_PRICE = 500000;             // to found one
const MCC_GANG_START_RESPECT = 100;
const MCC_GANG_START_ROOM = 5;             // members a new gang can hold
const MCC_GANG_ROOM_PRICE = 100000;        // from the vault, for each extra place
const MCC_GANG_ROOM_AT_ONCE = 100;
const MCC_GANG_JOB_HOURS = 24;             // jobs begun before there were operations: the hourly cron counts these down, then settles them
const MCC_GANG_AGAIN = 6;                  // seconds before exactly the same order is taken as a new one, not a double click
const MCC_GANG_NAME = [2, 40];             // shortest and longest name, as typed
const MCC_GANG_TAG_MAX = 12;               // the width of the column, once stored
const MCC_GANG_TEXT_MAX = 2000;
const MCC_GANG_LETTER_MAX = 500;
const MCC_GANG_MAX = 2147483647;           // what a money column holds: more would be cut off, and lost

/** What a rank can be allowed to do: key => [the words on the tick box, what it covers]. */
const MCC_GANG_CAN = [
    'invite' => ['Take people in', 'answers applications, invites, writes the card on the door'],
    'kick' => ['Throw people out', 'anybody with no rank or office'],
    'vault' => ['Pay from the vault', 'up to the daily limit'],
    'lend' => ['Lend from the vault', 'answers people who ask, up to the same daily limit'],
    'armoury' => ['Run the armoury', 'calls loans back, hands things out for good or for a war'],
    'jobs' => ['Run operations', 'picks the plan, hires hands, calls it off'],
    'war' => ['Decide on war', 'declares, meets a stake, surrenders, accepts'],
    'board' => ['Write on the wall', 'the notice everybody sees'],
    'build' => ['Build', 'spends the vault on rooms and places'],
];
const MCC_GANG_VICE = ['invite', 'kick', 'vault', 'lend', 'jobs', 'armoury', 'build'];      // what a vice-president could always do, and the new rooms
const MCC_GANG_RANKS_MAX = 8;
const MCC_GANG_RANK_NAME = 24;

/** Refuse, with a sentence for the player. Undoes whatever the order had done so far. */
function gang_refuse(string $why): never
{
    throw new DomainException($why);
}

/** 'president', 'vice' or 'member'. A founder holds both offices until they name a vice-president. */
function gang_role(array $gang, int $userid): string
{
    return (int)$gang['gangPRESIDENT'] === $userid ? 'president' : ((int)$gang['gangVICEPRES'] === $userid ? 'vice' : 'member');
}

/** May somebody with this role give an order that needs $need: 'member', 'staff' (either office) or 'president'? */
function gang_may(string $role, string $need): bool
{
    return $need === 'member' || $role === 'president' || ($need === 'staff' && $role === 'vice');
}

/**
 * What this player may do in the gang: ['role', 'rank' => its row or null, 'can' => list of MCC_GANG_CAN keys,
 * 'money' and 'crystals' => the most they can pay out of the vault in a day, null for no limit].
 * $post is the row of the rank they hold, if the caller has read it; null means none, false means look.
 */
function gang_powers(array $gang, int $userid, array|null|false $post = false): array
{
    global $db;
    $role = gang_role($gang, $userid);
    if ($role !== 'member') {
        return chair_lend($gang, $userid, ['role' => $role, 'rank' => null, 'can' => $role === 'president' ? array_keys(MCC_GANG_CAN) : MCC_GANG_VICE, 'money' => null, 'crystals' => null]);
    }
    if ($post === false) {
        $post = $db->row('SELECT `r`.* FROM `v4_gang_posts` AS `p` INNER JOIN `v4_gang_ranks` AS `r` ON `r`.`id` = `p`.`rank` AND `r`.`gang` = `p`.`gang` WHERE `p`.`userid` = ? AND `p`.`gang` = ?', [$userid, (int)$gang['gangID']]);
    }
    return chair_lend($gang, $userid, ['role' => $role, 'rank' => $post, 'can' => $post === null ? [] : array_values(array_intersect(explode(',', (string)$post['can']), array_keys(MCC_GANG_CAN))),
        'money' => (int)($post['money'] ?? 0), 'crystals' => (int)($post['crystals'] ?? 0)]);          // and a little more if they are minding the chair (GangChair.php)
}

/** May somebody with these powers give an order that needs $need: 'member', 'staff', 'president' or a key of MCC_GANG_CAN? */
function gang_can(array $powers, string $need): bool
{
    return isset(MCC_GANG_CAN[$need]) ? in_array($need, $powers['can'], true) : gang_may($powers['role'], $need);
}

/** Why an order was refused to somebody without the power for it. */
function gang_no(string $need): string
{
    return isset(MCC_GANG_CAN[$need]) ? 'Your rank does not cover that. Ask the president.' : ($need === 'president' ? 'Only the president can do that.' : 'Only the president and the vice-president can do that.');
}

/**
 * Carry out one order for a gang, or none of it.
 *
 * $do gets ($gang, $people, $gangs, $powers): the acting player's gang, then every player and gang named in $users and $gangs
 * (by id; missing if there is no such one), all locked and freshly read, and gang_powers() of the acting player. Players are always locked before gangs, and each in order of number,
 * so two orders never wait on each other. It returns what the page needs to tell the story, or calls gang_refuse().
 *
 * Returns ['ok' => true, ...] or ['ok' => false, 'why' => sentence].
 */
function gang_act(int $gang, int $actor, string $need, callable $do, array $users = [], array $gangs = []): array
{
    global $db;
    try {
        return $db->transaction(function () use ($db, $gang, $actor, $need, $do, $users, $gangs) {
            $people = gang_lock('SELECT `userid`, `username`, `level`, `gang`, `daysingang`, `money`, `crystals`, `mailban` FROM `users` WHERE `userid` IN (%s) ORDER BY `userid` FOR UPDATE', 'userid', [$actor, ...$users]);
            $rows = gang_lock('SELECT * FROM `gangs` WHERE `gangID` IN (%s) ORDER BY `gangID` FOR UPDATE', 'gangID', [$gang, ...$gangs]);
            if (!isset($rows[$gang], $people[$actor]) || (int)$people[$actor]['gang'] !== $gang) {
                gang_refuse('You are not in that gang any more.');
            }
            // read once the gang is locked, and every change to a rank locks the gang: a rank taken away a moment ago is gone
            $powers = gang_powers($rows[$gang], $actor);
            if (!gang_can($powers, $need)) {
                gang_refuse(gang_no($need));
            }
            // somebody who is here for another gang can look and not touch; only they are told so (Spies.php)
            if (in_array($need, ['vault', 'lend', 'armoury', 'build', 'jobs', 'war', 'kick'], true) && $powers['role'] !== 'president' && spy_hands_off($actor, $gang)) {
                gang_refuse('You could. And tomorrow everybody would be asking who did it. Keep your hands off what is theirs while you are writing home.');
            }
            $out = ['ok' => true] + (array)$do($rows[$gang], $people, $rows, $powers);
            chair_guard($rows[$gang], $actor);                  // nobody empties the vault while somebody minds the president's chair
            return $out;
        });
    } catch (DomainException $no) {
        return ['ok' => false, 'why' => $no->getMessage()];
    }
}

/** Rows by id, locked in order of id. $sql has %s where the ids go. */
function gang_lock(string $sql, string $key, array $ids): array
{
    global $db;
    $ids = array_values(array_unique(array_map('intval', $ids)));
    return array_column($db->all(sprintf($sql, implode(', ', array_fill(0, count($ids), '?'))), $ids), null, $key);
}

/** Money and gold in words: "$1,000 and 5 gold". */
function gang_sum(int $money, int $crystals): string
{
    $c = $crystals > 0 ? number_format($crystals) . ' gold' : '';
    return $money > 0 ? money_formatter($money) . ($c !== '' ? " and {$c}" : '') : $c;
}

/** An amount as a player types it: "1,000" and "$1000" are both 1000; anything that is not a plain amount is -1. */
function gang_amount(string $typed): int
{
    $n = str_replace([',', '$', ' '], '', $typed);
    return $n === '' ? 0 : (preg_match('/^\d{1,10}$/', $n) ? (int)$n : -1);
}

/** Stored words (an announcement, a description, an application, a surrender) made safe to print, whichever page or version stored them. */
function gang_text(?string $stored): string
{
    return nl2br(e(gang_plain($stored)));
}

/** The same words as somebody typed them, for a text box. */
function gang_plain(?string $stored): string
{
    $text = (string)preg_replace('~<br\s*/?>~i', '', (string)$stored);
    return html_entity_decode(strip_tags($text), ENT_QUOTES, 'ISO-8859-1');
}

function gang_player_link(int $userid, string $username): string
{
    return "<a href='viewuser.php?u={$userid}'>" . e($username) . '</a>';
}

function gang_link(array $gang): string
{
    return "<a href='gangs.php?action=view&amp;ID={$gang['gangID']}'>" . e(gang_plain($gang['gangNAME'])) . '</a>';
}

/** Write a line in a gang's log. $html is HTML. */
function gang_log(int $gang, string $html): void
{
    global $db;
    $db->insert('gangevents', ['gevGANG' => $gang, 'gevTIME' => time(), 'gevTEXT' => $html]);
}

/**
 * Write the line for an order that could be repeated, such as a payment, refusing it if exactly the same line was
 * written a moment ago. The gang is locked when this is asked, so of five identical orders sent together one goes
 * through. The line has to name who gave the order.
 */
function gang_log_once(int $gang, string $html): void
{
    global $db;
    if ($db->value('SELECT 1 FROM `gangevents` WHERE `gevGANG` = ? AND `gevTIME` >= ? AND `gevTEXT` = ? LIMIT 1', [$gang, time() - MCC_GANG_AGAIN, $html]) !== null) {
        gang_refuse('You gave exactly that order a moment ago, and it went through. If you mean it twice, wait a few seconds.');
    }
    gang_log($gang, $html);
}

/* ---- reading ---- */

/** The gang, with the job it is planning (oc* columns, null when there is none), its headquarters row, what the builders are on ('room' is null for nothing), this week's goal ('stat' is null until there is one), what is going on about the president's 'chair' (chair_*, null for nothing), the last line of its chat, and how many are 'asking' to join. */
function gang_get(int $gang): ?array
{
    global $db;
    return $gang > 0 ? $db->row('SELECT `g`.*, `oc`.*, `h`.`xp`, `h`.`week`, `h`.`emblem`, `h`.`open`, `h`.`pitch`, `h`.`want_level`, `h`.`want_hours`, `h`.`want_lang`, `h`.`rung`, COALESCE(`h`.`grade`, 0) AS `grade`, COALESCE(`h`.`grade_best`, 0) AS `grade_best`, `h`.`banner`, `h`.`motto`, `h`.`motto_by`, `k`.`room`, `k`.`level`, `k`.`cost`, `k`.`shifts`, `k`.`shifts_need`, `k`.`goods`, `k`.`goods_need`,
        `o`.`stat`, `o`.`target`, `o`.`money`, `o`.`paid`, `c`.`state` AS `chair`, `c`.`boss` AS `chair_boss`, `c`.`boss_name` AS `chair_was`, `c`.`acting_name` AS `chair_who`, `c`.`next_at` AS `chair_at`, `c`.`since` AS `chair_since`, ' . str_replace('?', "CONCAT('g', `g`.`gangID`)", MCC_CHAT_LAST) . ' AS `chat_last`, (SELECT COUNT(*) FROM `applications` WHERE `appGANG` = `g`.`gangID`) AS `asking`
        FROM `gangs` AS `g` LEFT JOIN `orgcrimes` AS `oc` ON `g`.`gangCRIME` = `oc`.`ocID` LEFT JOIN `v4_gang` AS `h` ON `h`.`gang` = `g`.`gangID`
        LEFT JOIN `v4_gang_works` AS `k` ON `k`.`gang` = `g`.`gangID` LEFT JOIN `v4_gang_goals` AS `o` ON `o`.`gang` = `g`.`gangID` AND `o`.`week` = ? LEFT JOIN `v4_gang_chair` AS `c` ON `c`.`gang` = `g`.`gangID` AND `c`.`live` = 1 WHERE `g`.`gangID` = ?', [turf_week(), $gang]) : null;
}

/** Everybody in the gang, players before residents. 'rank' is the number of the rank they hold, with its rank_name, can, rank_money and rank_crystals; null for most. */
function gang_members(int $gang): array
{
    global $db;
    return $db->all('SELECT `u`.`userid`, `u`.`username`, `u`.`user_level`, `u`.`level`, `u`.`daysingang`, `u`.`laston`, `u`.`hospital`, `u`.`jail`, `c`.`cityname`, `r`.`id` AS `rank`, `r`.`name` AS `rank_name`, `r`.`can`, `r`.`money` AS `rank_money`, `r`.`crystals` AS `rank_crystals`, `x`.`made`, COALESCE(`s`.`last_id`, 0) AS `chat_seen`
                     FROM `users` AS `u` LEFT JOIN `cities` AS `c` ON `c`.`cityid` = `u`.`location` LEFT JOIN `v4_gang_posts` AS `p` ON `p`.`userid` = `u`.`userid` AND `p`.`gang` = `u`.`gang` LEFT JOIN `v4_gang_ranks` AS `r` ON `r`.`id` = `p`.`rank` AND `r`.`gang` = `u`.`gang`
                     LEFT JOIN `v4_gang_made` AS `x` ON `x`.`gang` = `u`.`gang` AND `x`.`userid` = `u`.`userid` AND `x`.`state` = \'made\' LEFT JOIN `v4_chat_seen` AS `s` ON `s`.`userid` = `u`.`userid` AND `s`.`room` = CONCAT(\'g\', `u`.`gang`)
                     WHERE `u`.`gang` = ? ORDER BY ' . real_first_sql('u') . ', `u`.`daysingang` DESC, `u`.`level` DESC, `u`.`userid`', [$gang]);
}

function gang_applications(int $gang): array
{
    global $db;
    return $db->all('SELECT `a`.`appID`, `a`.`appTEXT`, `a`.`appTIME`, `u`.`userid`, `u`.`username`, `u`.`level`, `u`.`money`, `u`.`gang`, `u`.`laston` FROM `applications` AS `a` INNER JOIN `users` AS `u` ON `u`.`userid` = `a`.`appUSER`
                     WHERE `a`.`appGANG` = ? ORDER BY `a`.`appID` LIMIT 100', [$gang]);
}

function gang_events(int $gang, int $limit = 10, int $offset = 0): array
{
    global $db;
    return $db->all('SELECT `gevTIME`, `gevTEXT` FROM `gangevents` WHERE `gevGANG` = ? ORDER BY `gevTIME` DESC, `gevID` DESC LIMIT ' . max(1, min($limit, 100)) . ' OFFSET ' . max(0, $offset), [$gang]);
}

/** The latest fights won by, or against, the people in the gang now. */
function gang_fights(int $gang, int $limit = 50): array
{
    global $db;
    $limit = max(1, min($limit, 100));
    $half = fn (string $side): string => "(SELECT `a`.`log_id` FROM `attacklogs` AS `a` INNER JOIN `users` AS `u` ON `u`.`userid` = `a`.`{$side}` WHERE `u`.`gang` = ? AND `a`.`result` = 'won' ORDER BY `a`.`log_id` DESC LIMIT {$limit})";
    return $db->all("SELECT `a`.`time`, `a`.`attacker`, `a`.`attacked`, `u1`.`username` AS `attackern`, `u1`.`gang` AS `attacker_gang`, `u2`.`username` AS `attackedn`
                     FROM ({$half('attacker')} UNION {$half('attacked')}) AS `f` INNER JOIN `attacklogs` AS `a` ON `a`.`log_id` = `f`.`log_id`
                     INNER JOIN `users` AS `u1` ON `u1`.`userid` = `a`.`attacker` INNER JOIN `users` AS `u2` ON `u2`.`userid` = `a`.`attacked` ORDER BY `a`.`log_id` DESC LIMIT {$limit}", [$gang, $gang]);
}

function gang_jobs(): array
{
    global $db;
    return $db->all('SELECT `ocID`, `ocNAME`, `ocUSERS`, `ocMINMONEY`, `ocMAXMONEY` FROM `orgcrimes` ORDER BY `ocUSERS`, `ocMAXMONEY`');
}

function gang_past_jobs(int $gang, int $limit = 10): array
{
    global $db;
    return $db->all('SELECT `oclID`, `ocCRIMEN`, `oclRESULT`, `oclMONEY`, `ocTIME` FROM `oclogs` WHERE `oclGANG` = ? ORDER BY `ocTIME` DESC, `oclID` DESC LIMIT ' . max(1, min($limit, 50)), [$gang]);
}

/* ---- the vault ---- */

/** Stop a payment that the receiving column could not hold: the database would cut it off and the rest would vanish. */
function gang_check_room(int $has, int $more, string $who): void
{
    if ($has + $more > MCC_GANG_MAX) {
        gang_refuse("{$who} cannot hold that much more.");
    }
}

function gang_check_sum(int $money, int $crystals): void
{
    if ($money < 0 || $crystals < 0) {
        gang_refuse('Amounts are plain whole numbers.');
    }
    if ($money === 0 && $crystals === 0) {
        gang_refuse('That is nothing at all. Say how much.');
    }
}

function gang_donate(int $gang, int $userid, int $money, int $crystals): array
{
    return gang_act($gang, $userid, 'member', function (array $g, array $people) use ($gang, $userid, $money, $crystals) {
        gang_check_sum($money, $crystals);
        gang_check_room((int)$g['gangMONEY'], $money, 'The vault');
        gang_check_room((int)$g['gangCRYSTALS'], $crystals, 'The vault');
        if (!wallet_take($userid, 'money', $money) || !wallet_take($userid, 'crystals', $crystals)) {
            gang_refuse('You do not have that much on you.');
        }
        vault_why('in', $userid);
        if (!vault_give($gang, $money, $crystals)) {
            gang_refuse('The vault would not open.');
        }
        gang_log_once($gang, gang_player_link($userid, $people[$userid]['username']) . ' put ' . gang_sum($money, $crystals) . ' in the vault.');
        gang_deed($gang, $userid, 'vault', $money);
        return [];
    });
}

/** Hold somebody with a daily limit to it, and count this payment against it. The gang is locked, so two payments cannot both fit under the last of it. */
function gang_spend(int $gang, int $by, array $powers, int $money, int $crystals): void
{
    global $db;
    if ($powers['money'] === null) {
        return;
    }
    $paid = $db->row('SELECT `money`, `crystals` FROM `v4_gang_paid` WHERE `gang` = ? AND `userid` = ? AND `day` = ?', [$gang, $by, date('Y-m-d')]) ?? ['money' => 0, 'crystals' => 0];
    [$left, $gems] = [max(0, $powers['money'] - (int)$paid['money']), max(0, $powers['crystals'] - (int)$paid['crystals'])];
    if ($money > $left || $crystals > $gems) {
        gang_refuse('That is over the limit of your rank. You can still pay out ' . money_formatter($left) . ' and ' . number_format($gems) . ' gold today.');
    }
    $db->run('INSERT INTO `v4_gang_paid` (`gang`, `userid`, `day`, `money`, `crystals`) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE `money` = `money` + VALUES(`money`), `crystals` = `crystals` + VALUES(`crystals`)', [$gang, $by, date('Y-m-d'), $money, $crystals]);
}

function gang_pay(int $gang, int $by, int $to, int $money, int $crystals): array
{
    return gang_act($gang, $by, 'vault', function (array $g, array $people, array $gangs, array $powers) use ($gang, $by, $to, $money, $crystals) {
        gang_check_sum($money, $crystals);
        if ((int)($people[$to]['gang'] ?? 0) !== $gang) {
            gang_refuse('That player is not in your gang.');
        }
        gang_check_room((int)$people[$to]['money'], $money, 'They');
        gang_check_room((int)$people[$to]['crystals'], $crystals, 'They');
        gang_spend($gang, $by, $powers, $money, $crystals);
        vault_why('pay', $by, $to);
        if (!vault_take($gang, $money, $crystals)) {
            gang_refuse('The vault does not hold that much.');
        }
        wallet_give($to, 'money', $money);
        wallet_give($to, 'crystals', $crystals);
        $sum = gang_sum($money, $crystals);
        gang_log_once($gang, gang_player_link($to, $people[$to]['username']) . " was given {$sum} from the vault by " . gang_player_link($by, $people[$by]['username']) . '.');
        if ($to !== $by) {
            event_add($to, 'You were given ' . $sum . ' from your gang by ' . gang_player_link($by, $people[$by]['username']) . '.');
        }
        return ['name' => $people[$to]['username'], 'sum' => $sum];
    }, [$to]);
}

/** The same amount to every member, or to nobody. (v2 paid down the list until the vault ran dry, so the last to join got nothing.) */
function gang_pay_all(int $gang, int $by, int $each): array
{
    $members = array_map(fn (array $m): int => (int)$m['userid'], gang_members($gang));
    return gang_act($gang, $by, 'vault', function (array $g, array $people, array $gangs, array $powers) use ($gang, $by, $each) {
        gang_check_sum($each, 0);
        $paid = array_filter($people, fn (array $p): bool => (int)$p['gang'] === $gang);
        $total = $each * count($paid);
        gang_spend($gang, $by, $powers, $total, 0);
        vault_why('pay', $by);
        if (!vault_take($gang, $total)) {
            gang_refuse('That is ' . money_formatter($total) . ' for ' . count($paid) . ' people, and the vault holds ' . money_formatter((int)$g['gangMONEY']) . '. Nobody was paid.');
        }
        gang_log_once($gang, gang_player_link($by, $people[$by]['username']) . ' paid every member ' . money_formatter($each) . ', ' . money_formatter($total) . ' in all.');
        foreach ($paid as $id => $p) {
            gang_check_room((int)$p['money'], $each, $p['username']);
            wallet_give($id, 'money', $each);
            if ($id !== $by) {
                event_add($id, 'You were given ' . money_formatter($each) . ' from your gang by ' . gang_player_link($by, $people[$by]['username']) . '.');
            }
        }
        return ['count' => count($paid), 'total' => $total];
    }, $members);
}

function gang_buy_room(int $gang, int $by, int $places): array
{
    global $db;
    return gang_act($gang, $by, 'build', function (array $g, array $people) use ($db, $gang, $by, $places) {
        if ($places < 1 || $places > MCC_GANG_ROOM_AT_ONCE) {
            gang_refuse('Buy between 1 and ' . MCC_GANG_ROOM_AT_ONCE . ' places at a time.');
        }
        $cost = $places * MCC_GANG_ROOM_PRICE;
        vault_why('room', $by);
        if (!vault_take($gang, $cost)) {
            gang_refuse('That costs ' . money_formatter($cost) . ' and the vault holds ' . money_formatter((int)$g['gangMONEY']) . '.');
        }
        gang_log_once($gang, gang_player_link($by, $people[$by]['username']) . " bought room for {$places} more, for " . money_formatter($cost) . '.');
        $db->exec('UPDATE `gangs` SET `gangCAPACITY` = `gangCAPACITY` + ? WHERE `gangID` = ?', [$places, $gang]);
        return ['cost' => $cost, 'room' => (int)$g['gangCAPACITY'] + $places];
    });
}

/* ---- people ---- */

/** Take in an applicant, or turn them away; $why is a key of MCC_CREW_NO, told to them with a no. */
function gang_answer_application(int $gang, int $by, int $app, bool $accept, string $why = ''): array
{
    global $db;
    // who it is from, so that their row can be locked first; everything is checked again once it is
    $who = (int)$db->value('SELECT `appUSER` FROM `applications` WHERE `appID` = ? AND `appGANG` = ?', [$app, $gang], 0);
    return gang_act($gang, $by, 'invite', function (array $g, array $people) use ($db, $gang, $by, $app, $accept, $who, $why) {
        if ($who === 0 || !isset($people[$who]) || $db->exec('DELETE FROM `applications` WHERE `appID` = ? AND `appGANG` = ? AND `appUSER` = ?', [$app, $gang, $who]) !== 1) {
            gang_refuse('That application is not there any more. Somebody may have answered it already.');
        }
        $by_link = gang_player_link($by, $people[$by]['username']);
        $who_link = gang_player_link($who, $people[$who]['username']);
        if (!$accept) {
            $why = isset(MCC_CREW_NO[$why]) ? $why : '';
            crew_answered($app, 'no', $why);
            event_add($who, "Your application to join {$g['gangNAME']} was declined" . ($why !== '' ? ': &quot;' . MCC_CREW_NO[$why] . '.&quot;' : '.') . " <a href='gangcentral.php'>There are other doors</a>.");
            gang_log($gang, "{$by_link} turned down {$who_link}'s application.");
            return ['name' => $people[$who]['username']];
        }
        if ((int)$people[$who]['gang'] !== 0) {
            gang_refuse('They are in a gang already.');
        }
        if ((int)$db->value('SELECT COUNT(*) FROM `users` WHERE `gang` = ?', [$gang]) >= (int)$g['gangCAPACITY']) {
            gang_refuse('The gang is full. Buy more room first.');
        }
        $db->exec('UPDATE `users` SET `gang` = ?, `daysingang` = 0 WHERE `userid` = ?', [$gang, $who]);
        crew_answered($app, 'yes');
        crew_settled($who);        // they have a gang now; other gangs need not answer
        event_add($who, "Your application to join {$g['gangNAME']} was accepted by {$by_link}. <a href='yourgang.php'>Go in</a>.");
        gang_log($gang, "{$by_link} let {$who_link} in.");
        house_joined($gang, $who);
        return ['name' => $people[$who]['username']];
    }, $who > 0 ? [$who] : []);
}

/** Take somebody out of the gang, out of the vice-president's chair or the rank they held, and out of the operation that is on, take their name off a night that is coming, and take back what the armoury lent them. What they owe goes with them. */
function gang_remove(array $g, int $who): void
{
    global $db;
    house_left((int)$g['gangID'], $who);                     // first, while they are still in it
    $db->exec('UPDATE `users` SET `gang` = 0, `daysingang` = 0 WHERE `userid` = ? AND `gang` = ?', [$who, (int)$g['gangID']]);
    $db->exec('UPDATE `gangs` SET `gangVICEPRES` = 0 WHERE `gangID` = ? AND `gangVICEPRES` = ?', [(int)$g['gangID'], $who]);
    $db->exec('DELETE FROM `v4_gang_posts` WHERE `userid` = ?', [$who]);
    $db->run('INSERT INTO `v4_gang_left` (`userid`, `gang`, `at`) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `at` = VALUES(`at`)', [$who, (int)$g['gangID'], time()]);
    syn_gone($g, $who);
    siege_gone($who);
    chair_left((int)$g['gangID'], $who);
    debt_gone((int)$g['gangID'], $who);
    armoury_sweep((int)$g['gangID']);
}

function gang_kick(int $gang, int $by, int $who): array
{
    return gang_act($gang, $by, 'kick', function (array $g, array $people, array $gangs, array $powers) use ($gang, $by, $who) {
        if ((int)($people[$who]['gang'] ?? 0) !== $gang) {
            gang_refuse('That player is not in your gang.');
        }
        if ($who === (int)$g['gangPRESIDENT']) {
            gang_refuse('The president cannot be kicked.');
        }
        if ($who === (int)$g['gangACTING'] && $powers['role'] !== 'president') {
            gang_refuse('They are minding the president\'s chair. Whether they keep it is for the gang to say.');
        }
        if ($who === $by) {
            gang_refuse('You cannot kick yourself. Hand over your office, then leave.');
        }
        if ($powers['role'] === 'member') {           // a rank reaches down, never up or across
            $theirs = gang_powers($g, $who);
            if ($theirs['role'] !== 'member' || $theirs['rank'] !== null) {
                gang_refuse('They hold a rank of their own. That one is for the president or the vice-president.');
            }
        }
        gang_remove($g, $who);
        house_shown_out($gang, $who);
        $by_link = gang_player_link($by, $people[$by]['username']);
        event_add($who, "You were kicked out of {$g['gangNAME']} by {$by_link}");
        gang_log($gang, gang_player_link($who, $people[$who]['username']) . " was kicked out by {$by_link}.");
        return ['name' => $people[$who]['username']];
    }, [$who]);
}

function gang_leave(int $gang, int $userid): array
{
    return gang_act($gang, $userid, 'member', function (array $g, array $people) use ($gang, $userid) {
        if (gang_role($g, $userid) !== 'member') {
            gang_refuse('You hold office. Hand it to somebody else first, then leave.');
        }
        gang_remove($g, $userid);
        gang_log($gang, gang_player_link($userid, $people[$userid]['username']) . ' left the gang.');
        return [];
    });
}

/** Give an office to a member. $office is 'president' (the president only) or 'vice' (either of the two may name one). */
function gang_appoint(int $gang, int $by, int $who, string $office): array
{
    global $db;
    [$column, $need, $word] = $office === 'president' ? ['gangPRESIDENT', 'president', 'presidency'] : ['gangVICEPRES', 'staff', 'vice-presidency'];
    return gang_act($gang, $by, $need, function (array $g, array $people) use ($db, $gang, $by, $who, $column, $word) {
        if ((int)($people[$who]['gang'] ?? 0) !== $gang) {
            gang_refuse('That player is not in your gang.');
        }
        if ((int)$g[$column] === $who) {
            gang_refuse('They hold that office already.');
        }
        if ((int)$g['gangACTING'] !== 0 && (int)$g['gangPRESIDENT'] !== $by) {
            gang_refuse('Nobody names a vice-president while the chair is being minded.');
        }
        $db->exec("UPDATE `gangs` SET `{$column}` = ? WHERE `gangID` = ?", [$who, $gang]);
        $column === 'gangPRESIDENT' && chair_moot($gang);
        $db->exec('DELETE FROM `v4_gang_posts` WHERE `userid` = ?', [$who]);          // an office is more than any rank
        if ($column === 'gangPRESIDENT') {
            house_note($gang, 'boss', $who, $people[$who]['username'], 0, $people[$by]['username']);
        }
        event_add($who, "You were transferred {$word} of {$g['gangNAME']}.");
        gang_log($gang, gang_player_link($by, $people[$by]['username']) . " gave the {$word} to " . gang_player_link($who, $people[$who]['username']) . '.');
        return ['name' => $people[$who]['username']];
    }, [$who]);
}

/** Make a rank, or change one ($id). $can is a list of MCC_GANG_CAN keys; the limits are what it can pay out of the vault in a day. */
function gang_set_rank(int $gang, int $by, int $id, string $name, array $can, int $money, int $crystals): array
{
    global $db;
    return gang_act($gang, $by, 'president', function (array $g, array $people) use ($db, $gang, $by, $id, $name, $can, $money, $crystals) {
        $can = array_values(array_intersect(array_keys(MCC_GANG_CAN), $can));
        if (strlen($name) < 2 || strlen($name) > MCC_GANG_RANK_NAME || !preg_match('/[A-Za-z0-9\xC0-\xFF]/', $name) || preg_match('/[\x00-\x1F]/', $name)) {
            gang_refuse('A rank needs a name of 2 to ' . MCC_GANG_RANK_NAME . ' characters.');
        }
        if ($money < 0 || $crystals < 0 || $money > MCC_GANG_MAX || $crystals > MCC_GANG_MAX) {
            gang_refuse('A daily limit is a plain whole number.');
        }
        if (!in_array('vault', $can, true) && !in_array('lend', $can, true)) {
            $money = $crystals = 0;
        } elseif ($money === 0 && $crystals === 0) {
            gang_refuse('A rank that pays or lends from the vault needs a daily limit.');
        }
        $ranks = array_column($db->all('SELECT `id`, `name` FROM `v4_gang_ranks` WHERE `gang` = ? FOR UPDATE', [$gang]), 'name', 'id');
        if ($id > 0 && !isset($ranks[$id])) {
            gang_refuse('There is no such rank.');
        }
        foreach ($ranks as $other => $called) {
            if ((int)$other !== $id && strcasecmp((string)$called, $name) === 0) {
                gang_refuse('There is a rank of that name already.');
            }
        }
        $by_link = gang_player_link($by, $people[$by]['username']);
        if ($id > 0) {
            $db->exec('UPDATE `v4_gang_ranks` SET `name` = ?, `can` = ?, `money` = ?, `crystals` = ? WHERE `id` = ?', [$name, implode(',', $can), $money, $crystals, $id]);
            gang_log($gang, "{$by_link} changed the rank of " . e($name) . '.');
            return ['id' => $id];
        }
        if (count($ranks) >= MCC_GANG_RANKS_MAX) {
            gang_refuse(MCC_GANG_RANKS_MAX . ' ranks are plenty.');
        }
        gang_log($gang, "{$by_link} made a rank: " . e($name) . '.');
        return ['id' => $db->insert('v4_gang_ranks', ['gang' => $gang, 'name' => $name, 'can' => implode(',', $can), 'money' => $money, 'crystals' => $crystals])];
    });
}

/** Do away with a rank. Whoever held it is an ordinary member again. */
function gang_drop_rank(int $gang, int $by, int $id): array
{
    global $db;
    return gang_act($gang, $by, 'president', function (array $g, array $people) use ($db, $gang, $by, $id) {
        $name = (string)($db->value('SELECT `name` FROM `v4_gang_ranks` WHERE `id` = ? AND `gang` = ? FOR UPDATE', [$id, $gang]) ?? gang_refuse('There is no such rank.'));
        $db->exec('DELETE FROM `v4_gang_posts` WHERE `rank` = ?', [$id]);
        $db->exec('DELETE FROM `v4_gang_ranks` WHERE `id` = ?', [$id]);
        gang_log($gang, gang_player_link($by, $people[$by]['username']) . ' did away with the rank of ' . e($name) . '.');
        return ['name' => $name];
    });
}

/** Give a member a rank, or with 0 take theirs away. */
function gang_give_rank(int $gang, int $by, int $who, int $id): array
{
    global $db;
    return gang_act($gang, $by, 'president', function (array $g, array $people) use ($db, $gang, $by, $who, $id) {
        if ((int)($people[$who]['gang'] ?? 0) !== $gang) {
            gang_refuse('That player is not in your gang.');
        }
        if (gang_role($g, $who) !== 'member') {
            gang_refuse('They hold office, which is more than any rank.');
        }
        $has = gang_powers($g, $who)['rank'];
        $rank = $id > 0 ? ($db->row('SELECT * FROM `v4_gang_ranks` WHERE `id` = ? AND `gang` = ? FOR UPDATE', [$id, $gang]) ?? gang_refuse('There is no such rank.')) : null;
        if ((int)($has['id'] ?? 0) === $id) {
            gang_refuse($id > 0 ? 'They hold that rank already.' : 'They hold no rank.');
        }
        $db->exec('DELETE FROM `v4_gang_posts` WHERE `userid` = ?', [$who]);
        [$by_link, $who_link] = [gang_player_link($by, $people[$by]['username']), gang_player_link($who, $people[$who]['username'])];
        if ($rank === null) {
            $word = e((string)$has['name']);
            event_add($who, "You are no longer {$word} in {$g['gangNAME']}.");
            gang_log($gang, "{$by_link} took the rank of {$word} from {$who_link}.");
            return ['name' => $people[$who]['username'], 'rank' => ''];
        }
        $db->insert('v4_gang_posts', ['userid' => $who, 'gang' => $gang, 'rank' => $id]);
        $word = e((string)$rank['name']);
        event_add($who, "Your rank in {$g['gangNAME']} is {$word} now.");
        gang_log($gang, "{$by_link} gave {$who_link} the rank of {$word}.");
        return ['name' => $people[$who]['username'], 'rank' => $rank['name']];
    }, [$who]);
}

/** A gang's ranks, by number, with how many hold each. */
function gang_ranks(int $gang): array
{
    global $db;
    return array_column($db->all('SELECT `r`.*, (SELECT COUNT(*) FROM `v4_gang_posts` AS `p` WHERE `p`.`rank` = `r`.`id`) AS `held` FROM `v4_gang_ranks` AS `r` WHERE `r`.`gang` = ? ORDER BY `r`.`id`', [$gang]), null, 'id');
}

/** A letter to everybody else in the gang. Stored the way the mailbox stores its own. */
function gang_write_all(int $gang, int $by, string $text): array
{
    global $db;
    $members = array_map(fn (array $m): int => (int)$m['userid'], gang_members($gang));
    return gang_act($gang, $by, 'president', function (array $g, array $people) use ($db, $gang, $by, $text) {
        if ((int)$people[$by]['mailban'] > 0) {
            gang_refuse('You are banned from sending mail, and this is mail.');
        }
        if ($text === '' || strlen($text) >= MCC_GANG_LETTER_MAX) {
            gang_refuse('Write something, in fewer than ' . MCC_GANG_LETTER_MAX . ' characters.');
        }
        $to = array_filter($people, fn (array $p): bool => (int)$p['gang'] === $gang && (int)$p['userid'] !== $by);
        if (!$to) {
            gang_refuse('There is nobody else in the gang to write to.');
        }
        $words = e($text);
        if ($db->value('SELECT 1 FROM `mail` WHERE `mail_from` = ? AND `mail_to` = ? AND `mail_time` >= ? AND `mail_text` = ? LIMIT 1', [$by, array_key_first($to), time() - MCC_GANG_AGAIN, $words]) !== null) {
            gang_refuse('That letter went out a moment ago.');
        }
        foreach ($to as $id => $p) {
            $db->insert('mail', ['mail_read' => 0, 'mail_from' => $by, 'mail_to' => $id, 'mail_time' => time(), 'mail_subject' => 'This is a mass mail from your gang', 'mail_text' => $words]);
            $db->exec('UPDATE `users` SET `new_mail` = `new_mail` + 1 WHERE `userid` = ?', [$id]);
        }
        return ['count' => count($to)];
    }, $members);
}

/* ---- organised crime ---- */

/** The jobs from before there were operations (Syndicate.php). No page offers them now; one that is on is finished by the hourly cron, and staff can still set one. */
function gang_start_job(int $gang, int $by, int $job): array
{
    global $db;
    return gang_act($gang, $by, 'jobs', function (array $g, array $people) use ($db, $gang, $by, $job) {
        if ((int)$g['gangCRIME'] !== 0) {
            gang_refuse('Your gang is planning a job already.');
        }
        $oc = $db->row('SELECT `ocID`, `ocNAME`, `ocUSERS` FROM `orgcrimes` WHERE `ocID` = ?', [$job]);
        if ($oc === null) {
            gang_refuse('There is no such job.');
        }
        if ((int)$db->value('SELECT COUNT(*) FROM `users` WHERE `gang` = ?', [$gang]) < (int)$oc['ocUSERS']) {
            gang_refuse("That job takes {$oc['ocUSERS']} people. You do not have them.");
        }
        $db->exec('UPDATE `gangs` SET `gangCRIME` = ?, `gangCHOURS` = ? WHERE `gangID` = ?', [$job, MCC_GANG_JOB_HOURS, $gang]);
        $name = gang_plain($oc['ocNAME']);
        gang_log($gang, gang_player_link($by, $people[$by]['username']) . ' started planning a job: ' . e($name) . '.');
        return ['name' => $name];
    });
}

/* ---- the gang itself ---- */

/** Typed words made ready to store in a column that prints as it is: escaped, and never cut in the middle of an entity. */
function gang_fit(string $typed, int $width): string
{
    while (strlen(e($typed)) > $width) {
        $typed = substr($typed, 0, -1);
    }
    return e($typed);
}

/** Why a name will not do, or '' if it will. */
function gang_name_wrong(string $name, int $gang = 0): string
{
    global $db;
    [$min, $max] = MCC_GANG_NAME;
    if (strlen($name) < $min || strlen($name) > $max || !preg_match('/[A-Za-z0-9\xC0-\xFF]/', $name) || preg_match('/[\x00-\x1F]/', $name)) {
        return "A gang needs a name of {$min} to {$max} characters.";
    }
    if (resident_marked($name)) {
        return 'Only gangs run by residents carry that mark.';
    }
    if (($why = staff_name_taken($name)) !== '') {
        return $why;
    }
    return $db->value('SELECT 1 FROM `gangs` WHERE `gangNAME` = ? AND `gangID` <> ? LIMIT 1', [e($name), $gang]) !== null ? 'There is a gang of that name already.' : '';
}

/** One request at a time chooses a gang name, so two gangs cannot take the same one at the same moment. */
function gang_name_lock(callable $work): array
{
    global $db;
    if ((int)$db->value("SELECT GET_LOCK(CONCAT('mcc_gang_name', '_', LEFT(MD5(DATABASE()), 16)), 10)") !== 1) {
        return ['ok' => false, 'why' => 'The registry is busy. Try again.'];
    }
    try {
        return $work();
    } finally {
        $db->run("SELECT RELEASE_LOCK(CONCAT('mcc_gang_name', '_', LEFT(MD5(DATABASE()), 16)))");
    }
}

function gang_rename(int $gang, int $by, string $name): array
{
    global $db;
    return gang_name_lock(fn (): array => gang_act($gang, $by, 'president', function (array $g, array $people) use ($db, $gang, $by, $name) {
        $wrong = gang_name_wrong($name, $gang);
        if ($wrong !== '') {
            gang_refuse($wrong);
        }
        if (gang_plain($g['gangNAME']) === $name) {
            gang_refuse('It is called that already.');
        }
        $db->exec('UPDATE `gangs` SET `gangNAME` = ? WHERE `gangID` = ?', [e($name), $gang]);
        $db->exec("UPDATE `forum_forums` SET `ff_name` = ? WHERE `ff_auth` = 'gang' AND `ff_owner` = ?", [e($name), $gang]);
        gang_log($gang, gang_player_link($by, $people[$by]['username']) . " renamed the gang from {$g['gangNAME']} to " . e($name) . '.');
        return [];
    }));
}

/** Change the tag, the description or the announcement. */
function gang_write(int $gang, int $by, string $what, string $text): array
{
    global $db;
    $column = ['tag' => 'gangPREF', 'desc' => 'gangDESC', 'ament' => 'gangAMENT'][$what];
    return gang_act($gang, $by, $what === 'ament' ? 'board' : 'president', function () use ($db, $gang, $what, $text, $column) {
        if ($what === 'tag') {
            if (strlen(e($text)) > MCC_GANG_TAG_MAX) {
                gang_refuse('A tag is ' . MCC_GANG_TAG_MAX . ' characters at most.');
            }
            if (($why = staff_name_taken($text)) !== '') {
                gang_refuse($why);
            }
            $store = e($text);
        } else {
            if (strlen($text) > MCC_GANG_TEXT_MAX) {
                gang_refuse('Keep it under ' . number_format(MCC_GANG_TEXT_MAX) . ' characters.');
            }
            $store = nl2br(e($text));
        }
        $db->exec("UPDATE `gangs` SET `{$column}` = ? WHERE `gangID` = ?", [$store, $gang]);
        return [];
    });
}

/** The gang's own forum, made the first time somebody opens it. Returns its id. */
function gang_forum(array $g): int
{
    global $db;
    $gang = (int)$g['gangID'];
    return (int)$db->transaction(function () use ($db, $gang) {
        $name = (string)$db->value('SELECT `gangNAME` FROM `gangs` WHERE `gangID` = ? FOR UPDATE', [$gang], '');
        $f = $db->row("SELECT `ff_id`, `ff_name` FROM `forum_forums` WHERE `ff_auth` = 'gang' AND `ff_owner` = ? ORDER BY `ff_id` LIMIT 1", [$gang]);
        if ($f === null) {
            return $db->insert('forum_forums', ['ff_name' => $name, 'ff_desc' => '', 'ff_lp_poster_name' => 'N/A', 'ff_lp_t_name' => 'N/A', 'ff_auth' => 'gang', 'ff_owner' => $gang]);
        }
        if ($f['ff_name'] !== $name) {
            $db->exec('UPDATE `forum_forums` SET `ff_name` = ? WHERE `ff_id` = ?', [$name, (int)$f['ff_id']]);
        }
        return (int)$f['ff_id'];
    });
}

/** Found a gang: made and paid for together, by a player who is in none and has the money at that moment. */
function gang_found(int $userid, string $name, string $desc): array
{
    global $db;
    return gang_name_lock(function () use ($db, $userid, $name, $desc): array {
        try {
            return $db->transaction(function () use ($db, $userid, $name, $desc) {
                $me = $db->row('SELECT `gang` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
                if ($me === null || (int)$me['gang'] !== 0) {
                    gang_refuse('You are in a gang already.');
                }
                $wrong = gang_name_wrong($name);
                if ($wrong !== '') {
                    gang_refuse($wrong);
                }
                if (strlen($desc) > MCC_GANG_TEXT_MAX) {
                    gang_refuse('Keep the description under ' . number_format(MCC_GANG_TEXT_MAX) . ' characters.');
                }
                if (!wallet_take($userid, 'money', MCC_GANG_PRICE)) {
                    gang_refuse('You need ' . money_formatter(MCC_GANG_PRICE) . ' in cash.');
                }
                $id = $db->insert('gangs', ['gangNAME' => e($name), 'gangDESC' => nl2br(e($desc)), 'gangRESPECT' => MCC_GANG_START_RESPECT, 'gangPRESIDENT' => $userid, 'gangVICEPRES' => $userid,
                    'gangCAPACITY' => MCC_GANG_START_ROOM, 'gangAMENT' => '']);
                $db->insert('v4_gang', ['gang' => $id, 'week' => turf_week()]);
                $db->exec('UPDATE `users` SET `gang` = ?, `daysingang` = 0 WHERE `userid` = ?', [$id, $userid]);
                crew_settled($userid);
                house_open($id, time(), $userid, (string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$userid], ''));
                wire_post('gang', $userid, "founded a gang: {$name}");
                return ['ok' => true, 'id' => $id];
            });
        } catch (DomainException $no) {
            return ['ok' => false, 'why' => $no->getMessage()];
        }
    });
}

/**
 * Close the gang for good. A president can never leave (somebody has to hold the office), so without this a player
 * who founds a gang and is alone in it could never be out of it. Only when nobody else is in it and the vault is empty.
 */
function gang_disband(int $gang, int $by): array
{
    global $db;
    return gang_act($gang, $by, 'president', function (array $g) use ($db, $gang) {
        if ((int)$db->value('SELECT COUNT(*) FROM `users` WHERE `gang` = ?', [$gang]) > 1) {
            gang_refuse('There are others in the gang. Hand it to one of them and leave.');
        }
        if ((int)$g['gangMONEY'] > 0 || (int)$g['gangCRYSTALS'] > 0) {
            gang_refuse('There is something left in the vault. Take it out first.');
        }
        if ($db->value('SELECT 1 FROM `v4_gang_works` WHERE `gang` = ?', [$gang]) !== null) {
            gang_refuse('The builders are in, and paid. Call the work off first and the money goes back in the vault.');
        }
        if ($db->value("SELECT 1 FROM `v4_gang_debts` WHERE `gang` = ? AND `live` = 1 AND `state` = 'owed' AND `userid` <> ? LIMIT 1", [$gang, (int)$g['gangPRESIDENT']]) !== null) {
            gang_refuse('Somebody still owes the gang money. Strike it off first, or wait for it.');
        }
        gang_close($g);
        return ['name' => gang_plain($g['gangNAME'])];
    }, gang_close_people($gang), gang_close_gangs($gang));
}

/** Everybody gang_close() pays, tells or hands something to, those who asked to join included: lock them before the gang, as gang_act() does with $users. */
function gang_close_people(int $gang): array
{
    global $db;
    return array_map('intval', array_column($db->all('SELECT `userid` FROM `users` WHERE `gang` = ? UNION SELECT `giver` FROM `v4_gang_stock` WHERE `gang` = ? AND `qty` > 0 UNION SELECT `userid` FROM `v4_spies` WHERE `home` = ? AND `live` = 1 UNION SELECT `userid` FROM `v4_gang_debts` WHERE `gang` = ? AND `live` = 1 UNION SELECT `appUSER` FROM `applications` WHERE `appGANG` = ?', [$gang, $gang, $gang, $gang, $gang]), 'userid'));
}

/** The gangs it is at war with: they win when it closes. */
function gang_close_gangs(int $gang): array
{
    global $db;
    return array_map('intval', array_column($db->all('SELECT IF(`warDECLARER` = ?, `warDECLARED`, `warDECLARER`) AS `id` FROM `gangwars` WHERE `warDECLARER` = ? OR `warDECLARED` = ?', [$gang, $gang, $gang]), 'id'));
}

/**
 * The end of a gang, however it comes: closed by its last member, or broken in a war. Everything it had is settled
 * first (wars lost, the armoury back to whoever stocked it, the vault shared out among the members) and then every
 * trace of it goes: applications, offers to surrender, ranks, the building, and its forum.
 *
 * Call inside a transaction with the people in gang_close_people(), the gang and the gangs in gang_close_gangs()
 * locked. $g is its row, read under that lock. What the city paid a gang of residents is never shared out. $said: the residents' book has been told.
 */
function gang_close(array $g, bool $said = false): void
{
    global $db;
    $gang = (int)$g['gangID'];
    $city = $db->value('SELECT `city` FROM `v4_resident_gangs` WHERE `gang` = ?', [$gang]);
    $may = null;
    if ($city !== null) {
        $may = resident_gang_vault_trim($gang);
        $said || resident_charter_rest($gang, 'broken');
        $g = ['gangMONEY' => min((int)$g['gangMONEY'], $may['money']), 'gangCRYSTALS' => min((int)$g['gangCRYSTALS'], $may['crystals'])] + $g;
        $said || resident_news('gang', (int)$g['gangPRESIDENT'], 'has lost ' . gang_plain($g['gangNAME']) . ', which was broken in a war', (int)$city, 1, 0, $gang);
        unset($GLOBALS['mcc_pact_manners']);
    }
    foreach ($db->all('SELECT `warID` FROM `gangwars` WHERE `warDECLARER` = ? OR `warDECLARED` = ? ORDER BY `warID`', [$gang, $gang]) as $w) {
        gang_war_finish((int)$w['warID'], 'broken', $gang);
    }
    armoury_empty($g);
    // what the builders were paid for work that will never be finished belongs with the rest, and so does what the city holds for a treaty, or a purse nobody earned
    $money = (int)$g['gangMONEY'] + pact_fold($gang) + spy_fold($gang) + syn_fold($g) + house_fold($gang) + siege_fold($gang) + (int)$db->value('SELECT `cost` FROM `v4_gang_works` WHERE `gang` = ?', [$gang], 0);
    $money = $may === null ? $money : min($money, $may['money']);
    $members = $db->all('SELECT `userid`, `money`, `crystals` FROM `users` WHERE `gang` = ? ORDER BY `userid` = ? DESC, `userid`', [$gang, (int)$g['gangPRESIDENT']]);
    foreach (['money' => max(0, $money), 'crystals' => max(0, (int)$g['gangCRYSTALS'])] as $wallet => $left) {
        foreach ($members as $i => $m) {                                   // an equal share; the odd one goes to whoever is first
            $share = min((int)ceil($left / (count($members) - $i)), max(0, MCC_GANG_MAX - (int)$m[$wallet]));
            wallet_give((int)$m['userid'], $wallet, $share);
            $left -= $share;
        }
    }
    $db->exec('UPDATE `users` SET `gang` = 0, `daysingang` = 0 WHERE `gang` = ?', [$gang]);
    crew_fold($g);
    $db->exec('DELETE FROM `surrenders` WHERE `surWHO` = ? OR `surTO` = ?', [$gang, $gang]);
    foreach (['v4_gang', 'v4_gang_rooms', 'v4_gang_works', 'v4_gang_stock', 'v4_gang_loans', 'v4_gang_moves', 'v4_gang_ranks', 'v4_gang_posts', 'v4_gang_paid', 'v4_gang_deeds', 'v4_gang_goals', 'v4_rolls', 'v4_gang_left', 'v4_gang_ops', 'v4_gang_kit', 'v4_gang_wants', 'v4_gang_lending', 'v4_gang_book', 'v4_gang_chair', 'v4_gang_chair_says', 'v4_turf_aim', 'v4_resident_gangs'] as $table) {
        $db->exec("DELETE FROM `{$table}` WHERE `gang` = ?", [$gang]);
    }
    foreach ($db->all("SELECT `ff_id` FROM `forum_forums` WHERE `ff_auth` = 'gang' AND `ff_owner` = ?", [$gang]) as $f) {
        $db->exec('DELETE FROM `forum_topics` WHERE `ft_forum_id` = ?', [(int)$f['ff_id']]);
        $db->exec('DELETE FROM `forum_posts` WHERE `fp_forum_id` = ?', [(int)$f['ff_id']]);
        $db->exec('DELETE FROM `forum_forums` WHERE `ff_id` = ?', [(int)$f['ff_id']]);
    }
    $db->exec('DELETE FROM `gangs` WHERE `gangID` = ?', [$gang]);
}
