<?php
// Grew out of MCCodes v2 by Dabomstew & ColdBlooded, used under the MIT licence (see LICENSE).
declare(strict_types=1);
/**
 * LMCodes: the mailbox. The work is in engine/mods/Mail.php.
 *
 *   mailbox.php                          conversations
 *   mailbox.php?with=ID                  one of them
 *   mailbox.php?action=compose[&ID=ID]   write to somebody (with a player's number: the conversation with them)
 *   mailbox.php?find=ab                  names for the "to" box, as JSON
 */
if (isset($_GET['find'])) {
    $nohdr = true;
}
global $db, $ir, $userid, $h;
require_once('globals.php');
if (isset($_GET['find'])) {
    session_write_close();
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    $found = (int)$ir['fedjail'] > 0 ? [] : mailbox_find(in_str('find', 32, '', $_GET), $userid);
    echo json_encode(array_map(fn ($r) => ['id' => (int)$r['userid'], 'name' => mb_convert_encoding((string)$r['username'], 'UTF-8', 'Windows-1252'), 'level' => (int)$r['level']], $found));
    exit;
}
if ((int)$ir['mailban'] > 0) {
    page_stop('No mail for you', 'You are banned from the mail for ' . (int)$ir['mailban'] . ' more ' . ((int)$ir['mailban'] === 1 ? 'day' : 'days') . '.' . ($ir['mb_reason'] !== '' ? ' Reason: ' . text_show(text_from_html($ir['mb_reason'])) : ''), 'ban');
}
// The token lasts for the login: a letter may take longer to write than a single-use token lives, and the box is often open in two tabs.
$form = fn (string $inner, array $hidden, string $class = ''): string => talk_form('mailbox.php', $inner, $hidden, $class);

$action = in_str('action', 12, '', $_GET);
$with = isset($_GET['with']) ? in_int('with', 0, $_GET) : null;
$compose = $action === 'compose';
if ($compose && in_int('ID', 0, $_GET) > 0) {
    $with = in_int('ID', 0, $_GET);
    $compose = false;
}
$said = $draft = $to = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_choice('do', ['send', 'delete', 'drop', 'empty', 'report', 'ignore', 'hear'], '', $_POST);
    $with = isset($_POST['with']) ? in_int('with', 0, $_POST) : null;
    if ($do === 'send') {
        $draft = text_clean(in_str('text', 20000, '', $_POST), true);
        $to = in_str('to', 40, '', $_POST);
    }
    if (!link_token_ok() || $do === '') {
        $said = play_expired();
        $compose = $do === 'send' && $with === null;
    } elseif ($do === 'send') {
        $who = $with !== null ? ['userid' => $with] : mailbox_who($to);
        $npc = $who !== null && (int)$db->value('SELECT `user_level` FROM `users` WHERE `userid` = ?', [$who['userid']], 1) === 0;
        $why = $npc ? 'They are played by the computer, and answer no letters.' : ($who === null ? ($to === '' ? 'Say who it is for.' : 'There is no player called ' . e($to) . '.') : mailbox_send($userid, (int)$who['userid'], in_str('text', 20000, '', $_POST)));
        if ($why === null) {
            $with = (int)$who['userid'];
            $draft = '';
        } else {
            $near = $who === null ? mailbox_find($to, $userid, 5) : [];
            $said = play_outcome('info', 'Not sent', $why . ($near ? ' Did you mean ' . implode(', ', array_map(fn ($n) => "<a href='mailbox.php?with={$n['userid']}'>" . e((string)$n['username']) . '</a>', $near)) . '?' : ''));
            $compose = $with === null;
        }
    } elseif ($do === 'delete') {
        $m = mailbox_message($userid, in_int('id', 0, $_POST));
        $gone = $m !== null && mailbox_delete($userid, (int)$m['mail_id']) === 1;
        $said = play_outcome('info', $gone ? 'Message deleted' : 'That message is not here', $gone ? 'It is out of your mailbox. The other side keeps their copy.' : '');
    } elseif ($do === 'drop' && $with !== null) {
        $n = mailbox_delete($userid, null, $with);
        $said = play_outcome('info', $n > 0 ? 'Conversation deleted' : 'Nothing to delete', $n > 0 ? number_format($n) . ($n === 1 ? ' message is' : ' messages are') . ' out of your mailbox.' : '');
        $with = null;
    } elseif ($do === 'empty') {
        $n = mailbox_delete($userid);
        $said = play_outcome('info', $n > 0 ? 'Mailbox emptied' : 'It was already empty', $n > 0 ? number_format($n) . ($n === 1 ? ' message' : ' messages') . ' deleted.' : '');
        $with = null;
    } elseif ($do === 'report') {
        $m = mailbox_message($userid, in_int('id', 0, $_POST));
        if ($m === null || (int)$m['mail_to'] !== $userid || (int)$m['mail_from'] === 0) {
            $said = play_outcome('info', 'Nothing reported', 'That message is not one you were sent.');
        } else {
            $said = talk_report('mail', (int)$m['mail_id'], $userid, (int)$m['mail_from'], "Mail {$m['mail_id']}, " . date('j M Y H:i', (int)$m['mail_time']) . ': ' . text_from_html($m['mail_text']))
                ? play_outcome('info', 'Reported', 'Staff will read that message. Whoever sent it is not told.') : play_outcome('info', 'Already reported', 'Staff have that one.');
        }
    } elseif ($do === 'ignore' && $with !== null) {
        $why = contact_add('enemies', $userid, $with, 'Ignored in mail');
        $said = play_outcome('info', $why === null ? 'Ignored' : 'Nothing changed', $why === null ? 'They can no longer mail you, and you will not see them in the chat.' : e($why));
    } elseif ($do === 'hear' && $with !== null) {
        $entry = (int)$db->value('SELECT `bl_ID` FROM `blacklist` WHERE `bl_ADDER` = ? AND `bl_ADDED` = ?', [$userid, $with], 0);
        $said = $entry > 0 && contact_remove('enemies', $userid, $entry) ? play_outcome('info', 'Taking their mail again', '') : play_outcome('info', 'Nothing changed', 'You were not ignoring them.');
    }
}

// who the open conversation is with
$other = null;
if ($with !== null) {
    $other = $with === 0 ? ['userid' => 0, 'username' => 'The game', 'level' => 0, 'laston' => 0] : $db->row('SELECT `userid`, `username`, `level`, `laston`, `hospital`, `jail`, `user_level` FROM `users` WHERE `userid` = ?', [$with]);
    $before = in_int('before', 0, $_GET);
    $lines = $with === $userid ? [] : mailbox_lines($userid, $with, $before);
    if ($with === $userid || ($other === null && !$lines)) {
        $said .= play_outcome('info', $with === $userid ? 'That is you' : 'No such player', $with === $userid ? 'Pick somebody else to write to.' : 'Nobody in this game has that number.');
        $with = $other = null;
        $compose = true;
    } else {
        $other ??= ['userid' => $with, 'username' => '', 'level' => 0, 'laston' => 0];
        $npc = $with > 0 && (int)($other['user_level'] ?? 1) === 0;            // a resident, or a fighter from the tent: nobody is there to read a letter
        mailbox_read($userid, $with);
    }
}
$page = max(1, in_int('p', 1, $_GET));
$threads = mailbox_threads($userid, $page);
$pages = $page > 1 || count($threads) === MCC_MAIL_THREADS ? (int)ceil(mailbox_thread_count($userid) / MCC_MAIL_THREADS) : 1;
$open = $with !== null || $compose || in_array($action, ['archive', 'delall'], true);

echo '<h3>Mailbox</h3>' . $said . "<div class='mail" . ($open ? ' reading' : '') . "' data-mail='mailbox.php" . ($with !== null ? "?with={$with}" . ($before > 0 ? "&amp;before={$before}" : '') : ($compose ? '?action=compose' : '')) . "'><section class='mail-list' aria-label='Conversations'><div class='mail-new'><a class='btn' href='mailbox.php?action=compose'>Write to somebody</a><a class='btn ghost' href='contactlist.php'>Contacts</a></div>";
if (!$threads) {
    echo "<p class='quiet mail-none'>No mail. Nobody owes you money, or nobody dares to say so.</p>";
}
echo '<ol>';
people_prime(array_column($threads, 'who'));
foreach ($threads as $t) {
    $id = (int)$t['who'];
    $new = (int)$t['unread'];
    $name = $id === 0 ? 'The game' : people_name($id, $t['username']);
    echo '<li' . ($new > 0 ? " class='unread'" : '') . "><a href='mailbox.php?with={$id}'" . ($id === $with ? " aria-current='true'" : '') . '>' . ($id === 0 ? "<span class='face mail-game'>" . ui_icon('megaphone', 22) . '</span>' : art_face_img($id, 44))
        . "<b>{$name}</b><small>" . notify_ago((int)$t['mail_time']) . '</small><span>' . ((int)$t['mail_from'] === $userid ? '<i>You:</i> ' : '') . text_show(text_cut((string)preg_replace('/\s+/', ' ', text_from_html($t['mail_text'])), 80)) . '</span>' . ($new > 0 ? "<em class='nav-badge'>{$new} new</em>" : '') . '</a></li>';
}
echo '</ol>' . talk_pager($page, $pages, fn (int $n): string => "mailbox.php?p={$n}")
    . "<p class='mail-foot'><a href='mailbox.php?action=archive'>Download it all</a>" . ($threads ? " <a href='mailbox.php?action=delall'>Delete it all</a>" : '') . '</p></section>';

echo "<section class='mail-open' aria-label='" . ($with !== null ? 'Conversation' : 'Message') . "'>" . ($open ? "<a class='mail-back' href='mailbox.php'>&larr; All mail</a>" : '');
if ($with !== null) {
    $face = $with === 0 ? "<span class='face mail-game'>" . ui_icon('megaphone', 24) . '</span>' : "<a href='viewuser.php?u={$with}' tabindex='-1' aria-hidden='true'>" . art_face_img($with, 48) . '</a>';
    $ignored = $with > 0 && talk_ignores($userid, $with);
    echo "<header class='mail-who'>{$face}<div><b>" . ($with === 0 ? 'The game' : "<a href='viewuser.php?u={$with}'>" . people_name($with, $other['username']) . '</a>') . '</b><small>'
        . ($with === 0 ? 'Notices from the city' : "Level {$other['level']}, " . ($npc ? 'played by the computer' : ((int)$other['laston'] > time() - MCC_ONLINE_SECONDS ? 'online now' : 'last seen ' . talk_ago((int)$other['laston'])))) . "</small></div><details class='mail-more' id='mail-more'><summary>Manage</summary><div>"
        . ($with > 0 && !$npc ? $form("<button name='do' value='" . ($ignored ? "hear' class='ghost'>Take their mail again" : "ignore' class='ghost'>Ignore them") . '</button>', ['with' => $with]) . "<a class='btn ghost' href='contactlist.php?action=add&amp;ID={$with}'>Add to contacts</a>" : '')
        . $form("<button name='do' value='drop' class='danger'>Delete conversation</button>", ['with' => $with]) . '</div></details></header>' . ($npc && !$lines ? '' : "<ol class='mail-lines' data-mail-lines tabindex='0' aria-label='Messages'>");
    if (count($lines) === MCC_MAIL_LINES) {
        echo "<li class='mail-earlier'><a class='btn ghost' href='mailbox.php?with={$with}&amp;before={$lines[0]['mail_id']}'>Earlier messages</a></li>";
    }
    if (!$lines && !$npc) {
        echo "<li class='mail-day'>" . ($before > 0 ? 'That is the start of it.' : 'You have not written to each other yet.') . '</li>';
    }
    $day = '';
    foreach ($lines as $m) {
        $on = date('j F Y', (int)$m['mail_time']);
        if ($on !== $day) {
            $day = $on;
            echo "<li class='mail-day'>" . ($on === date('j F Y') ? 'Today' : ($on === date('j F Y', time() - 86400) ? 'Yesterday' : $on)) . '</li>';
        }
        $mine = (int)$m['mail_from'] === $userid;
        $subject = mailbox_subject($m);
        echo "<li class='" . ($mine ? 'mine' : 'theirs') . "'><div class='mail-slip'>" . ($subject !== '' ? "<b>{$subject}</b>" : '') . '<p>' . mailbox_words($m['mail_text']) . "</p></div><div class='mail-meta'><time datetime='" . date('c', (int)$m['mail_time']) . "' title='" . date('j F Y, g:i a', (int)$m['mail_time']) . "'>" . date('g:i a', (int)$m['mail_time']) . '</time>'
            . $form("<button name='do' value='delete' class='linkish'>Delete</button>" . ($mine || $with === 0 ? '' : "<button name='do' value='report' class='linkish'>Report</button>"), ['with' => $with, 'id' => $m['mail_id']]) . '</div></li>';
    }
    echo $npc && !$lines ? '' : '</ol>';
    if ($before > 0) {
        echo "<p><a class='btn ghost' href='mailbox.php?with={$with}'>Latest messages</a></p>";
    } elseif ($npc) {
        echo "<p>They are played by the computer, and answer no letters. <a href='viewuser.php?u={$with}'>See them</a>, or <a href='userlist.php'>write to a player</a>.</p>";
    } elseif ($with > 0 && $other['username'] !== '') {
        echo ($ignored ? "<p class='quiet'>You are ignoring them, so they cannot answer.</p>" : '')
            . $form("<label for='mail-text' class='mail-label'>Your message</label><textarea id='mail-text' name='text' rows='2' placeholder='Write back' required>" . text_show($draft) . "</textarea><button name='do' value='send'>Send</button>", ['with' => $with], 'mail-say');
    } else {
        echo "<p class='quiet'>" . ($with === 0 ? 'Nobody reads replies to these.' : 'They have left the game. There is nobody to write to.') . '</p>';
    }
} elseif ($compose) {
    $contacts = array_filter(contact_rows('contacts', $userid), 'real_person');
    echo '<h4>Write to somebody</h4>';
    if ($contacts) {
        echo "<ul class='mail-people' aria-label='Your contacts'>";
        foreach (array_slice($contacts, 0, 24) as $c) {
            echo "<li><a href='mailbox.php?with={$c['userid']}'>" . art_face_img((int)$c['userid'], 40) . '<span>' . e((string)$c['username']) . '</span></a></li>';
        }
        echo '</ul>';
    }
    echo $form("<label for='mail-to'>To</label><div class='mail-to'><input type='text' id='mail-to' name='to' value='" . text_show($to) . "' maxlength='40' autocomplete='off' autocapitalize='off' spellcheck='false' placeholder='A name, or a player number' required data-mail-find /></div>
        <label for='mail-text'>Message</label><textarea id='mail-text' name='text' rows='7' required>" . text_show($draft) . "</textarea><button name='do' value='send' class='big'>Send</button>", [], 'mail-write');
} elseif ($action === 'archive') {
    echo "<h4>Download it all</h4><p>A page you can keep, with everything still in your mailbox.</p><p class='mail-two'><a class='btn' href='dlarchive.php?a=inbox'>What you were sent</a><a class='btn ghost' href='dlarchive.php?a=outbox'>What you sent</a></p>";
} elseif ($action === 'delall') {
    echo '<h4>Delete it all</h4><p>Every message, sent and received, goes from your mailbox. There is no undo.</p>' . $form("<button name='do' value='empty' class='danger'>Delete every message</button> <a class='btn ghost' href='mailbox.php'>Keep it</a>", [], 'mail-two');
} else {
    echo talk_empty('mail', 'Pick a conversation', "Or <a href='mailbox.php?action=compose'>write to somebody</a>.");
}
echo '</section></div>';
$h->endpage();
