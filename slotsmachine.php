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
$most = (int) $ir['level'] * MCC_SLOTS_BET;
$bet = in_int('bet', 0, $_POST);
$said = '';
$reels = [7, 7, 7];
if ($_SERVER['REQUEST_METHOD'] === 'POST')
{
    $said = !verify_csrf_code('slots', in_str('verf', 64, '', $_POST)) ? play_expired() : casino_play($userid, $bet, $most, function (int $bet) use (&$reels): array {
        $reels = [random_int(0, 9), random_int(0, 9), random_int(0, 9)];
        $line = implode(' ', $reels);
        return match (count(array_unique($reels)))
        {
            1 => [$bet * MCC_SLOTS_PAY[3], "{$line}. All three", 'and won ' . money_formatter($bet * MCC_SLOTS_PAY[3]) . ' by lining up 3 numbers.'],
            2 => [$bet * MCC_SLOTS_PAY[2], "{$line}. A pair", 'and won ' . money_formatter($bet * MCC_SLOTS_PAY[2]) . ' by lining up 2 numbers.'],
            default => [0, $line, 'and lost it.'],
        };
    });
}
$spun = str_contains($said, 'You bet');
echo "<h3>Slots</h3>
<div class='machine" . ($spun ? ' spun' : '') . "'><div class='reels' aria-hidden='true'>";
foreach ($reels as $n)
{
    echo "<span><i>{$n}</i></span>";
}
echo "</div><div class='play-side'>{$said}"
    . play_form('slotsmachine.php', 'slots', "<label>Your bet<input type='number' name='bet' id='bet' min='1' max='{$most}' value='" . ($bet > 0 ? min($bet, $most) : min(5, $most)) . "' inputmode='numeric' required /></label><button class='big'>Pull</button>")
    . "<dl class='facts'><div><dt>Two alike, 27 in 100</dt><dd>&times;" . MCC_SLOTS_PAY[2] . "</dd></div><div><dt>Three alike, 1 in 100</dt><dd>&times;" . MCC_SLOTS_PAY[3] . "</dd></div></dl>
<p class='quiet'>The machine keeps about 4 in every 100. The most you can bet at your level is " . money_formatter($most) . '.</p></div></div>';
$h->endpage();
