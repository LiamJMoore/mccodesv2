<?php
/** What PayPal's messages may and may not do. PayPal itself is replaced by a stand-in; nothing here leaves the machine. Run by tests/v4/eng3.py. */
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

$set['paypal'] = 'owner@game.test';
$set['willp_item'] = 1;
$asked = 0;
$answer = 'VERIFIED';
$GLOBALS['mcc_paypal_http'] = function (string $ask) use (&$asked, &$answer): string {
    $asked++;
    return $answer;
};
$pack = MCC_PAYPAL_PACKS['DP'][1];
$good = ['payment_status' => 'Completed', 'txn_id' => 'TXN1', 'receiver_email' => 'owner@game.test', 'mc_currency' => MCC_PAYPAL_CURRENCY, 'mc_gross' => $pack['price'], 'item_name' => 'game.test|DP|1|2'];
$send = fn (array $change = [], string $kind = 'DP'): string => paypal_handle($kind, http_build_query(array_merge($good, $change)), 'game.test');

if (($argv[1] ?? '') === 'pay') {          // one of several copies of this script delivering the same message at once
    echo $send(['txn_id' => 'ATONCE']);
    exit;
}
$db->run('DELETE FROM `v4_paypal`');
$db->run('DELETE FROM `dps_accepted`');
$db->run('DELETE FROM `willps_accepted`');
$me = fn (): array => $db->row('SELECT `money`, `crystals`, `donatordays` FROM `users` WHERE `userid` = 2');
$db->run('UPDATE `users` SET `money` = 0, `crystals` = 0, `donatordays` = 0 WHERE `userid` = 2');
$nothing = $me();
foreach ([
    'a payment that is still pending' => [['payment_status' => 'Pending'], 'not completed'],
    'a refund' => [['payment_status' => 'Refunded'], 'not completed'],
    'a payment to another account' => [['receiver_email' => 'thief@game.test'], 'paid to somebody else'],
    'a payment in another currency' => [['mc_currency' => 'JPY'], 'wrong currency'],
    'a payment of one cent' => [['mc_gross' => '0.01'], 'wrong amount'],
    'a payment for another game' => [['item_name' => 'other.test|DP|1|2'], 'not ours'],
    'a pack that is not sold' => [['item_name' => 'game.test|DP|99|2'], 'no such pack'],
    'a payment for nobody' => [['item_name' => 'game.test|DP|1|999999'], 'no such player'],
    'a message with no transaction' => [['txn_id' => ''], 'no transaction id'],
] as $what => [$change, $said]) {
    $got = $send($change);
    check($got === $said && $me() === $nothing, "paypal: {$what} credits nothing", $got);
}
check($asked === 0, 'paypal: none of those made the game call PayPal', $asked);
check(paypal_handle('DP', http_build_query($good) . '&mc_gross=0.01', 'game.test') === 'malformed', 'paypal: a message naming a field twice is turned away');
$mail = $set['paypal'];
$set['paypal'] = '';
check($send(['receiver_email' => '']) === 'paid to somebody else' && $me() === $nothing, 'paypal: with no account set, an empty receiver does not match it');
$set['paypal'] = $mail;
$answer = 'INVALID';
check($send() === 'not from PayPal' && $me() === $nothing, 'paypal: a message PayPal does not know credits nothing');
$answer = 'gateway error';
check($send() === 'retry' && $me() === $nothing, 'paypal: when PayPal gives no answer, nothing is credited and the message may come again');
$answer = 'VERIFIED';
check($send() === 'credited' && $me() === ['money' => $pack['money'], 'crystals' => $pack['crystals'], 'donatordays' => $pack['days']], 'paypal: a good payment credits the pack', $me());
check($send() === 'already credited' && $me()['crystals'] === $pack['crystals'], 'paypal: the same transaction again credits nothing');
check($send(['item_name' => 'game.test|WP|1|2', 'mc_gross' => MCC_PAYPAL_PACKS['WP'][1]['price']], 'WP') === 'already credited', 'paypal: a transaction used for a pack cannot be used again for potions');
$db->run("INSERT INTO `dps_accepted` VALUES (NULL, 2, 2, 'standard', 1, 'OLDTXN')");
check($send(['txn_id' => 'OLDTXN']) === 'already credited', 'paypal: a transaction credited before the upgrade is not credited again');
exit($bad ? 1 : 0);
