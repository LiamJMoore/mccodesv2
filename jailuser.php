<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

/** Staff: jail a player, reached from a profile. staff_punit.php has the same thing among the other punishments. */
global $h;
require_once('globals.php');
staff_need('manage_punishments');

$said = '';
if (staff_sent('jailuser', $said)) {
    $target = staff_user();
    $reason = in_str('reason', 255, '', $_POST);
    $why    = strlen($reason) > 3 && strlen($reason) < 50 ? staff_punish('fed', $target, in_int('days', 0, $_POST), $reason) : 'Give a reason of 4 to 49 letters.';
    $said   = $why === null ? staff_done("{$target['username']} [{$target['userid']}] was jailed.", "viewuser.php?u={$target['userid']}") : staff_error($why);
}
echo staff_page_head('Jail a player', 'Federal jail: they can do nothing in the game until it ends.') . $said . staff_form('jailuser.php', 'jailuser',
    staff_user_field('Player', 'user', in_int('userid', 0, $_GET)) . staff_field('Days', 'days', '', 'number') . staff_field('Reason', 'reason', '', 'text', 'The player sees this'), 'Jail them', [], 'danger');
$h->endpage();
