<?php
declare(strict_types=1);
/**
 * LMCodes: your purchases. One order's receipt (?o=, which is also where the payment page sends people back to), the
 * membership and its renewal, the monthly limit, the mark beside the name, and where the gold came from and went.
 */
global $db, $ir, $userid, $h, $set;
require_once('globals.php');
$said = '';
$do = in_choice('do', ['stop', 'go_on', 'limit', 'mark'], '', $_POST);
if ($do !== '' && !verify_csrf_code('purchases', in_str('verf', 64, '', $_POST))) {
    $said = play_expired();
} elseif ($do === 'stop' || $do === 'go_on') {
    $why = member_stop($userid, in_str('sub', 120, '', $_POST), $do === 'stop');
    $said = $why !== null ? play_outcome('info', $do === 'stop' ? 'Not certain it stopped' : 'Not restarted', e($why)) : ($do === 'stop' ? play_outcome('win', 'It will not renew', 'You keep every day you have paid for.') : play_outcome('win', 'It goes on', 'It renews as before.'));
} elseif ($do === 'limit') {
    $text = trim(in_str('pounds', 12, '', $_POST));
    $pence = $text === '' ? null : (preg_match('/^\d{1,5}(\.\d{1,2})?\z/', $text) ? (int)round((float)$text * 100) : -1);
    $said = $pence === -1 ? play_outcome('info', 'Not set', 'Write a sum, such as 20 or 7.50. Leave it empty for no limit of your own.') : (spend_limit_set($userid, $pence) === 'waits'
        ? play_outcome('info', 'Tomorrow', 'Raising a limit takes a day, so it is a decision and not a moment. Until then the old one stands.') : play_outcome('win', 'Limit set', $pence === null ? 'You have no limit of your own.' : 'At most ' . store_price($pence) . ' in a month, from now on.'));
} elseif ($do === 'mark') {
    if (isset(perks_of($userid)['mark_hidden'])) {
        $db->run("DELETE FROM `v3_perks` WHERE `userid` = ? AND `perk` = 'mark_hidden'", [$userid]);
        $GLOBALS['mcc_perks_stale'][$userid] = true;
        $said = play_outcome('win', 'Shown', 'Your mark is beside your name again.');
    } else {
        perk_set($userid, 'mark_hidden', '1');
        $said = play_outcome('win', 'Hidden', 'Nobody but staff can tell you have paid for anything.');
    }
}

/** What became of an order, in a word or two, and its tone. */
function receipt_state(array $o): array
{
    return store_held($o) ? ['Held for staff', 'gold'] : match ($o['state']) {
        'paid' => ['Delivered', 'good'], 'new' => ['Waiting for the payment', 'gold'], 'refunded' => ['Refunded', 'bad'], 'disputed' => ['In dispute', 'bad'], 'failed' => ['Did not go through', 'bad'], default => ['Not paid', ''],
    };
}

// ---- one receipt
$ref = in_str('o', 24, '', $_GET);
if ($ref !== '') {
    $o = $db->row('SELECT `o`.*, `b`.`username` AS `for_name` FROM `v4_orders` AS `o` LEFT JOIN `users` AS `b` ON `b`.`userid` = `o`.`receiver` WHERE `o`.`ref` = ? AND `o`.`buyer` = ?', [$ref, $userid]);
    if ($o === null) {
        page_stop('No such receipt', 'It is not one of yours.', 'help', 'purchases.php', 'Your purchases');
    }
    [$state, $tone] = receipt_state($o);
    $given = json_decode((string)$o['given'], true) ?: [];
    $fresh = $o['state'] === 'paid' && (int)$o['paid_at'] > time() - 900;
    $head = match (true) {
        $o['state'] === 'new' => 'Waiting to hear from ' . ($o['provider'] === 'paypal' ? 'PayPal' : 'Stripe'),
        store_held($o) => 'Paid, and held',
        $fresh => 'It is yours',
        default => 'Receipt',
    };
    if ($fresh && ((int)$o['receiver'] !== $userid || (int)$o['as_code'])) {
        $head = (int)$o['as_code'] ? 'Your code is ready' : 'It has been delivered';
    }
    echo "<nav class='way'><a href='purchases.php'>&larr; Your purchases</a></nav><h3>{$head}</h3>";
    if ($o['state'] === 'new') {
        echo "<p class='lede' data-waiting role='status'>If you have paid, this turns into your receipt by itself, usually within a minute. If you have not, nothing is owed.</p><p><a class='btn ghost' href='purchases.php?o={$o['ref']}'>Look again</a></p>";
    } elseif (store_held($o)) {
        echo "<p class='lede'>The payment came after the order was closed, and it goes past a limit, so nothing has been handed over. Staff have been told, and will give the money back or put it right.</p>";
    } elseif ($fresh && $o['back'] !== '') {
        echo "<p class='go-back'><a class='btn big' href='" . e($o['back']) . "' data-back>Back to where you were</a></p>";
    }
    echo "<article class='receipt'><header><b>" . e((string)$set['game_name']) . '</b><span>No. ' . $o['id'] . '</span></header><dl><div><dt>' . e($o['title']) . ((int)$o['renews'] ? ', by the month' : '') . '</dt><dd>' . store_price((int)$o['list_pence'], $o['currency']) . '</dd></div>'
        . ((int)$o['list_pence'] > (int)$o['pence'] ? '<div><dt>' . e(preg_replace('/: -[\d.,]+/', '', $o['off_why'])) . '</dt><dd>&minus;' . store_price((int)$o['list_pence'] - (int)$o['pence'], $o['currency']) . '</dd></div>' : '')
        . "<div class='all'><dt>" . (store_held($o) || in_array($o['state'], ['paid', 'refunded', 'disputed'], true) ? 'Paid' : 'To pay') . '</dt><dd>' . store_price((int)$o['pence'], $o['currency']) . '</dd></div></dl><ul>';
    foreach (store_says(store_contents($given['contents'] ?? $o['contents'])) as $line) {
        echo '<li>' . e($line) . '</li>';
    }
    echo (int)$o['bonus'] > 0 ? "<li>{$o['bonus']} gold more, for a first purchase</li>" : '';
    echo '</ul>';
    if (isset($given['as_code'])) {
        $used = $db->value('SELECT `u`.`username` FROM `v4_code_uses` AS `c` LEFT JOIN `users` AS `u` ON `u`.`userid` = `c`.`userid` WHERE `c`.`code` = ? LIMIT 1', [$given['as_code']]);
        echo "<p class='gift-code'>" . e(code_show($given['as_code'])) . '</p><p>' . ($used !== null ? 'Used by ' . e((string)$used) . '.' : ($o['state'] === 'paid' ? "Whoever types it in on the <a href='store.php'>store's page</a> first has it." : 'It does not work any more.')) . '</p>';
    } elseif ((int)$o['receiver'] !== $userid) {
        echo '<p>For ' . e((string)$o['for_name']) . ((int)$o['anon'] ? ', who was not told it was you' : '') . '.' . ($o['note'] !== '' ? ' &ldquo;' . e($o['note']) . '&rdquo;' : '') . '</p>';
    }
    echo '<p>' . date('j F Y, H:i', (int)$o['paid_at'] ?: (int)$o['created']) . ", {$o['provider']}</p><p class='stamp s-{$tone}'>{$state}</p></article>";
    echo "<p class='quiet'>Something wrong with it? <a href='tickets.php'>Tell the staff</a> and give them number {$o['id']}.</p>";
    $h->endpage();
    exit;
}

// ---- everything
$token = request_csrf_code('purchases');
$form = fn (string $what, string $inner, array $more = [], string $class = ''): string => play_form('purchases.php', 'purchases', $inner, ['do' => $what] + $more, $class, $token);
$days = (int)$db->value('SELECT `donatordays` FROM `users` WHERE `userid` = ?', [$userid]);
$tier = member_tier($userid);
$sub = member_sub($userid);
echo "<header class='top'><h3>Your purchases</h3><p class='links'><a href='store.php'>The store</a><a href='crystalshop.php'>Gold shop</a></p></header>{$said}<div class='two'><section id='member'><h4>Membership</h4>";
if ($tier > 0) {
    echo "<div class='card-m'><svg viewBox='0 0 " . $tier * 34 . " 40' width='" . $tier * 34 . "' height='40' aria-hidden='true'>" . implode('', array_map(fn (int $i): string => "<path d='M" . (17 + $i * 34) . " 3l12 17-12 17-12-17z' fill='#E3B53A'/>", range(0, $tier - 1))) . '</svg><b>' . MCC_TIERS[$tier]['name'] . "</b><span>{$days} " . ($days === 1 ? 'day' : 'days') . ' left, until about ' . date('j F', time() + $days * 86400) . '</span></div>';
} else {
    echo "<p>You are not a member. <a href='store.php#members'>What the club gives</a></p>";
}
if ($sub !== null) {
    $when = date('j F Y', (int)$sub['period_end']);
    echo (int)$sub['stopping'] ? "<p>It will not renew. No more payments will be taken.</p>" . $form('go_on', "<button class='ghost'>Let it renew after all: " . store_price((int)$sub['pence'], $sub['currency']) . " on {$when}</button>", ['sub' => $sub['sub']])
        : '<p>' . ($sub['state'] === 'late' ? '<b>The last payment was refused.</b> Stripe will try the card again. ' : '') . 'Renews on <b>' . $when . '</b> for <b>' . store_price((int)$sub['pence'], $sub['currency']) . "</b>. The price stays what you agreed to.</p>" . $form('stop', "<button class='ghost'>Stop it renewing</button><small>One press, and you keep the days you have.</small>", ['sub' => $sub['sub']], 'stop-it');
} elseif ($tier > 0) {
    echo "<p class='quiet'>It does not renew by itself. <a href='store.php#members'>Add days, or move up</a></p>";
}
$limit = spend_limit($userid);
$spent = store_spent($userid);
echo "</section><section id='limit'><h4>Your monthly limit</h4><p>Spent this month: <b>" . store_price($spent) . '</b>' . ($limit['pence'] < PHP_INT_MAX ? ' of ' . store_price($limit['pence']) : '') . '. ' . ($limit['own'] ? 'You set that limit.' : ($limit['pence'] < PHP_INT_MAX ? 'That is the most anybody can spend here.' : '')) . '</p>'
    . ($limit['pence'] < PHP_INT_MAX ? "<span class='bar' style='--v:" . min(100, intdiv($spent * 100, max(1, $limit['pence']))) . "%'><i></i></span>" : '')
    . ($limit['next'] !== null ? '<p>From ' . date('j F, H:i', $limit['next'][1]) . ': ' . ($limit['next'][0] === null ? 'no limit of your own' : store_price($limit['next'][0])) . '.</p>' : '')
    . $form('limit', "<label for='pounds'>The most I will spend in a month, in " . MCC_STORE_MONEY[store_currencies()[0]][2] . "</label><div class='row'><input type='text' id='pounds' name='pounds' inputmode='decimal' maxlength='8' value='" . ($limit['own'] ? number_format($limit['pence'] / 100, 2, '.', '') : '') . "' placeholder='No limit' /><button class='ghost'>Set it</button></div><small>Lower works at once. Higher waits a day.</small>") . '</section></div>';

$rows = $db->all("SELECT `id`, `ref`, `buyer`, `receiver`, `title`, `currency`, `pence`, `state`, `as_code`, `anon`, `renews`, `created`, `paid_at` FROM `v4_orders` WHERE `buyer` = ? AND `state` NOT IN ('dropped', 'expired') ORDER BY `id` DESC LIMIT 60", [$userid]);
echo '<h4>Receipts</h4>';
if (!$rows) {
    echo "<p class='quiet'>Nothing yet, and that is fine.</p>";
} else {
    echo "<ul class='receipts'>";
    foreach ($rows as $o) {
        [$state, $tone] = receipt_state($o);
        echo "<li><a href='purchases.php?o={$o['ref']}'><time>" . date('j M Y', (int)$o['paid_at'] ?: (int)$o['created']) . '</time><b>' . e($o['title']) . ((int)$o['as_code'] ? ' (gift code)' : ((int)$o['receiver'] !== $userid ? ' (a gift)' : ((int)$o['renews'] === 2 ? ' (renewal)' : ''))) . '</b><span>' . store_price((int)$o['pence'], $o['currency']) . "</span><span class='tag {$tone}'>{$state}</span></a></li>";
    }
    echo '</ul>';
}
$perks = perks_of($userid);
if (isset($perks['patron']) || isset($perks['member'])) {
    $hidden = isset($perks['mark_hidden']);
    echo "<section class='markline'><div><h4>Your mark</h4><p>" . (isset($perks['patron']) ? 'You are a <b>' . MCC_STANDING[(int)$perks['patron']][0] . '</b>, for what you have put in over time. ' : '') . 'Others see: <b>' . perk_name($userid, (string)$ir['username']) . '</b>. No sum is ever shown to anybody.</p></div>' . $form('mark', "<button class='ghost'>" . ($hidden ? 'Show my mark' : 'Hide my mark') . '</button>') . '</section>';
}
$page = max(1, min(500, in_int('p', 1, $_GET)));
$gems = $db->all("SELECT `delta`, `at`, `page`, `note` FROM `v3_ledger` WHERE `userid` = ? AND `wallet` = 'crystals' ORDER BY `id` DESC LIMIT 21 OFFSET " . ($page - 1) * 20, [$userid]);
echo "<h4 id='crystals'>Where the gold went</h4>";
if (!$gems) {
    echo "<p class='quiet'>No gold has come or gone.</p>";
} else {
    echo "<table class='table'><tr><th>When</th><th>What</th><th>Gold</th></tr>";
    foreach (array_slice($gems, 0, 20) as $g) {
        echo '<tr><td>' . date('j M, H:i', (int)$g['at']) . '</td><td>' . e(ledger_label($g['page'], $g['note'])) . "</td><td class='" . ((int)$g['delta'] > 0 ? 'up' : 'dn') . "'>" . ((int)$g['delta'] > 0 ? '+' : '&minus;') . number_format(abs((int)$g['delta'])) . '</td></tr>';
    }
    echo '</table>' . ($page > 1 || count($gems) > 20 ? "<p class='pages'>" . ($page > 1 ? "<a href='purchases.php?p=" . ($page - 1) . "#crystals'>&larr; Newer</a>" : '') . (count($gems) > 20 ? "<a href='purchases.php?p=" . ($page + 1) . "#crystals'>Older &rarr;</a>" : '') . '</p>' : '');
}
$h->endpage();
