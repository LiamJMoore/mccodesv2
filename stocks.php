<?php
declare(strict_types=1);
/**
 * The stock market: the board, and the company you are looking at. ?s=<company>&d=<days>.
 * Prices and trades are in engine/mods/Stocks.php; the chart and the paper are in engine/mods/StockFloor.php.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
stocks_tick();
$said = '';
$open = in_int('s', 0, $_GET);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_choice('do', ['buy', 'sell'], '', $_POST);
    $open = in_int('stock', $open, $_POST);
    if (!verify_csrf_code('stocks', in_str('verf', 64, '', $_POST)) || $do === '') {
        $said = play_expired();
    } else {
        $r = $do === 'buy' ? stock_buy($userid, $open, in_int('shares', 0, $_POST), (int)$ir['level']) : stock_sell($userid, $open, in_int('shares', 0, $_POST));
        if (is_string($r)) {
            $said = play_outcome('lose', 'No trade', e($r));
        } elseif ($do === 'buy') {
            $said = play_outcome('info', 'The slip comes back stamped', '<b>Bought</b> ' . number_format($r['shares']) . ' at ' . money_formatter($r['price']) . '. The broker kept ' . money_formatter($r['fee']) . '.', ['money' => -$r['paid']]);
        } else {
            $said = play_outcome($r['profit'] >= 0 ? 'win' : 'lose', $r['profit'] >= 0 ? 'Up ' . money_formatter($r['profit']) . ' on the deal' : 'Down ' . money_formatter(-$r['profit']) . ' on the deal',
                '<b>Sold</b> ' . number_format($r['shares']) . ' at ' . money_formatter($r['price']) . '. The broker kept ' . money_formatter($r['fee']) . '.', ['money' => $r['got']]);
        }
    }
}
$days = in_int('d', 1, $_GET);
$days = isset(MCC_STOCK_RANGES[$days]) ? $days : 1;
$cash = my_money((int)$userid)['money'];
$list = stocks_list($userid);
$hist = stocks_history(24);
$cap = stock_cap((int)$ir['level']);
$worth = 0;
$paid = 0;
$sel = null;
foreach ($list as $s) {
    $worth += (int)$s['shares'] * (int)$s['price'];
    $paid += (int)$s['cost'];
    $sel = (int)$s['id'] === $open ? $s : $sel;
}
if ($sel === null) {                                    // nothing chosen: the largest holding, or the first on the board
    foreach ($list as $s) {
        $sel = $sel === null || (int)$s['shares'] * (int)$s['price'] > (int)$sel['shares'] * (int)$sel['price'] ? $s : $sel;
    }
}
$next = MCC_STOCK_TICK - time() % MCC_STOCK_TICK;
echo "<h3>Stock Market</h3>{$said}<div class='floor-top'><div><b>" . money_formatter($worth) . '</b><span>in shares' . ($paid > 0 ? ', ' . ($worth >= $paid ? 'up ' : 'down ') . money_formatter(abs($worth - $paid)) . ' on what you paid' : '') . "</span></div><div><b>" . clock_left($next) . '</b><span>until prices move</span></div></div>';
if ($sel === null) {
    echo "<p class='quiet'>The board is empty. No company is listed.</p>";
    $h->endpage();
    exit;
}
$id = (int)$sel['id'];
$price = (int)$sel['price'];
$held = (int)$sel['shares'];
$avg = $held > 0 ? (int)$sel['cost'] / $held : 0.0;
$prices = stock_prices($id, 7);
$news = stock_news($sel, $prices);
$shown = $days === 7 ? $prices : array_values(array_filter($prices, fn (array $p): bool => $p[0] >= time() - $days * 86400));
$ranges = '';
foreach (MCC_STOCK_RANGES as $d => $word) {
    $ranges .= "<a href='stocks.php?s={$id}&amp;d={$d}' data-floor" . ($d === $days ? " aria-current='true'" : '') . ">{$word}</a>";
}
$each = $price + stock_fee($price * 100) / 100;
$can = max(0, min($cap - $held, (int)floor($cash / max(1, $each))));
while ($can > 0 && $can * $price + stock_fee($can * $price) > $cash) {
    $can--;
}
echo "<div class='floor'><section class='company'><header><div><h4>" . e($sel['name']) . '</h4><p>' . (MCC_STOCK_STORIES[$sel['symbol']][0] ?? '') . "</p></div><div class='price'><b>" . money_formatter($price) . '</b>' . stock_moved((float)$sel['prev'], $price) . "<small>last move</small></div></header>
<nav class='ranges' aria-label='How far back'>{$ranges}</nav>" . stock_chart($sel, $shown, $avg, $news, $days);
echo "<div class='deal'>" . play_form("stocks.php?s={$id}&d={$days}", 'stocks', amount_field('shares', $held > 0 ? $held : min(10, max(1, $can)), 'Shares of ' . e($sel['symbol']), ['Most you can buy' => $can, 'All you hold' => $held], '')
    . amount_sum('{sum} at this price, and {fee} to the broker.', $held > 0 ? $held : min(10, max(1, $can)), ['each' => $price, 'fee' => MCC_STOCK_FEE_PERMILLE]) . "<div class='deal-go'><button name='do' value='buy'" . ($can < 1 ? ' disabled' : '') . ">Buy</button><button name='do' value='sell' class='ghost'" . ($held < 1 ? ' disabled' : '') . '>Sell</button></div>', ['stock' => $id])
    . "<dl class='mine'>" . ($held > 0 ? '<div><dt>You hold</dt><dd>' . number_format($held) . ' of ' . number_format($cap) . '</dd></div><div><dt>Worth</dt><dd>' . money_formatter($held * $price) . '</dd></div><div><dt>You paid</dt><dd>' . money_formatter((int)$sel['cost']) . '</dd></div><div><dt>If you sold now</dt><dd>'
        . (($net = $held * $price - stock_fee($held * $price) - (int)$sel['cost']) >= 0 ? "<span class='up'>&#9650; " . money_formatter($net) . '</span>' : "<span class='down'>&#9660; " . money_formatter(-$net) . '</span>') . '</dd></div>'
        : '<div><dt>You hold</dt><dd>None</dd></div><div><dt>Most at your level</dt><dd>' . number_format($cap) . '</dd></div><div><dt>In your pocket</dt><dd>' . money_formatter($cash) . '</dd></div>') . '</dl></div>';
echo "<div class='paper'><h4>In the paper</h4>";
if (!$news) {
    echo "<p class='quiet'>Nothing worth printing yet. The paper only writes about a price after it has moved.</p>";
} else {
    echo '<ol>';
    foreach ($news as $i => $n) {
        echo "<li><b class='num'>" . ($i + 1) . "</b><p>{$n['text']}<small>" . date('D H:i', $n['at']) . ', ' . money_formatter($n['from']) . ' to ' . money_formatter($n['to']) . ' ' . stock_moved($n['from'], $n['to']) . '</small></p></li>';
    }
    echo "</ol><p class='quiet'>They print the reason after the price has moved. They know no more than you do about the next one.</p>";
}
echo "</div></section><nav class='board' aria-label='Companies'>";
foreach ($list as $s) {
    $day = $hist[(int)$s['id']] ?? [];
    $was = (float)($day[0] ?? $s['prev']);
    echo "<a href='stocks.php?s={$s['id']}&amp;d={$days}' data-floor" . ((int)$s['id'] === $id ? " aria-current='true'" : '') . '><span><b>' . e($s['symbol']) . '</b><small>' . ((int)$s['shares'] > 0 ? 'You hold ' . number_format((int)$s['shares']) : e($s['name'])) . '</small></span>'
        . str_replace('<svg ', "<svg preserveAspectRatio='none' ", stock_spark($day, (int)$s['price'] >= $was)) . '<span class=\'end\'><b>' . money_formatter((int)$s['price']) . '</b>' . stock_moved($was, (float)$s['price']) . '</span></a>';
}
echo "</nav></div><p class='quiet'>Prices move every " . intdiv(MCC_STOCK_TICK, 60) . ' minutes and tend to drift back towards what a company is really worth. Nobody can push them. Every trade costs ' . MCC_STOCK_FEE_PERMILLE / 10 . '%, both ways.</p>';
echo resident_strip('stocks');
$h->endpage();
