<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

// Buying, giving, listing and taking back are in engine/mods/Market.php.
global $db, $ir, $userid, $h;
require_once('globals.php');
$action = in_choice('action', ['buy', 'gift1', 'gift2', 'remove'], '', $_GET);
$id = in_int('ID', $action === 'gift2' ? in_int('ID', 0, $_POST) : 0, $_GET);
$sort = in_choice('sort', array_keys(MCC_MARKET_SORTS), 'item', $_GET);
$type = in_int('type', 0, $_GET);
$q = in_str('q', 60, '', $_GET);
$page = max(1, in_int('p', 1, $_GET));
$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action !== '')
{
    $qty = in_int('QTY', 0, $_POST);
    $said = !verify_csrf_code('market', in_str('verf', 64, '', $_POST)) ? play_expired() : match ($action)
    {
        'buy' => market_buy($userid, $id, $qty),
        'remove' => market_unlist($userid, $id),
        default => market_buy($userid, $id, $qty, in_str('user', 40, '', $_POST)),
    };
}

/** This page's address with some of its choices changed. What is at its usual setting is left out. */
$link = function (array $change) use ($sort, $type, $q, $page): string {
    $now = array_merge(['sort' => $sort, 'type' => $type, 'q' => $q, 'p' => $page], $change);
    $now = array_diff_assoc(array_map('strval', $now), ['sort' => 'item', 'type' => '0', 'q' => '', 'p' => '1']);
    return $now ? '&' . http_build_query($now) : '';
};
$to = fn (array $change): string => e('itemmarket.php' . preg_replace('/^&/', '?', $link($change)));
$token = request_csrf_code('market');
echo "<h3>Item market</h3><p class='lede'>Players, and the city's <a href='residents.php'>residents</a>, selling what they have. To sell something, open it in your <a href='inventory.php'>bag</a>.</p>{$said}";

/* one listing on its own: following a link to it, or giving it away */
$one = $id > 0 && in_array($action, ['buy', 'gift1', 'gift2'], true) ? market_listing($id) : null;
if ($one === null && $id > 0 && $said === '' && $action !== 'remove')
{
    echo play_outcome('info', 'Gone', 'Error, either this item does not exist, or it has already been bought.');
}
if ($one !== null)
{
    $gift = $action !== 'buy';
    $most = min((int) $one['imQTY'], MCC_ITEM_MOST);
    $fields = "<label>How many<input type='number' name='QTY' id='one-n' min='1' max='{$most}' value='1' inputmode='numeric' required /></label>";
    echo "<section class='one'>" . item_icon($one, 72) . "<div><h4>" . ($gift ? 'Give ' : 'Buy ') . "<a href='iteminfo.php?ID={$one['itmid']}'>" . e($one['itmname']) . '</a></h4><p>' . number_format($one['imQTY']) . ' available from ' . e($one['username']) . ' at <b>' . market_price((int) $one['imPRICE'], $one['imCURRENCY']) . '</b> each.</p>'
        . ((int) $one['imADDER'] === $userid ? '<p>This one is yours.</p>' : ($gift
            ? play_form("itemmarket.php?action=gift2&ID={$id}", 'market', "<label>Who gets it<input type='text' name='user' id='one-who' maxlength='40' placeholder='Name or ID' required /></label>{$fields}<button>Buy and send</button>", [], '', $token)
            : play_form("itemmarket.php?action=buy&ID={$id}", 'market', "{$fields}<button>Buy</button>", [], '', $token)))
        . "</div><a class='btn ghost' href='" . $to([]) . "'>Close</a></section>";
}

$where = '1 = 1';
$with = [];
if ($type > 0)
{
    $where .= ' AND i.`itmtype` = ?';
    $with[] = $type;
}
if ($q !== '')
{
    $where .= ' AND i.`itmname` LIKE ?';
    $with[] = '%' . addcslashes($q, '%_\\') . '%';
}
$from = "FROM `itemmarket` AS im INNER JOIN `items` AS i ON i.`itmid` = im.`imITEM` INNER JOIN `users` AS u ON u.`userid` = im.`imADDER` WHERE {$where}";
$total = (int) $db->value("SELECT COUNT(*) {$from}", $with);
$pages = max(1, (int) ceil($total / MCC_MARKET_PAGE));
$page = min($page, $pages);
$rows = $db->all("SELECT im.*, i.*, u.`username` {$from} ORDER BY " . MCC_MARKET_SORTS[$sort][1] . ', im.`imID` LIMIT ' . MCC_MARKET_PAGE . ' OFFSET ' . (($page - 1) * MCC_MARKET_PAGE), $with);
people_prime(array_column($rows, 'imADDER'));
$types = $db->all('SELECT t.`itmtypeid`, t.`itmtypename`, COUNT(*) AS n FROM `itemmarket` AS im INNER JOIN `items` AS i ON i.`itmid` = im.`imITEM` INNER JOIN `itemtypes` AS t ON t.`itmtypeid` = i.`itmtype` GROUP BY t.`itmtypeid` ORDER BY t.`itmtypename`');
$options = "<option value='0'>Everything</option>";
foreach ($types as $t)
{
    $options .= "<option value='{$t['itmtypeid']}'" . ((int) $t['itmtypeid'] === $type ? ' selected' : '') . '>' . e($t['itmtypename']) . " ({$t['n']})</option>";
}
$sorts = '';
foreach (MCC_MARKET_SORTS as $key => [$words])
{
    $sorts .= "<option value='{$key}'" . ($key === $sort ? ' selected' : '') . ">{$words}</option>";
}
echo "<form action='itemmarket.php' method='get' class='look'>
<label>Looking for<input type='search' name='q' maxlength='60' value='" . e($q) . "' /></label>
<label>Kind<select name='type'>{$options}</select></label>
<label>Sort by<select name='sort'>{$sorts}</select></label>
<button class='ghost'>Look</button></form>";
if (!$rows)
{
    echo '<p>' . ($q !== '' || $type > 0 ? "Nothing like that for sale. <a href='itemmarket.php'>See everything</a>" : 'Nobody is selling anything. The first one to list sets the price.') . '</p>';
    $h->endpage();
    exit;
}
$head = function (string $words, string $key, string $back = '') use ($sort, $to): string {
    $on = $sort === $key || $sort === $back;
    return "<th aria-sort='" . (!$on ? 'none' : ($sort === 'dear' ? 'descending' : 'ascending')) . "'><a href='" . $to(['sort' => $sort === $key && $back !== '' ? $back : $key, 'p' => 1]) . "'>{$words}" . ($on ? ($sort === 'dear' ? ' &darr;' : ' &uarr;') : '') . '</a></th>';
};
echo "<table class='table offers'><thead><tr>" . $head('Item', 'item') . $head('Seller', 'seller') . $head('Price each', 'price', 'dear') . '<th>Buy</th></tr></thead><tbody>';
foreach ($rows as $r)
{
    $lid = (int) $r['imID'];
    $mine = (int) $r['imADDER'] === $userid;
    $keep = $link([]);
    echo '<tr' . ($mine ? " class='mine'" : '') . "><td><div class='ware'>" . item_icon($r, 44) . "<div><b><a href='iteminfo.php?ID={$r['itmid']}'>" . e($r['itmname']) . '</a></b>' . ($r['imQTY'] > 1 ? ' <i>&times;' . number_format($r['imQTY']) . '</i>' : '') . '<small>' . item_does($r) . "</small></div></div></td>
<td class='who'>" . ($mine ? 'You' : "<a href='viewuser.php?u={$r['imADDER']}'>" . plate_name((int)$r['imADDER'], $r['username']) . '</a>') . "</td>
<td class='each'><b>" . market_price((int) $r['imPRICE'], $r['imCURRENCY']) . '</b>' . ($r['imQTY'] > 1 ? '<small>' . market_price((int) $r['imPRICE'] * (int) $r['imQTY'], $r['imCURRENCY']) . ' the lot</small>' : '') . '</td><td>'
        . ($mine ? play_form("itemmarket.php?action=remove&ID={$lid}{$keep}", 'market', "<button class='ghost'>Take back</button>", [], '', $token)
            : play_form("itemmarket.php?action=buy&ID={$lid}{$keep}", 'market', "<input type='number' name='QTY' id='n{$lid}' min='1' max='" . min((int) $r['imQTY'], MCC_ITEM_MOST) . "' value='1' inputmode='numeric' aria-label='How many " . e($r['itmname']) . "' /><button>Buy</button>", [], '', $token) . "<a class='gift' href='itemmarket.php?action=gift1&amp;ID={$lid}'>Give it to somebody</a>") . '</td></tr>';
}
echo '</tbody></table>';
if ($pages > 1)
{
    echo "<p class='pages'>" . ($page > 1 ? "<a class='btn ghost' href='" . $to(['p' => $page - 1]) . "'>Back</a>" : '') . " Page {$page} of {$pages} " . ($page < $pages ? "<a class='btn ghost' href='" . $to(['p' => $page + 1]) . "'>Next</a>" : '') . '</p>';
}
$h->endpage();
