<?php
declare(strict_types=1);
/**
 * LMCodes: what the "Go to" box finds that is not a place: players, items and answers from the guide, as JSON. Read-only (js/shell/palette.js).
 *
 *   goto.php?q=roc     {"players": [{"id", "name", "level"}], "items": [{"id", "name", "have"}],
 *                      "guide": [{"key", "name", "say"}] when it has an answer}
 */
$MCC_BOOT = 'public';
require __DIR__ . '/engine/boot.php';
if (schema_behind()) {
    schema_upgrade();
}
session_write_close();
global $db;
$userid = !empty($_SESSION['loggedin']) ? (int)($_SESSION['userid'] ?? 0) : 0;
$ok     = $userid > 0 && (int)$db->value('SELECT `fedjail` FROM `users` WHERE `userid` = ?', [$userid], 1) === 0;
$q      = in_str('q', 32, '', $_GET);
$utf    = fn (string $s): string => mb_convert_encoding(html_entity_decode($s, ENT_QUOTES, 'ISO-8859-1'), 'UTF-8', 'Windows-1252');
$found  = ['players' => [], 'items' => []];
if ($ok && strlen($q) >= 2) {
    $guide = guide_find($q, 3);
    if ($guide) {
        $found['guide'] = array_map(fn (array $g): array => array_map($utf, $g), $guide);
    }
    foreach (mailbox_find($q, $userid, 5) as $r) {
        $found['players'][] = ['id' => (int)$r['userid'], 'name' => $utf((string)$r['username']), 'level' => (int)$r['level']];
    }
    $like = addcslashes($q, '%_\\');
    foreach ($db->all('SELECT `i`.`itmid`, `i`.`itmname`, (SELECT COALESCE(SUM(`inv_qty`), 0) FROM `inventory` WHERE `inv_userid` = ? AND `inv_itemid` = `i`.`itmid`) AS `have`
                       FROM `items` AS `i` WHERE `i`.`itmname` LIKE ? OR `i`.`itmname` LIKE ? ORDER BY `have` = 0, `i`.`itmname` LIMIT 5', [$userid, $like . '%', '% ' . $like . '%']) as $r) {
        $found['items'][] = ['id' => (int)$r['itmid'], 'name' => $utf((string)$r['itmname']), 'have' => (int)$r['have']];
    }
}
while (ob_get_level() > 0) {
    ob_end_clean();
}
http_response_code($ok ? 200 : 401);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
echo json_encode($found, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
