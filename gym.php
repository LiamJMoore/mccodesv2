<?php
// Grew out of MCCodes v2 by Dabomstew & ColdBlooded, used under the MIT licence (see LICENSE).
declare(strict_types=1);
/**
 * The gym: pick a stat, press how much. The work is in engine/mods/Gym.php.
 */
$macropage = 'gym.php';
global $db, $ir, $userid, $h;
require_once('globals.php');
page_needs_freedom(['hospital']);
$said = '';
$pick = isset($_POST['stat']) && is_string($_POST['stat']) && isset(MCC_GYM_STATS[$_POST['stat']]) ? $_POST['stat'] : 'Strength';
if (isset($_POST['stat'])) {
    $times = in_int('amnt', 0, $_POST);
    [$stat, , $one, $many, $words] = MCC_GYM_STATS[$pick];
    if (!verify_csrf_code('gym_train', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } elseif ($_POST['stat'] !== $pick) {
        $said = play_outcome('info', 'Wrong machine', 'This stat cannot be trained here.');
    } elseif ($times < 1) {
        $said = play_outcome('info', 'Nothing done', 'Choose how much to train.');
    } else {
        $gain = gym_train((int)$userid, $stat, $times);
        player_refresh();
        $said = $gain === null
            ? play_outcome('info', 'Out of breath', 'You do not have enough energy to train that much.')
            : play_outcome('win', number_format($times) . ' ' . ($times === 1 ? $one : $many) . ' done', $words, [$stat => round($gain, 2), 'energy' => -$times]);
    }
}
if (isset($_POST['wind'])) {
    $took = verify_csrf_code('gym_wind', in_str('verf', 64, '', $_POST)) ? wind_take((int)$userid) : -1;
    player_refresh();
    $said = match (true) {
        $took < 0 => play_expired(),
        $took === 0 => play_outcome('info', 'Nothing to take', (int)$ir['energy'] >= (int)$ir['maxenergy'] ? 'Your energy is full. What you have saved will keep.' : 'You have nothing saved up yet.'),
        default => play_outcome('win', 'Saved energy', 'You shake your arms out and find there was more in them.', ['energy' => $took]),
    };
}
$kept = wind_kept((int)$userid);
$jail = (int)$ir['jail'] > 0;
$energy = max(0, (int)$ir['energy']);
$will = max(0, (int)$ir['will']);
$worthy = family_will($userid, $will, (int)$ir['level']);            // what counts of it, for an heir in a grand house
$bonus = bonus_percent((int)$userid, 'gym_gain');
$ranks = gym_ranks((int)$userid);
$half = max(1, intdiv($energy, 2));
$kit = [                                   // the equipment, drawn
    'strength' => 'M8 30h64M16 18v24M10 22v16M64 18v24M70 22v16M22 24v12M58 24v12',
    'agility' => 'M10 46h48l12-32M66 14h-8M18 46v5M52 46v5M14 40h38M24 34h10M20 28h14',
    'guard' => 'M40 6v8M32 14h16l3 6v26a5 5 0 01-5 5H34a5 5 0 01-5-5V20zM29 26h22M29 40h22',
    'labour' => 'M8 32h26v20H8zM36 32h26v20H36zM22 10h26v20H22zM8 32l26 20M36 52l26-20M22 10l26 20'];

echo '<h3>' . ($jail ? 'Jail Gym' : 'Gym') . '</h3>' . "<div class='gym-said'>" . ($said !== '' ? $said
    : '<p>' . ($jail ? 'One bar, no plates, and somebody always watching. Training counts for half in here.' : 'Pick what to work on, then how much. One session takes one energy.') . '</p>') . '</div>';
$form = "<fieldset class='kit'><legend class='sr'>What to train</legend>";
foreach (MCC_GYM_STATS as $name => [$stat, $what]) {
    $form .= "<label class='station'><input type='radio' name='stat' value='{$name}'" . ($name === $pick ? ' checked' : '') . "><svg viewBox='0 0 80 56' aria-hidden='true'><path d='{$kit[$stat]}'/></svg><span class='station-name'>{$name}<small>{$what}</small></span>
<b>" . stat_text((float)$ir[$stat]) . "</b><small class='place'>" . ($ranks[$stat] === 1 ? 'Best in the city' : 'Ranked ' . number_format($ranks[$stat])) . '</small></label>';
}
$form .= "</fieldset><div class='amounts'>";
foreach (['1' => 1, '5' => 5, 'Half' => $half, 'All' => $energy] as $label => $n) {
    $label = (string)$label;
    $form .= "<button name='amnt' value='{$n}' id='amnt-" . strtolower($label) . "'" . ($n < 1 || $n > $energy ? ' disabled' : '') . '><span>' . (is_numeric($label) ? $label : "{$label} <i>" . number_format($n) . '</i>') . '</span><small>'
        . ($n < 1 || $n > $energy ? 'no energy' : 'about +' . stat_text(round(gym_expected($worthy, $n, $bonus, $jail), 1))) . '</small></button>';
}
echo play_form('gym.php', 'gym_train', $form . '</div>', [], 'gym');
$worth = gym_expected($worthy, 1, $bonus, $jail);
$best = gym_expected(family_will($userid, (int)$ir['maxwill'], (int)$ir['level']), 1, $bonus, $jail);
$pc = fn (int $a, int $b): int => (int)min(100, $a / max(1, $b) * 100);
echo "<div class='shape'><div><p><b>" . number_format($energy) . "</b> of {$ir['maxenergy']} energy</p><span class='bar' style='--v:" . $pc($energy, (int)$ir['maxenergy']) . "%;--c:var(--c-energy)'><i></i></span>
<small>" . ($energy > 0 ? 'Enough for ' . number_format($energy) . ($energy === 1 ? ' session.' : ' sessions.') : 'Spent. It comes back every five minutes.') . "</small></div>
<div><p><b>" . number_format($will) . "</b> of {$ir['maxwill']} will</p><span class='bar' style='--v:" . $pc($will, (int)$ir['maxwill']) . "%;--c:var(--c-will)'><i></i></span>
<small>A session is worth about " . stat_text($worth) . ' now' . ($will < (int)$ir['maxwill'] ? ', and ' . stat_text($best) . ' at full will' : '') . '. Each one wears off ' . MCC_GYM_WILL_COST[0] . ' to ' . MCC_GYM_WILL_COST[1] . ' will; ten comes back every five minutes.'
    . (!$jail ? " A better <a href='estate.php'>home</a> raises the limit." : '') . ($bonus > 0 ? " Your bonuses add {$bonus}%, already counted." : '') . '</small></div></div>';
echo "<div class='wind'><p><b>Saved energy</b> <span>" . number_format($kept) . " of {$ir['maxenergy']} saved</span></p><span class='bar' style='--v:" . $pc($kept, (int)$ir['maxenergy']) . "%;--c:var(--c-energy)'><i></i></span><small>While your energy is full, some of what would have come back is saved here, up to one more bar.</small>"
    . play_form('gym.php?do=wind', 'gym_wind', "<button name='wind' value='1'" . ($kept < 1 || $energy >= (int)$ir['maxenergy'] ? ' disabled' : '') . '>' . ($kept > 0 && $energy >= (int)$ir['maxenergy'] ? 'Your energy is full' : 'Use it' . ($kept > 0 ? ' <i>+' . number_format(min($kept, (int)$ir['maxenergy'] - $energy)) . '</i>' : '')) . '</button>', [], 'gym-wind') . '</div>';
echo "<p class='quiet'>There is a room at the back with a ring in it. <a href='corner.php'>The corner</a></p>";
echo $jail ? '' : resident_strip('train', (int)$ir['location']);
$h->endpage();
