<?php
declare(strict_types=1);
/**
 * LMCodes: did it arrive? js/lost.js asks here about a press of a button that nobody answered (engine/mods/Press.php).
 *
 *   POST n=NUMBER    {"is": "done", "card": "..."} | {"is": "never"} | {"is": "working"} | {"is": "unsure"}
 *
 * Asking about a press that has not arrived gives it up, so what the player is told cannot turn out wrong afterwards. It is a
 * light page on purpose: it is asked for by somebody with a bad signal. It does nothing else, and only for whoever is signed in.
 */
$MCC_BOOT = 'public';
if (is_file(__DIR__ . '/engine/gate.lock')) {
    require_once __DIR__ . '/engine/Gate.php';          // new files may be on their way in
    gate_pass();
}
require __DIR__ . '/lib/session.php';
mcc_session_start();                             // waits for the press itself, if it is still being dealt with
$me = !empty($_SESSION['loggedin']) ? (int)($_SESSION['userid'] ?? 0) : 0;
session_write_close();
require __DIR__ . '/engine/boot.php';
session_write_close();
while (ob_get_level() > 0) {
    ob_end_clean();
}
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$n = press_number($_POST['n'] ?? null);
if ($me <= 0 || $n === '' || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code($me <= 0 ? 401 : 400);
    exit('{"is":"no"}');
}
$is = press_ask($me, $n);
if (isset($is['card'])) {
    $is['card'] = mb_convert_encoding($is['card'], 'UTF-8', 'Windows-1252');
}
echo json_encode($is, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
