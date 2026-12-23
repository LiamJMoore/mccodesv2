<?php
// Grew out of MCCodes v2 by Dabomstew & ColdBlooded, used under the MIT licence (see LICENSE).
declare(strict_types=1);
/**
 * The City Bank: what is on you and can be taken, what is in the vault and cannot, and the counter between them.
 * The work is in engine/mods/Bank.php and engine/Economy.php.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$b = MCC_BANKS['bankmoney'];
$said = bank_act((int)$userid, 'bankmoney');
$me = my_money((int)$userid);
$cash = $me['money'];
$safe = $me['bankmoney'];

if ($safe < 0) {
    echo "<h3>Bank</h3>{$said}<div class='bank-front'>" . bank_vault(0) . "</div><div class='bank-join'><div><h4>Open a bank account today</h4><p>Whatever is in your pocket can be taken off you in an alley. Whatever is in here cannot.</p>
<ul class='terms'><li><b>" . money_formatter($b['open']) . '</b> to open, once</li><li><b>' . $b['in'] / 10 . '%</b> to put money in, never more than ' . money_formatter($b['in_cap']) . "</li><li><b>Nothing</b> to take it out</li><li><b>{$b['year']}%</b> a year, added a little every night</li></ul></div><div class='bank-sign'>"
        . play_form('bank.php?action=buy', 'bank_buy', "<button class='big'" . ($cash < $b['open'] ? ' disabled' : '') . '>Open it for ' . money_formatter($b['open']) . '</button>')
        . ($cash < $b['open'] ? "<p class='quiet'>You have " . money_formatter($cash) . ". You are " . money_formatter($b['open'] - $cash) . ' short.</p>' : '') . '</div></div>';
    $h->endpage();
    exit;
}
$night = bank_interest('bankmoney', $safe);
$share = $cash + $safe > 0 ? (int)round($cash * 100 / ($cash + $safe)) : 0;
echo "<h3>Bank</h3>" . ($said !== '' ? $said : echoes('bank', (int)$userid)) . "<div class='halves' style='--on:" . max(40, min(60, $share ?: 40)) . "fr;--in:" . (100 - max(40, min(60, $share ?: 40))) . "fr'>
<section class='half street'>" . bank_street() . "<div class='half-n'><h4>On you</h4><b>" . money_formatter($cash) . '</b><p>' . ($cash < 1 ? 'Nothing to take. That is one way to be safe.' : 'A mugger can walk off with ' . money_formatter((int)max(1, floor($cash * MCC_BANK_MUG_PERCENT / 100))) . ' of it, each time.') . "</p></div></section>
<section class='half vault'>" . bank_vault($safe) . "<div class='half-n'><h4>In the vault</h4><b>" . money_formatter($safe) . '</b><p>' . ($safe < 1 ? 'An empty shelf with your name on it.' : 'No mugger can touch this.') . "</p></div></section>
</div><div class='counters'><div class='counter in'>" . play_form('bank.php?action=deposit', 'bank_deposit',
        amount_field('deposit', $cash, 'Put in', ['Half' => intdiv($cash, 2), 'All of it' => $cash]) . amount_sum('The fee is {fee}. {net} reaches the vault.', $cash, ['fee' => $b['in'], 'cap' => $b['in_cap']]) . '<button' . ($cash < 1 ? ' disabled' : '') . '>Deposit</button>')
    . "<p class='quiet'>" . $b['in'] / 10 . '% to put money in, and never more than ' . money_formatter($b['in_cap']) . '. ' . ($cash >= $b['in_cap'] * 1000 / $b['in'] ? 'You have enough on you to reach that: put it all in at once, and the rest goes in for nothing' : 'The fee stops growing at ' . money_formatter((int)($b['in_cap'] * 1000 / $b['in'])) . ', so one big deposit costs less than several small ones') . '.</p></div>
<div class=\'counter out\'>' . play_form('bank.php?action=withdraw', 'bank_withdraw',
        amount_field('withdraw', $safe, 'Take out', ['Half' => intdiv($safe, 2), 'All of it' => $safe]) . amount_sum('No fee. {net} in your pocket.', $safe) . "<button class='ghost'" . ($safe < 1 ? ' disabled' : '') . '>Withdraw</button>')
    . "<p class='quiet'>Taking money out is free.</p></div></div>";

echo "<div class='bank-low'><section><h4>At this counter</h4>" . bank_slip((int)$userid, 'bankmoney') . "<p><a href='ledger.php?w=bankmoney'>The full statement</a></p></section><section><h4>Tonight</h4><p class='tonight'><b>" . ($night > 0 ? '+' . money_formatter($night) : '$0') . "</b><span>interest, in " . clock_left((int)strtotime('tomorrow') - time(), false) . '</span></p><p class=\'quiet\'>'
    . "{$b['year']}% a year" . ($night < 1 ? ', which rounds to nothing on a balance this size' : '') . ". You bank here for the walls, not the interest.</p>";
echo bank_leaving($safe);
$inv = invest_of((int)$userid);
$loan = loan_of((int)$userid);
echo "<h4>Elsewhere</h4><ul class='slip'><li><span><a href='invest.php'>Investment Bank</a><small>" . ($inv === null ? 'Locked away, for proper interest' : ($inv['ready'] ? 'Ready to collect' : time_left($inv['matures'] - time()) . ' to go')) . '</small></span><b>' . ($inv === null ? 'Nothing in' : money_formatter($inv['amount'])) . "</b></li>
<li><span><a href='cyberbank.php'>Cyber Bank</a><small>For very large sums</small></span><b>" . ($me['cybermoney'] < 0 ? 'No account' : money_formatter($me['cybermoney'])) . '</b></li>'
    . ($loan !== null ? "<li><span><a href='loanshark.php'>The loan shark</a><small>His men can get at your pocket and this account</small></span><b class='amt-out'>&minus;" . money_formatter($loan['owed']) . '</b></li>' : '') . '</ul></section></div>' . bank_month((int)$userid, 'bankmoney', $safe);
$h->endpage();
