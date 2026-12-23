<?php
declare(strict_types=1);

/**
 * LMCodes: cryptocurrency. Half a dozen made-up coins on an exchange that never closes, or hardly ever, for game money only.
 * Nothing here has ever heard of a real coin, a real price or real money.
 *
 * PRICES move every five minutes, all day and night, by chance alone (coin_step). Players' trades do not move them. Whatever has
 * just happened, the price a coin can expect to have next is the price it has now: a coin that has crashed is not due to
 * recover, and one that is climbing is not going to go on. So there is no way of buying and selling that comes out ahead,
 * and the fees put every one of them a little behind. tools/dev/coins_sim.php plays out the usual clever ideas and says what
 * they made. What does carry over from one hour to the next is how jumpy a coin is (`mood`), and the page says so.
 *
 * A fair price that wanders for ever ends near nothing, so coins come and go. One that has fallen to a twentieth of its
 * first price is taken off the board, and one that has gone up twenty-five times is bought by a bank: both pay everybody the last price, which
 * is what the coins were worth anyway. Some can simply stop one night, and those are worth nothing. A new one takes the place.
 *
 * WHAT IS KEPT ON THE EXCHANGE can be seen and reached: it counts in the net worth, the five biggest accounts are on the wall,
 * the courts and the loan shark can sell it (coins_seize), and now and then somebody breaks in. What is in a player's own wallet is
 * seen and touched by none of them. That is CoinsWallet.php. The page is crypto.php, and what it draws CoinsView.php.
 *
 * WHAT ANYBODY CAN HAVE IN is MCC_COIN_CAP percent of a day's work at their level, counted at what they paid. The chance of ever
 * having k times that out again is less than one in k, whatever they do.
 *
 * For other parts of the game:
 *     coins_open($userid)              dollars on the exchange, which anybody could find out
 *     coins_hidden($userid)            dollars in their own wallet or on the way: for their eyes only
 *     coins_seize($userid, $sum)       sell what is on the exchange to pay a debt; what was raised, up to $sum
 */
const MCC_COIN_TICK = 300;                 // seconds between moves
const MCC_COIN_DAY = 288;                  // moves in a day, and the most that are played if nobody has been on for a while
const MCC_COIN_FIRST = 30;                 // days of history a new game's exchange opens with
const MCC_COIN_FEE = 10;                   // thousandths of every trade, each way
const MCC_COIN_CAP = 300;                  // percent of a day's work: the most a player can have in coins, at what they paid
const MCC_COIN_LEAST = 100;                // dollars, for a purchase
const MCC_COIN_ORDERS = 8;                 // standing orders and bells one player can have
const MCC_COIN_ORDER_DAYS = 14;
const MCC_COIN_BOARD = 6;                  // coins on the board
const MCC_COIN_FLOOR = 20;                 // a twentieth of its first price, and it is taken off
const MCC_COIN_ROOF = 25;                  // times its first price, and it is bought up
const MCC_COIN_HACK = 1 / 25;              // how many times a day somebody breaks into the exchange...
const MCC_COIN_HACKED = [40, 100];         // ...and the thousandths of everything that go with them
const MCC_COIN_SHUT = 1 / 12;              // how many times a day it shuts its doors...
const MCC_COIN_SHUT_FOR = [30, 150];       // ...and for how many minutes
const MCC_COIN_MOODS = [0.6, 1.0, 2.2];    // quiet, ordinary, wild: times the coin's own swing
const MCC_COIN_TOGETHER = 0.6;             // how much of a move the whole market shares
const MCC_COIN_JUMP = [0.35, 1.6];         // sudden jumps in a day, and their size in times the coin's daily swing
const MCC_COIN_SPANS = [900 => 2, 7200 => 8, 28800 => 31];     // seconds in a candle => days they are kept
/** Prices are kept in hundred-thousandths of a dollar and coins in ten-thousandths, so a value is qty x price over this. */
const MCC_COIN_ONE = 1000000000;

function coin_book(): array
{
    static $book = null;
    return $book ??= require dirname(__DIR__) . '/coins/book.php';
}

function coin_words(string $of): array
{
    static $words = null;
    $words ??= require dirname(__DIR__) . '/coins/words.php';
    return $words[$of];
}

function coin_name(string $symbol): string
{
    return coin_book()[$symbol][0] ?? $symbol;
}

/** Dollars, rounded down. */
function coin_worth(int $qty, int $price): int
{
    return intdiv($qty * $price, MCC_COIN_ONE);
}

function coin_fee(int $sum): int
{
    return intdiv($sum * MCC_COIN_FEE + 999, 1000);
}

function coin_cap(int $level): int
{
    return days_share(MCC_COIN_CAP, $level);
}

// ---- how a price moves

function coin_chance(): float
{
    return random_int(1, 1 << 52) / (1 << 52);
}

/** An ordinary bell curve: 0 on average, give or take 1. */
function coin_bell(): float
{
    return sqrt(-2 * log(coin_chance())) * cos(6.283185307179586 * coin_chance());
}

/**
 * One move. $b is the coin's entry in the book, $mood how jumpy it is (and changes), $all the part of the move the whole market shares.
 * 0 is the end of it. On average, over everything that can happen, what comes back is exactly $price: each of the three
 * ways it moves has its own average taken out, and a coin that can die gains by living just what it stands to lose.
 */
function coin_step(float $price, array $b, int &$mood, float $all): float
{
    static $root = null;
    $root ??= sqrt(MCC_COIN_DAY);
    $s = $b[1] / $root * MCC_COIN_MOODS[$mood];
    $price *= exp($s * (MCC_COIN_TOGETHER * $all + sqrt(1 - MCC_COIN_TOGETHER ** 2) * coin_bell()) - $s * $s / 2);
    if (coin_chance() < MCC_COIN_JUMP[0] / MCC_COIN_DAY) {
        $s = $b[1] * MCC_COIN_JUMP[1];
        $price *= exp($s * coin_bell() - $s * $s / 2);
    }
    if ($b[3] > 0) {
        $end = 1 / ($b[3] * MCC_COIN_DAY);
        if (coin_chance() < $end) {
            return 0.0;
        }
        $price /= 1 - $end;
    }
    $turn = coin_chance();                       // the mood has nothing to do with which way the price went
    $mood = match ($mood) {
        0 => $turn < .006 ? 1 : 0,
        2 => $turn < .010 ? 1 : 2,
        default => $turn < .005 ? 0 : ($turn < .008 ? 2 : 1),
    };
    return $price;
}

/** Put one price on the candles being drawn. */
function coin_draw(array &$candles, int $coin, int $at, float $from, float $to): void
{
    foreach (MCC_COIN_SPANS as $span => $days) {
        $slot = intdiv($at - 1, $span) * $span;
        $c = &$candles[$coin][$span][$slot];
        $c ??= [$from, $from, $from, $from];
        $c = [$c[0], max($c[1], $to), min($c[2], $to), $to];
        unset($c);
    }
}

function coin_draw_save(array $candles): void
{
    global $db;
    $rows = [];
    foreach ($candles as $coin => $spans) {
        foreach ($spans as $span => $slots) {
            foreach ($slots as $at => $c) {
                $rows[] = [$coin, $span, $at, ...array_map(fn ($p): int => max(1, (int)round($p)), $c)];
            }
        }
    }
    foreach (array_chunk($rows, 200) as $some) {
        $db->run('INSERT INTO `v4_coin_candles` (`coin`, `span`, `at`, `o`, `h`, `l`, `c`) VALUES ' . implode(', ', array_fill(0, count($some), '(?, ?, ?, ?, ?, ?, ?)'))
            . ' ON DUPLICATE KEY UPDATE `h` = GREATEST(`h`, VALUES(`h`)), `l` = LEAST(`l`, VALUES(`l`)), `c` = VALUES(`c`)', array_merge(...$some));
    }
}

function coin_news(int $coin, string $kind, int $at, array $with = [], int $was = 0, int $now = 0): void
{
    global $db;
    $pool = coin_words($kind);
    $text = strtr($pool[random_int(0, count($pool) - 1)], $with);
    if ($db->value('SELECT 1 FROM (SELECT `text` FROM `v4_coin_news` ORDER BY `id` DESC LIMIT 12) AS `n` WHERE `text` = ? LIMIT 1', [$text]) !== null) {
        $text = strtr($pool[random_int(0, count($pool) - 1)], $with);
    }
    $db->run('INSERT INTO `v4_coin_news` (`coin`, `at`, `text`, `was`, `now`) VALUES (?, ?, ?, ?, ?)', [$coin, $at, $text, $was, $now]);
}

function coin_launch(string $symbol, int $now, bool $quiet = false): int
{
    global $db;
    $first = (int)round(coin_book()[$symbol][2] * 100000);
    $id = $db->insert('v4_coins', ['symbol' => $symbol, 'price' => $first, 'prev' => $first, 'start' => $first, 'launched' => $now]);
    if (!$quiet) {
        coin_news($id, 'launch', $now, ['{name}' => coin_name($symbol)], 0, $first);
    }
    return $id;
}

/** The exchange's first day: six coins, with a month behind them that ends at the price they start from. */
function coins_begin(int $slot): void
{
    global $db;
    $candles = [];
    $rows = [];
    foreach (array_slice(array_keys(coin_book()), 0, MCC_COIN_BOARD) as $symbol) {
        $id = coin_launch($symbol, ($slot - MCC_COIN_FIRST * MCC_COIN_DAY) * MCC_COIN_TICK, true);
        $rows[$id] = [$symbol, [0 => coin_book()[$symbol][2] * 100000.0], 1];
    }
    $n = MCC_COIN_FIRST * MCC_COIN_DAY;
    for ($i = 1; $i <= $n; $i++) {
        $all = coin_bell();
        foreach ($rows as $id => [$symbol, $path, $mood]) {
            $next = coin_step(end($path), [3 => 0] + coin_book()[$symbol], $mood, $all);      // the ones that died in that month are not on the board
            $rows[$id][1][] = $next;
            $rows[$id][2] = $mood;
        }
    }
    foreach ($rows as $id => [$symbol, $path, $mood]) {
        $scale = $path[0] / $path[$n];
        for ($i = 1; $i <= $n; $i++) {
            coin_draw($candles, $id, ($slot - $n + $i) * MCC_COIN_TICK, $path[$i - 1] * $scale, $path[$i] * $scale);
        }
        $db->exec('UPDATE `v4_coins` SET `prev` = ?, `mood` = ? WHERE `id` = ?', [max(1, (int)round($path[$n - 1] * $scale)), $mood, $id]);
        for ($day = 6; $day >= 0; $day--) {                                     // and a line in the paper for the largest move of each of the last few days
            $best = null;
            for ($i = $n - ($day + 1) * MCC_COIN_DAY + 24; $i <= $n - $day * MCC_COIN_DAY; $i += 24) {
                $m = log($path[$i] / $path[$i - 24]);
                $best = $best === null || abs($m) > abs($best[0]) ? [$m, $i] : $best;
            }
            if (abs($best[0]) > coin_story($symbol)) {
                coin_news($id, $best[0] > 0 ? 'up' : 'down', ($slot - $n + $best[1]) * MCC_COIN_TICK, ['{name}' => coin_name($symbol)], (int)round($path[$best[1] - 24] * $scale), (int)round($path[$best[1]] * $scale));
            }
        }
    }
    foreach (MCC_COIN_SPANS as $span => $days) {                                  // only what is kept
        foreach ($candles as $id => $c) {
            $candles[$id][$span] = array_filter($c[$span], fn (int $at): bool => $at > $slot * MCC_COIN_TICK - $days * 86400, ARRAY_FILTER_USE_KEY);
        }
    }
    coin_draw_save($candles);
}

/** How far a coin has to go in two hours to be in the paper. */
function coin_story(string $symbol): float
{
    return coin_book()[$symbol][1] * 0.55;
}

/** Move the prices, if they are due: engine/boot.php calls this when the 'engine_coin_due' setting has passed. One request does it. Returns how many moves were played. */
function coins_tick(?int $now = null): int
{
    global $db, $set;
    $now ??= time();
    $slot = intdiv($now, MCC_COIN_TICK);
    $due = (int)$db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_coin_due'", [], 0);
    if ($due > $now || $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_coin_due' AND `conf_value` = ?", [(string)($now + 60), (string)$due]) !== 1) {
        return 0;                                // not yet, or another request took it. If that one breaks, somebody tries again in a minute
    }
    $played = (int)$db->transaction(fn (): int => coins_move($slot, $now));
    coins_land(0, $now);
    coins_settle();
    coins_orders();
    $next = ($slot + 1) * MCC_COIN_TICK;
    $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_coin_due'", [(string)$next]);
    $set['engine_coin_due'] = $next;
    return $played;
}

/** The moves themselves, inside a transaction that holds the house's row and every coin on the board. */
function coins_move(int $slot, int $now): int
{
    global $db;
    $house = $db->row('SELECT `tick`, `shut_until`, `launch_at` FROM `v4_coin_house` WHERE `id` = 1 FOR UPDATE');
    if ($house === null || (int)$house['tick'] >= $slot) {
        return 0;
    }
    if ((int)$house['tick'] === 0) {
        coins_begin($slot);
        $db->exec('UPDATE `v4_coin_house` SET `tick` = ? WHERE `id` = 1', [$slot]);
        return 1;
    }
    $ticks = min($slot - (int)$house['tick'], MCC_COIN_DAY);
    $shut = (int)$house['shut_until'];
    $launch = (int)$house['launch_at'];
    $live = $db->all("SELECT * FROM `v4_coins` WHERE `state` = 'live' ORDER BY `id` FOR UPDATE");
    $candles = $paths = [];
    $hack = 0;
    for ($i = $ticks - 1; $i >= 0; $i--) {
        $at = ($slot - $i) * MCC_COIN_TICK;
        $all = coin_bell();
        foreach ($live as $k => $c) {
            if ($c['state'] !== 'live') {
                continue;
            }
            $mood = (int)$c['mood'];
            $was = (int)$c['price'];
            $to = coin_step($was, coin_book()[$c['symbol']] ?? [$c['symbol'], .1, 1, 0], $mood, $all);
            $price = $to > 0 ? max(1, (int)round($to)) : 0;
            $live[$k] = ['prev' => $was, 'price' => $price, 'mood' => $mood] + $c;
            coin_draw($candles, (int)$c['id'], $at, $was, max(1, $price));
            $end = $price === 0 ? 'dead' : ($price * MCC_COIN_FLOOR <= (int)$c['start'] ? 'closed' : ($price >= MCC_COIN_ROOF * (int)$c['start'] ? 'bought' : ''));
            if ($end !== '') {
                $live[$k]['state'] = $end;
                $live[$k]['ended'] = $at;
                $launch = max($launch, $at + random_int(6, 48) * 3600);
                coin_news((int)$c['id'], $end, $at, ['{name}' => coin_name($c['symbol'])], $was, $price);
            } elseif ($at >= $shut) {
                $paths[(int)$c['id']][] = $price;
            }
        }
        if ($hack === 0 && coin_chance() < MCC_COIN_HACK / MCC_COIN_DAY) {
            $hack = random_int(...MCC_COIN_HACKED);
            coins_hack($hack, $at);
        }
        if ($at >= $shut && coin_chance() < MCC_COIN_SHUT / MCC_COIN_DAY && $at + ($for = random_int(...MCC_COIN_SHUT_FOR) * 60) > $now) {
            $shut = $at + $for;
            coin_news(0, 'shut', $at);
        }
    }
    foreach ($live as $c) {
        $db->exec('UPDATE `v4_coins` SET `price` = ?, `prev` = ?, `mood` = ?, `state` = ?, `ended` = ? WHERE `id` = ?', [$c['price'], $c['prev'], $c['mood'], $c['state'], $c['ended'], $c['id']]);
    }
    coin_draw_save($candles);
    coins_print($live, $candles, $slot * MCC_COIN_TICK);
    // whoever was waiting for a price that has now been reached: the first move that reached it is the price they get
    foreach ($paths as $coin => $path) {
        foreach ($db->all('SELECT `id`, `up`, `at_price` FROM `v4_coin_orders` WHERE `coin` = ? AND `hit` = 0 AND ((`up` = 1 AND `at_price` <= ?) OR (`up` = 0 AND `at_price` >= ?))', [$coin, max($path), min($path)]) as $o) {
            foreach ($path as $p) {
                if ((int)$o['up'] === 1 ? $p >= (int)$o['at_price'] : $p <= (int)$o['at_price']) {
                    $db->exec('UPDATE `v4_coin_orders` SET `hit` = ? WHERE `id` = ?', [$p, $o['id']]);
                    break;
                }
            }
        }
    }
    if (count(array_filter($live, fn (array $c): bool => $c['state'] === 'live')) < MCC_COIN_BOARD && $launch <= $now) {
        // one that is not on the board, and was not lately
        $had = array_column($db->all('SELECT `symbol` FROM `v4_coins` ORDER BY `id` DESC LIMIT 8'), 'symbol');
        $free = array_values(array_diff(array_keys(coin_book()), $had, array_column($live, 'symbol')));
        coin_launch($free[random_int(0, count($free) - 1)], $slot * MCC_COIN_TICK);
        $launch = $now + 6 * 3600;                // one at a time
    }
    if ($slot % 12 === 0 || $ticks > 12) {
        foreach (MCC_COIN_SPANS as $span => $days) {
            $db->exec('DELETE FROM `v4_coin_candles` WHERE `span` = ? AND `at` < ?', [$span, $now - $days * 86400]);
        }
        $db->exec('DELETE FROM `v4_coin_news` WHERE `at` < ?', [$now - 14 * 86400]);
        $db->exec('DELETE FROM `v4_coin_orders` WHERE `made` < ? AND `hit` = 0', [$now - MCC_COIN_ORDER_DAYS * 86400]);
    }
    $top = array_map(fn (array $r): array => [(int)$r['userid'], (int)$r['worth']], $db->all("SELECT `h`.`userid`, FLOOR(SUM(`h`.`qty` * `c`.`price`) / " . MCC_COIN_ONE . ") AS `worth` FROM `v4_coin_held` AS `h` INNER JOIN `v4_coins` AS `c` ON `c`.`id` = `h`.`coin` AND `c`.`state` = 'live'
        INNER JOIN `users` AS `u` ON `u`.`userid` = `h`.`userid` WHERE `h`.`qty` > 0" . staff_off_boards('u') . ' GROUP BY `h`.`userid` HAVING `worth` >= 1000 ORDER BY `worth` DESC, `h`.`userid` LIMIT 5'));
    $db->exec('UPDATE `v4_coin_house` SET `tick` = ?, `shut_until` = ?, `launch_at` = ?, `biggest` = ? WHERE `id` = 1', [$slot, $shut, $launch, json_encode($top)]);
    return $ticks;
}

/** The paper: a two-hour candle that has closed and went a long way. It is written from what the price did, and by nobody who knows what it will do. */
function coins_print(array $coins, array $candles, int $to): void
{
    global $db;
    foreach ($coins as $c) {
        foreach (array_keys($candles[(int)$c['id']][7200] ?? []) as $at) {
            if ($at + 7200 > $to || $c['state'] !== 'live') {
                continue;
            }
            $x = $db->row('SELECT `o`, `c` FROM `v4_coin_candles` WHERE `coin` = ? AND `span` = 7200 AND `at` = ?', [$c['id'], $at]);
            $m = log((int)$x['c'] / (int)$x['o']);
            if (abs($m) > coin_story($c['symbol'])) {
                coin_news((int)$c['id'], $m > 0 ? 'up' : 'down', $at + 7200, ['{name}' => coin_name($c['symbol'])], (int)$x['o'], (int)$x['c']);
            }
        }
    }
}

/** Somebody has been in the back office: so many thousandths of every coin on the exchange, whoever's it was. */
function coins_hack(int $permille, int $at): void
{
    global $db;
    $said = "Somebody got into the <a href='crypto.php'>coin exchange</a>, and " . $permille / 10 . '% of every coin kept there is gone, yours among them. Coins in a wallet of your own cannot be got at.';
    $db->run("INSERT INTO `events` (`evUSER`, `evTIME`, `evREAD`, `evTEXT`) SELECT DISTINCT `userid`, ?, 0, ? FROM `v4_coin_held` WHERE `qty` > 0", [$at, $said]);
    $db->exec('UPDATE `users` SET `new_events` = `new_events` + 1 WHERE `userid` IN (SELECT `userid` FROM `v4_coin_held` WHERE `qty` > 0)');
    $db->exec('UPDATE `v4_coin_held` SET `qty` = `qty` - CEILING(`qty` * ? / 1000) WHERE `qty` > 0', [$permille]);
    coin_news(0, 'hack', $at, ['{percent}' => (string)($permille / 10)]);
}

// ---- what a player has

/** The coins on the board and what this player has of each: `qty` on the exchange, `cold` in their wallet, `way` between the two. */
function coins_list(int $userid): array
{
    global $db;
    return array_map(fn (array $c): array => ['symbol' => (string)$c['symbol'], 'state' => (string)$c['state']] + array_map('intval', $c),
        $db->all("SELECT `c`.*, COALESCE(`h`.`qty`, 0) AS `qty`, COALESCE(`h`.`cold`, 0) AS `cold`, COALESCE(`h`.`way`, 0) AS `way`, COALESCE(`h`.`cost`, 0) AS `cost`
        FROM `v4_coins` AS `c` LEFT JOIN `v4_coin_held` AS `h` ON `h`.`coin` = `c`.`id` AND `h`.`userid` = ? WHERE `c`.`state` = 'live' ORDER BY `c`.`id`", [$userid]));
}

function coins_open(int $userid): int
{
    global $db;
    return (int)$db->value('SELECT COALESCE(FLOOR(SUM(`h`.`qty` * `c`.`price`) / ' . MCC_COIN_ONE . "), 0) FROM `v4_coin_held` AS `h` INNER JOIN `v4_coins` AS `c` ON `c`.`id` = `h`.`coin` AND `c`.`state` = 'live' WHERE `h`.`userid` = ?", [$userid]);
}

function coins_hidden(int $userid): int
{
    global $db;
    return (int)$db->value('SELECT COALESCE(FLOOR(SUM((`h`.`cold` + `h`.`way`) * `c`.`price`) / ' . MCC_COIN_ONE . "), 0) FROM `v4_coin_held` AS `h` INNER JOIN `v4_coins` AS `c` ON `c`.`id` = `h`.`coin` AND `c`.`state` = 'live' WHERE `h`.`userid` = ?", [$userid]);
}

/** Until when the exchange has its doors shut, or 0. */
function coins_shut(?int $now = null): int
{
    global $db;
    $until = (int)$db->value('SELECT `shut_until` FROM `v4_coin_house` WHERE `id` = 1', [], 0);
    return $until > ($now ?? time()) ? $until : 0;
}

/** The coin, held still while somebody trades in it: prices wait for them. Inside a transaction, and before the player's own row is locked. */
function coin_hold(int $coin): ?array
{
    global $db;
    $c = $db->row("SELECT `id`, `symbol`, `price` FROM `v4_coins` WHERE `id` = ? AND `state` = 'live' LOCK IN SHARE MODE", [$coin]);
    return $c === null ? null : ['id' => (int)$c['id'], 'symbol' => (string)$c['symbol'], 'price' => (int)$c['price']];
}

/**
 * Put $sum dollars into a coin, with the fee on top. ['symbol', 'qty', 'price', 'sum', 'fee'], or why not. $price is only for a standing order: what
 * the price was at the move that set it off.
 */
function coin_buy(int $userid, int $coin, int $sum, ?int $price = null): array|string
{
    global $db;
    if ($sum < MCC_COIN_LEAST) {
        return 'The exchange does not get up for less than ' . money_formatter(MCC_COIN_LEAST) . '.';
    }
    if ($price === null && coins_shut() > 0) {
        return 'The exchange is shut for the moment.';
    }
    $out = 'That did not go through.';
    $db->attempt(function () use ($db, $userid, $coin, $sum, $price, &$out): bool {
        $c = coin_hold($coin);
        if ($c === null) {
            $out = 'That coin is not on the board.';
            return false;
        }
        $price ??= $c['price'];
        $level = (int)$db->value('SELECT `level` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);        // everything that changes what somebody has in coins holds this row
        $room = coin_cap($level) - (int)$db->value('SELECT COALESCE(SUM(`cost`), 0) FROM `v4_coin_held` WHERE `userid` = ?', [$userid]);
        if ($sum > $room) {
            $out = 'At level ' . $level . ' you can have ' . money_formatter(coin_cap($level)) . ' in coins, counted at what you paid. ' . ($room >= MCC_COIN_LEAST ? 'There is room for ' . money_formatter($room) . ' more.' : 'You have that already.');
            return false;
        }
        $qty = intdiv($sum * MCC_COIN_ONE, $price);
        $fee = coin_fee($sum);
        if ($qty < 1) {
            $out = 'That does not buy enough of one to write down.';
            return false;
        }
        if (!wallet_take($userid, 'money', $sum + $fee)) {
            $out = 'It comes to ' . money_formatter($sum + $fee) . ' with the fee, and that is not in your pocket.';
            return false;
        }
        $db->run('INSERT INTO `v4_coin_held` (`userid`, `coin`, `qty`, `cost`) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE `qty` = `qty` + VALUES(`qty`), `cost` = `cost` + VALUES(`cost`)', [$userid, $coin, $qty, $sum]);
        $out = ['symbol' => $c['symbol'], 'qty' => $qty, 'price' => $price, 'sum' => $sum, 'fee' => $fee];
        return true;
    });
    return $out;
}

/** Sell $sum dollars' worth of what is on the exchange, or all of it when that is less. ['symbol', 'qty', 'price', 'got', 'fee', 'profit'], or why not. */
function coin_sell(int $userid, int $coin, int $sum, ?int $price = null): array|string
{
    global $db;
    if ($sum < 1) {
        return 'Say how much.';
    }
    if ($price === null && coins_shut() > 0) {
        return 'The exchange is shut for the moment.';
    }
    $out = 'You have none of that on the exchange.';
    $db->attempt(function () use ($db, $userid, $coin, $sum, $price, &$out): bool {
        $c = coin_hold($coin);
        if ($c === null) {
            $out = 'That coin is not on the board.';
            return false;
        }
        players_lock($userid);
        $r = coin_part($userid, $c['id'], $sum, $price ?? $c['price']);
        if ($r === null) {
            return false;
        }
        wallet_give($userid, 'money', $r['got']);
        $out = ['symbol' => $c['symbol']] + $r;
        return true;
    });
    return $out;
}

/** Take $sum dollars' worth out of what somebody has on the exchange, with the share of what they paid that goes with it. The caller holds the player's row, and pays them `got`. */
function coin_part(int $userid, int $coin, int $sum, int $price): ?array
{
    global $db;
    $h = $db->row('SELECT `qty`, `cold`, `way`, `cost` FROM `v4_coin_held` WHERE `userid` = ? AND `coin` = ? FOR UPDATE', [$userid, $coin]);
    $h = array_map('intval', $h ?? ['qty' => 0]);
    if ($h['qty'] < 1) {
        return null;
    }
    // all of it when they ask for that much, and never past what a whole number can hold
    $qty = $sum >= coin_worth($h['qty'], $price) ? $h['qty'] : min($h['qty'], intdiv($sum * MCC_COIN_ONE + $price - 1, $price));
    $value = coin_worth($qty, $price);
    $rest = $h['qty'] + $h['cold'] + $h['way'] - $qty;
    $cost = $rest === 0 ? $h['cost'] : min($h['cost'], (int)round($h['cost'] * ($qty / ($rest + $qty))));
    $rest === 0 ? $db->exec('DELETE FROM `v4_coin_held` WHERE `userid` = ? AND `coin` = ?', [$userid, $coin])
        : $db->exec('UPDATE `v4_coin_held` SET `qty` = `qty` - ?, `cost` = `cost` - ? WHERE `userid` = ? AND `coin` = ?', [$qty, $cost, $userid, $coin]);
    $fee = coin_fee($value);
    return ['qty' => $qty, 'price' => $price, 'got' => $value - $fee, 'fee' => $fee, 'profit' => $value - $fee - $cost];
}

/** A debt is being collected: sell what is on the exchange, dearest first, until it is met. What was raised for it; anything over stays in their pocket. Shut doors do not stop a court. */
function coins_seize(int $userid, int $sum): int
{
    global $db;
    if ($sum < 1 || $db->value('SELECT 1 FROM `v4_coin_held` WHERE `userid` = ? AND `qty` > 0 LIMIT 1', [$userid]) === null) {
        return 0;
    }
    $took = 0;
    $db->transaction(function () use ($db, $userid, $sum, &$took): void {
        $took = 0;
        players_lock($userid);
        foreach ($db->all("SELECT `h`.`coin`, `c`.`price` FROM `v4_coin_held` AS `h` INNER JOIN `v4_coins` AS `c` ON `c`.`id` = `h`.`coin` AND `c`.`state` = 'live' WHERE `h`.`userid` = ? AND `h`.`qty` > 0 ORDER BY `h`.`qty` * `c`.`price` DESC", [$userid]) as $c) {
            if ($took >= $sum) {
                break;
            }
            $need = $sum - $took;
            $r = coin_part($userid, (int)$c['coin'], $need + coin_fee($need) + 2, (int)$c['price']);
            ledger_as('crypto.php', fn () => wallet_give($userid, 'money', $r['got'] ?? 0));
            $took += min($need, $r['got'] ?? 0);
        }
        wallet_take($userid, 'money', $took);
    });
    if ($took > 0) {
        event_add($userid, money_formatter($took) . " of what you had on the <a href='crypto.php'>coin exchange</a> was sold to pay what you owed. They knew it was there, because anybody can.");
    }
    return $took;
}

/** Coins that are off the board: pay whoever held them, or tell them it is gone. A few people at a time, each once. */
function coins_settle(int $most = 60): int
{
    global $db;
    $n = 0;
    foreach ($db->all("SELECT `h`.`userid`, `h`.`coin`, `c`.`symbol`, `c`.`state`, `c`.`price` FROM `v4_coins` AS `c` INNER JOIN `v4_coin_held` AS `h` ON `h`.`coin` = `c`.`id` WHERE `c`.`state` IN ('dead', 'bought', 'closed') LIMIT {$most}") as $r) {
        $n += (int)$db->attempt(function () use ($db, $r): bool {
            $id = (int)$r['userid'];
            players_lock($id);
            $h = $db->row('SELECT `qty` + `cold` + `way` AS `n`, `cost` FROM `v4_coin_held` WHERE `userid` = ? AND `coin` = ? FOR UPDATE', [$id, $r['coin']]);
            if ($h === null || $db->exec('DELETE FROM `v4_coin_held` WHERE `userid` = ? AND `coin` = ?', [$id, $r['coin']]) !== 1) {
                return false;
            }
            $db->exec('DELETE FROM `v4_coin_moves` WHERE `userid` = ? AND `coin` = ?', [$id, $r['coin']]);
            $pay = coin_worth((int)$h['n'], (int)$r['price']);
            $bank = $pay > 0 && wallet_give($id, 'bankmoney', $pay);
            if ($pay > 0 && !$bank) {
                wallet_give($id, 'money', $pay);
            }
            $name = '<b>' . e(coin_name($r['symbol'])) . '</b>';
            event_add($id, $r['state'] === 'dead' ? "{$name} stopped trading, and what you had of it is worth nothing. You had put in " . money_formatter((int)$h['cost']) . '.'
                : "{$name} " . ($r['state'] === 'bought' ? 'has been bought up by a bank' : 'has been taken off the board') . '. You are paid ' . money_formatter($pay) . ' for what you had, the last price it fetched' . ($bank ? ', into your bank.' : '.'));
            return true;
        });
    }
    if ($n < $most) {
        foreach (array_column($db->all("SELECT `id` FROM `v4_coins` AS `c` WHERE `state` IN ('dead', 'bought', 'closed') AND NOT EXISTS (SELECT 1 FROM `v4_coin_held` WHERE `coin` = `c`.`id`)"), 'id') as $id) {
            $db->exec("UPDATE `v4_coins` SET `state` = 'gone' WHERE `id` = ?", [$id]);
            $db->exec('DELETE FROM `v4_coin_orders` WHERE `coin` = ?', [$id]);
        }
    }
    return $n;
}

// ---- standing orders

/** "12.50" as a price, or 0. */
function coin_price_read(string $typed): int
{
    return preg_match('/^\$?(\d{1,8})(?:\.(\d{1,5}))?$/', str_replace([',', ' '], '', $typed), $m) ? (int)$m[1] * 100000 + (int)str_pad($m[2] ?? '', 5, '0') : 0;
}

/** Leave an order, or a bell to ring. $act: buy, sell or tell. It goes off when the price gets to $price from where it is now. Null, or why not. */
function coin_order(int $userid, int $coin, string $act, int $price, int $sum): ?string
{
    global $db;
    if (!in_array($act, ['buy', 'sell', 'tell'], true) || $price < 1) {
        return 'Say what price you are waiting for.';
    }
    if ($act !== 'tell' && ($sum < MCC_COIN_LEAST || $sum > 1000000000)) {
        return 'Say how much, from ' . money_formatter(MCC_COIN_LEAST) . ' up.';
    }
    $why = 'That did not go through.';
    return $db->attempt(function () use ($db, $userid, $coin, $act, $price, $sum, &$why): bool {
        $c = coin_hold($coin);
        if ($c === null || $c['price'] === $price) {
            $why = $c === null ? 'That coin is not on the board.' : 'That is the price now. Buy or sell it, and be done.';
            return false;
        }
        if ($price > $c['price'] * 50 || $price * 50 < $c['price']) {
            $why = 'That is a very long way from where it is. Pick something nearer.';
            return false;
        }
        players_lock($userid);
        if ((int)$db->value('SELECT COUNT(*) FROM `v4_coin_orders` WHERE `userid` = ?', [$userid]) >= MCC_COIN_ORDERS) {
            $why = 'You have ' . MCC_COIN_ORDERS . ' slips in the box already. Take one out first.';
            return false;
        }
        $db->insert('v4_coin_orders', ['userid' => $userid, 'coin' => $coin, 'act' => $act, 'up' => (int)($price > $c['price']), 'at_price' => $price, 'sum' => $act === 'tell' ? 0 : $sum, 'made' => time()]);
        return true;
    }) ? null : $why;
}

function coin_order_drop(int $userid, int $id): bool
{
    global $db;
    return $db->exec('DELETE FROM `v4_coin_orders` WHERE `id` = ? AND `userid` = ? AND `hit` = 0', [$id, $userid]) === 1;
}

/** Everything whose price has been reached. Each is taken out of the box and carried out together, once. */
function coins_orders(int $most = 400): int
{
    global $db;
    $n = 0;
    foreach ($db->all("SELECT `o`.*, `c`.`symbol` FROM `v4_coin_orders` AS `o` INNER JOIN `v4_coins` AS `c` ON `c`.`id` = `o`.`coin` WHERE `o`.`hit` > 0 ORDER BY `o`.`id` LIMIT {$most}") as $o) {
        $n += (int)$db->attempt(function () use ($db, $o): bool {
            [$id, $hit] = [(int)$o['userid'], (int)$o['hit']];
            coin_hold((int)$o['coin']);                  // the order every trade locks things in
            players_lock($id);
            if ($db->exec('DELETE FROM `v4_coin_orders` WHERE `id` = ?', [$o['id']]) !== 1) {
                return false;
            }
            $r = $o['act'] === 'tell' ? null : ($o['act'] === 'buy' ? coin_buy($id, (int)$o['coin'], (int)$o['sum'], $hit) : coin_sell($id, (int)$o['coin'], (int)$o['sum'], $hit));
            $name = "<a href='crypto.php?c={$o['coin']}'>" . e(coin_name($o['symbol'])) . '</a>';
            $at = coin_money($hit);
            event_add($id, $r === null ? "{$name} has got to {$at}. You asked to be told." : (is_string($r) ? "{$name} got to {$at}, and your order to {$o['act']} could not be carried out. {$r}"
                : "{$name} got to {$at}, and your order went through. " . ($o['act'] === 'buy' ? 'You bought ' . money_formatter($r['sum']) . ' of it, and the fee was ' . money_formatter($r['fee']) : 'You sold, and ' . money_formatter($r['got']) . ' is in your pocket') . '.'));
            return true;
        });
    }
    return $n;
}
