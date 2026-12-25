<?php
declare(strict_types=1);
/**
 * LMCodes: the owner's side of the store. What came in, every order and its story, what is sold and for how much, codes,
 * how far ahead money can put somebody, and setting up payments. Administrators only. The work is in engine/mods/Store.php.
 */
global $db, $userid, $h, $set;
require_once('sglobals.php');
staff_need('administrator');
$views = ['takings' => 'Takings', 'orders' => 'Orders', 'goods' => 'What is sold', 'codes' => 'Codes', 'balance' => 'How far ahead', 'setup' => 'Setting up'];
$v = in_choice('v', [...array_keys($views), 'preview'], 'takings', $_GET);
$cur = store_currencies()[0];

/** "7.99" as 799; 0 for nothing typed; null when it is not a sum. */
function ss_pence(string $text): ?int
{
    $text = trim(str_replace(',', '', $text));
    return $text === '' ? 0 : (preg_match('/^\d{1,5}(\.\d{1,2})?\z/', $text) ? (int)round((float)$text * 100) : null);
}

/** A date from a date box: the start of that day, or its end. 0 when empty. */
function ss_day(string $text, bool $end = false): int
{
    return preg_match('/^\d{4}-\d\d-\d\d\z/', $text) && ($t = strtotime($text)) !== false ? $t + ($end ? 86399 : 0) : 0;
}

/** The pack being edited, read from the form: a row like store_goods() gives, or a sentence. */
function ss_good(array $from): array|string
{
    $id = in_int('id', 0, $from);
    $kind = in_choice('kind', array_keys(MCC_STORE_KINDS), 'kit', $from);
    $c = store_contents(['crystals' => in_int('crystals', 0, $from), 'tier' => in_int('tier', 0, $from), 'days' => in_int('days', 0, $from), 'pass' => in_int('pass', 0, $from), 'refills' => in_int('refills', 0, $from),
        'hours' => in_int('hours', 0, $from), 'colour' => isset($from['colour']), 'up' => array_filter((array)($from['up'] ?? []), 'is_string'), 'pins' => array_filter((array)($from['pins'] ?? []), 'is_string')]);
    $prices = [];
    foreach (store_currencies() as $x) {
        $p = ss_pence(in_str('price_' . $x, 12, '', $from));
        if ($p === null || ($p > 0 && $p < MCC_STORE_LEAST) || $p > 50000) {
            return 'Write each price as 7.99. The least is 0.50 and the most is 500.';
        }
        $prices += $p > 0 ? [$x => $p] : [];
    }
    $g = ['id' => $id, 'kind' => $kind, 'name' => trim(in_str('name', 60, '', $from)), 'words' => trim(in_str('words', 400, '', $from)), 'contents' => $c, 'prices' => $prices, 'per_player' => max(0, min(1000, in_int('per_player', 0, $from))),
        'from_at' => ss_day(in_str('from', 10, '', $from)), 'until_at' => ss_day(in_str('until', 10, '', $from), true), 'sort' => max(0, min(9999, in_int('sort', 50, $from))), 'live' => isset($from['live']) ? 1 : 0];
    return match (true) {
        $g['name'] === '' => 'Give it a name.',
        !$c => 'Put something in it.',
        $kind === 'crystals' && array_keys($c) !== ['crystals'] => 'A gold pack holds gold and nothing else, so players can compare them. Make it a kit instead.',
        $kind === 'member' && !isset($c['tier']) => 'A membership needs a tier and a number of days.',
        $kind === 'pass' && array_keys($c) !== ['pass'] => 'A pass pack holds passes and nothing else.',
        $g['until_at'] > 0 && $g['until_at'] <= $g['from_at'] => 'It ends before it starts.',
        default => $g,
    };
}

/** How a pack will look on the shelf, and anything wrong with the price. */
function ss_preview(array|string $g): string
{
    if (is_string($g)) {
        return "<p class='quiet'>" . e($g) . '</p>';
    }
    $cur = store_currencies()[0];
    $all = store_goods();
    $all[$g['id'] ?: -1] = $g;
    $price = isset($g['prices'][$cur]) ? store_price($g['prices'][$cur], $cur) : 'No price';
    $n = $g['contents']['crystals'] ?? 0;
    $rates = array_map(fn (array $l): int => $l[0], store_ladder($cur));
    $size = min(4, count(array_filter($rates, fn (int $r): bool => $r < $n)));
    $art = match ($g['kind']) { 'crystals' => shop_vessel($size), 'pass' => shop_ticket($price), 'member' => shop_door(), default => shop_case($g['contents'], (int)$g['id']) };
    $apart = $g['kind'] === 'kit' && isset($g['prices'][$cur]) ? store_apart($g['contents'], $g['prices'][$cur], store_ladder($cur)) : 0;
    $out = "<div class='ss-shelf k-{$g['kind']}'>{$art}</div><h4>" . e($g['name']) . '</h4><p>' . e($g['words']) . "</p><p class='ss-in'>" . e(implode(', ', store_says($g['contents']))) . "</p><p class='ss-price'><b>{$price}</b> "
        . ($g['kind'] === 'crystals' && isset($g['prices'][$cur]) ? round($n / $g['prices'][$cur] * 100, 1) . ' gold a ' . MCC_STORE_MONEY[$cur][1] : ($apart > 0 ? store_price($apart, $cur) . ' bought apart' : '')) . '</p>';
    foreach (store_warnings($all, store_currencies()) as $w) {
        $out .= "<p class='ss-warn'>" . ui_icon('alert', 18) . '<span>' . e($w) . '</span></p>';
    }
    return $out . (store_on_sale($g) ? '' : "<p class='quiet'>Players cannot see it now: it is off, or outside its dates.</p>");
}

if ($v === 'preview') {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: text/html; charset=ISO-8859-1');
    echo ss_preview(ss_good($_GET));
    exit;
}

$said = '';
if (staff_sent('staff_store', $said)) {
    $do = in_choice('do', ['good', 'seen', 'off', 'gift', 'end', 'money', 'goal', 'limits', 'words'], '', $_POST);
    if ($do === 'good') {
        $g = ss_good($_POST);
        $was = is_array($g) ? store_goods()[$g['id']] ?? null : null;
        if (is_string($g)) {
            $said = staff_error($g);
        } elseif ($g['id'] > 0 && $was === null) {
            $said = staff_error('That pack is not there any more.');
        } else {
            $id = $db->transaction(function () use ($db, $g): int {
                $row = array_diff_key($g, ['id' => 1, 'prices' => 1, 'contents' => 1]) + ['contents' => json_encode($g['contents'])];
                $id = $g['id'];
                if ($id > 0) {
                    $db->run('UPDATE `v4_goods` SET ' . implode(', ', array_map(fn (string $k): string => "`{$k}` = ?", array_keys($row))) . ' WHERE `id` = ?', [...array_values($row), $id]);
                } else {
                    $id = (int)$db->insert('v4_goods', $row);
                }
                foreach (store_currencies() as $x) {
                    isset($g['prices'][$x]) ? $db->run('INSERT INTO `v4_goods_prices` (`good`, `currency`, `pence`) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `pence` = VALUES(`pence`)', [$id, $x, $g['prices'][$x]])
                        : $db->run('DELETE FROM `v4_goods_prices` WHERE `good` = ? AND `currency` = ?', [$id, $x]);
                }
                return $id;
            });
            store_goods(true);
            $_GET['g'] = (string)$id;
            $before = $was['prices'][$cur] ?? 0;
            staff_log(($was ? 'Changed' : 'Added') . " the pack {$g['name']} in the store" . (($g['prices'][$cur] ?? 0) !== $before ? ': price ' . ($g['prices'][$cur] ?? 0) / 100 . ' ' . strtoupper($cur) . ($was ? ', was ' . $before / 100 : '') : ''));
            $said = staff_done('Saved. Orders already made keep the price and the contents they were made with.');
        }
    } elseif ($do === 'seen') {
        $id = in_int('o', 0, $_POST);
        // the button is for the note that was on the page. One that came since has been read by nobody
        $look = $db->transaction(function () use ($db, $id): string {
            $look = (string)$db->value('SELECT `look` FROM `v4_orders` WHERE `id` = ? FOR UPDATE', [$id], '');
            if ($look !== '' && hash_equals(md5($look), in_str('read', 32, '', $_POST))) {
                $db->run("UPDATE `v4_orders` SET `look` = '' WHERE `id` = ?", [$id]);
                return '';
            }
            return $look === '' ? 'none' : $look;
        });
        if ($look !== '' && $look !== 'none') {
            $said = staff_error('Something was added since you opened the page. Read it again.');
        } elseif ($look === '') {
            store_log($id, 'Looked at and settled by staff (' . $userid . ').');
            staff_log("Settled store order {$id}");
            $said = staff_done('It is off the list.');
        }
    } elseif ($do === 'off') {
        $code = in_str('code', 24, '', $_POST);
        $percent = in_int('percent', 0, $_POST);
        $until = ss_day(in_str('until', 10, '', $_POST), true);
        $why = $until > 0 && $until < time() ? 'That day has gone.' : code_make_off($userid, $code, $percent, in_int('uses', 1, $_POST), $until);
        if ($why === null) {
            staff_log('Made the discount code ' . code_clean($code) . ", {$percent}% off");
        }
        $said = $why === null ? staff_done('The code ' . code_clean($code) . " takes {$percent}% off. Each player can use it once.") : staff_error($why);
    } elseif ($do === 'gift') {
        $g = store_goods()[in_int('good', 0, $_POST)] ?? null;
        $until = ss_day(in_str('until', 10, '', $_POST), true);
        if ($g === null || ($until > 0 && $until < time())) {
            $said = staff_error($g === null ? 'Choose what it gives.' : 'That day has gone.');
        } else {
            $uses = max(1, min(10000, in_int('uses', 1, $_POST)));
            $code = code_make_gift($userid, $g['name'], $g['contents'], $uses, $until);
            staff_log("Made a gift code for {$g['name']}, {$uses} uses");
            $said = staff_done('The code is ' . code_show($code) . ". It gives {$g['name']}, " . ($uses === 1 ? 'once.' : "to {$uses} players, once each."));
        }
    } elseif ($do === 'end') {
        $code = code_clean(in_str('code', 24, '', $_POST));
        if ($db->exec('UPDATE `v4_codes` SET `live` = 0 WHERE `code` = ? AND `live` = 1', [$code]) === 1) {
            staff_log("Ended the store code {$code}");
            $said = staff_done('That code has stopped working.');
        }
    } elseif ($do === 'money') {
        $take = array_values(array_intersect(array_keys(MCC_STORE_MONEY), array_filter((array)($_POST['cur'] ?? []), 'is_string')));
        $first = in_choice('main', array_keys(MCC_STORE_MONEY), 'gbp', $_POST);
        $ceiling = ss_pence(in_str('ceiling', 12, '', $_POST));
        $mail = trim(in_str('paypal_mail', 120, '', $_POST));
        if ($mail !== '' && filter_var($mail, FILTER_VALIDATE_EMAIL) === false) {
            $said = staff_error('That PayPal address is not an email address.');
        } elseif ($ceiling === null) {
            $said = staff_error('Write the most anybody can spend as a sum, such as 100. Leave it empty for no ceiling.');
        } else {
            store_opt_save('currencies', implode(',', array_unique([$first, ...$take])));
            store_opt_save('paypal', isset($_POST['paypal']) ? '1' : '0');
            $db->run("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'paypal'", [$set['paypal'] = $mail]);
            store_opt_save('ceiling', (string)$ceiling);
            store_opt_save('first_bonus', (string)max(0, min(1000, in_int('first_bonus', 0, $_POST))));
            staff_log('Changed how the store takes money');
            $cur = store_currencies()[0];
            $said = staff_done('Saved.');
        }
    } elseif ($do === 'words') {
        store_opt_save('terms', trim(in_str('terms', 1500, '', $_POST)));
        staff_log('Changed the wording beside the pay button');
        $said = staff_done('Saved.');
    } elseif ($do === 'goal') {
        $goal = ss_pence(in_str('goal', 12, '', $_POST));
        if ($goal === null) {
            $said = staff_error('Write the goal as a sum, such as 60. Leave it empty for no goal.');
        } else {
            store_opt_save('goal_kind', in_choice('goal_kind', array_keys(MCC_GOAL_KINDS), 'crime_pay', $_POST));
            store_opt_save('goal_percent', (string)max(1, min(25, in_int('goal_percent', 10, $_POST))));
            store_opt_save('goal_hours', (string)max(1, min(720, in_int('goal_hours', 72, $_POST))));
            store_opt_save('goal', (string)$goal);
            goal_update();
            staff_log('Changed the community goal');
            $said = staff_done($goal > 0 ? 'Saved. Players see a percentage, never the sum.' : 'There is no goal now.');
        }
    } elseif ($do === 'limits') {
        foreach (array_keys(patron_limits()) as $k) {
            store_opt_save('a_day_' . $k, (string)max(0, min($k === 'temple' ? 1000 : 24, in_int($k, 0, $_POST))));
        }
        staff_log('Changed the daily limits on what gold buys: ' . json_encode(patron_limits()));
        $said = staff_done('Saved. The limits count from now.');
    }
}

$token = request_csrf_code('staff_store');
$p = fn (int $pence, ?string $c = null): string => store_price($pence, $c ?? $cur);
$ago = fn (int $at): string => $at > 0 ? date('j M Y, H:i', $at) : 'never';
$states = ['paid' => ['Paid', 'good'], 'new' => ['Not paid yet', ''], 'failed' => ['Failed', 'bad'], 'expired' => ['Never paid', ''], 'dropped' => ['Changed their mind', ''], 'refunded' => ['Refunded', 'bad'], 'disputed' => ['Disputed', 'bad']];
$tag = fn (array $o): string => "<span class='tag {$states[$o['state']][1]}'>" . (store_held($o) ? 'Paid, held' : $states[$o['state']][0]) . '</span>';
$secret = store_setting('stripe_secret');
$test = $secret !== '' && !str_starts_with($secret, 'sk_live_') && !str_starts_with($secret, 'rk_live_');

echo staff_page_head('The store') . "<nav class='tabs' aria-label='The store'>";
foreach ($views as $k => $name) {
    echo "<a href='staff_store.php?v={$k}'" . ($k === $v ? " class='on' aria-current='page'" : '') . ">{$name}</a>";
}
echo '</nav>' . ($test ? "<p class='ss-test'>" . ui_icon('alert', 18) . '<span><b>Stripe is in test mode.</b> Orders work from start to finish, but no real money moves.</span></p>' : '') . $said;

$check = $db->all("SELECT `id`, `title`, `look`, `paid_at`, `created` FROM `v4_orders` WHERE `look` <> '' ORDER BY `id` DESC LIMIT 10");
if ($check && in_array($v, ['takings', 'orders'], true) && !isset($_GET['o'])) {
    echo "<section class='ss-look'><h4>These need you</h4><ul>";
    foreach ($check as $o) {
        echo "<li><a href='staff_store.php?v=orders&amp;o={$o['id']}'>Order {$o['id']}, " . e($o['title']) . '</a><span>' . e($o['look']) . '</span></li>';
    }
    echo '</ul></section>';
}

if ($v === 'takings') {
    $t = store_takings();
    $from = strtotime('today -29 days');
    $by = array_column($db->all("SELECT DATE(FROM_UNIXTIME(`paid_at`)) AS `d`, SUM(`worth`) AS `s`, COUNT(*) AS `n` FROM `v4_orders` WHERE `paid_at` >= ? AND `state` = 'paid' GROUP BY `d`", [$from]), null, 'd');
    $top = max(1, ...array_map(fn (array $r): int => (int)$r['s'], array_values($by)) ?: [1]);
    $bars = '';
    for ($i = 0; $i < 30; $i++) {
        $d = date('Y-m-d', strtotime("+{$i} days", $from));
        $s = (int)($by[$d]['s'] ?? 0);
        $says = date('j F', strtotime($d)) . ': ' . $p($s) . ($s > 0 ? ' from ' . staff_count((int)$by[$d]['n'], 'order') : '');
        $bars .= "<li tabindex='0' aria-label='{$says}'><i style='height:" . ($s > 0 ? max(3, (int)round($s * 100 / $top)) : 0) . "%'></i><span>{$says}</span></li>";
    }
    $year = $db->all("SELECT DATE_FORMAT(FROM_UNIXTIME(`paid_at`), '%Y-%m') AS `m`, SUM(IF(`state` = 'paid', `worth`, 0)) AS `s`, SUM(`state` = 'paid') AS `n`, SUM(IF(`state` IN ('refunded', 'disputed'), `worth`, 0)) AS `back` FROM `v4_orders` WHERE `paid_at` >= ? GROUP BY `m` ORDER BY `m` DESC", [strtotime(date('Y-m-01') . ' -11 months')]);
    $sells = $db->all("SELECT `title`, COUNT(*) AS `n`, COUNT(DISTINCT `buyer`) AS `who`, SUM(`worth`) AS `s` FROM `v4_orders` WHERE `state` = 'paid' AND `paid_at` >= ? GROUP BY `good`, `title` ORDER BY `s` DESC LIMIT 12", [time() - 90 * 86400]);
    $members = array_column($db->all("SELECT `p`.`value` AS `t`, COUNT(*) AS `n` FROM `v3_perks` AS `p` INNER JOIN `users` AS `u` ON `u`.`userid` = `p`.`userid` WHERE `p`.`perk` = 'member' AND `u`.`donatordays` > 0 GROUP BY `p`.`value`"), 'n', 't');
    $subs = $db->row("SELECT COALESCE(SUM(`state` <> 'ended' AND `stopping` = 0), 0) AS `on`, COALESCE(SUM(`state` <> 'ended' AND `stopping` = 1), 0) AS `stop`, COALESCE(SUM(`state` = 'late'), 0) AS `late` FROM `v4_subs`");
    echo "<div class='ss-top'><section><h4>The last 30 days</h4><p class='ss-sum'><b>{$p($t['month'])}</b> from " . staff_count($t['count_month'], 'order') . ". {$p($t['today'])} of it today." . "</p><ol class='ss-bars'>{$bars}</ol><p class='ss-ends'><span>" . date('j M', $from) . '</span><span>Today</span></p></section>
    <section><h4>Members now</h4><dl class=\'ss-dl\'>';
    foreach (MCC_TIERS as $k => $T) {
        echo "<div><dt>{$T['name']}</dt><dd>" . number_format((int)($members[$k] ?? 0)) . '</dd></div>';
    }
    echo "<div><dt>Renewing by the month</dt><dd>{$subs['on']}</dd></div>" . ((int)$subs['stop'] ? "<div><dt>Stopping at the end of the month</dt><dd>{$subs['stop']}</dd></div>" : '') . ((int)$subs['late'] ? "<div><dt>Last payment refused</dt><dd>{$subs['late']}</dd></div>" : '')
        . "<div><dt>Refunded or disputed, 30 days</dt><dd>{$t['refunded_month']}</dd></div></dl></section></div><h4>What sells, over 90 days</h4>"
        . staff_table(['Pack', 'Sold', 'Buyers', 'Taken'], array_map(fn (array $r): array => [e($r['title']), $r['n'], $r['who'], $p((int)$r['s'])], $sells), 'Nothing has been sold yet.')
        . '<h4>By month</h4>' . staff_table(['Month', 'Orders', 'Taken', 'Given back'], array_map(fn (array $r): array => [date('F Y', strtotime($r['m'] . '-01')), $r['n'], $p((int)$r['s']), (int)$r['back'] ? $p((int)$r['back']) : ''], $year), 'No months to show yet.')
        . (count(store_currencies()) > 1 ? "<p class='quiet'>Payments in other money are counted at the price the same pack has in " . strtolower(MCC_STORE_MONEY[$cur][2]) . '.</p>' : '') . "<p class='quiet'>This is what players paid. Stripe and PayPal take their fee out of it, and their own reports are the ones to use for tax.</p>";
} elseif ($v === 'orders' && ($id = in_int('o', 0, $_GET)) > 0) {
    $o = $db->row('SELECT `o`.*, `b`.`username` AS `b_name`, `r`.`username` AS `r_name` FROM `v4_orders` AS `o` LEFT JOIN `users` AS `b` ON `b`.`userid` = `o`.`buyer` LEFT JOIN `users` AS `r` ON `r`.`userid` = `o`.`receiver` WHERE `o`.`id` = ?', [$id]);
    if ($o === null) {
        page_stop('No such order', 'There is no order with that number.', 'help', 'staff_store.php?v=orders', 'Orders');
    }
    $given = json_decode((string)$o['given'], true) ?: [];
    $taken = array_diff_key(json_decode((string)$o['taken'], true) ?: [], ['part' => 1, 'seen' => 1]);
    $line = fn (string $dt, string $dd): string => $dd === '' ? '' : "<div><dt>{$dt}</dt><dd>{$dd}</dd></div>";
    echo "<p><a href='staff_store.php?v=orders'>&larr; All orders</a></p><div class='ss-order'><section><h4>Order {$o['id']}: " . e($o['title']) . " {$tag($o)}</h4>" . ($o['look'] !== '' ? "<div class='ss-warn'>" . ui_icon('alert', 18) . '<span>' . e($o['look']) . '</span>' . staff_button('staff_store.php?v=orders&o=' . $id, 'staff_store', 'I have dealt with it', ['do' => 'seen', 'o' => $id, 'read' => md5($o['look'])], 'ghost', $token) . '</div>' : '') . "<dl class='ss-dl'>"
        . $line('Paid by', staff_who((int)$o['buyer'], $o['b_name'])) . ((int)$o['receiver'] !== (int)$o['buyer'] ? $line('For', staff_who((int)$o['receiver'], $o['r_name']) . ((int)$o['anon'] ? ' (not told who it is from)' : '')) : '')
        . $line('Price', $p((int)$o['pence'], $o['currency']) . ((int)$o['list_pence'] !== (int)$o['pence'] ? ', listed at ' . $p((int)$o['list_pence'], $o['currency']) : '')) . $line('Why less', e($o['off_why']))
        . $line('What was agreed', e(implode(', ', store_says(store_contents($o['contents']))))) . $line('First-purchase bonus', (int)$o['bonus'] ? $o['bonus'] . ' gold' : '')
        . $line('Handed over', $given ? e(isset($given['as_code']) ? 'As the gift code ' . code_show($given['as_code']) : (implode(', ', store_says(store_contents($given['contents'] ?? $given))) ?: 'Yes')) : 'Nothing yet')
        . $line('Taken back', $taken ? e(implode(', ', store_says(store_contents($taken))) ?: 'Nothing was left to take') : '') . $line('Could not be taken back', e($o['missing'])) . $line('Money returned', (int)$o['refunded_pence'] ? $p((int)$o['refunded_pence'], $o['currency']) : '')
        . $line('Note with it', e($o['note'])) . $line('Renews', (int)$o['renews'] === 1 ? 'Every month' : ((int)$o['renews'] === 2 ? 'This was a renewal' : '')) . $line('Paid through', ucfirst(e($o['provider'])))
        . $line('Payment', e($o['pay_ref'])) . $line('Checkout', e((string)$o['session_ref'])) . $line('Invoice', e((string)$o['invoice_ref'])) . $line('Subscription', e($o['sub_ref'])) . $line('Customer', e($o['customer_ref'])) . '</dl>'
        . "<p class='quiet'>To give the money back, do it on " . ($o['provider'] === 'paypal' ? 'PayPal' : 'Stripe') . '. The game hears about it, takes back what has not been spent and tells you what it could not.</p></section><section><h4>What happened</h4><ol class=\'ss-story\'>';
    foreach ($db->all('SELECT `at`, `what` FROM `v4_order_log` WHERE `order_id` = ? ORDER BY `id` LIMIT 200', [$id]) as $l) {
        echo '<li><time>' . $ago((int)$l['at']) . '</time>' . e($l['what']) . '</li>';
    }
    echo '</ol></section></div>';
} elseif ($v === 'orders') {
    $q = trim(in_str('q', 120, '', $_GET));
    $state = in_choice('state', array_keys($states), '', $_GET);
    $st = max(0, min(1000000, in_int('st', 0, $_GET)));
    $where = $state !== '' ? ['`o`.`state` = ?'] : [];
    $args = $state !== '' ? [$state] : [];
    if ($q !== '') {
        // a number is an order or a player; words are a player's name, or a reference copied from Stripe or PayPal
        if (ctype_digit($q) && strlen($q) < 10) {
            $where[] = '(`o`.`id` = ? OR `o`.`buyer` = ? OR `o`.`receiver` = ?)';
            array_push($args, $q, $q, $q);
        } else {
            $ids = $db->all('SELECT `userid` FROM `users` WHERE `username` = ? OR `username` LIKE ? LIMIT 50', [$q, addcslashes($q, '%_\\') . '%']);
            $in = implode(',', array_map('intval', array_column($ids, 'userid'))) ?: '0';
            $where[] = "(`o`.`buyer` IN ({$in}) OR `o`.`receiver` IN ({$in}) OR `o`.`ref` = ? OR `o`.`pay_ref` = ? OR `o`.`session_ref` = ? OR `o`.`invoice_ref` = ? OR `o`.`sub_ref` = ? OR `o`.`code` = ?)";
            array_push($args, $q, $q, $q, $q, $q, code_clean($q) ?: '-');
        }
    }
    $sql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
    $total = (int)$db->value('SELECT COUNT(*) FROM `v4_orders` AS `o`' . $sql, $args);
    $rows = $db->all("SELECT `o`.`id`, `o`.`title`, `o`.`currency`, `o`.`pence`, `o`.`state`, `o`.`created`, `o`.`paid_at`, `o`.`buyer`, `o`.`receiver`, `o`.`as_code`, `b`.`username` FROM `v4_orders` AS `o` LEFT JOIN `users` AS `b` ON `b`.`userid` = `o`.`buyer`{$sql} ORDER BY `o`.`id` DESC LIMIT 40 OFFSET {$st}", $args);
    echo "<form class='ss-find' action='staff_store.php' method='get'><input type='hidden' name='v' value='orders' /><label>Order, player, or a payment reference<input type='search' name='q' value='" . e($q) . "' maxlength='120' /></label><label>State<select name='state'><option value=''>Any</option>";
    foreach ($states as $k => [$name]) {
        echo "<option value='{$k}'" . ($k === $state ? ' selected' : '') . ">{$name}</option>";
    }
    echo '</select></label><button>Find</button></form>' . staff_table(['Order', 'When', 'Who', 'What', 'Price', 'State'], array_map(fn (array $o): array => ["<a href='staff_store.php?v=orders&amp;o={$o['id']}'>{$o['id']}</a>", $ago((int)$o['created']), staff_who((int)$o['buyer'], $o['username']),
        e($o['title']) . ((int)$o['as_code'] ? ', as a code' : ((int)$o['receiver'] !== (int)$o['buyer'] ? ', a gift' : '')), $p((int)$o['pence'], $o['currency']), $tag($o)], $rows), $q !== '' || $state !== '' ? 'Nothing like that.' : 'No orders yet.')
        . staff_pages('staff_store.php?v=orders&q=' . rawurlencode($q) . '&state=' . $state, $total, 40, $st);
} elseif ($v === 'goods') {
    $goods = store_goods(true);
    $id = in_int('g', 0, $_GET);
    $new = isset($_GET['new']);
    if ($new || isset($goods[$id])) {
        $g = $goods[$id] ?? ['id' => 0, 'kind' => 'kit', 'name' => '', 'words' => '', 'contents' => [], 'prices' => [], 'per_player' => 0, 'from_at' => 0, 'until_at' => 0, 'sort' => 50, 'live' => 0];
        $typed = $said !== '' && isset($_POST['kind']) ? ss_good($_POST) : null;
        $g = is_array($typed) ? $typed : $g;
        $c = $g['contents'];
        $f = '';
        foreach (store_currencies() as $x) {
            $f .= staff_field('Price in ' . MCC_STORE_MONEY[$x][2], 'price_' . $x, isset($g['prices'][$x]) ? number_format($g['prices'][$x] / 100, 2, '.', '') : '', 'text', 'Everybody pays the same. Empty hides it.');
        }
        $ticks = fn (string $name, array $all, array $on): string => implode('', array_map(fn (string $k, array $one): string => "<label><input type='checkbox' name='{$name}[]' value='{$k}'" . (in_array($k, $on, true) ? ' checked' : '') . ' /> ' . e($one['name']) . ' <small>' . $one['price'] . '</small></label>', array_keys($all), $all));
        $f = staff_field('Name', 'name', $g['name']) . staff_select('Kind', 'kind', MCC_STORE_KINDS, $g['kind']) . "<div class='sf sf-wide'><label for='ss-words'>A line about it</label><input type='text' id='ss-words' name='words' maxlength='400' value='" . e($g['words']) . "' /></div>{$f}"
            . '<h4>What is in it</h4>' . staff_field('Gold', 'crystals', $c['crystals'] ?? 0, 'number') . staff_select('Membership', 'tier', [0 => 'None'] + array_map(fn (array $t): string => $t['name'], MCC_TIERS), $c['tier'] ?? 0) . staff_field('Days of membership', 'days', $c['days'] ?? 0, 'number')
            . staff_field('Membership passes', 'pass', $c['pass'] ?? 0, 'number', 'Items a player can use or sell.') . staff_field('Refills', 'refills', $c['refills'] ?? 0, 'number', 'Any bar. Daily limits still count.') . staff_field('Hours of finishing now', 'hours', $c['hours'] ?? 0, 'number', 'Daily limits still count.')
            . "<fieldset class='ss-ticks'><legend>Lasting upgrades, with their price in gold</legend>" . $ticks('up', MCC_UPGRADES, $c['up'] ?? []) . "</fieldset><fieldset class='ss-ticks'><legend>Looks</legend><label><input type='checkbox' name='colour' value='1'" . (isset($c['colour']) ? ' checked' : '') . ' /> Name in colour <small>' . MCC_STORE_WORTH['colour'] . '</small></label>' . $ticks('pins', MCC_PERK_BADGES, $c['pins'] ?? []) . '</fieldset>'
            . '<h4>When, and how often</h4>' . staff_field('On sale from', 'from', (int)$g['from_at'] ? date('Y-m-d', (int)$g['from_at']) : '', 'date', 'Empty: from now.') . staff_field('Until the end of', 'until', (int)$g['until_at'] ? date('Y-m-d', (int)$g['until_at']) : '', 'date', 'Empty: for good. Players are not shown a countdown.')
            . staff_field('How many one player can buy', 'per_player', $g['per_player'], 'number', '0 is no limit.') . staff_field('Place on the shelf', 'sort', $g['sort'], 'number', 'Lower comes first.') . staff_field('On sale', 'live', (int)$g['live'] === 1, 'checkbox');
        echo "<p><a href='staff_store.php?v=goods'>&larr; Everything on the shelf</a></p><div class='ss-edit'>" . staff_form('staff_store.php?v=goods' . ($id ? "&g={$id}" : '&new=1'), 'staff_store', $f, $id ? 'Save it' : 'Add it', ['do' => 'good', 'id' => $id], 'ss-good', $token)
            . "<aside><h4 class='ss-how'>How it will look</h4><div id='ss-preview' aria-live='polite'>" . ss_preview($g['name'] !== '' ? $g : 'Fill it in and it appears here.') . '</div></aside></div>';
    } else {
        foreach (store_warnings($goods, store_currencies()) as $w) {
            echo "<p class='ss-warn'>" . ui_icon('alert', 18) . '<span>' . e($w) . '</span></p>';
        }
        echo "<p class='ss-act'><a class='btn' href='staff_store.php?v=goods&amp;new=1'>Add something</a><a class='btn ghost' href='store.php'>See the store</a></p>";
        foreach (MCC_STORE_KINDS as $kind => $name) {
            echo "<h4>{$name}</h4>" . staff_table(['Name', 'In it', 'Price', 'Limit', 'State', ''], array_map(fn (array $g): array => ['<b>' . e($g['name']) . '</b>', e(implode(', ', store_says($g['contents']))), implode('<br />', array_map(fn (string $x): string => isset($g['prices'][$x]) ? store_price($g['prices'][$x], $x) : 'None in ' . strtoupper($x), store_currencies())),
                (int)$g['per_player'] ? $g['per_player'] . ' each' : '', store_on_sale($g) ? "<span class='tag good'>On sale</span>" : "<span class='tag'>" . ((int)$g['live'] ? 'Outside its dates' : 'Off') . '</span>', "<a class='btn ghost' href='staff_store.php?v=goods&amp;g={$g['id']}'>Change<span class='sr'> " . e($g['name']) . '</span></a>'], array_filter($goods, fn (array $g): bool => $g['kind'] === $kind)), 'None.');
        }
    }
} elseif ($v === 'codes') {
    $codes = $db->all("SELECT `c`.*, `u`.`username`, (SELECT COUNT(*) FROM `v4_orders` AS `o` WHERE `o`.`code` = `c`.`code` AND `o`.`state` = 'paid') AS `sold` FROM `v4_codes` AS `c` LEFT JOIN `users` AS `u` ON `u`.`userid` = `c`.`made_by` ORDER BY `c`.`created` DESC LIMIT 100");
    echo "<div class='ss-two'><section><h4>Money off</h4><p>Anybody can use it once, on one order.</p>" . staff_form('staff_store.php?v=codes', 'staff_store', staff_field('Code', 'code', '', 'text', 'Letters and numbers, at least four.') . staff_field('Percent off', 'percent', 10, 'number') . staff_field('How many times in all', 'uses', 100, 'number') . staff_field('Last day', 'until', '', 'date', 'Empty: until you end it.'), 'Make it', ['do' => 'off'], '', $token)
        . '</section><section><h4>A gift</h4><p>Whoever types it in has the pack, free. For prizes and apologies.</p>' . staff_form('staff_store.php?v=codes', 'staff_store', staff_select('What it gives', 'good', array_map(fn (array $g): string => $g['name'], store_goods())) . staff_field('For how many players', 'uses', 1, 'number') . staff_field('Last day', 'until', '', 'date', 'Empty: until you end it.'), 'Make it', ['do' => 'gift'], '', $token) . '</section></div><h4>Every code</h4>'
        . staff_table(['Code', 'Does', 'Used', 'Ends', 'Made by', ''], array_map(fn (array $c): array => ["<code>" . e(code_show($c['code'])) . '</code>', $c['kind'] === 'off' ? "{$c['percent']}% off" : 'Gives ' . e($c['title']) . ((int)$c['order_id'] ? " (<a href='staff_store.php?v=orders&amp;o={$c['order_id']}'>bought</a>)" : ''),
            ($c['kind'] === 'off' ? $c['sold'] : $c['uses']) . ' of ' . $c['uses_max'], (int)$c['until_at'] ? date('j M Y', (int)$c['until_at']) : '', staff_who((int)$c['made_by'], $c['username']),
            (int)$c['live'] && !((int)$c['until_at'] > 0 && (int)$c['until_at'] < time()) ? staff_button('staff_store.php?v=codes', 'staff_store', 'End it', ['do' => 'end', 'code' => $c['code']], 'ghost', $token) : 'Ended'], $codes), 'No codes yet.');
} elseif ($v === 'balance') {
    $lim = patron_limits();
    $a = patron_ahead($lim);
    $cost = store_crystals_pence($a['crystals'], $cur);
    $ceiling = (int)store_opt('ceiling');
    $needle = min(100, $a['days'] / 40 * 100);
    echo "<div class='ss-dial'><p><b>{$a['days']}</b> days</p><div><h4>is how far ahead money can put somebody in a month</h4><p>That is beside a player just as busy who pays nothing. It takes " . number_format($a['crystals']) . ' gold' . ($cost > 0 ? ', about ' . $p($cost) : '') . ', and pressing every button every day.' . ($ceiling > 0 && $cost > $ceiling ? ' Your monthly ceiling of ' . $p($ceiling) . ' stops them before that.' : '') . "</p>
    <div class='ss-scale' role='img' aria-label='{$a['days']} on a scale of 0 to 40 days'><i style='left:{$needle}%'></i></div><p class='ss-marks'><span>0: only looks</span><span>10: comfort</span><span>20: people will grumble</span><span>40: they paid to win</span></p></div></div><h4>Where it comes from</h4>"
        . "<ul class='ss-of'>" . implode('', array_map(fn (string $k, float $d): string => "<li><span>{$k}</span><i><u style='width:" . round($d / max(1, ...array_values($a['of'])) * 100) . "%'></u></i><b>{$d}</b></li>", array_keys($a['of']), $a['of'])) . '</ul><h4>Turn it up or down</h4><p>What gold can buy in a day. Nobody can go past these, however much they spend.</p>'
        . staff_form('staff_store.php?v=balance', 'staff_store', staff_field('Brave refills', 'brave', $lim['brave'], 'number', 'By far the strongest: crimes are most of a day.') . staff_field('Energy refills', 'energy', $lim['energy'], 'number') . staff_field('Will refills', 'will', $lim['will'], 'number') . staff_field('Health refills', 'hp', $lim['hp'], 'number', 'Not counted above: they save a walk, not a day.')
            . staff_field('Hours of finishing now', 'hours', $lim['hours'], 'number', 'Up to 24.') . staff_field('Gold the Assay Office turns into money', 'temple', $lim['temple'], 'number', 'This is new money. Keep it low.'), 'Save the limits', ['do' => 'limits'], '', $token)
        . "<p class='quiet'>An estimate, for level 20, worked out from what the economy tool says a steady day brings. At lower levels money goes further. Gold and passes sold to other players are not counted: the money comes out of the buyer's pocket, so it moves but the game does not make more of it.</p>";
} else {
    $heard = $db->all('SELECT * FROM `v4_store_calls` ORDER BY `id` DESC LIMIT 12');
    $last = fn (string $who): ?array => array_values(array_filter($heard, fn (array $r): bool => $r['provider'] === $who && !in_array($r['said'], ['not signed', 'refused'], true)))[0] ?? null;
    $url = 'https://' . determine_game_urlbase();
    $https = !preg_match('/^(127\.|localhost|192\.168\.|10\.)/', (string)$_SERVER['HTTP_HOST']);
    $list = fn (array $checks): string => "<ul class='ss-check'>" . implode('', array_map(fn (array $c): string => '<li class=\'' . ($c[0] ? 'yes' : 'no') . "'>" . ui_icon($c[0] ? 'check' : 'alert', 18) . '<span>' . ($c[0] ? '' : '<b>Not yet.</b> ') . $c[1] . '</span></li>', $checks)) . '</ul>';
    $s = $last('stripe');
    $good = array_filter(store_goods(), fn (array $g): bool => store_on_sale($g) && isset($g['prices'][$cur]));
    $checks = [[store_key_real(), $secret === '' ? 'The secret key is missing from <code>config.php</code>.' : (store_key_real() ? 'The secret key is in <code>config.php</code>.' : 'The key in <code>config.php</code> is not one of Stripe\'s. Theirs begin <code>sk_test_</code> or <code>sk_live_</code> and are long.')], [store_setting('stripe_webhook_secret') !== '', store_setting('stripe_webhook_secret') !== '' ? 'The signing secret is in <code>config.php</code>.' : 'The signing secret is missing from <code>config.php</code>.'],
        [$s !== null, $s !== null ? 'Stripe has spoken to the game. Last heard: ' . $ago((int)$s['at']) . '.' : 'Stripe has never called the game. After step 3, buy something in test mode to see it arrive.'], [!$test && $secret !== '', !$test && $secret !== '' ? 'The key is a live one: real money.' : 'The key is a test key, so nobody can pay with real money.'],
        [$https, $https ? 'The game has an address on the internet.' : 'The game is running on your own computer, and Stripe cannot reach it there.'], [(bool)$good, $good ? staff_count(count($good), 'pack') . ' on sale.' : 'Nothing is on sale.']];
    $ready = !array_filter($checks, fn (array $c): bool => !$c[0]);
    echo "<section class='ss-ready " . ($ready ? 'yes' : 'no') . "'><h4>" . ($ready ? 'Ready to take money' : (store_ways() ? 'Working, but not ready for real money' : 'Not ready to take money')) . '</h4>' . $list($checks) . "</section><div class='ss-two'><section><h4>Stripe, step by step</h4><ol class='ss-steps'>
    <li>Make an account at stripe.com and finish the questions about your business and bank.</li>
    <li>In Stripe, find <b>Developers</b>, then <b>API keys</b>. Copy the <b>secret key</b>. Open <code>config.php</code> on your server and put this line above the last one, which is <code>];</code>:<pre>    'stripe_secret' =&gt; 'sk_test_...',</pre>Start with the test key. Never send that key to anybody or type it into a page.</li>
    <li>In Stripe, add a <b>webhook endpoint</b> with this address:<pre>" . e($url) . '/stripe_webhook.php</pre>and choose these events:<pre>' . implode("\n", MCC_STORE_EVENTS) . "</pre>Stripe then shows a <b>signing secret</b>. Put it in <code>config.php</code> too:<pre>    'stripe_webhook_secret' =&gt; 'whsec_...',</pre></li>
    <li>Buy something yourself, with Stripe's test card 4242 4242 4242 4242, any later date and any three numbers. It should arrive within a few seconds, and show under Orders.</li>
    <li>Refund it in Stripe, and check that the game took it back.</li><li>Do steps 2 and 3 again with Stripe's test mode off. The live key begins <code>sk_live_</code>, and the live webhook has a signing secret of its own.</li></ol></section>
    <section><h4>PayPal, if you want it</h4>" . $list([[paypal_ready(), paypal_ready() ? 'Your PayPal address is ' . e((string)$set['paypal']) . '.' : 'No PayPal address is set.'], [store_opt('paypal') === '1', store_opt('paypal') === '1' ? 'It is turned on.' : 'It is turned off.']]) . "<ol class='ss-steps'><li>You need a business account. Put its email address in the box at the end of this page.</li><li>In PayPal, turn on <b>Instant Payment Notifications</b> with this address:<pre>" . e($url) . "/ipn_donator.php</pre></li><li>Turn it on below. It is only for paying once: renewing memberships go through Stripe.</li></ol>
    <h4>What they last said</h4>" . staff_table(['When', 'Who', 'What', 'The game said'], array_map(fn (array $r): array => [$ago((int)$r['at']), e(ucfirst($r['provider'])), e($r['type']), e($r['said'])], $heard), 'Nothing yet.') . '</section></div>';
    $ticks = '';
    foreach (MCC_STORE_MONEY as $x => [$sign, , $name]) {
        $ticks .= "<label><input type='checkbox' name='cur[]' value='{$x}'" . (in_array($x, store_currencies(), true) ? ' checked' : '') . " /> {$name}</label>";
    }
    $goal = (int)store_opt('goal');
    echo '<h4>How it takes money</h4>' . staff_form('staff_store.php?v=setup', 'staff_store', staff_select('Your own currency', 'main', array_map(fn (array $m): string => $m[2], MCC_STORE_MONEY), $cur) . "<fieldset class='ss-ticks'><legend>Prices shown in</legend>{$ticks}</fieldset>" . staff_field('The most one player can spend in a month', 'ceiling', (int)store_opt('ceiling') ? number_format((int)store_opt('ceiling') / 100, 2, '.', '') : '', 'text', 'Players can set a lower limit of their own. Empty: no ceiling.')
        . staff_field('Gold with a first purchase', 'first_bonus', (int)store_opt('first_bonus'), 'number', 'Once for each player. 0 for none.') . staff_field('Your PayPal email address', 'paypal_mail', (string)($set['paypal'] ?? ''), 'email') . staff_field('Take PayPal too', 'paypal', store_opt('paypal') === '1', 'checkbox'), 'Save', ['do' => 'money'], '', $token)
        . '<h4>The month&#039;s costs</h4><p>Set what the game costs you to run. When players have met it, everybody gets a bonus, whether they paid or not.</p>' . staff_form('staff_store.php?v=setup', 'staff_store', staff_field('Costs in a month', 'goal', $goal ? number_format($goal / 100, 2, '.', '') : '', 'text', 'Empty: no goal. Players see a percentage only.') . staff_select('What everybody gets', 'goal_kind', array_map(ucfirst(...), MCC_GOAL_KINDS), store_opt('goal_kind', 'crime_pay')) . staff_field('How much more, in percent', 'goal_percent', goal_percent(), 'number', 'Up to 25.') . staff_field('For how many hours', 'goal_hours', (int)store_opt('goal_hours', '72'), 'number'), 'Save', ['do' => 'goal'], '', $token)
        . "<h4>The words beside the pay button</h4><p class='ss-warn'>" . ui_icon('alert', 18) . '<span>This wording was written for you to have checked by somebody who knows UK consumer law. It is not legal advice.</span></p>' . staff_form('staff_store.php?v=setup', 'staff_store', staff_field('After "I want it to start at once."', 'terms', shop_terms(), 'textarea', 'Empty: the wording the game came with.'), 'Save', ['do' => 'words'], '', $token);
}
$h->endpage();
