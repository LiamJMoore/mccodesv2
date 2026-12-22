<?php
// Grew out of MCCodes v2 by Dabomstew & ColdBlooded, used under the MIT licence (see LICENSE).
declare(strict_types=1);
/**
 * LMCodes: what has happened to a player, newest first.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
const EVENTS_PAGE = 30;
$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_choice('do', ['delete', 'all'], '', $_POST);
    if (!link_token_ok() || $do === '') {
        $said = play_expired();
    } elseif ($do === 'delete') {
        $n = $db->exec('DELETE FROM `events` WHERE `evID` = ? AND `evUSER` = ?', [in_int('id', 0, $_POST), $userid]);
        $said = $n === 1 ? '' : play_outcome('info', 'Already gone', 'That event is not in your list.');
    } else {
        $n = $db->exec('DELETE FROM `events` WHERE `evUSER` = ?', [$userid]);
        $said = play_outcome('info', $n > 0 ? 'Clean slate' : 'Nothing to delete', $n > 0 ? number_format($n) . ($n === 1 ? ' event' : ' events') . ' deleted. What happened still happened.' : '');
    }
}
$total = (int)$db->value('SELECT COUNT(*) FROM `events` WHERE `evUSER` = ?', [$userid]);
$pages = max(1, (int)ceil($total / EVENTS_PAGE));
$page = min($pages, max(1, in_int('p', 1)));
$list = $db->all('SELECT `evID`, `evTIME`, `evREAD`, `evTEXT` FROM `events` WHERE `evUSER` = ? ORDER BY `evID` DESC LIMIT ' . EVENTS_PAGE . ' OFFSET ' . ($page - 1) * EVENTS_PAGE, [$userid]);
if ((int)$ir['new_events'] > 0 || in_array(0, array_map('intval', array_column($list, 'evREAD')), true)) {
    $db->exec('UPDATE `events` SET `evREAD` = 1 WHERE `evUSER` = ? AND `evREAD` = 0', [$userid]);
    $db->exec('UPDATE `users` SET `new_events` = 0 WHERE `userid` = ?', [$userid]);
}
echo "<h3>Events</h3>{$said}";
if (!$list) {
    echo talk_empty('bell', 'Nothing has happened to you', "Give it time, or <a href='criminal.php'>go and cause something</a>.");
    $h->endpage();
    exit;
}
echo "<div class='ev-top'><p class='quiet'>" . number_format($total) . ($total === 1 ? ' event' : ' events') . "</p><details id='ev-all'" . (isset($_GET['delall']) ? ' open' : '') . "><summary>Delete them all</summary>"
    . talk_form('events.php', "<span>There is no undo.</span><button name='do' value='all' class='danger'>Delete every event</button>") . '</details></div>';
$day = '';
foreach ($list as $r) {
    $on = date('Y-m-d', (int)$r['evTIME']);
    if ($on !== $day) {
        echo ($day === '' ? '' : '</ol>') . '<h4>' . ($on === date('Y-m-d') ? 'Today' : ($on === date('Y-m-d', time() - 86400) ? 'Yesterday' : date('l j F' . (substr($on, 0, 4) === date('Y') ? '' : ' Y'), (int)$r['evTIME']))) . "</h4><ol class='events'>";
        $day = $on;
    }
    // an event names the player it is about with a link to them: put their face beside it. The text is the game's own HTML (see event_add).
    $who = preg_match('/viewuser\.php\?u=(\d+)/', (string)$r['evTEXT'], $m) && (int)$m[1] !== $userid ? (int)$m[1] : 0;
    echo '<li' . ((int)$r['evREAD'] === 0 ? " class='new'" : '') . '>' . ($who > 0 ? art_face_img($who, 36) : "<span class='face ev-ic'>" . ui_icon('bell', 18) . '</span>') . "<div>{$r['evTEXT']}<small>" . talk_when((int)$r['evTIME']) . ((int)$r['evREAD'] === 0 ? " <span class='tag gold'>New</span>" : '') . '</small></div>'
        . talk_form("events.php?p={$page}", "<button name='do' value='delete' class='linkish' aria-label='Delete this event'>Delete</button>", ['id' => $r['evID']]) . '</li>';
}
echo '</ol>' . talk_pager($page, $pages, fn (int $n): string => "events.php?p={$n}");
$h->endpage();
