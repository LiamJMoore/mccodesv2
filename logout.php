<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

require_once('globals_nonauth.php');
session_unset();
session_regenerate_id(true);
session_destroy();
header('Location: login.php');
