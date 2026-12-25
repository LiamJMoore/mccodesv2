<?php
/** The store from the inside: what is sent to Stripe, renewals, disputes, PayPal, codes, limits and the daily job. Stripe and PayPal are stand-ins; nothing leaves the machine. Run by tests/v4/patron.py. */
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
$set = array_column($db->all('SELECT `conf_name`, `conf_value` FROM `settings`'), 'conf_value', 'conf_name');
$_SESSION = [];
$_CONFIG['stripe_secret'] = 'sk_test_x';
$_CONFIG['stripe_webhook_secret'] = 'whsec_x';
$bad = 0;
function check(bool $ok, string $what, mixed $detail = ''): void
{
    global $bad;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok ? '' : "\n      " . json_encode($detail, JSON_PARTIAL_OUTPUT_ON_ERROR)) . "\n";
    $bad += $ok ? 0 : 1;
}

$sent = [];
$GLOBALS['mcc_store_http'] = function (string $path, array $fields, string $method = 'POST') use (&$sent): array {
    $sent[] = [$method, $path, $fields];
    return [200, $path === 'checkout/sessions' ? ['id' => 'cs_' . count($sent) . bin2hex(random_bytes(3)), 'url' => 'https://checkout.stripe.com/c/x'] : ['id' => 'x']];
};
$set['paypal'] = 'owner@game.test';
$set['store_paypal'] = '1';
$asked = 0;
$answer = 'VERIFIED';
$GLOBALS['mcc_paypal_http'] = function (string $ask) use (&$asked, &$answer): string {
    $asked++;
    return $answer;
};
$pay = fn (array $o, array $change = []): string => paypal_handle(http_build_query($change + ['payment_status' => 'Completed', 'txn_id' => 'T' . $o['ref'], 'receiver_email' => 'owner@game.test', 'mc_currency' => 'GBP', 'mc_gross' => number_format((int)$o['pence'] / 100, 2, '.', ''), 'custom' => $o['ref']]));
if (($argv[1] ?? '') === 'pay') {          // one of several copies of this script delivering the same message at once
    echo $pay($db->row('SELECT * FROM `v4_orders` WHERE `id` = ?', [(int)$argv[2]]));
    exit;
}

$me = function (int $id = 2) use ($db): array {
    $GLOBALS['mcc_perks_stale'][$id] = true;
    unset($GLOBALS['mcc_tier'][$id]);
    return array_map('intval', $db->row('SELECT `crystals`, `donatordays` AS `days` FROM `users` WHERE `userid` = ?', [$id])) + ['tier' => member_tier($id)];
};
$clean = function () use ($db): void {
    foreach (['v4_orders', 'v4_order_log', 'v4_subs', 'v4_tokens', 'v4_spend_limits', 'v4_first_buys', 'v4_codes', 'v4_code_uses', 'v4_store_calls', 'v3_perks', 'v3_perk_uses', 'v4_paypal', 'events'] as $t) {
        $db->run("DELETE FROM `{$t}`");
    }
    $db->run('UPDATE `users` SET `crystals` = 0, `donatordays` = 0, `money` = 0');
    $GLOBALS['mcc_perks_stale'] = [2 => true, 3 => true];
};
$order = fn (int $good, array $o = [], int $buyer = 2): array|string => store_order($buyer, $good, $o + ['currency' => 'gbp', 'agreed' => true]);
$row = fn (int $id): array => $db->row('SELECT * FROM `v4_orders` WHERE `id` = ?', [$id]);
$event = fn (string $type, array $o, int $at = 0): string => store_handle_event(['id' => 'evt', 'type' => $type, 'created' => $at ?: time(), 'data' => ['object' => $o]]);
$done = fn (array $o, array $more = []): array => $more + ['id' => $o['session_ref'], 'payment_status' => 'paid', 'payment_intent' => 'pi_' . $o['id'], 'customer' => 'cus_2', 'amount_total' => (int)$o['pence'], 'currency' => $o['currency'], 'metadata' => ['order' => $o['ref']]];
$set['store_first_bonus'] = '0';

// ---- what Stripe is asked for
$clean();
$o = $order(2);
$url = store_checkout($o, 'https://game.example');
$f = $sent[0][2];
check($url === 'https://checkout.stripe.com/c/x' && $f['mode'] === 'payment' && $f['line_items'][0]['price_data']['unit_amount'] === 499 && $f['line_items'][0]['price_data']['currency'] === 'gbp' && $f['metadata'] === ['order' => $o['ref']]
    && $f['success_url'] === 'https://game.example/purchases.php?o=' . $o['ref'], 'Stripe is asked for the price on the order, tagged with the order', $f);
$GLOBALS['hold'] = $GLOBALS['mcc_store_http'];
$GLOBALS['mcc_store_http'] = fn (): array => [401, ['error' => ['message' => 'bad key']]];
$x = $order(2);
check(store_checkout($x, 'https://game.example') === null && $row((int)$x['id'])['state'] === 'dropped', 'if Stripe refuses, no address is returned and the order is closed');
$GLOBALS['mcc_store_http'] = fn (): array => [200, ['url' => 'javascript:alert(1)']];
check(store_checkout($order(2), 'https://game.example') === null, 'only an https address is ever followed');
$GLOBALS['mcc_store_http'] = $GLOBALS['hold'];

// ---- slow, out of order, and too late
$o = $row((int)$o['id']);
check($event('checkout.session.completed', $done($o, ['payment_status' => 'unpaid'])) === 'unpaid' && $me()['crystals'] === 0 && $event('checkout.session.async_payment_succeeded', $done($o)) === 'credited' && $me()['crystals'] === 135, 'a slow payment is credited when it clears');
check($event('checkout.session.expired', $done($o)) === 'already' && $event('checkout.session.async_payment_failed', $done($o)) === 'already' && $row((int)$o['id'])['state'] === 'paid', 'late news that the page ran out does not undo a paid order');
$o = $order(1);
store_drop(2, $o['ref']);
check($row((int)$o['id'])['state'] === 'dropped' && $event('checkout.session.completed', $done(['session_ref' => 'cs_other'] + $row((int)$o['id']))) === 'credited' && $me()['crystals'] === 185, 'an order that was dropped is still delivered if the money was taken');
check($event('checkout.session.completed', $done($row((int)$o['id']), ['id' => 'cs_somebody_else'])) === 'unknown', 'another checkout cannot claim an order that has one of its own');

// ---- refund before payment, dispute and its end
$o = $order(1);
check($event('charge.refunded', ['id' => 'ch', 'amount' => 199, 'amount_refunded' => 199, 'refunded' => true, 'metadata' => ['order' => $o['ref']]]) === 'refunded' && $event('checkout.session.completed', $done(['session_ref' => 'cs_r'] + $o)) === 'refunded' && $me()['crystals'] === 185, 'a refund that arrives before its payment means nothing is delivered');
$clean();
$o = $order(33);
$event('checkout.session.completed', $done(['session_ref' => 'cs_d'] + $o));
$had = [$me(), tokens_of(2), patron_has(2, 'bay')];
$db->run('UPDATE `users` SET `crystals` = 10 WHERE `userid` = 2');
token_use(2, 'refill', 4);
$d = ['id' => 'dp', 'payment_intent' => 'pi_' . $o['id'], 'amount' => 799, 'status' => 'needs_response'];
check($event('charge.dispute.created', $d) === 'disputed' && $me()['crystals'] === 0 && tokens_of(2) === ['refill' => 0, 'hours' => 0] && patron_has(2, 'bay') === '' && $had[0]['crystals'] === 60 && $had[1] === ['refill' => 6, 'hours' => 30], 'a dispute takes back what is left of a kit and stops at nothing', [$had, $me(), tokens_of(2)]);
$r = $row((int)$o['id']);
check($r['missing'] === '50 gold, 4 refills' && $r['look'] !== '' && (int)$db->value("SELECT COUNT(*) FROM `events` WHERE `evUSER` = 1 AND `evTEXT` LIKE 'Store:%'") > 0, 'what had been used is written down, and staff are told', $r['missing']);
check($event('charge.dispute.created', $d) === 'already' && $event('charge.dispute.closed', ['status' => 'won'] + $d) === 'restored' && $me()['crystals'] === 10 && tokens_of(2)['refill'] === 2 && tokens_of(2)['hours'] === 30 && patron_has(2, 'bay') === 'own'
    && $event('charge.dispute.closed', ['status' => 'won'] + $d) === 'already' && $me()['crystals'] === 10, 'a dispute the owner wins gives back exactly what was taken, once', [$me(), tokens_of(2)]);
check($event('charge.refunded', ['id' => 'ch', 'payment_intent' => 'pi_' . $o['id'], 'amount' => 799, 'amount_refunded' => 300, 'refunded' => false]) === 'noted' && $me()['crystals'] === 10 && (int)$row((int)$o['id'])['refunded_pence'] === 300 && $event('charge.refunded', ['id' => 'ch', 'payment_intent' => 'pi_nobody', 'amount' => 1, 'amount_refunded' => 1]) === 'unknown', 'part of a refund takes nothing by itself; staff decide');

// ---- membership: changing tier, renewing, failing, ending
$clean();
$o = $order(10);
$event('checkout.session.completed', $done(['session_ref' => 'cs_m1'] + $o));
check($me() === ['crystals' => 0, 'days' => 30, 'tier' => 1] && patron_has(2, 'stall') === 'lent' && patron_has(2, 'bay') === '', 'thirty days as a Regular, with what a Regular is lent', $me());
$says = member_would(1, 30, 3, 30);
$o = $order(12, ['renew' => true]);
store_checkout($o, 'https://game.example');
$o = $row((int)$o['id']);
$f = end($sent)[2];
check($f['mode'] === 'subscription' && $f['line_items'][0]['price_data']['recurring'] === ['interval' => 'month'] && $f['subscription_data']['metadata'] === ['order' => $o['ref']], 'renewing by the month asks Stripe for a subscription at the price on the order');
check($event('invoice.paid', ['id' => 'in_1', 'subscription' => 'sub_1', 'billing_reason' => 'subscription_create', 'amount_paid' => 1199, 'currency' => 'gbp', 'subscription_details' => ['metadata' => ['order' => $o['ref']]]]) === 'noted' && $me()['days'] === 30, 'the first invoice, even when it comes before the checkout, credits nothing by itself');
check($event('checkout.session.completed', $done($o, ['subscription' => 'sub_1', 'invoice' => 'in_1'])) === 'credited' && $me()['tier'] === 3 && $me()['days'] === $says['days'] && $says['days'] === 38 && member_sub(2)['sub'] === 'sub_1', 'moving up changes the unused days at what they are worth, as it said it would', [$me(), $says]);
$new = ['id' => 'in_2', 'billing_reason' => 'subscription_cycle', 'amount_paid' => 1199, 'currency' => 'gbp', 'customer' => 'cus_2', 'parent' => ['subscription_details' => ['subscription' => 'sub_1', 'metadata' => []]], 'lines' => ['data' => [['period' => ['end' => time() + 61 * 86400]]]]];
check($event('invoice.payment_failed', $new) === 'noted' && member_sub(2)['state'] === 'late' && $me()['days'] === 38 && $event('invoice.payment_failed', $new) === 'already', 'a refused renewal is told once, and takes nothing away');
check($event('invoice.paid', $new) === 'credited' && $event('invoice.paid', $new) === 'already' && $event('invoice.payment_failed', $new) === 'already' && $me()['days'] === 38 + MCC_RENEWAL_DAYS && member_sub(2)['state'] === 'active' && (int)member_sub(2)['period_end'] > time() + 60 * 86400, 'the renewal that then goes through is credited once, and old news of the refusal changes nothing', $me());
check($event('invoice.paid', ['id' => 'in_3', 'amount_paid' => 1] + $new) === 'mismatch' && $event('invoice.paid', ['id' => 'in_4', 'parent' => ['subscription_details' => ['subscription' => 'sub_unknown']]] + $new) === 'unknown' && $me()['days'] === 69, 'a renewal for the wrong sum, or of nothing known, credits nothing');
$db->run('UPDATE `v4_goods_prices` SET `pence` = 1999 WHERE `good` = 12');
check($event('invoice.paid', ['id' => 'in_5'] + $new) === 'credited', 'a renewal keeps the price that was agreed, whatever the catalogue says now');
$db->run("UPDATE `v4_goods_prices` SET `pence` = 1199 WHERE `good` = 12 AND `currency` = 'gbp'");
$last = $db->row("SELECT * FROM `v4_orders` WHERE `invoice_ref` = 'in_5'");
check($event('charge.refunded', ['id' => 'ch', 'invoice' => 'in_5', 'amount' => 1199, 'amount_refunded' => 1199, 'refunded' => true]) === 'refunded' && $me()['days'] === 69, 'refunding one renewal takes back that month only', [$me(), $last['title']]);
check(member_stop(3, 'sub_1', true) !== null && member_stop(2, 'sub_1', true) === null && end($sent)[1] === 'subscriptions/sub_1' && end($sent)[2] === ['cancel_at_period_end' => 'true'] && (int)member_sub(2)['stopping'] === 1 && $me()['days'] === 69, 'one press stops it renewing, only for the player it belongs to, and the days stay');
$GLOBALS['mcc_store_http'] = fn (): array => [0, []];
check(str_contains((string)member_stop(2, 'sub_1', true), 'Staff have been told'), 'if Stripe does not answer, the player is not told it has stopped');
$GLOBALS['mcc_store_http'] = $GLOBALS['hold'];
$sub = ['id' => 'sub_1', 'status' => 'active', 'cancel_at_period_end' => false, 'items' => ['data' => [['current_period_end' => time() + 2 * 86400]]]];
check($event('customer.subscription.updated', $sub, 2000) === 'noted' && (int)member_sub(2)['stopping'] === 0 && $event('customer.subscription.updated', ['cancel_at_period_end' => true] + $sub, 1000) === 'already' && (int)member_sub(2)['stopping'] === 0, 'older news about a renewal does not overwrite newer');
$db->run('DELETE FROM `events`');
patron_daily();
patron_daily();
check((int)$db->value("SELECT COUNT(*) FROM `events` WHERE `evUSER` = 2 AND `evTEXT` LIKE '%renews on%11.99%purchases.php%'") === 1, 'a reminder with the date, the price and the way out comes once, before the renewal');
$o = $order(11, ['renew' => true]);
store_checkout($o, 'https://game.example');
$o = $row((int)$o['id']);
$event('checkout.session.completed', $done($o, ['subscription' => 'sub_2']));
check(end($sent)[0] === 'DELETE' && end($sent)[1] === 'subscriptions/sub_1' && member_sub(2)['sub'] === 'sub_2' && (int)$db->value("SELECT COUNT(*) FROM `v4_subs` WHERE `state` <> 'ended'") === 1 && $me()['tier'] === 3, 'a new renewal ends the old one, so nobody pays for two');
check($event('customer.subscription.updated', $sub, 9000) === 'already' && $event('customer.subscription.deleted', ['id' => 'sub_2', 'status' => 'canceled']) === 'noted' && member_sub(2) === null && $me()['days'] > 60, 'an ended renewal stays ended, and the days already paid for stay');
// two payment pages open at once: the first to be opened is paid last
[$one, $two] = array_map(function (int $good) use ($order, $row): array {
    $o = $order($good, ['renew' => true]);
    store_checkout($o, 'https://game.example');
    $db = $GLOBALS['db'];
    $db->run('UPDATE `v4_orders` SET `session_ref` = ? WHERE `id` = ?', ['cs_tab' . $good, $o['id']]);
    return $row((int)$o['id']);
}, [10, 11]);
$event('checkout.session.completed', $done($two, ['subscription' => 'sub_b']));
$db->run('UPDATE `v4_orders` SET `paid_at` = `paid_at` - 60 WHERE `id` = ?', [$two['id']]);
$event('checkout.session.completed', $done($one, ['subscription' => 'sub_a']));
check(end($sent)[0] === 'DELETE' && end($sent)[1] === 'subscriptions/sub_b' && member_sub(2)['sub'] === 'sub_a', 'the renewal that was paid last is the one that stays, whichever was ordered first', end($sent));
$n = count($sent);
check($event('checkout.session.completed', $done($two, ['subscription' => 'sub_b'])) === 'already' && count($sent) === $n && member_sub(2)['sub'] === 'sub_a', 'and hearing of the other again does not end it', array_slice($sent, $n));
$event('customer.subscription.deleted', ['id' => 'sub_a', 'status' => 'canceled']);
$db->run('UPDATE `users` SET `donatordays` = 0 WHERE `userid` = 2');
patron_daily();
check($me()['tier'] === 0 && patron_has(2, 'bay') === '' && $db->value("SELECT 1 FROM `v3_perks` WHERE `userid` = 2 AND `perk` = 'member'") === null, 'when the days run out, so does the tier and what it lent');

// ---- kits
$clean();
$db->run('UPDATE `users` SET `crystals` = 500 WHERE `userid` = 2');
check(upgrade_buy(2, 'bay') === null && upgrade_buy(2, 'bay') !== null && upgrade_buy(2, 'nothing') !== null && $me()['crystals'] === 380, 'an upgrade is bought once');
$q = store_quote(2, store_goods()[33], 'gbp');
check(is_array($q) && $q['pence'] < 799 && count($q['off']) === 1 && !isset($q['contents']['up']), 'a kit costs less when part of it is owned, and says so', $q);
$o = $order(33);
check((int)$o['pence'] === $q['pence'] && str_contains($o['off_why'], 'another bay') && is_string($order(33)), 'the order holds the lower price and why, and the limit of one counts an order that is open');
$g = $order(33, ['receiver' => 3], 2);
check(is_array($g) && (int)$g['pence'] === 799, 'a gift says nothing about what the other player owns');
perk_set(3, 'up:bay', '1');
$event('checkout.session.completed', $done(['session_ref' => 'cs_g'] + $g));
check($me(3)['crystals'] === 60 + 60, 'something lasting they had already arrives as crystals instead', $me(3));

// ---- what the company upgrades do
$clean();
$db->run('DELETE FROM `v4_firms`');
$db->run("UPDATE `users` SET `level` = 60, `money` = 5000000, `bankmoney` = -1 WHERE `userid` IN (2, 3)");
$firm = [2 => (int)firm_open(2, 'garage', 'Spare Parts')['id'], 3 => (int)firm_open(3, 'garage', 'Other Parts')['id']];
$db->run('UPDATE `v4_firms` SET `till` = 900000, `tended` = `tended` - 3');
$f = firm_get($firm[2]);
$room = firm_store_room($f);
perk_set(2, 'up:till', '1');
perk_set(2, 'up:collect', '1');
$GLOBALS['mcc_perks_stale'][2] = true;
check($room > 0 && abs(firm_store_room($f) / $room - 1.5) < 0.05 && firm_store_room(firm_get($firm[3])) === $room, 'the storeroom that was paid for holds half as much again, and only for whoever paid', [$room, firm_store_room($f)]);
$cash = (int)$db->value('SELECT `money` FROM `users` WHERE `userid` = 2');
$keep = firm_reserve($firm[2]) + MCC_COLLECT_LEAVES * firm_gross($f);
patron_daily();
patron_daily();
$after = firm_get($firm[2]);
check($after['till'] === $keep && (int)$db->value('SELECT `money` FROM `users` WHERE `userid` = 2') === $cash + 900000 - $keep && $after['tended'] === $f['tended'] && firm_get($firm[3])['till'] === 900000, 'the collector brings what a company can spare, once, leaves two days in the till, and does not count as looking in', [$after['till'], $keep]);
$db->run('UPDATE `users` SET `bankmoney` = 0 WHERE `userid` = 2');
$db->run('UPDATE `v4_firms` SET `till` = ? WHERE `id` = ?', [$keep + 500, $firm[2]]);
$db->run('INSERT INTO `v4_firm_owed` (`firm`, `userid`, `amount`) VALUES (?, 3, 10)', [$firm[2]]);
check(patron_collect($firm[2], 2) === null && patron_collect($firm[2], 3) === null, 'nothing is taken while somebody is owed wages, or for anybody but the owner');
$db->run('DELETE FROM `v4_firm_owed`');
check((patron_collect($firm[2], 2)['paid'] ?? 0) === 500 && (int)$db->value('SELECT `bankmoney` FROM `users` WHERE `userid` = 2') === 500, 'with an account at the bank it is paid in there');

// ---- first purchase, limits
$clean();
$set['store_first_bonus'] = '30';
foreach ([1, 1] as $i => $good) {
    $event('checkout.session.completed', $done(['session_ref' => "cs_f{$i}"] + $order($good)));
}
check($me()['crystals'] === 130, 'the first purchase brings something extra, and the second does not', $me());
$clean();
check(is_array($order(5)) && is_array($order(5)) === true && is_string($order(1)), 'nobody can go over the owner\'s ceiling, and open orders count');
$clean();
check(spend_limit_set(2, 500) === 'set' && is_array($order(1)) && is_string($order(3)) && spend_limit_set(2, 5000) === 'waits' && spend_limit(2)['pence'] === 500 && spend_limit(2, time() + 86401)['pence'] === 5000 && spend_limit_set(2, null) === 'waits' && spend_limit_set(2, 100) === 'set' && spend_limit(2, time() + 90000)['pence'] === 100, 'a limit goes down at once and up after a day');
$clean();
check(is_string($order(2, ['pence' => 1])) && is_string($order(2, ['agreed' => false])) && is_string($order(2, ['currency' => 'usd'])) && is_string($order(2, ['currency' => 'xxx'])) && is_string($order(999)) && (int)$db->value('SELECT COUNT(*) FROM `v4_orders`') === 0, 'a made-up price, an unticked box, a currency not taken or a pack not sold makes no order');

// ---- codes
code_make_off(1, 'autumn 20', 20, 1, 0);
$o = $order(2, ['code' => 'AUTUMN20']);
check((int)$o['pence'] === 400 && is_string($order(2, ['code' => 'AUTUMN20'])) && is_string($order(2, ['code' => 'AUTUMN20'], 3)) && is_string($order(10, ['code' => 'AUTUMN20', 'renew' => true])) && is_string($order(2, ['code' => 'NOPE1'])), 'a discount code works once for each player, as many times as the owner said, and not on a renewal', $o);
check(code_make_off(1, 'AUTUMN20', 5, 1, 0) !== null && code_make_off(1, 'xx', 5, 1, 0) !== null && code_make_off(1, 'FREE', 100, 1, 0) !== null, 'the same code twice, a short one, or everything for nothing is refused');
$clean();
$o = $order(2, ['as_code' => true]);
$event('checkout.session.completed', $done(['session_ref' => 'cs_c'] + $o));
$code = json_decode($row((int)$o['id'])['given'], true)['as_code'];
check($me()['crystals'] === 30 && is_array(code_redeem(3, code_show($code))) && $me(3)['crystals'] === 135 && is_string(code_redeem(3, $code)) && is_string(code_redeem(2, $code)), 'a gift code gives its pack to the first who types it');
check($event('charge.refunded', ['id' => 'ch', 'payment_intent' => 'pi_' . $o['id'], 'amount' => 499, 'amount_refunded' => 499, 'refunded' => true]) === 'refunded' && $me(3)['crystals'] === 135 && str_contains($row((int)$o['id'])['missing'], 'used by player 3'), 'refunding a code somebody else has used is left to staff');

// ---- the pass
$clean();
$o = $order(20);
$event('checkout.session.completed', $done(['session_ref' => 'cs_p'] + $o));
$pass = pass_item();
$has = fn (int $u): int => (int)$db->value('SELECT COALESCE(SUM(`inv_qty`), 0) FROM `inventory` WHERE `inv_userid` = ? AND `inv_itemid` = ?', [$u, $pass]);
check($has(2) === 1 && $me()['days'] === 0 && pass_item() === $pass, 'a pass is an item in the bag, not days');
item_take(2, $pass, 1);
item_add(3, $pass, 1);
check($event('charge.refunded', ['id' => 'ch', 'payment_intent' => 'pi_' . $o['id'], 'amount' => 349, 'amount_refunded' => 349, 'refunded' => true]) === 'refunded' && $has(3) === 1 && str_contains($row((int)$o['id'])['missing'], '1 membership pass'), 'a pass that was sold stays with the player who bought it, and staff are told');
$db->run('DELETE FROM `inventory` WHERE `inv_itemid` = ?', [$pass]);

// ---- standing and the goal
$clean();
foreach (['goal' => '1000', 'goal_met' => '', 'goal_until' => '0', 'goal_now' => '', 'goal_kind' => 'crime_pay', 'goal_percent' => '10', 'goal_hours' => '72'] as $k => $v) {
    store_opt_save($k, $v);
}
$event('checkout.session.completed', $done(['session_ref' => 'cs_g1'] + $order(2)));
$one = goal_state();
$two = $event('checkout.session.completed', $done(['session_ref' => 'cs_g2'] + $order(4)));
$GLOBALS['mcc_perks_stale'][2] = true;
check($one['percent'] === 49 && !$one['on'] && goal_state()['on'] && goal_state()['percent'] === 100 && bonus_percent(3, 'crime_pay') - bonus_percent(3, 'job_pay') >= 10, 'when the month\'s costs are met, everybody gets the bonus, payers and not', [$one, goal_state(), bonus_percent(3, 'crime_pay')]);
$html = perk_name(2, 'player1');
perk_set(2, 'mark_hidden', '1');
check(str_contains($html, 'mark-s') && !str_contains(perk_name(2, 'player1'), 'mark-s') && !preg_match('/\d+\.\d\d/', strip_tags($html)), 'a mark shows beside the name, never a sum, and can be hidden');
foreach (['goal' => '0', 'goal_met' => '', 'goal_until' => '0', 'goal_now' => ''] as $k => $v) {
    store_opt_save($k, $v);
}

// ---- owner's warnings and the dial
$g = store_goods(true);
check(store_warnings($g, ['gbp', 'usd', 'eur']) === [], 'the catalogue as it comes has a fair ladder in every currency', store_warnings($g, ['gbp', 'usd', 'eur']));
$g[4]['prices']['gbp'] = 2999;
$g[36]['prices']['gbp'] = 9999;
$w = store_warnings($g, ['gbp']);
check(count($w) === 2 && str_contains($w[0], 'A hat box') && str_contains($w[1], 'The works'), 'a bigger pack at worse value, and a kit dearer than its parts, are pointed out', $w);
$a = patron_ahead(patron_limits());
check($a['days'] > 5 && $a['days'] < 15 && patron_ahead(array_map(fn (): int => 0, patron_limits()))['days'] < 3 && patron_ahead(['brave' => 10] + patron_limits())['days'] > $a['days'] + 10, 'the dial follows the limits', $a);
check(rush_price(120) === 0 && rush_price(121) === 1 && rush_price(3600) === 3 && rush_price(86400) === 30 && rush_price(7200) < 2 * rush_price(3600) + 1, 'finishing now costs by the time left, and nothing at the very end');

// ---- PayPal, with the same orders
$clean();
$set['store_first_bonus'] = '0';
$o = $order(2, ['provider' => 'paypal']);
$db->run('UPDATE `users` SET `crystals` = 0 WHERE `userid` = 2');
$asked = 0;
foreach ([
    'a payment that is still pending' => [['payment_status' => 'Pending'], 'not completed'], 'a payment to another account' => [['receiver_email' => 'thief@game.test'], 'paid to somebody else'],
    'a payment in another currency' => [['mc_currency' => 'JPY'], 'wrong currency'], 'a payment of one penny' => [['mc_gross' => '0.01'], 'wrong amount'], 'a payment for no order' => [['custom' => 'x'], 'no such order'],
    'a message with no transaction' => [['txn_id' => ''], 'no transaction id']] as $what => [$change, $said]) {
    check(($got = $pay($o, $change)) === $said && $me()['crystals'] === 0, "PayPal: {$what} credits nothing", $got);
}
check($asked === 0 && paypal_handle('txn_id=A&txn_id=B') === 'malformed', 'PayPal: none of those made the game call PayPal, and a field given twice is turned away');
$answer = 'INVALID';
$x = $pay($o);
$answer = 'gateway error';
check($x === 'not from PayPal' && $pay($o) === 'retry' && $me()['crystals'] === 0, 'PayPal: a message PayPal does not know, or cannot be asked about, credits nothing');
$answer = 'VERIFIED';
check($pay($o) === 'credited' && $pay($o) === 'already credited' && $me()['crystals'] === 135 && $pay($o, ['txn_id' => 'SECOND']) === 'paid twice' && $me()['crystals'] === 135 && $row((int)$o['id'])['pay_ref'] === 'T' . $o['ref'], 'PayPal: a good payment is credited once, and paying twice is flagged for a refund');
check($pay($o, ['payment_status' => 'Refunded', 'txn_id' => 'R1', 'parent_txn_id' => 'T' . $o['ref'], 'mc_gross' => '-4.99']) === 'refunded' && $me()['crystals'] === 0, 'PayPal: a refund takes back what is left');
$x = $order(2);
check($pay($x) === 'no such order' && is_string($order(10, ['provider' => 'paypal', 'renew' => true])), 'PayPal: it cannot pay a Stripe order or a renewing membership');

$clean();
$x = $order(2, ['provider' => 'paypal']);
echo "order {$x['id']}\n";
exit($bad ? 1 : 0);
