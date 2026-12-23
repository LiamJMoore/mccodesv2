<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 *
 * The slot machines (engine/mods/Casino.php). Where the reels stop is decided and paid before the page is drawn; the page
 * then shows them getting there.
 */

global $db, $ir, $userid, $h;
require_once('globals.php');
require_once __DIR__ . '/engine/floor/art.php';
$level = (int)$ir['level'];
$which = in_choice('m', array_keys(MCC_MACHINES), 'tram', $_GET);
$m = MCC_MACHINES[$which];
$most = $level * MCC_SLOTS_BET;
$bet = in_int('bet', 0, $_POST);
$said = '';
$r = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST')
{
    if (!verify_csrf_code('slots', in_str('verf', 64, '', $_POST)))
    {
        $said = play_expired();
    }
    else
    {
        $r = slots_pull($userid, $level, $which, $bet, isset($_POST['after']) ? in_int('after', 0, $_POST) : null);
        $said = isset($r['why']) ? play_outcome('info', $r['why'][0], $r['why'][1]) : '';
    }
}
$spun = isset($r['round']);
$last = $r['round'] ?? casino_rounds($userid)[$which] ?? null;
$stops = slots_stops($which, $last['came'] ?? '');
$shown = slots_shown($which, $stops);
$line = $last === null ? null : casino_line($which, $shown);
if ($spun)
{
    $paid = (int)$last['paid'];
    best_try($userid, 'pull', $line === null ? 0 : (int)$m['lines'][$line][0]);      // times the stake, whatever the stake was
    $said = play_outcome(casino_tone($bet, $paid), $line === null ? 'Nothing on the line' : casino_line_name($m['lines'][$line]),
        'You bet ' . money_formatter($bet) . ($line === null ? ' and lost it.' : '. It pays ' . $m['lines'][$line][0] . ' times that: ' . money_formatter($paid) . '.'), ['money' => $paid - $bet]);
}
$today = backroom_today($userid, $level);
$money = $spun ? (int)$db->value('SELECT `money` FROM `users` WHERE `userid` = ?', [$userid], 0) : (int)$ir['money'];
$n = count($m['strip']);
$was = slots_stops($which, $r['was'] ?? '');

// each reel is the strip itself, from where it stood to where it stops, and a turn or more besides. The last symbol is the first in the page.
$reels = '';
foreach (array_slice($stops, 0, $m['reels']) as $i => $stop)
{
    $go = 0;
    if ($spun)
    {
        $go = ($stop - $was[$i] + $n) % $n;
        while ($go < 12 + 7 * $i)
        {
            $go += $n;
        }
    }
    $cells = '';
    for ($k = 0; $k <= $go; $k++)
    {
        $cells .= floor_pic($m['strip'][(($stop - $k) % $n + $n) % $n]);
    }
    $hit = $line !== null && in_array($shown[$i], (array)$m['lines'][$line][1], true);
    $reels .= "<span class='reel" . ($hit ? ' hit' : '') . "' style='--i:{$i}'><i style='--y:" . round($go / ($go + 1) * -100, 3) . "%'>{$cells}</i></span>";
}
$words = implode(', ', array_map(fn ($s) => MCC_SYMBOLS[$s][0], $shown));
$max = min($most, $today['left'], $money);
$odds = casino_odds($which);
$often = array_sum($odds['hits']);
$one_in = fn (float $x): string => $x < 10 ? rtrim(rtrim(number_format($x, 1), '0'), '.') : number_format(round($x));

echo floor_pictures($m['strip']) . "<div class='sl m-{$which}'><h3>{$m['name']}</h3><p class='lede'>{$m['say']}</p>" . casino_tabs($which) . "
<div class='sl-room'><section class='sl-cab" . ($spun ? ' spun' : '') . "' aria-label='{$m['name']}'>" . floor_sign($which) . "
<div class='sl-glass'><div class='sl-reels' style='--n:{$m['reels']}' role='img' aria-label='On the line: {$words}'>{$reels}</div></div><b class='sl-lever' aria-hidden='true'><i></i></b>
<div class='sl-tray'>" . ($said !== '' ? $said : "<p class='sl-wait'>" . ($last === null ? 'It has been waiting for you.' : 'Your last pull: ' . $words . '.') . '</p>') . '</div>';
if ($max < 1)
{
    echo "<p class='sl-shut'>" . ($today['left'] < 1 ? 'You have reached your loss limit for today.' : 'You have nothing on you to put in it.') . '</p>';
}
else
{
    echo play_form("slotsmachine.php?m={$which}", 'slots', "<label for='bet'>Your stake</label><input type='number' name='bet' id='bet' min='1' max='{$max}' value='" . max(1, min($max, $bet > 0 ? $bet : (int)($last['staked'] ?? 5))) . "' inputmode='numeric' required /><button class='big' id='pull'>Pull</button><small>\$1 to " . money_formatter($max) . '</small>', ['after' => (int)($last['round'] ?? 0)], 'sl-stake');
}
echo "</section><section class='sl-pays'><table><caption>What it pays</caption><thead><tr><th scope='col'>On the line, in any order</th><th scope='col'>Pays</th><th scope='col'>One pull in</th></tr></thead><tbody>";
$lines = $m['lines'];
uasort($lines, fn ($a, $b) => $b[0] <=> $a[0]);
foreach ($lines as $i => $l)
{
    $pics = is_array($l[1]) ? implode('', array_map('floor_pic', $l[1])) : str_repeat(floor_pic($l[1]), $l[2]);
    echo '<tr' . ($spun && $i === $line ? " class='hit'" : '') . "><th scope='row'><span class='pics' aria-hidden='true'>{$pics}</span><span class='sr'>" . casino_line_name($l) . "</span></th><td>&times;{$l[0]}</td><td>" . $one_in($odds['ways'] / $odds['hits'][$i]) . '</td></tr>';
}
echo "</tbody></table><p class='quiet'>Times your stake, and your stake is in it. One line pays, the best.</p></section></div>" . casino_limit($today) . "
<section class='sl-fair'><h4>What the house keeps</h4><p><strong>" . casino_share($which) . "%</strong> of what you stake, on average. We counted: the reels can stop in " . number_format($odds['ways']) . ' ways, ' . number_format($often) . " of them pay, and if every one came up once the machine would give back " . number_format($odds['back']) . ' stakes.</p>
<p>Something pays one pull in ' . $one_in($odds['ways'] / $often) . ". The machine has no memory. A long wait does not bring a line closer.</p>
<h4>The strip</h4><p class='quiet'>All " . [3 => 'three', 4 => 'four'][$m['reels']] . " reels carry these {$n} stops, and each stop is as likely as the next. Only the line is shown, because the rest of the reel is worth nothing.</p><ol class='sl-strip'>";
foreach ($m['strip'] as $s)
{
    echo '<li>' . floor_pic($s) . "<span class='sr'>" . MCC_SYMBOLS[$s][0] . '</span></li>';
}
echo "</ol></section></div>";
$h->endpage();
