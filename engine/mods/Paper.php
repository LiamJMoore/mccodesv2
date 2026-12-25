<?php
declare(strict_types=1);

/**
 * The players' pages of the paper: written by anybody, chosen by editors, printed every Monday (press.php).
 *
 * A piece is plain text. It waits until an editor has read it and approved it, and nobody else sees it before that. Editors
 * are players the staff have chosen, and staff who may edit the newspaper; nobody decides on their own piece. On Monday the
 * first page anybody opens sends what has been approved to print, up to MCC_PAPER_PIECES of them and one from each writer;
 * the rest wait for the week after. The writer is paid a small fee and readers can tip. If nobody writes and nobody edits,
 * there is still an edition: the week in figures, which the game writes itself.
 */
const MCC_PAPER_TITLE = 80;
const MCC_PAPER_LEAST = 200;               // characters in a piece, at least...
const MCC_PAPER_MOST = 3000;               // ...and at most
const MCC_PAPER_WAITING = 2;               // pieces one writer can have waiting to be read
const MCC_PAPER_DAY = 3;                   // pieces one writer can send in 24 hours
const MCC_PAPER_PIECES = 6;                // in one edition
const MCC_PAPER_FEE = 2500;                // to the writer, when it is printed
const MCC_PAPER_TIPS = [100, 500, 1000];   // what a reader can tip, once for each piece
const MCC_PAPER_WHY = 200;                 // characters in an editor's reason
const MCC_PAPER_LEVEL = 3;                 // to send a piece
const MCC_PAPER_KINDS = ['report' => 'Report', 'opinion' => 'Opinion', 'story' => 'Story', 'guide' => 'How-to', 'notice' => 'Notice'];

/** May this player read what has been sent in, and choose? */
function paper_editor(array $ir): bool
{
    global $db;
    return once('paper_editor_' . (int)$ir['userid'], fn (): bool => (int)$ir['mailban'] === 0 && ($db->value('SELECT 1 FROM `v4_paper_editors` WHERE `userid` = ?', [(int)$ir['userid']]) !== null || ((int)$ir['user_level'] > 1 && check_access('edit_newspaper'))));
}

/** Why this player cannot send a piece, or null. */
function paper_bar(array $ir): ?string
{
    global $db;
    if ((int)($ir['forumban'] ?? 0) > 0 || chat_barred(chat_player((int)$ir['userid'])) !== null) {
        return 'You are banned from writing to other players, so the paper cannot take anything from you.';
    }
    if ((int)$ir['level'] < MCC_PAPER_LEVEL) {
        return 'The paper takes pieces from level ' . MCC_PAPER_LEVEL . '. See a bit of the city first, then tell us about it.';
    }
    $r = $db->row("SELECT COALESCE(SUM(`state` = 'sent'), 0) AS `waiting`, COALESCE(SUM(`sent` > ?), 0) AS `today` FROM `v4_paper` WHERE `userid` = ?", [time() - 86400, (int)$ir['userid']]);
    return match (true) {
        (int)$r['waiting'] >= MCC_PAPER_WAITING => 'You have ' . MCC_PAPER_WAITING . ' pieces waiting to be read. Send more when an editor has got to them.',
        (int)$r['today'] >= MCC_PAPER_DAY => 'That is ' . MCC_PAPER_DAY . ' in one day. Sleep on the next one.',
        default => null,
    };
}

/** Send a piece in. $title and $body have been through text_clean(). Null when sent, or why not. */
function paper_send(array $ir, string $kind, string $title, string $body): ?string
{
    global $db;
    $n = text_length($body);
    $why = match (true) {
        !isset(MCC_PAPER_KINDS[$kind]) => 'Say what kind of piece it is.',
        $title === '' || text_length($title) > MCC_PAPER_TITLE => 'It needs a headline of up to ' . MCC_PAPER_TITLE . ' characters.',
        $n < MCC_PAPER_LEAST => 'That is ' . number_format($n) . ' characters. A piece needs at least ' . MCC_PAPER_LEAST . '.',
        $n > MCC_PAPER_MOST || strlen($body) > 60000 => 'That is ' . number_format($n) . ' characters. A piece can have ' . number_format(MCC_PAPER_MOST) . '.',
        default => null,
    };
    if ($why !== null) {
        return $why;
    }
    $why = 'That did not go through. Try again.';
    return $db->attempt(function () use ($db, $ir, $kind, $title, $body, &$why): bool {
        $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [(int)$ir['userid']]);
        if (($why = paper_bar($ir)) !== null) {
            return false;
        }
        $db->insert('v4_paper', ['userid' => (int)$ir['userid'], 'kind' => $kind, 'title' => $title, 'body' => $body, 'sent' => time()]);
        return true;
    }) ? null : $why;
}

/** What an editor's decision is tied to: if the piece is not the one they read, the decision does not count. */
function paper_seal(array $piece): string
{
    return md5($piece['title'] . "\n" . $piece['body']);
}

/** An editor approves a piece or sends it back with a reason. Null when done, or why not. */
function paper_decide(array $editor, int $id, bool $yes, string $seal, string $reason): ?string
{
    global $db;
    if (!paper_editor($editor)) {
        return 'That is for editors.';
    }
    $p = $db->row("SELECT * FROM `v4_paper` WHERE `id` = ? AND `state` = 'sent'", [$id]);
    if ($p === null) {
        return 'Somebody has already dealt with that one.';
    }
    if ((int)$p['userid'] === (int)$editor['userid']) {
        return 'You wrote it. Another editor has to read it.';
    }
    if (!hash_equals(paper_seal($p), $seal)) {
        return 'That is not the piece you read. Look at it again.';
    }
    if (!$yes && ($reason === '' || text_length($reason) > MCC_PAPER_WHY)) {
        return 'Tell the writer why, in up to ' . MCC_PAPER_WHY . ' characters.';
    }
    if ($db->exec("UPDATE `v4_paper` SET `state` = ?, `editor` = ?, `decided` = ?, `why` = ? WHERE `id` = ? AND `state` = 'sent'", [$yes ? 'approved' : 'returned', (int)$editor['userid'], time(), $yes ? '' : $reason, $id]) !== 1) {
        return 'Somebody has already dealt with that one.';
    }
    event_add((int)$p['userid'], $yes ? 'The paper will print <b>' . text_show($p['title']) . "</b>. Look for it in <a href='press.php'>a Monday edition</a>."
        : 'The paper has sent back <b>' . text_show($p['title']) . "</b>. <a href='press.php?see=mine'>Read why</a>. You can change it and try again.");
    return null;
}

/** The writer takes back a piece that has not been printed. */
function paper_withdraw(int $userid, int $id): bool
{
    global $db;
    return $db->exec("UPDATE `v4_paper` SET `state` = 'withdrawn', `decided` = ? WHERE `id` = ? AND `userid` = ? AND `state` IN ('sent', 'approved')", [time(), $id, $userid]) === 1;
}

/** An editor takes a printed piece out of its edition. The words stay on record for staff. */
function paper_pull(array $editor, int $id): bool
{
    global $db;
    return paper_editor($editor) && $db->exec("UPDATE `v4_paper` SET `state` = 'pulled', `editor` = ? WHERE `id` = ? AND `state` = 'printed'", [(int)$editor['userid'], $id]) === 1;
}

/** Tip the writer of a printed piece, once. Null when done, or why not. */
function paper_tip(int $userid, int $id, int $amount): ?string
{
    global $db;
    if (!in_array($amount, MCC_PAPER_TIPS, true)) {
        return 'Pick one of the amounts.';
    }
    $p = $db->row("SELECT `userid`, `title` FROM `v4_paper` WHERE `id` = ? AND `state` = 'printed'", [$id]);
    if ($p === null) {
        return 'That piece is not in the paper.';
    }
    if ((int)$p['userid'] === $userid) {
        return 'You wrote it.';
    }
    $why = 'You have already tipped them for that one.';
    $ok = $db->attempt(function () use ($db, $userid, $id, $amount, $p, &$why): bool {
        if ($db->exec('INSERT IGNORE INTO `v4_paper_tips` (`piece`, `userid`, `amount`, `at`) VALUES (?, ?, ?, ?)', [$id, $userid, $amount, time()]) !== 1) {
            return false;
        }
        if (!wallet_send($userid, (int)$p['userid'], 'money', $amount)) {
            $why = 'You do not have ' . money_formatter($amount) . ' on you.';
            return false;
        }
        return true;
    });
    if ($ok) {
        event_add((int)$p['userid'], 'A reader tipped you ' . money_formatter($amount) . " for <a href='press.php'>" . text_show($p['title']) . '</a>.');
    }
    return $ok ? null : $why;
}

/** Everything printed in an edition, with the writer and the tips. One query. */
function paper_edition(string $week, int $reader = 0): array
{
    global $db;
    return $db->all("SELECT `p`.*, `u`.`username`, `u`.`level`, COALESCE(SUM(`t`.`amount`), 0) AS `tips`, COUNT(`t`.`userid`) AS `tippers`, COALESCE(MAX(`t`.`userid` = ?), 0) AS `tipped`
                     FROM `v4_paper` AS `p` LEFT JOIN `users` AS `u` ON `u`.`userid` = `p`.`userid` LEFT JOIN `v4_paper_tips` AS `t` ON `t`.`piece` = `p`.`id`
                     WHERE `p`.`week` = ? AND `p`.`state` = 'printed' GROUP BY `p`.`id` ORDER BY `p`.`id`", [$reader, $week]);
}

/** The first moment of a week written as turf_week() writes it, or 0 if it is not one. */
function paper_week_start(string $week): int
{
    return preg_match('/^20\d\d-W[0-5]\d$/', $week) ? (int)strtotime(str_replace('-', '', $week)) : 0;
}

/** The week before an edition, in sentences the game writes by itself: safe HTML. Four queries. */
function paper_column(string $week): array
{
    global $db;
    $to = paper_week_start($week);
    $from = $to - 7 * 86400;
    $n = fn (int $n, string $one, string $many): string => number_format($n) . ' ' . ($n === 1 ? $one : $many);
    $news = array_map('intval', array_column($db->all('SELECT `w`.`kind`, COUNT(*) AS `n` FROM `v4_wire` AS `w` LEFT JOIN `users` AS `u` ON `u`.`userid` = `w`.`userid` WHERE `w`.`at` >= ? AND `w`.`at` < ? AND ' . MCC_WIRE_PLAYERS . cast_not_sql('`w`.`userid`') . ' GROUP BY `w`.`kind`', [$from, $to]), 'n', 'kind'));
    $joined = (int)$db->value('SELECT COUNT(*) FROM `users` WHERE `signedup` >= ? AND `signedup` < ? AND `user_level` = 1' . cast_not_sql('`userid`'), [$from, $to]);
    $out = [$joined > 0 ? $n($joined, 'person', 'people') . ' got off the train with one bag and an idea.' : 'Nobody new got off the train. The buffet car has asked for a refund.'];
    if (($news['heist'] ?? 0) + ($news['money'] ?? 0) > 0) {
        $out[] = 'The banks report ' . $n(($news['heist'] ?? 0) + ($news['money'] ?? 0), 'matter', 'matters') . ' of concern to their insurers.';
    }
    if (($news['fight'] ?? 0) > 0) {
        $out[] = $n($news['fight'], 'fight was', 'fights were') . ' worth writing down. The hospital wrote down the rest.';
    }
    if (($news['level'] ?? 0) > 0) {
        $out[] = 'People are talking about ' . $n($news['level'], 'name', 'names') . ' they had not heard a week ago.';
    }
    $best = [];
    foreach (ladder_winners(turf_week($from + 86400)) as $band => $r) {
        $best[] = "<a href='viewuser.php?u={$r['userid']}'>" . e($r['username']) . '</a> (' . lcfirst(ladder_band_name($band)) . ')';
    }
    if ($best) {
        $out[] = 'Busiest of the week: ' . implode(', ', $best) . ". <a href='ladders.php'>This week's ladders</a> are open.";
    }
    $held = array_map(fn (array $r): string => gang_show($r['gangNAME']) . ' held ' . e($r['cityname']), $db->all('SELECT `g`.`gangNAME`, `c`.`cityname` FROM `v3_turf` AS `t` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `t`.`gang` INNER JOIN `cities` AS `c` ON `c`.`cityid` = `t`.`city`
        WHERE `t`.`week` = ? AND `t`.`points` > 0 AND NOT EXISTS (SELECT 1 FROM `v3_turf` AS `x` WHERE `x`.`week` = `t`.`week` AND `x`.`city` = `t`.`city` AND (`x`.`points` > `t`.`points` OR (`x`.`points` = `t`.`points` AND `x`.`gang` < `t`.`gang`))) ORDER BY `c`.`cityid` LIMIT 5', [turf_week($from + 86400)]));
    if ($held) {
        $out[] = implode(', ', $held) . '.';
    }
    return $out;
}

/** The editions there are, newest first: [['week', 'pieces'], ...], the running one always among them. */
function paper_editions(int $limit = 12): array
{
    global $db;
    $rows = $db->all("SELECT `week`, COUNT(*) AS `pieces` FROM `v4_paper` WHERE `state` = 'printed' GROUP BY `week` ORDER BY `week` DESC LIMIT " . max(1, min($limit, 60)));
    if (!in_array(turf_week(), array_column($rows, 'week'), true)) {
        array_unshift($rows, ['week' => turf_week(), 'pieces' => 0]);
    }
    return $rows;
}

/** Send what has been approved to print, as the edition of $week. The caller has made sure it runs once. Returns how many. */
function paper_print(string $week): int
{
    global $db;
    $done = [];
    foreach ($db->all("SELECT `id`, `userid`, `title` FROM `v4_paper` WHERE `state` = 'approved' ORDER BY `id` LIMIT 200") as $p) {
        if (count($done) >= MCC_PAPER_PIECES || isset($done[(int)$p['userid']])) {
            continue;
        }
        $ok = $db->attempt(function () use ($db, $p, $week): bool {
            if ($db->exec("UPDATE `v4_paper` SET `state` = 'printed', `week` = ?, `decided` = ? WHERE `id` = ? AND `state` = 'approved'", [$week, time(), $p['id']]) !== 1) {
                return false;
            }
            kin_pay((int)$p['userid'], MCC_PAPER_FEE, 0, 'printed in the paper');
            return true;
        });
        if ($ok) {
            $done[(int)$p['userid']] = true;
            event_add((int)$p['userid'], "<a href='press.php'>" . text_show($p['title']) . '</a> is in the paper. ' . money_formatter(MCC_PAPER_FEE) . ' from the cashier, and readers can tip.');
        }
    }
    if ($done) {
        wire_post('event', 0, 'The paper is out, with ' . count($done) . (count($done) === 1 ? ' piece' : ' pieces') . ' from the city');
    }
    return count($done);
}

/** Runs as each page draws its skyline; almost always one comparison. On the first page of a new week, the paper goes to print. */
function paper_tick(array $ir): string
{
    global $db, $set;
    $week = turf_week();
    $was = (string)($set['engine_paper_week'] ?? $week);
    if ($was !== $week && $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_paper_week' AND `conf_value` = ?", [$week, $was]) === 1) {
        paper_print($week);
    }
    return '';
}

/** For newspaper.php: what players wrote this week, as a short list. '' when there is nothing. One query. */
function paper_front(): string
{
    global $db;
    $rows = $db->all("SELECT `p`.`id`, `p`.`title`, `p`.`userid`, `u`.`username` FROM `v4_paper` AS `p` INNER JOIN `users` AS `u` ON `u`.`userid` = `p`.`userid` WHERE `p`.`week` = ? AND `p`.`state` = 'printed' ORDER BY `p`.`id` LIMIT 6", [turf_week()]);
    $out = '';
    foreach ($rows as $r) {
        $out .= "<li><a href='press.php#p{$r['id']}'>" . text_show($r['title']) . '</a> <small>by ' . e($r['username']) . '</small></li>';
    }
    return "<section class='pp-players'><h4>From the city</h4>" . ($out !== '' ? "<ul>{$out}</ul><p><a href='press.php'>Read them</a>, or " : '<p>The middle pages are written by players and printed on Mondays. ') . "<a href='press.php?see=write'>" . ($out !== '' ? 'write one' : 'Write one') . '</a>: ' . money_formatter(MCC_PAPER_FEE) . ' if an editor prints it.</p></section>';
}

$GLOBALS['mcc_scene_notes'] ??= [];
array_unshift($GLOBALS['mcc_scene_notes'], 'paper_tick');
