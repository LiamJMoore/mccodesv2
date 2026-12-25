<?php
declare(strict_types=1);

/**
 * LMCodes: how residents buy and sell. They are there so that a listing finds a buyer and a buyer finds a listing, and
 * they must never be a way to make money out of nothing. What keeps them honest:
 *
 *  1. Every item has a bid (what they give) and an ask (what they want), and shop resale < bid < ask <= shop price. So
 *     nothing bought from a shop or from one resident can be sold to another at a profit.
 *  2. The bid for something that can be made is never above nine tenths of the cheapest way to make it, counting parts
 *     at the lower of the shop's price and a resident's; and no resident sells parts cheaply enough for the finished
 *     thing to be worth more than they cost.
 *  3. What all the residents together spend on one player's goods in a day has a limit, resident_cap(). What counts against it is what they pay above the
 *     shop's price, three times over (resident_charge(), ResidentOrders.php).
 *  4. They never list below a player, and list where fewer than two of a thing are on sale.
 *  5. On a player's lot they give the starting price, up to their bid; or, where that is less than half of what a shop pays, what a shop pays. Once a player has bid they go over
 *     them only while the lot could still be had for less than a shop pays, and then to that sum and no further: nobody gives their things away because one hand went
 *     up early, and nobody gains by it, for the seller could have had as much from the shop, and more, as the house keeps its cut. They never go over a player who has
 *     bid what a shop pays, nor bid against one for another resident's lot.
 *  6. Players have first pick (resident_first_pick): of a fair listing or order for half a day when others have been about to see it, and of a lot
 *     until it is near its end. Nobody waits longer than that to sell, and the price is the same whenever they do, so there is nothing in timing it.
 *
 * tools/dev/residents.php checks 1 and 2 for every item and recipe of the game it is run on. tests/v4/residents.py runs it.
 *
 * Worth to a player who sells to them all they will take, above what a shop would have given for the same goods: a third of
 * the cap, and up to half of it on the few things they pay twice the shop's price for. A third is at level 5 $370 a day, at level 20 $3,500, at level 50 $21,000. With the day's job and a race that is
 * always won (ResidentLife.php) $1,400, $7,200 and $31,000: 10%, 8% and 5% of an active player's day by
 * tools/dev/economy.php. That is the ceiling, not what most will see.
 */
const MCC_RESIDENT_CAP = [500, 25, 65];   // the most they pay one player in a day: this, and this for each level squared. From the last level on only the level itself counts, as it does in an ordinary day
const MCC_RESIDENT_WAIT = 1800;            // seconds a player's listing or order is left alone at the least...
const MCC_RESIDENT_PICK = 12 * 3600;       // ...and this long while another player has been about...
const MCC_RESIDENT_PICK_SEEN = 86400;      // ...in this many seconds...
const MCC_RESIDENT_PICK_FROM = 5;          // ...unless whoever put it up is below this level: a newcomer needs the money tonight
const MCC_RESIDENT_FLOOR = 3 * 3600;       // with others about, a lot nobody has bid on is theirs to bid on for this long before it closes, or half its time if that is less
const MCC_RESIDENT_BID = 30;               // the bid: this far, in percent, from what a shop pays to what a shop asks
const MCC_RESIDENT_ASK = 80;               // the ask: this far
const MCC_RESIDENT_UNSOLD = 220;           // a thing no shop sells is counted as new at this percent of its resale price
const MCC_RESIDENT_DEAR = 400000;          // things worth more than this new are left to players
const MCC_RESIDENT_CHEAP = 20;             // and so are trifles a shop pays less than this for
const MCC_RESIDENT_FINDS = 10000;          // parts no shop sells: they find ones worth at most this
const MCC_RESIDENT_SHELF = 120;            // listings residents have on the item market at once, all of them together...
const MCC_RESIDENT_SHELF_LEAST = 60;       // ...less one for each thing a player has there, down to this many...
const MCC_RESIDENT_SHELF_EACH = 5;         // ...and no one player's count for more than this
const MCC_RESIDENT_LOTS = 5;               // lots residents have open at the auction house at once

/** What all residents together may count against one player for goods in a day (resident_charge). */
function resident_cap(int $level): int
{
    return MCC_RESIDENT_CAP[0] + MCC_RESIDENT_CAP[1] * $level * min($level, MCC_RESIDENT_CAP[2]);
}

/** Every price: item => ['bid', 'ask', 'cost' => what a resident pays to have one to sell, 'made' => what they give on an order for what is made at the bench]. 0 is "does not deal in it". */
function resident_prices(): array
{
    global $db;
    $items = array_column($db->all('SELECT `i`.*, `t`.`itmtypename`, EXISTS (SELECT 1 FROM `shopitems` AS `s` WHERE `s`.`sitemITEMID` = `i`.`itmid`) AS `shop` FROM `items` AS `i` LEFT JOIN `itemtypes` AS `t` ON `t`.`itmtypeid` = `i`.`itmtype`'), null, 'itmid');
    $recipes = array_column($db->all('SELECT `id`, `result_item`, `result_qty`, `min_level`, `cost`, `enabled` FROM `v3_recipes`'), null, 'id');
    foreach ($db->all('SELECT `recipe`, `item`, `qty` FROM `v3_recipe_parts`') as $p) {
        if (isset($recipes[$p['recipe']])) {
            $recipes[$p['recipe']]['parts'][(int)$p['item']] = (int)$p['qty'];
        }
    }
    $part = [];
    foreach ($recipes as $r) {
        $part += $r['parts'] ?? [];
    }
    $out = $new = [];
    foreach ($items as $id => $i) {
        [$buy, $sell] = [(int)$i['itmbuyprice'], (int)$i['itmsellprice']];
        $shop = (int)$i['itmbuyable'] === 1 && (int)$i['shop'] === 1 && $buy > 0;
        // for a thing no shop has, a guess at its price new; never used as what it costs to make something, see below
        $new[$id] = [$shop ? $buy : 0, $sell];
        $worth = $shop ? $buy : intdiv($sell * MCC_RESIDENT_UNSOLD, 100);
        $out[$id] = ['bid' => 0, 'ask' => 0, 'cost' => 0];
        if ($sell < MCC_RESIDENT_CHEAP || $worth > MCC_RESIDENT_DEAR || $sell * 10 > $worth * 7 || preg_match('/heirloom|relic|favour/i', (string)$i['itmtypename']) || !resident_plain_goods($i)) {
            continue;                       // heirlooms are held for their price, and anything that turns into money is not goods
        }
        $out[$id]['bid'] = (int)floor($sell + ($worth - $sell) * MCC_RESIDENT_BID / 100);
        $ask = (int)ceil($sell + ($worth - $sell) * MCC_RESIDENT_ASK / 100);
        if ($shop) {
            $out[$id]['ask'] = $ask;
            $out[$id]['cost'] = $buy;
        } elseif (isset($part[$id]) && $sell <= MCC_RESIDENT_FINDS && preg_match('/part|material|component/i', (string)$i['itmtypename'])) {
            $out[$id]['ask'] = $ask;
            $out[$id]['cost'] = $sell;      // what they gave whoever found it
        }
    }
    // the least it can cost a player to have one of these parts: a shop, or a resident; or what they give up by not selling it
    $least = fn (int $id): int => min(array_filter([$new[$id][0] ?? 0, $out[$id]['ask'] ?? 0]) ?: [max($new[$id][1] ?? 0, 0)]);
    $making = fn (array $r): int => (int)$r['cost'] + array_sum(array_map(fn (int $id, int $q): int => $least($id) * $q, array_keys($r['parts'] ?? []), $r['parts'] ?? []));
    foreach ($recipes as $r) {              // no bargain parts for a recipe that would then pay for itself at the shop
        $made = (int)$r['result_qty'] * ($new[$r['result_item']][1] ?? 0);
        if ($making($r) < $made * 1.02) {
            foreach (array_keys($r['parts'] ?? []) as $id) {
                $out[$id]['ask'] = $out[$id]['ask'] > 0 ? $new[$id][0] : 0;
            }
        }
    }
    for ($again = 0; $again < 2; $again++) {
        foreach ($recipes as $r) {
            $id = (int)$r['result_item'];
            if (isset($out[$id])) {
                $out[$id]['bid'] = min($out[$id]['bid'], (int)floor($making($r) / max(1, (int)$r['result_qty']) * 0.9));
            }
        }
    }
    foreach ($out as $id => $p) {
        if ($p['bid'] <= $new[$id][1]) {
            $out[$id]['bid'] = 0;           // a shop gives as much: sell it there
        }
    }
    return resident_prices_made($out, $items, $recipes);
}

/** Nothing that turns into money, gold, experience or a stat when used: only food, medicine, and things that do nothing by themselves. */
function resident_plain_goods(array $item): bool
{
    foreach (item_effects($item) as $f) {
        if (!in_array($f['stat'], ['energy', 'will', 'brave', 'hp', 'hospital', 'jail'], true)) {
            return false;
        }
    }
    return true;
}

/** Work the prices out again and keep them, so that a turn at the market is one look in a small table. */
function resident_prices_keep(): void
{
    global $db;
    $rows = array_filter(resident_prices(), fn (array $p): bool => $p['bid'] > 0 || $p['ask'] > 0);
    $db->transaction(function () use ($db, $rows): void {
        $db->exec('DELETE FROM `v4_resident_prices`');
        foreach (array_chunk($rows, 100, true) as $some) {
            $v = [];
            foreach ($some as $id => $p) {
                array_push($v, $id, $p['bid'], $p['ask'], $p['cost'], $p['made']);
            }
            $db->run('INSERT INTO `v4_resident_prices` (`item`, `bid`, `ask`, `cost`, `made`) VALUES ' . implode(', ', array_fill(0, count($some), '(?, ?, ?, ?, ?)')), $v);
        }
    });
}

/**
 * Count $cost against what residents may still pay this player today. Call inside a transaction: the row is held until it
 * ends. Returns how much room there was, and counts $cost only if it fits in it. For goods $cost is resident_charge(), not the money.
 */
function resident_room(int $player, int $level, int $cost, bool $count = true): int
{
    global $db;
    $db->run('INSERT IGNORE INTO `v4_resident_sales` (`userid`, `day`, `spent`) VALUES (?, ?, 0)', [$player, date('Y-m-d')]);
    $spent = (int)$db->value('SELECT `spent` FROM `v4_resident_sales` WHERE `userid` = ? AND `day` = ? FOR UPDATE', [$player, date('Y-m-d')], 0);
    $room = max(0, resident_cap($level) - $spent);
    if ($count && $cost <= $room) {
        $db->exec('UPDATE `v4_resident_sales` SET `spent` = `spent` + ? WHERE `userid` = ? AND `day` = ?', [$cost, $player, date('Y-m-d')]);
    }
    return $room;
}

/** Up to two of the players seen in the last day, whoever they are: enough to know whether anybody else is there to buy. */
function resident_onlookers(): array
{
    global $db;
    return array_map('intval', array_column($db->all('SELECT `userid` FROM `users` WHERE `laston` > ? AND `user_level` <> 0' . cast_not_sql('`userid`') . ' ORDER BY `laston` DESC LIMIT 2', [time() - MCC_RESIDENT_PICK_SEEN]), 'userid'));
}

/** SQL for the latest time something may have been put up and be a resident's to take. $who, $level: the columns with whose it is and their level. $seen: resident_onlookers(), if the caller has asked. */
function resident_first_pick(string $who, string $level, ?array $seen = null): string
{
    [$soon, $late] = [time() - MCC_RESIDENT_WAIT, time() - MCC_RESIDENT_PICK];
    $seen ??= resident_onlookers();
    return match (count($seen)) {
        0 => (string)$soon,
        1 => "IF({$who} = {$seen[0]} OR {$level} < " . MCC_RESIDENT_PICK_FROM . ", {$soon}, {$late})",
        default => "IF({$level} < " . MCC_RESIDENT_PICK_FROM . ", {$soon}, {$late})",
    };
}

/** A turn at the item market: buy what a player has priced fairly, or a neighbour's goods, or put something up. Returns whether anything came of it. */
function resident_market(array $u, array $marks): bool
{
    global $db;
    $id = (int)$u['userid'];
    $db->exec('DELETE FROM `inventory` WHERE `inv_userid` = ?', [$id]);          // what they bought last time is eaten, worn out or given away
    $seen = resident_onlookers();
    $r = $db->row('SELECT `m`.`imID`, `m`.`imITEM`, `m`.`imPRICE`, `m`.`imQTY`, `m`.`imADDER`, `u`.`level`, `p`.`bid`, `i`.`itmsellprice` AS `resale` FROM `itemmarket` AS `m` INNER JOIN `items` AS `i` ON `i`.`itmid` = `m`.`imITEM` INNER JOIN `v4_resident_prices` AS `p` ON `p`.`item` = `m`.`imITEM` AND `m`.`imPRICE` <= `p`.`bid`
        INNER JOIN `users` AS `u` ON `u`.`userid` = `m`.`imADDER` AND `u`.`user_level` <> 0 LEFT JOIN `v4_resident_sales` AS `s` ON `s`.`userid` = `u`.`userid` AND `s`.`day` = ?
        WHERE `m`.`imCURRENCY` = \'money\' AND `m`.`imID` <= ? AND `m`.`imTIME` <= ' . resident_first_pick('`m`.`imADDER`', '`u`.`level`', $seen) . ' AND `m`.`imPRICE` <= ? AND COALESCE(`s`.`spent`, 0) + ' . resident_charge_sql('`m`.`imPRICE`', '`i`.`itmsellprice`') . ' <= ' . MCC_RESIDENT_CAP[0] . ' + ' . MCC_RESIDENT_CAP[1] . ' * `u`.`level` * LEAST(`u`.`level`, ' . MCC_RESIDENT_CAP[2] . ') ORDER BY `m`.`imID` LIMIT 1',
        [date('Y-m-d'), (int)($marks['seen'][0] ?? 0), (int)$u['money']]);
    if ($r !== null) {
        return resident_buys($u, $r);
    }
    $mine = $db->all('SELECT `imID` FROM `itemmarket` WHERE `imADDER` = ? ORDER BY `imID`', [$id]);
    $n = random_int(1, 10);
    if (want_resident_brings($u, $seen) || ($n === 10 && want_resident_asks($u))) {      // what players have asked for, and now and then an order of their own (engine/mods/Want.php)
        return true;
    }
    if ($n <= 3 && ($r = $db->row('SELECT `m`.`imID`, `m`.`imITEM`, `m`.`imPRICE`, `m`.`imQTY`, `m`.`imADDER` FROM `itemmarket` AS `m` INNER JOIN `v4_residents` AS `x` ON `x`.`userid` = `m`.`imADDER`
            WHERE `m`.`imADDER` <> ? AND `m`.`imCURRENCY` = \'money\' AND `m`.`imPRICE` <= ? ORDER BY `m`.`imID` LIMIT 1', [$id, (int)$u['money']])) !== null) {
        if (!str_contains(market_buy($id, (int)$r['imID'], 1), 'You bought')) {
            return false;
        }
        resident_book('between', 0);
        resident_got((int)$r['imADDER'], 'shop');
        return true;
    }
    if ($mine && ($n === 4 || count($mine) >= 3)) {      // it has not sold: take it home and try something else next time
        market_unlist($id, (int)$mine[0]['imID']);
        return true;
    }
    return resident_lists($u);
}

/** Buy from a player's listing, within the day's limit for that player. $r: the listing, with the seller's `level`, and `resale` if the caller has it. */
function resident_buys(array $u, array $r): bool
{
    global $db;
    [$id, $seller, $price] = [(int)$u['userid'], (int)$r['imADDER'], (int)$r['imPRICE']];
    $resale = (int)($r['resale'] ?? $db->value('SELECT `itmsellprice` FROM `items` WHERE `itmid` = ?', [(int)$r['imITEM']], 0));
    return $db->attempt(function () use ($id, $seller, $price, $resale, $r, $u): bool {
        players_lock($id, $seller);
        $room = resident_room($seller, (int)$r['level'], 0, false);
        $qty = min((int)$r['imQTY'], resident_takes($room, $price, $resale), intdiv((int)$u['money'], $price), 10);
        if ($qty < 1 || !str_contains(market_buy($id, (int)$r['imID'], $qty), 'You bought')) {
            return false;
        }
        resident_room($seller, (int)$r['level'], resident_charge($price, $resale, $qty));
        resident_book('bought', $qty * $price, $qty);
        resident_bond($id, $seller, 0, 'sold');
        resident_wears($u, (int)$r['imITEM']);
        return true;
    });
}

/** Get some stock in and put it on the market: from the shop at the shop's price, or parts from whoever finds them. */
function resident_lists(array $u): bool
{
    global $db;
    $id = (int)$u['userid'];
    $on = $db->row('SELECT COALESCE(SUM(IF(`s`.`user_level` = 0, `s`.`n`, 0)), 0) AS `theirs`, COALESCE(SUM(IF(`s`.`user_level` = 0, 0, LEAST(`s`.`things`, ' . MCC_RESIDENT_SHELF_EACH . '))), 0) AS `players`
        FROM (SELECT `x`.`user_level`, COUNT(*) AS `n`, COUNT(DISTINCT `m`.`imITEM`) AS `things` FROM `itemmarket` AS `m` INNER JOIN `users` AS `x` ON `x`.`userid` = `m`.`imADDER` GROUP BY `x`.`userid`, `x`.`user_level`) AS `s`');
    if ((int)$on['theirs'] >= max(MCC_RESIDENT_SHELF_LEAST, MCC_RESIDENT_SHELF - (int)$on['players'])) {
        return false;                       // players' things are not to be looked for among theirs
    }
    $p = $db->row("SELECT `p`.*, (SELECT IF(`i`.`itmbuyable` = 1, `i`.`itmbuyprice`, 0) FROM `items` AS `i` WHERE `i`.`itmid` = `p`.`item`) AS `new`, (SELECT MIN(`m`.`imPRICE`) FROM `itemmarket` AS `m` INNER JOIN `users` AS `x` ON `x`.`userid` = `m`.`imADDER` AND `x`.`user_level` <> 0 WHERE `m`.`imITEM` = `p`.`item` AND `m`.`imCURRENCY` = 'money') AS `player`
        FROM `v4_resident_prices` AS `p` WHERE `p`.`ask` > 0 AND `p`.`cost` BETWEEN ? AND ? AND (SELECT COUNT(*) FROM `itemmarket` AS `n` WHERE `n`.`imITEM` = `p`.`item`) + (SELECT COUNT(*) FROM `v3_stall_stock` AS `k` WHERE `k`.`item` = `p`.`item`) < 2 ORDER BY RAND() LIMIT 1", [intdiv((int)$u['money'], 400), (int)$u['money']]);
    if ($p === null) {
        return false;
    }
    $qty = max(1, min(random_int(1, 6), intdiv((int)$u['money'], 2 * max(1, (int)$p['cost']))));
    $most = (int)$p['new'] > (int)$p['ask'] ? (int)$p['new'] : (int)((int)$p['ask'] * 1.1);      // not all of them ask the same: up to the shop's price
    $price = max(random_int((int)$p['ask'], max((int)$p['ask'], $most)), (int)$p['player']);        // and never below a player who is selling it
    return $db->attempt(function () use ($db, $id, $p, $qty, $price): bool {
        players_lock($id);
        if (!resident_pay($id, -$qty * (int)$p['cost'], 'stock')) {
            return false;
        }
        item_add($id, (int)$p['item'], $qty);
        $inv = (int)$db->value('SELECT `inv_id` FROM `inventory` WHERE `inv_userid` = ? AND `inv_itemid` = ? ORDER BY `inv_id` LIMIT 1', [$id, (int)$p['item']], 0);
        resident_book('listed', 0, $qty);
        return str_contains(market_list($id, $inv, $qty, $price, 'money'), 'Item added');
    });
}

/** A turn at the auction house: bid on a lot, or put one up. */
function resident_auction(array $u): bool
{
    global $db;
    [$id, $money] = [(int)$u['userid'], (int)$u['money']];
    // one nobody has bid on: a player's, up to the bid, or another resident's. Or a player's that another player would get for less than a shop pays: a resident
    // sets the floor there, and fights no one for what is above it. Only lots that fit into what the seller may still have today, or one that does not would keep them all from the rest
    $shop = '`a`.`qty` * `i`.`itmsellprice`';
    $amount = "IF(`s`.`user_level` = 0, `a`.`start_bid`, IF(`a`.`bidder` = 0 AND 2 * `a`.`start_bid` >= {$shop}, `a`.`start_bid`, {$shop}))";
    $seen = resident_onlookers();
    $floor = $seen ? ' AND (`s`.`user_level` = 0' . (count($seen) === 1 ? " OR `a`.`seller` = {$seen[0]}" : '') . ' OR `a`.`ends` <= ' . time() . ' + LEAST(' . MCC_RESIDENT_FLOOR . ', (CAST(`a`.`ends` AS SIGNED) - CAST(`a`.`created` AS SIGNED)) / 2))' : '';
    $lots = $db->all("SELECT `a`.`id`, `a`.`seller`, `a`.`ends`, {$amount} AS `amount`, {$shop} AS `shop`, `s`.`level`, `s`.`user_level` FROM `v3_auctions` AS `a` INNER JOIN `items` AS `i` ON `i`.`itmid` = `a`.`item` INNER JOIN `users` AS `s` ON `s`.`userid` = `a`.`seller`
        LEFT JOIN `v4_resident_prices` AS `p` ON `p`.`item` = `a`.`item` LEFT JOIN `users` AS `b` ON `b`.`userid` = `a`.`bidder` LEFT JOIN `v4_resident_sales` AS `d` ON `d`.`userid` = `s`.`userid` AND `d`.`day` = ?
        WHERE `a`.`status` = 'open' AND `a`.`ends` BETWEEN ? AND ? AND `a`.`seller` <> ?{$floor} AND {$amount} <= ? AND (`s`.`user_level` = 0 AND `a`.`bidder` = 0 AND `p`.`item` IS NOT NULL
            OR `s`.`user_level` <> 0 AND COALESCE(`d`.`spent`, 0) + " . resident_charge_sql($amount, $shop) . ' <= ' . MCC_RESIDENT_CAP[0] . ' + ' . MCC_RESIDENT_CAP[1] . ' * `s`.`level` * LEAST(`s`.`level`, ' . MCC_RESIDENT_CAP[2] . ")
            AND (`a`.`bidder` = 0 AND {$amount} <= `p`.`bid` * `a`.`qty` OR `b`.`user_level` <> 0 AND `a`.`bid` + GREATEST(1, CEIL(`a`.`bid` * " . MCC_AUCTION_STEP_PERCENT . " / 100)) <= {$shop}))
        ORDER BY `s`.`user_level` = 0, `a`.`ends` LIMIT 12", [date('Y-m-d'), time() + 60, time() + 12 * 3600, $id, $money]);
    foreach ($lots as $a) {
        $player = (int)$a['user_level'] !== 0;
        $amount = (int)$a['amount'];
        // a resident's own lot is taken at the price it was put up at, which is the ask
        if (!$player && (int)$a['ends'] > time() + 2 * 3600) {
            continue;
        }
        return $db->attempt(function () use ($id, $a, $amount, $player): bool {
            $charge = resident_charge($amount, (int)$a['shop'], 1);
            if ($player && resident_room((int)$a['seller'], (int)$a['level'], $charge) < $charge) {
                return false;
            }
            if (auction_bid($id, (int)$a['id'], $amount) !== null) {
                return false;
            }
            resident_book($player ? 'bids' : 'between', $player ? $amount : 0);
            return true;
        });
    }
    if ((int)$db->value("SELECT COUNT(*) FROM `v3_auctions` AS `a` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `a`.`seller` WHERE `a`.`status` = 'open' AND `a`.`ends` > ?", [time()]) >= MCC_RESIDENT_LOTS) {
        return false;
    }
    $p = $db->row('SELECT * FROM `v4_resident_prices` WHERE `ask` > 0 AND `cost` BETWEEN 50 AND ? ORDER BY RAND() LIMIT 1', [intdiv($money, 2)]);
    if ($p === null) {
        return false;
    }
    $qty = max(1, min(random_int(2, 8), intdiv($money, 2 * (int)$p['cost'])));
    return $db->attempt(function () use ($db, $id, $p, $qty): bool {
        players_lock($id);
        if (!resident_pay($id, -$qty * (int)$p['cost'], 'stock')) {
            return false;
        }
        item_add($id, (int)$p['item'], $qty);
        $inv = (int)$db->value('SELECT `inv_id` FROM `inventory` WHERE `inv_userid` = ? AND `inv_itemid` = ? ORDER BY `inv_id` LIMIT 1', [$id, (int)$p['item']], 0);
        resident_book('lots');
        return is_int(auction_list($id, $inv, $qty, $qty * (int)$p['ask'], MCC_AUCTION_HOURS[random_int(1, 2)]));
    });
}

/**
 * A resident's bid on a player's lot has been beaten: their money has gone back, so it no longer counts against what the seller may have from
 * residents on the day it was made. $a is the lot as it was, its row locked. Call inside the transaction that takes the new bid.
 */
function resident_outbid(array $a): void
{
    global $db;
    if ((int)$db->value('SELECT COUNT(*) FROM `users` WHERE `userid` = ? AND `user_level` = 0 OR `userid` = ? AND `user_level` <> 0', [(int)$a['bidder'], (int)$a['seller']]) !== 2) {
        return;
    }
    $day = date('Y-m-d', (int)$db->value('SELECT `at` FROM `v4_auction_bids` WHERE `auction` = ? AND `bidder` = ? ORDER BY `id` DESC LIMIT 1', [(int)$a['id'], (int)$a['bidder']], time()));
    $resale = (int)$db->value('SELECT `itmsellprice` FROM `items` WHERE `itmid` = ?', [(int)$a['item']], 0);
    $charge = resident_charge((int)$a['bid'], (int)$a['qty'] * $resale, 1);
    $db->exec('UPDATE `v4_resident_sales` SET `spent` = IF(`spent` > ?, `spent` - ?, 0) WHERE `userid` = ? AND `day` = ?', [$charge, $charge, (int)$a['seller'], $day]);
    $db->exec("UPDATE `v4_resident_book` SET `money` = `money` - ? WHERE `day` = ? AND `kind` = 'bids'", [(int)$a['bid'], $day]);
}

/** A turn at the ticker. Trades do not move prices, so this can neither help nor hurt a player: it is their own gamble. */
function resident_stocks(array $u): bool
{
    global $db;
    $id = (int)$u['userid'];
    $h = $db->row('SELECT `h`.`stock`, `h`.`shares`, `h`.`cost`, `s`.`price`, `s`.`base` FROM `v3_stock_holdings` AS `h` INNER JOIN `v3_stocks` AS `s` ON `s`.`id` = `h`.`stock` WHERE `h`.`userid` = ? AND `h`.`shares` > 0 ORDER BY `s`.`price` * `h`.`shares` / GREATEST(1, `h`.`cost`) DESC LIMIT 1', [$id]);
    if ($h !== null && ((int)$h['price'] * (int)$h['shares'] > (int)$h['cost'] * 1.05 || random_int(1, 8) === 1)) {
        $did = stock_sell($id, (int)$h['stock'], (int)$h['shares']);
        if (is_array($did)) {
            resident_book('shares', $did['profit']);
            return true;
        }
        return false;
    }
    $s = $db->row('SELECT `id`, `price` FROM `v3_stocks` WHERE `price` <= ? ORDER BY `price` / GREATEST(1, `base`) + RAND() / 4 LIMIT 1', [intdiv((int)$u['money'], 3)]);
    return $s !== null && is_array(stock_buy($id, (int)$s['id'], max(1, min(50 * max(1, (int)$u['level']), intdiv((int)$u['money'], 3 * (int)$s['price']))), (int)$u['level']));
}
