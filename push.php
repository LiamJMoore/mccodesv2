<?php
declare(strict_types=1);
/**
 * LMCodes: a phone asking to be told, or not to be (js/shell/push.js). JSON. The work is in engine/mods/Push.php.
 *
 *   push.php                         the game's public key
 *   push.php  do=on  endpoint, p256dh, auth, zone       this phone, please
 *   push.php  do=off endpoint                           not this one any more
 *   push.php  do=test endpoint                          send one now, to this phone
 */
$MCC_BOOT = 'public';
require __DIR__ . '/engine/boot.php';
global $db, $set;

function push_say(int $status, array $body): never
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($body, JSON_UNESCAPED_SLASHES);
    exit;
}
$userid = !empty($_SESSION['loggedin']) ? (int)($_SESSION['userid'] ?? 0) : 0;
if ($userid <= 0 || (int)$db->value('SELECT `fedjail` FROM `users` WHERE `userid` = ?', [$userid], 1) > 0) {
    push_say(401, ['ok' => false, 'why' => 'Log in first.']);
}
if ((int)($set['engine_schema'] ?? 0) < schema_latest()) {
    schema_upgrade();
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $keys = push_keys();
    push_say(200, $keys === null ? ['ok' => false, 'why' => 'This server cannot send notifications: its PHP has no elliptic-curve keys.'] : ['ok' => true, 'key' => $keys['public'], 'tk' => link_token()]);
}
if (!link_token_ok()) {
    push_say(403, ['ok' => false, 'why' => 'The page had expired. Try again.']);
}
session_write_close();
$endpoint = in_str('endpoint', 700, '', $_POST);
$mark     = hash('sha256', $endpoint);
switch (in_choice('do', ['on', 'off', 'test'], '', $_POST)) {
    case 'on':
        $new = push_prefs($userid) === null;
        $why = push_add_device($userid, $endpoint, in_str('p256dh', 120, '', $_POST), in_str('auth', 40, '', $_POST), push_device_name((string)($_SERVER['HTTP_USER_AGENT'] ?? '')));
        if ($why === null && ($new || in_str('zone', 48, '', $_POST) !== '')) {
            // the phone knows where its owner lives; the quiet hours go by that
            $db->exec('UPDATE `v4_push` SET `zone` = ? WHERE `userid` = ?', [push_zone(in_str('zone', 48, 'UTC', $_POST)), $userid]);
        }
        if (!door_still_in()) {              // the password was changed while this was being kept
            $db->exec('DELETE FROM `v4_push_devices` WHERE `mark` = ? AND `userid` = ?', [$mark, $userid]);
            push_say(401, ['ok' => false, 'why' => 'Log in first.']);
        }
        push_say($why === null ? 200 : 422, ['ok' => $why === null, 'why' => $why]);
    case 'off':
        $db->exec('DELETE FROM `v4_push_devices` WHERE `mark` = ? AND `userid` = ?', [$mark, $userid]);
        push_say(200, ['ok' => true]);
    case 'test':
        $id = (int)$db->value('SELECT `id` FROM `v4_push_devices` WHERE `mark` = ? AND `userid` = ?', [$mark, $userid], 0);
        if ($id === 0) {
            push_say(404, ['ok' => false, 'why' => 'This phone is not on the list.']);
        }
        if ($db->exec('UPDATE `v4_push_devices` SET `tested` = ? WHERE `id` = ? AND `tested` < ?', [time(), $id, time() - 60]) !== 1) {
            push_say(429, ['ok' => false, 'why' => 'One a minute is plenty.']);
        }
        $took = push_send($userid, ['title' => 'This is what it looks like', 'body' => 'Something happened, and you are the first to know.', 'url' => 'app.php', 'count' => 0], $id);
        push_say(200, ['ok' => $took === 1, 'why' => $took === 1 ? null : 'It did not go through. Try again in a while.']);
}
push_say(400, ['ok' => false, 'why' => 'Nothing was asked.']);
