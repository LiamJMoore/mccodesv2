<?php
// Grew out of MCCodes v2 by Dabomstew & ColdBlooded, used under the MIT licence (see LICENSE).
declare(strict_types=1);
/**
 * LMCodes: everybody in the game.
 */
global $db, $userid, $h;
require_once('globals.php');
const USERLIST_PAGE = 50;
$sorts = ['userid' => 'Longest here', 'username' => 'Name', 'level' => 'Level', 'money' => 'Cash', 'laston' => 'Last seen'];
$by = in_choice('by', array_keys($sorts), 'userid', $_GET);
$natural = in_array($by, ['userid', 'username'], true) ? 'asc' : 'desc';
$ord = strtolower(in_choice('ord', ['asc', 'desc', 'ASC', 'DESC'], $natural, $_GET));
$total = (int)$db->value('SELECT COUNT(*) FROM `users` WHERE `user_level` <> 0');
$pages = max(1, (int)ceil($total / USERLIST_PAGE));
$page = min($pages, intdiv(in_int('st', 0, $_GET), USERLIST_PAGE) + 1);
$st = ($page - 1) * USERLIST_PAGE;
// $by and $ord are each one of the fixed answers above
$list = $db->all("SELECT `u`.`userid`, `u`.`username`, `u`.`level`, `u`.`money`, `u`.`laston`, `u`.`donatordays`, `u`.`hospital`, `u`.`jail`, `g`.`gangPREF`, `g`.`gangID`, `g`.`gangNAME` FROM `users` AS `u`
    LEFT JOIN `gangs` AS `g` ON `g`.`gangID` = `u`.`gang` AND `u`.`gang` > 0 WHERE `u`.`user_level` <> 0 ORDER BY `u`.`{$by}` {$ord}, `u`.`userid` LIMIT " . USERLIST_PAGE . " OFFSET {$st}");
people_prime(array_column($list, 'userid'));
echo "<h3>Players</h3><p class='lede'>" . number_format($total) . " people live like this. <a href='search.php'>Look for one</a> or <a href='usersonline.php'>see who is online</a>. The city's <a href='residents.php'>residents</a>, played by the computer, are not counted here.</p><nav class='tabs' aria-label='Sort by'>";
foreach ($sorts as $k => $label) {
    $turn = $k === $by ? ($ord === 'asc' ? 'desc' : 'asc') : (in_array($k, ['userid', 'username'], true) ? 'asc' : 'desc');
    echo "<a href='userlist.php?by={$k}&amp;ord={$turn}'" . ($k === $by ? " class='on' aria-current='true' title='Turn the order round'" : '') . ">{$label}" . ($k === $by ? ($ord === 'asc' ? ' &uarr;' : ' &darr;') : '') . '</a>';
}
echo "</nav><ol class='people' start='" . ($st + 1) . "'>";
foreach ($list as $r) {
    echo people_row($r, "Level {$r['level']}" . ($r['gangID'] !== null ? ", <a href='gangs.php?action=view&amp;ID={$r['gangID']}'>" . gang_show($r['gangNAME']) . '</a>' : '') . ", #{$r['userid']}", '<b>' . money_formatter((int)$r['money']) . '</b>' . people_status($r), '', (int)$r['userid'] === $userid);
}
echo '</ol>' . talk_pager($page, $pages, fn (int $n): string => 'userlist.php?st=' . ($n - 1) * USERLIST_PAGE . "&by={$by}&ord={$ord}");
$h->endpage();
