<?php
declare(strict_types=1);

/**
 * LMCodes: a heatwave, a hard winter and a bad harvest (Acts.php). Nothing falls down in one minute here: something runs short, slowly, and it runs short for some before it does for others.
 *
 *   heat      The ice seller does well and everybody else does badly. A few residents faint every few hours, fewer when somebody carries water, and are kept for an hour. Tempers go. Then it rains.
 *   cold      Pipes burst in the tenements and the old lanes, twice a day and once more in the thaw. Wood goes from a yard at night. Those taken in are the ones with the least money, always.
 *   harvest   A loaf has a price, and the price is the news. Whoever has flour sells it, the breweries stand still, and what the neighbours want for theirs is the relief's business (ActsRelief.php).
 *
 * The blocks, the beds, the looting and how short it is from hour to hour are the town's (ActsTown.php). What is here is what belongs to one of these and to no other.
 *
 * EVERY PIECE IS BY THE CLOCK: act_own_tick() says whether a stretch of so many seconds has gone by since the last time, and one that was slept through is not made up for. So a game that stood
 * still for a week wakes up in the right stage with one pipe burst and not forty. Each piece that touches anybody is one transaction, with the act's row first, and what it remembers is kept in it.
 *
 * What these remember is in $a['st']['own'], and nowhere else: `t` the ticks, `firm` whoever is doing well out of it, `n` what has been counted, `said` what has been said.
 * The act_own_ functions are also ActsGood.php's.
 */
const MCC_ACT_HEAT = [                     // how often, in seconds
    'faint' => ['hot' => 3 * 3600, 'dry' => 2 * 3600], 'ice' => 6 * 3600, 'temper' => 7 * 3600,
];
const MCC_ACT_COLD = ['poor' => ['frost' => 5 * 3600, 'deep' => 3 * 3600], 'pipe' => 9 * 3600, 'wood' => 14 * 3600, 'coal' => 6 * 3600];
const MCC_ACT_HARVEST = ['loaf' => 12 * 3600, 'flour' => 5 * 3600, 'queue' => 16 * 3600];
const MCC_ACT_OWN_BED = [45, 75];          // minutes in the hospital for one who fainted or was found cold
const MCC_ACT_OWN_BOOST = 25;              // percent more on a day for whoever has what everybody wants
const MCC_ACT_OWN_WARES = [[20, 60], 6];   // what one of them pays for a block of ice or a sack of flour, from and to, and how many buy at a time
const MCC_ACT_OWN_WOOD = [400, 2];         // dollars of wood at most, for each step of strength, and percent of what the company could spare
const MCC_ACT_LOAF = [3, 20];              // dollars for a loaf in an ordinary week, and points of shortage that put as much on it again

/* ---- what these have in common ---- */

/** Whether another stretch of $every seconds has gone by since the act began. True once for each stretch, and once for all of those that were missed. */
function act_own_tick(array &$a, string $what, int $every, int $now): bool
{
    $n = intdiv(max(0, $now - $a['began']), max(1, $every));
    if ($n <= (int)($a['st']['own']['t'][$what] ?? 0)) {
        return false;
    }
    $a['st']['own']['t'][$what] = $n;
    return true;
}

/** Say something once in an act, or $most times. */
function act_own_say(array &$a, string $key, array $with = [], int $weight = 2, int $most = 1): void
{
    $n = (int)($a['st']['own']['said'][$key] ?? 0);
    if ($n < $most) {
        $a['st']['own']['said'][$key] = $n + 1;
        act_tell($a, act_line($key, "{$a['id']}/{$key}/{$n}", $with + ['city' => city_name($a['city'])]), $weight);
    }
}

/** Do one piece: a transaction with the act's row in it first, and what the act remembers kept before it is over. Anything that goes wrong undoes all of it and is the step's to deal with. */
function act_own_do(array &$a, callable $do): bool
{
    global $db;
    $was = $a;
    try {
        return $db->transaction(function () use (&$a, $do): bool {
            $row = act_get($a['id'], true);
            if ($row === null || $row['ended'] > 0) {
                return false;
            }
            foreach (['fund', 'short', 'watch', 'carried', 'found'] as $k) {
                $a[$k] = $row[$k];                       // others have been at these since the step read them
            }
            $do($a);
            act_keep($a);
            return true;
        });
    } catch (Throwable $e) {
        $a = $was;
        throw $e;
    }
}

/** A number somewhere among the residents': whoever looks for a few of them begins there, so that nobody has to look through three thousand. */
function act_own_from(): int
{
    global $db;
    static $ends = null;
    $ends ??= $db->row('SELECT MIN(`userid`) AS `a`, MAX(`userid`) AS `b` FROM `v4_residents`');
    return random_int((int)$ends['a'], max((int)$ends['a'], (int)$ends['b']));
}

/**
 * Up to $n residents who are at home in the act's city, on their feet and free (act_town_may()), and whom the act has not touched: id => row, with `username`, `temper`, `level` and `money`. $poor: those with
 * the least on them, out of six times as many. Otherwise in no order. $and: more SQL about `u`.
 */
function act_own_folk(array $a, int $n, bool $poor = false, string $and = ''): array
{
    global $db;
    $got = [];
    foreach ([act_own_from(), 0] as $from) {
        $some = array_column($db->all("SELECT STRAIGHT_JOIN `r`.`userid`, `r`.`temper`, `u`.`username`, `u`.`level`, `u`.`money` FROM `v4_residents` AS `r` FORCE INDEX (`at_home`) INNER JOIN `users` AS `u` FORCE INDEX (PRIMARY) ON `u`.`userid` = `r`.`userid`
            WHERE `r`.`state` = 1 AND `r`.`home` = ? AND `r`.`userid` >= ? AND `u`.`location` = ? AND `u`.`user_level` = 0 AND `u`.`hospital` = 0 AND `u`.`jail` = 0{$and}
            AND NOT EXISTS (SELECT 1 FROM `v4_act_folk` AS `af` WHERE `af`.`act` = ? AND `af`.`userid` = `r`.`userid`) ORDER BY `r`.`userid` LIMIT " . ($poor ? 6 : 2) * $n, [$a['city'], $from, $a['city'], $a['id']]), null, 'userid');
        $got += array_intersect_key($some, array_flip(act_town_may(array_keys($some), false)));
        if (count($got) >= $n) {
            break;
        }
    }
    $keys = array_keys($got);
    $poor ? usort($keys, fn (int $x, int $y): int => (int)$got[$x]['money'] <=> (int)$got[$y]['money']) : shuffle($keys);
    return array_replace(array_flip(array_slice($keys, 0, $n)), array_intersect_key($got, array_flip(array_slice($keys, 0, $n))));
}

/**
 * Some of these are taken to the hospital for an hour, as long as the act has not taken as many there as any act may (MCC_ACT_HURT): how many were. The town lets them out of its list again
 * (act_town_hour()). In a transaction that has the act's row.
 */
function act_own_beds(array &$a, array $folk, string $why, int $now): int
{
    global $db;
    $ids = act_own_held(array_slice(array_keys($folk), 0, max(0, MCC_ACT_HURT[$a['strength']] - (int)$a['st']['own']['n'])));
    $n = 0;
    foreach (act_town_may($ids, false) as $id) {         // asked again now that they are held
        $bed = random_int(...MCC_ACT_OWN_BED);
        if ($db->exec('UPDATE `users` SET `hospital` = ?, `hospreason` = ? WHERE `userid` = ? AND `user_level` = 0 AND `hospital` = 0 AND `jail` = 0', [$bed, $why, $id]) === 1) {
            $db->exec('INSERT IGNORE INTO `v4_act_folk` (`act`, `userid`, `cell`, `state`, `from_city`, `next`) VALUES (?, ?, ?, 3, ?, ?)', [$a['id'], $id, act_cell_folk($a['city'], $id), $a['city'], $now + $bed * 60]);
            $n++;
        }
    }
    $a['st']['own']['n'] += $n;
    return $n;
}

/** Hold these people, by number, before money goes from one of them to another: the same, sorted. */
function act_own_held(array $ids): array
{
    global $db;
    $ids = array_map(intval(...), $ids);
    sort($ids);
    $db->all('SELECT `userid` FROM `users` WHERE `userid` IN (' . (implode(', ', $ids) ?: '0') . ') AND `user_level` = 0 ORDER BY `userid` FOR UPDATE');
    return $ids;
}

/** A company of the residents in the act's city, of the first of these kinds that there is one of: ['id', 'name'] with the name as it is said, or null. Always the same one for the same act. */
function act_own_firm(array $a, array $kinds, int $not = 0): ?array
{
    global $db;
    $all = $db->all("SELECT `id`, `name`, `kind` FROM `v4_firms` WHERE `npc` = 1 AND `state` = 'open' AND `city` = ? AND `id` <> ? AND `st` NOT LIKE '%\"down\":%' ORDER BY `id`", [$a['city'], $not]);
    foreach ($kinds as $kind) {
        $of = array_values(array_filter($all, fn (array $f): bool => $f['kind'] === $kind));
        if ($of) {
            $f = $of[crc32("{$a['id']}/{$kind}") % count($of)];
            return ['id' => (int)$f['id'], 'name' => resident_plain((string)$f['name'])];
        }
    }
    return null;
}

/** Whoever has what everybody wants has a good day, once in a day of the companies'. In a transaction that has the act's row. */
function act_own_boost(array &$a, int $firm, int $percent, int $now): void
{
    $today = firm_today($now);
    if ((int)($a['st']['own']['fed'][$firm] ?? 0) >= $today || ($f = big_firm($firm)) === null) {
        return;
    }
    $a['st']['own']['fed'][$firm] = $today;
    $f['st']['boost'][] = [$percent, 1];
    firm_save($f);
}

/** Residents buy something at a company, out of their own pockets and into its till: what it came to. $each: from and to. In a transaction that has the act's row and nobody's yet. */
function act_own_sale(int $firm, array $ids, array $each, string $note): int
{
    if ($ids === [] || ($f = big_firm($firm)) === null) {
        return 0;
    }
    $sum = 0;
    foreach (act_own_held($ids) as $id) {
        $price = random_int(...$each);
        $sum += resident_pay((int)$id, -$price, 'firms') ? $price : 0;
    }
    if ($sum > 0) {
        $f['till'] += $sum;
        firm_book($firm, ['other' => $sum]);
        firm_note($firm, [str_replace('{sum}', money_formatter($sum), $note)]);
        firm_save($f);
    }
    return $sum;
}

/** Two residents of the city who would have got on any other week have a fight in the street, by the rules of any fight. Whether there was one. In a transaction that has the act's row. */
function act_own_fight(array $a): bool
{
    global $db;
    $all = act_own_folk($a, 6, false, ' AND `u`.`energy` >= `u`.`maxenergy` / 2 AND `u`.`hp` >= `u`.`maxhp` / 2 AND `u`.`gang` = 0');       // a gang would make a war of it
    uasort($all, fn (array $x, array $y): int => (int)$x['level'] <=> (int)$y['level']);
    $all = array_values($all);
    $two = null;
    foreach ($all as $i => $x) {                         // the first two next to each other in strength of whom one has the temper for it
        $y = $all[$i + 1] ?? null;
        if ($y !== null && (int)$y['level'] - (int)$x['level'] <= 8 && ($two === null || in_array($x['temper'], ['hot', 'proud'], true))) {
            $two = [(int)$x['userid'], (int)$y['userid']];
        }
    }
    if ($two === null) {
        return false;
    }
    [$id, $them] = $two;
    $me = $db->all('SELECT * FROM `users` WHERE `userid` IN (?, ?) ORDER BY `userid` FOR UPDATE', $two);
    $me = array_column($me, null, 'userid')[$id] ?? null;
    if ($me === null || count(act_town_may($two, false)) < 2) {
        return false;
    }
    $out = resident_as($me, fn (): string => resident_fight($id, $them, 'leave'));
    unset($GLOBALS['mcc_resident_fighting']);
    return $out !== '';
}

/** How many are in need of a bed for an hour, given how short it is and how much has been carried: nobody, when enough has been. */
function act_own_need(array $a): int
{
    $n = $a['strength'] * (0.35 + max(10, $a['short']) / 90) - $a['carried'] / 60;
    return max(0, min(4, (int)$n + (random_int(0, 99) < 100 * ($n - floor($n)) ? 1 : 0)));
}

/** What the second look says of one of these: who lives there, and who would do well out of it. */
function act_own_plan(array $args, array $lines): array
{
    return [number_format(string_homes()[$args['city']] ?? 0) . ' residents live there, and ' . number_format(big_towns()[$args['city']] ?? 0) . ' of their companies trade there.', ...$lines, 'Players lose nothing by it, and there is work for whoever turns up.'];
}

/* ---- a heatwave ---- */

function act_heat_go(array &$a, int $now): void
{
    $a['st']['own'] = ['t' => [], 'firm' => act_own_firm($a, ['brewery', 'cart', 'stand', 'club']), 'n' => 0];
}

function act_heat_stage(array &$a, string $stage, int $now): void
{
    match ($stage) {
        'hot' => act_own_say($a, 'heat_hot', [], 3),
        'dry' => act_own_say($a, 'heat_dry'),
        'rain' => act_own_say($a, 'heat_rain', ['n' => (int)$a['st']['own']['n']]),
        default => null,
    };
    $stage === 'rain' && act_count($a['id'], 'short', -40);
}

function act_heat_piece(array &$a, int $now): bool
{
    if (isset(MCC_ACT_HEAT['faint'][$a['stage']]) && act_own_tick($a, 'faint', MCC_ACT_HEAT['faint'][$a['stage']], $now)) {
        return act_own_do($a, function (array &$a) use ($now): void {
            $n = act_own_need($a);
            $n > 0 && act_own_beds($a, act_own_folk($a, $n), 'Fainted in the heat', $now);
            $a['st']['own']['n'] >= 3 && act_own_say($a, 'heat_faint', ['n' => $a['st']['own']['n']]);
        });
    }
    if ($a['stage'] === 'rain') {
        return false;
    }
    $ice = $a['st']['own']['firm'] ?? null;
    if ($ice !== null && act_own_tick($a, 'ice', MCC_ACT_HEAT['ice'], $now)) {
        return act_own_do($a, function (array &$a) use ($ice, $now): void {
            act_own_boost($a, $ice['id'], MCC_ACT_OWN_BOOST, $now);
            $sum = act_own_sale($ice['id'], array_keys(act_own_folk($a, MCC_ACT_OWN_WARES[1])), array_map(fn (int $n): int => $n * $a['strength'], MCC_ACT_OWN_WARES[0]), 'Ice, sold off the back step: {sum}.');
            $sum > 0 && act_own_say($a, 'heat_ice', ['firm' => $ice['name']]);
        });
    }
    if ($a['stage'] === 'dry' && (int)($a['st']['own']['fights'] ?? 0) < 1 + $a['strength'] && act_own_tick($a, 'temper', MCC_ACT_HEAT['temper'], $now)) {
        return act_own_do($a, function (array &$a): void {
            if (act_own_fight($a)) {
                $a['st']['own']['fights'] = (int)($a['st']['own']['fights'] ?? 0) + 1;
                $a['st']['own']['fights'] >= 2 && act_own_say($a, 'heat_temper');
            }
        });
    }
    return $a['stage'] === 'dry' && act_feed($a, $a['city'], -4 * $a['strength'], $now);
}

function act_heat_over(array &$a, string $how): void
{
    act_own_say($a, 'heat_over', ['n' => (int)($a['st']['own']['n'] ?? 0)]);
}

/** @return array<array{string, int}> */
function act_heat_reasons(array $a, int $city): array
{
    if ($city !== $a['city']) {
        return [];
    }
    return match ($a['stage']) {
        'hot' => [['It is too hot to stand in a shop', -6 - 3 * $a['strength']], ['Everything with ice in it is sold by noon', 6]],
        'dry' => [['There is no water in the pumps, and people are not buying hats', -14 - 5 * $a['strength']], ['Everything with ice in it is sold by ten', 6]],
        'rain' => [['It has rained, and everybody has come out to look at it', 8]],
        default => [],
    };
}

function act_heat_plan(array $args): array
{
    return act_own_plan($args, ['Up to ' . MCC_ACT_HURT[$args['strength']] . ' residents will be carried indoors over two and a half days, an hour at a time. Fewer, when somebody carries water.', 'Nothing breaks. The pumps go dry on the first night, and it rains at the end.']);
}

/* ---- a hard winter ---- */

function act_cold_go(array &$a, int $now): void
{
    $pipes = array_keys(array_filter(act_cells($a['city']), fn (array $c): bool => in_array($c['sort'], ['tenement', 'lanes'], true)));
    $a['st']['own'] = ['t' => [], 'firm' => act_own_firm($a, ['trucks', 'mine', 'cart', 'stand']), 'n' => 0, 'pipes' => $pipes];
}

function act_cold_stage(array &$a, string $stage, int $now): void
{
    match ($stage) {
        'frost' => act_own_say($a, 'cold_frost', [], 3),
        'deep' => act_own_say($a, 'cold_deep'),
        'thaw' => act_own_say($a, 'cold_thaw', ['n' => (int)$a['st']['own']['n']]),
        default => null,
    };
    if ($stage === 'thaw') {
        act_count($a['id'], 'short', -30);
        act_cold_pipe($a, $now);                         // ice holds a cracked pipe together until it does not
    }
}

/** A pipe goes in the tenements or the old lanes, in turn. In a transaction that has the act's row. */
function act_cold_pipe(array &$a, int $now): void
{
    $pipes = $a['st']['own']['pipes'] ?? [];
    if (!$pipes) {
        return;
    }
    $n = (int)($a['st']['own']['burst'] ?? 0);
    $cell = (int)$pipes[$n % count($pipes)];
    $a['st']['own']['burst'] = $n + 1;
    act_harm($a, $cell, 8 + 5 * $a['strength'] + random_int(0, 5), $now);
    act_own_say($a, 'cold_pipe', ['block' => act_cells($a['city'])[$cell]['name']]);
}

function act_cold_piece(array &$a, int $now): bool
{
    if ($a['stage'] === 'thaw') {
        return false;
    }
    if (isset(MCC_ACT_COLD['poor'][$a['stage']]) && act_own_tick($a, 'poor', MCC_ACT_COLD['poor'][$a['stage']], $now)) {
        return act_own_do($a, function (array &$a) use ($now): void {
            $n = act_own_need($a);
            $n > 0 && act_own_beds($a, act_own_folk($a, $n, true), 'Found cold', $now);
            $a['st']['own']['n'] >= 3 && act_own_say($a, 'cold_poor', ['n' => $a['st']['own']['n']]);
        });
    }
    if (act_own_tick($a, 'pipe', MCC_ACT_COLD['pipe'], $now)) {
        return act_own_do($a, fn (array &$a) => act_cold_pipe($a, $now));
    }
    if ($a['stage'] !== 'deep') {
        return false;
    }
    if (act_own_tick($a, 'wood', MCC_ACT_COLD['wood'], $now)) {
        return act_own_do($a, act_cold_wood(...));
    }
    $coal = $a['st']['own']['firm'] ?? null;
    if ($coal !== null && act_own_tick($a, 'coal', MCC_ACT_COLD['coal'], $now)) {
        return act_own_do($a, function (array &$a) use ($coal, $now): void {
            act_own_boost($a, $coal['id'], MCC_ACT_OWN_BOOST, $now);
            $sum = act_own_sale($coal['id'], array_keys(act_own_folk($a, MCC_ACT_OWN_WARES[1])), array_map(fn (int $n): int => $n * $a['strength'], MCC_ACT_OWN_WARES[0]), 'Coal by the bucket, at the gate: {sum}.');
            $sum > 0 && act_own_say($a, 'cold_coal', ['firm' => $coal['name']]);
        });
    }
    return act_feed($a, $a['city'], -6 * $a['strength'], $now);
}

/** Wood goes from a yard at night, to somebody who has none: out of the till of a company with nobody but residents in it, into the pocket of a resident with next to nothing. In a transaction that has the act's row. */
function act_cold_wood(array &$a): void
{
    $firm = act_own_firm(['id' => $a['id'] * 100 + (int)($a['st']['own']['wood'] ?? 0)] + $a, ['garage', 'brewery', 'studio', 'press', 'laundry', 'stand'], (int)($a['st']['own']['firm']['id'] ?? 0));
    $a['st']['own']['wood'] = (int)($a['st']['own']['wood'] ?? 0) + 1;
    $who = array_key_first(act_own_folk($a, 1, true));
    if ($firm === null || $who === null || ($f = big_firm($firm['id'])) === null || !string_firm_free($f['id'], true)) {
        return;
    }
    $n = min(MCC_ACT_OWN_WOOD[0] * $a['strength'], intdiv(max(0, $f['till'] - big_floor($f)) * MCC_ACT_OWN_WOOD[1], 100));
    if ($n < 20 || !resident_pay((int)$who, $n, 'firms')) {
        return;
    }
    $f['till'] -= $n;
    firm_book($f['id'], ['losses' => $n]);
    firm_note($f['id'], ['Somebody has had the fence, the pallets and the back door, for the stove. ' . money_formatter($n) . ' to put right.']);
    firm_save($f);
    act_own_say($a, 'cold_wood', ['firm' => $firm['name']]);
}

function act_cold_over(array &$a, string $how): void
{
    act_own_say($a, 'cold_over', ['n' => (int)($a['st']['own']['n'] ?? 0)]);
}

/** @return array<array{string, int}> */
function act_cold_reasons(array $a, int $city): array
{
    if ($city !== $a['city']) {
        return [];
    }
    return match ($a['stage']) {
        'frost' => [['The river is freezing, and the barges have stopped', -9 - 3 * $a['strength']]],
        'deep' => [['Nothing moves, and the shops are shut to save the coal', -21 - 6 * $a['strength']], ['Whoever has coal can name a price', 4]],
        'thaw' => [['The streets are full of water, and there are plumbers in all of them', -6]],
        default => [],
    };
}

function act_cold_plan(array $args): array
{
    $names = array_column(array_filter(act_cells($args['city']), fn (array $c): bool => in_array($c['sort'], ['tenement', 'lanes'], true)), 'name');
    return act_own_plan($args, [($names ? 'Pipes will burst in ' . implode(' and in ', $names) . '. Companies there will be damaged, and many of those who live there will have to sleep somewhere else for a while. ' : '') . 'The river stops, and coal runs short.',
        'Up to ' . MCC_ACT_HURT[$args['strength']] . ' residents, those with the least, will be found cold and kept for an hour. Fewer, when somebody carries coal.']);
}

/* ---- a bad harvest ---- */

function act_harvest_go(array &$a, int $now): void
{
    $a['st']['own'] = ['t' => [], 'firm' => act_own_firm($a, ['cart', 'stand', 'brewery']), 'n' => 0, 'loaf' => MCC_ACT_LOAF[0]];
}

/** What a loaf costs with so much too little of it. */
function act_harvest_loaf(array $a): int
{
    return (int)round(MCC_ACT_LOAF[0] * (1 + max(0, $a['short']) / MCC_ACT_LOAF[1]));
}

function act_harvest_stage(array &$a, string $stage, int $now): void
{
    global $db;
    if ($stage === 'carts') {
        $from = $db->row("SELECT `city`, `made`, `answer` FROM `v4_act_towns` WHERE `act` = ? AND `answer` IN ('sell', 'help') ORDER BY `made` + `gave` DESC, `city` LIMIT 1", [$a['id']]);
        $from === null ? act_own_say($a, 'harvest_carts_none') : act_own_say($a, $from['answer'] === 'sell' ? 'harvest_carts_sell' : 'harvest_carts_help', ['from' => city_name((int)$from['city'])]);
        act_count($a['id'], 'short', -30);
        return;
    }
    $stage === 'thin' ? act_own_say($a, 'harvest_thin', [], 3) : act_own_say($a, 'harvest_hungry');
}

function act_harvest_piece(array &$a, int $now): bool
{
    if ($a['stage'] === 'carts') {
        return false;
    }
    if (act_own_tick($a, 'loaf', MCC_ACT_HARVEST['loaf'], $now)) {
        return act_own_do($a, function (array &$a): void {
            [$was, $is] = [(int)($a['st']['own']['loaf'] ?? MCC_ACT_LOAF[0]), act_harvest_loaf($a)];
            $a['st']['own']['loaf'] = $is;
            $a['st']['own']['most'] = max($is, (int)($a['st']['own']['most'] ?? 0));
            abs($is - $was) >= 2 && act_own_say($a, $is > $was ? 'harvest_dearer' : 'harvest_cheaper', ['price' => money_formatter($is), 'was' => money_formatter($was)], 2, 2);
        });
    }
    $flour = $a['st']['own']['firm'] ?? null;
    if ($flour !== null && act_own_tick($a, 'flour', MCC_ACT_HARVEST['flour'], $now)) {
        return act_own_do($a, function (array &$a) use ($flour, $now): void {
            act_own_boost($a, $flour['id'], MCC_ACT_OWN_BOOST, $now);
            $each = array_map(fn (int $n): int => intdiv($n * act_harvest_loaf($a), MCC_ACT_LOAF[0]), MCC_ACT_OWN_WARES[0]);
            $sum = act_own_sale($flour['id'], array_keys(act_own_folk($a, MCC_ACT_OWN_WARES[1])), $each, 'Bread and flour, to a queue: {sum}.');
            $sum > 0 && $a['stage'] === 'hungry' && act_own_say($a, 'harvest_firm', ['firm' => $flour['name']]);
        });
    }
    if ($a['stage'] !== 'hungry') {
        return false;
    }
    if ((int)($a['st']['own']['fights'] ?? 0) < $a['strength'] && act_own_tick($a, 'queue', MCC_ACT_HARVEST['queue'], $now)) {
        return act_own_do($a, function (array &$a): void {
            if ($a['short'] >= 40 && act_own_fight($a)) {
                $a['st']['own']['fights'] = (int)($a['st']['own']['fights'] ?? 0) + 1;
                act_own_say($a, 'harvest_queue');
            }
        });
    }
    return act_feed($a, $a['city'], -3 * $a['strength'], $now);
}

function act_harvest_over(array &$a, string $how): void
{
    act_own_say($a, 'harvest_over', ['price' => money_formatter((int)($a['st']['own']['most'] ?? act_harvest_loaf($a)))]);
}

/** @return array<array{string, int}> */
function act_harvest_reasons(array $a, int $city): array
{
    global $db;
    if ($city === $a['city']) {
        return match ($a['stage']) {
            'thin' => [['The loaves are thinner and the price is not', -7 - 2 * $a['strength']]],
            'hungry' => [['What people have goes on bread, and there is nothing left for anything else', -14 - 6 * $a['strength']]],
            'carts' => [['The carts are in, and the queue has gone to buy something else', 6]],
            default => [],
        };
    }
    if ($a['stage'] === 'thin') {
        return [];
    }
    // whoever sells has a good week of it, and it is on the price of their own bread
    return match ((string)$db->value('SELECT `answer` FROM `v4_act_towns` WHERE `act` = ? AND `city` = ?', [$a['id'], $city], '')) {
        'sell' => [['They are selling grain to ' . city_name($a['city']) . ', by the cart', 12]],
        'help' => [['Carts are leaving for ' . city_name($a['city']) . ', and their own bread is dearer for it', -5]],
        default => [],
    };
}

function act_harvest_plan(array $args): array
{
    return act_own_plan($args, ['A loaf costs ' . money_formatter(MCC_ACT_LOAF[0]) . ' there now, and it will not for long. Nothing breaks and nobody is hurt, but for what happens in a queue.', 'Every other city is asked for grain, and says what it wants for it.']);
}
