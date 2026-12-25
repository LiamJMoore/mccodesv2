<?php
declare(strict_types=1);

/**
 * LMCodes: following somebody. A player picks a person, a gang or a company, on stories.php or where they meet it, and is told what became of them.
 *
 * What is told is only what anybody could have read: news from the residents' book, the record of power and the Wire, and what changed when the city looked again (who runs
 * a gang, who owns a company, a level, a gang that is gone). It never says where anybody is, and of players it repeats only their own public lines on the Wire,
 * as the paper would. Nobody is told that they are followed. Somebody not to be named (courier_hush), or on either side of a black list,
 * cannot be followed, and nothing more is told of them to whoever follows them already (follow_open).
 *
 * follow_step() is a step of the residents' clock: it reads each book from where it stopped, writes one line in v4_follow_log for each thing that happened to somebody
 * followed, however many follow them, and rings at most MCC_FOLLOW_RINGS players, each with one event for all of it and none again for MCC_FOLLOW_REST.
 */
const MCC_FOLLOW_MOST = 12;                   // at once
const MCC_FOLLOW_NEW = 20;                    // begun in a day
const MCC_FOLLOW_EVERY = 240;                 // seconds between two steps
const MCC_FOLLOW_READ = 250;                  // of a book, read in one step; when it is far behind it skips
const MCC_FOLLOW_LINES = 6;                   // lines about one of them in a day, and as many again for what is history
const MCC_FOLLOW_SWEEP = 40;                  // looked at again in one step
const MCC_FOLLOW_REST = 6 * 3600;             // between two rings for a player
const MCC_FOLLOW_RINGS = 4;                   // players told in one step...
const MCC_FOLLOW_LOOK = 60;                   // ...of so many who are looked at, those first who have waited longest
const MCC_FOLLOW_BUSY = 40;                   // after so many new lines in a step the rest of it waits for the next
const MCC_FOLLOW_PAGE = 25;                   // lines on a page
const MCC_FOLLOW_AWAY = 14 * 86400;           // whoever has been away for this long is not rung
const MCC_FOLLOW_KEEP = 45 * 86400;           // days a line is kept
const MCC_FOLLOW_KINDS = ['p' => 'person', 'g' => 'gang', 'f' => 'company'];

/* ---- choosing ---- */

/** Whether a person may be told about at all, in SQL on `users` under this alias: not somebody who asked not to be named, who is shut away by staff, or who is staff and off the boards. */
function follow_open(string $u): string
{
    return "`{$u}`.`fedjail` = 0" . staff_off_boards_only($u) . " AND NOT EXISTS (SELECT 1 FROM `v3_perks` AS `p{$u}` WHERE `p{$u}`.`perk` = 'unnamed' AND `p{$u}`.`userid` = `{$u}`.`userid`)";
}

/** The part of a question that ties lines (`l`) to whoever follows (`f`), leaving out what they may not be told, or not any more. */
function follow_tie(): string
{
    return "`l`.`kind` = `f`.`kind` AND `l`.`target` = `f`.`target` AND `l`.`at` >= `f`.`since` AND (`f`.`kind` <> 'p' OR (EXISTS (SELECT 1 FROM `users` AS `o` WHERE `o`.`userid` = `f`.`target` AND " . follow_open('o') . ")
        AND NOT EXISTS (SELECT 1 FROM `blacklist` AS `b` WHERE (`b`.`bl_ADDER` = `f`.`userid` AND `b`.`bl_ADDED` = `f`.`target`) OR (`b`.`bl_ADDER` = `f`.`target` AND `b`.`bl_ADDED` = `f`.`userid`))))";
}

/** One thing that happened is one thing, though it is written down for both of those in it. */
const MCC_FOLLOW_ONE = "`l`.`src`, `l`.`ref`, IF(`l`.`src` = 's', CONCAT(`l`.`kind`, `l`.`target`), '')";

/** What there is to follow under this number: ['name' => plain, 'was' => level, or who runs or owns it, 'resident']. null when it is not there, or not to be followed by this player. One query. */
function follow_target(int $me, string $kind, int $id): ?array
{
    global $db;
    if ($id <= 0 || !isset(MCC_FOLLOW_KINDS[$kind])) {
        return null;
    }
    $r = match ($kind) {
        'p' => $db->row("SELECT `u`.`username` AS `name`, `u`.`level` AS `was` FROM `users` AS `u` LEFT JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` WHERE `u`.`userid` = ? AND `u`.`userid` <> ? AND (`u`.`user_level` <> 0 OR `r`.`state` = 1) AND " . follow_open('u') . "
            AND NOT EXISTS (SELECT 1 FROM `blacklist` AS `b` WHERE (`b`.`bl_ADDER` = ? AND `b`.`bl_ADDED` = `u`.`userid`) OR (`b`.`bl_ADDER` = `u`.`userid` AND `b`.`bl_ADDED` = ?))", [$id, $me, $me, $me]),
        'g' => $db->row('SELECT `gangNAME` AS `name`, `gangPRESIDENT` AS `was` FROM `gangs` WHERE `gangID` = ?', [$id]),
        'f' => $db->row("SELECT `name`, `owner` AS `was` FROM `v4_firms` WHERE `id` = ? AND `state` <> 'closed'", [$id]),
    };
    if ($r === null) {
        return null;
    }
    return ['name' => substr(tale_name($kind, (string)$r['name']), 0, 80), 'was' => (int)$r['was'], 'resident' => $kind === 'p' && resident_named((string)$r['name'])];
}

/** Begin to follow. null when it is done, or why not, in plain words. */
function follow_on(int $me, string $kind, int $id): ?string
{
    global $db;
    $t = follow_target($me, $kind, $id);
    if ($t === null) {
        return $kind === 'p' && $id === $me ? 'You know what became of you.' : 'They are gone, or would sooner not be followed.';
    }
    $today = intdiv(time(), 86400);
    return $db->transaction(function () use ($db, $me, $kind, $id, $t, $today): ?string {
        $db->exec('INSERT IGNORE INTO `v4_follow_me` (`userid`, `told`, `seen`) SELECT ?, `n`, `n` FROM (SELECT COALESCE(MAX(`id`), 0) AS `n` FROM `v4_follow_log`) AS `x`', [$me]);
        $mine = $db->row('SELECT * FROM `v4_follow_me` WHERE `userid` = ? FOR UPDATE', [$me]);         // two clicks at once wait for each other here
        if ($db->value('SELECT 1 FROM `v4_follow` WHERE `userid` = ? AND `kind` = ? AND `target` = ?', [$me, $kind, $id]) !== null) {
            return 'You follow them already.';
        }
        if ((int)$db->value('SELECT COUNT(*) FROM `v4_follow` WHERE `userid` = ?', [$me]) >= MCC_FOLLOW_MOST) {
            return 'You follow ' . MCC_FOLLOW_MOST . ' already, which is as many as anybody can keep in their head. Let one of them go first.';
        }
        $n = (int)$mine['new_day'] === $today ? (int)$mine['new_n'] : 0;
        if ($n >= MCC_FOLLOW_NEW) {
            return 'That is enough new faces for one day. Try again tomorrow.';
        }
        $db->exec('INSERT INTO `v4_follow` (`userid`, `kind`, `target`, `name`, `since`, `was`) VALUES (?, ?, ?, ?, ?, ?)', [$me, $kind, $id, $t['name'], time(), $t['was']]);
        $db->exec('UPDATE `v4_follow_me` SET `new_day` = ?, `new_n` = ? WHERE `userid` = ?', [$today, $n + 1, $me]);
        return null;
    });
}

function follow_off(int $me, string $kind, int $id): bool
{
    global $db;
    return $db->exec('DELETE FROM `v4_follow` WHERE `userid` = ? AND `kind` = ? AND `target` = ?', [$me, $kind, $id]) === 1;
}

/** Whether the bell is to be rung about them. The page has it all the same. */
function follow_quiet(int $me, bool $quiet, ?int $now = null): void
{
    global $db;
    // what happened while it was off is not rung for afterwards
    $db->exec('INSERT INTO `v4_follow_me` (`userid`, `quiet`, `told`, `loud`) SELECT ?, ?, `n`, ? FROM (SELECT COALESCE(MAX(`id`), 0) AS `n` FROM `v4_follow_log`) AS `x` ON DUPLICATE KEY UPDATE `told` = IF(`quiet` = 1, GREATEST(`told`, VALUES(`told`)), `told`),
        `loud` = IF(`quiet` = 1, VALUES(`loud`), `loud`), `quiet` = VALUES(`quiet`)', [$me, (int)$quiet, $now ?? time()]);
}

/** Let go of whoever is not to be named any more: nothing is told of them, and they are not in the list either. */
function follow_unnamed(int $me): int
{
    global $db;
    return $db->exec("DELETE FROM `v4_follow` WHERE `userid` = ? AND `kind` = 'p' AND NOT EXISTS (SELECT 1 FROM `users` AS `u` WHERE `u`.`userid` = `v4_follow`.`target` AND " . follow_open('u') . ')', [$me]);
}

/** One of these two has blocked the other: neither follows the other after that (block_after). */
function follow_part(int $a, int $b): void
{
    global $db;
    $db->exec("DELETE FROM `v4_follow` WHERE `kind` = 'p' AND ((`userid` = ? AND `target` = ?) OR (`userid` = ? AND `target` = ?))", [$a, $b, $b, $a]);
}

/** An account is being removed: whom it followed, and that it was followed (notebook_forget). */
function follow_forget(int $userid): void
{
    global $db;
    $db->exec('DELETE FROM `v4_follow` WHERE `userid` = ?', [$userid]);
    $db->exec("DELETE FROM `v4_follow` WHERE `kind` = 'p' AND `target` = ?", [$userid]);
    $db->exec('DELETE FROM `v4_follow_me` WHERE `userid` = ?', [$userid]);
    $db->exec("DELETE FROM `v4_follow_log` WHERE `kind` = 'p' AND `target` = ?", [$userid]);
}

/* ---- the books ---- */

/** Whether a line has somebody in it who is not to be named: as the paper asks it (courier_hushed), and staff who are off the boards. It looks them up when it is first asked, so one is made for a whole step. */
function follow_said(): Closure
{
    $said = null;
    return function (string $text, bool $marks = false) use (&$said): bool {
        global $db;
        $said ??= courier_hushed(courier_hush() + (staff_opt('staff_boards') ? array_column($db->all('SELECT `u`.`userid`, `u`.`username` FROM `users_roles` AS `x` INNER JOIN `users` AS `u` ON `u`.`userid` = `x`.`userid` WHERE `x`.`staff_role` > 0'), 'username', 'userid') : []));
        return $said($text, $marks);
    };
}

/** Of these ("p12", "g3", "f9"), the ones that somebody follows and that may be told about: ['p12' => is a player, 'g3' => false]. One query, or none. */
function follow_known(array $keys): array
{
    global $db;
    $ids = [];
    foreach ($keys as $k) {
        if ((int)substr($k, 1) > 0) {
            $ids[$k[0]][(int)substr($k, 1)] = true;
        }
    }
    $out = [];
    $in = fn (string $k): string => implode(',', array_keys($ids[$k]));
    $sql = array_map(fn (string $k): string => $k === 'p' ? "SELECT DISTINCT 'p' AS `kind`, `f`.`target`, `u`.`user_level` <> 0 AS `player` FROM `v4_follow` AS `f` INNER JOIN `users` AS `u` ON `u`.`userid` = `f`.`target` WHERE `f`.`kind` = 'p' AND `f`.`target` IN ({$in($k)}) AND " . follow_open('u')
        : "SELECT DISTINCT '{$k}' AS `kind`, `target`, 0 AS `player` FROM `v4_follow` WHERE `kind` = '{$k}' AND `target` IN ({$in($k)})", array_keys($ids));
    foreach ($sql ? $db->all('(' . implode(') UNION ALL (', $sql) . ')') : [] as $r) {
        $out[$r['kind'] . $r['target']] = (int)$r['player'] === 1;
    }
    return $out;
}

/**
 * Write down what happened, once for each of those followed whom it is about, however many follow them. $lines: [of => ["p12", ...], src, ref, at, who, text]: who did it, or 0 when the text
 * is about the one followed; the text follows the name; and at the end true for what is history, which is told although there was much already, or 99 for what is told in any case. No more than MCC_FOLLOW_LINES about one
 * of them in a day, or twice that of history. Two queries. Returns how many lines are new.
 */
function follow_write(array $lines, int $now): int
{
    global $db;
    $of = [];
    foreach ($lines as $l) {
        foreach ($l[0] as $k) {
            $of[$k[0]][(int)substr($k, 1)] = 0;
        }
    }
    if (!$of) {
        return 0;
    }
    $where = implode(' OR ', array_map(fn (string $k): string => "(`kind` = '{$k}' AND `target` IN (" . implode(',', array_keys($of[$k])) . ') AND `at` > ' . ($now - 86400) . ')', array_keys($of)));
    foreach ($db->all("SELECT `kind`, `target`, COUNT(*) AS `n` FROM `v4_follow_log` WHERE {$where} GROUP BY `kind`, `target`") as $r) {
        $of[$r['kind']][(int)$r['target']] = (int)$r['n'];
    }
    $rows = [];
    foreach ($lines as $l) {
        [$keys, $src, $ref, $at, $who, $text] = $l;
        foreach (array_unique($keys) as $k) {
            if ($of[$k[0]][(int)substr($k, 1)]++ < MCC_FOLLOW_LINES * (1 + (int)($l[6] ?? 0))) {
                $rows[] = [$k[0], (int)substr($k, 1), $src, $ref, $at, $who, substr(rtrim($text, '. '), 0, 255)];
            }
        }
    }
    return $rows ? $db->exec('INSERT IGNORE INTO `v4_follow_log` (`kind`, `target`, `src`, `ref`, `at`, `who`, `text`) VALUES ' . implode(', ', array_fill(0, count($rows), '(?, ?, ?, ?, ?, ?, ?)')), array_merge(...$rows)) : 0;
}

/** Read on in the books: what residents did, and what players have on the Wire. $m: the marks, which keep how far it got. Returns how many lines are new. */
function follow_gather(array &$m, int $now, Closure $said): int
{
    global $db;
    $at = $m['follow'] ?? null;
    if (!is_array($at)) {                                                        // the first time: from here on
        $m['follow'] = ['n' => (int)$db->value('SELECT COALESCE(MAX(`id`), 0) FROM `v4_resident_news`'), 'w' => (int)$db->value('SELECT COALESCE(MAX(`id`), 0) FROM `v4_wire`'), 'l' => (int)$db->value('SELECT COALESCE(MAX(`id`), 0) FROM `v4_power_log`'), 's' => ''];
        return 0;
    }
    $lines = [];
    // up to what is a few seconds old: a number may be taken by somebody who has not finished writing. As far as the start if there is nothing older
    $top = fn (string $t, int $from): int => max($from, (int)$db->value("SELECT `id` FROM `{$t}` WHERE `at` < ? ORDER BY `id` DESC LIMIT 1", [$now - 3], 0));
    // a stretch of the book, whatever is in it, so that ten thousand scuffles are not read through for the one thing that is news
    $end = $top('v4_resident_news', (int)$at['n']);
    $from = max((int)$at['n'], $end - 64 * MCC_FOLLOW_READ);
    $to = min($end, $from + 8 * MCC_FOLLOW_READ);
    $rows = $to > $from ? $db->all('SELECT `n`.`id`, `n`.`at`, `n`.`kind`, `n`.`big`, `n`.`a`, `n`.`b`, `n`.`gang`, `n`.`text`, `v`.`username` AS `them_name` FROM `v4_resident_news` AS `n` LEFT JOIN `users` AS `v` ON `v`.`userid` = `n`.`b` AND `n`.`b` > 0
        WHERE `n`.`id` > ? AND `n`.`id` <= ? AND `n`.`big` IN (2, 3) AND `n`.`at` > ? ORDER BY `n`.`id` LIMIT ' . MCC_FOLLOW_READ, [$from, $to, $now - 86400]) : [];
    $m['follow']['n'] = $to = count($rows) === MCC_FOLLOW_READ ? (int)end($rows)['id'] : $to;
    // the book has a company's name and not its number: that is looked up, by its owner
    $owners = array_unique(array_map('intval', array_column(array_filter($rows, fn (array $n): bool => $n['kind'] === 'firm'), 'a')));
    $firms = $owners ? $db->all('SELECT `id`, `owner`, `name` FROM `v4_firms` WHERE `owner` IN (' . implode(',', $owners) . ')') : [];
    $shut = [];                                                                  // a closed one has no owner any more, but whoever follows it has its name
    foreach ($rows as $n) {
        $n['kind'] === 'firm' && preg_match('/^has closed (.+) for good$/', (string)$n['text'], $x) ? $shut[] = courier_plain($x[1]) : null;
    }
    foreach ($shut ? $db->all("SELECT DISTINCT `f`.`target` AS `id`, `f`.`name` FROM `v4_follow` AS `f` INNER JOIN `v4_firms` AS `x` ON `x`.`id` = `f`.`target` AND `x`.`state` = 'closed' WHERE `f`.`kind` = 'f' AND `f`.`over` = 0 AND `f`.`name` IN (" . implode(', ', array_fill(0, count($shut), '?')) . ')', $shut) : [] as $f) {
        $firms[] = $f + ['owner' => null];
    }
    $about = [];
    foreach ($rows as $i => $n) {
        $about[$i] = ["p{$n['a']}", "p{$n['b']}", "g{$n['gang']}"];
        foreach ($n['kind'] === 'firm' ? $firms : [] as $f) {
            if (($f['owner'] === null || (int)$f['owner'] === (int)$n['a']) && preg_match('/^(?:' . ($f['owner'] === null ? 'has closed' : 'opened|is closing') . ') ' . preg_quote(resident_plain((string)$f['name']), '/') . '(?![A-Za-z0-9])/', (string)$n['text'])) {
                $about[$i][] = "f{$f['id']}";
            }
        }
    }
    // the record of power. What it has is left out of the residents' book below, or one coup would be told twice
    $end = $top('v4_power_log', (int)$at['l']);
    $from = max((int)$at['l'], $end - 16 * MCC_FOLLOW_READ);
    $m['follow']['l'] = $to = min($end, $from + MCC_FOLLOW_READ);
    $power = $to > $from ? tale_records('`n`.`id` > ? AND `n`.`id` <= ? AND ' . MCC_TALE_NEWS, [$from, $to], 'ORDER BY `n`.`id`') : [];
    // of players, their own lines on the Wire, as the paper has them: not a court, not a deed of the night, and nobody else's name who is not to be named
    $end = $top('v4_wire', (int)$at['w']);
    $from = max((int)$at['w'], $end - 16 * MCC_FOLLOW_READ);
    $m['follow']['w'] = $to = min($end, $from + MCC_FOLLOW_READ);
    $wire = $to > $from ? $db->all("SELECT `id`, `userid`, `text`, `at` FROM `v4_wire` WHERE `id` > ? AND `id` <= ? AND `kind` <> 'arrival' AND `userid` > 0 ORDER BY `id`", [$from, $to]) : [];
    // history is copied from the record into the book, for the Wire (ResidentPower.php): it is told from the record
    $old = array_filter($rows, fn (array $n): bool => (int)$n['big'] >= 3) ? array_column($db->all('SELECT `line` FROM `v4_power_log` WHERE `at` > ? AND `weight` >= 3 ORDER BY `at` DESC LIMIT 500', [min(array_column($rows, 'at')) - MCC_RESIDENT_NEWS_OLD - 60]), 'line') : [];
    foreach ($rows as $i => $n) {
        if ((int)$n['big'] >= 3 && array_filter($old, fn (string $l): bool => str_ends_with($l, (string)$n['text']))) {
            unset($rows[$i]);
        }
    }
    $told = [];
    $keys = fn (array $n): array => ["p{$n['who']}", "p{$n['other']}", "g{$n['gang']}", "g{$n['against']}", "f{$n['firm']}"];
    $all = follow_known(array_merge([], ...array_map($keys, $power), ...$about, ...[array_map(fn (array $w): string => "p{$w['userid']}", $wire)]));
    usort($power, fn (array $a, array $b): int => [$b['weight'], $a['id']] <=> [$a['weight'], $b['id']]);
    $once = [];
    foreach ($power as $n) {
        // one thing may be written down for both sides of it: the heavier of the two is told
        $two = [(int)$n['who'], (int)$n['other']];
        sort($two);
        $what = $n['field'] === 'hall' ? 'hall' : follow_topic("{$n['kind']} {$n['line']}");
        $key = implode('/', [$n['field'], $n['gang'], $n['against'], $n['firm'], ...$two, $what ?: $n['kind']]);
        foreach ((int)$n['gang'] > 0 || (int)$n['firm'] > 0 ? ($once[$key] ?? []) : [] as $t) {
            if (abs($t - (int)$n['at']) <= 5) {
                continue 2;
            }
        }
        $once[$key][] = (int)$n['at'];
        $of = array_values(array_filter($keys($n), fn (string $k): bool => isset($all[$k])));
        // a gang and a company keep the name they had: in a while there may be none to look up
        // whoever is a third in it is there in letters. The names of a gang and a company are looked for no further than this
        $text = $of && !$said(tale_record($n), true) ? tale_record(['gang' => 0, 'firm' => 0] + $n) : '';
        if ($text !== '' && strlen($text) <= 255) {
            $lines[] = [$of, 'l', (int)$n['id'], (int)$n['at'], (int)$n['who'], $text, (int)$n['weight'] >= 3];
            foreach ($of as $k) {
                $told["{$what}/{$k}"][] = (int)$n['at'];
            }
        }
    }
    foreach ($rows as $i => $n) {
        // the same thing said of the same one, and nothing else that happened to them about then
        $what = $n['kind'] === 'hall' ? 'hall' : follow_topic((string)$n['text']);
        $about[$i] = array_filter($about[$i], fn (string $k): bool => $what === '' || !array_filter($told["{$what}/{$k}"] ?? [], fn (int $t): bool => abs($t - (int)$n['at']) < 300));
        $of = array_values(array_filter($about[$i], fn (string $k): bool => isset($all[$k])));
        $of ? $lines[] = [$of, 'n', (int)$n['id'], (int)$n['at'], (int)$n['a'], tale_line((string)$n['text'], (int)$n['b'], $n['them_name']), (int)$n['big'] >= 3] : null;
    }
    $wire = array_filter($wire, fn (array $w): bool => ($all["p{$w['userid']}"] ?? false) === true);
    if ($wire) {
        $deeds = array_column(DIRT_DEEDS, 6);
        foreach ($wire as $w) {
            $text = (string)$w['text'];
            if (!str_starts_with($text, 'is standing for') && preg_match('/\bDons?\b|City Hall|back on a promise/', $text) && array_filter($told["hall/p{$w['userid']}"] ?? [], fn (int $t): bool => abs($t - (int)$w['at']) < 300)) {
                continue;                                                        // the record has it too
            }
            if (!in_array($text, $deeds, true) && !preg_match(MCC_DIGEST_COURT, $text) && !$said($text)) {
                $lines[] = [["p{$w['userid']}"], 'w', (int)$w['id'], (int)$w['at'], (int)$w['userid'], courier_plain($text)];
            }
        }
    }
    return follow_write($lines, $now);
}

/** Look again at some of those followed: who is gone, who is back, and who has somebody new at the top. They are taken in order, from where it stopped. */
function follow_sweep(array &$m, int $now): void
{
    global $db;
    $from = (string)($m['follow']['s'] ?? '');
    [$k, $id] = $from === '' ? ['', 0] : [$from[0], (int)substr($from, 1)];
    $next = array_map(fn (array $r): string => $r['kind'] . $r['target'], $db->all('SELECT DISTINCT `kind`, `target` FROM `v4_follow` WHERE `kind` > ? OR (`kind` = ? AND `target` > ?) ORDER BY `kind`, `target` LIMIT ' . MCC_FOLLOW_SWEEP, [$k, $k, $id]));
    // when the round before this one began: what a book has said since then may not have been seen here yet
    $from === '' ? [$m['follow']['b'], $m['follow']['a']] = [$m['follow']['a'] ?? $now - 3600, $now] : null;
    $back = max($now - 3 * 86400, min($now - 3600, (int)($m['follow']['b'] ?? 0)));
    $m['follow']['s'] = count($next) === MCC_FOLLOW_SWEEP ? end($next) : '';
    if (!$next) {
        return;
    }
    $lines = [];
    $ids = ['p' => [0], 'g' => [0], 'f' => [0]];
    foreach ($next as $k) {
        $ids[$k[0]][] = (int)substr($k, 1);
    }
    $in = array_map(fn (array $of): string => implode(',', $of), $ids);
    $is = [];
    foreach ($db->all("SELECT 'p' AS `k`, `u`.`userid` AS `id`, `u`.`username` AS `name`, `u`.`level` AS `is`, IF(`u`.`user_level` = 0, IF(`r`.`state` = 1, 1, IF(`r`.`state` = 2, 2, 0)), 1) AS `on`, `r`.`userid` AS `resident` FROM `users` AS `u` LEFT JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` WHERE `u`.`userid` IN ({$in['p']})
        UNION ALL SELECT 'g', `gangID`, `gangNAME`, `gangPRESIDENT`, 1, NULL FROM `gangs` WHERE `gangID` IN ({$in['g']}) UNION ALL SELECT 'f', `id`, `name`, COALESCE(`owner`, 0), `state` <> 'closed', NULL FROM `v4_firms` WHERE `id` IN ({$in['f']})") as $r) {
        $is[$r['k'] . $r['id']] = $r;
    }
    $pairs = implode(' OR ', array_map(fn (string $k): string => "(`kind` = '{$k}' AND `target` IN ({$in[$k]}))", array_keys($in)));
    // how it stood when it was last looked at, which whoever has followed it for longest has; those who came since have what they saw when they came
    $stood = [];
    foreach ($db->all("SELECT `kind`, `target`, `was`, `over`, `name`, MIN(`since`) AS `since` FROM `v4_follow` WHERE {$pairs} GROUP BY `kind`, `target`, `was`, `over`, `name` ORDER BY MIN(`since`)") as $f) {
        $stood[$f['kind'] . $f['target']][] = $f;
    }
    foreach ($stood as $all) {
        $f = $all[0];
        [$kind, $id, $k] = [(string)$f['kind'], (int)$f['target'], $f['kind'] . $f['target']];
        $r = $is[$k] ?? null;
        $on = (int)($r['on'] ?? 0);
        $say = null;
        $was = (int)$f['was'];
        $new = $r === null ? $was : (int)$r['is'];
        if ($on !== 1 && (int)$f['over'] === 0) {
            $say = [0, ['p' => $on === 2 ? 'has left the city for good' : 'has gone away, for now at any rate', 'g' => 'are no more: there is no such gang now', 'f' => 'has closed for good'][$kind]];
        } elseif ($on === 1 && (int)$f['over'] === 1) {
            $say = [0, 'is back'];
        } elseif ($on === 1 && $kind !== 'p' && $new !== $was) {
            $say = [0, $new > 0 ? ($kind === 'g' ? "have [[p:{$new}]] at the head of the table now" : "belongs to [[p:{$new}]] now") : ($kind === 'g' ? 'have nobody at the head of the table' : 'has nobody to its name')];
        } elseif ($on === 1 && $kind === 'p' && $r['resident'] !== null && intdiv($new, 5) > intdiv($was, 5)) {
            $say = [0, "has got to level {$new}"];                              // a player's levels are on the Wire
        }
        $name = $r === null ? (string)$f['name'] : substr(tale_name($kind, (string)$r['name']), 0, 80);
        if ($say !== null) {
            // it is not told to those who knew it when they came: for them it was before
            $knew = array_filter(array_slice($all, 1), fn (array $o): bool => (int)$o['over'] === ($on === 1 ? 0 : 1) && ($kind === 'p' ? intdiv((int)$o['was'], 5) === intdiv($new, 5) : (int)$o['was'] === $new));
            $lines[] = [[$k], 's', $now, $knew ? min($now, (int)min(array_column($knew, 'since')) - 1) : $now, ...$say, $kind, $on !== 1, $new];
        }
        if ($say !== null || count($all) > 1 || $name !== $f['name'] || ($kind !== 'p' && $new !== $was)) {
            $db->exec('UPDATE `v4_follow` SET `was` = ?, `over` = ?, `name` = ? WHERE `kind` = ? AND `target` = ?', [$new, $on === 1 ? 0 : 1, $name, $kind, $id]);
        }
    }
    // what a book has said since they were last looked at is not said again by looking: that it is over, who is at the head of it now, or the same level
    $had = [];
    foreach ($lines ? $db->all('SELECT `kind`, `target`, `src`, `who`, `text` FROM `v4_follow_log` WHERE (' . implode(' OR ', array_map(fn (array $l): string => "(`kind` = '{$l[0][0][0]}' AND `target` = " . (int)substr($l[0][0], 1) . ')', $lines)) . ') AND `at` > ? ORDER BY `id`', [$back]) : [] as $r) {
        if ($r['src'] === 's') {
            $had[$r['kind'] . $r['target']] = [];                                // that was after it, and things have changed again
        } else {
            $had[$r['kind'] . $r['target']][] = $r;
        }
    }
    follow_write(array_map(fn (array $l): array => [...array_slice($l, 0, 6), $l[7] || $l[5] === 'is back' ? 99 : true], array_filter($lines, fn (array $l): bool => !array_filter($had[$l[0][0]] ?? [], fn (array $r): bool => follow_same($r, $l[6], $l[7], $l[8])))), $now);
}

/** What a line is about, as far as two books may have the same: that something ends, begins, is to close, or has somebody new at the head of it. '' for all the rest. */
function follow_topic(string $text): string
{
    foreach (['notice' => 'is closing|notice', 'end' => 'turned the key|broken in a war|fold(?:s|ed)?|closed|bankrupt|broke|are no more|is no more|given up', 'start' => 'founded|opened|old name back', 'gone' => 'hung up|left the city',
        'merged' => 'merged|went in with|has taken .+ into', 'grew' => 'has built .+ on to|has grown to size',
        'head' => 'coup|ousted|deposed|thrown out|takeover|chair|the head|new head|took|taken|takes|seized|bought|belongs to|in charge|moved on, and left'] as $what => $like) {
        if (preg_match("/\\b(?:{$like})\\b/i", $text)) {
            return $what;
        }
    }
    return '';
}

/** Whether a line of the log says already what a look at them has found. $over: that they are gone. $new: otherwise their level, or whoever has it now. */
function follow_same(array $r, string $kind, bool $over, int $new): bool
{
    $text = (string)$r['text'];
    if ($over) {
        return $kind === 'p' ? (bool)preg_match('/hung up|left the city|will not be back/', $text) : follow_topic($text) === 'end';
    }
    return $kind === 'p' ? preg_match('/\blevel (\d+)\b/', $text, $x) === 1 && intdiv((int)$x[1], 5) === intdiv($new, 5) : (int)$r['who'] === $new && in_array(follow_topic($text), ['head', 'start'], true);
}

/* ---- telling ---- */

/**
 * Lines about whoever $me follows, newest first, each thing once, with `name` (as it was last heard of) and `over`. $after: lines after this one only. $page: which page of
 * MCC_FOLLOW_PAGE. A line in which somebody is named who has asked since not to be is left out; $kept is how many that were. $more: whether there are others after these.
 * $from: of this moment and later. One query, and one or two more when there is something of the Wire's or of the record's.
 */
function follow_lines(int $me, int $most, int $after = 0, int $page = 1, ?Closure $said = null, ?bool &$more = null, ?int &$kept = null, int $from = 0): array
{
    global $db;
    $kept = 0;
    $all = $db->all('SELECT `l`.*, `f`.`name`, `f`.`over` FROM (SELECT MAX(`l`.`id`) AS `id` FROM `v4_follow` AS `f` INNER JOIN `v4_follow_log` AS `l` ON ' . follow_tie() . ' WHERE `f`.`userid` = ? AND `l`.`id` > ? AND `l`.`at` >= ? GROUP BY ' . MCC_FOLLOW_ONE . '
        ORDER BY MAX(`l`.`id`) DESC LIMIT ' . (max(1, $most) + 1) . ' OFFSET ' . max(0, ($page - 1) * MCC_FOLLOW_PAGE) . ') AS `x` INNER JOIN `v4_follow_log` AS `l` ON `l`.`id` = `x`.`id` INNER JOIN `v4_follow` AS `f` ON `f`.`userid` = ? AND `f`.`kind` = `l`.`kind` AND `f`.`target` = `l`.`target`
        ORDER BY `l`.`id` DESC', [$me, $after, $from, $me]);
    $more = count($all) > $most;
    $all = array_slice($all, 0, $most);
    $said ??= follow_said();
    $ok = array_values(array_filter($all, fn (array $l): bool => !in_array($l['src'], ['w', 'l'], true) || !$said((string)$l['text'])));
    $kept = count($all) - count($ok);
    return $ok;
}

/** One of those lines as plain text with marks in it: who, and what. */
function follow_say(array $l): string
{
    if ($l['src'] === 'l') {                                                     // the record of power has whole sentences
        return $l['text'] . (preg_match('/[.!?]["\']?$/', (string)$l['text']) ? '' : '.');
    }
    $who = (int)$l['who'] > 0 ? "[[p:{$l['who']}]]" : "[[{$l['kind']}:{$l['target']}]]";
    return "{$who} {$l['text']}" . (preg_match('/[.!?]["\']?$/', (string)$l['text']) ? '' : '.');
}

/** The names behind the marks of such lines, those of what is gone as they were. One query. */
function follow_names(array $lines): array
{
    return tale_names(array_map(follow_say(...), $lines), array_map(fn (array $l): array => ['gang' => $l['kind'] === 'g' ? $l['target'] : 0, 'gangn' => $l['name'], 'firm' => $l['kind'] === 'f' ? $l['target'] : 0, 'firmn' => $l['name']], $lines));
}

/** Ring for those whose people have news: one event each, for all of it. Whoever was looked at longest ago comes first, so that everybody has their turn. $back: since when what follow_sweep()
 * found may have been so; whoever had the bell off until later is not rung for that. Returns how many were rung. */
function follow_ring(int $now, ?Closure $said = null, int $back = 0): int
{
    global $db;
    $n = 0;
    $end = (int)$db->value('SELECT COALESCE(MAX(`id`), 0) FROM `v4_follow_log`');
    $look = $db->all('SELECT `m`.`userid`, `m`.`told` FROM `v4_follow_me` AS `m` INNER JOIN `users` AS `u` ON `u`.`userid` = `m`.`userid` WHERE `m`.`quiet` = 0 AND `m`.`told` < ? AND `m`.`rung` <= ? AND `u`.`laston` > ? AND `u`.`user_level` <> 0 ORDER BY `m`.`told`, `m`.`userid` LIMIT ' . MCC_FOLLOW_LOOK, [$end, $now - MCC_FOLLOW_REST, $now - MCC_FOLLOW_AWAY]);
    if (!$look) {
        return 0;
    }
    $ids = array_map('intval', array_column($look, 'userid'));
    $due = $db->all('SELECT `f`.`userid`, `m`.`told`, `m`.`loud`, COUNT(DISTINCT CONCAT_WS(\'/\', ' . MCC_FOLLOW_ONE . ')) AS `n` FROM `v4_follow` AS `f` INNER JOIN `v4_follow_me` AS `m` ON `m`.`userid` = `f`.`userid` INNER JOIN `v4_follow_log` AS `l` ON ' . follow_tie() . '
        WHERE `f`.`userid` IN (' . implode(',', $ids) . ') AND `l`.`id` > `m`.`told` AND `l`.`id` <= ? AND `l`.`at` > ? AND `l`.`at` >= `m`.`loud` AND (`l`.`src` <> \'s\' OR `m`.`loud` <= ?) GROUP BY `f`.`userid`, `m`.`told`, `m`.`loud` ORDER BY `m`.`told`, `f`.`userid`', [$end, $now - 2 * 86400, $back]);
    $none = array_diff($ids, array_map('intval', array_column($due, 'userid')));
    if ($none) {                                                                 // nothing for them: they go to the back
        $db->exec('UPDATE `v4_follow_me` SET `told` = GREATEST(`told`, ?) WHERE `userid` IN (' . implode(',', $none) . ')', [$end]);
    }
    $said ??= follow_said();
    foreach (array_slice($due, 0, MCC_FOLLOW_RINGS) as $d) {
        $me = (int)$d['userid'];
        $lines = follow_lines($me, 20, (int)$d['told'], 1, $said, $rest, $kept, (int)$d['loud']);
        $lines = array_values(array_filter($lines, fn (array $l): bool => $l['src'] !== 's' || (int)$d['loud'] <= $back));
        $names = follow_names($lines);
        $text = '';
        $seen = [];
        foreach ($lines as $l) {                                                 // the latest of each of the first two
            if (count($seen) < 2 && !isset($seen[$l['kind'] . $l['target']])) {
                $seen[$l['kind'] . $l['target']] = true;
                $text .= ' ' . tale_html(follow_say($l), $names);
            }
        }
        $more = max(0, max((int)$d['n'] - $kept, count($lines)) - count($seen));
        $db->transaction(function () use ($db, $me, $d, $now, $end, $text, $more, &$n): void {
            if ($db->exec('UPDATE `v4_follow_me` SET `told` = ?, `rung` = IF(? = 1, ?, `rung`) WHERE `userid` = ? AND `told` = ? AND `quiet` = 0', [$end, $text === '' ? 0 : 1, $now, $me, (int)$d['told']]) !== 1 || $text === '') {
                return;                                                          // somebody else rang, or they have read it meanwhile
            }
            event_add($me, 'Word of those you follow.' . $text . ($more > 0 ? " And {$more} more " . ($more === 1 ? 'thing' : 'things') . '.' : '') . " <a href='stories.php?see=mine'>All of it</a>");
            $n++;
        });
    }
    return $n;
}

/** Their page has been opened: nothing on it is new any more. */
function follow_read(int $me, int $top): void
{
    global $db;
    $db->exec('UPDATE `v4_follow_me` SET `seen` = GREATEST(`seen`, ?), `told` = GREATEST(`told`, ?) WHERE `userid` = ?', [$top, $top, $me]);
}

function follow_step(array &$m, ?int $now = null): void
{
    global $db;
    $now ??= time();
    $said = follow_said();
    $new = follow_gather($m, $now, $said);
    // neither of the two is put off more than four times running, however busy the books are
    $off = (int)($m['follow']['z'] ?? 0);
    if ($new > MCC_FOLLOW_BUSY && $off < 4) {
        $m['follow']['z'] = $off + 1;
        return;                                                                  // much to write down after a pause: the rest has time
    }
    // one or the other in a round: the bell, and a look at some of them
    $m['follow']['r'] = 1 - (int)($m['follow']['r'] ?? 0);
    if ($m['follow']['r'] === 1) {
        follow_ring($now, $said, (int)($m['follow']['b'] ?? 0));
        $m['follow']['z'] = $new > MCC_FOLLOW_BUSY ? 0 : $off;
    } elseif ($off < 4 && $db->value("SELECT 1 FROM `v4_resident_news` WHERE `id` > ? AND `big` IN (2, 3) AND `kind` IN ('gang', 'firm', 'gone', 'rose') UNION ALL SELECT 1 FROM `v4_power_log` AS `n` WHERE `n`.`id` > ? AND " . MCC_TALE_NEWS . ' LIMIT 1', [(int)$m['follow']['n'], (int)$m['follow']['l']]) !== null) {
        // a book has something that is not read yet, and says it better: the look round waits for the next step, and the bell has this one
        $m['follow']['r'] = 1;
        $m['follow']['z'] = $off + 1;
        follow_ring($now, $said, (int)($m['follow']['b'] ?? 0));
    } else {
        follow_sweep($m, $now);
        $m['follow']['z'] = 0;
    }
    if (($m['follow']['t'] ?? 0) < $now - 21600) {
        $m['follow']['t'] = $now;
        $db->exec('DELETE FROM `v4_follow_log` WHERE `at` < ? ORDER BY `at` LIMIT 1000', [$now - MCC_FOLLOW_KEEP]);
    }
}

resident_house_step('follow', MCC_FOLLOW_EVERY, function (array &$m): void {
    follow_step($m);
});
