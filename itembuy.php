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
if ($_SERVER['REQUEST_METHOD'] === 'POST')
{
    $said = verify_csrf_code('shop_buy', in_str('verf', 64, '', $_POST)) ? shop_buy($userid, $id, in_int('qty', 0, $_POST), in_int('quoted', 0, $_POST)) : play_expired();
}
shop_page(shop_of_stock($id), $said);
$h->endpage();
