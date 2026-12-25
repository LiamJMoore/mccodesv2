<?php
declare(strict_types=1);
/**
 * LMCodes: the chat. What a room is and who may do what is in engine/mods/Chat.php.
 *
 *   chat.php?room=all|city|gang            the page
 *   chat.php?after=ID&room=..&key=..       new messages as JSON, asked for every few seconds by js/page/chat.js
 *   POST chat.php?json=1                   the same forms as the page, answered as JSON
 *
 * The two JSON answers start the way api.php does: no header, no menu, and the session let go of at once, so a poll never
 * holds up the player's other requests.
 */
if (isset($_GET['after']) || isset($_GET['json'])) {
    $nohdr = true;
    $MCC_BOOT = 'public';
    require __DIR__ . '/engine/boot.php';
    global $db, $set, $ir, $userid;
    $chat_say = function (int $status, array $body): never {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        array_walk_recursive($body, function (&$v) {
            $v = is_string($v) ? mb_convert_encoding($v, 'UTF-8', 'Windows-1252') : $v;
        });
        echo json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
        exit;
    };
    $userid = !empty($_SESSION['loggedin']) ? (int)($_SESSION['userid'] ?? 0) : 0;
    $tk_ok = link_token_ok();
    $tk = link_token();
    session_write_close();
    if (schema_behind()) {
        schema_upgrade();
    }
    $ir = $userid > 0 ? chat_player($userid) : null;
    if ($ir === null || (int)$ir['force_logout'] > 0) {
        $chat_say(401, ['ok' => false, 'why' => 'You are logged out.']);
    }
    if ((int)$ir['fedjail'] > 0) {
        $chat_say(403, ['ok' => false, 'why' => 'You are in federal jail.']);
    }
    if (((string)($set['city_closed'] ?? '') === '1' || city_shut_page('chat.php') !== '') && staff_member($userid) === null) {
        $chat_say(403, ['ok' => false, 'why' => 'Staff have closed the chat for now.']);
    }
    $which = in_choice('room', ['all', 'city', 'gang', 'staff'], 'all', $_GET);
    $room = chat_rooms($ir)[$which] ?? null;
    if (isset($_GET['json'])) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$tk_ok) {
            $chat_say(403, ['ok' => false, 'why' => 'This page has expired. Reload it and try again.']);
        }
        if (isset($_POST['do'])) {
            $r = chat_act($ir, in_str('do', 12, '', $_POST), $_POST, chat_staff($userid));
            $chat_say(200, ['ok' => $r['ok'], 'title' => $r['title'], 'text' => $r['text'], 'hide' => $r['hide'] ?? [], 'by' => $r['by'] ?? 0]);
        }
        $r = chat_post($userid, $which, in_str('text', 6000, '', $_POST), in_str('nonce', 32, '', $_POST), in_str('key', 12, '', $_POST));
        if (isset($r['why'])) {
            $chat_say(200, ['ok' => false, 'why' => $r['why']]);
        }
        $line = array_values(array_filter(chat_after($room['key'], $userid, $r['id'] - 1, 200), fn ($m) => (int)$m['id'] === $r['id']));
        $chat_say(200, ['ok' => true, 'id' => $r['id'], 'html' => $line ? chat_line($line[0], $userid, $which, chat_staff($userid), $tk) : '']);
    }
    if ($room === null || $room['key'] !== in_str('key', 12, '', $_GET)) {
        $chat_say(200, ['ok' => false, 'moved' => true, 'why' => $room === null ? 'You are not in this room any more.' : 'You have moved.']);
    }
    $after = in_int('after', 0, $_GET);
    $new = chat_after($room['key'], $userid, $after);
    $out = ['ok' => true, 'last' => $new ? (int)end($new)['id'] : $after, 'messages' => [], 'gone' => []];
    foreach ($new as $m) {
        if ((int)$m['kind'] === 1) {
            $out['gone'][] = (int)$m['ref'];
        } else {
            $out['messages'][] = ['id' => (int)$m['id'], 'html' => chat_line($m, $userid, $which, chat_staff($userid), $tk)];
        }
    }
    if (!isset($_GET['quiet']) && ($new || isset($_GET['here']))) {
        chat_seen($userid, $room['key']);          // "quiet" is a page in a background tab: it has not been read
    }
    if (isset($_GET['here'])) {
        $out['here'] = chat_here($room['key'], $userid);
        $out['barred'] = chat_barred($ir);
        if ((int)$ir['laston'] < time() - 60) {
            $db->exec('UPDATE `users` SET `laston` = ? WHERE `userid` = ?', [time(), $userid]);          // sitting in the chat is being online
        }
    }
    $chat_say(200, $out);
}

global $db, $ir, $userid, $h;
require_once('globals.php');
$me = chat_player($userid);
$rooms = chat_rooms($me);
$staff = chat_staff($userid);
$which = in_choice('room', ['all', 'city', 'gang', 'staff', 'reported'], 'all', $_GET);
$said = '';
$draft = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // the page without a script: the same work, answered with the page
    if (!link_token_ok()) {
        $said = play_expired();
        $draft = text_clean(in_str('text', 6000, '', $_POST));
    } elseif (isset($_POST['do'])) {
        $r = chat_act($me, in_str('do', 12, '', $_POST), $_POST, $staff);
        $said = play_outcome($r['ok'] ? 'win' : 'info', $r['title'], $r['text']);
        $me = chat_player($userid);
    } else {
        $r = chat_post($userid, $which, in_str('text', 6000, '', $_POST), in_str('nonce', 32, '', $_POST), in_str('key', 12, '', $_POST));
        if (isset($r['why'])) {
            $said = play_outcome('info', 'Not sent', $r['why']);
            $draft = text_clean(in_str('text', 6000, '', $_POST));
        }
    }
}
$tk = link_token();
$unread = chat_unread(['userid' => $userid, 'location' => $me['location'], 'gang' => $me['gang']]);
echo '<h3>Chat</h3><nav class="tabs chat-tabs" aria-label="Rooms">';
foreach (['all' => 'users', 'city' => 'map', 'gang' => 'flag', 'staff' => 'shield'] as $w => $icon) {
    if (isset($rooms[$w])) {
        echo "<a href='chat.php?room={$w}' data-room='{$w}'" . ($w === $which ? " class='on' aria-current='page'" : '') . '>' . ui_icon($icon, 16) . "<span>{$rooms[$w]['name']}</span>" . "<em class='chat-new'" . ($w !== $which && !empty($unread[$w]) ? '' : ' hidden') . '>new</em></a>';
    }
}
$reported = $staff['delete'] || $staff['mute'];
echo ($reported ? "<a href='chat.php?room=reported'" . ($which === 'reported' ? " class='on' aria-current='page'" : '') . '>' . ui_icon('alert', 16) . '<span>Reported</span></a>' : '') . '</nav>' . $said;

if ($which === 'reported') {
    if (!$reported) {
        page_stop('Staff only', 'Reported messages are for staff with the right role.', 'shield', 'chat.php', 'Back to the chat');
    }
    $list = chat_reported();
    echo $list ? "<ol class='chat-log chat-reported'>" : talk_empty('check', 'Nothing reported', 'Messages players report in the last two weeks wait here until you delete them.');
    foreach ($list as $m) {
        $m['colour'] = '';
        echo "<li class='chat-why'>" . (['a' => 'Everyone', 'c' => 'A city room', 'g' => 'A gang room', 's' => 'The staff room'][$m['room'][0]] ?? '') . ', reported ' . ((int)$m['times'] === 1 ? 'once' : "by {$m['times']} players") . ', ' . talk_when((int)$m['reported']) . '</li>'
            . chat_line($m, $userid, 'reported', $staff, $tk);
    }
    echo $list ? '</ol>' : '';
    $mutes = $staff['mute'] ? $db->all('SELECT `m`.*, `u`.`username` FROM `v4_chat_mutes` AS `m` INNER JOIN `users` AS `u` ON `u`.`userid` = `m`.`userid` WHERE `m`.`until` > ? ORDER BY `m`.`until` LIMIT 100', [time()]) : [];
    if ($mutes) {
        echo "<h4>Muted now</h4><ul class='chat-muted'>";
        foreach ($mutes as $m) {
            echo "<li><a href='viewuser.php?u={$m['userid']}'>" . e($m['username']) . '</a> <span>' . chat_span((int)$m['until'] - time()) . ' left' . ($m['reason'] !== '' ? ', ' . text_show($m['reason']) : '') . '</span>'
                . "<form action='chat.php?room=reported' method='post' data-play><input type='hidden' name='tk' value='{$tk}' /><input type='hidden' name='who' value='{$m['userid']}' /><button name='do' value='unmute' class='ghost'>Lift</button></form></li>";
        }
        echo '</ul>';
    }
    $h->endpage();
    exit;
}

$room = $rooms[$which] ?? null;
if ($room === null) {
    if ($which === 'gang') {
        page_stop('No gang, no gang room', 'This room is for the people who have your back. You need some first.', 'flag', 'gangcentral.php', 'Find a gang');
    }
    if ($which === 'staff') {
        page_stop('Staff only', 'Behind this door is a kettle and a list of names.', 'shield', 'chat.php', 'Back to the chat');
    }
    page_stop('You are between cities', 'The city room opens when you arrive.', 'plane', 'chat.php', 'Talk to everyone');
}
$list = chat_after($room['key'], $userid);
chat_seen($userid, $room['key']);
$here = chat_here($room['key'], (int)$userid);
$barred = chat_barred($me);
$last = $list ? (int)end($list)['id'] : 0;
$ignoring = $db->all('SELECT `u`.`userid`, `u`.`username` FROM `blacklist` AS `b` INNER JOIN `users` AS `u` ON `u`.`userid` = `b`.`bl_ADDED` WHERE `b`.`bl_ADDER` = ? ORDER BY ' . real_first_sql('u') . ', `u`.`username`', [$userid]);
echo "<div class='chat' data-chat data-room='{$which}' data-key='{$room['key']}' data-last='{$last}' data-tk='{$tk}' data-max='" . MCC_CHAT_MAX . "' data-group='" . MCC_CHAT_GROUP . "'>
<section class='chat-main' aria-label='Messages'><ol class='chat-log' id='chat-log' role='log' aria-live='polite' tabindex='0'>";
$prev = null;
foreach ($list as $m) {
    echo chat_line($m, $userid, $which, $staff, $tk, $prev);
    $prev = $m;
}
echo '</ol><p class="chat-quiet"' . ($list ? ' hidden' : '') . '>' . ['all' => 'Nobody has said a word yet. Go first.', 'city' => 'Quiet streets. Say something and see who is around.', 'gang' => 'Your gang has nothing to say. Give them a job.', 'staff' => 'Nobody has left word. Only staff can read this room.'][$which] . "</p>
<button type='button' class='chat-jump' hidden>New messages</button><p class='chat-state' role='status' hidden></p>";
if ($barred !== null) {
    echo "<p class='chat-barred'>" . ui_icon('ban', 18) . "<span>{$barred}</span></p>";
}
echo "<form class='chat-say' action='chat.php?room={$which}' method='post'" . ($barred !== null ? ' hidden' : '') . "><input type='hidden' name='tk' value='{$tk}' /><input type='hidden' name='key' value='{$room['key']}' /><input type='hidden' name='nonce' value='" . bin2hex(random_bytes(8)) . "' />
<label for='chat-text' class='chat-label'>Say something to " . ($which === 'all' ? 'everyone' : $room['name']) . "</label><textarea id='chat-text' name='text' rows='1' maxlength='" . MCC_CHAT_MAX * 2 . "' placeholder='Say something' enterkeyhint='send'>" . text_show($draft) . "</textarea><span class='chat-left' aria-live='polite' hidden></span><button type='submit'>Send</button></form></section>
<aside class='chat-side'><p>{$room['about']}</p><h4>Here now <span class='chat-count'>{$here['count']}</span></h4><ul class='chat-here'>{$here['html']}</ul>
<details class='chat-help'><summary>How it works</summary><p>Write @name to ring somebody's bell. The three dots by a message let you report it or stop hearing from whoever wrote it.</p></details>";
if ($ignoring) {
    echo "<details class='chat-help' id='chat-ignoring'><summary>Ignoring " . count($ignoring) . '</summary><ul>';
    foreach ($ignoring as $p) {
        echo '<li><span>' . e($p['username']) . "</span><form action='chat.php?room={$which}' method='post' data-play><input type='hidden' name='tk' value='{$tk}' /><input type='hidden' name='who' value='{$p['userid']}' /><button name='do' value='hear' class='ghost'>Hear them</button></form></li>";
    }
    echo '</ul></details>';
}
echo '</aside></div>';
$h->endpage();
