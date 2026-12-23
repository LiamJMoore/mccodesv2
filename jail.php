<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

// The list, bail and busting are in engine/mods/Locked.php.
global $ir, $h;
require_once('globals.php');
// a prisoner is sent to what there is to do; the list of who else is in is behind ?who=all
if ((int) $ir['jail'] > 0 && (int) $ir['hospital'] <= 0 && !isset($_GET['who']) && city_shut_page('inside.php') === '' && !headers_sent())
{
    header('Location: inside.php');
    exit;
}
jail_page();
$h->endpage();
