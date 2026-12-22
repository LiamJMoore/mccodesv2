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
// The eight areas live in MCC_STAFF_MENU (engine/StaffUi.php).
echo "<div class='staff-side rail'>" . staff_side() . "<div class='rail-foot'>"
    . (staff_opt('staff_lounge') ? "<a href='staff_lounge.php' class='rail-a" . (ui_here() === 'staff_lounge.php' ? ' on' : '') . "'>" . ui_icon('chat', 22) . '<span>Lounge</span></a>' : '')
    . "<a href='index.php' class='rail-a'>" . ui_icon('logout', 22) . "<span>Back to the game</span></a></div></div>";
