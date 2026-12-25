<?php
declare(strict_types=1);

/**
 * LMCodes: membership, lasting upgrades, and everything a player has in hand from the store.
 *
 * A member has days left (users.donatordays, counted down by the daily cron, which every older page still reads) and a
 * tier (the 'member' line in v3_perks). A page asks one question: patron_extra($userid, 'place') is how much more of a
 * thing this player may have, whether it came with a membership or was bought once for good. The two do not add up.
 *
 * To add an upgrade: a line in MCC_UPGRADES, and patron_extra() wherever the limit is checked.
 */
/** The tiers. 'worth' is what thirty days are worth in gold: days are changed from one tier to another at this rate. */
const MCC_TIERS = [
    1 => ['name' => 'Regular', 'a' => 'a Regular', 'worth' => 75],
    2 => ['name' => 'Insider', 'a' => 'an Insider', 'worth' => 150],
    3 => ['name' => 'High Table', 'a' => 'one of the High Table', 'worth' => 300],
];
/** Things that last. 'n' is how much more of it there is, 'tier' the membership that lends it, 'price' in gold to keep it. */
const MCC_UPGRADES = [
    'stall' => ['name' => 'A longer stall', 'what' => 'Ten more kinds of item on your market stall.', 'n' => 10, 'price' => 60, 'tier' => 1, 'icon' => 'cart', 'href' => 'stall.php'],
    'swap' => ['name' => 'A second swap', 'what' => 'Hand back two missions a day instead of one.', 'n' => 1, 'price' => 80, 'tier' => 1, 'icon' => 'target', 'href' => 'missions.php'],
    'till' => ['name' => 'A bigger storeroom', 'what' => 'Your companies have room for half as much again of the goods they use, to buy in while they are cheap.', 'n' => 50, 'price' => 110, 'tier' => 2, 'icon' => 'briefcase', 'href' => 'business.php'],
    'collect' => ['name' => 'A collector', 'what' => 'Somebody goes round your companies at midnight and banks what they can spare. Two days of trade stay in each till.', 'n' => 1, 'price' => 150, 'tier' => 2, 'icon' => 'bag', 'href' => 'business.php'],
    'place' => ['name' => 'One more on the payroll', 'what' => 'Room for another person in your Outfit.', 'n' => 1, 'price' => 180, 'tier' => 2, 'icon' => 'users', 'href' => 'outfit.php'],
    'safe' => ['name' => 'A thicker safe', 'what' => 'The safe at home holds half as much again.', 'n' => 50, 'price' => 90, 'tier' => 3, 'icon' => 'vault', 'href' => 'home.php'],
    'bay' => ['name' => 'Another bay', 'what' => 'Room for one more car in the Lock-up.', 'n' => 1, 'price' => 120, 'tier' => 3, 'icon' => 'car', 'href' => 'motors.php'],
];
/** Lifetime marks, by what has been spent in pence of the first currency. Only the name is ever shown to anybody but staff. */
const MCC_STANDING = [1 => ['Backer', 1], 2 => ['Patron', 2500], 3 => ['Benefactor', 10000], 4 => ['Keeper of the lights', 25000]];
const MCC_GOAL_KINDS = ['crime_pay' => 'more from crimes', 'exp_gain' => 'more experience', 'gym_gain' => 'more from the gym', 'job_pay' => 'more in wages'];
const MCC_ENERGY_TURNS = 12.5;           // five-minute turns from an empty energy bar to a full one
const MCC_ENERGY_TURNS_MEMBER = 6;        // and for a member. crons/classes/CronFiveMinute.php applies both
const MCC_MEMBER_REMIND_DAYS = 3;         // a renewal is announced this many days ahead
const MCC_COLLECT_LEAVES = 2;             // days of trade the collector leaves in a till
const MCC_RENEWAL_DAYS = 31;              // a month that renews gives this many days, so no month is ever short

// ---- membership

/** 0 for nobody in particular, or the tier a player holds now. */
function member_tier(int $userid): int
{
    global $db;
    $days = (int)$db->value('SELECT `donatordays` FROM `users` WHERE `userid` = ?', [$userid], 0);
    return $days > 0 ? max(1, min(count(MCC_TIERS), (int)(perks_of($userid)['member'] ?? 1))) : 0;
}

/** Days of one tier counted in another, at what they are worth: never less than one. */
function member_change(int $days, int $from, int $to): int
{
    return $from === $to ? $days : max(1, (int)round($days * MCC_TIERS[$from]['worth'] / MCC_TIERS[$to]['worth']));
}

/**
 * What adding days would come to: ['tier', 'days' => the total then, 'added', 'changed' => days already held, counted in
 * the new tier]. The higher tier always wins and the other days are changed at what they are worth, so nothing is lost.
 */
function member_would(int $tier_now, int $days_now, int $tier, int $days): array
{
    if ($days_now <= 0) {
        return ['tier' => $tier, 'days' => $days, 'added' => $days, 'changed' => 0];
    }
    $top = max($tier_now, $tier);
    $held = member_change($days_now, $tier_now, $top);
    $more = member_change($days, $tier, $top);
    return ['tier' => $top, 'days' => $held + $more, 'added' => $more, 'changed' => $held];
}

/** Add days of a tier. Call inside a transaction that has locked the player. Returns how many days were added, in the tier they now hold. */
function member_add(int $userid, int $tier, int $days): int
{
    global $db;
    $GLOBALS['mcc_perks_stale'][$userid] = true;
    $now = (int)$db->value('SELECT `donatordays` FROM `users` WHERE `userid` = ?', [$userid], 0);
    $was = member_tier($userid);
    $r = member_would($was, $now, $tier, $days);
    if ($r['tier'] > $was) {
        store_days_moved($userid, $was, $now, $r['tier'], $r['changed']);
    }
    $db->run('UPDATE `users` SET `donatordays` = ? WHERE `userid` = ?', [$r['days'], $userid]);
    perk_set($userid, 'member', (string)$r['tier']);
    unset($GLOBALS['mcc_tier'][$userid]);
    return $r['added'];
}

function member_take(int $userid, int $days): void
{
    global $db;
    $db->run('UPDATE `users` SET `donatordays` = GREATEST(0, `donatordays` - ?) WHERE `userid` = ?', [$days, $userid]);
    if ((int)$db->value('SELECT `donatordays` FROM `users` WHERE `userid` = ?', [$userid], 0) === 0) {
        $db->run("DELETE FROM `v3_perks` WHERE `userid` = ? AND `perk` = 'member'", [$userid]);
    }
    $GLOBALS['mcc_perks_stale'][$userid] = true;
    unset($GLOBALS['mcc_tier'][$userid]);
}

/** Does this player have an upgrade: 'own' for good, 'lent' with their membership, or ''. */
function patron_has(int $userid, string $key): string
{
    return isset(perks_of($userid)['up:' . $key]) ? 'own' : (($GLOBALS['mcc_tier'][$userid] ??= member_tier($userid)) >= MCC_UPGRADES[$key]['tier'] ? 'lent' : '');
}

/** How much more of a thing they may have, or 0. */
function patron_extra(int $userid, string $key): int
{
    return patron_has($userid, $key) !== '' ? MCC_UPGRADES[$key]['n'] : 0;
}

/** Buy an upgrade for good, in gold. Null when bought, or why not. */
function upgrade_buy(int $userid, string $key): ?string
{
    return isset(MCC_UPGRADES[$key]) ? perk_buy_once($userid, 'up:' . $key, '1', MCC_UPGRADES[$key]['price']) : 'There is no such upgrade.';
}

/** The membership a player pays for by the month, or null. */
function member_sub(int $userid): ?array
{
    global $db;
    return $db->row("SELECT * FROM `v4_subs` WHERE `userid` = ? AND `state` <> 'ended' ORDER BY `started` DESC LIMIT 1", [$userid]);
}

/** Stop a membership renewing, or let it go on after all. The days already paid for stay. Null when done, or why not. */
function member_stop(int $userid, string $sub, bool $stop): ?string
{
    global $db;
    $s = $db->row("SELECT * FROM `v4_subs` WHERE `sub` = ? AND `userid` = ? AND `state` <> 'ended'", [$sub, $userid]);
    if ($s === null) {
        return 'There is no such renewal.';
    }
    [$status] = store_stripe_post('subscriptions/' . rawurlencode($sub), ['cancel_at_period_end' => $stop ? 'true' : 'false']);
    if ($status !== 200) {
        store_flag((int)$s['order_id'], 'The player asked to ' . ($stop ? 'stop' : 'restart') . ' the renewal and Stripe did not answer. Do it in the Stripe dashboard.');
        return $stop ? 'Stripe did not answer, so it may still renew. Staff have been told to stop it by hand. You can also try again in a minute.' : 'Stripe did not answer. Try again in a minute.';
    }
    $db->run('UPDATE `v4_subs` SET `stopping` = ? WHERE `sub` = ?', [(int)$stop, $sub]);
    store_log((int)$s['order_id'], $stop ? 'The buyer stopped it renewing.' : 'The buyer let it renew after all.');
    return null;
}

// ---- the pass

/** The item a membership pass is, made the first time it is needed. Using one goes through item_use(), like any item. */
function pass_item(): int
{
    global $db;
    static $sure = 0;                      // looked up once: a plain read inside a transaction would come before its locks
    $id = (int)store_opt('pass_item');
    if ($id > 0 && ($id === $sure || $db->value('SELECT `itmid` FROM `items` WHERE `itmid` = ?', [$id]) !== null)) {
        return $sure = $id;
    }
    // asked for before any transaction starts (store_credit, code_redeem), so two at once cannot each make one
    if ((int)$db->value("SELECT GET_LOCK(CONCAT('mcc_register', '_', LEFT(MD5(DATABASE()), 16)), 10)") !== 1) {
        throw new RuntimeException('The membership pass could not be made: the database is busy.');
    }
    try {
        $id = (int)$db->value("SELECT `itmid` FROM `items` WHERE `itmname` = 'Membership Pass' LIMIT 1", [], 0);
        if ($id === 0) {
            $type = (int)$db->value("SELECT `itmtypeid` FROM `itemtypes` ORDER BY (`itmtypename` IN ('Special', 'Misc', 'Other', 'Miscellaneous')) DESC, `itmtypeid` DESC LIMIT 1", [], 0);
            $id = (int)$db->insert('items', ['itmtype' => $type, 'itmname' => 'Membership Pass', 'itmdesc' => 'Thirty days as a Regular, for whoever uses it. The card has no name on it.', 'itmbuyprice' => 0, 'itmsellprice' => 0, 'itmbuyable' => 0,
                'effect1_on' => 1, 'effect1' => serialize(['stat' => 'donatordays', 'dir' => 'pos', 'inc_type' => 'figure', 'inc_amount' => 30]), 'effect2_on' => 0, 'effect2' => '', 'effect3_on' => 0, 'effect3' => '', 'weapon' => 0, 'armor' => 0]);
        }
        store_opt_save('pass_item', (string)$id);
        return $id;
    } finally {
        $db->run("SELECT RELEASE_LOCK(CONCAT('mcc_register', '_', LEFT(MD5(DATABASE()), 16)))");
    }
}

// ---- things in hand: refills and hours of finishing now

function tokens_of(int $userid): array
{
    global $db;
    return array_map('intval', array_column($db->all('SELECT `kind`, `n` FROM `v4_tokens` WHERE `userid` = ?', [$userid]), 'n', 'kind')) + ['refill' => 0, 'hours' => 0];
}

function token_add(int $userid, string $kind, int $n): void
{
    global $db;
    if ($n > 0) {
        $db->run('INSERT INTO `v4_tokens` (`userid`, `kind`, `n`) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `n` = `n` + VALUES(`n`)', [$userid, $kind, $n]);
    } elseif ($n < 0) {
        token_use($userid, $kind, -$n);
    }
}

/** Use some up: true if there were that many. */
function token_use(int $userid, string $kind, int $n): bool
{
    global $db;
    return $db->exec('UPDATE `v4_tokens` SET `n` = `n` - ? WHERE `userid` = ? AND `kind` = ? AND `n` >= ?', [$n, $userid, $kind, $n]) === 1;
}

// ---- how much somebody lets themselves spend

/** ['pence' => the most this player may spend in a month, 'own' => whether they set it, 'next' => [pence or null, when] or null]. */
function spend_limit(int $userid, ?int $now = null): array
{
    global $db;
    $now ??= time();
    $top = max(0, (int)store_opt('ceiling', '10000')) ?: PHP_INT_MAX;
    $r = $db->row('SELECT * FROM `v4_spend_limits` WHERE `userid` = ?', [$userid]);
    if ($r === null) {
        return ['pence' => $top, 'own' => false, 'next' => null];
    }
    $waiting = (int)$r['next_at'] > $now;
    $mine = (int)$r['next_at'] > 0 && !$waiting ? $r['next_pence'] : $r['pence'];
    return ['pence' => $mine === null ? $top : min($top, (int)$mine), 'own' => $mine !== null && (int)$mine < $top, 'next' => $waiting ? [$r['next_pence'] === null ? null : (int)$r['next_pence'], (int)$r['next_at']] : null];
}

/** Set it: lower is at once, higher (or none) waits a day. $pence null means no limit of their own. */
function spend_limit_set(int $userid, ?int $pence, ?int $now = null): string
{
    global $db;
    $now ??= time();
    return $db->transaction(function () use ($db, $userid, $pence, $now): string {
        players_lock($userid);
        $is = spend_limit($userid, $now);
        $current = $is['own'] ? $is['pence'] : null;
        $up = $current !== null && ($pence === null || $pence > $current);
        $db->run('REPLACE INTO `v4_spend_limits` (`userid`, `pence`, `next_pence`, `next_at`) VALUES (?, ?, ?, ?)', $up ? [$userid, $current, $pence, $now + 86400] : [$userid, $pence, null, 0]);
        return $up ? 'waits' : 'set';
    });
}

// ---- standing and the community goal

/** Work out a buyer's lifetime mark again, after a payment or a refund. */
function standing_update(int $userid): void
{
    global $db;
    $sum = (int)$db->value("SELECT COALESCE(SUM(`worth`), 0) FROM `v4_orders` WHERE `buyer` = ? AND `state` = 'paid'", [$userid]);
    $at = 0;
    foreach (MCC_STANDING as $n => [, $from]) {
        $at = $sum >= $from ? $n : $at;
    }
    if ($at > 0) {
        perk_set($userid, 'patron', (string)$at);
    } else {
        $db->run("DELETE FROM `v3_perks` WHERE `userid` = ? AND `perk` = 'patron'", [$userid]);
        $GLOBALS['mcc_perks_stale'][$userid] = true;
    }
}

/** The small mark after a name: a member's pip and a supporter's lamp, unless they would rather not. perk_name() prints it. */
function patron_mark(array $perks): string
{
    if (isset($perks['mark_hidden'])) {
        return '';
    }
    $out = '';
    $t = (int)($perks['member'] ?? 0);
    if (isset(MCC_TIERS[$t])) {
        $pips = '';
        for ($i = 0; $i < $t; $i++) {
            $pips .= "<path d='M" . (5 + $i * 7) . " 3l3.500 5-3.500 5-3.500-5z'/>";
        }
        $out .= " <svg class='mark-m' viewBox='0 0 " . (3 + $t * 7) . " 16' width='" . (3 + $t * 7) . "' height='16' fill='#E3B53A' style='vertical-align:-3px' role='img' aria-label='" . MCC_TIERS[$t]['name'] . "'><title>" . MCC_TIERS[$t]['name'] . "</title>{$pips}</svg>";
    }
    $s = (int)($perks['patron'] ?? 0);
    if (isset(MCC_STANDING[$s])) {
        $glass = ['', '#8B9198', '#C97B4A', '#C9CDD2', '#F2CF6B'][$s];
        $out .= " <svg class='mark-s' viewBox='0 0 14 16' width='14' height='16' style='vertical-align:-3px' role='img' aria-label='" . MCC_STANDING[$s][0] . "'><title>" . MCC_STANDING[$s][0] . "</title><path d='M4 4a3 3 0 016 0' fill='none' stroke='{$glass}' stroke-width='1.500'/><path d='M3 4h8v2H3zM3 13h8v2H3z' fill='{$glass}'/><path d='M4 6h6l1 3-1 4H4L3 9z' fill='{$glass}' opacity='.55'/><circle cx='7' cy='9.500' r='1.700' fill='#fff'/></svg>";
    }
    return $out;
}

/** Add up the month, and when it reaches what the owner asked for, start the bonus for everybody. Once a month. */
function goal_update(?int $now = null): void
{
    global $db;
    $now ??= time();
    $goal = (int)store_opt('goal');
    $month = date('Y-m', $now);
    if ($goal <= 0) {
        return;
    }
    $sum = (int)$db->value("SELECT COALESCE(SUM(`worth`), 0) FROM `v4_orders` WHERE `state` = 'paid' AND `paid_at` >= ?", [strtotime($month . '-01')]);
    store_opt_save('goal_now', $month . ':' . min(100, intdiv($sum * 100, $goal)));
    if ($sum >= $goal && $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'store_goal_met' AND `conf_value` <> ?", [$month, $month]) === 1) {
        store_opt_save('goal_met', $month);
        store_opt_save('goal_until', (string)($now + max(1, min(720, (int)store_opt('goal_hours', '72'))) * 3600));
    }
}

/** ['percent' => of this month's costs, 'on' => is the bonus running, 'until', 'says' => what it is] or null when the owner has set no goal. */
function goal_state(?int $now = null): ?array
{
    $now ??= time();
    if ((int)store_opt('goal') <= 0) {
        return null;
    }
    [$month, $percent] = array_pad(explode(':', store_opt('goal_now')), 2, '0');
    $kind = store_opt('goal_kind', 'crime_pay');
    return ['percent' => $month === date('Y-m', $now) ? (int)$percent : 0, 'on' => (int)store_opt('goal_until') > $now, 'until' => (int)store_opt('goal_until'),
        'says' => goal_percent() . '% ' . (MCC_GOAL_KINDS[$kind] ?? MCC_GOAL_KINDS['crime_pay'])];
}

function goal_percent(): int
{
    return max(1, min(25, (int)store_opt('goal_percent', '10')));
}

bonus_provide(fn (int $userid, string $kind): int => (int)store_opt('goal_until') > time() && (int)store_opt('goal') > 0 && $kind === store_opt('goal_kind', 'crime_pay') && isset(MCC_GOAL_KINDS[$kind]) ? goal_percent() : 0, 'Everybody who backed the game', 'store.php');

/** The line at the top of every page: the goal when there is one, or a quiet way to the store. header.php prints it. */
function patron_notice(): string
{
    $g = goal_state();
    [$b, $rest] = match (true) {
        $g !== null && $g['on'] => ['The lights are paid for', ': ' . $g['says'] . ' for everybody until ' . date('j M, H:i', $g['until'])],
        $g !== null => ['Back the game', ": {$g['percent']}% of this month's costs are met"],
        default => ['Store', ': gold, memberships and packs'],
    };
    return "<a class='notice n-donate' href='store.php'><b>{$b}</b><span>{$rest}</span> &rarr;</a>";
}

/** Something to say on the next page the player sees, after being sent there from somewhere else. header.php prints it. */
function patron_flash(?string $html = null): string
{
    if ($html !== null) {
        $_SESSION['store_flash'] = $html;
        return '';
    }
    $said = (string)($_SESSION['store_flash'] ?? '');
    unset($_SESSION['store_flash']);
    return $said;
}

// ---- once a day

/** The daily cron: tiers that have run out, tills to empty, renewals to announce, orders nobody paid. */
function patron_daily(?int $now = null): void
{
    global $db;
    $now ??= time();
    foreach ($db->all("SELECT `u`.`userid` FROM `users` AS `u` INNER JOIN `v3_perks` AS `p` ON `p`.`userid` = `u`.`userid` AND `p`.`perk` = 'member' WHERE `u`.`donatordays` <= 0") as $u) {
        $db->run("DELETE FROM `v3_perks` WHERE `userid` = ? AND `perk` = 'member'", [$u['userid']]);
        $GLOBALS['mcc_perks_stale'][(int)$u['userid']] = true;
        event_add((int)$u['userid'], "Your membership has run out. Everything you built is still yours. <a href='store.php#members'>The club</a>");
    }
    $lent = implode(',', array_keys(array_filter(MCC_TIERS, fn (int $t): bool => $t >= MCC_UPGRADES['collect']['tier'], ARRAY_FILTER_USE_KEY)));
    foreach ($db->all("SELECT `f`.`id`, `f`.`owner` FROM `v4_firms` AS `f` INNER JOIN `users` AS `u` ON `u`.`userid` = `f`.`owner` WHERE `f`.`state` <> 'closed' AND `f`.`till` > 0 AND EXISTS
                       (SELECT 1 FROM `v3_perks` AS `p` WHERE `p`.`userid` = `f`.`owner` AND (`p`.`perk` = 'up:collect' OR (`p`.`perk` = 'member' AND `p`.`value` IN ({$lent}) AND `u`.`donatordays` > 0))) ORDER BY `f`.`id`") as $f) {
        $got = patron_collect((int)$f['id'], (int)$f['owner']);
        if ($got !== null) {
            event_add((int)$f['owner'], 'Your collector called at ' . e($got['name']) . ' and ' . ($got['bank'] ? 'banked ' : 'brought you ') . money_formatter($got['paid']) . '.');
        }
    }
    // the reminder: the price and the date, in time to do something about it
    foreach ($db->all("SELECT * FROM `v4_subs` WHERE `state` = 'active' AND `stopping` = 0 AND `period_end` > ? AND `period_end` <= ? AND `reminded` < `period_end`", [$now, $now + MCC_MEMBER_REMIND_DAYS * 86400]) as $s) {
        if ($db->exec('UPDATE `v4_subs` SET `reminded` = `period_end` WHERE `sub` = ? AND `reminded` < `period_end`', [$s['sub']]) === 1) {
            event_add((int)$s['userid'], 'Your membership (' . MCC_TIERS[(int)$s['tier']]['name'] . ') renews on ' . date('j F', (int)$s['period_end']) . ' for ' . store_price((int)$s['pence'], $s['currency']) . ". If you would rather it did not, <a href='purchases.php#member'>stop it here</a> with one press.");
        }
    }
    foreach ($db->all("SELECT `id` FROM `v4_orders` WHERE `state` = 'new' AND `created` < ?", [$now - MCC_STORE_TIDY_AFTER]) as $o) {
        if ($db->exec("UPDATE `v4_orders` SET `state` = 'expired' WHERE `id` = ? AND `state` = 'new'", [$o['id']]) === 1) {
            store_log((int)$o['id'], 'Nobody paid it, so it was closed.');
        }
    }
    $db->run('DELETE FROM `v4_store_calls` WHERE `at` < ?', [$now - 180 * 86400]);
    goal_update($now);
}

/**
 * What a company can spare, out of its till: all but a day's wages and MCC_COLLECT_LEAVES days of ordinary trade, so the
 * place can always pay its way. Nothing while wages or rent are owed. It does not count as the owner looking in.
 */
function patron_collect(int $firm, int $owner): ?array
{
    global $db;
    $out = null;
    $db->attempt(function () use ($db, $firm, $owner, &$out): bool {
        $f = firm_get($firm, true);
        if ($f === null || $f['owner'] !== $owner || $f['state'] === 'closed' || firm_owed_total($firm) > 0 || (int)($f['st']['arrears'] ?? 0) > 0) {
            return false;
        }
        $spare = $f['till'] - firm_reserve($firm) - MCC_COLLECT_LEAVES * firm_gross($f);
        if ($spare < 1) {
            return false;
        }
        $bank = (int)$db->value('SELECT `bankmoney` FROM `users` WHERE `userid` = ?', [$owner], -1) >= 0;
        $f['till'] -= $spare;
        firm_book($firm, ['drawn' => $spare]);
        firm_note($firm, ['The collector took $' . number_format($spare) . ' for the owner.']);
        firm_save($f);
        if (!wallet_give($owner, $bank ? 'bankmoney' : 'money', $spare)) {
            return false;
        }
        $out = ['name' => $f['name'], 'paid' => $spare, 'bank' => $bank];
        return true;
    });
    return $out;
}

// ---- how far ahead a payer can get

/**
 * How many days of play ahead of somebody who pays nothing the biggest spender can be after a month, worked out from the
 * limits as they stand. The shares come from tools/dev/economy.php: a steady player empties the bars eight times a day,
 * crime is about 61% of what a day is worth, the gym and fights that energy pays for about 20%.
 */
const MCC_AHEAD_BARS = 8;                 // full bars a steady player uses in a day
const MCC_AHEAD_CRIME = 61;               // percent of a day that comes from brave
const MCC_AHEAD_ENERGY = 20;              // percent of a day that comes from energy
const MCC_AHEAD_WILL = 3;                 // percent of a day a will refill is worth: a better hour at the gym
const MCC_AHEAD_HOURS = 25;               // percent of a day that comes from things with a clock (outfit, still, garden, courses), over a day of three clocks at once
const MCC_AHEAD_MEMBER = 5;               // percent of a day from quicker energy, when it can be used
const MCC_AHEAD_ROOM = 2;                 // percent of a day from one more pair of hands and an emptied till
const MCC_AHEAD_DAY = 87000;              // what a steady day pays at level 20, to turn money into days

function patron_ahead(array $limits): array
{
    global $set;
    $of = [
        'Brave refills' => $limits['brave'] * MCC_AHEAD_CRIME / MCC_AHEAD_BARS,
        'Energy refills' => $limits['energy'] * MCC_AHEAD_ENERGY / MCC_AHEAD_BARS,
        'Will refills' => $limits['will'] * MCC_AHEAD_WILL / 3,
        'Finishing now' => min(72, $limits['hours']) / 72 * MCC_AHEAD_HOURS,
        'Quicker energy for members' => MCC_AHEAD_MEMBER,
        'Lasting upgrades' => MCC_AHEAD_ROOM,
        'Gold sold to the Assay Office' => $limits['temple'] * (int)($set['ct_moneypercrys'] ?? 0) / MCC_AHEAD_DAY * 100,
    ];
    $rows = array_map(fn (float|int $p): float => round($p * 30 / 100, 1), $of);
    $gems = $limits['brave'] * refill_price('brave') + $limits['energy'] * refill_price('energy') + $limits['will'] * refill_price('will') + ($limits['hours'] > 0 ? rush_price($limits['hours'] * 3600) : 0) + $limits['temple'];
    return ['days' => round(array_sum($of) * 30 / 100, 1), 'of' => $rows, 'crystals' => $gems * 30];
}

/** The daily limits as they are set. */
function patron_limits(): array
{
    $out = [];
    foreach (['brave' => 2, 'energy' => 2, 'will' => 2, 'hp' => 3, 'hours' => 12] as $k => $default) {
        $out[$k] = max(0, min(24, (int)store_opt('a_day_' . $k, (string)$default)));
    }
    // the temple makes money out of nothing, so a purse full of gold must not become a purse full of money in one go
    return $out + ['temple' => max(0, min(1000, (int)store_opt('a_day_temple', '25')))];
}
