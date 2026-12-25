<?php
declare(strict_types=1);

/**
 * LMCodes: how buying orders look on itemmarket.php?see=wanted: notices pinned to a board, one for each order, and the form for a
 * notice of your own. And everything for sale in the city in one list, whichever of the three places it stands in (market_everywhere).
 * What an order does is in Want.php; the usual prices are Sold.php's.
 */

/** Where things for sale stand: letter => [words, the page]. */
const MCC_MARKET_PLACES = ['m' => 'Item market', 's' => 'Stalls', 'a' => 'Auction'];

/**
 * Everything for sale as one table with the market's own column names, to stand in a FROM. `at`: which place it is in. A lot's price each is the least that would
 * lead the bidding now, and `ends` says when it closes. $at: only that place, $item: only that thing. `since`: when it was put up, 0 when nobody wrote it down.
 */
function market_everywhere(string $at = '', int $item = 0): string
{
    $now = time();
    $only = fn (string $column): string => $item > 0 ? " AND `{$column}` = {$item}" : '';
    $of = [
        'm' => "SELECT 'm' AS `at`, `imID`, `imITEM`, `imADDER`, `imPRICE`, `imCURRENCY` + 0 AS `imCUR`, `imQTY`, 0 AS `ends`, `imTIME` AS `since` FROM `itemmarket` WHERE 1 = 1" . $only('imITEM'),
        's' => "SELECT 's' AS `at`, `id` AS `imID`, `item` AS `imITEM`, `userid` AS `imADDER`, `price` AS `imPRICE`, 1 AS `imCUR`, `qty` AS `imQTY`, 0 AS `ends`, `since` FROM `v3_stall_stock` WHERE `qty` > 0" . $only('item'),
        'a' => "SELECT 'a' AS `at`, `id` AS `imID`, `item` AS `imITEM`, `seller` AS `imADDER`, CEIL(IF(`bidder` = 0, `start_bid`, `bid` + GREATEST(1, CEIL(`bid` * " . MCC_AUCTION_STEP_PERCENT . " / 100))) / GREATEST(1, `qty`)) AS `imPRICE`, 1 AS `imCUR`, `qty` AS `imQTY`, `ends`, `created` AS `since`
            FROM `v3_auctions` WHERE `status` = 'open' AND `ends` > {$now}" . $only('item'),
    ];
    return '(' . implode(' UNION ALL ', $of[$at] ?? false ? [$of[$at]] : $of) . ')';
}

/** How long an order still stands, for the foot of a notice. */
function want_until(int $ends): string
{
    $s = $ends - time();
    return $s >= 172800 ? intdiv($s, 86400) . ' days left' : ($s >= 7200 ? intdiv($s, 3600) . ' hours left' : ($s > 0 ? 'under ' . max(1, (int)ceil($s / 3600)) . ' hour' . ($s > 3600 ? 's' : '') . ' left' : 'over'));
}

/** One notice on the board. $back: the rest of the page's address, starting with &. */
function want_notice(array $w, array $usual, string $token, string $back): string
{
    $kept = (int)$w['star'] === 1;
    $id = (int)$w['id'];
    $n = (int)$w['left_n'];
    $held = (int)$w['held'];
    $most = min($n, $held, MCC_ITEM_MOST);
    $name = e($w['itmname']);
    $vs = sold_against((int)$w['price'], $usual);
    $do = $kept && $held > 0 ? "<p class='no'>Yours has a star on, so it stays with you.</p>" : ($most > 0
        ? play_form("itemmarket.php?action=fill&ID={$id}{$back}", 'market', "<input type='number' name='QTY' id='w{$id}' min='1' max='{$most}' value='1' inputmode='numeric' aria-label='How many {$name} to sell' /><button>Sell</button><small>You have " . number_format($held) . '</small>', [], '', $token)
        : "<p class='no'>You have none to sell.</p>");
    return "<li class='" . ($most > 0 && !$kept ? 'can' : 'cannot') . (real_person($w) ? ' real' : ' npc') . "'><div class='top'>" . item_icon($w, 72) . "<div><h4><a href='iteminfo.php?ID={$w['itmid']}'>{$name}</a></h4><p>" . number_format($n) . ' wanted</p></div></div>'
        . "<p class='pays'><b>" . money_formatter((int)$w['price']) . '</b> each' . ($vs !== '' ? "<small>{$vs}</small>" : '') . "</p>{$do}<footer><a href='viewuser.php?u={$w['userid']}'>" . plate_name((int)$w['userid'], $w['username']) . '</a><span>' . want_until((int)$w['ends']) . '</span></footer></li>';
}

/** The player's own notices, with how far each has got. */
function want_own(array $mine, string $token): string
{
    if (!$mine) {
        return '';
    }
    $out = '';
    $held = 0;
    foreach ($mine as $w) {
        $came = (int)$w['asked'] - (int)$w['left_n'];
        $still = (int)$w['left_n'] * (int)$w['price'];
        $held += $still;
        $out .= '<li>' . item_icon($w, 48) . "<div><b><a href='iteminfo.php?ID={$w['itmid']}'>" . e($w['itmname']) . '</a></b> at ' . money_formatter((int)$w['price']) . ' each<i class=\'bar\' style=\'--v:' . (int)round($came / max(1, (int)$w['asked']) * 100) . "%'><i></i></i><small>" . number_format($came) . ' of ' . number_format((int)$w['asked']) . ' have come, ' . want_until((int)$w['ends'])
            . '</small></div>' . play_form("itemmarket.php?see=wanted&action=off&ID={$w['id']}", 'market', "<button class='ghost'>Call it off</button><small>" . money_formatter($still) . ' back</small>', [], '', $token) . '</li>';
    }
    return "<section class='own'><h4>Your orders</h4><p>The market is holding " . money_formatter($held) . " of yours for them.</p><ul>{$out}</ul></section>";
}

/** The form for an order of one thing. $was: what was typed, when it was turned down. */
function want_form(array $i, int $me, int $cash, string $token, array $was = []): string
{
    global $db;
    $id = (int)$i['itmid'];
    $s = sold_of($id);
    $least = max(1, (int)$i['itmsellprice']);
    $sale = $db->row('SELECT `at`, `imID`, `imADDER`, `imPRICE`, `imQTY` FROM ' . market_everywhere() . ' AS im WHERE `imITEM` = ? AND `imCUR` = 1 AND `at` <> \'a\' AND `imADDER` <> ? ORDER BY `imPRICE` LIMIT 1', [$id, $me]);
    $top = want_best($id, $me);
    $fill = ['The usual' => $s['each'], 'A bit over' => (int)ceil($s['each'] * 1.08), 'Top of the board' => $top !== null ? (int)$top['price'] + 1 : 0];
    $fill = array_filter($fill, fn (int $n): bool => $n >= $least);
    $price = (int)($was['price'] ?? 0) ?: ($s['each'] ?: max($least, (int)$i['itmbuyprice']));
    $price = max($least, $price);
    $qty = max(1, (int)($was['qty'] ?? 1));
    $days = '';
    foreach (MCC_WANT_DAYS as $d) {
        $days .= "<label><input type='radio' name='days' value='{$d}'" . ($d === (int)($was['days'] ?? 3) ? ' checked' : '') . " /><span>{$d} day" . ($d === 1 ? '' : 's') . '</span></label>';
    }
    $know = '';
    if ($sale !== null) {
        $know .= '<li>One is for sale now at <b>' . money_formatter((int)$sale['imPRICE']) . "</b>. <a href='" . ($sale['at'] === 's' ? "stall.php?u={$sale['imADDER']}" : "itemmarket.php?action=buy&amp;ID={$sale['imID']}") . "'>Have a look at it</a></li>";
    }
    if ($top !== null) {
        $know .= '<li>The best order up now pays <b>' . money_formatter((int)$top['price']) . '</b>. People sell to the best one first.</li>';
    }
    if ((int)$i['itmsellprice'] > 0) {
        $know .= '<li>A shop gives <b>' . money_formatter((int)$i['itmsellprice']) . '</b>, so offer more than that.</li>';
    }
    return "<section class='ask' id='ask'><div class='ask-what'>" . item_icon($i, 120) . "<h4>I want <a href='iteminfo.php?ID={$id}'>" . e($i['itmname']) . '</a></h4>' . sold_hint($s) . '</div>'
        . play_form("itemmarket.php?see=wanted&action=want&item={$id}", 'market', "<div class='amount'><label for='want-n'>How many</label><div class='amount-in'><input type='text' inputmode='numeric' id='want-n' name='qty' value='{$qty}' autocomplete='off' /></div></div>" . amount_field('price', $price, 'For each I pay', $fill)
            . "<fieldset class='hours'><legend>It stays up</legend>{$days}</fieldset><p class='total'>You pay <output data-total>" . money_formatter($qty * $price) . '</output> now, and have ' . money_formatter($cash) . " on you.</p><button class='big'>Put it up</button><p class='fine'>The market holds the money and takes nothing for it. Anybody can sell into your order while you are away. What is left comes back at the end, or whenever you call it off.</p>", [], 'ask-form', $token)
        . ($know !== '' ? "<ul class='know'>{$know}</ul>" : '') . '</section>';
}

/** Things by their name, to ask for one. */
function want_choose(string $q, int $type): string
{
    global $db;
    if ($q === '' && $type < 1) {
        return "<p class='how'>Nobody selling what you are after? Look for it by name above, say what you will pay, and let it come to you.</p>";
    }
    $all = $db->all('SELECT i.* FROM `items` AS i WHERE i.`itmname` LIKE ?' . ($type > 0 ? ' AND i.`itmtype` = ?' : '') . ' ORDER BY i.`itmname` LIKE ? DESC, i.`itmname` LIMIT 12', array_merge(['%' . addcslashes($q, '%_\\') . '%'], $type > 0 ? [$type] : [], [addcslashes($q, '%_\\') . '%']));
    if (!$all) {
        return "<p class='how'>There is nothing of that name in the city. Try less of the word.</p>";
    }
    $usual = sold_usual(array_column($all, 'itmid'));
    $out = '';
    foreach ($all as $i) {
        $out .= "<li><a href='itemmarket.php?see=wanted&amp;item={$i['itmid']}'>" . item_icon($i, 44) . '<span><b>' . e($i['itmname']) . '</b><small>' . (sold_small($usual[(int)$i['itmid']]) ?: 'Not sold lately') . '</small></span></a></li>';
    }
    return "<section class='choose'><h4>Ask for one</h4><ul>{$out}</ul></section>";
}

/** For a page about one thing, or one stack in a bag: the order that pays best now, with a way to it; or what residents would give, when there is none. '' when nobody wants it. */
function want_offer(int $item, int $me, string $go = 'Sell to them'): string
{
    $w = want_best($item, $me);
    return $w === null ? resident_gives($item, (int)($GLOBALS['ir']['level'] ?? 1)) : "<p class='offer'><span><b>" . money_formatter((int)$w['price']) . '</b> each, on the spot</span><small>' . e($w['username']) . ' wants ' . number_format((int)$w['left_n'])
        . "</small><a class='btn ghost' href='itemmarket.php?see=wanted&amp;ID={$w['id']}'>{$go}</a></p>";
}
