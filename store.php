<?php
declare(strict_types=1);
/**
 * LMCodes: the store. The window, the kits, the club and the pass; and the counter (?buy=), where what is in it, what it
 * costs and what happens next are all said before anybody pays. The work is in engine/mods/Store.php, the drawings in
 * engine/mods/Storefront.php, and the club's room and its keepsakes in engine/mods/ClubRoom.php.
 */
global $db, $ir, $userid, $h, $set;
require_once('globals.php');
$said = '';
$open = store_ways();
if (in_array($_GET['cur'] ?? '', store_currencies(), true)) {
    $_SESSION['store_currency'] = $_GET['cur'];
}
$cur = store_currency();
$base = 'https://' . determine_game_urlbase();
$do = in_choice('do', ['order', 'redeem', 'drop', 'gift'], '', $_POST);
if ($do !== '' && !verify_csrf_code('store_' . $do, in_str('verf', 64, '', $_POST))) {
    $said = play_expired();
} elseif ($do === 'redeem') {
    $r = code_redeem($userid, in_str('gift_code', 40, '', $_POST));
    $said = is_string($r) ? play_outcome('info', 'Not that one', e($r)) : play_outcome('win', e($r['title']), 'It is yours: ' . e(implode(', ', store_says(store_contents($r['contents'])))) . '.');
} elseif ($do === 'gift') {
    $why = club_gift_take($userid);
    $said = $why === null ? play_outcome('win', MCC_CLUB_GIFTS[club_month() % 100][0], 'It is on your shelf, for good. ' . MCC_CLUB_GIFTS[club_month() % 100][1]) : play_outcome('info', 'Not this time', e($why));
} elseif ($do === 'drop') {
    $said = store_drop($userid, in_str('ref', 24, '', $_POST)) ? play_outcome('info', 'Forgotten', 'That order is closed. Nothing was charged.') : play_outcome('info', 'It is not open', 'That order is paid or closed already.');
} elseif ($do === 'order') {
    $for = in_choice('for', ['me', 'gift', 'code'], 'me', $_POST);
    $who = $for === 'gift' ? player_find(in_str('who', 60, '', $_POST)) : null;
    $o = $for === 'gift' && $who === null ? 'There is no player called that.' : ($for === 'gift' && (int)$who['userid'] === $userid ? 'That is you. Buy it for yourself instead.' : store_order($userid, in_int('buy', 0, $_POST), [
        'currency' => $cur, 'provider' => in_choice('way', ['stripe', 'paypal'], $open[0] ?? 'stripe', $_POST), 'renew' => in_str('pay', 8, '', $_POST) === 'month', 'receiver' => (int)($who['userid'] ?? $userid), 'as_code' => $for === 'code',
        'note' => in_str('note', 200, '', $_POST), 'anon' => isset($_POST['anon']), 'code' => in_str('code', 40, '', $_POST), 'back' => in_str('back', 120, '', $_POST), 'pence' => in_int('pence', 0, $_POST),
        'agreed' => isset($_POST['adult'], $_POST['now'])]));
    if (is_string($o)) {
        $said = play_outcome('info', 'Not ordered', e($o));
        $_GET = ['buy' => in_str('buy', 9, '', $_POST), 'for' => $for, 'code' => in_str('code', 40, '', $_POST), 'back' => in_str('back', 120, '', $_POST)] + $_GET;
    } elseif ($o['provider'] === 'paypal') {
        echo "<section class='stop'>" . ui_icon('lock', 40) . '<h3>' . e($o['title']) . '</h3><p>PayPal takes it from here. The game never sees your card or your PayPal password.</p>' . paypal_button($o, $base) . "<a href='store.php?dropped={$o['ref']}'>Leave it</a></section>";
        $h->endpage();
        exit;
    } elseif (($url = store_checkout($o, $base)) !== null) {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Location: ' . $url, true, 303);
        exit;
    } else {
        $said = play_outcome('info', 'The payment page could not be opened', 'Nothing has been charged. Try again in a moment.');
        $_GET = ['buy' => (string)$o['good']] + $_GET;
    }
} elseif (isset($_GET['dropped'])) {
    // back from the payment page without paying. It says so, and only the player's own unpaid order can be closed this way
    $said = store_drop($userid, in_str('dropped', 24, '', $_GET)) ? play_outcome('info', 'Nothing was charged', 'You came back without paying, so the order is closed.') : '';
}

$goods = store_goods();
$shut = "<p class='note'>" . ui_icon('lock', 18) . '<span>The store is not open yet: this is what will be in it.' . (staff_can('administrator') ? " <a href='staff_store.php?v=setup'>Set up payments</a>" : '') . '</span></p>';
$good = $goods[in_int('buy', 0, $_GET)] ?? null;

// ---- the counter
if ($good !== null) {
    $back = store_back(in_str('back', 120, '', $_GET));
    $for = in_choice('for', ['me', 'gift', 'code'], 'me', $_GET);
    $code = in_str('code', 40, '', $_GET);
    $peek = $code !== '' ? code_peek($userid, $code) : null;
    $q = store_quote($userid, $good, $cur, $for === 'me', is_array($peek) ? $peek : null);
    if (is_string($q)) {
        page_stop('Not for you just now', e($q), 'cart', 'store.php', 'Back to the store');
    }
    $c = $q['contents'];
    $price = store_price($q['pence'], $cur);
    $limit = spend_limit($userid);
    $over = store_spent($userid) + $q['pence'] > $limit['pence'];
    $member = $good['kind'] === 'member';
    $art = match ($good['kind']) { 'crystals' => shop_vessel((int)max(0, min(4, floor(log(max(1, ($c['crystals'] ?? 1) / 30), 2.6))))), 'pass' => shop_ticket($price), 'member' => shop_door(), default => shop_case($c, (int)$good['id']) };
    $link = fn (string $f): string => 'store.php?buy=' . $good['id'] . ($f !== 'me' ? "&amp;for={$f}" : '') . ($code !== '' ? '&amp;code=' . e(rawurlencode($code)) : '') . ($back !== '' ? '&amp;back=' . e(rawurlencode($back)) : '');
    echo "<nav class='way'><a href='" . ($back !== '' ? e($back) : 'store.php') . "'>&larr; " . ($back !== '' ? 'Back to where you were' : 'The window') . "</a></nav>{$said}" . ($open ? '' : $shut) . "<div class='counter'><section class='what'><div class='art k-{$good['kind']}'>{$art}</div><h3>" . e($good['name']) . '</h3><p>' . e($good['words']) . "</p><ul class='holds'>";
    foreach (store_says($c) as $line) {
        echo '<li>' . e($line) . '</li>';
    }
    echo '</ul>';
    foreach ($c['up'] ?? [] as $k) {
        echo "<p class='explain'><b>" . e(MCC_UPGRADES[$k]['name']) . '.</b> ' . e(MCC_UPGRADES[$k]['what']) . ' For good.</p>';
    }
    if ($member) {
        $col = $c['tier'];
        echo "<p class='explain'>While it lasts:</p><ul class='gives'>";
        foreach (shop_tier_rows([]) as $row) {
            echo $row[$col] === true ? '<li>' . ui_icon('check', 16) . "<span>{$row[0]}</span></li>" : '';
        }
        echo '</ul>';
    }
    if (isset($c['refills']) || isset($c['hours'])) {
        $lim = patron_limits();
        echo "<p class='explain'>Refills and hours keep until you use them. The usual daily limits still count: {$lim['hours']} hours of finishing now, {$lim['brave']} brave, {$lim['energy']} energy, {$lim['will']} will and {$lim['hp']} health.</p>";
    }
    $would = isset($c['tier']) && $for === 'me' ? member_would(member_tier($userid), (int)$ir['donatordays'], $c['tier'], $c['days']) : null;
    if ($would !== null && (int)$ir['donatordays'] > 0) {
        $now_tier = member_tier($userid);
        echo "<p class='explain'><b>What it does to the days you have.</b> You are " . MCC_TIERS[$now_tier]['a'] . " with {$ir['donatordays']} days left. " . ($would['tier'] !== $now_tier ? "They become {$would['changed']} days as " . MCC_TIERS[$would['tier']]['a'] . ', at what they are worth, and ' : ($c['tier'] !== $now_tier ? "Your tier stays. These days become {$would['added']} of yours, and " : 'These are added on: ')) . "you would have <b>{$would['days']} days</b>.</p>";
    }
    echo "</section><form class='till' action='store.php' method='post'>" . request_csrf_html('store_order') . "<input type='hidden' name='do' value='order' /><input type='hidden' name='buy' value='{$good['id']}' /><input type='hidden' name='for' value='{$for}' /><input type='hidden' name='pence' value='{$q['pence']}' /><input type='hidden' name='back' value='" . e($back) . "' />
    <div class='for' role='group' aria-label='Who it is for'>";
    foreach (['me' => 'For me', 'gift' => 'For another player', 'code' => 'As a gift code'] as $f => $words) {
        echo "<a href='{$link($f)}'" . ($f === $for ? " class='on' aria-current='true'" : '') . ">{$words}</a>";
    }
    echo '</div>';
    if ($for === 'gift') {
        echo "<label class='line'>Who is it for?<input type='text' name='who' value='" . e(in_str('who', 60, '', $_POST) ?: in_str('to', 60, '', $_GET)) . "' required maxlength='60' placeholder='Name or ID number' /></label><label class='line'>A note, if you like<input type='text' name='note' maxlength='200' value='" . e(in_str('note', 200, '', $_POST)) . "' /></label><label class='tick'><input type='checkbox' name='anon' value='1' /><span>Do not tell them who it is from. Staff can always see.</span></label>";
    } elseif ($for === 'code') {
        echo "<p class='quiet'>You get a code to give to whoever you like. The first to type it in has it.</p>";
    }
    echo "<dl class='sum'><div><dt>" . e($good['name']) . '</dt><dd>' . store_price($q['list'], $cur) . '</dd></div>';
    foreach ($q['off'] as [$why, $cut]) {
        echo '<div><dt>' . e($why) . '</dt><dd>&minus;' . store_price($cut, $cur) . '</dd></div>';
    }
    echo "<div class='all'><dt>To pay</dt><dd>{$price}</dd></div></dl>";
    if ($member && $for === 'me' && in_array('stripe', $open, true) && $code === '') {
        $sub = member_sub($userid);
        echo "<fieldset class='how'><legend>How often</legend><label class='tick'><input type='radio' name='pay' value='once' checked /><span><b>Once.</b> {$c['days']} days, and then it stops by itself.</span></label><label class='tick'><input type='radio' name='pay' value='month' /><span><b>Every month.</b> {$price} today, then {$price} on " . date('j F', strtotime('+1 month')) . ' and each month after, until you stop it. ' . MCC_RENEWAL_DAYS . ' days each time. You are told ' . MCC_MEMBER_REMIND_DAYS . ' days before each one, and stopping is one press.' . ($sub !== null ? ' It takes the place of the renewal you have.' : '') . '</span></label></fieldset>';
    }
    if (count($open) > 1) {
        echo "<fieldset class='how'><legend>Pay with</legend><label class='tick'><input type='radio' name='way' value='stripe' checked /><span>Card, Apple Pay or Google Pay</span></label><label class='tick'><input type='radio' name='way' value='paypal' /><span>PayPal, for paying once</span></label></fieldset>";
    }
    if (is_array($peek)) {
        echo "<input type='hidden' name='code' value='" . e($peek['code']) . "' />";
    }
    echo "<label class='tick'><input type='checkbox' name='adult' value='1' required /><span>I am 18 or over, or the person who pays the bill has said yes.</span></label>
    <label class='tick'><input type='checkbox' name='now' value='1' required /><span>I want it to start at once. " . e(shop_terms()) . "</span></label>
    <button class='big'" . ($open && !$over ? '' : ' disabled') . ">Pay {$price}</button>
    <p class='quiet'>" . ($over ? '<b>That would go over the limit for this month.</b> ' : '') . 'You pay on ' . (in_array('stripe', $open, true) || !$open ? "Stripe's" : "PayPal's") . ' own page; the game never sees your card. ' . ($limit['pence'] < PHP_INT_MAX ? 'You have spent ' . store_price(store_spent($userid)) . ' of the ' . store_price($limit['pence']) . ' ' . ($limit['own'] ? 'you allow yourself' : 'anybody can spend here') . " in a month. <a href='purchases.php#limit'>Set your own limit</a>" : "<a href='purchases.php#limit'>Set a monthly limit</a>") . "</p></form>
    <form class='code' action='store.php' method='get'><input type='hidden' name='buy' value='{$good['id']}' /><input type='hidden' name='for' value='{$for}' /><input type='hidden' name='back' value='" . e($back) . "' /><label>Discount code<input type='text' name='code' maxlength='40' value='" . e($code) . "' /></label><button class='ghost'>Use it</button>" . (is_string($peek) ? "<p class='bad'>" . e($peek) . '</p>' : '') . '</form></div>';
    $h->endpage();
    exit;
}

// ---- the street outside
$on = array_filter($goods, fn (array $g): bool => store_on_sale($g) && isset($g['prices'][$cur]));
$kind = fn (string $k): array => array_filter($on, fn (array $g): bool => $g['kind'] === $k);
if ($kind('pass')) {
    pass_item();
}
$ladder = store_ladder($cur);
$first = (int)store_opt('first_bonus');
$first = $first > 0 && $db->value('SELECT 1 FROM `v4_first_buys` WHERE `userid` = ?', [$userid]) === null ? $first : 0;
$waiting = $db->row("SELECT `ref`, `title` FROM `v4_orders` WHERE `buyer` = ? AND `state` = 'new' AND `created` >= ? ORDER BY `id` DESC LIMIT 1", [$userid, time() - MCC_STORE_OPEN_FOR]);
echo "<header class='front'><h3>Back the game</h3><p class='lede'>Time, room and looks, for money. It keeps the lights on. Nothing here wins a fight: no strength, no weapons, no luck. More energy is more training, though, and gold can be swapped for game money, which buys what game money buys. Everything here that does something can be had by playing.</p><p class='links'><a href='purchases.php'>Your purchases</a><a href='crystalshop.php'>Spend gold</a><a href='#shelf'>The shelf</a>";
foreach (count(store_currencies()) > 1 ? store_currencies() : [] as $x) {
    echo "<a href='store.php?cur={$x}'" . ($x === $cur ? " class='on' aria-current='true'" : '') . '>' . strtoupper($x) . '</a>';
}
echo "</p></header>{$said}" . ($open ? '' : $shut);
if ($waiting !== null) {
    echo "<div class='note'>" . ui_icon('clock', 18) . '<span>You have an order open for <b>' . e($waiting['title']) . "</b>. If you have just paid, it is on its way: <a href='purchases.php?o={$waiting['ref']}'>see it</a>.</span>" . play_form('store.php', 'store_drop', "<button class='ghost'>I changed my mind</button>", ['do' => 'drop', 'ref' => $waiting['ref']]) . '</div>';
}
$packs = $kind('crystals');
uasort($packs, fn (array $a, array $b): int => $a['prices'][$cur] <=> $b['prices'][$cur]);
if ($packs) {
    echo shop_window($packs, $cur, (bool)$open) . "<p class='under'>The bigger the box, the more gold to the " . MCC_STORE_MONEY[$cur][1] . '.' . ($first > 0 ? " <b>Your first purchase brings {$first} gold more</b>, whatever it is. Once." : '') . '</p>';
}

$kits = $kind('kit');
if ($kits) {
    echo "<h4 id='kits'>Packed and ready</h4><ul class='kits'>";
    foreach ($kits as $g) {
        $q = store_quote($userid, $g, $cur);
        $apart = is_array($q) ? store_apart($q['contents'], $q['pence'], $ladder) : 0;
        echo '<li>' . shop_case($g['contents'], (int)$g['id']) . '<div><h5>' . e($g['name']) . '</h5><p>' . e($g['words']) . "</p><p class='in'>" . e(implode(', ', store_says(is_array($q) ? $q['contents'] : $g['contents']))) . '</p>' . (is_array($q) && $q['off'] ? "<p class='own'>" . e($q['off'][0][0]) . ', so ' . store_price($q['off'][0][1], $cur) . ' is off.</p>' : '') . "</div><div class='pay'>"
            . (is_string($q) ? "<span class='tag good'>All yours already</span>" : '<b>' . store_price($q['pence'], $cur) . '</b>' . ($apart > $q['pence'] ? '<small>' . store_price($apart, $cur) . ' apart</small>' : '') . ($open ? "<a class='btn' href='store.php?buy={$g['id']}'>Take it<span class='sr'>: " . e($g['name']) . '</span></a>' : '')) . '</div></li>';
    }
    echo "</ul><p class='under'>&ldquo;Apart&rdquo; is what the same things come to one by one, in gold at the price of a box that size. A refill is counted as " . MCC_STORE_WORTH['refills'] . ' gold, an hour of finishing now as ' . MCC_STORE_WORTH['hours'] . '.</p>';
}

$by_tier = [];
foreach ($kind('member') as $g) {
    $by_tier[$g['contents']['tier'] ?? 0] ??= $g;
}
$mine = member_tier($userid);
if ($by_tier) {
    ksort($by_tier);
    echo "<section class='club' id='members'><header><h4>The club</h4><p>" . ($mine > 0 ? 'You are ' . MCC_TIERS[$mine]['a'] . ", with {$ir['donatordays']} " . ((int)$ir['donatordays'] === 1 ? 'day' : 'days') . " left. <a href='purchases.php#member'>Your membership</a>" : 'Have a look round. Press a sign to see what it does.') . '</p></header>' . club_panel($by_tier)
        . "<p class='plain'><b>None of it wins a fight.</b> No strength, no weapons, no better luck, in any of the three. What a membership saves is time. Two things to know: quicker energy is more training in a day, for somebody who is here to use it, and gold can be swapped for game money, and that for weapons, by a member the same as by anybody.</p><ul class='tiers'>";
    foreach ($by_tier as $t => $g) {
        $T = MCC_TIERS[$t];
        echo '<li' . ($t === $mine ? " class='on'" : '') . '>' . club_pips($t) . "<h5>{$T['name']}" . ($t === $mine ? ' <small>You</small>' : '') . '</h5><p>' . e($g['words']) . "</p><p class='adds'>" . ($t === 1 ? 'All that has one diamond.' : ($t === count(MCC_TIERS) ? 'Everything on the board.' : 'All that has one or two.')) . '</p><b>' . store_price($g['prices'][$cur], $cur) . "</b><small>for {$g['contents']['days']} days</small>" . ($open ? "<a class='btn ghost' href='store.php?buy={$g['id']}'>" . ($t === $mine ? 'Add days' : 'Join') . "<span class='sr'> as {$T['a']}</span></a>" : '') . '</li>';
    }
    echo "</ul><p class='quiet'>Once, or by the month until you stop it. Move up whenever you like: the days you have are changed at what they are worth.</p><details><summary>The same thing as a list</summary><table><thead><tr><td></td>";
    foreach (MCC_TIERS as $t => $T) {
        echo "<th scope='col'>{$T['name']}</th>";
    }
    echo '</tr></thead><tbody>';
    foreach (shop_tier_rows($by_tier) as [$words, $a, $b, $c]) {
        echo "<tr><th scope='row'>{$words}</th>";
        foreach ([$a, $b, $c] as $v) {
            echo '<td>' . ($v === true ? ui_icon('check', 18) . "<span class='sr'>Yes</span>" : ($v === false ? "<span class='sr'>No</span>" : "<b>{$v}</b>")) . '</td>';
        }
        echo '</tr>';
    }
    echo '</tbody></table></details></section>';
}
echo club_shelf($userid, $mine > 0);

foreach ($kind('pass') as $g) {
    $p = store_price($g['prices'][$cur], $cur);
    $n = $g['contents']['pass'] ?? 1;
    echo "<section class='bearer'>" . shop_ticket($p) . '<div><h4>' . e($g['name']) . '</h4><p>' . e($g['words']) . "</p><p><b>Would rather not pay?</b> Somebody else may be selling one. <a href='itemmarket.php'>Look on the item market</a> and pay in game money.</p>" . ($open ? "<a class='btn' href='store.php?buy={$g['id']}'>" . ($n > 1 ? "{$n} passes" : 'One pass') . ", {$p}</a>" : "<b>{$p}</b>") . '</div></section>';
}
$goal = goal_state();
echo "<div class='extras'><section><h4>Have a code?</h4><p>A gift from somebody, or from the staff.</p>" . play_form('store.php', 'store_redeem', "<label class='sr' for='gift_code'>Gift code</label><input type='text' id='gift_code' name='gift_code' maxlength='40' autocomplete='off' placeholder='ABCD-EFGH-JKLM-NPQR' required /><button class='ghost'>Open it</button>", ['do' => 'redeem']) . '</section>'
    . ($goal !== null ? "<section><h4>This month's costs</h4><div class='goal'><b>{$goal['percent']}%</b><span class='bar' style='--v:{$goal['percent']}%'><i></i></span></div><p>" . ($goal['on'] ? "Met. Everybody has {$goal['says']} until " . date('j F, H:i', $goal['until']) . '.' : "When they are met, everybody in the city gets {$goal['says']} for " . (int)store_opt('goal_hours', '72') . ' hours, whether they paid or not.') . '</p></section>' : '') . '</div>'
    . "<p class='small'>These are purchases for use in this game, not gifts to charity. They have no cash value and cannot be turned back into money. Under 18? Ask whoever pays the bill first. You can <a href='purchases.php#limit'>set yourself a monthly limit</a>. Something wrong with a payment? <a href='tickets.php'>Tell the staff</a>.</p>";
$h->endpage();
