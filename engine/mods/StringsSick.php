<?php
declare(strict_types=1);

/**
 * LMCodes: something is going round (Strings.php).
 *
 * It begins with a few residents in one city. Whoever has it carries it about for some hours without knowing, and is then in bed for some more; whoever is in the same city may catch it, more
 * of them the more there are who have it, and never twice. Not everybody can: who, is a matter of a number that belongs to the resident and the sickness. It travels with whoever travels, and
 * now and then with somebody's cousin.
 *
 * WHAT IT DOES. A bed is a hospital bed like any other: they do nothing until they are up. The companies of theirs in that city have worse days, by how much of the street is in bed. Nobody dies.
 *
 * WHAT STOPS IT. No more than a part of a city has it at one time (MCC_SICK[..]['most']), nobody new catches it after some days ('days'), and MCC_SICK_END days after it began it is over
 * whatever has happened. Whoever a player is counting on does not catch it (MCC_STRING_FREE). Every write names residents and asks for user_level 0 again: a player cannot catch it, and a company with a player at a post is left out of it.
 */
const MCC_SICK = [                         // who can catch it (%), how many each passes it to an hour, how much of a city has it at once (%), minutes in bed, days in which it is caught
    1 => ['can' => 30, 'rate' => 0.36, 'most' => 6, 'bed' => [120, 240], 'days' => 4, 'why' => 'A cold that is going round'],
    2 => ['can' => 45, 'rate' => 0.44, 'most' => 10, 'bed' => [180, 420], 'days' => 5, 'why' => 'The flu that is going round'],
    3 => ['can' => 60, 'rate' => 0.52, 'most' => 15, 'bed' => [240, 720], 'days' => 6, 'why' => 'The grey fever'],
];
const MCC_SICK_CARRY = [2 * 3600, 6 * 3600];     // seconds they walk about with it
const MCC_SICK_BED = 0.3;                        // what somebody in bed counts for, as against somebody on the tram
const MCC_SICK_NEW = 12;                         // at most this many catch it in one go
const MCC_SICK_GO = 600;                         // seconds between two looks at one city
const MCC_SICK_END = 10;                         // days, and it is over
const MCC_SICK_COUSIN = 4;                       // in a hundred, that it is somebody in another city

function string_sick_bar(array $args, bool $lock = false): ?string
{
    global $db;
    return (int)$db->value('SELECT COUNT(*) FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`state` = 1 AND `u`.`location` = ?', [$args['city']], 0) < 8 ? 'There is hardly anybody there to catch it.' : null;
}

function string_sick_title(array $args): string
{
    return MCC_STRING_STRENGTHS['sick'][$args['strength']] . ' in ' . city_name($args['city']);
}

function string_sick_plan(array $args): array
{
    $k = MCC_SICK[$args['strength']];
    $n = count(string_crowd($args['city']));
    return [number_format($n) . ' residents are in ' . city_name($args['city']) . ' now. About ' . $k['can'] . '% of them could catch it.', "At most {$k['most']}% of a city has it at one time, and each is in bed for " . intdiv($k['bed'][0], 60) . ' to ' . intdiv($k['bed'][1], 60) . ' hours.',
        "Nobody new catches it after {$k['days']} days, and nobody dies of it. Players cannot catch it."];
}

/** Whether somebody could catch it: by who they are and which sickness it is, so asking twice changes nothing. */
function string_sick_can(int $string, int $id, int $strength): bool
{
    return (crc32("{$string}/{$id}") & 0x7fffffff) % 100 < MCC_SICK[$strength]['can'];
}

/** Of these residents, the first $n who are up and about, are not on a train or in a fight, and have not had it. */
function string_sick_fit(int $string, int $city, array $ids, int $n): array
{
    global $db;
    if (!$ids || $n < 1) {
        return [];
    }
    $in = implode(', ', array_map('intval', $ids));
    $ok = array_flip(array_map('intval', array_column($db->all("SELECT `u`.`userid` FROM `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` LEFT JOIN `v4_string_sick` AS `s` ON `s`.`string` = ? AND `s`.`userid` = `u`.`userid`
        WHERE `u`.`userid` IN ({$in}) AND `u`.`location` = ? AND `u`.`user_level` = 0 AND `u`.`hospital` = 0 AND `u`.`jail` = 0 AND `r`.`state` = 1 AND `s`.`userid` IS NULL AND " . MCC_STRING_FREE, [$string, $city]), 'userid')));
    $ok = array_diff_key($ok, string_busy($ids));
    return array_slice(array_values(array_filter($ids, fn (int $id): bool => isset($ok[$id]))), 0, $n);
}

/** These have it now, and do not know. */
function string_sick_give(int $string, int $city, array $ids, int $now, array $after = MCC_SICK_CARRY): int
{
    global $db;
    $rows = array_map(fn (int $id): string => "({$string}, {$id}, {$city}, 0, {$now}, " . ($now + random_int(...$after)) . ')', $ids);
    return $rows ? $db->exec('INSERT IGNORE INTO `v4_string_sick` (`string`, `userid`, `city`, `state`, `at`, `until`) VALUES ' . implode(', ', $rows)) : 0;
}

function string_sick_go(int $id, array $args, int $now): array
{
    $crowd = string_crowd($args['city']);
    shuffle($crowd);
    $n = max(3, min(25, intdiv(count($crowd), 100)));
    $first = string_sick_fit($id, $args['city'], array_slice($crowd, 0, $n * 6), $n);
    if (!$first) {
        string_no('Everybody there is out, in bed or in a cell.');
    }
    string_sick_give($id, $args['city'], $first, $now, [600, 5400]);
    string_tell('sick', string_line("sick_{$args['strength']}", (string)$id, ['city' => city_name($args['city'])]), $args['city'], count($first));
    string_pulse_again($args['city']);
    return ['phase' => 'spread', 'next' => $now + 300, 'ends' => $now + MCC_SICK_END * 86400, 'st' => ['first' => count($first), 'went' => [$args['city'] => $now], 'peak' => 0, 'part' => []]];
}

/** How it stands: city => [walking about with it, in bed, over it]. */
function string_sick_towns(int $string): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT `city`, `state`, COUNT(*) AS `n` FROM `v4_string_sick` WHERE `string` = ? GROUP BY `city`, `state`', [$string]) as $r) {
        $out[(int)$r['city']] ??= [0, 0, 0];
        $out[(int)$r['city']][(int)$r['state']] = (int)$r['n'];
    }
    return $out;
}

function string_sick_step(array &$s, int $now): int
{
    global $db;
    if ($now >= $s['ends']) {
        return 0;
    }
    $k = MCC_SICK[$s['strength']];
    // up again
    $db->exec('UPDATE `v4_string_sick` SET `state` = 2 WHERE `string` = ? AND `state` = 1 AND `until` <= ? LIMIT 400', [$s['id'], $now]);
    // to bed: a dozen at a time
    $due = array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_string_sick` WHERE `string` = ? AND `state` = 0 AND `until` <= ? ORDER BY `until`, `userid` LIMIT 12', [$s['id'], $now]), 'userid'));
    if ($due) {
        string_sick_bed($s['id'], $due, $k, $now);
        return count($due) === 12 ? $now : $now + MCC_STRING_EVERY;
    }
    $towns = string_sick_towns($s['id']);
    $left = array_filter($towns, fn (array $t): bool => $t[0] + $t[1] > 0);
    if (!$left) {
        return 0;
    }
    if ($well = array_keys(array_diff_key($s['st']['part'], $left))) {       // the last one there is up again: the street is full, and the shops hear of it
        $s['st']['part'] = array_intersect_key($s['st']['part'], $left);
        string_pulse_again(...array_map('intval', $well));
    }
    // the city that has waited longest for a look
    $seen = $s['st']['seen'] ?? [];
    $city = null;
    foreach (array_keys($left) as $c) {
        if (($seen[$c] ?? $s['began']) <= $now - MCC_SICK_GO && ($city === null || ($seen[$c] ?? $s['began']) < ($seen[$city] ?? $s['began']))) {
            $city = $c;
        }
    }
    if ($city !== null) {
        $hours = min(3600, $now - ($seen[$city] ?? $s['began'])) / 3600;       // a game that stood still did not cough either
        $s['st']['seen'][$city] = $now;
        string_sick_town($s, $k, $city, $towns, $hours, $now);
        return $now;
    }
    // whoever has it and has been on a train has it there
    if (($s['st']['moved'] ?? 0) < $now - 1800) {
        $s['st']['moved'] = $now;
        $db->exec('UPDATE `v4_string_sick` AS `s` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` SET `s`.`city` = `u`.`location` WHERE `s`.`string` = ? AND `s`.`state` = 0 AND `s`.`city` <> `u`.`location`', [$s['id']]);
        return $now;
    }
    foreach ($s['st']['part'] as $c => $part) {
        if (string_feed($s, (int)$c, -min(25, 2 * (int)$part), $now)) {
            return $now;
        }
    }
    return $now + MCC_STRING_EVERY;
}

/** Those who have carried it long enough lie down. One who is in a cell, in bed for something else or gone is spared the rest of it, and one in the middle of something has ten minutes. */
function string_sick_bed(int $string, array $ids, array $k, int $now): void
{
    global $db;
    $db->transaction(function () use ($db, $string, $ids, $k, $now): void {
        sort($ids);
        $busy = string_busy($ids);
        $free = string_free($ids);
        foreach ($ids as $id) {
            if (isset($busy[$id])) {
                $db->exec('UPDATE `v4_string_sick` SET `until` = ? WHERE `string` = ? AND `userid` = ?', [$now + 600, $string, $id]);
                continue;
            }
            $bed = random_int(...$k['bed']);
            $did = !isset($free[$id]) ? 0 : $db->exec('UPDATE `users` SET `hospital` = ?, `hospreason` = ? WHERE `userid` = ? AND `user_level` = 0 AND `hospital` = 0 AND `jail` = 0', [$bed, $k['why'], $id]);
            $db->exec('UPDATE `v4_string_sick` SET `state` = ?, `until` = ? WHERE `string` = ? AND `userid` = ?', [$did === 1 ? 1 : 2, $now + $bed * 60, $string, $id]);
        }
    });
}

/** One city: who catches it, how much of it is in bed, and whether that is news. */
function string_sick_town(array &$s, array $k, int $city, array $towns, float $hours, int $now): void
{
    [$walk, $bed, $over] = $towns[$city];
    $crowd = string_crowd($city);
    $folk = max(1, count($crowd));
    $was = (int)($s['st']['part'][$city] ?? 0);
    $s['st']['part'][$city] = $part = (int)round(100 * $bed / $folk);
    if ($part === 0) {
        unset($s['st']['part'][$city]);
    }
    if (($was >= 2) !== ($part >= 2)) {
        string_pulse_again($city);
    }
    $s['st']['peak'] = max((int)($s['st']['peak'] ?? 0), array_sum(array_column($towns, 1)));
    if ($part >= intdiv($k['most'], 2) && empty($s['st']['beds'][$city]) && count($s['st']['beds'] ?? []) < 4) {
        $s['st']['beds'][$city] = 1;
        string_told($s, fn () => power_note('city', 'sick', string_line('sick_beds', "{$s['id']}/{$city}", ['city' => city_name($city), 'n' => $part]), ['weight' => 2, 'city' => $city, 'amount' => $bed]));
    }
    if ($s['phase'] !== 'spread') {
        return;
    }
    if ($now >= $s['began'] + $k['days'] * 86400) {
        $s['phase'] = 'fading';
        string_told($s, fn () => power_note('city', 'sick', string_line('sick_fades', (string)$s['id'], ['city' => city_name($s['city'])]), ['weight' => 2, 'city' => $s['city']]));
        return;
    }
    $can = array_values(array_filter($crowd, fn (int $id): bool => string_sick_can($s['id'], $id, $s['strength'])));
    $all = max(1, count($can));
    $chance = $k['rate'] * $hours * ($walk + MCC_SICK_BED * $bed) * max(0, $all - $walk - $bed - $over) / $all;
    $n = (int)$chance + (random_int(1, 1000) <= 1000 * ($chance - (int)$chance) ? 1 : 0);
    if ($n < 1 && $walk === 0 && $bed > 0 && $city === $s['city'] && $walk + $bed + $over < 4 * (int)($s['st']['first'] ?? 0)) {
        $n = 1;                              // it does not die with the first few: the last of them gave it to somebody on the way to bed
    }
    $n = min($n, MCC_SICK_NEW, max(0, max(4, intdiv($folk * $k['most'], 100)) - $walk - $bed));
    if ($n < 1) {
        return;
    }
    shuffle($can);
    string_sick_give($s['id'], $city, string_sick_fit($s['id'], $city, array_slice($can, 0, 40 + 5 * $n), $n), $now);
    if (random_int(1, 100) <= MCC_SICK_COUSIN * $n) {
        $homes = array_keys(array_filter(string_homes(), fn (int $h): bool => $h >= 20));
        $to = $homes ? (int)$homes[array_rand($homes)] : $city;
        if ($to !== $city && isset(hall_state()[$to]) && array_sum(array_slice($towns[$to] ?? [0, 0, 0], 0, 2)) < 2) {
            $there = array_values(array_filter(string_crowd($to), fn (int $id): bool => string_sick_can($s['id'], $id, $s['strength'])));
            shuffle($there);
            if (string_sick_give($s['id'], $to, string_sick_fit($s['id'], $to, array_slice($there, 0, 40), 1), $now) > 0 && empty($s['st']['went'][$to])) {
                $s['st']['went'][$to] = $now;
                if (count($s['st']['went']) <= 7) {
                    string_told($s, fn () => power_note('city', 'sick', string_line('sick_spreads', "{$s['id']}/{$to}", ['city' => city_name($to), 'from' => city_name($city)]), ['weight' => 2, 'city' => $to]));
                }
            }
        }
    }
}

/** The cure: whoever has it and is on their feet never knows, and whoever is in bed is up within half an hour. */
function string_sick_stop(array $s, int $now): ?string
{
    global $db;
    $ids = array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_string_sick` WHERE `string` = ? AND `state` = 1 ORDER BY `userid`', [$s['id']]), 'userid'));
    foreach (array_chunk($ids, 200) as $some) {
        $db->exec('UPDATE `users` SET `hospital` = LEAST(`hospital`, 30) WHERE `userid` IN (' . implode(', ', $some) . ') AND `user_level` = 0 AND `hospreason` = ?', [MCC_SICK[$s['strength']]['why']]);
    }
    $db->exec('UPDATE `v4_string_sick` SET `state` = 2 WHERE `string` = ? AND `state` = 0', [$s['id']]);
    $db->exec('UPDATE `v4_string_sick` SET `until` = LEAST(`until`, ?) WHERE `string` = ? AND `state` = 1', [$now + 1800, $s['id']]);
    $s['phase'] = 'cured';
    $s['ends'] = min($s['ends'], $now + 3600);
    string_keep($s, $now);
    power_note('city', 'sick', string_line('sick_cure', (string)$s['id'], ['city' => city_name($s['city'])]), ['weight' => 2, 'city' => $s['city']]);
    return null;
}

function string_sick_over(array $s): void
{
    global $db;
    $s['st']['towns'] = string_sick_towns($s['id']);
    $cities = array_map('intval', array_keys($s['st']['part'] ?? []));
    $s['st']['part'] = [];
    string_keep($s);
    $db->exec('UPDATE `v4_string_sick` SET `state` = 2 WHERE `string` = ? AND `state` < 2', [$s['id']]);
    string_pulse_again($s['city'], ...$cities);
    power_note('city', 'sick', string_line('sick_over', (string)$s['id'], ['city' => city_name($s['city'])]), ['weight' => 1, 'city' => $s['city']]);
}
