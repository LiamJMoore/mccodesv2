<?php
// Grew out of MCCodes v2 by Dabomstew & ColdBlooded, used under the MIT licence (see LICENSE).
declare(strict_types=1);
/**
 * LMCodes: every gang in the city, the most respected first.
 */
global $db, $ir, $h;
require_once('globals.php');
const GANGS_PAGE = 40;
$pages = max(1, (int)ceil((int)$db->value('SELECT COUNT(*) FROM `gangs`') / GANGS_PAGE));
$page = min($pages, max(1, in_int('p', 1, $_GET)));
$list = $db->all('SELECT `g`.`gangID`, `g`.`gangNAME`, `g`.`gangPREF`, `g`.`gangRESPECT`, `g`.`gangCAPACITY`, `u`.`userid`, `u`.`username`, COALESCE(`m`.`n`, 0) AS `members`
    FROM `gangs` AS `g` LEFT JOIN `users` AS `u` ON `u`.`userid` = `g`.`gangPRESIDENT` LEFT JOIN (SELECT `gang`, COUNT(*) AS `n` FROM `users` WHERE `gang` > 0 GROUP BY `gang`) AS `m` ON `m`.`gang` = `g`.`gangID`
    ORDER BY `g`.`gangRESPECT` DESC, `g`.`gangID` LIMIT ' . GANGS_PAGE . ' OFFSET ' . ($page - 1) * GANGS_PAGE);
people_prime(array_column($list, 'userid'));
echo "<h3>Gangs</h3><p class='gc-do'>" . ((int)$ir['gang'] > 0 ? "<a class='btn' href='yourgang.php'>Your gang</a>" : "<span>Nobody lasts long alone. Pick one and apply, or start your own.</span><a class='btn' href='creategang.php'>Start a gang</a>") . '</p>';
if (!$list) {
    echo talk_empty('users', 'No gangs yet', 'The city is up for grabs.');
    $h->endpage();
    exit;
}
echo "<ol class='people' start='" . (($page - 1) * GANGS_PAGE + 1) . "'>";
foreach ($list as $r) {
    $mine = (int)$r['gangID'] === (int)$ir['gang'];
    echo '<li' . ($mine ? " class='me'" : '') . '>' . ($r['userid'] !== null ? art_face_img((int)$r['userid'], 44) : '') . "<div class='pp-who'><a href='gangs.php?action=view&amp;ID={$r['gangID']}'>" . gang_show($r['gangNAME']) . '</a>' . ($mine ? " <span class='tag'>Yours</span>" : '') . '<small>'
        . number_format((int)$r['members']) . ' of ' . number_format((int)$r['gangCAPACITY']) . ' members, led by ' . ($r['userid'] !== null ? "<a href='viewuser.php?u={$r['userid']}'>" . people_name((int)$r['userid'], $r['username']) . '</a>' : 'nobody') . "</small></div><div class='pp-right'><b>" . number_format((int)$r['gangRESPECT']) . '</b><small>respect</small></div></li>';
}
echo '</ol>' . talk_pager($page, $pages, fn (int $n): string => "gangcentral.php?p={$n}");
$h->endpage();
