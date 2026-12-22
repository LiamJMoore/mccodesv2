<?php
// Grew out of MCCodes v2 by Dabomstew & ColdBlooded, used under the MIT licence (see LICENSE).
declare(strict_types=1);
/**
 * LMCodes: what the staff have to say.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
const NOTICES_PAGE = 15;
$new = (int)$ir['new_announcements'];
$total = (int)$db->value('SELECT COUNT(*) FROM `announcements`');
$pages = max(1, (int)ceil($total / NOTICES_PAGE));
$page = min($pages, max(1, in_int('p', 1, $_GET)));
$skip = ($page - 1) * NOTICES_PAGE;
$list = $db->all('SELECT `a_text`, `a_time` FROM `announcements` ORDER BY `a_time` DESC LIMIT ' . NOTICES_PAGE . " OFFSET {$skip}");
if ($new > 0) {
    $db->exec('UPDATE `users` SET `new_announcements` = 0 WHERE `userid` = ?', [$userid]);
}
echo '<h3>Announcements</h3>';
if (!$list) {
    echo talk_empty('megaphone', 'No announcements yet', "When the staff change something, you read it here first. The <a href='forums.php'>forums</a> are open meanwhile.");
}
echo $list ? "<div class='notices-board'>" : '';
foreach ($list as $i => $r) {
    echo '<article' . ($skip + $i === 0 ? " class='lead'" : '') . "><p class='nb-when'><b>" . date('j M', (int)$r['a_time']) . '</b><span>' . talk_when((int)$r['a_time']) . '</span>' . ($skip + $i < $new ? "<span class='tag gold'>New</span>" : '') . '</p><div>' . nl2br(text_show(text_from_html($r['a_text']))) . '</div></article>';
}
echo ($list ? '</div>' : '') . talk_pager($page, $pages, fn (int $n): string => "announcements.php?p={$n}");
$h->endpage();
