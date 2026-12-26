<?php
declare(strict_types=1);

/**
 * LMCodes: what staff_strings.php shows and asks (Strings.php). Everything here only reads, and gives plain text, numbers and times: the page escapes and formats them.
 *
 *   strings_eco()            the tiles, what came and went this week, and every city                 7 queries
 *   string_eco_line($col)    one column over the days, for a line                                    1
 *   strings_menu()           every kind: what it does, whether it can be pulled, and at what         8
 *   string_plan($kind, $a)   the second look, before a heavy one (Strings.php)
 *   strings_live()           what is on, with how it stands and what the button that ends it says    1, and 1 or 2 for each
 *   string_wars_theirs()     the wars that can be called off (Strings.php)                           1
 *   strings_past()           what is over                                                            1
 *   string_story($id)        one of them: before, now, what moved, and the lines                     2, and 12 while it is on
 */
const MCC_STRING_STATES = ['Packing', 'Let in', 'In by the back way', 'On the embankment', 'Hurt or in a cell', 'Home again', 'Stayed', 'Never got in anywhere'];
const MCC_STRING_PHASES = [
    'spread' => 'Going round', 'fading' => 'Nobody new has it', 'cured' => 'The cure is out', 'rising' => 'The water is rising', 'high' => 'High water', 'falling' => 'The water is going down', 'home' => 'Going home, or not',
    'polls' => 'People are voting', 'talks' => 'The Dons are choosing a government', 'plan' => 'They are planning it', 'watch' => 'Watching what they do', 'on' => 'On', 'over' => 'Over',
];

/** ['at' => when it was counted, or 0 before the first hour, 'tiles' => [[name, n, 'money'|'n', a day ago or null], ...], 'flows' => [kind => [how often, money]], 'cities' => [...]]. */
function strings_eco(): array
{
    [$hour, $now] = string_eco_at();
    [$before, $was] = string_eco_at(24);
    $was = $before === $hour ? [] : $was;
    $t = $now[0] ?? null;
    $tiles = [];
    foreach (['res_money' => ['Residents have', 'money'], 'ply_money' => ['Players have', 'money'], 'tills' => ['In the tills of residents\' companies', 'money'], 'ply_tills' => ['In the tills of players\' companies', 'money'], 'vaults' => ['In residents\' gangs', 'money'],
        'ply_vaults' => ['In players\' gangs', 'money'], 'saved' => ['Put by, out of anybody\'s reach', 'money'], 'ten' => ['The ten richest residents own', 'money'], 'wages' => ['Residents\' companies pay a day', 'money'], 'folk' => ['Residents', 'n'], 'gang' => ['Of them in a gang', 'n'],
        'staff' => ['At work for a resident', 'n'], 'ill' => ['In hospital', 'n'], 'jail' => ['In a cell', 'n']] as $k => [$name, $as]) {
        $t !== null && $tiles[$k] = [$name, $t[$k], $as, $was[0][$k] ?? null];
    }
    $mood = big_pulses();
    $cities = [];
    foreach (hall_state() as $id => $c) {
        $e = $now[$id] ?? array_fill_keys(MCC_ECO_COLS, 0);
        $party = (string)($c['term']['party'] ?? '');
        $cities[$id] = ['name' => $c['name'], 'level' => $c['min_level'], 'runs' => $c['runs'], 'don' => $c['don'], 'player' => $c['don'] > 0 && !resident_named($c['don_name']), 'party' => $party === '' ? '' : hall_party($party)['name'], 'colour' => $party === '' ? '' : (string)(hall_party($party)['colour'] ?? ''),
            'policy' => hall_policy($c['policy'])['name'], 'tax' => $c['tax'], 'fund' => $c['fund'], 'trade' => $mood[$id]['state'] ?? 'even', 'mood' => (int)($mood[$id]['mood'] ?? 0)]
            + $e + ['folk_was' => $was[$id]['folk'] ?? null, 'each' => $e['folk'] > 0 ? intdiv($e['res_money'], $e['folk']) : 0];
    }
    return ['at' => $hour * 3600, 'tiles' => $tiles, 'flows' => resident_figures(7), 'cities' => $cities];
}

/**
 * Every string: kind => ['name', 'line', 'heavy', 'fields' => ['city', 'a', ...], 'strengths' => [n => name], 'why' => why none of them can be pulled now, or null], and what each can be pulled at:
 * 'cities', 'gangs' and 'firms' => [id => ['name', 'note', 'not' => [kind => why not]]]. A guide for the form: string_bar() has the last word, and is asked again under the locks.
 */
function strings_menu(): array
{
    global $db;
    $s = resident_settings();
    $still = !$s['ready'] || $s['paused'] ? 'The residents are standing still. Set them going first.' : null;
    $on = array_column(strings_on(true), null, 'slot');
    $last = [];
    foreach ($db->all("SELECT `kind`, IF(`kind` IN ('trade', 'crack'), `city`, 0) AS `c`, MAX(`ended`) AS `at` FROM `v4_strings` WHERE `ended` > 0 AND (`kind` <> 'gang' OR `strength` = 3) GROUP BY `kind`, `c`") as $r) {
        $last[$r['kind']][(int)$r['c']] = (int)$r['at'];
    }
    $shut = big_shut();
    $kinds = [];
    foreach (MCC_STRINGS as $k => [$name, $line, $heavy, $rest, $fields]) {
        $back = $k === 'gang' ? 0 : ($last[$k][0] ?? 0) + $rest * 86400;
        $why = $still ?? match (true) {
            isset($on[$k]) => 'One of those is on already.',
            in_array($k, ['sick', 'flood'], true) && (isset($on['sick']) || isset($on['flood'])) => 'Not while the other is on.',
            isset($last[$k][0]) && $back > time() => 'They have only just got over the last one. Again on ' . date('l j F, H:i', $back) . '.',
            $shut && in_array($k, ['trade', 'robbery', 'crack'], true) => 'Big money is shut at the switchboard.', default => null,
        };
        $kinds[$k] = ['name' => $name, 'line' => $line, 'heavy' => $heavy, 'fields' => $fields, 'strengths' => MCC_STRING_STRENGTHS[$k] ?? [], 'why' => $why];
    }
    $gov = string_government();
    $held = string_player_governs($gov);
    if ($kinds['hall']['why'] === null) {
        $kinds['hall']['why'] = $gov === null ? 'There is no government to bring down.' : ($held ? 'A player has a seat in that government.' : null);
    }
    $kinds['vote']['why'] ??= $held ? 'There is a player in the government, and this could bring it down.' : string_vote_when(1);
    $homes = string_homes();
    $towns = big_towns();
    $covers = array_flip(array_map('intval', array_column($db->all('SELECT DISTINCT `c`.`city` FROM `v4_big_covers` AS `c` INNER JOIN `v4_resident_gangs` AS `x` ON `x`.`gang` = `c`.`gang`'), 'city')));
    $backed = array_flip(array_map('intval', array_column($db->all('SELECT DISTINCT `climber` FROM `v4_king_patrons` WHERE `climber` > 0'), 'climber')));
    $cities = [];
    foreach (hall_state() as $id => $c) {
        $player = $c['don'] > 0 && !resident_named($c['don_name']);
        $n = $homes[$id] ?? 0;
        $rest = fn (string $k): ?string => isset($on["{$k}:{$id}"]) ? 'It is on there already' : (($last[$k][$id] ?? 0) + MCC_STRINGS[$k][3] * 86400 > time() ? 'Too soon after the last one' : null);
        $cities[$id] = ['name' => $c['name'], 'note' => number_format($n) . ' residents, ' . ($c['runs'] === '' ? 'no Don' : 'run by ' . $c['runs'] . ($player && !cast_named($c['don_name']) ? ', a player' : '')), 'not' => array_filter([
            'flood' => $n < 12 ? 'Hardly anybody lives there' : null, 'sick' => $n < 8 ? 'Hardly anybody lives there' : null,
            'scandal' => $c['don'] === 0 ? 'Nobody is Don' : ($player ? (cast_named($c['don_name']) ? 'The Don is one of the Twelve' : 'The Don is a player') : (isset($backed[$c['don']]) ? 'A player stands behind the Don' : null) ?? ($held ? 'It could bring down a government with a player in it' : null)),
            'trade' => $rest('trade') ?? (($towns[$id] ?? 0) < 1 ? 'Residents have no company there' : null), 'crack' => $rest('crack') ?? (!isset($covers[$id]) ? 'No gang of residents takes envelopes there' : null)])];
    }
    $gangs = [];
    foreach ($db->all('SELECT `x`.`gang`, `x`.`city`, `g`.`gangNAME`, `g`.`gangRESPECT`, `g`.`gangPRESIDENT`, `u`.`username`, COUNT(`m`.`userid`) AS `n`, COALESCE(SUM(`m`.`userid` <> `g`.`gangPRESIDENT` AND `m`.`hospital` = 0 AND `m`.`jail` = 0), 0) AS `up`, EXISTS (SELECT 1 FROM `applications` AS `a` INNER JOIN `users` AS `p` ON `p`.`userid` = `a`.`appUSER` AND `p`.`user_level` <> 0 WHERE `a`.`appGANG` = `x`.`gang`) AS `asked`, COALESCE(SUM(`m`.`user_level` <> 0), 0) AS `players`, EXISTS (SELECT 1 FROM `gangwars` AS `w` WHERE `w`.`warDECLARER` = `x`.`gang` OR `w`.`warDECLARED` = `x`.`gang`) AS `war`
        FROM `v4_resident_gangs` AS `x` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang` LEFT JOIN `users` AS `u` ON `u`.`userid` = `g`.`gangPRESIDENT` LEFT JOIN `users` AS `m` ON `m`.`gang` = `x`.`gang` GROUP BY `x`.`gang`, `x`.`city`, `g`.`gangNAME`, `g`.`gangRESPECT`, `g`.`gangPRESIDENT`, `u`.`username` ORDER BY `n` DESC, `x`.`gang`') as $g) {
        $in = (int)$g['players'] > 0 ? 'A player is in it' : null;
        $by = $in ?? ((int)$g['asked'] ? 'A player has asked to join' : (isset($backed[(int)$g['gangPRESIDENT']]) ? 'A player stands behind the president' : null));
        $gangs[(int)$g['gang']] = ['name' => gang_plain($g['gangNAME']), 'note' => number_format((int)$g['n']) . ' people, ' . number_format((int)$g['gangRESPECT']) . ' respect, ' . city_name((int)$g['city']) . ', led by ' . ($g['username'] ?? 'nobody'), 'not' => array_filter([
            'war' => $by ?? ((int)$g['war'] ? 'In a war' : ((int)$g['gangRESPECT'] < MCC_RESIDENT_WAR_FIT ? 'On its last legs' : null)), 'gang' => $by, 'robbery' => $in ?? ((int)$g['n'] < 4 ? 'Too few people' : ((int)$g['up'] < 1 ? 'Nobody is on their feet to lead it' : null))])];
    }
    $firms = [];
    foreach ($db->all("SELECT `f`.`id`, `f`.`name`, `f`.`city`, `f`.`till` FROM `v4_firms` AS `f` WHERE `f`.`npc` = 1 AND `f`.`state` = 'open' AND `f`.`st` NOT LIKE '%\"down\":%' AND NOT EXISTS (SELECT 1 FROM `v4_firm_staff` AS `s` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` WHERE `s`.`firm` = `f`.`id` AND `u`.`user_level` <> 0)
        AND NOT EXISTS (SELECT 1 FROM `v4_big_jobs` AS `j` WHERE `j`.`state` = 'plan' AND `j`.`kind` = 'till' AND `j`.`target` = `f`.`id`) ORDER BY `f`.`till` DESC, `f`.`id` LIMIT 40") as $f) {
        $firms[(int)$f['id']] = ['name' => (string)$f['name'], 'note' => city_name((int)$f['city']) . ', ' . money_formatter((int)$f['till']) . ' in the till', 'not' => []];
    }
    return ['kinds' => $kinds, 'cities' => $cities, 'gangs' => $gangs, 'firms' => $firms];
}

/** One as the page wants it: ['id', 'kind', 'name', 'title', 'phase', 'began', 'ends', 'ended', 'staff', 'stop' => what the button says or '', 'facts' => [[what, n], ...], and for a sickness 'towns', for a flood 'gates']. */
function string_shown(array $s, bool $long = true): array
{
    $o = ['id' => $s['id'], 'kind' => $s['kind'], 'name' => MCC_STRINGS[$s['kind']][0] ?? $s['kind'], 'title' => $s['title'], 'city' => $s['city'], 'phase' => MCC_STRING_PHASES[$s['phase']] ?? $s['phase'], 'began' => $s['began'], 'ends' => $s['ends'], 'ended' => $s['ended'], 'staff' => $s['staff'], 'stop' => string_stop_word($s), 'facts' => []];
    if (!$long) {
        return $o;
    }
    if (!empty($s['st']['took'])) {
        $o['facts'][] = ['Taken', implode(', ', array_slice($s['st']['took'], 0, 6)) . (count($s['st']['took']) > 6 ? ' and ' . (count($s['st']['took']) - 6) . ' more' : '')];
    }
    if ($s['kind'] === 'sick') {
        $towns = $s['ended'] > 0 && isset($s['st']['towns']) ? $s['st']['towns'] : string_sick_towns($s['id']);
        $sum = fn (int $i): int => array_sum(array_column($towns, $i));
        $o['facts'] = [['Have it and do not know', $sum(0)], ['In bed with it', $sum(1)], ['Over it', $sum(2)], ['Most in bed at once', (int)($s['st']['peak'] ?? 0)]];
        foreach ($towns as $c => $n) {
            $o['towns'][(int)$c] = ['name' => city_name((int)$c), 'walk' => $n[0], 'bed' => $n[1], 'over' => $n[2], 'part' => (int)($s['st']['part'][$c] ?? 0)];
        }
    } elseif ($s['kind'] === 'vote') {
        $o['facts'] = string_vote_facts($s);
    } elseif ($s['kind'] === 'flood') {
        $o = string_flood_shown($s) + $o;
    } elseif ($s['kind'] === 'crack') {
        $fined = $s['st']['fined'] ?? [];
        $o['facts'] = [['Went through', $fined ? implode(', ', array_map(fn (array $x): string => $x[0] . ' (' . ((int)$x[1] > 0 ? money_formatter((int)$x[1]) : 'a sofa') . ')', $fined)) : 'Nobody has said'], ['In a cell for it', ($s['st']['cell'] ?? '') ?: 'Nobody']];
    } elseif ($s['kind'] === 'robbery' && $s['phase'] !== 'plan') {
        $o['facts'][] = ['How it went', ['won' => 'They got away with ' . money_formatter((int)($s['st']['money'] ?? 0)), 'lost' => 'They were caught', 'off' => 'Nothing came of it'][$s['st']['won'] ?? 'off'] ?? 'Nothing came of it'];
    }
    return $o;
}

/** Each city's answer, who came and who went, who gained; and where everybody is. Two queries. */
function string_flood_shown(array $s): array
{
    $state = $s['ended'] > 0 && isset($s['st']['people']) ? array_map(intval(...), $s['st']['people']) : string_flood_people($s['id']);
    $gates = [];
    foreach (string_gates($s['id']) as $c => $g) {
        $gates[$c] = ['name' => city_name($c), 'answer' => $g['answer'], 'says' => $g['answer'] === '' ? 'Has not said' : MCC_GATES[$g['answer']][0], 'said' => $g['said'], 'why' => firm_unpack_st($g['why']), 'score' => $g['score'], 'past' => json_decode($g['past'], true) ?: [], 'don' => $g['don'],
            'player' => $g['player'] > 0, 'came' => $g['let'] + $g['smuggled'] + $g['climbed'], 'room' => string_gate_most($g)] + array_intersect_key($g, array_flip(['let', 'smuggled', 'climbed', 'turned', 'hurt', 'jailed', 'back', 'stayed', 'money', 'fees', 'clout', 'changes', 'worked', 'joined']));
    }
    uasort($gates, fn (array $a, array $b): int => [$b['came'], $b['turned']] <=> [$a['came'], $a['turned']]);
    $sum = fn (string $k): int => array_sum(array_column($gates, $k));
    // by the time and not by the last look at it: whoever has just let the water out sees it gone
    $at = $s['st']['at'];
    $gone = $s['ended'] === 0 && string_flood_water($s, time()) === 'gone' ? ['phase' => MCC_STRING_PHASES['home'], 'stop' => ''] : [];
    return $gone + ['at' => [...$at, $s['ends']], 'gates' => $gates, 'people' => $state, 'facts' => [['Had to leave', array_sum($state)], ['Let in at a gate', $sum('let')], ['In by the back way', $sum('smuggled')], ['Over a wall', $sum('climbed')], ['Times sent away', $sum('turned')], ['Hurt at a gate', $sum('hurt')], ['Put in a cell at one', $sum('jailed')],
        ['Found work', $sum('worked')], ['Joined a gang there', $sum('joined')], ['Went home', $sum('back')], ['Paid at gates', money_formatter($sum('fees'))], ['Paid for a way round one', money_formatter($sum('money'))]]];
}

function strings_live(): array
{
    return array_values(array_map(string_shown(...), strings_on()));
}

/** What is over, the latest first: string_shown() without its figures. */
function strings_past(int $n = 20): array
{
    global $db;
    return array_map(fn (array $r): array => string_shown(string_unpack($r), false), $db->all('SELECT ' . MCC_STRING_COLS . ' FROM `v4_strings` WHERE `ended` > 0 ORDER BY `id` DESC LIMIT ' . max(1, min(100, $n))));
}

/** One string whole: ['string' => string_shown(), 'was' => picture, 'now' => picture, 'live' => whether 'now' is this moment, 'moves' => [[what about, sentence], ...], 'lines' => the record], or null. */
function string_story(int $id): ?array
{
    global $db;
    $row = $db->row('SELECT * FROM `v4_strings` WHERE `id` = ?', [$id]);
    if ($row === null) {
        return null;
    }
    $was = firm_unpack_st((string)$row['pic_was']);
    $now = $row['pic_now'] === '' ? string_picture() : firm_unpack_st((string)$row['pic_now']);
    $s = string_unpack($row);
    return ['string' => string_shown($s), 'was' => $was, 'now' => $now, 'live' => $s['ended'] === 0, 'moves' => $was ? string_moves($was, $now, $s['city'], [$s['a'], $s['kind'] === 'war' ? $s['b'] : 0]) : [], 'lines' => $s['ended'] > 0 ? ($s['st']['lines'] ?? []) : string_lines($s['log_from'], time(), 30, $s['kind'])];
}
