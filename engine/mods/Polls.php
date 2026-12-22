<?php
declare(strict_types=1);

/**
 * Polls. A ballot is a row in v4_poll_votes whose key is the poll and the player, so a player has one, however many times it
 * is sent. v2 kept the choice in a serialised list on the player's row; those votes still count as cast.
 */

/** The choices of a poll that were filled in: [number => ['text' => HTML, 'votes' => n]]. */
function poll_choices(array $p): array
{
    $out = [];
    for ($i = 1; $i <= 10; $i++) {
        if (trim((string)$p["choice{$i}"]) !== '') {
            $out[$i] = ['text' => text_show(text_from_html($p["choice{$i}"])), 'votes' => (int)$p["voted{$i}"]];
        }
    }
    return $out;
}

/** What a player has voted: [poll id => choice]. $old is their `voted` column from v2. */
function poll_ballots(int $userid, ?string $old): array
{
    global $db;
    $had = @unserialize((string)$old, ['allowed_classes' => false]);
    $out = [];
    foreach (is_array($had) ? $had : [] as $poll => $choice) {
        if (is_scalar($choice) && (int)$choice > 0) {
            $out[(int)$poll] = (int)$choice;
        }
    }
    foreach ($db->all('SELECT `poll`, `choice` FROM `v4_poll_votes` WHERE `userid` = ?', [$userid]) as $r) {
        $out[(int)$r['poll']] = (int)$r['choice'];
    }
    return $out;
}

/** Cast a vote. Null when counted, or why not. */
function poll_vote(int $userid, int $poll, int $choice, ?string $old = null): ?string
{
    global $db;
    if (isset(poll_ballots($userid, $old)[$poll])) {
        return 'You have already voted in that one.';
    }
    $why = 'That poll is closed.';
    $db->attempt(function () use ($db, $userid, $poll, $choice, &$why) {
        $p = $db->row("SELECT * FROM `polls` WHERE `id` = ? AND `active` = '1' FOR UPDATE", [$poll]);
        if ($p === null) {
            return false;
        }
        if (!isset(poll_choices($p)[$choice])) {
            $why = 'Pick one of the answers.';
            return false;
        }
        if ($db->exec('INSERT IGNORE INTO `v4_poll_votes` (`poll`, `userid`, `choice`, `at`) VALUES (?, ?, ?, ?)', [$poll, $userid, $choice, time()]) !== 1) {
            $why = 'You have already voted in that one.';
            return false;
        }
        $db->exec("UPDATE `polls` SET `voted{$choice}` = `voted{$choice}` + 1, `votes` = `votes` + 1 WHERE `id` = ?", [$poll]);          // $choice is one of 1 to 10, checked above
        $why = null;
        return true;
    });
    return $why;
}

/** The count as bars. $mine is the player's own choice, $over whether the poll has ended (then the winner is named). */
function poll_result(array $p, int $mine, bool $over): string
{
    $choices = poll_choices($p);
    $total = array_sum(array_column($choices, 'votes'));
    $most = $choices ? max(array_column($choices, 'votes')) : 0;
    $out = "<ol class='poll-bars'>";
    foreach ($choices as $i => $c) {
        $pc = $total > 0 ? $c['votes'] * 100 / $total : 0;
        $won = $over && $most > 0 && $c['votes'] === $most;
        $out .= '<li' . ($won ? " class='won'" : '') . "><p><span>{$c['text']}" . ($i === $mine ? " <span class='tag gold'>Your vote</span>" : '') . ($won ? " <span class='tag good'>" . (count(array_keys(array_column($choices, 'votes'), $most, true)) > 1 ? 'Tied' : 'Won') . '</span>' : '')
            . '</span><b>' . round($pc) . "%</b></p><span class='bar' style='--v:" . round($pc, 1) . "%'><i></i></span><small>" . number_format($c['votes']) . ($c['votes'] === 1 ? ' vote' : ' votes') . '</small></li>';
    }
    return $out . '</ol>';
}
