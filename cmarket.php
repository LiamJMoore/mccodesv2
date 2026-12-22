<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

// Buying, listing and taking back are in engine/mods/Market.php.
global $db, $ir, $userid, $h;
require_once('globals.php');
$action = in_choice('action', ['buy', 'remove', 'add'], '', $_GET);
$id = in_int('ID', 0, $_GET);
$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action !== '')
{
    $said = !verify_csrf_code('cmarket', in_str('verf', 64, '', $_POST)) ? play_expired() : match ($action)
    {
        'buy' => crystals_buy($userid, $id, in_int('QTY', 0, $_POST)),
        'remove' => crystals_unlist($userid, $id),
        'add' => crystals_list($userid, in_int('amnt', 0, $_POST), in_int('price', 0, $_POST)),
    };
}
$rows = $db->all('SELECT cm.*, u.`username` FROM `crystalmarket` AS cm INNER JOIN `users` AS u ON u.`userid` = cm.`cmADDER` ORDER BY cm.`cmPRICE`, cm.`cmID` LIMIT 100');
$sum = $db->row('SELECT COALESCE(SUM(`cmQTY`), 0) AS n, MIN(`cmPRICE`) AS low, COALESCE(MAX(`cmQTY`), 1) AS most FROM `crystalmarket`');
$mine = $db->row('SELECT `money`, `crystals` FROM `users` WHERE `userid` = ?', [$userid]);
$token = request_csrf_code('cmarket');
echo "<h3>Crystal market</h3><p class='lede'>Crystals for cash, cheapest first. The seller gets every dollar.</p>{$said}
<div class='exchange'><section><h4>For sale</h4>";
if (!$rows)
{
    echo '<p>Not a crystal on the table. Put yours up and name the price.</p>';
}
else
{
    echo "<ol class='book'>";
    foreach ($rows as $r)
    {
        $own = (int) $r['cmADDER'] === $userid;
        $can = $own ? 0 : max(1, min((int) $r['cmQTY'], $r['cmPRICE'] > 0 ? intdiv(max(0, (int) $mine['money']), (int) $r['cmPRICE']) : (int) $r['cmQTY']));
        echo '<li' . ($own ? " class='mine'" : '') . "><b class='at'>" . money_formatter($r['cmPRICE']) . '</b><span>' . number_format($r['cmQTY']) . ' from ' . ($own ? 'you' : "<a href='viewuser.php?u={$r['cmADDER']}'>" . e($r['username']) . '</a>')
            . "<span class='bar' style='--v:" . max(2, (int) round($r['cmQTY'] / max(1, $sum['most']) * 100)) . "%'><i></i></span></span>"
            . ($own ? play_form("cmarket.php?action=remove&ID={$r['cmID']}", 'cmarket', "<button class='ghost'>Take back</button>", [], '', $token)
                : play_form("cmarket.php?action=buy&ID={$r['cmID']}", 'cmarket', "<input type='number' name='QTY' id='n{$r['cmID']}' min='1' max='{$r['cmQTY']}' value='{$can}' inputmode='numeric' aria-label='How many crystals' /><button" . ($mine['money'] < $r['cmPRICE'] ? " class='ghost'" : '') . '>Buy</button>', [], '', $token)) . '</li>';
    }
    echo '</ol>';
}
echo "</section><section><h4>Sell yours</h4>
<p>You have " . number_format($mine['crystals']) . ' on you.' . ($sum['low'] !== null ? ' The cheapest on the table is ' . money_formatter($sum['low']) . '.' : '') . '</p>'
    . ($mine['crystals'] > 0 ? play_form('cmarket.php?action=add', 'cmarket', "<label>How many<input type='number' name='amnt' id='add-n' min='1' max='{$mine['crystals']}' value='{$mine['crystals']}' inputmode='numeric' required /></label>
<label>Price each<input type='number' name='price' id='add-p' min='1' max='" . MCC_PRICE_MOST . "' value='" . ($sum['low'] ?? 2000) . "' inputmode='numeric' required /></label><button class='ghost'>Put them up</button>", [], '', $token) : '') . "
<p class='quiet'>They leave your pocket now and wait here until sold. You can take them back whenever you like.</p></section></div>";
$h->endpage();
