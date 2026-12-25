<?php
declare(strict_types=1);

/**
 * LMCodes: residents who rent players' houses, when no player has.
 *
 * A house that has been on the board for MCC_LODGE_WAIT with nobody in it is asked after by two or three residents: one careful, one ordinary, one loud.
 * The careful one pays least and is never late; the loud one pays most, is late now and then, and sometimes goes without paying. The owner picks one,
 * or waits for others. Now and then something comes up (engine/residents/lodgers.php).
 *
 * PLAYERS COME FIRST. The house stays on the board, and a player who signs for it has it at once: the resident goes the same minute. So they do when the owner sells it,
 * moves in or asks them to. Nothing here is a lease: `tenant` in v4_deeds is only ever a player, so the will bar and the rooms are not touched.
 *
 * MONEY is new money, so there is little of it. The best offer is under the least that the board takes from a player (MCC_RENT_LOW) and under what the bank asks
 * for the same house, and from all their houses together nobody is paid more than MCC_LODGE_CAP percent of an ordinary day at their level. tools/dev/income.php has that line.
 * The city keeps its part as it does of any rent.
 *
 * One row of v4_lodgings for each house. Locks: the owner, the deed (deed_change()), the lodging, the resident.
 */
const MCC_LODGE_CAP = 2;                   // percent of an ordinary day, all houses together, before the city's part
const MCC_LODGE_RATE = 30;                 // ten thousandths of the price a day, of which they offer...
const MCC_LODGE_OFFER = ['safe' => 55, 'steady' => 68, 'loud' => 88];      // ...so much, percent
const MCC_LODGE_LATE = ['safe' => 0, 'steady' => 6, 'loud' => 18];         // percent, that a day's rent does not come
const MCC_LODGE_STILL = 35;                // ...and that it does not come the day after either
const MCC_LODGE_FLIT = 3;                  // days owing, and they are gone
const MCC_LODGE_DAYS = ['safe' => [10, 14], 'steady' => [7, 14], 'loud' => [5, 10]];
const MCC_LODGE_LONGEST = 30;              // days, however often they are asked to stay
const MCC_LODGE_WAIT = 8 * 3600;           // on the board before a resident asks
const MCC_LODGE_ASKS = 3 * 86400;          // and others come after this
const MCC_LODGE_MATTER = 14;               // percent a day, that something comes up
const MCC_LODGE_ANSWER = 2 * 86400;        // to answer it
const MCC_LODGE_LEAST = 5;                 // dollars a day. Nobody asks for less
const MCC_LODGE_AWAY = 14 * 86400;         // an owner not seen for this long is not asked

function lodger_words(string $of): array
{
    return once('lodger_words', fn (): array => require dirname(__DIR__) . '/residents/lodgers.php')[$of];
}

function lodger_kind(string $habit): string
{
    return lodger_words('habits')[$habit][0] ?? 'steady';
}

/** The most residents pay somebody of this level in a day. */
function lodger_cap(int $level): int
{
    return (int)(ordinary_day($level) * MCC_LODGE_CAP / 100);
}

/** What they offer for a house of this price when there is $room left under the cap: kind => dollars a day, or [] if it is not worth asking. */
function lodger_offers(int $price, int $room): array
{
    $base = min(intdiv($price * MCC_LODGE_RATE, 10000), intdiv($room * 100, 90));
    $out = array_map(fn (int $p): int => intdiv($base * $p, 100), MCC_LODGE_OFFER);
    return min($out) >= MCC_LODGE_LEAST ? $out : [];
}

/** What is left under the cap for an owner, not counting one of their houses. */
function lodger_room(int $owner, int $level, int $but = 0): int
{
    global $db;
    return max(0, lodger_cap($level) - (int)$db->value('SELECT COALESCE(SUM(`rent`), 0) FROM `v4_lodgings` WHERE `owner` = ? AND `deed` <> ? AND `resident` IS NOT NULL', [$owner, $but]));
}

/** One house's row, held. The caller holds the deed. */
function lodging_lock(int $deed): ?array
{
    global $db;
    $l = $db->row('SELECT * FROM `v4_lodgings` WHERE `deed` = ? FOR UPDATE', [$deed]);
    return $l === null ? null : lodging_read($l);
}

function lodging_read(array $l): array
{
    foreach (['deed', 'owner', 'since', 'asked', 'rent', 'began', 'paid', 'ends', 'owes', 'calm', 'matter_at', 'earned', 'last'] as $k) {
        $l[$k] = (int)$l[$k];
    }
    $l['resident'] = $l['resident'] === null ? null : (int)$l['resident'];
    $l['asks'] = $l['asks'] !== '' ? (json_decode($l['asks'], true) ?: []) : [];
    return $l;
}

/** For the page: every house of an owner's that has a row, by deed, with 'name' and 'trade' of whoever lives there and of those who asked. Two reads. */
function lodgings_of(int $owner): array
{
    global $db;
    $out = [];
    $ids = [];
    foreach ($db->all('SELECT * FROM `v4_lodgings` WHERE `owner` = ?', [$owner]) as $l) {
        $l = lodging_read($l);
        $out[$l['deed']] = $l;
        $ids = array_merge($ids, $l['resident'] !== null ? [$l['resident']] : array_column($l['asks'], 'r'));
    }
    if (!$ids) {
        return $out;
    }
    $who = [];
    foreach ($db->all('SELECT `u`.`userid`, `u`.`username`, `r`.`trade`, (SELECT 1 FROM `v4_lodgings` AS `o` WHERE `o`.`resident` = `u`.`userid`) AS `lodged` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid`
        WHERE `r`.`state` = 1 AND `r`.`userid` IN (' . implode(',', array_fill(0, count($ids), '?')) . ')', $ids) as $u) {
        $who[(int)$u['userid']] = ['name' => (string)$u['username'], 'trade' => resident_words()['trades'][$u['trade']][0] ?? '', 'lodged' => $u['lodged'] !== null];
    }
    foreach ($out as &$l) {
        $l['who'] = $l['resident'] !== null ? ($who[$l['resident']] ?? null) : null;
        $asks = [];
        foreach ($l['asks'] as $a) {
            if (isset($who[$a['r']]) && !$who[$a['r']]['lodged']) {          // they may have found somewhere, or left the city
                $asks[] = $a + ['who' => $who[$a['r']]];
            }
        }
        $l['asks'] = $asks;
    }
    return $out;
}

/** Let a house to one of the residents who asked. $rent is what the page said. */
function lodger_take(int $userid, int $id, int $resident, int $rent, ?int $now = null): ?string
{
    global $db;
    $now ??= time();
    return deed_change($id, $userid, function (array $d) use ($db, $userid, $resident, $rent, $now): ?string {
        if ($d['owner'] !== $userid) {
            return 'That is not your house.';
        }
        if ($d['tenant'] !== null || !$d['listed']) {
            return 'It is not to let any more.';
        }
        $l = lodging_lock($d['id']);
        if ($l === null || $l['resident'] !== null) {
            return $l === null ? 'Nobody has asked.' : 'Somebody lives there already.';
        }
        $ask = array_values(array_filter($l['asks'], fn (array $a): bool => $a['r'] === $resident && $a['p'] === $rent))[0] ?? null;
        $gone = 'They have found somewhere else.';
        if ($ask === null) {
            return $gone;
        }
        if ((int)$db->value('SELECT `state` FROM `v4_residents` WHERE `userid` = ? FOR UPDATE', [$resident], 0) !== 1 || $db->value('SELECT 1 FROM `v4_lodgings` WHERE `resident` = ? FOR UPDATE', [$resident]) !== null) {
            return $gone;
        }
        $level = (int)$db->value('SELECT `level` FROM `users` WHERE `userid` = ?', [$userid]);
        if ($rent > lodger_room($userid, $level, $d['id'])) {
            return 'At your level residents pay you ' . money_formatter(lodger_cap($level)) . ' a day at the most, all your houses together. This would be over it.';
        }
        $db->exec("UPDATE `v4_lodgings` SET `resident` = ?, `habit` = ?, `rent` = ?, `began` = ?, `paid` = ?, `ends` = ?, `owes` = 0, `calm` = 0, `matter` = '', `matter_at` = 0, `matters` = '', `asks` = '', `asked` = 0, `earned` = 0 WHERE `deed` = ?",
            [$resident, $ask['h'], $rent, $now, $now + 86400, $now + $ask['d'] * 86400, $d['id']]);
        lodger_pays($d, $rent);
        return null;
    });
}

/** Rent from a resident to the owner, less the city's part. The caller holds the rows. */
function lodger_pays(array $d, int $sum): void
{
    global $db;
    deed_pay_owner($d, $sum);
    $db->exec('UPDATE `v4_lodgings` SET `earned` = `earned` + ? WHERE `deed` = ?', [$sum - intdiv($sum * MCC_RENT_TAX, 100), $d['id']]);
    resident_book('rent', $sum);
}

/** What a resident is called where the owner reads it: with the mark, so that nobody takes them for a player. HTML. */
function lodger_name(int $resident): string
{
    global $db;
    return "<a href='viewuser.php?u={$resident}'>" . e((string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$resident], 'Somebody')) . '</a>';
}

/**
 * They go. The caller holds the deed and its owner (deed_change()). $why: over, flit, player (one has signed for it), out (asked to), chose (from a matter), sold, home, gone.
 * What they owe is paid at the door, unless they went in the night or have left the city.
 */
function lodger_out(array $d, string $why, ?int $now = null): bool
{
    global $db;
    $now ??= time();
    $l = lodging_lock($d['id']);
    if ($l === null) {
        return false;
    }
    if ($l['resident'] !== null) {
        $house = 'the ' . e(deed_name($d['will']));
        $who = lodger_name($l['resident']);
        $owner = $l['owner'] === $d['owner'];                               // a house can change hands with somebody in it
        if ($l['owes'] > 0 && $owner && !in_array($why, ['flit', 'gone'], true)) {
            lodger_pays($d, $l['owes']);
        }
        $say = match ($why) {
            'over', 'chose' => "{$who} has moved out of {$house}. The key is under the mat.",
            'flit' => "{$who} went from {$house} in the night, owing you " . money_formatter($l['owes']) . '.',
            'player' => "{$who} has moved out of {$house} to make room.",
            'gone' => "{$who} has left the city, and {$house} is empty.",
            default => '',
        };
        $say !== '' && $owner && event_add($d['owner'], $say . " <a href='deeds.php'>Your deeds</a>");
        if ($owner && $why !== 'gone' && $db->value('SELECT 1 FROM `v4_residents` WHERE `userid` = ?', [$l['resident']]) !== null) {
            in_array($why, ['out', 'sold', 'home'], true) ? resident_bond($l['resident'], $d['owner'], -1, 'evicted') : resident_bond($l['resident'], $d['owner'], $why === 'over' ? 1 : 0, 'lodged');
        }
    }
    if ($why === 'sold') {
        return $db->exec('DELETE FROM `v4_lodgings` WHERE `deed` = ?', [$d['id']]) === 1;
    }
    $db->exec("UPDATE `v4_lodgings` SET `resident` = NULL, `habit` = '', `rent` = 0, `owes` = 0, `matter` = '', `asks` = '', `asked` = 0, `since` = ?, `last` = ?, `last_habit` = ? WHERE `deed` = ?",
        [$d['listed'] && $d['tenant'] === null && !in_array($why, ['player', 'home'], true) ? $now : 0, $why === 'over' ? (int)$l['resident'] : 0, $why === 'over' ? $l['habit'] : '', $d['id']]);
    return true;
}

/** Ask them to go. They do, the same day. */
function lodger_ask_out(int $userid, int $id): ?string
{
    return deed_change($id, $userid, function (array $d) use ($userid): ?string {
        if ($d['owner'] !== $userid) {
            return 'That is not your house.';
        }
        $l = lodging_lock($d['id']);
        if ($l === null || $l['resident'] === null) {
            return 'Nobody lives there.';
        }
        lodger_out($d, 'out');
        return null;
    });
}

/**
 * Answer what has come up. $matter is the one the page showed, so an answer sent twice is taken once. $said is what happened.
 */
function lodger_settle(int $userid, int $id, string $matter, int $pick, ?string &$said = null): ?string
{
    return deed_change($id, $userid, function (array $d) use ($userid, $matter, $pick, &$said): ?string {
        $l = $d['owner'] === $userid ? lodging_lock($d['id']) : null;
        if ($l === null || $l['resident'] === null || $l['matter'] === '' || $l['matter'] !== $matter) {
            return 'That has been seen to.';
        }
        $choice = lodger_words('matters')[$matter][3][$pick] ?? null;
        if ($choice === null) {
            return 'That was not one of the choices.';
        }
        if ($choice[1] > 0 && !wallet_take($userid, 'money', $choice[1] * $l['rent'])) {
            return 'You have not got ' . money_formatter($choice[1] * $l['rent']) . ' on you.';
        }
        lodger_comes($d, $l, $choice[2]);
        $said = strtr($choice[3], ['{n}' => guest_short(resident_plain(html_entity_decode(strip_tags(lodger_name($l['resident'])), ENT_QUOTES, 'ISO-8859-1')))]);
        return null;
    });
}

/** What an answer comes to. The caller holds the rows. */
function lodger_comes(array $d, array $l, string $fx): void
{
    global $db;
    $ends = $l['ends'];
    foreach (preg_split('/\s+/', $fx, -1, PREG_SPLIT_NO_EMPTY) as $f) {
        if (preg_match('/^bond([+-]\d+)$/', $f, $m)) {
            resident_bond($l['resident'], $d['owner'], (int)$m[1], 'lodged');
        } elseif (preg_match('/^stay\+(\d+)$/', $f, $m)) {
            $ends = max($ends, min($l['began'] + MCC_LODGE_LONGEST * 86400, $ends + (int)$m[1] * 86400));
        }
    }
    $words = explode(' ', $fx);
    $db->exec("UPDATE `v4_lodgings` SET `ends` = ?, `calm` = ?, `matter` = '', `owes` = `owes` + ? * `rent` WHERE `deed` = ?", [$ends, in_array('calm', $words, true) ? 1 : $l['calm'], in_array('late', $words, true) ? 1 : 0, $d['id']]);
    if (in_array('late', $words, true)) {                                    // the next day's rent is put off by one, and comes with a later one
        $db->exec('UPDATE `v4_lodgings` SET `paid` = `paid` + 86400 WHERE `deed` = ?', [$d['id']]);
    }
    in_array('leave', $words, true) && lodger_out($d, 'chose');
}

/** What an answer means, for its button. Plain text. */
function lodger_means(array $choice, int $rent): string
{
    $out = $choice[1] > 0 ? ['costs ' . html_entity_decode(money_formatter($choice[1] * $rent), ENT_QUOTES, 'ISO-8859-1')] : [];
    foreach (preg_split('/\s+/', $choice[2], -1, PREG_SPLIT_NO_EMPTY) as $f) {
        $out[] = match (true) {
            str_starts_with($f, 'stay+') => 'up to ' . substr($f, 5) . ' days more',
            str_starts_with($f, 'bond+') => 'they will like that',
            str_starts_with($f, 'bond-') => 'they will not like that',
            $f === 'calm' => 'no more late rent',
            $f === 'late' => 'a day\'s rent comes late',
            default => 'they go',
        };
    }
    return $out ? ucfirst(implode(', ', $out)) . '.' : 'Costs nothing.';
}

/** The house has gone on the board, or come off it. The caller holds the deed. Whoever lives there stays until their time is up. */
function lodger_board(int $deed, bool $on): void
{
    global $db;
    $db->exec("UPDATE `v4_lodgings` SET `asks` = '', `asked` = 0, `since` = ? WHERE `deed` = ? AND `resident` IS NULL", [$on ? time() : 0, $deed]);
}

/**
 * The hourly job: rent, whatever comes up, whoever's time is over, and new names for empty houses. Safe to run twice at once: a day is paid under the deed's lock.
 * $dice(1, 100) decides what is left to chance.
 */
function lodgers_tick(?int $now = null, ?callable $dice = null): int
{
    global $db;
    $now ??= time();
    $dice ??= random_int(...);
    $n = 0;
    // houses that are no more, or have a player in them or another owner
    foreach ($db->all('SELECT `l`.`deed`, `l`.`resident`, `d`.`id`, `d`.`owner` FROM `v4_lodgings` AS `l` LEFT JOIN `v4_deeds` AS `d` ON `d`.`id` = `l`.`deed` WHERE `d`.`id` IS NULL OR `d`.`owner` <> `l`.`owner` LIMIT 200') as $l) {
        if ($l['resident'] !== null && $l['id'] === null) {
            $owner = (int)$db->value('SELECT `owner` FROM `v4_lodgings` WHERE `deed` = ?', [$l['deed']], 0);
            $db->value('SELECT 1 FROM `users` WHERE `userid` = ?', [$owner]) !== null && event_add($owner, lodger_name((int)$l['resident']) . " has had to find somewhere else: the house is not yours any more. <a href='deeds.php'>Your deeds</a>");
        }
        $db->exec('DELETE FROM `v4_lodgings` WHERE `deed` = ?', [$l['deed']]);
    }
    $due = $db->all('SELECT `l`.`deed` FROM `v4_lodgings` AS `l` LEFT JOIN `v4_residents` AS `r` ON `r`.`userid` = `l`.`resident` AND `r`.`state` = 1 INNER JOIN `v4_deeds` AS `d` ON `d`.`id` = `l`.`deed`
        WHERE `l`.`resident` IS NOT NULL AND (`l`.`paid` <= ? OR `l`.`ends` <= ? OR (`l`.`matter` <> \'\' AND `l`.`matter_at` <= ?) OR `r`.`userid` IS NULL OR `d`.`tenant` IS NOT NULL) ORDER BY `l`.`deed`', [$now, $now, $now - MCC_LODGE_ANSWER]);
    foreach (array_column($due, 'deed') as $deed) {
        $n += deed_change((int)$deed, 0, fn (array $d): ?string => lodger_day($d, $now, $dice)) === null ? 1 : 0;
    }
    // houses on the board, and who asks after them
    foreach ($db->all('SELECT `d`.`id`, `d`.`owner` FROM `v4_deeds` AS `d` LEFT JOIN `v4_lodgings` AS `l` ON `l`.`deed` = `d`.`id` WHERE `d`.`listed` = 1 AND `d`.`tenant` IS NULL AND `d`.`owner` > 0 AND `l`.`deed` IS NULL ORDER BY `d`.`id` LIMIT 200') as $d) {
        $db->exec('INSERT IGNORE INTO `v4_lodgings` (`deed`, `owner`, `since`) VALUES (?, ?, ?)', [$d['id'], $d['owner'], $now]);
    }
    $db->exec('UPDATE `v4_lodgings` AS `l` INNER JOIN `v4_deeds` AS `d` ON `d`.`id` = `l`.`deed` SET `l`.`since` = ? WHERE `l`.`since` = 0 AND `l`.`resident` IS NULL AND `d`.`listed` = 1 AND `d`.`tenant` IS NULL', [$now]);
    foreach ($db->all('SELECT `l`.*, `d`.`will`, `u`.`level` FROM `v4_lodgings` AS `l` INNER JOIN `v4_deeds` AS `d` ON `d`.`id` = `l`.`deed` INNER JOIN `users` AS `u` ON `u`.`userid` = `l`.`owner`
        WHERE `l`.`resident` IS NULL AND `d`.`listed` = 1 AND `d`.`tenant` IS NULL AND `l`.`since` > 0 AND `l`.`since` <= ? AND `l`.`asked` <= ? AND `u`.`laston` > ? ORDER BY `l`.`asked`, `l`.`deed` LIMIT 40', [$now - MCC_LODGE_WAIT, $now - MCC_LODGE_ASKS, $now - MCC_LODGE_AWAY]) as $l) {
        $n += lodger_call($l, $now, $dice);
    }
    return $n;
}

/** A day, or several, of somebody living in a house. Called with the deed held. */
function lodger_day(array $d, int $now, callable $dice): ?string
{
    global $db;
    $l = lodging_lock($d['id']);
    if ($l === null || $l['resident'] === null) {
        return 'Nobody.';
    }
    if ($d['tenant'] !== null || $l['owner'] !== $d['owner']) {
        lodger_out($d, 'player', $now);
        return null;
    }
    if ((int)$db->value('SELECT `state` FROM `v4_residents` WHERE `userid` = ?', [$l['resident']], 0) !== 1) {
        lodger_out($d, 'gone', $now);
        return null;
    }
    $kind = lodger_kind($l['habit']);
    $house = e(deed_name($d['will']));
    while ($l['paid'] <= $now && $l['paid'] < $l['ends']) {
        $late = $l['calm'] ? 0 : MCC_LODGE_LATE[$kind];
        if ($late > 0 && $dice(1, 100) <= ($l['owes'] > 0 ? MCC_LODGE_STILL : $late)) {
            $l['owes'] === 0 && event_add($d['owner'], lodger_name($l['resident']) . " did not have the rent for the {$house} today. They say tomorrow. <a href='deeds.php'>Your deeds</a>");
            $l['owes'] += $l['rent'];
        } else {
            lodger_pays($d, $l['rent'] + $l['owes']);
            $l['owes'] = 0;
        }
        $l['paid'] += 86400;
        if ($l['matter'] === '' && $l['ends'] - $l['paid'] >= 2 * 86400 && substr_count($l['matters'], ' ') < 2 && $dice(1, 100) <= MCC_LODGE_MATTER) {
            $new = array_keys(array_filter(lodger_words('matters'), fn (array $m, string $k): bool => in_array($kind, $m[0], true) && !str_contains(" {$l['matters']}", " {$k} "), ARRAY_FILTER_USE_BOTH));
            if ($new) {
                $l['matter'] = $new[$dice(1, count($new)) - 1];
                $l['matter_at'] = $now;
                $l['matters'] .= $l['matter'] . ' ';
                event_add($d['owner'], lodger_name($l['resident']) . " would like a word about the {$house}: " . lcfirst(e(lodger_words('matters')[$l['matter']][1])) . ". <a href='deeds.php'>Your deeds</a>");
            }
        }
    }
    $db->exec('UPDATE `v4_lodgings` SET `owes` = ?, `paid` = ?, `matter` = ?, `matter_at` = ?, `matters` = ? WHERE `deed` = ?', [$l['owes'], $l['paid'], $l['matter'], $l['matter_at'], $l['matters'], $d['id']]);
    if ($l['owes'] >= MCC_LODGE_FLIT * $l['rent']) {
        lodger_out($d, 'flit', $now);
    } elseif ($l['ends'] <= $now) {
        lodger_out($d, 'over', $now);
    } elseif ($l['matter'] !== '' && $l['matter_at'] <= $now - MCC_LODGE_ANSWER) {
        lodger_comes($d, $l, end(lodger_words('matters')[$l['matter']][3])[2]);
    }
    return null;
}

/** Two or three residents ask after an empty house. One if done, 0 if it was not worth asking or somebody else was quicker. */
function lodger_call(array $l, int $now, callable $dice): int
{
    global $db;
    $owner = (int)$l['owner'];
    $offers = lodger_offers(deed_houses()[(int)$l['will']]['price'] ?? 0, lodger_room($owner, (int)$l['level'], (int)$l['deed']));
    $asks = [];
    if ($offers) {
        $free = "`r`.`state` = 1 AND NOT EXISTS (SELECT 1 FROM `v4_lodgings` AS `o` WHERE `o`.`resident` = `r`.`userid`) AND COALESCE((SELECT `standing` FROM `v4_resident_bonds` WHERE `resident` = `r`.`userid` AND `userid` = ?), 0) >= -2";
        $most = (int)$db->value('SELECT MAX(`userid`) FROM `v4_residents` WHERE `state` = 1', [], 0);
        $from = (int)($most * $dice(1, 100) / 100);                         // start somewhere in the list, and go round
        $ids = array_map('intval', array_column($db->all("(SELECT `r`.`userid`, 0 AS `round` FROM `v4_residents` AS `r` WHERE {$free} AND `r`.`userid` >= ? ORDER BY `r`.`userid` LIMIT 6) UNION ALL (SELECT `r`.`userid`, 1 FROM `v4_residents` AS `r` WHERE {$free} AND `r`.`userid` < ? ORDER BY `r`.`userid` LIMIT 6) ORDER BY `round`, `userid` LIMIT 6", [$owner, $from, $owner, $from]), 'userid'));
        $back = $l['last'] > 0 && $db->value("SELECT 1 FROM `v4_residents` AS `r` WHERE `r`.`userid` = ? AND {$free}", [(int)$l['last'], $owner]) !== null ? (int)$l['last'] : 0;
        $ids = array_values(array_diff($ids, [$back]));
        $kinds = array_keys($offers);
        if ($dice(1, 100) <= 40) {
            unset($kinds[$dice(1, 3) - 1]);                                 // only two this time
        }
        foreach ($kinds as $kind) {
            $again = $back > 0 && lodger_kind((string)$l['last_habit']) === $kind;
            $who = $again ? $back : array_shift($ids);
            if ($who === null) {
                continue;
            }
            $habits = array_keys(array_filter(lodger_words('habits'), fn (array $h): bool => $h[0] === $kind));
            [$least, $longest] = MCC_LODGE_DAYS[$kind];
            $asks[] = ['r' => $who, 'h' => $again ? (string)$l['last_habit'] : $habits[$dice(1, count($habits)) - 1], 'p' => $offers[$kind], 'd' => $dice($least, $longest), 'b' => $again ? 1 : 0];
        }
    }
    $done = $db->exec('UPDATE `v4_lodgings` SET `asks` = ?, `asked` = ? WHERE `deed` = ? AND `resident` IS NULL AND `asked` = ?', [$asks ? json_encode($asks, JSON_THROW_ON_ERROR) : '', $now, (int)$l['deed'], (int)$l['asked']]) === 1;
    if ($done && $asks && (int)$l['asked'] === 0) {
        event_add($owner, (count($asks) > 1 ? ['', '', 'Two', 'Three'][count($asks)] . ' residents have' : 'A resident has') . ' asked about the ' . e(deed_name((int)$l['will'])) . ". <a href='deeds.php'>Read what is said of them</a>");
    }
    return $done && $asks ? 1 : 0;
}
