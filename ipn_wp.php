<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

// The address will potions once used. PayPal may still send news of an old payment here. See engine/mods/Paypal.php.
require_once('globals_nonauth.php');
paypal_answer();
