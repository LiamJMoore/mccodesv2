<?php
// Grew out of MCCodes v2 by Dabomstew & ColdBlooded, used under the MIT licence (see LICENSE).
declare(strict_types=1);
/**
 * LMCodes: who has been about in the last quarter of an hour, and the residents who are up. Residents are counted apart.
 */
global $db, $userid, $h;
require_once('globals.php');
$since = time() - MCC_ONLINE_SECONDS;
$total = (int)$db->value('SELECT COUNT(*) FROM `users` WHERE `laston` > ?', [$since]);
$list = $db->all('SELECT `u`.`userid`, `u`.`username`, `u`.`level`, `u`.`laston`, IF(' . seek_unseen_sql('u', time()) . ', NULL, `c`.`cityname`) AS `cityname` FROM `users` AS `u` LEFT JOIN `cities` AS `c` ON `c`.`cityid` = `u`.`location` WHERE `u`.`laston` > ? ORDER BY `u`.`laston` DESC LIMIT 200', [$since]);
people_prime(array_column($list, 'userid'));
echo '<h3>Online now</h3><p class="lede">' . number_format($total) . ($total === 1 ? ' player' : ' players') . ' in the last ' . intdiv(MCC_ONLINE_SECONDS, 60) . ' minutes' . ($total > 200 ? ', the latest 200 below' : '') . ". <a href='chat.php'>Talk to them</a>.</p><ul class='faces'>";
foreach ($list as $r) {
    echo '<li' . ((int)$r['userid'] === $userid ? " class='me'" : '') . "><a href='viewuser.php?u={$r['userid']}'>" . art_face_img((int)$r['userid'], 72) . '<b>' . plate_name((int)$r['userid'], $r['username']) . "</b><small>Level {$r['level']}" . ($r['cityname'] === null ? '' : ', ' . text_show($r['cityname'])) . '</small><small>' . talk_ago((int)$r['laston']) . '</small></a></li>';
}
echo '</ul>';
$up = resident_up_sql('r', 'u');
$may = [(int)date('G')];
$about = (int)$db->value("SELECT COUNT(*) FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE {$up}", $may);
if ($about > 0) {
    $folk = $db->all("SELECT `u`.`userid`, `u`.`username`, `u`.`level`, IF(" . seek_unseen_sql('u', time()) . ' OR ' . seek_away_sql('u', time()) . ", NULL, `c`.`cityname`) AS `cityname`, `r`.`starts`, `r`.`doing`, `r`.`trade`, `r`.`did_at` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` LEFT JOIN `cities` AS `c` ON `c`.`cityid` = `u`.`location` WHERE {$up} ORDER BY `r`.`did_at` DESC, `u`.`userid` LIMIT " . MCC_RESIDENT_FACES, $may);
    people_prime(array_column($folk, 'userid'));
    echo '<h4>Residents about</h4><p class="lede">' . number_format($about) . ($about === 1 ? ' is' : ' are') . ' up' . ($about > MCC_RESIDENT_FACES ? ', the latest ' . MCC_RESIDENT_FACES . ' below' : '') . ". They are played by the computer. <a href='userlist.php?who=residents'>All of them</a>.</p><ul class='faces'>";
    foreach ($folk as $r) {
        echo "<li><a href='viewuser.php?u={$r['userid']}'>" . art_face_img((int)$r['userid'], 72) . '<b>' . plate_name((int)$r['userid'], $r['username']) . "</b><small>Level {$r['level']}" . ($r['cityname'] === null ? '' : ', ' . text_show($r['cityname'])) . '</small><small>' . e(resident_doing($r)) . '</small></a></li>';
    }
    echo '</ul>';
}
echo ($total + $about < 3 ? "<p class='quiet'>Quiet streets. A good time for a crime nobody sees.</p>" : '');
$h->endpage();
