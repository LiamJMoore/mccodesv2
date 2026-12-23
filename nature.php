<?php
declare(strict_types=1);
/**
 * LMCodes: the kind of person your character is. The rules are in engine/mods/Nature.php, the page in engine/mods/NatureView.php, the words in engine/nature/.
 */
global $ir, $h;
require_once('globals.php');
$about = in_int('u', 0, $_GET);
$about > 0 && $about !== (int)$ir['userid'] ? nature_other($ir, $about) : nature_page($ir);
$h->endpage();
