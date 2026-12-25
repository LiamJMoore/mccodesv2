<?php
declare(strict_types=1);

/**
 * A richer profile: a rank title, how long the player has been around, their medals, a banner if they are in
 * hospital or jail, and comments other players leave.
 */
/** level reached => title. Edit freely. */
const MCC_RANKS = [1 => 'Nobody', 3 => 'Lookout', 6 => 'Runner', 10 => 'Hustler', 15 => 'Enforcer', 20 => 'Fixer', 30 => 'Lieutenant', 40 => 'Captain', 55 => 'Underboss', 75 => 'Boss', 100 => 'Kingpin', 150 => 'Legend'];
const MCC_COMMENT_MAX = 240;
const MCC_COMMENT_WAIT = 60;              // seconds between one player's comments

function profile_rank(int $level): string
{
    $title = 'Nobody';
    foreach (MCC_RANKS as $at => $name) {
        if ($level >= $at) {
            $title = $name;
        }
    }
    return $title;
}

/** How few people hold a medal, when it is few enough to be worth saying. */
function profile_rarity(int $n, int $of): string
{
    return match (true) {
        $n < 1 || $of < 10 => '', $n === 1 => '<small>Nobody else has it</small>', $n * 100 <= $of => '<small>1 in ' . number_format(intdiv($of, $n)) . '</small>',
        $n * 4 <= $of => '<small>' . max(1, intdiv($n * 100, $of)) . '% have it</small>', default => '',
    };
}

/** The card shown at the top of a profile. $r is the player's row (userid, level, signedup, hospital, hospreason, jail, jail_reason, laston); $ranks from showcase_ranks(), which puts the medals fewest people hold first. */
function profile_card(array $r, ?array $ranks = null): string
{
    $id = (int)$r['userid'];
    $days = max(0, intdiv(time() - (int)$r['signedup'], 86400));
    $earned = $ranks['earned'] ?? achievements_public(achievements_earned($id));
    $out = '';
    if ((int)($r['hospital'] ?? 0) > 0) {
        $out .= "<div class='profile-status hosp'><b>In hospital</b> for {$r['hospital']} minutes" . (($r['hospreason'] ?? '') !== '' ? '<br /><small>' . $r['hospreason'] . '</small>' : '') . '</div>';
    } elseif ((int)($r['jail'] ?? 0) > 0) {
        $out .= "<div class='profile-status jail'><b>In jail</b> for {$r['jail']} minutes" . (($r['jail_reason'] ?? '') !== '' ? '<br /><small>' . e((string)$r['jail_reason']) . '</small>' : '') . '</div>';
    }
    if (resident_named($r['username'] ?? null)) {              // they are in no contest and hold no medals; resident_panel() says how they are getting on
        return $out;
    }
    $fame = $ranks['fame'] ?? fame_of($id, $earned);
    $out .= "<div class='season-head'><div><small>Days in the game</small><b>" . number_format($days)
        . "</b></div><div><small>Medals</small><b>" . count($earned) . '</b></div><div><small>Fights won</small><b>' . number_format($fame['parts'][0][1]) . '</b></div><div><small>Crimes</small><b>' . number_format($fame['parts'][3][1]) . '</b></div><div><small>Reputation</small><b>' . e(fame_reputation($fame['total'])) . '</b></div>' . '</div>';
    $sp = function_exists('marriage_spouse') ? marriage_spouse($id) : null;
    if ($sp !== null) {
        $out .= "<p class='profile-spouse'>Married to <a href='viewuser.php?u={$sp['spouse']}'>" . e((string)$sp['username']) . '</a> for ' . number_format(intdiv(time() - (int)$sp['since'], 86400)) . ' days.</p>';
    }
    $out .= honours_row($id, $fame['done']);
    if ($earned) {
        arsort($earned);
        $rare = $ranks['rare'] ?? [];
        $held = $rare ? array_intersect_key(array_replace($rare, $earned), $earned) : $earned;
        $out .= "<div class='profile-medals'>";
        foreach (array_slice(array_keys($held), 0, 8) as $key) {
            if (isset(MCC_ACHIEVEMENTS[$key])) {
                $out .= "<span title='" . e(achievement_goal(MCC_ACHIEVEMENTS[$key])) . "'>" . medal_svg($key, true, 52) . e(MCC_ACHIEVEMENTS[$key]['name']) . profile_rarity($rare[$key] ?? 0, $ranks['of'] ?? 0) . '</span>';
            }
        }
        $out .= count($earned) > 8 ? "<a href='achievements.php?u={$id}'>all " . count($earned) . '</a>' : '';
        $out .= '</div>';
    }
    return $out . cutting_pinned($id) . (function_exists('saga_profile') ? saga_profile($id) : '');
}

/** Leave a comment on a profile. Null when left, or why not. Stored as plain text. */
function profile_comment_add(int $author, int $profile, string $text, ?int $now = null): ?string
{
    global $db;
    $now ??= time();
    $text = text_clean((string)preg_replace('/\s+/', ' ', $text));
    if ($text === '' || text_length($text) > MCC_COMMENT_MAX) {
        return 'A comment is 1 to ' . MCC_COMMENT_MAX . ' characters.';
    }
    if ($db->value('SELECT `userid` FROM `users` WHERE `userid` = ?', [$profile]) === null) {
        return 'There is no such player.';
    }
    if (talk_ignores($profile, $author)) {
        return 'They are not taking comments from you.';
    }
    // the author's own row is the lock, so the same comment from several logins is left once
    $left = $db->attempt(function () use ($db, $author, $profile, $now, $text) {
        $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$author]);
        if ((int)$db->value('SELECT COALESCE(MAX(`at`), 0) FROM `v3_profile_comments` WHERE `author` = ?', [$author]) > $now - MCC_COMMENT_WAIT) {
            return false;
        }
        $db->insert('v3_profile_comments', ['profile' => $profile, 'author' => $author, 'at' => $now, 'text' => $text]);
        return true;
    });
    if (!$left) {
        return 'Wait a minute between comments.';
    }
    if ($author !== $profile) {
        event_add($profile, "<a href='viewuser.php?u={$author}'>Someone</a> left a comment on <a href='viewuser.php?u={$profile}'>your profile</a>.");
    }
    return null;
}

/** Delete a comment: its author, the profile's owner, or staff ($staff) may. */
function profile_comment_delete(int $userid, int $comment_id, bool $staff = false): bool
{
    global $db;
    return $staff
        ? $db->exec('DELETE FROM `v3_profile_comments` WHERE `id` = ?', [$comment_id]) === 1
        : $db->exec('DELETE FROM `v3_profile_comments` WHERE `id` = ? AND (`author` = ? OR `profile` = ?)', [$comment_id, $userid, $userid]) === 1;
}

function profile_comments(int $profile, int $limit = 15): array
{
    global $db;
    return $db->all('SELECT `c`.`id`, `c`.`author`, `c`.`at`, `c`.`text`, `u`.`username` FROM `v3_profile_comments` AS `c` LEFT JOIN `users` AS `u` ON `u`.`userid` = `c`.`author`
                     WHERE `c`.`profile` = ? ORDER BY `c`.`id` DESC LIMIT ' . max(1, min($limit, 50)), [$profile]);
}

/** The comments block for the bottom of a profile, handling its own form. */
function profile_comments_block(int $profile, int $viewer, bool $staff): string
{
    $out = "<h4 id='comments'>Comments</h4>";
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['profile_do'])) {
        if (!verify_csrf_code('profile_comment', in_str('verf', 64, '', $_POST))) {
            $out .= play_expired();
        } elseif ($_POST['profile_do'] === 'add') {
            $why = profile_comment_add($viewer, $profile, in_str('text', 2000, '', $_POST));
            $out .= $why === null ? '' : play_outcome('info', 'Not left', e($why));
        } elseif ($_POST['profile_do'] === 'delete') {
            $out .= profile_comment_delete($viewer, in_int('id', 0, $_POST), $staff) ? '' : play_outcome('info', 'Not deleted', 'That comment is gone, or it is not yours to delete.');
        }
    }
    $token = request_csrf_html('profile_comment');
    $list = profile_comments($profile);
    people_prime(array_column($list, 'author'));
    $out .= "<form action='viewuser.php?u={$profile}' method='post' class='profile-say' data-play>{$token}<input type='hidden' name='profile_do' value='add' />
    <input type='text' name='text' maxlength='" . MCC_COMMENT_MAX . "' placeholder='" . ($profile === $viewer ? 'Say something on your own page' : 'Leave a word') . "' aria-label='Your comment' required /> <button type='submit' class='ghost'>Comment</button></form>";
    if (!$list) {
        $out .= "<p class='quiet'>No comments yet.</p>";
    }
    foreach ($list as $c) {
        $can = $staff || (int)$c['author'] === $viewer || $profile === $viewer;
        $out .= "<div class='profile-comment'>" . art_face_img((int)$c['author'], 40) . "<div><b><a href='viewuser.php?u={$c['author']}'>" . people_name((int)$c['author'], $c['username']) . '</a></b> <small>' . talk_when((int)$c['at']) . '</small><p>' . text_show($c['text']) . '</p></div>'
            . ($can ? "<form action='viewuser.php?u={$profile}' method='post' data-play>{$token}<input type='hidden' name='profile_do' value='delete' /><input type='hidden' name='id' value='{$c['id']}' /><button type='submit' class='linkish'>Delete</button></form>" : '') . '</div>';
    }
    return $out;
}
