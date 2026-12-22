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
$n = (int) $db->value('SELECT COUNT(*) FROM `users` WHERE `hospital` > 0');
$rows = $db->all('SELECT u.`userid`, u.`username`, u.`level`, u.`hospital`, u.`hospreason`, u.`hp`, u.`maxhp`, g.`gangPREF` FROM `users` AS u LEFT JOIN `gangs` AS g ON u.`gang` = g.`gangID` WHERE u.`hospital` > 0 ORDER BY u.`hospital` DESC, u.`userid` LIMIT ' . MCC_LOCKED_LIST);
echo "<h3>Hospital</h3><p class='lede'>" . ($n === 0 ? 'Every bed is made. A slow night.' : ($n === 1 ? 'One bed taken.' : number_format($n) . ' beds taken.')) . '</p>';
if ($ir['hospital'] > 0)
{
    echo "<p class='mine'>You are in here for {$ir['hospital']} more minutes. Something from your <a href='inventory.php'>bag</a> may shorten it.</p>";
}
if ($rows)
{
    echo "<ul class='ward'>";
    foreach ($rows as $r)
    {
        $hp = (int) round(100 * $r['hp'] / max(1, $r['maxhp']));
        echo "<li><div class='bed'>" . art_face_img((int) $r['userid'], 54) . "<i></i></div><div class='chart'><b>" . e($r['gangPREF']) . " <a href='viewuser.php?u={$r['userid']}'>" . e($r['username']) . '</a></b><small>Level ' . number_format($r['level']) . ", health {$hp}%</small><p>" . (reason_html($r['hospreason']) ?: 'No notes.') . "</p></div><b class='left'>{$r['hospital']} min</b></li>";
    }
    echo '</ul>';
}
$h->endpage();
