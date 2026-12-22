<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

global $ir, $userid, $h, $set;
require_once('globals.php');
echo "<h3>Donate</h3>
<p class='lede'>" . e($set['game_name']) . " runs on players chipping in. The game is all here without it.</p>";
if (!paypal_ready())
{
    echo "<p>Donations are closed at the moment.</p>";
    $h->endpage();
    exit;
}
echo "<div class='donate'><section><h4>Every pack</h4>
<p>Gives donator days. While they last your name is red with a cross beside it, you can keep friend and black lists, and energy refills by 17% every five minutes instead of 8%.</p>
<p>" . ($ir['donatordays'] > 0 ? 'You have <b>' . number_format($ir['donatordays']) . '</b> donator days left. New ones are added on.' : 'You have none at the moment.') . "</p>
<p><a href='willpotion.php'>Will potions</a> are sold separately.</p></section>
<ul class='packs'>";
foreach (MCC_PAYPAL_PACKS['DP'] as $n => $p)
{
    $gives = array_filter([
        $p['money'] ? money_formatter($p['money']) : '',
        $p['crystals'] ? "{$p['crystals']} crystals" : '',
        $p['iq'] ? "{$p['iq']} IQ" : '',
        "{$p['days']} donator days",
    ]);
    echo "<li><b class='price'>\${$p['price']}</b><span>" . implode('<br />', $gives) . '</span>' . paypal_button('DP', $n, $userid, 'Pay with PayPal') . '</li>';
}
echo "</ul></div>
<p class='quiet'>PayPal takes the payment; the pack arrives a few minutes later. If it does not, tell the staff.</p>";
$h->endpage();
