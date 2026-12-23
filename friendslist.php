<?php
declare(strict_types=1);
/**
 * LMCodes: friends. The rules are in engine/mods/Friends.php, the page in engine/mods/FriendsView.php.
 */
global $ir, $h;
require_once('globals.php');
friends_page($ir);
$h->endpage();
