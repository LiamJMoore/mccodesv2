<?php
/** The landmarks: every way one can work, what each may pay, and that all of them can be drawn. Run by tests/v4/landmarks.py. */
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
$set = $_SESSION = [];
include 'config.php';
require "class/class_db_{$_CONFIG['driver']}.php";
$db = new database();
$db->configure($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']);
$db->connect();
$bad = 0;
function check(bool $ok, string $what, mixed $detail = ''): void
{
    global $bad;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok || $detail === '' ? '' : ' ' . json_encode($detail, JSON_INVALID_UTF8_SUBSTITUTE)) . "\n";
    $bad += $ok ? 0 : 1;
}
$_SERVER['SCRIPT_NAME'] ??= '/landmark.php';
$me = fn (string $c): int => (int)$GLOBALS['db']->value("SELECT `{$c}` FROM `users` WHERE `userid` = 2");
$has = fn (int $item): int => (int)$GLOBALS['db']->value('SELECT COALESCE(SUM(`inv_qty`), 0) FROM `inventory` WHERE `inv_userid` = 2 AND `inv_itemid` = ?', [$item]);
$at = fn (int $city): array => landmark_mine(2)[$city] ?? landmark_row(null);
$go = function (int $city, int $level = 20, int $money = 1000000) use ($db): void {
    $db->exec('UPDATE `users` SET `location` = ?, `level` = ?, `money` = ?, `jail` = 0, `hospital` = 0, `hp` = 100, `maxhp` = 100 WHERE `userid` = 2', [$city, $level, $money]);
};
foreach (['v4_landmarks', 'v4_landmark_marks', 'v4_landmark_places'] as $t) {
    $db->exec("DELETE FROM `{$t}`");
}
$db->exec("DELETE FROM `inventory` WHERE `inv_userid` = 2");
$db->exec("DELETE FROM `v3_perks` WHERE `userid` = 2 AND `perk` = 'landmark'");
$db->exec("DELETE FROM `v3_progress` WHERE `userid` = 2 AND `stat` = 'landmarks'");
for ($i = 1; $i <= 15; $i++) {
    $db->run('INSERT IGNORE INTO `cities` (`cityid`, `cityname`, `citydesc`, `cityminlevel`) VALUES (?, ?, ?, 1)', [$i, "Test <b>{$i}", 'A test.']);
}
$now = strtotime('2027-03-10 20:00:00');                                         // a Wednesday evening
$L = 20;
$day = ordinary_day($L);

// ---- all of them there, and none like another
check(count(MCC_LANDMARKS) === 15 && count(array_unique(array_column(MCC_LANDMARKS, 1))) === 15 && count(array_unique(array_column(MCC_LANDMARKS, 3))) === 15, 'fourteen cities and the milestone, each with a name and a line of its own');
check(landmark_of(15)['city'] === 0 && landmark_of(9999)['kind'] === 'bless', 'a city of the owner\'s gets the milestone');
$art = [];
foreach (array_keys(MCC_LANDMARKS) as $n) {
    $art[$n] = landmark_scene($n, ['city' => 'A <i>place', 'name' => '<script>', 'line' => 'x'], 'A <b>');
}
check(!array_filter($art, fn (string $a): bool => simplexml_load_string($a) === false || str_contains($a, '<script') || str_contains($a, '<i>') || strlen((string)gzencode($a)) > 6000), 'every scene draws with nothing known, is whole, and lets nothing through', array_map(strlen(...), $art));
check(count(array_unique(array_map(fn (int $n): string => landmark_stamp($n, true, 72), array_keys(MCC_LANDMARKS)))) === 15, 'and has a stamp of its own');

// ---- where and when
$go(2);
check(!landmark_bless(2, 1, 0, $now)[0] && $at(1)['first'] === 0, 'nothing can be done from another city');
$go(1);
$db->exec('UPDATE `users` SET `jail` = 5 WHERE `userid` = 2');
check(!landmark_bless(2, 1, 0, $now)[0], 'or from a cell');

// ---- a help for a while
$go(1);
$r = landmark_bless(2, 1, 1, $now);
$cost = landmark_sum(MCC_LANDMARK_BOONS[1]['cost'], $L);
check($r[0] && $me('money') === 1000000 - $cost && landmark_boon(2, $now)[0] === 'crime_pay' && $at(1)['first'] === $now && str_contains($r[1], 'new stamp'), 'a drink at the Lantern is paid for, helps, and stamps the card', $r);
check(!landmark_bless(2, 1, 0, $now + 3600)[0] && $me('money') === 1000000 - $cost, 'once, and then not again for a while');
check(landmark_boon(2, $now + 3 * 3600 + 1) === null, 'and it wears off');
check(landmark_bless(2, 1, 0, $now + MCC_LANDMARK_REST)[0] && landmark_boon(2, $now + MCC_LANDMARK_REST)[0] === 'jail_time' && !str_contains(landmark_bless(2, 1, 0, $now + 3 * MCC_LANDMARK_REST)[1], 'new stamp'), 'another takes its place, and there is one stamp for a city');
$go(1, 20, 0);
check(!landmark_bless(2, 1, 0, $now + 9 * MCC_LANDMARK_REST)[0] && $me('money') === 0, 'it is not on the slate');
$go(3);
$h = landmark_hour($now);
check(!landmark_bless(2, 3, ($h + 1) % 4, $now)[0] && landmark_bless(2, 3, $h, $now)[0], 'the clock gives only what is out at that hour');
$go(10);
$first = landmark_worth(10, 0, $at(10), $now)[1];
landmark_bless(2, 10, 0, $now);
[$soon, $late, $never] = array_map(fn (int $d): int => landmark_worth(10, 0, $at(10), $now + $d * 86400)[1], [1, 4, 400]);
check($soon < $first && $late > $soon && $never === $late && $late <= 6, 'the springs are worth more to somebody who has stayed away, up to a point', [$first, $soon, $late, $never]);

// ---- pots
$go(7);
check(!landmark_pots_down(2, 7, 9, $now)[0] && landmark_pots_down(2, 7, 2, $now)[0] && !landmark_pots_down(2, 7, 0, $now)[0], 'one line of pots, on a ground there is');
check(!landmark_pots_up(2, 7, $now + 39 * 3600, [100, 100, 1], false)[0], 'they are left be until they are ready');
$money = $me('money');
$r = landmark_pots_up(2, 7, $now + 9000 * 3600, [100, 100, 1], false);
$got = $me('money') - $money;
check($r[0] && $got === intdiv(landmark_sum(MCC_POT_GROUNDS[2][3], $L) * 125, 100) && !landmark_pots_up(2, 7, $now + 9000 * 3600)[0], 'they hold for a year, fetch what they said they would, and are hauled once', [$got, $r]);
check(landmark_board(7, landmark_week($now + 9000 * 3600))[0]['best'] === MCC_POT_GROUNDS[2][6], 'and the biggest there is goes on the board');
landmark_pots_down(2, 7, 1, $now);
$money = $me('money');
check(landmark_pots_up(2, 7, $now + 18 * 3600, [1, 100, 1], false)[0] && $me('money') === $money && $at(7)['state'] === [], 'a cut rope is a cut rope');
$db->exec("UPDATE `users` SET `money` = 0 WHERE `userid` = 2");

// ---- the tub
$go(9);
landmark_tub_down(2, 9, false, $now);
check(!landmark_tub_up(2, 9, $now + 2 * 3600, 100)[0], 'a tub wants a few hours');
$money = $me('money');
landmark_tub_up(2, 9, $now + 30 * 86400, 100);
$full = $me('money') - $money;
check($full === landmark_sum(MCC_TUB_MOST * MCC_TUB_HOUR, $L), 'left for a month it is worth a full tub and no more', $full);
landmark_tub_down(2, 9, false, $now);
$money = $me('money');
landmark_tub_up(2, 9, $now + 30 * 86400, 1);
check($me('money') - $money === intdiv($full, 2), 'a fall takes half');
landmark_tub_down(2, 9, true, $now);
$money = $me('money');
landmark_tub_up(2, 9, $now + 30 * 86400, 1);
check($me('money') - $money === $full && landmark_place(9)['total'] === 3 * MCC_TUB_MOST, 'and props keep it off, and everybody\'s hours go into the shaft');

// ---- the orchid
$go(5);
$db->exec('DELETE FROM `v4_travellers` WHERE `userid` = 2');
check(landmark_from(2, 5) === 0 && landmark_plant(2, 5, $now)[0] && $at(5)['state']['from'] === 0 && !landmark_plant(2, 5, $now)[0], 'somebody who has not travelled plants the plain one, and one at a time');
check(!landmark_pick(2, 5, $now + 3600)[0] && landmark_pick(2, 5, $now + 90 * 86400)[0], 'it flowers when it flowers, and keeps');
$pays = [];
foreach ([3, 3, 15] as $from) {
    $db->exec('UPDATE `v4_landmarks` SET `state` = ?, `ready` = 1 WHERE `userid` = 2 AND `city` = 5', [json_encode(['at' => 1, 'from' => $from] + $at(5)['state'])]);
    $money = $me('money');
    landmark_pick(2, 5, $now);
    $pays[] = $me('money') - $money;
}
check($pays[0] === $pays[2] && $pays[0] === landmark_sum(MCC_ORCHID_PAY[1], $L) && $pays[1] === landmark_sum(MCC_ORCHID_PAY[0], $L) && $at(5)['state']['have'] === [0, 3, 15], 'a colour from a new city pays more than one she has had, and the shelf keeps them', $pays);

// ---- the locker
$type = (int)$db->value('SELECT MIN(`itmtypeid`) FROM `itemtypes`');
$make = fn (string $name, int $sell, int $buy = 0): int => (int)$db->insert('items', ['itmtype' => $type, 'itmname' => $name, 'itmdesc' => '', 'itmbuyprice' => $buy, 'itmsellprice' => $sell, 'itmbuyable' => $buy > 0 ? 1 : 0, 'effect1' => '', 'effect2' => '', 'effect3' => '']);
$left = $make('Left <b>luggage', 7000003);
$rare = [$make('A made thing', 5000001), $make('Too good a thing', 7000004), $make('Too poor a thing', 4100000), $make('A thing nobody makes', 6000000)];
foreach (array_slice($rare, 0, 3) as $i) {
    $db->insert('v3_recipes', ['name' => 'Test', 'result_item' => $i, 'result_qty' => 1, 'min_level' => 1, 'cost' => 0, 'enabled' => 1]);
}
$go(14);
item_add(2, $left, 2);
$inv = (int)$db->value('SELECT `inv_id` FROM `inventory` WHERE `inv_userid` = 2 AND `inv_itemid` = ?', [$left]);
check(!landmark_leave(2, 14, 999999999, $now)[0] && landmark_leave(2, 14, $inv, $now)[0] && $has($left) === 1 && !landmark_leave(2, 14, $inv, $now)[0], 'one thing is left, once');
check(!landmark_open(2, 14, $now + 3600)[0], 'and considered');
$r = landmark_open(2, 14, $now + 50 * 86400);
check($r[0] && $has($rare[0]) === 1 && $has($rare[1]) + $has($rare[2]) + $has($rare[3]) === 0 && !landmark_open(2, 14, $now + 50 * 86400)[0], 'what comes back never sells for more than what went in, and comes from what the game makes or sells', $r);
foreach ($rare as $i) {
    $db->exec('DELETE FROM `v3_recipes` WHERE `result_item` = ?', [$i]);
}
landmark_leave(2, 14, $inv, $now);
check(landmark_open(2, 14, $now + 50 * 86400)[0] && $has($left) === 1, 'with nothing like it anywhere, it comes back itself');

// ---- the clerk
$go(11);
$db->exec('DELETE FROM `shopitems`');
check(!landmark_ask(2, 11, $now)[0] && $at(11)['first'] === 0, 'with no shops there is nothing he wants, and no stamp for asking');
$want = $make('A ribbon', 10, 200);
$shop = (int)$db->insert('shops', ['shopLOCATION' => 4, 'shopNAME' => 'Ribbons & co', 'shopDESCRIPTION' => '']);
$db->insert('shopitems', ['sitemSHOP' => $shop, 'sitemITEMID' => $want]);
check(landmark_ask(2, 11, $now)[0] && $at(11)['state']['item'] === $want && $at(11)['state']['city'] === 4 && !landmark_give(2, 11, $now)[0], 'he wants something from a shop in another city', $at(11));
item_add(2, $want, 2);
$money = $me('money');
$pay = 200 + landmark_sum(MCC_ORDER_PAY, $L);
check(landmark_give(2, 11, $now + 40 * 86400)[0] && $me('money') === $money + $pay && $has($want) === 1 && !landmark_give(2, 11, $now + 40 * 86400)[0] && !landmark_ask(2, 11, $now + 40 * 86400)[0], 'he pays what it costs and something for the legs, once, however late');
$go(4);
$db->exec('UPDATE `shops` SET `shopLOCATION` = 11 WHERE `shopID` = ?', [$shop]);
$go(11);
check(!landmark_ask(2, 11, $now + 90 * 86400)[0], 'and never wants what the shop round the corner has');

// ---- the night market
$made = [];
foreach ([1000, 3000, 9000] as $k => $sell) {
    $made[] = $make("Market thing {$k}", $sell);
    $db->insert('v3_recipes', ['name' => 'Test', 'result_item' => end($made), 'result_qty' => 1, 'min_level' => 1, 'cost' => 0, 'enabled' => 1]);
}
$go(2);
$noon = strtotime('2027-03-10 13:00:00');
$stock = landmark_stock(2, $L, $now);
check(count($stock) > 0 && count($stock) <= 3 && !array_filter($stock, fn (array $i): bool => $i['ask'] < 2 * (int)$i['itmsellprice'] || $i['ask'] > MCC_MARKET_MOST * ordinary_day(20) + 1) && array_keys($stock) === array_keys(landmark_stock(2, $L, $now + 10 * 3600)), 'a short stock, the same all night, that nobody can sell on at a profit', $stock);
check(landmark_market_up(2, $now) && landmark_market_up(2, $now + 10 * 3600) && landmark_market_up(2, $noon) === weather_dark(2, $noon), 'it is up at night, and by day only if the sky is dark enough');
$id = (int)array_key_first($stock);
$was = $has($id);
check(landmark_buy(2, 2, $id, $now)[0] && $has($id) === $was + 1 && $me('money') === 1000000 - $stock[$id]['ask'] && !landmark_buy(2, 2, $id, $now + 3600)[0] && !landmark_buy(2, 2, $left, $now)[0], 'one to a customer, and only what is on the boards');
$db->exec('UPDATE `users` SET `hp` = 10 WHERE `userid` = 2');
check(landmark_eels(2, 2, $now)[0] && $me('hp') === 35 && !landmark_eels(2, 2, $now)[0], 'a bowl of eels mends a quarter, once a night');

// ---- the sign
$go(6);
check(landmark_sign(landmark_place(6), $now) === [MCC_SIGN_FROM, 0], 'an empty sign is at its cheapest');
check(!landmark_light(2, 6, 1, MCC_SIGN_FROM - 1, $now)[0] && !landmark_light(2, 6, 99, MCC_SIGN_FROM, $now)[0] && $me('money') === 1000000, 'nobody pays more than they were shown, or for a line there is not');
check(landmark_light(2, 6, 1, MCC_SIGN_FROM, $now)[0] && $me('money') === 1000000 - MCC_SIGN_FROM && !landmark_light(2, 6, 1, 999999, $now + 60)[0], 'and then it is theirs for an hour at least');
$p = landmark_place(6);
check(landmark_sign($p, $now + 3601)[0] > MCC_SIGN_FROM && landmark_sign($p, $now + 3 * 86400)[0] === MCC_SIGN_FROM, 'it costs more straight after, and comes down again');

// ---- a mark to beat
$least = fn (int $a, int $b): int => $a;
$most = fn (int $a, int $b): int => $b;
$go(4);
$week = landmark_week($now);
check(landmark_try(2, 4, $now, $least)[0] && !landmark_try(2, 4, $now, $least)[0] && !landmark_move(2, 4, 9, 0, $now, $least)[0], 'a go begins once, and cannot be ended before it has begun');
$money = $me('money');
foreach ([0, 0, 0, 0] as $n => $m) {
    landmark_move(2, 4, $m, $n, $now, $least);
}
check(!landmark_move(2, 4, 0, 3, $now, $least)[0] && landmark_mark(2, 4, $week)['run']['up'] === 12, 'the same press twice is one pull', landmark_mark(2, 4, $week));
landmark_move(2, 4, 1, 4, $now, $least);
$m = landmark_mark(2, 4, $week);
check($m['run']['over'] && $m['best'] === 96 && !$m['beat'] === (96 <= landmark_house(4, $week)[0]) && $me('money') > $money && $me('money') - $money <= landmark_sum(MCC_MARK_PAY, $L) + landmark_sum(MCC_MARK_PRIZE, $L), 'the last pull ends it, it goes on the board, and it pays what it may', $m);
landmark_try(2, 4, $now, $most);
foreach ([0, 0, 0] as $n => $x) {
    landmark_move(2, 4, 0, $n, $now, $most);
}
$m = landmark_mark(2, 4, $week);
check($m['run']['score'] === 0 && $m['best'] === 96, 'a broken egg is no mark, and the best one stays');
landmark_try(2, 4, $now, $least);
landmark_move(2, 4, 0, 0, $now, $least);
landmark_move(2, 4, 9, 1, $now, $least);
check(!landmark_try(2, 4, $now, $least)[0] && landmark_mark(2, 4, landmark_week($now + 7 * 86400))['tries'] === MCC_MARK_TRIES, 'three goes, and three more the week after');
$board = landmark_board(4, $week);
check(count(array_filter($board, fn (array $r): bool => !$r['house'])) === 1 && count($board) === 4 && array_column($board, 'best') === (function (array $b): array { rsort($b); return $b; })(array_column($board, 'best')), 'the board has the house and the player on it, best first', $board);
$s = landmark_run_new(12, $least);
check($s['hid'] === ['at' => 34, 'by' => -3] && !isset(landmark_run_shown($s)['hid']), 'where the barge is, is not for the page');
$s = landmark_run_step(12, $s, 60, $week, $least);
$s = landmark_run_step(12, $s, 31, $week, $least);
check($s['over'] && $s['score'] === 100 + 5 * 3 && $s['shots'][0][1] === 3 && $s['shots'][1][1] === 0 && landmark_run_step(12, $s, 31, $week, $least) === null, 'the barge moves on, a hit ends it, and shells to spare count', $s);
$s = landmark_run_new(13, $least);
for ($i = 0; $i < 9; $i++) {
    $s = landmark_run_step(13, $s, 0, $week, $least);
}
check($s['over'] && $s['score'] === 45, 'nine candles are forty-five');
$s = landmark_run_step(13, landmark_run_step(13, landmark_run_step(13, landmark_run_new(13, $least), 0, $week, $least), 0, $week, $least), 1, $week, $least);
check($s['over'] && $s['score'] === 1, 'a touch keeps half, rounded down');
$s = landmark_run_new(8, $least);
for ($i = 0; $i < 5; $i++) {
    $s = landmark_run_step(8, $s, 0, $week, $least);
}
check($s['over'] && $s['fell'] === 0 && $s['score'] >= 1 && landmark_run_step(8, $s, 0, $week, $least) === null, 'the slowest way down never comes off', $s);

// ---- what it can come to
$most = MCC_POT_GROUNDS[2][3] * 1.25 * MCC_POT_FOG / 100 * 24 / 40 + MCC_TUB_MOST * MCC_TUB_HOUR / 2 + MCC_ORDER_PAY + MCC_ORCHID_PAY[1] + 4 * (3 * MCC_MARK_PAY + MCC_MARK_PRIZE) / 7;
check($most < 6 && $most > 1, 'every one of them on its best day, and all fourteen cities in one, is a few percent of a day', round($most, 2));

// ---- the card
$db->exec('DELETE FROM `v4_landmarks`');
$db->exec("DELETE FROM `v3_progress` WHERE `userid` = 2 AND `stat` = 'landmarks'");
foreach (range(1, 13) as $c) {
    $db->insert('v4_landmarks', ['userid' => 2, 'city' => $c, 'first' => 1, 'uses' => 1, 'ready' => 0, 'state' => '']);
}
$go(15);
check(landmark_bless(2, 15, 0, $now)[0] && progress_get(2, 'landmarks') === 13, 'the milestone does its bit, and is not one of the fourteen', progress_get(2, 'landmarks'));
$go(14);
landmark_leave(2, 14, (int)$db->value('SELECT `inv_id` FROM `inventory` WHERE `inv_userid` = 2 AND `inv_itemid` = ?', [$left]), $now);
check(progress_get(2, 'landmarks') === 14, 'the fourteenth is');
foreach ($made as $i) {
    $db->exec('DELETE FROM `v3_recipes` WHERE `result_item` = ?', [$i]);
}
echo "landmarks done\n";
exit($bad ? 1 : 0);
