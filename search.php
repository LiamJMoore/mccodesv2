<?php
// Grew out of MCCodes v2 by Dabomstew & ColdBlooded, used under the MIT licence (see LICENSE).
declare(strict_types=1);
/**
 * LMCodes: find a player.
 */
global $db, $userid, $h;
require_once('globals.php');
echo "<h3>Find somebody</h3>" . talk_search();
$seen = $db->all('SELECT `u`.`userid`, `u`.`username`, `u`.`level`, `u`.`laston`, `u`.`hospital`, `u`.`jail` FROM `contactlist` AS `c` INNER JOIN `users` AS `u` ON `u`.`userid` = `c`.`cl_ADDED` WHERE `c`.`cl_ADDER` = ? ORDER BY `u`.`laston` DESC LIMIT 8', [$userid]);
if ($seen) {
    people_prime(array_column($seen, 'userid'));
    echo "<h4>Your contacts</h4><ul class='people'>";
    foreach ($seen as $r) {
        echo people_row($r, "Level {$r['level']}", people_status($r));
    }
    echo '</ul>';
}
echo "<p class='quiet'>Or go through <a href='userlist.php'>the whole list</a>, or see <a href='usersonline.php'>who is online</a>.</p>";
$h->endpage();
