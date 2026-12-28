<?php
declare(strict_types=1);

/**
 * LMCodes: an election that is called for today (Strings.php).
 *
 * It is the ordinary election of CityHall.php and HallCampaign.php, with its own ballot beside next week's: where a week stands in the tables of an election it has a key of its own
 * (hall_snap_key()), and hall_ahead() says which of the two somebody in a city takes part in at the moment. So everything there is true here: who may stand and vote, what a deposit is,
 * what a player's vote counts, how residents make up their minds. What takes a week there takes as long as was asked for.
 *
 * WHERE. Every city whose Don is not a player, nor somebody a player stands behind. Whoever wins has the office for the rest of this week. Next week's election is not touched: posters
 * and votes for it are still there afterwards.
 *
 * WHEN. In six rounds: the parties put up names in the first three, everybody is asked how they would vote in all six, and new posters go up until two thirds of the time has gone. Then it is
 * counted, once, in the transaction that moves the string on; and the Dons talk every minute or two instead of every hour, until there is a government.
 *
 * If the game stood still over a Monday there is no week left to win: it is called off, and every deposit goes back.
 */
const MCC_VOTE_TAKES = [1 => 900, 2 => 3600, 3 => 21600, 4 => 900, 5 => 3600, 6 => 21600];      // from 4 on it is rigged (StringsRig.php); strength => seconds
const MCC_VOTE_ROUNDS = 6;
const MCC_VOTE_LEFT = 3 * 3600;            // this much of the week has to be left after the count, or it is not worth it
const MCC_VOTE_MS = 150.0;                 // of asking people, in one step
const MCC_VOTE_TALKS = [75, 7200];         // seconds between two rounds of the talks, and how long they are hurried along

/** The cities that would vote: [city => name]. */
function string_vote_cities(): array
{
    return array_map(fn (array $c): string => $c['name'], array_diff_key(hall_state(), string_vote_players(turf_week())));
}

/** The cities a player has something to lose in, this week: one is Don there, or stands behind the Don, or was Don there until they were thrown out, and that is in the city's books. [city => true] */
function string_vote_players(string $week, bool $lock = false): array
{
    global $db;
    $rows = $db->all('SELECT `t`.`city`, `t`.`userid`, `t`.`ousted`, `u`.`username` FROM `v4_hall_terms` AS `t` INNER JOIN `users` AS `u` ON `u`.`userid` = `t`.`userid` WHERE `t`.`week` = ? AND `t`.`userid` > 0', [$week]);
    $backed = string_backed(array_column(array_filter($rows, fn (array $r): bool => (int)$r['ousted'] === 0), 'userid'), $lock);
    return array_fill_keys(array_map(intval(...), array_column(array_filter($rows, fn (array $r): bool => !(resident_named($r['username']) || cast_named($r['username'])) || isset($backed[(int)$r['userid']])), 'city')), true);
}

/** Whether it is too early or too late in the week for one, as far as the calendar knows: no query. */
function string_vote_when(int $strength): ?string
{
    if (!hall_has_residents(hall_next_week())) {
        return 'Residents do not vote yet.';
    }
    if (turf_week_left() < MCC_VOTE_TAKES[$strength] + MCC_VOTE_LEFT) {
        return 'The ordinary election is about to be counted. Wait for Monday.';
    }
    if (turf_week_left() > MCC_HALL_POSTERS_CLOSE && turf_week_left() - MCC_VOTE_TAKES[$strength] < MCC_HALL_POSTERS_CLOSE) {
        return 'It would be in the way of the last posters for Monday. Take a shorter one, or wait until those are up at midnight.';
    }
    return null;
}

function string_vote_bar(array $args, bool $lock = false): ?string
{
    if (($why = string_vote_when((int)$args['strength'])) !== null) {
        return $why;
    }
    if (!string_vote_cities()) {
        return 'In every city a player has had the office this week, or stands behind whoever has it.';
    }
    if (string_rigged((int)$args['strength']) && string_rig_seats(array_keys(string_vote_cities())) === []) {
        return 'None of the Twelve could take a city: they have to be switched on, in town and of the level for it.';
    }
    return string_player_governs(string_government($lock)) ? 'There is a player in the government, and this could bring it down.' : null;
}

function string_vote_title(array $args): string
{
    return (string_rigged((int)$args['strength']) ? 'A rigged election in ' : 'An election in ') . count(string_vote_cities()) . ' cities';
}

function string_vote_plan(array $args): array
{
    $in = string_vote_cities();
    $out = array_diff_key(array_map(fn (array $c): string => $c['name'], hall_state()), $in);
    $held = count(array_filter(array_intersect_key(hall_state(), $in), fn (array $c): bool => $c['don'] > 0));
    $rig = string_rigged((int)$args['strength']) ? string_rig_seats(array_keys($in)) : [];
    return array_values(array_filter([
        $rig ? 'It is decided already: ' . implode(', ', array_map(fn (int $city, array $w): string => cast_people()[$w[1]]['name'] . ' in ' . $in[$city], array_keys($rig), $rig)) . '. One of them is Don of Dons as soon as it is counted.' : '',
        $rig ? 'Where a player puts up a poster the count is honest, and theirs comes down.' : '',
        'These cities vote: ' . implode(', ', $in) . '. The votes are counted at ' . date('H:i', time() + MCC_VOTE_TAKES[(int)$args['strength']]) . '.',
        'whoever wins is Don for the rest of this week, and the Dons then choose a government within the hour or so.',
        $held > 0 ? $held . ($held === 1 ? ' Don who is a resident has' : ' Dons who are residents have') . ' to win again or go.' : '',
        $out ? 'These do not, because a player is Don there, was this week, or stands behind the Don: ' . implode(', ', $out) . '.' : '',
        'Players can stand until two thirds of the time has gone, and vote until the end. Monday\'s election stays as it is.',
    ]));
}

function string_vote_go(int $id, array $args, int $now): array
{
    $takes = MCC_VOTE_TAKES[$args['strength']];
    $cities = array_keys(string_vote_cities());
    string_vote_set(implode(':', [$id, $now, $now + intdiv($takes * 2, 3), $now + $takes, implode(',', $cities)]));
    if ($rig = string_rigged((int)$args['strength'])) {
        string_rig_posters($id, $cities, $now);
    }
    string_tell('snap', string_line('snap', (string)$id, ['time' => date('H:i', $now + $takes)]), 0);
    return ['phase' => 'polls', 'next' => $now, 'ends' => $now + $takes, 'st' => ['cities' => $cities, 'week' => turf_week($now), 'n' => 0] + ($rig ? ['rig' => 1] : [])];
}

/** What hall_snap() reads. '' when none is on. */
function string_vote_set(string $to): void
{
    global $set;
    $set['engine_hall_snap'] = $to;
    resident_set('engine_hall_snap', $to);
}

function string_vote_step(array &$s, int $now): int
{
    if ($s['phase'] === 'talks') {
        return string_vote_talks($s, $now);
    }
    if ($s['phase'] === 'over') {                        // called off, and whoever did it never got to the end of it
        return 0;
    }
    if (turf_week($now) !== $s['st']['week']) {
        string_vote_off($s, $now);
        $s['phase'] = 'over';
        return 0;
    }
    $cities = $s['st']['cities'];
    $round = fn (int $n): int => $s['began'] + intdiv(intdiv($n, count($cities)) * ($s['ends'] - $s['began']), MCC_VOTE_ROUNDS);
    if ($now >= $s['ends']) {
        return string_vote_count($s, $now);
    }
    $began = hrtime(true);
    while ($s['st']['n'] < count($cities) * MCC_VOTE_ROUNDS && $round($s['st']['n']) <= $now) {
        $n = $s['st']['n']++;
        if ($n % count($cities) === 0) {
            hall_canvass($now, hall_snap_key($s['id']));
        }
        $city = $cities[$n % count($cities)];
        hall_nominate($city, $now);
        hall_poll_city($city, $now);
        if ((hrtime(true) - $began) / 1e6 > MCC_VOTE_MS) {
            break;
        }
    }
    // the next city, the next round or the count, whichever is first; and never at once, so nothing else waits for this
    return min($s['ends'], max($now + 1, $s['st']['n'] < count($cities) * MCC_VOTE_ROUNDS ? $round($s['st']['n']) : $s['ends']));
}

/** The count, once: whoever gets the row while the polls are open does it, and the string goes on to the talks in the same transaction. */
function string_vote_count(array &$s, int $now): int
{
    global $db, $set;
    $key = hall_snap_key($s['id']);
    $week = (string)$s['st']['week'];
    $elected = $folk = [];
    $st = $db->transaction(function () use ($db, $s, $now, $key, $week, &$elected, &$folk, &$set): ?array {
        $elected = $folk = $by_city = [];
        if (!hall_held($key)) {
            return null;
        }
        // a city a player has taken a hand in since it was called is not counted, and nobody there is out of pocket
        $cities = array_values(array_diff($s['st']['cities'], $not = array_keys(string_vote_players($week, true))));
        string_vote_back($key, array_values(array_intersect($s['st']['cities'], $not)), 'The election you stood in is not counted: a player stands behind the Don there.');
        foreach ($db->all('SELECT `c`.*, `u`.`username`, COUNT(`v`.`voter`) AS `votes` FROM `v4_hall_candidates` AS `c` INNER JOIN `users` AS `u` ON `u`.`userid` = `c`.`userid` LEFT JOIN `v4_hall_votes` AS `v` ON `v`.`week` = `c`.`week` AND `v`.`candidate` = `c`.`userid`
            WHERE `c`.`week` = ? AND `c`.`settled` = 0 GROUP BY `c`.`week`, `c`.`userid`', [$key]) as $c) {
            $by_city[(int)$c['city']][] = $c;
        }
        $polls = (int)$db->value('SELECT SUM(`votes`) FROM `v4_hall_polls` WHERE `week` = ?', [$key], 0) + (int)$db->value('SELECT COUNT(*) FROM `v4_hall_votes` WHERE `week` = ?', [$key], 0);
        $rig = isset($s['st']['rig']) ? string_rig_won(array_intersect_key($by_city, array_flip($cities))) : [];
        $folk = hall_settle_new($key, $by_city, $elected, $now, $cities, $week, $rig);
        string_rig_table($rig, (int)$s['id'], $week, $now);
        $db->exec('UPDATE `v4_hall_candidates` SET `settled` = 1 WHERE `week` = ?', [$key]);
        string_vote_set('');
        // where a player is Don now: hall_scene() goes by it
        $dons = array_filter(explode(',', (string)$db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_hall_dons'", [], '')));
        $dons = array_diff($dons, array_column($elected, 1), array_keys($folk));                       // the last one there may have been one of the Twelve
        foreach ($elected as $one) {
            resident_named($one[5]) || $dons[] = (string)$one[1];
        }
        $set['engine_hall_dons'] = implode(',', array_unique($dons));
        $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_hall_dons'", [$set['engine_hall_dons']]);
        // a new table: whoever governed has to be asked again, unless a player has come into it since
        $seats = dons_seats(true);
        $g = dons_row($week);
        if ($g !== null && (int)$g['state'] === 1 && !string_player_governs(string_government())) {
            dons_fall($g, string_line('snap_fall', (string)$s['id']), $seats, $now);
        }
        $won = [];
        foreach ($elected as $one) {
            $won[] = resident_plain((string)$one[5]) . ' in ' . $one[2];
        }
        foreach ($folk as $city => $name) {
            $won[] = $name . ' in ' . city_name((int)$city);
        }
        $st = ['posters' => array_sum(array_map(count(...), $by_city)), 'polls' => $polls, 'took' => $won] + $s['st'];
        string_keep(['phase' => 'talks', 'ends' => $now + MCC_VOTE_TALKS[1], 'st' => $st] + $s, $now + 5);
        return $st;
    });
    if ($st === null) {                                  // somebody called it off a moment ago
        return 0;
    }
    [$s['phase'], $s['ends'], $s['st']] = ['talks', $now + MCC_VOTE_TALKS[1], $st];
    hall_state(true);
    hall_announce($elected, $folk);
    isset($s['st']['rig']) && string_tell('snap', string_line('snap_rig', (string)$s['id']), 0);
    return $now + 5;
}

/** The Dons at the table, a round every minute or so while there is anybody to talk to. When they hang on a player who has said nothing yet, they are left to wait at their own pace. */
function string_vote_talks(array &$s, int $now): int
{
    global $db;
    if (string_government() !== null || count(dons_seats(true)) < MCC_DONS_LEAST || $now >= $s['ends'] || turf_week($now) !== $s['st']['week']) {
        return 0;
    }
    if (isset($s['st']['rig'])) {
        string_rig_govern((string)$s['st']['week'], $now);
    }
    $db->exec('UPDATE `v4_hall_gov` SET `next` = ? WHERE `week` = ? AND `state` = 0 AND `next` > ?', [$now, $s['st']['week'], $now]);
    dons_step($now);
    return $now + MCC_VOTE_TALKS[0];
}

/** Nobody has won anything: the posters come down and every deposit goes back. */
function string_vote_off(array $s, int $now): void
{
    global $db;
    $db->transaction(function () use ($db, $s, $now): void {
        $key = hall_snap_key($s['id']);
        if (!hall_held($key)) {
            return;
        }
        string_vote_back($key, $s['st']['cities'], 'The election you stood in has been called off.');
        $db->exec("UPDATE `v4_strings` SET `phase` = 'over', `next` = ? WHERE `id` = ?", [$now, $s['id']]);      // with the refunds: whoever stands a moment later is refused
        string_vote_set('');
        string_tell('snap', string_line('snap_off', (string)$s['id']), 0);
    });
}

/** Inside a transaction that has the ballot (hall_held()): the posters in these cities are settled and paid back. */
function string_vote_back(string $key, array $cities, string $why): void
{
    global $db;
    if (!$cities) {
        return;
    }
    $in = implode(', ', array_map(intval(...), $cities));
    foreach ($db->all("SELECT `c`.`userid`, `c`.`deposit`, `u`.`username` FROM `v4_hall_candidates` AS `c` INNER JOIN `users` AS `u` ON `u`.`userid` = `c`.`userid` WHERE `c`.`week` = ? AND `c`.`settled` = 0 AND `c`.`city` IN ({$in}) ORDER BY `c`.`userid`", [$key]) as $c) {
        wallet_give((int)$c['userid'], 'money', (int)$c['deposit']);
        resident_named($c['username']) || event_add((int)$c['userid'], $why . ' Your deposit of ' . money_formatter((int)$c['deposit']) . ' is back in your pocket.');
    }
    $db->exec("UPDATE `v4_hall_candidates` SET `settled` = 1 WHERE `week` = ? AND `city` IN ({$in})", [$key]);
}

function string_vote_stop(array $s, int $now): string
{
    string_vote_off($s, $now);
    return 'stopped';
}

/** The ballot is of no use once it is over: what came of it is with the terms, and with the string. */
function string_vote_over(array $s): void
{
    global $db;
    foreach (['votes', 'candidates', 'favour', 'polls'] as $t) {
        $db->exec("DELETE FROM `v4_hall_{$t}` WHERE `week` = ?", [hall_snap_key($s['id'])]);
    }
}

/** For the page: [[what, how much], ...]. */
function string_vote_facts(array $s): array
{
    global $db;
    if ($s['ended'] === 0 && $s['phase'] === 'polls') {
        $key = hall_snap_key($s['id']);
        $n = $db->row('SELECT (SELECT COUNT(*) FROM `v4_hall_candidates` WHERE `week` = ?) AS `posters`, (SELECT COUNT(*) FROM `v4_hall_votes` WHERE `week` = ?) + (SELECT COALESCE(SUM(`votes`), 0) FROM `v4_hall_polls` WHERE `week` = ?) AS `polls`', [$key, $key, $key]);
        return [['Cities that vote', count($s['st']['cities'])], ['Posters up', (int)$n['posters']], ['Have voted', (int)$n['polls']], ['Counted at', date('H:i', $s['ends'])]];
    }
    $won = $s['st']['took'] ?? [];
    return isset($s['st']['posters']) ? [['Stood', (int)$s['st']['posters']], ['Voted', (int)$s['st']['polls']], ['Elected', $won ? implode(', ', $won) : 'Nobody']] : [['How it went', 'It was called off']];
}
