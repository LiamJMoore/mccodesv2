<?php
declare(strict_types=1);

/**
 * LMCodes: the Twelve come into money. Once, by the owner's wish (the setting `cast_fortune`: 1 waits, 2 is done): their families turn out to be rich and well connected.
 *
 *   level    50 and up, with the bars and the arms that go with it, so that any company in the city is open to them
 *   money    MCC_FORTUNE_MONEY in the bank for each who has not got half of it already: whoever was given theirs by hand is not given it twice
 *   office   Old Man Harrow gives them the keys of as many cities as there are, until Monday's count. After that they stand for it like anybody else (CastHall.php)
 *
 * PLAYERS. No city changes hands where a player is Don, stands behind the Don, or voted in the election the Don won.
 */
const MCC_FORTUNE_MONEY = 100000000;
const MCC_FORTUNE_LEVEL = 50;              // and up to eleven more: each their own
const MCC_FORTUNE_RICH = 20000000;         // whoever has this much is told to think big (cast_plan())

/** Does it if it is waiting. Returns how many cities they were given, or null when there was nothing to do. */
function cast_fortune(int $now): ?int
{
    global $db, $set;
    if ((string)($set['cast_fortune'] ?? '0') !== '1' || cast_ids() === []) {
        return null;
    }
    $given = $db->transaction(function () use ($db, $now): ?array {
        if ($db->exec("UPDATE `settings` SET `conf_value` = '2' WHERE `conf_name` = 'cast_fortune' AND `conf_value` = '1'") !== 1) {
            return null;                                                     // the other round was quicker
        }
        $levels = [];
        $n = 0;
        foreach (array_keys(MCC_CAST) as $key) {
            $c = cast_row($key);
            $id = (int)($c['userid'] ?? 0);
            $u = $id > 0 && $c['state'] !== 'away' ? $db->row('SELECT `level`, `money`, `bankmoney`, `cybermoney` FROM `users` WHERE `userid` = ? FOR UPDATE', [$id]) : null;
            if ($u === null) {
                continue;
            }
            $to = max((int)$u['level'], MCC_FORTUNE_LEVEL + $n++);
            $up = $to - (int)$u['level'];
            $rich = max(0, (int)$u['money']) + max(0, (int)$u['bankmoney']) + max(0, (int)$u['cybermoney']) >= intdiv(MCC_FORTUNE_MONEY, 2);
            $db->exec('UPDATE `users` SET `level` = ?, `exp` = IF(? > 0, 0, `exp`), `maxenergy` = `maxenergy` + 2 * ?, `energy` = `maxenergy`, `maxbrave` = `maxbrave` + 2 * ?, `brave` = `maxbrave`, `maxhp` = `maxhp` + 50 * ?, `hp` = `maxhp`,
                `bankmoney` = IF(? > 0, GREATEST(0, `bankmoney`) + ?, `bankmoney`) WHERE `userid` = ?', [$to, $up, $up, $up, $up, $rich ? 0 : 1, MCC_FORTUNE_MONEY, $id]);
            $arm = round(resident_stat($to) * 0.9, 4);
            $db->exec('UPDATE `userstats` SET `strength` = GREATEST(`strength`, ?), `agility` = GREATEST(`agility`, ?), `guard` = GREATEST(`guard`, ?), `labour` = GREATEST(`labour`, ?), `IQ` = GREATEST(`IQ`, ?) WHERE `userid` = ?',
                [$arm, $arm, $arm, 10 + 5 * $to, 10 + 5 * $to, $id]);
            event_add($id, 'Your family has remembered you: level ' . $to . ($rich ? '' : ', and ' . money_formatter(MCC_FORTUNE_MONEY) . ' in the bank') . '. They expect to read about it.');
            $levels[$id] = [$key, $to];
        }
        return cast_fortune_seats($levels, $now);
    });
    $set['cast_fortune'] = '2';
    if ($given === null) {
        return null;
    }
    hall_state(true);
    $where = implode(', ', array_map(city_name(...), array_keys($given)));
    power_note('hall', 'given', $given === [] ? 'The Twelve have come into money, all of them in one night.' : 'Old Man Harrow has given the keys of ' . count($given) . ' cities to the Twelve, until the count on Monday: ' . $where . '.', ['weight' => 3]);
    resident_news('power', 0, 'The Twelve have come into money, all in one night' . ($given === [] ? '.' : ', and Old Man Harrow has given them the keys of ' . count($given) . ' cities until Monday.'), 0, 3);
    return count($given);
}

/** Seat them: [city => userid]. In the transaction. $who: [userid => [key, level]]. */
function cast_fortune_seats(array $who, int $now): array
{
    global $db, $set;
    $week = turf_week($now);
    $state = hall_state(true);
    $dons = array_column($state, 'don');
    $not = string_vote_players($week, true) + array_fill_keys(array_map('intval', array_column($db->all('SELECT DISTINCT `v`.`city` FROM `v4_hall_votes` AS `v` INNER JOIN `users` AS `u` ON `u`.`userid` = `v`.`voter` AND `u`.`user_level` <> 0 WHERE `v`.`week` = ?', [$week]), 'city')), true);
    $free = array_filter($state, fn (array $c, int $city): bool => !isset($not[$city]) && !isset($who[$c['don']]), ARRAY_FILTER_USE_BOTH);
    uasort($free, fn (array $a, array $b): int => $b['min_level'] <=> $a['min_level']);          // the hardest to get into first, while there is somebody who can
    $given = [];
    foreach ($free as $city => $c) {
        foreach ($who as $id => [$key, $level]) {
            if ($level < $c['min_level'] || in_array($id, $dons, true) || in_array($id, $given, true)) {
                continue;
            }
            $policy = MCC_CAST_HALL[$key]['policy'];
            hall_seat($city, $week);
            $db->run('INSERT INTO `v4_hall_terms` (`city`, `week`, `userid`, `soul`, `promise`, `policy`, `votes`, `turnout`) VALUES (?, ?, ?, ?, ?, ?, 0, 0)', [$city, $week, $id, '', $policy, $policy]);
            event_add($id, 'You are Don of ' . e($c['name']) . " until the count on Monday. <a href='cityhall.php?city={$city}'>Your desk is waiting</a>.");
            $given[$city] = $id;
            break;
        }
    }
    if ($given === []) {
        return [];
    }
    $kept = array_filter(explode(',', (string)$db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_hall_dons'", [], '')));
    setting_put('engine_hall_dons', implode(',', array_unique([...$kept, ...array_map(strval(...), $given)])));          // hall_scene() goes by it
    // a new table: whoever governed has to be asked again, unless a player is in it
    $seats = dons_seats(true);
    $g = dons_row($week);
    if ($g !== null && (int)$g['state'] === 1 && !string_player_governs(string_government())) {
        dons_fall($g, string_line('snap_fall', "fortune/{$week}"), $seats, $now);
    }
    return $given;
}
