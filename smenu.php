<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

/** @noinspection SpellCheckingInspection */
if (!defined('JDSF45TJI'))
{
    echo 'This file cannot be accessed directly.';
    die;
}
// The links live in MCC_STAFF_MENU (engine/StaffUi.php), which staff.php also draws its index from.
echo "<div class='staff-side'><a href='index.php' class='nav-a'>" . ui_icon('home') . '<span>Back to the game</span></a>' . staff_side() . '<b>Staff online</b>';
foreach (get_online_staff() as $r) {
    echo "<a href='viewuser.php?u=" . (int)$r['userid'] . "' class='nav-a'><span>" . staff_text($r['username']) . '</span> <small>' . datetime_parse($r['laston']) . '</small></a>';
}
echo "<a href='logout.php' class='nav-a'>" . ui_icon('logout') . '<span>Log out</span></a><p>' . date('F j, Y, g:i a') . '</p></div>';
