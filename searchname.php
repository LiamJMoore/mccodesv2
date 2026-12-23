<?php
declare(strict_types=1);
/**
 * LMCodes: the older address for a search by name. The quick finder posts to it (js/shell/palette.js).
 */
require_once('globals.php');
$_GET = ['name' => in_str('name', 32)] + $_GET;
require 'search.php';
