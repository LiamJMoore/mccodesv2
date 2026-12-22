<?php
declare(strict_types=1);
/**
 * Trench Wars, engine v4: staff, answers worth keeping. They are offered wherever staff write to a player.
 */
global $db, $h, $userid;
require_once('sglobals.php');

const REPLIES_MOST = 60;

$said = '';
$id = in_int('id', 0, $_GET);
$was = ['title' => in_str('title', 400, '', $_POST), 'text' => in_str('text', 8000, '', $_POST)];
if (staff_sent('staff_replies', $said)) {
    $by = isset($_POST['drop']) ? $db->row('SELECT `by`, `title` FROM `v4_staff_replies` WHERE `id` = ?', [in_int('drop', 0, $_POST)]) : ($id > 0 ? $db->row('SELECT `by`, `title` FROM `v4_staff_replies` WHERE `id` = ?', [$id]) : null);
    $title = typed_keep(text_cut(text_clean($was['title']), 80));
    $text = typed_keep(text_clean($was['text'], true));
    if (($id > 0 || isset($_POST['drop'])) && ($by === null || ((int)$by['by'] !== (int)$userid && !check_access(['administrator', 'manage_staff'])))) {
        $said = staff_error($by === null ? 'That reply is gone.' : 'Whoever wrote it, or somebody who runs the team, can change it.');
    } elseif (isset($_POST['drop'])) {
        $db->exec('DELETE FROM `v4_staff_replies` WHERE `id` = ?', [in_int('drop', 0, $_POST)]);
        staff_log('Threw away the saved reply: ' . typed_back($by['title']));
        $said = staff_done('Thrown away.');
    } elseif ($title === '' || $text === '' || strlen($text) > 3000) {
        $said = staff_error($title === '' || $text === '' ? 'Give it a name and some words.' : 'Keep it under 2,000 characters.');
    } elseif ($id === 0 && (int)$db->value('SELECT COUNT(*) FROM `v4_staff_replies`') >= REPLIES_MOST) {
        $said = staff_error('There are ' . REPLIES_MOST . ' already. Throw one away first.');
    } elseif ($id === 0 && !staff_once("reply:{$title}:{$text}", 60)) {
        $said = staff_error('That one is saved already.');
    } else {
        $id > 0 ? $db->exec('UPDATE `v4_staff_replies` SET `title` = ?, `text` = ? WHERE `id` = ?', [$title, $text, $id]) : $db->insert('v4_staff_replies', ['title' => $title, 'text' => $text, 'by' => (int)$userid, 'at' => time()]);
        staff_log(($id > 0 ? 'Changed' : 'Saved') . ' the reply: ' . typed_back($title));
        $said = staff_done('Saved.');
        $id = 0;
        $was = ['title' => '', 'text' => ''];
    }
}
$now = $id > 0 ? $db->row('SELECT * FROM `v4_staff_replies` WHERE `id` = ?', [$id]) : null;
if ($now !== null && $was['title'] === '' && $was['text'] === '') {
    $was = ['title' => typed_back($now['title']), 'text' => typed_back($now['text'])];
}
$token = request_csrf_code('staff_replies');
echo staff_page_head('Saved replies', 'Pick one from the box above an answer. You can still change it before you send it.') . $said;
$rows = '';
foreach (staff_replies() as $r) {
    $mine = (int)$r['by'] === (int)$userid || staff_can(['administrator', 'manage_staff']);
    $rows .= '<li><div><b>' . text_show(typed_back($r['title'])) . '</b><p>' . text_show(typed_back($r['text'])) . '</p></div>' . ($mine ? "<div class='rec-do'><a class='btn ghost' href='staff_replies.php?id={$r['id']}'>Change</a>" . staff_button('staff_replies.php', 'staff_replies', 'Throw away', ['drop' => $r['id']], 'ghost', $token) . '</div>' : '') . '</li>';
}
echo $rows === '' ? "<p class='quiet'>None yet. Save the answer you find yourself typing for the third time.</p>" : "<ol class='rec'>{$rows}</ol>";
echo '<h4>' . ($now !== null ? 'Change it' : 'A new one') . '</h4>' . staff_form('staff_replies.php' . ($now !== null ? "?id={$id}" : ''), 'staff_replies', staff_field('Name', 'title', $was['title']) . staff_field('What it says', 'text', $was['text'], 'textarea'), 'Save it', [], '', $token);
$h->endpage();
