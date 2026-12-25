<?php
/** The books: what counts, that the parts are the whole, and that money moved is not money made. Run by tests/v4/worth.py. */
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
$_SESSION = [];
include 'config.php';
require "class/class_db_{$_CONFIG['driver']}.php";
$db = new database();
$db->configure($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']);
$db->connect();
$set = get_site_settings();
$bad = 0;
function check(bool $ok, string $what, mixed $detail = ''): void
{
    global $bad;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok || $detail === '' ? '' : ' ' . json_encode($detail)) . "\n";
    $bad += $ok ? 0 : 1;
}
$db->exec("UPDATE `settings` SET `conf_value` = '0' WHERE `conf_name` = 'use_timestamps_over_crons'");
$me = fn (): array => $db->row('SELECT * FROM `users` WHERE `userid` = 2');
$part = fn (string $p): int => worth_of($me())['parts'][$p] ?? 0;
$clean = function () use ($db): void {
    foreach (['v4_worth_days', 'v4_worth_marks', 'v4_invest_past', 'v3_investments', 'v3_stock_holdings', 'v4_coin_held', 'v3_trade_cargo', 'v4_islands', 'v4_island_store', 'v4_estate', 'v4_motor_cars', 'v3_vehicles', 'v3_loans', 'v4_clubs', 'v4_loft_things', 'v3_spouses', 'v3_joint',
        'v4_mortgages', 'v4_gang_debts', 'v4_firms', 'v4_firm_owed', 'v4_firm_offers', 'v3_auctions', 'v3_ledger', 'events'] as $t) {
        $db->exec("DELETE FROM `{$t}`");
    }
    $db->exec('DELETE FROM `v4_deeds` WHERE `owner` > 0');
    $db->exec('UPDATE `users` SET `money` = 50000, `bankmoney` = 0, `cybermoney` = -1, `crystals` = 40, `maxwill` = 100, `level` = 30, `signedup` = 1, `gang` = 0, `new_events` = 0, `jail` = 0, `hospital` = 0 WHERE `userid` IN (2, 3)');
};
$clean();
$now = time();
$price = array_column($db->all('SELECT `hPRICE`, `hWILL` FROM `houses` WHERE `hPRICE` > 0 ORDER BY `hWILL`'), 'hPRICE', 'hWILL');
[$live, $let] = array_keys($price);
$big = max(array_keys($price));

// ---- what counts, and for how much
$w = worth_of($me());
check($w['sum'] === 50000 && $w['parts'] === ['cash' => 50000] && home_net_worth($me()) === 50000, 'somebody with a pocket and nothing else is worth what is in it', $w);
$db->exec('UPDATE `users` SET `bankmoney` = 1000, `cybermoney` = 2000, `maxwill` = ? WHERE `userid` = 2', [$live]);
$db->exec("INSERT INTO `v3_investments` (`userid`, `amount`, `rate`, `started`, `matures`) VALUES (2, 10000, 30, {$now}, {$now} + 700000)");
$db->exec('INSERT INTO `v3_stock_holdings` (`userid`, `stock`, `shares`, `cost`, `due`) SELECT 2, `id`, 10, 5, 7 FROM `v3_stocks` ORDER BY `id` LIMIT 1');
$db->exec("INSERT INTO `v4_deeds` (`owner`, `will`, `at`, `tenant`, `held`) VALUES (2, {$let}, {$now}, 3, 900)");
$db->exec("INSERT INTO `v4_mortgages` (`userid`, `deed`, `borrowed`, `owed`, `since`, `due`, `at`) VALUES (2, 1, 20000, 20000, {$now}, {$now} + 604800, {$now})");
$db->exec('INSERT INTO `v4_estate` (`userid`, `vault`, `cash`) VALUES (2, 1, 3000)');
$db->exec("INSERT INTO `v4_motor_cars` (`userid`, `model`, `paint`, `cond`, `taken`) VALUES (2, 'six', 'black', 90, {$now})");
$db->exec("INSERT INTO `v3_vehicles` (`userid`, `vehicle`) VALUES (2, 'bike')");
$db->exec("INSERT INTO `v3_loans` (`userid`, `principal`, `repaid`, `taken`, `due`) VALUES (2, 4000, 500, {$now}, {$now} + 600000)");
$db->exec('INSERT INTO `v3_spouses` (`userid`, `spouse`, `since`) VALUES (2, 3, 1), (3, 2, 1)');
$db->exec('INSERT INTO `v3_joint` (`a`, `b`, `balance`) VALUES (2, 3, 801)');
$db->exec("INSERT INTO `v3_auctions` (`seller`, `item`, `qty`, `start_bid`, `bid`, `bidder`, `ends`, `created`) VALUES (3, 1, 1, 10, 640, 2, {$now} + 9000, {$now})");
$db->exec("INSERT INTO `v4_loft_things` (`userid`, `kind`, `how`, `paid`, `got`) VALUES (2, 'chair', 'new', 1000, {$now}), (2, 'cup', 'won', 0, {$now})");
$kind = array_key_first(MCC_FIRMS);
$db->run("INSERT INTO `v4_firms` (`owner`, `class`, `kind`, `name`, `opened`, `till`, `day`, `tended`, `st`) VALUES (2, 1, ?, 'Test & Co', ?, 12000, ?, ?, '')", [$kind, $now, firm_today(), $now]);
$firm = (int)$db->prepared_insert_id;
$db->run('INSERT INTO `v4_firm_owed` (`firm`, `userid`, `amount`) VALUES (?, 3, 700)', [$firm]);
$w = worth_of($me(), $now);
$p = $w['parts'];
$share = (int)$db->value('SELECT `price` FROM `v3_stocks` ORDER BY `id` LIMIT 1');
check($p['bank'] === 1000 && $p['cyber'] === 2000 && $p['invest'] === 10000 && $p['shares'] === 10 * $share + 7 && $p['safe'] === 3000 && $p['joint'] === 400 && $p['bids'] === 640, 'banks, an investment, shares with their dividends, the vault at home, half the joint account and a leading bid', $p);
check($p['home'] === (int)$price[$live] + (int)$price[$let] && count($w['names']['home']) === 2, 'the house they live in and the one they let, at what the agent gives', [$p['home'], $w['names']]);
check($p['cars'] === motors_price($db->row('SELECT * FROM `v4_motor_cars` WHERE `userid` = 2'), $now) && $p['ride'] === vehicle_resale('bike') && $p['loft'] === intdiv(1000 * MCC_LOFT_RESALE, 100), 'a car at the fence\'s price, a motorbike at the garage\'s, furniture at the second-hand price', $p);
check($p['firms'] === 12000 - 700 + firm_close_value(firm_get($firm)), 'a company is its till, less wages owed, and what closing it brings', $p['firms']);
check($p['loan'] === -loan_of(2, $now)['owed'] && $p['mortgage'] === -mortgages_of(2, $now)[0]['all'], 'the shark and the mortgage count against, at what it takes to be rid of them today', [$p['loan'], $p['mortgage']]);
check(array_sum($p) === $w['sum'] && home_net_worth($me()) === worth_of($me())['sum'], 'the parts add up to the whole, and the home page says the same');
check((worth_of($me(), $now + 700000)['parts']['invest'] ?? 0) === 10300, 'an investment that is ready counts with its interest');
$rent = worth_of($db->row('SELECT * FROM `users` WHERE `userid` = 3'))['parts']['rent'] ?? 0;
check($rent === 900, 'rent paid ahead is still the tenant\'s', $rent);
$places = array_merge(...array_column(MCC_WORTH_PLACES, 2));
check(array_diff(array_keys(MCC_WORTH_PARTS), $places, ['cash', 'bank', 'cyber']) === [] && count($places) === count(array_unique($places)), 'every part belongs to one place, so nothing is counted twice or missed');

// ---- moving money is not making it
$clean();
$db->exec('UPDATE `users` SET `money` = 5000000, `bankmoney` = 0, `cybermoney` = 0 WHERE `userid` = 2');
check(worth_open_day(2, $now) && !worth_open_day(2, $now), 'the day is opened once');
$net = function (string $kind) use (&$seen): int { return $seen['kinds'][$kind]['net'] ?? 0; };
$look = function () use ($db, &$seen, $me, $now): bool {
    $seen = worth_moves($db->row('SELECT * FROM `v4_worth_days` WHERE `userid` = 2 ORDER BY `day` LIMIT 1'), worth_of($me(), $now), 2);
    return array_sum(array_column($seen['kinds'], 'net')) === $seen['diff'];
};
$as = fn (string $page, callable $do): mixed => ledger_as($page, $do);
$as('bank.php', fn () => wallet_move(2, 'money', 'bankmoney', 100000, 97000));
check($look() && $seen['diff'] === -3000 && $net('bank') === -3000 && count($seen['kinds']) === 1, 'a deposit of $100,000 is its $3,000 fee and nothing else', $seen);
$as('invest.php', fn () => invest_open(2, 200000, 7, 30, $now));
check($look() && $net('invest') === 0 && $seen['diff'] === -3000, 'an investment is not money spent', $seen);
$s = $db->row('SELECT `id`, `price` FROM `v3_stocks` ORDER BY `id` LIMIT 1');
$as('stocks.php', fn () => stock_buy(2, (int)$s['id'], 100, 30));
$fee = stock_fee(100 * (int)$s['price']);
check($look() && $net('shares') === -$fee && $fee > 0, 'buying shares costs the broker\'s fee', $seen);
$db->exec('UPDATE `v3_stocks` SET `price` = `price` + 10 WHERE `id` = ?', [$s['id']]);
check($look() && $net('shares') === 1000 - $fee, 'and what they rise by is a gain', $seen);
$db->exec('UPDATE `v3_stocks` SET `price` = `price` - 10 WHERE `id` = ?', [$s['id']]);
$bought = $as('deeds.php', fn () => deed_buy(2, $let));
check($bought === null && $look() && $net('property') === 0, 'a house bought at the price it sells for is nought', [$bought, $seen]);
$as('loanshark.php', fn () => loan_take(2, 10000, 30, $now));
check($look() && $net('loans') === -loan_of(2, $now)['interest'] && $net('loans') < 0, 'a loan is not income: only its interest shows, as a cost', $seen);
$db->exec('INSERT INTO `v4_estate` (`userid`, `vault`) VALUES (2, 1)');
$db->exec('UPDATE `users` SET `maxwill` = ? WHERE `userid` = 2', [$big]);
$db->exec('UPDATE `v4_worth_days` SET `total` = `total` + ?, `parts` = ? WHERE `userid` = 2', [(int)$price[$big], json_encode(['cash' => 5000000, 'home' => (int)$price[$big]])]);        // they lived there all along
$why = $as('house.php', fn () => estate_money(2, 5000, true));
check($why === null && $part('safe') === 5000 && $look() && $net('property') === 0, 'nor is putting it in the vault at home', [$why, $seen]);
$as('docrime.php', fn () => wallet_give(2, 'money', 1234));
$as('gym.php', fn () => wallet_take(2, 'money', 234));
check($look() && $net('Crime') === 1234 && $net('Gym') === -234, 'what is earned is made, and what is paid is a cost', $seen);
$db->exec('UPDATE `users` SET `bankmoney` = `bankmoney` + 77, `money` = `money` + 5 WHERE `userid` = 2');
check($look() && $net('bank') === -3000 + 77 && $net('unsaid') === 5, 'interest is the bank\'s doing, and money no slip explains is said to be so', $seen);
$was = $seen['diff'];
$db->exec("INSERT INTO `v4_coin_held` (`userid`, `coin`, `qty`) SELECT 2, `id`, 1000000000 FROM `v4_coins` WHERE `state` = 'live' ORDER BY `id` LIMIT 1");
$look();
$coin = $net('coins');
$db->exec('UPDATE `v4_coin_held` SET `cold` = `qty`, `qty` = 0 WHERE `userid` = 2');
check($coin > 0 && $look() && $net('coins') === $coin && $net('aside') === -$coin && $seen['diff'] === $was, 'coins put out of sight leave the total, and are not called a loss', [$coin, $seen]);
$db->exec('DELETE FROM `v4_coin_held`');
$as('invest.php', fn () => invest_close(2, $now + 100));
check($look() && $net('invest') === 0 && (int)$db->value('SELECT COUNT(*) FROM `v4_invest_past` WHERE `userid` = 2 AND `interest` = 0') === 1, 'taken out early it made nothing, and that is written down', $seen);
$as('invest.php', fn () => invest_open(2, 200000, 7, 30, $now));
$got = $as('invest.php', fn () => invest_close(2, $now + 8 * 86400));
$past = invest_past(2);
check($got['interest'] === 6000 && $look() && $net('invest') === 6000 && $past['interest'] === 6000 && $past['n'] === 2 && $past['paid'] === 1 && $past['list'][0]['interest'] === 6000, 'run to the end, its interest is what it made', [$got, $past]);
$GLOBALS['mcc_ledger_page'] = 'x.php';
try {
    ledger_as('y.php', fn () => throw new RuntimeException('no'));
} catch (RuntimeException) {
}
check($GLOBALS['mcc_ledger_page'] === 'x.php', 'whose page it is goes back to what it was, even after a fault');
unset($GLOBALS['mcc_ledger_page']);
for ($i = 0; $i < 40; $i++) {
    invest_open(2, 1000, 7, 30, $now);
    invest_close(2, $now + 1);
}
check(invest_past(2)['n'] <= 32 && invest_past(2)['paid'] === 1, 'paying in and out all day does not fill the drawer, and does not push out what was earned', invest_past(2)['n']);
check(MCC_INVEST_TERMS === [7 => 30, 14 => 75, 30 => 180] && array_column(invest_run(1000000, 7), 1) === [1000000, 1030000, 1060900, 1092727, 1125508, 1125508] && invest_run(100, 30) === [[0, 100], [30, 118]], 'the terms are as they were, and a month of them is worked out as the counter would', invest_run(1000000, 7));

// ---- marks, the best day, and how much is kept
$clean();
$t0 = $now - 1200 * 86400;
$db->exec('UPDATE `users` SET `money` = 120000 WHERE `userid` = 2');
worth_open_day(2, $t0);
check((int)$db->value('SELECT `day` FROM `v4_worth_marks` WHERE `userid` = 2 AND `kind` = \'100000\'') === 0 && (int)$db->value('SELECT COUNT(*) FROM `events` WHERE `evUSER` = 2') === 0, 'what they had before the books were opened is stamped without a word');
$db->exec('UPDATE `users` SET `money` = 1100000 WHERE `userid` = 2');
worth_open_day(2, $t0 + 86400);
$news = array_column($db->all('SELECT `evTEXT` FROM `events` WHERE `evUSER` = 2'), 'evTEXT');
check(count($news) === 1 && str_contains($news[0], '$1,000,000') && (int)$db->value("SELECT COUNT(*) FROM `v4_worth_marks` WHERE `userid` = 2 AND `kind` <> 'best'") === 3 && swift_kind($news[0]) === '', 'half a million and a million in one day are two stamps and one quiet word', $news);
check((int)$db->value("SELECT `amount` FROM `v4_worth_marks` WHERE `userid` = 2 AND `kind` = 'best'") === 980000, 'the best day is what it brought');
$db->exec('UPDATE `users` SET `money` = 5 WHERE `userid` = 2');
worth_open_day(2, $t0 + 2 * 86400);
$db->exec('UPDATE `users` SET `money` = 1100000 WHERE `userid` = 2');
worth_open_day(2, $t0 + 9 * 86400);
check(count($db->all('SELECT 1 FROM `events` WHERE `evUSER` = 2')) === 1 && (int)$db->value("SELECT `amount` FROM `v4_worth_marks` WHERE `userid` = 2 AND `kind` = 'best'") === 980000, 'a sum is passed for the first time once, and a week away is not a day');
$rows = [];
for ($d = 10; $d < 1199; $d++) {
    $rows[] = '(2, ' . (worth_day($t0) + $d) . ', ' . ($t0 + $d * 86400) . ", {$d}, '{\"cash\":{$d}}')";
}
$db->exec('INSERT INTO `v4_worth_days` (`userid`, `day`, `at`, `total`, `parts`) VALUES ' . implode(',', $rows));
worth_open_day(2, $now);
$days = array_map('intval', array_column($db->all('SELECT `day` FROM `v4_worth_days` WHERE `userid` = 2 ORDER BY `day`'), 'day'));
$gaps = array_map(fn (int $a, int $b): int => $b - $a, array_slice($days, 0, -1), array_slice($days, 1));
check(count($days) < 230 && count($days) > 190 && max($gaps) <= 28 && count(array_filter($days, fn (int $d): bool => $d >= worth_day($now) - MCC_WORTH_DAILY)) === MCC_WORTH_DAILY, 'three years of days are some two hundred lines, with every one of the last hundred', [count($days), max($gaps)]);

// ---- the drawing
$row = $me();
$n = $db->num_queries;
home_net_worth($row);
check($db->num_queries === $n + 1, 'the figure on the home page is still one question');
foreach (array_keys(MCC_WORTH_RANGES) as $r) {
    $b = worth_books(2, $r, $now + 5);
    $ok = $b['moves']['diff'] === array_sum(array_column($b['moves']['kinds'], 'net')) && $b['points'][count($b['points']) - 1][1] === $b['now']['sum'];
    $svg = worth_chart([['points' => $b['points'], 'name' => 'a < b']], ['x' => fn ($x): string => date('j M', (int)$x), 'say' => "it's <this>", 'read' => fn (int $x): string => (string)$x]);
    check($ok && @simplexml_load_string(str_replace(' hidden>', '>', $svg)) !== false && !preg_match('/NAN|INF/', $svg), "{$r}: the sums meet the line's last point, and the chart is sound");
}
foreach ([[[1, 0], [2, 0]], [[1, -500], [2, 900]], [[5, 7]], [[1, 3000000000], [2, 3000000001]]] as $pts) {
    $svg = worth_chart([['points' => $pts]], ['x' => fn ($x): string => (string)$x, 'say' => '']);
    check(@simplexml_load_string(str_replace(' hidden>', '>', $svg)) !== false && !preg_match('/NAN|INF/', $svg) && substr_count($svg, 'rule') < 20, 'a line of ' . json_encode($pts) . ' can be drawn');
}
check(worth_short(950) === '$950' && worth_short(12500) === '$12.5k' && worth_short(3000000) === '$3m' && worth_short(-250000) === '-$250k' && worth_short(1500000000) === '$1.5bn', 'short sums are short');
$clean();
$db->exec("UPDATE `settings` SET `conf_value` = '1' WHERE `conf_name` = 'use_timestamps_over_crons'");
echo "worth done\n";
exit($bad ? 1 : 0);
