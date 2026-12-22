<?php
// Grew out of MCCodes v2 by Dabomstew & ColdBlooded, used under the MIT licence (see LICENSE).
declare(strict_types=1);
/**
 * Crimes moved to criminal.php in engine v4. Old links and bookmarks land on the crime they named; nothing is ever
 * committed from here.
 */
$c = isset($_GET['c']) && is_string($_GET['c']) && ctype_digit($_GET['c']) ? (int)$_GET['c'] : 0;
header('Location: criminal.php' . ($c > 0 ? "?c={$c}#crime-{$c}" : ''));
exit;
