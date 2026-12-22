<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */
if (!defined('MONO_ON')) {
    exit;
}

/** The end of each of the installer's pages. */
function installer_foot(): void
{
    echo "</main></body></html>";
}
