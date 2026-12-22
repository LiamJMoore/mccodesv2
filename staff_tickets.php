<?php
declare(strict_types=1);
/**
 * Trench Wars, engine v4: staff, support tickets (engine/mods/Tickets.php). The queue, and one conversation with what is worth
 * knowing about the player beside it.
 */
global $db, $userid, $h;
require_once('sglobals.php');

const TICKET_STATES = ['waiting' => ['Waiting on staff', 'gold'], 'answered' => ['Answered', 'good'], 'closed' => ['Closed', '']];

function ticket_state(string $status): string
{
    [$words, $class] = TICKET_STATES[$status] ?? [$status, ''];
    return "<span class='tag {$class}'>" . e($words) . '</span>';
}

$id   = in_int('id', 0, $_GET);
$said = '';
$kept = '';
if (staff_sent('ticket', $said)) {
    $do = in_choice('do', ['reply', 'close'], '', $_POST);
    if ($do === 'reply') {
        $text = in_str('text', 8000, '', $_POST);
        $why  = null;
        // the same reply from two logins at once is one reply; and a refused one is forgotten, so it can be sent again
        $sent = $db->attempt(function () use ($id, $userid, $text, &$why): bool {
            $why = staff_once("ticket:{$id}:{$text}", 120) ? ticket_reply($id, (int)$userid, true, $text) : 'That reply has already been sent.';
            return $why === null;
        });
        if ($sent) {
            staff_log("Replied to support ticket #{$id}");
            $said = play_outcome('win', 'Reply sent', 'The player has an event telling them so.');
        } else {
            $said = staff_error((string)$why);
            $kept = $text;
        }
    } elseif ($do === 'close') {
        if (ticket_close($id, (int)$userid, true)) {
            staff_log("Closed support ticket #{$id}");
            $said = play_outcome('win', 'Ticket closed', 'The player can open another if it comes back.');
        } else {
            $said = staff_error('That ticket is already closed.');
        }
    }
}

$t = $id > 0 ? ticket_get($id, (int)$userid, true) : null;
if ($t !== null) {
    $of   = (int)$t['userid'];
    $p    = $db->row('SELECT `level`, `laston`, `signedup`, `fedjail`, `mailban`, `forumban` FROM `users` WHERE `userid` = ?', [$of]);
    $past = (int)$db->value('SELECT COUNT(*) FROM `v3_tickets` WHERE `userid` = ? AND `id` <> ?', [$of, $id]);
    echo "<nav class='staff-crumb'><a href='staff_tickets.php'>All tickets</a></nav><h3>" . staff_text($t['subject']) . "</h3><p class='lede'>Ticket {$id}, about " . lcfirst(e(MCC_TICKET_TOPICS[$t['topic']] ?? $t['topic'])) . '. Opened ' . date('j F Y, H:i', (int)$t['opened']) . '. ' . ticket_state($t['status']) . '</p>'
        . $said . "<div class='tk'><div class='tk-talk'><ol>";
    foreach (ticket_posts($id) as $m) {
        $staff = (int)$m['staff'] === 1;
        echo "<li class='" . ($staff ? 'staff' : 'them') . "'>" . art_face_img((int)$m['author'], 40) . '<div><b>' . ($m['username'] === null ? 'Deleted' : staff_text($m['username'])) . '</b> <small>' . ($staff ? 'Staff, ' : '') . date('j M, H:i', (int)$m['at']) . '</small><p>' . staff_text($m['text'], true) . '</p></div></li>';
    }
    echo '</ol>';
    if ($t['status'] === 'closed') {
        echo "<p class='quiet'>This ticket is closed.</p>";
    } else {
        $token = request_csrf_code('ticket');
        echo staff_form("staff_tickets.php?id={$id}", 'ticket', staff_field('Your reply', 'text', $kept, 'textarea', 'The player sees it signed "Staff", without your name. Up to ' . number_format(MCC_TICKET_MAX) . ' characters.'), 'Send the reply', ['do' => 'reply'], '', $token)
            . staff_button("staff_tickets.php?id={$id}", 'ticket', 'Close this ticket', ['do' => 'close'], 'ghost', $token);
    }
    echo "</div><aside class='tk-who'><h4>" . staff_who($of, $t['username']) . '</h4>';
    if ($p !== null) {
        $marks = array_filter([(int)$p['fedjail'] > 0 ? 'In federal jail' : '', (int)$p['mailban'] > 0 ? 'Banned from mail' : '', (int)$p['forumban'] > 0 ? 'Banned from the forums' : '']);
        echo '<dl><div><dt>Level</dt><dd>' . number_format((int)$p['level']) . '</dd></div><div><dt>Joined</dt><dd>' . date('j M Y', (int)$p['signedup']) . '</dd></div><div><dt>Last seen</dt><dd>' . ((int)$p['laston'] > 0 ? health_ago(time() - (int)$p['laston']) : 'Never')
            . "</dd></div><div><dt>Other tickets</dt><dd>{$past}</dd></div></dl>" . ($marks ? "<p><span class='tag bad'>" . implode("</span> <span class='tag bad'>", $marks) . '</span></p>' : '');
        echo staff_can(['administrator', 'manage_users']) ? "<a href='staff_ledger.php?u={$of}'>Their ledger</a><a href='staff_users.php?action=edituser&amp;XID={$of}'>Edit the account</a>" : '';
    }
    echo '</aside></div>';
    $h->endpage();
    exit;
}
if ($id > 0) {
    $said .= staff_error('There is no ticket with that number.');
}
$closed = isset($_GET['closed']);
$rows   = [];
foreach (ticket_list(null, $closed, 200) as $m) {
    $rows[] = ["<a class='tk-open' href='staff_tickets.php?id={$m['id']}'>" . staff_text($m['subject']) . '</a>', staff_who($m['userid'], $m['username']), e(MCC_TICKET_TOPICS[$m['topic']] ?? ''), ticket_state($m['status']), health_ago(time() - (int)$m['updated'])];
}
$n = ticket_waiting();
echo staff_page_head('Support tickets', $n === 0 ? 'Nobody is waiting for an answer.' : ($n === 1 ? 'One player is' : number_format($n) . ' players are') . ' waiting for an answer. The longest wait is at the top.') . $said
    . "<nav class='tabs'><a href='staff_tickets.php'" . ($closed ? '' : " class='on' aria-current='page'") . ">Open</a><a href='staff_tickets.php?closed=1'" . ($closed ? " class='on' aria-current='page'" : '') . '>Closed too</a></nav>'
    . staff_table(['Subject', 'Player', 'About', 'Status', 'Last word'], $rows, 'No tickets.');
$h->endpage();
