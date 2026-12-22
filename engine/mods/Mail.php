<?php
declare(strict_types=1);

/**
 * Mail, as conversations. The messages are in the `mail` table the game has always had; a conversation is every message
 * between two players. Every query here names the player whose mail it is, so another player's number in the address or in
 * a form finds nothing.
 *
 * v2 stored a message as HTML (<br /> for a new line). Messages are still stored that way, escaped, because staff and archive
 * pages print them; mailbox_words() turns them back into plain text and escapes them again on the way out, so an old
 * message reads as it did and can carry no tag. Mail is plain text: a web address becomes a link, nothing else is special.
 */
const MCC_MAIL_MAX = 1000;                // characters in a message (v2 allowed 250)
const MCC_MAIL_BURST = [8, 60];           // at most 8 messages a minute
const MCC_MAIL_REPEAT = 60;               // the same words to the same player within this many seconds are one message
const MCC_MAIL_THREADS = 30;              // conversations on a page
const MCC_MAIL_LINES = 40;                // messages on a page

/** Conversations, the latest first: [['who' => id, 'username', 'level', 'laston', 'unread', 'last' => mail row], ...]. */
function mailbox_threads(int $userid, int $page = 1): array
{
    global $db;
    $rows = $db->all('SELECT `t`.`who`, `t`.`last_id`, `t`.`unread`, `u`.`username`, `u`.`level`, `u`.`laston`, `m`.`mail_from`, `m`.`mail_time`, `m`.`mail_text`
        FROM (SELECT `who`, MAX(`mail_id`) AS `last_id`, SUM(`unread`) AS `unread` FROM (
                SELECT `mail_from` AS `who`, `mail_id`, `mail_read` = 0 AS `unread` FROM `mail` WHERE `mail_to` = ?
                UNION ALL SELECT `mail_to`, `mail_id`, 0 FROM `mail` WHERE `mail_from` = ? AND `mail_to` <> ?) AS `a`
              WHERE NOT EXISTS (SELECT 1 FROM `v4_mail_hidden` AS `x` WHERE `x`.`userid` = ? AND `x`.`mail_id` = `a`.`mail_id`)
              GROUP BY `who` ORDER BY `last_id` DESC LIMIT ' . MCC_MAIL_THREADS . ' OFFSET ' . max(0, $page - 1) * MCC_MAIL_THREADS . ') AS `t`
        INNER JOIN `mail` AS `m` ON `m`.`mail_id` = `t`.`last_id` LEFT JOIN `users` AS `u` ON `u`.`userid` = `t`.`who` ORDER BY `t`.`last_id` DESC', [$userid, $userid, $userid, $userid]);
    return $rows;
}

function mailbox_thread_count(int $userid): int
{
    global $db;
    return (int)$db->value('SELECT COUNT(DISTINCT `who`) FROM (SELECT `mail_from` AS `who`, `mail_id` FROM `mail` WHERE `mail_to` = ? UNION ALL SELECT `mail_to`, `mail_id` FROM `mail` WHERE `mail_from` = ?) AS `a`
        WHERE NOT EXISTS (SELECT 1 FROM `v4_mail_hidden` AS `x` WHERE `x`.`userid` = ? AND `x`.`mail_id` = `a`.`mail_id`)', [$userid, $userid, $userid]);
}

/** The messages between a player and another, oldest first. $before: only those older than that id. $with 0 is the game itself. */
function mailbox_lines(int $userid, int $with, int $before = 0, int $limit = MCC_MAIL_LINES): array
{
    global $db;
    $before = $before > 0 ? $before : PHP_INT_MAX;
    return array_reverse($db->all('SELECT * FROM (
            (SELECT * FROM `mail` WHERE `mail_to` = ? AND `mail_from` = ? AND `mail_id` < ? AND `mail_id` NOT IN (SELECT `mail_id` FROM `v4_mail_hidden` WHERE `userid` = ?) ORDER BY `mail_id` DESC LIMIT ' . $limit . ')
            UNION (SELECT * FROM `mail` WHERE `mail_from` = ? AND `mail_to` = ? AND `mail_id` < ? AND `mail_id` NOT IN (SELECT `mail_id` FROM `v4_mail_hidden` WHERE `userid` = ?) ORDER BY `mail_id` DESC LIMIT ' . $limit . ')
        ) AS `m` ORDER BY `mail_id` DESC LIMIT ' . $limit, [$userid, $with, $before, $userid, $userid, $with, $before, $userid]));
}

/** Count the unread again from the messages themselves, so the number in the menu can never drift. */
function mailbox_recount(int $userid): void
{
    global $db;
    $db->exec('UPDATE `users` SET `new_mail` = (SELECT COUNT(*) FROM `mail` WHERE `mail_to` = ? AND `mail_read` = 0) WHERE `userid` = ?', [$userid, $userid]);
}

function mailbox_read(int $userid, int $with): void
{
    global $db;
    if ($db->exec('UPDATE `mail` SET `mail_read` = 1 WHERE `mail_to` = ? AND `mail_from` = ? AND `mail_read` = 0', [$userid, $with]) > 0) {
        mailbox_recount($userid);
    }
}

/** Send a message. $text as typed. Null when sent, or why not (HTML). */
function mailbox_send(int $from, int $to, string $text): ?string
{
    global $db;
    $text = text_clean($text, true);
    if ($text === '') {
        return 'Write something first.';
    }
    if (text_length($text) > MCC_MAIL_MAX) {
        return 'That is ' . number_format(text_length($text)) . ' characters. ' . number_format(MCC_MAIL_MAX) . ' is the most.';
    }
    if ($from === $to) {
        return 'Talking to yourself is free. The mail is for other people.';
    }
    $html = str_replace("\n", '<br />', text_show($text));
    // the bell and the staff log show a subject: the first words, without what they could not print
    $subject = text_show(text_cut(trim((string)preg_replace(['/&#\d+;/', '/\s+/'], ['', ' '], $text)), 50));
    $why = 'That did not go through.';
    $db->attempt(function () use ($db, $from, $to, $html, $subject, &$why) {
        // the sender's own row is the lock: the same letter from several logins goes once
        $me = $db->row('SELECT `mailban`, `fedjail` FROM `users` WHERE `userid` = ? FOR UPDATE', [$from]);
        if ($me === null || (int)$me['mailban'] > 0 || (int)$me['fedjail'] > 0) {
            $why = 'You are not allowed to send mail.';
            return false;
        }
        if ($db->value('SELECT 1 FROM `users` WHERE `userid` = ?', [$to]) === null) {
            $why = 'There is no such player.';
            return false;
        }
        if (talk_ignores($to, $from)) {
            $why = 'They are not taking mail from you.';
            return false;
        }
        $now = time();
        $recent = $db->all('SELECT `mail_to`, `mail_time`, `mail_text` FROM `mail` WHERE `mail_from` = ? ORDER BY `mail_id` DESC LIMIT ' . (MCC_MAIL_BURST[0] + 4), [$from]);
        $burst = 0;
        foreach ($recent as $r) {
            if ((int)$r['mail_to'] === $to && (int)$r['mail_time'] > $now - MCC_MAIL_REPEAT && $r['mail_text'] === $html) {
                $why = null;               // already on its way
                return true;
            }
            $burst += (int)$r['mail_time'] > $now - MCC_MAIL_BURST[1] ? 1 : 0;
        }
        if ($burst >= MCC_MAIL_BURST[0]) {
            $why = 'That is a lot of mail in one minute. Wait a little.';
            return false;
        }
        $db->insert('mail', ['mail_read' => 0, 'mail_from' => $from, 'mail_to' => $to, 'mail_time' => $now, 'mail_subject' => $subject, 'mail_text' => $html]);
        $db->exec('UPDATE `users` SET `new_mail` = `new_mail` + 1 WHERE `userid` = ?', [$to]);
        $why = null;
        return true;
    });
    return $why;
}

/** A message this player sent or was sent, and has not deleted. Null for anybody else's. */
function mailbox_message(int $userid, int $id): ?array
{
    global $db;
    return $db->row('SELECT * FROM `mail` WHERE `mail_id` = ? AND (`mail_to` = ? OR `mail_from` = ?) AND NOT EXISTS (SELECT 1 FROM `v4_mail_hidden` AS `x` WHERE `x`.`userid` = ? AND `x`.`mail_id` = `mail`.`mail_id`)', [$id, $userid, $userid, $userid]);
}

/**
 * Take messages out of one player's box: one message ($id), a conversation ($with), or everything. The other player keeps
 * their copy; when both have deleted a message it is erased. Returns how many went.
 */
function mailbox_delete(int $userid, ?int $id = null, ?int $with = null): int
{
    global $db;
    [$where, $params] = match (true) {
        $id !== null => ['`mail_id` = ? AND (`mail_to` = ? OR `mail_from` = ?)', [$id, $userid, $userid]],
        $with !== null => ['((`mail_to` = ? AND `mail_from` = ?) OR (`mail_from` = ? AND `mail_to` = ?))', [$userid, $with, $userid, $with]],
        default => ['(`mail_to` = ? OR `mail_from` = ?)', [$userid, $userid]],
    };
    return $db->transaction(function () use ($db, $userid, $where, $params) {
        $n = $db->exec("INSERT IGNORE INTO `v4_mail_hidden` (`userid`, `mail_id`) SELECT ?, `mail_id` FROM `mail` WHERE {$where}", array_merge([$userid], $params));
        if ($n > 0) {
            // erase what nobody can see any more: both sides deleted it, or the other side is the game or a player who is gone
            $db->exec("DELETE `mail` FROM `mail` INNER JOIN `v4_mail_hidden` AS `me` ON `me`.`mail_id` = `mail`.`mail_id` AND `me`.`userid` = ?
                LEFT JOIN `users` AS `o` ON `o`.`userid` = IF(`mail`.`mail_from` = ?, `mail`.`mail_to`, `mail`.`mail_from`)
                LEFT JOIN `v4_mail_hidden` AS `them` ON `them`.`mail_id` = `mail`.`mail_id` AND `them`.`userid` = `o`.`userid`
                WHERE `o`.`userid` IS NULL OR `them`.`userid` IS NOT NULL", [$userid, $userid]);
            $db->exec('DELETE `x` FROM `v4_mail_hidden` AS `x` LEFT JOIN `mail` AS `m` ON `m`.`mail_id` = `x`.`mail_id` WHERE `x`.`userid` = ? AND `m`.`mail_id` IS NULL', [$userid]);
            $db->exec('UPDATE `mail` AS `m` INNER JOIN `v4_mail_hidden` AS `x` ON `x`.`mail_id` = `m`.`mail_id` AND `x`.`userid` = ? SET `m`.`mail_read` = 1 WHERE `m`.`mail_to` = ? AND `m`.`mail_read` = 0', [$userid, $userid]);
            mailbox_recount($userid);
        }
        return $n;
    });
}

/** Players whose name starts with (then, if there is room, contains) what was typed. */
function mailbox_find(string $q, int $not, int $limit = 8): array
{
    global $db;
    $q = addcslashes(trim($q), '%_\\');
    if (strlen($q) < 2) {
        return [];
    }
    $rows = $db->all("SELECT `userid`, `username`, `level` FROM `users` WHERE `username` LIKE ? AND `userid` <> ? AND `user_level` > 0 ORDER BY `username` LIMIT {$limit}", [$q . '%', $not]);
    if (count($rows) < $limit && strlen($q) > 2) {
        $rows = array_merge($rows, $db->all("SELECT `userid`, `username`, `level` FROM `users` WHERE `username` LIKE ? AND `username` NOT LIKE ? AND `userid` <> ? AND `user_level` > 0 ORDER BY `username` LIMIT " . ($limit - count($rows)), ['%' . $q . '%', $q . '%', $not]));
    }
    return $rows;
}

/** The player a typed name, or number, means. */
function mailbox_who(string $typed): ?array
{
    global $db;
    $typed = trim($typed);
    $by_name = $typed === '' ? null : $db->row('SELECT `userid`, `username` FROM `users` WHERE `username` = ? ORDER BY `userid` LIMIT 1', [$typed]);
    return $by_name ?? (preg_match('/^\[?(\d{1,9})\]?$/', $typed, $m) ? $db->row('SELECT `userid`, `username` FROM `users` WHERE `userid` = ?', [(int)$m[1]]) : null);
}

/** A stored message as safe HTML. */
function mailbox_words(string $stored): string
{
    $out = '';
    foreach (preg_split('~(https?://[^\s<>"\']+)~i', text_from_html($stored), -1, PREG_SPLIT_DELIM_CAPTURE) as $i => $part) {
        $url = $i % 2 === 1 ? safe_url($part) : '';
        $out .= $url === '' ? nl2br(text_show($part), true) : "<a href='{$url}' rel='nofollow noopener noreferrer' target='_blank'>" . text_show($part) . '</a>';
    }
    return $out;
}

/** The subject of an old message, or '' when it only repeats how the message starts (as it does for messages written now). */
function mailbox_subject(array $m): string
{
    $subject = text_from_html((string)$m['mail_subject']);
    $plain = fn (string $t): string => (string)preg_replace(['/&#\d+;/', '/[^A-Za-z0-9]+/'], '', $t);
    $start = $plain($subject);
    return $subject === '' || $start === '' || str_starts_with($plain(text_from_html((string)$m['mail_text'])), $start) ? '' : text_show($subject);
}
