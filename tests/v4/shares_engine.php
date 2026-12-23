<?php
/** The parts of the exchange no page can be made to show: the clock, splits, dividends, orders, big holdings. Run by tests/v4/shares.py. */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
chdir(dirname(__DIR__, 2));
require 'lib/basic_error_handler.php';
const MONO_ON = 1;
foreach (['version', 'helpers', 'Ui', 'Art', 'Play', 'Bonus', 'Wire', 'Economy', 'Items', 'Formula', 'Combat', 'Schema', 'Progress'] as $f) {
    require "engine/{$f}.php";
}
foreach (glob('engine/mods/*.php') as $f) {
    require_once $f;
}
require 'global_func.php';
include 'config.php';
require "class/class_db_{$_CONFIG['driver']}.php";
$db = new database();
$db->configure($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']);
$db->connect();
$set = array_column($db->all('SELECT `conf_name`, `conf_value` FROM `settings`'), 'conf_value', 'conf_name');
$bad = 0;
function check(bool $ok, string $what, mixed $detail = ''): void
{
    global $bad;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok ? '' : "\n      " . json_encode($detail)) . "\n";
    $bad += $ok ? 0 : 1;
}

$id = fn (string $symbol): int => (int)$db->value('SELECT `id` FROM `v3_stocks` WHERE `symbol` = ?', [$symbol]);
$hold = function (int $user, int $stock, int $n, int $cost, int $since = 0) use ($db): void {
    $db->exec('DELETE FROM `v3_stock_holdings` WHERE `userid` = ? AND `stock` = ?', [$user, $stock]);
    $db->run('INSERT INTO `v3_stock_holdings` (`userid`, `stock`, `shares`, `cost`, `big_since`) VALUES (?, ?, ?, ?, ?)', [$user, $stock, $n, $cost, $since]);
};
$held = fn (int $user, int $stock): array => array_map('intval', $db->row('SELECT `shares`, `cost`, `due`, `got`, `made`, `big_since` FROM `v3_stock_holdings` WHERE `userid` = ? AND `stock` = ?', [$user, $stock]) ?? []);
$price = fn (int $stock, int $p): int => $db->exec('UPDATE `v3_stocks` SET `price` = ?, `prev` = ? WHERE `id` = ?', [$p, $p, $stock]);
$iron = $id('IRON');
$pawn = $id('PAWN');

// ---- the first day: a past is written once, and only up to the last move
$days = (int)$db->value('SELECT COUNT(*) FROM `v4_share_days`');
$gone = (int)$db->value('SELECT COUNT(*) FROM (SELECT `stock` FROM `v4_share_days` GROUP BY `stock` HAVING COUNT(*) >= 90) AS `x`');
shares_past();
check($gone === 21 && (int)$db->value('SELECT COUNT(*) FROM `v4_share_days`') === $days, 'all twenty companies and the index have a quarter behind them, written once', [$gone, $days]);
$gap = 0.0;
$last = [];
foreach ($db->all('SELECT `stock`, `price` FROM `v3_stock_history` ORDER BY `stock`, `at`') as $r) {
    $gap = isset($last[$r['stock']]) ? max($gap, abs($r['price'] / $last[$r['stock']] - 1)) : $gap;
    $last[$r['stock']] = (int)$r['price'];
}
check($gap < 0.6 && $last[0] > 0, 'the made-up past joins on to the prices there were', $gap);

// ---- the model
$sum = 0.0;
for ($i = 0; $i < 60000; $i++) {
    $sum += share_shock(50, 5) ** 2;
}
check(abs($sum / 60000 - 1) < 0.08, 'a shock is of the size it says', $sum / 60000);
$wrong = [];
foreach (range(1, 20) as $s) {
    $n = $m = 0;
    for ($t = 0; $t < 28 * 96; $t++) {
        $n += share_reports($s, $t * 900) ? 1 : 0;
        $m += share_pays($s, $t * 900) ? 1 : 0;
    }
    $next = share_next('share_pays', $s, 1800000000);
    if ($n !== 1 || $m !== 4 || !share_pays($s, $next) || $next <= 1800000000 || $next > 1800000000 + 7 * 86400) {
        $wrong[] = $s;
    }
}
check(!$wrong, 'a company reads its figures once in 28 days and pays every week, and the page knows when', $wrong);

// ---- a split and a merger leave everybody as rich as they were
$price($iron, 1501);
$hold(2, $iron, 101, 90000);
$db->exec('DELETE FROM `v4_share_orders`');
$db->run("INSERT INTO `v4_share_orders` (`userid`, `stock`, `kind`, `shares`, `price`, `until`) VALUES (2, ?, 'sell', 40, 1801, 4000000000)", [$iron]);
shares_happened(['kind' => 'split', 'stock' => $iron, 'from' => 1501, 'to' => 751, 'n' => 2], time());
$h = $held(2, $iron);
$o = $db->row('SELECT `shares`, `price` FROM `v4_share_orders`');
check($h['shares'] === 202 && $h['cost'] === 90000 && (int)$o['shares'] === 80 && (int)$o['price'] === 901, 'a split doubles the shares, keeps what was paid, and carries the orders with it', [$h, $o]);
$hold(2, $iron, 101, 10100);
$hold(3, $iron, 1, 70);
shares_happened(['kind' => 'merge', 'stock' => $iron, 'from' => 25, 'to' => 50, 'n' => 2], time());
$h = $held(2, $iron);
$g = $held(3, $iron);
check($h['shares'] === 50 && $h['due'] === 25 && $h['cost'] === 10000 && $g['shares'] === 0 && $g['due'] === 25 && $g['cost'] === 0, 'a merger halves them, and the odd share is paid for', [$h, $g]);

// ---- dividends
$hold(2, $iron, 333, 1000);
shares_happened(['kind' => 'pays', 'stock' => $iron, 'from' => 500, 'to' => 498, 'n' => 211], time());
check($held(2, $iron)['due'] === 702, 'a dividend is so many cents for each share, rounded down', $held(2, $iron));
$db->exec('UPDATE `users` SET `money` = 0 WHERE `userid` = 2');
$hers = (int)$db->value('SELECT SUM(`due`) FROM `v3_stock_holdings` WHERE `userid` = 2');
check(shares_collect(2) === $hers && shares_collect(2) === 0 && (int)my_money(2)['money'] === $hers && $held(2, $iron)['got'] === 702, 'it is collected once', $hers);

// ---- the clock: missed moves are played, a dividend that fell due among them is paid once, and the index is kept
$db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_stock_tick'", [(string)(intdiv(time(), 900) - 700)]);
$db->exec('DELETE FROM `v4_share_news`');
$n = stocks_tick();
$paid = (int)$db->value("SELECT COUNT(*) FROM `v4_share_news` WHERE `kind` = 'pays'");
$twice = (int)$db->value("SELECT COUNT(*) FROM (SELECT `stock`, `at` FROM `v4_share_news` WHERE `kind` = 'pays' GROUP BY `stock`, `at` HAVING COUNT(*) > 1) AS `x`");
check($n === MCC_STOCK_CATCHUP && $paid === 20 && $twice === 0 && $held(2, $iron)['due'] > 0 && stocks_tick() === 0, 'a week away is a week of moves, and every company paid once in it', [$n, $paid, $twice]);
$bad_days = (int)$db->value('SELECT COUNT(*) FROM `v4_share_days` WHERE `low` > LEAST(`open`, `close`) OR `high` < GREATEST(`open`, `close`)');
$off = (int)$db->value('SELECT COUNT(*) FROM `v3_stocks` AS `s` INNER JOIN `v4_share_days` AS `d` ON `d`.`stock` = `s`.`id` AND `d`.`day` = ? WHERE `d`.`close` <> `s`.`price`', [intdiv(time(), 86400)]);
check($bad_days === 0 && $off === 0, 'every day has its open, high, low and close in order, and today closes where the price stands', [$bad_days, $off]);

// ---- orders, each kind once
$db->exec('DELETE FROM `v4_share_orders`');
$db->exec('DELETE FROM `events` WHERE `evUSER` = 2');
$db->exec('UPDATE `users` SET `money` = 50000, `bankmoney` = 50000, `level` = 34 WHERE `userid` = 2');
$price($pawn, 100);
$hold(2, $pawn, 100, 9000);
$leave = fn (string $k, int $n, int $at, string $purse = 'money'): ?string => shares_order(2, $pawn, $k, $n, $at, $purse, 34);
check($leave('buy', 10, 100) !== null && $leave('sell', 10, 99) !== null && $leave('stop', 10, 101) !== null && $leave('up', 0, 100) !== null && $leave('buy', 0, 90) !== null && $leave('buy', MCC_STOCK_DEAL + 1, 90) !== null
    && $leave('none', 1, 90) !== null && $leave('buy', 1, 90, 'crystals') !== null && shares_order(2, 999, 'buy', 1, 5, 'money', 34) !== null, 'an order that has come already, or makes no sense, is not taken');
check($leave('buy', 10, 90) === null && $leave('buy', 10, 90, 'bankmoney') === null && $leave('stop', 20, 80) === null && $leave('sell', 30, 120) === null && $leave('up', 0, 120) === null && $leave('down', 0, 90) === null
    && shares_orders_run() === 0, 'six notes are left, and none is touched before its price');
$price($pawn, 90);
$ran = shares_orders_run();
$m = my_money(2);
check($ran === 3 && shares_orders_run() === 0 && $held(2, $pawn)['shares'] === 120 && (int)$m['money'] === 50000 - 900 - 14 && (int)$m['bankmoney'] === 50000 - 900 - 14, 'at 90 it buys, once from the pocket and once from the bank, and tells', [$ran, $m, $held(2, $pawn)]);
$price($pawn, 70);
$ran = shares_orders_run();
check($ran === 1 && $held(2, $pawn)['shares'] === 100, 'at 70 the stop sells, at the price of the moment', $ran);
$price($pawn, 125);
$ran = shares_orders_run();
check($ran === 2 && $held(2, $pawn)['shares'] === 70 && (int)$db->value('SELECT COUNT(*) FROM `v4_share_orders`') === 0 && (int)$db->value('SELECT COUNT(*) FROM `events` WHERE `evUSER` = 2') === 6, 'at 125 it sells and tells; six notes, six letters', $ran);
$db->exec('UPDATE `users` SET `money` = 5 WHERE `userid` = 2');
$leave('buy', 10, 60);
$price($pawn, 50);
$ran = shares_orders_run();
check($ran === 1 && $held(2, $pawn)['shares'] === 70 && (int)my_money(2)['money'] === 5, 'an order nobody can pay for lapses', $ran);
$leave('up', 0, 99);
$db->exec('UPDATE `v4_share_orders` SET `until` = 5');
$ran = shares_orders_run();
check($ran === 1 && (int)$db->value('SELECT COUNT(*) FROM `v4_share_orders`') === 0, 'and one that is too old is thrown away', $ran);
for ($i = 0; $i < 15; $i++) {
    $leave('up', 0, 200 + $i);
}
check((int)$db->value('SELECT COUNT(*) FROM `v4_share_orders`') === MCC_SHARE_ORDERS_MOST, 'the broker keeps twelve notes for one person');
$db->exec('DELETE FROM `v4_share_orders`');

// ---- big holdings
$db->exec('DELETE FROM `v3_stock_holdings` WHERE `userid` = 2');
$long = time() - 15 * 86400;
foreach (['IRON' => 1, 'VLT' => 2, 'RUSH' => 3, 'PRSS' => 4] as $s => $k) {
    $hold(2, $id($s), 850, 1, $long + $k);
}
check(shares_bonus(2, 'gym_gain') === 2 && shares_bonus(2, 'jail_time') === 4 && shares_bonus(2, 'job_pay') === 3 && shares_bonus(2, 'exp_gain') === 0, 'the three held longest look after a player, a fourth does not');
$row = fn (int $n, int $since): array => [['symbol' => 'IRON', 'shares' => $n, 'big_since' => $since]];
check(shares_perks($row(850, $long), 34) !== [] && shares_perks($row(849, $long), 34) === [] && shares_perks($row(850, time() - 13 * 86400), 34) === [] && shares_perks($row(850, 0), 34) === [], 'half of what the level allows, for fourteen days, and not a share or a day less');
$db->exec('UPDATE `users` SET `money` = 100000000 WHERE `userid` = 2');
$hold(2, $pawn, 0, 0);
stock_buy(2, $pawn, 849, 34);
$a = $held(2, $pawn)['big_since'];
stock_buy(2, $pawn, 1, 34);
$b = $held(2, $pawn)['big_since'];
stock_sell(2, $pawn, 1);
check($a === 0 && $b > 0 && $held(2, $pawn)['big_since'] === 0, 'the days are counted from the share that makes it big, and start again when one is sold', [$a, $b]);
check(max(array_column(MCC_SHARE_PERKS, 1)) <= 4 && !array_diff(array_column(MCC_SHARE_PERKS, 0), array_keys(MCC_BONUS_KINDS)), 'each perk is small, and of a kind Bonus.php keeps a limit on');

// ---- a sum of money
$wrong = 0;
for ($i = 0; $i < 3000; $i++) {
    $sum = random_int(0, 5000000);
    $p = random_int(1, 2000);
    $n = shares_for($sum, $p);
    $wrong += $n * $p + stock_fee($n * $p) > $sum || ($n + 1) * $p + stock_fee(($n + 1) * $p) <= $sum ? 1 : 0;
}
check($wrong === 0, 'a sum buys as many shares as it can pay for with the fee, and not one more', $wrong);
exit($bad ? 1 : 0);
