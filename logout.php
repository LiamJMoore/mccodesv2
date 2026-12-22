<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

global $db;
require_once('globals_nonauth.php');
$ran = isset($_SESSION['userid']) && ($_SESSION['attacking'] ?? 0) > 0;
if ($ran)
{
    $db->run('UPDATE `users` SET `exp` = 0, `attacking` = 0 WHERE `userid` = ?', [(int) $_SESSION['userid']]);
}
session_unset();
session_regenerate_id(true);
session_destroy();
if ($ran)
{
    auth_page_stop('You ran', 'You lost all your EXP for running from the fight.', 'login.php', 'Continue to login');
}
header('Location: login.php');
