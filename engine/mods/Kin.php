<?php
declare(strict_types=1);

/**
 * Company: a newcomer belongs to somebody within a day, and somebody who has been away is met at the door.
 *
 * A new player is left alone until they have done a few things. Then they are told, once, that there is company to be had:
 * welcome.php has somebody to meet, a gang, a post and a fight, each by name (FirstFaces.php), and mentors.php the mentors. Nothing asks twice, and everything can be put away.
 *
 * Mentors are players who offered. A newcomer picks one, or takes the one the page suggests, and either can end it with one
 * button. For the newcomer's first 30 days both are paid a little as the newcomer reaches real milestones; nothing is
 * ever paid for signing up, and a milestone is paid once in a newcomer's life, whoever is beside them.
 *
 * Against mentoring your own second account: two accounts that share an address or a mailbox cannot be paired, and if they
 * come to share one later the mentor's pay stops. What gets past that is not worth the trouble: a mentor can earn
 * MCC_MENTOR_MONTH milestones in 30 days, some $30,000, which at the level a mentor must have is less than two days of missions.
 */
const MCC_KIN_NEW_DAYS = 30;               // how long somebody counts as new
const MCC_KIN_READY = 5;                   // things done (a crime, a session in the gym...) before the welcome is mentioned
const MCC_KIN_AWAY = 7 * 86400;            // away this long, and the door is held open
const MCC_KIN_BACK_SHOWN = 3 * 86400;      // how long the summary stays on the home page
const MCC_MENTOR_LEVEL = 10;
const MCC_MENTOR_AGE = 7 * 86400;          // how old an account must be to mentor
const MCC_MENTOR_PLACES = 3;               // newcomers one mentor can have at once
const MCC_MENTOR_SEEN = 3 * 86400;         // a mentor who has not been in for this long is not suggested to anybody
const MCC_MENTOR_MONTH = 15;               // milestones a mentor is paid for in any 30 days
const MCC_MENTOR_WORDS = 200;
const MCC_MENTOR_CHANGES = 5;              // mentors a newcomer can go through
/** counter => what it takes, and what it pays: [money, gold] for the newcomer, then for the mentor. */
const MCC_MENTOR_STEPS = [
    'crimes' => ['stat' => 'crimes', 'target' => 25, 'text' => '25 crimes that came off', 'new' => [1000, 1], 'mentor' => [1000, 0]],
    'level3' => ['stat' => 'level', 'target' => 3, 'text' => 'Level 3', 'new' => [1500, 0], 'mentor' => [1000, 0]],
    'gym' => ['stat' => 'gym', 'target' => 100, 'text' => '100 sessions in the gym', 'new' => [2000, 1], 'mentor' => [1500, 0]],
    'missions' => ['stat' => 'missions', 'target' => 6, 'text' => '6 missions finished', 'new' => [3000, 1], 'mentor' => [2000, 1]],
    'level6' => ['stat' => 'level', 'target' => 6, 'text' => 'Level 6', 'new' => [4000, 2], 'mentor' => [3000, 1]],
    'level10' => ['stat' => 'level', 'target' => 10, 'text' => 'Level 10', 'new' => [6000, 3], 'mentor' => [5000, 2]],
];

// ---- prompts: shown once, or put away for good

function prompt_gone(int $userid, string $prompt): bool
{
    global $db;
    return $db->value('SELECT 1 FROM `v4_prompts` WHERE `userid` = ? AND `prompt` = ?', [$userid, $prompt]) !== null;
}

/** True the first time only. */
function prompt_put_away(int $userid, string $prompt): bool
{
    global $db;
    return $db->exec('INSERT IGNORE INTO `v4_prompts` (`userid`, `prompt`, `at`) VALUES (?, ?, ?)', [$userid, $prompt, time()]) === 1;
}

/** The button that puts a prompt away for good. prompt.php does it and returns to the home page. */
function prompt_close(string $prompt, string $words = 'Do not show this again'): string
{
    return talk_form('prompt.php', "<button class='ghost'>{$words}</button>", ['p' => $prompt], 'prompt-x');
}

// ---- newcomers

function kin_is_new(array $ir, ?int $now = null): bool
{
    return (int)$ir['signedup'] > ($now ?? time()) - MCC_KIN_NEW_DAYS * 86400;
}

/** A counter moved: tell a newcomer about the welcome page, once, when they have had a proper look around. */
function kin_progress(int $userid, string $stat, int $added, int $total): void
{
    global $db, $ir;
    static $told = [];
    if (!isset($ir['userid']) || (int)$ir['userid'] !== $userid || !isset($ir['signedup']) || !kin_is_new($ir) || isset($told[$userid])) {
        return;
    }
    if (in_array($stat, ['level', 'streak', 'daily', 'chat', 'crime_money', 'votes_cast'], true) || $total < MCC_KIN_READY
        && (int)$db->value("SELECT COALESCE(SUM(`amount`), 0) FROM `v3_progress` WHERE `userid` = ? AND `stat` IN ('crimes', 'gym', 'fights_won', 'shop_buy', 'cars_stolen')", [$userid]) < MCC_KIN_READY) {
        return;
    }
    $told[$userid] = true;
    if (prompt_put_away($userid, 'welcome')) {
        event_add($userid, "You know your way around now. The city is easier with company: <a href='welcome.php'>somebody to meet, a gang, a post and a fight</a>.");
    }
}

/**
 * Up to $limit gangs a newcomer could join: [['id', 'name', 'pitch', 'where' (all three safe HTML), 'members', 'active' (seen this week)], ...].
 * gangs_recruiting() (the gang headquarters) knows who is really looking; without it, gangs with room, the liveliest first.
 */
function kin_gangs(int $limit = 3, int $level = 1): array
{
    global $db;
    $out = [];
    if (function_exists('gangs_recruiting')) {
        $all = gangs_recruiting(30);                                 // more than are shown: some may want a higher level than the reader has
        // which of them do, and all the residents' own: there are ten or so of those
        $rows = $db->all(($all ? "SELECT `gang`, 'high' AS `charter`, '' AS `gangNAME`, 0 AS `gangCAPACITY`, 0 AS `gangRESPECT`, '' AS `cityname`, 0 AS `cityminlevel`, 0 AS `members` FROM `v4_gang` WHERE `want_level` > ? AND `gang` IN (" . implode(', ', array_column($all, 'id')) . ') UNION ALL ' : '')
            . 'SELECT `x`.`gang`, `x`.`charter`, `g`.`gangNAME`, `g`.`gangCAPACITY`, `g`.`gangRESPECT`, `c`.`cityname`, COALESCE(`c`.`cityminlevel`, 1) AS `cityminlevel`, (SELECT COUNT(*) FROM `users` AS `u` WHERE `u`.`gang` = `x`.`gang`) AS `members` FROM `v4_resident_gangs` AS `x` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang` LEFT JOIN `cities` AS `c` ON `c`.`cityid` = `x`.`city`', $all ? [$level] : []);
        $high = array_map('intval', array_column(array_filter($rows, fn (array $r): bool => $r['charter'] === 'high'), 'gang'));
        foreach (array_slice(array_filter($all, fn (array $g): bool => !in_array($g['id'], $high, true)), 0, $limit) as $g) {                    // plain text, as its officers typed it
            $out[] = ['id' => (int)$g['id'], 'name' => text_show((string)$g['name']), 'pitch' => text_show((string)$g['pitch']), 'members' => (int)$g['members'], 'active' => (int)$g['active'],
                'where' => 'Number ' . number_format((int)$g['place']) . ' of the gangs' . (isset($g['division']) ? ', ' . text_show((string)$g['division']) : '')];
        }
        if (count($out) < $limit) {                                  // the residents' gangs make up the number, but not one that would only say no for want of a good turn
            // first those in a city the reader is let into, and of them the ones in good standing
            usort($rows, fn (array $a, array $b): int => [(int)$a['cityminlevel'] > $level, (int)$b['gangRESPECT'], (int)$a['gang']] <=> [(int)$b['cityminlevel'] > $level, (int)$a['gangRESPECT'], (int)$b['gang']]);
            foreach ($rows as $g) {
                $c = resident_charter((string)$g['charter']);
                if ($c !== null && $c[4] <= $level && $c[5] <= 0 && (int)$g['members'] < (int)$g['gangCAPACITY'] && count($out) < $limit) {
                    $out[] = ['id' => (int)$g['gang'], 'name' => gang_show($g['gangNAME']), 'pitch' => e($c[3]), 'members' => (int)$g['members'], 'active' => null, 'where' => 'Run by residents' . ($g['cityname'] !== null ? ', in ' . gang_show($g['cityname']) : '')];
                }
            }
        }
        return $out;
    }
    foreach ($db->all('SELECT `g`.`gangID`, `g`.`gangNAME`, `g`.`gangDESC`, `g`.`gangCAPACITY`, COUNT(`u`.`userid`) AS `members`, COALESCE(SUM(`u`.`laston` > ?), 0) AS `active`
                       FROM `gangs` AS `g` INNER JOIN `users` AS `u` ON `u`.`gang` = `g`.`gangID` GROUP BY `g`.`gangID`, `g`.`gangNAME`, `g`.`gangDESC`, `g`.`gangCAPACITY`
                       HAVING `members` < `g`.`gangCAPACITY` ORDER BY `active` DESC, `members` DESC, `g`.`gangID` LIMIT ' . max(1, min($limit, 10)), [time() - 7 * 86400]) as $g) {
        $room = (int)$g['gangCAPACITY'] - (int)$g['members'];
        $out[] = ['id' => (int)$g['gangID'], 'name' => gang_show($g['gangNAME']), 'pitch' => text_show(text_cut(text_from_html($g['gangDESC']), 160)), 'members' => (int)$g['members'], 'active' => (int)$g['active'],
            'where' => number_format($room) . ($room === 1 ? ' place open' : ' places open')];
    }
    return $out;
}

// ---- mentors

/** The marks two accounts could share: addresses they have used, and the mailbox behind the email ("a.b+c@x" and "ab@x" are one). */
function kin_marks(array $u): array
{
    $out = [];
    foreach (['lastip', 'lastip_login', 'lastip_signup'] as $c) {
        $ip = trim((string)$u[$c]);
        if ($ip !== '' && !in_array($ip, ['127.0.0.1', '::1', '0.0.0.0'], true)) {        // what an account starts with, and what everybody has behind some proxies
            $out[] = $ip;
        }
    }
    [$box, $host] = explode('@', strtolower(trim((string)$u['email'])), 2) + [1 => ''];
    $box = str_replace('.', '', strtok($box, '+') ?: '');
    if ($box !== '' && $host !== '') {
        $out[] = "{$box}@{$host}";
    }
    return array_unique($out);
}

/** Do two accounts look like one person's? */
function kin_same_hand(int $a, int $b): bool
{
    global $db;
    $rows = $db->all('SELECT `userid`, `lastip`, `lastip_login`, `lastip_signup`, `email` FROM `users` WHERE `userid` IN (?, ?)', [$a, $b]);
    return count($rows) !== 2 || array_intersect(kin_marks($rows[0]), kin_marks($rows[1])) !== [];
}

/** Why this player cannot mentor, or null if they can. */
function mentor_bar(array $ir): ?string
{
    return match (true) {
        (int)$ir['level'] < MCC_MENTOR_LEVEL => 'Mentors are level ' . MCC_MENTOR_LEVEL . ' or higher. You are level ' . (int)$ir['level'] . '.',
        (int)$ir['signedup'] > time() - MCC_MENTOR_AGE => 'You have been in town less than a week. Come back when you know where things are.',
        (int)$ir['mailban'] > 0 => 'You are banned from mail, so nobody could ask you anything.',
        default => null,
    };
}

/** Offer to mentor, or change the offer. Null when done, or why not. */
function mentor_offer(array $ir, string $words, int $places, bool $open): ?string
{
    global $db;
    $why = mentor_bar($ir);
    if ($why !== null && $open) {
        return $why;
    }
    if (text_length($words) > MCC_MENTOR_WORDS) {
        return 'Keep it under ' . MCC_MENTOR_WORDS . ' characters. That was ' . text_length($words) . '.';
    }
    if ($places < 1 || $places > MCC_MENTOR_PLACES) {
        return 'Take on between 1 and ' . MCC_MENTOR_PLACES . '.';
    }
    if ((int)$db->value('SELECT `barred` FROM `v4_mentors` WHERE `userid` = ?', [(int)$ir['userid']], 0) === 1) {
        return 'Staff have asked you to stop mentoring. If you think that is a mistake, open a support ticket.';
    }
    $db->run('INSERT INTO `v4_mentors` (`userid`, `words`, `places`, `open`, `since`) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE `words` = VALUES(`words`), `places` = VALUES(`places`), `open` = VALUES(`open`)',
        [(int)$ir['userid'], $words, $places, $open ? 1 : 0, time()]);
    return null;
}

/**
 * Mentors this newcomer could have, the most recently seen first: active, with a free place, neither ignoring the other, and
 * not the newcomer under another hat. One query, and another when there is anybody. $only looks at one mentor.
 */
function mentors_for(int $userid, int $limit = 3, int $only = 0): array
{
    global $db;
    $rows = $db->all('SELECT `m`.`userid`, `m`.`words`, `m`.`places`, `u`.`username`, `u`.`level`, `u`.`laston`, `u`.`hospital`, `u`.`jail`, `u`.`gang`, `u`.`lastip`, `u`.`lastip_login`, `u`.`lastip_signup`, `u`.`email`, `g`.`gangPREF`,
            (SELECT COUNT(*) FROM `v4_mentoring` AS `x` WHERE `x`.`mentor` = `m`.`userid` AND `x`.`live` IS NOT NULL AND `x`.`until` > ?) AS `has`,
            (SELECT COUNT(DISTINCT `s`.`newcomer`) FROM `v4_mentor_steps` AS `s` WHERE `s`.`mentor` = `m`.`userid`) AS `helped`
        FROM `v4_mentors` AS `m` INNER JOIN `users` AS `u` ON `u`.`userid` = `m`.`userid` LEFT JOIN `gangs` AS `g` ON `g`.`gangID` = `u`.`gang` AND `u`.`gang` > 0
        WHERE `m`.`open` = 1 AND `m`.`barred` = 0 AND `u`.`fedjail` = 0 AND `u`.`mailban` = 0 AND `u`.`laston` > ? AND `m`.`userid` <> ?' . ($only > 0 ? ' AND `m`.`userid` = ?' : '') . '
          AND NOT EXISTS (SELECT 1 FROM `blacklist` AS `b` WHERE (`b`.`bl_ADDER` = `m`.`userid` AND `b`.`bl_ADDED` = ?) OR (`b`.`bl_ADDER` = ? AND `b`.`bl_ADDED` = `m`.`userid`))
        HAVING `has` < `m`.`places` ORDER BY `u`.`laston` DESC LIMIT 40', [time(), time() - MCC_MENTOR_SEEN, $userid, ...($only > 0 ? [$only] : []), $userid, $userid]);
    $me = $rows ? $db->row('SELECT `lastip`, `lastip_login`, `lastip_signup`, `email` FROM `users` WHERE `userid` = ?', [$userid]) : null;
    $mine = $me === null ? [] : kin_marks($me);
    $out = [];
    foreach ($rows as $r) {
        if (array_intersect($mine, kin_marks($r)) === []) {
            unset($r['lastip'], $r['lastip_login'], $r['lastip_signup'], $r['email']);
            $out[] = $r;
        }
    }
    return array_slice($out, 0, $limit);
}

/** The newcomer's mentor: the arrangement with the mentor's name and whereabouts, or null. One past its time is put to bed here. */
function mentor_of(int $userid): ?array
{
    global $db;
    $r = $db->row('SELECT `a`.*, `m`.`words`, `u`.`username`, `u`.`level`, `u`.`laston`, `u`.`hospital`, `u`.`jail` FROM `v4_mentoring` AS `a` LEFT JOIN `users` AS `u` ON `u`.`userid` = `a`.`mentor`
                   LEFT JOIN `v4_mentors` AS `m` ON `m`.`userid` = `a`.`mentor` WHERE `a`.`live` = ?', [$userid]);
    if ($r !== null && ((int)$r['until'] <= time() || $r['username'] === null)) {
        $db->exec('UPDATE `v4_mentoring` SET `live` = NULL, `ended` = `until` WHERE `id` = ? AND `live` IS NOT NULL', [$r['id']]);
        return null;
    }
    return $r;
}

/** Everybody this mentor has now, with how far each has got. Two queries. */
function mentor_newcomers(int $mentor): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT `a`.`id`, `a`.`began`, `a`.`until`, `u`.`userid`, `u`.`username`, `u`.`level`, `u`.`laston`, `u`.`hospital`, `u`.`jail`, `u`.`gang` FROM `v4_mentoring` AS `a` INNER JOIN `users` AS `u` ON `u`.`userid` = `a`.`newcomer`
                       WHERE `a`.`mentor` = ? AND `a`.`live` IS NOT NULL AND `a`.`until` > ? ORDER BY `a`.`began`', [$mentor, time()]) as $r) {
        $out[(int)$r['userid']] = $r + ['steps' => []];
    }
    if ($out) {
        foreach ($db->all('SELECT `newcomer`, `step`, `at` FROM `v4_mentor_steps` WHERE `newcomer` IN (' . implode(',', array_fill(0, count($out), '?')) . ')', array_keys($out)) as $s) {
            $out[(int)$s['newcomer']]['steps'][$s['step']] = (int)$s['at'];
        }
    }
    return $out;
}

/**
 * A newcomer takes a mentor. Milestones already behind them are written down as reached, so nobody is paid for the past.
 * Null when done, or why not.
 */
function mentor_take(array $ir, int $mentor): ?string
{
    global $db;
    $id = (int)$ir['userid'];
    if (!kin_is_new($ir)) {
        return 'Mentors are for the first ' . MCC_KIN_NEW_DAYS . ' days. You are past needing one.';
    }
    $why = 'That did not go through. Try again.';
    $done = $db->attempt(function () use ($db, $ir, $id, $mentor, &$why): bool {
        $row = $db->row('SELECT `places` FROM `v4_mentors` WHERE `userid` = ? FOR UPDATE', [$mentor]);         // one at a time for each mentor: places cannot be oversold
        if ($row === null || !mentors_for($id, 1, $mentor)) {
            $why = 'They cannot take anybody on just now. Pick somebody else.';
            return false;
        }
        if ((int)$db->value('SELECT COUNT(*) FROM `v4_mentoring` WHERE `newcomer` = ?', [$id]) >= MCC_MENTOR_CHANGES) {
            $why = 'You have been through ' . MCC_MENTOR_CHANGES . ' mentors. The chat may suit you better.';
            return false;
        }
        $db->exec('UPDATE `v4_mentoring` SET `live` = NULL, `ended` = `until` WHERE `live` = ? AND `until` <= ?', [$id, time()]);
        if ($db->exec('INSERT IGNORE INTO `v4_mentoring` (`mentor`, `newcomer`, `live`, `began`, `until`) VALUES (?, ?, ?, ?, ?)',
                [$mentor, $id, $id, time(), (int)$ir['signedup'] + MCC_KIN_NEW_DAYS * 86400]) !== 1) {
            $why = 'You already have a mentor.';
            return false;
        }
        $have = progress_all($id);
        $have['level'] = max($have['level'], (int)$ir['level']);
        foreach (MCC_MENTOR_STEPS as $key => $s) {
            if ($have[$s['stat']] >= $s['target']) {
                $db->exec('INSERT IGNORE INTO `v4_mentor_steps` (`newcomer`, `step`, `mentor`, `at`, `paid`) VALUES (?, ?, 0, ?, 2)', [$id, $key, time()]);
            }
        }
        return true;
    });
    if ($done) {
        event_add($mentor, "<a href='viewuser.php?u={$id}'>" . e((string)$ir['username']) . "</a> is new in town and has picked you as a mentor. <a href='mentors.php'>Say hello if you like</a>.");
    }
    return $done ? null : $why;
}

/** End it, from either side. The other is told without being told why. */
function mentor_end(int $id, int $by, string $name): bool
{
    global $db;
    $r = $db->row('SELECT `mentor`, `newcomer` FROM `v4_mentoring` WHERE `id` = ? AND `live` IS NOT NULL AND (`mentor` = ? OR `newcomer` = ?)', [$id, $by, $by]);
    if ($r === null || $db->exec('UPDATE `v4_mentoring` SET `live` = NULL, `ended` = ? WHERE `id` = ? AND `live` IS NOT NULL', [time(), $id]) !== 1) {
        return false;
    }
    event_add((int)$r['mentor'] === $by ? (int)$r['newcomer'] : (int)$r['mentor'], e($name) . ' has ended the mentoring. It happens. ' . ((int)$r['mentor'] === $by ? "<a href='mentors.php'>There are others</a>." : 'The place is free for somebody else.'));
    return true;
}

/**
 * Pay somebody during a page that is about something else, or somebody else's page: the note says what for, where the ledger
 * would only name the page. Call it inside a transaction.
 */
function kin_pay(int $userid, int $money, int $crystals, string $note): void
{
    global $db;
    if ($db->exec('UPDATE `users` SET `money` = `money` + ?, `crystals` = `crystals` + ? WHERE `userid` = ?', [$money, $crystals, $userid]) === 1) {
        ledger_add($userid, 'money', $money, $note);
        ledger_add($userid, 'crystals', $crystals, $note);
    }
}

/** A newcomer's counter moved: if that is a milestone and somebody is beside them, pay the newcomer now and the mentor when the page is done. */
function mentor_progress(int $userid, string $stat, int $added, int $total): void
{
    global $db, $ir;
    $due = array_filter(MCC_MENTOR_STEPS, fn (array $s): bool => $s['stat'] === $stat && $total >= $s['target']);
    if (!$due || (isset($ir['userid'], $ir['signedup']) && (int)$ir['userid'] === $userid && !kin_is_new($ir))) {
        return;
    }
    $a = $db->row('SELECT `a`.`mentor`, `u`.`username` FROM `v4_mentoring` AS `a` INNER JOIN `users` AS `u` ON `u`.`userid` = `a`.`newcomer` WHERE `a`.`live` = ? AND `a`.`until` > ?', [$userid, time()]);
    if ($a === null) {
        return;
    }
    foreach ($due as $key => $s) {
        $got = $db->attempt(function () use ($db, $userid, $key, $s, $a): bool {
            if ($db->exec('INSERT IGNORE INTO `v4_mentor_steps` (`newcomer`, `step`, `mentor`, `at`) VALUES (?, ?, ?, ?)', [$userid, $key, $a['mentor'], time()]) !== 1) {
                return false;
            }
            [$money, $crystals] = $s['new'];
            kin_pay($userid, $money, $crystals, 'milestone');
            event_add($userid, "Milestone: <b>{$s['text']}</b>. " . gang_sum($money, $crystals) . " from the <a href='mentors.php'>mentors' fund</a>, and something for your mentor too.");
            return true;
        });
        if ($got) {
            // the mentor's row is touched only when this player's own work is finished, so two busy players never wait on each other
            register_shutdown_function('mentor_settle', (int)$a['mentor']);
        }
    }
}

/** Pay a mentor for every milestone not paid yet. Each is paid once, whoever gets here first. Returns the money paid. */
function mentor_settle(int $mentor): int
{
    global $db;
    $sum = 0;
    foreach ($db->all('SELECT `s`.`newcomer`, `s`.`step`, `u`.`username` FROM `v4_mentor_steps` AS `s` LEFT JOIN `users` AS `u` ON `u`.`userid` = `s`.`newcomer` WHERE `s`.`mentor` = ? AND `s`.`paid` = 0', [$mentor]) as $r) {
        $s = MCC_MENTOR_STEPS[$r['step']] ?? null;
        $got = 0;
        $paid = $db->attempt(function () use ($db, $mentor, $r, $s, &$got): bool {
            $got = 0;
            $db->value('SELECT `userid` FROM `v4_mentors` WHERE `userid` = ? FOR UPDATE', [$mentor]);
            $paid = (int)$db->value('SELECT COUNT(*) FROM `v4_mentor_steps` WHERE `mentor` = ? AND `paid` = 1 AND `at` > ?', [$mentor, time() - 30 * 86400]);
            $pay = $s !== null && $paid < MCC_MENTOR_MONTH && !kin_same_hand($mentor, (int)$r['newcomer']);
            if ($db->exec('UPDATE `v4_mentor_steps` SET `paid` = ? WHERE `newcomer` = ? AND `step` = ? AND `paid` = 0', [$pay ? 1 : 2, $r['newcomer'], $r['step']]) !== 1) {
                return false;
            }
            if ($pay) {
                [$money, $crystals] = $s['mentor'];
                kin_pay($mentor, $money, $crystals, 'mentoring');
                $got = $money;
                event_add($mentor, "<a href='viewuser.php?u={$r['newcomer']}'>" . e((string)$r['username']) . "</a> has reached a milestone: <b>{$s['text']}</b>. " . gang_sum($money, $crystals) . " for your trouble. <a href='mentors.php'>Your newcomers</a>");
            }
            return true;
        });
        $sum += $paid ? $got : 0;
    }
    return $sum;
}

/** The milestones as a list, reached or not: $steps is [step => when]. $for is 'new' or 'mentor': whose pay to show. */
function mentor_steps_html(array $steps, string $for): string
{
    $out = '';
    foreach (MCC_MENTOR_STEPS as $key => $s) {
        $done = isset($steps[$key]);
        $out .= '<li' . ($done ? " class='done'" : '') . '>' . ui_icon($done ? 'check' : 'clock', 16) . "<span>{$s['text']}<span class='vh'>" . ($done ? ' (reached)' : ' (still to come)') . '</span></span><small>' . gang_sum(...$s[$for]) . '</small></li>';
    }
    return "<ol class='steps'>{$out}</ol>";
}

/** Write to, ignore, report: beside every name on the pages that introduce people. mentors.php does the ignoring. */
function kin_links(int $userid): string
{
    return "<div class='kin-links'><a href='mailbox.php?with={$userid}'>Write to them</a>" . talk_form('mentors.php', "<button class='linkish'>Ignore</button>", ['do' => 'ignore', 'who' => $userid]) . "<a href='preport.php?ID={$userid}'>Report</a></div>";
}

// ---- coming back

/**
 * Runs as each page draws its skyline. `laston` is still what it was before this page, so a long gap shows here and nowhere
 * else. What a week away would have cost is put back: the daily streak carries on from where it was.
 */
function kin_visit(array $ir): string
{
    global $db;
    $now = time();
    if ((int)$ir['laston'] > 0 && (int)$ir['laston'] < $now - MCC_KIN_AWAY) {
        $id = (int)$ir['userid'];
        $db->run('INSERT INTO `v4_away` (`userid`, `left_at`, `back_at`, `closed`) VALUES (?, ?, ?, 0)
                  ON DUPLICATE KEY UPDATE `left_at` = IF(VALUES(`left_at`) >= `back_at`, VALUES(`left_at`), `left_at`), `closed` = IF(VALUES(`left_at`) >= `back_at`, 0, `closed`), `back_at` = IF(VALUES(`left_at`) >= `back_at`, VALUES(`back_at`), `back_at`)',
            [$id, (int)$ir['laston'], $now]);
        $db->exec('UPDATE `v3_daily` SET `last_claim` = ? WHERE `userid` = ? AND `streak` > 0 AND `last_claim` < ?', [date('Y-m-d', $now - 86400), $id, date('Y-m-d', $now - 86400)]);
    }
    return '';
}

/** "12 days", "5 weeks", "7 months". */
function kin_span(int $seconds): string
{
    $days = intdiv($seconds, 86400);
    [$n, $word] = $days >= 61 ? [intdiv($days, 30), 'month'] : ($days >= 21 ? [intdiv($days, 7), 'week'] : [$days, 'day']);
    return "{$n} {$word}" . ($n === 1 ? '' : 's');
}

/** What changed since a moment, as [[icon, HTML], ...]: good news and plain facts. $wire: with a count of the letters, who is new and what was on the Wire, where city_digest() and the letters themselves are not beside it. Five queries at most. */
function kin_changes(array $ir, int $since, bool $wire = true): array
{
    global $db;
    $id = (int)$ir['userid'];
    $out = [];
    $n = fn (int $n, string $one, string $many): string => '<b>' . number_format($n) . '</b> ' . ($n === 1 ? $one : $many);
    $r = $db->row("SELECT (SELECT COALESCE(SUM(`delta`), 0) FROM `v3_ledger` WHERE `userid` = ? AND `at` > ? AND `wallet` = 'money' AND `delta` > 0) AS `earned`,
                          (SELECT COUNT(*) FROM `users` WHERE `signedup` > ? AND `user_level` = 1) AS `joined`, (SELECT `streak` FROM `v3_daily` WHERE `userid` = ?) AS `streak`,
                          (SELECT `gangNAME` FROM `gangs` WHERE `gangID` = ?) AS `gang`, (SELECT COUNT(*) FROM `users` WHERE `gang` = ? AND ? > 0) AS `members`,
                          (SELECT COUNT(*) FROM `v4_paper` WHERE `state` = 'printed' AND `decided` > ?) AS `pieces`", [$id, $since, $since, $id, (int)$ir['gang'], (int)$ir['gang'], (int)$ir['gang'], $since]);
    if ((int)$r['streak'] > 0) {
        $out[] = ['gift', 'Your daily reward carries on from day ' . (int)$r['streak'] . '. Being away did not break it.'];
    }
    if ($wire && (int)$ir['new_mail'] > 0) {
        $out[] = ['mail', "<a href='mailbox.php'>" . $n((int)$ir['new_mail'], 'letter', 'letters') . '</a> came for you.'];
    }
    if ((int)$r['earned'] > 0) {
        $out[] = ['bank', money_formatter((int)$r['earned']) . " came in while you were out. <a href='ledger.php'>Your statement</a> says where from."];
    }
    if ($r['gang'] !== null) {
        $out[] = ['users', "Your place in <a href='yourgang.php'>" . gang_show($r['gang']) . '</a> was kept. There ' . ((int)$r['members'] === 1 ? 'is one of you' : 'are ' . number_format((int)$r['members']) . ' of you') . ' now.'];
    }
    if ($wire && (int)$r['joined'] > 0) {
        $out[] = ['user', $n((int)$r['joined'], 'new face has', 'new faces have') . ' got off the train.'];
    }
    $news = $wire ? array_column($db->all('SELECT `w`.`kind`, COUNT(*) AS `n` FROM `v4_wire` AS `w` LEFT JOIN `users` AS `u` ON `u`.`userid` = `w`.`userid` WHERE `w`.`at` > ? AND ' . MCC_WIRE_PLAYERS . ' GROUP BY `w`.`kind`', [$since]), 'n', 'kind') : [];
    $done = array_filter([(int)($news['heist'] ?? 0) > 0 ? $n((int)$news['heist'], 'heist', 'heists') : '', (int)($news['boss'] ?? 0) > 0 ? $n((int)$news['boss'], 'line about the Most Wanted', 'lines about the Most Wanted') : '',
        (int)($news['level'] ?? 0) > 0 ? $n((int)$news['level'], 'player making a name', 'players making a name') : '']);
    if ($done) {
        $out[] = ['news', 'On <a href=\'wire.php\'>the Wire</a>: ' . implode(', ', $done) . '.'];
    }
    if ((int)$r['pieces'] > 0) {
        $out[] = ['book', "The paper has printed <a href='press.php'>" . $n((int)$r['pieces'], 'piece', 'pieces') . '</a> by players.'];
    }
    $don = hall_state()[(int)$ir['location']] ?? null;
    if ($don !== null) {
        $out[] = ['hall', ($don['don'] > 0 ? "<a href='viewuser.php?u={$don['don']}'>" . e($don['don_name']) . '</a> runs ' : ($don['runs'] !== '' ? e($don['runs']) . ' runs ' : 'Nobody runs ')) . e($don['name']) . ($don['runs'] !== '' ? '' : ' at the moment') . '.'];
    }
    $next = year_ahead(1)[0] ?? null;
    if ($next !== null) {
        $out[] = ['star', "<a href='year.php'>{$next['name']}</a> " . ($next['on'] ? 'is on now.' : 'starts on ' . date('j F', $next['from']) . '.')];
    }
    return $out;
}

/** The record of the last time this player came back after a long time, with how many things are in their bag, or null. */
function kin_away(int $userid): ?array
{
    global $db;
    return $db->row('SELECT `left_at`, `back_at`, `closed`, (SELECT COALESCE(SUM(`inv_qty`), 0) FROM `inventory` WHERE `inv_userid` = `userid`) AS `bag` FROM `v4_away` WHERE `userid` = ?', [$userid]);
}

/**
 * One card for the home page, or '': welcome back, or what the year has on. A newcomer's way to company is a card of its own, faces_home() (FirstFaces.php). One query, and none of it shows again once put away.
 */
function kin_home(array $ir): string
{
    global $db;
    $id = (int)$ir['userid'];
    $open = array_keys(year_open()) ?: ['-'];
    $r = $db->row('SELECT (SELECT GROUP_CONCAT(`prompt`) FROM `v4_prompts` WHERE `userid` = ?) AS `put`, `a`.`left_at`, `a`.`back_at`, `a`.`closed`,
                          (SELECT MAX(`year`) FROM `v4_keepsakes` WHERE `userid` = ? AND `kind` = \'anniversary\') AS `watch`,
                          (SELECT GROUP_CONCAT(CONCAT_WS(\':\', `event`, `a`, `b`, `taken`, `acts`, `acted`)) FROM `v4_year` WHERE `userid` = ? AND `event` IN (' . implode(',', array_fill(0, count($open), '?')) . ')) AS `year`
                   FROM (SELECT 1) AS `one` LEFT JOIN `v4_away` AS `a` ON `a`.`userid` = ?', [$id, $id, $id, ...$open, $id]);
    $put = explode(',', (string)$r['put']);
    if ($r['back_at'] !== null && (int)$r['closed'] === 0 && (int)$r['back_at'] > time() - MCC_KIN_BACK_SHOWN && !in_array('away-off', $put, true)) {
        return "<section class='kin-card'>" . ui_icon('home', 30) . '<div><h4>Good to see you</h4><p>You were away ' . kin_span((int)$r['back_at'] - (int)$r['left_at'])
            . ". What needs you, what it cost you and what is still yours are all on one page.</p><p class='kin-do'><a class='btn ghost' href='back.php'>How you stand</a>" . '</p></div>' . prompt_close('back', 'Close') . '</section>';
    }
    if (in_array('year-off', $put, true)) {
        return '';
    }
    $rows = [];
    foreach (array_filter(explode(',', (string)$r['year'])) as $line) {
        [$event, $a, $b, $taken, $acts, $acted] = explode(':', $line);
        $rows[$event] = ['a' => $a, 'b' => $b, 'taken' => $taken, 'acts' => $acts, 'acted' => $acted];
    }
    return year_home($ir, $rows, (int)$r['watch']);
}

progress_listen('kin_progress');
progress_listen('mentor_progress');
$GLOBALS['mcc_scene_notes'] ??= [];
array_unshift($GLOBALS['mcc_scene_notes'], 'kin_visit');
