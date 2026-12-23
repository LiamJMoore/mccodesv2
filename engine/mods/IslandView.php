<?php
declare(strict_types=1);

/**
 * An island, drawn: 1000 by 600, seen from the water. The outline, the hill, the trees and which way round it all lies
 * come from the island's own number; what stands on it comes from what has been built; the light from the hour.
 * No database is used, and nothing is stored.
 */
const MCC_ISLE_INK = [      // sea far, sea near, shallows, foam, sand, sand in shade, grass, grass in shade, tree, trunk, rock, wall, wall in shade, roof, lit
    'dawn' => ['#6D5F6E', '#3A4A60', '#5C7F88', '#E9D3C0', '#C9A987', '#9A7F6B', '#5E6F4E', '#46573F', '#334836', '#4A3A30', '#6A6068', '#D9C6B4', '#A68F84', '#7A4A40', '#FFD98A'],
    'day' => ['#6F9AA5', '#3F7686', '#7DB7B4', '#F4F1E4', '#E3D0A2', '#BFA97C', '#7C9A5C', '#5E7D4A', '#456A41', '#6B5236', '#8D8A80', '#F1EADA', '#C4B9A3', '#A5503F', '#F6EBCB'],
    'dusk' => ['#8A5540', '#33394E', '#5A6470', '#F0C49A', '#B98F6C', '#866650', '#4F5840', '#3A4433', '#28372C', '#3A2B24', '#54494C', '#C9A68A', '#8B6D60', '#64332C', '#FFC658'],
    'night' => ['#16222E', '#0C1A28', '#1D3B48', '#7F96A0', '#5B5A55', '#403F3F', '#26352C', '#1B2821', '#142019', '#1F1A17', '#2C3138', '#6D7178', '#42464E', '#33262A', '#F2C14E'],
];

const MCC_ISLE_DAY = ['#4B88A8', '#8DBBC6', '#E9DFC2', '', '', '', 0, '#FFF6DC'];              // the sky is cleaner out here than over a city

/** The outline at a size: 0 is the grass's edge. Points round the middle, joined smoothly. */
function island_outline(array $radii, float $grow, int $cx, int $cy): string
{
    $n = count($radii);
    $p = [];
    foreach ($radii as $i => $k) {
        $a = 2 * M_PI * $i / $n;
        $p[] = [$cx + cos($a) * (330 * $k + $grow * 1.5), $cy + sin($a) * (112 * $k + $grow)];
    }
    $mid = fn ($a, $b) => round(($a[0] + $b[0]) / 2) . ' ' . round(($a[1] + $b[1]) / 2);
    $d = 'M' . $mid($p[$n - 1], $p[0]);
    foreach ($p as $i => $q) {
        $d .= 'Q' . round($q[0]) . ' ' . round($q[1]) . ' ' . $mid($q, $p[($i + 1) % $n]);
    }
    return $d . 'z';
}

/**
 * $isle: 'seed' and the levels of MCC_ISLAND_PARTS. $plane: the aircraft standing on the strip, or ''.
 * $links: draw each plot as a link to its line on the page.
 */
function island_scene(array $isle, string $phase = 'night', string $plane = '', bool $links = false): string
{
    [$top, $mid, $low, , , , , $orb] = $phase === 'day' ? MCC_ISLE_DAY : MCC_ART_SKY[$phase];
    [$far, $near, $shoal, $foam, $sand, $sand2, $grass, $grass2, $tree, $trunk, $rock, $wall, $wall2, $roof, $lit] = MCC_ISLE_INK[$phase];
    $seed = (int)$isle['seed'];
    $r = art_random($seed * 53 + 11);
    $dark = $phase === 'night' || $phase === 'dusk';
    $has = fn (string $part): int => (int)($isle[$part] ?? 0);
    $box = fn (int $x, int $y, int $w, int $h, string $fill): string => "<rect x='{$x}' y='{$y}' width='{$w}' height='{$h}' fill='{$fill}'/>";
    $path = fn (string $d, string $fill): string => "<path d='{$d}' fill='{$fill}'/>";
    $line = fn (string $d, string $ink, float $w, string $more = ''): string => "<path d='{$d}' fill='none' stroke='{$ink}' stroke-width='{$w}' {$more}/>";
    $shade = fn (int $x, int $y, int $w, int $h): string => "<ellipse cx='{$x}' cy='{$y}' rx='{$w}' ry='{$h}' fill='#000' opacity='.2'/>";

    // sky and sea
    $o = "<defs><linearGradient id='is' x1='0' y1='0' x2='0' y2='1'><stop offset='0' stop-color='{$top}'/><stop offset='.6' stop-color='{$mid}'/><stop offset='1' stop-color='{$low}'/></linearGradient>"
        . "<linearGradient id='iw' x1='0' y1='0' x2='0' y2='1'><stop offset='0' stop-color='{$far}'/><stop offset='.5' stop-color='{$near}'/></linearGradient></defs>"
        . "<rect width='1000' height='212' fill='url(#is)'/><rect y='210' width='1000' height='390' fill='url(#iw)'/>";
    if ($phase === 'night' || $phase === 'dawn') {
        $s = '';
        for ($i = 0; $i < 70; $i++) {
            $s .= 'M' . $r(0, 1000) . ' ' . $r(0, 150) . 'h' . ($r(0, 5) === 0 ? '2.6' : '1.5');
        }
        $o .= $line($s, '#fff', 1.7, "opacity='.55'");
    }
    $ox = $r(0, 1) === 1 ? $r(120, 300) : $r(700, 880);
    $oy = match ($phase) { 'day' => 62, 'night' => 72, default => 176 };
    $o .= "<circle cx='{$ox}' cy='{$oy}' r='" . ($phase === 'night' ? 25 : 34) . "' fill='{$orb}'/>";
    $clouds = '';
    for ($i = 0; $i < 3; $i++) {
        [$x, $y, $w] = [$r(60, 940), $r(50, 150), $r(60, 130)];
        $clouds .= 'M' . ($x - $w) . " {$y}q" . intdiv($w, 3) . ' -16 ' . intdiv($w * 2, 3) . ' -10q' . intdiv($w, 3) . ' -18 ' . intdiv($w * 2, 3) . ' 0q' . intdiv($w, 2) . ' -4 ' . intdiv($w * 2, 3) . ' 10z';
    }
    $o .= "<path d='{$clouds}' fill='" . ($phase === 'day' ? '#F1EFE6' : $mid) . "' opacity='.75'/>";
    // the city on the horizon, a long way off
    $bx = $r(60, 860);
    $city = $spark = '';
    for ($x = $bx; $x < $bx + 130; $x += $w) {
        $w = $r(6, 14);
        $t = $r(5, 24);
        $city .= "M{$x} 211v-{$t}h{$w}v{$t}z";
        $spark .= $r(0, 2) > 0 ? 'M' . ($x + 3) . ' ' . (211 - intdiv($t, 2)) . 'h2' : '';
    }
    $o .= $path($city, $phase === 'day' ? '#7D8E90' : $top) . ($phase === 'day' ? '' : $line($spark, $lit, 2));
    // light on the water, then ripples
    $glint = '';
    for ($i = 0; $i < 16; $i++) {
        $gy = 218 + $i * 9;
        $gw = 8 + $i * 3 + $r(0, 22);
        $glint .= 'M' . ($ox - intdiv($gw, 2) + $r(-9, 9)) . " {$gy}h{$gw}";
    }
    $o .= $line($glint, $orb, 2.4, "opacity='.42' stroke-linecap='round'");
    $rip = '';
    for ($i = 0; $i < 46; $i++) {
        $ry = $r(226, 592);
        $rip .= 'M' . $r(0, 960) . " {$ry}q" . intdiv($ry, 24) . ' -4 ' . intdiv($ry, 12) . ' 0';
    }
    $o .= $line($rip, $foam, 1.5, "opacity='.2' stroke-linecap='round'");

    // the island. Everything on it is drawn for a jetty on the right, and turned round for half of them
    $o .= $r(0, 1) === 1 ? "<g transform='translate(1000 0) scale(-1 1)'>" : '<g>';
    $k = [];
    for ($i = 0; $i < 12; $i++) {
        $k[] = $r(90, 116) / 100;
    }
    [$cx, $cy] = [490, 398];
    $shape = fn (float $grow): string => island_outline($k, $grow, $cx, $cy);
    $o .= $path($shape(64), $shoal) . $line($shape(47), $foam, 2, "opacity='.35' stroke-dasharray='60 22 110 30'") . $path($shape(33), $foam) . $path($shape(29), $sand2) . $path($shape(25), $sand);
    // the hill stands behind; the grass runs up to it
    $hx = $r(330, 400);
    $ht = $r(118, 158);
    $o .= $path('M' . ($hx - 190) . ' 352Q' . ($hx - 120) . ' ' . ($ht + 70) . ' ' . ($hx - 50) . ' ' . ($ht + 22) . "Q{$hx} " . ($ht - 14) . ' ' . ($hx + 46) . ' ' . ($ht + 34) . 'Q' . ($hx + 96) . ' ' . ($ht + 96) . ' ' . ($hx + 210) . ' 336Q' . ($hx + 150) . ' 394 ' . ($hx + 10) . ' 394Q' . ($hx - 150) . ' 392 ' . ($hx - 190) . ' 352z', $grass2);
    $o .= $path('M' . ($hx + 4) . ' ' . ($ht + 6) . 'Q' . ($hx + 30) . ' ' . ($ht + 10) . ' ' . ($hx + 46) . ' ' . ($ht + 34) . 'Q' . ($hx + 96) . ' ' . ($ht + 96) . ' ' . ($hx + 210) . ' 336L' . ($hx + 60) . ' 340Q' . ($hx + 30) . ' ' . ($ht + 90) . ' ' . ($hx + 4) . ' ' . ($ht + 6) . 'z', $grass);
    $o .= $path($shape(0), $grass);
    $tuft = '';
    for ($i = 0; $i < 60; $i++) {
        $a = $r(0, 628) / 100;
        $d = $r(10, 92) / 100;
        $tuft .= 'M' . round($cx + cos($a) * 300 * $d) . ' ' . round($cy + sin($a) * 98 * $d) . 'l3 -6l3 6';
    }
    $o .= $line($tuft, $grass2, 1.6);

    $palm = function (int $x, int $y, float $s) use ($r, $tree, $trunk): string {
        $lean = $r(-14, 14);
        $o = "<g transform='translate({$x} {$y}) scale({$s})'><ellipse rx='17' ry='4' fill='#000' opacity='.2'/><path d='M-3 0Q" . ($lean - 4) . " -30 {$lean} -58l4 1Q" . ($lean + 5) . " -28 4 0z' fill='{$trunk}'/><path fill='{$tree}' d='";
        foreach ([[-34, 4], [-27, -17], [-6, -24], [18, -21], [33, -4], [27, 14], [-22, 17]] as [$dx, $dy]) {
            $o .= "M{$lean} -58q" . round($dx * 0.5) . ' ' . round($dy * 0.5 - 13) . " {$dx} {$dy}q" . round(-$dx * 0.6) . ' ' . round(-$dy * 0.5 - 3) . ' ' . (-$dx) . ' ' . (-$dy) . 'z';
        }
        return $o . "'/></g>";
    };
    $bush = fn (int $x, int $y, float $s): string => "<g transform='translate({$x} {$y}) scale({$s})'><ellipse cy='1' rx='21' ry='5' fill='#000' opacity='.2'/><path d='M-19 0q-7-13 5-17 2-15 15-13 13-3 14 11 13 3 6 19z' fill='{$tree}'/><path d='M2-30q13-2 13 11 13 3 6 19h-9q4-20-10-30z' fill='#000' opacity='.14'/></g>";
    $win = fn (int $x, int $y, int $w = 7, int $h = 9): string => $box($x, $y, $w, $h, $dark || $phase === 'dawn' ? $lit : '#5A7078');

    // trees on the hill, clear of the vault
    foreach ([[-120, 330], [-88, 300], [-52, 262], [-18, 232], [30, 238], [120, 322], [150, 338], [-150, 346]] as [$dx, $y]) {
        $o .= $bush($hx + $dx + $r(-8, 8), $y + $r(-5, 5), $r(75, 120) / 100);
    }

    // each part has its own plot. A plot with nothing on it is pegged out
    $plots = ['safe' => [$hx + 28, 268, 92, 72], 'airstrip' => [212, 330, 300, 46], 'guards' => [150, 372, 92, 62], 'house' => [588, 268, 170, 92], 'garden' => [540, 380, 150, 52], 'ground' => [262, 398, 236, 74], 'store' => [706, 356, 112, 62], 'jetty' => [770, 430, 190, 84],
        'pool' => [522, 332, 64, 42], 'shoot' => [560, 446, 156, 46], 'bar' => [424, 474, 104, 52], 'yacht' => [560, 492, 214, 100]];
    $draw = [];
    if (($n = $has('airstrip')) > 0) {
        $strip = 'M222 366L262 338H520L500 366z';
        $s = $path($strip, $n === 1 ? $sand2 : '#4A4B50') . ($n === 1 ? $line('M262 352H486', $sand, 3, "stroke-dasharray='16 14'") : $line('M256 352H494', '#E9E3CF', 3, "stroke-dasharray='22 16'"));
        if ($n === 2) {
            for ($x = 232; $x < 505; $x += 27) {
                $s .= "<circle cx='{$x}' cy='368' r='2.4' fill='{$lit}'/><circle cx='" . min(519, $x + 34) . "' cy='336' r='2' fill='{$lit}'/>";
            }
        }
        $s .= $line('M238 340v-34', $trunk, 3) . $path('M239 306l25 4v5l-25 5z', '#C9563F');
        if ($plane !== '') {
            $side = strtr(vehicle_side($plane === 'charter' ? 'kestrel' : $plane), ["class='r-body'" => "fill='" . ($dark ? '#B9BCC2' : '#F4F0E4') . "'", "class='r-lit'" => "fill='{$lit}'", "class='r-dark'" => "fill='#4A4D55'"]);
            $s .= $shade(318, 356, 44, 4) . "<g transform='translate(262 322) scale(.72)'>{$side}</g>";
        }
        $draw['airstrip'] = $s;
    }
    if (($n = $has('safe')) > 0) {
        [$x, $y] = [$hx + 74, 338];
        $w = 24 + $n * 5;
        $half = intdiv($w, 2);
        $my = $y - $half - 1;
        $s = $path('M' . ($x - $w - 14) . " {$y}q4 -" . ($w + 22) . ' ' . ($w + 12) . ' -' . ($w + 32) . 'q' . ($w + 6) . ' 0 ' . ($w + 16) . ' ' . ($w + 32) . 'z', $rock)
            . $path('M' . ($x - $half - 6) . " {$y}v-{$w}q" . ($half + 6) . ' -14 ' . (2 * $half + 12) . " 0v{$w}z", '#1A1B1F') . "<circle cx='{$x}' cy='{$my}' r='{$half}' fill='#7E838A'/><circle cx='{$x}' cy='{$my}' r='" . ($half - 5) . "' fill='#A9ADB1'/>";
        $s .= $line("M{$x} " . ($my - $half + 7) . 'v' . (2 * $half - 14) . 'M' . ($x - $half + 7) . " {$my}h" . (2 * $half - 14), '#4A4D55', 3) . "<circle cx='{$x}' cy='{$my}' r='" . (3 + $n) . "' fill='#D9A93A'/>";
        if ($n >= 3) {
            $s .= $box($x - $w - 8, $y - 34, 6, 34, $wall2) . $box($x + $w + 3, $y - 34, 6, 34, $wall2) . "<circle cx='" . ($x - $w - 5) . "' cy='" . ($y - 38) . "' r='4.5' fill='{$lit}'/><circle cx='" . ($x + $w + 6) . "' cy='" . ($y - 38) . "' r='4.5' fill='{$lit}'/>";
        }
        $draw['safe'] = $s;
    }
    if (($n = $has('guards')) > 0) {
        $s = $shade(204, 430, 42, 7) . $box(184, 398, 40, 30, $wall2) . $path('M178 400l26-15 26 15z', $roof) . $win(191, 407) . $box(207, 407, 9, 21, '#1A1B1F');
        $s .= "<path d='M236 428v-7h12l3-5 4 1v4l-3 2v5h-2v-4h-10v4z' fill='#2A2320'/>";                                     // the dog
        if ($n >= 2) {
            $s .= ($dark ? "<path d='M166 344L20 400l4 40z' fill='{$lit}' opacity='.13'/>" : '') . $line('M156 428l5-76M182 428l-5-76M157 410l22-26M181 410l-22-26', $trunk, 3.5) . $box(152, 336, 34, 18, $wall2) . $path('M147 337l22-13 22 13z', $roof) . $win(159, 340, 20, 7);
        }
        if ($n >= 3) {
            $s .= $line('M136 436h112M142 436v-13M160 438v-13M178 439v-13M196 440v-13M214 440v-13M232 439v-13', $trunk, 3) . $line('M136 428h112', $trunk, 1.6);
        }
        $draw['guards'] = $s;
    }
    if (($n = $has('house')) > 0) {
        if ($n === 1) {
            $s = $shade(672, 358, 60, 8) . $box(632, 318, 78, 38, $wall) . $box(690, 318, 20, 38, $wall2) . $path('M620 322l52-32 52 32z', $roof) . $box(662, 332, 14, 24, '#3A2B24') . $win(642, 330, 12, 11) . $win(685, 330, 12, 11);
        } elseif ($n === 2) {
            $s = $shade(674, 360, 86, 9) . $box(606, 306, 130, 50, $wall) . $box(706, 306, 30, 50, $wall2) . $path('M594 310l30-32h96l30 32z', $roof) . $box(664, 326, 16, 30, '#3A2B24') . $win(618, 320, 14, 14) . $win(642, 320, 14, 14) . $win(690, 320, 14, 14) . $win(715, 320, 12, 14)
                . $path('M590 338h168l6 7H584z', $wall2) . $line('M592 344v14M618 344v14M734 344v14M758 344v14', $wall, 4);
        } else {
            $s = $shade(676, 362, 98, 10) . $box(596, 308, 158, 50, $wall) . $box(724, 308, 30, 50, $wall2) . $box(624, 268, 104, 42, $wall) . $box(708, 268, 20, 42, $wall2) . $box(588, 303, 174, 7, $roof) . $box(616, 262, 120, 7, $roof);
            for ($x = 604; $x < 716; $x += 24) {
                $s .= $win($x, 316, 20, 34);
            }
            $s .= $win(632, 276, 32, 26) . $win(669, 276, 32, 26) . $win(730, 320, 16, 16) . $line('M624 300h104', $wall2, 2) . $path('M610 362h84l10 10H598z', $dark ? '#2F6C7C' : '#79C3C9') . $line('M610 362h84l10 10H598z', $wall, 2);
        }
        $draw['house'] = $s;
    }
    if (($n = $has('garden')) > 0) {
        $lemon = fn (int $x, int $y): string => $bush($x, $y, 0.95) . "<circle cx='" . ($x - 8) . "' cy='" . ($y - 14) . "' r='2.6' fill='#E8C24A'/><circle cx='" . ($x + 6) . "' cy='" . ($y - 18) . "' r='2.6' fill='#E8C24A'/><circle cx='" . ($x + 2) . "' cy='" . ($y - 8) . "' r='2.6' fill='#E8C24A'/>";
        $s = $lemon(548, 392);
        foreach (array_slice([[556, 398], [566, 410], [576, 422]], 0, $n) as [$x, $y]) {
            $s .= $path("M{$x} {$y}h84l6 7h-86z", '#5A4432');
            for ($i = 0; $i < 7; $i++) {
                $s .= "<circle cx='" . ($x + 8 + $i * 12) . "' cy='" . ($y + 1) . "' r='5' fill='{$tree}'/>" . ($i % 2 ? '' : "<circle cx='" . ($x + 9 + $i * 12) . "' cy='" . ($y - 2) . "' r='1.8' fill='" . ($y === 410 ? '#D8604A' : '#E8C24A') . "'/>");
            }
        }
        if ($n >= 2) {
            $s .= $box(664, 396, 12, 14, $wall) . $path('M662 397h16l-3-5h-10z', $roof) . $box(680, 402, 12, 14, $wall) . $path('M678 403h16l-3-5h-10z', $roof);
        }
        $draw['garden'] = $s . ($n >= 3 ? $lemon(596, 442) . $lemon(634, 446) . $lemon(672, 440) : '');
    }
    if (($n = $has('ground')) > 0) {
        $s = $n >= 3 ? "<ellipse cx='380' cy='438' rx='120' ry='35' fill='#A5533C'/><ellipse cx='380' cy='438' rx='113' ry='31' fill='none' stroke='{$wall}' stroke-width='1.5' opacity='.7'/><ellipse cx='380' cy='438' rx='101' ry='26' fill='{$grass}'/>" : "<ellipse cx='380' cy='438' rx='84' ry='24' fill='{$sand2}'/>";
        $s .= $line('M318 442v-34M350 442v-34M316 409h36', $trunk, 3.5) . $line('M326 409l0 8h16v-8', $wall, 1.6);                      // the bar
        $s .= $line('M414 446v-44h18v7', $trunk, 3.5) . $path('M427 409h10v24q-5 5-10 0z', '#8E3B30');                                    // the bag
        if ($n >= 2) {
            $s .= $path('M356 448l12-17h42l10 17z', $wall) . $line('M356 448v-21M420 448v-21M368 431v-20M410 431v-20', $trunk, 3) . $line('M356 436h64M356 429h64M368 418h42M368 424h42', '#C9563F', 1.6);
        }
        if ($n >= 4) {
            $s .= $shade(292, 418, 32, 5) . $box(266, 390, 52, 27, $wall) . $path('M260 392h64l-9-13h-46z', $roof) . $win(273, 398, 10, 9) . $win(300, 398, 10, 9) . $box(287, 399, 9, 18, '#3A2B24') . $line('M292 380v-24', $trunk, 2) . $path('M293 356h20l-5 5 5 5h-20z', '#D9A93A');
        }
        $draw['ground'] = $s;
    }
    if (($n = $has('store')) > 0) {
        $shed = fn (int $x, int $y): string => $shade($x + 28, $y + 1, 34, 6) . $box($x, $y - 32, 56, 32, $wall2) . $path('M' . ($x - 4) . ' ' . ($y - 30) . 'q32 -24 64 0z', $roof) . $box($x + 14, $y - 23, 28, 23, '#2A2320') . $line('M' . ($x + 14) . ' ' . ($y - 15) . 'h28M' . ($x + 14) . ' ' . ($y - 8) . 'h28', $wall2, 1.5) . $win($x + 23, $y - 36, 10, 5);
        $draw['store'] = ($n >= 3 ? $shed(758, 384) : '') . ($n >= 2 ? $shed(696, 392) : '') . $shed(732, 416) . $box(794, 408, 11, 9, '#8A6A42') . $box(803, 410, 11, 9, '#75582F') . $box(797, 400, 11, 9, '#9C7A4C');
    }
    if (($n = $has('jetty')) > 0) {
        $s = $line('M800 452v18M832 464v19M864 475v20M896 487v21M926 498v20', $trunk, 5) . $path('M776 440l20-10 142 53-18 11z', '#8A6A46') . $path('M776 440l144 54v5l-144-53z', '#5C452D') . $line('M796 442l18-9M818 450l18-9M840 459l18-9M862 467l18-9M884 475l18-9M906 484l17-10', '#5C452D', 1.8);
        $s .= $line('M922 486v-26', $trunk, 3) . "<circle cx='922' cy='457' r='5' fill='{$lit}'/>";
        $s .= $n === 1 ? $path('M838 502h54q-6 14-14 14h-28q-9-2-12-14z', $wall) . $box(858, 497, 9, 6, $roof)
            : $path('M826 512h92q-8 20-22 20h-50q-14-2-20-20z', $wall) . $path('M826 512h92l-2 5h-88z', $roof) . $path('M850 512v-14h30l9 14z', $wall2) . $win(855, 501, 10, 8) . $win(869, 501, 9, 8)
                . $shade(796, 432, 30, 5) . $box(768, 402, 42, 28, $wall) . $path('M762 405l27-20 27 20z', $roof) . $box(780, 412, 18, 18, '#1A2A34');
        $draw['jetty'] = $s;
    }
    if (($n = $has('pool')) > 0) {
        $water = $dark ? '#2F6C7C' : '#79C3C9';
        $s = $n === 1 ? "<ellipse cx='554' cy='354' rx='25' ry='11' fill='{$wall}'/><ellipse cx='554' cy='354' rx='21' ry='8' fill='{$water}'/>" . $line('M543 352q5 -3 10 0t10 0', $wall, 1.2, "opacity='.7'")
            : $path('M534 340h48l6 30h-62z', $wall) . $path('M537 343h42l5 24h-54z', $water) . $line('M541 351q6 -3 12 0t12 0 12 0M538 359q6 -3 12 0t12 0 12 0', $wall, 1.2, "opacity='.7'") . $line('M576 372v-13h-13', $wall2, 3) . $line('M530 366v-9h6v9M530 361h6', $trunk, 1.6);
        $draw['pool'] = $s . $line('M528 340v-15', $trunk, 1.8) . $path('M516 328q12 -13 24 0z', '#C9563F') . $path('M524 328q4 -13 8 0z', $wall);
    }
    if (($n = $has('shoot')) > 0) {
        $s = $path('M694 484l5 -26q7 -8 13 0l4 26z', $sand2) . $path('M704 484l2 -29q4 -1 6 3l4 26z', '#0002');
        foreach ([[674, 459], [693, 466], [676, 478]] as [$x, $y]) {
            $s .= $line("M{$x} " . ($y + 7) . 'v5', $trunk, 2) . "<circle cx='{$x}' cy='{$y}' r='6' fill='#F1EADA'/><circle cx='{$x}' cy='{$y}' r='3.6' fill='#C9563F'/><circle cx='{$x}' cy='{$y}' r='1.3' fill='#F1EADA'/>";
        }
        $s .= $n === 2 ? $line('M664 470h22M666 489h22', $trunk, 1.4) : '';
        $s .= $line('M592 466h90M588 484h92', $foam, 1.2, "stroke-dasharray='3 6' opacity='.55'") . $box(566, 470, 26, 10, '#6B4A30') . $line('M568 480v9M590 480v9', $trunk, 2.5) . ($n === 2 ? $line('M564 470v-20M594 470v-20', $trunk, 2.5) . $path('M558 452l21 -12 21 12z', $roof) : '') . $line('M574 468h14', '#1A1B1F', 2.4);
        $draw['shoot'] = $s;
    }
    if (($n = $has('bar')) > 0) {
        $wide = $n === 2 ? 34 : 24;
        $x = 474;
        $s = $shade($x, 517, $wide + 8, 5) . $line('M' . ($x - $wide + 3) . ' 516v-25M' . ($x + $wide - 3) . ' 516v-25', $trunk, 3) . $box($x - $wide + 6, 494, 2 * $wide - 12, 12, '#2A2320');
        for ($b = $x - $wide + 10; $b < $x + $wide - 10; $b += 7) {
            $s .= $box($b, 497, 3, 8, ($b & 1) ? '#7FA06A' : '#D9A93A');
        }
        $s .= $box($x - $wide, 505, 2 * $wide, 12, '#8A5A36') . $box($x - $wide - 2, 503, 2 * $wide + 4, 3, '#C08A54') . $path('M' . ($x - $wide - 9) . ' 494q' . ($wide + 9) . ' -34 ' . (2 * $wide + 18) . ' 0l-5 3 -5 -3 -5 3 -5 -3 -5 3H' . ($x - $wide + 6) . 'l-5 -3 -5 3z', '#C7A25A') . $line('M' . ($x - $wide + 2) . ' 490l' . ($wide - 4) . ' -11M' . ($x + $wide - 2) . ' 490l' . (4 - $wide) . ' -11', '#8E6C34', 1.4);
        for ($b = 0; $b < 3 + $n; $b++) {
            $q = $x - $wide + 6 + $b * intdiv(2 * $wide - 12, 2 + $n);
            $s .= $line("M{$q} 523v-7", $trunk, 1.8) . $box($q - 4, 514, 8, 3, $roof);
        }
        if ($n === 2) {
            $s .= $line('M426 524v-34q48 14 96 0v34', $trunk, 1.6);
            foreach ([436, 512] as $q) {
                $s .= "<circle cx='{$q}' cy='496' r='3.6' fill='{$lit}'/>" . ($dark ? "<circle cx='{$q}' cy='496' r='11' fill='{$lit}' opacity='.2'/>" : '');
            }
        }
        $draw['bar'] = $s;
    }
    if (($n = $has('yacht')) > 0) {
        [$x0, $x1] = [[620, 730], [596, 748], [566, 772]][$n - 1];
        $s = $path('M' . ($x0 + 6) . ' 584h' . ($x1 - $x0 - 4) . 'l-8 5H' . ($x0 + 16) . 'z', '#0003') . $path("M{$x0} 566H{$x1}q-6 18 -24 18H" . ($x0 + 18) . "q-14 -3 -18 -18z", $n === 3 ? '#20303E' : $wall) . $path("M{$x0} 566H{$x1}l-2 4H" . ($x0 + 1) . 'z', '#D9A93A')
            . $path('M' . ($x0 + 24) . ' 566l5 -9h' . ($x1 - $x0 - 66) . 'l12 9z', $wall);
        for ($q = $x0 + 34; $q < $x1 - 44; $q += 13) {
            $s .= $win($q, 559, 7, 4);
        }
        $sails = $dark ? '#B9A99A' : '#FBF6E8';
        foreach (array_slice([[0.52, 74], [0.27, 58], [0.76, 54]], 0, $n) as [$at, $tall]) {
            $mx = (int)round($x0 + ($x1 - $x0) * $at);
            $reach = $n === 1 ? 40 : 28;
            $s .= $line("M{$mx} 558v-{$tall}", $trunk, 2.6) . $path('M' . ($mx + 3) . ' ' . (562 - $tall) . "q{$reach} " . intdiv($tall, 3) . ' ' . ($reach - 4) . ' ' . ($tall - 14) . "h-" . ($reach - 4) . 'z', $sails) . $path('M' . ($mx - 3) . ' ' . (568 - $tall) . 'q-18 ' . intdiv($tall, 2) . ' -' . ($reach - 9) . ' ' . ($tall - 22) . 'h' . ($reach - 9) . 'z', $wall2);
        }
        $draw['yacht'] = $s . $path('M' . $x1 . ' 566v-14l14 4 -14 5z', '#C9563F');
    }
    // paths between what stands, under it all
    if ($has('jetty') > 0) {
        $o .= $line('M786 436Q720 420 690 372' . ($has('ground') > 0 ? 'M700 420Q600 446 500 440' : '') . ($has('guards') > 0 ? 'M262 440Q240 444 214 432' : ''), $sand2, 7, "stroke-linecap='round' opacity='.75'");
    }
    foreach ($plots as $part => [$x, $y, $w, $h]) {
        $in = $draw[$part] ?? '';
        $extra = isset(MCC_ISLAND_LUXURIES[$part]);
        if ($in === '' && $extra) {
            continue;                              // what is only for pleasure is not pegged out: the plan shows what the place needs
        }
        if ($in === '' && $links) {
            $in = $part === 'jetty' ? $line('M784 442l140 52', $foam, 2.5, "stroke-dasharray='5 8' opacity='.7'") : $line('M' . ($x + 14) . ' ' . ($y + 8) . 'H' . ($x + $w - 10) . 'L' . ($x + $w - 22) . ' ' . ($y + $h - 8) . "H{$x}z", $foam, 1.8, "stroke-dasharray='4 7' opacity='.55'");
        }
        $o .= $links ? "<a href='#p-{$part}' aria-label='" . (MCC_ISLAND_PARTS + MCC_ISLAND_LUXURIES)[$part][0] . "'><title>" . (MCC_ISLAND_PARTS + MCC_ISLAND_LUXURIES)[$part][0] . "</title>{$in}<rect class='plot' x='{$x}' y='{$y}' width='{$w}' height='{$h}' rx='6'/></a>" : $in;
    }
    // palms along the front, where nothing is built
    foreach ([[232, 476], [300, 497], [458, 505], [520, 492], [610, 494], [702, 472], [180, 452], [846, 402]] as $i => [$x, $y]) {
        if ($i < 3 || $r(0, 3) > 0) {
            $p = $palm($x + $r(-14, 14), $y + $r(-5, 5), $r(80, 125) / 100);
            $o .= ($i === 2 || $i === 3) && $has('bar') > 0 || $i === 4 && $has('shoot') > 0 || $i === 5 && $has('shoot') > 0 ? '' : $p;       // drawn first all the same, so the rest of the picture stays where it was
        }
    }
    $o .= '</g>';
    return "<svg class='isle-art' xmlns='http://www.w3.org/2000/svg' viewBox='0 0 1000 600'" . ($links ? '' : " aria-hidden='true'") . " preserveAspectRatio='xMidYMid slice'>{$o}</svg>";
}

/** The view from the beach, for the strip along the top of the page while the player is there: 1600 by 420. */
function island_beach(int $seed, string $phase): string
{
    [$top, $mid, $low, , , , , $orb] = $phase === 'day' ? MCC_ISLE_DAY : MCC_ART_SKY[$phase];
    $ink = MCC_ISLE_INK[$phase];
    $r = art_random($seed * 71 + 5);
    $o = "<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 1600 420' preserveAspectRatio='xMidYMax slice'><defs><linearGradient id='s' x1='0' y1='0' x2='0' y2='1'><stop offset='0' stop-color='{$top}'/><stop offset='.62' stop-color='{$mid}'/><stop offset='1' stop-color='{$low}'/></linearGradient></defs><rect width='1600' height='420' fill='url(#s)'/>";
    if ($phase === 'night' || $phase === 'dawn') {
        $s = '';
        for ($i = 0; $i < 90; $i++) {
            $s .= 'M' . $r(0, 1600) . ' ' . $r(0, 220) . 'h' . ($r(0, 4) === 0 ? '2.6' : '1.5');
        }
        $o .= "<path d='{$s}' stroke='#fff' stroke-width='1.7' opacity='.5'/>";
    }
    $x = $r(820, 1250);
    $o .= "<circle cx='{$x}' cy='" . ($phase === 'day' ? 90 : ($phase === 'night' ? 120 : 238)) . "' r='38' fill='{$orb}'/><path d='M0 262H1600V420H0z' fill='{$ink[1]}'/><path d='M0 262H1600V290H0z' fill='{$ink[0]}'/>";
    $g = '';
    for ($i = 0; $i < 12; $i++) {
        $w = 20 + $i * 7 + $r(0, 40);
        $g .= 'M' . ($x - intdiv($w, 2) + $r(-12, 12)) . ' ' . (270 + $i * 9) . "h{$w}";
    }
    $o .= "<path d='{$g}' stroke='{$orb}' stroke-width='3' opacity='.45' stroke-linecap='round'/><path d='M0 372Q400 338 800 366T1600 350V420H0z' fill='{$ink[3]}' opacity='.7'/><path d='M0 380Q400 346 800 374T1600 358V420H0z' fill='{$ink[4]}'/>";
    foreach ([[90, 1.9], [215, 1.4], [1440, 2.0], [1545, 1.5]] as [$px, $s]) {
        $lean = $r(10, 34) * ($px < 800 ? 1 : -1);
        $o .= "<g transform='translate({$px} 400) scale({$s})' fill='" . ($phase === 'day' ? $ink[8] : '#0B0E10') . "'><path d='M-4 0Q0 -60 {$lean} -118l5 1Q8 -58 5 0z'/><path d='";
        foreach ([[-58, 10], [-46, -24], [-12, -38], [28, -34], [56, -8], [46, 22], [-36, 28]] as [$dx, $dy]) {
            $o .= "M{$lean} -118q" . round($dx * 0.5) . ' ' . round($dy * 0.5 - 20) . " {$dx} {$dy}q" . round(-$dx * 0.6) . ' ' . round(-$dy * 0.5 - 4) . ' ' . (-$dx) . ' ' . (-$dy) . 'z';
        }
        $o .= "'/></g>";
    }
    return $o . '</svg>';
}

function island_beach_url(int $seed): string
{
    return "art.php?k=isle&amp;id={$seed}&amp;p=" . art_phase();
}
