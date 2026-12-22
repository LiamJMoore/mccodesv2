<?php
declare(strict_types=1);

/**
 * Prices that answer to what happens. Nine goods and services, each with an index in each city: 1 is the usual price,
 * 1.2 is a fifth dearer. It is always between MCC_MARKET_LOW and MCC_MARKET_HIGH.
 *
 * The index is a plain sum, and every part of it has a reason that can be shown (market_parts): what the place is
 * like, the storylines that left a mark, what the powers are doing this week, the weather, what is on in the city, how
 * strong the police are, and what players have bought, sold, brewed, shipped and stolen.
 *
 *     $x = market_index('fuel', $city);               // 0.6 to 1.6
 *     market_push('fuel', $city, -0.02);              // a cargo landed: a little cheaper. Positive is dearer
 *
 * Why it cannot run away or be cornered: one push moves a price by MCC_MARKET_STEP at most, each push counts for less
 * the further the price has gone, all of players' pushing together is worth MCC_MARKET_PLAYERS and no more, half of it
 * is gone in MCC_MARKET_HALF seconds, and the busier the game the less one player weighs.
 *
 * Why it prints no money: a shop passes on half of the swing and buys back at no more than MCC_MARKET_SELL, so the
 * dearest resale is always under the cheapest purchase, whatever the two cities. An item whose own listed prices are
 * too close together for that is left at its listed prices (market_fair()).
 */
const MCC_MARKET_GOODS = [
    'food' => ['name' => 'Food', 'icon' => 'cart', 'moves' => 'Food in shops'],
    'drink' => ['name' => 'Drink', 'icon' => 'barrel', 'moves' => 'Bottles in shops and what a barrel fetches'],
    'medicine' => ['name' => 'Medicine', 'icon' => 'cross', 'moves' => 'Chemists, and how long a hospital stay is'],
    'arms' => ['name' => 'Arms', 'icon' => 'swords', 'moves' => 'Weapons and armour in shops'],
    'parts' => ['name' => 'Parts', 'icon' => 'gear', 'moves' => 'What a workshop needs'],
    'finery' => ['name' => 'Finery', 'icon' => 'gem', 'moves' => 'Collectibles and good clothes'],
    'fuel' => ['name' => 'Fuel', 'icon' => 'bolt', 'moves' => 'Oil, coal and getting about'],
    'work' => ['name' => 'Hands', 'icon' => 'hammer', 'moves' => 'Wages: dear hands are well paid'],
    'favours' => ['name' => 'Favours', 'icon' => 'key', 'moves' => 'What it costs to have a thing overlooked'],
];
const MCC_MARKET_LOW = 0.6;
const MCC_MARKET_HIGH = 1.6;
const MCC_MARKET_STEP = 0.05;              // the most one push can do
const MCC_MARKET_PLAYERS = 0.25;           // the most players can move a price between them, either way
const MCC_MARKET_HALF = 43200;             // seconds for half of that to wear off
const MCC_MARKET_CROWD = 12;               // this many regulars, and one player's push counts for half
const MCC_MARKET_ACTS = 0.30;              // the most the powers' doings can move a price, either way
const MCC_MARKET_SHOP = 0.5;               // how much of the swing a shop passes on
const MCC_MARKET_BUY = [0.80, 1.35];       // what a shop charges, as a share of the listed price, with standing counted
const MCC_MARKET_SELL = [0.90, 1.15];      // what it pays
const MCC_MARKET_STANDING = 0.08;          // the most the city's holder can put on or take off a shop price for one player
/** What a place is like: from what its home power is. Past the sixth city, nothing in particular. */
const MCC_MARKET_PLACE = [
    'law' => ['favours' => 0.08, 'work' => 0.04], 'union' => ['fuel' => -0.08, 'drink' => 0.05], 'old' => ['finery' => -0.08, 'medicine' => 0.05],
    'street' => ['parts' => -0.08, 'food' => 0.05], 'money' => ['finery' => 0.08, 'drink' => -0.04, 'food' => 0.04], 'press' => ['drink' => 0.08, 'arms' => -0.04, 'favours' => -0.04],
];
const MCC_MARKET_PLACE_WHY = ['law' => 'The courts are here', 'union' => 'It lives off the harbour', 'old' => 'Old silver, bad drains', 'street' => 'Factory country', 'money' => 'Money lives here', 'press' => 'Open all night'];
const MCC_MARKET_WEATHER = [               // [in words, what it does]; the first is the most common
    'clear' => ['Clear', []], 'rain' => ['Rain', ['work' => -0.03]], 'frost' => ['Hard frost', ['fuel' => 0.08, 'food' => 0.05]], 'heat' => ['A heavy heat', ['drink' => 0.08, 'medicine' => 0.03]],
    'gale' => ['Gale', ['fuel' => 0.05, 'food' => 0.04, 'parts' => 0.03]], 'fog' => ['Fog', ['finery' => 0.03, 'favours' => -0.03]],
];
const MCC_MARKET_HAPPENING = [             // engine/mods/Happenings.php
    'blackout' => ['food' => 0.06, 'favours' => -0.05], 'docks' => ['fuel' => -0.08, 'food' => -0.05, 'drink' => 0.06, 'work' => 0.08], 'fightnight' => ['medicine' => 0.06, 'drink' => 0.05], 'sweep' => ['favours' => 0.12, 'arms' => 0.05],
    'gala' => ['finery' => 0.12, 'drink' => 0.05], 'surgeon' => ['medicine' => -0.10], 'badblood' => ['arms' => 0.08, 'medicine' => 0.06], 'fog' => ['fuel' => 0.04],
];

/** The weather in a city on a day, as the market feels it. */
function market_weather(int $city, ?int $day = null): string
{
    $day ??= living_day();
    $w = function_exists('weather_at') ? weather_at($city, (int)strtotime(living_date($day, 'Y-m-d') . ' 12:00')) : ['off' => true];      // the city's own weather, at noon; the rest is for a game whose staff have stopped it
    if (!$w['off']) {
        return ['rain' => 'rain', 'snow' => 'frost', 'heat' => 'heat', 'storm' => 'gale', 'fog' => 'fog'][$w['as']] ?? 'clear';
    }
    $r = art_random($city * 977 + intdiv($day + $city, 2) * 31 + 5);      // it holds for two days
    $r(0, 1);
    $month = (int)living_date($day, 'n');
    $cold = in_array($month, [11, 12, 1, 2], true);
    $n = $r(1, 100);
    return match (true) { $n <= 40 => 'clear', $n <= 60 => 'rain', $n <= 76 => $cold ? 'frost' : (in_array($month, [6, 7, 8], true) ? 'heat' : 'rain'), $n <= 88 => 'gale', default => 'fog' };
}

/** How far players have pushed each price, as it is now: [city => [good => push]]. One read for a page. */
function market_pushes(bool $fresh = false): array
{
    global $db;
    if (!empty($GLOBALS['mcc_market_queue'])) {
        market_flush();
        $fresh = true;
    }
    static $kept = null;
    if ($fresh || $kept === null) {
        $now = time();
        $kept = [];
        foreach ($db->all('SELECT `city`, `good`, `push`, `at` FROM `v4_market`') as $r) {
            $kept[(int)$r['city']][$r['good']] = (float)$r['push'] * 0.5 ** (max(0, $now - (int)$r['at']) / MCC_MARKET_HALF);
        }
    }
    return $kept;
}

/** Everything that goes into a price: [[how much, why], ...], biggest first. $s is the state, $push what players have done to it. */
function market_parts_of(array $s, string $good, int $city, int $day, float $push, ?string $happening = null): array
{
    $c = $s['c'][$city] ?? null;
    $home = $c['home'] ?? '';
    $out = [];
    if (isset(MCC_MARKET_PLACE[$home][$good])) {
        $out[] = [MCC_MARKET_PLACE[$home][$good], MCC_MARKET_PLACE_WHY[$home]];
    }
    $base = $s['base'][$city . '|' . $good] ?? null;
    if ($base !== null) {
        $out[] = [$base['a'], 'For good, since ' . $base['why']];
    }
    $acts = [];
    foreach ($s['x'] as $x) {
        if ($x['g'] === $good && ($x['c'] === $city || $x['c'] === 0) && $x['to'] >= $day) {
            $acts[$x['why']] = [($acts[$x['why']][0] ?? 0) + $x['a'], max($acts[$x['why']][1] ?? 0, $x['to'])];
        }
    }
    $sum = array_sum(array_column($acts, 0));
    $fit = abs($sum) > MCC_MARKET_ACTS ? MCC_MARKET_ACTS / abs($sum) : 1;
    foreach ($acts as $why => [$a, $to]) {
        $out[] = [$a * $fit, $why . ', until ' . living_date($to)];
    }
    $w = market_weather($city, $day);
    if (isset(MCC_MARKET_WEATHER[$w][1][$good])) {
        $out[] = [MCC_MARKET_WEATHER[$w][1][$good], MCC_MARKET_WEATHER[$w][0]];
    }
    if ($happening !== null && isset(MCC_MARKET_HAPPENING[$happening][$good])) {
        $out[] = [MCC_MARKET_HAPPENING[$happening][$good], MCC_HAPPENINGS[$happening]['name'] . ', for a few hours'];
    }
    if ($good === 'favours') {
        $law = ($s['f']['law']['s'] - 50) / 50 * 0.10;
        if (abs($law) >= 0.01) {
            $out[] = [$law, $law > 0 ? 'The Department is strong' : 'The Department is weak'];
        }
    }
    if (abs($push) >= 0.005) {
        $out[] = [max(-MCC_MARKET_PLAYERS, min(MCC_MARKET_PLAYERS, $push)), $push > 0 ? 'People like you have been buying' : 'People like you have been selling'];
    }
    usort($out, fn (array $a, array $b): int => abs($b[0]) <=> abs($a[0]));
    return $out;
}

function market_parts(string $good, int $city): array
{
    return !living_on() ? [] : market_parts_of(living_state(), $good, $city, living_day(), market_pushes()[$city][$good] ?? 0.0, happening_now()['key'] ?? null);
}

function market_sum(array $parts): float
{
    return round(max(MCC_MARKET_LOW, min(MCC_MARKET_HIGH, 1 + array_sum(array_column($parts, 0)))), 3);
}

/** What a thing costs in a city now, against the usual: 1 is usual, always between 0.6 and 1.6. Anything not on the list is always 1. */
function market_index(string $what, int $city): float
{
    if (!isset(MCC_MARKET_GOODS[$what]) || $city < 1) {
        return 1.0;
    }
    return market_sum(market_parts($what, $city));
}

/** The index with only a share of its swing: market_soft('drink', 3, 0.5) turns 1.4 into 1.2. */
function market_soft(string $what, int $city, float $share = 0.5): float
{
    return round(1 + (market_index($what, $city) - 1) * max(0, min(1, $share)), 3);
}

/** How far a push goes from where the price stands: less, the further out it is already. Never past the limit. */
function market_pushed(float $at, float $amount, int $crowd): float
{
    $amount = max(-MCC_MARKET_STEP, min(MCC_MARKET_STEP, $amount)) * MCC_MARKET_CROWD / (MCC_MARKET_CROWD + max(0, $crowd));
    if ($amount * $at > 0) {
        $amount *= max(0, 1 - abs($at) / MCC_MARKET_PLAYERS);
    }
    return max(-MCC_MARKET_PLAYERS, min(MCC_MARKET_PLAYERS, $at + $amount));
}

/**
 * Something was used up (positive: dearer) or brought to market (negative: cheaper). 0.01 is a modest deal, 0.05 the
 * most that counts at once. It is written after the page has been sent, or before the next price is read, so it can
 * be called inside a transaction without holding anybody up.
 */
function market_push(string $what, int $city, float $amount): void
{
    if (!isset(MCC_MARKET_GOODS[$what]) || $city < 1 || $amount == 0.0 || !is_finite($amount)) {
        return;
    }
    if (!isset($GLOBALS['mcc_market_queue'])) {
        $GLOBALS['mcc_market_queue'] = [];
        register_shutdown_function('market_flush');
    }
    $GLOBALS['mcc_market_queue'][$city . '|' . $what] = ($GLOBALS['mcc_market_queue'][$city . '|' . $what] ?? 0) + $amount;
}

/** Write the pushes down, in one order so that two requests never wait for each other. The database does the sum on the value as it is by then. */
function market_flush(): void
{
    global $db;
    $todo = $GLOBALS['mcc_market_queue'] ?? [];
    $GLOBALS['mcc_market_queue'] = [];
    if (!$todo) {
        return;
    }
    ksort($todo);
    $crowd = (int)living_state()['n'];
    $now = time();
    foreach ($todo as $key => $amount) {
        [$city, $good] = explode('|', (string)$key);
        // market_pushed(), in SQL
        $a = max(-MCC_MARKET_STEP, min(MCC_MARKET_STEP, $amount)) * MCC_MARKET_CROWD / (MCC_MARKET_CROWD + $crowd);
        $max = MCC_MARKET_PLAYERS;
        $faded = '`push` * POW(0.5, GREATEST(0, ? - CAST(`at` AS SIGNED)) / ' . MCC_MARKET_HALF . ')';
        $db->run("INSERT INTO `v4_market` (`city`, `good`, `push`, `at`) VALUES (?, ?, ?, ?)
                  ON DUPLICATE KEY UPDATE `push` = LEAST({$max}, GREATEST(-{$max}, {$faded} + ? * IF(? * `push` > 0, GREATEST(0, 1 - ABS({$faded}) / {$max}), 1))), `at` = ?",
            [(int)$city, $good, $a, $now, $now, $a, $a, $now, $now]);
    }
}

/** Which good an item is, from its type and name, or null for one that keeps its listed price. $type is the item type's name. */
function market_item(string $type, string $name): ?string
{
    $t = strtolower($type);
    return match (true) {
        (bool)preg_match('/food|drink|consum/', $t) => preg_match('/whisk|rum\b|fizz|\bgin\b|beer|\bwine|brandy|bottle|champagne|vodka/i', $name) ? 'drink' : 'food',
        (bool)preg_match('/medic|drug|hospital/', $t) => 'medicine',
        (bool)preg_match('/weapon|blade|club|gun|firearm|armou?r|melee/', $t) => 'arms',
        (bool)preg_match('/part|material|component/', $t) => 'parts',
        (bool)preg_match('/collect|jewel|antique|relic/', $t) => 'finery',
        default => null,
    };
}

/**
 * Whether an item's listed prices leave room for the market to move them: the most a shop could ever pay for it must
 * stay under the least one could ever charge. Items staff have priced closer than that are never moved.
 */
function market_fair(int $buy, int $sell, bool $sold_in_shops): bool
{
    return !$sold_in_shops || $buy <= 0 || $sell * MCC_MARKET_SELL[1] < $buy * MCC_MARKET_BUY[0];
}

/** What the holder of a city puts on a shop price for one player: -0.08 for a favourite to +0.08 for somebody they cannot stand. */
function market_standing(int $userid, int $city): float
{
    $holder = living_state()['c'][$city]['h'] ?? null;
    return $holder === null || !living_on() ? 0.0 : round(-living_standing($userid, $holder) / 100 * MCC_MARKET_STANDING, 3);
}

/** What a shop charges one player for one item here. $item needs itmbuyprice, itmsellprice, itmtypename and itmname. */
function market_buy_price(array $item, int $city, int $userid): int
{
    $list = (int)$item['itmbuyprice'];
    $good = market_item((string)$item['itmtypename'], (string)$item['itmname']);
    if ($good === null || $list < 10 || !market_fair($list, (int)$item['itmsellprice'], true)) {
        return $list;
    }
    $x = market_soft($good, $city, MCC_MARKET_SHOP) + market_standing($userid, $city);
    return (int)ceil($list * max(MCC_MARKET_BUY[0], min(MCC_MARKET_BUY[1], $x)));
}

/** What a shop pays for one item here. A thing no shop sells never fetches more than its listed price, so making it from parts cannot be a mint. */
function market_sell_price(array $item, int $city): int
{
    $list = (int)$item['itmsellprice'];
    $buyable = (int)($item['itmbuyable'] ?? 1) === 1 && (int)$item['itmbuyprice'] > 0;
    $good = market_item((string)$item['itmtypename'], (string)$item['itmname']);
    if ($good === null || $list < 10 || !market_fair((int)$item['itmbuyprice'], $list, $buyable)) {
        return $list;
    }
    return (int)floor($list * max(MCC_MARKET_SELL[0], min($buyable ? MCC_MARKET_SELL[1] : 1.0, market_soft($good, $city, MCC_MARKET_SHOP / 2))));
}

/** "+12%", with a word for people who cannot see the colour, linked to the reasons. '' when the price is as usual. */
function market_note(?string $good, int $city, ?float $x = null): string
{
    if ($good === null) {
        return '';
    }
    $x ??= market_soft($good, $city, MCC_MARKET_SHOP);
    $p = (int)round(($x - 1) * 100);
    return "<a class='mk-note " . ($p > 0 ? 'up' : ($p < 0 ? 'down' : '')) . "' href='dossier.php?v=prices&amp;c={$city}&amp;g={$good}#why'>" . ($p === 0 ? 'usual price' : abs($p) . '% ' . ($p > 0 ? 'dearer' : 'cheaper')) . '</a>';
}

/** The note beside a shop price: how far it is from the listed one, linked to why. HTML, '' when it is as listed. */
function market_shop_note(array $item, int $city, int $userid): string
{
    $list = (int)$item['itmbuyprice'];
    $good = market_item((string)$item['itmtypename'], (string)$item['itmname']);
    $price = market_buy_price($item, $city, $userid);
    return $good === null || $list < 1 || $price === $list ? '' : ' <small>' . market_note($good, $city, $price / $list) . '</small>';
}

/** Something was bought in a shop here (or sold, when $qty is under nothing). A crateful moves the price; one bun does not. */
function market_traded(array $item, int $city, int $qty): void
{
    $good = market_item((string)$item['itmtypename'], (string)$item['itmname']);
    if ($good !== null && $qty !== 0) {
        market_push($good, $city, max(-0.03, min(0.03, $qty * 0.002)));
    }
}
