<?php
declare(strict_types=1);
/**
 * LMCodes: people the player means to come back to. The work is in engine/mods/Contacts.php.
 */
global $ir, $h;
require_once('globals.php');
contact_page('targets', $ir);
$h->endpage();
