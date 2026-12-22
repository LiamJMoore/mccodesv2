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
$id = in_int('ID', 0, $_GET);
$said = '';
if (bag_sent($said))
{
    $said = market_list($userid, $id, in_int('QTY', 0, $_POST), in_int('price', 0, $_POST), in_choice('currency', ['money', 'crystals'], 'money', $_POST));
}
bag_page($said, $id);
$h->endpage();
