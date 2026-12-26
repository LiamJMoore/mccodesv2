<?php
declare(strict_types=1);

/**
 * LMCodes: the underworld that thinks. Residents' gangs have wars (ResidentWars.php), treaties (Pacts.php), votes and walk-outs (ResidentRise.php), envelopes and robberies
 * (BigMoney.php) by themselves already, each on the day it occurs to them. This gives the big ones a memory and something to want for weeks, and a bureau that remembers too.
 *
 *   Underworld.php         who is in it, whose turn it is, what may be done to whom, and the book
 *   UnderworldAims.php     what a gang wants (a city, a trade, revenge, a name), and the stages of getting it
 *   UnderworldTable.php    friends and what they are worth, going back on it, the elder's table, and one gang with a whole city
 *   UnderworldHouse.php    how firmly the boss sits, the heir, the split, whoever talks, and the cells
 *   UnderworldBureau.php   detectives, cases out of what really happened, raids, bent officers and the trial
 *   UnderworldView.php     the page everybody can read (underworld.php)
 *   UnderworldRoom.php     the owner's room (staff_under.php), and UnderworldHand.php what can be done from there
 *
 * NOBODY WHO PLAYS CAN LOSE BY ANY OF IT. The gangs in here are residents'. Whatever could cost somebody anything (a war, a raid, a split, somebody out of the chair) asks uw_free()
 * first, and again when the gangs are locked: not where a player is in the gang, has asked to join, stands behind its president, or would be called in by a treaty. A gang with a player in it goes on
 * wanting things and is otherwise left as it is. Nothing here picks a players' gang, or a player, for anything. The gang wars that residents begin on players' gangs are ResidentWars.php's, with its limits, and
 * are not touched. No line on the record names a player, and none says that anybody but the people in it had a hand in it.
 *
 * WHAT IT COSTS A HOST. Two house steps, 'under' and 'bureau'. Each does one thing in a turn, for the one gang, clock or case that has waited longest, and takes no turn when there is nothing.
 * MCC_UW_MOST gangs think every MCC_UW_THINK hours, so that is a couple of hundred short turns a day.
 *
 * A part of it adds itself: uw_think() for a gang's turn, uw_clock() for what belongs to nobody, uw_heard() to be told of what another part did.
 */
const MCC_UW_MOST = 24;                    // gangs that think: the biggest
const MCC_UW_LEAST = 8;                    // and none with fewer people than this
const MCC_UW_THINK = [2 * 3600, 4 * 3600]; // from one thought to the next
const MCC_UW_ROSTER = 3 * 3600;            // who is big enough, looked at again
const MCC_UW_KEEP = 45 * 86400;            // of the book
const MCC_UW_SECRET = ['tell', 'plan', 'turn', 'ear', 'bent', 'hand'];         // kinds of line that are never told to the city

$GLOBALS['mcc_uw_think'] ??= [];
$GLOBALS['mcc_uw_clocks'] ??= [];
$GLOBALS['mcc_uw_heard'] ??= [];

/* ---- how the parts add themselves ---- */

/** Something a gang may do when it thinks, lowest $order first. $do(array $g, int $now): bool gets uw_gang(), and says whether the turn is used. Outside any transaction. */
function uw_think(string $key, int $order, callable $do): void
{
    $GLOBALS['mcc_uw_think'][$key] = [$order, $do];
}

/** Something that belongs to no gang, once in $every seconds. $do(array &$st, int $now): ?int. What it leaves in $st is kept; it may answer with the time it wants to be asked again. $step: 'under' or 'bureau'. */
function uw_clock(string $key, int $every, callable $do, string $step = 'under'): void
{
    $GLOBALS['mcc_uw_clocks'][$key] = ['every' => $every, 'do' => $do, 'step' => $step];
}

/** Be told of what another part did: $do(array $about): void. See uw_happened(). */
function uw_heard(string $what, callable $do): void
{
    $GLOBALS['mcc_uw_heard'][$what][] = $do;
}

/**
 * Something happened, and the other parts may think something of it. After the transaction it happened in, never inside one. $what and what is in $about:
 *   plan_won, plan_lost  gang, plan (its row)          war_won, war_lost  gang, other          raid      gang, case, took (how many)
 *   convicted, acquitted gang, case                    betrayed           gang (by whom), other      ear_found gang, who, kind
 *   gone                 gang, small (it is still there, and a bigger one has its place)     betrayed also has quiet: it was a treaty nobody is to know of, and still runs
 *   coup, split          gang, who, other (new gang)   peace              gangs (list)               fallen    city, gang        risen  city, gang (it lost its grip on the city)
 */
function uw_happened(string $what, array $about): void
{
    foreach ($GLOBALS['mcc_uw_heard'][$what] ?? [] as $do) {
        $do($about);
    }
}

/* ---- the book ---- */

/**
 * One line in the book (v4_uw_log), which only the owner's room reads. With $more['open'] the city is told too: it goes on the public record (power_note()) with the weight in 'open' (1 to 3), and from 2 up in the
 * residents' story book, which is where the Wire and the paper look. $line: plain ASCII, with names as they are said. $more: gang, other (a gang), city, who (a resident), money, staff, open.
 */
function uw_note(string $kind, string $line, array $more = []): int
{
    global $db;
    $open = in_array($kind, MCC_UW_SECRET, true) ? 0 : min(3, max(0, (int)($more['open'] ?? 0)));
    $line = substr($line, 0, 250);
    $of = fn (string $k): int => (int)($more[$k] ?? 0);
    $id = $db->insert('v4_uw_log', ['at' => time(), 'kind' => $kind, 'line' => $line, 'open' => $open, 'gang' => $of('gang'), 'other' => $of('other'), 'city' => $of('city'), 'who' => $of('who'), 'money' => $of('money'), 'staff' => $of('staff')]);
    if ($open > 0) {
        power_note('gang', 'under', $line, ['weight' => $open, 'city' => $of('city'), 'who' => $of('who'), 'gang' => $of('gang'), 'other' => $of('other')]);
        $open > 1 && resident_news('power', 0, substr($line, 0, 200), $of('city'), $open);
    }
    return $id;
}

/** One of several lines out of engine/underworld/$file.php, always the same one for the same $seed, with {names} put in. */
function uw_line(string $file, string $key, string $seed, array $with = []): string
{
    static $words = [];
    $words[$file] ??= require dirname(__DIR__) . "/underworld/{$file}.php";
    $all = $words[$file][$key];
    return strtr($all[crc32($seed) % count($all)], array_combine(array_map(fn (string $k): string => "{{$k}}", array_keys($with)), array_map(strval(...), $with)));
}

/* ---- who is in it ---- */

function uw_pack(array $st): string
{
    return firm_pack($st);
}

function uw_unpack(?string $st): array
{
    return firm_unpack_st((string)$st);
}

/**
 * The gangs that think, by number, the biggest first: gang, name (plain, without the mark), city, members, near, respect, boss (their president), boss_name (plain), temper, kitty, broke, form, foe, charter, made, chair_at,
 * grip, heir, arms (0 when they have run out), next, since, st. One query, kept for the request.
 */
function uw_gangs(bool $fresh = false): array
{
    global $db;
    static $kept = null;
    if ($kept === null || $fresh) {
        $kept = [];
        foreach ($db->all('SELECT ' . MCC_UW_COLS . ' ORDER BY `x`.`members` DESC, `x`.`gang`') as $r) {
            $kept[(int)$r['gang']] = uw_row($r);
        }
    }
    return $kept;
}

const MCC_UW_COLS = '`w`.*, `w`.`boss` AS `sat`, `x`.`city`, `x`.`members`, `x`.`near`, `x`.`kitty`, `x`.`broke`, `x`.`form`, `x`.`foe`, `x`.`charter`, `x`.`made`, `x`.`chair_at`, `x`.`turf`, `x`.`week`, `g`.`gangNAME`, `g`.`gangRESPECT`, `g`.`gangPRESIDENT`, `u`.`username`, `r`.`temper`
    FROM `v4_uw_gangs` AS `w` INNER JOIN `v4_resident_gangs` AS `x` ON `x`.`gang` = `w`.`gang` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `w`.`gang` LEFT JOIN `users` AS `u` ON `u`.`userid` = `g`.`gangPRESIDENT` AND `u`.`user_level` = 0 LEFT JOIN `v4_residents` AS `r` ON `r`.`userid` = `g`.`gangPRESIDENT`';

function uw_row(array $r): array
{
    $out = ['name' => resident_plain(gang_plain((string)$r['gangNAME'])), 'boss_name' => resident_plain((string)($r['username'] ?? '')), 'temper' => (string)($r['temper'] ?? ''), 'charter' => (string)$r['charter'], 'week' => (string)$r['week'], 'st' => uw_unpack($r['st']),
        'boss' => $r['username'] === null ? 0 : (int)$r['gangPRESIDENT'], 'respect' => (int)$r['gangRESPECT'], 'arms' => (int)$r['arms_until'] > time() ? (int)$r['arms'] : 0];
    foreach (['gang', 'sat', 'city', 'members', 'near', 'kitty', 'broke', 'form', 'foe', 'made', 'chair_at', 'turf', 'grip', 'heir', 'arms_until', 'next', 'since'] as $k) {
        $out[$k] = (int)$r[$k];
    }
    return $out;
}

/** One of them as it is now, or null. */
function uw_gang(int $gang): ?array
{
    global $db;
    $r = $db->row('SELECT ' . MCC_UW_COLS . ' WHERE `w`.`gang` = ?', [$gang]);
    return $r === null ? null : uw_row($r);
}

/** Change what is ours of a gang: any of grip, boss, heir, arms, arms_until, next, and st (all of it: read it under a lock, or be the only one who writes that key). */
function uw_gang_set(int $gang, array $to): void
{
    global $db;
    $to = array_intersect_key($to, array_flip(['grip', 'boss', 'heir', 'arms', 'arms_until', 'next', 'st']));
    isset($to['st']) && $to['st'] = uw_pack($to['st']);
    isset($to['grip']) && $to['grip'] = max(0, min(100, (int)$to['grip']));
    $to && $db->exec('UPDATE `v4_uw_gangs` SET ' . implode(', ', array_map(fn (string $k): string => "`{$k}` = ?", array_keys($to))) . ' WHERE `gang` = ?', [...array_values($to), $gang]);
}

/** Put one thing under $key of a gang's `st`, under its lock. null takes it out. */
function uw_gang_mark(int $gang, string $key, mixed $what): void
{
    global $db;
    $db->transaction(function () use ($db, $gang, $key, $what): void {
        $st = $db->value('SELECT `st` FROM `v4_uw_gangs` WHERE `gang` = ? FOR UPDATE', [$gang]);
        if ($st === null) {
            return;
        }
        $st = uw_unpack((string)$st);
        $st[$key] = $what;
        $db->exec('UPDATE `v4_uw_gangs` SET `st` = ? WHERE `gang` = ?', [uw_pack(array_filter($st, fn (mixed $v): bool => $v !== null)), $gang]);
    });
}

/* ---- what may be done to whom ---- */

/**
 * Why these gangs of residents are to be left alone, or null when no player could lose or be asked for anything by it. $lock: as it is now, and nobody comes in until the transaction is over; the gangs must be locked.
 * Ask it before a war, a raid, a split, a vote, a merger or taking anybody away.
 */
function uw_free(array $gangs, bool $lock = false): ?string
{
    global $db;
    $gangs = array_values(array_unique(array_map('intval', $gangs)));
    if (!$gangs || in_array(0, $gangs, true)) {
        return 'There is no such gang.';
    }
    $in = implode(', ', $gangs);
    if (!$lock) {                                                      // the same questions as below in one go: this is asked many times in a turn, and answered once more when it counts
        $x = $db->row("SELECT (SELECT COUNT(*) FROM `v4_resident_gangs` WHERE `gang` IN ({$in})) AS `ours`, EXISTS (SELECT 1 FROM `users` WHERE `gang` IN ({$in}) AND `user_level` <> 0) AS `players`,
            EXISTS (SELECT 1 FROM `applications` AS `a` INNER JOIN `users` AS `u` ON `u`.`userid` = `a`.`appUSER` WHERE `a`.`appGANG` IN ({$in}) AND `u`.`user_level` <> 0) AS `asked`,
            EXISTS (SELECT 1 FROM `v4_king_patrons` AS `k` INNER JOIN `gangs` AS `g` ON `g`.`gangPRESIDENT` = `k`.`climber` WHERE `g`.`gangID` IN ({$in})) AS `backed`");
        [$ours, $players, $asked, $backed] = [(int)$x['ours'], (bool)$x['players'], (bool)$x['asked'], (bool)$x['backed']];
    } else {
        $ours = (int)$db->value("SELECT COUNT(*) FROM `v4_resident_gangs` WHERE `gang` IN ({$in})", [], 0);
        $players = string_players_in($gangs, true);
        $asked = string_asked_in($gangs, true);
        $backed = (bool)string_backed(array_column($db->all("SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` IN ({$in})"), 'gangPRESIDENT'), true);
    }
    if ($ours !== count($gangs)) {
        return 'That is not a gang of residents.';
    }
    if ($players || $asked || $backed) {
        return $players ? 'There is a player in it.' : ($asked ? 'A player has asked to join.' : 'A player stands behind the president.');
    }
    $all = string_circle($gangs, $lock);
    $more = array_values(array_diff(array_keys($all), $gangs));
    return in_array(true, $all, true) || ($more && (string_players_in($more, $lock) || string_asked_in($more, $lock))) ? 'They have friends by treaty with a player among them.' : null;
}

/** A war between two of them, by the same door and the same bars as any other. $why follows both names on the record. Null when it has begun, or why not. Outside any transaction. */
function uw_war(int $a, int $b, string $why): ?string
{
    global $db;
    $args = ['a' => $a, 'b' => $b];
    if (($no = uw_free([$a, $b]) ?? string_war_bar($args)) !== null) {
        return $no;
    }
    try {
        $db->transaction(function () use ($db, $a, $b): void {
            $did = gang_declare($a, (int)$db->value('SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` = ?', [$a], 0), $b, 0);
            if (!$did['ok']) {
                string_no($did['why']);
            }
            if (($no = uw_free([$a, $b], true)) !== null) {
                string_no($no);
            }
            $db->exec("UPDATE `v4_resident_gangs` SET `foe` = IF(`gang` = ?, ?, ?), `foe_why` = 'lost' WHERE `gang` IN (?, ?)", [$a, $b, $a, $a, $b]);
        });
    } catch (DomainException $no) {
        return $no->getMessage();
    }
    unset($GLOBALS['mcc_resident_fighting']);
    [$x, $y] = [uw_name($a), uw_name($b)];
    uw_note('war', "{$x} went to war with {$y}, {$why}", ['open' => 2, 'gang' => $a, 'other' => $b, 'city' => (int)$db->value('SELECT `city` FROM `v4_resident_gangs` WHERE `gang` = ?', [$a], 0)]);
    return null;
}

/** A gang's name as it is said: plain, without the mark. */
function uw_name(int $gang): string
{
    return uw_gangs()[$gang]['name'] ?? string_gang_name($gang);
}

/** Which of these may be moved, put in a cell or a bed, or shown the door: whoever no player counts on (string_free()), and nobody whom a flood, an act of God or a war between cities has away from home. id => anything. */
function uw_unasked(array $ids): array
{
    global $db;
    $ids = array_keys(string_free($ids));
    return $ids ? array_flip(array_map('intval', array_column($db->all('SELECT `r`.`userid` FROM `v4_residents` AS `r` WHERE `r`.`userid` IN (' . implode(', ', $ids) . ') AND ' . act_unmoved_sql() . ' AND ' . nation_war_free()), 'userid'))) : [];
}

/** Clout, more or less. More of it goes to nobody who is standing for the Hall against a player, or against somebody a player stands behind; and none is taken from somebody a player stands behind. */
function uw_sway(int $id, int $by): void
{
    if ($id > 0 && $by > 0) {
        god_clout($id, $by);
    } elseif ($id > 0 && $by < 0 && !string_backed([$id])) {
        sway_give($id, $by);
    }
}

/** Money out of a gang's kitty, or into it. Only residents' own money is in there. False when it is not there. */
function uw_kitty(int $gang, int $by): bool
{
    global $db;
    return $by === 0 || $db->exec('UPDATE `v4_resident_gangs` SET `kitty` = `kitty` + ? WHERE `gang` = ? AND `kitty` + ? >= 0', [$by, $gang, $by]) === 1;
}

/* ---- whose turn it is ---- */

/** What of $step has waited longest: ['gang', number], ['clock', key], or null. Two short queries. */
function uw_next(string $step, int $now): ?array
{
    global $db;
    $had = array_column($db->all('SELECT `key`, `next` FROM `v4_uw_marks`'), 'next', 'key');
    [$best, $late] = [null, -1];
    foreach ($GLOBALS['mcc_uw_clocks'] as $key => $c) {
        if ($c['step'] === $step && $now - (int)($had[$key] ?? 0) > $late) {
            [$best, $late] = [['clock', $key], $now - (int)($had[$key] ?? 0)];
        }
    }
    if ($step === 'under') {
        $g = $db->row('SELECT `gang`, `next` FROM `v4_uw_gangs` WHERE `next` <= ? ORDER BY `next`, `gang` LIMIT 1', [$now]);
        if ($g !== null && $now - (int)$g['next'] > $late) {
            $best = ['gang', (int)$g['gang']];
        }
    }
    return $best;
}

/** One turn of a step. Returns what had it, for the tests. */
function uw_turn(string $step, ?int $now = null): string
{
    global $db;
    $now ??= time();
    $next = uw_next($step, $now);
    if ($next === null) {
        return '';
    }
    [$what, $id] = $next;
    if ($what === 'clock') {
        $c = $GLOBALS['mcc_uw_clocks'][$id];
        // before it starts, so that one that goes wrong does not come back every minute; and only by one, if two ask at the same moment
        $db->run('INSERT IGNORE INTO `v4_uw_marks` (`key`, `next`, `st`) VALUES (?, 0, ?)', [$id, uw_pack([])]);
        if ($db->exec('UPDATE `v4_uw_marks` SET `next` = ? WHERE `key` = ? AND `next` <= ?', [$now + $c['every'], $id, $now]) !== 1) {
            return '';
        }
        $st = $was = uw_unpack((string)$db->value('SELECT `st` FROM `v4_uw_marks` WHERE `key` = ?', [$id], ''));
        $at = $c['do']($st, $now);
        if ($at !== null || $st !== $was) {
            $db->exec('UPDATE `v4_uw_marks` SET `next` = ?, `st` = ? WHERE `key` = ?', [$at ?? $now + $c['every'], uw_pack($st), $id]);
        }
        return "clock:{$id}";
    }
    if ($db->exec('UPDATE `v4_uw_gangs` SET `next` = ? WHERE `gang` = ? AND `next` <= ?', [$now + random_int(...MCC_UW_THINK), $id, $now]) !== 1) {
        return '';                                                    // somebody else had it first
    }
    $g = uw_gang($id);
    if ($g === null || $g['boss'] === 0) {
        return "gang:{$id}";                                          // gone, or nobody in the chair: uw_roster() and resident_gang_due() see to that
    }
    $all = $GLOBALS['mcc_uw_think'];
    uasort($all, fn (array $a, array $b): int => $a[0] <=> $b[0]);
    foreach ($all as $key => [, $do]) {
        if ($do($g, $now)) {
            return "gang:{$id}:{$key}";
        }
    }
    return "gang:{$id}";
}

/** One of them is in it no longer: whoever keeps something of theirs clears it. $small: the gang is still there. */
function uw_leaves(int $gang, int $now, bool $small = false): void
{
    global $db;
    $db->exec('UPDATE `v4_uw_gangs` SET `next` = ? WHERE `gang` = ?', [$now + MCC_UW_ROSTER, $gang]);          // they do not think of anything new meanwhile
    uw_happened('gone', ['gang' => $gang] + ($small ? ['small' => true] : []));
    $db->exec('DELETE FROM `v4_uw_gangs` WHERE `gang` = ?', [$gang]);          // last: whoever was not told because something went wrong is told the next time
}

/**
 * Who makes room when every place is taken: the smallest of them, when there are too few of them now or somebody without a place is half as big again; or 0. Not one that is in the middle of something the city is following:
 * a file at the bureau, a chair at the table, a truce, a war, or a city it rules.
 */
function uw_roster_least(): int
{
    global $db;
    $most = (int)$db->value('SELECT MAX(`x`.`members`) FROM `v4_resident_gangs` AS `x` LEFT JOIN `v4_uw_gangs` AS `w` ON `w`.`gang` = `x`.`gang` WHERE `w`.`gang` IS NULL', [], 0);
    if ($most < MCC_UW_LEAST) {
        return 0;
    }
    $busy = array_flip(array_map('intval', array_column($db->all("SELECT `slot` AS `g` FROM `v4_uw_cases` WHERE `slot` IS NOT NULL UNION SELECT `a` FROM `v4_uw_ties` WHERE `kind` = 'truce' UNION SELECT `b` FROM `v4_uw_ties` WHERE `kind` = 'truce' UNION SELECT `warDECLARER` FROM `gangwars` UNION SELECT `warDECLARED` FROM `gangwars`"), 'g')));
    $busy += uw_table()['st']['in'] ?? [];
    foreach (uw_cities() as $c) {
        ($c['ruled'] ?? 0) > 0 && $busy[(int)$c['g']] = true;
    }
    foreach (array_reverse(uw_gangs(true), true) as $g => $x) {
        if (!isset($busy[$g])) {
            return $x['members'] < MCC_UW_LEAST && $most >= $x['members'] + 3 || 2 * $most >= 3 * $x['members'] ? $g : 0;          // by a margin either way, or one person changes it back
        }
    }
    return 0;
}

/** Who is big enough to be in it. What a gang that has gone leaves behind is cleared by whoever keeps it: uw_happened('gone'). */
function uw_roster(int $now): void
{
    global $db;
    $gone = array_map('intval', array_column($db->all('SELECT `w`.`gang` FROM `v4_uw_gangs` AS `w` LEFT JOIN `v4_resident_gangs` AS `x` ON `x`.`gang` = `w`.`gang` WHERE `x`.`gang` IS NULL OR `x`.`members` < ?', [intdiv(MCC_UW_LEAST, 2)]), 'gang'));
    foreach ($gone as $g) {
        uw_leaves($g, $now);
    }
    $free = MCC_UW_MOST - (int)$db->value('SELECT COUNT(*) FROM `v4_uw_gangs`', [], 0);
    if ($free < 1 && ($g = uw_roster_least()) > 0) {
        uw_leaves($g, $now, true);
        $free = 1;
    }
    foreach ($free > 0 ? $db->all('SELECT `x`.`gang`, `g`.`gangPRESIDENT` FROM `v4_resident_gangs` AS `x` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang` LEFT JOIN `v4_uw_gangs` AS `w` ON `w`.`gang` = `x`.`gang`
        WHERE `w`.`gang` IS NULL AND `x`.`members` >= ? ORDER BY `x`.`members` DESC, `x`.`gang` LIMIT ' . $free, [MCC_UW_LEAST]) : [] as $n => $x) {
        $db->run('INSERT IGNORE INTO `v4_uw_gangs` (`gang`, `since`, `next`, `grip`, `boss`, `st`) VALUES (?, ?, ?, ?, ?, ?)', [(int)$x['gang'], $now, $now + 60 + $n * 300, random_int(45, 80), (int)$x['gangPRESIDENT'], uw_pack([])]);
    }
    $db->exec('DELETE FROM `v4_uw_log` WHERE `at` < ? LIMIT 2000', [$now - MCC_UW_KEEP]);
    uw_gangs(true);
}

uw_clock('roster', MCC_UW_ROSTER, function (array &$st, int $now): ?int {
    uw_roster($now);
    return null;
});
resident_house_step('under', 120, function (array &$m): void {
    uw_turn('under');
}, fn (array $m): bool => uw_next('under', time()) !== null);
resident_house_step('bureau', 300, function (array &$m): void {
    uw_turn('bureau');
}, fn (array $m): bool => uw_next('bureau', time()) !== null);
