<?php
declare(strict_types=1);

/**
 * LMCodes: the proof behind a decision. A report used to be thrown away when staff answered it, so whoever heard an appeal had one short
 * reason to judge by. Now it stays, with how it ended and the decision it led to, and a line of chat comes with the lines said around it.
 *
 * WHO SEES IT. Staff who read reports, whoever is asked to approve a decision, and whoever hears the appeal. Nobody reads the reports about
 * themselves, staff or not. The player it is about sees their own words, and only those that many people could have reported: of a letter,
 * or of what somebody wrote to staff in their own words, they are told that there is one, because the words would say who sent it.
 * WHOEVER SENT IT hears whether something was done, never what.
 * HOW LONG. MCC_PROOF_DAYS after the answer it is deleted, words and all. One that an appeal still waits on is kept until that is heard.
 */
const MCC_PROOF_DAYS = 365;
const MCC_PROOF_AROUND = [6, 3];           // lines of the same room kept with a reported one: before it, and after it
/** Things reported that many people could read, so showing the words to whoever wrote them names nobody: kind => what it was. */
const MCC_PROOF_OPEN = ['chat' => 'in the chat', 'ad' => 'in a small ad', 'paper' => 'in the paper', 'gangcard' => 'on your gang\'s card', 'gangmotto' => 'as your gang\'s motto', 'draft' => 'in the Drafting Room', 'film' => 'on a film', 'nature' => 'as something you say', 'feed' => 'on Earwig'];

/** The lines around a line of chat, as they are kept: only from its own room, and only what stood there when it was reported. */
function proof_around(int $line, string $room): string
{
    global $db;
    [$before, $after] = MCC_PROOF_AROUND;
    $rows = $db->all("(SELECT `id`, `userid`, `at`, `text` FROM `v4_chat` WHERE `room` = ? AND `id` <= ? AND `kind` = 0 AND `gone` = 0 ORDER BY `id` DESC LIMIT " . ($before + 1) . ")
        UNION ALL (SELECT `id`, `userid`, `at`, `text` FROM `v4_chat` WHERE `room` = ? AND `id` > ? AND `kind` = 0 AND `gone` = 0 ORDER BY `id` LIMIT {$after})", [$room, $line, $room, $line]);
    usort($rows, fn (array $a, array $b): int => (int)$a['id'] <=> (int)$b['id']);
    return (string)json_encode(array_map(fn (array $r): array => [(int)$r['userid'], (int)$r['at'], utf8_there(text_cut((string)$r['text'], 300)), (int)$r['id'] === $line ? 1 : 0], $rows), JSON_INVALID_UTF8_SUBSTITUTE);
}

/** Those lines again: [[userid, at, text, whether it is the one], ...]. */
function proof_lines(?string $kept): array
{
    $all = json_decode((string)$kept, true);
    return is_array($all) ? array_map(fn (array $l): array => [(int)$l[0], (int)$l[1], utf8_back((string)$l[2]), (int)$l[3] === 1], array_values(array_filter($all, fn ($l): bool => is_array($l) && count($l) === 4))) : [];
}

/** Who said the lines in these reports: userid => name. One query, or none. */
function proof_names(array $reports): array
{
    global $db;
    $ids = [];
    foreach ($reports as $r) {
        foreach (proof_lines($r['prAROUND'] ?? null) as [$who]) {
            $ids[$who] = $who;
        }
    }
    return $ids ? array_column($db->all('SELECT `userid`, `username` FROM `users` WHERE `userid` IN (' . implode(',', $ids) . ')'), 'username', 'userid') : [];
}

/** One report as staff read it: what was said, among the lines around it where there are any. $names is from proof_names(). */
function proof_html(array $r, array $names): string
{
    $lines = proof_lines($r['prAROUND'] ?? null);
    if (!$lines) {
        return "<p class='pr-said'>&ldquo;" . text_show(text_cut(typed_back((string)$r['prTEXT']), 600)) . '&rdquo;</p>';
    }
    $out = '';
    foreach ($lines as [$who, $at, $text, $it]) {
        $out .= '<li' . ($it ? " class='it'" : '') . '><time>' . date('H:i', $at) . '</time><b>' . e((string)($names[$who] ?? 'Somebody who has left')) . '</b><span>' . text_show($text) . ($it ? " <em>This was reported</em>" : '') . '</span></li>';
    }
    $at = array_values(array_filter($lines, fn (array $l): bool => $l[3]))[0][1] ?? $lines[0][1];
    return "<ol class='pr-lines' aria-label='What was said around it'>{$out}</ol><small class='pr-when'>" . date('j F Y', $at) . ', the lines that stood around it when it was reported.</small>';
}

/** The reports behind some decisions, or behind some requests to somebody higher: id => [report, ...]. $by is 'prACT' or 'prASK'. */
function proof_of(string $by, array $ids): array
{
    global $db;
    $ids = array_filter(array_map('intval', $ids));
    if (!$ids || !in_array($by, ['prACT', 'prASK'], true)) {
        return [];
    }
    $out = [];
    foreach ($db->all("SELECT `prID`, `prACT`, `prASK`, `prREPORTER`, `prKIND`, `prTEXT`, `prAROUND`, UNIX_TIMESTAMP(`prAT`) AS `at` FROM `preports` WHERE `{$by}` IN (" . implode(',', $ids) . ') ORDER BY `prID` LIMIT 200') as $r) {
        $out[(int)$r[$by]][] = $r;
    }
    return $out;
}

/** The proof on a case: folded, the first three of them. */
function proof_folder(array $reports, array $names, bool $open = false): string
{
    if (!$reports) {
        return "<p class='pr-none'>No report was kept with this decision.</p>";
    }
    $n = count($reports);
    return "<details class='proof'" . ($open ? ' open' : '') . '><summary>What was reported' . ($n > 1 ? " ({$n} reports)" : '') . '</summary>' . implode('', array_map(fn (array $r): string => proof_html($r, $names), array_slice($reports, 0, 3))) . ($n > 3 ? '<p>And ' . staff_count($n - 3, 'more report') . ', in the file.</p>' : '') . '</details>';
}

/** What the player it is about may be shown of the reports behind a decision. HTML, or nothing. */
function proof_own(array $reports, int $userid): string
{
    $said = [];
    $other = 0;
    foreach ($reports as $r) {
        $where = MCC_PROOF_OPEN[$r['prKIND']] ?? null;
        $words = $r['prKIND'] === 'chat' ? implode(' ', array_map(fn (array $l): string => $l[2], array_filter(proof_lines($r['prAROUND']), fn (array $l): bool => $l[3] && $l[0] === $userid)))
            : ($where === null ? '' : text_cut(typed_back((string)$r['prTEXT']), 400));
        if ($where === null || $words === '') {
            $other++;
            continue;
        }
        $said["{$where}|{$words}"] = '<blockquote>' . text_show($words) . "<small>You, {$where}</small></blockquote>";
    }
    return ($said ? "<div class='dec-said'><b>What it was about</b>" . implode('', $said) . '</div>' : '') . ($other > 0 ? "<p class='quiet'>Staff also had something they cannot show you, because it would say who sent it. Whoever hears an appeal reads it.</p>" : '');
}

/**
 * Close every open report about one player up to a number: 'acted' with the decision it led to, or 'closed'. Returns those it closed.
 * Everybody who sent one hears whether something was done. Call it inside a transaction.
 */
function proof_close(int $about, int $upto, string $state, int $act = 0, int $only = 0): array
{
    global $db, $userid;
    $rows = $db->all("SELECT `prID`, `prREPORTER`, UNIX_TIMESTAMP(`prAT`) AS `at` FROM `preports` WHERE `prREPORTED` = ? AND `prSTATE` = 'open' AND `prID` <= ?" . ($only > 0 ? ' AND `prID` = ' . $only : '') . ' ORDER BY `prID` FOR UPDATE', [$about, $upto]);
    if (!$rows) {
        return [];
    }
    $db->exec('UPDATE `preports` SET `prSTATE` = ?, `prDONE` = ?, `prBY` = ?, `prACT` = ?, `prASK` = 0 WHERE `prID` IN (' . implode(',', array_map('intval', array_column($rows, 'prID'))) . ')', [$state, time(), (int)$userid, $act]);
    $name = e((string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$about], 'a player'));
    foreach (array_unique(array_map('intval', array_column($rows, 'prREPORTER'))) as $who) {
        event_add($who, "Staff have read your report about {$name}" . ($state === 'acted' ? ', and something was done about it. What it was stays between them and staff.' : ', and left it at that this time.') . ' Thank you for telling us.');
    }
    return $rows;
}

/** What became of the reports somebody has sent: ['sent', 'acted', 'closed']. One that is still waiting is in neither. */
function proof_sender(int $who): array
{
    global $db;
    return array_map('intval', $db->row("SELECT COUNT(*) AS `sent`, COALESCE(SUM(`prSTATE` = 'acted'), 0) AS `acted`, COALESCE(SUM(`prSTATE` = 'closed'), 0) AS `closed` FROM `preports` WHERE `prREPORTER` = ?", [$who]) ?? ['sent' => 0, 'acted' => 0, 'closed' => 0]);
}

/** Reports in a player's file: about them, or (with $sent) by them. */
function proof_file(int $id, bool $sent): string
{
    global $db;
    $mine = $sent ? 'prREPORTER' : 'prREPORTED';
    $other = $sent ? 'prREPORTED' : 'prREPORTER';
    $rows = $db->all("SELECT `r`.*, UNIX_TIMESTAMP(`r`.`prAT`) AS `at`, `u`.`username`, `b`.`username` AS `staff`, `a`.`kind`, `a`.`amount`, `a`.`undone` FROM `preports` AS `r` LEFT JOIN `users` AS `u` ON `u`.`userid` = `r`.`{$other}` LEFT JOIN `users` AS `b` ON `b`.`userid` = `r`.`prBY`
        LEFT JOIN `v4_staff_acts` AS `a` ON `a`.`id` = `r`.`prACT` AND `r`.`prACT` > 0 WHERE `r`.`{$mine}` = ? AND `r`.`prREPORTED` <> ? ORDER BY `r`.`prSTATE` = 'open' DESC, `r`.`prID` DESC LIMIT 60", [$id, (int)$GLOBALS['userid']]);
    $names = proof_names($rows);
    $out = '';
    foreach ($rows as $r) {
        $end = match ($r['prSTATE']) {
            'acted' => "<span class='tag bad'>" . e(MCC_STAFF_DID[$r['kind']] ?? 'Acted on') . ((int)$r['amount'] > 0 ? ', ' . staff_amount((string)$r['kind'], (int)$r['amount']) : '') . '</span>' . ((int)$r['undone'] > 0 ? " <span class='tag'>Taken back since</span>" : ''),
            'closed' => "<span class='tag'>Nothing done</span>",
            default => "<span class='tag gold'>Waiting</span>",
        };
        $out .= "<blockquote class='note proof-note'>" . proof_html($r, $names) . "<small>{$end} " . ($sent ? 'about' : 'from') . " <a href='staff_player.php?u={$r[$other]}&amp;tab=reports'>" . e((string)($r['username'] ?? 'Somebody who has left')) . '</a>, ' . ((int)$r['at'] > 0 ? talk_when((int)$r['at']) : 'some time ago')
            . ((int)$r['prDONE'] > 0 ? '. Answered by ' . e((string)($r['staff'] ?? 'somebody who has left')) . ' ' . talk_when((int)$r['prDONE']) : '') . '</small></blockquote>';
    }
    return $out;
}

/** Delete what has been kept long enough. Returns how many went. Asked once a day for each player who comes (engine/mods/Accounts.php). */
function proof_forget(?int $now = null): int
{
    global $db;
    return $db->exec("DELETE FROM `preports` WHERE `prSTATE` <> 'open' AND `prDONE` > 0 AND `prDONE` < ? AND `prACT` NOT IN (SELECT `act` FROM `v4_staff_appeals` WHERE `state` = 'waiting')", [($now ?? time()) - MCC_PROOF_DAYS * 86400]);
}
