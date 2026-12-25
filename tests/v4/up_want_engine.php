<?php
/**
 * LMCodes: buying orders and usual prices, below the pages. tests/v4/up_want.py runs this against a fresh game:  php tests/v4/up_want_engine.php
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
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok || $detail === '' ? '' : "\n      " . substr((string)json_encode($detail, JSON_PARTIAL_OUTPUT_ON_ERROR), 0, 500)) . "\n";
    $failed += $ok ? 0 : 1;
}
$one = fn (string $sql, array $p = []): int => (int)$db->value($sql, $p, 0);
$user = fn (int $id): array => $db->row('SELECT * FROM `users` WHERE `userid` = ?', [$id]);
$money = fn (int $id): int => $one('SELECT `money` FROM `users` WHERE `userid` = ?', [$id]);
$has = fn (int $id, int $item): int => $one('SELECT COALESCE(SUM(`inv_qty`), 0) FROM `inventory` WHERE `inv_userid` = ? AND `inv_itemid` = ?', [$id, $item]);
$held = fn (): int => $one("SELECT COALESCE(SUM(`left_n` * `price`), 0) FROM `v4_wants` WHERE `state` = 'open'");
$ir = $user(2);
$userid = 2;
$type = $one('SELECT MIN(`itmtypeid`) FROM `itemtypes`');
$thing = fn (string $name, int $buy, int $sell, int $shop = 1): int => $db->insert('items', ['itmtype' => $type, 'itmname' => $name, 'itmdesc' => 'x', 'itmbuyprice' => $buy, 'itmsellprice' => $sell, 'itmbuyable' => $shop, 'effect1' => '', 'effect2' => '', 'effect3' => '']);
$db->exec("UPDATE `users` SET `lastip` = '127.0.0.1', `lastip_login` = '127.0.0.1', `jail` = 0");

// ---- the usual price
$day = fn (int $ago): string => date('Y-m-d', (int)strtotime('noon') - $ago * 86400);
$row = fn (int $ago, int $each, int $pairs = 1, int $n = 1): array => ['day' => $day($ago), 'step' => (int)floor(log($each) * 10), 'pairs' => $pairs, 'n' => $n, 'money' => $n * $each];
$fair = [$row(20, 900, 2), $row(14, 950, 2), $row(9, 920, 1), $row(3, 1000, 2), $row(1, 980, 2)];
$s = sold_sum($fair);
$silly = sold_sum([...$fair, $row(0, 2000000000, 1, 5000)]);
$cheap = sold_sum([...$fair, $row(0, 1, 1, 100000)]);
check($s['each'] >= 900 && $s['each'] <= 1000 && abs($silly['each'] - $s['each']) <= 60 && abs($cheap['each'] - $s['each']) <= 60, 'one silly sale, dear or cheap and of any number, does not move the usual price', [$s['each'], $silly['each'], $cheap['each']]);
check(max($silly['line']) <= 1000 && min(array_filter($cheap['line'])) >= 900 && count($s['line']) === 28 && $s['line'][0] === 0 && end($s['line']) >= 950, 'nor the line of the last weeks', [$silly['line'], $cheap['line']]);
$few = sold_sum([$row(2, 5000), $row(1, 7000)]);
check($few['each'] === 0 && $few['last'] === 7000 && sold_small($few) === 'Last sold for $7,000' && sold_sum([])['sales'] === 0 && sold_small(sold_sum([])) === '', 'after two sales it says what the last one was, and calls no price usual', $few);
check(sold_sum([$row(28, 900, 9)])['sales'] === 0, 'what is more than four weeks old does not count');
$cup = $thing('Noted Cup', 0, 0, 0);
$u = $db->transaction(function () use ($cup): void {
    for ($i = 0; $i < 6; $i++) {
        sold_note($cup, 2, 3, 1000, 90000);           // the same two, over and over
    }
    sold_note($cup, 3, 4, 1, 100);
    sold_note($cup, 4, 2, 1, 100);
    sold_note($cup, 2, 4, 1, 100);
});
check(sold_of($cup)['each'] === 100 && sold_of($cup)['sales'] === 3, 'two people dealing with each other all day count once, whichever of them sells', sold_of($cup));
$db->exec('UPDATE `users` SET `level` = `level`');
$npc = [resident_arrive(0), resident_arrive(1), resident_arrive(2)];
sold_note($cup, $npc[0], $npc[1], 1, 100);
$was = sold_of($cup)['sales'];
sold_note($cup, $npc[0], 2, 1, 100);
check($was === 3 && sold_of($cup)['sales'] === 4, 'residents among themselves are not noted; a resident and a player are');
$db->exec("INSERT INTO `v4_marks` (`mark`, `userid`, `first_at`, `last_at`) VALUES ('self', 3, 1, ?), ('self', 4, 1, ?)", [time(), time()]);
$alone = $thing('Sold To Myself', 0, 0, 0);
sold_note($alone, 3, 4, 1, 9000000);
$db->exec("DELETE FROM `v4_marks` WHERE `mark` = 'self'");
check(sold_of($alone)['sales'] === 0 && sold_of($alone)['last'] === 0, 'two accounts on one device cannot make a price between them');
$n = $db->num_queries;
sold_usual([$cup]);
$GLOBALS['mcc_sold'] = [];
sold_usual(array_map('intval', array_column($db->all('SELECT `itmid` FROM `items` LIMIT 200'), 'itmid')));
$cold = $db->num_queries - $n;
$GLOBALS['mcc_sold'] = [];
$n = $db->num_queries;
sold_usual(array_map('intval', array_column($db->all('SELECT `itmid` FROM `items` LIMIT 200'), 'itmid')));
check($cold <= 3 && $db->num_queries - $n === 2 && sold_usual([99999999])[99999999]['each'] === 0, 'two hundred usual prices are one query, or two the first time, and a thing that is gone has none', [$cold, $db->num_queries - $n]);
$db->exec('UPDATE `v4_sold_now` SET `made` = ?, `each_n` = 7 WHERE `item` = ?', [time() - 86400, $cup]);
$GLOBALS['mcc_sold'] = [];
check(sold_of($cup)['each'] === 100, 'yesterday\'s answer is worked out again');

// ---- the weeks before the update are filled in, once
$db->exec('DELETE FROM `v4_sold`');
$db->exec("INSERT INTO `imbuylogs` (`imbITEM`, `imbADDER`, `imbBUYER`, `imbPRICE`, `imbIMID`, `imbINVID`, `imbTIME`, `imbCONTENT`) VALUES
    ({$cup}, 2, 3, 3000, 1, 0, " . (time() - 86400) . ", 'player2 bought Box x9 of cups x3 from the item market for \$3,000 from user ID 2'), ({$cup}, 2, 3, 30, 1, 0, " . (time() - 86400) . ", 'player2 bought Cup x3 from the item market for 30 crystals from user ID 2'),
    ({$cup}, 2, 3, 30, 1, 0, " . time() . ", 'nonsense from the item market for \$x')");
$db->exec("INSERT INTO `v3_auctions` (`seller`, `item`, `qty`, `start_bid`, `bid`, `bidder`, `ends`, `status`, `created`) VALUES (3, {$cup}, 2, 1, 2000, 4, " . (time() - 86400) . ", 'sold', 1), (3, {$cup}, 2, 1, 0, 0, " . (time() - 86400) . ", 'expired', 1)");
foreach ([1, 2] as $_) {
    foreach (['278-wants', '279-sold', '280-sold-now'] as $f) {
        foreach (require "engine/schema/{$f}.php" as $sql) {
            $db->run($sql);
        }
    }
}
$r = $db->all('SELECT * FROM `v4_sold`');
check(count($r) === 1 && (int)$r[0]['n'] === 5 && (int)$r[0]['money'] === 5000 && (int)$r[0]['pairs'] === 2 && (int)$r[0]['step'] === (int)floor(log(1000) * 10), 'old sales at the market and the auction house are read in, and a second run changes nothing', $r);

// ---- the money of an order
$db->exec('UPDATE `users` SET `money` = 100000 WHERE `userid` IN (2, 3, 4)');
$db->exec('DELETE FROM `inventory`');
$db->exec('DELETE FROM `v3_ledger`');
$lamp = $thing('Wanted Lamp', 1000, 400);
$say = fn (string $html): string => trim((string)preg_replace('/\s+/', ' ', strip_tags(str_replace('<', ' <', $html))));
check(str_contains($say(want_place(2, $lamp, 10, 900, 3)), 'order is up') && $money(2) === 91000 && $held() === 9000, 'the whole sum is taken at once');
$no = [want_place(2, $lamp, 1, 900, 3), want_place(3, $lamp, 1, 399, 3), want_place(3, $lamp, 1, 5001, 3), want_place(3, $lamp, 0, 900, 3), want_place(3, $lamp, 1, 900, 2), want_place(3, 999999, 1, 900, 3), want_place(3, $lamp, 200, 900, 3)];
check(count(array_filter($no, fn (string $h): bool => str_contains($h, 'o-info'))) === 7 && $money(2) === 91000 && $money(3) === 100000 && $one('SELECT COUNT(*) FROM `v4_wants`') === 1, 'refused: a second order for the same thing, less than a shop gives, five times its worth, none, odd days, no such thing, more than you have', array_map($say, $no));
$db->exec('UPDATE `users` SET `jail` = 5 WHERE `userid` = 3');
item_add(3, $lamp, 6);
$id = $one('SELECT `id` FROM `v4_wants`');
check(str_contains($say(want_place(3, $lamp, 1, 900, 3)), 'cell') && str_contains($say(want_fill(3, $id, 1)), 'cell') && $has(3, $lamp) === 6, 'nobody orders or sells from a cell');
$db->exec('UPDATE `users` SET `jail` = 0');
check(str_contains($say(want_fill(3, $id, 4)), 'Sold 4') && $money(3) === 103600 && $has(3, $lamp) === 2 && $has(2, $lamp) === 4 && $held() === 5400, 'four are sold into it: goods one way, money the other, and what is left is still held');
check(str_contains($say(want_fill(2, $id, 1)), 'your own') && str_contains($say(want_fill(3, $id, 3)), 'that many') && str_contains($say(want_fill(3, $id, 0)), 'how many') && str_contains($say(want_fill(3, $id, 99)), 'only want 6') && $held() === 5400, 'not your own, not more than you hold, none, or more than they want');
kit_star(3, $lamp, true);
check(str_contains($say(want_fill(3, $id, 1)), 'star') && $has(3, $lamp) === 2, 'what has a star on stays where it is');
kit_star(3, $lamp, false);
$db->exec("UPDATE `users` SET `lastip` = '10.9.8.7' WHERE `userid` IN (2, 3)");
check(str_contains($say(want_fill(3, $id, 1)), 'too close') && $has(3, $lamp) === 2, 'two accounts at one address do not trade this way');
$db->exec("UPDATE `users` SET `lastip` = '127.0.0.1'");
check(str_contains((string)$db->value('SELECT `imbCONTENT` FROM `imbuylogs` ORDER BY `imbID` DESC LIMIT 1'), "buying order {$id}") && $one("SELECT SUM(`delta`) FROM `v3_ledger` WHERE `page` = 'want'") === -9000 + 3600, 'staff can read the sale, and the ledger has every dollar under its own name');
check((worth_of($user(2))['parts']['wants'] ?? 0) === 5400, 'what an order holds still counts as the player\'s own', worth_of($user(2)));

// ---- when it ends
check(want_settle() === 0 && $held() === 5400, 'nothing is closed before its time');
$db->exec('UPDATE `v4_wants` SET `ends` = ?', [time() - 1]);
check(str_contains($say(want_fill(3, $id, 1)), 'gone') && $has(3, $lamp) === 2, 'an order whose days are up takes no more, whether or not it has been closed');
$db->exec('UPDATE `users` SET `money` = 2147483000 WHERE `userid` = 2');
check(want_settle() === 0 && $held() === 5400, 'it waits while its owner could not carry the money');
$db->exec('UPDATE `users` SET `money` = 0 WHERE `userid` = 2');
check(want_settle() === 1 && want_settle() === 0 && $money(2) === 5400 && $held() === 0 && $db->value('SELECT `state` FROM `v4_wants` WHERE `id` = ?', [$id]) === 'ended' && str_contains((string)$db->value('SELECT `evTEXT` FROM `events` WHERE `evUSER` = 2 ORDER BY `evID` DESC LIMIT 1'), '4 of 10 came'), 'then the rest comes back, once, with a word about it');
$db->exec('UPDATE `users` SET `money` = 50000 WHERE `userid` = 2');
want_place(2, $lamp, 5, 500, 1);
check(want_drop(0, $lamp) === 1 && $money(2) === 50000 && $held() === 0, 'when staff take a thing out of the city the orders for it are paid back');
want_place(2, $lamp, 5, 500, 1);
$db->exec('UPDATE `users` SET `money` = 2147483000 WHERE `userid` = 2');
check(want_drop(0, $lamp) === 0 && $money(2) === 2147483000 && $held() === 2500 && str_contains($say(want_off(2, $one("SELECT `id` FROM `v4_wants` WHERE `state` = 'open'"))), 'could not carry'), 'whoever could not carry the money then does not lose it: the order is over, and holds it');
$db->exec('UPDATE `users` SET `money` = 47500 WHERE `userid` = 2');
check(want_settle() === 1 && $money(2) === 50000 && $held() === 0, 'and it comes back when they can');
check(want_next(0, 1000) === 0 && want_next(MCC_WANT_CLOSE, 1000) === 1060, 'the clock looks again in a minute when there were too many to close at once');
want_place(2, $lamp, 5, 500, 1);
check(abs(want_next(0, time()) - time() - 86400) < 5, 'and otherwise when the next one ends');
$db->exec("INSERT INTO `v4_wants` (`userid`, `item`, `price`, `asked`, `left_n`, `made`, `ends`) VALUES (99999, {$lamp}, 5, 5, 5, 1, 2)");
$db->exec('UPDATE `v4_wants` SET `ends` = 5 WHERE `userid` = 2');
check(want_settle() === 2 && $money(2) === 50000, 'an order of somebody who has been deleted stops nobody else\'s from being closed');

// ---- residents
$db->exec('DELETE FROM `v4_wants`');
$db->insert('shopitems', ['sitemSHOP' => 1, 'sitemITEMID' => $lamp]);
resident_prices_keep();
$p = $db->row('SELECT * FROM `v4_resident_prices` WHERE `item` = ?', [$lamp]);
$db->exec('UPDATE `users` SET `money` = 20000 WHERE `userid` = ?', [$npc[0]]);
$as = fn (int $id, callable $do): mixed => resident_as($user($id), $do);
$db->exec('UPDATE `users` SET `money` = 50000 WHERE `userid` = 2');
want_place(2, $lamp, 3, (int)$p['ask'] - 1, 1);
$db->exec('UPDATE `v4_wants` SET `made` = `made` - 4000');
$low = $as($npc[0], fn (): bool => want_resident_brings($user($npc[0])));
$db->exec('UPDATE `v4_wants` SET `price` = ?, `made` = ?', [(int)$p['ask'], time()]);
$soon = $as($npc[0], fn (): bool => want_resident_brings($user($npc[0])));
$db->exec('UPDATE `v4_wants` SET `made` = `made` - 4000');
$got = $as($npc[0], fn (): bool => want_resident_brings($user($npc[0])));
check(!$low && !$soon && $got && $has(2, $lamp) >= 5 && $money($npc[0]) < 20000, 'a resident brings what a player asks for, at the price they would list it for and not in the first half hour; and is out of pocket by it', [$low, $soon, $got, $has(2, $lamp)]);
$db->exec('DELETE FROM `v4_wants`');
$db->exec('UPDATE `v4_resident_prices` SET `bid` = 0 WHERE `item` <> ?', [$lamp]);
$db->exec('UPDATE `v4_resident_prices` SET `ask` = 0 WHERE `item` = ?', [$lamp]);          // they ask only for what none of them sells
$db->exec('UPDATE `users` SET `money` = 20000 WHERE `userid` = ?', [$npc[1]]);
check($as($npc[1], fn (): bool => want_resident_asks($user($npc[1]))) && $money($npc[1]) === 20000 - $held() && $one('SELECT `price` FROM `v4_wants`') === (int)$p['bid'], 'one of their own is at the price they give for a listing');
$id = $one('SELECT `id` FROM `v4_wants`');
$db->exec('UPDATE `v4_wants` SET `left_n` = 1000, `asked` = 1000 WHERE `id` = ?', [$id]);
$db->exec('UPDATE `users` SET `level` = 5, `money` = 0 WHERE `userid` = 3');
$db->exec('DELETE FROM `v4_resident_sales`');
item_add(3, $lamp, 1000);
for ($i = 0; $i < 60; $i++) {
    want_fill(3, $id, 1);
}
$sell = $one('SELECT `itmsellprice` FROM `items` WHERE `itmid` = ?', [$lamp]);
$each = resident_charge((int)$p['bid'], $sell, 1);
$counts = $one('SELECT `spent` FROM `v4_resident_sales` WHERE `userid` = 3');
check($money(3) > 0 && $counts === intdiv($money(3), (int)$p['bid']) * $each && $counts <= resident_cap(5) && $counts > resident_cap(5) - $each, 'and it stops at the day\'s limit for each player, which it shares with their other buying', [$money(3), $counts, resident_cap(5)]);
$db->exec('UPDATE `v4_wants` SET `left_n` = 2');
$before = $money($npc[1]);
check(want_drop($npc[1]) === 1 && $money($npc[1]) === $before + 2 * (int)$p['bid'] && $one("SELECT COUNT(*) FROM `v3_ledger` AS `l` INNER JOIN `users` AS `u` ON `u`.`userid` = `l`.`userid` WHERE `u`.`user_level` = 0 AND `l`.`page` <> 'residents'") === 0, 'a resident who leaves takes the order down, and their money is only ever under their own name');
$db->exec('UPDATE `users` SET `money` = 20000 WHERE `userid` = ?', [$npc[1]]);
$db->exec('DELETE FROM `v4_wants`');
$as($npc[1], fn (): bool => want_resident_asks($user($npc[1])));
$up = $held();
resident_depart($npc[1]);
check($up > 0 && $held() === 0 && $one('SELECT `state` FROM `v4_residents` WHERE `userid` = ?', [$npc[1]]) === 0 && $money($npc[1]) === 20000, 'moving out of the city takes it down on the way', [$up, $held(), $money($npc[1])]);
echo $failed === 0 ? "want done\n" : "{$failed} failed\n";
exit($failed === 0 ? 0 : 1);
