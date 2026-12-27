<?php
declare(strict_types=1);

/**
 * LMCodes: what Old Man Harrow does with the money. He may also let it be.
 *
 *   gang    into the kitty of a gang of residents: rent, lawyers, and chairs when there is enough. Never the vault of the gang, which players can be paid from
 *   firm    a company of residents that is behind with the rent or low in the till: what is owing is paid, and a float is left, which goes on rent and stock and residents' wages like the rest of the till.
 *           If a player comes to work there afterwards they have the wage of the post, as they would have had it from any till: not a dollar more for it
 *   rise    into what a resident with drive has put by. They open a company with it, or live well, or both
 *
 * NONE OF IT REACHES A PLAYER. All three are the places his own share came from (Harrow.php). A gang or a company with a player in it is refused, and asked again under its lock; and so is anybody who owns a company
 * with a player in it, whose savings may have to pay that player one day. The fifty richest are refused as well: the money goes round, it does not go up.
 *
 * HOW MUCH. MCC_HARROW_DAY percent of the vault in a day, MCC_HARROW_ONCE percent of it in one go, and whatever is sensible for whoever gets it: days of rent, part of an opening price, days of work. The same one again
 * after a rest. harrow_out() has the last word: one statement, which takes the money only if it is there and the day allows it, and it is the last lock of the transaction.
 *
 * Locks: the company, the people, the gang, v4_harrow_payers, a plot (HarrowPlots.php), v4_harrow.
 */
const MCC_HARROW_DAY = 20;                 // percent of the vault that goes out in a day at most
const MCC_HARROW_ONCE = ['gang' => 5, 'firm' => 8, 'rise' => 6];      // ...and at once
const MCC_HARROW_AGAIN = ['gang' => 3, 'firm' => 7, 'rise' => 4];     // days before the same one can have more
const MCC_HARROW_SPEND_LEAST = 1000;
const MCC_HARROW_GANG_DAYS = [10, 30];     // so many days of rent for a gang at once, and none for one that has so many in the kitty
const MCC_HARROW_FIRM_PART = 25;           // percent of the opening price of a company
const MCC_HARROW_RISE_DAYS = 5;            // days of ordinary work (ordinary_day())
const MCC_HARROW_RICH = [50, 5];           // the fifty richest are rich enough, or one in five where there are few with money at all
const MCC_HARROW_THANKS = ['gang' => 30, 'firm' => 25, 'rise' => 35]; // the favour (harrow_favour()). It is gone in a fortnight or so
const MCC_HARROW_TALK = ['gang' => 3, 'firm' => -4, 'rise' => 3];     // the heat of it: neighbours count other people's money, and like a shop to stay open
const MCC_HARROW_SPEND_MENU = 20;
const MCC_HARROW_SPEND_WHO = ['gang' => 'gang', 'firm' => 'firm', 'rise' => 'who'];     // the column of v4_harrow_log that says who had it

/** Money out of the vault: all of it or none. One statement, so of two at once the second is measured against what the first has left. In the caller's transaction, after everything else it locks. $part: percent of the vault that may be gone today when this is. */
function harrow_out(int $money, int $now, int $part = MCC_HARROW_DAY): bool
{
    global $db;
    if ($money <= 0) {
        return false;
    }
    $day = harrow_today($now);
    // `day` is read before it is written: it stands last. What went out today is added back, so that the limit is a part of the vault as it stood
    return $db->exec('UPDATE `v4_harrow` SET `day_spent` = IF(`day` = ?, `day_spent`, 0) + ?, `vault` = `vault` - ?, `spent` = `spent` + ?, `day` = ?
        WHERE `id` = 1 AND `vault` >= ? AND (IF(`day` = ?, `day_spent`, 0) + ?) * 100 <= (`vault` + IF(`day` = ?, `day_spent`, 0)) * ' . $part, [$day, $money, $money, $money, $day, $money, $day, $money, $day]) === 1;
}

/** What may still go out: ['vault', 'left' => today, 'most' => [kind => in one go]]. */
function harrow_spend_room(): array
{
    $h = harrow();
    $gone = $h['day'] === harrow_today() ? $h['day_spent'] : 0;
    $stood = $h['vault'] + $gone;
    $left = max(0, min($h['vault'], intdiv($stood * MCC_HARROW_DAY, 100) - $gone));
    return ['vault' => $h['vault'], 'left' => $left, 'most' => array_map(fn (int $part): int => min($left, intdiv($stood * $part, 100)), MCC_HARROW_ONCE)];
}

/** From what worth on somebody is among the richest. */
function harrow_rich_from(): int
{
    global $db;
    $n = (int)$db->value('SELECT COUNT(*) FROM `v4_resident_means`', [], 0);
    return max(1, (int)$db->value('SELECT `worth` FROM `v4_resident_means` ORDER BY `worth` DESC LIMIT 1 OFFSET ' . max(0, min(MCC_HARROW_RICH[0], intdiv($n, MCC_HARROW_RICH[1])) - 1), [], 1));
}

/** Who has had something from him lately: [kind => [id => when they can have more]]. One query. */
function harrow_spend_lately(?int $now = null): array
{
    global $db;
    $now ??= time();
    $out = array_fill_keys(array_keys(MCC_HARROW_SPEND_WHO), []);
    foreach ($db->all("SELECT `at`, `gang`, `firm`, `who` FROM `v4_harrow_log` WHERE `kind` = 'spend' AND `at` > ? ORDER BY `id`", [$now - max(MCC_HARROW_AGAIN) * 86400]) as $r) {
        $kind = (int)$r['firm'] > 0 ? 'firm' : ((int)$r['gang'] > 0 ? 'gang' : 'rise');
        $again = (int)$r['at'] + MCC_HARROW_AGAIN[$kind] * 86400;
        $again > $now && $out[$kind][(int)$r[MCC_HARROW_SPEND_WHO[$kind]]] = $again;
    }
    return $out;
}

/** What a company needs before anybody sleeps: ['owes' => rent and wages, 'most' => with a float on top, bounded], or null when it can look after itself. No player works there. $wages, $behind: a day of wages and what is owed of them, for whoever has asked already. */
function harrow_firm_needs(array $f, ?int $wages = null, ?int $behind = null): ?array
{
    $gross = firm_gross($f);
    $wages ??= firm_reserve($f['id']);
    $owes = (int)($f['st']['arrears'] ?? 0) + ($behind ?? firm_owed_total($f['id']));
    if ($owes <= 0 && $f['till'] >= 2 * $wages + intdiv($gross, 2)) {
        return null;
    }
    return ['owes' => $owes, 'most' => max(0, min($owes + 2 * $wages + $gross - $f['till'], intdiv(MCC_FIRMS[$f['kind']]['price'] * MCC_HARROW_FIRM_PART, 100)))];
}

/**
 * Somebody he could spend on, as they stand: ['why' => why not, or null, 'most' => what is sensible for them, 'name', 'city', and for the work itself 'firm' (its row, unpacked), 'owner', 'boss', 'level'].
 * $lock: every row this rests on is held until the transaction is over, and is as it is now.
 */
function harrow_spend_on(string $kind, int $id, bool $lock = false): array
{
    global $db;
    $no = fn (string $why, array $x = []): array => ['why' => $why] + $x + ['most' => 0, 'name' => '', 'city' => 0];
    $hold = $lock ? ' FOR UPDATE' : '';
    $here = "SELECT `u`.`username`, `u`.`level`, `r`.`home` FROM `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` WHERE `u`.`userid` = ? AND `u`.`user_level` = 0 AND `r`.`state` = 1{$hold}";
    if ($id < 1) {
        return $no('Say who.');
    }
    if ($kind === 'firm') {
        $f = firm_get($id, $lock);
        if ($f === null || $f['npc'] !== 1 || $f['state'] !== 'open' || !string_firm_free($id, $lock)) {
            return $no('That is not a company of residents, or there is a player in it.');
        }
        $x = ['name' => resident_plain((string)$f['name']), 'city' => (int)$f['city'], 'firm' => $f, 'owner' => (int)$f['owner']];
        if (!empty($f['st']['down'])) {
            return $no('They have given notice. The sign is already painted.', $x);
        }
        if ($db->row($here, [(int)$f['owner']]) === null || harrow_spared([(int)$f['owner']])) {
            return $no('Whoever owns it has a company with a player in it. That is left alone.', $x);
        }
        $needs = harrow_firm_needs($f);
        return $needs === null || $needs['most'] < MCC_HARROW_SPEND_LEAST ? $no('It pays its way. Leave it be.', $x) : ['why' => null, 'most' => $needs['most']] + $x;
    }
    if ($kind === 'gang') {
        if (string_players_in([$id], $lock)) {                       // the people before the gang
            return $no('There is a player in it.');
        }
        $g = $db->row("SELECT `g`.`gangNAME`, `g`.`gangPRESIDENT`, `x`.`city`, `x`.`kitty`, `x`.`members`, `x`.`near` FROM `gangs` AS `g` INNER JOIN `v4_resident_gangs` AS `x` ON `x`.`gang` = `g`.`gangID` WHERE `g`.`gangID` = ?{$hold}", [$id]);
        if ($g === null || !resident_is((int)$g['gangPRESIDENT'])) {
            return $no('That is not a gang of residents.');
        }
        $x = ['name' => resident_plain(gang_plain((string)$g['gangNAME'])), 'city' => (int)$g['city'], 'boss' => (int)$g['gangPRESIDENT']];
        $rent = resident_gang_rent((int)$g['members'], (int)$g['near']);
        return (int)$g['kitty'] > MCC_HARROW_GANG_DAYS[1] * $rent ? $no('There is a month of rent in the kitty. They would only buy hats.', $x) : ['why' => null, 'most' => MCC_HARROW_GANG_DAYS[0] * $rent] + $x;
    }
    if ($kind !== 'rise') {
        return $no('There is no such thing to spend it on.');
    }
    $m = $db->row("SELECT `worth` FROM `v4_resident_means` WHERE `userid` = ?{$hold}", [$id]);
    $u = $db->row($here, [$id]);
    if ($u === null) {
        return $no('That is not a resident.');
    }
    $x = ['name' => resident_plain((string)$u['username']), 'city' => (int)$u['home'], 'level' => (int)$u['level']];
    if ($m === null) {
        return $no('They have no wish to get on. It would go on a sofa.', $x);
    }
    if ((int)$m['worth'] >= harrow_rich_from()) {
        return $no('They are rich enough already.', $x);
    }
    if (harrow_spared([$id])) {
        return $no('They own a company with a player in it. That is left alone.', $x);
    }
    return ['why' => null, 'most' => (int)(MCC_HARROW_RISE_DAYS * ordinary_day(max(1, (int)$u['level'])))] + $x;
}

/** Why he cannot, or null. The same questions for the form and again under the locks. $on: what harrow_spend_on() has just said, if it has been asked. */
function harrow_spend_bar(string $kind, int $id, int $amount, bool $lock = false, ?array $on = null): ?string
{
    if (!isset(MCC_HARROW_SPEND_WHO[$kind])) {
        return 'There is no such thing to spend it on.';
    }
    $s = resident_settings();
    if (!$s['ready'] || $s['paused']) {
        return 'The residents are standing still. Set them going first.';
    }
    if ($amount < MCC_HARROW_SPEND_LEAST) {
        return 'He does not get up for less than $' . number_format(MCC_HARROW_SPEND_LEAST) . '.';
    }
    $on ??= harrow_spend_on($kind, $id, $lock);
    if ($on['why'] !== null) {
        return $on['why'];
    }
    if (($again = harrow_spend_lately()[$kind][$id] ?? 0) > 0) {
        return "{$on['name']} had something from you only just now. Not again before " . date('l j F, H:i', $again) . '.';
    }
    if ($amount > $on['most']) {
        return "{$on['name']}: $" . number_format($on['most']) . ' is as much as they could put to use.';
    }
    $room = harrow_spend_room();
    return match (true) {
        $amount > $room['vault'] => 'There is not that much in the vault.',
        $amount > $room['left'] => 'No more than $' . number_format($room['left']) . ' may still go out today.',
        $amount > $room['most'][$kind] => 'No more than $' . number_format($room['most'][$kind]) . ' at once for that.',
        default => null,
    };
}

/** Spend it. ['ok' => true, 'line'] or ['ok' => false, 'why']. $also: something that belongs to it, in the same transaction, after the payers and before the vault (HarrowPlots.php); string_no() in there undoes everything. */
function harrow_spend(string $kind, int $id, int $amount, int $staff, ?callable $also = null): array
{
    global $db;
    harrow(true);
    if (($why = harrow_spend_bar($kind, $id, $amount)) !== null) {
        return ['ok' => false, 'why' => $why];
    }
    return string_alone(function () use ($db, $kind, $id, $amount, $staff, $also): array {
        try {
            harrow(true);
            return $db->transaction(function () use ($db, $kind, $id, $amount, $staff, $also): array {
                $on = harrow_spend_on($kind, $id, true);
                if (($why = harrow_spend_bar($kind, $id, $amount, true, $on)) !== null) {
                    string_no($why);
                }
                $says = '$' . number_format($amount);
                $line = match ($kind) {
                    'gang' => harrow_spend_gang($id, $on, $amount, $says),
                    'firm' => harrow_spend_firm($on, $amount, $says),
                    'rise' => harrow_spend_rise($id, $on, $amount, $says),
                };
                $also !== null && $also();
                harrow_note('spend', $line, ['money' => $amount, MCC_HARROW_SPEND_WHO[$kind] => $id, 'city' => $on['city'], 'staff' => $staff]);
                function_exists('staff_log') && staff_log("Old Man Harrow: {$line}");
                if (!harrow_out($amount, time())) {
                    string_no('There is not that much left for today.');
                }
                harrow_heat(MCC_HARROW_TALK[$kind]);
                return ['ok' => true, 'line' => $line];
            });
        } catch (DomainException $no) {
            return ['ok' => false, 'why' => $no->getMessage()];
        } finally {
            harrow(true);
        }
    }, ['ok' => false, 'why' => 'The residents are busy. Try again in a moment.']);
}

/** Into the kitty. What he has given them is not what they have grown by: he does not ask for a share of it back. */
function harrow_spend_gang(int $gang, array $on, int $amount, string $says): string
{
    global $db;
    $db->exec('UPDATE `v4_resident_gangs` SET `kitty` = `kitty` + ? WHERE `gang` = ?', [$amount, $gang]);
    harrow_favour('man', $on['boss'], intdiv(MCC_HARROW_THANKS['gang'], 3));
    harrow_favour('gang', $gang, MCC_HARROW_THANKS['gang']);
    $db->exec("UPDATE `v4_harrow_payers` SET `seen` = `seen` + ? WHERE `kind` = 'gang' AND `id` = ? AND `seen` >= 0", [$amount, $gang]);
    return "{$says} for the kitty of {$on['name']}.";
}

/** Into the till, and out of it at once for what is owing: the rent first, and then whoever is owed a wage, who are all residents. */
function harrow_spend_firm(array $on, int $amount, string $says): string
{
    $f = $on['firm'];
    $f['till'] += $amount;
    $rent = min((int)($f['st']['arrears'] ?? 0), $f['till']);
    $f['till'] -= $rent;
    $f['st']['arrears'] = (int)($f['st']['arrears'] ?? 0) - $rent;
    firm_book($f['id'], ['put' => $amount, 'fees' => $rent]);
    firm_pay_owed($f);
    firm_note($f['id'], ['Somebody has paid what was owing. They left no name, and nobody asked twice.']);
    firm_save($f);
    harrow_favour('man', $on['owner'], MCC_HARROW_THANKS['firm']);
    return "{$says} to keep {$on['name']} open" . ($rent > 0 ? ', $' . number_format($rent) . ' of it for the rent.' : '.');
}

/** Into what somebody has put by. */
function harrow_spend_rise(int $id, array $on, int $amount, string $says): string
{
    $p = resident_means($id, $on['level']);
    $p['saved'] += $amount;
    $p['worth'] += $amount;
    resident_means_keep($p);
    harrow_favour('man', $id, MCC_HARROW_THANKS['rise']);
    return "{$says} to see {$on['name']} get on.";
}

/** Who could do with it: ['gang' => [id => ['name', 'note', 'most']], 'firm' => [...], 'rise' => [...]], a few of each. A guide for the form: harrow_spend_bar() has the last word. */
function harrow_spend_menu(): array
{
    global $db;
    $room = harrow_spend_room()['most'];
    $lately = harrow_spend_lately();
    $n = MCC_HARROW_SPEND_MENU;
    $in = fn (int $city): string => city_name($city);
    $out = ['gang' => [], 'firm' => [], 'rise' => []];
    foreach ($db->all("SELECT `x`.`gang`, `x`.`city`, `x`.`kitty`, `x`.`members`, `x`.`near`, `g`.`gangNAME` FROM `v4_resident_gangs` AS `x` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `g`.`gangPRESIDENT` AND `r`.`state` = 1
        WHERE NOT EXISTS (SELECT 1 FROM `users` AS `u` WHERE `u`.`gang` = `x`.`gang` AND `u`.`user_level` <> 0) ORDER BY `x`.`broke` DESC, `x`.`kitty` LIMIT " . 2 * $n) as $g) {
        $rent = max(1, resident_gang_rent((int)$g['members'], (int)$g['near']));
        $days = intdiv((int)$g['kitty'], $rent);
        if (!isset($lately['gang'][(int)$g['gang']]) && $days < MCC_HARROW_GANG_DAYS[1] && count($out['gang']) < $n) {
            $out['gang'][(int)$g['gang']] = ['name' => resident_plain(gang_plain((string)$g['gangNAME'])), 'note' => $in((int)$g['city']) . ", {$g['members']} strong, " . ($days < 1 ? 'nothing in the kitty' : ($days === 1 ? 'a day' : "{$days} days") . ' of rent in the kitty'), 'most' => min($room['gang'], MCC_HARROW_GANG_DAYS[0] * $rent)];
        }
    }
    $firms = array_map(firm_unpack(...), $db->all("SELECT * FROM `v4_firms` WHERE `npc` = 1 AND `state` = 'open' ORDER BY `till`, `id` LIMIT " . 3 * $n));
    $spared = harrow_spared(array_column($firms, 'owner'));
    foreach ($firms as $f) {
        if (count($out['firm']) >= $n) {
            break;
        }
        if (isset($lately['firm'][$f['id']]) || isset($spared[$f['owner']]) || !empty($f['st']['down']) || !isset(MCC_FIRMS[$f['kind']]) || ($needs = harrow_firm_needs($f)) === null || $needs['most'] < MCC_HARROW_SPEND_LEAST || !string_firm_free($f['id'])) {
            continue;
        }
        $out['firm'][$f['id']] = ['name' => resident_plain((string)$f['name']), 'note' => $in((int)$f['city']) . ', ' . strtolower(MCC_FIRMS[$f['kind']]['name']) . ', ' . ($needs['owes'] > 0 ? '$' . number_format($needs['owes']) . ' behind' : 'next to nothing in the till'), 'most' => min($room['firm'], $needs['most'])];
    }
    // half of them people who count for something and are not rich, and half people who are nearly rich
    $line = harrow_rich_from();
    $cols = '`m`.`userid`, `m`.`worth`, `u`.`username`, `u`.`level`, `r`.`home`, COALESCE(`s`.`clout`, 0) AS `clout`';
    $join = "INNER JOIN `users` AS `u` ON `u`.`userid` = `m`.`userid` AND `u`.`user_level` = 0 INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `m`.`userid` AND `r`.`state` = 1";
    $some = $db->all("SELECT {$cols} FROM (SELECT `userid`, `clout` FROM `v4_resident_sway` WHERE `clout` > 0 ORDER BY `clout` DESC LIMIT " . 5 * $n . ") AS `s` INNER JOIN `v4_resident_means` AS `m` ON `m`.`userid` = `s`.`userid` AND `m`.`worth` < ? {$join} ORDER BY `s`.`clout` DESC, `m`.`userid` LIMIT {$n}", [$line]);
    $near = $db->all("SELECT {$cols} FROM `v4_resident_means` AS `m` {$join} LEFT JOIN `v4_resident_sway` AS `s` ON `s`.`userid` = `m`.`userid` WHERE `m`.`worth` < ? ORDER BY `m`.`worth` DESC LIMIT " . 2 * $n, [$line]);
    $all = array_column([...array_slice($some, 0, intdiv($n, 2)), ...$near, ...$some], null, 'userid');
    $spared = $all ? harrow_spared(array_keys($all)) : [];
    foreach ($all as $id => $u) {
        if (count($out['rise']) < $n && !isset($spared[$id]) && !isset($lately['rise'][$id])) {
            $out['rise'][$id] = ['name' => resident_plain((string)$u['username']), 'note' => $in((int)$u['home']) . ", level {$u['level']}, worth $" . number_format((int)$u['worth']) . ((int)$u['clout'] > 0 ? ', ' . number_format((int)$u['clout']) . ' clout' : ''), 'most' => min($room['rise'], (int)(MCC_HARROW_RISE_DAYS * ordinary_day(max(1, (int)$u['level']))))];
        }
    }
    return $out;
}
