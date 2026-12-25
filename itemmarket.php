<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

// Everything for sale in the city, and (?see=wanted) what people want to buy. Buying, giving, listing and taking back are in engine/mods/Market.php;
// buying orders are in Want.php and WantView.php; what things usually sell for is Sold.php.
global $db, $ir, $userid, $h;
require_once('globals.php');
$action = in_choice('action', ['buy', 'gift1', 'gift2', 'remove', 'want', 'fill', 'off'], '', $_GET);
$id = in_int('ID', $action === 'gift2' ? in_int('ID', 0, $_POST) : 0, $_GET);
$wanted = in_choice('see', ['wanted'], '', $_GET) === 'wanted' || in_array($action, ['want', 'fill', 'off'], true);
$sort = in_choice('sort', array_keys(MCC_MARKET_SORTS), 'item', $_GET);
$type = in_int('type', 0, $_GET);
$at = in_choice('at', array_keys(MCC_MARKET_PLACES), '', $_GET);
$q = in_str('q', 60, '', $_GET);
$who = folk_asked('who', 'all');
$page = max(1, min(100000, in_int('p', 1, $_GET)));
$item = in_int('item', 0, $_GET);
$said = '';
$typed = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action !== '')
{
    $qty = in_int('QTY', 0, $_POST);
    $typed = ['qty' => in_int('qty', 0, $_POST), 'price' => in_int('price', 0, $_POST), 'days' => in_int('days', 0, $_POST)];
    $said = !verify_csrf_code('market', in_str('verf', 64, '', $_POST)) ? play_expired() : match ($action)
    {
        'buy' => market_buy($userid, $id, $qty),
        'remove' => market_unlist($userid, $id),
        'want' => want_place($userid, $item, $typed['qty'], $typed['price'], $typed['days']),
        'fill' => want_fill($userid, $id, $qty),
        'off' => want_off($userid, $id),
        default => market_buy($userid, $id, $qty, in_str('user', 40, '', $_POST)),
    };
}

/** This page's address with some of its choices changed. What is at its usual setting is left out. */
$link = function (array $change) use ($sort, $type, $at, $q, $who, $page, $wanted): string {
    $now = array_merge(['see' => $wanted ? 'wanted' : '', 'who' => $who, 'sort' => $sort, 'type' => $type, 'at' => $at, 'q' => $q, 'p' => $page], $change);
    $now = array_diff_assoc(array_map('strval', $now), ['see' => '', 'who' => 'all', 'sort' => 'item', 'type' => '0', 'at' => '', 'q' => '', 'p' => '1']);
    return $now ? '&' . http_build_query($now) : '';
};
$to = fn (array $change): string => e('itemmarket.php' . preg_replace('/^&/', '?', $link($change)));
$token = request_csrf_code('market');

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
$from = 'FROM ' . market_everywhere($at) . " AS im INNER JOIN `items` AS i ON i.`itmid` = im.`imITEM` INNER JOIN `users` AS u ON u.`userid` = im.`imADDER` WHERE {$where}";
[$count, $values] = want_count($q, $type, $userid);
$both = $db->row("SELECT s.`n` AS `sale`, s.`npc` AS `sale_npc`, w.`n` AS `asks`, w.`npc` AS `asks_npc` FROM (SELECT COUNT(*) AS `n`, COALESCE(SUM(u.`user_level` = 0), 0) AS `npc` {$from}) AS s, ({$count}) AS w", [...$with, ...$values]);
$folk = fn (string $of): array => ['players' => (int) $both[$of] - (int) $both["{$of}_npc"], 'residents' => (int) $both["{$of}_npc"], 'all' => (int) $both[$of]];
$asks = $folk('asks')[$who];
$n = $folk($wanted ? 'asks' : 'sale');              // whose they are, for the choice of whom to see
$total = $n[$who];
$looked = $q !== '' || $type > 0;
$tab = fn (bool $on, array $change, string $words): string => "<a href='" . $to($change + ['p' => 1, 'sort' => 'item']) . "'" . ($on ? " class='on' aria-current='page'" : '') . ">{$words}</a>";
echo "<h3>Item market</h3>{$said}<nav class='tabs'>" . $tab(!$wanted, ['see' => ''], 'For sale') . $tab($wanted, ['see' => 'wanted', 'at' => ''], 'Wanted') . '</nav>';

$options = "<option value='0'>Everything</option>";
foreach ($db->all('SELECT `itmtypeid`, `itmtypename` FROM `itemtypes` ORDER BY `itmtypename`') as $t)
{
    $options .= "<option value='{$t['itmtypeid']}'" . ((int) $t['itmtypeid'] === $type ? ' selected' : '') . '>' . e($t['itmtypename']) . '</option>';
}
$pick = function (array $of, string $now): string {
    $out = '';
    foreach ($of as $key => $words)
    {
        $out .= "<option value='{$key}'" . ((string) $key === $now ? ' selected' : '') . ">{$words}</option>";
    }
    return $out;
};
$search = "<form action='itemmarket.php' method='get' class='look'>" . ($wanted ? "<input type='hidden' name='see' value='wanted' />" : '') . ($who === 'all' ? '' : "<input type='hidden' name='who' value='{$who}' />")
    . "<label>Looking for<input type='search' name='q' maxlength='60' value='" . e($q) . "' /></label><label>Kind<select name='type'>{$options}</select></label>"
    . ($wanted ? '' : "<label>Where<select name='at'>" . $pick(['' => 'Anywhere'] + MCC_MARKET_PLACES, $at) . "</select></label><label>Sort by<select name='sort'>" . $pick(array_map(fn (array $s): string => $s[0], MCC_MARKET_SORTS), $sort) . '</select></label>')
    . "<button class='ghost'>Look</button></form>" . ($n['residents'] > 0 || $who !== 'all' ? folk_tabs($who, fn (string $k): string => $to(['who' => $k, 'p' => 1]), $n) : '');
$turn = fn (int $page, int $pages): string => $pages < 2 ? '' : "<p class='pages'>" . ($page > 1 ? "<a class='btn ghost' href='" . $to(['p' => $page - 1]) . "'>Back</a>" : '') . " Page {$page} of {$pages} " . ($page < $pages ? "<a class='btn ghost' href='" . $to(['p' => $page + 1]) . "'>Next</a>" : '') . '</p>';

/* ---- what people want ---- */
if ($wanted)
{
    $thing = $item > 0 && !($action === 'want' && str_contains($said, 'Your order is up')) ? $db->row('SELECT i.*, (SELECT `money` FROM `users` WHERE `userid` = ?) AS `cash` FROM `items` AS i WHERE i.`itmid` = ?', [$userid, $item]) : null;
    // one order that was followed here from a bag or a thing's own page stands first
    $one = $id > 0 && $action === '' ? want_get($id) : null;
    $one = $one !== null && $one['state'] === 'open' && (int) $one['ends'] > time() && (int) $one['userid'] !== $userid ? $one : null;
    if ($one !== null)
    {
        $one['held'] = (int) $db->value('SELECT COALESCE(MAX(`inv_qty`), 0) FROM `inventory` WHERE `inv_userid` = ? AND `inv_itemid` = ?', [$userid, $one['itmid']]);
        $one['star'] = isset(kit_stars($userid)[(int) $one['itmid']]) ? 1 : 0;
    }
    elseif ($id > 0 && $action === '' && $db->value("SELECT 1 FROM `v4_wants` WHERE `id` = ? AND `userid` = ? AND `state` = 'open'", [$id, $userid]) === null)
    {
        echo play_outcome('info', 'That order has gone', 'Somebody brought the last of it, or it was called off. These are still up.');
    }
    $pages = max(1, (int) ceil($asks / MCC_WANT_PAGE));
    $page = min($page, $pages);
    $list = array_filter(want_list($q, $type, $userid, $page, $who), fn (array $w): bool => $one === null || (int) $w['id'] !== (int) $one['id']);
    $list = $one !== null ? [$one, ...$list] : $list;
    people_prime(array_column($list, 'userid'));
    $usual = sold_usual([...array_column($list, 'itmid'), (int) ($thing['itmid'] ?? 0)]);          // asked for together: the form's is then at hand
    echo ($thing !== null ? want_form($thing, $userid, (int) $thing['cash'], $token, $action === 'want' ? $typed : []) : '') . want_own(want_mine($userid), $token) . $search . ($thing === null ? want_choose($q, $type) : '');
    echo "<section class='board' id='board'><h4>" . ($looked ? 'Wanted, of those' : 'Wanted') . '</h4>';
    $people = 'From residents, who are played by the computer';
    if (!$list)
    {
        echo "<p class='bare'>" . ($who === 'players' && $n['residents'] > 0 ? "No player wants anything" . ($looked ? ' like that' : '') . " just now. <a href='" . $to(['who' => 'all', 'p' => 1]) . "'>See what residents want</a>" : ($looked ? "Nobody else wants anything like that. <a href='itemmarket.php?see=wanted'>See the whole board</a>" : 'The board is bare. The first order up gets everybody\'s attention.')) . '</p>';
    }
    else
    {
        echo ($who === 'all' && !real_person(reset($list)) ? "<h4 class='folk-then'>{$people}</h4>" : '') . '<ul>';
        $apart = real_apart('<ul>', $people);
        foreach ($list as $w)
        {
            echo $apart($w) . want_notice($w, $usual[(int) $w['itmid']], $token, $link([]));
        }
        echo '</ul>';
    }
    echo '</section>' . $turn($page, $pages);
    $h->endpage();
    exit;
}

/* ---- what is for sale ---- */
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
    echo "<section class='one'>" . item_icon($one, 72) . "<div><h4>" . ($gift ? 'Give ' : 'Buy ') . "<a href='iteminfo.php?ID={$one['itmid']}'>" . e($one['itmname']) . '</a></h4><p>' . number_format($one['imQTY']) . ' available from ' . e($one['username']) . ' at <b>' . market_price((int) $one['imPRICE'], $one['imCURRENCY']) . '</b> each.</p>' . sold_hint(sold_of((int) $one['itmid']))
        . ((int) $one['imADDER'] === $userid ? '<p>This one is yours.</p>' : ($gift
            ? play_form("itemmarket.php?action=gift2&ID={$id}", 'market', "<label>Who gets it<input type='text' name='user' id='one-who' maxlength='40' placeholder='Name or ID' required /></label>{$fields}<button>Buy and send</button>", [], '', $token)
            : play_form("itemmarket.php?action=buy&ID={$id}", 'market', "{$fields}<button>Buy</button>", [], '', $token)))
        . "</div><a class='btn ghost' href='" . $to([]) . "'>Close</a></section>";
}
echo $search;
$foot = "<p class='quiet foot-say'>This is the market, the stalls and the auction house, all in one place. To sell something, open it in your <a href='inventory.php'>bag</a>.</p>" . resident_strip('market');
if ($asks > 0 && $looked)
{
    echo "<p class='also'>" . ($asks === 1 ? 'Somebody wants' : number_format($asks) . ' people want') . " to buy things like that. <a href='" . $to(['see' => 'wanted', 'at' => '', 'sort' => 'item', 'p' => 1]) . "'>See what they pay</a></p>";
}
$pages = max(1, (int) ceil($total / MCC_MARKET_PAGE));
$page = min($page, $pages);
$side = ['players' => ' AND u.`user_level` <> 0', 'residents' => ' AND u.`user_level` = 0'][$who] ?? '';
$rows = $db->all("SELECT im.*, i.*, u.`username`, u.`user_level` {$from}{$side} ORDER BY " . MCC_MARKET_SORTS[$sort][1] . ', im.`imID` LIMIT ' . MCC_MARKET_PAGE . ' OFFSET ' . (($page - 1) * MCC_MARKET_PAGE), $with);
if (!$rows)
{
    echo "<div class='none'><p>" . ($who === 'players' && $n['residents'] > 0 ? 'No player is selling anything' . ($looked || $at !== '' ? ' like that' : '') . " just now. <a href='" . $to(['who' => 'all', 'p' => 1]) . "'>See what residents have</a>" : ($looked || $at !== '' ? "Nothing like that for sale. <a href='itemmarket.php'>See everything</a>" : 'Nobody is selling anything. The first one to list sets the price.')) . '</p></div>' . ($q !== '' ? want_choose($q, $type) : '') . $foot;
    $h->endpage();
    exit;
}
people_prime(array_column($rows, 'imADDER'));
$usual = sold_usual(array_column($rows, 'itmid'));
$head = function (string $words, string $key, string $back = '') use ($sort, $to): string {
    $on = $sort === $key || $sort === $back;
    return "<th aria-sort='" . (!$on ? 'none' : ($sort === 'dear' ? 'descending' : 'ascending')) . "'><a href='" . $to(['sort' => $sort === $key && $back !== '' ? $back : $key, 'p' => 1]) . "'>{$words}" . ($on ? ($sort === 'dear' ? ' &darr;' : ' &uarr;') : '') . '</a></th>';
};
echo "<table class='table offers'><thead><tr>" . $head('Item', 'item') . $head('Seller', 'seller') . $head('Price each', 'price', 'dear') . '<th>Buy</th></tr></thead><tbody>';
$keep = $link([]);
$apart = $who === 'all' && in_array($sort, MCC_MARKET_APART, true);             // in these orders residents' things stand together at the end, and the list says so
foreach ($rows as $r)
{
    if ($apart && (int) $r['user_level'] === 0)
    {
        echo "<tr class='apart'><th colspan='4' scope='colgroup'>From residents, who are played by the computer</th></tr>";
        $apart = false;
    }
    $lid = (int) $r['imID'];
    $mine = (int) $r['imADDER'] === $userid;
    $currency = (int) $r['imCUR'] === 2 ? 'crystals' : 'money';
    $lot = $r['at'] === 'a';
    $vs = $currency === 'money' ? sold_against((int) $r['imPRICE'], $usual[(int) $r['itmid']]) : '';
    echo "<tr class='" . (real_person($r) ? 'real' : 'npc') . ($mine ? ' mine' : '') . "'" . "><td><div class='ware'>" . item_icon($r, 44) . "<div><b><a href='iteminfo.php?ID={$r['itmid']}'>" . e($r['itmname']) . '</a></b>' . ($r['imQTY'] > 1 ? ' <i>&times;' . number_format($r['imQTY']) . '</i>' : '') . '<small>' . item_does($r) . "</small></div></div></td>
<td class='who'>" . ($mine ? 'You' : "<a href='viewuser.php?u={$r['imADDER']}'>" . plate_name((int)$r['imADDER'], $r['username']) . '</a>') . ($r['at'] === 'm' ? '' : '<small>' . ($lot ? 'at auction' : ($mine ? 'at your stall' : 'at their stall')) . '</small>') . "</td>
<td class='each'><b>" . market_price((int) $r['imPRICE'], $currency) . '</b>' . ($lot ? '<small>the next bid, ' . time_left((int) $r['ends'] - time()) . ' left</small>' : ($r['imQTY'] > 1 ? '<small>' . market_price((int) $r['imPRICE'] * (int) $r['imQTY'], $currency) . ' the lot</small>' : '')) . ($vs !== '' ? "<small class='vs'>{$vs}</small>" : '') . '</td><td>'
        . match (true)
        {
            $lot => "<a class='btn ghost' href='auction.php?lot={$lid}'>" . ($mine ? 'Your lot' : 'Go and bid') . '</a>',
            $r['at'] === 's' => "<a class='btn ghost' href='stall.php?u={$r['imADDER']}'>" . ($mine ? 'Your stall' : 'Go to the stall') . '</a>',
            $mine => play_form("itemmarket.php?action=remove&ID={$lid}{$keep}", 'market', "<button class='ghost'>Take back</button>", [], '', $token),
            default => play_form("itemmarket.php?action=buy&ID={$lid}{$keep}", 'market', "<input type='number' name='QTY' id='n{$lid}' min='1' max='" . min((int) $r['imQTY'], MCC_ITEM_MOST) . "' value='1' inputmode='numeric' aria-label='How many " . e($r['itmname']) . "' /><button>Buy</button>", [], '', $token) . "<a class='gift' href='itemmarket.php?action=gift1&amp;ID={$lid}'>Give it to somebody</a>",
        } . '</td></tr>';
}
echo '</tbody></table>' . $turn($page, $pages) . $foot;
$h->endpage();
