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

/** The will bar of the room everybody starts in. */
const MCC_SHED_WILL = 100;

/** What the room everybody starts in is called. */
function estate_first(): string
{
    global $db;
    return (string) $db->value('SELECT `hNAME` FROM `houses` WHERE `hWILL` <= ? ORDER BY `hWILL` LIMIT 1', [MCC_SHED_WILL], 'the room you started in');
}

/** Buy a house and move in. Returns the outcome to show. */
function estate_buy(int $userid, int $house): string
{
    global $db;
    $np = $db->row('SELECT `hWILL`, `hPRICE`, `hNAME` FROM `houses` WHERE `hID` = ?', [$house]);
    if ($np === null || (int) $np['hWILL'] === MCC_ROCK_WILL)
    {
        return play_outcome('info', 'No such address', "That house doesn't exist.");
    }
    $full = false;
    $why = null;
    $live = (int) $db->value('SELECT `maxwill` FROM `users` WHERE `userid` = ?', [$userid]);
    if ($np['hWILL'] <= $live)
    {
        return play_outcome('info', 'No', $np['hWILL'] == $live ? 'You already live there!' : 'You cannot go backwards in houses!');
    }
    $price = (int) $np['hPRICE'];
    // paid for and moved into in one statement, which refuses if the money is not there or the house changed meanwhile
    if (!$db->attempt(function () use ($db, $userid, $house, $np, $price, $live, &$full, &$why): bool {
        players_lock($userid);
        if (($why = deed_not_own($userid) ?? deed_gone($house, (int) $np['hWILL'], $price)) !== null)
        {
            return false;                          // a lease was signed, they moved in with their spouse, or the house was torn down, since the page looked
        }
        if ($db->exec('UPDATE `users` SET `money` = `money` - ?, `will` = 0, `maxwill` = ? WHERE `userid` = ? AND `money` >= ? AND `maxwill` = ?', [$price, (int) $np['hWILL'], $userid, $price, $live]) !== 1)
        {
            return false;
        }
        ledger_add($userid, 'money', -$price, 'bought ' . $np['hNAME']);
        if ($live > MCC_SHED_WILL)
        {
            // the house they leave is still theirs: to sell, to let, or to come back to (engine/mods/EstateDeeds.php)
            $kept = deed_add($userid, $live);
            if ($full = $kept === 0)
            {
                return false;
            }
            $db->exec('UPDATE `v4_mortgages` SET `deed` = ? WHERE `userid` = ? AND `deed` = 0', [$kept, $userid]);
        }
        marriage_house_sync($userid);
        if ((int) $np['hWILL'] >= MCC_GREAT_HOUSE)
        {
            $me = $db->row('SELECT `username`, `location` FROM `users` WHERE `userid` = ?', [$userid]);
            power_note('city', 'mansion', $me['username'] . ' has bought a great house: ' . $np['hNAME'] . ', for ' . money_formatter($price), ['weight' => 3, 'city' => $me['location'], 'who' => $userid, 'amount' => $price]);
        }
        return true;
    }))
    {
        return $why !== null ? play_outcome('info', 'Not done', $why) : ($full ? play_outcome('info', 'Too many houses', 'You own ' . MCC_DEEDS_MAX . ' beside this one. <a href="deeds.php">Sell one first</a>.') : play_outcome('info', 'Not enough on you', 'You do not have enough money to buy the ' . e($np['hNAME']) . '. It costs ' . money_formatter($price) . '.'));
    }
    return play_outcome('win', 'Congrats, you bought the ' . e($np['hNAME']), 'Your will bar goes up to ' . number_format($np['hWILL']) . '. Moving took all the will you had.' . ($live > MCC_SHED_WILL ? ' The old house is still yours, <a href="deeds.php">to sell or to let</a>.' : '') . ' <a href="house.php">Go and look at it</a>', ['money' => -$price]);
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
    if ($live === MCC_ROCK_WILL)
    {
        return play_outcome('info', 'Nobody could pay for it', 'It is not for selling. You can give the keys back.');
    }
    $mp = $live > MCC_SHED_WILL ? $db->row('SELECT `hPRICE`, `hNAME` FROM `houses` WHERE `hWILL` = ? LIMIT 1', [$live]) : null;
    if ($mp === null)
    {
        return play_outcome('info', 'Nothing to sell', 'You already live in the lowest property!');
    }
    $price = (int) $mp['hPRICE'];
    $no = null;
    if (!$db->attempt(function () use ($db, $userid, $mp, $price, $live, &$no): bool {
        // whether it is theirs to sell is asked when nothing about it can change any more
        players_lock($userid);
        family_forget($userid);
        $no = match (true) {
            ($why = family_entail($userid)) !== null => ['Not yours to sell yet', $why],
            ($why = deed_not_own($userid)) !== null => ['Not done', $why],
            $db->value("SELECT 1 FROM `v4_mortgages` WHERE `userid` = ? AND `deed` = 0 AND `state` = 'on'", [$userid]) !== null
                => ['The bank has the deed', 'It keeps it until the mortgage is paid. <a href="deeds.php?at=bank">See what is left of it</a>'],
            default => null,
        };
        if ($no !== null)
        {
            return false;
        }
        if ($db->exec('UPDATE `users` SET `money` = `money` + ?, `will` = 0, `maxwill` = ? WHERE `userid` = ? AND `maxwill` = ?', [$price, MCC_SHED_WILL, $userid, $live]) !== 1)
        {
            return false;
        }
        ledger_add($userid, 'money', $price, 'sold ' . $mp['hNAME']);
        marriage_house_sync($userid);
        return true;
    }))
    {
        return play_outcome('info', ...($no ?? ['Too late', 'You have already sold that house.']));
    }
    return play_outcome('win', 'You sold your ' . e($mp['hNAME']), 'You are back in ' . e(estate_first()) . '.', ['money' => $price]);
}

$guest = marriage_is_guest($userid);
$lease = $guest ? null : deed_lease($userid);
$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST')
{
    if (!verify_csrf_code('estate', in_str('verf', 64, '', $_POST)))
    {
        $said = play_expired();
    }
    elseif (!$guest && $lease === null)
    {
        $rock = in_choice('rock', ['take', 'leave'], '', $_POST);
        if ($rock !== '')
        {
            $why = $rock === 'leave' ? rock_leave($userid) : (check_access('administrator') ? rock_take($userid) : 'There is nothing like that for sale.');
            $said = $why !== null ? play_outcome('info', 'Not done', e($why)) : ($rock === 'take' ? play_outcome('win', 'Welcome to ' . MCC_ROCK_NAME, 'The gate has closed behind you. Nobody can touch you here.') : play_outcome('info', 'The keys are back on their hook', 'You are in ' . e(estate_first()) . '.'));
        }
        else
        {
            $said = isset($_GET['sellhouse']) ? estate_sell($userid) : estate_buy($userid, in_int('property', 0, $_GET));
        }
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
echo '<h3>Estate agent</h3>' . estate_tabs('estate.php') . "<p class='lede'>A better address holds more will, and will is what you train on. It has more rooms to fit out, too, and a deeper cellar. Moving in uses up the will you have, so train before you buy.</p>{$said}
<section class='home'>" . estate_picture((string) ($home['hNAME'] ?? ($houses[0]['hNAME'] ?? 'Shed')), $rank, [], art_phase()) . "<div><p>You live in</p><h4>" . e($home['hNAME'] ?? 'No fixed address') . '</h4><p>Will bar ' . number_format($me['maxwill']) . '.</p>';
if ($guest)
{
    echo "<p>You are living at your spouse's house. <a href='marriage.php'>Move back to your own place</a> before buying or selling.</p>";
}
elseif ($lease !== null)
{
    echo '<p>You rent it. <a href="deeds.php">See the lease</a>, or give notice on it, before buying a house to live in.</p>';
}
elseif ((int) $me['maxwill'] === MCC_ROCK_WILL)
{
    echo '<p>' . (rock_safe($userid) ? 'Nobody can touch you here.' . (check_access('administrator') ? ' <a href="rock.php">Go down to the pipes</a>.' : '') : 'The keys are not yours. The sharks have not noticed yet.') . '</p>' . play_form('estate.php', 'estate', "<button class='ghost' name='rock' value='leave'>Give the keys back</button>", [], '', $token) . "<p class='quiet'>It cannot be sold. To move, go to one of <a href='deeds.php'>your other houses</a>, or give the keys back and start again in " . e((string) ($houses[0]['hNAME'] ?? 'the room you started in')) . '.</p>';
}
elseif ($home !== null && $me['maxwill'] > MCC_SHED_WILL)
{
    echo play_form('estate.php?sellhouse', 'estate', "<button class='ghost'>Sell it for " . money_formatter($home['hPRICE']) . '</button>', [], '', $token) . "<p class='quiet'>You go back to " . e((string) ($houses[0]['hNAME'] ?? 'the room you started in')) . " and lose the will you have saved.</p>";
}
echo "</div></section><p class='es-more'>Not enough for the one you want? <a href='deeds.php?at=board'>Rent a house</a>, or ask <a href='deeds.php?at=bank'>what the bank will lend</a>.</p>";
if (!$guest && $lease === null)
{
    echo rock_card($userid, $token);
}
$up = array_filter($houses, fn ($r) => $r['hWILL'] > $me['maxwill'] && (int) $r['hWILL'] !== MCC_ROCK_WILL);
if ($up)
{
    echo "<h4>For sale</h4><ol class='ladder'>";
    foreach ($up as $n => $r)
    {
        $short = (int) $r['hPRICE'] - (int) $me['money'];
        echo ($r['hWILL'] >= MCC_GREAT_HOUSE ? "<li class='great'>" : '<li>') . estate_picture((string) $r['hNAME'], $n, [], art_phase()) . '<div><b>' . e($r['hNAME']) . '</b><small>Will bar ' . number_format($r['hWILL']) . '</small><small>' . estate_comes_with((int) $r['hWILL']) . '</small></div><div class="ask"><b>' . money_formatter($r['hPRICE']) . '</b>' . ($short > 0 ? '<small>' . money_formatter($short) . ' short</small>' : '') . '</div>'
            . ($guest || $lease !== null ? '' : play_form("estate.php?property={$r['hID']}", 'estate', '<button' . ($short > 0 ? " class='ghost'" : '') . '>Buy</button>', [], '', $token)) . '</li>';
    }
    echo '</ol>';
}
else
{
    echo '<p>There is nothing better in the window. You have the best address in the city.</p>';
}
$h->endpage();
