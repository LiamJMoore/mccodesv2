<?php
declare(strict_types=1);

/** The city's shops: buying from the shelf, the street of shop fronts and the inside of each. Who is behind each counter is in Keepers.php. */

/** Awning colours; a shop's number picks one, so each keeps its own. */
const MCC_AWNINGS = ['#A8443D', '#2F6F5E', '#3F5F8C', '#8A6A24', '#6B4A7E', '#8C4F2C'];

/** Buy $qty of one line of a shop's stock. $quoted is the price the player was shown: if it has gone up since, nothing is bought. Returns the outcome to show. */
function shop_buy(int $userid, int $stock_id, int $qty, int $quoted = 0): string
{
    global $db, $ir;
    $i = $db->row('SELECT i.`itmid`, i.`itmname`, i.`itmbuyprice`, i.`itmsellprice`, i.`itmbuyable`, i.`weapon`, i.`armor`, t.`itmtypename`, s.`shopID`, s.`shopLOCATION` FROM `shopitems` AS si INNER JOIN `shops` AS s ON si.`sitemSHOP` = s.`shopID`
        INNER JOIN `items` AS i ON si.`sitemITEMID` = i.`itmid` LEFT JOIN `itemtypes` AS t ON t.`itmtypeid` = i.`itmtype` WHERE si.`sitemID` = ?', [$stock_id]);
    if ($i === null) {
        return play_outcome('info', 'Not on the shelf', 'Invalid item ID. They may have stopped selling it.');
    }
    if (!$i['itmbuyable'] || $i['itmbuyprice'] < 0) {
        return play_outcome('info', 'Display only', "This item can't be bought!");
    }
    if ((int)$i['shopLOCATION'] !== (int)$ir['location']) {
        return play_outcome('info', 'Wrong city', "You can't buy items from other cities.");
    }
    if ($qty < 1 || $qty > MCC_ITEM_MOST) {
        return play_outcome('info', 'How many?', 'Say how many you want, up to ' . number_format(MCC_ITEM_MOST) . ' at a time.');
    }
    $city = (int)$ir['location'];
    $each = market_buy_price($i, $city, $userid);       // the listed price, moved by the city (LivingMarket.php)
    if ($quoted > 0 && $each > $quoted) {
        return play_outcome('info', 'The price has just gone up', 'From ' . money_formatter($quoted) . ' to ' . money_formatter($each) . '. Nothing was bought.');
    }
    $price = $each * $qty;
    if (!$db->attempt(function () use ($userid, $i, $qty, $price, $ir): bool {
        players_lock($userid);
        if (!wallet_take($userid, 'money', $price)) {
            return false;
        }
        item_add($userid, (int)$i['itmid'], $qty);
        trade_log('itembuylogs', [$userid, $i['itmid'], $price, $qty, time(), "{$ir['username']} bought {$qty} {$i['itmname']}(s) for {$price}"]);
        return true;
    })) {
        return play_outcome('info', 'Not enough on you', "You don't have enough money to buy {$qty} " . e($i['itmname']) . '. That comes to ' . money_formatter($price) . '.');
    }
    progress_add($userid, 'shop_buy', $qty);
    market_traded($i, $city, $qty);
    $kit = (int)$i['weapon'] > 0 || (int)$i['armor'] > 0;
    $now = backstage(fn (): string => shop_at_once($userid, (int)$i['itmid'])) ?? '';
    $word = (string)backstage(fn (): string => keepers_bought($userid, (int)$i['shopID'], $i, $qty, $each));
    return "<div class='bought'>" . play_outcome('win', "You bought {$qty} " . e($i['itmname']), ($word !== '' ? $word . '</p><p>' : '') . ($kit ? "It does nothing in your bag. <a href='inventory.php'>Put it on</a>." : "It is in your <a href='inventory.php'>bag</a>."), ['money' => -$price]) . $now . '</div>';
}

/** What can be done at once with something just bought: wear it, with how it compares with what is worn, or use one. '' when there is nothing. */
function shop_at_once(int $userid, int $item): string
{
    global $db;
    $it = bag_stack($userid, (int)$db->value('SELECT `inv_id` FROM `inventory` WHERE `inv_userid` = ? AND `inv_itemid` = ? ORDER BY `inv_id` LIMIT 1', [$userid, $item], 0));
    if ($it === null) {
        return '';
    }
    $id = (int)$it['inv_id'];
    if ((int)$it['weapon'] <= 0 && (int)$it['armor'] <= 0) {
        return item_effects($it) ? play_form("itemuse.php?ID={$id}", 'bag', '<button>Use one</button><span>' . item_does($it) . '</span>', [], 'at-once') : '';
    }
    if (($big = family_too_big($userid, $it)) !== null) {
        return "<p class='at-once'>" . e($big) . '</p>';
    }
    $me    = kit_me($userid);
    $slot  = (int)$it['weapon'] > 0 ? 'equip_primary' : 'equip_armor';
    $worn  = $me['gear'][$slot];
    if ((int)($worn['itmid'] ?? 0) === $item) {
        return "<p class='at-once'>You are " . ($slot === 'equip_armor' ? 'wearing' : 'carrying') . ' one of these already.</p>';
    }
    $new   = kit_change($me, $slot, $it);
    $words = 'Wear it now';
    if ($slot === 'equip_primary') {
        $words = 'Carry it now';
        if ($worn !== null && $new['better'] <= 0 && $me['gear']['equip_secondary'] === null) {          // no better than the first, and nothing in the other hand
            [$slot, $worn, $words] = ['equip_secondary', null, 'Carry it as your second'];
            $new = kit_change($me, $slot, $it);
        }
    }
    return play_form(($slot === 'equip_armor' ? 'equip_armor' : 'equip_weapon') . ".php?ID={$id}", 'bag', "<button>{$words}</button><span>" . kit_change_html($new) . '<small>' . ($worn !== null ? 'Instead of ' . e($worn['itmname']) : ($slot === 'equip_armor' ? 'You wear no armour' : 'That hand is empty')) . '</small></span>', ['type' => $slot], 'at-once');
}

/** The shop a line of stock belongs to, or 0. */
function shop_of_stock(int $stock_id): int
{
    global $db;
    return (int)$db->value('SELECT `sitemSHOP` FROM `shopitems` WHERE `sitemID` = ?', [$stock_id], 0);
}

/** A drawn shop front: an awning in the shop's colour over a lit window. */
function shop_front(int $id): string
{
    $c = MCC_AWNINGS[$id % count(MCC_AWNINGS)];
    $o = "<svg class='front' viewBox='0 0 120 64' aria-hidden='true'><rect x='6' y='20' width='108' height='44' fill='#0E0E10'/><rect x='14' y='30' width='60' height='26' fill='#E3B53A' opacity='.85'/><rect x='82' y='28' width='24' height='36' fill='#2A2118'/><circle cx='101' cy='47' r='1.8' fill='#E3B53A'/>";
    for ($n = 0; $n < 3; $n++) {
        $h = 8 + ($id * 7 + $n * 5) % 13;
        $o .= "<rect x='" . (20 + $n * 18) . "' y='" . (56 - $h) . "' width='11' height='{$h}' fill='#14100A'/>";
    }
    for ($n = 0; $n < 10; $n++) {
        $x = $n * 12;
        $o .= "<path d='M{$x} 6h12v16a6 6 0 01-12 0z' fill='" . ($n % 2 ? '#E9E2CF' : $c) . "'/>";
    }
    return $o . '</svg>';
}

/** The street, or with $shop the inside of one. $do is what is being done at the counter, and $told what came of it (KeepersView.php). */
function shop_page(int $shop, string $said = '', string $do = '', string $told = ''): void
{
    global $db, $ir;
    if (ui_here() !== 'shops.php') {
        echo "<link href='" . ui_file('css/page/shops.css') . "' rel='stylesheet' />";
    }
    $s = $shop > 0 ? $db->row('SELECT * FROM `shops` WHERE `shopID` = ?', [$shop]) : null;
    if ($s === null || (int)$s['shopLOCATION'] !== (int)$ir['location']) {
        if ($shop > 0 && $said === '') {
            $told = '';
            $said = play_outcome('info', 'Not on this street', $s === null ? 'You are trying to access an invalid shop!' : 'You are trying to access a shop in another city!');
        }
        $all = $db->all('SELECT s.`shopID`, s.`shopNAME`, s.`shopDESCRIPTION`, COUNT(si.`sitemID`) AS lines_held, COALESCE(SUM(i.`weapon` > 0), 0) AS arms, COALESCE(SUM(i.`armor` > 0), 0) AS armour FROM `shops` AS s LEFT JOIN `shopitems` AS si ON si.`sitemSHOP` = s.`shopID` LEFT JOIN `items` AS i ON i.`itmid` = si.`sitemITEMID` WHERE s.`shopLOCATION` = ? GROUP BY s.`shopID` ORDER BY s.`shopNAME`', [$ir['location']]);
        echo "<h3>Shops</h3><p class='lede'>What is open in " . e(city_name((int)$ir['location'])) . ".</p>{$said}";
        if (!$all) {
            echo "<p>Every shutter on the street is down. Try another city, or the <a href='itemmarket.php'>item market</a>.</p>";
            return;
        }
        $minds = keepers_on() ? backstage(fn (): array => keepers_street((int)$ir['userid'], (int)$ir['location'])) ?? [] : [];
        echo "<ul class='street'>";
        foreach ($all as $r) {
            echo "<li><a href='shops.php?shop={$r['shopID']}'>" . shop_front((int)$r['shopID']) . '<b>' . e($r['shopNAME']) . '</b></a>' . ($minds[(int)$r['shopID']] ?? '') . '<p>' . e($r['shopDESCRIPTION']) . "</p><small class='quiet'>" . ($r['arms'] > 0 ? '<b>' . ($r['armour'] > 0 ? 'Weapons and armour' : 'Weapons') . '</b>, ' : ($r['armour'] > 0 ? '<b>Armour</b>, ' : '')) . ($r['lines_held'] == 1 ? '1 thing' : $r['lines_held'] . ' things') . ' on the shelves</small></li>';
        }
        echo '</ul>' . ($minds[''] ?? '');
        return;
    }
    $goods = $db->all('SELECT si.`sitemID`, i.*, t.`itmtypename` FROM `shopitems` AS si INNER JOIN `items` AS i ON si.`sitemITEMID` = i.`itmid` LEFT JOIN `itemtypes` AS t ON i.`itmtype` = t.`itmtypeid`
        WHERE si.`sitemSHOP` = ? ORDER BY t.`itmtypename`, i.`itmbuyprice`, i.`itmname`', [$shop]);
    $token = request_csrf_code('shop_buy');     // one token for this page, on every Buy form
    echo '<h3>' . e($s['shopNAME']) . "</h3><p class='lede'>" . e($s['shopDESCRIPTION']) . " <a href='shops.php'>Back to the street</a></p>{$said}";
    if (keepers_on()) {
        echo backstage(fn (): string => keepers_counter($ir, keepers_at($ir, $s, $goods), $do, $told, $token)) ?? $told;
    }
    if (!$goods) {
        echo '<p>The shelves are bare.</p>';
        return;
    }
    $type = null;
    foreach ($goods as $r) {
        if ($type !== $r['itmtypename']) {
            echo ($type === null ? '' : '</ul>') . '<h4>' . e($r['itmtypename'] ?? 'Everything else') . "</h4><ul class='shelf'>";
            $type = $r['itmtypename'];
        }
        $id = (int)$r['sitemID'];
        $for_sale = $r['itmbuyable'] && $r['itmbuyprice'] >= 0;
        $price = market_buy_price($r, (int)$ir['location'], (int)$ir['userid']);
        echo '<li>' . "<div class='stood'>" . item_icon($r, 84) . "<b class='price'>" . ($for_sale ? money_formatter($price) : 'Not for sale') . '</b>' . ($for_sale ? market_shop_note($r, (int)$ir['location'], (int)$ir['userid']) : '') . "</div><div class='under'><b><a href='iteminfo.php?ID={$r['itmid']}'>" . e($r['itmname']) . '</a></b><p>' . e($r['itmdesc']) . '</p>'
            . (item_does($r) ? '<p>' . item_does($r) . '</p>' : '')
            . ($for_sale ? play_form("itembuy.php?ID={$id}", 'shop_buy', "<input type='number' name='qty' id='qty{$id}' value='1' min='1' max='" . MCC_ITEM_MOST . "' inputmode='numeric' aria-label='How many " . e($r['itmname']) . "' /><button" . ($ir['money'] < $price ? " class='ghost'" : '') . '>Buy</button>', ['quoted' => $price], '', $token) : '')
            . '</div></li>';
    }
    echo "</ul><p class='quiet'>They buy too, for less. Sell from your <a href='inventory.php'>bag</a>.</p>";
}
