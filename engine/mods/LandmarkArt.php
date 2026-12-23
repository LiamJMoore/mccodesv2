<?php
declare(strict_types=1);

/**
 * LMCodes: the landmarks, drawn: one wide scene each, 1200 by 420, and the stamps. What matters in a scene stands between
 * 250 and 950 across, because that is what a phone sees of it.
 *
 * $at is how things stand, and each scene shows it: which figure is out of the clock, how far the hammer is from the egg,
 * whose name is on the sign. See landmark_scene_at() in LandmarkView.php for what is in it.
 */
function lma_r(float $x, float $y, float $w, float $h, string $f, string $more = ''): string
{
    return "<rect x='{$x}' y='{$y}' width='{$w}' height='{$h}' fill='{$f}' {$more}/>";
}

function lma_c(float $x, float $y, float $q, string $f, string $more = ''): string
{
    return "<circle cx='{$x}' cy='{$y}' r='{$q}' fill='{$f}' {$more}/>";
}

function lma_p(string $d, string $f = 'none', string $s = '', float $w = 0, string $more = ''): string
{
    return "<path d='{$d}' fill='{$f}'" . ($s !== '' ? " stroke='{$s}' stroke-width='{$w}'" : '') . " {$more}/>";
}

/** Somebody standing, $h high, feet at ($x, $y). $hat: 0 bare, 1 hat, 2 cap. */
function lma_man(float $x, float $y, float $h, string $f, int $hat = 1): string
{
    $k = round($h / 100, 3);
    return "<g transform='translate({$x} {$y}) scale({$k})' fill='{$f}'><path d='M-15 0L-17-46Q-20-74-8-79L-5-83A10 11 0 1 1 6-83L9-79Q21-74 18-46L15 0H3L1-34-2 0z'/>"
        . ($hat === 1 ? "<path d='M-17-92Q0-86 18-92L17-95H11L8-108Q0-104-8-108L-11-95H-16z'/>" : ($hat === 2 ? "<path d='M-11-93Q-10-106 2-105 12-104 12-95L20-92 10-91z'/>" : '')) . '</g>';
}

/** Scattered marks: snow, stars, rain. $make(x, y, roll) draws one. */
function lma_strew(int $seed, int $n, array $box, callable $make): string
{
    $r = art_random($seed);
    for ($o = '', $i = 0; $i < $n; $i++) {
        $o .= $make($r($box[0], $box[2]), $r($box[1], $box[3]), $r);
    }
    return $o;
}

function lma_stars(int $seed, int $n, int $to, string $f = '#D8D2BE'): string
{
    return lma_strew($seed, $n, [0, 6, 1200, $to], fn (int $x, int $y, Closure $r): string => lma_r($x, $y, $s = $r(1, 2), $s, $f, "opacity='." . $r(3, 8) . "'"));
}

function lma_snow(int $seed, int $n): string
{
    return "<g fill='#F2F4F5'>" . lma_strew($seed, $n, [0, 0, 1200, 410], fn (int $x, int $y, Closure $r): string => "<circle cx='{$x}' cy='{$y}' r='" . $r(8, 26) / 10 . "' opacity='." . $r(4, 9) . "'/>") . '</g>';
}

/** The whole picture of a landmark. $what is said to somebody who cannot see it. */
function landmark_scene(int $n, array $at, string $what): string
{
    $draw = 'landmark_scene_' . $n;
    return "<svg class='lm-scene' viewBox='0 0 1200 420' preserveAspectRatio='xMidYMid slice' role='img' aria-label='" . e($what) . "'>" . $draw($at) . '</svg>';
}

/** The milestone: a road out of any town, by night. $at: 'city', 'signs' => [[name, miles], ...]. */
function landmark_scene_0(array $at): string
{
    $o = lma_r(0, 0, 1200, 420, '#121A26') . lma_r(0, 150, 1200, 120, '#1D2836') . lma_stars(5, 60, 190) . lma_c(930, 82, 34, '#E7DFC6') . lma_c(918, 76, 30, '#121A26');
    $r = art_random(77);
    for ($x = 0; $x < 1200; $x += $w) {                        // the town behind, with a few up late
        $w = $r(26, 64);
        $h = $r(20, 78);
        $o .= lma_r($x, 256 - $h, $w + 1, $h + 20, '#0D131C') . ($r(0, 2) === 0 ? lma_r($x + 8, 266 - $h, 5, 7, '#E3B53A') : '') . ($r(0, 3) === 0 ? lma_r($x + 18, 278 - $h, 5, 7, '#B98A22') : '');
    }
    $o .= lma_p('M0 262Q300 238 620 256T1200 246V420H0z', '#1B211C') . lma_p('M0 316Q420 268 1200 300V420H0z', '#232A22') . lma_p('M470 420Q560 330 700 292 820 262 905 253L926 255Q840 276 760 316 690 356 720 420z', '#39372F');
    $o .= lma_p('M590 420Q622 352 716 306', 'none', '#6A665A', 3, "stroke-dasharray='16 13'");
    $o .= lma_strew(9, 90, [0, 300, 1200, 414], fn (int $x, int $y, Closure $r): string => $x > 440 && $x < 800 ? '' : lma_p("M{$x} {$y}l" . $r(-4, 0) . ' -' . $r(7, 16) . "M{$x} {$y}l" . $r(1, 5) . ' -' . $r(6, 14), 'none', '#364031', 2));
    $o .= "<g transform='translate(66)'>";
    $o .= lma_p('M262 408L268 214Q270 142 370 138 470 142 472 214L480 408z', '#8B877A') . lma_p('M262 408L268 214Q270 142 370 138 318 156 306 214L298 408z', '#A6A194') . lma_p('M250 408Q370 390 492 410L486 420H256z', '#1A2019') . lma_p('M446 176l10 24-7 18M300 350l14 16-5 22', 'none', '#6A675C', 2.5) . lma_p('M265 340q20-9 33 3 12 14 3 34l-38 14z', '#5C6F4A');
    $fit = fn (string $t, int $most, int $wide): string => strlen($t) > $most ? " textLength='{$wide}' lengthAdjust='spacingAndGlyphs'" : '';
    $y = 230;
    foreach (array_slice($at['signs'] ?? [], 0, 4) as [$name, $miles]) {
        $name = strtoupper(substr($name, 0, 20));
        $o .= "<text x='296' y='{$y}' class='cut'" . $fit($name, 10, 106) . '>' . e($name) . "</text><text x='448' y='{$y}' class='cut' text-anchor='end'>" . number_format($miles) . '</text>';
        $y += 28;
    }
    $name = strtoupper(substr($at['city'] ?? '', 0, 24));
    return $o . "<text x='370' y='196' class='cut big' text-anchor='middle'" . $fit($name, 10, 168) . '>' . e($name) . '</text></g>' . lma_man(630, 398, 118, '#0A0D10') . lma_r(648, 352, 26, 20, '#0A0D10');
}

/** The Lantern, from across the wet road, with the last train in. */
function landmark_scene_1(array $at): string
{
    $o = lma_r(0, 0, 1200, 420, '#0A0F18') . lma_r(0, 150, 1200, 170, '#101723') . lma_stars(3, 30, 90);
    $r = art_random(21);
    for ($x = 0; $x < 1200; $x += 58) {                                        // the backs of offices
        $h = $r(110, 236);
        $o .= lma_r($x, 330 - $h, 60, $h, ['#121A27', '#0F1621'][$r(0, 1)]);
        for ($i = 0; $i < 5; $i++) {
            $o .= $r(0, 4) === 0 ? lma_r($x + 8 + $r(0, 3) * 12, 344 - $h + $i * 26, 7, 11, '#C99A3A', "opacity='.75'") : '';
        }
    }
    // the station: an arch, its clock with no hands, the lamp on the back of the last train
    $o .= lma_p('M0 330V150Q130 40 260 150V330z', '#1B2431') . lma_p('M22 330V168Q130 74 238 168V330z', '#06090E') . lma_p('M130 112V330M76 134V330M184 134V330', 'none', '#1B2431', 5) . lma_c(130, 104, 23, '#D9CFB4') . lma_c(130, 104, 18, '#EDE5CE') . lma_r(70, 236, 122, 94, '#27323F') . lma_r(82, 250, 30, 32, '#E8B84F') . lma_r(150, 250, 30, 32, '#8D7234') . lma_c(131, 308, 8, '#E2412F') . lma_c(131, 308, 16, '#E2412F', "opacity='.25'");
    // the bar
    $o .= lma_r(404, 62, 470, 270, '#3B1E1C') . lma_strew(4, 60, [404, 66, 850, 150], fn (int $x, int $y): string => lma_r($x, $y - $y % 9, 19, 7, '#4A2724')) . lma_r(394, 54, 490, 14, '#57302B');
    foreach ([440, 548, 700, 806] as $i => $x) {
        $o .= lma_r($x, 82, 44, 62, '#170D0E') . ($i === 1 ? lma_r($x + 3, 85, 38, 56, '#D9973A') . lma_p('M' . ($x + 3) . ' 85h14l-5 56h-9zM' . ($x + 41) . ' 85h-14l5 56h9z', '#8C3B2A') : lma_p('M' . ($x + 22) . ' 82v62M' . $x . ' 112h44', 'none', '#3B1E1C', 4)) . lma_r($x - 5, 144, 54, 6, '#6B3D34');
    }
    $o .= lma_r(404, 160, 470, 32, '#123029') . lma_r(404, 190, 470, 4, '#C9973C') . "<text x='560' y='184' class='sign' text-anchor='middle' fill='#E9C46A'>THE LANTERN</text>";
    $o .= lma_r(404, 194, 470, 138, '#0F2822') . lma_r(424, 206, 262, 98, '#F0AE45') . lma_r(424, 206, 262, 26, '#F8CF7D') . lma_r(716, 206, 60, 126, '#17382F') . lma_r(724, 214, 44, 56, '#E3A03C') . lma_c(768, 280, 3, '#E9C46A') . lma_r(794, 206, 62, 98, '#DE9A38');
    foreach (range(0, 15) as $i) {                                             // bottles on the back shelf
        $o .= lma_r(432 + $i * 16, 222 - $i % 3 * 3, 6, 18 + $i % 3 * 3, ['#7A3B22', '#3E5B34', '#A8642A', '#5A2A2A'][$i % 4]);
    }
    $o .= lma_r(424, 240, 262, 4, '#9C5E24') . lma_r(424, 284, 262, 20, '#6F3C1C') . lma_man(470, 304, 78, '#2A120C') . lma_man(498, 304, 74, '#2A120C', 2) . lma_man(600, 304, 80, '#2A120C', 0) . lma_man(652, 300, 82, '#3A1A10', 1) . lma_man(822, 304, 78, '#2A120C', 0);
    $o .= lma_p('M508 194v110M594 194v110M424 232h262', 'none', '#0F2822', 5) . lma_r(414, 304, 452, 28, '#0B1E1A');
    // the lamp it is named for
    $o .= lma_p('M876 120h54', 'none', '#15110E', 6) . lma_p('M918 122v14', 'none', '#15110E', 4) . lma_c(918, 166, 70, '#F3BE56', "opacity='.12'") . lma_c(918, 166, 42, '#F3BE56', "opacity='.2'") . lma_p('M900 138h36l8 48h-52z', '#FBD98C') . lma_p('M900 138h36l8 48h-52zM918 138v48M896 162h44', 'none', '#1A1410', 4) . lma_p('M896 138l22-12 22 12zM898 186h40l-6 8h-28z', '#1A1410');
    // wet road
    $o .= lma_r(0, 330, 1200, 12, '#2A3038') . lma_r(0, 342, 1200, 78, '#0C1119');
    foreach ([[424, 262, '#F0AE45'], [724, 44, '#E3A03C'], [794, 62, '#DE9A38'], [898, 40, '#FBD98C'], [118, 26, '#E2412F'], [82, 30, '#C98F35']] as $k => [$x, $w, $f]) {
        for ($i = 0; $i < 9; $i++) {
            $o .= lma_r($x + $r(0, 14) + $i * 2, 346 + $i * 8, max(8, $w - $r(0, 20) - $i * 5), 3, $f, "opacity='." . (62 - $i * 6) . "'");
        }
    }
    return $o . lma_man(1010, 396, 128, '#05070B') . lma_p('M940 292q70-62 140 0z', '#05070B') . lma_strew(8, 90, [0, 0, 1200, 380], fn (int $x, int $y): string => "<path d='M{$x} {$y}l-5 22' stroke='#9FB4C9' opacity='.28'/>");
}

/** Under the pier: stalls and boats, or, by day, mud and piles. $at: 'open'. */
function landmark_scene_2(array $at): string
{
    $open = !empty($at['open']);
    $o = lma_r(0, 0, 1200, 420, $open ? '#081318' : '#5F7376') . lma_r(0, 120, 1200, 170, $open ? '#0E2128' : '#8D9A92');
    $o .= $open ? lma_c(600, 178, 26, '#D9D2B8') . lma_r(0, 236, 1200, 54, '#12303A') . lma_p('M560 240h80M572 250h56M584 262h34', 'none', '#D9D2B8', 3, "opacity='.7'") : lma_r(0, 236, 1200, 54, '#74857F') . lma_p('M430 232l8-22h70l12 22zM468 210v-34h4v34', '#3B4A4C');
    $dark = $open ? '#05090B' : '#27312F';
    $mid = $open ? '#0A1518' : '#3C4844';
    foreach ([60, 210, 372, 532, 676, 836, 998, 1140] as $i => $x) {           // two rows of piles, and the crossed beams
        $o .= lma_r($x, 60, 18, 250, $mid) . lma_p("M{$x} 96l150 120M" . ($x + 160) . " 96l-150 120", 'none', $mid, 7);
    }
    $o .= lma_r(0, 0, 1200, 64, $dark);
    for ($x = 0; $x < 1200; $x += 44) {
        $o .= lma_r($x, 64, 20, 12, $dark) . ($open ? '' : lma_r($x + 26, 0, 4, 64, '#93A29B'));
    }
    if (!$open) {                                                              // nothing. Gulls, and the tide going out
        $o .= lma_p('M0 300Q400 276 1200 306V420H0z', '#4C4A3E') . lma_p('M120 352q120-20 260-4M560 334q160-14 300 6M700 384q140-20 330-6', 'none', '#71705F', 6) . lma_p('M500 372l60-8 14 10-20 12h-44z', '#38362C');
        foreach ([[430, 320], [664, 344], [712, 340], [880, 366]] as [$x, $y]) {
            $o .= "<g transform='translate({$x} {$y})'><path d='M0 0q10-12 26-6l10-4-8 9q-12 8-24 6z' fill='#E6E4DA'/><path d='M12 7v9M17 7v9' stroke='#C98B35' stroke-width='2'/><circle cx='4' cy='-4' r='5' fill='#E6E4DA'/><path d='M0-4l-7 2 7 2z' fill='#D9973A'/></g>";
        }
    } else {
        $o .= lma_p('M0 300Q500 284 1200 300V420H0z', '#1D1A17') . lma_r(0, 290, 1200, 10, '#1B4450');
        $stalls = [[262, '#8E2F2B', '#D7CBB0'], [470, '#1F6257', '#D9C893'], [690, '#6A3F74', '#D8B7A2'], [902, '#A3702A', '#33302A']];
        foreach ($stalls as $i => [$x, $a, $b]) {
            $o .= lma_p('M' . ($x - 14) . ' 340L' . ($x + 14) . ' 176H' . ($x + 146) . 'L' . ($x + 174) . ' 340z', '#F2B24A', '', 0, "opacity='.16'");
            $o .= lma_r($x, 214, 160, 100, '#2C2119') . lma_c($x + 80, 206, 40, '#F5C15D', "opacity='.28'");
            for ($k = 0; $k < 8; $k++) {
                $o .= lma_p('M' . ($x - 10 + $k * 22.5) . ' 176h22.500v30a11.250 9 0 0 1-22.500 0z', $k % 2 ? $b : $a);
            }
            $o .= lma_p('M' . ($x - 4) . ' 176V346M' . ($x + 164) . ' 176V346', 'none', '#0E0B09', 6) . lma_c($x + 80, 222, 7, '#FFE7A8') . lma_r($x - 6, 296, 172, 40, '#4B3523') . lma_r($x - 6, 296, 172, 6, '#7A5836');
            $o .= [
                lma_r($x + 14, 276, 30, 20, '#C9A25A') . lma_r($x + 52, 268, 12, 28, '#3E6E53') . lma_r($x + 68, 272, 12, 24, '#7A3B22') . lma_p('M' . ($x + 100) . ' 296l10-34 10 34z', '#B9BEC4') . lma_c($x + 138, 286, 10, '#D9A441'),
                lma_p('M' . ($x + 20) . ' 270v26h40v-26zM' . ($x + 30) . ' 262h20v8h-20z', '#6F2F2A') . lma_r($x + 78, 282, 60, 6, '#B9BEC4') . lma_r($x + 84, 288, 12, 8, '#3B2A1E'),
                lma_c($x + 40, 282, 14, '#C24C33') . lma_p('M' . ($x + 26) . ' 270q14-26 28 0', 'none', '#E9A03A', 5) . lma_r($x + 74, 264, 26, 32, '#D7CBB0') . lma_r($x + 108, 276, 34, 20, '#5E7F86'),
                lma_p('M' . ($x + 20) . ' 274h60l-8 22h-44z', '#26221F') . lma_p('M' . ($x + 32) . ' 268q6-14 0-26M' . ($x + 48) . ' 268q6-14 0-26M' . ($x + 64) . ' 268q6-14 0-26', 'none', '#D9D2C2', 3, "opacity='.6'") . lma_c($x + 116, 288, 8, '#D9D2C2') . lma_c($x + 138, 288, 8, '#D9D2C2'),
            ][$i];
            $o .= lma_man($x + [116, 84, 128, 104][$i], 300, 80, '#0F0B0A', $i % 3);
            $o .= lma_man($x + [30, 130, 20, 60][$i], 392 + $i % 2 * 10, 122, '#050505', 1 + $i % 2);
        }
        $o .= lma_p('M0 118Q130 160 262 176 480 128 690 172 860 140 1070 176 1140 150 1200 126', 'none', '#0E0B09', 3);
        foreach ([[60, 138], [140, 158], [360, 158], [430, 150], [560, 150], [640, 162], [790, 160], [850, 156], [980, 160], [1130, 154]] as [$x, $y]) {
            $o .= lma_c($x, $y + 7, 11, '#F5C15D', "opacity='.3'") . lma_c($x, $y + 6, 4, '#FFE7A8');
        }
        $o .= lma_p('M30 330q90 26 176 0l-14 34H52z', '#0B0D0E') . lma_p('M150 330V252', 'none', '#0B0D0E', 5) . lma_c(150, 250, 6, '#7ED0C0');
    }
    foreach ([0, 158, 642, 1082, 1182] as $x) {                                // near piles, with weed on them
        $o .= lma_r($x, 40, 34, 380, $dark) . lma_p('M' . $x . ' 300h34v24l-8 14-6-12-8 20-6-22-6 8z', $open ? '#16261C' : '#3F5638');
    }
    return $o;
}

/** The clock and its four figures. $at: 'out' => which is out, 'time' => [hour, minute]. */
function landmark_scene_3(array $at): string
{
    $out = (int)($at['out'] ?? 0);
    [$hour, $min] = $at['time'] ?? [3, 10];
    $o = lma_r(0, 0, 1200, 420, '#1A1830') . lma_r(0, 120, 1200, 120, '#2B2442') . lma_r(0, 220, 1200, 80, '#4A3350') . lma_stars(12, 50, 200) . lma_c(214, 84, 40, '#EADFC0') . lma_c(226, 78, 8, '#D8CBA5') . lma_c(202, 98, 5, '#D8CBA5');
    foreach ([[0, 250, 120], [96, 204, 104], [180, 262, 96], [252, 226, 110], [842, 214, 104], [930, 258, 98], [1004, 196, 112], [1096, 240, 110]] as $i => [$x, $y, $w]) {   // roofs that lean on each other
        $l = $i % 2 ? 8 : -7;
        $o .= lma_p('M' . ($x + $l) . " {$y}l" . ($w / 2) . ' -' . (54 + $i % 3 * 14) . ' ' . ($w / 2) . ' ' . (54 + $i % 3 * 14) . "L" . ($x + $w) . " 420H{$x}z", ['#15121F', '#1C1727'][$i % 2]) . lma_r($x + $w * .3, $y + 30, 13, 20, $i % 3 === 1 ? '#0D0B15' : '#E5AE48') . lma_r($x + $w * .62, $y + 34, 13, 20, $i % 4 === 0 ? '#E5AE48' : '#0D0B15') . lma_r($x + $w * .74, $y - 66, 12, 40, '#15121F');
    }
    // the tower
    $o .= lma_r(420, 40, 360, 380, '#5D5468') . lma_r(420, 40, 40, 380, '#4B4357') . lma_r(740, 40, 40, 380, '#4B4357') . lma_p('M404 44L440-20H760L796 44z', '#332C40') . lma_r(404, 40, 392, 12, '#7B7086');
    $o .= lma_strew(31, 46, [462, 58, 720, 250], fn (int $x, int $y, Closure $r): string => lma_r($x - $x % 26, $y - $y % 14, 24, 12, '#665C72', "opacity='.6'"));
    $o .= lma_c(600, 148, 92, '#2B2536') . lma_c(600, 148, 84, '#D3A544') . lma_c(600, 148, 76, '#EFE6CD') . lma_c(600, 148, 50, 'none', "stroke='#B98A22' stroke-width='2'");
    for ($i = 0; $i < 12; $i++) {
        $a = $i * M_PI / 6;
        $o .= lma_p('M' . round(600 + 60 * sin($a), 1) . ' ' . round(148 - 60 * cos($a), 1) . 'L' . round(600 + 71 * sin($a), 1) . ' ' . round(148 - 71 * cos($a), 1), 'none', '#2B2130', $i % 3 ? 4 : 8);
    }
    foreach ([[($hour % 12 + $min / 60) * M_PI / 6, 40, 9], [$min * M_PI / 30, 62, 5]] as [$a, $len, $w]) {
        $o .= lma_p('M600 148L' . round(600 + $len * sin($a), 1) . ' ' . round(148 - $len * cos($a), 1), 'none', '#1C1522', $w, "stroke-linecap='round'");
    }
    $o .= lma_c(600, 148, 7, '#8E2F2B');
    // the gallery: four doors, and one of them open
    $o .= lma_r(430, 252, 340, 104, '#241E2E') . lma_r(420, 246, 360, 10, '#7B7086') . lma_r(420, 352, 360, 16, '#8A7D93') . lma_r(420, 366, 360, 6, '#3A3346');
    for ($i = 0; $i < 4; $i++) {
        $x = 444 + $i * 81;
        $is = $i === $out;
        $o .= lma_p("M{$x} 352V286q34-34 68 0V352z", $is ? '#F2B950' : '#3B3148') . ($is ? '' : lma_p('M' . ($x + 34) . ' 272V352', 'none', '#241E2E', 3) . lma_c($x + 28, 316, 2.500, '#B98A22') . lma_c($x + 40, 316, 2.500, '#B98A22'));
    }
    $x = 478 + $out * 81;
    $body = "<path d='M-17 0Q-20-44-10-50L10-50Q20-44 17 0z' fill='#5E3A17'/><circle cy='-60' r='10' fill='#7A4E20'/><path d='M-17 0Q-20-44-10-50L-2-50Q-8-30-7 0z' fill='#7A4E20'/>";
    $kit = [
        "<path d='M14-34l16-14' stroke='#5E3A17' stroke-width='6'/><path d='M22-46q8-9 16 0 4 16-8 17t-8-17z' fill='#8E2F2B'/><path d='M-14-66h28l-5-9h-18z' fill='#5A2C55'/>",
        "<path d='M14-34l12-6' stroke='#5E3A17' stroke-width='6'/><path d='M26-34V-88M19-48h14' stroke='#E9EDF0' stroke-width='4'/><path d='M-11-62q11-20 22 0z' fill='#7E8C96'/><path d='M0-72q14-10 18 2' stroke='#C9382F' stroke-width='4' fill='none'/>",
        "<path d='M-14-34l-14-8M14-34l12 12' stroke='#5E3A17' stroke-width='6'/><path d='M22-22q8-9 14 0 4 14-7 15t-7-15z' fill='#8E2F2B'/><path d='M-11-63h22v6h-22z' fill='#1C1522'/><path d='M-14-68q14-14 28 0z' fill='#2B2536'/>",
        "<path d='M14-34l14 14' stroke='#5E3A17' stroke-width='6'/><path d='M18-6h40v8h-40z' fill='#7B7086'/><path d='M22-6q4-9 14-7l18 1v6z' fill='#E9E5D8'/><path d='M-10-68h20v-14h-20z' fill='#1C1522'/><path d='M-15-68h30' stroke='#1C1522' stroke-width='4'/>",
    ][$out];
    $o .= lma_c($x, 330, 60, '#F2B950', "opacity='.16'") . "<g transform='translate({$x} 360) scale(1.25)'>{$body}{$kit}</g>";
    $o .= lma_r(0, 398, 1200, 22, '#120F1A');
    foreach ([330, 366, 500, 556, 690, 850, 884] as $i => $m) {                // people who came to look
        $o .= lma_man($m, 418, 70 + $i % 3 * 8, '#0A0811', $i % 3);
    }
    return $o;
}

/** The forge. $at: 'up' => how far the hammer has to go, 0 to 100, 'egg' => false when it is broken, 'live' => a try under way. */
function landmark_scene_4(array $at): string
{
    $up = max(0, min(100, (int)($at['up'] ?? 100)));
    $o = lma_r(0, 0, 1200, 420, '#17100E') . lma_r(0, 0, 1200, 300, '#20140F');
    foreach (range(0, 5) as $i) {                                              // a roof of girders, and dirty glass
        $x = 40 + $i * 210;
        $o .= lma_p("M{$x} 26h150v84h-150z", '#3A2A22') . lma_p('M' . ($x + 50) . ' 26v84M' . ($x + 100) . " 26v84M{$x} 68h150", 'none', '#17100E', 4);
    }
    $o .= lma_p('M0 128L200 10 400 128 600 10 800 128 1000 10 1200 128M0 128H1200', 'none', '#0D0908', 12);
    foreach ([[96, 1], [964, 0]] as [$x, $k]) {                                // furnaces
        $o .= lma_c($x + 70, 300, 190, '#E8622A', "opacity='.09'") . lma_c($x + 70, 300, 120, '#F08A34', "opacity='.13'") . lma_p('M' . ($x - 26) . " 372V196q96-70 192 0V372z", '#3C2620') . lma_p("M{$x} 372V262q70-60 140 0V372z", '#F3A13B') . lma_p('M' . ($x + 22) . ' 372V286q48-40 96 0V372z', '#FFD98A') . lma_p('M' . ($x - 26) . ' 230h192', 'none', '#22140F', 6);
    }
    // the frame, two iron legs meeting over the anvil
    $o .= lma_p('M396 392Q440 250 470 96H730Q760 250 804 392H716Q690 270 676 160H524Q510 270 484 392z', '#2E3338') . lma_p('M396 392Q440 250 470 96H500Q474 260 438 392z', '#4A5259') . lma_r(456, 72, 288, 40, '#3C444A') . lma_r(456, 72, 288, 8, '#5F6A72') . lma_r(548, 0, 104, 76, '#2E3338') . lma_r(548, 0, 18, 76, '#4A5259');
    foreach ([484, 520, 680, 716] as $x) {
        $o .= lma_c($x, 94, 6, '#7D8A92');
    }
    $egg = 318;                                                                // the top of the egg
    $tup = $egg - 1 - $up * 1.12;                                              // the hammer's face
    $o .= lma_r(588, 70, 24, max(4, $tup - 160), '#AEB8BE') . lma_r(588, 70, 7, max(4, $tup - 160), '#DDE3E6');
    $o .= lma_r(530, $tup - 98, 140, 72, '#56616A') . lma_r(530, $tup - 98, 140, 10, '#7F8C95') . lma_r(530, $tup - 98, 16, 72, '#6B7780') . lma_p('M548 ' . ($tup - 26) . 'h104l-8 26h-88z', '#8996A0') . lma_p('M556 ' . ($tup - 4) . 'h88v4h-88z', '#F0A24A') . "<text x='606' y='" . ($tup - 48) . "' class='cut big' text-anchor='middle' fill='#2A3137'>40 T</text>";
    $o .= lma_p('M520 346h160l-16 20v26h30v14H506v-14h30v-26z', '#3A4147') . lma_r(520, 340, 160, 12, '#77838B');
    $o .= ($at['egg'] ?? true) ? lma_p('M600 318c9 0 14 11 14 17a14 9 0 0 1-28 0c0-6 5-17 14-17z', '#F4EBD6') . lma_p('M594 324q-4 5-3 10', 'none', '#fff', 2) : lma_p('M562 341q12-9 34-6 26-6 46 6z', '#F2B53A') . lma_p('M570 338l8-8 7 9M622 338l9-9 5 10', 'none', '#F4EBD6', 4);
    if ($up > 0 && $up < 100) {                                                // what is left of the drop
        $o .= lma_p('M700 ' . $tup . 'h18M700 318h18M709 ' . $tup . 'V318', 'none', '#F2C14E', 2.5) . "<text x='726' y='" . (round(($tup + 318) / 2) + 8) . "' class='num' fill='#F2C14E'>{$up}</text>";
    }
    $o .= lma_p('M744 80Q800 90 806 150V268', 'none', '#8A7A64', 5, "stroke-dasharray='9 5'") . lma_p('M798 268h16v14h-16z', '#8A7A64');
    $o .= lma_r(0, 392, 1200, 28, '#100B09') . lma_man(822, 398, 128, '#0A0706', 2) . lma_p('M812 312l-6-36', 'none', '#0A0706', 11, "stroke-linecap='round'");
    foreach ([[300, 112, 2], [338, 118, 0], [364, 106, 2], [884, 116, 1], [918, 108, 2]] as [$x, $h, $hat]) {
        $o .= lma_man($x, 404, $h, '#0A0706', $hat);
    }
    return $o . lma_strew(5, 34, [80, 180, 1130, 380], fn (int $x, int $y, Closure $r): string => $x > 280 && $x < 900 ? '' : lma_c($x, $y, $r(10, 22) / 10, '#FFC25A'));
}

/** An orchid, drawn at 0,0, its stem going down. $stage: 0 a bud, 1 open. */
function landmark_orchid_svg(array $c, int $stage = 1): string
{
    [, $petal, $deep, $throat] = $c;
    if ($stage === 0) {
        return "<path d='M0 60Q4 24 0 4' stroke='#5C7F48' stroke-width='4' fill='none'/><path d='M0 6q-13-12 0-32 13 20 0 32z' fill='{$deep}'/><path d='M0 6q-9-6-7-16 7 4 7 16zM0 6q9-6 7-16-7 4-7 16z' fill='#5C7F48'/>";
    }
    return "<path d='M0 66Q6 30 0 6' stroke='#5C7F48' stroke-width='4' fill='none'/><g stroke='{$deep}' stroke-width='1.500'><path d='M0 2Q-11-20 0-40 11-20 0 2z' fill='{$petal}'/><path d='M-2 2Q-30 6-34 28-10 26 0 6zM2 2Q30 6 34 28 10 26 0 6z' fill='{$petal}'/><path d='M0 0Q-18-30-42-14-40 8 0 4zM0 0Q18-30 42-14 40 8 0 4z' fill='{$petal}'/></g>"
        . "<path d='M-30-10Q-14-10-4 0M30-10Q14-10 4 0M0-30V-6' stroke='{$deep}' stroke-width='2' fill='none'/><path d='M-9 0Q-16 22 0 28 16 22 9 0 0-8-9 0z' fill='{$deep}'/><path d='M-5 2Q-7 16 0 20 7 16 5 2z' fill='{$throat}'/><circle r='4' cy='-1' fill='{$throat}'/>";
}

/** The glasshouse on the hill, lit from inside. $at: 'orchid' => its row or null, 'stage' => 0 or 1, 'shelf' => rows for the bench. */
function landmark_scene_5(array $at): string
{
    $o = lma_r(0, 0, 1200, 420, '#0C1420') . lma_r(0, 150, 1200, 130, '#14202B') . lma_stars(17, 60, 200) . lma_c(1010, 74, 30, '#E9E3CF');
    $o .= lma_p('M0 250Q200 206 420 236T860 226 1200 210V420H0z', '#12201A') . lma_p('M940 212h120v-52l-60-26-60 26z', '#0A1210') . lma_r(958, 176, 12, 16, '#D9A441') . lma_r(992, 176, 12, 16, '#D9A441') . lma_r(1026, 176, 12, 16, '#2A2A20');
    foreach ([40, 104, 168, 1090, 1150] as $x) {
        $o .= lma_p("M{$x} 286q-20-30 0-76 20 46 0 76zM{$x} 296v-20", '#0A1511', '#0A1511', 5);
    }
    $o .= lma_p('M0 300Q560 262 1200 292V420H0z', '#1B3022') . lma_p('M0 330h1200M0 366h1200', 'none', '#21392A', 14, "opacity='.7'");
    // the house: a long nave of glass and a dome
    $o .= lma_c(600, 236, 330, '#BFE3A0', "opacity='.05'") . lma_c(600, 240, 250, '#D7EBA8', "opacity='.07'");
    $o .= lma_p('M250 372V214Q250 168 330 160H870Q950 168 950 214V372z', '#8FBF8C') . lma_p('M250 372V214Q250 168 330 160H870Q950 168 950 214V372z', '#DDE9A6', '', 0, "opacity='.35'") . lma_p('M430 162Q440 52 600 36 760 52 770 162z', '#A9CF97') . lma_p('M588 36h24l-4-18h-16z', '#E9EFE0');
    // what grows in it
    foreach ([[300, 90, '#3F7A4C'], [372, 120, '#2F6440'], [470, 170, '#397048'], [735, 176, '#2F6440'], [836, 118, '#3F7A4C'], [902, 92, '#2F6440']] as $i => [$x, $h, $f]) {
        $o .= lma_p("M{$x} 372Q" . ($x + 6) . ' ' . (372 - $h / 2) . " {$x} " . (372 - $h), 'none', '#4A5B34', 7);
        foreach ([-66, -40, -16, 14, 40, 64] as $a) {
            $o .= "<path d='M0 0Q22-22 " . (46 + $i % 3 * 8) . " 6 24-6 0 0z' fill='{$f}' transform='translate({$x} " . (374 - $h) . ") rotate({$a}) scale(" . ($a < 0 ? -1 : 1) . " 1)'/>";
        }
    }
    // the iron over it
    $bars = 'M250 214Q250 168 330 160H870Q950 168 950 214M250 268H950';
    for ($x = 250; $x <= 950; $x += 50) {
        $top = $x > 430 && $x < 770 ? 160 : ($x <= 300 ? 214 - ($x - 250) * .9 : ($x >= 900 ? 214 - (950 - $x) * .9 : 160));
        $bars .= "M{$x} 372V{$top}";
    }
    $o .= lma_p($bars . 'M430 162Q440 52 600 36 760 52 770 162zM600 36V162M600 36Q520 70 512 162M600 36Q680 70 688 162M440 108H760', 'none', '#EEF3E4', 4);
    // the bench in front of the door, and what stands on it
    $o .= lma_p('M536 372V216Q600 172 664 216V372z', '#F3F2C2') . lma_p('M536 372V216Q600 172 664 216V372', 'none', '#EEF3E4', 7) . lma_c(600, 276, 74, '#FFFBE0', "opacity='.5'") . lma_r(470, 372, 260, 12, '#6B4A2C') . lma_r(484, 384, 12, 30, '#4B321E') . lma_r(704, 384, 12, 30, '#4B321E');
    $pot = fn (float $x, float $k): string => "<g transform='translate({$x} 372) scale({$k})'><path d='M-20-34h40l-5 34h-30z' fill='#B5583C'/><path d='M-24-42h48v10h-48z' fill='#CB6C4C'/><path d='M-17-42q17-7 34 0z' fill='#3A281C'/></g>";
    $o .= $pot(600, 1.15);
    if (($at['orchid'] ?? null) !== null) {
        $o .= "<g transform='translate(600 252) scale(1.35)'>" . landmark_orchid_svg($at['orchid'], (int)($at['stage'] ?? 0)) . '</g>' . lma_p('M600 326Q566 300 552 318 570 338 600 330 634 338 650 316 632 300 600 326z', '#4F7E46');
    }
    foreach (array_slice($at['shelf'] ?? [], 0, 4) as $i => $c) {
        $x = [506, 548, 654, 696][$i];
        $o .= $pot($x, .62) . "<g transform='translate({$x} 316) scale(.55)'>" . landmark_orchid_svg($c) . '</g>';
    }
    // the gardener, who has a hat and a can
    return $o . lma_man(796, 404, 138, '#0B130E', 0) . lma_p('M762 284q34-16 70 2-8-22-20-24-20-14-34 2-12 6-16 20z', '#0B130E') . lma_p('M812 340l32 6M838 332h30v34h-30zM868 340l22-16M838 336q-16 10 0 24', '#0B130E', '#0B130E', 5) . lma_p('M890 324q10 8 14 24M894 322q14 6 20 20', 'none', '#9FC3D1', 2, "stroke-dasharray='3 5'");
}

/** The strip, and the sign over it. $at: 'name', 'line' (both plain text). */
function landmark_scene_6(array $at): string
{
    $o = lma_r(0, 0, 1200, 420, '#140D22') . lma_r(0, 160, 1200, 160, '#2A1536') . lma_p('M180 330L40-10H150zM1020 330L1090-10H1190z', '#C9B7F0', '', 0, "opacity='.10'") . lma_p('M930 330L820-10H900z', '#F3D08A', '', 0, "opacity='.08'") . lma_stars(23, 24, 120);
    $r = art_random(63);
    for ($x = -10; $x < 1200; $x += $w) {
        $w = $r(60, 104);
        $h = $r(90, 210);
        $o .= lma_r($x, 330 - $h, $w - 3, $h, ['#1B1029', '#211331', '#180E24'][$r(0, 2)]);
        for ($i = 0; $i < $h / 22 - 1; $i++) {
            for ($k = 10; $k < $w - 14; $k += 17) {
                $o .= $r(0, 2) === 0 ? lma_r($x + $k, 344 - $h + $i * 22, 8, 11, ['#F2C14E', '#E98A3C', '#D7C7F2'][$r(0, 2)], "opacity='.8'") : '';
            }
        }
    }
    // the hotel it stands on, and its iron
    $o .= lma_r(300, 256, 600, 164, '#2B1738') . lma_r(290, 246, 620, 14, '#4C2C5E');
    for ($x = 330; $x < 880; $x += 47) {
        $o .= lma_p("M{$x} 306v-22q14-14 28 0v22z", ($x * 7) % 5 < 3 ? '#F2C14E' : '#160C20') . lma_r($x - 3, 306, 34, 4, '#4C2C5E');
    }
    $o .= lma_p('M330 250V60M450 250V60M600 250V60M750 250V60M870 250V60M330 250L450 160 330 70M870 250L750 160 870 70M450 250L600 160 750 250', 'none', '#0D0716', 7);
    $o .= lma_r(296, 34, 608, 172, '#0D0716') . lma_r(306, 44, 588, 152, '#1D0F2B');
    for ($i = 0; $i < 41; $i++) {
        $f = $i % 2 ? '#FF6B8A' : '#FFD98A';
        $o .= lma_c(300 + $i * 15, 39, 4, $f) . lma_c(300 + $i * 15, 201, 4, $f);
    }
    for ($i = 1; $i < 11; $i++) {
        $f = $i % 2 ? '#FF6B8A' : '#FFD98A';
        $o .= lma_c(301, 39 + $i * 16, 4, $f) . lma_c(899, 39 + $i * 16, 4, $f);
    }
    $name = strtoupper((string)($at['name'] ?? ''));
    if ($name !== '') {
        $long = strlen($name);
        $size = max(30, min(92, (int)(980 / max(9, $long))));
        $fit = $long * $size * .55 > 540 ? " textLength='540' lengthAdjust='spacingAndGlyphs'" : '';
        $y = 118 + $size * .22;
        foreach ([["stroke='#FF5C7E' stroke-width='11' opacity='.25'", 'none'], ["stroke='#8E1F45' stroke-width='5'", '#FFF1C9'], ["stroke='#FFB02E' stroke-width='3' stroke-dasharray='.1 7' stroke-linecap='round'", 'none']] as [$s, $f]) {
            $o .= "<text x='600' y='{$y}' class='lit' text-anchor='middle' font-size='{$size}' fill='{$f}' {$s}{$fit}>" . e($name) . '</text>';
        }
        $o .= "<text x='600' y='182' class='lit' text-anchor='middle' font-size='27' fill='#7FE3E0'>" . e((string)($at['line'] ?? '')) . '</text>';
    } else {
        $o .= "<text x='600' y='134' class='lit' text-anchor='middle' font-size='56' fill='#38214A' stroke='#7A5296' stroke-width='1.5'>THIS SPACE</text><text x='600' y='176' class='lit' text-anchor='middle' font-size='25' fill='#8E6BA8'>is not saying anything</text>";
    }
    // the street under it
    $o .= lma_r(0, 372, 1200, 48, '#0E0817') . lma_p('M0 372h1200', 'none', '#4C2C5E', 5);
    foreach ([[60, '#C9382F'], [220, '#E3B53A'], [900, '#3E8F8A'], [1050, '#C9382F']] as [$x, $f]) {
        $o .= lma_p("M{$x} 330q52-22 104 0v12H{$x}z", $f) . lma_r($x + 8, 342, 88, 30, '#F2C14E', "opacity='.85'") . lma_p('M' . ($x + 36) . ' 342v30M' . ($x + 68) . ' 342v30', 'none', '#2B1738', 4);
    }
    foreach ([396, 430, 520, 640, 664, 790, 850] as $i => $x) {
        $o .= lma_man($x, 398 + $i % 2 * 8, 62 + $i % 3 * 6, '#050309', $i % 3);
    }
    return $o . lma_strew(6, 40, [300, 384, 900, 418], fn (int $x, int $y, Closure $r): string => lma_r($x, $y, $r(10, 34), 2, ['#FF6B8A', '#FFD98A'][$r(0, 1)], "opacity='.4'"));
}

/** The rocks, the light and the line. $at: 'pots' => null, 'down' or 'ready', 'fog' => bool. */
function landmark_scene_7(array $at): string
{
    $fog = !empty($at['fog']);
    $o = lma_r(0, 0, 1200, 420, '#16232C') . lma_r(0, 90, 1200, 130, '#22343E') . lma_r(0, 168, 1200, 50, '#3A4E57') . ($fog ? '' : lma_stars(41, 26, 110));
    // the light, and what it shows
    $o .= lma_p('M918 74L-40-20V104z', '#F6E3A4', '', 0, "opacity='.2'") . lma_p('M918 74L-40 16V70z', '#F6E3A4', '', 0, "opacity='.2'") . lma_p('M944 74L1240 40V128z', '#F6E3A4', '', 0, "opacity='.16'");
    $o .= lma_r(0, 214, 1200, 206, '#14303B') . lma_p('M0 214h1200', 'none', '#5D7C86', 3);
    // the Constance, or as much of her as shows
    $o .= lma_p('M196 214l22-40 96 8 26 32z', '#0B171D') . lma_p('M250 178l14-84M264 94l34 60M252 150l-22 22', 'none', '#0B171D', 6);
    // the headland
    $o .= lma_p('M720 420L744 300 800 262 822 214 870 196 900 178H982L1030 196 1090 200 1200 158V420z', '#0C1418') . lma_p('M822 214l48-18 30-18h40l-34 30-20 52-52 24-12 64-46 40-56 32 24-120 56-38z', '#22313A') . lma_p('M870 196l24 34M800 262l40 20M900 260l26 40', 'none', '#0C1418', 4);
    $o .= lma_p('M908 180L918 92H948L960 180z', '#E8E3D5') . lma_p('M913 138L916 112H951L955 138zM908 180l2-20h47l3 20z', '#A8332B') . lma_r(912, 84, 42, 9, '#0C1418') . lma_r(920, 60, 26, 24, '#FFF0B8') . lma_p('M916 60q17-24 34 0z', '#0C1418') . lma_c(933, 72, 34, '#FFF0B8', "opacity='.25'") . lma_p('M962 180v-30l26-16 26 16v30z', '#141F25') . lma_r(980, 156, 13, 14, '#F2C14E');
    // sea, in long strokes
    $o .= lma_strew(52, 74, [0, 226, 1160, 414], fn (int $x, int $y, Closure $r): string => $x > 730 && $y > 220 ? '' : lma_p("M{$x} {$y}q" . ($w = 6 + intdiv($y - 210, 6) + $r(0, 12)) . ' -' . $r(3, 7) . ' ' . 2 * $w . ' 0', 'none', ['#2A4E5B', '#1D3F4B', '#3D6672'][$r(0, 2)], 1.5 + ($y - 210) / 90));
    foreach ([[640, 236, 40], [560, 250, 26], [700, 262, 54]] as [$x, $y, $w]) {    // the Teeth
        $o .= lma_p("M{$x} {$y}l" . $w * .3 . ' -' . $w * .7 . ' ' . $w * .25 . ' ' . $w * .3 . ' ' . $w * .2 . ' -' . $w * .5 . ' ' . $w * .3 . ' ' . $w * .9 . 'z', '#0C1418') . lma_p('M' . ($x - 8) . " {$y}q" . $w / 2 . ' 8 ' . ($w + 16) . ' 0', 'none', '#C9D6DA', 3);
    }
    $pots = $at['pots'] ?? null;
    if ($pots !== null) {                                                     // the floats
        foreach ([[350, 254, .55], [398, 270, .7], [450, 290, .9], [506, 316, 1.15]] as [$x, $y, $k]) {
            $o .= "<g transform='translate({$x} {$y}) scale({$k})'><path d='M-15 4q15 8 30 0' stroke='#9FBAC4' stroke-width='3' fill='none'/><path d='M-9 0q9-24 18 0-9 8-18 0z' fill='" . ($pots === 'ready' ? '#F2C14E' : '#C24C33') . "'/><path d='M0-16v-14' stroke='#E8E3D5' stroke-width='3'/><path d='M0-30l12 4-12 5z' fill='#E8E3D5'/></g>";
        }
    }
    // the boat, and somebody in it
    $o .= "<g transform='translate(560 352)'><path d='M-92-4Q0 28 104-16L88 30Q0 52-70 32z' fill='#7A3B28'/><path d='M-92-4Q0 28 104-16' stroke='#D7CBB0' stroke-width='6' fill='none'/><path d='M-60 18Q10 34 86 10' stroke='#5A2A1D' stroke-width='4' fill='none'/>"
        . lma_man(-18, 16, 104, '#0B1216', 2) . "<path d='M-8-58l36 22 30 2' stroke='#0B1216' stroke-width='10' fill='none' stroke-linejoin='round'/><path d='M66-2v-92' stroke='#2B1A12' stroke-width='6'/><circle cx='66' cy='-92' r='30' fill='#F2C14E' opacity='.22'/><path d='M58-104h16v20h-16z' fill='#FFE7A8'/><path d='M55-104h22M55-84h22' stroke='#2B1A12' stroke-width='4'/>"
        . "<g fill='none' stroke='#B08A55' stroke-width='3'><path d='M28 10v-30q20-20 40 0v30zM28-6h40M38 10v-36M48 10v-40M58 10v-36'/></g><path d='M-70 40Q0 62 90 34' stroke='#C9D6DA' stroke-width='3' fill='none'/></g>";
    if ($fog) {
        foreach ([[-60, 120, 700, .5], [380, 168, 900, .55], [-100, 216, 760, .4], [500, 262, 800, .32], [-40, 316, 620, .25]] as [$x, $y, $w, $a]) {
            $o .= "<g fill='#A9BCC2' opacity='" . $a * .6 . "'><ellipse cx='" . ($x + $w / 2) . "' cy='{$y}' rx='" . $w * .56 . "' ry='16'/><ellipse cx='" . ($x + $w * .4) . "' cy='" . ($y + 14) . "' rx='" . $w * .42 . "' ry='13'/><ellipse cx='" . ($x + $w * .7) . "' cy='" . ($y - 12) . "' rx='" . $w * .3 . "' ry='11'/></g>";
        }
    }
    return $o;
}

/** The hill from the bell tower to the river. $at: 'leg' => corners behind you, 0 to 5, 'off' => you came off at the last. */
function landmark_scene_8(array $at): string
{
    $o = lma_r(0, 0, 1200, 420, '#F0C68C') . lma_r(0, 0, 1200, 90, '#C99478') . lma_r(0, 60, 1200, 60, '#DDAC80') . lma_c(884, 150, 52, '#FBE7B5');
    foreach ([[520, 60, 128], [600, 34, 150], [700, 70, 116], [796, 46, 140], [900, 80, 104], [1010, 40, 146], [1100, 74, 112]] as $i => [$x, $y, $h]) {     // far spires
        $o .= lma_p('M' . $x . ' ' . ($y + $h + 40) . "V" . ($y + 44) . 'l22-44 22 44V' . ($y + $h + 40) . 'z', '#B98268') . lma_r($x + 18, $y + 58, 8, 22, '#8E5F52');
    }
    $o .= lma_p('M470 196H1200V420H470z', '#94614F') . lma_p('M480 210l40-20h70l30 20h50l24-24h60l30 24h70l30-22h66l30 22h60l40-20h80l40 20V420H480z', '#7A4C42');
    // the tower the bells are in
    $o .= lma_r(150, 0, 170, 420, '#5B3A3A') . lma_r(150, 0, 32, 420, '#74504A') . lma_r(138, 40, 194, 14, '#8A6358') . lma_r(138, 176, 194, 12, '#8A6358');
    foreach ([184, 252] as $x) {
        $o .= lma_p("M{$x} 162V88q24-34 48 0V162z", '#23161B') . lma_p('M' . ($x + 8) . ' 140q6-6 6-26 10-16 20 0 0 20 6 26z', '#D9A441') . lma_c($x + 24, 144, 4, '#8A6A24');
    }
    $o .= lma_p('M334 96q16 14 0 34M350 82q28 28 0 62M118 96q-16 14 0 34M102 82q-28 28 0 62', 'none', '#FBE7B5', 4);
    $o .= lma_p('M0 210h150v210H0z', '#4B3032') . lma_p('M0 210l74-70 76 70z', '#35211F') . lma_r(30, 246, 18, 28, '#F2C14E') . lma_r(92, 246, 18, 28, '#2A1A1C');
    // the river
    $o .= lma_p('M640 420Q900 352 1200 366V420z', '#6E9AA0') . lma_p('M800 402q60-10 130-8M940 384q70-6 150-2M1040 406h110', 'none', '#D7E4DC', 4) . lma_p('M1010 380q40 14 86 0l-8 14h-70z', '#23161B');
    // the road: five corners
    $road = 'M330 196C470 190 560 196 566 216S420 246 414 268 560 290 650 288 760 300 742 324 560 344 574 372 760 396 930 402';
    $o .= lma_p('M320 178Q400 170 480 198L500 420H320z', '#6B443C') . lma_p('M320 176H470L620 200 600 246 800 280 790 330 700 356 1000 420H400L520 360 380 280 400 220z', '#5E4038') . lma_p($road, 'none', '#3B2826', 46, "stroke-linejoin='round'") . lma_p($road, 'none', '#B59A80', 38, "stroke-linejoin='round'") . lma_p($road, 'none', '#927761', 38, "stroke-dasharray='3 9'") . lma_p($road, 'none', '#C8B198', 3, "stroke-dasharray='14 16'");
    foreach ([[486, 170, 44], [600, 246, 40], [330, 292, 60], [452, 316, 66], [806, 300, 70], [650, 316, 40]] as $i => [$x, $y, $h]) {      // the walls you must not meet
        $o .= lma_r($x, $y, 34, 26, ['#6F3B33', '#8A5140'][$i % 2]) . lma_p('M' . ($x - 5) . " {$y}l22-20 22 20z", '#35211F') . lma_r($x + 12, $y + 8, 9, 10, '#F2C14E');
    }
    $spots = [[350, 190, 1], [556, 214, 1.05], [428, 266, 1.2], [728, 310, 1.35], [590, 362, 1.5], [900, 398, 1.75]];
    foreach ($spots as $i => [$x, $y]) {
        $o .= $i > 0 && $i < 6 ? lma_p("M{$x} " . ($y - 2) . 'v-26', 'none', '#23161B', 3) . lma_p("M{$x} " . ($y - 28) . 'l18 6-18 6z', $i <= (int)($at['leg'] ?? 0) ? '#8C3B2A' : '#FBE7B5') : '';
    }
    [$x, $y, $k] = $spots[max(0, min(5, (int)($at['leg'] ?? 0)))];
    $tip = !empty($at['off']) ? ' rotate(-74)' : (in_array((int)($at['leg'] ?? 0), [1, 3], true) ? '' : ' rotate(7)');
    $face = in_array((int)($at['leg'] ?? 0), [1, 3], true) ? -1 : 1;
    return $o . "<g transform='translate({$x} {$y}) scale(" . $face * $k . " {$k}){$tip}' fill='none' stroke='#160D10' stroke-width='3.500' stroke-linecap='round' stroke-linejoin='round'><circle cx='-17' cy='-11' r='11'/><circle cx='17' cy='-11' r='11'/><path d='M-17-11L-7-28H10L0-11zM-7-28L-10-33M10-28l7 17M10-28l-1-7h7'/><path d='M-9-35Q-8-54 4-56L12-37M-6-36L4-24-1-10' stroke-width='7'/><circle cx='8' cy='-64' r='6' fill='#160D10'/><path d='M-2-68h18M2-71h12' stroke-width='4'/><path d='M-4-56q-16-2-24 8l14 2z' fill='#8C3B2A' stroke='none'/></g>";
}

/** The shaft, cut open. $at: 'full' => null when nothing is down, or 0 to 100, 'props' => bool, 'fathoms'. */
function landmark_scene_9(array $at): string
{
    $full = $at['full'] ?? null;
    $o = lma_r(0, 0, 1200, 160, '#5A6064') . lma_r(0, 60, 1200, 100, '#73797B') . lma_p('M0 150L160 60 300 132 470 48 640 140 860 70 1010 130 1200 60V170H0z', '#4B5154');
    foreach ([[90, 88], [122, 70], [1010, 80], [1070, 62], [1118, 92]] as [$x, $y]) {     // mill chimneys
        $o .= lma_p('M' . $x . " 164l4-" . (164 - $y) . 'h14l4 ' . (164 - $y) . 'z', '#25292C') . lma_p('M' . ($x + 10) . ' ' . ($y - 4) . 'q26-26 60-18t70-22', 'none', '#3A3F42', 14, "stroke-linecap='round' opacity='.8'");
    }
    $o .= lma_r(150, 118, 150, 46, '#25292C') . lma_p('M150 118l37-20v20l37-20v20l38-20v20l38-20v20z', '#25292C') . lma_r(166, 130, 12, 14, '#E3A03C') . lma_r(204, 130, 12, 14, '#E3A03C') . lma_r(860, 112, 110, 52, '#1D2023') . lma_r(880, 130, 14, 14, '#E3A03C');
    $o .= lma_r(0, 160, 1200, 260, '#2B2320');
    foreach ([['M0 160H1200V186Q900 200 600 188T0 192z', '#3C332C'], ['M0 236Q300 220 600 240T1200 232V262Q900 268 600 266T0 258z', '#141315'], ['M0 320Q340 306 620 328T1200 316V338Q900 350 600 350T0 340z', '#141315'], ['M0 384Q400 372 700 388T1200 380V420H0z', '#5A2E22']] as [$d, $f]) {
        $o .= lma_p($d, $f);
    }
    $o .= lma_strew(61, 80, [0, 196, 1190, 412], fn (int $x, int $y, Closure $r): string => lma_p("M{$x} {$y}l" . $r(6, 16) . ' ' . $r(-4, 4), 'none', ['#463A33', '#1D1816'][$r(0, 1)], 3));
    $o .= lma_p('M0 158h1200v7H0z', '#DDE0DF') . lma_r(556, 150, 88, 270, '#0A0808');                                 // snow, and the hole
    // galleries, with lamps and men in them
    foreach ([[250, 270, 306, 1], [644, 288, 280, 1], [330, 352, 226, 0], [644, 366, 316, 0]] as $i => [$x, $y, $w, $lit]) {
        $o .= lma_r($x, $y, $w, 42, '#120E0D') . lma_c($x + $w * .55, $y + 18, 40, '#F2B24A', "opacity='.16'") . lma_c($x + $w * .55, $y + 13, 4, '#FFE7A8');
        for ($k = $x + 26; $k < $x + $w - 10; $k += 46) {
            $o .= !empty($at['props']) || $lit ? lma_p("M{$k} {$y}v42M" . ($k - 11) . ' ' . ($y + 3) . 'h22', 'none', '#7A5836', 5) : '';
        }
        $o .= lma_man($x + $w * .42, $y + 42, 34, '#050404', 2) . lma_p('M' . ($x + $w * .42 + 4) . ' ' . ($y + 20) . 'l16-14', 'none', '#A9B0B4', 3) . lma_p('M' . ($x + $w * .8 - 20) . ' ' . ($y + 42) . 'q14-22 34-10 14 2 18 10z', '#26221F');
    }
    // the headframe
    $o .= lma_p('M520 162L578 20H622L680 162M548 96H652M536 128H664M578 20L664 128M622 20L536 128', 'none', '#15181A', 10) . lma_c(600, 28, 27, 'none', "stroke='#8C949A' stroke-width='6'") . lma_p('M600 1V55M573 28H627M581 9L619 47M619 9L581 47', 'none', '#8C949A', 2.500) . lma_c(600, 28, 5, '#8C949A') . lma_r(700, 116, 96, 48, '#1D2023') . lma_p('M694 116l54-26 54 26z', '#DDE0DF') . lma_r(716, 130, 16, 16, '#E3A03C');
    $deep = $full === null ? 118 : 330;
    $o .= lma_p('M584 44V' . $deep . 'M616 44V' . $deep, 'none', '#8C949A', 2.500) . lma_p('M748 128L627 30', 'none', '#8C949A', 2.500);
    $o .= "<g transform='translate(600 {$deep})'>" . lma_p('M-16 0L0-18 16 0', 'none', '#8C949A', 3);
    if ($full !== null) {
        $h = (int)round(44 * $full / 100);
        $o .= lma_c(0, 10, 66, '#F2B24A', "opacity='.16'") . lma_p('M-34 0H34L28 54H-28z', '#4C555B') . ($h > 0 ? lma_p('M-' . (28 + 6 * $h / 54) . ' ' . (52 - $h) . 'q14-12 26-4 14-10 ' . (30 + 12 * $h / 54) . ' 4L28 52H-28z', '#19171A') . lma_p('M-14 ' . (50 - $h) . 'l8-4M8 ' . (50 - $h) . 'l8-2', 'none', '#6E6A70', 3) : '') . lma_p('M-34 0H34L28 54H-28zM-31 24H31', 'none', '#8C949A', 3.500);
    } else {
        $o .= lma_p('M-34 0H34L28 38H-28z', '#4C555B') . lma_p('M-34 0H34L28 38H-28zM-31 18H31', 'none', '#8C949A', 3.500);
    }
    $o .= lma_c(-26, -8, 5, '#FFE7A8') . '</g>';
    foreach ([[476, 60], [452, 56], [820, 58]] as $i => [$x, $h]) {
        $o .= lma_man($x, 162, $h, '#0E1011', 2);
    }
    return $o . "<text x='668' y='214' class='num' fill='#C9B79A'>" . (int)($at['fathoms'] ?? 200) . "</text><text x='668' y='234' class='tiny' fill='#A08E74'>fathoms</text>" . lma_strew(12, 70, [0, 0, 1200, 156], fn (int $x, int $y, Closure $r): string => lma_c($x, $y, $r(12, 28) / 10, '#C9CDCD', "opacity='.7'"));
}

/** Three pools in the snow. $at: 'in' => the one somebody got into last, or null. */
function landmark_scene_10(array $at): string
{
    $o = lma_r(0, 0, 1200, 420, '#22365A') . lma_r(0, 80, 1200, 130, '#35507A') . lma_stars(71, 60, 120, '#F2F4F5');
    $o .= lma_p('M-20 270L130 90 210 160 330 28 470 190 560 120 690 250 840 60 960 170 1060 84 1220 260V300H-20z', '#4C6791') . lma_p('M130 90l80 70-30 6-26-18-24 26-46-4zM330 28l100 116-40-6-22 26-36-34-40 36-34-6zM840 60l86 80-34-2-24 24-30-26-44 20zM1060 84l70 72-40-8-28 18-46-20z', '#E8EFF5');
    // the hotel on its shelf
    $o .= lma_p('M640 216h330l30 40H620z', '#DCE6EE') . lma_r(676, 128, 250, 90, '#5A3A3C') . lma_p('M664 130l30-38h214l30 38z', '#E8EFF5') . lma_p('M770 94l31-46 31 46z', '#E8EFF5') . lma_r(780, 92, 42, 126, '#6E484A') . lma_p('M801 48v-22', 'none', '#22365A', 3) . lma_p('M801 26l20 5-20 6z', '#C9382F');
    for ($i = 0; $i < 3; $i++) {
        foreach ([690, 716, 742, 834, 860, 886] as $k => $x) {
            $o .= lma_r($x, 136 + $i * 27, 14, 17, ($i * 5 + $k * 3) % 4 ? '#F6CE74' : '#2B1E2A');
        }
    }
    $o .= lma_r(792, 184, 18, 34, '#F6CE74');
    foreach ([[40, 300, 1.3], [96, 316, 1], [178, 290, .9], [590, 262, .7], [1010, 282, 1], [1078, 300, 1.4], [1150, 290, 1.1]] as [$x, $y, $k]) {        // firs with snow on
        $o .= "<g transform='translate({$x} {$y}) scale({$k})'><path d='M0-96L22-52H12L32-18H-32L-12-52H-22zM-4-18h8v16h-8z' fill='#14263F'/><path d='M0-96L11-74-6-66-16-62zM12-52L24-32-6-26-26-24-12-52-2-46z' fill='#E8EFF5'/></g>";
    }
    $o .= lma_p('M0 280Q260 236 520 262T1200 250V420H0z', '#C7D6E4') . lma_p('M0 310Q300 270 620 292T1200 286V420H0z', '#EAF1F6') . lma_p('M880 300Q820 270 806 224M900 300Q850 262 826 224', 'none', '#A9BED2', 4, "stroke-dasharray='6 9'");
    foreach ([[330, 344, '#5FB7A8', '#3B8C82', '#A9E0D2'], [606, 366, '#D98A4C', '#A9582C', '#F6CE9A'], [872, 344, '#4A83B8', '#2C5788', '#BFDDF0']] as $i => [$x, $y, $f, $d, $l]) {
        $o .= "<g transform='translate({$x} {$y})'><ellipse rx='136' ry='38' fill='#7F97AE'/><ellipse cy='-5' rx='128' ry='33' fill='{$d}'/><ellipse cy='3' rx='120' ry='26' fill='{$f}'/><path d='M-70 4q24-8 48 0M-8 16q30-8 62 0M22-8q20-6 40 0' stroke='{$l}' stroke-width='3' fill='none'/>";
        for ($k = 0; $k < 11; $k++) {
            $a = $k * .571;
            $o .= "<ellipse cx='" . round(134 * cos($a)) . "' cy='" . round(37 * sin($a)) . "' rx='" . (17 + $k % 3 * 5) . "' ry='" . (9 + $k % 2 * 4) . "' fill='" . ['#8597A8', '#6E8193'][$k % 2] . "'/><path d='M" . round(134 * cos($a) - 13) . ' ' . round(37 * sin($a) - 4) . "q13-11 26 0z' fill='#F7FAFC'/>";
        }
        $head = fn (int $hx, string $hat): string => "<path d='M" . ($hx - 17) . " 2q17-16 34 0z' fill='#E3B59A'/><circle cx='{$hx}' cy='-13' r='11' fill='#E3B59A'/><path d='M" . ($hx - 12) . ' -16q12-19 24 0z\' fill=\'' . $hat . "'/>";
        $o .= [$head(-34, '#C9382F') . $head(40, '#22365A'), $head(10, '#E9E5D8') . "<path d='M22-10h12M34-14v8' stroke='#5A3A3C' stroke-width='4'/>", ''][$i];
        $o .= ($at['in'] ?? null) === $i ? $head(-72, '#E3B53A') : '';
        if ($i < 2) {                                                          // steam; the third has ice on it
            $s = $i === 1 ? .5 : .32;
            foreach ([-64, -10, 52] as $k => $sx) {
                $o .= "<path d='M{$sx}-18q-20-26 0-50t2-" . (40 + $k * 10) . "' stroke='#F7FAFC' stroke-width='" . (16 + $k * 3) . "' fill='none' stroke-linecap='round' opacity='{$s}'/>";
            }
        } else {
            $o .= "<path d='M-122 0q30-24 78-24l-14 18 20 12-34 18q-40-8-50-24zM60-26q50 6 62 26-10 16-46 24l10-22-24-8z' fill='#DDEBF5'/><path d='M34-20v-50M52-14v-52M34-34h18M34-52h18' stroke='#7A5836' stroke-width='5'/>";
        }
        $o .= '</g>';
    }
    return $o . lma_man(736, 344, 96, '#14263F', 0) . lma_r(722, 294, 30, 14, '#F7FAFC') . lma_snow(3, 70);
}

/** Round the back of the Ministry. $at: 'parcel' => there is something he wants from you, 'open' => the hatch is up. */
function landmark_scene_11(array $at): string
{
    $o = lma_r(0, 0, 1200, 420, '#101622') . lma_r(0, 0, 1200, 60, '#182133');
    // the front, over the roofs: a dome and its flags, all lit up
    $o .= lma_p('M380 92Q400-26 600-34 800-26 820 92z', '#8FA08F') . lma_p('M600-34Q500-10 480 92H720Q700-10 600-34z', '#A9B7A4') . lma_r(350, 86, 500, 26, '#C9C2AE');
    foreach ([90, 210, 330, 870, 990, 1110] as $i => $x) {
        $o .= lma_p("M{$x} 112V22", 'none', '#C9C2AE', 4) . lma_p("M{$x} 24q20-9 40 0t38 0v28q-18 9-38 0t-40 0z", ['#A3322C', '#2F5D8C', '#C99B3B'][$i % 3]) . lma_p("M{$x} 34q20-9 40 0t38 0v8q-18 9-38 0t-40 0z", '#E9E5D8');
    }
    // the back of it: brick, pipes, small barred windows
    $o .= lma_r(0, 108, 1200, 262, '#3E3A44') . lma_r(0, 104, 1200, 12, '#5D5764');
    $r = art_random(88);
    for ($y = 120; $y < 366; $y += 13) {
        for ($x = $y % 2 * 16 - 30; $x < 1200; $x += 32) {
            $o .= $r(0, 6) === 0 ? lma_r($x, $y, 29, 10, ['#4A4550', '#353139', '#514b52'][$r(0, 2)]) : '';
        }
    }
    foreach ([[90, 150], [212, 150], [334, 150], [800, 150], [930, 150], [1060, 150]] as $i => [$x, $y]) {
        $o .= lma_r($x, $y, 58, 72, '#17151C') . ($i === 3 ? lma_r($x, $y, 58, 72, '#C99B4A') . lma_man($x + 34, $y + 74, 60, '#3A2A18', 0) : '') . lma_p('M' . ($x + 12) . " {$y}v72M" . ($x + 29) . " {$y}v72M" . ($x + 46) . " {$y}v72", 'none', '#5D5764', 4) . lma_r($x - 6, $y + 72, 70, 7, '#6C6673');
    }
    $o .= lma_p('M440 108V330q0 14-14 14H380M1160 108V370', 'none', '#1F1D24', 13) . lma_p('M428 180h24M428 260h24M1148 200h24', 'none', '#6C6673', 7);
    // the door, the hatch, the bulb
    $o .= lma_c(600, 192, 220, '#F6D78A', "opacity='.07'") . lma_p('M560 176L420 372H780L640 176z', '#F6D78A', '', 0, "opacity='.14'") . lma_r(488, 200, 124, 172, '#1C2B27') . lma_r(498, 210, 104, 162, '#2C463E') . lma_p('M508 222h84v52h-84zM508 288h84v70h-84z', 'none', '#1C2B27', 4) . lma_c(592, 300, 5, '#D9A441') . "<text x='550' y='254' class='tiny' text-anchor='middle' fill='#C9B98A'>NO ENTRY</text>";
    $o .= lma_r(632, 226, 104, 78, '#17151C') . lma_r(640, 234, 88, 62, ($at['open'] ?? false) ? '#F0B955' : '#6A5A3A') . lma_r(622, 304, 124, 10, '#8A8291');
    if (!empty($at['open'])) {
        $o .= lma_p('M640 234h88v12h-88z', '#17151C') . lma_man(690, 304, 74, '#4A3418', 0) . lma_p('M677 236q14-8 28 0l-2 5h-24z', '#2E5A3E') . lma_c(686, 243, 4, 'none', "stroke='#F0D9A0' stroke-width='2'") . lma_c(696, 243, 4, 'none', "stroke='#F0D9A0' stroke-width='2'");
        $o .= !empty($at['parcel']) ? lma_p('M700 274h32v30h-32z', '#EFE6CD') . lma_p('M705 282h20M705 289h22M705 296h14', 'none', '#7A6A4A', 2) : '';
    } else {
        $o .= lma_p('M640 250h88M640 266h88M640 282h88', 'none', '#4A3F2A', 3);
    }
    $o .= lma_p('M600 128v26q0 10-10 10', 'none', '#17151C', 5) . lma_p('M568 176q32-26 64 0z', '#1C2B27') . lma_c(600, 180, 9, '#FFF0C0') . lma_c(600, 180, 26, '#F6D78A', "opacity='.35'");
    // the yard
    $o .= lma_r(0, 370, 1200, 50, '#1A1920') . lma_p('M0 370h1200', 'none', '#6C6673', 4) . lma_p('M430 386q170-20 340 2 40 14-20 22H470q-70-10-40-24z', '#E9C46A', '', 0, "opacity='.22'");
    foreach ([[330, 62], [366, 54]] as [$x, $h]) {
        $o .= lma_r($x, 392 - $h, 34, $h, '#4B5358') . lma_r($x - 3, 388 - $h, 40, 8, '#6C767C') . lma_p('M' . ($x + 9) . ' ' . (398 - $h) . "v" . ($h - 10) . 'M' . ($x + 24) . ' ' . (398 - $h) . 'v' . ($h - 10), 'none', '#343B40', 3);
    }
    $o .= lma_p('M338 330q-4-20 8-22l2-8 5 6h8l5-6 1 12q8 6 4 18z', '#0B0A0F') . lma_c(352, 311, 1.500, '#E3B53A') . lma_c(359, 311, 1.500, '#E3B53A');          // a cat, on the bin
    $o .= lma_p('M846 392q0-26 28-30l40-34h96l40 34q42 4 42 30z', '#08080C') . lma_p('M922 336h38v26h-64zM968 336h38l28 26h-66z', '#232838') . lma_c(894, 392, 18, '#15151C') . lma_c(894, 392, 8, '#5D5764') . lma_c(1040, 392, 18, '#15151C') . lma_c(1040, 392, 8, '#5D5764') . lma_c(852, 376, 5, '#FFF0C0');
    return $o . lma_man(782, 398, 134, '#07070B') . lma_r(800, 340, 30, 24, '#07070B');
}

/** A grey morning on the mole. $at: 'shots' => [[range, call], ...], 'hit' => bool. */
function landmark_scene_12(array $at): string
{
    $o = lma_r(0, 0, 1200, 420, '#8D999D') . lma_r(0, 90, 1200, 70, '#A3ADAE') . lma_r(0, 140, 1200, 40, '#B7BEBC') . lma_r(0, 176, 1200, 244, '#4F646B') . lma_r(0, 176, 1200, 26, '#7F9094') . lma_r(0, 202, 1200, 40, '#64787E');
    // the fleet, about to sail
    $ship = fn (float $x, float $y, float $k, string $f): string => "<g transform='translate({$x} {$y}) scale({$k})' fill='{$f}'><path d='M-150 0L-168-24H-60L-52-40H-30V-62H26V-40H54L62-24H170L140 0z'/><path d='M-20-62V-92H14V-62zM-6-92V-128H2V-92zM-24-112H20v4H-24zM32-40V-74H50V-40zM-120-24V-34H-92V-24zM-124-32H-150v-4h28zM84-24V-34H112V-24zM112-32h30v-4h-30z'/></g>";
    $o .= $ship(560, 182, .55, '#7C898D') . $ship(330, 188, .8, '#66747A') . $ship(800, 190, .9, '#5F6D73') . $ship(1080, 184, .6, '#7C898D');
    foreach ([[318, 86], [812, 72]] as [$x, $y]) {
        $o .= lma_p("M{$x} {$y}q30-22 70-14t90-16", 'none', '#6C7A7F', 12, "opacity='.45' stroke-linecap='round'");
    }
    // where the shells went: the further, the higher and smaller
    foreach ($at['shots'] ?? [] as $i => [$range, $call]) {
        $y = 300 - ($range - 20) * 1.16;
        $k = 1.25 - ($range - 20) / 110;
        $x = 342 + [0, 52, -46, 88, 24][$i % 5];
        $last = $i === count($at['shots']) - 1;
        $o .= "<g transform='translate({$x} {$y}) scale({$k})'>" . ($call === 0 ? "<path d='M0-70l12 34 34-16-20 32 34 14-38 6H-22l-36-4 32-16-18-34 32 16z' fill='#F08A34'/><path d='M0-44l6 20 18-6-10 18 14 8H-26l14-10-10-16 16 4z' fill='#FFE7A8'/>" : "<path d='M-16 6Q-18-40-30-58-10-50-4-84 6-48 26-62 16-36 18 6z' fill='#EEF2F0' opacity='" . ($last ? 1 : .55) . "'/>")
            . "<ellipse cy='6' rx='34' ry='7' fill='#DCE4E2' opacity='" . ($last ? .9 : .5) . "'/></g>" . "<text x='" . ($x + 40 * $k) . "' y='" . ($y + 6) . "' class='tiny' fill='#F4F6F4'>{$range}</text>";
    }
    $o .= lma_r(0, 206, 1200, 26, '#B7BEBC', "opacity='.42'") . lma_r(200, 252, 800, 20, '#B7BEBC', "opacity='.2'") . lma_strew(82, 46, [0, 244, 1180, 340], fn (int $x, int $y, Closure $r): string => lma_p("M{$x} {$y}h" . $r(16, 60), 'none', '#7F9399', 2.500, "opacity='.7'"));
    // the mole, the turret, and the woman with the telephone
    $o .= lma_p('M0 420V366L300 344H900L1200 366V420z', '#30383B') . lma_p('M0 366L300 344H900L1200 366', 'none', '#6C777B', 6) . lma_p('M120 420L330 346M1080 420L870 346M600 420V346M360 420L470 346M840 420L730 346', 'none', '#262D30', 4);
    $o .= lma_p('M640 372Q640 292 716 286L800 282Q880 290 884 372z', '#46545A') . lma_p('M640 372Q640 292 716 286L740 285Q690 300 690 372z', '#5F6F76') . lma_r(620, 366, 286, 22, '#39454A') . lma_p('M672 322L452 238 458 224 688 298z', '#55646A') . lma_p('M452 238L440 236 448 216 460 222z', '#2B3539') . lma_p('M560 280L566 264 688 306 676 326z', '#46545A') . lma_c(780, 330, 17, '#39454A') . lma_c(780, 330, 9, '#8D999D');
    foreach ([716, 750, 820, 850] as $x) {
        $o .= lma_c($x, 306, 3.500, '#8D999D');
    }
    $o .= lma_man(962, 398, 134, '#12181A', 2) . lma_p('M944 300q-22 10-20 34M930 330h-24v40', 'none', '#12181A', 6) . lma_r(888, 352, 32, 32, '#12181A') . lma_p('M302 398h40v-44h-40zM310 354v-10h24v10', '#6B5A34', '#3E3520', 3) . lma_r(352, 364, 12, 34, '#B98A22') . lma_p('M352 364l6-14 6 14z', '#A3322C') . lma_r(370, 364, 12, 34, '#B98A22') . lma_p('M370 364l6-14 6 14z', '#A3322C');
    return $o . "<g fill='none' stroke='#EEF2F0' stroke-width='3'><path d='M250 120q12-12 22 0 10-12 22 0M420 96q9-9 17 0 8-9 17 0M900 116q10-10 19 0 9-10 19 0'/></g>" . lma_r(0, 330, 1200, 14, '#B7BEBC', "opacity='.18'");
}

/** The school, by what light there is. $at: 'out' => candles out, 0 to 9, 'tells' => [eyes, foot] or null, 'cut'. */
function landmark_scene_13(array $at): string
{
    $out = max(0, min(9, (int)($at['out'] ?? 0)));
    $lit = 9 - $out;
    $o = lma_r(0, 0, 1200, 420, '#17110F') . lma_r(200, 0, 800, 420, '#241914', "opacity='" . round(.3 + .07 * $lit, 2) . "'");
    // a wall of old swords and older banners
    foreach ([[262, '#6E1F24', '#C99B3B'], [414, '#2B3E5B', '#D9D2C2'], [752, '#2F5043', '#D9A441'], [904, '#4A2A52', '#D9D2C2']] as $i => [$x, $f, $g]) {
        $o .= lma_p("M{$x} 22h70v150l-35-26-35 26z", $f) . lma_p('M' . ($x - 8) . ' 22h86', 'none', '#6B4A2C', 7) . [lma_p('M' . ($x + 35) . ' 48l16 28-16 28-16-28z', $g), lma_p('M' . ($x + 20) . ' 48l30 56M' . ($x + 50) . ' 48l-30 56', 'none', $g, 6), lma_c($x + 35, 78, 18, 'none', "stroke='{$g}' stroke-width='6'"), lma_p('M' . ($x + 16) . ' 98l19-44 19 44z', $g)][$i];
    }
    foreach ([[90, 60, 14], [120, 60, -8], [1060, 60, 8], [1100, 60, -12]] as [$x, $y, $a]) {
        $o .= "<g transform='translate({$x} {$y}) rotate({$a})'><path d='M0 0v120' stroke='#7E8C96' stroke-width='5'/><path d='M-16 120h32M0 120v22' stroke='#B98A22' stroke-width='6'/></g>";
    }
    $o .= lma_r(0, 338, 1200, 82, '#1E1511') . lma_p('M0 338h1200M100 420l80-82M340 420l50-82M600 420v-82M860 420l-50-82M1100 420l-80-82', 'none', '#2E211A', 4);
    $glow = round(.02 + .012 * $lit, 3);
    $o .= lma_c(600, 214, 300, '#F2B24A', "opacity='{$glow}'") . lma_c(600, 214, 190, '#F2B24A', "opacity='{$glow}'");
    // the master: he gives himself away by the eyes and by the front foot
    $eyes = $at['tells'][0] ?? null;
    $arm = [0 => 'M20-150Q64-170 74-206', 1 => 'M20-150Q66-128 78-84', 2 => 'M20-150Q70-150 104-150'][$eyes ?? 2];
    $o .= "<g transform='translate(600 318)'><path d='M-54 0Q-64-110-34-150-20-166 0-168 22-166 36-150 64-110 56 0z' fill='#E6DCC6'/><path d='M-54 0Q-64-110-34-150-20-166 0-168-20-90-14 0z' fill='#BFB299'/><path d='M0-166V0M-46-60H50' stroke='#8E2F2B' stroke-width='5'/><path d='M-9-178h18v18H-9z' fill='#B98F70'/><path d='M-20-206q0-26 20-26t20 26q0 30-20 34-20-4-20-34z' fill='#D3A988'/><path d='M-21-208q-4-34 21-34t21 34q-8-16-21-16t-21 16zM-12-184q12 26 24 0l-4 30-8 12-8-12z' fill='#E9E7E0'/><path d='M-12-204h8M4-204h8' stroke='#17110F' stroke-width='3'/>"
        . "<circle cx='" . (-8 + [0, 0, 3][$eyes ?? 0]) . "' cy='" . (-199 + [-3, 3, 0][$eyes ?? 1]) . "' r='2.500' fill='#17110F'/><circle cx='" . (8 + [0, 0, 3][$eyes ?? 0]) . "' cy='" . (-199 + [-3, 3, 0][$eyes ?? 1]) . "' r='2.500' fill='#17110F'/></g>";
    // his sword arm rests: the guard itself is not shown, only the wire of it
    $o .= lma_p('M634 172Q668 190 690 226', 'none', '#D3C8B0', 22, "stroke-linecap='round'") . lma_c(692, 230, 10, '#D3A988') . lma_p('M684 236l22-14', 'none', '#B98A22', 6) . lma_p('M696 230L' . (!empty($at['cut']) ? '330 330' : '842 96'), 'none', '#F2F4F5', 2.500);
    // the table
    $o .= lma_p('M330 316H870L910 372H290z', '#5B3621') . lma_p('M290 372H910V388H290z', '#3B2114') . lma_r(320, 388, 22, 32, '#2B170E') . lma_r(858, 388, 22, 32, '#2B170E');
    for ($i = 0; $i < 9; $i++) {
        $x = 360 + $i * 60;
        $y = 350 - $i % 2 * 12;
        $h = 44 + ($i * 7) % 4 * 6;
        $o .= lma_p('M' . ($x - 13) . " {$y}h26l-6 7h-14z", '#B98A22') . lma_r($x - 6, $y - $h, 12, $h, '#EFE6CD') . lma_r($x - 6, $y - $h, 4, $h, '#FFFBEA') . lma_p("M{$x} " . ($y - $h) . 'v-6', 'none', '#17110F', 2);
        $o .= $i >= $out ? lma_c($x, $y - $h - 14, 26, '#F2B24A', "opacity='.2'") . lma_p("M{$x} " . ($y - $h - 2) . 'q-10-9 0-28 10 19 0 28z', '#F6B23C') . lma_p("M{$x} " . ($y - $h - 3) . 'q-5-5 0-14 5 9 0 14z', '#FFF6D0') : lma_p("M{$x} " . ($y - $h - 8) . 'q-9-14 0-28t2-32', 'none', '#A79F94', 3, "opacity='.6'");
    }
    // you, from behind, with a sword of your own
    return $o . lma_man(304, 440, 190, '#080605', 0) . lma_p('M326 306Q368 312 396 296', 'none', '#080605', 17, "stroke-linecap='round'") . lma_p('M394 300l12-14', 'none', '#B98A22', 5) . lma_p('M400 293L512 240', 'none', '#D7DCE1', 3) . (!empty($at['cut']) ? lma_p('M322 322l16 16M338 322l-16 16', 'none', '#EF6A62', 4) : '');
}

/** The siding, the window and the lockers. $at: 'in' => null, 'wait' or 'ready'. */
function landmark_scene_14(array $at): string
{
    $in = $at['in'] ?? null;
    $o = lma_r(0, 0, 1200, 420, '#070B12') . lma_r(0, 130, 1200, 130, '#0D141E') . lma_stars(97, 36, 110, '#9FB4C9');
    foreach ([[0, 200], [70, 176], [160, 206], [1000, 190], [1080, 168], [1150, 204]] as [$x, $y]) {
        $o .= lma_p("M{$x} 330V{$y}l22-46 22 46v20l14 28 6 82z", '#0A111A');
    }
    // the train that is not on the timetable, with its lamps off
    $o .= lma_r(-20, 214, 330, 108, '#141C27') . lma_r(-20, 214, 330, 10, '#2A3644') . lma_r(-20, 270, 330, 5, '#2A3644');
    foreach ([10, 78, 146, 214] as $i => $x) {
        $o .= lma_r($x, 234, 48, 28, $i === 2 ? '#1B2A33' : '#080C12') . ($i === 2 ? lma_c($x + 26, 250, 7, '#080C12') . lma_p('M' . ($x + 12) . ' 262q14-14 28 0z', '#080C12') : '');
    }
    $o .= lma_r(270, 232, 28, 90, '#0A0E14') . lma_c(32, 328, 12, '#05070B') . lma_c(76, 328, 12, '#05070B') . lma_c(236, 328, 12, '#05070B') . lma_c(280, 328, 12, '#05070B');
    // the building: concrete, no name
    $o .= lma_r(340, 70, 600, 264, '#3B444C') . lma_r(340, 70, 600, 14, '#57626B') . lma_r(326, 60, 628, 14, '#DDE5EA') . lma_p('M340 160h600M340 250h600M480 84V334M620 84V334M790 84V334', 'none', '#333B42', 3);
    $o .= lma_r(326, 52, 628, 10, '#EAF0F3');
    // the window
    $o .= lma_c(480, 214, 150, '#8CF0C8', "opacity='.07'") . lma_p('M400 262L340 372H640L560 262z', '#8CF0C8', '', 0, "opacity='.12'") . lma_r(394, 150, 172, 118, '#1A2026') . lma_r(404, 160, 152, 92, '#A9F2D3') . lma_r(404, 160, 152, 24, '#D7FBEA') . lma_p('M430 160v92M456 160v92M482 160v92M508 160v92M534 160v92', 'none', '#4F6B62', 3) . lma_r(384, 264, 192, 11, '#8A97A0') . lma_r(412, 278, 136, 32, '#1A2026') . lma_r(418, 284, 124, 20, '#57626B') . lma_r(464, 291, 32, 5, '#1A2026');
    $o .= lma_c(596, 238, 9, '#8A97A0') . lma_c(596, 234, 5, '#D9A441') . "<text x='480' y='138' class='sign' text-anchor='middle' fill='#C9D6DE'>WINDOW C</text>";
    $o .= lma_p('M514 252q-2-40 12-44 14 4 12 44z', '#4F8A78', '', 0, "opacity='.7'") . lma_c(526, 200, 9, '#4F8A78', "opacity='.7'");       // there is no clerk
    // the lockers, and the light over yours
    for ($i = 0; $i < 15; $i++) {
        $x = 648 + $i % 5 * 54;
        $y = 128 + intdiv($i, 5) * 64;
        $mine = $i === 7;
        $open = $mine && $in === 'ready';
        $o .= lma_r($x, $y, 48, 58, '#1A2026') . lma_r($x + 3, $y + 3, 42, 52, $open ? '#F6D78A' : '#64717B') . ($open ? lma_p('M' . ($x + 3) . ' ' . ($y + 3) . 'l-17-8v64l17-4z', '#8A97A0') . lma_p('M' . ($x + 12) . ' ' . ($y + 55) . 'v-24h24v24zM' . ($x + 24) . ' ' . ($y + 31) . 'v24M' . ($x + 12) . ' ' . ($y + 42) . 'h24', '#9C6B3A', '#4B321E', 2.500) : lma_p('M' . ($x + 11) . ' ' . ($y + 12) . 'h26M' . ($x + 11) . ' ' . ($y + 18) . 'h26', 'none', '#48535B', 3) . lma_c($x + 37, $y + 36, 3, '#1A2026'));
        $o .= $mine && $in !== null ? lma_c($x + 24, $y - 3, 10, $in === 'ready' ? '#8CF0C8' : '#EF4A3E', "opacity='.35'") . lma_c($x + 24, $y - 3, 4, $in === 'ready' ? '#8CF0C8' : '#EF4A3E') : '';
    }
    // platform, lamp, and a suitcase nobody has claimed
    $o .= lma_p('M0 330H1200V420H0z', '#1A222B') . lma_p('M0 330H1200V346H0z', '#C9D6DE') . lma_p('M0 346Q300 338 620 350T1200 344V420H0z', '#2B3641') . lma_p('M60 372h180M420 392h260M800 370h200', 'none', '#46545F', 5) . lma_p('M1010 346V120q0-26-26-26h-20', 'none', '#0A0E14', 9) . lma_p('M940 100h46l-8-14h-30z', '#0A0E14') . lma_c(963, 106, 8, '#26303A');
    $o .= lma_p('M700 378h66v46h-66zM720 378v-10h26v10', '#5A3A28', '#2A1A12', 4) . lma_r(712, 378, 7, 46, '#2A1A12') . lma_r(748, 378, 7, 46, '#2A1A12') . lma_man(596, 412, 142, '#04060A') . lma_strew(14, 14, [150, 352, 560, 412], fn (int $x, int $y): string => "<ellipse cx='{$x}' cy='{$y}' rx='7' ry='3' fill='#1A222B'/>");
    return $o . lma_snow(9, 110);
}

/** A stamp for a card: a postmark with the landmark's own picture. Not had yet: the space for one. */
function landmark_stamp(int $city, bool $have, int $size = 84): string
{
    $l = landmark_of($city);
    $icon = MCC_ICONS[$l['icon']];
    if (!$have) {
        return "<svg viewBox='0 0 80 80' width='{$size}' height='{$size}' aria-hidden='true' fill='none' stroke='#5E5A52' stroke-width='2'><circle cx='40' cy='40' r='34' stroke-dasharray='4 5'/><g transform='translate(25 25) scale(1.25)' stroke-width='1.500' stroke-linejoin='round' stroke-linecap='round' opacity='.6'><path d='{$icon}'/></g></svg>";
    }
    $ink = ['#8E2F2B', '#1F5B6B', '#5A3A7A', '#2F6440', '#8A4A1C'][$city % 5];
    $turn = [-9, 6, -4, 11, -13, 3, 8][$city % 7];
    $marks = '';
    for ($i = 0; $i < 24; $i++) {                                              // a ring of dashes, one or two of them short of ink
        $marks .= "<path d='M40 7.500v4' transform='rotate(" . $i * 15 . " 40 40)' opacity='" . (($i * 7 + $city) % 9 === 0 ? '.25' : '1') . "'/>";
    }
    return "<svg viewBox='0 0 80 80' width='{$size}' height='{$size}' aria-hidden='true' fill='none' stroke='{$ink}'><g transform='rotate({$turn} 40 40)'><circle cx='40' cy='40' r='35' stroke-width='3'/><circle cx='40' cy='40' r='27' stroke-width='1.500'/><g stroke-width='2'>{$marks}</g><g transform='translate(23.800 23.800) scale(1.350)' stroke-width='1.900' stroke-linejoin='round' stroke-linecap='round'><path d='{$icon}'/></g></g></svg>";
}
