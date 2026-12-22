<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

global $userid, $h;
require_once('globals.php');
$said = '';
if (bag_sent($said))
{
    $said = item_unequip($userid, in_str('type', 32, '', $_GET));
}
bag_page($said);
$h->endpage();
