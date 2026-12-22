<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

// The four send pages share engine/mods/Sending.php.
global $h;
require_once('globals.php');
send_page('cybermoney');
$h->endpage();
