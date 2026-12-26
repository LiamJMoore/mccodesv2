<?php
declare(strict_types=1);
/**
 * LMCodes: the cost of living (engine/mods/EconomyView.php): what it costs residents to live, city by city, what they are paid, and what a player can make of it. Nothing here is to be pressed.
 */
global $ir, $h;
require_once('globals.php');
echo econ_page($ir);
$h->endpage();
