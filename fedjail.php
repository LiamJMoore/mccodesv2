<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

global $db, $h;
require_once('globals.php');
$fed = $db->all('SELECT f.`fed_userid`, f.`fed_days`, f.`fed_reason`, f.`fed_jailedby`, u.`username`, j.`username` AS jailer FROM `fedjail` AS f INNER JOIN `users` AS u ON f.`fed_userid` = u.`userid`
    LEFT JOIN `users` AS j ON f.`fed_jailedby` = j.`userid` ORDER BY f.`fed_days`, f.`fed_id` LIMIT 200');
$mail = $db->all('SELECT `userid`, `username`, `mailban`, `mb_reason` FROM `users` WHERE `user_level` <> 0 AND `mailban` > 0 ORDER BY `mailban`, `userid` LIMIT 200');
$days = fn ($n): string => $n == 1 ? '1 day' : number_format($n) . ' days';
echo "<h3>Federal jail</h3><p class='lede'>Cheats go here. They cannot play until they are let out, and everybody can read why.</p>";
if ($fed)
{
    echo "<table class='table'><thead><tr><th>Who</th><th>Left</th><th>Reason</th><th>Put away by</th></tr></thead><tbody>";
    foreach ($fed as $r)
    {
        echo "<tr><td><a href='viewuser.php?u={$r['fed_userid']}'>" . e($r['username']) . '</a></td><td>' . $days($r['fed_days']) . '</td><td>' . reason_html($r['fed_reason']) . '</td><td>'
            . ($r['jailer'] === null ? 'The staff' : "<a href='viewuser.php?u={$r['fed_jailedby']}'>" . e($r['jailer']) . '</a>') . '</td></tr>';
    }
    echo '</tbody></table>';
}
else
{
    echo '<p>Nobody inside.</p>';
}
echo "<h4>Banned from the mail</h4><p class='quiet'>For abuse in messages. They can play, but not write.</p>";
if ($mail)
{
    echo "<table class='table'><thead><tr><th>Who</th><th>Left</th><th>Reason</th></tr></thead><tbody>";
    foreach ($mail as $r)
    {
        echo "<tr><td><a href='viewuser.php?u={$r['userid']}'>" . e($r['username']) . '</a></td><td>' . $days($r['mailban']) . '</td><td>' . reason_html($r['mb_reason']) . '</td></tr>';
    }
    echo '</tbody></table>';
}
else
{
    echo '<p>Nobody at the moment.</p>';
}
$h->endpage();
