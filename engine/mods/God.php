<?php
declare(strict_types=1);

/**
 * LMCodes: The Hand (staff_god.php). An administrator reaches into the life of one resident, and then lets go. What this file has is the frame: a power is an entry in a list, an act
 * is a row in v4_god_acts, and a story goes on for days after it.
 *
 * WHO. Residents only: `user_level` 0 and a row in v4_residents that says they are here (god_one()). The Twelve are players to all of this. Nothing here takes money, goods, a seat, a job, a
 * company or a gang from a player, and somebody a player is counting on is left alone by whatever does harm (god_counted_on()).
 *
 * HOW A POWER IS MADE. god_power() puts it on the list, from GodGifts.php, GodTrials.php, GodPairs.php, GodRaise.php and GodWhisper.php. Everything it moves moves through the
 * functions the game already has. Money comes out of Old Man Harrow's vault and goes back into it.
 *
 * HOW AN ACT GOES. god_do() holds the residents' own lock (string_alone()) and does all of it in one transaction, or none. `slot` is unique and held while the story is on. After that god_step(), a house
 * step, does a little at a time: the power's own part first, and then what others make of it (god_ripple(), GodRipples.php). Every story ends by itself.
 *
 * WHAT IS KEPT. god_picture() of the one life, before and when it is over, and a beat (god_beat()) for each thing that happened in between. Beats are for the room. What the public hears it hears
 * as the residents' own doing, from resident_news() and power_note(), and never that anybody asked for it. The staff log has that.
 *
 * Locks, in this order: v4_god_acts, companies by number, people by number, gangs by number, the other v4_god_ tables, v4_harrow last.
 */
const MCC_GOD_EVERY = 60;                  // seconds between two steps
const MCC_GOD_MS = 4.0;                    // a step takes on no more work after this long
const MCC_GOD_PIECES = 4;                  // ...or this many stories
const MCC_GOD_PAUSE = [3 * 3600, 9 * 3600];        // between two things in a story, when a power does not say otherwise
const MCC_GOD_AT_ONCE = 40;                // stories on at the same time, in the whole city
const MCC_GOD_KEEP = 120 * 86400;          // the beats of a story that is over. The act and its two pictures stay
const MCC_GOD_GROUPS = ['gift' => 'Be kind', 'trial' => 'Be unkind', 'pair' => 'Two of them', 'raise' => 'Raise them up', 'idea' => 'Say something'];

$GLOBALS['mcc_god_powers'] ??= [];
$GLOBALS['mcc_god_doors'] ??= [];

/**
 * Put a power on the list. $p:
 *   name, line, icon    what the room says of it. icon is a name ui_icon() knows
 *   group               a key of MCC_GOD_GROUPS
 *   harm                whether it does them harm: then nobody a player is counting on
 *   heavy               asked twice
 *   days, rest          how long the story goes on, and days before the same may be done to the same one again
 *   fields              which of these the form has: 'other' (another resident), 'arg' (one of options), 'sum' (money)
 *   options             fn(array $x): array [value => label] for 'arg', only what is possible for this one. No more than one query
 *   bar                 fn(array $x, bool $lock): ?string, why it cannot be done, or null. $lock: inside the transaction, so read with a lock
 *   plan                fn(array $x): string[], what it would come to, in plain text. For the second look
 *   go                  fn(array $x, int $act, int $now): array ['title' => for the room, 'said' => for whoever pressed, 'st' => [], 'next' => ?int, 'ends' => ?int]. In the transaction
 *   step                fn(array &$a, int $now): int, when to look again, or 0 when there is nothing left to do. In a transaction of its own, with no waiting for locks. May be null
 *   over                fn(array $a, int $now): void, clears up, however it ended. In the closing transaction. May be null
 * $x is what god_args() gives: id, u (their row of `users`), r (of `v4_residents`), other, ou, or, arg, sum.
 * $a is the act's row, with `st` as an array and numbers as numbers.
 */
function god_power(string $key, array $p): void
{
    $GLOBALS['mcc_god_powers'][$key] = $p + ['icon' => 'bolt', 'group' => 'gift', 'harm' => false, 'heavy' => false, 'days' => 5, 'rest' => 2, 'fields' => [], 'options' => null, 'bar' => null, 'plan' => null, 'step' => null, 'over' => null];
}

function god_powers(): array
{
    return $GLOBALS['mcc_god_powers'];
}

/** The lines of engine/god/$file.php: [key => [line, line, ...]]. */
function god_words(string $file): array
{
    static $kept = [];
    return $kept[$file] ??= require dirname(__DIR__) . "/god/{$file}.php";
}

/** One of several lines, always the same one for the same $seed, with {names} put in. */
function god_line(string $file, string $key, string $seed, array $with = []): string
{
    $all = god_words($file)[$key];
    return strtr($all[crc32($seed) % count($all)], array_combine(array_map(fn (string $k): string => "{{$k}}", array_keys($with)), array_map(strval(...), $with)));
}

/* ---- who ---- */

/** A resident who is in the city: ['u' => their row of `users`, 'r' => of `v4_residents`], or null for anybody else at all. $lock: as they are now, and they stay that way until the transaction is over. */
function god_one(int $id, bool $lock = false): ?array
{
    global $db;
    $u = $id > 0 ? $db->row('SELECT * FROM `users` WHERE `userid` = ? AND `user_level` = 0' . ($lock ? ' FOR UPDATE' : ''), [$id]) : null;
    $r = $u === null ? null : $db->row('SELECT * FROM `v4_residents` WHERE `userid` = ? AND `state` = 1' . ($lock ? ' FOR UPDATE' : ''), [$id]);
    return $r === null ? null : ['u' => $u, 'r' => $r];
}

/** Why no harm may come to these: a player lodges them, employs them, has a job open with them, stands behind them, works in a company of theirs, or has something on with them (god_promised()). null: nobody is counting on them. Four queries. */
function god_counted_on(array $ids, bool $lock = false): ?string
{
    if (array_diff_key(array_flip($ids), string_free($ids))) {
        return 'A player is counting on them: a room, a post or a job. Not while that lasts.';
    }
    if (string_backed($ids, $lock)) {
        return 'A player stands behind them, and it would be the player who paid for it.';
    }
    if (harrow_spared($ids)) {
        return 'They own a company with a player in it.';
    }
    return god_promised($ids) ? 'A player has something on with them: a place in the same job or on the same night at a precinct, a vote for them, or a bounty that is paid for.' : null;
}

/** Whether a player would miss one of these in a bed or a cell: beside them in a gang's job, signed on for the same night at a precinct, with a vote for them in the box, or with a bounty on them that nobody could collect. One query, all of it by key. */
function god_promised(array $ids): bool
{
    global $db;
    $in = implode(', ', array_map(intval(...), $ids)) ?: '0';
    $who = fn (string $them): string => "INNER JOIN `users` AS `u` ON `u`.`userid` = {$them} AND `u`.`user_level` <> 0";
    return $db->value("SELECT 1 FROM `v4_op_crew` AS `a` INNER JOIN `v4_op_crew` AS `b` ON `b`.`op` = `a`.`op` AND `b`.`live` = 1 {$who('`b`.`userid`')} WHERE `a`.`userid` IN ({$in}) AND `a`.`live` = 1
        UNION ALL SELECT 1 FROM `v4_siege_men` AS `m` INNER JOIN `v4_sieges` AS `s` ON `s`.`id` = `m`.`siege` AND `s`.`state` IN ('called', 'on') INNER JOIN `v4_siege_men` AS `n` ON `n`.`siege` = `m`.`siege` {$who('`n`.`userid`')} WHERE `m`.`userid` IN ({$in})
        UNION ALL SELECT 1 FROM `v3_bounties` AS `y` {$who('`y`.`placer`')} WHERE `y`.`target` IN ({$in}) AND `y`.`status` = 'open'
        UNION ALL SELECT 1 FROM `v4_hall_candidates` AS `c` INNER JOIN `v4_hall_votes` AS `v` ON `v`.`week` = `c`.`week` AND `v`.`city` = `c`.`city` AND `v`.`candidate` = `c`.`userid` WHERE `c`.`userid` IN ({$in}) AND `c`.`settled` = 0 LIMIT 1") !== null;
}

/** Whether a war between any of these gangs could reach a player: one in them or at the door, one who stands behind a president, or any of that among those they would call by treaty (string_war_players()). Five queries at most. */
function god_war_players(array $gangs, bool $lock = false): bool
{
    global $db;
    $gangs = array_values(array_unique(array_filter(array_map(intval(...), $gangs))));
    if (!$gangs) {
        return false;
    }
    $all = string_circle($gangs, $lock);
    $ids = array_keys($all);
    return in_array(true, $all, true) || string_players_in($ids, $lock) || string_asked_in($ids, $lock)
        || string_backed(array_map(intval(...), array_column($db->all('SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` IN (' . implode(', ', $gangs) . ')'), 'gangPRESIDENT')), $lock);
}

/**
 * Why this one is not to be given a chair, or null. A gang goes to war first with the one whose president its own cannot stand or the other way round, and with those whose families are not speaking to his (resident_gang_feud()).
 * No player is to be in any of those, nor in $gang, the one they are to lead: 0 for a new one.
 */
function god_chair_risk(int $id, int $gang, bool $lock = false): ?string
{
    global $db;
    $foes = array_map(intval(...), array_column($db->all("SELECT `g`.`gangID` FROM `gangs` AS `g` LEFT JOIN `v4_residents` AS `me` ON `me`.`userid` = ? LEFT JOIN `v4_lives` AS `m` ON `m`.`userid` = ? LEFT JOIN `v4_residents` AS `r` ON `r`.`userid` = `g`.`gangPRESIDENT` LEFT JOIN `v4_lives` AS `l` ON `l`.`userid` = `g`.`gangPRESIDENT`
        LEFT JOIN `v4_great_ties` AS `t` ON `t`.`a` = LEAST(`m`.`house`, `l`.`house`) AND `t`.`b` = GREATEST(`m`.`house`, `l`.`house`) AND `t`.`kind` = 'feud'
        WHERE `g`.`gangPRESIDENT` > 0 AND `g`.`gangPRESIDENT` <> ? AND `g`.`gangID` <> ? AND (`g`.`gangPRESIDENT` = `me`.`rival` OR `r`.`rival` = ? OR (`m`.`house` > 0 AND `l`.`house` > 0 AND `t`.`a` IS NOT NULL))", [$id, $id, $id, $gang, $id]), 'gangID'));
    return $foes && god_war_players([...$foes, $gang], $lock) ? 'There is bad blood between them, or their family, and somebody who runs a gang, and a player on one side of it. With a gang of their own it could come to a war.' : null;
}

/** Whether they are on a ballot that is not counted yet, against a player or somebody a player stands behind. Clout counts in every resident's vote (engine/mods/ResidentHall.php), so nothing done here gives them any until it is. */
function god_stands_against(array $ids): bool
{
    global $db;
    $in = implode(', ', array_map(intval(...), $ids)) ?: '0';
    return $db->value("SELECT 1 FROM `v4_hall_candidates` AS `c` INNER JOIN `v4_hall_candidates` AS `o` ON `o`.`week` = `c`.`week` AND `o`.`city` = `c`.`city` AND `o`.`userid` <> `c`.`userid` AND `o`.`settled` = 0 INNER JOIN `users` AS `u` ON `u`.`userid` = `o`.`userid`
        LEFT JOIN `v4_king_patrons` AS `k` ON `k`.`climber` = `o`.`userid` WHERE `c`.`userid` IN ({$in}) AND `c`.`settled` = 0 AND (`u`.`user_level` <> 0 OR `k`.`userid` IS NOT NULL) LIMIT 1") !== null;
}

/** Clout that comes to somebody through a story, and how much of it did: all of it, or none while they stand against a player (god_stands_against()). */
function god_clout(int $id, int $n): int
{
    if ($n < 1 || god_stands_against([$id])) {
        return 0;
    }
    sway_give($id, $n);
    return $n;
}

/** Whether these two may fall out over something done here: no player counts on either, and it could not come to a war with a player in it (god_war_risk()). */
function god_may_quarrel(int $a, int $b): bool
{
    return god_counted_on([$a, $b]) === null && !god_war_risk($a, $b);
}

/** What was asked for, looked up: see god_power(). u, r, ou and or are null when that is nobody it could be. */
function god_args(int $id, int $other = 0, string $arg = '', int $sum = 0, bool $lock = false): array
{
    $them = [];
    foreach (array_unique(array_filter([min($id, $other), max($id, $other)])) as $n) {                     // the lower number first, whoever locks
        $them[$n] = god_one($n, $lock);
    }
    return ['id' => $id, 'u' => $them[$id]['u'] ?? null, 'r' => $them[$id]['r'] ?? null, 'other' => $other, 'ou' => $them[$other]['u'] ?? null, 'or' => $them[$other]['r'] ?? null, 'arg' => $arg, 'sum' => max(0, $sum)];
}

/** Why it cannot be done, or null. Asked for the form, for the second look, and again under the locks. */
function god_bar(string $key, array $x, bool $lock = false): ?string
{
    global $db;
    $p = god_powers()[$key] ?? null;
    if ($p === null) {
        return 'There is no such thing to be done.';
    }
    if ($x['u'] === null) {
        return 'Nobody here goes by that. Only residents who are in the city can be reached, and never a player.';
    }
    $two = in_array('other', $p['fields'], true);
    if ($two && ($x['ou'] === null || $x['other'] === $x['id'])) {
        return 'That takes another resident, and one who is in the city.';
    }
    $ids = $two ? [$x['id'], $x['other']] : [$x['id']];
    if (resident_settings()['paused']) {
        return 'The residents are paused. Nothing would come of it.';
    }
    if (string_busy($ids)) {
        return 'They are on a train or in a fight. Give it a few minutes.';
    }
    if ((int)$db->value('SELECT COUNT(*) FROM `v4_god_acts` WHERE `ended` = 0', [], 0) >= MCC_GOD_AT_ONCE) {
        return 'You have ' . MCC_GOD_AT_ONCE . ' stories on already. Let one of them end.';
    }
    $was = $db->row('SELECT `ended`, `began` FROM `v4_god_acts` WHERE `who` = ? AND `power` = ? ORDER BY `id` DESC LIMIT 1' . ($lock ? ' FOR UPDATE' : ''), [$x['id'], $key]);
    if ($was !== null && (int)$was['ended'] === 0) {
        return 'That is on already. See what comes of it.';
    }
    if ($was !== null && (int)$was['began'] > ($rested = time() - $p['rest'] * 86400)) {
        $h = (int)ceil(((int)$was['began'] - $rested) / 3600);
        return 'Not twice so soon. In ' . ($h < 48 ? $h . ' hour' . ($h === 1 ? '' : 's') : ceil($h / 24) . ' days') . '.';
    }
    if ($p['harm'] && ($why = god_counted_on($ids, $lock)) !== null) {
        return $why;
    }
    if (in_array($p['group'], ['gift', 'pair'], true) && god_stands_against($ids)) {
        return 'They are on a ballot against a player, and people vote for whoever things go well for. Not until it is counted.';
    }
    if ($p['options'] !== null && in_array('arg', $p['fields'], true) && !isset(($p['options'])($x)[$x['arg']])) {
        return 'Choose one of those that are offered.';
    }
    return $p['bar'] === null ? null : ($p['bar'])($x, $lock);
}

/** ['why' => null or why not, 'lines' => what it would come to]. It changes nothing. */
function god_plan(string $key, array $x): array
{
    $why = god_bar($key, $x);
    $plan = god_powers()[$key]['plan'] ?? null;
    return ['why' => $why, 'lines' => $why !== null || $plan === null ? [] : $plan($x)];
}

/* ---- an act ---- */

/** Numbers as numbers, and `st` as an array. */
function god_row(?array $a): ?array
{
    if ($a === null) {
        return null;
    }
    foreach (['id', 'who', 'other', 'sum', 'began', 'next', 'ends', 'ended', 'staff'] as $k) {
        $a[$k] = (int)$a[$k];
    }
    $a['st'] = firm_unpack_st((string)$a['st']);
    return $a;
}

/** The columns without the pictures. */
const MCC_GOD_COLS = '`id`, `power`, `slot`, `who`, `other`, `arg`, `sum`, `title`, `began`, `next`, `ends`, `ended`, `how`, `staff`, `st`';

function god_get(int $act, bool $lock = false): ?array
{
    global $db;
    return god_row($db->row('SELECT ' . MCC_GOD_COLS . ' FROM `v4_god_acts` WHERE `id` = ?' . ($lock ? ' FOR UPDATE' : ''), [$act]));
}

/** Do it. ['ok' => true, 'id', 'title', 'said'] or ['ok' => false, 'why']. Never inside a transaction. */
function god_do(string $key, int $id, int $staff, int $other = 0, string $arg = '', int $sum = 0): array
{
    global $db;
    if (($why = god_bar($key, god_args($id, $other, $arg, $sum))) !== null) {
        return ['ok' => false, 'why' => $why];
    }
    $p = god_powers()[$key];
    return string_alone(function () use ($db, $p, $key, $id, $staff, $other, $arg, $sum): array {
        firm_world();                                    // today's prices are made now if nobody has made them: never inside a transaction
        hall_state(true);
        $was = god_picture($id);
        try {
            return $db->transaction(function () use ($db, $p, $key, $id, $staff, $other, $arg, $sum, $was): array {
                $now = time();
                // the companies of either are held before the people: whatever is done to one is done in that order everywhere
                $db->all("SELECT `id` FROM `v4_firms` WHERE `owner` IN (?, ?) AND `npc` = 1 AND `state` <> 'closed' ORDER BY `id` FOR UPDATE", [$id, $other ?: $id]);
                $x = god_args($id, in_array('other', $p['fields'], true) ? $other : 0, $arg, $sum, true);
                if (($why = god_bar($key, $x, true)) !== null) {
                    string_no($why);
                }
                $act = $db->insert('v4_god_acts', ['power' => $key, 'slot' => "{$key}:{$id}", 'who' => $id, 'other' => $x['other'], 'arg' => $arg, 'sum' => $x['sum'], 'began' => $now, 'next' => $now, 'ends' => $now + $p['days'] * 86400, 'staff' => $staff, 'st' => '[]',
                    'pic_was' => firm_pack($was), 'pic_now' => '']);
                $did = ($p['go'])($x, $act, $now);
                $title = substr($did['title'], 0, 160);
                $ends = $did['ends'] ?? $now + $p['days'] * 86400;
                $db->exec('UPDATE `v4_god_acts` SET `title` = ?, `next` = ?, `ends` = ?, `st` = ? WHERE `id` = ?', [$title, min($ends, $did['next'] ?? $now + random_int(...MCC_GOD_PAUSE)), $ends, firm_pack($did['st'] ?? []), $act]);
                staff_log("The Hand: {$title}");
                return ['ok' => true, 'id' => $act, 'title' => $title, 'said' => $did['said'] ?? 'It is done. The rest is up to them.'];
            });
        } catch (DomainException $no) {
            return ['ok' => false, 'why' => $no->getMessage()];
        } finally {
            unset($GLOBALS['mcc_resident_fighting'], $GLOBALS['mcc_pact_manners'], $GLOBALS['mcc_resident_trades']);
            hall_state(true);
            harrow(true);
        }
    }, ['ok' => false, 'why' => 'The residents are busy. Try again in a moment.']);
}

/** One thing that happened in a story, for the room. Plain text, a whole sentence. $who: the other person it is about, if there is one. */
function god_beat(int $act, string $kind, string $line, int $who = 0, int $at = 0): void
{
    global $db;
    $db->insert('v4_god_beats', ['act' => $act, 'at' => $at ?: time(), 'kind' => substr($kind, 0, 10), 'who' => $who, 'line' => substr($line, 0, 255)]);
}

/** Money for one of them out of Old Man Harrow's vault, into what they have put by, where no player can reach it. The last thing in a transaction. Throws when he has not got it. Their row of `users` is held. */
function god_give(int $id, int $money): void
{
    if ($money <= 0) {
        return;
    }
    resident_purses([$id => $money]);
    harrow_out($money, time()) || string_no('Old Man Harrow has not got that to spare today. It all comes out of his vault, and no more than a fifth of it goes in a day.');
}

/** The other way: as much of $money as they have put by, back into the vault. Returns what it was. Their pocket is left alone. */
function god_take(int $id, int $level, int $city, int $money): int
{
    global $db;
    $next = $db->value('SELECT `next` FROM `v4_resident_means` WHERE `userid` = ? FOR UPDATE', [$id]);
    if ($next === null || $money <= 0) {
        return 0;
    }
    $p = resident_means($id, $level);
    $p['next'] = (int)$next;                             // who lives on a wage has no more thought of a company after this than before
    $took = min($money, $p['saved']);
    $p['saved'] -= $took;
    $p['worth'] = max(0, $p['worth'] - $took);
    resident_means_keep($p);
    harrow_in('means', $city, $took);
    return $took;
}

/** What one of them has put by, as it stands on the books. */
function god_saved(int $id): int
{
    global $db;
    return (int)$db->value('SELECT `saved` FROM `v4_resident_means` WHERE `userid` = ?', [$id], 0);
}

/* ---- the days after ---- */

function god_due(array $m, ?int $now = null): bool
{
    global $db;
    return $db->value('SELECT 1 FROM `v4_god_acts` WHERE `ended` = 0 AND `next` <= ? LIMIT 1', [$now ?? time()]) !== null;
}

/** What is due in the stories that are on. Returns how many it saw to. */
function god_step(array &$m = [], ?int $now = null, float $ms = MCC_GOD_MS): int
{
    global $db;
    $now ??= time();
    $began = hrtime(true);
    $n = 0;
    foreach (array_column($db->all('SELECT `id` FROM `v4_god_acts` WHERE `ended` = 0 AND `next` <= ? ORDER BY `next` LIMIT ' . MCC_GOD_PIECES, [$now]), 'id') as $id) {
        if ($n > 0 && (hrtime(true) - $began) / 1e6 >= $ms) {
            break;
        }
        $n++;
        big_try(fn () => god_go_on((int)$id, $now), fn (int $later) => $db->exec('UPDATE `v4_god_acts` SET `next` = ? WHERE `id` = ? AND `ended` = 0', [$now + $later - time(), $id]));
    }
    if ($n > 0 && date('z', $now) !== ($m['god'] ?? '')) {                 // once a day, and only when there is something on
        $m['god'] = date('z', $now);
        $db->exec('DELETE FROM `v4_god_beats` WHERE `at` < ? LIMIT 1000', [$now - MCC_GOD_KEEP]);
    }
    return $n;
}
resident_house_step('god', MCC_GOD_EVERY, function (array &$m): void {
    god_step($m);
}, god_due(...));

/** The next thing in one story. In a transaction. */
function god_go_on(int $act, int $now): void
{
    global $db;
    $a = god_get($act, true);
    if ($a === null || $a['ended'] > 0) {
        return;
    }
    if (god_one($a['who']) === null) {
        god_close($a, 'gone', $now);
        return;
    }
    if ($now >= $a['ends']) {
        god_close($a, 'over', $now);
        return;
    }
    $step = god_powers()[$a['power']]['step'] ?? null;
    $next = $step === null ? 0 : $step($a, $now);
    god_ripple($a, $now);
    $next = $next > $now ? $next : $now + random_int(...MCC_GOD_PAUSE);
    $db->exec('UPDATE `v4_god_acts` SET `next` = ?, `ends` = ?, `st` = ? WHERE `id` = ?', [min($next, max($now + 60, $a['ends'])), $a['ends'], firm_pack($a['st']), $act]);
}

/** It is over: clear up, and set down how they stand. In a transaction, with the act held. $how: over, stop, gone. */
function god_close(array $a, string $how, int $now): void
{
    global $db;
    $over = god_powers()[$a['power']]['over'] ?? null;
    $over === null || $over($a, $now, $how);
    $db->exec('UPDATE `v4_god_acts` SET `slot` = NULL, `ended` = ?, `how` = ?, `st` = ?, `pic_now` = ? WHERE `id` = ?', [$now, $how, firm_pack($a['st']), $how === 'gone' ? '' : firm_pack(god_picture($a['who'])), $a['id']]);
}

/** Let go of a story before its time. What has happened has happened. null when it is done. */
function god_stop(int $act): ?string
{
    global $db;
    return string_alone(function () use ($db, $act): ?string {
        try {
            $db->transaction(function () use ($act): void {
                $a = god_get($act, true);
                if ($a === null || $a['ended'] > 0) {
                    string_no('There is nothing there to end.');
                }
                god_close($a, 'stop', time());
                staff_log("The Hand: let go of a story ({$a['title']})");
            });
            return null;
        } catch (DomainException $no) {
            return $no->getMessage();
        }
    }, 'The residents are busy. Try again in a moment.');
}

resident_on_depart(function (int $id): void {
    global $db;
    foreach (['v4_god_talents', 'v4_god_ideas'] as $t) {
        $db->exec("DELETE FROM `{$t}` WHERE `userid` = ?", [$id]);
    }
    $db->exec('DELETE FROM `v4_god_hearts` WHERE `who` = ?', [$id]);
    $db->exec('DELETE FROM `v4_god_hearts` WHERE `heart` = ?', [$id]);
    foreach ($db->all('SELECT `id` FROM `v4_god_acts` WHERE `who` = ? AND `ended` = 0 ORDER BY `id`', [$id]) as $a) {      // here and now: there may be nobody left for a step to run for, and they may be back one day
        $a = god_get((int)$a['id'], true);
        $a !== null && $a['ended'] === 0 && god_close($a, 'gone', time());
    }
});

/* ---- one life ---- */

/** How one of them stands: names and numbers, nothing else, so that it can be kept. Everything is plain text. About eight queries. */
function god_picture(int $id): array
{
    global $db;
    $u = $db->row('SELECT `u`.`username`, `u`.`level`, `u`.`money`, `u`.`gang`, `u`.`location`, `u`.`hospital`, `u`.`hospreason`, `u`.`jail`, `u`.`jail_reason`, `r`.`home`, `r`.`trade`, `r`.`temper`, `r`.`ambition`, `r`.`goal`, `r`.`got`, `r`.`rival`, `r`.`wins`, `r`.`losses`, `r`.`came`, `r`.`starts`, `r`.`doing`, `r`.`did_at`,
        `v`.`username` AS `rival_name`, `m`.`saved`, `m`.`worth`, COALESCE(`s`.`clout`, 0) AS `clout`, `st`.`strength` + `st`.`agility` + `st`.`guard` AS `stats`, `g`.`gangNAME`, `g`.`gangPRESIDENT`, `h`.`firm` AS `hand`, `c`.`cityname`, `hc`.`cityname` AS `home_name`
        FROM `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` LEFT JOIN `users` AS `v` ON `v`.`userid` = `r`.`rival` LEFT JOIN `v4_resident_means` AS `m` ON `m`.`userid` = `u`.`userid` LEFT JOIN `v4_resident_sway` AS `s` ON `s`.`userid` = `u`.`userid`
        LEFT JOIN `userstats` AS `st` ON `st`.`userid` = `u`.`userid` LEFT JOIN `gangs` AS `g` ON `g`.`gangID` = `u`.`gang` LEFT JOIN `v4_resident_hands` AS `h` ON `h`.`userid` = `u`.`userid` LEFT JOIN `cities` AS `c` ON `c`.`cityid` = `u`.`location` LEFT JOIN `cities` AS `hc` ON `hc`.`cityid` = `r`.`home`
        WHERE `u`.`userid` = ?', [$id]);
    if ($u === null) {
        return [];
    }
    $out = ['at' => time(), 'id' => $id, 'name' => resident_plain((string)$u['username'])];
    foreach (['level', 'money', 'gang', 'location', 'hospital', 'jail', 'home', 'goal', 'got', 'rival', 'wins', 'losses', 'came', 'starts', 'did_at', 'saved', 'worth', 'clout'] as $k) {
        $out[$k] = (int)$u[$k];
    }
    $out['stats'] = (int)round((float)$u['stats']);
    foreach (['trade', 'temper', 'ambition', 'doing'] as $k) {
        $out[$k] = (string)$u[$k];
    }
    $out += ['city_name' => text_from_html((string)$u['cityname']), 'home_name' => text_from_html((string)$u['home_name']), 'gang_name' => $u['gangNAME'] === null ? '' : gang_plain((string)$u['gangNAME']), 'chair' => (int)$u['gang'] > 0 && (int)$u['gangPRESIDENT'] === $id,
        'rival_name' => $u['rival_name'] === null ? '' : resident_plain((string)$u['rival_name']), 'why' => text_from_html((string)($out['hospital'] > 0 ? $u['hospreason'] : ($out['jail'] > 0 ? $u['jail_reason'] : '')))];
    // family
    $l = $db->row('SELECT `l`.`sweet`, `l`.`spouse`, `l`.`warmth`, `l`.`heir`, `l`.`house`, `l`.`kin`, `sw`.`username` AS `sweet_name`, `sp`.`username` AS `spouse_name`, `he`.`username` AS `heir_name`, `g`.`name` AS `house_name`, `g`.`standing`, `g`.`fame`, `g`.`head` FROM `v4_lives` AS `l`
        LEFT JOIN `users` AS `sw` ON `sw`.`userid` = `l`.`sweet` LEFT JOIN `users` AS `sp` ON `sp`.`userid` = `l`.`spouse` LEFT JOIN `users` AS `he` ON `he`.`userid` = `l`.`heir` LEFT JOIN `v4_great` AS `g` ON `g`.`id` = `l`.`house` AND `g`.`ended` = 0 WHERE `l`.`userid` = ?', [$id]) ?? [];
    foreach (['sweet', 'spouse', 'warmth', 'heir', 'house', 'standing', 'fame'] as $k) {
        $out[$k] = (int)($l[$k] ?? 0);
    }
    foreach (['sweet_name', 'spouse_name', 'heir_name', 'house_name'] as $k) {
        $out[$k] = isset($l[$k]) ? resident_plain((string)$l[$k]) : '';
    }
    $out['kin'] = (string)($l['kin'] ?? '');
    $out['heads'] = $out['house'] > 0 && (int)($l['head'] ?? 0) === $id;
    // what they run, and where they work
    $out['firms'] = [];
    foreach ($db->all("SELECT `id`, `name`, `kind`, `size`, `stars`, `state` FROM `v4_firms` WHERE `owner` = ? AND `state` <> 'closed' ORDER BY `class` DESC", [$id]) as $f) {
        $out['firms'][] = ['id' => (int)$f['id'], 'name' => text_from_html((string)$f['name']), 'kind' => (string)$f['kind'], 'size' => (int)$f['size'], 'stars' => (int)$f['stars']];
    }
    $job = $db->row('SELECT `f`.`id`, `f`.`name` FROM `v4_firms` AS `f` WHERE `f`.`id` = COALESCE((SELECT `firm` FROM `v4_firm_staff` WHERE `userid` = ? LIMIT 1), ?)', [$id, (int)$u['hand']]);
    $out += ['job' => (int)($job['id'] ?? 0), 'job_name' => text_from_html((string)($job['name'] ?? ''))];
    $don = $db->row('SELECT `t`.`city`, `c`.`cityname` FROM `v4_hall_terms` AS `t` INNER JOIN `cities` AS `c` ON `c`.`cityid` = `t`.`city` WHERE `t`.`userid` = ? AND `t`.`closed` = 0 AND `t`.`ousted` = 0 LIMIT 1', [$id]);
    $out += ['don' => (int)($don['city'] ?? 0), 'don_name' => text_from_html((string)($don['cityname'] ?? ''))];
    $hearts = array_column($db->all('SELECT `kind`, COUNT(*) AS `n` FROM `v4_god_hearts` WHERE `who` = ? GROUP BY `kind`', [$id]), 'n', 'kind');
    $out += ['followers' => (int)($hearts['follow'] ?? 0), 'envy' => (int)($hearts['envy'] ?? 0)];
    $out['talent'] = (string)$db->value('SELECT `talent` FROM `v4_god_talents` WHERE `userid` = ?', [$id], '');
    return $out;
}
