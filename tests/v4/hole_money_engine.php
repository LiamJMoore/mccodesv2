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
$columns = ['users.money' => 0, 'users.crystals' => 0, 'users.bankmoney' => 0, 'users.cybermoney' => -1, 'gangs.gangMONEY' => 0, 'gangs.gangCRYSTALS' => 0, 'v4_gang_book.crystals' => 0, 'cashxferlogs.cxAMOUNT' => 0, 'bankxferlogs.cxAMOUNT' => 0,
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
