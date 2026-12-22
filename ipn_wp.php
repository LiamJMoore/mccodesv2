<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

// PayPal calls this page when somebody pays for will potions. See engine/mods/Paypal.php.
require_once('globals_nonauth.php');
paypal_answer('WP');
