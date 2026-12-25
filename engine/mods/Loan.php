<?php
declare(strict_types=1);

/**
 * The loan shark. Cash now, more back later. One loan at a time, up to a ceiling that rises with level.
 *
 * Interest is added each day on what was borrowed. Pay back any amount at any time. A loan left unpaid past its
 * term is collected the hard way: the shark's men take what they can find in the player's pocket and bank, and if
 * that does not clear the debt the player goes to hospital and the debt stands.
 *
 * A WAY OUT. Interest is added for MCC_LOAN_GROWS days and no longer: at the ordinary rate the debt stops at twice what was
 * borrowed, however long somebody has been gone. And from two days before a loan is due he can be talked to, before his men
 * come or after:
 *   Another week     once a loan, at a price. The interest goes on.
 *   A share          once a loan, at a higher price. The interest stops that day and his men stay at home for good. A quarter
 *                    of what the player makes at work goes to him, as with a gang's loan (SyndicateLoans.php), and on a day
 *                    they are about he has at least MCC_LOAN_LEAST of what was borrowed, from the pocket and then the bank.
 *                    Whoever has nothing gives nothing. It cannot be broken, so nobody can fail at it.
 *   A favour         ordinary work the game counts anyway, one a day and five a loan. It is paid in debt and never in money, and all of
 *                    them together take off no more than half of what he added.
 * Somebody who has been away a week is told he has heard, and gets a day to come and talk before anybody calls.
 *
 * He lends to somebody he has heard of: level MCC_LOAN_LEVEL, and no longer new in town (MCC_FAIR_NEW_DAYS). And one loan to a person, whatever
 * names he goes by: an account that looks like the player's own (accounts_others()) and owes him already is an answer. An address that a crowd uses
 * says nothing about who is who, so there he has money out to MCC_ACCT_BUSY of them at a time (loan_roof()).
 *
 * More always comes back than went out, so the loan shark takes money out of the game: every price here is on top of a loan
 * that has already cost more than paying it on time.
 */
const MCC_LOAN_MAX_PER_LEVEL = 5000;
const MCC_LOAN_MIN = 500;
const MCC_LOAN_LEVEL = 5;
const MCC_LOAN_DAILY_PERMILLE = 50;       // 5% of the amount borrowed, added each day
const MCC_LOAN_TERM_DAYS = 7;
const MCC_LOAN_HOSPITAL = 60;             // minutes, when the collectors leave unpaid
const MCC_LOAN_GROWS = 20;                // days of interest, and then it stops
const MCC_LOAN_TALK = 2 * 86400;          // this long before it is due he will hear about other ways to pay
const MCC_LOAN_WEEK = 10;                 // percent of what was borrowed, for one more week
const MCC_LOAN_SHARE = 20;                // percent of what was borrowed, for taking a share instead
const MCC_LOAN_CUT = 25;                  // percent of what is made at work, once that is agreed
const MCC_LOAN_LEAST = 3;                 // percent of what was borrowed that he has on a day the player is about
const MCC_LOAN_AWAY = 7 * 86400;          // gone this long, and he waits a day before he sends anybody
const MCC_LOAN_FAVOURS = 5;               // a loan
const MCC_LOAN_FAVOUR = 5;                // percent of what was borrowed that each takes off
const MCC_LOAN_FAVOUR_REST = 20 * 3600;   // between one and the next
/** What he might want done: counter => [how many, what it is, what he says]. All of it is counted anyway, and pays what it always pays. */
const MCC_LOAN_ASKS = [
    'crimes' => [12, '12 crimes that come off', 'There are people who think I have gone soft. Go and be busy where they can see you, and say who you work with.'],
    'encounters' => [5, '5 meetings on the streets', 'Walk about. Talk to whoever stops you. Somebody out there owes me an apology and I would like to know who.'],
    'cars_stolen' => [2, '2 cars stolen', 'A man parks where I like to park. I have asked him nicely, and I have stopped asking nicely.'],
    'gym' => [40, '40 sessions in the gym', 'My tall one has done his back in. Stand in the window of the gym until people stop asking after him.'],
    'fights_won' => [2, '2 fights won', 'Anybody. I do not mind who. I want it said that my friends win.'],
    'missions' => [2, '2 missions finished', 'Finish what you start, twice, where somebody writes it down. I like to be owed by people who finish things.'],
];

function loan_max(int $level): int
{
    return MCC_LOAN_MAX_PER_LEVEL * max(1, $level);
}

/** The player's loan, or null: what is in its row, and 'interest', 'owed' and 'overdue'. */
function loan_of(int $userid, ?int $now = null): ?array
{
    global $db;
    $now ??= time();
    $l = $db->row('SELECT * FROM `v3_loans` WHERE `userid` = ?', [$userid]);
    if ($l === null) {
        return null;
    }
    $favour = (string)$l['favour'];
    unset($l['favour'], $l['userid']);
    return loan_sums(array_map('intval', $l), $userid, $now) + ['favour' => $favour];
}

/** What a loan has come to: 'interest', 'owed' and 'overdue' beside its own figures. */
function loan_sums(array $l, int $userid, int $now): array
{
    $until = ($l['stops'] ?? 0) > 0 ? min($now, $l['stops']) : $now;
    $days = min(MCC_LOAN_GROWS, 1 + intdiv(max(0, $until - $l['taken']), 86400));         // the first day's interest is charged at once
    $l['interest'] = intdiv($l['principal'] * loan_rate_permille($userid) * $days, 1000);
    $l['owed'] = max(0, $l['principal'] + $l['interest'] + ($l['extra'] ?? 0) - ($l['off'] ?? 0) - $l['repaid']);
    $l['overdue'] = $now > ($l['due'] ?? $now);
    return $l;
}

/** Why he does not know somebody well enough to lend to them, or null. $u: level and signedup. */
function loan_bar(array $u, ?int $now = null): ?string
{
    $known = (int)$u['signedup'] + MCC_FAIR_NEW_DAYS * 86400 - ($now ?? time());
    return match (true) {
        (int)$u['level'] < MCC_LOAN_LEVEL => 'He has never heard of you. He lends to people of level ' . MCC_LOAN_LEVEL . ' or higher.',
        $known > 0 => 'You are new in town, and he likes to know where people sleep. Ask him again in ' . fair_left($known) . '.',
        default => null,
    };
}

/** Why he will not lend to somebody, with who else is where they are, or null. $others: accounts_others(). $lock: asked for with their own loan written. */
function loan_roof(int $userid, array $others, bool $lock = false): ?string
{
    global $db;
    if ($others && $db->all('SELECT `userid` FROM `v3_loans` WHERE `userid` IN (' . implode(', ', array_fill(0, count($others), '?')) . ')' . ($lock ? ' FOR UPDATE' : ''), $others)) {
        return 'He has money out at your address already. That comes back first.';
    }
    foreach (loan_crowds($userid) as $home) {
        $out = (int)$db->value('SELECT COUNT(*) FROM `v3_loans` AS `l` INNER JOIN `users` AS `u` ON `u`.`userid` = `l`.`userid` WHERE `l`.`userid` <> ? AND (`u`.`lasthome` = ? OR `u`.`lasthome_login` = ?)
            AND `l`.`userid` NOT IN (SELECT `y`.`userid` FROM `v4_household_members` AS `x` INNER JOIN `v4_household_members` AS `y` ON `y`.`house` = `x`.`house` WHERE `x`.`userid` = ?)', [$userid, $home, $home, $userid], 0);
        if ($out >= MCC_ACCT_BUSY) {
            return 'He has as much money out at your address as he likes to have in one place. Ask him again when some of it has come back.';
        }
    }
    return null;
}

/** The homes of this player's that a crowd uses. */
function loan_crowds(int $userid): array
{
    global $db;
    $homes = accounts_homes($db->row('SELECT `lastip`, `lastip_login` FROM `users` WHERE `userid` = ?', [$userid]) ?? ['lastip' => '', 'lastip_login' => '']);
    return $homes ? array_map('strval', array_keys(accounts_crowds($homes))) : [];
}

function loan_take(int $userid, int $amount, int $level, ?int $now = null): ?string
{
    global $db;
    $now ??= time();
    $terms = fn (int $level): string => 'He will lend you between ' . money_formatter(MCC_LOAN_MIN) . ' and ' . money_formatter(loan_max($level)) . '.';
    if ($amount < MCC_LOAN_MIN || $amount > loan_max($level)) {
        return $terms($level);
    }
    $why = loan_bar($db->row('SELECT `level`, `signedup` FROM `users` WHERE `userid` = ?', [$userid]) ?? ['level' => 0, 'signedup' => 0], $now);
    if ($why !== null) {
        return $why;
    }
    $others = accounts_others($userid);
    // everybody at a crowd's address waits behind one of them, the same one for all, so that each sees the loans before theirs
    $first = array_map(fn (string $home): int => (int)$db->value('SELECT MIN(`n`) FROM (SELECT MIN(`userid`) AS `n` FROM `users` WHERE `lasthome` = ? UNION ALL SELECT MIN(`userid`) FROM `users` WHERE `lasthome_login` = ?) AS `x`', [$home, $home], 0), loan_crowds($userid));
    $why = 'You already owe him. Pay that back first.';
    $ok = $db->attempt(function () use ($db, $userid, $amount, $now, $level, $others, $first, $terms, &$why) {
        $first && players_lock($userid, ...$first);
        // whoever retired while we waited is level 1 now, and whoever retires next must see this loan
        $live = (int)$db->value('SELECT `level` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid], 0);
        if ($live < $level && $amount > loan_max($live)) {
            $why = $terms($live);
            return false;
        }
        // one loan a player: the primary key refuses a second. The others are looked at once ours is written, so that of two who ask together one sees the other
        $got = $db->exec('INSERT IGNORE INTO `v3_loans` (`userid`, `principal`, `repaid`, `taken`, `due`, `chased`) VALUES (?, ?, 0, ?, ?, 0)', [$userid, $amount, $now, $now + MCC_LOAN_TERM_DAYS * 86400]) === 1;
        if ($got && ($no = loan_roof($userid, $others, true)) !== null) {
            $why = $no;
            return false;
        }
        return $got && wallet_give($userid, 'money', $amount);
    });
    return $ok ? null : $why;
}

/** Pay some or all of it back from the pocket. Returns what was paid, or 0. Never takes more than is owed. */
function loan_repay(int $userid, int $amount, ?int $now = null): int
{
    global $db;
    $paid = 0;
    $db->attempt(function () use ($db, $userid, $amount, $now, &$paid) {
        if ($db->value('SELECT `userid` FROM `v3_loans` WHERE `userid` = ? FOR UPDATE', [$userid]) === null) {
            return false;
        }
        $l = loan_of($userid, $now);
        if ($l['owed'] === 0) {
            $db->exec('DELETE FROM `v3_loans` WHERE `userid` = ?', [$userid]);        // paid already, now that his interest has an end
            return true;
        }
        $pay = min($amount, $l['owed']);
        if ($pay < 1 || !wallet_take($userid, 'money', $pay)) {
            return false;
        }
        if ($pay >= $l['owed']) {
            $db->exec('DELETE FROM `v3_loans` WHERE `userid` = ?', [$userid]);
        } else {
            $db->exec('UPDATE `v3_loans` SET `repaid` = `repaid` + ?, `since` = `since` + ? WHERE `userid` = ?', [$pay, $pay, $userid]);
        }
        $paid = $pay;
        return true;
    });
    return $paid;
}

/**
 * The collectors call on a player whose loan is past its term, at most once a day. They take what is in the pocket,
 * then the bank, then coins on the exchange, up to what is owed. Returns ['took' => , 'cleared' => bool] or null if there was nothing to do.
 * With a share agreed it is only a boy with a book, who takes the day's least and lays a hand on nobody.
 */
function loan_collect(int $userid, ?int $now = null): ?array
{
    global $db;
    $now ??= time();
    $out = null;
    // the cheap look first: almost every page load ends here without opening a transaction
    if ($db->value('SELECT 1 FROM `v3_loans` WHERE `userid` = ? AND `due` < ? AND `chased` <= ?', [$userid, $now, $now - 86400]) === null) {
        return null;
    }
    $db->attempt(function () use ($db, $userid, $now, &$out) {
        if ($db->value('SELECT `userid` FROM `v3_loans` WHERE `userid` = ? AND `due` < ? AND `chased` <= ? FOR UPDATE', [$userid, $now, $now - 86400]) === null) {
            return false;
        }
        $l = loan_of($userid, $now);
        if ($l['owed'] === 0) {
            $db->exec('DELETE FROM `v3_loans` WHERE `userid` = ?', [$userid]);
            event_add($userid, 'The loan shark has been over his book. He does not add interest for ever, and by that reckoning you have paid him all of it. You owe him nothing.');
            $out = ['took' => 0, 'cleared' => true];
            return true;
        }
        $u = $db->row('SELECT `money`, `bankmoney`, `laston` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        if ($l['share'] === 0 && (int)$u['laston'] > 0 && (int)$u['laston'] < $now - MCC_LOAN_AWAY) {
            $db->exec('UPDATE `v3_loans` SET `chased` = ? WHERE `userid` = ?', [$now, $userid]);
            event_add($userid, 'The loan shark has heard that you are back. You owe him ' . money_formatter($l['owed']) . ". He gives you a day before he sends anybody. <a href='loanshark.php#talk'>Talk to him first</a>");
            return true;
        }
        $want = $l['share'] > 0 ? min($l['owed'], max(0, loan_least($l) - $l['since'])) : $l['owed'];
        $from_pocket = min($want, max(0, (int)$u['money']));
        $from_bank = min($want - $from_pocket, max(0, (int)$u['bankmoney']));
        if ($from_pocket > 0) {
            wallet_take($userid, 'money', $from_pocket);
        }
        if ($from_bank > 0) {
            wallet_take($userid, 'bankmoney', $from_bank);
        }
        if ($l['share'] > 0) {
            $took = $from_pocket + $from_bank;
            $done = $took >= $l['owed'];
            $done ? $db->exec('DELETE FROM `v3_loans` WHERE `userid` = ?', [$userid]) : $db->exec('UPDATE `v3_loans` SET `repaid` = `repaid` + ?, `since` = 0, `chased` = ? WHERE `userid` = ?', [$took, $now, $userid]);
            if ($took > 0) {
                event_add($userid, "The loan shark's boy called with his book and had " . money_formatter($took) . ' for the day. ' . ($done ? 'That was the last of it. You owe him nothing.' : money_formatter($l['owed'] - $took) . ' to go.'));
            }
            $out = ['took' => $took, 'cleared' => $done];
            return true;
        }
        $took = $from_pocket + $from_bank + coins_seize($userid, $l['owed'] - $from_pocket - $from_bank);
        if ($took >= $l['owed']) {
            $db->exec('DELETE FROM `v3_loans` WHERE `userid` = ?', [$userid]);
            event_add($userid, 'The loan shark\'s men came round and took ' . money_formatter($took) . '. Your debt is cleared.');
        } else {
            $db->exec('UPDATE `v3_loans` SET `repaid` = `repaid` + ?, `chased` = ? WHERE `userid` = ?', [$took, $now, $userid]);
            $db->exec('UPDATE `users` SET `hp` = 1, `hospital` = GREATEST(`hospital`, ?), `hospreason` = ? WHERE `userid` = ?', [MCC_LOAN_HOSPITAL, 'Behind on a debt to the loan shark', $userid]);
            event_add($userid, 'The loan shark\'s men came round. They took ' . money_formatter($took) . ' and left you in hospital. You still owe ' . money_formatter($l['owed'] - $took) . ". It need not go on like this: <a href='loanshark.php#talk'>talk to him</a>.");
        }
        $out = ['took' => $took, 'cleared' => $took >= $l['owed']];
        return true;
    });
    return $out;
}

// ---- talking to him

/** Will he hear about another way to pay? From two days before it is due, and at any time after. */
function loan_talks(array $l, ?int $now = null): bool
{
    return $l['share'] > 0 || $l['due'] - ($now ?? time()) <= MCC_LOAN_TALK;
}

/** What he has on a day the player is about, once a share is agreed. */
function loan_least(array $l): int
{
    return max(1, intdiv($l['principal'] * MCC_LOAN_LEAST, 100));
}

/** What a favour would take off now: never more than half of what he added, over the whole loan, so what was borrowed always comes back and more. */
function loan_favour_worth(array $l): int
{
    return max(0, min(intdiv($l['principal'] * MCC_LOAN_FAVOUR, 100), intdiv($l['interest'] + $l['extra'], 2) - $l['off'], $l['owed'] - 1));
}

/** The two favours he has in mind today. The same two all day, whoever asks how often. */
function loan_favours(int $userid, array $l): array
{
    $all = array_keys(MCC_LOAN_ASKS);
    usort($all, fn (string $a, string $b): int => strcmp(md5("{$userid}|{$l['taken']}|{$l['fav_done']}|{$a}"), md5("{$userid}|{$l['taken']}|{$l['fav_done']}|{$b}")));
    return array_slice($all, 0, 2);
}

/** Do something to a loan while it is held: $work gets it as it stands and returns why not, or null when it is done. */
function loan_deal(int $userid, ?int $now, callable $work): ?string
{
    global $db;
    $now ??= time();
    $why = 'You owe him nothing.';
    $db->attempt(function () use ($db, $userid, $now, $work, &$why): bool {
        if ($db->value('SELECT `userid` FROM `v3_loans` WHERE `userid` = ? FOR UPDATE', [$userid]) === null) {
            return false;
        }
        $l = loan_of($userid, $now);
        $why = loan_talks($l, $now) ? $work($l, $now) : 'You have time yet. He does not haggle with people who have time.';
        return $why === null;
    });
    return $why;
}

/** One more week, at a price. Null when he agrees, or why not. */
function loan_week(int $userid, ?int $now = null): ?string
{
    global $db;
    return loan_deal($userid, $now, function (array $l, int $now) use ($db, $userid): ?string {
        if ($l['week'] > 0 || $l['share'] > 0) {
            return $l['share'] > 0 ? 'He has your word already. A share is a share.' : 'You have had your week. He does not give two.';
        }
        $db->exec('UPDATE `v3_loans` SET `extra` = `extra` + ?, `due` = ?, `week` = 1, `chased` = 0 WHERE `userid` = ?', [intdiv($l['principal'] * MCC_LOAN_WEEK, 100), max($now, $l['due']) + 7 * 86400, $userid]);
        return null;
    });
}

/** A share of what they make until it is paid: the interest stops and his men stay at home. Null when he agrees, or why not. */
function loan_share(int $userid, ?int $now = null): ?string
{
    global $db;
    return loan_deal($userid, $now, function (array $l, int $now) use ($db, $userid): ?string {
        if ($l['share'] > 0) {
            return 'He has your word already.';
        }
        // only what is made after this counts. `due` is now, so that his boy calls once a day the way his men would have (engine/boot.php asks)
        $seen = (int)$db->value('SELECT COALESCE(MAX(`id`), 0) FROM `v3_ledger` WHERE `userid` = ?', [$userid], 0);
        $db->exec('UPDATE `v3_loans` SET `extra` = `extra` + ?, `share` = ?, `stops` = ?, `due` = LEAST(`due`, ?), `chased` = ?, `seen` = ?, `since` = 0 WHERE `userid` = ?', [intdiv($l['principal'] * MCC_LOAN_SHARE, 100), $now, $now, $now - 1, $now, $seen, $userid]);
        return null;
    });
}

/** Say yes to a favour. Null when it is yours, or why not. */
function loan_favour_take(int $userid, string $what, ?int $now = null): ?string
{
    global $db;
    return loan_deal($userid, $now, function (array $l, int $now) use ($db, $userid, $what): ?string {
        $why = match (true) {
            $l['favour'] !== '' => 'One thing at a time. You have not done the last one.',
            $l['fav_done'] >= MCC_LOAN_FAVOURS || loan_favour_worth($l) < 1 => 'He has no more favours to ask. The rest is money.',
            $l['fav_last'] > $now - MCC_LOAN_FAVOUR_REST => 'One a day. Come back tomorrow.',
            !in_array($what, loan_favours($userid, $l), true) => 'That is not what he asked for.',
            default => null,
        };
        $why === null && $db->exec('UPDATE `v3_loans` SET `favour` = ?, `fav_base` = ? WHERE `userid` = ?', [$what, progress_get($userid, $what), $userid]);
        return $why;
    });
}

/** Tell him it is done. $off is what came off the debt. Null when he believes it, or why not. */
function loan_favour_done(int $userid, ?int &$off = null, ?int $now = null): ?string
{
    global $db;
    return loan_deal($userid, $now, function (array $l, int $now) use ($db, $userid, &$off): ?string {
        $off = 0;
        if (!isset(MCC_LOAN_ASKS[$l['favour']])) {
            return 'He has not asked you for anything.';
        }
        if (progress_get($userid, $l['favour']) - $l['fav_base'] < MCC_LOAN_ASKS[$l['favour']][0]) {
            return 'He has people who tell him things. It is not done.';
        }
        $off = loan_favour_worth($l);
        // whoever has just done him one is left alone for a day
        $db->exec("UPDATE `v3_loans` SET `off` = `off` + ?, `favour` = '', `fav_done` = `fav_done` + 1, `fav_last` = ?, `chased` = IF(`share` > 0, `chased`, GREATEST(`chased`, ?)) WHERE `userid` = ?", [$off, $now, $now, $userid]);
        return null;
    });
}

/** Tell him you cannot. There is another tomorrow. */
function loan_favour_drop(int $userid, ?int $now = null): ?string
{
    global $db;
    return loan_deal($userid, $now, function (array $l, int $now) use ($db, $userid): ?string {
        if ($l['favour'] === '') {
            return 'He has not asked you for anything.';
        }
        $db->exec("UPDATE `v3_loans` SET `favour` = '', `fav_last` = ? WHERE `userid` = ?", [$now, $userid]);
        return null;
    });
}

/**
 * His part of what somebody has made at work since the last time, out of what is in their pocket. The same reading of the ledger, and
 * the same list of what counts as work, as a gang's loan (debt_collect). Returns what was taken.
 */
function loan_share_take(int $userid): int
{
    global $db;
    $took = 0;
    $db->attempt(function () use ($db, $userid, &$took): bool {
        $took = 0;
        if ($db->value('SELECT `userid` FROM `v3_loans` WHERE `userid` = ? AND `share` > 0 FOR UPDATE', [$userid]) === null) {
            return false;
        }
        $l = loan_of($userid);
        $has = (int)$db->value('SELECT `money` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid], 0);
        $made = $db->row("SELECT COALESCE(SUM(`delta`), 0) AS `sum`, COALESCE(MAX(`id`), 0) AS `last` FROM `v3_ledger` WHERE `userid` = ? AND `id` > ? AND `wallet` = 'money' AND `delta` > 0 AND `page` IN ('" . implode("', '", MCC_DEBT_WORK) . "')", [$userid, $l['seen']]);
        if ((int)$made['sum'] === 0) {
            return false;
        }
        $take = max(0, min(intdiv((int)$made['sum'] * MCC_LOAN_CUT, 100), $l['owed'], $has));
        if ($take > 0 && !ledger_as('loan', fn () => wallet_take($userid, 'money', $take))) {
            return false;
        }
        $db->exec('UPDATE `v3_loans` SET `seen` = ?, `repaid` = `repaid` + ?, `since` = `since` + ? WHERE `userid` = ?', [(int)$made['last'], $take, $take, $userid]);
        if ($take >= $l['owed']) {
            $db->exec('DELETE FROM `v3_loans` WHERE `userid` = ?', [$userid]);
            event_add($userid, 'That was the last of it. The loan shark has crossed your name out, slowly, and says his door is always open.');
        }
        $took = $take;
        return true;
    });
    return $took;
}

/** Something was done by somebody who has agreed to a share (engine/boot.php knows from the player's own row): settled once the page is finished and its money is paid. */
progress_listen(function (int $userid, string $stat, int $added): void {
    static $on = false;
    if ($on || (int)($GLOBALS['mcc_loan_share'] ?? 0) !== $userid) {
        return;
    }
    $on = true;
    register_shutdown_function(fn () => backstage(fn () => loan_share_take($userid)));
});

/** The daily interest this player is charged, in thousandths: the standard rate, less their merit upgrade. */
function loan_rate_permille(int $userid): int
{
    return function_exists('merit_rate') ? merit_rate($userid, 'loan', MCC_LOAN_DAILY_PERMILLE) : MCC_LOAN_DAILY_PERMILLE;
}
