<?php
declare(strict_types=1);

/** Staff: which roles a player has, and which they do not, as JSON. Only for staff who give and take roles. */
$nohdr = true;
global $db;
require __DIR__ . '/sglobals.php';

header('Content-Type: application/json');
header('X-Content-Type-Options: nosniff');
$say = static function (string $type, string $message, array $more = []): never {
    echo json_encode(['type' => $type, 'message' => $message] + $more, JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
};
if (!check_access('manage_staff') && !check_access('manage_roles')) {
    http_response_code(403);
    $say('error', 'Your role does not cover this.');
}
$get = in_str('get', 20, '', $_GET);
if ($get === '') {
    $say('error', 'No options given');
}
if (!in_array($get, ['non-user-roles', 'user-roles'], true)) {
    $say('error', 'Invalid "get" value');
}
$in = $get === 'user-roles' ? 'IN' : 'NOT IN';
$say('success', 'See data key', ['data' => $db->all("SELECT `id`, `name` FROM `staff_roles` WHERE `id` {$in} (SELECT `staff_role` FROM `users_roles` WHERE `userid` = ?) ORDER BY `name`, `id`", [in_int('id', 0, $_GET)])]);
