<?php
// Grew out of MCCodes v2 by Dabomstew & ColdBlooded, used under the MIT licence (see LICENSE).
declare(strict_types=1);
/**
 * LMCodes: the city in numbers.
 */
global $db, $h, $set;
require_once('globals.php');
$n = array_map('intval', $db->row("SELECT COUNT(*) AS `players`, SUM(`money`) AS `cash`, SUM(`crystals`) AS `crystals`, SUM(`bankmoney` > -1) AS `accounts`, SUM(IF(`bankmoney` > -1, `bankmoney`, 0)) AS `bank`,
    SUM(`gender` = 'Male') AS `men`, SUM(`gender` = 'Female') AS `women`, SUM(`laston` > ?) AS `today`, SUM(`jail` > 0) AS `jail`, SUM(`hospital` > 0) AS `hospital`,
    (SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 1) AS `folk` FROM `users` WHERE `user_level` <> 0" . cast_not_sql('`userid`'), [time() - 86400]));
$items = (int)$db->value('SELECT SUM(`v`.`inv_qty`) FROM `inventory` AS `v` INNER JOIN `users` AS `u` ON `u`.`userid` = `v`.`inv_userid` AND `u`.`user_level` <> 0' . cast_not_sql(), [], 0);
$mail = (int)$db->value('SELECT COUNT(*) FROM `mail`');
$events = (int)$db->value('SELECT COUNT(*) FROM `events`');
$gangs = (int)$db->value('SELECT COUNT(*) FROM `gangs` WHERE `gangID` NOT IN (SELECT `gang` FROM `v4_resident_gangs`)');
// how far people get: one row per level, folded into the ranks
$ranks = array_fill_keys(MCC_RANKS, 0);
foreach ($db->all('SELECT `level`, COUNT(*) AS `n` FROM `users` WHERE `user_level` > 0' . cast_not_sql('`userid`') . ' GROUP BY `level`') as $r) {
    $ranks[profile_rank((int)$r['level'])] += (int)$r['n'];
}
$most = max(1, ...array_values($ranks));
$each = max(1, $n['players']);
$num = fn (int $v): string => number_format($v);
echo '<h3>' . text_show((string)$set['game_name']) . " in numbers</h3><div class='st-top'><p><b>" . $num($n['players']) . '</b> ' . ($n['players'] === 1 ? 'player' : 'players') . '<small>' . $num($n['today']) . " seen in the last day</small></p>
    <p><b>" . money_formatter($n['cash'] + $n['bank']) . '</b> with players<small>' . money_formatter($n['cash']) . ' in pockets, ' . money_formatter($n['bank']) . " in the bank</small></p>
    <p><b>" . money_formatter(econ_money()['all']) . "</b> in the whole economy<small>everybody together. <a href='economy.php'>Who has it</a></small></p></div>
<div class='st-cols'><section><h4>How far people get</h4><ol class='st-ranks'>";
$levels = array_flip(MCC_RANKS);
foreach ($ranks as $rank => $count) {
    echo '<li><span>' . e($rank) . "<small>Level {$levels[$rank]}</small></span><span class='bar' style='--v:" . round($count * 100 / $most, 1) . "%'><i></i></span><b>" . $num($count) . '</b></li>';
}
echo "</ol></section><section><h4>The small print</h4>" . ($n['folk'] > 0 ? "<p class='quiet'>All of this is players. Residents have a line of their own.</p>" : '') . "<dl class='st-list'>"
    . '<dt>Men and women</dt><dd>' . $num($n['men']) . ' and ' . $num($n['women']) . '</dd>' . ($n['folk'] > 0 ? "<dt><a href='userlist.php?who=residents'>Residents</a>, played by the computer</dt><dd>" . $num($n['folk']) . '</dd>' : '') . '<dt>Gangs</dt><dd>' . $num($gangs) . '</dd><dt>In jail</dt><dd>' . $num($n['jail']) . '</dd><dt>In hospital</dt><dd>' . $num($n['hospital']) . '</dd>'
    . '<dt>Cash each, on average</dt><dd>' . money_formatter(intdiv($n['cash'], $each)) . '</dd><dt>Bank accounts</dt><dd>' . $num($n['accounts']) . '</dd><dt>In each account, on average</dt><dd>' . money_formatter(intdiv($n['bank'], max(1, $n['accounts']))) . '</dd>'
    . '<dt>Gold</dt><dd>' . $num($n['crystals']) . '</dd><dt>Gold each, on average</dt><dd>' . $num(intdiv($n['crystals'], $each)) . '</dd><dt>Items people own</dt><dd>' . $num($items) . '</dd><dt>Messages kept</dt><dd>' . $num($mail) . '</dd><dt>Events kept</dt><dd>' . $num($events) . '</dd></dl></section></div>';
$h->endpage();
