<?php
// Grew out of MCCodes v2 by Dabomstew & ColdBlooded, used under the MIT licence (see LICENSE).
declare(strict_types=1);
/**
 * LMCodes: a player's mail as a page to keep. Only what is still in their mailbox, escaped as the mailbox shows it.
 */
$nohdr = true;
global $db, $ir, $userid;
require_once('globals.php');
$box = in_choice('a', ['inbox', 'outbox'], '', $_GET);
if ($box === '' || (int)$ir['fedjail'] > 0) {
    http_response_code(400);
    exit;
}
[$mine, $theirs] = $box === 'inbox' ? ['mail_to', 'mail_from'] : ['mail_from', 'mail_to'];
$rows = $db->all("SELECT `m`.`mail_time`, `m`.`mail_subject`, `m`.`mail_text`, `u`.`userid`, `u`.`username` FROM `mail` AS `m` LEFT JOIN `users` AS `u` ON `u`.`userid` = `m`.`{$theirs}`
    WHERE `m`.`{$mine}` = ? AND NOT EXISTS (SELECT 1 FROM `v4_mail_hidden` AS `x` WHERE `x`.`userid` = ? AND `x`.`mail_id` = `m`.`mail_id`) ORDER BY `m`.`mail_id` DESC", [$userid, $userid]);
header('Content-Type: text/html; charset=iso-8859-1');
header('X-Content-Type-Options: nosniff');
header("Content-Disposition: attachment; filename=\"{$box}_archive_{$userid}_" . time() . '.htm"');
echo "<!DOCTYPE html>\n<html lang='en'><head><meta charset='iso-8859-1' /><title>Mail</title></head><body><table border='1' cellpadding='6'><tr><th>" . ($box === 'inbox' ? 'From' : 'To') . '</th><th>Sent</th><th>Message</th></tr>';
foreach ($rows as $r) {
    $subject = mailbox_subject($r);
    echo '<tr><td>' . ($r['userid'] === null ? 'The game' : e($r['username']) . " [{$r['userid']}]") . '</td><td>' . date('j F Y, g:i a', (int)$r['mail_time']) . '</td><td>' . ($subject !== '' ? "<b>{$subject}</b><br />" : '') . mailbox_words($r['mail_text']) . '</td></tr>';
}
echo '</table></body></html>';
