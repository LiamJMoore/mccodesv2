<?php
declare(strict_types=1);

/**
 * LMCodes: a gold find, a comet and a good year (Acts.php). Nobody is hurt by any of them, and that is not to say that nothing happens.
 *
 * GOLD. Word gets out, and residents of every other city who have no job, no gang, no office and no player counting on them come for it, a few at a time. Each buys a shovel (the money goes into the
 * till of the company that had thought of shovels) and pays the Hall's man for a claim (into the act's fund, in the same transaction). While they are there they live there. The fund pays whoever
 * finds something, and whoever turns up to dig (ActsWork.php). When the hole is empty they go home by the clock, some of them sooner, and one in five has got used to the place.
 *
 * THE COMET does nothing at all. The rest of it is people: a shop that sells telescopes, a preacher with a hat, somebody who sells everything they have to a neighbour who does not
 * believe in it. All of it is money that goes from one resident to another, and none of it is new.
 *
 * A GOOD YEAR is good for trade, there and a little next door. At the end there is a long table: the Hall puts in what its Don thinks right (ActsRelief.php), the companies that did best out of the
 * year send something, and what is on the table is bought in the city.
 *
 * The clock, the pieces and what they remember are as in ActsSeason.php, whose act_own_ functions these are.
 */
const MCC_ACT_GOLD = ['come' => 2700, 'last' => 40, 'luck' => 6 * 3600];      // seconds between two lots of them, hours of the rush in which they still come, seconds between two finds that are talked about
const MCC_ACT_GOLD_FOLK = [1 => 40, 2 => 80, 3 => 120];                       // how many come, by strength
const MCC_ACT_GOLD_CLAIM = [150, 10, 4];   // dollars for a claim, and so many more for each level they have, and never more than one part in so many of what is in their pocket
const MCC_ACT_GOLD_LEAST = 800;             // dollars on them, or it is not worth the ticket
const MCC_ACT_GOLD_SHOVEL = [40, 90];
const MCC_ACT_GOLD_LUCK = [400, 1500, 20]; // what a find is worth, from and to, and never more than one part in so many of the fund
const MCC_ACT_GOLD_STAY = 20;              // in a hundred, who has got used to the place
const MCC_ACT_GOLD_BACK = 10;              // people who go home at a time
const MCC_ACT_COMET = ['scope' => 5 * 3600, 'hat' => 7 * 3600, 'sold' => 9 * 3600];
const MCC_ACT_COMET_SCOPE = [60, 240];     // dollars for a telescope, and for a piece of glass that was one yesterday
const MCC_ACT_COMET_HAT = [5, 40, 5];      // what goes into a preacher's hat, from and to, and how many are listening
const MCC_ACT_COMET_SOLD = [200, 900];     // everything they have, as a neighbour sees it
const MCC_ACT_GOOD_DAY = 6;                // percent on a day for each company there
const MCC_ACT_GOOD_GIVES = [2, 4000];      // percent of what a company can spare that it sends to the table, and the most, for each step of strength
const MCC_ACT_GOOD_TABLE = 2400;           // seconds between two companies that send something

/* ---- a gold find ---- */

function act_gold_go(array &$a, int $now): void
{
    $who = act_own_folk($a, 1);
    $a['st']['own'] = ['t' => [], 'firm' => act_own_firm($a, ['garage', 'mine', 'trucks', 'stand', 'cart']), 'n' => 0, 'who' => $who ? resident_plain((string)reset($who)['username']) : 'Somebody'];
}

function act_gold_stage(array &$a, string $stage, int $now): void
{
    match ($stage) {
        'word' => act_own_say($a, 'gold_word', ['who' => $a['st']['own']['who']], 3),
        'rush' => act_own_say($a, 'gold_rush'),
        'dregs' => act_own_say($a, 'gold_dregs', ['n' => (int)$a['st']['own']['n']]),
        default => null,
    };
}

function act_gold_piece(array &$a, int $now): bool
{
    global $db;
    $shovels = $a['st']['own']['firm'] ?? null;
    if ($a['stage'] === 'rush') {
        if ($now < act_span($a)[0] + MCC_ACT_GOLD['last'] * 3600 && $a['st']['own']['n'] < MCC_ACT_GOLD_FOLK[$a['strength']] && act_own_tick($a, 'come', MCC_ACT_GOLD['come'], $now)) {
            return act_own_do($a, function (array &$a) use ($shovels, $now): void {
                $shovels !== null && act_own_boost($a, $shovels['id'], MCC_ACT_OWN_BOOST, $now);
                act_gold_come($a, $shovels, $now);
            });
        }
        if (act_own_tick($a, 'luck', MCC_ACT_GOLD['luck'], $now)) {
            return act_own_do($a, act_gold_luck(...));
        }
    }
    $back = $db->all('SELECT `userid` FROM `v4_act_folk` WHERE `act` = ? AND `state` = 6 AND `next` <= ? ORDER BY `next` LIMIT ' . MCC_ACT_GOLD_BACK, [$a['id'], $now]);
    if ($back) {
        return act_own_do($a, fn (array &$a): array => act_gold_back($a, array_map(intval(...), array_column($back, 'userid')), $now));
    }
    return $a['stage'] === 'rush' && act_feed($a, $a['city'], 5 + 5 * $a['strength'], $now);
}

/** Who might come: residents at home in other cities, of a level to travel there, with no gang, nothing to keep them (act_town_may()) and enough on them. id => row. */
function act_gold_who(array $a, int $n): array
{
    global $db;
    $got = [];
    $first = act_own_from();
    foreach ([[$first, 2147483647], [0, $first - 1]] as [$from, $to]) {
        $some = array_column($db->all('SELECT STRAIGHT_JOIN `r`.`userid`, `r`.`home` FROM `v4_residents` AS `r` FORCE INDEX (PRIMARY) INNER JOIN `users` AS `u` FORCE INDEX (PRIMARY) ON `u`.`userid` = `r`.`userid`
            WHERE `r`.`userid` BETWEEN ? AND ? AND `r`.`state` = 1 AND `r`.`home` <> ? AND `u`.`location` = `r`.`home` AND `u`.`user_level` = 0 AND `u`.`level` >= ? AND `u`.`gang` = 0 AND `u`.`hospital` = 0 AND `u`.`jail` = 0 AND `u`.`money` >= ?
            AND NOT EXISTS (SELECT 1 FROM `v4_act_folk` AS `gf` WHERE `gf`.`userid` = `r`.`userid` AND `gf`.`act` = ?) AND ' . act_unmoved_sql() . '
            ORDER BY `r`.`userid` LIMIT ' . 4 * $n, [$from, $to, $a['city'], hall_state()[$a['city']]['min_level'] ?? 1, MCC_ACT_GOLD_LEAST, $a['id']]), null, 'userid');
        $got += array_intersect_key($some, array_flip(act_town_may(array_keys($some), true)));
        if (count($got) >= $n) {
            break;
        }
    }
    $keys = array_keys($got);
    shuffle($keys);
    return array_intersect_key($got, array_flip(array_slice($keys, 0, $n)));
}

/** A lot of them arrive: a shovel each, a claim each, and a room somewhere. The company first, then the people by number. In a transaction that has the act's row. */
function act_gold_come(array &$a, ?array $shovels, int $now): void
{
    global $db;
    $n = (int)ceil(MCC_ACT_GOLD_FOLK[$a['strength']] * MCC_ACT_GOLD['come'] / (MCC_ACT_GOLD['last'] * 3600));
    $who = act_gold_who($a, $n);
    $f = $shovels !== null && $who ? big_firm($shovels['id']) : null;
    ksort($who);
    [$from, $until] = act_span($a, 'dregs');
    $sold = $came = $fees = 0;
    $rows = $ids = [];
    foreach ($db->all('SELECT `userid`, `level`, `location`, `money`, `hospital`, `jail` FROM `users` WHERE `userid` IN (' . (implode(', ', array_keys($who)) ?: '0') . ') AND `user_level` = 0 ORDER BY `userid` FOR UPDATE') as $u) {
        [$id, $home, $money] = [(int)$u['userid'], (int)$who[$u['userid']]['home'], (int)$u['money']];
        [$base, $each, $part] = MCC_ACT_GOLD_CLAIM;
        $fee = min($base + $each * (int)$u['level'], intdiv($money, $part));
        if ((int)$u['hospital'] > 0 || (int)$u['jail'] > 0 || (int)$u['location'] !== $home || $fee < 50 || !resident_pay($id, -$fee, 'toll') || !act_fund($a['id'], $fee, 'claim', 'A claim, six feet by six', $id, $home)) {
            continue;
        }
        $spade = random_int(...MCC_ACT_GOLD_SHOVEL);
        $sold += $f !== null && resident_pay($id, -$spade, 'firms') ? $spade : 0;
        // one in six has had enough before it is over; the rest go when there is nothing left to dig for
        $next = random_int(1, 6) === 1 ? $now + random_int(8, 20) * 3600 : random_int($from, max($from, $until - 3600));
        $rows[] = "({$a['id']}, {$id}, " . act_cell_folk($a['city'], $id) . ", 6, {$home}, {$a['city']}, {$next})";
        $ids[] = $id;
        $came++;
        $fees += $fee;
    }
    if ($came === 0) {
        return;
    }
    $in = implode(', ', $ids);
    $db->exec("UPDATE `users` SET `location` = ? WHERE `userid` IN ({$in}) AND `user_level` = 0", [$a['city']]);
    $db->exec("UPDATE `v4_residents` SET `home` = ? WHERE `userid` IN ({$in})", [$a['city']]);
    $db->exec('INSERT INTO `v4_act_folk` (`act`, `userid`, `cell`, `state`, `from_city`, `to_city`, `next`) VALUES ' . implode(', ', $rows));
    if ($sold > 0) {
        $f['till'] += $sold;
        firm_book($f['id'], ['other' => $sold]);
        firm_note($f['id'], ['Shovels, to people with mud on their boots: ' . money_formatter($sold) . '.']);
        firm_save($f);
        $a['st']['own']['sold'] = (int)($a['st']['own']['sold'] ?? 0) + $sold;
        $a['st']['own']['n'] >= 10 && act_own_say($a, 'gold_shovels', ['firm' => $shovels['name']]);
    }
    act_count($a['id'], 'short', 1);
    $a['fund'] += $fees;
    act_relief_top($a);                                  // half of what is paid for claims is kept for those who dig
    $was = $a['st']['own']['n'];
    $a['st']['own']['n'] += $came;
    $was < 25 && $was + $came >= 25 && act_own_say($a, 'gold_come', ['n' => $was + $came]);
}

/** One of those who came finds something, and is paid for it out of what everybody paid to look. In a transaction that has the act's row. */
function act_gold_luck(array &$a): void
{
    global $db;
    $all = array_map(intval(...), array_column($db->all('SELECT `userid` FROM `v4_act_folk` WHERE `act` = ? AND `state` = 6 ORDER BY `userid`', [$a['id']]), 'userid'));
    [$lo, $hi, $part] = MCC_ACT_GOLD_LUCK;
    $sum = min(random_int($lo, $hi), intdiv($a['fund'], $part));
    if (!$all || $sum < 50) {
        return;
    }
    $id = $all[random_int(0, count($all) - 1)];
    if (!resident_pay($id, $sum, 'toll') || !act_fund($a['id'], -$sum, 'pay', 'Something yellow, weighed twice', $id)) {
        act_no('There is not that much in it.');
    }
    act_count($a['id'], 'found', 1);
    act_own_say($a, 'gold_luck', ['who' => resident_plain(resident_user_name($id)), 'sum' => money_formatter($sum)]);
}

/** These go home, or say that they are at home. One in a bed, in a cell or on a train gets an hour more. In a transaction that has the act's row: how many went, and how many stayed. */
function act_gold_back(array &$a, array $ids, int $now, bool $last = false): array
{
    global $db;
    sort($ids);
    $in = implode(', ', $ids);
    if ($in === '') {
        return [0, 0];
    }
    $users = array_column($db->all("SELECT `userid`, `location`, `hospital`, `jail`, `gang` FROM `users` WHERE `userid` IN ({$in}) AND `user_level` = 0 ORDER BY `userid` FOR UPDATE"), null, 'userid');
    $busy = string_busy($ids);
    $may = array_flip(act_town_may($ids, true));             // whoever has a post, a company or somebody who counts on them by now has a reason to be there
    $go = $stay = $later = [];
    foreach ($db->all("SELECT `p`.`userid`, `p`.`from_city`, `r`.`home` FROM `v4_act_folk` AS `p` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `p`.`userid` WHERE `p`.`act` = ? AND `p`.`userid` IN ({$in}) AND `p`.`state` = 6 ORDER BY `p`.`userid`", [$a['id']]) as $p) {
        $id = (int)$p['userid'];
        $u = $users[$id] ?? null;
        $wet = act_trouble((int)$p['from_city'], $a['id']);      // nobody goes home into a flood, a fire or a sickness: they wait, and in the end they stay
        $laid = $wet || $u === null || isset($busy[$id]) || (int)$u['hospital'] > 0 || (int)$u['jail'] > 0;
        if ($laid && !$last) {
            $later[] = $id;
        } elseif ($laid || (int)$p['home'] !== $a['city'] || (int)$u['gang'] > 0 || !isset($may[$id]) || crc32("{$a['id']}/stay/{$id}") % 100 < MCC_ACT_GOLD_STAY) {
            $stay[] = $id;
        } else {
            $go[(int)$p['from_city']][] = $id;
        }
    }
    foreach ($go as $city => $some) {
        $some = implode(', ', $some);
        $db->exec("UPDATE `users` SET `location` = ? WHERE `userid` IN ({$some}) AND `user_level` = 0 AND `location` = ?", [$city, $a['city']]);
        $db->exec("UPDATE `v4_residents` SET `home` = ? WHERE `userid` IN ({$some}) AND `home` = ?", [$city, $a['city']]);
        $db->exec("UPDATE `v4_act_folk` SET `state` = 4 WHERE `act` = ? AND `userid` IN ({$some}) AND `state` = 6", [$a['id']]);
    }
    $stay && $db->exec('UPDATE `v4_act_folk` SET `state` = 5 WHERE `act` = ? AND `userid` IN (' . implode(', ', $stay) . ') AND `state` = 6', [$a['id']]);
    $later && $db->exec('UPDATE `v4_act_folk` SET `next` = ? WHERE `act` = ? AND `userid` IN (' . implode(', ', $later) . ') AND `state` = 6', [$now + 3600, $a['id']]);
    $a['st']['own']['stay'] = (int)($a['st']['own']['stay'] ?? 0) + count($stay);
    return [array_sum(array_map(count(...), $go)), count($stay)];
}

function act_gold_over(array &$a, string $how): void
{
    global $db;
    act_gold_back($a, array_map(intval(...), array_column($db->all('SELECT `userid` FROM `v4_act_folk` WHERE `act` = ? AND `state` = 6', [$a['id']]), 'userid')), time(), true);
    $n = (int)($a['st']['own']['stay'] ?? 0);
    act_own_say($a, $n > 1 ? 'gold_over' : 'gold_over_none', ['n' => $n]);
}

/** @return array<array{string, int}> */
function act_gold_reasons(array $a, int $city): array
{
    if ($city !== $a['city']) {
        return $a['stage'] === 'rush' ? [['Some of those who used to work here have gone to look for gold', -2 - 2 * $a['strength']]] : [];
    }
    return match ($a['stage']) {
        'word' => [['Somebody has found something, and the hotels are asking for more towels', 8]],
        'rush' => [['Everybody has come for the gold, and they all need a shovel', 11 + 3 * $a['strength']]],
        'dregs' => [['There is a good deal of second-hand shovel about', -8]],
        default => [],
    };
}

function act_gold_plan(array $args): array
{
    return act_own_plan($args, ['Up to ' . MCC_ACT_GOLD_FOLK[$args['strength']] . ' residents of other cities will come for it, none of them with a job, a gang or an office. They pay for a claim out of their own pockets, go home when it runs out, and about one in five stays.',
        'What they pay is what those who dig are paid with.']);
}

/* ---- a comet ---- */

function act_comet_go(array &$a, int $now): void
{
    $who = act_own_folk($a, 1);
    $a['st']['own'] = ['t' => [], 'firm' => act_own_firm($a, ['stand', 'studio', 'press', 'garage']), 'who' => $who ? resident_plain((string)reset($who)['username']) : 'Somebody'];
}

function act_comet_stage(array &$a, string $stage, int $now): void
{
    match ($stage) {
        'seen' => act_own_say($a, 'comet_seen', ['who' => $a['st']['own']['who']], 3),
        'near' => act_own_say($a, 'comet_near'),
        'gone' => act_own_say($a, 'comet_gone'),
        default => null,
    };
}

function act_comet_piece(array &$a, int $now): bool
{
    if ($a['stage'] === 'gone') {
        return false;
    }
    $shop = $a['st']['own']['firm'] ?? null;
    if ($shop !== null && act_own_tick($a, 'scope', MCC_ACT_COMET['scope'], $now)) {
        return act_own_do($a, function (array &$a) use ($shop, $now): void {
            act_own_boost($a, $shop['id'], MCC_ACT_OWN_BOOST, $now);
            $sum = act_own_sale($shop['id'], array_keys(act_own_folk($a, 2 + $a['strength'])), MCC_ACT_COMET_SCOPE, 'Telescopes, and things that look like telescopes: {sum}.');
            $a['st']['own']['scopes'] = (int)($a['st']['own']['scopes'] ?? 0) + ($sum > 0 ? 1 : 0);
            $a['st']['own']['scopes'] >= 3 && act_own_say($a, 'comet_scopes', ['firm' => $shop['name']]);
        });
    }
    if ($a['stage'] !== 'near') {
        return false;
    }
    if (act_own_tick($a, 'hat', MCC_ACT_COMET['hat'], $now)) {
        return act_own_do($a, act_comet_hat(...));
    }
    if ((int)($a['st']['own']['sold'] ?? 0) < 1 + $a['strength'] && act_own_tick($a, 'sold', MCC_ACT_COMET['sold'], $now)) {
        return act_own_do($a, act_comet_sold(...));
    }
    return false;
}

/** Somebody preaches on a box, and a hat goes round. In a transaction that has the act's row. */
function act_comet_hat(array &$a): void
{
    [$lo, $hi, $n] = MCC_ACT_COMET_HAT;
    $all = act_own_folk($a, $n + 1);
    if (count($all) < 3) {
        return;
    }
    $who = (int)array_key_first($all);
    $sum = 0;
    foreach (act_own_held(array_keys($all)) as $id) {
        $coin = random_int($lo, $hi);
        $sum += $id !== $who && wallet_send($id, $who, 'money', $coin) ? $coin : 0;
    }
    $sum > 0 && act_own_say($a, 'comet_preacher', ['who' => resident_plain((string)$all[$who]['username'])]);
}

/** Somebody sells everything they have, to a neighbour who does not think it is the end of anything. In a transaction that has the act's row. */
function act_comet_sold(array &$a): void
{
    $all = act_own_folk($a, 10);
    uasort($all, fn (array $x, array $y): int => (int)$x['money'] <=> (int)$y['money']);
    [$sells, $buys] = [array_key_first($all), array_key_last($all)];
    if ($sells === $buys) {
        return;
    }
    act_own_held([$sells, $buys]);
    if (wallet_send((int)$buys, (int)$sells, 'money', min(random_int(...MCC_ACT_COMET_SOLD), intdiv((int)$all[$buys]['money'], 10)))) {
        $a['st']['own']['sold'] = (int)($a['st']['own']['sold'] ?? 0) + 1;
        act_own_say($a, 'comet_sold', ['who' => resident_plain((string)$all[$sells]['username']), 'to' => resident_plain((string)$all[$buys]['username'])]);
    }
}

function act_comet_over(array &$a, string $how): void
{
    act_own_say($a, (int)($a['st']['own']['sold'] ?? 0) > 0 ? 'comet_over_sold' : 'comet_over');
}

/** @return array<array{string, int}> */
function act_comet_reasons(array $a, int $city): array
{
    if ($city !== $a['city']) {
        return $a['stage'] === 'near' ? [['It can be seen from there as well, if you stand on something', 2]] : [];
    }
    return match ($a['stage']) {
        'seen' => [['Everybody is out in the evening looking up, and some of them buy something', 5]],
        // the same thing is good for some and bad for others, and which there are more of is up to the city
        'near' => [['Nobody is ordering anything for next week', -5 - 4 * $a['strength']], ['People are buying what they always wanted, while there is time', crc32("{$a['id']}/mood") % (12 + 6 * $a['strength'])]],
        'gone' => [['People have come down from the roofs, and would like their things back', -3]],
        default => [],
    };
}

function act_comet_plan(array $args): array
{
    return act_own_plan($args, ['It does nothing. People will buy telescopes, put coins in a hat, and up to ' . (1 + $args['strength']) . ' of them will sell everything they have to a neighbour.', 'All of that is between residents.']);
}

/* ---- a good year ---- */

function act_good_go(array &$a, int $now): void
{
    $a['st']['own'] = ['t' => [], 'firm' => act_own_firm($a, ['brewery', 'cart', 'ships', 'trucks', 'stand']), 'gave' => []];
}

function act_good_stage(array &$a, string $stage, int $now): void
{
    act_own_say($a, $stage === 'feast' ? 'good_feast' : 'good_good', [], $stage === 'feast' ? 2 : 3);
}

function act_good_piece(array &$a, int $now): bool
{
    if ($a['stage'] === 'feast') {
        return count($a['st']['own']['gave'] ?? []) < 3 + 2 * $a['strength'] && act_own_tick($a, 'table', MCC_ACT_GOOD_TABLE, $now) && act_own_do($a, act_good_gives(...));
    }
    $best = $a['st']['own']['firm'] ?? null;
    if ($best !== null && act_own_tick($a, 'best', 43200, $now)) {
        return act_own_do($a, function (array &$a) use ($best, $now): void {
            act_own_boost($a, $best['id'], MCC_ACT_OWN_BOOST, $now);
            act_own_say($a, 'good_firm', ['firm' => $best['name']]);
        });
    }
    return act_feed($a, $a['city'], MCC_ACT_GOOD_DAY * $a['strength'], $now);
}

/** One of the companies there sends something to the long table, out of what it can spare: the one that can spare most, and then the next. In a transaction that has the act's row. */
function act_good_gives(array &$a): void
{
    global $db;
    $gave = array_map(intval(...), $a['st']['own']['gave'] ?? []);
    $id = (int)$db->value("SELECT `id` FROM `v4_firms` WHERE `npc` = 1 AND `state` = 'open' AND `city` = ? AND `id` NOT IN (" . (implode(', ', $gave) ?: '0') . ') ORDER BY `till` DESC, `id` LIMIT 1', [$a['city']], 0);
    if ($id === 0) {
        return;
    }
    $a['st']['own']['gave'][] = $id;
    $f = big_firm($id);
    if ($f === null || !string_firm_free($id, true)) {   // where a player works the till is partly theirs to worry about
        return;
    }
    $sum = min(MCC_ACT_GOOD_GIVES[1] * $a['strength'], intdiv(max(0, $f['till'] - big_floor($f)) * MCC_ACT_GOOD_GIVES[0], 100));
    if ($sum < 50 || !act_fund($a['id'], $sum, 'firm', substr(resident_plain((string)$f['name']) . ', for the long table', 0, 160), 0, $a['city'])) {
        return;
    }
    $f['till'] -= $sum;
    firm_book($id, ['running' => $sum]);
    firm_note($id, ['Sent something over for the long table: ' . money_formatter($sum) . '.']);
    firm_save($f);
    $a['st']['own']['sum'] = (int)($a['st']['own']['sum'] ?? 0) + $sum;
    act_own_say($a, 'good_table', ['firm' => resident_plain((string)$f['name']), 'sum' => money_formatter($sum)]);
}

function act_good_over(array &$a, string $how): void
{
    act_own_say($a, 'good_over');
}

/** @return array<array{string, int}> */
function act_good_reasons(array $a, int $city): array
{
    if ($city !== $a['city']) {
        return [['There is more in ' . city_name($a['city']) . ' than they can eat, and some of it comes over cheap', 1 + $a['strength']]];
    }
    return $a['stage'] === 'feast' ? [['Everybody is at the long table, and somebody had to sell them the chairs', 14]] : [['Everything has come up, come in or come off', 11 + 3 * $a['strength']]];
}

function act_good_plan(array $args): array
{
    return act_own_plan($args, ['Trade there is good for two and a half days. Then there is a long table: the Hall puts in what its Don thinks right, if the Don is not a player, and up to ' . (3 + 2 * $args['strength']) . ' companies of residents send something.']);
}
