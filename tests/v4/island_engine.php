<?php
/** Journeys, prices, lots, customs and the island, with the clock in our own hands. Run by tests/v4/island.py. */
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
$set = [];
include 'config.php';
require "class/class_db_{$_CONFIG['driver']}.php";
$db = new database();
$db->configure($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']);
$db->connect();
$bad = 0;
function check(bool $ok, string $what, mixed $detail = ''): void
{
    global $bad;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok ? '' : "\n      " . json_encode($detail)) . "\n";
    $bad += $ok ? 0 : 1;
}
$clear = function () use ($db): void {
    foreach (['v3_travel', 'v3_vehicles', 'v3_trade_stock', 'v3_trade_cargo', 'v3_perk_uses', 'v4_travellers', 'v4_trade_glut', 'v4_trade_lots', 'v4_trade_lot_buys', 'v4_runs', 'v4_islands', 'v4_island_store', 'v4_island_guests', 'v3_progress', 'v3_ledger', 'events'] as $t) {
        $db->exec("DELETE FROM `{$t}`");
    }
    $db->exec('UPDATE `users` SET `level` = 50, `location` = 1, `jail` = 0, `hospital` = 0, `money` = 1000000, `hp` = 100, `maxhp` = 100 WHERE `userid` IN (2, 3)');
};
$money = fn (int $u = 2): int => (int)$db->value('SELECT `money` FROM `users` WHERE `userid` = ?', [$u]);
$cargo = fn (): array => trade_cargo(2);

// the chart
$places = $near = [];
for ($i = 1; $i <= 14; $i++) {
    foreach ($places as $p) {
        $near[] = travel_miles($p, travel_place($i));
    }
    $places[] = travel_place($i);
}
check(min($near) >= 110 && max($near) > 600 && travel_miles(travel_place(3), travel_place(9)) === travel_miles(travel_place(9), travel_place(3)) && travel_place(5) === travel_place(5),
    'fourteen cities stand well apart, always in the same place, and as far one way as the other', [min($near), max($near)]);
$edge = true;
for ($s = 1; $s < 400; $s++) {
    [$x, $y] = travel_island_place($s);
    $edge = $edge && $x >= 30 && $x <= 970 && $y >= 30 && $y <= 590 && ($x < 60 || $x > 940 || $y < 60 || $y > 550);
}
check($edge, 'every island is on the edge of the chart, where no city is');
$me = ['level' => 50, 'money' => 10 ** 9, 'vehicle' => 'jet', 'by_hand' => 60, 'crates' => 0, 'isle' => null, 'fitted' => false];
check(travel_quote($me, 'own', 900)['seconds'] <= 60 && travel_quote($me, 'own', 900)['cost'] === 0 && travel_quote(['crates' => 61] + $me, 'own', 900)['cost'] > 0, 'the jet is still under a minute to anywhere, and free without freight');
$same = true;
foreach (['bike' => 240, 'car' => 180, 'sports' => 120] as $k => $s) {
    foreach ([100, 900] as $miles) {
        $q = travel_quote(['vehicle' => $k] + $me, 'own', $miles);
        $same = $same && $q['seconds'] === $s && $q['cost'] === 0 && $q['why'] === null;
    }
}
check($same, 'the vehicles players already own go everywhere, as quickly and as cheaply as they did');
check(travel_quote(['vehicle' => 'kestrel'] + $me, 'own', 651)['why'] !== null && travel_quote(['vehicle' => 'dray'] + $me, 'own', 300)['seconds'] < travel_quote(['vehicle' => 'dray'] + $me, 'own', 600)['seconds'], 'a small plane has its limits, and further takes longer');

// goods
$deal = trade_deal(range(1, 14));
$by = array_count_values($deal);
$kinds = [];
foreach ($deal as $g => $c) {
    $kinds[$c][] = MCC_TRADE_GOODS[$g][4];
}
check(count($by) === 14 && min($by) === 5 && min(array_map(fn ($k) => count(array_keys($k, 'staple')), $kinds)) === 3 && max(array_map(fn ($k) => count(array_keys($k, 'lot')), $kinds)) === 1, 'each of fourteen cities makes five things: three staples, a lot and contraband', $by);
check(count(trade_deal([1, 2])) === 10 && trade_deal([1]) === [] && array_intersect_key(trade_deal(range(1, 14)), trade_deal([1, 2, 3])) == trade_deal([1, 2, 3]) && count(array_unique(trade_deal(range(1, 20)))) === 14, 'two cities trade too, one cannot, and a new city never changes what the others make');
$worst = PHP_INT_MAX;
$swing = $jump = 0;
$pays = true;
foreach ($deal as $g => $home) {
    for ($t = 1800000000; $t < 1800000000 + 5 * 86400; $t += 5400) {
        $worst = min($worst, trade_buy_price($g, $t) - trade_sell_price($g, $home, $home, $t));
        $p = trade_sell_price($g, $home, $home % 14 + 1, $t);
        $swing = max($swing, $p / MCC_TRADE_GOODS[$g][1]);
        $jump = max($jump, abs($p - trade_sell_price($g, $home, $home % 14 + 1, $t + 60)) / $p);
        $pays = $pays && $p > MCC_TRADE_GOODS[$g][1];
    }
}
check($worst > 0, 'buying and selling in the same city loses, whatever is bought and whenever', $worst);
check($pays && $swing < 1.8 && $jump < 0.01, 'away prices move within limits and never jump', [$swing, $jump]);
check(trade_sell_price('silk', 1, 2, 1800000000, 0) > trade_sell_price('silk', 1, 2, 1800000000, 100) && abs(trade_glut_now(100, 0, MCC_TRADE_GLUT_HALF) - 50) < 0.01, 'crates sold in a city press its price down, and are forgotten in time');
$fine = true;
for ($s = 166000; $s < 166400; $s++) {
    $l = trade_lot(3, 'bulbs', $s);
    $fine = $fine && $l['at'] >= $s * MCC_LOT_EVERY && $l['ends'] <= ($s + 1) * MCC_LOT_EVERY && $l['size'] >= 20 && $l['size'] <= 45;
}
check($fine, 'a lot comes in once in every three hours, and is over before the next');

// a run there and back
$clear();
$t = 1900000000;
$full = trade_stock(1, $t)['silk'];
check(trade_buy(2, 'silk', 40, null, '', $t) === null && trade_stock(1, $t)['silk'] === $full - 40 && $money() === 1000000 - 40 * trade_buy_price('silk', $t), 'forty crates bought off the shelf at the price shown');
check(trade_buy(2, 'silk', 21, null, '', $t) !== null && trade_buy(2, 'silk', 21, null, 'charter', $t) === null && travel_start(2, 2, $t, 'rail') !== null && $money() === 1000000 - 61 * trade_buy_price('silk', $t), 'a charter lends its hold, and then the train will not take it all');
$before = $money();
check(travel_start(2, 2, $t, 'charter') === null && ($fare = $before - $money()) > 2000 && trade_buy(2, 'silk', 1, null, '', $t + 1) === 'You are on the road.' && is_string(trade_sell(2, 'silk', 1, $t + 1)) && (int)$db->value('SELECT `location` FROM `users` WHERE `userid` = 2') === 1, 'under way nothing is bought or sold');
$ends = (int)$db->value('SELECT `arrives` FROM `v3_travel` WHERE `userid` = 2');
check(travel_arrive(2, $ends - 1) === null && travel_arrive(2, $ends) === 2 && travel_arrive(2, $ends) === null && (int)$db->value('SELECT `location` FROM `users` WHERE `userid` = 2') === 2, 'the charter lands where it was going, once');
$each = trade_sell_price('silk', 1, 2, $ends);
$one = trade_sell(2, 'silk', 30, $ends);
$two = trade_sell(2, 'silk', 31, $ends);
$run = $db->row('SELECT * FROM `v4_runs` WHERE `userid` = 2');
check($one['each'] === $each && $two['each'] < $each && (int)$run['crates'] === 61 && (int)$run['profit'] === $one['got'] + $two['got'] - 61 * trade_buy_price('silk', $t) - $fare && progress_get(2, 'runs') === 1 && progress_get(2, 'run_profit') === max(0, (int)$run['profit']),
    'everything sold after one landing is one run, with its fare taken off, and the second lot sells for less', [$one, $two, $run]);
check($money() === 1000000 + (int)$run['profit'] && (int)$db->value("SELECT SUM(`delta`) FROM `v3_ledger` WHERE `userid` = 2 AND `wallet` = 'money'") === (int)$run['profit'], 'to the dollar, with a ledger line for every move');

// goods and journeys from before the upgrade
$clear();
$db->exec("INSERT INTO `v3_trade_cargo` (`userid`, `good`, `qty`, `paid`) VALUES (2, 'caviar', 5, 21000)");
$db->exec("INSERT INTO `v3_trade_stock` (`city`, `good`, `stock`, `at`) VALUES (1, 'cigars', 10, {$t}), (3, 'cigars', 4, {$t})");
$db->exec("INSERT INTO `v3_travel` (`userid`, `dest`, `left_at`, `arrives`) VALUES (3, 2, {$t}, " . ($t + 300) . ')');
$was = trade_sell(2, 'caviar', 5, $t);
check(is_array($was) && $was['profit'] > 0 && trade_stock(1, $t)['cigars'] === 10 && travel_of(3, $t)['cityname'] !== '' && travel_arrive(3, $t + 300) === 2, 'crates, shelves and journeys from before the upgrade carry on', $was);

// lots
$clear();
$slot = intdiv($t, MCC_LOT_EVERY) + 1;
$l = trade_lot(1, 'oysters', $slot);
$share = trade_lot_share(60);
check(trade_buy(2, 'oysters', 1, null, '', $l['at'] - 1) !== null && trade_buy(2, 'oysters', $share + 1, null, '', $l['at']) !== null && trade_buy(2, 'oysters', $share, null, '', $l['at']) === null && trade_buy(2, 'oysters', 1, null, '', $l['at'] + 5) !== null
    && trade_buy(2, 'oysters', 1, null, '', $l['ends']) !== null && $cargo()['oysters']['qty'] === $share, 'a lot sells from the minute it is due until it goes, a share to each player');
$db->exec('UPDATE `v4_trade_lots` SET `stock` = 3');
check(trade_buy(3, 'oysters', 4, null, '', $l['at'] + 9) !== null && trade_buy(3, 'oysters', 3, null, '', $l['at'] + 9) === null && (int)$db->value('SELECT `stock` FROM `v4_trade_lots`') === 0 && $money(3) === 1000000 - 3 * trade_buy_price('oysters', $l['at'] + 9), 'the last crates go to whoever is there, and never more than there are');

// customs
check(customs_chance(0, 'rail', false) === 0 && customs_chance(10, 'rail', false) === 12 && customs_chance(40, 'rail', false) === 33 && customs_chance(40, 'car', true) === 20 && customs_chance(40, 'rail', true) === 33 && customs_chance(40, 'seat', false) > 33 && customs_chance(500, 'rail', false) === 60 && customs_chance(40, 'rail', false, 8) === 25,
    'more contraband is more risk; a compartment, a private way in and guards make it less');
$db->run("INSERT IGNORE INTO `v3_achievements` (`userid`, `ach`, `earned`) VALUES (2, 'travel_10', 1), (2, 'travel_250', 1)");      // the medals for travelling pay too
$found = 0;
$right = true;
for ($i = 0; $i < 400; $i++) {
    $db->exec("REPLACE INTO `v3_trade_cargo` (`userid`, `good`, `qty`, `paid`) VALUES (2, 'gin', 10, 6000), (2, 'silk', 1, 900)");
    $db->exec('UPDATE `users` SET `money` = 5000 WHERE `userid` = 2');
    $db->exec("INSERT INTO `v3_travel` (`userid`, `dest`, `left_at`, `arrives`, `way`, `origin`, `event`, `chance`) VALUES (2, 2, 1, 2, 'rail', 1, 'customs', 40)");
    travel_arrive(2, $t);
    $hit = !isset($cargo()['gin']);
    $found += $hit ? 1 : 0;
    $right = $right && $money() === ($hit ? 2000 : 5000) && $cargo()['silk']['qty'] === 1;
}
check($right, 'a search takes the contraband and half its cost, and leaves honest goods alone');
check($found > 110 && $found < 210, 'and happens about as often as it says: 40%', $found / 4);
$db->exec("UPDATE `users` SET `money` = 100, `jail` = 0 WHERE `userid` = 2");
$db->exec("REPLACE INTO `v3_trade_cargo` (`userid`, `good`, `qty`, `paid`) VALUES (2, 'gin', 10, 6000)");
$db->exec("INSERT INTO `v3_travel` (`userid`, `dest`, `left_at`, `arrives`, `way`, `origin`, `event`, `chance`) VALUES (2, 2, 1, 2, 'rail', 1, 'customs', 100)");
travel_arrive(2, $t);
check($money() === 0 && (int)$db->value('SELECT `jail` FROM `users` WHERE `userid` = 2') === 0, 'the fine stops at an empty pocket, and nobody goes to jail');

// the island
$clear();
$isle = function () use ($t): ?array { return island_of(2, $GLOBALS['now'] ?? $t); };
$db->exec('UPDATE `users` SET `level` = 14 WHERE `userid` = 2');
check(island_buy(2, 'Rock', $t) !== null && $money() === 1000000, 'no deed before its level');
$db->exec('UPDATE `users` SET `level` = 100 WHERE `userid` = 2');
check(island_buy(2, '<b>', $t) !== null && island_buy(2, "  Saint <i>'Elsewhere'  ", $t) === null && $isle()['name'] === "Saint i'Elsewhere'" && $money() === 1000000 - MCC_ISLAND_PRICE && island_buy(2, 'Another', $t) !== null, 'one deed each, with a plain name', $isle());
check(island_gym($isle()) === 3 && island_build(2, 'house', 0, $t) !== null && island_build(2, 'jetty', 0, $t) === null && island_build(2, 'jetty', 0, $t) !== null && $isle()['jetty'] === 1, 'the jetty comes first, and one order builds one stage');
check(travel_start(2, 0, $t, 'rail') !== null && travel_start(2, 0, $t, 'boat') === null && travel_arrive(2, $t + 299) === null && travel_arrive(2, $t + 300) === 0 && (int)$db->value('SELECT `location` FROM `users` WHERE `userid` = 2') === 1, 'the launch gets there, and the player is still counted in a real city');
$now = $t + 400;
check($isle()['on'] && !island_of(2, $t + 300 + MCC_ISLAND_STAY)['on'] && travel_me(2, $now)['place'] === travel_island_place(2) && trade_buy(2, 'silk', 1, null, '', $now) !== null, 'they are on the island for an hour, where there is no market');
$db->exec('UPDATE `users` SET `money` = 100000000 WHERE `userid` = 2');
$sum = 0;
foreach (MCC_ISLAND_PARTS as $part => $p) {
    foreach ($p[2] as $at => $step) {
        $sum += $step[0];
        if ($part !== 'jetty' || $at > 0) {
            $why = island_build(2, $part, $at, $now);
            if ($why !== null) {
                check(false, "building {$part}", $why);
            }
        }
    }
}
check($isle()['spent'] === $sum && $money() === 100000000 - $sum + MCC_ISLAND_PARTS['jetty'][2][0][0] && $isle()['finished'] === $now && $isle()['shown'] === MCC_ISLAND_PRICE + array_sum(array_map(fn (string $k): int => in_array($k, MCC_ISLAND_HIDDEN, true) ? 0 : array_sum(array_column(MCC_ISLAND_PARTS[$k][2], 0)), array_keys(MCC_ISLAND_PARTS))) && (int)$db->value("SELECT COUNT(*) FROM `v4_wire` WHERE `userid` = 2") >= 2 && $sum > 25000000, 'every stage is paid for once, and finishing it makes the Wire', [$sum, $isle()]);
$db->exec("UPDATE `v4_islands` SET `there` = UNIX_TIMESTAMP(), `paid_until` = UNIX_TIMESTAMP() + 1000 WHERE `userid` = 2");
$on = bonus_percent(2, 'gym_gain');
$db->exec('UPDATE `v4_islands` SET `there` = 0');
check($on - bonus_percent(2, 'gym_gain') === 10 && island_gym(island_of(2), true) === 25 && island_gym(island_of(2), false) === 15 && max(MCC_ISLAND_GYM) + max(MCC_ISLAND_GYM_THERE) === 25, 'a finished island adds 15% to the gym, 25% on the spot, and no more', $on);
$db->exec("UPDATE `v4_islands` SET `there` = {$t}, `paid_until` = {$t} + 90000");
$had = $money();
check(island_money(2, 5000000, $now) === null && $isle()['vault'] === 5000000 && island_money(2, -5000001, $now) !== null && island_money(2, 250000000, $now) !== null && island_money(2, -2000000, $now) === null && $money() === $had - 3000000
    && island_money(2, 1, $t + 9999) !== null && island_money(3, -1, $now) !== null, 'the vault takes and gives exact sums, only to its owner, only on the island');
check(home_net_worth($db->row('SELECT * FROM `users` WHERE `userid` = 2')) >= 3000000 + $money(), 'and what is in it counts toward net worth');
$due = $isle()['upkeep'];
check(island_of(2, $t + 90001)['vault'] === 3000000 - $due && island_of(2, $t + 90002)['vault'] === 3000000 - $due && island_of(2, $t + 90000 + 60 * 86400)['vault'] === 3000000 - 2 * $due, 'a week of upkeep is taken once, and weeks away are not added up', $due);
$db->exec('UPDATE `v4_islands` SET `vault` = 5, `paid_until` = 1');
$db->exec('UPDATE `users` SET `money` = 9 WHERE `userid` = 2');
$i = $isle();
check(!$i['paid'] && island_gym($i) === 0 && $i['vault'] === 5 && $i['jetty'] === 2 && $money() === 9 && is_string(island_rest(2, 'house', $now)) && island_money(2, -5, $now) === null && $money() === 14, 'unpaid, the bonuses stop; the island and the money stay, and the vault still opens');
$db->exec("UPDATE `v4_islands` SET `paid_until` = {$t} + 90000, `guards` = 0");
$db->exec("INSERT INTO `v3_trade_cargo` (`userid`, `good`, `qty`, `paid`) VALUES (2, 'silk', 7, 6301), (2, 'gin', 2, 1200)");
check(island_move(2, 'gin', 2, $now) !== null && island_move(2, 'silk', 8, $now) !== null && island_move(2, 'silk', 3, $now) === null && island_goods(2)['silk'] === ['qty' => 3, 'paid' => 2700] && $cargo()['silk'] === ['qty' => 4, 'paid' => 3601]
    && island_move(2, 'silk', -3, $now) === null && $cargo()['silk'] === ['qty' => 7, 'paid' => 6301] && island_goods(2) === [], 'crates go into the warehouse and come out with what was paid for them; contraband needs guards');

// the people and the pleasures. $now is an hour the owner is ashore
$put = function (string $set) use ($db): void { $db->exec("UPDATE `v4_islands` SET {$set} WHERE `userid` = 2"); };
$put("`paid_until` = {$now} + 30 * 86400, `there` = {$now}, `vault` = 0, `house` = 0, `garden` = 1, `airstrip` = 1, `jetty` = 1, `spent` = 20000000, `rested` = NULL");
$db->exec('UPDATE `users` SET `money` = 100000, `level` = 85, `hospital` = 0, `maxwill` = 1000, `will` = 0, `maxenergy` = 100, `energy` = 0, `maxbrave` = 50, `brave` = 0 WHERE `userid` = 2');
check(island_hire(2, 'keeper', $now) === 'Needs the beach house.' && island_hire(2, 'doctor', $now) === 'Needs the beach house at level 2.' && island_hire(2, 'nobody', $now) !== null && island_hire(3, 'cook', $now) !== null && $money() === 100000, 'nobody comes until there is somewhere for them to work');
$put('`house` = 2');
check(island_hire(2, 'cook', $now) === null && $money() === 94000 && island_hire(2, 'cook', $now) !== null && island_hire(2, 'pilot', $now + 3600) === null && $money() === 84000 && $isle()['wages_until'] === $now + 86400 && $isle()['working'] === ['pilot', 'cook'], 'they are paid a first day, and then all on the same day', [$money(), $isle()]);
$full = island_upkeep(20000000);
island_hire(2, 'keeper', $now);
check($full === 105000 && island_upkeep(20000000, true) === 78750 && $isle()['upkeep'] === $full && !island_kept(['keeper' => 1, 'unpaid_since' => 0, 'keeper_since' => $now], $now + 7 * 86400 - 1) && island_kept(['keeper' => 1, 'unpaid_since' => 0, 'keeper_since' => $now], $now + 7 * 86400), 'a housekeeper takes a quarter off the upkeep, but not in her first week, so she cannot be had for a day');
check(MCC_ISLAND_STAFF['keeper'][2] * 7 < $full - 78750 && MCC_ISLAND_STAFF['keeper'][2] * 7 > island_upkeep(10000000) - island_upkeep(10000000, true), 'and is worth her wages on a large island, not on a small one');
$m = ['level' => 85, 'money' => 10 ** 9, 'vehicle' => 'jet', 'by_hand' => 60, 'crates' => 0, 'fitted' => false];
$q = fn (array $on, string $way, bool $to = false): int => travel_quote($m + ['isle' => $on + ['jetty' => 2, 'airstrip' => 2, 'yacht' => 0, 'pilot' => false]], $way, 900, $to)['seconds'];
check($q(['pilot' => true], 'charter') === (int)ceil($q([], 'charter') * .85) && $q(['pilot' => true], 'seat') === $q([], 'seat') && $q(['pilot' => true], 'rail') === $q([], 'rail') && travel_me(2, $now)['isle']['pilot'] && !travel_me(2, $now + 40 * 86400)['isle']['pilot'],
    'a pilot flies what is yours or chartered, not the airline or the monorail');
check(array_map(fn (int $y): int => $q(['yacht' => $y], 'boat', true), [0, 1, 2, 3]) === [180, 150, 120, 90], 'each yacht is quicker than the last');
$db->exec("UPDATE `users` SET `money` = 19000 WHERE `userid` = 2");
$put("`wages_until` = {$now}, `unpaid_since` = 0, `bar` = 1");
$paid = island_of(2, $now + 86400 * 9);
check($money() === 0 && $paid['wages_until'] === $now + 86400 * 10 && count($paid['working']) === 3, 'one day is paid however many were spent away', [$money(), $paid['wages_until'] - $now]);
$ev = fn (): int => (int)$db->value("SELECT COUNT(*) FROM `events` WHERE `evUSER` = 2 AND `evTEXT` LIKE '%wages%'");
$was = $ev();
$late = $now + 86400 * 10;
$un = [island_of(2, $late), island_of(2, $late + 5)];
check($un[1]['working'] === [] && count($un[1]['crew']) === 3 && $ev() === $was + 1 && is_string(island_doctor(2, $late)) && island_hire(2, 'doctor', $late) !== null, 'with nothing to pay them nobody works, and it is said once');
$db->exec("UPDATE `users` SET `money` = 19000 WHERE `userid` = 2");
check(count(island_of(2, $late + 86400)['working']) === 3 && $money() === 0, 'they wait, and go back to work when they are paid');
island_of(2, $late + 86400 * 2);
check(island_of(2, $late + 86400 * 4 - 10)['crew'] !== [] && island_of(2, $late + 86400 * 4)['crew'] === [], 'after two days without, they go');
$put("`there` = {$now}, `cook` = 1, `wages_until` = {$now} + 90000, `bar` = 2");
$got = island_rest(2, 'garden', $now);
check($got === ['bar' => 'energy', 'n' => 20, 'brave' => 10] && is_string(island_rest(2, 'garden', $now)), 'a rest with a cook gives ten points more, and the bar a little brave', $got);
$put('`doctor` = 1');
$db->exec('UPDATE `users` SET `hospital` = 41 WHERE `userid` = 2');
check(island_doctor(2, $now) === 20 && is_string(island_doctor(2, $now)) && island_doctor(2, $now + 2 * 86400) === 'The doctor has not been paid.' && (int)$db->value('SELECT `hospital` FROM `users` WHERE `userid` = 2') === 21, 'the doctor halves a stay once a day');
$db->exec('UPDATE `users` SET `hospital` = 0, `money` = 200000000 WHERE `userid` = 2');
check(island_blocked($isle(), 'yacht', 85) !== null && island_build(2, 'pool', 0, $now) === null && island_build(2, 'pool', 0, $now) !== null && island_dismiss(2, 'cook') && !island_dismiss(2, 'cook'), 'a yacht needs the boathouse; a pool is built once');
$put('`shoot` = 0, `paid_until` = UNIX_TIMESTAMP() + 9000');
$hit = bonus_percent(2, 'fight_damage');
$put('`shoot` = 2');
check(bonus_percent(2, 'fight_damage') === $hit + 2 && count(MCC_ISLAND_LUXURIES['shoot'][2]) === 2 && island_swim(0) === 10 && island_swim(2) === 20 && island_list(['yacht' => 3]) === 50, 'the range adds 2% to a blow and no more');
$see = island_seen(2, 3);
$put('`closed` = 1');
check($see !== null && !$see['guest'] && island_seen(2, 3) === null && !in_array(2, array_map('intval', array_column(island_grandest(), 'userid')), true), 'a closed island is not seen');
$put("`closed` = 0, `paid_until` = 1, `wages_until` = 1, `vault` = 9000000");
island_seen(2, 3);
check($isle !== null && (int)$db->value('SELECT `vault` FROM `v4_islands` WHERE `userid` = 2') === 9000000, 'somebody looking never makes the owner pay');
check(travel_start(2, 1, $now, 'boat') === null && !$isle()['on'] && $isle()['there'] === 0, 'leaving, they are no longer there');

// ---- the hold in pictures, and the talk on the way
$plain = [];
foreach (MCC_TRADE_GOODS as $good => $g) {
    $kind = item_art_kind(['itmname' => $g[0], 'art' => MCC_TRADE_ART[$good] ?? null]);
    if (in_array($kind, ['parcel', 'box', 'crate'], true) || !str_contains(trade_good_art($good), 'item-art')) {
        $plain[] = $good;
    }
}
check(!$plain && !array_diff_key(MCC_TRADE_ART, MCC_TRADE_GOODS) && !array_diff(MCC_TRADE_ART, array_keys(MCC_ITEM_SHAPES)), 'every good has a picture of itself, not of a box');
$held = fn (array $qty, int $room): int => substr_count(trade_hold(array_map(fn (int $n): array => ['qty' => $n, 'paid' => 1], $qty), $room), '<i>');
check(trade_hold([], 44) === '' && $held(['silk' => 15], 15) === 15 && $held(['silk' => 1, 'gin' => 2], 400) === 3 && $held(['silk' => 390, 'gin' => 10], 400) <= MCC_HOLD_SHOWN + 1,
    'a hold shows a crate for each, or for each few when there are many, and never leaves a good out');
$trip = ['left_at' => $now];
$heard = travel_talk(2, $trip, 8, $now);
check(count(array_unique($heard)) === 8 && $heard === travel_talk(2, $trip, 8, $now + 29) && $heard[1] === travel_talk(2, $trip, 8, $now + 30)[0] && $heard !== travel_talk(3, $trip, 8, $now)
    && count(array_unique(travel_talk(2, $trip, 999, $now))) === count(MCC_TRAVEL_TALK), 'the talk on the way changes, does not repeat until it has all been said, and is not the same for everybody');
$clear();
exit($bad > 0 ? 1 : 0);
