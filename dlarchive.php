<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

/** Your own mail as a file to keep: ?a=inbox or ?a=outbox. */
$nohdr = true;
global $db, $userid;
require_once('globals.php');

$box = in_choice('a', ['inbox', 'outbox'], '', $_GET);
if ($box === '') {
    http_response_code(400);
    exit;
}
// column names come from this pair, never from the address
[$mine, $theirs, $word] = $box === 'inbox' ? ['mail_to', 'mail_from', 'From'] : ['mail_from', 'mail_to', 'To'];
header('Content-Type: text/html; charset=ISO-8859-1');
header('X-Content-Type-Options: nosniff');
header("Content-Disposition: attachment; filename=\"{$box}_archive_" . (int)$userid . '_' . time() . '.htm"');
echo "<!DOCTYPE html><html lang='en'><head><meta charset='iso-8859-1'><title>" . ucfirst($box) . "</title></head><body><table border='1' cellpadding='6'><tr><th>{$word}</th><th>Subject and message</th></tr>";
foreach ($db->all("SELECT `mail_time`, `mail_subject`, `mail_text`, `{$theirs}` AS `other`, `username` FROM `mail` AS `m` LEFT JOIN `users` AS `u` ON `m`.`{$theirs}` = `u`.`userid` WHERE `m`.`{$mine}` = ? ORDER BY `mail_time` DESC", [(int)$userid]) as $r) {
    // the file opens outside the game with none of its protections, so a message must not be able to run as code in it
    $who = (int)$r['other'] === 0 ? 'SYSTEM' : staff_text($r['username'] ?? 'Deleted') . ' [' . (int)$r['other'] . ']';
    echo "<tr><td valign='top'>{$who}<br>" . date('F j, Y, g:i:s a', (int)$r['mail_time']) . '</td><td><b>' . staff_text($r['mail_subject']) . '</b><br>' . staff_text($r['mail_text'], true) . '</td></tr>';
}
echo '</table></body></html>';
