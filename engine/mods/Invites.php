<?php
declare(strict_types=1);

/**
 * LMCodes: bringing a friend (invite.php). A link and a code of your own, and something for both of you when the friend has really played.
 *
 * NOTHING IS PAID FOR SIGNING UP. A step is reached with a level AND a number of days of real play since they came, and no two steps
 * on one day: MCC_INVITE_STEPS. A day counts when they have done MCC_INVITE_DEEDS things in it that the game counts (engine/Progress.php).
 * Whoever invited is paid for MCC_INVITE_WEEK steps a week at most; the others wait for the next Monday, and none is lost.
 *
 * FALSE ACCOUNTS. invite_clean() is asked each time something would be paid. While it says no, nothing is paid to either side and
 * the step is not used up, so staff who write a household down (staff_accounts.php) put it right without having to pay anybody by
 * hand. No page says that a friend is held back, or why: the page states the rule, to everybody, always.
 * tools/dev/founders_sim.php works out what ten false accounts would bring in.
 *
 * A friend sees who brought them, and can end it. Whoever invited sees of a friend what any player can see: name, level, and
 * whether they have been about. No page here sends anything to anybody outside the game: sharing is the player's own doing.
 */
// step => [days of play it takes, [money, refills] for the friend, [money, gold] for whoever invited]
const MCC_INVITE_STEPS = [
    5 => [2, [1000, 1], [1000, 0]],
    10 => [5, [5000, 2], [4000, 1]],
    25 => [15, [30000, 3], [20000, 5]],
];
const MCC_INVITE_DEEDS = 10;               // in a day, for it to be a day of play
const MCC_INVITE_WEEK = 3;
const MCC_INVITE_CHARS = 'BCDFGHJKMNPQRSTVWXZ23456789';           // no vowels, so no words; nothing that looks like something else
const MCC_INVITE_WORDS = [                 // what the card says; the player picks one
    'There is a train at six. Bring one bag.',
    'I know a city. You will not like it at first.',
    'Come and work for yourself. The hours are terrible.',
    'I need somebody at the door I can trust.',
    'You always said you would make a good crook.',
];
const MCC_INVITE_NOT_DEEDS = ['level', 'streak', 'daily', 'crime_money', 'heist_money', 'run_profit', 'trade_profit', 'chat', 'boss_damage'];

/** Your code, made the first time it is asked for: ['code', 'words' which line, 'quiet' the card has no name on it]. */
function invite_code(int $userid): array
{
    global $db;
    for ($try = 0; $try < 12; $try++) {
        $r = $db->row('SELECT `code`, `words` FROM `v4_invite_codes` WHERE `userid` = ?', [$userid]);
        if ($r !== null) {
            return ['code' => $r['code'], 'words' => min(count(MCC_INVITE_WORDS) - 1, (int)$r['words'] % 100), 'quiet' => (int)$r['words'] >= 100];
        }
        $code = '';
        for ($i = 0; $i < 6; $i++) {
            $code .= MCC_INVITE_CHARS[random_int(0, strlen(MCC_INVITE_CHARS) - 1)];
        }
        $db->exec('INSERT IGNORE INTO `v4_invite_codes` (`userid`, `code`, `made`) VALUES (?, ?, ?)', [$userid, $code, time()]);
    }
    throw new RuntimeException('No code could be made.');
}

/** Whose code this is, however it was typed: their row, or null. */
function invite_by_code(string $typed): ?array
{
    global $db;
    $code = strtoupper((string)preg_replace('/[^a-z0-9]/i', '', $typed));
    return strlen($code) !== 6 ? null : $db->row('SELECT `u`.`userid`, `u`.`username`, `c`.`words` FROM `v4_invite_codes` AS `c` INNER JOIN `users` AS `u` ON `u`.`userid` = `c`.`userid` WHERE `c`.`code` = ? AND `u`.`user_level` > 0 AND `u`.`fedjail` = 0', [$code]);
}

/** Where the link leads. */
function invite_link(string $code): string
{
    return ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https' ? 'https' : 'http') . '://' . determine_game_urlbase() . "/register.php?i={$code}";
}

/** The card itself: a railway ticket. $r is a row of invite_by_code(); with no name on it when they would rather not. */
function invite_card(int $userid, string $username, string $code, int $words, bool $quiet): string
{
    global $set;
    $holes = '';
    for ($y = 9; $y < 200; $y += 14) {
        $holes .= "<circle cx='14' cy='{$y}' r='3.200'/>";
    }
    return "<figure class='tk'><svg class='tk-edge' viewBox='0 0 28 200' preserveAspectRatio='none' aria-hidden='true'><g fill='#0B0B0D'>{$holes}</g></svg>"
        . ($quiet ? '' : "<div class='tk-face'>" . art_face_img($userid, 92) . '</div>')
        . "<figcaption><span>One way, to</span><strong>" . e((string)$set['game_name']) . "</strong><q>" . e(MCC_INVITE_WORDS[min(count(MCC_INVITE_WORDS) - 1, $words)]) . '</q><span>' . ($quiet ? 'From somebody you know' : 'From <b>' . e($username) . '</b>') . "</span></figcaption><b class='tk-code'><small>Code</small>{$code}</b></figure>";
}

/** Somebody has just signed up through somebody else. Inside the work that opens the account. */
function invite_begin(int $friend, int $by, int $now): void
{
    global $db;
    $db->exec('INSERT IGNORE INTO `v4_invites` (`friend`, `by`, `at`) VALUES (?, ?, ?)', [$friend, $by, $now]);
}

/**
 * Whether these two are two people, as far as anybody can tell: no device in common between the friend and any other account, no
 * address in common between the friend and whoever invited them or the others they invited, now or when they signed up. People staff have
 * written down as one household pass, and an address used by a crowd (a school, a telephone company) says nothing. Whoever invited and
 * the ones they brought are not a crowd, however many they are: it has to be one without them.
 */
function invite_clean(int $friend, int $by): bool
{
    global $db;
    $u = array_column($db->all('SELECT `userid`, `user_level`, `fedjail`, `lastip`, `lastip_login`, `lastip_signup` FROM `users` WHERE `userid` IN (?, ?)', [$friend, $by]), null, 'userid');
    if (count($u) !== 2 || (int)$u[$friend]['user_level'] < 1 || (int)$u[$by]['user_level'] < 1 || (int)$u[$friend]['fedjail'] > 0 || (int)$u[$by]['fedjail'] > 0) {
        return false;
    }
    foreach ($db->all('SELECT DISTINCT `b`.`userid` FROM `v4_marks` AS `a` INNER JOIN `v4_marks` AS `b` ON `b`.`mark` = `a`.`mark` WHERE `a`.`userid` = ? AND `b`.`userid` <> ? LIMIT 20', [$friend, $friend]) as $r) {
        if (!household_same([$friend, (int)$r['userid']])) {
            return false;
        }
    }
    $all = ['lastip', 'lastip_login', 'lastip_signup'];
    $mine = accounts_homes($u[$friend], $all);
    if ($mine === []) {
        return true;
    }
    $crowd = [];
    foreach ($db->all('SELECT `userid`, `lastip`, `lastip_login`, `lastip_signup` FROM `users` WHERE `userid` <> ? AND (`userid` = ? OR `userid` IN (SELECT `friend` FROM `v4_invites` WHERE `by` = ?))', [$friend, $by, $by]) as $r) {
        foreach (array_intersect($mine, accounts_homes($r, $all)) as $home) {
            if (!household_same([$friend, (int)$r['userid']]) && !($crowd[$home] ??= invite_crowd($home, $u[$friend], $by))) {
                return false;
            }
        }
    }
    return true;
}

/** Whether a crowd uses a home of this friend's (accounts_crowds()), without counting whoever invited them and those they brought. $friend: a row with the three addresses. */
function invite_crowd(string $home, array $friend, int $by): bool
{
    global $db;
    $as = array_values(array_filter(array_unique([$friend['lastip'], $friend['lastip_login'], $friend['lastip_signup']]), fn (string $ip): bool => accounts_home($ip) === $home));      // where they signed up is kept only as it was written
    return (int)$db->value('SELECT COUNT(*) FROM `users` WHERE (`lasthome` = ? OR `lasthome_login` = ? OR `lastip_signup` IN (' . implode(', ', array_fill(0, count($as) ?: 1, '?')) . ')) AND `laston` > ? AND `level` >= ? AND `userid` <> ? AND `userid` NOT IN (SELECT `friend` FROM `v4_invites` WHERE `by` = ?)',
        [$home, $home, ...($as ?: [$home]), time() - MCC_ACCT_DAYS * 86400, MCC_DAILY_KNOWN, $by, $by], 0) > MCC_ACCT_CROWD;
}

/** The friend says it is nobody's business. What was still to come for either side is not paid, nor told. False if there is nothing to end. */
function invite_end(int $friend, ?int $now = null): bool
{
    global $db;
    return $db->transaction(function () use ($db, $friend, $now): bool {
        if ($db->exec('UPDATE `v4_invites` SET `closed` = ? WHERE `friend` = ? AND `closed` = 0', [$now ?? time(), $friend]) !== 1) {
            return false;
        }
        $db->exec('UPDATE `v4_invite_steps` SET `paid` = 2 WHERE `friend` = ? AND `paid` = 0', [$friend]);
        return true;
    });
}

/** Whatever this friend has reached and has not been written down: written down, and paid to them. Then the other side's turn comes. */
function invite_check(int $friend, ?int $now = null): int
{
    global $db;
    $now ??= time();
    $day = (int)date('Ymd', $now);
    $i = $db->row('SELECT `i`.*, `u`.`level`, `b`.`username` AS `by_name` FROM `v4_invites` AS `i` INNER JOIN `users` AS `u` ON `u`.`userid` = `i`.`friend` LEFT JOIN `users` AS `b` ON `b`.`userid` = `i`.`by` WHERE `i`.`friend` = ? AND `i`.`closed` = 0', [$friend]);
    if ($i === null || $i['by_name'] === null) {
        return 0;
    }
    $have = array_column($db->all('SELECT `step`, `day` FROM `v4_invite_steps` WHERE `friend` = ?', [$friend]), 'day', 'step');
    if (in_array($day, array_map('intval', $have), true)) {
        return 0;                                             // one a day
    }
    foreach (MCC_INVITE_STEPS as $step => [$days, [$money, $refills]]) {
        if (isset($have[$step])) {
            continue;
        }
        if ((int)$i['level'] < $step || (int)$i['days'] < $days || !invite_clean($friend, (int)$i['by'])) {
            return 0;
        }
        $done = $db->attempt(function () use ($db, $friend, $step, $i, $day, $now, $money, $refills): bool {
            $open = $db->value('SELECT `closed` FROM `v4_invites` WHERE `friend` = ? FOR UPDATE', [$friend]);           // two pages at once: one of them waits here
            if ($open === null || (int)$open > 0 || $db->value('SELECT 1 FROM `v4_invite_steps` WHERE `friend` = ? AND `day` = ?', [$friend, $day]) !== null
                || $db->exec('INSERT IGNORE INTO `v4_invite_steps` (`friend`, `step`, `by`, `day`, `at`) VALUES (?, ?, ?, ?, ?)', [$friend, $step, $i['by'], $day, $now]) !== 1) {
                return false;
            }
            kin_pay($friend, $money, 0, 'came with a friend');
            token_add($friend, 'refill', $refills);
            event_add($friend, "Level {$step}, and you have stayed. " . invite_sum([$money, $refills], true) . " from the city, because <a href='viewuser.php?u={$i['by']}'>" . e((string)$i['by_name']) . "</a> <a href='invite.php'>brought you</a>.");
            return true;
        });
        if ($done) {
            invite_settle((int)$i['by'], $now);
        }
        return $done ? $step : 0;
    }
    return 0;
}

/** What a side gets, in words. */
function invite_sum(array $pay, bool $friend): string
{
    return $friend ? money_formatter($pay[0]) . ' and ' . ($pay[1] === 1 ? 'a refill' : "{$pay[1]} refills") : gang_sum($pay[0], $pay[1]);
}

/** Pay somebody for the steps their friends have reached, MCC_INVITE_WEEK a week. One step at a time, each exactly once. Returns the money paid. */
function invite_settle(int $by, ?int $now = null): int
{
    global $db;
    $now ??= time();
    $week = turf_week($now);
    $sum = 0;
    $owed = $db->all('SELECT `s`.`friend`, `s`.`step`, `u`.`username` FROM `v4_invite_steps` AS `s` LEFT JOIN `users` AS `u` ON `u`.`userid` = `s`.`friend` WHERE `s`.`paid` = 0 AND `s`.`by` = ? ORDER BY `s`.`at`, `s`.`step` LIMIT 40', [$by]);
    if (!$owed) {
        return 0;
    }
    if ($db->value('SELECT 1 FROM `users` WHERE `userid` = ? AND `user_level` > 0', [$by]) === null) {
        $db->exec('UPDATE `v4_invite_steps` SET `paid` = 2 WHERE `by` = ? AND `paid` = 0', [$by]);
        return 0;
    }
    invite_code($by);                                         // the row that is locked below, for whoever invited with an old link
    foreach ($owed as $r) {
        if ($r['username'] === null) {                        // the account is gone, and nobody can say any more whose it was
            $db->exec('UPDATE `v4_invite_steps` SET `paid` = 2 WHERE `friend` = ? AND `paid` = 0', [$r['friend']]);
            continue;
        }
        if (!invite_clean((int)$r['friend'], $by)) {
            continue;
        }
        [$money, $gold] = MCC_INVITE_STEPS[(int)$r['step']][2] ?? [0, 0];
        $full = false;
        $paid = $db->attempt(function () use ($db, $by, $r, $week, $money, $gold, &$full): bool {
            $db->value('SELECT `userid` FROM `v4_invite_codes` WHERE `userid` = ? FOR UPDATE', [$by]);
            $full = (int)$db->value('SELECT COUNT(*) FROM `v4_invite_steps` WHERE `by` = ? AND `week` = ?', [$by, $week]) >= MCC_INVITE_WEEK;
            if ($full || $db->exec('UPDATE `v4_invite_steps` SET `paid` = 1, `week` = ? WHERE `friend` = ? AND `step` = ? AND `paid` = 0', [$week, $r['friend'], $r['step']]) !== 1) {
                return false;
            }
            kin_pay($by, $money, $gold, 'brought a friend');
            event_add($by, "<a href='viewuser.php?u={$r['friend']}'>" . e((string)$r['username']) . "</a>, who came because of you, is getting on: level {$r['step']}. " . gang_sum($money, $gold) . " for you. <a href='invite.php'>Your friends</a>");
            return true;
        });
        if ($paid) {
            $sum += $money;
            chronicle_add('first', $by, ['what' => 'friend']);
        }
        if ($full) {
            break;
        }
    }
    return $sum;
}

/** Something was done by the player whose page this is. The first of the day costs one query; for anybody nobody invited, that is all. */
function invite_progress(int $userid, string $stat, int $added, int $total): void
{
    global $db, $ir;
    if ((int)($ir['userid'] ?? 0) !== $userid) {
        return;
    }
    $day = (int)date('Ymd');
    $s = $_SESSION['mcc_invite'] ?? null;
    if ($s === null || $s['day'] !== $day || $s['who'] !== $userid) {
        $i = $db->row('SELECT `last_day` FROM `v4_invites` WHERE `friend` = ? AND `closed` = 0 AND NOT EXISTS (SELECT 1 FROM `v4_invite_steps` WHERE `friend` = ? AND `step` = 25)', [$userid, $userid]);
        $s = ['day' => $day, 'who' => $userid, 'n' => $i === null ? -1 : ((int)$i['last_day'] === $day ? MCC_INVITE_DEEDS : 0)];
    }
    if ($s['n'] >= 0) {
        if ($s['n'] < MCC_INVITE_DEEDS && !in_array($stat, MCC_INVITE_NOT_DEEDS, true) && ++$s['n'] === MCC_INVITE_DEEDS) {
            invite_wait($userid, $day);
        } elseif ($stat === 'level' && $s['n'] >= MCC_INVITE_DEEDS) {
            invite_wait($userid, 0);
        }
    }
    $_SESSION['mcc_invite'] = $s;
}
progress_listen('invite_progress');

/** When the page is done: the day is counted, if $day is one, and what it brought is looked at. */
function invite_wait(int $userid, int $day): void
{
    register_shutdown_function(fn () => backstage(function () use ($userid, $day): void {
        $day > 0 && invite_day($userid, $day);
        invite_check($userid);
    }));
}

/** Count a day of play, once. */
function invite_day(int $friend, int $day): bool
{
    global $db;
    return $db->exec('UPDATE `v4_invites` SET `days` = `days` + 1, `last_day` = ? WHERE `friend` = ? AND `last_day` < ? AND `closed` = 0', [$day, $friend, $day]) === 1;
}

/** The half-hourly round (ChronicleGather.php): whoever waited for a Monday, a few at a time. */
function invites_round(int $now): void
{
    global $db;
    foreach ($db->all('SELECT `by` FROM (SELECT DISTINCT `by` FROM `v4_invite_steps` WHERE `paid` = 0) AS `w` ORDER BY RAND() LIMIT 30') as $r) {
        invite_settle((int)$r['by'], $now);
    }
}

/** The friends somebody brought, newest first: name, level, when last about, and nothing that is not on their profile. */
function invite_friends(int $by, int $page, int $each): array
{
    global $db;
    return $db->all('SELECT `u`.`userid`, `u`.`username`, `u`.`level`, `u`.`laston`, `u`.`gang`, `i`.`at` FROM `v4_invites` AS `i` INNER JOIN `users` AS `u` ON `u`.`userid` = `i`.`friend` WHERE `i`.`by` = ? AND `i`.`closed` = 0 AND `u`.`fedjail` = 0 ORDER BY `i`.`at` DESC, `i`.`friend` DESC LIMIT ?, ?',
        [$by, ($page - 1) * $each, $each]);
}

/** One thing the two of you could do now, whichever fits: [icon, HTML]. */
function invite_together(array $ir, array $friend): array
{
    $gang = (int)$ir['gang'];
    $theirs = (int)$friend['gang'];
    $level = min((int)$ir['level'], (int)$friend['level']);
    $all = array_values(array_filter([
        ['vault', "<a href='heist.php'>Start a heist</a> and keep a place in the crew for them."],
        $gang > 0 && $theirs === 0 ? ['users', "They have no gang. <a href='gangs.php?action=view&amp;ID={$gang}'>Yours</a> takes applications."] : null,
        $gang === 0 && $theirs > 0 ? ['users', "They are in <a href='gangs.php?action=view&amp;ID={$theirs}'>a gang</a>, and you are not in one."] : null,
        $gang === 0 && $theirs === 0 && $level >= 5 ? ['users', "Neither of you has a gang. <a href='creategang.php'>Two is enough to start one</a>."] : null,
        ['car', "Both take <a href='taxi.php'>a shift at the wheel</a> of a cab tonight, and compare the meters."],
        ['swords', "Go after <a href='wanted.php'>the Most Wanted</a> together. Two hits count for more than one."],
    ]));
    return $all[crc32($friend['userid'] . date('z')) % count($all)];
}
