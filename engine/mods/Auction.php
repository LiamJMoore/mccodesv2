<?php
declare(strict_types=1);

/**
 * The auction house. A player puts items up with a starting price and a closing time; others bid; when the time is
 * up the highest bidder gets the items and the seller gets the money, less the house's cut.
 *
 * A bid is paid when it is made and held by the house. Being outbid returns it at once. So a winning bid is always
 * money that exists, and nobody can bid what they do not have.
 */
const MCC_AUCTION_HOURS = [1, 6, 24, 72];
const MCC_AUCTION_CUT_PERCENT = 5;         // of the winning bid; it leaves the game
const MCC_AUCTION_STEP_PERCENT = 5;        // a new bid must beat the last by at least this much (and by at least $1)
const MCC_AUCTION_EXTEND = 120;            // a bid in the last two minutes pushes the close back to two minutes away
const MCC_AUCTION_OPEN_LIMIT = 10;         // auctions one player may have running
const MCC_AUCTION_BIDS_KEEP = 30 * 86400;  // how long the story of who bid what is kept

/** The smallest bid an auction will take now. */
function auction_min_bid(array $a): int
{
    return (int)$a['bidder'] === 0 ? (int)$a['start_bid'] : (int)$a['bid'] + max(1, (int)ceil((int)$a['bid'] * MCC_AUCTION_STEP_PERCENT / 100));
}

/** Put items from one inventory stack up for auction. Returns the auction's id, or a string saying why not. */
function auction_list(int $seller, int $inv_id, int $qty, int $start_bid, int $hours): int|string
{
    global $db;
    if ($qty < 1 || $start_bid < 1 || $start_bid > 2000000000 || !in_array($hours, MCC_AUCTION_HOURS, true)) {
        return 'Give a quantity, a starting price of at least $1, and one of the closing times.';
    }
    $item = (int)$db->value('SELECT `inv_itemid` FROM `inventory` WHERE `inv_id` = ? AND `inv_userid` = ?', [$inv_id, $seller], 0);
    if (($kept = kit_starred($seller, $item)) !== null) {
        return $kept;
    }
    $id = 'You do not have that many of that item.';
    $db->attempt(function () use ($db, $seller, $inv_id, $qty, $start_bid, $hours, $item, &$id) {
        players_lock($seller);                                       // counted when nobody else can add one for them
        if ((int)$db->value("SELECT COUNT(*) FROM `v3_auctions` WHERE `seller` = ? AND `status` = 'open'", [$seller]) >= MCC_AUCTION_OPEN_LIMIT) {
            $id = 'You already have ' . MCC_AUCTION_OPEN_LIMIT . ' auctions running.';
            return false;
        }
        if ($item === 0 || !item_take_row($seller, $inv_id, $qty)) {
            return false;
        }
        $id = $db->insert('v3_auctions', ['seller' => $seller, 'item' => $item, 'qty' => $qty, 'start_bid' => $start_bid, 'bid' => 0, 'bidder' => 0, 'ends' => time() + $hours * 3600, 'status' => 'open', 'created' => time()]);
        return true;
    });
    return $id;
}

/** Bid. Null when the bid stands, or why not. */
function auction_bid(int $bidder, int $auction_id, int $amount, ?int $now = null): ?string
{
    global $db;
    $now ??= time();
    $why = 'That auction is closed.';
    $outbid = 0;
    $ok = $db->attempt(function () use ($db, $bidder, $auction_id, $amount, $now, &$why, &$outbid) {
        // the auction's row is locked: bids on it are taken one at a time
        $a = $db->row("SELECT * FROM `v3_auctions` WHERE `id` = ? AND `status` = 'open' FOR UPDATE", [$auction_id]);
        if ($a === null || (int)$a['ends'] <= $now) {
            return false;
        }
        if ((int)$a['seller'] === $bidder) {
            $why = 'You cannot bid on your own auction.';
            return false;
        }
        if ((int)$a['bidder'] === $bidder) {
            $why = 'You are already the highest bidder.';
            return false;
        }
        if ($amount < auction_min_bid($a)) {
            $why = 'The lowest bid it will take now is ' . money_formatter(auction_min_bid($a)) . '.';
            return false;
        }
        if (!wallet_take($bidder, 'money', $amount)) {
            $why = 'You do not have ' . money_formatter($amount) . ' in your pocket.';
            return false;
        }
        if ((int)$a['bidder'] > 0) {
            wallet_give((int)$a['bidder'], 'money', (int)$a['bid']);          // the bid that was beaten goes straight back
            $outbid = (int)$a['bidder'];
            resident_outbid($a);
        }
        $db->exec('UPDATE `v3_auctions` SET `bid` = ?, `bidder` = ?, `ends` = GREATEST(`ends`, ?) WHERE `id` = ?', [$amount, $bidder, $now + MCC_AUCTION_EXTEND, $auction_id]);
        $db->insert('v4_auction_bids', ['auction' => $auction_id, 'bidder' => $bidder, 'amount' => $amount, 'at' => $now]);
        return true;
    });
    if ($ok && $outbid > 0) {
        event_add($outbid, "You have been outbid at the <a href='auction.php'>auction house</a>. Your money is back in your pocket.");
    }
    return $ok ? null : $why;
}

/** Take an auction down. Only its seller, and only before anyone has bid. */
function auction_cancel(int $seller, int $auction_id): bool
{
    global $db;
    return $db->attempt(function () use ($db, $seller, $auction_id) {
        $a = $db->row("SELECT `item`, `qty` FROM `v3_auctions` WHERE `id` = ? AND `seller` = ? AND `status` = 'open' AND `bidder` = 0 FOR UPDATE", [$auction_id, $seller]);
        if ($a === null || $db->exec("UPDATE `v3_auctions` SET `status` = 'cancelled' WHERE `id` = ? AND `status` = 'open' AND `bidder` = 0", [$auction_id]) !== 1) {
            return false;
        }
        item_add($seller, (int)$a['item'], (int)$a['qty']);
        return true;
    });
}

/** Close every auction whose time is up: items to the winner, money to the seller, or items back if nobody bid. Returns how many closed. */
function auction_settle(?int $now = null): int
{
    global $db;
    $now ??= time();
    $closed = 0;
    foreach ($db->all("SELECT `id` FROM `v3_auctions` WHERE `status` = 'open' AND `ends` <= ? ORDER BY `ends` LIMIT 50", [$now]) as $row) {
        $db->transaction(function () use ($db, $row, $now, &$closed) {
            $a = $db->row("SELECT `a`.*, `i`.`itmname` FROM `v3_auctions` AS `a` LEFT JOIN `items` AS `i` ON `i`.`itmid` = `a`.`item` WHERE `a`.`id` = ? AND `a`.`status` = 'open' AND `a`.`ends` <= ? FOR UPDATE", [(int)$row['id'], $now]);
            if ($a === null) {
                return;                    // another request closed it first
            }
            $what = (int)$a['qty'] . ' x ' . ($a['itmname'] ?? 'item');
            if ((int)$a['bidder'] > 0) {
                $rate = auction_cut_permille((int)$a['seller']);
                $cut = (int)ceil((int)$a['bid'] * $rate / 1000);
                $db->exec("UPDATE `v3_auctions` SET `status` = 'sold' WHERE `id` = ?", [(int)$a['id']]);
                item_add((int)$a['bidder'], (int)$a['item'], (int)$a['qty']);
                wallet_give((int)$a['seller'], 'money', (int)$a['bid'] - $cut);
                event_add((int)$a['bidder'], 'You won the auction for ' . e($what) . ' at ' . money_formatter((int)$a['bid']) . '. It is in your inventory.');
                event_add((int)$a['seller'], 'Your auction of ' . e($what) . ' sold for ' . money_formatter((int)$a['bid']) . '. After the house\'s ' . ($rate / 10) . '% you received ' . money_formatter((int)$a['bid'] - $cut) . '.');
                sold_note((int)$a['item'], (int)$a['seller'], (int)$a['bidder'], (int)$a['qty'], max(1, (int)round((int)$a['bid'] / max(1, (int)$a['qty']))));
            } else {
                $db->exec("UPDATE `v3_auctions` SET `status` = 'expired' WHERE `id` = ?", [(int)$a['id']]);
                item_add((int)$a['seller'], (int)$a['item'], (int)$a['qty']);
                event_add((int)$a['seller'], 'Nobody bid on your auction of ' . e($what) . '. It is back in your inventory.');
            }
            $closed++;
        });
    }
    if ($closed > 0) {
        $db->exec('DELETE FROM `v4_auction_bids` WHERE `at` < ?', [$now - MCC_AUCTION_BIDS_KEEP]);
    }
    return $closed;
}

/** Auctions still running, players' before residents' and then soonest to close first. 'bids' is how many bids each has had, 'yours' how many of them were $viewer's. */
function auction_open(int $limit = 60, int $viewer = 0): array
{
    global $db;
    return $db->all("SELECT `a`.*, " . MCC_ITEM_ART_COLS . ", `s`.`username` AS `sname`, `s`.`user_level`, `b`.`username` AS `bname`, (SELECT COUNT(*) FROM `v4_auction_bids` AS `n` WHERE `n`.`auction` = `a`.`id`) AS `bids`,
                     (SELECT COUNT(*) FROM `v4_auction_bids` AS `y` WHERE `y`.`auction` = `a`.`id` AND `y`.`bidder` = " . $viewer . ") AS `yours` FROM `v3_auctions` AS `a` LEFT JOIN `items` AS `i` ON `i`.`itmid` = `a`.`item`
                     LEFT JOIN `users` AS `s` ON `s`.`userid` = `a`.`seller` LEFT JOIN `users` AS `b` ON `b`.`userid` = `a`.`bidder`
                     WHERE `a`.`status` = 'open' ORDER BY `s`.`user_level` = 0, `a`.`ends`, `a`.`id` LIMIT " . max(1, min($limit, 200)));
}

/** The house's cut of this seller's sales, in thousandths: the standard cut, less their merit upgrade. */
function auction_cut_permille(int $seller): int
{
    return function_exists('merit_rate') ? merit_rate($seller, 'auction', MCC_AUCTION_CUT_PERCENT * 10) : MCC_AUCTION_CUT_PERCENT * 10;
}

/** The last bids on a lot, highest first: [['bidder', 'username', 'amount', 'at'], ...]. */
function auction_bids(int $auction_id, int $limit = 7): array
{
    global $db;
    return $db->all('SELECT `b`.`bidder`, `u`.`username`, `b`.`amount`, `b`.`at` FROM `v4_auction_bids` AS `b` LEFT JOIN `users` AS `u` ON `u`.`userid` = `b`.`bidder` WHERE `b`.`auction` = ? ORDER BY `b`.`id` DESC LIMIT ' . max(1, min($limit, 50)), [$auction_id]);
}

/** What the hammer came down on lately: first what a player sold or bought, among the last two hundred. */
function auction_sold(int $limit = 8): array
{
    global $db;
    return $db->all('SELECT `a`.`id`, `a`.`qty`, `a`.`bid`, `a`.`bidder`, `a`.`ends`, ' . MCC_ITEM_ART_COLS . ", `u`.`username` AS `bname` FROM (SELECT * FROM `v3_auctions` WHERE `status` = 'sold' ORDER BY `ends` DESC LIMIT 200) AS `a` INNER JOIN `items` AS `i` ON `i`.`itmid` = `a`.`item` LEFT JOIN `users` AS `u` ON `u`.`userid` = `a`.`bidder`
                     LEFT JOIN `users` AS `s` ON `s`.`userid` = `a`.`seller` ORDER BY COALESCE(`s`.`user_level`, 0) = 0 AND COALESCE(`u`.`user_level`, 0) = 0, `a`.`ends` DESC LIMIT " . max(1, min($limit, 50)));
}

/** What the page would look different for: a short word that changes when a lot opens, closes or takes a bid. */
function auction_state(): string
{
    global $db;
    $r = $db->row("SELECT COUNT(*) AS `n`, COALESCE(SUM(`bid`), 0) AS `b`, COALESCE(MAX(`id`), 0) AS `m` FROM `v3_auctions` WHERE `status` = 'open'");
    return "{$r['n']}-{$r['b']}-{$r['m']}";
}

/** What the man with the hammer says, by the seconds left. */
function auction_call(int $left): string
{
    return $left <= 0 ? 'Gone' : ($left <= 20 ? 'Going twice' : ($left <= 60 ? 'Going once' : ($left <= MCC_AUCTION_EXTEND ? 'Last bids, please' : '')));
}

/** The rostrum, with nobody bidding. */
function auction_podium(): string
{
    return "<svg viewBox='0 0 240 150' aria-hidden='true'><path d='M0 0h240v150H0z' fill='#241A18'/><path d='M0 0h34q10 60-6 150H0zM240 0h-34q-10 60 6 150h28z' fill='#6B2D2C'/><path d='M12 0h8q6 70-8 150H0zM220 0h8l12 150h-12q-10-80-8-150z' fill='#8A3A36'/><path d='M78 78h84l8 72H70z' fill='#573620'/><path d='M70 68h100v12H70z' fill='#7A4F2E'/><path d='M86 90h68l5 50H81z' fill='#4A2D1A'/><path d='M104 48l22 10-4 9-22-10z' fill='#A8713F'/><path d='M122 58l30 6' stroke='#74492A' stroke-width='5' stroke-linecap='round'/><path d='M112 104h16v4h-16zM118 98h4v16h-4z' fill='#E3B53A'/></svg>";
}
