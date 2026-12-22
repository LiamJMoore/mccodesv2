<?php
declare(strict_types=1);

/**
 * The game's pictures, drawn in code: a skyline for each city, and a face for each player.
 *
 * Each picture is worked out from a number, so city 3 always has the same buildings and player 12 the same face, and
 * nothing has to be stored or uploaded. art.php serves them as SVG files that browsers keep. No database is used.
 */

/** A repeatable stream of numbers for a seed: $r(3, 9) gives a whole number from 3 to 9. */
function art_random(int $seed): Closure
{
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

/** The hour as it is drawn: the parts of the day above, and the small hours, when most of the windows have gone out. */
function art_hour(?int $now = null): string
{
    return (int)date('G', $now ?? time()) < 5 ? 'deep' : art_phase($now);
}

const MCC_ART_SKY = [       // top, middle, horizon, far buildings, near buildings, lit window, share of windows lit, sun or moon
    'dawn' => ['#1B2233', '#5B4658', '#E0A070', '#3A3142', '#171620', '#FFD98A', 22, '#FFE2B8'],
    'day' => ['#33414C', '#6C7A7D', '#C9BB97', '#4A5355', '#1E2224', '#D9D2B4', 8, '#F6EBCB'],
    'dusk' => ['#14141F', '#4A2B33', '#D9803B', '#2C2029', '#121015', '#FFC658', 38, '#FFB765'],
    'night' => ['#07090F', '#111722', '#3A2F22', '#151922', '#0A0B0F', '#F2C14E', 46, '#E9E3CF'],
    'deep' => ['#04060B', '#0A0E17', '#1B1A1E', '#0D1018', '#06070A', '#D9A93F', 13, '#D8D4C6'],
];
/**
 * The weather a skyline can be drawn in (engine/mods/Weather.php): what the sky is mixed with by dawn, day, dusk and
 * night, how much, how much of that reaches the far and the near buildings, how clearly sun or moon come through, and
 * what is drawn on top.
 */
const MCC_ART_WEATHER = [
    'cloud' => [['#6E6872', '#8A9397', '#4A3F47', '#1A1F28'], 45, 14, 0, 35, 'cloud'],
    'rain' => [['#565766', '#5E686E', '#35323C', '#151B25'], 72, 30, 8, 0, 'cloud'],
    'storm' => [['#3A3B49', '#363F47', '#231F2A', '#0D1119'], 82, 30, 5, 0, 'cloud'],
    'fog' => [['#A79C9C', '#AEB3B0', '#6B5F5E', '#343A44'], 72, 68, 24, 30, 'fog'],
    'snow' => [['#A8A2B0', '#B4BCC2', '#69626F', '#2C3442'], 62, 34, 6, 0, 'snow'],
    'heat' => [['#F0B070', '#E9C277', '#E8703A', '#4A2A22'], 42, 16, 3, 100, 'heat'],
    'blackfog' => [['#4A4238', '#5A5242', '#332A24', '#14120F'], 88, 74, 34, 12, 'fog'],
    'hollowtide' => [['#D8B7A0', '#CFC9AC', '#D08A5A', '#1C2A34'], 30, 0, 0, 90, 'tide'],
    'redrain' => [['#7A3A34', '#8E4A3C', '#5A2422', '#3A1414'], 74, 34, 8, 0, 'cloud'],
    'whiteout' => [['#CFCDD6', '#DDE2E5', '#9A95A2', '#4A5464'], 88, 76, 30, 0, 'snow'],
    'greenlights' => [['#1F4A44', '#1F4A44', '#16382F', '#0C2A24'], 30, 0, 0, 90, 'lights'],
    'furnace' => [['#E88A4A', '#E59A4C', '#D9482A', '#5A2418'], 66, 34, 6, 100, 'heat'],
    'fisthail' => [['#4A5058', '#47535A', '#2A2B35', '#121820'], 84, 32, 6, 0, 'cloud'],
    'glassstorm' => [['#8FA3B2', '#93A9B5', '#4C5A6B', '#22303F'], 66, 34, 8, 0, 'ice'],
    'starfall' => [['#1B2233', '#33414C', '#14141F', '#050712'], 20, 0, 0, 60, 'stars'],
    'latesun' => [['#0B0F1A', '#0F1522', '#0F1018', '#090C14'], 88, 60, 40, 0, 'late'],
    'fishrain' => [['#5C6472', '#6A777E', '#3A3B48', '#182230'], 72, 30, 8, 0, 'fish'],
    'goldwind' => [['#C9A050', '#D3AE58', '#A8702E', '#4C3A1C'], 80, 62, 24, 45, 'dust'],
];

/** One colour with $percent of another in it. */
function art_mix(string $a, string $b, int $percent): string
{
    $o = '#';
    for ($i = 1; $i < 7; $i += 2) {
        $o .= sprintf('%02X', (int)round((hexdec(substr($a, $i, 2)) * (100 - $percent) + hexdec(substr($b, $i, 2)) * $percent) / 100));
    }
    return $o;
}

/** The colours of an hour in some weather: as MCC_ART_SKY, for anything that draws a street, a map or a skyline. */
function art_sky(string $phase, string $weather = ''): array
{
    $sky = MCC_ART_SKY[$phase] ?? MCC_ART_SKY['night'];
    if (!isset(MCC_ART_WEATHER[$weather])) {
        return $sky;
    }
    [$tints, $much, $far, $near] = MCC_ART_WEATHER[$weather];
    $tint = $tints[['dawn' => 0, 'day' => 1, 'dusk' => 2][$phase] ?? 3];
    if ($phase === 'deep') {
        $tint = art_mix($tint, '#000000', 35);
    }
    $low = art_mix($tint, $sky[2], $weather === 'heat' || $weather === 'furnace' ? 40 : 22);        // a little of the horizon always gets through
    return [art_mix($sky[0], $tint, (int)($much * 0.85)), art_mix($sky[1], $tint, $much), art_mix($sky[2], $low, $much), art_mix($sky[3], $tint, $far), art_mix($sky[4], $tint, $near), $sky[5],
        min(60, $sky[6] + ($much > 60 && $phase !== 'deep' ? 14 : 0)), $sky[7]];
}

/**
 * A city's skyline, 1600 by 420. Five kinds of city: towers, docks, old town, factories, hills. $weather is a key of
 * MCC_ART_WEATHER; what falls is laid over the picture by the stylesheet, so one file serves with and without motion.
 */
function art_city(int $id, string $phase = 'night', string $weather = '', bool $blackout = false, string $mark = ''): string
{
    [$top, $mid, $low, $far, $near, $lamp, $lit, $orb] = art_sky($phase, $weather);
    [, , , , $seen, $over] = MCC_ART_WEATHER[$weather] ?? [[], 0, 0, 0, 90, ''];
    if ($weather === 'latesun') {
        $phase = 'deep';
    }
    $dark = $phase === 'night' || $phase === 'deep';
    $r = art_random($id * 97 + 5);
    $kind = ($id - 1) % 5;
    $o = "<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 1600 420' preserveAspectRatio='xMidYMax slice'><defs><linearGradient id='s' x1='0' y1='0' x2='0' y2='1'><stop offset='0' stop-color='{$top}'/><stop offset='.62' stop-color='{$mid}'/><stop offset='1' stop-color='{$low}'/></linearGradient></defs><rect width='1600' height='420' fill='url(#s)'/>";
    if ($dark || $phase === 'dawn') {
        $stars = '';
        $s = art_random($id * 97 + 6);                                         // their own numbers, so the buildings are the same at every hour
        for ($i = 0; $i < 60; $i++) {
            $stars .= 'M' . $s(0, 1600) . ' ' . $s(0, 190) . 'h' . ($s(0, 4) === 0 ? '2.4' : '1.4');
        }
        if ($seen >= 60) {
            $o .= "<path d='{$stars}' stroke='#fff' stroke-width='1.6' opacity='.45'/>";
        }
    }
    $ox = $r(900, 1350);
    $oy = $phase === 'day' ? 80 : ($phase === 'night' ? 95 : ($phase === 'deep' ? 150 : 235));
    if ($seen > 0) {
        $o .= "<circle cx='{$ox}' cy='{$oy}' r='" . (($dark ? 30 : 44) + ($over === 'heat' && !$dark ? 14 : 0)) . "' fill='{$orb}' opacity='" . round($seen * 0.9 / 100, 2) . "'/>";
        if ($dark) {
            $o .= "<circle cx='" . ($ox + 12) . "' cy='" . ($oy - 7) . "' r='27' fill='{$top}'/>";
        }
    }
    $o .= art_weather_sky($over, $id, $top, $mid);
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
                if ($r(1, 100) <= $lit && !$blackout) {
                    $win .= "M{$wx} {$wy}h7v9h-7z";
                }
            }
        }
    }
    $roofs = match ($over) { 'snow' => "<path d='{$d}' fill='" . art_mix('#F2F5F8', $top, $dark ? 62 : 22) . "' transform='translate(0 -7)'/>", 'ice' => "<path d='{$d}' fill='none' stroke='#E4F2FA' stroke-opacity='.6' stroke-width='3'/>", default => '' };
    $o .= "<g>{$extra}</g>" . ($over === 'fog' || $over === 'dust' ? art_weather_banks($id, $mid, 205, '.4') : '') . "{$roofs}<path d='{$d}' fill='{$near}'/><path d='{$win}' fill='{$lamp}' opacity='.82'/>"
        . ($over === 'fog' || $over === 'dust' ? art_weather_banks($id + 7, $low, 290, '.34') : '');
    if (isset(MCC_ART_MARKS[$mark])) {
        [$shape, $light] = MCC_ART_MARKS[$mark];
        $o .= "<g transform='translate(-160 -84) scale(1.2)'><path d='{$shape}' fill='" . ($dark ? '#34333A' : '#0B0B0E') . "' stroke='{$mid}' stroke-width='3' paint-order='stroke'/><path d='{$light}' fill='#F2CF6B'/></g>";
    }
    return $o . '</svg>';
}

/** Long flat banks of fog lying between the buildings. */
function art_weather_banks(int $seed, string $colour, int $y, string $opacity): string
{
    $r = art_random($seed * 71 + 13);
    $o = '';
    for ($i = 0; $i < 10; $i++) {
        $o .= "<rect x='" . $r(-300, 1300) . "' y='" . ($y + $r(0, 90)) . "' width='" . $r(620, 1300) . "' height='" . ($h = $r(22, 70)) . "' rx='" . intdiv($h, 2) . "'/>";
    }
    return "<g fill='{$colour}' opacity='{$opacity}'>{$o}</g>";
}

/** What the weather puts in the sky behind the buildings. */
function art_weather_sky(string $what, int $id, string $top, string $mid): string
{
    $r = art_random($id * 53 + 19);
    if (in_array($what, ['cloud', 'snow', 'ice', 'fish'], true)) {            // two decks of flat cloud, the lower one darker
        $o = '';
        foreach ([[$mid, '#FFFFFF', 9, 20, 90], [$top, '#000000', 24, 70, 150]] as [$base, $to, $much, $lo, $hi]) {
            $d = '';
            for ($x = -80; $x < 1640; $x += $w + $r(20, 120)) {
                $w = $r(190, 380);
                $y = $r($lo, $hi);
                $d .= "M{$x} {$y}a30 30 0 0 1 34 -30a46 46 0 0 1 " . intdiv($w, 3) . ' -14a58 58 0 0 1 ' . intdiv($w, 3) . " 6a34 34 0 0 1 " . ($w - 34 - 2 * intdiv($w, 3)) . ' 38z';
            }
            $o .= "<path d='{$d}' fill='" . art_mix($base, $to, $much) . "'/>";
        }
        return $o;
    }
    if ($what === 'lights') {
        $o = '';
        foreach (['#4FD6A0', '#8BE6B2', '#3FA6A0'] as $i => $c) {
            $x = $r(60, 260) + $i * 420;
            $y = $r(40, 90);
            $o .= "<path d='M{$x} {$y}q120 -60 240 0t260 -10t180 30l-14 130q-90 -40 -180 -14t-250 -4t-226 24z' fill='{$c}' opacity='.24'/><path d='M{$x} {$y}q120 -60 240 0t260 -10t180 30' fill='none' stroke='{$c}' stroke-width='5' opacity='.6'/>";
        }
        return $o;
    }
    if ($what === 'stars') {
        $d = '';
        for ($i = 0; $i < 15; $i++) {
            $n = $r(40, 130);
            $d .= 'M' . $r(40, 1580) . ' ' . $r(10, 200) . "l-{$n} " . intdiv($n, 2);
        }
        return "<path d='{$d}' stroke='#FFF3CF' stroke-width='2.500' stroke-linecap='round' opacity='.8'/>";
    }
    if ($what === 'tide') {                                                   // hulls lying over where the water was
        return "<g transform='translate(0 -88)'><path d='M0 520V318Q400 296 800 312T1600 300V520z' fill='#5B5347'/><path d='M150 306l26 26h120l34 -40zM232 292l-18 -84M700 300l18 24h150l20 -34zM760 294l22 -96l6 96zM1290 296l20 26h130l30 -40zM1372 286l-34 -88' fill='#2A2620' stroke='#2A2620' stroke-width='5'/></g>";
    }
    return $what === 'heat' ? "<path d='M0 262h1600v8H0zM0 286h1600v5H0zM0 304h1600v3H0z' fill='#fff' opacity='.09'/>" : '';
}

/** A player's face, 96 by 96: a head and shoulders under street light, with one of several hats, collars and extras. */
function art_face(int $id): string
{
    $r = art_random($id * 131 + 17);
    $bg = [['#3B2E1A', '#D4AF37'], ['#16302F', '#5FA8A0'], ['#3A1D1E', '#C4574F'], ['#1D2740', '#7C97CC'], ['#2D2438', '#A98AC4'], ['#24301C', '#98AF62']][$r(0, 5)];
    $skin = ['#F0C8A0', '#D9A679', '#B97F55', '#8E5B3A', '#64402A', '#E8B78F'][$r(0, 5)];
    $hair = ['#17130F', '#3A2517', '#6B4423', '#A9793B', '#8C8880', '#7A2E1D'][$r(0, 5)];
    $coat = ['#1B1B1E', '#4A3B24', '#2A3440', '#4A2226', '#5B5344'][$r(0, 4)];
    $hat = ['#141416', '#3D3120', '#4A4B50', '#2B1B1D'][$r(0, 3)];
    $head = $r(0, 5);
    $o = "<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 96 96'><rect width='96' height='96' fill='{$bg[0]}'/><circle cx='" . $r(20, 76) . "' cy='26' r='34' fill='{$bg[1]}' opacity='.55'/>";
    if ($head === 3) {
        $o .= "<path d='M27 42q-4 34 6 42h30q10 -8 6 -42z' fill='{$hair}'/>";
    }
    $o .= "<path d='M8 96q2 -24 28 -28h24q26 4 28 28z' fill='{$coat}'/><path d='M39 60h18v12l-9 9l-9 -9z' fill='{$skin}'/><path d='M39 63q9 8 18 0v5q-9 8 -18 0z' opacity='.25'/>";
    $o .= "<path d='M36 68l12 14l12 -14l8 5l-14 23h-12l-14 -23z' fill='{$coat}'/><path d='M36 68l12 14l12 -14M28 73l14 23M68 73l-14 23' fill='none' stroke='#000' stroke-opacity='.35' stroke-width='2'/>";
    $o .= "<path d='M31 40q0 -17 17 -17t17 17q0 26 -17 28q-17 -2 -17 -28z' fill='{$skin}'/><path d='M48 23q17 0 17 17q0 26 -17 28q9 -14 0 -45z' opacity='.16'/>";
    $o .= match ($head) {
        0, 1 => "<path d='M18 36q30 -10 60 0q-8 5 -30 5t-30 -5z' fill='{$hat}'/><path d='M30 35l3 -20q15 -9 18 0q8 -6 12 1l3 19q-18 -5 -36 0z' fill='{$hat}'/><path d='M30.5 31q17 -5 35 0l.5 4q-18 -5 -36 0z' fill='{$bg[1]}'/>",
        2 => "<path d='M28 35q0 -18 21 -18t20 16q9 1 9 5q-26 -6 -50 -3z' fill='{$hat}'/>",
        3 => "<path d='M29 44q-1 -26 19 -26t19 26q-5 -12 -14 -14q-12 8 -24 14z' fill='{$hair}'/>",
        4 => "<path d='M30 38q0 -21 19 -20q20 1 17 21q-3 -10 -9 -11q-14 5 -27 10z' fill='{$hair}'/>",
        default => "<path d='M29 36q1 -20 19 -20t19 20q-19 -6 -38 0z' fill='{$hat}'/><path d='M28 33q20 -7 40 0v6q-20 -6 -40 0z' fill='{$bg[1]}'/>",
    };
    $o .= $r(0, 4) === 0
        ? "<path d='M33 43h13v5q-1 4 -6 4t-7 -5zM50 43h13v4q-1 5 -7 5t-6 -4zM45 44h6' fill='#0B0B0C' stroke='#0B0B0C' stroke-width='1.5'/>"
        : "<path d='M37 47h6M53 47h6' stroke='#17120E' stroke-width='3' stroke-linecap='round'/><path d='M35 42l9 1M61 42l-9 1' stroke='{$hair}' stroke-width='2.4' stroke-linecap='round'/>";
    $o .= match ($r(0, 5)) {
        0 => "<path d='M38 58q10 -6 20 0q-10 3 -20 0z' fill='{$hair}'/>",
        1 => "<path d='M32 50q3 18 16 18t16 -18q-3 8 -16 7t-16 -7z' fill='{$hair}'/>",
        2 => "<path d='M57 40l3 14' stroke='#7A2A22' stroke-width='1.6' opacity='.8'/>",
        3 => "<path d='M52 60l14 3' stroke='#EEE7D6' stroke-width='2.6'/><path d='M65 62.700l2.5 .5' stroke='#F0803C' stroke-width='3'/>",
        default => '',
    };
    return $o . "<path d='M43 60q5 2 10 0' stroke='#5A2A20' stroke-width='1.8' fill='none' stroke-linecap='round'/></svg>";
}

function art_face_img(int $userid, int $size = 48, string $class = 'face'): string
{
    return "<img class='{$class}' src='art.php?k=face&amp;id={$userid}&amp;v=1' width='{$size}' height='{$size}' alt='' loading='lazy' />";
}

/** The address of a skyline. With no $phase it is the city as it is now: this hour, in the weather it is having. */
function art_city_url(int $city, ?string $phase = null, ?string $weather = null): string
{
    $out = false;
    if ($phase === null && $weather === null && function_exists('weather_at')) {
        $weather = weather_at($city)['key'];
        $out = (happening_now()['key'] ?? '') === 'blackout';
    }
    // a storyline can leave something standing for good: "3:clock,5:bell" (engine/mods/Living.php)
    global $set;
    $mark = preg_match('/(?:^|,)' . $city . ':([a-z]+)/', (string)($set['engine_living_marks'] ?? ''), $m) ? '&amp;m=' . $m[1] : '';
    return 'art.php?k=city&amp;id=' . $city . '&amp;p=' . ($phase ?? art_hour()) . (isset(MCC_ART_WEATHER[$weather ?? '']) ? "&amp;w={$weather}" : '') . ($out ? '&amp;b=1' : '') . $mark . '&amp;v=2';
}

/** What a storyline left on the skyline, drawn in front of it: [shapes, lit parts]. Feet at 420, middle at 800. */
const MCC_ART_MARKS = [
    'bell' => ['M752 420V250h96V420h-14V266h-68V420zM744 250l56 -44l56 44zM784 276h32l8 44h-48z', 'M794 322h12v10h-12z'],
    'garden' => ['M640 420v-40h320v40zM676 380v-26a24 24 0 1 1 14 0v26zM760 380v-40a34 34 0 1 1 16 0v40zM850 380v-30a28 28 0 1 1 14 0v30zM918 380v-18a20 20 0 1 1 10 0v18z', 'M716 396h10v8h-10zM796 396h10v8h-10zM876 396h10v8h-10z'],
    'clock' => ['M762 420V190h76V420zM754 190l46 -52l46 52zM797 138v-28h6v28z', 'M800 206a26 26 0 1 0 .1 0zM797 214h5v20l14 8l-3 5l-16 -10z'],
    'ruin' => ['M650 420v-70l18 -14v24l22 -30v40l26 -8v20l30 -52v-60l20 -10v66l24 18v-30l18 22v-16l30 60h40l14 -26l22 12v54z', ''],
    'mast' => ['M764 420L796 130h8L836 420h-10l-26 -240l-26 240zM780 330h40v6h-40zM786 260h28v6h-28zM772 390h56v6h-56z', 'M800 118a7 7 0 1 0 .1 0zM762 130a40 40 0 0 1 14 -28l4 5a34 34 0 0 0 -12 23zM838 130a40 40 0 0 0 -14 -28l-4 5a34 34 0 0 1 12 23z'],
    'lights' => ['M600 420V300h6V420zM700 420V300h6V420zM800 420V300h6V420zM900 420V300h6V420zM1000 420V300h6V420z', 'M603 286a12 12 0 1 0 .1 0zM703 286a12 12 0 1 0 .1 0zM803 286a12 12 0 1 0 .1 0zM903 286a12 12 0 1 0 .1 0zM1003 286a12 12 0 1 0 .1 0z'],
    'bridge' => ['M440 372H1160v14H440zM610 420V210h16V420zM974 420V210h16V420zM440 368Q560 350 618 214Q700 360 800 362T982 214Q1040 350 1160 368v5Q1036 356 982 224Q900 368 800 368T618 224Q564 356 440 373z', 'M500 362h6v6h-6zM560 362h6v6h-6zM680 362h6v6h-6zM740 362h6v6h-6zM800 362h6v6h-6zM860 362h6v6h-6zM920 362h6v6h-6zM1040 362h6v6h-6zM1100 362h6v6h-6z'],
    'halfbridge' => ['M440 372H856l-12 6l18 3l-10 5H440zM610 420V210h16V420zM440 368Q560 350 618 214Q700 360 800 362v6Q700 366 618 224Q564 356 440 373zM780 372v-70h6v28h34v6h-34v36z', 'M783 294a6 6 0 1 0 .1 0z'],
];
