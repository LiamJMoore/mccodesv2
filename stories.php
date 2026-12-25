<?php
declare(strict_types=1);
/**
 * LMCodes: who is rising in the city and who is falling, told as stories, and whoever a player follows.
 *
 *   stories.php              the one to read today, those they follow, and the latest
 *   stories.php?id=12        one story, and what went before it
 *   stories.php?see=mine     everything that became of those they follow, and the list of them
 *   stories.php?of=gangs&p=2 the list, narrowed, from its second page
 *
 * The stories are made by the clock in engine/mods/Tales.php and TaleDesk.php; following is engine/mods/Follow.php.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$editor = is_staff() && check_access('edit_newspaper');
$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_choice('do', ['follow', 'unfollow', 'unnamed', 'quiet', 'drop'], '', $_POST);
    $kind = in_choice('kind', array_keys(MCC_FOLLOW_KINDS), '', $_POST);
    $id = in_int('id', 0, $_POST);
    if ($do === '' || !link_token_ok()) {
        $said = play_expired();
    } elseif ($do === 'follow' || $do === 'unfollow') {
        $name = e(tale_names(["[[{$kind}:{$id}]]"])["{$kind}{$id}"][0] ?? '');
        $back = $name === '' ? '' : " <a href='" . ['p' => 'viewuser.php?u=', 'g' => 'gangs.php?action=view&amp;ID=', 'f' => 'firms.php?f='][$kind] . "{$id}'>Back to {$name}</a>";
        $name = $name === '' ? 'them' : $name;
    }
    if ($said !== '') {
        // it is too old to be done
    } elseif ($do === 'follow') {
        $why = follow_on($userid, $kind, $id);
        $said = $why === null ? play_outcome('win', "You follow {$name} now", 'When something comes of it, it is here, and you are told, though not more than once in ' . MCC_FOLLOW_REST / 3600 . " hours. They are not told.{$back}")
            : play_outcome('info', 'Nothing changed', e($why));
    } elseif ($do === 'unfollow') {
        $said = follow_off($userid, $kind, $id) ? play_outcome('info', "You have let {$name} go", "You will hear no more about it from us.{$back}") : play_outcome('info', 'Nothing changed', "You were not following {$name}.{$back}");
    } elseif ($do === 'unnamed') {
        $said = follow_unnamed($userid) > 0 ? play_outcome('info', 'Let go', 'They have their peace, and you have the room.') : play_outcome('info', 'Nothing changed', 'There was nobody to let go.');
    } elseif ($do === 'quiet') {
        $quiet = in_int('quiet', 0, $_POST) === 1;
        follow_quiet($userid, $quiet);
        $said = play_outcome('info', $quiet ? 'Not a word' : 'We will let you know', $quiet ? 'What becomes of them is on this page, and the bell stays out of it.' : 'The bell rings when something has become of them.');
    } elseif ($editor) {
        $done = tale_drop($id);
        $done ? stafflog_add("Took story {$id} out of the news") : null;
        page_stop($done ? 'Taken out' : 'Nothing changed', $done ? 'It is gone from here and from the paper, and will not be told again.' : 'It is gone already.', 'news', 'stories.php', 'The stories');
    } else {
        $said = play_outcome('info', 'That is for staff', '');
    }
}
$mine = $db->all('SELECT `f`.`kind`, `f`.`target`, `f`.`name`, `f`.`over`, `f`.`since`, `m`.`seen`, `m`.`quiet` FROM `v4_follow` AS `f` INNER JOIN `v4_follow_me` AS `m` ON `m`.`userid` = `f`.`userid` WHERE `f`.`userid` = ? ORDER BY `f`.`over`, `f`.`since` DESC, `f`.`target`', [$userid]);
$keys = array_fill_keys(array_map(fn (array $f): string => $f['kind'] . $f['target'], $mine), true);
$seen = (int)($mine[0]['seen'] ?? 0);
$page = max(1, min(500, in_int('p', 1, $_GET)));
$id = in_int('id', 0, $_GET);

if ($id > 0) {
    $s = tale_list('`s`.`id` = ?', [$id], 1)[0] ?? null;
    if ($s === null) {
        echo $said;
        page_stop('That story is gone', 'It was taken out, or it is too old to be kept. <a href="stories.php">The latest</a> are all here.', 'news', 'stories.php', 'The stories');
    }
    $far = tale_before($s);
    $names = tale_names(array_merge(tale_texts($s), array_column($far, 'head')), [$s, ...$far]);
    echo "{$said}<div class='st-one'>" . tale_article($s, $names, $keys, $userid, $far, $editor) . "<p><a class='btn ghost' href='stories.php'>More stories</a></p></div>";
    $h->endpage();
    exit;
}

/** Everybody this player follows, with a way to stop. Their names are as they are now, and nobody is shown who is not to be named. */
$people = function (array $mine): string {
    $marks = array_map(fn (array $f): string => "[[{$f['kind']}:{$f['target']}]]", $mine);
    $names = tale_names($marks, array_map(fn (array $f): array => ['gang' => $f['kind'] === 'g' ? $f['target'] : 0, 'gangn' => $f['name'], 'firm' => $f['kind'] === 'f' ? $f['target'] : 0, 'firmn' => $f['name']], $mine));
    $out = '';
    $shy = 0;
    foreach ($mine as $i => $f) {
        if ($f['kind'] === 'p' && ($names["p{$f['target']}"][0] ?? '') === '') {
            $shy++;
            continue;
        }
        $out .= '<li><span>' . tale_html($marks[$i], $names) . '<small>' . ((int)$f['over'] === 1 ? 'Gone. ' : '') . 'Followed since ' . date('j F', (int)$f['since']) . '</small></span>' . follow_button((string)$f['kind'], (int)$f['target'], true, 'Stop') . '</li>';
    }
    return "<ul class='st-people'>{$out}</ul>" . ($shy === 0 ? '' : "<p class='quiet'>And {$shy} more, not to be named, of whom nothing is told.</p>" . talk_form('stories.php?see=mine', "<button class='btn ghost'>Let go of what cannot be told</button>", ['do' => 'unnamed'], 'fo'));
};

if (in_choice('see', ['mine'], '', $_GET) === 'mine') {
    $lines = $mine ? follow_lines($userid, MCC_FOLLOW_PAGE, 0, $page, null, $more) : [];
    $more ??= false;
    echo "<h3>Those you follow</h3>{$said}";
    if (!$mine) {
        echo talk_empty('eye', 'You follow nobody', 'Pick somebody out of <a href="stories.php">the stories</a>, or press Follow on anybody&rsquo;s profile, a gang&rsquo;s page or a company&rsquo;s. You are told what becomes of them.');
    } else {
        $quiet = (int)$mine[0]['quiet'] === 1;
        echo "<div class='st-page'><div><h4>What became of them</h4>" . ($lines ? follow_items($lines, follow_names($lines), $seen) : "<p class='quiet'>Nothing yet. It will be here when there is.</p>")
            . ($more || $page > 1 ? "<nav class='pager' aria-label='Pages'>" . ($page > 1 ? "<a class='btn ghost' href='stories.php?see=mine&amp;p=" . ($page - 1) . "'>Newer</a>" : '') . ($more ? "<a class='btn ghost' href='stories.php?see=mine&amp;p=" . ($page + 1) . "'>Older</a>" : '') . '</nav>' : '')
            . '</div><aside><h4>' . count($mine) . ' of ' . MCC_FOLLOW_MOST . '</h4>' . $people($mine)
            . "<p class='quiet'>" . ($quiet ? 'The bell is not rung about them.' : 'The bell is rung about them, once in ' . MCC_FOLLOW_REST / 3600 . ' hours at the most.') . '</p>'
            . talk_form('stories.php?see=mine', "<button class='btn ghost'>" . ($quiet ? 'Ring the bell for them' : 'Leave the bell out of it') . '</button>', ['do' => 'quiet', 'quiet' => $quiet ? 0 : 1], 'fo') . '</aside></div>';
        if ($page === 1 && $lines && (int)$lines[0]['id'] > $seen) {
            follow_read($userid, (int)$lines[0]['id']);
        }
    }
    echo "<p><a class='btn ghost' href='stories.php'>All the stories</a></p>";
    $h->endpage();
    exit;
}

$of = in_choice('of', array_keys(MCC_TALE_SHELVES), '', $_GET);
$kinds = $of === '' ? '1 = 1' : "`s`.`kind` IN ('" . implode("', '", MCC_TALE_SHELVES[$of][1]) . "')";
$top = $of === '' ? tale_lead() : null;                                         // it is not in the list, on whatever page
$lead = $page === 1 ? $top : null;
$far = $lead === null ? [] : tale_before($lead, 4);
$all = tale_list($kinds . ' AND `s`.`id` <> ?', [(int)($top['id'] ?? 0)], MCC_TALE_PAGE + 1, ($page - 1) * MCC_TALE_PAGE);
$more = count($all) > MCC_TALE_PAGE;
$all = array_slice($all, 0, MCC_TALE_PAGE);
$lines = $mine ? follow_lines($userid, 41) : [];
$new = count(array_filter($lines, fn (array $l): bool => (int)$l['id'] > $seen));
$new = $new > 40 ? '40 or more' : (string)$new;
$lines = array_slice($lines, 0, 5);
$texts = $lead === null ? [] : array_merge(tale_texts($lead), array_column($far, 'head'));
foreach ($all as $s) {
    array_push($texts, $s['head'], implode(' ', array_slice(explode("\n", (string)$s['body']), 0, 2)));
}
$names = tale_names($texts, [...($lead === null ? [] : [$lead]), ...$far, ...$all]);
echo "{$said}<nav class='st-tabs' aria-label='What about'><a href='stories.php'" . ($of === '' ? " aria-current='page'" : '') . ">All of it</a><a href='stories.php?see=mine'>Those you follow" . ($new !== '0' ? "<b>{$new} new</b>" : '') . '</a>';
foreach (MCC_TALE_SHELVES as $k => [$title]) {
    echo "<a href='stories.php?of={$k}'" . ($of === $k ? " aria-current='page'" : '') . ">{$title}</a>";
}
echo "</nav><div class='st-page'><div>";
echo $lead !== null ? tale_article($lead, $names, $keys, $userid, $far) : '<h3>' . ($of === '' ? 'Who is rising, and who is not' : MCC_TALE_SHELVES[$of][0]) . '</h3>';
if ($all) {
    echo ($lead !== null ? '<h4>And besides</h4>' : '') . tale_rows($all, $names);
} elseif ($lead === null) {
    echo talk_empty('news', 'Nothing to tell', 'Nobody has been thrown out, bought up or found out lately. Give them a day. The <a href="wire.php">Wire</a> has the small things.');
}
$to = fn (int $p): string => 'stories.php?' . ($of !== '' ? "of={$of}&amp;" : '') . "p={$p}";
echo $more || $page > 1 ? "<nav class='pager' aria-label='Pages'>" . ($page > 1 ? "<a class='btn ghost' href='" . $to($page - 1) . "'>Newer</a>" : '') . ($more ? "<a class='btn ghost' href='" . $to($page + 1) . "'>Older</a>" : '') . '</nav>' : '';
echo '</div><aside><h4>Those you follow</h4>';
if (!$mine) {
    echo '<p>You follow nobody yet. Press Follow under a story, on a profile, or on the page of a gang or a company, and you are told what becomes of them. They never know.</p>';
} else {
    echo ($lines ? follow_items($lines, follow_names($lines), $seen) : '<p>' . count($mine) . ' of ' . MCC_FOLLOW_MOST . ', and nothing has become of any of them yet.</p>') . "<p><a class='btn ghost' href='stories.php?see=mine'>" . ($new !== '0' ? 'All that is new' : 'All of it, and who they are') . '</a></p>';
}
echo "</aside></div><p class='quiet'>Everything here happened. Residents of the city, who are nobody&rsquo;s account, are marked. Who runs the place now is in <a href='power.php'>the pecking order</a>. If you would sooner not be in it, <a href='newspaper.php'>the paper</a> has a button at the foot of the page, and it goes for these too.</p>";
$h->endpage();
