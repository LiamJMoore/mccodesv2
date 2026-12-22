<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

$housequery = 1;
global $db, $ir, $userid, $h, $set, $lv, $cm, $fm;
require_once('globals.php');
if (file_exists(__DIR__ . '/installer.php') && check_access('administrator'))
{
    echo play_outcome('lose', 'installer.php is still on the server', 'Anybody who finds it can wipe the game. Delete the file now.');
}
$rows = '';
$total = 0;
foreach (['strength' => 'Strength', 'agility' => 'Agility', 'guard' => 'Guard', 'labour' => 'Labour', 'IQ' => 'IQ'] as $stat => $name)
{
    $rows .= "<tr><th scope='row'>{$name}</th><td>" . number_format($ir[$stat]) . '</td><td>' . number_format(get_rank($ir[$stat], $stat)) . '</td></tr>';
    $total += $ir[$stat];
}
$rows .= "<tr class='all'><th scope='row'>All five</th><td>" . number_format($total) . '</td><td>' . number_format(get_rank($total, 'strength+agility+guard+labour+IQ')) . '</td></tr>';
$held = '';
if ($ir['hospital'] > 0)
{
    $held = "<p class='held'><span class='tag bad'>Hospital</span> You are laid up for {$ir['hospital']} more minutes. <a href='hospital.php'>The ward</a></p>";
}
elseif ($ir['jail'] > 0)
{
    $held = "<p class='held'><span class='tag bad'>Jail</span> You are inside for {$ir['jail']} more minutes. <a href='jail.php'>The cells</a></p>";
}
$waiting = array_filter([
    $ir['new_events'] > 0 ? "<a href='events.php'>" . number_format($ir['new_events']) . ($ir['new_events'] == 1 ? ' event' : ' events') . '</a>' : '',
    $ir['new_mail'] > 0 ? "<a href='mailbox.php'>" . number_format($ir['new_mail']) . ($ir['new_mail'] == 1 ? ' letter' : ' letters') . '</a>' : '',
]);
echo "<h3>Back again, " . e($ir['username']) . "</h3>
<p class='lede'>You were last seen {$lv}." . ($waiting ? ' Waiting for you: ' . implode(' and ', $waiting) . '.' : ' It has been quiet since.') . "</p>
{$held}
<div class='back'>
<section>
<dl class='facts'>
<div><dt>Money</dt><dd>{$fm}</dd></div>
<div><dt>Crystals</dt><dd>{$cm}</dd></div>
<div><dt>Level</dt><dd>{$ir['level']}</dd></div>
<div><dt>Next level</dt><dd>" . (int) ($ir['exp'] / $ir['exp_needed'] * 100) . "%</dd></div>
<div><dt>Health</dt><dd>{$ir['hp']}/{$ir['maxhp']}</dd></div>
<div><dt>Days here</dt><dd>" . number_format($ir['daysold']) . "</dd></div>
</dl>
<p>Home is " . e($ir['hNAME'] ?? '' ?: 'the street') . ". <a href='index.php'>Go there</a> or <a href='explore.php'>head into the city</a>.</p>
<h4>The paper says</h4>
<div class='paper'>" . nl2br((string) $db->value('SELECT `content` FROM `papercontent`', [], 'Nothing in it today.')) . "</div>
</section>
<section><h4>Where you stand</h4>
<table class='table'><thead><tr><th>Stat</th><th>You</th><th>Rank</th></tr></thead><tbody>{$rows}</tbody></table></section>
</div>";
$h->endpage();
