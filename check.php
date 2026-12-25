<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

/** How strong a password is, said in a word to js/register.js as it is typed. Nothing is stored or logged. */
if (strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? '')) !== 'POST') {
    http_response_code(400);
    exit;
}
if (is_file(__DIR__ . '/engine/gate.lock')) {
    require_once __DIR__ . '/engine/Gate.php';          // new files may be on their way in
    gate_pass();
}
require_once('global_func.php');
if (!is_ajax()) {
    http_response_code(400);
    exit;
}
$pass = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
if ($pass === '') {
    exit;
}
/** How many different characters of one kind the password holds. */
$kinds = static fn (string $pattern): int => count(array_unique(preg_match_all($pattern, $pass, $m) ? $m[0] : []));

// 3 for length, then up to 2 each for digits, small letters and capitals, and up to 3 for symbols
$points = strlen($pass) >= 7 ? 3 : 0;
foreach (['/[0-9]/', '/[a-z]/', '/[A-Z]/'] as $pattern) {
    $n = $kinds($pattern);
    $points += ($n >= 2 ? 1 : 0) + ($n >= 5 ? 1 : 0);
}
$n = $kinds('/[^0-9A-Za-z]/');
$points += ($n >= 1 ? 1 : 0) + ($n >= 2 ? 1 : 0) + ($n >= 5 ? 1 : 0);
echo 'Password strength: ' . match (true) {
    $points <= 2 => "<span class='no'>Weak</span>",
    $points <= 5 => 'Moderate',
    $points <= 10 => "<span class='yes'>Good</span>",
    default => "<span class='yes'>Excellent</span>",
};
