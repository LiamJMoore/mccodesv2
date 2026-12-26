<?php
declare(strict_types=1);

/**
 * LMCodes: the city's memory. A book of what the game has really done, written once and kept for ever (history.php).
 *
 * WRITING. Most of it is read from what the game keeps anyway: ChronicleGather.php goes round every half hour. Firsts that a
 * counter settles are noticed as they happen. Any other part of the game adds a line of its own with
 *
 *     chronicle_add('deed', $userid, ['key' => 'convoy:12', 'line' => '{who} stopped {g:gang} on the coast road.', 'gang' => 7, 'gangn' => 'The Quay', 'sort' => 'wars']);
 *
 * and no more: `key` makes it the only one, however often it is asked for, and `line` is written by a programmer, never by a
 * player (what a player called something goes in as a fact: {name}). Other kinds, and what may stand in braces, are in
 * engine/history/words.php. Call it when your own work is safely done, not in the middle of a transaction; from inside one,
 * chronicle_later() with the same arguments waits for the page to finish.
 *
 * READING. A line is stored as facts, and put into words when somebody reads it. So a name is always today's name and leads to
 * the person; somebody who has gone, or is in federal jail, or has asked the paper not to name them, is "somebody".
 *
 * Residents are not written about, except as the other side of a war. What is secret when it happens (Dirt, Nightwork, spies,
 * a con that came off) must not be added: only what the whole city could see.
 */
const MCC_HISTORY_LEAF = 26;               // lines on a leaf
const MCC_HISTORY_SORTS = ['firsts' => ['Firsts', 'star'], 'hall' => ['Town hall', 'hall'], 'wars' => ['Wars', 'swords'], 'trouble' => ['Trouble', 'megaphone'], 'jobs' => ['Jobs', 'vault'], 'records' => ['Records', 'trophy'], 'people' => ['People', 'users']];

/** The words, and what each kind of line is: 'kinds', 'firsts', 'best', 'blank'. */
function chronicle_words(): array
{
    static $w = null;
    return $w ??= require dirname(__DIR__) . '/history/words.php';
}

/** Facts to and from what is stored. Names in this game are not UTF-8, and JSON is. */
function chronicle_pack(array $data): string
{
    array_walk_recursive($data, function (mixed &$v): void {
        $v = is_string($v) ? mb_convert_encoding($v, 'UTF-8', 'Windows-1252') : $v;
    });
    return (string)json_encode($data);
}

function chronicle_unpack(string $data): array
{
    $out = json_decode($data, true) ?: [];
    array_walk_recursive($out, function (mixed &$v): void {
        $v = is_string($v) ? mb_convert_encoding($v, 'Windows-1252', 'UTF-8') : $v;
    });
    return $out;
}

/** The first words of the lines about a first: its own, or its family's (score-bank belongs to score-). */
function chronicle_first_of(string $what): ?array
{
    $f = chronicle_words()['firsts'];
    return $f[$what] ?? $f[(string)preg_replace('/-.*$/s', '-', $what)] ?? null;
}

/**
 * Write a line, once. $data holds the facts its words need. True if it was written now; false if it is there already, if there
 * are enough of that kind today, or if it is not the kind of person the book is about.
 */
function chronicle_add(string $kind, int $who, array $data = [], ?int $at = null): bool
{
    global $db;
    $k = chronicle_words()['kinds'][$kind] ?? null;
    if ($k === null) {
        throw new InvalidArgumentException("Not a kind of line: {$kind}");
    }
    $at ??= time();
    $once = $kind . ($k['once'] ? ':' . implode(':', array_map(fn (string $f): string => (string)($data[$f] ?? ''), $k['once'])) : '');
    $once = strlen($once) > 60 ? substr($kind, 0, 12) . ':' . md5($once) : $once;
    if ($who > 0 && !isset($k['any'])) {
        $name = $db->row('SELECT `username`, `user_level` FROM `users` WHERE `userid` = ?', [$who]);
        if ($name === null || (int)$name['user_level'] === 0 || resident_named($name['username']) || (in_array($k['sort'], ['firsts', 'records'], true) && (cast_is($who) || chronicle_off_boards($who)))) {
            return false;
        }
    }
    if (isset($k['most'])) {
        $day = (int)strtotime(date('Y-m-d', $at));
        if ((int)$db->value('SELECT COUNT(*) FROM `v4_chronicle` WHERE `kind` = ? AND `at` BETWEEN ? AND ?', [$kind, $day, $day + 86399]) >= $k['most']) {
            return false;
        }
    }
    $sort = isset(MCC_HISTORY_SORTS[$data['sort'] ?? '']) ? $data['sort'] : $k['sort'];
    $big = max(1, min(3, (int)($data['big'] ?? $k['big'])));
    unset($data['sort'], $data['big']);
    $kept = chronicle_pack($data);
    if (strlen($kept) > 1000) {
        throw new InvalidArgumentException("Too many facts for one line: {$once}");
    }
    return $db->exec('INSERT IGNORE INTO `v4_chronicle` (`once`, `kind`, `sort`, `big`, `who`, `data`, `at`, `yr`, `md`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [$once, $kind, $sort, $big, $who, $kept, $at, (int)date('Y', $at), (int)date('nd', $at)]) === 1;
}

/** The same when the page is finished and whatever it was doing is safely done. */
function chronicle_later(string $kind, int $who, array $data = [], ?int $at = null): void
{
    chronicle_wait(['add', $kind, $who, $data, $at ?? time()]);
}

function chronicle_wait(array $what): void
{
    static $told = false;
    $GLOBALS['mcc_chronicle_later'][] = $what;               // a transaction that starts again puts this back as it was (DbPrepared.php)
    if (!$told) {
        $told = true;
        register_shutdown_function(fn () => backstage(chronicle_flush(...)));
    }
}

function chronicle_flush(): void
{
    $all = $GLOBALS['mcc_chronicle_later'] ?? [];
    $GLOBALS['mcc_chronicle_later'] = [];
    foreach ($all as $x) {
        if ($x[0] === 'add') {
            chronicle_add(...array_slice($x, 1));
            continue;
        }
        [, $who, $stat, $total] = $x;
        if (progress_get($who, $stat) < $total) {
            continue;                                         // it was counted in work that was taken back
        }
        foreach (chronicle_words()['firsts'] as $key => $f) {
            if (($f[3] ?? '') === $stat && $total >= $f[4]) {
                chronicle_add('first', $who, ['what' => $key]);
            }
        }
        if ($stat === 'streak' || $stat === 'level') {
            chronicle_best($stat, $total, $who);
        }
    }
}

/** Staff, where the owner keeps staff off the leaderboards. */
function chronicle_off_boards(int $userid): bool
{
    return staff_opt('staff_boards') && (staff_people()[$userid]['staff'] ?? false);
}

/** A counter moved. Nothing is asked unless it has just gone past a number this book cares about. */
function chronicle_counted(int $userid, string $stat, int $added, int $total): void
{
    static $marks = null;
    if ($marks === null) {
        $marks = [];
        foreach (chronicle_words()['firsts'] as $f) {
            if (isset($f[3])) {
                $marks[$f[3]][] = $f[4];
            }
        }
    }
    $hit = array_filter($marks[$stat] ?? [], fn (int $n): bool => $total >= $n && $total - $added < $n);
    if ($hit || ($stat === 'streak' && $total >= 14) || ($stat === 'level' && $total >= 12)) {
        chronicle_wait(['count', $userid, $stat, $total]);
    }
}
progress_listen('chronicle_counted');

/**
 * Somebody did something worth measuring. If it beats the mark on that board, the board is theirs and the book says so, with
 * whose mark it was and how long it stood. For 'level' and 'streak' a line is written only when the board changes hands:
 * somebody walking on alone at the front is not news. True if it is a record.
 */
function chronicle_best(string $board, int $value, int $who, array $data = [], ?int $at = null): bool
{
    global $db;
    $at ??= time();
    if ($value < 1 || !isset(chronicle_words()['best'][$board])) {
        return false;
    }
    if ($who > 0) {
        $name = $db->row('SELECT `username`, `user_level` FROM `users` WHERE `userid` = ?', [$who]);
        if ($name === null || (int)$name['user_level'] === 0 || resident_named($name['username']) || cast_is($who) || chronicle_off_boards($who)) {
            return false;
        }
    }
    $was = $db->row('SELECT * FROM `v4_chronicle_best` WHERE `board` = ?', [$board]);
    if ($was === null) {
        if ($db->exec('INSERT IGNORE INTO `v4_chronicle_best` (`board`, `value`, `who`, `at`) VALUES (?, ?, ?, ?)', [$board, $value, $who, $at]) !== 1) {
            return false;
        }
    } elseif ($value <= (int)$was['value'] || $db->exec('UPDATE `v4_chronicle_best` SET `value` = ?, `who` = ?, `at` = IF(? = 1, `at`, ?) WHERE `board` = ? AND `value` = ?',
            [$value, $who, in_array($board, ['level', 'streak'], true) && (int)$was['who'] === $who ? 1 : 0, $at, $board, (int)$was['value']]) !== 1) {
        return false;                                         // not enough, or somebody else has just moved the mark
    }
    if ($was !== null && in_array($board, ['level', 'streak'], true) && (int)$was['who'] === $who) {
        return true;
    }
    chronicle_add('record', $who, ['board' => $board, 'v' => $value] + ($was === null ? [] : ['was' => (int)$was['value'], 'old' => (int)$was['who'], 'since' => (int)$was['at']]) + $data, $at);
    return true;
}

// ---------------------------------------------------------------- reading

/** A length of time as the book says it: "nine days", "four months". */
function chronicle_span(int $seconds): string
{
    $words = ['', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten', 'eleven', 'twelve'];
    $d = intdiv(max(0, $seconds), 86400);
    [$n, $unit] = $d < 1 ? [0, ''] : ($d < 14 ? [$d, 'day'] : ($d < 61 ? [intdiv($d, 7), 'week'] : ($d < 730 ? [intdiv($d * 12, 365), 'month'] : [intdiv($d, 365), 'year'])));
    return $n === 0 ? 'less than a day' : ($words[$n] ?? $n) . " {$unit}" . ($n === 1 ? '' : 's');
}

/** first, second, third... */
function chronicle_nth(int $n): string
{
    return ['', 'first', 'second', 'third', 'fourth', 'fifth', 'sixth', 'seventh', 'eighth', 'ninth', 'tenth'][$n]
        ?? $n . (in_array($n % 100, [11, 12, 13], true) ? 'th' : ['th', 'st', 'nd', 'rd'][$n % 10] ?? 'th');
}

/** The words a line is made with, before the facts go in. */
function chronicle_template(array $row, array $d): string
{
    $w = chronicle_words();
    if ($row['kind'] === 'first') {
        $f = chronicle_first_of((string)($d['what'] ?? ''));
        if ($f !== null) {
            return isset($d['late']) ? 'Somebody was the first to ' . $f[0] . '. It was before there was a book to write it in.' : $f[1];
        }
    } elseif ($row['kind'] === 'record' && isset($w['best'][$d['board'] ?? ''])) {
        return $w['best'][$d['board']][isset($d['was']) ? 3 : 2];
    } elseif ($row['kind'] === 'deed') {
        return (string)($d['line'] ?? '');
    }
    $of = $w['kinds'][$row['kind']]['words'] ?? ['Something happened here, and the ink has run.'];
    return $of[crc32((string)$row['once']) % count($of)];
}

/**
 * Lines in words: every row with 'html' added, whatever the list. Three queries at most, for the people, the gangs and the
 * companies in it. $names is left with the names of those people, and of $also, who may be named: [userid => name]. */
function chronicle_lines(array $rows, array $also = [], ?array &$names = null): array
{
    global $db;
    $ask = ['p' => array_fill_keys(array_map('intval', $also), true), 'g' => [], 'f' => []];
    foreach ($rows as &$r) {
        $r['d'] = chronicle_unpack((string)$r['data']);
        if (isset($r['d']['since'])) {
            $r['d']['stood'] = chronicle_span((int)$r['at'] - (int)$r['d']['since']);
        }
        $r['text'] = chronicle_template($r, $r['d']);
        preg_match_all('/\{([pgf]):([a-z]+)\}/', $r['text'], $m, PREG_SET_ORDER);
        foreach ($m as [, $type, $key]) {
            $ask[$type][(int)($r['d'][$key] ?? 0)] = true;
        }
        $ask['p'][(int)$r['who']] = true;
    }
    unset($r);
    $know = ['p' => [], 'g' => [], 'f' => []];
    foreach (['p' => "SELECT `u`.`userid` AS `id`, `u`.`username` AS `name` FROM `users` AS `u` LEFT JOIN `v3_perks` AS `q` ON `q`.`userid` = `u`.`userid` AND `q`.`perk` = 'unnamed' WHERE `u`.`fedjail` = 0 AND `q`.`userid` IS NULL AND `u`.`userid` IN (%s)",
        'g' => 'SELECT `gangID` AS `id`, `gangNAME` AS `name` FROM `gangs` WHERE `gangID` IN (%s)', 'f' => 'SELECT `id`, `name` FROM `v4_firms` WHERE `id` IN (%s)'] as $type => $sql) {
        $ids = array_keys(array_diff_key($ask[$type], [0 => true]));
        if ($ids) {
            $know[$type] = array_column($db->all(sprintf($sql, implode(',', array_fill(0, count($ids), '?'))), $ids), 'name', 'id');
        }
    }
    $names = $know['p'];
    $out = [];
    foreach ($rows as $r) {
        $d = $r['d'];
        $r['html'] = ucfirst((string)preg_replace_callback('/(^|[.!?] )?\{(?:([pgfcmnow]):)?([a-z]+)\}/', function (array $m) use ($d, $r, $know): string {
            [, $start, $type, $key] = $m;
            $v = $d[$key] ?? '';
            if ($key === 'who' && $type === '') {
                [$type, $v] = ['p', (int)$r['who']];
            }
            $nobody = $start !== '' || $m[0][0] === '{' && str_starts_with($r['text'], $m[0]) ? 'Somebody' : 'somebody';
            return $start . match ($type) {
                'p' => isset($know['p'][(int)$v]) ? "<a href='viewuser.php?u=" . (int)$v . "'>" . e((string)$know['p'][(int)$v]) . '</a>' : $nobody,
                'w' => isset($know['p'][(int)$r['who']]) ? e((string)$v) : $nobody,
                'g' => isset($know['g'][(int)$v]) ? "<a href='gangs.php?action=view&amp;ID=" . (int)$v . "'>" . gang_show($know['g'][(int)$v]) . '</a>' : e(gang_plain((string)($d[$key . 'n'] ?? 'a gang nobody remembers'))),
                'f' => isset($know['f'][(int)$v]) ? "<a href='firms.php?f=" . (int)$v . "'>" . e((string)$know['f'][(int)$v]) . '</a>' : e((string)($d[$key . 'n'] ?? 'a company')),
                'c' => e(city_name((int)$v)), 'm' => money_formatter((int)$v), 'n' => number_format((int)$v), 'o' => chronicle_nth((int)$v), default => e($start === '' && $m[0][0] === '{' && !str_starts_with($r['text'], $m[0]) && $key !== 'end' ? (string)preg_replace('/^The /', 'the ', (string)$v) : (string)$v),
            };
        }, $r['text']));
        $out[] = $r;
    }
    return $out;
}

/** The same lines with a run of founders' stones on one day drawn together, or the first weeks of the book would be nothing else. */
function chronicle_gathered(array $lines): array
{
    $out = [];
    foreach ($lines as $r) {
        $last = array_key_last($out);
        $same = $last !== null && $r['kind'] === 'founder' && $out[$last]['kind'] === 'founder' && !$r['struck'] && !$out[$last]['struck'] && $r['yr'] === $out[$last]['yr'] && $r['md'] === $out[$last]['md'];
        if (!$same) {
            $out[] = $r;
            continue;
        }
        $o = &$out[$last];
        $o['cut'] ??= [[(int)$o['d']['n'], $o['html']]];
        $o['cut'][] = [(int)$r['d']['n'], $r['html']];
        $names = array_map(fn (array $c): string => preg_match('~<a href.*?</a>~', $c[1], $m) ? $m[0] : 'somebody', $o['cut']);
        $n = array_column($o['cut'], 0);
        $to = array_pop($names);
        $o['html'] = 'The mason was busy. Stones ' . min($n) . (count($n) === 2 ? ' and ' : ' to ') . max($n) . " in the founders' wall went to " . implode(', ', $names) . " and {$to}.";
        unset($o);
    }
    return $out;
}

/** Firsts nobody has: [key => its line in the words], in the order the book lists them. $taken is what has been written. */
function chronicle_open_firsts(array $taken): array
{
    return array_filter(array_diff_key(chronicle_words()['firsts'], array_flip($taken)), fn (array $f): bool => $f[0] !== '' && (!isset($f[3]) || counter_here($f[3])));
}

/** The keys of the firsts that have been written. One query, once a page. */
function chronicle_firsts_taken(bool $again = false): array
{
    global $db;
    if ($again || !isset($GLOBALS['mcc_firsts_taken'])) {
        $GLOBALS['mcc_firsts_taken'] = array_map(fn (string $o): string => substr($o, 6), array_column($db->all("SELECT `once` FROM `v4_chronicle` WHERE `kind` = 'first'"), 'once'));
    }
    return $GLOBALS['mcc_firsts_taken'];
}

/** The sketch in the margin of a line that matters. Pen and ink, by whoever keeps the book. */
function chronicle_sketch(string $sort): string
{
    $d = [
        'firsts' => "<path d='M9 41c1-13 1-24 0-36M9 6c9-4 14 5 24 1 4-1 8-2 11-1-3 4-4 7-3 12 0 2 1 4 2 5-9-3-14 4-22 2-4-1-8-1-11 1'/><path d='M3 42c8-3 14-2 22-1' /><path d='M18 10l1 12M27 11l0 12' opacity='.5'/>",
        'hall' => "<path d='M4 40h45M7 36h39M10 35V19M18 35V19M27 35V19M36 35V19M43 35V19M6 18c14-1 27-1 41 0L27 6z'/><path d='M27 6V1l8 2-8 2M12 35V20M20 35V20M29 35V20M38 35V20' opacity='.6'/>",
        'wars' => "<path d='M8 6c9 10 20 21 31 32M45 5C35 16 24 27 13 38M5 31c3 1 9 6 11 10M48 30c-4 2-9 7-11 11M10 36l-6 6M42 36l6 6'/><path d='M8 6l1 5M45 5l-2 5' opacity='.6'/>",
        'trouble' => "<path d='M12 26C3 26 3 15 12 15 13 5 28 3 31 11c8-3 15 3 13 9 5 3 1 8-4 7-9 1-19 0-28-1z'/><path d='M26 27l-6 8h7l-5 8M12 31l-3 6M38 31l-3 7M44 30l-2 5' /><path d='M15 20c3-4 6-4 9-3M31 15c3 0 5 1 6 3' opacity='.5'/>",
        'jobs' => "<path d='M6 7h27v30H6zM10 11h19v22H10zM33 8l14 5v27l-14-4M9 37v4M30 37v4'/><path d='M38 22c3 0 3 6 0 6M41 20v12' /><path d='M12 27h9M13 24h7M14 21h5M22 30l4-4' opacity='.7'/>",
        'records' => "<path d='M26 4c3 3 5 1 8 3 1 3 5 4 5 7-1 3 1 6-2 8-1 3-2 6-6 5-3 1-5 3-8 0-3 1-6-1-7-4-3-2-3-5-2-8-1-3 2-5 4-7 2-3 5-2 8-4z'/><path d='M20 26l-5 16 6-3 4 5 2-15M33 26l5 15-6-2-4 5'/><path d='M22 15l4-3v11' />",
        'people' => "<path d='M17 12h16M20 12c0-9 11-9 11 0M14 13c7 3 16 3 23 0M8 24h34v17H8zM19 24c0-5 12-5 12 0M8 31c12 2 23 2 34 0'/><path d='M23 31v4h5v-4M12 24v17M38 24v17' opacity='.6'/>",
    ][$sort] ?? '';
    return "<svg class='sk' viewBox='0 0 52 46' width='78' height='69' fill='none' stroke='currentColor' stroke-width='1.500' stroke-linecap='round' stroke-linejoin='round' aria-hidden='true'>{$d}</svg>";
}

/** Staff cover a line, or let it be read again. */
function chronicle_strike(int $id, int $by): bool
{
    global $db;
    if ($db->exec('UPDATE `v4_chronicle` SET `struck` = IF(`struck` > 0, 0, ?) WHERE `id` = ?', [$by, $id]) !== 1) {
        return false;
    }
    stafflog_add("Covered or uncovered line {$id} in the city's book");
    return true;
}
