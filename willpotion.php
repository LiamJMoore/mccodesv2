<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

// Will potions are no longer sold for money: the crystal shop has will refills.
require_once('globals.php');
while (ob_get_level() > 0) {
    ob_end_clean();
}
header('Location: store.php', true, 301);
