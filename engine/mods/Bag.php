<?php
declare(strict_types=1);

/**
 * What a player carries: using it, wearing it, selling it, sending it, and the inventory page itself.
 *
 * Every change is one transaction that starts by locking the players in it, lowest id first, so the same request sent
 * from ten logins happens once and two players trading with each other at the same moment wait for one another.
 */

/** The most of one thing that can be bought, sold, sent or listed in one go. Keeps price x quantity a sane number. */
const MCC_ITEM_MOST = 100000;
/** The highest price each a listing can ask. The money column holds 2,147,483,647. */
const MCC_PRICE_MOST = 2000000000;
/** The places something can be worn, in the order they are shown: column => [words, what it holds, icon]. */
const MCC_SLOTS = ['equip_primary' => ['Primary weapon', 'weapon', 'swords'], 'equip_secondary' => ['Second weapon', 'weapon', 'swords'], 'equip_armor' => ['Armour', 'armor', 'shield']];

/** What an item may change, by where it is kept. Anything else in an item's effect is ignored. */
const MCC_EFFECT_BARS = ['energy' => 'energy', 'will' => 'will', 'brave' => 'brave', 'hp' => 'health'];
const MCC_EFFECT_STATS = ['strength' => 'strength', 'agility' => 'agility', 'guard' => 'guard', 'labour' => 'labour', 'IQ' => 'IQ'];
const MCC_EFFECT_OTHERS = ['money' => 'money', 'crystals' => 'crystals', 'cybermoney' => 'cyber bank money', 'bankmoney' => 'bank money', 'exp' => 'EXP', 'crimexp' => 'crime EXP',
    'hospital' => 'minutes in hospital', 'jail' => 'minutes in jail', 'maxenergy' => 'top energy', 'maxwill' => 'top will', 'maxbrave' => 'top brave', 'maxhp' => 'top health',
    'donatordays' => 'days of membership', 'cdays' => 'days of your course', 'mailban' => 'days of mail ban', 'fedjail' => 'federal jail'];
/** Which of them the outcome card has a chip for. */
const MCC_EFFECT_CHIPS = ['energy' => 'energy', 'will' => 'will', 'brave' => 'brave', 'hp' => 'hp', 'strength' => 'strength', 'agility' => 'agility', 'guard' => 'guard',
    'labour' => 'labour', 'IQ' => 'iq', 'money' => 'money', 'crystals' => 'crystals', 'exp' => 'exp', 'hospital' => 'hospital', 'jail' => 'jail'];

/** Lock these players' rows until the transaction ends. Always in the same order, so two trades cannot lock each other out. */
function players_lock(int ...$ids): void
{
    global $db;
    sort($ids);
    foreach (array_unique($ids) as $id) {
        $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$id]);
    }
}

/** The player a form names, by number or by name: a row of userid, username and lastip, or null. */
function player_find(string $who): ?array
{
    global $db;
    $who = trim($who);
    if ($who === '') {
        return null;
    }
    $by = ctype_digit($who) && strlen($who) < 11 ? '`userid`' : '`username`';
    return $db->row("SELECT `userid`, `username`, `lastip` FROM `users` WHERE {$by} = ? LIMIT 1", [$who]);
}

/** One stack from a player's inventory with everything about the item, or null. */
function bag_stack(int $userid, int $inv_id): ?array
{
    global $db;
    return $db->row('SELECT iv.`inv_id`, iv.`inv_qty`, i.*, t.`itmtypename` FROM `inventory` AS iv INNER JOIN `items` AS i ON i.`itmid` = iv.`inv_itemid`
        LEFT JOIN `itemtypes` AS t ON t.`itmtypeid` = i.`itmtype` WHERE iv.`inv_id` = ? AND iv.`inv_userid` = ?', [$inv_id, $userid]);
}

/** An item's working effects: a list of ['stat', 'up' (bool), 'amount' (float), 'percent' (bool)]. */
function item_effects(array $item): array
{
    $out = [];
    for ($n = 1; $n <= 3; $n++) {
        if (empty($item["effect{$n}_on"])) {
            continue;
        }
        $e = @unserialize((string)$item["effect{$n}"], ['allowed_classes' => false]);
        $stat = is_array($e) && is_string($e['stat'] ?? null) ? $e['stat'] : '';
        if (isset(MCC_EFFECT_BARS[$stat]) || isset(MCC_EFFECT_STATS[$stat]) || isset(MCC_EFFECT_OTHERS[$stat])) {
            $out[] = ['stat' => $stat, 'up' => ($e['dir'] ?? '') === 'pos', 'amount' => abs((float)($e['inc_amount'] ?? 0)), 'percent' => ($e['inc_type'] ?? '') === 'percent'];
        }
    }
    return $out;
}

/** What an item does, in a few words: "Power 10", "+5 energy, -10% will". HTML; '' when it does nothing. */
function item_does(array $item): string
{
    $out = [];
    if (($item['weapon'] ?? 0) > 0) {
        $out[] = 'Weapon, power ' . number_format((float)$item['weapon']);
    }
    if (($item['armor'] ?? 0) > 0) {
        $out[] = 'Armour, defence ' . number_format((float)$item['armor']);
    }
    foreach (item_effects($item) as $e) {
        $out[] = ($e['up'] ? '+' : '&minus;') . (in_array($e['stat'], ['money', 'bankmoney', 'cybermoney'], true) && !$e['percent'] ? '$' : '') . number_format($e['amount']) . ($e['percent'] ? '%' : '') . ' '
            . (MCC_EFFECT_BARS[$e['stat']] ?? MCC_EFFECT_STATS[$e['stat']] ?? MCC_EFFECT_OTHERS[$e['stat']]);
    }
    return implode(', ', $out);
}

/** The picture of an item (engine/ItemArt.php). */
function item_icon(array $item, int $size = 40): string
{
    return item_art($item, $size);
}

/** Write a line to one of v2's trade logs. The columns are in the table's own order, after its number. */
function trade_log(string $table, array $values): void
{
    global $db;
    if (!in_array($table, ['itembuylogs', 'itemselllogs', 'itemxferlogs', 'imarketaddlogs', 'imbuylogs', 'imremovelogs', 'cashxferlogs', 'crystalxferlogs', 'bankxferlogs'], true)) {
        throw new InvalidArgumentException('Not a trade log: ' . $table);
    }
    $db->run("INSERT INTO `{$table}` VALUES (NULL" . str_repeat(', ?', count($values)) . ')', $values);
}

/** Use one of an item. Returns the outcome to show. */
function item_use(int $userid, int $inv_id): string
{
    global $db;
    $item = bag_stack($userid, $inv_id);
    if ($item === null) {
        return play_outcome('info', 'It is not there', 'Invalid item ID. You may have used the last one already.');
    }
    $effects = item_effects($item);
    if (!$effects) {
        return play_outcome('info', 'Nothing to use', 'Sorry, this item cannot be used as it has no effect.');
    }
    $columns = array_values(array_unique(array_column($effects, 'stat')));
    foreach ($columns as $c) {
        if (isset(MCC_EFFECT_BARS[$c])) {
            $columns[] = 'max' . $c;
        }
    }
    $read = 'SELECT `' . implode('`, `', array_unique($columns)) . '` FROM `users` INNER JOIN `userstats` USING (`userid`) WHERE `userid` = ?';
    $before = $after = [];
    // The item is used up first, in one statement that refuses if it is not there; only then does it take effect.
    $used = $db->attempt(function () use ($db, $userid, $inv_id, $effects, $read, &$before, &$after): bool {
        players_lock($userid);
        if (!item_take_row($userid, $inv_id, 1)) {
            return false;
        }
        $before = $now = $db->row($read . ' FOR UPDATE', [$userid]);
        foreach ($effects as $e) {
            $stat = $e['stat'];
            $bar = isset(MCC_EFFECT_BARS[$stat]);
            $table = isset(MCC_EFFECT_STATS[$stat]) ? 'userstats' : 'users';
            $by = $e['percent'] ? round(abs((float)$now[$bar ? 'max' . $stat : $stat]) / 100 * $e['amount']) : $e['amount'];
            if (!$e['up']) {
                // an unopened bank account (-1) is left alone
                $db->run("UPDATE `{$table}` SET `{$stat}` = GREATEST(`{$stat}` - ?, LEAST(`{$stat}`, 0)) WHERE `userid` = ?", [$by, $userid]);
            } elseif ($bar) {
                $db->run("UPDATE `users` SET `{$stat}` = LEAST(GREATEST(`{$stat}`, `max{$stat}`), `{$stat}` + ?) WHERE `userid` = ?", [$by, $userid]);
            } elseif ($stat === 'donatordays') {
                member_add($userid, 1, (int)$by);          // days as a Regular, changed into the tier the player holds
            } else {
                $db->run("UPDATE `{$table}` SET `{$stat}` = `{$stat}` + ? WHERE `userid` = ?" . (in_array($stat, ['bankmoney', 'cybermoney'], true) ? " AND `{$stat}` >= 0" : ''), [$by, $userid]);
            }
        }
        $after = $db->row($read, [$userid]);
        foreach (['money', 'crystals', 'bankmoney', 'cybermoney'] as $wallet) {
            if (isset($after[$wallet])) {
                ledger_add($userid, $wallet, (int)$after[$wallet] - (int)$before[$wallet], 'used an item');
            }
        }
        return true;
    });
    if (!$used) {
        return play_outcome('info', 'It is not there', 'Invalid item ID. You may have used the last one already.');
    }
    $gains = [];
    $words = [];
    $better = true;
    foreach (array_unique(array_column($effects, 'stat')) as $stat) {
        $by = (float)$after[$stat] - (float)$before[$stat];
        $by = $by === floor($by) ? (int)$by : round($by, 2);
        $harm = in_array($stat, ['hospital', 'jail', 'mailban', 'fedjail', 'cdays'], true);
        $better = $better && ($harm ? $by <= 0 : $by >= 0);
        if ($by == 0) {
            $words[] = ucfirst(MCC_EFFECT_BARS[$stat] ?? MCC_EFFECT_STATS[$stat] ?? MCC_EFFECT_OTHERS[$stat]) . ' stayed as it was.';
        } elseif (isset(MCC_EFFECT_CHIPS[$stat]) && !($harm && $by < 0)) {
            $gains[MCC_EFFECT_CHIPS[$stat]] = $by;
        } else {
            $words[] = ($by > 0 ? '+' : '&minus;') . number_format(abs($by)) . ' ' . MCC_EFFECT_OTHERS[$stat] . '.';
        }
    }
    return play_outcome($better ? 'win' : 'lose', e($item['itmname']) . ' used successfully', implode(' ', $words), $gains);
}

/** Put one of an item in a slot; whatever was there goes back in the bag. Returns the outcome to show. */
function item_equip(int $userid, int $inv_id, string $slot): string
{
    global $db;
    $item = bag_stack($userid, $inv_id);
    if ($item === null) {
        return play_outcome('info', 'It is not there', 'Invalid item ID.');
    }
    if (!isset(MCC_SLOTS[$slot])) {
        return play_outcome('info', 'Not a slot', 'This slot ID is not valid.');
    }
    if ($item[MCC_SLOTS[$slot][1]] <= 0) {
        return play_outcome('info', 'It does not fit', 'This item cannot be equipped to this slot.');
    }
    if (($big = family_too_big($userid, $item)) !== null) {
        return play_outcome('info', 'Not yet', $big);
    }
    $old = 0;
    $done = $db->attempt(function () use ($db, $userid, $inv_id, $slot, $item, &$old): bool {
        players_lock($userid);
        $old = (int)$db->value("SELECT `{$slot}` FROM `users` WHERE `userid` = ? FOR UPDATE", [$userid]);
        $piece = $db->value('SELECT 1 FROM `v4_arms` WHERE `owner` = ? AND `place` = ? LIMIT 1', [$userid, $slot]) !== null;      // one with papers is not "one of those"
        if (($old === (int)$item['itmid'] && !$piece) || !item_take_row($userid, $inv_id, 1)) {
            return false;
        }
        $kept = arms_clear_slot($userid, $slot);                  // a thing with papers goes back in the bag as itself (engine/mods/Arms.php)
        $db->run("UPDATE `users` SET `{$slot}` = ? WHERE `userid` = ?", [(int)$item['itmid'], $userid]);
        if (!$kept && $old > 0) {
            item_add($userid, $old, 1);
        }
        return true;
    });
    if (!$done) {
        return $old === (int)$item['itmid'] ? play_outcome('info', 'Already on', 'You already have a ' . e($item['itmname']) . ' in that slot.')
            : play_outcome('info', 'It is not there', 'That could not be equipped. Please try again.');
    }
    return play_outcome('win', e($item['itmname']) . ' equipped successfully', $old > 0 ? 'What you had there is back in your bag.' : '');
}

/** Take off what is in a slot. Returns the outcome to show. */
function item_unequip(int $userid, string $slot): string
{
    global $db;
    if (!isset(MCC_SLOTS[$slot])) {
        return play_outcome('info', 'Not a slot', 'This slot ID is not valid.');
    }
    $done = $db->attempt(function () use ($db, $userid, $slot): bool {
        players_lock($userid);
        $item = (int)$db->value("SELECT `{$slot}` FROM `users` WHERE `userid` = ? FOR UPDATE", [$userid], 0);
        if ($item <= 0) {
            return false;
        }
        $kept = arms_clear_slot($userid, $slot);                  // before the slot is emptied: it looks at what is in it
        $db->run("UPDATE `users` SET `{$slot}` = 0 WHERE `userid` = ?", [$userid]);
        if (!$kept) {
            item_add($userid, $item, 1);
        }
        return true;
    });
    return $done ? play_outcome('win', MCC_SLOTS[$slot][0] . ' successfully unequipped', 'It is back in your bag.')
        : play_outcome('info', 'Nothing there', 'You do not have anything equipped in this slot.');
}

/** Sell some of a stack to a shop. Returns the outcome to show. */
function item_sell(int $userid, int $inv_id, int $qty): string
{
    global $db, $ir;
    $item = bag_stack($userid, $inv_id);
    if ($item === null) {
        return play_outcome('info', 'It is not there', 'Invalid item ID.');
    }
    if ($qty < 1) {
        return play_outcome('info', 'How many?', 'Say how many you want to sell.');
    }
    $price = max(0, market_sell_price($item, (int)$ir['location'])) * $qty;
    if ($qty > MCC_ITEM_MOST || !$db->attempt(function () use ($userid, $inv_id, $qty, $price, $item, $ir): bool {
        players_lock($userid);
        if (!item_take_row($userid, $inv_id, $qty) || !wallet_give($userid, 'money', $price)) {
            return false;
        }
        trade_log('itemselllogs', [$userid, $item['itmid'], $price, $qty, time(), "{$ir['username']} sold {$qty} {$item['itmname']}(s) for " . money_formatter($price)]);
        return true;
    })) {
        return play_outcome('info', 'Not that many', 'You are trying to sell more than you have!');
    }
    market_traded($item, (int)$ir['location'], -$qty);
    return play_outcome('win', "You sold {$qty} " . e($item['itmname']), '', ['money' => $price]);
}

/** Send some of a stack to another player. Returns the outcome to show. */
function item_send(int $userid, int $inv_id, string $who, int $qty): string
{
    global $db, $ir;
    $item = bag_stack($userid, $inv_id);
    if ($item === null) {
        return play_outcome('info', 'It is not there', 'Invalid item ID.');
    }
    if ($qty < 1) {
        return play_outcome('info', 'How many?', 'Say how many you want to send.');
    }
    $to = player_find($who);
    if ($to === null) {
        return play_outcome('info', 'No such player', 'You are trying to send to an invalid user! Check the name or ID.');
    }
    $to_id = (int)$to['userid'];
    if ($to_id === $userid) {
        return play_outcome('info', 'That is you', 'You cannot send items to yourself.');
    }
    if ($qty > MCC_ITEM_MOST || !$db->attempt(function () use ($userid, $inv_id, $qty, $to_id, $to, $item, $ir): bool {
        players_lock($userid, $to_id);
        if (!item_take_row($userid, $inv_id, $qty)) {
            return false;
        }
        item_add($to_id, (int)$item['itmid'], $qty);
        event_add($to_id, "You received {$qty} " . e($item['itmname']) . " from <a href='viewuser.php?u={$userid}'>" . e($ir['username']) . '</a>');
        trade_log('itemxferlogs', [$userid, $to_id, $item['itmid'], $qty, time(), $ir['lastip'], $to['lastip']]);
        return true;
    })) {
        return play_outcome('info', 'Not that many', 'You are trying to send more than you have!');
    }
    return play_outcome('win', "You sent {$qty} " . e($item['itmname']), 'To ' . e($to['username']) . '.');
}

/**
 * The inventory: what is worn at the top, then the stacks. With $open, that stack's own sheet (use, wear, sell, send,
 * list) stands above the rest. Every page that does something with a stack ends by showing this.
 */
function bag_page(string $said = '', int $open = 0): void
{
    global $db, $userid, $ir;
    $worn = $db->row('SELECT `' . implode('`, `', array_keys(MCC_SLOTS)) . '` FROM `users` WHERE `userid` = ?', [$userid]);
    $names = array_column($db->all('SELECT * FROM `items` WHERE `itmid` IN (?, ?, ?)', array_values($worn)), null, 'itmid');
    $stacks = $db->all('SELECT iv.`inv_id`, iv.`inv_qty`, i.*, t.`itmtypename` FROM `inventory` AS iv INNER JOIN `items` AS i ON i.`itmid` = iv.`inv_itemid`
        LEFT JOIN `itemtypes` AS t ON t.`itmtypeid` = i.`itmtype` WHERE iv.`inv_userid` = ? AND iv.`inv_qty` > 0 ORDER BY t.`itmtypename`, i.`itmname`, iv.`inv_id`', [$userid]);
    $pieces = arms_list($userid);                        // the ones with papers (engine/mods/Arms.php): they are not in any stack
    $on = array_column(array_filter($pieces, fn (array $p): bool => isset(MCC_SLOTS[$p['place']])), null, 'place');
    $token = request_csrf_code('bag');
    if (ui_here() !== 'inventory.php') {
        echo "<link href='" . ui_file('css/page/inventory.css') . "' rel='stylesheet' />";
    }
    echo "<h3>Inventory</h3>{$said}<ul class='slots'>";
    foreach (MCC_SLOTS as $slot => [$words, , $icon]) {
        $item = $names[$worn[$slot]] ?? null;
        $piece = $item !== null && ($on[$slot]['item'] ?? 0) === (int)$item['itmid'] ? $on[$slot] : null;
        echo "<li class='" . ($item ? 'has' : 'bare') . "'>" . ($item ? item_icon($item, 56) : ui_icon($icon, 34)) . "<span><small>{$words}</small><b>" . ($piece ? "<a href='arms.php?piece={$piece['id']}'>" . arms_title($piece) . '</a>' : ($item ? "<a href='iteminfo.php?ID={$item['itmid']}'>" . e($item['itmname']) . '</a>' : 'Nothing')) . '</b>'
            . ($item ? '<em>' . ($piece ? "Condition {$piece['cond']} of 100" : item_does($item)) . '</em>' : '') . '</span>'
            . ($item ? play_form("unequip.php?type={$slot}", 'bag', "<button class='ghost'>Take off</button>", [], '', $token) : '') . '</li>';
    }
    $loose = array_filter($pieces, fn (array $p): bool => $p['place'] === 'bag');
    echo "</ul><p class='pieces'>" . ($loose ? 'Also in your bag, with their papers: ' . implode(', ', array_map(fn (array $p): string => "<a href='arms.php?piece={$p['id']}'>" . arms_title($p) . '</a>', $loose)) . '. ' : '')
        . "<a href='arms.php'>Grist&rsquo;s</a> writes papers for weapons and armour, fits parts and does repairs.</p>";
    foreach ($stacks as $i) {
        if ((int)$i['inv_id'] === $open) {
            echo bag_sheet($i, $token);
        }
    }
    if (!$stacks) {
        echo "<p class='empty'>Your bag is empty. The <a href='shops.php'>shops</a> sell the basics; the <a href='itemmarket.php'>item market</a> has the rest.</p>";
        return;
    }
    $type = null;
    $worth = 0;
    foreach ($stacks as $i) {
        if ($type !== $i['itmtypename']) {
            echo ($type === null ? '' : '</ul>') . '<h4>' . e($i['itmtypename'] ?? 'Everything else') . "</h4><ul class='bag'>";
            $type = $i['itmtypename'];
        }
        $worth += market_sell_price($i, (int)$ir['location']) * (int)$i['inv_qty'];
        $quick = '';
        if (item_effects($i)) {
            $quick = play_form("itemuse.php?ID={$i['inv_id']}", 'bag', '<button>Use</button>', [], '', $token);
        } elseif ($i['weapon'] > 0) {
            $quick = play_form("equip_weapon.php?ID={$i['inv_id']}", 'bag', '<button>Equip</button>', ['type' => 'equip_primary'], '', $token);
        } elseif ($i['armor'] > 0) {
            $quick = play_form("equip_armor.php?ID={$i['inv_id']}", 'bag', '<button>Wear</button>', ['type' => 'equip_armor'], '', $token);
        }
        echo '<li' . ((int)$i['inv_id'] === $open ? " class='open'" : '') . '>' . item_icon($i, 44) . "<span><b><a href='inventory.php?ID={$i['inv_id']}'>" . e($i['itmname']) . '</a>' . ($i['inv_qty'] > 1 ? ' <i>&times;' . number_format($i['inv_qty']) . '</i>' : '') . '</b><small>'
            . (item_does($i) ?: ($i['itmsellprice'] > 0 ? 'Sells for ' . money_formatter(market_sell_price($i, (int)$ir['location'])) : 'No use and no price')) . "</small></span>{$quick}<a class='btn ghost' href='inventory.php?ID={$i['inv_id']}' aria-label='Sell, send or list " . e($i['itmname']) . "'>Trade</a></li>";
    }
    echo '</ul>' . ($worth > 0 ? "<p class='quiet'>A shop would give you " . money_formatter($worth) . ' for the lot.</p>' : '');
}

/** One stack, with everything that can be done with it. */
function bag_sheet(array $i, string $token): string
{
    global $ir;
    $id = (int)$i['inv_id'];
    $most = min((int)$i['inv_qty'], MCC_ITEM_MOST);
    $qty = fn (string $name, string $for): string => "<label>How many<input type='number' id='{$for}' name='{$name}' min='1' max='{$most}' value='1' inputmode='numeric' required /></label>";
    $do = '';
    if (item_effects($i)) {
        $do .= play_form("itemuse.php?ID={$id}", 'bag', '<button>Use one</button>', [], '', $token);
    }
    if ($i['weapon'] > 0) {
        $do .= play_form("equip_weapon.php?ID={$id}", 'bag', "<button name='type' value='equip_primary'>Primary weapon</button> <button class='ghost' name='type' value='equip_secondary'>Second weapon</button>", [], '', $token);
    }
    if ($i['armor'] > 0) {
        $do .= play_form("equip_armor.php?ID={$id}", 'bag', '<button>Wear it</button>', ['type' => 'equip_armor'], '', $token);
    }
    $sell = $i['itmsellprice'] > 0
        ? '<p>A shop here pays ' . money_formatter(market_sell_price($i, (int)$ir['location'])) . ' each.</p>' . play_form("itemsell.php?ID={$id}", 'bag', $qty('qty', 'sell-n') . "<button class='ghost'>Sell</button>", [], '', $token)
        : '<p>No shop wants it.</p>' . play_form("itemsell.php?ID={$id}", 'bag', $qty('qty', 'sell-n') . "<button class='ghost'>Throw away</button>", [], '', $token);
    return "<section class='sheet' id='sheet'><header>" . item_icon($i, 72) . '<div><h4>' . e($i['itmname']) . '</h4><p>You have ' . number_format($i['inv_qty']) . '. ' . (item_does($i) ?: 'It does nothing by itself') . ". <a href='iteminfo.php?ID={$i['itmid']}'>More about it</a></p></div><a class='btn ghost' href='inventory.php'>Close</a></header>"
        . ($do !== '' ? "<div class='sheet-do'>{$do}</div>" : '')
        . "<div class='sheet-trade'><div><h5>Sell</h5>{$sell}</div><div><h5>Send</h5><p>It arrives at once.</p>"
        . play_form("itemsend.php?ID={$id}", 'bag', "<label>Name or ID<input type='text' name='user' id='send-to' maxlength='40' required /></label>" . $qty('qty', 'send-n') . "<button class='ghost'>Send</button>", [], '', $token)
        . "</div><div><h5>List on the <a href='itemmarket.php'>item market</a></h5><p>Your price. It waits there until somebody pays it.</p>"
        . play_form("imadd.php?ID={$id}", 'bag', $qty('QTY', 'list-n') . "<label>Price each<input type='number' name='price' id='list-p' min='1' max='" . MCC_PRICE_MOST . "' inputmode='numeric' required /></label><label>In<select name='currency' id='list-c'><option value='money'>Money</option><option value='crystals'>Crystals</option></select></label><button class='ghost'>List</button>", [], '', $token)
        . '</div></div></section>';
}

/** Whether the form just sent carries the inventory's token. The outcome to show when it does not. */
function bag_sent(?string &$said): bool
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return false;
    }
    if (!verify_csrf_code('bag', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
        return false;
    }
    return true;
}
