<?php
// Grew out of MCCodes v2 by Dabomstew & ColdBlooded, used under the MIT licence (see LICENSE).
declare(strict_types=1);
/**
 * LMCodes: polls that have closed.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
const POLLS_PAGE = 10;
$pages = max(1, (int)ceil((int)$db->value("SELECT COUNT(*) FROM `polls` WHERE `active` = '0'") / POLLS_PAGE));
$page = min($pages, max(1, in_int('p', 1, $_GET)));
$polls = $db->all("SELECT * FROM `polls` WHERE `active` = '0' ORDER BY `id` DESC LIMIT " . POLLS_PAGE . ' OFFSET ' . ($page - 1) * POLLS_PAGE);
$mine = poll_ballots($userid, $ir['voted']);
echo "<h3>Polling booth</h3><nav class='tabs'><a href='polling.php'>Open</a><a class='on' aria-current='page' href='polls_view.php'>Finished</a></nav>";
if (!$polls) {
    echo talk_empty('poll', 'No poll has closed yet', "<a href='polling.php'>Vote in an open one</a> and come back for the result.");
}
foreach ($polls as $p) {
    echo "<section class='poll'><h4>" . text_show(text_from_html($p['question'])) . '</h4>' . poll_result($p, $mine[(int)$p['id']] ?? 0, true) . "<p class='quiet'>" . number_format((int)$p['votes']) . ((int)$p['votes'] === 1 ? ' vote' : ' votes') . '</p></section>';
}
echo talk_pager($page, $pages, fn (int $n): string => "polls_view.php?p={$n}");
$h->endpage();
