<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

// Buying and the pages themselves are in engine/mods/Shops.php.
global $ir, $h;
require_once('globals.php');
$shop = in_int('shop', 0, $_GET);
$do = in_choice('do', ['', ...array_keys(MCC_KEEPERS_DOINGS)], '', $_GET);
$told = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST')              // something at the counter (engine/mods/KeepersView.php)
{
    $told = verify_csrf_code('shop_buy', in_str('verf', 64, '', $_POST)) ? keepers_act($ir, $shop, $do) : play_expired();
}
shop_page($shop, '', $do, $told);
$h->endpage();
