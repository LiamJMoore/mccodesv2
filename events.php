<?php
// Grew out of MCCodes v2 by Dabomstew & ColdBlooded, used under the MIT licence (see LICENSE).
declare(strict_types=1);
/**
 * LMCodes: what has happened to a player, newest first. ?by=players shows only what other players did. What residents bought in a day is one line that opens.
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
$by = in_choice('by', ['players'], '', $_GET);
$real = "`evTEXT` LIKE '%viewuser.php?u=%' AND `evTEXT` NOT LIKE '%(resident)%'";       // as event_rank() has it
$n = $db->row("SELECT COUNT(*) AS `all`, COALESCE(SUM({$real}), 0) AS `players` FROM `events` WHERE `evUSER` = ?", [$userid]);
$total = (int)$n[$by === '' ? 'all' : 'players'];
$here = $by === '' ? 'events.php?' : 'events.php?by=players&';
$pages = max(1, (int)ceil($total / EVENTS_PAGE));
$page = min($pages, max(1, in_int('p', 1)));
$list = $db->all('SELECT `evID`, `evTIME`, `evREAD`, `evTEXT` FROM `events` WHERE `evUSER` = ?' . ($by === '' ? '' : " AND {$real}") . ' ORDER BY `evID` DESC LIMIT ' . EVENTS_PAGE . ' OFFSET ' . ($page - 1) * EVENTS_PAGE, [$userid]);
if ((int)$ir['new_events'] > 0 || in_array(0, array_map('intval', array_column($list, 'evREAD')), true)) {
    $db->exec('UPDATE `events` SET `evREAD` = 1 WHERE `evUSER` = ? AND `evREAD` = 0', [$userid]);
    $db->exec('UPDATE `users` SET `new_events` = 0 WHERE `userid` = ?', [$userid]);
}
echo "<h3>Events</h3>{$said}";
if ((int)$n['players'] > 0 && (int)$n['players'] < (int)$n['all'] || $by !== '') {
    echo "<nav class='tabs' aria-label='Whose doing'><a href='events.php'" . ($by === '' ? " class='on' aria-current='true'" : '') . ">Everything</a><a href='events.php?by=players'" . ($by !== '' ? " class='on' aria-current='true'" : '') . '>From players <small>' . number_format((int)$n['players']) . '</small></a></nav>';
}
if (!$list) {
    echo $by === '' ? talk_empty('bell', 'Nothing has happened to you', "Give it time, or <a href='criminal.php'>go and cause something</a>.")
        : talk_empty('users', 'Nothing from other players', "They may not know you are here. <a href='chat.php?room=all'>Say something</a>.");
    $h->endpage();
    exit;
}
echo "<div class='ev-top'><p class='quiet'>" . number_format($total) . ($total === 1 ? ' event' : ' events') . '</p>' . ($by !== '' ? '' : "<details id='ev-all'" . (isset($_GET['delall']) ? ' open' : '') . "><summary>Delete them all</summary>"
    . talk_form('events.php', "<span>There is no undo.</span><button name='do' value='all' class='danger'>Delete every event</button>") . '</details>') . '</div>';
$row = function (array $r) use ($userid, $here, $page): string {
    // an event names the player it is about with a link to them: put their face beside it. The text is the game's own HTML (see event_add).
    $who = preg_match('/viewuser\.php\?u=(\d+)/', (string)$r['evTEXT'], $m) && (int)$m[1] !== $userid ? (int)$m[1] : 0;
    $class = trim(((int)$r['evREAD'] === 0 ? 'new' : '') . ($r['rank'] === 0 ? ' real' : ''));
    return '<li' . ($class !== '' ? " class='{$class}'" : '') . '>' . ($who > 0 ? art_face_img($who, 36) : "<span class='face ev-ic'>" . ui_icon('bell', 18) . '</span>') . "<div>{$r['evTEXT']}<small>" . talk_when((int)$r['evTIME']) . ((int)$r['evREAD'] === 0 ? " <span class='tag gold'>New</span>" : '') . '</small></div>'
        . talk_form("{$here}p={$page}", "<button name='do' value='delete' class='linkish' aria-label='Delete this event'>Delete</button>", ['id' => $r['evID']]) . '</li>';
};
$days = [];
foreach ($list as $r) {
    $r['rank'] = event_rank((string)$r['evTEXT'], $userid);
    $days[date('Y-m-d', (int)$r['evTIME'])][$r['rank'] === 2 ? 'sales' : 'rest'][] = $r;
}
foreach ($days as $on => $d) {
    echo '<h4>' . ($on === date('Y-m-d') ? 'Today' : ($on === date('Y-m-d', time() - 86400) ? 'Yesterday' : date('l j F' . (substr($on, 0, 4) === date('Y') ? '' : ' Y'), (int)strtotime($on)))) . '</h4>';
    $sales = $d['sales'] ?? [];
    $few = count($sales) < 3;                                       // two are no trouble to read, and stand with the rest in the order they came
    $rest = [...$d['rest'] ?? [], ...($few ? $sales : [])];
    usort($rest, fn (array $a, array $b): int => (int)$b['evID'] <=> (int)$a['evID']);
    echo $rest ? "<ol class='events'>" . implode('', array_map($row, $rest)) . '</ol>' : '';
    if (!$few) {
        $new = count(array_filter($sales, fn (array $r): bool => (int)$r['evREAD'] === 0));
        echo "<details class='ev-sales'><summary>" . ui_icon('bank', 18) . '<span>' . event_sales(array_map(fn (array $r): array => ['text' => $r['evTEXT']], $sales)) . ($new > 0 ? " <span class='tag gold'>{$new} new</span>" : '') . "</span></summary><ol class='events'>" . implode('', array_map($row, $sales)) . '</ol></details>';
    }
}
echo talk_pager($page, $pages, fn (int $n): string => "{$here}p={$n}");
$h->endpage();
