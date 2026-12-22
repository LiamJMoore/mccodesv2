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
$set['store_paypal'] = '1';
$set['store_first_bonus'] = '0';
$asked = 0;
$answer = 'VERIFIED';
$GLOBALS['mcc_paypal_http'] = function (string $ask) use (&$asked, &$answer): string {
    $asked++;
    return $answer;
};
$order = fn (int $good, string $way = 'paypal'): array => store_order(2, $good, ['currency' => 'gbp', 'provider' => $way, 'agreed' => true]);
$o = ($argv[1] ?? '') === 'pay' ? $db->row('SELECT * FROM `v4_orders` WHERE `id` = ?', [(int)$argv[2]]) : null;
$message = fn (array $o): array => ['payment_status' => 'Completed', 'txn_id' => 'TXN1', 'receiver_email' => 'owner@game.test', 'mc_currency' => strtoupper($o['currency']), 'mc_gross' => number_format((int)$o['pence'] / 100, 2, '.', ''), 'custom' => $o['ref']];
$send = function (array $change = [], ?array $for = null) use (&$o, $message): string {
    return paypal_handle(http_build_query(array_merge($message($for ?? $o), $change)));
};

if (($argv[1] ?? '') === 'pay') {          // one of several copies of this script delivering the same message at once
    echo $send(['txn_id' => 'ATONCE']);
    exit;
}
foreach (['v4_paypal', 'v4_orders', 'v4_order_log', 'v4_first_buys', 'v3_perks'] as $t) {
    $db->run("DELETE FROM `{$t}`");
}
$db->run('DELETE FROM `dps_accepted`');
$db->run('DELETE FROM `willps_accepted`');
$me = fn (): array => $db->row('SELECT `money`, `crystals`, `donatordays` FROM `users` WHERE `userid` = 2');
$db->run('UPDATE `users` SET `money` = 0, `crystals` = 0, `donatordays` = 0 WHERE `userid` = 2');
$nothing = $me();
$o = $order(11);
$pack = store_contents($o['contents']);
$_CONFIG['stripe_secret'] = $_CONFIG['stripe_webhook_secret'] = 'x';
foreach ([
    'a payment that is still pending' => [['payment_status' => 'Pending'], 'not completed'],
    'a refund of something never paid' => [['payment_status' => 'Refunded'], 'no such order'],
    'a payment to another account' => [['receiver_email' => 'thief@game.test'], 'paid to somebody else'],
    'a payment in another currency' => [['mc_currency' => 'JPY'], 'wrong currency'],
    'a payment of one cent' => [['mc_gross' => '0.01'], 'wrong amount'],
    'a payment for another game, or for nothing ordered here' => [['custom' => str_repeat('a', 24)], 'no such order'],
    'a payment for an order that Stripe is to be paid for' => [['custom' => $order(1, 'stripe')['ref']], 'no such order'],
    'an old message with a pack and a player in it' => [['custom' => '', 'item_name' => 'game.test|DP|1|2'], 'no such order'],
    'a message with no transaction' => [['txn_id' => ''], 'no transaction id'],
] as $what => [$change, $said]) {
    $got = $send($change);
    check($got === $said && $me() === $nothing, "paypal: {$what} credits nothing", $got);
}
check($asked === 0, 'paypal: none of those made the game call PayPal', $asked);
check(paypal_handle(http_build_query($message($o)) . '&mc_gross=0.01') === 'malformed', 'paypal: a message naming a field twice is turned away');
$mail = $set['paypal'];
$set['paypal'] = '';
check($send(['receiver_email' => '']) === 'paid to somebody else' && $me() === $nothing, 'paypal: with no account set, an empty receiver does not match it');
$set['paypal'] = $mail;
$answer = 'INVALID';
check($send() === 'not from PayPal' && $me() === $nothing, 'paypal: a message PayPal does not know credits nothing');
$answer = 'gateway error';
check($send() === 'retry' && $me() === $nothing, 'paypal: when PayPal gives no answer, nothing is credited and the message may come again');
$answer = 'VERIFIED';
check($send() === 'credited' && $me() === ['money' => 0, 'crystals' => $pack['crystals'], 'donatordays' => $pack['days']], 'paypal: a good payment credits the pack', $me());
check($send() === 'already credited' && $me()['crystals'] === $pack['crystals'], 'paypal: the same transaction again credits nothing');
check($send([], $order(1)) === 'already credited' && $me()['crystals'] === $pack['crystals'], 'paypal: a transaction used for one order cannot be used again for another');
$db->run("INSERT INTO `dps_accepted` VALUES (NULL, 2, 2, 'standard', 1, 'OLDTXN')");
check($send(['txn_id' => 'OLDTXN'], $order(1)) === 'already credited', 'paypal: a transaction credited before the upgrade is not credited again');
echo 'order ' . $order(1)['id'] . "\n";
exit($bad ? 1 : 0);
