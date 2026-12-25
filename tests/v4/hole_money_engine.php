<?php
/**
 * Sums that are bigger than the old columns, with the game's own functions. Run by tests/v4/hole_money.py, which also uses it for two other things:
 *   hold             a connection of its own that does the statements it is sent, one a line, and says "ok" after each;
 *   call NAME JSON   one function of the game in a process of its own, with these arguments. It prints what came back.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
chdir(dirname(__DIR__, 2));
require 'lib/basic_error_handler.php';
const MONO_ON = 1;
foreach (['version', 'helpers', 'Ui', 'Art', 'Play', 'Bonus', 'Wire', 'Economy', 'Items', 'Formula', 'Combat', 'Schema', 'Progress', 'StaffUi'] as $f) {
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

if (($argv[1] ?? '') === 'hold') {
    while (($line = fgets(STDIN)) !== false) {
        $db->query(trim($line));
        echo "ok\n";
        flush();
    }
    exit;
}
if (($argv[1] ?? '') === 'call') {
    if ($argv[2] === 'estate_buy') {                                          // the agent's page has it to itself
        $page = file_get_contents('estate.php');
        eval(substr($page, $from = strpos($page, 'const MCC_SHED_WILL'), strpos($page, '$guest = marriage_is_guest') - $from));
    }
    echo json_encode($argv[2](...json_decode($argv[3], true)), JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

$bad = 0;
function check(bool $ok, string $what, mixed $detail = ''): void
{
    global $bad;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok ? '' : "\n      " . json_encode($detail)) . "\n";
    $bad += $ok ? 0 : 1;
}
const FULL = 2147482647;                                                     // a thousand under what the columns held once
$has = fn (int $u, string $w = 'money'): int => (int)$db->value("SELECT `{$w}` FROM `users` WHERE `userid` = ?", [$u]);
$give = function (int $u, int $money, int $bank = 0) use ($db): void {
    $db->exec('UPDATE `users` SET `money` = ?, `bankmoney` = ?, `cybermoney` = 0, `crystals` = ? WHERE `userid` = ?', [$money, $bank, $money, $u]);
};

// ---- the columns
$columns = ['users.money' => 0, 'users.crystals' => 0, 'users.bankmoney' => 0, 'users.cybermoney' => -1, 'gangs.gangMONEY' => 0, 'gangs.gangCRYSTALS' => 0, 'v4_gang_book.crystals' => 0, 'crystalmarket.cmQTY' => 0, 'cashxferlogs.cxAMOUNT' => 0, 'bankxferlogs.cxAMOUNT' => 0,
    'crystalxferlogs.cxAMOUNT' => 0, 'itembuylogs.ibTOTALPRICE' => 0, 'itemselllogs.isTOTALPRICE' => 0, 'imbuylogs.imbPRICE' => 0, 'attacklogs.stole' => 0];
$look = function () use ($db, $columns): array {
    $out = [];
    foreach ($columns as $name => $default) {
        $c = $db->row('SELECT `DATA_TYPE` AS `t`, `IS_NULLABLE` AS `n`, `COLUMN_DEFAULT` AS `d` FROM `information_schema`.`COLUMNS` WHERE `TABLE_SCHEMA` = DATABASE() AND CONCAT(`TABLE_NAME`, \'.\', `COLUMN_NAME`) = ?', [$name]);
        if ($c === null || strtolower($c['t']) !== 'bigint' || $c['n'] !== 'NO' || (string)$c['d'] !== (string)$default) {
            $out[$name] = $c;
        }
    }
    return $out;
};
check($look() === [], 'every balance and every line that writes one down has room for it, and the default it always had', $look());
$give(2, 10 ** 12, 5 * 10 ** 11);
$wide = $look() === [];
foreach ($wide ? schema_steps()[448] : [] as $statement) {
    $db->change_table($statement);
}
check($wide && $look() === [] && $has(2) === 10 ** 12 && $has(2, 'bankmoney') === 5 * 10 ** 11, 'the step can be run again, and nothing is lost by it', [$has(2)]);
check(($db->typed_row('SELECT `money`, `cybermoney` FROM `users` WHERE `userid` = 2')) === ['money' => 10 ** 12, 'cybermoney' => 0], 'a page still reads them as whole numbers');

// ---- money that moves
foreach (['money', 'crystals', 'bankmoney', 'cybermoney'] as $w) {
    $db->exec("UPDATE `users` SET `{$w}` = 2000000 WHERE `userid` = 2");
    $db->exec("UPDATE `users` SET `{$w}` = ? WHERE `userid` = 3", [FULL]);
    check(wallet_send(2, 3, $w, 1000000) && $has(2, $w) === 1000000 && $has(3, $w) === FULL + 1000000, "what is sent arrives whole: {$w}", [$has(2, $w), $has(3, $w)]);
}
$give(2, 1000000, FULL);
check(wallet_move(2, 'money', 'bankmoney', 1000000) && $has(2) === 0 && $has(2, 'bankmoney') === FULL + 1000000, 'and so does what is put away', $has(2, 'bankmoney'));

$couple = function (int $joint) use ($db): void {
    $db->exec('DELETE FROM `v3_spouses`');
    $db->exec('DELETE FROM `v3_joint`');
    $db->exec('INSERT INTO `v3_spouses` (`userid`, `spouse`, `since`) VALUES (2, 3, 1), (3, 2, 1)');
    $db->exec('INSERT INTO `v3_joint` (`a`, `b`, `balance`) VALUES (2, 3, ?)', [$joint]);
};
$couple(5000000000);
$give(2, 100000);
check(marriage_withdraw(2, 3000000000) && $has(2) === 3000100000 && marriage_joint(2, 3) === 2000000000, 'a joint account pays out all that was asked for', [$has(2), marriage_joint(2, 3)]);
$couple(5000000001);
$give(2, MCC_DIVORCE_PRICE);
$give(3, 0);
check(marriage_divorce(2) === null && $has(2) === 2500000001 && $has(3) === 2500000000, 'and is halved, not cut, when it ends', [$has(2), $has(3)]);

$db->exec('DELETE FROM `v3_auctions`');
$item = (int)$db->value('SELECT MIN(`itmid`) FROM `items`');
$lot = $db->insert('v3_auctions', ['seller' => 4, 'item' => $item, 'qty' => 1, 'start_bid' => 1000000, 'ends' => time() + 3600, 'status' => 'open', 'created' => time()]);
$give(2, FULL + 1000000);
$give(3, 1100000);
$give(4, FULL);
check(auction_bid(2, $lot, 1000000) === null && $has(2) === FULL, 'a bid is held');
$give(2, FULL + 500);
check(auction_bid(3, $lot, 1100000) === null && $has(2) === FULL + 1000500, 'and comes back whole when it is beaten', $has(2));
$db->exec('UPDATE `v3_auctions` SET `ends` = 1 WHERE `id` = ?', [$lot]);
auction_settle();
$cut = (int)ceil(1100000 * auction_cut_permille(4) / 1000);
check($has(4) === FULL + 1100000 - $cut, 'the seller gets all of the hammer price but the house\'s part', $has(4) - FULL);

$give(2, FULL);
$db->exec('DELETE FROM `v3_investments`');
$db->exec('INSERT INTO `v3_investments` (`userid`, `amount`, `rate`, `started`, `matures`) VALUES (2, 100000, 30, 1, 2)');
$paid = invest_close(2);
check($has(2) === FULL + 103000 && $paid['paid'] === 103000, 'an investment is paid out whole', [$paid, $has(2) - FULL]);

// a gang that closes shares out what it had, however full a pocket is
$db->exec("DELETE FROM `gangs` WHERE `gangNAME` = 'The Ledger'");
$gang = $db->insert('gangs', ['gangNAME' => 'The Ledger', 'gangDESC' => '', 'gangPREF' => 'TL', 'gangSUFF' => '', 'gangMONEY' => 3000001, 'gangCRYSTALS' => 11, 'gangPRESIDENT' => 2, 'gangVICEPRES' => 2, 'gangCAPACITY' => 5]);
$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` IN (2, 3)', [$gang]);
$give(2, FULL + 2000);
$give(3, 10);
$db->transaction(fn () => gang_close($db->row('SELECT * FROM `gangs` WHERE `gangID` = ? FOR UPDATE', [$gang])));
check($has(2) === FULL + 2000 + 1500001 && $has(3) === 10 + 1500000 && $has(2, 'crystals') === FULL + 2006, 'a gang that closes shares out all it had', [$has(2) - FULL, $has(3)]);

// ---- whoever has more than the old columns held takes part in everything, and gets what is theirs
const RICH = 5000000000;
$one = fn (string $q, array $v = []): int => (int)$db->value($q, $v, 0);
$give(2, RICH);
$db->exec('DELETE FROM `crystalmarket`');
crystals_list(2, 3000000000, 5);
crystals_list(2, 1500000000, 5);
$up = $one('SELECT `cmQTY` FROM `crystalmarket` WHERE `cmADDER` = 2');
$left = $has(2, 'crystals');
crystals_unlist(2, $one('SELECT `cmID` FROM `crystalmarket` WHERE `cmADDER` = 2'));
check($up === 4500000000 && $left === 500000000 && $has(2, 'crystals') === RICH, 'gold on the market is all there, and all of it can be taken back', [$up, $left, $has(2, 'crystals')]);
$ir = $db->row('SELECT * FROM `users` WHERE `userid` = 3');
$db->insert('crystalmarket', ['cmQTY' => $wide ? RICH : 1, 'cmADDER' => 2, 'cmPRICE' => MCC_PRICE_MOST]);
try {
    $said = crystals_buy(3, $one('SELECT `cmID` FROM `crystalmarket`'), RICH);
} catch (Throwable $e) {
    $said = $e->getMessage();
}
check(str_contains($said, 'No deal') && $has(2, 'crystals') === RICH, 'and more of it than anybody could pay for is refused in words', $said);
$db->exec('DELETE FROM `crystalmarket`');

foreach (['v4_gang_orders', 'v4_gang_order_in', 'v4_gang_ops', 'v4_op_crew', 'gangevents', 'v4_gang_ranks', 'v4_gang_posts'] as $t) {
    $db->exec("DELETE FROM `{$t}`");
}
$db->exec("DELETE FROM `gangs` WHERE `gangNAME` = 'The Ledger'");
$gang = $db->insert('gangs', ['gangNAME' => 'The Ledger', 'gangDESC' => '', 'gangPREF' => 'TL', 'gangSUFF' => '', 'gangMONEY' => 3000000000, 'gangCRYSTALS' => 3000000000, 'gangPRESIDENT' => 2, 'gangVICEPRES' => 2, 'gangCAPACITY' => 5]);
$db->exec('UPDATE `users` SET `gang` = ?, `level` = 20 WHERE `userid` IN (2, 3)', [$gang]);
$vault = fn (): int => $one('SELECT `gangMONEY` FROM `gangs` WHERE `gangID` = ?', [$gang]);
$both = function () use ($give): void {
    $give(2, RICH);
    $give(3, 1000000);
};
$order = function (int $until) use ($db, $gang): int {
    $id = $db->insert('v4_gang_orders', ['gang' => $gang, 'by' => 2, 'stat' => 'crimes', 'target' => 5, 'money' => 250000, 'places' => 2, 'made' => 1, 'until' => $until]);
    foreach ([2, 3] as $u) {
        $db->insert('v4_gang_order_in', ['order' => $id, 'gang' => $gang, 'userid' => $u]);
        $db->run("REPLACE INTO `v3_progress` (`userid`, `stat`, `amount`) VALUES (?, 'crimes', 9)", [$u]);
    }
    return $id;
};
$both();
$was = $vault();
order_due($gang, $order(1));
check($has(2) === RICH + 250000 && $has(3) === 1250000 && $vault() === $was, 'an order that is over pays everybody who carried it out', [$has(2) - RICH, $has(3), $vault() - $was]);
$both();
$id = $order(2000000000);
orders_left($gang, 2);
$r = order_done($gang, 3, $id);
check($has(2) === RICH + 250000 && $r['ok'] && $has(3) === 1250000, 'so does leaving the gang, and saying that it is done', [$has(2) - RICH, $r]);
$both();
$id = $order(2000000000);
$r = order_done($gang, 2, $id);
check($r['ok'] && $has(2) === RICH + 250000, 'whatever is in the pocket of whoever says so', $r);

$plan = syn_plan((string)array_key_first(MCC_SYN_PLANS));
$both();
$id = $db->insert('v4_gang_ops', ['gang' => $gang, 'plan' => $plan['key'], 'name' => $plan['name'], 'state' => 'night', 'cut' => 40, 'by' => 2, 'made' => 1, 'at' => 1, 'trouble' => 1, 'log' => '[]']);
foreach ([2, 3] as $seat => $u) {
    $db->insert('v4_op_crew', ['op' => $id, 'seat' => $seat, 'userid' => $u, 'since' => 1, 'turns' => 1]);
}
$op = $db->row('SELECT * FROM `v4_gang_ops` WHERE `id` = ?', [$id]);
$end = $db->transaction(fn () => syn_finish($db->row('SELECT * FROM `gangs` WHERE `gangID` = ?', [$gang]), $op, $plan, syn_crew($op, $plan)));
check($end === 'rough' && $has(3) > 1000000 && $has(2) - RICH === $has(3) - 1000000, 'the crew of an operation have the same share, rich or not', [$end, $has(2) - RICH, $has(3) - 1000000]);
$was = $vault();
$did = $db->transaction(fn () => table_fx($gang, 'v+10', ['day' => 100000], ['books_mood' => 0]));
check($did['money'] > 0 && $vault() === $was + $did['money'], 'and a full vault still earns', $did);

$both();
$was = $vault();
$r = [gang_pay($gang, 2, 2, 1000, 7), gang_pay_all($gang, 2, 1000), gang_donate($gang, 2, 5000, 9)];
check(array_column($r, 'ok') === [true, true, true] && $has(2) === RICH + 1000 + 1000 - 5000 && $has(3) === 1001000 && $has(2, 'crystals') === RICH + 7 - 9 && $vault() === $was - 3000 + 5000, 'the vault pays them, and takes from them', $r);
$r = [gang_donate($gang, 2, 3000000000, 0), gang_pay($gang, 2, 3, 2500000000, 0)];
check(array_column($r, 'ok') === [false, false] && $has(2) === RICH - 3000 && $has(3) === 1001000, 'but no more at one time than ever', $r);

$db->exec('DELETE FROM `v3_stock_holdings`');
$db->exec('UPDATE `v3_stocks` SET `price` = 1000');
$stock = $one('SELECT MIN(`id`) FROM `v3_stocks`');
$db->insert('v3_stock_holdings', ['userid' => 2, 'stock' => $stock, 'shares' => 3000010, 'cost' => 3000010, 'due' => 5000]);
$both();
$r = stock_sell(2, $stock, 10);
check(is_array($r) && $has(2) === RICH + 10000 - stock_fee(10000), 'shares are sold', $r);
$give(2, RICH);
$r = stock_sell(2, $stock, 3000000);
check(is_array($r) && $has(2) === RICH + 3000000000 - stock_fee(3000000000), 'three thousand million of them too, for all they are worth', $r);
$give(2, RICH);
check(shares_collect(2) === 5000 && $has(2) === RICH + 5000 && $one('SELECT SUM(`due`) FROM `v3_stock_holdings`') === 0, 'and dividends are paid', $has(2) - RICH);

$db->exec('DELETE FROM `v4_deal_lines`');
$db->exec('DELETE FROM `v4_deals`');
$both();
$gold = $set['sendcrys_on'] ?? null;
$set['sendcrys_on'] = 1;
$deal = (int)deal_open(2, (string)$db->value('SELECT `username` FROM `users` WHERE `userid` = 3'));
$r = [deal_put(2, $deal, 2, 'crystals', 0, 3), deal_put(3, $deal, 3, 'money', 0, 500), deal_put(2, $deal, 2, 'money', 0, 2147483648)];
$ver = $one('SELECT `ver` FROM `v4_deals`');
$r = [...$r, deal_yes(2, $deal, $ver), deal_yes(3, $deal, $ver), $db->value('SELECT `state` FROM `v4_deals`')];
check($r === [null, null, 'That is more than changes hands at one table.', null, null, 'done'] && $has(2) === RICH + 500 && $has(3, 'crystals') === 1000003, 'a deal goes through, up to the most there is for one', $r);
$set['sendcrys_on'] = $gold;

$db->exec('DELETE FROM `v4_wants`');
$want = fn (int $who, int $ends): int => $db->insert('v4_wants', ['userid' => $who, 'item' => $item, 'price' => 700, 'asked' => 3, 'left_n' => 3, 'made' => 1, 'ends' => $ends]);
$both();
$want(2, 5);
$n = want_settle();
check($n === 1 && $has(2) === RICH + 2100 && $db->value('SELECT `state` FROM `v4_wants`') === 'ended', 'a buying order that is over gives back what it held', [$n, $has(2) - RICH]);
$give(2, RICH);
want_off(2, $want(2, 2000000000));
check($has(2) === RICH + 2100, 'and one that is called off', $has(2) - RICH);
$give(2, RICH);
$want(2, 2000000000);
$n = want_drop(2);
check($n === 1 && $has(2) === RICH + 2100, 'and one that is taken down', [$n, $has(2) - RICH]);
$give(2, RICH);
item_add(2, $item, 1);
$db->exec("UPDATE `users` SET `lastip` = CONCAT('10.9.', `userid`, '.1'), `lastip_login` = CONCAT('10.9.', `userid`, '.1'), `lastip_signup` = CONCAT('10.9.', `userid`, '.1'), `jail` = 0 WHERE `userid` IN (2, 3)");
$said = want_fill(2, $want(3, 2000000000), 1);
check($has(2) === RICH + 700, 'and somebody rich can sell into one', strip_tags($said));
$give(2, RICH);
$db->exec('DELETE FROM `v4_wants`');
$r = [];
foreach (['money', 'crystals'] as $w) {
    $r[] = staff_carry_gift($w, 2, 'x', 1000, 'a check');
}
check($r === [null, null] && $has(2) === RICH + 1000 && $has(2, 'crystals') === RICH + 1000, 'staff can give them something', $r);

// ---- every door that takes a sum somebody typed: the whole of it arrives, or it is refused. This connection does not cut a number down, it stops
$db->exec("SET SESSION sql_mode = CONCAT(@@SESSION.sql_mode, ',STRICT_TRANS_TABLES')");
$GLOBALS['mcc_db_throw'] = true;
const MUCH = 4500000000;                                                     // more than a column of either kind of INT holds
$couple(0);
$db->exec('UPDATE `users` SET `level` = 95, `jail` = 0 WHERE `userid` IN (2, 3)');
$row = fn (): int => $one('SELECT MAX(`inv_id`) FROM `inventory` WHERE `inv_userid` = 2 AND `inv_itemid` = ?', [$item]);
$ir = $db->row('SELECT * FROM `users` WHERE `userid` = 2');
$held = fn (string $q): callable => fn (): int => $one($q);
$doors = [                                                                    // what is done, and where the sum should be afterwards; null for one that has to refuse
    'gold market' => [fn () => crystals_list(2, MUCH, 5), $held('SELECT SUM(`cmQTY`) FROM `crystalmarket`')],
    'item market' => [fn () => market_list(2, $row(), 1, MUCH, 'money'), null],
    'market stall' => [fn () => stall_add(2, $row(), 1, MUCH), null],
    'auction' => [fn () => auction_list(2, $row(), 1, MUCH, MCC_AUCTION_HOURS[0]), null],
    'bid' => [fn () => auction_bid(2, $db->insert('v3_auctions', ['seller' => 4, 'item' => $item, 'qty' => 1, 'start_bid' => 5, 'ends' => time() + 3600, 'status' => 'open', 'created' => time()]), MUCH), $held('SELECT MAX(`bid`) FROM `v3_auctions`')],
    'buying order' => [fn () => want_place(2, $item, 1, MUCH, 3), null],
    'bounty' => [fn () => bounty_place(2, 5, MUCH), null],
    'joint account' => [fn () => marriage_deposit(2, MUCH), $held('SELECT `balance` FROM `v3_joint`')],
    'investment' => [fn () => invest_open(2, MUCH, 30, 95), null],
    'loan' => [fn () => loan_take(2, MUCH, 95), null],
    'city fund' => [fn () => hall_give(2, 1, MUCH), $held('SELECT MAX(`amount`) FROM `v4_hall_gifts`')],
    'gang vault' => [fn () => gang_donate($gang, 2, MUCH, MUCH), null],
    'limit of a rank' => [fn () => gang_set_rank($gang, 2, 0, 'Purser', ['vault'], MUCH, MUCH), null],
    'reward of an order' => [fn () => order_set($gang, 2, 0, 'crimes', 5, MUCH, 1, MCC_ORDER_DAYS[0], 0), null],
    'terms for loans' => [fn () => lending_set($gang, 2, ['open' => 1, 'each' => MUCH, 'total' => MUCH, 'days' => 7, 'rate' => 5, 'late' => 5, 'wait' => 0]), null],
    'price in a share order' => [fn () => shares_order(2, $stock, 'buy', 5, MUCH, 'money', 95), null],
    'stake at Crosstown' => [fn () => crosstown_offer($ir, 3, MUCH), null],
    'stake at dice' => [fn () => backroom_duel_offer(2, 95, MUCH, 3), null],
    'side of a deal' => [fn () => deal_put(2, (int)deal_open(2, (string)$db->value('SELECT `username` FROM `users` WHERE `userid` = 3')), 2, 'money', 0, MUCH), null],
    'a line of the ledger' => [fn () => wallet_send(2, 3, 'money', MUCH), $held('SELECT MAX(`delta`) FROM `v3_ledger`')],
];
$bad_doors = [];
foreach (['v3_auctions', 'v4_hall_gifts', 'v3_ledger', 'crystalmarket'] as $t) {
    $db->exec("DELETE FROM `{$t}`");
}
foreach ($doors as $name => [$do, $where]) {
    $db->exec('DELETE FROM `inventory` WHERE `inv_userid` = 2');
    item_add(2, $item, 2);
    $give(2, RICH);
    try {
        $said = $do();
    } catch (Throwable $e) {
        $said = $e->getMessage();
    }
    $paid = max(RICH - $has(2), RICH - $has(2, 'crystals'));
    if ($paid !== ($where === null ? 0 : MUCH) || ($where !== null && $where() !== MUCH) || str_contains(json_encode($said, JSON_INVALID_UTF8_SUBSTITUTE), 'Out of range')) {
        $bad_doors[$name] = [$said, $paid, $where === null ? null : $where()];
    }
}
check($bad_doors === [], 'nowhere is a big sum cut to what a column holds', $bad_doors);
$GLOBALS['mcc_db_throw'] = false;
foreach (['v3_auctions', 'v3_spouses', 'v3_joint', 'v4_deals', 'v4_deal_lines', 'crystalmarket', 'v4_gang_orders', 'v4_gang_order_in', 'v4_gang_ops', 'v4_op_crew', 'v3_stock_holdings'] as $t) {
    $db->exec("DELETE FROM `{$t}`");
}
$db->exec('DELETE FROM `gangs` WHERE `gangID` = ?', [$gang]);
$db->exec('UPDATE `users` SET `gang` = 0 WHERE `gang` = ?', [$gang]);

// ---- staff change the houses after the page has read what there are: what is paid is what a house costs when it is paid for
foreach (['v4_deeds', 'v4_mortgages', 'v3_spouses', 'v4_families'] as $t) {
    $db->exec("DELETE FROM `{$t}`");
}
$db->exec('UPDATE `users` SET `maxwill` = 100, `money` = 0, `bankmoney` = 0 WHERE `userid` = 2');
$now = time();
$deed = fn (int $will): int => $db->insert('v4_deeds', ['owner' => 2, 'will' => $will, 'at' => 1]);
$owe = fn (int $on): int => $db->insert('v4_mortgages', ['userid' => 2, 'deed' => $on, 'borrowed' => 800000, 'owed' => 400000, 'since' => $now, 'due' => $now, 'missed' => 2, 'at' => 1]);
$state = fn (): array => array_column($db->all('SELECT `state` FROM `v4_mortgages` ORDER BY `id`'), 'state');
$sold = $deed(1000);
$taken = $deed(1000);
$let = $deed(1000);
$owe($taken);
$cost = deed_houses()[1000]['price'];
$db->exec('UPDATE `houses` SET `hWILL` = 1100, `hPRICE` = `hPRICE` * 10 WHERE `hWILL` = 1000');
$db->exec('UPDATE `v4_deeds` SET `will` = 1100');
$got = 0;
$why = deed_sell(2, $sold, $got);
check($why === null && $has(2) === 10 * $cost && $got === $has(2), 'a house that has moved up is sold for what it costs there', [$why, $has(2), $got]);
$db->exec('UPDATE `users` SET `money` = 0 WHERE `userid` = 2');
mortgages_tick($now);
check($state() === ['taken'] && $has(2) === intdiv(10 * $cost * MCC_MORTGAGE_SALE, 100) - 400000, 'and so is one the bank sells: its owner has the rest of it', [$state(), $has(2)]);
check(deed_list(2, $let, deed_rents(10 * $cost)[1], 7) === null, 'and the board goes by it too');
$db->exec('DELETE FROM `v4_mortgages`');
$db->exec('UPDATE `houses` SET `hWILL` = 1000, `hPRICE` = ? WHERE `hWILL` = 1100', [$cost]);
$db->exec('UPDATE `users` SET `money` = 0 WHERE `userid` = 2');
$owe($let);
$why = deed_sell(2, $deed(1100));
mortgages_tick($now);
check(is_string($why) && $state() === ['on'] && $has(2) === 0 && deed_count(2) === 2, 'one that nobody can put a price on is neither sold for nothing nor taken for nothing', [$why, $state(), $has(2), deed_count(2)]);
foreach (['v4_deeds', 'v4_mortgages'] as $t) {
    $db->exec("DELETE FROM `{$t}`");
}

// ---- a claim to a legend that nobody is left to answer
foreach (['v4_arms_claims', 'v4_arms_trails'] as $t) {
    $db->exec("DELETE FROM `{$t}`");
}
$db->exec("UPDATE `v4_arms_legends` SET `holder` = IF(`legend` = 'word', 5, 0), `safe` = 0, `hand` = ''");
$db->exec("INSERT INTO `v4_arms_trails` (`userid`, `legend`, `state`) VALUES (2, 'word', 'ready')");
$db->exec('UPDATE `users` SET `level` = 10 WHERE `userid` = 2');
$give(2, 10000000);
$why = legend_claim(2, 'word', 'shags');
$stake = 10000000 - $has(2);
$db->exec('UPDATE `users` SET `level` = 60 WHERE `userid` = 2');
$db->exec("UPDATE `v4_arms_legends` SET `holder` = 0 WHERE `legend` = 'word'");
$db->exec('UPDATE `v4_arms_claims` SET `due` = 1');
$state = legend_settle((int)$db->value('SELECT `id` FROM `v4_arms_claims`'));
check($why === null && $stake === legend_stake(10) && $stake < legend_stake(60) && $state === 'void' && $has(2) === 10000000, 'a claim that comes to nothing gives back what was staked, whatever they have become since', [$why, $stake, $state, $has(2)]);

$db->exec("UPDATE `users` SET `level` = 1, `gang` = 0, `money` = 100, `bankmoney` = 0, `cybermoney` = -1, `crystals` = 0 WHERE `userid` IN (2, 3, 4)");
$db->exec("UPDATE `v4_arms_legends` SET `holder` = 0, `piece` = 0");
exit($bad > 0 ? 1 : 0);
