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

/** The will bar of the shed everybody starts in. */
const MCC_SHED_WILL = 100;

/** Buy a house and move in. Returns the outcome to show. */
function estate_buy(int $userid, int $house): string
{
    global $db;
    $np = $db->row('SELECT `hWILL`, `hPRICE`, `hNAME` FROM `houses` WHERE `hID` = ?', [$house]);
    if ($np === null)
    {
        return play_outcome('info', 'No such address', "That house doesn't exist.");
    }
    $live = (int) $db->value('SELECT `maxwill` FROM `users` WHERE `userid` = ?', [$userid]);
    if ($np['hWILL'] <= $live)
    {
        return play_outcome('info', 'No', $np['hWILL'] == $live ? 'You already live there!' : 'You cannot go backwards in houses!');
    }
    $price = (int) $np['hPRICE'];
    // paid for and moved into in one statement, which refuses if the money is not there or the house changed meanwhile
    if (!$db->attempt(function () use ($db, $userid, $np, $price, $live): bool {
        if ($db->exec('UPDATE `users` SET `money` = `money` - ?, `will` = 0, `maxwill` = ? WHERE `userid` = ? AND `money` >= ? AND `maxwill` = ?', [$price, (int) $np['hWILL'], $userid, $price, $live]) !== 1)
        {
            return false;
        }
        ledger_add($userid, 'money', -$price, 'bought ' . $np['hNAME']);
        marriage_house_sync($userid);
        return true;
    }))
    {
        return play_outcome('info', 'Not enough on you', 'You do not have enough money to buy the ' . e($np['hNAME']) . '. It costs ' . money_formatter($price) . '.');
    }
    return play_outcome('win', 'Congrats, you bought the ' . e($np['hNAME']), 'Your will bar goes up to ' . number_format($np['hWILL']) . '. Moving took all the will you had.', ['money' => -$price]);
}

/** Sell the player's house for what it cost. Returns the outcome to show. */
function estate_sell(int $userid): string
{
    global $db;
    if (($entail = family_entail($userid)) !== null)
    {
        return play_outcome('info', 'Not yours to sell yet', $entail);
    }
    $live = (int) $db->value('SELECT `maxwill` FROM `users` WHERE `userid` = ?', [$userid]);
    $mp = $live > MCC_SHED_WILL ? $db->row('SELECT `hPRICE`, `hNAME` FROM `houses` WHERE `hWILL` = ? LIMIT 1', [$live]) : null;
    if ($mp === null)
    {
        return play_outcome('info', 'Nothing to sell', 'You already live in the lowest property!');
    }
    $price = (int) $mp['hPRICE'];
    if (!$db->attempt(function () use ($db, $userid, $mp, $price, $live): bool {
        if ($db->exec('UPDATE `users` SET `money` = `money` + ?, `will` = 0, `maxwill` = ? WHERE `userid` = ? AND `maxwill` = ?', [$price, MCC_SHED_WILL, $userid, $live]) !== 1)
        {
            return false;
        }
        ledger_add($userid, 'money', $price, 'sold ' . $mp['hNAME']);
        marriage_house_sync($userid);
        return true;
    }))
    {
        return play_outcome('info', 'Too late', 'You have already sold that house.');
    }
    return play_outcome('win', 'You sold your ' . e($mp['hNAME']), 'You are back in the shed.', ['money' => $price]);
}

/** A house drawn by its place on the ladder: more floors and more lit windows the further up. */
function estate_house(int $rank, int $size): string
{
    $floors = min(1 + intdiv($rank, 2), 5);
    $wide = 46 + min($rank, 6) * 9;
    $x = (120 - $wide) / 2;
    $top = 96 - $floors * 15;
    $wall = ['#6B4C39', '#57606B', '#7A5A2E', '#4C5D53', '#6A4450', '#4E5478'][$rank % 6];
    $o = "<svg class='house' viewBox='0 0 120 100' width='{$size}' aria-hidden='true'><path d='M" . ($x - 5) . " {$top}L" . ($rank % 3 === 2 ? "{$x} " . ($top - 7) . 'H' . ($x + $wide) : '60 ' . ($top - 17)) . 'L' . ($x + $wide + 5) . " {$top}z' fill='#2C2C32'/><rect x='{$x}' y='{$top}' width='{$wide}' height='" . (96 - $top) . "' fill='{$wall}'/>";
    $across = intdiv($wide - 8, 13);
    for ($f = 0; $f < $floors; $f++)
    {
        for ($n = 0; $n < $across; $n++)
        {
            if ($f === $floors - 1 && $n === intdiv($across, 2))
            {
                $o .= "<rect x='" . ($x + 6 + $n * 13) . "' y='" . (96 - 12) . "' width='8' height='12' fill='#17130E'/>";
                continue;
            }
            $o .= "<rect x='" . ($x + 6 + $n * 13) . "' y='" . ($top + 4 + $f * 15) . "' width='7' height='7' fill='" . (($rank * 5 + $f * 3 + $n * 7) % 4 ? '#E3B53A' : '#25221D') . "'/>";
        }
    }
    return $o . "<path d='M0 97h120' stroke='#3A3A42' stroke-width='3'/></svg>";
}

$guest = marriage_is_guest($userid);
$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST')
{
    if (!verify_csrf_code('estate', in_str('verf', 64, '', $_POST)))
    {
        $said = play_expired();
    }
    elseif (!$guest)
    {
        $said = isset($_GET['sellhouse']) ? estate_sell($userid) : estate_buy($userid, in_int('property', 0, $_GET));
    }
}
$me = $db->row('SELECT `maxwill`, `money` FROM `users` WHERE `userid` = ?', [$userid]);
$houses = $db->all('SELECT * FROM `houses` ORDER BY `hWILL`, `hID`');
$rank = 0;
$home = null;
foreach ($houses as $n => $r)
{
    if ((int) $r['hWILL'] === (int) $me['maxwill'])
    {
        [$rank, $home] = [$n, $r];
        break;
    }
}
$token = request_csrf_code('estate');
echo "<h3>Estate agent</h3><p class='lede'>A better address holds more will, and will is what you train on.</p>{$said}
<section class='home'>" . estate_house($rank, 190) . "<div><p>You live in</p><h4>" . e($home['hNAME'] ?? 'Shed') . '</h4><p>Will bar ' . number_format($me['maxwill']) . '.</p>';
if ($guest)
{
    echo "<p>You are living at your spouse's house. <a href='marriage.php'>Move back to your own place</a> before buying or selling.</p>";
}
elseif ($home !== null && $me['maxwill'] > MCC_SHED_WILL)
{
    echo play_form('estate.php?sellhouse', 'estate', "<button class='ghost'>Sell it for " . money_formatter($home['hPRICE']) . '</button>', [], '', $token) . "<p class='quiet'>You go back to the shed and lose the will you have saved.</p>";
}
echo '</div></section>';
$up = array_filter($houses, fn ($r) => $r['hWILL'] > $me['maxwill']);
if ($up)
{
    echo "<h4>For sale</h4><ol class='ladder'>";
    foreach ($up as $n => $r)
    {
        $short = (int) $r['hPRICE'] - (int) $me['money'];
        echo '<li>' . estate_house($n, 92) . '<div><b>' . e($r['hNAME']) . '</b><small>Will bar ' . number_format($r['hWILL']) . '</small></div><div class="ask"><b>' . money_formatter($r['hPRICE']) . '</b>' . ($short > 0 ? '<small>' . money_formatter($short) . ' short</small>' : '') . '</div>'
            . ($guest ? '' : play_form("estate.php?property={$r['hID']}", 'estate', '<button' . ($short > 0 ? " class='ghost'" : '') . '>Buy</button>', [], '', $token)) . '</li>';
    }
    echo '</ol>';
}
else
{
    echo '<p>There is nothing better in the window. You have the best address in the city.</p>';
}
$h->endpage();
