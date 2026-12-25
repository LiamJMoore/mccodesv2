<?php
/**
 * Payments that come late, twice or in the wrong order. Stripe and PayPal are stand-ins; nothing leaves the machine. Run by
 * tests/v4/hole_store.py: "play" goes through the messages one by one, and the other words are single steps it starts side by side.
 */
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
if (($argv[1] ?? '') === 'hold') {          // take a lock, say so, and keep it until told to let go
    $db->transaction(function () use ($db, $argv): void {
        $db->all($argv[2]);
        echo "held\n";
        fgets(STDIN);
    });
    exit;
}
$set = array_column($db->all('SELECT `conf_name`, `conf_value` FROM `settings`'), 'conf_value', 'conf_name');
$set['paypal'] = 'owner@game.test';
$set['store_paypal'] = '1';
$set['store_first_bonus'] = '0';
$set['store_goal'] = '0';
$bad = 0;
function check(bool $ok, string $what, mixed $detail = ''): void
{
    global $bad;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok ? '' : "\n      " . json_encode($detail, JSON_PARTIAL_OUTPUT_ON_ERROR)) . "\n";
    $bad += $ok ? 0 : 1;
}

$GLOBALS['mcc_store_http'] = fn (string $path, array $fields, string $method = 'POST'): array => [200, ['id' => 'x']];
$GLOBALS['mcc_paypal_http'] = fn (string $ask): string => 'VERIFIED';
$row = fn (array $o): array => $db->row('SELECT * FROM `v4_orders` WHERE `id` = ?', [$o['id']]);
$pay = fn (array $o, array $change = []): string => paypal_handle(http_build_query($change + ['payment_status' => 'Completed', 'txn_id' => 'T' . $o['id'], 'receiver_email' => 'owner@game.test', 'mc_currency' => 'GBP', 'mc_gross' => number_format((int)$o['pence'] / 100, 2, '.', ''), 'custom' => $o['ref']]));
if (($argv[1] ?? '') === 'pay') {
    echo $pay($row(['id' => (int)$argv[2]]));
    exit;
}
if (($argv[1] ?? '') === 'redeem') {
    $r = code_redeem((int)$argv[2], $argv[3]);
    echo is_string($r) ? $r : 'given';
    exit;
}
if (($argv[1] ?? '') === 'undo') {
    echo store_undo((int)$argv[2], 'refunded', 'Refunded in full.');
    exit;
}

$back = fn (array $o, string $status, string $txn, array $change = []): string => $pay($o, $change + ['payment_status' => $status, 'txn_id' => $txn, 'parent_txn_id' => 'T' . $o['id'], 'mc_gross' => '-' . number_format((int)$o['pence'] / 100, 2, '.', '')]);
$gold = fn (int $id = 2): int => (int)$db->value('SELECT `crystals` FROM `users` WHERE `userid` = ?', [$id]);
$clean = function () use ($db): void {
    foreach (['v4_orders', 'v4_order_log', 'v4_subs', 'v4_tokens', 'v4_spend_limits', 'v4_first_buys', 'v4_codes', 'v4_code_uses', 'v4_store_calls', 'v3_perks', 'v3_perk_uses', 'v4_paypal', 'events'] as $t) {
        $db->run("DELETE FROM `{$t}`");
    }
    $db->run('UPDATE `users` SET `crystals` = 0, `donatordays` = 0, `money` = 0');
    $GLOBALS['mcc_perks_stale'] = [2 => true, 3 => true, 4 => true];
};
$order = fn (int $good, array $o = [], int $buyer = 2): array|string => store_order($buyer, $good, $o + ['currency' => 'gbp', 'provider' => 'paypal', 'agreed' => true]);
$dropped = function (int $good, array $o = [], int $buyer = 2) use ($order): array {
    $x = $order($good, $o, $buyer);
    store_drop($buyer, $x['ref']);
    return $x;
};
$old = fn (array $o): int => $db->exec('UPDATE `v4_orders` SET `created` = `created` - 7200 WHERE `id` = ?', [$o['id']]);
$states = fn (): array => array_count_values(array_column($db->all('SELECT IF(`state` = \'failed\' AND `paid_at` > 0, \'held\', `state`) AS `s` FROM `v4_orders`'), 's'));
$flagged = fn (array $o): bool => $row($o)['look'] !== '' && (int)$db->value("SELECT COUNT(*) FROM `events` WHERE `evUSER` = 1 AND `evTEXT` LIKE ?", ["Store:%o={$o['id']}'>%"]) > 0;

// ---- an order that was closed is still paid
$clean();
$o = $dropped(1);
check($pay($o) === 'credited' && $gold() === 50 && $row($o)['look'] === '', 'an order that was closed and then paid is handed over when nothing is in the way', $row($o));
$o = $order(1);
$old($o);
check($pay($o) === 'credited' && $gold() === 100, 'and so is one that was paid after its hour');

$clean();
code_make_off(1, 'SPRING75', 75, 1, 0);
$o = [$dropped(4, ['code' => 'SPRING75']), $dropped(4, ['code' => 'SPRING75'], 3)];
$said = [$pay($o[0]), $pay($o[1])];
check($said === ['credited', 'held'] && $states() === ['paid' => 1, 'held' => 1] && $gold(3) === 0, 'a code good for one use is on one paid order, also when both were closed before they were paid', [$said, $states(), $gold(3)]);
$x = $row($o[1]);
check($x['pay_ref'] === 'T' . $x['id'] && str_contains($x['look'], 'SPRING75') && str_contains($x['look'], 'Refund it') && $flagged($x), 'the other is kept for staff, with the payment\'s number and the reason', $x);
check((int)$db->value("SELECT COUNT(*) FROM `events` WHERE `evUSER` = 3 AND `evTEXT` LIKE ?", ['%nothing has been handed over%' . $x['ref'] . '%']) === 1, 'and whoever paid is told');
check($pay($x) === 'already credited' && $gold(3) === 0 && $pay($x, ['txn_id' => 'AGAIN']) === 'paid twice' && $gold(3) === 0 && str_contains($row($x)['look'], $x['pay_ref'] . ' and AGAIN'), 'the same message again changes nothing, and a second payment for it is flagged with both numbers', $row($x));
$db->exec("UPDATE `v4_orders` SET `state` = 'refunded' WHERE `state` = 'paid'");
check($pay($x) === 'already credited' && $states() === ['refunded' => 1, 'held' => 1], 'it is not handed over by an old message once there is room');
check($back($x, 'Refunded', 'R1') === 'refunded' && $gold(3) === 0 && $row($x)['state'] === 'refunded' && str_contains($row($x)['look'], 'AGAIN'), 'refunding the first closes it, takes nothing from anybody, and leaves the note about the second', $row($x));

$clean();
code_make_off(1, 'SPRING75', 75, 1, 0);
$o = [$dropped(4, ['code' => 'SPRING75']), $order(4, ['code' => 'SPRING75'], 3)];
$said = [$pay($o[0]), $pay($o[1])];
check($said === ['held', 'credited'] && $states() === ['held' => 1, 'paid' => 1], 'whoever has an order open now comes before one that was closed', $said);
check($back($o[0], 'Refunded', 'R1') === 'refunded' && $row($o[0])['look'] === '' && $gold() === 0 && $pay($o[0]) === 'already credited', 'and once the money has gone back, there is nothing left for staff to do', $row($o[0]));

$clean();
$o = [$dropped(30), $dropped(30)];
$said = [$pay($o[0]), $pay($o[1])];
check($said === ['credited', 'held'] && $flagged($o[1]), 'a kit sold once to each player is handed over once', $said);
$clean();
$o = [$dropped(30, ['receiver' => 4]), $dropped(30, ['receiver' => 4], 3)];
$said = [$pay($o[0]), $pay($o[1])];
check($said === ['credited', 'held'], 'also when two players each pay for it for a third', $said);

$clean();
spend_limit_set(2, 600);
$o = [$order(2)];
$old($o[0]);
$o[] = $order(2);
$old($o[1]);
$said = [$pay($o[0]), $pay($o[1])];
check($said === ['credited', 'held'] && store_spent(2) === 499 && str_contains($row($o[1])['look'], 'monthly limit'), 'a player\'s own monthly limit holds for orders that had run out', [$said, store_spent(2)]);

$clean();
spend_limit_set(2, 600);
$slow = [];
foreach ([1, 2] as $i) {
    $o = $order(2, ['provider' => 'stripe']);
    $old($o);
    $slow[] = ['type' => 'checkout.session.async_payment_succeeded', 'data' => ['object' => ['id' => 'cs_' . $i, 'payment_status' => 'paid', 'payment_intent' => 'pi_' . $i, 'amount_total' => 499, 'currency' => 'gbp', 'metadata' => ['order' => $o['ref']]]]];
}
$said = [store_handle_event($slow[0]), store_handle_event($slow[1]), store_handle_event($slow[1])];
check($said === ['credited', 'held', 'held'] && $gold() === 135 && $row($o)['pay_ref'] === 'pi_2' && $flagged($o), 'and for a slow payment by Stripe that clears days later', $said);

// ---- the refund first, the payment after
$clean();
$o = $order(1);
$said = [$back($o, 'Refunded', 'R1'), $pay($o)];
check($said === ['refunded', 'refunded'] && $gold() === 0 && $row($o)['state'] === 'refunded' && $row($o)['look'] === '', 'PayPal: a refund that is heard of before its payment means nothing is handed over', [$said, $gold(), $row($o)['look']]);
check($pay($o, ['txn_id' => 'NEW']) === 'paid twice' && $gold() === 0 && str_contains($row($o)['look'], 'NEW'), 'PayPal: and paying the same order again is not lost: staff are given its number', $row($o)['look']);
$o = $order(1);
$said = [$pay($o), $pay($o, ['txn_id' => 'SECOND']), $back($o, 'Refunded', 'R2', ['parent_txn_id' => 'SECOND'])];
check($said === ['credited', 'paid twice', 'no such order'] && $gold() === 50 && $row($o)['state'] === 'paid', 'PayPal: giving back a second payment leaves what the first one bought', $said);
$clean();
$o = $order(1);
$said = [$back($o, 'Reversed', 'V1'), $back($o, 'Canceled_Reversal', 'C1'), $pay($o)];
check($said === ['disputed', 'restored', 'already credited'] && $gold() === 50 && $row($o)['look'] === '', 'PayPal: a reversal and its end, both before the payment, come to one delivery and no false alarm', [$said, $gold(), $row($o)['look']]);

// ---- old news of a dispute that is over
$clean();
$event = fn (string $type, array $o): string => store_handle_event(['id' => 'evt', 'type' => $type, 'data' => ['object' => $o]]);
$o = $order(1, ['provider' => 'stripe']);
$paid = ['id' => 'cs_1', 'payment_status' => 'paid', 'payment_intent' => 'pi_1', 'amount_total' => 199, 'currency' => 'gbp', 'metadata' => ['order' => $o['ref']]];
$d = ['id' => 'dp_1', 'payment_intent' => 'pi_1', 'amount' => 199, 'status' => 'needs_response'];
$said = [$event('checkout.session.completed', $paid), $event('charge.dispute.created', $d), $event('charge.dispute.closed', ['status' => 'won'] + $d), $event('charge.dispute.created', $d)];
check($said === ['credited', 'disputed', 'restored', 'already'] && $gold() === 50 && $row($o)['state'] === 'paid', 'a dispute that was won is not opened again by old news of it', [$said, $gold()]);
$said = [$event('charge.dispute.created', ['id' => 'dp_2'] + $d), $event('charge.dispute.closed', ['status' => 'won'] + $d), $gold(), $event('charge.dispute.closed', ['id' => 'dp_2', 'status' => 'won'] + $d)];
check($said === ['disputed', 'already', 0, 'restored'] && $gold() === 50, 'another dispute is, and only its own end settles it', $said);
$o = $order(1, ['provider' => 'stripe']);
$paid = ['id' => 'cs_2', 'payment_intent' => 'pi_2', 'metadata' => ['order' => $o['ref']]] + $paid;
$d = ['id' => 'dp_3', 'payment_intent' => 'pi_2'] + $d;
$said = [$event('checkout.session.completed', $paid), $event('charge.dispute.closed', ['status' => 'won'] + $d), $event('charge.dispute.created', $d)];
check($said === ['credited', 'already', 'already'] && $gold() === 100 && $row($o)['state'] === 'paid', 'nor when the end of it is heard of first', $said);
$d['id'] = 'dp_4';
$said = [$event('charge.dispute.closed', ['status' => 'warning_closed'] + $d), $event('charge.dispute.created', $d), $event('charge.dispute.closed', ['status' => 'lost'] + $d), $event('charge.dispute.created', $d)];
check($said === ['already', 'disputed', 'refunded', 'already'] && $gold() === 50, 'a question from the bank that becomes a dispute still counts, and one that was lost stays lost', $said);

$clean();
$o = $order(1);
$said = [$pay($o), $back($o, 'Reversed', 'V1'), $back($o, 'Canceled_Reversal', 'C1'), $back($o, 'Reversed', 'V1'), $back($o, 'Canceled_Reversal', 'C1')];
check($said === ['credited', 'disputed', 'restored', 'already', 'already'] && $gold() === 50 && $row($o)['state'] === 'paid', 'PayPal: old news of a reversal that is over changes nothing', $said);
$said = [$back($o, 'Reversed', 'V2'), $back($o, 'Canceled_Reversal', 'C1'), $gold()];
check($said === ['disputed', 'already', 0], 'PayPal: a new one takes the goods back, and the end of the last does not settle it', $said);
$o = $order(1);
$said = [$pay($o), $back($o, 'Canceled_Reversal', 'C3'), $back($o, 'Reversed', 'V3'), $back($o, 'Reversed', 'V3')];
check($said === ['credited', 'already', 'already', 'already'] && $gold() === 50 && $flagged($o), 'PayPal: when the end comes before the beginning nothing is taken, and staff are asked to check', [$said, $row($o)['look']]);
check($back($o, 'Reversed', 'V4') === 'disputed' && $gold() === 0, 'PayPal: and the one after that counts again');
$clean();
echo "store done\n";
exit($bad ? 1 : 0);
