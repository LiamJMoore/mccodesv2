<?php
declare(strict_types=1);
/**
 * LMCodes: the Night Mail as it is now, on its own, for js/page/train.js.
 *
 *   train_live.php?n=4270&rev=12&beat=9.3      that train, if anything has happened since; otherwise 204 and nothing
 *
 * Asked for when the live channel says that something has happened on the line (live.php), and once when a minute of a robbery
 * runs out: whoever is watching is who makes the next one begin. It leaves out the header, the menu and the player's row.
 */
global $db, $userid, $set;
$MCC_BOOT = 'public';
require __DIR__ . '/engine/boot.php';
if (schema_behind()) {
    schema_upgrade();
}
header('Content-Type: text/html; charset=iso-8859-1');
header('Cache-Control: no-store');
$userid = (int)($_SESSION['userid'] ?? 0);
if (empty($_SESSION['loggedin']) || $userid <= 0 || city_shut_page('train.php') !== '') {
    http_response_code(empty($_SESSION['loggedin']) ? 401 : 403);
    exit;
}
if ((int)$db->value('SELECT `fedjail` + `force_logout` FROM `users` WHERE `userid` = ?', [$userid], 1) > 0) {
    http_response_code(403);               // staff have locked them up, or the account is gone: as header.php has it
    exit;
}
$stale = !isset($_SESSION['csrf_train']) || $_SESSION['csrf_train']['issued'] <= time() - 600;
$token = rail_token();
session_write_close();                     // so that two tabs do not queue behind each other
rail_tick();
$rev = (int)$db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_rail_rev'", [], 0);
$n = in_int('n', 0, $_GET);
if (!$stale && $rev === in_int('rev', -1, $_GET)) {
    http_response_code(204);
    exit;
}
if ($n < rail_slot() - 200 || $n > rail_slot() + MCC_RAIL_AHEAD) {
    http_response_code(404);
    exit;
}
echo rail_live_html(rail_trains([$n])[$n], $userid, $token, $rev);
