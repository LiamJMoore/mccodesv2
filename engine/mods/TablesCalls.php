<?php
declare(strict_types=1);

/**
 * LMCodes: called games. A player names an hour and a small entry, asks friends, their gang or anybody, and six chairs are kept
 * at the card rooms. It is a tournament like the Nightly (engine/mods/TablesCups.php) with a guest list.
 *
 * HOW IT GOES. Saying yes keeps a chair and costs nothing. A quarter of an hour before, the door opens and those who said yes
 * are told. The entry is paid by sitting down, so somebody who does not turn up has paid nothing and there is nothing to
 * give back; until two minutes before the deal their chair is kept from people who did not say yes. Regulars fill the rest.
 *
 * MONEY. The pot is only what the players themselves put in, less MCC_TABLE_HOUSE percent. The regulars play for the company and
 * neither pay nor are paid, so called games make no money for anybody as a whole: they cost five percent. The last player still
 * in wins, whichever regulars are left. If only one player came, their entry goes back and they play for nothing.
 *
 * BETWEEN PLAYERS. Losing on purpose here can hand over no more than one small entry: everybody pays the same, it is held under
 * MCC_TABLE_CALL['level'] dollars for each level of whoever pays it, nobody plays more than one called game a day, it counts against
 * the daily loss limit, two accounts from one device or address do not sit down together, and what one player may lose to another
 * in a day over all the tables is capped (tables_apart). Every hand is kept for staff, and who won from whom (staff_tables.php).
 *
 * LOCKS: the table, players' rows in v4_backroom_players, then the call, then its guests; users' money last.
 */
const MCC_TABLE_CALL = [
    'fees' => [100, 200, 500, 1000, 2000],
    'level' => 100,                        // the most anybody may pay to sit down, for each of their levels
    'soon' => 300, 'far' => 172800,        // seconds: the nearest and furthest hour that can be named
    'door' => 900, 'keep' => 120,          // the door opens this long before; chairs are kept for those who said yes until this long before
    'late' => 900,                         // if nobody opened the door until this long after the hour, there is no game
    'ask' => 12,                           // people asked by name
    'made' => 2,                           // games one player may call in a day, counting those called off
    'pay' => [65, 35],                     // percent of the pot; with two players the winner has it all
];
const MCC_TABLE_CALL_LISTS = ['asked' => 'Only people I ask', 'gang' => 'My gang as well', 'open' => 'Anybody'];

/** The most this player may pay to sit down at a called game. */
function tables_call_most(int $level): int
{
    return max(MCC_BACK_LEVEL_FLOOR, $level) * MCC_TABLE_CALL['level'];
}

/** "today at 21:00", by the city's clock. */
function tables_call_when(int $at, ?int $now = null): string
{
    $now ??= time();
    $day = [date('Y-m-d', $now) => 'today', date('Y-m-d', $now + 86400) => 'tomorrow'][date('Y-m-d', $at)] ?? 'on ' . date('l', $at);
    return "{$day} at " . date('H:i', $at);
}

/** The hours that can be named: a few soon, then every hour on the hour. [time => words]. */
function tables_call_times(int $now): array
{
    $out = [];
    $round = fn (int $t): int => intdiv($t + 299, 300) * 300;
    foreach ([10 => 'In ten minutes', 30 => 'In half an hour', 60 => 'In an hour'] as $m => $words) {
        $out[$round($now + $m * 60)] = $words . ', at ' . date('H:i', $round($now + $m * 60));
    }
    for ($t = (intdiv($now, 3600) + 2) * 3600; $t <= $now + 36 * 3600; $t += 3600) {
        $h = (int)round(($t - $now) / 3600);
        $out[$t] ??= ucfirst(tables_call_when($t, $now)) . ", in {$h} hours";
    }
    ksort($out);
    return $out;
}

/** The entry's name in v4_table_entries, which is what holds a player to one called game a day. */
function tables_call_cup(int $starts): string
{
    return 'c' . date('Y-m-d', $starts);
}

/** People a player might ask: their friends, their mail contacts and their gang, whoever was here last first. */
function tables_call_known(int $userid, int $gang): array
{
    global $db;
    return $db->all('SELECT `u`.`userid`, `u`.`username`, `u`.`laston` FROM `users` AS `u`
        WHERE (`u`.`userid` IN (SELECT `fl_ADDED` FROM `friendslist` WHERE `fl_ADDER` = ?) OR `u`.`userid` IN (SELECT `cl_ADDED` FROM `contactlist` WHERE `cl_ADDER` = ?) OR (? > 0 AND `u`.`gang` = ?))
        AND `u`.`userid` <> ? AND `u`.`user_level` > 0' . cast_not_sql() . ' AND `u`.`fedjail` = 0 ORDER BY `u`.`laston` DESC, `u`.`userid` LIMIT 18', [$userid, $userid, $gang, $gang, $userid]);
}

/** The players named in a line of names or numbers with commas between: [ids, what could not be read]. */
function tables_call_named(string $typed): array
{
    global $db;
    $ids = [];
    $words = array_slice(array_values(array_unique(array_filter(array_map('trim', explode(',', $typed)), fn (string $w): bool => $w !== ''))), 0, MCC_TABLE_CALL['ask'] + 1);
    $number = fn (string $w): bool => ctype_digit($w) && strlen($w) < 11;                                    // as player_find() has it
    // one question for all of them, each word with the player it means
    $rows = $words ? array_column($db->all(implode(' UNION ALL ', array_map(fn (int $k, string $w): string => "(SELECT {$k} AS `k`, `userid`, `username`, `user_level` FROM `users` WHERE " . ($number($w) ? '`userid`' : '`username`') . ' = ? LIMIT 1)', array_keys($words), $words)), $words), null, 'k') : [];
    foreach ($words as $k => $w) {
        $u = $rows[$k] ?? null;
        if ($u === null) {
            return [[], 'There is no player called ' . e($w) . '.'];
        }
        if ((int)$u['user_level'] === 0) {
            return [[], e($u['username']) . ' does not play cards. The regulars will take any chair that is left.'];
        }
        $ids[] = (int)$u['userid'];
    }
    return [$ids, null];
}

/**
 * Call a game. $ask is who is asked by name. ['game' => id] or ['why' => sentence]. The host has said yes by calling it, and pays, like
 * everybody else, by sitting down.
 */
function tables_call_make(array $ir, int $starts, int $fee, string $list, array $ask): array
{
    global $db;
    $userid = (int)$ir['userid'];
    $level = (int)$ir['level'];
    $gang = (int)$ir['gang'];
    $now = time();
    $starts -= $starts % 60;
    $ask = array_values(array_diff(array_unique(array_map('intval', $ask)), [$userid]));
    $why = $level < MCC_BACK_LEVEL_FLOOR ? 'Come back at level ' . MCC_BACK_LEVEL_FLOOR . '.'
        : ($starts < $now + MCC_TABLE_CALL['soon'] - 60 || $starts > $now + MCC_TABLE_CALL['far'] ? 'Pick an hour between five minutes and two days from now.'
        : (!in_array($fee, MCC_TABLE_CALL['fees'], true) || $fee > tables_call_most($level) ? 'At your level the entry can be ' . money_formatter(tables_call_most($level)) . ' at most.'
        : (!isset(MCC_TABLE_CALL_LISTS[$list]) ? 'Say who may come.'
        : ($list === 'gang' && $gang === 0 ? 'You have no gang to ask.'
        : ($list === 'asked' && !$ask ? 'Ask somebody, or let anybody come.'
        : (count($ask) > MCC_TABLE_CALL['ask'] ? 'Ask ' . MCC_TABLE_CALL['ask'] . ' people at most. There are six chairs.' : null))))));
    if ($why !== null) {
        return ['why' => $why];
    }
    return $db->transaction(function () use ($db, $ir, $userid, $level, $gang, $now, $starts, $fee, $list, $ask): array {
        backroom_lock($userid, $level);
        if ($db->value("SELECT 1 FROM `v4_table_calls` WHERE `host` = ? AND `state` IN ('open', 'door', 'on') LIMIT 1", [$userid]) !== null) {
            return ['why' => 'You have called one already. Play that first, or call it off.'];
        }
        if ((int)$db->value('SELECT COUNT(*) FROM `v4_table_calls` WHERE `host` = ? AND `made` > ?', [$userid, $now - 86400]) >= MCC_TABLE_CALL['made']) {
            return ['why' => 'You have called ' . MCC_TABLE_CALL['made'] . ' games in a day. Let somebody else have a turn.'];
        }
        $why = tables_call_taken($userid, $starts, 0);
        if ($why !== null) {
            return ['why' => $why];
        }
        // whoever has the host on their black list hears nothing of it and is shown nothing. The host sees only that they have not answered
        $marks = implode(', ', array_fill(0, count($ask), '?'));
        $asked = $ask ? $db->all("SELECT `u`.`userid`, `u`.`username`, (SELECT COUNT(*) FROM `blacklist` WHERE `bl_ADDER` = `u`.`userid` AND `bl_ADDED` = ?) AS `deaf`, (SELECT COUNT(*) FROM `blacklist` WHERE `bl_ADDER` = ? AND `bl_ADDED` = `u`.`userid`) AS `shut`
            FROM `users` AS `u` WHERE `u`.`userid` IN ({$marks}) AND `u`.`user_level` > 0 AND `u`.`fedjail` = 0 ORDER BY `u`.`userid`", [$userid, $userid, ...$ask]) : [];
        foreach ($asked as $u) {
            if ((int)$u['shut'] > 0) {
                return ['why' => e($u['username']) . ' is on your black list. Take them off it, or leave them out.'];
            }
        }
        $id = $db->insert('v4_table_calls', ['host' => $userid, 'list' => $list, 'gang' => $list === 'gang' ? $gang : 0, 'fee' => $fee, 'starts' => $starts, 'made' => $now]);
        $db->insert('v4_table_guests', ['game' => $id, 'userid' => $userid, 'state' => 'yes', 'told' => 1]);
        $name = "<a href='viewuser.php?u={$userid}'>" . e($ir['username']) . '</a>';
        $what = tables_call_when($starts, $now) . ', city time. ' . money_formatter($fee) . ' to sit down, and the last one in takes the pot';
        if ($asked) {
            $db->run('INSERT INTO `v4_table_guests` (`game`, `userid`) VALUES ' . implode(', ', array_fill(0, count($asked), '(?, ?)')), array_merge(...array_map(fn (array $u): array => [$id, (int)$u['userid']], $asked)));
            tables_call_tell(array_map('intval', array_column(array_filter($asked, fn (array $u): bool => (int)$u['deaf'] === 0), 'userid')), "{$name} asks you to a card game, {$what}. <a href='cardroom.php?t=call'>Answer</a>");
        }
        if ($list === 'gang') {
            gang_log($gang, "{$name} has called a card game for the gang, {$what}. <a href='cardroom.php?t=call'>The card rooms</a>");
        }
        return ['game' => $id];
    });
}

/** One message to several players at once: event_add() for a list. */
function tables_call_tell(array $ids, string $text): void
{
    global $db;
    if (!$ids) {
        return;
    }
    $now = time();
    $db->run('INSERT INTO `events` (`evUSER`, `evTIME`, `evREAD`, `evTEXT`) VALUES ' . implode(', ', array_fill(0, count($ids), '(?, ?, 0, ?)')), array_merge(...array_map(fn (int $id): array => [$id, $now, $text], $ids)));
    $db->run('UPDATE `users` SET `new_events` = `new_events` + 1 WHERE `userid` IN (' . implode(', ', array_fill(0, count($ids), '?')) . ')', $ids);
}

/** Whether a player has a called game on that day already: null, or a sentence. Their row must be locked. */
function tables_call_taken(int $userid, int $starts, int $not): ?string
{
    global $db;
    if ((int)$db->value('SELECT `tries` FROM `v4_table_entries` WHERE `cup` = ? AND `userid` = ?', [tables_call_cup($starts), $userid], 0) > 0) {
        return 'You have played a called game that day. One a day.';
    }
    $day = (int)strtotime(date('Y-m-d', $starts));
    return $db->value("SELECT 1 FROM `v4_table_guests` AS `g` INNER JOIN `v4_table_calls` AS `c` ON `c`.`id` = `g`.`game` WHERE `g`.`userid` = ? AND `g`.`state` = 'yes' AND `c`.`state` IN ('open', 'door') AND `c`.`starts` >= ? AND `c`.`starts` < ? AND `c`.`id` <> ? LIMIT 1",
        [$userid, $day, (int)strtotime('+1 day', $day), $not]) === null ? null : 'You have said yes to another game that day. One a day: take that back first.';
}

/** Whether somebody is welcome. $guest is their row, or null. A chair once promised is not lost to a black list; it is theirs to give up. */
function tables_call_may(array $c, int $userid, int $gang, ?array $guest): bool
{
    if (($guest['state'] ?? '') === 'yes') {
        return true;
    }
    if (talk_ignores((int)$c['host'], $userid)) {
        return false;
    }
    return $guest !== null || $c['list'] === 'open' || ($c['list'] === 'gang' && $gang > 0 && $gang === (int)$c['gang']);
}

/** What stops this player paying the entry, or sitting with those who have said yes: null, or a sentence. */
function tables_call_bar(array $c, int $userid, int $level, array $others): ?string
{
    if ((int)$c['fee'] > tables_call_most($level)) {
        return 'That entry is for level ' . (int)ceil((int)$c['fee'] / MCC_TABLE_CALL['level']) . ' and up.';
    }
    foreach ($others ? array_keys(accounts_shared([$userid, ...$others])) : [] as $pair) {
        if (in_array((string)$userid, explode('-', (string)$pair), true)) {
            return 'Somebody who is coming plays from the same device or address as you. The house does not deal you both in.';
        }
    }
    return null;
}

/** Say yes or no to a game. Yes keeps a chair and costs nothing. Null, or why not. */
function tables_call_answer(array $ir, int $id, bool $yes): ?string
{
    global $db;
    $userid = (int)$ir['userid'];
    return $db->transaction(function () use ($db, $ir, $userid, $id, $yes): ?string {
        backroom_lock($userid, (int)$ir['level']);
        $c = $db->row('SELECT * FROM `v4_table_calls` WHERE `id` = ? FOR UPDATE', [$id]);
        $all = $c === null ? [] : array_column($db->all('SELECT * FROM `v4_table_guests` WHERE `game` = ? FOR UPDATE', [$id]), null, 'userid');
        $me = $all[$userid] ?? null;
        if ($c === null || !tables_call_may($c, $userid, (int)$ir['gang'], $me)) {
            return 'There is no such game.';
        }
        if (!in_array($c['state'], ['open', 'door'], true) || (int)$c['starts'] <= time()) {
            return 'That game has been dealt, or called off.';
        }
        if ((int)$c['host'] === $userid) {
            return 'It is your game. Call it off if you cannot come.';
        }
        if (($me['state'] ?? '') === ($yes ? 'yes' : 'no')) {
            return null;                                       // the same press again
        }
        if ($yes) {
            $coming = array_keys(array_filter($all, fn (array $g): bool => $g['state'] === 'yes'));
            $why = count($coming) >= MCC_TABLE_SEATS ? 'All six chairs are spoken for.' : (tables_call_taken($userid, (int)$c['starts'], $id) ?? tables_call_bar($c, $userid, (int)$ir['level'], $coming));
            if ($why !== null) {
                return $why;
            }
        } elseif ((int)($me['paid'] ?? 0) > 0) {
            return 'You are sitting there. Get up from the table and your entry comes back.';
        }
        $db->run('INSERT INTO `v4_table_guests` (`game`, `userid`, `state`, `told`) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE `state` = VALUES(`state`), `told` = GREATEST(`told`, VALUES(`told`))', [$id, $userid, $yes ? 'yes' : 'no', $yes ? 1 : 0]);
        if ($yes && (int)($me['told'] ?? 0) === 0) {           // the host hears it once, however often they change their mind
            event_add((int)$c['host'], "<a href='viewuser.php?u={$userid}'>" . e($ir['username']) . "</a> is coming to <a href='cardroom.php?t=call'>your card game</a>.");
        }
        return null;
    });
}

/** The host calls it off, any time before the door opens. */
function tables_call_off(array $ir, int $id): ?string
{
    global $db;
    $userid = (int)$ir['userid'];
    return $db->transaction(function () use ($db, $ir, $userid, $id): ?string {
        backroom_lock($userid, (int)$ir['level']);
        $c = $db->row('SELECT * FROM `v4_table_calls` WHERE `id` = ? AND `host` = ? FOR UPDATE', [$id, $userid]);
        if ($c === null || $c['state'] !== 'open') {
            return $c !== null && $c['state'] === 'door' ? 'The door is open and people are on their way. It will be dealt without you if you do not come.' : 'There is no such game.';
        }
        tables_call_close($c, "<a href='viewuser.php?u={$userid}'>" . e($ir['username']) . '</a> has called off the card game ' . tables_call_when((int)$c['starts']) . '.', $userid);
        return null;
    });
}

/** There will be no game: tell those who were coming, but not $but. The call must be locked. */
function tables_call_close(array $c, string $text, int $but = 0): void
{
    global $db;
    $db->exec("UPDATE `v4_table_calls` SET `state` = 'off' WHERE `id` = ?", [(int)$c['id']]);
    foreach ($db->all("SELECT `userid` FROM `v4_table_guests` WHERE `game` = ? AND `state` = 'yes' ORDER BY `userid`", [(int)$c['id']]) as $g) {
        if ((int)$g['userid'] !== $but) {
            event_add((int)$g['userid'], $text);
        }
    }
}

/** Open the door to games whose hour is near, and tell those who said yes. From the one-minute jobs, and from the page. */
function tables_call_tick(?int $now = null): void
{
    global $db;
    $now ??= time();
    foreach ($db->all("SELECT `id` FROM `v4_table_calls` WHERE `state` = 'open' AND `starts` <= ? ORDER BY `starts` LIMIT 5", [$now + MCC_TABLE_CALL['door']]) as $r) {
        $db->transaction(function () use ($db, $r, $now): void {
            $c = $db->row("SELECT * FROM `v4_table_calls` WHERE `id` = ? AND `state` = 'open' FOR UPDATE", [(int)$r['id']]);
            if ($c === null) {
                return;
            }
            $host = (string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [(int)$c['host']], 'Somebody');
            if ((int)$c['starts'] < $now - MCC_TABLE_CALL['late']) {
                tables_call_close($c, 'The card rooms were shut at the hour ' . e($host) . ' had called a game for, so there was none. Nobody had paid.');
                return;
            }
            $at = max((int)$c['starts'], $now + 60);
            [$sb, $bb] = MCC_TABLE_LEVELS[0];
            $s = tables_blank($sb, $bb);
            $s['cup'] = ['kind' => 'call', 'cup' => tables_call_cup($at), 'game' => (int)$c['id'], 'host' => (int)$c['host'], 'title' => $host . (str_ends_with($host, 's') ? "'" : "'s") . ' game', 'fee' => (int)$c['fee'], 'solo' => 0, 'pot' => 0, 'pay' => [], 'out' => [], 'level' => 0];
            $table = tables_open('call', 'wait', $s, $s['cup']['cup'], $at * 1000);
            $db->exec("UPDATE `v4_table_calls` SET `state` = 'door', `starts` = ?, `table_id` = ? WHERE `id` = ?", [$at, $table, (int)$c['id']]);
            foreach ($db->all("SELECT `userid` FROM `v4_table_guests` WHERE `game` = ? AND `state` = 'yes' ORDER BY `userid`", [(int)$c['id']]) as $g) {
                event_add((int)$g['userid'], 'The door is open for ' . ((int)$g['userid'] === (int)$c['host'] ? 'your' : e($host) . '&#39;s') . ' card game. The first hand is dealt at ' . date('H:i', $at) . ", city time. <a href='cardroom.php?t=call'>Take your chair</a>");
            }
        });
    }
}

/** Sit down at a game whose door is open, and pay for the chair. ['table' => id] or ['why' => sentence]. */
function tables_call_sit(array $ir, int $id): array
{
    global $db;
    $userid = (int)$ir['userid'];
    $level = (int)$ir['level'];
    $table = (int)$db->value("SELECT `table_id` FROM `v4_table_calls` WHERE `id` = ? AND `state` = 'door'", [$id], 0);
    $why = $table === 0 ? 'The door is not open.' : tables_door($ir);
    if ($why !== null) {
        return ['why' => $why];
    }
    $got = tables_with($table, function (array &$t) use ($db, $ir, $userid, $level, $id): array {
        $p = backroom_lock($userid, $level);
        $c = $db->row('SELECT * FROM `v4_table_calls` WHERE `id` = ? FOR UPDATE', [$id]);
        if ($c === null) {
            return ['why' => 'The door is not open.'];              // it was called off while they waited for the table
        }
        $all = array_column($db->all('SELECT * FROM `v4_table_guests` WHERE `game` = ? FOR UPDATE', [$id]), null, 'userid');
        $me = $all[$userid] ?? null;
        if (!tables_call_may($c, $userid, (int)$ir['gang'], $me)) {
            return ['why' => 'You were not asked.'];
        }
        if (tables_chair_of($t['s'], $userid) >= 0) {
            return ['table' => $t['id']];                      // the same press again: it is their chair already
        }
        $now = tables_ms();
        if ($t['status'] !== 'wait' || $t['due'] <= $now) {
            return ['why' => 'They have started without you. You have paid nothing.'];
        }
        if (tables_seated($userid)) {
            return ['why' => 'You already have a chair. Get up from it first.'];
        }
        $why = tables_call_taken($userid, (int)$c['starts'], $id);
        $here = $levels = [];
        foreach (array_filter($t['s']['seats']) as $q) {
            $here[] = $q['id'];
            $levels[$q['id']] = $q['level'];
        }
        $kept = count(array_filter($all, fn (array $g): bool => $g['state'] === 'yes' && (int)$g['userid'] !== $userid && !in_array((int)$g['userid'], $here, true)));
        $free = array_keys($t['s']['seats'], null, true);
        if ($why === null && (!$free || (($me['state'] ?? '') !== 'yes' && $t['due'] - $now > MCC_TABLE_CALL['keep'] * 1000 && count($free) <= $kept))) {
            $why = $free ? 'The chairs that are left are kept for people who said yes. If they are not here two minutes before the deal, one is yours.' : 'Every chair is taken.';
        }
        $why ??= tables_call_bar($c, $userid, $level, $here) ?? tables_apart($userid, $here, $levels + [$userid => $level]) ?? backroom_stake($p, 'hold', (int)$c['fee'], (int)$c['fee']);
        if ($why !== null) {
            return ['why' => $why];
        }
        $db->run('INSERT INTO `v4_table_entries` (`cup`, `userid`, `tries`, `day`) VALUES (?, ?, 1, ?) ON DUPLICATE KEY UPDATE `tries` = `tries` + 1, `day` = VALUES(`day`)', [$t['cup'], $userid, $p['day']]);
        $db->insert('v4_table_chairs', ['userid' => $userid, 'spot' => 'cup', 'table_id' => $t['id'], 'day' => $p['day'], 'paid' => (int)$c['fee'], 'at' => time()]);
        $db->run("INSERT INTO `v4_table_guests` (`game`, `userid`, `state`, `told`, `paid`) VALUES (?, ?, 'yes', 1, ?) ON DUPLICATE KEY UPDATE `state` = 'yes', `paid` = VALUES(`paid`)", [$id, $userid, (int)$c['fee']]);
        $n = $free[random_int(0, count($free) - 1)];
        $t['s']['seats'][$n] = ['since' => time()] + tables_seat_for($userid, MCC_TABLE_CHIPS);
        tables_note($t, '', $t['s']['seats'][$n]['name'] . ' takes a chair.');
        return ['table' => $t['id']];
    });
    return is_array($got) ? $got : ['why' => $got];
}

/** The host need not wait for the hour once everybody who said yes is in a chair. */
function tables_call_deal(int $userid, int $id): ?string
{
    return tables_with($id, function (array &$t) use ($userid): ?string {
        global $db;
        if ($t['status'] !== 'wait' || $t['room'] !== 'call' || $t['s']['cup']['host'] !== $userid || tables_chair_of($t['s'], $userid) < 0) {
            return 'There is nothing to deal.';
        }
        $here = array_column(array_filter($t['s']['seats']), 'id');
        if (count($here) < 2) {
            return 'Wait for somebody to play with.';
        }
        $missing = array_diff(array_map('intval', array_column($db->all("SELECT `userid` FROM `v4_table_guests` WHERE `game` = ? AND `state` = 'yes'", [$t['s']['cup']['game']]), 'userid')), $here);
        if ($missing) {
            return e((string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [reset($missing)])) . ' said yes and is not here yet. The first hand is dealt on the hour you named.';
        }
        $t['due'] = min($t['due'], tables_ms());
        return null;
    });
}

/** An account is being deleted: nobody waits for them, and a game of theirs that has not opened its door is off. */
function tables_call_forget(int $userid): void
{
    global $db;
    foreach ($db->all("SELECT * FROM `v4_table_calls` WHERE `host` = ? AND `state` = 'open' FOR UPDATE", [$userid]) as $c) {
        tables_call_close($c, 'Whoever called the card game ' . tables_call_when((int)$c['starts']) . ' has left the city, so there is none. Nobody had paid.', $userid);
    }
    $db->exec("DELETE FROM `v4_table_guests` WHERE `userid` = ? AND `paid` = 0 AND `game` IN (SELECT `id` FROM `v4_table_calls` WHERE `state` IN ('open', 'door'))", [$userid]);
}

// ---- called from TablesCups.php ----------------------------------------------------------------------------------------

/** The hour has come. The table is locked. */
function tables_call_begin(array &$t): void
{
    global $db;
    $s = &$t['s'];
    $now = $t['now'];
    $game = $s['cup']['game'];
    $people = array_filter($s['seats']);
    $c = $db->row('SELECT * FROM `v4_table_calls` WHERE `id` = ?', [$game]);
    if (!$people) {
        $t['status'] = 'closed';
        $t['due'] = 0;
        $s['step']++;
        tables_call_close($c, 'Nobody came to ' . e($s['cup']['title']) . ', so it was not dealt. Nobody had paid.');
        return;
    }
    $fee = $s['cup']['fee'];
    if (count($people) === 1) {
        // nobody else came: the money goes back, and it is not their game for the day
        $id = reset($people)['id'];
        $chair = $db->row("SELECT * FROM `v4_table_chairs` WHERE `userid` = ? AND `spot` = 'cup' AND `table_id` = ?", [$id, $t['id']]);
        tables_pay($id, (int)$chair['paid'], 'Called game, entry given back', $chair['day']);
        $db->exec("UPDATE `v4_table_chairs` SET `paid` = 0 WHERE `userid` = ? AND `spot` = 'cup'", [$id]);
        $db->exec('UPDATE `v4_table_entries` SET `tries` = 0 WHERE `cup` = ? AND `userid` = ?', [$t['cup'], $id]);
        $db->exec('UPDATE `v4_table_guests` SET `paid` = 0, `place` = 1 WHERE `game` = ? AND `userid` = ?', [$game, $id]);
        $s['cup']['solo'] = 1;
        tables_note($t, '', 'Nobody else came. The entry goes back, and the regulars play for nothing.');
    } else {
        $s['cup']['pot'] = intdiv($fee * count($people) * (100 - MCC_TABLE_HOUSE), 100);
        $s['cup']['pay'] = count($people) === 2 ? [$s['cup']['pot']] : tables_shares($s['cup']['pot'], MCC_TABLE_CALL['pay']);
    }
    $db->exec("UPDATE `v4_table_calls` SET `state` = 'on', `people` = ?, `pot` = ? WHERE `id` = ?", [count($people), $s['cup']['pot'], $game]);
    tables_cup_fill($t, 0, intdiv($now, 1000));
    $t['status'] = 'open';
    $s['began'] = $now;
    $s['next'] = 'deal';
    tables_greet($t, reset($people)['id']);
    $t['due'] = $now + 3000;
}

/** Somebody is out. Places are counted among the players only: the last of them in has won. */
function tables_call_out(array &$t, int $n): void
{
    global $db;
    $s = &$t['s'];
    $p = $s['seats'][$n];
    $c = $s['cup'];
    $all = array_filter($s['seats']);
    $place = count($c['solo'] ? $all : array_filter($all, fn (array $q): bool => $q['k'] === 'u'));
    $s['seats'][$n] = null;
    $s['step']++;
    unset($t['x']['tilt'][$n]);
    if ($p['k'] === 'r') {
        return;
    }
    $prize = $c['pay'][$place - 1] ?? 0;
    $s['cup']['out'][] = [$p['name'], 'u', $p['id'], $place, $prize];
    if ($place > 1) {
        tables_note($t, '', "{$p['name']} is out." . ($c['solo'] ? '' : ($place === 2 ? ' That leaves one of you.' : ' That leaves ' . [3 => 'two', 4 => 'three', 5 => 'four', 6 => 'five'][$place] . ' of you.')));
    }
    $chair = $db->row("SELECT * FROM `v4_table_chairs` WHERE `userid` = ? AND `spot` = 'cup' AND `table_id` = ?", [$p['id'], $t['id']]);
    if ($chair === null || $db->exec("DELETE FROM `v4_table_chairs` WHERE `userid` = ? AND `spot` = 'cup' AND `table_id` = ?", [$p['id'], $t['id']]) !== 1 || $c['solo']) {
        return;
    }
    tables_pay($p['id'], $prize, 'Called game, ' . [1 => 'first', 'second', 'third', 'fourth', 'fifth', 'sixth'][$place], $chair['day']);
    $db->exec('UPDATE `v4_table_entries` SET `place` = ?, `prize` = `prize` + ? WHERE `cup` = ? AND `userid` = ?', [$place, $prize, $t['cup'], $p['id']]);
    $db->exec('UPDATE `v4_table_guests` SET `place` = ?, `prize` = ? WHERE `game` = ? AND `userid` = ?', [$place, $prize, $c['game'], $p['id']]);
}

/** Whether a called game is over: one player left, or, for somebody who came alone, them or the regulars gone. */
function tables_call_over(array $s): bool
{
    $left = array_filter($s['seats']);
    $people = count(array_filter($left, fn (array $p): bool => $p['k'] === 'u'));
    return $s['cup']['solo'] ? $people === 0 || count($left) === 1 : $people <= 1;
}

/** The last one in has it: pay them, write down whose money it was, put their name on the wall and tell the rest. */
function tables_call_end(array &$t): void
{
    global $db;
    $s = &$t['s'];
    $c = $s['cup'];
    foreach ($s['seats'] as $n => $p) {                        // the regulars get up first: they were only there for the company
        if ($p !== null && $p['k'] === 'r') {
            $s['seats'][$n] = null;
        }
    }
    $last = array_key_first(array_filter($s['seats']));
    if ($last !== null) {
        tables_call_out($t, $last);
    }
    $s['next'] = '';
    $s['street'] = 'idle';
    $s['turn'] = -1;
    $s['step']++;
    $t['status'] = 'closed';
    $t['due'] = 0;
    if ($c['solo']) {
        $db->exec("UPDATE `v4_table_calls` SET `state` = 'done' WHERE `id` = ?", [$c['game']]);
        return;
    }
    $who = $db->all('SELECT * FROM `v4_table_guests` WHERE `game` = ? AND `paid` > 0 ORDER BY `place`', [$c['game']]);
    $first = $who[0];
    $id = (int)$first['userid'];
    $db->exec("UPDATE `v4_table_calls` SET `state` = 'done', `winner` = ?, `won` = ? WHERE `id` = ?", [$id, (int)$first['prize'], $c['game']]);
    $up = array_filter(array_column(array_map(fn (array $g): array => ['id' => (int)$g['userid'], 'net' => (int)$g['prize'] - (int)$g['paid']], $who), 'net', 'id'), fn (int $x): bool => $x > 0);
    $down = array_sum(array_map(fn (array $g): int => max(0, (int)$g['paid'] - (int)$g['prize']), $who));
    foreach ($who as $g) {
        foreach ($up as $to => $net) {
            $lost = (int)$g['paid'] - (int)$g['prize'];
            if ($lost > 0) {
                tables_flow((int)$g['userid'], $to, intdiv($lost * $net, $down));
            }
        }
        if ((int)$g['userid'] !== $id) {
            event_add((int)$g['userid'], "<a href='viewuser.php?u={$id}'>" . e((string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$id], 'Somebody')) . "</a> won <a href='cardroom.php?table={$t['id']}'>" . e($c['title']) . '</a>, and ' . money_formatter($first['prize']) . " with it. <a href='cardroom.php?t=call'>Call the next one</a>");
        }
    }
    $title = $c['title'];
    tables_later(function () use ($db, $who, $id, $title): void {
        foreach ($who as $g) {
            tables_rep((int)$g['userid'], (int)$g['userid'] === $id ? 3 + count($who) : 1);
        }
        $db->exec('UPDATE `v4_table_people` SET `called` = `called` + 1 WHERE `userid` = ?', [$id]);
        if (count($who) > 2) {
            wire_post('money', $id, 'won ' . $title . ' at the card rooms, over ' . (count($who) - 1) . ' others');
        }
    });
}

// ---- showing -----------------------------------------------------------------------------------------------------------

/** The games a player can see that are still to come or being played, theirs first, each with 'guests' => [userid => row and name]. */
function tables_calls(int $userid, int $gang): array
{
    global $db;
    $list = array_column($db->all("SELECT `c`.*, COALESCE(`u`.`username`, 'Somebody') AS `username` FROM `v4_table_calls` AS `c` LEFT JOIN `users` AS `u` ON `u`.`userid` = `c`.`host` LEFT JOIN `v4_table_guests` AS `g` ON `g`.`game` = `c`.`id` AND `g`.`userid` = ?
        WHERE `c`.`state` IN ('open', 'door', 'on') AND (`g`.`state` IS NOT NULL OR `c`.`list` = 'open' OR (`c`.`list` = 'gang' AND ? > 0 AND `c`.`gang` = ?)) AND (`g`.`state` IS NULL OR `g`.`state` <> 'no' OR `c`.`list` <> 'asked')
        AND (`g`.`state` = 'yes' OR NOT EXISTS (SELECT 1 FROM `blacklist` WHERE (`bl_ADDER` = `c`.`host` AND `bl_ADDED` = ?) OR (`bl_ADDER` = ? AND `bl_ADDED` = `c`.`host`)))
        ORDER BY `c`.`host` = ? DESC, COALESCE(`g`.`state`, '') = 'yes' DESC, `c`.`starts`, `c`.`id` LIMIT 8", [$userid, $gang, $gang, $userid, $userid, $userid]), null, 'id');
    foreach ($list as &$c) {
        $c['guests'] = [];
    }
    unset($c);
    if ($list) {
        foreach ($db->all('SELECT `g`.*, `u`.`username` FROM `v4_table_guests` AS `g` INNER JOIN `users` AS `u` ON `u`.`userid` = `g`.`userid` WHERE `g`.`game` IN (' . implode(', ', array_fill(0, count($list), '?')) . ') ORDER BY `g`.`game`, `g`.`userid`', array_keys($list)) as $g) {
            $list[$g['game']]['guests'][(int)$g['userid']] = $g;
        }
    }
    return array_values($list);
}

/** One called game, as a table seen from above: who has said yes sits at it, and the hour is in the middle. $form makes a form from (do, inner, hidden, class). */
function tables_call_html(array $c, int $userid, int $level, callable $form): string
{
    $now = time();
    $starts = (int)$c['starts'];
    $me = $c['guests'][$userid] ?? null;
    $host = (int)$c['host'] === $userid;
    // whoever is in a chair first, then the caller, then the rest; once it is being played, only those who came
    $sat = fn (array $g): bool => (int)$g['paid'] > 0 || (int)$g['place'] > 0;
    $yes = array_values(array_filter($c['guests'], fn (array $g): bool => $g['state'] === 'yes' && ($c['state'] !== 'on' || $sat($g))));
    usort($yes, fn (array $a, array $b): int => [$sat($b), (int)$b['userid'] === (int)$c['host'], (int)$a['userid']] <=> [$sat($a), (int)$a['userid'] === (int)$c['host'], (int)$b['userid']]);
    $link = fn (array $g): string => "<a href='viewuser.php?u={$g['userid']}'>" . e($g['username']) . '</a>';
    $title = $host ? 'Your game' : e($c['username']) . '&#39;s game';
    $o = "<article class='cg s-{$c['state']}'><div class='cg-table'>";
    for ($n = 0; $n < MCC_TABLE_SEATS; $n++) {
        $g = $yes[$n] ?? null;
        $o .= $g === null ? "<span class='cg-chair c{$n}'><i></i><small>" . ($c['state'] === 'on' ? 'regular' : 'free') . '</small></span>'
            : "<span class='cg-chair c{$n} taken" . ((int)$g['paid'] > 0 ? ' in' : '') . "'>" . art_face_img((int)$g['userid'], 44) . '<small>' . ((int)$g['userid'] === $userid ? 'you' : e($g['username'])) . '</small></span>';
    }
    $o .= "<p class='cg-hour'><b data-when='{$starts}'>" . date('H:i', $starts) . '</b><small>' . ($c['state'] === 'on' ? 'being played' : explode(' at ', tables_call_when($starts, $now))[0] . ($starts - $now < 86400 ? ', in ' . city_clock($starts - $now, true) : '')) . "</small></p></div>
    <div class='cg-text'><h4>{$title}</h4><p><b class='cg-fee'>" . money_formatter($c['fee']) . '</b> to sit down. ' . ['asked' => 'By invitation.', 'gang' => 'For the gang.', 'open' => 'Anybody may come.'][$c['list']] . '</p>';
    $asked = array_filter($c['guests'], fn (array $g): bool => $g['state'] === 'asked' && (int)$g['userid'] !== $userid);
    $no = array_filter($c['guests'], fn (array $g): bool => $g['state'] === 'no' && (int)$g['userid'] !== $userid);
    if (($host || $me !== null) && ($asked || $no)) {
        $o .= "<p class='quiet'>" . ($asked ? 'Not answered: ' . implode(', ', array_map($link, $asked)) . '. ' : '') . ($no ? 'Not coming: ' . implode(', ', array_map($link, $no)) . '.' : '') . '</p>';
    }
    $id = ['game' => (int)$c['id']];
    $said = $me['state'] ?? '';
    $nay = $host || $said === 'no' ? '' : $form('no', "<button class='ghost'>" . ($said === 'yes' ? 'I cannot come after all' : 'Not this time') . '</button>', $id);
    if ($c['state'] === 'on') {
        return $o . "<p><a class='btn ghost' href='cardroom.php?table={$c['table_id']}'>" . ($me !== null && $sat($me) ? 'To the table' : 'Watch') . '</a></p></div></article>';
    }
    if ($c['state'] === 'door' && (int)($me['paid'] ?? 0) > 0) {
        $o .= "<p><a class='btn' href='cardroom.php?table={$c['table_id']}'>Back to your chair</a></p>";
    } elseif ((int)$c['fee'] > tables_call_most($level)) {
        $o .= "<p class='cr-no'>" . ui_icon('lock', 18) . 'That entry is for level ' . (int)ceil((int)$c['fee'] / MCC_TABLE_CALL['level']) . ' and up</p>' . $nay;
    } elseif ($c['state'] === 'door') {
        $o .= $form('chair', "<button class='big'>Take your chair, " . money_formatter($c['fee']) . '</button>' . ($said === 'yes' ? '' : '<small>Those who said yes have first call on the chairs until two minutes before.</small>'), $id, 'cg-go')
            . $nay;
    } elseif ($host) {
        $o .= "<div class='cg-row'>" . $form('off', "<button class='ghost'>Call it off</button>", $id) . '</div>';
    } elseif ($said === 'yes') {
        $o .= "<p class='cr-yes'>" . ui_icon('check', 20) . 'You said yes. You pay when you sit down.</p>' . $nay;
    } elseif (count($yes) >= MCC_TABLE_SEATS) {
        $o .= "<p class='cr-no'>All six chairs are spoken for</p>{$nay}";
    } else {
        $o .= "<div class='cg-row'>" . $form('yes', "<button class='big'>Keep me a chair</button>", $id) . ($said === 'no' ? "<p class='quiet'>You said no.</p>" : $nay) . '</div>';
    }
    return $o . '</div></article>';
}

/** The form for calling one. $was is what was typed the last time, if it was refused. */
function tables_call_form(array $ir, array $known, callable $form, array $was): string
{
    $most = tables_call_most((int)$ir['level']);
    $times = '';
    foreach (tables_call_times(time()) as $at => $words) {
        $times .= "<option value='{$at}'" . ($at === (int)($was['starts'] ?? 0) ? ' selected' : '') . ">{$words}</option>";
    }
    $pick = in_array((int)($was['fee'] ?? 0), MCC_TABLE_CALL['fees'], true) ? (int)$was['fee'] : max(array_filter(MCC_TABLE_CALL['fees'], fn (int $f): bool => $f <= max(100, min(500, $most))));
    $fees = $lists = $people = '';
    foreach (MCC_TABLE_CALL['fees'] as $f) {
        $fees .= "<label><input type='radio' name='fee' value='{$f}'" . ($f === $pick ? ' checked' : '') . ($f > $most ? ' disabled' : '') . ' /><span>' . money_formatter($f) . ($f > $most ? '<small>level ' . intdiv($f, MCC_TABLE_CALL['level']) . '</small>' : '') . '</span></label>';
    }
    $list = in_choice('list', array_keys(MCC_TABLE_CALL_LISTS), 'asked', $was);
    foreach (MCC_TABLE_CALL_LISTS as $k => $words) {
        if ($k !== 'gang' || (int)$ir['gang'] > 0) {
            $lists .= "<label><input type='radio' name='list' value='{$k}'" . ($k === $list ? ' checked' : '') . " /><span>{$words}</span></label>";
        }
    }
    foreach ($known as $u) {
        $id = (int)$u['userid'];
        $people .= "<label><input type='checkbox' name='ask{$id}' value='1'" . (isset($was["ask{$id}"]) ? ' checked' : '') . ' />' . art_face_img($id, 32) . '<span>' . e($u['username']) . ((int)$u['laston'] > time() - MCC_ONLINE_SECONDS ? '<small>here now</small>' : '') . '</span></label>';
    }
    return $form('call', "<div class='cc-when'><label for='cc-at'>When, by the city&#39;s clock</label><select id='cc-at' name='starts'>{$times}</select></div>
        <fieldset class='cc-pick'><legend>To sit down, each</legend>{$fees}</fieldset><fieldset class='cc-pick'><legend>Who may come</legend>{$lists}</fieldset>
        " . ($people !== '' ? "<fieldset class='cc-who'><legend>Ask them by name</legend>{$people}</fieldset>" : '') . "
        <div class='cc-when'><label for='cc-names'>" . ($people !== '' ? 'Somebody else' : 'Ask them by name') . "</label><input id='cc-names' type='text' name='names' maxlength='400' value='" . e(is_string($was['names'] ?? null) ? $was['names'] : '') . "' placeholder='Names, with commas between' autocomplete='off' /></div>
        <button class='big'>Call the game</button>", [], 'cc');
}

/** The brass plates on the wall: who won the last called games. */
function tables_call_wall(int $limit = 8): string
{
    global $db;
    $rows = $db->all("SELECT `c`.*, `h`.`username` AS `host_name`, `w`.`username` AS `winner_name` FROM `v4_table_calls` AS `c` INNER JOIN `users` AS `h` ON `h`.`userid` = `c`.`host` INNER JOIN `users` AS `w` ON `w`.`userid` = `c`.`winner`
        WHERE `c`.`state` = 'done' ORDER BY `c`.`starts` DESC, `c`.`id` DESC LIMIT " . $limit);
    $o = '';
    foreach ($rows as $c) {
        $own = (int)$c['winner'] === (int)$c['host'];
        $o .= "<li><a href='viewuser.php?u={$c['winner']}'>" . e($c['winner_name']) . '</a><span>' . ($own ? 'won their own game' : 'won ' . e($c['host_name']) . '&#39;s game') . ' over ' . ((int)$c['people'] - 1) . '</span><small>' . date('j F', (int)$c['starts']) . ', ' . money_formatter($c['won']) . '</small></li>';
    }
    return $o === '' ? '' : "<ol class='cg-plates'>{$o}</ol>";
}
