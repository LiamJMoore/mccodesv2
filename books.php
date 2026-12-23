<?php
declare(strict_types=1);
/**
 * LMCodes: the books. An account book lying open: what you are worth and how it got there across the top, what made it on the left hand
 * page and what cost it on the right. Below them, what it is made of, and the inside of the cover. The sums are in engine/mods/Worth.php.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$range = in_choice('r', array_keys(MCC_WORTH_RANGES), 'week', $_GET);
$b = worth_books((int)$userid, $range);
$total = $b['now']['sum'];
$base = $b['base'];
$first = count($b['days']) < 2;
$diff = $b['moves']['diff'];
$when = fn (int $at): string => date('Y-m-d', $at) === date('Y-m-d') ? 'today at ' . date('H:i', $at) : date('l j F', $at);
$from = $when((int)$base['at']);

$tabs = '';
foreach (MCC_WORTH_RANGES as $k => [$name]) {
    $tabs .= "<a href='books.php?r={$k}'" . ($k === $range ? " class='on' aria-current='true'" : '') . ">{$name}</a>";
}
echo "<div class='bk-head'><h3>The books</h3><p><a href='ledger.php'>Every line, one by one</a></p></div>
<nav class='bk-range' aria-label='How far back'>{$tabs}</nav>
<div class='book'><section class='head'><h4 class='h'>You are worth</h4><p class='worth'>" . ($total < 0 ? '&minus;' : '') . money_formatter(abs($total)) . "</p><p class='since'>" . worth_signed($diff) . " since {$from}</p>";
$short = $range === 'day' || (int)$b['points'][count($b['points']) - 1][0] - $b['points'][0][0] < 86400;
$date = fn (float|int $at): string => $short ? date('H:i', (int)$at) : date($range === 'week' ? 'D' : 'j M', (int)$at);
$full = fn (int $at): string => $short ? date('H:i', $at) : date('D j M', $at);
$all = array_column($b['points'], 1);
echo worth_chart([['points' => $b['points']]], ['x' => $date, 'read' => $full, 'dots' => count($all) < 10,
    'say' => 'What you were worth, from ' . money_formatter($all[0]) . " {$from} to " . money_formatter($total) . ' now. Lowest ' . money_formatter(min($all)) . ', highest ' . money_formatter(max($all)) . '.']);
echo $first && $range !== 'day' ? "<p class='note'>The first line was written {$from}. There is a new one each day you play, so this fills up by itself.</p>"
    : ($range === 'day' ? "<p class='note'>Sums are inked in as they came. What your shares, coins and property did since this morning is in the last step.</p>" : '');
$rows = [];
foreach (array_reverse($b['points']) as $i => [$at, $n]) {
    $was = $b['points'][count($b['points']) - 2 - $i][1] ?? null;
    $rows[] = [$i === 0 ? 'Now' : $full($at), money_formatter($n), $was === null ? '' : worth_signed($n - $was)];
}
echo worth_table('The same in figures', ['When', 'Worth', 'Change'], $rows);
$best = $b['marks']['best'] ?? null;
$inout = worth_inout($b['moves']);
echo "</section><section class='leaf left'>{$inout['in']}</section><section class='leaf right'>{$inout['out']}</section><section class='foot-of'><p class='tot'><span>All of it together, since {$from}</span><b>" . worth_signed($diff) . '</b></p>';
$rows = [];
foreach ($b['moves']['kinds'] as $k) {
    $rows[] = [e($k['name']), money_formatter($k['in']), money_formatter($k['out']), worth_signed($k['net'])];
}
echo ($rows ? worth_table('Every kind, with what went each way', ['Kind', 'To you', 'From you', 'Left you'], $rows) : '')
    . "<p class='note'>Money you put somewhere is still yours: a deposit, a share, a house or a loan is not counted as made or spent. Only what it earned, lost or was charged is.</p></section></div>";

echo "<section class='bk-shelf'><h3>What it is made of</h3>" . worth_shelf($b['now']);
$not = [];
$b['gold'] > 0 && $not[] = "<li><span><a href='cmarket.php'>Gold</a><small>It has no fixed price in money</small></span><b>" . number_format($b['gold']) . '</b></li>';
$b['now']['aside'] > 0 && $not[] = "<li><span><a href='crypto.php'>Coins in your own wallet</a><small>Out of everybody's sight, the clerk's too</small></span><b>" . money_formatter($b['now']['aside']) . '</b></li>';
$b['gang'] !== null && $not[] = "<li><span><a href='yourgang.php'>The vault of {$b['gang'][0]}</a><small>The gang's money, not yours</small></span><b>" . money_formatter($b['gang'][1]) . '</b></li>';
echo $not ? "<div class='beside'><h4>Beside the shelf, and not counted</h4><ul class='slip'>" . implode('', $not) . '</ul></div>' : '';
echo "<p class='quiet'>Things count for what you could have for them today. What is in your bag, your fittings and your horses are not in it.</p></section>
<section class='bk-cover'><h3>Inside the cover</h3>" . worth_stamps($b['marks'], $total)
    . ($best !== null ? "<p class='best'><span>Your best day</span><b>" . worth_date((int)$best['day'], 'l j F Y') . '</b><em>' . worth_signed((int)$best['amount']) . '</em></p>' : "<p class='note'>Your best day is written here once two days running are in the books.</p>")
    . "</section><p class='quiet'>Only you see this page. A line a day for " . MCC_WORTH_DAILY . ' days, then one a week. What came and went is known for the last ' . MCC_LEDGER_DAYS - 2 . ' days.</p>';
$h->endpage();
