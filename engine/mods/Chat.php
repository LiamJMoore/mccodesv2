<?php
declare(strict_types=1);

/**
 * Chat: one room for the whole game, one for the city a player is standing in, one for their gang.
 *
 * Who may read a room is worked out from the player's row on every request, never from what the page says: leave a gang
 * and the next poll, three seconds later, is refused. Messages are plain text. The page and the poll print a message with
 * the same function (chat_line), so there is one place where text becomes HTML.
 */
const MCC_CHAT_MAX = 300;                 // characters in a message; an emoji counts as one
const MCC_CHAT_BURST = [5, 10];           // at most 5 messages in 10 seconds
const MCC_CHAT_REPEAT = 60;               // seconds before a player can say the same thing again
const MCC_CHAT_SHOW = 60;                 // messages shown when a room opens
const MCC_CHAT_KEEP = 20000;              // messages kept, over all rooms
const MCC_CHAT_MENTIONS = 3;              // names one message can call
const MCC_CHAT_RING_WAIT = 240;           // seconds between two bells for the same player, whoever calls them
const MCC_CHAT_HERE = 75;                 // seconds after their page last asked that a player still counts as in the room
const MCC_CHAT_LATELY = 8;                // players seen lately who are named beside the room for everyone
const MCC_CHAT_GROUP = 180;               // messages by one player within this many seconds share one heading
const MCC_CHAT_MUTES = [10 => '10 minutes', 60 => '1 hour', 1440 => '1 day', 10080 => '1 week'];
const MCC_CHAT_CAN_DELETE = ['manage_forums', 'manage_punishments'];     // staff permissions, any one of them
const MCC_CHAT_CAN_MUTE = 'manage_punishments';

/** Everything the chat needs to know about a player, in one query. Null if there is no such account. */
function chat_player(int $userid): ?array
{
    global $db;
    $now = time();
    return $db->row('SELECT `u`.`userid`, `u`.`username`, `u`.`location`, `u`.`gang`, `u`.`mailban`, `u`.`mb_reason`, `u`.`fedjail`, `u`.`force_logout`, `u`.`laston`, `c`.`cityname`, `g`.`gangNAME`,
            `m`.`until` AS `muted_until`, `m`.`reason` AS `muted_why`, `t`.`arrives`
        FROM `users` AS `u` LEFT JOIN `cities` AS `c` ON `c`.`cityid` = `u`.`location` LEFT JOIN `gangs` AS `g` ON `g`.`gangID` = `u`.`gang` AND `u`.`gang` > 0
        LEFT JOIN `v4_chat_mutes` AS `m` ON `m`.`userid` = `u`.`userid` AND `m`.`until` > ? LEFT JOIN `v3_travel` AS `t` ON `t`.`userid` = `u`.`userid` AND `t`.`arrives` > ?
        WHERE `u`.`userid` = ?', [$now, $now, $userid]);
}

/**
 * The rooms this player may be in now: ['all' => ['key' => 'all', 'name' => ..., 'about' => ...], 'city' => ..., 'gang' => ...].
 * 'key' is the room itself ("c3", "g12"): it changes when they travel or change gang, and that is how an open page finds out.
 * Names are HTML.
 */
function chat_rooms(array $u): array
{
    $out = ['all' => ['key' => 'all', 'name' => 'Everyone', 'about' => 'The whole game reads this.']];
    if (empty($u['arrives']) && $u['cityname'] !== null) {
        $out['city'] = ['key' => 'c' . (int)$u['location'], 'name' => text_show($u['cityname']), 'about' => 'Only players in this city. Travel, and you leave the room.'];
    }
    if ((int)$u['gang'] > 0 && $u['gangNAME'] !== null) {
        $out['gang'] = ['key' => 'g' . (int)$u['gang'], 'name' => gang_show($u['gangNAME']), 'about' => 'Only members of your gang.'];
    }
    if (staff_member((int)$u['userid']) !== null) {
        $out['staff'] = ['key' => 'staff', 'name' => 'Staff', 'about' => 'Only the staff can read this.'];
    }
    return $out;
}

/** Why this player may not post, in HTML, or null if they may. */
function chat_barred(array $u): ?string
{
    return match (true) {
        (int)$u['fedjail'] > 0 => 'You are in federal jail. Nobody can hear you.',
        (int)$u['mailban'] > 0 => 'You are banned from mail and chat for ' . (int)$u['mailban'] . ' more ' . ((int)$u['mailban'] === 1 ? 'day' : 'days') . '.' . ($u['mb_reason'] !== '' ? ' Reason: ' . text_show(text_from_html($u['mb_reason'])) : ''),
        !empty($u['muted_until']) => 'Staff have muted you for another ' . chat_span((int)$u['muted_until'] - time()) . '. You can still read.' . ($u['muted_why'] !== '' ? ' Reason: ' . text_show($u['muted_why']) : ''),
        default => null,
    };
}

/** "8 minutes", "3 hours", "2 days": rounded up, so it never says 0. */
function chat_span(int $seconds): string
{
    [$n, $word] = $seconds > 172800 ? [(int)ceil($seconds / 86400), 'day'] : ($seconds > 5400 ? [(int)ceil($seconds / 3600), 'hour'] : [max(1, (int)ceil($seconds / 60)), 'minute']);
    return "{$n} {$word}" . ($n === 1 ? '' : 's');
}

/** The names a message calls: [id => username], for players who exist. A name may hold spaces, so "@Big Tony hello" tries the longest first. */
function chat_mentions(string $text): array
{
    global $db;
    preg_match_all('/(?<![A-Za-z0-9_])@([A-Za-z0-9_]{2,31}(?: [A-Za-z0-9_]{1,29}){0,2})/', $text, $found);
    $tries = [];
    foreach (array_slice(array_unique($found[1]), 0, MCC_CHAT_MENTIONS) as $said) {
        $words = explode(' ', $said);
        for ($n = count($words), $options = []; $n > 0; $n--) {
            $options[] = strtolower(implode(' ', array_slice($words, 0, $n)));
        }
        $tries[] = $options;
    }
    if (!$tries) {
        return [];
    }
    $names = array_values(array_unique(array_merge(...$tries)));
    $known = [];
    foreach ($db->all('SELECT `userid`, `username` FROM `users` WHERE `username` IN (' . implode(',', array_fill(0, count($names), '?')) . ')', $names) as $r) {
        $known[strtolower((string)$r['username'])] ??= $r;
    }
    $out = [];
    foreach ($tries as $options) {
        foreach ($options as $name) {
            if (isset($known[$name])) {
                $out[(int)$known[$name]['userid']] = (string)$known[$name]['username'];
                break;
            }
        }
    }
    return $out;
}

/**
 * Say something. $which is 'all', 'city' or 'gang'; $expect is the room the page thought it was showing, so a player who
 * has just been moved does not say in one city what they meant for another. $nonce names this one message: sent again with
 * the same nonce (a lost answer, a second try) it is the same message, not a second one.
 * Returns ['id' => new id] or ['why' => HTML].
 */
function chat_post(int $userid, string $which, string $text, string $nonce = '', string $expect = ''): array
{
    global $db;
    $text = text_clean($text);
    $nonce = preg_match('/^[A-Za-z0-9]{8,32}$/', $nonce) ? $nonce : null;
    if ($text === '') {
        return ['why' => 'Write something first.'];
    }
    if (text_length($text) > MCC_CHAT_MAX) {
        return ['why' => 'That is ' . text_length($text) . ' characters. ' . MCC_CHAT_MAX . ' is the most.'];
    }
    $tags = chat_mentions($text);
    $out = ['why' => 'That did not go through.'];
    $fresh = false;
    $room = null;
    $db->attempt(function () use ($db, $userid, $which, $text, $nonce, $expect, $tags, &$out, &$fresh, &$room) {
        // the player's own row is the lock: messages from several logins take turns, and nobody changes gang halfway
        $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $u = chat_player($userid);
        $room = $u === null ? null : (chat_rooms($u)[$which] ?? null);
        if ($room === null || ($expect !== '' && $expect !== $room['key'])) {
            $out = ['why' => 'You are not in that room any more. Nothing was sent.'];
            return false;
        }
        if ($nonce !== null && ($had = $db->value('SELECT `id` FROM `v4_chat` WHERE `userid` = ? AND `nonce` = ?', [$userid, $nonce])) !== null) {
            $out = ['id' => (int)$had];
            return true;
        }
        if (($why = chat_barred($u)) !== null) {
            $out = ['why' => $why];
            return false;
        }
        $now = time();
        $recent = 0;
        foreach ($db->all('SELECT `at`, `text` FROM `v4_chat` WHERE `userid` = ? AND `kind` = 0 ORDER BY `id` DESC LIMIT 12', [$userid]) as $r) {
            $recent += (int)$r['at'] > $now - MCC_CHAT_BURST[1] ? 1 : 0;
            if ((int)$r['at'] > $now - MCC_CHAT_REPEAT && strcasecmp((string)$r['text'], $text) === 0) {
                $out = ['why' => 'You just said that.'];
                return false;
            }
        }
        if ($recent >= MCC_CHAT_BURST[0]) {
            $out = ['why' => 'Slow down. Give it a few seconds.'];
            return false;
        }
        $keep = '';
        foreach ($tags as $id => $name) {
            $keep .= ($keep === '' ? '' : ';') . "{$id}:{$name}";
        }
        $out = ['id' => $db->insert('v4_chat', ['room' => $room['key'], 'userid' => $userid, 'at' => $now, 'nonce' => $nonce, 'tags' => $keep, 'text' => $text])];
        return $fresh = true;
    });
    if ($fresh) {
        chat_ring($userid, $tags, $which, $room);
        if ($out['id'] % 500 === 0) {
            $db->exec('DELETE FROM `v4_chat` WHERE `id` < ?', [$out['id'] - MCC_CHAT_KEEP]);
            $db->exec('DELETE FROM `v4_chat_seen` WHERE `at` < ?', [time() - 30 * 86400]);
            $db->exec('DELETE FROM `v4_chat_mutes` WHERE `until` < ?', [time()]);
        }
    }
    return $out;
}

/** Where a notice can send you: key => [address, what the way there is called, true if a repeat replaces the one before]. Nothing else can be linked to. */
const MCC_CHAT_DOORS = [
    'war' => ['yourgang.php?action=warview', 'The war room'],
    'chair' => ['yourgang.php?action=chair', 'The chair'],
    'table' => ['yourgang.php?action=table', 'The table'],
    'orders' => ['yourgang.php?action=orders', 'The orders'],
    'made' => ['yourgang.php?action=made', 'The room'],
    'ladder' => ['yourgang.php?action=ladder', 'The ladder'],
    'jobs' => ['yourgang.php?action=crimes', 'The operation'],
    'siege' => ['siege.php', 'The plan'],
    'convoy' => ['convoy.php', 'The road'],
    'turf' => ['turf.php#cities', 'The cities'],
    'aim' => ['turf.php#aim', 'How it stands', true],
    'roll' => ['yourgang.php', 'The roll', true],
];
const MCC_CHAT_FOLD = 6 * 3600;

/** A line from the game itself in a room ('g12' is the chat of gang 12): something that happened to everybody there. Nobody said it, so nobody can be answered or reported for it. $door is a key of MCC_CHAT_DOORS: a way there, after the words. */
function chat_notice(string $room, string $text, string $door = ''): void
{
    global $db;
    if (isset(MCC_CHAT_DOORS[$door][2])) {
        // the same sort of news again, with nothing said in between, takes the place of the last
        $last = $db->row('SELECT `id`, `kind`, `tags`, `at` FROM `v4_chat` WHERE `room` = ? AND `kind` IN (0, 2) AND `gone` = 0 ORDER BY `id` DESC LIMIT 1', [$room]);
        if ($last !== null && (int)$last['kind'] === 2 && $last['tags'] === $door && (int)$last['at'] > time() - MCC_CHAT_FOLD
            && $db->exec('UPDATE `v4_chat` SET `gone` = 1 WHERE `id` = ? AND `gone` = 0', [(int)$last['id']]) === 1) {
            $db->insert('v4_chat', ['room' => $room, 'kind' => 1, 'ref' => (int)$last['id'], 'userid' => 0, 'at' => time()]);          // and open pages take it away
        }
    }
    $db->insert('v4_chat', ['room' => $room, 'kind' => 2, 'userid' => 0, 'at' => time(), 'tags' => $door, 'text' => text_cut($text, 160)]);
}

/** Ring the bell of the players a message names: only those who can read the room, do not ignore the sender, and have not been rung lately. */
function chat_ring(int $from, array $tags, string $which, array $room): void
{
    global $db;
    unset($tags[$from]);
    if (!$tags) {
        return;
    }
    $sender = (string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$from], '');
    foreach ($db->all('SELECT `userid`, `location`, `gang` FROM `users` WHERE `user_level` > 0 AND `userid` IN (' . implode(',', array_fill(0, count($tags), '?')) . ')', array_keys($tags)) as $r) {
        $to = (int)$r['userid'];
        if (($which === 'city' && $room['key'] !== 'c' . (int)$r['location']) || ($which === 'gang' && $room['key'] !== 'g' . (int)$r['gang']) || ($which === 'staff' && staff_member($to) === null) || talk_ignores($to, $from)) {
            continue;
        }
        // one row per player, moved on only when it is old enough: two callers at the same moment ring once
        $now = time();
        if ($db->exec('INSERT IGNORE INTO `v4_chat_rings` (`userid`, `at`) VALUES (?, ?)', [$to, $now]) !== 1
            && $db->exec('UPDATE `v4_chat_rings` SET `at` = ? WHERE `userid` = ? AND `at` <= ?', [$now, $to, $now - MCC_CHAT_RING_WAIT]) !== 1) {
            continue;
        }
        event_add($to, "<a href='viewuser.php?u={$from}'>" . e($sender) . "</a> called your name in <a href='chat.php?room={$which}'>" . ($which === 'all' ? 'the chat' : ($which === 'gang' ? 'the gang chat' : ($which === 'staff' ? 'the staff room' : 'the city chat'))) . '</a>.');
    }
}

/** Messages of a room after an id, oldest first, without those of players the reader ignores. A row of kind 1 says message `ref` is gone; one of kind 2 is a notice (chat_notice()). */
function chat_after(string $room, int $reader, int $after = 0, int $limit = MCC_CHAT_SHOW): array
{
    global $db;
    return array_reverse($db->all('SELECT `m`.`id`, `m`.`kind`, `m`.`ref`, `m`.`userid`, `m`.`at`, `m`.`nonce`, `m`.`tags`, `m`.`text`, `u`.`username`, `p`.`value` AS `colour`
        FROM `v4_chat` AS `m` LEFT JOIN `users` AS `u` ON `u`.`userid` = `m`.`userid` LEFT JOIN `v3_perks` AS `p` ON `p`.`userid` = `m`.`userid` AND `p`.`perk` = \'name_colour\'
        WHERE `m`.`room` = ? AND `m`.`id` > ? AND `m`.`gone` = 0' . ($after === 0 ? ' AND `m`.`kind` <> 1' : '') . '
        AND `m`.`userid` NOT IN (SELECT `bl_ADDED` FROM `blacklist` WHERE `bl_ADDER` = ?)
        ORDER BY `m`.`id` DESC LIMIT ' . max(1, min($limit, 200)), [$room, $after, $reader]));
}

/** A message's words as HTML: escaped first, then each called name becomes a link. */
function chat_words(string $text, string $tags, int $reader = 0): string
{
    $html = text_show($text);
    $ids = [];
    foreach (array_filter(explode(';', $tags)) as $t) {
        [$id, $name] = explode(':', $t, 2) + [1 => ''];
        if ($name !== '') {
            $ids[strtolower($name)] = (int)$id;
        }
    }
    if (!$ids) {
        return $html;
    }
    uksort($ids, fn ($a, $b) => strlen((string)$b) <=> strlen((string)$a));
    $names = implode('|', array_map(fn ($n) => preg_quote((string)$n, '/'), array_keys($ids)));
    return (string)preg_replace_callback("/(?<![A-Za-z0-9_])@({$names})(?![A-Za-z0-9_])/i", function (array $m) use ($ids, $reader): string {
        $id = $ids[strtolower($m[1])];
        return "<a class='at" . ($id === $reader ? ' at-you' : '') . "' href='viewuser.php?u={$id}'>@{$m[1]}</a>";
    }, $html);
}

/**
 * One message. $m is a row from chat_after(); $staff is ['delete' => bool, 'mute' => bool]; $prev the message above it, so a run
 * of messages by one player has one heading. $tk is the login's link token, for the buttons that work without a script.
 */
function chat_line(array $m, int $reader, string $which, array $staff, string $tk, ?array $prev = null): string
{
    $id = (int)$m['id'];
    $by = (int)$m['userid'];
    if ((int)$m['kind'] === 2) {
        $door = MCC_CHAT_DOORS[(string)$m['tags']] ?? null;
        return "<li id='chat-{$id}' class='notice' data-id='{$id}' data-by='0' data-at='{$m['at']}'><p class='chat-words'>" . text_show((string)$m['text']) . ($door === null ? '' : " <a href='{$door[0]}'>{$door[1]}</a>") . " <time datetime='" . date('c', (int)$m['at']) . "'>" . date('H:i', (int)$m['at']) . '</time></p></li>';
    }
    $mine = $by === $reader;
    $same = $prev !== null && (int)$prev['userid'] === $by && (int)$m['at'] - (int)$prev['at'] < MCC_CHAT_GROUP;
    $name = $m['username'] === null ? 'Someone who left' : e((string)$m['username']);
    $worn = staff_name($by, $name);
    $colour = in_array($m['colour'] ?? '', MCC_PERK_COLOURS, true) ? " style='color:{$m['colour']}'" : '';
    $words = chat_words((string)$m['text'], (string)$m['tags'], $reader);
    $menu = '';
    if (!$mine) {
        $menu = "<button type='button' class='ghost' data-reply='" . e((string)$m['username']) . "' hidden>Reply</button><button name='do' value='report' class='ghost'>Report to staff</button><button name='do' value='ignore' class='ghost'>Ignore {$name}</button>";
        if ($staff['mute']) {
            $menu .= "<span class='chat-mute'><select name='minutes' aria-label='Mute for'>";
            foreach (MCC_CHAT_MUTES as $n => $label) {
                $menu .= "<option value='{$n}'>{$label}</option>";
            }
            $menu .= "</select><input type='text' name='reason' maxlength='120' placeholder='Reason' aria-label='Reason' /><button name='do' value='mute' class='danger'>Mute</button></span>";
        }
    }
    if ($staff['delete']) {
        $menu .= "<button name='do' value='delete' class='danger'>Delete message</button>";
    }
    $menu = $menu === '' ? '' : "<details class='chat-more'><summary aria-label='More about this message'><span aria-hidden='true'>&middot;&middot;&middot;</span></summary><form action='chat.php?room={$which}' method='post' data-chat-act><input type='hidden' name='tk' value='{$tk}' /><input type='hidden' name='id' value='{$id}' />{$menu}</form></details>";
    return "<li id='chat-{$id}' class='" . ($same ? 'same ' : '') . ($mine ? 'mine ' : '') . (str_contains($words, 'at-you') ? 'for-you' : '') . "' data-id='{$id}' data-by='{$by}' data-at='{$m['at']}'" . ($mine && $m['nonce'] !== null ? " data-n='" . e($m['nonce']) . "'" : '') . '>'
        . "<a class='chat-face' href='viewuser.php?u={$by}' tabindex='-1' aria-hidden='true'>" . art_face_img($by, 36) . "</a><p class='chat-head'><a href='viewuser.php?u={$by}'" . ($worn === null ? $colour : '') . '>' . ($worn ?? $name) . "</a> <time datetime='" . date('c', (int)$m['at']) . "'>" . date('H:i', (int)$m['at']) . "</time></p><p class='chat-text'>{$words}</p>{$menu}</li>";
}

/** The last thing said in a room, or told to it (chat_notice()): news waits for you like words do. Two ends of an index, so a long history costs nothing. */
const MCC_CHAT_LAST = '(SELECT GREATEST((SELECT COALESCE(MAX(`id`), 0) FROM `v4_chat` WHERE `room` = ? AND `kind` = 0), (SELECT COALESCE(MAX(`id`), 0) FROM `v4_chat` WHERE `room` = ? AND `kind` = 2)))';

/** Remember that a player has read the room to its end, and that they are here. */
function chat_seen(int $userid, string $room): void
{
    global $db;
    $db->exec('INSERT INTO `v4_chat_seen` (`userid`, `room`, `last_id`, `at`) VALUES (?, ?, ' . MCC_CHAT_LAST . ', ?)
        ON DUPLICATE KEY UPDATE `last_id` = GREATEST(`v4_chat_seen`.`last_id`, VALUES(`last_id`)), `at` = VALUES(`at`)', [$userid, $room, $room, $room, time()]);
}

/** Who has the room open now, as HTML list items: everybody but the reader, who knows. In the room for everyone, those who have been in the city lately follow, so that nobody takes an empty room for an empty city. 'count' is '' when the reader is alone. */
function chat_here(string $room, int $me, int $limit = 40): array
{
    global $db;
    $rows = $db->all('SELECT `u`.`userid`, `u`.`username`, `u`.`level` FROM `v4_chat_seen` AS `s` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` WHERE `s`.`room` = ? AND `s`.`at` > ? AND `s`.`userid` <> ? ORDER BY `u`.`username` LIMIT ' . $limit, [$room, time() - MCC_CHAT_HERE, $me]);
    $html = '';
    foreach ($rows as $r) {
        $html .= "<li><a href='viewuser.php?u={$r['userid']}'>" . art_face_img((int)$r['userid'], 28) . '<span>' . (staff_name((int)$r['userid'], e((string)$r['username'])) ?? e((string)$r['username'])) . "</span><small>Level {$r['level']}</small></a></li>";
    }
    $html = $html !== '' ? $html : "<li class='chat-alone'>Only you, just now. What you say is kept for whoever comes next.</li>";
    $late = '';
    foreach ($room === 'all' && count($rows) < MCC_CHAT_LATELY ? players_lately($me, MCC_CHAT_LATELY) : [] as $r) {
        if (!in_array($r['userid'], array_column($rows, 'userid'))) {
            $late .= "<li class='late'><a href='viewuser.php?u={$r['userid']}'>" . art_face_img((int)$r['userid'], 28) . '<span>' . (staff_name((int)$r['userid'], e((string)$r['username'])) ?? e((string)$r['username'])) . '</span><small>'
                . ((int)$r['laston'] > time() - MCC_ONLINE_SECONDS ? "<b>In the city</b>" : talk_ago((int)$r['laston'])) . '</small></a></li>';
        }
    }
    return ['count' => count($rows) ?: '', 'html' => $html . ($late === '' ? '' : "<li class='chat-late'>Lately about</li>{$late}")];
}

/** Which of the player's rooms hold something they have not read: ['all' => true, 'city' => false, ...]. One query. $u needs userid, location, gang. */
function chat_unread(array $u): array
{
    global $db;
    $rooms = ['all' => 'all', 'city' => 'c' . (int)$u['location']] + ((int)$u['gang'] > 0 ? ['gang' => 'g' . (int)$u['gang']] : []) + (staff_member((int)$u['userid']) !== null ? ['staff' => 'staff'] : []);
    $sql = $params = [];
    foreach ($rooms as $which => $key) {
        $sql[] = "SELECT '{$which}' AS `which`, " . MCC_CHAT_LAST . " > (SELECT COALESCE(MAX(`last_id`), 0) FROM `v4_chat_seen` WHERE `userid` = ? AND `room` = ?) AS `new`";
        array_push($params, $key, $key, (int)$u['userid'], $key);
    }
    $out = [];
    foreach ($db->all(implode(' UNION ALL ', $sql), $params) as $r) {
        $out[$r['which']] = (int)$r['new'] === 1;
    }
    return $out;
}

/** A message this player can see: in a room they are in, or, for staff, one somebody has reported. */
function chat_message(array $u, int $id, bool $staff): ?array
{
    global $db;
    $m = $db->row('SELECT `m`.*, `u`.`username` FROM `v4_chat` AS `m` LEFT JOIN `users` AS `u` ON `u`.`userid` = `m`.`userid` WHERE `m`.`id` = ? AND `m`.`kind` = 0 AND `m`.`gone` = 0', [$id]);
    if ($m === null || in_array($m['room'], array_column(chat_rooms($u), 'key'), true)) {
        return $m;
    }
    return $staff && $db->value("SELECT 1 FROM `v4_talk_reports` WHERE `kind` = 'chat' AND `ref` = ? LIMIT 1", [$id]) !== null ? $m : null;
}

/** Take a message down. Pages that have the room open hear of it with their next poll. The words stay in the staff log. */
function chat_delete(array $m, string $why = ''): bool
{
    global $db;
    return $db->attempt(function () use ($db, $m) {
        if ($db->exec('UPDATE `v4_chat` SET `gone` = 1 WHERE `id` = ? AND `kind` = 0 AND `gone` = 0', [(int)$m['id']]) !== 1) {
            return false;
        }
        $db->insert('v4_chat', ['room' => $m['room'], 'kind' => 1, 'ref' => (int)$m['id'], 'userid' => 0, 'at' => time()]);
        stafflog_add('Deleted a chat message by ' . e((string)$m['username']) . " [{$m['userid']}]: " . text_show(text_cut((string)$m['text'], 80)));
        return true;
    });
}

/** Stop a player posting for a while. Null when done, or why not. $minutes 0 lifts it. */
function chat_mute(int $staff, int $who, int $minutes, string $reason): ?string
{
    global $db;
    $t = $db->row('SELECT `userid`, `username`, (SELECT COUNT(*) FROM `users_roles` AS `r` WHERE `r`.`userid` = `u`.`userid` AND `r`.`staff_role` > 0) AS `staff` FROM `users` AS `u` WHERE `userid` = ?', [$who]);
    if ($t === null) {
        return 'There is no such player.';
    }
    if ($minutes === 0) {
        if ($who === $staff && !check_access('administrator')) {
            return 'Somebody else has to lift a punishment of your own.';
        }
        return $db->transaction(function () use ($db, $staff, $who, $t): ?string {
            $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$who]);
            if (($why = pardon_wrong('mute', $who)) !== '') {
                return $why;
            }
            if ($db->exec('DELETE FROM `v4_chat_mutes` WHERE `userid` = ?', [$who]) === 1) {
                $db->exec("UPDATE `v4_staff_acts` SET `undone` = ?, `undone_by` = ? WHERE `target` = ? AND `kind` = 'mute' AND `undone` = 0", [time(), $staff, $who]);
                stafflog_add('Lifted the chat mute on ' . e((string)$t['username']) . " [{$who}]");
            }
            return null;
        });
    }
    if (!isset(MCC_CHAT_MUTES[$minutes])) {
        return 'Pick how long for.';
    }
    if ($who === $staff || (int)$t['staff'] > 0) {
        return 'Staff cannot be muted.';
    }
    // the rest is staff_do()'s: the rank's limit, the line in the staff log, and the decision the player can appeal
    return staff_do('mute', $t, $minutes, $reason);
}

/**
 * Do what a button on a message asks. Returns ['ok' => bool, 'title' => , 'text' => HTML, 'hide' => ids of messages to take off the page, 'by' => a player whose messages go].
 * The caller has checked the token. $u is the chat_player() row.
 */
function chat_act(array $u, string $do, array $post, array $staff): array
{
    global $db;
    $me = (int)$u['userid'];
    $no = fn (string $why): array => ['ok' => false, 'title' => 'Nothing changed', 'text' => $why];
    if ($do === 'hear') {
        $entry = (int)$db->value('SELECT `bl_ID` FROM `blacklist` WHERE `bl_ADDER` = ? AND `bl_ADDED` = ?', [$me, in_int('who', 0, $post)], 0);
        return $entry > 0 && contact_remove('enemies', $me, $entry) ? ['ok' => true, 'title' => 'You can hear them again', 'text' => 'Their messages are back.'] : $no('You were not ignoring them.');
    }
    if ($do === 'unmute') {
        if (!$staff['mute']) {
            return $no('That is for staff.');
        }
        $why = chat_mute($me, in_int('who', 0, $post), 0, '');
        return $why === null ? ['ok' => true, 'title' => 'Mute lifted', 'text' => 'They can talk again.'] : $no($why);
    }
    $m = chat_message($u, in_int('id', 0, $post), $staff['delete'] || $staff['mute']);
    if ($m === null) {
        return $no('That message is gone.');
    }
    $name = e((string)$m['username']);
    if (in_array($do, ['report', 'ignore'], true) && (int)$m['userid'] === $me) {
        return $no('That is your own message.');
    }
    if ($do === 'report') {
        $where = ['a' => 'everyone', 'c' => 'city', 'g' => 'gang', 's' => 'staff'][$m['room'][0]] ?? '';
        return talk_report('chat', (int)$m['id'], $me, (int)$m['userid'], "Chat message {$m['id']} ({$where} room, " . date('j M Y H:i', (int)$m['at']) . '): ' . $m['text'], proof_around((int)$m['id'], (string)$m['room']))
            ? ['ok' => true, 'title' => 'Reported', 'text' => 'Staff will see the message, who wrote it, and the few lines around it. They will not tell ' . $name . '.'] : $no('You have already reported that.');
    }
    if ($do === 'ignore') {
        $why = contact_add('enemies', $me, (int)$m['userid'], 'Ignored in chat');
        return $why === null || str_contains($why, 'already') ? ['ok' => true, 'title' => "Ignoring {$name}", 'text' => 'You will not see their messages, and they cannot ring you or mail you. Undo it under &ldquo;Ignoring&rdquo;.', 'by' => (int)$m['userid']] : $no($why);
    }
    if ($do === 'delete') {
        if (!$staff['delete']) {
            return $no('That is for staff.');
        }
        return chat_delete($m) ? ['ok' => true, 'title' => 'Message deleted', 'text' => 'It is off every screen within a few seconds.', 'hide' => [(int)$m['id']]] : $no('That message is gone.');
    }
    if ($do === 'mute') {
        if (!$staff['mute']) {
            return $no('That is for staff.');
        }
        $why = chat_mute($me, (int)$m['userid'], in_int('minutes', 0, $post), in_str('reason', 1000, '', $post));
        return $why === null ? ['ok' => true, 'title' => "{$name} is muted", 'text' => 'For ' . MCC_CHAT_MUTES[in_int('minutes', 0, $post)] . '. They have been told.'] : $no($why);
    }
    return $no('Pick something to do.');
}

/** What this player may do as staff. Two permission checks: call it once. */
function chat_staff(int $userid): array
{
    return once("chat_staff_{$userid}", fn () => ['delete' => check_access(MCC_CHAT_CAN_DELETE, $userid), 'mute' => check_access(MCC_CHAT_CAN_MUTE, $userid)]);
}

/** Reported messages that are still up, newest first, for staff. */
function chat_reported(int $limit = 40): array
{
    global $db;
    return $db->all("SELECT `m`.*, `u`.`username`, COUNT(*) AS `times`, MAX(`r`.`at`) AS `reported` FROM `v4_talk_reports` AS `r` INNER JOIN `v4_chat` AS `m` ON `m`.`id` = `r`.`ref` AND `m`.`kind` = 0 AND `m`.`gone` = 0
        LEFT JOIN `users` AS `u` ON `u`.`userid` = `m`.`userid` WHERE `r`.`kind` = 'chat' AND `r`.`at` > ? GROUP BY `m`.`id` ORDER BY `reported` DESC LIMIT {$limit}", [time() - 14 * 86400]);
}
