<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

/** Staff: the public and staff forums. Gang forums belong to their gangs and are not touched here. */
global $db, $h;
require_once('sglobals.php');
staff_need('manage_forums');

const MCC_FORUM_AUTH = ['public' => 'Everybody', 'staff' => 'Staff only'];

match ($_GET['action'] ?? '') {
    'addforum' => addforum(),
    '', 'editforum' => editforum(),
    'delforum' => delforum(),
    default => page_stop('No such page', 'Pick something from the staff panel.', 'help', 'staff.php', 'Staff panel'),
};

/** Every forum but the gangs' own: id => name. */
function forum_names(): array
{
    global $db;
    return array_column($db->all("SELECT `ff_id`, `ff_name` FROM `forum_forums` WHERE `ff_auth` != 'gang' ORDER BY `ff_name`"), 'ff_name', 'ff_id');
}

/** The posted name, description and audience, or why they will not do. */
function forum_posted(int $id = 0): array|string
{
    global $db;
    $name = in_str('name', 100, '', $_POST);
    $desc = strip_tags(in_str('desc', 255, '', $_POST));
    if (!preg_match("/^[a-z0-9_]+([\\s]{1}[a-z0-9_]|[a-z0-9_])+$/i", $name) || $desc === '') {
        return 'Give a name of letters, digits and single spaces, and a description.';
    }
    if ((int)$db->value('SELECT COUNT(*) FROM `forum_forums` WHERE `ff_name` = ? AND `ff_id` != ?', [$name, $id]) > 0) {
        return 'Another forum has that name.';
    }
    return ['ff_name' => $name, 'ff_desc' => $desc, 'ff_auth' => in_choice('auth', array_keys(MCC_FORUM_AUTH), 'public', $_POST)];
}

function forum_fields(string $name = '', string $desc = '', string $auth = 'public'): string
{
    return staff_field('Name', 'name', $name) . staff_field('Description', 'desc', $desc) . staff_select('Who can read it', 'auth', MCC_FORUM_AUTH, $auth);
}

function addforum(): void
{
    global $db;
    $said = '';
    $made = false;
    if (staff_sent('staff_addforum', $said)) {
        // two people adding the same forum at once: the second finds the first's
        $why = names_locked(function () use ($db): string {
            $f = forum_posted();
            if (is_string($f)) {
                return $f;
            }
            $db->insert('forum_forums', $f + ['ff_lp_poster_name' => 'N/A', 'ff_lp_t_name' => 'N/A']);
            staff_log("Created {$f['ff_auth']} forum {$f['ff_name']}");
            return '';
        });
        $made = $why === '';
        $said = $made ? staff_done('Forum added.') : staff_error($why ?? 'The game is busy. Try again.');
    }
    $was = fn (string $k): string => $made ? '' : in_str($k, 255, '', $_POST);
    echo staff_page_head('New forum') . $said . staff_form('staff_forums.php?action=addforum', 'staff_addforum', forum_fields($was('name'), $was('desc'), $was('auth') ?: 'public'), 'Add the forum');
}

function editforum(): void
{
    global $db;
    $said = '';
    $id   = in_int('id');
    $get  = fn (): ?array => $db->row("SELECT `ff_id`, `ff_auth`, `ff_name`, `ff_desc` FROM `forum_forums` WHERE `ff_id` = ? AND `ff_auth` != 'gang'", [$id]);
    $f    = $id > 0 ? $get() : null;
    if ($f !== null && staff_sent('staff_editforum2', $said)) {
        $why = names_locked(function () use ($db, $id): string {
            $new = forum_posted($id);
            if (is_string($new)) {
                return $new;
            }
            $db->exec('UPDATE `forum_forums` SET `ff_name` = ?, `ff_desc` = ?, `ff_auth` = ? WHERE `ff_id` = ?', [...array_values($new), $id]);
            staff_log("Edited forum {$new['ff_name']} ({$new['ff_auth']})");
            return '';
        });
        $said = $why === '' ? staff_done('Forum saved.') : staff_error($why ?? 'The game is busy. Try again.');
        $f    = $get();
    }
    if ($f === null) {
        $rows = '';
        foreach ($db->all("SELECT `ff_id`, `ff_name`, `ff_desc`, `ff_auth`, `ff_posts`, `ff_topics` FROM `forum_forums` WHERE `ff_auth` != 'gang' ORDER BY `ff_id`") as $r) {
            $rows .= "<li><span class='shelf-pic'>" . ui_icon($r['ff_auth'] === 'staff' ? 'lock' : 'chat', 30) . "</span><div class='shelf-is'><a href='staff_forums.php?action=editforum&amp;id={$r['ff_id']}'>" . staff_text($r['ff_name']) . "</a> <small>#{$r['ff_id']}</small><dl><div><dt>Who reads it</dt><dd>" . ($r['ff_auth'] === 'staff' ? 'Staff' : 'Everybody') . '</dd></div><div><dt>Topics</dt><dd>' . number_format((int)$r['ff_topics'])
                . '</dd></div><div><dt>Posts</dt><dd>' . number_format((int)$r['ff_posts']) . "</dd></div></dl></div><div class='shelf-do'><a class='btn ghost' href='staff_forums.php?action=editforum&amp;id={$r['ff_id']}'>Edit</a></div></li>";
        }
        echo staff_page_head('Forums') . ($id > 0 ? staff_error('There is no such forum.') : '') . "<div class='shelf-top'><a class='btn' href='staff_forums.php?action=addforum'>New forum</a><a href='staff_forums.php?action=delforum'>Delete one</a></div>" . ($rows !== ''
            ? "<ul class='shelf'>{$rows}</ul>"
            : "<p class='quiet'>There are no forums.</p>");
        return;
    }
    echo staff_page_head("Editing {$f['ff_name']}") . $said . staff_form("staff_forums.php?action=editforum&id={$id}", 'staff_editforum2', forum_fields($f['ff_name'], $f['ff_desc'], $f['ff_auth']), 'Save the forum')
        . "<p><a href='staff_forums.php?action=editforum'>Edit another forum</a></p>";
}

function delforum(): void
{
    global $db;
    $said = '';
    if (staff_sent('staff_delforum', $said)) {
        $from = in_int('forum', 0, $_POST);
        $to   = in_int('forum2', 0, $_POST);
        $said = $from === $to ? staff_error('Choose a different forum to move the posts to.') : $db->transaction(function () use ($db, $from, $to): string {
            $both = array_column($db->all("SELECT `ff_id`, `ff_name` FROM `forum_forums` WHERE `ff_id` IN (?, ?) AND `ff_auth` != 'gang' FOR UPDATE", [$from, $to]), 'ff_name', 'ff_id');
            if (count($both) !== 2) {
                return staff_error('One of those forums does not exist.');
            }
            $db->exec('UPDATE `forum_posts` SET `fp_forum_id` = ? WHERE `fp_forum_id` = ?', [$to, $from]);
            $db->exec('UPDATE `forum_topics` SET `ft_forum_id` = ? WHERE `ft_forum_id` = ?', [$to, $from]);
            $db->exec('DELETE FROM `forum_forums` WHERE `ff_id` = ?', [$from]);
            recache_forum($to);
            staff_log("Deleted forum {$both[$from]}, moving its posts to {$both[$to]}");
            return staff_done("{$both[$from]} deleted. Its posts are now in {$both[$to]}.");
        });
    }
    $names = forum_names();
    echo staff_page_head('Delete a forum', 'The forum goes for good. Its topics and posts move to another one.') . $said . (count($names) > 1
        ? staff_form('staff_forums.php?action=delforum', 'staff_delforum', staff_select('Delete', 'forum', ['' => 'Choose a forum'] + $names) . staff_select('Move its posts to', 'forum2', ['' => 'Choose a forum'] + $names), 'Delete the forum', [], 'danger')
        : "<p class='quiet'>There must be a second forum to move the posts to.</p>");
}

/** Work out again a forum's counts and its latest post. */
function recache_forum(int $forum): void
{
    global $db;
    $r = $db->row('SELECT `fp_poster_name`, `fp_time`, `fp_poster_id`, `ft_name`, `ft_id` FROM `forum_posts` AS `p` LEFT JOIN `forum_topics` AS `t` ON `p`.`fp_topic_id` = `t`.`ft_id`
                   WHERE `p`.`fp_forum_id` = ? ORDER BY `p`.`fp_time` DESC LIMIT 1', [$forum]);
    $db->exec('UPDATE `forum_forums` SET `ff_lp_time` = ?, `ff_lp_poster_id` = ?, `ff_lp_poster_name` = ?, `ff_lp_t_id` = ?, `ff_lp_t_name` = ?,
               `ff_posts` = (SELECT COUNT(*) FROM `forum_posts` WHERE `fp_forum_id` = ?), `ff_topics` = (SELECT COUNT(*) FROM `forum_topics` WHERE `ft_forum_id` = ?) WHERE `ff_id` = ?',
        [(int)($r['fp_time'] ?? 0), (int)($r['fp_poster_id'] ?? 0), $r['fp_poster_name'] ?? 'N/A', (int)($r['ft_id'] ?? 0), $r['ft_name'] ?? 'N/A', $forum, $forum, $forum]);
}
$h->endpage();
