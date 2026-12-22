<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

// Buying and the pages themselves are in engine/mods/Shops.php.
global $h;
require_once('globals.php');
shop_page(in_int('shop', 0, $_GET));
$h->endpage();
