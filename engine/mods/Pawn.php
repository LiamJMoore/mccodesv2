<?php
declare(strict_types=1);

/**
 * The pawnbroker. He lends part of what a shop would pay and keeps the thing. Pay him back with his cut inside a week and it
 * is yours again; after that it goes in the window for anybody, and what the window cannot shift goes on the Tip.
 *
 * It makes no money out of nothing: the loan is always less than selling would have brought, and the window always asks more
 * than any shop pays (MCC_MARKET_SELL is the most one ever does).
 */
const MCC_PAWN_LOAN = 60;                  // percent of what a shop here would pay
const MCC_PAWN_CUT = 15;                   // percent on top, to have it back
const MCC_PAWN_DAYS = 7;
const MCC_PAWN_MOST = 5;                   // things one player can have with him at once
const MCC_PAWN_WINDOW = 140;               // percent of the list price, in the window
const MCC_PAWN_WINDOW_DAYS = 14;           // and how long it stays there

/** What he lends on an item (a row of items with its itmtypename) in a city. 0: he does not want it. */
function pawn_loan(array $item, int $city): int
{
    return intdiv(max(0, min(MCC_PRICE_MOST, market_sell_price($item, $city))) * MCC_PAWN_LOAN, 100);
}

/** What it costs to have it back. */
function pawn_back(int $loan): int
{
    return $loan + (int)ceil($loan * MCC_PAWN_CUT / 100);
}

/** Pawn one of a stack. Returns the outcome to show. */
function pawn_in(int $userid, int $city, int $inv_id): string
{
    global $db;
    $item = bag_stack($userid, $inv_id);
    if ($item !== null && ($why = kit_starred($userid, (int)$item['itmid'])) !== null) {
        return play_outcome('info', 'You are keeping that', $why);
    }
    $loan = $item === null ? 0 : pawn_loan($item, $city);
    if ($loan < 1) {
        return play_outcome('info', 'He pushes it back', $item === null ? 'You do not have that.' : 'He looks at it, then at you. &ldquo;No.&rdquo;');
    }
    $why = 'You do not have that.';
    $ok = $db->attempt(function () use ($db, $userid, $inv_id, $item, $loan, &$why): bool {
        players_lock($userid);
        if ((int)$db->value('SELECT COUNT(*) FROM `v4_pawns` WHERE `userid` = ? AND `due` > ?', [$userid, time()]) >= MCC_PAWN_MOST) {
            $why = 'He has ' . MCC_PAWN_MOST . ' of your things already, and a rule about it.';
            return false;
        }
        if (!item_take_row($userid, $inv_id, 1) || !wallet_give($userid, 'money', $loan)) {
            return false;
        }
        $db->insert('v4_pawns', ['userid' => $userid, 'item' => (int)$item['itmid'], 'loan' => $loan, 'price' => (int)ceil((int)$item['itmsellprice'] * MCC_PAWN_WINDOW / 100), 'due' => time() + MCC_PAWN_DAYS * 86400]);
        return true;
    });
    return $ok ? play_outcome('win', 'A ticket and the money', 'He puts the ' . e($item['itmname']) . ' on a shelf behind him. ' . money_formatter(pawn_back($loan)) . ' has it back, any time in ' . MCC_PAWN_DAYS . ' days.', ['money' => $loan])
        : play_outcome('info', 'He pushes it back', $why);
}

/** Have it back. Returns the outcome to show. */
function pawn_out(int $userid, int $id): string
{
    global $db;
    $p = null;
    $why = '';
    $ok = $db->attempt(function () use ($db, $userid, $id, &$p, &$why): bool {
        players_lock($userid);
        $why = 'That ticket is not good any more.';
        $p = $db->row('SELECT `p`.*, `i`.`itmname` FROM `v4_pawns` AS `p` INNER JOIN `items` AS `i` ON `i`.`itmid` = `p`.`item` WHERE `p`.`id` = ? AND `p`.`userid` = ? AND `p`.`due` > ? FOR UPDATE', [$id, $userid, time()]);
        if ($p === null) {
            return false;
        }
        $why = 'It is ' . money_formatter(pawn_back((int)$p['loan'])) . ', in cash, and you have not got it.';
        if (!wallet_take($userid, 'money', pawn_back((int)$p['loan']))) {
            return false;
        }
        $db->exec('DELETE FROM `v4_pawns` WHERE `id` = ?', [$id]);
        item_add($userid, (int)$p['item'], 1);
        return true;
    });
    return $ok ? play_outcome('win', 'Yours again', 'The ' . e($p['itmname']) . ' is back in your bag. He has polished it.', ['money' => -pawn_back((int)$p['loan'])]) : play_outcome('info', 'Not today', $why);
}

/**
 * What the window asks now for a row of v4_pawns that is in it; 0 when it is not for sale. A player's thing is never cheaper than a resident sells the same
 * for, nor as cheap as one buys it. A resident's (ResidentPawns.php) goes when that price has risen, or when it has been there long enough.
 */
function pawn_asks(array $p, ?array $deal): int
{
    $ask = (int)($deal['ask'] ?? 0);
    if (resident_pawned($p)) {
        return $ask > 0 && $ask <= (int)$p['price'] && (int)$p['due'] > time() - MCC_RESIDENT_PAWNS_DAYS * 86400 ? (int)$p['price'] : 0;
    }
    return max((int)$p['price'], $ask, (int)($deal['bid'] ?? 0) + 1, (int)($deal['made'] ?? 0) + 1);
}

/** Buy something out of the window. $shown: the price on the button, which he does not go above. Returns the outcome to show. */
function pawn_buy(int $userid, int $id, ?int $shown = null): string
{
    global $db;
    $p = null;
    $why = '';
    $price = 0;
    $ok = $db->attempt(function () use ($db, $userid, $id, $shown, &$p, &$why, &$price): bool {
        players_lock($userid);
        $why = 'It has gone from the window.';
        $p = $db->row('SELECT `p`.*, `i`.`itmname` FROM `v4_pawns` AS `p` INNER JOIN `items` AS `i` ON `i`.`itmid` = `p`.`item` WHERE `p`.`id` = ? AND `p`.`due` <= ? FOR UPDATE', [$id, time()]);
        if ($p === null) {
            return false;
        }
        $price = pawn_asks($p, $db->row('SELECT `bid`, `ask`, `made` FROM `v4_resident_prices` WHERE `item` = ?', [(int)$p['item']]));
        if ($price === 0) {
            return false;
        }
        $why = 'He wants ' . money_formatter($price) . ' for it' . ($shown !== null && $price > $shown ? ' now. The price of these has gone up.' : ', in cash.');
        if ($shown !== null && $price > $shown || !wallet_take($userid, 'money', $price)) {
            return false;
        }
        $db->exec('DELETE FROM `v4_pawns` WHERE `id` = ?', [$id]);
        item_add($userid, (int)$p['item'], 1);
        return true;
    });
    return $ok ? play_outcome('win', e($p['itmname']), 'He takes it out of the window and does not ask what it is for.', ['money' => -$price]) : play_outcome('info', 'Not today', $why);
}

/** Clear out what has been in the window too long: onto the tip of the city it is found in, a few at a time. Not what residents left, or it would be free there. Costs one indexed look when there is nothing. */
function pawn_clear(int $city): int
{
    global $db;
    $n = 0;
    foreach ($db->all('SELECT `id`, `item` FROM `v4_pawns` WHERE `due` <= ? AND `loan` > 0 ORDER BY `due` LIMIT 10', [time() - MCC_PAWN_WINDOW_DAYS * 86400]) as $p) {
        $n += (int)$db->transaction(function () use ($db, $p, $city): int {
            if ($db->exec('DELETE FROM `v4_pawns` WHERE `id` = ?', [$p['id']]) !== 1) {
                return 0;
            }
            tip_leave($city, (int)$p['item'], 1);
            return 1;
        });
    }
    return $n;
}
