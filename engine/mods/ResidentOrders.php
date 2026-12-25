<?php
declare(strict_types=1);

/**
 * LMCodes: what residents' money counts for, and what they put up buying orders for. ResidentTrade.php has their prices and Want.php the orders themselves.
 *
 * WHAT COUNTS. A player who sells to residents gains only what they pay above the shop's price: the shop would have given the rest. So that is what counts against the day's
 * limit (resident_cap), three times over, and never more than the whole sum nor less than a tenth of it. The gain from a day of selling is then a third of the
 * limit, except on things whose price is more than half as much again as the shop's: those count at the whole sum, as everything once did.
 *
 * WHAT THEY ASK FOR. Things shops do not have: first a few that somebody's first crimes bring home, then anything else they have a price for, and what is made at the
 * bench at a tenth over what it costs to make.
 */
const MCC_RESIDENT_MADE = 11;              // what they pay for a thing that is made: this many tenths of the cheapest way to make one...
const MCC_RESIDENT_MADE_TIMES = 5;         // ...and never more than this many times what a shop gives
const MCC_WANT_FIRST = 3;                  // things the first crimes bring home that somebody always has an order up for...
const MCC_WANT_FIRST_BRAVE = 14;           // ...from crimes that take this much brave at most
const MCC_WANT_CHEAP = 500;                // one of their other orders in three is for something under this

/** What $qty of a thing sold to a resident at $each counts for against the day's limit. $resale: what a shop gives for one. */
function resident_charge(int $each, int $resale, int $qty): int
{
    return min($qty * $each, max(3 * $qty * max(0, $each - $resale), (int)ceil($qty * $each / 10)));
}

/** The same sum for one of them, as SQL. Signed, or a price under the shop's would be an enormous one. */
function resident_charge_sql(string $each, string $resale): string
{
    return "LEAST({$each}, GREATEST(3 * (CAST({$each} AS SIGNED) - CAST({$resale} AS SIGNED)), CEIL({$each} / 10)))";
}

/** How many of a thing at this price still fit into $room. */
function resident_takes(int $room, int $each, int $resale): int
{
    if ($room < 1 || $each < 1) {
        return 0;
    }
    $some = intdiv(10 * $room, $each);
    return max(intdiv($room, $each), $each > $resale ? min($some, intdiv($room, 3 * ($each - $resale))) : $some);
}

/** Work out `made` for resident_prices(). $out: its prices, $items: every item, with `shop`, $recipes: every recipe, with its `parts`. */
function resident_prices_made(array $out, array $items, array $recipes): array
{
    global $db;
    $found = array_flip(array_map('intval', array_column($db->all('SELECT DISTINCT `crimeSUCCESSITEM` AS `item` FROM `crimes` WHERE `crimeSUCCESSITEM` > 0'), 'item')));
    $make = [];                             // item => [the least one costs to make, the level it takes]
    $cost = function (int $id) use (&$make, $items, $out): int {
        $i = $items[$id] ?? null;
        $ways = array_filter([$i !== null && (int)$i['shop'] === 1 && (int)$i['itmbuyable'] === 1 ? (int)$i['itmbuyprice'] : 0, $out[$id]['ask'] ?? 0, $make[$id][0] ?? 0]);
        return $ways ? min($ways) : max(0, (int)($i['itmsellprice'] ?? 0));      // found, not bought: what they give up by not selling it
    };
    for ($again = 0; $again < 4; $again++) {                                       // a part may be made of parts that are made
        foreach ($recipes as $r) {
            if ((int)$r['enabled'] !== 1 || empty($r['parts'])) {
                continue;
            }
            $sum = (int)$r['cost'];
            foreach ($r['parts'] as $id => $q) {
                $sum += $cost($id) * $q;
            }
            $id = (int)$r['result_item'];
            $one = (int)ceil($sum / max(1, (int)$r['result_qty']));
            if (!isset($make[$id]) || $one < $make[$id][0]) {
                $make[$id] = [$one, (int)$r['min_level']];
            }
        }
    }
    foreach ($out as $id => $p) {
        $out[$id]['made'] = 0;
        if (!isset($make[$id]) || $p['bid'] < 1 || $p['ask'] > 0 || (int)$items[$id]['shop'] === 1 || isset($found[$id])) {
            continue;                       // what a crime brings home costs nothing to make, so the ordinary price does for it
        }
        $pay = intdiv($make[$id][0] * MCC_RESIDENT_MADE + 9, 10);
        if ($pay > $p['bid'] && $pay <= resident_cap($make[$id][1] + 10) && $pay <= MCC_RESIDENT_MADE_TIMES * (int)$items[$id]['itmsellprice']) {
            $out[$id]['made'] = $pay;
        }
    }
    return $out;
}

/** What a resident with this much money puts up an order for: ['item', 'give', 'made'], or null. */
function resident_order_pick(int $money): ?array
{
    global $db;
    $free = "NOT EXISTS (SELECT 1 FROM `v4_wants` AS `w` WHERE `w`.`item` = `p`.`item` AND `w`.`state` = 'open')";
    // a newcomer's first find has a buyer with a name, whatever else is on the board
    $p = $db->row("SELECT `p`.`item`, `p`.`bid` AS `give`, 0 AS `made` FROM (SELECT `c`.`crimeSUCCESSITEM` AS `item`, `f`.`bid`, MIN(`c`.`crimeBRAVE`) AS `brave` FROM `crimes` AS `c` INNER JOIN `v4_resident_prices` AS `f` ON `f`.`item` = `c`.`crimeSUCCESSITEM` AND `f`.`bid` > 0
        WHERE `c`.`crimeBRAVE` BETWEEN 1 AND " . MCC_WANT_FIRST_BRAVE . ' GROUP BY `c`.`crimeSUCCESSITEM`, `f`.`bid` ORDER BY `brave`, `item` LIMIT ' . MCC_WANT_FIRST . ") AS `p` WHERE `p`.`bid` <= ? AND {$free} ORDER BY `p`.`brave`, `p`.`item` LIMIT 1", [intdiv($money, 2)]);
    if ($p !== null) {
        return $p;
    }
    $any = [max(1, intdiv($money, 200)), intdiv($money, 2)];
    foreach (random_int(1, 3) === 1 ? [[1, min(MCC_WANT_CHEAP - 1, intdiv($money, 2))], $any] : [$any] as $between) {
        // what people have to make comes up a little more often than its share: there is no other buyer for it
        $p = $db->row("SELECT `p`.`item`, GREATEST(`p`.`bid`, `p`.`made`) AS `give`, `p`.`made` FROM `v4_resident_prices` AS `p` WHERE `p`.`ask` = 0 AND `p`.`bid` > 0 AND GREATEST(`p`.`bid`, `p`.`made`) BETWEEN ? AND ? AND {$free}
            ORDER BY RAND() * IF(`p`.`made` > 0, 0.5, 1) LIMIT 1", $between);
        if ($p !== null) {
            return $p;
        }
    }
    return null;
}

/** For a page about one thing that nobody has an order up for: the most a resident would give this player for one at the market today, if nothing has been sold to them yet. '' when they do not want it. One query, and it writes nothing. */
function resident_gives(int $item, int $level): string
{
    global $db;
    $p = $db->row('SELECT `p`.`bid`, `i`.`itmsellprice` FROM `v4_resident_prices` AS `p` INNER JOIN `items` AS `i` ON `i`.`itmid` = `p`.`item` WHERE `p`.`item` = ? AND `p`.`bid` > 0 AND EXISTS (SELECT 1 FROM `v4_residents` WHERE `state` = 1)', [$item]);
    if ($p === null) {
        return '';
    }
    $cap = resident_cap($level);
    $sell = (int)$p['itmsellprice'];
    $most = min((int)$p['bid'], max($cap, min($sell + intdiv($cap, 3), 10 * $cap)));
    return $most <= $sell ? '' : "<p class='gives'>Residents give up to " . money_formatter($most) . ' for this at the item market.</p>';
}
