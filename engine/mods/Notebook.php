<?php
declare(strict_types=1);

/**
 * LMCodes: a player's own notebook. A line about anybody, with a colour, which its writer sees on that person's profile, in
 * searches and on their lists; and free pages.
 *
 * It is private. Every query here asks for the reader's own number, no other page reads these tables, and there is none for
 * staff on purpose: notebook.php says so to players, so do not add one. The person who runs the server can read a database,
 * and the page says that too. notebook_forget() goes with a deleted account.
 */
const MCC_NOTE_COLOURS = ['Plain', 'Red', 'Amber', 'Green', 'Blue', 'Violet'];
const MCC_NOTE_MAX = 160;                  // characters in a line about somebody
const MCC_NOTES_MOST = 300;                // people one player may have lines about
const MCC_NOTES_PAGE = 40;
const MCC_LEAF_MAX = 4000;                 // characters on a page
const MCC_LEAF_TITLE = 60;
const MCC_LEAVES_MOST = 20;                // pages in a notebook

/** The pages about people, as tabs. */
function people_tabs(string $here): string
{
    $out = "<nav class='tabs people-tabs' aria-label='People'>";
    foreach (['search.php' => 'Search', 'targets.php' => 'Targets', 'contactlist.php' => 'Contacts', 'friendslist.php' => 'Friends', 'blacklist.php' => 'Black list', 'notebook.php' => 'Black book'] as $href => $label) {
        $out .= "<a href='{$href}'" . ($href === $here ? " class='on' aria-current='page'" : '') . ">{$label}</a>";
    }
    return $out . '</nav>';
}

/** What this player has written about these people: [userid => ['text', 'colour']]. One query. */
function notes_about(int $userid, array $ids): array
{
    global $db;
    $ids = array_values(array_unique(array_map('intval', $ids)));
    return $ids ? array_column($db->all('SELECT `about`, `text`, `colour` FROM `v4_notes` WHERE `userid` = ? AND `about` IN (' . implode(',', array_fill(0, count($ids), '?')) . ')', [$userid, ...$ids]), null, 'about') : [];
}

/** A line as its writer sees it. The colour is said in words as well. */
function note_html(array $note): string
{
    $c = (int)$note['colour'];
    return "<span class='my-note n{$c}'><span class='sr'>Your note" . ($c > 0 ? ', ' . strtolower(MCC_NOTE_COLOURS[$c] ?? '') : '') . ': </span>' . text_show($note['text']) . '</span>';
}

/** Write, change or (with no words) take out a line about somebody. Null when done, or why not. */
function note_save(int $userid, int $about, string $text, int $colour): ?string
{
    global $db;
    $text = text_clean($text);
    if ($about === $userid) {
        return 'You know what you think of yourself.';
    }
    if (text_length($text) > MCC_NOTE_MAX) {
        return 'That is longer than a line. There is room for ' . MCC_NOTE_MAX . ' characters.';
    }
    if ($text === '') {
        $db->run('DELETE FROM `v4_notes` WHERE `userid` = ? AND `about` = ?', [$userid, $about]);
        return null;
    }
    $why = null;
    $db->attempt(function () use ($db, $userid, $about, $text, $colour, &$why): bool {
        $why = null;
        $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);           // several at once take turns, so the count holds
        $have = $db->value('SELECT 1 FROM `v4_notes` WHERE `userid` = ? AND `about` = ?', [$userid, $about]) !== null;
        if (!$have && $db->value('SELECT 1 FROM `users` WHERE `userid` = ?', [$about]) === null) {
            $why = 'There is nobody by that number.';
        } elseif (!$have && (int)$db->value('SELECT COUNT(*) FROM `v4_notes` WHERE `userid` = ?', [$userid]) >= MCC_NOTES_MOST) {
            $why = 'You have lines about ' . MCC_NOTES_MOST . ' people, and there is no room for more. Take one out first.';
        } else {
            $db->run('REPLACE INTO `v4_notes` (`userid`, `about`, `colour`, `text`, `at`) VALUES (?, ?, ?, ?, ?)', [$userid, $about, isset(MCC_NOTE_COLOURS[$colour]) ? $colour : 0, $text, time()]);
        }
        return $why === null;
    });
    return $why;
}

/** The names of this player's pages, the last written first. */
function leaves_of(int $userid): array
{
    global $db;
    return $db->all('SELECT `id`, `title`, `at` FROM `v4_notebook` WHERE `userid` = ? ORDER BY `at` DESC, `id` DESC', [$userid]);
}

function leaf_get(int $userid, int $id): ?array
{
    global $db;
    return $db->row('SELECT * FROM `v4_notebook` WHERE `id` = ? AND `userid` = ?', [$id, $userid]);
}

/**
 * Keep a page. $id is 0 for a new one, begun under $mark; $rev is the saving it was opened at, so that a page left open somewhere
 * else cannot quietly undo what has been written since. Returns the page's number, or a string: why not.
 */
function leaf_save(int $userid, int $id, string $mark, int $rev, string $title, string $text): int|string
{
    global $db;
    $title = text_clean($title);
    $text = text_clean($text, true);
    if ($title === '' && $text === '') {
        return 'There is nothing on it yet.';
    }
    if (text_length($title) > MCC_LEAF_TITLE || text_length($text) > MCC_LEAF_MAX) {
        return 'That does not fit on a page. There is room for ' . number_format(MCC_LEAF_MAX) . ' characters, and this has ' . number_format(text_length($text)) . '.';
    }
    if ($title === '') {
        $title = text_cut(strtok($text, "\n") ?: 'A page', 40);
    }
    $out = 'The notebook is stuck. Try again.';
    $db->attempt(function () use ($db, $userid, $id, $mark, $rev, $title, $text, &$out): bool {
        $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        if ($id > 0) {
            $now = leaf_get($userid, $id);
            if ($now === null) {
                $out = 'That page has been torn out.';
            } elseif ((int)$now['rev'] !== $rev && ($now['title'] !== $title || $now['text'] !== $text)) {
                $out = 'You have written on this page somewhere else since you opened it here.';
            } else {
                $db->run('UPDATE `v4_notebook` SET `title` = ?, `text` = ?, `rev` = `rev` + 1, `at` = ? WHERE `id` = ? AND `userid` = ?', [$title, $text, time(), $id, $userid]);
                $out = $id;
            }
            return is_int($out);
        }
        $have = $db->value('SELECT `id` FROM `v4_notebook` WHERE `userid` = ? AND `mark` = ?', [$userid, $mark]);
        if ($have !== null) {
            $out = (int)$have;                                    // the same form, sent twice
        } elseif ((int)$db->value('SELECT COUNT(*) FROM `v4_notebook` WHERE `userid` = ?', [$userid]) >= MCC_LEAVES_MOST) {
            $out = 'All ' . MCC_LEAVES_MOST . ' pages are written on. Tear one out first.';
        } else {
            $out = (int)$db->insert('v4_notebook', ['userid' => $userid, 'mark' => $mark, 'title' => $title, 'text' => $text, 'at' => time()]);
        }
        return is_int($out);
    });
    return $out;
}

function leaf_tear(int $userid, int $id): bool
{
    global $db;
    return $db->exec('DELETE FROM `v4_notebook` WHERE `id` = ? AND `userid` = ?', [$id, $userid]) === 1;
}

/** An account is being deleted: its notebook goes with it, and so do its targets, and it comes off everybody else's. */
function notebook_forget(int $userid): void
{
    global $db;
    $db->run('DELETE FROM `v4_notes` WHERE `userid` = ? OR `about` = ?', [$userid, $userid]);
    $db->run('DELETE FROM `v4_notebook` WHERE `userid` = ?', [$userid]);
    $db->run('DELETE FROM `v4_targets` WHERE `tg_ADDER` = ? OR `tg_ADDED` = ?', [$userid, $userid]);
    friends_forget($userid);
    feed_forget($userid);
    follow_forget($userid);
}

/** On a profile: the viewer's own line about them, and whether they mean to come back. $r is the row viewuser.php reads, with my_note, my_colour and my_target. */
function note_slip(array $r): string
{
    $id = (int)$r['userid'];
    $has = $r['my_note'] !== null;
    return "<aside class='pf-slip" . ($has ? ' n' . (int)$r['my_colour'] : ' none') . "' aria-label='Your notebook'>" . ($has ? '<p>' . note_html(['text' => $r['my_note'], 'colour' => $r['my_colour']]) . '</p>' : '')
        . "<a href='notebook.php?about={$id}'>" . ($has ? 'Change your note' : 'Write a note about them') . '</a>' . ($r['my_target'] !== null ? "<a href='targets.php'>On your target list</a>" : '') . '<small>Only you see this.</small></aside>';
}
