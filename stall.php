<?php
declare(strict_types=1);
/**
 * Market stalls. stall.php is the street; ?u=<id> is one player's stall; ?mine is your own side of the counter; ?find=<words> asks around.
 * The work is in engine/mods/Stalls.php.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$owner = isset($_GET['mine']) ? (int)$userid : in_int('u', 0, $_GET);
$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_choice('do', ['open', 'rename', 'add', 'remove', 'buy', 'close'], '', $_POST);
    if (!verify_csrf_code('stall', in_str('verf', 64, '', $_POST)) || $do === '') {
        $said = play_expired();
    } elseif ($do === 'open') {
        $why = stall_open($userid, in_str('name', 200, '', $_POST));
        $said = $why === null ? play_outcome('win', 'Your stall is open', 'The paint is wet. Put something on it.', ['money' => -MCC_STALL_FEE]) : play_outcome('lose', 'Not opened', e($why));
    } elseif ($do === 'rename') {
        $said = stall_rename($userid, in_str('name', 200, '', $_POST)) ? play_outcome('info', 'Renamed', 'The sign painter shakes your hand and leaves some of it on you.') : play_outcome('lose', 'Not renamed', 'A name is 3 to 40 characters, without the mark residents carry.');
    } elseif ($do === 'add') {
        $why = stall_add($userid, in_int('inv', 0, $_POST), in_int('qty', 0, $_POST), in_int('price', 0, $_POST));
        $said = $why === null ? play_outcome('win', 'On the stall', 'It has left your inventory. You will get a message when it sells.') : play_outcome('lose', 'Not added', e($why));
    } elseif ($do === 'remove') {
        $said = stall_remove($userid, in_int('line', 0, $_POST)) ? play_outcome('info', 'Back in your inventory', 'You take it off the counter.') : play_outcome('lose', 'Nothing to take', 'That is not on your stall.');
    } elseif ($do === 'buy') {
        $n = in_int('qty', 0, $_POST);
        $price = in_int('price', 0, $_POST);
        $why = stall_buy($userid, in_int('line', 0, $_POST), $n, $price);
        $said = $why === null ? play_outcome('win', 'Bought', 'It is in your inventory.', ['money' => -$n * $price]) : play_outcome('lose', 'Not bought', e($why));
    } else {
        $said = stall_close($userid) ? play_outcome('info', 'Stall closed', 'Somebody else has the pitch by lunch.') : play_outcome('lose', 'Still open', 'Take everything off the stall before you close it.');
    }
}
$token = request_csrf_code('stall');
$mine = stall_of((int)$userid);
$tab = $owner === (int)$userid ? 'mine' : ($owner > 0 ? '' : 'street');
echo "<h3>Market Stalls</h3>{$said}<nav class='tabs'><a href='stall.php'" . ($tab === 'street' ? " class='on' aria-current='page'" : '') . ">The market</a><a href='stall.php?mine'" . ($tab === 'mine' ? " class='on' aria-current='page'" : '') . '>' . ($mine === null ? 'Open a stall' : 'Your stall') . '</a></nav>';

if ($owner === (int)$userid && $mine === null) {
    $cash = my_money((int)$userid)['money'];
    echo "<div class='stand empty'>" . stall_awning((int)$userid) . "<div class='sign'><b>Your name here</b></div><div class='counter-top'></div></div><p class='lede'>A pitch of your own. You set the prices, the money comes straight to you, and the market takes nothing from a sale.</p>"
        . play_form('stall.php?mine', 'stall', "<label for='stall-name'>What does the sign say?</label><div class='row'><input type='text' id='stall-name' name='name' maxlength='40' size='28' /><button" . ($cash < MCC_STALL_FEE ? ' disabled' : '') . '>Open it for ' . money_formatter(MCC_STALL_FEE) . '</button></div>', ['do' => 'open'], 'open-form', $token)
        . "<p class='quiet'>You pay for the pitch once. It holds " . (MCC_STALL_LINES + patron_extra($userid, 'stall')) . ' different items. You have ' . money_formatter($cash) . '.</p>';
    $h->endpage();
    exit;
}
if ($owner > 0) {
    $s = $owner === (int)$userid ? $mine : stall_of($owner);
    if ($s === null) {
        echo "<p>That player has no stall. <a href='stall.php'>Back to the market</a></p>";
        $h->endpage();
        exit;
    }
    $own = $owner === (int)$userid;
    $stock = stall_stock($owner);
    $cash = my_money((int)$userid)['money'];
    echo "<div class='stand" . ($stock ? '' : ' empty') . "'>" . stall_awning($owner) . "<div class='sign'><b>" . e($s['name']) . '</b></div>';
    if ($stock) {
        $usual = sold_usual(array_column($stock, 'itmid'));
        echo "<ul class='shelf'>";
        foreach ($stock as $k) {
            $price = (int)$k['price'];
            $many = (int)$k['qty'];
            $can = min($many, intdiv(max(0, $cash), max(1, $price)));
            echo '<li>' . item_art($k, 88) . "<span class='ticket'>" . money_formatter($price) . "</span><b><a href='iteminfo.php?ID={$k['item']}'>" . e($k['itmname']) . "</a></b><small>{$many} left<br />" . stall_compare($price, (int)$k['itmbuyprice']) . (($vs = sold_small($usual[(int)$k['itmid']])) !== '' ? "<br />{$vs}" : '') . '</small>'
                . ($own ? play_form('stall.php?mine', 'stall', "<button class='ghost'>Take off</button>", ['do' => 'remove', 'line' => (int)$k['id']], '', $token)
                    : play_form("stall.php?u={$owner}", 'stall', "<input type='text' inputmode='numeric' name='qty' value='1' size='3' aria-label='How many' /><button" . ($can < 1 ? ' disabled' : '') . '>Buy</button>', ['do' => 'buy', 'line' => (int)$k['id'], 'price' => $price], 'buy', $token)) . '</li>';
        }
        echo '</ul>';
    }
    echo "<div class='counter-top'>" . ($stock ? '' : '<p>' . ($own ? 'Your stall is empty. People walk past it slowly, and then less slowly.' : 'Nothing on the stall today.') . '</p>') . '</div></div>';
    if (!$own) {
        echo "<p>Run by <a href='viewuser.php?u={$owner}'>" . e((string)$s['username']) . '</a>. You have ' . money_formatter($cash) . '.</p>';
        $h->endpage();
        exit;
    }
    $took = stall_takings((int)$userid);
    $worth = array_sum(array_map(fn (array $k): int => (int)$k['qty'] * (int)$k['price'], $stock));
    echo "<dl class='facts'><div><dt>taken this week</dt><dd>" . money_formatter($took['sum']) . '</dd></div><div><dt>' . ($took['n'] === 1 ? 'sale' : 'sales') . '</dt><dd>' . number_format($took['n']) . '</dd></div><div><dt>if it all sells</dt><dd>' . money_formatter($worth) . '</dd></div><div><dt>of ' . MCC_STALL_LINES . ' spaces used</dt><dd>' . count($stock) . '</dd></div></dl><h4>Put something out</h4>';
    $goods = goods_held((int)$userid);
    if (!$goods) {
        echo "<p class='quiet'>You have nothing in your inventory to sell.</p>";
    } else {
        echo play_form('stall.php?mine', 'stall', goods_picker($goods) . "<div class='row terms'><div class='amount'><label for='add-qty'>How many</label><div class='amount-in'><input type='text' inputmode='numeric' id='add-qty' name='qty' value='1' /></div></div>" . amount_field('price', '', 'Price each') . "</div><button>Put it on the stall</button>", ['do' => 'add'], 'add-form', $token)
            . "<p class='quiet'>Adding more of something already out sets its price to the new one.</p>";
    }
    echo "<details class='sign-shop'><summary>The sign, and the lease</summary>" . play_form('stall.php?mine', 'stall', "<label for='stall-name'>Stall name</label><div class='row'><input type='text' id='stall-name' name='name' maxlength='40' size='28' value='" . e($mine['name']) . "' /><button class='ghost'>Rename</button></div>", ['do' => 'rename'], 'open-form', $token)
        . ($stock ? "<p class='quiet'>To close the stall, take everything off it first.</p>" : play_form('stall.php?mine', 'stall', "<button class='danger'>Close the stall</button>", ['do' => 'close'], '', $token) . "<p class='quiet'>The pitch fee is not returned.</p>") . '</details>';
    $h->endpage();
    exit;
}

// the street. The box asks the whole city (itemmarket.php); ?find is for addresses people have kept, and asks the stalls alone
$find = in_str('find', 60, '', $_GET);
echo "<form class='ask' action='itemmarket.php' method='get'><label for='find'>Looking for something?</label><div class='row'><input type='text' id='find' name='q' maxlength='60' value='" . e($find) . "' /><button class='ghost'>Ask around</button></div></form>";
if ($find !== '') {
    $hits = stall_find($find);
    if (!$hits) {
        echo "<p class='quiet'>No stall has that. Everybody says to try the next one along.</p>";
    } else {
        echo "<h4>Cheapest first</h4><ul class='hits'>";
        foreach ($hits as $k) {
            echo '<li>' . item_art($k, 48) . '<span><b>' . e($k['itmname']) . "</b><small>{$k['qty']} left, " . lcfirst(stall_compare((int)$k['price'], (int)$k['itmbuyprice'])) . "</small></span><a href='stall.php?u={$k['userid']}'>" . e($k['name']) . '</a><strong>' . money_formatter((int)$k['price']) . '</strong></li>';
        }
        echo '</ul>';
    }
}
$all = stall_directory();
$most = isset($_GET['all']) ? count($all) : count(array_filter($all, real_person(...))) + 12;       // players' first, all of them, and a dozen of the residents'
$more = max(0, count($all) - $most);
$all = array_slice($all, 0, $most);
$show = stall_windows(array_column(array_slice($all, 0, 24), 'userid'));
if (!$all) {
    echo "<div class='stand empty'>" . stall_awning(3) . "<div class='counter-top'><p>No stall has anything for sale yet." . ($mine === null ? " <a href='stall.php?mine'>Be the first.</a>" : " <a href='stall.php?mine'>Stock yours.</a>") . '</p></div></div>';
} else {
    echo "<ul class='street'>";
    $apart = real_apart("<ul class='street'>", 'Residents, who are played by the computer');
    foreach ($all as $s) {
        echo $apart($s);
        $window = '';
        foreach ($show[(int)$s['userid']] ?? [] as $k) {
            $window .= item_art($k, 52);
        }
        echo "<li><a href='stall.php?u={$s['userid']}'>" . stall_awning((int)$s['userid']) . "<div class='window'>{$window}</div><div class='counter-top'><b>" . e(real_person($s) ? $s['name'] : resident_plain($s['name'])) . '</b><small>' . e((string)$s['username']) . ', ' . number_format((int)$s['items']) . ((int)$s['items'] === 1 ? ' item' : ' items') . '</small></div></a></li>';
    }
    echo '</ul>' . ($more > 0 ? "<p><a class='btn ghost' href='stall.php?all'>And " . number_format($more) . ' more</a></p>' : '');
}
$h->endpage();
