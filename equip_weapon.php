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
    $said = item_equip($userid, $id, in_choice('type', ['equip_primary', 'equip_secondary'], '', $_POST));
}
bag_page($said, $id);
$h->endpage();
