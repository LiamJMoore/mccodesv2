<?php
declare(strict_types=1);

/**
 * LMCodes: a mortgage from the City Bank. MCC_MORTGAGE_DOWN percent of the price at the desk, the rest over MCC_MORTGAGE_WEEKS weeks.
 *
 * The house comes as a deed (EstateDeeds.php): move into it, or let it. It is not sold until the bank has its money back.
 *
 * WHAT IT COSTS. MCC_MORTGAGE_RATE thousandths a week on what is still owed, charged by the day. A loan paid over its whole term
 * costs a fifth of itself. That is more than anything a player can put money into brings in a week (invest.php's best is 4.2%), and
 * more than a fair rent does, so nobody grows rich on borrowed money alone. All of it leaves the game.
 *
 * HOW MUCH. Nobody is lent more than MCC_MORTGAGE_DAYS ordinary days' pay in all (ordinary_day(), the figures of
 * tools/dev/income.php), so that the first and dearest week takes about a third of what they earn. No more than MCC_MORTGAGE_MOST at a time,
 * none to somebody who owes the loan shark and is late, or who has lost a house to the bank this month.
 *
 * THE GYM. The will bar is the strongest thing there is for training. The bank does not lend on a house bigger than a steady player
 * of that level would own by then (family_will_cap()). A mortgage closes the gap to that player, and never opens one past them.
 *
 * NOT PAYING. The week's sum is taken from the pocket, then the bank account. If it is not there: three days, and 1% more. Then three
 * more, and a last letter, and a tenant is told to go. Then the bank sells the house for MCC_MORTGAGE_SALE percent of its price, keeps
 * what it is owed, and hands over the rest.
 */
const MCC_MORTGAGE_LEVEL = 5;
const MCC_MORTGAGE_DOWN = 30;
const MCC_MORTGAGE_WEEKS = 8;
const MCC_MORTGAGE_RATE = 45;              // thousandths a week
const MCC_MORTGAGE_DAYS = 14;
const MCC_MORTGAGE_MOST = 2;
const MCC_MORTGAGE_WEEK = 7 * 86400;
const MCC_MORTGAGE_GRACE = 3 * 86400;
const MCC_MORTGAGE_SALE = 90;
const MCC_MORTGAGE_BLACK = 30 * 86400;

/** The mortgages somebody has now, with 'will' (of the house), 'interest' to this minute, 'weekly' (what is taken next) and 'all' (to be rid of it). */
function mortgages_of(int $userid, ?int $now = null): array
{
    global $db;
    $rows = $db->all("SELECT `m`.*, `d`.`will` FROM `v4_mortgages` AS `m` LEFT JOIN `v4_deeds` AS `d` ON `d`.`id` = `m`.`deed` WHERE `m`.`userid` = ? AND `m`.`state` = 'on' ORDER BY `m`.`id`", [$userid]);
    return array_map(function (array $m) use ($userid, $now): array {
        $m = mortgage_sums(deed_ints($m), $now ?? time());
        $m['will'] = $m['deed'] === 0 ? deed_home($userid) : (int)$m['will'];
        return $m;
    }, $rows);
}

function mortgage_sums(array $m, int $now): array
{
    $at = fn (int $t): int => (int)ceil($m['owed'] * MCC_MORTGAGE_RATE / 1000 * max(0, $t - $m['since']) / MCC_MORTGAGE_WEEK);
    $m['interest'] = $at($now);
    $m['weekly'] = min($m['owed'], (int)ceil($m['borrowed'] / MCC_MORTGAGE_WEEKS)) + $at(max($now, $m['due']));
    $m['all'] = $m['owed'] + $m['interest'];
    return $m;
}

/** The most the bank lends somebody of this level, all of it together. */
function mortgage_limit(int $level): int
{
    return $level < MCC_MORTGAGE_LEVEL ? 0 : (int)floor(ordinary_day($level) * MCC_MORTGAGE_DAYS / 1000) * 1000;
}

/** What a house of this price takes at the desk, the loan, and the first week. */
function mortgage_terms(int $price): array
{
    $down = (int)ceil($price * MCC_MORTGAGE_DOWN / 100);
    $loan = $price - $down;
    return ['down' => $down, 'loan' => $loan, 'week' => (int)ceil($loan / MCC_MORTGAGE_WEEKS) + (int)ceil($loan * MCC_MORTGAGE_RATE / 1000)];
}

/** Why the bank will not lend at all, or null. */
function mortgage_bars(int $userid, int $level, ?int $now = null): ?string
{
    global $db;
    $now ??= time();
    if ($level < MCC_MORTGAGE_LEVEL) {
        return 'The bank does not know you yet. Come back at level ' . MCC_MORTGAGE_LEVEL . '.';
    }
    $m = deed_ints($db->row("SELECT COALESCE(SUM(`state` = 'on'), 0) AS `open`, COALESCE(MAX(IF(`state` = 'taken', `since`, 0)), 0) AS `lost` FROM `v4_mortgages` WHERE `userid` = ?", [$userid]));
    if ($m['open'] >= MCC_MORTGAGE_MOST) {
        return 'You have ' . MCC_MORTGAGE_MOST . ' already. Pay one off.';
    }
    if ($m['lost'] > $now - MCC_MORTGAGE_BLACK) {
        return 'The bank has just had to take a house from you. It remembers for a month.';
    }
    return (loan_of($userid, $now)['overdue'] ?? false) ? 'You are late with the loan shark. The bank hears about these things.' : null;
}

/** Buy a house with a mortgage. It comes as a deed. Null when done, or why not. */
function mortgage_buy(int $userid, int $will, ?int $now = null): ?string
{
    global $db;
    $now ??= time();
    $h = deed_houses()[$will] ?? null;
    if ($h === null || $h['price'] < 1 || $will <= 100 || $will === MCC_ROCK_WILL) {
        return 'There is no such house for sale.';
    }
    $why = null;
    $db->attempt(function () use ($db, $userid, $will, $h, $now, &$why): bool {
        $level = (int)$db->value('SELECT `level` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $t = mortgage_terms($h['price']);
        $why = deed_gone($h['id'], $will, $h['price']) ?? mortgage_bars($userid, $level, $now);
        if ($why === null && $will > family_will_cap($level)) {
            $why = 'The bank does not lend on a house like that to somebody of your level. ' . e(deed_name(deed_reach($level))) . ' is the most.';
        }
        if ($why === null && $t['loan'] + (int)$db->value("SELECT COALESCE(SUM(`owed`), 0) FROM `v4_mortgages` WHERE `userid` = ? AND `state` = 'on'", [$userid]) > mortgage_limit($level)) {
            $why = 'That is more than the bank lends you. At level ' . $level . ' it is ' . money_formatter(mortgage_limit($level)) . ' in all.';
        }
        if ($why === null && !wallet_take($userid, 'money', $t['down'])) {
            $why = 'They want ' . money_formatter($t['down']) . ' at the desk.';
        }
        if ($why !== null) {
            return false;
        }
        $deed = deed_add($userid, $will, $now);
        if ($deed === 0) {
            $why = 'You own ' . MCC_DEEDS_MAX . ' houses beside your own. Sell one first.';
            return false;
        }
        $db->insert('v4_mortgages', ['userid' => $userid, 'deed' => $deed, 'borrowed' => $t['loan'], 'owed' => $t['loan'], 'since' => $now, 'due' => $now + MCC_MORTGAGE_WEEK, 'at' => $now]);
        return true;
    });
    return $why;
}

/** Pay some of it, or all of it. The interest first, then the loan. $took is what was taken. */
function mortgage_pay(int $userid, int $id, int $amount, int &$took = 0, ?int $now = null): ?string
{
    global $db;
    $now ??= time();
    $why = 'There is no such mortgage.';
    $db->attempt(function () use ($db, $userid, $id, $amount, $now, &$took, &$why): bool {
        $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $m = $db->row("SELECT * FROM `v4_mortgages` WHERE `id` = ? AND `userid` = ? AND `state` = 'on' FOR UPDATE", [$id, $userid]);
        if ($m === null) {
            return false;
        }
        $m = mortgage_sums(deed_ints($m), $now);
        $took = min($amount, $m['all']);
        if ($took <= $m['interest']) {
            $why = 'There is ' . money_formatter($m['interest']) . ' of interest on it. Pay more than that.';
            return false;
        }
        if (!wallet_take($userid, 'money', $took)) {
            $why = 'You have not got that on you.';
            return false;
        }
        // whoever pays a whole week has a week: that is also how a missed one is made good
        $week = $took >= $m['weekly'] || $took === $m['all'];
        $left = $m['all'] - $took;
        $db->exec('UPDATE `v4_mortgages` SET `owed` = ?, `since` = ?, `due` = ?, `missed` = ?, `state` = ? WHERE `id` = ?', [$left, $now, $week ? $now + MCC_MORTGAGE_WEEK : $m['due'], $week ? 0 : $m['missed'], $left === 0 ? 'paid' : 'on', $id]);
        $why = null;
        return true;
    });
    return $why;
}

/** The weeks that are due. The hourly job. Returns how many it dealt with. */
function mortgages_tick(?int $now = null): int
{
    global $db;
    $now ??= time();
    $n = 0;
    foreach ($db->all("SELECT `id`, `userid` FROM `v4_mortgages` WHERE `state` = 'on' AND `due` <= ? ORDER BY `id`", [$now]) as $row) {
        // read before the transaction, as in deed_change(): what is read inside it must be what is true after the wait
        $was = $db->row('SELECT `m`.`deed`, `d`.`tenant` FROM `v4_mortgages` AS `m` LEFT JOIN `v4_deeds` AS `d` ON `d`.`id` = `m`.`deed` WHERE `m`.`id` = ?', [$row['id']]);
        $n += $db->attempt(fn (): bool => mortgage_week((int)$row['id'], (int)$row['userid'], $was, $now)) ? 1 : 0;
    }
    return $n;
}

/** One week of one mortgage. $was: the deed it is on and that deed's tenant, as they were read before the transaction. */
function mortgage_week(int $id, int $userid, ?array $was, int $now): bool
{
    global $db;
    // the tenant too, in case it comes to the lock: everybody in order, as deed_change() has them
    gang_lock('SELECT `userid` FROM `users` WHERE `userid` IN (%s) ORDER BY `userid` FOR UPDATE', 'userid', array_values(array_filter([$userid, (int)($was['tenant'] ?? 0)])));
    $m = $db->row("SELECT * FROM `v4_mortgages` WHERE `id` = ? AND `state` = 'on' AND `due` <= ? FOR UPDATE", [$id, $now]);
    $d = $was !== null && (int)$was['deed'] > 0 ? $db->row('SELECT * FROM `v4_deeds` WHERE `id` = ? FOR UPDATE', [$was['deed']]) : null;
    if ($m === null || (int)$m['deed'] !== (int)$was['deed'] || ($d['tenant'] ?? null) != $was['tenant']) {
        return false;                              // paid, moved or let while we waited: the next hour will see it
    }
    $m = mortgage_sums(deed_ints($m), $now);
    $d = $d === null ? null : deed_ints($d);
    $will = $d === null ? deed_home($userid) : $d['will'];
    $house = e(deed_name($will));
    if (deed_collect($userid, $m['weekly'])) {
        $left = max(0, $m['all'] - $m['weekly']);
        $db->exec('UPDATE `v4_mortgages` SET `owed` = ?, `since` = ?, `due` = ?, `missed` = 0, `state` = ? WHERE `id` = ?', [$left, $now, $now + MCC_MORTGAGE_WEEK, $left === 0 ? 'paid' : 'on', $id]);
        event_add($userid, $left === 0 ? "The last of the mortgage on the {$house} is paid. The deed is in the post." : 'The bank took ' . money_formatter($m['weekly']) . " for the {$house}. " . money_formatter($left) . " to go. <a href='deeds.php?at=bank'>The mortgage</a>");
        return true;
    }
    if ($m['missed'] < 2) {
        $fine = (int)ceil($m['owed'] / 100);
        $db->exec('UPDATE `v4_mortgages` SET `owed` = ?, `since` = ?, `due` = ?, `missed` = `missed` + 1 WHERE `id` = ?', [$m['all'] + $fine, $now, $now + MCC_MORTGAGE_GRACE, $id]);
        event_add($userid, ($m['missed'] === 0 ? 'The bank came for ' . money_formatter($m['weekly']) . " for the {$house} and it was not there. It has added " . money_formatter($fine) . ' and will ask again in three days.'
            : "A last letter about the {$house}. If " . money_formatter($m['weekly'] + $fine) . ' is not there in three days, the bank sells it.') . " <a href='deeds.php?at=bank'>Pay it</a>");
        if ($m['missed'] === 1 && $d !== null && $d['tenant'] !== null && $d['ends'] > $now + MCC_LEASE_NOTICE) {
            $db->exec('UPDATE `v4_deeds` SET `ends` = ?, `told` = 1, `listed` = 0 WHERE `id` = ?', [$now + MCC_LEASE_NOTICE, $d['id']]);
            event_add($d['tenant'], "The bank may take the {$house} from its owner. You have three days there, and what you paid ahead comes back. <a href='deeds.php?at=board'>Look for another</a>");
        }
        return true;
    }
    // the bank sells it, at what such a house costs now
    $price = deed_price($will);
    if ($price === null) {
        return false;                              // not while nobody can say what it is worth: the next hour asks again
    }
    if ($d !== null) {
        $d['tenant'] !== null && deed_over($d, 'bank');
        $db->exec('DELETE FROM `v4_deeds` WHERE `id` = ?', [$d['id']]);
    } else {
        deed_set_home($userid, 100);
    }
    $got = intdiv($price * MCC_MORTGAGE_SALE, 100);
    $back = max(0, $got - $m['all']);
    $back > 0 && wallet_give($userid, 'money', $back);
    $db->exec("UPDATE `v4_mortgages` SET `state` = 'taken', `since` = ?, `owed` = 0 WHERE `id` = ?", [$now, $id]);
    event_add($userid, "The bank has sold the {$house} for " . money_formatter($got) . ', kept the ' . money_formatter($m['all']) . ' it was owed' . ($back > 0 ? ' and given you the other ' . money_formatter($back) : '') . '.' . ($d === null ? ' You are back in the ' . e(deed_name(100)) . '. Your things are in storage, all of them.' : ''));
    return true;
}
