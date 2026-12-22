<?php
declare(strict_types=1);
/**
 * MCCodes engine v4: puts away a card from the home page, and goes back there.
 */
global $db, $userid;
require_once('globals.php');
$p = in_choice('p', ['back', 'away-off', 'welcome-off', 'year-off'], '', $_POST);
if ($p !== '' && link_token_ok()) {
    if ($p === 'back') {
        $db->exec('UPDATE `v4_away` SET `closed` = 1 WHERE `userid` = ?', [$userid]);
    } else {
        prompt_put_away($userid, $p);
    }
}
while (ob_get_level() > 0) {
    ob_end_clean();                // the top of a page nobody will see
}
header('Location: index.php', true, 303);
exit;
