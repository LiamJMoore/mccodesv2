<?php
// Grew out of MCCodes v2 by Dabomstew & ColdBlooded, used under the MIT licence (see LICENSE).
declare(strict_types=1);
/**
 * LMCodes: who has been about in the last quarter of an hour.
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
echo '</ul>' . ($total < 3 ? "<p class='quiet'>Quiet streets. A good time for a crime nobody sees.</p>" : '');
$h->endpage();
