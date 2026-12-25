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
$action = in_str('action', 20, '', $_GET);
staff_need($action === 'giveitem' ? 'credit_item' : 'manage_items');

/** What an item can change, in the words staff know it by. */
const MCC_ITEM_STATS = ['energy' => 'Energy', 'will' => 'Will', 'brave' => 'Brave', 'hp' => 'Health', 'strength' => 'Strength', 'agility' => 'Agility', 'guard' => 'Guard', 'labour' => 'Labour', 'IQ' => 'IQ',
    'hospital' => 'Hospital time', 'jail' => 'Jail time', 'money' => 'Money', 'crystals' => 'Gold', 'cdays' => 'Course days left', 'bankmoney' => 'Bank money', 'cybermoney' => 'Cyber bank money', 'crimexp' => 'Crime EXP'];

if ($action === 'giveitem')
{
    $said = '';
    if (staff_sent('give_item', $said))
    {
        $to = player_find(in_str('user', 40, '', $_POST));
        $item = $db->row('SELECT * FROM `items` WHERE `itmid` = ?', [in_int('item', 0, $_POST)]);
        $raw = in_str('qty', 10, '', $_POST);
        if ($to === null || $item === null)
        {
            $said = staff_error($to === null ? 'There is no such player. Give the name or the ID.' : 'There is no such item.');
        }
        elseif ((int) $to['userid'] === (int) $GLOBALS['userid'] && !check_access('administrator'))
        {
            $said = staff_error('You cannot give things to yourself.');
        }
        elseif (!ctype_digit($raw) || $raw < 1 || $raw > MCC_ITEM_MOST)
        {
            $said = staff_error('How many must be a whole number from 1 to ' . number_format(MCC_ITEM_MOST) . '.');
        }
        elseif (!staff_may_touch((int) $to['userid']))
        {
            $said = staff_error('That player holds a staff role above yours.');
        }
        else
        {
            $worth = max((int) $item['itmbuyprice'], (int) $item['itmsellprice']) * (int) $raw;
            $unsure = staff_priceless($item) && staff_limited() !== '';
            $give = fn (): bool => $db->attempt(function () use ($db, $to, $item, $raw, $worth, $unsure): bool {
                players_lock((int) $to['userid'], (int) $GLOBALS['userid']);
                // a rank with a limit on money has the same limit on things, by their price
                if ($unsure || (($left = staff_left_today('money')) !== null && $worth > $left))
                {
                    return false;
                }
                if ($left !== null)
                {
                    $db->insert('v4_staff_acts', ['by' => (int) $GLOBALS['userid'], 'target' => (int) $to['userid'], 'kind' => 'item', 'amount' => $worth, 'reason' => typed_back("{$raw} of {$item['itmname']}"), 'at' => time()]);
                }
                item_add((int) $to['userid'], (int) $item['itmid'], (int) $raw);
                stafflog_add("Gave {$raw} of {$item['itmname']} [{$item['itmid']}] to {$to['username']} [{$to['userid']}]");
                return true;
            });
            $gave = false;
            // the day is added up under the same lock as for money, so the two cannot both have the last of it
            $busy = staff_alone(function () use ($give, &$gave): ?string {
                $gave = $give();
                return null;
            });
            $said = $busy !== null ? staff_error($busy) : ($gave ? staff_done("{$to['username']} got {$raw} of {$item['itmname']}.") : staff_error($unsure ? 'Its price does not say what that is worth, and your rank has a limit on what it gives in a day. Ask somebody higher.' : 'That is worth ' . money_formatter($worth) . ', more than your rank has left to give today. Ask somebody higher.'));
        }
    }
    echo staff_page_head('Give an item to a player', 'It goes straight into their bag. The staff log keeps your name on it.') . $said
        . staff_form('staff_items.php?action=giveitem', 'give_item', staff_field('Player, name or ID', 'user', in_str('user', 40) ?: (string) (in_int('XID', 0, $_GET) ?: '')) . staff_select('Item', 'item', staff_options('items', 'itmid', 'itmname'), in_int('item')) . staff_field('How many', 'qty', 1, 'number'), 'Give it');
    $h->endpage();
    exit;
}
if (in_array($action, ['newitemtype', 'edititemtype', 'killitemtype'], true))
{
    $held = fn (array $r): int => (int) $db->value('SELECT COUNT(*) FROM `items` WHERE `itmtype` = ?', [$r['itmtypeid']]);
    staff_records('staff_items.php', $action, [
        'one' => 'item type', 'title' => 'Item types', 'table' => 'itemtypes', 'key' => 'itmtypeid', 'name' => 'itmtypename', 'order' => '`itmtypename`',
        'add' => 'newitemtype', 'edit' => 'edititemtype', 'delete' => 'killitemtype',
        'fields' => ['itmtypename' => ['Name', 'text']], 'heads' => ['Items'], 'cells' => fn ($r) => [number_format($held($r))],
        'impact' => fn ($r) => staff_count($held($r), 'item') . ' of this type.',
        'deleting' => fn ($r) => $held($r) > 0 ? 'Items of this type exist. Give them another type first.' : null,
    ]);
    $h->endpage();
    exit;
}

$types = staff_options('itemtypes', 'itmtypeid', 'itmtypename');
/** The three effects, as they were typed: "effect1" => [on, stat, dir, inc_type, inc_amount]. */
$typed_effects = function (): array {
    $out = [];
    for ($n = 1; $n <= 3; $n++)
    {
        $out[$n] = ['on' => !empty($_POST["effect{$n}on"]), 'stat' => in_choice("effect{$n}stat", array_keys(MCC_ITEM_STATS), 'energy', $_POST), 'dir' => in_choice("effect{$n}dir", ['pos', 'neg'], 'pos', $_POST),
            'inc_type' => in_choice("effect{$n}type", ['figure', 'percent'], 'figure', $_POST), 'inc_amount' => in_str("effect{$n}amount", 12, '0', $_POST)];
    }
    return $out;
};
staff_records('staff_items.php', $action, [
    'one' => 'item', 'title' => 'Items', 'table' => 'items', 'key' => 'itmid', 'name' => 'itmname', 'order' => '`itmname`, `itmid`',
    'add' => 'newitem', 'edit' => 'edititem', 'delete' => 'killitem',
    'fields' => [
        'itmname' => ['Name', 'text'],
        'itmtype' => ['Type', 'select', $types],
        'itmdesc' => ['Description', 'textarea'],
        'itmbuyprice' => ['Price in a shop', 'number', 0, 2000000000],
        'itmsellprice' => ['A shop pays', 'number', 0, 2000000000, 'value' => 0],
        'itmbuyable' => ['Shops may sell it', 'check', 'value' => 1],
        'weapon' => ['Weapon power', 'number', 0, 1000000000, 'value' => 0, 'hint' => '0 if it is not a weapon.'],
        'armor' => ['Armour defence', 'number', 0, 1000000000, 'value' => 0, 'hint' => '0 if it is not armour.'],
    ],
    'more_form' => function (?array $r) use ($typed_effects): string {
        // what was typed when the form comes back with a mistake in it; else what the item has
        $sent = $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['effect1stat']) ? $typed_effects() : null;
        $out = '';
        for ($n = 1; $n <= 3; $n++)
        {
            $e = $sent[$n] ?? (($r["effect{$n}"] ?? '') !== '' ? @unserialize($r["effect{$n}"], ['allowed_classes' => false]) : null);
            $e = (is_array($e) ? $e : []) + ['on' => !empty($r["effect{$n}_on"]), 'stat' => 'energy', 'dir' => 'pos', 'inc_type' => 'figure', 'inc_amount' => 0];
            $out .= "<fieldset class='sf-wide'><legend>When used, effect {$n}</legend><div class='sf-grid'>" . staff_field('Active', "effect{$n}on", (bool) $e['on'], 'checkbox') . staff_select('Changes', "effect{$n}stat", MCC_ITEM_STATS, $e['stat'])
                . staff_select('Which way', "effect{$n}dir", ['pos' => 'Up', 'neg' => 'Down'], $e['dir']) . staff_field('By', "effect{$n}amount", $e['inc_amount'], 'number') . staff_select('Counted', "effect{$n}type", ['figure' => 'As a number', 'percent' => 'In percent'], $e['inc_type']) . '</div></fieldset>';
        }
        return $out;
    },
    'icon' => fn ($r) => item_icon($r, 30),
    'preview' => function (array $v, int $id) use ($typed_effects, $types, $db): string {
        foreach ($typed_effects() as $n => $e) {
            $v["effect{$n}_on"] = (int) $e['on'];
            $v["effect{$n}"] = serialize(['stat' => $e['stat'], 'dir' => $e['dir'], 'inc_type' => $e['inc_type'], 'inc_amount' => (int) $e['inc_amount']]);
        }
        $n = fn (string $k): int => (int) ($v[$k] ?? 0);
        $odd = [];
        foreach (['weapon' => 'weapon', 'armor' => 'piece of armour'] as $col => $word) {
            if ($n($col) > 0 && $n('itmbuyprice') > 0) {
                $near = $db->row("SELECT MAX(`{$col}`) AS `m`, (SELECT MAX(`{$col}`) FROM `items` WHERE `itmid` <> ?) AS `top` FROM `items` WHERE `{$col}` > 0 AND `itmbuyable` = 1 AND `itmbuyprice` BETWEEN 1 AND ? AND `itmid` <> ?", [$id, $n('itmbuyprice'), $id]);
                if ((int) $near['m'] > 0 && $n($col) > 1.5 * $near['m']) {
                    $odd[] = "The best {$word} for this money or less has " . number_format((int) $near['m']) . '. This has ' . number_format($n($col)) . '.';
                } elseif ((int) $near['m'] > 2 * $n($col)) {
                    $odd[] = "A {$word} twice as good costs the same or less, so nobody will buy this.";
                }
                if ((int) $near['top'] > 0 && $n($col) > 1.5 * $near['top']) {
                    $odd[] = 'It is far stronger than anything else in the game, whose best is ' . number_format((int) $near['top']) . '.';
                }
            }
        }
        if ($n('itmbuyable') && $n('itmsellprice') > $n('itmbuyprice')) {
            $odd[] = 'A shop pays more for it than it asks. That is free money, and cannot be saved.';
        } elseif ($n('itmbuyable') && $n('itmbuyprice') > 0 && $n('itmsellprice') > 0.9 * $n('itmbuyprice')) {
            $odd[] = 'A shop buys it back for nearly the full price, so it works as a safe place for money.';
        }
        foreach (item_effects($v) as $e) {
            if (in_array($e['stat'], ['money', 'bankmoney', 'cybermoney'], true) && $e['up'] && ($e['percent'] || ($n('itmbuyable') && $e['amount'] >= $n('itmbuyprice')))) {
                $odd[] = 'Using it gives back as much money as it costs, or more.';
            } elseif ($e['percent'] && $e['amount'] > 100) {
                $odd[] = 'An effect of more than 100 percent.';
            } elseif (in_array($e['stat'], ['strength', 'agility', 'guard', 'labour', 'IQ'], true) && $e['up'] && $e['percent']) {
                $odd[] = 'It raises a stat by a share of itself, so it is worth the most to whoever is strongest already.';
            }
        }
        return "<p class='pv-h'>What players see</p><div class='pv-card'><span class='shelf-pic'>" . item_icon($v, 34) . '</span><div><b>' . e((string) (($v['itmname'] ?? '') !== '' ? $v['itmname'] : 'No name yet')) . '</b><small>' . e((string) ($types[$v['itmtype'] ?? 0] ?? 'No type')) . '</small><p>' . e((string) ($v['itmdesc'] ?? '')) . '</p><p>' . (item_does($v) ?: 'Does nothing when used.') . '</p><p><b>'
            . ($n('itmbuyable') ? money_formatter($n('itmbuyprice')) : 'Not sold in shops') . '</b>, a shop pays ' . money_formatter($n('itmsellprice')) . '</p></div></div>' . staff_odd(array_unique($odd));
    },
    'heads' => ['Type', 'Price', 'Sells for', 'Does'],
    'cells' => fn ($r) => [e($types[$r['itmtype']] ?? 'None'), $r['itmbuyable'] ? money_formatter($r['itmbuyprice']) : 'Not sold', money_formatter($r['itmsellprice']), item_does($r)],
    'check' => function (array &$new) use ($typed_effects): ?string {
        if ($new['itmbuyable'] && $new['itmsellprice'] > $new['itmbuyprice'])
        {
            return 'A shop would pay more for it than it asks. Players could buy and sell it for free money.';
        }
        foreach ($typed_effects() as $n => $e)
        {
            if (!ctype_digit($e['inc_amount']) || $e['inc_amount'] > 2000000000 || ($e['on'] && $e['inc_amount'] < 1))
            {
                return "Effect {$n} must be by a whole number, 1 or more.";
            }
            if ($e['on'] && $e['inc_type'] === 'percent' && $e['inc_amount'] > 1000)
            {
                return "Effect {$n} is more than 1,000 percent.";
            }
            $new["effect{$n}_on"] = (int) $e['on'];
            unset($e['on']);
            $e['inc_amount'] = (int) $e['inc_amount'];
            $new["effect{$n}"] = serialize($e);
        }
        return null;
    },
    'impact' => fn ($r) => staff_count((int) $db->value('SELECT COUNT(DISTINCT `inv_userid`) FROM `inventory` INNER JOIN `users` ON `userid` = `inv_userid` AND `user_level` <> 0 WHERE `inv_itemid` = ?', [$r['itmid']]), 'player') . ' lose the ' . number_format((int) $db->value('SELECT COALESCE(SUM(`inv_qty`), 0) FROM `inventory` WHERE `inv_itemid` = ?', [$r['itmid']]))
        . ' they carry, and ' . staff_count((int) $db->value('SELECT COUNT(*) FROM `users` WHERE ? IN (`equip_primary`, `equip_secondary`, `equip_armor`) AND `user_level` <> 0', [$r['itmid']]), 'player') . ' the one they are wearing. ' . number_format((int) $db->value('SELECT COUNT(*) FROM `v4_arms` WHERE `item` = ? AND `legend` IS NULL', [$r['itmid']])) . ' that people have kept, with papers, go too. It also leaves the shops, the market, players\' stalls and the crimes that pay with it. Nobody is paid for it.',
    'deleting' => function (array $r) use ($db): ?string {
        $id = (int) $r['itmid'];
        $recipe = $db->value('SELECT r.`name` FROM `v3_recipes` AS r LEFT JOIN `v3_recipe_parts` AS p ON p.`recipe` = r.`id` WHERE r.`result_item` = ? OR p.`item` = ? LIMIT 1', [$id, $id]);
        if ($recipe !== null)
        {
            return "The recipe {$recipe} uses it. Change or delete the recipe first.";
        }
        if ($db->value("SELECT `id` FROM `v3_auctions` WHERE `item` = ? AND `status` = 'open' LIMIT 1 FOR UPDATE", [$id]) !== null)
        {
            return 'It is up for auction and somebody may have money on it. Wait until the auction closes.';
        }
        foreach (['equip_primary', 'equip_secondary', 'equip_armor'] as $slot)
        {
            $db->run("UPDATE `users` SET `{$slot}` = 0 WHERE `{$slot}` = ?", [$id]);
        }
        $db->run('DELETE FROM `shopitems` WHERE `sitemITEMID` = ?', [$id]);
        $db->run('DELETE FROM `itemmarket` WHERE `imITEM` = ?', [$id]);
        want_drop(0, $id);                  // whoever wanted some gets the rest of their money back
        $db->run('DELETE FROM `inventory` WHERE `inv_itemid` = ?', [$id]);
        $db->run('DELETE FROM `v3_stall_stock` WHERE `item` = ?', [$id]);
        // those with papers go too, or each would take up one of its owner's places for ever and never be seen. A legend finds another body (arms_tick)
        $db->run('DELETE `l` FROM `v4_arms_log` AS `l` INNER JOIN `v4_arms` AS `a` ON `a`.`id` = `l`.`piece` WHERE `a`.`item` = ? AND `a`.`legend` IS NULL', [$id]);
        $db->run('DELETE FROM `v4_arms` WHERE `item` = ? AND `legend` IS NULL', [$id]);
        $db->run('UPDATE `crimes` SET `crimeSUCCESSITEM` = 0 WHERE `crimeSUCCESSITEM` = ?', [$id]);
        return null;
    },
]);
$h->endpage();
