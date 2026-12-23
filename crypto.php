<?php
declare(strict_types=1);
/**
 * LMCodes: the coin exchange, and the wallet nobody can see into. ?c=<coin>&r=d|w|m
 * The rules are in engine/mods/Coins.php and CoinsWallet.php; what is drawn is in CoinsView.php.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
coins_land($userid);
$open = in_int('c', 0, $_GET);
$range = in_choice('r', array_keys(MCC_COIN_RANGES), 'd', $_GET);
$level = (int)$ir['level'];
$said = '';
$no = fn (string $why): string => play_outcome('lose', 'Nothing done', e($why));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_choice('do', ['buy', 'sell', 'all', 'order', 'drop', 'wallet', 'hide', 'show', 'smith', 'words'], '', $_POST);
    $open = in_int('coin', $open, $_POST);
    $sum = in_int('sum', 0, $_POST);
    $whole = isset($_POST['whole']) ? PHP_INT_MAX : $sum;
    if ($do === '' || !verify_csrf_code('coins', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } elseif ($do === 'buy') {
        $r = coin_buy($userid, $open, $sum);
        $said = is_string($r) ? $no($r) : play_outcome('info', coin_many($r['qty']) . ' ' . e($r['symbol']) . ' is yours', 'At ' . coin_money($r['price']) . ' each. The exchange kept ' . money_formatter($r['fee']) . '.', ['money' => -$r['sum'] - $r['fee']]);
    } elseif ($do === 'sell' || $do === 'all') {
        $r = coin_sell($userid, $open, $do === 'all' ? PHP_INT_MAX : $sum);
        $said = is_string($r) ? $no($r) : play_outcome($r['profit'] >= 0 ? 'win' : 'lose', ($r['profit'] >= 0 ? 'Up ' . money_formatter($r['profit']) : 'Down ' . money_formatter(-$r['profit'])) . ' on it',
            'Sold ' . coin_many($r['qty']) . ' ' . e($r['symbol']) . ' at ' . coin_money($r['price']) . '. The exchange kept ' . money_formatter($r['fee']) . '.', ['money' => $r['got']]);
    } elseif ($do === 'order') {
        $why = coin_order($userid, $open, in_choice('act', ['buy', 'sell', 'tell'], '', $_POST), coin_price_read(in_str('price', 20, '', $_POST)), $sum);
        $said = $why !== null ? $no($why) : play_outcome('info', 'It is in the box', 'It will be seen to the moment the price gets there, whether you are about or not.');
    } elseif ($do === 'drop') {
        $said = coin_order_drop($userid, in_int('order', 0, $_POST)) ? play_outcome('info', 'Torn up') : $no('That one has gone already.');
    } elseif ($do === 'wallet') {
        $r = coin_wallet_open($userid);
        $said = is_string($r) ? $no($r) : coin_words_card($r);
    } elseif ($do === 'words') {
        $r = coin_smith_done($userid);
        $said = $r === null ? $no('The locksmith is not done.') : coin_words_card($r);
    } elseif ($do === 'smith') {
        $said = coin_smith_send($userid) ? play_outcome('info', 'The locksmith has your wallet', 'He will be ' . MCC_COIN_SMITH_DAYS . ' days. If you find the words before then, use them, and he goes home for nothing.') : $no('He is at it already.');
    } else {
        $why = $do === 'show' ? coin_words_check($userid, in_str('words', 80, '', $_POST)) : null;
        $r = $why ?? coin_move($userid, $open, $do === 'hide', $whole);
        $said = is_string($r) ? $no($r) : play_outcome('info', 'On its way', coin_many($r['qty']) . ' ' . e($r['symbol']) . ($do === 'hide' ? ' will be in your wallet' : ' will be on the exchange') . ' in ' . time_left($r['lands'] - time()) . '.'
            . ($r['fee'] > 0 ? ' Moving it cost ' . coin_many($r['fee']) . ' ' . e($r['symbol']) . '.' : ''));
    }
}
$go = !str_contains($said, "class='four'");              // the words are shown once: no clock may take the page away from under them
$list = coins_list($userid);
$house = $db->row('SELECT * FROM `v4_coin_house` WHERE `id` = 1');
echo "<h3>Crypto</h3>{$said}";
if (!$list) {
    echo "<p class='quiet'>There is nothing on the board. Come back in a few minutes.</p>";
    $h->endpage();
    exit;
}
$cash = my_money($userid)['money'];
$orders = $db->all('SELECT `id`, `coin`, `act`, `up`, `at_price`, `sum` FROM `v4_coin_orders` WHERE `userid` = ? AND `hit` = 0 ORDER BY `id`', [$userid]);
$wallet = coin_wallet($userid);
$moves = $wallet === null ? [] : $db->all('SELECT `coin`, `qty`, `dest`, `lands` FROM `v4_coin_moves` WHERE `userid` = ? ORDER BY `lands`', [$userid]);
$shut = max(0, (int)$house['shut_until'] - time());
$byid = array_column($list, null, 'id');
$sel = $byid[$open] ?? null;
$seen = $cold = $paid = 0;
foreach ($list as $c) {
    $seen += coin_worth($c['qty'], $c['price']);
    $cold += coin_worth($c['cold'] + $c['way'], $c['price']);
    $paid += $c['cost'];
}
if ($sel === null) {                                  // nothing chosen: what they have most in, or the first on the board
    foreach ($list as $c) {
        $sel = $sel === null || coin_worth($c['qty'] + $c['cold'], $c['price']) > coin_worth($sel['qty'] + $sel['cold'], $sel['price']) ? $c : $sel;
    }
}
$id = $sel['id'];
$price = $sel['price'];
[$name, $swing, , $dies, , , $line] = coin_book()[$sel['symbol']] ?? [$sel['symbol'], .1, 1, 0, '', 'ring', ''];
$cap = coin_cap($level);
$room = max(0, $cap - $paid);
$mine = $sel['qty'] + $sel['cold'] + $sel['way'];
$avg = $mine > 0 ? $sel['cost'] * MCC_COIN_ONE / $mine : 0.0;
$candles = coin_candles($id, $range);
$days = [];                                           // the last day of every coin, for the board
foreach ($db->all('SELECT `coin`, `o`, `c` FROM `v4_coin_candles` WHERE `span` = 900 AND `at` > ? ORDER BY `at`', [time() - 86400 - 900]) as $k) {
    $days[(int)$k['coin']] ??= [(int)$k['o']];
    $days[(int)$k['coin']][] = (int)$k['c'];
}
$news = $db->all('SELECT * FROM `v4_coin_news` WHERE `coin` IN (?, 0) AND `at` <= ? ORDER BY `at` DESC, `id` DESC LIMIT 6', [$id, time()]);
$token = request_csrf_code('coins');
$to = "crypto.php?c={$id}&r={$range}";
$next = MCC_COIN_TICK - time() % MCC_COIN_TICK;

echo "<div class='cx-top'><div><b>" . money_formatter($seen) . "</b><span>on the exchange, where it can be seen</span></div><div class='hid'><b>" . money_formatter($cold) . '</b><span>out of sight</span></div><div><b>'
    . ($seen + $cold > 0 ? coin_gain($seen + $cold - $paid) : '$0') . '</b><span>on the ' . money_formatter($paid) . ' you put in</span></div><div><b>' . clock_left($next, $go) . '</b><span>until prices move</span></div></div>';
if ($shut > 0) {
    echo "<p class='cx-shut'>" . ui_icon('lock', 20) . ' The exchange has its doors shut for another ' . clock_left($shut, $go) . '. Prices go on moving without it. Nothing can be bought, sold or taken out.</p>';
}
echo "<div class='cx'><nav class='cx-board' aria-label='Coins'>";
foreach ($list as $c) {
    $was = $days[$c['id']][0] ?? $c['prev'];
    $has = $c['qty'] + $c['cold'] + $c['way'];
    echo "<a href='crypto.php?c={$c['id']}&amp;r={$range}' data-cx" . ($c['id'] === $id ? " aria-current='true'" : '') . '>' . coin_face($c['symbol'], 36) . '<span><b>' . e($c['symbol']) . '</b><small>' . ($has > 0 ? 'You: ' . money_formatter(coin_worth($has, $c['price'])) : e(coin_name($c['symbol']))) . '</small></span>'
        . coin_spark($days[$c['id']] ?? [], $c['price'] >= $was) . "<span class='end'><b>" . coin_money($c['price']) . '</b>' . coin_moved($was, $c['price']) . '</span></a>';
}
echo "</nav><section class='cx-coin'><header>" . coin_face($sel['symbol'], 58) . '<div><h4>' . e($name) . " <small>{$sel['symbol']}</small></h4><p>" . e($line) . "</p></div><div class='price'><b>" . coin_money($price) . '</b>' . coin_moved($days[$id][0] ?? $sel['prev'], $price) . "<small>today</small></div></header><div class='cx-bar'><nav class='ranges' aria-label='How far back'>";
foreach (MCC_COIN_RANGES as $k => [$word]) {
    echo "<a href='crypto.php?c={$id}&amp;r={$k}' data-cx" . ($k === $range ? " aria-current='true'" : '') . ">{$word}</a>";
}
echo "</nav><p class='mood m{$sel['mood']}'><i></i><i></i><i></i> " . ['Quiet', 'Ordinary', 'Wild'][$sel['mood']] . ' just now. On an ordinary day it goes ' . round($swing * 100, 1) . '% or so either way.' . '</p></div>';
$marks = [];
foreach ($orders as $o) {
    if ((int)$o['coin'] === $id) {
        $marks[] = [(int)$o['at_price'], ['buy' => 'Buy', 'sell' => 'Sell', 'tell' => 'Bell'][$o['act']]];
    }
}
echo coin_chart($sel, $candles, $avg, $marks, $range);

$can = max(0, min($room, intdiv($cash * 1000, 1000 + MCC_COIN_FEE) - 1));
$worth = coin_worth($sel['qty'], $price);
$first = $can >= MCC_COIN_LEAST ? max(MCC_COIN_LEAST, intdiv($can, 4)) : max($worth, MCC_COIN_LEAST);
$off = $shut > 0 ? ' disabled' : '';
echo "<div class='deal'><div>" . play_form($to, 'coins', amount_field('sum', $first, 'How much', ['Quarter' => intdiv($can, 4), 'Half' => intdiv($can, 2), 'All' => $can])
        . amount_sum('{fee} to the exchange, buying or selling.', $first, ['fee' => MCC_COIN_FEE])
        . "<div class='deal-go'><button name='do' value='buy'" . ($can < MCC_COIN_LEAST ? ' disabled' : $off) . ">Buy</button><button name='do' value='sell' class='ghost'" . ($worth < 1 ? ' disabled' : $off) . ">Sell</button><button name='do' value='all' class='ghost'" . ($sel['qty'] < 1 ? ' disabled' : $off) . '>Sell it all</button></div>', ['coin' => $id], '', $token)
    . "<p class='quiet'>At level {$level} you can have " . money_formatter($cap) . ' in coins, counted at what you paid. ' . ($room > 0 ? money_formatter($room) . ' of that is free.' : 'You are there.') . "</p></div><dl class='mine'>";
$row = fn (string $k, string $v): string => "<div><dt>{$k}</dt><dd>{$v}</dd></div>";
if ($mine > 0) {
    $all = coin_worth($mine, $price);
    echo ($sel['qty'] > 0 ? $row('On the exchange', coin_many($sel['qty']) . ' ' . $sel['symbol']) : '') . ($sel['cold'] > 0 ? $row('In your wallet', coin_many($sel['cold']) . ' ' . $sel['symbol']) : '') . ($sel['way'] > 0 ? $row('On the way', coin_many($sel['way']) . ' ' . $sel['symbol']) : '')
        . $row('Worth', money_formatter($all)) . $row('You paid', money_formatter($sel['cost'])) . $row('If you sold it all now', coin_gain($all - coin_fee($all) - $sel['cost']));
} else {
    echo $row('You have', 'None') . $row('In your pocket', money_formatter($cash)) . $row('Been on the board', time_left(time() - $sel['launched']));
}
echo '</dl></div>' . ($dies > 0 ? "<p class='cx-dies'>" . ui_icon('alert', 18) . ' This one could stop any night, without a word, and then it is worth nothing. Coins like it last ' . $dies . ' days or so. That is why it climbs a little faster while it lives.</p>' : '') . '</section></div>';

// the box of slips, the wallet, the paper and the wall
echo "<div class='cx-low'><section><h4>When it gets to</h4>" . play_form($to, 'coins', "<div class='cx-want'><label for='cx-act'>I want to</label><select name='act' id='cx-act'><option value='buy'>buy</option><option value='sell'>sell</option><option value='tell'>be told</option></select><label for='cx-price'>when {$sel['symbol']} is at</label><input type='text' inputmode='decimal' autocomplete='off' name='price' id='cx-price' value='"
    . rtrim(rtrim(number_format($price * .9 / 100000, $price >= 100000 ? 2 : 5, '.', ''), '0'), '.') . "' /><label for='cx-sum'>and spend, or sell</label><input type='text' inputmode='numeric' autocomplete='off' name='sum' id='cx-sum' value='{$first}' /></div><button name='do' value='order' class='ghost'>Put it in the box</button>", ['coin' => $id], '', $token);
if ($orders) {
    echo "<ul class='slip'>";
    foreach ($orders as $o) {
        $sym = $byid[(int)$o['coin']]['symbol'] ?? '';
        echo '<li><span>' . ['buy' => 'Buy ' . money_formatter((int)$o['sum']) . ' of', 'sell' => 'Sell ' . money_formatter((int)$o['sum']) . ' of', 'tell' => 'Tell me about'][$o['act']] . " {$sym}<small>when it is " . ((int)$o['up'] === 1 ? 'up' : 'down') . ' to ' . coin_money((int)$o['at_price']) . '</small></span>'
            . play_form($to, 'coins', "<button name='do' value='drop' class='ghost small'>Tear up</button>", ['order' => $o['id'], 'coin' => $id], '', $token) . '</li>';
    }
    echo '</ul>';
}
echo "<p class='quiet'>It is done at the price of the moment it gets there, which can be a little past what you asked. To buy, the money has to be in your pocket then. A slip is thrown out after " . MCC_COIN_ORDER_DAYS . ' days.</p></section>';

echo "<section class='cx-wallet'><h4>Your own wallet</h4>";
if ($wallet === null) {
    $cost = coin_wallet_price($level);
    echo "<div class='box shut'>" . ui_icon('vault', 40) . '</div><p>Coins on the exchange are in the open. They count in your net worth, the five biggest accounts are on the wall, a court or the loan shark can sell them, and now and then somebody breaks in and helps himself.</p><p>In your own wallet nobody can see them or touch them. It opens with four words that you are told once.</p>'
        . play_form($to, 'coins', "<button name='do' value='wallet'" . ($cash < $cost ? ' disabled' : '') . '>Buy a wallet, ' . money_formatter($cost) . '</button>', ['coin' => $id], '', $token);
} else {
    $in = array_filter($list, fn (array $c): bool => $c['cold'] > 0);
    echo "<ul class='slip'>";
    foreach ($in as $c) {
        echo '<li><span>' . coin_face($c['symbol'], 24) . ' ' . coin_many($c['cold']) . " {$c['symbol']}</span><b>" . money_formatter(coin_worth($c['cold'], $c['price'])) . '</b></li>';
    }
    foreach ($moves as $m) {
        $sym = $byid[(int)$m['coin']]['symbol'] ?? '';
        echo '<li><span>' . coin_many((int)$m['qty']) . " {$sym}<small>" . ($m['dest'] === 'cold' ? 'on its way in' : 'on its way to the exchange') . '</small></span><b>' . clock_left((int)$m['lands'] - time(), $go) . '</b></li>';
    }
    echo ($in || $moves ? '' : "<li><span>Empty. Nobody would know.</span></li>") . '</ul>';
    if ($sel['qty'] > 0) {
        echo play_form($to, 'coins', "<label for='cx-hide'>Hide some {$sel['symbol']}</label><div class='pair'><input type='text' inputmode='numeric' autocomplete='off' name='sum' id='cx-hide' value='{$worth}' aria-describedby='cx-hide-n' /><button name='do' value='hide'{$off}>Hide it</button></div><p class='quiet' id='cx-hide-n'>In dollars. " . MCC_COIN_COLD_FEE / 10 . '% of the coins, and ' . intdiv(MCC_COIN_ROAD, 60) . ' minutes.</p>', ['coin' => $id], '', $token);
    }
    if ($sel['cold'] > 0 && $wallet['wait'] <= time()) {
        echo play_form($to, 'coins', "<label for='cx-words'>Bring {$sel['symbol']} back to the exchange</label><input type='text' autocomplete='off' autocapitalize='none' spellcheck='false' name='words' id='cx-words' maxlength='80' placeholder='Your four words' /><div class='pair'><input type='text' inputmode='numeric' autocomplete='off' name='sum' aria-label='How much, in dollars' value='" . coin_worth($sel['cold'], $price)
            . "' /><button name='do' value='show' class='ghost'>Bring it</button></div><label class='tick'><input type='checkbox' name='whole' value='1' checked /> All of it</label>", ['coin' => $id], '', $token);
    } elseif ($wallet['wait'] > time()) {
        echo "<p class='quiet'>Too many wrong words. It will listen again in " . clock_left($wallet['wait'] - time(), $go) . '.</p>';
    }
    if ($wallet['smith'] > 0) {
        echo $wallet['smith'] <= time() ? play_form($to, 'coins', "<p>The locksmith is done. He has kept " . MCC_COIN_SMITH_CUT / 10 . "%, as agreed.</p><button name='do' value='words'>Get the new words</button>", ['coin' => $id], '', $token)
            : "<p class='quiet'>The locksmith has it for another " . time_left($wallet['smith'] - time()) . '. If the words turn up, use them.</p>';
    } elseif ($in) {
        echo "<details class='lost'><summary>I have lost the words</summary><p>A locksmith can open it in " . MCC_COIN_SMITH_DAYS . ' days. He keeps ' . MCC_COIN_SMITH_CUT / 10 . '% of what is inside, and you get four new words.</p>' . play_form($to, 'coins', "<button name='do' value='smith' class='ghost'>Send for him</button>", ['coin' => $id], '', $token) . '</details>';
    }
}
echo "</section><section class='cx-paper'><h4>In the paper</h4>";
if ($news) {
    echo '<ol>';
    foreach ($news as $n) {
        echo '<li><p>' . e($n['text']) . '</p><small>' . date('D H:i', (int)$n['at']) . ((int)$n['was'] > 0 && (int)$n['now'] > 0 ? ', ' . coin_money((int)$n['was']) . ' to ' . coin_money((int)$n['now']) . ' ' . coin_moved((int)$n['was'], (int)$n['now']) : '') . '</small></li>';
    }
    echo "</ol><p class='quiet'>They print it after the price has moved, and know no more than you do about the next move. Nobody does.</p>";
} else {
    echo "<p class='quiet'>Nothing worth printing about {$sel['symbol']} yet.</p>";
}
echo "</section><section class='cx-wall'><h4>The biggest accounts</h4>";
$top = json_decode((string)$house['biggest'], true) ?: [];
if ($top) {
    $names = array_column($db->all('SELECT `userid`, `username` FROM `users` WHERE `userid` IN (' . implode(', ', array_fill(0, count($top), '?')) . ')', array_column($top, 0)), 'username', 'userid');
    echo '<ol>';
    foreach ($top as [$who, $n]) {
        echo isset($names[$who]) ? '<li' . ($who === $userid ? " class='me'" : '') . '>' . art_face_img($who, 36) . "<a href='viewuser.php?u={$who}'>" . e((string)$names[$who]) . '</a><b>' . money_formatter($n) . '</b></li>' : '';
    }
    echo "</ol><p class='quiet'>The exchange puts this up itself, and is proud of it. It only knows about coins that are kept there.</p>";
} else {
    echo "<p class='quiet'>Nobody has a thousand dollars here. Or nobody has it where it can be seen.</p>";
}
echo '</section></div>';
$h->endpage();
