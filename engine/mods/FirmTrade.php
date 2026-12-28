<?php
declare(strict_types=1);

/**
 * Companies and other companies: contracts for goods, offers for a whole company, the plots at sea, and leaning on a
 * rival. In each of them whoever moves first puts their side down at once and it is held here, not promised: the
 * other side's yes moves both in one step, and a no, a change of mind or the end of its time gives everything back.
 */
const MCC_DEAL_HOURS = 72;
const MCC_DEAL_BAND = [70, 130];           // percent of today's price a contract may be struck at
const MCC_DEAL_OPEN = 6;                   // contracts a company can have waiting
const MCC_OFFER_HOURS = 72;
const MCC_OFFER_SLACK = 100;               // how much worse kept (of 1000) a company may be than when the offer was made
const MCC_OFFER_GOODS = 60;                // percent of a full store: what a maker with a full one is left with after a night (firm_sell_store())
const MCC_HIT_DAYS = 3;                    // days between two pieces of rough business by one company, and between two suffered by one
const MCC_HIT_CHANCE = 55;                 // percent...
const MCC_HIT_GUARDED = 40;                // ...less this when somebody is paid to stand at the door
const MCC_HIT_COST = 12;                   // percent of a day's ordinary takings, for the men
const MCC_HIT_DAMAGE = [45, 60, -12, 2];   // percent of a day's takings in damage (insurance pays its share), upkeep lost, trade lost, for days
const MCC_GUARD_DAYS = 7;
const MCC_GUARD_MAX = 60;                  // the most protection may cost, in percent of a day's ordinary takings

/* ---- contracts ---- */

/** Lock two companies, always in the same order. */
function firm_two(int $a, int $b): array
{
    $out = [];
    foreach ([min($a, $b), max($a, $b)] as $id) {
        $out[$id] = firm_get($id, true);
    }
    return $out;
}

/**
 * Offer a contract to another company: so many of a good for so much altogether. If yours is the maker the goods are
 * set aside; if yours is the one that needs them, the money is. $f is your company, locked.
 */
function firm_deal_offer(array &$f, int $with, int $qty, int $total): array|string
{
    global $db;
    $o = $with !== $f['id'] ? firm_get($with) : null;
    if ($o === null || $o['state'] !== 'open' || $o['npc']) {              // residents buy from the city and sell to it
        return 'There is no such company to deal with.';
    }
    $selling = MCC_FIRMS[$f['kind']]['makes'] !== null && MCC_FIRMS[$f['kind']]['makes'] === (MCC_FIRMS[$o['kind']]['uses'][0] ?? '');
    $good = $selling ? MCC_FIRMS[$f['kind']]['makes'] : (MCC_FIRMS[$f['kind']]['uses'][0] ?? '');
    if (!$selling && $good !== MCC_FIRMS[$o['kind']]['makes']) {
        return 'Neither of you makes what the other needs.';
    }
    if ($qty < 1) {
        return 'Say how many.';
    }
    $fair = $qty * firm_prices()[$good];
    [$lo, $hi] = MCC_DEAL_BAND;
    if ($total < $fair * $lo / 100 || $total > $fair * $hi / 100) {
        return 'Nobody would believe those books. For that many it has to be between ' . money_formatter(ceil($fair * $lo / 100)) . ' and ' . money_formatter(floor($fair * $hi / 100)) . '.';
    }
    if ((int)$db->value("SELECT COUNT(*) FROM `v4_firm_deals` WHERE `state` = 'open' AND ((`seller` = ? AND `by_seller` = 1) OR (`buyer` = ? AND `by_seller` = 0))", [$f['id'], $f['id']]) >= MCC_DEAL_OPEN) {
        return 'You have ' . MCC_DEAL_OPEN . ' contracts out already.';
    }
    if ($selling) {
        if ((int)($f['st']['stock'][$good] ?? 0) < $qty) {
            return 'You do not have that many in the store.';
        }
        $f['st']['stock'][$good] -= $qty;
        firm_hand_sold($f, $qty);
    } else {
        if ($qty > firm_store_room($f)) {
            return 'Your store holds ' . number_format(firm_store_room($f)) . ' at most.';
        }
        if ($f['till'] < $total) {
            return 'The till cannot cover it.';
        }
        $f['till'] -= $total;
        firm_book($f['id'], ['goods' => $total]);
    }
    $db->insert('v4_firm_deals', ['seller' => $selling ? $f['id'] : $with, 'buyer' => $selling ? $with : $f['id'], 'good' => $good, 'qty' => $qty, 'total' => $total, 'by_seller' => (int)$selling, 'at' => time(), 'until' => time() + MCC_DEAL_HOURS * 3600]);
    event_add($o['owner'], e($f['name']) . ' has sent ' . e($o['name']) . " a contract. <a href='business.php?f={$with}&amp;t=trade'>Read it</a>");
    return ['name' => $o['name'], 'selling' => $selling, 'good' => $good, 'qty' => $qty, 'total' => $total];
}

/** Sign a contract somebody sent you: goods and money change places in one step. $total is the figure you were shown. */
function firm_deal_take(int $id, int $userid, int $total): array|string
{
    global $db;
    $out = 'That contract is not on the table any more.';
    $d = $db->row("SELECT `seller`, `buyer` FROM `v4_firm_deals` WHERE `id` = ? AND `state` = 'open'", [$id]);
    if ($d === null) {
        return $out;
    }
    $owners = [];
    $db->attempt(function () use ($db, $id, $userid, $total, $d, &$out, &$owners) {
        $two = firm_two((int)$d['seller'], (int)$d['buyer']);
        [$s, $b] = [$two[(int)$d['seller']], $two[(int)$d['buyer']]];
        $d = $db->row("SELECT * FROM `v4_firm_deals` WHERE `id` = ? AND `state` = 'open' FOR UPDATE", [$id]);
        if ($d === null || $s === null || $b === null || (int)$d['until'] < time() || (int)$d['total'] !== $total) {
            return false;
        }
        $me = $d['by_seller'] ? $b : $s;
        if ($me['owner'] !== $userid) {
            $out = 'That is for the owner to sign.';
            return false;
        }
        if ($s['state'] !== 'open' || $b['state'] !== 'open') {
            $out = 'One of the two is closed.';
            return false;
        }
        $qty = (int)$d['qty'];
        if ($d['by_seller']) {
            if ((int)($b['st']['stock'][$d['good']] ?? 0) + $qty > firm_store_room($b)) {
                $out = 'You have no room for that many. Your store holds ' . number_format(firm_store_room($b)) . '.';
                return false;
            }
            if ($b['till'] < $total) {
                $out = 'The till cannot cover it.';
                return false;
            }
            $b['till'] -= $total;
            firm_book($b['id'], ['goods' => $total]);
        } else {
            if ((int)($s['st']['stock'][$d['good']] ?? 0) < $qty) {
                $out = 'You do not have that many in the store.';
                return false;
            }
            $s['st']['stock'][$d['good']] -= $qty;
            firm_hand_sold($s, $qty);
        }
        $b['st']['stock'][$d['good']] = (int)($b['st']['stock'][$d['good']] ?? 0) + $qty;
        $s['till'] += $total;
        firm_book($s['id'], ['sales' => $total]);
        $db->exec("UPDATE `v4_firm_deals` SET `state` = 'done' WHERE `id` = ?", [$id]);
        firm_save($s);
        firm_save($b);
        $line = number_format($qty) . ' ' . MCC_FIRM_GOODS[$d['good']]['units'] . ' for $' . number_format($total);
        firm_note($s['id'], ["Contract settled with {$b['name']}: {$line}."]);
        firm_note($b['id'], ["Contract settled with {$s['name']}: {$line}."]);
        $other = $d['by_seller'] ? $s : $b;
        event_add($other['owner'], e($me['name']) . ' signed your contract: ' . $line . '.');
        $owners = array_unique([$s['owner'], $b['owner']]);
        $out = ['good' => $d['good'], 'qty' => $qty, 'total' => $total, 'selling' => !$d['by_seller'], 'name' => $other['name']];
        return true;
    });
    if (count($owners) === 2 && nw_strangers(...$owners)) {       // a contract with yourself is housekeeping, under whatever name
        foreach ($owners as $o) {
            progress_add($o, 'contracts');
        }
    }
    return $out;
}

/** Give back what was put down for a contract. The company that put it down is locked and changed; the caller saves it. */
function firm_deal_undo(array &$f, array $d): void
{
    global $db;
    if ($db->exec("UPDATE `v4_firm_deals` SET `state` = 'off' WHERE `id` = ? AND `state` = 'open'", [$d['id']]) !== 1) {
        return;
    }
    if ($d['by_seller']) {
        $f['st']['stock'][$d['good']] = (int)($f['st']['stock'][$d['good']] ?? 0) + (int)$d['qty'];
        firm_hand_sold($f, -(int)$d['qty']);
    } else {
        $f['till'] += (int)$d['total'];
        firm_book($f['id'], ['goods' => -(int)$d['total']]);
    }
}

/** End a contract nobody signed: because its time is up ($userid 0), because the sender took it back, or because it was refused. */
function firm_deal_end(int $id, int $userid = 0): bool
{
    global $db;
    $d = $db->row("SELECT * FROM `v4_firm_deals` WHERE `id` = ? AND `state` = 'open'", [$id]);
    if ($d === null) {
        return false;
    }
    return $db->attempt(function () use ($db, $id, $userid, $d) {
        $from = (int)($d['by_seller'] ? $d['seller'] : $d['buyer']);
        $f = firm_get($from, true);
        $now = $db->row("SELECT * FROM `v4_firm_deals` WHERE `id` = ? AND `state` = 'open' FOR UPDATE", [$id]);
        $to = (int)$db->value('SELECT `owner` FROM `v4_firms` WHERE `id` = ?', [(int)($d['by_seller'] ? $d['buyer'] : $d['seller'])], 0);
        if ($now === null || $f === null || !($userid === 0 ? (int)$now['until'] < time() : in_array($userid, [$f['owner'], $to], true))) {
            return false;
        }
        firm_deal_undo($f, $now);
        firm_save($f);
        if ($f['owner'] !== null && $f['owner'] !== $userid) {
            event_add($f['owner'], ($userid === 0 ? 'Nobody signed' : 'They would not sign') . ' the contract for ' . number_format((int)$d['qty']) . ' ' . MCC_FIRM_GOODS[$d['good']]['units'] . '. Everything you put down for it is back at ' . e($f['name']) . '.');
        }
        return true;
    });
}

/** A company is going: its own contracts come back to it, and those sent to it go back to whoever sent them once their time is up. */
function firm_deals_drop(array &$f): void
{
    global $db;
    foreach ($db->all("SELECT * FROM `v4_firm_deals` WHERE `state` = 'open' AND ((`seller` = ? AND `by_seller` = 1) OR (`buyer` = ? AND `by_seller` = 0)) FOR UPDATE", [$f['id'], $f['id']]) as $d) {
        firm_deal_undo($f, $d);
    }
    $db->exec("UPDATE `v4_firm_deals` SET `until` = 1 WHERE `state` = 'open' AND (`seller` = ? OR `buyer` = ?)", [$f['id'], $f['id']]);
}

/* ---- selling the whole thing ---- */

/** What a buyer is looking at: how well it is kept, and how many of its machines (or wells) are working. */
function firm_seen(array $f): int
{
    return $f['cond'] * 100 + min(99, count(array_filter($f['st']['units'], fn (array $u): bool => !in_array($u['s'] ?? '', ['empty', 'dry', 'blown'], true))));
}

/** So many of what a maker makes have left the store by its owner's hand, sold or put down for a contract; below zero when they come back. The nights' own work is not in it. */
function firm_hand_sold(array &$f, int $n): void
{
    $f['st']['hand'] = (int)($f['st']['hand'] ?? 0) + $n;
}

/** Whom it comes with, at what wage, what it has on sale, what is in the store, how much the owner had ever sold out of it and how often they have told it to part with more. Kept with an offer. */
function firm_seen_crew(array $f): array
{
    $l = $f['st']['line'] ?? null;
    return ['hands' => array_column(firm_hands($f), 'w', 'id'), 'line' => is_array($l) ? [(int)$l['id'], (int)$l['fame']] : null, 'stock' => array_filter($f['st']['stock'] ?? []), 'hand' => (int)($f['st']['hand'] ?? 0), 'eased' => (int)($f['st']['eased'] ?? 0)];
}

/** Whether that is not so any more: somebody has gone, they cost a tenth more, what was on sale is off it or thought much less of, or the owner has sold out of the store or had the nights sell more of it. */
function firm_stripped(array $f, array $seen): bool
{
    $now = firm_seen_crew($f);
    $stay = array_intersect_key($now['hands'], $seen['hands']);
    // only what a company makes can be sold out of its store. What it uses goes in the nights, and a busy place uses more: that is no reason to go back on an offer
    $good = MCC_FIRMS[$f['kind']]['makes'] ?? '';
    $n = (int)($seen['stock'][$good] ?? 0);                    // an offer from before the goods were written down has none to compare
    $have = (int)($now['stock'][$good] ?? 0);
    if ($have < $n && ($now['hand'] > (int)($seen['hand'] ?? 0) || $now['eased'] > (int)($seen['eased'] ?? $now['eased']) || $have < intdiv(firm_store_room($f, true) * MCC_OFFER_GOODS, 100) - 1)) {
        return true;
    }
    return count($stay) < count($seen['hands']) || array_sum($stay) > array_sum($seen['hands']) * 1.1
        || ($seen['line'] !== null && ($now['line'] === null || $now['line'][0] !== $seen['line'][0] || $now['line'][1] < $seen['line'][1] - MCC_OFFER_SLACK));
}

/** Offer money for a company. It leaves your pocket now and is held until the owner answers or the offer runs out. */
function firm_offer(int $userid, int $firm, int $amount): array|string
{
    global $db;
    if ($amount < 1000) {
        return 'Offer at least $1,000.';
    }
    $out = 'That company is not for sale.';
    $db->attempt(function () use ($db, $userid, $firm, $amount, &$out) {
        $f = firm_get($firm, true);
        if ($f === null || $f['state'] === 'closed' || $f['owner'] === null || $f['npc'] || $f['ask'] < 1) {
            return false;
        }
        if ($f['owner'] === $userid) {
            $out = 'It is yours already.';
            return false;
        }
        $k = MCC_FIRMS[$f['kind']];
        if ((int)$db->value('SELECT `level` FROM `users` WHERE `userid` = ?', [$userid]) < $k['level']) {
            $out = "You need to be level {$k['level']} to own one.";
            return false;
        }
        if ((int)$db->value("SELECT COUNT(*) FROM `v4_firms` WHERE `owner` = ? AND `class` = ?", [$userid, $k['class']]) > 0) {
            $out = $k['class'] === 2 ? 'You already run a giant.' : 'You already run a company. Sell it or close it first.';
            return false;
        }
        if ((int)$db->value("SELECT COUNT(*) FROM `v4_firm_offers` WHERE `firm` = ? AND `buyer` = ? AND `state` = 'open'", [$firm, $userid]) > 0) {
            $out = 'You have an offer in already. Take it back to make another.';
            return false;
        }
        if (!wallet_take($userid, 'money', $amount)) {
            $out = 'You are not carrying that much.';
            return false;
        }
        $db->insert('v4_firm_offers', ['firm' => $firm, 'buyer' => $userid, 'amount' => $amount, 'seen' => firm_seen($f), 'crew' => json_encode(firm_seen_crew($f)), 'at' => time(), 'until' => time() + MCC_OFFER_HOURS * 3600]);
        event_add($f['owner'], 'Somebody has put ' . money_formatter($amount) . ' on the table for ' . e($f['name']) . ". <a href='business.php?f={$firm}&amp;t=office'>Look at it</a>");
        $out = ['money' => -$amount, 'name' => $f['name']];
        return true;
    });
    return $out;
}

/** End an offer and give the money back: refused by the owner, taken back by the buyer, or out of time ($userid 0). */
function firm_offer_end(int $id, int $userid = 0): bool
{
    global $db;
    $o = $db->row("SELECT `o`.*, `f`.`owner`, `f`.`name` FROM `v4_firm_offers` AS `o` INNER JOIN `v4_firms` AS `f` ON `f`.`id` = `o`.`firm` WHERE `o`.`id` = ? AND `o`.`state` = 'open'", [$id]);
    if ($o === null || ($userid === 0 ? (int)$o['until'] >= time() : !in_array($userid, [(int)$o['buyer'], (int)$o['owner']], true))) {
        return false;
    }
    return $db->attempt(function () use ($db, $id, $userid, $o) {
        if ($db->exec("UPDATE `v4_firm_offers` SET `state` = 'back' WHERE `id` = ? AND `state` = 'open'", [$id]) !== 1 || !wallet_give((int)$o['buyer'], 'money', (int)$o['amount'])) {
            return false;
        }
        if ($userid !== (int)$o['buyer']) {
            event_add((int)$o['buyer'], 'Your offer for ' . e($o['name']) . ' came to nothing. Your ' . money_formatter((int)$o['amount']) . ' is back in your pocket.');
        }
        return true;
    });
}

/** Give back every offer on a company. It is locked. */
function firm_offers_return(int $firm, int $but = 0): void
{
    global $db;
    foreach ($db->all("SELECT `id`, `buyer`, `amount` FROM `v4_firm_offers` WHERE `firm` = ? AND `state` = 'open' AND `id` <> ? ORDER BY `buyer` FOR UPDATE", [$firm, $but]) as $o) {
        if ($db->exec("UPDATE `v4_firm_offers` SET `state` = 'back' WHERE `id` = ? AND `state` = 'open'", [$o['id']]) === 1) {
            wallet_give((int)$o['buyer'], 'money', (int)$o['amount']);
            event_add((int)$o['buyer'], 'The company you made an offer for has gone. Your ' . money_formatter((int)$o['amount']) . ' is back in your pocket.');
        }
    }
}

/**
 * The owner says yes. The buyer gets the company with its machines, goods, people and name; the seller gets the money
 * that was held and whatever is in the till once wages are paid. $amount is the figure the owner was shown.
 */
function firm_offer_take(array &$f, int $userid, int $id, int $amount): array|string
{
    global $db;
    $o = $db->row("SELECT * FROM `v4_firm_offers` WHERE `id` = ? AND `firm` = ? AND `state` = 'open' FOR UPDATE", [$id, $f['id']]);
    if ($o === null || (int)$o['amount'] !== $amount || (int)$o['until'] < time()) {
        return 'That offer is gone.';
    }
    $seen = (int)$o['seen'];
    if ($f['cond'] < intdiv($seen, 100) - MCC_OFFER_SLACK || firm_seen($f) % 100 < $seen % 100 || ($o['crew'] !== null && firm_stripped($f, json_decode($o['crew'], true)))) {
        return 'The place is not what it was when they offered. They would have to offer again.';
    }
    if ($f['ask'] < 1) {
        return 'You took it off the market.';
    }
    if ((int)($f['st']['arrears'] ?? 0) > 0) {
        return 'The rent is behind. It is paid before you sell: ' . ($f['state'] === 'quiet' ? 'open up again first.' : 'put money in, and it comes out of the till at midnight.');
    }
    $buyer = (int)$o['buyer'];
    firm_pay_owed($f);
    if (firm_owed_total($f['id']) > 0) {
        return 'You owe wages. Pay them before you sell.';
    }
    $post = $db->row('SELECT * FROM `v4_firm_staff` WHERE `userid` = ? AND `firm` = ? FOR UPDATE', [$buyer, $f['id']]);
    $wage = $post !== null ? firm_part($f, $post) : 0;         // they cannot work for themselves, so they go as anybody goes: paid to the hour
    if ($post !== null && firm_owed_total($f['id']) > 0) {
        return 'They work for you, and the till cannot cover their wage for today. Put money in before you sell.';
    }
    $till = $f['till'];
    $db->exec("UPDATE `v4_firm_offers` SET `state` = 'taken' WHERE `id` = ?", [$id]);
    firm_offers_return($f['id'], $id);
    // the key allows one company of a class a player: if the buyer has opened one since, nothing changes hands
    if ($db->exec('UPDATE IGNORE `v4_firms` SET `owner` = ? WHERE `id` = ? AND `owner` = ?', [$buyer, $f['id'], $userid]) !== 1) {
        return 'They have another company now and cannot take this one.';
    }
    $db->exec('DELETE FROM `v4_firm_asks` WHERE `firm` = ? AND `userid` = ?', [$f['id'], $buyer]);        // a post there is not for its owner
    tender_follow($f['id'], $buyer);
    firm_book($f['id'], ['drawn' => $till]);
    $f['owner'] = $buyer;
    $f['till'] = 0;
    $f['manager'] = $f['wash'] = $f['rough'] = $f['ask'] = 0;
    if (!wallet_give($userid, 'money', $amount + $till)) {
        return 'The money had nowhere to go.';
    }
    firm_note($f['id'], ['The company changed hands for $' . number_format($amount) . '.']);
    event_add($buyer, 'The papers are signed: ' . e($f['name']) . ' is yours. ' . ($wage > 0 ? 'You were paid ' . money_formatter($wage) . ' for your last hours in it. ' : '') . "The till is empty, so put something in it today. <a href='business.php?f={$f['id']}'>Go and see</a>");
    wire_post('money', $buyer, 'bought ' . $f['name']);
    return ['money' => $amount + $till, 'price' => $amount, 'till' => $till];
}

/* ---- rough business: only between companies in the same trade whose owners have both chosen it ---- */

/** Start or stop playing rough. You cannot hit somebody and then turn respectable the same afternoon. */
function firm_rough(array &$f, bool $on): array|string
{
    global $db;
    if (!$on && (int)$db->value('SELECT COUNT(*) FROM `v4_firm_hits` WHERE `by_firm` = ? AND `at` > ?', [$f['id'], time() - MCC_HIT_DAYS * 86400]) > 0) {
        return 'You did something to somebody this week. They are owed the chance to answer it.';
    }
    $f['rough'] = $on ? 1 : 0;
    return ['on' => $on];
}

function firm_guard(array $f): ?array
{
    $g = $f['st']['guard'] ?? null;
    return $g !== null && $g['until'] > time() ? $g : null;
}

/** Send some men round. They break things; nothing is stolen, nobody's work is undone, and insurance pays its share. */
function firm_hit(int $id, int $userid, int $ver, int $target): array|string
{
    global $db;
    if ($target === $id || $target < 1) {
        return 'Say whose windows.';
    }
    $out = 'That company is not yours to run.';
    $db->attempt(function () use ($db, $id, $userid, $ver, $target, &$out) {
        $two = firm_two($id, $target);
        [$f, $t] = [$two[$id], $two[$target]];
        if ($f === null || $f['owner'] !== $userid || $f['state'] !== 'open') {
            return false;
        }
        $now = time();
        $cost = (int)round(firm_gross($f) * MCC_HIT_COST / 100);
        $out = match (true) {
            $ver !== $f['ver'] => MCC_FIRM_STALE,
            $t === null || $t['npc'] || $t['state'] !== 'open' || $t['kind'] !== $f['kind'] || $t['owner'] === $userid => 'They are not a rival of yours.',
            rock_safe($t['owner']) => rock_no($userid),
            !$f['rough'] || !$t['rough'] => 'Both of you have to be playing rough. One of you is not.',
            (firm_guard($t)['firm'] ?? 0) === $id => 'You are being paid to look after them.',
            (int)$db->value('SELECT COUNT(*) FROM `v4_firm_hits` WHERE `by_firm` = ? AND `at` > ?', [$id, $now - MCC_HIT_DAYS * 86400]) > 0 => 'Your men are still lying low from the last time.',
            (int)$db->value('SELECT COUNT(*) FROM `v4_firm_hits` WHERE `on_firm` = ? AND `at` > ?', [$target, $now - MCC_HIT_DAYS * 86400]) > 0 => 'There is a policeman outside theirs since the last time.',
            $f['till'] < $cost => 'The men want ' . money_formatter($cost) . ' first.',
            default => null,
        };
        if ($out !== null) {
            return false;
        }
        $f['till'] -= $cost;
        $f['tended'] = max($f['tended'], firm_today());
        firm_book($id, ['running' => $cost]);
        $won = firm_chance(MCC_HIT_CHANCE - (firm_guard($t) !== null ? MCC_HIT_GUARDED : 0));
        $db->insert('v4_firm_hits', ['by_firm' => $id, 'on_firm' => $target, 'at' => $now, 'worked' => (int)$won]);
        $fine = 0;
        if ($won) {
            [$percent, $worn, $trade, $days] = MCC_HIT_DAMAGE;
            $loss = (int)round(firm_gross($t) * $percent / 100 * (100 - MCC_FIRM_COVER[firm_covered($t)][2]) / 100);
            $loss = min($loss, max(0, $t['till'] - firm_reserve($target)));
            $t['till'] -= $loss;
            $t['cond'] = max(100, $t['cond'] - $worn);
            $t['st']['boost'][] = [$trade, $days];
            firm_book($target, ['losses' => $loss]);
            firm_note($target, ['Somebody came in the night with hammers. It cost $' . number_format($loss) . ' to put right.']);
            firm_save($t);
        } else {
            $fine = min($f['till'], (int)round(firm_gross($f) * 0.2));
            $f['till'] -= $fine;
            $f['heat'] = min(1000, $f['heat'] + 100);
            firm_book($id, ['losses' => $fine]);
        }
        firm_save($f);
        event_add($t['owner'], $won ? 'Somebody broke up ' . e($t['name']) . ' in the night. It smells of ' . e($f['name']) . '.' : 'Men with hammers were seen off at ' . e($t['name']) . '. They worked for ' . e($f['name']) . '.');
        $out = ['won' => $won, 'cost' => $cost, 'fine' => $fine, 'name' => $t['name']];
        return true;
    });
    return $out;
}

/** Offer to look after a rival for a week, for a price. They can say no; if they say yes you cannot touch them and others find it harder. */
function firm_guard_offer(array $f, int $target, int $price): array|string
{
    global $db;
    $t = $target !== $f['id'] ? firm_get($target) : null;
    if ($t === null || $t['npc'] || $t['state'] !== 'open' || $t['kind'] !== $f['kind'] || $t['owner'] === $f['owner']) {
        return 'They are not a rival of yours.';
    }
    if (!$f['rough'] || !$t['rough']) {
        return 'Both of you have to be playing rough. One of you is not.';
    }
    $most = (int)round(firm_gross($t) * MCC_GUARD_MAX / 100);
    if ($price < 1 || $price > $most) {
        return 'For a place that size, a week costs at most ' . money_formatter($most) . '.';
    }
    $db->run('REPLACE INTO `v4_firm_guards` (`by_firm`, `on_firm`, `price`, `until`) VALUES (?, ?, ?, ?)', [$f['id'], $target, $price, time() + 86400 * 3]);
    event_add($t['owner'], e($f['name']) . ' suggests that for ' . money_formatter($price) . " nothing would happen to you for a week. <a href='business.php?f={$target}&amp;t=trade'>Think about it</a>");
    return ['name' => $t['name']];
}

/** Say yes to protection: the money goes from one till to the other and the week starts. $price is the figure you were shown. */
function firm_guard_take(int $id, int $userid, int $by, int $price): array|string
{
    global $db;
    $out = 'They are not offering that any more.';
    $db->attempt(function () use ($db, $id, $userid, $by, $price, &$out) {
        $two = firm_two($id, $by);
        [$f, $b] = [$two[$id], $two[$by]];
        if ($f === null || $f['owner'] !== $userid || $b === null || $b['state'] !== 'open' || !$b['rough'] || !$f['rough']
            || $db->exec('DELETE FROM `v4_firm_guards` WHERE `by_firm` = ? AND `on_firm` = ? AND `price` = ? AND `until` > ?', [$by, $id, $price, time()]) !== 1) {
            return false;
        }
        if ($f['till'] < $price) {
            $out = 'The till cannot cover it.';
            return false;
        }
        $f['till'] -= $price;
        $f['st']['guard'] = ['firm' => $by, 'name' => $b['name'], 'until' => time() + MCC_GUARD_DAYS * 86400];
        $b['till'] += $price;
        firm_book($id, ['running' => $price]);
        firm_book($by, ['other' => $price]);
        firm_save($f);
        firm_save($b);
        event_add($b['owner'], e($f['name']) . ' paid you ' . money_formatter($price) . ' to keep the peace for a week.');
        $out = ['name' => $b['name'], 'price' => $price];
        return true;
    });
    return $out;
}

/* ---- the sea ---- */

/** The chart: open plots, plus whatever this rig has leased. New plots appear as old ones go. */
function rig_chart(int $firm): array
{
    global $db;
    $ask = fn () => $db->all("SELECT `p`.`id`, `p`.`spot`, `p`.`name`, `p`.`depth`, `p`.`word`, `p`.`state`, `p`.`firm`, `p`.`opens`, (SELECT COUNT(*) FROM `v4_firm_bids` AS `n` WHERE `n`.`plot` = `p`.`id`) AS `bids`, `b`.`amount` AS `bid`, `s`.`reads`, `s`.`total`
        FROM `v4_firm_plots` AS `p` LEFT JOIN `v4_firm_bids` AS `b` ON `b`.`plot` = `p`.`id` AND `b`.`firm` = ? LEFT JOIN `v4_firm_surveys` AS `s` ON `s`.`plot` = `p`.`id` AND `s`.`firm` = ?
        WHERE `p`.`state` = 'open' OR (`p`.`firm` = ? AND `p`.`state` = 'leased') ORDER BY `p`.`spot`, `p`.`id`", [$firm, $firm, $firm]);
    $rows = $ask();
    if (count(array_filter($rows, fn (array $r): bool => $r['state'] === 'open')) < MCC_RIG_PLOTS && (int)$db->value("SELECT GET_LOCK(CONCAT('mcc_firm_sea', '_', LEFT(MD5(DATABASE()), 16)), 5)") === 1) {
        $open = array_column($db->all("SELECT `spot` FROM `v4_firm_plots` WHERE `state` IN ('open', 'leased')"), 'spot');
        $free = array_diff(range(0, 27), array_map('intval', $open));
        shuffle($free);
        $missing = MCC_RIG_PLOTS - (int)$db->value("SELECT COUNT(*) FROM `v4_firm_plots` WHERE `state` = 'open'");
        $new = [];
        for ($i = 0; $i < $missing; $i++) {
            $p = rig_plot_new();
            array_push($new, $free[$i] ?? random_int(0, 27), MCC_RIG_NAMES[random_int(0, count(MCC_RIG_NAMES) - 1)] . ' ' . random_int(2, 98), $p['size'], $p['pressure'], $p['depth'], $p['word']);
        }
        if ($new) {
            $db->run('INSERT INTO `v4_firm_plots` (`spot`, `name`, `size`, `pressure`, `depth`, `word`) VALUES ' . implode(', ', array_fill(0, $missing, '(?, ?, ?, ?, ?, ?)')), $new);
        }
        $db->value("SELECT RELEASE_LOCK(CONCAT('mcc_firm_sea', '_', LEFT(MD5(DATABASE()), 16)))");
        $rows = $ask();
    }
    return $rows;
}

/** How good the geologist is: the best of them, or a hired hand. */
function rig_geologist(array $staff): float
{
    return max([MCC_FIRM_HAND, ...array_map(fn (array $s): float => $s['post'] === 'geologist' ? $s['q'] : 0.0, $staff)]);
}

/** Take a reading of a plot. The more of them, the nearer the average is to the truth. */
function rig_survey(array &$f, int $plot): array|string
{
    global $db;
    $p = $db->row("SELECT `id`, `name`, `size`, `state`, `firm` FROM `v4_firm_plots` WHERE `id` = ?", [$plot]);
    if ($p === null || ($p['state'] !== 'open' && (int)$p['firm'] !== $f['id'])) {
        return 'That plot is not on the chart any more.';
    }
    $had = (int)$db->value('SELECT `reads` FROM `v4_firm_surveys` WHERE `firm` = ? AND `plot` = ?', [$f['id'], $plot], 0);
    if ($had >= MCC_RIG_SURVEY_MAX) {
        return 'Another reading would tell you nothing new.';
    }
    if ($f['till'] < MCC_RIG_SURVEY) {
        return 'The survey boat wants ' . money_formatter(MCC_RIG_SURVEY) . ' and the till does not have it.';
    }
    $f['till'] -= MCC_RIG_SURVEY;
    firm_book($f['id'], ['running' => MCC_RIG_SURVEY]);
    $read = rig_reading((int)$p['size'], rig_geologist(firm_staff($f['id'], 'rig')));
    $db->run('INSERT INTO `v4_firm_surveys` (`firm`, `plot`, `reads`, `total`) VALUES (?, ?, 1, ?) ON DUPLICATE KEY UPDATE `reads` = `reads` + 1, `total` = `total` + VALUES(`total`)', [$f['id'], $plot, $read]);
    return ['name' => $p['name'], 'read' => $read, 'reads' => $had + 1];
}

/** Take a lease at once for more than the asking price, or put a sealed bid in for at least the asking price. The money is held from now. */
function rig_lease(array &$f, int $plot, int $bid = 0): array|string
{
    global $db;
    $p = $db->row("SELECT * FROM `v4_firm_plots` WHERE `id` = ? AND `state` = 'open' FOR UPDATE", [$plot]);
    if ($p === null || ((int)$p['opens'] > 0 && (int)$p['opens'] <= time())) {
        return 'That plot has just gone.';
    }
    $asks = MCC_RIG_ASK[$p['word']];
    if ($bid === 0) {
        $price = (int)round($asks * MCC_RIG_NOW);
        if ((int)$p['opens'] > 0) {
            return 'There are sealed bids in on that one. It goes to the highest.';
        }
        if ($f['till'] < $price) {
            return 'They want ' . money_formatter($price) . ' and the till does not have it.';
        }
        $f['till'] -= $price;
        firm_book($f['id'], ['running' => $price]);
        $db->exec("UPDATE `v4_firm_plots` SET `state` = 'leased', `firm` = ? WHERE `id` = ?", [$f['id'], $plot]);
        return ['name' => $p['name'], 'price' => $price, 'bid' => false];
    }
    if ($bid < $asks) {
        return 'They will not open an envelope with less than ' . money_formatter($asks) . ' in it.';
    }
    if ($f['till'] < $bid) {
        return 'The till does not have that much.';
    }
    if ($db->exec('INSERT IGNORE INTO `v4_firm_bids` (`plot`, `firm`, `amount`, `at`) VALUES (?, ?, ?, ?)', [$plot, $f['id'], $bid, time()]) !== 1) {
        return 'You have a bid in on that one. It is sealed.';
    }
    $f['till'] -= $bid;
    firm_book($f['id'], ['running' => $bid]);
    if ((int)$p['opens'] === 0) {
        $p['opens'] = time() + MCC_RIG_BID_HOURS * 3600;
        $db->exec('UPDATE `v4_firm_plots` SET `opens` = ? WHERE `id` = ?', [$p['opens'], $plot]);
    }
    return ['name' => $p['name'], 'price' => $bid, 'bid' => true, 'opens' => (int)$p['opens']];
}

/** Open the envelopes for a plot: the highest has the lease (the first in, if two are the same), everybody else has their money back. */
function rig_open_bids(int $plot): bool
{
    global $db;
    return $db->attempt(function () use ($db, $plot) {
        $firms = [];
        foreach ($db->all('SELECT `firm` FROM `v4_firm_bids` WHERE `plot` = ? ORDER BY `firm`', [$plot]) as $b) {
            $firms[(int)$b['firm']] = firm_get((int)$b['firm'], true);
        }
        $p = $db->row("SELECT * FROM `v4_firm_plots` WHERE `id` = ? AND `state` = 'open' AND `opens` BETWEEN 1 AND ? FOR UPDATE", [$plot, time()]);
        if ($p === null) {
            return false;
        }
        $won = null;
        $bids = $db->all('SELECT * FROM `v4_firm_bids` WHERE `plot` = ? ORDER BY `amount` DESC, `at`, `firm` FOR UPDATE', [$plot]);
        foreach ($bids as $b) {
            if (!array_key_exists((int)$b['firm'], $firms)) {
                return false;                                  // an envelope came in between looking and locking; the next look finds them all
            }
        }
        foreach ($bids as $b) {
            $f = $firms[(int)$b['firm']] ?? null;
            if ($f === null || $f['state'] === 'closed') {
                continue;
            }
            if ($won === null) {
                $won = $f['id'];
                event_add($f['owner'], "The envelopes are open. {$p['name']} is leased to " . e($f['name']) . ' for ' . money_formatter((int)$b['amount']) . ". <a href='business.php?f={$f['id']}&amp;t=sea'>To the chart</a>");
                continue;
            }
            $f['till'] += (int)$b['amount'];
            firm_book($f['id'], ['running' => -(int)$b['amount']]);
            firm_save($f);
            event_add($f['owner'], "Somebody bid more than you for {$p['name']}. Your " . money_formatter((int)$b['amount']) . ' is back in the till.');
        }
        $db->exec('DELETE FROM `v4_firm_bids` WHERE `plot` = ?', [$plot]);
        $db->exec($won === null ? "UPDATE `v4_firm_plots` SET `opens` = 0 WHERE `id` = ?" : "UPDATE `v4_firm_plots` SET `state` = 'leased', `firm` = {$won} WHERE `id` = ?", [$plot]);
        return true;
    });
}

/** Everything that is decided on the rig itself. The company is locked; $crew is the crew as one number. */
function rig_do(array &$f, string $what, int $slot, string $how, int $plot): array|string
{
    global $db;
    if ($f['kind'] !== 'rig') {
        return 'You are a long way from the sea.';
    }
    $w = $f['st']['units'][$slot] ?? null;
    if ($w === null && in_array($what, ['spud', 'drill', 'kick', 'choke', 'clear', 'plug'], true)) {
        return 'There is no such slot.';
    }
    $was = $f['till'];
    $notes = $wire = [];
    $out = null;
    switch ($what) {
        case 'spud':
            if ($w['s'] !== 'empty') {
                return 'That slot is in use.';
            }
            $p = $db->row("SELECT * FROM `v4_firm_plots` WHERE `id` = ? AND `state` = 'leased' AND `firm` = ? FOR UPDATE", [$plot, $f['id']]);
            if ($p === null) {
                return 'You have no lease on that plot.';
            }
            $db->exec("UPDATE `v4_firm_plots` SET `state` = 'drilled' WHERE `id` = ?", [$plot]);
            $f['st']['units'][$slot] = rig_well($p);
            $out = ['say' => 'The drill is over ' . e($p['name']) . '. Say how fast.'];
            break;
        case 'drill':
            if ($w['s'] !== 'drill' || $w['ready'] > 0 || !isset(MCC_RIG_PACES[$how])) {
                return 'The drill is turning already.';
            }
            if (!rig_drill($f, $slot, $how, time())) {
                return 'A stage costs ' . money_formatter((int)round(MCC_RIG_STAGE * MCC_RIG_PACES[$how]['cost'])) . ' and the till does not have it.';
            }
            $f['st']['units'][$slot]['on'] = $plot > 0 ? 1 : 0;       // the same field carries "keep going"
            $out = ['say' => 'Down it goes. This stage takes ' . MCC_RIG_PACES[$how]['hours'] . ' hours.'];
            break;
        case 'kick':
            if ($w['s'] !== 'kick') {
                return 'It is over, one way or the other.';
            }
            $held = rig_answer($f, $slot, $how === 'push', firm_crew($f, firm_staff($f['id'], 'rig')), $notes, $wire);
            $out = ['say' => implode(' ', $notes), 'held' => $held];
            break;
        case 'choke':
            if ($w['s'] !== 'flow' || !isset(MCC_RIG_CHOKES[$how])) {
                return 'There is nothing coming up there.';
            }
            $f['st']['units'][$slot]['choke'] = $how;
            $out = ['say' => e($w['name']) . ' is ' . strtolower(MCC_RIG_CHOKES[$how]['name']) . '.'];
            break;
        case 'clear':
            if ($w['s'] !== 'blown') {
                return 'There is nothing to clear.';
            }
            if ($f['till'] < $w['cost']) {
                return 'The salvage crew want ' . money_formatter($w['cost']) . ' and the till does not have it.';
            }
            $f['till'] -= $w['cost'];
            $f['st']['units'][$slot] = ['s' => 'empty'];
            $out = ['say' => 'The wreck is gone and the slot is clear.'];
            break;
        case 'plug':
            if (!in_array($w['s'], ['flow', 'dry'], true)) {
                return 'You cannot plug that.';
            }
            $f['st']['units'][$slot] = ['s' => 'empty'];
            $out = ['say' => e($w['name']) . ' is plugged. The slot is free for another.'];
            break;
        default:
            return 'Nobody aboard knows how to do that.';
    }
    if ($f['till'] !== $was) {
        firm_book($f['id'], $f['till'] < $was ? ['running' => $was - $f['till']] : ['other' => $f['till'] - $was]);
    }
    firm_note($f['id'], $notes);
    rig_tell($f, $wire);
    return $out;
}

function rig_tell(array $f, array $wire): void
{
    foreach ($wire as [$kind, $text]) {
        wire_post($kind, (int)$f['owner'], $text, $f['city']);
        if (str_contains($text, 'struck oil') || str_contains($text, 'gusher')) {
            progress_add((int)$f['owner'], 'wells');
            living_deed((int)$f['owner'], 'drill', 3);
        }
    }
}

/** Whatever came due on the rig since anybody looked: called when a page is opened, before it is drawn. */
function rig_catch_up(array $f): array
{
    global $db;
    $now = time();
    if ($f['kind'] !== 'rig' || $f['state'] !== 'open' || !array_filter($f['st']['units'], fn (array $w): bool => ($w['ready'] ?? 0) > 0 && $w['ready'] <= $now)) {
        return $f;
    }
    $sky = firm_sky_now(firm_world()[firm_today()]['sky'], $f['city']);
    return $db->transaction(function () use ($f, $now, $sky): array {
        $f = firm_get($f['id'], true);
        $was = $f['till'];
        [$notes, $wire] = rig_due_all($f, $now, $sky, firm_crew($f, firm_staff($f['id'], 'rig')));
        if (!$notes) {
            return $f;
        }
        firm_book($f['id'], $f['till'] < $was ? ['running' => $was - $f['till']] : ['other' => $f['till'] - $was]);
        firm_note($f['id'], $notes);
        rig_tell($f, $wire);
        firm_save($f);
        return firm_get($f['id']);
    });
}
