<?php
declare(strict_types=1);
/**
 * MCCodes engine v4: the people who run the place.
 */
global $db, $userid, $h;
require_once('globals.php');
$list = $db->all('SELECT `u`.`userid`, `u`.`username`, `u`.`level`, `u`.`laston`, GROUP_CONCAT(`sr`.`name` ORDER BY `sr`.`id` SEPARATOR \'\n\') AS `roles`, MAX(`u`.`duties`) AS `duties`
    FROM `users` AS `u` INNER JOIN `users_roles` AS `ur` ON `ur`.`userid` = `u`.`userid` INNER JOIN `staff_roles` AS `sr` ON `sr`.`id` = `ur`.`staff_role`
    WHERE `ur`.`staff_role` > 0 GROUP BY `u`.`userid`, `u`.`username`, `u`.`level`, `u`.`laston` ORDER BY `u`.`laston` > ? DESC, `u`.`userid`', [time() - MCC_ONLINE_SECONDS]);
people_prime(array_column($list, 'userid'));
echo "<h3>Staff</h3><p class='lede'>They keep the lights on and the cheats out. For help, <a href='tickets.php'>open a ticket</a>: it reaches all of them. To report somebody, <a href='preport.php'>use a report</a>.</p>";
echo $list ? "<ul class='people'>" : talk_empty('shield', 'No staff', 'Every city needs a law. This one is looking.');
foreach ($list as $r) {
    $tags = '';
    foreach (array_unique(explode("\n", (string)$r['roles'])) as $role) {
        $tags .= "<span class='tag gold'>" . text_show($role) . '</span> ';
    }
    $duties = text_from_html($r['duties']);
    echo people_row($r, $tags . ($duties !== '' && $duties !== 'N/A' ? '<br />' . text_show($duties) : ''), people_status($r) . '<br /><small>' . talk_when((int)$r['laston']) . "</small><br /><a href='mailbox.php?action=compose&amp;ID={$r['userid']}'>Write</a>", '', (int)$r['userid'] === $userid);
}
echo $list ? '</ul>' : '';
$h->endpage();
