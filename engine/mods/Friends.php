<?php
declare(strict_types=1);

/**
 * LMCodes: friends. One asks, the other says yes or no, and then each is on the other's list. Free for everybody; members get a
 * longer list, a line on the back of each picture and coloured mounts, and nothing that helps them play.
 *
 * What nobody is told: that they were refused, that they are on a black list, or that somebody has taken them off. An ask that got a
 * no looks to whoever sent it exactly like one nobody has answered: it waits MCC_FRIEND_ASK_DAYS and goes. A friendship ends on both
 * sides at once, without a word.
 *
 * `friendslist` is each player's own list, as in v2, and other parts read it (who may come up to somebody's rooms, who may have a part
 * in a long con). A row in v4_friends says that both agreed. An entry without one is from before anybody was asked: it stays, it means
 * what it always meant, and the page says no more about it than that.
 *
 * Every change locks both players first, the smaller number before the larger, so two people who ask each other at the same moment
 * are friends once.
 */
const MCC_FRIENDS_MOST = 40;               // friends on one list; members have MCC_LIST_MAX
const MCC_FRIEND_ASKS_DAY = 10;            // asks one player may send in a day
const MCC_FRIEND_ASK_DAYS = 14;            // how long an ask waits
const MCC_FRIEND_NO_DAYS = 90;             // after a no, asks from the same person are not passed on for this long
const MCC_FRIEND_CALL = 3600;              // seconds between two calls to the same friend
const MCC_FRIENDS_BAR = 24;                // of the friends who are about, how many the page has at the bar; the rest are in the album
const MCC_FRIEND_TINTS = ['Cream', 'Rose', 'Sage', 'Sky', 'Lilac', 'Amber'];

/** How many friends this player's list takes. $u: a row of users with donatordays. */
function friend_room(array $u): int
{
    return (int)$u['donatordays'] > 0 ? MCC_LIST_MAX : MCC_FRIENDS_MOST;
}

/** Lock two players, always in the same order: [userid => row]. Call it inside a transaction, before any other read. */
function friend_lock(int $one, int $other): array
{
    global $db;
    return array_column($db->all('SELECT `userid`, `username`, `user_level`, `donatordays` FROM `users` WHERE `userid` IN (?, ?) ORDER BY `userid` FOR UPDATE', [$one, $other]), null, 'userid');
}

/** Whether both have said yes. */
function friends_agreed(int $one, int $other): bool
{
    global $db;
    return $db->value('SELECT 1 FROM `v4_friends` WHERE `a` = ? AND `b` = ?', [min($one, $other), max($one, $other)]) !== null;
}

/** Whether there is no room on this player's list for $who. Somebody who is on it already takes no more, and an old entry for an account that is gone takes none. */
function friend_full(array $u, int $who): bool
{
    global $db;
    $r = $db->row('SELECT COUNT(*) AS `n`, COALESCE(SUM(`fl_ADDED` = ?), 0) AS `has` FROM `friendslist` INNER JOIN `users` ON `userid` = `fl_ADDED` WHERE `fl_ADDER` = ?', [$who, $u['userid']]);
    return (int)$r['has'] === 0 && (int)$r['n'] >= friend_room($u);
}

/** Both have said yes. Both rows are locked. A list that had the other on it already keeps that entry, and what is written on it. */
function friend_make(int $one, int $other): void
{
    global $db;
    $db->exec('INSERT IGNORE INTO `v4_friends` (`a`, `b`, `at`) VALUES (?, ?, ?)', [min($one, $other), max($one, $other), time()]);
    foreach ([[$one, $other], [$other, $one]] as [$whose, $who]) {
        if ($db->value('SELECT 1 FROM `friendslist` WHERE `fl_ADDER` = ? AND `fl_ADDED` = ? LIMIT 1', [$whose, $who]) === null) {
            $db->insert('friendslist', ['fl_ADDER' => $whose, 'fl_ADDED' => $who, 'fl_COMMENT' => '']);
            $db->exec('UPDATE `users` SET `friend_count` = `friend_count` + 1 WHERE `userid` = ?', [$who]);
        }
    }
    $db->run('DELETE FROM `v4_friend_asks` WHERE (`asker` = ? AND `target` = ?) OR (`asker` = ? AND `target` = ?)', [$one, $other, $other, $one]);
}

/** End a friendship both agreed to, on both sides. Both rows are locked. False if there was none. */
function friend_part(int $one, int $other): bool
{
    global $db;
    if ($db->exec('DELETE FROM `v4_friends` WHERE `a` = ? AND `b` = ?', [min($one, $other), max($one, $other)]) !== 1) {
        return false;
    }
    foreach ([[$one, $other], [$other, $one]] as [$whose, $who]) {
        $n = $db->exec('DELETE FROM `friendslist` WHERE `fl_ADDER` = ? AND `fl_ADDED` = ?', [$whose, $who]);          // an old list can have somebody on it twice
        if ($n > 0) {
            $db->exec('UPDATE `users` SET `friend_count` = GREATEST(`friend_count` - ?, 0) WHERE `userid` = ?', [$n, $who]);
        }
    }
    return true;
}

/** Ask somebody. 'asked', 'friends' when they had asked first, or ['why' => words]. */
function friend_ask(int $me, int $who): string|array
{
    global $db;
    return $db->transaction(function () use ($db, $me, $who): string|array {
        $now = time();
        $two = friend_lock($me, $who);
        if ($who === $me || !isset($two[$who], $two[$me])) {
            return ['why' => $who === $me ? 'You will have to be your own friend without the paperwork.' : 'There is nobody by that name or number.'];
        }
        if ((int)$two[$who]['user_level'] === 0) {
            return ['why' => 'They are computer-run, and keep no album. They would only say yes.'];
        }
        if (cast_is($who)) {
            return ['why' => 'They are played by an AI, and keep no album. You can write to them.'];
        }
        if (friends_agreed($me, $who)) {
            return ['why' => 'You are friends already.'];
        }
        if (talk_ignores($me, $who)) {
            return ['why' => 'You have them on your black list. Take them off that first.'];
        }
        if (friend_full($two[$me], $who)) {
            return ['why' => 'Your album is full, at ' . friend_room($two[$me]) . '. Take somebody out first.'];
        }
        if ($db->value("SELECT 1 FROM `v4_friend_asks` WHERE `asker` = ? AND `target` = ? AND `state` = 'open' AND `at` > ?", [$who, $me, $now - MCC_FRIEND_ASK_DAYS * 86400]) !== null) {
            if (friend_full($two[$who], $me)) {
                return ['why' => 'They had asked you, but their album is full now.'];
            }
            friend_make($me, $who);                    // both have asked: that is a yes from each
            friend_said_yes($two[$me], $who);
            return 'friends';
        }
        $old = $db->row('SELECT * FROM `v4_friend_asks` WHERE `asker` = ? AND `target` = ?', [$me, $who]);
        if ($old !== null && (int)$old['shown'] === 1 && (int)$old['at'] > $now - MCC_FRIEND_ASK_DAYS * 86400) {
            return ['why' => 'You have asked them already. It is up to them now.'];
        }
        if ((int)$db->value('SELECT `asks` FROM `v4_friend_prefs` WHERE `userid` = ?', [$who], 1) === 0) {
            return ['why' => 'They are not taking asks from anybody at the moment.'];
        }
        $today = date('Y-m-d', $now);
        $db->run('INSERT IGNORE INTO `v4_friend_prefs` (`userid`) VALUES (?)', [$me]);
        $day = $db->row('SELECT `day`, `sent` FROM `v4_friend_prefs` WHERE `userid` = ?', [$me]);
        $sent = $day['day'] === $today ? (int)$day['sent'] : 0;
        if ($sent >= MCC_FRIEND_ASKS_DAY) {
            return ['why' => 'You have asked ' . MCC_FRIEND_ASKS_DAY . ' people today. The rest can wait until tomorrow.'];
        }
        $db->exec('UPDATE `v4_friend_prefs` SET `day` = ?, `sent` = ? WHERE `userid` = ?', [$today, $sent + 1, $me]);
        // somebody who has said no, or will not hear from this player, is not asked. What comes back is the same either way
        $quiet = (int)($old['refused'] ?? 0) > $now - MCC_FRIEND_NO_DAYS * 86400 || talk_ignores($who, $me);
        $tell = !$quiet && (int)($old['told'] ?? 0) <= $now - MCC_FRIEND_ASK_DAYS * 86400;      // one message, however often it is asked and taken back
        $db->run('REPLACE INTO `v4_friend_asks` (`asker`, `target`, `state`, `at`, `shown`, `told`, `refused`) VALUES (?, ?, ?, ?, 1, ?, ?)',
            [$me, $who, $quiet ? 'no' : 'open', $now, $tell ? $now : (int)($old['told'] ?? 0), (int)($old['refused'] ?? 0)]);
        if ($tell) {
            event_add($who, "<a href='viewuser.php?u={$me}'>" . e((string)$two[$me]['username']) . "</a> would like to be friends. <a href='friendslist.php'>Yes or no</a>. They are not told if it is no.");
        }
        return 'asked';
    });
}

/** Whoever asked first hears that the answer is yes. $me: the row of the one who said it. */
function friend_said_yes(array $me, int $asker): void
{
    event_add($asker, "<a href='viewuser.php?u={$me['userid']}'>" . e((string)$me['username']) . "</a> said yes. You are friends now. <a href='friendslist.php'>Your album</a>");
}

/** Answer somebody who asked. Null when done, or why not. */
function friend_answer(int $me, int $asker, bool $yes): ?string
{
    global $db;
    return $db->transaction(function () use ($db, $me, $asker, $yes): ?string {
        $now = time();
        $two = friend_lock($me, $asker);
        if (!isset($two[$asker], $two[$me]) || $db->value("SELECT 1 FROM `v4_friend_asks` WHERE `asker` = ? AND `target` = ? AND `state` = 'open' AND `at` > ?", [$asker, $me, $now - MCC_FRIEND_ASK_DAYS * 86400]) === null) {
            return friends_agreed($me, $asker) ? 'You are friends already.' : 'That ask is not there any more.';
        }
        if (!$yes) {
            $db->exec("UPDATE `v4_friend_asks` SET `state` = 'no', `refused` = ? WHERE `asker` = ? AND `target` = ?", [$now, $asker, $me]);
            return null;
        }
        if (friend_full($two[$me], $asker) || friend_full($two[$asker], $me)) {
            return friend_full($two[$me], $asker) ? 'Your album is full, at ' . friend_room($two[$me]) . '. Take somebody out, and say yes then.' : 'Their album is full. The ask will wait.';
        }
        friend_make($me, $asker);
        friend_said_yes($two[$me], $asker);
        return null;
    });
}

/** Take back an ask. Where the answer was no already, it only stops being shown: asking again does not go round a no. */
function friend_take_back(int $me, int $who): bool
{
    global $db;
    return $db->exec("UPDATE `v4_friend_asks` SET `shown` = 0, `state` = IF(`state` = 'open', 'back', `state`) WHERE `asker` = ? AND `target` = ? AND `shown` = 1", [$me, $who]) === 1;
}

/** Take somebody out of the album. A friendship both agreed to goes from both; an entry from before goes from this one only. */
function friend_remove(int $me, int $entry): bool
{
    global $db;
    $find = fn (): int => (int)$db->value('SELECT `fl_ADDED` FROM `friendslist` WHERE `fl_ID` = ? AND `fl_ADDER` = ?', [$entry, $me], 0);
    $who = $find();
    return $who > 0 && $db->transaction(function () use ($find, $me, $entry, $who): bool {
        friend_lock($me, $who);
        return $find() === $who && (friend_part($me, $who) || contact_remove('friends', $me, $entry));
    });
}

/** Somebody has gone on this player's black list, and both are locked: they are not friends any more, and neither is waiting to hear. */
function friend_fell_out(int $me, int $who): void
{
    global $db;
    friend_part($me, $who);
    $db->run("UPDATE `v4_friend_asks` SET `state` = 'no', `refused` = ? WHERE `asker` = ? AND `target` = ? AND `state` = 'open'", [time(), $who, $me]);
    friend_take_back($me, $who);
}

/** A member writes on the back of a picture and chooses its mount. */
function friend_dress(array $ir, int $entry, string $note, int $tint): bool
{
    global $db;
    return (int)$ir['donatordays'] > 0 && $db->value('SELECT 1 FROM `friendslist` WHERE `fl_ID` = ? AND `fl_ADDER` = ?', [$entry, $ir['userid']]) !== null
        && $db->exec('UPDATE `friendslist` SET `fl_COMMENT` = ?, `fl_TINT` = ? WHERE `fl_ID` = ? AND `fl_ADDER` = ?', [contact_comment_clean($note), isset(MCC_FRIEND_TINTS[$tint]) ? $tint : 0, $entry, $ir['userid']]) >= 0;
}

/** What a player has chosen: ['asks' => bool, 'about' => bool, 'left' => asks they may still send today]. */
function friend_prefs(int $userid): array
{
    global $db;
    $r = $db->row('SELECT * FROM `v4_friend_prefs` WHERE `userid` = ?', [$userid]);
    return ['asks' => (int)($r['asks'] ?? 1) === 1, 'about' => (int)($r['about'] ?? 1) === 1, 'left' => MCC_FRIEND_ASKS_DAY - ($r !== null && $r['day'] === date('Y-m-d') ? min(MCC_FRIEND_ASKS_DAY, (int)$r['sent']) : 0)];
}

function friend_prefs_save(int $userid, bool $asks, bool $about): void
{
    global $db;
    $db->run('INSERT INTO `v4_friend_prefs` (`userid`, `asks`, `about`) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `asks` = VALUES(`asks`), `about` = VALUES(`about`)', [$userid, (int)$asks, (int)$about]);
}

/**
 * Everybody on this player's list, as the page may show them: `agreed`, `on` (about now, for somebody who lets it be said), `quiet` (who
 * does not), and `place`, which is '' where nobody will say. One query.
 */
function friend_rows(int $me): array
{
    global $db;
    $now = time();
    $rows = $db->all('SELECT `l`.`fl_ID` AS `entry`, `l`.`fl_COMMENT` AS `comment`, `l`.`fl_TINT` AS `tint`, `u`.`userid`, `u`.`username`, `u`.`level`, `u`.`user_level`, `u`.`laston`, `u`.`hospital`, `u`.`jail`, `u`.`fedjail`, `u`.`location`, `u`.`gang`,
            `c`.`cityname`, `f`.`at` AS `since`, COALESCE(`p`.`about`, 1) AS `about`, ' . seek_unseen_sql('u', $now) . ' AS `unseen`, ' . seek_away_sql('u', $now) . ' AS `away`
        FROM `friendslist` AS `l` INNER JOIN `users` AS `u` ON `u`.`userid` = `l`.`fl_ADDED` LEFT JOIN `cities` AS `c` ON `c`.`cityid` = `u`.`location` LEFT JOIN `v4_friend_prefs` AS `p` ON `p`.`userid` = `u`.`userid`
        LEFT JOIN `v4_friends` AS `f` ON `f`.`a` = LEAST(`l`.`fl_ADDER`, `l`.`fl_ADDED`) AND `f`.`b` = GREATEST(`l`.`fl_ADDER`, `l`.`fl_ADDED`)
        WHERE `l`.`fl_ADDER` = ? ORDER BY ' . real_first_sql('u') . ', `u`.`username`', [$me]);
    foreach ($rows as &$r) {
        foreach (['entry', 'tint', 'userid', 'level', 'user_level', 'laston', 'hospital', 'jail', 'fedjail', 'location', 'gang', 'since'] as $k) {
            $r[$k] = (int)$r[$k];
        }
        $r['agreed'] = $r['since'] > 0;
        $r['quiet'] = (int)$r['about'] === 0;
        $r['on'] = !$r['quiet'] && $r['laston'] > $now - MCC_ONLINE_SECONDS;
        $r['known'] = (int)$r['unseen'] === 0 && (int)$r['away'] === 0;
        $r['place'] = match (true) { $r['known'] => (string)($r['cityname'] ?? ''), (int)$r['unseen'] === 1 => '', default => 'Out of town' };
        $r['location'] = $r['known'] ? $r['location'] : 0;
        unset($r['cityname'], $r['unseen'], $r['away']);
    }
    return $rows;
}

/** Who is waiting for this player to answer, the first to ask first. */
function friend_waiting(int $me): array
{
    global $db;
    return $db->all("SELECT `u`.`userid`, `u`.`username`, `u`.`level`, `a`.`at`, `g`.`gangNAME` FROM `v4_friend_asks` AS `a` INNER JOIN `users` AS `u` ON `u`.`userid` = `a`.`asker` LEFT JOIN `gangs` AS `g` ON `g`.`gangID` = `u`.`gang` AND `u`.`gang` > 0
        WHERE `a`.`target` = ? AND `a`.`state` = 'open' AND `a`.`at` > ? ORDER BY `a`.`at` LIMIT 30", [$me, time() - MCC_FRIEND_ASK_DAYS * 86400]);
}

/** Who this player is waiting for. A no is among them, and nothing here says which. */
function friend_asked(int $me): array
{
    global $db;
    return $db->all('SELECT `u`.`userid`, `u`.`username`, `a`.`at` FROM `v4_friend_asks` AS `a` INNER JOIN `users` AS `u` ON `u`.`userid` = `a`.`target` WHERE `a`.`asker` = ? AND `a`.`shown` = 1 AND `a`.`at` > ? ORDER BY `a`.`at` DESC LIMIT 50',
        [$me, time() - MCC_FRIEND_ASK_DAYS * 86400]);
}

/** A few people this player has to do with already, for an album with room in it: from their gang, or from a crew. */
function friend_maybe(array $ir): array
{
    global $db;
    $me = (int)$ir['userid'];
    return $db->all('SELECT `u`.`userid`, `u`.`username`, `u`.`level`, `u`.`gang` FROM `users` AS `u` INNER JOIN (
            SELECT `userid` AS `id` FROM `users` WHERE `gang` = ? AND `gang` > 0
            UNION SELECT `y`.`userid` FROM `v4_heist_crew` AS `x` INNER JOIN `v4_heist_crew` AS `y` ON `y`.`heist` = `x`.`heist` WHERE `x`.`userid` = ? AND `y`.`userid` > 0
        ) AS `k` ON `k`.`id` = `u`.`userid` WHERE `u`.`userid` <> ? AND `u`.`user_level` > 0' . cast_not_sql() . ' AND `u`.`laston` > ?
            AND NOT EXISTS (SELECT 1 FROM `friendslist` WHERE `fl_ADDER` = ? AND `fl_ADDED` = `u`.`userid`) AND NOT EXISTS (SELECT 1 FROM `blacklist` WHERE `bl_ADDER` = ? AND `bl_ADDED` = `u`.`userid`)
            AND NOT EXISTS (SELECT 1 FROM `v4_friend_asks` WHERE `asker` = ? AND `target` = `u`.`userid`) AND NOT EXISTS (SELECT 1 FROM `v4_friend_asks` WHERE `asker` = `u`.`userid` AND `target` = ?)
        ORDER BY `u`.`laston` DESC LIMIT 4', [(int)$ir['gang'], $me, $me, time() - 7 * 86400, $me, $me, $me, $me]);
}

/**
 * What there is to do with these friends today: ['rooms' => [userid => 'now' when they have people round, or 'up'], 'crew' => [userid => job],
 * 'mine' => the player's own crew or null, 'part' => [userid => con], 'con' => whether the player's own con has a part going].
 * Only what the player could find out by going there. Five queries at most.
 */
function friend_doings(array $ir, array $rows): array
{
    global $db;
    $me = (int)$ir['userid'];
    $out = ['rooms' => [], 'crew' => [], 'mine' => null, 'part' => [], 'con' => false];
    $ids = array_column(array_filter($rows, fn (array $r): bool => $r['agreed'] && $r['user_level'] > 0), 'userid');
    if (!$ids) {
        return $out;
    }
    $now = time();
    $in = implode(',', $ids);                          // whole numbers, from friend_rows()
    foreach ($db->all("SELECT `l`.`userid`, `l`.`door`, (SELECT COUNT(*) FROM `v4_loft_parties` AS `p` WHERE `p`.`host` = `l`.`userid` AND `p`.`starts` <= {$now} AND `p`.`ends` > {$now} AND `p`.`told` = 0 AND `p`.`list` <> 'shut') AS `party`
        FROM `v4_lofts` AS `l` WHERE `l`.`userid` IN ({$in})") as $r) {
        if ((int)$r['party'] > 0 || in_array($r['door'], ['friends', 'latch'], true)) {
            $out['rooms'][(int)$r['userid']] = (int)$r['party'] > 0 ? 'now' : 'up';
        }
    }
    foreach ($db->all("SELECT `c`.`userid`, `h`.`id`, `h`.`job`, `h`.`leader`, `h`.`share`, `h`.`city`, `h`.`gang`, (SELECT COUNT(*) FROM `v4_heist_crew` WHERE `heist` = `h`.`id`) AS `n` FROM `v4_heist_crew` AS `c` INNER JOIN `v4_heists` AS `h` ON `h`.`id` = `c`.`heist`
        WHERE `h`.`state` = 'lobby' AND `h`.`touched` > ? AND `c`.`userid` IN ({$in}, {$me})", [$now - MCC_HEIST_LOBBY_LIFE]) as $r) {
        $job = MCC_HEIST_JOBS[$r['job']] ?? null;
        if ($job === null || (int)$r['n'] >= count($job['phases'])) {
            continue;
        }
        if ((int)$r['userid'] === $me) {
            $out['mine'] = $r;
        } elseif ((int)$ir['level'] >= $job['level'] && ($r['share'] === 'city' && (int)$r['city'] === (int)$ir['location'] || $r['share'] === 'gang' && (int)$r['gang'] > 0 && (int)$r['gang'] === (int)$ir['gang'])) {
            $out['crew'][(int)$r['userid']] = $job['name'];
        }
    }
    if ((int)$ir['level'] >= MCC_CON_LEVEL) {
        foreach (con_asked($me) as $p) {
            if ($p['state'] === 'asked') {
                $out['part'][(int)$p['boss']] = (int)$p['con'];
            }
        }
        foreach (con_open_ones($me) as $c) {
            if ($c['state'] === 'on' && ($c['play'] ?? '') !== '' && isset(con_plays()[$c['play']])) {
                $parts = con_parts((int)$c['id']);
                $out['con'] = array_filter(con_plays()[$c['play']]['parts'], fn (string $role): bool => !con_filled($parts[$role] ?? null)) !== [];
                break;
            }
        }
    }
    return $out;
}

/** Call a friend to the crew this player is in. Null when they have been told, or why not. */
function friend_call(int $me, int $who): ?string
{
    global $db;
    return $db->transaction(function () use ($db, $me, $who): ?string {
        $now = time();
        $two = friend_lock($me, $who);
        $side = $me < $who ? 'a_called' : 'b_called';
        $f = $db->row('SELECT * FROM `v4_friends` WHERE `a` = ? AND `b` = ?', [min($me, $who), max($me, $who)]);
        if ($f === null || !isset($two[$who])) {
            return 'Only a friend would come.';
        }
        if ((int)$f[$side] > $now - MCC_FRIEND_CALL) {
            return 'You have called them this hour. Give them a chance to put their shoes on.';
        }
        $h = $db->row("SELECT `h`.*, `t`.`cityname`, (SELECT COUNT(*) FROM `v4_heist_crew` WHERE `heist` = `h`.`id`) AS `n`, (SELECT `gang` FROM `users` WHERE `userid` = ?) AS `theirs`
            FROM `v4_heist_crew` AS `c` INNER JOIN `v4_heists` AS `h` ON `h`.`id` = `c`.`heist` LEFT JOIN `cities` AS `t` ON `t`.`cityid` = `h`.`city` WHERE `c`.`userid` = ? AND `h`.`state` = 'lobby' AND `h`.`touched` > ? ORDER BY `h`.`id` DESC LIMIT 1", [$who, $me, $now - MCC_HEIST_LOBBY_LIFE]);
        $job = MCC_HEIST_JOBS[$h['job'] ?? ''] ?? null;
        if ($h === null || $job === null) {
            return 'You have no crew to call them to.';
        }
        if ((int)$h['n'] >= count($job['phases'])) {
            return 'Every place in the crew is taken.';
        }
        if ($h['share'] === 'none' || $h['share'] === 'gang' && (int)$h['gang'] !== (int)$h['theirs']) {
            return 'Your crew is not open to them. Its leader can change who may join.';
        }
        $db->exec("UPDATE `v4_friends` SET `{$side}` = ? WHERE `a` = ? AND `b` = ?", [$now, $f['a'], $f['b']]);
        event_add($who, "<a href='viewuser.php?u={$me}'>" . e((string)$two[$me]['username']) . '</a> is getting a crew together for ' . e($job['name']) . ' in ' . text_show((string)$h['cityname']) . ", and there is a place in it for you. <a href='heist.php'>The crew</a>");
        return null;
    });
}

/** An account is being deleted: it comes out of every album, with whatever it had asked and offered. */
function friends_forget(int $userid): void
{
    global $db;
    $db->run('UPDATE `users` SET `friend_count` = GREATEST(`friend_count` - 1, 0) WHERE `userid` IN (SELECT `fl_ADDED` FROM `friendslist` WHERE `fl_ADDER` = ?)', [$userid]);
    $db->run('DELETE FROM `friendslist` WHERE `fl_ADDER` = ? OR `fl_ADDED` = ?', [$userid, $userid]);
    $db->run('DELETE FROM `v4_friends` WHERE `a` = ? OR `b` = ?', [$userid, $userid]);
    $db->run('DELETE FROM `v4_friend_asks` WHERE `asker` = ? OR `target` = ?', [$userid, $userid]);
    $db->run('DELETE FROM `v4_friend_prefs` WHERE `userid` = ?', [$userid]);
    $db->run('DELETE FROM `v4_peace` WHERE `a` = ? OR `b` = ?', [$userid, $userid]);
}
