<?php
declare(strict_types=1);

/**
 * LMCodes: more than one house, and letting them to other players.
 *
 * The house a player lives in is users.maxwill, as ever: their first deed. Every other house they own is a row of v4_deeds. A
 * player who moves up keeps the house they came from, and may sell it, let it, or move back into it.
 *
 * LETTING. A house not lived in goes on the board for a rent a day, between MCC_RENT_LOW and MCC_RENT_HIGH in ten thousandths of
 * what the house costs, for MCC_LEASE_DAYS. The tenant's will bar and rooms are those of the house for as long as it lasts,
 * and their own house waits for them, as it does for somebody who moves in with their spouse. Their fittings come with them and go
 * back, or into storage, whole (hide_moved()).
 *
 * MONEY. A day's rent, or all of it, is paid at the door. Then each day is taken from what was paid ahead, the pocket or the bank.
 * The city keeps MCC_RENT_TAX percent. Rent not paid for MCC_LEASE_LATE is the end of it. What was paid ahead for days not lived there
 * always comes back. Nobody is put out without MCC_LEASE_NOTICE.
 *
 * WHAT IT CANNOT DO. The will bar is the strongest thing there is in the gym, so nobody rents a house bigger than somebody of their
 * level would own by then (family_will_cap(), the same table that holds an heir back). A rent cannot carry more than
 * MCC_RENT_HIGH of a house that small, and nobody rents from themselves by another name (kin_same_hand()).
 *
 * THE CITY lets every size of house too, short of the great ones (MCC_GREAT_HOUSE), at the highest rent there may be, so that there is always one, and always a cheaper one
 * where a player has bothered. Those are deeds of owner 0, and exist only while somebody lives there.
 */
const MCC_DEEDS_MAX = 6;                   // beside the one they live in
const MCC_RENT_LOW = 30;                   // 0.3% of the price a day
const MCC_RENT_HIGH = 120;                 // 1.2%
const MCC_RENT_FAIR = 60;
const MCC_RENT_TAX = 10;
const MCC_LEASE_DAYS = [3, 7, 14, 30];
const MCC_LEASE_LATE = 2 * 86400;
const MCC_LEASE_NOTICE = 3 * 86400;        // from the owner; a tenant gives one day
const MCC_LEASE_LEAVE = 86400;

/** Every house there is: will => ['id', 'name', 'price', 'rank']. One query a page. */
function deed_houses(): array
{
    global $db;
    return once('deed_houses', function () use ($db): array {
        $out = [];
        foreach ($db->all('SELECT `hID`, `hNAME`, `hPRICE`, `hWILL` FROM `houses` ORDER BY `hWILL`') as $n => $h) {
            $out[(int)$h['hWILL']] = ['id' => (int)$h['hID'], 'name' => (string)$h['hNAME'], 'price' => (int)$h['hPRICE'], 'rank' => $n];
        }
        return $out;
    });
}

function deed_name(int $will): string
{
    return deed_houses()[$will]['name'] ?? 'A house';
}

/**
 * What a house of this size costs now, or null when there is none. For whoever holds the rows and is about to pay by it: staff may have
 * changed the houses while the page waited, and deed_houses() is still what they were when it began.
 */
function deed_price(int $will): ?int
{
    global $db;
    $price = $db->value('SELECT `hPRICE` FROM `houses` WHERE `hWILL` = ? LIMIT 1', [$will]);
    return $price === null ? null : (int)$price;
}

/** The least, a fair and the most rent a day for a house of this price. */
function deed_rents(int $price): array
{
    return array_map(fn (int $r): int => max(1, intdiv($price * $r, 10000)), [MCC_RENT_LOW, MCC_RENT_FAIR, MCC_RENT_HIGH]);
}

function deed_ints(array $d): array
{
    foreach ($d as $k => $v) {
        $d[$k] = $v === null || !is_numeric($v) || in_array($k, ['who', 'username'], true) ? $v : (int)$v;
    }
    return $d;
}

/** A player's deeds, biggest first, each with its tenant's name as 'who'. */
function deeds_of(int $userid): array
{
    global $db;
    return array_map('deed_ints', $db->all('SELECT `d`.*, `u`.`username` AS `who` FROM `v4_deeds` AS `d` LEFT JOIN `users` AS `u` ON `u`.`userid` = `d`.`tenant` WHERE `d`.`owner` = ? ORDER BY `d`.`will` DESC, `d`.`id`', [$userid]));
}

/** The house somebody rents, with its owner's name as 'who', or null. */
function deed_lease(int $userid): ?array
{
    global $db;
    $d = $db->row('SELECT `d`.*, `u`.`username` AS `who` FROM `v4_deeds` AS `d` LEFT JOIN `users` AS `u` ON `u`.`userid` = `d`.`owner` WHERE `d`.`tenant` = ?', [$userid]);
    return $d === null ? null : deed_ints($d);
}

/** Whether somebody rents where they live, or gives their spouse a room or takes one: ['tenant', 'guest', 'host']. */
function deed_ties(int $userid): array
{
    global $db;
    return deed_ints($db->row('SELECT EXISTS (SELECT 1 FROM `v4_deeds` WHERE `tenant` = ?) AS `tenant`, EXISTS (SELECT 1 FROM `v3_spouses` WHERE `userid` = ? AND `own_will` IS NOT NULL) AS `guest`,
        EXISTS (SELECT 1 FROM `v3_spouses` WHERE `spouse` = ? AND `own_will` IS NOT NULL) AS `host`', [$userid, $userid, $userid]));
}

/** Why the house somebody lives in is not theirs to deal with, or null when it is. Asked by whoever holds their row: until then the answer can change. */
function deed_not_own(int $userid): ?string
{
    $ties = deed_ties($userid);
    return $ties['tenant'] ? 'You have a lease. Give notice on it first.' : ($ties['guest'] ? 'You are living at your spouse&rsquo;s. Move out first.' : null);
}

/** The will bar of the house somebody owns and calls home, wherever they sleep. */
function deed_home(int $userid): int
{
    global $db;
    return (int)$db->value('SELECT COALESCE((SELECT `own_will` FROM `v4_deeds` WHERE `tenant` = `u`.`userid`), (SELECT `own_will` FROM `v3_spouses` WHERE `userid` = `u`.`userid`), `u`.`maxwill`) FROM `users` AS `u` WHERE `u`.`userid` = ?', [$userid]);
}

/** Give somebody another house to call home. The caller holds their row. */
function deed_set_home(int $userid, int $will): void
{
    global $db;
    if ($db->exec('UPDATE `v4_deeds` SET `own_will` = ? WHERE `tenant` = ?', [$will, $userid]) === 1 || $db->value('SELECT 1 FROM `v4_deeds` WHERE `tenant` = ?', [$userid]) !== null) {
        return;
    }
    if ($db->value('SELECT 1 FROM `v3_spouses` WHERE `userid` = ? AND `own_will` IS NOT NULL', [$userid]) !== null) {
        $db->exec('UPDATE `v3_spouses` SET `own_will` = ? WHERE `userid` = ?', [$will, $userid]);
        return;
    }
    $db->exec('UPDATE `users` SET `maxwill` = ?, `will` = LEAST(`will`, ?) WHERE `userid` = ?', [$will, $will, $userid]);
    marriage_house_sync($userid);
}

/**
 * One change to a deed, with its owner, its tenant and $also locked in order, and then the deed. $work gets the deed and returns null
 * or why not. Returns the same.
 */
function deed_change(int $id, int $also, callable $work): ?string
{
    global $db;
    $why = 'That house is not there any more.';
    // who to lock is read before the transaction begins. Its first plain read fixes what all the later ones see, and that has to be the state of things after the wait
    $was = $db->row('SELECT `owner`, `tenant` FROM `v4_deeds` WHERE `id` = ?', [$id]);
    if ($was === null) {
        return $why;
    }
    $db->attempt(function () use ($db, $id, $also, $work, $was, &$why): bool {
        gang_lock('SELECT `userid` FROM `users` WHERE `userid` IN (%s) ORDER BY `userid` FOR UPDATE', 'userid', array_values(array_filter([(int)$was['owner'], (int)$was['tenant'], $also])) ?: [0]);
        $d = $db->row('SELECT * FROM `v4_deeds` WHERE `id` = ? FOR UPDATE', [$id]);
        if ($d === null || $d['tenant'] != $was['tenant'] || (int)$d['owner'] !== (int)$was['owner']) {
            return false;                          // it changed hands while we waited
        }
        $why = $work(deed_ints($d));
        return $why === null;
    });
    return $why;
}

// ---- owning

function deed_count(int $userid): int
{
    global $db;
    return (int)$db->value('SELECT COUNT(*) FROM `v4_deeds` WHERE `owner` = ?', [$userid]);
}

/** Put a house in somebody's name. The caller holds their row. The id, or 0 if they have enough of them. */
function deed_add(int $userid, int $will, ?int $now = null): int
{
    global $db;
    return deed_count($userid) >= MCC_DEEDS_MAX ? 0 : $db->insert('v4_deeds', ['owner' => $userid, 'will' => $will, 'at' => $now ?? time()]);
}

/** Why a house is not to be had any more at the price somebody read, or null when it is. Asked by whoever holds their row: until then staff can have torn it down. */
function deed_gone(int $house, int $will, int $price): ?string
{
    global $db;
    $now = $db->value('SELECT `hPRICE` FROM `houses` WHERE `hID` = ? AND `hWILL` = ?', [$house, $will]);
    return $now === null ? 'There is no such house for sale.' : ((int)$now !== $price ? 'The price has just changed. Nothing was signed.' : null);
}

/** Buy a house to own and not to live in. Null when done, or why not. */
function deed_buy(int $userid, int $will): ?string
{
    global $db;
    $h = deed_houses()[$will] ?? null;
    if ($h === null || $h['price'] < 1 || $will <= 100 || $will === MCC_ROCK_WILL) {
        return 'There is no such house for sale.';
    }
    $why = 'You have not got ' . money_formatter($h['price']) . ' on you.';
    $db->attempt(function () use ($db, $userid, $will, $h, &$why): bool {
        $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        if (($gone = deed_gone($h['id'], $will, $h['price'])) !== null) {
            $why = $gone;
            return false;
        }
        if (!wallet_take($userid, 'money', $h['price'])) {
            return false;
        }
        $why = deed_add($userid, $will) > 0 ? null : 'You own ' . MCC_DEEDS_MAX . ' houses beside your own. Sell one first.';
        return $why === null;
    });
    return $why;
}

/** Sell a deed for what the house costs. $got is what was paid for it. */
function deed_sell(int $userid, int $id, int &$got = 0): ?string
{
    global $db;
    return deed_change($id, $userid, function (array $d) use ($db, $userid, &$got): ?string {
        family_forget($userid);                    // they may have retired while we waited
        if (($entail = family_entail($userid)) !== null) {
            return $entail;
        }
        if ($d['owner'] !== $userid) {
            return 'That is not yours to sell.';
        }
        if ($d['tenant'] !== null) {
            return 'Somebody lives there. Give them notice first.';
        }
        if ($db->value("SELECT 1 FROM `v4_mortgages` WHERE `userid` = ? AND `deed` = ? AND `state` = 'on'", [$userid, $d['id']]) !== null) {
            return 'The bank has the deed until the mortgage is paid.';
        }
        $price = deed_price($d['will']);
        if ($price === null) {
            return 'Nobody can say what that house is worth just now. Nothing was signed.';
        }
        lodger_out($d, 'sold');
        $db->exec('DELETE FROM `v4_deeds` WHERE `id` = ?', [$d['id']]);
        wallet_give($userid, 'money', $got = $price);
        return null;
    });
}

/** Move into a house you own. The one you leave takes its place among the deeds. Moving takes all the will there was, as it does at the agent's. */
function deed_move(int $userid, int $id): ?string
{
    global $db;
    return deed_change($id, $userid, function (array $d) use ($db, $userid): ?string {
        if ($d['owner'] !== $userid || $d['tenant'] !== null) {
            return $d['owner'] !== $userid ? 'That is not your house.' : 'Somebody lives there. Give them notice first.';
        }
        if (($why = deed_not_own($userid)) !== null) {
            return $why;
        }
        lodger_out($d, 'home');
        $from = (int)$db->value('SELECT `maxwill` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $db->exec('UPDATE `v4_mortgages` SET `deed` = CASE `deed` WHEN 0 THEN ? ELSE 0 END WHERE `userid` = ? AND `deed` IN (0, ?)', [$d['id'], $userid, $d['id']]);
        if ($from === MCC_ROCK_WILL) {                        // the keys go back: it is never anybody's to sell
            $db->exec('UPDATE `v4_harrow` SET `rock` = 0 WHERE `id` = 1 AND `rock` = ?', [$userid]);
        }
        $from > 100 && $from !== MCC_ROCK_WILL ? $db->exec('UPDATE `v4_deeds` SET `will` = ?, `listed` = 0, `rent` = 0, `earned` = 0, `at` = ? WHERE `id` = ?', [$from, time(), $d['id']]) : $db->exec('DELETE FROM `v4_deeds` WHERE `id` = ?', [$d['id']]);
        deed_set_home($userid, $d['will']);
        $db->exec('UPDATE `users` SET `will` = 0 WHERE `userid` = ?', [$userid]);
        return null;
    });
}

/** Put a house on the board, or take it off with $rent 0. */
function deed_list(int $userid, int $id, int $rent, int $days): ?string
{
    global $db;
    return deed_change($id, $userid, function (array $d) use ($db, $userid, $rent, $days): ?string {
        if ($d['owner'] !== $userid) {
            return 'That is not your house.';
        }
        if ($rent === 0) {
            $db->exec('UPDATE `v4_deeds` SET `listed` = 0 WHERE `id` = ?', [$d['id']]);
            lodger_board($d['id'], false);
            return null;
        }
        [$low, , $high] = deed_rents(deed_price($d['will']) ?? 0);
        if ($d['tenant'] !== null) {
            return 'Somebody lives there, on the terms they signed.';
        }
        if ($rent < $low || $rent > $high || !in_array($days, MCC_LEASE_DAYS, true)) {
            return 'The board will not take that. For a house like this it is ' . money_formatter($low) . ' to ' . money_formatter($high) . ' a day.';
        }
        $db->exec('UPDATE `v4_deeds` SET `listed` = 1, `rent` = ?, `days` = ? WHERE `id` = ?', [$rent, $days, $d['id']]);
        lodger_board($d['id'], true);
        return null;
    });
}

// ---- renting

/** The biggest house somebody of this level can rent, by its will bar. */
function deed_reach(int $level): int
{
    $most = 100;
    foreach (deed_houses() as $will => $h) {
        $most = $will <= family_will_cap($level) && $will !== MCC_ROCK_WILL ? $will : $most;
    }
    return $most;
}

/** What is to let and bigger than $over: players' houses, cheapest first within a size, up to $reach; then the city's own of each size. */
function deed_board(int $userid, int $over, int $reach): array
{
    global $db;
    $rows = array_map('deed_ints', $db->all('SELECT `d`.*, `u`.`username` AS `who` FROM `v4_deeds` AS `d` INNER JOIN `users` AS `u` ON `u`.`userid` = `d`.`owner` WHERE `d`.`listed` = 1 AND `d`.`tenant` IS NULL AND `d`.`will` > ? AND `d`.`will` <= ? AND `d`.`owner` <> ?
        ORDER BY `d`.`will` DESC, `d`.`rent`, `d`.`id` LIMIT 40', [$over, $reach, $userid]));
    $city = [];
    foreach (deed_houses() as $will => $h) {
        if ($will > $over && $will <= $reach && $will < MCC_GREAT_HOUSE && $h['price'] > 0) {
            $city[] = ['id' => 0, 'owner' => 0, 'who' => null, 'will' => $will, 'rent' => deed_rents($h['price'])[2], 'days' => 7];
        }
    }
    return [$rows, array_reverse($city)];
}

/**
 * Sign for a house: a deed off the board, or with $id 0 the city's own of size $will. $rent and $days are what the page said, so nobody signs for
 * something that has changed. $whole pays for all of it now.
 */
function deed_rent(int $userid, int $id, int $will, int $rent, int $days, bool $whole, ?int $now = null): ?string
{
    global $db;
    $now ??= time();
    if ($id > 0 && ($owner = (int)$db->value('SELECT `owner` FROM `v4_deeds` WHERE `id` = ?', [$id])) > 0 && ($owner === $userid || kin_same_hand($userid, $owner))) {
        return 'You cannot rent from yourself, or from somebody at your own address.';
    }
    $sign = function (array $d) use ($db, $userid, $rent, $days, $whole, $now): ?string {
        $me = $db->row('SELECT `level`, `maxwill`, `username` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $ties = deed_ties($userid);
        if ($ties['tenant'] || $ties['guest'] || $ties['host']) {
            return $ties['tenant'] ? 'You have a lease already.' : 'You and your spouse live together. One of you would have to move out first.';
        }
        if (!$d['listed'] || $d['tenant'] !== null || $d['rent'] !== $rent || $d['days'] !== $days) {
            return 'That one is not to be had any more, or not for that.';
        }
        if ($d['will'] <= (int)$me['maxwill']) {
            return 'Your own house is as good.';
        }
        if ($d['will'] > family_will_cap((int)$me['level'])) {
            return 'They want somebody better known for a house like that. At your level it is ' . e(deed_name(deed_reach((int)$me['level']))) . ' at the most.';
        }
        $sum = $rent * ($whole ? $days : 1);
        if (!wallet_take($userid, 'money', $sum)) {
            return 'They want ' . money_formatter($sum) . ' at the door.';
        }
        $db->exec('UPDATE `v4_deeds` SET `tenant` = ?, `own_will` = ?, `held` = ?, `began` = ?, `paid` = ?, `ends` = ?, `late` = 0, `told` = 0 WHERE `id` = ?',
            [$userid, (int)$me['maxwill'], $sum - $rent, $now, $now + 86400, $now + $days * 86400, $d['id']]);
        $db->exec('UPDATE `users` SET `maxwill` = ? WHERE `userid` = ?', [$d['will'], $userid]);
        lodger_out($d, 'player', $now);                                     // a resident makes room for a player
        deed_pay_owner($d, $rent);
        if ($d['owner'] > 0) {
            event_add($d['owner'], "<a href='viewuser.php?u={$userid}'>" . e((string)$me['username']) . '</a> has taken the ' . e(deed_name($d['will'])) . " for {$days} days, at " . money_formatter($rent) . " a day. <a href='deeds.php'>Your deeds</a>");
        }
        return null;
    };
    if ($id > 0) {
        return deed_change($id, $userid, $sign);
    }
    $h = deed_houses()[$will] ?? null;
    $price = $h['price'] ?? 0;
    if ($price < 1 || $will >= MCC_GREAT_HOUSE || $rent !== deed_rents($price)[2] || !in_array($days, MCC_LEASE_DAYS, true)) {
        return 'The city has nothing like that.';
    }
    $why = null;
    $db->attempt(function () use ($db, $userid, $will, $rent, $days, $now, $sign, $h, &$why): bool {
        $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        if (($why = deed_gone($h['id'], $will, $h['price'])) !== null) {
            return false;
        }
        $new = $db->insert('v4_deeds', ['owner' => 0, 'will' => $will, 'at' => $now, 'rent' => $rent, 'days' => $days, 'listed' => 1]);
        $why = $sign(deed_ints($db->row('SELECT * FROM `v4_deeds` WHERE `id` = ?', [$new])));
        return $why === null;
    });
    return $why;
}

/** A day's rent to whoever owns the place, less the city's part. */
function deed_pay_owner(array $d, int $rent): void
{
    global $db;
    if ($d['owner'] > 0) {
        $gets = $rent - intdiv($rent * MCC_RENT_TAX, 100);
        wallet_give($d['owner'], 'money', $gets);
        $db->exec('UPDATE `v4_deeds` SET `earned` = `earned` + ? WHERE `id` = ?', [$gets, $d['id']]);
    }
}

/** Take a sum from somebody's pocket, and what is missing from the bank. False, and nothing taken, if it is not there. */
function deed_collect(int $userid, int $sum): bool
{
    global $db;
    $u = $db->row('SELECT `money`, `bankmoney` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
    $pocket = min($sum, max(0, (int)($u['money'] ?? 0)));
    if ($u === null || $sum - $pocket > max(0, (int)$u['bankmoney'])) {
        return false;
    }
    return wallet_take($userid, 'money', $pocket) && wallet_take($userid, 'bankmoney', $sum - $pocket);
}

/** The lease is over: everybody has back what is theirs. The caller holds the rows (deed_change()). */
function deed_over(array $d, string $why): void
{
    global $db;
    $home = e(deed_name($d['own_will']));
    $house = e(deed_name($d['will']));
    $d['owner'] > 0 ? $db->exec('UPDATE `v4_deeds` SET `tenant` = NULL, `held` = 0, `late` = 0, `told` = 0 WHERE `id` = ?', [$d['id']]) : $db->exec('DELETE FROM `v4_deeds` WHERE `id` = ?', [$d['id']]);
    if ($db->value('SELECT 1 FROM `users` WHERE `userid` = ?', [$d['tenant']]) !== null) {
        $db->exec('UPDATE `users` SET `maxwill` = ?, `will` = LEAST(`will`, ?) WHERE `userid` = ?', [$d['own_will'], $d['own_will'], $d['tenant']]);
        $d['held'] > 0 && wallet_give($d['tenant'], 'money', $d['held']);
        event_add($d['tenant'], (['late' => "The rent on the {$house} was not paid, and the lock has been changed.", 'bank' => "The bank has taken the {$house} from its owner, and you were in it."][$why] ?? "Your time at the {$house} is over.")
            . " Your things are at your own place, {$home}, all of them." . ($d['held'] > 0 ? ' ' . money_formatter($d['held']) . ' you had paid ahead came back.' : '') . " <a href='home.php'>See to the rooms</a>");
    }
    if ($d['owner'] > 0) {
        event_add($d['owner'], "The {$house} is empty again" . ($why === 'late' ? ': the rent was two days late' : '') . ($d['listed'] ? ', and back on the board' : '') . ". <a href='deeds.php'>Your deeds</a>");
    }
}

/** Give notice, as the tenant or as the owner. */
function deed_notice(int $userid, int $id, ?int $now = null): ?string
{
    global $db;
    $now ??= time();
    return deed_change($id, $userid, function (array $d) use ($db, $userid, $now): ?string {
        if ($d['tenant'] === null || ($userid !== $d['tenant'] && $userid !== $d['owner'])) {
            return 'There is no lease on it.';
        }
        $mine = $userid === $d['tenant'];
        $ends = min($d['ends'], $now + ($mine ? MCC_LEASE_LEAVE : MCC_LEASE_NOTICE));
        if ($ends === $d['ends']) {
            return 'It is over by then anyway.';
        }
        $db->exec('UPDATE `v4_deeds` SET `ends` = ?, `told` = 1, `listed` = ? WHERE `id` = ?', [$ends, $mine ? $d['listed'] : 0, $d['id']]);
        $to = $mine ? $d['owner'] : $d['tenant'];
        if ($to > 0) {
            event_add($to, ($mine ? 'Your tenant at the ' : 'The owner has given you notice at the ') . e(deed_name($d['will'])) . ($mine ? ' is leaving' : '. You have it until then') . ': ' . time_left($ends - $now) . ". <a href='deeds.php'>The lease</a>");
        }
        return null;
    });
}

/** Rent that is due, and leases that are over. The hourly job. Returns how many it dealt with. */
function deeds_tick(?int $now = null): int
{
    global $db;
    $now ??= time();
    $n = 0;
    foreach (array_column($db->all('SELECT `id` FROM `v4_deeds` WHERE `tenant` IS NOT NULL AND (`paid` <= ? OR `ends` <= ? OR (`told` = 0 AND `ends` <= ?)) ORDER BY `id`', [$now, $now, $now + 86400]), 'id') as $id) {
        $n += deed_change((int)$id, 0, function (array $d) use ($db, $now): ?string {
            if ($d['tenant'] === null) {
                return 'Over.';
            }
            while ($d['paid'] <= $now && $d['paid'] < $d['ends']) {
                if ($d['held'] >= $d['rent']) {
                    $d['held'] -= $d['rent'];
                } elseif (!deed_collect($d['tenant'], $d['rent'])) {
                    if ($d['late'] === 0) {
                        $d['late'] = $now;
                        event_add($d['tenant'], 'The rent for the ' . e(deed_name($d['will'])) . ' was due: ' . money_formatter($d['rent']) . '. You have two days to have it in your pocket or the bank.');
                        $d['owner'] > 0 && event_add($d['owner'], 'The rent for the ' . e(deed_name($d['will'])) . ' did not come today. They have two days.');
                    }
                    break;
                }
                $d['late'] = 0;
                $d['paid'] += 86400;
                deed_pay_owner($d, $d['rent']);
            }
            $db->exec('UPDATE `v4_deeds` SET `held` = ?, `late` = ?, `paid` = ? WHERE `id` = ?', [$d['held'], $d['late'], $d['paid'], $d['id']]);
            if ($d['ends'] <= $now) {
                deed_over($d, '');
            } elseif ($d['late'] > 0 && $d['late'] <= $now - MCC_LEASE_LATE) {
                deed_over($d, 'late');
            } elseif (!$d['told'] && $d['ends'] <= $now + 86400) {
                $db->exec('UPDATE `v4_deeds` SET `told` = 1 WHERE `id` = ?', [$d['id']]);
                event_add($d['tenant'], 'Tomorrow is your last day at the ' . e(deed_name($d['will'])) . ". <a href='deeds.php?at=board'>Look for another</a>");
            }
            return null;
        }) === null ? 1 : 0;
    }
    return $n;
}

// ---- the owner of the game changes the houses (staff_houses.php)

function deeds_rewill(int $old, int $new): void
{
    global $db;
    $db->run('UPDATE `v4_deeds` SET `will` = ? WHERE `will` = ?', [$new, $old]);
    $db->run('UPDATE `v4_deeds` SET `own_will` = ? WHERE `own_will` = ?', [$new, $old]);
}

/** A house is to be torn down: every lease that touches it ends, and every deed to it is paid for, less what the bank is owed. */
function deeds_torn_down(int $will, int $price, string $name): void
{
    global $db;
    foreach (array_column($db->all('SELECT `id` FROM `v4_deeds` WHERE `tenant` IS NOT NULL AND (`will` = ? OR `own_will` = ?) ORDER BY `id`', [$will, $will]), 'id') as $id) {
        deed_change((int)$id, 0, function (array $d): ?string {
            $d['tenant'] !== null && deed_over($d, '');
            return null;
        });
    }
    foreach ($db->all('SELECT `id`, `owner` FROM `v4_deeds` WHERE `will` = ? ORDER BY `id`', [$will]) as $d) {
        $owed = deed_debt_off((int)$d['owner'], (int)$d['id']);
        $db->run('DELETE FROM `v4_deeds` WHERE `id` = ?', [$d['id']]);
        wallet_give((int)$d['owner'], 'money', max(0, $price - $owed));
        event_add((int)$d['owner'], 'The ' . e($name) . ' you owned was torn down. You got ' . money_formatter(max(0, $price - $owed)) . ' for it.');
    }
}

/** Close the mortgage on a house that is no more, and say what was owed on it. */
function deed_debt_off(int $userid, int $deed): int
{
    global $db;
    $owed = (int)$db->value("SELECT COALESCE(SUM(`owed`), 0) FROM `v4_mortgages` WHERE `userid` = ? AND `deed` = ? AND `state` = 'on'", [$userid, $deed]);
    $owed > 0 && $db->run("UPDATE `v4_mortgages` SET `state` = 'paid', `owed` = 0 WHERE `userid` = ? AND `deed` = ? AND `state` = 'on'", [$userid, $deed]);
    return $owed;
}
