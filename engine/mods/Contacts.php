<?php
declare(strict_types=1);

/**
 * The lists a player keeps of other players: friends, enemies (the black list), mail contacts, and targets: people they
 * mean to come back to. The first three use the tables the game has always had. One piece of code serves them all but friends, who
 * have to say yes first and have a page of their own: engine/mods/Friends.php.
 *
 * A target is not an enemy: it costs nothing to keep, changes nothing between the two (no mail is stopped), and they are
 * never told or counted. It says who can be found now, by the rules of engine/mods/Seek.php about whereabouts, and sends no word of it.
 *
 * Also here: the mugger of the hour.
 */
const MCC_LISTS = [
    'friends' => ['table' => 'friendslist', 'p' => 'fl', 'counter' => 'friend_count', 'comment' => true, 'page' => 'friendslist.php', 'title' => 'Friends', 'one' => 'friend', 'donator' => true],
    'enemies' => ['table' => 'blacklist', 'p' => 'bl', 'counter' => 'enemy_count', 'comment' => true, 'page' => 'blacklist.php', 'title' => 'Black List', 'one' => 'enemy', 'donator' => false],
    'contacts' => ['table' => 'contactlist', 'p' => 'cl', 'counter' => null, 'comment' => false, 'page' => 'contactlist.php', 'title' => 'Mail Contacts', 'one' => 'contact', 'donator' => false],
    'targets' => ['table' => 'v4_targets', 'p' => 'tg', 'counter' => null, 'comment' => false, 'page' => 'targets.php', 'title' => 'Targets', 'one' => 'target', 'donator' => false, 'max' => 40],
];
const MCC_LIST_MAX = 200;                 // entries in one list, unless it says 'max'
const MCC_BLOCK_MAX = [200, 500];         // names on the black list: anybody, and a member
const MCC_ONLINE_SECONDS = 900;

function contact_comment_clean(string $text): string
{
    return substr(trim((string)preg_replace('/\s+/', ' ', strip_tags($text))), 0, 255);
}

/** Add a player to a list. Null when added, or a string saying why not. */
function contact_add(string $list, int $userid, int $who, string $comment = ''): ?string
{
    global $db;
    $L = MCC_LISTS[$list];
    if ($who === $userid) {
        return 'You cannot add yourself.';
    }
    $why = 'There is no such player.';
    $db->attempt(function () use ($db, $L, $list, $userid, $who, $comment, &$why) {
        // the player's own row is the lock: two adds at once take turns, so nobody is listed twice. The other's is locked too, since a black list ends a friendship
        friend_lock($userid, $who);
        if ($db->value('SELECT `userid` FROM `users` WHERE `userid` = ?', [$who]) === null) {
            return false;
        }
        $have = $db->all("SELECT `{$L['p']}_ADDED` AS `who` FROM `{$L['table']}` WHERE `{$L['p']}_ADDER` = ?", [$userid]);
        if (in_array($who, array_map('intval', array_column($have, 'who')), true)) {
            $why = 'They are already on this list.';
            return false;
        }
        $most = $list === 'enemies' ? block_most($userid) : ($L['max'] ?? MCC_LIST_MAX);
        if (count($have) >= $most) {
            $why = "This list is full ({$most}).";
            return false;
        }
        $row = ["{$L['p']}_ADDER" => $userid, "{$L['p']}_ADDED" => $who];
        if ($L['comment']) {
            $row["{$L['p']}_COMMENT"] = contact_comment_clean($comment);
        }
        $db->insert($L['table'], $row);
        if ($L['counter'] !== null) {
            $db->exec("UPDATE `users` SET `{$L['counter']}` = `{$L['counter']}` + 1 WHERE `userid` = ?", [$who]);
        }
        if ($L['table'] === 'blacklist') {
            friend_fell_out($userid, $who);
        }
        $why = null;
        return true;
    });
    if ($why === null && $list === 'enemies') {
        block_after($userid, $who);
    }
    return $why;
}

/** Take an entry off the player's own list. True if it was there. */
function contact_remove(string $list, int $userid, int $entry): bool
{
    global $db;
    $L = MCC_LISTS[$list];
    return $db->attempt(function () use ($db, $L, $userid, $entry) {
        $who = $db->value("SELECT `{$L['p']}_ADDED` FROM `{$L['table']}` WHERE `{$L['p']}_ID` = ? AND `{$L['p']}_ADDER` = ? FOR UPDATE", [$entry, $userid]);
        if ($who === null || $db->exec("DELETE FROM `{$L['table']}` WHERE `{$L['p']}_ID` = ? AND `{$L['p']}_ADDER` = ?", [$entry, $userid]) !== 1) {
            return false;
        }
        if ($L['counter'] !== null) {
            $db->exec("UPDATE `users` SET `{$L['counter']}` = GREATEST(`{$L['counter']}` - 1, 0) WHERE `userid` = ?", [(int)$who]);
        }
        return true;
    });
}

function contact_note(string $list, int $userid, int $entry, string $comment): bool
{
    global $db;
    $L = MCC_LISTS[$list];
    return $L['comment'] && $db->value("SELECT 1 FROM `{$L['table']}` WHERE `{$L['p']}_ID` = ? AND `{$L['p']}_ADDER` = ?", [$entry, $userid]) !== null
        && $db->exec("UPDATE `{$L['table']}` SET `{$L['p']}_COMMENT` = ? WHERE `{$L['p']}_ID` = ? AND `{$L['p']}_ADDER` = ?", [contact_comment_clean($comment), $entry, $userid]) >= 0;
}

/** Who is on a list, by name, the players before the residents. */
function contact_rows(string $list, int $userid): array
{
    global $db;
    $L = MCC_LISTS[$list];
    $comment = $L['comment'] ? "`l`.`{$L['p']}_COMMENT`" : "''";
    return $db->all("SELECT `l`.`{$L['p']}_ID` AS `entry`, {$comment} AS `comment`, `u`.`userid`, `u`.`username`, `u`.`level`, `u`.`laston`, `u`.`hospital`, `u`.`jail`, `u`.`user_level`
        FROM `{$L['table']}` AS `l` INNER JOIN `users` AS `u` ON `u`.`userid` = `l`.`{$L['p']}_ADDED` WHERE `l`.`{$L['p']}_ADDER` = ? ORDER BY " . real_first_sql('u') . ', `u`.`username`', [$userid]);
}

/** What each list says for itself. */
const MCC_LIST_WORDS = [
    'enemies' => ['lede' => 'People you would cross the street to hit.', 'icon' => 'ban', 'empty' => 'You are on good terms with everyone', 'note' => 'What they did', 'liked' => 'Most hated', 'count' => 'on their black list'],
    'contacts' => ['lede' => 'People you write to, so you need not remember a number.', 'icon' => 'mail', 'empty' => 'No addresses yet', 'note' => '', 'liked' => '', 'count' => ''],
    'targets' => ['lede' => 'People you mean to come back to. They are not told.', 'icon' => 'crosshair', 'empty' => 'Nobody in mind', 'note' => '', 'liked' => '', 'count' => ''],
];

/** A whole list page: handles its forms and prints the list. A ledger of enemies, a plain address book, a board of targets. */
function contact_page(string $list, array $ir): void
{
    global $db;
    $L = MCC_LISTS[$list];
    $W = MCC_LIST_WORDS[$list];
    $userid = (int)$ir['userid'];
    $page = $L['page'];
    echo '<h3>' . e($L['title']) . '</h3>' . people_tabs($page) . "<p class='lede'>{$W['lede']}</p>";
    if ($L['donator'] && (int)$ir['donatordays'] === 0) {
        echo talk_empty('lock', 'For members only', "This list is for members only. <a href='store.php#members'>The club</a> has the terms. <a href='friendslist.php'>Friends</a> and <a href='contactlist.php'>mail contacts</a> are open to everybody.");
        return;
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $do = in_choice('do', ['add', 'remove', 'note'], '', $_POST);
        $gone = play_outcome('info', 'Not there', 'That entry is not on your list.');
        if (!verify_csrf_code('list_' . $list, in_str('verf', 64, '', $_POST)) || $do === '') {
            echo play_expired();
        } elseif ($do === 'add') {
            $why = contact_add($list, $userid, in_int('who', 0, $_POST), in_str('comment', 1000, '', $_POST));
            echo $why === null ? play_outcome('info', 'On the list', '<b>Added.</b>') : play_outcome('info', 'Not added', e($why));
        } elseif ($do === 'remove') {
            echo contact_remove($list, $userid, in_int('entry', 0, $_POST)) ? play_outcome('info', 'Off the list', '<b>Removed.</b>') : $gone;
        } else {
            echo contact_note($list, $userid, in_int('entry', 0, $_POST), in_str('comment', 1000, '', $_POST)) ? play_outcome('info', 'Noted', '<b>Comment saved.</b>') : $gone;
        }
    }
    $token = request_csrf_code('list_' . $list);
    if ($L['counter'] !== null) {
        $count = (int)$db->value("SELECT `{$L['counter']}` FROM `users` WHERE `userid` = ?", [$userid]);
        $top = $db->all("SELECT `userid`, `username` FROM `users` WHERE `{$L['counter']}` > 0 ORDER BY `{$L['counter']}` DESC, `userid` LIMIT 5");
        echo '<p class="tally"><b>' . number_format($count) . '</b> ' . ($count === 1 ? 'player has' : 'players have') . " you {$W['count']}.";
        if ($top) {
            echo " <span>{$W['liked']}: " . implode(', ', array_map(fn ($t) => "<a href='viewuser.php?u={$t['userid']}'>" . e((string)$t['username']) . '</a>', $top)) . '.</span>';
        }
        echo '</p>';
    }
    $prefill = in_int('ID', 0, $_GET);
    $add = "<section class='add'><h4>Add " . ($L['one'] === 'enemy' ? 'an' : 'a') . " {$L['one']}</h4>" . play_form($page, 'list_' . $list, "<div><label for='who'>Player ID</label><input type='text' inputmode='numeric' id='who' name='who' required autocomplete='off' value='" . ($prefill ?: '') . "' /></div>"
        . ($L['comment'] ? "<div class='wide'><label for='comment'>{$W['note']} (optional)</label><input type='text' id='comment' name='comment' maxlength='255' /></div>" : '') . '<button>Add</button>', ['do' => 'add'], '', $token) . "<p class='quiet'>Not sure of the number? <a href='search.php'>Look them up</a>.</p></section>";
    echo $prefill > 0 ? $add : '';                      // somebody came from a profile to do just this
    $rows = contact_rows($list, $userid);
    people_prime(array_column($rows, 'userid'));
    $notes = $L['comment'] ? [] : notes_about($userid, array_column($rows, 'userid'));
    if (!$rows && $list === 'targets') {
        echo resident_match_list($ir) . "<p class='quiet tg-none'>{$W['empty']}. " . ($prefill > 0 ? 'Add them above.' : 'Whoever you add is kept here, at the top.') . '</p>';
    } elseif (!$rows) {
        echo talk_empty($W['icon'], $W['empty'], $prefill > 0 ? 'Add them above.' : 'Add somebody below, or from their profile.');
    } elseif ($list === 'targets') {
        echo target_board($rows, $notes, $ir, $token);
    } else {
        echo real_list($rows, function (array $r) use ($list, $L, $W, $page, $notes, $token): string {
            $id = (int)$r['userid'];
            $real = real_person($r);
            $busy = (int)$r['hospital'] > 0 || (int)$r['jail'] > 0;
            $out = "<li class='" . folk_kind($r) . "'><a class='pic' href='viewuser.php?u={$id}' tabindex='-1' aria-hidden='true'>" . art_face_img($id, 52) . "</a><div class='who'><b><a href='viewuser.php?u={$id}'>" . plate_name($id, (string)$r['username']) . "</a></b><small>Level {$r['level']}, ID {$id}</small>" . people_state($r) . (isset($notes[$id]) ? note_html($notes[$id]) : '') . '</div>';
            if ($L['comment']) {
                $note = (string)$r['comment'];
                $out .= "<details class='note' id='note{$r['entry']}'><summary>" . ($note === '' ? "<span class='none'>Write a note</span>" : e($note)) . '</summary>' . play_form($page, 'list_' . $list, "<input type='text' name='comment' maxlength='255' value='" . e($note) . "' aria-label='{$W['note']}' /><button class='ghost'>Save</button>", ['do' => 'note', 'entry' => $r['entry']], '', $token) . '</details>';
            }
            $mail = !$real ? '' : "<a class='btn" . ($list === 'contacts' ? '' : ' ghost') . "' href='mailbox.php?action=compose&amp;ID={$id}'>Write</a>";
            return $out . "<div class='acts'>" . match ($list) {
                'enemies' => "<a class='btn" . ($busy ? ' ghost' : ' danger') . "' href='attack.php?ID={$id}'>Attack</a>" . $mail,
                default => $mail,
            } . play_form($page, 'list_' . $list, "<button class='off'>Remove</button>", ['do' => 'remove', 'entry' => $r['entry']], '', $token) . '</div></li>';
        }, "<ul class='of-{$list}'>");
    }
    echo ($rows && $list === 'targets' ? resident_match_list($ir) : '') . ($prefill > 0 ? '' : $add);
}

/** Which strip a target hangs on: 'now' when nothing the page may tell stands in the way, 'laid' when they cannot be hit at all, or 'away'. $r is from seek_rows(). */
function target_state(array $r, array $ir): string
{
    return match (true) {
        (int)$r['hospital'] > 0 || (int)$r['jail'] > 0 || (int)$r['fedjail'] > 0 || (int)$r['hp'] < 5 => 'laid',
        $r['known'] && (int)$r['location'] === (int)$ir['location'] && ((int)$ir['gang'] <= 0 || (int)$r['gang'] !== (int)$ir['gang']) => 'now',
        default => 'away',
    };
}

/** The targets, as frames on strips of film: who can be found now, who is somewhere else, and who is laid up. $rows from contact_rows(). */
function target_board(array $rows, array $notes, array $ir, string $token): string
{
    $entry = array_column($rows, 'entry', 'userid');
    usort($rows, fn (array $a, array $b): int => (int)$b['laston'] <=> (int)$a['laston']);
    $strips = ['now' => [], 'away' => [], 'laid' => []];
    foreach (seek_rows(array_map('intval', array_column($rows, 'userid')), (int)$ir['userid']) as $r) {
        $strips[target_state($r, $ir)][] = $r;
    }
    $out = '';
    foreach (['now' => ['In reach', 'In your city and on their feet. Attacking costs what it always costs.'], 'away' => ['Somewhere else', 'You would have to go to them, or wait.'], 'laid' => ['Laid up', 'Nobody can touch them until they are out.']] as $key => [$title, $words]) {
        if (!$strips[$key]) {
            continue;
        }
        $out .= "<section class='strip s-{$key}'><header><h4>{$title}</h4><p>{$words}</p></header><ul>";
        foreach ($strips[$key] as $r) {
            $id = (int)$r['userid'];
            $on = (int)$r['laston'] > time() - MCC_ONLINE_SECONDS;
            $where = match (true) {
                (int)$r['hospital'] > 0 => 'In hospital, ' . number_format((int)$r['hospital']) . ' min',
                (int)$r['jail'] > 0 => 'In jail, ' . number_format((int)$r['jail']) . ' min',
                (int)$r['fedjail'] > 0 => 'In federal jail',
                (int)$r['user_level'] === 0 && (int)$r['location'] === 0 && $r['known'] => 'Has left the city',
                $key === 'laid' => 'Out cold',
                $key === 'away' && $r['known'] && (int)$r['location'] === (int)$ir['location'] => 'In your own gang',
                default => $r['place'],
            };
            // no button for whoever has left, is in no city just now, or is on the player's own side
            $hit = $key === 'now' || ($key === 'away' && ((int)$r['unseen'] === 1 || ($r['known'] && (int)$r['location'] > 0)) && ((int)$ir['gang'] <= 0 || (int)$r['gang'] !== (int)$ir['gang']));
            $out .= "<li><a class='frame' href='viewuser.php?u={$id}' tabindex='-1' aria-hidden='true'>" . art_face_img($id, 120) . "</a><div class='who'><b><a href='viewuser.php?u={$id}'>" . plate_name($id, (string)$r['username']) . "</a></b><small>Level {$r['level']}. {$where}</small>"
                . ($on ? "<span class='st st-on'>About now</span>" : "<span class='st'>" . ((int)$r['user_level'] === 0 ? 'Computer-run' : seek_last((int)$r['laston'])) . '</span>') . (isset($notes[$id]) ? note_html($notes[$id]) : '') . "</div><div class='acts'>"
                . (!$hit ? '' : "<a class='btn" . ($key === 'now' ? ' danger' : ' ghost') . "' href='attack.php?ID={$id}'>Attack</a>") . "<a class='off' href='notebook.php?about={$id}'>Note</a>"
                . play_form('targets.php', 'list_targets', "<button class='off'>Remove</button>", ['do' => 'remove', 'entry' => $entry[$id]], '', $token) . '</div></li>';
        }
        $out .= '</ul></section>';
    }
    return $out . "<p class='quiet'>" . count($rows) . ' of ' . MCC_LISTS['targets']['max'] . " places taken. While somebody is lying low, or has a price on their head, nobody will say where they are.</p>";
}

/**
 * The mugger of the hour: who has taken the most money in muggings over the last hour.
 * Returns ['userid', 'username', 'total', 'muggings'] or null. Worked out at most once a page.
 */
function mugger_of_the_hour(): ?array
{
    return once('mugger_hour', function () {
        global $db;
        return $db->row("SELECT `a`.`attacker` AS `userid`, `u`.`username`, SUM(`a`.`stole`) AS `total`, COUNT(*) AS `muggings` FROM `attacklogs` AS `a` INNER JOIN `users` AS `u` ON `u`.`userid` = `a`.`attacker`
            WHERE `a`.`time` > ? AND `a`.`result` = 'won' AND `a`.`stole` > 0 AND `u`.`user_level` <> 0" . cast_not_sql() . " GROUP BY `a`.`attacker`, `u`.`username` ORDER BY `total` DESC, `a`.`attacker` LIMIT 1", [time() - 3600]);
    });
}

function mugger_banner(): string
{
    $m = mugger_of_the_hour();
    return $m === null ? '' : "<div class='store-note'><b>Mugger of the hour:</b> <a href='viewuser.php?u={$m['userid']}'>" . e((string)$m['username']) . '</a> has taken ' . money_formatter((int)$m['total']) . ' in '
        . (int)$m['muggings'] . ((int)$m['muggings'] === 1 ? ' mugging' : ' muggings') . ". <a href='bounties.php'>Put a price on their head</a></div>";
}
