<?php
declare(strict_types=1);

/**
 * LMCodes: the store. One catalogue, kept in the database and edited on staff_store.php; one list of orders.
 *
 * How a purchase goes:
 *   1. store.php makes an ORDER first (store_order): who, what is in it, the price and the currency, as they are now.
 *   2. The player pays on Stripe's or PayPal's own page. The game never sees a card number.
 *   3. Stripe calls stripe_webhook.php (PayPal: ipn_donator.php). The payment is checked against the order, never against
 *      today's catalogue, and the order is credited once however often or however fast the message arrives.
 * The page the player comes back to credits nothing: anyone can open an address, only Stripe can sign.
 *
 * Setting it up is explained, step by step, on staff_store.php?v=setup. The keys live in config.php and nowhere else:
 *     $_CONFIG['stripe_secret'] = 'sk_live_...';
 *     $_CONFIG['stripe_webhook_secret'] = 'whsec_...';
 *
 * Every player in a currency sees the same price. The only things that change it are a code the owner made, and a kit
 * costing less when part of it is owned already; both are written on the order.
 *
 * The messages from Stripe are read in StoreStripe.php; membership and upgrades are in Members.php.
 */
const MCC_STORE_KINDS = ['crystals' => 'Gold', 'member' => 'Membership', 'kit' => 'Kits', 'pass' => 'Passes'];
const MCC_STORE_MONEY = ['gbp' => ['&pound;', 'pound', 'British pounds'], 'usd' => ['$', 'dollar', 'US dollars'], 'eur' => ['&euro;', 'euro', 'Euros']];
const MCC_STORE_LEAST = 50;               // no price goes below this many pence: Stripe refuses smaller payments
const MCC_STORE_OPEN_FOR = 3600;          // how long a checkout page stays open, in seconds (Stripe allows 30 minutes to a day)
const MCC_STORE_TIDY_AFTER = 172800;      // an order nobody paid is closed after this long
const MCC_STORE_ALSO = ' Also: ';          // between two notes to staff on one order
const MCC_STORE_OVER = 'The dispute is over';          // how the note begins on a held order that staff had dealt with before its dispute
const MCC_STORE_HEARD = 'Paid, while it was in dispute. Nothing was handed over.';          // in an order's story, with the time of the payment
const MCC_STORE_HELD = 'Paid after it was closed, and ';      // how the note to staff begins; it goes when the money has gone back
const MCC_STORE_DUPLICATE_PERCENT = 50;   // a lasting thing the receiver owns already turns into this share of its gold price
/** What one of each thing in a pack is worth in gold. Only for showing what a kit saves, and for its price when part is owned. */
const MCC_STORE_WORTH = ['pass' => 90, 'refills' => 8, 'hours' => 2, 'colour' => 60];

/** One of the store's settings, as text. */
function store_opt(string $name, string $default = ''): string
{
    global $set;
    return (string)($set['store_' . $name] ?? $default);
}

function store_opt_save(string $name, string $value): void
{
    global $db, $set;
    if ($db->exec('UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = ?', [$value, 'store_' . $name]) === 0
        && $db->value('SELECT `conf_id` FROM `settings` WHERE `conf_name` = ?', ['store_' . $name]) === null) {
        $db->insert('settings', ['conf_name' => 'store_' . $name, 'conf_value' => $value, 'data_type' => 'string']);
    }
    $set['store_' . $name] = $value;
}

function store_setting(string $name): string
{
    global $_CONFIG;
    return (string)($_CONFIG[$name] ?? getenv(strtoupper($name)) ?: '');
}

/** Can Stripe take payments? (Both keys are in place.) */
function store_ready(): bool
{
    return store_setting('stripe_secret') !== '' && store_setting('stripe_webhook_secret') !== '';
}

/** The ways to pay that work now. */
function store_ways(): array
{
    return array_merge(store_ready() ? ['stripe'] : [], store_opt('paypal') === '1' && paypal_ready() ? ['paypal'] : []);
}

/** The currencies the owner takes. The first is the one takings, limits and the goal are counted in. */
function store_currencies(): array
{
    $c = array_values(array_intersect(array_map('trim', explode(',', store_opt('currencies', 'gbp'))), array_keys(MCC_STORE_MONEY)));
    return $c ?: ['gbp'];
}

/** The currency this player has chosen to see. */
function store_currency(): string
{
    $c = (string)($_SESSION['store_currency'] ?? '');
    return in_array($c, store_currencies(), true) ? $c : store_currencies()[0];
}

/** 299 -> "£2.99" */
function store_price(int $pence, ?string $currency = null): string
{
    $currency ??= store_currencies()[0];
    return (MCC_STORE_MONEY[$currency][0] ?? strtoupper(e($currency)) . ' ') . number_format($pence / 100, 2);
}

// ---- the catalogue

/** Everything in the catalogue: id => row, with 'contents' and 'prices' unpacked. */
function store_goods(bool $fresh = false): array
{
    global $db;
    static $kept = null;
    if ($kept === null || $fresh) {
        $kept = [];
        foreach ($db->all('SELECT * FROM `v4_goods` ORDER BY `sort`, `id`') as $g) {
            $kept[(int)$g['id']] = ['id' => (int)$g['id'], 'contents' => store_contents($g['contents']), 'prices' => []] + $g;
        }
        foreach ($db->all('SELECT * FROM `v4_goods_prices`') as $p) {
            if (isset($kept[(int)$p['good']])) {
                $kept[(int)$p['good']]['prices'][$p['currency']] = (int)$p['pence'];
            }
        }
    }
    return $kept;
}

/** What a pack holds, from its stored text: only things the game knows, only in amounts that make sense. */
function store_contents(string|array|null $raw): array
{
    $c = is_array($raw) ? $raw : (json_decode((string)$raw, true) ?: []);
    $out = [];
    foreach (['crystals' => 100000, 'pass' => 50, 'refills' => 1000, 'hours' => 1000] as $k => $most) {
        $n = max(0, min($most, (int)($c[$k] ?? 0)));
        $out += $n > 0 ? [$k => $n] : [];
    }
    if (isset(MCC_TIERS[(int)($c['tier'] ?? 0)]) && (int)($c['days'] ?? 0) > 0) {
        $out += ['tier' => (int)$c['tier'], 'days' => min(3660, (int)$c['days'])];
    }
    $ups = array_values(array_intersect(array_keys(MCC_UPGRADES), (array)($c['up'] ?? [])));
    $pins = array_values(array_intersect(array_keys(MCC_PERK_BADGES), (array)($c['pins'] ?? [])));
    return $out + ($ups ? ['up' => $ups] : []) + ($pins ? ['pins' => $pins] : []) + (!empty($c['colour']) ? ['colour' => 1] : []);
}

/** A pack's contents as a list of plain phrases. */
function store_says(array $c): array
{
    $n = fn (string $k, string $one, string $many): array => isset($c[$k]) ? [number_format($c[$k]) . ' ' . ($c[$k] === 1 ? $one : $many)] : [];
    return array_merge($n('crystals', 'gold', 'gold'), isset($c['tier']) ? ["{$c['days']} days as " . MCC_TIERS[$c['tier']]['a']] : [], $n('pass', 'membership pass', 'membership passes'), $n('refills', 'refill (any bar)', 'refills (any bar)'), $n('hours', 'hour of finishing now', 'hours of finishing now'),
        array_map(fn (string $k): string => lcfirst(MCC_UPGRADES[$k]['name']), $c['up'] ?? []), isset($c['colour']) ? ['your name in colour'] : [], array_map(fn (string $k): string => MCC_PERK_BADGES[$k]['name'] . ' pin', $c['pins'] ?? []));
}

/** What a pack's contents are worth in gold, bought one by one. */
function store_worth(array $c): int
{
    $n = ($c['crystals'] ?? 0) + (isset($c['tier']) ? intdiv(MCC_TIERS[$c['tier']]['worth'] * $c['days'], 30) : 0);
    foreach (MCC_STORE_WORTH as $k => $each) {
        $n += ($c[$k] ?? 0) * $each;
    }
    foreach ($c['up'] ?? [] as $k) {
        $n += MCC_UPGRADES[$k]['price'];
    }
    foreach ($c['pins'] ?? [] as $k) {
        $n += MCC_PERK_BADGES[$k]['price'];
    }
    return $n;
}

/** Is it on the shelf now? */
function store_on_sale(array $g, ?int $now = null): bool
{
    $now ??= time();
    return (int)$g['live'] === 1 && (int)$g['from_at'] <= $now && ((int)$g['until_at'] === 0 || (int)$g['until_at'] > $now) && $g['contents'];
}

/** The gold packs on sale in a currency, cheapest first: [[gold, pence, id], ...]. */
function store_ladder(string $currency): array
{
    $l = [];
    foreach (store_goods() as $g) {
        if ($g['kind'] === 'crystals' && isset($g['prices'][$currency]) && store_on_sale($g)) {
            $l[] = [(int)($g['contents']['crystals'] ?? 0), $g['prices'][$currency], $g['id']];
        }
    }
    usort($l, fn (array $a, array $b): int => $a[1] <=> $b[1]);
    return $l;
}

/** What so much gold costs in real money, in pence, at the rate of the smallest pack that holds them. 0 if none are sold. */
function store_crystals_pence(int $crystals, ?string $currency = null): int
{
    $l = store_ladder($currency ?? store_currency());
    foreach ($l as [$n, $pence]) {
        if ($n >= $crystals && $n > 0) {
            return (int)ceil($crystals * $pence / $n);
        }
    }
    $last = end($l);
    return $last && $last[0] > 0 ? (int)ceil($crystals * $last[1] / $last[0]) : 0;
}

/** "about £0.55", to print near a price in gold; '' when gold is not for sale. */
function store_about(int $crystals): string
{
    $p = store_ways() ? store_crystals_pence($crystals) : 0;
    return $p > 0 ? 'about ' . store_price($p, store_currency()) : '';
}

/** What is wrong with the catalogue, in words for the owner: a bigger pack that is worse value, a kit dearer than its parts. */
function store_warnings(array $goods, array $currencies): array
{
    $out = [];
    foreach ($currencies as $cur) {
        $l = [];
        foreach ($goods as $g) {
            if ((int)$g['live'] === 1 && $g['kind'] === 'crystals' && !empty($g['prices'][$cur])) {
                $l[] = [$g['prices'][$cur], (int)($g['contents']['crystals'] ?? 0), $g['name']];
            }
            if ((int)$g['live'] === 1 && empty($g['prices'][$cur])) {
                $out[] = "{$g['name']} has no price in " . MCC_STORE_MONEY[$cur][2] . ', so nobody paying in them can see it.';
            }
        }
        sort($l);
        $best = null;
        foreach ($l as [$pence, $n, $name]) {
            if ($best !== null && $n / $pence < $best[0]) {
                $out[] = html_entity_decode("{$name} (" . store_price($pence, $cur) . ') gives ' . round($n / $pence * 100, 1) . ' gold a ' . MCC_STORE_MONEY[$cur][1] . ", fewer than {$best[1]}, which is cheaper and gives " . round($best[0] * 100, 1) . '. A bigger pack should never be worse value.', ENT_QUOTES, 'ISO-8859-1');
            }
            $best = $best === null || $n / $pence > $best[0] ? [$n / $pence, $name] : $best;
        }
        foreach ($goods as $g) {
            $pence = $g['prices'][$cur] ?? 0;
            if ((int)$g['live'] === 1 && $g['kind'] === 'kit' && $pence > 0 && $l) {
                $apart = store_apart($g['contents'], $pence, array_map(fn (array $x): array => [$x[1], $x[0], 0], $l));
                if ($apart > 0 && $apart <= $pence) {
                    $out[] = html_entity_decode("{$g['name']} costs " . store_price($pence, $cur) . ', and its parts bought one by one cost ' . store_price($apart, $cur) . '. A kit should save something.', ENT_QUOTES, 'ISO-8859-1');
                }
            }
        }
    }
    return $out;
}

/** What a kit's parts would cost apart, in pence, at the rate of the best gold pack that costs no more than the kit. */
function store_apart(array $contents, int $pence, array $ladder): int
{
    $rate = null;
    foreach ($ladder as [$n, $p]) {
        $rate = $n > 0 && ($rate === null || $p <= $pence) ? $p / $n : $rate;
    }
    return $rate === null ? 0 : (int)round(store_worth($contents) * $rate);
}

/** The lasting parts of a pack that a player has already. */
function store_owned(int $userid, array $c): array
{
    $p = perks_of($userid);
    $o = ['up' => array_values(array_filter($c['up'] ?? [], fn (string $k): bool => isset($p['up:' . $k]))), 'pins' => array_values(array_filter($c['pins'] ?? [], fn (string $k): bool => isset($p['badge:' . $k])))];
    return array_filter($o) + (isset($c['colour'], $p['name_colour']) ? ['colour' => 1] : []);
}

/** $c without what is in $less. */
function store_without(array $c, array $less): array
{
    foreach (['up', 'pins'] as $k) {
        if (isset($c[$k], $less[$k])) {
            $c[$k] = array_values(array_diff($c[$k], $less[$k]));
        }
    }
    if (isset($less['colour'])) {
        unset($c['colour']);
    }
    return array_filter($c);
}

/**
 * What a player would pay now: ['list', 'pence', 'off' => [[words, pence], ...], 'contents'], or a sentence saying why not.
 * $for_self is false for a gift: then nothing is said about what the other player owns.
 */
function store_quote(int $userid, array $g, string $currency, bool $for_self = true, ?array $code = null): array|string
{
    $list = $g['prices'][$currency] ?? 0;
    if ($list < MCC_STORE_LEAST || !store_on_sale($g)) {
        return 'That is not for sale.';
    }
    $c = $g['contents'];
    $pence = $list;
    $off = [];
    $own = $for_self && $g['kind'] === 'kit' ? store_owned($userid, $c) : [];
    if ($own) {
        $left = store_without($c, $own);
        if (!$left) {
            return 'You own everything in it already.';
        }
        $cut = min($list - MCC_STORE_LEAST, (int)floor($list * store_worth($own) / max(1, store_worth($c))));
        $off[] = ['You own ' . strtolower(implode(', ', store_says($own))) . ' already', $cut];
        $pence -= $cut;
        $c = $left;
    }
    if ($code !== null) {
        $cut = min($pence - MCC_STORE_LEAST, intdiv($pence * (int)$code['percent'], 100));
        if ($cut > 0) {
            $off[] = ["Code {$code['code']}, {$code['percent']}% off", $cut];
            $pence -= $cut;
        }
    }
    return ['list' => $list, 'pence' => $pence, 'off' => $off, 'contents' => $c];
}

// ---- orders

/** An address inside the game to come back to, or '' if it is not one. */
function store_back(string $back): string
{
    return preg_match('/^[a-z0-9_]{1,40}\.php(\?[A-Za-z0-9_=&.%-]{0,70})?(#[A-Za-z0-9_-]{1,20})?\z/', $back) && is_file(dirname(__DIR__, 2) . '/' . strtok($back, '?#'))
        && !preg_match('/^(logout|staff|stripe|ipn|authenticate|cron)/', $back) ? $back : '';
}

function store_log(int $order, string $what): void
{
    global $db;
    $db->insert('v4_order_log', ['order_id' => $order, 'at' => time(), 'what' => substr($what, 0, 400)]);
}

/**
 * Something about an order that a person should see. What was there to be seen already stays behind it. When it goes with a change
 * to the order, call it inside the same transaction: the message is not acted on twice, so a note lost once is lost for good.
 */
function store_flag(int $order, string $why): void
{
    global $db;
    $db->transaction(function () use ($db, $order, $why): void {
        $new = substr($why, 0, 200);
        $db->run("UPDATE `v4_orders` SET `look` = IF(LOCATE(?, `look`) > 0, `look`, LEFT(CONCAT(?, IF(`look` = '', '', CONCAT(?, `look`))), 200)) WHERE `id` = ?", [$new, $new, MCC_STORE_ALSO, $order]);
        store_log($order, 'For staff: ' . $why);
        foreach ($db->all('SELECT `userid` FROM `users` WHERE `user_level` = 2 LIMIT 5') as $a) {
            event_add((int)$a['userid'], "Store: <a href='staff_store.php?v=orders&amp;o={$order}'>order {$order}</a> needs looking at. " . e($why));
        }
    });
}

/** The notes to staff on an order without those that begin like this: they are settled. */
function store_look_less(string $look, string $begins): string
{
    return implode(MCC_STORE_ALSO, array_filter(explode(MCC_STORE_ALSO, $look), fn (string $x): bool => !str_starts_with($x, $begins)));
}

/** What a player has spent this month, or in the month of $at, in pence of the first currency, with what is waiting to be paid for now. */
function store_spent(int $userid, int $at = 0): int
{
    global $db;
    $from = strtotime(date('Y-m-01', $at ?: time()));
    return (int)$db->value("SELECT COALESCE(SUM(`worth`), 0) FROM `v4_orders` WHERE `buyer` = ? AND ((`state` = 'paid' AND `paid_at` >= ? AND `paid_at` < ?) OR (`state` = 'new' AND `created` >= ? AND ? = 1))",
        [$userid, $from, strtotime('+1 month', $from), time() - MCC_STORE_OPEN_FOR, (int)(date('Y-m', $at ?: time()) === date('Y-m'))]);
}

/**
 * Make the order. $o: 'currency', 'provider', and if wanted 'renew', 'receiver' (a player's number), 'as_code', 'note', 'anon',
 * 'code' (a discount), 'back', 'agreed'. 'pence' is the price the player was shown: if it is not the price now, they are
 * told, not charged. Returns the order's row, or a sentence saying why not.
 */
function store_order(int $buyer, int $good, array $o): array|string
{
    global $db;
    $g = store_goods()[$good] ?? null;
    $cur = (string)($o['currency'] ?? store_currencies()[0]);
    if ($g === null || !in_array($cur, store_currencies(), true)) {
        return 'That is not for sale.';
    }
    $renew = !empty($o['renew']) && $g['kind'] === 'member';
    $receiver = (int)($o['receiver'] ?? 0) ?: $buyer;
    $as_code = !empty($o['as_code']);
    $provider = ($o['provider'] ?? '') === 'paypal' ? 'paypal' : 'stripe';
    if (empty($o['agreed'])) {
        return 'Tick both boxes first. They are the law, and they are for you.';
    }
    if (!in_array($provider, store_ways(), true)) {
        return 'That way of paying is not open.';
    }
    if ($renew && ($receiver !== $buyer || $as_code || $provider !== 'stripe' || ($o['code'] ?? '') !== '')) {
        return $provider !== 'stripe' ? 'A membership that renews is paid by card, not PayPal.' : (($o['code'] ?? '') !== '' ? 'A code cannot be used on a membership that renews.' : 'A gift is paid for once. It cannot renew.');
    }
    if ($receiver !== $buyer && $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? AND `user_level` > 0', [$receiver]) === null) {
        return 'There is no such player.';
    }
    if (($o['code'] ?? '') !== '' && !code_try($buyer, (string)$o['code'])) {          // out here, where it is not undone with the order
        return MCC_CODE_ENOUGH;
    }
    $why = 'The order could not be made.';
    $wrong = '';
    $id = 0;
    $db->attempt(function () use ($db, $buyer, $receiver, $g, $cur, $renew, $as_code, $provider, $o, &$why, &$wrong, &$id): bool {
        // their rows are the lock: two orders at once, by one buyer or for one receiver, are counted one after the other
        players_lock($buyer, $receiver);
        $wrong = '';
        $code = null;
        if (($o['code'] ?? '') !== '') {
            $code = code_for_order($buyer, (string)$o['code']);
            if (is_string($code)) {
                $why = $wrong = $code;
                return false;
            }
        }
        $GLOBALS['mcc_perks_stale'][$buyer] = true;
        $q = store_quote($buyer, $g, $cur, $receiver === $buyer && !$as_code, $code);
        if (is_string($q)) {
            $why = $q;
            return false;
        }
        if (isset($o['pence']) && (int)$o['pence'] !== $q['pence']) {
            $why = 'The price changed while you were looking: it is ' . html_entity_decode(store_price($q['pence'], $cur), ENT_QUOTES, 'ISO-8859-1') . ' now. Nothing has been charged. Look again before you decide.';
            return false;
        }
        if ((int)$g['per_player'] > 0) {
            if (store_had($g['id'], $as_code, $as_code ? $buyer : $receiver) >= (int)$g['per_player']) {
                $why = $receiver === $buyer ? 'You have had that already, or have an order open for it.' : 'They cannot be given another of those.';
                return false;
            }
        }
        // the first currency is the yardstick for limits and takings, whatever the player pays in
        $main = $g['prices'][store_currencies()[0]] ?? $q['list'];
        $worth = (int)round($main * $q['pence'] / $q['list']);
        $limit = spend_limit($buyer);
        if (store_spent($buyer) + $worth > $limit['pence']) {
            $why = $limit['own'] ? 'That goes over the monthly limit you set yourself. Raising it takes a day.' : 'That goes over what one player may spend here in a month.';
            return false;
        }
        $id = $db->insert('v4_orders', ['ref' => bin2hex(random_bytes(12)), 'buyer' => $buyer, 'receiver' => $receiver, 'good' => $g['id'], 'kind' => $g['kind'], 'title' => $g['name'], 'contents' => json_encode($q['contents']),
            'currency' => $cur, 'list_pence' => $q['list'], 'pence' => $q['pence'], 'off_why' => substr(implode('; ', array_map(fn (array $x): string => "{$x[0]}: -" . number_format($x[1] / 100, 2), $q['off'])), 0, 200),
            'worth' => $worth, 'provider' => $provider, 'renews' => (int)$renew, 'code' => $code['code'] ?? '', 'as_code' => (int)$as_code,
            'note' => $receiver !== $buyer ? substr((string)($o['note'] ?? ''), 0, 200) : '', 'anon' => (int)($receiver !== $buyer && !empty($o['anon'])), 'back' => store_back((string)($o['back'] ?? '')), 'created' => time()]);
        store_log($id, "Order made: {$g['name']}, " . strtoupper($cur) . ' ' . number_format($q['pence'] / 100, 2) . ($renew ? ' a month, renewing' : '') . '. The buyer ticked that they are 18 or have the bill payer\'s permission, and asked for it to start at once.');
        return true;
    });
    if (($o['code'] ?? '') !== '') {
        code_try($buyer, (string)$o['code'], $wrong);
    }
    return $id > 0 ? $db->row('SELECT * FROM `v4_orders` WHERE `id` = ?', [$id]) : $why;
}

/** How many of a pack somebody has had, or has an order open for, but for the order $but. Counted for whoever receives it, or for the buyer of a gift code. */
function store_had(int $good, bool $as_code, int $who, int $but = 0): int
{
    global $db;
    return (int)$db->value("SELECT COUNT(*) FROM `v4_orders` WHERE `good` = ? AND `id` <> ? AND " . ($as_code ? '`buyer`' : '`receiver`') . " = ? AND (`state` = 'paid' OR (`state` = 'new' AND `created` >= ?))",
        [$good, $but, $who, time() - MCC_STORE_OPEN_FOR]);
}

/**
 * An order that was closed, or had run out, before its payment came: why it can no longer be handed over, or ''. While it was
 * closed its place under a limit was free, and another order may have it now. $at: when it was paid, which says whose month it is. Call with the order and its players locked.
 */
function store_too_late(array $o, int $at = 0): string
{
    global $db;
    if ($o['code'] !== '') {
        $most = (int)$db->value('SELECT `uses_max` FROM `v4_codes` WHERE `code` = ? FOR UPDATE', [$o['code']], PHP_INT_MAX);
        [$n, $mine] = code_counted($o['code'], (int)$o['buyer'], (int)$o['id']);
        if ($mine > 0 || $n >= $most) {
            return "the code {$o['code']} has been used on another order";
        }
    }
    $as_code = (bool)(int)$o['as_code'];
    $each = (int)(store_goods()[(int)$o['good']]['per_player'] ?? 0);
    if ($each > 0 && store_had((int)$o['good'], $as_code, (int)$o[$as_code ? 'buyer' : 'receiver'], (int)$o['id']) >= $each) {
        return 'the player has had as many of these as anybody may';
    }
    $limit = spend_limit((int)$o['buyer']);
    return store_spent((int)$o['buyer'], $at) + (int)$o['worth'] > $limit['pence'] ? ($limit['own'] ? 'it goes over the monthly limit the buyer set' : 'it goes over what one player may spend in a month') : '';
}

/**
 * The payment of an order that would be too late, if the buyer has other orders open and unpaid that stand in its way: those are
 * closed, one by one, until there is room. Returns [why it is too late all the same or '', the orders closed]. Call as above.
 */
function store_make_room(array $o, string $late, int $at = 0): array
{
    global $db;
    $shut = [];
    $ok = $db->attempt(function () use ($db, $o, $at, &$shut, &$late): bool {
        $shut = [];
        foreach ($db->all("SELECT `id`, `provider`, `session_ref` FROM `v4_orders` WHERE `buyer` = ? AND `id` <> ? AND `state` = 'new' AND `created` >= ?
                           ORDER BY (`code` = ? AND `code` <> '') DESC, (`good` = ? AND `receiver` = ?) DESC, `good` = ? DESC, `id` DESC", [$o['buyer'], $o['id'], time() - MCC_STORE_OPEN_FOR, $o['code'], $o['good'], $o['receiver'], $o['good']]) as $x) {
            if ($db->exec("UPDATE `v4_orders` SET `state` = 'dropped' WHERE `id` = ? AND `state` = 'new'", [$x['id']]) !== 1) {
                continue;
            }
            $shut[] = $x;
            store_log((int)$x['id'], "Closed: the buyer paid order {$o['id']} instead.");
            $left = store_too_late($o, $at);
            if ($left === '') {
                $late = '';
                return true;
            }
        }
        return false;                              // they are not what is in the way, so they stay open
    });
    return [$late, $ok ? $shut : []];
}

/** Close Stripe's payment page for an order, so one left open in another tab cannot be paid. */
function store_shut_page(array $o): void
{
    if ($o['provider'] === 'stripe' && $o['session_ref'] !== null) {
        store_stripe_post('checkout/sessions/' . rawurlencode($o['session_ref']) . '/expire', []);
    }
}

/** The payment pages of the orders that store_credit() closed. Call it once everything is saved: Stripe may take its time, and nobody should wait for our rows meanwhile. */
function store_shut_later(): void
{
    $all = $GLOBALS['mcc_store_later'] ?? [];
    $GLOBALS['mcc_store_later'] = [];              // a transaction that starts again puts this back as it was (DbPrepared.php)
    foreach ($all as $x) {
        store_shut_page($x);
    }
}

/** Has it been paid for and kept back for a person to look at? Such an order is 'failed', with the time the money came. */
function store_held(array $o): bool
{
    return $o['state'] === 'failed' && (int)$o['paid_at'] > 0;
}

/** The player changed their mind before paying. */
function store_drop(int $buyer, string $ref): bool
{
    global $db;
    $o = $db->row("SELECT `id`, `session_ref`, `provider` FROM `v4_orders` WHERE `ref` = ? AND `buyer` = ? AND `state` = 'new'", [$ref, $buyer]);
    if ($o === null || $db->exec("UPDATE `v4_orders` SET `state` = 'dropped' WHERE `id` = ? AND `state` = 'new'", [$o['id']]) !== 1) {
        return false;
    }
    store_shut_page($o);
    store_log((int)$o['id'], 'The buyer dropped it before paying.');
    return true;
}

/**
 * A payment for an order has come in and is what the order says. Credit it, once. Returns 'credited', 'already', 'refunded'
 * (the refund got here first) or 'held'. $refs are the provider's own numbers for it. An order that was dropped or had run out is credited
 * all the same, since the money was taken, unless that breaks a limit: then nothing is handed over and staff are told. $at is when
 * it was paid, if that is known: the news of it may be late. Call store_shut_later() once all of it is saved.
 */
function store_credit(int $order, array $refs = [], int $at = 0): string
{
    global $db;
    $result = 'already';
    pass_item();
    $db->attempt(function () use ($db, $order, $refs, $at, &$result): bool {
        $result = 'already';
        $shut = [];
        $paid_at = $at > 0 ? min($at, time()) : time();
        $o = $db->row('SELECT * FROM `v4_orders` WHERE `id` = ? FOR UPDATE', [$order]);
        if ($o === null) {
            return false;
        }
        $refs = array_filter(array_intersect_key($refs, array_flip(['session_ref', 'pay_ref', 'invoice_ref', 'customer_ref', 'sub_ref'])), fn ($v): bool => is_string($v) && $v !== '');
        foreach ($refs as $k => $v) {
            // only where there is none yet: a second payment for the same order must not hide the first
            $db->run("UPDATE `v4_orders` SET `{$k}` = ? WHERE `id` = ? AND COALESCE(`{$k}`, '') = ''", [substr($v, 0, 120), $order]);
        }
        if (in_array($o['state'], ['paid', 'refunded', 'disputed'], true)) {
            $result = $o['state'] === 'paid' ? 'already' : 'refunded';
            if ($result === 'already' && $at > 0) {          // a dispute that was won may have credited it before the payment was heard of
                $db->run('UPDATE `v4_orders` SET `paid_at` = ? WHERE `id` = ? AND `paid_at` > ?', [$paid_at, $order, $paid_at]);
            } elseif ($o['state'] === 'disputed' && $o['given'] === null && (int)$o['paid_at'] === 0 && !store_told($order, MCC_STORE_HEARD)) {
                $db->insert('v4_order_log', ['order_id' => $order, 'at' => $paid_at, 'what' => MCC_STORE_HEARD]);
            }
            return true;
        }
        if (store_held($o)) {
            $result = 'held';
            return true;
        }
        $buyer = (int)$o['buyer'];
        $to = (int)$o['receiver'];
        players_lock($buyer, $to);
        $late = (int)$o['renews'] === 0 && ($o['state'] !== 'new' || (int)$o['created'] < time() - MCC_STORE_OPEN_FOR) ? store_too_late($o, $paid_at) : '';
        if ($late !== '') {
            [$late, $shut] = store_make_room($o, $late, $paid_at);
        }
        if ($late !== '') {
            $db->run("UPDATE `v4_orders` SET `state` = 'failed', `paid_at` = ? WHERE `id` = ?", [$paid_at, $order]);
            event_add($buyer, 'Your payment for ' . e($o['title']) . " came after the order was closed, and it goes past a limit, so nothing has been handed over. Staff have been told. <a href='purchases.php?o={$o['ref']}'>The order</a>");
            store_flag($order, MCC_STORE_HELD . "{$late}. Nothing was handed over. Refund it, or make them a gift code for it.");
            $result = 'held';
            return true;
        }
        $c = store_contents($o['contents']);
        $bonus = 0;
        if ($db->exec('INSERT IGNORE INTO `v4_first_buys` (`userid`, `order_id`) VALUES (?, ?)', [$buyer, $order]) === 1) {
            $bonus = max(0, (int)store_opt('first_bonus'));
        }
        $name = e($o['title']);
        $gone = $db->value('SELECT `userid` FROM `users` WHERE `userid` = ?', [$to]) === null;
        if ($gone && !(int)$o['as_code']) {
            $given = [];
        } elseif ((int)$o['as_code']) {
            $given = ['as_code' => code_make_gift($buyer, $o['title'], $c, 1, 0, $order)];
            event_add($buyer, "Your gift code for {$name} is ready. It is on <a href='purchases.php?o={$o['ref']}'>the receipt</a>. Whoever types it in first gets it.");
        } else {
            $given = store_give($to, $c, $o['title']);
            if ($to !== $buyer) {
                $from = (int)$o['anon'] ? 'Somebody who would rather not say' : "<a href='viewuser.php?u={$buyer}'>" . e((string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$buyer], 'Somebody')) . '</a>';
                event_add($to, "{$from} gave you {$name}: " . e(implode(', ', store_says($given['contents']))) . '.' . ($o['note'] !== '' ? ' The note says: &ldquo;' . e($o['note']) . '&rdquo;' : ''));
                event_add($buyer, "Your gift of {$name} has been delivered.");
            } else {
                event_add($to, ((int)$o['renews'] === 2 ? 'Your membership has renewed. ' : "{$name} is yours: ") . e(implode(', ', store_says($given['contents']))) . ". <a href='purchases.php?o={$o['ref']}'>Receipt</a>");
            }
        }
        if ($bonus > 0) {
            wallet_give($buyer, 'crystals', $bonus);
            event_add($buyer, "{$bonus} gold on top, for your first purchase. That happens once.");
        }
        $db->run("UPDATE `v4_orders` SET `state` = 'paid', `paid_at` = ?, `given` = ?, `bonus` = ? WHERE `id` = ?", [$paid_at, json_encode($given), $bonus, $order]);
        store_log($order, 'Paid and delivered' . ($o['state'] !== 'new' ? " (it had been {$o['state']})" : '') . ($bonus ? ", with {$bonus} gold for a first purchase" : '') . '.');
        if ($gone && !(int)$o['as_code']) {
            store_flag($order, 'Paid, but the player it was for no longer exists. Nothing was delivered.');
        }
        $GLOBALS['mcc_store_later'] = array_merge($GLOBALS['mcc_store_later'] ?? [], $shut);
        $result = 'credited';
        return true;
    });
    if (in_array($result, ['credited', 'already'], true)) {              // already: the first time may have broken off just before this
        standing_update((int)$db->value('SELECT `buyer` FROM `v4_orders` WHERE `id` = ?', [$order], 0));
        goal_update();
    }
    return $result;
}

/**
 * The days an order still stands for, the tier they are counted in, and how many of its days are known to be used up, counted in
 * that tier too: [days, tier, used]. $now is the tier the player holds. If it is a lower one, the order's days have run out. An order
 * from before the tier was written down is read by how many days came of the ones it sold, and changed as those must have been.
 */
function store_days(array $given, int $now): array
{
    $days = (int)($given['days'] ?? 0);
    $tier = (int)($given['tier'] ?? 0);
    $c = store_contents($given['contents'] ?? []);
    if ($tier === 0 && isset($c['tier'])) {
        $tier = $c['tier'];
        foreach (array_keys(MCC_TIERS) as $t) {
            $tier = $tier === $c['tier'] && $t > $tier && $days < $c['days'] && $days === member_change($c['days'], $c['tier'], $t) ? $t : $tier;
        }
    }
    $used = (int)($given['used'] ?? 0);
    if ($now > 0 && $tier > $now) {
        return [0, $tier, $days + $used];
    }
    $in = fn (int $n): int => $n > 0 ? member_change($n, $tier, $now) : 0;
    return $tier > 0 && $now > $tier ? [$in($days), $now, $in($used)] : [$days, $tier, $used];
}

/**
 * A player moves up a tier: the $held days they had left become $became. The orders those days came from are told how many of them
 * are theirs now, so a refund takes back that many and none of the dearer ones. The oldest days are the ones that were used up.
 * Call with the player locked.
 */
function store_days_moved(int $userid, int $from, int $held, int $to, int $became): void
{
    global $db;
    $left = $held;
    $done = 0;
    foreach ($db->all("SELECT `id`, `given` FROM `v4_orders` WHERE `receiver` = ? AND `state` = 'paid' ORDER BY `paid_at` DESC, `id` DESC FOR UPDATE", [$userid]) as $o) {
        $given = json_decode((string)$o['given'], true) ?: [];
        [$days, $tier, $used] = store_days($given, $from);
        if ($days + $used <= 0 || $tier >= $to) {
            continue;
        }
        $n = min($days, $left);
        $left -= $n;
        $used += $days - $n;
        $upto = $n === 0 ? $done : ($left === 0 ? $became : min($became, $done + member_change($n, $from, $to)));          // rounding never makes it more than there is
        $given = ['days' => $upto - $done, 'tier' => $to, 'used' => $used > 0 ? member_change($used, $tier, $to) : 0] + $given;
        $done = $upto;
        $db->run('UPDATE `v4_orders` SET `given` = ? WHERE `id` = ?', [json_encode($given), $o['id']]);
    }
}

/** Hand a pack's contents to a player. Call inside a transaction. Returns ['contents' => what they got, 'days' => days added, 'tier' => the tier they now hold, which those are counted in]. */
function store_give(int $userid, array $c, string $note = ''): array
{
    // something lasting they own already becomes gold instead
    $GLOBALS['mcc_perks_stale'][$userid] = true;
    $own = store_owned($userid, $c);
    if ($own) {
        $c = store_without($c, $own);
        $c['crystals'] = ($c['crystals'] ?? 0) + (int)ceil(store_worth($own) * MCC_STORE_DUPLICATE_PERCENT / 100);
    }
    wallet_give($userid, 'crystals', $c['crystals'] ?? 0);
    $days = isset($c['tier']) ? member_add($userid, $c['tier'], $c['days']) : 0;
    if (isset($c['pass'])) {
        item_add($userid, pass_item(), $c['pass']);
    }
    foreach (['refills' => 'refill', 'hours' => 'hours'] as $k => $kind) {
        token_add($userid, $kind, $c[$k] ?? 0);
    }
    foreach ($c['up'] ?? [] as $k) {
        perk_set($userid, 'up:' . $k, '1');
    }
    foreach ($c['pins'] ?? [] as $k) {
        perk_set($userid, 'badge:' . $k, '1');
    }
    if (isset($c['colour'])) {
        perk_set($userid, 'name_colour', MCC_PERK_COLOURS['Gold']);
    }
    return ['contents' => $c, 'days' => $days] + ($days > 0 ? ['tier' => member_tier($userid)] : []);
}

/** Take a pack's contents back from a player, as far as they are still there. $used is days known to be gone. Returns [what was taken, what was not, in words]. */
function store_take(int $userid, array $c, int $days, int $used = 0): array
{
    global $db;
    $u = $db->row('SELECT `crystals`, `donatordays` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
    if ($u === null) {
        return [[], ['everything: the player is gone']];
    }
    $took = $not = [];
    $some = function (string $what, int $want, int $have, callable $take) use (&$took, &$not): void {
        $n = max(0, min($want, $have));
        if ($n > 0) {
            $take($n);
            $took[$what] = $n;
        }
        if ($want > $n) {
            $not[] = number_format($want - $n) . ' ' . ['crystals' => 'gold', 'days' => 'days of membership', 'pass' => 'membership pass', 'refills' => 'refills', 'hours' => 'hours of finishing now'][$what];
        }
    };
    $some('crystals', $c['crystals'] ?? 0, (int)$u['crystals'], fn (int $n) => wallet_take($userid, 'crystals', $n));
    $tier = member_tier($userid);
    $some('days', $days + $used, min($days, (int)$u['donatordays']), fn (int $n) => member_take($userid, $n));
    $took += isset($took['days']) ? ['tier' => $tier] : [];
    if (isset($c['pass'])) {
        $some('pass', $c['pass'], (int)$db->value('SELECT COALESCE(SUM(`inv_qty`), 0) FROM `inventory` WHERE `inv_userid` = ? AND `inv_itemid` = ?', [$userid, pass_item()]), function (int $n) use ($userid): void {
            for ($i = 0; $i < $n; $i++) {
                item_take($userid, pass_item(), 1);
            }
        });
    }
    foreach (['refills' => 'refill', 'hours' => 'hours'] as $k => $kind) {
        $some($k, $c[$k] ?? 0, tokens_of($userid)[$kind], fn (int $n) => token_add($userid, $kind, -$n));
    }
    $drop = fn (string $perk): bool => $db->exec('DELETE FROM `v3_perks` WHERE `userid` = ? AND `perk` = ?', [$userid, $perk]) === 1;
    foreach (['up' => 'up:', 'pins' => 'badge:'] as $k => $prefix) {
        foreach ($c[$k] ?? [] as $key) {
            if ($drop($prefix . $key)) {
                $took[$k][] = $key;
            }
        }
    }
    if (isset($c['colour']) && $drop('name_colour')) {
        $took['colour'] = 1;
    }
    $GLOBALS['mcc_perks_stale'][$userid] = true;
    return [$took, $not];
}

/**
 * The money has gone back, or the bank is asking for it: take back what is unspent, write down what is not, tell staff.
 * Nobody's balance goes below nothing, and anything harsher is for a person to decide. $state is 'refunded' or 'disputed'.
 * $dispute is the provider's own number for a dispute: one that has been settled is not opened again by old news of it.
 */
function store_undo(int $order, string $state, string $why, string $dispute = ''): string
{
    global $db;
    $result = 'already';
    $flag = '';
    $db->attempt(function () use ($db, $order, $state, $why, $dispute, &$result, &$flag): bool {
        $result = 'already';
        $flag = '';
        $o = $db->row('SELECT * FROM `v4_orders` WHERE `id` = ? FOR UPDATE', [$order]);
        if ($o === null || $o['state'] === 'refunded') {
            return false;
        }
        if ($o['state'] === $state) {              // in dispute already: another one is written down, for each has an end of its own
            if ($dispute !== '' && !store_told($order, 'Dispute opened: ' . $dispute) && !store_told($order, 'Dispute settled: ' . $dispute)) {
                store_log($order, 'Dispute opened: ' . $dispute);
            }
            return true;
        }
        $buyer = (int)$o['buyer'];
        $to = (int)$o['receiver'];
        $given = json_decode((string)$o['given'], true) ?: [];
        $code = [];
        if ($o['state'] === 'paid') {
            // every lock before the first plain read. The gift code's row comes before the players', as when somebody uses one
            $code = isset($given['as_code']) ? $db->row('SELECT `uses`, `live` FROM `v4_codes` WHERE `code` = ? FOR UPDATE', [$given['as_code']]) ?? [] : [];
            players_lock($buyer, $to);
        }
        $part = (int)$o['refunded_pence'] > 0 && $o['state'] !== 'disputed' ? ['part' => (int)$o['refunded_pence']] : [];          // given back before this: true again if a dispute is won
        if ($dispute !== '') {
            if (store_told($order, 'Dispute settled: ' . $dispute)) {
                return false;
            }
            store_log($order, 'Dispute opened: ' . $dispute);
            if ($db->exec("UPDATE `v4_order_log` SET `what` = ? WHERE `order_id` = ? AND `what` LIKE 'Dispute settled early: %' LIMIT 1", ['Dispute settled: ' . $dispute, $order]) === 1) {
                store_flag($order, 'News of a dispute came after the news that it was settled. Nothing was taken back. Check that the money is there.');
                return true;
            }
        }
        if ($o['state'] !== 'paid') {
            // before the payment itself was heard of, or after a dispute that has already taken things back
            $look = store_look_less($o['look'], MCC_STORE_HELD);
            if (store_held($o) && $state === 'disputed') {
                $flag = 'The bank is disputing it, and it had not been handed over. If you made a gift code for it, end that code.';
                $part += $look === $o['look'] && ($look === '' || store_seen($order)) ? ['seen' => 1] : [];
            }
            $look = store_look_less($look, MCC_STORE_OVER);
            $db->run('UPDATE `v4_orders` SET `state` = ?, `refunded_pence` = `pence`, `look` = ?, `taken` = ? WHERE `id` = ?', [$state, $state === 'refunded' || $flag !== '' ? $look : $o['look'], $o['state'] === 'disputed' ? $o['taken'] : ($part ? json_encode($part) : null), $order]);
            store_log($order, $why . ($o['state'] === 'disputed' ? '' : ' It had not been delivered, and will not be.'));
            if ($flag !== '') {
                store_flag($order, $flag);
            }
            $result = $state;
            return true;
        }
        $not = [];
        $took = [];
        if (isset($given['as_code'])) {
            $db->run('UPDATE `v4_codes` SET `live` = 0 WHERE `code` = ?', [$given['as_code']]);
            if ((int)($code['uses'] ?? 0) > 0) {
                $not[] = 'the gift code, used by player ' . $db->value('SELECT `userid` FROM `v4_code_uses` WHERE `code` = ? LIMIT 1', [$given['as_code']]);
            } elseif ((int)($code['live'] ?? 0) === 1) {             // one that staff ended stays ended, whatever comes of a dispute
                $took['as_code'] = $given['as_code'];
            }
        } elseif ($given) {
            $GLOBALS['mcc_perks_stale'][$to] = true;
            [$days, $tier, $used] = store_days($given, member_tier($to));
            $given = ($days + $used > 0 ? ['days' => $days, 'tier' => $tier, 'used' => $used] : []) + $given;
            [$took, $not] = store_take($to, store_contents($given['contents'] ?? []), $days, $used);
        }
        if ((int)$o['bonus'] > 0) {
            [$b, $n] = store_take($buyer, ['crystals' => (int)$o['bonus']], 0);
            $took['bonus'] = $b['crystals'] ?? 0;
            $not = array_merge($not, array_map(fn (string $x): string => $x . ' of the first-purchase bonus', $n));
        }
        $db->run('UPDATE `v4_orders` SET `state` = ?, `refunded_pence` = `pence`, `given` = ?, `taken` = ?, `missing` = ? WHERE `id` = ?', [$state, $o['given'] === null ? null : json_encode($given), json_encode($took + $part), substr(implode(', ', $not), 0, 400), $order]);
        store_log($order, $why . ' ' . ($not ? 'Not there to take back: ' . implode(', ', $not) . '.' : 'Everything was taken back.'));
        event_add($to, 'The payment for ' . e($o['title']) . ' ' . ($state === 'refunded' ? 'was refunded' : 'is in dispute with the bank') . ', so what was left of it has been taken back.');
        $flag = ($state === 'refunded' ? 'Refunded. ' : 'The bank is disputing it. ') . ($not ? 'Already used: ' . implode(', ', $not) . '.' : 'Everything was taken back.');
        store_flag($order, $flag);
        $result = $state;
        return true;
    });
    standing_update((int)$db->value('SELECT `buyer` FROM `v4_orders` WHERE `id` = ?', [$order], 0));           // for old news as well: the first time may have broken off just before this
    goal_update();
    return $result;
}

/** The disputes over an order that have begun and not ended, by the provider's numbers, oldest first. An end may be written down before its beginning. */
function store_disputes(int $order): array
{
    global $db;
    $of = fn (string $begins): array => array_map(fn (string $x): string => substr($x, strlen($begins)), array_column($db->all('SELECT `what` FROM `v4_order_log` WHERE `order_id` = ? AND `what` LIKE ? ORDER BY `id`', [$order, $begins . '%']), 'what'));
    return array_values(array_diff($of('Dispute opened: '), $of('Dispute settled: ')));
}

/** Is this line in the order's story already? */
function store_told(int $order, string $line): bool
{
    global $db;
    return $db->value('SELECT 1 FROM `v4_order_log` WHERE `order_id` = ? AND `what` = ? LIMIT 1', [$order, $line]) !== null;
}

/** Has a person settled the notes on this order since it was last said that it is held? A note that is gone may only have made room for newer ones. */
function store_seen(int $order): bool
{
    global $db;
    $last = fn (string $begins): int => (int)$db->value('SELECT MAX(`id`) FROM `v4_order_log` WHERE `order_id` = ? AND `what` LIKE ?', [$order, $begins . '%'], 0);
    return $last('Looked at and settled by staff') > $last('For staff: ' . MCC_STORE_HELD);
}

/**
 * What an order stands for once a dispute has been won: what was not there to be taken, and what was given back for the rest, which
 * may be gold in place of a thing they came to own meanwhile. $given is as it was before, $took what was taken, $got from store_give().
 */
function store_given_again(array $given, array $took, array $got, int $userid): array
{
    $c = store_contents($given['contents'] ?? []);
    $new = array_diff_key($got['contents'], ['tier' => 1, 'days' => 1]) + array_intersect_key($c, ['tier' => 1, 'days' => 1]);          // the days that were sold stay as they were sold
    foreach (['crystals', 'pass', 'refills', 'hours'] as $k) {
        $new[$k] = ($new[$k] ?? 0) + max(0, ($c[$k] ?? 0) - (int)($took[$k] ?? 0));
    }
    [$days, $tier, $used] = store_days($given, (int)($took['tier'] ?? 0));
    $rest = max(0, $days - (int)($took['days'] ?? 0));
    $now = member_tier($userid);
    $to = (int)($got['tier'] ?? $tier);
    if ($rest > 0 && $now > $tier) {               // used up before a move up a tier, so none of the days held now are theirs
        $used += $rest;
        $rest = 0;
        $to = $now;
    }
    return ['contents' => array_filter($new), 'days' => $got['days'] + $rest] + ($tier > 0 ? ['tier' => $to, 'used' => $used > 0 && $to > $tier ? member_change($used, $tier, $to) : $used] : []) + $given;
}

/**
 * A dispute the owner won, or a refund that bounced: what was taken goes back. $dispute is the provider's number for it. PayPal
 * numbers the end of a dispute apart from its beginning, so one that is open is looked up in the order's story. While another
 * dispute is still open, nothing goes back.
 */
function store_redo(int $order, string $why, string $dispute = ''): string
{
    global $db;
    $done = false;
    pass_item();
    $db->attempt(function () use ($db, $order, $why, $dispute, &$done): bool {
        $done = false;
        $o = $db->row('SELECT * FROM `v4_orders` WHERE `id` = ? FOR UPDATE', [$order]);
        if ($o === null) {
            return false;
        }
        $to = (int)$o['receiver'];
        players_lock((int)$o['buyer'], $to);
        if ($o['given'] === null && $o['code'] !== '') {          // it may be credited below, and store_too_late() has to see every use of the code there is
            $db->value('SELECT `uses_max` FROM `v4_codes` WHERE `code` = ? FOR UPDATE', [$o['code']]);
        }
        if ($dispute !== '') {
            if (store_told($order, 'Dispute settled: ' . $dispute)) {
                return false;
            }
            $open = $o['provider'] === 'paypal' && $o['state'] === 'disputed' ? (string)(array_reverse(store_disputes($order))[0] ?? '') : '';
            foreach (array_unique(array_filter([$dispute, $open])) as $ref) {
                store_log($order, 'Dispute settled: ' . $ref);
            }
            if ($o['provider'] === 'paypal' && $o['state'] !== 'disputed') {
                store_log($order, 'Dispute settled early: ' . $dispute);
            }
        }
        if ($o['state'] !== 'disputed' || store_disputes($order)) {
            return true;                   // nothing to give back, but it is written down that this one is over
        }
        $done = true;
        $took = json_decode((string)$o['taken'], true) ?: [];
        $part = (int)($took['part'] ?? 0);
        $look = store_look_less($o['look'], 'The bank is ');
        if ($o['given'] === null) {
            // the dispute got here before the payment did, or the payment was held, so nothing was ever handed over. It is not an open
            // order again, or it would go past the limits: another may have its place by now
            $db->run("UPDATE `v4_orders` SET `state` = IF(`paid_at` > 0, 'failed', 'dropped'), `refunded_pence` = ?, `taken` = NULL, `missing` = '', `look` = ? WHERE `id` = ?", [$part, $look, $order]);
            if ((int)$o['paid_at'] > 0) {
                $says = 'For staff: ' . MCC_STORE_HELD;
                $held = (string)$db->value('SELECT `what` FROM `v4_order_log` WHERE `order_id` = ? AND `what` LIKE ? ORDER BY `id` DESC LIMIT 1', [$order, $says . '%'], $says . 'nothing was handed over. Refund it, or make them a gift code for it.');
                store_flag($order, isset($took['seen']) ? MCC_STORE_OVER . ' and the money is there. You had dealt with this order before that: if you ended a gift code for it, make another.' : substr($held, strlen('For staff: ')));
            } else {
                store_credit($order, [], (int)$db->value('SELECT MIN(`at`) FROM `v4_order_log` WHERE `order_id` = ? AND `what` = ?', [$order, MCC_STORE_HEARD], 0));
            }
            return true;
        }
        if (isset($took['as_code'])) {
            $db->run('UPDATE `v4_codes` SET `live` = 1 WHERE `code` = ?', [$took['as_code']]);
        }
        wallet_give((int)$o['buyer'], 'crystals', (int)($took['bonus'] ?? 0));
        $given = json_decode((string)$o['given'], true) ?: [];
        if (!isset($given['as_code']) && $given) {
            $given = store_given_again($given, $took, store_give($to, store_contents($took)), $to);
        }
        // only now is it paid again: a move up a tier above was not about the days of this order
        $db->run("UPDATE `v4_orders` SET `state` = 'paid', `given` = ?, `refunded_pence` = ?, `taken` = NULL, `missing` = '', `look` = ? WHERE `id` = ?", [json_encode($given), $part, $look, $order]);
        event_add($to, 'The dispute over ' . e($o['title']) . ' is settled. What was taken is back with you.');
        store_log($order, $why);
        return true;
    });
    store_shut_later();
    standing_update((int)$db->value('SELECT `buyer` FROM `v4_orders` WHERE `id` = ?', [$order], 0));
    goal_update();
    return $done ? 'restored' : 'already';
}

/** Keep a line about what a payment company sent, for the owner's list. */
function store_heard(string $provider, string $ref, string $type, string $said): void
{
    global $db;
    $db->insert('v4_store_calls', ['at' => time(), 'provider' => $provider, 'ref' => substr($ref, 0, 120), 'type' => substr($type, 0, 80), 'said' => substr($said, 0, 40)]);
}

/** Money taken, in pence of the first currency: ['today', 'month' => the last 30 days, 'count_month', 'refunded_month']. */
function store_takings(): array
{
    global $db;
    $r = $db->row("SELECT COALESCE(SUM(IF(`paid_at` >= ? AND `state` = 'paid', `worth`, 0)), 0) AS `today`, COALESCE(SUM(IF(`state` = 'paid', `worth`, 0)), 0) AS `month`,
                          COALESCE(SUM(`state` = 'paid'), 0) AS `count_month`, COALESCE(SUM(`state` IN ('refunded', 'disputed')), 0) AS `refunded_month`
                   FROM `v4_orders` WHERE `paid_at` >= ?", [strtotime('today'), time() - 30 * 86400]);
    return array_map('intval', $r);
}

// ---- being short of gold

/**
 * A quiet way out when somebody is short: the smallest pack that covers it, and they are brought back to $back after paying.
 * $for is what they are short of. Shown once on a page and not at all for the rest of the day once they have closed it. '' when there is nothing to offer.
 */
function store_short(int $need, int $have, string $back, string $for = ''): string
{
    static $shown = false;
    $short = $need - $have;
    if ($shown || $short <= 0 || !store_ways() || ($_SESSION['store_hush'] ?? '') === date('Y-m-d')) {
        return '';
    }
    $l = store_ladder(store_currency());
    $pick = null;
    foreach ($l as $p) {
        $pick ??= $p[0] >= $short ? $p : null;
    }
    if ($pick === null) {
        return '';
    }
    $shown = true;
    return "<div class='short'><p>You are " . number_format($short) . ' short' . ($for !== '' ? ' of ' . e($for) : '') . '. <a href="store.php?buy=' . $pick[2] . '&amp;back=' . e(rawurlencode(store_back($back))) . '">' . number_format($pick[0]) . ' gold for ' . store_price($pick[1], store_currency()) . '</a> covers it, and brings you back here.</p>'
        . play_form('rush.php', 'rush', "<button class='ghost' aria-label='Do not offer this again today'>Not today</button>", ['do' => 'hush', 'back' => store_back($back)], '', once('rush_token', fn (): string => request_csrf_code('rush'))) . '</div>';
}
