<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

global $db, $userid, $h, $set;
require_once('globals.php');
$potion = $db->row('SELECT `itmid`, `itmname` FROM `items` WHERE `itmid` = ?', [(int) ($set['willp_item'] ?? 0)]);
echo "<h3>Will potions</h3>
<p class='lede'>One potion fills your will to the top. Use it from your <a href='inventory.php'>inventory</a> whenever you like.</p>";
if (!paypal_ready() || $potion === null)
{
    echo '<p>None for sale at the moment.</p>';
    $h->endpage();
    exit;
}
echo "<ul class='packs'>";
foreach (MCC_PAYPAL_PACKS['WP'] as $n => $p)
{
    echo "<li><b class='price'>\${$p['price']}</b><span>{$p['potions']} &times; " . e($potion['itmname']) . '</span>' . paypal_button('WP', $n, $userid, 'Pay with PayPal') . '</li>';
}
echo "</ul>
<p class='quiet'>PayPal takes the payment; the potions arrive a few minutes later. Will also comes back by itself, 10 points every five minutes.</p>";
$h->endpage();
