<?php
declare(strict_types=1);

/**
 * LMCodes: your kit, the front of inventory.php. You, drawn with what you have on (engine/KitArt.php); what a change of weapon
 * or coat would do to a blow; the bag, to be searched, sorted and gone through several things at a time; and stars, which
 * keep a thing from being sold, sent or listed by mistake. What is done to one stack is in Bag.php, and everything here ends there.
 *
 * WHAT A HIT IS WORTH is not worked out here: kit_fighter() makes the same fighter fight_fighters() would, pieces with papers
 * included, and fight_odds(), fight_damage() and fight_pace() say what a plain strike does. The one it lands on is the
 * player's own double: the same body, dressed as the player is now. So the figures are those of a real fight between
 * equals, on a dry street, and only what is being changed moves them. Bonuses to damage are left out: they multiply every
 * figure here alike, so they change no choice, and asking for them costs eight queries.
 *
 * SIZE. A bag can hold hundreds of kinds. The page prints the first MCC_KIT_FIRST, and the names of the rest; js/page/inventory.js asks once for the rest
 * (inventory.php?tiles=1) when they are wanted. Pictures are pointers into one file for the whole game, kitart.php?k=sheet.
 */
const MCC_KIT_FIRST = 60;                  // stacks printed with the page, and on each page without JavaScript
const MCC_KIT_NAMES = 400;                 // and this many of the rest by name, folded away
const MCC_KIT_MOST = 25;                   // stacks sold or sent in one go
const MCC_KIT_OFFER = 8;                   // things offered for a slot before "all of them"
const MCC_KIT_SORTS = ['name' => 'Name', 'worth' => 'Worth, most first', 'number' => 'Number, most first', 'new' => 'Newest first'];
const MCC_KIT_MUCH = ['all' => 'All of each', 'spare' => 'All but one of each', 'one' => 'One of each'];

/** Goes up when a drawing in engine/KitArt.php changes, so nobody is shown an old one. */
const MCC_KIT_ART = 1;

// ---- stars

/** Every item the player has a star on, as [item => true]. Asked for once a page. */
function kit_stars(int $userid): array
{
    global $db;
    return $GLOBALS['mcc_kit_stars'][$userid] ??= array_fill_keys(array_map('intval', array_column($db->all('SELECT `item` FROM `v4_kit_stars` WHERE `userid` = ?', [$userid]), 'item')), true);
}

function kit_star(int $userid, int $item, bool $on): void
{
    global $db;
    unset($GLOBALS['mcc_kit_stars'][$userid]);
    if ($on) {
        $db->run('INSERT IGNORE INTO `v4_kit_stars` (`userid`, `item`) SELECT ?, `itmid` FROM `items` WHERE `itmid` = ?', [$userid, $item]);
    } else {
        $db->run('DELETE FROM `v4_kit_stars` WHERE `userid` = ? AND `item` = ?', [$userid, $item]);
    }
}

/** Why a thing cannot leave the bag for money or as a present, or null. Asked by everything that sells, sends or lists one. */
function kit_starred(int $userid, int $item): ?string
{
    return isset(kit_stars($userid)[$item]) ? 'There is a star on it, so it stays with you. Take the star off first, in your bag.' : null;
}

// ---- the pictures

/** The address of the file with every item's picture in it. It changes when staff change an item. */
function kit_sheet(): string
{
    global $db;
    return once('kit_sheet', fn (): string => 'kitart.php?k=sheet&amp;v=' . MCC_KIT_ART . '.' . (string)$db->value('SELECT CONCAT(COUNT(*), \'.\', COALESCE(SUM(CRC32(CONCAT_WS(\'|\', `itmid`, `itmname`, `itmtype`, `itmbuyprice`, `itmsellprice`, `weapon`, `armor`, `effect1`))), 0)) FROM `items`', [], '0'));
}

/** An item's picture out of that file. */
function kit_icon(array $item): string
{
    return "<svg viewBox='0 0 64 64' aria-hidden='true'><use href='" . kit_sheet() . '#ia-' . implode('-', item_art_of($item)) . "'/></svg>";
}

/** What stands for an item in a picture's address. */
function kit_shape(array $item): string
{
    [$kind, $seed] = item_art_of($item);
    return "{$kind}.{$seed}";
}

/** The player with these things on. $gear and $pieces as kit_me() has them. */
function kit_portrait(int $userid, string $name, array $gear, array $pieces): string
{
    $look = look_of($userid);
    $at = 'kitart.php?k=me&amp;v=' . MCC_KIT_ART . '&amp;c=' . person_encode($look);
    $words = [];
    foreach (['equip_primary' => 'p', 'equip_secondary' => 's', 'equip_armor' => 'a'] as $slot => $key) {
        if ($gear[$slot] !== null) {
            $p = $pieces[$slot] ?? null;
            $at .= "&amp;{$key}=" . ($p !== null && $p['legend'] !== null ? $p['shape'] . '.' . item_art_of($gear[$slot])[1] : kit_shape($gear[$slot]));
            $words[] = e($gear[$slot]['itmname']);
        }
    }
    $at .= $look['signs'] ? '&amp;g=' . e(implode('.', $look['signs'])) : '';
    return "<img src='{$at}' width='420' height='612' alt='" . e($name) . ($words ? ', with ' . implode(', ', $words) : ', empty-handed') . "' />";
}

// ---- what it is worth in a fight

/** What the player has on: ['gear' => [slot => item or null], 'pieces' => [slot => piece or null], 'loose' => pieces in the bag, 'lent' => [item, ...]]. */
function kit_me(int $userid): array
{
    global $db, $ir;
    $slots = array_keys(MCC_SLOTS);
    $worn = $db->row('SELECT `userid`, `gang`, `' . implode('`, `', $slots) . '` FROM `users` WHERE `userid` = ?', [$userid]);
    $lent = (int)$worn['gang'] > 0 ? armoury_arm([$userid => $worn])[$userid] : $worn;         // what the gang has put in their hands comes first in a fight
    $ids = array_values(array_unique(array_filter(array_map('intval', [$worn[$slots[0]], $worn[$slots[1]], $worn[$slots[2]], $lent[$slots[0]], $lent[$slots[2]]]))));
    $items = $ids ? array_column($db->all('SELECT i.*, t.`itmtypename` FROM `items` AS i LEFT JOIN `itemtypes` AS t ON t.`itmtypeid` = i.`itmtype` WHERE i.`itmid` IN (' . implode(',', array_fill(0, count($ids), '?')) . ')', $ids), null, 'itmid') : [];
    $out = ['gear' => [], 'pieces' => array_fill_keys($slots, null), 'loose' => [], 'lent' => [], 'who' => ''];
    foreach ($slots as $slot) {
        $out['gear'][$slot] = $items[$worn[$slot]] ?? null;
    }
    foreach (arms_list($userid) as $p) {
        if ($p['place'] === 'bag') {
            $out['loose'][] = $p;
        } elseif (isset(MCC_SLOTS[$p['place']]) && (int)($out['gear'][$p['place']]['itmid'] ?? 0) === $p['item']) {
            $out['pieces'][$p['place']] = $p;
        }
    }
    if ($out['pieces']['equip_primary'] !== null && $out['pieces']['equip_armor'] !== null) {
        $out['who'] = arms_worn($userid)['who'];
    }
    foreach ([$slots[0], $slots[2]] as $slot) {
        if ((int)$lent[$slot] !== (int)$worn[$slot] && isset($items[$lent[$slot]])) {
            $out['lent'][] = $items[$lent[$slot]];
        }
    }
    $out['body'] = ['level' => (int)$ir['level'], 'strength' => (float)$ir['strength'], 'agility' => (float)$ir['agility'], 'guard' => (float)$ir['guard'], 'max' => max(1, (int)$ir['maxhp']), 'damage_bonus' => 0, 'guard_bonus' => 0];
    $out['now'] = kit_fighter($out);
    $out['pace'] = fight_pace($out['now'], $out['now']);
    return $out;
}

/** The fighter those things make, as fight_fighters() (Fight.php) puts one together. $slot, $item and $piece: with this in that slot instead. */
function kit_fighter(array $me, string $slot = '', ?array $item = null, ?array $piece = null): array
{
    $gear = $slot === '' ? $me['gear'] : [$slot => $item] + $me['gear'];
    $pieces = $slot === '' ? $me['pieces'] : [$slot => $piece] + $me['pieces'];
    $weapons = [];
    foreach (['primary', 'secondary'] as $hand) {
        if (($gear["equip_{$hand}"] ?? null) !== null) {
            $weapons[$hand] = [(int)$gear["equip_{$hand}"]['itmid'], max(MCC_FIGHT_FISTS, (int)$gear["equip_{$hand}"]['weapon'])];
        }
    }
    $kit = $me['body'] + ['weapons' => $weapons ?: ['fists' => [0, MCC_FIGHT_FISTS]], 'armour_id' => (int)($gear['equip_armor']['itmid'] ?? 0), 'armour' => (int)($gear['equip_armor']['armor'] ?? 0)];
    $on = array_filter(['primary' => $pieces['equip_primary'], 'secondary' => $pieces['equip_secondary'], 'armour' => $pieces['equip_armor']]);
    return $on ? arms_kit($kit, $on, MCC_ARMS_PLACES_ORDINARY, $me['who']) : $kit;
}

/** A plain strike of ordinary luck: [damage, chance to land in percent]. */
function kit_hit(array $a, array $d, string $slot, float $pace): array
{
    $o = fight_odds($a, $d, 'strike', $slot, 0, 'strike');
    return [fight_damage($o, 1.0, false, 'strike', 'strike', $pace), (int)round($o['hit'])];
}

/**
 * What a change would do. ['was' => [damage, chance] or null, 'now' => [damage, chance], 'better' => -1, 0 or 1, 'armour' => bool].
 * For a weapon it is your blow; for armour it is theirs, landing on you, and less is better.
 */
function kit_change(array $me, string $slot, array $item, ?array $piece = null): array
{
    $new = kit_fighter($me, $slot, $item, $piece);
    if ($slot === 'equip_armor') {
        $hand = fight_best_slot($me['now'], $me['now']);
        $was = kit_hit($me['now'], $me['now'], $hand, $me['pace']);
        $now = kit_hit($me['now'], $new, $hand, $me['pace']);
        $better = $was[0] * $was[1] <=> $now[0] * $now[1];
    } else {
        $hand = substr($slot, 6);
        $had = isset($me['now']['weapons'][$hand]) ? $hand : (isset($me['now']['weapons']['fists']) ? 'fists' : null);
        $was = $had === null ? null : kit_hit($me['now'], $me['now'], $had, $me['pace']);
        $now = kit_hit($new, $me['now'], $hand, $me['pace']);
        $better = $was === null ? 1 : $now[0] * $now[1] <=> $was[0] * $was[1];
    }
    return ['was' => $was, 'now' => $now, 'better' => $better, 'armour' => $slot === 'equip_armor'];
}

/** The same in words, as HTML: "Your hit 214 → 260". */
function kit_change_html(array $c): string
{
    $say = $c['armour'] ? 'A hit on you' : 'Your hit';
    $out = "<span class='chg " . ['same', 'up', 'worse'][$c['better'] < 0 ? 2 : $c['better']] . "'><small>{$say}</small> " . ($c['was'] === null ? '' : number_format($c['was'][0]) . ' <i aria-hidden="true">&rarr;</i><span class="sr">would be</span> ') . '<b>' . number_format($c['now'][0]) . '</b> <em>'
        . ($c['better'] > 0 ? 'better' : ($c['better'] < 0 ? 'worse' : 'the same')) . '</em>';
    return $out . ($c['was'] !== null && $c['was'][1] !== $c['now'][1] ? "<small class='lands'>lands {$c['now'][1]} times in 100, was {$c['was'][1]}</small>" : '') . '</span>';
}

/** You, and the three places something can be worn. */
function kit_stage(int $userid, array $me, string $open, string $token): string
{
    global $ir;
    $hooks = '';
    foreach (MCC_SLOTS as $slot => [$words, , $icon]) {
        $item = $me['gear'][$slot];
        $piece = $me['pieces'][$slot];
        $what = $item === null ? '' : ($slot === 'equip_armor' ? 'Defence ' . number_format((float)$item['armor']) : 'Power ' . number_format((float)$item['weapon']));
        $hooks .= "<li class='" . ($item ? 'has' : 'bare') . ($slot === $open ? ' open' : '') . "'><a class='hook' href='inventory.php?slot={$slot}#slot'" . ($slot === $open ? " aria-current='true'" : '') . '>'
            . ($item ? item_icon($item, 72) : "<span class='gap'>" . ui_icon($icon, 34) . '</span>') . "<span><small>{$words}</small><b>" . ($piece ? arms_title($piece) : ($item ? e($item['itmname']) : 'Nothing')) . '</b><em>'
            . ($item ? $what . "</em><u>Change</u>" : "</em><u>Put something here</u>") . '</span></a>'
            . ($item ? play_form("unequip.php?type={$slot}", 'bag', "<button class='ghost' aria-label='Take off " . e($item['itmname']) . "'>Take off</button>", [], '', $token) : '')
            . ($piece ? "<a class='papers' href='arms.php?piece={$piece['id']}' aria-label='Condition {$piece['cond']}. See the papers'>Condition {$piece['cond']}</a>" : '') . '</li>';
    }
    $hand = fight_best_slot($me['now'], $me['now']);
    [$hit, $lands] = kit_hit($me['now'], $me['now'], $hand, $me['pace']);
    $sum = "<div><b>" . number_format($hit) . "</b><span>a plain hit</span></div><div><b>{$lands}<small>%</small></b><span>of them land</span></div>";
    if ($me['gear']['equip_armor'] !== null) {
        $bare = kit_hit($me['now'], kit_fighter($me, 'equip_armor'), $hand, $me['pace'])[0];
        $sum .= '<div><b>' . max(0, (int)round(100 - 100 * $hit / max(1, $bare))) . '<small>%</small></b><span>your armour keeps off</span></div>';
    }
    $lent = implode(' and ', array_map(fn (array $i): string => $i['armor'] > 0 ? 'armour' : 'a weapon', $me['lent']));
    return "<section class='kit' style='background-image:url(\"kitart.php?k=room&amp;v=" . MCC_KIT_ART . "\")'><div class='kit-you'>" . kit_portrait($userid, (string)$ir['username'], $me['gear'], $me['pieces']) . "</div><ul class='hooks'>{$hooks}</ul><div class='kit-sum'>{$sum}<p>Against somebody exactly like you, on a dry street, before any bonuses."
        . ($lent !== '' ? " <a href='yourgang.php?action=armoury'>Your gang</a> has lent you {$lent}, and in a fight that comes first." : '') . '</p></div></section>';
}

/** Outfits on their hangers (Looks.php), to change into from here: a button each. One query. */
function kit_hangers(int $userid, string $token): string
{
    $o = '';
    foreach (look_outfits($userid) as $n => $h) {
        $o .= "<button class='ghost' name='hanger' value='{$n}'>" . text_show($h['name']) . '</button>';
    }
    return "<section class='hang'><h4>Clothes</h4>" . ($o !== '' ? play_form('inventory.php?do=hanger', 'bag', $o, [], '', $token) : '') . "<a href='looks.php?at=clothes'>" . ($o !== '' ? 'The wardrobe' : 'Hang up an outfit in your wardrobe, and change into it from here') . '</a></section>';
}

/** What could go in a slot, best first, each with what it would change and one button. */
function kit_choice(array $me, string $slot, array $stacks, bool $all, string $token): string
{
    $side = MCC_SLOTS[$slot][1];
    $row = [];
    foreach ($stacks as $i) {
        if ((int)$i[$side] > 0 && ((int)$i['itmid'] !== (int)($me['gear'][$slot]['itmid'] ?? 0) || $me['pieces'][$slot] !== null)) {
            $row[] = [$i, null, kit_change($me, $slot, $i)];
        }
    }
    foreach ($me['loose'] as $p) {
        if (($p['side'] === 'armour') === ($side === 'armor')) {
            $row[] = [$p, $p, kit_change($me, $slot, $p, $p)];
        }
    }
    // a coat that already stops all a blow can lose is told from a better one by what it is, not by what it does today
    usort($row, fn (array $a, array $b): int => ($side === 'armor' ? 1 : -1) * ($a[2]['now'][0] * $a[2]['now'][1] <=> $b[2]['now'][0] * $b[2]['now'][1]) ?: (int)$b[0][$side] <=> (int)$a[0][$side]);
    $n = count($row);
    $out = '';
    foreach ($all ? $row : array_slice($row, 0, MCC_KIT_OFFER) as [$i, $p, $c]) {
        $out .= '<li>' . kit_icon($i) . "<span class='what'><b><a href='" . ($p ? "arms.php?piece={$p['id']}'>" . arms_title($p) : "iteminfo.php?ID={$i['itmid']}'>" . e($i['itmname'])) . '</a></b><small>' . ($side === 'armor' ? 'Defence ' : 'Power ') . number_format((float)$i[$side]) . ($p ? ', with papers' : '') . '</small></span>'
            . kit_change_html($c) . "<button name='" . ($p ? 'piece' : 'wear') . "' value='" . ($p ? $p['id'] : $i['inv_id']) . "' aria-label='Put on " . e($i['itmname']) . "'>" . ($side === 'armor' ? 'Wear' : 'Equip') . '</button></li>';
    }
    $on = $me['gear'][$slot];
    $none = $on ? 'Nothing else in your bag goes here.' : 'Nothing in your bag goes here.';
    return "<section class='choice' id='slot'><header><h4>" . MCC_SLOTS[$slot][0] . '</h4><p>' . ($n > 0 ? ($on ? 'Now ' . e($on['itmname']) . '. ' : '') . ($n === 1 ? 'One thing you own fits.' : number_format($n) . ' things you own fit, best first.') . ($side === 'armor' ? ' The figures are a plain hit on you, now and with it on.' : ' The figures are a plain hit of yours, now and with it.') : $none . " The <a href='shops.php'>shops</a> or the <a href='itemmarket.php'>market</a> may have something.") . "</p><a class='btn ghost' href='inventory.php'>Close</a></header>"
        . ($out !== '' ? play_form('inventory.php?do=wear', 'bag', "<ul class='fits'>{$out}</ul>", ['slot' => $slot], '', $token) : '')
        . (!$all && $n > MCC_KIT_OFFER ? "<a class='btn ghost' href='inventory.php?slot={$slot}&amp;all=1#slot'>All {$n}</a>" : '') . '</section>';
}

// ---- the bag

/** How the bag is being looked at, from the address: ['q', 'kind' => type number, 0 for all, -1 for starred, 'sort', 'from', 'pick']. */
function kit_view(array $from): array
{
    return ['q' => trim(in_str('q', 40, '', $from)), 'kind' => ($from['kind'] ?? '') === '-1' ? -1 : in_int('kind', 0, $from), 'sort' => in_choice('sort', array_keys(MCC_KIT_SORTS), 'name', $from), 'from' => max(0, in_int('from', 0, $from)), 'pick' => in_int('pick', 0, $from) === 1 ? 1 : 0];
}

/** The address of the bag looked at that way, with these changes. */
function kit_href(array $view, array $change = []): string
{
    $view = array_filter($change + $view, fn (mixed $v, string $k): bool => !in_array($v, ['', 0], true) && !($k === 'sort' && $v === 'name'), ARRAY_FILTER_USE_BOTH);
    return 'inventory.php' . ($view ? '?' . e(http_build_query($view, '', '&', PHP_QUERY_RFC3986)) : '') . '#bag';
}

/** Every stack in the bag, with the item and whether it is starred. */
function kit_stacks(int $userid): array
{
    global $db;
    return $db->all('SELECT iv.`inv_id`, iv.`inv_qty`, i.*, t.`itmtypename`, (s.`item` IS NOT NULL) AS `star` FROM `inventory` AS iv INNER JOIN `items` AS i ON i.`itmid` = iv.`inv_itemid`
        LEFT JOIN `itemtypes` AS t ON t.`itmtypeid` = i.`itmtype` LEFT JOIN `v4_kit_stars` AS s ON s.`userid` = iv.`inv_userid` AND s.`item` = iv.`inv_itemid`
        WHERE iv.`inv_userid` = ? AND iv.`inv_qty` > 0 ORDER BY i.`itmname`, iv.`inv_id`', [$userid]);
}

/** Those that fit the way of looking, in its order. They come sorted by name. */
function kit_find(array $stacks, array $view, int $city): array
{
    $out = array_values(array_filter($stacks, fn (array $i): bool => ($view['kind'] === 0 || ($view['kind'] === -1 ? (bool)$i['star'] : (int)$i['itmtype'] === $view['kind'])) && ($view['q'] === '' || stripos((string)$i['itmname'], $view['q']) !== false)));
    $by = match ($view['sort']) {
        'worth' => fn (array $i): int => market_sell_price($i, $city) * (int)$i['inv_qty'],
        'number' => fn (array $i): int => (int)$i['inv_qty'],
        'new' => fn (array $i): int => (int)$i['inv_id'],
        default => null,
    };
    if ($by !== null) {
        $key = array_map($by, $out);
        array_multisort($key, SORT_DESC, SORT_NUMERIC, array_keys($out), SORT_ASC, $out);
    }
    return $out;
}

/** One stack in the bag. The numbers on it are for js/page/inventory.js: kind, worth, number, newness. */
function kit_tile(array $i, int $city, int $open = 0): string
{
    $id = (int)$i['inv_id'];
    $qty = (int)$i['inv_qty'];
    $name = e($i['itmname']);
    $each = market_sell_price($i, $city);
    $do = item_effects($i) ? "<button name='use' value='{$id}'>Use</button>" : ($i['weapon'] > 0 ? "<button name='wear' value='{$id}'>Equip</button>" : ($i['armor'] > 0 ? "<button name='wear' value='{$id}'>Wear</button>" : ''));
    $does = $i['weapon'] > 0 ? 'Power ' . number_format((float)$i['weapon']) : ($i['armor'] > 0 ? 'Defence ' . number_format((float)$i['armor']) : item_does($i));
    return "<li data-k='{$i['itmtype']}' data-w='" . $each * $qty . "' data-n='{$qty}' data-i='{$id}'" . ($i['star'] ? ' data-s' : '') . ($id === $open ? " class='open'" : '') . "><a href='inventory.php?ID={$id}#sheet'>" . kit_icon($i) . "<b>{$name}</b></a>" . ($qty > 1 ? '<i>' . number_format($qty) . '</i>' : '')
        . '<small>' . ($does !== '' ? $does : ($each > 0 ? money_formatter($each) : 'No price')) . '</small>' . ($i['star'] ? "<s>" . ui_icon('star', 15) . "<span class='sr'>Starred</span></s>" : "<label><input type='checkbox' name='pick[]' value='{$id}' aria-label='{$name}' /></label>") . $do . '</li>';
}

/** Search, kinds, order, the stacks themselves, and what can be done with several. */
function kit_bag(array $stacks, array $view, int $open, string $token): string
{
    global $ir;
    $city = (int)$ir['location'];
    $kinds = [];
    $worth = $things = $stars = 0;
    foreach ($stacks as $i) {
        $kinds[(int)$i['itmtype']] ??= [(string)($i['itmtypename'] ?? 'Everything else'), 0];
        $kinds[(int)$i['itmtype']][1]++;
        $worth += market_sell_price($i, $city) * (int)$i['inv_qty'];
        $things += (int)$i['inv_qty'];
        $stars += (int)$i['star'];
    }
    uasort($kinds, fn (array $a, array $b): int => strcasecmp($a[0], $b[0]));
    $chip = fn (int $kind, string $words, int $n): string => "<a href='" . kit_href($view, ['kind' => $kind, 'from' => 0]) . "' data-kind='{$kind}'" . ($view['kind'] === $kind ? " class='on' aria-current='true'" : '') . ">{$words} <small>{$n}</small></a>";
    $chips = $chip(0, 'Everything', count($stacks)) . ($stars > 0 ? $chip(-1, ui_icon('star', 14) . 'Starred', $stars) : '');
    foreach ($kinds as $k => [$words, $n]) {
        $chips .= $chip($k, e($words), $n);
    }
    $sorts = '';
    foreach (MCC_KIT_SORTS as $k => $words) {
        $sorts .= "<option value='{$k}'" . ($view['sort'] === $k ? ' selected' : '') . ">{$words}</option>";
    }
    $found = kit_find($stacks, $view, $city);
    $view['from'] = $view['from'] < count($found) ? $view['from'] : 0;
    $shown = array_slice($found, $view['from'], MCC_KIT_FIRST);
    $left = count($found) - $view['from'] - count($shown);
    $names = implode(' ', array_map(fn (array $i): string => "<a href='inventory.php?ID={$i['inv_id']}#sheet'>" . e($i['itmname']) . '</a>', array_slice($found, $view['from'] + count($shown), MCC_KIT_NAMES)));
    $much = '';
    foreach (MCC_KIT_MUCH as $k => $words) {
        $much .= "<option value='{$k}'>{$words}</option>";
    }
    $out = "<section class='bagged" . ($view['pick'] ? ' picking' : '') . "' id='bag' data-all='" . count($stacks) . "' data-shown='" . count($shown) . "' data-most='" . MCC_KIT_MOST . "'><header><h4>In your bag</h4><p><b>" . number_format($things) . '</b> ' . ($things === 1 ? 'thing' : 'things') . ' of ' . number_format(count($stacks)) . ' ' . (count($stacks) === 1 ? 'kind' : 'kinds') . ($worth > 0 ? ', worth <b>' . money_formatter($worth) . '</b> at a shop here' : '') . '</p></header>'
        . "<form class='bagfind' action='inventory.php#bag' method='get' role='search'><label class='sr' for='bag-q'>Find by name</label>" . ui_icon('search', 18) . "<input type='search' id='bag-q' name='q' maxlength='40' value='" . e($view['q']) . "' placeholder='Find in your bag' autocomplete='off' /><label><span class='sr'>Order</span><select name='sort' id='bag-sort'>{$sorts}</select></label>"
        . ($view['kind'] !== 0 ? "<input type='hidden' name='kind' value='{$view['kind']}' />" : '') . "<button class='ghost'>Find</button></form><nav class='kinds' aria-label='Kinds'>{$chips}</nav>";
    $tiles = implode('', array_map(fn (array $i): string => kit_tile($i, $city, $open), $shown));
    $at = html_entity_decode(str_replace('#bag', '', kit_href($view)), ENT_QUOTES);
    // the button that does nothing comes first, so that Enter in a box picks no button by accident
    return $out . play_form($at . (str_contains($at, '?') ? '&' : '?') . 'do=bag', 'bag', "<button disabled hidden></button><div class='bagbar'><p class='count' role='status'>" . ($found ? '' : 'Nothing in your bag is called that.') . "</p><a class='btn ghost pick' href='" . kit_href($view, ['pick' => $view['pick'] ? 0 : 1]) . "'>" . ($view['pick'] ? 'Done picking' : 'Pick several') . "</a></div><ul class='tiles'>{$tiles}</ul>"
        . ($left > 0 || $view['from'] > 0 ? "<p class='more'>" . ($view['from'] > 0 ? "<a class='btn ghost' href='" . kit_href($view, ['from' => max(0, $view['from'] - MCC_KIT_FIRST)]) . "'>Back</a> " : '') . ($left > 0 ? "<a class='btn ghost next' href='" . kit_href($view, ['from' => $view['from'] + MCC_KIT_FIRST]) . "'>" . number_format($left) . ' more</a>' : '') . '</p>' . ($names !== '' ? "<details class='names'><summary>Or find it by name</summary><p>{$names}</p></details>" : '') : '')
        . "<div class='several'><p><b class='picked'>Picked things</b><span>Up to " . MCC_KIT_MOST . " kinds at a time. Starred things stay out of it.</span></p><label><span>How many</span><select name='much'>{$much}</select></label><button name='go' value='sell'>Sell</button><label class='to'><span>To (name or ID)</span><input type='text' name='user' maxlength='40' autocomplete='off' /></label><button class='ghost' name='go' value='send'>Send</button><button class='ghost' name='go' value='star'>Star</button></div>",
        [], 'bagform', $token) . '</section>';
}

// ---- several at once

/** The stacks picked in a form, starred ones left out, each with 'some' => how many of it is meant. Those that come to none are left out too. */
function kit_picked(int $userid, array $post): array
{
    $ids = array_values(array_unique(array_filter(array_map('intval', array_filter(is_array($post['pick'] ?? null) ? $post['pick'] : [], 'is_scalar')))));
    $much = in_choice('much', array_keys(MCC_KIT_MUCH), 'all', $post);
    $out = [];
    foreach ($ids ? kit_stacks($userid) : [] as $i) {
        $i['some'] = min(MCC_ITEM_MOST, ['all' => (int)$i['inv_qty'], 'spare' => (int)$i['inv_qty'] - 1, 'one' => 1][$much]);
        if (in_array((int)$i['inv_id'], $ids, true) && !$i['star'] && $i['some'] > 0) {
            $out[] = $i;
        }
    }
    return $out;
}

/** What the page's own forms do. Returns the outcome to show. $token is a fresh one, for the form that asks whether they are sure. */
function kit_act(int $userid, array $post, callable $token): string
{
    global $ir;
    if (isset($post['use'])) {
        return item_use($userid, in_int('use', 0, $post));
    }
    if (isset($post['wear'])) {
        $id = in_int('wear', 0, $post);
        $slot = in_choice('slot', array_keys(MCC_SLOTS), '', $post);
        return item_equip($userid, $id, $slot !== '' ? $slot : ((int)(bag_stack($userid, $id)['weapon'] ?? 0) > 0 ? 'equip_primary' : 'equip_armor'));
    }
    if (isset($post['piece'])) {
        $why = arms_wear_it($userid, in_int('piece', 0, $post), in_choice('slot', array_keys(MCC_SLOTS), '', $post));
        return $why === null ? play_outcome('win', 'It is on you', 'What you had there is back in your bag.') : play_outcome('info', 'It stays where it is', e($why));
    }
    if (isset($post['hanger'])) {
        $o = look_outfits($userid)[in_int('hanger', 0, $post)] ?? null;
        $r = $o === null ? ['why' => 'That hanger is empty.'] : look_dress($userid, $o['wear'], '', '');
        return $r['why'] !== '' ? play_outcome('info', 'Nothing done', e($r['why'])) : play_outcome('win', $r['slipped'] ? 'A different coat, a different hat' : 'Dressed', $r['slipped'] ? 'They are looking for the other one. Your heat drops by ' . MCC_LOOK_SLIP[0] . '.' : ($r['air'] === '' ? 'Nobody will make anything of it.' : MCC_LOOK_AIRS[$r['air']][0] . '. ' . MCC_LOOK_AIRS[$r['air']][1]));
    }
    if (isset($post['star'])) {
        $on = in_int('star', 0, $post) === 1;
        kit_star($userid, in_int('item', 0, $post), $on);
        return play_outcome('info', $on ? 'Starred' : 'Star off', $on ? 'It cannot be sold, sent or listed until you take the star off.' : 'It is like anything else in your bag again.');
    }
    $go = in_choice('go', ['sell', 'send', 'star'], '', $post);
    $picked = $go === '' ? [] : kit_picked($userid, $post);
    if ($go === '' || !$picked) {
        return $go === '' ? '' : play_outcome('info', 'Nothing picked', 'Tick the things you mean first. Starred things, and the last one of a kind when you keep one of each, do not count.');
    }
    if ($go === 'star') {
        foreach (array_slice($picked, 0, MCC_KIT_MOST) as $i) {
            kit_star($userid, (int)$i['itmid'], true);
        }
        return play_outcome('info', count($picked) === 1 ? 'Starred' : 'Starred, all of them', 'They cannot be sold, sent or listed until you take the stars off.');
    }
    if (count($picked) > MCC_KIT_MOST) {
        return play_outcome('info', 'Too much to carry', 'You picked ' . count($picked) . ' kinds. ' . MCC_KIT_MOST . ' at a time is the most.');
    }
    $to = null;
    if ($go === 'send') {
        $to = player_find(in_str('user', 40, '', $post));
        if ($to === null || (int)$to['userid'] === $userid) {
            return $to === null ? play_outcome('info', 'No such player', 'Say who they are for, by name or ID.') : play_outcome('info', 'That is you', 'You cannot send items to yourself.');
        }
    }
    $city = (int)$ir['location'];
    if (in_int('sure', 0, $post) !== 1) {
        $sum = 0;
        $list = $keep = '';
        foreach ($picked as $i) {
            $sum += market_sell_price($i, $city) * $i['some'];
            $list .= '<li>' . kit_icon($i) . '<b>' . e($i['itmname']) . '</b> <span>' . number_format($i['some']) . '</span></li>';
            $keep .= "<input type='hidden' name='pick[]' value='{$i['inv_id']}' />";
        }
        $at = html_entity_decode(str_replace('#bag', '', kit_href(['pick' => 0] + kit_view($_GET))), ENT_QUOTES);
        $n = count($picked) === 1 ? 'this' : 'these ' . count($picked) . ' kinds';
        return "<section class='sure' id='sure'><h4>" . ($go === 'sell' ? "Sell {$n} for about " . money_formatter($sum) . '?' : "Send {$n} to " . e($to['username']) . '?') . "</h4><ul>{$list}</ul>" . ($go === 'sell' ? '<p>' . ($sum > 0 ? 'A shop pays a little less for each lot of the same goods you bring.' : 'No shop wants these. They would be thrown away.') . '</p>' : '<p>They arrive at once, and only ' . e($to['username']) . ' can send them back.</p>')
            . play_form($at . (str_contains($at, '?') ? '&' : '?') . 'do=sure', 'bag', $keep . '<button>' . ($go === 'sell' ? 'Yes, sell them' : 'Yes, send them') . "</button> <a class='btn ghost' href='" . kit_href(kit_view($_GET)) . "'>No, keep them</a>", ['go' => $go, 'sure' => 1, 'much' => in_choice('much', array_keys(MCC_KIT_MUCH), 'all', $post)] + ($to !== null ? ['user' => $to['userid']] : []), '', $token()) . '</section>';
    }
    $done = $things = $money = 0;
    $names = [];
    foreach ($picked as $i) {
        $got = 0;
        $why = $go === 'sell' ? item_sell_some($userid, (int)$i['inv_id'], $i['some'], $got) : item_send_some($userid, (int)$i['inv_id'], $to, $i['some'], false);
        if ($why === null) {
            $done++;
            $things += $i['some'];
            $money += $got;
            $names[] = e($i['itmname']) . ($i['some'] > 1 ? ' &times;' . number_format($i['some']) : '');
        }
    }
    if ($done === 0) {
        return play_outcome('info', 'They are not there', 'Nothing was ' . ($go === 'sell' ? 'sold' : 'sent') . '. Look again at what you have.');
    }
    if ($go === 'send') {
        event_add((int)$to['userid'], 'You received ' . implode(', ', $names) . " from <a href='viewuser.php?u={$userid}'>" . e($ir['username']) . '</a>');
    }
    $missed = count($picked) - $done;
    return play_outcome('win', ($go === 'sell' ? 'Sold: ' : 'Sent: ') . number_format($things) . ($things === 1 ? ' thing' : ' things') . ($go === 'send' ? ' to ' . e($to['username']) : ''), implode(', ', $names) . '.' . ($missed > 0 ? " {$missed} had gone in the meantime." : ''), ['money' => $money]);
}

// ---- one item: iteminfo.php

/** Everything the database knows about where an item comes from and what becomes of it. Five queries. */
function kit_about(int $item, int $city): array
{
    global $db;
    $out = ['shops' => $db->all('SELECT s.`shopID`, s.`shopNAME`, s.`shopLOCATION`, c.`cityname`, c.`cityminlevel` FROM `shopitems` AS si INNER JOIN `shops` AS s ON s.`shopID` = si.`sitemSHOP`
        LEFT JOIN `cities` AS c ON c.`cityid` = s.`shopLOCATION` WHERE si.`sitemITEMID` = ? ORDER BY s.`shopLOCATION` = ? DESC, c.`cityminlevel`, s.`shopNAME` LIMIT 20', [$item, $city])];
    $out['crimes'] = $db->all('SELECT `crimeNAME`, `crimeBRAVE` FROM `crimes` WHERE `crimeSUCCESSITEM` = ? ORDER BY `crimeBRAVE` LIMIT 12', [$item]);
    $out['made'] = $out['makes'] = [];
    foreach ($db->all('SELECT r.`id`, r.`name`, r.`result_item`, r.`result_qty`, r.`min_level`, p.`item` AS `part`, p.`qty`, i.* FROM `v3_recipes` AS r LEFT JOIN `v3_recipe_parts` AS p ON p.`recipe` = r.`id`
            LEFT JOIN `items` AS i ON i.`itmid` = IF(r.`result_item` = ?, p.`item`, r.`result_item`)
            WHERE r.`enabled` = 1 AND (r.`result_item` = ? OR p.`item` = ?) ORDER BY r.`min_level`, r.`id`', [$item, $item, $item]) as $r) {
        if ((int)$r['result_item'] === $item) {
            $out['made'][(int)$r['id']][] = $r;
        } else {
            $out['makes'][(int)$r['id']] = $r;
        }
    }
    // everything of it for sale, wherever it stands, the cheapest first and lots after it: what players ask, and apart from that what residents do
    $out['sale'] = ['held' => 0, 'listed' => 0, 'players' => [], 'residents' => []];
    foreach ($db->all('SELECT h.`held`, s.* FROM (SELECT COALESCE(SUM(`inv_qty`), 0) AS `held` FROM `inventory` WHERE `inv_itemid` = ?) AS h LEFT JOIN (SELECT im.*, u.`username`, u.`user_level` FROM ' . market_everywhere('', $item) . " AS im
            INNER JOIN `users` AS u ON u.`userid` = im.`imADDER`) AS s ON 1 = 1 ORDER BY s.`at` = 'a', s.`imPRICE`, s.`imID` LIMIT 500", [$item]) as $r) {
        $out['sale']['held'] = (int)$r['held'];
        if ($r['at'] !== null) {
            $out['sale']['listed'] += (int)$r['imQTY'];
            $out['sale'][real_person($r) ? 'players' : 'residents'][] = $r;
        }
    }
    $out['cities'] = array_column($db->all('SELECT `cityid`, `cityname` FROM `cities` ORDER BY `cityid`'), 'cityname', 'cityid');
    return $out;
}
