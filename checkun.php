<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

/** Whether a username can be registered, said in a few words to js/register.js as it is typed. */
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

$name = in_str('username', 255, '', $_POST);
echo match (true) {
    $name === '' => "<span class='no'>Invalid - Blank</span>",
    strlen($name) < 3 => "<span class='no'>Invalid - Too Short</span>",
    strlen($name) > 31 => "<span class='no'>Invalid - Too Long</span>",
    (int)$db->value('SELECT COUNT(*) FROM `users` WHERE `login_name` = ? OR `username` = ?', [$name, $name]) > 0 => "<span class='no'>Invalid - Taken</span>",
    default => "<span class='yes'>Valid</span>",
};
