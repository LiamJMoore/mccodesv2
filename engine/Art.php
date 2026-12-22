<?php
declare(strict_types=1);

/**
 * The game's pictures, drawn in code: a skyline for each city, and a face for each player.
 *
 * A city is worked out from its number, so city 3 always has the same buildings, and nothing has to be uploaded. A face is
 * what its owner chose (engine/mods/Looks.php), drawn by engine/Person.php, or worked out from their number until they do.
 * art.php serves them as SVG files that browsers keep.
 */
require_once __DIR__ . '/Person.php';
require_once __DIR__ . '/Clothes.php';


/** A repeatable stream of numbers for a seed: $r(3, 9) gives a whole number from 3 to 9. */
function art_random(int $seed): Closure
{
    $seed = abs($seed) > 3000000000 ? $seed & 0x7fffffff : $seed;          // beyond that the next line is too big for a whole number
    $x = ($seed * 2654435761 + 1013904223) & 0x7fffffff;
    return function (int $lo, int $hi) use (&$x): int {
        $x = ($x * 1103515245 + 12345) & 0x7fffffff;
        return $lo + ($x >> 8) % ($hi - $lo + 1);
    };
}

/** The part of the day, by the server's clock: dawn, day, dusk or night. */
function art_phase(?int $now = null): string
{
    $h = (int)date('G', $now ?? time());
    return $h >= 5 && $h < 8 ? 'dawn' : ($h >= 8 && $h < 17 ? 'day' : ($h >= 17 && $h < 21 ? 'dusk' : 'night'));
}

const MCC_ART_SKY = [       // top, middle, horizon, far buildings, near buildings, lit window, share of windows lit, sun or moon
    'dawn' => ['#1B2233', '#5B4658', '#E0A070', '#3A3142', '#171620', '#FFD98A', 22, '#FFE2B8'],
    'day' => ['#33414C', '#6C7A7D', '#C9BB97', '#4A5355', '#1E2224', '#D9D2B4', 8, '#F6EBCB'],
    'dusk' => ['#14141F', '#4A2B33', '#D9803B', '#2C2029', '#121015', '#FFC658', 38, '#FFB765'],
    'night' => ['#07090F', '#111722', '#3A2F22', '#151922', '#0A0B0F', '#F2C14E', 46, '#E9E3CF'],
];

/** A city's skyline, 1600 by 420. Five kinds of city: towers, docks, old town, factories, hills. */
function art_city(int $id, string $phase = 'night'): string
{
    [$top, $mid, $low, $far, $near, $lamp, $lit, $orb] = MCC_ART_SKY[$phase] ?? MCC_ART_SKY['night'];
    $r = art_random($id * 97 + 5);
    $kind = ($id - 1) % 5;
    $o = "<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 1600 420' preserveAspectRatio='xMidYMax slice'><defs><linearGradient id='s' x1='0' y1='0' x2='0' y2='1'><stop offset='0' stop-color='{$top}'/><stop offset='.62' stop-color='{$mid}'/><stop offset='1' stop-color='{$low}'/></linearGradient></defs><rect width='1600' height='420' fill='url(#s)'/>";
    if ($phase === 'night' || $phase === 'dawn') {
        $stars = '';
        for ($i = 0; $i < 60; $i++) {
            $stars .= 'M' . $r(0, 1600) . ' ' . $r(0, 190) . 'h' . ($r(0, 4) === 0 ? '2.4' : '1.4');
        }
        $o .= "<path d='{$stars}' stroke='#fff' stroke-width='1.6' opacity='.45'/>";
    }
    $ox = $r(900, 1350);
    $oy = $phase === 'day' ? 80 : ($phase === 'night' ? 95 : 235);
    $o .= "<circle cx='{$ox}' cy='{$oy}' r='" . ($phase === 'night' ? 30 : 44) . "' fill='{$orb}' opacity='.9'/>";
    if ($phase === 'night') {
        $o .= "<circle cx='" . ($ox + 12) . "' cy='" . ($oy - 7) . "' r='27' fill='{$top}'/>";
    }
    // far row
    if ($kind === 4) {
        $o .= "<path d='M0 420V260Q180 150 380 250T780 215T1180 260T1600 190V420z' fill='{$far}'/>";
    }
    $d = '';
    for ($x = -10; $x < 1600; $x += $w) {
        $w = $r(38, 90);
        $t = 420 - $r($kind === 0 ? 150 : 90, $kind === 0 ? 300 : 190);
        $d .= "M{$x} 420V{$t}h{$w}V420z";
    }
    $o .= "<path d='{$d}' fill='{$far}'/>";
    // near row, with windows
    $d = '';
    $win = '';
    $extra = '';
    for ($x = -20; $x < 1600; $x += $w + $r(0, 14)) {
        $w = $r(70, 150);
        $tall = match ($kind) { 0 => $r(110, 290), 1 => $r(50, 120), 2 => $r(80, 150), 3 => $r(60, 130), default => $r(60, 170) };
        $t = 420 - $tall;
        $roof = $r(0, 5);
        if ($kind === 2 && $roof < 4) {                                        // gables
            $d .= "M{$x} 420V{$t}l" . intdiv($w, 2) . ' -' . $r(26, 46) . 'l' . ($w - intdiv($w, 2)) . ' ' . 0 . "V{$t}V420z";
            $d .= "M{$x} {$t}L" . ($x + intdiv($w, 2)) . ' ' . ($t - 40) . 'L' . ($x + $w) . " {$t}z";
        } elseif ($kind === 3 && $roof < 3) {                                  // saw-tooth roofs and chimneys
            $d .= "M{$x} 420V{$t}";
            for ($k = 0, $s = intdiv($w, 3); $k < 3; $k++) {
                $d .= "l0 -24l{$s} 24";
            }
            $d .= 'V420z';
            $cx = $x + $r(8, 40);
            $ch = $r(70, 130);
            $d .= "M{$cx} {$t}l4 -{$ch}h12l4 {$ch}z";
            $extra .= "<path d='M" . ($cx + 10) . ' ' . ($t - $ch) . "q26 -22 8 -46t30 -44' fill='none' stroke='#fff' stroke-width='16' stroke-linecap='round' opacity='.07'/>";
        } else {
            $d .= "M{$x} 420V{$t}h{$w}V420z";
            if ($roof === 0 && $tall > 90) {                                   // water tower
                $c = $x + intdiv($w, 2);
                $d .= 'M' . ($c - 14) . " {$t}v-16h-4v-26l18 -12l18 12v26h-4v16h-4v-16h-20v16z";
            } elseif ($roof === 1 && $kind === 0) {                            // mast with a warning light
                $c = $x + intdiv($w, 2);
                $d .= 'M' . ($c - 2) . " {$t}v-60h4v60z";
                $extra .= "<circle cx='{$c}' cy='" . ($t - 60) . "' r='3.5' fill='#E5484D'/>";
            } elseif ($roof === 2 && $tall > 100) {                            // stepped top
                $d .= 'M' . ($x + 14) . " {$t}v-22h" . ($w - 28) . 'v22z';
            }
        }
        if ($kind === 1 && $r(0, 3) === 0) {                                   // dock cranes
            $c = $x + $r(20, 60);
            $extra .= "<path d='M{$c} 420V210M" . ($c + 26) . " 420V210M" . ($c - 70) . ' 210H' . ($c + 90) . "M{$c} 210l13 -44l13 44M" . ($c + 13) . ' 166L' . ($c - 66) . ' 210M' . ($c - 54) . " 210v52' stroke='{$near}' stroke-width='6' fill='none'/>";
        }
        for ($wy = $t + 14; $wy < 404; $wy += 20) {
            for ($wx = $x + 11; $wx < $x + $w - 14; $wx += 17) {
                if ($r(1, 100) <= $lit) {
                    $win .= "M{$wx} {$wy}h7v9h-7z";
                }
            }
        }
    }
    return $o . "<g>{$extra}</g><path d='{$d}' fill='{$near}'/><path d='{$win}' fill='{$lamp}' opacity='.82'/></svg>";
}

/**
 * Somebody's face, 96 by 96, as they made it, or worked out from their number if they have not (engine/Person.php). For
 * putting inside another drawing; a page uses art_face_img(), which costs nothing.
 */
function art_face(int $id): string
{
    return person_svg(function_exists('look_of') && isset($GLOBALS['db']) ? look_of($id) : person_from($id));
}

/** The picture's address has the time it last changed in it, so browsers keep a face for a week and still show a new one at once. */
function art_face_url(int $userid): string
{
    return "art.php?k=face&amp;id={$userid}&amp;v=" . (function_exists('look_version') ? look_version($userid) : 2);
}

function art_face_img(int $userid, int $size = 48, string $class = 'face'): string
{
    return "<img class='{$class}' src='" . art_face_url($userid) . "' width='{$size}' height='{$size}' alt='' loading='lazy' />";
}

function art_city_url(int $city, ?string $phase = null): string
{
    return 'art.php?k=city&amp;id=' . $city . '&amp;p=' . ($phase ?? art_phase()) . '&amp;v=1';
}
