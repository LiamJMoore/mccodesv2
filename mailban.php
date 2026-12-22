<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

/** Staff: mail ban, reached from a profile. staff_punit.php has the same thing among the other punishments. */
global $h;
require_once('globals.php');
staff_need('manage_punishments');

$said = '';
if (staff_sent('mailban', $said)) {
    $target = staff_user();
    $reason = in_str('reason', 255, '', $_POST);
    $why    = strlen($reason) > 3 && strlen($reason) < 50 ? staff_punish('mail', $target, in_int('days', 0, $_POST), $reason) : 'Give a reason of 4 to 49 letters.';
    $said   = $why === null ? staff_done("{$target['username']} [{$target['userid']}] was banned from mail.", "viewuser.php?u={$target['userid']}") : staff_error($why);
}
echo staff_page_head('Mail ban', 'They cannot read or send mail until it ends. They are told, with the reason.') . $said . staff_form('mailban.php', 'mailban',
    staff_user_field('Player', 'user', in_int('userid', 0, $_GET)) . staff_field('Days', 'days', '', 'number') . staff_field('Reason', 'reason', '', 'text', 'The player sees this'), 'Ban from mail', [], 'danger');
$h->endpage();
