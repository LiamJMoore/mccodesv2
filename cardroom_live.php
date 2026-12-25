<?php
declare(strict_types=1);
/**
 * LMCodes: a table at the card rooms, on its own, for js/page/cardroom.js.
 *
 *   cardroom_live.php?table=5&step=120     the table if anything has happened since step 120; otherwise 204 and nothing
 *   cardroom_live.php?cross=9&step=4       nothing but whether that game of Crosstown has moved on
 *   the first address by POST               a move, with the token from the page; answers with the table
 *
 * A table asks for this every second or two, so it leaves out the header, the menu and the player's row: two queries when
 * nothing has changed. It shows one player's own cards and the public table, as cardroom.php does (engine/mods/TablesView.php).
 */
global $db, $userid;
$MCC_BOOT = 'public';
require __DIR__ . '/engine/boot.php';
if (schema_behind()) {
    schema_upgrade();
}
header('Content-Type: text/html; charset=iso-8859-1');
header('Cache-Control: no-store');
$userid = (int)($_SESSION['userid'] ?? 0);
if (empty($_SESSION['loggedin']) || $userid <= 0) {
    http_response_code(401);
    exit;
}
if (isset($_GET['cross'])) {
    // js/page/crosstown.js, waiting for the other player: 200 when they have moved, 204 while they have not
    session_write_close();
    $g = crosstown_get(in_int('cross', 0, $_GET), $userid);
    http_response_code($g === null || (int)$g['step'] !== in_int('step', 0, $_GET) ? 200 : 204);
    exit;
}
$id = in_int('table', 0, $_GET);
$step = in_int('step', 0, $_GET);
$posted = $_SERVER['REQUEST_METHOD'] === 'POST';
$ok = $posted && verify_csrf_code('cardroom', in_str('verf', 64, '', $_POST));
$stale = !isset($_SESSION['csrf_cardroom']) || $_SESSION['csrf_cardroom']['issued'] <= time() - 600;
$token = tables_token();
session_write_close();                     // so that two tabs, or a slow move, do not queue behind each other
$why = $posted ? ($ok ? tables_post($userid, $id) : 'That took too long. Try again.') : null;
$now = $db->row('SELECT `step`, `due`, `status` FROM `v4_tables` WHERE `id` = ?', [$id]);
if ($now === null) {
    http_response_code(404);
    exit;
}
$due = (int)$now['due'] > 0 && (int)$now['due'] <= tables_ms() && $now['status'] !== 'closed';
if (!$posted && !$stale && !$due && (int)$now['step'] === $step) {
    http_response_code(204);
    exit;
}
if ($due) {
    tables_tick($id);
}
$t = tables_get($id);
if (!$posted && !$stale && $t['s']['step'] === $step) {
    http_response_code(204);
    exit;
}
$seat = tables_chair_of($t['s'], $userid);
echo tables_html($t, $seat, tables_mine($t, $seat), $step, $token) . ($why !== null ? "<p class='tb-why' role='alert'>{$why}</p>" : '');
