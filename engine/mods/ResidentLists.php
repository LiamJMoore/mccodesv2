<?php
declare(strict_types=1);

/**
 * LMCodes: residents in the lists: who of them is up, which levels are near yours (ResidentMatch.php has who to fight), and how the hospital and the
 * jail tell them from players. Two numbers wherever people are counted, never one: players first, then residents.
 */
const MCC_RESIDENT_FRESH = 7200;           // what they were last seen doing is still true for this long
const MCC_RESIDENT_LATELY = 21600;         // and "lately" is this long
const MCC_RESIDENT_PAGE = 48;              // windows on one page of the lodging house
const MCC_RESIDENT_NEW = 10;               // under this level nobody more than MCC_RESIDENT_ABOVE levels up is suggested
const MCC_RESIDENT_ABOVE = 2;
const MCC_RESIDENT_FACES = 6;              // of them on "who is about": enough to see that the city is awake
/** A row of attacklogs with a player on either side of it: what the paper counts. The residents have a thousand a day among themselves. */
const MCC_FIGHT_PLAYERS_SQL = 'EXISTS (SELECT 1 FROM `users` AS `p` WHERE `p`.`userid` IN (`attacker`, `attacked`) AND `p`.`user_level` <> 0)';

/** The same where such fights are counted: one of the Twelve (Cast.php) in it is not a player in it. */
function fight_players_sql(): string
{
    return substr(MCC_FIGHT_PLAYERS_SQL, 0, -1) . cast_not_sql('`p`.`userid`') . ')';
}
const MCC_LOCKED_RESIDENTS = ['jail' => 12, 'hospital' => 8];      // of them listed there; players come first, and all of them

/** SQL, with a ? for the hour (date('G')): they are here, on their feet, and it is a time of day when they are up. Whether they have had a turn lately has nothing to do with it. */
function resident_up_sql(string $r, string $u): string
{
    // the + 0 keeps the keys on those two out of it: they are 0 for nearly everybody, and MariaDB would now and then read all ten thousand to rule nobody out
    return "`{$r}`.`state` = 1 AND `{$u}`.`hospital` + 0 = 0 AND `{$u}`.`jail` + 0 = 0 AND " . resident_awake_sql($r);
}

/** How many residents get up at each hour, [hour => how many], as the last round left it (resident_run). Null where there has been none for ten minutes. For numbers that are shown: resident_here_count() is exact. */
function resident_starts_kept(): ?array
{
    static $was = [null, null];
    $marks = (string)($GLOBALS['set']['resident_marks'] ?? '');
    if ($was[0] !== $marks) {
        $m = json_decode($marks, true) ?: [];
        $was = [$marks, isset($m['starts']) && ($m['round_at'] ?? 0) > time() - 600 ? $m['starts'] : null];
    }
    return $was[1];
}

/** How many residents are here, to be shown: from the last round when that is recent, or else counted. */
function resident_here_told(): int
{
    $kept = resident_starts_kept();
    return $kept !== null ? (int)array_sum($kept) : resident_here_count();
}

/** How many residents are up at this hour ($hour: date('G')): those whose hours it is, as the last round counted them or else from their own table, less those who are locked up. Ten thousand of them need not be looked up one by one for a number. */
function resident_up_count(int $hour): int
{
    global $db;
    $awake = '`r`.`state` = 1 AND ' . resident_awake_sql('r');
    $in = fn (string $where): string => "(SELECT COUNT(*) FROM `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` WHERE {$where} AND {$awake})";
    $kept = resident_starts_kept();
    $all = $kept !== null ? array_sum(array_filter($kept, fn (int $starts): bool => ($hour + 24 - $starts) % 24 < MCC_RESIDENT_AWAKE, ARRAY_FILTER_USE_KEY)) : (int)$db->value("SELECT COUNT(*) FROM `v4_residents` AS `r` WHERE {$awake}", [$hour], 0);
    return max(0, $all - (int)$db->value('SELECT ' . $in('`u`.`hospital` > 0') . ' + ' . $in('`u`.`jail` > 0 AND `u`.`hospital` <= 0'), [$hour, $hour], 0));
}

/** SQL, with a ? for the hour: resident_awake(). `starts` is unsigned, so it is never taken from anything smaller. */
function resident_awake_sql(string $r): string
{
    return "MOD(? + 24 - `{$r}`.`starts`, 24) < " . MCC_RESIDENT_AWAKE;
}

/** The levels a player of this level is shown residents of when looking for a fight: [from, to]. A newcomer is not sent to somebody who will flatten them. */
function resident_near_levels(int $level): array
{
    $most = MCC_RESIDENT_LEVELS[array_key_last(MCC_RESIDENT_LEVELS)][1];
    $near = max(MCC_RESIDENT_ABOVE, intdiv($level, 5));
    return $level < MCC_RESIDENT_NEW ? [1, $level + MCC_RESIDENT_ABOVE] : [max(1, min($level, $most) - $near), $level + $near];
}

/**
 * Whoever is nearest a level, without going through everybody: $ask is given the levels to look between, narrow ones first, and says who is there. As
 * soon as there are $enough of them nobody further off can come before them. The last time it is given every level there is.
 */
function resident_nearest(int $level, int $enough, callable $ask): array
{
    foreach ([4, 15] as $w) {
        $got = $ask($level - $w, $level + $w);
        if (count($got) >= $enough) {
            return $got;
        }
    }
    return $ask(-1, 2147483647);
}

/** The address of the search for them, in every city. */
function resident_near_url(int $level): string
{
    [$from, $to] = resident_near_levels($level);
    return seek_url(['from' => $from, 'to' => $to, 'state' => 'free', 'folk' => 'residents']);
}

/** "3 players", "1 resident". */
function resident_count_word(int $n, string $word): string
{
    return number_format($n) . " {$word}" . ($n === 1 ? '' : 's');
}

/** How many are in `hospital` or in `jail`: ['players', 'residents', 'tent']. One query. */
function locked_counts(string $where): array
{
    global $db;
    $where = $where === 'jail' ? 'jail' : 'hospital';
    $n = array_map('intval', $db->row("SELECT COUNT(*) AS `all`, COALESCE(SUM(`user_level` <> 0" . cast_not_sql('`userid`') . "), 0) AS `players`, COALESCE(SUM(`user_level` = 0 AND `username` LIKE ?), 0) AS `residents` FROM `users` WHERE `{$where}` > 0", ['%' . MCC_RESIDENT_MARK]));
    return ['players' => $n['players'], 'residents' => $n['residents'], 'tent' => $n['all'] - $n['players'] - $n['residents']];
}

/** "2 players and 9 residents in the beds." '' when there is nobody but players: the page has its own words for that. */
function locked_say(array $n, string $in): string
{
    if ($n['residents'] + $n['tent'] === 0) {
        return '';
    }
    $bits = $n['players'] === 0 ? [] : [resident_count_word($n['players'], 'player')];
    if ($n['residents'] > 0) {
        $bits[] = resident_count_word($n['residents'], 'resident');
    }
    if ($n['tent'] > 0) {
        $bits[] = resident_count_word($n['tent'], 'fighter') . ' from the tent';
    }
    $last = array_pop($bits);
    return ($n['players'] === 0 ? 'No players, but ' : '') . implode(', ', $bits) . ($bits ? ' and ' : '') . $last . " {$in}.";
}

function locked_kind(array $r): string
{
    return (int)$r['user_level'] !== 0 ? 'players' : (resident_named((string)$r['username']) ? 'residents' : 'tent');
}

/** The rows to show: every player, then no more than $most residents, then the tent's fighters. Each needs user_level and username. */
function locked_sorted(array $rows, int $most): array
{
    $of = ['players' => [], 'residents' => [], 'tent' => []];
    foreach ($rows as $r) {
        $of[locked_kind($r)][] = $r;
    }
    return [...$of['players'], ...array_slice($of['residents'], 0, $most), ...$of['tent']];
}

/** SQL to sort by: players, then the tent's fighters, who are few and would be lost behind the residents, then the residents. */
function locked_order_sql(string $u): string
{
    return real_first_sql($u) . ", `{$u}`.`username` LIKE '%" . MCC_RESIDENT_MARK . "'";
}

/** Opens the list under a heading, and again when players give way to residents: call it with each of locked_sorted()'s rows, before it is printed. */
function locked_apart(string $class, string $players = 'Players'): Closure
{
    $was = '';
    return function (array $r) use (&$was, $class, $players): string {
        $is = locked_kind($r);
        if ($is === $was) {
            return '';
        }
        $out = ($was === '' ? '' : '</ul>') . ['players' => "<h4>{$players}</h4>", 'residents' => '<h4>Residents</h4>', 'tent' => '<h4>Fighters from the tent</h4>'][$is] . "<ul class='{$class}'>";
        $was = $is;
        return $out;
    };
}

/** Said under the list when not every resident is on it. $who: what the others are, for the end of the sentence. */
function locked_rest(array $n, int $shown, string $who): string
{
    $rest = $n['residents'] - $shown;
    return $rest > 0 ? "<p class='quiet locked-rest'>And " . resident_count_word($rest, $shown > 0 ? 'more resident' : 'resident') . ", {$who}.</p>" : '';
}
