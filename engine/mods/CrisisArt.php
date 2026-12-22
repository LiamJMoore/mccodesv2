<?php
declare(strict_types=1);

/**
 * LMCodes: the wall maps of the great events (engine/mods/Crisis.php), 800 by 460, and what people keep from them.
 *
 * Each map is its own drawing and answers to how things stand: the water is as high as the flood is bad, the lamps in
 * the power cut come on as the work is done, the ships in the harbour burn or change flags. crisis_map() is given
 *     'good'    how much of the work of this phase is done, 0 to 1        'phase'  1 to 3
 *     'branch'  'a', 'b' or ''                                            'ending' 'a', 'b', 'hard', 'lost' or ''
 * and nothing is stored. The pins are not part of the drawing: engine/mods/CrisisView.php lays them on top.
 */
const MCC_CRISIS_INK = ['night' => '#0D1014', 'land' => '#1A1B1F', 'land2' => '#25262B', 'edge' => '#3A3B41', 'sea' => '#10202B', 'sea2' => '#1A3140', 'foam' => '#4C7F9C', 'lamp' => '#E3B53A', 'dim' => '#6F5320', 'bone' => '#D9CDB0', 'red' => '#C8413A', 'green' => '#3F8F68'];

function crisis_map(string $what, array $s): string
{
    $s += ['good' => 0.0, 'phase' => 1, 'branch' => '', 'ending' => ''];
    $draw = "crisis_map_{$what}";
    return "<svg class='cr-art' viewBox='0 0 800 460' aria-hidden='true' focusable='false'>" . $draw($s, MCC_CRISIS_INK) . '</svg>';
}

/** City blocks in a grid, seen from above, with a few of them missing. $skip(x, y) leaves one out; $fill(x, y) colours it. */
function crisis_blocks(int $seed, array $box, int $w, int $h, callable $fill, ?callable $skip = null): string
{
    [$x0, $y0, $x1, $y1] = $box;
    $r = art_random($seed);
    $by = [];
    for ($y = $y0; $y + $h <= $y1; $y += $h + 9) {
        for ($x = $x0; $x < $x1; $x += $bw + 7) {
            $bw = $r(intdiv($w * 2, 3), intdiv($w * 4, 3));
            $gap = $r(0, 9);
            if ($x + $bw > $x1 || $gap === 0 || ($skip !== null && $skip($x + $bw / 2, $y + $h / 2))) {
                continue;
            }
            $by[$fill($x + $bw / 2, $y + $h / 2)][] = $gap < 3 ? "M{$x} {$y}h{$bw}v" . intdiv($h, 2) . 'h-' . intdiv($bw, 2) . 'v' . ($h - intdiv($h, 2)) . 'H' . $x . 'z' : "M{$x} {$y}h{$bw}v{$h}H{$x}z";
        }
    }
    $out = '';
    foreach ($by as $colour => $d) {
        $out .= "<path d='" . implode('', $d) . "' fill='{$colour}'/>";
    }
    return $out;
}

/** A row of houses standing on $y, seen from the street, with $lit in a hundred of the windows lit. */
function crisis_row(int $seed, int $x, int $to, int $y, array $tall, string $wall, int $lit, bool $gables = true, string $lamp = '#E3B53A'): string
{
    $r = art_random($seed);
    $body = $dark = $on = '';
    for (; $x < $to; $x += $w) {
        $w = min($r(34, 58), max(20, $to - $x));
        $h = $r($tall[0], $tall[1]);
        $t = $y - $h;
        $roof = $gables ? $r(0, 2) : 3;
        $m = $x + $w / 2;
        $body .= match ($roof) {
            0 => "M{$x} {$y}V{$t}L{$m} " . ($t - 20) . 'L' . ($x + $w - 2) . " {$t}V{$y}z",
            1 => "M{$x} {$y}V{$t}h6v-9h6v-9h" . ($w - 26) . "v9h6v9h6V{$y}z",
            2 => "M{$x} {$y}V{$t}l8 -14h" . ($w - 18) . "l8 14V{$y}zM" . ($x + 9) . ' ' . ($t - 6) . 'v-18h6v18z',
            default => "M{$x} {$y}V{$t}h" . ($w - 2) . "V{$y}z",
        };
        for ($wy = $t + 9; $wy < $y - 14; $wy += 17) {
            for ($wx = $x + 7; $wx < $x + $w - 11; $wx += 12) {
                if ($r(1, 100) <= $lit) {
                    $on .= "M{$wx} {$wy}h5v8h-5z";
                } else {
                    $dark .= "M{$wx} {$wy}h5v8h-5z";
                }
            }
        }
    }
    return "<path d='{$body}' fill='{$wall}'/><path d='{$dark}' fill='#000' opacity='.35'/><path d='{$on}' fill='{$lamp}'/>";
}

/** Ripples: short dashes over a stretch of water. */
function crisis_ripples(int $seed, array $box, int $n, string $colour): string
{
    $r = art_random($seed);
    $d = '';
    for ($i = 0; $i < $n; $i++) {
        $d .= 'M' . $r($box[0], $box[2]) . ' ' . $r($box[1], $box[3]) . 'h' . $r(8, 30);
    }
    return "<path d='{$d}' stroke='{$colour}' stroke-width='1.5' opacity='.5'/>";
}

/** The Corvane ships and the quay, from the air. */
function crisis_map_landing(array $s, array $c): string
{
    $won = $s['ending'] === 'a' || $s['ending'] === 'b';
    $o = "<rect width='800' height='460' fill='{$c['sea']}'/>" . crisis_ripples(11, [10, 215, 780, 450], 90, $c['sea2']);
    // the land, the quay and three piers
    $o .= "<path d='M0 0H800V176L742 184 700 172H648V262H566V180H476V246H402V184H318V270H246V196L196 206 176 252H40L0 238z' fill='{$c['land']}' stroke='{$c['edge']}' stroke-width='3'/>";
    $o .= crisis_blocks(41, [12, 10, 790, 168], 46, 22, fn ($x, $y) => ($x * 7 + $y) % 5 < 2 ? '#2B2C32' : $c['land2'], fn ($x, $y) => abs($y - 88 - $x / 30) < 11 || ($x > 184 && $x < 246 && $y > 96) || ($x > 440 && $x < 512 && $y > 122));
    $o .= "<path d='M0 86L800 113' stroke='{$c['edge']}' stroke-width='7'/><path d='M0 86L800 113' stroke='{$c['dim']}' stroke-width='1.5' stroke-dasharray='10 9'/>";
    $o .= "<path d='M186 100h60v36h-60z' fill='#5B4A2A'/><path d='M190 104h52M190 112h52M190 120h52M190 128h52' stroke='{$c['land']}' stroke-width='2'/><path d='M444 128h64v34h-64z' fill='#454650'/><path d='M476 118l36 12h-72z' fill='#5C5D68'/><path d='M62 188h84v40H62z' fill='#33505F'/><path d='M62 188l84 40M146 188l-84 40' stroke='{$c['sea']}' stroke-width='2'/>";
    foreach ([[260, 200], [416, 190], [580, 186]] as [$x, $y]) {
        $o .= "<path d='M{$x} {$y}h44v54h-44z' fill='none' stroke='{$c['edge']}' stroke-width='2' stroke-dasharray='5 5'/><path d='M" . ($x + 10) . ' ' . ($y + 8) . 'h9v9h-9zm16 6h9v9h-9zm-12 20h13v9h-13z' . "' fill='{$c['dim']}'/>";
    }
    // the breakwater and its light
    $o .= "<path d='M800 296L716 312 694 330' stroke='{$c['edge']}' stroke-width='14' fill='none'/><path d='M520 460L572 424' stroke='{$c['edge']}' stroke-width='14'/>";
    if ($s['good'] > .33 || $won || $s['phase'] > 1) {
        $o .= "<path class='cr-beam' d='M700 318L330 458 520 470z' fill='{$c['lamp']}' opacity='.13'/>";
    }
    $o .= "<circle cx='700' cy='318' r='11' fill='{$c['bone']}'/><circle cx='700' cy='318' r='5' fill='{$c['red']}'/>";
    // six ships
    $down = $s['ending'] === 'a' ? 6 : ($s['branch'] === 'a' ? (int)floor($s['good'] * 5) : ($s['ending'] === 'hard' ? 5 : 0));
    $kind = $s['ending'] === 'b' || ($s['branch'] === 'b' && $s['good'] > .6);
    foreach ([[420, 372, -8, 1.35], [196, 352, 12, 1], [318, 410, 4, 1], [92, 318, 20, .9], [556, 338, -20, 1], [250, 300, -4, .8]] as $i => [$x, $y, $a, $z]) {
        $sunk = $s['ending'] === 'hard' ? $i < 5 : ($down === 6 || ($i > 0 && $i <= $down));
        $o .= "<g transform='translate({$x} {$y}) rotate({$a}) scale({$z})'>" . ($sunk
            ? ($s['ending'] === 'hard' ? '' : "<ellipse rx='46' ry='13' fill='none' stroke='{$c['foam']}' stroke-width='1.500' opacity='.5'/><path d='M-14 2l7 -30M16 3l-2 -26M-13 -8l12 3' stroke='{$c['bone']}' stroke-width='3'/>" . ($s['ending'] === '' ? "<path d='M-6 0q-14 -20 2 -34 0 14 9 18 6 -8 3 -16 18 16 6 32z' fill='{$c['red']}'/><path d='M0 0q-6 -10 2 -17 2 8 8 10 0 5 -3 7z' fill='{$c['lamp']}'/>" : ''))
            : "<path d='M-52 0Q-44 -13 -26 -13H34L54 0 34 13H-26Q-44 13 -52 0z' fill='#050608' stroke='" . ($kind ? $c['lamp'] : '#5B5D66') . "' stroke-width='2'/><path d='M-30 -7h16V7h-16zM8 -7h20V7H8z' fill='#23252B'/><circle cx='-4' r='5' fill='#3A3B41'/><circle cx='46' r='3' fill='" . ($kind ? $c['lamp'] : $c['red']) . "'/><circle cx='-46' r='3' fill='" . ($kind ? $c['lamp'] : $c['red']) . "'/>") . '</g>';
    }
    if ($s['ending'] === 'lost') {
        foreach ([40, 160, 290, 420, 520, 610, 740] as $x) {
            $o .= "<path d='M{$x} 176v-34' stroke='{$c['bone']}' stroke-width='2.500'/><path d='M{$x} 142l26 7-26 9z' fill='#050608' stroke='{$c['red']}'/>";
        }
    }
    return $o;
}

/** The Old Town cut through like a cake: the river, the wall, the streets, the hill, and what is under them. */
function crisis_map_flood(array $s, array $c): string
{
    $wet = match ($s['ending']) { 'a' => 0.0, 'b' => 0.0, 'hard' => .3, 'lost' => 1.0, default => ($s['phase'] === 1 ? .45 : ($s['branch'] === 'b' ? .7 : .8)) + (1 - $s['good']) * .25 - ($s['branch'] === 'b' ? .5 * $s['good'] : 0) };
    $deep = $s['ending'] === 'b' ? 1.0 : ($s['branch'] === 'b' ? $s['good'] : 0.0);
    $y = (int)round(322 - 74 * $wet);
    $river = (int)round(min(262, $s['ending'] === '' ? 256 : ($s['ending'] === 'lost' ? 248 : 292)));
    $o = "<rect width='800' height='460' fill='#12161D'/><circle cx='602' cy='62' r='26' fill='#C9C1A6' opacity='.35'/><path d='M0 40q90 -26 180 0t190 -6 170 10 260 -14V0H0z' fill='#0B0E13'/>";
    $r = art_random(7);
    $rain = '';
    for ($i = 0; $i < ($s['ending'] === '' ? 110 : 0); $i++) {
        $x = $r(0, 800);
        $t = $r(20, 260);
        $rain .= "M{$x} {$t}l-5 17";
    }
    $o .= "<path class='cr-rain' d='{$rain}' stroke='#5D7F93' stroke-width='1.2' opacity='.45'/>";
    $o .= crisis_row(21, 210, 600, 300, [60, 110], '#1B2027', 5);
    // the hill with the brewery, the ground, and the tower
    $o .= "<path d='M560 322Q640 200 800 176V460H560z' fill='#23262A'/><path d='M656 204v-70h44v52l60 -8v14l-104 26z' fill='#31343A'/><path d='M664 134v-42h10v42zM682 134v-54h10v54z' fill='#31343A'/><path d='M664 146h8v10h-8zm16 0h8v10h-8zm0 18h8v10h-8z' fill='{$c['lamp']}'/>";
    $o .= "<path d='M456 322V146h34v176z' fill='#2B2F36'/><path d='M450 146h46L473 96z' fill='#3A3F48'/><path d='M465 158h16v22h-16z' fill='#0D1014'/><circle cx='473' cy='168' r='6' fill='{$c['lamp']}'/>";
    $o .= crisis_row(33, 196, 450, 322, [48, 92], '#2A2E35', $s['ending'] === 'lost' ? 4 : 26) . crisis_row(35, 498, 590, 322, [44, 70], '#2A2E35', 24);
    $o .= "<path d='M622 262h66v-34h-66z' fill='#414650'/><path d='M630 228v-22h9v22zM622 262h66v5h-66z' fill='#5A606C'/><circle cx='655' cy='246' r='10' fill='none' stroke='{$c['lamp']}' stroke-width='3'/><path d='M655 236v20M645 246h20' stroke='{$c['lamp']}' stroke-width='2'/>";
    $o .= "<path d='M130 322H800V460H0V400L130 380z' fill='#1C1A19'/><path d='M0 356h120v104H0z' fill='#1C1A19'/>";
    // under the street: the tunnels and the sluice
    $o .= "<path d='M200 424V398a26 26 0 0126 -26H560a26 26 0 0126 26v26z' fill='#0A0A0B'/><path d='M200 416H586' stroke='#4A4038' stroke-width='3'/>";
    for ($x = 226; $x < 580; $x += 44) {
        $o .= "<path d='M{$x} 416v-20a14 14 0 0128 0v20' fill='none' stroke='#3A332D' stroke-width='3'/>";
    }
    if ($deep > 0) {
        $h = (int)round(44 * $deep);
        $o .= "<path d='M200 " . (424 - $h) . "H586V424H200z' fill='#2C6076' opacity='.85'/>";
    }
    $o .= "<path d='M622 322v34q0 40 -36 52' fill='none' stroke='#0A0A0B' stroke-width='20'/>" . ($deep > 0 ? "<path d='M622 322v34q0 40 -36 52' fill='none' stroke='#2C6076' stroke-width='14'/>" : '') . "<circle cx='640' cy='342' r='15' fill='none' stroke='{$c['dim']}' stroke-width='4'/><path d='M640 327v30M625 342h30' stroke='{$c['dim']}' stroke-width='3'/>";
    // the river, over the wall or not, and the street under it
    $o .= "<path d='M0 {$river}q34 -7 68 0t70 0V384H0z' fill='#2C6076'/>" . crisis_ripples(5, [4, $river + 8, 110, 370], 16, $c['foam']);
    $top = $s['ending'] === 'lost' ? 292 : 270 - ($s['branch'] === 'a' ? 12 : 0);
    $o .= "<path d='M134 {$top}h30l10 " . (392 - $top) . "h-46z' fill='#4A4E57'/><path d='M136 " . ($top + 14) . "h28M134 " . ($top + 30) . "h33M133 " . ($top + 46) . "h36M131 " . ($top + 62) . "h40' stroke='#2B2E34' stroke-width='2'/>";
    if ($wet > 0) {
        // where the water meets the hill: a point on the same curve the hill is drawn with
        for ($t = 0.0; $t < .6 && 322 * (1 - $t) ** 2 + 400 * $t * (1 - $t) + 176 * $t ** 2 > $y; $t += .01);
        $hill = (int)(560 * (1 - $t) ** 2 + 1280 * $t * (1 - $t) + 800 * $t ** 2);
        $o .= "<g class='cr-water'><path d='M172 {$y}q30 -6 60 0t60 0 60 0 60 0 60 0 60 0L{$hill} {$y}Q" . (int)(560 + 80 * $t) . ' ' . (int)(322 - 122 * $t) . " 560 322H172z' fill='#2C6076' opacity='.78'/><path d='M176 " . ($y + 3) . "q30 -6 60 0t60 0 60 0 60 0 60 0' fill='none' stroke='#8CC0D6' stroke-width='2' opacity='.7'/></g>";
        $o .= "<path d='M352 " . ($y + 2) . "h40l-7 11h-26zM370 " . ($y + 2) . "v-18l14 14z' fill='#8A6A45'/><path d='M286 " . ($y - 2) . "h26v5h-26z' fill='{$c['bone']}'/>";
    }
    if ($s['ending'] === 'a') {
        $o .= "<path d='M166 280h26' stroke='{$c['lamp']}' stroke-width='4'/>";
    }
    return $o;
}

/** The lines as the Line draws them, with everything on them standing still. */
function crisis_map_strike(array $s, array $c): string
{
    $run = $s['ending'] === 'b' || $s['ending'] === 'a' ? 1.0 : ($s['ending'] === 'lost' ? 0.0 : ($s['ending'] === 'hard' ? .7 : $s['good'] * ($s['phase'] === 3 ? .9 : .4)));
    $o = "<rect width='800' height='460' fill='#131519'/><path d='M0 250Q180 200 330 270T640 380 800 372V420Q700 430 600 420T320 320 0 300z' fill='{$c['sea']}'/>";
    $o .= crisis_blocks(77, [8, 8, 796, 456], 40, 26, fn () => '#1A1C21', fn ($x, $y) => ($x * 13 + $y * 7) % 11 < 4 || abs($y - 268 - ($x - 120) / 7) < 38);
    $lines = [
        ['#B5483F', 'M40 156H176L300 280V368'], ['#54799A', 'M176 156H420L478 82H760'], ['{lamp}', 'M176 156L250 224H420L560 300H770'],
        ['#427C60', 'M60 420L160 368H292L402 344 560 300 684 236V60'], ['#8D6BB8', 'M650 20V130L684 236 740 330V440'], ['#A3ACB2', 'M420 440V224L520 130H650'],
    ];
    foreach ($lines as $i => [$ink, $d]) {
        $ink = $ink === '{lamp}' ? '#C79B32' : $ink;
        $live = $run * 6 > $i;
        $o .= "<path d='{$d}' fill='none' stroke='#0B0C0F' stroke-width='15' stroke-linejoin='round'/><path d='{$d}' fill='none' stroke='{$ink}' stroke-width='8' stroke-linejoin='round' stroke-linecap='round' opacity='" . ($live ? 1 : .42) . "'/>";
        if ($live) {
            $o .= "<path class='cr-run' d='{$d}' fill='none' stroke='#fff' stroke-width='3' stroke-dasharray='16 60' stroke-linecap='round' opacity='.8'/>";
        }
    }
    foreach ([[176, 156, 1], [300, 280], [292, 368], [420, 224, 1], [478, 82], [560, 300, 1], [684, 236, 1], [650, 130, 1], [402, 344], [600, 82], [90, 156], [420, 400], [740, 330], [684, 110], [160, 368], [650, 60], [350, 224], [240, 156]] as $p) {
        $o .= "<circle cx='{$p[0]}' cy='{$p[1]}' r='" . (isset($p[2]) ? 11 : 6.5) . "' fill='#131519' stroke='{$c['bone']}' stroke-width='" . (isset($p[2]) ? 5 : 3) . "'/>";
    }
    // the trains, where they stopped
    foreach ([[118, 156, 0, 0], [322, 156, 0, 1], [492, 262, 30, 2], [226, 368, 0, 3], [667, 186, 72, 4], [420, 296, 90, 5], [560, 82, 0, 1], [730, 300, 0, 2]] as [$x, $y, $a, $line]) {
        $live = $run * 6 > $line;
        $o .= $live && $s['ending'] !== '' ? '' : "<g transform='translate({$x} {$y}) rotate({$a})'><path d='M-26 -9H20l9 9 -9 9H-26z' fill='#2F323A' stroke='#6E727D' stroke-width='2'/><path d='M-20 -4h7v8h-7zm11 0h7v8h-7zm11 0h7v8h-7z' fill='" . ($live ? '#E3B53A' : '#0B0C0F') . "'/><circle cx='-26' r='3' fill='{$c['red']}'/></g>";
    }
    // the terminus, with its clock
    $o .= "<path d='M120 128V84a56 44 0 01112 0v44z' fill='#2A2D34' stroke='{$c['edge']}' stroke-width='2'/><path d='M136 128V92M156 128V74M196 128V74M216 128V92' stroke='#1A1C21' stroke-width='4'/><circle cx='176' cy='82' r='17' fill='{$c['bone']}'/><path d='M176 82V70M176 82l-3 -10' stroke='#17171A' stroke-width='2.500'/>";
    if ($s['branch'] === 'a' || $s['ending'] === 'a') {
        $o .= "<path d='M112 34h128v24H112z' fill='{$c['red']}'/><path d='M112 34v98M240 34v98' stroke='#8A6A45' stroke-width='4'/><path d='M126 46h22M156 46h36M200 46h26' stroke='{$c['bone']}' stroke-width='5'/>";
    }
    $o .= "<path d='M520 316a40 40 0 0180 0v16h-80z' fill='#2A2D34'/><path d='M534 332v-14h12v14zm20 0v-14h12v14zm20 0v-14h12v14z' fill='#0B0C0F'/>";
    if ($s['ending'] === 'lost') {
        $r = art_random(4);
        $d = '';
        for ($i = 0; $i < 90; $i++) {
            [$x, $y] = [$r(40, 740), $r(60, 420)];
            $d .= "M{$x} {$y}l-3 -9M{$x} {$y}l3 -10M{$x} {$y}v-12";
        }
        $o .= "<path d='{$d}' stroke='{$c['green']}' stroke-width='2'/>";
    }
    return $o;
}

/** Blackmoor from above, the town on one side of it and the moor on the other. */
function crisis_map_breakout(array $s, array $c): string
{
    $o = "<rect width='800' height='460' fill='#15181A'/>";
    for ($i = 0; $i < 9; $i++) {                            // the moor
        $k = $i * 17;
        $o .= "<path d='M-10 " . (300 + $k) . "Q90 " . (250 + $k) . " 190 " . (316 + $k) . "T400 " . (340 + $k) . " 560 " . (400 + $k) . "' fill='none' stroke='#2A302C' stroke-width='2'/>";
    }
    $o .= "<path d='M0 372Q60 380 74 460H0z' fill='{$c['sea2']}'/>" . crisis_ripples(3, [2, 390, 50, 452], 9, $c['foam']);
    $o .= crisis_blocks(18, [10, 10, 356, 176], 40, 24, fn ($x, $y) => ($x + $y) % 7 < 2 ? '#31343B' : $c['land2'], fn ($x, $y) => abs($x - 210) < 14);
    $o .= crisis_blocks(28, [560, 306, 792, 452], 40, 24, fn ($x, $y) => ($x + $y) % 7 < 2 ? '#31343B' : $c['land2'], fn ($x, $y) => $y > 316 && $y < 358 && $x > 590 && $x < 690);
    $road = 'M412 214Q330 250 250 252T96 300 -10 330M210 0V200Q210 244 160 280M412 214Q420 320 360 410T420 470M250 252Q400 330 560 340H800';
    $o .= "<path d='{$road}' fill='none' stroke='#34373D' stroke-width='11'/><path d='{$road}' fill='none' stroke='#5E5B50' stroke-width='1.500' stroke-dasharray='9 9'/>";
    $o .= "<path d='M118 374q-18 -34 30 -42 60 -6 62 26 -4 32 -44 32 -36 2 -48 -16z' fill='#0C0E0F'/><path d='M132 372q-10 -22 22 -26 38 -2 40 14 -4 20 -28 20 -26 2 -34 -8z' fill='#1B1F20'/>";
    // the walls, five towers, five wings about a hub
    $towers = [[412, 214], [452, 60], [620, 34], [738, 150], [604, 274]];
    $o .= "<path d='M412 214L452 60 620 34 738 150 604 274z' fill='#1F2126' stroke='#6A6D77' stroke-width='9' stroke-linejoin='round'/>";
    $lit = $s['ending'] === 'a' ? 1.0 : ($s['ending'] === 'lost' ? 0.0 : $s['good']);
    foreach ([[470, 200], [478, 96], [606, 78], [686, 150], [600, 232]] as $i => [$x, $y]) {
        $open = $s['ending'] === 'b' && $i === 0;
        $o .= "<path d='M566 152L{$x} {$y}' stroke='" . ($open ? '#2A2C31' : '#454852') . "' stroke-width='28'/><path d='M566 152L{$x} {$y}' stroke='" . ($lit * 5 > $i ? $c['lamp'] : '#1F2126') . "' stroke-width='4' stroke-dasharray='5 8'/>";
    }
    $o .= "<circle cx='566' cy='152' r='26' fill='#5A5D68'/><circle cx='566' cy='152' r='13' fill='#1F2126'/><path d='M640 88h26v20h-26zM592 60h34v22h-34z' fill='#3C5B47'/>";
    foreach ($towers as $i => [$x, $y]) {
        $o .= "<circle cx='{$x}' cy='{$y}' r='12' fill='#8A8D97'/><circle cx='{$x}' cy='{$y}' r='5' fill='{$c['lamp']}'/>";
    }
    $o .= "<path class='cr-sweep' d='M412 214L150 236 196 330z' fill='{$c['lamp']}' opacity='.16'/><path d='M604 274L470 420 560 440z' fill='{$c['lamp']}' opacity='.1'/>";
    $o .= "<path d='M399 200l-10 30' stroke='#15181A' stroke-width='16'/>" . ($s['phase'] > 1 || $lit > .5 ? "<path d='M401 198l-9 34' stroke='#8A8D97' stroke-width='5'/>" : "<path d='M401 198l-28 10' stroke='#8A8D97' stroke-width='5'/>");
    // whoever is out there still: little lamps on the moor and in the town
    $out = $s['ending'] === 'a' ? 0 : ($s['ending'] === '' ? (int)round(34 * (1 - $s['good'] * .8)) : 12);
    $r = art_random(61);
    $d = '';
    for ($i = 0; $i < $out; $i++) {
        $d .= $i % 2 ? 'M' . $r(20, 350) . ' ' . $r(290, 440) . 'h.1' : 'M' . $r(20, 350) . ' ' . $r(20, 170) . 'h.1';
    }
    $o .= "<path d='{$d}' stroke='#F2CF6B' stroke-width='5' stroke-linecap='round'/>";
    return $o . "<path d='M604 314h72v36h-72z' fill='#4A4E57'/><path d='M598 314h84l-42 -18z' fill='#5E626D'/><path d='M612 320v28M626 320v28M640 320v28M654 320v28M668 320v28' stroke='#24272C' stroke-width='4'/>"
        . ($s['ending'] === 'lost' ? "<path d='M150 352h14v14h-14z' fill='{$c['lamp']}'/>" : '');
}

/** The map is a twenty, and one of them is false. */
function crisis_map_paper(array $s, array $c): string
{
    $curve = function (float $cx, float $cy, float $rx, float $ry, int $a, int $b, float $depth, int $steps): string {
        $d = '';
        for ($i = 0; $i <= $steps; $i++) {
            $t = 2 * M_PI * $i / $steps;
            $k = 1 - $depth + $depth * cos($a * $t);
            $d .= ($i ? 'L' : 'M') . round($cx + $rx * $k * cos($b * $t), 1) . ' ' . round($cy + $ry * $k * sin($b * $t), 1);
        }
        return $d;
    };
    $burnt = $s['ending'] === 'a' || $s['branch'] === 'a' ? $s['good'] : 0;
    $ink = '#5E9477';
    $o = "<rect width='800' height='460' fill='#101513'/><path d='M22 26l756 -8 4 420 -760 6z' fill='#1C2B23'/><path d='M38 42l724 -8 4 388 -728 6z' fill='none' stroke='{$ink}' stroke-width='3'/><path d='M46 50l708 -8 4 372 -712 6z' fill='none' stroke='{$ink}' stroke-width='1'/>";
    foreach ([[0, .5], [1, .38], [2, .28]] as [$i, $depth]) {
        $o .= "<path d='" . $curve(400, 230, 330 - 40 * $i, 176 - 14 * $i, 24 + 6 * $i, 1, $depth * .4, 260) . "' fill='none' stroke='{$ink}' stroke-width='1' opacity='.5'/>";
    }
    foreach ([[142, 120], [660, 338], [142, 344], [660, 116]] as $i => [$x, $y]) {
        $o .= "<path d='" . $curve($x, $y, 76, 58, 13, 1, .26, 200) . "' fill='#1C2B23' stroke='{$ink}' stroke-width='1.5'/><path d='" . $curve($x, $y, 58, 44, 9, 1, .3, 160) . "' fill='none' stroke='{$ink}' stroke-width='1'/>"
            . "<text x='{$x}' y='" . ($y + 17) . "' text-anchor='middle' font-family='Big Shoulders,Impact,sans-serif' font-weight='900' font-size='50' fill='" . ($i % 2 ? '#8FBFA5' : '#2F4A3C') . "' stroke='#8FBFA5' stroke-width='1.500'>20</text>";
    }
    // the Counting House in the oval, engraved
    $o .= "<ellipse cx='400' cy='226' rx='136' ry='116' fill='#14201A' stroke='#8FBFA5' stroke-width='4'/><ellipse cx='400' cy='226' rx='126' ry='106' fill='none' stroke='{$ink}'/>";
    $o .= "<path d='M310 286h180v12H310zM322 200h156v10H322zM400 146l84 50H316z' fill='#8FBFA5'/><path d='M334 210h14v76h-14zm30 0h14v76h-14zm58 0h14v76h-14zm30 0h14v76h-14z' fill='#8FBFA5'/><path d='M388 236h24v50h-24z' fill='#8FBFA5'/><circle cx='400' cy='178' r='9' fill='#14201A'/>";
    for ($y = 128; $y < 334; $y += 6) {
        $w = (int)(124 * sqrt(max(0, 1 - (($y - 226) / 104) ** 2)));
        $o .= "<path d='M" . (400 - $w) . " {$y}h" . (2 * $w) . "' stroke='#14201A' stroke-width='1'/>";
    }
    // the eagle, and however many feathers it has
    $n = $s['ending'] === 'lost' || ($s['phase'] < 3 && $s['good'] < .5) ? 11 : 12;
    $d = '';
    for ($i = 0; $i < $n; $i++) {
        $a = M_PI * ($i * 2 < $n ? .04 + .05 * $i : .96 - .05 * ($n - 1 - $i));
        $d .= 'M556 116L' . round(556 - 62 * cos($a), 1) . ' ' . round(116 - 62 * sin($a), 1);
    }
    $o .= "<path d='{$d}' stroke='#8FBFA5' stroke-width='6' stroke-linecap='round'/><path d='M546 112q10 -12 20 0v18q-10 14 -20 0z' fill='#8FBFA5'/><path d='M556 104q10 -16 16 -4l6 4 -8 3q-4 6 -14 4z' fill='#C9E3D4'/>";
    $o .= "<path d='M206 376h70v-26l-35 -20 -35 20z' fill='{$ink}'/><path d='M236 376v-20h10v20zM239 330v-16M233 320h12' stroke='#1C2B23' stroke-width='3' fill='#1C2B23'/><path d='M700 230h52M704 220h44M708 210h36' stroke='#8FBFA5' stroke-width='4'/>";
    $o .= "<text x='66' y='234' font-family='Big Shoulders,Impact,sans-serif' font-weight='900' font-size='24' fill='{$c['red']}'>AK 0061152 K</text><text x='548' y='416' font-family='Big Shoulders,Impact,sans-serif' font-weight='900' font-size='24' fill='{$c['red']}'>AK 0061152 K</text>";
    if ($burnt > 0) {
        $w = 40 + 190 * $burnt;
        $o .= "<path d='M0 0H" . $w . 'q-22 24 4 46t-30 52 6 50 -46 40 -8 48 -40 34L0 ' . (270 + 60 * $burnt) . "z' fill='#0B0B0D' stroke='" . ($s['ending'] === '' ? '#D4562F' : '#3A2A1C') . "' stroke-width='7'/>";
    }
    return $o;
}

/** The city by night, or what can be seen of it. */
function crisis_map_dark(array $s, array $c): string
{
    $lit = match ($s['ending']) { 'a' => 70, 'b' => 58, 'hard' => 30, 'lost' => 1, default => (int)round(($s['phase'] - 1) * 7 + 40 * $s['good']) };
    $o = "<rect width='800' height='460' fill='#090B10'/>";
    $r = art_random(14);
    $stars = '';
    for ($i = 0; $i < 90; $i++) {                            // you can see them, for once
        $stars .= 'M' . $r(0, 800) . ' ' . $r(0, 120) . 'h1.5';
    }
    $o .= "<path d='{$stars}' stroke='#C9D6DE' stroke-width='1.6' opacity='" . ($lit > 40 ? .3 : .85) . "'/><path d='M0 92Q200 60 420 96T800 74V200H0z' fill='#0E1118'/>";
    // Turbine Row and its four chimneys
    $steam = $s['ending'] === 'a' ? 4 : ($s['branch'] === 'a' ? (int)round(4 * $s['good']) : 0);
    foreach ([586, 618, 650, 682] as $i => $x) {
        $o .= "<path d='M{$x} 160V" . (70 + $i * 5) . 'h14v' . (90 - $i * 5) . "z' fill='#23262E'/>" . ($i < $steam ? "<path class='cr-steam' d='M" . ($x + 7) . ' ' . (66 + $i * 5) . "q-14 -14 2 -26t-2 -26' fill='none' stroke='#7E8893' stroke-width='9' stroke-linecap='round' opacity='.5'/>" : '');
    }
    $o .= "<path d='M570 130h148v50H570z' fill='#2B2F38'/><path d='M580 142h12v22h-12zm22 0h12v22h-12zm22 0h12v22h-12zm22 0h12v22h-12zm22 0h12v22h-12zm22 0h12v22h-12z' fill='" . ($steam > 0 ? $c['lamp'] : '#0D0F14') . "'/>";
    $o .= crisis_row(51, 0, 566, 182, [26, 74], '#12151C', $lit, false) . crisis_row(52, 0, 800, 262, [38, 92], '#171B23', $lit, false) . crisis_row(53, 0, 640, 342, [34, 96], '#1C212A', $lit, false);
    // the Strip, which is never dark
    $strip = $s['branch'] === '' || $s['ending'] === 'lost' || $s['ending'] === 'b' || $s['branch'] === 'b';
    $o .= "<path d='M204 176h74v24h-74z' fill='#17171A' stroke='" . ($strip ? '#D4562F' : '#3A3B41') . "' stroke-width='3'/><path d='M212 188h12M230 188h14M250 188h20' stroke='" . ($strip ? '#F6C66B' : '#3A3B41') . "' stroke-width='5'/><path d='M241 200v62' stroke='#3A3B41' stroke-width='3'/>";
    $o .= "<path d='M386 92h32v30h-32z' fill='#2B2F38'/><path d='M398 96h8v8h8v8h-8v8h-8v-8h-8v-8h8z' fill='" . ($lit > 10 ? '#E9EEF0' : '#59616B') . "'/>";
    // the river, the barges, and pylons over the marsh
    $o .= "<path d='M520 460Q600 360 800 318V460z' fill='{$c['sea']}'/>" . crisis_ripples(9, [620, 380, 790, 452], 22, $c['sea2']) . "<path d='M668 358l64 -14 8 12 -60 14zM716 392l58 -12 8 12 -54 12z' fill='#050608' stroke='#4A4E57' stroke-width='2'/>";
    $o .= "<path d='M0 342H560Q500 400 470 460H0z' fill='#14181A'/>";
    $up = $s['ending'] === 'a' ? 6 : ($s['branch'] === 'a' ? 1 + (int)round(5 * $s['good']) : ($s['branch'] === '' ? 1 : 0));
    foreach ([40, 126, 212, 298, 384, 470] as $i => $x) {
        $y = 446 - ($i % 2) * 12;
        $o .= $i < $up ? "<path d='M" . ($x - 14) . " {$y}L{$x} " . ($y - 78) . 'l14 78M' . ($x - 18) . ' ' . ($y - 58) . 'h36M' . ($x - 13) . ' ' . ($y - 42) . "h26M" . ($x - 8) . " {$y}l12 -40M" . ($x + 8) . " {$y}l-12 -40' fill='none' stroke='#6E727D' stroke-width='2.500'/>" . ($i + 1 < $up ? "<path d='M" . ($x + 17) . ' ' . ($y - 58) . 'q34 22 51 ' . ($i % 2 ? -12 : 12) . "' transform='translate(0 0)' fill='none' stroke='#E3B53A' stroke-width='1.500'/>" : '')
            : "<path d='M" . ($x - 30) . " {$y}l74 -16M" . ($x - 14) . " {$y}l4 -16M" . ($x + 8) . ' ' . ($y - 24) . "l10 22' fill='none' stroke='#4A4E57' stroke-width='2.500'/>";
    }
    if ($s['branch'] === 'b' || $s['ending'] === 'b') {
        $d = $bulbs = '';
        $n = $s['ending'] === 'b' ? 14 : (int)round(14 * $s['good']);
        for ($i = 0; $i < $n; $i++) {
            $x = 20 + $i * 52;
            $y = 180 + ($i % 3) * 26;
            $d .= "M{$x} {$y}q26 26 52 " . ((($i + 1) % 3) - ($i % 3)) * 26;
            $bulbs .= 'M' . ($x + 13) . ' ' . ($y + 12) . 'h.1M' . ($x + 26) . ' ' . ($y + 16 + (((($i + 1) % 3) - ($i % 3)) * 5)) . 'h.1M' . ($x + 40) . ' ' . ($y + 10 + (((($i + 1) % 3) - ($i % 3)) * 14)) . 'h.1';
        }
        $o .= "<path d='{$d}' fill='none' stroke='#8A6A45' stroke-width='2'/><path d='{$bulbs}' stroke='#F2CF6B' stroke-width='7' stroke-linecap='round'/>";
    }
    return $o;
}

/** Two houses, one river, and what is in between. */
function crisis_map_houses(array $s, array $c): string
{
    $o = "<rect width='800' height='460' fill='#16141C'/><path d='M0 150Q200 110 400 150T800 130V0H0z' fill='#1D1822'/><circle cx='400' cy='60' r='30' fill='#D9803B' opacity='.55'/>";
    $o .= crisis_row(71, 262, 540, 208, [30, 76], '#221E28', 14, false);
    // the hotel where it happened
    $o .= "<path d='M346 208V110h104v98z' fill='#2F2A37'/><path d='M340 110h116l-14 -22H354z' fill='#3E3748'/><path d='M356 122h10v14h-10zm20 0h10v14h-10zm20 0h10v14h-10zm20 0h10v14h-10zm20 0h6v14h-6zm-80 26h10v14h-10zm20 0h10v14h-10zm40 0h10v14h-10zm20 0h6v14h-6z' fill='{$c['lamp']}'/><path d='M388 172h20v36h-20z' fill='#0D0B10'/>";
    // the hills
    $o .= "<path d='M0 188Q90 150 200 186T306 318V460H0z' fill='#241F2B'/><path d='M800 196Q700 170 610 202T500 318V460H800z' fill='#1F2229'/>";
    $a_out = in_array($s['ending'], ['b'], true);
    $b_out = in_array($s['ending'], ['a'], true);
    // the Ostranders: ninety windows and a purple flag
    $w = '';
    for ($y = 112; $y < 176; $y += 15) {
        for ($x = 62; $x < 232; $x += 15) {
            $w .= abs($x - 146) < 10 && $y > 150 ? '' : "M{$x} {$y}h7v9h-7z";
        }
    }
    $o .= "<path d='M54 182V104h30V84h16v20h92V84h16v20h30v78z' fill='#3A3148'/><path d='M80 84l12 -20 12 20zM188 84l12 -20 12 20zM120 104l26 -22 26 22z' fill='#51446A'/><path d='{$w}' fill='" . ($a_out ? '#1A1622' : $c['lamp']) . "' opacity='" . ($a_out ? 1 : .85) . "'/><path d='M146 82V44' stroke='{$c['bone']}' stroke-width='2.500'/><path d='M146 44l36 7 -8 7 8 7 -36 2z' fill='#8D6BB8'/>";
    // the Pells: a warehouse with a counting room on top, and a green one
    $w = '';
    for ($y = 132; $y < 196; $y += 17) {
        for ($x = 588; $x < 740; $x += 24) {
            $w .= "M{$x} {$y}h13v9h-13z";
        }
    }
    $o .= "<path d='M576 208V122l28 -18 28 18 28 -18 28 18 28 -18 28 18v86z' fill='#2C3A3A'/><path d='M636 108V78h52v28z' fill='#3E5353'/><path d='M644 84h14v14h-14zm20 0h14v14h-14z' fill='{$c['lamp']}'/><path d='{$w}' fill='" . ($b_out ? '#141B1C' : '#C9A24A') . "'/><path d='M662 78V44' stroke='{$c['bone']}' stroke-width='2.500'/><path d='M662 44l36 7 -8 7 8 7 -36 2z' fill='#3F8F68'/>";
    // the river and the iron bridge
    $o .= "<path d='M240 460Q290 372 286 330H520Q520 380 580 460z' fill='{$c['sea']}'/>" . crisis_ripples(19, [306, 344, 490, 450], 30, $c['foam']);
    $up = $s['ending'] === '' && $s['good'] > .5 && $s['phase'] === 1;
    if ($s['ending'] === 'lost') {
        $o .= "<path d='M262 306h54l8 10M544 306h-60l-12 24M352 372l60 -22M430 382l-34 -40' stroke='#7A7D88' stroke-width='7' fill='none'/>";
    } elseif ($up) {
        $o .= "<path d='M262 306h42l70 -62M544 306h-42l-70 -62' stroke='#7A7D88' stroke-width='8' fill='none'/>";
    } else {
        $o .= "<path d='M258 306H548' stroke='#7A7D88' stroke-width='9'/><path d='M262 306Q402 216 544 306M300 304v-20M334 304v-34M368 304v-42M402 304v-44M436 304v-42M470 304v-34M504 304v-20' fill='none' stroke='#5A5D68' stroke-width='4'/>";
        if ($s['ending'] === 'b') {
            $o .= "<path d='M300 280h.1M334 266h.1M368 258h.1M402 256h.1M436 258h.1M470 266h.1M504 280h.1' stroke='#F2CF6B' stroke-width='9' stroke-linecap='round'/>";
        }
        if ($s['ending'] === 'hard') {
            $o .= "<path d='M402 296v18' stroke='#F1EDE2' stroke-width='5'/>";
        }
    }
    $o .= "<path d='M282 312v60M520 312v60' stroke='#4A4D57' stroke-width='16'/>";
    $o .= crisis_row(73, 0, 236, 452, [40, 80], '#2B2533', 24) . crisis_row(74, 520, 800, 408, [34, 60], '#272A31', $s['ending'] === 'lost' ? 0 : 20) . crisis_row(75, 590, 800, 460, [30, 44], '#30343C', $s['ending'] === 'lost' ? 0 : 22);
    $o .= "<path d='M352 430v-50h92v50z' fill='#3A332D'/><path d='M346 380h104l-10 -12H356z' fill='#54493E'/><path d='M362 392h72v6h-46v8h-10v-8h-16z' fill='{$c['bone']}'/><path d='M386 412h24v18h-24z' fill='{$c['lamp']}'/><path d='M330 430h140v10H330z' fill='#26262B'/>";
    if ($s['ending'] === '') {                                // gunsmoke, less of it the better it goes
        $r = art_random(8);
        for ($i = 0; $i < (int)round(9 * (1 - $s['good'])); $i++) {
            $o .= "<circle cx='" . $r(230, 570) . "' cy='" . $r(200, 330) . "' r='" . $r(9, 20) . "' fill='#8A8590' opacity='.22'/>";
        }
    }
    return $o;
}

/** The nine streets, and how far it has spread. */
function crisis_map_fever(array $s, array $c): string
{
    $far = match ($s['ending']) { 'a' => 60, 'b' => 0, 'hard' => 74, 'lost' => 300, default => (int)round([1 => 120, 2 => 172, 3 => $s['branch'] === 'a' ? 128 : 190][$s['phase']] + 60 * (1 - $s['good']) - ($s['branch'] === 'b' ? 130 * $s['good'] : 0)) };
    $sick = fn ($x, $y): bool => ($x - 246) ** 2 + (1.2 * ($y - 150)) ** 2 < $far ** 2;
    $o = "<rect width='800' height='460' fill='#14161A'/><path d='M800 200Q700 220 640 300T480 460H800z' fill='{$c['sea']}'/>" . crisis_ripples(23, [640, 320, 790, 450], 26, $c['sea2']);
    $o .= crisis_blocks(91, [10, 10, 796, 456], 38, 24, fn ($x, $y) => $sick($x, $y) ? '#2A3550' : (($x * 3 + $y) % 5 < 2 ? '#4A4030' : '#3A3429'),
        fn ($x, $y) => $x + 1.05 * $y > 832 || (abs($x - 412) < 52 && abs($y - 228) < 40) || abs($x - 330) < 9 || (abs($y - 292) < 10));
    // lamps where people are awake
    $r = art_random(3);
    $on = $off = '';
    for ($i = 0; $i < 170; $i++) {
        [$x, $y] = [$r(14, 700), $r(16, 440)];
        if ($x + 1.05 * $y > 800) {
            continue;
        }
        $sick($x, $y) ? $off .= "M{$x} {$y}h.1" : $on .= "M{$x} {$y}h.1";
    }
    $o .= "<path d='{$on}' stroke='#E3B53A' stroke-width='4' stroke-linecap='round'/><path d='{$off}' stroke='#5D6E99' stroke-width='3' stroke-linecap='round'/>";
    // Ward Six
    $o .= "<path d='M368 204h30v-20h28v20h30v48h-30v20h-28v-20h-30z' fill='#D7DAD9'/><path d='M406 208h12v12h12v12h-12v12h-12v-12h-12v-12h12z' fill='{$c['red']}'/>";
    // the rope round the nine streets
    if ($s['branch'] === 'a' || $s['ending'] === 'a' || $s['phase'] < 3 && $s['branch'] === '' && $s['ending'] === '') {
        $fence = $s['branch'] === 'a' || $s['ending'] === 'a';
        $o .= "<path d='M140 70L330 56 372 160 330 262 170 270 96 176z' fill='none' stroke='" . ($s['ending'] === 'a' ? '#6A6D77' : $c['red']) . "' stroke-width='" . ($fence ? 7 : 4) . "' stroke-dasharray='" . ($fence ? '22 6' : '10 8') . "'/>";
    }
    // the boats and what they carry
    foreach ([[628, 356, -34], [690, 300, -30], [724, 392, -40]] as $i => [$x, $y, $a]) {
        $gone = $s['ending'] !== '' && $s['ending'] !== 'lost' && $i > 0;
        $o .= $gone ? '' : "<g transform='translate({$x} {$y}) rotate({$a})'><path d='M-36 -10H26L40 0 26 10H-36z' fill='#5B4326' stroke='#8A6A45' stroke-width='2'/><path d='M-28 -4h.1M-18 3h.1M-10 -4h.1M-1 4h.1M8 -3h.1M17 3h.1M24 -2h.1' stroke='" . ['#D4562F', '#D98AA0', '#E3B53A'][$i] . "' stroke-width='8' stroke-linecap='round'/></g>";
    }
    $o .= "<path d='M632 262h64v34h-64z' fill='#4E6F80'/><path d='M640 270l12 18M652 270l-12 18M646 268v22M672 270l12 18M684 270l-12 18M678 268v22' stroke='#CFE3EC' stroke-width='2'/><path d='M540 78h42v32h-42z' fill='#6A5A3C'/><path d='M534 78h54l-27 -18z' fill='#8A7650'/><path d='M556 90h12v20h-12z' fill='{$c['lamp']}'/>";
    // one very large tulip, asleep across the corner of the map
    return $o . "<g opacity='.9'><path d='M66 460Q74 400 52 356' stroke='#3F6B4C' stroke-width='8' fill='none'/><path d='M64 430Q24 420 16 376 58 388 66 424z' fill='#3F6B4C'/><path d='M52 360Q12 350 20 296L38 316 50 286 64 314 84 292Q94 348 52 360z' fill='" . ($s['ending'] === 'b' ? '#7E5560' : '#B5483F') . "'/><path d='M50 286Q40 330 52 358 66 330 64 314z' fill='#8E342D'/></g>";
}

/** Rooftops at dusk, and everybody on them. */
function crisis_map_beasts(array $s, array $c): string
{
    $o = "<rect width='800' height='460' fill='#2A2130'/><path d='M0 120Q200 92 400 122T800 104V460H0z' fill='#3E2A35'/><circle cx='300' cy='96' r='40' fill='#D9803B' opacity='.75'/>";
    $gone = $s['ending'] === 'a';
    $home = fn (float $at): bool => $s['ending'] !== '' || $s['good'] > $at;
    // the giraffe, behind the houses, which are not tall enough
    if (!$gone) {
        $x = $s['ending'] === 'b' ? -330 : 0;
        $o .= "<g transform='translate({$x} 0)'><path d='M549 224L562 96 578 92 585 224z' fill='#C79B52'/><path d='M552 100q2 -18 20 -20l30 12q8 8 -4 12l-22 0 -10 8q-14 -2 -14 -12z' fill='#C79B52'/><path d='M560 82l-3 -15M570 80l1 -15' stroke='#8A6A45' stroke-width='4' stroke-linecap='round'/><circle cx='577' cy='90' r='2.500' fill='#17171A'/><path d='M556 126l12 4 -3 14 -11 -3zm18 10l8 2 -1 14 -8 -3zm-20 22l12 3 -2 14 -12 -2zm20 12l9 2 0 13 -10 -3zm-22 22l14 2 -2 16 -13 -3z' fill='#7A4B2C'/></g>";
    }
    $o .= crisis_row(61, 0, 392, 226, [40, 96], '#2C2430', 26) . crisis_row(62, 480, 800, 218, [36, 92], '#2C2430', 26);
    // the opera house
    $o .= "<path d='M360 226V138h148v88z' fill='#453A48'/><path d='M372 138a62 46 0 01124 0z' fill='#5C4D5E'/><path d='M430 92v-14h8v14z' fill='{$c['lamp']}'/><path d='M374 160h12v66h-12zm26 0h12v66h-12zm56 0h12v66h-12zm26 0h12v66h-12z' fill='#6E5F70'/><path d='M424 176h20v50h-20z' fill='{$c['lamp']}'/>";
    if (!$gone && !($s['ending'] === '' && $s['good'] > .7)) {              // the leopard along the cornice
        $o .= "<g transform='translate(452 128)'><path d='M-46 8q2 -16 22 -18h30q8 -12 20 -8l8 -4 0 8q6 6 -2 10l-10 2 -4 14h-6v-10h-36l-4 10h-6v-12q-8 8 -22 16 -14 6 -22 -4 14 4 32 -4z' fill='#D6A84E'/><path d='M-28 -4h.1M-18 -3h.1M-8 -5h.1M2 -3h.1M-14 3h.1M-3 3h.1M8 2h.1' stroke='#4A3214' stroke-width='4' stroke-linecap='round'/><circle cx='22' cy='-10' r='1.800' fill='#17171A'/></g>";
    }
    // the arches with the line over them, the street, the canal
    $o .= "<path d='M250 300V228h300v72z' fill='#5B3B32'/><path d='M244 222h312v9H244z' fill='#7A5546'/>";
    for ($i = 0; $i < 6; $i++) {
        $x = 264 + $i * 47;
        $full = $home(.15 + $i * .13) && !$gone;
        $o .= "<path d='M{$x} 300v-34a17 17 0 0134 0v34z' fill='" . ($full ? '#C79B32' : '#17121A') . "'/>" . ($full ? "<path d='M" . ($x + 7) . " 300v-46M" . ($x + 17) . " 300v-50M" . ($x + 27) . " 300v-46' stroke='#2A2130' stroke-width='4'/>" : '');
    }
    $o .= "<path d='M560 218H800V460H0V298H250V300H560z' fill='#24301F'/><path d='M556 176H800V222Q680 238 556 214z' fill='#24556B'/>" . crisis_ripples(31, [570, 186, 780, 214], 16, $c['foam']);
    $o .= "<path d='M642 208q-12 -10 6 -14 8 -8 16 -1 26 -5 58 3l34 8q-24 6 -60 5z' fill='#4F7A4A'/><circle cx='655' cy='196' r='2.500' fill='{$c['lamp']}'/><path d='M676 193l5 -6 5 6 5 -6 5 6 5 -6 5 7' fill='none' stroke='#4F7A4A' stroke-width='4'/>";
    // the tea room, and the bear at the table by the window
    $o .= "<path d='M60 226v-92h136v92z' fill='#6A4A3A'/><path d='M52 134h152l-10 -20H62z' fill='#B5483F'/><path d='M62 114h22l-4 20H52zM106 114h22v20h-24zM150 114h22l4 20h-24z' fill='#E6DCC2'/><path d='M74 146h108v62H74z' fill='#F2CF6B'/>";
    if (!$gone) {
        $o .= $s['branch'] === '' ? "<path d='M104 208q-6 -34 12 -40 -4 -10 5 -11 4 -7 12 -3h6q9 -4 12 4 8 2 4 11 16 8 10 39z' fill='#3A2418'/><circle cx='125' cy='168' r='2' fill='#fff'/><circle cx='139' cy='168' r='2' fill='#fff'/><path d='M128 176h8l-4 5z' fill='#0D0B10'/><path d='M150 190h34v4h-34z' fill='#6A4A3A'/><path d='M160 182h12v8h-12z' fill='#E9EEF0'/>" : "<path d='M150 190h34v4h-34zM80 190h34v4H80z' fill='#6A4A3A'/>";
    }
    // the lake, and the elephant in it
    $o .= "<path d='M70 356Q80 316 200 312T366 346Q372 404 220 408 80 408 70 356z' fill='#24556B'/>" . crisis_ripples(37, [96, 330, 330, 396], 22, $c['foam']);
    if (!$gone) {
        $o .= "<path d='M150 372q-10 -52 40 -58 44 -4 58 18 20 -18 40 -4 14 12 6 34 10 8 14 -14l6 2q0 30 -20 28 -10 0 -12 -8l-18 2z' fill='#8D8F98'/><path d='M262 330q20 -2 20 18 -2 18 -18 18 -12 -14 -2 -36z' fill='#73757F'/><circle cx='291' cy='338' r='2.500' fill='#17171A'/><path d='M306 340q10 -18 2 -34' stroke='#8D8F98' stroke-width='8' fill='none' stroke-linecap='round'/><path d='M306 300q-10 -18 -22 -10M308 298q0 -20 12 -18M310 302q14 -14 22 -4' stroke='#8CC0D6' stroke-width='2.500' fill='none'/><path d='M148 372h170' stroke='#8CC0D6' stroke-width='3' opacity='.7'/>";
    }
    // the fruit market, under new management
    $o .= "<path d='M560 356v-52h150v52z' fill='#3A2F28'/><path d='M548 304h174l-12 -24H562z' fill='#427C60'/><path d='M562 280h26l-6 24h-34zM616 280h26v24h-28zM668 280h26l8 24h-28z' fill='#E6DCC2'/><path d='M572 326h126v14H572z' fill='#6A4A3A'/><path d='M580 322h.1M592 322h.1M604 322h.1' stroke='#D4562F' stroke-width='12' stroke-linecap='round'/><path d='M650 322h.1M662 322h.1M674 322h.1M686 322h.1' stroke='#E3B53A' stroke-width='11' stroke-linecap='round'/>";
    foreach ($gone || $s['ending'] === 'b' ? [] : [[634, 270, 1], [590, 268, -1], [738, 338, 1], [626, 326, -1]] as $i => [$x, $y, $z]) {
        $o .= $s['ending'] === '' && $s['good'] * 4 > $i + 1 ? '' : "<g transform='translate({$x} {$y}) scale({$z} 1)'><path d='M-8 10q-2 -14 6 -16 -5 -9 5 -12 12 0 9 11 6 4 4 17z' fill='#5B3A22'/><path d='M-1 -9q5 -5 9 0 -1 7 -5 7 -4 0 -4 -7z' fill='#D9B48A'/><path d='M-8 8q-14 2 -14 -10 1 -7 7 -5' fill='none' stroke='#5B3A22' stroke-width='3'/></g>";
    }
    if ($s['ending'] === 'lost' || $s['ending'] === 'b') {
        $r = art_random(12);
        for ($i = 0; $i < 9; $i++) {
            [$x, $y] = [$r(20, 760), $r(372, 438)];
            $o .= "<path d='M{$x} {$y}q14 -34 30 0z' fill='#31462A'/>" . ($s['ending'] === 'lost' ? "<path d='M" . ($x + 10) . ' ' . ($y - 9) . 'h.1M' . ($x + 19) . ' ' . ($y - 9) . "h.1' stroke='#F2CF6B' stroke-width='4' stroke-linecap='round'/>" : '');
        }
    }
    return $o;
}

/** What a player keeps from having been there. */
function crisis_keep_svg(string $what, string $ending = '', int $size = 72): string
{
    $d = match ($what) {
        'landing' => "<circle cx='32' cy='32' r='25' fill='#8F6A26'/><circle cx='32' cy='31' r='23' fill='#DDAE42'/><circle cx='32' cy='31' r='18' fill='none' stroke='#8F6A26' stroke-width='2'/><circle cx='32' cy='20' r='3.500' fill='none' stroke='#5B3F10' stroke-width='3'/><path d='M32 24v20M25 29h14M20 36q2 9 12 9t12 -9M20 36l-3 4M44 36l3 4' stroke='#5B3F10' stroke-width='3' fill='none' stroke-linecap='round'/>",
        'flood' => "<path d='M25 6h14v9h-14z' fill='#8A6A45'/><path d='M27 14h10v8q10 4 10 14v20a4 4 0 01-4 4H21a4 4 0 01-4 -4V36q0 -10 10 -14z' fill='#A3ACB2' opacity='.35' stroke='#CFE3EC' stroke-width='2'/><path d='M19 40q6 -4 13 0t13 0v15a3 3 0 01-3 3H22a3 3 0 01-3 -3z' fill='#2C6076'/><path d='M27 46h12l-3 4h-6zM33 46v-9l6 8z' fill='#E9E3D2'/><path d='M22 30q1 -4 4 -5' stroke='#fff' stroke-width='2' fill='none'/>",
        'strike' => "<path d='M28 3h8v7h-8zM8 48h48v8H8z' fill='#4A4E57'/><circle cx='32' cy='32' r='24' fill='#2A2D34'/><circle cx='32' cy='32' r='20' fill='#EADFC4'/><path d='M32 32V17M32 32l-3 -11' stroke='#17171A' stroke-width='3' stroke-linecap='round'/><path d='M32 14v3M32 47v3M14 32h3M47 32h3' stroke='#17171A' stroke-width='2'/><path d='M41 18l-6 9 5 3 -7 14' stroke='#A39E92' stroke-width='1.500' fill='none'/>",
        'breakout' => "<circle cx='18' cy='32' r='13' fill='none' stroke='#A3ACB2' stroke-width='6'/><path d='M30 29h29v6H30zM46 35h5v11h-5zM54 35h5v8h-5z' fill='#A3ACB2'/><path d='M14 44l-6 14 12 -3 6 6 -2 -17z' fill='#D8C9A3'/><text x='16' y='56' font-family='Big Shoulders,Impact,sans-serif' font-weight='900' font-size='11' fill='#8E2F2A'>9</text>",
        'paper' => "<path d='M4 18l54 -5 3 32 -54 5z' fill='#8FBFA5'/><path d='M8 21l47 -4 2 25 -47 4z' fill='#1C2B23'/><ellipse cx='32' cy='32' rx='11' ry='9' fill='#8FBFA5'/><path d='M32 34l-8 -5M32 34l-6 -8M32 34l-2 -9M32 34l2 -9M32 34l6 -8M32 34l8 -5' stroke='#1C2B23' stroke-width='2'/><text x='11' y='34' font-family='Big Shoulders,Impact,sans-serif' font-weight='900' font-size='13' fill='#8FBFA5'>20</text><text x='43' y='40' font-family='Big Shoulders,Impact,sans-serif' font-weight='900' font-size='13' fill='#8FBFA5'>20</text>",
        'dark' => "<path d='M4 26h12v12H4zM48 26h12v12H48z' fill='#B98A22'/><path d='M14 20h36v24H14z' fill='#CFE3EC' opacity='.28' stroke='#CFE3EC' stroke-width='2'/><path d='M16 32h10l3 -4M48 32h-9l-3 5' stroke='#A3ACB2' stroke-width='3' fill='none'/><path d='M27 24q6 6 9 15' stroke='#17171A' stroke-width='6' opacity='.55' fill='none'/><circle cx='32' cy='32' r='2' fill='#D4562F'/>",
        'houses' => "<path d='M18 26h28l6 14q2 12 -20 12T12 40z' fill='#B9BEC4'/><path d='M22 30h20l4 10q0 6 -14 6t-14 -6z' fill='#F1EDE2'/><path d='M20 26q-2 -14 12 -16 14 2 12 16z' fill='#D5D8DB'/><circle cx='32' cy='8' r='3.500' fill='#B9BEC4'/><path d='M20 54h24v4H20z' fill='#7C828A'/><path d='M27 14l-2 5M43 33l5 -2' stroke='#7C828A' stroke-width='3'/>",
        'fever' => "<path d='M8 4h48v56H8z' fill='#7A5546'/><path d='M13 9h38v46H13z' fill='#EADFC4'/><path d='M32 52V32M32 46q-9 -1 -11 -10 9 1 11 7M32 48q8 -1 10 -8 -8 0 -10 5' stroke='#4C7A58' stroke-width='2.500' fill='#4C7A58'/><path d='M32 34q-11 -3 -8 -18l5 5 3 -8 4 8 5 -5q2 15 -9 18z' fill='#A3483F'/><path d='M32 13q-3 12 0 21 4 -10 4 -13z' fill='#7E2F29'/><path d='M16 12l8 0' stroke='#fff' stroke-width='2'/>",
        'beasts' => "<path d='M4 20h50q1 7 6 9 -5 3 -5 7t-1 8H4z' fill='#DDAE42'/><path d='M8 24h42q2 4 5 6 -4 3 -4 6t0 4H8z' fill='#8F6A26'/><text x='11' y='38' font-family='Big Shoulders,Impact,sans-serif' font-weight='900' font-size='14' textLength='38' lengthAdjust='spacingAndGlyphs' fill='#F2CF6B'>DUCHESS</text><circle cx='8' cy='23' r='1.500' fill='#5B3F10'/><circle cx='8' cy='41' r='1.500' fill='#5B3F10'/>",
        default => '',
    };
    // the ribbon says how it went: gold for a win, grey for the rest
    return "<svg class='cr-keep' viewBox='0 0 64 64' width='{$size}' height='{$size}' aria-hidden='true' fill='none'>{$d}" . ($ending === 'a' || $ending === 'b' ? "<path d='M46 46h14v16l-7 -5 -7 5z' fill='#E3B53A' stroke='#17171A' stroke-width='1.500'/>" : '') . '</svg>';
}
