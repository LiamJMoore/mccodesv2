<?php
declare(strict_types=1);

/**
 * Donator packs and will potions paid for through PayPal.
 *
 * The page shows what MCC_PAYPAL_PACKS says and the notification handler credits what it says, so the two cannot
 * drift apart (in v2 the 120 IQ pack paid out 50). PayPal tells the game about a payment by calling ipn_donator.php
 * or ipn_wp.php; anybody else can call them too, so nothing in the message is believed until PayPal has been asked.
 */
const MCC_PAYPAL_CURRENCY = 'USD';
/** What is sold. The number is part of the item name PayPal sends back, so keep it for as long as a payment may arrive. */
const MCC_PAYPAL_PACKS = [
    'DP' => [
        1 => ['price' => '3.00', 'money' => 5000, 'crystals' => 50, 'iq' => 50, 'days' => 30, 'type' => 'standard'],
        2 => ['price' => '3.00', 'money' => 0, 'crystals' => 100, 'iq' => 0, 'days' => 30, 'type' => 'crystals'],
        3 => ['price' => '3.00', 'money' => 0, 'crystals' => 0, 'iq' => 120, 'days' => 30, 'type' => 'iq'],
        4 => ['price' => '5.00', 'money' => 15000, 'crystals' => 75, 'iq' => 80, 'days' => 55, 'type' => 'fivedollars'],
        5 => ['price' => '10.00', 'money' => 35000, 'crystals' => 160, 'iq' => 180, 'days' => 115, 'type' => 'tendollars'],
    ],
    'WP' => [
        1 => ['price' => '1.00', 'potions' => 1],
        5 => ['price' => '4.50', 'potions' => 5],
    ],
];
const MCC_PAYPAL_VERIFY = 'https://ipnpb.paypal.com/cgi-bin/webscr';

/** Whether the owner has said which PayPal account is theirs. */
function paypal_ready(): bool
{
    global $set;
    return filter_var((string)($set['paypal'] ?? ''), FILTER_VALIDATE_EMAIL) !== false;
}

/** The form that takes the player to PayPal to pay for a pack. $back is the page they return to. */
function paypal_button(string $kind, int $pack, int $userid, string $label): string
{
    global $set, $domain;
    $page = $kind === 'WP' ? ['willpdone.php', 'ipn_wp.php'] : ['donatordone.php', 'ipn_donator.php'];
    $out = "<form action='https://www.paypal.com/cgi-bin/webscr' method='post'>";
    foreach (['cmd' => '_xclick', 'business' => $set['paypal'], 'item_name' => "{$domain}|{$kind}|{$pack}|{$userid}", 'amount' => MCC_PAYPAL_PACKS[$kind][$pack]['price'],
        'no_shipping' => '1', 'return' => "https://{$domain}/{$page[0]}?action=done", 'cancel_return' => "https://{$domain}/{$page[0]}?action=cancel",
        'notify_url' => "https://{$domain}/{$page[1]}", 'cn' => 'Your Player ID', 'currency_code' => MCC_PAYPAL_CURRENCY, 'tax' => '0'] as $k => $v) {
        $out .= "<input type='hidden' name='{$k}' value='" . e((string)$v) . "' />";
    }
    return $out . "<button class='ghost'>{$label}</button></form>";
}

/** Ask PayPal whether it sent this message: true or false, or null if it could not be asked. Tests replace this with $GLOBALS['mcc_paypal_http']. */
function paypal_verify(string $raw): ?bool
{
    $ask = 'cmd=_notify-validate&' . $raw;
    if (isset($GLOBALS['mcc_paypal_http'])) {
        $answer = ($GLOBALS['mcc_paypal_http'])($ask);
    } else {
        $ch = curl_init(MCC_PAYPAL_VERIFY);
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $ask, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30,
            CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2, CURLOPT_HTTPHEADER => ['Connection: Close', 'User-Agent: MCCodes-IPN']]);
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

/**
 * Deal with one notification. $kind is 'DP' or 'WP', $raw the body exactly as it came, $domain this game's address.
 * Returns 'credited', 'retry' (PayPal should send it again later), or the reason it was turned away.
 */
function paypal_handle(string $kind, string $raw, string $domain): string
{
    global $db, $set;
    $f = strlen($raw) > 20000 ? null : paypal_fields($raw);
    if ($f === null) {
        return 'malformed';
    }
    // Everything the game can judge by itself comes first, so a stranger calling this page cannot make it call PayPal.
    $txn = $f['txn_id'] ?? '';
    if (($f['payment_status'] ?? '') !== 'Completed') {
        return 'not completed';
    }
    if (!preg_match('/^[A-Za-z0-9-]{1,64}\z/', $txn)) {
        return 'no transaction id';
    }
    if (!paypal_ready() || strcasecmp($f['receiver_email'] ?? '', (string)$set['paypal']) !== 0) {
        return 'paid to somebody else';
    }
    if (($f['mc_currency'] ?? '') !== MCC_PAYPAL_CURRENCY) {
        return 'wrong currency';
    }
    $item = explode('|', $f['item_name'] ?? '');
    $plain = static fn (string $d): string => strtolower((string)preg_replace('/^www\./i', '', $d));
    if (count($item) !== 4 || $item[1] !== $kind || $plain($item[0]) !== $plain($domain) || !ctype_digit($item[2]) || !ctype_digit($item[3])) {
        return 'not ours';
    }
    $pack = MCC_PAYPAL_PACKS[$kind][(int)$item[2]] ?? null;
    if ($pack === null) {
        return 'no such pack';
    }
    if (($f['mc_gross'] ?? '') !== $pack['price']) {
        return 'wrong amount';
    }
    $userid = (int)$item[3];
    if ($db->value('SELECT `userid` FROM `users` WHERE `userid` = ? AND `user_level` > 0', [$userid]) === null) {
        return 'no such player';
    }
    if (paypal_seen($txn)) {
        return 'already credited';
    }
    $potion = (int)($set['willp_item'] ?? 0);
    if ($kind === 'WP' && $db->value('SELECT `itmid` FROM `items` WHERE `itmid` = ?', [$potion]) === null) {
        return 'retry';                    // the owner has yet to say which item the potion is
    }
    $real = paypal_verify($raw);
    if ($real !== true) {
        return $real === null ? 'retry' : 'not from PayPal';
    }
    $done = $db->attempt(function () use ($db, $kind, $item, $pack, $userid, $txn, $potion): bool {
        // PayPal sends a message again when it gets no quick answer. The first to write this row credits the payment.
        if (paypal_seen($txn) || $db->exec('INSERT IGNORE INTO `v4_paypal` (`txn`, `userid`, `kind`, `pack`, `amount`, `at`) VALUES (?, ?, ?, ?, ?, ?)',
            [$txn, $userid, $kind, (int)$item[2], $pack['price'], time()]) !== 1) {
            return false;
        }
        if ($kind === 'WP') {
            item_add($userid, $potion, $pack['potions']);
            $db->run('INSERT INTO `willps_accepted` VALUES (NULL, ?, ?, ?, ?, ?)', [$userid, $userid, $item[2], time(), $txn]);
            event_add($userid, "Your \${$pack['price']} worth of Will Potions ({$item[2]}) has been successfully credited.");
            return true;
        }
        $db->run('UPDATE `users` SET `donatordays` = `donatordays` + ? WHERE `userid` = ?', [$pack['days'], $userid]);
        $db->run('UPDATE `userstats` SET `IQ` = `IQ` + ? WHERE `userid` = ?', [$pack['iq'], $userid]);
        $db->run('INSERT INTO `dps_accepted` VALUES (NULL, ?, ?, ?, ?, ?)', [$userid, $userid, $pack['type'], time(), $txn]);
        event_add($userid, "Your \${$pack['price']} Pack {$item[2]} Donator Pack has been successfully credited to you.");
        return wallet_give($userid, 'money', $pack['money']) && wallet_give($userid, 'crystals', $pack['crystals']);
    });
    return $done ? 'credited' : (paypal_seen($txn) ? 'already credited' : 'retry');
}

/** Whether a payment has been credited before, by this engine or by v2. */
function paypal_seen(string $txn): bool
{
    global $db;
    return $db->value('SELECT 1 FROM `v4_paypal` WHERE `txn` = ? UNION ALL (SELECT 1 FROM `dps_accepted` WHERE `dpTXN` = ? LIMIT 1) UNION ALL (SELECT 1 FROM `willps_accepted` WHERE `dpTXN` = ? LIMIT 1) LIMIT 1',
        [$txn, $txn, $txn]) !== null;
}

/** The whole of a handler page. */
function paypal_answer(string $kind): void
{
    $said = paypal_handle($kind, (string)file_get_contents('php://input'), determine_game_urlbase());
    if ($said === 'retry') {
        http_response_code(503);           // anything but 200 makes PayPal send the message again later
    }
    if (!in_array($said, ['credited', 'already credited', 'malformed', 'not completed', 'no transaction id'], true)) {
        error_log("PayPal notification ({$kind}): {$said}");
    }
}
