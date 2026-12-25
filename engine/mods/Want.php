<?php
declare(strict_types=1);

/**
 * LMCodes: buying orders, the other side of the item market. A player says what they want, how many and what they will pay for
 * each; the whole sum leaves their pocket there and then; and anybody who holds one can sell into it on the spot, whether the
 * buyer is about or not. What is left comes back when the days are up or it is called off. The market takes nothing, as from
 * a listing. How it looks is in WantView.php; the prices beside it come from Sold.php.
 *
 * MONEY. An order never holds more or less than price x left_n: placing takes it, a sale pays out of it, and one function gives
 * the rest back (want_close), once, because only the request that turns the order from open to something else does it.
 * Rows are locked in one order everywhere: the players, lowest number first, then the order.
 *
 * NOT A WAY TO PASS MONEY. An order may not offer more than MCC_WANT_TIMES what a thing goes for (the usual price, or the shops'
 * when that is more), nor less than any shop gives; accounts that share a device or an address (accounts_shared) cannot sell
 * to each other here; and every sale is a line in the market's log, where staff see it. What has a star on stays where it is.
 *
 * RESIDENTS put some up themselves, for things no shop or resident sells (ResidentOrders.php), at the price they give for a listing or a tenth over what it costs to make one, and
 * within the same day's limit for each player (resident_room). They bring what players ask for once other players have had first go at it (resident_first_pick), if it pays what they would list it for.
 */
const MCC_WANT_DAYS = [1, 3, 7, 14];
const MCC_WANT_OPEN = 10;                  // orders one player may have up
const MCC_WANT_TIMES = 5;                  // the most an order can offer: this many times what the thing goes for
const MCC_WANT_PAGE = 24;                  // orders on one page
const MCC_WANT_RESIDENT = 24;              // orders residents have up at once, all of them together
const MCC_WANT_CLOSE = 100;               // orders closed in one turn of the city's clock
const MCC_WANT_PURSE = 2147483647;         // what the money column holds
const MCC_WANT_LEDGER = 'want';            // the page these lines have in the ledger, whichever page it was done on

/** Do something whose money belongs to buying orders. What a resident does keeps the name residents' money always has. */
function want_ledger(callable $do, bool $resident = false): mixed
{
    return ledger_as($resident ? 'residents' : (string)($GLOBALS['mcc_ledger_page'] ?? MCC_WANT_LEDGER), $do);
}

/** The most an order can offer for one of a thing, or 0 when nobody knows what it is worth. */
function want_most(array $item): int
{
    return MCC_WANT_TIMES * max(sold_of((int)$item['itmid'])['each'], (int)$item['itmbuyprice'], (int)$item['itmsellprice']);
}

/** One order with its thing and who wants it, or null. */
function want_get(int $id): ?array
{
    global $db;
    return $db->row('SELECT w.*, i.*, u.`username`, u.`user_level` FROM `v4_wants` AS w INNER JOIN `items` AS i ON i.`itmid` = w.`item` INNER JOIN `users` AS u ON u.`userid` = w.`userid` WHERE w.`id` = ?', [$id]);
}

/** Ask for something and pay for all of it. Returns the outcome to show. */
function want_place(int $userid, int $item, int $qty, int $price, int $days): string
{
    global $db;
    $i = $db->row('SELECT * FROM `items` WHERE `itmid` = ?', [$item]);
    if ($i === null) {
        return play_outcome('info', 'No such thing', 'Choose what you want from the list.');
    }
    $most = want_most($i);
    $why = match (true) {
        $qty < 1 || $qty > MCC_ITEM_MOST || $price < 1 || $price > MCC_PRICE_MOST || $qty * $price > MCC_WANT_PURSE => 'Say how many, and what you will pay for each.',
        !in_array($days, MCC_WANT_DAYS, true) => 'Say how long it is to stay up.',
        $price < (int)$i['itmsellprice'] => 'Any shop gives ' . money_formatter((int)$i['itmsellprice']) . ' for one. Nobody will bring it to you for less.',
        $most > 0 && $price > $most => 'That is far more than it goes for. The market will not take an order over ' . money_formatter($most) . ' each for this.',
        default => null,
    };
    if ($why !== null) {
        return play_outcome('info', 'Not put up', $why);
    }
    $sum = $qty * $price;
    $done = want_ledger(function () use ($db, $userid, $item, $qty, $price, $days, $sum, &$why): bool { return $db->attempt(function () use ($db, $userid, $item, $qty, $price, $days, $sum, &$why): bool {
        players_lock($userid);
        $why = match (true) {
            (int)$db->value('SELECT `jail` FROM `users` WHERE `userid` = ?', [$userid]) > 0 => 'You are in a cell. Nobody would bring it to you there.',
            (int)$db->value("SELECT COUNT(*) FROM `v4_wants` WHERE `userid` = ? AND `state` = 'open'", [$userid]) >= MCC_WANT_OPEN => 'You have ' . MCC_WANT_OPEN . ' orders up already. Call one off first.',
            $db->value("SELECT 1 FROM `v4_wants` WHERE `userid` = ? AND `state` = 'open' AND `item` = ? LIMIT 1", [$userid, $item]) !== null => 'You have an order up for that already. Call it off to change it.',
            !wallet_take($userid, 'money', $sum) => 'It comes to ' . money_formatter($sum) . ', and you do not have that on you.',
            default => null,
        };
        if ($why !== null) {
            return false;
        }
        $db->insert('v4_wants', ['userid' => $userid, 'item' => $item, 'price' => $price, 'asked' => $qty, 'left_n' => $qty, 'made' => time(), 'ends' => time() + $days * 86400]);
        return true;
    }); });
    return $done ? play_outcome('win', 'Your order is up', number_format($qty) . ' &times; ' . e($i['itmname']) . ' at ' . money_formatter($price) . ' each. The market holds the money. You hear each time somebody brings some, and what is left over comes back to you.', ['money' => -$sum])
        : play_outcome('info', 'Not put up', (string)$why);
}

/** Sell into an order. Returns the outcome to show; its title begins 'Sold' when it was done, and only then. */
function want_fill(int $seller, int $id, int $qty): string
{
    global $db;
    $w = want_get($id);
    if ($w === null || $w['state'] !== 'open' || (int)$w['ends'] <= time()) {
        return play_outcome('info', 'That order has gone', 'Somebody else brought the last of it, or it was called off. You still have yours.');
    }
    $buyer = (int)$w['userid'];
    $item = (int)$w['itmid'];
    $price = (int)$w['price'];
    $theirs = (int)$w['user_level'] === 0;                    // a resident's order
    $kept = kit_starred($seller, $item);
    $why = match (true) {
        $qty < 1 => 'Say how many you are selling.',
        $buyer === $seller => 'That is your own order.',
        $kept !== null => $kept,
        !$theirs && accounts_shared([$seller, $buyer]) !== [] => 'You two are a little too close for this to be business.',
        default => null,
    };
    if ($why !== null) {
        return play_outcome('info', 'No deal', $why);
    }
    $cost = $qty * $price;
    $left = 0;
    $done = want_ledger(function () use ($db, $seller, $buyer, $id, $item, $qty, $price, $cost, $w, $theirs, &$why, &$left): bool { return $db->attempt(function () use ($db, $seller, $buyer, $id, $item, $qty, $price, $cost, $w, $theirs, &$why, &$left): bool {
        players_lock($seller, $buyer);
        $me = $db->row('SELECT `username`, `level`, `jail`, `money`, `user_level` FROM `users` WHERE `userid` = ?', [$seller]);
        $row = $db->row("SELECT `left_n` FROM `v4_wants` WHERE `id` = ? AND `state` = 'open' AND `ends` > ? FOR UPDATE", [$id, time()]);
        $left = (int)($row['left_n'] ?? 0);
        $why = match (true) {
            $row === null => 'It has just gone: somebody else brought the last of it, or it was called off.',
            $qty > $left => 'They only want ' . number_format($left) . ' more.',
            (int)$me['jail'] > 0 => 'You are in a cell. It will have to wait until you are out.',
            (int)$me['money'] + $cost > MCC_WANT_PURSE => 'You could not carry that much money. Put some in the bank first.',
            default => null,
        };
        $charge = $theirs ? resident_charge($price, (int)$w['itmsellprice'], $qty) : 0;
        if ($why === null && $theirs && ($room = resident_room($seller, (int)$me['level'], $charge)) < $charge) {
            $still = resident_takes($room, $price, (int)$w['itmsellprice']);
            $why = 'Residents have bought nearly all they will from you today.' . ($still > 0 ? ' They would still take ' . number_format($still) . '.' : ' Try again tomorrow.');
        }
        if ($why === null && !item_take($seller, $item, $qty)) {
            $why = 'You do not have that many.';
        }
        if ($why !== null || !wallet_give($seller, 'money', $cost)) {
            return false;
        }
        $left -= $qty;
        $db->exec('UPDATE `v4_wants` SET `left_n` = ?, `state` = ? WHERE `id` = ?', [$left, $left === 0 ? 'done' : 'open', $id]);
        item_add($buyer, $item, $qty);
        $what = e($w['itmname']) . " x{$qty}";
        if (!$theirs) {
            event_add($buyer, "You received {$what} from <a href='viewuser.php?u={$seller}'>" . e($me['username']) . '</a> for your buying order, at ' . money_formatter($price) . ' each. ' . ($left > 0 ? number_format($left) . ' still to come.' : 'That is all of it.'));
        } else {
            resident_book('bought', $cost, $qty);
            resident_bond($buyer, $seller, 0, 'sold');
        }
        // 'from the item market' and the sum are what staff search for, so a sale the other way about reads the same
        trade_log('imbuylogs', [$item, $seller, $buyer, $cost, $id, 0, time(), "{$w['username']} bought {$w['itmname']} x{$qty} from the item market for " . money_formatter($cost) . " from user ID {$seller}, through buying order {$id}"]);
        sold_note($item, $seller, $buyer, $qty, $price);
        return true;
    }); });
    return $done ? play_outcome('win', 'Sold ' . number_format($qty) . ' ' . e($w['itmname']), 'To ' . e($w['username']) . ', at ' . money_formatter($price) . ' each. ' . ($left > 0 ? 'They want ' . number_format($left) . ' more.' : 'That was the last they wanted.'), ['money' => $cost])
        : play_outcome('info', 'No deal', $why ?? 'It could not be done just now. Nothing was taken.');
}

/** Close one open order and give back what is left of its money, once. The caller holds the owner's row. False if it was not open, or if its owner could not carry the money: it then stays as it was. */
function want_close(array $w, string $state): bool
{
    global $db;
    $left = $db->value("SELECT `left_n` FROM `v4_wants` WHERE `id` = ? AND `state` = 'open' FOR UPDATE", [(int)$w['id']]);
    if ($left === null || (int)$db->value('SELECT `money` FROM `users` WHERE `userid` = ?', [(int)$w['userid']], 0) + (int)$left * (int)$w['price'] > MCC_WANT_PURSE
        || $db->exec("UPDATE `v4_wants` SET `state` = ? WHERE `id` = ? AND `state` = 'open'", [$state, (int)$w['id']]) !== 1) {
        return false;
    }
    wallet_give((int)$w['userid'], 'money', (int)$left * (int)$w['price']);            // false only for somebody who has been deleted, and then there is nobody to pay
    return true;
}

/** Call an order off. Returns the outcome to show. */
function want_off(int $userid, int $id): string
{
    global $db;
    $w = want_get($id);
    if ($w === null || (int)$w['userid'] !== $userid || $w['state'] !== 'open') {
        return play_outcome('info', 'Nothing to call off', 'That order is not yours, or it is over already.');
    }
    $back = 0;
    $why = 'It has just finished by itself. Nothing was done.';
    $done = want_ledger(function () use ($db, $userid, $w, $id, &$back, &$why): bool { return $db->attempt(function () use ($db, $userid, $w, $id, &$back, &$why): bool {
        players_lock($userid);
        $back = (int)$db->value("SELECT `left_n` FROM `v4_wants` WHERE `id` = ? AND `state` = 'open' FOR UPDATE", [$id], 0) * (int)$w['price'];
        if ((int)$db->value('SELECT `money` FROM `users` WHERE `userid` = ?', [$userid]) + $back > MCC_WANT_PURSE) {
            $why = 'You could not carry the money that would come back. Put some in the bank first.';
            return false;
        }
        return want_close($w, 'off');
    }); });
    return $done ? play_outcome('info', 'Called off', 'The money that was left is back in your pocket.', ['money' => $back]) : play_outcome('info', 'Not called off', $why);
}

/** Close every order whose days are up and give the rest back, MCC_WANT_CLOSE at most. The city's clock calls it (engine/mods/Happenings.php) and never a page: a page would pay for the end of everybody's orders. Returns how many. */
function want_settle(?int $now = null): int
{
    global $db;
    $now ??= time();
    $n = 0;
    // one whose owner could not carry the money waits until they can. It takes no more goods either way
    foreach ($db->all("SELECT w.*, i.`itmname`, u.`user_level` FROM `v4_wants` AS w LEFT JOIN `items` AS i ON i.`itmid` = w.`item` LEFT JOIN `users` AS u ON u.`userid` = w.`userid`
            WHERE w.`state` = 'open' AND w.`ends` <= ? AND (u.`userid` IS NULL OR u.`money` + w.`left_n` * w.`price` <= " . MCC_WANT_PURSE . ') ORDER BY w.`ends`, w.`id` LIMIT ' . MCC_WANT_CLOSE, [$now]) as $w) {
        $theirs = $w['user_level'] !== null && (int)$w['user_level'] === 0;
        $n += ledger_as($theirs ? 'residents' : MCC_WANT_LEDGER, fn (): bool => $db->attempt(function () use ($w, $theirs): bool {
            players_lock((int)$w['userid']);
            if (!want_close($w, 'ended')) {
                return false;
            }
            if (!$theirs && $w['user_level'] !== null) {
                $came = (int)$w['asked'] - (int)$w['left_n'];
                event_add((int)$w['userid'], 'Your buying order for ' . e((string)($w['itmname'] ?? 'something no longer in the city')) . ' is over. ' . ($came > 0 ? number_format($came) . ' of ' . number_format((int)$w['asked']) . ' came' : 'Nobody brought any')
                    . ', and you received the other ' . money_formatter((int)$w['left_n'] * (int)$w['price']) . ' back.');
            }
            return true;
        })) ? 1 : 0;
    }
    return $n;
}

/** When the city's clock should look at orders again: when the next one ends, or in a minute if the last turn ($closed) did not get through them all. */
function want_next(int $closed, int $now): int
{
    global $db;
    return $closed >= MCC_WANT_CLOSE ? $now + 60 : (int)$db->value("SELECT MIN(`ends`) FROM `v4_wants` WHERE `state` = 'open' AND `ends` > ?", [$now], 0);
}

/** Take down every open order of one player (a resident who is leaving), or for one thing (staff are deleting it), and give the money back.
 * One whose owner could not carry the money just now is over at once instead, and the city's clock pays it when they can. */
function want_drop(int $userid = 0, int $item = 0): int
{
    global $db;
    $n = 0;
    foreach ($db->all("SELECT w.*, u.`user_level` FROM `v4_wants` AS w LEFT JOIN `users` AS u ON u.`userid` = w.`userid` WHERE w.`state` = 'open' AND " . ($userid > 0 ? 'w.`userid`' : 'w.`item`') . ' = ? ORDER BY w.`userid`, w.`id`', [$userid > 0 ? $userid : $item]) as $w) {
        players_lock((int)$w['userid']);
        if (!ledger_as((int)$w['user_level'] === 0 ? 'residents' : MCC_WANT_LEDGER, fn (): bool => want_close($w, 'off'))) {
            $db->exec("UPDATE `v4_wants` SET `ends` = LEAST(`ends`, ?) WHERE `id` = ? AND `state` = 'open'", [time(), (int)$w['id']]);
        } else {
            $n++;
            if ($item > 0 && (int)$w['user_level'] > 0) {
                event_add((int)$w['userid'], 'What you had a buying order up for is no longer in the city, and you received your ' . money_formatter((int)$w['left_n'] * (int)$w['price']) . ' back.');
            }
        }
    }
    return $n;
}

// ---- finding them

/** Which orders to show, for a search: [what follows WHERE, its values]. The words are looked for in the thing's name. */
function want_where(string $q, int $type, int $now): array
{
    $where = "w.`state` = 'open' AND w.`ends` > ?";
    $with = [$now];
    if ($type > 0) {
        $where .= ' AND i.`itmtype` = ?';
        $with[] = $type;
    }
    if ($q !== '') {
        $where .= ' AND i.`itmname` LIKE ?';
        $with[] = '%' . addcslashes($q, '%_\\') . '%';
    }
    return [$where, $with];
}

/** How many orders of other people there are for a search, and how many of those are residents', as SQL for a sub-query of one row, `n` and `npc`: [it, its values]. */
function want_count(string $q, int $type, int $me): array
{
    [$where, $with] = want_where($q, $type, time());
    return ["SELECT COUNT(*) AS `n`, COALESCE(SUM(u.`user_level` = 0), 0) AS `npc` FROM `v4_wants` AS w INNER JOIN `items` AS i ON i.`itmid` = w.`item` INNER JOIN `users` AS u ON u.`userid` = w.`userid` WHERE {$where} AND w.`userid` <> ?", [...$with, $me]];
}

/** A page of other people's orders: players' before residents', and in each first those for what the player has with them. 'held' is how many that is, 'star' whether they are keeping it. $who: one of MCC_FOLK. */
function want_list(string $q, int $type, int $me, int $page, string $who = 'all'): array
{
    global $db;
    [$where, $with] = want_where($q, $type, time());
    $where .= ['players' => ' AND u.`user_level` <> 0', 'residents' => ' AND u.`user_level` = 0'][$who] ?? '';
    return $db->all("SELECT w.*, i.*, u.`username`, u.`user_level`, COALESCE(h.`n`, 0) AS `held`, EXISTS (SELECT 1 FROM `v4_kit_stars` AS k WHERE k.`userid` = ? AND k.`item` = w.`item`) AS `star` FROM `v4_wants` AS w INNER JOIN `items` AS i ON i.`itmid` = w.`item` INNER JOIN `users` AS u ON u.`userid` = w.`userid`
        LEFT JOIN (SELECT `inv_itemid`, MAX(`inv_qty`) AS `n` FROM `inventory` WHERE `inv_userid` = ? AND `inv_qty` > 0 GROUP BY `inv_itemid`) AS h ON h.`inv_itemid` = w.`item`
        WHERE {$where} AND w.`userid` <> ? ORDER BY u.`user_level` = 0, h.`n` IS NULL, w.`id` DESC LIMIT " . MCC_WANT_PAGE . ' OFFSET ' . (max(1, $page) - 1) * MCC_WANT_PAGE, [$me, $me, ...$with, $me]);
}

/** A player's own open orders. */
function want_mine(int $me): array
{
    global $db;
    return $db->all("SELECT w.*, i.* FROM `v4_wants` AS w INNER JOIN `items` AS i ON i.`itmid` = w.`item` WHERE w.`userid` = ? AND w.`state` = 'open' ORDER BY w.`ends`, w.`id`", [$me]);
}

/** The order that pays most for a thing now, leaving out the player's own; or null. */
function want_best(int $item, int $me): ?array
{
    global $db;
    return $db->row("SELECT w.*, u.`username` FROM `v4_wants` AS w INNER JOIN `users` AS u ON u.`userid` = w.`userid` WHERE w.`item` = ? AND w.`state` = 'open' AND w.`ends` > ? AND w.`userid` <> ? ORDER BY w.`price` DESC, w.`id` LIMIT 1", [$item, time(), $me]);
}

// ---- residents

/** A resident brings some of what a player has asked for, if it pays what they would list it for. Whether anything came of it. $seen: resident_onlookers(), if the caller has asked. */
function want_resident_brings(array $u, ?array $seen = null): bool
{
    global $db;
    $id = (int)$u['userid'];
    $w = $db->row("SELECT w.`id`, w.`item`, w.`left_n`, p.`cost` FROM `v4_wants` AS w INNER JOIN `v4_resident_prices` AS p ON p.`item` = w.`item` AND p.`ask` > 0 AND w.`price` >= p.`ask` AND p.`cost` <= ?
        INNER JOIN `users` AS b ON b.`userid` = w.`userid` AND b.`user_level` <> 0 WHERE w.`state` = 'open' AND w.`ends` > ? AND w.`made` <= " . resident_first_pick('b.`userid`', 'b.`level`', $seen) . ' ORDER BY w.`id` LIMIT 1', [(int)$u['money'], time()]);
    if ($w === null) {
        return false;
    }
    $qty = max(1, min((int)$w['left_n'], random_int(1, 4), intdiv((int)$u['money'], max(1, (int)$w['cost']))));
    return $db->attempt(function () use ($id, $w, $qty): bool {
        if (!resident_pay($id, -$qty * (int)$w['cost'], 'stock')) {
            return false;
        }
        item_add($id, (int)$w['item'], $qty);
        if (!str_contains(want_fill($id, (int)$w['id'], $qty), '<h4>Sold')) {
            return false;
        }
        resident_book('brought', 0, $qty);
        return true;
    });
}

/** A resident puts up an order of their own. Whether they did. */
function want_resident_asks(array $u): bool
{
    global $db;
    $id = (int)$u['userid'];
    if ((int)$db->value("SELECT COUNT(*) FROM `v4_wants` AS w INNER JOIN `users` AS b ON b.`userid` = w.`userid` AND b.`user_level` = 0 WHERE w.`state` = 'open' AND w.`ends` > ?", [time()]) >= MCC_WANT_RESIDENT) {
        return false;
    }
    $p = resident_order_pick((int)$u['money']);
    if ($p === null) {
        return false;
    }
    $qty = max(1, min((int)$p['made'] > 0 ? random_int(1, 2) : random_int(2, 6), intdiv((int)$u['money'], 2 * (int)$p['give'])));
    $ok = str_contains(want_place($id, (int)$p['item'], $qty, (int)$p['give'], MCC_WANT_DAYS[random_int(0, 1)]), 'Your order is up');
    if ($ok) {
        resident_book('asked', 0, $qty);
    }
    return $ok;
}
