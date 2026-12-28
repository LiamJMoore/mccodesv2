<?php
declare(strict_types=1);

/**
 * LMCodes: city projects. What a Don can do with millions: homes, a hospital, a wall, a militia, money for every company or every resident in the city, or a statue of themselves. The small works of City Hall
 * (MCC_HALL_WORKS) cost thousands and last two days; the great works (Works.php) are for players and are paid for by them. These come out of the city fund, and only the Don signs.
 *
 * WHERE THE MONEY GOES. Nothing is burnt. What is built is paid for a piece every few hours while it goes up: MCC_CITY_FIRMS in the hundred to companies of residents in the city, the rest as wages to residents who live
 * there. A grant or a share-out goes from door to door, everybody the same. If there is nobody at all to pay, it goes back to the fund. No player is ever paid out of it: no player's company, nor one that a player works in.
 *
 * WHAT IT DOES. For anybody standing in the city a few percent ('does', engine/Bonus.php), while it lasts. For the city: 'homes' go into the count of homes, so rents ease (econ_city()); 'price' leans on what something costs
 * there (econ_troubles()); 'trade' is a reason for good times (big_reasons()); 'war' pushes a front (nation_war_push()); 'anger' is what people think of their Don on the day it opens (nation_anger()).
 *
 * WHO SIGNS. A player who is Don, at City Hall. The Twelve do the same, for reasons of their own (city_project_ideas()). A resident Don goes by party and temper (city_resident_signs()). Old Man Harrow can ask for one
 * (HarrowOrders.php). Whoever would sooner have the money: CityBent.php.
 *
 * What stands where is kept in the setting engine_projects, so no page pays a query to know it.
 * Locks: the office, somebody's wallet, the fund, then the project. Paying out: the project, companies by number, people by number.
 */
const MCC_CITY_BUILDING = 3;               // at once, in one city
const MCC_CITY_FIRMS = 60;                 // percent of what is built that goes into tills
const MCC_CITY_PAY = [6 * 3600, 12, 120];  // seconds between two payments, companies and hands at each
const MCC_CITY_DOORS = 150;                // people in one piece of work, when everybody has some
const MCC_CITY_FIRM_DOORS = 15;
const MCC_CITY_MS = 40.0;                  // for so long in a look
const MCC_CITY_HOMES = [40, 5];            // an estate: at the least, and so many for every hundred who live there
/**
 * kind => name, line, cost, build (hours until it opens), lasts (hours, 0 for good), rest (days before the same city may have another), tag (what it is, in a word or two for a list).
 */
const MCC_CITY_PROJECTS = [
    'estate' => ['name' => 'Housing estate', 'line' => 'Six streets of new houses, each with a door that shuts.', 'cost' => 4000000, 'build' => 72, 'lasts' => 0, 'rest' => 14, 'anger' => -40, 'homes' => true, 'says' => 'More homes for good, so rents ease'],
    'ward' => ['name' => 'City hospital', 'line' => 'Two hundred beds, and somebody awake beside them.', 'cost' => 5000000, 'build' => 72, 'lasts' => 720, 'rest' => 0, 'does' => ['hospital_time' => 8], 'price' => ['medicine', -0.06, 'The city hospital buys by the cartload'], 'anger' => -30],
    'police' => ['name' => 'Police headquarters', 'line' => 'Four floors, forty telephones, and a cellar for the ledgers.', 'cost' => 4000000, 'build' => 48, 'lasts' => 720, 'rest' => 0, 'does' => ['fight_guard' => 3], 'trade' => ['There is a constable on every corner, and shops stay open later', 2], 'says' => 'A Don with a hand in the till is caught more often'],
    'academy' => ['name' => 'Academy', 'line' => 'Evening classes in everything, including the things nobody admits to.', 'cost' => 3000000, 'build' => 48, 'lasts' => 720, 'rest' => 0, 'does' => ['exp_gain' => 3]],
    'stadium' => ['name' => 'Stadium', 'line' => 'Eleven thousand seats, and a pie for each.', 'cost' => 3000000, 'build' => 48, 'lasts' => 720, 'rest' => 0, 'does' => ['gym_gain' => 4], 'trade' => ['There is a match on, and everybody is thirsty after it', 3], 'anger' => -20],
    'exchange' => ['name' => 'Trade hall', 'line' => 'A floor to shout on, and a clock that everybody believes.', 'cost' => 5000000, 'build' => 48, 'lasts' => 720, 'rest' => 0, 'does' => ['job_pay' => 4], 'trade' => ['Merchants come from other cities to the trade hall', 7]],
    'wall' => ['name' => 'City wall', 'line' => 'Thirty feet of stone, with a gate that means it.', 'cost' => 8000000, 'build' => 96, 'lasts' => 1440, 'rest' => 0, 'war' => 10, 'says' => 'A large push in a war, for two months'],
    'militia' => ['name' => 'Militia', 'line' => 'Two hundred people who know which end is which.', 'cost' => 3000000, 'build' => 24, 'lasts' => 504, 'rest' => 0, 'war' => 8, 'says' => 'A push in a war, for three weeks'],
    'carnival' => ['name' => 'Carnival', 'line' => 'Two days of lanterns, brass and other people\'s pockets.', 'cost' => 500000, 'build' => 6, 'lasts' => 48, 'rest' => 5, 'does' => ['crime_pay' => 4], 'trade' => ['It is carnival, and nobody is counting', 5], 'anger' => -80],
    'bread' => ['name' => 'Bread for a fortnight', 'line' => 'The city pays the baker, and the queue is shorter.', 'cost' => 1000000, 'build' => 6, 'lasts' => 336, 'rest' => 0, 'price' => ['bread', -0.10, 'The city pays part of every loaf'], 'anger' => -50],
    'grant' => ['name' => 'Company grants', 'line' => 'The same envelope in every till in the city. What they do with it is their affair.', 'cost' => 2000000, 'build' => 0, 'lasts' => 0, 'rest' => 3, 'doors' => 'firms', 'says' => 'Shared out among every company of residents here, to hire and grow'],
    'share' => ['name' => 'A share for everybody', 'line' => 'The same for each, at the side door, and no form to fill in.', 'cost' => 2000000, 'build' => 0, 'lasts' => 0, 'rest' => 3, 'doors' => 'people', 'anger' => -60, 'says' => 'Shared out among every resident who lives here'],
    'statue' => ['name' => 'A statue of the Don', 'line' => 'Bronze, on a horse. You need not have a horse.', 'cost' => 1000000, 'build' => 24, 'lasts' => 0, 'rest' => 7, 'anger' => 15, 'says' => 'It does nothing at all, for ever, with your name on it'],
];
/** What each party's Dons sign for, dearest to their hearts first, and what a temper puts before that. */
const MCC_CITY_PARTIES = ['rate' => ['grant', 'estate', 'share', 'exchange'], 'gate' => ['wall', 'police', 'militia', 'academy'], 'door' => ['exchange', 'grant', 'bread', 'estate'], 'bell' => ['stadium', 'militia', 'carnival', 'wall'], 'lamp' => ['ward', 'bread', 'carnival', 'share'], '' => ['estate', 'ward', 'academy', 'grant']];
const MCC_CITY_TEMPERS = ['proud' => 'statue', 'kind' => 'share', 'nervy' => 'wall', 'hot' => 'militia', 'cold' => 'exchange', 'sly' => 'carnival'];
/** The Twelve: what they would put a city's money into. */
const MCC_CITY_TWELVE = [
    'dutch' => ['grant', 'estate', 'wall', 'share'], 'nina' => ['academy', 'ward', 'estate', 'bread'], 'mags' => ['ward', 'carnival', 'share', 'estate'], 'jonah' => ['exchange', 'grant', 'stadium', 'statue'], 'cleo' => ['stadium', 'statue', 'carnival', 'ward'],
    'rook' => ['police', 'wall', 'militia', 'academy'], 'silas' => ['exchange', 'statue', 'grant', 'carnival'], 'vera' => ['exchange', 'grant', 'estate', 'police'], 'bram' => ['estate', 'bread', 'grant', 'wall'], 'odette' => ['carnival', 'exchange', 'statue', 'share'],
    'walt' => ['stadium', 'carnival', 'bread', 'militia'], 'ivy' => ['police', 'academy', 'exchange', 'ward'],
];

/* ---- what stands where: from a setting, no query ---- */

/** [city => [[kind, opens, until (0 for good), homes], ...]], with what is still going up. */
function city_projects_kept(): array
{
    global $set;
    $raw = (string)($set['engine_projects'] ?? '');
    if (($GLOBALS['mcc_city_kept'][0] ?? null) !== $raw) {
        $GLOBALS['mcc_city_kept'] = [$raw, $raw === '' ? [] : (json_decode($raw, true) ?: [])];
    }
    return $GLOBALS['mcc_city_kept'][1];
}

/** The kinds that are open in a city now, each once. */
function city_projects_open(int $city, ?int $now = null): array
{
    $now ??= time();
    $out = [];
    foreach (city_projects_kept()[$city] ?? [] as [$kind, $opens, $until]) {
        if (isset(MCC_CITY_PROJECTS[$kind]) && $opens <= $now && ($until === 0 || $until > $now)) {
            $out[$kind] = true;
        }
    }
    return array_keys($out);
}

/** How many homes estates have ever added to a city. */
function city_homes(int $city, ?int $now = null): int
{
    $now ??= time();
    return array_sum(array_map(fn (array $p): int => $p[1] <= $now ? (int)($p[3] ?? 0) : 0, city_projects_kept()[$city] ?? []));
}

/** Write the list again. What is over is left out, but for estates: their homes are counted for good, in one line. In the caller's transaction, or on its own. */
function city_projects_note(?int $now = null): void
{
    global $db;
    $now ??= time();
    $out = $old = [];
    foreach ($db->all('SELECT `city`, `kind`, `opens`, `until`, `homes` FROM `v4_city_projects` WHERE `until` = 0 OR `until` > ? ORDER BY `city`, `opens`, `id`', [$now]) as $p) {
        $city = (int)$p['city'];
        if (isset(MCC_CITY_PROJECTS[$p['kind']]['doors']) || ($p['kind'] === 'statue')) {
            continue;                                                    // these do nothing, now or later
        }
        if ($p['kind'] === 'estate' && (int)$p['opens'] <= $now) {
            $old[$city] = [(int)$p['opens'], ($old[$city][1] ?? 0) + (int)$p['homes']];
            continue;
        }
        $out[$city][] = [$p['kind'], (int)$p['opens'], (int)$p['until'], (int)$p['homes']];
    }
    foreach ($old as $city => [$at, $homes]) {
        $out[$city][] = ['estate', $at, 0, $homes];
    }
    $json = $out ? (string)json_encode($out) : '';
    if ($json !== (string)($GLOBALS['set']['engine_projects'] ?? '')) {
        setting_put('engine_projects', $json);
        $GLOBALS['set']['engine_projects'] = $json;
    }
}

function city_projects_bonus(int $userid, string $kind): int
{
    $by = [];
    foreach (array_keys(city_projects_kept()) as $city) {
        foreach (city_projects_open((int)$city) as $what) {
            if (isset(MCC_CITY_PROJECTS[$what]['does'][$kind])) {
                $by[(int)$city] = ($by[(int)$city] ?? 0) + MCC_CITY_PROJECTS[$what]['does'][$kind];
            }
        }
    }
    return $by ? ($by[hall_whereabouts($userid)] ?? 0) : 0;
}
bonus_provide('city_projects_bonus', 'City projects', 'cityhall.php#projects');

/** Reasons for trade in a city to be good: [[words, points], ...], for big_reasons(). No query. */
function city_projects_trade(int $city): array
{
    return array_values(array_filter(array_map(fn (string $k): ?array => MCC_CITY_PROJECTS[$k]['trade'] ?? null, city_projects_open($city))));
}

/** What they do to prices there: [good => [words => how much, as a logarithm]], for econ_troubles(). */
function city_projects_prices(int $city): array
{
    $out = [];
    foreach (city_projects_open($city) as $k) {
        if (isset(MCC_CITY_PROJECTS[$k]['price'])) {
            [$good, $much, $words] = MCC_CITY_PROJECTS[$k]['price'];
            $out[$good][$words] = $much;
        }
    }
    return $out;
}

/** How hard it pushes a front. */
function city_projects_war(int $city): int
{
    return array_sum(array_map(fn (string $k): int => MCC_CITY_PROJECTS[$k]['war'] ?? 0, city_projects_open($city)));
}

/* ---- signing for one ---- */

/** The last of each kind in every city: [city => [kind => ['at', 'opens', 'until']]]. One query, kept for the request until somebody signs. $lock: read again as it is now. */
function city_projects_last(bool $lock = false): array
{
    global $db;
    if ($lock || !isset($GLOBALS['mcc_city_last'])) {
        $GLOBALS['mcc_city_last'] = [];
        foreach ($db->all('SELECT `city`, `kind`, MAX(`at`) AS `at`, MAX(`opens`) AS `opens`, MAX(`until`) AS `until` FROM `v4_city_projects` GROUP BY `city`, `kind`' . ($lock ? ' LOCK IN SHARE MODE' : '')) as $r) {
            $GLOBALS['mcc_city_last'][(int)$r['city']][(string)$r['kind']] = ['at' => (int)$r['at'], 'opens' => (int)$r['opens'], 'until' => (int)$r['until']];
        }
    }
    return $GLOBALS['mcc_city_last'];
}

/** Why this cannot be signed for there now, or null, but for the money and the hand. $lock: inside a transaction that holds the office, so nobody else signs in this city. */
function city_project_bar(int $city, string $kind, ?int $now = null, bool $lock = false): ?string
{
    $now ??= time();
    $p = MCC_CITY_PROJECTS[$kind] ?? null;
    if ($p === null) {
        return 'That is not on the list.';
    }
    $all = city_projects_last($lock)[$city] ?? [];
    $last = $all[$kind] ?? null;
    if ($last !== null && $last['opens'] > $now) {
        return 'They are building one now.';
    }
    if ($last !== null && $p['lasts'] > 0 && $last['until'] > $now) {
        return 'The city has one. Order it again when it is done.';
    }
    if ($last !== null && $p['rest'] > 0 && $last['at'] + $p['rest'] * 86400 > $now) {
        return 'It is too soon after the last one. In ' . city_span($last['at'] + $p['rest'] * 86400 - $now) . '.';
    }
    if (isset($p['doors']) && city_project_heads($city, $kind) === 0) {
        return $p['doors'] === 'firms' ? 'There is not one company here to give it to.' : 'Nobody lives here to give it to.';
    }
    if ($p['build'] > 0 && count(array_filter($all, fn (array $x): bool => $x['opens'] > $now)) >= MCC_CITY_BUILDING) {
        return 'Three at a time is all the builders there are.';
    }
    return null;
}

/** Seconds as people say it: 5 days, 3 hours, 20 minutes. */
function city_span(int $s): string
{
    [$n, $w] = $s >= 172800 ? [round($s / 86400), 'day'] : ($s >= 5400 ? [round($s / 3600), 'hour'] : [max(1, ceil($s / 60)), 'minute']);
    return (int)$n . ' ' . $w . ((int)$n === 1 ? '' : 's');
}

/** How many doors there are for one that goes from door to door. One query for all the cities, kept for the request. $fresh: counted again, for this one. */
function city_project_heads(int $city, string $kind, bool $fresh = false): int
{
    global $db;
    $of = MCC_CITY_PROJECTS[$kind]['doors'] ?? 'people';
    if ($fresh) {
        return harrow_plan_heads($of, $city);
    }
    if (!isset($GLOBALS['mcc_city_heads'][$of])) {
        [$from, , $in] = harrow_plan_from($of);
        $GLOBALS['mcc_city_heads'][$of] = array_map(intval(...), array_column($db->all("SELECT {$in} AS `city`, COUNT(*) AS `n` FROM {$from} GROUP BY {$in}"), 'n', 'city'));
    }
    return $GLOBALS['mcc_city_heads'][$of][$city] ?? 0;
}

/** The Don signs for one, out of the fund. Null, or why not. */
function city_project_sign(int $userid, int $city, string $kind, ?int $now = null): ?string
{
    global $db;
    $now ??= time();
    $p = MCC_CITY_PROJECTS[$kind] ?? null;
    if ($p === null) {
        return 'That is not on the list.';
    }
    $why = 'Only the Don can sign for that.';
    $ok = $db->attempt(function () use ($db, $userid, $city, $kind, $p, $now, &$why): bool {
        if (hall_office($userid, $city) === null) {
            return false;
        }
        $bar = city_project_bar($city, $kind, $now, true);
        if ($bar !== null) {
            $why = $bar;
            return false;
        }
        $heads = isset($p['doors']) ? city_project_heads($city, $kind, true) : 0;
        $each = $heads > 0 ? intdiv($p['cost'], $heads) : 0;
        if (isset($p['doors']) && $each < 1) {
            $why = 'There are too many of them for that.';
            return false;
        }
        $cost = isset($p['doors']) ? $each * $heads : $p['cost'];
        if ($db->exec('UPDATE `v4_hall_fund` SET `balance` = `balance` - ?, `spent` = `spent` + ?, `works` = `works` + 1 WHERE `city` = ? AND `balance` >= ?', [$cost, $cost, $city, $p['cost']]) !== 1) {
            $why = 'The fund does not hold ' . money_formatter($p['cost']) . '.';
            return false;
        }
        $homes = isset($p['homes']) ? max(MCC_CITY_HOMES[0], intdiv((int)$db->value('SELECT COUNT(*) FROM `v4_residents` WHERE `home` = ? AND `state` = 1', [$city], 0) * MCC_CITY_HOMES[1], 100)) : 0;
        $opens = $now + $p['build'] * 3600;
        $db->insert('v4_city_projects', ['city' => $city, 'kind' => $kind, 'who' => $userid, 'cost' => $cost, 'left' => $cost, 'each' => $each, 'heads' => $heads, 'homes' => $homes, 'at' => $now, 'opens' => $opens,
            'until' => $p['lasts'] > 0 ? $opens + $p['lasts'] * 3600 : 0, 'next' => $now]);
        city_projects_note($now);
        return true;
    });
    unset($GLOBALS['mcc_city_last'], $GLOBALS['mcc_city_heads']);
    hall_state(true);
    if ($ok) {
        hall_told($userid, 'signed for ' . money_formatter($p['cost']) . ' of the city\'s money in ' . city_name($city) . ': ' . lcfirst($p['name']), $city, 3);
    }
    return $ok ? null : $why;
}

/* ---- the money goes out, and the ribbon is cut ---- */

/** Into the tills of these companies. Asked again of each, with its row held: nobody but residents is in it. Returns how many had it. In a transaction. */
function city_pays_firms(array $ids, int $each, string $line): int
{
    $n = 0;
    foreach ($ids as $id) {
        $f = firm_get($id, true);
        if ($f === null || $f['npc'] !== 1 || $f['state'] !== 'open' || !empty($f['st']['down']) || !string_firm_free($id, true)) {
            continue;
        }
        $f['till'] += $each;
        firm_book($id, ['other' => $each]);
        firm_note($id, [$line]);
        firm_save($f);
        $n++;
    }
    return $n;
}

/** Some of those who are there, not the same ones each time. */
function city_some(string $kind, int $city, int $n, int $seed): array
{
    global $db;
    [$from, $id, $in] = harrow_plan_from($kind);
    $ids = array_map(intval(...), array_column($db->all("SELECT {$id} AS `id` FROM {$from} AND {$in} = {$city} ORDER BY CRC32(CONCAT({$id}, '/{$seed}')) LIMIT {$n}"), 'id'));
    sort($ids);
    return $ids;
}

/** One project's next piece of paying. Outside a transaction, while the residents stand still. Whether there is more of it to do at once. */
function city_project_pay(int $id, ?int $now = null): bool
{
    global $db;
    $now ??= time();
    return (bool)$db->transaction(function () use ($db, $id, $now): bool {
        $p = $db->row('SELECT * FROM `v4_city_projects` WHERE `id` = ? AND `next` > 0 AND `next` <= ? FOR UPDATE', [$id, $now]);
        if ($p === null) {
            return false;
        }
        [$city, $kind, $left] = [(int)$p['city'], (string)$p['kind'], (int)$p['left']];
        $def = MCC_CITY_PROJECTS[$kind] ?? null;
        $name = city_name($city);
        $paid = 0;
        $next = 0;
        if ($def !== null && isset($def['doors'])) {
            $n = min($def['doors'] === 'firms' ? MCC_CITY_FIRM_DOORS : MCC_CITY_DOORS, intdiv($left, max(1, (int)$p['each'])));
            $ids = $n > 0 ? harrow_plan_who($def['doors'], $city, $n, (int)$p['last']) : [];
            if ($ids) {
                $had = $def['doors'] === 'firms' ? city_pays_firms($ids, (int)$p['each'], 'The city has put $' . number_format((int)$p['each']) . ' in every till in ' . $name . ', ours too.') : harrow_plan_people($ids, (int)$p['each'], 0);
                $paid = $had * (int)$p['each'];
                $next = $now;
            }
            $p['last'] = $ids ? end($ids) : (int)$p['last'];
        } elseif ($left > 0) {
            $rounds = max(1, (int)ceil(((int)$p['opens'] - $now) / MCC_CITY_PAY[0]));
            $part_now = intdiv($left, $rounds);
            $firms = city_some('firms', $city, MCC_CITY_PAY[1], $id + intdiv($now, 3600));
            $hands = city_some('people', $city, MCC_CITY_PAY[2], $id + intdiv($now, 3600));
            $part = $firms ? ($hands ? intdiv($part_now * MCC_CITY_FIRMS, 100) : $part_now) : 0;
            $each = $firms ? intdiv($part, count($firms)) : 0;
            $paid = $each > 0 ? $each * city_pays_firms($firms, $each, 'We have work from the city: ' . lcfirst($def['name'] ?? 'a building') . ', $' . number_format($each) . ' of it.') : 0;
            $wage = $hands ? intdiv($part_now - $paid, count($hands)) : 0;
            $paid += $wage > 0 ? $wage * harrow_plan_people($hands, $wage, 0) : 0;
            $next = $rounds > 1 ? $now + MCC_CITY_PAY[0] : 0;
        }
        $left -= $paid;
        if ($next === 0 && $left > 0) {                                  // what nobody was there to take
            $db->exec('UPDATE `v4_hall_fund` SET `balance` = `balance` + ?, `spent` = GREATEST(0, `spent` - ?) WHERE `city` = ?', [$left, $left, $city]);
            $left = 0;
        }
        $db->exec('UPDATE `v4_city_projects` SET `left` = ?, `last` = ?, `next` = ? WHERE `id` = ?', [$left, $p['last'], $next, $id]);
        return $next === $now;
    });
}

/** What has opened since anybody looked: people hear of it, and think what they think. */
function city_projects_open_up(int $now): int
{
    global $db;
    $n = 0;
    foreach ($db->all('SELECT `p`.*, `u`.`username`, `u`.`user_level` FROM `v4_city_projects` AS `p` LEFT JOIN `users` AS `u` ON `u`.`userid` = `p`.`who` WHERE `p`.`told` = 0 AND `p`.`opens` <= ? ORDER BY `p`.`id` LIMIT 6', [$now]) as $p) {
        $db->transaction(function () use ($db, $p, $now, &$n): void {
            if ($db->exec('UPDATE `v4_city_projects` SET `told` = 1 WHERE `id` = ? AND `told` = 0', [$p['id']]) !== 1) {
                return;
            }
            $n++;
            $def = MCC_CITY_PROJECTS[$p['kind']] ?? null;
            if ($def === null) {
                return;
            }
            [$city, $who, $name] = [(int)$p['city'], (int)$p['who'], (string)($p['username'] ?? 'Somebody')];
            $where = city_name($city);
            $anger = $def['anger'] ?? 0;
            if ($anger < 0 || ($anger > 0 && !nation_player($city))) {        // nobody marches on a player for this
                nation_anger($city, $anger);
            }
            $resident = $p['username'] !== null && (int)$p['user_level'] === 0;
            $resident && sway_give($who, $p['kind'] === 'statue' ? 12 : 8);
            $line = match (true) {
                $p['kind'] === 'statue' => "{$name} is in bronze in {$where}, twice life size and on a horse.",
                $p['kind'] === 'grant' => "Every company in {$where} has had " . money_formatter((int)$p['each']) . " from the city. {$name} signed for it.",
                $p['kind'] === 'share' => "Everybody who lives in {$where} has had " . money_formatter((int)$p['each']) . " from the city. {$name} signed for it.",
                $p['kind'] === 'estate' => number_format((int)$p['homes']) . " new homes have opened in {$where}. {$name} cut the ribbon.",
                $p['kind'] === 'militia' => "{$where} has a militia. {$name} took the salute.",
                $p['kind'] === 'carnival' => "Carnival has begun in {$where}. {$name} is paying, or at any rate the city is.",
                $p['kind'] === 'bread' => "Bread is cheaper in {$where} for a fortnight. {$name} has seen to it.",
                default => 'The new ' . lcfirst($def['name'] === 'City hospital' ? 'hospital' : ($def['name'] === 'City wall' ? 'wall' : $def['name'])) . " in {$where} is open. {$name} cut the ribbon.",
            };
            power_note('hall', 'project', $line, ['weight' => $def['cost'] >= 3000000 ? 3 : 2, 'city' => $city, 'who' => $who, 'amount' => (int)$p['cost']]);
            if ($p['username'] !== null && !$resident) {
                event_add($who, ($def['build'] > 0 ? 'It is open: ' : 'It has gone out: ') . lcfirst($def['name']) . ' in ' . e($where) . ". <a href='cityhall.php?city={$city}#projects'>City Hall</a>");
            }
        });
    }
    return $n;
}

/** All that is due: openings, then payments, for a few milliseconds. */
function city_projects_step(?int $now = null): void
{
    global $db;
    $now ??= time();
    $from = hrtime(true);
    city_projects_open_up($now);
    city_projects_note($now);
    $due = array_map(intval(...), array_column($db->all('SELECT `id` FROM `v4_city_projects` WHERE `next` > 0 AND `next` <= ? ORDER BY `next`, `id` LIMIT 12', [$now]), 'id'));
    while ($due && (hrtime(true) - $from) / 1e6 < MCC_CITY_MS) {
        $due = array_filter($due, fn (int $id): bool => city_project_pay($id, $now));      // one door in each city in turn
    }
    city_bent_step($now);
}
resident_house_step('cityprojects', 120, function (array &$m): void {
    city_projects_step();
});

/* ---- what they would like ---- */

/** One of the Twelve who is Don: what the fund could buy that they would care for, as words for cast_hall_plan(), or ''. */
function city_project_ideas(string $key, int $userid, int $city, int $fund, int $now): string
{
    $out = [];
    foreach (MCC_CITY_TWELVE[$key] ?? MCC_CITY_PARTIES[''] as $kind) {
        $p = MCC_CITY_PROJECTS[$kind];
        if ($p['cost'] <= $fund && count($out) < 3 && city_project_bar($city, $kind, $now) === null) {
            $out[] = lcfirst($p['name']) . ' ($' . number_format($p['cost']) . ')';
        }
    }
    $bent = in_array($key, MCC_BENT_TWELVE, true) && $fund >= MCC_BENT_FUND && city_bent_bar($userid, $city, $now) === null;
    return ($out ? 'the fund holds $' . number_format($fund) . ', enough for something people will remember you for: ' . implode(', ', $out) . ' (City projects, on the same page)' : '')
        . ($bent ? ($out ? '. Or ' : 'the fund holds $' . number_format($fund) . ', and ') . 'a Don could help themselves to a little of it, on the same page, and is thrown out if it is found' : '');
}

/** A resident Don with a full fund: what they do about it. In hall_resident_rule()'s transaction. The kind, 'bent', or ''. */
function city_resident_signs(int $id, int $city, string $party, string $temper, array $u, int $fund, int $now): string
{
    if ($fund >= MCC_BENT_FUND && random_int(1, 1000) <= (MCC_BENT_TEMPERS[$temper] ?? 0)) {
        $size = ['sly' => 'some', 'hot' => 'lots'][$temper] ?? 'bit';
        return resident_as($u, fn (): ?string => city_bent_take($id, $city, $size, $now)) === null ? 'bent' : '';
    }
    if ($fund < 1000000 || random_int(1, 4) > 1) {
        return '';
    }
    $likes = MCC_CITY_PARTIES[$party] ?? MCC_CITY_PARTIES[''];
    isset(MCC_CITY_TEMPERS[$temper]) && array_unshift($likes, MCC_CITY_TEMPERS[$temper]);
    foreach (array_unique($likes) as $kind) {
        if (MCC_CITY_PROJECTS[$kind]['cost'] * 5 <= $fund * 4 && city_project_bar($city, $kind, $now) === null) {      // a fifth of it stays for lamps
            if (resident_as($u, fn (): ?string => city_project_sign($id, $city, $kind, $now)) === null) {
                return $kind;
            }
        }
    }
    return '';
}
