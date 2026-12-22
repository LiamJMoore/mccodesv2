<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

global $ir, $userid, $h;
require_once('globals.php');
$most = (int) $ir['level'] * MCC_ROULETTE_BET;
$bet = in_int('bet', 0, $_POST);
$pick = in_int('number', 18, $_POST);
$said = '';
$ball = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST')
{
    if (!verify_csrf_code('roulette', in_str('verf', 64, '', $_POST)))
    {
        $said = play_expired();
    }
    elseif ($pick > 36)
    {
        $said = play_outcome('info', 'Not on the table', 'The Numbers are only 0 - 36.');
    }
    else
    {
        $said = casino_play($userid, $bet, $most, function (int $bet) use ($pick, &$ball): array {
            $ball = random_int(0, 36);
            return $ball === $pick ? [$bet * MCC_ROULETTE_PAY, "{$ball}. Your number", 'and won ' . money_formatter($bet * MCC_ROULETTE_PAY) . ' by matching the number you bet.'] : [0, "The ball lands on {$ball}", "on {$pick} and lost it."];
        });
    }
}
$cells = '';
for ($n = 0; $n <= 36; $n++)
{
    $colour = $n === 0 ? 'zero' : (in_array($n, MCC_REDS, true) ? 'red' : 'black');
    $cells .= "<label class='{$colour}" . ($n === $ball ? ' ball' : '') . "'><input type='radio' name='number' value='{$n}'" . ($n === min($pick, 36) ? ' checked' : '') . " /><span>{$n}</span></label>";
}
echo "<h3>Roulette</h3><p class='lede'>Pick one number. If the ball agrees, you get " . MCC_ROULETTE_PAY . " times your bet. The zero is the house's: about 3 in every 100.</p>{$said}"
    . play_form('roulette.php', 'roulette', "<fieldset class='felt'><legend>Your number</legend>{$cells}</fieldset>
<div class='stake'><label>Your bet<input type='number' name='bet' id='bet' min='1' max='{$most}' value='" . ($bet > 0 ? min($bet, $most) : min(5, $most)) . "' inputmode='numeric' required /></label><button class='big'>Spin</button><p class='quiet'>The most you can bet at your level is " . money_formatter($most) . '.</p></div>');
$h->endpage();
