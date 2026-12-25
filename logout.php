<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

require_once('globals_nonauth.php');
// a link on somebody else's page must not put a player out: when the browser says that is where this came from, ask first
if (!empty($_SESSION['loggedin']) && in_array($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '', ['cross-site', 'same-site'], true))
{
    header('Cache-Control: no-store');
    echo auth_page_head('Leaving?', '<h1>Leaving?</h1>') . "<p>Another site sent you here to log out. If that is what you want, press the button.</p><form action='logout.php' method='post'><input type='submit' value='Log out' /></form><p class='dr-back'><a href='index.php'>Stay in the game</a></p>" . auth_page_foot();
    exit;
}
session_unset();
session_regenerate_id(true);
session_destroy();
header('Location: login.php');
