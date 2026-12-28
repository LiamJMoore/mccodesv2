<?php
declare(strict_types=1);

/**
 * LMCodes: who came out on top. Ten thousand residents get off the train with the same nothing; this file reads what became of them. power.php
 * shows it, PowerView.php draws it, and tools/dev/society.php prints it.
 *
 * It only reads. The government, the gangs and the companies are run by their own files, and their lists are asked for by name when they are there
 * (hall_government, resident_richest). Where one is not, the same is worked out here from the tables.
 *
 * WHAT IT DOES TO PLAYERS: nothing. Clout is a score among residents: it pays nobody, buys nothing, and no player can win it, lose it or be charged for it.
 * Nothing here moves money, takes an office, or writes to a player. A player who holds a city or leads the government is shown first in their place, in gold,
 * and everything on the page leads to where a player can take it off whoever has it: the vote, the gang's own page, the company, the street.
 *
 * WHAT IT COSTS: a few house steps. The count (power_count) looks at every resident once an hour, in the database and not here, and keeps a few figures in the
 * settings, so a page or a teaser that wants them asks nothing. The reckoning looks at the first MCC_POWER_RANKED on a Monday. The Wire has a look every
 * twenty minutes. The limits are for the host's sake, not to keep the city small.
 */
const MCC_POWER_SHOWN = 10;                // people on the steps
const MCC_POWER_TOPS = 6;                  // gangs and companies
const MCC_POWER_LINES = 25;                // of the record, a page
const MCC_POWER_PAGES = 40;                // pages of the record that are counted: nobody reads the forty-first
const MCC_POWER_RANKED = 500;              // whose place is remembered from one Monday to the next. Below that a place means nothing
const MCC_POWER_HIGH = 50;                 // a rise counts when it ends among so many, and a fall when it began there
const MCC_POWER_WIRE = 3;                  // lines a day that history may ask to have on the Wire. resident_news_out() still decides, and its own rest between two lines holds

/* ---- who has what ---- */

/** The first of $keys that is in $row. What the other files return is theirs to name. */
function power_pick(array $row, array $keys, mixed $or = null): mixed
{
    foreach ($keys as $k) {
        if (isset($row[$k])) {
            return $row[$k];
        }
    }
    return $or;
}

/** A list somebody else made: its ids in order, and its rows by id. A row may be a number, or an array with one of $keys in it. */
function power_ids(string $from, int $n, array $keys): array
{
    $out = [];
    foreach (function_exists($from) ? (array)$from($n) : [] as $k => $row) {
        $id = (int)(is_array($row) ? power_pick($row, $keys, 0) : (is_numeric($row) ? $row : $k));
        if ($id > 0) {
            $out[$id] = is_array($row) ? $row : [];
        }
    }
    return array_slice($out, 0, $n, true);
}

/** The colour a party goes under, when it has not said: from its name, or the next one along when another party has that already. */
function power_colour(string $party): string
{
    static $taken = [];
    $all = ['#C4453C', '#4C8FBF', '#4CA97C', '#B27AC4', '#D98A3D', '#5FB5AE', '#C9C1AE', '#7FA04A'];
    if (!isset($taken[$party])) {
        for ($i = (crc32($party) & 0x3fffffff) % 8, $n = 0; $n < 7 && in_array($all[$i], $taken, true); $n++) {
            $i = ($i + 1) % 8;
        }
        $taken[$party] = $all[$i];
    }
    return $taken[$party];
}

/**
 * The government as it stands: ['head' => userid or 0, 'name', 'party', 'colour', 'coalition' => [names], 'since', 'parties' => [name => seats, most first], 'seats' => [city =>
 * ['name', 'don', 'runs', 'party', 'colour', 'player']]]. Every city is in it, held or not. One query, and whatever hall_government() costs.
 */
function power_government(): array
{
    return once('power_government', function (): array {
        $g = function_exists('hall_government') ? (array)hall_government() : [];
        $names = $colours = [];
        foreach ((array)($g['parties'] ?? []) as $k => $p) {              // a party may be known by a key: then its name is what is printed
            if (is_array($p)) {
                $names[$k] = (string)power_pick($p, ['name', 'party'], (string)$k);
                $colours[$names[$k]] = (string)power_pick($p, ['colour', 'color'], '');
            }
        }
        $party = fn (mixed $p): string => is_array($p) ? (string)power_pick($p, ['name', 'party'], '') : ($names[(string)$p] ?? (string)$p);
        $paint = fn (string $p, mixed $say = ''): string => preg_match('/^#[0-9a-f]{6}$/i', (string)$say) ? (string)$say : (preg_match('/^#[0-9a-f]{6}$/i', $colours[$p] ?? '') ? $colours[$p] : ($p === '' ? '#E3B53A' : power_colour($p)));
        $out = ['head' => (int)power_pick($g, ['userid', 'head_id', 'leader'], is_int($g['head'] ?? null) ? $g['head'] : 0), 'name' => (string)power_pick($g, ['name', 'head_name'], is_string($g['head'] ?? null) ? $g['head'] : ''), 'party' => $party(($g['party'] ?? '') === '' ? '' : $g['party_name'] ?? $g['party']),
            'coalition' => array_values(array_filter(array_map($party, (array)($g['coalition'] ?? [])))), 'since' => (int)($g['since'] ?? 0), 'parties' => [], 'seats' => []];
        $out['colour'] = $paint($out['party'], $g['colour'] ?? '');
        $of = [];
        foreach ((array)($g['seats'] ?? []) as $city => $s) {
            $of[(int)(is_array($s) && is_numeric($s['city'] ?? '') ? $s['city'] : $city)] = is_array($s) ? [$party(($s['party'] ?? '') === '' ? '' : $s['party_name'] ?? $s['party']), $s['colour'] ?? (isset($s['party_name']) && function_exists('hall_party') ? hall_party((string)$s['party'])['colour'] ?? '' : '')] : [is_string($s) && !is_numeric($s) ? $party($s) : '', ''];
        }
        foreach (hall_state() as $city => $h) {
            [$p, $c] = $of[$city] ?? ['', ''];
            $p = $h['runs'] === '' ? '' : $p;
            $out['seats'][$city] = ['name' => $h['name'], 'don' => $h['don'], 'runs' => $h['runs'], 'party' => $p, 'colour' => $paint($p, $c), 'player' => $h['don'] > 0 && !resident_named($h['don_name'])];
            if ($p !== '') {
                $out['parties'][$p] = ($out['parties'][$p] ?? 0) + 1;
            }
        }
        arsort($out['parties']);
        $out['coalition'] = array_values(array_diff($out['coalition'], [$out['party']]));               // hall_government() counts them among their own partners
        $theirs = array_filter($out['seats'], fn (array $s): bool => $s['party'] !== '' && $s['party'] === $out['party']);
        $out['colour'] = $theirs ? reset($theirs)['colour'] : $out['colour'];                            // one flag, here and on the roofs
        return $out;
    });
}

/** The residents' gangs that count for most: [id => ['name', 'pref', 'members', 'respect', 'city', 'city_name', 'boss', 'boss_name', 'turf' => cities held this week]]. One query. */
function power_gangs(int $n = MCC_POWER_TOPS): array
{
    global $db;
    // in the order of resident_gangs_top(), and in one question
    $from = "(SELECT `o`.* FROM `v4_resident_gangs` AS `y` INNER JOIN `gangs` AS `o` ON `o`.`gangID` = `y`.`gang` ORDER BY `o`.`gangRESPECT` + 4 * `y`.`members` DESC, `o`.`gangID` LIMIT {$n})";
    $rows = array_column($db->all("SELECT `g`.`gangID`, `g`.`gangNAME`, `g`.`gangPREF`, `g`.`gangRESPECT`, `g`.`gangPRESIDENT`, `u`.`username`, `x`.`city`, `c`.`cityname`, (SELECT COUNT(*) FROM `users` AS `m` WHERE `m`.`gang` = `g`.`gangID`) AS `n`, COALESCE(`h`.`held`, 0) AS `held`
        FROM {$from} AS `g` LEFT JOIN `users` AS `u` ON `u`.`userid` = `g`.`gangPRESIDENT` LEFT JOIN `v4_resident_gangs` AS `x` ON `x`.`gang` = `g`.`gangID` LEFT JOIN `cities` AS `c` ON `c`.`cityid` = `x`.`city`
        LEFT JOIN (SELECT `w`.`gang`, COUNT(*) AS `held` FROM (SELECT MIN(`t`.`gang`) AS `gang` FROM `v3_turf` AS `t` INNER JOIN (SELECT `city`, MAX(`points`) AS `most` FROM `v3_turf` WHERE `week` = ? GROUP BY `city`) AS `b` ON `b`.`city` = `t`.`city` AND `b`.`most` = `t`.`points`
            WHERE `t`.`week` = ? AND `t`.`points` >= ? GROUP BY `t`.`city`) AS `w` GROUP BY `w`.`gang`) AS `h` ON `h`.`gang` = `g`.`gangID` ORDER BY `g`.`gangRESPECT` + 4 * `x`.`members` DESC, `g`.`gangID`", [turf_week(), turf_week(), MCC_TURF_MIN_POINTS]), null, 'gangID');
    $out = [];
    foreach ($rows as $id => $r) {
        $out[$id] = ['name' => gang_plain($r['gangNAME']), 'pref' => gang_plain($r['gangPREF']), 'members' => (int)$r['n'], 'respect' => (int)$r['gangRESPECT'], 'city' => (int)$r['city'], 'city_name' => (string)$r['cityname'],
            'boss' => $r['username'] === null ? 0 : (int)$r['gangPRESIDENT'], 'boss_name' => (string)$r['username'], 'turf' => (int)$r['held']];
    }
    return $out;
}

/** The residents' companies that are worth most: [id => ['name', 'kind', 'kind_name', 'city', 'city_name', 'owner', 'owner_name', 'staff' (at posts and on the payroll), 'size', 'stars', 'worth', 'row' => the company's own]]. */
function power_firms(int $n = MCC_POWER_TOPS): array
{
    global $db;
    $base = array_combine(array_keys(MCC_FIRMS), array_column(MCC_FIRMS, 'price'));
    arsort($base);
    // worth is worked out from the kind, the size and the works (firm_worth), so the dearest are fetched in about the right order and put right here
    $dear = 'ELT(FIELD(`f`.`kind`, ' . implode(', ', array_map(fn (string $k): string => "'{$k}'", array_keys($base))) . '), ' . implode(', ', $base) . ') * (`f`.`size` * 2 + `f`.`wa` + `f`.`wb`)';
    $rows = $db->all('SELECT `f`.*, `u`.`username`, `c`.`cityname`, (SELECT COUNT(*) FROM `v4_firm_staff` AS `s` WHERE `s`.`firm` = `f`.`id`) + (SELECT COUNT(*) FROM `v4_resident_hands` AS `h` WHERE `h`.`firm` = `f`.`id`) AS `staff` FROM `v4_firms` AS `f`
        INNER JOIN `users` AS `u` ON `u`.`userid` = `f`.`owner` LEFT JOIN `cities` AS `c` ON `c`.`cityid` = `f`.`city` WHERE ' . "`f`.`state` <> 'closed' AND `u`.`user_level` = 0 ORDER BY {$dear} DESC, `f`.`stars` DESC, `f`.`id` LIMIT " . $n * 4);
    $out = [];
    foreach ($rows as $r) {
        if (isset(MCC_FIRMS[$r['kind']])) {
            $out[(int)$r['id']] = ['name' => (string)$r['name'], 'kind' => (string)$r['kind'], 'kind_name' => MCC_FIRMS[$r['kind']]['name'], 'city' => (int)$r['city'], 'city_name' => (string)$r['cityname'], 'owner' => (int)$r['owner'], 'owner_name' => (string)$r['username'],
                'staff' => (int)$r['staff'], 'size' => (int)$r['size'], 'stars' => (int)$r['stars'], 'worth' => firm_worth($r), 'row' => $r];
        }
    }
    uasort($out, fn (array $a, array $b): int => [$b['worth'], $b['stars']] <=> [$a['worth'], $a['stars']]);
    return array_slice($out, 0, $n, true);
}

/** Money a resident has in reach, in a query with `u` in it. Minus one in the bank is no account, not a debt. */
const MCC_POWER_MONEY = '(`u`.`money` + GREATEST(`u`.`bankmoney`, 0) + GREATEST(`u`.`cybermoney`, 0))';

/** The richest residents: [userid => ['name', 'money']]. It looks at all of them: for the hourly count and the tool, not for a page. */
function power_rich(int $n = MCC_POWER_SHOWN): array
{
    global $db;
    $rows = [];
    foreach (power_ids('resident_richest', $n, ['userid', 'id']) as $id => $r) {
        $rows[$id] = ['name' => (string)power_pick($r, ['name', 'username'], ''), 'money' => (int)power_pick($r, ['money', 'worth', 'amount'], 0)];
    }
    if ($rows && !in_array('', array_column($rows, 'name'), true) && array_sum(array_column($rows, 'money')) > 0) {
        return $rows;
    }
    $rows = [];
    foreach ($db->all('SELECT `u`.`userid`, `u`.`username`, ' . MCC_POWER_MONEY . ' AS `has` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`state` = 1 ORDER BY `has` DESC, `u`.`userid` LIMIT ' . $n) as $r) {
        $rows[(int)$r['userid']] = ['name' => (string)$r['username'], 'money' => (int)$r['has']];
    }
    return $rows;
}

/** The gangs and companies of the people whose numbers go in for %s. */
const MCC_POWER_HOLDS = "SELECT 'gang' AS `what`, `gangID` AS `id`, `gangPRESIDENT` AS `n`, 0 AS `was`, CONVERT(`gangNAME` USING latin1) AS `name` FROM `gangs` WHERE `gangPRESIDENT` IN (%s) UNION ALL SELECT 'vice', `gangID`, `gangVICEPRES`, 0, CONVERT(`gangNAME` USING latin1) FROM `gangs` WHERE `gangVICEPRES` IN (%s) AND `gangVICEPRES` <> `gangPRESIDENT`
    UNION ALL SELECT 'firm', `id`, `owner`, 0, `name` FROM `v4_firms` WHERE `owner` IN (%s) AND `state` <> 'closed'";

/** One row of it, as [key, text, address]. */
function power_hold(array $r): array
{
    return match ($r['what']) {
        'gang' => ['gang', 'leads ' . resident_plain(gang_plain($r['name'])), "gangs.php?action=view&ID={$r['id']}"],
        'vice' => ['vice', 'second in ' . resident_plain(gang_plain($r['name'])), "gangs.php?action=view&ID={$r['id']}"],
        default => ['firm', 'owns ' . resident_plain((string)$r['name']), "firms.php?f={$r['id']}"],
    };
}

/** What each of these people runs: [userid => [[key: hall, gang, vice, firm, 'what it is, as text', address], ...]], the greatest first. One query. */
function power_holds(array $ids): array
{
    global $db;
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
    if (!$ids) {
        return [];
    }
    $in = implode(',', $ids);
    $out = array_fill_keys($ids, []);
    $g = power_government();
    if (isset($out[$g['head']])) {
        $out[$g['head']][] = ['head', 'leads the government', 'cityhall.php'];
    }
    foreach ($g['seats'] as $city => $s) {
        if ($s['don'] > 0 && isset($out[$s['don']])) {
            $out[$s['don']][] = ['hall', "runs {$s['name']}", "cityhall.php?city={$city}"];
        }
    }
    foreach ($db->all(str_replace('%s', $in, MCC_POWER_HOLDS)) as $r) {
        $out[(int)$r['n']][] = power_hold($r);
    }
    return $out;
}

/**
 * The most powerful residents, by clout: [['userid', 'name', 'level', 'city', 'city_name', 'clout', 'place', 'was' => last Monday's place or 0, 'holds'], ...]. Before anybody has clout it
 * is whoever holds an office, a gang or a company, in that order. Two or three queries.
 */
function power_people(int $n = MCC_POWER_SHOWN): array
{
    global $db;
    $rows = $db->all('SELECT `s`.`userid`, `s`.`clout`, `s`.`place`, `u`.`username`, `u`.`level`, `u`.`location`, `c`.`cityname` FROM `v4_resident_sway` AS `s` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` LEFT JOIN `cities` AS `c` ON `c`.`cityid` = `u`.`location`
        WHERE `s`.`clout` > 0 ORDER BY `s`.`clout` DESC, `s`.`userid` LIMIT ' . $n);
    if (!$rows) {
        $ids = array_filter([power_government()['head'], ...array_column(power_government()['seats'], 'don'), ...array_column(power_gangs(), 'boss'), ...array_column(power_firms(), 'owner')]);
        $ids = array_slice(array_values(array_unique($ids)), 0, $n);
        $rows = $ids ? $db->all('SELECT `u`.`userid`, 0 AS `clout`, 0 AS `place`, `u`.`username`, `u`.`level`, `u`.`location`, `c`.`cityname` FROM `users` AS `u` LEFT JOIN `cities` AS `c` ON `c`.`cityid` = `u`.`location` WHERE `u`.`user_level` = 0 AND `u`.`userid` IN (' . implode(',', $ids) . ') ORDER BY FIELD(`u`.`userid`, ' . implode(',', $ids) . ')') : [];
    }
    $holds = power_holds(array_column($rows, 'userid'));
    return array_map(fn (array $r, int $i): array => ['userid' => (int)$r['userid'], 'name' => (string)$r['username'], 'level' => (int)$r['level'], 'city' => (int)$r['location'], 'city_name' => (string)$r['cityname'], 'clout' => (int)$r['clout'], 'place' => $i + 1, 'was' => (int)$r['place'],
        'holds' => $holds[(int)$r['userid']] ?? []], $rows, array_keys($rows));
}

/** The feuds these people are in, the longest first; when they are all at peace, the freshest feuds in the city. One query, or two. */
function power_feuds(array $ids, int $n = 4): array
{
    global $db;
    $in = implode(',', array_map('intval', $ids)) ?: '0';
    $ask = fn (string $where, string $by): array => $db->all("SELECT `t`.`a`, `t`.`b`, `t`.`won_a`, `t`.`won_b`, `t`.`at`, `u`.`username` AS `a_name`, `v`.`username` AS `b_name` FROM `v4_resident_ties` AS `t` INNER JOIN `users` AS `u` ON `u`.`userid` = `t`.`a` INNER JOIN `users` AS `v` ON `v`.`userid` = `t`.`b`
        WHERE `t`.`kind` = 'feud' AND {$where} ORDER BY {$by} LIMIT {$n}");
    return $ask("(`t`.`a` IN ({$in}) OR `t`.`b` IN ({$in}))", '`t`.`won_a` + `t`.`won_b` DESC, `t`.`at` DESC') ?: $ask('`t`.`won_a` + `t`.`won_b` > 0', '`t`.`at` DESC');
}

/** One resident's standing: null when nobody has heard of them, else ['clout', 'place', 'was', 'holds']. One query: a profile has few to spare. Whoever leads the government is from the last count. */
function power_of(int $id): ?array
{
    global $db, $set;
    $holds = [];
    $s = ['clout' => 0, 'above' => 0, 'was' => 0];
    foreach ($db->all("SELECT 'sway' AS `what`, `s`.`clout` AS `id`, (SELECT COUNT(*) FROM `v4_resident_sway` AS `o` WHERE `o`.`clout` > `s`.`clout`) AS `n`, `s`.`place` AS `was`, '' AS `name` FROM `v4_resident_sway` AS `s` WHERE `s`.`userid` = ?
        UNION ALL SELECT 'hall', `t`.`city`, 0, 0, `c`.`cityname` FROM `v4_hall_terms` AS `t` INNER JOIN `cities` AS `c` ON `c`.`cityid` = `t`.`city` WHERE `t`.`week` = ? AND `t`.`userid` = ? AND `t`.`ousted` = 0
        UNION ALL " . str_replace('%s', '?', MCC_POWER_HOLDS), [$id, turf_week(), $id, $id, $id, $id]) as $r) {
        if ($r['what'] === 'sway') {
            $s = ['clout' => (int)$r['id'], 'above' => (int)$r['n'], 'was' => (int)$r['was']];
        } else {
            $holds[] = $r['what'] === 'hall' ? ['hall', "runs {$r['name']}", "cityhall.php?city={$r['id']}"] : power_hold($r);
        }
    }
    if ((int)(json_decode((string)($set['resident_power'] ?? ''), true)['head_id'] ?? 0) === $id) {
        array_unshift($holds, ['head', 'leads the government', 'cityhall.php']);
    }
    return $s['clout'] === 0 && !$holds ? null : ['clout' => $s['clout'], 'place' => $s['clout'] > 0 ? $s['above'] + 1 : 0, 'was' => $s['was'], 'holds' => $holds];
}

/* ---- the count, once an hour ---- */

/**
 * What became of them all, in a few figures: ['at', 'here', 'heads' (run a city, a gang or a company), 'gang' (in one), 'staff' (work for somebody), 'rest', 'dons', 'gangs', 'firms', 'money' (in their pockets and banks), 'all' (and put by, and in their companies), 'ten' => what the ten
 * richest have of it, 'rich' => [[userid, name, money], ...], and by name 'head' (and 'head_id'), 'top_gang', 'top_firm', 'top']. It looks at everybody, in two halves, so that neither is long for a small host.
 */
function power_count(): array
{
    return power_count_folk() + power_count_money();
}

function power_count_money(): array
{
    global $db;
    $rich = power_rich();
    $money = (int)$db->value('SELECT COALESCE(SUM(' . MCC_POWER_MONEY . '), 0) FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`state` = 1');
    // the ten are counted with what they have put by and their companies, so what they are held against has to be too: against pockets alone ten people out of two thousand had nine tenths of it all
    $all = $money + (int)$db->value('SELECT COALESCE(SUM(`worth`), 0) FROM `v4_resident_means`');
    return ['money' => $money, 'all' => $all, 'ten' => array_sum(array_column($rich, 'money')),
        'rich' => array_map(fn (int $id, array $r): array => [$id, $r['name'], $r['money']], array_keys($rich), $rich)];
}

function power_count_folk(): array
{
    global $db;
    $n = $db->row("SELECT COUNT(*) AS `here`, COALESCE(SUM(`t`.`who` IS NOT NULL), 0) AS `heads`, COALESCE(SUM(`t`.`who` IS NULL AND `u`.`gang` > 0), 0) AS `gang`, COALESCE(SUM(`t`.`who` IS NULL AND `u`.`gang` = 0 AND (`s`.`userid` IS NOT NULL OR `h`.`userid` IS NOT NULL)), 0) AS `staff`,
        COALESCE(SUM(`s`.`userid` IS NOT NULL OR `h`.`userid` IS NOT NULL), 0) AS `work`, COALESCE(SUM(`h`.`userid` IS NOT NULL), 0) AS `hands`
        FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` LEFT JOIN `v4_firm_staff` AS `s` ON `s`.`userid` = `r`.`userid` LEFT JOIN `v4_resident_hands` AS `h` ON `h`.`userid` = `r`.`userid`
        LEFT JOIN (SELECT `userid` AS `who` FROM `v4_hall_terms` WHERE `week` = ? AND `ousted` = 0 AND `userid` > 0 UNION SELECT `gangPRESIDENT` FROM `gangs` UNION SELECT `owner` FROM `v4_firms` WHERE `owner` IS NOT NULL AND `state` <> 'closed') AS `t` ON `t`.`who` = `r`.`userid` WHERE `r`.`state` = 1", [turf_week()]);
    $some = $db->row("SELECT (SELECT COUNT(*) FROM `v4_resident_gangs`) AS `gangs`, (SELECT COUNT(*) FROM `v4_firms` AS `f` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `f`.`owner` WHERE `f`.`state` <> 'closed') AS `firms`");
    $g = power_government();
    $first = fn (array $rows): string => $rows ? (string)reset($rows)['name'] : '';
    $n = array_map('intval', $n);
    return ['at' => time(), 'here' => $n['here'], 'heads' => $n['heads'], 'gang' => $n['gang'], 'staff' => $n['staff'], 'work' => $n['work'], 'hands' => $n['hands'], 'rest' => $n['here'] - $n['heads'] - $n['gang'] - $n['staff'], 'dons' => count(array_filter($g['seats'], fn (array $s): bool => $s['don'] > 0 && !$s['player'])),
        'cities' => count($g['seats']), 'gangs' => (int)$some['gangs'], 'firms' => (int)$some['firms'],
        'head' => $g['name'], 'head_id' => $g['head'], 'top_gang' => $first(power_gangs(1)), 'top_firm' => $first(power_firms(1)), 'top' => $first(power_people(1))];
}

/** The last count, from the settings every page has already read. Before the first one it is made on the spot, and kept for the next page. */
function power_counted(): array
{
    global $set;
    $c = json_decode((string)($set['resident_power'] ?? ''), true);
    return is_array($c) && isset($c['here'], $c['rich']) ? $c : once('power_count', function (): array {
        $c = power_count();
        power_keep($c);
        return $c;
    });
}

/* ---- Monday ---- */

/** Who went furthest up and who came furthest down since last Monday, on the record, and then everybody's place written down for the next. Returns the line, or '' when there is nothing to tell. */
function power_reckon(): string
{
    global $db;
    $top = $db->all('SELECT `s`.`userid`, `s`.`place`, `u`.`username` FROM `v4_resident_sway` AS `s` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` WHERE `s`.`clout` > 0 ORDER BY `s`.`clout` DESC, `s`.`userid` LIMIT ' . MCC_POWER_RANKED);
    $was = $db->all('SELECT `s`.`userid`, `s`.`place`, `u`.`username` FROM `v4_resident_sway` AS `s` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` WHERE `s`.`place` BETWEEN 1 AND ' . MCC_POWER_HIGH . ' ORDER BY `s`.`place`');
    $now = array_flip(array_map('intval', array_column($top, 'userid')));                  // userid => place, from 0
    $up = $down = null;
    foreach (array_slice($top, 0, MCC_POWER_HIGH) as $i => $r) {
        $from = (int)$r['place'] ?: MCC_POWER_RANKED + 1;
        if ($from > $i + 1 && ($up === null || $from - $i - 1 > $up[0])) {
            $up = [$from - $i - 1, $r, $i + 1];
        }
    }
    foreach ($was as $r) {
        $to = ($now[(int)$r['userid']] ?? MCC_POWER_RANKED) + 1;
        if ($to > (int)$r['place'] && ($down === null || $to - (int)$r['place'] > $down[0])) {
            $down = [$to - (int)$r['place'], $r, $to];
        }
    }
    $line = '';
    if ($was && ($up || $down)) {
        $line = implode(' ', array_filter([$up ? "{$up[1]['username']} rose furthest this week, " . ((int)$up[1]['place'] > 0 ? 'from ' . power_th((int)$up[1]['place']) . ' to ' . power_th($up[2]) : 'out of nowhere to ' . power_th($up[2])) . '.' : '',
            $down ? "{$down[1]['username']} fell furthest, from " . power_th((int)$down[1]['place']) . ' to ' . ($down[2] > MCC_POWER_RANKED ? 'nobody in particular' : power_th($down[2])) . '.' : '']));
    }
    $ids = implode(',', array_keys($now));
    $db->transaction(function () use ($db, $line, $up, $down, $ids): void {
        if ($line !== '') {
            power_note('city', 'reckoning', $line, ['weight' => 3, 'who' => (int)(($up ?? $down)[1]['userid']), 'other' => $up && $down ? (int)$down[1]['userid'] : 0]);
        }
        $db->exec('UPDATE `v4_resident_sway` SET `place` = 0 WHERE `place` > 0');
        if ($ids !== '') {
            $db->exec("UPDATE `v4_resident_sway` SET `place` = FIELD(`userid`, {$ids}) WHERE `userid` IN ({$ids})");
        }
    });
    return $line;
}

/** 1st, 2nd, 23rd. */
function power_th(int $n): string
{
    return number_format($n) . ($n % 100 >= 11 && $n % 100 <= 13 ? 'th' : (['th', 'st', 'nd', 'rd'][$n % 10] ?? 'th'));
}

/* ---- history, for the Wire ---- */

/**
 * One line of history into the residents' story book, which is where the Wire takes theirs from. Not when the file that wrote it has told the story there itself, not about a player
 * (what players do is on the Wire already), and not when the day has had its share. $m keeps [day, how many, the last line looked at].
 */
function power_to_wire(array &$m): bool
{
    global $db;
    $today = date('Y-m-d');
    [$day, $n, $seen] = ($m['power_wire'] ?? []) + ['', 0, 0];
    $n = $day === $today ? $n : 0;
    foreach ($n >= MCC_POWER_WIRE ? [] : $db->all('SELECT `p`.*, `u`.`username`, `u`.`user_level` FROM `v4_power_log` AS `p` LEFT JOIN `users` AS `u` ON `u`.`userid` = `p`.`who` WHERE `p`.`id` > ? AND `p`.`at` > ? AND `p`.`weight` >= 3 ORDER BY `p`.`id` LIMIT 20', [$seen, time() - MCC_RESIDENT_NEWS_OLD]) as $r) {
        $seen = (int)$r['id'];
        $name = (string)$r['username'];
        $line = (string)$r['line'];
        if (!str_contains($line, '(resident') || strlen($line) > 200 || (int)($r['user_level'] ?? 0) !== 0 || $db->value('SELECT 1 FROM `v4_resident_news` WHERE `at` BETWEEN ? AND ? AND `big` >= 2 AND ((`a` = ? AND `a` > 0) OR (`gang` = ? AND `gang` > 0)) LIMIT 1', [(int)$r['at'] - 1800, (int)$r['at'] + 1800, (int)$r['who'], (int)$r['gang']]) !== null) {
            continue;
        }
        $own = $name !== '' && str_starts_with($line, "{$name} ");              // a story follows a name; one that does not begin with it stands by itself
        resident_news(['gang' => 'gang', 'firm' => 'firm', 'hall' => 'office'][$r['field']] ?? 'power', $own ? (int)$r['who'] : 0, $own ? substr($line, strlen($name) + 1) : $line, (int)$r['city'], 3, $own ? (int)$r['other'] : 0, (int)$r['gang']);
        $m['power_wire'] = [$today, $n + 1, $seen];
        return true;
    }
    $m['power_wire'] = [$today, $n, $seen];
    return false;
}

/** Half of the count, laid over what was kept. */
function power_keep(array $half): void
{
    global $db;
    $was = json_decode((string)$db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'resident_power'", [], ''), true);
    resident_set('resident_power', (string)json_encode($half + (is_array($was) ? $was : []), JSON_INVALID_UTF8_SUBSTITUTE));
}

resident_house_step('power', 3600, function (array &$m): void {
    power_keep(power_count_folk());
});
resident_house_step('riches', 3600, function (array &$m): void {
    power_keep(power_count_money());
});
resident_house_step('reckon', 1800, function (array &$m): void {
    if (($m['reckon'] ?? '') !== turf_week()) {
        power_reckon();
        $m['reckon'] = turf_week();
    }
});
resident_house_step('powerwire', 1200, function (array &$m): void {
    power_to_wire($m);
});

/* ---- the record ---- */

/** A page of the record: ['rows', 'pages', 'from' => 'power' or 'news' (the story book, while nobody has written on the record)]. $all: small things too. One query. */
function power_record(string $field, bool $all, int $page): array
{
    global $db;
    $where = ($field === '' ? '1 = 1' : '`field` = ?') . ($all ? '' : ' AND `weight` >= 2');
    $with = $field === '' ? [] : [$field];
    $most = MCC_POWER_LINES * MCC_POWER_PAGES;
    $count = "(SELECT COUNT(*) FROM (SELECT 1 FROM `v4_power_log` WHERE {$where} LIMIT {$most}) AS `x`)";
    $page = min(MCC_POWER_PAGES, $page);
    $read = fn (int $page): array => $db->all("SELECT *, {$count} AS `all` FROM `v4_power_log` WHERE {$where} ORDER BY `at` DESC, `id` DESC LIMIT " . MCC_POWER_LINES . ' OFFSET ' . ($page - 1) * MCC_POWER_LINES, [...$with, ...$with]);
    $rows = $read($page);
    if (!$rows && $page > 1) {                                       // past the end: the last there is
        $page = max(1, (int)ceil((int)$db->value("SELECT {$count}", $with) / MCC_POWER_LINES));
        $rows = $read($page);
    }
    if ($rows) {
        return ['rows' => $rows, 'pages' => (int)ceil((int)$rows[0]['all'] / MCC_POWER_LINES), 'page' => $page, 'from' => 'power'];
    }
    if ($db->value('SELECT 1 FROM `v4_power_log` LIMIT 1') !== null) {
        return ['rows' => [], 'pages' => 1, 'page' => 1, 'from' => 'power'];
    }
    $of = ['gang' => 'gang', 'firm' => 'firm'];
    $rows = [];
    foreach ($db->all('SELECT `n`.*, `u`.`username` FROM `v4_resident_news` AS `n` INNER JOIN `users` AS `u` ON `u`.`userid` = `n`.`a` WHERE `n`.`big` >= 2 ORDER BY `n`.`id` DESC LIMIT 200') as $r) {
        $f = $of[$r['kind']] ?? 'city';
        if (($field === '' || $field === $f) && count($rows) < MCC_POWER_LINES) {
            $rows[] = ['id' => (int)$r['id'], 'at' => (int)$r['at'], 'field' => $f, 'kind' => $r['kind'], 'weight' => (int)$r['big'], 'city' => (int)$r['city'], 'who' => (int)$r['a'], 'other' => (int)$r['b'], 'gang' => (int)$r['gang'], 'firm' => 0, 'amount' => 0, 'line' => rtrim("{$r['username']} {$r['text']}", '.') . '.'];
        }
    }
    return ['rows' => $rows, 'pages' => 1, 'page' => 1, 'from' => 'news'];
}

/* ---- for the staff and the tool ---- */

/** Why nobody is moving in though there is room: '' (they are, or it is full), 'paused', 'timer' (nothing winds the clock) or 'late' (too many are waiting for their turn already). See resident_may_come(). */
function resident_held_back(int $here, int $want, bool $paused): string
{
    if ($here >= $want) {
        return '';
    }
    if ($paused) {
        return 'paused';
    }
    if ($here < MCC_RESIDENT_MOST_ALONE || resident_may_come($here)) {
        return '';
    }
    return clock_state()['runs'] ? 'late' : 'timer';
}

/** How things stand, as text for a terminal. */
function power_report(): string
{
    $c = power_count();
    $g = power_government();
    $pc = fn (int $n): string => $c['here'] > 0 ? round($n * 100 / $c['here'], 1) . '%' : '0%';
    $out = 'City time:     ' . date('l j F Y') . "\n" . 'Government:    ' . ($g['name'] !== '' ? $g['name'] . ($g['party'] !== '' ? ", {$g['party']}" : '') . ($g['coalition'] ? ' with ' . implode(', ', $g['coalition']) : '') : 'nobody leads one') . "\n";
    foreach ($g['seats'] as $s) {
        $out .= sprintf("    %-16s %s%s\n", $s['name'], $s['runs'] === '' ? 'nobody' : $s['runs'], $s['party'] === '' ? '' : ", {$s['party']}");
    }
    $list = fn (string $title, array $rows, Closure $say): string => "{$title}\n" . ($rows ? implode('', array_map(fn (array $r, int $i): string => '    ' . ($i + 1) . '. ' . $say($r) . "\n", array_values($rows), range(0, count($rows) - 1))) : "    none\n");
    return $out . $list('Gangs:         ' . number_format($c['gangs']), power_gangs(5), fn (array $r): string => "{$r['name']}, {$r['members']} members, " . number_format($r['respect']) . " respect, {$r['turf']} cities, under {$r['boss_name']}")
        . $list('Companies:     ' . number_format($c['firms']), power_firms(5), fn (array $r): string => "{$r['name']}, {$r['kind_name']} in {$r['city_name']}, size {$r['size']}, {$r['stars']} stars, {$r['staff']} staff, worth $" . number_format($r['worth']) . ", {$r['owner_name']}")
        . $list('Richest:       ', array_slice($c['rich'], 0, 5), fn (array $r): string => "{$r[1]}, $" . number_format($r[2]))
        . $list('Most powerful: ', power_people(5), fn (array $r): string => "{$r['name']}, " . number_format($r['clout']) . ' clout' . implode('', array_map(fn (array $h): string => ", {$h[1]}", $r['holds'])))
        . 'What became of ' . number_format($c['here']) . ": {$c['heads']} run something ({$pc($c['heads'])}), " . number_format($c['gang']) . " are in somebody's gang ({$pc($c['gang'])}), " . number_format($c['staff']) . " work for somebody ({$pc($c['staff'])}), " . number_format($c['rest']) . " keep to themselves\n"
        . 'In work:       ' . number_format($c['work']) . " ({$pc($c['work'])}), " . number_format($c['hands']) . " of them hands on a payroll, gangs or no gangs\n"
        . 'Money:         $' . number_format($c['money']) . ' in their pockets, $' . number_format($c['all']) . ' with savings and companies, ' . ($c['all'] > 0 ? round($c['ten'] * 100 / $c['all'], 1) : 0) . "% of that with ten people\n";
}
