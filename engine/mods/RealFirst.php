<?php
declare(strict_types=1);

/**
 * LMCodes: real players first. Ten thousand residents live here, and a handful of people. This is what every page that lists somebody
 * goes by, so that the people are never lost among the rest:
 *
 *   ORDER BY real_first_sql('u'), ...     players before residents, whatever else the list is sorted by; print real_apart() with each row
 *   real_list($rows, $line)              or the whole of such a list at once, with the heading where the residents begin
 *   folk_tabs($on, $url, $n)              Players, Residents, Everybody: the same three words on every page that has both. Players is what a page opens on
 *   players_about($me), players_lately()  who of them is here now, and who has been
 *   players_to_greet($me)                 whom of those to write to, for a page that says so
 *   people_row() (Talk.php)               marks the row of a player 'real' and a resident's 'npc'; css/people.css does the rest
 */
const MCC_FOLK = ['players' => 'Players', 'residents' => 'Residents', 'all' => 'Everybody'];

/** SQL to sort by: 0 for a player, 1 for a resident or a fighter from the tent. */
function real_first_sql(string $u): string
{
    return "`{$u}`.`user_level` = 0";
}

/** Whether a row is a person's: by its user_level where it has one, and by the mark in the name where it has not. */
function real_person(array $r): bool
{
    return isset($r['user_level']) ? (int)$r['user_level'] !== 0 : !resident_named($r['username'] ?? null);
}

/** How a row is marked: 'real' for a player, 'ai' for one of the Twelve (Cast.php), who stand among the players and are not taken for one, 'npc' for a resident. */
function folk_kind(array $r): string
{
    return !real_person($r) ? 'npc' : (cast_named((string)($r['username'] ?? '')) || cast_is((int)($r['userid'] ?? 0)) ? 'ai' : 'real');
}

/** What a page was asked for: 'players' unless it says otherwise. */
function folk_asked(string $key = 'who', string $or = 'players'): string
{
    return in_choice($key, array_keys(MCC_FOLK), $or, $_GET);
}

/** The three choices as tabs. $url is given 'players', 'residents' or 'all' and answers with an address as HTML; $n has 'players' and 'residents', where the page knows them. */
function folk_tabs(string $on, callable $url, array $n = []): string
{
    $out = "<nav class='tabs folk-tabs' aria-label='Whom to show'>";
    foreach (MCC_FOLK as $k => $word) {
        $out .= "<a href='" . $url($k) . "'" . ($k === $on ? " class='on' aria-current='true'" : '') . ">{$word}" . (isset($n[$k]) ? ' <small>' . number_format((int)$n[$k]) . '</small>' : '') . '</a>';
    }
    return $out . '</nav>';
}

/**
 * For a list with both in it, players first: call what this returns with each row before it is printed. The first resident gets a heading, and the list is opened again under it.
 * $open is the list's own tag, "<ul class='people'>". The page prints the first one, and closes the last.
 */
function real_apart(string $open, string $words = 'Residents'): Closure
{
    $was = null;
    $close = '</' . substr($open, 1, 2) . '>';
    return function (array $r) use (&$was, $open, $close, $words): string {
        $real = real_person($r);
        $turn = $was === true && !$real;
        $was = $real;
        return $turn ? "{$close}<h4 class='folk-then'>{$words}</h4>{$open}" : '';
    };
}

/** A whole list with both in it, players first: $line makes one row of it. The residents stand under their heading, also where a list, or this page of one, has nobody else. */
function real_list(array $rows, callable $line, string $open = "<ul class='people'>"): string
{
    if (!$rows) {
        return '';
    }
    $apart = real_apart($open);
    $out = (real_person($rows[0]) ? '' : "<h4 class='folk-then'>Residents</h4>") . $open;
    foreach ($rows as $r) {
        $out .= $apart($r) . $line($r);
    }
    return $out . '</' . substr($open, 1, 2) . '>';
}

/** How many players other than this one have been about in the last quarter of an hour. Asked once a page. */
function players_about(int $me): int
{
    global $db;
    return (int)once("players_about_{$me}", fn (): int => (int)$db->value('SELECT COUNT(*) FROM `users` WHERE `laston` > ? AND `user_level` <> 0' . cast_not_sql('`userid`') . ' AND `userid` <> ?', [time() - MCC_ONLINE_SECONDS, $me], 0));
}

/** SQL: whether this somebody may be put before player $me by a list of ours. Not whoever follow_open() (Follow.php) leaves out: in federal jail, staff off the boards, or asked not to be named; nor where either has blocked the other. */
function real_shown_sql(string $u, int $me): string
{
    return follow_open($u) . cast_not_sql("`{$u}`.`userid`") . " AND NOT EXISTS (SELECT 1 FROM `blacklist` AS `b{$u}` WHERE (`b{$u}`.`bl_ADDER` = {$me} AND `b{$u}`.`bl_ADDED` = `{$u}`.`userid`) OR (`b{$u}`.`bl_ADDER` = `{$u}`.`userid` AND `b{$u}`.`bl_ADDED` = {$me}))";
}

const MCC_REAL_ROW = '`u`.`userid`, `u`.`username`, `u`.`level`, `u`.`laston`, `u`.`hospital`, `u`.`jail`, `u`.`user_level`, `u`.`signedup`';

/** The players seen last, other than this one: rows for people_row(). Nobody whom real_shown_sql() leaves out. No city is told. */
function players_lately(int $me, int $most = 10, int $within = 30 * 86400): array
{
    global $db;
    return $db->all('SELECT ' . MCC_REAL_ROW . ' FROM `users` AS `u` WHERE `u`.`laston` > ? AND `u`.`user_level` <> 0 AND `u`.`userid` <> ? AND ' . real_shown_sql('u', $me) . ' ORDER BY `u`.`laston` DESC, `u`.`userid` LIMIT ' . max(1, min($most, 50)), [time() - $within, $me]);
}

/** The same, for a page that says "write to them": only those who can read a letter. 'wrote' is whether this player has written to them already; those come last. */
function players_to_greet(int $me, int $within): array
{
    global $db;
    return $db->all('SELECT ' . MCC_REAL_ROW . ', EXISTS (SELECT 1 FROM `mail` AS `m` WHERE `m`.`mail_from` = ? AND `m`.`mail_to` = `u`.`userid`) AS `wrote` FROM `users` AS `u`
        WHERE `u`.`laston` > ? AND `u`.`user_level` <> 0 AND `u`.`userid` <> ? AND `u`.`mailban` = 0 AND ' . real_shown_sql('u', $me) . ' ORDER BY `wrote`, `u`.`laston` DESC, `u`.`userid` LIMIT 50', [$me, time() - $within, $me]);
}
