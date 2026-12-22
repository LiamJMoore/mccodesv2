<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

/** How one of your gang's organised crimes went. Staff who look after gangs or logs can read any gang's. */
global $db, $ir, $h;
require_once('globals.php');

$r = $db->row('SELECT `oclGANG`, `ocCRIMEN`, `ocTIME`, `oclLOG`, `oclRESULT`, `oclMONEY` FROM `oclogs` WHERE `oclID` = ?', [in_int('ID', 0, $_GET)]);
if ($r === null || ((int)$r['oclGANG'] !== (int)$ir['gang'] && !check_access(['manage_gangs', 'view_logs']))) {
    page_stop('No such crime', 'Your gang has no record of it.', 'mask');
}
$won = $r['oclRESULT'] === 'success';
echo '<h3>' . staff_text($r['ocCRIMEN']) . "</h3><p class='lede'>" . date('F j, Y, g:i a', (int)$r['ocTIME']) . '</p>'
    . play_outcome($won ? 'win' : 'lose', $won ? 'It came off' : 'It went wrong', staff_text($r['oclLOG'], true), ['money' => (int)$r['oclMONEY']])
    . "<p><a href='yourgang.php'>Your gang</a></p>";
$h->endpage();
