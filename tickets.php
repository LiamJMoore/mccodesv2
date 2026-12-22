<?php
declare(strict_types=1);
/**
 * Trench Wars, engine v4: a player's support tickets.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$id = in_int('id', 0, $_GET);
$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_choice('do', ['open', 'reply', 'close'], '', $_POST);
    if (!verify_csrf_code('ticket', in_str('verf', 64, '', $_POST)) || $do === '') {
        $said = play_expired();
    } elseif ($do === 'open') {
        $r = ticket_open($userid, in_str('topic', 20, '', $_POST), in_str('subject', 300, '', $_POST), in_str('text', 8000, '', $_POST));
        if (is_int($r)) {
            $id = $r;
            $said = play_outcome('win', 'Ticket opened', 'Staff will answer here. You will get an event when they do.');
        } else {
            $said = play_outcome('info', 'Not opened', e($r));
        }
    } elseif ($do === 'reply') {
        $why = ticket_reply($id, $userid, false, in_str('text', 8000, '', $_POST));
        $said = $why === null ? '' : play_outcome('info', 'Not sent', e($why));
    } else {
        $said = ticket_close($id, $userid, false) ? play_outcome('info', 'Ticket closed', 'Glad that is over.') : '';
    }
}
$t = $id ? ticket_get($id, $userid, false) : null;
if ($t !== null) {
    echo "<p class='back'><a href='tickets.php'>All your tickets</a></p>{$said}" . ticket_view($t, $userid, false, 'tickets.php');
    $h->endpage();
    exit;
}
echo "<h3>Support</h3><p class='lede'>Something broken, missing or unfair? Tell staff. Only you and they can read it.</p>{$said}";
$mine = ticket_list($userid, true);
$open = count(array_filter($mine, fn (array $m): bool => $m['status'] !== 'closed'));
if ($mine) {
    echo "<ul class='tk-list'>";
    foreach ($mine as $m) {
        [$status, $tag] = MCC_TICKET_STATUS[$m['status']] ?? ['', ''];
        echo "<li" . ($m['status'] === 'closed' ? " class='shut'" : '') . "><a href='tickets.php?id={$m['id']}'><span><b>" . e($m['subject']) . '</b><small>' . e(MCC_TICKET_TOPICS[$m['topic']] ?? '') . ', ' . talk_ago((int)$m['updated']) . "</small></span><span class='tag{$tag}'>{$status}</span></a></li>";
    }
    echo '</ul>';
}
echo '<h4>Open a ticket</h4>';
if ($open >= MCC_TICKET_OPEN_LIMIT) {
    echo '<p>You have ' . MCC_TICKET_OPEN_LIMIT . ' open already. Close one that is sorted and you can open another.</p>';
} else {
    $topics = '';
    foreach (MCC_TICKET_TOPICS as $k => $label) {
        $topics .= "<label><input type='radio' name='topic' value='{$k}' required /><span>" . e($label) . '</span></label>';
    }
    echo play_form('tickets.php', 'ticket', "<fieldset><legend>What is it about?</legend>{$topics}</fieldset><label for='subject'>In a few words</label><input type='text' id='subject' name='subject' maxlength='100' required />
<label for='text'>What happened</label><textarea id='text' name='text' rows='7' maxlength='" . MCC_TICKET_MAX . "' required aria-describedby='never'></textarea><small id='never'>Say what you did, what you expected and what you got. Never put your password in a ticket: staff will not ask for it.</small><button>Open ticket</button>", ['do' => 'open'], 'tk-open');
}
$h->endpage();
