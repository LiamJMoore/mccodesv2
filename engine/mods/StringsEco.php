<?php
declare(strict_types=1);

/**
 * LMCodes: who has the money, once an hour (v4_string_eco), and how the city stands at one moment (string_picture()), for staff_strings.php (Strings.php).
 *
 * The hour is counted in parts, a few at each step: the residents by number, a stretch at a time, then the players, the companies and the gangs. A line for each city and one, city 0, for all of
 * them, which is written last: an hour without it is not finished and is not shown. It only reads everything but its own table.
 */
const MCC_ECO_EVERY = 120;                 // seconds between two parts
const MCC_ECO_MS = 8.0;                    // parts are done one after another for this long
const MCC_ECO_PARTS = 10;                  // stretches the residents are counted in
const MCC_ECO_KEEP = 60;                   // days a line is kept
const MCC_ECO_COLS = ['folk', 'res_money', 'saved', 'gang', 'ill', 'jail', 'players', 'ply_money', 'firms', 'staff', 'wages', 'tills', 'ply_tills', 'gangs', 'vaults', 'ply_vaults'];

/** Put lines with a `city` into an hour. $add: on top of what is there. */
function string_eco_put(int $hour, array $rows, bool $add = false): void
{
    global $db;
    foreach ($rows as $r) {
        $cols = array_keys($r);
        $db->run('INSERT INTO `v4_string_eco` (`hour`, `' . implode('`, `', $cols) . '`) VALUES (?' . str_repeat(', ?', count($cols)) . ') ON DUPLICATE KEY UPDATE '
            . implode(', ', array_map(fn (string $c): string => "`{$c}` = " . ($add ? "`{$c}` + " : '') . "VALUES(`{$c}`)", array_diff($cols, ['city']))), [$hour, ...array_map(intval(...), array_values($r))]);
    }
}

/** One part of an hour. $part from 0. Whether that was the last of it. */
function string_eco_part(int $hour, int $part): bool
{
    global $db;
    if ($part === 0) {
        $db->exec('DELETE FROM `v4_string_eco` WHERE `hour` = ? OR `hour` < ?', [$hour, $hour - MCC_ECO_KEEP * 24]);
    }
    if ($part < MCC_ECO_PARTS) {
        $ends = $db->row('SELECT MIN(`userid`) AS `a`, MAX(`userid`) AS `b` FROM `v4_residents`');
        $wide = intdiv((int)$ends['b'] - (int)$ends['a'], MCC_ECO_PARTS) + 1;
        $from = (int)$ends['a'] + $part * $wide;
        string_eco_put($hour, $db->all('SELECT `r`.`home` AS `city`, COUNT(*) AS `folk`, COALESCE(SUM(' . MCC_POWER_MONEY . '), 0) AS `res_money`, COALESCE(SUM(`m`.`saved`), 0) AS `saved`, SUM(`u`.`gang` > 0) AS `gang`, SUM(`u`.`hospital` > 0) AS `ill`, SUM(`u`.`jail` > 0) AS `jail`
            FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` LEFT JOIN `v4_resident_means` AS `m` ON `m`.`userid` = `r`.`userid` WHERE `r`.`userid` BETWEEN ? AND ? AND `r`.`state` = 1 GROUP BY `r`.`home`', [$from, $from + $wide - 1]), true);
        return false;
    }
    if ($part === MCC_ECO_PARTS) {
        string_eco_put($hour, $db->all('SELECT `f`.`city`, SUM(`f`.`npc`) AS `firms`, SUM(IF(`f`.`npc` = 1, COALESCE(`s`.`n`, 0), 0)) AS `staff`, SUM(IF(`f`.`npc` = 1, COALESCE(`s`.`wages`, 0), 0)) AS `wages`, SUM(IF(`f`.`npc` = 1, `f`.`till`, 0)) AS `tills`, SUM(IF(`f`.`npc` = 0, `f`.`till`, 0)) AS `ply_tills`
            FROM `v4_firms` AS `f` LEFT JOIN (SELECT `firm`, COUNT(*) AS `n`, SUM(`wage`) AS `wages` FROM (SELECT `firm`, `wage` FROM `v4_firm_staff` UNION ALL SELECT `firm`, `wage` FROM `v4_resident_hands`) AS `w` GROUP BY `firm`) AS `s` ON `s`.`firm` = `f`.`id` WHERE `f`.`state` <> \'closed\' GROUP BY `f`.`city`'));
        string_eco_put($hour, $db->all('SELECT `x`.`city`, COUNT(*) AS `gangs`, SUM(`g`.`gangMONEY` + `x`.`kitty`) AS `vaults` FROM `v4_resident_gangs` AS `x` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang` GROUP BY `x`.`city`'));
        return false;
    }
    if ($part === MCC_ECO_PARTS + 1) {
        string_eco_put($hour, $db->all('SELECT `u`.`location` AS `city`, COUNT(*) AS `players`, COALESCE(SUM(' . MCC_POWER_MONEY . '), 0) AS `ply_money` FROM `users` AS `u` WHERE `u`.`user_level` > 0' . cast_not_sql() . ' GROUP BY `u`.`location`'));
        return false;
    }
    $all = $db->row('SELECT ' . implode(', ', array_map(fn (string $c): string => "COALESCE(SUM(`{$c}`), 0) AS `{$c}`", MCC_ECO_COLS)) . ' FROM `v4_string_eco` WHERE `hour` = ? AND `city` > 0', [$hour]);
    $all['ply_vaults'] = (int)$db->value('SELECT COALESCE(SUM(`g`.`gangMONEY`), 0) FROM `gangs` AS `g` WHERE NOT EXISTS (SELECT 1 FROM `v4_resident_gangs` AS `x` WHERE `x`.`gang` = `g`.`gangID`)', [], 0);
    // all they own, as they last counted it themselves: what they carry is the small part of it
    $all['ten'] = (int)$db->value('SELECT COALESCE(SUM(`worth`), 0) FROM (SELECT `m`.`worth` FROM `v4_resident_means` AS `m` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `m`.`userid` WHERE `r`.`state` = 1 ORDER BY `m`.`worth` DESC LIMIT 10) AS `t`', [], 0);
    string_eco_put($hour, [['city' => 0] + $all]);
    return true;
}
resident_house_step('stringeco', MCC_ECO_EVERY, function (array &$m): void {
    $began = hrtime(true);
    do {
        [$of, $part] = $m['string_eco'] ?? [0, 0];
        $of = $part === 0 ? intdiv(time(), 3600) : $of;  // a new hour. One that was begun late is finished under its own name first
        $done = string_eco_part($of, $part);
        $m['string_eco'] = $done ? [$of, 0] : [$of, $part + 1];
    } while (!$done && (hrtime(true) - $began) / 1e6 < MCC_ECO_MS);
}, fn (array $m): bool => ($m['string_eco'][1] ?? 0) > 0 || ($m['string_eco'][0] ?? 0) < intdiv(time(), 3600));      // once the hour is counted it is nobody's turn

/** The last hour that is finished, city by city, 0 being all of them; and the finished one about $back hours before it. [hour, rows] or [0, []]. */
function string_eco_at(int $back = 0): array
{
    global $db;
    $hour = (int)$db->value('SELECT MAX(`hour`) FROM `v4_string_eco` WHERE `city` = 0', [], 0);
    if ($back > 0 && $hour > 0) {
        $hour = (int)$db->value('SELECT MAX(`hour`) FROM `v4_string_eco` WHERE `city` = 0 AND `hour` <= ?', [$hour - $back], 0) ?: (int)$db->value('SELECT MIN(`hour`) FROM `v4_string_eco` WHERE `city` = 0', [], 0);
    }
    return [$hour, $hour === 0 ? [] : array_map(fn (array $r): array => array_map(intval(...), $r), array_column($db->all('SELECT * FROM `v4_string_eco` WHERE `hour` = ?', [$hour]), null, 'city'))];
}

/** One column over the last $days, oldest first: [[time, n], ...], at most 120 points. $city 0: all of them. */
function string_eco_line(string $col, int $days = 14, int $city = 0): array
{
    global $db;
    if (!in_array($col, [...MCC_ECO_COLS, 'ten'], true)) {
        return [];
    }
    $rows = $db->all("SELECT `hour`, `{$col}` AS `n` FROM `v4_string_eco` WHERE `city` = ? AND `hour` > ? ORDER BY `hour`", [$city, intdiv(time(), 3600) - $days * 24]);
    $each = max(1, (int)ceil(count($rows) / 120));
    return array_values(array_map(fn (array $r): array => [3600 * (int)$r['hour'], (int)$r['n']], array_filter($rows, fn (int $i): bool => (count($rows) - 1 - $i) % $each === 0, ARRAY_FILTER_USE_KEY)));
}

/* ---- how it all stands ---- */

/** The city as it is now: who governs, the cities, the gangs, the companies, who counts and who is rich. About ten queries; names and numbers only, so that it can be kept. */
function string_picture(): array
{
    global $db;
    $gov = hall_government();
    $homes = string_homes();
    $mood = big_pulses(true);
    $cities = [];
    foreach (hall_state() as $id => $c) {
        $cities[$id] = ['name' => $c['name'], 'folk' => $homes[$id] ?? 0, 'don' => $c['don'], 'runs' => $c['runs'], 'player' => $c['don'] > 0 && !resident_named($c['don_name']), 'party' => (string)($c['term']['party'] ?? '') === '' ? '' : hall_party((string)$c['term']['party'])['name'],
            'policy' => hall_policy($c['policy'])['name'], 'tax' => $c['tax'], 'fund' => $c['fund'], 'trade' => $mood[$id]['state'] ?? 'even'];
    }
    $gangs = [];
    foreach ($db->all('SELECT `x`.`gang`, `g`.`gangNAME`, `x`.`members`, `x`.`city`, `g`.`gangRESPECT`, `g`.`gangMONEY` + `x`.`kitty` AS `money`, `g`.`gangPRESIDENT`, `u`.`username` FROM `v4_resident_gangs` AS `x` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang` LEFT JOIN `users` AS `u` ON `u`.`userid` = `g`.`gangPRESIDENT` ORDER BY `x`.`members` DESC, `x`.`gang` LIMIT 60') as $g) {
        $gangs[(int)$g['gang']] = ['name' => resident_plain(gang_plain($g['gangNAME'])), 'members' => (int)$g['members'], 'respect' => (int)$g['gangRESPECT'], 'money' => (int)$g['money'], 'city' => (int)$g['city'], 'boss' => (int)$g['gangPRESIDENT'], 'boss_name' => (string)$g['username']];
    }
    $sum = $db->row('SELECT COUNT(*) AS `folk`, COALESCE(SUM(' . MCC_POWER_MONEY . '), 0) AS `money`, COALESCE(SUM(`u`.`hospital` > 0), 0) AS `ill`, COALESCE(SUM(`u`.`jail` > 0), 0) AS `jail`, COALESCE(SUM(`u`.`gang` > 0), 0) AS `gang`, (SELECT COUNT(*) FROM `v4_firms` WHERE `npc` = 1 AND `state` = \'open\') AS `firms`, (SELECT COALESCE(SUM(`till`), 0) FROM `v4_firms` WHERE `npc` = 1 AND `state` = \'open\') AS `tills` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`state` = 1');
    return ['at' => time(), 'gov' => ['state' => $gov['state'], 'head' => $gov['head_name'], 'parties' => array_values($gov['coalition'])], 'cities' => $cities, 'gangs' => $gangs,
        'people' => array_map(fn (array $p): array => ['id' => $p['userid'], 'name' => $p['name'], 'clout' => $p['clout']], power_people(10)),
        'rich' => array_map(fn (int $id, array $r): array => ['id' => $id] + $r, array_keys($r = power_rich(10)), $r),
        'sums' => array_map(intval(...), $sum) + ['gangs' => count($gangs), 'wars' => resident_wars()]];
}

/**
 * What is different between two pictures, in plain sentences, [[what about, sentence], ...]: first the city a string was about ($city), with how many live there whether that
 * has changed or not, and its gangs ($gangs), then the government, who counts, the money and the gangs, and the other cities last.
 */
function string_moves(array $was, array $now, int $city = 0, array $gangs = []): array
{
    $own = $out = $other = [];
    $dollars = fn (int $n): string => money_formatter(abs($n));
    if ([$was['gov']['state'], $was['gov']['head']] !== [$now['gov']['state'], $now['gov']['head']]) {
        $say = fn (array $g): string => $g['state'] === 'sits' ? $g['head'] . ' with ' . implode(', ', $g['parties']) : 'nobody';
        $out[] = ['hall', 'The government was ' . $say($was['gov']) . ' and is ' . $say($now['gov']) . '.'];
    } elseif ($was['gov']['parties'] !== $now['gov']['parties']) {
        $out[] = ['hall', $now['gov']['head'] . ' governs with other friends: ' . implode(', ', $now['gov']['parties']) . '.'];
    }
    foreach ($now['cities'] as $id => $c) {
        $w = $was['cities'][$id] ?? null;
        if ($w === null) {
            continue;
        }
        $list = [];
        $by = abs($c['folk'] - $w['folk']);
        if ($id === $city && $by === 0) {
            $list[] = ['city', "As many residents live in {$c['name']} as before: " . number_format($c['folk']) . '.'];
        } elseif ($id === $city || $by >= max(3, intdiv($w['folk'], 20))) {
            $list[] = ['city', number_format($by) . ($c['folk'] > $w['folk'] ? ' more' : ' fewer') . ($by === 1 ? ' resident lives' : ' residents live') . " in {$c['name']}: " . number_format($c['folk']) . '.'];
        }
        $w['runs'] !== $c['runs'] && $list[] = ['hall', "{$c['name']} was run by " . ($w['runs'] ?: 'a caretaker') . ' and is run by ' . ($c['runs'] ?: 'a caretaker') . '.'];
        $w['trade'] !== $c['trade'] && $list[] = ['city', "Trade in {$c['name']} was " . MCC_STRING_TIMES[$w['trade']] . ' and is ' . MCC_STRING_TIMES[$c['trade']] . '.'];
        if ($id === $city) {
            $own = $list;
        } else {
            array_push($other, ...$list);
        }
    }
    foreach (['people' => ' counts for more than anybody', 'rich' => ' has more money than any other resident'] as $k => $say) {
        if (($was[$k][0]['id'] ?? 0) !== ($now[$k][0]['id'] ?? 0) && isset($now[$k][0])) {
            $out[] = ['who', $now[$k][0]['name'] . $say . '. It was ' . ($was[$k][0]['name'] ?? 'nobody') . '.'];
        }
    }
    [$a, $b] = [$was['sums'], $now['sums']];
    $a['money'] !== $b['money'] && $out[] = ['money', 'Residents have ' . $dollars($b['money'] - $a['money']) . ($b['money'] > $a['money'] ? ' more' : ' less') . ' on them and in the bank than they had: ' . money_formatter($b['money']) . '.'];
    $a['tills'] !== $b['tills'] && $out[] = ['money', 'Their companies have ' . $dollars($b['tills'] - $a['tills']) . ($b['tills'] > $a['tills'] ? ' more' : ' less') . ' in the till.'];
    $a['firms'] !== $b['firms'] && $out[] = ['money', number_format(abs($b['firms'] - $a['firms'])) . ($b['firms'] > $a['firms'] ? ' more' : ' fewer') . ' of their companies are open.'];
    abs($b['ill'] - $a['ill']) >= 5 && $out[] = ['who', number_format($b['ill']) . ' residents are in hospital. It was ' . number_format($a['ill']) . '.'];
    $clubs = [];
    foreach ($was['gangs'] as $id => $g) {
        $n = $now['gangs'][$id] ?? null;
        if ($n === null) {
            $clubs[$id] = ['gang', "{$g['name']} are no more. They had " . number_format($g['members']) . ' people.'];
        } elseif ($n['boss'] !== $g['boss']) {
            $clubs[$id] = ['gang', "{$n['boss_name']} has {$g['name']}, which was " . ($g['boss_name'] ?: 'nobody') . '\'s.'];
        } elseif (abs($n['members'] - $g['members']) >= 3) {
            $clubs[$id] = ['gang', "{$g['name']} went from " . number_format($g['members']) . ' to ' . number_format($n['members']) . ' people.'];
        } elseif (abs($n['respect'] - $g['respect']) >= max(20, intdiv($g['respect'], 5))) {
            $clubs[$id] = ['gang', "{$g['name']} " . ($n['respect'] > $g['respect'] ? 'gained ' : 'lost ') . number_format(abs($n['respect'] - $g['respect'])) . ' respect.'];
        }
    }
    foreach (array_diff_key($now['gangs'], $was['gangs']) as $id => $g) {
        $clubs[$id] = ['gang', "{$g['name']} are new, with " . number_format($g['members']) . ' people.'];
    }
    $mine = array_flip($gangs);
    return [...$own, ...array_values(array_intersect_key($clubs, $mine)), ...$out, ...array_values(array_diff_key($clubs, $mine)), ...$other];
}
const MCC_STRING_TIMES = ['boom' => 'booming', 'even' => 'ordinary', 'slump' => 'on its knees'];

/** What a string of each kind has written down in the record: its own story, which comes before whatever else happened in the city meanwhile. */
const MCC_STRING_OWN = ['vote' => ['snap', 'elected', 'government', 'fell'], 'flood' => ['flood', 'gate'], 'sick' => ['sick'], 'war' => ['war', 'won'], 'gang' => ['taken', 'heir', 'vote'], 'hall' => ['fell', 'government', 'broke'], 'scandal' => ['scandal', 'fell'], 'robbery' => ['robbery'], 'crack' => ['crackdown']];

/** The lines in the city's record from after $from until $until, $n of them, oldest first: [['at', 'field', 'line', 'weight', 'city'], ...]. Those a string of this $kind writes come first, and then the weightiest. */
function string_lines(int $from, int $until, int $n = 30, string $kind = ''): array
{
    global $db;
    $own = isset(MCC_STRING_OWN[$kind]) ? "`kind` IN ('" . implode("', '", MCC_STRING_OWN[$kind]) . "') DESC, " : '';
    $rows = $db->all("SELECT `id`, `at`, `field`, `kind`, `weight`, `city`, `line` FROM `v4_power_log` WHERE `id` > ? AND `at` <= ? ORDER BY {$own}`weight` DESC, `id` DESC LIMIT " . max(1, min(60, $n)), [$from, $until]);
    usort($rows, fn (array $a, array $b): int => (int)$a['id'] <=> (int)$b['id']);
    return array_map(fn (array $r): array => ['at' => (int)$r['at'], 'field' => $r['field'], 'kind' => $r['kind'], 'weight' => (int)$r['weight'], 'city' => (int)$r['city'], 'line' => (string)$r['line']], $rows);
}
