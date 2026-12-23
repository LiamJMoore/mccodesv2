<?php
declare(strict_types=1);

/**
 * LMCodes: life inside a gang. The building (GangHq.php) has rooms and bonuses; this is who is in it.
 *
 *   the house      a row for each gang: who is behind the bar and who keeps the book, and what the two of them think of you all.
 *                  They know the members by name and talk about what the gang really did (house_talk(), engine/gang/talk.php)
 *   the table      GangTable.php: something happens to the gang, and it decides together
 *   being made     GangMade.php: a sponsor, three things, a test, and an evening when everybody stands in one room
 *   orders         GangOrders.php: what whoever leads asks for, paid out of the vault, and the slate behind the bar
 *   the black book everything a member ever did for the gang, from what the game has counted. It stays when they go
 *   the past       a line for each thing worth remembering (house_note()), and a wall with the pictures of those who left
 *
 * Nothing here waits for one person. A vote closes by the clock, a sponsor who does not answer is stood in for by whoever is
 * behind the bar, an order that nobody finishes gives its money back, and all of that is done by house_watch(), on whichever
 * page is opened next, by anybody in the city. The moment of the next thing due is the setting engine_house_due.
 *
 * What it costs a page: house_glance(), one question, on the pages of yourgang.php; nothing on any other.
 */
const MCC_HOUSE_BAR = ['Old Corrigan', 'Dutch Pell', 'Tam Oakley', 'Swann', 'Perrin with the glove', 'Little Barraclough', 'Joss Tarrant', 'Mickle', 'Auntie Fay', 'Captain Lowe', 'Hob Sellers', 'Ines Quarry', 'Big Delphine', 'Moss', 'Two Sugars', 'Ned Farthing'];
const MCC_HOUSE_BOOKS = ['Miss Ackland', 'Mrs Threlfall', 'Miss Okoro', 'Mrs Penhallow', 'Miss Lindqvist', 'Mrs Varga', 'Miss Dunmore', 'Mrs Achterberg', 'Miss Pryce', 'Mrs Salt', 'Miss Montague', 'Mrs Ferreira'];
const MCC_HOUSE_MOOD = 5;                  // how far they can go either way
const MCC_HOUSE_FRAME_DAYS = 14;           // days in the gang before somebody who leaves gets a picture on the wall; somebody made always does
const MCC_HOUSE_ABOUT = 7;                 // days since somebody was seen that they still count as about
const MCC_HOUSE_MOST = 20;                 // members whose day's work counts towards what a matter is worth: a gang of forty does not get twice as much

/** The words for a part of the house: 'talk' or 'oath'. */
function house_words(string $of): array
{
    static $kept = [];
    return $kept[$of] ??= require dirname(__DIR__) . "/gang/{$of}.php";
}

/** Who is behind the bar ('bar') or keeps the book ('books') of a gang, when $n have held the job before. */
function house_hand(string $job, int $gang, int $n): string
{
    $list = $job === 'bar' ? MCC_HOUSE_BAR : MCC_HOUSE_BOOKS;
    return $list[($gang * 7 + $n * 5 + ($job === 'bar' ? 3 : 1)) % count($list)];
}

/** Make a gang its house, if it has none. $founded is the moment if this is it. */
function house_open(int $gang, int $founded = 0, int $by = 0, string $name = ''): void
{
    global $db;
    $next = time() + ($founded > 0 ? 86400 : 6 * 3600);
    if ($db->exec('INSERT IGNORE INTO `v4_gang_house` (`gang`, `founded`, `begun`, `next`, `rolled`) VALUES (?, ?, ?, ?, ?)', [$gang, $founded, time(), $next, '']) === 1) {
        if ($founded > 0) {
            house_note($gang, 'founded', $by, $name);
        }
        house_book($next);
    }
}

/**
 * Everything a page of the gang's wants to know about the house, for one member, in one question: the row of v4_gang_house,
 * and t_* the matter on the table with my_way and my_why, m_* where they are with being made, s_* their slate for today, and how
 * many are 'asking' them to sponsor, how many ceremonies are 'called', how many orders are 'open' to them. 'won' is how many wars the gang has won,
 * which yourgang.php needs in any case.
 */
function house_glance(int $gang, int $me): array
{
    global $db;
    $read = fn (): ?array => $db->row("SELECT `h`.*, `t`.`id` AS `t_id`, `t`.`matter` AS `t_matter`, `t`.`seed` AS `t_seed`, `t`.`day` AS `t_day`, `t`.`opened` AS `t_opened`, `t`.`until` AS `t_until`, `s`.`way` AS `my_way`, `s`.`why` AS `my_why`,
            `m`.`state` AS `m_state`, `m`.`sponsor` AS `m_sponsor`, `m`.`asked` AS `m_asked`, `m`.`ask1` AS `m_ask1`, `m`.`base1` AS `m_base1`, `m`.`ask2` AS `m_ask2`, `m`.`base2` AS `m_base2`, `m`.`test` AS `m_test`, `m`.`answer` AS `m_answer`, `m`.`until` AS `m_until`, `m`.`made` AS `m_made`,
            `x`.`ask` AS `s_ask`, `x`.`target` AS `s_target`, `x`.`base` AS `s_base`, `x`.`done` AS `s_done`, `x`.`marks` AS `s_marks`, `x`.`week` AS `s_week`, COALESCE(`p`.`amount`, 0) AS `s_now`,
            (SELECT COUNT(*) FROM `v4_wars` WHERE `a` = `h`.`gang` AND `state` = 'a') + (SELECT COUNT(*) FROM `v4_wars` WHERE `b` = `h`.`gang` AND `state` = 'b') AS `won`,
            (SELECT COUNT(*) FROM `v4_gang_made` WHERE `gang` = `h`.`gang` AND `sponsor` = ? AND `state` = 'ask') AS `asking`,
            (SELECT COUNT(*) FROM `v4_gang_made` WHERE `gang` = `h`.`gang` AND `state` = 'call' AND `userid` <> ?) AS `called`,
            (SELECT COUNT(*) FROM `v4_gang_orders` AS `o` INNER JOIN `v4_gang_order_in` AS `i` ON `i`.`order` = `o`.`id` AND `i`.`userid` = ? AND `i`.`done` = 0 WHERE `o`.`gang` = `h`.`gang` AND `o`.`live` = 1) AS `open`,
            (SELECT GROUP_CONCAT(CONCAT(`who`, ':', `seed`, ':', `state`)) FROM `v4_gang_folk` WHERE `gang` = `h`.`gang` AND `state` <> 'gone') AS `folk`
        FROM `v4_gang_house` AS `h` LEFT JOIN `v4_gang_table` AS `t` ON `t`.`gang` = `h`.`gang` AND `t`.`live` = 1 LEFT JOIN `v4_gang_says` AS `s` ON `s`.`matter` = `t`.`id` AND `s`.`userid` = ?
        LEFT JOIN `v4_gang_made` AS `m` ON `m`.`gang` = `h`.`gang` AND `m`.`userid` = ? LEFT JOIN `v4_gang_slate` AS `x` ON `x`.`userid` = ? AND `x`.`gang` = `h`.`gang` AND `x`.`day` = ? LEFT JOIN `v3_progress` AS `p` ON `p`.`userid` = `x`.`userid` AND `p`.`stat` = `x`.`ask` WHERE `h`.`gang` = ?",
        [$me, $me, $me, $me, $me, $me, date('Y-m-d'), $gang]);
    $h = $read();
    if ($h === null) {
        house_open($gang);
        $h = $read() ?? ['gang' => $gang, 'founded' => 0, 'begun' => time(), 'bar' => 0, 'books' => 0, 'bar_mood' => 0, 'books_mood' => 0, 'oath' => '', 'next' => 0, 'rolled' => '', 't_id' => null, 'm_state' => null, 's_ask' => null, 'asking' => 0, 'called' => 0, 'open' => 0, 'folk' => null, 'my_way' => null, 'won' => 0];
    }
    $h['barman'] = house_hand('bar', $gang, (int)$h['bar']);
    $h['bookkeeper'] = house_hand('books', $gang, (int)$h['books']);
    $h['folk'] = array_column(array_map(fn (string $f): array => explode(':', $f), array_filter(explode(',', (string)$h['folk']))), null, 0);
    return $h;
}

/** How many things in the house are waiting for this member: a word at the table, a newcomer, a ceremony, an order. */
function house_waiting(array $h): int
{
    return ($h['t_id'] !== null && $h['my_way'] === null ? 1 : 0) + (int)$h['asking'] + (int)$h['called'] + ($h['m_state'] === 'call' ? 1 : 0);
}

/* ---- the past ---- */

/** Write a line in a gang's past. $n and $about say the rest: house_line(). */
function house_note(int $gang, string $kind, int $userid = 0, string $name = '', int $n = 0, string $about = '', ?int $at = null): void
{
    global $db;
    $db->insert('v4_gang_past', ['gang' => $gang, 'at' => $at ?? time(), 'kind' => $kind, 'userid' => $userid, 'name' => substr($name, 0, 60), 'n' => $n, 'about' => $about]);
}

/** The same line as HTML. `about` is HTML the game wrote, except where it is a name, which goes through e() here. */
function house_line(array $p, bool $own = false): string
{
    $who = (int)$p['userid'] > 0 ? ($own ? 'They' : gang_player_link((int)$p['userid'], $p['name'])) : 'Somebody';
    $n = (int)$p['n'];
    $about = (string)$p['about'];
    return match ($p['kind']) {
        'founded' => "{$who} founded the gang.",
        'join' => "{$who} came up the stairs for the first time.",
        'back' => "{$who} came back.",
        'left' => "{$who} left, after " . yg_plural($n, 'day', 'days') . '.',
        'kicked' => "{$who} was shown the door, after " . yg_plural($n, 'day', 'days') . '.',
        'made' => "{$who} was made. " . ($about !== '' ? e($about) . ' vouched for them.' : ''),
        'vouch' => "{$who} vouched for " . e($about) . ', and it was enough.',
        'test' => "{$who} was put to it, by way of " . $about . '.',
        'boss' => "{$who} took the president&#039;s chair" . ($about !== '' ? ' from ' . e($about) : '') . '.',
        'room' => "The {$about} was finished: level {$n}.",
        'grade' => "The city had a new name for the gang: {$about}.",
        'matter', 'later' => $about,
        'order' => "{$who} did as they were asked: {$about}." . ($n > 0 ? ' ' . money_formatter($n) . ' from the vault.' : ''),
        'slate' => "{$who} cleared the slate five days in one week.",
        'staff' => $about,
        default => $about,
    };
}

/** Somebody has joined. Called with them and the gang locked. */
function house_joined(int $gang, int $who): void
{
    global $db;
    $name = (string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$who], '');
    if (resident_named($name)) {
        return;
    }
    $back = $db->value('SELECT 1 FROM `v4_gang_past` WHERE `gang` = ? AND `userid` = ? LIMIT 1', [$gang, $who]) !== null;
    house_note($gang, $back ? 'back' : 'join', $who, $name);
}

/** Somebody is leaving, one way or another. Called by gang_remove() while they are still in it, with them and the gang locked. */
function house_left(int $gang, int $who): void
{
    global $db;
    $u = $db->row("SELECT `u`.`username`, `u`.`daysingang`, `m`.`made` FROM `users` AS `u` LEFT JOIN `v4_gang_made` AS `m` ON `m`.`gang` = ? AND `m`.`userid` = `u`.`userid` AND `m`.`state` = 'made' WHERE `u`.`userid` = ? AND `u`.`gang` = ?", [$gang, $who, $gang]);
    if ($u === null || resident_named($u['username'])) {
        return;
    }
    $days = (int)$u['daysingang'];
    house_note($gang, 'left', $who, $u['username'], $days);
    if ($days >= MCC_HOUSE_FRAME_DAYS || $u['made'] !== null) {
        $db->run("INSERT INTO `v4_gang_frames` (`gang`, `userid`, `name`, `days`, `made`, `at`, `how`, `turned`) VALUES (?, ?, ?, ?, ?, ?, 'left', 0) ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `days` = VALUES(`days`), `made` = VALUES(`made`), `at` = VALUES(`at`), `how` = 'left', `turned` = 0",
            [$gang, $who, $u['username'], $days, (int)$u['made'], time()]);
    }
    $db->exec("DELETE FROM `v4_gang_made` WHERE `gang` = ? AND `userid` = ? AND `state` <> 'made'", [$gang, $who]);
    $db->exec('DELETE FROM `v4_gang_stood` WHERE `gang` = ? AND `userid` = ? AND NOT EXISTS (SELECT 1 FROM `v4_gang_made` AS `m` WHERE `m`.`gang` = `v4_gang_stood`.`gang` AND `m`.`userid` = `v4_gang_stood`.`userid`)', [$gang, $who]);
}

/** And it was not their own idea: the line says so, and the picture is turned to the wall. Called after house_left(). */
function house_shown_out(int $gang, int $who): void
{
    global $db;
    $db->exec("UPDATE `v4_gang_past` SET `kind` = 'kicked' WHERE `gang` = ? AND `userid` = ? AND `kind` = 'left' ORDER BY `id` DESC LIMIT 1", [$gang, $who]);
    $db->exec("UPDATE `v4_gang_frames` SET `how` = 'kicked', `turned` = 1 WHERE `gang` = ? AND `userid` = ?", [$gang, $who]);
}

/** Turn a picture round, or back. */
function house_turn_frame(int $gang, int $by, int $who, bool $turned): array
{
    global $db;
    return gang_act($gang, $by, 'president', function (array $g, array $people) use ($db, $gang, $by, $who, $turned) {
        $name = $db->value('SELECT `name` FROM `v4_gang_frames` WHERE `gang` = ? AND `userid` = ? AND `turned` = ? FOR UPDATE', [$gang, $who, $turned ? 0 : 1]) ?? gang_refuse('That picture hangs that way already.');
        $db->exec('UPDATE `v4_gang_frames` SET `turned` = ? WHERE `gang` = ? AND `userid` = ?', [$turned ? 1 : 0, $gang, $who]);
        gang_log($gang, gang_player_link($by, $people[$by]['username']) . ' turned the picture of ' . e((string)$name) . ($turned ? ' to the wall.' : ' to face the room.'));
        return ['name' => (string)$name];
    });
}

/** The wall: everybody who left and has not come back. */
function house_frames(int $gang): array
{
    global $db;
    return $db->all('SELECT `f`.*, `u`.`username` FROM `v4_gang_frames` AS `f` LEFT JOIN `users` AS `u` ON `u`.`userid` = `f`.`userid` WHERE `f`.`gang` = ? AND (`u`.`gang` IS NULL OR `u`.`gang` <> `f`.`gang`) ORDER BY `f`.`made` > 0 DESC, `f`.`days` DESC, `f`.`at` LIMIT 60', [$gang]);
}

/* ---- the black book ---- */

/** Bring the deeds of the weeks that are over into the black book. Call with the gang locked. */
function house_roll(int $gang): void
{
    global $db;
    $now = turf_week();
    $was = $db->value('SELECT `rolled` FROM `v4_gang_house` WHERE `gang` = ? FOR UPDATE', [$gang]);
    if ($was === null || $was >= turf_week(time() - 7 * 86400)) {
        return;
    }
    $db->run('INSERT INTO `v4_gang_tally` (`gang`, `userid`, `stat`, `amount`) SELECT `w`.`gang`, `w`.`userid`, `w`.`stat`, `w`.`n` FROM (SELECT `gang`, `userid`, `stat`, SUM(`amount`) AS `n` FROM `v4_gang_deeds` WHERE `gang` = ? AND `week` > ? AND `week` < ? GROUP BY `gang`, `userid`, `stat`) AS `w`
              ON DUPLICATE KEY UPDATE `v4_gang_tally`.`amount` = `v4_gang_tally`.`amount` + `w`.`n`', [$gang, $was, $now]);
    $db->exec('UPDATE `v4_gang_house` SET `rolled` = ? WHERE `gang` = ?', [turf_week(time() - 7 * 86400), $gang]);
}

/** All a member has done for a gang, as it is counted: counter => how much, the most telling first. */
function house_deeds(int $gang, int $who): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT `stat`, SUM(`n`) AS `n` FROM (SELECT `stat`, `amount` AS `n` FROM `v4_gang_tally` WHERE `gang` = ? AND `userid` = ? UNION ALL
            SELECT `d`.`stat`, `d`.`amount` FROM `v4_gang_deeds` AS `d` INNER JOIN `v4_gang_house` AS `h` ON `h`.`gang` = `d`.`gang` WHERE `d`.`gang` = ? AND `d`.`userid` = ? AND `d`.`week` > `h`.`rolled`) AS `x` GROUP BY `stat`', [$gang, $who, $gang, $who]) as $r) {
        if (isset(MCC_GANG_DEEDS[$r['stat']])) {
            $out[$r['stat']] = (int)$r['n'];
        }
    }
    uksort($out, fn (string $a, string $b): int => $out[$b] / MCC_GANG_DEEDS[$b][0] <=> $out[$a] / MCC_GANG_DEEDS[$a][0]);
    return $out;
}

/** The operations somebody was in for this gang: read where the game wrote them down. */
function house_nights(int $gang, int $who): array
{
    global $db;
    return $db->all("SELECT `o`.`name`, `o`.`state`, `o`.`ended` FROM `v4_op_crew` AS `c` INNER JOIN `v4_gang_ops` AS `o` ON `o`.`id` = `c`.`op` WHERE `c`.`userid` = ? AND `o`.`gang` = ? AND `o`.`live` IS NULL AND `o`.`state` <> 'off' ORDER BY `o`.`ended` DESC LIMIT 12", [$who, $gang]);
}

/** The head of somebody's page: their row of v4_gang_made if there is one, f_* their picture if they have left, w_* the wars they fought for this gang. */
function house_page(int $gang, int $who): array
{
    global $db;
    return $db->row("SELECT `m`.*, `f`.`name` AS `f_name`, `f`.`days` AS `f_days`, `f`.`at` AS `f_at`, `f`.`how` AS `f_how`, `w`.`wars` AS `w_wars`, `w`.`wins` AS `w_wins`, `w`.`points` AS `w_points` FROM (SELECT ? AS `gang`, ? AS `userid`) AS `me`
        LEFT JOIN `v4_gang_made` AS `m` ON `m`.`gang` = `me`.`gang` AND `m`.`userid` = `me`.`userid` LEFT JOIN `v4_gang_frames` AS `f` ON `f`.`gang` = `me`.`gang` AND `f`.`userid` = `me`.`userid`
        LEFT JOIN (SELECT COUNT(DISTINCT `h`.`war`) AS `wars`, COUNT(*) AS `wins`, COALESCE(SUM(`h`.`points`), 0) AS `points` FROM `v4_wars` AS `x` INNER JOIN `v4_war_hits` AS `h` ON `h`.`war` = `x`.`id` AND `h`.`winner` = ? AND `h`.`side` = IF(`x`.`a` = ?, 'a', 'b') WHERE `x`.`a` = ? OR `x`.`b` = ?) AS `w` ON 1 = 1", [$gang, $who, $who, $gang, $gang, $gang]) ?? [];
}

/* ---- what the two of them say ---- */

/** One line out of a list, going through all of it before any comes round again. $slot goes up by one every six hours. */
function house_pick(array $list, string $of): string
{
    $slot = intdiv(time(), 21600);
    return $list[($slot + crc32($of)) % count($list)];
}

/**
 * What is true just now that they might bring up: 'bar' and 'books' => [fact => [its values]]. Everything in it has been read by the page
 * already. $y is what the rooms of yourgang.php get.
 */
function house_facts(array $y, int $me): array
{
    [$g, $h, $board] = [$y['gang'], $y['house'], $y['board']];
    $by_id = array_column($y['members'], null, 'userid');
    $say = function (array $did): string {
        $out = [];
        foreach (array_slice($did, 0, 2, true) as $stat => $n) {
            $out[] = $n === 1 ? '1 ' . MCC_GANG_DEEDS[$stat][2] : yg_plural($n, MCC_GANG_DEEDS[$stat][2], MCC_GANG_DEEDS[$stat][3]);
        }
        return implode(' and ', $out);
    };
    $bar = $books = [];
    $top = array_key_first($board);
    if ($top !== null && $top !== $me && isset($by_id[$top]) && $board[$top]['points'] >= 10) {
        $bar['top'] = $books['top'] = ['name' => $by_id[$top]['username'], 'n' => $board[$top]['points']];
    }
    if (($board[$me]['points'] ?? 0) >= 5) {
        $bar['mine'] = $books['mine'] = ['what' => $say($board[$me]['did']), 'n' => $board[$me]['points']];
    } elseif ((int)date('N') >= 3) {
        $bar['idle'] = [];
    }
    $here = 0;
    foreach ($y['members'] as $m) {
        $id = (int)$m['userid'];
        if (resident_named($m['username'])) {
            continue;
        }
        $here += yg_is_here($m) ? 1 : 0;
        $gone = intdiv(time() - (int)$m['laston'], 86400);
        if ($id !== $me && (int)$m['laston'] > 0 && $gone >= 5 && $gone <= 60) {
            $bar['away'] ??= ['name' => $m['username'], 'days' => $gone];
        }
        if ($id !== $me && (int)$m['daysingang'] <= 2 && count($y['members']) > 1 && $id !== (int)$g['gangPRESIDENT']) {
            $bar['new'] = ['name' => $m['username']];
        }
        if ($id !== $me && (int)($m['made'] ?? 0) > time() - 6 * 86400) {
            $bar['made'] = ['name' => $m['username']];
        }
    }
    if ($here >= 4) {
        $bar['here'] = ['n' => $here];
    } elseif ($here <= 1 && count($y['members']) > 1) {
        $bar['alone'] = [];
    }
    foreach ($y['wars'] as $w) {
        $bar['war'] = ['n' => $w['score'], 'other' => (string)$w['against']];
    }
    $roll = gang_roll((int)$g['gangID']);
    if ($roll !== null && $roll['count'] > 1) {
        $bar['roll'] = ['n' => $roll['count']];
    }
    $hour = (int)date('G');
    if ($hour < 4 || $hour >= 23) {
        $bar['late'] = $books['late'] = [];
    } elseif ($hour >= 5 && $hour < 8) {
        $bar['early'] = [];
    }
    if ((int)$g['grade'] >= 3) {
        $bar['grade'] = ['what' => [3 => 'a mob', 4 => 'a combine', 5 => 'a cartel', 6 => 'an empire', 7 => 'the people who run the city'][(int)$g['grade']]];
    }
    foreach (['cat', 'kid', 'cousin', 'piano'] as $f) {
        if (isset($h['folk'][$f])) {
            $bar[$f] = ['other' => table_names((int)$h['folk'][$f][1])[$f] ?? ''];
        }
    }
    $days = max(1, intdiv(time() - (int)$h['begun'], 86400));
    foreach (['bar', 'books'] as $job) {
        $mood = (int)$h["{$job}_mood"];
        if ($mood <= -2) {
            $$job['sour'] = [];
        } elseif ($mood >= 2) {
            $$job['warm'] = ['days' => $days];
        }
    }
    $money = (int)$g['gangMONEY'];
    $books[$money < 5000 ? 'bare' : 'vault'] = ['money' => money_formatter($money)];
    if (($g['stat'] ?? null) !== null) {
        $have = array_sum(array_map(fn (array $b): int => $b['did'][$g['stat']] ?? 0, $board));
        $books[$have >= (int)$g['target'] ? 'met' : 'goal'] = ['n' => (int)min(100, floor(100 * $have / max(1, (int)$g['target']))), 'days' => 8 - (int)date('N')];
    }
    if ((int)($by_id[$me]['daysingang'] ?? 0) >= 10) {
        $books['days'] = ['days' => (int)$by_id[$me]['daysingang']];
    }
    $books['owed'] = ['n' => count($y['members'])];
    $bar['plain'] = $books['plain'] = [];
    return ['bar' => $bar, 'books' => $books];
}

/** What one of them says to this player just now: HTML. $turn picks another of the things that are true. */
function house_talk(array $y, int $me, string $job, int $turn = 0): string
{
    $facts = house_facts($y, $me)[$job];
    if ((int)$y['house']["{$job}_mood"] <= -4) {
        $facts = ['sour' => []];                               // not on speaking terms
    }
    $keys = array_keys($facts);
    $key = $keys[(intdiv(time(), 21600) + $me + $turn) % count($keys)];
    $line = house_pick(house_words('talk')[$job][$key], "{$job}{$key}{$me}");
    $with = [];
    foreach ($facts[$key] as $k => $v) {
        $with['{' . $k . '}'] = is_int($v) ? number_format($v) : ($k === 'money' || $k === 'what' ? $v : e($v));
    }
    return strtr($line, $with);
}

/** Something old, told by whoever is behind the bar: a line out of the gang's own past, or null if there is none yet. */
function house_story(int $gang, int $turn): ?string
{
    global $db;
    $p = $db->row("SELECT * FROM `v4_gang_past` WHERE `gang` = ? AND `at` < ? AND `kind` IN ('founded', 'made', 'matter', 'later', 'boss', 'left', 'room', 'staff', 'grade') ORDER BY CRC32(CONCAT(`id`, '-', ?)) LIMIT 1", [$gang, time() - 86400, intdiv(time(), 21600) + $turn]);
    if ($p === null) {
        return null;
    }
    $days = max(1, intdiv(time() - (int)$p['at'], 86400));
    $when = $days < 14 ? yg_plural($days, 'day', 'days') . ' ago' : ($days < 60 ? intdiv($days, 7) . ' weeks ago' : ($days < 700 ? intdiv($days, 30) . ' months ago' : 'Years ago, now'));
    return "{$when}. " . house_line($p) . ' ' . ['I was there. I was holding a tray.', 'I remember what the weather was doing.', 'I have told that one a good many times, and it has only got a little better.', 'You can still see the mark.', 'It seemed like nothing much at the time.', 'We did not talk about it for a week, and then we did not talk about anything else.'][$turn % 6];
}

/* ---- time passing ---- */

/** Something falls due at this moment. */
function house_book(int $at): void
{
    global $db, $set;
    if ($at < (int)($set['engine_house_due'] ?? 0)) {
        $set['engine_house_due'] = (string)$at;
    }
    $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_house_due' AND CAST(`conf_value` AS UNSIGNED) > ?", [(string)$at, $at]);
}

/** On every page, like syn_watch(): nothing at all until something is due. */
function house_watch(array $ir): string
{
    global $set;
    if ((int)($set['engine_house_due'] ?? PHP_INT_MAX) <= time()) {
        house_tick();
    }
    return '';
}
$GLOBALS['mcc_scene_notes'] ??= [];
array_unshift($GLOBALS['mcc_scene_notes'], 'house_watch');

/** Everything that has come due in every gang's house, a few at a time. Whoever moves the setting on does the work. */
function house_tick(): bool
{
    global $db, $set;
    $now = time();
    $due = (string)($set['engine_house_due'] ?? '');
    if ($due === '' || (int)$due > $now || $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_house_due' AND `conf_value` = ?", [(string)($now + 30), $due]) !== 1) {
        return false;
    }
    $asked = $db->num_queries;
    foreach ($db->all('SELECT `id`, `gang` FROM `v4_gang_table` WHERE `live` = 1 AND `until` <= ? ORDER BY `until` LIMIT 6', [$now]) as $t) {
        backstage(fn () => table_close((int)$t['gang'], (int)$t['id'], true));
    }
    foreach ($db->all('SELECT `id`, `gang` FROM `v4_gang_later` WHERE `at` <= ? ORDER BY `at`, `id` LIMIT 8', [$now]) as $l) {
        backstage(fn () => table_later((int)$l['gang'], (int)$l['id']));
    }
    foreach ($db->all('SELECT `id`, `gang` FROM `v4_gang_orders` WHERE `live` = 1 AND `until` <= ? ORDER BY `until` LIMIT 6', [$now]) as $o) {
        backstage(fn () => order_due((int)$o['gang'], (int)$o['id']));
    }
    foreach ($db->all('SELECT `h`.`gang` FROM `v4_gang_house` AS `h` WHERE `h`.`next` <= ? ORDER BY `h`.`next` LIMIT 8', [$now]) as $h) {
        backstage(fn () => table_open((int)$h['gang']));
    }
    $next = $now + 3600;
    foreach (['`until`) FROM `v4_gang_table` WHERE `live` = 1', '`at`) FROM `v4_gang_later`', '`until`) FROM `v4_gang_orders` WHERE `live` = 1', '`next`) FROM `v4_gang_house`'] as $of) {
        $next = min($next, (int)($db->value("SELECT MIN({$of}") ?? $next));
    }
    $set['engine_house_due'] = (string)max($now + 5, $next);
    $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_house_due' AND `conf_value` = ?", [$set['engine_house_due'], (string)($now + 30)]);
    $GLOBALS['MCC_CLOCK_QUERIES'] = (int)($GLOBALS['MCC_CLOCK_QUERIES'] ?? 0) + $db->num_queries - $asked;         // the city's work, not the page's (header.php)
    return true;
}

/** Tell the members who are about: an event for each, but for $not. Outside any transaction. */
function house_tell(int $gang, string $html, int $not = 0): void
{
    global $db;
    foreach ($db->all('SELECT `userid` FROM `users` WHERE `gang` = ? AND `user_level` > 0 AND `laston` > ? AND `userid` <> ? ORDER BY `laston` DESC LIMIT 60', [$gang, time() - MCC_HOUSE_ABOUT * 86400, $not]) as $u) {
        event_add((int)$u['userid'], $html);
    }
}

/** The gang is closing: money put aside for orders belongs with the vault's, and the rest goes with the house. Called by gang_close(), with the gang locked. */
function house_fold(int $gang): int
{
    global $db;
    $back = (int)$db->value('SELECT COALESCE(SUM(`money` * (`places` - `paid`)), 0) FROM `v4_gang_orders` WHERE `gang` = ? AND `live` = 1', [$gang], 0);
    $db->exec('DELETE `i` FROM `v4_gang_order_in` AS `i` INNER JOIN `v4_gang_orders` AS `o` ON `o`.`id` = `i`.`order` WHERE `o`.`gang` = ?', [$gang]);
    $db->exec('DELETE `s` FROM `v4_gang_says` AS `s` INNER JOIN `v4_gang_table` AS `t` ON `t`.`id` = `s`.`matter` WHERE `t`.`gang` = ?', [$gang]);
    foreach (['v4_gang_house', 'v4_gang_made', 'v4_gang_stood', 'v4_gang_orders', 'v4_gang_slate', 'v4_gang_table', 'v4_gang_later', 'v4_gang_folk', 'v4_gang_past', 'v4_gang_tally', 'v4_gang_frames'] as $table) {
        $db->exec("DELETE FROM `{$table}` WHERE `gang` = ?", [$gang]);
    }
    return $back;
}
