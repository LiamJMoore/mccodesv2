<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

// PayPal calls this page when somebody pays for an order. See engine/mods/Paypal.php.
require_once('globals_nonauth.php');
if (schema_behind()) {
    schema_upgrade();
}
paypal_answer();
