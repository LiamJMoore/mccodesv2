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
if ($_SERVER['REQUEST_METHOD'] === 'POST')
{
    $said = verify_csrf_code('jail', in_str('verf', 64, '', $_POST)) ? jail_bust($userid, in_int('ID', 0, $_GET)) : play_expired();
}
jail_page($said);
$h->endpage();
