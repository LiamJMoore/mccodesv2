<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

$nohdr = 1;
global $db, $ir, $userid, $set;
require_once('globals.php');
// Where the player was going: a page of this game with a plain query, never another address.
$ref = in_str('refer', 200, '', $_POST);
if (!preg_match('/^[a-z0-9_]+\.php(?:\?[a-z0-9_=&%.+-]*)?\z/i', $ref))
{
    $ref = 'index.php';
}
if (!$set['validate_on'] || $ir['verified'])
{
    header('Location: ' . $ref);
    exit;
}
$fresh = verify_csrf_code('validation', in_str('verf', 64, '', $_POST));
if (!captcha_ok(in_str('captcha', 32, '', $_POST)) || !$fresh)
{
    header('Location: macro1.php?code=invalid&refer=' . urlencode($ref));
    exit;
}
$db->run('UPDATE `users` SET `verified` = 1 WHERE `userid` = ?', [$userid]);
header('Location: ' . $ref);
