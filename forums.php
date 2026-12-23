<?php
// Grew out of MCCodes v2 by Dabomstew & ColdBlooded, used under the MIT licence (see LICENSE).
declare(strict_types=1);
/**
 * LMCodes: the forums. Who may do what, posting and moderating are in engine/mods/Forum.php.
 *
 * The addresses are v2's, because players have bookmarked them and other pages link to them: ?viewforum=ID,
 * ?viewtopic=ID with &st=20 or &lastpost=1, ?reply=ID, and ?act=newtopicform, newtopic, quote, edit, editsub, and for
 * moderators lock, pin, move, delepost, deletopic and recache. Moderator addresses need the link token (tk).
 */
$forums = 1;
global $db, $ir, $userid, $h;
require_once('globals.php');
require_once __DIR__ . '/class/class_bbcode.php';

/** The bbcode engine calls this by name for each picture. */
function check_image(string|array $src): string
{
    return forum_image($src);
}

if ((int)$ir['forumban'] > 0) {
    page_stop('You are banned from the forums', 'For another ' . (int)$ir['forumban'] . ((int)$ir['forumban'] === 1 ? ' day' : ' days') . '. The reason given: ' . (e(forum_plain($ir['fb_reason'])) ?: 'none') . '.', 'ban');
}

$said = (string)($_SESSION['mcc_forum_said'] ?? '');       // from the page that sent the player here
unset($_SESSION['mcc_forum_said']);
$act = in_str('act', 20, '', $_GET);
$act = isset($_GET['viewtopic']) && $act !== 'quote' ? 'viewtopic' : $act;
$act = isset($_GET['viewforum']) ? 'viewforum' : $act;
$act = isset($_GET['reply']) ? 'reply' : $act;
if (in_array($act, ['move', 'lock', 'delepost', 'deletopic', 'pin', 'recache'], true) && (!forum_is_mod() || !link_token_ok())) {
    page_stop('That did nothing', 'The link has expired, or it is not yours to use. Go back to the topic and try again.', 'lock', 'forums.php', 'The forums');
}
echo "<div class='fm'>";
match ($act) {
    'viewforum' => fm_forum(in_int('viewforum', 0, $_GET), $said),
    'viewtopic' => fm_topic(in_int('viewtopic', 0, $_GET), $said, isset($_GET['lastpost']) ? null : in_int('st', 0, $_GET)),
    'reply' => fm_reply(in_int('reply', 0, $_GET)),
    'quote' => fm_quote(in_int('viewtopic', 0, $_GET)),
    'newtopicform' => fm_new(in_int('forum', 0, $_GET), ''),
    'newtopic' => fm_start(in_int('forum', 0, $_GET)),
    'edit' => fm_edit(in_int('post', 0, $_GET), ''),
    'editsub' => fm_save(in_int('post', 0, $_GET)),
    'lock', 'pin', 'move', 'deletopic', 'delepost', 'recache' => fm_moderate($act),
    default => fm_index($said),
};
echo '</div>';
$h->endpage();

/* ---- pieces ---- */

/** Send the player to another address in the forums, with something to say when they get there. */
function fm_go(string $url, string $said = ''): never
{
    if ($said !== '') {
        $_SESSION['mcc_forum_said'] = $said;
    }
    ob_end_clean();
    header('Location: ' . $url);
    exit;
}

function fm_missing(): never
{
    page_stop('Nothing here', 'It has been moved or deleted, or it was never yours to read.', 'chat', 'forums.php', 'The forums');
}

function fm_when(int $time): string
{
    if ($time <= 0) {
        return 'never';
    }
    $age = time() - $time;
    $words = $age > 7 * 86400 ? date('j M Y', $time) : ($age < 60 ? 'just now' : notify_ago($time) . ' ago');
    return "<time datetime='" . date('c', $time) . "' title='" . date('j F Y, H:i', $time) . "'>{$words}</time>";
}

/** The way back: each step is [address, words]; the last is where you are. */
function fm_path(array $steps): string
{
    $out = "<nav class='fm-path' aria-label='Where you are'><a href='forums.php'>Forums</a>";
    foreach ($steps as [$href, $words]) {
        $out .= " <span aria-hidden='true'>/</span> <a href='{$href}'>{$words}</a>";
    }
    return $out . '</nav>';
}

/** Links to every page, or to the ones near this one when there are many. $url has no paging in it. */
function fm_pages(string $url, int $total, int $each, int $st): string
{
    $pages = (int)ceil($total / $each);
    if ($pages < 2) {
        return '';
    }
    $here = intdiv($st, $each) + 1;
    $out = '';
    $gap = false;
    for ($i = 1; $i <= $pages; $i++) {
        if ($i !== 1 && $i !== $pages && abs($i - $here) > 2) {
            $out .= $gap ? '' : "<span>&hellip;</span>";
            $gap = true;
            continue;
        }
        $gap = false;
        $out .= $i === $here ? "<b aria-current='page'>{$i}</b>" : "<a href='{$url}&amp;st=" . ($i - 1) * $each . "'>{$i}</a>";
    }
    return "<nav class='fm-pages' aria-label='Pages'>{$out}</nav>";
}

function fm_count(int $n, string $one, string $many): string
{
    return number_format($n) . ' ' . ($n === 1 ? $one : $many);
}

/** The box to write in, with the formatting buttons js/page/forums.js switches on. */
function fm_box(string $words, string $label, int $rows = 7): string
{
    $tools = '';
    foreach (['b' => 'Bold', 'i' => 'Italic', 'quote' => 'Quote', 'url' => 'Link', 'img' => 'Picture'] as $tag => $name) {
        $tools .= "<button type='button' class='ghost' data-tag='{$tag}'>{$name}</button>";
    }
    return "<label for='fp_text'>{$label}</label><div class='fm-tools' hidden>{$tools}</div><textarea id='fp_text' name='fp_text' rows='{$rows}' maxlength='" . MCC_FORUM_TEXT_MAX . "' required>\n" . e($words) . '</textarea>';
}

/* ---- the list of forums ---- */

function fm_index(string $said): void
{
    global $ir;
    $list = forum_list($ir);
    echo "<h3>Forums</h3>{$said}";
    echo $list['public'] ? fm_forums($list['public']) : "<p class='quiet'>There are no forums yet. Staff can open one.</p>";
    if ((int)$ir['gang'] > 0) {
        echo '<h4>Your gang</h4>' . ($list['gang'] ? fm_forums($list['gang']) : "<p class='quiet'>Your gang has a room of its own that nobody has used yet. <a href='yourgang.php?action=forums'>Open it</a></p>");
    }
    if ($list['staff']) {
        echo "<h4 id='staff'>Staff only</h4>" . fm_forums($list['staff']);
    }
}

function fm_forums(array $forums): string
{
    $out = "<ul class='fm-forums'>";
    foreach ($forums as $f) {
        $last = (int)$f['ff_lp_t_id'] > 0
            ? "<a href='forums.php?viewtopic={$f['ff_lp_t_id']}&amp;lastpost=1'>" . forum_text($f['ff_lp_t_name']) . "</a><small>" . forum_text($f['ff_lp_poster_name']) . ', ' . fm_when((int)$f['ff_lp_time']) . '</small>'
            : "<small>Nobody has said anything yet</small>";
        $face = (int)$f['ff_lp_poster_id'] > 0 ? art_face_img((int)$f['ff_lp_poster_id'], 36) : '';
        $out .= "<li><div class='fm-name'><a href='forums.php?viewforum={$f['ff_id']}'>" . forum_text($f['ff_name']) . '</a><p>' . forum_text($f['ff_desc']) . '</p><small>' . fm_count((int)$f['ff_topics'], 'topic', 'topics') . ', ' . fm_count((int)$f['ff_posts'], 'post', 'posts')
            . "</small></div><div class='fm-last'>{$face}<div>{$last}</div></div></li>";
    }
    return $out . '</ul>';
}

/* ---- one forum: its topics ---- */

function fm_forum(int $id, string $said): void
{
    global $ir;
    $f = forum_get($id);
    if ($f === null || !forum_may_read($f, $ir)) {
        fm_missing();
    }
    $total = (int)$f['ff_topics'];
    $st = min(intdiv(in_int('st', 0, $_GET), MCC_FORUM_TOPICS), max(0, intdiv(max(0, $total - 1), MCC_FORUM_TOPICS))) * MCC_FORUM_TOPICS;
    $new = forum_may_start($f, $ir) ? "<a class='btn' href='forums.php?act=newtopicform&amp;forum={$id}'>New topic</a>" : '';
    echo fm_path([]) . "<div class='fm-top'><div><h3>" . forum_text($f['ff_name']) . '</h3><p>' . forum_text($f['ff_desc']) . "</p></div>{$new}</div>{$said}";
    $topics = forum_topics($id, $st);
    if (!$topics) {
        echo "<p class='fm-empty'>Nobody has started anything here." . ($new !== '' ? ' It could be you.' : '') . '</p>';
        return;
    }
    echo "<ul class='fm-topics'>";
    foreach ($topics as $t) {
        $marks = ((int)$t['ft_pinned'] ? "<span class='tag gold'>Pinned</span> " : '') . ((int)$t['ft_locked'] ? "<span class='tag'>Locked</span> " : '');
        $desc = forum_text($t['ft_desc']);
        $replies = max(0, (int)$t['ft_posts'] - 1);
        echo '<li>' . art_face_img((int)$t['ft_owner_id'], 40) . "<div class='fm-name'>{$marks}<a href='forums.php?viewtopic={$t['ft_id']}'>" . (forum_text($t['ft_name']) ?: 'No title') . '</a>' . ($desc !== '' ? "<p>{$desc}</p>" : '')
            . "<small>By <a href='viewuser.php?u={$t['ft_owner_id']}'>" . forum_text($t['ft_owner_name']) . '</a>, ' . fm_when((int)$t['ft_start_time']) . "</small></div><div class='fm-replies'><b>" . number_format($replies) . '</b><small>' . ($replies === 1 ? 'reply' : 'replies')
            . "</small></div><div class='fm-last'><div><a href='forums.php?viewtopic={$t['ft_id']}&amp;lastpost=1'>" . fm_when((int)$t['ft_last_time']) . '</a><small>by ' . forum_text($t['ft_last_name']) . '</small></div></div></li>';
    }
    echo '</ul>' . fm_pages("forums.php?viewforum={$id}", $total, MCC_FORUM_TOPICS, $st);
}

/* ---- one topic: its posts ---- */

/** $st is how many posts to skip, or null for the last page. $draft goes in the reply box. */
function fm_topic(int $id, string $said = '', ?int $st = 0, string $draft = ''): void
{
    global $ir;
    [$t, $f] = forum_open_topic($id, $ir) ?? fm_missing();
    $total = forum_count_posts($id);
    $last = max(0, intdiv(max(0, $total - 1), MCC_FORUM_PAGE)) * MCC_FORUM_PAGE;
    $st = $st === null ? $last : min($last, intdiv($st, MCC_FORUM_PAGE) * MCC_FORUM_PAGE);
    $locked = (int)$t['ft_locked'] === 1;
    $may_post = !$locked && forum_may_post($f, $ir);
    $pages = fm_pages("forums.php?viewtopic={$id}", $total, MCC_FORUM_PAGE, $st);
    $desc = forum_text($t['ft_desc']);
    echo fm_path([["forums.php?viewforum={$f['ff_id']}", forum_text($f['ff_name'])]]) . "<div class='fm-top'><div><h3>" . (forum_text($t['ft_name']) ?: 'No title') . '</h3>' . ($desc !== '' ? "<p>{$desc}</p>" : '') . '</div>'
        . ($may_post ? "<a class='btn ghost' href='#reply'>Reply</a>" : '') . '</div>' . $said . (forum_is_mod() ? fm_mod_tools($t) : '') . ((int)$t['ft_pinned'] ? "<span class='tag gold'>Pinned</span> " : '') . ($locked ? "<span class='tag'>Locked</span>" : '') . $pages;
    $n = $st;
    foreach (forum_posts($id, $st, (int)$ir['userid']) as $p) {
        echo fm_post($p, ++$n, $t, $f, $may_post);
    }
    echo $pages;
    if ($may_post) {
        echo "<section class='fm-reply' id='reply'>" . art_face_img((int)$ir['userid'], 48) . play_form("forums.php?reply={$id}", "forums_reply_{$id}", fm_box($draft, 'Your reply') . '<button>Post reply</button>') . '</section>';
    } elseif ($locked) {
        echo "<p class='fm-empty'>" . ui_icon('lock', 20) . ' This topic is locked. Nobody can add to it.</p>';
    }
}

function fm_post(array $p, int $n, array $t, array $f, bool $may_post): string
{
    global $ir;
    $id = (int)$p['fp_id'];
    if ($p['userid'] !== null) {
        $own = (string)$p['forums_avatar'] !== '' ? safe_url((string)$p['forums_avatar']) : '';
        $face = str_starts_with($own, 'https://') ? "<img class='face' src='{$own}' width='64' height='64' alt='' loading='lazy' referrerpolicy='no-referrer' />" : art_face_img((int)$p['userid'], 64);
        $who = "<aside>{$face}<div><b><a href='viewuser.php?u={$p['userid']}'>" . e($p['username']) . '</a></b><small>Level ' . (int)$p['level'] . '</small><small>' . forum_rank_name((int)$p['posts']) . '</small>'
            . ((int)$p['donatordays'] > 0 ? "<span class='tag gold'>Member</span>" : '') . ((int)$p['laston'] >= time() - 900 ? "<span class='fm-on'>Here now</span>" : '') . '</div></aside>';
    } else {
        $who = "<aside><div><b>" . forum_text($p['fp_poster_name']) . '</b><small>Left the city</small></div></aside>';
    }
    $subject = forum_text($p['fp_subject']);
    $edited = (int)$p['fp_edit_count'] > 0 ? "<p class='fm-edited'>Edited " . ((int)$p['fp_edit_count'] === 1 ? 'once' : (int)$p['fp_edit_count'] . ' times') . ", last by <a href='viewuser.php?u={$p['fp_editor_id']}'>" . forum_text($p['fp_editor_name']) . '</a> ' . fm_when((int)$p['fp_editor_time']) . '.</p>' : '';
    $sign = trim((string)$p['forums_signature']) !== '' ? "<div class='fm-sign'>" . forum_html((string)$p['forums_signature']) . '</div>' : '';
    $tools = ($may_post ? "<a href='forums.php?act=quote&amp;viewtopic={$t['ft_id']}&amp;post={$id}#reply'>Quote</a>" : '') . (forum_may_edit($p, $t, $f, $ir) ? "<a href='forums.php?act=edit&amp;post={$id}&amp;topic={$t['ft_id']}'>Edit</a>" : '')
        . ($n > 1 && forum_is_mod() ? '<details><summary>Delete</summary>' . fm_mod_button("act=delepost&post={$id}", 'Delete this post', 'danger') . '</details>' : '');
    return "<article class='fm-post' id='p{$id}'>{$who}<div class='fm-body'><header><a href='#p{$id}'>#{$n}</a> " . fm_when((int)$p['fp_time']) . ($subject !== '' && $n > 1 ? "<b>{$subject}</b>" : '') . "</header>" . ((int)$p['blocked'] === 1 ? "<details class='fm-hid'><summary>From somebody on your black list. Show it</summary>" : '') . "<div class='fm-words'>" . forum_html((string)$p['fp_text']) . "</div>{$edited}{$sign}" . ((int)$p['blocked'] === 1 ? '</details>' : '') . "<footer>{$tools}</footer></div></article>";
}

/** A moderator's button: a post to an address that carries the link token. */
function fm_mod_button(string $address, string $label, string $class = 'ghost', bool $in_place = true, string $before = ''): string
{
    return "<form method='post'" . ($in_place ? ' data-play' : '') . " action='forums.php?" . e(preg_replace('/^(act=\w+&\w+=\d+)/', '$1&tk=' . link_token(), $address)) . "'>{$before}<button class='{$class}'>{$label}</button></form>";
}

function fm_mod_tools(array $t): string
{
    global $ir;
    $id = (int)$t['ft_id'];
    $list = '';
    foreach (array_merge(...array_values(forum_list($ir))) as $f) {
        $list .= (int)$f['ff_id'] === (int)$t['ft_forum_id'] || $f['ff_auth'] === 'gang' ? '' : "<option value='{$f['ff_id']}'>" . forum_text($f['ff_name']) . '</option>';
    }
    $locked = (int)$t['ft_locked'];
    $pinned = (int)$t['ft_pinned'];
    return "<details class='fm-mod' id='fm-mod'><summary>Moderate</summary><div>" . fm_mod_button("act=lock&topic={$id}&on=" . (1 - $locked), $locked ? 'Unlock' : 'Lock') . fm_mod_button("act=pin&topic={$id}&on=" . (1 - $pinned), $pinned ? 'Unpin' : 'Pin')
        . ($list !== '' ? fm_mod_button("act=move&topic={$id}", 'Move', 'ghost', false, "<select name='forum' aria-label='Move to'>{$list}</select>") : '')
        . "<details><summary>Delete</summary>" . fm_mod_button("act=deletopic&topic={$id}", 'Delete the topic and every post in it', 'danger', false) . '</details></div></details>';
}

/* ---- writing ---- */

function fm_reply(int $id): void
{
    global $ir;
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        fm_topic($id, '', null);
        return;
    }
    $words = in_str('fp_text', 0, '', $_POST);
    if (!verify_csrf_code("forums_reply_{$id}", in_str('verf', 64, '', $_POST))) {
        fm_topic($id, play_outcome('info', 'That took too long', 'The page had expired. Your words are still in the box below: post them again.'), null, $words);
        return;
    }
    $r = forum_reply($ir, $id, in_str('fp_subject', 255, '', $_POST), $words);
    $r['ok'] ? fm_topic($id, play_outcome('info', 'Posted', "<a href='#p{$r['post']}'>Your reply</a> is the latest."), null) : fm_topic($id, play_outcome('info', 'Not posted', e($r['why'])), null, $words);
}

/** The topic with somebody's words in the reply box: a post in it (&post=ID), or the text itself, as v2's links carried it. */
function fm_quote(int $id): void
{
    global $ir;
    $found = forum_open_post(in_int('post', 0, $_GET), $ir);
    if ($found !== null && (int)$found[0]['fp_topic_id'] === $id) {
        $draft = forum_quote(forum_plain($found[0]['fp_poster_name']), (string)$found[0]['fp_text']);
    } else {
        $plain = fn (string $key): string => html_entity_decode(in_str($key, 0, '', $_GET), ENT_QUOTES, 'ISO-8859-1');       // v2 escaped them before putting them in the address
        $draft = isset($_GET['quotetext']) ? forum_quote(strip_tags($plain('quotename')), $plain('quotetext')) : '';
    }
    fm_topic($id, '', null, $draft);
}

function fm_new(int $forum, string $said): void
{
    global $ir;
    $f = forum_get($forum);
    if ($f === null || !forum_may_read($f, $ir)) {
        fm_missing();
    }
    if (!forum_may_start($f, $ir)) {
        page_stop('Not here', 'Only moderators start topics in this forum. You can still reply to them.', 'lock', "forums.php?viewforum={$forum}", 'Back to the topics');
    }
    echo fm_path([["forums.php?viewforum={$forum}", forum_text($f['ff_name'])]]) . "<h3>New topic</h3>{$said}<form class='fm-write' method='post' action='forums.php?act=newtopic&amp;forum={$forum}'>" . request_csrf_html("forums_newtopic_{$forum}")
        . "<label for='ft_name'>Title</label><input type='text' id='ft_name' name='ft_name' maxlength='" . MCC_FORUM_TITLE_MAX . "' required value='" . e(in_str('ft_name', 255, '', $_POST)) . "' />
<label for='ft_desc'>A line about it <small>(if it needs one)</small></label><input type='text' id='ft_desc' name='ft_desc' maxlength='" . MCC_FORUM_TITLE_MAX . "' value='" . e(in_str('ft_desc', 255, '', $_POST)) . "' />"
        . fm_box(in_str('fp_text', 0, '', $_POST), 'What you want to say', 10) . '<button>Start the topic</button></form>';
}

function fm_start(int $forum): void
{
    global $ir;
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        fm_new($forum, '');
        return;
    }
    if (!verify_csrf_code("forums_newtopic_{$forum}", in_str('verf', 64, '', $_POST))) {
        fm_new($forum, play_outcome('info', 'That took too long', 'The page had expired. Your words are still here: send them again.'));
        return;
    }
    $r = forum_start($ir, $forum, in_str('ft_name', 255, '', $_POST), in_str('ft_desc', 255, '', $_POST), in_str('fp_text', 0, '', $_POST));
    if ($r['ok']) {
        fm_go("forums.php?viewtopic={$r['topic']}");
    }
    fm_new($forum, play_outcome('info', 'Not posted', e($r['why'])));
}

function fm_edit(int $post, string $said): void
{
    global $ir;
    [$p, $t, $f] = forum_open_post($post, $ir) ?? fm_missing();
    if (!forum_may_edit($p, $t, $f, $ir)) {
        page_stop('Not yours to edit', (int)$t['ft_locked'] === 1 ? 'The topic is locked.' : 'You can only edit your own posts.', 'lock', "forums.php?viewtopic={$t['ft_id']}", 'Back to the topic');
    }
    $sent = isset($_POST['fp_text']);
    $subject = $sent ? in_str('fp_subject', 255, '', $_POST) : forum_plain($p['fp_subject']);
    echo fm_path([["forums.php?viewforum={$f['ff_id']}", forum_text($f['ff_name'])], ["forums.php?viewtopic={$t['ft_id']}", forum_text($t['ft_name'])]]) . "<h3>Edit a post</h3>{$said}
<form class='fm-write' method='post' action='forums.php?act=editsub&amp;topic={$t['ft_id']}&amp;post={$post}'>" . request_csrf_html("forums_editpost_{$post}")
        . "<label for='fp_subject'>Subject <small>(if it needs one)</small></label><input type='text' id='fp_subject' name='fp_subject' maxlength='" . MCC_FORUM_TITLE_MAX . "' value='" . e($subject) . "' />" . fm_box($sent ? in_str('fp_text', 0, '', $_POST) : (string)$p['fp_text'], 'The post', 10)
        . "<p class='fm-tail'><button>Save</button><a class='btn ghost' href='" . e(forum_post_url($p)) . "'>Leave it as it is</a></p></form>";
}

function fm_save(int $post): void
{
    global $ir;
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        fm_edit($post, '');
        return;
    }
    if (!verify_csrf_code("forums_editpost_{$post}", in_str('verf', 64, '', $_POST))) {
        fm_edit($post, play_outcome('info', 'That took too long', 'The page had expired. Your words are still here: save them again.'));
        return;
    }
    $r = forum_edit($ir, $post, in_str('fp_subject', 255, '', $_POST), in_str('fp_text', 0, '', $_POST));
    if ($r['ok']) {
        fm_go(forum_post_url($r['post']));
    }
    fm_edit($post, play_outcome('info', 'Not saved', e($r['why'])));
}

/* ---- moderating: only reached by a moderator with the link token ---- */

function fm_moderate(string $act): void
{
    global $ir;
    $topic = in_int('topic', 0, $_GET);
    $on = isset($_GET['on']) ? in_int('on', 0, $_GET) === 1 : null;
    $no = fn (array $r): string => play_outcome('info', 'That did nothing', e($r['why']));
    if ($act === 'lock' || $act === 'pin') {
        $r = forum_set($ir, $topic, $act === 'lock' ? 'locked' : 'pinned', $on);
        if (!$r['ok']) {
            fm_go('forums.php', $no($r));
        }
        fm_topic($topic, play_outcome('info', ['lock' => ['Unlocked', 'Locked'], 'pin' => ['Unpinned', 'Pinned']][$act][(int)$r['on']], 'It is in the staff log.'));
    } elseif ($act === 'move') {
        $r = forum_move($ir, $topic, in_int('forum', 0, $_POST));
        $r['ok'] ? fm_go("forums.php?viewtopic={$topic}", play_outcome('info', 'Moved', 'It is in ' . e($r['forum']) . ' now.')) : fm_go('forums.php', $no($r));
    } elseif ($act === 'deletopic') {
        $r = forum_delete_topic($ir, $topic);
        $r['ok'] ? fm_go("forums.php?viewforum={$r['forum']}", play_outcome('info', 'Deleted', e($r['name']) . ' is gone.')) : fm_go('forums.php', $no($r));
    } elseif ($act === 'delepost') {
        $r = forum_delete_post($ir, in_int('post', 0, $_GET));
        if (!$r['ok'] || $r['empty']) {
            fm_go($r['ok'] ? "forums.php?viewforum={$r['forum']}" : 'forums.php', $r['ok'] ? play_outcome('info', 'Deleted', 'That was the only post, so the topic went with it.') : $no($r));
        }
        fm_topic($r['topic'], play_outcome('info', 'Deleted', 'The post is gone.'), null);
    } else {
        $forum = in_int('forum', 0, $_GET);
        forum_recount($forum);
        fm_go("forums.php?viewforum={$forum}", play_outcome('info', 'Counted again', 'The numbers are right now.'));
    }
}
