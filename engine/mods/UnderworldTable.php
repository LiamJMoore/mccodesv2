<?php
declare(strict_types=1);

/**
 * LMCodes: friends, and what they are worth. What the big gangs of residents (Underworld.php) think of each other, and what comes of it.
 *
 *   Trust       -100 to 100 between two of them, and it moves with what happens: a war, a plan that came off in somebody's way, a common enemy, families, one city too small for both. It fades by a little every day.
 *   Friends     Over MCC_UW_TRUST[0] they are friends, and sign a treaty where Pacts.php allows one. Where it does not it is an understanding, and they try again later. A friend finds the rent for a friend.
 *   Going back  A friend with a reason may mean to go back on it (`turn`, `turn_at`): a secret, for a day or three. Then the paper is torn or given notice, and everybody else has seen it.
 *   The table   When there is too much of it, somebody old whom nobody likes to refuse asks them to a table (v4_uw_tables). They are asked one by one, sit down, hear the terms, and sign or walk out. Whoever signs is at
 *               peace with the others who did: their wars are called off and a truce is on. Breaking one costs the trust of all the others.
 *   A city      A gang that is far ahead in a city for days, and has shops there, rules it. The others get together against it, or pay it by the week, or leave it to fall out with itself.
 *
 * NOBODY WHO PLAYS IS IN IT. A gang with a player in it, on its doorstep or behind its president signs nothing, breaks nothing, pays nothing and is not asked to a table (uw_free()); a war it is in goes on. It can still get on
 * with somebody or not: that is an opinion. A players' gang that leads in a city is shown as leading, and nothing is done about it.
 *
 * MONEY goes from one kitty to another (uw_kitty()) and nowhere else: a loan, the price of a friend, the purse at a table, the weekly tin. A bond is out of the vaults, as in any treaty.
 *
 * WHAT IS SECRET. `turn` and `turn_at`, the `why` of a tie, a treaty that is a quiet one (`quiet`), and every line of the kind 'turn'. uw_ties_shown(false) is what may be read by anybody.
 *
 * Locks: whoever is president, by number; the gangs, by number; then ties, tables and marks.
 */
const MCC_UW_TRUST = [45, -45, -20, 10];   // friends from here; not speaking from here; speaking again; and friends no longer under this
const MCC_UW_FRIENDS = [3, 2];             // friends a gang can keep, and treaties with its own kind: the second as in pact_resident_offer(), or there would be nobody left to quarrel with
const MCC_UW_FADE = 4;                     // percent of any trust or grudge that a day takes
const MCC_UW_TURNS = ['sly' => 12, 'cold' => 8, 'proud' => 6, 'hot' => 6, 'nervy' => 4, 'kind' => 0];     // out of a thousand, each time one with a reason thinks of it
const MCC_UW_TURN_IN = [86400, 3 * 86400]; // from meaning it to doing it
const MCC_UW_TURN_REST = 3 * 86400;        // after one of those everybody minds their back for so long, in the whole city
const MCC_UW_LOAN = 10000;                 // the most one friend finds for another
const MCC_UW_SEATS = 6;                    // at a table
const MCC_UW_TABLE_REST = 9 * 86400;       // from one table to the next, unless somebody sends for one
const MCC_UW_TABLE_ASK = [4 * 3600, 7 * 3600];       // from one gang to the next, and from sitting down to the terms
const MCC_UW_TRUCE_DAYS = [7, 10, 14];
const MCC_UW_PURSE = 20000;                // the most that changes hands at a table for one war
const MCC_UW_RULE = ['share' => 45, 'lead' => 2.0, 'points' => 300, 'shops' => 3, 'days' => 3];           // to rule a city: percent of its influence, so many times the next one's, at least so much, half of at least so many shops, for so many days
const MCC_UW_RULE_SHOPS = ['shops' => 2, 'points' => 40, 'lead' => 1.25, 'lost' => 1.05];           // or, for a gang of residents, when its influence and its envelopes are counted together (uw_aim_order()): in a city with fifty gangs nobody has half of the influence, and one of theirs may gather only so much of it in a week (resident_turf_most())
const MCC_UW_RULE_LOST = ['share' => 35, 'lead' => 1.3, 'looks' => 4];
const MCC_UW_ALL = 1000;                   // gangs in a city, which is all of them
const MCC_UW_LEVY = [5, 25000];            // percent of a kitty for whoever rules, once a week, and at most
const MCC_UW_LOOK = 6 * 3600;              // from one look at the cities to the next

/** What a trust that has just been changed makes of two who are neither friends nor bound by a truce. For the end of a SET, after `trust`. */
const MCC_UW_KINDS = "`since` = IF((`kind` = 'cold' AND `trust` <= -45) OR (`kind` = 'foe' AND `trust` > -20), ?, `since`), `kind` = CASE WHEN `kind` = 'cold' AND `trust` <= -45 THEN 'foe' WHEN `kind` = 'foe' AND `trust` > -20 THEN 'cold' ELSE `kind` END";

/* ---- what two of them think of each other ---- */

function uw_tie_row(array $r): array
{
    foreach (['a', 'b', 'trust', 'pact', 'since', 'until', 'turn', 'turn_at'] as $k) {
        $r[$k] = (int)$r[$k];
    }
    $r['quiet'] = (int)($r['quiet'] ?? 0) === 1;
    return $r;
}

const MCC_UW_TIE_COLS = 'SELECT `t`.*, `p`.`hidden` AS `quiet` FROM `v4_uw_ties` AS `t` LEFT JOIN `v4_pacts` AS `p` ON `p`.`id` = `t`.`pact`';

/** Two gangs, whichever is named first: kind (cold, friend, foe, truce), trust, pact (0 for an understanding), quiet (a treaty nobody is to know of), since, until, turn and turn_at (who means to go back on it, and when: a secret), why. */
function uw_tie(int $a, int $b): array
{
    global $db;
    [$a, $b] = [min($a, $b), max($a, $b)];
    $r = $db->row(MCC_UW_TIE_COLS . ' WHERE `t`.`a` = ? AND `t`.`b` = ?', [$a, $b]);
    return uw_tie_row($r ?? ['a' => $a, 'b' => $b, 'kind' => 'cold', 'trust' => 0, 'pact' => 0, 'since' => 0, 'until' => 0, 'turn' => 0, 'turn_at' => 0, 'why' => '']);
}

/** All there are. One query. */
function uw_ties(): array
{
    global $db;
    return array_map(uw_tie_row(...), $db->all(MCC_UW_TIE_COLS . ' ORDER BY `t`.`a`, `t`.`b`'));
}

/** Out of uw_ties(), what one gang has with each of the others: other => row. */
function uw_ties_of(array $ties, int $gang): array
{
    $out = [];
    foreach ($ties as $t) {
        if ($t['a'] === $gang || $t['b'] === $gang) {
            $out[$t['a'] === $gang ? $t['b'] : $t['a']] = $t;
        }
    }
    return $out;
}

/** More trust between two gangs, or less. $why is for the owner's room. Two who had nothing to do with each other may be foes after it, and foes may be speaking again; friends and a truce stay what they are. */
function uw_trust(int $a, int $b, int $by, string $why = ''): void
{
    global $db;
    if ($a === $b || $a < 1 || $b < 1 || $by === 0) {
        return;
    }
    $first = max(-100, min(100, $by));
    $why = substr($why, 0, 250);
    $db->run('INSERT INTO `v4_uw_ties` (`a`, `b`, `kind`, `trust`, `since`, `why`) VALUES (?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE `trust` = GREATEST(-100, LEAST(100, `trust` + ?)), ' . MCC_UW_KINDS . ", `why` = IF(? = '', `why`, ?)",
        [min($a, $b), max($a, $b), $first <= MCC_UW_TRUST[1] ? 'foe' : 'cold', $first, time(), $why, $by, time(), $why, $why]);
}

/** What everybody who knows a gang thinks of it now. $kind: only those who are that to it. $not: and not this one. */
function uw_trust_all(int $gang, int $by, string $kind = '', int $not = 0): void
{
    global $db;
    foreach (['a' => 'b', 'b' => 'a'] as $us => $them) {
        $db->exec("UPDATE `v4_uw_ties` SET `trust` = GREATEST(-100, LEAST(100, `trust` + ?)), " . MCC_UW_KINDS . " WHERE `{$us}` = ? AND `{$them}` <> ?" . ($kind === '' ? '' : ' AND `kind` = ?'), [$by, time(), $gang, $not, ...($kind === '' ? [] : [$kind])]);
    }
}

/** Set some of a tie, and make it if there is none. */
function uw_tie_set(int $a, int $b, array $to): void
{
    global $db;
    $to = array_intersect_key($to, array_flip(['kind', 'trust', 'pact', 'since', 'until', 'turn', 'turn_at', 'why']));
    $on = implode(', ', array_map(fn (string $k): string => "`{$k}` = VALUES(`{$k}`)", array_keys($to)));
    $db->run('INSERT INTO `v4_uw_ties` (`a`, `b`, `' . implode('`, `', array_keys($to)) . '`) VALUES (?, ?' . str_repeat(', ?', count($to)) . ") ON DUPLICATE KEY UPDATE {$on}", [min($a, $b), max($a, $b), ...array_values($to)]);
}

/** Whether a truce between the two is on now. */
function uw_truce(int $a, int $b): bool
{
    $t = uw_tie($a, $b);
    return $t['kind'] === 'truce' && $t['until'] > time();
}

/** Every gang this one has shaken hands with and means to keep to it: friends, treaty or none, and whoever has a truce with it. Number => anything. ResidentWars.php asks. */
function uw_pals(int $gang): array
{
    global $db;
    return array_flip(array_map('intval', array_column($db->all("SELECT IF(`a` = ?, `b`, `a`) AS `g` FROM `v4_uw_ties` WHERE (`a` = ? OR `b` = ?) AND (`kind` = 'friend' OR (`kind` = 'truce' AND `until` > ?))", [$gang, $gang, $gang, time()]), 'g')));
}

/** Who gets on with whom, for a page: [['a', 'b', 'a_name', 'b_name', 'kind', 'paper' (there is a treaty), 'since', 'until'], ...], the ones that are something. $all: for the owner's room, with trust, turn, turn_at, why and the quiet treaties. */
function uw_ties_shown(bool $all = false): array
{
    $out = [];
    foreach (uw_ties() as $t) {
        if (!$all && ($t['kind'] === 'cold' || ($t['kind'] === 'friend' && $t['quiet']))) {
            continue;
        }
        $t += ['a_name' => uw_name($t['a']), 'b_name' => uw_name($t['b']), 'paper' => $t['pact'] > 0];
        $out[] = $all ? $t : array_intersect_key($t, array_flip(['a', 'b', 'a_name', 'b_name', 'kind', 'paper', 'since', 'until']));
    }
    return $out;
}

/* ---- small tools ---- */

/** Do something to gangs that are locked and that no player could lose by. $do(array $rows): void says no with string_no(). Null when done, or why not. */
function uw_locked(array $gangs, callable $do): ?string
{
    global $db;
    $gangs = array_values(array_unique(array_map('intval', $gangs)));
    if (($no = uw_free($gangs)) !== null) {
        return $no;
    }
    try {
        return string_alone(fn (): ?string => $db->transaction(function () use ($gangs, $do): ?string {
            $rows = uw_lock($gangs);
            if (count($rows) !== count($gangs)) {
                string_no('One of them is a gang no more.');
            }
            if (($no = uw_free($gangs, true)) !== null) {
                string_no($no);
            }
            $do($rows);
            return null;
        }), 'The residents are busy. Try again in a moment.');
    } catch (DomainException $no) {
        return $no->getMessage();
    }
}

/** The presidents and then the gangs, each in order of number. In a transaction. */
function uw_lock(array $gangs): array
{
    global $db;
    $in = implode(', ', array_map('intval', $gangs)) ?: '0';
    $boss = array_filter(array_map('intval', array_column($db->all("SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` IN ({$in})"), 'gangPRESIDENT')));
    $boss && gang_lock('SELECT `userid` FROM `users` WHERE `userid` IN (%s) ORDER BY `userid` FOR UPDATE', 'userid', $boss);
    return gang_lock('SELECT * FROM `gangs` WHERE `gangID` IN (%s) ORDER BY `gangID` FOR UPDATE', 'gangID', $gangs);
}

/** "One, Two and Three", or "One, Two and three more" when there is no room for all of them. */
function uw_names(array $gangs): string
{
    $names = array_map(uw_name(...), array_values($gangs));
    $say = [];
    while ($names && ($say === [] || strlen(implode(', ', $say) . $names[0]) < 70)) {
        $say[] = array_shift($names);
    }
    $names && $say[] = count($names) . ' more';
    $last = array_pop($say);
    return $say ? implode(', ', $say) . " and {$last}" : (string)$last;
}

/** What this part remembers for itself: `st` of the mark 'ties'. $do(array &$st): mixed changes it under its lock. */
function uw_table_memory(callable $do): mixed
{
    global $db;
    return $db->transaction(function () use ($db, $do): mixed {
        $db->run("INSERT IGNORE INTO `v4_uw_marks` (`key`, `next`, `st`) VALUES ('ties', 0, '[]')");
        $st = uw_unpack((string)$db->value("SELECT `st` FROM `v4_uw_marks` WHERE `key` = 'ties' FOR UPDATE", [], ''));
        $out = $do($st);
        $db->exec("UPDATE `v4_uw_marks` SET `st` = ? WHERE `key` = 'ties'", [uw_pack($st)]);
        return $out;
    });
}

/** Whether this is the first time anybody asks about $what: a war is heard of by both sides, and counted once. */
function uw_once(string $what): bool
{
    return uw_table_memory(function (array &$st) use ($what): bool {
        if (in_array($what, $st['had'] ?? [], true)) {
            return false;
        }
        $st['had'] = array_slice([...($st['had'] ?? []), $what], -120);
        return true;
    });
}

/** A line for the city: uw_line(), but the lines of a key take turns, so that nobody reads the same one twice in a week. */
function uw_say(string $key, string $seed, array $with = []): string
{
    static $many = null;
    $many ??= array_map(count(...), require dirname(__DIR__) . '/underworld/table.php');
    $n = $many[$key];
    if ($n > 1) {
        $at = uw_table_memory(fn (array &$st): int => $st['said'][$key] = (($st['said'][$key] ?? crc32($key) % $n) + 1) % $n);
        for ($i = 0; crc32("{$seed}/{$i}") % $n !== $at; $i++);
        $seed .= "/{$i}";
    }
    return ucfirst(uw_line('table', $key, $seed, $with));
}

/** A small number as it is said. */
function uw_many(int $n): string
{
    return ['none', 'one', 'two', 'three', 'four', 'five', 'six'][$n] ?? (string)$n;
}

/* ---- friends ---- */

/** Make two gangs of residents friends, on paper where there can be one. Null when they are, or why not. */
function uw_befriend(int $a, int $b, string $why, int $now): ?string
{
    return uw_join($a, $b, $why, $now, 'friend');
}

/** The same. $say: the key of the line the city gets, or '' for none. $c: the gang they have in common, for the line. */
function uw_join(int $a, int $b, string $why, int $now, string $say, int $c = 0): ?string
{
    global $db;
    if ($a === $b || string_gang($a) === null || string_gang($b) === null) {
        return 'Pick two gangs of residents.';
    }
    try {
        $db->transaction(function () use ($db, $a, $b, $why, $now): void {
            uw_lock([$a, $b]);
            $t = uw_tie($a, $b);
            if ($t['kind'] === 'friend') {
                string_no('They are friends already.');
            }
            if (gang_war_between($a, $b)) {
                string_no('They are at war with each other. That has to be over first.');
            }
            foreach ([$a, $b] as $g) {
                if ((int)$db->value("SELECT COUNT(*) FROM `v4_uw_ties` WHERE (`a` = ? OR `b` = ?) AND `kind` = 'friend'", [$g, $g], 0) >= MCC_UW_FRIENDS[0]) {
                    string_no(uw_name($g) . ' have as many friends as they can keep.');
                }
            }
            uw_tie_set($a, $b, ['kind' => 'friend', 'trust' => max(MCC_UW_TRUST[0], $t['trust']), 'pact' => 0, 'since' => $now, 'until' => 0, 'turn' => 0, 'turn_at' => 0, 'why' => substr($why, 0, 250)]);
            $db->exec("UPDATE `v4_resident_gangs` SET `foe` = 0, `foe_why` = '' WHERE (`gang` = ? AND `foe` = ?) OR (`gang` = ? AND `foe` = ?)", [$a, $b, $b, $a]);
        });
    } catch (DomainException $no) {
        return $no->getMessage();
    }
    $pact = uw_paper($a, $b, $now);
    [$x, $y] = [uw_name($a), uw_name($b)];
    $quiet = $pact > 0 && uw_tie($a, $b)['quiet'];
    uw_note('friend', "{$x} and {$y} are friends now" . ($pact > 0 ? ($quiet ? ', with a treaty nobody is to know of' : ', with a treaty') : ', without a paper') . ($why === '' ? '' : ": {$why}"), ['gang' => $a, 'other' => $b]);
    if ($say !== '' && !$quiet) {
        uw_note('friend', uw_say($say, "friend/{$a}/{$b}/{$now}", ['a' => $x, 'b' => $y, 'c' => $c > 0 ? uw_name($c) : '']), ['open' => 1, 'gang' => $a, 'other' => $b, 'city' => (int)(uw_gangs()[$a]['city'] ?? 0)]);
    }
    return null;
}

/** A treaty for two friends, by the terms their kind signs (pact_resident_offer()). Its number, or 0 when there cannot be one now. */
function uw_paper(int $a, int $b, int $now): int
{
    global $db;
    $on = (int)(pact_between($a, $b)['id'] ?? 0);
    if ($on === 0) {
        $most = (int)$db->value("SELECT GREATEST((SELECT COUNT(*) FROM `v4_pacts` WHERE `state` = 'on' AND (`a` = ? OR `b` = ?)), (SELECT COUNT(*) FROM `v4_pacts` WHERE `state` = 'on' AND (`a` = ? OR `b` = ?)))", [$a, $a, $b, $b], 0);
        if ($most >= MCC_UW_FRIENDS[1]) {
            return 0;
        }
        try {
            $db->transaction(function () use ($db, $a, $b, $now, &$on): void {
                uw_lock([$a, $b]);
                if (($no = uw_free([$a, $b], true)) !== null) {
                    string_no($no);
                }
                $on = (int)pact_resident_offer($a, $now, $b);
                if ($on === 0 || $db->value('SELECT `state` FROM `v4_pacts` WHERE `id` = ?', [$on]) !== 'on') {
                    string_no('Nobody signed.');
                }
                $t = uw_tie($a, $b);                     // friends everybody has been able to read about do not vanish from the page: this one is no secret
                $t['kind'] === 'friend' && $t['since'] < $now && $db->exec('UPDATE `v4_pacts` SET `hidden` = 0 WHERE `id` = ?', [$on]);
            });
        } catch (DomainException) {
            return 0;
        }
    }
    $db->exec("UPDATE `v4_uw_ties` SET `pact` = ? WHERE `a` = ? AND `b` = ? AND `kind` = 'friend'", [$on, min($a, $b), max($a, $b)]);
    return $on;
}

/** Friends who have nothing left to say to each other: notice is given, and nobody is hurt. */
function uw_cool(int $gang, int $other, int $now): ?string
{
    $quiet = uw_tie($gang, $other)['quiet'];
    $no = uw_locked([$gang, $other], function (array $rows) use ($gang, $other, $now): void {
        if (uw_tie($gang, $other)['kind'] !== 'friend') {
            string_no('They are not friends.');
        }
        $p = pact_between($gang, $other);
        $p !== null && $p['notice'] === '' && pact_give_notice($gang, (int)$rows[$gang]['gangPRESIDENT'], (int)$p['id']);          // refused when it is nearly over as it is
        uw_tie_set($gang, $other, ['kind' => 'cold', 'pact' => 0, 'since' => $now, 'turn' => 0, 'turn_at' => 0, 'why' => 'it went cold']);
    });
    $no === null && uw_note('cool', uw_say('cool', "cool/{$gang}/{$other}/{$now}", ['a' => uw_name($gang), 'b' => uw_name($other)]), ['open' => $quiet ? 0 : 1, 'gang' => $gang, 'other' => $other]);
    return $no;
}

/** Money for a friend who cannot make the rent. */
function uw_loan(int $from, int $to, int $now): ?string
{
    global $db;
    $sum = 0;
    $no = uw_locked([$from, $to], function () use ($db, $from, $to, &$sum): void {
        $kitty = array_map('intval', array_column($db->all('SELECT `gang`, `kitty` FROM `v4_resident_gangs` WHERE `gang` IN (?, ?) ORDER BY `gang` FOR UPDATE', [$from, $to]), 'kitty', 'gang'));
        $sum = min(MCC_UW_LOAN, intdiv($kitty[$from] - $kitty[$to], 4));
        if ($sum < 500 || !uw_kitty($from, -$sum) || !uw_kitty($to, $sum)) {
            string_no('There is not enough of it to lend.');
        }
    });
    if ($no === null) {
        uw_trust($from, $to, 12, 'the rent was found when it was needed');
        uw_note('loan', uw_say('loan', "loan/{$from}/{$to}/{$now}", ['a' => uw_name($to), 'b' => uw_name($from), 'money' => money_formatter($sum)]), ['open' => uw_tie($from, $to)['quiet'] ? 0 : 1, 'gang' => $from, 'other' => $to, 'money' => $sum]);
    }
    return $no;
}

/* ---- going back on it ---- */

/** Why this gang might go back on this friend: [key of a line, who else is in it (would pay for it, or cannot stand the friend), how much], or null when there is no reason. $g, $f: of uw_gangs(). */
function uw_motive(array $g, array $f, array $ties): ?array
{
    $plan = function_exists('uw_plan') ? uw_plan($g['gang']) : null;
    $mine = uw_ties_of($ties, $g['gang']);
    $payer = $side = null;
    foreach (uw_ties_of($ties, $f['gang']) as $other => $t) {
        $side = $t['kind'] === 'foe' && ($mine[$other]['kind'] ?? '') === 'friend' ? $other : $side;
        $o = uw_gangs()[$other] ?? null;
        if ($t['kind'] === 'foe' && $o !== null && $other !== $g['gang'] && $t['trust'] <= -60 && $o['kitty'] >= max(10000, $g['kitty']) && ($mine[$other]['trust'] ?? 0) > MCC_UW_TRUST[2] && $o['kitty'] > ($payer['kitty'] ?? 0)) {
            $payer = $o;
        }
    }
    if ($plan !== null && (int)$plan['target'] === $f['gang']) {
        return ['want', 0, 0];
    }
    if ($g['broke'] > 0 && $f['kitty'] > 3 * $g['kitty']) {
        return ['money', 0, 0];
    }
    $why = array_values(array_filter([
        in_array($f['gang'], array_column(uw_cities(), 'g'), true) && $f['members'] > $g['members'] ? ['strong', 0, 0] : null,
        $payer !== null && in_array($g['temper'], ['sly', 'cold'], true) ? ['bought', $payer['gang'], min(25000, intdiv($payer['kitty'], 5))] : null,
        $side !== null ? ['side', $side, 0] : null,
        $f['form'] <= -2 || $f['broke'] >= 3 ? ['weak', 0, 0] : null,
        $f['city'] === $g['city'] ? ['city', 0, 0] : null,
    ]));
    return $why ? $why[random_int(0, count($why) - 1)] : null;
}

/** Somebody means to go back on a friend at $at. Nobody is told. $motive: from uw_motive(), or null for 'they have had enough'. Null when it is so, or why not. */
function uw_turn_plan(int $gang, int $friend, int $at, ?array $motive = null): ?string
{
    global $db;
    [$why, $by, $sum] = $motive ?? ['other', 0, 0];
    if (($no = uw_free(array_filter([$gang, $friend, $by]))) !== null) {
        return $no;
    }
    if ($db->exec("UPDATE `v4_uw_ties` SET `turn` = ?, `turn_at` = ? WHERE `a` = ? AND `b` = ? AND `kind` = 'friend' AND `turn` = 0", [$gang, $at, min($gang, $friend), max($gang, $friend)]) !== 1) {
        return 'They are not friends, or one of them means to go back on it already.';
    }
    uw_gang_mark($gang, 'turn', ['on' => $friend, 'why' => $why, 'by' => $by, 'sum' => $sum]);
    uw_note('turn', uw_name($gang) . ' mean to go back on ' . uw_name($friend) . ': ' . uw_line('table', "why_{$why}", "why/{$gang}/{$at}", ['c' => $by > 0 ? uw_name($by) : '', 'money' => money_formatter($sum)]), ['gang' => $gang, 'other' => $friend, 'money' => $sum]);
    return null;
}

/** They go back on it. The paper is torn, or given notice by those who have manners. Null when it is done, or why not: then nobody means to any more. */
function uw_turn_now(int $gang, int $friend, int $now): ?string
{
    global $db;
    $g = uw_gang($gang);
    $st = $g['st']['turn'] ?? [];
    $st = ($st['on'] ?? 0) === $friend ? $st : ['why' => 'other', 'by' => 0, 'sum' => 0];
    $mild = in_array($g['temper'] ?? '', ['kind', 'nervy'], true) || pact_manner($gang) === 'widow';
    $paper = false;
    $quiet = uw_tie($gang, $friend)['quiet'];
    $no = uw_locked(array_filter([$gang, $friend, $st['by']]), function (array $rows) use ($db, $gang, $friend, $now, $st, $mild, &$paper, &$quiet): void {
        $t = $db->row('SELECT `kind` FROM `v4_uw_ties` WHERE `a` = ? AND `b` = ? FOR UPDATE', [min($gang, $friend), max($gang, $friend)]);
        if (($t['kind'] ?? '') !== 'friend') {
            string_no('They are not friends any more as it is.');
        }
        $p = pact_between($gang, $friend);
        $boss = (int)$rows[$gang]['gangPRESIDENT'];
        $paper = $p !== null;
        $quiet = $quiet || (int)($p['hidden'] ?? 0) === 1;           // or signed since, and not on the table's books yet
        if ($p !== null && $mild) {
            pact_give_notice($gang, $boss, (int)$p['id']);          // refused when it is nearly over as it is
        } elseif ($p !== null && !($did = pact_tear($gang, $boss, (int)$p['id']))['ok']) {
            string_no($did['why']);
        }
        if ($st['sum'] > 0 && (!uw_kitty($st['by'], -$st['sum']) || !uw_kitty($gang, $st['sum']))) {
            string_no('Whoever was going to pay for it could not.');
        }
        uw_tie_set($gang, $friend, ['kind' => 'foe', 'trust' => $mild ? -60 : -90, 'pact' => 0, 'since' => $now, 'until' => 0, 'turn' => 0, 'turn_at' => 0, 'why' => uw_name($gang) . ' went back on it']);
        uw_grudge($friend, $gang, $now);
    });
    uw_gang_mark($gang, 'turn', null);
    if ($no !== null) {
        $db->exec('UPDATE `v4_uw_ties` SET `turn` = 0, `turn_at` = 0 WHERE `a` = ? AND `b` = ?', [min($gang, $friend), max($gang, $friend)]);
        uw_note('turn', uw_line('table', 'turn_off', "{$gang}", ['a' => uw_name($gang), 'b' => uw_name($friend)]) . ": {$no}", ['gang' => $gang, 'other' => $friend]);
        return $no;
    }
    uw_table_memory(function (array &$m) use ($now): void { $m['turned'] = $now; });
    $hush = $mild && $paper && $quiet;                   // notice given on a treaty nobody knows of, which holds for another day or two: nobody hears of that either
    uw_note('betrayed', uw_say($mild && $paper ? 'turned_notice' : "turned_{$st['why']}", "turned/{$gang}/{$friend}/{$now}", ['a' => uw_name($gang), 'b' => uw_name($friend)]), ['open' => $hush ? 0 : 2, 'gang' => $gang, 'other' => $friend, 'city' => $g['city']]);
    uw_happened('betrayed', ['gang' => $gang, 'other' => $friend] + ($hush ? ['quiet' => true] : []));
    return null;
}

/** One gang has a score to settle with another: where ResidentWars.php looks first when they next want a war, which may be soon, unless they have promised somebody to keep quiet. 'grudge' tells it that it is this and nothing else: a gang of players is not looked at that time. */
function uw_grudge(int $gang, int $with, int $now): void
{
    global $db;
    if (uw_free([$gang, $with]) !== null) {
        return;                                          // it would be a player's war as well
    }
    $db->exec("UPDATE `v4_resident_gangs` SET `foe` = ?, `foe_why` = 'grudge', `feud` = IF(EXISTS (SELECT 1 FROM `v4_uw_ties` WHERE `kind` = 'truce' AND `until` > ? AND (`a` = ? OR `b` = ?)), `feud`, LEAST(`feud`, ?)) WHERE `gang` = ?", [$with, $now, $gang, $gang, $now + random_int(12, 48) * 3600, $gang]);
}

/* ---- a gang's turn ---- */

uw_think('ties', 30, function (array $g, int $now): bool {
    global $db;
    [$us, $all, $every] = [$g['gang'], uw_gangs(), uw_ties()];
    $ties = array_intersect_key(uw_ties_of($every, $us), $all);
    if (uw_seen_wars($us, $ties, $now) || uw_seen_papers($us, $ties, $now)) {
        return true;
    }
    foreach ($ties as $o => $t) {
        if ($t['kind'] === 'truce' && $t['until'] <= $now) {
            $db->exec("UPDATE `v4_uw_ties` SET `until` = 0, `since` = ?, `kind` = IF(`trust` <= -45, 'foe', 'cold') WHERE `a` = ? AND `b` = ? AND `kind` = 'truce'", [$now, $t['a'], $t['b']]);
            uw_note('truce', 'The truce between ' . uw_name($us) . ' and ' . uw_name($o) . ' has run its time', ['gang' => $us, 'other' => $o]);
        } elseif ($t['turn'] === $us && $t['turn_at'] <= $now) {
            return uw_turn_now($us, $o, $now) === null;
        }
    }
    $friends = array_filter($ties, fn (array $t): bool => $t['kind'] === 'friend');
    foreach ($friends as $o => $t) {
        if ($t['trust'] < MCC_UW_TRUST[3] && $t['turn'] === 0) {
            return uw_cool($us, $o, $now) === null;
        }
        if ($all[$o]['broke'] > 0 && $g['broke'] === 0 && $g['kitty'] > 3 * $all[$o]['kitty'] + 5000 && $t['turn'] !== $us && random_int(1, 6) === 1) {
            return uw_loan($us, $o, $now) === null;
        }
        if ($t['pact'] === 0 && $t['since'] < $now - 86400 && random_int(1, 6) === 1 && uw_paper($us, $o, $now) > 0) {
            uw_note('friend', uw_name($us) . ' and ' . uw_name($o) . ' have put it on paper after all', ['gang' => $us, 'other' => $o]);
            return true;
        }
    }
    if (uw_wants_out($g, $friends, $every, $now)) {
        return true;
    }
    $near = array_filter($ties, fn (array $t): bool => $t['kind'] === 'cold' && $t['trust'] >= MCC_UW_TRUST[0]);
    if ($near && count($friends) < MCC_UW_FRIENDS[0]) {
        uasort($near, fn (array $a, array $b): int => $b['trust'] <=> $a['trust']);
        $o = (int)array_key_first($near);
        $them = array_keys(array_filter(uw_ties_of($every, $o), fn (array $t): bool => $t['kind'] === 'foe'));
        $c = array_values(array_intersect($them, array_keys(array_filter($ties, fn (array $t): bool => $t['kind'] === 'foe'))))[0] ?? 0;
        if (uw_join($us, $o, $near[$o]['why'], $now, $c > 0 ? 'friend_foe' : 'friend', $c) === null) {
            return true;
        }
    }
    foreach ($ties as $o => $t) {                        // a promise, and somebody who cannot keep it
        if ($t['kind'] === 'truce' && $t['trust'] <= MCC_UW_TRUST[1] && in_array($g['temper'], ['hot', 'proud'], true) && $g['members'] > $all[$o]['members'] && random_int(1, 60) === 1
            && uw_war($us, $o, uw_line('table', 'truce_break', "break/{$us}/{$now}")) === null) {
            uw_seen_wars($us, [$o => $t], $now);
            return true;
        }
    }
    random_int(1, 2) === 1 && uw_small_thing($g, $ties, $every, $now);
    return false;
});

/** Whether a gang decides now to go back on one of its friends some day soon. */
function uw_wants_out(array $g, array $friends, array $every, int $now): bool
{
    $odds = MCC_UW_TURNS[$g['temper']] ?? 0;
    $on = array_filter($friends, fn (array $t): bool => $t['turn'] === 0 && $t['since'] < $now - 3 * 86400);
    if ($odds === 0 || !$on || array_filter($every, fn (array $t): bool => $t['turn'] > 0) || random_int(1, 1000) > $odds * count($on) * 3) {
        return false;
    }
    $o = array_rand($on);
    $why = uw_motive($g, uw_gangs()[$o], $every);
    return $why !== null && uw_table_memory(fn (array &$m): int => (int)($m['turned'] ?? 0)) < $now - MCC_UW_TURN_REST && uw_turn_plan($g['gang'], (int)$o, $now + random_int(...MCC_UW_TURN_IN), $why) === null;
}

/** Something between two of them that nobody would put in the paper. Whom it is with, how much of it and why follows from how things are. */
function uw_small_thing(array $g, array $ties, array $every, int $now): void
{
    $all = uw_gangs();
    [$us, $pool] = [$g['gang'], []];
    foreach ($all as $o => $x) {                         // whoever lives there, and whoever they have something with, comes to mind first
        $o !== $us && array_push($pool, ...array_fill(0, 1 + ($x['city'] === $g['city'] ? 3 : 0) + (abs($ties[$o]['trust'] ?? 0) >= 15 ? 3 : 0), $o));
    }
    if (!$pool) {
        return;
    }
    $o = $pool[random_int(0, count($pool) - 1)];
    [$by, $key, $c] = uw_pull($g, $all[$o], $ties, uw_ties_of($every, $o), great_gangs($us)[$o] ?? '');
    $by += random_int(-3, 3);
    if ($by === 0) {
        return;
    }
    if (($by > 0) !== str_starts_with($key, 'warm')) {
        [$key, $c] = [$by > 0 ? 'warm' : 'cold', 0];
    }
    $why = uw_line('table', $key, "small/{$us}/{$o}/{$now}", ['c' => $c > 0 ? uw_name($c) : '']);
    $was = $ties[$o]['trust'] ?? 0;
    uw_trust($us, $o, $by, $why);
    abs($by) >= 8 && uw_note('trust', uw_name($us) . ' and ' . uw_name($o) . ($by > 0 ? ' get on better: ' : ' get on worse: ') . $why, ['gang' => $us, 'other' => $o]);
    if ($was > MCC_UW_TRUST[1] && $was + $by <= MCC_UW_TRUST[1] && ($ties[$o]['kind'] ?? 'cold') === 'cold') {
        uw_note('foe', uw_say('foe', "foe/{$us}/{$o}/{$now}", ['a' => uw_name($us), 'b' => uw_name($o)]), ['open' => 1, 'gang' => $us, 'other' => $o, 'city' => $g['city']]);
        $g['foe'] === 0 && uw_grudge($us, $o, $now + 3 * 86400);
    }
}

/** Which way two of them are drawn, by how things stand: [how much, the strongest reason, the gang in it]. $theirs: what the other has with everybody. $kin: '', own, kin or feud. */
function uw_pull(array $g, array $x, array $ties, array $theirs, string $kin): array
{
    $why = [];
    $x['city'] === $g['city'] ? $why[] = [-5, 'cold_city', 0] : $why[] = [2, 'warm_far', 0];
    $kin === 'feud' ? $why[] = [-7, 'cold_kin', 0] : ($kin !== '' && $why[] = [7, 'warm_kin', 0]);
    $common = $side = $between = 0;
    foreach ($theirs as $c => $t) {
        $mine = $ties[$c]['kind'] ?? '';
        $common = $t['kind'] === 'foe' && $mine === 'foe' ? $c : $common;
        $side = $t['kind'] === 'friend' && $mine === 'foe' ? $c : $side;
        $between = $t['kind'] === 'foe' && $mine === 'friend' ? $c : $between;
    }
    $common > 0 && $why[] = [8, 'warm_foe', $common];
    $side > 0 ? $why[] = [-5, 'cold_side', $side] : ($between > 0 && $why[] = [-5, 'cold', 0]);
    in_array('kind', [$g['temper'], $x['temper']], true) && $why[] = [3, 'warm_kind', 0];
    in_array('proud', [$g['temper'], $x['temper']], true) && $why[] = [-3, 'cold_proud', 0];
    $by = array_sum(array_column($why, 0));
    usort($why, fn (array $a, array $b): int => $by >= 0 ? $b[0] <=> $a[0] : $a[0] <=> $b[0]);
    return [max(-10, min(10, $by)), $why[0][1], $why[0][2]];
}

/** The wars a gang is in, or has been in, with others who are in this: each beginning and each end counts once between them. Whether the city was told something. */
function uw_seen_wars(int $us, array $ties, int $now): bool
{
    global $db;
    $since = time() - 5 * 86400;
    $told = false;
    foreach ($db->all("SELECT `id`, `a`, `b`, `started`, `state` FROM `v4_wars` WHERE `a` = ? AND (`ended` = 0 OR `ended` > ?) UNION ALL SELECT `id`, `a`, `b`, `started`, `state` FROM `v4_wars` WHERE `b` = ? AND (`ended` = 0 OR `ended` > ?)", [$us, $since, $us, $since]) as $w) {
        [$a, $b] = [(int)$w['a'], (int)$w['b']];
        $o = $a === $us ? $b : $a;
        if (!isset(uw_gangs()[$o])) {
            continue;
        }
        if ((int)$w['started'] > $since && uw_once("s{$w['id']}")) {
            $kind = ($ties[$o] ?? uw_tie($us, $o))['kind'];
            if ($kind === 'truce') {
                uw_truce_broken($a, $b, $now);
                $told = true;
            } elseif ($kind === 'friend') {
                uw_tie_set($a, $b, ['kind' => 'foe', 'trust' => -80, 'pact' => 0, 'since' => $now, 'turn' => 0, 'turn_at' => 0, 'why' => uw_name($a) . ' went to war on a friend']);
                uw_happened('betrayed', ['gang' => $a, 'other' => $b]);
            } else {
                uw_trust($a, $b, -25, 'a war');
            }
        }
        if ($w['state'] !== 'on' && uw_once("e{$w['id']}")) {
            uw_trust($a, $b, $w['state'] === 'draw' ? 10 : -10, $w['state'] === 'draw' ? 'a war that nobody won' : 'the last war, and who won it');
        }
    }
    return $told;
}

/** What has become of a gang's treaties since it last looked: one that somebody else's hand has torn is a friend lost, one that has run leaves an understanding, and one they signed by themselves (Pacts.php) is a friend found. */
function uw_seen_papers(int $us, array $ties, int $now): bool
{
    global $db;
    $known = array_filter(array_column($ties, 'pact'));
    $seen = "SELECT `id`, `a`, `b`, `state`, `how`, `broke`, `notice`, `ends` FROM `v4_pacts` WHERE";
    foreach ($db->all("{$seen} `a` = ? AND `state` = 'on' UNION {$seen} `b` = ? AND `state` = 'on'" . ($known ? " UNION {$seen} `id` IN (" . implode(', ', $known) . ')' : ''), [$us, $us]) as $p) {
        $o = (int)$p['a'] === $us ? (int)$p['b'] : (int)$p['a'];
        $t = $ties[$o] ?? null;
        if (!isset(uw_gangs()[$o])) {
            continue;
        }
        if ($p['state'] === 'on') {
            if ($p['notice'] === '' && (int)$p['ends'] > $now + MCC_PACT_NOTICE && ($t['kind'] ?? 'cold') !== 'friend') {          // nor one that is nearly over: no notice can be given on that
                uw_tie_set($us, $o, ['kind' => 'friend', 'trust' => max(35, $t['trust'] ?? 0), 'pact' => (int)$p['id'], 'since' => $now, 'until' => 0, 'why' => 'a treaty they signed of their own accord']);
                uw_note('friend', uw_name($us) . ' and ' . uw_name($o) . ' are friends now: they have signed a treaty', ['gang' => $us, 'other' => $o]);
            }
            continue;
        }
        $gone = $db->exec("UPDATE `v4_uw_ties` SET `pact` = 0 WHERE `a` = ? AND `b` = ? AND `pact` = ?", [min($us, $o), max($us, $o), (int)$p['id']]) === 1;
        if ($gone && $p['how'] === 'broken' && ($t['kind'] ?? '') === 'friend') {
            $by = (int)$p[$p['broke'] === 'b' ? 'b' : 'a'];
            $them = $by === $us ? $o : $us;
            uw_tie_set($us, $o, ['kind' => 'foe', 'trust' => -70, 'since' => $now, 'turn' => 0, 'turn_at' => 0, 'why' => uw_name($by) . ' broke the treaty']);
            uw_grudge($them, $by, $now);
            uw_note('betrayed', uw_say('turned_other', "torn/{$p['id']}", ['a' => uw_name($by), 'b' => uw_name($them)]), ['open' => 1, 'gang' => $by, 'other' => $them]);
            uw_happened('betrayed', ['gang' => $by, 'other' => $them]);
            return true;
        }
    }
    return false;
}

/* ---- peace ---- */

/**
 * Peace between these gangs for so many days: the wars among them are over, nobody has won, and nobody starts another. Whoever a player could lose by is left out of it. $purses: [[from, to, sum], ...] out of one kitty and into another.
 * $close: something to do in the same breath. Returns ['gangs', 'wars', 'paid' => the purses that were paid], or why not.
 */
function uw_quiet(array $gangs, int $days, int $now, array $purses = [], ?callable $close = null): array|string
{
    global $db;
    $gangs = array_values(array_unique(array_map('intval', $gangs)));
    $days = max(1, min(60, $days));
    try {
        $out = string_alone(fn (): array => $db->transaction(function () use ($db, $gangs, $days, $now, $purses, $close): array {
            uw_lock($gangs);
            $in = uw_free($gangs, true) === null ? $gangs : array_values(array_filter($gangs, fn (int $g): bool => uw_free([$g], true) === null));
            if (count($in) < 2) {
                string_no('There are not two of them that can be left to it.');
            }
            [$list, $until, $wars, $paid] = [implode(', ', $in), $now + $days * 86400, 0, []];
            foreach ($db->all("SELECT `warID` FROM `gangwars` WHERE `warDECLARER` IN ({$list}) AND `warDECLARED` IN ({$list}) ORDER BY `warID`") as $w) {
                $wars += (int)gang_war_call_off((int)$w['warID']);
                uw_once("e{$w['warID']}");
            }
            foreach ($in as $i => $a) {
                foreach (array_slice($in, $i + 1) as $b) {
                    $db->run("INSERT INTO `v4_uw_ties` (`a`, `b`, `kind`, `trust`, `since`, `until`, `why`) VALUES (?, ?, 'truce', 15, ?, ?, 'they agreed to stop') ON DUPLICATE KEY UPDATE `trust` = LEAST(100, GREATEST(-55, `trust` + 15)),
                        `since` = IF(`kind` = 'friend', `since`, VALUES(`since`)), `until` = IF(`kind` = 'friend', 0, GREATEST(`until`, VALUES(`until`))), `why` = VALUES(`why`), `kind` = IF(`kind` = 'friend', 'friend', 'truce')", [min($a, $b), max($a, $b), $now, $until]);
                }
            }
            $db->exec("UPDATE `v4_resident_gangs` SET `foe` = 0, `foe_why` = '' WHERE `gang` IN ({$list}) AND `foe` IN ({$list})");
            $db->exec("UPDATE `v4_resident_gangs` SET `feud` = GREATEST(`feud`, ?) WHERE `gang` IN ({$list})", [$until]);          // where ResidentWars.php reads when they next go looking for somebody
            foreach ($purses as [$from, $to, $sum]) {
                if ($sum > 0 && in_array($from, $in, true) && in_array($to, $in, true) && uw_kitty($from, -$sum)) {
                    uw_kitty($to, $sum) || string_no('The purse went missing.');
                    $paid[] = [$from, $to, $sum];
                }
            }
            $close !== null && $close($in);
            return ['gangs' => $in, 'wars' => $wars, 'paid' => $paid];
        }), []);
    } catch (DomainException $no) {
        return $no->getMessage();
    }
    if (!$out) {
        return 'The residents are busy. Try again in a moment.';
    }
    unset($GLOBALS['mcc_resident_fighting']);
    war_news_out();
    uw_happened('peace', ['gangs' => $out['gangs']]);
    return $out;
}

/** The same, for whoever sends for it, and the city is told. Null when there is peace, or why not. */
function uw_peace(array $gangs, int $days, string $why, int $now): ?string
{
    $did = uw_quiet($gangs, $days, $now);
    if (is_string($did)) {
        return $did;
    }
    uw_note('truce', uw_say('peace', "peace/{$now}/" . implode('/', $did['gangs']), ['names' => uw_names($did['gangs']), 'days' => max(1, min(60, $days))]), ['open' => 2, 'gang' => $did['gangs'][0], 'other' => $did['gangs'][1]]);
    $why !== '' && uw_note('truce', 'Why they agreed to stop: ' . $why, ['gang' => $did['gangs'][0], 'other' => $did['gangs'][1]]);
    return null;
}

/** Somebody went to war with a truce on. The two are foes, whoever else has a truce with the one who did it is bound by it no more, and all of them think less of them. */
function uw_truce_broken(int $by, int $on, int $now): void
{
    global $db;
    $days = intdiv(max(0, $now - uw_tie($by, $on)['since']), 86400);
    uw_tie_set($by, $on, ['kind' => 'foe', 'trust' => -80, 'since' => $now, 'until' => 0, 'why' => uw_name($by) . ' broke the truce']);
    $with = [];
    foreach (uw_ties_of(uw_ties(), $by) as $o => $t) {
        if ($t['kind'] === 'truce') {
            $with[] = $o;
            $to = max(-100, $t['trust'] - 30);
            uw_tie_set($by, $o, ['kind' => $to <= MCC_UW_TRUST[1] ? 'foe' : 'cold', 'trust' => $to, 'since' => $now, 'until' => 0, 'why' => uw_name($by) . ' broke their word to ' . uw_name($on)]);
        }
    }
    uw_trust_all($by, -10, '', $on);
    foreach ($with as $o) {
        (int)$db->value('SELECT `foe` FROM `v4_resident_gangs` WHERE `gang` = ?', [$o], 0) === 0 && uw_grudge($o, $by, $now);
    }
    uw_sway((int)(uw_gangs()[$by]['boss'] ?? 0), -10);
    uw_note('truce', uw_say('truce_broken', "broken/{$by}/{$on}/{$now}", ['a' => uw_name($by), 'b' => uw_name($on), 'span' => $days < 2 ? 'about a day' : "{$days} days"]), ['open' => 2, 'gang' => $by, 'other' => $on]);
}

/* ---- the elder's table ---- */

function uw_table_row(?array $r): ?array
{
    if ($r !== null) {
        foreach (['id', 'elder', 'city', 'began', 'due', 'ended'] as $k) {
            $r[$k] = (int)$r[$k];
        }
        $r['st'] = uw_unpack((string)$r['st']) + ['who' => '', 'place' => '', 'stage' => 'ask', 'in' => [], 'days' => 7, 'purses' => [], 'lines' => []];
    }
    return $r;
}

/** The table that is laid now, or null. */
function uw_table(): ?array
{
    global $db;
    return uw_table_row($db->row("SELECT * FROM `v4_uw_tables` WHERE `slot` = 'on'"));
}

/** The last few that are over, the latest first. */
function uw_tables_past(int $n = 5): array
{
    global $db;
    return array_map(uw_table_row(...), $db->all('SELECT * FROM `v4_uw_tables` WHERE `ended` > 0 ORDER BY `ended` DESC, `id` DESC LIMIT ' . max(1, min(50, $n))));
}

/** Who has a quarrel with whom among them now: [[a, b, how bad], ...], the worst first. A war counts for more than any grudge. */
function uw_quarrels(): array
{
    global $db;
    $all = uw_gangs();
    $out = [];
    foreach (uw_ties() as $t) {
        if ($t['kind'] === 'foe' && isset($all[$t['a']], $all[$t['b']])) {
            $out["{$t['a']}-{$t['b']}"] = [$t['a'], $t['b'], -$t['trust']];
        }
    }
    $in = implode(', ', array_keys($all)) ?: '0';
    foreach ($db->all("SELECT `warDECLARER` AS `a`, `warDECLARED` AS `b` FROM `gangwars` WHERE `warDECLARER` IN ({$in}) AND `warDECLARED` IN ({$in})") as $w) {
        [$a, $b] = [min((int)$w['a'], (int)$w['b']), max((int)$w['a'], (int)$w['b'])];
        $out["{$a}-{$b}"] = [$a, $b, 200];
    }
    usort($out, fn (array $x, array $y): int => [$y[2], $x[0], $x[1]] <=> [$x[2], $y[0], $y[1]]);
    return $out;
}

/** Which of these gangs may be asked anything at all: uw_free() of all of them, which is mostly the end of it, or of each. */
function uw_free_of(array $gangs): array
{
    global $db;
    if (uw_free($gangs) === null) {
        return array_values(array_map('intval', $gangs));
    }
    $in = implode(', ', array_map('intval', $gangs)) ?: '0';
    $not = array_column($db->all("SELECT `gang` AS `g` FROM `users` WHERE `gang` IN ({$in}) AND `user_level` <> 0 UNION SELECT `a`.`appGANG` FROM `applications` AS `a` INNER JOIN `users` AS `u` ON `u`.`userid` = `a`.`appUSER` WHERE `a`.`appGANG` IN ({$in}) AND `u`.`user_level` <> 0
        UNION SELECT `x`.`gangID` FROM `gangs` AS `x` INNER JOIN `v4_king_patrons` AS `k` ON `k`.`climber` = `x`.`gangPRESIDENT` WHERE `x`.`gangID` IN ({$in})"), 'g');
    return array_values(array_filter(array_diff(array_map('intval', $gangs), array_map('intval', $not)), fn (int $g): bool => uw_free([$g]) === null));
}

/** Why somebody cannot sit at the head of a table with these gangs at it, or null. Residents only, about and well, of none of those gangs, and nobody a player counts on. */
function uw_elder_bar(int $id, array $gangs): ?string
{
    global $db;
    $u = $db->row('SELECT `u`.`gang`, `u`.`hospital`, `u`.`jail` FROM `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` AND `r`.`state` = 1 WHERE `u`.`userid` = ? AND `u`.`user_level` = 0', [$id]);
    return match (true) {
        $u === null => 'That is not somebody who lives here.',
        in_array((int)$u['gang'], $gangs, true) => 'They are in one of the gangs it is about.',
        (int)$u['hospital'] > 0 || (int)$u['jail'] > 0 => 'They are not able to come.',
        !uw_unasked([$id]) || string_backed([$id]) || string_busy([$id]) => 'A player is counting on them.',
        default => null,
    };
}

/** Somebody nobody likes to refuse, by clout and by years in the city, and not one who has done it lately. 0 when there is none. */
function uw_elder(array $gangs): int
{
    global $db;
    $out = implode(', ', array_map('intval', $gangs)) ?: '0';
    $fit = "INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` AND `u`.`gang` NOT IN ({$out}) AND `u`.`user_level` = 0 AND `u`.`hospital` = 0 AND `u`.`jail` = 0";
    $ids = array_map('intval', [...array_column($db->all("SELECT `r`.`userid` FROM `v4_resident_sway` AS `r` FORCE INDEX (`most`) {$fit} ORDER BY `r`.`clout` DESC LIMIT 40"), 'userid'),
        ...array_column($db->all("SELECT `r`.`userid` FROM `v4_residents` AS `r` FORCE INDEX (`newest`) {$fit} WHERE `r`.`state` = 1 ORDER BY `r`.`came` LIMIT 40"), 'userid')]);
    if (!$ids) {
        return 0;
    }
    $lately = array_column(uw_tables_past(3), 'elder');
    $in = implode(', ', array_unique($ids));
    $score = [];
    foreach ($db->all("SELECT `r`.`userid`, `r`.`came`, `u`.`gang`, COALESCE(`s`.`clout`, 0) AS `clout` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` LEFT JOIN `v4_resident_sway` AS `s` ON `s`.`userid` = `r`.`userid`
        WHERE `r`.`userid` IN ({$in}) AND `r`.`state` = 1 AND `u`.`user_level` = 0 AND `u`.`hospital` = 0 AND `u`.`jail` = 0") as $r) {
        if (!in_array((int)$r['gang'], $gangs, true) && !in_array((int)$r['userid'], $lately, true)) {
            $score[(int)$r['userid']] = (int)$r['clout'] + min(120, intdiv(max(0, time() - (int)$r['came']), 86400));
        }
    }
    arsort($score);
    foreach (array_slice(array_keys($score), 0, 6) as $id) {
        if (uw_elder_bar($id, $gangs) === null) {
            return $id;
        }
    }
    return 0;
}

/** Lay a table. $elder: who asks (0: whoever is fit for it); $city: where (0: where the worst of it is). Null when they have been asked, or why not. */
function uw_table_call(int $elder, int $city, int $now, string $why = ''): ?string
{
    global $db;
    if (uw_table() !== null) {
        return 'There is a table laid as it is.';
    }
    $quarrels = uw_quarrels();
    $seats = [];
    foreach ($quarrels as [$a, $b]) {
        $seats += [$a => 1, $b => 1];
    }
    $seats = array_slice(uw_free_of(array_slice(array_keys($seats), 0, MCC_UW_SEATS + 3)), 0, MCC_UW_SEATS);
    if (!uw_quarrel_in($quarrels, $seats)) {
        return 'Nobody who could come has a quarrel worth a table.';
    }
    $elder = $elder > 0 ? $elder : uw_elder($seats);
    if ($elder === 0) {
        return 'There is nobody they would all listen to.';
    }
    if (($no = uw_elder_bar($elder, $seats)) !== null) {
        return $no;
    }
    $city = $city > 0 ? $city : uw_gangs()[$seats[0]]['city'];
    if (city_name($city) === '') {
        return 'There is no such city.';
    }
    $who = resident_plain((string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$elder], ''));
    $st = ['who' => $who, 'place' => uw_line('table', 'place', "place/{$now}/{$elder}"), 'stage' => 'ask', 'in' => [], 'days' => MCC_UW_TRUCE_DAYS[random_int(0, 2)], 'purses' => [], 'lines' => []];
    foreach ($seats as $g) {
        $st['in'][$g] = ['name' => uw_name($g), 'said' => 'asked', 'why' => ''];
    }
    $line = uw_say('table_call', "call/{$now}/{$elder}", ['who' => $who, 'n' => uw_many(count($seats)), 'city' => city_name($city), 'place' => $st['place']]);
    $st['lines'][] = [$now, $line];
    if ($db->exec("INSERT IGNORE INTO `v4_uw_tables` (`slot`, `elder`, `city`, `began`, `due`, `why`, `st`) VALUES ('on', ?, ?, ?, ?, ?, ?)", [$elder, $city, $now, $now + 3 * 86400, substr($why, 0, 250), uw_pack($st)]) !== 1) {
        return 'There is a table laid as it is.';
    }
    uw_note('table', $line, ['open' => 2, 'city' => $city, 'who' => $elder]);
    $why !== '' && uw_note('table', "Why there is a table: {$why}", ['city' => $city, 'who' => $elder]);
    return null;
}

/** Whether two of these have a quarrel with each other. */
function uw_quarrel_in(array $quarrels, array $gangs): bool
{
    foreach ($quarrels as [$a, $b]) {
        if (in_array($a, $gangs, true) && in_array($b, $gangs, true)) {
            return true;
        }
    }
    return false;
}

/** How ready a gang is to listen, 0 to 100, and what weighs most: [n, word]. $with: the others who are asked. */
function uw_ready(array $g, array $with, int $elder): array
{
    $ties = uw_ties_of(uw_ties(), $g['gang']);
    $worst = 0;
    $of = 0;
    foreach (array_diff($with, [$g['gang']]) as $o) {
        $of += $ties[$o]['trust'] ?? 0;
        $worst = ($ties[$o]['trust'] ?? 0) < min(-60, $ties[$worst]['trust'] ?? 0) ? $o : $worst;
    }
    $why = [
        'losing' => $g['form'] < 0 ? min(30, -8 * $g['form']) : 0, 'winning' => $g['form'] > 0 ? -min(30, 8 * $g['form']) : 0,
        'kind' => ['kind' => 22, 'nervy' => 18, 'sly' => 6][$g['temper']] ?? 0, 'proud' => ['hot' => -14, 'proud' => -22][$g['temper']] ?? 0,
        'broke' => $g['broke'] > 0 ? 14 : 0, 'elder' => min(20, intdiv(sway_of($elder), 8)), 'grudge' => max(-18, intdiv($of, 8)),
    ];
    $n = max(0, min(100, 68 + array_sum($why)));
    $up = array_search(max($why), $why, true);
    $down = array_search(min($why), $why, true);
    return [$n, max($why) >= 10 ? $up : '', min($why) <= -10 ? $down : '', $worst];
}

/** What the table does next. The time it wants to be asked again. */
function uw_table_step(array $t, int $now): int
{
    global $db;
    [$st, $all, $wait] = [$t['st'], uw_gangs(), random_int(...MCC_UW_TABLE_ASK)];
    $still = function (string ...$said) use (&$st): array {
        return array_keys(array_filter($st['in'], fn (array $s): bool => in_array($s['said'], $said, true)));
    };
    $seated = fn (): array => $still('asked', 'comes');
    if ($now > $t['due'] + 2 * 86400 || uw_elder_bar($t['elder'], $still('asked', 'comes')) !== null) {
        uw_table_end('gone', '', $now);
        return $now + $wait;
    }
    $here = array_flip(uw_free_of($seated()));
    foreach ($seated() as $g) {                          // broken up since, or somebody has come in who cannot be asked
        if (!isset($all[$g], $here[$g])) {
            $st['in'][$g]['said'] = 'away';
        }
    }
    $say = function (string $key, array $with, int $gang = 0) use (&$st, $t, $now): string {
        $line = uw_say($key, "{$key}/{$t['id']}/{$gang}", $with + ['who' => $st['who'], 'place' => $st['place'], 'city' => city_name($t['city'])]);
        $st['lines'][] = [$now, $line];
        return $line;
    };
    $tell = [];
    $asked = $still('asked');
    if ($st['stage'] === 'ask' && $asked) {
        $g = $asked[0];
        [$n, $for, $against, $worst] = uw_ready($all[$g], $still('asked', 'comes'), $t['elder']);
        $yes = random_int(1, 100) <= $n;
        $key = $yes ? 'comes' . ($for !== '' && $for !== 'proud' ? "_{$for}" : '') : 'stays' . ($against === '' || ($against === 'grudge' && $worst === 0) ? '' : "_{$against}");
        $why = uw_line('table', $key, "{$key}/{$t['id']}/{$g}", ['who' => $st['who'], 'c' => $worst > 0 ? uw_name($worst) : '']);
        $st['in'][$g] = ['name' => uw_name($g), 'said' => $yes ? 'comes' : 'stays', 'why' => $why];
        if (!$yes) {
            $line = $say('table_no', ['a' => uw_name($g), 'why' => $why], $g);
            count($still('stays')) === 1 && $tell[] = [$line, $g];
        }
        $wait = count($asked) > 1 ? $wait : 3600;
    } elseif ($st['stage'] === 'ask') {
        $come = $still('comes');
        if (!uw_quarrel_in(uw_quarrels(), $come)) {
            uw_table_end('empty', '', $now, $st);
            return $now + $wait;
        }
        $st['stage'] = 'sit';
        $st['purses'] = uw_purses($come);
        $tell[] = [$say('table_sit', ['n' => uw_many(count($come))]), $come[0]];
    } elseif ($st['stage'] === 'sit') {
        $st['stage'] = 'terms';
        foreach (uw_table_terms($st) as $line) {
            $st['lines'][] = [$now, $line];
        }
    } else {
        $come = $still('comes');
        foreach ($come as $g) {
            [$n] = uw_ready($all[$g], $come, $t['elder']);
            if (random_int(1, 100) > $n + 18) {          // whoever has sat down has half made up their mind
                $st['in'][$g]['said'] = 'out';
                $tell[] = [$say('table_out', ['a' => uw_name($g)], $g), $g];
            }
        }
        $sign = $still('comes');
        [$had, $line] = [$st, ''];
        $did = uw_quarrel_in(uw_quarrels(), $sign) ? uw_quiet($sign, $st['days'], $now, $st['purses'], function (array $in) use ($db, $t, $now, $had, &$st, $say, &$line): void {
            $st = $had;                                  // it may be done over
            foreach (array_keys($st['in']) as $g) {
                $st['in'][$g]['said'] = in_array($g, $in, true) ? 'signed' : ($st['in'][$g]['said'] === 'comes' ? 'away' : $st['in'][$g]['said']);
            }
            $st['stage'] = 'end';
            $line = $say('table_held', ['names' => uw_names($in), 'days' => $st['days']]);
            $db->exec("UPDATE `v4_uw_tables` SET `slot` = NULL, `ended` = ?, `how` = 'held', `st` = ? WHERE `id` = ? AND `slot` = 'on'", [$now, uw_pack($st), $t['id']]) === 1 || string_no('The table has been cleared.');
        }) : 'They could not agree.';
        foreach (array_slice($tell, 0, 1) as [$out, $g]) {
            uw_note('table', $out, ['open' => 1, 'gang' => $g, 'city' => $t['city'], 'who' => $t['elder']]);
        }
        foreach ($still('out') as $g) {                  // the others sat it out
            foreach ($sign as $o) {
                uw_trust($g, $o, -10, uw_name($g) . ' walked out of the table');
            }
        }
        if (is_string($did)) {
            uw_table_end('broke', $did, $now, $st);
            return $now + $wait;
        }
        foreach ($did['paid'] as [$from, $to, $sum]) {
            uw_note('table', uw_name($from) . ' paid ' . uw_name($to) . ' ' . money_formatter($sum) . ' at the table', ['gang' => $from, 'other' => $to, 'money' => $sum]);
        }
        uw_note('table', $line, ['open' => 2, 'city' => $t['city'], 'who' => $t['elder'], 'gang' => $did['gangs'][0], 'other' => $did['gangs'][1]]);
        uw_sway($t['elder'], 25);
        return $now + $wait;
    }
    if ($db->exec("UPDATE `v4_uw_tables` SET `st` = ? WHERE `id` = ? AND `slot` = 'on'", [uw_pack($st), $t['id']]) === 1) {
        foreach ($tell as [$line, $g]) {
            uw_note('table', $line, ['open' => 1, 'gang' => $g, 'city' => $t['city'], 'who' => $t['elder']]);
        }
    }
    return $now + $wait;
}

/** For each war among these: whoever is behind pays the other something for stopping. */
function uw_purses(array $gangs): array
{
    global $db;
    $in = implode(', ', array_map('intval', $gangs)) ?: '0';
    $out = [];
    foreach ($db->all("SELECT `t`.`a`, `t`.`b`, `t`.`a_score`, `t`.`b_score` FROM `gangwars` AS `w` INNER JOIN `v4_wars` AS `t` ON `t`.`id` = `w`.`warID` WHERE `w`.`warDECLARER` IN ({$in}) AND `w`.`warDECLARED` IN ({$in}) AND `t`.`a_score` <> `t`.`b_score`") as $w) {
        [$from, $to] = (int)$w['a_score'] < (int)$w['b_score'] ? [(int)$w['a'], (int)$w['b']] : [(int)$w['b'], (int)$w['a']];
        $sum = min(MCC_UW_PURSE, intdiv(uw_gangs()[$from]['kitty'], 10));
        $sum >= 500 && $out[] = [$from, $to, $sum];
    }
    return $out;
}

/** What is read out: plain sentences. */
function uw_table_terms(array $st): array
{
    $out = [uw_line('table', 'term_quiet', '1', ['days' => $st['days']]), uw_line('table', 'term_wars', '1')];
    foreach ($st['purses'] as [$from, $to, $sum]) {
        $out[] = uw_line('table', 'term_purse', '1', ['a' => $st['in'][$from]['name'] ?? uw_name($from), 'b' => $st['in'][$to]['name'] ?? uw_name($to), 'money' => money_formatter($sum)]);
    }
    return [...$out, uw_line('table', 'term_word', '1')];
}

/** Clear the table with nothing signed. $how: broke, empty, gone, or off (nobody is told why). Whether there was one. */
function uw_table_end(string $how, string $why, int $now, ?array $st = null): bool
{
    global $db;
    $t = uw_table();
    if ($t === null) {
        return false;
    }
    $st ??= $t['st'];
    $line = uw_say('table_' . ($how === 'off' ? 'gone' : $how), "end/{$t['id']}", ['who' => $st['who'], 'n' => uw_many(count($st['in'])), 'city' => city_name($t['city']), 'place' => $st['place']]);
    $st['lines'][] = [$now, $line];
    $st['stage'] = 'end';
    if ($db->exec("UPDATE `v4_uw_tables` SET `slot` = NULL, `ended` = ?, `how` = ?, `why` = IF(? = '', `why`, ?), `st` = ? WHERE `id` = ? AND `slot` = 'on'", [$now, $how, $why, substr($why, 0, 250), uw_pack($st), $t['id']]) !== 1) {
        return false;
    }
    uw_note('table', $line, ['open' => $how === 'broke' ? 2 : 1, 'city' => $t['city'], 'who' => $t['elder']]);
    return true;
}

/**
 * A table for a page, live or past; null for none. There is nothing secret in it: what nobody has said yet is not there. elder (number), who, city (name), place, stage, stages [[name, done, now or next], ...], in [['gang', 'name', 'said' (asked, comes,
 * stays, out, away or signed), 'word', 'why'], ...], terms (sentences, once they are read), lines [[at, line], ...], began, ended, how (held, broke, empty, gone, off, or '' while it is on).
 */
function uw_table_shown(?array $t): ?array
{
    if ($t === null) {
        return null;
    }
    $st = $t['st'];
    $at = (int)array_search($st['stage'], ['ask', 'sit', 'terms', 'end'], true);
    $read = in_array($st['stage'], ['terms', 'end'], true) && !in_array($t['how'], ['empty', 'gone', 'off'], true);
    $word = ['asked' => 'has been asked', 'comes' => 'is coming', 'stays' => 'is not coming', 'out' => 'walked out', 'away' => 'is not in it any more', 'signed' => 'signed'];
    $sat = $st['stage'] !== 'ask' ? ['comes' => 'is at the table'] : [];
    return ['id' => $t['id'], 'elder' => $t['elder'], 'who' => $st['who'], 'city' => city_name($t['city']), 'place' => $st['place'], 'stage' => $st['stage'],
        'stages' => array_map(fn (string $name, int $i): array => [$name, $i < $at || $t['ended'] > 0 ? 'done' : ($i === $at ? 'now' : 'next')], ['They are asked', 'They sit down', 'The terms are read'], [0, 1, 2]),
        'in' => array_map(fn (array $s, int $g): array => ['gang' => $g, 'name' => $s['name'], 'said' => $s['said'], 'word' => ($sat + $word)[$s['said']], 'why' => $s['why']], $st['in'], array_keys($st['in'])),
        'terms' => $read ? uw_table_terms($st) : [], 'lines' => $st['lines'], 'began' => $t['began'], 'ended' => $t['ended'], 'how' => $t['how']];
}

uw_clock('table', 3 * 3600, function (array &$st, int $now): ?int {
    $t = uw_table();
    if ($t !== null) {
        return uw_table_step($t, $now);
    }
    if ((uw_tables_past(1)[0]['ended'] ?? 0) > $now - MCC_UW_TABLE_REST) {
        return null;
    }
    $quarrels = uw_quarrels();
    $wars = count(array_filter($quarrels, fn (array $q): bool => $q[2] >= 200));
    if ($wars >= 2 || count($quarrels) >= 4 || ($wars === 1 && count($quarrels) >= 2 && random_int(1, 8) === 1)) {
        uw_table_call(0, 0, $now, $wars . ' of their wars on, and ' . (count($quarrels) - $wars) . ' more pairs of them not speaking');
    }
    return null;
});

/* ---- who has what ---- */

/** What is remembered of the cities: city => ['g' (the gang), 'from' (first seen ahead), 'ruled' (since when it rules, or 0), 'bad', 'how', 'how_at', 'next', 'with']. */
function uw_cities(): array
{
    global $db;
    return uw_unpack((string)$db->value("SELECT `st` FROM `v4_uw_marks` WHERE `key` = 'city'", [], ''))['cities'] ?? [];
}

/** The influence of this week in every city, with what is left of the last one while this is young, or nobody would hold anything on a Monday: city => [[gang, percent, points], ...], the first $most of them. */
function uw_shares(int $most, int $now): array
{
    global $db;
    $old = turf_week_left($now) / (7 * 86400);
    [$did, $out] = [[], []];
    foreach ($db->all('SELECT `city`, `gang`, SUM(`points` * IF(`week` = ?, 1, ?)) AS `n` FROM `v3_turf` WHERE `week` IN (?, ?) GROUP BY `city`, `gang`', [turf_week($now), sprintf('%.4F', $old), turf_week($now), turf_week($now - 7 * 86400)]) as $r) {
        $did[(int)$r['city']][(int)$r['gang']] = (float)$r['n'];
    }
    $in = implode(', ', array_keys(array_replace(...(array_values($did) ?: [[0 => 0]]))));
    $here = array_flip(array_map('intval', array_column($db->all("SELECT `gangID` FROM `gangs` WHERE `gangID` IN ({$in})"), 'gangID')));          // one that is no more holds nothing
    ksort($did);
    foreach ($did as $city => $all) {
        $all = array_intersect_key($all, $here);
        ksort($all);
        arsort($all);
        $total = max(1, array_sum($all));
        foreach (array_slice($all, 0, $most, true) as $g => $n) {
            $n >= 1 && $out[$city][] = [$g, (int)round(100 * $n / $total), (int)$n];
        }
    }
    return $out;
}

/** Names of gangs of any kind as they are printed, and whether they are residents': gang => [name, bool]. */
function uw_named(array $gangs): array
{
    global $db;
    $in = implode(', ', array_unique(array_map('intval', $gangs))) ?: '0';
    $out = [];
    foreach ($db->all("SELECT `g`.`gangID`, `g`.`gangNAME`, `x`.`gang` FROM `gangs` AS `g` LEFT JOIN `v4_resident_gangs` AS `x` ON `x`.`gang` = `g`.`gangID` WHERE `g`.`gangID` IN ({$in})") as $r) {
        $out[(int)$r['gangID']] = [big_name($r['gangNAME']), $r['gang'] !== null];
    }
    return $out;
}

/** Companies that pay somebody: city => [gang => how many]. */
function uw_covers(): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT `city`, `gang`, COUNT(*) AS `n` FROM `v4_big_covers` GROUP BY `city`, `gang`') as $r) {
        $out[(int)$r['city']][(int)$r['gang']] = (int)$r['n'];
    }
    return $out;
}

/**
 * Who is first in each city where anybody has done anything: city => ['gang', 'name', 'theirs' (a residents' gang; false for one of players), 'share' (percent of the influence), 'points', 'second', 'second_name', 'second_share', 'covers' (shops that pay the first),
 * 'covers_all', 'ruled' (it has the whole city), 'since' (when that began, or when it was first seen that far ahead, or 0)]. Five short queries.
 */
function uw_holds(?int $now = null): array
{
    [$shares, $covers, $cities] = [uw_shares(MCC_UW_ALL, $now ?? time()), uw_covers(), uw_cities()];
    foreach ($shares as $city => $s) {                              // whoever has a city is first in it, though somebody may have more influence and no shops
        $g = ($cities[$city]['ruled'] ?? 0) > 0 ? $cities[$city]['g'] : 0;
        $at = $g > 0 ? array_search($g, array_column($s, 0), true) : false;
        $shares[$city] = array_slice($at ? [$s[$at], ...$s] : $s, 0, 2);
    }
    $names = uw_named(array_merge(...array_map(fn (array $s): array => array_column($s, 0), array_values($shares))) ?: [0]);
    $out = [];
    foreach ($shares as $city => $s) {
        [$g, $two] = [$s[0][0], $s[1][0] ?? 0];
        $c = ($cities[$city]['g'] ?? 0) === $g ? $cities[$city] : null;
        $out[$city] = ['gang' => $g, 'name' => $names[$g][0] ?? '', 'theirs' => $names[$g][1] ?? false, 'share' => $s[0][1], 'points' => $s[0][2], 'second' => $two, 'second_name' => $names[$two][0] ?? '', 'second_share' => $s[1][1] ?? 0,
            'covers' => $covers[$city][$g] ?? 0, 'covers_all' => array_sum($covers[$city] ?? []), 'ruled' => ($c['ruled'] ?? 0) > 0, 'since' => ($c['ruled'] ?? 0) ?: ($c['from'] ?? 0)];
    }
    return $out;
}

/** For the map of who looks after whom: city => ['name', 'covers_all', 'blocks_all', 'ruled' (gang, or 0), 'gangs' => [['gang', 'name', 'theirs', 'share', 'covers', 'blocks'], ...] whoever has the city, then the biggest, and eight at most, 'lines' => sentences]. Whoever has the city is first. All of it can be read by anybody. */
function uw_map(): array
{
    global $db;
    [$shares, $covers, $cities] = [uw_shares(8, time()), uw_covers(), uw_cities()];
    $blocks = $rows = [];
    foreach ($db->all('SELECT `b`.`city`, `u`.`gang`, COUNT(*) AS `n` FROM `v4_blocks` AS `b` INNER JOIN `users` AS `u` ON `u`.`userid` = `b`.`userid` WHERE `b`.`userid` > 0 AND `u`.`gang` > 0 GROUP BY `b`.`city`, `u`.`gang`') as $r) {
        $blocks[(int)$r['city']][(int)$r['gang']] = (int)$r['n'];
    }
    foreach (city_names() as $city => $name) {
        $in = array_column($shares[$city] ?? [], 1, 0);
        foreach (array_keys(($covers[$city] ?? []) + ($blocks[$city] ?? []) + $in) as $g) {
            $rows[$city][] = ['gang' => $g, 'share' => $in[$g] ?? 0, 'covers' => $covers[$city][$g] ?? 0, 'blocks' => $blocks[$city][$g] ?? 0];
        }
    }
    $names = uw_named(array_merge([0], ...array_map(fn (array $r): array => array_column($r, 'gang'), array_values($rows))));
    $out = [];
    foreach (city_names() as $city => $name) {
        $first = array_flip(array_column($shares[$city] ?? [], 0));             // two may come to the same percent, and one of them has a little more
        $gangs = array_filter($rows[$city] ?? [], fn (array $g): bool => isset($names[$g['gang']]));
        $has = ($cities[$city]['ruled'] ?? 0) > 0 ? $cities[$city]['g'] : 0;
        usort($gangs, fn (array $a, array $b): int => [$b['gang'] === $has, $first[$a['gang']] ?? 99, $b['covers'], $b['blocks'], $a['gang']] <=> [$a['gang'] === $has, $first[$b['gang']] ?? 99, $a['covers'], $a['blocks'], $b['gang']]);
        $gangs = array_map(fn (array $g): array => $g + ['name' => $names[$g['gang']][0], 'theirs' => $names[$g['gang']][1]], array_slice($gangs, 0, 8));
        $ruled = ($cities[$city]['ruled'] ?? 0) > 0 && isset($names[$cities[$city]['g']]) ? $cities[$city]['g'] : 0;
        $lines = $ruled > 0 ? [$names[$ruled][0] . " have all of {$name}."] : [];
        foreach (array_slice($gangs, 0, 3) as $g) {
            $has = array_filter([$g['share'] > 0 ? "{$g['share']}% of the influence" : '', $g['covers'] > 0 ? $g['covers'] . ($g['covers'] === 1 ? ' shop that pays them' : ' shops that pay them') : '', $g['blocks'] > 0 ? $g['blocks'] . ($g['blocks'] === 1 ? ' block' : ' blocks') : '']);
            $has && $lines[] = "{$g['name']}: " . implode(', ', $has) . '.';
        }
        $out[$city] = ['name' => $name, 'covers_all' => array_sum($covers[$city] ?? []), 'blocks_all' => array_sum($blocks[$city] ?? []), 'ruled' => $ruled, 'gangs' => $gangs, 'lines' => $lines];
    }
    return $out;
}

/* ---- one gang with a whole city ---- */

uw_clock('city', MCC_UW_LOOK, function (array &$st, int $now): ?int {
    if (($st['faded'] ?? 0) <= $now - 86400) {
        $st['faded'] = $now;
        uw_fade();
    }
    [$cities, $holds, $tops] = [$st['cities'] ?? [], uw_holds($now), uw_tops()];
    foreach (array_unique([...array_keys($holds), ...array_keys($tops), ...array_keys($cities)]) as $city) {
        [$h, $c, $t] = [$holds[$city] ?? null, $cities[$city] ?? null, $tops[$city] ?? [0, 0, 0, 0]];
        if (($c['ruled'] ?? 0) > 0) {
            $left = $h === null || $h['gang'] !== $c['g'] || $h['share'] < MCC_UW_RULE_LOST['share'] || $h['second_share'] * MCC_UW_RULE_LOST['lead'] > $h['share'];
            $left = $left && ($t[0] !== $c['g'] || $t[1] < MCC_UW_RULE_SHOPS['lost'] || $t[2] < 1);
            $c['bad'] = $left ? $c['bad'] + 1 : 0;
            if ($c['bad'] >= MCC_UW_RULE_LOST['looks'] || ($c['ours'] && !isset(uw_gangs()[$c['g']]))) {
                unset($st['cities'][$city]);
                uw_cities_keep($st);
                uw_city_risen($city, $c, $now);
                continue;
            }
            $st['cities'][$city] = $c['ours'] ? uw_city_goes($city, $c, $now) : $c;
            uw_cities_keep($st);
            continue;
        }
        $far = $t[1] >= MCC_UW_RULE_SHOPS['lead'] && $t[2] >= MCC_UW_RULE_SHOPS['shops'] && $t[3] >= MCC_UW_RULE_SHOPS['points'] ? $t[0] : 0;
        $far = $h !== null && uw_ahead($h) ? $h['gang'] : $far;
        if ($far === 0) {
            unset($st['cities'][$city]);
            continue;
        }
        $c = ($c['g'] ?? 0) === $far ? $c : ['g' => $far, 'from' => $now, 'ruled' => 0, 'bad' => 0, 'how' => '', 'how_at' => 0, 'next' => 0, 'with' => [], 'ours' => false];
        if ($c['from'] <= $now - MCC_UW_RULE['days'] * 86400) {
            $c = ['ruled' => $now, 'ours' => isset(uw_gangs()[$far])] + $c;
        }
        $st['cities'][$city] = $c;
        if ($c['ruled'] > 0 && $c['ours']) {
            uw_cities_keep($st);
            uw_note('city', uw_say('fallen', "fallen/{$city}/{$now}", ['a' => uw_name($c['g']), 'city' => city_name($city)]), ['open' => 3, 'gang' => $c['g'], 'city' => $city, 'who' => uw_gangs()[$c['g']]['boss']]);
            uw_sway(uw_gangs()[$c['g']]['boss'], 20);
            uw_happened('fallen', ['city' => $city, 'gang' => $c['g']]);
            $st['cities'][$city] = uw_city_answer($city, $c, $now);
            uw_cities_keep($st);
        }
    }
    return null;
});

/** Whether whoever is first in a city is so far ahead that it is theirs. A players' gang has no shops that pay it, so nobody asks after them. $h: of uw_holds(). */
function uw_ahead(array $h): bool
{
    return $h['share'] >= MCC_UW_RULE['share'] && $h['share'] >= $h['second_share'] * MCC_UW_RULE['lead'] && $h['points'] >= MCC_UW_RULE['points'] && (!$h['theirs'] || ($h['covers_all'] >= MCC_UW_RULE['shops'] && $h['covers'] * 2 > $h['covers_all']));
}

/** The same with shops counted as well as influence, for gangs of residents only: city => [the first, how many times the next one it counts for, its shops there, what it counts for]. Not where a gang of players is first. */
function uw_tops(): array
{
    $out = [];
    foreach (uw_aim_towns() as $city => $t) {
        $all = uw_aim_order($t);
        if ($all && !uw_aim_players($t)) {
            [$g, $two] = [array_key_first($all), array_values($all)[1] ?? 0];
            $out[$city] = [$g, $all[$g] / max(1, $two), $t['covers'][$g] ?? 0, $all[$g]];
        }
    }
    return $out;
}

/** Written down at once, for whoever is told of it reads it from there. */
function uw_cities_keep(array $st): void
{
    global $db;
    $db->run("INSERT INTO `v4_uw_marks` (`key`, `next`, `st`) VALUES ('city', 0, ?) ON DUPLICATE KEY UPDATE `st` = VALUES(`st`)", [uw_pack($st)]);
}

/** A day: every trust and every grudge is a little less, and what has come to nothing is forgotten, like a gang that is no more. */
function uw_fade(): void
{
    global $db;
    $db->exec('UPDATE `v4_uw_ties` SET `trust` = `trust` - SIGN(`trust`) * GREATEST(1, ROUND(ABS(`trust`) * ' . MCC_UW_FADE . ' / 100)), ' . MCC_UW_KINDS . ' WHERE `trust` <> 0', [time()]);
    $db->exec("DELETE FROM `v4_uw_ties` WHERE `kind` = 'cold' AND `trust` = 0");
    $db->exec('DELETE FROM `v4_uw_tables` WHERE `ended` BETWEEN 1 AND ? LIMIT 50', [time() - 360 * 86400]);
    $db->exec('DELETE FROM `v4_uw_ties` WHERE NOT EXISTS (SELECT 1 FROM `v4_resident_gangs` AS `x` WHERE `x`.`gang` = `v4_uw_ties`.`a`) OR NOT EXISTS (SELECT 1 FROM `v4_resident_gangs` AS `y` WHERE `y`.`gang` = `v4_uw_ties`.`b`)');
}

/** What the others do about it: a league, the weekly tin, or nothing, and then it rots from the inside. $not: what has been tried. */
function uw_city_answer(int $city, array $c, int $now, string $not = ''): array
{
    [$g, $all] = [uw_gangs()[$c['g']], uw_gangs()];
    $ties = uw_ties_of(uw_ties(), $c['g']);
    $could = array_filter($all, fn (array $x): bool => $x['gang'] !== $c['g'] && ($ties[$x['gang']]['kind'] ?? '') !== 'friend');
    uasort($could, fn (array $a, array $b): int => [$b['city'] === $city, $b['members'], $a['gang']] <=> [$a['city'] === $city, $a['members'], $b['gang']]);
    $with = array_slice(uw_free([$c['g']]) === null ? uw_free_of(array_slice(array_keys($could), 0, 6)) : [], 0, 4);
    $angry = count(array_filter($with, fn (int $o): bool => ($ties[$o]['trust'] ?? 0) <= MCC_UW_TRUST[2]));
    $may = array_values(array_diff(count($with) < 2 ? ['rot'] : ['league', 'pay', 'rot'], [$not])) ?: ['rot'];
    $how = match (true) {
        in_array('league', $may, true) && ($angry >= 2 || in_array($g['temper'], ['hot', 'proud'], true)) => 'league',
        in_array('pay', $may, true) && $with && $g['members'] >= 2 * max(array_map(fn (int $o): int => $all[$o]['members'], $with)) => 'pay',
        default => $may[random_int(0, count($may) - 1)],
    };
    $c = ['how' => $how, 'how_at' => $now, 'next' => $now + 86400, 'with' => $how === 'rot' ? [] : $with] + $c;
    $key = "answer/{$city}/{$now}";
    $say = ['a' => $g['name'], 'city' => city_name($city), 'names' => uw_names($c['with'])];
    if ($how === 'league') {
        foreach ($with as $i => $o) {
            uw_trust($o, $c['g'], -30, 'they have ' . city_name($city) . ', and it is wanted back');
            $i > 0 && uw_trust($o, $with[$i - 1], 25, "both of them want {$g['name']} out of " . city_name($city));
            uw_grudge($o, $c['g'], $now);
        }
        [$c['next'], $c['made']] = [$now, 0];                       // and two of them shake hands on it at each look from now on
    }
    foreach ($how === 'pay' ? $with : [] as $o) {          // they have swallowed it, for now
        ($ties[$o]['trust'] ?? 0) < -12 && $ties[$o]['kind'] !== 'truce' && uw_tie_set($o, $c['g'], ['kind' => 'cold', 'trust' => -12, 'since' => $now, 'why' => 'they pay to be left alone']);
    }
    uw_note($how, uw_say($how, $key, $say), ['open' => $how === 'rot' ? 1 : 2, 'gang' => $c['g'], 'other' => $c['with'][0] ?? 0, 'city' => $city]);
    return $c;
}

/** Another look at a city that somebody rules: the league finds somebody to go first, the tin goes round, or they fall out among themselves. When it has been tried for long enough something else is. */
function uw_city_goes(int $city, array $c, int $now): array
{
    if ($now < $c['next']) {
        return $c;
    }
    $c['with'] = array_values(array_filter($c['with'], fn (int $o): bool => isset(uw_gangs()[$o])));
    $c['next'] = $now + 86400;
    if ($c['how'] === 'rot') {
        $why = uw_line('table', 'why_rot', '1');
        function_exists('uw_grip') ? uw_grip($c['g'], -4, $why) : uw_gang_set($c['g'], ['grip' => uw_gangs()[$c['g']]['grip'] - 4]);
        return $c['how_at'] < $now - 9 * 86400 ? uw_city_answer($city, $c, $now, 'rot') : $c;
    }
    if (count($c['with']) < 2 || ($c['how'] === 'league' && $c['how_at'] < $now - 14 * 86400)) {
        return uw_city_answer($city, $c, $now, $c['how']);
    }
    if ($c['how'] === 'league' && ($c['made'] ?? 0) < count($c['with']) - 1) {
        [$x, $y] = array_slice($c['with'], $c['made'] ?? 0, 2);
        uw_join($x, $y, 'a league against ' . uw_name($c['g']), $now, '');
        return ['made' => ($c['made'] ?? 0) + 1, 'next' => $now] + $c;
    }
    if ($c['how'] === 'league') {
        $with = $c['with'];
        usort($with, fn (int $a, int $b): int => uw_gangs()[$b]['members'] <=> uw_gangs()[$a]['members']);
        $o = $with[intdiv(max(0, $now - $c['how_at']), 86400) % count($with)];          // another of them each day, until one can
        gang_close_gangs($c['g']) || resident_wars() >= resident_wars_most() || uw_truce($o, $c['g']) || uw_war($o, $c['g'], uw_line('table', 'league_war', "war/{$city}/{$now}", ['city' => city_name($city)]));
        return $c;
    }
    $got = uw_levy($city, $c['g'], $c['with'], $now);
    $c['next'] = $now + 7 * 86400;
    $ties = uw_ties_of(uw_ties(), $c['g']);
    $sick = count(array_filter($c['with'], fn (int $o): bool => ($ties[$o]['trust'] ?? 0) <= -30));
    return $got === 0 || $sick >= 2 ? uw_city_answer($city, $c, $now, 'pay') : $c;
}

/** The weekly tin: a part of each kitty, into the kitty of whoever rules. What came of it. Nobody who is behind with the rent is asked. */
function uw_levy(int $city, int $to, array $from, int $now): int
{
    global $db;
    $from = uw_free_of($from);
    $paid = [];
    $no = $from ? uw_locked([$to, ...$from], function () use ($db, $to, $from, &$paid): void {
        $paid = [];
        foreach ($db->all('SELECT `gang`, `kitty`, `broke` FROM `v4_resident_gangs` WHERE `gang` IN (' . implode(', ', $from) . ') ORDER BY `gang` FOR UPDATE') as $x) {
            $sum = min(MCC_UW_LEVY[1], intdiv((int)$x['kitty'] * MCC_UW_LEVY[0], 100));
            if ((int)$x['broke'] === 0 && $sum >= 100) {
                uw_kitty((int)$x['gang'], -$sum) && uw_kitty($to, $sum) || string_no('The tin was dropped.');
                $paid[(int)$x['gang']] = $sum;
            }
        }
    }) : 'Nobody can be asked.';
    $sum = $no === null ? array_sum($paid) : 0;
    foreach ($sum > 0 ? $paid : [] as $o => $n) {
        uw_trust($o, $to, -9, 'the weekly tin');
        uw_note('levy', uw_name($o) . ' paid ' . uw_name($to) . ' ' . money_formatter($n) . ' for the week', ['gang' => $o, 'other' => $to, 'city' => $city, 'money' => $n]);
    }
    uw_note('levy', uw_say($sum > 0 ? 'levy' : 'levy_none', "levy/{$city}/{$now}", ['a' => uw_name($to), 'money' => money_formatter($sum), 'city' => city_name($city)]), ['open' => 1, 'gang' => $to, 'city' => $city, 'money' => $sum]);
    return $sum;
}

/** It is over. A league that has got what it wanted thinks better of itself for a while. */
function uw_city_risen(int $city, array $c, int $now): void
{
    if (!$c['ours']) {
        return;
    }
    $c['how'] === 'league' && uw_trust_all($c['g'], -5);
    foreach ($c['how'] === 'league' ? $c['with'] : [] as $i => $o) {
        $i > 0 && uw_trust($o, $c['with'][$i - 1], 10, 'they got ' . city_name($city) . ' back');
    }
    uw_note('city', uw_say('risen', "risen/{$city}/{$now}", ['a' => uw_name($c['g']), 'city' => city_name($city)]), ['open' => 2, 'gang' => $c['g'], 'city' => $city]);
    uw_happened('risen', ['city' => $city, 'gang' => $c['g']]);
}

/* ---- what the others did ---- */

uw_heard('betrayed', function (array $x): void {
    uw_trust_all($x['gang'], -8, '', $x['other']);                  // whoever does it to one does it to another
    foreach (uw_ties_of(uw_ties(), $x['other']) as $o => $t) {
        $t['kind'] === 'friend' && $o !== $x['gang'] && uw_trust($o, $x['gang'], -20, uw_name($x['gang']) . ' went back on their friends');
    }
    $t = uw_tie($x['gang'], $x['other']);
    if ($t['kind'] !== 'foe') {                                     // somebody else's doing
        uw_tie_set($x['gang'], $x['other'], ['kind' => 'foe', 'trust' => -80, 'pact' => 0, 'since' => time(), 'until' => 0, 'turn' => 0, 'turn_at' => 0, 'why' => uw_name($x['gang']) . ' went back on it']);
    }
});
foreach (['war_won', 'war_lost'] as $what) {
    uw_heard($what, function (array $x) use ($what): void {         // the same war is told by both sides, and seen by uw_seen_wars(): it counts once
        global $db;
        [$a, $b] = [$x['gang'], (int)($x['other'] ?? 0)];
        $war = (int)$db->value("SELECT MAX(`id`) FROM `v4_wars` WHERE `state` <> 'on' AND ((`a` = ? AND `b` = ?) OR (`a` = ? AND `b` = ?)) AND `ended` > ?", [$a, $b, $b, $a, time() - 2 * 86400], 0);
        if ($war > 0 ? uw_once("e{$war}") : $what === 'war_won') {
            uw_trust($a, $b, -10, 'the last war, and who won it');
        }
        $what === 'war_won' && uw_trust_all($a, 3, 'friend');
    });
}
uw_heard('plan_won', function (array $x): void {
    [$g, $target] = [$x['gang'], (int)($x['plan']['target'] ?? 0)];
    $target > 0 && uw_trust($g, $target, -20, uw_name($g) . ' got what they wanted out of them');
    foreach (uw_gangs() as $o => $them) {
        $o !== $g && $o !== $target && $them['city'] === (int)($x['plan']['city'] ?? 0) && uw_trust($g, $o, -7, uw_name($g) . ' are doing well next door');
    }
});
uw_heard('raid', fn (array $x) => uw_trust_all($x['gang'], -4, 'friend'));       // it does not do to be seen with them for a while
uw_heard('coup', function (array $x): void {
    global $db;
    uw_trust_all($x['gang'], -12, 'friend');                        // it was the old one they were friends with
    uw_trust_all($x['gang'], 20, 'foe');                            // and the old one they could not stand
    $db->exec('UPDATE `v4_uw_ties` SET `turn` = 0, `turn_at` = 0 WHERE `turn` = ?', [$x['gang']]);
});
uw_heard('split', function (array $x): void {
    ($x['other'] ?? 0) > 0 && uw_trust($x['gang'], (int)$x['other'], -60, 'they walked out');
});
uw_heard('gone', function (array $x): void {
    global $db;
    $db->exec('DELETE FROM `v4_uw_ties` WHERE `a` = ? OR `b` = ?', [$x['gang'], $x['gang']]);
});
