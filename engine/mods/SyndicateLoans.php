<?php
declare(strict_types=1);

/**
 * Money lent from a gang's vault, and the vault's book.
 *
 * The president says whether the gang lends, how much, for how long and at what price. A member asks; somebody with the power
 * to lend says yes or no. What is lent leaves the vault through gang_spend(), like any payment: a rank with a daily limit has
 * one limit for both together, so the power to lend adds nothing to what that person could take out. Only the president can say
 * yes to their own request.
 *
 * What somebody can ever owe is fixed when they ask: the sum, the interest once (never on interest), and a late charge once.
 * It is paid back by hand, in any amount, and, if they agreed to it, by a share of what they make at work, taken from the money in
 * their pocket and never more than is there. Being late, or leaving, does not add anything beyond that charge: it raises the
 * share taken to a fifth, and the armoury stops lending to them. After sixty days it is struck off, and nobody is chased for ever.
 *
 * One debt at a time, to one gang. It stays with somebody who leaves, and they can pay it from anywhere.
 */
const MCC_DEBT_MOST = 50000000;            // the most a gang can lend to one person
const MCC_DEBT_DAYS = [1, 30];
const MCC_DEBT_RATE = 25;                  // percent, once
const MCC_DEBT_LATE = 15;                  // percent of the sum, once
const MCC_DEBT_CUT = 50;                   // the largest share of their earnings somebody can offer
const MCC_DEBT_LATE_CUT = 20;              // the least that is taken once they are late, or gone
const MCC_DEBT_OVER = 60;                  // days after it was due
const MCC_DEBT_AGAIN = 3;                  // days between reminders, three of them
const MCC_VAULT_BOOK_DAYS = 90;
/** The pages where a player works for money. Sales, gifts, winnings at the tables, the bank and the gang itself do not count. */
const MCC_DEBT_WORK = ['docrime.php', 'criminal.php', 'heist.php', 'job.php', 'missions.php', 'daily.php', 'streets.php', 'motors.php', 'hunter.php', 'port.php', 'corner.php', 'club.php', 'phone.php', 'score.php', 'nightwork.php', 'train.php', 'cases.php',
    'under.php', 'outfit.php', 'still.php', 'dirt.php', 'business.php', 'chase.php', 'bounties.php', 'wanted.php', 'crisis.php', 'attack.php', 'saga.php', 'operation', 'jobs'];
const MCC_VAULT_KINDS = ['in' => 'put in', 'pay' => 'paid out', 'loan' => 'lent', 'back' => 'paid back', 'build' => 'builders', 'room' => 'more places', 'op' => 'an operation', 'hire' => 'hired hands', 'take' => 'the take', 'prize' => 'a contest', 'war' => 'a war', 'goal' => 'the week\'s goal', 'ladder' => 'the ladder', 'house' => 'the table', 'order' => 'an order', 'slate' => 'the slate', 'cover' => 'envelopes', 'robbery' => 'a robbery', 'robbed' => 'robbed', 'fine' => 'the police', 'other' => 'something else'];

/* ---- the vault's book ---- */

/** One line for a change to a vault. vault_take() and vault_give() call it, so nothing moves without one; vault_why() says who and why beforehand. */
function vault_note(int $gang, int $money, int $crystals): void
{
    global $db;
    [$kind, $who, $other] = $GLOBALS['mcc_vault_why'] ?? ['other', 0, 0];
    unset($GLOBALS['mcc_vault_why']);
    $db->insert('v4_gang_book', ['gang' => $gang, 'at' => time(), 'kind' => $kind, 'userid' => $who, 'other' => $other, 'money' => $money, 'crystals' => $crystals]);
}

/** The book, newest first. $way: 'in', 'out' or '' for both. */
function vault_book(int $gang, string $way = '', int $limit = 40, int $offset = 0): array
{
    global $db;
    $where = ['in' => ' AND (`b`.`money` > 0 OR `b`.`crystals` > 0)', 'out' => ' AND (`b`.`money` < 0 OR `b`.`crystals` < 0)'][$way] ?? '';
    return $db->all("SELECT `b`.*, `u`.`username`, `o`.`username` AS `other_name` FROM `v4_gang_book` AS `b` LEFT JOIN `users` AS `u` ON `u`.`userid` = `b`.`userid` LEFT JOIN `users` AS `o` ON `o`.`userid` = `b`.`other`
        WHERE `b`.`gang` = ?{$where} ORDER BY `b`.`id` DESC LIMIT " . max(1, min(100, $limit)) . ' OFFSET ' . max(0, $offset), [$gang]);
}

/** Who put in and who was given what in the last days: userid => ['in', 'out', 'lent', 'back']. Members only, those who moved the most first. */
function vault_shares(int $gang, int $days = 30): array
{
    global $db;
    $out = [];
    foreach ($db->all("SELECT `b`.`kind`, IF(`b`.`kind` IN ('pay', 'loan'), `b`.`other`, `b`.`userid`) AS `who`, SUM(ABS(`b`.`money`)) AS `sum`, `u`.`username` FROM `v4_gang_book` AS `b` INNER JOIN `users` AS `u` ON `u`.`userid` = IF(`b`.`kind` IN ('pay', 'loan'), `b`.`other`, `b`.`userid`)
        WHERE `b`.`gang` = ? AND `b`.`at` >= ? AND `b`.`kind` IN ('in', 'pay', 'loan', 'back') AND `u`.`gang` = ? GROUP BY `b`.`kind`, `who`, `u`.`username`", [$gang, time() - $days * 86400, $gang]) as $r) {
        $out[(int)$r['who']] ??= ['name' => $r['username'], 'in' => 0, 'pay' => 0, 'loan' => 0, 'back' => 0];
        $out[(int)$r['who']][$r['kind']] = (int)$r['sum'];
    }
    uasort($out, fn (array $a, array $b): int => $b['in'] + $b['pay'] <=> $a['in'] + $a['pay']);
    return $out;
}

/* ---- the terms ---- */

/** What the president has decided: open, each, total, days, rate, late, wait. A gang that has decided nothing does not lend. */
function lending_terms(int $gang): array
{
    global $db;
    return array_map('intval', $db->row('SELECT `open`, `each`, `total`, `days`, `rate`, `late`, `wait` FROM `v4_gang_lending` WHERE `gang` = ?', [$gang]) ?? ['open' => 0, 'each' => 0, 'total' => 0, 'days' => 7, 'rate' => 0, 'late' => 0, 'wait' => 2]);
}

function lending_set(int $gang, int $by, array $t): array
{
    global $db;
    return gang_act($gang, $by, 'president', function (array $g, array $people) use ($db, $gang, $by, $t) {
        if ($t['open'] === 1 && ($t['each'] < 1 || $t['total'] < $t['each'] || $t['each'] > MCC_DEBT_MOST || $t['total'] > MCC_GANG_MAX)) {
            gang_refuse('Say how much one person can borrow, and how much can be out in all, which is at least as much.');
        }
        if ($t['days'] < MCC_DEBT_DAYS[0] || $t['days'] > MCC_DEBT_DAYS[1] || $t['rate'] < 0 || $t['rate'] > MCC_DEBT_RATE || $t['late'] < 0 || $t['late'] > MCC_DEBT_LATE || $t['wait'] < 0 || $t['wait'] > 30) {
            gang_refuse('A loan is for ' . MCC_DEBT_DAYS[0] . ' to ' . MCC_DEBT_DAYS[1] . ' days, at up to ' . MCC_DEBT_RATE . '%, and up to ' . MCC_DEBT_LATE . '% for being late.');
        }
        $row = ['gang' => $gang, 'open' => $t['open'] === 1 ? 1 : 0, 'each' => max(0, $t['each']), 'total' => max(0, $t['total'])] + array_intersect_key($t, ['days' => 1, 'rate' => 1, 'late' => 1, 'wait' => 1]);
        $db->run('REPLACE INTO `v4_gang_lending` (`gang`, `open`, `each`, `total`, `days`, `rate`, `late`, `wait`) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', [$gang, $row['open'], $row['each'], $row['total'], $t['days'], $t['rate'], $t['late'], $t['wait']]);
        gang_log($gang, gang_player_link($by, $people[$by]['username']) . ($row['open'] ? ' set the terms for loans: up to ' . money_formatter($row['each']) . " each, for {$t['days']} days, at {$t['rate']}%." : ' stopped the lending.'));
        return [];
    });
}

/* ---- a debt ---- */

/** All that is still owed on it. */
function debt_left(array $d): int
{
    return max(0, (int)$d['sum'] + (int)$d['fee'] + (int)$d['late'] - (int)$d['paid']);
}

/** The one debt somebody has, or is asking for, whoever it is with; the gang's name comes with it. */
function debt_of(int $userid): ?array
{
    global $db;
    return $db->row('SELECT `d`.*, `g`.`gangNAME`, `g`.`gangID` FROM `v4_gang_debts` AS `d` LEFT JOIN `gangs` AS `g` ON `g`.`gangID` = `d`.`gang` WHERE `d`.`userid` = ? AND `d`.`live` = 1', [$userid]);
}

/** The gang's own: those asked for and owed first, then the last that ended. */
function debt_book(int $gang, int $past = 15): array
{
    global $db;
    $sql = 'SELECT `d`.*, `u`.`username`, `u`.`gang` AS `now_in`, `l`.`username` AS `lender_name` FROM `v4_gang_debts` AS `d` LEFT JOIN `users` AS `u` ON `u`.`userid` = `d`.`userid` LEFT JOIN `users` AS `l` ON `l`.`userid` = `d`.`lender` WHERE `d`.`gang` = ? AND ';
    return ['live' => $db->all($sql . '`d`.`live` = 1 ORDER BY `d`.`due`, `d`.`id` LIMIT 100', [$gang]), 'past' => $db->all($sql . "`d`.`live` IS NULL AND `d`.`state` IN ('paid', 'struck', 'lost') ORDER BY `d`.`ended` DESC, `d`.`id` DESC LIMIT " . max(1, min(50, $past)), [$gang])];
}

function debt_ask(int $gang, int $me, int $sum, int $cut, string $why): array
{
    global $db;
    return gang_act($gang, $me, 'member', function (array $g, array $people) use ($db, $gang, $me, $sum, $cut, $why) {
        $t = lending_terms($gang);
        if ($t['open'] !== 1) {
            gang_refuse('The gang does not lend money.');
        }
        if ($sum < 1 || $sum > $t['each']) {
            gang_refuse('A loan here is for anything up to ' . money_formatter($t['each']) . '.');
        }
        if ($cut < 0 || $cut > MCC_DEBT_CUT) {
            gang_refuse('You can offer up to ' . MCC_DEBT_CUT . '% of what you make.');
        }
        if ((int)$people[$me]['daysingang'] < $t['wait'] && (int)$g['gangPRESIDENT'] !== $me) {
            gang_refuse('You have to have been here ' . $t['wait'] . ' ' . ($t['wait'] === 1 ? 'day' : 'days') . ' first.');
        }
        $has = debt_of($me);
        if ($has !== null) {
            gang_refuse($has['state'] === 'asked' ? 'You have asked already. Wait for an answer, or take it back.' : 'You owe money already. That comes first.');
        }
        $db->insert('v4_gang_debts', ['gang' => $gang, 'userid' => $me, 'sum' => $sum, 'fee' => (int)ceil($sum * $t['rate'] / 100), 'cut' => $cut, 'days' => $t['days'], 'rate' => $t['rate'], 'extra' => $t['late'], 'why' => substr($why, 0, 200), 'asked' => time()]);
        // whoever can say yes hears about it, and nobody else has to
        $can = array_map('intval', array_column($db->all("SELECT `p`.`userid` FROM `v4_gang_posts` AS `p` INNER JOIN `v4_gang_ranks` AS `r` ON `r`.`id` = `p`.`rank` WHERE `p`.`gang` = ? AND FIND_IN_SET('lend', `r`.`can`) > 0", [$gang]), 'userid'));
        foreach (array_unique([(int)$g['gangPRESIDENT'], (int)$g['gangVICEPRES'], ...$can]) as $id) {
            if ($id > 0 && $id !== $me) {
                event_add($id, gang_player_link($me, $people[$me]['username']) . ' would like to borrow ' . money_formatter($sum) . " from the vault. <a href='yourgang.php?action=loans'>Yes or no?</a>");
            }
        }
        return ['sum' => $sum];
    });
}

/** Take back a request that nobody has answered. */
function debt_unask(int $gang, int $me): array
{
    global $db;
    return gang_act($gang, $me, 'member', function () use ($db, $me) {
        if ($db->exec("UPDATE `v4_gang_debts` SET `live` = NULL, `state` = 'no', `ended` = ? WHERE `userid` = ? AND `live` = 1 AND `state` = 'asked'", [time(), $me]) !== 1) {
            gang_refuse('There is nothing to take back. Somebody may have answered.');
        }
        return [];
    });
}

/** Say yes, and the money changes hands; or no. */
function debt_answer(int $gang, int $by, int $id, bool $yes): array
{
    global $db;
    $who = (int)$db->value('SELECT `userid` FROM `v4_gang_debts` WHERE `id` = ? AND `gang` = ?', [$id, $gang], 0);
    return gang_act($gang, $by, 'lend', function (array $g, array $people, array $gangs, array $powers) use ($db, $gang, $by, $id, $yes, $who) {
        $d = $db->row("SELECT * FROM `v4_gang_debts` WHERE `id` = ? AND `gang` = ? AND `live` = 1 AND `state` = 'asked' FOR UPDATE", [$id, $gang]);
        if ($d === null || (int)($people[$who]['gang'] ?? 0) !== $gang) {
            gang_refuse('Nobody is asking for that any more.');
        }
        $by_link = gang_player_link($by, $people[$by]['username']);
        $sum = (int)$d['sum'];
        if (!$yes) {
            $db->exec("UPDATE `v4_gang_debts` SET `live` = NULL, `state` = 'no', `lender` = ?, `ended` = ? WHERE `id` = ?", [$by, time(), $id]);
            if ($who !== $by) {
                event_add($who, "{$by_link} said no to your loan of " . money_formatter($sum) . '.');
            }
            return ['who' => $people[$who]['username'], 'sum' => $sum];
        }
        if ($who === $by && $powers['role'] !== 'president') {
            gang_refuse('Somebody else has to say yes to that one.');
        }
        $t = lending_terms($gang);
        $out = (int)$db->value("SELECT COALESCE(SUM(IF(`paid` >= `sum`, 0, `sum` - `paid`)), 0) FROM `v4_gang_debts` WHERE `gang` = ? AND `live` = 1 AND `state` = 'owed'", [$gang], 0);
        if ($t['open'] !== 1 || $out + $sum > $t['total']) {
            gang_refuse($t['open'] !== 1 ? 'The gang does not lend money any more.' : 'That would put more on loan than the president allows. ' . money_formatter(max(0, $t['total'] - $out)) . ' is left.');
        }
        gang_check_room((int)$people[$who]['money'], $sum, 'They');
        gang_spend($gang, $by, $powers, $sum, 0);
        vault_why('loan', $by, $who);
        if (!vault_take($gang, $sum)) {
            gang_refuse('The vault does not hold that much.');
        }
        ledger_as('loan', fn () => wallet_give($who, 'money', $sum));
        $now = time();
        $due = $now + (int)$d['days'] * 86400;
        // what they made before the money was theirs is not part of it: only what comes after this line of their ledger counts
        $seen = (int)$db->value('SELECT COALESCE(MAX(`id`), 0) FROM `v3_ledger` WHERE `userid` = ?', [$who], 0);
        $next = $due - ((int)$d['days'] > 1 ? 86400 : 0);
        $db->exec("UPDATE `v4_gang_debts` SET `state` = 'owed', `lender` = ?, `given` = ?, `due` = ?, `next` = ?, `told` = ?, `seen` = ? WHERE `id` = ?", [$by, $now, $due, $next, (int)$d['days'] > 1 ? 0 : 1, $seen, $id]);
        syn_book($next);
        gang_log($gang, "{$by_link} lent " . gang_player_link($who, $people[$who]['username']) . ' ' . money_formatter($sum) . ' from the vault, until ' . date('j F', $due) . '.');
        if ($who !== $by) {
            event_add($who, "{$by_link} said yes. " . money_formatter($sum) . ' is yours until ' . date('l j F', $due) . '; then ' . money_formatter(debt_left($d)) . " goes back. <a href='yourgang.php?action=loans'>Your loan</a>");
        }
        return ['who' => $people[$who]['username'], 'sum' => $sum, 'due' => $due];
    }, $who > 0 ? [$who] : []);
}

/** Count a payment that has left the player's pocket, and put it in the vault it is owed to. Call with the player, the gang and the debt locked. Returns what is left. */
function debt_paid(array $d, int $sum): int
{
    global $db;
    [$id, $gang, $who] = [(int)$d['id'], (int)$d['gang'], (int)$d['userid']];
    vault_why('back', $who);
    vault_give($gang, $sum);
    $left = debt_left($d) - $sum;
    $db->exec('UPDATE `v4_gang_debts` SET `paid` = `paid` + ?' . ($left <= 0 ? ", `live` = NULL, `state` = 'paid', `ended` = " . time() : '') . ' WHERE `id` = ?', [$sum, $id]);
    if ($left <= 0) {
        $name = (string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$who], 'Somebody');
        gang_log($gang, gang_player_link($who, $name) . ' has paid back every dollar of ' . money_formatter((int)$d['sum']) . '.');
    }
    return $left;
}

/** Pay some of it back, or all. Works from anywhere, whichever gang the player is in now, and in none. */
function debt_pay(int $me, int $sum): array
{
    global $db;
    try {
        return $db->transaction(function () use ($db, $me, $sum): array {
            $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$me]);
            $gang = (int)$db->value("SELECT `gang` FROM `v4_gang_debts` WHERE `userid` = ? AND `live` = 1 AND `state` = 'owed'", [$me], 0);
            $db->value('SELECT `gangID` FROM `gangs` WHERE `gangID` = ? FOR UPDATE', [$gang]);
            $d = $db->row("SELECT * FROM `v4_gang_debts` WHERE `userid` = ? AND `live` = 1 AND `state` = 'owed' FOR UPDATE", [$me]) ?? gang_refuse('You owe nobody anything.');
            if ($sum < 1) {
                gang_refuse('Say how much, as a plain whole number.');
            }
            $sum = min($sum, debt_left($d));
            if (!ledger_as('loan', fn () => wallet_take($me, 'money', $sum))) {
                gang_refuse('You do not have that much on you.');
            }
            return ['ok' => true, 'sum' => $sum, 'left' => debt_paid($d, $sum)];
        });
    } catch (DomainException $no) {
        return ['ok' => false, 'why' => $no->getMessage()];
    }
}

/** Forgive it, all that is left. */
function debt_strike(int $gang, int $by, int $id): array
{
    global $db;
    $who = (int)$db->value('SELECT `userid` FROM `v4_gang_debts` WHERE `id` = ? AND `gang` = ?', [$id, $gang], 0);
    return gang_act($gang, $by, 'lend', function (array $g, array $people, array $gangs, array $powers) use ($db, $gang, $by, $id, $who) {
        $d = $db->row("SELECT * FROM `v4_gang_debts` WHERE `id` = ? AND `gang` = ? AND `live` = 1 AND `state` = 'owed' FOR UPDATE", [$id, $gang]) ?? gang_refuse('That is settled already.');
        if ($who === $by && $powers['role'] !== 'president') {
            gang_refuse('You cannot forgive yourself.');
        }
        $left = debt_left($d);
        gang_spend($gang, $by, $powers, $left, 0);                 // a gift, however it is written down, and it counts as one
        $db->exec("UPDATE `v4_gang_debts` SET `live` = NULL, `state` = 'struck', `ended` = ? WHERE `id` = ?", [time(), $id]);
        $name = (string)($people[$who]['username'] ?? 'somebody who is gone');
        gang_log($gang, gang_player_link($by, $people[$by]['username']) . ' struck off ' . money_formatter($left) . ' that ' . gang_player_link($who, $name) . ' still owed.');
        if ($who !== $by && isset($people[$who])) {
            event_add($who, 'What you still owed the gang, ' . money_formatter($left) . ', has been struck off.');
        }
        return ['who' => $name, 'left' => $left];
    }, $who > 0 ? [$who] : []);
}

/** Is this player late with money they owe this gang? The armoury asks. */
function debt_late(int $gang, int $userid): bool
{
    global $db;
    return $db->value("SELECT 1 FROM `v4_gang_debts` WHERE `userid` = ? AND `live` = 1 AND `gang` = ? AND `state` = 'owed' AND `due` < ?", [$userid, $gang, time()]) !== null;
}

/** The share of what they make that goes towards it now. */
function debt_cut(array $d): int
{
    return (int)$d['due'] < time() || (int)$d['gone'] > 0 ? max((int)$d['cut'], MCC_DEBT_LATE_CUT) : (int)$d['cut'];
}

/** Somebody has left, or been thrown out. A request falls away; a debt goes with them, with what they agreed to. Called by gang_remove(). */
function debt_gone(int $gang, int $who): void
{
    global $db;
    $db->exec("UPDATE `v4_gang_debts` SET `live` = NULL, `state` = 'no', `ended` = ? WHERE `userid` = ? AND `gang` = ? AND `live` = 1 AND `state` = 'asked'", [time(), $who, $gang]);
    if ($db->exec("UPDATE `v4_gang_debts` SET `gone` = ? WHERE `userid` = ? AND `gang` = ? AND `live` = 1 AND `state` = 'owed'", [time(), $who, $gang]) === 1) {
        event_add($who, "You still owe your old gang money, and it goes with you: <a href='yourgang.php?action=loans'>what is left, and how to pay it</a>. Until it is settled, " . MCC_DEBT_LATE_CUT . '% of what you make goes towards it.');
    }
}

/** A debt whose next moment has come: a word the day before, the day itself, a few reminders, and in the end it is struck off. */
function debt_due(int $id): void
{
    global $db;
    $was = $db->row('SELECT `userid`, `gang` FROM `v4_gang_debts` WHERE `id` = ?', [$id]);
    $db->transaction(function () use ($db, $id, $was): void {
        $u = $db->row('SELECT `userid`, `username` FROM `users` WHERE `userid` = ? FOR UPDATE', [(int)$was['userid']]);
        $g = $db->row('SELECT * FROM `gangs` WHERE `gangID` = ? FOR UPDATE', [(int)$was['gang']]);
        $d = $db->row("SELECT * FROM `v4_gang_debts` WHERE `id` = ? AND `live` = 1 AND `state` = 'owed' AND `next` <= ? FOR UPDATE", [$id, time()]);
        if ($d === null) {
            return;
        }
        [$left, $told, $due, $now] = [debt_left($d), (int)$d['told'], (int)$d['due'], time()];
        if ($u === null || $g === null || $now >= $due + MCC_DEBT_OVER * 86400) {
            $db->exec("UPDATE `v4_gang_debts` SET `live` = NULL, `state` = 'lost', `ended` = ? WHERE `id` = ?", [$now, $id]);
            if ($u !== null && $g !== null) {
                event_add((int)$u['userid'], "{$g['gangNAME']} have given up on the " . money_formatter($left) . ' you owed them. It is over.');
                gang_log((int)$g['gangID'], gang_player_link((int)$u['userid'], $u['username']) . ' never paid back ' . money_formatter($left) . '. Nobody expects it now.');
            }
            return;
        }
        $link = "<a href='yourgang.php?action=loans'>Pay it back</a>";
        $late = 0;
        if ($now < $due) {
            event_add((int)$u['userid'], money_formatter($left) . " is due to {$g['gangNAME']} by " . date('l, H:i', $due) . ". {$link}");
            [$next, $told] = [$due, 1];
        } elseif ($told <= 1) {
            $late = (int)ceil((int)$d['sum'] * (int)$d['extra'] / 100);
            event_add((int)$u['userid'], 'You are late with ' . money_formatter($left + $late) . " for {$g['gangNAME']}" . ($late > 0 ? ', ' . money_formatter($late) . ' of it for being late. It will not grow any more than that' : '') . '. From now on ' . max((int)$d['cut'], MCC_DEBT_LATE_CUT) . "% of what you make goes towards it. {$link}");
            gang_log((int)$g['gangID'], gang_player_link((int)$u['userid'], $u['username']) . ' is late with ' . money_formatter($left + $late) . '.');
            if ((int)$g['gangPRESIDENT'] !== (int)$u['userid']) {
                event_add((int)$g['gangPRESIDENT'], gang_player_link((int)$u['userid'], $u['username']) . ' is late with ' . money_formatter($left + $late) . " from the vault. <a href='yourgang.php?action=loans'>The loans</a>");
            }
            [$next, $told] = [$now + MCC_DEBT_AGAIN * 86400, 2];
        } else {
            event_add((int)$u['userid'], 'You still owe ' . money_formatter($left) . " to {$g['gangNAME']}. {$link}");
            $told++;
            $next = $told >= 5 ? $due + MCC_DEBT_OVER * 86400 : $now + MCC_DEBT_AGAIN * 86400;
        }
        $db->exec('UPDATE `v4_gang_debts` SET `late` = `late` + ?, `told` = ?, `next` = ? WHERE `id` = ?', [$late, $told, $next, $id]);
    });
}

/* ---- a share of what they make ---- */

/**
 * Take the agreed share of what somebody has made at work since the last time, out of what is in their pocket. Everything a player
 * makes is a line of their own ledger with the page it happened on, so no page had to be told about loans. Returns what was taken.
 */
function debt_collect(int $userid): int
{
    global $db;
    $d = $db->row("SELECT `id`, `gang`, `cut`, `due`, `gone` FROM `v4_gang_debts` WHERE `userid` = ? AND `live` = 1 AND `state` = 'owed'", [$userid]);
    if ($d === null || debt_cut($d) === 0) {
        return 0;
    }
    return (int)$db->transaction(function () use ($db, $userid, $d): int {
        $has = (int)$db->value('SELECT `money` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid], 0);
        $db->value('SELECT `gangID` FROM `gangs` WHERE `gangID` = ? FOR UPDATE', [(int)$d['gang']]);
        $d = $db->row("SELECT * FROM `v4_gang_debts` WHERE `id` = ? AND `live` = 1 AND `state` = 'owed' FOR UPDATE", [(int)$d['id']]);
        if ($d === null) {
            return 0;
        }
        $made = $db->row("SELECT COALESCE(SUM(`delta`), 0) AS `sum`, COALESCE(MAX(`id`), 0) AS `last` FROM `v3_ledger` WHERE `userid` = ? AND `id` > ? AND `wallet` = 'money' AND `delta` > 0 AND `page` IN ('" . implode("', '", MCC_DEBT_WORK) . "')", [$userid, (int)$d['seen']]);
        if ((int)$made['sum'] === 0) {
            return 0;
        }
        $take = min(intdiv((int)$made['sum'] * debt_cut($d), 100), debt_left($d), max(0, $has));
        $db->exec('UPDATE `v4_gang_debts` SET `seen` = ? WHERE `id` = ?', [(int)$made['last'], (int)$d['id']]);
        if ($take < 1) {
            return 0;
        }
        $GLOBALS['mcc_ledger_page'] = 'loan';
        $ok = wallet_take($userid, 'money', $take);
        unset($GLOBALS['mcc_ledger_page']);
        if ($ok && debt_paid($d, $take) <= 0) {
            event_add($userid, 'That was the last of it: your loan is paid back.');
        }
        return $ok ? $take : 0;
    });
}

/** Something was done: see to it once the page is finished and its money is paid, outside whatever it was in the middle of. */
progress_listen(function (int $userid, string $stat, int $added): void {
    static $on = [];
    if (isset($on[$userid]) || PHP_SAPI === 'cli') {
        return;
    }
    $on[$userid] = true;
    register_shutdown_function(fn () => backstage(fn () => debt_collect($userid)));
});
