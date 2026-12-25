<?php
declare(strict_types=1);

/**
 * PayPal, as a second way to pay for a one-off order. It sells nothing of its own: the catalogue and the orders are the
 * store's (engine/mods/Store.php), and the owner turns it on at staff_store.php?v=setup.
 *
 * PayPal tells the game about a payment by calling ipn_donator.php; anybody else can call it too, so nothing in the
 * message is believed until PayPal has been asked.
 */
const MCC_PAYPAL_VERIFY = 'https://ipnpb.paypal.com/cgi-bin/webscr';

/** Whether the owner has said which PayPal account is theirs. */
function paypal_ready(): bool
{
    global $set;
    return filter_var((string)($set['paypal'] ?? ''), FILTER_VALIDATE_EMAIL) !== false;
}

/** The form that takes the player to PayPal to pay for an order. */
function paypal_button(array $o, string $base_url): string
{
    global $set;
    $out = "<form action='https://www.paypal.com/cgi-bin/webscr' method='post' class='to-paypal'>";
    foreach (['cmd' => '_xclick', 'business' => $set['paypal'], 'item_name' => $o['title'], 'custom' => $o['ref'], 'amount' => number_format((int)$o['pence'] / 100, 2, '.', ''), 'no_shipping' => '1', 'no_note' => '1',
        'return' => $base_url . '/purchases.php?o=' . $o['ref'], 'cancel_return' => $base_url . '/store.php?dropped=' . $o['ref'], 'notify_url' => $base_url . '/ipn_donator.php', 'currency_code' => strtoupper($o['currency']), 'tax' => '0'] as $k => $v) {
        $out .= "<input type='hidden' name='{$k}' value='" . e((string)$v) . "' />";
    }
    return $out . "<button class='big'>Pay " . store_price((int)$o['pence'], $o['currency']) . ' with PayPal</button></form>';
}

/** Ask PayPal whether it sent this message: true or false, or null if it could not be asked. Tests replace this with $GLOBALS['mcc_paypal_http']. */
function paypal_verify(string $raw): ?bool
{
    $ask = 'cmd=_notify-validate&' . $raw;
    if (isset($GLOBALS['mcc_paypal_http'])) {
        $answer = ($GLOBALS['mcc_paypal_http'])($ask);
    } else {
        $ch = curl_init(MCC_PAYPAL_VERIFY);
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $ask, CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 20,
            CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2, CURLOPT_HTTPHEADER => ['Connection: Close', 'User-Agent: LMCodes-IPN']]);
        $answer = curl_exec($ch);
        curl_close($ch);
    }
    return match (is_string($answer) ? trim($answer) : '') {
        'VERIFIED' => true,
        'INVALID' => false,
        default => null,
    };
}

/** The message's fields by name, or null if it repeats one. PHP's own $_POST would quietly keep the last of the two. */
function paypal_fields(string $raw): ?array
{
    $out = [];
    foreach (explode('&', $raw) as $pair) {
        [$k, $v] = array_pad(explode('=', $pair, 2), 2, '');
        $k = urldecode($k);
        if (isset($out[$k])) {
            return null;
        }
        $out[$k] = urldecode($v);
    }
    return $out;
}

/** Tell staff, once, what PayPal said about a payment that is not what the order asked for. The order itself stays as it is. */
function paypal_flag(array $order, array $f, string $txn, string $what): void
{
    $why = "PayPal tells of payment {$txn}, " . substr($f['mc_currency'] ?? '', 0, 3) . ' ' . substr(ltrim($f['mc_gross'] ?? '', '-'), 0, 12) . ": {$what}";
    if (!store_told((int)$order['id'], 'For staff: ' . $why)) {
        store_flag((int)$order['id'], $why);
    }
}

/**
 * Deal with one notification: $raw is the body exactly as it came. Returns 'credited', 'held', 'refunded', 'disputed', 'restored',
 * 'noted', 'retry' (PayPal should send it again later), or the reason it was turned away. Only a payment of the order's own sum
 * and currency may change the order or put its number on it. The buyer's browser carries the sum to PayPal, so it can be any other.
 */
function paypal_handle(string $raw): string
{
    global $db, $set;
    $f = strlen($raw) > 20000 ? null : paypal_fields($raw);
    if ($f === null) {
        return 'malformed';
    }
    // Everything the game can judge by itself comes first, so a stranger calling this page cannot make it call PayPal.
    $txn = $f['txn_id'] ?? '';
    $status = $f['payment_status'] ?? '';
    if (!in_array($status, ['Completed', 'Refunded', 'Reversed', 'Canceled_Reversal'], true)) {
        return 'not completed';
    }
    if (!preg_match('/^[A-Za-z0-9-]{1,64}\z/', $txn)) {
        return 'no transaction id';
    }
    if (!paypal_ready() || strcasecmp($f['receiver_email'] ?? '', (string)$set['paypal']) !== 0) {
        return 'paid to somebody else';
    }
    // a refund names the payment it undoes. If that has not been heard of yet, the order it carries is still unpaid
    $parent = $f['parent_txn_id'] ?? '';
    $order = $status === 'Completed' ? store_order_by('ref', $f['custom'] ?? '') : store_order_by('pay_ref', $parent);
    $known = $order !== null;
    if ($order === null && $status !== 'Completed' && preg_match('/^[A-Za-z0-9-]{1,64}\z/', $parent)) {
        $order = store_order_by('ref', $f['custom'] ?? '');
    }
    if ($order === null || $order['provider'] !== 'paypal') {
        return 'no such order';
    }
    $gross = $f['mc_gross'] ?? '';
    $sum = number_format((int)$order['pence'] / 100, 2, '.', '');
    $money = strtolower($f['mc_currency'] ?? '') === $order['currency'];
    if ($status === 'Completed' && (!$money || $gross !== $sum)) {
        return $money ? 'wrong amount' : 'wrong currency';
    }
    if ($status === 'Completed' && paypal_seen($txn)) {
        return 'already credited';
    }
    $real = paypal_verify($raw);
    if ($real !== true) {
        return $real === null ? 'retry' : 'not from PayPal';
    }
    if ($status !== 'Completed') {
        $id = (int)$order['id'];
        if (!$known && $order['pay_ref'] !== '') {
            paypal_flag($order, $f, $parent, "{$status}. This order was paid with {$order['pay_ref']}, so nothing was changed.");
            return 'no such order';
        }
        // the end of a dispute gives the goods back only if all of the money is back
        if (!$money || (ltrim($gross, '-') !== $sum && (!$known || $status === 'Canceled_Reversal'))) {
            paypal_flag($order, $f, $parent, "{$status}. The order is for " . strtoupper($order['currency']) . " {$sum}, so nothing was changed.");
            return 'noted';
        }
        // the payment is written on the order now if it was not, so the news of it is known when it comes
        if ($db->exec("UPDATE `v4_orders` SET `pay_ref` = ? WHERE `id` = ? AND `pay_ref` = ''", [$parent, $id]) !== 1 && $db->value('SELECT `pay_ref` FROM `v4_orders` WHERE `id` = ?', [$id]) !== $parent) {
            paypal_flag($order, $f, $parent, "{$status}. This order has just been paid with another payment, so nothing was changed.");
            return 'no such order';
        }
        if ($status === 'Canceled_Reversal') {
            return store_redo($id, 'PayPal settled the dispute in your favour. What had been taken was given back.', $txn);
        }
        if (abs((float)$gross) * 100 + 0.5 < (int)$order['pence'] && $status === 'Refunded') {
            store_flag($id, 'Part of it was refunded through PayPal. Nothing was taken back: that is for you to decide.');
            return 'noted';
        }
        return store_undo($id, $status === 'Refunded' ? 'refunded' : 'disputed', $status === 'Refunded' ? 'Refunded in full through PayPal.' : 'PayPal has reversed this payment.', $status === 'Reversed' ? $txn : '');
    }
    $said = 'already credited';
    pass_item();
    $done = $db->attempt(function () use ($db, $order, $txn, &$said): bool {
        // PayPal sends a message again when it gets no quick answer. The first to write this row credits the payment.
        if ($db->exec('INSERT IGNORE INTO `v4_paypal` (`txn`, `userid`, `kind`, `pack`, `amount`, `at`) VALUES (?, ?, ?, ?, ?, ?)', [$txn, $order['buyer'], 'ST', $order['good'], number_format((int)$order['pence'] / 100, 2, '.', ''), time()]) !== 1) {
            return false;
        }
        $said = store_credit((int)$order['id'], ['pay_ref' => $txn]);
        // Kept together with the row above: PayPal does not tell us about this payment again. Also when this is the one credited:
        // news of another payment, whose money is there too, may have come before both
        $first = (string)$db->value('SELECT `pay_ref` FROM `v4_orders` WHERE `id` = ? FOR UPDATE', [$order['id']]);
        if ($first !== $txn) {
            store_flag((int)$order['id'], $said === 'held' ? "It was held, and then paid for again through PayPal. Refund both: {$first} and {$txn}." : "It was paid for twice through PayPal. The second payment is {$txn}: refund it.");
            $said = $said === 'credited' ? $said : 'paid twice';
        } elseif ($said === 'already') {
            $said = 'already credited';
        }
        return true;
    });
    store_shut_later();
    return $done ? $said : 'already credited';
}

/** Whether a payment has been credited before, by this engine or by v2. */
function paypal_seen(string $txn): bool
{
    global $db;
    return $db->value('SELECT 1 FROM `v4_paypal` WHERE `txn` = ? UNION ALL (SELECT 1 FROM `dps_accepted` WHERE `dpTXN` = ? LIMIT 1) UNION ALL (SELECT 1 FROM `willps_accepted` WHERE `dpTXN` = ? LIMIT 1) LIMIT 1',
        [$txn, $txn, $txn]) !== null;
}

/**
 * The same, and a payment that was turned away because it is not what its order asked for is kept for staff: the money was taken
 * all the same. PayPal is asked about it only if the message has the number of an order, which nobody but its buyer knows.
 */
function paypal_take(string $raw): string
{
    $said = paypal_handle($raw);
    $f = in_array($said, ['no such order', 'wrong currency', 'wrong amount'], true) ? paypal_fields($raw) : null;
    $order = ($f['payment_status'] ?? '') === 'Completed' ? store_order_by('ref', $f['custom'] ?? '') : null;
    if ($order === null) {
        return $said;
    }
    $real = paypal_verify($raw);
    if ($real !== true) {
        return $real === null ? 'retry' : 'not from PayPal';
    }
    paypal_flag($order, $f, $f['txn_id'], 'Paid, but the order is for ' . strtoupper($order['currency']) . ' ' . number_format((int)$order['pence'] / 100, 2, '.', '') . ($order['provider'] === 'paypal' ? '' : ' by card') . '. Nothing was delivered for it: refund it.');
    return $said;
}

/** The whole of a handler page. */
function paypal_answer(): void
{
    $raw = (string)file_get_contents('php://input');
    $said = paypal_take($raw);
    if ($said === 'retry') {
        http_response_code(503);           // anything but 200 makes PayPal send the message again later
    }
    if (!in_array($said, ['malformed', 'not completed', 'no transaction id', 'no such order', 'paid to somebody else'], true)) {
        store_heard('paypal', paypal_fields($raw)['txn_id'] ?? '', paypal_fields($raw)['payment_status'] ?? '', $said);
    }
}
