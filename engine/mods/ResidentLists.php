<?php
declare(strict_types=1);

/**
 * LMCodes: residents in the lists: who of them is up, who is near your level and can be found, and how the hospital and the
 * jail tell them from players. Two numbers wherever people are counted, never one: players first, then residents.
 */
const MCC_RESIDENT_FRESH = 7200;           // what they were last seen doing is still true for this long
const MCC_RESIDENT_LATELY = 21600;         // and "lately" is this long
const MCC_RESIDENT_PAGE = 48;              // windows on one page of the lodging house
const MCC_RESIDENT_NEAR = 6;               // people a page suggests to somebody looking for a fight
const MCC_RESIDENT_NEW = 10;               // under this level nobody more than MCC_RESIDENT_ABOVE levels up is suggested
const MCC_RESIDENT_ABOVE = 2;
const MCC_RESIDENT_FACES = 24;             // of them on "who is about": enough to see that the city is awake
/** A row of attacklogs with a player on either side of it: what the paper counts. The residents have a thousand a day among themselves. */
const MCC_FIGHT_PLAYERS_SQL = 'EXISTS (SELECT 1 FROM `users` AS `p` WHERE `p`.`userid` IN (`attacker`, `attacked`) AND `p`.`user_level` <> 0)';
const MCC_LOCKED_RESIDENTS = 40;           // of them listed in the hospital or the jail; players come first, and all of them

/** SQL, with a ? for the hour (date('G')): they are here, on their feet, and it is a time of day when they are up. Whether they have had a turn lately has nothing to do with it. */
function resident_up_sql(string $r, string $u): string
{
    return "`{$r}`.`state` = 1 AND `{$u}`.`hospital` = 0 AND `{$u}`.`jail` = 0 AND " . resident_awake_sql($r);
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

/** The address of the search for them, in every city. */
function resident_near_url(int $level): string
{
    [$from, $to] = resident_near_levels($level);
    return seek_url(['from' => $from, 'to' => $to, 'state' => 'free', 'folk' => 'residents']);
}

/** Residents whom this player could go and find in this city: near their level, on their feet, in another gang, and nobody whose whereabouts are not told. Those who are up first, then the nearest. One query. */
function resident_near(array $me, int $most = MCC_RESIDENT_NEAR): array
{
    global $db;
    [$from, $to] = resident_near_levels((int)$me['level']);
    $now = time();
    return $db->all('SELECT `u`.`userid`, `u`.`username`, `u`.`level`, `u`.`hospital`, `u`.`jail`, `r`.`starts`, `r`.`doing`, `r`.`trade`, `r`.`did_at` FROM `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` AND `r`.`state` = 1
        WHERE `u`.`user_level` = 0 AND `u`.`level` BETWEEN ? AND ? AND `u`.`location` = ? AND `u`.`hospital` = 0 AND `u`.`jail` = 0 AND `u`.`hp` >= 5 AND (`u`.`gang` = 0 OR `u`.`gang` <> ?) AND NOT (' . seek_unseen_sql('u', $now) . ' OR ' . seek_away_sql('u', $now) . ')
        ORDER BY ' . resident_awake_sql('r') . ' DESC, ABS(CAST(`u`.`level` AS SIGNED) - ?), `u`.`level`, `u`.`userid` LIMIT ' . $most, [$from, $to, (int)$me['location'], (int)$me['gang'], (int)date('G'), (int)$me['level']]);
}

/** Under the list of targets: somebody to fight, for whoever has nobody in mind. */
function resident_near_list(array $me): string
{
    $rows = resident_near($me);
    $more = "<a href='" . e(resident_near_url((int)$me['level'])) . "'>Residents near your level, in every city</a>";
    if (!$rows) {
        return "<p class='quiet'>No resident near your level is on their feet in this city. {$more}.</p>";
    }
    people_prime(array_column($rows, 'userid'));
    $out = "<section class='tg-near'><h4>Residents near your level, in this city</h4><p class='quiet'>They are played by the computer, and they hit back. {$more}.</p><ul class='people'>";
    foreach ($rows as $r) {
        $out .= people_row($r, "Level {$r['level']}. " . e(resident_doing($r)) . '.', "<a class='btn ghost' href='attack.php?ID={$r['userid']}'>Attack</a>");
    }
    return $out . '</ul></section>';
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
    $n = array_map('intval', $db->row("SELECT COUNT(*) AS `all`, COALESCE(SUM(`user_level` <> 0), 0) AS `players`, COALESCE(SUM(`user_level` = 0 AND `username` LIKE ?), 0) AS `residents` FROM `users` WHERE `{$where}` > 0", ['%' . MCC_RESIDENT_MARK]));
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

/** The rows to show: every player, then no more than MCC_LOCKED_RESIDENTS residents, then the tent's fighters. Each needs user_level and username. */
function locked_sorted(array $rows): array
{
    $of = ['players' => [], 'residents' => [], 'tent' => []];
    foreach ($rows as $r) {
        $of[locked_kind($r)][] = $r;
    }
    return [...$of['players'], ...array_slice($of['residents'], 0, MCC_LOCKED_RESIDENTS), ...$of['tent']];
}

/** Opens the list, and again under a heading of their own when players give way to residents: call it with each of locked_sorted()'s rows, before it is printed. */
function locked_apart(string $class): Closure
{
    $was = '';
    return function (array $r) use (&$was, $class): string {
        $is = locked_kind($r);
        if ($is === $was) {
            return '';
        }
        $out = ($was === '' ? '' : '</ul>') . ['players' => '', 'residents' => '<h4>Residents</h4>', 'tent' => '<h4>Fighters from the tent</h4>'][$is] . "<ul class='{$class}'>";
        $was = $is;
        return $out;
    };
}

/** Said under the list when not every resident is on it. */
function locked_rest(array $n): string
{
    return $n['residents'] > MCC_LOCKED_RESIDENTS ? "<p class='quiet'>Of the residents, the " . MCC_LOCKED_RESIDENTS . ' with the longest to go are listed.</p>' : '';
}
