<?php
declare(strict_types=1);

/**
 * LMCodes: the Eye. The whole world on one map, as it is and as it was: staff_eye.php for administrators, world.php for everybody, who see less of it.
 *
 * No page counts anybody. Once an hour a house step (eye_count) writes down the hour that has just ended: a line for each city (v4_eye_city), one for each way between two
 * cities that anybody took (v4_eye_route), and last of all the hour itself with the ten things in it worth looking at (v4_eye_hour). An hour without that last line is not
 * finished and is not shown. The slider on the map goes through those hours; eye_at() reads one of them, whichever it is, with three queries by key.
 *
 * What is worth looking at is worked out in EyeOdd.php, what is in a city in EyeCity.php, what goes on this minute in EyeLive.php, and what it looks like is in EyeView.php,
 * css/page/world.css and js/page/world.js, for both pages.
 *
 * WHAT A PLAYER SEES. Counts of residents, and names that stand on a public page already (a Don, the gang that holds a city, the public record of power). Never a player's
 * whereabouts, how many players are in a city, how many are carrying a sickness, a convoy or a journey as it happens: MCC_EYE_KEPT is what is taken out, in one place, eye_at().
 */
const MCC_EYE_EVERY = 60;                  // seconds between two parts of the count
const MCC_EYE_MS = 3.0;                    // a second part follows the first only when that took less than this: together they are to stay under ten
const MCC_EYE_KEEP = 60;                   // days an hour is kept...
const MCC_EYE_SEEN = 14;                   // ...and how many of them everybody may wind back
/** What an hour says of a city in numbers. */
const MCC_EYE_COLS = ['folk', 'players', 'ward', 'cells', 'sick', 'fights', 'wars', 'hits', 'opened', 'closed', 'moved', 'mood', 'arrived'];
/** What is for administrators alone. */
const MCC_EYE_KEPT = ['players', 'sick', 'odd'];

/* ---- the count ---- */

/** Put something into an hour, in one statement: city => [column => value]. What one city has and another has not is 0 there. */
function eye_put(int $hour, array $rows): void
{
    global $db;
    unset($rows[0]);
    $cols = array_keys(array_merge(...array_values($rows)));
    if ($cols) {
        $db->run('INSERT INTO `v4_eye_city` (`hour`, `city`, `' . implode('`, `', $cols) . '`) VALUES ' . implode(', ', array_fill(0, count($rows), '(?, ?' . str_repeat(', ?', count($cols)) . ')')) . ' ON DUPLICATE KEY UPDATE '
            . implode(', ', array_map(fn (string $c): string => "`{$c}` = VALUES(`{$c}`)", $cols)), array_merge(...array_map(fn (int $city, array $r): array => [$hour, $city, ...array_map(fn (string $c): int|string => $r[$c] ?? 0, $cols)], array_keys($rows), $rows)));
    }
}

/** The parts of an hour, in order. Each is a few reads by index; the numbers are of the hour, and how things stand is as it is when they are counted, a few minutes after it. */
const MCC_EYE_PARTS = ['clear', 'moves', 'deeds', 'people', 'beds', 'state', 'sum'];

/** One part of the hour $hour (which has ended). */
function eye_part(int $hour, string $part): void
{
    global $db;
    [$from, $until] = [$hour * 3600, ($hour + 1) * 3600];
    $rows = [];
    $put = function (string $col, array $list, string $n = 'n') use (&$rows): void {
        foreach ($list as $r) {
            $rows[(int)$r['city']][$col] = ($rows[(int)$r['city']][$col] ?? 0) + (int)$r[$n];
        }
    };
    if ($part === 'clear') {
        $old = $hour - MCC_EYE_KEEP * 24;
        $db->exec('DELETE FROM `v4_eye_city` WHERE `hour` < ? ORDER BY `hour` LIMIT 500', [$old]);
        $db->exec('DELETE FROM `v4_eye_route` WHERE `hour` < ? ORDER BY `hour` LIMIT 2000', [$old]);
        $db->exec('DELETE FROM `v4_eye_hour` WHERE `hour` < ?', [$old]);
        $db->exec('DELETE FROM `v4_eye_city` WHERE `hour` = ?', [$hour]);
        $db->exec('DELETE FROM `v4_eye_route` WHERE `hour` = ?', [$hour]);
    } elseif ($part === 'moves') {
        // residents only: with a handful of players about, a line on the map would be one of them
        $ways = $db->all('SELECT `t`.`origin` AS `a`, `t`.`city`, COUNT(*) AS `n` FROM `v4_travellers` AS `t` FORCE INDEX (`landed`) INNER JOIN `users` AS `u` ON `u`.`userid` = `t`.`userid`
            WHERE `t`.`landed` >= ? AND `t`.`landed` < ? AND `u`.`user_level` = 0 AND `t`.`origin` > 0 AND `t`.`city` > 0 AND `t`.`origin` <> `t`.`city` GROUP BY `t`.`origin`, `t`.`city`', [$from, $until]);
        if ($ways) {
            $db->run('INSERT INTO `v4_eye_route` (`hour`, `a`, `b`, `n`) VALUES ' . implode(', ', array_fill(0, count($ways), '(?, ?, ?, ?)')), array_merge(...array_map(fn (array $w): array => [$hour, (int)$w['a'], (int)$w['city'], (int)$w['n']], $ways)));
        }
        $put('arrived', $ways);
        $put('fights', $db->all("SELECT `city`, COUNT(*) AS `n` FROM `v4_resident_news` FORCE INDEX (`at`) WHERE `at` >= ? AND `at` < ? AND `kind` = 'fight' GROUP BY `city`", [$from, $until]));
    } elseif ($part === 'deeds') {
        $put('moved', $db->all('SELECT `city`, SUM(`money`) AS `n` FROM `v4_big_flows` FORCE INDEX (`at`) WHERE `at` >= ? AND `at` < ? GROUP BY `city`', [$from, $until]));
        $firms = $db->all("SELECT `city`, SUM(`kind` = 'opened') AS `o`, SUM(`kind` IN ('closed', 'bankrupt')) AS `c` FROM `v4_power_log` FORCE INDEX (`by_field`) WHERE `field` = 'firm' AND `at` >= ? AND `at` < ? GROUP BY `city`", [$from, $until]);
        $put('opened', $firms, 'o');
        $put('closed', $firms, 'c');
        // of a war that ended in this hour as well; and residents only, once more: a blow from a player, or at one, would say where they were
        $put('hits', $db->all("SELECT `h`.`city`, COUNT(*) AS `n` FROM `v4_wars` AS `w` INNER JOIN `v4_war_hits` AS `h` ON `h`.`war` = `w`.`id` AND `h`.`at` >= ? AND `h`.`at` < ? INNER JOIN `users` AS `x` ON `x`.`userid` = `h`.`winner` AND `x`.`user_level` = 0
            INNER JOIN `users` AS `y` ON `y`.`userid` = `h`.`loser` AND `y`.`user_level` = 0 WHERE `w`.`state` = 'on' OR `w`.`ended` >= ? GROUP BY `h`.`city`", [$from, $until, $from]));
    } elseif ($part === 'people') {
        // in the key alone, whoever they are. The fighters of the Battle Tent are nobody's residents
        $tent = array_column($db->all('SELECT `u`.`location`, COUNT(*) AS `n` FROM `challengebots` AS `b` INNER JOIN `users` AS `u` ON `u`.`userid` = `b`.`cb_npcid` WHERE `u`.`user_level` = 0 GROUP BY `u`.`location`'), 'n', 'location');
        foreach ($db->all('SELECT `location` AS `city`, SUM(`user_level` = 0) AS `r`, SUM(`user_level` > 0' . cast_not_sql('`userid`') . ') AS `p` FROM `users` FORCE INDEX (`v8_town`) WHERE `location` > 0 GROUP BY `location`') as $r) {
            $rows[(int)$r['city']] = ['folk' => max(0, (int)$r['r'] - (int)($tent[(int)$r['city']] ?? 0)), 'players' => (int)$r['p']];
        }
    } elseif ($part === 'beds') {
        foreach (['ward' => 'hospital', 'cells' => 'jail'] as $col => $what) {
            $put($col, $db->all("SELECT `location` AS `city`, COUNT(*) AS `n` FROM `users` FORCE INDEX (`idx_{$what}`) WHERE `{$what}` > 0 AND `user_level` = 0 AND `location` > 0 GROUP BY `location`"));
        }
    } elseif ($part === 'state') {
        $sick = array_column($db->all("SELECT `id` FROM `v4_strings` WHERE `kind` = 'sick' AND `ended` = 0"), 'id');
        if ($sick) {
            $put('sick', $db->all('SELECT `city`, COUNT(*) AS `n` FROM `v4_string_sick` WHERE `string` IN (' . implode(', ', array_map(intval(...), $sick)) . ') AND `state` IN (0, 1) GROUP BY `city`'));
        }
        $put('wars', $db->all('SELECT `x`.`city`, COUNT(DISTINCT `w`.`warID`) AS `n` FROM `gangwars` AS `w` INNER JOIN `v4_resident_gangs` AS `x` ON `x`.`gang` IN (`w`.`warDECLARER`, `w`.`warDECLARED`) GROUP BY `x`.`city`'));
        $mood = big_pulses(true);
        foreach (hall_state(true) as $city => $c) {
            $rows[$city] = ($rows[$city] ?? []) + ['mood' => (int)($mood[$city]['mood'] ?? 0), 'don' => $c['don'], 'runs' => text_cut(text_from_html($c['runs']), 80), 'party' => $c['runs'] === '' ? '' : (string)($c['term']['party'] ?? ''), 'gang' => 0, 'gang_name' => '', 'holds' => 0];
        }
        // whoever holds a city, and where nobody does the biggest gang at home there
        foreach ($db->all('SELECT `x`.`city`, `x`.`gang`, `x`.`members`, `g`.`gangNAME` FROM `v4_resident_gangs` AS `x` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang` ORDER BY `x`.`members`, `x`.`gang` DESC') as $g) {
            if (isset($rows[(int)$g['city']]['holds'])) {
                $rows[(int)$g['city']] = ['gang' => (int)$g['gang'], 'gang_name' => gang_plain($g['gangNAME'])] + $rows[(int)$g['city']];
            }
        }
        foreach (turf_standings() as $city => $t) {
            if ($t['holder'] !== null && isset($rows[$city])) {
                $rows[$city] = ['gang' => $t['holder']['gang'], 'gang_name' => gang_plain($t['holder']['name']), 'holds' => 1] + $rows[$city];
            }
        }
    }
    eye_put($hour, $rows);
    if ($part === 'sum') {
        $all = $db->row('SELECT COALESCE(SUM(`folk`), 0) AS `folk`, COALESCE(SUM(`fights`), 0) AS `fights`, COALESCE(SUM(`moved`), 0) AS `moved`, COALESCE(SUM(`arrived`), 0) AS `arrived`, COALESCE(SUM(`ward`), 0) AS `ward`, COALESCE(SUM(`sick`), 0) AS `sick`
            FROM `v4_eye_city` WHERE `hour` = ?', [$hour]);
        $gov = hall_government();
        $feed = eye_odd($hour);
        $db->run('REPLACE INTO `v4_eye_hour` (`hour`, `at`, `folk`, `fights`, `moved`, `arrived`, `ward`, `sick`, `head`, `feed`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [$hour, time(), (int)$all['folk'], (int)$all['fights'], (int)$all['moved'], (int)$all['arrived'], (int)$all['ward'], (int)$all['sick'],
            $gov['state'] === 'sits' ? text_cut(text_from_html((string)$gov['head_name']), 80) : '', (string)json_encode($feed, JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR)]);
        $db->exec("UPDATE `settings` SET `conf_value` = `conf_value` + 1 WHERE `conf_name` = 'engine_eye_rev'");      // every open map hears of it by way of live.php (data-live-key)
    }
}

/** Whether there is an hour to count: the last one that has ended, or the one that was begun. $m['eye'] is [hour, the next part]. */
function eye_due(array $m, ?int $now = null): bool
{
    [$of, $part] = $m['eye'] ?? [0, 0];
    return $part > 0 || $of < intdiv($now ?? time(), 3600) - 1;
}

/** The house step. An hour that was begun late is finished under its own name; hours nobody counted because the city stood still are not made up. */
function eye_count(array &$m): void
{
    $began = hrtime(true);
    do {
        [$of, $part] = $m['eye'] ?? [0, 0];
        $of = $part === 0 ? intdiv(time(), 3600) - 1 : $of;
        eye_part($of, MCC_EYE_PARTS[$part]);
        $m['eye'] = [$of, ($part + 1) % count(MCC_EYE_PARTS)];
    } while ($m['eye'][1] > 0 && (hrtime(true) - $began) / 1e6 < MCC_EYE_MS);
}
resident_house_step('eye', MCC_EYE_EVERY, 'eye_count', eye_due(...));

/* ---- what is read ---- */

/** The first and the last hour there is, and the one nearest before $hour ($hour 0: the last): [first, last, at]. All 0 when nothing has been counted. $staff: all there are, or as many days as everybody may see. */
function eye_hours(int $hour, bool $staff): array
{
    global $db;
    $r = $db->row('SELECT MIN(`hour`) AS `a`, MAX(`hour`) AS `b` FROM `v4_eye_hour`');
    if ($r === null || $r['b'] === null) {
        return [0, 0, 0];
    }
    $last = (int)$r['b'];
    $first = $staff ? (int)$r['a'] : (int)$db->value('SELECT MIN(`hour`) FROM `v4_eye_hour` WHERE `hour` >= ?', [$last - MCC_EYE_SEEN * 24], $last);      // one that was counted
    $at = $hour <= 0 || $hour >= $last ? $last : (int)$db->value('SELECT MAX(`hour`) FROM `v4_eye_hour` WHERE `hour` <= ?', [max($first, $hour)], $first);
    return [$first, $last, max($first, $at)];
}

/**
 * The world in one finished hour: ['hour', 'until' => when it ended, 'all' => sums, 'head' => who led the government, 'cities' => [city => columns], 'ways' => [[a, b, n], ...], 'feed' => [...]].
 * Null when there is no such hour. $staff false takes out what is not everybody's business.
 */
function eye_at(int $hour, bool $staff): ?array
{
    return eye_ats([$hour], $staff)[$hour] ?? null;
}

/** Several of them at once, hour => world: three queries however many. */
function eye_ats(array $hours, bool $staff): array
{
    global $db;
    $in = implode(', ', array_map(intval(...), $hours));
    $out = [];
    foreach ($db->all("SELECT * FROM `v4_eye_hour` WHERE `hour` IN ({$in})") as $h) {
        $all = array_map(intval(...), array_intersect_key($h, array_flip(['folk', 'fights', 'moved', 'arrived', 'ward', 'sick'])));
        if (!$staff) {
            unset($all['sick']);
        }
        $feed = json_decode($h['feed'], true);
        $feed = array_values(array_filter(is_array($feed) ? $feed : [], fn (array $f): bool => $staff || $f['open']));
        $out[(int)$h['hour']] = ['hour' => (int)$h['hour'], 'until' => ((int)$h['hour'] + 1) * 3600, 'all' => $all, 'head' => $h['head'], 'cities' => [], 'ways' => [], 'feed' => array_slice($feed, 0, MCC_EYE_FEED)];
    }
    if (!$out) {
        return [];
    }
    foreach ($db->all("SELECT * FROM `v4_eye_city` WHERE `hour` IN ({$in}) ORDER BY `hour`, `city`") as $r) {
        $c = [];
        foreach ([...MCC_EYE_COLS, 'don', 'gang', 'holds', 'odd'] as $k) {
            $c[$k] = (int)$r[$k];
        }
        $c += ['runs' => $r['runs'], 'party' => $r['party'], 'gang_name' => $r['gang_name']];
        if (isset($out[(int)$r['hour']])) {
            $out[(int)$r['hour']]['cities'][(int)$r['city']] = $staff ? $c : array_diff_key($c, array_flip(MCC_EYE_KEPT));
        }
    }
    foreach ($db->all("SELECT `hour`, `a`, `b`, `n` FROM `v4_eye_route` WHERE `hour` IN ({$in}) ORDER BY `n` DESC, `a`, `b`") as $w) {
        if (isset($out[(int)$w['hour']])) {
            $out[(int)$w['hour']]['ways'][] = [(int)$w['a'], (int)$w['b'], (int)$w['n']];
        }
    }
    return $out;
}

/** One sum over all the hours there are, for the curve under the slider: [[hour, n], ...], oldest first and at most $most of them. */
function eye_line(string $col, int $first, int $most = 200): array
{
    global $db;
    if (!in_array($col, ['folk', 'fights', 'moved', 'arrived', 'ward'], true)) {
        return [];
    }
    $rows = $db->all("SELECT `hour`, `{$col}` AS `n` FROM `v4_eye_hour` WHERE `hour` >= ? ORDER BY `hour`", [$first]);
    $each = max(1, (int)ceil(count($rows) / $most));
    return array_values(array_map(fn (array $r): array => [(int)$r['hour'], (int)$r['n']], array_filter($rows, fn (int $i): bool => (count($rows) - 1 - $i) % $each === 0, ARRAY_FILTER_USE_KEY)));
}

/** Anything of ours as JSON a page can carry inside it: the game's text is Windows-1252. */
function eye_json(array $data): string
{
    array_walk_recursive($data, function (mixed &$v): void {
        if (is_string($v) && preg_match('//u', $v) !== 1) {
            $v = mb_convert_encoding($v, 'UTF-8', 'Windows-1252');
        }
    });
    return json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR);
}

/** The answer to a script: JSON, and packed where the browser takes it, for it is a hundred thousand letters of map and the host packs nothing by itself. It ends the page. */
function eye_answer(array $data): never
{
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    $out = eye_json($data);
    if (!ini_get('zlib.output_compression') && function_exists('gzencode') && str_contains((string)($_SERVER['HTTP_ACCEPT_ENCODING'] ?? ''), 'gzip')) {
        header('Content-Encoding: gzip');
        header('Vary: Accept-Encoding');
        $out = (string)gzencode($out, 6);
    }
    exit($out);
}

/* ---- the way in ---- */

$GLOBALS['mcc_god_doors']['eye'] = ['name' => 'The Eye', 'line' => 'Every city on one map, this minute or any hour of the last two months.', 'page' => 'staff_eye.php', 'icon' => 'eye', 'now' => function (): string {
    [, , $at] = eye_hours(0, true);
    $feed = $at > 0 ? eye_at($at, true)['feed'] ?? [] : [];
    return $feed ? mb_convert_encoding((string)$feed[0]['say'], 'Windows-1252', 'UTF-8') : 'Nothing out of the ordinary, which is suspicious.';
}];
