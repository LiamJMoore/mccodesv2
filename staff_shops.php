<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

global $db, $h;
require_once('sglobals.php');
staff_need('manage_shops');
$action = in_str('action', 20, '', $_GET);
$cities = staff_options('cities', 'cityid', 'cityname');

/** Put an item on a shop's shelves. Null when it is there, or why not. */
function shop_stock(int $shop, int $item): ?string
{
    global $db;
    $why = null;
    $db->attempt(function () use ($db, $shop, $item, &$why): bool {
        $s = $db->row('SELECT `shopNAME` FROM `shops` WHERE `shopID` = ? FOR UPDATE', [$shop]);
        $i = $db->row('SELECT `itmname`, `itmbuyprice`, `itmsellprice`, `itmbuyable` FROM `items` WHERE `itmid` = ?', [$item]);
        if ($s === null || $i === null)
        {
            $why = 'There is no such shop or no such item.';
        }
        elseif ($db->value('SELECT `sitemID` FROM `shopitems` WHERE `sitemSHOP` = ? AND `sitemITEMID` = ? LIMIT 1', [$shop, $item]) !== null)
        {
            $why = "{$s['shopNAME']} already sells {$i['itmname']}.";
        }
        if ($why !== null)
        {
            return false;
        }
        $db->insert('shopitems', ['sitemSHOP' => $shop, 'sitemITEMID' => $item]);
        stafflog_add("Added item {$i['itmname']} [{$item}] to shop {$s['shopNAME']} [{$shop}]");
        return true;
    });
    return $why;
}

if ($action === 'newstock' || $action === 'delstock')
{
    $said = '';
    if (staff_sent('shop_stock', $said))
    {
        if ($action === 'newstock')
        {
            $why = shop_stock(in_int('shop', 0, $_POST), in_int('item', 0, $_POST));
            $said = $why === null ? staff_done('It is on the shelf.') : staff_error($why);
        }
        else
        {
            $line = in_int('line', 0, $_POST);
            $was = $db->row('SELECT s.`shopNAME`, i.`itmname` FROM `shopitems` AS si INNER JOIN `shops` AS s ON s.`shopID` = si.`sitemSHOP` LEFT JOIN `items` AS i ON i.`itmid` = si.`sitemITEMID` WHERE si.`sitemID` = ?', [$line]);
            if ($was !== null && $db->exec('DELETE FROM `shopitems` WHERE `sitemID` = ?', [$line]) === 1)
            {
                stafflog_add("Removed item {$was['itmname']} from shop {$was['shopNAME']}");
                $said = staff_done("{$was['shopNAME']} no longer sells {$was['itmname']}.");
            }
            else
            {
                $said = staff_error('It is not on the shelf any more.');
            }
        }
    }
    $token = request_csrf_code('shop_stock');
    $rows = [];
    foreach ($db->all('SELECT si.`sitemID`, s.`shopID`, s.`shopNAME`, i.`itmid`, i.`itmname`, i.`itmbuyprice`, i.`itmbuyable` FROM `shopitems` AS si INNER JOIN `shops` AS s ON s.`shopID` = si.`sitemSHOP` INNER JOIN `items` AS i ON i.`itmid` = si.`sitemITEMID`
        ORDER BY s.`shopNAME`, s.`shopID`, i.`itmname` LIMIT ' . MCC_STAFF_LIST) as $r)
    {
        $rows[] = [e($r['shopNAME']), e($r['itmname']), $r['itmbuyable'] ? money_formatter($r['itmbuyprice']) : 'Shown, not for sale', staff_button('staff_shops.php?action=delstock', 'shop_stock', 'Remove', ['line' => $r['sitemID']], 'ghost', $token)];
    }
    echo staff_page_head('Shop stock', 'Which shop sells what. The price belongs to the item.') . $said
        . staff_form('staff_shops.php?action=newstock', 'shop_stock', staff_select('Shop', 'shop', staff_options('shops', 'shopID', 'shopNAME'), in_int('shop')) . staff_select('Item', 'item', staff_options('items', 'itmid', 'itmname'), in_int('item')), 'Put it on the shelf', [], '', $token)
        . staff_table(['Shop', 'Item', 'Price', ''], $rows, 'Every shelf is bare.');
    $h->endpage();
    exit;
}
staff_records('staff_shops.php', $action, [
    'one' => 'shop', 'title' => 'Shops', 'table' => 'shops', 'key' => 'shopID', 'name' => 'shopNAME', 'order' => '`shopLOCATION`, `shopNAME`',
    'add' => 'newshop', 'edit' => 'editshop', 'delete' => 'delshop',
    'fields' => ['shopNAME' => ['Name', 'text'], 'shopDESCRIPTION' => ['Description', 'textarea'], 'shopLOCATION' => ['City', 'select', $cities]],
    'icon' => fn ($r) => ui_icon('cart', 30),
    'heads' => ['City', 'Description'],
    'cells' => fn ($r) => [e($cities[$r['shopLOCATION']] ?? 'Nowhere'), e($r['shopDESCRIPTION'])],
    'below' => fn ($r) => "<p><a href='staff_shops.php?action=newstock&amp;shop={$r['shopID']}'>What it sells</a></p>",
    'impact' => fn ($r) => 'Its ' . staff_count((int) $db->value('SELECT COUNT(*) FROM `shopitems` WHERE `sitemSHOP` = ?', [$r['shopID']]), 'line') . ' of stock go with it. Items that players own stay theirs.',
    'deleting' => function (array $r) use ($db): ?string {
        $db->run('DELETE FROM `shopitems` WHERE `sitemSHOP` = ?', [$r['shopID']]);
        return null;
    },
]);
$h->endpage();
