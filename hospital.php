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
// what is pressed at the bedside comes first, so that the ward is drawn as it is afterwards (engine/mods/Arrest.php)
if (isset($_POST['guide']))
{
    $said = guide_act($ir);
}
elseif (isset($_POST['use']))
{
    $said = verify_csrf_code('medicine', in_str('verf', 64, '', $_POST)) ? held_dose($userid, in_int('use', 0, $_POST)) : play_expired();
    player_refresh();
    if ((int) $ir['hospital'] <= 0)
    {
        $said .= "<p class='mine'>You are on your feet. <a class='btn' href='index.php'>Get out of here</a></p>";
    }
}
else
{
    $said = '';
}
$in = locked_counts('hospital');          // engine/mods/ResidentLists.php
$n = array_sum($in);
$rows = $db->all('SELECT u.`userid`, u.`username`, u.`level`, u.`hospital`, u.`user_level`, u.`hospreason`, u.`hp`, u.`maxhp`, g.`gangPREF` FROM `users` AS u LEFT JOIN `gangs` AS g ON u.`gang` = g.`gangID` WHERE u.`hospital` > 0
    ORDER BY ' . locked_order_sql('u') . ', IF(u.`user_level` = 0, (u.`gang` = 0 OR u.`gang` <> ?) * 1000 + ABS(CAST(u.`level` AS SIGNED) - ?), 0), u.`hospital` DESC, u.`userid` LIMIT ' . MCC_LOCKED_LIST, [(int) $ir['gang'], (int) $ir['level']]);        // of the residents, your own gang and those near your level
$rows = locked_sorted($rows, MCC_LOCKED_RESIDENTS['hospital']);
echo "<h3>Hospital</h3><p class='lede'>" . (locked_say($in, 'in the beds') ?: ($n === 0 ? 'Every bed is made. A slow night.' : ($n === 1 ? 'One bed taken.' : number_format($n) . ' beds taken.'))) . '</p>';
echo $said;
if ($ir['hospital'] > 0)
{
    // the doctor from their island, if there is one on wages (engine/mods/Island.php)
    if (isset($_POST['doctor'])) {
        $r = verify_csrf_code('island_doctor', in_str('verf', 64, '', $_POST)) ? island_doctor($userid) : null;
        echo $r === null ? play_expired() : (is_string($r) ? play_outcome('info', 'Not today', e($r)) : play_outcome('win', 'The doctor has been', "{$r} " . ($r === 1 ? 'minute' : 'minutes') . ' sooner than the ward said.'));
        player_refresh();
    }
    if ($ir['hospital'] > 1 && $db->value('SELECT 1 FROM `v4_islands` WHERE `userid` = ? AND `doctor` > 0', [$userid]) !== null && perk_used_today($userid, 'island_doctor') === 0) {
        echo play_form('hospital.php', 'island_doctor', '<button>Send for your doctor</button> <small>Half of what is left, once a day.</small>', ['doctor' => 1]);
    }
}
if ($ir['hospital'] > 0 && school_mends($userid) > 0)
{
    // somebody who has done anatomy at the school (engine/mods/School.php)
    if (isset($_POST['mend'])) {
        $r = verify_csrf_code('school_mend', in_str('verf', 64, '', $_POST)) ? school_mend($userid) : null;
        echo $r === null ? play_expired() : (is_string($r) ? play_outcome('info', 'Not now', e($r)) : play_outcome('win', 'You have set yourself right', "{$r} " . ($r === 1 ? 'minute' : 'minutes') . ' sooner than the ward said. The nurse says that you hold a needle like a lecturer.'));
        player_refresh();
    }
    if ($ir['hospital'] > 3 && perk_used_today($userid, 'school_mend') < school_mends($userid)) {
        echo play_form('hospital.php', 'school_mend', "<button class='ghost'>Set yourself right</button><small style='display:block;margin-top:8px'>You have done anatomy. A quarter of what is left, " . MCC_SCHOOL_MEND_MOST . ' minutes at most, ' . (school_mends($userid) === 2 ? 'twice' : 'once') . ' a day.</small>', ['mend' => 1]);
    }
}
if ($ir['hospital'] > 0)
{
    $guide = guide_held($ir, 'hospital.php');
    $rows = array_filter($rows, fn (array $r): bool => (int) $r['userid'] !== $userid);        // their own bed is drawn above, larger
    echo held_ward_html($ir) . $guide . held_places_html($ir, 'Also open from here', 'hospital.php', $guide);
}
echo fair_own($ir);          // engine/mods/Fair.php
if ($rows)
{
    people_prime(array_column($rows, 'userid'));
    $apart = locked_apart('ward', $ir['hospital'] > 0 ? 'Who else is in' : 'Players');
    $shown = 0;
    foreach ($rows as $r)
    {
        $hp = (int) round(100 * $r['hp'] / max(1, $r['maxhp']));
        $npc = locked_kind($r) === 'residents';
        $shown += $npc ? 1 : 0;
        $why = $npc ? str_replace(' ' . MCC_RESIDENT_MARK, '', (string) $r['hospreason']) : $r['hospreason'];         // one mark to a row is enough
        echo $apart($r) . '<li' . (real_person($r) ? " class='" . folk_kind($r) . "'" : '') . "><div class='bed'>" . art_face_img((int) $r['userid'], 54) . "<i></i></div><div class='chart'><b>" . (trim((string) $r['gangPREF']) !== '' ? "<span class='pp-gang'>" . e($r['gangPREF']) . '</span>' : '') . "<a href='viewuser.php?u={$r['userid']}'>" . plate_name((int)$r['userid'], $r['username']) . '</a></b><small>Level ' . number_format($r['level']) . ", health {$hp}%</small><p>" . (reason_html($why) ?: 'No notes.') . "</p></div><b class='left'>{$r['hospital']} min</b></li>";
    }
    echo '</ul>' . locked_rest($in, $shown, 'further down the corridor');
}
$h->endpage();
