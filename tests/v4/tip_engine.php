<?php
/** The Tip and the pawnbroker: what can be found, and that neither makes money out of nothing. Run by tests/v4/tip.py. */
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
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok || $detail === '' ? '' : ' ' . json_encode($detail)) . "\n";
    $bad += $ok ? 0 : 1;
}
$ir = ['location' => 2, 'username' => 'player1', 'lastip' => ''];
$_SERVER['SCRIPT_NAME'] ??= '/tip.php';
$me = fn (string $c): int => (int)$GLOBALS['db']->value("SELECT `{$c}` FROM `users` WHERE `userid` = 2");
$has = fn (int $item, int $u = 2): int => (int)$GLOBALS['db']->value('SELECT COALESCE(SUM(`inv_qty`), 0) FROM `inventory` WHERE `inv_userid` = ? AND `inv_itemid` = ?', [$u, $item]);
$db->exec("UPDATE `users` SET `energy` = 100, `maxenergy` = 100, `hp` = 100, `maxhp` = 100, `money` = 1000, `location` = 2 WHERE `userid` IN (2, 3)");
$fresh = function () use ($db): void {
    $db->exec('DELETE FROM `v4_tip_days`');
};

// ---- the heaps
$now = 1800000000;
$a = tip_heaps(2, $now);
$b = tip_heaps(2, $now + MCC_TIP_PICKERS);
check(count($a) === count(MCC_TIP_HEAPS) && array_map(fn (int $x, int $y): int => $y - $x, $a, $b) === array_fill(0, count($a), 1), 'the rag-pickers take one from each heap in their time');
check(array_map(tip_depth(...), [0, 5, 6, 13]) === [1, 6, 1, 2], 'after the bottom there is a new load');
$odds = array_map(tip_odds(...), range(1, MCC_TIP_DEEP));
check(max(array_column($odds, 'find')) <= 100 && $odds[5]['find'] > $odds[0]['find'] && $odds[5]['cut'] > $odds[0]['cut'], 'deeper is better, and rustier', $odds);

// ---- digging
$seen = tip_heaps(2)[0];
check(is_string(tip_dig(2, 2, 0, $seen - 1, [100, 100, 100])) && $me('energy') === 100 && tip_left(2) === MCC_TIP_DIGS, 'a heap somebody else has been at costs nothing to look at again');
check(is_string(tip_dig(2, 2, 9, 0)), 'there is no seventh heap');
$r = tip_dig(2, 2, 0, tip_heaps(2)[0], [100, 100, 100]);
check(is_array($r) && $r['item'] === null && $r['money'] === 0 && $r['hurt'] === 0 && $me('energy') === 95 && tip_left(2) === 5 && tip_heaps(2)[0] === $seen + 1, 'nothing found: the energy is spent and the heap is one deeper', $r);
$db->exec('UPDATE `users` SET `hp` = 3 WHERE `userid` = 2');
$r = tip_dig(2, 2, 0, tip_heaps(2)[0], [1, 1, 99]);
check($r['hurt'] === 2 && $me('hp') === 1 && $r['money'] >= MCC_TIP_CASH[0] && $me('money') === 1000 + $r['money'], 'a nail never puts anybody in hospital, and money found is money had', $r);
$r = tip_dig(2, 2, 1, tip_heaps(2)[1], [100, 1, 98]);
check($r['item'] !== null && $has((int)$r['item']['itmid']) >= 1 && $r['item']['itmsellprice'] <= MCC_TIP_WORTH * 36, 'the city throws out only what is cheap', $r);
$item = $db->insert('items', ['itmtype' => (int)$db->value('SELECT MIN(`itmtypeid`) FROM `itemtypes`'), 'itmname' => 'A test of nerve', 'itmdesc' => '', 'itmbuyprice' => 0, 'itmsellprice' => 200000, 'effect1' => '', 'effect2' => '', 'effect3' => '', 'weapon' => 50]);
$db->exec('DELETE FROM `inventory` WHERE `inv_userid` IN (2, 3)');
item_add(2, $item, 8);
$inv = (int)$db->value('SELECT `inv_id` FROM `inventory` WHERE `inv_userid` = 2');
tip_throw(2, 2, $inv, 9);
check($has($item) === 8 && (int)$db->value('SELECT COUNT(*) FROM `v4_tip`') === 0, 'you cannot throw away more than you have');
tip_throw(3, 2, $inv, 1);
check($has($item) === 8, 'nor anything of somebody else');
kit_star(2, $item, true);
tip_throw(2, 2, $inv, 7);
pawn_in(2, 2, $inv);
check($has($item) === 8, 'nor anything with a star on it, and the pawnbroker is not handed one either');
kit_star(2, $item, false);
tip_throw(2, 2, $inv, 7);
check($has($item) === 1 && (int)$db->value('SELECT COUNT(*) FROM `v4_tip` WHERE `item` = ? AND `by` = 2', [$item]) === MCC_TIP_THROW, 'five of a throw land where they can be found');
$fresh();
$r = tip_dig(2, 2, 2, tip_heaps(2)[2], [100, 1, 1]);
check((int)($r['item']['itmid'] ?? 0) !== $item, 'nobody digs up their own');
$r = tip_dig(3, 2, 2, tip_heaps(2)[2], [100, 1, 1]);
check((int)$r['item']['itmid'] === $item && $r['by'] === 2 && $has($item, 3) === 1 && (int)$db->value('SELECT COUNT(*) FROM `v4_tip`') === MCC_TIP_THROW - 1
    && str_contains((string)$db->value('SELECT `evTEXT` FROM `events` WHERE `evUSER` = 2 ORDER BY `evID` DESC LIMIT 1'), 'out of'), 'somebody else does, and you hear of it', $r);
for ($i = 0; $i < 70; $i++) {
    tip_leave(3, $item, 1);
}
check((int)$db->value('SELECT COUNT(*) FROM `v4_tip` WHERE `city` = 3') === MCC_TIP_ROOM && (int)$db->value('SELECT COUNT(*) FROM `v4_tip` WHERE `city` = 2') === MCC_TIP_THROW - 1, 'a tip holds so much and no more');
$fresh();
$db->exec('UPDATE `users` SET `energy` = 4 WHERE `userid` = 2');
check(is_string(tip_dig(2, 2, 3, tip_heaps(2)[3])) && tip_left(2) === MCC_TIP_DIGS && $me('energy') === 4, 'too tired: nothing is counted');

// ---- the pawnbroker
check(MCC_PAWN_LOAN < 100 * MCC_MARKET_SELL[0] && MCC_PAWN_WINDOW > 100 * MCC_MARKET_SELL[1], 'he lends less than any shop pays, and asks more than any shop pays');
$money = $me('money');
$row = $db->row('SELECT i.*, t.`itmtypename` FROM `items` AS i LEFT JOIN `itemtypes` AS t ON t.`itmtypeid` = i.`itmtype` WHERE `itmid` = ?', [$item]);
$inv = (int)$db->value('SELECT `inv_id` FROM `inventory` WHERE `inv_userid` = 2 AND `inv_itemid` = ?', [$item]);
pawn_in(2, 2, $inv);
$p = $db->row('SELECT * FROM `v4_pawns`');
check($p !== null && $has($item) === 0 && $me('money') === $money + (int)$p['loan'] && (int)$p['loan'] < market_sell_price($row, 2), 'the money for the thing', $p);
pawn_out(3, (int)$p['id']);
pawn_buy(3, (int)$p['id']);
check($has($item, 3) === 1 && $db->value('SELECT COUNT(*) FROM `v4_pawns`') == 1, 'nobody else can have it while the ticket is good');
$db->exec('UPDATE `users` SET `money` = ? WHERE `userid` = 2', [pawn_back((int)$p['loan']) - 1]);
pawn_out(2, (int)$p['id']);
check($has($item) === 0, 'a dollar short is short');
$db->exec('UPDATE `users` SET `money` = `money` + 1 WHERE `userid` = 2');
pawn_out(2, (int)$p['id']);
pawn_out(2, (int)$p['id']);
check($has($item) === 1 && $me('money') === 0 && $db->row('SELECT * FROM `v4_pawns`') === null, 'paid back, it is yours again, once');
item_add(2, $item, 9);
for ($i = 0; $i < 7; $i++) {
    pawn_in(2, 2, (int)$db->value('SELECT `inv_id` FROM `inventory` WHERE `inv_userid` = 2 AND `inv_itemid` = ?', [$item]));
}
check((int)$db->value('SELECT COUNT(*) FROM `v4_pawns`') === MCC_PAWN_MOST && $has($item) === 10 - MCC_PAWN_MOST, 'five things at once and no more');
$db->exec('UPDATE `v4_pawns` SET `due` = ?', [time() - 1]);
$id = (int)$db->value('SELECT MIN(`id`) FROM `v4_pawns`');
$before = $me('money');
pawn_out(2, $id);
check($me('money') === $before, 'late is late');
$price = (int)$db->value('SELECT `price` FROM `v4_pawns` WHERE `id` = ?', [$id]);
$db->exec('UPDATE `users` SET `money` = ? WHERE `userid` = 3', [$price]);
pawn_buy(3, $id);
pawn_buy(3, $id);
check($has($item, 3) === 2 && (int)$db->value('SELECT `money` FROM `users` WHERE `userid` = 3') === 0 && $price > (int)ceil((int)$row['itmsellprice'] * MCC_MARKET_SELL[1]), 'then anybody can have it out of the window', $price);
$db->exec('DELETE FROM `v4_tip`');
check(pawn_clear(4) === 0, 'the window is given its time');
$db->exec('UPDATE `v4_pawns` SET `due` = ?', [time() - MCC_PAWN_WINDOW_DAYS * 86400 - 1]);
check(pawn_clear(4) === MCC_PAWN_MOST - 1 && pawn_clear(4) === 0 && (int)$db->value('SELECT COUNT(*) FROM `v4_tip` WHERE `city` = 4') === MCC_PAWN_MOST - 1, 'and what nobody wants ends on the Tip');
$db->exec('DELETE FROM `v4_tip`');
$db->exec('UPDATE `items` SET `itmsellprice` = 0, `itmbuyprice` = 0 WHERE `itmid` = ?', [$item]);
$db->exec('DELETE FROM `inventory` WHERE `inv_userid` = 2');
item_add(2, $item, 2);
item_sell(2, (int)$db->value('SELECT `inv_id` FROM `inventory` WHERE `inv_userid` = 2'), 2);
check($has($item) === 0 && (int)$db->value('SELECT COUNT(*) FROM `v4_tip` WHERE `item` = ? AND `city` = 2', [$item]) === 2, 'what a shop gives nothing for goes on the Tip');
echo "tip done\n";
exit($bad ? 1 : 0);
