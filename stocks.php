<?php
declare(strict_types=1);
/**
 * The stock market. ?s=<company>&d=<days> is the floor: one company, and the board. ?v=own is what the player holds, ?v=sheet the day in figures.
 * Prices and trades are in engine/mods/Stocks.php, dividends, orders and big holdings in Shares.php, the chart and the paper in StockFloor.php.
 */
global $db, $ir, $userid, $h, $set;
require_once('globals.php');                             // prices have been moved by now, if they were due (engine/boot.php)
$said = '';
$open = in_int('s', 0, $_GET);
$level = (int)$ir['level'];
$view = in_choice('v', ['own', 'sheet'], '', $_GET);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_choice('do', ['buy', 'sell', 'spend', 'order', 'drop', 'collect'], '', $_POST);
    $open = in_int('stock', $open, $_POST);
    if (!verify_csrf_code('stocks', in_str('verf', 64, '', $_POST)) || $do === '') {
        $said = play_expired();
    } elseif ($do === 'collect') {
        $got = shares_collect($userid);
        $said = $got > 0 ? play_outcome('win', 'Dividends', 'The broker counts it out twice, because you are watching.', ['money' => $got]) : play_outcome('info', 'Nothing waiting', 'Dividends are paid once a week, company by company.');
    } elseif ($do === 'drop') {
        $said = shares_order_drop($userid, in_int('order', 0, $_POST)) ? play_outcome('info', 'Taken back', 'The broker tears the note up.') : play_outcome('info', 'It has gone', 'That note is not on the book any more.');
    } elseif ($do === 'order') {
        $why = shares_order($userid, $open, in_str('kind', 4, '', $_POST), in_int('many', 0, $_POST), in_int('at', 0, $_POST), in_str('purse', 9, 'money', $_POST), $level);
        $said = $why !== null ? play_outcome('lose', 'Not left', e($why)) : play_outcome('info', 'Left with the broker', 'It is looked at every time the board moves, for ' . MCC_SHARE_ORDER_DAYS . ' days. You will hear when something comes of it.');
    } else {
        $n = in_int('shares', 0, $_POST);
        if ($do === 'spend') {                          // as many as a sum will buy, fee and all
            $sum = in_int('sum', 0, $_POST);
            $at = (int)$db->value('SELECT `price` FROM `v3_stocks` WHERE `id` = ?', [$open], 0);
            $n = $at > 0 ? shares_for($sum, $at) : 0;
        }
        $r = $do === 'sell' ? stock_sell($userid, $open, $n) : ($do === 'spend' && $n < 1 ? 'That does not buy one share.' : stock_buy($userid, $open, $n, $level));
        if (is_string($r)) {
            $said = play_outcome('lose', 'No trade', e($r));
        } elseif ($do !== 'sell') {
            $said = play_outcome('info', 'The slip comes back stamped', '<b>Bought</b> ' . number_format($r['shares']) . ' at ' . money_formatter($r['price']) . '. The broker kept ' . money_formatter($r['fee']) . '.', ['money' => -$r['paid']]);
        } else {
            $said = play_outcome($r['profit'] >= 0 ? 'win' : 'lose', $r['profit'] >= 0 ? 'Up ' . money_formatter($r['profit']) . ' on the deal' : 'Down ' . money_formatter(-$r['profit']) . ' on the deal',
                '<b>Sold</b> ' . number_format($r['shares']) . ' at ' . money_formatter($r['price']) . '. The broker kept ' . money_formatter($r['fee']) . '.', ['money' => $r['got']]);
        }
    }
}
$days = in_int('d', 1, $_GET);
$days = isset(MCC_STOCK_RANGES[$days]) ? $days : 1;
$purse = my_money((int)$userid);
$cash = $purse['money'];
$list = stocks_list($userid);
$token = request_csrf_code('stocks');
$cap = stock_cap($level);
$worth = $paid = $due = $day = 0;
$sel = null;
foreach ($list as $s) {
    $worth += (int)$s['shares'] * (int)$s['price'];
    $day += (int)$s['shares'] * ((int)$s['price'] - (int)$s['open']);
    $paid += (int)$s['cost'];
    $due += (int)$s['due'];
    $sel = (int)$s['id'] === $open ? $s : $sel;
}
if ($sel === null) {                                    // nothing chosen: the largest holding, or the first on the board
    foreach ($list as $s) {
        $sel = $sel === null || (int)$s['shares'] * (int)$s['price'] > (int)$sel['shares'] * (int)$sel['price'] ? $s : $sel;
    }
}
$st = share_state($set['engine_share_state'] ?? null);
$week = stock_prices(0, 7);                             // the index, move by move
$today = array_values(array_filter($week, fn (array $p): bool => $p[0] >= time() - 86400));
$next = MCC_STOCK_TICK - time() % MCC_STOCK_TICK;
$signed = fn (int $n): string => $n === 0 ? "<span class='flat'>no change</span>" : ($n > 0 ? "<span class='up'>&#9650; " . money_formatter($n) . '</span>' : "<span class='down'>&#9660; " . money_formatter(-$n) . '</span>');
echo "<h3>Stock Market</h3>{$said}<div class='floor-top'><div class='ix'><div><span>The board, all twenty</span><b>" . number_format((int)$st['index']) . '</b>' . stock_moved((float)($today[0][1] ?? $st['index']), (float)$st['index']) . " in a day</div>"
    . stock_spark(array_column($today, 1), $st['index'] >= ($today[0][1] ?? 0)) . '<p>' . share_mood($st) . "</p></div>
<div><span>Your shares</span><b>" . money_formatter($worth) . '</b>' . ($worth > 0 ? $signed($day) . ' today' : '') . "</div>
<div><span>Dividends waiting</span><b>" . money_formatter($due) . '</b>' . ($due > 0 ? play_form('stocks.php' . ($view !== '' ? "?v={$view}" : "?s={$open}&d={$days}"), 'stocks', "<button name='do' value='collect'>Collect</button>", [], 'due', $token) : 'Paid once a week by each company') . "</div>
<div><span>Prices move in</span><b>" . clock_left($next) . '</b>Day and night</div></div>';
if ($sel === null) {
    echo "<p class='quiet'>The board is empty. No company is listed.</p>";
    $h->endpage();
    exit;
}
$id = (int)$sel['id'];
echo "<nav class='tabs' aria-label='Stock market'>";
foreach (['' => ['The floor', "s={$id}"], 'own' => ['Your shares', 'v=own'], 'sheet' => ['The day in figures', 'v=sheet']] as $k => [$word, $to]) {
    echo "<a href='stocks.php?{$to}'" . ($k === $view ? " class='on' aria-current='page'" : '') . ">{$word}</a>";
}
echo '</nav>';
$orders = shares_orders($userid);
if ($view !== '') {
    echo $view === 'own' ? shares_view_own($list, $orders, $level, $token) : shares_view_sheet($list, $st, $week);
    $h->endpage();
    exit;
}
$hist = stocks_history(24);
$price = (int)$sel['price'];
$held = (int)$sel['shares'];
$avg = $held > 0 ? (int)$sel['cost'] / $held : 0.0;
$recent = stock_prices($id, 7);
$shown = $days === 7 ? $recent : ($days > 7 ? stock_prices($id, $days) : array_values(array_filter($recent, fn (array $p): bool => $p[0] >= time() - $days * 86400)));
$from = $shown[0][0] ?? 0;
$told = share_stories(shares_news($id));
$news = array_merge(stock_news($sel, $recent), $told);
usort($news, fn (array $a, array $b): int => $b['at'] <=> $a['at']);
$news = array_slice($news, 0, 8);
$ranges = '';
foreach (MCC_STOCK_RANGES as $d => $word) {
    $ranges .= "<a href='stocks.php?s={$id}&amp;d={$d}' data-floor" . ($d === $days ? " aria-current='true'" : '') . ">{$word}</a>";
}
$can = max(0, min($cap - $held, shares_for($cash, $price)));
$began = (float)($shown[0][1] ?? $sel['open']);
echo "<div class='floor'><section class='company'><header><div><h4>" . e($sel['name']) . '</h4><p>' . (MCC_STOCK_STORIES[$sel['symbol']][0] ?? '') . "</p></div><div class='price'><b>" . money_formatter($price) . '</b>' . stock_moved($began, $price) . '<small>' . strtolower(MCC_STOCK_RANGES[$days]) . "</small></div></header>
<nav class='ranges' aria-label='How far back'>{$ranges}</nav>" . stock_chart($sel, $shown, $avg, $news, $days, $days > 7 ? stock_prices(0, $days) : array_values(array_filter($week, fn (array $p): bool => $p[0] >= $from)))
    . "<p class='keys'><i class='k1'></i>" . e($sel['symbol']) . " <i class='k2'></i>The whole board <i class='k3'></i>Shares traded</p>
<dl class='facts'><div><dt>Opened today</dt><dd>" . money_formatter((int)$sel['open']) . '</dd></div><div><dt>Today&rsquo;s range</dt><dd>' . ($sel['low'] !== null ? money_formatter((int)$sel['low']) . ' to ' . money_formatter((int)$sel['high']) : 'None yet') . '</dd></div><div><dt>Pays</dt><dd>' . (int)$sel['yield'] / 100 . '% a week</dd></div><div><dt>Next dividend</dt><dd>'
    . date('D j M', share_next('share_pays', $id, time())) . '</dd></div><div><dt>Reads its figures</dt><dd>' . date('D j M', share_next('share_reports', $id, time())) . '</dd></div><div><dt>Trade</dt><dd>' . (MCC_SHARE_TRADES[$sel['trade']] ?? 'Its own') . '</dd></div></dl>';
$first = $held > 0 ? $held : min(10, max(1, $can));
echo "<div class='deal'><div>" . play_form("stocks.php?s={$id}&d={$days}", 'stocks', amount_field('shares', $first, 'Shares of ' . e($sel['symbol']), ['Most you can buy' => $can, 'Half that' => intdiv($can, 2), 'All you hold' => $held], '')
    . amount_sum('{sum} at this price, and {fee} to the broker.', $first, ['each' => $price, 'fee' => MCC_STOCK_FEE_PERMILLE]) . "<div class='deal-go'><button name='do' value='buy'" . ($can < 1 ? ' disabled' : '') . ">Buy</button><button name='do' value='sell' class='ghost'" . ($held < 1 ? ' disabled' : '') . '>Sell</button></div>', ['stock' => $id], '', $token)
    . "<details class='more'><summary>Buy for a sum</summary>" . play_form("stocks.php?s={$id}&d={$days}", 'stocks', amount_field('sum', min($cash, 1000), 'Spend', ['A quarter of your cash' => intdiv($cash, 4), 'Half' => intdiv($cash, 2), 'All of it' => $cash])
    . "<div class='deal-go'><button name='do' value='spend'" . ($can < 1 ? ' disabled' : '') . '>Buy what it buys</button></div>', ['stock' => $id], '', $token) . '</details>'
    . "<details class='more'><summary>Leave an order</summary>" . play_form("stocks.php?s={$id}&d={$days}", 'stocks', "<label>What<select name='kind'>" . implode('', array_map(fn (string $k): string => "<option value='{$k}'>" . MCC_SHARE_ORDERS[$k][0] . '</option>', array_keys(MCC_SHARE_ORDERS)))
    . "</select></label><label>Price<input type='text' inputmode='numeric' name='at' value='" . (int)round($price * .95) . "' /></label><label>Shares<input type='text' inputmode='numeric' name='many' value='{$first}' /></label><label>Pay from<select name='purse'><option value='money'>Your pocket</option>" . ($purse['bankmoney'] >= 0 ? "<option value='bankmoney'>The bank</option>" : '')
    . "</select></label><p class='quiet'>Carried out at the price of the moment, once it gets there. No money is put by.</p><div class='deal-go'><button name='do' value='order'>Leave it</button></div>", ['stock' => $id], 'note', $token) . '</details>' . shares_view_orders(array_filter($orders, fn (array $o): bool => (int)$o['stock'] === $id), $token, "stocks.php?s={$id}&d={$days}") . '</div>'
    . "<dl class='mine'>" . ($held > 0 ? '<div><dt>You hold</dt><dd>' . number_format($held) . ' of ' . number_format($cap) . '</dd></div><div><dt>Worth</dt><dd>' . money_formatter($held * $price) . '</dd></div><div><dt>You paid</dt><dd>' . money_formatter((int)$sel['cost']) . '</dd></div><div><dt>Each, on average</dt><dd>$' . number_format($avg, 2) . '</dd></div><div><dt>If you sold now</dt><dd>'
        . $signed($held * $price - stock_fee($held * $price) - (int)$sel['cost']) . '</dd></div>'
        : '<div><dt>You hold</dt><dd>None</dd></div><div><dt>Most at your level</dt><dd>' . number_format($cap) . '</dd></div><div><dt>In your pocket</dt><dd>' . money_formatter($cash) . '</dd></div>') . '</dl></div>' . shares_view_perk($sel, $list, $level);
echo "<div class='paper'><h4>In the paper</h4>";
if (!$news) {
    echo "<p class='quiet'>Nothing worth printing yet. The paper only writes about a price after it has moved.</p>";
} else {
    echo '<ol>';
    foreach ($news as $i => $n) {
        echo "<li><b class='num'>" . ($i + 1) . "</b><p>{$n['text']}<small>" . date($n['at'] < time() - 6 * 86400 ? 'j M' : 'D H:i', $n['at']) . ', ' . money_formatter($n['from']) . ' to ' . money_formatter($n['to']) . ' ' . stock_moved($n['from'], $n['to']) . '</small></p></li>';
    }
    echo "</ol><p class='quiet'>They print the reason after the price has moved. They know no more than you do about the next one.</p>";
}
echo "</div></section><nav class='board' aria-label='Companies'>";
foreach (['' => null] + MCC_SHARE_TRADES as $trade => $word) {                 // what you hold first, then trade by trade
    $some = array_filter($list, fn (array $s): bool => $trade === '' ? (int)$s['shares'] > 0 : ((int)$s['shares'] === 0 && ($s['trade'] === $trade || ($trade === 'body' && !isset(MCC_SHARE_TRADES[$s['trade']])))));
    echo $some ? '<h5>' . ($word ?? 'You hold') . '</h5>' : '';
    foreach ($some as $s) {
        echo "<a href='stocks.php?s={$s['id']}&amp;d={$days}' data-floor" . ((int)$s['id'] === $id ? " aria-current='true'" : '') . '><span><b>' . e($s['symbol']) . '</b><small>' . ((int)$s['shares'] > 0 ? number_format((int)$s['shares']) . ' shares' : e($s['name'])) . '</small></span>'
            . str_replace('<svg ', "<svg preserveAspectRatio='none' ", stock_spark($hist[(int)$s['id']] ?? [], (int)$s['price'] >= (int)$s['open'])) . '<span class=\'end\'><b>' . money_formatter((int)$s['price']) . '</b>' . stock_moved((float)$s['open'], (float)$s['price']) . '</span></a>';
    }
}
echo "</nav></div><p class='quiet'>Prices move every " . intdiv(MCC_STOCK_TICK, 60) . ' minutes by themselves. Nobody can push them, and what one did yesterday says nothing about tomorrow. Every trade costs ' . MCC_STOCK_FEE_PERMILLE / 10 . '%, both ways.</p>';
echo resident_strip('stocks');
$h->endpage();
