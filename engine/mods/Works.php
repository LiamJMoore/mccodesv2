<?php
declare(strict_types=1);

/**
 * LMCodes: great works. Every city has four plots, and each plot can hold one of two things: a bridge or a lighthouse on the
 * water, a hospital wing or a night court on the hill, a theatre or a reading room on the avenue, a statue or a park in the
 * square. Somebody rich starts one and puts a name on it; anybody can pay towards it; it is built in three stages that take
 * days however much money there is; and when it opens it serves everybody standing in that city, for as long as somebody
 * keeps up the payments. It stands in the skyline at the top of every page (engine/Art.php adds ?w= to the picture).
 *
 * Nobody is ever paid back. This is the game's sink for late money.
 *
 * SIZE. tools/dev/economy.php: a steady player earns 0.66m a day at level 50, 1.9m at 75 and 4.3m at 100, and near level 94
 * runs out of things to buy. So the smallest work, a statue, is five days' whole income at level 100, and a bridge is 82: one
 * player's season, or a fortnight for a gang. Four plots in fourteen cities take up to 9.7 billion, or 2,250 days of a level 100
 * player. Upkeep is half a percent a week: $100,000 for a statue, $1.75m for a bridge, 0.4 of a day.
 *
 * What a work gives is a few percent, through bonus_provide(), beside what City Hall can buy for $40,000 for two days.
 * The list of what stands where is kept in the setting engine_works, so no page pays a query for it.
 */
const MCC_WORKS_LEVEL = 40;                // to start one. Anybody may pay towards it
const MCC_WORKS_MIN = 1000;                // the least anybody can give
const MCC_WORKS_OPENING = 10;              // percent of the first stage, put down by whoever starts it
const MCC_WORKS_STAGES = [1 => ['Foundations', 30], 2 => ['Walls and iron', 45], 3 => ['Finishing', 25]];     // name, percent of the price
const MCC_WORKS_UPKEEP = 5;                // thousandths of the price, a week
const MCC_WORKS_KEPT_FREE = 28;            // days of upkeep that come with a new work
const MCC_WORKS_KEPT_MOST = 70;            // days ahead it can be paid
const MCC_WORKS_PLAQUE = 100000;           // given in all, to have it on your profile
const MCC_WORKS_NAMES_ON_PLAQUE = 12;
const MCC_WORKS_SITES = ['hill' => 'On the hill', 'avenue' => 'On the avenue', 'square' => 'In the square', 'water' => 'On the water'];
/** kind => site, words, price, days for each stage, what it does while it is kept up (engine/Bonus.php) */
const MCC_WORKS = [
    'bridge' => ['site' => 'water', 'name' => 'Bridge', 'price' => 350000000, 'days' => 10, 'does' => ['job_pay' => 5, 'heist_pay' => 5, 'crime_pay' => 3], 'line' => 'Two towers, nine hundred lamps, and a quicker way out of everywhere.'],
    'light' => ['site' => 'water', 'name' => 'Lighthouse', 'price' => 160000000, 'days' => 7, 'does' => ['jail_time' => 6, 'heist_success' => 1], 'line' => 'It shows honest ships where the rocks are. The other sort know already.'],
    'hospital' => ['site' => 'hill', 'name' => 'Hospital Wing', 'price' => 180000000, 'days' => 7, 'does' => ['hospital_time' => 15], 'line' => 'Sixty beds, a lift that works, and a side door that does not ask.'],
    'court' => ['site' => 'hill', 'name' => 'Night Court', 'price' => 140000000, 'days' => 6, 'does' => ['jail_time' => 14], 'line' => 'Justice until four in the morning. Later if the judge is winning.'],
    'theatre' => ['site' => 'avenue', 'name' => 'Theatre', 'price' => 120000000, 'days' => 6, 'does' => ['mug_pay' => 6, 'crime_pay' => 2], 'line' => 'Twelve hundred people looking the same way, with their coats somewhere else.'],
    'library' => ['site' => 'avenue', 'name' => 'Reading Room', 'price' => 90000000, 'days' => 5, 'does' => ['exp_gain' => 4], 'line' => 'Warm, dry and silent, with a dome so you feel watched.'],
    'park' => ['site' => 'square', 'name' => 'Gardens', 'price' => 45000000, 'days' => 4, 'does' => ['gym_gain' => 3, 'hospital_time' => 3], 'line' => 'Forty elms and a bandstand. The band costs extra.'],
    'statue' => ['site' => 'square', 'name' => 'Statue', 'price' => 20000000, 'days' => 3, 'does' => ['fight_guard' => 2], 'line' => 'Bronze, twice life size, and a great deal more respectable.'],
];
/** Who builds it: days and upkeep in percent of the usual, and the chance in percent that a stage meets trouble. */
const MCC_WORKS_BUILDERS = [
    'guild' => ['The Old Guild', 150, 70, 25, 'Slow, proud, sober until noon. What they build stays built.'],
    'firm' => ['Harker and Daughters', 100, 100, 45, 'A yard, a crane, a telephone somebody answers.'],
    'cousins' => ['Somebody\'s Cousins', 70, 130, 80, 'Quick. Do not lean on anything for a week.'],
];
const MCC_WORKS_DELAY = 40;                // percent added to a stage's days by trouble nobody deals with
const MCC_WORKS_TROUBLE_PRICE = 3;         // percent of the stage, to pay it away
const MCC_WORKS_TROUBLE_HEAT = 22;         // or the heat it brings, to talk it away
const MCC_WORKS_TROUBLES = [
    'strike' => ['The men have sat down', 'They want what they were promised, and somebody promised them a great deal.', 'Pay what was promised', 'Have a word with whoever promised it'],
    'bones' => ['They have dug up bones', 'Old ones, says the foreman. Fairly old. He would like to be told how old.', 'Pay for a decent burial', 'Move them yourself, tonight'],
    'steel' => ['The steel has gone missing', 'Forty tons of it. Nobody saw anything, and they did not see it very loudly.', 'Buy it back', 'Go and find who has it'],
    'permit' => ['The permit is for a hat shop', 'The inspector has read it aloud, twice, and is enjoying himself.', 'Pay for a new permit', 'Visit the inspector at home'],
    'water' => ['Water is coming in', 'It is not clear from where. The pump has been stolen, which is related.', 'Buy two pumps', 'Ask around about a pump'],
    'ghost' => ['Nobody will work after dark', 'A lamp has been seen where there is no floor to stand on.', 'Pay double after dark', 'Sit up with a lamp and a bat'],
    'rival' => ['Somebody else wants the plot', 'They sent a letter, then a brick, with the same signature.', 'Buy them out', 'Return the brick'],
    'crane' => ['The crane has fallen in love', 'It has leaned on the building next door since Tuesday and will not be moved.', 'Hire a second crane', 'Borrow one that is not for hire'],
];
$GLOBALS['mcc_works_kept'] ??= null;

// ---- what stands where: from the settings, no query -----------------------------------------------------------------------

/** [city => [site => [kind, how far it has got: 0 to 3, or 4 when open, the time its upkeep ends, when it opened]]]. */
function works_standing(): array
{
    global $set;
    $raw = (string)($set['engine_works'] ?? '');
    if (($GLOBALS['mcc_works_kept'][0] ?? null) !== $raw) {
        $GLOBALS['mcc_works_kept'] = [$raw, $raw === '' ? [] : (json_decode($raw, true) ?: [])];
    }
    return $GLOBALS['mcc_works_kept'][1];
}

function works_bonus(int $userid, string $kind): int
{
    $now = time();
    $by = [];
    foreach (works_standing() as $city => $sites) {
        foreach ($sites as [$what, $far, $kept]) {
            if ($far === 4 && $kept > $now && isset(MCC_WORKS[$what]['does'][$kind])) {
                $by[(int)$city] = ($by[(int)$city] ?? 0) + MCC_WORKS[$what]['does'][$kind];
            }
        }
    }
    return $by ? ($by[hall_whereabouts($userid)] ?? 0) : 0;
}

/** The works in a city as one word for the address of its picture: "bridge4-park2". '' for none. */
function works_mark(int $city): string
{
    $out = [];
    foreach (works_standing()[$city] ?? [] as [$kind, $far]) {
        $out[] = $kind . $far;
    }
    return implode('-', $out);
}

/** Write the list again after any change, and when next something is due. One request at a time, each reading what is there now. */
function works_note(): void
{
    global $db, $set;
    if ((int)$db->value("SELECT GET_LOCK(CONCAT('mcc_works', '_', LEFT(MD5(DATABASE()), 16)), 10)") !== 1) {
        return;
    }
    try {
        $out = [];
        $due = [];
        $now = time();
        foreach ($db->all('SELECT `city`, `site`, `kind`, `state`, `stage`, `until`, `kept`, `shut`, `opened` FROM `v4_works` ORDER BY `city`, `site`') as $w) {
            $open = $w['state'] === 'open';
            $out[(int)$w['city']][$w['site']] = [$w['kind'], $open ? 4 : (int)$w['stage'] - ($w['state'] === 'raising' ? 1 : 0), (int)$w['kept'], (int)$w['opened']];
            $due[] = $w['state'] === 'building' ? (int)$w['until'] : ($open && (int)$w['shut'] === 0 ? (int)$w['kept'] : 0);
        }
        $due = array_filter($due);
        foreach (['engine_works' => $out ? json_encode($out) : '', 'engine_works_due' => (string)($due ? min($due) : 0)] as $k => $v) {
            $db->exec('UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = ?', [$v, $k]);
            $set[$k] = $v;
        }
    } finally {
        $db->run("SELECT RELEASE_LOCK(CONCAT('mcc_works', '_', LEFT(MD5(DATABASE()), 16)))");
    }
}

/** Whatever time has done: stages finished, works opened, works shut for want of upkeep. Each happens once, whoever is looking. */
function works_tick(?int $now = null): int
{
    global $db;
    $now ??= time();
    $n = 0;
    foreach ($db->all("SELECT * FROM `v4_works` WHERE (`state` = 'building' AND `until` <= ?) OR (`state` = 'open' AND `shut` = 0 AND `kept` <= ?)", [$now, $now]) as $w) {
        $id = (int)$w['id'];
        $city = city_name((int)$w['city']);
        if ($w['state'] === 'open') {
            if ($db->exec("UPDATE `v4_works` SET `shut` = 1, `diary` = ? WHERE `id` = ? AND `shut` = 0 AND `kept` = ?", [works_diary($w, 'Nobody paid the upkeep. The doors are chained.', $now), $id, (int)$w['kept']]) === 1) {
                wire_post('event', 0, "The {$w['name']} in {$city} is shut. Nobody has paid for its upkeep.", (int)$w['city']);
                $n++;
            }
            continue;
        }
        $stage = (int)$w['stage'];
        $last = $stage === count(MCC_WORKS_STAGES);
        $line = $last ? 'Opened, with a band and a ribbon. The scissors were stolen.' : MCC_WORKS_STAGES[$stage][0] . ' finished.';
        if ($db->exec("UPDATE `v4_works` SET `state` = ?, `stage` = ?, `raised` = 0, `trouble` = '', `delay` = 0, `opened` = ?, `kept` = ?, `diary` = ? WHERE `id` = ? AND `state` = 'building' AND `stage` = ?",
            [$last ? 'open' : 'raising', $last ? $stage : $stage + 1, $last ? $now : 0, $last ? $now + MCC_WORKS_KEPT_FREE * 86400 : 0, works_diary($w, $line, $now), $id, $stage]) !== 1) {
            continue;
        }
        $n++;
        if ($last) {
            wire_post('event', 0, "The {$w['name']} has opened in {$city}. " . ucfirst(implode(', ', array_column(hall_effects(MCC_WORKS[$w['kind']]['does']), 1))) . ' for everybody there.', (int)$w['city']);
            foreach ($db->all('SELECT `userid` FROM `v4_work_givers` WHERE `work` = ? ORDER BY `total` DESC LIMIT 200', [$id]) as $g) {
                event_add((int)$g['userid'], "<a href='works.php?city={$w['city']}'>The " . e((string)$w['name']) . '</a> is open, and you paid for part of it. Go and stand on it.');
            }
        } else {
            event_add((int)$w['founder'], "<a href='works.php?city={$w['city']}'>The " . e((string)$w['name']) . '</a>: ' . strtolower(MCC_WORKS_STAGES[$stage][0]) . ' finished. The builders are waiting for the money for the next stage.');
        }
    }
    works_note();
    return $n;
}

/** The site diary with a line added, newest first, as it is stored. */
function works_diary(array $w, string $line, int $now): string
{
    $d = json_decode((string)$w['diary'], true) ?: [];
    array_unshift($d, [$now, $line]);
    return (string)json_encode(array_slice($d, 0, 14));
}

/** Hangs on the skyline, which every page draws: one comparison unless something is due. For a day after an opening, it says so there. */
function works_scene(array $ir): string
{
    global $set;
    $due = (int)($set['engine_works_due'] ?? 0);
    if ($due > 0 && $due <= time()) {
        works_tick();
    }
    foreach (works_standing()[(int)$ir['location']] ?? [] as [$kind, $far, , $opened]) {
        if ($far === 4 && $opened > time() - 86400) {
            return "<a href='works.php'>Bunting everywhere</a>. The new " . strtolower(MCC_WORKS[$kind]['name']) . ' is open';
        }
    }
    return '';
}

// ---- reading -----------------------------------------------------------------------------------------------------------------

/** The works of one city by site, each with the names on its plaque. Two queries. */
function works_of_city(int $city): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT `w`.*, `u`.`username` FROM `v4_works` AS `w` LEFT JOIN `users` AS `u` ON `u`.`userid` = `w`.`founder` WHERE `w`.`city` = ?', [$city]) as $w) {
        $out[$w['site']] = $w + ['givers' => []];
    }
    if ($out) {
        $ids = array_map('intval', array_column($out, 'id'));
        $site = array_column($out, 'site', 'id');
        foreach ($db->all('SELECT `g`.`work`, `g`.`userid`, `g`.`total`, `u`.`username` FROM `v4_work_givers` AS `g` LEFT JOIN `users` AS `u` ON `u`.`userid` = `g`.`userid` WHERE `g`.`work` IN (' . implode(',', array_fill(0, count($ids), '?')) . ') AND `g`.`total` > 0 ORDER BY `g`.`total` DESC, `g`.`userid`', $ids) as $g) {
            $out[$site[$g['work']]]['givers'][] = $g;
        }
    }
    return $out;
}

function works_stage_price(string $kind, int $stage): int
{
    return intdiv(MCC_WORKS[$kind]['price'] * MCC_WORKS_STAGES[$stage][1], 100);
}

/** One week's upkeep. */
function works_upkeep(string $kind, string $builder): int
{
    return intdiv(MCC_WORKS[$kind]['price'] * MCC_WORKS_UPKEEP * MCC_WORKS_BUILDERS[$builder][2], 100000);
}

function works_stage_seconds(string $kind, string $builder): int
{
    return intdiv(MCC_WORKS[$kind]['days'] * 86400 * MCC_WORKS_BUILDERS[$builder][1], 100);
}

/** The names a player could put on a work: [key => name]. They are chosen, not typed, so there is nothing to moderate. */
function works_names(int $userid, int $city): array
{
    global $db;
    $u = $db->row('SELECT `u`.`username`, `g`.`gangNAME` FROM `users` AS `u` LEFT JOIN `gangs` AS `g` ON `g`.`gangID` = `u`.`gang` WHERE `u`.`userid` = ?', [$userid]);
    $plain = fn (?string $s): string => substr(trim(html_entity_decode(strip_tags((string)$s), ENT_QUOTES, 'ISO-8859-1')), 0, 40);
    return array_filter(['me' => $plain($u['username'] ?? ''), 'family' => family_of($userid)['name'] ?? '', 'gang' => $plain($u['gangNAME'] ?? ''), 'city' => $plain(city_name($city))]);
}

/** Who is Don of a city this week, or 0. City Hall keeps it. */
function works_don(int $city): int
{
    return hall_state()[$city]['don'] ?? 0;
}

// ---- doing ---------------------------------------------------------------------------------------------------------------------

/** Start a work on an empty plot in the city the player is in, with the opening payment. Null when started, or why not. */
function works_found(int $userid, string $kind, string $as, string $builder, ?int $now = null): ?string
{
    global $db;
    $now ??= time();
    if (!isset(MCC_WORKS[$kind]) || !isset(MCC_WORKS_BUILDERS[$builder])) {
        return 'The architect has no drawing for that.';
    }
    $site = MCC_WORKS[$kind]['site'];
    $put = intdiv(works_stage_price($kind, 1) * MCC_WORKS_OPENING, 100);
    $why = null;
    $named = '';
    $city = 0;
    $db->attempt(function () use ($db, $userid, $kind, $as, $builder, $now, $site, $put, &$why, &$named, &$city): bool {
        // the plot is taken before the player's row is held: work first, then player, as in works_do()
        $me = $db->row('SELECT `level`, `location` FROM `users` WHERE `userid` = ?', [$userid]);
        $city = (int)$me['location'];
        $name = works_names($userid, $city)[$as] ?? '';
        if ((int)$me['level'] < MCC_WORKS_LEVEL) {
            $why = 'The architect does not open the door below level ' . MCC_WORKS_LEVEL . '. You can still pay towards what others have started.';
        } elseif ($name === '') {
            $why = 'Choose the name that goes on it.';
        } elseif ($db->exec('INSERT IGNORE INTO `v4_works` (`city`, `site`, `kind`, `name`, `founder`, `builder`, `raised`, `total`, `diary`, `founded`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$city, $site, $kind, $named = "{$name} " . MCC_WORKS[$kind]['name'], $userid, $builder, $put, $put, works_diary(['diary' => ''], 'A silver spade, a photograph, and then the real spades.', $now), $now]) !== 1) {
            $why = 'Somebody has that plot already.';
        } else {
            $id = (int)$db->prepared_insert_id;
            if (trade_money($userid, -$put, 'started the ' . $named)) {
                works_gift($id, $userid, 1, $put, $now);
                return true;
            }
            $why = 'It takes ' . money_formatter($put) . ' to put the spade in.';
        }
        return false;
    });
    if ($why === null) {
        wire_post('event', $userid, 'has broken ground in ' . city_name($city) . " for the {$named}", $city);
        works_note();
    }
    return $why;
}

/** Write a payment down. Inside a transaction that holds the work's row. Stage 0 is upkeep. */
function works_gift(int $work, int $userid, int $stage, int $amount, int $now): void
{
    global $db;
    $db->insert('v4_work_gifts', ['work' => $work, 'userid' => $userid, 'stage' => $stage, 'amount' => $amount, 'at' => $now]);
    $db->run('INSERT INTO `v4_work_givers` (`work`, `userid`, `total`) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `total` = `total` + VALUES(`total`)', [$work, $userid, $amount]);
}

/**
 * Everything that changes a work goes through here: its row is held, then the player's, always in that order. $work gets the
 * work's row and the player's, and returns null when it worked or a sentence saying why not, in which case nothing is kept.
 */
function works_do(int $userid, int $id, callable $work): ?string
{
    global $db;
    $why = 'There is no such work.';
    $db->attempt(function () use ($db, $userid, $id, $work, &$why): bool {
        $w = $db->row('SELECT * FROM `v4_works` WHERE `id` = ? FOR UPDATE', [$id]);
        $me = $db->row('SELECT `level`, `location`, `money` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        if ($w === null || $me === null) {
            return false;
        }
        $why = (int)$me['location'] !== (int)$w['city'] ? 'You have to be in ' . e(city_name((int)$w['city'])) . ' for that.' : $work($w, $me);
        return $why === null;
    });
    if ($why === null) {
        works_note();
    }
    return $why;
}

/** Pay towards the stage being raised. More than it needs is not taken: $took is what was. */
function works_give(int $userid, int $id, int $amount, int &$took = 0, ?int $now = null): ?string
{
    global $db;
    $now ??= time();
    $built = null;
    $why = works_do($userid, $id, function (array $w) use ($db, $userid, $id, $amount, $now, &$took, &$built): ?string {
        if ($w['state'] !== 'raising') {
            return 'It does not need money at the moment. It needs time.';
        }
        $stage = (int)$w['stage'];
        $left = works_stage_price($w['kind'], $stage) - (int)$w['raised'];
        if ($amount < min(MCC_WORKS_MIN, $left)) {
            return 'The clerk of works does not open the book for less than ' . money_formatter(MCC_WORKS_MIN) . '.';
        }
        $take = min($amount, $left);
        if (!trade_money($userid, -$take, 'the ' . $w['name'])) {
            return 'You do not have that much on you.';
        }
        works_gift($id, $userid, $stage, $take, $now);
        $took = $take;
        if ($take < $left) {
            $db->exec('UPDATE `v4_works` SET `raised` = `raised` + ?, `total` = `total` + ? WHERE `id` = ?', [$take, $take, $id]);
            return null;
        }
        $base = works_stage_seconds($w['kind'], $w['builder']);
        $trouble = random_int(1, 100) <= MCC_WORKS_BUILDERS[$w['builder']][3] ? array_rand(MCC_WORKS_TROUBLES) : '';
        $delay = $trouble === '' ? 0 : intdiv($base * MCC_WORKS_DELAY, 100);
        $line = MCC_WORKS_STAGES[$stage][0] . ' paid for. The men have started.' . ($trouble === '' ? '' : ' ' . MCC_WORKS_TROUBLES[$trouble][0] . '.');
        $db->exec("UPDATE `v4_works` SET `state` = 'building', `raised` = `raised` + ?, `total` = `total` + ?, `until` = ?, `trouble` = ?, `delay` = ?, `diary` = ? WHERE `id` = ?", [$take, $take, $now + $base + $delay, $trouble, $delay, works_diary($w, $line, $now), $id]);
        $built = [$w, $stage, $trouble];
        return null;
    });
    if ($why === null && $built !== null) {
        [$w, $stage, $trouble] = $built;
        wire_post('money', $userid, 'put in the last of the money for the ' . $w['name'] . ': ' . strtolower(MCC_WORKS_STAGES[$stage][0]), (int)$w['city']);
        if ($trouble !== '' && (int)$w['founder'] !== $userid) {
            event_add((int)$w['founder'], "Trouble at <a href='works.php?city={$w['city']}'>the " . e((string)$w['name']) . '</a>. ' . e(MCC_WORKS_TROUBLES[$trouble][0]) . '.');
        }
    }
    return $why;
}

/** What it costs to pay trouble away. */
function works_trouble_price(array $w): int
{
    return intdiv(works_stage_price($w['kind'], (int)$w['stage']) * MCC_WORKS_TROUBLE_PRICE, 100);
}

/** Deal with the trouble at a site: 'pay' for it, or have a 'word', which the police will hear about. The lost days come back. */
function works_settle(int $userid, int $id, string $how, ?int $now = null): ?string
{
    global $db;
    $now ??= time();
    $why = works_do($userid, $id, function (array $w) use ($db, $userid, $id, $how, $now): ?string {
        if ($w['state'] !== 'building' || $w['trouble'] === '' || !in_array($how, ['pay', 'word'], true)) {
            return 'Somebody has dealt with it.';
        }
        if ((int)$db->value('SELECT `total` FROM `v4_work_givers` WHERE `work` = ? AND `userid` = ?', [$id, $userid], 0) < MCC_WORKS_MIN) {
            return 'The foreman only talks to people who have put money in.';
        }
        if ($how === 'pay') {
            $cost = works_trouble_price($w);
            if (!trade_money($userid, -$cost, 'trouble at the ' . $w['name'])) {
                return 'It takes ' . money_formatter($cost) . ' to make that go away.';
            }
            works_gift($id, $userid, (int)$w['stage'], $cost, $now);
        }
        $line = $how === 'pay' ? MCC_WORKS_TROUBLES[$w['trouble']][2] . ': done.' : 'Somebody had a word. Nobody saw who.';
        $db->exec("UPDATE `v4_works` SET `until` = GREATEST(?, `until` - `delay`), `trouble` = '', `delay` = 0, `total` = `total` + ?, `diary` = ? WHERE `id` = ?", [$now, $how === 'pay' ? works_trouble_price($w) : 0, works_diary($w, $line, $now), $id]);
        return null;
    });
    if ($why === null && $how === 'word') {
        heat_add($userid, MCC_WORKS_TROUBLE_HEAT, 'settled something at a building site');
    }
    return $why;
}

/** Pay a week's upkeep, out of your pocket or, for the Don of the city, out of the city fund. $kept is the date the page showed. */
function works_keep(int $userid, int $id, bool $fund, int $kept, ?int $now = null): ?string
{
    global $db;
    $now ??= time();
    $opened = null;
    $why = works_do($userid, $id, function (array $w) use ($db, $userid, $id, $fund, $kept, $now, &$opened): ?string {
        if ($w['state'] !== 'open' || (int)$w['kept'] !== $kept) {
            return 'Somebody has just paid a week. Look again before you pay another.';
        }
        $days = !$fund && family_has($userid, 'patrons') ? 10 : 7;
        $to = max($now, (int)$w['kept']) + $days * 86400;
        if ($to > $now + MCC_WORKS_KEPT_MOST * 86400) {
            return 'It is paid for as far ahead as the clerk will write.';
        }
        $cost = works_upkeep($w['kind'], $w['builder']);
        if ($fund) {
            if (hall_office($userid, (int)$w['city']) === null) {
                return 'Only the Don can sign on the city fund.';
            }
            if ($db->exec('UPDATE `v4_hall_fund` SET `balance` = `balance` - ?, `spent` = `spent` + ? WHERE `city` = ? AND `balance` >= ?', [$cost, $cost, (int)$w['city'], $cost]) !== 1) {
                return 'The city fund does not hold ' . money_formatter($cost) . '.';
            }
        } else {
            if (!trade_money($userid, -$cost, 'upkeep of the ' . $w['name'])) {
                return 'A week costs ' . money_formatter($cost) . ', and you do not have it on you.';
            }
            works_gift($id, $userid, 0, $cost, $now);
        }
        $shut = (int)$w['shut'] === 1;
        $db->exec('UPDATE `v4_works` SET `kept` = ?, `shut` = 0, `total` = `total` + ?, `diary` = ? WHERE `id` = ?', [$to, $cost, $shut ? works_diary($w, 'The chains are off. Somebody paid.', $now) : $w['diary'], $id]);
        $opened = $shut ? $w : null;
        return null;
    });
    if ($why === null && $opened !== null) {
        wire_post('event', $userid, "has paid to open the {$opened['name']} again", (int)$opened['city']);
    }
    return $why;
}

// ---- for staff -------------------------------------------------------------------------------------------------------------------

/** Give one payment back. If the stage it was for is still being raised, the stage is short by that much again. Null when done, or why not. */
function works_refund(int $gift): ?string
{
    global $db;
    $id = (int)$db->value('SELECT `work` FROM `v4_work_gifts` WHERE `id` = ?', [$gift], 0);
    $ok = $db->attempt(function () use ($db, $gift, $id): bool {
        $w = $db->row('SELECT * FROM `v4_works` WHERE `id` = ? FOR UPDATE', [$id]);
        $g = $db->row('SELECT * FROM `v4_work_gifts` WHERE `id` = ? AND `gone` = 0 FOR UPDATE', [$gift]);
        if ($w === null || $g === null) {
            return false;
        }
        $amount = (int)$g['amount'];
        $db->exec('UPDATE `v4_work_gifts` SET `gone` = 1 WHERE `id` = ?', [$gift]);
        $db->exec('UPDATE `v4_work_givers` SET `total` = GREATEST(0, `total` - ?) WHERE `work` = ? AND `userid` = ?', [$amount, $id, (int)$g['userid']]);
        $db->exec('UPDATE `v4_works` SET `total` = GREATEST(0, `total` - ?), `raised` = IF(`state` = \'raising\' AND `stage` = ?, GREATEST(0, `raised` - ?), `raised`) WHERE `id` = ?', [$amount, (int)$g['stage'], $amount, $id]);
        return trade_money((int)$g['userid'], $amount, 'returned by staff: the ' . $w['name']);
    });
    return $ok ? null : 'That payment has been returned already, or its player is gone.';
}

/** Take a work down and return every payment made towards it. Returns how many were returned, or why not. */
function works_remove(int $id): int|string
{
    global $db;
    $n = 0;
    $ok = $db->attempt(function () use ($db, $id, &$n): bool {
        $n = 0;
        $w = $db->row('SELECT * FROM `v4_works` WHERE `id` = ? FOR UPDATE', [$id]);
        if ($w === null) {
            return false;
        }
        foreach ($db->all('SELECT `userid`, SUM(`amount`) AS `sum`, COUNT(*) AS `n` FROM `v4_work_gifts` WHERE `work` = ? AND `gone` = 0 GROUP BY `userid` ORDER BY `userid`', [$id]) as $g) {
            if (trade_money((int)$g['userid'], (int)$g['sum'], 'returned by staff: the ' . $w['name'])) {
                event_add((int)$g['userid'], 'The ' . e((string)$w['name']) . ' has been taken down by staff. What you paid towards it is in your pocket.');
            }
            $n += (int)$g['n'];
        }
        $db->exec('UPDATE `v4_work_gifts` SET `gone` = 1 WHERE `work` = ?', [$id]);
        $db->exec('DELETE FROM `v4_work_givers` WHERE `work` = ?', [$id]);
        return $db->exec('DELETE FROM `v4_works` WHERE `id` = ?', [$id]) === 1;
    });
    works_note();
    return $ok ? $n : 'That work is gone already.';
}

bonus_provide('works_bonus', 'What the city has built', 'works.php');
$GLOBALS['mcc_scene_notes'] ??= [];
array_unshift($GLOBALS['mcc_scene_notes'], 'works_scene');
