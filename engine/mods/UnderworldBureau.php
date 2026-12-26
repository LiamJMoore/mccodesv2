<?php
declare(strict_types=1);

/**
 * LMCodes: the detective bureau. Eight to twelve people who are nobody's player and nobody's resident, over a seed merchant's, with a file on whichever of the big gangs (Underworld.php) has been busiest.
 *
 * A CASE IS MADE OF WHAT HAPPENED. uw_bureau_read() looks at what is new since the last time: robberies that were done (v4_big_jobs), wars (v4_wars), the public record (v4_power_log), and what the other parts of the
 * underworld say of themselves (uw_happened()). Each thing is a piece with its line and the number it came from. A piece is worth more to a good officer and more still when it has been worked on, and less every day after
 * the first week. `evidence` is never kept by itself: it is what the pieces that are left come to, uw_bureau_weigh().
 *
 *   open    a file and a name for it               build    pieces, legwork, and now and then an envelope for the detective
 *   warrant enough of it, and a door to go through (never told)      raid     uw_raid(): a few of them to the cells, and a part of the kitty fined
 *   charge  who, and with what: the best pieces    trial    two or three days before seven residents. Witnesses forget. Jurors are offered things
 *   closed  convicted, acquitted, or dropped for a reason that can be said
 *
 * THE BENT ONES. A gang that can pay offers a detective an envelope: out of its kitty, into their purse. The honest ones put it in the file. The others lose things out of it, and are paid again for each. Every loss is
 * noticed by somebody (`sus`); the bureau looks into itself, and whoever looks may be bent too. One who is found out goes on the record, the purse is fined and the envelope is a piece in the file.
 *
 * NOBODY WHO PLAYS. Files are only on residents' gangs that think, and nothing is taken from one unless uw_free() says so, twice. Where a player has come into the gang, or asks to, or stands behind its president, the case waits, and after
 * three days it is put away. Whoever a player counts on is not taken. The players' own law (Law.php) knows nothing of any of this.
 *
 * MONEY. The kitty is the only money that is touched, never the vault. What a raid, a verdict or an inquiry takes goes where the fines of the police go when they go round a city (big_crackdown()): it is gone, and in the
 * residents' book under 'fines'. What a bent officer retires on is 'living'. A juror's present goes into the juror's pocket.
 *
 * Locks: people by number, gangs by number, then a case, then an officer.
 */
const MCC_BUREAU_EVERY = 1200;                  // one thing about one case
const MCC_BUREAU_SIZE = [8, 9, 12];             // fewer than the first and somebody is hired; it begins with the second; and never more than the last
const MCC_BUREAU_LIVE = [3, 4];                 // one case for every so many officers, and so many at most
const MCC_BUREAU_NEW = [86400, 2 * 86400];      // from one file being opened to the next
const MCC_BUREAU_REST = 12 * 86400;             // a gang that has had one is left alone so long
const MCC_BUREAU_LOOK = [8 * 3600, 14 * 3600];  // how often an officer gets round to a file
const MCC_BUREAU_FRESH = [6, 8];                // a piece is good for so many days, and then worth so many in a hundred less each day
const MCC_BUREAU_NEXT = 0.88;                   // each piece after the best counts for so much of the one before
const MCC_BUREAU_ASKS = 4 * 86400;              // so long are questions asked before anybody goes to a judge
const MCC_BUREAU_SURE = 58;                     // what a juror wants to be sure, more or less
const MCC_BUREAU_PIECES = 14;                   // in one file
const MCC_BUREAU_WARRANT = 48;                  // evidence for a warrant...
const MCC_BUREAU_CHARGE = 48;                   // ...and for a charge
const MCC_BUREAU_HELD = 3 * 86400;              // a case waits so long for a gang that is to be left alone
const MCC_BUREAU_LONG = 24 * 86400;             // and no file is open for longer than this without a raid
const MCC_BUREAU_SEIZE = [10, 20];              // in a hundred of the kitty, by a raid
const MCC_BUREAU_FINE = 15;                     // in a hundred of the kitty, by a judge
const MCC_BUREAU_TERM = [360, 600];             // minutes for a president: as long as anybody of theirs is ever put away for (MCC_LIFE_FALL, MCC_STRING_CELL)
const MCC_BUREAU_JURY = 7;
const MCC_BUREAU_RANKS = [5, 4, 3, 3, 2, 2, 1, 1, 1];            // who there is on the first day
/** What a thing that happened is worth in a file, before anybody has worked on it. */
const MCC_BUREAU_POINTS = ['job' => 9, 'caught' => 13, 'war' => 7, 'won' => 6, 'cover' => 8, 'betrayed' => 10, 'plan' => 8, 'risen' => 6, 'split' => 6, 'coup' => 5, 'merged' => 3, 'rounds' => 5, 'offer' => 9, 'bent' => 20, 'jury' => 12];
/** The lines of the public record that are read: kind => what it is in a file. Robberies and the beginnings of wars come from their own tables. */
const MCC_BUREAU_RECORD = ['won' => 'won', 'split' => 'split', 'coup' => 'coup', 'merged' => 'merged', 'crackdown' => 'rounds'];

/* ---- luck, and words ---- */

/** So many times in a hundred. $what: a name for it, so that a test can say how it goes. */
function uw_bureau_luck(string $what, int $percent): bool
{
    return $GLOBALS['mcc_bureau_luck'][$what] ?? (random_int(1, 100) <= $percent);
}

/** Line $n of a key, round and round, so that two cases after each other are not told in the same words. */
function uw_bureau_line(string $key, int $n, array $with = []): string
{
    static $words = null;
    $words ??= require dirname(__DIR__) . '/underworld/bureau.php';
    $all = count($words[$key]);
    for ($more = 0; ; $more++) {
        for ($i = 0; crc32("{$n}/{$i}") % $all !== ($n + $more) % $all; $i++) {
        }
        $line = uw_line('bureau', $key, "{$n}/{$i}", $with);
        if (strlen($line) <= 240 || $more >= $all) {     // with long names in it, one of the others may be short enough
            return $line;
        }
    }
}

/** The words of a piece when it is read out as a charge. */
function uw_bureau_charge(array $p): string
{
    static $words = null;
    $words ??= require dirname(__DIR__) . '/underworld/bureau.php';
    $p['kind'] = in_array($p['kind'], ['ear', 'tip'], true) ? 'rounds' : $p['kind'];      // nobody is to hear that somebody of theirs talked, or rang
    $key = isset($words['charge_' . $p['kind']]) ? 'charge_' . $p['kind'] : 'charge_other';
    return uw_line('bureau', $key, "{$p['kind']}/{$p['ref']}/{$p['at']}", ['what' => $p['what'] ?? '']);
}

/* ---- who works there ---- */

function uw_cop_row(array $r): array
{
    foreach (['id', 'rank', 'skill', 'nerve', 'city', 'bent', 'purse', 'since', 'won', 'lost'] as $k) {
        $r[$k] = (int)$r[$k];
    }
    $r['st'] = uw_unpack($r['st']) + ['tired' => 0, 'sus' => 0];
    return $r;
}

/** Everybody on duty, the chief first: id => their row, with 'st' unpacked. `bent` and `purse` are nobody's business but the owner's: uw_cop_shown(). */
function uw_cops(): array
{
    global $db;
    return array_column(array_map(uw_cop_row(...), $db->all("SELECT * FROM `v4_uw_cops` WHERE `state` = 'on' ORDER BY `rank` DESC, `skill` DESC, `id`")), null, 'id');
}

/** One of them, whether they are still there or not (`state`: on, retired or sacked), or null. */
function uw_cop(int $id): ?array
{
    global $db;
    $r = $db->row('SELECT * FROM `v4_uw_cops` WHERE `id` = ?', [$id]);
    return $r === null ? null : uw_cop_row($r);
}

function uw_cop_title(?array $c): string
{
    static $words = null;
    $words ??= (require dirname(__DIR__) . '/underworld/bureau.php')['rank'];
    return $c === null ? 'Somebody at the bureau' : $words[max(1, min(5, $c['rank'])) - 1] . ' ' . $c['name'];
}

/** An officer as they are shown. $all: with what the city may not know. */
function uw_cop_shown(array $c, bool $all): array
{
    $tired = $c['st']['tired'];
    return ['id' => $c['id'], 'name' => $c['name'], 'title' => uw_cop_title($c), 'rank' => $c['rank'], 'city' => $c['city'], 'since' => $c['since'], 'state' => $c['state'], 'won' => $c['won'], 'lost' => $c['lost'],
        'looks' => $tired >= 70 ? 'asleep on their feet' : ($tired >= 40 ? 'tired' : 'awake')]
        + ($all ? ['skill' => $c['skill'], 'nerve' => $c['nerve'], 'tired' => $tired, 'bent' => $c['bent'], 'purse' => $c['purse'], 'sus' => $c['st']['sus'], 'asked' => $c['st']['inq'] ?? null] : []);
}

/** How good they are today. */
function uw_cop_skill(?array $c): int
{
    return $c === null ? 30 : (int)round($c['skill'] * (1 - $c['st']['tired'] / 250));
}

/** Change what is said of an officer in `st`, and anything else of theirs, under their lock: $do(array &$c). False when they have gone. */
function uw_cop_with(int $id, callable $do): bool
{
    global $db;
    return $db->transaction(function () use ($db, $id, $do): bool {
        $r = $db->row("SELECT * FROM `v4_uw_cops` WHERE `id` = ? AND `state` = 'on' FOR UPDATE", [$id]);
        if ($r === null) {
            return false;
        }
        $c = uw_cop_row($r);
        $do($c);
        $c['st']['tired'] = max(0, min(100, $c['st']['tired']));
        $c['st']['sus'] = max(0, min(100, $c['st']['sus']));
        $db->exec('UPDATE `v4_uw_cops` SET `rank` = ?, `skill` = ?, `nerve` = ?, `bent` = ?, `purse` = ?, `state` = ?, `won` = ?, `lost` = ?, `st` = ? WHERE `id` = ?', [$c['rank'], $c['skill'], $c['nerve'], $c['bent'], $c['purse'], $c['state'], $c['won'], $c['lost'], uw_pack($c['st']), $id]);
        return true;
    });
}

/** Somebody new. A name that nobody at the bureau has had and that no account has. Returns their number, or 0. */
function uw_cop_hire(int $rank, int $city, int $now): int
{
    global $db;
    $words = require dirname(__DIR__) . '/underworld/bureau.php';
    $had = array_column($db->all('SELECT `name` FROM `v4_uw_cops`'), 'name');
    $last = array_map(fn (string $n): string => substr($n, strrpos($n, ' ') + 1), $had);
    $free = array_values(array_diff($words['last'], $last)) ?: $words['last'];
    for ($i = 0; $i < 20; $i++) {
        $name = $words['first'][random_int(0, count($words['first']) - 1)] . ' ' . $free[random_int(0, count($free) - 1)];
        if (!in_array($name, $had, true) && $db->value('SELECT 1 FROM `users` WHERE `username` = ? LIMIT 1', [$name]) === null) {
            return $db->insert('v4_uw_cops', ['name' => $name, 'rank' => $rank, 'skill' => min(95, 28 + 9 * $rank + random_int(0, 18)), 'nerve' => random_int(20, 90), 'city' => $city, 'since' => $now, 'st' => uw_pack(['tired' => 0, 'sus' => 0])]);
        }
    }
    return 0;
}

/** The city that has big gangs and the fewest officers to look at them. $cops: who there is. */
function uw_cop_city(array $cops): int
{
    $n = [];
    foreach (uw_gangs() as $g) {
        $n[$g['city']] = ($n[$g['city']] ?? 0) + 1;
    }
    foreach ($cops as $c) {
        isset($n[$c['city']]) && $n[$c['city']] -= 2;
    }
    arsort($n);
    return (int)(array_key_first($n) ?? 0);
}

/** The bureau opens, if there is none and there is anybody to look at. Whether there is one now. */
function uw_bureau_found(int $now): bool
{
    global $db;
    if ($db->value("SELECT 1 FROM `v4_uw_cops` WHERE `state` = 'on' LIMIT 1") !== null) {
        return true;
    }
    if (!uw_gangs()) {
        return false;
    }
    return $db->transaction(function () use ($db, $now): bool {
        // one at a time: whoever comes second finds it open
        $db->run('INSERT IGNORE INTO `v4_uw_marks` (`key`, `next`, `st`) VALUES (?, ?, ?)', ['desk', $now + 86400, uw_pack([])]);
        $db->value('SELECT `next` FROM `v4_uw_marks` WHERE `key` = ? FOR UPDATE', ['desk']);
        if ($db->value("SELECT 1 FROM `v4_uw_cops` WHERE `state` = 'on' LIMIT 1 LOCK IN SHARE MODE") !== null) {
            return true;
        }
        $in = [];
        foreach (MCC_BUREAU_RANKS as $rank) {            // some of them have been at it for years, somewhere else
            $in[] = ['city' => uw_cop_city($in), 'id' => uw_cop_hire($rank, uw_cop_city($in), $now - random_int(0, 50) * 86400)];
        }
        uw_note('bureau', uw_bureau_line('founded', $in[0]['id'], ['n' => count($in), 'chief' => (string)uw_cop($in[0]['id'])['name']]), ['open' => 2]);
        return true;
    });
}

/**
 * Up, down, or out ($rank 0). There is one chief: whoever had that office before goes back to being a superintendent. Null, or why not.
 */
function uw_cop_rank(int $id, int $rank): ?string
{
    global $db;
    if ($rank < 0 || $rank > 5) {
        return 'There is no such rank.';
    }
    if ($rank === 0) {
        return uw_cop_out($id, 'retired', time());
    }
    return $db->transaction(function () use ($db, $id, $rank): ?string {
        $all = array_column($db->all("SELECT * FROM `v4_uw_cops` WHERE `state` = 'on' ORDER BY `id` FOR UPDATE"), null, 'id');
        if (!isset($all[$id])) {
            return 'There is nobody of that name at the bureau now.';
        }
        $was = uw_cop_row($all[$id]);
        if ($was['rank'] === $rank) {
            return "{$was['name']} is that already.";
        }
        $rank === 5 && $db->exec("UPDATE `v4_uw_cops` SET `rank` = 4 WHERE `rank` = 5 AND `state` = 'on'");
        $is = ['rank' => $rank] + $was;
        $is['st']['up_at'] = time();
        $db->exec('UPDATE `v4_uw_cops` SET `rank` = ?, `skill` = LEAST(95, `skill` + ?), `st` = ? WHERE `id` = ?', [$rank, $rank > $was['rank'] ? 3 : 0, uw_pack($is['st']), $id]);
        $rank > $was['rank'] && uw_note('bureau', uw_bureau_line('up', $id + $rank, ['was' => uw_cop_title($was), 'cop' => uw_cop_title($is), 'who' => $was['name'], 'rank' => explode(' ', uw_cop_title($is))[0]]), ['open' => 1, 'city' => $was['city']]);
        $rank < $was['rank'] && uw_note('bureau', uw_cop_title($was) . ' is ' . uw_cop_title($is) . ' now, and has been told to be glad of it', ['city' => $was['city']]);          // nobody is told, and whose hand it was is said by whoever did it
        return null;
    });
}

/** Somebody leaves: 'retired' or 'sacked'. Their files go to somebody else, and what is in the purse is spent, or fined. */
function uw_cop_out(int $id, string $how, int $now): ?string
{
    global $db;
    return $db->transaction(function () use ($db, $id, $how, $now): ?string {
        $cases = $db->all('SELECT `id`, `gang`, `city` FROM `v4_uw_cases` WHERE `cop` = ? AND `ended` = 0 ORDER BY `id` FOR UPDATE', [$id]);      // a case before an officer, here as everywhere
        $purse = 0;
        $who = null;
        if (!uw_cop_with($id, function (array &$c) use ($how, $now, &$purse, &$who): void {
            [$purse, $who] = [$c['purse'], $c];
            [$c['purse'], $c['state'], $c['st']['out']] = [0, $how, $now];
        })) {
            return 'There is nobody of that name at the bureau now.';
        }
        $purse > 0 && resident_book($how === 'sacked' ? 'fines' : 'living', -$purse);
        $left = uw_cops();
        foreach ($cases as $x) {
            $to = uw_cop_for((int)$x['city'], $left);
            $db->exec('UPDATE `v4_uw_cases` SET `cop` = ? WHERE `id` = ?', [$to['id'] ?? 0, (int)$x['id']]);
        }
        if ($how === 'sacked') {
            $gang = $who['bent'];
            uw_note('bureau', uw_bureau_line('found', $id, ['cop' => uw_cop_title($who), 'gang' => uw_name($gang), 'sum' => money_formatter($purse)]), ['open' => 2, 'gang' => $gang, 'city' => $who['city'], 'money' => $purse]);
        } else {
            uw_note('bureau', uw_bureau_line('retired', $id, ['cop' => uw_cop_title($who), 'days' => max(1, intdiv($now - $who['since'], 86400))]), ['open' => 1, 'city' => $who['city']]);
            $purse > 0 && uw_note('bent', "{$who['name']} took " . money_formatter($purse) . ' into retirement, and nobody has asked where from', ['gang' => $who['bent'], 'money' => $purse]);
        }
        return null;
    });
}

/** Who gets a file in this city: the one with the fewest, then one who works there, then the best. Never the chief while there is anybody else. $cops: uw_cops(). $not: this one does not. */
function uw_cop_for(int $city, array $cops, int $not = 0): ?array
{
    $has = array_count_values(array_column(uw_cases(), 'cop'));
    unset($cops[$not]);
    uasort($cops, fn (array $a, array $b): int => [$has[$a['id']] ?? 0, $a['rank'] === 5, $a['rank'] === 1, $a['city'] !== $city, -uw_cop_skill($a), $a['id']] <=> [$has[$b['id']] ?? 0, $b['rank'] === 5, $b['rank'] === 1, $b['city'] !== $city, -uw_cop_skill($b), $b['id']]);
    return $cops ? reset($cops) : null;
}

/* ---- the files ---- */

function uw_case_row(array $r): array
{
    foreach (['id', 'gang', 'cop', 'city', 'evidence', 'began', 'next', 'ended'] as $k) {
        $r[$k] = (int)$r[$k];
    }
    unset($r['slot']);
    $r['st'] = uw_unpack($r['st']) + ['pieces' => [], 'hist' => []];
    return $r;
}

/** The live case on a gang, with 'st' unpacked, or null. */
function uw_case(int $gang): ?array
{
    global $db;
    $r = $db->row('SELECT * FROM `v4_uw_cases` WHERE `slot` = ?', [$gang]);
    return $r === null ? null : uw_case_row($r);
}

/** Every live case, by gang. */
function uw_cases(): array
{
    global $db;
    return array_column(array_map(uw_case_row(...), $db->all('SELECT * FROM `v4_uw_cases` WHERE `ended` = 0 ORDER BY `id`')), null, 'gang');
}

/** What part of a piece is left at $now, in a hundred: all of it for some days, and then less every day. One that has been lost is worth nothing. */
function uw_bureau_left(array $p, int $now): int
{
    [$days, $less] = MCC_BUREAU_FRESH;
    return !empty($p['gone']) ? 0 : max(0, 100 - $less * max(0, intdiv($now - ($p['at'] ?: $now), 86400) - $days));
}

/** What the pieces come to, 0 to 100: the best of them whole, and each after it a little less, for a judge has only so much of an afternoon. */
function uw_bureau_weigh(array $pieces, int $now): int
{
    $worth = array_map(fn (array $p): float => $p['points'] * uw_bureau_left($p, $now) / 100, $pieces);
    rsort($worth);
    $sum = 0;
    foreach ($worth as $i => $n) {
        $sum += $n * MCC_BUREAU_NEXT ** $i;
    }
    return (int)min(100, round($sum));
}

/** A piece for a file. `at` 0 is put right when it is put anywhere (uw_bureau_put()): whoever brought it need not know the time. `open`: the city could have read it. */
function uw_bureau_piece(string $kind, int $points, string $line, string $what = '', int $ref = 0, bool $open = true, int $at = 0): array
{
    return ['kind' => substr($kind, 0, 10), 'points' => max(1, min(30, $points)), 'line' => substr($line, 0, 200), 'what' => substr($what, 0, 90), 'ref' => $ref, 'open' => $open ? 1 : 0, 'at' => $at];
}

/** Put pieces with others: none twice, the best kept when there are too many. Two of a kind on one day are the same thing, unless both have a number to tell them apart. A call from a box (tip) says the same whenever it comes. */
function uw_bureau_join(array $have, array $new, int $most): array
{
    foreach ($new as $p) {
        foreach ($have as $h) {
            if ($h['kind'] === $p['kind'] && ($p['ref'] > 0 && $h['ref'] > 0 ? $h['ref'] === $p['ref'] : (($h['line'] === $p['line'] && $p['kind'] !== 'tip') || ($p['kind'] !== 'ear' && abs(($h['at'] ?: $p['at']) - ($p['at'] ?: $h['at'])) < 43200)))) {
                continue 2;
            }
        }
        $have[] = $p;
    }
    while (count($have) > $most) {
        $least = array_keys($have)[0];
        foreach ($have as $i => $p) {
            $worth = fn (array $x): int => !empty($x['gone']) ? 0 : $x['points'];
            $worth($p) < $worth($have[$least]) && $least = $i;
        }
        unset($have[$least]);
    }
    return array_values($have);
}

/** Work on a live case under its lock: $do(array &$c). What it leaves is kept, and the evidence is weighed again. Null when it is not live. */
function uw_bureau_with(int $id, int $now, callable $do): mixed
{
    global $db;
    return $db->transaction(function () use ($db, $id, $now, $do): mixed {
        $r = $db->row('SELECT * FROM `v4_uw_cases` WHERE `id` = ? AND `ended` = 0 FOR UPDATE', [$id]);
        if ($r === null) {
            return null;
        }
        $c = uw_case_row($r);
        $out = $do($c);
        uw_bureau_keep($c, $now);
        return $out;
    });
}

/** Keep a case that is locked. */
function uw_bureau_keep(array &$c, int $now): void
{
    global $db;
    foreach ($c['st']['pieces'] as &$p) {
        $p['at'] = $p['at'] ?: $now;
    }
    unset($p);
    $c['evidence'] = uw_bureau_weigh($c['st']['pieces'], $now);
    $c['st']['hist'] = array_slice($c['st']['hist'], -14);
    $db->exec('UPDATE `v4_uw_cases` SET `slot` = IF(? > 0, NULL, `slot`), `cop` = ?, `stage` = ?, `evidence` = ?, `next` = ?, `ended` = ?, `how` = ?, `st` = ? WHERE `id` = ?', [$c['ended'], $c['cop'], $c['stage'], $c['evidence'], $c['next'], $c['ended'], $c['how'], uw_pack($c['st']), $c['id']]);
}

/** Something that happened in a case: in its own history, and in the book. $open: how loud the city hears it, 0 for not at all. $kind: the kind of line, a secret one when it is one. */
function uw_bureau_says(array &$c, int $now, string $line, int $open = 0, string $kind = 'case', array $more = []): void
{
    $c['st']['hist'][] = [$now, $line, $open > 0 ? 1 : 0];
    uw_note($open > 0 ? $kind : ($kind === 'case' ? 'tell' : $kind), $line, ['open' => $open, 'gang' => $c['gang'], 'city' => $c['city']] + $more);
}

/** What every line about a case may want in it. */
function uw_bureau_names(array $c, array $more = []): array
{
    return $more + ['gang' => uw_name($c['gang']), 'name' => $c['name'], 'cop' => uw_cop_title(uw_cop($c['cop'])), 'city' => city_name($c['city']), 'boss' => (string)($c['st']['boss_name'] ?? '')];
}

/** Open a file on a gang. $why is for the owner's room alone. Null, or why not. */
function uw_case_open(int $gang, int $now, string $why): ?string
{
    global $db;
    $g = uw_gang($gang);
    if ($g === null) {
        return 'The bureau only looks at the big gangs of residents.';
    }
    if ($g['boss'] === 0) {
        return 'Nobody has the chair there. There is nobody to put on the front of the file.';
    }
    if (uw_case($gang) !== null) {
        return 'There is a file on them already.';
    }
    if (($no = uw_free([$gang])) !== null) {
        return $no;
    }
    if (!uw_bureau_found($now)) {
        return 'There is no bureau.';
    }
    $cop = uw_cop_for($g['city'], uw_cops());
    if ($cop === null) {
        return 'There is nobody at the bureau to do it.';
    }
    $words = require dirname(__DIR__) . '/underworld/bureau.php';
    $since = (int)$db->value('SELECT MAX(`ended`) FROM `v4_uw_cases` WHERE `gang` = ?', [$gang], 0);
    $pieces = array_values(array_filter($g['st']['desk'] ?? [], fn (array $p): bool => $p['at'] === 0 || ($p['at'] >= $since && uw_bureau_left($p, $now) > 0)));
    return $db->transaction(function () use ($db, $gang, $g, $cop, $now, $why, $words, $pieces): ?string {
        $n = (int)$db->value('SELECT MAX(`id`) FROM `v4_uw_cases`', [], 0) + 1;
        $name = 'Operation ' . $words['adj'][$n * 5 % count($words['adj'])] . ' ' . $words['noun'][$n * 12 % count($words['noun'])];
        if ($db->exec("INSERT IGNORE INTO `v4_uw_cases` (`slot`, `gang`, `name`, `cop`, `city`, `stage`, `began`, `next`, `st`) VALUES (?, ?, ?, ?, ?, 'open', ?, ?, ?)", [$gang, $gang, $name, $cop['id'], $g['city'], $now, $now + random_int(...MCC_BUREAU_LOOK), uw_pack(['why' => substr($why, 0, 200)])]) !== 1) {
            return 'There is a file on them already.';
        }
        uw_bureau_with((int)$db->prepared_insert_id, $now, function (array &$c) use ($pieces, $now): void {
            $c['st']['pieces'] = uw_bureau_join([], $pieces, MCC_BUREAU_PIECES);
            $n = count($c['st']['pieces']);
            uw_bureau_says($c, $now, uw_bureau_line($n > 1 ? 'opened' : 'opened_bare', $c['id'], uw_bureau_names($c, ['n' => $n])), 1);
        });
        uw_gang_mark($gang, 'desk', null);
        return null;
    });
}

/**
 * Something for the file on a gang: $points 1 to 30 as it is, $ref where it is on the public record (v4_power_log), or 0 for what only the bureau knows. Without a live case it lies on the desk, where it counts when the bureau
 * thinks about whom to look at next. False when it is known already, when the trial has begun, or when it is not a gang the bureau looks at.
 */
function uw_case_add(int $gang, string $kind, int $points, string $line, int $ref = 0): bool
{
    return uw_bureau_put($gang, [uw_bureau_piece($kind, $points, $line, '', $ref, $ref > 0)], time());
}

/** Pieces into the file, or on the desk. Whether any of them was new. $g: uw_gang(), when it is known. */
function uw_bureau_put(int $gang, array $pieces, int $now, ?array $case = null, ?array $g = null): bool
{
    $pieces = array_map(fn (array $p): array => ['at' => $p['at'] ?: $now] + $p, $pieces);       // it has a day from here on: on the desk it grows old as it does in a file, and it is not the same as one of last week
    $case ??= uw_case($gang);
    if ($case !== null) {
        return uw_bureau_with($case['id'], $now, function (array &$c) use ($pieces): bool {
            if ($c['stage'] === 'trial') {
                return false;
            }
            $was = $c['st']['pieces'];
            $c['st']['pieces'] = uw_bureau_join($was, $pieces, MCC_BUREAU_PIECES);
            return $c['st']['pieces'] !== $was;
        }) ?? false;
    }
    $g ??= uw_gang($gang);
    if ($g === null) {
        return false;
    }
    $was = $g['st']['desk'] ?? [];
    $is = uw_bureau_join(array_values(array_filter($was, fn (array $p): bool => uw_bureau_left($p, $now) > 20)), $pieces, 6);
    $is !== $was && uw_gang_mark($gang, 'desk', $is);
    return $is !== $was;
}

/** Close a case that is locked. $how: convicted, acquitted, dropped or gone. */
function uw_bureau_shut(array &$c, string $how, int $now): void
{
    [$c['stage'], $c['st']['at'], $c['ended'], $c['how']] = ['closed', $c['stage'], $now, $how];
}

/** Put a case away. $why is for the owner's room; what the city is told is the bureau's own way of saying nothing. False when there is none. */
function uw_case_drop(int $gang, string $why, int $now): bool
{
    $c = uw_case($gang);
    return $c !== null && uw_bureau_with($c['id'], $now, function (array &$c) use ($why, $now): bool {
        uw_bureau_shut($c, 'dropped', $now);
        $c['st']['over'] = substr($why, 0, 200);
        uw_bureau_says($c, $now, uw_bureau_line($c['st']['quiet'] ?? 'shelved', $c['id'], uw_bureau_names($c)), 1);
        $why !== '' && uw_note('tell', "{$c['name']} was put away: {$why}", ['gang' => $c['gang'], 'city' => $c['city']]);
        return true;
    }) === true;
}

/* ---- what happened ---- */

/**
 * What is new since the last look, as pieces by gang. $st: the bureau's own marks (power, war, job), moved on. $gangs: uw_gangs(). Three short queries, each by a number or an index, however long the record is.
 * A line that has a player, or a players' gang, on the other end is left where it is.
 */
function uw_bureau_read(array &$st, int $now, array $gangs): array
{
    global $db;
    if (!$gangs) {
        return [];
    }
    $real = time();
    $top = (int)$db->value('SELECT MAX(`id`) FROM `v4_power_log`', [], 0);
    $st['power'] ??= ((int)$db->value('SELECT MIN(`id`) FROM `v4_power_log` WHERE `at` >= ?', [$real - 2 * 86400], 0) ?: $top + 1) - 1;
    $st['war'] ??= (int)$db->value("SELECT MIN(`id`) FROM `v4_wars` WHERE `state` = 'on'", [], 0) - 1;
    $st['war'] < 0 && $st['war'] = (int)$db->value('SELECT MAX(`id`) FROM `v4_wars`', [], 0);
    $st['job'] ??= $real - 2 * 86400;
    $in = implode(', ', array_keys($gangs));
    $new = [];
    $rows = $top <= $st['power'] ? [] : $db->all('SELECT `id`, `kind`, `gang`, `other`, `line` FROM `v4_power_log` WHERE `id` > ? AND `id` <= ? AND (`gang` IN (' . $in . ") OR `other` IN ({$in})) AND `kind` IN ('" . implode("', '", array_keys(MCC_BUREAU_RECORD)) . "') ORDER BY `id` DESC LIMIT 40", [$st['power'], $top]);
    $st['power'] = max($st['power'], $top);
    $people = array_filter(array_map(fn (array $r): int => in_array($r['kind'], ['coup', 'merged'], true) ? (int)$r['other'] : 0, $rows));
    $players = $people ? array_flip(array_map('intval', array_column($db->all('SELECT `userid` FROM `users` WHERE `user_level` <> 0 AND `userid` IN (' . implode(', ', $people) . ')'), 'userid'))) : [];
    $wars = $db->all("SELECT `id`, `a`, `b` FROM `v4_wars` WHERE `id` > ? AND (`a` IN ({$in}) OR `b` IN ({$in})) ORDER BY `id` LIMIT 40", [$st['war']]);
    $st['war'] = $wars ? (int)end($wars)['id'] : $st['war'];
    $others = [...array_map(fn (array $r): int => $r['kind'] === 'won' ? (int)$r['other'] : 0, $rows), ...array_map('intval', [...array_column($wars, 'a'), ...array_column($wars, 'b')])];
    $theirs = array_filter($others) ? array_flip(array_map('intval', array_column($db->all('SELECT `gang` FROM `v4_resident_gangs` WHERE `gang` IN (' . implode(', ', array_filter($others)) . ')'), 'gang'))) : [];
    foreach (array_reverse($rows) as $r) {
        [$gang, $other, $kind] = [(int)$r['gang'], (int)$r['other'], MCC_BUREAU_RECORD[$r['kind']]];
        if ($kind === 'split') {
            $gang = $other;                              // the line belongs to the new gang, and the piece to the one they walked out of
        }
        if (!isset($gangs[$gang]) || ($kind !== 'split' && isset($players[$other])) || ($kind === 'won' && !isset($theirs[$other]))) {
            continue;
        }
        $new[$gang][] = uw_bureau_piece($kind, MCC_BUREAU_POINTS[$kind], trim(str_replace([' (residents)', ' (resident)'], '', (string)$r['line'])), $kind === 'won' ? uw_name($other) : '', (int)$r['id'], true, $now);
    }
    foreach ($wars as $w) {
        foreach ([[(int)$w['a'], (int)$w['b'], 0], [(int)$w['b'], (int)$w['a'], -3]] as [$us, $them, $less]) {         // whoever began it has more to answer for
            if (isset($gangs[$us], $theirs[$them])) {
                $what = uw_name($them);
                $new[$us][] = uw_bureau_piece('war', MCC_BUREAU_POINTS['war'] + $less, uw_bureau_line('piece_war', (int)$w['id'], ['gang' => $gangs[$us]['name'], 'what' => $what]), $what, (int)$w['id'], true, $now);
            }
        }
    }
    $upto = $real - 5;                                   // and not the second that is still going on
    foreach ($db->all("SELECT `id`, `gang`, `name`, `state`, `took`, `city` FROM `v4_big_jobs` WHERE `state` IN ('won', 'lost') AND `due` > ? AND `ended` > ? AND `ended` <= ? AND `gang` IN ({$in}) ORDER BY `ended` LIMIT 40", [$st['job'] - 3 * 86400, $st['job'], $upto]) as $j) {
        $kind = $j['state'] === 'won' ? 'job' : 'caught';
        if ($kind === 'job' && (int)$j['took'] === 0) {
            continue;                                    // a sandwich
        }
        $gang = (int)$j['gang'];
        $new[$gang][] = uw_bureau_piece($kind, MCC_BUREAU_POINTS[$kind] + ($j['took'] >= 100000 ? 4 : 0), uw_bureau_line("piece_{$kind}", (int)$j['id'], ['gang' => $gangs[$gang]['name'], 'what' => $j['name'], 'sum' => money_formatter((int)$j['took'])]), (string)$j['name'], (int)$j['id'], true, $now);
    }
    $st['job'] = max($st['job'], $upto);
    return $new;
}

/** A thing that happened is worth as much as the officer who has the file makes of it. */
function uw_bureau_worth(array $pieces, ?array $cop): array
{
    return array_map(fn (array $p): array => ['points' => max(1, (int)round($p['points'] * (60 + uw_cop_skill($cop)) / 110))] + $p, $pieces);
}

/** Something another part of the underworld did, for the file or the desk. */
function uw_bureau_heard(int $gang, string $kind, string $what, int $n): void
{
    $g = uw_gang($gang);
    $g !== null && uw_bureau_put($gang, [uw_bureau_piece($kind, MCC_BUREAU_POINTS[$kind], uw_bureau_line("piece_{$kind}", $n, ['gang' => $g['name'], 'what' => $what]), $what)], time(), null, $g);
}

/* ---- one look at one case ---- */

/** Whether anything may be done to this gang now. While a player is about, the case waits; and it does not wait for ever. */
function uw_bureau_may(array $c, int $now): bool
{
    $no = uw_free([$c['gang']]);
    if ($no === null) {
        !empty($c['st']['held']) && uw_bureau_with($c['id'], $now, function (array &$c): void {
            unset($c['st']['held']);
        });
        return true;
    }
    if (!empty($c['st']['held']) && $now - $c['st']['held'] >= MCC_BUREAU_HELD) {
        uw_case_drop($c['gang'], $no, $now);
        return false;
    }
    uw_bureau_with($c['id'], $now, function (array &$c) use ($now): void {
        $c['st']['held'] ??= $now;
        $c['next'] = $now + 8 * 3600;
    });
    return false;
}

/** One case has its turn, whatever stage it is at. Returns the stage it is at after it, for the tests. */
function uw_bureau_turn(array $c, int $now): string
{
    global $db;
    $db->exec('UPDATE `v4_uw_cases` SET `next` = ? WHERE `id` = ? AND `ended` = 0', [$now + 3600, $c['id']]);        // before it starts: one that goes wrong does not hold up the others
    if (uw_bureau_may($c, $now)) {
        $cop = uw_cop($c['cop']);
        if ($cop === null || $cop['state'] !== 'on') {
            $cop = uw_cop_for($c['city'], uw_cops());
            $db->exec('UPDATE `v4_uw_cases` SET `cop` = ? WHERE `id` = ?', [$cop['id'] ?? 0, $c['id']]);
        }
        match ($c['stage']) {
            'open', 'build' => uw_bureau_build($c, $cop, $now),
            'warrant' => uw_bureau_knock($c, $now),
            'raid' => uw_bureau_accuse($c, $cop, $now),
            'charge' => uw_bureau_jury($c, $now),
            'trial' => uw_bureau_court($c, $cop, $now),
            default => null,
        };
    }
    return (string)$db->value('SELECT `stage` FROM `v4_uw_cases` WHERE `id` = ?', [$c['id']], '');
}

/** An officer and a file: what the shopkeepers say, some legwork, an envelope or two, and whether there is enough of it. */
function uw_bureau_build(array $c, ?array $cop, int $now): void
{
    global $db;
    if (uw_bureau_envelope($c, $cop, $now)) {
        $cop = uw_cop($c['cop']);
    }
    $paid = $cop !== null && $cop['bent'] === $c['gang'];
    $shop = null;
    if (!$paid && ($c['st']['shops'] ?? 0) < $now - 5 * 86400) {
        $r = $db->row('SELECT `city`, COUNT(*) AS `n` FROM `v4_big_covers` WHERE `gang` = ? GROUP BY `city` ORDER BY `n` DESC, `city` LIMIT 1', [$c['gang']]);
        $shop = $r === null ? null : [(int)$r['n'], city_name((int)$r['city'])];
    }
    // somebody of theirs who would talk to this officer, if there is nobody yet (UnderworldHouse.php). What they say comes by uw_case_add()
    if (!$paid && $cop !== null && function_exists('uw_ear_plant') && uw_bureau_luck('ear', 12) && !array_filter(uw_ears($c['gang']), fn (array $e): bool => ($e['kind'] ?? '') === 'law')) {
        uw_ear_plant($c['gang'], 'law', $cop['id'], $now);
    }
    $skill = uw_cop_skill($cop);
    $drop = uw_bureau_with($c['id'], $now, function (array &$c) use ($cop, $skill, $paid, $shop, $now): string {
        if ($shop !== null) {
            $what = $shop[0] === 1 ? 'one shop in ' . $shop[1] : "{$shop[0]} shops in {$shop[1]}";
            $old = array_values(array_filter($c['st']['pieces'], fn (array $p): bool => $p['kind'] !== 'cover'));      // the last count of them is the one that counts
            $c['st']['pieces'] = uw_bureau_join($old, uw_bureau_worth([uw_bureau_piece('cover', MCC_BUREAU_POINTS['cover'], uw_bureau_line('piece_cover', $c['id'], ['gang' => uw_name($c['gang']), 'what' => $what, 'city' => $shop[1]]), $what, 0, true, $now)], $cop), MCC_BUREAU_PIECES);
            $c['st']['shops'] = $now;
        }
        // legwork: a name for a face, a time for a name. A good one makes half as much again of a piece, and no more
        $live = array_keys(array_filter($c['st']['pieces'], fn (array $p): bool => empty($p['gone']) && 3 * ($p['worked'] ?? 0) < $p['points']));
        if ($live && !$paid) {
            $i = $live[random_int(0, count($live) - 1)];
            $by = 1 + intdiv($skill, 35);
            $c['st']['pieces'][$i]['points'] += $by;
            $c['st']['pieces'][$i]['worked'] = ($c['st']['pieces'][$i]['worked'] ?? 0) + $by;
        }
        $have = uw_bureau_weigh($c['st']['pieces'], $now);
        $c['next'] = $now + random_int(...MCC_BUREAU_LOOK);
        $days = intdiv($now - $c['began'], 86400);
        if ($c['stage'] === 'open' && count($c['st']['pieces']) > 1) {
            $c['stage'] = 'build';
        }
        if (($have < 12 && $days >= 5) || $now - $c['began'] >= MCC_BUREAU_LONG) {
            $c['st']['quiet'] = 'cold';
            return $have < 12 ? 'What there was has gone stale, and nothing new has come' : 'Three weeks and more, and not enough for a judge';
        }
        // somebody with no nerve wants more of it before they go to a judge
        if (!$paid && $now - $c['began'] >= MCC_BUREAU_ASKS && $have >= MCC_BUREAU_WARRANT + intdiv(60 - ($cop['nerve'] ?? 50), 5)) {
            $c['stage'] = 'warrant';
            $c['next'] = $now + random_int(6 * 3600, 18 * 3600);
            uw_bureau_says($c, $now, uw_bureau_line('warrant', $c['id'], uw_bureau_names($c)), 0);
        }
        return '';
    });
    $drop && uw_case_drop($c['gang'], $drop, $now);
    $cop !== null && uw_cop_with($cop['id'], function (array &$x): void {
        $x['st']['tired'] += 2;
    });
}

/** What an envelope for a detective comes to: a day of the gang's rent, and never more than a twentieth of the kitty. 0 when they cannot afford one. */
function uw_bureau_price(array $g): int
{
    $sum = min(intdiv($g['kitty'], 20), resident_gang_rent($g['members'], $g['near']));
    return $g['broke'] === 0 && $sum >= 2000 ? $sum : 0;
}

/**
 * The gang and the detective who has its file. One who is paid loses something out of it, and is paid again. One who is not may be offered an envelope, and either takes it or puts it in the file. Nobody hears of any of it.
 * Whether anything came of it.
 */
function uw_bureau_envelope(array $c, ?array $cop, int $now): bool
{
    $g = uw_gang($c['gang']);
    if ($g === null || $cop === null || $c['evidence'] < 20) {
        return false;
    }
    $sum = uw_bureau_price($g);
    if ($cop['bent'] === $c['gang']) {
        if ($sum === 0 || !uw_bureau_luck('lose', 45)) {
            return false;                                // nothing in the envelope, nothing on the tram
        }
    } elseif ($cop['bent'] !== 0 || $sum === 0 || ($c['st']['asked'] ?? 0) >= 2 || !uw_bureau_luck('offer', 10 + (['sly' => 14, 'cold' => 7, 'nervy' => 5, 'kind' => -6][$g['temper']] ?? 0))) {
        return false;
    }
    $yes = $cop['bent'] === $c['gang'] || uw_bureau_luck('takes', max(0, 90 - $cop['nerve'] - 6 * $cop['rank']));
    return uw_bureau_paid($c['gang'], $yes ? $sum : 0, function () use ($c, $cop, $g, $sum, $yes, $now): void {
        $new = $cop['bent'] !== $c['gang'];
        uw_bureau_with($c['id'], $now, function (array &$c) use ($cop, $g, $sum, $yes, $new, $now): void {
            $with = ['gang' => $g['name'], 'cop' => $cop['name'], 'sum' => money_formatter($sum)];
            if ($new) {
                $c['st']['asked'] = ($c['st']['asked'] ?? 0) + 1;
            }
            if (!$yes) {
                $c['st']['pieces'] = uw_bureau_join($c['st']['pieces'], uw_bureau_worth([uw_bureau_piece('offer', MCC_BUREAU_POINTS['offer'], uw_bureau_line('piece_offer', $c['id'], ['gang' => $g['name'], 'sum' => money_formatter($sum)]), '', 0, false, $now)], $cop), MCC_BUREAU_PIECES);
                uw_bureau_says($c, $now, uw_bureau_line('offered', $c['id'] + $c['st']['asked'], $with), 0, 'bent', ['money' => $sum]);
                return;
            }
            if ($new) {
                uw_bureau_says($c, $now, uw_bureau_line('took', $c['id'], $with), 0, 'bent', ['money' => $sum]);
                return;
            }
            uw_bureau_lose($c, $now, uw_bureau_line('lost', $c['id'] + count(array_filter($c['st']['pieces'], fn (array $p): bool => !empty($p['gone']))), $with), ['money' => $sum]);
        });
        $yes && uw_cop_with($cop['id'], function (array &$x) use ($c, $sum, $new, $now): void {
            [$x['bent'], $x['purse']] = [$c['gang'], $x['purse'] + $sum];
            $x['st']['sus'] += $new ? 5 : 22;            // somebody always wonders where the box went
            $x['st']['took'] = array_slice([...($x['st']['took'] ?? []), [$now, $c['gang'], $sum]], -8);
        });
    });
}

/** Take $sum out of a kitty and do $do with it, in one transaction, with the gang held and nobody who plays anywhere near it. False when it could not be. */
function uw_bureau_paid(int $gang, int $sum, callable $do): bool
{
    global $db;
    return $db->attempt(function () use ($db, $gang, $sum, $do): bool {
        $db->value('SELECT 1 FROM `gangs` WHERE `gangID` = ? FOR UPDATE', [$gang]);
        if (uw_free([$gang], true) !== null || !uw_kitty($gang, -$sum)) {
            return false;
        }
        $do();
        return true;
    });
}

/** The best piece that is left is not there any more. The case is locked. The piece, or null. */
function uw_bureau_lose(array &$c, int $now, string $how, array $more = []): ?array
{
    $best = null;
    foreach ($c['st']['pieces'] as $i => $p) {
        if (empty($p['gone']) && ($best === null || $p['points'] > $c['st']['pieces'][$best]['points'])) {
            $best = $i;
        }
    }
    if ($best === null) {
        return null;
    }
    $c['st']['pieces'][$best]['gone'] = $now;
    $p = $c['st']['pieces'][$best];
    uw_bureau_says($c, $now, 'Not in the file any more: ' . lcfirst(uw_bureau_charge($p)) . ". {$how}", 0, 'bent', $more);
    return $p;
}

/** The night of the warrant. If it is not to be, it is another night; and after some of those the door has been painted, and they begin again. */
function uw_bureau_knock(array $c, int $now): void
{
    if ($c['evidence'] < MCC_BUREAU_WARRANT - 12) {
        uw_bureau_with($c['id'], $now, function (array &$c) use ($now): void {
            [$c['stage'], $c['next']] = ['build', $now + random_int(...MCC_BUREAU_LOOK)];
            uw_bureau_says($c, $now, 'The judge has read the file again and wants the warrant back', 0);
        });
        return;
    }
    $no = uw_raid($c['gang'], $now);
    $no !== null && uw_bureau_with($c['id'], $now, function (array &$c) use ($no, $now): void {
        $c['st']['nights'] = ($c['st']['nights'] ?? 0) + 1;
        $c['next'] = $now + 12 * 3600;
        if ($c['st']['nights'] >= 5) {
            [$c['stage'], $c['st']['nights']] = ['build', 0];
            uw_bureau_says($c, $now, "The warrant ran out before anybody used it. {$no}", 0);
        }
    });
}

/** Why nobody is to go through a gang's door, or take its president, tonight, or null. For more than uw_free(): a war or a night that somebody else is in as well. */
function uw_bureau_bar(int $gang): ?string
{
    global $db;
    if (string_besieged($gang)) {
        return 'They have a night over a precinct coming.';
    }
    $at = gang_close_gangs($gang);
    return $at && (int)$db->value('SELECT COUNT(*) FROM `v4_resident_gangs` WHERE `gang` IN (' . implode(', ', $at) . ')', [], 0) < count(array_unique($at)) ? 'They are in a war with a gang of players. It is not to be decided from a cell.' : null;
}

/** Which of these residents may be taken away: nobody a player counts on, stands behind, is fighting or has paid for the head of, and nobody on a train. */
function uw_bureau_takes(array $ids, bool $lock = false): array
{
    global $db;
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
    if (!$ids) {
        return [];
    }
    [$free, $busy, $backed] = [uw_unasked($ids), string_busy($ids), string_backed($ids, $lock)];
    $priced = array_flip(array_map('intval', array_column($db->all("SELECT `b`.`target` FROM `v3_bounties` AS `b` INNER JOIN `users` AS `u` ON `u`.`userid` = `b`.`placer` AND `u`.`user_level` <> 0 WHERE `b`.`status` = 'open' AND `b`.`target` IN (" . implode(', ', $ids) . ')'), 'target')));
    return array_values(array_filter($ids, fn (int $id): bool => isset($free[$id]) && !isset($busy[$id]) && !isset($backed[$id]) && !isset($priced[$id])));
}

/**
 * Through the door: a few of them into cells, and a part of the kitty into a bag. It wants a live case that has not come to a charge. Where the detective is paid by them they know the day before, and there is nothing to find.
 * What is taken out of the kitty is a fine like any other the police take from a gang of theirs. Null, or why not.
 */
function uw_raid(int $gang, int $now): ?string
{
    global $db;
    $c = uw_case($gang);
    if ($c === null) {
        return 'There is no file on them, and no judge would sign for a raid without one.';
    }
    if (!in_array($c['stage'], ['open', 'build', 'warrant'], true)) {
        return $c['stage'] === 'raid' ? 'They have only just been through that door.' : 'It has gone to a judge. There is nothing left to raid them for.';
    }
    if (($no = uw_free([$gang]) ?? uw_bureau_bar($gang)) !== null) {
        return $no;
    }
    $cop = uw_cop($c['cop']);
    $dry = $cop !== null && $cop['bent'] === $gang;
    $boss = (int)$db->value('SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` = ?', [$gang], 0);
    $in = array_map('intval', array_column($db->all('SELECT `u`.`userid` FROM `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` AND `r`.`state` = 1 WHERE `u`.`gang` = ? AND `u`.`user_level` = 0 AND `u`.`jail` = 0 AND `u`.`hospital` = 0 AND `u`.`userid` <> ? ORDER BY `u`.`level` DESC, `u`.`userid` LIMIT 60', [$gang, $boss]), 'userid'));
    $most = max(2, min(4, intdiv(count($in), 6)));
    shuffle($in);
    $take = $dry ? [] : array_slice(uw_bureau_takes(array_slice($in, 0, 4 * $most)), 0, $most);
    try {
        $took = $db->transaction(function () use ($db, $c, $gang, $cop, $dry, $take, $now): array {
            $people = $take ? gang_lock('SELECT `userid`, `username`, `gang`, `jail`, `hospital`, `user_level` FROM `users` WHERE `userid` IN (%s) ORDER BY `userid` FOR UPDATE', 'userid', $take) : [];
            $db->value('SELECT 1 FROM `gangs` WHERE `gangID` = ? FOR UPDATE', [$gang]);
            if (($no = uw_free([$gang], true) ?? uw_bureau_bar($gang)) !== null) {
                string_no($no);
            }
            $still = array_flip(uw_bureau_takes($take, true));
            $go = array_filter($people, fn (array $u): bool => (int)$u['gang'] === $gang && (int)$u['jail'] === 0 && (int)$u['hospital'] === 0 && (int)$u['user_level'] === 0 && isset($still[(int)$u['userid']]));
            return uw_bureau_with($c['id'], $now, function (array &$c) use ($db, $gang, $cop, $dry, $go, $now): array {
                if (!in_array($c['stage'], ['open', 'build', 'warrant'], true)) {
                    string_no('Somebody has been through that door already.');
                }
                $x = $db->row('SELECT `kitty`, `broke` FROM `v4_resident_gangs` WHERE `gang` = ? FOR UPDATE', [$gang]);
                [$least, $top] = MCC_BUREAU_SEIZE;
                $sum = $dry || (int)$x['broke'] > 0 ? 0 : intdiv((int)$x['kitty'] * ($least + intdiv(($top - $least) * $c['evidence'], 100)), 100);
                if ($sum > 0 && uw_kitty($gang, -$sum)) {
                    resident_book('fines', -$sum);
                }
                foreach ($go as $u) {
                    resident_jailed((int)$u['userid'], random_int(...MCC_STRING_CELL), "Asked to come along. The file is called {$c['name']}");
                }
                $n = count($go);
                $key = $dry ? 'raid_dry' : ($sum === 0 ? ($n > 0 ? 'raid_poor' : 'raid_dry') : ['raid_none', 'raid_one'][$n] ?? 'raid');
                if ($n > 0 || $sum > 0) {
                    $what = ($n > 0 ? ($n === 1 ? 'one person' : "{$n} people") : 'nobody') . ($sum > 0 ? ' and ' . money_formatter($sum) : ' and some rent bills');
                    $c['st']['pieces'] = uw_bureau_join($c['st']['pieces'], [uw_bureau_piece('raid', 5 + intdiv(uw_cop_skill($cop), 10) + $n, uw_bureau_line('piece_raid', $c['id'], ['gang' => uw_name($gang), 'what' => $what]), $sum > 0 ? money_formatter($sum) : 'a number of rent bills', 0, true, $now)], MCC_BUREAU_PIECES);
                }
                $c['st']['raids'][] = ['at' => $now, 'took' => array_map(fn (array $u): string => resident_plain((string)$u['username']), array_values($go)), 'sum' => $sum];
                [$c['stage'], $c['next']] = ['raid', $now + random_int(8 * 3600, 20 * 3600)];
                uw_bureau_says($c, $now, uw_bureau_line($key, $c['id'], uw_bureau_names($c, ['n' => $n, 'sum' => money_formatter($sum)])), 2, 'case', ['money' => $sum]);
                return ['n' => $n, 'case' => $c['id']];
            }) ?? string_no('The file has been closed.');
        });
    } catch (DomainException $no) {
        return $no->getMessage();
    }
    if ($cop !== null) {
        uw_cop_with($cop['id'], function (array &$x) use ($dry): void {
            $x['st']['tired'] += 8;
            $x['st']['sus'] += $dry ? 30 : 0;            // the right number of cups
        });
    }
    uw_happened('raid', ['gang' => $gang, 'case' => $took['case'], 'took' => $took['n']]);
    return null;
}

/** After a raid: who is charged, and with what, or not. */
function uw_bureau_accuse(array $c, ?array $cop, int $now): void
{
    $g = uw_gang($c['gang']);
    if ($g === null || $g['boss'] === 0) {
        return;                                          // it has nobody in the chair, for now
    }
    $drop = uw_bureau_with($c['id'], $now, function (array &$c) use ($g, $cop, $now): string {
        $have = uw_bureau_weigh($c['st']['pieces'], $now);
        $sheet = array_filter($c['st']['pieces'], fn (array $p): bool => uw_bureau_left($p, $now) > 0);
        usort($sheet, fn (array $a, array $b): int => $b['points'] * uw_bureau_left($b, $now) <=> $a['points'] * uw_bureau_left($a, $now));
        $charges = array_slice(array_values(array_unique(array_map(uw_bureau_charge(...), $sheet))), 0, 5);
        if ($have < MCC_BUREAU_CHARGE || count($charges) < 3) {
            if (count($c['st']['raids'] ?? []) > 1) {
                $c['st']['quiet'] = 'cold';
                return 'Two raids, and not enough in the file for a charge';
            }
            [$c['stage'], $c['next']] = ['build', $now + random_int(...MCC_BUREAU_LOOK)];
            uw_bureau_says($c, $now, 'What came out of the raid is not enough to charge anybody with', 0);
            return '';
        }
        [$c['st']['charges'], $c['st']['boss'], $c['st']['boss_name']] = [$charges, $g['boss'], $g['boss_name']];
        [$c['stage'], $c['next']] = ['charge', $now + random_int(20 * 3600, 30 * 3600)];
        uw_bureau_says($c, $now, uw_bureau_line('charged', $c['id'], uw_bureau_names($c, ['a' => $charges[0], 'b' => $charges[1], 'c' => $charges[2]])), 1, 'case', ['who' => $g['boss']]);
        return '';
    });
    $drop && uw_case_drop($c['gang'], $drop, $now);
}

/** Seven residents who are in none of the big gangs, and the first day of it. */
function uw_bureau_jury(array $c, int $now): void
{
    global $db;
    $ids = resident_some(MCC_BUREAU_JURY, '`u`.`gang` NOT IN (' . implode(', ', array_keys(uw_gangs()) ?: [0]) . ') AND `u`.`jail` = 0 AND `u`.`hospital` = 0 AND NOT EXISTS (SELECT 1 FROM `v4_resident_club` AS `q` WHERE `q`.`userid` = `r`.`userid` AND `q`.`rest` > ?)', [$now]);      // nor lately in a chair, or in the dock
    $names = $ids ? array_column($db->all('SELECT `userid`, `username` FROM `users` WHERE `userid` IN (' . implode(', ', $ids) . ')'), 'username', 'userid') : [];
    $none = uw_bureau_with($c['id'], $now, function (array &$c) use ($names, $now): bool {
        if (count($names) < MCC_BUREAU_JURY) {
            $c['st']['knocks'] ??= $now;
            $c['next'] = $now + 12 * 3600;               // they are still knocking on doors for the last one, and they do not do it for ever
            return $now - $c['st']['knocks'] >= MCC_BUREAU_HELD;
        }
        $c['st']['jury'] = array_map(fn (int $id): array => ['id' => $id, 'name' => resident_plain((string)$names[$id]), 'paid' => 0], array_map('intval', array_keys($names)));
        [$c['st']['day'], $c['st']['days']] = [0, 2 + $c['id'] % 2];
        [$c['stage'], $c['next']] = ['trial', $now + 60];
        return false;
    });
    $none && uw_case_drop($c['gang'], 'There were not seven people to be had for a jury', $now);
}

/** What one of the jury makes of it, from what is left in the file, how the officer stood up to it, and who they are. */
function uw_bureau_vote(array $c, array $juror, int $nerve, string $temper): bool
{
    $lean = crc32("jury/{$c['id']}/{$juror['id']}") % 37 - 18;
    return $juror['paid'] === 0 && $c['evidence'] + $lean + intdiv($nerve - 50, 5) - (in_array($temper, ['hot', 'proud'], true) ? 5 : 0) >= MCC_BUREAU_SURE;
}

/** A day in court: a witness who points or one who does not, a present for a juror, and after the last of them the verdict. */
function uw_bureau_court(array $c, ?array $cop, int $now): void
{
    $g = uw_gang($c['gang']);
    if ($g === null) {
        return;
    }
    if (($c['st']['day'] ?? 0) >= $c['st']['days']) {
        uw_bureau_verdict($c, $cop, $g['temper'], $now);
        return;
    }
    $told = uw_bureau_present($c, $g, $now);
    uw_bureau_with($c['id'], $now, function (array &$c) use ($g, $cop, $told, $now): void {
        $c['st']['day']++;
        $c['next'] = $now + random_int(20 * 3600, 26 * 3600);
        $n = 3 * $c['id'] + $c['st']['day'];
        if ($told) {
            uw_bureau_says($c, $now, uw_bureau_line('told', $c['id'], uw_bureau_names($c)), 1, 'case', ['who' => (int)$c['st']['boss']]);
            return;
        }
        $heard = $c['st']['heard'] ?? [];
        $left = array_filter($c['st']['pieces'], fn (array $p, int $i): bool => uw_bureau_left($p, $now) > 0 && !in_array($i, $heard, true), ARRAY_FILTER_USE_BOTH);
        uasort($left, fn (array $a, array $b): int => $b['points'] <=> $a['points']);
        $i = array_key_first($left);
        if ($i === null) {
            return;                                      // nothing was heard, and nobody wrote it down
        }
        $c['st']['heard'] = [...$heard, $i];
        $charge = uw_bureau_charge($c['st']['pieces'][$i]);
        // paper does not forget. A witness is as sure as the officer is steady, and as the gang is large
        $forgot = !in_array($c['st']['pieces'][$i]['kind'], ['raid', 'offer', 'bent', 'jury'], true)
            && uw_bureau_luck('forget', max(5, min(80, 40 + intdiv($g['members'], 3) - intdiv(($cop['nerve'] ?? 50) + uw_cop_skill($cop), 5) + (in_array($g['temper'], ['hot', 'cold'], true) ? 10 : 0))));
        $forgot && $c['st']['pieces'][$i]['gone'] = $now;
        uw_bureau_says($c, $now, uw_bureau_line($forgot ? 'forgot' : 'day', $n, uw_bureau_names($c, ['a' => $charge, 'A' => ucfirst($charge)])), 1, 'case', ['who' => (int)$c['st']['boss']]);
    });
}

/** Somebody has a word with a juror: out of the kitty and into the juror's pocket, or into the judge's hand, if they are that kind. Whether the judge was told. */
function uw_bureau_present(array $c, array $g, int $now): bool
{
    global $db;
    $sum = min(8000, intdiv($g['kitty'], 25));
    $free = array_values(array_filter($c['st']['jury'], fn (array $j): bool => $j['paid'] === 0));
    if ($sum < 1000 || !$free || !empty($c['st']['told']) || !uw_bureau_luck('present', 12 + (['sly' => 18, 'cold' => 8, 'proud' => -6, 'kind' => -8][$g['temper']] ?? 0))) {
        return false;
    }
    $who = $free[random_int(0, count($free) - 1)];
    $takes = uw_bureau_luck('juror', 60);
    return $db->attempt(function () use ($db, $c, $g, $who, $sum, $takes, $now): bool {
        // people before gangs. Whoever has left the city since is left out of it
        if ($db->value('SELECT 1 FROM `users` WHERE `userid` = ? AND `user_level` = 0 FOR UPDATE', [$who['id']]) === null) {
            return false;
        }
        return uw_bureau_paid($c['gang'], $takes ? $sum : 0, function () use ($c, $g, $who, $sum, $takes, $now): void {
            $takes && resident_book('living', -$sum);            // spent before anybody can count what they have on them
            uw_bureau_with($c['id'], $now, function (array &$c) use ($g, $who, $sum, $takes, $now): void {
                if ($takes) {
                    foreach ($c['st']['jury'] as &$j) {
                        $j['id'] === $who['id'] && $j['paid'] = $sum;
                    }
                    unset($j);
                    uw_bureau_says($c, $now, "{$who['name']}, of the jury, has had " . money_formatter($sum) . " from {$g['name']} and thinks better of them", 0, 'bent', ['money' => $sum, 'who' => $who['id']]);
                    return;
                }
                $c['st']['told'] = $who['id'];
                $c['st']['pieces'] = uw_bureau_join($c['st']['pieces'], [uw_bureau_piece('jury', MCC_BUREAU_POINTS['jury'], uw_bureau_line('piece_jury', $c['id'], ['gang' => $g['name']]), '', 0, true, $now)], MCC_BUREAU_PIECES + 1);      // none is thrown out for it: the court knows them by their places
            });
        });
    }) && !$takes;
}

/**
 * The jury comes back. Guilty: the president goes to a cell and somebody else takes the chair, as it goes when one is taken away by a string (string_gang_go()); where that is barred it is a fine. Not guilty: they go home.
 */
function uw_bureau_verdict(array $c, ?array $cop, string $temper, int $now): void
{
    global $db;
    $gang = $c['gang'];
    $boss = (int)$c['st']['boss'];
    $bar = uw_bureau_bar($gang);
    $people = gang_close_people($gang);
    $people[] = $boss;
    try {
        $how = $db->transaction(function () use ($db, $c, $cop, $gang, $boss, $bar, $people, $temper, $now): string {
            gang_lock('SELECT `userid` FROM `users` WHERE `userid` IN (%s) ORDER BY `userid` FOR UPDATE', 'userid', $people);
            $g = gang_lock('SELECT * FROM `gangs` WHERE `gangID` IN (%s) ORDER BY `gangID` FOR UPDATE', 'gangID', [$gang, ...gang_close_gangs($gang)])[$gang] ?? null;
            if ($g === null) {
                string_no('That gang has gone.');
            }
            if (($no = uw_free([$gang], true)) !== null) {
                string_no($no);
            }
            return uw_bureau_with($c['id'], $now, function (array &$c) use ($db, $cop, $g, $gang, $boss, $bar, $temper, $now): string {
                if ($c['stage'] !== 'trial') {
                    string_no('That trial is over.');
                }
                $c['evidence'] = uw_bureau_weigh($c['st']['pieces'], $now);
                $yes = count(array_filter($c['st']['jury'], fn (array $j): bool => uw_bureau_vote($c, $j, $cop['nerve'] ?? 50, $temper)));
                $no = count($c['st']['jury']) - $yes;
                $c['st']['votes'] = [$yes, $no];
                $with = ['yes' => $yes, 'no' => $no];
                $kitty = $db->row('SELECT `kitty`, `broke` FROM `v4_resident_gangs` WHERE `gang` = ? FOR UPDATE', [$gang]);
                if ($yes <= $no) {
                    uw_bureau_shut($c, 'acquitted', $now);
                    (int)$g['gangPRESIDENT'] === $boss && uw_sway($boss, 8);
                    uw_bureau_says($c, $now, uw_bureau_line('free', $c['id'], uw_bureau_names($c, $with)), 2, 'case', ['who' => $boss]);
                    return 'acquitted';
                }
                uw_bureau_shut($c, 'convicted', $now);
                $minutes = (int)round((MCC_BUREAU_TERM[0] + (MCC_BUREAU_TERM[1] - MCC_BUREAU_TERM[0]) * max(0, $c['evidence'] - 40) / 60) / 60) * 60;
                $key = $bar === null ? uw_bureau_sent($g, $boss, $minutes, $c, $now) : '';
                $sum = 0;
                if ($key === '') {
                    $sum = (int)$kitty['broke'] > 0 ? 0 : intdiv((int)$kitty['kitty'] * MCC_BUREAU_FINE, 100);
                    $sum > 0 && uw_kitty($gang, -$sum) && resident_book('fines', -$sum);
                    $key = $sum > 0 ? 'guilty_fine' : 'guilty_bare';
                }
                $c['st']['sentence'] = ['who' => $boss, 'minutes' => $sum > 0 || $key === 'guilty_bare' ? 0 : $minutes, 'sum' => $sum];
                uw_bureau_says($c, $now, uw_bureau_line($key, $c['id'], uw_bureau_names($c, $with + ['hours' => intdiv($minutes, 60), 'sum' => money_formatter($sum)])), $key === 'guilty' ? 3 : 2, 'case', ['who' => $boss, 'money' => $sum]);
                return 'convicted';
            }) ?? string_no('That trial is over.');
        });
    } catch (DomainException $no) {                      // the court is not sitting today. uw_bureau_may() sees to it if it goes on
        uw_note('tell', "{$c['name']}: no verdict today. " . $no->getMessage(), ['gang' => $gang, 'city' => $c['city']]);
        return;
    }
    if ($cop !== null) {
        uw_cop_with($cop['id'], function (array &$x) use ($how): void {
            $x[$how === 'convicted' ? 'won' : 'lost']++;
            $x['st']['tired'] += $how === 'convicted' ? -20 : 20;
            $x['nerve'] = max(10, min(95, $x['nerve'] + ($how === 'convicted' ? 3 : -4)));       // the whole street laughed
            $x['skill'] = min(95, $x['skill'] + 2);
        });
    }
    uw_happened($how, ['gang' => $gang, 'case' => $c['id']]);
}

/**
 * Whoever was charged goes to a cell, and if they have the chair the heaviest of the others takes it (resident_gang_fold()). In the transaction of the verdict, with everybody locked. Returns the key of what the city hears, or ''
 * when it is not to be: a player counts on them, is fighting them or wants them for a price, there is nobody to take the chair, or they have gone.
 */
function uw_bureau_sent(array $g, int $boss, int $minutes, array $c, int $now): string
{
    global $db;
    $gang = (int)$g['gangID'];
    $sits = (int)$g['gangPRESIDENT'] === $boss;
    $u = $db->row('SELECT `u`.`gang`, `u`.`jail` FROM `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` AND `r`.`state` = 1 WHERE `u`.`userid` = ? AND `u`.`user_level` = 0', [$boss]);
    if ($u === null || !in_array((int)$u['gang'], [0, $gang], true) || uw_bureau_takes([$boss], true) !== [$boss]) {
        return '';
    }
    if ($sits) {
        if ((int)$db->value('SELECT COUNT(*) FROM `users` WHERE `gang` = ? AND `user_level` = 0', [$gang], 0) < 4) {
            return '';
        }
        if (!$db->attempt(function () use ($db, $gang, $boss): bool {
            resident_gang_fold($gang);
            $new = $db->row('SELECT * FROM `gangs` WHERE `gangID` = ?', [$gang]);
            if ($new === null || (int)$new['gangPRESIDENT'] === $boss) {
                return false;                            // nobody would take the chair
            }
            gang_remove($new, $boss);
            return true;
        })) {
            return '';
        }
        resident_club_set($boss, ['was' => $gang, 'paid' => 0, 'rest' => $now + MCC_CLUB_AFTER]);
        $db->exec('UPDATE `v4_resident_gangs` SET `members` = (SELECT COUNT(*) FROM `users` WHERE `gang` = ?) WHERE `gang` = ?', [$gang, $gang]);
    }
    $db->exec("UPDATE `users` SET `hospital` = 0, `hospreason` = '' WHERE `userid` = ? AND `user_level` = 0 AND `hospital` > 0", [$boss]);          // there is a doctor in there too
    (int)$u['jail'] < $minutes && resident_jailed($boss, $minutes, 'Running ' . uw_name($gang) . ", and {$c['st']['charges'][0]}");
    uw_sway($boss, $sits ? -20 : -8);
    return $sits ? 'guilty' : 'guilty_was';
}

/* ---- what may be read of it ---- */

/**
 * A case as it is shown, live or closed. $all false: what the city may read, which is what it has been told; whoever draws it escapes the names. The stage is in words, for a warrant that was in the paper would be no use.
 *   name, gang, gang_name, city, officer, stage (ask, raid, charge, trial or closed), says, since, ended, how, known [[at, line], ...] what is on the public record, charges [words, ...], boss_name, jury [names], day, days, votes, history [[at, line], ...]
 * $all true adds: at (the stage as it is), evidence, next, why, over, held, cop (its number), bent, pieces [[at, kind, line, points now, lost], ...], paid [names of the jury], secrets [[at, line], ...]
 * $cops: uw_cops(), where they are known, for a page with many cases on it.
 */
function uw_case_shown(array $c, bool $all, ?array $cops = null): array
{
    $now = time();
    $st = $c['st'];
    $stage = in_array($c['stage'], ['open', 'build', 'warrant'], true) ? 'ask' : $c['stage'];
    $cop = $cops === null ? uw_cop($c['cop']) : $cops[$c['cop']] ?? null;
    $court = isset($st['charges']);
    $lines = fn (int $open): array => array_values(array_map(fn (array $h): array => [$h[0], $h[1]], array_filter($st['hist'], fn (array $h): bool => (int)$h[2] === $open)));
    $out = ['name' => $c['name'], 'gang' => $c['gang'], 'gang_name' => uw_name($c['gang']), 'city' => $c['city'], 'officer' => uw_cop_title($cop), 'stage' => $stage, 'says' => uw_line('bureau', "says_{$stage}", (string)$c['id']), 'since' => $c['began'], 'ended' => $c['ended'], 'how' => $c['how'],
        'known' => array_values(array_map(fn (array $p): array => [$p['at'], $p['line']], array_filter($st['pieces'], fn (array $p): bool => !empty($p['open'])))),
        'charges' => $st['charges'] ?? [], 'boss_name' => $court ? (string)$st['boss_name'] : '', 'jury' => array_column($st['jury'] ?? [], 'name'), 'day' => (int)($st['day'] ?? 0), 'days' => (int)($st['days'] ?? 0), 'votes' => $st['votes'] ?? null, 'history' => $lines(1)];
    return $all ? $out + ['at' => $c['stage'], 'evidence' => $c['ended'] > 0 ? $c['evidence'] : uw_bureau_weigh($st['pieces'], $now), 'next' => $c['next'], 'why' => (string)($st['why'] ?? ''), 'over' => (string)($st['over'] ?? ''), 'held' => (int)($st['held'] ?? 0), 'cop' => $c['cop'], 'bent' => $cop !== null && $cop['bent'] === $c['gang'],
        'pieces' => array_map(fn (array $p): array => [$p['at'], $p['kind'], $p['line'], (int)round($p['points'] * uw_bureau_left($p, $now) / 100), !empty($p['gone'])], $st['pieces']),
        'paid' => array_column(array_filter($st['jury'] ?? [], fn (array $j): bool => $j['paid'] > 0), 'name'), 'secrets' => $lines(0)] : $out;
}

/* ---- the clocks ---- */

/** Whom to look at next, the likeliest first, two at most: the gangs with the most on the desk that have not had a file for a while. $live: uw_cases(). */
function uw_bureau_pick(array $gangs, array $live, int $now): array
{
    global $db;
    $rest = array_flip(array_map('intval', array_column($db->all('SELECT `gang` FROM `v4_uw_cases` WHERE `ended` > ?', [$now - MCC_BUREAU_REST]), 'gang')));
    $most = [];
    foreach ($gangs as $id => $g) {
        $desk = $g['st']['desk'] ?? [];
        if (count($desk) > 1 && $g['boss'] > 0 && !isset($live[$id]) && !isset($rest[$id])) {
            $most[$id] = uw_bureau_weigh($desk, $now);
        }
    }
    arsort($most);
    return array_slice(array_keys(array_filter($most, fn (int $n): bool => $n >= 10)), 0, 2);
}

/** The bureau's turn: what is new goes where it belongs, and then one case, the one that has waited longest, or a new file. Returns what it did, for the tests. */
function uw_bureau_step(array &$st, int $now): string
{
    global $db;
    $gangs = uw_gangs(true);
    $cops = uw_cops() ?: (uw_bureau_found($now) ? uw_cops() : []);
    if (!$cops) {
        return '';
    }
    $live = uw_cases();
    $new = uw_bureau_read($st, $now, $gangs);
    foreach ($new as $gang => $pieces) {
        uw_bureau_put($gang, uw_bureau_worth($pieces, isset($live[$gang]) ? $cops[$live[$gang]['cop']] ?? null : null), $now, $live[$gang] ?? null, $gangs[$gang]);
    }
    $r = $db->row('SELECT * FROM `v4_uw_cases` WHERE `ended` = 0 AND `next` <= ? ORDER BY `next`, `id` LIMIT 1', [$now]);
    if ($r !== null) {
        $c = uw_case_row($r);
        if (!isset($gangs[$c['gang']])) {
            uw_bureau_gone($c['gang'], $now);
            return "gone:{$c['gang']}";
        }
        return "case:{$c['gang']}:" . uw_bureau_turn($c, $now);
    }
    if (count($live) >= min(MCC_BUREAU_LIVE[1], intdiv(count($cops), MCC_BUREAU_LIVE[0])) || $now < (int)($st['open_at'] ?? 0)) {
        return '';
    }
    $st['open_at'] = $now + 4 * 3600;
    foreach (uw_bureau_pick($new ? uw_gangs(true) : $gangs, $live, $now) as $gang) {                        // with what has just been put on the desk
        if (uw_case_open($gang, $now, 'They had the most on the desk') === null) {                          // and not where there is a player about
            $st['open_at'] = $now + random_int(...MCC_BUREAU_NEW);
            return "open:{$gang}";
        }
    }
    return '';
}

/** There is no such gang any more, or not enough of it. The file goes in a box, and nobody says anything. */
function uw_bureau_gone(int $gang, int $now): void
{
    global $db;
    $gang > 0 && $db->exec('UPDATE `v4_uw_cops` SET `bent` = 0 WHERE `bent` = ?', [$gang]);          // whoever they paid is nobody's now, and keeps what there was
    $c = uw_case($gang);
    $c !== null && uw_bureau_with($c['id'], $now, function (array &$c) use ($now): void {
        uw_bureau_shut($c, 'gone', $now);
        $c['st']['over'] = 'There is no such gang any more';
    });
}

/** Whether somebody at the bureau is on somebody's payroll. One who has lost too much is asked about it by the best of the others, who may have reasons not to find anything. */
function uw_bureau_inquire(array $cops, int $now): bool
{
    global $db;
    foreach ($cops as $id => $c) {
        $inq = $c['st']['inq'] ?? null;
        if ($inq !== null && $now >= $inq['due']) {
            $by = $cops[$inq['by']] ?? null;
            $by = $by === null || $by['id'] === $id ? null : $by;
            $sees = $by !== null && $by['bent'] === 0 && uw_bureau_luck('found', max(10, min(95, uw_cop_skill($by) + $c['st']['sus'] - 40)));
            if ($c['bent'] > 0 && $sees) {
                $gang = $c['bent'];
                $db->transaction(function () use ($id, $gang, $now): void {
                    $g = uw_gang($gang);
                    $g !== null && uw_bureau_put($gang, [uw_bureau_piece('bent', MCC_BUREAU_POINTS['bent'], uw_bureau_line('piece_bent', $id, ['gang' => $g['name']]), '', 0, true, $now)], $now, null, $g);
                    uw_cop_out($id, 'sacked', $now);
                });
                return true;
            }
            uw_cop_with($id, function (array &$x): void {
                unset($x['st']['inq']);
                $x['st']['sus'] -= $x['bent'] > 0 ? 20 : 60;
            });
            uw_note('bent', ($by['name'] ?? 'Somebody') . " has looked into {$c['name']} and found nothing" . ($c['bent'] > 0 ? '. There was something' : ', there being nothing'), ['gang' => $c['bent']]);
            return true;
        }
        if ($inq === null && $c['st']['sus'] >= 40) {
            $by = $cops;
            unset($by[$id]);
            uasort($by, fn (array $a, array $b): int => [$b['rank'], $b['skill']] <=> [$a['rank'], $a['skill']]);
            if ($by) {
                uw_cop_with($id, function (array &$x) use ($by, $now): void {
                    $x['st']['inq'] = ['by' => array_key_first($by), 'due' => $now + 86400 * random_int(1, 2)];
                });
                uw_note('bent', reset($by)['name'] . " has been asked to look at what {$c['name']} spends", ['gang' => $c['bent']]);
                return true;
            }
        }
    }
    return false;
}

/** Once a day: everybody sleeps, somebody asks about somebody, and one of them comes, goes or goes up. */
function uw_bureau_desk(int $now): string
{
    global $db;
    uw_gangs(true);
    if (!uw_bureau_found($now)) {
        return '';
    }
    $db->exec('DELETE FROM `v4_uw_cases` WHERE `ended` > 0 AND `ended` < ? LIMIT 50', [$now - 180 * 86400]);
    $db->exec("DELETE FROM `v4_uw_cops` WHERE `state` <> 'on' AND `since` < ? AND `id` NOT IN (SELECT `cop` FROM `v4_uw_cases`) LIMIT 5", [$now - 360 * 86400]);
    $busy = array_flip(array_column(uw_cases(), 'cop'));
    $cops = uw_cops();
    foreach ($cops as $id => $c) {
        $rest = isset($busy[$id]) ? 2 : 10;
        if ($c['st']['tired'] > 0 || $c['st']['sus'] > 0) {
            uw_cop_with($id, function (array &$x) use ($rest): void {
                $x['st']['tired'] -= $rest;
                $x['st']['sus'] -= isset($x['st']['inq']) ? 0 : 2;
            });
        }
    }
    if (uw_bureau_inquire(uw_cops(), $now)) {
        return 'inquiry';
    }
    if (!in_array(5, array_column($cops, 'rank'), true)) {
        $up = array_key_first($cops);                    // the highest of them, and of those the best
        return uw_cop_rank($up, 5) === null ? 'chief' : '';
    }
    if (count($cops) < MCC_BUREAU_SIZE[0] || (count($cops) < MCC_BUREAU_SIZE[2] && count(uw_gangs()) > 2 * count($cops) && uw_bureau_luck('hire', 12))) {
        $id = uw_cop_hire(uw_bureau_luck('old hand', 25) ? 2 : 1, uw_cop_city($cops), $now);
        $c = $id > 0 ? uw_cop($id) : null;
        $c !== null && uw_note('bureau', uw_bureau_line('hired', $id, ['cop' => uw_cop_title($c)]), ['open' => 1, 'city' => $c['city']]);
        return $c === null ? '' : 'hired';
    }
    foreach (array_reverse($cops, true) as $id => $c) {
        if (isset($busy[$id]) || isset($c['st']['inq'])) {
            continue;                                    // not with a file on the desk
        }
        $days = intdiv($now - $c['since'], 86400);
        if (count($cops) >= MCC_BUREAU_SIZE[0] && uw_bureau_luck('retire', $days > 60 ? min(20, intdiv($days - 40, 10)) : ($c['st']['tired'] >= 90 ? 15 : 0))) {
            uw_cop_out($id, 'retired', $now);
            return 'retired';
        }
    }
    $of = array_count_values(array_column($cops, 'rank'));
    foreach ($cops as $id => $c) {
        if ($c['rank'] < 4 && ($of[$c['rank'] + 1] ?? 0) < 3 && $c['won'] >= $c['rank'] && $now - (int)($c['st']['up_at'] ?? 0) > 10 * 86400 && !isset($c['st']['inq'])) {
            uw_cop_rank($id, $c['rank'] + 1);
            return 'up';
        }
    }
    return '';
}

uw_clock('bureau', MCC_BUREAU_EVERY, function (array &$st, int $now): ?int {
    uw_bureau_step($st, $now);
    return null;
}, 'bureau');
uw_clock('desk', 86400, function (array &$st, int $now): ?int {
    uw_bureau_desk($now);
    return null;
}, 'bureau');

uw_heard('gone', function (array $x): void {
    uw_bureau_gone((int)$x['gang'], time());
});
uw_heard('betrayed', function (array $x): void {
    empty($x['quiet']) && uw_bureau_heard((int)$x['gang'], 'betrayed', uw_name((int)$x['other']), (int)$x['other']);
});
uw_heard('plan_won', function (array $x): void {
    uw_bureau_heard((int)$x['gang'], 'plan', '', (int)($x['plan']['id'] ?? 0));
});
uw_heard('risen', function (array $x): void {
    uw_bureau_heard((int)$x['gang'], 'risen', city_name((int)$x['city']), (int)$x['city']);
});
uw_heard('split', function (array $x): void {
    uw_bureau_heard((int)$x['gang'], 'split', '', (int)($x['other'] ?? 0));
});
uw_heard('coup', function (array $x): void {
    uw_bureau_heard((int)$x['gang'], 'coup', '', (int)($x['who'] ?? 0));
});
uw_heard('ear_found', function (array $x): void {        // somebody who talked to the bureau has stopped
    $c = ($x['kind'] ?? '') === 'law' ? uw_case((int)$x['gang']) : null;
    $c !== null && uw_bureau_with($c['id'], time(), function (array &$c): void {
        foreach (array_reverse(array_keys($c['st']['pieces'])) as $i) {
            if ($c['st']['pieces'][$i]['kind'] === 'ear' && empty($c['st']['pieces'][$i]['gone'])) {
                $c['st']['pieces'][$i]['gone'] = time();
                break;
            }
        }
    });
});
