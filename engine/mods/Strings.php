<?php
declare(strict_types=1);

/**
 * LMCodes: the strings an administrator can pull (staff_strings.php): something happens to the residents, and then they are left to it.
 *
 * WHAT A STRING IS. One row in v4_strings. It is an event and never an outcome: a gang loses its president, and the game's own rules find another; a city goes under water, and
 * every other city's Don makes up their own mind. Whatever moves moves through the functions the game already has.
 *
 *   war      two gangs of theirs, by the rules of any war (GangWar.php)             gang     a president, the top few or the whole of one of their gangs (ResidentGangs.php)
 *   hall     the government falls and the talks begin again (HallTable.php)         scandal  a Don of theirs is out until Monday (ResidentHall.php)
 *   trade    good or bad times in one city, as one more reason (BigMoneyCity.php)   robbery  a gang of theirs plans one, with its ordinary odds (BigMoneyJobs.php)
 *   crack    the police go round one city (BigMoneyHall.php)                        sick     something is going round (StringsSick.php)
 *   flood    a city under water, and what the others do about it (StringsFlood.php)
 *
 * PLAYERS. No string takes anything from one: no hospital, cell, money, goods, gang, company, office or respect. A gang, a company or an office with a player in it cannot be chosen,
 * and that is asked again under the lock (string_players_in(), string_firm_free()), with a locking read, because an ordinary one in a transaction does not see who came in a moment ago.
 * They may read about it, and do well out of it by ordinary play.
 *
 * HOW IT GOES. string_pull() holds the residents' own lock, so no round of theirs is on while something is set going, and does the whole of it in one transaction or nothing.
 * After that string_step(), a house step, does a small piece at a time. Where a string is follows from the time and not from how often it was looked at, so a game that stood still for
 * a week goes on from where it ought to be. `slot` is unique and held while the string is on: two clicks make one. Everything ends by itself: `ends` is a time, and nothing
 * is written anywhere that lasts longer.
 *
 * WHAT IS KEPT. string_picture() before and when it is over: the government, the cities, the gangs, the companies, who counts and who is rich. StringsView.php sets the two side by side.
 * The record (power_note()) hears of what happened and never of who asked for it. The staff log has that.
 *
 * Locks, in this order: a row in v4_strings, an office, companies by number, people by number, gangs by number, v4_big_pulse, the other v4_string_ tables.
 */
const MCC_STRING_EVERY = 45;               // seconds between two steps
const MCC_STRING_MS = 8.0;                 // small pieces are done one after another for this long, and no longer
const MCC_STRING_PIECES = 8;               // ...or this many of them
const MCC_STRING_KEEP = 30 * 86400;        // how long who was ill and who left is kept, once it is over. The string itself and its two pictures stay
const MCC_STRING_GATES = 365 * 86400;      // ...and what each city said, and how many it let in
const MCC_STRING_TIDY = 6 * 3600;          // seconds between two looks for what is old, while there is any
const MCC_STRING_GANGS = 4;                // gangs of theirs there have to be left when a whole one is taken out
const MCC_STRING_TRADE = [48 * 3600, 60];  // how long good or bad times are helped along, and what the reason weighs
const MCC_STRING_ROB = [2 * 3600, 6 * 3600];
const MCC_STRING_CELL = [180, 600];        // minutes for whoever is taken out of a gang
/** kind => [name, what it does, heavy (asked twice), days of rest after it, which fields it takes: city, a, b, strength]. */
const MCC_STRINGS = [
    'vote' => ['Call an election now', 'Every city without a player in the chair chooses a Don today, and then the Dons choose a government. Anybody may stand and vote at City Hall, players too. The ordinary election goes on as well, and is counted on Monday. Rigged, the Twelve win wherever no player stands, and one of them is Don of Dons a minute later.', true, 0, ['strength']],
    'flood' => ['Flood a city', 'The water comes up for six hours, stays a day and goes down again. People who live there have to go somewhere, and every other city decides for itself what to say to them.', true, 5, ['city']],
    'sick' => ['Spread a sickness', 'It begins in one city and goes from resident to resident, and with whoever travels. It fills beds, empties shops and burns out by itself.', true, 5, ['city', 'strength']],
    'war' => ['Start a war', 'Two gangs of residents, by the rules of any war. It lasts a week at most.', true, 1, ['a', 'b']],
    'gang' => ['Take out a gang', 'Its president, its top few, or all of it. Whoever is left sorts out the rest.', true, 1, ['a', 'strength']],
    'hall' => ['Bring down the government', 'The Dons get up from the table and have to find another one.', true, 3, []],
    'scandal' => ['Force a scandal', 'Something comes out about a Don who is a resident. They are out until Monday.', false, 1, ['city']],
    'trade' => ['A boom or a slump', 'Two days of good or bad trade in one city.', false, 3, ['city', 'strength']],
    'robbery' => ['Plan a robbery', 'A gang of residents will try the till of a company of residents tonight. They may well make a mess of it.', false, 0, ['a', 'b']],
    'crack' => ['Send the police round', 'A day and a half of policemen in the doorways of one city. The gangs that take envelopes there pay for it.', false, 3, ['city']],
];
const MCC_STRING_STRENGTHS = [
    'vote' => [1 => 'In fifteen minutes', 2 => 'In an hour', 3 => 'In six hours', 4 => 'In fifteen minutes, rigged for the Twelve', 5 => 'In an hour, rigged for the Twelve', 6 => 'In six hours, rigged for the Twelve'],
    'sick' => [1 => 'A bad cold', 2 => 'Proper flu', 3 => 'The grey fever'],
    'gang' => [1 => 'The president', 2 => 'The president and the top few', 3 => 'The whole gang'],
    'trade' => [1 => 'A boom', 2 => 'A slump'],
];

/** Nobody a player is counting on: a lodger of theirs, somebody on their payroll, or either end of a job they have open. `r` is the resident. They are not put in a bed or a cell by any of this. */
const MCC_STRING_FREE = "NOT EXISTS (SELECT 1 FROM `v4_among_kept` AS `ka` WHERE `ka`.`resident` = `r`.`userid`) AND NOT EXISTS (SELECT 1 FROM `v4_lodgings` AS `lo` WHERE `lo`.`resident` = `r`.`userid`) AND NOT EXISTS (SELECT 1 FROM `v4_firm_staff` AS `fs` INNER JOIN `v4_firms` AS `ff` ON `ff`.`id` = `fs`.`firm` WHERE `fs`.`userid` = `r`.`userid` AND `ff`.`npc` = 0)
    AND NOT EXISTS (SELECT 1 FROM `v4_resident_jobs` AS `rj` WHERE `rj`.`state` = 'open' AND `rj`.`resident` = `r`.`userid`) AND NOT EXISTS (SELECT 1 FROM `v4_resident_jobs` AS `rk` WHERE `rk`.`state` = 'open' AND `rk`.`kind` = 'settle' AND `rk`.`ref` = `r`.`userid`)";

/** Not this one, and why. Whatever was half done is undone. */
function string_no(string $why): never
{
    throw new DomainException($why);
}

function string_words(): array
{
    static $words = null;
    return $words ??= require dirname(__DIR__) . '/strings/words.php';
}

/** One of several lines, always the same one for the same $seed, with {names} put in. */
function string_line(string $key, string $seed, array $with = []): string
{
    $all = string_words()['lines'][$key];
    return strtr($all[crc32($seed) % count($all)], array_combine(array_map(fn (string $k): string => "{{$k}}", array_keys($with)), array_map(strval(...), $with)));
}

/** Something the whole city should hear of: on the record, and on the Wire the way the residents' own news gets there. */
function string_tell(string $kind, string $line, int $city, int $amount = 0): void
{
    power_note('city', $kind, $line, ['weight' => 3, 'city' => $city, 'amount' => $amount]);
    resident_news('power', 0, $line, $city, 3);
}

/** The words go into the column as UTF-8 and come out as the game writes them. */
function string_pack(array $st): string
{
    return firm_pack($st);
}

function string_unpack(?array $row): ?array
{
    if ($row === null) {
        return null;
    }
    foreach (['id', 'city', 'a', 'b', 'strength', 'began', 'next', 'ends', 'ended', 'staff', 'log_from'] as $k) {
        $row[$k] = (int)$row[$k];
    }
    $row['st'] = $row['st'] === '' ? [] : firm_unpack_st((string)$row['st']);
    return $row;
}

/** The columns without the pictures, which are long. */
const MCC_STRING_COLS = '`id`, `kind`, `slot`, `city`, `a`, `b`, `strength`, `phase`, `title`, `began`, `next`, `ends`, `ended`, `how`, `staff`, `log_from`, `st`';

function string_get(int $id, bool $lock = false): ?array
{
    global $db;
    return string_unpack($db->row('SELECT ' . MCC_STRING_COLS . ' FROM `v4_strings` WHERE `id` = ?' . ($lock ? ' FOR UPDATE' : ''), [$id]));
}

/** Everything that is on, oldest first. One query, kept for the request. */
function strings_on(bool $fresh = false): array
{
    global $db;
    static $kept = null;
    if ($kept === null || $fresh) {
        $kept = array_column(array_map(string_unpack(...), $db->all('SELECT ' . MCC_STRING_COLS . ' FROM `v4_strings` WHERE `ended` = 0 ORDER BY `id`')), null, 'id');
    }
    return $kept;
}

/** Whether a player is in any of these gangs. $lock: as it is now, and nobody comes in until the transaction is over. */
function string_players_in(array $gangs, bool $lock = false): bool
{
    global $db;
    $gangs = array_filter(array_map('intval', $gangs));
    return $gangs && $db->value('SELECT 1 FROM `users` WHERE `gang` IN (' . implode(', ', $gangs) . ') AND `user_level` <> 0 LIMIT 1' . ($lock ? ' LOCK IN SHARE MODE' : '')) !== null;
}

/** Whether a player has asked to be let into any of these gangs and is waiting. A gang of theirs says yes by itself, so whoever asked before a war was pulled would wake up in it. */
function string_asked_in(array $gangs, bool $lock = false): bool
{
    global $db;
    $gangs = array_filter(array_map('intval', $gangs));
    return $gangs && $db->value('SELECT 1 FROM `applications` AS `a` INNER JOIN `users` AS `u` ON `u`.`userid` = `a`.`appUSER` WHERE `a`.`appGANG` IN (' . implode(', ', $gangs) . ') AND `u`.`user_level` <> 0 LIMIT 1' . ($lock ? ' LOCK IN SHARE MODE' : '')) !== null;
}

/** Which of these residents a player stands behind (Kingmaker.php): id => anything. The word of that player falls with them, so no string takes a seat from one. */
function string_backed(array $ids, bool $lock = false): array
{
    global $db;
    $ids = array_filter(array_map('intval', $ids));
    return $ids ? array_flip(array_map('intval', array_column($db->all('SELECT `climber` FROM `v4_king_patrons` WHERE `climber` IN (' . implode(', ', $ids) . ')' . ($lock ? ' LOCK IN SHARE MODE' : '')), 'climber'))) : [];
}

/** Whether a company has nobody but residents in it: none at a post, none who is owed a wage, and none who has asked for a post. */
function string_firm_free(int $firm, bool $lock = false): bool
{
    global $db;
    foreach (['v4_firm_staff', 'v4_firm_owed', 'v4_firm_asks'] as $t) {
        if ($db->value("SELECT 1 FROM `{$t}` AS `s` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` WHERE `s`.`firm` = ? AND `u`.`user_level` <> 0 LIMIT 1" . ($lock ? ' LOCK IN SHARE MODE' : ''), [$firm]) !== null) {
            return false;
        }
    }
    return true;
}

/** How many live in a city, or in every one: city => n. */
function string_homes(): array
{
    global $db;
    return array_map('intval', array_column($db->all('SELECT `home`, COUNT(*) AS `n` FROM `v4_residents` WHERE `state` = 1 GROUP BY `home`'), 'n', 'home'));
}

/** Everybody of theirs who is in a city now, by number. Out of an index alone, so a city of five thousand is a millisecond or two. */
function string_crowd(int $city): array
{
    global $db;
    return array_map('intval', array_column($db->all('SELECT `userid` FROM `users` FORCE INDEX (`v8_town`) WHERE `location` = ? AND `user_level` = 0', [$city]), 'userid'));
}

/** Which of these no player is counting on: id => anything. */
function string_free(array $ids): array
{
    global $db;
    return $ids ? array_flip(array_map('intval', array_column($db->all('SELECT `r`.`userid` FROM `v4_residents` AS `r` WHERE `r`.`userid` IN (' . implode(', ', array_map('intval', $ids)) . ') AND ' . MCC_STRING_FREE), 'userid'))) : [];
}

/** Which of these are on a train, or in the hands of a player who is fighting them: they are left alone for now. */
function string_busy(array $ids): array
{
    global $db;
    $in = implode(', ', array_map('intval', $ids)) ?: '0';
    return array_flip(array_map('intval', array_column($db->all("SELECT `userid` FROM `v3_travel` WHERE `userid` IN ({$in}) UNION SELECT `defender` FROM `v4_fights` WHERE `defender` IN ({$in}) AND `ended` = 0 AND `state` IN ('on', 'won') AND `acted` > ?", [time() - MCC_FIGHT_IDLE]), 'userid')));
}

/* ---- setting one going ---- */

/** Do something while the residents stand still. $no comes back when they do not. */
function string_alone(callable $do, mixed $no): mixed
{
    global $db;
    if ((int)$db->value("SELECT GET_LOCK(CONCAT('mcc_residents', '_', LEFT(MD5(DATABASE()), 16)), 5)") !== 1) {
        return $no;
    }
    try {
        return $do();
    } finally {
        $db->run("DO RELEASE_LOCK(CONCAT('mcc_residents', '_', LEFT(MD5(DATABASE()), 16)))");
    }
}

/** Which slot it takes: one war, one sickness, but trade and police in as many cities as you like. */
function string_slot(string $kind, array $args): string
{
    return in_array($kind, ['trade', 'crack'], true) ? "{$kind}:{$args['city']}" : $kind;
}

/** What it is after a string of this kind has to wait for, as a time, or 0. */
function string_rest(string $kind, array $args = []): int
{
    global $db;
    $rest = MCC_STRINGS[$kind][3] * 86400;
    if ($kind === 'gang' && (int)($args['strength'] ?? 3) < 3) {
        return 0;                                        // one president at a time is not a purge
    }
    $by = in_array($kind, ['trade', 'crack'], true) && isset($args['city']) ? ' AND `city` = ' . (int)$args['city'] : '';
    $last = (int)$db->value('SELECT MAX(`ended`) FROM `v4_strings` WHERE `kind` = ?' . ($kind === 'gang' ? ' AND `strength` = 3' : '') . $by, [$kind], 0);
    return $last > 0 && $last + $rest > time() ? $last + $rest : 0;
}

/** Whole numbers where there may be any, and nothing else. */
function string_args(array $args): array
{
    $out = [];
    foreach (['city', 'a', 'b', 'strength'] as $k) {
        $out[$k] = max(0, min(2000000000, is_numeric($args[$k] ?? null) ? (int)$args[$k] : 0));
    }
    return $out;
}

/** Why it cannot be done now, or null. The same questions are asked for the form, for the second look, and again under the locks ($lock). */
function string_bar(string $kind, array $args, bool $lock = false): ?string
{
    global $db;
    if (!isset(MCC_STRINGS[$kind])) {
        return 'There is no such string.';
    }
    $args = string_args($args);
    if (in_array('city', MCC_STRINGS[$kind][4], true) && !isset(hall_state()[$args['city']])) {
        return 'There is no such city.';
    }
    if (isset(MCC_STRING_STRENGTHS[$kind]) && !isset(MCC_STRING_STRENGTHS[$kind][$args['strength']])) {
        return 'Say how much of it.';
    }
    $s = resident_settings();
    if (!$s['ready'] || $s['paused']) {
        return 'The residents are standing still. Set them going first, or nobody will react to anything.';
    }
    $slot = string_slot($kind, $args);
    if ($db->value('SELECT 1 FROM `v4_strings` WHERE `slot` = ?' . ($lock ? ' FOR UPDATE' : ''), [$slot]) !== null) {
        return 'One of those is on already.';
    }
    if (in_array($kind, ['sick', 'flood'], true) && $db->value("SELECT 1 FROM `v4_strings` WHERE `slot` IN ('sick', 'flood') LIMIT 1") !== null) {
        return 'A flood and a sickness at once would be spite. Wait for the other to be over.';
    }
    if (in_array($kind, ['sick', 'flood'], true) && isset(acts_known()[$args['city']])) {
        return 'That city has its hands full already.';
    }
    if (($rest = string_rest($kind, $args)) > 0) {
        return 'They have only just got over the last one. Try again on ' . date('l j F, H:i', $rest) . '.';
    }
    return ("string_{$kind}_bar")($args, $lock);
}

/** What it would come to, for the second look: ['why' => why not, or null, 'title', 'lines' => [plain text, ...]]. Nothing is changed. */
function string_plan(string $kind, array $args): array
{
    $args = string_args($args);
    $why = string_bar($kind, $args);
    return ['why' => $why, 'title' => $why === null ? ("string_{$kind}_title")($args) : '', 'lines' => $why === null ? ("string_{$kind}_plan")($args) : []];
}

/** Pull it. $staff: who did. Returns ['ok' => true, 'id', 'title'] or ['ok' => false, 'why']. $also: something that belongs to it, told the title, last in the same transaction; string_no() in there undoes everything (HarrowPlans.php). */
function string_pull(string $kind, array $args, int $staff, ?callable $also = null): array
{
    global $db;
    $args = string_args($args);
    if (($why = string_bar($kind, $args)) !== null) {
        return ['ok' => false, 'why' => $why];
    }
    return string_alone(function () use ($db, $kind, $args, $staff, $also): array {
        hall_state(true);
        $was = string_picture();                         // before the transaction: what it reads is what stands, and holds nothing up
        try {
            $out = $db->transaction(function () use ($db, $kind, $args, $staff, $was, $also): array {
                $now = time();
                if (($why = string_bar($kind, $args, true)) !== null) {
                    string_no($why);
                }
                $title = ("string_{$kind}_title")($args);
                $id = $db->insert('v4_strings', ['kind' => $kind, 'slot' => string_slot($kind, $args), 'city' => $args['city'], 'a' => $args['a'], 'b' => $args['b'], 'strength' => $args['strength'], 'title' => substr($title, 0, 160), 'began' => $now, 'next' => $now, 'ends' => $now,
                    'staff' => $staff, 'log_from' => (int)$db->value('SELECT MAX(`id`) FROM `v4_power_log`', [], 0), 'st' => '[]', 'pic_was' => string_pack($was), 'pic_now' => '']);
                $did = ("string_{$kind}_go")($id, $args, $now);
                $db->exec('UPDATE `v4_strings` SET `phase` = ?, `next` = ?, `ends` = ?, `st` = ? WHERE `id` = ?', [$did['phase'] ?? 'on', $did['next'], $did['ends'], string_pack($did['st'] ?? []), $id]);
                if (function_exists('staff_log')) {
                    staff_log("Pulled a string: {$title}");
                }
                $also !== null && $also($title);
                return ['ok' => true, 'id' => $id, 'title' => $title];
            });
        } catch (DomainException $no) {
            return ['ok' => false, 'why' => $no->getMessage()];
        } finally {
            unset($GLOBALS['mcc_resident_fighting'], $GLOBALS['mcc_pact_manners']);
            hall_state(true);
            big_pulses(true);
            strings_on(true);
        }
        return $out;
    }, ['ok' => false, 'why' => 'The residents are busy. Try again in a moment.']);
}

/** What the button that ends one says, or '' where there is nothing left to end. */
function string_stop_word(array $s): string
{
    return $s['ended'] > 0 ? '' : match ($s['kind']) {
        'war' => 'Call it off',
        'vote' => $s['phase'] === 'polls' ? 'Call it off' : '',
        'sick' => $s['phase'] === 'cured' ? '' : 'Hand out the cure',
        'flood' => $s['phase'] === 'home' ? '' : 'Let the water out',
        'trade' => 'Leave it alone again',
        'crack' => 'Send them home',
        'robbery' => $s['phase'] === 'plan' ? 'Have it called off' : '',
        default => '',
    };
}

/** End one early. What has happened has happened: nobody is put back where they were. Returns why not, or null. */
function string_stop(int $id): ?string
{
    global $db;
    return string_alone(function () use ($db, $id): ?string {
        try {
            $over = $db->transaction(function () use ($db, $id): ?string {
                $s = string_get($id, true);
                if ($s === null || $s['ended'] > 0 || string_stop_word($s) === '') {
                    string_no('There is nothing there to end.');
                }
                $how = ("string_{$s['kind']}_stop")($s, time());
                if (function_exists('staff_log')) {
                    staff_log('Ended a string: ' . $s['title']);
                }
                return $how;
            });
            if ($over !== null) {
                string_close($id, $over);
            }
            return null;
        } catch (DomainException $no) {
            return $no->getMessage();
        } finally {
            unset($GLOBALS['mcc_resident_fighting']);
            big_pulses(true);
            strings_on(true);
        }
    }, 'The residents are busy. Try again in a moment.');
}

/* ---- the clock ---- */

/** Keep what a string remembers, and when it wants to be looked at again. */
function string_keep(array $s, ?int $next = null): void
{
    global $db;
    $db->exec('UPDATE `v4_strings` SET `phase` = ?, `ends` = ?, `st` = ?, `next` = ? WHERE `id` = ? AND `ended` = 0', [$s['phase'], $s['ends'], string_pack($s['st']), $next ?? $s['next'], $s['id']]);
}

/** Say something that is said once, and keep what the string remembers of it, both or neither. */
function string_told(array $s, callable $say): void
{
    global $db;
    $db->transaction(function () use ($s, $say): void {
        $say();
        string_keep($s);
    });
}

/** One string is over: what is left of it is settled, and the city is drawn as it is now. Once, whoever gets there first. */
function string_close(int $id, string $how): bool
{
    global $db;
    $s = string_get($id);
    if ($s === null || $s['ended'] > 0) {
        return false;
    }
    hall_state(true);
    $now = string_pack(string_picture());
    return $db->transaction(function () use ($db, $id, $how, $now): bool {
        $s = string_get($id, true);
        if ($s === null || $s['ended'] > 0) {
            return false;
        }
        if (function_exists("string_{$s['kind']}_over")) {
            ("string_{$s['kind']}_over")($s);
        }
        $s = string_get($id);
        $lines = string_lines($s['log_from'], time(), 30, $s['kind']);      // now, so that the last word on it is among them
        $db->exec('UPDATE `v4_strings` SET `ended` = ?, `slot` = NULL, `phase` = ?, `how` = ?, `pic_now` = ?, `st` = ? WHERE `id` = ?', [time(), 'over', substr($how, 0, 12), $now, string_pack(['lines' => $lines] + $s['st']), $id]);
        strings_on(true);
        return true;
    });
}

/**
 * The step: the string that has waited longest for a look, a small piece at a time until the time is up. A piece returns when it wants the next look, and a time that has come means at once.
 * A row somebody holds puts it off for a minute and a half, and anything else that goes wrong for an hour. Nothing on: one query. $m: the residents' marks.
 */
function string_step(array &$m = [], ?int $now = null, float $ms = MCC_STRING_MS): int
{
    global $db;
    $began = hrtime(true);
    $now ??= time();
    $pieces = 0;
    foreach (array_map(string_unpack(...), $db->all('SELECT ' . MCC_STRING_COLS . ' FROM `v4_strings` WHERE `ended` = 0 AND `next` <= ? ORDER BY `next` LIMIT 4', [$now])) as $s) {
        for ($next = $now; $next <= $now && $pieces < MCC_STRING_PIECES && ($pieces === 0 || (hrtime(true) - $began) / 1e6 < $ms); $pieces++) {
            try {
                $next = ("string_{$s['kind']}_step")($s, $now);
                if ($next === 0) {                       // it is over
                    string_keep($s, $now);
                    string_close($s['id'], 'over');
                    break;
                }
                string_keep($s, $next);
                $s['next'] = $next;
            } catch (Throwable $e) {
                $held = str_starts_with($e->getMessage(), '1205') || str_starts_with($e->getMessage(), '1213');
                if (!$held) {
                    error_log('Residents: strings: ' . $e->getMessage() . ' in ' . basename($e->getFile()) . ':' . $e->getLine());
                }
                $next = $now + ($held ? 90 : 3600);
                $db->exec('UPDATE `v4_strings` SET `next` = ? WHERE `id` = ? AND `ended` = 0', [$next, $s['id']]);
            }
        }
    }
    if ($pieces === 0 && (int)($m['strings_tidy'] ?? 0) < $now - MCC_STRING_TIDY) {
        $m['strings_tidy'] = $now;
        string_tidy($now);
    }
    return $pieces;
}

/** Whether there is anything for the step to do. While there is not it takes no place from the residents' other work, of which there are three a minute. One query, or two. */
function string_due(array $m, ?int $now = null): bool
{
    global $db;
    $now ??= time();
    return $db->value('SELECT 1 FROM `v4_strings` WHERE `ended` = 0 AND `next` <= ? LIMIT 1', [$now]) !== null
        || ((int)($m['strings_tidy'] ?? 0) < $now - MCC_STRING_TIDY && $db->value('SELECT EXISTS (SELECT 1 FROM `v4_string_people`) OR EXISTS (SELECT 1 FROM `v4_string_sick`)', [], 0) > 0);
}
resident_house_step('strings', MCC_STRING_EVERY, function (array &$m): void {
    string_step($m);
}, string_due(...));

/** Who was ill and who left, of every string that was over long ago, a thousand at a time; and after a year what the gates said. What they came to is kept with the string. */
function string_tidy(int $now): void
{
    global $db;
    $end = (int)$db->value('SELECT MAX(`id`) FROM `v4_strings`', [], 0) + 1;
    $before = fn (int $keep): int => (int)$db->value('SELECT MIN(`id`) FROM `v4_strings` WHERE `ended` = 0 OR `ended` >= ?', [$now - $keep], $end) ?: $end;
    foreach (['v4_string_sick' => MCC_STRING_KEEP, 'v4_string_people' => MCC_STRING_KEEP, 'v4_string_gates' => MCC_STRING_GATES] as $t => $keep) {
        $db->exec("DELETE FROM `{$t}` WHERE `string` < ? ORDER BY `string` LIMIT 1000", [$before($keep)]);
    }
}

/** One who leaves the city leaves its troubles. */
resident_on_depart(function (int $id): void {
    global $db;
    $db->exec('DELETE FROM `v4_string_sick` WHERE `userid` = ?', [$id]);
    $db->exec('DELETE FROM `v4_string_people` WHERE `userid` = ?', [$id]);
});

/* ---- what other parts of the game ask ---- */

/** Reasons for trade in a city to be as it is that come from a string: [[words, points], ...], for big_reasons(). They last exactly as long as the string. */
function string_reasons(int $city, ?int $now = null): array
{
    $now ??= time();
    $why = [];
    foreach (strings_on(true) as $s) {
        if ($s['kind'] === 'trade' && $s['city'] === $city && $s['ends'] > $now) {
            $why[] = $s['strength'] === 1 ? ['A good season, and nobody is asking why', MCC_STRING_TRADE[1]] : ['Nobody is buying, and everybody has a theory', -MCC_STRING_TRADE[1]];
        } elseif ($s['kind'] === 'flood') {
            array_push($why, ...string_flood_reasons($s, $city));
        } elseif ($s['kind'] === 'sick' && ($part = (int)($s['st']['part'][$city] ?? 0)) >= 2) {
            $why[] = ['Half the street is in bed and the other half is keeping its distance', -min(24, 3 * $part)];
        }
    }
    return $why;
}

/** Whether a company is to be left out of the bad times in its city, because they are a string's and a player works there. */
function string_spares(int $city, int $firm): bool
{
    foreach (strings_on() as $s) {
        if ($s['kind'] === 'flood' || ($s['kind'] === 'sick' && isset($s['st']['part'][$city])) || ($s['kind'] === 'trade' && $s['strength'] === 2 && $s['city'] === $city) || ($s['kind'] === 'crack' && $s['city'] === $city)) {
            return !string_firm_free($firm);
        }
    }
    return act_spares($city, $firm) || ((big_told_police($city) || nation_weighs($city) < 0 || min([0, ...array_column(econ_reasons($city), 1)]) < 0 || nation_slump($city) || econ_slump($city)) && !string_firm_free($firm));      // or by something that came over it (Acts.php), by a policy the Don was told to have, or what cities do to each other (Nation.php)
}

/** Whether a gang is to be left out of a round of the police that somebody asked for, by a string or by a policy the Don was told to have (big_told_police()): there is a player in it, and its envelopes are theirs too (BigMoney.php). */
function string_crack_spares(int $city, int $gang): bool
{
    return big_told_police($city) && string_players_in([$gang]);
}

/** Whether a robbery that a string asked for must not go on: a player has come to work there, or into one of the gangs it would cost anything. Under the locks of big_job_end(). */
function string_job_off(int $job, int $firm, array $gangs): bool
{
    global $db;
    return $db->value("SELECT 1 FROM `v4_strings` WHERE `kind` = 'robbery' AND `ended` = 0 AND `phase` = 'plan' AND `st` LIKE ?", ["%\"job\":{$job}}%"]) !== null
        && (!string_firm_free($firm, true) || string_players_in($gangs, true));
}

/* ---- war ---- */

/** A gang of theirs as a string sees it: its row, or null when it is not one of theirs. */
function string_gang(int $gang): ?array
{
    global $db;
    return $db->row('SELECT `x`.`gang`, `x`.`city`, `x`.`members`, `g`.`gangNAME`, `g`.`gangRESPECT`, `g`.`gangPRESIDENT` FROM `v4_resident_gangs` AS `x` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang` WHERE `x`.`gang` = ?', [$gang]);
}

function string_gang_name(int $gang): string
{
    return resident_plain(gang_plain((string)(string_gang($gang)['gangNAME'] ?? ''))) ?: 'a gang that has gone';
}

/** These gangs of theirs and everybody who could end up in a war of theirs by treaty, however far down the line: gang => whether it is one of players. $lock: as it is now. */
function string_circle(array $gangs, bool $lock = false): array
{
    global $db;
    $links = $db->all("SELECT `p`.`a`, `p`.`b`, `x`.`gang` IS NULL AS `ap`, `y`.`gang` IS NULL AS `bp` FROM `v4_pacts` AS `p` LEFT JOIN `v4_resident_gangs` AS `x` ON `x`.`gang` = `p`.`a` LEFT JOIN `v4_resident_gangs` AS `y` ON `y`.`gang` = `p`.`b` WHERE `p`.`state` = 'on' AND (`x`.`gang` IS NOT NULL OR `y`.`gang` IS NOT NULL)" . ($lock ? ' LOCK IN SHARE MODE' : ''));
    $in = array_fill_keys($gangs, false);
    do {
        $n = count($in);
        foreach ($links as $l) {
            foreach ([['a', 'b', 'bp'], ['b', 'a', 'ap']] as [$us, $them, $player]) {
                if (($in[(int)$l[$us]] ?? true) === false) {
                    $in[(int)$l[$them]] ??= (int)$l[$player] === 1;
                }
            }
        }
    } while (count($in) > $n);
    return $in;
}

/** Why a war between these two would ask something of a player, or null: one in either gang or on its doorstep, behind either president, or in a gang that a treaty would bring into it. */
function string_war_players(int $a, int $b, bool $lock = false): ?string
{
    global $db;
    if (string_players_in([$a, $b], $lock)) {
        return 'There is a player in one of those gangs.';
    }
    if (string_asked_in([$a, $b], $lock)) {
        return 'A player has asked to join one of those gangs, and would come in on the first day of it.';
    }
    if (string_backed(array_column($db->all('SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` IN (?, ?)', [$a, $b]), 'gangPRESIDENT'), $lock)) {
        return 'A player stands behind one of the presidents, and a gang can be broken by a war.';
    }
    $all = string_circle([$a, $b], $lock);
    $more = array_keys(array_diff_key($all, [$a => 1, $b => 1]));
    return in_array(true, $all, true) || string_players_in($more, $lock) || string_asked_in($more, $lock) ? 'One of them has friends by treaty with a player among them, and would call them.' : null;
}

function string_besieged(int $gang): bool
{
    global $db;
    return $db->value("SELECT 1 FROM `v4_sieges` WHERE `state` IN ('called', 'on') AND (`a` = ? OR `b` = ?) LIMIT 1", [$gang, $gang]) !== null;
}

function string_war_bar(array $args, bool $lock = false): ?string
{
    [$a, $b] = [$args['a'], $args['b']];
    [$x, $y] = [string_gang($a), string_gang($b)];
    if ($x === null || $y === null || $a === $b) {
        return 'Pick two gangs of residents.';
    }
    if (($why = string_war_players($a, $b)) !== null) {                            // and once more in string_war_go(), when the gangs are locked
        return $why;
    }
    if (gang_close_gangs($a) || gang_close_gangs($b)) {
        return 'One of them is in a war as it is.';
    }
    if (string_besieged($a) || string_besieged($b)) {
        return 'One of them has a night over a precinct coming.';
    }
    if (min((int)$x['gangRESPECT'], (int)$y['gangRESPECT']) < MCC_RESIDENT_WAR_FIT) {
        return 'One of them is on its last legs. It would be over before a blow was struck.';
    }
    if (resident_wars() >= resident_wars_most()) {
        return 'There are as many wars between residents as the city can stand.';
    }
    if (!pact_free($a, $b)) {
        return 'There is a treaty between those two.';
    }
    return war_bar($a, $b)['why'];
}

function string_war_title(array $args): string
{
    return 'War: ' . string_gang_name($args['a']) . ' against ' . string_gang_name($args['b']);
}

function string_war_plan(array $args): array
{
    [$x, $y] = [string_gang($args['a']), string_gang($args['b'])];
    $of = fn (array $g): string => resident_plain(gang_plain($g['gangNAME'])) . ' have ' . number_format((int)$g['members']) . ' people and ' . number_format((int)$g['gangRESPECT']) . ' respect.';
    return [$of($x), $of($y), 'It lasts ' . MCC_WAR_DAYS . ' days at most. Either may give in, and a gang can be broken by it.'];
}

function string_war_go(int $id, array $args, int $now): array
{
    global $db;
    [$x, $y] = [string_gang($args['a']), string_gang($args['b'])];
    $did = gang_declare($args['a'], (int)$x['gangPRESIDENT'], $args['b'], 0);
    if (!$did['ok']) {
        string_no($did['why']);
    }
    if (($why = string_war_players($args['a'], $args['b'], true)) !== null) {      // the gangs are locked now, and nobody can have come in since
        string_no($why);
    }
    $war = (int)$db->value('SELECT `warID` FROM `gangwars` WHERE `warDECLARER` = ? AND `warDECLARED` = ?', [$args['a'], $args['b']], 0);
    $db->exec("UPDATE `v4_resident_gangs` SET `foe` = IF(`gang` = ?, ?, ?), `foe_why` = 'lost' WHERE `gang` IN (?, ?)", [$args['a'], $args['b'], $args['a'], $args['a'], $args['b']]);
    power_note('gang', 'war', substr(resident_gang_says($args['a']) . ' went to war with ' . resident_gang_says($args['b']) . ', ' . string_line('war', (string)$id), 0, 255), ['weight' => 2, 'city' => (int)$x['city'], 'who' => (int)$x['gangPRESIDENT'], 'other' => $args['b'], 'gang' => $args['a']]);
    return ['next' => $now + 600, 'ends' => $now + MCC_WAR_DAYS * 86400, 'st' => ['war' => $war]];
}

function string_war_step(array &$s, int $now): int
{
    global $db;
    if ($now >= $s['ends']) {
        gang_wars_settle([$s['a'], $s['b']]);
    }
    return $db->value('SELECT 1 FROM `gangwars` WHERE `warID` = ?', [(int)$s['st']['war']]) === null ? 0 : ($now >= $s['ends'] ? $now + 3600 : min($now + 1800, $s['ends']));
}

function string_war_stop(array $s, int $now): string
{
    gang_war_call_off((int)$s['st']['war']);
    if (string_players_in([$s['a'], $s['b']], true)) {                             // whoever joined one of them since has a war to win, and it is not taken from them
        string_no('There is a player in one of those gangs now. It is theirs to finish.');
    }
    return 'stopped';
}

/** The wars on now with nobody but residents on both sides: any of them can be called off, whoever began it. [war => [a's name, b's name]]. */
function string_wars_theirs(): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT `w`.`warID`, `g`.`gangNAME` AS `a`, `h`.`gangNAME` AS `b` FROM `gangwars` AS `w` INNER JOIN `v4_resident_gangs` AS `x` ON `x`.`gang` = `w`.`warDECLARER` INNER JOIN `v4_resident_gangs` AS `y` ON `y`.`gang` = `w`.`warDECLARED` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang` INNER JOIN `gangs` AS `h` ON `h`.`gangID` = `y`.`gang`
        WHERE NOT EXISTS (SELECT 1 FROM `users` AS `u` WHERE `u`.`gang` IN (`x`.`gang`, `y`.`gang`) AND `u`.`user_level` <> 0) ORDER BY `w`.`warID`') as $w) {
        $out[(int)$w['warID']] = [gang_plain($w['a']), gang_plain($w['b'])];
    }
    return $out;
}

/** End one of those. Nobody wins it. Why not, or null. */
function string_war_end(int $war): ?string
{
    global $db;
    return string_alone(function () use ($db, $war): ?string {
        $both = string_wars_theirs()[$war] ?? null;
        if ($both === null) {
            return 'That is not a war between two gangs of residents, or it is over.';
        }
        try {
            $db->transaction(function () use ($db, $war, $both): void {
                $w = $db->row('SELECT `warDECLARER`, `warDECLARED` FROM `gangwars` WHERE `warID` = ?', [$war]);
                if ($w === null || !gang_war_call_off($war)) {
                    string_no('It is over already.');
                }
                if (string_players_in([(int)$w['warDECLARER'], (int)$w['warDECLARED']], true)) {
                    string_no('There is a player in one of those gangs now.');
                }
                if (function_exists('staff_log')) {
                    staff_log("Called off the war between {$both[0]} and {$both[1]}");
                }
            });
        } catch (DomainException $no) {
            return $no->getMessage();
        }
        unset($GLOBALS['mcc_resident_fighting']);
        return null;
    }, 'The residents are busy. Try again in a moment.');
}

/* ---- a gang, or the top of one ---- */

/** How many go besides the president. */
const MCC_STRING_TOP = 3;

function string_gang_bar(array $args, bool $lock = false): ?string
{
    global $db;
    $gang = $args['a'];
    $x = string_gang($gang);
    if ($x === null) {
        return 'Pick a gang of residents.';
    }
    // everybody its end would pay, tell or hand something to: whoever has a spy in it, a loan from it, goods in its armoury or an application on its desk
    $all = gang_close_people($gang);
    if (string_players_in([$gang], $lock) || ($all && $db->value('SELECT 1 FROM `users` WHERE `user_level` <> 0 AND `userid` IN (' . implode(', ', $all) . ') LIMIT 1') !== null)) {
        return 'A player is in that gang, or has something in it.';
    }
    if (string_besieged($gang)) {
        return 'They have a night over a precinct coming.';
    }
    if (resident_held((int)$x['gangPRESIDENT'])) {
        return 'A player is in the middle of a fight with their president. Wait for it to be over.';
    }
    if (string_backed([(int)$x['gangPRESIDENT']], $lock)) {
        return 'A player stands behind their president, and would fall with them.';
    }
    if ($args['strength'] < 3 && !string_free([(int)$x['gangPRESIDENT']])) {
        return 'A player is counting on their president: a post, a room or a job that is open.';
    }
    $n = (int)$db->value('SELECT COUNT(*) FROM `users` WHERE `gang` = ?', [$gang], 0);
    if ($args['strength'] < 3) {
        return $n - 1 - ($args['strength'] === 2 ? 1 : 0) < 2 ? 'There would be nobody left to take the chair. That is the whole gang, so say so.' : null;
    }
    if (gang_close_gangs($gang)) {
        return 'They are in a war. Closing them now would hand it to the others.';
    }
    if ($db->value("SELECT 1 FROM `v4_pacts` AS `p` WHERE `p`.`state` = 'on' AND (`p`.`a` = ? OR `p`.`b` = ?) AND NOT EXISTS (SELECT 1 FROM `v4_resident_gangs` AS `x` WHERE `x`.`gang` = IF(`p`.`a` = ?, `p`.`b`, `p`.`a`)) LIMIT 1", [$gang, $gang, $gang]) !== null) {
        return 'They have a treaty with a players\' gang.';
    }
    return resident_gangs_count() <= MCC_STRING_GANGS ? 'There are too few gangs of residents as it is.' : null;
}

function string_gang_title(array $args): string
{
    return string_gang_name($args['a']) . ': ' . lcfirst(MCC_STRING_STRENGTHS['gang'][$args['strength']]);
}

function string_gang_plan(array $args): array
{
    global $db;
    $x = string_gang($args['a']);
    $boss = (string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [(int)$x['gangPRESIDENT']], 'nobody');
    return [resident_plain(gang_plain($x['gangNAME'])) . ' have ' . number_format((int)$x['members']) . " people. {$boss} has the chair.",
        $args['strength'] === 3 ? 'The gang closes. Its people are free to go where they like, and its envelopes and its blocks are anybody\'s.' : 'Whoever is taken spends some hours in a cell and is out of the gang. The heaviest of those left takes the chair.'];
}

function string_gang_go(int $id, array $args, int $now): array
{
    global $db;
    $gang = $args['a'];
    $people = gang_close_people($gang);
    gang_lock('SELECT `userid` FROM `users` WHERE `userid` IN (%s) ORDER BY `userid` FOR UPDATE', 'userid', $people ?: [0]);
    $g = gang_lock('SELECT * FROM `gangs` WHERE `gangID` IN (%s) ORDER BY `gangID` FOR UPDATE', 'gangID', [$gang, ...gang_close_gangs($gang)])[$gang] ?? null;
    if ($g === null) {
        string_no('That gang has gone.');
    }
    // under the gang's own lock now, which whoever lets a player in has to have
    $in = $db->all('SELECT `u`.`userid`, `u`.`username`, `u`.`level`, `u`.`user_level`, COALESCE(`s`.`clout`, 0) AS `clout` FROM `users` AS `u` LEFT JOIN `v4_resident_sway` AS `s` ON `s`.`userid` = `u`.`userid` WHERE `u`.`gang` = ? ORDER BY `u`.`userid` FOR UPDATE', [$gang]);
    if (array_filter($in, fn (array $u): bool => (int)$u['user_level'] !== 0)) {
        string_no('A player has just gone into that gang.');
    }
    $boss = (int)$g['gangPRESIDENT'];
    $backed = string_backed(array_column($in, 'userid'), true);
    if (isset($backed[$boss])) {
        string_no('A player stands behind their president, and would fall with them.');
    }
    $name = resident_plain(gang_plain($g['gangNAME']));
    $city = (int)$db->value('SELECT `city` FROM `v4_resident_gangs` WHERE `gang` = ?', [$gang], 0);
    if ($args['strength'] === 3) {
        resident_gang_fold($gang, true);
        if ($db->value('SELECT 1 FROM `gangs` WHERE `gangID` = ?', [$gang]) !== null) {
            string_no('They would not close.');
        }
        return ['phase' => 'watch', 'next' => $now + 3 * 86400, 'ends' => $now + 3 * 86400, 'st' => ['name' => $name, 'took' => array_column($in, 'username')]];
    }
    $free = string_free(array_column($in, 'userid'));
    $others = array_values(array_filter($in, fn (array $u): bool => (int)$u['userid'] !== $boss));
    usort($others, fn (array $a, array $b): int => resident_gang_weight((int)$b['userid'], (int)$b['level'], (int)$b['clout']) <=> resident_gang_weight((int)$a['userid'], (int)$a['level'], (int)$a['clout']));
    $go = $args['strength'] === 2 ? array_filter(array_slice($others, 0, min(MCC_STRING_TOP, max(0, count($others) - 2))), fn (array $u): bool => isset($free[(int)$u['userid']]) && !isset($backed[(int)$u['userid']]) && !resident_held((int)$u['userid'])) : [];
    foreach ($go as $u) {                                // these first, so that none of them is the heir
        gang_remove($g, (int)$u['userid']);
    }
    resident_gang_fold($gang);
    $new = $db->row('SELECT * FROM `gangs` WHERE `gangID` = ?', [$gang]);
    if ($new === null || (int)$new['gangPRESIDENT'] === $boss) {
        string_no('Nobody would take the chair.');
    }
    gang_remove($new, $boss);
    $took = [];
    foreach ([...array_values(array_filter($in, fn (array $u): bool => (int)$u['userid'] === $boss)), ...$go] as $u) {
        $who = (int)$u['userid'];
        $took[] = (string)$u['username'];
        resident_jailed($who, random_int(...MCC_STRING_CELL), string_line('charge', "{$id}/{$who}"));
        resident_club_set($who, ['was' => $gang, 'paid' => 0, 'rest' => $now + MCC_CLUB_AFTER]);
        sway_give($who, $who === $boss ? -20 : -8);
    }
    $db->exec('UPDATE `v4_resident_gangs` SET `members` = (SELECT COUNT(*) FROM `users` WHERE `gang` = ?) WHERE `gang` = ?', [$gang, $gang]);
    if ($boss > 0 && $took) {
        power_note('gang', 'taken', string_line($go ? 'taken_few' : 'taken', (string)$id, ['who' => $took[0], 'gang' => $name, 'n' => count($go)]), ['weight' => 3, 'city' => $city, 'who' => $boss, 'gang' => $gang, 'amount' => count($took)]);
        resident_news('gang', $boss, "is in a cell this morning, and {$name} have somebody else in the chair", $city, 3, 0, $gang);
    }
    return ['phase' => 'watch', 'next' => $now + 86400, 'ends' => $now + 86400, 'st' => ['name' => $name, 'took' => $took]];
}

function string_gang_step(array &$s, int $now): int
{
    return $now >= $s['ends'] ? 0 : $s['ends'];
}

/* ---- the Hall ---- */

/** The government that sits, and the seats behind it, or null. $lock: its row is held. */
function string_government(bool $lock = false): ?array
{
    global $db;
    $g = $lock ? dons_row(turf_week()) : $db->row('SELECT * FROM `v4_hall_gov` WHERE `week` = ? AND `state` < 2 ORDER BY `id` DESC LIMIT 1', [turf_week()]);
    if ($g === null || (int)$g['state'] !== 1) {
        return null;
    }
    $seats = dons_seats($lock);
    return ['row' => $g, 'seats' => $seats, 'in' => array_filter($seats, fn (array $s): bool => dons_with($s, [(string)$g['party'], ...dons_partners($g)]) || $s['who'] === (int)$g['head'])];
}

/** Whether a player heads the government or has a seat behind it. */
function string_player_governs(?array $gov): bool
{
    return $gov !== null && (bool)array_filter($gov['in'], fn (array $s): bool => !$s['resident'] && !cast_named($s['called']));
}

function string_hall_bar(array $args, bool $lock = false): ?string
{
    $gov = string_government($lock);
    return $gov === null ? 'There is no government to bring down. They are still talking.' : (string_player_governs($gov) ? 'A player has a seat in that government. It stands.' : null);
}

function string_hall_title(array $args): string
{
    global $db;
    $g = string_government()['row'] ?? null;
    return 'The government of ' . $db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [(int)($g['head'] ?? 0)], 'nobody in particular') . ' falls';
}

function string_hall_plan(array $args): array
{
    $gov = string_government();
    return [hall_party_names([(string)$gov['row']['party'], ...dons_partners($gov['row'])]) . ' govern now, with ' . count($gov['in']) . ' of ' . count($gov['seats']) . ' Dons behind them.', 'The Dons keep their cities. They talk again within hours, and the same people may well come back.'];
}

function string_hall_go(int $id, array $args, int $now): array
{
    $gov = string_government(true);
    dons_fall($gov['row'], string_line('fall', (string)$id), $gov['seats'], $now);
    return ['phase' => 'watch', 'next' => $now + 3 * 86400, 'ends' => $now + 3 * 86400];
}

function string_hall_step(array &$s, int $now): int
{
    return $now >= $s['ends'] ? 0 : $s['ends'];
}

/** The office in a city when a resident has it, with their trade and temper, as hall_scandal() wants it. */
function string_don(int $city, bool $lock = false): ?array
{
    global $db;
    return $db->row('SELECT `t`.*, `r`.`trade`, `r`.`temper` FROM `v4_hall_terms` AS `t` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `t`.`userid` AND `r`.`state` = 1 WHERE `t`.`city` = ? AND `t`.`week` = ? AND `t`.`ousted` = 0 AND `t`.`closed` = 0' . ($lock ? ' FOR UPDATE' : ''), [$city, turf_week()]);
}

function string_scandal_bar(array $args, bool $lock = false): ?string
{
    $t = string_don($args['city'], $lock);
    if ($t === null) {
        return 'No resident is Don there.';
    }
    if (resident_held((int)$t['userid'])) {
        return 'A player is in the middle of a fight with them.';
    }
    if (string_backed([(int)$t['userid']], $lock)) {
        return 'A player stands behind that Don, and would fall with them.';
    }
    return string_player_governs(string_government($lock)) ? 'It could bring down a government with a player in it.' : null;
}

function string_scandal_title(array $args): string
{
    return 'A scandal in ' . city_name($args['city']);
}

function string_scandal_plan(array $args): array
{
    return [(hall_state()[$args['city']]['don_name'] ?? 'The Don') . ' is out, and a caretaker minds the office until Monday.', 'If the government needed that seat, it falls with it.'];
}

function string_scandal_go(int $id, array $args, int $now): array
{
    global $db;
    $t = string_don($args['city'], true);
    $u = $db->row('SELECT * FROM `users` WHERE `userid` = ?', [(int)$t['userid']]);
    if (hall_scandal($t, $u, $now, false) !== 'out') {
        string_no('Nothing came of it.');
    }
    return ['phase' => 'watch', 'next' => $now + 86400, 'ends' => $now + 86400, 'st' => ['took' => [(string)$u['username']]]];
}

function string_scandal_step(array &$s, int $now): int
{
    return $now >= $s['ends'] ? 0 : $s['ends'];
}

/* ---- trade, a robbery and the police ---- */

/** Trade in a city is to be looked at again at the next step of BigMoney.php. */
function string_pulse_again(int ...$cities): void
{
    global $db;
    if ($cities) {
        $db->exec('UPDATE `v4_big_pulse` SET `at` = 0 WHERE `city` IN (' . implode(', ', $cities) . ')');
    }
}

function string_trade_bar(array $args, bool $lock = false): ?string
{
    return big_shut() ? 'Big money is shut at the switchboard.' : ((big_towns()[$args['city']] ?? 0) < 1 ? 'Residents have no company there.' : null);
}

function string_trade_title(array $args): string
{
    return MCC_STRING_STRENGTHS['trade'][$args['strength']] . ' in ' . city_name($args['city']);
}

function string_trade_plan(array $args): array
{
    return [number_format(big_towns()[$args['city']] ?? 0) . ' companies of residents trade there. Players\' own are left out of it.'];
}

function string_trade_go(int $id, array $args, int $now): array
{
    string_pulse_again($args['city']);
    return ['next' => $now + MCC_STRING_TRADE[0], 'ends' => $now + MCC_STRING_TRADE[0]];
}

function string_trade_step(array &$s, int $now): int
{
    return $now >= $s['ends'] ? 0 : $s['ends'];
}

function string_trade_stop(array $s, int $now): string
{
    return 'stopped';
}

function string_trade_over(array $s): void
{
    string_pulse_again($s['city']);
}

function string_robbery_bar(array $args, bool $lock = false): ?string
{
    global $db;
    if (big_shut()) {
        return 'Big money is shut at the switchboard.';
    }
    $f = $lock ? big_firm($args['b']) : firm_get($args['b']);
    if ($f === null || $f['npc'] !== 1 || $f['state'] !== 'open' || !empty($f['st']['down'])) {
        return 'Pick a company of residents that is open.';
    }
    if (!string_firm_free($f['id'], $lock)) {
        return 'A player works there, or is owed a wage.';
    }
    $g = string_gang($args['a']);
    if ($g === null || (int)$g['members'] < 4) {
        return 'Pick a gang of residents with four people in it at least.';
    }
    $cover = (int)$db->value('SELECT `gang` FROM `v4_big_covers` WHERE `firm` = ?', [$f['id']], 0);
    if ($cover === $args['a']) {
        return 'That company pays them. They would be robbing themselves.';
    }
    if (string_players_in([$args['a'], $cover], $lock)) {
        return $cover > 0 ? 'There is a player in that gang, or in the one the company pays.' : 'There is a player in that gang.';
    }
    if ($db->value("SELECT 1 FROM `v4_big_jobs` WHERE `state` = 'plan' AND `kind` = 'till' AND `target` = ? LIMIT 1", [$f['id']]) !== null) {
        return 'Somebody has plans for that till already.';      // but a gang may have two jobs in hand: nearly every one of them has one as it is
    }
    return big_leader($args['a'], (int)$f['owner']) === null ? 'Nobody in that gang is on their feet to lead it.' : null;
}

function string_robbery_title(array $args): string
{
    global $db;
    return string_gang_name($args['a']) . ' mean to rob ' . big_name((string)$db->value('SELECT `name` FROM `v4_firms` WHERE `id` = ?', [$args['b']], 'a company'));
}

function string_robbery_plan(array $args): array
{
    $f = firm_get($args['b']);
    return ['There is ' . money_formatter($f['till']) . ' in the till, and ' . money_formatter(max(0, $f['till'] - big_floor($f))) . ' of it is more than the wages, the rent and the goods want.', 'They will try, in two to six hours. Whether they manage it is down to them. Players will hear of it and may take a side.'];
}

function string_robbery_go(int $id, array $args, int $now): array
{
    $f = big_firm($args['b']);
    $g = string_gang($args['a']);
    $due = $now + random_int(...MCC_STRING_ROB);
    $job = big_job_put('till', $f['city'], $g, $f['id'], (string)$f['name'], (int)big_leader($args['a'], (int)$f['owner'])['userid'], $due);
    return ['phase' => 'plan', 'next' => $due + 60, 'ends' => $due + 2 * 86400, 'st' => ['job' => $job]];
}

function string_robbery_step(array &$s, int $now): int
{
    global $db;
    if ($s['phase'] === 'plan') {
        $j = $db->row('SELECT `state`, `took` FROM `v4_big_jobs` WHERE `id` = ?', [(int)$s['st']['job']]);
        if ($j !== null && $j['state'] === 'plan') {
            if ($now < $s['ends']) {
                return $now + 600;
            }
            $db->transaction(fn () => big_job_close(['id' => (int)$s['st']['job']], 'off', 0, true));         // two days late: nobody is coming
            return 0;
        }
        $s['st'] = ['won' => (string)($j['state'] ?? 'off'), 'money' => (int)($j['took'] ?? 0)] + $s['st'];
        $s['phase'] = 'watch';
        $s['ends'] = $now + 43200;
    }
    return $now >= $s['ends'] ? 0 : $s['ends'];
}

function string_robbery_stop(array $s, int $now): string
{
    global $db;
    if ($db->value("SELECT 1 FROM `v4_big_jobs` WHERE `id` = ? AND `state` = 'plan' FOR UPDATE", [(int)$s['st']['job']]) !== null) {
        big_job_close(['id' => (int)$s['st']['job']], 'off', 0, true);          // whoever took a side has back what it cost
    }
    return 'stopped';
}

function string_crack_bar(array $args, bool $lock = false): ?string
{
    global $db;
    if (big_shut()) {
        return 'Big money is shut at the switchboard.';
    }
    if (big_cracked($args['city'])) {
        return 'They are there already.';
    }
    return $db->value('SELECT 1 FROM `v4_big_covers` AS `c` INNER JOIN `v4_resident_gangs` AS `x` ON `x`.`gang` = `c`.`gang` WHERE `c`.`city` = ? AND NOT EXISTS (SELECT 1 FROM `users` AS `u` WHERE `u`.`gang` = `c`.`gang` AND `u`.`user_level` <> 0) LIMIT 1', [$args['city']]) === null
        ? 'No gang of residents alone takes envelopes there, so there is nobody to call on.' : null;
}

function string_crack_title(array $args): string
{
    return 'The police go round ' . city_name($args['city']);
}

function string_crack_plan(array $args): array
{
    return ['Up to three gangs are fined a fifth of what is theirs, and one of their people goes to a cell. A gang with a player in it is left out.'];
}

function string_crack_go(int $id, array $args, int $now): array
{
    $did = [];
    if (!big_crackdown($args['city'], true, $did)) {
        string_no('They went round, and nobody was in.');
    }
    return ['next' => $now + MCC_BIG_CRACK, 'ends' => $now + MCC_BIG_CRACK, 'st' => $did];
}

function string_crack_step(array &$s, int $now): int
{
    return $now >= $s['ends'] ? 0 : $s['ends'];
}

function string_crack_stop(array $s, int $now): string
{
    global $db;
    $db->exec('UPDATE `v4_big_pulse` SET `crack` = LEAST(`crack`, ?), `at` = 0 WHERE `city` = ?', [$now, $s['city']]);
    return 'stopped';
}

/* ---- companies, a few at a time ---- */

/**
 * Good or bad days for the companies of theirs in a city, once a day for each and a few at a time, for the day that is on. The string remembers how far it has got, and with each company, so
 * that none has the day twice. One with a player at a post is left out when the days are bad, and one with next to nothing in the till gets half of it. Whether there was anything to do.
 */
function string_feed(array &$s, int $city, int $percent, int $now): bool
{
    global $db;
    $today = firm_today($now);
    [$day, $upto] = $s['st']['fed'][$city] ?? [0, 0];
    if ($percent === 0 || ($day >= $today && $upto < 0)) {
        return false;
    }
    $upto = $day < $today ? 0 : $upto;
    $next = array_map('intval', array_column($db->all("SELECT `id` FROM `v4_firms` WHERE `npc` = 1 AND `state` = 'open' AND `city` = ? AND `id` > ? ORDER BY `id` LIMIT 5", [$city, $upto]), 'id'));
    foreach ($next as $id) {                             // each by itself: one that somebody holds has an ordinary day, and the rest do not wait for it
        $s['st']['fed'][$city] = [$today, $id];
        big_try(function () use ($s, $id, $percent): void {
            $f = big_firm($id);
            if ($f === null || ($percent < 0 && !string_firm_free($id, true))) {
                return;
            }
            $p = $percent < 0 && $f['till'] < big_floor($f) ? intdiv($percent, 2) : $percent;
            $f['st']['boost'][] = [$p, 1];
            firm_save($f);
            string_keep($s);
        }, fn () => null);
    }
    $s['st']['fed'][$city] = [$today, count($next) < 5 ? -1 : end($next)];
    return true;
}
