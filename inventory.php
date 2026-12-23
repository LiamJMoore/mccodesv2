<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

// The page itself, and everything that can be done with a stack, is in engine/mods/Bag.php; how it looks is in engine/mods/Kit.php.
global $h, $ir, $userid;
$nohdr = isset($_GET['tiles']);
require_once('globals.php');
if ($nohdr)                             // every stack in the bag and nothing else, for js/page/inventory.js
{
    header('Content-Type: text/html; charset=ISO-8859-1');
    foreach (kit_stacks($userid) as $i)
    {
        echo kit_tile($i, (int) $ir['location']);
    }
    exit;
}
$said = '';
$sent = bag_sent($said);
bag_page($said, in_int('ID', 0, $_GET), $sent ? fn (callable $token): string => kit_act($userid, $_POST, $token) : null);
$h->endpage();
