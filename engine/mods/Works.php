<?php
declare(strict_types=1);

/**
 * LMCodes: great works. Every city has four large plots, and each of them can hold one of two things: a bridge or a lighthouse on the
 * water, a hospital wing or a night court on the hill, a theatre or a reading room on the avenue, a statue or a park in the
 * square. A fifth, on the corner, is for a drinking fountain, which a few newcomers can finish in a week or two. Somebody starts one and puts a name on it; anybody can pay towards it; it is built in three stages that take
 * days however much money there is; and when it opens it serves everybody standing in that city, for as long as somebody
 * keeps up the payments. It stands in the skyline at the top of every page (engine/Art.php adds ?w= to the picture).
 *
 * Nobody is ever paid back. This is the game's sink for late money.
 *
 * MANY HANDS. A stage takes money, building materials at what a shop asks for them (MCC_WORKS_GOODS), and shifts: MCC_WORKS_SHIFT_ENERGY
 * energy each, MCC_WORKS_SHIFTS_DAY a day for one player over all works, and at a large work no more than half of a stage, so that
 * it goes on costing money. The payment for it is thanks, a name on the brass, and the good word of the dockers at City Hall.
 *
 * SIZE. tools/dev/economy.php: a steady player earns 0.66m a day at level 50, 1.9m at 75 and 4.3m at 100, and near level 94
 * runs out of things to buy. So the smallest work, a statue, is five days' whole income at level 100, and a bridge is 82: one
 * player's season, or a fortnight for a gang. Four plots in fourteen cities take up to 9.7 billion, or 2,250 days of a level 100
 * player. Upkeep is half a percent a week: $100,000 for a statue, $1.75m for a bridge, 0.4 of a day.
 *
 * That is the price in a full city. A work is priced by how many have played in the last fortnight (works_size): one percent for each of them, from
 * MCC_WORKS_SIZE_LEAST up, fixed for good on the day the ground is broken, and its upkeep with it. The level it takes to start one goes the same
 * way. With ten players a statue is $2m, $10,000 a week, and a bridge $35m: the same number of days for each of them as in a full city. The fountain
 * is always $240,000: three newcomers doing their shifts have it paid for in eight days, with three more of building.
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
const MCC_WORKS_SIZE_LEAST = 10;           // percent of the full price, however few are playing
const MCC_WORKS_SIZE_DAYS = 14;            // who counts as playing: seen in this many days
const MCC_WORKS_LEVEL_LEAST = 15;          // to start one in the smallest city; MCC_WORKS_LEVEL in a full one
const MCC_WORKS_LEVEL_SMALL = 3;           // to start a fountain
const MCC_WORKS_SHIFT_ENERGY = 5;
const MCC_WORKS_SHIFTS_DAY = 4;            // for each player, over all the works there are
const MCC_WORKS_SHIFT_WORTH = 2500;        // dollars of the stage one shift does
const MCC_WORKS_HANDS = 50;                // the most of a stage that shifts can do at a large work, in percent
const MCC_WORKS_GOODS = ['Bag of Nails', 'Bolt of Cloth', 'Can of Oil', 'Bar of Lead', 'Box of Rivets', 'Steel Spring', 'Threaded Tube', 'Steel Plate', 'Ground Lens', 'Alloy Ingot'];
const MCC_WORKS_SITES = ['corner' => 'On the corner', 'hill' => 'On the hill', 'avenue' => 'On the avenue', 'square' => 'In the square', 'water' => 'On the water'];
/** kind => site, words, price, days for each stage, what it does while it is kept up (engine/Bonus.php). 'small' is priced the same in any city */
const MCC_WORKS = [
    'fountain' => ['site' => 'corner', 'small' => true, 'name' => 'Drinking Fountain', 'price' => 240000, 'days' => 1, 'does' => ['hospital_time' => 2], 'line' => 'Cold water, a brass cup on a chain, and everybody\'s name round the rim.'],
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
        if ($db->exec("UPDATE `v4_works` SET `state` = ?, `stage` = ?, `raised` = 0, `hands` = 0, `trouble` = '', `delay` = 0, `opened` = ?, `kept` = ?, `diary` = ? WHERE `id` = ? AND `state` = 'building' AND `stage` = ?",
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

/** Hangs on the skyline, which every page draws: one comparison unless something is due. It never says anything, so it stops no other clock. */
function works_clock(array $ir): string
{
    global $set;
    $due = (int)($set['engine_works_due'] ?? 0);
    if ($due > 0 && $due <= time()) {
        works_tick();
    }
    return '';
}

/** For a day after an opening, the skyline says so. */
function works_scene(array $ir): string
{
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
        foreach ($db->all('SELECT `g`.*, `u`.`username` FROM `v4_work_givers` AS `g` LEFT JOIN `users` AS `u` ON `u`.`userid` = `g`.`userid` WHERE `g`.`work` IN (' . implode(',', array_fill(0, count($ids), '?')) . ') AND `g`.`total` > 0 ORDER BY `g`.`total` DESC, `g`.`userid`', $ids) as $g) {
            $out[$site[$g['work']]]['givers'][] = $g;
        }
    }
    return $out;
}

/** What a work costs in all, at a size. */
function works_price(string $kind, int $size = 100): int
{
    return intdiv(MCC_WORKS[$kind]['price'] * $size, 100);
}

function works_stage_price(string $kind, int $stage, int $size = 100): int
{
    return intdiv(works_price($kind, $size) * MCC_WORKS_STAGES[$stage][1], 100);
}

/** One week's upkeep. */
function works_upkeep(string $kind, string $builder, int $size = 100): int
{
    return intdiv(works_price($kind, $size) * MCC_WORKS_UPKEEP * MCC_WORKS_BUILDERS[$builder][2], 100000);
}

/** The size of a work begun now, in percent of the full price: one for each player seen in the last fortnight. A small one is always whole. */
function works_size(string $kind = '', ?int $now = null): int
{
    if ($kind !== '' && isset(MCC_WORKS[$kind]['small'])) {
        return 100;
    }
    return once('works_size', fn (): int => max(MCC_WORKS_SIZE_LEAST, min(100, crisis_players($now ?? time(), MCC_WORKS_SIZE_DAYS))));
}

/** The level it takes to start one now. */
function works_level(string $kind): int
{
    return isset(MCC_WORKS[$kind]['small']) ? MCC_WORKS_LEVEL_SMALL
        : MCC_WORKS_LEVEL_LEAST + intdiv((MCC_WORKS_LEVEL - MCC_WORKS_LEVEL_LEAST) * (works_size() - MCC_WORKS_SIZE_LEAST), 100 - MCC_WORKS_SIZE_LEAST);
}

/** What somebody on the site says at the end of a shift. */
function works_thanks(): string
{
    $say = ['The foreman looks at your wall for some time. "It will do," he says, which he has not said since the spring.', 'You carry bricks from a pile to another pile. By the end it is clear which was the right one.',
        'Somebody shares a flask with you, and somebody else explains what was in it.', 'You mix, you carry, you hold the other end of things. Your name goes in the book, spelled nearly right.',
        'An old man tells you that you are holding the shovel wrong. He has been telling people so for forty years, and he is always right.', 'There is a line of it now, straight, about so long, that was not there this morning. That is yours.',
        'You learn eleven words for mud. The twelfth is kept for Fridays.', 'The women from the laundry put in the same hour, talked throughout, and laid twice as much.',
        'It rains on one half of the site. You are on that half. The foreman says that it is good for the mortar.', 'You find a sixpence under a flagstone and put it back. It seems to be holding something up.',
        'Your hands are finished. The rest of you is thanked, briefly, and told what time tomorrow starts.', 'A child asks what it is going to be. You tell her. She looks at it, and at you, and says that she will come back.'];
    return e($say[array_rand($say)]);
}

/** How much of the stage being raised could still be done by shifts, in dollars. */
function works_hands_left(array $w): int
{
    $price = works_stage_price($w['kind'], (int)$w['stage'], (int)$w['size']);
    $most = isset(MCC_WORKS[$w['kind']]['small']) ? $price : intdiv($price * MCC_WORKS_HANDS, 100);
    return max(0, min($price - (int)$w['raised'], $most - (int)$w['hands']));
}

/** The shifts a player has done today, at any work. */
function works_shifts_today(int $userid, ?int $now = null): int
{
    global $db;
    return (int)$db->value('SELECT `n` FROM `v4_work_shifts` WHERE `userid` = ? AND `day` = ?', [$userid, date('Y-m-d', $now ?? time())], 0);
}

/** The building materials a player is carrying: [item => ['itmname', 'have', 'worth' (each, what a shop asks)]]. */
function works_materials(int $userid): array
{
    global $db;
    return array_column($db->all('SELECT `i`.`itmid`, `i`.`itmname`, IF(`i`.`itmbuyprice` > 0, `i`.`itmbuyprice`, `i`.`itmsellprice`) AS `worth`, SUM(`v`.`inv_qty`) AS `have` FROM `inventory` AS `v` INNER JOIN `items` AS `i` ON `i`.`itmid` = `v`.`inv_itemid`
        WHERE `v`.`inv_userid` = ? AND `i`.`itmname` IN (' . implode(',', array_fill(0, count(MCC_WORKS_GOODS), '?')) . ') GROUP BY `i`.`itmid`, `i`.`itmname`, `i`.`itmbuyprice`, `i`.`itmsellprice` HAVING `have` > 0 AND `worth` > 0 ORDER BY `worth`', [$userid, ...MCC_WORKS_GOODS]), null, 'itmid');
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
function works_found(int $userid, string $kind, string $as, string $builder, ?int $now = null, int &$put = 0): ?string
{
    global $db;
    $now ??= time();
    if (!isset(MCC_WORKS[$kind]) || !isset(MCC_WORKS_BUILDERS[$builder])) {
        return 'The architect has no drawing for that.';
    }
    $site = MCC_WORKS[$kind]['site'];
    $size = works_size($kind, $now);
    $need = works_level($kind);
    $put = intdiv(works_stage_price($kind, 1, $size) * MCC_WORKS_OPENING, 100);
    $why = null;
    $named = '';
    $city = 0;
    $db->attempt(function () use ($db, $userid, $kind, $as, $builder, $now, $site, $put, $size, $need, &$why, &$named, &$city): bool {
        // the plot is taken before the player's row is held: work first, then player, as in works_do()
        $me = $db->row('SELECT `level`, `location` FROM `users` WHERE `userid` = ?', [$userid]);
        $city = (int)$me['location'];
        $name = works_names($userid, $city)[$as] ?? '';
        if ((int)$me['level'] < $need) {
            $why = 'The architect does not open the door below level ' . $need . '. You can still pay towards what others have started.';
        } elseif ($name === '') {
            $why = 'Choose the name that goes on it.';
        } elseif ($db->exec('INSERT IGNORE INTO `v4_works` (`city`, `site`, `kind`, `name`, `founder`, `builder`, `raised`, `total`, `diary`, `founded`, `size`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$city, $site, $kind, $named = "{$name} " . MCC_WORKS[$kind]['name'], $userid, $builder, $put, $put, works_diary(['diary' => ''], 'A silver spade, a photograph, and then the real spades.', $now), $now, $size]) !== 1) {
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

/** Write a payment down. Inside a transaction that holds the work's row. Stage 0 is upkeep. $kind is '' for money, 'shift', or 'goods', which are $qty of $item. */
function works_gift(int $work, int $userid, int $stage, int $amount, int $now, string $kind = '', int $item = 0, int $qty = 0): void
{
    global $db;
    $db->insert('v4_work_gifts', ['work' => $work, 'userid' => $userid, 'stage' => $stage, 'amount' => $amount, 'at' => $now, 'kind' => $kind, 'item' => $item, 'qty' => $qty]);
    $db->run('INSERT INTO `v4_work_givers` (`work`, `userid`, `total`, `shifts`, `worked`, `brought`) VALUES (?, ?, ?, ?, ?, ?)
              ON DUPLICATE KEY UPDATE `total` = `total` + VALUES(`total`), `shifts` = `shifts` + VALUES(`shifts`), `worked` = `worked` + VALUES(`worked`), `brought` = `brought` + VALUES(`brought`)',
        [$work, $userid, $amount, $kind === 'shift' ? 1 : 0, $kind === 'shift' ? $amount : 0, $kind === 'goods' ? $amount : 0]);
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
        $left = works_stage_price($w['kind'], $stage, (int)$w['size']) - (int)$w['raised'];
        if ($amount < min(MCC_WORKS_MIN, $left)) {
            return 'The clerk of works does not open the book for less than ' . money_formatter(MCC_WORKS_MIN) . '.';
        }
        $take = min($amount, $left);
        if (!trade_money($userid, -$take, 'the ' . $w['name'])) {
            return 'You do not have that much on you.';
        }
        works_gift($id, $userid, $stage, $take, $now);
        $took = $take;
        $built = works_raise($w, $take, $now);
        return null;
    });
    if ($why === null) {
        works_told($userid, $built, 'money');
    }
    return $why;
}

/** One shift: energy, for the good of the city. $done is how many the page said were done today, so the same press twice is one shift. */
function works_shift(int $userid, int $id, int $done, ?int $now = null): ?string
{
    global $db;
    $now ??= time();
    $built = null;
    $city = 0;
    $why = works_do($userid, $id, function (array $w) use ($db, $userid, $id, $done, $now, &$built, &$city): ?string {
        if ($w['state'] !== 'raising') {
            return $w['state'] === 'open' ? 'It is finished. They only want somebody to sweep, and he has a key.' : 'The builders have it now, and would rather you stood over there.';
        }
        $did = works_shifts_today($userid, $now);
        if ($did !== $done) {
            return 'That shift is in the book already.';
        }
        if ($did >= MCC_WORKS_SHIFTS_DAY) {
            return 'You have done your ' . MCC_WORKS_SHIFTS_DAY . ' for today. Your hands will thank you for stopping.';
        }
        $worth = min(MCC_WORKS_SHIFT_WORTH, works_hands_left($w));
        if ($worth < 1) {
            return 'Hands have done all that hands can do for this stage. The rest is stone, and stone wants paying for.';
        }
        if (!bar_spend($userid, 'energy', MCC_WORKS_SHIFT_ENERGY)) {
            return 'A shift takes ' . MCC_WORKS_SHIFT_ENERGY . ' energy, and you do not have it.';
        }
        $db->run('INSERT INTO `v4_work_shifts` (`userid`, `day`, `n`) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE `n` = `n` + 1', [$userid, date('Y-m-d', $now)]);
        works_gift($id, $userid, (int)$w['stage'], $worth, $now, 'shift');
        $built = works_raise($w, $worth, $now, $worth);
        $city = (int)$w['city'];
        return null;
    });
    if ($why === null) {
        hall_favour($userid, $city, 'site', $now);
        works_told($userid, $built, 'shift');
    }
    return $why;
}

/** Building materials, at what a shop asks for them. $have is how many the page said were in the pocket. $worth gets what they counted for. */
function works_bring(int $userid, int $id, int $item, int $qty, int $have, int &$worth = 0, ?int $now = null): ?string
{
    $now ??= time();
    $built = null;
    $why = works_do($userid, $id, function (array $w) use ($userid, $id, $item, $qty, $have, $now, &$worth, &$built): ?string {
        if ($w['state'] !== 'raising') {
            return 'The yard is shut until the next stage.';
        }
        $got = works_materials($userid)[$item] ?? null;
        if ($got === null) {
            return 'That is no use to a builder.';
        }
        if ((int)$got['have'] !== $have) {
            return 'What you are carrying has changed. Look again before you hand any over.';
        }
        $left = works_stage_price($w['kind'], (int)$w['stage'], (int)$w['size']) - (int)$w['raised'];
        $most = min($have, intdiv($left + (int)$got['worth'] - 1, (int)$got['worth']));
        if ($qty < 1 || $qty > $most) {
            return 'They could use between 1 and ' . number_format($most) . ' of those.';
        }
        if (!item_take($userid, $item, $qty)) {
            return 'They have to be in one pile, and not on the market.';
        }
        $worth = min($left, $qty * (int)$got['worth']);
        works_gift($id, $userid, (int)$w['stage'], $worth, $now, 'goods', $item, $qty);
        $built = works_raise($w, $worth, $now);
        return null;
    });
    if ($why === null) {
        works_told($userid, $built, 'goods');
    }
    return $why;
}

/** Put $take towards the stage, with the work's row held. If that was the last of it the builders start: returns [work, stage, trouble], or null. $hands is how much of it was a shift. */
function works_raise(array $w, int $take, int $now, int $hands = 0): ?array
{
    global $db;
    $id = (int)$w['id'];
    $stage = (int)$w['stage'];
    if ((int)$w['raised'] + $take < works_stage_price($w['kind'], $stage, (int)$w['size'])) {
        $db->exec('UPDATE `v4_works` SET `raised` = `raised` + ?, `total` = `total` + ?, `hands` = `hands` + ? WHERE `id` = ?', [$take, $take, $hands, $id]);
        return null;
    }
    $base = works_stage_seconds($w['kind'], $w['builder']);
    $trouble = random_int(1, 100) <= MCC_WORKS_BUILDERS[$w['builder']][3] ? array_rand(MCC_WORKS_TROUBLES) : '';
    $delay = $trouble === '' ? 0 : intdiv($base * MCC_WORKS_DELAY, 100);
    $line = MCC_WORKS_STAGES[$stage][0] . ' paid for. The men have started.' . ($trouble === '' ? '' : ' ' . MCC_WORKS_TROUBLES[$trouble][0] . '.');
    $db->exec("UPDATE `v4_works` SET `state` = 'building', `raised` = `raised` + ?, `total` = `total` + ?, `hands` = `hands` + ?, `until` = ?, `trouble` = ?, `delay` = ?, `diary` = ? WHERE `id` = ?", [$take, $take, $hands, $now + $base + $delay, $trouble, $delay, works_diary($w, $line, $now), $id]);
    return [$w, $stage, $trouble];
}

/** Tell the city, and the founder if there is trouble, when a stage has all it needs. */
function works_told(int $userid, ?array $built, string $with): void
{
    if ($built !== null) {
        [$w, $stage, $trouble] = $built;
        wire_post($with === 'money' ? 'money' : 'event', $userid, ['money' => 'put in the last of the money', 'shift' => 'did the last shift', 'goods' => 'brought the last of the materials'][$with] . ' for the ' . $w['name'] . ': ' . strtolower(MCC_WORKS_STAGES[$stage][0]), (int)$w['city']);
        if ($trouble !== '' && (int)$w['founder'] !== $userid) {
            event_add((int)$w['founder'], "Trouble at <a href='works.php?city={$w['city']}'>the " . e((string)$w['name']) . '</a>. ' . e(MCC_WORKS_TROUBLES[$trouble][0]) . '.');
        }
    }
}

/** What it costs to pay trouble away. */
function works_trouble_price(array $w): int
{
    return intdiv(works_stage_price($w['kind'], (int)$w['stage'], (int)$w['size']) * MCC_WORKS_TROUBLE_PRICE, 100);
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
        $cost = works_upkeep($w['kind'], $w['builder'], (int)$w['size']);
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

/** Give one payment back: money as money, materials as they were, and a shift only crossed out, since nobody can be given an afternoon back. If the stage it was for is still being raised, the stage is short by that much again. Null when done, or why not. */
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
        $db->exec('UPDATE `v4_work_givers` SET `total` = GREATEST(0, `total` - ?), `shifts` = GREATEST(0, `shifts` - ?), `worked` = GREATEST(0, `worked` - ?), `brought` = GREATEST(0, `brought` - ?) WHERE `work` = ? AND `userid` = ?',
            [$amount, $g['kind'] === 'shift' ? 1 : 0, $g['kind'] === 'shift' ? $amount : 0, $g['kind'] === 'goods' ? $amount : 0, $id, (int)$g['userid']]);
        $db->exec('UPDATE `v4_works` SET `total` = GREATEST(0, `total` - ?), `raised` = IF(`state` = \'raising\' AND `stage` = ?, GREATEST(0, `raised` - ?), `raised`), `hands` = IF(`state` = \'raising\' AND `stage` = ?, GREATEST(0, `hands` - ?), `hands`) WHERE `id` = ?', [$amount, (int)$g['stage'], $amount, (int)$g['stage'], $g['kind'] === 'shift' ? $amount : 0, $id]);
        if ($g['kind'] === 'goods') {
            item_add((int)$g['userid'], (int)$g['item'], (int)$g['qty']);
        }
        return $g['kind'] !== '' || trade_money((int)$g['userid'], $amount, 'returned by staff: the ' . $w['name']);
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
        foreach ($db->all("SELECT `userid`, `item`, SUM(`qty`) AS `qty` FROM `v4_work_gifts` WHERE `work` = ? AND `gone` = 0 AND `kind` = 'goods' GROUP BY `userid`, `item` ORDER BY `userid`, `item`", [$id]) as $g) {
            item_add((int)$g['userid'], (int)$g['item'], (int)$g['qty']);
        }
        foreach ($db->all('SELECT `userid`, SUM(IF(`kind` = \'\', `amount`, 0)) AS `sum`, COUNT(*) AS `n` FROM `v4_work_gifts` WHERE `work` = ? AND `gone` = 0 GROUP BY `userid` ORDER BY `userid`', [$id]) as $g) {
            if ((int)$g['sum'] === 0 || trade_money((int)$g['userid'], (int)$g['sum'], 'returned by staff: the ' . $w['name'])) {
                event_add((int)$g['userid'], 'The ' . e((string)$w['name']) . ' has been taken down by staff. What you put into it, in money or materials, is in your pocket.');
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
array_unshift($GLOBALS['mcc_scene_notes'], 'works_clock');
// the bunting goes behind the clocks: a note stops whatever hangs after it, and for a day it would have stopped the count at City Hall
$mcc_i = array_search('hall_scene', $GLOBALS['mcc_scene_notes'], true);
array_splice($GLOBALS['mcc_scene_notes'], $mcc_i === false ? count($GLOBALS['mcc_scene_notes']) : (int)$mcc_i, 0, ['works_scene']);
