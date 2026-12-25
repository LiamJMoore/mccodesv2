<?php
declare(strict_types=1);

/**
 * The item market and the gold market: players selling to players.
 *
 * A listing, its price and the goods always change hands in one transaction (v2, and v3 after it, handed the item over
 * afterwards, so a page that stopped in between took the money and delivered nothing).
 */

/** Listings shown on one page of the item market. */
const MCC_MARKET_PAGE = 24;
/** How the item market can be sorted: name in the address => [words, order]. Only these reach the SQL. The columns are market_everywhere()'s (WantView.php).
 *  Residents' things come after players', under a heading of their own (MCC_MARKET_APART). By price it is by price, and players come first at the same one. */
const MCC_MARKET_SORTS = [
    'item' => ['Item, players first', 'u.`user_level` = 0 ASC, i.`itmname` ASC, im.`imCUR` ASC, im.`imPRICE` ASC'],
    'price' => ['Price, low first', 'im.`imCUR` ASC, im.`imPRICE` ASC, u.`user_level` = 0 ASC'],
    'dear' => ['Price, high first', 'im.`imCUR` ASC, im.`imPRICE` DESC, u.`user_level` = 0 ASC'],
    'seller' => ['Seller', 'u.`user_level` = 0 ASC, u.`username` ASC, i.`itmname` ASC'],
    'new' => ['Newest listings', 'u.`user_level` = 0 ASC, im.`since` DESC, im.`at` = \'m\' DESC, im.`imID` DESC'],
];
const MCC_MARKET_APART = ['item', 'seller', 'new'];

/** A price in the currency it is asked in. */
function market_price(int $amount, string $currency): string
{
    return $currency === 'crystals' ? number_format($amount) . ' ' . ($amount === 1 ? 'crystal' : 'crystals') : money_formatter($amount);
}

/** Put some of a stack on the item market. Returns the outcome to show. */
function market_list(int $userid, int $inv_id, int $qty, int $price, string $currency): string
{
    global $db, $ir;
    $item = bag_stack($userid, $inv_id);
    if ($item === null) {
        return play_outcome('info', 'It is not there', 'Invalid Item ID.');
    }
    if ($qty < 1 || $price < 1 || $price > MCC_PRICE_MOST) {
        return play_outcome('info', 'Name your price', 'Say how many, and a price each of 1 or more.');
    }
    if (($why = kit_starred($userid, (int)$item['itmid'])) !== null) {
        return play_outcome('info', 'You are keeping that', $why);
    }
    if ($qty > MCC_ITEM_MOST || !$db->attempt(function () use ($db, $userid, $inv_id, $qty, $price, $currency, $item, $ir): bool {
        players_lock($userid);
        if (!item_take_row($userid, $inv_id, $qty)) {
            return false;
        }
        $same = $db->row('SELECT `imID`, `imQTY`, `imTIME` FROM `itemmarket` WHERE `imITEM` = ? AND `imPRICE` = ? AND `imADDER` = ? AND `imCURRENCY` = ? LIMIT 1', [$item['itmid'], $price, $userid, $currency]);
        // added to a listing at the same price if it is still there; the last of it may have been bought a moment ago. It is then as old as its goods are
        // on the average, none counted for older than it matters: a new load has other players' first pick again (resident_first_pick), and one more a day does not start the clock afresh
        $since = $same === null ? 0 : time() - intdiv(min(time() - (int)$same['imTIME'], MCC_RESIDENT_PICK) * (int)$same['imQTY'], (int)$same['imQTY'] + $qty);
        if ($same === null || $db->exec('UPDATE `itemmarket` SET `imQTY` = `imQTY` + ?, `imTIME` = ? WHERE `imID` = ?', [$qty, $since, (int)$same['imID']]) !== 1) {
            $db->insert('itemmarket', ['imITEM' => $item['itmid'], 'imADDER' => $userid, 'imPRICE' => $price, 'imCURRENCY' => $currency, 'imQTY' => $qty, 'imTIME' => time()]);
        }
        if ((int)($ir['user_level'] ?? 1) !== 0) {                     // staff read these for players. A thousand residents would bury them
            trade_log('imarketaddlogs', [$item['itmid'], $price, $inv_id, $userid, time(), "{$ir['username']} added {$item['itmname']} x{$qty} to the item market for {$price} {$currency}"]);
        }
        return true;
    })) {
        return play_outcome('info', 'Not that many', 'You do not have enough of this item.');
    }
    return play_outcome('win', 'Item added to market', number_format($qty) . ' &times; ' . e($item['itmname']) . ' at ' . market_price($price, $currency) . " each. <a href='itemmarket.php'>See it there</a>");
}

/** One listing with its item and seller, or null. */
function market_listing(int $id): ?array
{
    global $db;
    return $db->row('SELECT im.*, i.*, u.`username`, u.`user_level` FROM `itemmarket` AS im INNER JOIN `items` AS i ON i.`itmid` = im.`imITEM` INNER JOIN `users` AS u ON u.`userid` = im.`imADDER` WHERE im.`imID` = ?', [$id]);
}

/** Buy from a listing, for yourself or (with $gift_to) as a present. Returns the outcome to show. */
function market_buy(int $buyer, int $listing, int $qty, ?string $gift_to = null): string
{
    global $db, $ir;
    $r = market_listing($listing);
    if ($r === null) {
        return play_outcome('info', 'Gone', 'Error, either this item does not exist, or it has already been bought.');
    }
    if ($qty < 1) {
        return play_outcome('info', 'How many?', 'Say how many you want.');
    }
    $seller = (int)$r['imADDER'];
    if ($seller === $buyer) {
        return play_outcome('info', 'Those are yours', 'You cannot buy your own items. Take them back instead.');
    }
    $to = ['userid' => $buyer, 'username' => $ir['username']];
    if ($gift_to !== null && ($to = player_find($gift_to)) === null) {
        return play_outcome('info', 'No such player', "User doesn't exist. Check the name or ID.");
    }
    if ($qty > $r['imQTY']) {
        return play_outcome('info', 'Not that many', 'Error, you cannot buy more than ' . number_format($r['imQTY']) . ' ' . e($r['itmname']) . '.');
    }
    $cost = (int)$r['imPRICE'] * $qty;
    $receiver = (int)$to['userid'];
    $no = null;
    if (!$db->attempt(function () use ($buyer, $seller, $receiver, $r, $qty, $cost, $gift_to, $to, $ir, &$no): bool {
        players_lock($buyer, $seller, $receiver);
        if ($receiver !== $buyer && ($no = talk_blocks($buyer, $receiver)) !== null) {       // a present is something sent
            return false;
        }
        if (!listing_claim('itemmarket', (int)$r['imID'], $qty) || ($cost > 0 && !wallet_send($buyer, $seller, $r['imCURRENCY'], $cost))) {
            return false;
        }
        item_add($receiver, (int)$r['imITEM'], $qty);
        $me = "<a href='viewuser.php?u={$buyer}'>" . e($ir['username']) . '</a>';
        $what = e($r['itmname']) . " x{$qty}";
        event_add($seller, "{$me} bought your {$what} from the market for " . market_price($cost, $r['imCURRENCY']) . '.');
        if ($gift_to !== null && $receiver !== $buyer) {
            event_add($receiver, "{$me} bought you {$what} from the item market as a gift.");
        }
        if ((int)($ir['user_level'] ?? 1) !== 0 || (int)$r['user_level'] !== 0 || $receiver !== $buyer) {
            trade_log('imbuylogs', [$r['imITEM'], $seller, $buyer, $cost, $r['imID'], 0, time(), "{$ir['username']} bought {$r['itmname']} x{$qty} from the item market for " . market_price($cost, $r['imCURRENCY']) . " from user ID {$seller}"
                . ($gift_to !== null ? " as a gift for {$to['username']} [{$receiver}]" : '')]);
        }
        if ($r['imCURRENCY'] === 'money') {
            sold_note((int)$r['imITEM'], $seller, $buyer, $qty, (int)$r['imPRICE']);
        }
        return true;
    })) {
        return $no !== null ? play_outcome('info', 'Not sent', $no) : play_outcome('info', 'No deal', 'Either you do not have the funds to buy this, or the listing has just changed. Nothing was taken.');
    }
    return play_outcome('win', "You bought {$qty} " . e($r['itmname']), $gift_to !== null && $receiver !== $buyer ? 'Sent to ' . e($to['username']) . ' as a gift.' : 'From ' . e($r['username']) . ". It is in your <a href='inventory.php'>bag</a>.",
        [$r['imCURRENCY'] === 'crystals' ? 'crystals' : 'money' => -$cost]);
}

/** Take a listing of your own back. Returns the outcome to show. */
function market_unlist(int $userid, int $listing): string
{
    global $db, $ir;
    $r = market_listing($listing);
    if ($r === null || (int)$r['imADDER'] !== $userid) {
        return play_outcome('info', 'Not yours to take', 'Error, either this item does not exist, or you are not the owner.');
    }
    $qty = (int)$r['imQTY'];
    if (!$db->attempt(function () use ($userid, $r, $qty, $ir): bool {
        players_lock($userid);
        if (!listing_claim('itemmarket', (int)$r['imID'], $qty)) {
            return false;
        }
        item_add($userid, (int)$r['imITEM'], $qty);
        if ((int)$r['user_level'] !== 0) {
            trade_log('imremovelogs', [$r['imITEM'], $userid, $userid, $r['imID'], 0, time(), "{$ir['username']} removed {$r['itmname']} x {$qty} from the item market."]);
        }
        return true;
    })) {
        return play_outcome('info', 'It just changed', 'Somebody bought from this listing a moment ago. Nothing was done; look again.');
    }
    return play_outcome('win', 'Item removed from market', number_format($qty) . ' &times; ' . e($r['itmname']) . ' back in your bag.');
}

/** Put gold up for sale at a price each. Returns the outcome to show. */
function crystals_list(int $userid, int $qty, int $price): string
{
    global $db;
    if ($qty < 1 || $price < 1 || $price > MCC_PRICE_MOST) {
        return play_outcome('info', 'Name your price', 'Say how much gold, and a price each of $1 or more.');
    }
    if (!$db->attempt(function () use ($db, $userid, $qty, $price): bool {
        players_lock($userid);
        if (!wallet_take($userid, 'crystals', $qty)) {
            return false;
        }
        $same = (int)$db->value('SELECT `cmID` FROM `crystalmarket` WHERE `cmADDER` = ? AND `cmPRICE` = ? LIMIT 1', [$userid, $price], 0);
        if ($same === 0 || $db->exec('UPDATE `crystalmarket` SET `cmQTY` = `cmQTY` + ? WHERE `cmID` = ?', [$qty, $same]) !== 1) {
            $db->insert('crystalmarket', ['cmQTY' => $qty, 'cmADDER' => $userid, 'cmPRICE' => $price]);
        }
        return true;
    })) {
        return play_outcome('info', 'Not that much', 'You are trying to add more gold to the market than you have.');
    }
    return play_outcome('win', 'Gold added to market', number_format($qty) . ' at ' . money_formatter($price) . ' each.');
}

/** Buy gold from a listing. Returns the outcome to show. */
function crystals_buy(int $buyer, int $listing, int $qty): string
{
    global $db, $ir;
    $r = $db->row('SELECT cm.*, u.`username` FROM `crystalmarket` AS cm INNER JOIN `users` AS u ON u.`userid` = cm.`cmADDER` WHERE cm.`cmID` = ?', [$listing]);
    if ($r === null) {
        return play_outcome('info', 'Gone', 'Error, either this gold does not exist, or it has already been bought.');
    }
    $seller = (int)$r['cmADDER'];
    if ($seller === $buyer) {
        return play_outcome('info', 'Those are yours', 'You cannot buy your own gold. Take it back instead.');
    }
    if ($qty < 1 || $qty > $r['cmQTY']) {
        return play_outcome('info', 'Not that many', 'There is ' . number_format($r['cmQTY']) . ' gold in this listing.');
    }
    $cost = (int)$r['cmPRICE'] * $qty;                       // for more gold than anybody could pay for it is not a whole number any more
    if (!is_int($cost) || !$db->attempt(function () use ($buyer, $seller, $listing, $qty, $cost, $ir): bool {
        players_lock($buyer, $seller);
        if (!listing_claim('crystalmarket', $listing, $qty) || ($cost > 0 && !wallet_send($buyer, $seller, 'money', $cost)) || !wallet_give($buyer, 'crystals', $qty)) {
            return false;
        }
        event_add($seller, "<a href='viewuser.php?u={$buyer}'>" . e($ir['username']) . "</a> bought {$qty} of your gold from the market for " . money_formatter($cost) . '.');
        return true;
    })) {
        return play_outcome('info', 'No deal', 'Either you do not have the funds to buy these, or the listing has just changed. Nothing was taken.');
    }
    return play_outcome('win', 'You bought ' . number_format($qty) . ' gold', 'From ' . e($r['username']) . '.', ['crystals' => $qty, 'money' => -$cost]);
}

/** Take your gold back. Returns the outcome to show. */
function crystals_unlist(int $userid, int $listing): string
{
    global $db;
    $qty = (int)$db->value('SELECT `cmQTY` FROM `crystalmarket` WHERE `cmID` = ? AND `cmADDER` = ?', [$listing, $userid], 0);
    if ($qty < 1) {
        return play_outcome('info', 'Not yours to take', 'Error, either this gold does not exist, or you are not the owner.');
    }
    if (!$db->attempt(function () use ($userid, $listing, $qty): bool {
        players_lock($userid);
        return listing_claim('crystalmarket', $listing, $qty) && wallet_give($userid, 'crystals', $qty);
    })) {
        return play_outcome('info', 'It just changed', 'Somebody bought from this listing a moment ago. Nothing was done; look again.');
    }
    return play_outcome('win', 'Gold removed from market', '', ['crystals' => $qty]);
}
