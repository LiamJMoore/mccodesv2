<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

/** Staff notes on a player. The form on a profile posts here; opened by itself it shows the notes to edit. */
global $db, $h, $userid;
require_once('globals.php');
staff_need('manage_users');

$id  = in_int('ID');
$who = $id > 0 ? $db->row('SELECT `userid`, `username`, `staffnotes` FROM `users` WHERE `userid` = ?', [$id]) : null;
if ($who === null) {
    page_stop('No such player', 'Open the notes from their profile.', 'user', 'staff.php', 'Staff panel');
}
$said  = '';
$notes = (string)$who['staffnotes'];
$new   = strip_tags(in_str('staffnotes', 20000, '', $_POST));
if (staff_sent('staffnotes', $said)) {
    if (!staff_may_touch($id)) {
        $said = staff_error('That account holds a staff role above yours.');
    } elseif ($new === '') {
        $said = staff_error('Write something first.');
    } else {
        $db->transaction(function () use ($db, $id, $new, $userid, $who): void {
            $old = (string)$db->value('SELECT `staffnotes` FROM `users` WHERE `userid` = ? FOR UPDATE', [$id]);
            $db->exec('UPDATE `users` SET `staffnotes` = ? WHERE `userid` = ?', [$new, $id]);
            $db->insert('staffnotelogs', ['snCHANGER' => (int)$userid, 'snCHANGED' => $id, 'snTIME' => time(), 'snOLD' => $old, 'snNEW' => $new]);
            staff_log("Changed the staff notes on {$who['username']} [{$id}]");
        });
        $notes = $new;
        $said  = staff_done('User notes updated!');
    }
} elseif ($new !== '') {
    $notes = $new;           // the page had expired: keep what was typed
}
echo staff_page_head("Staff notes: {$who['username']} [{$id}]", 'Only staff can read these.') . $said
    . staff_form('staffnotes.php', 'staffnotes', staff_field('Notes', 'staffnotes', $notes, 'textarea'), 'Save the notes', ['ID' => $id]) . "<p><a href='viewuser.php?u={$id}'>Back to the profile</a></p>";
$h->endpage();
