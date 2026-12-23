<?php
declare(strict_types=1);

/**
 * The stock market: twenty made-up companies whose prices move every quarter of an hour, whether anybody looks or not. This
 * file moves the board and does the buying and selling; how a price moves is in SharesModel.php, what players leave with the
 * broker (orders, dividends, big holdings) in Shares.php, and the page's chart and paper in StockFloor.php.
 *
 * Players' trades do not move prices, so nobody can push a price around with a second account, and nothing about a price
 * gives away the next one: see the head of SharesModel.php, and tools/dev/shares_sim.php, which tries.
 *
 * MONEY. Holding is worth MCC_SHARE_GAIN a day, a tenth of a percent, most of it as dividends, and each trade costs 1.5%.
 * There is no limit on what a player may hold: it is their money, and it grows by that tenth of a percent like anybody's.
 * What counts as a big holding (share_big() in Shares.php) goes by level.
 */
const MCC_STOCK_TICK = 900;                 // seconds between price moves
const MCC_STOCK_FEE_PERMILLE = 15;          // 1.5% of every trade, each way; it leaves the game
const MCC_STOCK_DEAL = 2000000000;          // most shares in one deal or one order: what the order book has room to write down
const MCC_STOCK_PURSE = 2147483647;         // what a money column holds: more would be cut off, and lost
const MCC_STOCK_CATCHUP = 672;              // if nobody has been on for a while, replay at most this many ticks (a week)
const MCC_STOCK_KEEP = 7 * 86400;           // price history kept move by move; the days after that (v4_share_days)...
const MCC_STOCK_KEEP_DAYS = 400;            // ...for this many

function stock_fee(int $amount): int
{
    return (int)ceil($amount * MCC_STOCK_FEE_PERMILLE / 1000);
}

/** Called on the first page after each quarter of an hour (engine/boot.php). */
function stocks_clock(): int
{
    global $set;
    if (!isset($set['engine_share_state'])) {
        shares_past();
    }
    return (int)ledger_as('stocks.php', stocks_tick(...));         // an order may be filled on anybody's page
}

/**
 * Move prices if a tick is due. One request claims the tick; others carry on. Returns how many ticks were played.
 */
function stocks_tick(?int $now = null): int
{
    global $db;
    $now ??= time();
    $slot = intdiv($now, MCC_STOCK_TICK);
    $last = (int)$db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_stock_tick'", [], 0);
    if ($last >= $slot) {
        return 0;
    }
    if ($db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_stock_tick' AND `conf_value` = ?", [(string)$slot, (string)$last]) !== 1) {
        return 0;                                // another request took this tick
    }
    $ticks = $last === 0 ? 1 : min($slot - $last, MCC_STOCK_CATCHUP);
    $db->transaction(function () use ($db, $slot, $ticks) {
        $stocks = stocks_board(true);            // locked: a tick still at work, and anybody trading, is waited for
        $st = share_state($db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_share_state'"));
        $points = $days = [];
        for ($i = $ticks - 1; $i >= 0; $i--) {
            $at = ($slot - $i) * MCC_STOCK_TICK;
            foreach (share_tick($stocks, $st, $at) as $e) {
                // what holders are owed is worked out while the shares are as they were; and a split changes the past
                shares_happened($e, $at);
                if (($e['kind'] === 'split' || $e['kind'] === 'merge')) {
                    foreach ($points as $k => $p) {
                        $points[$k][2] = $p[0] === $e['stock'] ? shares_cut($p[2], $e['kind']) : $p[2];
                    }
                    foreach ($days as $k => $d) {
                        $days[$k] = $d[0] === $e['stock'] ? [$d[0], $d[1], ...array_map(fn (int $x): int => shares_cut($x, $e['kind']), array_slice($d, 2, 4)), $d[6]] : $d;
                    }
                }
            }
            $rows = [[0, (int)round($st['index']), 0, null]];
            foreach ($stocks as $id => $s) {
                // the city trades too, more on a day when prices go far. Players' own trades are on top, in the tick they are counted
                $rows[] = [$id, $s['price'], (int)(2000000 / $s['base'] * random_int(50, 130) / 100 * (0.4 + 60 * abs($s['price'] / max(1, $s['prev']) - 1))) + ($i === $ticks - 1 ? $s['traded'] : 0), $s['prev']];
            }
            foreach ($rows as [$id, $price, $vol, $prev]) {
                $points[] = [$id, $at, $price, $vol];
                $day = intdiv($at, 86400);
                $d = $days["{$id}:{$day}"] ?? [$id, $day, $prev ?? $price, $prev ?? $price, $prev ?? $price, $price, 0];
                $days["{$id}:{$day}"] = [$id, $day, $d[2], max($d[3], $price), min($d[4], $price), $price, $d[6] + $vol];
            }
        }
        shares_write($points, $days);
        foreach ($stocks as $id => $s) {
            $db->exec('UPDATE `v3_stocks` SET `price` = ?, `prev` = ?, `yield` = ?, `traded` = 0 WHERE `id` = ?', [$s['price'], $s['prev'], $s['yield'], $id]);
        }
        shares_keep($st);
        $db->exec('DELETE FROM `v3_stock_history` WHERE `at` < ?', [$slot * MCC_STOCK_TICK - MCC_STOCK_KEEP]);
        $db->exec('DELETE FROM `v4_share_days` WHERE `day` < ?', [intdiv($slot * MCC_STOCK_TICK, 86400) - MCC_STOCK_KEEP_DAYS]);
    });
    shares_orders_run($now);
    return $ticks;
}

/** The companies as the model wants them: id => numbers and the trade. */
function stocks_board(bool $lock = false): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT `id`, `price`, `prev`, `base`, `swing`, `trade`, `yield`, `traded` FROM `v3_stocks` ORDER BY `id`' . ($lock ? ' FOR UPDATE' : '')) as $s) {
        $out[(int)$s['id']] = ['trade' => (string)$s['trade']] + array_map('intval', $s);
        $out[(int)$s['id']]['trade'] = (string)$s['trade'];
    }
    return $out;
}

/** Every company with the player's holding: [..., 'shares' => , 'cost' => what they paid for those shares, 'open' => its price as the day began]. */
function stocks_list(int $userid): array
{
    global $db;
    return $db->all('SELECT `s`.*, COALESCE(`h`.`shares`, 0) AS `shares`, COALESCE(`h`.`cost`, 0) AS `cost`, COALESCE(`h`.`due`, 0) AS `due`, COALESCE(`h`.`got`, 0) AS `got`,
                            COALESCE(`h`.`made`, 0) AS `made`, COALESCE(`h`.`big_since`, 0) AS `big_since`, COALESCE(`d`.`open`, `s`.`prev`) AS `open`, `d`.`high`, `d`.`low`, `d`.`vol`
                     FROM `v3_stocks` AS `s` LEFT JOIN `v3_stock_holdings` AS `h` ON `h`.`stock` = `s`.`id` AND `h`.`userid` = ?
                     LEFT JOIN `v4_share_days` AS `d` ON `d`.`stock` = `s`.`id` AND `d`.`day` = ? ORDER BY `s`.`symbol`', [$userid, intdiv(time(), 86400)]);
}

/** Prices for the last $hours, oldest first: [stock id => [price, ...]]. */
function stocks_history(int $hours = 24): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT `stock`, `price` FROM `v3_stock_history` WHERE `at` >= ? ORDER BY `at`', [time() - $hours * 3600]) as $r) {
        $out[(int)$r['stock']][] = (int)$r['price'];
    }
    return $out;
}

/**
 * Buy shares at the current price. Returns ['shares' => , 'price' => , 'paid' => , 'fee' => ] or a string saying
 * why not. $purse is the wallet it comes from. The price is read, the money taken and the shares added in one locked step.
 */
function stock_buy(int $userid, int $stock_id, int $shares, int $level, string $purse = 'money'): array|string
{
    global $db;
    if ($shares < 1 || $shares > MCC_STOCK_DEAL) {
        return 'Say how many shares.';
    }
    $out = 'That could not be bought.';
    $db->attempt(function () use ($db, $userid, $stock_id, $shares, $level, $purse, &$out) {
        $s = $db->row('SELECT `price`, `symbol` FROM `v3_stocks` WHERE `id` = ? FOR UPDATE', [$stock_id]);
        if ($s === null) {
            $out = 'There is no such company.';
            return false;
        }
        $cost = (int)$s['price'] * $shares;
        $fee = stock_fee($cost);
        $db->run('INSERT IGNORE INTO `v3_stock_holdings` (`userid`, `stock`, `shares`, `cost`) VALUES (?, ?, 0, 0)', [$userid, $stock_id]);
        $db->exec('UPDATE `v3_stock_holdings` SET `shares` = `shares` + ?, `cost` = `cost` + ?, `big_since` = IF(`big_since` = 0 AND `shares` >= ?, ?, `big_since`) WHERE `userid` = ? AND `stock` = ?',
            [$shares, $cost, share_big($level), time(), $userid, $stock_id]);
        if (!wallet_take($userid, $purse, $cost + $fee)) {
            $out = 'You need ' . money_formatter($cost + $fee) . ($purse === 'money' ? ' in your pocket' : ' in the bank') . ' (the shares plus the fee).';
            return false;
        }
        $db->exec('UPDATE `v3_stocks` SET `traded` = `traded` + ? WHERE `id` = ?', [$shares, $stock_id]);
        $out = ['shares' => $shares, 'price' => (int)$s['price'], 'paid' => $cost + $fee, 'fee' => $fee];
        return true;
    });
    return $out;
}

/** Sell shares at the current price. Returns ['shares', 'price', 'got', 'fee', 'profit'] or why not. */
function stock_sell(int $userid, int $stock_id, int $shares): array|string
{
    global $db;
    if ($shares < 1) {
        return 'Say how many shares.';
    }
    $out = 'You do not hold that many shares.';
    $db->attempt(function () use ($db, $userid, $stock_id, $shares, &$out) {
        $s = $db->row('SELECT `price` FROM `v3_stocks` WHERE `id` = ? FOR UPDATE', [$stock_id]);
        $h = $db->row('SELECT `shares`, `cost` FROM `v3_stock_holdings` WHERE `userid` = ? AND `stock` = ? FOR UPDATE', [$userid, $stock_id]);
        if ($s === null || $h === null || (int)$h['shares'] < $shares) {
            return false;
        }
        $part = (int)round((int)$h['cost'] * $shares / (int)$h['shares']);      // what those shares cost to buy
        $value = (int)$s['price'] * $shares;
        $fee = stock_fee($value);
        if ((int)$db->value('SELECT `money` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid], 0) + $value - $fee > MCC_STOCK_PURSE) {
            $out = 'That is more than your pocket holds: ' . money_formatter(MCC_STOCK_PURSE) . ' is the most. Sell fewer, or put some money away first.';
            return false;
        }
        $big = share_big((int)$db->value('SELECT `level` FROM `users` WHERE `userid` = ?', [$userid], 1));
        if ($db->exec('UPDATE `v3_stock_holdings` SET `shares` = `shares` - ?, `cost` = `cost` - ?, `made` = `made` + ?, `big_since` = IF(`shares` >= ?, `big_since`, 0) WHERE `userid` = ? AND `stock` = ? AND `shares` >= ?',
                [$shares, $part, $value - $fee - $part, $big, $userid, $stock_id, $shares]) !== 1) {
            return false;
        }
        $db->exec('UPDATE `v3_stocks` SET `traded` = `traded` + ? WHERE `id` = ?', [$shares, $stock_id]);
        wallet_give($userid, 'money', $value - $fee);
        $out = ['shares' => $shares, 'price' => (int)$s['price'], 'got' => $value - $fee, 'fee' => $fee, 'profit' => $value - $fee - $part];
        return true;
    });
    return $out;
}

/** A small line for the last day's prices. Direction is also given in words beside it, never by colour alone. */
function stock_spark(array $prices, bool $up): string
{
    $n = count($prices);
    if ($n < 2) {
        return '';
    }
    $min = min($prices);
    $span = max(1, max($prices) - $min);
    $pts = [];
    foreach ($prices as $i => $p) {
        $pts[] = round(2 + 116 * $i / ($n - 1), 1) . ',' . round(26 - 22 * ($p - $min) / $span, 1);
    }
    return "<svg viewBox='0 0 120 30' width='120' height='30' role='img' aria-label='Price over the last day, from " . number_format($prices[0]) . ' to ' . number_format($prices[$n - 1])
        . "'><polyline points='" . implode(' ', $pts) . "' fill='none' stroke='" . ($up ? '#34D399' : '#FB7185') . "' stroke-width='2' stroke-linejoin='round' stroke-linecap='round' /></svg>";
}
