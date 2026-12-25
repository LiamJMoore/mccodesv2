<?php
declare(strict_types=1);

/**
 * LMCodes: the people on a heist (Heist.php has the job itself). Three things.
 *
 * ASKING BY NAME. Whoever leads a crew can ask friends, people of the same gang and anybody they have been on a heist with: those seen this
 * week, and nobody on either one's ignore list. Who is asked can join whatever city they are in, and before their last rest is over: the
 * crew waits, and heist_start() still holds everybody to their rest and their brave. A crew that has asked somebody keeps for a day, not
 * half an hour. MCC_ASK_DAY requests a day, MCC_ASK_ONE of them to one person, and somebody who says no is not asked by the same player for
 * MCC_ASK_QUIET days. Big scores ask in the same way (Score.php).
 *
 * THE SAME CREW AGAIN. Anybody who was on a job can call its players together for another. The row of the old heist is the lock: when two of
 * them do it at the same moment, one opens the crew and the other joins it.
 *
 * NO PROMISES. A crew can be opened without the promise of even shares. It is said before anybody joins. At the last door, before the
 * getaway is chosen, each player says in private what they will do, and hears of the others only if the getaway works:
 *   share   they do what they said.
 *   watch   they leave MCC_HEIST_WATCH percent of their own share behind, for having their eyes on the others and not on the bags. Somebody
 *           who runs is caught by one watcher MCC_HEIST_CATCH[1] times in a hundred, and loses MCC_HEIST_CAUGHT_FINE percent of their share to
 *           whoever was watching.
 *   run     if nobody stops them they have MCC_HEIST_RUN percent of the share of everybody who did not run. It is not theirs yet. It is
 *           buried for three days, and each old partner who beats the runner in a fight in that time has their own part of it back. If
 *           two get clear they trip over each other, and each loses MCC_HEIST_SCRAMBLE percent of their own share.
 * Nobody who says nothing in MCC_HEIST_QUIET seconds is taken for a thief: they share. All of it moves what the job had already paid.
 * Nothing is added, and what is left behind is gone, so a crew with no promises brings home 3 to 7 percent less between them than any other.
 *
 * THE NUMBERS. tools/dev/heist_sim.php looks for the mix of the three at which none pays better than another. With one part in three won back
 * it is about 34 share, 45 watch, 20 run with two players; 46, 41, 13 with three; 53, 37, 10 with four. All three are played whatever is won back
 * from nothing to 60 percent; tests/v4/up_heist.py fails if that stops being so.
 *
 * Newcomers cannot be in one (MCC_HEIST_OPEN_LEVEL, MCC_HEIST_OPEN_DAYS), nor can two accounts that look like one person's (nw_strangers).
 */
const MCC_ASK_DAY = 12;                    // requests one player can send in a day...
const MCC_ASK_ONE = 2;                     // ...and to one person
const MCC_ASK_QUIET = 3;                   // days somebody who said no is left alone by that player
const MCC_HEIST_KEEP = 86400;              // seconds a crew that has asked somebody waits after it was last touched
const MCC_HEIST_READY = 1800;              // in a crew that waits, seconds "I am ready" holds: nobody's brave is taken a day after they said it
const MCC_HEIST_AGAIN = 30;                // days after which a crew is only a memory

const MCC_HEIST_OPEN_LEVEL = 10;           // to be in a crew with no promises
const MCC_HEIST_OPEN_DAYS = 7;             // and days in the city
const MCC_HEIST_QUIET = 90;                // seconds at the last door to decide in
const MCC_HEIST_WATCH = 10;                // percent of their own share a watcher leaves behind
const MCC_HEIST_CATCH = [1 => 60, 2 => 70, 3 => 75];       // chance of catching somebody who runs, by how many are watching
const MCC_HEIST_CAUGHT_FINE = 60;          // percent of their own share that costs them
const MCC_HEIST_RUN = [2 => 40, 3 => 35, 4 => 30];         // percent of each other share a runner has, by players in the crew
const MCC_HEIST_SCRAMBLE = 20;             // percent of their own share when more than one gets clear
const MCC_HEIST_BURIED = 259200;           // seconds the old partners have

const MCC_HEIST_QUIETLY = ['share' => 'Share', 'watch' => 'Keep an eye on them', 'run' => 'Run with the bags'];

// ---- no promises: the sums, with no database behind them

/**
 * Who has what after the getaway. $quiet: userid => share, watch, run or ''. $each is the even share, $rolls userid => 1 to 100, one for everybody.
 * userid => ['now' => paid at once, 'did' => shared, watched, caught or ran, 'buried' => [userid it was taken from => sum]]
 */
function heist_moves(array $quiet, int $each, array $rolls): array
{
    $n = count($quiet);
    $watch = array_keys($quiet, 'watch', true);
    $run = array_keys($quiet, 'run', true);
    $stay = array_values(array_diff(array_keys($quiet), $run));
    $chance = $watch ? MCC_HEIST_CATCH[min(3, count($watch))] : 0;
    $clear = array_values(array_filter($run, fn (int $u): bool => $rolls[$u] > $chance));
    $out = [];
    foreach ($quiet as $u => $q) {
        $did = $q === 'run' ? (in_array($u, $clear, true) ? 'ran' : 'caught') : ($q === 'watch' ? 'watched' : 'shared');
        $loses = ['ran' => count($clear) > 1 ? MCC_HEIST_SCRAMBLE : 0, 'caught' => MCC_HEIST_CAUGHT_FINE, 'watched' => MCC_HEIST_WATCH, 'shared' => 0][$did];
        $out[$u] = ['now' => $each - intdiv($each * $loses, 100), 'did' => $did, 'buried' => []];
    }
    foreach (array_diff($run, $clear) as $_) {
        foreach ($watch as $w) {
            $out[$w]['now'] += intdiv(intdiv($each * MCC_HEIST_CAUGHT_FINE, 100), count($watch));
        }
    }
    foreach ($clear as $r) {
        foreach ($stay as $s) {
            $part = intdiv(intdiv($each * MCC_HEIST_RUN[$n], 100), count($clear));
            $out[$s]['now'] -= $part;
            $out[$r]['buried'][$s] = $part;
        }
    }
    return $out;
}

/** Whether anything can go missing: a crew opened with no promises, and somebody there to make none to. */
function heist_deal_on(array $h): bool
{
    return $h['deal'] === 'open' && count(heist_players($h)) > 1;
}

/** Are they at the last door, making up their minds? Seconds left for it, or 0. */
function heist_quiet_left(array $h, ?int $now = null): int
{
    if ($h['state'] !== 'running' || $h['phase'] !== count($h['crew']) - 1 || !heist_deal_on($h) || !in_array('', array_column(heist_players($h), 'quiet'), true)) {
        return 0;
    }
    return max(0, $h['touched'] + MCC_HEIST_QUIET - ($now ?? time()));
}

/** From when the crew has been waiting for the choice at the door: when the last thing happened, or when the time to think was up. */
function heist_since(array $h, ?int $now = null): int
{
    $asked = $h['state'] === 'running' && $h['phase'] === count($h['crew']) - 1 && heist_deal_on($h) && in_array('', array_column(heist_players($h), 'quiet'), true);
    return $h['touched'] + ($asked ? MCC_HEIST_QUIET : 0);
}

/** Why this player cannot be in a crew with no promises, or null. $with: the others in it. */
function heist_open_bar(int $userid, array $with = []): ?string
{
    global $db;
    $u = $db->row('SELECT `level`, `signedup` FROM `users` WHERE `userid` = ?', [$userid]);
    if ($u === null || (int)$u['level'] < MCC_HEIST_OPEN_LEVEL || (int)$u['signedup'] > time() - MCC_HEIST_OPEN_DAYS * 86400) {
        return 'A crew with no promises is for people of level ' . MCC_HEIST_OPEN_LEVEL . ' and over, with a week in the city behind them.';
    }
    foreach ($with as $id) {
        if ($id !== $userid && !nw_strangers($userid, $id)) {
            return 'You and somebody in that crew are a little too close for one with no promises. An ordinary crew is no trouble.';
        }
    }
    return null;
}

/** What each player will do when they are through the last door. Once, in private, and in time. */
function heist_quietly(int $userid, int $id, string $what): ?string
{
    return heist_locked($id, function (array $h) use ($userid, $what): ?string {
        global $db;
        $me = heist_players($h)[$userid] ?? null;
        if ($me === null || !isset(MCC_HEIST_QUIETLY[$what])) {
            return 'That is not one of the things you can do.';
        }
        if ($me['quiet'] !== '') {
            return 'You have made up your mind already.';
        }
        if (heist_quiet_left($h) === 0) {
            return 'It is too late to think about that. You said nothing, so you share.';
        }
        $db->exec('UPDATE `v4_heist_crew` SET `quiet` = ? WHERE `heist` = ? AND `userid` = ?', [$what, $h['id'], $userid]);
        $left = array_filter(heist_players($h), fn (array $m): bool => $m['userid'] !== $userid && $m['quiet'] === '');
        if ($left) {
            $db->exec('UPDATE `v4_heists` SET `rev` = `rev` + 1 WHERE `id` = ?', [$h['id']]);         // the others have as long as they had
        } else {
            heist_save($h['id']);
        }
        return null;
    });
}

/** Bury what the runners have, count who did what, and tell everybody whose it was. Inside heist_finish()'s transaction, players in order. */
function heist_settle_moves(array $h, array $moves): void
{
    global $db;
    $job = MCC_HEIST_JOBS[$h['job']]['name'];
    $players = heist_players($h);
    $until = time() + MCC_HEIST_BURIED;
    foreach ($moves as $u => $m) {
        $db->exec('UPDATE `v4_heist_crew` SET `did` = ? WHERE `heist` = ? AND `userid` = ?', [$m['did'], $h['id'], $u]);
        $run = in_array($m['did'], ['ran', 'caught'], true) ? 1 : 0;
        $db->exec('UPDATE `v4_heist_players` SET `fair` = `fair` + ?, `ran` = `ran` + ? WHERE `userid` = ?', [1 - $run, $run, $u]);
        foreach ($m['buried'] as $from => $sum) {
            if ($sum > 0) {
                $db->insert('v4_heist_buried', ['heist' => $h['id'], 'runner' => $u, 'victim' => $from, 'amount' => $sum, 'until' => $until]);
                event_add($from, "<a href='viewuser.php?u={$u}'>" . e($players[$u]['name']) . '</a> was in your crew and ran with ' . money_formatter($sum) . " of yours from the {$job} job. Beat them in a fight within three days and it is yours again.");
            }
        }
    }
    $ran = array_keys(array_filter($moves, fn (array $m): bool => $m['did'] === 'ran'));
    if (count($ran) === 1 && count($moves) > 1) {
        $n = count($moves) - 1;
        wire_post('heist', $ran[0], "ran off with the bags from the {$job} job, and left {$n} other" . ($n === 1 ? '' : 's') . ' standing at the door', $h['city']);
    }
}

/** What is buried, for one player: ['mine' => what they have hidden, 'theirs' => what others have of theirs], the soonest first. One query. */
function heist_buried(int $userid): array
{
    global $db;
    $out = ['mine' => [], 'theirs' => []];
    foreach ($db->all("SELECT `b`.*, `h`.`job`, `u`.`username` FROM `v4_heist_buried` AS `b` INNER JOIN `v4_heists` AS `h` ON `h`.`id` = `b`.`heist` LEFT JOIN `users` AS `u` ON `u`.`userid` = IF(`b`.`runner` = ?, `b`.`victim`, `b`.`runner`)
                       WHERE (`b`.`runner` = ? OR `b`.`victim` = ?) AND `b`.`state` = 'held' AND `b`.`until` > ? ORDER BY `b`.`until` LIMIT 12", [$userid, $userid, $userid, time()]) as $r) {
        $out[(int)$r['runner'] === $userid ? 'mine' : 'theirs'][] = $r;
    }
    return $out;
}

/** Take one buried part up, for the runner (the time is up) or for whose it was. Returns the sum, or 0 when somebody else has settled it. */
function heist_dig(int $heist, int $runner, int $victim, string $state): int
{
    global $db;
    $sum = 0;
    $db->attempt(function () use ($db, $heist, $runner, $victim, $state, &$sum): bool {
        $sum = 0;
        $b = $db->row("SELECT * FROM `v4_heist_buried` WHERE `heist` = ? AND `runner` = ? AND `victim` = ? AND `state` = 'held' FOR UPDATE", [$heist, $runner, $victim]);
        if ($b === null || ((int)$b['until'] <= time()) !== ($state === 'kept')) {
            return false;
        }
        $db->exec('UPDATE `v4_heist_buried` SET `state` = ? WHERE `heist` = ? AND `runner` = ? AND `victim` = ?', [$state, $heist, $runner, $victim]);
        $to = $state === 'kept' ? $runner : $victim;
        if (heist_money($to, (int)$b['amount'], $state === 'kept' ? 'what you had buried' : 'your share, won back')) {      // an account that has gone has nothing to dig with
            progress_add($to, 'heist_money', (int)$b['amount']);
        }
        $sum = (int)$b['amount'];
        return true;
    });
    return $sum;
}

/** Whatever has been in the ground for three days is the runner's, and they are told. heist_sweep() finds it. */
function heist_dig_due(int $heist, int $runner, int $victim): void
{
    $sum = heist_dig($heist, $runner, $victim, 'kept');
    if ($sum > 0) {
        event_add($runner, 'Three days, and nobody came for it. You dug up ' . money_formatter($sum) . ' from an old job with a crew.');
    }
}

// a fight was won: if the loser had buried something of the winner's, it changes hands
fight_listen(function (array $winner, array $loser, string $how, array $result): ?string {
    global $db;
    [$me, $them] = [(int)$winner['userid'], (int)$loser['userid']];
    $sum = 0;
    foreach ($db->all("SELECT `heist` FROM `v4_heist_buried` WHERE `victim` = ? AND `runner` = ? AND `state` = 'held' AND `until` > ?", [$me, $them, time()]) as $b) {
        $sum += heist_dig((int)$b['heist'], $them, $me, 'back');
    }
    if ($sum === 0) {
        return null;
    }
    event_add($them, "<a href='viewuser.php?u={$me}'>" . e((string)$winner['username']) . '</a> has had a word with you about an old job, and has their ' . money_formatter($sum) . ' back. It was their crew too.');
    return '<b>That was yours.</b> They tell you where it is buried: ' . money_formatter($sum) . ', from the job they ran out on.';
});

/** How somebody has behaved where nothing was promised, in a few words. */
function heist_record(int $fair, int $ran): string
{
    return $fair + $ran === 0 ? 'Never tried without promises' : "Without promises: shared {$fair}, ran {$ran}";
}

// ---- asking by name

/**
 * Who a player could ask: friends either way round, the same gang, and old partners, seen this week and not on either one's ignore list. The ones they have
 * worked with most come first. $kind and $crew say which job, so each row has what they answered. userid => ['name', 'level', 'laston', 'jobs', 'fair', 'ran', 'busy', 'free_at', 'state']
 */
function crewask_company(int $userid, string $kind, int $crew, int $level, int $since = 0): array
{
    global $db;
    $busy = $kind === 'heist' ? 'COALESCE(`p`.`heist`, 0)' : 'COALESCE((SELECT `score` FROM `v4_score_players` WHERE `userid` = `u`.`userid`), 0)';
    $rows = $db->all("SELECT `u`.`userid`, `u`.`username` AS `name`, `u`.`level`, `u`.`laston`, `k`.`jobs`, COALESCE(`p`.`fair`, 0) AS `fair`, COALESCE(`p`.`ran`, 0) AS `ran`, {$busy} AS `busy`, COALESCE(`p`.`free_at`, 0) AS `free_at`, COALESCE(`a`.`state`, '') AS `state`
        FROM (SELECT `id`, SUM(`n`) AS `jobs` FROM (
            SELECT `fl_ADDED` AS `id`, 0 AS `n` FROM `friendslist` WHERE `fl_ADDER` = ? UNION ALL SELECT `fl_ADDER`, 0 FROM `friendslist` WHERE `fl_ADDED` = ?
            UNION ALL SELECT `b`.`userid`, 0 FROM `users` AS `a` INNER JOIN `users` AS `b` ON `b`.`gang` = `a`.`gang` WHERE `a`.`userid` = ? AND `a`.`gang` > 0
            UNION ALL SELECT `y`.`userid`, 1 FROM `v4_heist_crew` AS `x` INNER JOIN `v4_heist_crew` AS `y` ON `y`.`heist` = `x`.`heist` INNER JOIN `v4_heists` AS `h` ON `h`.`id` = `x`.`heist` WHERE `x`.`userid` = ? AND `y`.`userid` > 0 AND `h`.`ended` > 0
        ) AS `all` GROUP BY `id`) AS `k` INNER JOIN `users` AS `u` ON `u`.`userid` = `k`.`id` LEFT JOIN `v4_heist_players` AS `p` ON `p`.`userid` = `u`.`userid`
        LEFT JOIN `v4_crew_asks` AS `a` ON `a`.`kind` = ? AND `a`.`crew` = ? AND `a`.`userid` = `u`.`userid`
        WHERE `u`.`userid` <> ? AND `u`.`user_level` > 0" . cast_not_sql() . " AND `u`.`level` >= ? AND `u`.`laston` > ? AND `u`.`fedjail` = 0 AND (? = 0 OR `u`.`signedup` <= ?)
            AND NOT EXISTS (SELECT 1 FROM `blacklist` WHERE (`bl_ADDER` = `u`.`userid` AND `bl_ADDED` = ?) OR (`bl_ADDER` = ? AND `bl_ADDED` = `u`.`userid`))
        ORDER BY `k`.`jobs` DESC, `u`.`laston` DESC, `u`.`userid` LIMIT 40", [$userid, $userid, $userid, $userid, $kind, $crew, $userid, $level, time() - 7 * 86400, $since, $since, $userid, $userid]);
    $out = [];
    foreach ($rows as $r) {
        foreach (['userid', 'level', 'laston', 'jobs', 'fair', 'ran', 'busy', 'free_at'] as $k) {
            $r[$k] = (int)$r[$k];
        }
        $out[$r['userid']] = $r;
    }
    return $out;
}

/** The people a heist's leader could ask onto it. With no promises, newcomers are not among them. */
function heist_company(array $h): array
{
    $open = $h['deal'] === 'open';
    return crewask_company($h['leader'], 'heist', $h['id'], max(MCC_HEIST_JOBS[$h['job']]['level'], $open ? MCC_HEIST_OPEN_LEVEL : 1), $open ? time() - MCC_HEIST_OPEN_DAYS * 86400 : 0);
}

/** Write a request down, if this player has one left. The caller holds the crew's row, and has seen that $who is somebody they could ask. */
function crewask_send(string $kind, int $crew, int $by, int $who): ?string
{
    global $db;
    $now = time();
    $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$by]);        // one player leading a heist and a score still has one lot of requests
    $r = $db->row("SELECT COUNT(*) AS `n`, COALESCE(SUM(`userid` = ?), 0) AS `one` FROM `v4_crew_asks` WHERE `by` = ? AND `at` > ? FOR UPDATE", [$who, $by, $now - 86400]);
    $had = $db->row('SELECT `state` FROM `v4_crew_asks` WHERE `kind` = ? AND `crew` = ? AND `userid` = ?', [$kind, $crew, $who]);
    if ($had !== null && $had['state'] === 'asked') {
        return 'You have asked them already.';
    }
    if ($db->value("SELECT 1 FROM `v4_crew_asks` WHERE `by` = ? AND `userid` = ? AND `state` = 'no' AND `at` > ? LIMIT 1", [$by, $who, $now - MCC_ASK_QUIET * 86400]) !== null) {
        return 'They said no to you not long ago. Leave them be for a few days.';
    }
    if ((int)$r['one'] >= MCC_ASK_ONE) {
        return 'You have asked them twice today. They heard you.';
    }
    if ((int)$r['n'] >= MCC_ASK_DAY) {
        return 'You have asked ' . MCC_ASK_DAY . ' people today. Any more and the police will be asking to come.';
    }
    $db->exec("INSERT INTO `v4_crew_asks` (`kind`, `crew`, `userid`, `by`, `state`, `at`) VALUES (?, ?, ?, ?, 'asked', ?) ON DUPLICATE KEY UPDATE `by` = VALUES(`by`), `state` = 'asked', `at` = VALUES(`at`)", [$kind, $crew, $who, $by, $now]);
    return null;
}

/** How it stands between a player and a crew: asked, in, no, out, or '' when nobody has asked them. Being asked stands until they are sent away: a no can be thought better of. */
function crewask_state(string $kind, int $crew, int $userid): string
{
    global $db;
    return (string)$db->value('SELECT `state` FROM `v4_crew_asks` WHERE `kind` = ? AND `crew` = ? AND `userid` = ?', [$kind, $crew, $userid], '');
}

/** Sent away by the leader: having been asked no longer opens the door. */
function crewask_dropped(string $kind, int $crew, int $by, int $userid): void
{
    global $db;
    $db->exec("INSERT INTO `v4_crew_asks` (`kind`, `crew`, `userid`, `by`, `state`, `at`) VALUES (?, ?, ?, ?, 'out', 0) ON DUPLICATE KEY UPDATE `state` = 'out'", [$kind, $crew, $userid, $by]);
}

/** They joined: the request has done its work. */
function crewask_joined(string $kind, int $crew, int $userid): void
{
    global $db;
    $db->exec("UPDATE `v4_crew_asks` SET `state` = 'in', `at` = ? WHERE `kind` = ? AND `crew` = ? AND `userid` = ?", [time(), $kind, $crew, $userid]);
}

function heist_ask(int $userid, int $id, int $who): ?string
{
    return heist_as_leader($userid, $id, function (array $h) use ($userid, $who): ?string {
        if (!in_array(null, $h['crew'], true)) {
            return 'There is no place left for them.';
        }
        if (isset(heist_players($h)[$who])) {
            return 'They are here already.';
        }
        if (!isset(heist_company($h)[$who])) {
            return 'It has to be a friend, somebody from your gang or an old partner, who has been about this week' . ($h['deal'] === 'open' ? ' and is not new to the city.' : ' and has the level for it.');
        }
        $why = $h['deal'] === 'open' ? heist_open_bar($who, array_keys(heist_players($h))) : null;
        if (($why ??= crewask_send('heist', $h['id'], $userid, $who)) !== null) {
            return $why;
        }
        heist_save($h['id'], ['life' => MCC_HEIST_KEEP]);
        event_add($who, "<a href='viewuser.php?u={$userid}'>" . e(heist_players($h)[$userid]['name']) . '</a> wants you in the crew for ' . MCC_HEIST_JOBS[$h['job']]['name'] . ($h['deal'] === 'open' ? ', with no promises' : '') . ". <a href='heist.php#asked'>Answer them</a>");
        return null;
    });
}

/** Crews this player has been asked into that still have a place, the newest first. */
function heist_asked(int $userid): array
{
    global $db;
    $out = [];
    foreach ($db->all("SELECT `h`.`id`, `h`.`job`, `h`.`deal`, `h`.`leader`, `h`.`touched` + `h`.`life` AS `until`, `u`.`username`, `u`.`level`, COALESCE(`p`.`fair`, 0) AS `fair`, COALESCE(`p`.`ran`, 0) AS `ran`, (SELECT GROUP_CONCAT(`role`) FROM `v4_heist_crew` WHERE `heist` = `h`.`id`) AS `taken`
                       FROM `v4_crew_asks` AS `a` INNER JOIN `v4_heists` AS `h` ON `h`.`id` = `a`.`crew` AND `h`.`state` = 'lobby' INNER JOIN `users` AS `u` ON `u`.`userid` = `h`.`leader` LEFT JOIN `v4_heist_players` AS `p` ON `p`.`userid` = `h`.`leader`
                       WHERE `a`.`userid` = ? AND `a`.`kind` = 'heist' AND `a`.`state` = 'asked' AND `h`.`touched` + `h`.`life` > ? AND NOT EXISTS (SELECT 1 FROM `blacklist` WHERE `bl_ADDER` = ? AND `bl_ADDED` = `h`.`leader`)
                       ORDER BY `a`.`at` DESC LIMIT 5", [$userid, time(), $userid]) as $r) {
        $r['free'] = isset(MCC_HEIST_JOBS[$r['job']]) ? array_values(array_diff(heist_places($r['job']), explode(',', (string)$r['taken']))) : [];
        if ($r['free']) {
            $out[(int)$r['id']] = $r;
        }
    }
    return $out;
}

/** No, thank you. Whoever leads the crew now is told, once. */
function crewask_refuse(string $kind, int $userid, int $crew): ?string
{
    global $db;
    if ($db->exec("UPDATE `v4_crew_asks` SET `state` = 'no', `at` = ? WHERE `kind` = ? AND `crew` = ? AND `userid` = ? AND `state` = 'asked'", [time(), $kind, $crew, $userid]) !== 1) {
        return 'That has been answered already.';
    }
    $to = (int)$db->value($kind === 'heist' ? "SELECT `leader` FROM `v4_heists` WHERE `id` = ? AND `state` = 'lobby'" : "SELECT `leader` FROM `v4_scores` WHERE `id` = ? AND `state` = 'plan'", [$crew], 0);
    if ($to > 0) {
        event_add($to, e((string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$userid])) . " would rather not be in the crew. <a href='{$kind}.php'>Find somebody else</a>");
    }
    return null;
}

// ---- the same crew again

/** The lobby that somebody has already called together out of an old crew, or null: ['id', 'leader', 'username']. */
function heist_again_open(int $old): ?array
{
    global $db;
    return $db->row("SELECT `h`.`id`, `h`.`leader`, `u`.`username` FROM `v4_heists` AS `h` LEFT JOIN `users` AS `u` ON `u`.`userid` = `h`.`leader` WHERE `h`.`state` = 'lobby' AND `h`.`again` = ? AND `h`.`touched` + `h`.`life` > ? LIMIT 1", [$old, time()]);
}

/**
 * Call the players of a finished job together for the same one. $asked is who was asked, by name, without whoever could not be; null when there was nobody to ask because one of them had opened it already. Where one of the
 * others has done it first, this joins them, in the old role if it is free.
 */
function heist_again(int $userid, int $old, ?array &$asked = null): ?string
{
    return heist_locked($old, function (array $o) use ($userid, &$asked): ?string {
        global $db;
        $asked = [];
        $them = heist_players($o);
        if (!isset($them[$userid]) || $o['ended'] === 0) {
            return 'You were not on that job, or it is not over.';
        }
        if (count($them) < 2 || $o['ended'] < time() - MCC_HEIST_AGAIN * 86400) {
            return 'There is no crew left to call together.';
        }
        $have = heist_again_open($o['id']);
        if ($have !== null) {
            $asked = null;
            $h = heist_load((int)$have['id'], true);
            $free = $h === null ? [] : array_keys($h['crew'], null, true);
            return $free ? heist_join($userid, $h['id'], in_array($them[$userid]['role'], $free, true) ? $them[$userid]['role'] : $free[0], $h['deal']) : 'They have filled every place.';
        }
        $why = heist_open($userid, $o['job'], $them[$userid]['role'], 'none', $o['deal'], $o['id']);
        if ($why !== null) {
            return $why;
        }
        $h = heist_load(heist_player($userid)['heist']);
        foreach ($them as $id => $m) {
            if ($id !== $userid && heist_ask($userid, $h['id'], $id) === null) {
                $asked[] = $m['name'];
            }
        }
        return null;
    });
}
