<?php
declare(strict_types=1);
/**
 * LMCodes: the older address for "who is in this city", which has always meant residents as well.
 */
require_once('globals.php');
$_GET += ['city' => (string)in_int('location'), 'folk' => 'all'];
require 'search.php';
