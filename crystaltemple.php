<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

global $db, $userid, $h, $set;
require_once('globals.php');
/** Crystals that can be swapped in one go. */
const MCC_TEMPLE_MOST = 100000;
$price = max(0, (int) $set['ct_refillprice']);
$per_iq = max(0, (int) $set['ct_iqpercrys']);
$per_money = max(0, (int) $set['ct_moneypercrys']);
$spend = in_choice('spend', ['refill2', 'IQ2', 'money2'], '', $_GET);
$n = in_int('crystals', 0, $_POST);
$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $spend !== '')
{
    if (!verify_csrf_code('ctemple', in_str('verf', 64, '', $_POST)))
    {
        $said = play_expired();
    }
    elseif ($spend === 'refill2')
    {
        // the same refill as the crystal shop sells, out of the same few a day
        $why = perk_refill($userid, 'energy', null, $paid);
        if ($why === null)
        {
            $said = play_outcome('win', 'You feel it in your hands', $paid > 0 ? "You have paid {$price} crystals to refill your energy bar." : 'You used a refill you had in hand.', ['crystals' => -$paid]);
        }
        else
        {
            $said = match (true) {
                str_contains($why, 'costs') => play_outcome('info', 'Not enough crystals', "You don't have enough crystals! It takes {$price}."),
                str_contains($why, 'full') => play_outcome('info', 'You are not tired', 'You already have full energy.'),
                default => play_outcome('info', 'Not today', e($why)),
            };
        }
    }
    elseif ($spend === 'IQ2' && $per_iq < 1)
    {
        $said = play_outcome('info', 'Not any more', 'Crystals no longer buy IQ. The school and the library still teach it.');
    }
    elseif ($spend === 'money2' && $n > ($most = patron_limits()['temple']) - perk_used_today($userid, 'temple'))
    {
        $said = play_outcome('info', 'They have had enough for today', "The temple takes {$most} crystals a day from anybody. The <a href='cmarket.php'>crystal market</a> takes as many as people will buy.");
    }
    elseif ($n < 1 || $n > MCC_TEMPLE_MOST || !($spend === 'IQ2'
        ? $db->attempt(fn () => wallet_take($userid, 'crystals', $n) && $db->exec('UPDATE `userstats` SET `IQ` = `IQ` + ? WHERE `userid` = ?', [$n * $per_iq, $userid]) === 1)
        : $db->attempt(fn () => perk_use($userid, 'temple', $most, null, $n) && wallet_move($userid, 'crystals', 'money', $n, $n * $per_money))))
    {
        $said = play_outcome('info', 'Not enough crystals', 'You do not have enough crystals for that.');
    }
    else
    {
        $said = play_outcome('win', 'You traded ' . number_format($n) . ' crystals', '', ['crystals' => -$n] + ($spend === 'IQ2' ? ['iq' => $n * $per_iq] : ['money' => $n * $per_money]));
    }
}
$me = $db->row('SELECT `crystals`, `energy`, `maxenergy` FROM `users` WHERE `userid` = ?', [$userid]);
$token = request_csrf_code('ctemple');
$many = fn (string $id): string => "<label>Crystals<input type='number' name='crystals' id='{$id}' min='1' max='" . max(1, min((int) $me['crystals'], MCC_TEMPLE_MOST)) . "' value='1' inputmode='numeric' required /></label>";
echo "<h3>Crystal temple</h3><p class='lede'>They take crystals here and ask nothing. You have <b>" . number_format($me['crystals']) . "</b>.</p>{$said}
<ul class='altar'>
<li>" . ui_icon('bolt', 34) . "<div><h4>Energy</h4><p>Fills the bar. It is at {$me['energy']} of {$me['maxenergy']}.</p></div>" . play_form('crystaltemple.php?spend=refill2', 'ctemple', '<button' . ($me['crystals'] < $price || $me['energy'] >= $me['maxenergy'] ? " class='ghost'" : '') . ">Refill, {$price} crystals</button>", [], '', $token) . '</li>' . ($per_iq < 1 ? '' : "
<li>" . ui_icon('cap', 34) . "<div><h4>IQ</h4><p>{$per_iq} IQ for each crystal.</p></div>" . play_form('crystaltemple.php?spend=IQ2', 'ctemple', $many('c-iq') . "<button class='ghost'>Swap for IQ</button>", [], '', $token) . '</li>') . "
<li>" . ui_icon('bank', 34) . "<div><h4>Money</h4><p>" . money_formatter($per_money) . ' for each crystal, up to ' . patron_limits()['temple'] . ' a day. The <a href="cmarket.php">crystal market</a> may pay more.</p></div>' . play_form('crystaltemple.php?spend=money2', 'ctemple', $many('c-money') . "<button class='ghost'>Swap for money</button>", [], '', $token) . '</li></ul>';
$h->endpage();
