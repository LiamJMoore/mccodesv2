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
if (($argv[1] ?? '') === 'flag') {
    store_flag((int)$argv[2], $argv[3]);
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

// ---- a payment that is not what the order asked for
$clean();
$o = $order(2);
$penny = fn (string $status, string $txn, string $gross = '-0.01', string $parent = 'PENNY', ?array $for = null): string => paypal_take(http_build_query(['payment_status' => $status, 'txn_id' => $txn, 'receiver_email' => 'owner@game.test', 'mc_currency' => 'GBP', 'mc_gross' => $gross, 'custom' => ($for ?? $o)['ref']] + ($parent !== '' ? ['parent_txn_id' => $parent] : [])));
$same = fn (array $o): bool => array_diff_key($row($o), ['look' => 1]) === array_diff_key($o, ['look' => 1]);
$said = [$penny('Reversed', 'V1'), $penny('Canceled_Reversal', 'C1', '0.01')];
check($said === ['noted', 'noted'] && $same($o) && $gold() === 0 && $flagged($o), 'PayPal: the end of a dispute over another sum hands nothing over, puts nothing on the order, and is shown to staff', [$said, $gold(), $row($o)]);
check($penny('Refunded', 'R1') === 'noted' && $same($o), 'PayPal: nor does a refund of it', $row($o));
$db->run("UPDATE `v4_orders` SET `look` = '' WHERE `id` = ?", [$o['id']]);
$said = [$penny('Completed', 'PENNY', '0.01', ''), $penny('Completed', 'PENNY', '0.01', '')];
check($said === ['wrong amount', 'wrong amount'] && $same($o) && $flagged($o) && str_contains($row($o)['look'], 'PENNY') && (int)$db->value("SELECT COUNT(*) FROM `events` WHERE `evUSER` = 1 AND `evTEXT` LIKE '%PENNY%Paid, but%'") === 1, 'PayPal: the payment itself is shown to staff, once, with its number', [$said, $row($o)['look']]);
$said = [$pay($o), $back($o, 'Refunded', 'R2')];
check($said === ['credited', 'refunded'] && $gold() === 0 && $row($o)['pay_ref'] === 'T' . $o['id'], 'PayPal: and a refund of the right payment after all that takes the goods back', [$said, $row($o)]);
$o = $order(1, ['provider' => 'stripe']);
$x = $order(1);
$GLOBALS['mcc_paypal_http'] = fn (string $ask): string => 'INVALID';
$said = [$penny('Completed', 'FAKE', '0.01', '', $x)];
$GLOBALS['mcc_paypal_http'] = fn (string $ask): string => 'VERIFIED';
$said[] = $penny('Completed', 'OTHER', '1.99', '', $o);
check($said === ['not from PayPal', 'no such order'] && $row($x)['look'] === '' && str_contains($row($o)['look'], 'OTHER') && $row($o)['state'] === 'new', 'PayPal: what it did not say itself is shown to nobody, and a payment for an order that was to be paid by card is', [$said, $row($x)['look'], $row($o)['look']]);
$clean();
$o = $order(1);
$back($o, 'Canceled_Reversal', 'C1');
check($pay($o, ['txn_id' => 'SECOND']) === 'credited' && str_contains($row($o)['look'], 'SECOND'), 'PayPal: a payment credited while there is news of another is shown to staff too', $row($o)['look']);
$o = $order(1);
$pay($o);
$pay($o, ['txn_id' => 'THIRD']);
$said = [$back($o, 'Reversed', 'V1'), $back($o, 'Canceled_Reversal', 'C1')];
check($said === ['disputed', 'restored'] && str_contains($row($o)['look'], 'THIRD') && !str_contains($row($o)['look'], 'bank'), 'a dispute and its end do not wipe out what staff still have to do', $row($o)['look']);
$o = $order(1, ['provider' => 'stripe']);
$db->run("UPDATE `v4_orders` SET `session_ref` = 'cs_own' WHERE `id` = ?", [$o['id']]);
check($event('checkout.session.completed', ['id' => 'cs_else', 'payment_status' => 'paid', 'payment_intent' => 'pi_else', 'amount_total' => 199, 'currency' => 'gbp', 'metadata' => ['order' => $o['ref']]]) === 'unknown' && str_contains($row($o)['look'], 'pi_else') && $row($o)['state'] === 'new', 'Stripe: a payment through another page than the order\'s own is shown to staff', $row($o)['look']);

// ---- every order the messages can come in: the goods are with the player only while the money is with the owner, and anything else is shown to staff
$pp = fn (string $status, string $txn, string $gross, string $parent = ''): callable => fn (array $o): string => paypal_take(http_build_query(['payment_status' => $status, 'txn_id' => $txn, 'receiver_email' => 'owner@game.test', 'mc_currency' => 'GBP', 'mc_gross' => $gross, 'custom' => $o['ref']] + ($parent !== '' ? ['parent_txn_id' => $parent] : [])));
$st = fn (string $type, array $more, string $pi = 'pi_1', int $sum = 199): callable => fn (array $o): string => store_handle_event(['id' => 'evt', 'type' => $type, 'data' => ['object' => $more + ['payment_intent' => $pi, 'amount' => $sum, 'amount_total' => $sum, 'currency' => 'gbp', 'payment_status' => 'paid', 'metadata' => ['order' => $o['ref']]]]]);
[$opens, $ends] = ['charge.dispute.created', 'charge.dispute.closed'];
$can = [
    'paypal' => ['paid' => $pp('Completed', 'T', '1.99'), 'refund' => $pp('Refunded', 'R', '-1.99', 'T'), 'part' => $pp('Refunded', 'Q', '-0.50', 'T'), 'open1' => $pp('Reversed', 'V1', '-1.99', 'T'), 'won1' => $pp('Canceled_Reversal', 'C1', '1.99', 'T'),
        'open2' => $pp('Reversed', 'V2', '-1.99', 'T'), 'won2' => $pp('Canceled_Reversal', 'C2', '1.99', 'T'), 'paid again' => $pp('Completed', 'SECOND', '1.99'), 'refund again' => $pp('Refunded', 'R2', '-1.99', 'SECOND'),
        'penny' => $pp('Completed', 'PENNY', '0.01'), 'penny back' => $pp('Refunded', 'PR', '-0.01', 'PENNY'), 'penny open' => $pp('Reversed', 'PV', '-0.01', 'PENNY'), 'penny won' => $pp('Canceled_Reversal', 'PC', '0.01', 'PENNY')],
    'stripe' => ['paid' => $st('checkout.session.completed', ['id' => 'cs_1']), 'refund' => $st('charge.refunded', ['id' => 'ch', 'amount_refunded' => 199, 'refunded' => true]), 'part' => $st('charge.refunded', ['id' => 'ch', 'amount_refunded' => 50]),
        'open1' => $st($opens, ['id' => 'dp_1', 'status' => 'needs_response']), 'won1' => $st($ends, ['id' => 'dp_1', 'status' => 'won']), 'lost1' => $st($ends, ['id' => 'dp_1', 'status' => 'lost']),
        'open2' => $st($opens, ['id' => 'dp_2', 'status' => 'needs_response']), 'won2' => $st($ends, ['id' => 'dp_2', 'status' => 'won']), 'asked' => $st($opens, ['id' => 'dp_3', 'status' => 'warning_needs_response']), 'answered' => $st($ends, ['id' => 'dp_3', 'status' => 'warning_closed']),
        'penny' => $st('checkout.session.completed', ['id' => 'cs_1'], 'pi_p', 1), 'penny back' => $st('charge.refunded', ['id' => 'ch_p', 'amount_refunded' => 1, 'refunded' => true], 'pi_p', 1), 'penny open' => $st($opens, ['id' => 'dp_p', 'status' => 'needs_response'], 'pi_p', 1), 'penny won' => $st($ends, ['id' => 'dp_p', 'status' => 'won'], 'pi_p', 1)],
];
$walk = function (string $by, array $words, string $first = '') use ($clean, $order, $can, $row, $gold, $db): void {
    $clean();
    $o = $order(1, ['provider' => $by]);
    $db->run('UPDATE `v4_orders` SET `session_ref` = ? WHERE `id` = ?', [$by === 'stripe' ? 'cs_1' : null, $o['id']]);
    $n = 0;
    $wrong = [];
    $go = function (array $came) use (&$go, &$n, &$wrong, $by, $words, $can, $o, $row, $gold, $db): void {
        foreach (array_diff($words, $came) as $next) {
            try {
                $db->transaction(function () use (&$go, &$n, &$wrong, $by, $came, $next, $can, $o, $row, $gold): void {
                    $GLOBALS['mcc_perks_stale'][2] = true;
                    $can[$by][$next]($o);
                    $came[] = $next;
                    $n++;
                    $has = fn (string $x): int => (int)in_array($x, $came, true);
                    // PayPal does not say which dispute it is that has ended, so they are counted
                    $open = $by === 'paypal' ? $has('open1') + $has('open2') > $has('won1') + $has('won2') : $has('open1') > $has('won1') || $has('open2') > $has('won2');
                    $kept = $has('paid') && !$has('refund') && !$has('lost1') && !$open;
                    [$r, $g] = [$row($o), $gold()];
                    $odd = $has('part') || $has('paid again') || $has('refund again');
                    if (!in_array($g, [0, 50], true) || in_array($r['pay_ref'], ['PENNY', 'pi_p'], true) || ($has('penny') && $r['look'] === '')
                        || (($odd || str_contains($r['look'], 'News of a dispute')) ? $r['look'] === '' && ($has('paid') || $g > 0) && $has('part') + $has('paid again') + $has('refund again') !== 1 : $g === 50 && !$kept && ($has('paid') || $has('refund') || $has('lost1') || $open || !($has('won1') || $has('won2'))) || $g === 0 && $kept)) {
                        $wrong[] = implode(', ', $came) . ": gold {$g}, {$r['state']}, {$r['look']}";
                    }
                    if ($has('paid') && $has('paid again') && $r['look'] === '') {
                        $wrong[] = implode(', ', $came) . ': paid twice, and nobody is told';
                    }
                    $go($came);
                    throw new LogicException('back to where it was');
                });
            } catch (LogicException) {
            }
        }
    };
    $first === '' || $can[$by][$first]($o);
    $go($first === '' ? [] : [$first]);
    check($wrong === [], ucfirst($by) . ': ' . ($first === '' ? '' : $first . ', and then ') . implode(', ', $words) . ", in every order ({$n})", array_slice($wrong, 0, 3));
};
$walk('paypal', ['open1', 'won1', 'open2', 'won2'], 'paid');
$walk('paypal', ['paid', 'open1', 'won1', 'open2']);
$walk('paypal', ['penny', 'penny open', 'penny won', 'paid']);
$walk('paypal', ['penny', 'penny back', 'paid', 'refund']);
$walk('paypal', ['paid', 'paid again', 'refund again', 'won1']);
$walk('paypal', ['paid', 'part', 'open1', 'refund']);
$walk('stripe', ['open1', 'won1', 'open2', 'won2'], 'paid');
$walk('stripe', ['paid', 'open1', 'won1', 'open2']);
$walk('stripe', ['paid', 'asked', 'answered', 'open2']);
$walk('stripe', ['paid', 'open1', 'lost1', 'refund']);
$walk('stripe', ['penny', 'penny open', 'penny won', 'penny back']);

// ---- paying late, with an unpaid order of one's own in the way
$sent = [];
$GLOBALS['mcc_store_http'] = function (string $path) use (&$sent): array {
    $sent[] = $path;
    return [200, ['id' => 'x']];
};
$clean();
$o = [$order(30)];
$old($o[0]);
$o[] = $order(30, ['provider' => 'stripe']);
$db->run("UPDATE `v4_orders` SET `session_ref` = 'cs_open' WHERE `id` = ?", [$o[1]['id']]);
$other = $order(1);
$said = [$pay($o[0]), $row($o[1])['state'], $row($other)['state'], $sent];
check($said === ['credited', 'dropped', 'new', ['checkout/sessions/cs_open/expire']], 'a late payment for a kit counts, and the buyer\'s own unpaid second order for it is closed, with its page', [$said, $row($o[0])['look']]);
$said = $event('checkout.session.completed', ['id' => 'cs_open', 'payment_status' => 'paid', 'payment_intent' => 'pi_open', 'amount_total' => (int)$o[1]['pence'], 'currency' => 'gbp', 'metadata' => ['order' => $o[1]['ref']]]);
check($said === 'held' && $flagged($o[1]), 'and if that is paid as well, it is held', $said);
$clean();
code_make_off(1, 'SPRING75', 75, 1, 0);
$o = [$order(4, ['code' => 'SPRING75'])];
$old($o[0]);
$o[] = $order(4, ['code' => 'SPRING75']);
check([$pay($o[0]), $pay($o[1])] === ['credited', 'held'] && $states() === ['paid' => 1, 'held' => 1], 'so it is with a discount code', $states());
$clean();
spend_limit_set(2, 600);
$o = [$order(2)];
$old($o[0]);
$o[] = $order(2);
check([$pay($o[0]), $pay($o[1])] === ['credited', 'held'] && store_spent(2) === 499, 'and with the buyer\'s monthly limit', $states());
$clean();
$o = [$order(30, ['receiver' => 4])];
$old($o[0]);
$o[] = $order(30, ['receiver' => 4], 3);
$o[] = $order(30);
check($pay($o[0]) === 'held' && $row($o[1])['state'] === 'new' && $row($o[2])['state'] === 'new', 'somebody else\'s order still comes first, and then the buyer\'s own stay open', $states());
// ---- a membership moved up a tier, and money going back for any of the orders
$GLOBALS['mcc_store_http'] = fn (string $path, array $fields, string $method = 'POST'): array => [200, ['id' => 'x']];
$holds = function (int $id = 2) use ($db): array {
    $GLOBALS['mcc_perks_stale'][$id] = true;
    return [(int)$db->value('SELECT `donatordays` FROM `users` WHERE `userid` = ?', [$id]), member_tier($id)];
};
$pass_days = fn (int $n, int $id = 2): int => $db->exec('UPDATE `users` SET `donatordays` = GREATEST(0, `donatordays` - ?) WHERE `userid` = ?', [$n, $id]);
$all = function (array $goods, array $o = []) use ($clean, $order, $pay): array {
    $clean();
    $got = [];
    foreach ($goods as $g) {
        $got[] = $x = $order($g, $o);
        $pay($x);
    }
    return $got;
};
[$a, $b] = $all([10, 12]);
$said = [$holds(), $back($a, 'Refunded', 'R'), $holds(), $row($a)['missing']];
check($said === [[38, 3], 'refunded', [30, 3], ''], 'a refund of the cheaper month leaves all of the dearer one', $said);
$back($b, 'Refunded', 'R2');
check($holds() === [0, 0], 'and with that refunded too, nothing is left', $holds());
[$a, $b] = $all([10, 12]);
$said = [$back($b, 'Refunded', 'R'), $holds(), $back($a, 'Refunded', 'R2'), $holds()];
check($said === ['refunded', [8, 3], 'refunded', [0, 0]], 'the other way round, what the cheaper month came to stays', $said);
[$a, $b] = $all([10, 12]);
$said = [$back($a, 'Reversed', 'V'), $holds(), $back($a, 'Canceled_Reversal', 'C'), $holds(), $back($a, 'Refunded', 'R'), $holds()];
check($said === ['disputed', [30, 3], 'restored', [38, 3], 'refunded', [30, 3]], 'so it is through a dispute, its end and a refund', $said);
$clean();
[$a, $b] = [$order(10), $order(12)];
$said = [$pay($a), $back($a, 'Reversed', 'V'), $pay($b), $back($a, 'Canceled_Reversal', 'C'), $holds(), $back($a, 'Refunded', 'R'), $holds()];
check($said === ['credited', 'disputed', 'credited', 'restored', [38, 3], 'refunded', [30, 3]], 'also when the dearer month was bought during the dispute', $said);
$clean();
[$a, $b] = [$order(35, ['receiver' => 4]), $order(12, ['receiver' => 4], 3)];
$said = [$pay($a), $pay($b), $holds(4), $back($a, 'Refunded', 'R'), $holds(4)];
check($said === ['credited', 'credited', [45, 3], 'refunded', [30, 3]], 'and for somebody given a kit with days in it and a month of a dearer tier', $said);
[$a, $b, $c] = $all([10, 10, 12]);
$said = [$holds()];
foreach ([$b, $a] as $x) {
    $back($x, 'Refunded', 'R' . $x['id']);
    $said[] = $holds();
}
check($said[0] === [45, 3] && $said[2] === [30, 3], 'two cheaper months come off as what they came to together, not a day more', $said);
[$a, $b, $c] = $all([10, 11, 12]);
$back($a, 'Refunded', 'R1');
$back($b, 'Refunded', 'R2');
check($holds() === [30, 3], 'two tiers one after the other, and both cheaper ones refunded', $holds());
$clean();
[$a, $b] = [$order(10), $order(12)];
$pay($a);
$pass_days(20);
$pay($b);
$said = [$holds(), $back($a, 'Refunded', 'R'), $holds(), $row($a)['missing']];
check($said === [[33, 3], 'refunded', [30, 3], '5 days of membership'], 'days used up before the move are not taken from the dearer month, and staff are told of them', $said);
$clean();
[$a, $b] = [$order(10), $order(12)];
$pay($a);
$pass_days(30);
$pay($b);
$said = [$back($a, 'Reversed', 'V'), $holds(), $back($a, 'Canceled_Reversal', 'C'), $holds(), $back($a, 'Refunded', 'R'), $holds()];
check($said === ['disputed', [30, 3], 'restored', [30, 3], 'refunded', [30, 3]], 'nor when all of them were', $said);
$clean();
[$a, $b] = [$order(10), $order(12)];
$pay($a);
$pass_days(30);
$back($a, 'Reversed', 'V');
$pay($b);
$back($a, 'Canceled_Reversal', 'C');
$back($a, 'Refunded', 'R');
check($holds() === [30, 3], 'nor when that came out in a dispute', [$holds(), $row($a)]);
[$a, $b] = $all([10, 12]);
$db->run('UPDATE `v4_orders` SET `given` = ? WHERE `id` = ?', [json_encode(['contents' => ['tier' => 1, 'days' => 30], 'days' => 30]), $a['id']]);
$back($a, 'Refunded', 'R');
check($holds() === [30, 3], 'an order from before the tier was written down is read by what it sold', $holds());
[$a, $b] = $all([12, 10]);
$db->run('UPDATE `v4_orders` SET `given` = ? WHERE `id` = ?', [json_encode(['contents' => ['tier' => 1, 'days' => 30], 'days' => 8]), $b['id']]);
$back($b, 'Refunded', 'R');
check($holds() === [30, 3], 'and one whose days were changed when it was paid is not changed again', $holds());
[$a, $b] = $all([10, 10]);
$pass_days(40);
$back($a, 'Refunded', 'R');
check($holds() === [0, 0], 'within one tier a month is a month, whichever of them was used', $holds());

// ---- a dispute that is over
$perks = fn (): array => array_column($db->all("SELECT `perk` FROM `v3_perks` WHERE `userid` = 2 AND `perk` NOT IN ('member', 'patron') ORDER BY `perk`"), 'perk');
$two = function (int $one, int $other) use ($clean, $order, $pay, $back, $gold, $perks): array {
    $clean();
    [$a, $b] = [$order($one), $order($other)];
    $pay($b);
    $alone = [$gold(), $perks()];
    $back($b, 'Refunded', 'R0');
    $b = $order($other);
    $pay($a);
    $back($a, 'Reversed', 'V');
    $pay($b);
    $back($a, 'Canceled_Reversal', 'C');
    $more = $gold();
    $back($a, 'Refunded', 'R');
    $after = [$gold(), $perks()];
    $back($b, 'Refunded', 'R2');
    return [$alone, $more > $alone[0], $after, [$gold(), $perks()]];
};
foreach ([[33, 36], [32, 36]] as [$i, $j]) {
    $said = $two($i, $j);
    check($said[1] && $said[2] === $said[0] && $said[0][1] !== [] && $said[3] === [0, []], "what a dispute gave back as gold is taken back as gold, and the other kit keeps what is its own ({$i}, {$j})", $said);
}
$clean();
$o = $order(2);
$pay($o);
$db->run('UPDATE `users` SET `crystals` = 40 WHERE `userid` = 2');
$said = [$back($o, 'Reversed', 'V'), $gold(), $back($o, 'Canceled_Reversal', 'C'), $gold(), json_decode($row($o)['given'], true)['contents']];
check($said === ['disputed', 0, 'restored', 40, ['crystals' => 135]], 'what had been spent before the dispute still belongs to the order after it', $said);
$clean();
$o = $order(2, ['provider' => 'stripe']);
$charge = ['payment_intent' => 'pi_1', 'amount' => 499, 'currency' => 'gbp'];
$event('checkout.session.completed', ['id' => 'cs_1', 'payment_status' => 'paid', 'payment_intent' => 'pi_1', 'amount_total' => 499, 'currency' => 'gbp', 'metadata' => ['order' => $o['ref']]]);
$event('charge.refunded', ['id' => 'ch', 'amount_refunded' => 200] + $charge);
$said = [$event('charge.dispute.created', ['id' => 'dp_1', 'status' => 'needs_response'] + $charge), (int)$row($o)['refunded_pence'], $event('charge.dispute.closed', ['id' => 'dp_1', 'status' => 'won'] + $charge), (int)$row($o)['refunded_pence'], $gold()];
check($said === ['disputed', 499, 'restored', 200, 135], 'a part refunded before the dispute is still refunded after it', $said);

$live = fn (string $c): int => (int)$db->value('SELECT `live` FROM `v4_codes` WHERE `code` = ?', [$c]);
foreach ([1 => 'one that worked works again', 0 => 'a gift code that staff ended stays ended'] as $was => $what) {
    $clean();
    $o = $order(1, ['as_code' => true]);
    $pay($o);
    $c = json_decode($row($o)['given'], true)['as_code'];
    $db->run('UPDATE `v4_codes` SET `live` = ? WHERE `code` = ?', [$was, $c]);
    $said = [$back($o, 'Reversed', 'V'), $live($c), $back($o, 'Canceled_Reversal', 'C'), $live($c), is_array(code_redeem(3, $c)), $gold(3)];
    check($said === ['disputed', 0, 'restored', $was, $was === 1, $was * 50], 'after a dispute, ' . $what, $said);
}

// ---- a dispute over an order that was held, or never handed over
$tells = fn (): int => (int)$db->value("SELECT COUNT(*) FROM `events` WHERE `evUSER` = 1 AND `evTEXT` LIKE 'Store:%'");
$clean();
$o = $dropped(30);
$pay($order(30));
$pay($o);
$n = $tells();
$said = [$back($o, 'Reversed', 'V'), $row($o)['look'], $tells() - $n];
check($said[0] === 'disputed' && str_contains($said[1], 'The bank is disputing') && str_contains($said[1], 'end that code') && !str_contains($said[1], 'make them a gift code') && $said[2] === 1, 'a dispute over an order that was held is told to staff, and they are not asked to make a gift code any more', $said);
$said = [$back($o, 'Canceled_Reversal', 'C'), $row($o)['state'], $row($o)['look']];
check($said[1] === 'failed' && str_starts_with($said[2], MCC_STORE_HELD) && str_contains($said[2], 'as many of these') && !str_contains($said[2], 'The bank is'), 'and when it is won the first note is there again', $said);
$db->run("UPDATE `v4_orders` SET `look` = '' WHERE `id` = ?", [$o['id']]);
$n = $tells();
$said = [$back($o, 'Reversed', 'V2'), $row($o)['look'], $tells() - $n, $back($o, 'Canceled_Reversal', 'C2'), $row($o)['look']];
check(str_contains($said[1], 'end that code') && $said[2] === 1 && str_contains($said[4], 'You had dealt with this order'), 'also when staff had dealt with it before, and then they are not told to do it a second time', $said);

$clean();
[$a, $b] = [$dropped(30), $order(30)];
$said = [$pay($b), $back($a, 'Reversed', 'V'), $back($a, 'Canceled_Reversal', 'C'), $pay($a), $states(), tokens_of(2)['refill']];
check($said === ['credited', 'disputed', 'restored', 'held', ['held' => 1, 'paid' => 1], 5] && $flagged($a), 'an order that was closed is held to the limits also when a dispute came and went before its payment', $said);
$clean();
$a = $dropped(30);
$said = [$back($a, 'Reversed', 'V'), $back($a, 'Canceled_Reversal', 'C'), $pay($a), $states()];
check($said === ['disputed', 'restored', 'already credited', ['paid' => 1]] && $row($a)['look'] === '', 'and is handed over when nothing is in the way', $said);

// ---- one renewal at a time, wherever the messages broke off
$ended = [];
$GLOBALS['mcc_store_http'] = function (string $path, array $fields, string $method = 'POST') use (&$ended): array {
    $method !== 'DELETE' || $ended[] = substr($path, strlen('subscriptions/'));
    return [200, ['id' => 'x']];
};
$renewal = fn (int $good): array => $order($good, ['provider' => 'stripe', 'renew' => 1]);
$month = fn (array $o, string $n): array => ['id' => "cs_{$n}", 'payment_status' => 'paid', 'subscription' => "sub_{$n}", 'customer' => 'cus', 'amount_total' => (int)$o['pence'], 'currency' => 'gbp', 'metadata' => ['order' => $o['ref']]];
$subs = fn (): array => array_column($db->all('SELECT `sub`, `state` FROM `v4_subs` ORDER BY `sub`'), 'state', 'sub');
$before = fn (array $o, int $s): int => $db->exec('UPDATE `v4_orders` SET `paid_at` = `paid_at` - ? WHERE `id` = ?', [$s, $o['id']]);
$start = function () use ($clean, &$ended, $renewal): array {
    $clean();
    $ended = [];
    return [$renewal(10), $renewal(12)];
};
$one = ['sub_A' => 'ended', 'sub_B' => 'active'];
[$a, $b] = $start();
$event('checkout.session.completed', $month($a, 'A'));
$before($a, 60);
store_credit((int)$b['id'], ['session_ref' => 'cs_B', 'sub_ref' => 'sub_B']);          // and here the first try stopped
$said = [$event('checkout.session.completed', $month($b, 'B')), $ended, $subs(), $event('checkout.session.completed', $month($a, 'A')), $ended, $subs()];
check($said === ['already', ['sub_A'], $one, 'already', ['sub_A'], $one], 'a renewal whose message broke off after the credit still ends the one before it, and old news never ends the new one', $said);
[$a, $b] = $start();
$event('checkout.session.completed', $month($a, 'A'));
$before($a, 60);
$d = ['id' => 'dp_1', 'payment_intent' => 'pi_B', 'amount' => (int)$b['pence'], 'currency' => 'gbp', 'metadata' => ['order' => $b['ref']]];
$said = [$event('charge.dispute.created', ['status' => 'needs_response'] + $d), $event('charge.dispute.closed', ['status' => 'won'] + $d), $event('checkout.session.completed', $month($b, 'B')), $ended, $subs()];
check($said === ['disputed', 'restored', 'already', ['sub_A'], $one], 'so does one whose dispute was won before its payment was heard of', $said);
[$a, $b] = $start();
$event('checkout.session.completed', $month($a, 'A'));
$before($a, 60);
$d['metadata'] = ['order' => $b['ref']];
$said = [$event('charge.dispute.created', ['status' => 'needs_response'] + $d), $event('checkout.session.completed', $month($b, 'B')), $ended, $event('charge.dispute.closed', ['status' => 'won'] + $d), $ended, $subs()];
check($said === ['disputed', 'refunded', [], 'restored', ['sub_A'], $one], 'and one whose payment was heard of during the dispute', $said);
[$a, $b] = $start();
foreach (['A' => $a, 'B' => $b] as $n => $o) {
    $event('customer.subscription.updated', ['id' => "sub_{$n}", 'status' => 'active', 'metadata' => ['order' => $o['ref']]]);
}
$said = [$event('checkout.session.completed', $month($a, 'A')), $before($a, 60), $event('checkout.session.completed', $month($b, 'B')), $subs()];
check($said === ['credited', 1, 'credited', $one], 'two renewals known of before either payment do not end each other', $said);
[$a, $b] = $start();
store_credit((int)$a['id'], ['session_ref' => 'cs_A', 'sub_ref' => 'sub_A']);
$before($a, 60);
$event('checkout.session.completed', $month($b, 'B'));
$said = [$event('checkout.session.completed', $month($a, 'A')), $ended, $subs()];
check($said === ['already', ['sub_A'], $one], 'and one that was overtaken before it was written down is itself the one to go', $said);
[$a, $b] = $start();
$db->run("UPDATE `v4_orders` SET `session_ref` = 'cs_A' WHERE `id` = ?", [$a['id']]);
$event('checkout.session.completed', $month($b, 'B'));
check($row($a)['state'] === 'dropped', 'the open payment page of a renewal ordered before is closed, so it cannot take the place of this one', $row($a)['state']);

// ---- news from Stripe that says little about which payment it means
[$a] = $start();
$event('checkout.session.completed', $month($a, 'A'));
$refund = ['id' => 'ch_1', 'payment_intent' => 'pi_1', 'customer' => 'cus', 'amount' => (int)$a['pence'], 'amount_refunded' => (int)$a['pence'], 'refunded' => true, 'currency' => 'gbp'];
$next = ['id' => 'in_2', 'subscription' => 'sub_A', 'billing_reason' => 'subscription_cycle', 'amount_paid' => (int)$a['pence'], 'currency' => 'gbp', 'customer' => 'cus'];
$said = [$event('charge.refunded', $refund), $event('invoice.paid', $next), $event('charge.refunded', $refund), $holds(), $row($a)['state']];
check($said === ['refunded', 'credited', 'already', [31, 1], 'refunded'], 'a refund heard twice takes back its own month and not the next', $said);
[$a] = $start();
$event('checkout.session.completed', $month($a, 'A'));
$d = ['id' => 'dp_1', 'status' => 'needs_response'] + $refund;
$said = [$event('charge.dispute.created', $d), $event('invoice.paid', $next), $event('charge.dispute.created', $d), $event('charge.dispute.closed', ['status' => 'won'] + $d), $holds(), $row($a)['state']];
check($said === ['disputed', 'credited', 'already', 'restored', [61, 1], 'paid'], 'nor does a dispute, and its end finds the month it was about', $said);

// ---- the sum and the currency, in each place that asks for them
$clean();
$o = $order(2);
$was = $row($o);
check($back($o, 'Refunded', 'R', ['mc_currency' => 'JPY']) === 'noted' && $same($was) && $flagged($o), 'PayPal: a refund in another currency changes nothing and is shown to staff', $row($o));
$clean();
$o = $order(2);
$said = [$pay($o), $back($o, 'Reversed', 'V'), $back($o, 'Canceled_Reversal', 'C', ['mc_gross' => '0.01']), $gold(), $row($o)['state'], $flagged($o)];
check($said === ['credited', 'disputed', 'noted', 0, 'disputed', true], 'PayPal: a dispute settled for less than the price gives nothing back', $said);
$clean();
$o = $order(2);
$GLOBALS['mcc_paypal_http'] = function (string $ask) use ($db, $o): string {
    $db->run("UPDATE `v4_orders` SET `pay_ref` = 'OTHER' WHERE `id` = ?", [$o['id']]);
    return 'VERIFIED';
};
$said = [$back($o, 'Refunded', 'R'), $row($o)['state'], $row($o)['pay_ref'], str_contains($row($o)['look'], 'just been paid')];
$GLOBALS['mcc_paypal_http'] = fn (string $ask): string => 'VERIFIED';
check($said === ['no such order', 'new', 'OTHER', true], 'PayPal: news of another payment leaves an order alone that was paid at that very moment', $said);
foreach (['sum' => ['amount' => 1, 'amount_refunded' => 1], 'currency' => ['currency' => 'jpy']] as $what => $odd) {
    $clean();
    $o = $order(2, ['provider' => 'stripe']);
    $said = [$event('charge.refunded', $odd + ['id' => 'ch', 'payment_intent' => 'pi_p', 'amount' => 499, 'amount_refunded' => 499, 'refunded' => true, 'currency' => 'gbp', 'metadata' => ['order' => $o['ref']]]), $row($o)['pay_ref'], $flagged($o),
        $event('checkout.session.completed', ['id' => 'cs_1', 'payment_status' => 'paid', 'payment_intent' => 'pi_1', 'amount_total' => 499, 'currency' => 'gbp', 'metadata' => ['order' => $o['ref']]]), $gold()];
    check($said === ['noted', '', true, 'credited', 135], "Stripe: a refund of another {$what} does not stand in the way of the payment", $said);
}
[$a] = $start();
$said = [$event('invoice.paid', ['id' => 'in_1', 'billing_reason' => 'subscription_create', 'amount_paid' => 1] + $next + ['metadata' => []] + ['parent' => ['subscription_details' => ['subscription' => 'sub_A', 'metadata' => ['order' => $a['ref']]]]]), $row($a)['invoice_ref'], $row($a)['state'], $flagged($a)];
check($said === ['mismatch', null, 'new', true], 'Stripe: the first bill of a renewal has to be of its price', $said);
// ---- news that comes late: what counts is when a renewal was paid, not when we heard of it
$late = fn (string $type, array $o, int $at): string => store_handle_event(['id' => 'evt', 'type' => $type, 'created' => $at, 'data' => ['object' => $o]]);
$t = time() - 600;
$tide = fn (array $o): array => ['id' => 'dp_1', 'payment_intent' => 'pi_B', 'amount' => (int)$o['pence'], 'currency' => 'gbp', 'metadata' => ['order' => $o['ref']]];
$other = ['sub_A' => 'active', 'sub_B' => 'ended'];          // B was ordered last, and A was paid for last
[$a, $b] = $start();
$said = [$late('checkout.session.completed', $month($a, 'A'), $t + 60), $late('checkout.session.completed', $month($b, 'B'), $t), $ended, $subs()];
check($said === ['credited', 'credited', ['sub_B'], $other], 'a renewal whose payment is heard of late does not end the one paid for after it', $said);
[$a, $b] = $start();
$d = $tide($b);
$said = [$event('charge.dispute.created', ['status' => 'needs_response'] + $d), $late('checkout.session.completed', $month($b, 'B'), $t), $late('checkout.session.completed', $month($a, 'A'), $t + 60), $ended, $event('charge.dispute.closed', ['status' => 'won'] + $d), $ended, $subs(), (int)$row($b)['paid_at'] === $t];
check($said === ['disputed', 'refunded', 'credited', [], 'restored', ['sub_B'], $other, true], 'nor does one that was paid during a dispute, when the dispute is won', $said);
[$a, $b] = $start();
$d = $tide($b);
$said = [$event('charge.dispute.created', ['status' => 'needs_response'] + $d), $late('checkout.session.completed', $month($a, 'A'), $t + 60), $event('charge.dispute.closed', ['status' => 'won'] + $d), $late('checkout.session.completed', $month($b, 'B'), $t), $ended, $subs()];
check($said === ['disputed', 'credited', 'restored', 'already', ['sub_B'], $other], 'nor one whose payment is heard of only after its dispute was won', $said);
$clean();
$a = $renewal(11);
$event('checkout.session.completed', ['payment_intent' => 'pi_1'] + $month($a, 'A'));
$event('invoice.paid', ['id' => 'in_2', 'subscription' => 'sub_A', 'billing_reason' => 'subscription_cycle', 'amount_paid' => (int)$a['pence'], 'currency' => 'gbp', 'customer' => 'cus']);
$said = [$event('charge.refunded', ['id' => 'ch_2', 'payment_intent' => 'pi_2', 'customer' => 'cus', 'amount' => (int)$a['pence'], 'amount_refunded' => (int)$a['pence'], 'refunded' => true, 'currency' => 'gbp']), $row($a)['state'], $db->value("SELECT `state` FROM `v4_orders` WHERE `invoice_ref` = 'in_2'")];
check($said === ['refunded', 'paid', 'refunded'], 'a refund of the second month is not taken for one of the first, whose payment is known by its number', $said);

// ---- the work breaks off at one step, and the message is sent again
$breaks = function (string $on, string $when, callable $do) use ($db): string {
    $db->query('DROP TRIGGER IF EXISTS hole_store_stop');
    $db->query("CREATE TRIGGER hole_store_stop BEFORE INSERT ON {$on} FOR EACH ROW IF {$when} THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'stopped here'; END IF");
    $GLOBALS['mcc_db_throw'] = true;
    try {
        return $do();
    } catch (Throwable) {
        return 'broke';
    } finally {
        unset($GLOBALS['mcc_db_throw']);
        $db->query('DROP TRIGGER hole_store_stop');
    }
};
$card = fn (array $o): array => ['id' => 'cs_1', 'payment_status' => 'paid', 'payment_intent' => 'pi_1', 'amount_total' => (int)$o['pence'], 'currency' => 'gbp', 'metadata' => ['order' => $o['ref']]];
$claim = fn (array $o): array => ['id' => 'dp_1', 'payment_intent' => 'pi_1', 'amount' => (int)$o['pence'], 'currency' => 'gbp', 'metadata' => ['order' => $o['ref']]];
$clean();
$o = $order(2, ['provider' => 'stripe']);
$won = fn (): string => $event('charge.dispute.closed', ['status' => 'won'] + $claim($o));
$said = [$event('charge.dispute.created', ['status' => 'needs_response'] + $claim($o)), $event('checkout.session.completed', $card($o)), $breaks('v4_first_buys', 'TRUE', $won), $row($o)['state'], $won(), $row($o)['state'], $gold()];
check($said === ['disputed', 'refunded', 'broke', 'disputed', 'restored', 'paid', 135], 'a dispute that is won and the goods that go with it are one step: if it breaks, the same news does all of it', $said);
$note = "NEW.`what` LIKE 'For staff:%'";
$twice = function (array $o, callable $do) use ($breaks, $note, $row, $tells): array {
    $n = $tells();
    $was = $row($o);
    $out = [$breaks('v4_order_log', $note, $do), $row($o) === $was, $tells() - $n];
    return [...$out, $do(), $tells() - $n, $row($o)['look'] !== ''];
};
$clean();
$o = $dropped(30, ['provider' => 'stripe']);
$pay($order(30));
$said = $twice($o, fn (): string => $event('checkout.session.completed', $card($o)));
check($said === ['broke', true, 0, 'held', 1, true], 'an order is held together with the note about it, or not yet', $said);
$said = $twice($o, fn (): string => $event('charge.dispute.created', ['status' => 'needs_response'] + $claim($o)));
check($said === ['broke', true, 0, 'disputed', 1, true], 'so is a dispute over it', $said);
$said = $twice($o, fn (): string => $event('charge.dispute.closed', ['status' => 'won'] + $claim($o)));
check($said === ['broke', true, 0, 'restored', 1, true], 'and the end of that', $said);
foreach (['charge.dispute.created' => ['status' => 'needs_response'], 'charge.refunded' => ['amount_refunded' => 200], 'charge.refunded ' => ['amount_refunded' => 499, 'refunded' => true]] as $type => $more) {
    $clean();
    $o = $order(2, ['provider' => 'stripe']);
    $event('checkout.session.completed', $card($o));
    $said = $twice($o, fn (): string => $event(trim($type), $more + $claim($o)));
    check([$said[0], $said[1], $said[2], $said[4], $said[5]] === ['broke', true, 0, 1, true] && $said[3] !== 'already', "and the news of money going back ({$type}, {$said[3]})", $said);
}
$clean();
spend_limit_set(2, 600);
[$x, $o] = [$dropped(2), $order(2, ['provider' => 'stripe'])];
$db->run("UPDATE `v4_orders` SET `session_ref` = 'cs_open' WHERE `id` = ?", [$o['id']]);
$at_depth = [];
$http = $GLOBALS['mcc_store_http'];
$GLOBALS['mcc_store_http'] = function (string $path) use ($db, &$at_depth): array {
    $at_depth[$path] = (new ReflectionProperty($db, 'tx_depth'))->getValue($db);
    return [200, ['id' => 'x']];
};
$said = [$pay($x), $at_depth];
check($said === ['credited', ['checkout/sessions/cs_open/expire' => 0]], 'Stripe is asked to close a page only when all is saved, so nobody waits for the rows meanwhile', $said);
$GLOBALS['mcc_store_http'] = $http;

// ---- old news and new: when it was paid, and what a first try left undone
$at = fn (string $type, array $o, int $when): string => store_handle_event(['id' => 'evt', 'type' => $type, 'created' => $when, 'data' => ['object' => $o]]);
$GLOBALS['mcc_store_http'] = function (string $path, array $fields, string $method = 'POST') use (&$ended): array {
    $method !== 'DELETE' || $ended[] = substr($path, strlen('subscriptions/'));
    return [200, ['id' => 'x']];
};
$t = time() - 600;
$known = fn (array $o, string $n): string => $event('customer.subscription.updated', ['id' => "sub_{$n}", 'status' => 'active', 'metadata' => ['order' => $o['ref']]]);
$clean();
$ended = [];
[$a, $b] = [$renewal(12), $renewal(10)];
$known($a, 'A');
$said = [$at('checkout.session.completed', $month($b, 'B'), $t), $at('checkout.session.completed', $month($b, 'B'), $t), $at('checkout.session.completed', $month($a, 'A'), $t + 60), $ended, $subs()];
check($said === ['credited', 'already', 'credited', ['sub_B'], ['sub_A' => 'active', 'sub_B' => 'ended']], 'a renewal known of, whose payment is not, waits for it, also when its order was closed meanwhile', $said);
$clean();
$ended = [];
[$a, $b] = [$renewal(10), $renewal(12)];
$d = ['id' => 'dp_1', 'payment_intent' => 'pi_A', 'amount' => (int)$a['pence'], 'currency' => 'gbp', 'metadata' => ['order' => $a['ref']]];
$event('charge.dispute.created', ['status' => 'needs_response'] + $d);
$event('charge.dispute.closed', ['status' => 'won'] + $d);
$known($a, 'A');
$said = [$at('checkout.session.completed', $month($b, 'B'), $t + 60), $at('checkout.session.completed', $month($a, 'A'), $t), $ended, $subs()];
check($said === ['credited', 'already', ['sub_A'], $one], 'and one that was only heard of through a dispute does not end the one paid for last', $said);
[$a, $b] = $start();
$said = [$event('checkout.session.completed', ['payment_status' => 'unpaid'] + $month($a, 'A')), $known($a, 'A'), $event('checkout.session.async_payment_failed', ['payment_status' => 'unpaid'] + $month($a, 'A')), $event('checkout.session.completed', $month($b, 'B')), $ended, $subs()];
check([$row($a)['state'], ...array_slice($said, 3)] === ['failed', 'credited', ['sub_A'], $one], 'one whose first payment failed goes when another is paid', $said);
$past = strtotime(date('Y-m-01')) - 86400;                     // some day last month
$clean();
spend_limit_set(2, 1300);
$b = $order(12, ['provider' => 'stripe']);
$old($b);
$a = $order(12, ['provider' => 'stripe']);
$said = [$event('checkout.session.completed', $card($a)), $at('checkout.session.completed', ['id' => 'cs_2', 'payment_intent' => 'pi_2'] + $card($b), $past), store_spent(2), store_spent(2, $past)];
check($said === ['credited', 'credited', 1199, 1199], 'a payment made last month and heard of now takes nothing from this month\'s limit', $said);
$clean();
spend_limit_set(2, 1300);
$b = $order(12, ['provider' => 'stripe']);
$old($b);
$a = $order(12, ['provider' => 'stripe']);
$said = [$at('checkout.session.completed', $card($a), $past), $at('checkout.session.completed', ['id' => 'cs_2', 'payment_intent' => 'pi_2'] + $card($b), $past), store_spent(2)];
check($said === ['credited', 'held', 0], 'but is held to the limit of the month it was made in', $said);
$mark = fn (): int => (int)$db->value("SELECT COUNT(*) FROM `v3_perks` WHERE `userid` = 2 AND `perk` = 'patron'");
$clean();
$o = $order(2, ['provider' => 'stripe']);
$said = [$breaks('v3_perks', "NEW.`perk` = 'patron'", fn (): string => $event('checkout.session.completed', $card($o))), $row($o)['state'], $mark(), $event('checkout.session.completed', $card($o)), $mark()];
check($said === ['broke', 'paid', 0, 'already', 1], 'a supporter\'s mark that was missed is there when the news comes again', $said);
$given = fn (): string => $event('charge.refunded', ['amount_refunded' => 499, 'refunded' => true] + $claim($o));
$said = [$given(), $mark(), perk_set(2, 'patron', '1'), $mark(), $given(), $mark()];              // put back by hand: as if the refund had broken off before it
check([$said[1], $said[3], $said[4], $said[5]] === [0, 1, 'already', 0], 'and gone when that of a refund does', $said);

// ---- what staff read
$clean();
[$a, $b, $c] = [$order(10), $order(11), $order(12)];
$pay($a);
$pass_days(20);
$pay($b);
$pay($c);
$back($a, 'Refunded', 'R');
check($row($a)['missing'] === '5 days of membership', 'days used up are counted in the tier of today, also after a second move up', [$row($a)['missing'], $row($a)['given']]);
$clean();
[$a, $b] = [$order(10), $order(12)];
$pay($a);
$pass_days(30);
$back($a, 'Reversed', 'V');
$db->transaction(fn () => member_add(2, 2, 30));
$back($a, 'Canceled_Reversal', 'C');
$pay($b);
$back($a, 'Refunded', 'R');
check($row($a)['missing'] === '8 days of membership' && $holds() === [45, 3], 'also when they came out in a dispute between the two', [$row($a)['missing'], $row($a)['given'], $holds()]);
$clean();
[$a, $b] = [$order(12), $order(10)];
$pay($a);
$pass_days(30);
$pay($b);
$said = [$back($a, 'Reversed', 'V'), $holds(), $back($a, 'Canceled_Reversal', 'C'), $holds(), $back($a, 'Refunded', 'R'), $holds(), $row($a)['missing']];
check($said === ['disputed', [30, 1], 'restored', [30, 1], 'refunded', [30, 1], '30 days of membership'], 'a dearer month that ran out takes nothing from a cheaper one bought after it', $said);
$clean();
[$a, $b] = [$order(11), $order(12)];
$pay($a);
$pass_days(30);
$db->transaction(fn () => member_add(2, 1, 30));
$pay($b);
$back($a, 'Refunded', 'R');
check($holds() === [38, 3] && $row($a)['missing'] === '15 days of membership', 'nor from free days of a cheaper tier that were moved up since', [$holds(), $row($a)]);
$held = function () use ($clean, $dropped, $order, $pay): array {
    $clean();
    $o = $dropped(30);
    $pay($order(30));
    $pay($o);
    return $o;
};
$o = $held();
store_log((int)$o['id'], 'Looked at and settled by staff (1).');
$db->run("UPDATE `v4_orders` SET `look` = '' WHERE `id` = ?", [$o['id']]);
$said = [];
foreach (['Reversed', 'Canceled_Reversal', 'Reversed', 'Canceled_Reversal'] as $i => $what) {
    $back($o, $what, "V{$i}");
    $said[] = $row($o)['look'];
}
check(str_starts_with($said[1], 'The dispute is over') && str_contains($said[2], 'end that code') && !str_contains($said[2], 'The dispute is over') && $said[3] === $said[1], 'a second dispute takes away what staff were told at the end of the first', $said);
$o = $held();
$pay($o, ['txn_id' => 'AGAIN']);
$back($o, 'Refunded', 'RP', ['mc_gross' => '-1.00']);
$back($o, 'Refunded', 'RX', ['mc_currency' => 'USD']);
$gone = !str_contains($row($o)['look'], MCC_STORE_HELD);
$said = [$gone, $back($o, 'Reversed', 'V'), $back($o, 'Canceled_Reversal', 'C'), $row($o)['look']];
check($gone && str_starts_with($said[3], MCC_STORE_HELD), 'and a note that only made room for newer ones was not dealt with', $said);
$clean();
echo "store done\n";
exit($bad ? 1 : 0);
