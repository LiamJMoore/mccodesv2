<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

// The page itself, and everything that can be done with a stack, is in engine/mods/Bag.php.
global $h;
require_once('globals.php');
bag_page('', in_int('ID', 0, $_GET));
$h->endpage();
