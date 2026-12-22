<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

// Donator packs became the store. Old links still arrive.
require_once('globals.php');
while (ob_get_level() > 0) {
    ob_end_clean();
}
header('Location: store.php', true, 301);
