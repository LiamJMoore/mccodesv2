<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

/** Whether an email address can be registered, said in a few words to js/register.js as it is typed. */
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
global $db;
require_once('globals_nonauth.php');

$email = in_str('email', 255, '', $_POST);
echo match (true) {
    $email === '' => "<span class='no'>Invalid - Blank</span>",
    filter_var($email, FILTER_VALIDATE_EMAIL) === false => "<span class='no'>Invalid - Bad Format</span>",
    (int)$db->value('SELECT COUNT(*) FROM `users` WHERE `email` = ?', [$email]) > 0 => "<span class='no'>Invalid - Already In Use</span>",
    default => "<span class='yes'>Valid</span>",
};
