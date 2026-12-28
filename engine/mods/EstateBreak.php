<?php
declare(strict_types=1);

/**
 * LMCodes: breaking in. Three houses of the city's own a day, or another player's, if there is something in their vault.
 *
 * A job is one row of v4_breakins, and the night itself is its `scene`. It goes: look the place over (case), pick a way in
 * (way), whoever is up (event), the dial and then the shelves (vault), and, if the house wakes, out of it (run). One number runs
 * through all of it: how awake the house is. At 100 somebody has sent for the police. Every button carries the step it was drawn
 * at, so a button pressed twice is pressed once.
 *
 * WHO CAN BE BROKEN INTO: somebody with a vault and MCC_BREAK_WORTH percent of a day in it, in the same city, of
 * MCC_BREAK_LEVEL or more, not new, seen in the last few days, not staff, not a good deal lower than the burglar, and no friend
 * by address, device or household (nw_strangers()). A player who keeps no vault, or keeps it empty, is never on the list.
 *
 * WHAT THEY CAN LOSE: at most MCC_BREAK_SHARE percent of what is in the vault, half that with a panic room, and never more than
 * MCC_BREAK_DAYS percent of an ordinary day at the lower of the two levels. Nothing else in the house is ever touched, and the
 * wall safe is never found. After that nobody comes for MCC_BREAK_QUIET, or for a day if they got nothing.
 *
 * AND THEN: the owner is told at once, and shown what was left behind. Three questions can be asked about it; with enough they
 * have a name. The money cannot be spent for a day (hot), and an owner who puts the burglar in hospital in that time has it back,
 * all of it. A burglar who gets away with it is left with MCC_BREAK_FENCE percent. So what is taken is $1 lost for $0.80 won.
 *
 * MONEY: a city house pays MCC_BREAK_CITY percent of an ordinary day, one in MCC_BREAK_REST. By simulation (tools/dev/break_sim.php)
 * somebody who looks first and leaves in time clears about 4% of a day. It has its line in tools/dev/income.php.
 */
const MCC_BREAK_LEVEL = 12;
const MCC_BREAK_NEW_DAYS = 7;
const MCC_BREAK_AWAY = 4 * 86400;
const MCC_BREAK_BELOW = 60;                // percent of the burglar's level that an owner must have
const MCC_BREAK_WORTH = 25;                // percent of a day that has to be in the vault
const MCC_BREAK_SHARE = 6;                 // percent of what is in the vault
const MCC_BREAK_DAYS = 100;                // percent of an ordinary day
const MCC_BREAK_CITY = [3, 5, 8];          // percent of an ordinary day, by how hard the house is
const MCC_BREAK_REST = 20 * 3600;          // between two jobs
const MCC_BREAK_REST_PLAYER = 44 * 3600;   // and between two at players' houses
const MCC_BREAK_SAME = 14 * 86400;         // the same house again, for the same burglar
const MCC_BREAK_QUIET = 5 * 86400;
const MCC_BREAK_QUIET_FAIL = 86400;
const MCC_BREAK_IDLE = 1800;               // a burglar who does nothing for this long has gone home
const MCC_BREAK_HOT = 86400;
const MCC_BREAK_FENCE = 80;
const MCC_BREAK_ENERGY = 20;               // percent of the bar, to go in
const MCC_BREAK_LOOK = 4;                  // and for each look at the place
const MCC_BREAK_ASK = 6;                   // and for each question the owner asks
const MCC_BREAK_NAME = 75;                 // traces that make a name
const MCC_BREAK_SHELF = [35, 60, 80, 92, 100];      // percent of what there is to have, by minutes with the door open
const MCC_BREAK_LOOKS = ['street' => ['Watch from across the street', 'Lamps, cameras, the dog.', ['lights', 'camera', 'dog']], 'bell' => ['Ring the bell and ask for somebody else', 'The locks, and who opens.', ['locks', 'guards']],
    'paper' => ['Buy the plumber a drink', 'What is in the cellar, and what is wired to it.', ['alarm', 'vault', 'panic']]];
/** Ways in: name, line, the stat it asks for, what stands against it mostly and besides, and how that is said. */
const MCC_BREAK_WAYS = [
    'door' => ['The front door', 'Two picks and a steady wrist.', 'labour', ['locks', 18], ['door', 3], 'patience'],
    'window' => ['A back window', 'Over the bins, and up.', 'strength', ['dog', 17], ['lights', 7], 'a strong pair of arms'],
    'roof' => ['Over the roofs', 'Four houses along, then the skylight.', 'agility', ['alarm', 18], ['lights', 5], 'good balance'],
    'guise' => ['The man about the gas', 'A cap, a bag, a form in triplicate.', 'IQ', ['guards', 10], ['camera', 7], 'a straight face'],
];
/** Whoever is up: what happens, and what can be done about it: [button, line]. */
const MCC_BREAK_EVENTS = [
    'dog' => ['Something is breathing, low down, on the other side of the door.', ['wait' => ['Stand quite still', 'It costs time. Time is noise.'], 'quick' => ['Go past it', 'If you are quick.'], 'deal' => ['Give it your supper', 'Most of them can be talked to.']]],
    'guard' => ['There is a light on the stairs, and it is coming down.', ['wait' => ['Behind the curtain', 'It costs time. Time is noise.'], 'quick' => ['Across the hall behind them', 'If you are quick.'], 'deal' => ['Put them down', 'It is quieter than you would think, if you are strong enough. If you are not, that is that.']]],
    'sleeper' => ['Somebody says a name that is not yours, from the top of the stairs.', ['wait' => ['Say nothing', 'It costs time. Time is noise.'], 'quick' => ['Into the pantry', 'If you are quick.'], 'deal' => ['Say you could not sleep either', 'It has worked before.']]],
    'clock' => ['The clock in the hall takes a breath and starts to strike. It is a loud one.', ['wait' => ['Let it finish', 'It costs time. Time is noise.'], 'quick' => ['Move while it strikes', 'If you are quick.'], 'deal' => ['Stop the pendulum', 'And hope nobody lies awake counting.']]],
];
const MCC_BREAK_HOMES = ['The dentist is at a conference.', 'The family is at the sea until Monday.', 'A widow, deaf in one ear and careful of the other.', 'He plays cards on this night, every week.', 'They are asleep. They are always asleep.', 'An importer. Nobody has asked of what.', 'The judge dines out.', 'Two brothers who do not speak, on two floors.'];

// ---- what there is to break into

/** Tonight's three of the city's own: ['mark', 'name' of the house, 'who', 'def' => [...], 'grade' 0 to 2]. */
function break_city(int $userid, int $level, ?string $day = null): array
{
    $day ??= date('Ymd');
    $names = ['Bedsit by the Gasworks', 'Railway Flat', 'Terraced House', 'Converted Lifeboat', 'Town House in Vesper', 'Canal Lock House', 'Villa With a Wall', 'Deconsecrated Chapel', 'Observatory on the Hill', 'Sanatorium East Wing', 'Embassy of a Country That Moved'];
    $start = motors_random("break|{$userid}|{$day}")(0, 7);
    $out = [];
    for ($g = 0; $g < 3; $g++) {
        $r = motors_random("break|{$userid}|{$day}|{$g}");
        $def = [];
        foreach (['locks', 'alarm', 'camera', 'dog', 'lights'] as $k) {
            $def[$k] = min(3, max(0, $g + $r(-1, 1)));
        }
        $def += ['panic' => 0, 'door' => 0, 'vault' => $g + 1, 'guards' => $g > 0 && $r(0, 2) < $g ? [['id' => 0, 'name' => ['Old Pettibone', 'Mr. Sallow', 'a retired sergeant', 'the porter'][$r(0, 3)], 'grade' => $g + $r(0, 1)]] : []];
        $out[] = ['mark' => "{$day}-{$g}", 'name' => $names[$g * 3 + $r(0, 4)], 'who' => MCC_BREAK_HOMES[($start + $g * 3) % 8], 'def' => $def, 'grade' => $g];
    }
    return $out;
}

/** The most that could ever leave a vault with $cash in it, for these two levels. */
function break_most(int $cash, int $mine, int $theirs, bool $panic): int
{
    return (int)min($cash * MCC_BREAK_SHARE / ($panic ? 200 : 100), ordinary_day(max(1, min($mine, $theirs))) * MCC_BREAK_DAYS / 100);
}

/** What has to be in somebody's vault before anybody comes for it. */
function break_worth(int $level): int
{
    return (int)round(ordinary_day($level) * MCC_BREAK_WORTH / 100);
}

/** The part of "who can be broken into" that one row of a player and their house can answer. For WHERE, with break_reach_with(). */
const MCC_BREAK_REACH = '`u`.`user_level` = 1 AND `u`.`level` >= ? AND `u`.`level` >= ? AND `u`.`signedup` < ? AND `u`.`laston` > ? AND `u`.`location` = ? AND `e`.`vault` > 0 AND `e`.`quiet_until` < ?';

function break_reach_with(array $me, int $now): array
{
    return [MCC_BREAK_LEVEL, (int)ceil((int)$me['level'] * MCC_BREAK_BELOW / 100), $now - MCC_BREAK_NEW_DAYS * 86400, $now - MCC_BREAK_AWAY, (int)$me['location'], $now];
}

/** Players' houses worth a look from this city today: rows of userid, username, level, maxwill, house. Two queries. */
function break_players(array $me, ?int $now = null): array
{
    global $db;
    $now ??= time();
    $rows = $db->all('SELECT `u`.`userid`, `u`.`username`, `u`.`level`, `e`.`cash`, (SELECT `hNAME` FROM `houses` WHERE `hWILL` = COALESCE(`s`.`own_will`, `u`.`maxwill`) LIMIT 1) AS `house` FROM `v4_estate` AS `e` INNER JOIN `users` AS `u` ON `u`.`userid` = `e`.`userid`
        LEFT JOIN `v3_spouses` AS `s` ON `s`.`userid` = `u`.`userid` WHERE `e`.`cash` > 0 AND ' . MCC_BREAK_REACH . ' AND `u`.`userid` <> ? AND (`s`.`spouse` IS NULL OR `s`.`spouse` <> ?) AND NOT EXISTS (SELECT 1 FROM `v4_breakins` AS `b` WHERE `b`.`burglar` = ? AND `b`.`owner` = `u`.`userid` AND `b`.`at` > ?)
        ORDER BY CRC32(CONCAT(?, `u`.`userid`)) LIMIT 12', [...break_reach_with($me, $now), (int)$me['userid'], (int)$me['userid'], (int)$me['userid'], $now - MCC_BREAK_SAME, date('Ymd', $now) . $me['userid']]);
    return array_slice(array_values(array_filter($rows, fn (array $r): bool => (int)$r['cash'] >= break_worth((int)$r['level']))), 0, 4);
}

/** Seconds until the next job, and until the next one at a player's house. */
function break_rest(int $userid, ?int $now = null): array
{
    global $db;
    $now ??= time();
    $r = $db->row("SELECT MAX(`at`) AS `any`, MAX(IF(`owner` > 0, `at`, 0)) AS `player` FROM `v4_breakins` WHERE `burglar` = ? AND `at` > ? AND `state` NOT IN ('case', 'off')", [$userid, $now - MCC_BREAK_REST_PLAYER]);
    return [max(0, (int)$r['any'] + MCC_BREAK_REST - $now), max(0, (int)$r['any'] + MCC_BREAK_REST - $now, (int)$r['player'] + MCC_BREAK_REST_PLAYER - $now)];
}

// ---- a job

function break_read(?array $j): ?array
{
    if ($j === null) {
        return null;
    }
    foreach (['id', 'burglar', 'owner', 'at', 'ended', 'take', 'traces', 'asked'] as $k) {
        $j[$k] = (int)$j[$k];
    }
    $j['scene'] = json_decode((string)$j['scene'], true) ?: [];
    return $j;
}

/** The job somebody is on now, or null. One they have left alone too long is over. */
function break_open(int $userid, ?int $now = null): ?array
{
    global $db;
    $now ??= time();
    $j = break_read($db->row("SELECT * FROM `v4_breakins` WHERE `burglar` = ? AND `state` IN ('case', 'in') ORDER BY `id` DESC LIMIT 1", [$userid]));
    if ($j !== null && $j['scene']['last'] < $now - MCC_BREAK_IDLE) {
        break_step($userid, $j['id'], $j['scene']['step'], fn (array &$x, array $me): ?string => break_end($x, 'away'));
        return null;
    }
    return $j;
}

/** One of a burglar's jobs, or one done to them. */
function break_get(int $id, string $as, int $userid): ?array
{
    global $db;
    return break_read($db->row('SELECT * FROM `v4_breakins` WHERE `id` = ? AND `' . ($as === 'owner' ? 'owner' : 'burglar') . '` = ?', [$id, $userid]));
}

/** Start looking a place over: $owner is a player, or 0 and $slot one of tonight's three. The id of the job, or why not. */
function break_start(int $userid, int $owner, int $slot, ?int $now = null): int|string
{
    global $db;
    $now ??= time();
    if (break_open($userid, $now) !== null) {
        return 'One house at a time.';
    }
    [$rest, $rest_player] = break_rest($userid, $now);
    if (($owner > 0 ? $rest_player : $rest) > 0) {
        return 'Let the street forget your face first. Try again in ' . time_left($owner > 0 ? $rest_player : $rest) . '.';
    }
    if (rock_safe($owner)) {
        return rock_no($userid);
    }
    if ($owner > 0 && (!nw_strangers($userid, $owner) || $db->value('SELECT 1 FROM `v3_spouses` WHERE `userid` = ? AND `spouse` = ?', [$userid, $owner]) !== null)) {
        return 'You two are too close for that. Pick a stranger.';
    }
    $got = 'The street is full of people. Leave it.';
    $guards = $owner > 0 ? array_values(array_filter(estate_guards($owner), fn (array $g): bool => (bool)$g['awake'])) : [];
    $db->attempt(function () use ($db, $userid, $owner, $slot, $now, $guards, &$got): bool {
        $me = $db->row('SELECT `userid`, `level`, `location`, `jail`, `hospital` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        if ((int)$me['level'] < MCC_BREAK_LEVEL) {
            $got = 'Come back at level ' . MCC_BREAK_LEVEL . '. They would hear you from the corner.';
            return false;
        }
        if ((int)$me['jail'] > 0 || (int)$me['hospital'] > 0 || $db->value("SELECT 1 FROM `v4_breakins` WHERE `burglar` = ? AND `state` IN ('case', 'in') LIMIT 1", [$userid]) !== null) {
            return false;
        }
        if ($owner > 0) {
            // the house is locked, not its owner: a burglar holds their own row already, and two rows of players are never taken out of order
            $e = $db->row('SELECT * FROM `v4_estate` WHERE `userid` = ? FOR UPDATE', [$owner]);
            $u = $e === null ? null : $db->row('SELECT `u`.`userid`, `u`.`username`, `u`.`level`, COALESCE(`s`.`own_will`, `u`.`maxwill`) AS `will` FROM `users` AS `u` INNER JOIN `v4_estate` AS `e` ON `e`.`userid` = `u`.`userid` LEFT JOIN `v3_spouses` AS `s` ON `s`.`userid` = `u`.`userid`
                WHERE `u`.`userid` = ? AND ' . MCC_BREAK_REACH, [$owner, ...break_reach_with($me, $now)]);
            if ($owner === $userid || $u === null || (int)$e['quiet_until'] >= $now || (int)$e['cash'] < break_worth((int)$u['level']) || nw_staff($owner)) {
                $got = 'There is nothing in that house for you now.';
                return false;
            }
            if ($db->value("SELECT 1 FROM `v4_breakins` WHERE `owner` = ? AND ((`state` IN ('case', 'in') AND `at` > ?) OR (`burglar` = ? AND `at` > ?)) LIMIT 1 FOR UPDATE", [$owner, $now - 2 * MCC_BREAK_IDLE, $userid, $now - MCC_BREAK_SAME]) !== null) {
                $got = 'Somebody else is standing across the street already. Leave it for tonight.';
                return false;
            }
            $def = array_map('intval', array_intersect_key($e, array_flip(['locks', 'alarm', 'camera', 'dog', 'lights', 'panic', 'vault'])));
            $def['door'] = (int)$db->value("SELECT `level` FROM `v4_home_fittings` WHERE `userid` = ? AND `kind` = 'door' AND `room` IS NOT NULL", [$owner]);
            $def['guards'] = array_map(fn (array $g): array => ['id' => (int)$g['id'], 'name' => mb_convert_encoding((string)$g['name'], 'UTF-8', 'ISO-8859-1'), 'grade' => (int)$g['grade']], $guards);
            $x = ['name' => (string)$db->value('SELECT `hNAME` FROM `houses` WHERE `hWILL` = ? LIMIT 1', [(int)$u['will']], 'House'), 'who' => '', 'level' => (int)$u['level'], 'def' => $def, 'grade' => 0];
        } else {
            $c = break_city($userid, (int)$me['level'], date('Ymd', $now))[$slot] ?? null;
            if ($c === null) {
                return false;
            }
            $x = ['name' => $c['name'], 'who' => $c['who'], 'level' => (int)$me['level'], 'def' => $c['def'], 'grade' => $c['grade']];
        }
        $x['name'] = mb_convert_encoding($x['name'], 'UTF-8', 'ISO-8859-1');
        $x += ['stage' => 'case', 'seen' => school_knows($userid, 'locks') ? ['locks'] : [], 'looked' => [], 'alert' => 0, 'traces' => 8, 'way' => '', 'tried' => [], 'events' => [], 'dial' => 0, 'mins' => 0, 'hurt' => [], 'kept' => 100, 'step' => 0, 'last' => $now, 'log' => []];
        $got = $db->insert('v4_breakins', ['burglar' => $userid, 'owner' => $owner, 'state' => 'case', 'scene' => json_encode($x), 'at' => $now]);
        return true;
    });
    return $got;
}

/**
 * One press of a button, with the burglar and the job locked. $work gets the scene to change, and the burglar's row with their
 * stats; it returns null, or why nothing happened. It ends the job by calling break_end(). Returns the same.
 */
function break_step(int $userid, int $id, int $step, callable $work, ?int $now = null): ?string
{
    global $db;
    $now ??= time();
    $why = null;
    $after = [];
    $db->attempt(function () use ($db, $userid, $id, $step, $work, $now, &$why, &$after): bool {
        $after = [];
        $owner = (int)$db->value('SELECT `owner` FROM `v4_breakins` WHERE `id` = ?', [$id]);
        gang_lock('SELECT `userid` FROM `users` WHERE `userid` IN (%s) ORDER BY `userid` FOR UPDATE', 'userid', array_values(array_filter([$userid, $owner])));
        $me = $db->row('SELECT `u`.`userid`, `u`.`username`, `u`.`level`, `u`.`energy`, `u`.`maxenergy`, `u`.`money`, `s`.`strength`, `s`.`agility`, `s`.`guard`, `s`.`labour`, `s`.`IQ` FROM `users` AS `u` INNER JOIN `userstats` AS `s` ON `s`.`userid` = `u`.`userid` WHERE `u`.`userid` = ?', [$userid]);
        $j = break_read($db->row('SELECT * FROM `v4_breakins` WHERE `id` = ? AND `burglar` = ? FOR UPDATE', [$id, $userid]));
        if ($me === null || $j === null || !in_array($j['state'], ['case', 'in'], true) || $j['scene']['step'] !== $step) {
            $why = 'That moment has passed.';
            return false;
        }
        $x = $j['scene'];
        $why = $work($x, $me);
        if ($why !== null) {
            return false;
        }
        $x['step']++;
        $x['last'] = $now;
        $x['log'] = array_slice($x['log'], -14);
        $j['state'] = $x['stage'] === 'case' ? 'case' : 'in';
        if (isset($x['end'])) {
            $after = break_settle($j, $x, $me, $now);
        }
        $db->exec('UPDATE `v4_breakins` SET `scene` = ?, `state` = ?, `ended` = ?, `take` = ?, `traces` = ? WHERE `id` = ?', [json_encode($x), $j['state'], isset($x['end']) ? $now : 0, $j['take'], min(100, (int)$x['traces']), $id]);
        return true;
    });
    if ($why === null) {
        foreach ($after as $do) {                  // what other parts of the game do about it, once the rows are free
            $do();
        }
    }
    return $why;
}

/** Mark the night as over: 'done', 'away' (gone home with nothing), 'seen' (driven off) or 'jail'. */
function break_end(array &$x, string $how): ?string
{
    $x['end'] = $how;
    return null;
}

/** Pay, lose, and tell. Runs inside the job's transaction; returns what is to be done after it. */
function break_settle(array &$j, array &$x, array $me, int $now): array
{
    global $db;
    [$id, $userid, $owner, $how] = [$j['id'], $j['burglar'], $j['owner'], $x['end']];
    $was_in = $x['stage'] !== 'case';
    $j['state'] = $was_in ? $how : 'off';
    $after = [];
    $part = $how === 'done' ? break_part($x) : 0;
    if ($part > 0 && $owner === 0) {
        $j['take'] = (int)round(ordinary_day((int)$me['level']) * MCC_BREAK_CITY[$x['grade']] / 100 * $part / 100 / 10) * 10;
        wallet_give($userid, 'money', $j['take']);
    } elseif ($part > 0) {
        $e = estate_of($owner, true);
        $j['take'] = (int)floor(break_most($e['cash'], (int)$me['level'], $x['level'], $x['def']['panic'] > 0) * $part / 100);
        if ($j['take'] > 0) {
            $db->exec('UPDATE `v4_estate` SET `cash` = `cash` - ? WHERE `userid` = ? AND `cash` >= ?', [$j['take'], $owner, $j['take']]);
            $j['state'] = 'hot';
        }
    }
    $x['part'] = $part;
    if ($how === 'jail') {
        $minutes = arrest_first($userid, 15 + intdiv((int)$me['level'], 4));
        $x['minutes'] = $minutes;
        $db->exec("UPDATE `users` SET `jail` = GREATEST(`jail`, ?), `jail_reason` = 'Found in somebody else\\'s house' WHERE `userid` = ?", [$minutes, $userid]);
        $x['traces'] = 100;
    }
    if ($was_in) {
        $after[] = fn () => heat_add($userid, $how === 'jail' ? 4 : 7, 'broke into a house');
    }
    if ($owner > 0 && $was_in) {
        $won = $j['take'] > 0;
        $db->run('UPDATE `v4_estate` SET `quiet_until` = GREATEST(`quiet_until`, ?) WHERE `userid` = ?', [$now + ($won ? MCC_BREAK_QUIET : MCC_BREAK_QUIET_FAIL), $owner]);
        $see = " <a href='breakin.php?r={$id}'>See what they left behind</a>";
        event_add($owner, $won ? 'Somebody was in your house. ' . money_formatter($j['take']) . " is gone from the vault, and nothing else.{$see}"
            : ($how === 'jail' ? "Somebody broke into your house, and the police have them: <a href='viewuser.php?u={$userid}'>" . e((string)$me['username']) . "</a>. Nothing is missing.{$see}" : "Somebody was in your house, and left without anything.{$see}"));
        if ($x['def']['guards'] && function_exists('minders_house_hit')) {
            $ids = array_column($x['def']['guards'], 'id');
            $after[] = fn () => minders_house_hit($owner, $ids, !$won);
        }
    }
    return $after;
}

/** The part of what there was to have that they are carrying, in percent. */
function break_part(array $x): int
{
    return $x['mins'] < 1 ? 0 : intdiv(MCC_BREAK_SHELF[min($x['mins'], count(MCC_BREAK_SHELF)) - 1] * $x['kept'], 100);
}

// ---- the odds. What the page says and what happens are the same numbers

/** How much a stat is the burglar's strong side: -12 to 14 points. It is the share it has of all five, so it is as true at level 10 as at 90. */
function break_suits(array $me, string $stat): int
{
    $all = (float)$me['strength'] + (float)$me['agility'] + (float)$me['guard'] + (float)$me['labour'] + (float)$me['IQ'];
    return $all <= 0 ? 0 : (int)max(-12, min(14, round(((float)$me[$stat] * 5 / $all - 1) * 16)));
}

/** Points for being the more experienced of the two. */
function break_edge(array $x, array $me): int
{
    return (int)max(-8, min(8, intdiv((int)$me['level'] - $x['level'], 3)));
}

function break_grade(array $def, string $k): int
{
    return $k === 'guards' ? ($def['guards'] ? max(array_column($def['guards'], 'grade')) : 0) : (int)$def[$k];
}

function break_way_odds(array $x, array $me, string $way): int
{
    [, , $stat, [$first, $a], [$second, $b]] = MCC_BREAK_WAYS[$way];
    return (int)max(8, min(95, 90 - $a * break_grade($x['def'], $first) - $b * break_grade($x['def'], $second) + break_suits($me, $stat) + break_edge($x, $me)));
}

/** Whether they have seen everything a way in depends on. */
function break_way_known(array $x, string $way): bool
{
    [, , , [$first], [$second]] = MCC_BREAK_WAYS[$way];
    return in_array($first, $x['seen'], true) && ($second === 'door' ? in_array('locks', $x['seen'], true) : in_array($second, $x['seen'], true));
}

function break_event_odds(array $x, array $me, string $event, string $do): int
{
    if ($do === 'wait') {
        return 100;
    }
    $lvl = $event === 'dog' ? $x['def']['dog'] : ($event === 'guard' ? break_grade($x['def'], 'guards') : 1);
    return (int)max(8, min(95, $do === 'quick' ? 78 - 8 * $lvl + break_suits($me, 'agility') + break_edge($x, $me) : match ($event) {
        'dog' => 90 - 10 * $lvl, 'guard' => 82 - 12 * $lvl + 2 * break_suits($me, 'strength') + break_edge($x, $me), default => 66 + 2 * break_suits($me, 'IQ')
    }));
}

/** How much more awake the house is after a minute at the vault, before chance has its say. */
function break_minute(array $x): int
{
    return 6 + 4 * $x['def']['alarm'] + 3 * $x['mins'] + (count($x['hurt']) < count($x['def']['guards']) ? 4 : 0);
}

function break_run_odds(array $x, array $me, string $do): int
{
    $o = ['drop' => 86, 'half' => 66, 'bag' => 46][$do] + break_suits($me, 'agility') + break_edge($x, $me) - 3 * $x['def']['lights'] - 2 * $x['def']['camera'];
    return (int)max(10, min(95, $o));
}

// ---- the night. Each of these is one button: $x is the scene, $pay(percent) takes energy and says whether there was enough. None of them
// touches the database, which is how tools/dev/break_sim.php can play ten thousand nights

/** Press a button: $do is look, in, event, vault or run, and $what which one. Null, or why nothing happened. */
function break_press(int $userid, int $id, int $step, string $do, string $what): ?string
{
    if (!in_array($do, ['look', 'in', 'event', 'vault', 'run'], true)) {
        return 'That moment has passed.';
    }
    return break_step($userid, $id, $step, fn (array &$x, array $me): ?string => ('break_' . $do)($x, $me, $what, fn (int $percent): bool => break_energy($me, $percent)));
}

function break_energy(array $me, int $percent): bool
{
    global $db;
    $cost = max(1, (int)ceil((int)$me['maxenergy'] * $percent / 100));
    return $db->exec('UPDATE `users` SET `energy` = `energy` - ? WHERE `userid` = ? AND `energy` >= ?', [$cost, (int)$me['userid'], $cost]) === 1;
}

/** The house hears something. At 100 it is time to run. */
function break_noise(array &$x, int $n): void
{
    $x['alert'] = min(100, $x['alert'] + max(0, $n + random_int(-3, 3)));
    if ($x['alert'] >= 100) {
        $x['stage'] = 'run';
        $x['log'][] = ['lose', $x['def']['alarm'] > 1 ? 'A bell, a long way off, where the police are. Then a whistle, much nearer.' : 'Every window in the house is lit. Somebody is shouting for the police out of one of them.'];
    }
}

function break_look(array &$x, array $me, string $look, callable $pay): ?string
{
    if ($x['stage'] !== 'case' || !isset(MCC_BREAK_LOOKS[$look]) || in_array($look, $x['looked'], true)) {
        return 'You have done that.';
    }
    if (!$pay(MCC_BREAK_LOOK)) {
        return 'You are too tired to stand about in the cold.';
    }
    $x['looked'][] = $look;
    $x['seen'] = array_values(array_unique([...$x['seen'], ...MCC_BREAK_LOOKS[$look][2]]));
    if (random_int(1, 100) <= 18) {
        $x['alert'] += 8;
        $x['traces'] += 6;
        $x['log'][] = ['info', 'A curtain moved. Somebody will remember a stranger.'];
    } else {
        $x['log'][] = ['win', ['street' => 'An hour in a doorway. Nobody looks at doorways.', 'bell' => 'Nobody called Marguerite lives here. You said you were sorry to have troubled them.', 'paper' => 'He had three, and drew you the cellar on a mat.'][$look]];
    }
    return null;
}

function break_in(array &$x, array $me, string $way, callable $pay): ?string
{
    if (!in_array($x['stage'], ['case', 'way'], true) || !isset(MCC_BREAK_WAYS[$way]) || in_array($way, $x['tried'], true)) {
        return 'Not that way.';
    }
    if ($x['stage'] === 'case' && !$pay(MCC_BREAK_ENERGY)) {
        return 'You have not the energy for a night like that. It takes ' . MCC_BREAK_ENERGY . '% of the bar.';
    }
    $x['stage'] = 'way';
    $x['tried'][] = $way;
    $cam = $x['def']['camera'];
    $x['traces'] += in_array($way, ['door', 'guise'], true) ? 15 * $cam : 7 * $cam;
    if (random_int(1, 100) > break_way_odds($x, $me, $way)) {
        $x['traces'] += 9;
        $x['log'][] = ['lose', ['door' => 'The second lock is not like the first. A pick breaks off in it.', 'window' => 'Something growls, and a dustbin goes over, and goes on going over.', 'roof' => 'A slate goes. You listen to it all the way down.', 'guise' => 'They would like to see the form. They would like to telephone about the form.'][$way]];
        break_noise($x, 30);
        if ($x['stage'] === 'way' && count($x['tried']) === count(MCC_BREAK_WAYS)) {
            break_end($x, 'seen');
        }
        return null;
    }
    $x['way'] = $way;
    $x['log'][] = ['win', ['door' => 'It opens as if it had been waiting for you.', 'window' => 'In over the sink, and not one cup.', 'roof' => 'The skylight, the attic, somebody\'s old rocking horse.', 'guise' => 'They show you down themselves, and leave you to it.'][$way]];
    $up = array_values(array_filter([$x['def']['guards'] ? 'guard' : '', $x['def']['dog'] > 0 && $way !== 'window' ? 'dog' : '']));
    $x['events'] = $up ?: [['sleeper', 'clock'][random_int(0, 1)]];
    $x['stage'] = 'event';
    return null;
}

function break_event(array &$x, array $me, string $do, callable $pay): ?string
{
    $event = $x['events'][0] ?? '';
    if ($x['stage'] !== 'event' || !isset(MCC_BREAK_EVENTS[$event][1][$do])) {
        return 'That moment has passed.';
    }
    $good = random_int(1, 100) <= break_event_odds($x, $me, $event, $do);
    array_shift($x['events']);
    $x['stage'] = $x['events'] ? 'event' : 'vault';
    $guard = $x['def']['guards'][0]['name'] ?? '';
    if ($do === 'wait') {
        $x['log'][] = ['info', 'Four minutes, by the clock in the hall. You have never listened to a clock like that.'];
        break_noise($x, 14);
    } elseif ($good) {
        $x['log'][] = ['win', $do === 'quick' ? 'Past, and nobody turned round.' : ['dog' => 'It takes the sandwich out of your hand like a lady, and shows you where the cellar is.', 'guard' => "{$guard} sits down on the stairs, and then lies down on them.", 'sleeper' => 'They say it is the cheese. They go back to bed.', 'clock' => 'Silence. It has never been so quiet in here.'][$event]];
        if ($event === 'guard' && $do === 'deal') {
            $x['hurt'][] = $x['def']['guards'][0]['id'];
            $x['traces'] += 10;
        }
        break_noise($x, 3);
    } else {
        $x['traces'] += 9;
        if ($event === 'guard' && $do === 'deal') {
            $x['log'][] = ['lose', "{$guard} has done this before, and is sitting on you when the police come."];
            return break_end($x, 'jail');
        }
        $x['log'][] = ['lose', ['dog' => 'It does not want your supper. It wants your trousers.', 'guard' => 'The lamp swings round. "Who is that?" You do not say.', 'sleeper' => 'A pause. Then somebody lights a lamp, in no hurry, to have a look at you.', 'clock' => 'It strikes thirteen. Nobody sleeps through thirteen.'][$event]];
        break_noise($x, 34);
    }
    return null;
}

/** A minute at the vault: 'turn' the dial with care or 'force' it; once it is open, either takes another minute's worth. 'go' leaves with what there is. */
function break_vault(array &$x, array $me, string $do, callable $pay): ?string
{
    if ($x['stage'] === 'way' && $do === 'go') {
        return break_end($x, 'away');
    }
    if (!in_array($x['stage'], ['event', 'vault', 'case'], true) || !in_array($do, ['turn', 'force', 'go'], true) || ($x['stage'] !== 'vault' && $do !== 'go')) {
        return 'That moment has passed.';
    }
    if ($do === 'go') {
        $x['log'][] = $x['mins'] > 0 ? ['win', 'Out the way you came, and the street has not noticed anything.'] : ['info', 'Another night. The house will still be here.'];
        return break_end($x, $x['mins'] > 0 ? 'done' : 'away');
    }
    $need = $x['def']['vault'];
    $noise = break_minute($x);
    if ($x['dial'] < $need) {
        $x['dial'] = min($need, $x['dial'] + ($do === 'force' ? 2 : 1));
        $x['traces'] += $do === 'force' ? 7 : 2;
        $x['log'][] = ['info', $x['dial'] < $need ? ($do === 'force' ? 'The drill bites. It sounds like a tram.' : 'A click, and you write a number on your cuff.') : 'The wheel turns. The door weighs as much as a horse, and swings like a gate.'];
        break_noise($x, $do === 'force' ? intdiv($noise * 5, 2) : $noise);
        return null;
    }
    $x['mins']++;
    $x['log'][] = ['win', ['The nearest shelf.', 'The second shelf. Your bag is a good deal heavier.', 'Behind the papers there is more.', 'The last of what you can carry.', 'Down to the coins.'][min(4, $x['mins'] - 1)]];
    if ($x['mins'] >= count(MCC_BREAK_SHELF)) {
        return break_end($x, 'done');
    }
    break_noise($x, $noise);
    return null;
}

/** The police are at the door: 'drop' it all and run, take 'half', or the whole 'bag'. */
function break_run(array &$x, array $me, string $do, callable $pay): ?string
{
    if ($x['stage'] !== 'run' || !in_array($do, ['drop', 'half', 'bag'], true)) {
        return 'That moment has passed.';
    }
    $x['traces'] += 8;
    if (random_int(1, 100) > break_run_odds($x, $me, $do)) {
        $x['log'][] = ['lose', 'Over the wall, and into the arms of a constable who was having a smoke behind it.'];
        return break_end($x, 'jail');
    }
    $x['kept'] = ['drop' => 0, 'half' => 50, 'bag' => 100][$do];
    $x['log'][] = ['win', $do === 'bag' ? 'Three gardens, a washing line, a tram. You still have the bag.' : ($do === 'half' ? 'You leave a trail of notes across two gardens. It keeps them busy.' : 'You run as you have not run since school, with nothing in your hands.')];
    return break_end($x, break_part($x) > 0 ? 'done' : 'seen');
}

// ---- afterwards

/** The owner asks one of three questions about it: 0 the neighbours, 1 the lock, 2 the pawnshops. Null, or why not. */
function break_ask(int $owner, int $id, int $which, ?int $now = null): ?string
{
    global $db;
    $now ??= time();
    $why = 'Nobody remembers it any more.';
    $ok = $db->attempt(function () use ($db, $owner, $id, $which, $now, &$why): bool {
        $me = $db->row('SELECT `userid`, `maxenergy` FROM `users` WHERE `userid` = ? FOR UPDATE', [$owner]);
        $j = break_read($db->row("SELECT * FROM `v4_breakins` WHERE `id` = ? AND `owner` = ? AND `ended` > ? AND `state` NOT IN ('case', 'in', 'off') FOR UPDATE", [$id, $owner, $now - 3 * 86400]));
        if ($j === null || $which < 0 || $which > 2) {
            return false;
        }
        if ($j['traces'] >= MCC_BREAK_NAME || ($j['asked'] & (1 << $which)) !== 0) {
            $why = 'They have told you what they know.';
            return false;
        }
        if (!break_energy($me, MCC_BREAK_ASK)) {
            $why = 'You are too tired to go round asking.';
            return false;
        }
        return $db->exec('UPDATE `v4_breakins` SET `asked` = `asked` | ?, `traces` = LEAST(100, `traces` + ?) WHERE `id` = ?', [1 << $which, random_int(10, 24), $id]) === 1;
    });
    return $ok ? null : $why;
}

/** What the owner has to go on: lines ready for the page, and the burglar's id if they have a name. */
function break_clues(array $j): array
{
    $t = $j['traces'];
    $p = ['id' => $j['burglar'], 'name' => '', 'look' => look_of($j['burglar']), 'band' => 0, 'gang' => 0];
    $out = [];
    foreach ([20 => 'tint', 35 => 'hat', 55 => 'face'] as $from => $kind) {
        if ($t >= $from && ($say = nw_says($kind, $p)) !== '') {
            $out[] = nw_clue_words($kind, $say);
        }
    }
    return [$out, $t >= MCC_BREAK_NAME ? $j['burglar'] : 0];
}

/** Whether the owner has beaten the burglar since. */
function break_beaten(array $j): bool
{
    global $db;
    return $db->value("SELECT 1 FROM `attacklogs` WHERE `attacker` = ? AND `attacked` = ? AND `result` = 'won' AND `time` >= ? LIMIT 1", [$j['owner'], $j['burglar'], $j['ended']]) !== null;
}

/** The owner has been round to see them, and takes it all back. */
function break_back(int $owner, int $id, ?int $now = null): ?string
{
    global $db;
    $now ??= time();
    $why = 'It is spent. That is what they say, and there is nothing in the house.';
    $take = $burglar = 0;
    $ok = $db->attempt(function () use ($db, $owner, $id, $now, &$why, &$take, &$burglar): bool {
        $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$owner]);
        $j = break_read($db->row("SELECT * FROM `v4_breakins` WHERE `id` = ? AND `owner` = ? AND `state` = 'hot' FOR UPDATE", [$id, $owner]));
        if ($j === null || $j['ended'] < $now - MCC_BREAK_HOT) {
            return false;
        }
        if ($j['traces'] < MCC_BREAK_NAME || !break_beaten($j)) {
            $why = 'They would have to be lying down first. Beat them in a fight, then come back here.';
            return false;
        }
        [$take, $burglar] = [$j['take'], $j['burglar']];
        return $db->exec("UPDATE `v4_breakins` SET `state` = 'back' WHERE `id` = ? AND `state` = 'hot'", [$id]) === 1 && wallet_give($owner, 'money', $take);
    });
    if ($ok) {
        event_add($burglar, "<a href='viewuser.php?u={$owner}'>" . e((string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$owner])) . '</a> came round for what you took out of their house, and left with all of it: ' . money_formatter($take) . '.');
    }
    return $ok ? null : $why;
}

/** The money has cooled off: change it for MCC_BREAK_FENCE percent. */
function break_fence(int $userid, int $id, int &$got = 0, ?int $now = null): ?string
{
    global $db;
    $now ??= time();
    $ok = $db->attempt(function () use ($db, $userid, $id, $now, &$got): bool {
        $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $j = break_read($db->row("SELECT * FROM `v4_breakins` WHERE `id` = ? AND `burglar` = ? AND `state` = 'hot' FOR UPDATE", [$id, $userid]));
        if ($j === null || $j['ended'] > $now - MCC_BREAK_HOT) {
            return false;
        }
        $got = intdiv($j['take'] * MCC_BREAK_FENCE, 100);
        return $db->exec("UPDATE `v4_breakins` SET `state` = 'done' WHERE `id` = ? AND `state` = 'hot'", [$id]) === 1 && wallet_give($userid, 'money', $got);
    });
    return $ok ? null : 'Nobody will change it yet.';
}
