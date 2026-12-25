<?php
declare(strict_types=1);

/**
 * LMCodes: talking to Stripe. Sending a player to pay, and acting on what Stripe says happened.
 *
 * Every message is signed; stripe_webhook.php checks that before anything here sees it. Messages can come twice, all at
 * once, or in the wrong order, so each one is written to stand alone: an order is credited once by its own state, a refund
 * that arrives before its payment stops the payment being delivered, and news about a renewal older than what is known
 * already is left alone.
 *
 * Stripe moved a few fields between versions of its API, and a webhook speaks the version the endpoint was made with, so
 * where a subscription's number, its order and its dates are kept is looked for in both places.
 */
const MCC_STORE_SIGNATURE_AGE = 300;      // a webhook older than this many seconds is refused
const MCC_STORE_API = '2024-06-20';
/** What the webhook has to be told about. staff_store.php lists them for the owner. */
const MCC_STORE_EVENTS = ['checkout.session.completed', 'checkout.session.async_payment_succeeded', 'checkout.session.async_payment_failed', 'checkout.session.expired', 'invoice.paid', 'invoice.payment_failed',
    'customer.subscription.updated', 'customer.subscription.deleted', 'charge.refunded', 'charge.dispute.created', 'charge.dispute.closed'];

/** Is the key in config.php shaped like one of Stripe's own? */
function store_key_real(): bool
{
    return preg_match('/^(sk|rk)_(test|live)_\w{16,}$/', (string)store_setting('stripe_secret')) === 1;
}

/** Send a form to Stripe. Returns [http status, decoded answer]. Tests replace this with $GLOBALS['mcc_store_http']. A key that is not shaped like a real one (a development game, a test) never leaves the machine. */
function store_stripe_post(string $path, array $fields, string $method = 'POST', string $once = ''): array
{
    if (isset($GLOBALS['mcc_store_http'])) {
        return ($GLOBALS['mcc_store_http'])($path, $fields, $method);
    }
    if (!store_key_real()) {
        return [0, []];
    }
    $ch = curl_init('https://api.stripe.com/v1/' . $path);
    curl_setopt_array($ch, [CURLOPT_CUSTOMREQUEST => $method, CURLOPT_POSTFIELDS => http_build_query($fields), CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 15,
        CURLOPT_USERPWD => store_setting('stripe_secret') . ':', CURLOPT_HTTPHEADER => array_merge(['Stripe-Version: ' . MCC_STORE_API], $once !== '' ? ['Idempotency-Key: ' . $once] : [])]);
    $body = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return [$status, is_string($body) ? (json_decode($body, true) ?: []) : []];
}

/** Open Stripe's payment page for an order. Returns its address, or null if it could not be opened. */
function store_checkout(array $o, string $base_url): ?string
{
    global $db;
    if (!store_ready() || $o['state'] !== 'new') {
        return null;
    }
    $says = implode(', ', store_says(store_contents($o['contents'])));
    $price = ['currency' => $o['currency'], 'unit_amount' => (int)$o['pence'], 'product_data' => ['name' => $o['title'], 'description' => $says]];
    $meta = ['order' => $o['ref']];
    [$status, $session] = store_stripe_post('checkout/sessions', [
        'mode' => (int)$o['renews'] ? 'subscription' : 'payment',
        'success_url' => $base_url . '/purchases.php?o=' . $o['ref'],
        'cancel_url' => $base_url . '/store.php?dropped=' . $o['ref'],
        'client_reference_id' => $o['ref'],
        'metadata' => $meta,
        'expires_at' => time() + MCC_STORE_OPEN_FOR,
        'line_items' => [['quantity' => 1, 'price_data' => $price + ((int)$o['renews'] ? ['recurring' => ['interval' => 'month']] : [])]],
    ] + ((int)$o['renews'] ? ['subscription_data' => ['metadata' => $meta]] : ['payment_intent_data' => ['metadata' => $meta]]), 'POST', 'order-' . $o['ref']);
    $url = (string)($session['url'] ?? '');
    if ($status !== 200 || !str_starts_with($url, 'https://')) {
        $db->run("UPDATE `v4_orders` SET `state` = 'dropped' WHERE `id` = ? AND `state` = 'new'", [$o['id']]);
        store_log((int)$o['id'], "Stripe did not open a payment page (answer {$status}). Nothing was charged.");
        return null;
    }
    $db->run('UPDATE `v4_orders` SET `session_ref` = COALESCE(`session_ref`, ?) WHERE `id` = ?', [(string)($session['id'] ?? '') ?: null, $o['id']]);
    store_log((int)$o['id'], 'Sent to Stripe to pay.');
    return $url;
}

/**
 * Is this webhook really from Stripe? Stripe signs "timestamp.body" with the endpoint's secret and sends
 * "t=timestamp,v1=signature" in the Stripe-Signature header.
 */
function store_signature_ok(string $body, string $header, string $secret, ?int $now = null): bool
{
    if ($secret === '') {
        return false;
    }
    $t = 0;
    $given = [];
    foreach (explode(',', $header) as $part) {
        [$k, $v] = array_pad(explode('=', trim($part), 2), 2, '');
        if ($k === 't') {
            $t = (int)$v;
        } elseif ($k === 'v1') {
            $given[] = $v;
        }
    }
    if ($t <= 0 || abs(($now ?? time()) - $t) > MCC_STORE_SIGNATURE_AGE) {
        return false;
    }
    $expected = hash_hmac('sha256', $t . '.' . $body, $secret);
    foreach ($given as $sig) {
        if (hash_equals($expected, $sig)) {
            return true;
        }
    }
    return false;
}

/** A value from Stripe that is an id, or an object with one in it. */
function store_id(mixed $v): string
{
    return is_string($v) ? $v : (is_array($v) && is_string($v['id'] ?? null) ? $v['id'] : '');
}

function store_order_by(string $column, string $value): ?array
{
    global $db;
    return $value === '' ? null : $db->row("SELECT * FROM `v4_orders` WHERE `{$column}` = ? ORDER BY `id` DESC LIMIT 1", [$value]);
}

/**
 * Act on a verified event from Stripe. Returns a short word saying what was done: 'credited', 'already', 'unpaid', 'mismatch',
 * 'unknown', 'refunded', 'disputed', 'restored', 'held', 'noted', 'ignored'.
 */
function store_handle_event(array $event): string
{
    $type = (string)($event['type'] ?? '');
    $o = is_array($event['data']['object'] ?? null) ? $event['data']['object'] : [];
    $said = match ($type) {
        'checkout.session.completed', 'checkout.session.async_payment_succeeded' => stripe_paid($o, (int)($event['created'] ?? 0)),
        'checkout.session.async_payment_failed' => stripe_not_paid($o, 'failed'),
        'checkout.session.expired' => stripe_not_paid($o, 'expired'),
        'invoice.paid' => stripe_invoice($o),
        'invoice.payment_failed' => stripe_invoice_failed($o),
        'customer.subscription.updated', 'customer.subscription.deleted' => stripe_sub($o, $type === 'customer.subscription.deleted', (int)($event['created'] ?? 0)),
        'charge.refunded' => stripe_refund($o),
        'charge.dispute.created', 'charge.dispute.closed' => stripe_dispute($o, $type === 'charge.dispute.closed'),
        default => 'ignored',
    };
    store_heard('stripe', (string)($event['id'] ?? ''), $type, $said);
    return $said;
}

/** Is it the money the order asked for? If not, somebody has to look: the money may have been taken. */
function store_matches(array $order, int $pence, string $currency): bool
{
    if ($pence === (int)$order['pence'] && strtolower($currency) === $order['currency']) {
        return true;
    }
    store_flag((int)$order['id'], 'Paid ' . strtoupper(substr($currency, 0, 3)) . ' ' . number_format($pence / 100, 2) . ' but the order is for ' . strtoupper($order['currency']) . ' ' . number_format((int)$order['pence'] / 100, 2) . '. Nothing was delivered.');
    return false;
}

/** $at is when it was paid by Stripe's clock. The news may be late, or come after that of a later payment. */
function stripe_paid(array $s, int $at): string
{
    global $db;
    if (($s['payment_status'] ?? '') !== 'paid') {
        return 'unpaid';                           // a slow payment method: async_payment_succeeded comes when it clears
    }
    $order = store_order_by('ref', (string)($s['metadata']['order'] ?? $s['client_reference_id'] ?? ''));
    if ($order === null || $order['provider'] !== 'stripe' || ($order['session_ref'] !== null && $order['session_ref'] !== ($s['id'] ?? ''))) {
        if ($order !== null) {
            store_flag((int)$order['id'], 'Stripe was paid for this order in another way than it was made for (' . substr(store_id($s['payment_intent'] ?? '') ?: store_id($s['id'] ?? ''), 0, 80) . '). Nothing was delivered for that: refund it.');
        }
        return 'unknown';
    }
    if (!store_matches($order, (int)($s['amount_total'] ?? -1), (string)($s['currency'] ?? ''))) {
        return 'mismatch';
    }
    $sub = store_id($s['subscription'] ?? '');
    $said = store_credit((int)$order['id'], ['session_ref' => (string)($s['id'] ?? ''), 'pay_ref' => store_id($s['payment_intent'] ?? ''), 'invoice_ref' => store_id($s['invoice'] ?? ''), 'customer_ref' => store_id($s['customer'] ?? ''), 'sub_ref' => $sub], $at);
    store_shut_later();
    if (in_array($said, ['credited', 'already'], true)) {          // 'already': Stripe says it again when we broke off after the credit, and what follows does no harm twice
        stripe_one_renewal((int)$order['id']);
    }
    return $said;
}

/**
 * An order for a renewal has been paid. One renewal at a time: the one paid for last stays, whichever was ordered first, and any other
 * of the buyer's is ended; its unused days have been carried over. It may be this one that has to go, if we broke off after its
 * payment, or if two were paid for side by side. One whose payment has not been heard of is left until it is.
 */
function stripe_one_renewal(int $id): void
{
    global $db;
    $order = $db->row("SELECT * FROM `v4_orders` WHERE `id` = ? AND `renews` = 1 AND `state` = 'paid' AND `sub_ref` <> ''", [$id]);
    if ($order === null) {
        return;
    }
    store_sub_seen($order['sub_ref'], $order);
    $all = $db->all("SELECT `s`.`sub`, `s`.`order_id` FROM `v4_subs` AS `s` LEFT JOIN `v4_orders` AS `o` ON `o`.`id` = `s`.`order_id` WHERE `s`.`userid` = ? AND `s`.`state` <> 'ended'
        AND (`o`.`id` IS NULL OR (`o`.`paid_at` > 0 AND `o`.`sub_ref` <> '') OR `o`.`state` IN ('refunded', 'failed')) ORDER BY `o`.`paid_at` DESC, `o`.`id` DESC", [$order['buyer']]);
    foreach (array_slice($all, 1) as $old) {
        [$status] = store_stripe_post('subscriptions/' . rawurlencode($old['sub']), [], 'DELETE');
        if ($status === 200) {
            $db->run("UPDATE `v4_subs` SET `state` = 'ended' WHERE `sub` = ?", [$old['sub']]);
            store_log((int)$old['order_id'], "Ended: order {$all[0]['order_id']} took its place.");
        } else {
            store_flag((int)$old['order_id'], "The buyer changed tier in order {$all[0]['order_id']}, but Stripe did not answer when told to end this renewal ({$old['sub']}). End it in the Stripe dashboard, or they pay twice.");
        }
    }
    // a payment page for a renewal ordered before this one would take its place if it were paid now
    foreach ($db->all("SELECT `id`, `provider`, `session_ref` FROM `v4_orders` WHERE `buyer` = ? AND `renews` = 1 AND `state` = 'new' AND `id` < ?", [$order['buyer'], $id]) as $x) {
        if ($db->exec("UPDATE `v4_orders` SET `state` = 'dropped' WHERE `id` = ? AND `state` = 'new'", [$x['id']]) === 1) {
            store_log((int)$x['id'], "Closed: the buyer paid order {$id} instead.");
            store_shut_page($x);
        }
    }
}

function stripe_not_paid(array $s, string $state): string
{
    global $db;
    $order = store_order_by('ref', (string)($s['metadata']['order'] ?? $s['client_reference_id'] ?? ''));
    if ($order === null || $db->exec("UPDATE `v4_orders` SET `state` = ? WHERE `id` = ? AND `state` = 'new'", [$state, $order['id']]) !== 1) {
        return $order === null ? 'unknown' : 'already';
    }
    store_log((int)$order['id'], $state === 'failed' ? 'The payment did not go through.' : 'The payment page ran out. Nothing was charged.');
    if ($state === 'failed') {
        event_add((int)$order['buyer'], 'The payment for ' . e($order['title']) . ' did not go through, so nothing was delivered and nothing is owed.');
    }
    return 'noted';
}

/** Make the line for a renewal if there is none yet. Whichever message comes first makes it. */
function store_sub_seen(string $sub, array $order): void
{
    global $db;
    $db->run('INSERT IGNORE INTO `v4_subs` (`sub`, `userid`, `order_id`, `tier`, `pence`, `currency`, `period_end`, `started`) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        [$sub, $order['buyer'], $order['id'], store_contents($order['contents'])['tier'] ?? 1, $order['pence'], $order['currency'], strtotime('+1 month'), time()]);
}

/** The subscription an invoice is for, and the order that began it: both, or null. */
function stripe_invoice_order(array $i): ?array
{
    $in = $i['parent']['subscription_details'] ?? $i['subscription_details'] ?? [];
    $sub = store_id($i['subscription'] ?? '') ?: store_id($in['subscription'] ?? '');
    $order = store_order_by('ref', (string)($in['metadata']['order'] ?? $i['lines']['data'][0]['metadata']['order'] ?? ''));
    if ($order === null && $sub !== '') {
        global $db;
        $order = $db->row('SELECT `o`.* FROM `v4_subs` AS `s` INNER JOIN `v4_orders` AS `o` ON `o`.`id` = `s`.`order_id` WHERE `s`.`sub` = ?', [$sub]);
    }
    return $sub === '' || $order === null || (int)$order['renews'] !== 1 ? null : [$sub, $order];
}

/** A month has been paid. The first is credited by the checkout itself; each one after gets an order of its own. */
function stripe_invoice(array $i): string
{
    global $db;
    $id = (string)($i['id'] ?? '');
    $found = stripe_invoice_order($i);
    if ($id === '' || $found === null) {
        return 'unknown';
    }
    [$sub, $first] = $found;
    $pay = store_id($i['payment_intent'] ?? '') ?: store_id($i['payments']['data'][0]['payment']['payment_intent'] ?? '');
    if (($i['billing_reason'] ?? '') === 'subscription_create') {
        if (!store_matches($first, (int)($i['amount_paid'] ?? -1), (string)($i['currency'] ?? ''))) {
            return 'mismatch';
        }
        $db->run("UPDATE `v4_orders` SET `invoice_ref` = COALESCE(`invoice_ref`, ?), `pay_ref` = IF(`pay_ref` = '', ?, `pay_ref`), `customer_ref` = IF(`customer_ref` = '', ?, `customer_ref`) WHERE `id` = ?", [$id, $pay, store_id($i['customer'] ?? ''), $first['id']]);
        return 'noted';
    }
    store_sub_seen($sub, $first);
    $order = store_order_by('invoice_ref', $id);
    if ($order === null) {
        // the unique invoice number lets one of several messages make the order; the rest find it
        $made = $db->exec("INSERT IGNORE INTO `v4_orders` (`ref`, `buyer`, `receiver`, `good`, `kind`, `title`, `contents`, `currency`, `list_pence`, `pence`, `worth`, `provider`, `invoice_ref`, `sub_ref`, `renews`, `created`)
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'stripe', ?, ?, 2, ?)", [bin2hex(random_bytes(12)), $first['buyer'], $first['buyer'], $first['good'], $first['kind'], $first['title'],
            json_encode(['days' => MCC_RENEWAL_DAYS] + store_contents($first['contents'])), $first['currency'], $first['pence'], $first['pence'], $first['worth'], $id, $sub, time()]);
        $order = store_order_by('invoice_ref', $id);
        if ($made === 1) {
            store_log((int)$order['id'], "A renewal of order {$first['id']}.");
        }
    }
    if ($order['state'] === 'paid') {
        return 'already';
    }
    if (!store_matches($order, (int)($i['amount_paid'] ?? -1), (string)($i['currency'] ?? ''))) {
        return 'mismatch';
    }
    $said = store_credit((int)$order['id'], ['pay_ref' => $pay, 'customer_ref' => store_id($i['customer'] ?? ''), 'sub_ref' => $sub]);
    if ($said === 'credited') {
        $end = (int)($i['lines']['data'][0]['period']['end'] ?? 0);
        $db->run("UPDATE `v4_subs` SET `state` = IF(`state` = 'ended', 'ended', 'active'), `period_end` = GREATEST(`period_end`, ?) WHERE `sub` = ?", [$end > time() ? $end : strtotime('+1 month'), $sub]);
    }
    return $said;
}

function stripe_invoice_failed(array $i): string
{
    global $db;
    $found = stripe_invoice_order($i);
    if ($found === null || ($i['billing_reason'] ?? '') === 'subscription_create') {
        return $found === null ? 'unknown' : 'ignored';
    }
    [$sub, $first] = $found;
    store_sub_seen($sub, $first);
    // a payment that has already been credited is not undone by the news that an earlier try failed
    $paid = store_order_by('invoice_ref', (string)($i['id'] ?? ''));
    if (($paid['state'] ?? '') === 'paid' || $db->exec("UPDATE `v4_subs` SET `state` = 'late' WHERE `sub` = ? AND `state` = 'active'", [$sub]) !== 1) {
        return 'already';
    }
    store_log((int)$first['id'], 'A renewal payment failed. Stripe will try again.');
    event_add((int)$first['buyer'], "Your membership could not renew: the card was refused. You keep the days you have, and nothing else is owed. Stripe tries again by itself, or you can <a href='purchases.php#member'>stop it</a>.");
    return 'noted';
}

/** A renewal has changed: when it is due, whether it will stop, whether it is over. */
function stripe_sub(array $s, bool $ended, int $at): string
{
    global $db;
    $id = (string)($s['id'] ?? '');
    $order = store_order_by('ref', (string)($s['metadata']['order'] ?? ''));
    if ($id !== '' && $order !== null && (int)$order['renews'] === 1) {
        store_sub_seen($id, $order);
    }
    $row = $db->row('SELECT * FROM `v4_subs` WHERE `sub` = ?', [$id]);
    if ($row === null) {
        return 'unknown';
    }
    $status = (string)($s['status'] ?? '');
    $ended = $ended || in_array($status, ['canceled', 'incomplete_expired', 'unpaid'], true);
    $end = (int)($s['current_period_end'] ?? $s['items']['data'][0]['current_period_end'] ?? 0);
    // older news than what is known is left alone, and what has ended stays ended
    $n = $db->exec("UPDATE `v4_subs` SET `state` = ?, `stopping` = ?, `period_end` = IF(? > 0, ?, `period_end`), `event_at` = ? WHERE `sub` = ? AND `state` <> 'ended' AND (`event_at` <= ? OR ? = 1)",
        [$ended ? 'ended' : ($status === 'past_due' ? 'late' : 'active'), (int)(!empty($s['cancel_at_period_end']) || !empty($s['cancel_at'])), $end, $end, $at, $id, $at, (int)$ended]);
    if ($n !== 1) {
        return 'already';
    }
    if ($ended) {
        store_log((int)$row['order_id'], 'The renewal has ended.');
        event_add((int)$row['userid'], 'Your membership will not renew any more. The days you have are still yours.');
    }
    return 'noted';
}

/** The order a charge or a dispute is about. */
function stripe_charge_order(array $c, int $pence): ?array
{
    global $db;
    $order = store_order_by('pay_ref', store_id($c['payment_intent'] ?? '')) ?? store_order_by('ref', (string)($c['metadata']['order'] ?? '')) ?? store_order_by('invoice_ref', store_id($c['invoice'] ?? ''));
    if ($order === null && store_id($c['customer'] ?? '') !== '') {
        // a renewal in the newer API carries none of those: the same customer paying the same sum, if there is only one it can be. One that is known by the number of another payment is not it
        $r = $db->all("SELECT * FROM `v4_orders` WHERE `customer_ref` = ? AND `pence` = ? AND `state` = 'paid' AND (`pay_ref` = '' OR ? = '') LIMIT 2", [store_id($c['customer']), $pence, store_id($c['payment_intent'] ?? '')]);
        $order = count($r) === 1 ? $r[0] : null;
    }
    return $order;
}

/** Is this news about the payment the order was made for? If only the order's number says so, the sum and the currency must be the order's too. If not, staff are told and the order stays as it is. If so, the payment's number is kept on the order: hearing the same news again must find this one, not the next month. */
function stripe_same(array $order, array $c, string $what): bool
{
    global $db;
    $pay = store_id($c['payment_intent'] ?? '');
    if ($pay !== '' && $pay === $order['pay_ref']) {
        return true;
    }
    if (($pay === '' || $order['pay_ref'] === '') && (int)($c['amount'] ?? -1) === (int)$order['pence'] && strtolower((string)($c['currency'] ?? $order['currency'])) === $order['currency']) {
        $db->run("UPDATE `v4_orders` SET `pay_ref` = ? WHERE `id` = ? AND `pay_ref` = ''", [substr($pay, 0, 120), $order['id']]);
        return true;
    }
    store_flag((int)$order['id'], "{$what} came from Stripe for another payment than the one this order asked for (" . substr($pay ?: store_id($c['id'] ?? ''), 0, 60) . ', ' . number_format((int)($c['amount'] ?? 0) / 100, 2) . '). Nothing was changed.');
    return false;
}

function stripe_refund(array $c): string
{
    global $db;
    $back = (int)($c['amount_refunded'] ?? 0);
    $order = stripe_charge_order($c, (int)($c['amount'] ?? 0));
    if ($order === null) {
        stripe_lost('A refund', (string)($c['id'] ?? ''));
        return 'unknown';
    }
    if (!stripe_same($order, $c, 'A refund')) {
        return 'noted';
    }
    if (!empty($c['refunded']) || $back >= (int)$order['pence']) {
        return store_undo((int)$order['id'], 'refunded', 'Refunded in full.');
    }
    // part of it: how much of a pack that should cost is a judgement, so a person makes it
    return $back > 0 && $db->attempt(function () use ($db, $order, $back): bool {
        if ($db->exec('UPDATE `v4_orders` SET `refunded_pence` = ? WHERE `id` = ? AND `refunded_pence` < ?', [$back, $order['id'], $back]) !== 1) {
            return false;
        }
        store_flag((int)$order['id'], strtoupper($order['currency']) . ' ' . number_format($back / 100, 2) . ' of it was refunded. Nothing was taken back: that is for you to decide.');
        return true;
    }) ? 'noted' : 'already';
}

function stripe_dispute(array $d, bool $closed): string
{
    $order = stripe_charge_order($d, (int)($d['amount'] ?? 0));
    if ($order === null) {
        stripe_lost('A dispute', (string)($d['id'] ?? ''));
        return 'unknown';
    }
    if (!stripe_same($order, $d, 'A dispute')) {
        return 'noted';
    }
    $status = (string)($d['status'] ?? '');
    $id = substr((string)($d['id'] ?? ''), 0, 120);
    if ($closed && in_array($status, ['won', 'warning_closed'], true)) {
        // a question from the bank that was closed may still become a dispute, under the same number: only one that was won is over
        $said = store_redo((int)$order['id'], 'The dispute was settled in your favour. What had been taken was given back.', $status === 'won' ? $id : '');
        stripe_one_renewal((int)$order['id']);           // its payment may have been heard of during the dispute, and is counted only now
        return $said;
    }
    if (!$closed && str_starts_with($status, 'warning')) {
        store_flag((int)$order['id'], 'The bank is asking about this payment. No money has moved. Answer it in the Stripe dashboard.');
        return 'noted';
    }
    return $closed ? store_undo((int)$order['id'], 'refunded', 'The dispute was lost, and the money has gone back.') : store_undo((int)$order['id'], 'disputed', 'The bank disputes this payment and has taken the money back for now. Answer it in the Stripe dashboard.', $id);
}

/** News about a payment no order is known for: the owner is told, since money has moved. */
function stripe_lost(string $what, string $ref): void
{
    global $db;
    foreach ($db->all('SELECT `userid` FROM `users` WHERE `user_level` = 2 LIMIT 5') as $a) {
        event_add((int)$a['userid'], "{$what} came from Stripe for a payment that matches no order here (" . e(substr($ref, 0, 60)) . '). Look it up in the Stripe dashboard.');
    }
}
