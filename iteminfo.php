<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

global $db, $ir, $userid, $h;
require_once('globals.php');
$id = in_int('ID', 0, $_GET);
$i = $id > 0 ? $db->row('SELECT i.*, t.`itmtypename` FROM `items` AS i LEFT JOIN `itemtypes` AS t ON i.`itmtype` = t.`itmtypeid` WHERE i.`itmid` = ?', [$id]) : null;
if ($i === null)
{
    page_stop('No such thing', 'Invalid item ID.', 'crate', 'inventory.php', 'Your bag');
}
$held = (int) $db->value('SELECT SUM(`inv_qty`) FROM `inventory` WHERE `inv_userid` = ? AND `inv_itemid` = ?', [$userid, $id], 0);
$worn = in_array($id, [(int) $ir['equip_primary'], (int) $ir['equip_secondary'], (int) $ir['equip_armor']], true);
$shops = $i['itmbuyable'] ? $db->all('SELECT s.`shopID`, s.`shopNAME`, s.`shopLOCATION`, c.`cityname` FROM `shopitems` AS si INNER JOIN `shops` AS s ON s.`shopID` = si.`sitemSHOP`
    LEFT JOIN `cities` AS c ON c.`cityid` = s.`shopLOCATION` WHERE si.`sitemITEMID` = ? ORDER BY s.`shopLOCATION` = ? DESC, s.`shopNAME` LIMIT 12', [$id, $ir['location']]) : [];
$offers = $db->all('SELECT `imPRICE`, `imCURRENCY`, `imQTY` FROM `itemmarket` WHERE `imITEM` = ? ORDER BY `imCURRENCY`, `imPRICE` LIMIT 1', [$id]);
$where = [];
foreach ($shops as $s)
{
    $where[] = (int) $s['shopLOCATION'] === (int) $ir['location'] ? "<a href='shops.php?shop={$s['shopID']}'>" . e($s['shopNAME']) . '</a>, here' : e($s['shopNAME']) . ' in ' . e($s['cityname'] ?? 'a city off the map');
}
echo "<div class='thing'>" . item_icon($i, 128) . "<div><h3>" . e($i['itmname']) . "</h3>
<p class='lede'>" . e($i['itmdesc']) . "</p>" . secret_here('item', (string) $i['itmname']) . "
<dl class='facts'>
<div><dt>Kind</dt><dd>" . e($i['itmtypename'] ?? 'Other') . "</dd></div>
<div><dt>Shop price</dt><dd>" . ($i['itmbuyable'] && $i['itmbuyprice'] > 0 ? money_formatter($i['itmbuyprice']) : 'N/A') . "</dd></div>
<div><dt>Sells for</dt><dd>" . ($i['itmsellprice'] > 0 ? money_formatter($i['itmsellprice']) : 'N/A') . "</dd></div>
<div><dt>You have</dt><dd>" . number_format($held) . "</dd></div>
</dl>
<p>" . (item_does($i) ?: 'It does nothing by itself') . '.' . ($worn ? ' You are wearing one.' : '') . "</p>
<p>" . ($where ? 'Sold at ' . implode('; ', $where) . '.' : 'No shop sells it.') . "</p>
<p>" . ($offers ? 'On the market from ' . market_price((int) $offers[0]['imPRICE'], $offers[0]['imCURRENCY']) . ". <a href='itemmarket.php?q=" . urlencode($i['itmname']) . "'>See the offers</a>" : 'Nobody is selling one on the market.') . "</p>
</div></div>";
$h->endpage();
