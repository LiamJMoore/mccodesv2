<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

// Where PayPal used to send people back to. Receipts are on purchases.php.
require_once('globals.php');
while (ob_get_level() > 0) {
    ob_end_clean();
}
header('Location: purchases.php', true, 301);
