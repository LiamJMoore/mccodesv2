<?php
declare(strict_types=1);

/**
 * Daily missions: three jobs a day, each paying on completion, with a bonus for finishing all three.
 *
 * Each player gets one easy, one middling and one hard, drawn from the list below when they first turn up, and only
 * from what they can do that day: at their level, in the city they are standing in, with what they own. The draw is
 * made once and kept. A mission nobody fancies can be handed back for another, once a day.
 *
 * The work that takes an evening or a week is asked for too (from 'prowl' down in the list), but only of somebody who has opened
 * that part of the game already, and only on a day when there is something in it for them to do.
 *
 * Pay is a share of a day's work (engine/mods/Payday.php). With the daily reward, a player who finishes three in five
 * takes home about two thirds of what crime pays them, and one who finishes everything about nine tenths.
 *
 * 'stat' is a counter from engine/Progress.php. 'targets' are the easy, medium and hard versions; 0 means it is never
 * given at that size. 'text' has {n} where the number goes and 'one' is the wording when the number is 1. 'href' is
 * where it is done. Add a line to add a mission. It may also have:
 *   'level'  the lowest level it is given at          'page'   a page that has to be installed
 *   'share'  targets are percent of a day's work, and shown as money
 *   'load'   targets are money for each thing the player can carry (engine/mods/Trade.php)
 *   'first'  given only in the day's first draw: it has a daily limit of its own, which may be used up later on
 *   'times'  counts how often the thing happened, not how much (one hit, whatever its damage)
 *   'like'   never given on the same day as this other one
 *   'plain'  one of these is the easy one for somebody at the start who has never finished a mission: it can be done at home, on the first day
 *   'needs'  a fact from mission_facts(): how many of the thing there are today. The target is never more than that.
 *   'retired' no longer given; kept so that one handed out earlier still reads properly
 */
const MCC_MISSIONS = [
    'crimes' => ['stat' => 'crimes', 'targets' => [3, 8, 15], 'plain' => true, 'text' => 'Commit {n} successful crimes', 'one' => 'Commit a successful crime', 'href' => 'criminal.php', 'icon' => 'mask', 'like' => 'takings'],
    'takings' => ['stat' => 'crime_money', 'targets' => [15, 35, 60], 'share' => true, 'text' => 'Make {n} from crimes', 'one' => 'Make {n} from crimes', 'href' => 'criminal.php', 'icon' => 'bank', 'like' => 'crimes'],
    'gym' => ['stat' => 'gym', 'targets' => [10, 25, 50], 'plain' => true, 'text' => 'Train {n} times in the gym', 'one' => 'Train once in the gym', 'href' => 'gym.php', 'icon' => 'dumbbell'],
    'shop' => ['stat' => 'shop_buy', 'targets' => [2, 0, 0], 'plain' => true, 'text' => 'Buy {n} items from a shop', 'one' => 'Buy an item from a shop', 'href' => 'shops.php', 'icon' => 'bag', 'needs' => 'shops'],
    'fights' => ['stat' => 'fights_won', 'targets' => [1, 2, 3], 'text' => 'Win {n} fights', 'one' => 'Win a fight', 'href' => 'battletent.php', 'icon' => 'fist', 'needs' => 'rivals'],
    'bounties' => ['stat' => 'bounties', 'targets' => [0, 1, 0], 'text' => 'Collect {n} bounties', 'one' => 'Collect a bounty', 'href' => 'bounties.php', 'icon' => 'crosshair', 'needs' => 'bounties'],
    'crafted' => ['stat' => 'crafted', 'targets' => [1, 2, 0], 'text' => 'Craft {n} items', 'one' => 'Craft an item', 'href' => 'craft.php', 'icon' => 'hammer', 'needs' => 'recipes'],
    'heist' => ['stat' => 'heists', 'targets' => [0, 0, 1], 'text' => 'Pull off {n} heists', 'one' => 'Pull off a heist', 'href' => 'heist.php', 'icon' => 'vault', 'page' => 'heist.php', 'level' => 2],
    'wanted' => ['stat' => 'boss_damage', 'targets' => [1, 3, 6], 'times' => true, 'text' => 'Land {n} hits on the Most Wanted', 'one' => 'Land a hit on the Most Wanted', 'href' => 'wanted.php', 'icon' => 'crosshair', 'page' => 'wanted.php', 'first' => true, 'needs' => 'boss'],
    'trade' => ['stat' => 'trade_profit', 'targets' => [0, 100, 250], 'load' => true, 'text' => 'Clear {n} profit carrying goods between cities', 'one' => 'Clear {n} profit carrying goods between cities', 'href' => 'trade.php', 'icon' => 'crate', 'level' => 5, 'needs' => 'elsewhere'],
    'errands' => ['stat' => 'errands', 'targets' => [1, 3, 0], 'text' => 'Have your outfit run {n} errands', 'one' => 'Have your outfit run an errand', 'href' => 'outfit.php', 'icon' => 'users', 'page' => 'outfit.php', 'needs' => 'outfit'],
    'barrels' => ['stat' => 'barrels', 'targets' => [1, 2, 0], 'text' => 'Sell {n} barrels', 'one' => 'Sell a barrel', 'href' => 'still.php', 'icon' => 'barrel', 'page' => 'still.php', 'needs' => 'barrels'],
    'story' => ['stat' => 'story', 'targets' => [0, 1, 0], 'text' => 'Finish {n} chapters of the story', 'one' => 'Finish a chapter of the story', 'href' => 'story.php', 'icon' => 'book', 'page' => 'story.php', 'needs' => 'chapter'],
    'cars' => ['stat' => 'cars_stolen', 'targets' => [0, 1, 2], 'text' => 'Steal {n} cars', 'one' => 'Steal a car', 'href' => 'motors.php', 'icon' => 'car', 'page' => 'motors.php', 'level' => 3, 'first' => true],
    'relics' => ['stat' => 'relics', 'targets' => [1, 2, 0], 'text' => 'Bring {n} relics up from the Underground', 'one' => 'Bring a relic up from the Underground', 'href' => 'under.php', 'icon' => 'pick', 'page' => 'under.php', 'level' => 3, 'first' => true],
    'case' => ['stat' => 'cases', 'targets' => [0, 1, 0], 'text' => 'Crack {n} cases', 'one' => 'Crack today\'s case', 'href' => 'cases.php', 'icon' => 'eye', 'page' => 'cases.php', 'level' => 3, 'first' => true],
    // the longer work. Each needs a fact that is there only for somebody who has begun with it, and can finish it before midnight
    'prowl' => ['stat' => 'prowls', 'targets' => [0, 0, 1], 'text' => 'Do {n} houses without waking anybody', 'one' => 'Do a house without waking anybody', 'href' => 'prowl.php', 'icon' => 'moon', 'page' => 'prowl.php', 'needs' => 'prowl'],
    'hunt' => ['stat' => 'hunts', 'targets' => [0, 1, 2], 'text' => 'Bring in {n} fugitives', 'one' => 'Bring in a fugitive', 'href' => 'hunter.php', 'icon' => 'crosshair', 'page' => 'hunter.php', 'needs' => 'hunts'],
    'night' => ['stat' => 'nights', 'targets' => [0, 1, 0], 'text' => 'Stand {n} nights for your gang', 'one' => 'Stand tonight for your gang, as you said you would', 'href' => 'siege.php', 'icon' => 'swords', 'page' => 'siege.php', 'needs' => 'night'],
    'road' => ['stat' => 'roads', 'targets' => [0, 1, 0], 'text' => 'Bring in {n} loads by the night roads', 'one' => 'Bring in a load by the night roads', 'href' => 'convoy.php', 'icon' => 'crate', 'page' => 'convoy.php', 'needs' => 'road'],
    'spring' => ['stat' => 'sprung', 'targets' => [0, 0, 1], 'text' => 'Get {n} people out of Blackmoor', 'one' => 'Get somebody out of Blackmoor: it is tonight', 'href' => 'breakout.php', 'icon' => 'key', 'page' => 'breakout.php', 'needs' => 'spring'],
    'sitting' => ['stat' => 'sittings', 'targets' => [1, 2, 0], 'text' => 'Keep {n} appointments as somebody else', 'one' => 'Keep an appointment as somebody else', 'href' => 'con.php', 'icon' => 'cards', 'page' => 'con.php', 'needs' => 'marks'],
    'lesson' => ['stat' => 'lessons', 'targets' => [1, 0, 0], 'text' => 'Go to {n} lessons', 'one' => 'Go to today\'s lesson', 'href' => 'education.php', 'icon' => 'cap', 'needs' => 'lesson'],
    'inside' => ['stat' => 'insides', 'targets' => [1, 0, 0], 'text' => 'Put {n} things from work to use', 'one' => 'Put something from work to use', 'href' => 'insider.php', 'icon' => 'briefcase', 'page' => 'insider.php', 'needs' => 'inside'],
    'daily' => ['stat' => 'daily', 'targets' => [1, 1, 1], 'text' => 'Claim your daily reward', 'one' => 'Claim your daily reward', 'href' => 'daily.php', 'icon' => 'gift', 'retired' => true],
];
const MCC_MISSION_SHARE = [9, 16, 30];              // easy, medium, hard: percent of a day's work
const MCC_MISSION_ALL_CRYSTALS = 3;                 // for finishing all three in a day
const MCC_MISSIONS_A_DAY = 3;
const MCC_MISSION_SWAPS = 1;                        // missions a player may hand back in a day
const MCC_MISSION_ROAD = 6 * 3600;                  // so much of the day must be left for somebody to be asked to bring lorries in
const MCC_MISSION_SIZES = ['Easy', 'Middling', 'Hard'];

/** The missions this copy of the game could hand out: those whose feature is there. */
function missions_pool(): array
{
    return array_filter(MCC_MISSIONS, fn (array $m): bool => !isset($m['retired']) && (!isset($m['page']) || is_file(dirname(__DIR__, 2) . '/' . $m['page'])));
}

/** What a mission of one size (0 easy, 1 medium, 2 hard) pays at a level. */
function mission_pay(int $size, int $level): int
{
    return days_share(MCC_MISSION_SHARE[$size], $level);
}

/** Whether a mission is counted in money. */
function mission_money(string $key): bool
{
    return isset(MCC_MISSIONS[$key]['share']) || isset(MCC_MISSIONS[$key]['load']);
}

function mission_text(array $m): string
{
    $def = MCC_MISSIONS[$m['mission']] ?? null;
    if ($def === null) {
        return 'Mission';
    }
    $n = (int)$m['target'];
    return str_replace('{n}', mission_money($m['mission']) ? '$' . number_format($n) : number_format($n), $n === 1 ? $def['one'] : $def['text']);
}

/** What there is for a player to do today, and how much of it: ['level' => , 'rivals' => 3, 'boss' => 1, ...]. */
function mission_facts(int $userid, int $level): array
{
    global $db;
    $me = $db->row('SELECT `location`, `maxbrave` FROM `users` WHERE `userid` = ?', [$userid]) ?? ['location' => 0, 'maxbrave' => 0];
    [$city, $now] = [(int)$me['location'], time()];
    $end = (int)strtotime(date('Y-m-d', $now) . ' +1 day');     // midnight: what cannot be over by then is not asked for
    $r = $db->row("SELECT
        (SELECT COUNT(*) FROM `shops` AS `s` INNER JOIN `shopitems` AS `si` ON `si`.`sitemSHOP` = `s`.`shopID` INNER JOIN `items` AS `i` ON `i`.`itmid` = `si`.`sitemITEMID`
            WHERE `s`.`shopLOCATION` = ? AND `i`.`itmbuyable` = 1 AND `i`.`itmbuyprice` <= ?) AS `shops`,
        (SELECT COUNT(*) FROM `users` WHERE `location` = ? AND `userid` <> ? AND `level` <= ? AND ((`user_level` = 0 AND `maxhp` > 0) OR (`user_level` > 0 AND `laston` > ?))) AS `rivals`,
        (SELECT COUNT(DISTINCT `b`.`target`) FROM `v3_bounties` AS `b` INNER JOIN `users` AS `u` ON `u`.`userid` = `b`.`target`
            WHERE `b`.`status` = 'open' AND `b`.`target` <> ? AND `b`.`placer` <> ? AND `b`.`placer` NOT IN (SELECT `userid` FROM `v4_residents`) AND (`u`.`user_level` <> 0 OR `u`.`userid` IN (SELECT `userid` FROM `v4_residents`)) AND `u`.`location` = ? AND `u`.`level` <= ?) AS `bounties`,
        (SELECT COUNT(*) FROM `v3_recipes` AS `r` WHERE `r`.`enabled` = 1 AND `r`.`min_level` <= ? AND `r`.`id` NOT IN (SELECT `q`.`recipe` FROM `v3_recipe_parts` AS `q` WHERE `q`.`item` NOT IN (" . MCC_RESIDENT_WORK_SOLD . "))) AS `recipes`,
        (SELECT COUNT(*) FROM `v3_progress` WHERE `userid` = ? AND `stat` = 'missions' AND `amount` > 0) AS `done`,
        (SELECT COUNT(*) FROM `cities` WHERE `cityid` <> ? AND `cityminlevel` <= ?) AS `elsewhere`,
        (SELECT COUNT(*) FROM `v4_wanted` WHERE `status` = 'open' AND `ends` > ? AND `health` > `maxhealth` / 10) AS `boss`,
        (SELECT COUNT(*) FROM `v4_outfit` WHERE `userid` = ? AND `cells_until` < ?) AS `outfit`,
        (SELECT COUNT(*) FROM `v4_barrels` WHERE `userid` = ? AND (`state` = 'bottled' OR (`state` = 'ageing' AND `laid` + `peak` <= ?))) AS `barrels`,
        (SELECT COUNT(*) FROM `v4_prowl` WHERE `userid` = ? AND `jobs` > 0 AND `last` <= ?) AS `prowl`,
        (SELECT IF(`day` = ?, GREATEST(0, ? - `today`), ?) FROM `v4_hunters` WHERE `userid` = ? AND `took` > 0) AS `hunts`,
        (SELECT COUNT(*) FROM `v4_siege_men` AS `m` INNER JOIN `v4_sieges` AS `n` ON `n`.`id` = `m`.`siege` WHERE `m`.`userid` = ? AND `m`.`at` > ? AND `n`.`state` = 'called' AND `n`.`starts` + ? * `n`.`every` < ?) AS `night`,
        (SELECT COUNT(*) FROM `v4_convoy_players` WHERE `userid` = ? AND `runs` > 0 AND `wait` = 0 AND (`run` > 0 OR `free_at` <= ?) AND ? > ?) AS `road`,
        (SELECT COUNT(*) FROM `v4_spring_crew` AS `w` INNER JOIN `v4_springs` AS `p` ON `p`.`id` = `w`.`spring` WHERE `w`.`userid` = ? AND `p`.`state` = 'plan' AND `p`.`night` BETWEEN ? AND ?) AS `spring`,
        (SELECT COUNT(*) FROM `v4_con` WHERE `userid` = ? AND `state` = 'on' AND `last_day` < ?) AS `marks`,
        (SELECT COUNT(*) FROM `users` AS `x` INNER JOIN `v4_school_papers` AS `y` ON `y`.`userid` = `x`.`userid` INNER JOIN `v4_scholars` AS `z` ON `z`.`userid` = `x`.`userid`
            WHERE `x`.`userid` = ? AND `x`.`course` > 0 AND `z`.`barred` <= ? HAVING MAX(`y`.`last_day`) BETWEEN 1 AND ?) AS `lesson`,
        (SELECT COUNT(*) FROM `v4_insider_know` WHERE `userid` = ? AND `state` = 'held' AND `bought` = 0 AND `until` > ?) AS `inside`",
        [$city, max(500, days_share(5, $level)), $city, $userid, $level + 1, $now - 3 * 86400, $userid, $userid, $city, $level + 2, $level, $level, $userid, $city, $level, $now + 6 * 3600, $userid, $now, $userid, $now + 12 * 3600,
        $userid, $now + 2 * 3600 - MCC_PROWL_REST, date('Y-m-d', $now), MCC_HUNT_EVENINGS, MCC_HUNT_EVENINGS, $userid, $userid, $now - 10 * 86400, MCC_SIEGE_ROUNDS + 1, $end, $userid, $now, $end - $now, MCC_MISSION_ROAD,
        $userid, $now - MCC_SPRING_WATCH + 3600, $end - 7200, $userid, date('Y-m-d', $now), $userid, $now, living_day($now) - 1, $userid, $now + 6 * 3600]);
    $r = array_map('intval', $r) + ['level' => $level, 'chapter' => 0];
    if ($r['done'] === 0 && $level <= MCC_GUIDE_BEGIN) {
        $r['fresh'] = 1;
    }
    $r['shops'] = $r['shops'] > 0 ? 99 : 0;                     // the same thing can be bought twice
    $r['recipes'] = $r['recipes'] > 0 ? 99 : 0;
    $r['boss'] = $r['boss'] > 0 ? 99 : 0;
    $r['outfit'] = $r['outfit'] * 3;                            // one of them can run several in a day
    if (isset(missions_pool()['story'])) {
        // a chapter is offered only if it is one that can be done in a day: the first ones, and none that ask for a level or a course
        $chapter = (int)$db->value('SELECT `chapter` FROM `v4_story` WHERE `userid` = ? AND `finished` = 0', [$userid], 0);
        $asks = array_merge([], ...(MCC_STORY[$chapter]['asks'] ?? []));
        $r['chapter'] = $asks && !array_filter($asks, fn (string $a): bool => !in_array(explode(':', $a)[0], ['crimes', 'gym', 'gear', 'heists'], true)) ? 1 : 0;
    }
    return $r;
}

/** The targets a mission can have for this player today, by size: [0 => 3, 1 => 8]. Empty when it is not for them. */
function mission_targets(array $m, array $facts): array
{
    if ($facts['level'] < max($m['level'] ?? 1, isset($m['stat']) ? counter_level($m['stat']) : 1) || (isset($m['first']) && isset($facts['late']))) {
        return [];
    }
    $out = [];
    foreach (array_filter($m['targets']) as $size => $n) {
        if (isset($m['needs']) && ($facts[$m['needs']] ?? 0) < (isset($m['load']) ? 1 : $n)) {
            continue;
        }
        $out[$size] = isset($m['share']) ? days_share($n, $facts['level']) : (isset($m['load']) ? $n * trade_capacity($facts['level']) : $n);
    }
    return $out;
}

/**
 * Choose missions for the sizes asked, none twice and none from $not. $roll(n) gives a number from 0 to n - 1.
 * Returns [['mission' => key, 'size' => , 'target' => ], ...] in the order of $sizes; short if there is nothing to give.
 */
function missions_deal(array $sizes, array $facts, array $not, callable $roll): array
{
    $can = array_filter(array_map(fn (array $m): array => mission_targets($m, $facts), missions_pool()));
    // a bare game may have too little to choose from: what needs nobody else is then given whether or not it is here yet,
    // and two of a kind may fall on the same day
    $bare = count($can) <= count($sizes) + count($not) + 2;
    foreach (!$bare ? [] : ['crimes', 'takings', 'gym', 'shop'] as $k) {
        $can[$k] ??= mission_targets(['needs' => null] + MCC_MISSIONS[$k], $facts);
    }
    $out = [];
    $order = array_keys($sizes);
    $i = isset($facts['fresh']) ? array_search(0, $sizes, true) : false;
    $keys = array_values(array_filter(array_keys($can), fn (string $k): bool => $i !== false && isset(MCC_MISSIONS[$k]['plain'], $can[$k][0]) && !in_array($k, $not, true) && !in_array(MCC_MISSIONS[$k]['like'] ?? '', $not, true)));
    if ($keys) {
        $k = $keys[$roll(count($keys))];
        $out[$i] = ['mission' => $k, 'size' => 0, 'target' => $can[$k][0]];
        $not[] = $k;
        unset($order[$i]);
    }
    foreach (array_reverse($order) as $i) {                     // the hard one first: fewest things come in that size
        foreach ([true, false] as $strict) {
            $keys = array_values(array_filter(array_keys($can), fn (string $k): bool => !in_array($k, $not, true) && (isset($can[$k][$sizes[$i]]) || !$strict)
                && (!$strict || $bare || !in_array(MCC_MISSIONS[$k]['like'] ?? '', $not, true))));
            if ($keys) {
                $k = $keys[$roll(count($keys))];
                $size = isset($can[$k][$sizes[$i]]) ? $sizes[$i] : array_key_last($can[$k]);
                $out[$i] = ['mission' => $k, 'size' => $size, 'target' => $can[$k][$size]];
                $not[] = $k;
                break;
            }
        }
    }
    ksort($out);
    return array_values($out);
}

/**
 * Today's missions for a player, creating them on first asking. Each is
 * ['slot', 'mission', 'target', 'progress', 'reward', 'claimed'].
 */
function missions_today(int $userid, int $level = 1, ?string $today = null): array
{
    global $db;
    $today ??= date('Y-m-d');
    $rows = $db->all('SELECT `slot`, `mission`, `target`, `progress`, `reward`, `claimed` FROM `v3_missions` WHERE `userid` = ? AND `day` = ? ORDER BY `slot`', [$userid, $today]);
    if (count($rows) >= MCC_MISSIONS_A_DAY) {
        return $rows;
    }
    // drawn with a seed made from the player and the date, so requests arriving together draw the same three
    mt_srand(crc32($userid . '|' . $today));
    $dealt = missions_deal([0, 1, 2], mission_facts($userid, $level), [], fn (int $n): int => mt_rand(0, $n - 1));
    mt_srand();
    $new = [];
    foreach ($dealt as $i => $m) {
        array_push($new, $userid, $today, $i + 1, $m['mission'], MCC_MISSIONS[$m['mission']]['stat'], $m['target'], mission_pay($m['size'], $level));
    }
    if ($new) {
        // the primary key (player, day, slot) means two requests creating the day's missions make one set
        $db->run('INSERT IGNORE INTO `v3_missions` (`userid`, `day`, `slot`, `mission`, `stat`, `target`, `progress`, `reward`, `claimed`) VALUES ' . implode(', ', array_fill(0, intdiv(count($new), 7), '(?, ?, ?, ?, ?, ?, 0, ?, 0)')), $new);
    }
    return $db->all('SELECT `slot`, `mission`, `target`, `progress`, `reward`, `claimed` FROM `v3_missions` WHERE `userid` = ? AND `day` = ? ORDER BY `slot`', [$userid, $today]);
}

/** Which size a mission in hand is, from where its pay stands among the day's first three. The bought fourth is a middling one. */
function mission_size(array $missions, int $slot): int
{
    $pay = array_column(array_slice($missions, 0, MCC_MISSIONS_A_DAY), 'reward', 'slot');
    asort($pay);
    $at = array_search($slot, array_keys($pay), true);
    return $at === false ? 1 : min(2, (int)$at);
}

/** Hand a mission back for another of the same size and pay. Null when done, or why not. Whatever was done towards the old one is let go. */
function mission_swap(int $userid, int $slot, int $level, ?string $today = null): ?string
{
    global $db;
    $today ??= date('Y-m-d');
    $most = MCC_MISSION_SWAPS + patron_extra($userid, 'swap');
    $why = 'You can hand back ' . ($most === 1 ? 'one mission' : $most . ' missions') . ' a day, and you have.';
    $facts = mission_facts($userid, $level) + ['late' => 1];
    $db->attempt(function () use ($db, $userid, $slot, $today, $facts, $most, &$why) {
        // the day's rows are the lock: a claim or another swap arriving now waits for this one
        $all = $db->all('SELECT `slot`, `mission`, `target`, `progress`, `reward`, `claimed` FROM `v3_missions` WHERE `userid` = ? AND `day` = ? ORDER BY `slot` FOR UPDATE', [$userid, $today]);
        $m = array_column($all, null, 'slot')[$slot] ?? null;
        if ($m === null || (int)$m['claimed'] > 0 || (int)$m['progress'] >= (int)$m['target']) {
            $why = $m === null ? 'You have no such mission.' : 'That one is finished. Keep it.';
            return false;
        }
        $size = mission_size($all, $slot);
        $new = missions_deal([$size], $facts, array_column($all, 'mission'), fn (int $n): int => random_int(0, $n - 1))[0] ?? null;
        if ($new === null) {
            $why = 'There is nothing else going today.';
            return false;
        }
        if (!perk_use($userid, 'mission_swap', $most, $today)) {
            return false;
        }
        $db->exec('UPDATE `v3_missions` SET `mission` = ?, `stat` = ?, `target` = ?, `progress` = 0 WHERE `userid` = ? AND `day` = ? AND `slot` = ?',
            [$new['mission'], MCC_MISSIONS[$new['mission']]['stat'], $new['target'], $userid, $today, $slot]);
        $why = null;
        return true;
    });
    return $why;
}

/** A counter moved: move today's missions that count the same thing. */
function missions_progress(int $userid, string $stat, int $added, int $total): void
{
    global $db, $ir;
    static $ready = [];
    static $counted = null;
    $counted ??= array_column(MCC_MISSIONS, null, 'stat');
    if (!isset($counted[$stat])) {
        return;
    }
    if (!isset($ready[$userid])) {
        // make sure today's missions exist, so work done before the player opens the page still counts
        missions_today($userid, isset($ir['userid'], $ir['level']) && (int)$ir['userid'] === $userid ? (int)$ir['level'] : (int)$db->value('SELECT `level` FROM `users` WHERE `userid` = ?', [$userid], 1));
        $ready[$userid] = true;
    }
    $db->exec('UPDATE `v3_missions` SET `progress` = LEAST(`target`, `progress` + ?) WHERE `userid` = ? AND `day` = ? AND `stat` = ? AND `progress` < `target`',
        [isset($counted[$stat]['times']) ? 1 : $added, $userid, date('Y-m-d'), $stat]);
}

/**
 * Collect a finished mission's reward. Returns ['money' => , 'crystals' => bonus if that was the day's last] or
 * null if it is not finished or was already collected.
 */
function mission_claim(int $userid, int $slot, ?string $today = null): ?array
{
    global $db;
    $today ??= date('Y-m-d');
    $paid = null;
    $db->attempt(function () use ($db, $userid, $slot, $today, &$paid) {
        if ($db->exec('UPDATE `v3_missions` SET `claimed` = 1 WHERE `userid` = ? AND `day` = ? AND `slot` = ? AND `claimed` = 0 AND `progress` >= `target`', [$userid, $today, $slot]) !== 1) {
            return false;
        }
        $money = (int)$db->value('SELECT `reward` FROM `v3_missions` WHERE `userid` = ? AND `day` = ? AND `slot` = ?', [$userid, $today, $slot]);
        $money = function_exists('merit_boost') ? merit_boost($userid, 'missions', $money) : $money;
        wallet_give($userid, 'money', $money);
        $paid = ['money' => $money, 'crystals' => 0];
        return true;
    });
    if ($paid === null) {
        return null;
    }
    // The bonus for the full set. Whichever claim finds all three collected marks slot 1 as "bonus paid"; that
    // statement can succeed once, so the bonus is paid once even if the last two are collected at the same moment.
    if ((int)$db->value('SELECT COUNT(*) FROM `v3_missions` WHERE `userid` = ? AND `day` = ? AND `claimed` >= 1', [$userid, $today]) >= MCC_MISSIONS_A_DAY
        && $db->exec('UPDATE `v3_missions` SET `claimed` = 2 WHERE `userid` = ? AND `day` = ? AND `slot` = 1 AND `claimed` = 1', [$userid, $today]) === 1) {
        wallet_give($userid, 'crystals', MCC_MISSION_ALL_CRYSTALS);
        $paid['crystals'] = MCC_MISSION_ALL_CRYSTALS;
    }
    progress_add($userid, 'missions');
    return $paid;
}

progress_listen('missions_progress');
