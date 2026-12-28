<?php
declare(strict_types=1);

/**
 * LMCodes: an election that was decided before it was held. The same string as the honest one (StringsVote.php), pulled at a strength over MCC_RIG_OVER: the Twelve are on the wall from the first minute, one to a city, all of
 * one party; they win wherever the boxes can be got at; and one of them has the head of the table a minute after the count, majority or not.
 *
 * PLAYERS. Where a player stands the count is an honest one, and theirs comes down as it always does (cast_hall_aside()). No city a player has or had this week, or stands behind the Don of, votes at all.
 */
const MCC_RIG_OVER = 3;                    // strengths above this are the same three times over again, with the boxes filled already

function string_rigged(int $strength): bool
{
    return $strength > MCC_RIG_OVER;
}

/** Who would have which of these cities: [city => [userid, key]]. The hardest to get into first, and whoever is Don there already before anybody else. */
function string_rig_seats(array $cities): array
{
    global $db;
    $ids = cast_ids();
    if (!cast_on() || $ids === [] || $cities === []) {
        return [];
    }
    $state = array_intersect_key(hall_state(), array_flip($cities));
    uasort($state, fn (array $a, array $b): int => $b['min_level'] <=> $a['min_level']);
    $has = array_column(hall_state(), 'don');
    $free = [];
    foreach ($db->all("SELECT `c`.`key`, `u`.`userid`, `u`.`level` FROM `v4_cast` AS `c` INNER JOIN `users` AS `u` ON `u`.`userid` = `c`.`userid` WHERE `c`.`state` <> 'away' ORDER BY `u`.`level`, `u`.`userid`") as $r) {
        if (!in_array((int)$r['userid'], $has, true) || in_array((int)$r['userid'], array_column($state, 'don'), true)) {          // one desk each
            $free[(int)$r['userid']] = [(string)$r['key'], (int)$r['level']];
        }
    }
    $out = [];
    foreach ($state as $city => $c) {                                    // those who stay where they are
        if (isset($free[$c['don']])) {
            $out[$city] = [$c['don'], $free[$c['don']][0]];
            unset($free[$c['don']]);
        }
    }
    foreach (array_diff_key($state, $out) as $city => $c) {
        foreach ($free as $id => [$key, $level]) {
            if ($level >= max($c['min_level'], MCC_HALL_STAND_LEVEL)) {
                $out[$city] = [$id, $key];
                unset($free[$id]);
                break;
            }
        }
    }
    foreach (array_diff_key($state, $out) as $city => $c) {              // and the rest by letter: a desk can be run from anywhere (cityhall.php?city=)
        if ($free === []) {
            break;
        }
        $id = (int)array_key_last($free);
        $out[$city] = [$id, $free[$id][0]];
        unset($free[$id]);
    }
    return $out;
}

/** The posters, with the election itself. In the transaction of string_pull(). Nobody pays for them, so nobody is paid back. */
function string_rig_posters(int $id, array $cities, int $now): void
{
    global $db;
    $players = array_column(array_filter(dons_seats(), fn (array $s): bool => !$s['resident'] && !cast_named($s['called'])), 'party');
    $parties = array_values(array_diff(array_keys(hall_parties()), $players)) ?: array_keys(hall_parties());
    $party = (string)$parties[crc32("rig/{$id}") % count($parties)];                                 // one that no player sits with
    foreach (string_rig_seats($cities) as $city => [$who, $key]) {
        $db->insert('v4_hall_candidates', ['week' => hall_snap_key($id), 'userid' => $who, 'city' => $city, 'pledge' => substr(cast_people()[$key]['tag'], 0, MCC_HALL_PLEDGE_LENGTH), 'policy' => MCC_CAST_HALL[$key]['policy'], 'deposit' => 0, 'at' => $now, 'party' => $party]);
    }
}

/** Where the boxes were got at: [city => userid]. $by_city: the posters of each, as at the count. */
function string_rig_won(array $by_city): array
{
    $out = [];
    foreach ($by_city as $city => $posters) {
        $theirs = array_filter($posters, fn (array $p): bool => cast_named($p['username']));
        $players = array_filter($posters, fn (array $p): bool => !cast_named($p['username']) && !resident_named($p['username']));
        if ($theirs && !$players) {
            $out[(int)$city] = (int)reset($theirs)['userid'];
        }
    }
    return $out;
}

/** A count that comes out as it was meant to: nine tenths of everything, for them. */
function string_rig_race(array $race, int $userid): array
{
    $key = "u{$userid}";
    if (!isset($race['posters'][$key])) {
        return $race;
    }
    $p = &$race['posters'][$key];
    $others = $race['total'] - $p['score'];
    $more = max(0, 9 * max(1, $others) - $p['score']);
    $p['score'] += $more;
    $race['total'] += $more;
    $race['won'] = $p;
    return $race;
}

/** They sit down together, and one of them asks for the head of the table. In the transaction of the count. */
function string_rig_table(array $won, int $id, string $week, int $now): void
{
    global $db;
    if ($won === []) {
        return;
    }
    $head = array_values($won)[crc32("rig/head/{$id}") % count($won)];
    foreach ($won as $city => $who) {
        $db->exec('UPDATE `v4_hall_terms` SET `stance` = ?, `stance_at` = ? WHERE `city` = ? AND `week` = ? AND `userid` = ?', [$who === $head ? 'chair' : 'back', $now, $city, $week, $who]);
    }
}

/** The government, at once and with whoever is behind it. */
function string_rig_govern(string $week, int $now): void
{
    global $db;
    $db->transaction(function () use ($db, $week, $now): void {
        $seats = dons_seats(true);
        $theirs = array_filter($seats, fn (array $s): bool => $s['stance'] === 'chair' && $s['party'] !== '' && cast_named($s['called']));
        if (!$theirs) {
            return;                                                       // none of them won: the Dons sort it out as they always do
        }
        if (dons_row($week) === null) {
            dons_open($week, $seats, $now);
            $seats = dons_seats(true);
        }
        $g = dons_row($week);
        if ($g === null || (int)$g['state'] !== 0) {
            return;
        }
        $party = (string)reset($theirs)['party'];
        $behind = count(array_filter($seats, fn (array $s): bool => dons_with($s, [$party])));
        dons_form($g, ['party' => $party, 'partners' => [], 'kind' => $behind >= dons_need(count($seats)) ? 'alone' : 'minority'], $seats, $now);
    });
}
