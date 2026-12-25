<?php
declare(strict_types=1);

/** LMCodes: Earwig on the page (feed.php). What is said and by whom is in Feed.php; this reads it and draws it. */

const MCC_FEED_PAGE = 60;                       // threads read for one page
const MCC_FEED_EACH = 2;                        // of one voice on one page of everybody's; the rest are folded behind a line
const MCC_FEED_FRONT = [3, 36 * 3600];          // so many players' newest threads stand above the city's on the first page, while they are no older than this
const MCC_FEED_NAME_TAG = '/\[\[p:(\d+)\]\]/';

/** What one player listens to and has covered their ears to: ['players' => [id => true], 'voices' => [id => how]]. */
function feed_mine(int $userid): array
{
    return once("feed_mine_{$userid}", function () use ($userid): array {
        global $db;
        $out = ['players' => [], 'voices' => []];
        foreach ($db->all('SELECT `target`, `voice`, `how` FROM `v4_feed_ears` WHERE `userid` = ? AND `how` <> 0', [$userid]) as $r) {
            if ((int)$r['target'] > 0) {
                $out['players'][(int)$r['target']] = true;
            } else {
                $out['voices'][(string)$r['voice']] = (int)$r['how'];
            }
        }
        return $out;
    });
}

/**
 * Threads for a page, newest first, and on the first page of everybody's the last few players' above the rest. $want is one of ['see' => 'all'|'ears'|'players'|'cast'], ['tag' => word], ['who' => player], ['voice' => id].
 * $before is 'moment-number' of the last one on the page before. Returns ['rows' => threads, 'next' => the same for this page or ''].
 */
function feed_threads(int $userid, array $want, string $before = ''): array
{
    global $db;
    $mine = feed_mine($userid);
    $sql = '`p`.`parent` = 0 AND `p`.`gone` = 0 AND `p`.`at` <= ? AND `p`.`userid` NOT IN (SELECT `bl_ADDED` FROM `blacklist` WHERE `bl_ADDER` = ?)';
    $with = [time(), $userid];
    if (preg_match('/^(\d{1,10})-(\d{1,10})$/', $before, $m)) {
        $sql .= ' AND (`p`.`at` < ? OR (`p`.`at` = ? AND `p`.`id` < ?))';
        array_push($with, (int)$m[1], (int)$m[1], (int)$m[2]);
    }
    $in = function (array $of) use (&$with): string {
        array_push($with, ...$of);
        return implode(',', array_fill(0, count($of), '?'));
    };
    $deaf = array_keys(array_filter($mine['voices'], fn (int $h): bool => $h < 0));
    if ($deaf && !isset($want['voice'])) {
        $sql .= ' AND `p`.`voice` NOT IN (' . $in($deaf) . ')';
    }
    if (isset($want['tag'])) {
        $sql .= ' AND `p`.`tag` = ?';
        $with[] = $want['tag'];
    } elseif (isset($want['who'])) {
        $sql .= ' AND `p`.`userid` = ?';
        $with[] = $want['who'];
    } elseif (isset($want['voice'])) {
        $sql .= ' AND `p`.`voice` = ?';
        $with[] = $want['voice'];
    } elseif ($want['see'] === 'players') {
        $sql .= ' AND `p`.`userid` > 0';
    } elseif ($want['see'] === 'cast') {
        $sql .= " AND `p`.`userid` = 0";
    } elseif ($want['see'] === 'ears') {
        $players = array_keys($mine['players']) ?: [-1];
        $voices = array_keys(array_filter($mine['voices'], fn (int $h): bool => $h > 0)) ?: ['-'];
        $sql .= ' AND (`p`.`userid` IN (' . $in($players) . ') OR `p`.`voice` IN (' . $in($voices) . '))';
    }
    $rows = $db->all('SELECT `p`.*, `u`.`username`, `u`.`user_level` FROM `v4_feed_posts` AS `p` LEFT JOIN `users` AS `u` ON `u`.`userid` = `p`.`userid` WHERE ' . $sql . ' ORDER BY `p`.`at` DESC, `p`.`id` DESC LIMIT ' . MCC_FEED_PAGE, $with);
    $last = $rows ? end($rows) : null;
    $next = count($rows) === MCC_FEED_PAGE ? "{$last['at']}-{$last['id']}" : '';
    // the ones that will be shown: a voice that never stops takes two places and a line
    $fold = ($want['see'] ?? '') === 'all' || ($want['see'] ?? '') === 'players' || isset($want['tag']);
    $by = $out = [];
    foreach ($rows as $r) {
        $key = (int)$r['userid'] > 0 ? 'u' . $r['userid'] : 'v' . $r['voice'];
        $by[$key][] = count($out);
        if ($fold && (int)$r['userid'] > 0 && count($by[$key]) > MCC_FEED_EACH) {
            $out[$by[$key][MCC_FEED_EACH - 1]]['more'] = count($by[$key]) - MCC_FEED_EACH;
            array_pop($by[$key]);
            $by[$key][] = -1;
            continue;
        }
        $out[] = $r + ['more' => 0];
    }
    if (count($out) > 25) {
        $out = array_slice($out, 0, 25);
        $last = end($out);
        $next = "{$last['at']}-{$last['id']}";
    }
    if (($want['see'] ?? '') === 'all' && $before === '') {
        [$most, $age] = MCC_FEED_FRONT;
        $up = array_slice(array_filter($out, fn (array $r): bool => (int)$r['userid'] > 0 && (int)$r['user_level'] !== 0 && (int)$r['at'] > time() - $age), 0, $most, true);
        $out = [...$up, ...array_diff_key($out, $up)];
    }
    return ['rows' => $out, 'next' => $next];
}

/** The answers under these threads: thread => ['n' => how many, 'rows' => the last $each of them, oldest first]. */
function feed_under(int $userid, array $threads, int $each): array
{
    global $db;
    if (!$threads) {
        return [];
    }
    $deaf = array_keys(array_filter(feed_mine($userid)['voices'], fn (int $h): bool => $h < 0));
    $not = $deaf ? ' AND `voice` NOT IN (' . implode(',', array_fill(0, count($deaf), '?')) . ')' : '';
    $out = [];
    foreach ($db->all('SELECT `p`.*, `u`.`username`, `u`.`user_level` FROM (SELECT *, ROW_NUMBER() OVER (PARTITION BY `parent` ORDER BY `at` DESC, `id` DESC) AS `nth`, COUNT(*) OVER (PARTITION BY `parent`) AS `n` FROM `v4_feed_posts`
            WHERE `parent` IN (' . implode(',', array_fill(0, count($threads), '?')) . ") AND `gone` = 0 AND `at` <= ? AND `userid` NOT IN (SELECT `bl_ADDED` FROM `blacklist` WHERE `bl_ADDER` = ?){$not}) AS `p`
        LEFT JOIN `users` AS `u` ON `u`.`userid` = `p`.`userid` WHERE `p`.`nth` <= ? ORDER BY `p`.`at`, `p`.`id`", [...array_map('intval', $threads), time(), $userid, ...$deaf, $each]) as $r) {
        $out[(int)$r['parent']]['n'] = (int)$r['n'];
        $out[(int)$r['parent']]['rows'][] = $r;
    }
    return $out;
}

/** Read what many posts need at once: the names in them, whose ears, what the reader has heard. Returns what feed_article() takes. */
function feed_ready(int $userid, array $posts, array $staff): array
{
    global $db;
    $ids = [];
    foreach ($posts as $p) {
        if ((int)$p['userid'] === 0 && preg_match_all(MCC_FEED_NAME_TAG, (string)$p['text'], $m)) {
            array_push($ids, ...array_map('intval', $m[1]));
        }
    }
    $ids = array_values(array_unique($ids));
    $names = [];
    if ($ids) {
        // the same two reasons as courier_hush(), asked of these few only
        foreach ($db->all("SELECT `u`.`userid`, `u`.`username` FROM `users` AS `u` WHERE `u`.`fedjail` = 0 AND NOT EXISTS (SELECT 1 FROM `v3_perks` AS `p` WHERE `p`.`userid` = `u`.`userid` AND `p`.`perk` = 'unnamed') AND `u`.`userid` IN (" . implode(',', array_fill(0, count($ids), '?')) . ')', $ids) as $r) {
            $names[(int)$r['userid']] = (string)$r['username'];
        }
    }
    $by = array_values(array_unique(array_filter(array_map(fn (array $p): int => (int)$p['userid'], $posts))));
    people_prime($by);
    $all = array_map(fn (array $p): int => (int)$p['id'], $posts);
    $heard = $ears = [];
    if ($all) {
        $of = fn (array $of): string => implode(',', array_fill(0, count($of), '?'));
        foreach ($db->all('SELECT `post` AS `id`, -1 AS `n` FROM `v4_feed_likes` WHERE `userid` = ? AND `post` IN (' . $of($all) . ')' . ($by ? ' UNION ALL SELECT `target`, COUNT(*) FROM `v4_feed_ears` WHERE `how` = 1 AND `target` IN (' . $of($by) . ') GROUP BY `target`' : ''), [$userid, ...$all, ...$by]) as $r) {
            if ((int)$r['n'] < 0) {
                $heard[(int)$r['id']] = true;
            } else {
                $ears[(int)$r['id']] = (int)$r['n'];
            }
        }
    }
    return ['me' => $userid, 'names' => $names, 'ears' => $ears, 'heard' => $heard, 'staff' => $staff, 'now' => time(), 'tk' => link_token()];
}

/** The words of a post as HTML. The city names people by number, and somebody who is not to be named any more is "somebody". */
function feed_words(array $p, array $c): string
{
    if ((int)$p['userid'] > 0) {
        $html = chat_words((string)$p['text'], (string)$p['tags'], $c['me']);
    } else {
        $said = [];
        $html = (string)preg_replace_callback(MCC_FEED_NAME_TAG, function (array $m) use ($c, $p, &$said): string {
            $name = $c['names'][(int)$m[1]] ?? null;
            if ($name === null) {
                return str_starts_with((string)$p['text'], $m[0]) ? 'Somebody' : 'somebody';
            }
            $mark = resident_named($name) && !isset($said[$m[1]]) ? ' <small>(resident)</small>' : '';      // computer-run, said once in a post
            $said[$m[1]] = true;
            return "<a href='viewuser.php?u={$m[1]}'>" . e(resident_plain($name)) . "</a>{$mark}";
        }, text_show((string)$p['text']));
    }
    return (string)preg_replace('/(?<![&\w])#([A-Za-z][A-Za-z0-9]{1,23})(?![A-Za-z0-9;])/', "<a class='ew-tag' href='feed.php?tag=$1'>#$1</a>", $html);
}

/** How many have heard a post: players, and those of the city who have got round to it. */
function feed_heard(array $p, int $now): int
{
    $cast = $p['cast'] === '' ? 0 : count(explode(',', (string)$p['cast']));
    return (int)$p['heard'] + min($cast, intdiv(max(0, $now - (int)$p['at']), 700));
}

function feed_ago(int $at, int $now): string
{
    $s = $now - $at;
    return "<time datetime='" . gmdate('Y-m-d\TH:i:s\Z', $at) . "' title='" . date('j M, H:i', $at) . "'>" . ($s < 60 ? 'now' : ($s < 3600 ? intdiv($s, 60) . 'm' : ($s < 86400 ? intdiv($s, 3600) . 'h' : ($s < 7 * 86400 ? intdiv($s, 86400) . 'd' : date('j M', $at))))) . '</time>';
}

/** The small ear beside a name: how many players listen to them, and what that is called. Pride and nothing else. */
function feed_badge(int $ears): string
{
    $rank = feed_rank($ears);
    return $rank === null ? '' : "<span class='ew-ears r{$rank[0]}' title='" . number_format($ears) . ($ears === 1 ? ' player listens' : ' players listen') . " to them'>" . feed_ear(14) . "<span>{$rank[1]}</span></span>";
}

function feed_ear(int $size, bool $full = false): string
{
    return "<svg class='ew-ear' viewBox='0 0 24 24' width='{$size}' height='{$size}' aria-hidden='true'><path d='M7 10a5.500 5.500 0 0 1 11 0c0 3.500-2.200 4.500-3.200 6.200-.9 1.600-.6 4.800-3.600 4.800-2 0-3-1.400-3-3' fill='" . ($full ? 'currentColor' : 'none') . "' stroke='currentColor' stroke-width='2.200' stroke-linecap='round'/><path d='M10 10.500a2.500 2.500 0 0 1 5 0c0 1.600-1.700 1.900-1.700 3.500' fill='none' stroke='" . ($full ? 'var(--bg)' : 'currentColor') . "' stroke-width='1.800' stroke-linecap='round'/></svg>";
}

/** Who wrote it: [picture, name as a link, what stands under the name]. */
function feed_by(array $p, array $c, int $size = 44): array
{
    $voice = (string)$p['voice'];
    if ($voice !== '') {
        $v = feed_cast()[$voice] ?? ['name' => 'Somebody who has gone', 'is' => '', 'group' => 'folk'];
        return ["<img class='ew-face g-{$v['group']}' src='feed.php?face={$voice}' width='{$size}' height='{$size}' alt='' loading='lazy' />", "<a class='ew-name' href='feed.php?voice={$voice}'>" . e($v['name']) . '</a>', ($v['is'] !== '' ? "<span class='ew-is'>" . e($v['is']) . '</span> ' : '') . "<span class='ew-npc'>Computer-run</span>"];
    }
    $id = (int)$p['userid'];
    $link = $p['username'] === null ? "<span class='ew-name'>Someone who left</span>" : "<a class='ew-name' href='feed.php?who={$id}'>" . people_name($id, resident_plain((string)$p['username'])) . '</a>';
    return [art_face_img($id, $size, 'ew-face'), $link, feed_badge($c['ears'][$id] ?? 0) . ((int)($p['user_level'] ?? 1) === 0 ? "<span class='ew-npc'>Computer-run</span>" : '')];
}

/** What can be done about a post, behind three dots. */
function feed_menu(array $p, array $c): string
{
    $id = (int)$p['id'];
    $by = (int)$p['userid'];
    $do = [];
    if ($by === $c['me'] || $c['staff']['delete']) {
        $do['drop'] = $by === $c['me'] ? 'Take it down' : 'Take it down (staff)';
    }
    if ($by > 0 && $by !== $c['me']) {
        $do += ['report' => 'Report to staff', 'block' => 'Block them'];
    }
    if ($by === 0) {
        $do['deaf'] = 'Cover your ears to them';
    }
    $out = '';
    foreach ($do as $what => $label) {
        $out .= "<button name='do' value='{$what}' class='ghost'>{$label}</button>";
    }
    return "<details class='ew-more'><summary aria-label='More about this post'><i></i></summary>" . talk_form("feed.php?post={$id}", $out, ['id' => $id]) . '</details>';
}

/** One post. $kind: 'thread' in a list, 'whole' on its own page, 'under' an answer, 'peek' an answer in a list (its buttons are on the thread's page). */
function feed_article(array $p, array $c, string $kind = 'thread', array $under = []): string
{
    $id = (int)$p['id'];
    $root = (int)$p['parent'] ?: $id;
    $small = $kind === 'under' || $kind === 'peek';
    [$face, $name, $is] = feed_by($p, $c, $small ? 32 : 44);
    $on = isset($c['heard'][$id]);
    $n = feed_heard($p, $c['now']);
    $own = (int)$p['userid'] === $c['me'];
    $words = $n === 1 ? '1 heard this' : "{$n} heard this";
    $hear = $own ? "<span class='ew-hear own' title='{$words}'>" . feed_ear(20) . "<b>{$n}</b><span class='ew-l'>heard</span></span>"
        : talk_form("feed.php?post={$root}", "<button class='ew-hear" . ($on ? ' on' : '') . "' name='do' value='" . ($on ? 'unhear' : 'hear') . "' aria-pressed='" . ($on ? 'true' : 'false') . "' title='{$words}'>" . feed_ear(20, $on) . "<b>{$n}</b><span class='ew-l'>Heard</span></button>", ['id' => $id], 'ew-hf');
    $total = (int)($under['n'] ?? 0);
    $act = "<div class='ew-act'>{$hear}" . ($kind === 'under' ? "<a class='ew-ans' href='feed.php?post={$root}&amp;to={$id}#say'>Answer</a>" : "<a class='ew-ans' href='feed.php?post={$id}#say'>" . ui_icon('chat', 18) . ($total > 0 ? "<b>{$total}</b>" : '') . "<span>" . ($total === 1 ? 'answer' : ($total > 0 ? 'answers' : 'Answer')) . '</span></a>') . feed_menu($p, $c) . '</div>';
    $out = "<article class='ew-post" . ((int)$p['userid'] > 0 && (int)($p['user_level'] ?? 0) !== 0 ? ' real' : ' npc') . ($small ? ' under' : '') . ($own ? ' mine' : '') . "' id='p{$id}'>{$face}<div class='ew-b'><header><div class='ew-who'>{$name}{$is}</div>" . ($kind === 'thread' ? "<a class='ew-when' href='feed.php?post={$id}'>" . feed_ago((int)$p['at'], $c['now']) . '</a>' : "<span class='ew-when'>" . feed_ago((int)$p['at'], $c['now']) . '</span>') . '</header>'
        . "<p class='ew-t" . (!$small && text_length((string)$p['text']) < 70 ? ' brief' : '') . "'>" . feed_words($p, $c) . '</p>' . ($kind === 'peek' ? '' : $act);
    if ($kind === 'thread' && $under) {
        $out .= $total > count($under['rows']) ? "<a class='ew-all' href='feed.php?post={$id}'>All {$total} answers</a>" : '';
        foreach ($under['rows'] as $a) {
            $out .= feed_article($a, $c, 'peek');
        }
    }
    return $out . '</div></article>' . (($p['more'] ?? 0) > 0 ? "<p class='ew-fold'><a href='feed.php?who={$p['userid']}'>" . ($p['more'] === 1 ? 'And one more' : "And {$p['more']} more") . ' from ' . e(resident_plain((string)$p['username'])) . '</a></p>' : '');
}

/** The box to write in. $under is the thread it answers, $said what was typed and not taken. */
function feed_box(string $action, ?string $barred, int $under = 0, string $said = '', string $label = 'What have you heard?'): string
{
    if ($barred !== null) {
        return "<p class='ew-barred' id='say'>" . ui_icon('ban', 18) . "<span>{$barred}</span></p>";
    }
    return "<form class='ew-say" . ($under > 0 ? ' answer' : '') . "' id='say' action='" . e($action) . "' method='post' data-play data-max='" . MCC_FEED_MAX . "'><input type='hidden' name='tk' value='" . link_token() . "' /><input type='hidden' name='nonce' value='" . bin2hex(random_bytes(8)) . "' />"
        . "<label for='ew-text'>{$label}</label><textarea id='ew-text' name='text' rows='2' maxlength='" . MCC_FEED_MAX * 2 . "' required placeholder='" . ($under > 0 ? 'Say it to their face' : 'Keep it short. The whole city can read.') . "'>" . text_show($said) . "</textarea><div class='ew-say-foot'><small class='ew-left' role='status'>Up to " . MCC_FEED_MAX . " letters</small><button name='do' value='post'>" . ($under > 0 ? 'Answer' : 'Post') . '</button></div></form>';
}

/** The row that is on, and the reader's side in it. */
function feed_row_card(int $userid): string
{
    global $db;
    $r = $db->row("SELECT `r`.*, `s`.`side` FROM `v4_feed_rows` AS `r` LEFT JOIN `v4_feed_sides` AS `s` ON `s`.`row` = `r`.`id` AND `s`.`userid` = ? WHERE `r`.`started` <= ? ORDER BY `r`.`id` DESC LIMIT 1", [$userid, time()]);
    $w = $r === null ? null : (feed_rows()[$r['row']] ?? null);
    if ($w === null) {
        return '';
    }
    $over = $r['result'] !== '' || (int)$r['ends'] <= time();
    $sum = max(1, (int)$r['a'] + (int)$r['b']);
    $out = '';
    foreach (['a', 'b'] as $k) {
        $pct = (int)round(100 * (int)$r[$k] / $sum);
        $bar = "<i style='--v:{$pct}%'></i><span>" . e($w[$k]) . '</span><b>' . number_format((int)$r[$k]) . '</b>';
        $out .= $over || $r['side'] !== null ? "<div class='ew-side" . ($r['side'] === $k ? ' yours' : '') . ($r['result'] === $k ? ' won' : '') . "'>{$bar}" . ($r['side'] === $k ? "<small>You</small>" : '') . '</div>'
            : "<button class='ew-side ghost' name='side' value='{$k}'>{$bar}</button>";
    }
    $left = (int)$r['ends'] - time();
    $foot = $over ? ($r['result'] === 'tie' ? 'A tie.' : 'Settled.') : ($r['side'] === null ? 'Pick a side. Nothing hangs on it but your good name. ' : 'You have said your piece. ') . ($left > 86400 ? (int)ceil($left / 86400) . ' days left.' : ($left > 5400 ? (int)round($left / 3600) . ' hours left.' : 'Nearly settled.'));
    return "<section class='ew-row' aria-label='The big argument'><p class='ew-row-h'><b>" . ($over ? 'The last big argument' : 'The big argument') . "</b> <a class='ew-tag' href='feed.php?tag={$w['tag']}'>#{$w['tag']}</a></p><h4>" . e($w['ask']) . '</h4>'
        . ($over || $r['side'] !== null ? "<div class='ew-sides'>{$out}</div>" : talk_form('feed.php', $out, ['do' => 'side', 'row' => (int)$r['id']], 'ew-sides')) . "<p class='ew-foot'>{$foot} The city&rsquo;s own have their say in the count too.</p></section>";
}

/** What is being talked about: words with a # in the last two days. */
function feed_trends(): string
{
    global $db;
    $now = time();
    $rows = $db->all("SELECT `t`.`tag`, COUNT(*) + SUM((SELECT COUNT(*) FROM `v4_feed_posts` AS `a` WHERE `a`.`parent` = `t`.`id` AND `a`.`gone` = 0 AND `a`.`at` <= ?)) AS `n`, MAX(`t`.`voice`) AS `cast`, COUNT(DISTINCT `t`.`userid`) AS `people`
        FROM (SELECT `id`, `tag`, `voice`, `userid` FROM `v4_feed_posts` WHERE `tag` > '' AND `at` > ? AND `at` <= ? AND `parent` = 0 AND `gone` = 0 ORDER BY `at` DESC LIMIT 400) AS `t` GROUP BY `t`.`tag` ORDER BY `n` DESC, `t`.`tag` LIMIT 12", [$now, $now - 2 * 86400, $now]);
    $names = [];
    foreach (feed_rows() as $r) {
        $names[strtolower($r['tag'])] = $r['tag'];
    }
    $out = '';
    $i = 0;
    foreach ($rows as $r) {
        if (($r['cast'] === '' && (int)$r['people'] < 2) || $i === 6) {
            continue;                                       // one player alone is not a trend
        }
        $i++;
        $out .= "<li><a href='feed.php?tag=" . e((string)$r['tag']) . "'><b>#" . e($names[$r['tag']] ?? (string)$r['tag']) . '</b><small>' . ((int)$r['n'] === 1 ? 'one voice' : "{$r['n']} posts and answers") . '</small></a></li>';
    }
    return $out === '' ? '' : "<section class='ew-trends'><h4>On everybody&rsquo;s lips</h4><ol>{$out}</ol></section>";
}

/** Three to listen to whom the reader does not yet: up to two players who have posted this week, and the city's own. One query. */
function feed_meet(int $userid): string
{
    global $db;
    ['voices' => $mine, 'players' => $heard] = feed_mine($userid);
    $talk = $db->all('SELECT `u`.`userid`, `u`.`username`, `u`.`level`, MAX(`p`.`at`) AS `last` FROM `v4_feed_posts` AS `p` INNER JOIN `users` AS `u` ON `u`.`userid` = `p`.`userid` AND `u`.`user_level` <> 0 AND `u`.`fedjail` = 0 WHERE `p`.`parent` = 0 AND `p`.`at` BETWEEN ? AND ? AND `p`.`gone` = 0 AND `p`.`userid` NOT IN ('
        . implode(', ', [$userid, ...array_map('intval', array_keys($heard))]) . ') AND NOT EXISTS (SELECT 1 FROM `blacklist` AS `b` WHERE (`b`.`bl_ADDER` = ? AND `b`.`bl_ADDED` = `u`.`userid`) OR (`b`.`bl_ADDER` = `u`.`userid` AND `b`.`bl_ADDED` = ?)) GROUP BY `u`.`userid`, `u`.`username`, `u`.`level` ORDER BY `last` DESC LIMIT 2', [time() - 7 * 86400, time(), $userid, $userid]);
    $left = array_diff_key(feed_cast(), $mine);
    uksort($left, fn (string $a, string $b): int => feed_dice($a . date('Ymd') . $userid, 99999) <=> feed_dice($b . date('Ymd') . $userid, 99999));
    $out = '';
    foreach ($talk as $r) {
        $out .= "<li class='real'>" . art_face_img((int)$r['userid'], 40, 'ew-face') . "<div><a href='feed.php?who={$r['userid']}' class='ew-name'>" . e((string)$r['username']) . "</a><small>Level {$r['level']}</small><small>A player</small></div>"
            . talk_form('feed.php', "<button class='ghost' name='do' value='listen' aria-label='Listen to " . e((string)$r['username']) . "'>Listen</button>", ['who' => (int)$r['userid']]) . '</li>';
    }
    foreach (array_slice($left, 0, 3 - count($talk)) as $id => $v) {
        $out .= "<li><img class='ew-face' src='feed.php?face={$id}' width='40' height='40' alt='' loading='lazy' /><div><a class='ew-name' href='feed.php?voice={$id}'>" . e($v['name']) . '</a><small>' . e($v['is']) . '</small><small>Computer-run</small></div>'
            . talk_form('feed.php', "<button class='ghost' name='do' value='listen' aria-label='Listen to " . e($v['name']) . "'>Listen</button>", ['voice' => $id]) . '</li>';
    }
    return $out === '' ? '' : "<section class='ew-meet'><h4>Worth an ear</h4><ul>{$out}</ul></section>";
}

/** The top of somebody's own page: one of the city's, or a player's. */
function feed_card(int $userid, array $who, int $ears, bool $on, bool $deaf): string
{
    $voice = $who['voice'] ?? '';
    $hidden = $voice !== '' ? ['voice' => $voice] : ['who' => $who['id']];
    $here = $voice !== '' ? "feed.php?voice={$voice}" : "feed.php?who={$who['id']}";
    $self = $voice === '' && $who['id'] === $userid;
    $but = $self ? '' : talk_form($here, "<button name='do' value='" . ($on ? 'unlisten' : 'listen') . "'" . ($on ? " class='ghost'" : '') . '>' . ($on ? 'Stop listening' : 'Listen') . '</button>'
        . ($voice !== '' ? "<button class='ghost' name='do' value='" . ($deaf ? 'undeaf' : 'deaf') . "'>" . ($deaf ? 'Uncover your ears' : 'Cover your ears') . '</button>' : ''), $hidden, 'ew-listen');
    $n = $ears === 0 ? ($self ? 'Nobody listens to you yet.' : 'No player listens yet.') : ($ears === 1 ? 'One player listens.' : number_format($ears) . ' players listen.');
    return "<section class='ew-card'>{$who['face']}<div><h4>{$who['name']}</h4><p class='ew-card-is'>{$who['is']}</p><p>{$who['bio']}</p><p class='ew-card-n'>{$n}</p>{$but}</div></section>";
}

/** The door on the phone (phone.php): the last thing said, and whether anybody has answered. */
function feed_door(int $userid): string
{
    global $db;
    if (city_shut_page('feed.php') !== '') {
        return '';
    }
    $cast = require dirname(__DIR__) . '/feed/cast.php';
    $shops = implode(', ', array_map(fn (string $k): string => "'" . $db->escape($k) . "'", array_keys(array_filter($cast, fn (array $c): bool => ($c[7] ?? 0) > 0))));       // a shop's name would be one more question
    $p = $db->row('SELECT (' . MCC_FEED_ANSWERS . ") AS `new`, `l`.`voice`, `l`.`text` FROM (SELECT 1 AS `one`) AS `o` LEFT JOIN (SELECT `voice`, `text` FROM `v4_feed_posts`
        WHERE `parent` = 0 AND `userid` = 0 AND `gone` = 0 AND `at` <= ? AND `kind` IN ('idle', 'row') AND `voice` NOT IN ({$shops}) ORDER BY `at` DESC, `id` DESC LIMIT 1) AS `l` ON 1 = 1", [$userid, $userid, time(), $userid, $userid, time()]);
    $new = (int)$p['new'];
    $v = $p['voice'] === null ? null : ($cast[$p['voice']] ?? null);
    $line = $v === null ? 'What the city says when it thinks nobody is listening.' : e($v[0]) . ' (computer-run): ' . text_show(text_cut((string)$p['text'], 90));
    return "<p style='margin:0 0 16px'><a class='btn ghost' style='display:flex;gap:12px;align-items:center;justify-content:flex-start;text-align:left;white-space:normal;font-weight:500' href='feed.php" . ($new > 0 ? '?see=you' : '') . "'>" . ui_icon('sound', 22) . '<span><b>' . MCC_FEED_NAME . '</b>. ' . ($new > 0 ? ($new === 1 ? 'Somebody has answered you.' : "{$new} answers for you.") : $line) . '</span></a></p>';
}

/** One line for a profile (viewuser.php), or '' when nobody listens. */
function feed_fact(int $userid, int $n): string
{
    $rank = feed_rank($n);
    return $rank === null ? '' : "<dt>" . MCC_FEED_NAME . "</dt><dd><a href='feed.php?who={$userid}'>{$rank[1]}</a>, " . ($n === 1 ? 'one listener' : number_format($n) . ' listeners') . '</dd>';
}
