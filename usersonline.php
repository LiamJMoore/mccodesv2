<?php
// Grew out of MCCodes v2 by Dabomstew & ColdBlooded, used under the MIT licence (see LICENSE).
declare(strict_types=1);
/**
 * LMCodes: who has been about in the last quarter of an hour, and the residents who are up. The reader is not counted, and residents are counted apart.
 * With no other player in, the page shows who was here last.
 */
global $db, $userid, $h;
require_once('globals.php');
$total = players_about($userid);
$list = $total === 0 ? [] : $db->all('SELECT `u`.`userid`, `u`.`username`, `u`.`level`, `u`.`laston`, IF(' . seek_unseen_sql('u', time()) . ', NULL, `c`.`cityname`) AS `cityname` FROM `users` AS `u` LEFT JOIN `cities` AS `c` ON `c`.`cityid` = `u`.`location` WHERE `u`.`laston` > ? AND `u`.`user_level` <> 0' . cast_not_sql() . ' AND `u`.`userid` <> ? ORDER BY `u`.`laston` DESC LIMIT 200', [time() - MCC_ONLINE_SECONDS, $userid]);
if ($list) {
    people_prime(array_column($list, 'userid'));
    echo '<h3>Online now</h3><p class="lede">' . number_format($total) . ' other' . ($total === 1 ? ' player' : ' players') . ' in the last ' . intdiv(MCC_ONLINE_SECONDS, 60) . ' minutes' . ($total > 200 ? ', the latest 200 below' : '') . ". <a href='chat.php'>Talk to them</a>.</p><ul class='faces real'>";
    foreach ($list as $r) {
        echo "<li><a href='viewuser.php?u={$r['userid']}'>" . art_face_img((int)$r['userid'], 72) . '<b>' . plate_name((int)$r['userid'], $r['username']) . "</b><small>Level {$r['level']}" . ($r['cityname'] === null ? '' : ', ' . text_show($r['cityname'])) . '</small><small>' . talk_ago((int)$r['laston']) . '</small></a></li>';
    }
    echo '</ul>';
} else {
    $lately = players_lately($userid);
    people_prime(array_column($lately, 'userid'));
    echo "<h3>Online now</h3><p class='lede'>No other player is in just now. <a href='chat.php'>Leave a word in the chat</a>, and they will read it when they come.</p>"
        . ($lately ? "<h4>The last ones in</h4><ul class='people'>" . implode('', array_map(fn (array $r): string => people_row($r, "Level {$r['level']}", "<span class='st'>" . talk_ago((int)$r['laston']) . '</span>'), $lately)) . '</ul>' : "<p class='quiet'>Quiet streets. A good time for a crime nobody sees.</p>");
}
echo cast_about();
$up = resident_up_sql('r', 'u');
$may = [(int)date('G')];
$about = resident_up_count((int)date('G'));
if ($about > 0) {
    $folk = $db->all("SELECT STRAIGHT_JOIN `u`.`userid`, `u`.`username`, `u`.`level`, IF(" . seek_unseen_sql('u', time()) . ' OR ' . seek_away_sql('u', time()) . ", NULL, `c`.`cityname`) AS `cityname`, `r`.`starts`, `r`.`doing`, `r`.`trade`, `r`.`did_at` FROM `v4_residents` AS `r` FORCE INDEX (`lately`) INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` LEFT JOIN `cities` AS `c` ON `c`.`cityid` = `u`.`location` WHERE {$up} ORDER BY `r`.`did_at` DESC, `r`.`userid` DESC LIMIT " . MCC_RESIDENT_FACES, $may);
    people_prime(array_column($folk, 'userid'));
    echo '<h4>Residents about</h4><p class="lede">' . number_format($about) . ($about === 1 ? ' is' : ' are') . " up, played by the computer. <a href='userlist.php?who=residents'>All of them</a>.</p><ul class='faces'>";
    foreach ($folk as $r) {
        echo "<li><a href='viewuser.php?u={$r['userid']}'>" . art_face_img((int)$r['userid'], 72) . '<b>' . plate_name((int)$r['userid'], $r['username']) . "</b><small>Level {$r['level']}" . ($r['cityname'] === null ? '' : ', ' . text_show($r['cityname'])) . '</small><small>' . e(resident_doing($r)) . '</small></a></li>';
    }
    echo '</ul>';
}
$h->endpage();
