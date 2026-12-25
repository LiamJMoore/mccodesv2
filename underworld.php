<?php
declare(strict_types=1);
/**
 * LMCodes: the underworld, as anybody may read it: who has which city and who pays them, the big gangs, who is with whom, the bureau and the cells, and what is being said.
 * Only looked at: nothing on this page can be pressed that does anything. What it shows is worked out in engine/mods/Underworld*.php, and drawn in UnderworldView.php.
 */
global $ir, $h;
require_once('globals.php');
$at = in_choice('at', array_keys(MCC_UV_ROOMS), 'map', $_GET);
$mine = (int)$ir['gang'];
echo "<div class='uv at-{$at}'><header><h3>The Underworld</h3>" . uv_rooms_html($at) . '</header>' . match ($at) {
    'gangs' => uv_gangs_html($mine),
    'sides' => uv_sides_html($mine),
    'law' => uv_law_html(),
    'talk' => uv_talk_html(max(1, in_int('p', 1, $_GET))),
    default => uv_map_html($mine, in_int('city', 0, $_GET), (int)$ir['location']),
} . '</div>';
$h->endpage();
