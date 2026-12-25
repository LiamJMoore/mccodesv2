<?php
declare(strict_types=1);

/**
 * The forums: who may read and write where, posting, editing and moderating, and turning what players type into HTML.
 *
 * There are three kinds of forum (`ff_auth`): public, staff (needs use_staff_forums) and gang (its members, and
 * moderators to keep order). Every way of reaching a post asks forum_may_read() about the forum the post is really
 * in, never the one named in the address. Posting locks the topic first, so a topic that is locked a moment before a
 * reply arrives takes no reply, and a reply sent twice is posted once.
 *
 * Titles and subjects are stored escaped; v2 stored them with tags stripped. forum_text() reads both.
 */
const MCC_FORUM_PAGE = 20;                 // posts to a page; the st= in old links counts posts in twenties
const MCC_FORUM_TOPICS = 30;               // topics to a page
const MCC_FORUM_NEWS = 1;                  // the forum only moderators start topics in
const MCC_FORUM_TEXT_MAX = 30000;          // fits the column even if every letter is an accented one
const MCC_FORUM_TITLE_MAX = 120;
const MCC_FORUM_AGAIN = 60;                // seconds in which the same words in the same place are taken for a double click
const MCC_FORUM_RANKS = [0 => 'Inactive', 3 => 'Absolute Newbie', 7 => 'Newbie', 12 => 'Beginner', 18 => 'Not Experienced', 25 => 'Rookie', 50 => 'Average', 100 => 'Good', 200 => 'Very Good', 350 => 'Greater Than Average',
    500 => 'Experienced', 750 => 'Highly Experienced', 1200 => 'Honoured', 1800 => 'Highly Honoured', 2500 => 'Respect King', 5000 => 'True Champion'];

/* ---- who may do what ---- */

function forum_is_mod(): bool
{
    return once('forum_mod', fn (): bool => check_access('manage_forums'));
}

function forum_is_staff(): bool
{
    return once('forum_staff', fn (): bool => check_access('use_staff_forums'));
}

function forum_is_theirs(array $forum, array $me): bool
{
    return (int)$me['gang'] > 0 && (int)$me['gang'] === (int)$forum['ff_owner'];
}

function forum_may_read(array $forum, array $me): bool
{
    return match ($forum['ff_auth']) {
        'public' => true,
        'gang' => forum_is_theirs($forum, $me) || forum_is_mod(),
        default => forum_is_staff(),
    };
}

/** Moderators can read a gang's forum, but only its members talk there. */
function forum_may_post(array $forum, array $me): bool
{
    return forum_may_read($forum, $me) && ($forum['ff_auth'] !== 'gang' || forum_is_theirs($forum, $me));
}

function forum_may_start(array $forum, array $me): bool
{
    return forum_may_post($forum, $me) && ((int)$forum['ff_id'] !== MCC_FORUM_NEWS || $forum['ff_auth'] !== 'public' || forum_is_mod());
}

/** Players edit their own posts while the topic is open and they can still get into the forum; moderators edit any. */
function forum_may_edit(array $post, array $topic, array $forum, array $me): bool
{
    return forum_may_read($forum, $me) && (forum_is_mod() || ((int)$post['fp_poster_id'] === (int)$me['userid'] && (int)$topic['ft_locked'] === 0));
}

/* ---- words ---- */

/** A stored title, subject, name or description as plain words. */
function forum_plain(?string $stored): string
{
    return html_entity_decode(strip_tags((string)$stored), ENT_QUOTES, 'ISO-8859-1');
}

/** The same, safe to print. */
function forum_text(?string $stored): string
{
    return e(forum_plain($stored));
}

function forum_rank_name(int $posts): string
{
    $name = MCC_FORUM_RANKS[0];
    foreach (MCC_FORUM_RANKS as $from => $rank) {
        $name = $posts >= $from ? $rank : $name;
    }
    return $name;
}

/**
 * A picture in a post. v2 fetched each one from the game's own server every time the post was shown, which let a
 * player point the server at any address. The address is checked for shape and left to the reader's browser.
 * $src is what the player typed, or the match array from the bbcode engine.
 */
function forum_image(string|array $src): string
{
    $src = is_array($src) ? (string)($src[1] ?? '') : $src;
    $url = safe_url(str_starts_with(strtolower($src), 'http') ? $src : 'https://' . $src);
    $path = strtolower((string)parse_url(html_entity_decode($url, ENT_QUOTES, 'ISO-8859-1'), PHP_URL_PATH));
    if ($url === '' || !str_starts_with($url, 'https://') || !preg_match('/\.(gif|jpe?g|png|webp)$/', $path)) {
        return 'invalid image';
    }
    $title = htmlspecialchars(basename($path), ENT_QUOTES, 'ISO-8859-1');
    return "<img src='{$url}' title='{$title}' alt='{$title}' loading='lazy' referrerpolicy='no-referrer' />";
}

/** What a player typed in a post or a signature, as HTML. The page needs class/class_bbcode.php and a check_image(). */
function forum_html(string $typed): string
{
    // [userbox]5[/userbox] was handed to a function that could not take it, and stopped the whole topic from opening
    $text = $typed;
    do {                                                       // again, until there is none: taking one out can leave another where it was
        $text = (string)preg_replace('~\[/?userbox\]~i', '', $text, -1, $n);
    } while ($n > 0);
    $html = (string)bbcode::getInstance()->bbcode_parse($text);
    // the engine's own labels, said more quietly; the words cannot come from the player, whose < is escaped by now
    $html = (string)preg_replace(["~<div class='quotetop'>QUOTE \((.*?)\)</div>~", "~<div class='quotetop'>QUOTE</div>~", "~<div class='codetop'>CODE</div>~"],
        ["<div class='quotetop'>$1 wrote</div>", "<div class='quotetop'>Quote</div>", "<div class='codetop'>Code</div>"], $html);
    return $html === '' && trim($text) !== '' ? nl2br(e($text)) : forum_balance($html);
}

/**
 * Close every tag that was left open and drop every closing tag that closes nothing, so that no order of [quote],
 * [ul] and the rest can end the box the post is in and spill over the page.
 */
function forum_balance(string $html): string
{
    $open = [];
    $out = '';
    foreach (preg_split('~(</?[a-z][^>]*>)~i', $html, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [] as $i => $bit) {
        if ($i % 2 === 0) {
            $out .= $bit;
            continue;
        }
        preg_match('~^<(/?)([a-z]+)~i', $bit, $m);
        $tag = strtolower($m[2]);
        if (in_array($tag, ['br', 'hr', 'img'], true)) {
            $out .= $m[1] === '' ? $bit : '';
        } elseif ($m[1] === '') {
            if ($tag === 'li' && end($open) === 'li') {        // [*] never closes the one before
                $out .= '</' . array_pop($open) . '>';
            }
            $open[] = $tag;
            $out .= $bit;
        } elseif (in_array($tag, $open, true)) {
            do {
                $closing = array_pop($open);
                $out .= "</{$closing}>";
            } while ($closing !== $tag);
        }
    }
    return $out . implode('', array_map(fn (string $t): string => "</{$t}>", array_reverse($open)));
}

/** A post's words ready to go in the reply box, without the quotes that were inside them. */
function forum_quote(string $name, string $text): string
{
    do {
        $text = (string)preg_replace('~\[quote(?:=[^\]]*)?\](?:(?!\[quote).)*?\[/quote\]~is', '', $text, -1, $n);
    } while ($n > 0);
    return '[quote=' . str_replace(['[', ']'], '', $name) . ']' . trim($text) . "[/quote]\n";
}

/* ---- reading ---- */

function forum_get(int $id): ?array
{
    global $db;
    return $id > 0 ? $db->row('SELECT * FROM `forum_forums` WHERE `ff_id` = ?', [$id]) : null;
}

/** A topic if this player may read it: [topic, forum], or null whether it is missing or simply not theirs to know about. */
function forum_open_topic(int $id, array $me): ?array
{
    global $db;
    $topic = $id > 0 ? $db->row('SELECT * FROM `forum_topics` WHERE `ft_id` = ?', [$id]) : null;
    $forum = $topic === null ? null : forum_get((int)$topic['ft_forum_id']);
    return $forum !== null && forum_may_read($forum, $me) ? [$topic, $forum] : null;
}

/** A post if this player may read it, with the topic and forum it is really in: [post, topic, forum], or null. */
function forum_open_post(int $id, array $me): ?array
{
    global $db;
    $post = $id > 0 ? $db->row('SELECT * FROM `forum_posts` WHERE `fp_id` = ?', [$id]) : null;
    $place = $post === null ? null : forum_open_topic((int)$post['fp_topic_id'], $me);
    return $place === null ? null : [$post, ...$place];
}

/** The forums this player can read: ['public' => [...], 'gang' => [...], 'staff' => [...]]. */
function forum_list(array $me): array
{
    global $db;
    $out = ['public' => [], 'gang' => [], 'staff' => []];
    foreach ($db->all("SELECT * FROM `forum_forums` WHERE `ff_auth` IN ('public', 'staff') OR (`ff_auth` = 'gang' AND `ff_owner` = ? AND `ff_owner` > 0) ORDER BY `ff_id`", [(int)$me['gang']]) as $f) {
        if (forum_may_read($f, $me)) {
            $out[$f['ff_auth']][] = $f;
        }
    }
    return $out;
}

function forum_topics(int $forum, int $offset): array
{
    global $db;
    return $db->all('SELECT * FROM `forum_topics` WHERE `ft_forum_id` = ? ORDER BY `ft_pinned` DESC, `ft_last_time` DESC, `ft_id` DESC LIMIT ' . MCC_FORUM_TOPICS . ' OFFSET ' . max(0, $offset), [$forum]);
}

/** A page of posts, each with its author as they are now (null columns if the player is gone). */
function forum_posts(int $topic, int $offset, int $reader = 0): array
{
    global $db;
    return $db->all('SELECT `p`.*, EXISTS (SELECT 1 FROM `blacklist` WHERE `bl_ADDER` = ? AND `bl_ADDED` = `p`.`fp_poster_id`) AS `blocked`, `u`.`userid`, `u`.`username`, `u`.`level`, `u`.`posts`, `u`.`laston`, `u`.`donatordays`, `u`.`forums_avatar`, `u`.`forums_signature` FROM `forum_posts` AS `p` LEFT JOIN `users` AS `u` ON `u`.`userid` = `p`.`fp_poster_id`
                     WHERE `p`.`fp_topic_id` = ? ORDER BY `p`.`fp_time`, `p`.`fp_id` LIMIT ' . MCC_FORUM_PAGE . ' OFFSET ' . max(0, $offset), [$reader, $topic]);
}

function forum_count_posts(int $topic): int
{
    global $db;
    return (int)$db->value('SELECT COUNT(*) FROM `forum_posts` WHERE `fp_topic_id` = ?', [$topic]);
}

/** Where a post is: the address of its page of the topic, and its place on it. */
function forum_post_url(array $post): string
{
    global $db;
    $before = (int)$db->value('SELECT COUNT(*) FROM `forum_posts` WHERE `fp_topic_id` = ? AND (`fp_time` < ? OR (`fp_time` = ? AND `fp_id` < ?))', [(int)$post['fp_topic_id'], (int)$post['fp_time'], (int)$post['fp_time'], (int)$post['fp_id']]);
    return "forums.php?viewtopic={$post['fp_topic_id']}&st=" . intdiv($before, MCC_FORUM_PAGE) * MCC_FORUM_PAGE . "#p{$post['fp_id']}";
}

/* ---- writing: always lock the player, then the topic, then the post, so that two requests cannot each wait for the other ---- */

/** The topic a post is in, looked up before the transaction starts so that everything read inside it is current. */
function forum_topic_of(int $post): int
{
    global $db;
    return (int)$db->value('SELECT `fp_topic_id` FROM `forum_posts` WHERE `fp_id` = ?', [$post], 0);
}

function forum_refuse(string $why): never
{
    throw new DomainException($why);
}

/** Do all of it or none: ['ok' => true, ...what $do returned], or ['ok' => false, 'why' => sentence]. */
function forum_act(callable $do): array
{
    global $db;
    try {
        return ['ok' => true] + (array)$db->transaction($do);
    } catch (DomainException $no) {
        return ['ok' => false, 'why' => $no->getMessage()];
    }
}

/** The player's name as it is stored beside their posts: HTML, red for a donator. */
function forum_signed(array $me): string
{
    $name = e($me['username']);
    return (int)$me['donatordays'] > 0 ? "<span style=\"color: red;\">{$name}</span>" : $name;
}

function forum_check_text(string $text): void
{
    if (trim($text) === '') {
        forum_refuse('There are no words in it.');
    }
    if (strlen($text) > MCC_FORUM_TEXT_MAX) {
        forum_refuse('That is too long. ' . number_format(MCC_FORUM_TEXT_MAX) . ' characters is the most a post can hold.');
    }
}

function forum_title(string $typed): string
{
    if (strlen($typed) > MCC_FORUM_TITLE_MAX) {
        forum_refuse('Keep titles under ' . MCC_FORUM_TITLE_MAX . ' characters.');
    }
    return gang_fit($typed, 150);
}

/** Put a post in a topic and bring every count and "latest post" up to date. Call with the topic locked. */
function forum_add_post(int $topic, string $topic_name, int $forum, array $me, string $subject, string $text): int
{
    global $db;
    $now = time();
    $me_id = (int)$me['userid'];
    $signed = forum_signed($me);
    $id = $db->insert('forum_posts', ['fp_topic_id' => $topic, 'fp_forum_id' => $forum, 'fp_poster_id' => $me_id, 'fp_poster_name' => $signed, 'fp_time' => $now, 'fp_subject' => $subject, 'fp_text' => $text, 'fp_editor_name' => '']);
    $db->exec('UPDATE `forum_topics` SET `ft_last_id` = ?, `ft_last_name` = ?, `ft_last_time` = ?, `ft_posts` = `ft_posts` + 1 WHERE `ft_id` = ?', [$me_id, $signed, $now, $topic]);
    $db->exec('UPDATE `forum_forums` SET `ff_lp_time` = ?, `ff_posts` = `ff_posts` + 1, `ff_lp_poster_id` = ?, `ff_lp_poster_name` = ?, `ff_lp_t_id` = ?, `ff_lp_t_name` = ? WHERE `ff_id` = ?', [$now, $me_id, $signed, $topic, $topic_name, $forum]);
    $db->exec('UPDATE `users` SET `posts` = `posts` + 1 WHERE `userid` = ?', [$me_id]);
    return $id;
}

/** One request at a time from each player writes to the forums, so the same post sent from five windows is seen for what it is. */
function forum_lock_writer(array $me): void
{
    global $db;
    if ((int)$db->value('SELECT `forumban` FROM `users` WHERE `userid` = ? FOR UPDATE', [(int)$me['userid']], 1) > 0) {
        forum_refuse('You are banned from the forums.');
    }
}

function forum_reply(array $me, int $topic, string $subject, string $text): array
{
    return forum_act(function () use ($me, $topic, $subject, $text): array {
        global $db;
        forum_lock_writer($me);
        $t = $db->row('SELECT * FROM `forum_topics` WHERE `ft_id` = ? FOR UPDATE', [$topic]);
        $f = $t === null ? null : forum_get((int)$t['ft_forum_id']);
        if ($f === null || !forum_may_post($f, $me)) {
            forum_refuse('That is not a topic you can reply to.');
        }
        if ((int)$t['ft_locked'] === 1) {
            forum_refuse('This topic is locked.');
        }
        forum_check_text($text);
        $subject = forum_title($subject);
        $twin = $db->value('SELECT `fp_id` FROM `forum_posts` WHERE `fp_topic_id` = ? AND `fp_time` >= ? AND `fp_poster_id` = ? AND `fp_text` = ? LIMIT 1', [$topic, time() - MCC_FORUM_AGAIN, (int)$me['userid'], $text]);
        return ['post' => (int)($twin ?? forum_add_post($topic, $t['ft_name'], (int)$f['ff_id'], $me, $subject, $text))];
    });
}

function forum_start(array $me, int $forum, string $name, string $desc, string $text): array
{
    return forum_act(function () use ($me, $forum, $name, $desc, $text): array {
        global $db;
        forum_lock_writer($me);
        $f = forum_get($forum);
        if ($f === null || !forum_may_start($f, $me)) {
            forum_refuse('You cannot start a topic there.');
        }
        if ($name === '') {
            forum_refuse('A topic needs a title.');
        }
        [$name, $desc] = [forum_title($name), forum_title($desc)];
        forum_check_text($text);
        $now = time();
        $twin = $db->value('SELECT `ft_id` FROM `forum_topics` WHERE `ft_forum_id` = ? AND `ft_owner_id` = ? AND `ft_start_time` >= ? AND `ft_name` = ? LIMIT 1', [$forum, (int)$me['userid'], $now - MCC_FORUM_AGAIN, $name]);
        if ($twin !== null) {
            return ['topic' => (int)$twin];
        }
        $id = $db->insert('forum_topics', ['ft_forum_id' => $forum, 'ft_name' => $name, 'ft_desc' => $desc, 'ft_owner_id' => (int)$me['userid'], 'ft_owner_name' => forum_signed($me), 'ft_start_time' => $now, 'ft_last_name' => '']);
        $db->exec('UPDATE `forum_forums` SET `ff_topics` = `ff_topics` + 1 WHERE `ff_id` = ?', [$forum]);
        forum_add_post($id, $name, $forum, $me, $desc, $text);
        return ['topic' => $id];
    });
}

function forum_edit(array $me, int $post, string $subject, string $text): array
{
    $topic = forum_topic_of($post);
    return forum_act(function () use ($me, $topic, $post, $subject, $text): array {
        global $db;
        forum_lock_writer($me);
        $t = $db->row('SELECT * FROM `forum_topics` WHERE `ft_id` = ? FOR UPDATE', [$topic]);
        $p = $db->row('SELECT * FROM `forum_posts` WHERE `fp_id` = ? AND `fp_topic_id` = ? FOR UPDATE', [$post, $topic]);
        $f = $t === null || $p === null ? null : forum_get((int)$t['ft_forum_id']);
        if ($f === null || !forum_may_edit($p, $t, $f, $me)) {
            forum_refuse('You cannot edit that post.');
        }
        forum_check_text($text);
        $db->exec('UPDATE `forum_posts` SET `fp_subject` = ?, `fp_text` = ?, `fp_editor_id` = ?, `fp_editor_name` = ?, `fp_editor_time` = ?, `fp_edit_count` = `fp_edit_count` + 1 WHERE `fp_id` = ?',
            [forum_title($subject), $text, (int)$me['userid'], e($me['username']), time(), $post]);
        return ['post' => $p];
    });
}

/* ---- moderating: each of these checks that the moderator can see the forum the topic is in ---- */

/** Lock the topic's row and return it, or refuse: not a moderator, no such topic, or in a forum they may not read. */
function forum_mod_topic(array $me, int $topic): array
{
    global $db;
    $t = $db->row('SELECT * FROM `forum_topics` WHERE `ft_id` = ? FOR UPDATE', [$topic]);
    $f = $t === null ? null : forum_get((int)$t['ft_forum_id']);
    if ($f === null || !forum_is_mod() || !forum_may_read($f, $me)) {
        forum_refuse('There is no such topic, or it is not yours to moderate.');
    }
    return $t;
}

/** Lock, unlock, pin or unpin. $flag is 'locked' or 'pinned'; $on null turns it over, as the old links did. */
function forum_set(array $me, int $topic, string $flag, ?bool $on): array
{
    $column = ['locked' => 'ft_locked', 'pinned' => 'ft_pinned'][$flag];
    return forum_act(function () use ($me, $topic, $flag, $on, $column): array {
        global $db;
        $t = forum_mod_topic($me, $topic);
        $on ??= (int)$t[$column] === 0;
        if ($db->exec("UPDATE `forum_topics` SET `{$column}` = ? WHERE `ft_id` = ?", [$on, $topic]) === 1) {
            $word = ['locked' => ['Unlocked', 'Locked'], 'pinned' => ['Unpinned', 'Pinned']][$flag][(int)$on];
            stafflog_add("{$word} Topic {$t['ft_name']}");
        }
        return ['on' => $on, 'name' => forum_plain($t['ft_name'])];
    });
}

function forum_move(array $me, int $topic, int $to): array
{
    return forum_act(function () use ($me, $topic, $to): array {
        global $db;
        $t = forum_mod_topic($me, $topic);
        $f = forum_get($to);
        if ($f === null || !forum_may_read($f, $me)) {
            forum_refuse('There is no such forum to move it to.');
        }
        if ((int)$t['ft_forum_id'] !== $to) {
            $db->exec('UPDATE `forum_topics` SET `ft_forum_id` = ? WHERE `ft_id` = ?', [$to, $topic]);
            $db->exec('UPDATE `forum_posts` SET `fp_forum_id` = ? WHERE `fp_topic_id` = ?', [$to, $topic]);
            stafflog_add("Moved Topic {$t['ft_name']} to {$f['ff_name']}");
            foreach ([min($to, (int)$t['ft_forum_id']), max($to, (int)$t['ft_forum_id'])] as $id) {
                forum_recount($id);
            }
        }
        return ['forum' => forum_plain($f['ff_name'])];
    });
}

function forum_delete_topic(array $me, int $topic): array
{
    return forum_act(function () use ($me, $topic): array {
        global $db;
        $t = forum_mod_topic($me, $topic);
        $db->exec('DELETE FROM `forum_topics` WHERE `ft_id` = ?', [$topic]);
        $db->exec('DELETE FROM `forum_posts` WHERE `fp_topic_id` = ?', [$topic]);
        forum_recount((int)$t['ft_forum_id']);
        stafflog_add("Deleted topic {$t['ft_name']}");
        return ['forum' => (int)$t['ft_forum_id'], 'name' => forum_plain($t['ft_name'])];
    });
}

/** Delete one post. The last post in a topic takes the topic with it: an empty topic could not be opened. */
function forum_delete_post(array $me, int $post): array
{
    $topic = forum_topic_of($post);
    return forum_act(function () use ($me, $topic, $post): array {
        global $db;
        $t = forum_mod_topic($me, $topic);
        $p = $db->row('SELECT `fp_subject` FROM `forum_posts` WHERE `fp_id` = ? AND `fp_topic_id` = ? FOR UPDATE', [$post, $topic]) ?? forum_refuse('That post has gone already.');
        $db->exec('DELETE FROM `forum_posts` WHERE `fp_id` = ?', [$post]);
        $last = $db->row('SELECT `fp_poster_id`, `fp_poster_name`, `fp_time` FROM `forum_posts` WHERE `fp_topic_id` = ? ORDER BY `fp_time` DESC, `fp_id` DESC LIMIT 1', [$topic]);
        if ($last === null) {
            $db->exec('DELETE FROM `forum_topics` WHERE `ft_id` = ?', [$topic]);
        } else {
            $db->exec('UPDATE `forum_topics` SET `ft_last_id` = ?, `ft_last_time` = ?, `ft_last_name` = ?, `ft_posts` = ? WHERE `ft_id` = ?', [(int)$last['fp_poster_id'], (int)$last['fp_time'], $last['fp_poster_name'], forum_count_posts($topic), $topic]);
        }
        forum_recount((int)$t['ft_forum_id']);
        stafflog_add("Deleted post ({$p['fp_subject']}) in {$t['ft_name']}");
        return ['topic' => $topic, 'forum' => (int)$t['ft_forum_id'], 'empty' => $last === null];
    });
}

/** Work out a forum's counts and latest post again from what is in it. */
function forum_recount(int $forum): void
{
    global $db;
    $last = $db->row('SELECT `p`.`fp_poster_name`, `p`.`fp_time`, `p`.`fp_poster_id`, `t`.`ft_name`, `t`.`ft_id` FROM `forum_posts` AS `p` INNER JOIN `forum_topics` AS `t` ON `t`.`ft_id` = `p`.`fp_topic_id`
                      WHERE `p`.`fp_forum_id` = ? ORDER BY `p`.`fp_time` DESC, `p`.`fp_id` DESC LIMIT 1', [$forum]) ?? ['fp_poster_name' => 'N/A', 'fp_time' => 0, 'fp_poster_id' => 0, 'ft_name' => 'N/A', 'ft_id' => 0];
    $db->exec('UPDATE `forum_forums` SET `ff_lp_time` = ?, `ff_lp_poster_id` = ?, `ff_lp_poster_name` = ?, `ff_lp_t_id` = ?, `ff_lp_t_name` = ?, `ff_posts` = (SELECT COUNT(*) FROM `forum_posts` WHERE `fp_forum_id` = ?),
               `ff_topics` = (SELECT COUNT(*) FROM `forum_topics` WHERE `ft_forum_id` = ?) WHERE `ff_id` = ?', [(int)$last['fp_time'], (int)$last['fp_poster_id'], $last['fp_poster_name'], (int)$last['ft_id'], $last['ft_name'], $forum, $forum, $forum]);
}
