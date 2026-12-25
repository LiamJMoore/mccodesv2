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
$said = '';
if (in_int('mine', 0, $_GET) === 1)
{
    gear_shelf($userid);
    $h->endpage();
    exit;
}
if (in_int('piece', 0, $_GET) > 0)                     // one of a kind (engine/mods/Gear.php)
{
    gear_page($userid, in_int('piece', 0, $_GET), is_staff() && check_access('manage_users'));
    $h->endpage();
    exit;
}
$id = in_int('ID', 0, $_GET);
if (in_str('do', 8, '', $_POST) === 'keep')
{
    $got = null;
    $why = verify_csrf_code('gear', in_str('verf', 64, '', $_POST)) ? arms_paper($userid, $id, 'bag', $got, true) : null;
    if ($got !== null && $why === null)
    {
        gear_page($userid, $got, false, play_outcome('win', 'This one is yours', 'It has left the pile. It looks exactly the same, and it is not.'));
        $h->endpage();
        exit;
    }
    $said = $why === null ? play_expired() : play_outcome('info', 'Nothing done', e($why));
}
$i = $id > 0 ? $db->row('SELECT i.*, t.`itmtypename`, h.`id` AS `held_id`, h.`n` AS `held_n` FROM `items` AS i LEFT JOIN `itemtypes` AS t ON i.`itmtype` = t.`itmtypeid`
    LEFT JOIN (SELECT MIN(`inv_id`) AS `id`, SUM(`inv_qty`) AS `n` FROM `inventory` WHERE `inv_userid` = ? AND `inv_itemid` = ? AND `inv_qty` > 0) AS h ON 1 = 1 WHERE i.`itmid` = ?', [$userid, $id, $id]) : null;
if ($i === null)
{
    page_stop('No such thing', 'Invalid item ID.', 'crate', 'inventory.php', 'Your bag');
}
$held = ['id' => (int) $i['held_id'], 'n' => (int) $i['held_n']];
$here = (int) $ir['location'];
$about = kit_about($id, $here);
$sale = $about['sale'];
$name = e($i['itmname']);
$worn = in_array($id, [(int) $ir['equip_primary'], (int) $ir['equip_secondary'], (int) $ir['equip_armor']], true);
$sold = $i['itmbuyable'] && $i['itmbuyprice'] >= 0 ? $about['shops'] : [];
$cities = [];
foreach ($sold as $s)
{
    $cities[(int) $s['shopLOCATION']][] = $s;
}

$does = $i['weapon'] > 0 ? '<b>' . number_format((float) $i['weapon']) . '</b> power' : ($i['armor'] > 0 ? '<b>' . number_format((float) $i['armor']) . '</b> defence' : '');
$uses = item_does(['weapon' => 0, 'armor' => 0] + $i);
echo "{$said}<section class='thing'><div class='stand'>" . item_icon($i, 200) . "</div><div class='thing-is'><h3>{$name}</h3><p class='kind'>" . e($i['itmtypename'] ?? 'Other') . "</p>
<p class='lede'>" . e($i['itmdesc']) . '</p>' . secret_here('item', (string) $i['itmname']) . "<p class='does'>" . ($does !== '' ? "<span>{$does}</span>" : '') . ($uses !== '' ? "<span><b>{$uses}</b> when you use one</span>" : '') . ($does . $uses === '' ? 'It does nothing by itself.' : '') . '</p>
<p class="have">' . ((int) $held['n'] > 0 ? "<a class='btn' href='inventory.php?ID={$held['id']}#sheet'>" . ($held['n'] > 1 ? 'Your ' . number_format((float) $held['n']) . ' of them' : 'Yours') . '</a>' : '<span>You have none in your bag.</span>') . ($worn ? ' <span>You are wearing one.</span>' : '') . '</p></div></section>';

echo $held['n'] > 0 ? gear_door($i, $userid) : '';
if (($i['weapon'] > 0 || $i['armor'] > 0) && !$worn)
{
    $me = kit_me($userid);
    echo "<section class='tryit'><h4>" . ((int) $held['n'] > 0 ? 'If you put it on' : 'If it were yours') . "</h4><ul>";
    foreach (MCC_SLOTS as $slot => [$words, $side])
    {
        if ($i[$side] > 0)
        {
            echo "<li><span>{$words}" . ($me['gear'][$slot] ? '<small>instead of ' . e($me['gear'][$slot]['itmname']) . '</small>' : '<small>where you have nothing</small>') . '</span>' . kit_change_html(kit_change($me, $slot, $i)) . '</li>';
        }
    }
    echo '</ul><p>A plain hit between you and somebody exactly like you.</p></section>';
}

// what people really pay for it, and who wants one now
$usual = sold_of($id);
$offer = want_offer($id, $userid, 'See the order');
echo "<section class='going'><div class='tape'>" . ($usual['each'] > 0 ? '<p class="fig"><b>' . money_formatter($usual['each']) . '</b><span>is what one usually sells for</span></p>' . sold_line($usual, true) . "<p class='ends'><span>Four weeks ago</span><span>" . (sold_moved($usual) ?: 'How many sold, day by day') . '</span><span>Today</span></p><p>' . number_format($usual['n']) . ' sold between people in that time' . ($usual['low'] < $usual['high'] ? ', most from ' . money_formatter($usual['low']) . ' to ' . money_formatter($usual['high']) : '') . '. One odd price does not move it.</p>'
    : ($usual['sales'] > 0 ? '<p class="fig"><b>' . money_formatter($usual['last']) . '</b><span>is what the last one sold for</span></p><p>Too few have changed hands in four weeks to call any price the usual one.</p>' : '<p class="fig"><span>Nobody has sold one to anybody in four weeks.</span></p>'))
    . "</div><div class='ways'>" . (str_contains($offer, "class='offer'") ? '' : '<p>Nobody has an order up for one.</p>') . $offer . "<a class='btn' href='itemmarket.php?see=wanted&amp;item={$id}'>Say what you would pay</a></div></section>";

// what it is worth
$sell = market_sell_price($i, $here);
$best = [$sell, $here];
foreach ($i['itmsellprice'] > 0 ? array_keys($about['cities']) : [] as $c)
{
    $best = ($p = market_sell_price($i, (int) $c)) > $best[0] ? [$p, (int) $c] : $best;
}
$market = "itemmarket.php?q=" . urlencode($i['itmname']);
// the least a side asks, in money and in gold, with whose the first of them is and the way to it; a lot is a bid, and only spoken of when there is nothing else
$asks = function (string $side) use ($sale, $market, $userid): string {
    $of = $sale[$side];
    $set = array_filter($of, fn (array $r): bool => $r['at'] !== 'a') ?: $of;
    $least = [];
    foreach ($set as $r)
    {
        $least[(int) $r['imCUR']] ??= $r;
    }
    ksort($least);
    $one = reset($least);
    $say = ($one['at'] === 'a' ? 'bids from ' : (count($of) > 1 && count($least) < count($of) ? 'from ' : '')) . '<b>' . implode('</b> or <b>', array_map(fn (array $r): string => market_price((int) $r['imPRICE'], (int) $r['imCUR'] === 2 ? 'crystals' : 'money'), $least)) . '</b><small>';
    if ($side === 'residents')
    {
        return $say . "<a href='{$market}&amp;who=residents'>" . number_format(array_sum(array_column($of, 'imQTY'))) . ' for sale</a></small>';
    }
    $mine = (int) $one['imADDER'] === (int) $userid;
    [$at, $where] = match ($one['at'])
    {
        's' => ["stall.php?u={$one['imADDER']}", $mine ? 'at your stall' : 'at their stall'],
        'a' => ["auction.php?lot={$one['imID']}", 'at auction'],
        default => [$mine ? "{$market}&amp;who=players" : "itemmarket.php?action=buy&amp;ID={$one['imID']}", 'on the market'],
    };
    return $say . "<a href='{$at}'>" . ($mine ? 'You' : e($one['username'])) . ", {$where}</a>" . (count($of) > 1 ? ". <a href='{$market}&amp;who=players'>All " . number_format(count($of)) . ' offers</a>' : '') . '</small>';
};
echo "<div class='halves'><section><h4>What it is worth</h4><dl class='prices'>
<div><dt>A shop pays you</dt><dd>" . ($i['itmsellprice'] > 0 ? '<b>' . money_formatter($sell) . '</b> here' . ($best[1] !== $here ? '<small>' . money_formatter($best[0]) . ' in ' . e($about['cities'][$best[1]]) . ', the most today</small>' : '<small>nowhere pays more today</small>') : 'Nothing. No shop wants it.') . "</dd></div>
<div><dt>A shop asks</dt><dd>" . ($sold ? (isset($cities[$here]) ? '<b>' . money_formatter(market_buy_price($i, $here, $userid)) . '</b> here' : '<b>' . money_formatter($i['itmbuyprice']) . '</b><small>the usual price, in other cities</small>') : 'No shop has it.') . "</dd></div>
<div><dt>Players ask</dt><dd>" . ($sale['players'] ? $asks('players') : ($sale['residents'] ? 'No player' : 'Nobody') . ' is selling one.') . '</dd></div>' . ($sale['residents'] ? '<div><dt>Residents ask</dt><dd>' . $asks('residents') . '</dd></div>' : '') . "
<div><dt>In the city</dt><dd><b>" . number_format((float) $sale['held'] + (float) $sale['listed']) . '</b><small>in bags and for sale, not counting what people have on</small></dd></div>
</dl></section>';

// where it comes from
$from = '';
foreach ($cities as $c => $list)
{
    $from .= '<li><span>' . ui_icon('cart', 20) . '</span><div>' . ($c === $here ? implode(', ', array_map(fn (array $s): string => "<a href='shops.php?shop={$s['shopID']}'>" . e($s['shopNAME']) . '</a>', $list)) . '<small>a shop here in ' : implode(', ', array_map(fn (array $s): string => '<b>' . e($s['shopNAME']) . '</b>', $list)) . '<small>a shop in ')
        . e($list[0]['cityname'] ?? 'a city off the map') . ((int) ($list[0]['cityminlevel'] ?? 0) > (int) $ir['level'] ? ", from level {$list[0]['cityminlevel']}" : '') . '</small></div></li>';
}
foreach ($about['made'] as $parts)
{
    $from .= '<li><span>' . ui_icon('hammer', 20) . "</span><div><a href='craft.php'>" . e($parts[0]['name']) . '</a><small>made in the workshop' . ((int) $parts[0]['min_level'] > (int) $ir['level'] ? ", from level {$parts[0]['min_level']}" : '') . "</small><ul class='bits'>";
    foreach ($parts as $p)
    {
        $from .= $p['itmname'] === null ? '' : "<li><a href='iteminfo.php?ID={$p['part']}'>" . item_icon($p, 34) . e($p['itmname']) . '</a> &times;' . (int) $p['qty'] . '</li>';
    }
    $from .= '</ul></div></li>';
}
foreach ($about['crimes'] as $c)
{
    $from .= '<li><span>' . ui_icon('mask', 20) . "</span><div><a href='criminal.php'>" . e($c['crimeNAME']) . "</a><small>a crime that takes {$c['crimeBRAVE']} brave</small></div></li>";
}
echo "<section><h4>Where it comes from</h4>" . ($from !== '' ? "<ul class='from'>{$from}</ul>" : '<p>No shop sells it, nobody makes it and no crime pays in it. It is found, won, or bought from somebody who did either.</p>') . '</section></div>';
if ($about['makes'])
{
    echo "<section class='goes'><h4>What it goes into</h4><ul>";
    foreach (array_slice($about['makes'], 0, 12) as $r)
    {
        echo "<li><a href='iteminfo.php?ID={$r['result_item']}'>" . ($r['itmname'] === null ? '' : item_icon($r, 56)) . '<b>' . e($r['itmname'] ?? $r['name']) . "</b><small>takes {$r['qty']}" . ((int) $r['min_level'] > (int) $ir['level'] ? ", from level {$r['min_level']}" : '') . '</small></a></li>';
    }
    echo '</ul></section>';
}
$h->endpage();
