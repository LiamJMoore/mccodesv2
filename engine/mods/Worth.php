<?php
declare(strict_types=1);

/**
 * LMCodes: the books. What a player is worth, what it is made of, and what the day did to it (books.php).
 *
 * WHAT COUNTS. worth_of() is the one place it is worked out, and home_net_worth() is its total. A thing counts for the money its owner
 * could have for it today: a house at the price the agent gives back, a car at what the fence pays, a company at its till and what closing
 * it brings, shares and coins at the last price. Money owed counts against. A gang's vault belongs to the gang; gold, goods in a bag and coins in
 * a wallet of the player's own are named on the page and not counted.
 *
 * ONE LINE A DAY. worth_open_day() writes it on the first page a player opens that day, from the skyline's clock (mcc_scene_notes): one look for a line
 * already there, once a day for each sign-in, and nothing after that. The player's own row is locked first, and (`userid`, `day`) is the key, so any
 * number of browsers make one line. The line keeps the number of the last line of the ledger, so that what came after it is known exactly.
 * After MCC_WORTH_DAILY days one line a week is kept, after MCC_WORTH_WEEKLY one in four weeks: some 200 lines at the most for somebody who never misses a day in two years.
 *
 * IN AND OUT. The ledger (engine/Economy.php) has every change to a purse and the page it happened on. A page where money is put into something that is
 * still the player's is a place (MCC_WORTH_PLACES), and what it made is what came out of it, less what went in, plus what there is more of in it now. Buying a
 * share, moving money to the bank or taking a loan is therefore nought, a fee is a cost, and a rise in price is a gain. The kinds always add up to
 * the difference between the two totals; if a purse has moved with no line in the ledger, that is shown as a line of its own.
 *
 * MARKS. The first time the total passes one of MCC_WORTH_MARKS it is stamped inside the cover, for good. It pays nothing.
 */
const MCC_WORTH_DAILY = 100;
const MCC_WORTH_WEEKLY = 730;
const MCC_WORTH_MARKS = [100000, 500000, 1000000, 5000000, 10000000, 50000000, 100000000, 1000000000];

/** What it is made of: part => [name, page, shelf]. What is owed is the last three, and always below nought. */
const MCC_WORTH_PARTS = [
    'cash' => ['On you', 'bank.php', 'cash'], 'bank' => ['City Bank', 'bank.php', 'banks'], 'cyber' => ['Cyber Bank', 'cyberbank.php', 'banks'], 'joint' => ['Your half of the joint account', 'marriage.php', 'banks'],
    'invest' => ['Investment Bank', 'invest.php', 'work'], 'shares' => ['Shares, and dividends due', 'stocks.php', 'work'], 'coins' => ['Coins on the exchange', 'crypto.php', 'work'], 'grid' => ['Plant on the Grid, if sold', 'grid.php', 'work'], 'lab' => ['Machine hall: racks, if sold, and the till', 'lab.php', 'work'],
    'home' => ['Houses, at the agent\'s price', 'deeds.php', 'property'], 'safe' => ['Vault at home', 'house.php', 'property'], 'loft' => ['What the loft would fetch', 'loft.php', 'property'], 'rent' => ['Rent paid ahead', 'deeds.php', 'property'], 'isle' => ['Island vault', 'island.php', 'property'],
    'firms' => ['Companies, if closed today', 'business.php', 'firms'], 'offers' => ['Offers for a company', 'firms.php', 'firms'], 'stakes' => ['Put down on tenders', 'tenders.php', 'firms'], 'club' => ['The club\'s till', 'club.php', 'firms'],
    'cars' => ['Cars, at the fence\'s price', 'motors.php', 'cars'], 'ride' => ['What you travel in', 'vehicles.php', 'cars'],
    'cargo' => ['Trade goods, at cost', 'trade.php', 'goods'], 'store' => ['Island warehouse, at cost', 'island.php', 'goods'], 'bids' => ['Bids you lead with', 'auction.php', 'goods'], 'wants' => ['Set aside for what you want to buy', 'itemmarket.php?see=wanted', 'goods'],
    'loan' => ['The loan shark', 'loanshark.php', 'owed'], 'debt' => ['Your gang\'s loan', 'yourgang.php', 'owed'], 'mortgage' => ['Mortgages', 'deeds.php', 'owed'],
];
/** The shelf the parts stand on: [name, colour]. The colours follow the kind, always in this order. */
const MCC_WORTH_SHELF = ['cash' => ['Cash', '#199E70'], 'banks' => ['Banks', '#C98500'], 'work' => ['Put to work', '#3987E5'], 'property' => ['Property', '#D95926'], 'firms' => ['Companies', '#9085E9'], 'cars' => ['Cars', '#D55181'], 'goods' => ['Goods and bids', '#008300']];

/** Places where money is still yours: key => [name when it gained, the ledger's pages, the parts it holds]. */
const MCC_WORTH_PLACES = [
    'bank' => ['Bank interest, less fees', ['bank.php', 'cyberbank.php'], []],
    'invest' => ['Investment Bank', ['invest.php'], ['invest']],
    'shares' => ['Shares', ['stocks.php'], ['shares']],
    'coins' => ['Coins', ['crypto.php'], ['coins']],
    'grid' => ['The Grid', ['grid.php'], ['grid']],
    'lab' => ['The machine halls', ['lab.php'], ['lab']],
    'property' => ['Property', ['estate.php', 'house.php', 'deeds.php', 'breakin.php', 'loft.php'], ['home', 'safe', 'loft', 'rent', 'mortgage']],
    'island' => ['Your island', ['island.php'], ['isle', 'store']],
    'trade' => ['The trading post', ['trade.php'], ['cargo']],
    'firms' => ['Companies', ['business.php', 'firms.php', 'tenders.php'], ['firms', 'offers', 'stakes']],
    'club' => ['The club', ['club.php'], ['club']],
    'cars' => ['Cars and races', ['motors.php', 'vehicles.php'], ['cars', 'ride']],
    'joint' => ['Marriage', ['marriage.php'], ['joint']],
    'auction' => ['Auction house', ['auction.php'], ['bids']],
    'wants' => ['Buying orders', ['want'], ['wants']],
    'loans' => ['Interest on loans', ['loanshark.php', 'loan'], ['loan', 'debt']],
];

/** Do something whose lines in the ledger belong to $page, whoever's page it happens to be done on. */
function ledger_as(string $page, callable $do): mixed
{
    $was = $GLOBALS['mcc_ledger_page'] ?? null;
    $GLOBALS['mcc_ledger_page'] = $page;
    try {
        return $do();
    } finally {
        $GLOBALS['mcc_ledger_page'] = $was;
    }
}

/**
 * What a player is worth: ['sum', 'parts' => [part => amount] (those that are not nought), 'aside' => coins in their own wallet, 'names' => [part => words]].
 * $u needs userid, money, bankmoney, cybermoney and maxwill. One query, and one more for somebody who owes the loan shark.
 */
function worth_of(array $u, ?int $now = null): array
{
    global $db;
    $now ??= time();
    $id = (int)$u['userid'];
    $sums = ['cash' => (int)$u['money'], 'bank' => max(0, (int)$u['bankmoney']), 'cyber' => max(0, (int)$u['cybermoney'])] + array_fill_keys(array_keys(MCC_WORTH_PARTS), 0);
    $aside = 0;
    $names = [];
    $coins = "FROM `v4_coin_held` AS `k` INNER JOIN `v4_coins` AS `c` ON `c`.`id` = `k`.`coin` AND `c`.`state` = 'live' WHERE `k`.`userid` = ?";
    $rows = $db->all("SELECT 'invest' AS `k`, `amount` + IF(`matures` <= ?, FLOOR(`amount` * `rate` / 1000), 0) AS `n`, '' AS `t` FROM `v3_investments` WHERE `userid` = ?
        UNION ALL SELECT 'shares', SUM(`h`.`shares` * `s`.`price` + `h`.`due`), '' FROM `v3_stock_holdings` AS `h` INNER JOIN `v3_stocks` AS `s` ON `s`.`id` = `h`.`stock` WHERE `h`.`userid` = ?
        UNION ALL SELECT 'coins', FLOOR(SUM(`k`.`qty` * `c`.`price`) / 1000000000), '' {$coins}
        UNION ALL SELECT 'aside', FLOOR(SUM((`k`.`cold` + `k`.`way`) * `c`.`price`) / 1000000000), '' {$coins}
        UNION ALL SELECT 'cargo', SUM(`paid`), '' FROM `v3_trade_cargo` WHERE `userid` = ?
        UNION ALL SELECT 'store', SUM(`paid`), '' FROM `v4_island_store` WHERE `userid` = ?
        UNION ALL SELECT 'isle', `vault`, `name` FROM `v4_islands` WHERE `userid` = ?
        UNION ALL SELECT 'safe', `cash`, '' FROM `v4_estate` WHERE `userid` = ?
        UNION ALL SELECT 'home', `h`.`hPRICE`, `h`.`hNAME` FROM `houses` AS `h` WHERE `h`.`hWILL` = COALESCE((SELECT `own_will` FROM `v4_deeds` WHERE `tenant` = ?), (SELECT `own_will` FROM `v3_spouses` WHERE `userid` = ?), ?)
        UNION ALL SELECT 'home', `h`.`hPRICE`, `h`.`hNAME` FROM `v4_deeds` AS `d` INNER JOIN `houses` AS `h` ON `h`.`hWILL` = `d`.`will` WHERE `d`.`owner` = ?
        UNION ALL SELECT 'rent', `held`, '' FROM `v4_deeds` WHERE `tenant` = ?
        UNION ALL SELECT 'mortgage', `owed`, CONCAT(`borrowed`, '|', `since`, '|', `due`) FROM `v4_mortgages` WHERE `userid` = ? AND `state` = 'on'
        UNION ALL SELECT 'loft', `paid`, `how` FROM `v4_loft_things` WHERE `userid` = ? AND `paid` > 0
        UNION ALL SELECT 'cars', `m`.`cond`, CONCAT(`m`.`model`, '|', `m`.`hot_until`, '|', `m`.`papers`, '|', COALESCE(`s`.`owed`, 0), '|', COALESCE(`s`.`source`, '')) FROM `v4_motor_cars` AS `m` LEFT JOIN `v4_showroom_cars` AS `s` ON `s`.`car` = `m`.`id` WHERE `m`.`userid` = ?
        UNION ALL SELECT 'ride', 0, `vehicle` FROM `v3_vehicles` WHERE `userid` = ?
        UNION ALL SELECT 'firms', CAST(`f`.`till` AS SIGNED) - (SELECT COALESCE(SUM(CAST(`amount` AS SIGNED)), 0) FROM `v4_firm_owed` WHERE `firm` = `f`.`id`), CONCAT(`f`.`kind`, '|', `f`.`size`, '|', `f`.`wa`, '|', `f`.`wb`, '|', `f`.`st`) FROM `v4_firms` AS `f` WHERE `f`.`owner` = ? AND `f`.`state` <> 'closed'
        UNION ALL SELECT 'offers', SUM(CAST(`amount` AS SIGNED)), '' FROM `v4_firm_offers` WHERE `buyer` = ? AND `state` = 'open'
        UNION ALL SELECT 'stakes', SUM(`s`.`paid`), '' FROM `v4_tender_sides` AS `s` INNER JOIN `v4_tenders` AS `t` ON `t`.`id` = `s`.`tender` WHERE `s`.`userid` = ? AND (`t`.`state` = 'open' OR (`t`.`state` = 'work' AND `t`.`bid` = `s`.`bid`))
        UNION ALL SELECT 'club', CAST(`till` AS SIGNED), `name` FROM `v4_clubs` WHERE `userid` = ?
        UNION ALL SELECT 'bids', SUM(`bid`), '' FROM `v3_auctions` WHERE `status` = 'open' AND `bidder` = ?
        UNION ALL SELECT 'wants', SUM(`left_n` * `price`), '' FROM `v4_wants` WHERE `userid` = ? AND `state` = 'open'
        UNION ALL SELECT 'joint', `j`.`balance`, '' FROM `v3_spouses` AS `m` INNER JOIN `v3_joint` AS `j` ON `j`.`a` = LEAST(`m`.`userid`, `m`.`spouse`) AND `j`.`b` = GREATEST(`m`.`userid`, `m`.`spouse`) WHERE `m`.`userid` = ?
        UNION ALL SELECT 'loan', `principal`, CONCAT_WS('|', `repaid`, `taken`, `extra`, `off`, `stops`) FROM `v3_loans` WHERE `userid` = ?
        UNION ALL SELECT 'debt', CAST(`sum` + `fee` + `late` AS SIGNED) - CAST(`paid` AS SIGNED), '' FROM `v4_gang_debts` WHERE `userid` = ? AND `live` = 1 AND `state` = 'owed'
        UNION ALL SELECT 'grid', SUM(FLOOR(`paid` * " . MCC_GRID_BACK . " / 100 * (100000 + `cond`) / 200000) + FLOOR(`due` / 100)), '' FROM `v4_grid_plants` WHERE `userid` = ?
        UNION ALL SELECT 'lab', `till`, `racks` FROM `v4_labs` WHERE `userid` = ?",
        [$now, $id, $id, $id, $id, $id, $id, $id, $id, $id, $id, (int)$u['maxwill'], ...array_fill(0, 17, $id)]);
    foreach ($rows as $r) {
        $n = (int)$r['n'];
        $t = explode('|', (string)$r['t'], 5);
        switch ($r['k']) {
            case 'aside':
                $aside = $n;
                continue 2;
            case 'home':
                $n > 0 && $names['home'][] = (string)$r['t'];
                break;
            case 'joint':
                $n = intdiv($n, 2);                                          // what a divorce would give them
                break;
            case 'loft':
                $n = $r['t'] === 'won' ? 0 : loft_resale(['paid' => $n, 'how' => $r['t']]);
                break;
            case 'cars':
                if (!isset(MCC_MOTORS_MODELS[$t[0]])) {
                    continue 2;
                }
                $names['cars'][] = MCC_MOTORS_MODELS[$t[0]][0];
                // what it takes to be done with the showroom comes off, and nobody buys one that Norris found
                $n = $t[4] === 'order' ? 0 : max(0, motors_price(['model' => $t[0], 'cond' => $n, 'hot_until' => (int)$t[1], 'papers' => (int)$t[2]], $now) - showroom_off(['owed' => (int)$t[3]]));
                break;
            case 'ride':
                $n = isset(MCC_VEHICLES[$t[0]]) ? vehicle_resale($t[0]) : 0;
                break;
            case 'firms':
                $n += worth_firm($t);
                break;
            case 'lab':
                $n += lab_racks_value((string)$r['t'], firm_today($now));
                break;
            case 'mortgage':
                $n = -mortgage_sums(['owed' => $n, 'borrowed' => (int)$t[0], 'since' => (int)$t[1], 'due' => (int)$t[2]], $now)['all'];
                break;
            case 'loan':
                $n = -loan_sums(['principal' => $n, 'repaid' => (int)$t[0], 'taken' => (int)$t[1], 'extra' => (int)$t[2], 'off' => (int)$t[3], 'stops' => (int)$t[4]], $id, $now)['owed'];
                break;
            case 'debt':
                $n = -max(0, $n);
                break;
        }
        $sums[$r['k']] += $n;
    }
    $parts = array_filter(array_intersect_key(array_replace(MCC_WORTH_PARTS, $sums), $sums));
    return ['sum' => array_sum($parts), 'parts' => $parts, 'aside' => $aside, 'names' => $names];
}

/** What closing a company brings beside its till, as firm_close_value() has it, but with the store at its ordinary price: no look at the day's. */
function worth_firm(array $t): int
{
    if (!isset(MCC_FIRMS[$t[0]])) {
        return 0;
    }
    $n = intdiv(firm_worth(['kind' => $t[0], 'size' => (int)$t[1], 'wa' => (int)$t[2], 'wb' => (int)$t[3], 'st' => $st = json_decode($t[4] ?? '', true) ?: []]) * MCC_FIRM_CLOSE_PERCENT, 100);
    foreach ($st['stock'] ?? [] as $good => $qty) {
        $n += (int)($qty * (MCC_FIRM_GOODS[$good]['base'] ?? 0) * MCC_FIRM_STOCK_BACK / 100);
    }
    return $n;
}

/** The day by the city's own clock, in days since 1970, and the noon of one, to write its date. */
function worth_day(?int $now = null): int
{
    return intdiv((int)gmmktime(0, 0, 0, (int)date('n', $now ?? time()), (int)date('j', $now ?? time()), (int)date('Y', $now ?? time())), 86400);
}

function worth_date(int $day, string $how = 'j F Y'): string
{
    return gmdate($how, $day * 86400 + 43200);
}

/** Open the day in the books: true if this was the request that wrote the line. */
function worth_open_day(int $userid, ?int $now = null): bool
{
    global $db;
    $now ??= time();
    $day = worth_day($now);
    if ($db->value('SELECT 1 FROM `v4_worth_days` WHERE `userid` = ? AND `day` = ?', [$userid, $day]) !== null) {
        return false;
    }
    return (bool)$db->transaction(function () use ($db, $userid, $now, $day): bool {
        $u = $db->row('SELECT `userid`, `money`, `bankmoney`, `cybermoney`, `maxwill` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);       // everybody else who wants to open the day waits here
        if ($u === null) {
            return false;
        }
        $last = $db->row('SELECT `day`, `total`, `aside` FROM `v4_worth_days` WHERE `userid` = ? ORDER BY `day` DESC LIMIT 1', [$userid]);
        if ($last !== null && (int)$last['day'] >= $day) {
            return false;
        }
        $w = worth_of($u, $now);
        $line = (int)$db->value('SELECT COALESCE(MAX(`id`), 0) FROM `v3_ledger` WHERE `userid` = ?', [$userid]);
        if ($db->exec('INSERT IGNORE INTO `v4_worth_days` (`userid`, `day`, `at`, `line`, `total`, `aside`, `parts`) VALUES (?, ?, ?, ?, ?, ?, ?)', [$userid, $day, $now, $line, $w['sum'], $w['aside'], json_encode($w['parts'])]) !== 1) {
            return false;
        }
        if ($last !== null && (int)$last['day'] === $day - 1 && ($made = $w['sum'] + $w['aside'] - (int)$last['total'] - (int)$last['aside']) > 0) {      // a coin put out of sight and fetched back has not made a day
            $db->run("INSERT INTO `v4_worth_marks` (`userid`, `kind`, `day`, `amount`) VALUES (?, 'best', ?, ?) ON DUPLICATE KEY UPDATE `day` = IF(VALUES(`amount`) > `amount`, VALUES(`day`), `day`), `amount` = GREATEST(`amount`, VALUES(`amount`))", [$userid, $day - 1, $made]);
        }
        worth_mark($userid, $w['sum'], $day, $last === null);
        // thin the old lines out: a line goes when there is an earlier one in the same week, or, long ago, the same four weeks
        $db->exec('DELETE `a` FROM `v4_worth_days` AS `a` INNER JOIN `v4_worth_days` AS `b` ON `b`.`userid` = `a`.`userid` AND `b`.`day` BETWEEN `a`.`day` - 27 AND `a`.`day` - 1
            AND (FLOOR(`b`.`day` / 7) = FLOOR(`a`.`day` / 7) OR (`a`.`day` < ? AND FLOOR(`b`.`day` / 28) = FLOOR(`a`.`day` / 28))) WHERE `a`.`userid` = ? AND `a`.`day` < ?', [$day - MCC_WORTH_WEEKLY, $userid, $day - MCC_WORTH_DAILY]);
        return true;
    });
}

/** Stamp the sums they have passed. $before: the books are being opened, and nobody knows since when they have had it. Returns the marks: [kind => ['day', 'amount']]. */
function worth_mark(int $userid, int $total, int $day, bool $before = false): array
{
    global $db;
    $has = array_column($db->all('SELECT `kind`, `day`, `amount` FROM `v4_worth_marks` WHERE `userid` = ?', [$userid]), null, 'kind');
    $new = 0;
    foreach (MCC_WORTH_MARKS as $m) {
        if ($total >= $m && !isset($has[$m])) {
            $new = $db->exec('INSERT IGNORE INTO `v4_worth_marks` (`userid`, `kind`, `day`, `amount`) VALUES (?, ?, ?, ?)', [$userid, (string)$m, $before ? 0 : $day, $total]) === 1 ? $m : $new;
            $has[$m] = ['kind' => (string)$m, 'day' => $before ? 0 : $day, 'amount' => $total];
        }
    }
    if ($new > 0 && !$before) {
        event_add($userid, 'You are worth ' . money_formatter($new) . " for the first time. It is stamped in <a href='books.php'>your books</a>, where only you will see it.");
    }
    return $has;
}

/** The skyline's clock: the first page of the day opens the day. One question for each sign-in and day, then none. */
function worth_clock(array $ir): string
{
    global $db;
    $today = date('Y-m-d');
    if (($_SESSION['mcc_books'] ?? '') !== $today) {
        $_SESSION['mcc_books'] = $today;                    // before the work, so that a fault is met once and not on every page
        $asked = $db->num_queries;
        worth_open_day((int)$ir['userid']);
        $GLOBALS['MCC_CLOCK_QUERIES'] = (int)($GLOBALS['MCC_CLOCK_QUERIES'] ?? 0) + $db->num_queries - $asked;      // once a day: timed work, not this page's
    }
    return '';
}
$GLOBALS['mcc_scene_notes'] ??= [];
array_unshift($GLOBALS['mcc_scene_notes'], 'worth_clock');              // first, and it never says anything, so nothing can stop it running

/**
 * What moved between an earlier line of the books and now, by kind, biggest first: ['kinds' => [key => ['name', 'net', 'in', 'out', 'place']], 'diff' => the difference between the two
 * totals]. The nets add up to the difference, always. $w is worth_of() read in the same transaction as the ledger.
 */
function worth_moves(array $base, array $w, int $userid): array
{
    global $db;
    $was = json_decode((string)$base['parts'], true) ?: [];
    $part = fn (string $p): int => (int)($w['parts'][$p] ?? 0) - (int)($was[$p] ?? 0);
    $place = [];
    foreach (MCC_WORTH_PLACES as $key => [, $pages]) {
        $place += array_fill_keys($pages, $key);
    }
    $kinds = [];
    $add = function (string $key, string $name, int $net, int $in = 0, int $out = 0, bool $is = false) use (&$kinds): void {
        $kinds[$key] ??= ['name' => $name, 'net' => 0, 'in' => 0, 'out' => 0, 'place' => $is];
        $kinds[$key]['net'] += $net;
        $kinds[$key]['in'] += $in;
        $kinds[$key]['out'] += $out;
    };
    $unsaid = ['money' => $part('cash'), 'bankmoney' => $part('bank'), 'cybermoney' => $part('cyber')];
    foreach ($db->all("SELECT `page`, `wallet`, SUM(GREATEST(`delta`, 0)) AS `in`, SUM(GREATEST(-`delta`, 0)) AS `out` FROM `v3_ledger` WHERE `userid` = ? AND `id` > ? AND `wallet` IN ('money', 'bankmoney', 'cybermoney') GROUP BY `page`, `wallet`", [$userid, (int)$base['line']]) as $r) {
        [$in, $out] = [(int)$r['in'], (int)$r['out']];
        $unsaid[$r['wallet']] -= $in - $out;
        $key = $place[$r['page']] ?? null;
        $label = $key !== null ? MCC_WORTH_PLACES[$key][0] : ledger_label((string)$r['page']);
        $add($key ?? $label, $label, $in - $out, $in, $out, $key !== null);
    }
    foreach (MCC_WORTH_PLACES as $key => [$name, , $parts]) {
        $more = array_sum(array_map($part, $parts)) + ($key === 'bank' ? $unsaid['bankmoney'] + $unsaid['cybermoney'] : 0) + ($key === 'coins' ? $w['aside'] - (int)$base['aside'] : 0);
        $more !== 0 && $add($key, $name, $more, 0, 0, true);
    }
    $w['aside'] !== (int)$base['aside'] && $add('aside', $w['aside'] > (int)$base['aside'] ? 'Coins put out of sight' : 'Coins back in sight', (int)$base['aside'] - $w['aside'], 0, 0, true);
    $unsaid['money'] !== 0 && $add('unsaid', 'Nobody wrote it down', $unsaid['money']);
    uasort($kinds, fn (array $a, array $b): int => abs($b['net']) <=> abs($a['net']));
    return ['kinds' => $kinds, 'diff' => $w['sum'] - (int)$base['total']];
}

/**
 * Everything the page needs, read as one moment: ['now' => worth_of(), 'gold', 'gang' => null or [name, vault], 'marks', 'days' => the lines of the range, 'base' => the line the sums start from,
 * 'moves', 'points' => [[unix, total], ...]]. $range is a key of MCC_WORTH_RANGES.
 */
const MCC_WORTH_RANGES = ['day' => ['Today', 0], 'week' => ['Week', 7], 'month' => ['Month', 30], 'all' => ['All of it', 100000]];

function worth_books(int $userid, string $range, ?int $now = null): array
{
    global $db;
    $now ??= time();
    worth_open_day($userid, $now);
    $day = worth_day($now);
    return $db->transaction(function () use ($db, $userid, $range, $now, $day): array {
        $u = $db->row('SELECT `u`.`userid`, `u`.`money`, `u`.`bankmoney`, `u`.`cybermoney`, `u`.`maxwill`, `u`.`crystals`, `g`.`gangNAME`, `g`.`gangMONEY` FROM `users` AS `u` LEFT JOIN `gangs` AS `g` ON `g`.`gangID` = `u`.`gang` WHERE `u`.`userid` = ?', [$userid]);
        $w = worth_of($u, $now);
        $days = $db->all('SELECT `day`, `at`, `line`, `total`, `aside`, `parts` FROM `v4_worth_days` WHERE `userid` = ? AND `day` BETWEEN ? AND ? ORDER BY `day`', [$userid, $day - MCC_WORTH_RANGES[$range][1], $day]);
        // the ledger is kept for MCC_LEDGER_DAYS, so what came and went is known for that long
        $base = array_values(array_filter($days, fn (array $d): bool => (int)$d['at'] > $now - (MCC_LEDGER_DAYS - 2) * 86400))[0];
        $points = array_map(fn (array $d): array => [(int)$d['at'], (int)$d['total']], $days);
        if ($range === 'day') {
            // inside a day: every sum earned or spent as it came, a point for each ten minutes. What the places did is only known by its end, so it is in the last step
            $places = array_merge(...array_column(MCC_WORTH_PLACES, 1));
            $at = $points[0][1];
            foreach ($db->all("SELECT MAX(`at`) AS `at`, SUM(`delta`) AS `n` FROM `v3_ledger` WHERE `userid` = ? AND `id` > ? AND `wallet` IN ('money', 'bankmoney', 'cybermoney') AND `page` NOT IN (" . implode(',', array_fill(0, count($places), '?')) . ') GROUP BY FLOOR(`at` / 600) ORDER BY 1', [$userid, (int)$base['line'], ...$places]) as $r) {
                $points[] = [min($now, max((int)$r['at'], $points[0][0])), $at += (int)$r['n']];
            }
        }
        $points[] = [max($now, $points[count($points) - 1][0] + 1), $w['sum']];
        return ['now' => $w, 'gold' => (int)$u['crystals'], 'gang' => $u['gangNAME'] !== null ? [(string)$u['gangNAME'], (int)$u['gangMONEY']] : null, 'marks' => worth_mark($userid, $w['sum'], $day),
            'days' => $days, 'base' => $base, 'moves' => worth_moves($base, $w, $userid), 'points' => $points];
    });
}
