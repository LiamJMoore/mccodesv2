<?php
declare(strict_types=1);
/**
 * The auction house: one lot on the block, and the rest waiting. ?lot=<id> puts a lot on the block. ?live=1 answers with a
 * word that changes when anything does, for js/page/auction.js. The work is in engine/mods/Auction.php.
 */
global $db, $ir, $userid, $h;
if (isset($_GET['live'])) {
    $nohdr = true;
}
require_once('globals.php');
if (isset($_GET['live'])) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    exit(json_encode(['state' => auction_state()]));
}
auction_settle();
$said = '';
$want = in_int('lot', 0, $_GET);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_choice('do', ['bid', 'list', 'cancel'], '', $_POST);
    if (!verify_csrf_code('auction', in_str('verf', 64, '', $_POST)) || $do === '') {
        $said = play_expired();
    } elseif ($do === 'bid') {
        $want = in_int('id', 0, $_POST);
        $n = in_int('amount', 0, $_POST);
        $why = auction_bid($userid, $want, $n);
        $said = $why === null ? play_outcome('win', 'The room turns to look at you', '<b>You are the highest bidder.</b> The house holds your ' . money_formatter($n) . ' until you win, or gives it back the moment somebody goes higher.') : play_outcome('lose', 'Bid not taken', e($why));
    } elseif ($do === 'list') {
        [$inv, $qty, $start] = [in_int('inv', 0, $_POST), in_int('qty', 0, $_POST), in_int('start', 0, $_POST)];
        if ($qty > 0 && in_str('start', 20, '', $_POST) === '') {            // no price named: what a shop pays for as many
            $start = (int)min(2000000000, $qty * (int)$db->value('SELECT `i`.`itmsellprice` FROM `inventory` AS `iv` INNER JOIN `items` AS `i` ON `i`.`itmid` = `iv`.`inv_itemid` WHERE `iv`.`inv_id` = ? AND `iv`.`inv_userid` = ?', [$inv, $userid], 0));
        }
        $r = auction_list($userid, $inv, $qty, $start, in_int('hours', 0, $_POST));
        $said = is_int($r) ? play_outcome('win', 'It goes under the hammer', '<b>Your auction is open.</b> You can take it down until somebody bids.') : play_outcome('lose', 'Not listed', e($r));
        $want = is_int($r) ? $r : $want;
    } else {
        $said = auction_cancel($userid, in_int('id', 0, $_POST)) ? play_outcome('info', 'Auction taken down', 'The items are back in your inventory.') : play_outcome('lose', 'It stays up', 'That auction cannot be taken down: someone has bid, or it has closed.');
    }
}
$token = request_csrf_code('auction');
$cash = my_money((int)$userid)['money'];
$open = auction_open(60, $userid);
$goods = goods_held((int)$userid);
perks_of(0, [...array_column($open, 'seller'), ...array_column($open, 'bidder')]);
$block = null;
foreach ($open as $a) {
    if ((int)$a['id'] === $want) {
        $block = $a;
    }
}
if ($block === null) {                                       // nothing asked for: another player's lot if there is one, the soonest to close that people want, or the soonest
    $of = array_values(array_filter($open, fn (array $a): bool => real_person($a) && (int)$a['seller'] !== $userid)) ?: $open;
    foreach ($of as $a) {
        $block ??= (int)$a['bids'] > 0 ? $a : null;
    }
    $block ??= $of[0] ?? null;
}
sold_usual([(int)($block['item'] ?? 0), ...array_column($goods, 'itmid')]);          // the block's and the bag's, asked for together
$name = fn (array $a): string => ((int)$a['qty'] > 1 ? number_format((int)$a['qty']) . ' &times; ' : '') . e((string)$a['itmname']);

echo "<h3>Auction House</h3>{$said}<div data-auction='" . auction_state() . "'></div>";
if ($block === null) {
    echo "<div class='empty-block'>" . auction_podium() . "<div><h4>The room is empty</h4><p>Nothing is up for auction. The man with the hammer is doing a crossword. " . ($goods ? 'Give him something to do.' : 'Come back when you have something to sell.') . '</p></div></div>';
} else {
    $id = (int)$block['id'];
    $left = (int)$block['ends'] - time();
    $min = auction_min_bid($block);
    $top = (int)$block['bidder'];
    $mine = (int)$block['seller'] === $userid;
    $bids = auction_bids($id);
    $call = auction_call($left);
    echo "<section class='block" . ($left <= MCC_AUCTION_EXTEND ? ' hot' : '') . "'><div class='stage'>" . item_art($block, 176) . "<svg viewBox='0 0 300 60' preserveAspectRatio='none' aria-hidden='true'><path d='M20 0h260l14 14H6z' fill='#7A4F2E'/><path d='M6 14h288v46H6z' fill='#573620'/><path d='M22 22h256v30H22z' fill='#4A2D1A'/></svg><p class='lot-no'>Lot {$id}</p></div>
<div class='lot'><h4><a href='iteminfo.php?ID={$block['item']}'>" . $name($block) . "</a></h4><p class='from'>Sold by <a href='viewuser.php?u={$block['seller']}'>" . ($mine ? 'you' : perk_name((int)$block['seller'], (string)$block['sname'])) . '</a>' . ((int)$block['itmbuyprice'] > 0 ? '. The shops ask ' . money_formatter((int)$block['itmbuyprice'] * (int)$block['qty']) : '') . '</p>' . sold_hint(sold_of((int)$block['item'])) . "<div class='fight'><div><span>" . ($top > 0 ? 'The bid is with ' . ($top === $userid ? '<b>you</b>' : '<b>' . perk_name($top, (string)$block['bname']) . '</b>') : 'Nobody has bid. It starts at') . '</span><strong>' . money_formatter($top > 0 ? (int)$block['bid'] : (int)$block['start_bid']) . "</strong></div><div class='clock'><span data-call>" . ($call !== '' ? $call : 'Closes in') . '</span><strong>' . clock_left($left) . '</strong></div></div>';
    if ($mine) {
        echo $top === 0 ? "<p>Your lot. Nobody has bid, so you can still change your mind.</p>" . play_form("auction.php?lot={$id}", 'auction', "<button class='ghost'>Take it down</button>", ['do' => 'cancel', 'id' => $id], '', $token) : '<p>Your lot. It cannot come down now that somebody has bid.</p>';
    } elseif ($top === $userid) {
        echo "<p class='standing'>You are winning. If somebody goes higher you get your money back and a message.</p>";
    } else {
        echo ((int)$block['yours'] > 0 ? "<p class='beaten'>" . perk_name($top, (string)$block['bname']) . ' went over you. Your last bid is back in your pocket.</p>' : '')
            . play_form("auction.php?lot={$id}", 'auction', amount_field('amount', $min, 'Your bid', ['Just enough' => $min, 'Firm' => (int)ceil($min * 1.15), 'Rude' => (int)ceil($min * 1.5)]) . '<button' . ($cash < $min ? ' disabled' : '') . '>Bid</button>', ['do' => 'bid', 'id' => $id], 'bid-form', $token)
            . "<p class='quiet'>" . ($cash < $min ? 'The least they will take is ' . money_formatter($min) . '. You have ' . money_formatter($cash) . '.' : 'At least ' . money_formatter($min) . '. You have ' . money_formatter($cash) . ". A bid in the last two minutes gives everyone two more.") . '</p>';
    }
    echo "</div><div class='ladder'><h5>" . ($bids ? number_format((int)$block['bids']) . ((int)$block['bids'] === 1 ? ' bid' : ' bids') : 'No bids yet') . '</h5>';
    if ($bids) {
        echo '<ol>';
        foreach ($bids as $i => $b) {
            echo '<li' . ((int)$b['bidder'] === $userid ? " class='me'" : '') . '>' . art_face_img((int)$b['bidder'], 32) . '<span>' . ((int)$b['bidder'] === $userid ? 'You' : e((string)$b['username'])) . '<small>' . time_ago((int)$b['at']) . '</small></span><b>' . money_formatter((int)$b['amount']) . '</b></li>';
        }
        echo '</ol>';
    } else {
        echo "<p class='quiet'>The first hand up gets it at the starting price, if nobody else is looking.</p>";
    }
    echo '</div></section>';
}
$rest = array_filter($open, fn (array $a): bool => $block === null || (int)$a['id'] !== (int)$block['id']);
if ($rest) {
    $first = real_person(reset($rest));
    echo '<h4>' . ($first ? 'Still to come' : 'From residents, who are played by the computer') . "</h4><ul class='lots'>";
    $apart = real_apart("<ul class='lots'>", 'From residents, who are played by the computer');
    foreach ($rest as $a) {
        echo $apart($a);
        $mine = (int)$a['seller'] === $userid;
        $how = (int)$a['bidder'] === $userid ? "<span class='tag good'>You are winning</span>" : ((int)$a['yours'] > 0 ? "<span class='tag bad'>Outbid</span>" : ($mine ? "<span class='tag'>Yours</span>" : ''));
        echo "<li><a href='auction.php?lot={$a['id']}' data-lot>" . item_art($a, 56) . '<span><b>' . $name($a) . "</b>{$how}<small>" . ($mine ? '' : (real_person($a) ? '<em>' . e((string)$a['sname']) . '</em>' : e((string)$a['sname'])) . ', ') . ((int)$a['bids'] === 0 ? ($mine ? 'No bids' : 'no bids') . ' yet' : number_format((int)$a['bids']) . ((int)$a['bids'] === 1 ? ' bid' : ' bids')) . '</small></span><span class=\'end\'><b>' . money_formatter((int)$a['bidder'] > 0 ? (int)$a['bid'] : (int)$a['start_bid']) . '</b><small>' . clock_left((int)$a['ends'] - time(), false) . '</small></span></a></li>';
    }
    echo '</ul>';
}
echo "<section class='sell'><h4>Put something up</h4>";
if (!$goods) {
    echo "<p class='quiet'>You have nothing in your inventory to sell.</p>";
} else {
    $hours = '';
    foreach (MCC_AUCTION_HOURS as $hrs) {
        $hours .= "<label><input type='radio' name='hours' value='{$hrs}'" . ($hrs === 24 ? ' checked' : '') . ' /><span>' . ($hrs < 24 ? "{$hrs} hour" . ($hrs === 1 ? '' : 's') : intdiv($hrs, 24) . ' day' . ($hrs === 24 ? '' : 's')) . '</span></label>';
    }
    echo play_form('auction.php', 'auction', goods_picker($goods, max(12, 42 - count($open))) . "<div class='sell-terms'><div class='amount'><label for='sell-qty'>How many</label><div class='amount-in'><input type='text' inputmode='numeric' id='sell-qty' name='qty' value='1' /></div></div>" . amount_field('start', '', 'Starting price') . "<fieldset class='hours'><legend>Closes in</legend>{$hours}</fieldset></div><button>Open the auction</button>", ['do' => 'list'], 'sell-form', $token)
        . "<p class='quiet'>Left empty, the starting price is what a shop pays. The first bid may be the only one, so do not start below what you would take. The house keeps " . auction_cut_permille((int)$userid) / 10 . '% of what it sells for. You can have ' . MCC_AUCTION_OPEN_LIMIT . ' lots up at once.</p>';
}
echo '</section>';
$sold = auction_sold();
if ($sold) {
    echo "<h4>Where the hammer fell</h4><ul class='sold'>";
    foreach ($sold as $a) {
        echo '<li>' . item_art($a, 44) . '<span>' . $name($a) . '<small>' . ((int)$a['bidder'] === $userid ? 'You' : e((string)$a['bname'])) . ', ' . time_ago((int)$a['ends']) . '</small></span><b>' . money_formatter((int)$a['bid']) . '</b></li>';
    }
    echo '</ul>';
}
echo resident_strip('auction');
$h->endpage();
