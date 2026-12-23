<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 *
 * The roulette table (engine/mods/Casino.php): as many bets as you like, one spin for all of them. The number is drawn and the
 * bets are paid before the page is; the wheel then shows it. Without the script the numbers are ticks, with one chip on each.
 */

global $db, $ir, $userid, $h;
require_once('globals.php');
require_once __DIR__ . '/engine/floor/art.php';
$level = (int)$ir['level'];
$most = $level * MCC_ROULETTE_BET;
$said = '';
$r = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST')
{
    if (!verify_csrf_code('roulette', in_str('verf', 64, '', $_POST)))
    {
        $said = play_expired();
    }
    elseif (is_string($bets = roulette_bets($_POST)))
    {
        $said = play_outcome('info', 'Not on the table', $bets);
    }
    else
    {
        $r = roulette_spin($userid, $level, $bets, isset($_POST['after']) ? in_int('after', 0, $_POST) : null);
        $said = isset($r['why']) ? play_outcome('info', $r['why'][0], $r['why'][1]) : '';
    }
}
$spun = isset($r['round']);
$last = $r['round'] ?? casino_rounds($userid)['wheel'] ?? null;
$ball = $last === null ? null : (int)$last['came'];
$laid = [];
foreach ($last === null ? [] : explode(',', $last['bets']) as $b)
{
    [$spot, $n] = explode(':', $b);
    $laid[$spot] = (int)$n;
}
$colour = $ball === null ? '' : floor_colour($ball);
if ($spun)
{
    [$staked, $paid] = [(int)$last['staked'], (int)$last['paid']];
    $hits = array_filter(array_keys($laid), fn ($spot) => roulette_covers((string)$spot, $ball));
    $one = count($laid) === 1 ? roulette_name((string)array_key_first($laid)) : '';
    $said = play_outcome(casino_tone($staked, $paid), "{$ball}, {$colour}", 'You bet ' . money_formatter($staked) . ($one !== '' ? " on {$one}" : ' over ' . count($laid) . ' bets') . ($paid === 0 ? ' and lost it.' : ($one !== ''
        ? ' and it came in. ' . money_formatter($paid) . ' comes back.' : '. ' . (count($hits) === 1 ? 'One' : count($hits)) . ' came in, and ' . money_formatter($paid) . ' of it comes back' . ($paid < $staked ? ', which is less than you put down.' : ($paid === $staked ? ', which is what you put down.' : '.'))))
        , ['money' => $paid - $staked]);
    $said = $paid > $staked ? str_replace(' of it comes back', ' comes back', $said) : $said;
}
$today = backroom_today($userid, $level);
$money = $spun ? (int)$db->value('SELECT `money` FROM `users` WHERE `userid` = ?', [$userid], 0) : (int)$ir['money'];
$max = min($most, $today['left'], $money);

$cell = function (string $spot, string $class, string $style = '') use ($ball, $laid): string {
    $print = $spot === 'red' || $spot === 'black' ? "<svg viewBox='0 0 40 20' aria-hidden='true'><path d='M20 1l18 9-18 9L2 10z'/></svg><span class='sr'>" . roulette_name($spot) . '</span>' : ($spot[0] === 'c' ? "<span class='sr'>" . roulette_name($spot) . "</span><span aria-hidden='true'>2 to 1</span>" : roulette_name($spot));
    return "<label class='{$class}" . ($ball !== null && $spot === "n{$ball}" ? ' came' : '') . "'" . ($style !== '' ? " style='{$style}'" : '') . "><input type='checkbox' name='on[]' value='{$spot}' /><span>{$print}</span></label>";
};
$cells = $cell('n0', 'n green');
for ($n = 1; $n <= 36; $n++)
{
    $cells .= $cell("n{$n}", 'n ' . floor_colour($n), '--x:' . intdiv($n + 2, 3) . ';--y:' . (($n - 1) % 3));
}
foreach (['c1', 'c2', 'c3'] as $i => $spot)
{
    $cells .= $cell($spot, 'col', "--y:{$i}");
}
foreach (['d1', 'd2', 'd3'] as $i => $spot)
{
    $cells .= $cell($spot, 'doz', "--k:{$i}");
}
foreach (['low', 'even', 'red', 'black', 'odd', 'high'] as $i => $spot)
{
    $cells .= $cell($spot, "even {$spot}", "--k:{$i}");
}
$chips = '';
$can = array_values(array_filter(MCC_CHIPS, fn ($c) => $c <= max(1, $max)));
foreach ($can as $i => $c)
{
    $short = $c >= 1000 ? ($c / 1000) . 'k' : (string)$c;
    $chips .= "<label class='chip k{$i}'><input type='radio' name='chip' value='{$c}'" . ($i === min(1, count($can) - 1) ? ' checked' : '') . " /><span aria-hidden='true'>{$short}</span><span class='sr'>\${$c} chip</span></label>";
}

echo "<div class='rl'><h3>Roulette</h3><p class='lede'>One zero, thirty-six numbers, and a wheel that has never heard of you.</p>" . casino_tabs('wheel') . "
<div class='rl-top" . ($spun ? ' spun' : '') . "'><div class='rl-wheel'>" . floor_wheel($ball, $last === null ? 0 : (int)$last['round'] * 137 % 360, $spun) . "</div>
<div class='rl-side'>{$said}";
if ($last !== null)
{
    echo ($spun ? '' : "<p class='rl-was'>Your last spin was <b class='{$colour}'>{$ball}</b></p>") . "<h4>What lay on it</h4><ul class='rl-laid'>";
    uksort($laid, fn ($a, $b) => (int)roulette_covers((string)$b, $ball) <=> (int)roulette_covers((string)$a, $ball) ?: $laid[$b] <=> $laid[$a]);
    foreach (array_slice($laid, 0, 8, true) as $spot => $n)
    {
        $in = roulette_covers((string)$spot, $ball);
        echo '<li' . ($in ? " class='in'" : '') . '><span>' . roulette_name((string)$spot) . '</span><b>' . money_formatter($n) . '</b><em>' . ($in ? money_formatter($n * roulette_pays((string)$spot)) . ' back' : 'gone') . '</em></li>';
    }
    echo '</ul>' . (count($laid) > 8 ? "<p class='quiet'>And " . (count($laid) - 8) . ' more.</p>' : '') . "<p class='rl-past'><span>Your numbers so far</span> ";
    foreach (explode(',', $last['past']) as $n)
    {
        echo "<b class='" . floor_colour((int)$n) . "'>{$n}</b>";
    }
    echo "</p><p class='quiet'>The wheel does not remember them, and they will not help you.</p>";
}
else
{
    echo "<p class='rl-was'>Put a chip on a number, or on several. Then spin, once, for the lot.</p>";
}
echo '</div></div>';
if ($max < 1)
{
    echo "<p class='rl-shut'>" . ($today['left'] < 1 ? 'You have reached your loss limit for today.' : 'You have nothing on you to put on the table.') . '</p>';
}
else
{
    echo play_form('roulette.php', 'roulette', "<div class='rl-chips'><fieldset><legend>Your chip</legend>{$chips}</fieldset><p class='rl-tools' hidden><button type='button' class='ghost' data-rl='undo'>Take one back</button><button type='button' class='ghost' data-rl='clear'>Clear</button>" . ($laid && array_sum($laid) <= $max ? "<button type='button' class='ghost' data-rl='same'>Lay the last bets</button>" : '') . "</p></div>
<fieldset class='felt'><legend>The table</legend>{$cells}</fieldset>
<div class='rl-go'><p data-rl='sum' aria-live='polite'>One chip goes on everything you tick.</p><button class='big' id='spin'>Spin</button><small>Up to " . money_formatter($max) . ' on the table for one spin</small></div>', ['after' => (int)($last['round'] ?? 0), 'bets' => ''], 'rl-table');
}
$last_bets = $laid ? implode(',', array_map(fn ($k, $n) => "{$k}:{$n}", array_keys($laid), $laid)) : '';
echo "<span id='rl-facts' hidden data-most='{$max}' data-last='{$last_bets}'></span>" . casino_limit($today) . "
<section class='rl-fair'><h4>What the house keeps</h4><p><strong>" . casino_share('wheel') . "%</strong> of what you stake, on average, whichever way you bet. Every bet is priced as if there were thirty-six numbers. There are thirty-seven, and the zero is ours.</p>
<table><thead><tr><th scope='col'>Bet</th><th scope='col'>Pays</th><th scope='col'>Comes in</th></tr></thead><tbody><tr><th scope='row'>One number</th><td>35 to 1</td><td>1 in 37</td></tr><tr><th scope='row'>A dozen, or a column</th><td>2 to 1</td><td>12 in 37</td></tr><tr><th scope='row'>Red, black, odd, even, 1 to 18, 19 to 36</th><td>1 to 1</td><td>18 in 37</td></tr></tbody></table>
<p class='quiet'>Your stake comes back on top of that when the bet wins. On zero, everything but a chip on the zero is lost.</p></section></div>";
$h->endpage();
