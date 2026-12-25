<?php
/**
 * LMCodes: what residents buy and what it counts for, below the pages. tests/v4/res2_market.py runs this against the ready-made city with some residents in it:  php tests/v4/res2_market_engine.php
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
chdir(dirname(__DIR__, 2));
require 'lib/basic_error_handler.php';
const MONO_ON = 1;
foreach (['version', 'helpers', 'Ui', 'Art', 'ItemArt', 'CityMap', 'Play', 'Bonus', 'Wire', 'Economy', 'Items', 'Formula', 'Combat', 'Schema', 'Progress'] as $f) {
    require_once "engine/{$f}.php";
}
foreach (glob('engine/mods/*.php') as $mod) {
    require_once $mod;
}
require 'global_func.php';
require 'class/class_db_mysqli.php';
require 'config.php';
$db = new database();
$db->configure($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']);
$db->connect();
schema_upgrade();
$set = array_column($db->all('SELECT `conf_name`, `conf_value` FROM `settings`'), 'conf_value', 'conf_name');
$failed = 0;
function check(bool $ok, string $what, mixed $detail = ''): void
{
    global $failed;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok || $detail === '' ? '' : "\n      " . substr((string)json_encode($detail, JSON_PARTIAL_OUTPUT_ON_ERROR), 0, 400)) . "\n";
    $failed += $ok ? 0 : 1;
}
$one = fn (string $sql, array $p = []): int => (int)$db->value($sql, $p, 0);
$one = fn (string $sql, array $p = []): int => (int)$db->value($sql, $p, 0);
$user = fn (int $id): array => $db->row('SELECT * FROM `users` WHERE `userid` = ?', [$id]);
$money = fn (int $id): int => $one('SELECT `money` FROM `users` WHERE `userid` = ?', [$id]);
$spent = fn (int $id): int => $one('SELECT `spent` FROM `v4_resident_sales` WHERE `userid` = ?', [$id]);
resident_set('resident_target', '40');
resident_move_in(40);
$folk = array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 ORDER BY `userid`'), 'userid'));
$rich = function (int $n = 4000000) use ($db): void {
    $db->exec('UPDATE `users` SET `money` = ?, `hospital` = 0, `jail` = 0 WHERE `user_level` = 0', [$n]);
};
$as = fn (int $id, callable $do): mixed => resident_as($user($id), $do);
$ir = $user(2);
$userid = 2;
$items = array_column($db->all('SELECT `i`.*, EXISTS (SELECT 1 FROM `shopitems` AS `s` WHERE `s`.`sitemITEMID` = `i`.`itmid`) AS `shop` FROM `items` AS `i`'), null, 'itmid');
$named = array_column($items, 'itmid', 'itmname');
resident_prices_keep();
$prices = array_column($db->all('SELECT * FROM `v4_resident_prices`'), null, 'item');
check(count($folk) >= 30 && count($prices) > 250, 'a city with residents in it, and prices', [count($folk), count($prices)]);

// ---- what counts
$bad = [];
$least = 99;
foreach ($prices as $id => $p) {
    $sell = (int)$items[$id]['itmsellprice'];
    foreach (array_filter([(int)$p['bid'], (int)$p['made']]) as $each) {
        foreach ([1, 3, 10] as $n) {
            if (resident_charge($each, $sell, $n) > $each * $n || resident_charge($each, $sell, $n) < intdiv($each * $n, 10)) {
                $bad[] = [$items[$id]['itmname'], $each, $n, 'counts for more than was paid, or next to nothing'];
            }
        }
        foreach ([2, 5, 20, 60, 100] as $level) {
            $cap = resident_cap($level);
            $n = resident_takes($cap, $each, $sell);
            if ($n > 0 && resident_charge($each, $sell, $n) > $cap || resident_charge($each, $sell, $n + 1) <= $cap) {
                $bad[] = [$items[$id]['itmname'], $each, $n, 'the most that fits is not the most that fits'];
            }
            if ($n * ($each - $sell) > max($cap / 3, intdiv($cap, $each) * ($each - $sell))) {
                $bad[] = [$items[$id]['itmname'], $each, $n, 'more to be made in a day than before'];
            }
            if ($n < intdiv($cap, $each)) {
                $bad[] = [$items[$id]['itmname'], $each, $n, 'they buy fewer than before'];
            }
        }
    }
}
check($bad === [], 'nothing they buy counts for more than was paid, none of it pays more in a day than a third of the limit or what it always did, and they never buy fewer than they did', array_slice($bad, 0, 5));
$off = [];
foreach ([[570, 300], [81, 60], [40, 60], [60, 60], [1, 1], [2000000000, 5], [15, 0], [33000, 25000]] as [$each, $sell]) {
    $sql = $one('SELECT ' . resident_charge_sql('CAST(? AS UNSIGNED)', 'CAST(? AS UNSIGNED)'), [$each, $each, $sell, $each]);
    if ($sql !== resident_charge($each, $sell, 1)) {
        $off[] = [$each, $sell, $sql, resident_charge($each, $sell, 1)];
    }
}
check($off === [], 'the database does the same sum, for a price under the shop\'s as well', $off);
check(resident_takes(0, 5, 1) === 0 && resident_takes(100, 0, 1) === 0 && resident_takes(1000, 100, 100) === 100, 'no room is no room, and what they pay no more for than a shop counts a tenth');

// ---- what is made at the bench
$made = array_filter($prices, fn (array $p): bool => (int)$p['made'] > 0);
$sold = array_filter($made, fn (array $p): bool => (int)$p['ask'] > 0 || (int)$items[$p['item']]['shop'] === 1 || (int)$p['bid'] < 1 || (int)$p['made'] > 5 * (int)$items[$p['item']]['itmsellprice']);
check(count($made) >= 5 && $sold === [], 'they pay for things people make, and never for one that a shop or a resident sells', [count($made), $sold]);
$cheap = [];                                // the least money in parts and fees, through every recipe there is, and at the shop's best day
foreach ($items as $id => $i) {
    $ways = array_filter([(int)$i['shop'] === 1 && (int)$i['itmbuyable'] === 1 ? (int)$i['itmbuyprice'] : 0, (int)($prices[$id]['ask'] ?? 0)]);
    $cheap[$id] = $ways ? min($ways) : max(0, (int)$i['itmsellprice']);
}
$parts = $db->all('SELECT `p`.`recipe`, `p`.`item`, `p`.`qty` FROM `v3_recipe_parts` AS `p`');
$costs = [];
for ($n = 0; $n < 6; $n++) {
    foreach ($db->all('SELECT * FROM `v3_recipes`') as $r) {
        $sum = (int)$r['cost'];
        foreach ($parts as $q) {
            $sum += $q['recipe'] === $r['id'] ? (int)$q['qty'] * $cheap[$q['item']] : 0;
        }
        $id = (int)$r['result_item'];
        $costs[$id] = min($costs[$id] ?? INF, $sum / max(1, (int)$r['result_qty']));
        $cheap[$id] = min($cheap[$id], $costs[$id]);
    }
}
$over = [];
foreach ($made as $id => $p) {
    $n = resident_takes(resident_cap(50), (int)$p['made'], (int)$items[$id]['itmsellprice']);
    if ((int)$p['made'] <= $costs[$id] || $n * ($p['made'] - $costs[$id]) > resident_cap(50) / 3) {
        $over[] = [$items[$id]['itmname'], $p['made'], $costs[$id], $n];
    }
}
check($over === [], 'whoever makes one gains a little by it, and a day of nothing else is worth less than a third of the limit', $over);
$r = $db->row('SELECT `r`.*, `p`.`made`, `p`.`item` FROM `v3_recipes` AS `r` INNER JOIN `v4_resident_prices` AS `p` ON `p`.`item` = `r`.`result_item` AND `p`.`made` > 0 ORDER BY `r`.`id` LIMIT 1');
$db->exec('UPDATE `v3_recipes` SET `enabled` = 0 WHERE `id` = ?', [$r['id']]);
check(resident_prices()[(int)$r['item']]['made'] === 0, 'a recipe staff have put away makes nothing');
$db->exec('UPDATE `v3_recipes` SET `enabled` = 1, `min_level` = 0, `cost` = ? WHERE `id` = ?', [resident_cap(10), $r['id']]);
check(resident_prices()[(int)$r['item']]['made'] === 0, 'and they do not ask for what the people who can make it could not sell');
$db->exec('UPDATE `v3_recipes` SET `min_level` = ?, `cost` = ? WHERE `id` = ?', [$r['min_level'], $r['cost'], $r['id']]);
$under = [];
$seen = 0;
foreach ([10, 20, 50, 100] as $level) {
    for ($night = 0; $night < 60; $night++) {
        foreach (landmark_stock(2, $level, time() + $night * 86400) as $id => $i) {
            $seen += isset($made[$id]) ? 1 : 0;
            if ($i['ask'] <= max((int)($prices[$id]['bid'] ?? 0), (int)($prices[$id]['made'] ?? 0))) {
                $under[$i['itmname']] = [$i['ask'], $prices[$id]['bid'], $prices[$id]['made']];
            }
        }
    }
}
check($seen > 0 && $under === [], 'what the night market has costs more than any of them pays for it', [$seen, $under]);

// ---- all of it together: goods and prices on heads up to the limit, the day's job with its shopping done cheaply, a post, rent, and a race that is won
$most = [0, 0];
$steps = true;
for ($level = 1; $level <= 150; $level++) {
    $day = ordinary_day($level);
    $sum = resident_cap($level) + $day * (MCC_RESIDENT_JOB_PAY + MCC_RESIDENT_WORK_MAKE / 5 + MCC_RESIDENT_POST_PAY + MCC_LODGE_CAP) / 100 + resident_race_most($level);
    $most = max($most, [round($sum / $day, 3), $level]);
    $steps = $steps && resident_cap($level) > resident_cap($level - 1);
}
check($most[0] < 0.45 && $steps, 'everything residents hand one player in a day is under half of an ordinary day at every level, and no level makes it less', $most);
$db->exec("DELETE FROM `itemmarket`");
$db->exec("DELETE FROM `v4_resident_sales`");
$db->exec('UPDATE `users` SET `level` = 100, `money` = 0 WHERE `userid` = 2');
$rich();
$dear = $named['Good Umbrella'];
foreach ([1, 0] as $left) {                                // the search for a listing knows the limit as well as the till does
    $db->exec('DELETE FROM `itemmarket`');
    $db->run('REPLACE INTO `v4_resident_sales` (`userid`, `day`, `spent`) VALUES (2, ?, ?)', [date('Y-m-d'), resident_cap(100) - $left * (int)$prices[$dear]['bid']]);
    $im = $db->insert('itemmarket', ['imITEM' => $dear, 'imADDER' => 2, 'imPRICE' => (int)$prices[$dear]['bid'], 'imCURRENCY' => 'money', 'imQTY' => 1]);
    $as($folk[0], fn () => resident_market($user($folk[0]), ['seen' => [$im, 0, 0]]));
    check($one('SELECT COUNT(*) FROM `itemmarket` WHERE `imID` = ?', [$im]) === 1 - $left, $left ? 'at level 100 they buy up to the limit' : 'and not past it');
}

// ---- selling to them
$list = fn (int $item, int $price, int $qty, int $who = 2): int => $db->insert('itemmarket', ['imITEM' => $item, 'imADDER' => $who, 'imPRICE' => $price, 'imCURRENCY' => 'money', 'imQTY' => $qty]);
$fresh = function (int $level) use ($db): void {
    foreach (['itemmarket', 'v4_resident_sales', 'v4_wants', 'v3_auctions', 'v3_stall_stock', 'imbuylogs', 'imarketaddlogs', 'imremovelogs'] as $t) {
        $db->exec("DELETE FROM `{$t}`");
    }
    $db->exec('UPDATE `users` SET `level` = ?, `money` = 0, `jail` = 0, `hospital` = 0 WHERE `userid` IN (2, 3)', [$level]);
};
$spring = $named['Steel Spring'];
$bid = (int)$prices[$spring]['bid'];
$sell = (int)$items[$spring]['itmsellprice'];
$rich();
$fresh(2);
$im = $list($spring, $bid, 5);
foreach (array_slice($folk, 0, 5) as $id) {
    $as($id, fn () => resident_market($user($id), ['seen' => [$im, 0, 0]]));
}
check($money(2) === $bid && $spent(2) === $bid && 3 * ($bid - $sell) > resident_cap(2), "somebody of level 2 can sell them one Steel Spring at {$bid}, which counts for all of it and no more", [$money(2), $spent(2)]);
$umbrella = $named['Good Umbrella'];
[$bid, $sell] = [(int)$prices[$umbrella]['bid'], (int)$items[$umbrella]['itmsellprice']];
$rich();
$fresh(3);
$im = $list($umbrella, $bid, 500);
foreach ($folk as $id) {
    $as($id, fn () => resident_market($user($id), ['seen' => [$im, 0, 0]]));
}
$n = 500 - $one('SELECT `imQTY` FROM `itemmarket` WHERE `imID` = ?', [$im]);
check($money(2) === $n * $bid && $spent(2) <= resident_cap(3) && $spent(2) + resident_charge($bid, $sell, 1) > resident_cap(3) && $money(2) - $n * $sell <= resident_cap(3) / 3, 'a pile of umbrellas goes until the limit is reached, for no more than a third of it above the shop\'s price', [$n, $money(2), $spent(2), resident_cap(3)]);
check($one('SELECT COUNT(*) FROM `imbuylogs` WHERE `imbADDER` = 2') > 0, 'staff can read what a player sold them');
$fresh(3);
$im = $list($umbrella, 1, 10);
$as($folk[0], fn () => resident_market($user($folk[0]), ['seen' => [$im, 0, 0]]));
check($money(2) === 10 && $spent(2) === 1, 'one that is given away is taken, and hardly counts', [$money(2), $spent(2)]);
// a row without `resale`, as another module may hand over
$fresh(3);
$im = $list($umbrella, $bid, 2);
$as($folk[0], fn () => resident_buys($user($folk[0]), $db->row('SELECT `m`.*, 3 AS `level` FROM `itemmarket` AS `m` WHERE `imID` = ?', [$im])));
check($spent(2) === resident_charge($bid, $sell, 2), 'the same sum when the caller does not say what a shop gives');

// a bid that is beaten was not spent
$rich();
$fresh(5);
$lot = $db->insert('v3_auctions', ['seller' => 2, 'item' => $umbrella, 'qty' => 10, 'start_bid' => 9 * $bid, 'bid' => 0, 'bidder' => 0, 'ends' => time() + 3000, 'status' => 'open', 'created' => time()]);
$db->exec("DELETE FROM `v4_resident_book` WHERE `kind` = 'bids'");
$as($folk[0], fn () => resident_auction($user($folk[0])));
$took = $spent(2);
$db->run('UPDATE `v4_resident_sales` SET `spent` = `spent` + 7 WHERE `userid` = 2');
$db->exec('UPDATE `users` SET `money` = 1000000 WHERE `userid` = 3');
$no = auction_bid(3, $lot, 10 * $bid);
check($no === null && $took > 0 && $spent(2) === 7 && $one("SELECT SUM(`money`) FROM `v4_resident_book` WHERE `kind` = 'bids'") === 0, 'a resident who is outbid leaves the seller the room their bid had taken', [$no, $took, $spent(2)]);
$db->exec('UPDATE `users` SET `money` = 1000000 WHERE `userid` = 2');
auction_bid(2, $db->insert('v3_auctions', ['seller' => 3, 'item' => $umbrella, 'qty' => 1, 'start_bid' => 1, 'bid' => 0, 'bidder' => 0, 'ends' => time() + 3000, 'status' => 'open', 'created' => time()]), 100);
auction_bid($folk[3], $one('SELECT MAX(`id`) FROM `v3_auctions`'), 200);
check($spent(2) === 7 && $spent(3) === 0, 'and one player outbidding another, or a resident a player, changes nothing', [$spent(2), $spent(3)]);

// a lot, an order and a listing share the one limit
$rich();
$fresh(5);
$lot = $db->insert('v3_auctions', ['seller' => 2, 'item' => $umbrella, 'qty' => 10, 'start_bid' => 10 * $bid - 5, 'bid' => 0, 'bidder' => 0, 'ends' => time() + 3000, 'status' => 'open', 'created' => time()]);
$as($folk[0], fn () => resident_auction($user($folk[0])));
check($one('SELECT `bidder` FROM `v3_auctions` WHERE `id` = ?', [$lot]) === $folk[0] && $spent(2) === resident_charge(10 * $bid - 5, 10 * $sell, 1), 'a bid on a lot counts the same way', $spent(2));
$db->insert('v4_wants', ['userid' => $folk[1], 'item' => $umbrella, 'price' => $bid, 'asked' => 500, 'left_n' => 500, 'made' => time(), 'ends' => time() + 9000]);
$want = $one('SELECT MAX(`id`) FROM `v4_wants`');
item_add(2, $umbrella, 500);
$no = strip_tags(want_fill(2, $want, 400));
$fits = resident_takes(resident_cap(5) - $spent(2), $bid, $sell);
check(str_contains($no, 'They would still take ' . $fits . '.') && $money(2) === 0, 'an order turned down says how many they would still take', $no);
$yes = want_fill(2, $want, $fits);
check(str_contains($yes, '<h4>Sold') && $money(2) === $fits * $bid && $spent(2) <= resident_cap(5) && str_contains(want_fill(2, $want, 1), 'No deal') && str_contains(want_fill(2, $want, 1), 'tomorrow'), 'that many it takes, and not one more', [$fits, $spent(2)]);
$im = $list($umbrella, $bid, 5);
$as($folk[2], fn () => resident_market($user($folk[2]), ['seen' => [$im, 0, 0]]));
check($one('SELECT `imQTY` FROM `itemmarket` WHERE `imID` = ?', [$im]) === 5, 'nor does anybody buy a listing after that');

// ---- their orders
$rich(300000);
$fresh(5);
$up = [];
for ($i = 0; $i < 4; $i++) {
    foreach ($folk as $id) {
        if ($as($id, fn (): bool => want_resident_asks($user($id)))) {
            $up[] = $id;
        }
    }
}
$all = $db->all("SELECT `w`.*, `p`.`bid`, `p`.`ask`, `p`.`made` AS `pays` FROM `v4_wants` AS `w` INNER JOIN `v4_resident_prices` AS `p` ON `p`.`item` = `w`.`item` ORDER BY `w`.`id`");
$first = $db->all('SELECT `crimeSUCCESSITEM` AS `item`, MIN(`crimeBRAVE`) AS `b` FROM `crimes` INNER JOIN `v4_resident_prices` AS `p` ON `p`.`item` = `crimeSUCCESSITEM` AND `p`.`bid` > 0 WHERE `crimeBRAVE` BETWEEN 1 AND 14 GROUP BY `crimeSUCCESSITEM` ORDER BY `b` LIMIT 3');
check(count($all) === MCC_WANT_RESIDENT && count(array_unique(array_column($all, 'item'))) === count($all), 'twenty-four orders at the most, and one for each thing', count($all));
check(array_column(array_slice($all, 0, 3), 'item') === array_column($first, 'item') && $all[0]['item'] === $umbrella, 'the first three are for what the first crimes bring home');
$rest = array_slice($all, 3);
check(array_filter($rest, fn (array $w): bool => (int)$w['ask'] > 0) === [], 'the others are for things none of them sells');
$wrong = array_filter($all, fn (array $w): bool => (int)$w['price'] !== max((int)$w['bid'], (int)$w['pays']) || (int)$w['pays'] > 0 && (int)$w['asked'] > 2);
check($wrong === [], 'at the price they give, or for what is made at a tenth over the making, one or two of it', $wrong);
check(count(array_filter($rest, fn (array $w): bool => (int)$w['price'] < MCC_WANT_CHEAP)) >= 1, 'something among them is cheap');
item_add(2, $umbrella, 100);
want_fill(2, (int)$all[0]['id'], (int)$all[0]['left_n']);
$as($folk[5], fn (): bool => want_resident_asks($user($folk[5])));
check($one("SELECT COUNT(*) FROM `v4_wants` WHERE `item` = ? AND `state` = 'open'", [$umbrella]) === 1, 'when the umbrellas have come somebody else wants some');

// ---- their shelf
$rich(300000);
$fresh(5);
$listed = 0;
for ($i = 0; $i < 400; $i++) {
    $id = $folk[$i % count($folk)];
    $listed += $as($id, fn (): bool => resident_lists($user($id))) ? 1 : 0;
}
$lines = $one('SELECT COUNT(*) FROM `itemmarket`');
check($lines === MCC_RESIDENT_SHELF && $listed >= $lines, 'their things on the market stop at a hundred and twenty listings', [$lines, $listed]);
$im = $db->row('SELECT * FROM `itemmarket` LIMIT 1');
$other = $folk[(int)$im['imADDER'] === $folk[0] ? 1 : 0];
$rich();
$as($other, fn () => market_buy($other, (int)$im['imID'], 1));
$mine = $db->row('SELECT * FROM `itemmarket` WHERE `imADDER` = ? LIMIT 1', [$folk[0]]);
$gone = $as($folk[0], fn () => market_unlist($folk[0], (int)$mine['imID']));
check(str_contains($gone, 'removed') && $one('SELECT COUNT(*) FROM `imbuylogs`') + $one('SELECT COUNT(*) FROM `imarketaddlogs`') + $one('SELECT COUNT(*) FROM `imremovelogs`') === 0, 'what they do among themselves is not written in the logs staff read for players');
$ir = $user(2);
$db->exec('UPDATE `users` SET `money` = 2000000 WHERE `userid` = 2');
$im = $db->row('SELECT * FROM `itemmarket` ORDER BY `imPRICE` LIMIT 1');
market_buy(2, (int)$im['imID'], 1);
$inv = $one('SELECT `inv_id` FROM `inventory` WHERE `inv_userid` = 2 AND `inv_itemid` = ?', [$im['imITEM']]);
market_list(2, $inv, 1, 7777, 'money');
market_unlist(2, $one('SELECT `imID` FROM `itemmarket` WHERE `imADDER` = 2'));
check([$one('SELECT COUNT(*) FROM `imbuylogs`'), $one('SELECT COUNT(*) FROM `imarketaddlogs`'), $one('SELECT COUNT(*) FROM `imremovelogs`')] === [1, 1, 1], 'what a player does there is, whoever it is with');

// ---- what a page says
$db->exec('DELETE FROM `v4_wants`');
$db->exec('DELETE FROM `v4_resident_sales`');
$ir = $user(2);
check(str_contains(want_offer($umbrella, 2), money_formatter((int)$prices[$umbrella]['bid'])) && $one('SELECT COUNT(*) FROM `v4_resident_sales`') === 0, 'a thing nobody has an order up for says what residents would give, and looking writes nothing', want_offer($umbrella, 2));
$dear = (int)$db->value('SELECT `item` FROM `v4_resident_prices` ORDER BY `bid` DESC LIMIT 1');
preg_match('/\$([\d,]+)/', resident_gives($dear, 1), $m);
$says = (int)str_replace(',', '', $m[1] ?? '0');
$sell = (int)$items[$dear]['itmsellprice'];
check($says === 0 || resident_charge($says, $sell, 1) <= resident_cap(1), 'nobody is promised more than their own day\'s limit has room for', $says);
$fair = [];
foreach ($prices as $id => $p) {
    foreach ([1, 10, 40, 100] as $level) {
        if ((int)$p['bid'] > 0 && preg_match('/\$([\d,]+)/', resident_gives((int)$id, $level), $m) && (resident_charge($x = (int)str_replace(',', '', $m[1]), (int)$items[$id]['itmsellprice'], 1) > resident_cap($level) || $x > (int)$p['bid'])) {
            $fair[] = [$items[$id]['itmname'], $level, $x];
        }
    }
}
check($fair === [], 'at any level, of anything', array_slice($fair, 0, 4));
echo $failed ? "\n{$failed} failed\n" : "\nall good\n";
exit($failed ? 1 : 0);
