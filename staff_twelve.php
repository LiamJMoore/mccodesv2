<?php
declare(strict_types=1);
/**
 * LMCodes: staff, the Twelve (engine/mods/Cast.php): the switch, what they may cost, whether this host can run them, and what each of them has been up to.
 */
global $h;
require_once('sglobals.php');
staff_need('administrator');
cast_home_learn();
$said = '';
if (staff_sent('staff_twelve', $said)) {
    $said = cast_staff_do($_POST);
}
echo cast_staff_page(in_choice('see', array_keys(cast_people()), '', $_GET), $said);
$h->endpage();
