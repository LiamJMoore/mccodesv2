<?php
declare(strict_types=1);

/**
 * LMCodes: what can be done over a counter besides paying what it says on the ticket. The people are in Keepers.php.
 *
 * THE HAGGLE. One thing, once a day in each shop. The player has five things to say and may say three of them. There is no
 * dice in it: each is either true or not, looked up in the game at the moment it is said (keepers_true()), so the ones to choose are the
 * ones that fit the weather, the hour, the ticket, the wallet and the bag. A true one takes MCC_KEEPERS_OFF['true'] percent off;
 * more if people of that temper like to hear it, more still if it is this person's soft spot (other shopkeepers give those away),
 * and nothing if it is the one they are sick of. Something that is not true puts the price back up, and the second one ends the talk.
 * However well it goes, the price never comes under what the thing could be sold back for on the best day in the best city
 * (keepers_floor()), and what a player can save has a limit for one haggle and for one day over all the shops.
 *
 * BRINGING SOMETHING BACK. Within a day, for nine tenths of what was paid, once a day in each shop.
 *
 * UNDER THE COUNTER. A regular is kept one thing a week from some other shop that the player could get to, at today's price.
 *
 * UP A SLEEVE. Once a day over all the shops, for something small. No dice either: the page shows a room with six moments in which a
 * shopkeeper might look away, and what is lying about says which of the three offered cannot happen. Caught means heat, and
 * three days of not being spoken to; twice from one shop within a fortnight is found out by counting.
 */
const MCC_KEEPERS_OFF = ['soft' => 5, 'liked' => 4, 'true' => 3, 'some' => 1, 'sore' => 0, 'lie' => -3];
const MCC_KEEPERS_OFF_MOST = 12;                 // percent, for the best haggle there is
const MCC_KEEPERS_TURNS = 3;
const MCC_KEEPERS_HAND = 5;
const MCC_KEEPERS_SAVE = [1.5, 3.0];             // the most one haggle can save, and a whole day of them, in percent of a day's work at the player's level
const MCC_KEEPERS_BACK = [90, 86400, 5];         // percent paid for something brought back, how long it can be, and how many of a thing
const MCC_KEEPERS_KEPT_DEAR = 3;                 // what is kept under the counter costs at most this many times the dearest thing on the shelf
const MCC_KEEPERS_SLEEVE = [2.0, 10, 4, 14];     // the dearest thing that fits, in percent of a day's work; the brave it takes, in percent of the bar; the heat of being caught; the days in which a second one is missed

// ---- the haggle

/** What is true for a player about buying this thing here, now: [claim => bool]. */
function keepers_true(int $userid, array $p, array $k, array $item, int $price, int $money, ?array $quarrel, int $now): array
{
    global $db;
    $sky = weather_at($p['city'], $now);
    $hour = (int)date('G', $now);
    $r = $db->row('SELECT (SELECT COUNT(*) FROM `shopitems` WHERE `sitemITEMID` = ? AND `sitemSHOP` <> ?) AS `sold`, (SELECT COUNT(*) FROM `inventory` WHERE `inv_userid` = ? AND `inv_itemid` = ? AND `inv_qty` > 0) AS `have`',
        [(int)$item['itmid'], $p['shop'], $userid, (int)$item['itmid']]);
    return [
        'dear' => $price > (int)$item['itmbuyprice'], 'sold' => (int)$r['sold'] > 0, 'regular' => $k['days'] >= MCC_KEEPERS_REGULAR[1],
        'weather' => !($sky['off'] ?? false) && in_array($sky['as'], ['rain', 'fog', 'storm', 'snow'], true), 'late' => $hour >= 18 || $hour < 5,
        'purse' => $price * 2 > $money, 'another' => (int)$r['have'] > 0, 'rival' => $quarrel !== null && !$quarrel['mended'], 'fresh' => $k['days'] === 0,
        'heat' => heat_facts($userid)['level'] >= 2, 'quiet' => true,
    ];
}

/** The five things a player has to say. Three are true where three can be, and the soft spot is among them if it would work today. */
function keepers_hand(array $p, array $true, bool $quarrel, string $of): array
{
    $r = keepers_dice("hand|{$of}");
    $r(0, 9);
    $all = array_keys(array_filter($true, fn (bool $t, string $c): bool => $c !== 'quiet' && ($c !== 'rival' || $quarrel), ARRAY_FILTER_USE_BOTH));
    $mix = [];
    foreach ($all as $c) {
        $mix[$c] = $r(0, 9999) - ($c === $p['soft'] && $true[$c] ? 20000 : 0);
    }
    asort($mix);
    $yes = array_keys(array_filter($mix, fn (int $n, string $c): bool => $true[$c], ARRAY_FILTER_USE_BOTH));
    $no = array_keys(array_filter($mix, fn (int $n, string $c): bool => !$true[$c], ARRAY_FILTER_USE_BOTH));
    $hand = array_slice([...array_slice($yes, 0, 3), 'quiet', ...$no, ...array_slice($yes, 3)], 0, MCC_KEEPERS_HAND);     // where nearly everything is true, true ones fill it up
    usort($hand, fn (string $a, string $b): int => crc32($of . $a) <=> crc32($of . $b));
    return $hand;
}

/** What saying it does: [soft, liked, true, some, sore or lie]. */
function keepers_heard(array $p, string $claim, bool $true): string
{
    return match (true) {
        !$true => 'lie', $claim === $p['sore'] => 'sore', $claim === $p['soft'] => 'soft',
        $claim === 'quiet' => in_array($p['temper'], keepers_words()['quiets'], true) ? 'liked' : 'some',
        in_array($claim, keepers_words()['tastes'][$p['temper']] ?? [], true) => 'liked', default => 'true',
    };
}

/** The least a thing may be let go for: a dollar over the most that any shop anywhere would ever pay for it. */
function keepers_floor(array $item): int
{
    return (int)ceil((int)$item['itmsellprice'] * MCC_MARKET_SELL[1]) + 1;
}

/** What it costs after a haggle: never under the floor, and never more off than the limits leave. */
function keepers_price(array $item, int $price, int $percent, int $level, int $saved): int
{
    $most = min(days_share(MCC_KEEPERS_SAVE[0], $level), max(0, days_share(MCC_KEEPERS_SAVE[1], $level) - $saved));
    $off = min((int)floor($price * max(0, min(MCC_KEEPERS_OFF_MOST, $percent)) / 100), $most, max(0, $price - keepers_floor($item)));
    return $price - max(0, $off);
}

/** One line of a shop's stock with its item, or null. */
function keepers_stock(int $shop, int $stock): ?array
{
    global $db;
    return $db->row('SELECT si.`sitemID`, i.*, t.`itmtypename` FROM `shopitems` AS si INNER JOIN `items` AS i ON si.`sitemITEMID` = i.`itmid` LEFT JOIN `itemtypes` AS t ON t.`itmtypeid` = i.`itmtype` WHERE si.`sitemSHOP` = ? AND si.`sitemID` = ? AND i.`itmbuyable` = 1 AND i.`itmbuyprice` > 0', [$shop, $stock]);
}

/** Put something on the counter and start. */
function keepers_haggle_open(array $ir, array $p, int $stock, ?array $quarrel, ?int $now = null): string
{
    $now ??= time();
    $day = keepers_day($now);
    $item = keepers_stock($p['shop'], $stock);
    if ($item === null) {
        return play_outcome('info', 'Not on the shelf', 'They may have stopped selling it.');
    }
    if (!keepers_in($p, $now)) {
        return play_outcome('info', 'No bargains today', 'Whoever minds the shop sells things at what it says on them.');
    }
    $u = (int)$ir['userid'];
    $price = market_buy_price($item, $p['city'], $u);
    if ($price <= keepers_floor($item) || $price < 10) {
        return play_outcome('info', 'Nothing to take off', 'They make next to nothing on that as it is.');
    }
    $why = null;
    keepers_change($u, $p['shop'], function (array $k) use (&$why, $u, $p, $item, $price, $ir, $quarrel, $now, $day, $stock): ?array {
        $why = null;
        if (keepers_barred($k, $now)) {
            $why = 'You are not spoken to in here, and it takes two to haggle.';
            return null;
        }
        if ($k['hag_day'] === $day) {
            $why = 'You have had your haggle in here today.';
            return null;
        }
        $true = keepers_true($u, $p, $k, $item, $price, (int)$ir['money'], $quarrel, $now);
        return ['hag_day' => $day, 'hag' => ['stock' => $stock, 'item' => (int)$item['itmid'], 'hand' => keepers_hand($p, $true, $quarrel !== null, "{$u}|{$p['shop']}|{$day}|{$stock}"), 'said' => [], 'pct' => 0, 'end' => '']];
    });
    return $why === null ? '' : play_outcome('info', 'No haggling', $why);
}

/** The haggle of today, or null. */
function keepers_haggle_now(array $k, int $day): ?array
{
    return $k['hag_day'] === $day && isset($k['hag']['hand']) ? $k['hag'] : null;
}

/** Say one of the five. */
function keepers_haggle_say(array $ir, array $p, string $claim, ?array $quarrel, ?int $now = null): string
{
    $now ??= time();
    $day = keepers_day($now);
    $u = (int)$ir['userid'];
    if (!keepers_in($p, $now)) {
        return play_outcome('info', 'No bargains today', 'Whoever minds the shop sells things at what it says on them.');
    }
    $why = 'There is nothing on the counter to talk about.';
    keepers_change($u, $p['shop'], function (array $k) use (&$why, $u, $p, $claim, $ir, $quarrel, $now, $day): ?array {
        $why = 'There is nothing on the counter to talk about.';
        $h = keepers_haggle_now($k, $day);
        $item = $h === null ? null : keepers_stock($p['shop'], (int)$h['stock']);
        if ($item === null || $h['end'] !== '' || keepers_barred($k, $now)) {
            $why = $h !== null && $h['end'] !== '' ? 'You have both said what you had to say.' : $why;
            return null;
        }
        if (!in_array($claim, $h['hand'], true) || in_array($claim, array_column($h['said'], 0), true)) {
            $why = 'You think of it on the stairs, a good deal later.';
            return null;
        }
        $why = null;
        $true = keepers_true($u, $p, $k, $item, market_buy_price($item, $p['city'], $u), (int)$ir['money'], $quarrel, $now);
        $did = keepers_heard($p, $claim, $true[$claim] ?? false);
        $h['said'][] = [$claim, $did];
        $h['pct'] = max(0, min(MCC_KEEPERS_OFF_MOST, $h['pct'] + MCC_KEEPERS_OFF[$did]));
        $lies = count(array_keys(array_column($h['said'], 1), 'lie', true));
        $set = [];
        if ($lies >= ($p['temper'] === 'sharp' ? 1 : 2)) {
            [$h['pct'], $h['end']] = [0, 'lies'];
            $set['mem'] = keepers_note($k, 'lie', $day, $item['itmname']);
        } elseif (count($h['said']) >= MCC_KEEPERS_TURNS || $h['pct'] >= MCC_KEEPERS_OFF_MOST) {
            $h['end'] = 'turns';
        }
        $likes = $did === 'lie' ? -2 : ($did === 'soft' ? 1 : 0);
        return ['hag' => $h, 'likes' => $k['likes'] + $likes] + $set;
    });
    return $why === null ? '' : play_outcome('info', 'Nothing said', $why);
}

/** Take it at the price that was agreed. One, once. */
function keepers_haggle_buy(array $ir, array $p, int $quoted, ?int $now = null): string
{
    global $db;
    $now ??= time();
    $day = keepers_day($now);
    $u = (int)$ir['userid'];
    $why = '';
    $got = null;
    $ok = $db->attempt(function () use ($db, $u, $p, $quoted, $now, $day, $ir, &$why, &$got): bool {
        [$why, $got] = ['There is nothing on the counter with your name on it.', null];
        players_lock($u);
        $t = keepers_today($u, $day, true);
        $kept = keepers_change($u, $p['shop'], function (array $k) use ($db, $u, $p, $quoted, $now, $day, $ir, $t, &$why, &$got): ?array {
            $h = keepers_haggle_now($k, $day);
            $item = $h === null || $h['end'] === 'sold' ? null : keepers_stock($p['shop'], (int)$h['stock']);
            if ($item === null || keepers_barred($k, $now)) {
                return null;
            }
            $full = market_buy_price($item, $p['city'], $u);
            $price = keepers_price($item, $full, (int)$h['pct'], (int)$ir['level'], $t['saved']);
            if ($quoted !== $price) {
                $why = $quoted < $price ? 'It is ' . money_formatter($price) . ' now. Nothing was bought.' : 'It has got cheaper while you were talking: ' . money_formatter($price) . '. Nothing was bought yet.';
                return null;
            }
            if (!wallet_take($u, 'money', $price)) {
                $why = 'That comes to ' . money_formatter($price) . ', and you do not have it on you.';
                return null;
            }
            item_add($u, (int)$item['itmid'], 1);
            trade_log('itembuylogs', [$u, $item['itmid'], $price, 1, $now, "{$ir['username']} bought 1 {$item['itmname']}(s) for {$price}, after a haggle"]);
            keepers_today_save(['saved' => $t['saved'] + $full - $price] + $t);
            $h['end'] = 'sold';
            $got = [$item, $price, $full];
            $set = keepers_paid($k, $item, 1, $price, $day, $now);
            $set['likes'] += $full > $price ? 1 : 0;
            return ['hag' => $h, 'mem' => keepers_note(['mem' => $set['mem'] ?? $k['mem']] + $k, 'haggle', $day, $item['itmname'])] + $set;
        });
        return $kept !== null && $got !== null;
    });
    if (!$ok || $got === null) {
        return play_outcome('info', 'Not sold', $why);
    }
    [$item, $price, $full] = $got;
    return keepers_took($u, $p, $item, $price, keepers_text(keepers_turn(keepers_words()['sold_at'], $p['id'], $day), $p) . ($full > $price ? ' You saved ' . money_formatter($full - $price) . '.' : ''));
}

/** The rest of a sale over the counter, once it is through: the tasks, the market, and wearing it. Returns the outcome. */
function keepers_took(int $userid, array $p, array $item, int $price, string $line): string
{
    progress_add($userid, 'shop_buy', 1);
    market_traded($item, $p['city'], 1);
    $now = backstage(fn (): string => shop_at_once($userid, (int)$item['itmid'])) ?? '';
    return "<div class='bought'>" . play_outcome('win', 'You bought 1 ' . e($item['itmname']), keepers_e($line), ['money' => -$price]) . $now . '</div>';
}

// ---- after a sale

/** What a purchase does to the row: the columns to set. */
function keepers_paid(array $k, array $item, int $qty, int $each, int $day, int $now): array
{
    $first = $k['buy_day'] !== $day;
    $slips = array_filter($k['slips'], fn (array $s): bool => $s[3] > $now - MCC_KEEPERS_BACK[1]);
    $slips[] = [(int)$item['itmid'], $qty, $each, $now];
    return ['likes' => $k['likes'] + ($first ? MCC_KEEPERS_BUY : 0), 'buy_day' => $day, 'days' => $k['days'] + ($first ? 1 : 0), 'slips' => array_values(array_slice($slips, -8))]
        + ($first ? ['mem' => keepers_note($k, 'buy', $day, $item['itmname'])] : []);
}

/** Something was bought off the shelf (Shops.php). Returns what they say as they hand it over, or ''. */
function keepers_bought(int $userid, int $shop, array $item, int $qty, int $each, ?int $now = null): string
{
    global $db;
    $s = keepers_on() ? (keepers_shops()[$shop] ?? null) : null;
    if ($s === null) {
        return '';
    }
    $now ??= time();
    $day = keepers_day($now);
    $p = keepers_of($s, keepers_kind([$item['itmtypename'] ?? '']));
    if (!keepers_in($p, $now)) {                              // the one minding the shop will not remember, but the slip is good
        keepers_change($userid, $shop, fn (array $k): array => ['slips' => keepers_paid($k, $item, $qty, $each, $day, $now)['slips']]);
        return '';
    }
    $word = keepers_friend_word($userid, $p);
    $first = false;
    $k = keepers_change($userid, $shop, function (array $k) use ($item, $qty, $each, $day, $now, $word, &$first): array {
        $first = $k['buy_day'] !== $day;
        $set = keepers_paid($k, $item, $qty, $each, $day, $now);
        $set['likes'] += $k['days'] === 0 && $word !== null ? 5 : 0;
        return $set;
    });
    if ($first && $p['soul'] !== '') {
        souls_nudge($userid, $p['soul'], 1);
    }
    if (keepers_barred($k, $now)) {
        return keepers_e(keepers_text('Your change is put down on the counter, a good long way from your hand.', $p));
    }
    $w = keepers_words();
    return keepers_e(keepers_text(match (true) {
        $first && $word !== null && $k['days'] === 1 => '"' . ucfirst($word['short']) . ' speaks well of you," says {short}. "We will see."',
        $qty >= 20 => $w['crate'][$day % count($w['crate'])],
        $each >= 20000 && $item['itmtypename'] !== null => $w['dearest'][$day % count($w['dearest'])],
        default => keepers_turn([...$p['thanks'], ...$w['thanks']], $p['id'] . 't', $day),
    }, $p));
}

/** A friend of theirs in the city where this player is a regular already, or null. */
function keepers_friend_word(int $userid, array $p): ?array
{
    global $db;
    $friends = keepers_friends($p);
    $rows = !$friends ? [] : $db->all('SELECT `shop` FROM `v4_keepers_known` WHERE `userid` = ? AND `likes` >= ? AND `days` >= ? AND `shop` IN (' . implode(', ', array_map(intval(...), array_keys($friends))) . ') LIMIT 1', [$userid, ...MCC_KEEPERS_REGULAR]);
    return $rows ? $friends[(int)$rows[0]['shop']] : null;
}

/** The ones in the same city that are friends with them, either way about: [shop => person]. */
function keepers_friends(array $p): array
{
    return array_filter(keepers_city($p['city']), fn (array $o): bool => $o['id'] !== $p['id'] && (($p['of'][$o['id']][0] ?? '') === '+' || ($o['of'][$p['id']][0] ?? '') === '+'));
}

// ---- bringing something back

/** What could be brought back now: [slip number => [item row, how many at most, price of one]]. */
function keepers_slips(int $userid, array $p, array $k, ?int $now = null): array
{
    global $db;
    $now ??= time();
    $slips = array_filter($k['slips'], fn (array $s): bool => $s[3] > $now - MCC_KEEPERS_BACK[1] && $s[3] <= $now && $s[1] > 0);
    if (!$slips || $k['back_day'] === keepers_day($now)) {
        return [];
    }
    $ids = array_values(array_unique(array_map(intval(...), array_column($slips, 0))));
    $have = array_column($db->all('SELECT i.*, t.`itmtypename`, SUM(v.`inv_qty`) AS `held` FROM `inventory` AS v INNER JOIN `items` AS i ON i.`itmid` = v.`inv_itemid` LEFT JOIN `itemtypes` AS t ON t.`itmtypeid` = i.`itmtype`
        WHERE v.`inv_userid` = ? AND v.`inv_itemid` IN (' . implode(', ', $ids) . ') GROUP BY i.`itmid`', [$userid]), null, 'itmid');
    $out = [];
    foreach ($slips as $n => [$id, $qty, $each]) {
        if (isset($have[$id]) && kit_starred($userid, (int)$id) === null) {
            $out[$n] = [$have[$id], min($qty, (int)$have[$id]['held'], MCC_KEEPERS_BACK[2]), intdiv($each * MCC_KEEPERS_BACK[0], 100)];
        }
    }
    return $out;
}

/** Bring something back. $slip and $quoted are what the player was shown. */
function keepers_return(array $ir, array $p, int $slip, int $qty, int $quoted, ?int $now = null): string
{
    global $db;
    $now ??= time();
    $day = keepers_day($now);
    $u = (int)$ir['userid'];
    if (!keepers_in($p, $now)) {
        return play_outcome('info', 'Not today', 'Whoever minds the shop is not allowed to open the till backwards. Come back tomorrow.');
    }
    $got = null;
    $ok = $db->attempt(function () use ($u, $p, $slip, $qty, $quoted, $now, $day, &$got): bool {
        $got = null;
        return keepers_change($u, $p['shop'], function (array $k) use ($u, $p, $slip, $qty, $quoted, $now, $day, &$got): ?array {
            $s = keepers_slips($u, $p, $k, $now)[$slip] ?? null;
            if ($s === null || $qty < 1 || $qty > $s[1] || $quoted !== $s[2] || keepers_barred($k, $now) || !item_take($u, (int)$s[0]['itmid'], $qty)) {
                return null;
            }
            wallet_give($u, 'money', $s[2] * $qty);
            $k['slips'][$slip][1] -= $qty;
            $got = [$s[0], $s[2] * $qty];
            return ['back_day' => $day, 'slips' => array_values(array_filter($k['slips'], fn (array $x): bool => $x[1] > 0)), 'likes' => $k['likes'] - 1, 'mem' => keepers_note($k, 'back', $day, $s[0]['itmname'])];
        }) !== null;
    });
    if (!$ok || $got === null) {
        return play_outcome('info', 'It stays yours', 'Things can be brought back within a day, once a day in each shop, if you still have them and there is no star on them.');
    }
    market_traded($got[0], $p['city'], -$qty);
    return play_outcome('info', 'You brought back ' . ($qty > 1 ? $qty . ' ' : 'the ') . e($got[0]['itmname']), keepers_e(keepers_text(keepers_turn(keepers_words()['back'], $p['id'], $day), $p)), ['money' => $got[1]]);
}

// ---- under the counter

/** What is kept by for a regular this week, or null: something of the sort they sell, that is on sale in another shop in a city this player may go to. */
function keepers_kept(int $userid, int $level, array $p, ?int $now = null): ?array
{
    global $db;
    $shelf = $db->row('SELECT MAX(i.`itmbuyprice`) AS `dearest`, GROUP_CONCAT(DISTINCT i.`itmtype`) AS `types` FROM `shopitems` AS si INNER JOIN `items` AS i ON i.`itmid` = si.`sitemITEMID` WHERE si.`sitemSHOP` = ? AND i.`itmbuyable` = 1', [$p['shop']]);
    $types = array_filter(array_map(intval(...), explode(',', (string)($shelf['types'] ?? ''))));
    if (!$types) {
        return null;
    }
    $all = $db->all('SELECT i.`itmid` FROM `items` AS i WHERE i.`itmbuyable` = 1 AND i.`itmbuyprice` > 0 AND i.`itmbuyprice` <= ? AND i.`itmbuyprice` > i.`itmsellprice` AND i.`itmtype` IN (' . implode(', ', $types) . ')
        AND EXISTS (SELECT 1 FROM `shopitems` AS si INNER JOIN `shops` AS s ON s.`shopID` = si.`sitemSHOP` INNER JOIN `cities` AS c ON c.`cityid` = s.`shopLOCATION` WHERE si.`sitemITEMID` = i.`itmid` AND s.`shopLOCATION` <> ? AND c.`cityminlevel` <= ?)
        AND NOT EXISTS (SELECT 1 FROM `shopitems` AS o INNER JOIN `shops` AS os ON os.`shopID` = o.`sitemSHOP` WHERE o.`sitemITEMID` = i.`itmid` AND os.`shopLOCATION` = ?) ORDER BY i.`itmid`',
        [(int)$shelf['dearest'] * MCC_KEEPERS_KEPT_DEAR, $p['city'], $level, $p['city']]);
    if (!$all) {
        return null;
    }
    $r = keepers_dice("kept|{$userid}|{$p['shop']}|" . keepers_week($now));
    $r(0, 9);
    return $db->row('SELECT i.*, t.`itmtypename` FROM `items` AS i LEFT JOIN `itemtypes` AS t ON t.`itmtypeid` = i.`itmtype` WHERE i.`itmid` = ?', [(int)$all[$r(0, count($all) - 1)]['itmid']]);
}

function keepers_kept_buy(array $ir, array $p, int $quoted, ?int $now = null): string
{
    global $db;
    $now ??= time();
    [$day, $week, $u] = [keepers_day($now), keepers_week($now), (int)$ir['userid']];
    $item = keepers_in($p, $now) ? keepers_kept($u, (int)$ir['level'], $p, $now) : null;
    if ($item === null) {
        return play_outcome('info', 'Nothing kept by', 'There is nothing under the counter for you this week.');
    }
    $price = market_buy_price($item, $p['city'], $u);
    if ($quoted !== $price) {
        return play_outcome('info', 'The price has moved', 'It is ' . money_formatter($price) . ' now. Nothing was bought.');
    }
    $why = '';
    $ok = $db->attempt(function () use ($u, $p, $item, $price, $day, $week, $now, $ir, &$why): bool {
        $why = 'There is nothing under the counter for you this week.';
        return keepers_change($u, $p['shop'], function (array $k) use ($u, $item, $price, $day, $week, $now, $ir, &$why): ?array {
            if (!keepers_regular($k) || keepers_barred($k, $now) || $k['kept_week'] === $week) {
                return null;
            }
            if (!wallet_take($u, 'money', $price)) {
                $why = 'That comes to ' . money_formatter($price) . ', and you do not have it on you. It will still be there: it is yours for the week.';
                return null;
            }
            item_add($u, (int)$item['itmid'], 1);
            trade_log('itembuylogs', [$u, $item['itmid'], $price, 1, $now, "{$ir['username']} bought 1 {$item['itmname']}(s) for {$price}, from under the counter"]);
            return ['kept_week' => $week] + keepers_paid($k, $item, 1, $price, $day, $now);
        }) !== null;
    });
    return $ok ? keepers_took($u, $p, $item, $price, keepers_text('"You did not get that here," says {short}. "You got it from a friend."', $p)) : play_outcome('info', 'Not sold', $why);
}

// ---- up a sleeve

/** What will fit: the small things on the shelf. */
function keepers_small(array $goods, int $level): array
{
    $most = days_share(MCC_KEEPERS_SLEEVE[0], $level);
    return array_filter($goods, fn (array $i): bool => (int)$i['itmbuyable'] === 1 && (int)$i['itmbuyprice'] > 0 && (int)$i['itmbuyprice'] <= $most);
}

function keepers_nerve(array $ir): int
{
    return max(1, (int)ceil((int)$ir['maxbrave'] * MCC_KEEPERS_SLEEVE[1] / 100));
}

/** The room as it is for this player today: ['ways' => three moments to choose from, 'safe' => the one that will come, 'clues' => what gives away that the others will not]. */
function keepers_room(int $userid, array $p, int $day): array
{
    $all = keepers_words()['moments'];
    $r = keepers_dice("room|{$userid}|{$p['shop']}|{$day}");
    $r(0, 9);
    $keys = array_keys($all);
    for ($i = count($keys) - 1; $i > 0; $i--) {
        $j = $r(0, $i);
        [$keys[$i], $keys[$j]] = [$keys[$j], $keys[$i]];
    }
    $ways = array_slice($keys, 0, 3);
    $safe = $ways[$r(0, 2)];
    $clues = [];
    foreach ($ways as $w) {
        if ($w !== $safe) {
            $clues[] = $all[$w][1][$r(0, count($all[$w][1]) - 1)];
        }
    }
    return ['ways' => $ways, 'safe' => $safe, 'clues' => $clues];
}

/** Try it. $stock is what, $when is which moment. */
function keepers_pocket(array $ir, array $p, int $stock, string $when, ?int $now = null): string
{
    global $db;
    $now ??= time();
    [$day, $u] = [keepers_day($now), (int)$ir['userid']];
    $item = keepers_stock($p['shop'], $stock);
    $room = keepers_room($u, $p, $day);
    if ($item === null || !keepers_small([$item], (int)$ir['level']) || !in_array($when, $room['ways'], true)) {
        return play_outcome('info', 'Not that', 'It has to be something small that is on the shelf, and one of the moments that you can see coming.');
    }
    if (!keepers_in($p, $now)) {
        return play_outcome('info', 'Not today', 'Whoever minds the shop is so frightened of losing something that they have not blinked since nine.');
    }
    $why = '';
    $did = '';
    $ok = $db->attempt(function () use ($db, $u, $p, $item, $when, $room, $now, $day, $ir, &$why, &$did): bool {
        [$why, $did] = ['', ''];
        players_lock($u);
        $t = keepers_today($u, $day, true);
        if ($t['took_day'] === $day) {
            $why = 'You have done that once today, and your sleeves are being looked at.';
            return false;
        }
        if (!bar_spend($u, 'brave', keepers_nerve($ir))) {
            $why = 'You have not got the nerve for it. It takes ' . keepers_nerve($ir) . ' brave.';
            return false;
        }
        keepers_today_save(['took_day' => $day] + $t);
        return keepers_change($u, $p['shop'], function (array $k) use ($u, $item, $when, $room, $now, $day, &$why, &$did): ?array {
            if (keepers_barred($k, $now)) {
                $why = 'You are watched from the door to the shelf and back again. Not today.';
                return null;
            }
            $again = $k['stole'] > 0 && $k['stole'] >= $day - MCC_KEEPERS_SLEEVE[3];
            $did = $when !== $room['safe'] ? 'nabbed' : ($again ? 'missed' : 'took');
            if ($did === 'took') {
                item_add($u, (int)$item['itmid'], 1);
                return ['stole' => $day, 'mem' => keepers_note($k, 'short', $day, $item['itmname'])];
            }
            return ['likes' => $k['likes'] - 30, 'barred' => $now + MCC_KEEPERS_BARRED, 'mem' => keepers_note($k, $did === 'missed' ? 'thief' : 'caught', $day, $item['itmname'])];
        }) !== null;
    });
    if (!$ok) {
        return play_outcome('info', 'Not now', $why);
    }
    $w = keepers_words();
    $more = ['thing' => $item['itmname']];
    if ($did === 'took') {
        return play_outcome('win', 'You have a ' . e($item['itmname']) . ' up your sleeve', keepers_e(keepers_text(keepers_turn($w['pocketed'], $p['id'], $day), $p, $more)) . "<small class='felt'>It will be missed, some day soon. Do not try it twice in here.</small>");
    }
    backstage(function () use ($u, $p, $item): void {
        heat_add($u, MCC_KEEPERS_SLEEVE[2], 'were caught with a ' . $item['itmname'] . ' up your sleeve');
        foreach (array_keys(keepers_friends($p)) as $shop) {
            keepers_change($u, $shop, fn (array $k): array => ['likes' => $k['likes'] - 8]);
        }
        if ($p['soul'] !== '') {
            souls_nudge($u, $p['soul'], 0, -3, 5);
        }
    });
    return play_outcome('lose', $did === 'missed' ? 'It had been counted' : 'Caught', keepers_e(keepers_text($did === 'missed' ? '"That is two," says {short}. "I let the first one go, so as to be sure who it was."' : keepers_turn($w['nabbed'], $p['id'], $day), $p, $more))
        . "<small class='felt'>" . keepers_e(keepers_text('You will be served in here, and not spoken to, for three days. {Their} friends have heard, and so has the law.', $p)) . '</small>');
}
