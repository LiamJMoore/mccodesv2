<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 *
 * The Cyber Bank: dear to get into and dear to get out of, and out of everybody's reach. The page is the machine that keeps the
 * number, and a sheet of its paper. The work is in engine/mods/Bank.php and engine/Economy.php.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$b = MCC_BANKS['cybermoney'];
$said = bank_act((int)$userid, 'cybermoney');
$me = my_money((int)$userid);
$cash = $me['money'];
$kept = $me['cybermoney'];

echo "<h3>Cyber Bank</h3>{$said}<div class='machine'>" . bank_machine($kept) . '</div>';
if ($kept < 0) {
    echo "<div class='cy-join'><div><h4>A number on a machine nobody can find</h4><p>Muggers cannot reach it. Neither can the loan shark's men, who do know their way into the City Bank. You pay for that at both doors.</p></div><div>"
        . play_form('cyberbank.php?action=buy', 'cyberbank_buy', "<button class='big'" . ($cash < $b['open'] ? ' disabled' : '') . '>Open it for ' . money_formatter($b['open']) . '</button>')
        . ($cash < $b['open'] ? "<p class='quiet'>You have " . money_formatter($cash) . ' on you.</p>' : '') . '</div></div>';
} else {
    echo "<div class='cy-doors'><section>" . play_form('cyberbank.php?action=deposit', 'cyberbank_deposit', amount_field('deposit', $cash, 'Wire in', ['Half' => intdiv($cash, 2), 'All of it' => $cash])
            . amount_sum('They keep {fee}. {net} arrives.', $cash, ['fee' => $b['in'], 'cap' => $b['in_cap']]) . '<button' . ($cash < 1 ? ' disabled' : '') . '>Send it</button>') . '</section><section>'
        . play_form('cyberbank.php?action=withdraw', 'cyberbank_withdraw', amount_field('withdraw', $kept, 'Wire out', ['Half' => intdiv($kept, 2), 'All of it' => $kept])
            . amount_sum('They keep {fee}. {net} in your hand.', $kept, ['fee' => $b['out'], 'cap' => $b['out_cap']]) . "<button class='ghost'" . ($kept < 1 ? ' disabled' : '') . '>Bring it back</button>') . '</section></div>';
}
echo "<div class='cy-low'><section class='printout'><h4>" . ($kept < 0 ? 'Terms' : 'Last wires') . '</h4>' . ($kept < 0 ? "<ul class='slip'><li><span>To open, once</span><b>" . money_formatter($b['open']) . '</b></li><li><span>Going in</span><b>' . $b['in'] / 10 . '%, ' . money_formatter($b['in_cap']) . ' at most</b></li><li><span>Coming out</span><b>'
        . $b['out'] / 10 . '%, ' . money_formatter($b['out_cap']) . " at most</b></li><li><span>Interest</span><b>{$b['year']}% a year, added nightly</b></li></ul>" : bank_slip((int)$userid, 'cybermoney')) . '</section><section><h4>Is it worth it?</h4>'
    . "<p>At {$b['year']}% a year, this is how long the interest takes to pay back the two fees.</p><table class='table worth'><tr><th>You send</th><th>In and out costs</th><th>Even after</th></tr>";
foreach ([1000000, 10000000, 50000000, 250000000] as $n) {
    $in = bank_fee('cybermoney', 'in', $n);
    $out = bank_fee('cybermoney', 'out', $n - $in);
    $years = log($n / ($n - $in - $out)) / log(1 + $b['year'] / 100);
    echo '<tr><td>' . money_formatter($n) . '</td><td>' . money_formatter($in + $out) . '</td><td>' . ($years < 1 ? round($years * 12) . ' months' : round($years, 1) . ' years') . '</td></tr>';
}
echo "</table><p class='quiet'>The fees stop growing at " . money_formatter($b['in_cap']) . ' and ' . money_formatter($b['out_cap']) . ', so it suits large sums sent once. For anything smaller the <a href=\'bank.php\'>City Bank</a> is cheaper'
    . ($kept > 0 ? '.</p><p>Tonight it adds <b>' . money_formatter(bank_interest('cybermoney', $kept)) . '</b>.</p>' : '.</p>') . '</section></div>';
$h->endpage();
