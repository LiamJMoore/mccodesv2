<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

global $h;
require_once('globals.php');
if (($_GET['action'] ?? '') === 'done')
{
    page_stop('Thank you', 'PayPal emails you a receipt. Your donator pack should arrive within a few minutes; if not, tell the staff and give them the receipt number.', 'check');
}
page_stop('Payment cancelled', 'Nothing was taken.', 'ban', 'donator.php', 'Back to the list');
