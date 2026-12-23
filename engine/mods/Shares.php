<?php
declare(strict_types=1);

/**
 * What goes with the exchange (engine/mods/Stocks.php): dividends, orders left with the broker, big holdings, and the
 * record of days and news. Prices are not decided here.
 *
 * Dividends are paid to whoever holds when they are paid, and the price drops by as much, so turning up for the day gains
 * nothing. They wait with the broker until collected.
 *
 * An order is looked at each time the board moves. It takes no money when it is left, so it is no place to hide any: if
 * the purse it names is short when its moment comes, it lapses.
 *
 * A big holding is half of what a player's level allows in one company, kept MCC_SHARE_BIG_DAYS days. Some companies
 * look after such people a little (MCC_SHARE_PERKS), through bonus_provide(); the MCC_SHARE_PERKS_MOST held longest count.
 */
const MCC_SHARE_BIG_DAYS = 14;
const MCC_SHARE_PERKS_MOST = 3;
/** symbol => [kind of bonus, percent, what is said of it]. */
const MCC_SHARE_PERKS = [
    'IRON' => ['gym_gain', 2, 'The bench by the window is kept free for you. 2% more from the gym.'],
    'CURE' => ['hospital_time', 4, 'Their own doctor looks in. Hospital stays are 4% shorter.'],
    'VLT' => ['jail_time', 4, 'They made the locks at the jail, and they talk. Jail stays are 4% shorter.'],
    'RUSH' => ['job_pay', 3, 'Your envelope arrives first and has not been opened. 3% more from your job.'],
    'PRSS' => ['exp_gain', 1, 'You read tomorrow\'s paper tonight. 1% more experience.'],
    'NEON' => ['crime_pay', 1, 'You hear who won. 1% more from crimes.'],
    'WING' => ['heist_pay', 2, 'One crate goes on the plane with no name on it. 2% more from heists.'],
];
/** What can be left with the broker: [what it is called, whether it waits for the price to come down]. */
const MCC_SHARE_ORDERS = ['buy' => ['Buy if it falls to', true], 'sell' => ['Sell if it climbs to', false], 'stop' => ['Sell if it falls to', true], 'up' => ['Tell me if it climbs to', false], 'down' => ['Tell me if it falls to', true]];
const MCC_SHARE_ORDERS_MOST = 12;
const MCC_SHARE_ORDER_DAYS = 14;

const MCC_SHARE_BIG_LEVEL = 25;            // shares of one company, for each level, that make a big holding
/** How many shares of one company are a big holding at a level. */
function share_big(int $level): int
{
    return MCC_SHARE_BIG_LEVEL * max(1, $level);
}

/** A price or a level after a split or a merger. */
function shares_cut(int $x, string $kind): int
{
    return $kind === 'split' ? max(1, intdiv($x + 1, 2)) : $x * 2;
}

/** Keep the state of the market where every page has it to hand. */
function shares_keep(array $st): void
{
    global $db, $set;
    $set['engine_share_state'] = (string)json_encode($st);
    if ($db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_share_state' FOR UPDATE") === null) {
        $db->run("INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) VALUES ('engine_share_state', ?, 'string')", [$set['engine_share_state']]);
    } else {
        $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_share_state'", [$set['engine_share_state']]);
    }
}

/** Many rows of history and of days at once. $points: [stock, at, price, volume]; $days: [stock, day, open, high, low, close, volume]. */
function shares_write(array $points, array $days): void
{
    global $db;
    foreach (array_chunk($points, 700) as $some) {
        $db->run('INSERT IGNORE INTO `v3_stock_history` (`stock`, `at`, `price`, `vol`) VALUES ' . implode(', ', array_fill(0, count($some), '(?, ?, ?, ?)')), array_merge(...$some));
    }
    foreach (array_chunk($days, 400) as $some) {
        $db->run('INSERT INTO `v4_share_days` (`stock`, `day`, `open`, `high`, `low`, `close`, `vol`) VALUES ' . implode(', ', array_fill(0, count($some), '(?, ?, ?, ?, ?, ?, ?)'))
            . ' ON DUPLICATE KEY UPDATE `high` = GREATEST(`high`, VALUES(`high`)), `low` = LEAST(`low`, VALUES(`low`)), `close` = VALUES(`close`), `vol` = `vol` + VALUES(`vol`)', array_merge(...array_map('array_values', $some)));
    }
}

/** Something share_tick() said happened. The companies are locked by whoever calls. */
function shares_happened(array $e, int $at): void
{
    global $db;
    $id = $e['stock'];
    if ($e['kind'] === 'pays') {
        if ($e['n'] > 0) {
            $db->exec('UPDATE `v3_stock_holdings` SET `due` = `due` + FLOOR(`shares` * ? / 100) WHERE `stock` = ? AND `shares` > 0', [$e['n'], $id]);
        }
    } elseif ($e['kind'] === 'split' || $e['kind'] === 'merge') {
        $half = $e['kind'] === 'split';
        // the odd share of a merger is paid for, at what it was worth the moment before
        $half ? $db->exec('UPDATE `v3_stock_holdings` SET `shares` = `shares` * 2 WHERE `stock` = ?', [$id])
            : $db->exec('UPDATE `v3_stock_holdings` SET `due` = `due` + MOD(`shares`, 2) * ?, `cost` = `cost` - IF(MOD(`shares`, 2) = 1, ROUND(`cost` / `shares`), 0), `shares` = FLOOR(`shares` / 2) WHERE `stock` = ? AND `shares` > 0', [$e['from'], $id]);
        $new = fn (string $c): string => $half ? "`{$c}` = GREATEST(1, FLOOR((`{$c}` + 1) / 2))" : "`{$c}` = `{$c}` * 2";
        $db->exec("UPDATE `v3_stock_history` SET {$new('price')} WHERE `stock` = ?", [$id]);
        $db->exec("UPDATE `v4_share_days` SET {$new('open')}, {$new('high')}, {$new('low')}, {$new('close')} WHERE `stock` = ?", [$id]);
        $db->exec("UPDATE `v4_share_news` SET {$new('was')}, {$new('now')} WHERE `stock` = ?", [$id]);
        $db->exec("UPDATE `v4_share_orders` SET {$new('price')}, `shares` = " . ($half ? '`shares` * 2' : 'IF(`shares` = 0, 0, GREATEST(1, FLOOR(`shares` / 2)))') . ' WHERE `stock` = ?', [$id]);
    }
    $db->run('INSERT INTO `v4_share_news` (`stock`, `at`, `kind`, `was`, `now`, `n`) VALUES (?, ?, ?, ?, ?, ?)', [$id, $at, $e['kind'], $e['kind'] === 'split' ? shares_cut($e['from'], 'split') : ($e['kind'] === 'merge' ? $e['to'] : $e['from']), $e['to'], $e['n']]);
}

/**
 * The first day of the new exchange. A company needs a past to draw, so each is given the quarter behind it: what is known of it, and
 * before that a walk backwards from its first known price. It says nothing about what comes next. Runs once.
 */
function shares_past(?int $now = null): void
{
    global $db;
    $now ??= time();
    if ((int)$db->value("SELECT GET_LOCK(CONCAT('mcc_shares_', LEFT(MD5(DATABASE()), 16)), 0)") !== 1) {
        return;
    }
    try {
        if ($db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_share_state'") !== null) {
            return;
        }
        $db->transaction(function () use ($db, $now) {
            $known = [];
            foreach ($db->all('SELECT `stock`, `at`, `price` FROM `v3_stock_history` ORDER BY `at`') as $r) {
                $known[(int)$r['stock']][] = [(int)$r['at'], (int)$r['price']];
            }
            // up to the last move there was: what is due since then is played, not made up
            $last = (int)$db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_stock_tick'", [], 0);
            $slot = intdiv($now, MCC_STOCK_TICK);
            $slot = ($last === 0 ? $slot : min($slot, max($last, $slot - MCC_STOCK_CATCHUP))) * MCC_STOCK_TICK;
            $from = $slot - MCC_STOCK_KEEP;
            $points = $days = [];
            foreach (stocks_board(true) + [0 => ['id' => 0, 'price' => MCC_SHARE_INDEX, 'swing' => 12, 'base' => 0]] as $id => $s) {
                [$at, $price] = $known[$id][0] ?? [$slot, $s['price']];
                $new = [];
                $usual = $s['swing'] * MCC_SHARE_DAY / sqrt(96);
                $vol = fn (): int => $s['base'] > 0 ? (int)(2000000 / $s['base'] * random_int(40, 160) / 100) : 0;
                for ($t = $at - MCC_STOCK_TICK, $p = $price; $t >= $from; $t -= MCC_STOCK_TICK) {
                    $p = stock_step($p, $usual * share_shock(50, 5));
                    $new[] = [$id, $t, $p, $vol()];
                }
                $line = array_merge(array_reverse($new), array_map(fn (array $k): array => [$id, $k[0], $k[1], $vol()], $known[$id] ?? ($id === 0 ? [] : [[$slot, $price]])));
                array_push($points, ...$line);
                $by = [];
                foreach ($line as [, $t, $p, $v]) {
                    $d = intdiv($t, 86400);
                    $open = $by[$d][2] ?? $by[$d - 1][5] ?? $p;
                    $by[$d] = [$id, $d, $open, max($by[$d][3] ?? $open, $p), min($by[$d][4] ?? $open, $p), $p, ($by[$d][6] ?? 0) + $v];
                }
                $first = array_key_first($by);
                $close = $by[$first][2];
                for ($d = $first - 1; $d > intdiv($slot, 86400) - 90; $d--) {
                    $open = stock_step($close, $usual * sqrt(96) * share_shock(50, 3));
                    $by[$d] = [$id, $d, $open, share_round(max($open, $close) * (1 + $usual * random_int(1, 5))), max(1, share_round(min($open, $close) * (1 - $usual * random_int(1, 5)))), $close, $vol() * 96];
                    $close = $open;
                }
                array_push($days, ...array_values($by));
            }
            shares_write($points, $days);
            shares_keep(share_state(null));
        });
    } finally {
        $db->run("SELECT RELEASE_LOCK(CONCAT('mcc_shares_', LEFT(MD5(DATABASE()), 16)))");
    }
}

// ---- dividends

/** Take what is waiting. Returns how much. */
function shares_collect(int $userid): int
{
    global $db;
    $sum = 0;
    $db->attempt(function () use ($db, $userid, &$sum) {
        $sum = array_sum(array_map('intval', array_column($db->all('SELECT `due` FROM `v3_stock_holdings` WHERE `userid` = ? ORDER BY `stock` FOR UPDATE', [$userid]), 'due')));
        if ($sum < 1 || (int)$db->value('SELECT `money` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid], 0) + $sum > MCC_STOCK_PURSE) {
            $sum = 0;                                  // a pocket that full takes no more: it waits here until there is room
            return false;
        }
        $db->exec('UPDATE `v3_stock_holdings` SET `got` = `got` + `due`, `due` = 0 WHERE `userid` = ? AND `due` > 0', [$userid]);
        return wallet_give($userid, 'money', $sum);
    });
    return max(0, $sum);
}

// ---- orders

/** The player's orders, oldest first. */
function shares_orders(int $userid): array
{
    global $db;
    return $db->all('SELECT `o`.*, `s`.`symbol`, `s`.`name`, `s`.`price` AS `stands` FROM `v4_share_orders` AS `o` INNER JOIN `v3_stocks` AS `s` ON `s`.`id` = `o`.`stock` WHERE `o`.`userid` = ? ORDER BY `o`.`id`', [$userid]);
}

/** Null when it is left with the broker, or why not. */
function shares_order(int $userid, int $stock, string $kind, int $shares, int $price, string $purse, int $level): ?string
{
    global $db;
    if (!isset(MCC_SHARE_ORDERS[$kind]) || !in_array($purse, ['money', 'bankmoney'], true)) {
        return 'Pick what the broker should do.';
    }
    if ($price < 1 || $price > 100000000) {
        return 'Say at what price.';
    }
    $tells = $kind === 'up' || $kind === 'down';
    if (!$tells && ($shares < 1 || $shares > MCC_STOCK_DEAL)) {
        return 'Say how many shares.';
    }
    $why = 'There is no such company.';
    $db->attempt(function () use ($db, $userid, $stock, $kind, $shares, $price, $purse, $tells, &$why) {
        $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $now = $db->value('SELECT `price` FROM `v3_stocks` WHERE `id` = ?', [$stock]);
        if ($now === null) {
            return false;
        }
        if (MCC_SHARE_ORDERS[$kind][1] ? $price >= (int)$now : $price <= (int)$now) {
            $why = 'It stands at ' . money_formatter((int)$now) . ' already. ' . (MCC_SHARE_ORDERS[$kind][1] ? 'Name a lower price.' : 'Name a higher price.');
            return false;
        }
        if ((int)$db->value('SELECT COUNT(*) FROM `v4_share_orders` WHERE `userid` = ?', [$userid]) >= MCC_SHARE_ORDERS_MOST) {
            $why = 'The broker keeps ' . MCC_SHARE_ORDERS_MOST . ' notes for one person. Take one back first.';
            return false;
        }
        $db->run('INSERT INTO `v4_share_orders` (`userid`, `stock`, `kind`, `shares`, `price`, `purse`, `until`) VALUES (?, ?, ?, ?, ?, ?, ?)', [$userid, $stock, $kind, $tells ? 0 : $shares, $price, $purse, time() + MCC_SHARE_ORDER_DAYS * 86400]);
        $why = null;
        return true;
    });
    return $why;
}

function shares_order_drop(int $userid, int $id): bool
{
    global $db;
    return $db->exec('DELETE FROM `v4_share_orders` WHERE `id` = ? AND `userid` = ?', [$id, $userid]) === 1;
}

/** Everything whose price has come. Called after a tick, by the one request that made it. An order is taken off the book before it is carried out. */
function shares_orders_run(?int $now = null): int
{
    global $db;
    $now ??= time();
    $done = 0;
    foreach ($db->all("SELECT `o`.*, `s`.`symbol`, `s`.`price` AS `stands`, `u`.`level`, `h`.`shares` AS `held` FROM `v4_share_orders` AS `o` INNER JOIN `v3_stocks` AS `s` ON `s`.`id` = `o`.`stock` INNER JOIN `users` AS `u` ON `u`.`userid` = `o`.`userid`
            LEFT JOIN `v3_stock_holdings` AS `h` ON `h`.`userid` = `o`.`userid` AND `h`.`stock` = `o`.`stock`
            WHERE `o`.`until` <= ? OR (`o`.`kind` IN ('buy', 'stop', 'down') AND `s`.`price` <= `o`.`price`) OR (`o`.`kind` IN ('sell', 'up') AND `s`.`price` >= `o`.`price`) ORDER BY `o`.`id` LIMIT 200", [$now]) as $o) {
        if ($db->exec('DELETE FROM `v4_share_orders` WHERE `id` = ?', [(int)$o['id']]) !== 1) {
            continue;
        }
        $id = (int)$o['userid'];
        $what = "<a href='stocks.php?s={$o['stock']}'>" . e($o['symbol']) . '</a>';
        if ((int)$o['until'] <= $now) {
            $said = "Your note with the broker about {$what} at " . money_formatter((int)$o['price']) . ' ran out. The price never got there.';
        } elseif ($o['kind'] === 'up' || $o['kind'] === 'down') {
            $said = "{$what} has " . ($o['kind'] === 'up' ? 'climbed' : 'fallen') . ' to ' . money_formatter((int)$o['stands']) . '. You asked to be told at ' . money_formatter((int)$o['price']) . '.';
        } elseif ($o['kind'] === 'buy') {
            $r = stock_buy($id, (int)$o['stock'], (int)$o['shares'], (int)$o['level'], $o['purse'] === 'bankmoney' ? 'bankmoney' : 'money');
            $said = is_string($r) ? "The broker could not buy {$what} for you. {$r}" : 'The broker bought you ' . number_format($r['shares']) . " {$what} at " . money_formatter($r['price']) . ', ' . money_formatter($r['paid']) . ' with the fee.';
        } else {
            $r = stock_sell($id, (int)$o['stock'], min((int)$o['shares'], (int)$o['held']));
            $said = is_string($r) ? ((int)$o['held'] > 0 ? "The broker could not sell {$what} for you. {$r}" : "The broker had nothing to sell: you hold no {$what}.") : 'The broker sold ' . number_format($r['shares']) . " {$what} at " . money_formatter($r['price']) . '. You have ' . money_formatter($r['got']) . ' for them, ' . ($r['profit'] >= 0 ? 'up ' : 'down ') . money_formatter(abs($r['profit'])) . '.';
        }
        event_add($id, $said);
        $done++;
    }
    return $done;
}

// ---- big holdings

/** Of rows with symbol, shares and big_since, those that look after a player now: symbol => perk, the longest held first. */
function shares_perks(array $rows, int $level, ?int $now = null): array
{
    $now ??= time();
    $rows = array_filter($rows, fn (array $r): bool => isset(MCC_SHARE_PERKS[$r['symbol']]) && (int)$r['big_since'] > 0 && (int)$r['big_since'] <= $now - MCC_SHARE_BIG_DAYS * 86400 && (int)$r['shares'] >= share_big($level));
    usort($rows, fn (array $a, array $b): int => [(int)$a['big_since'], $a['symbol']] <=> [(int)$b['big_since'], $b['symbol']]);
    return array_intersect_key(MCC_SHARE_PERKS, array_flip(array_column(array_slice($rows, 0, MCC_SHARE_PERKS_MOST), 'symbol')));
}

/** One query a player, and only when a kind is asked for that a company gives. */
function shares_bonus(int $userid, string $kind): int
{
    global $db;
    static $kept = [];
    if (!in_array($kind, array_column(MCC_SHARE_PERKS, 0), true)) {
        return 0;
    }
    $kept[$userid] ??= (function () use ($db, $userid): array {
        $rows = $db->all('SELECT `s`.`symbol`, `h`.`shares`, `h`.`big_since`, `u`.`level` FROM `v3_stock_holdings` AS `h` INNER JOIN `v3_stocks` AS `s` ON `s`.`id` = `h`.`stock` INNER JOIN `users` AS `u` ON `u`.`userid` = `h`.`userid`
                          WHERE `h`.`userid` = ? AND `h`.`big_since` > 0', [$userid]);
        return array_column($rows ? shares_perks($rows, (int)$rows[0]['level']) : [], 1, 0);
    })();
    return $kept[$userid][$kind] ?? 0;
}

bonus_provide('shares_bonus', 'Shares you hold', 'stocks.php');

// ---- the record

/** A company's days (0 is the index), oldest first: [['day', 'open', 'high', 'low', 'close', 'vol'], ...]. */
function shares_days(int $stock, int $days): array
{
    global $db;
    return array_map(fn (array $r): array => array_map('intval', $r), $db->all('SELECT `day`, `open`, `high`, `low`, `close`, `vol` FROM `v4_share_days` WHERE `stock` = ? AND `day` > ? ORDER BY `day`', [$stock, intdiv(time(), 86400) - $days]));
}

/** What has happened to a company, or to the whole market with 0, newest first. */
function shares_news(int $stock, int $limit = 8): array
{
    global $db;
    return $db->all('SELECT * FROM `v4_share_news` WHERE `stock` = ? ORDER BY `at` DESC, `id` DESC LIMIT ' . max(1, min(40, $limit)), [$stock]);
}
