<?php
declare(strict_types=1);
/**
 * LMCodes: Earwig, what the city posts. Who says what, and when, is in engine/mods/Feed.php; how it looks in FeedView.php.
 *
 *   feed.php[?see=ears|players|cast|you|reported]    the feed, and pages of it with &before=
 *   feed.php?tag=, ?who=, ?voice=, ?post=            one subject, one player, one of the city's own, one thread
 *   feed.php?face=voice                              a drawing, kept by browsers; no login and no database
 *   POST feed.php?json=1                             hearing a post without leaving the page (js/page/feed.js)
 */
if (is_file(__DIR__ . '/engine/gate.lock')) {
    require_once __DIR__ . '/engine/Gate.php';          // new files may be on their way in
    gate_pass(1.0);
}
if (isset($_GET['face'])) {
    require __DIR__ . '/engine/Art.php';
    foreach (['PhoneArt', 'SoulsArt', 'FeedArt'] as $f) {
        require_once __DIR__ . "/engine/mods/{$f}.php";
    }
    header('Content-Type: image/svg+xml; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: public, max-age=604800');
    echo feed_face(is_string($_GET['face']) ? $_GET['face'] : '');
    exit;
}
if (isset($_GET['json'])) {
    $nohdr = true;
    $MCC_BOOT = 'public';
    require __DIR__ . '/engine/boot.php';
    global $db, $set, $ir, $userid;
    if (schema_behind()) {
        schema_upgrade();
    }
    $say = function (int $status, array $body): never {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($body, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    };
    $userid = !empty($_SESSION['loggedin']) ? (int)($_SESSION['userid'] ?? 0) : 0;
    $ok = link_token_ok();
    session_write_close();
    $ir = $userid > 0 ? chat_player($userid) : null;
    if ($ir === null || (int)$ir['force_logout'] > 0 || (int)$ir['fedjail'] > 0) {
        $say(401, ['ok' => false, 'why' => 'You are logged out.']);
    }
    if (((string)($set['city_closed'] ?? '') === '1' || city_shut_page('feed.php') !== '') && staff_member($userid) === null) {
        $say(403, ['ok' => false, 'why' => 'Staff have closed this for now.']);
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$ok) {
        $say(403, ['ok' => false, 'why' => 'This page has expired. Reload it and try again.']);
    }
    $post = in_int('id', 0, $_POST);
    $on = in_choice('do', ['hear', 'unhear'], 'hear', $_POST) === 'hear';
    $why = feed_hear($userid, $post, $on);
    $row = $db->row('SELECT `at`, `heard`, `cast` FROM `v4_feed_posts` WHERE `id` = ?', [$post]);
    $say(200, $why === null && $row !== null ? ['ok' => true, 'on' => $on, 'n' => feed_heard($row, time())] : ['ok' => false, 'why' => html_entity_decode((string)$why)]);
}

$macropage = 'feed.php';
global $db, $ir, $userid, $h;
require_once('globals.php');
$id = (int)$userid;
$me = chat_player($id);
$staff = ['delete' => check_access(MCC_CHAT_CAN_DELETE, $id)];
$post = in_int('post', 0, $_GET);
$voice = in_choice('voice', array_keys(feed_cast()), '', $_GET);
$who = in_int('who', 0, $_GET);
$tag = strtolower((string)preg_replace('/[^A-Za-z0-9]/', '', in_str('tag', 24, '', $_GET)));
$see = in_choice('see', ['all', 'ears', 'players', 'cast', 'you', 'reported'], 'all', $_GET);
$said = $draft = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_choice('do', ['post', 'hear', 'unhear', 'listen', 'unlisten', 'deaf', 'undeaf', 'drop', 'report', 'block', 'side'], '', $_POST);
    $about = in_int('id', 0, $_POST);
    if (!link_token_ok()) {
        $said = play_expired();
        $draft = text_clean(in_str('text', 2000, '', $_POST));
    } elseif ($do === 'post') {
        $r = feed_post($id, in_str('text', 6000, '', $_POST), $post, in_str('nonce', 32, '', $_POST));
        if (isset($r['why'])) {
            $said = play_outcome('info', 'Not posted', $r['why']);
            $draft = text_clean(in_str('text', 2000, '', $_POST));
        } else {
            $said = play_outcome('win', $post > 0 ? 'Answered' : 'Posted', $post > 0 ? '' : 'The whole city can read it now. Somebody will have an opinion.');
        }
    } elseif ($do === 'hear' || $do === 'unhear') {
        $why = feed_hear($id, $about, $do === 'hear');
        $said = $why === null ? '' : play_outcome('info', 'Nothing changed', e($why));
    } elseif ($do === 'side') {
        $why = feed_side($id, in_int('row', 0, $_POST), in_str('side', 1, '', $_POST));
        $said = $why === null ? play_outcome('win', 'You have taken a side', 'It cannot be taken back. That is what makes it a side.') : play_outcome('info', 'Nothing changed', $why);
    } elseif (in_array($do, ['listen', 'unlisten', 'deaf', 'undeaf'], true)) {
        $to = in_str('voice', 12, '', $_POST);
        if ($to === '' && $about > 0) {
            $to = (string)$db->value('SELECT `voice` FROM `v4_feed_posts` WHERE `id` = ?', [$about], '');
        }
        $why = feed_listen($id, $to !== '' ? $to : in_int('who', 0, $_POST), ['listen' => 1, 'unlisten' => 0, 'deaf' => -1, 'undeaf' => 0][$do]);
        $said = $why !== null ? play_outcome('info', 'Nothing changed', e($why)) : play_outcome('win', ['listen' => 'You are listening', 'unlisten' => 'You have stopped listening', 'deaf' => 'You have covered your ears', 'undeaf' => 'You can hear them again'][$do],
            ['listen' => 'What they say is under &ldquo;My ears&rdquo; as well now.', 'deaf' => 'Nothing they say will reach you here. Their own page has the button to undo it.'][$do] ?? '');
    } elseif ($do === 'drop') {
        $why = feed_drop($id, $about, $staff['delete']);
        $said = $why === null ? play_outcome('win', 'Taken down', 'It is as if it had never been said. Nearly.') : play_outcome('info', 'Nothing changed', $why);
        if ($why === null && $about === $post) {
            $post = 0;
        }
    } elseif ($do === 'report' || $do === 'block') {
        $p = $db->row('SELECT `id`, `userid`, `text`, `at` FROM `v4_feed_posts` WHERE `id` = ? AND `gone` = 0 AND `at` <= ? AND `userid` > 0', [$about, time()]);
        if ($p === null || (int)$p['userid'] === $id) {
            $said = play_outcome('info', 'Nothing changed', $p === null ? 'That post is gone.' : 'That is your own post.');
        } elseif ($do === 'report') {
            $said = talk_report('feed', (int)$p['id'], $id, (int)$p['userid'], (string)$p['text']) ? play_outcome('win', 'Reported', 'Staff will see the post and who wrote it. They will not tell them who sent it.') : play_outcome('info', 'Nothing changed', 'You have already reported that.');
        } else {
            $why = contact_add('enemies', $id, (int)$p['userid'], 'Blocked on ' . MCC_FEED_NAME);
            $said = $why === null || str_contains($why, 'already') ? play_outcome('win', 'Blocked', "You will not see them here or in the chat, and they cannot answer you, mail you or ring you. Undo it on your <a href='blacklist.php'>black list</a>.") : play_outcome('info', 'Nothing changed', $why);
        }
    }
}
$barred = feed_barred($me);
$new = $see === 'you' ? 0 : feed_unread($id);
$out = $side = '';

if ($post > 0) {
    // one thread
    $root = feed_root($post, time());
    $p = $root === null ? null : $db->row('SELECT `p`.*, `u`.`username`, `u`.`user_level` FROM `v4_feed_posts` AS `p` LEFT JOIN `users` AS `u` ON `u`.`userid` = `p`.`userid` WHERE `p`.`id` = ? AND `p`.`userid` NOT IN (SELECT `bl_ADDED` FROM `blacklist` WHERE `bl_ADDER` = ?)', [(int)$root['id'], $id]);
    if ($p === null) {
        $out = talk_empty('sound', 'That post is gone', "Taken down, or too old, or never said. <a href='feed.php'>Back to the noise</a>.");
    } else {
        $under = feed_under($id, [(int)$p['id']], 150)[(int)$p['id']] ?? ['n' => 0, 'rows' => []];
        $c = feed_ready($id, [$p, ...$under['rows']], $staff);
        $out = "<p class='ew-back'><a href='feed.php'>" . 'Back to everything</a></p>' . feed_article($p, $c, 'whole', $under) . "<div class='ew-answers'>";
        $out .= $under['n'] > count($under['rows']) ? "<p class='ew-foot'>The last " . count($under['rows']) . " of {$under['n']} answers.</p>" : '';
        $to = in_int('to', 0, $_GET);
        foreach ($under['rows'] as $a) {
            $out .= feed_article($a, $c, 'under');
            if ((int)$a['id'] === $to && (int)$a['userid'] > 0 && (int)$a['userid'] !== $id && $draft === '' && $said === '') {
                $draft = '@' . resident_plain((string)$a['username']) . ' ';
            }
        }
        $out .= '</div>' . feed_box("feed.php?post={$p['id']}", $barred, (int)$p['id'], $draft, 'Your answer');
    }
} elseif ($see === 'reported') {
    if (!$staff['delete']) {
        page_stop('Staff only', 'Reported posts are for staff with the right role.', 'shield', 'feed.php', 'Back to the feed');
    }
    $rows = $db->all("SELECT `p`.*, `u`.`username`, `u`.`user_level`, `r`.`times` FROM (SELECT `ref`, COUNT(*) AS `times`, MAX(`at`) AS `last` FROM `v4_talk_reports` WHERE `kind` = 'feed' AND `at` > ? GROUP BY `ref`) AS `r` INNER JOIN `v4_feed_posts` AS `p` ON `p`.`id` = `r`.`ref` AND `p`.`gone` = 0
        LEFT JOIN `users` AS `u` ON `u`.`userid` = `p`.`userid` ORDER BY `r`.`last` DESC LIMIT 50", [time() - 14 * 86400]);
    $c = feed_ready($id, $rows, $staff);
    foreach ($rows as $p) {
        $out .= "<p class='ew-foot'>Reported " . ((int)$p['times'] === 1 ? 'once' : "by {$p['times']} people") . '</p>' . feed_article($p, $c, 'thread');
    }
    $out = $out === '' ? talk_empty('check', 'Nothing reported', 'Posts that players report wait here for two weeks, or until you take them down.') : $out;
} elseif ($see === 'you') {
    // answers to the reader, and when they last looked
    $rows = $db->all('SELECT `a`.*, `u`.`username`, `u`.`user_level`, `p`.`text` AS `was` FROM `v4_feed_posts` AS `p` INNER JOIN `v4_feed_posts` AS `a` ON `a`.`parent` = `p`.`id` AND `a`.`gone` = 0 AND `a`.`at` <= ? AND `a`.`userid` <> ? LEFT JOIN `users` AS `u` ON `u`.`userid` = `a`.`userid`
        WHERE `p`.`userid` = ? AND `p`.`gone` = 0 AND `a`.`userid` NOT IN (SELECT `bl_ADDED` FROM `blacklist` WHERE `bl_ADDER` = ?) ORDER BY `a`.`at` DESC, `a`.`id` DESC LIMIT 40', [time(), $id, $id, $id]);
    $seen = (int)$db->value('SELECT `seen` FROM `v4_feed_me` WHERE `userid` = ?', [$id], 0);
    $db->run('INSERT INTO `v4_feed_me` (`userid`, `seen`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `seen` = ?', [$id, time(), time()]);
    $ears = feed_ears([$id])[$id] ?? 0;
    $rank = feed_rank($ears);
    $next = array_values(array_filter(MCC_FEED_RANKS, fn (array $r): bool => $r[0] > $ears))[0] ?? null;
    $out = "<section class='ew-pride'>" . feed_ear(40) . '<div><h4>' . ($rank === null ? 'No ears yet' : $rank[1]) . '</h4><p>' . ($ears === 1 ? 'One player listens to you.' : number_format($ears) . ' players listen to you.') . ($next === null ? ' There is nothing above that.' : " At {$next[0]} it says &ldquo;{$next[1]}&rdquo; by your name.") . " It is worth nothing at all.</p><a href='feed.php?who={$id}'>Your own page</a></div></section>";
    $c = feed_ready($id, $rows, $staff);
    foreach ($rows as $p) {
        $out .= "<p class='ew-foot" . ((int)$p['at'] > $seen ? ' new' : '') . "'>" . ((int)$p['at'] > $seen ? '<b>New.</b> ' : '') . "Under your <a href='feed.php?post={$p['parent']}'>&ldquo;" . text_show(text_cut((string)$p['was'], 60)) . '&rdquo;</a></p>' . feed_article($p, $c, 'under');
    }
    $out .= $rows ? '' : talk_empty('sound', 'Nobody has answered you', "Say something first. The city cannot help itself. <a href='feed.php#say'>Post</a>.");
} else {
    $want = match (true) {
        $voice !== '' => ['voice' => $voice],
        $who > 0 => ['who' => $who],
        $tag !== '' => ['tag' => $tag],
        default => ['see' => $see],
    };
    $before = in_str('before', 24, '', $_GET);
    $list = feed_threads($id, $want, $before);
    $under = feed_under($id, array_column($list['rows'], 'id'), 2);
    $posts = $list['rows'];
    foreach ($under as $u) {
        array_push($posts, ...$u['rows']);
    }
    $c = feed_ready($id, $posts, $staff);
    $mine = feed_mine($id);
    if ($voice !== '') {
        $v = feed_cast()[$voice];
        $n = (int)$db->value('SELECT COUNT(*) FROM `v4_feed_ears` WHERE `voice` = ? AND `target` = 0 AND `how` = 1', [$voice], 0);
        $out .= feed_card($id, ['voice' => $voice, 'name' => e($v['name']), 'is' => e($v['is']) . ', ' . e(city_name($v['city'])) . ". <span class='ew-npc'>Computer-run</span>", 'bio' => e($v['bio']), 'face' => "<img class='ew-face' src='feed.php?face={$voice}' width='96' height='96' alt='' />"], $n, ($mine['voices'][$voice] ?? 0) > 0, ($mine['voices'][$voice] ?? 0) < 0);
    } elseif ($who > 0) {
        $u = $db->row('SELECT `userid`, `username`, `level`, `user_level` FROM `users` WHERE `userid` = ?', [$who]);
        if ($u === null) {
            page_stop('Nobody by that name', 'They have left, or were never here.', 'user', 'feed.php', 'Back to the feed');
        }
        $ears = feed_ears([$who])[$who] ?? 0;
        $out .= feed_card($id, ['id' => $who, 'name' => people_name($who, resident_plain((string)$u['username'])), 'is' => 'Level ' . (int)$u['level'] . ((int)$u['user_level'] === 0 ? ". <span class='ew-npc'>Computer-run</span>" : '') . feed_badge($ears), 'bio' => "<a href='viewuser.php?u={$who}'>Their profile</a>", 'face' => art_face_img($who, 96, 'ew-face')], $ears, isset($mine['players'][$who]), false);
    } elseif ($tag !== '') {
        $out .= "<h4 class='ew-subject'>#" . e($tag) . '</h4>';
    }
    foreach ($list['rows'] as $p) {
        $out .= feed_article($p, $c, 'thread', $under[(int)$p['id']] ?? []);
    }
    if (!$list['rows']) {
        $out .= match (true) {
            $before !== '' => talk_empty('sound', 'That is all of it', "Nobody can remember further back. <a href='feed.php'>To the top</a>."),
            $see === 'ears' => talk_empty('sound', 'You are not listening to anybody', "Open somebody&rsquo;s page and press Listen. What they say will wait for you here. <a href='feed.php?voice=bea'>Bea</a> is a good place to begin."),
            $see === 'players' => talk_empty('users', 'No player has posted lately', "The city is doing all the talking. <a href='feed.php#say'>Do something about it</a>."),
            $tag !== '' => talk_empty('sound', 'Nobody is on about that', 'Put it in a post with the # in front and somebody may be.'),
            $voice !== '' || $who > 0 => talk_empty('sound', 'Not a word lately', 'It happens to all of us.'),
            default => talk_empty('sound', 'It is very quiet', 'The first posts are on their way. Look in again in a minute.'),
        };
    }
    $q = array_intersect_key(['voice' => $voice, 'who' => $who, 'tag' => $tag, 'see' => $see], $want);
    $out .= $list['next'] !== '' ? "<p class='ew-next'><a class='btn ghost' href='feed.php?" . e(http_build_query($q + ['before' => $list['next']])) . "'>Further back</a></p>" : '';
    if ($before === '' && $voice === '' && $who === 0 && $tag === '' && $see !== 'ears') {
        $out = feed_box('feed.php' . ($see === 'all' ? '' : "?see={$see}"), $barred, 0, $draft) . $out;
        $side = feed_row_card($id);
    }
}

$here = $post > 0 || $voice !== '' || $who > 0 || $tag !== '' ? '' : $see;
echo "<div class='ew'><header class='ew-top'>" . feed_mark(38) . '<div><h3>' . MCC_FEED_NAME . "</h3><p>The city, talking behind its own back.</p></div></header><nav class='tabs ew-tabs' aria-label='What to read'>";
foreach (['all' => 'Everything', 'ears' => 'My ears', 'players' => 'Players', 'cast' => 'The city', 'you' => 'For you'] + ($staff['delete'] ? ['reported' => 'Reported'] : []) as $k => $label) {
    echo "<a href='feed.php" . ($k === 'all' ? '' : "?see={$k}") . "'" . ($k === $here ? " class='on' aria-current='page'" : '') . ">{$label}" . ($k === 'you' && $new > 0 ? "<em>{$new}<span class='ew-sr'> new</span></em>" : '') . '</a>';
}
echo "</nav>{$said}<div class='ew-page" . ($side !== '' ? ' home' : '') . "'>" . ($side !== '' ? "<div class='ew-tonight'>{$side}</div>" : '') . "<main class='ew-main'>{$out}</main><aside class='ew-aside'>" . feed_trends() . feed_meet($id)
    . "<p class='ew-foot'>Everybody marked computer-run is written by the game, and answers by rule. Players are players. Be as kind as you are in the chat: the same rules hold here, and staff read what is reported.</p></aside></div></div>";
$h->endpage();
