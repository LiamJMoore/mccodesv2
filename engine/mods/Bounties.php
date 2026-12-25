<?php
declare(strict_types=1);

/**
 * Bounties and the hitlist. Put money on another player's head; whoever beats them in a fight and mugs or
 * hospitalises them collects it. (Leaving them outside the hospital is mercy, and mercy is not paid.)
 *
 * The money leaves the placer's pocket when the bounty is placed and is held by the game until it is collected or
 * withdrawn, so a bounty can always be paid. The fee is not refunded: it is the price of using the service and
 * takes money out of the game.
 *
 * A PRICE HAS A REASON. Whoever places one can put a reason on the poster, from what the game has on record between the two (bounty_reasons()); it is
 * never typed. A price with a reason stays up longer and costs more to be rid of. Unnamed, the poster only says that they know what they did.
 *
 * AND AN ANSWER. Half of the fee is kept for the hunted. Each hunter who comes and loses pays them a share of it, once, and after MCC_BOUNTY_SEEN
 * of them the price is outlived. They can dare people to come, or pay to have it taken down. That money leaves the game: whoever
 * placed it gets back what they put up and no more, so nobody can be squeezed for profit. A price nobody collects comes down by itself, and since whoever
 * placed it may be away, what comes back goes to their bank if they have an account there and not to a pocket anybody can go through.
 */
const MCC_BOUNTY_MIN = 1000;          // smallest bounty
const MCC_BOUNTY_MAX = 100000000;     // largest single bounty
const MCC_BOUNTY_FEE_PERCENT = 10;    // charged on top, never refunded
const MCC_BOUNTY_OPEN_LIMIT = 10;     // open bounties one player may have at a time
const MCC_BOUNTY_REASONS = ['house', 'beat', 'mug', 'war'];
const MCC_BOUNTY_LOOK = 14;           // days back a reason may lie
const MCC_BOUNTY_DAYS = [14, 30];     // how long one stays up without a reason, and with one
const MCC_BOUNTY_OFF = [25, 50];      // percent of the price it costs the hunted to have it taken down, without a reason and with one
const MCC_BOUNTY_AGAIN = 7;           // days before the same person can place another on somebody who got out from under theirs
const MCC_BOUNTY_PURSE = 2;           // one part in this many of the fee is kept for the hunted
const MCC_BOUNTY_SEEN = [5, 3];       // hunters to see off before it comes down, and with a dare out
const MCC_BOUNTY_MATCH = 0.6;         // of the level of the hunted a hunter must have to count
const MCC_BOUNTY_DARE = 24;           // hours a dare stands

function bounty_fee(int $amount): int
{
    return (int)ceil($amount * MCC_BOUNTY_FEE_PERCENT / 100);
}

/** How often, in words: "once", "twice", "4 times". */
function bounty_times(int $n): string
{
    return [1 => 'once', 2 => 'twice'][$n] ?? "{$n} times";
}

/**
 * What the game itself knows this player has against that one: [code => ['n' => its figure, 'say' => as it goes on the poster]], the worst first.
 * Only from the records of fights and break-ins and the list of wars, and only the last MCC_BOUNTY_LOOK days.
 */
function bounty_reasons(int $placer, int $target, ?int $now = null): array
{
    global $db;
    $now ??= time();
    $from = $now - MCC_BOUNTY_LOOK * 86400;
    $r = $db->row("SELECT COALESCE(SUM(`stole` < 0), 0) AS `beat`, COALESCE(SUM(GREATEST(`stole`, 0)), 0) AS `mug`,
            (SELECT COUNT(*) FROM `v4_breakins` WHERE `owner` = ? AND `burglar` = ? AND `state` IN ('hot', 'done') AND `ended` > ? AND `traces` >= ? AND `take` > 0) AS `house`,
            (SELECT `gang` FROM `users` WHERE `userid` = ?) AS `mine`, (SELECT `gang` FROM `users` WHERE `userid` = ?) AS `theirs`
        FROM `attacklogs` WHERE `attacker` = ? AND `attacked` = ? AND `result` = 'won' AND `time` > ?", [$placer, $target, $from, MCC_BREAK_NAME, $placer, $target, $target, $placer, $from]);
    $out = [];
    foreach (['house' => (int)$r['house'], 'beat' => (int)$r['beat'], 'mug' => (int)$r['mug'], 'war' => (int)fight_at_war((int)$r['mine'], (int)$r['theirs'])] as $code => $n) {
        if ($n > 0) {
            $out[$code] = ['n' => $n, 'say' => bounty_says($code, $n)];
        }
    }
    return $out;
}

/** The same thing in several residents' words: it is the only reason they put a price up for, and there may be six of them on the board. */
const MCC_BOUNTY_BEATEN = ['They put me in hospital %s.', 'I have been carried onto the ward because of them, %s.', 'Ask the night nurse. They sent me to her %s.', 'Hospital, %s. The food alone is worth this much.', 'I had a bed on the ward thanks to them, %s.'];

/** What a poster says, in the words of whoever placed it. $n is the figure from when it was placed. Unnamed, it never says what was done: that could give them away. */
function bounty_says(string $code, int $n, bool $anonymous = false): string
{
    if (!in_array($code, MCC_BOUNTY_REASONS, true)) {
        return 'No reason given.';
    }
    return $anonymous ? 'They know what they did.' : match ($code) {
        'house' => 'They broke into my house' . ($n > 1 ? ' ' . bounty_times($n) : '') . '.',
        'beat' => 'They put me in hospital ' . bounty_times($n) . '.',
        'mug' => 'They took ' . money_formatter($n) . ' out of my pocket.',
        default => 'They run with the other side.',
    };
}

/** What it costs the hunted to have one taken down. It goes to the game, and none of it to whoever placed it. */
function bounty_off_price(array $b): int
{
    return (int)ceil((int)$b['amount'] * MCC_BOUNTY_OFF[$b['reason'] !== '' ? 1 : 0] / 100);
}

/**
 * Place a bounty. Returns null when placed, or the reason it was not, in words for the player. Nothing is taken
 * unless the bounty is placed. $reason is a code from bounty_reasons(); one the records do not bear out is left off.
 */
function bounty_place(int $placer, int $target, int $amount, bool $anonymous = false, string $reason = ''): ?string
{
    global $db;
    if ($target === $placer) {
        return 'You cannot put a bounty on yourself.';
    }
    if ($amount < MCC_BOUNTY_MIN || $amount > MCC_BOUNTY_MAX) {
        return 'A bounty must be between ' . money_formatter(MCC_BOUNTY_MIN) . ' and ' . money_formatter(MCC_BOUNTY_MAX) . '.';
    }
    $now = time();
    $them = $db->row('SELECT `u`.`userid`, `u`.`username`, `u`.`signedup`, `u`.`level`, `u`.`money`, `u`.`user_level`, COALESCE(`f`.`broke`, 0) AS `broke` FROM `users` AS `u` LEFT JOIN `v4_fair` AS `f` ON `f`.`userid` = `u`.`userid` WHERE `u`.`userid` = ?', [$target]);
    if ($them === null) {
        return 'There is no such player.';
    }
    $new = fair_new_until($them, (int)$them['broke'], $now);
    if ($new > 0) {
        return "{$them['username']} is new in town. Nobody will put up a poster for another " . fair_left($new - $now) . ', unless they start on somebody first.';
    }
    $why = $reason === '' ? null : (bounty_reasons($placer, $target, $now)[$reason] ?? null);
    $fee = bounty_fee($amount);
    $no = '';
    $placed = $db->attempt(function () use ($db, $placer, $target, $them, $amount, $anonymous, $now, $reason, $why, $fee, &$no) {
        $no = 'You do not have ' . money_formatter($amount + $fee) . ' (the bounty plus the ' . MCC_BOUNTY_FEE_PERCENT . '% fee) in your pocket.';
        bounty_lock($placer, $target);
        // both of these are asked with the players held, or several at once would each find room for one more
        if ((int)$db->value("SELECT COUNT(*) FROM `v3_bounties` WHERE `placer` = ? AND `status` = 'open'", [$placer]) >= MCC_BOUNTY_OPEN_LIMIT) {
            $no = 'You already have ' . MCC_BOUNTY_OPEN_LIMIT . ' bounties out. Wait for one to be collected, or withdraw one.';
            return false;
        }
        $over = (int)$db->value("SELECT MAX(`closed`) FROM `v3_bounties` WHERE `placer` = ? AND `target` = ? AND `status` IN ('bought', 'outlived') AND `closed` > ?", [$placer, $target, $now - MCC_BOUNTY_AGAIN * 86400], 0);
        if ($over > 0) {
            $no = "{$them['username']} has just had a price of yours taken down. You can put up another in " . fair_left($over + MCC_BOUNTY_AGAIN * 86400 - $now) . '.';
            return false;
        }
        // a resident who has left the city, or is on the way out this moment, is nobody's to find: the money would hang there for a week
        if ((int)$them['user_level'] === 0 && (int)$db->value('SELECT `state` FROM `v4_residents` WHERE `userid` = ? FOR UPDATE', [$target], 1) !== 1) {
            $no = "{$them['username']} has left the city.";
            return false;
        }
        if (!wallet_take($placer, 'money', $amount + $fee)) {
            return false;
        }
        $purse = intdiv($fee, MCC_BOUNTY_PURSE);
        $db->insert('v3_bounties', ['target' => $target, 'placer' => $placer, 'amount' => $amount, 'anonymous' => $anonymous ? 1 : 0, 'placed' => $now, 'status' => 'open',
            'reason' => $why === null ? '' : $reason, 'reason_n' => $why['n'] ?? 0, 'purse' => $purse, 'purse_all' => $purse, 'ends' => $now + MCC_BOUNTY_DAYS[$why === null ? 0 : 1] * 86400]);
        if ((int)$them['user_level'] !== 0) {
            fair_broke($placer, false);           // nobody hides behind being new and sends others round
        }
        return true;
    });
    return $placed ? null : $no;
}

/** Lock some players, lower number first as everywhere, before any bounty is touched. */
function bounty_lock(int ...$ids): void
{
    global $db;
    sort($ids);
    $db->all('SELECT `userid` FROM `users` WHERE `userid` IN (' . implode(', ', $ids) . ') ORDER BY `userid` FOR UPDATE');
}

/** Take back a bounty nobody has collected. The bounty is refunded; the fee is not. True if it was withdrawn. */
function bounty_withdraw(int $placer, int $bounty_id): bool
{
    global $db;
    return $db->attempt(function () use ($db, $placer, $bounty_id) {
        bounty_lock($placer);
        // open -> withdrawn can happen once, and not after it has been collected
        if ($db->exec("UPDATE `v3_bounties` SET `status` = 'withdrawn', `closed` = ? WHERE `id` = ? AND `placer` = ? AND `status` = 'open'", [time(), $bounty_id, $placer]) !== 1) {
            return false;
        }
        return wallet_give($placer, 'money', (int)$db->value('SELECT `amount` FROM `v3_bounties` WHERE `id` = ?', [$bounty_id]));
    });
}

/** Take an open bounty down for a reason that is not a win over the hunted: 'bought', 'outlived' or 'expired'. The price goes back to whoever placed it, once. In a transaction. */
function bounty_end(array $b, string $how, string $say): bool
{
    global $db;
    if ($db->exec("UPDATE `v3_bounties` SET `status` = ?, `closed` = ? WHERE `id` = ? AND `status` = 'open'", [$how, time(), (int)$b['id']]) !== 1) {
        return false;
    }
    $bank = wallet_give((int)$b['placer'], 'bankmoney', (int)$b['amount']);
    $bank || wallet_give((int)$b['placer'], 'money', (int)$b['amount']);
    event_add((int)$b['placer'], "{$say} The " . money_formatter((int)$b['amount']) . ' you put up is back in your ' . ($bank ? 'bank account' : 'pocket') . ". <a href='bounties.php'>The board</a>");
    return true;
}

/** The hunted pays to have one taken down. Null when it is done, or why not. */
function bounty_buy_off(int $userid, int $bounty_id): ?string
{
    global $db;
    $why = 'That one is off the board already.';
    // read before the transaction, as in deed_change(): what is read inside it must be what is true after the wait
    $placer = (int)$db->value("SELECT `placer` FROM `v3_bounties` WHERE `id` = ? AND `target` = ? AND `status` = 'open'", [$bounty_id, $userid], 0);
    if ($placer === 0) {
        return $why;
    }
    $done = $db->attempt(function () use ($db, $userid, $bounty_id, $placer, &$why): bool {
        bounty_lock($userid, $placer);
        if ($db->value("SELECT 1 FROM `v4_fights` WHERE `ended` = 0 AND `state` = 'won' AND `defender` = ? AND `acted` > ? LIMIT 1", [$userid, time() - MCC_FIGHT_IDLE]) !== null) {
            $why = 'Somebody is standing over you, waiting to be paid for it. It is too late for that.';
            return false;
        }
        $b = $db->row("SELECT * FROM `v3_bounties` WHERE `id` = ? AND `status` = 'open' FOR UPDATE", [$bounty_id]);
        if ($b === null) {
            return false;
        }
        if (!wallet_take($userid, 'money', bounty_off_price($b))) {
            $why = 'That takes ' . money_formatter(bounty_off_price($b)) . ', and you do not have it on you.';
            return false;
        }
        $name = e((string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$userid]));
        return bounty_end($b, 'bought', "<a href='viewuser.php?u={$userid}'>{$name}</a> has paid to have your price on them taken down.");
    });
    return $done ? null : $why;
}

/** Dare the hunters: for MCC_BOUNTY_DARE hours the board says which city they are in and nothing else protects them, and it takes fewer to see the price off. Null, or why not. */
function bounty_dare(int $userid): ?string
{
    global $db;
    $why = null;
    $db->attempt(function () use ($db, $userid, &$why): bool {
        bounty_lock($userid);
        $u = $db->row('SELECT `username`, `hospital`, `jail`, `location` FROM `users` WHERE `userid` = ?', [$userid]);
        $now = time();
        $why = match (true) {
            bounty_on($userid) <= 0 => 'Nobody has put a price on you.',
            fair_row($userid)['dare_to'] > $now => 'They have heard you.',
            (int)$u['hospital'] > 0 || (int)$u['jail'] > 0 => 'Say it standing up. Not from here.',
            travel_of($userid) !== null || island_there($userid) => 'Say it in a city, where they can find you.',
            default => null,
        };
        if ($why !== null) {
            return false;
        }
        fair_broke($userid);
        $db->exec('UPDATE `v4_fair` SET `dare_to` = ? WHERE `userid` = ?', [$now + MCC_BOUNTY_DARE * 3600, $userid]);
        wire_post('fight', $userid, 'has a price of ' . money_formatter(bounty_on($userid)) . ' on their head, and is daring anybody to come for it', (int)$u['location']);
        return true;
    });
    return $why;
}

/**
 * Somebody started on a player with a price on their head, and lost. Called by fight_lose(), in its transaction, both players locked. Each hunter counts
 * once for each price, whatever happens after, and pays the hunted a share of what is left of the fee. Enough of them and it comes down.
 * Not counted: whoever placed it, somebody far weaker, or somebody who shares a device or an address with the hunted. Returns a line for the hunted.
 */
function bounty_seen_off(array $hunter, array $target): string
{
    global $db;
    [$h, $t] = [(int)$hunter['userid'], (int)$target['userid']];
    $open = $db->all("SELECT * FROM `v3_bounties` WHERE `target` = ? AND `status` = 'open' AND `placer` <> ? ORDER BY `id` FOR UPDATE", [$t, $h]);
    if ($open && (int)$hunter['user_level'] === 0) {                 // residents quarrel among themselves all day: that wears down their own prices, not one a player has paid for
        $folk = array_column($db->all('SELECT `userid` FROM `v4_residents` WHERE `userid` IN (' . implode(', ', [$h, ...array_map('intval', array_column($open, 'placer'))]) . ')'), 'userid', 'userid');
        $open = isset($folk[$h]) ? array_filter($open, fn (array $b): bool => isset($folk[$b['placer']])) : $open;
    }
    if (!$open || (int)$hunter['level'] < (int)$target['level'] * MCC_BOUNTY_MATCH || ((int)$hunter['user_level'] !== 0 && !nw_strangers($h, $t))) {
        return '';
    }
    $now = time();
    $need = fair_row($t)['dare_to'] > $now ? MCC_BOUNTY_SEEN[1] : MCC_BOUNTY_SEEN[0];
    $paid = $down = $most = 0;
    $gone = 0;
    foreach ($open as $b) {
        if ($db->exec('INSERT IGNORE INTO `v4_bounty_tries` (`bounty`, `hunter`, `at`) VALUES (?, ?, ?)', [(int)$b['id'], $h, $now]) !== 1) {
            continue;
        }
        $n = (int)$b['seen_off'] + 1;
        $pay = min((int)$b['purse'], intdiv((int)$b['purse_all'], $need));
        $db->exec('UPDATE `v3_bounties` SET `seen_off` = ?, `purse` = `purse` - ? WHERE `id` = ?', [$n, $pay, (int)$b['id']]);
        $paid += $pay;
        $most = max($most, $n);
        if ($n >= $need && bounty_end($b, 'outlived', "<a href='viewuser.php?u={$t}'>" . e($target['username']) . "</a> has seen off {$n} hunters, and nobody else will touch the job.")) {
            $down++;
            $gone += (int)$b['amount'];
        }
    }
    if ($most === 0) {
        return '';
    }
    wallet_give($t, 'money', $paid);
    if ($down > 0) {
        $did = 'has outlived a price of ' . money_formatter($gone) . ' on their head';
        resident_named($target['username']) ? resident_news('price', $t, $did, (int)$target['location'], 2) : wire_post('fight', $t, $did, (int)$target['location']);
    }
    return ' They were after the price on your head' . ($paid > 0 ? ', and seeing them off earned you ' . money_formatter($paid) : '') . '. ' . ($down > 0 ? 'Word is out, and ' . ($down === count($open) ? 'the price has come down.' : ($down === 1 ? 'one of the prices has come down.' : "{$down} of the prices have come down.")) : "That is {$most} of {$need}.");
}

/** Send back what nobody has collected in its time. A few at a go; each comes down once. */
function bounty_sweep(?int $now = null): int
{
    global $db;
    $now ??= time();
    $n = 0;
    foreach ($db->all("SELECT * FROM `v3_bounties` WHERE `status` = 'open' AND `ends` BETWEEN 1 AND ? ORDER BY `ends` LIMIT 30", [$now]) as $b) {
        $n += (int)$db->attempt(function () use ($db, $b): bool {
            bounty_lock((int)$b['placer']);
            $name = e((string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [(int)$b['target']], 'Somebody'));
            return bounty_end($b, 'expired', "Nobody collected your price on <a href='viewuser.php?u={$b['target']}'>{$name}</a>, and the poster has come down.");
        });
    }
    return $n;
}

/** Everybody who has beaten this player lately, for the people they might want on the board: userid, username, level, times, taken. */
function bounty_owed(int $userid, int $limit = 3): array
{
    global $db;
    return $db->all("SELECT `u`.`userid`, `u`.`username`, COUNT(*) AS `times`, SUM(GREATEST(`a`.`stole`, 0)) AS `took` FROM `attacklogs` AS `a` INNER JOIN `users` AS `u` ON `u`.`userid` = `a`.`attacker`
        WHERE `a`.`attacked` = ? AND `a`.`result` = 'won' AND `a`.`time` > ? AND `a`.`attacker` <> ? GROUP BY `u`.`userid`, `u`.`username` ORDER BY `times` DESC, `took` DESC, `u`.`userid` LIMIT " . max(1, $limit), [$userid, time() - MCC_BOUNTY_LOOK * 86400, $userid]);
}

/** Every open price on some players, the biggest first: target => rows with `username` of whoever placed it. One query. */
function bounty_open(array $targets): array
{
    global $db;
    $out = [];
    foreach ($targets ? $db->all("SELECT `b`.*, `u`.`username` FROM `v3_bounties` AS `b` LEFT JOIN `users` AS `u` ON `u`.`userid` = `b`.`placer` WHERE `b`.`status` = 'open' AND `b`.`target` IN (" . implode(', ', array_map('intval', $targets)) . ') ORDER BY `b`.`amount` DESC, `b`.`id` LIMIT 1000') : [] as $b) {
        $out[(int)$b['target']][] = $b;
    }
    return $out;
}

/** On a profile: what is on their head, and why. One query. */
function bounty_note(int $target): string
{
    global $db;
    $b = $db->row("SELECT `b`.`reason`, `b`.`reason_n`, `b`.`anonymous`, `u`.`username`, (SELECT SUM(`x`.`amount`) FROM `v3_bounties` AS `x` WHERE `x`.`target` = ? AND `x`.`status` = 'open') AS `total`
        FROM `v3_bounties` AS `b` LEFT JOIN `users` AS `u` ON `u`.`userid` = `b`.`placer` WHERE `b`.`target` = ? AND `b`.`status` = 'open' ORDER BY `b`.`amount` DESC, `b`.`id` LIMIT 1", [$target, $target]);
    return $b === null ? '' : "<p class='pf-fair'>" . ui_icon('crosshair', 18) . "<span><a href='bounties.php'>" . money_formatter((int)$b['total']) . ' on their head</a>. ' . bounty_quote($b) . '</span></p>';
}

/** The words on a poster with who said them, as HTML. $b: reason, reason_n, anonymous, username (of whoever placed it). */
function bounty_quote(array $b): string
{
    $say = e($b['reason'] === 'beat' && (int)$b['anonymous'] !== 1 && resident_named($b['username']) ? sprintf(MCC_BOUNTY_BEATEN[crc32((string)$b['username']) % count(MCC_BOUNTY_BEATEN)], bounty_times((int)$b['reason_n'])) : bounty_says((string)$b['reason'], (int)$b['reason_n'], (int)$b['anonymous'] === 1));
    return $b['reason'] === '' ? $say : "&#8220;{$say}&#8221;" . ((int)$b['anonymous'] === 1 ? '' : ' ' . e((string)$b['username']));
}

/** The total on a player's head right now. */
function bounty_on(int $target): int
{
    global $db;
    return (int)$db->value("SELECT COALESCE(SUM(`amount`), 0) FROM `v3_bounties` WHERE `target` = ? AND `status` = 'open'", [$target]);
}

/** The hitlist: people with a price on their head, the biggest first, and those only residents would pay for after the others. With $only just that one, who may be too far down to be on it. */
function bounty_hitlist(int $limit = 50, int $only = 0): array
{
    global $db;
    return $db->all(
        "SELECT `b`.`target`, SUM(`b`.`amount`) AS `total`, MAX(`p`.`userid` IS NULL) AS `wanted`, COUNT(*) AS `bounties`, MAX(`b`.`seen_off`) AS `seen_off`, `u`.`username`, `u`.`level`, `u`.`hospital`, `u`.`jail`, `u`.`location`, `u`.`hp`
         FROM `v3_bounties` AS `b` INNER JOIN `users` AS `u` ON `u`.`userid` = `b`.`target` LEFT JOIN `v4_residents` AS `p` ON `p`.`userid` = `b`.`placer`
         WHERE `b`.`status` = 'open'" . ($only > 0 ? " AND `b`.`target` = {$only}" : '') . " GROUP BY `b`.`target` ORDER BY `wanted` DESC, `total` DESC, `b`.`target` LIMIT " . max(1, min($limit, 200)));
}

/**
 * Pay out every open bounty on $target to $collector, except any the collector placed themselves (you cannot be
 * paid for your own contract) and any a resident placed that is more than residents still pay the collector today:
 * those stay up. Returns ['count' => , 'total' => ], and 'left' => how many of those there were, if any. Each bounty goes from open to collected in a
 * locked step, so it is paid once. What a resident pays for teaches nothing towards missions, ladders or achievements.
 * Everything else is paid, but one head brought in counts there once, however many prices were on it (bounty_counts()).
 */
function bounty_collect(int $collector, int $target, string $collector_name = ''): array
{
    global $db;
    $got = ['count' => 0, 'total' => 0];
    $for = [];
    $db->transaction(function () use ($db, $collector, $target, $collector_name, &$got, &$for) {
        $for = [];
        $got = ['count' => 0, 'total' => 0];
        bounty_lock($collector, $target);
        $open = $db->all("SELECT `id`, `amount`, `placer` FROM `v3_bounties` WHERE `target` = ? AND `status` = 'open' AND `placer` <> ? FOR UPDATE", [$target, $collector]);
        if (!$open) {
            return;
        }
        $placers = array_values(array_unique(array_map('intval', array_column($open, 'placer'))));
        $residents = array_flip(array_column($db->all('SELECT `userid` FROM `v4_residents` WHERE `userid` IN (' . implode(', ', $placers) . ')'), 'userid'));
        $target_name = (string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$target], 'someone');
        foreach ($open as $b) {
            if (!isset($residents[(int)$b['placer']])) {
                $for[(int)$b['placer']] = (int)$b['placer'];
            } elseif (!resident_price_pays($collector, (int)$b['amount'])) {
                $got['left'] = ($got['left'] ?? 0) + 1;
                continue;
            }
            $db->exec("UPDATE `v3_bounties` SET `status` = 'collected', `collector` = ?, `closed` = ? WHERE `id` = ?", [$collector, time(), (int)$b['id']]);
            $got['count']++;
            $got['total'] += (int)$b['amount'];
            event_add((int)$b['placer'], "Your bounty of " . money_formatter((int)$b['amount']) . " on <a href='viewuser.php?u={$target}'>" . e($target_name)
                . "</a> was collected by <a href='viewuser.php?u={$collector}'>" . e($collector_name !== '' ? $collector_name : 'a hunter') . '</a>.');
        }
        wallet_give($collector, 'money', $got['total']);
    });
    if ($for && bounty_counts($collector, $target, $for)) {
        progress_add($collector, 'bounties');
    }
    return $got;
}

/** Whether a head brought in goes on the hunter's count: it is not a house fighter's, who gets up again, and neither it nor every price on it is the hunter's own under another name. */
function bounty_counts(int $collector, int $target, array $placers): bool
{
    global $db;
    if ($db->value('SELECT 1 FROM `users` AS `u` LEFT JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` WHERE `u`.`userid` = ? AND (`u`.`user_level` <> 0 OR `r`.`userid` IS NOT NULL)', [$target]) === null || !nw_strangers($collector, $target)) {
        return false;
    }
    foreach ($placers as $id) {
        if (nw_strangers($collector, $id)) {
            return true;
        }
    }
    return false;
}

/** The player meant by what was typed: an ID, or a name. 0 if there is nobody. */
function bounty_target(string $typed): int
{
    global $db;
    $typed = trim($typed);
    if ($typed === '') {
        return 0;
    }
    return ctype_digit($typed) && strlen($typed) < 10 && $db->value('SELECT 1 FROM `users` WHERE `userid` = ?', [(int)$typed]) !== null ? (int)$typed
        : (int)$db->value('SELECT `userid` FROM `users` WHERE `username` = ? LIMIT 1', [$typed], 0);
}

// a fight was won: if the loser was mugged or hospitalised, the winner collects what is on their head
fight_listen(function (array $winner, array $loser, string $how, array $result): ?string {
    if ($how === 'leave') {
        return bounty_on((int)$loser['userid']) > 0 ? 'There was a bounty on their head, but it is only paid for a mugging or a hospitalisation.' : null;
    }
    $got = bounty_collect((int)$winner['userid'], (int)$loser['userid'], (string)$winner['username']);
    $said = [];
    if ($got['count'] > 0) {
        $said[] = '<b>Bounty collected!</b> There was a price on their head: you are paid ' . money_formatter($got['total']) . '.';
    }
    if (isset($got['left'])) {
        $said[] = 'A resident has put a price on them too, but it is more than residents will pay you today. The poster stays up.';
    }
    return $said ? implode(' ', $said) : null;
});

/** The skyline asks this on every page: once an hour, whoever is about has the old posters taken down. */
function bounty_clock(array $ir): string
{
    global $db, $set;
    $due = $set['engine_bounty_due'] ?? null;
    if ($due !== null && time() >= (int)$due && $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_bounty_due' AND `conf_value` = ?", [(string)(time() + 3600), $due]) === 1) {
        bounty_sweep();
    }
    return '';
}
$GLOBALS['mcc_scene_notes'] ??= [];
array_unshift($GLOBALS['mcc_scene_notes'], 'bounty_clock');
