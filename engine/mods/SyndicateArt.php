<?php
declare(strict_types=1);

/**
 * Operations, drawn: every moment of a night as the crew sees it, 800 by 300, and the table where it is planned. Built from the
 * same flat shapes as the companies' yards (fa_r() and the rest in FirmArt.php), at night, with one warm light in each.
 */

/** People of the crew, standing. $n of them, from $x, $step apart. */
function syn_men(int $n, float $x, float $y, float $step = 26, float $s = 1.35): string
{
    $o = '';
    $coats = ['#0F1118', '#1D2029', '#15171F', '#22242D', '#12141B', '#1A1C25'];
    for ($i = 0; $i < $n; $i++) {
        $o .= fa_man($x + $i * $step, $y + ($i % 2) * 5, $coats[$i % 6], $i % 3 !== 1, $s, ['#B97F55', '#8A5A3A', '#D9A77E'][$i % 3]);
    }
    return $o;
}

/** Light falling from a point: a lamp in a street, a torch, a window. */
function syn_light(float $x, float $y, float $to, float $wide, string $colour = '#E3B53A', string $strength = '.16'): string
{
    return fa_p("M{$x} {$y}L" . ($x - $wide) . " {$to}H" . ($x + $wide) . 'z', $colour, " opacity='{$strength}'");
}

function syn_lamp(float $x, float $y = 262): string
{
    return syn_light($x, $y - 112, $y, 54) . fa_r($x - 2, $y - 110, 4, 110, '#0B0B0D') . fa_p('M' . ($x - 9) . ' ' . ($y - 108) . 'l3 -14h12l3 14z', '#F2CF6B');
}

function syn_box(float $x, float $y, float $w, float $h, string $wood = '#7E5630'): string
{
    return fa_r($x, $y - $h, $w, $h, $wood) . fa_l("M{$x} " . ($y - $h / 2) . "h{$w}M" . ($x + 5) . ' ' . ($y - $h) . "v{$h}M" . ($x + $w - 5) . ' ' . ($y - $h) . "v{$h}", '#2A2522', 2.5);
}

/** An empty room: wall, floor, skirting. */
function syn_room(string $wall, string $floor, string $trim): string
{
    return fa_r(0, 0, 800, 300, $wall) . fa_r(0, 224, 800, 76, $floor) . fa_r(0, 218, 800, 7, $trim);
}

/** A road at night with a car on it, for getting away. $water: beside a river. */
function syn_road(Closure $r, string $car, string $what = 'car', int $crew = 2): string
{
    $o = fa_back('night', 'clear', $r) . fa_p('M0 300V246L800 226V300z', '#1C1C21') . fa_l('M20 280l70 -3M170 275l70 -3M320 270l70 -3M470 265l70 -3M620 260l70 -3', '#6F6B62', 4);
    $o .= fa_p('M500 250L800 214V262L506 256z', '#F2CF6B', " opacity='.2'");
    return $o . "<g transform='rotate(-1.400 400 260)'>" . ($what === 'truck' ? fa_truck(330, 268, $car, '#2B2D38', 1.55) : fa_car(360, 270, $car, 1.65)) . '</g>' . fa_l('M250 236h70M210 252h90M262 266h50', '#8B877C', 2, " opacity='.45'");
}

function syn_water(float $y): string
{
    $d = '';
    for ($i = 0; $i < 13; $i++) {
        $d .= 'M' . (30 + $i * 61) . ' ' . ($y + 16 + ($i * 29) % 56) . 'q12 -6 24 0t24 0';
    }
    return fa_r(0, $y, 800, 300 - $y, '#0E1A22') . fa_l($d, '#35505C', 2);
}

/** One moment. $art is the plan's, $shot is 'street', 'inside' or 'away'. $crew is how many are in it. $say is what somebody who cannot see it is told. */
function syn_scene(string $art, string $shot, int $crew, string $say): string
{
    $r = art_random(crc32($art . $shot));
    $n = max(1, min(6, $crew));
    $k = "{$art}/{$shot}";
    $town = fn (): string => fa_back('night', 'clear', $r);
    $o = match ($k) {
        'market/street' => $town() . fa_r(60, 92, 620, 148, '#2C3034') . fa_p('M40 96L370 44L700 96z', '#1D2024') . fa_t(370, 84, 'FISH MARKET', 24, '#F2CF6B') . fa_windows(92, 112, 9, 1, [44, 34, 64, 40], $r, 70)
            . fa_r(92, 170, 556, 70, '#14161A') . syn_light(220, 150, 244, 80) . syn_light(500, 150, 244, 80) . fa_r(120, 206, 150, 8, '#6E7A7C') . fa_p('M130 206q14 -14 34 -4q18 -12 36 0q16 -10 40 4z', '#A9B7B8') . fa_r(126, 214, 6, 28, '#0B0B0D') . fa_r(258, 214, 6, 28, '#0B0B0D')
            . fa_r(470, 200, 90, 40, '#4A4F55') . fa_r(480, 188, 30, 14, '#6E8A62') . fa_r(516, 186, 34, 16, '#6E8A62') . fa_c(486, 246, 7, '#0B0B0D') . fa_c(546, 248, 7, '#0B0B0D') . fa_queue(300, 256, 6, $r, 24) . syn_men($n, 580, 268),
        'market/inside' => syn_room('#33383B', '#1D2022', '#24282A') . fa_p('M250 40H550V224H250z', '#1A1D1F') . fa_p('M250 40L310 74V200L250 224zM550 40L490 74V200L550 224z', '#2A2F32') . fa_r(310, 74, 180, 126, '#24292B') . fa_r(372, 104, 56, 96, '#6B4A2E') . fa_c(418, 154, 3, '#E3B53A')
            . fa_r(376, 78, 48, 18, '#0F1113') . fa_t(400, 92, 'OFFICE', 13, '#F2CF6B') . syn_light(400, 40, 262, 150) . fa_r(392, 34, 16, 8, '#F2CF6B') . syn_box(120, 262, 76, 44) . syn_box(136, 218, 62, 38, '#8A6238') . syn_box(610, 266, 84, 48) . fa_p('M616 218q12 -12 26 -2q16 -10 40 2z', '#C9D6DA') . syn_men($n, 300, 268, 70, 1.6),
        'market/away' => $town() . fa_r(0, 130, 300, 110, '#2A2527') . fa_r(200, 60, 34, 80, '#1D191B') . fa_p('M206 60q-20 -20 0 -34q22 -10 8 -24', 'none', " stroke='#5A5A60' stroke-width='9' opacity='.6'") . fa_t(120, 164, 'SMOKEHOUSE', 20, '#D9A93A') . fa_r(0, 240, 800, 60, '#1B1D20')
            . fa_truck(430, 270, '#3E5A60', '#D8D2BE', 1.6) . fa_t(486, 214, 'EELS', 20, '#3E5A60') . syn_lamp(360) . syn_men($n, 250, 274),
        'depot/street' => $town() . fa_r(90, 86, 480, 156, '#4A3A34') . fa_p('M90 86L170 50L250 86L330 50L410 86L490 50L570 86z', '#3A2D29') . fa_t(330, 116, 'WARD & CO. STORAGE', 21, '#E7DFC8', 300) . fa_r(140, 150, 130, 92, '#16161A') . fa_r(300, 150, 130, 92, '#6B5A40') . fa_l('M300 170h130M300 190h130M300 210h130', '#4A3E2C', 3)
            . syn_light(205, 140, 262, 90) . fa_truck(590, 268, '#51303A', '#2B2D38', 1.5) . syn_box(300, 270, 40, 34) . syn_box(344, 270, 40, 34) . syn_box(322, 236, 40, 34) . fa_man(236, 262, '#3E4A5A', true, 1.5) . syn_men($n, 420, 270),
        'depot/inside' => syn_room('#3A2F2A', '#201B19', '#2A211D') . fa_l('M100 0V218M300 0V218M500 0V218M700 0V218', '#2A211D', 12) . fa_r(0, 40, 800, 10, '#2A211D') . fa_r(610, 90, 54, 76, '#5C5956') . fa_l('M622 104h30M622 120h30M622 136h30', '#16151A', 4) . fa_l('M637 90V50', '#16151A', 4)
            . fa_p('M640 168q-26 34 4 58q-44 -8 -38 -46q10 6 12 14q2 -20 22 -26z', '#E08A3A') . fa_p('M640 188q-12 20 4 36q-22 -6 -16 -26z', '#F6E3A0') . syn_light(640, 100, 300, 190, '#E08A3A', '.2') . syn_box(100, 262, 74, 56) . syn_box(180, 262, 74, 56) . syn_box(140, 206, 74, 52) . fa_r(420, 200, 110, 34, '#4B5A48') . fa_r(428, 184, 18, 16, '#A8453C') . fa_r(452, 184, 18, 16, '#5E7A9A') . fa_r(476, 184, 18, 16, '#D9A93A') . syn_men($n, 300, 268, 34, 1.5),
        'depot/away' => fa_back('dawn', 'clear', $r) . fa_p('M120 240V130l40 -18l30 26l44 -30l20 34l60 -12v110z', '#1D191B') . fa_l('M150 240l60 -90M260 240l-30 -70M180 160q40 -40 20 -90M250 150q50 -50 30 -110', '#4A444A', 5, " opacity='.7'") . fa_r(0, 240, 800, 60, '#241F20') . fa_p('M100 246q60 -14 220 -2l30 12H80z', '#131012')
            . fa_car(560, 272, '#2C2A33', 1.3) . fa_man(430, 272, '#6B6154', true, 1.7) . fa_r(440, 212, 20, 26, '#E7DFC8') . fa_l('M444 220h12M444 226h12M444 232h8', '#5C5956', 1.5) . syn_men($n, 480, 276),
        'border/inside' => $town() . fa_r(0, 240, 800, 60, '#232326') . fa_p('M150 104q0 -18 18 -18h440q24 0 30 22l10 60v74H150z', '#7E3B34') . fa_r(170, 108, 440, 50, '#0F1218') . fa_windows(176, 112, 8, 1, [46, 42, 54, 40], $r, 100, '#F2CF6B') . fa_r(150, 176, 498, 6, '#E7DFC8') . fa_t(390, 204, 'ST CECILIA SINGERS', 22, '#E7DFC8', 330)
            . fa_c(236, 244, 22, '#0B0B0D') . fa_c(236, 244, 9, '#8B877C') . fa_c(556, 244, 22, '#0B0B0D') . fa_c(556, 244, 9, '#8B877C') . fa_r(300, 214, 170, 26, '#0F0F12') . syn_box(320, 238, 110, 20) . implode('', array_map(fn (int $i): string => fa_c(199 + 54 * $i, 136, 8, ['#B97F55', '#D9A77E', '#8A5A3A'][$i % 3]) . fa_r(188 + 54 * $i, 143, 22, 11, '#33303D'), range(0, 7)))
            . syn_box(60, 276, 96, 22) . syn_box(70, 254, 96, 22) . syn_men($n, 660, 276),
        'border/street' => $town() . fa_r(560, 120, 120, 120, '#3E3A36') . fa_r(580, 142, 46, 40, '#F2CF6B') . fa_p('M548 120h144l-14 -18h-116z', '#1D191B') . fa_t(620, 208, 'CUSTOMS', 18, '#E7DFC8') . fa_r(0, 240, 800, 60, '#232326') . fa_r(540, 196, 10, 60, '#5C5956') . "<g transform='rotate(-6 545 200)'>" . fa_r(230, 196, 316, 10, '#E7DFC8') . fa_l('M260 201h36M330 201h36M400 201h36M470 201h36', '#A8453C', 10) . '</g>'
            . fa_p('M-10 112h180q22 0 26 20l6 110H-10z', '#7E3B34') . fa_windows(6, 124, 3, 1, [44, 42, 54, 40], $r, 100, '#F2CF6B') . fa_c(150, 246, 22, '#0B0B0D') . fa_c(150, 246, 9, '#8B877C') . fa_p('M202 214L430 176V262z', '#F2CF6B', " opacity='.16'") . fa_man(330, 268, '#3E4A5A', true, 1.6) . syn_light(342, 226, 262, 30) . fa_p('M386 268v-16l-8 -4l2 -8h30l10 -10l10 6l-4 8l-4 24h-5v-14h-20v14z', '#6B4A2E') . syn_men($n, 470, 280),
        'border/away' => $town() . fa_r(80, 110, 220, 132, '#4C4A4A') . fa_p('M70 112L190 34L310 112z', '#33323A') . fa_r(182, 30, 16, 30, '#33323A') . fa_l('M190 8v24M181 16h18', '#E3B53A', 4) . fa_p('M168 242v-70q22 -34 44 0v70z', '#F2CF6B') . fa_p('M100 200v-40q13 -20 26 0v40zM254 200v-40q13 -20 26 0v40z', '#E3B53A') . fa_t(410, 140, 'la la la', 22, '#8B877C') . fa_r(0, 240, 800, 60, '#1D1E22')
            . fa_truck(480, 270, '#2B3A3C', '#4A3B2B', 1.7) . syn_box(420, 272, 50, 20) . syn_men($n, 330, 276),
        'tunnel/street' => fa_r(0, 0, 800, 300, '#10141C') . fa_c(640, 54, 20, '#E6E0CC') . fa_r(0, 70, 800, 130, '#2C2A2C') . fa_l('M0 100h800M0 130h800M0 160h800M60 70v30M180 100v30M300 70v30M420 100v30M540 70v30M660 100v30M120 130v30M360 130v30M600 130v30', '#201E20', 3) . fa_p('M330 200v-66q70 -56 140 0v66z', '#0B0B0D') . fa_p('M340 200v-60q60 -46 120 0v60z', '#5A4038') . fa_l('M352 150h96M352 180h96', '#2A1F1B', 6) . fa_c(440, 166, 6, '#C9A24A')
            . fa_p('M0 200h800v40Q400 262 0 236z', '#3A322C') . syn_water(250) . fa_l('M40 214q30 -8 60 0M560 220q40 -8 90 2M210 226q30 -6 50 2', '#2A241F', 4) . syn_light(500, 180, 236, 46) . fa_c(500, 180, 5, '#F2CF6B') . fa_p('M620 262q60 26 130 0l-12 22h-104z', '#4A3B2B') . syn_men($n, 220, 236, 30),
        'tunnel/inside' => fa_r(0, 0, 800, 300, '#151316') . fa_p('M60 300V150Q400 -60 740 150V300z', '#2E2826') . fa_l('M100 300V166Q400 -24 700 166V300M150 300V180Q400 20 650 180V300', '#231E1D', 6) . fa_r(330, 44, 140, 14, '#6B4A2E') . fa_l('M340 51h120', '#2A1F1B', 3) . syn_light(400, 58, 270, 130) . fa_l('M380 58V250M420 58V250M380 90h40M380 120h40M380 150h40M380 180h40M380 210h40', '#8B877C', 4)
            . fa_barrel(170, 262, 1.7) . fa_barrel(212, 266, 1.7) . fa_barrel(191, 224, 1.7) . syn_box(560, 266, 60, 36) . syn_box(624, 266, 60, 36) . syn_box(592, 230, 60, 36) . fa_man(400, 172, '#1B1D26', true, 1.4) . syn_men(max(1, $n - 1), 450, 270, 30, 1.5),
        'tunnel/away' => fa_back('night', 'clear', $r, true) . fa_r(0, 96, 800, 74, '#2C2A2C') . fa_l('M0 120h800M0 146h800', '#201E20', 3) . fa_p('M120 170v-40q40 -34 80 0v40z', '#0B0B0D') . syn_water(168) . fa_p('M300 206h270q-14 44 -46 46H346q-32 -4 -46 -46z', '#4A3B2B') . fa_r(296, 200, 278, 8, '#6B5238') . syn_box(400, 200, 40, 24) . syn_box(442, 200, 40, 24) . syn_box(421, 176, 40, 24) . fa_l('M330 214L250 262M540 214L620 262', '#8B877C', 5)
            . syn_men(min(3, $n), 330, 204, 24, 1.2) . fa_p('M640 188h110l-14 24h-84zM670 188v-18h40v18z', '#1B2230') . fa_c(690, 166, 3, '#A8453C'),
        'chapel/street' => fa_back('dawn', 'fog', $r) . fa_r(0, 240, 800, 60, '#2A2829') . fa_r(330, 100, 16, 146, '#3A383A') . fa_r(520, 100, 16, 146, '#3A383A') . fa_c(338, 94, 10, '#3A383A') . fa_c(528, 94, 10, '#3A383A') . fa_l('M346 130Q433 60 520 130M360 240V128M384 240V112M410 240V102M456 240V102M482 240V112M506 240V128', '#17171B', 4) . fa_l('M0 150h330M536 150h264M20 150v90M60 150v90M100 150v90M140 150v90M180 150v90M220 150v90M260 150v90M300 150v90M570 150v90M610 150v90M650 150v90M690 150v90M730 150v90M770 150v90', '#1D1D22', 4)
            . fa_car(40, 272, '#0B0B0D', 1.6) . fa_car(610, 272, '#101015', 1.6) . fa_c(110, 206, 12, '#E7DFC8') . fa_c(126, 202, 9, '#A8453C') . fa_c(682, 206, 12, '#E7DFC8') . fa_c(698, 202, 9, '#8A5F9A') . fa_man(433, 268, '#33303D', true, 1.5) . syn_men($n, 230, 276, 22) . fa_queue(480, 274, 5, $r, 22) . fa_weather('fog', $r),
        'chapel/inside' => syn_room('#38333A', '#1F1B20', '#2A252B') . fa_p('M340 170V70q60 -60 120 0v100z', '#5A4C6A') . fa_p('M352 166V78q48 -44 96 0v88z', '#8A6A9A') . fa_l('M400 40v130M352 110h96', '#38333A', 5) . fa_p('M400 78l26 26l-26 26l-26 -26z', '#E3B53A') . syn_light(400, 60, 290, 190, '#C79ADB', '.12')
            . fa_r(190, 232, 180, 10, '#4A3B2B') . fa_p('M196 232l16 -34h136l16 34z', '#6B4A2E') . fa_l('M226 218h108', '#E3B53A', 4) . fa_r(430, 232, 180, 10, '#4A3B2B') . fa_p('M436 232l16 -34h136l16 34z', '#6B4A2E') . fa_l('M466 218h108', '#E3B53A', 4) . fa_l('M120 226V120M680 226V120', '#8B877C', 5) . fa_p('M120 120q-8 -12 0 -24q8 12 0 24zM680 120q-8 -12 0 -24q8 12 0 24z', '#F6E3A0') . fa_c(120, 110, 30, '#F2CF6B', " opacity='.12'") . fa_c(680, 110, 30, '#F2CF6B', " opacity='.12'") . syn_men($n, 330, 280, 40, 1.5),
        'chapel/away' => fa_back('dawn', 'cloud', $r) . fa_p('M0 300V240Q300 210 800 236V300z', '#2B2A28') . fa_p('M90 200h330q30 0 40 24l6 34H84z', '#0B0B0D') . fa_r(112, 208, 150, 34, '#33323A') . fa_p('M126 240l8 -20h108l8 20z', '#6B4A2E') . fa_p('M300 208h84q16 0 22 26H300z', '#33323A') . fa_c(150, 262, 20, '#17171B') . fa_c(150, 262, 8, '#8B877C') . fa_c(400, 262, 20, '#17171B') . fa_c(400, 262, 8, '#8B877C') . fa_c(180, 196, 8, '#E7DFC8') . fa_c(196, 194, 10, '#A8453C') . fa_c(214, 196, 8, '#E7DFC8')
            . fa_car(500, 264, '#2C2A33', 1.1) . fa_car(610, 262, '#33303D', 1) . fa_car(710, 260, '#2A2F38', .9) . fa_man(40, 270, '#3A2A24', false, 1.4),
        'exchange/street' => $town() . fa_r(0, 240, 800, 60, '#17171B') . fa_r(250, 120, 240, 122, '#4A3A34') . fa_l('M250 144h240M250 168h240M250 192h240M250 216h240', '#3A2D29', 3) . fa_r(336, 158, 66, 84, '#5C5956') . fa_p('M369 170l18 30h-36z', '#E3B53A') . fa_l('M369 180v10M369 194v2', '#16151A', 3) . fa_l('M280 120V70M460 120V70M280 80h180M280 70L60 40M460 70L760 34M370 80L390 20', '#0B0B0D', 4) . fa_c(280, 70, 6, '#8B877C') . fa_c(460, 70, 6, '#8B877C')
            . fa_p('M424 60l-14 26h12l-10 24l28 -32h-13l10 -18z', '#F6EBCB') . syn_light(420, 80, 262, 120, '#C9D6DA', '.12') . syn_men($n, 520, 270),
        'exchange/inside' => syn_room('#1B2028', '#14171D', '#10131A') . fa_r(120, 24, 560, 150, '#232A34') . fa_l('M260 24v150M400 24v150M540 24v150M120 100h560', '#1B2028', 8) . implode('', array_map(fn (int $i): string => fa_r(40 + ($i % 6) * 130, 190 + intdiv($i, 6) * 44, 96, 10, '#4A3B2B') . fa_r(48 + ($i % 6) * 130, 200 + intdiv($i, 6) * 44, 6, 26, '#2A2119') . fa_r(124 + ($i % 6) * 130, 200 + intdiv($i, 6) * 44, 6, 26, '#2A2119') . fa_r(60 + ($i % 6) * 130, 182 + intdiv($i, 6) * 44, 26, 8, '#C9C2AC'), range(0, 11)))
            . fa_p('M250 200L470 150V262z', '#F2CF6B', " opacity='.3'") . fa_r(300, 226, 96, 10, '#7E5630') . fa_p('M316 226l6 -18h50l6 18z', '#E7DFC8') . syn_light(700, 120, 240, 40) . fa_man(716, 214, '#3E4A5A', true, 1.3) . syn_men($n, 160, 284, 34, 1.5),
        'exchange/away' => fa_r(0, 0, 800, 300, '#0A0C12') . fa_c(610, 50, 18, '#E6E0CC') . fa_p('M0 240V110h90V80h110v40h100V60h130v60h110V90h120v40h140v110z', '#14171F') . fa_windows(20, 126, 10, 3, [18, 20, 78, 34], $r, 4) . fa_r(0, 240, 800, 60, '#121317') . fa_queue(40, 268, 15, $r, 38) . syn_light(240, 226, 270, 24) . fa_c(240, 226, 5, '#F2CF6B') . syn_light(560, 226, 270, 24) . fa_c(560, 226, 5, '#F2CF6B') . fa_car(620, 286, '#0B0B0D', 1.5) . syn_men($n, 360, 288, 28, 1.5),
        'gallery/street' => syn_room('#4A2F34', '#2A1C1F', '#C9A24A') . fa_r(290, 40, 220, 140, '#C9A24A') . fa_r(304, 54, 192, 112, '#2F4A50') . fa_p('M304 166V130q50 -40 96 -10q50 -30 96 6v40z', '#4B5A48') . fa_c(452, 82, 13, '#F1C27A') . syn_light(400, 10, 190, 150) . fa_r(90, 60, 110, 90, '#8B6A2E') . fa_r(100, 70, 90, 70, '#5E3230') . fa_r(600, 60, 110, 90, '#8B6A2E') . fa_r(610, 70, 90, 70, '#33505A')
            . fa_l('M270 236q130 30 260 0', '#A8453C', 6) . fa_r(262, 196, 8, 52, '#C9A24A') . fa_r(530, 196, 8, 52, '#C9A24A') . fa_man(400, 236, '#0B0B0D', false, 1.5) . fa_queue(70, 276, 7, $r, 28) . syn_men($n, 580, 280, 30, 1.45),
        'gallery/inside' => fa_r(0, 0, 800, 300, '#17141A') . fa_r(0, 224, 800, 76, '#221A1C') . fa_l('M0 240h800M0 262h800M120 224v16M320 240v22M560 224v16M680 240v22', '#17141A', 3) . fa_r(200, 60, 170, 120, '#C9A24A') . fa_r(212, 72, 146, 96, '#17141A') . fa_r(440, 86, 146, 96, '#2F4A50') . fa_p('M440 182V150q38 -30 73 -8q38 -24 73 4v36z', '#4B5A48') . fa_c(552, 108, 10, '#F1C27A') . fa_l('M440 86h146v96h-146z', '#8B6A2E', 4) . fa_p('M700 150L300 40V230z', '#F2CF6B', " opacity='.2'") . fa_c(704, 150, 7, '#F2CF6B') . syn_men($n, 480, 280, 46, 1.6),
        'gallery/away' => syn_room('#3A2A2E', '#231A1C', '#C9A24A') . fa_r(560, 150, 90, 80, '#6B4A2E') . fa_p('M552 150h106l-10 -14h-86z', '#8A6238') . fa_man(605, 146, '#0B0B0D', false, 1.6) . fa_l('M622 100l26 -22', '#C9A24A', 7) . fa_r(640, 66, 24, 14, '#8A6238') . fa_r(690, 90, 90, 66, '#C9A24A') . fa_r(698, 98, 74, 50, '#2F4A50') . syn_light(605, 0, 234, 120) . fa_queue(40, 262, 12, $r, 38) . fa_queue(24, 284, 12, $r, 40) . fa_l('M196 214V170', '#D9A77E', 7) . fa_r(184, 148, 26, 24, '#E7DFC8') . fa_t(197, 166, '12', 16, '#16151A') . syn_men($n, 470, 286, 24, 1.3),
        'bridge/street' => $town() . syn_water(226) . fa_p('M0 214h800v16H0z', '#33323A') . fa_l('M0 214Q200 60 400 214Q600 60 800 214', '#3E3D45', 8) . fa_l('M100 214v-72M200 214V138M300 214v-72M500 214v-72M600 214V138M700 214v-72', '#33323A', 4) . fa_r(330, 90, 140, 126, '#4C4A4A') . fa_p('M318 92h164l-24 -26H342z', '#2A2730') . fa_r(350, 112, 100, 46, '#F2CF6B') . fa_l('M376 158l-8 -30M400 158l6 -34M424 158l-4 -28', '#0B0B0D', 5) . fa_r(386, 168, 32, 48, '#1D1D22') . syn_men($n, 480, 214, 26, 1.2),
        'bridge/inside' => fa_back('night', 'clear', $r, true) . syn_water(214) . fa_r(130, 170, 34, 130, '#33323A') . fa_r(636, 170, 34, 130, '#33323A') . fa_p('M0 170h150v16H0zM650 170h150v16H650z', '#3E3D45') . "<g transform='rotate(-20 150 178)'>" . fa_r(150, 170, 232, 16, '#4C4B55') . fa_truck(196, 172, '#5A6B4A', '#6E7A5C', 1.3) . '</g>' . "<g transform='rotate(20 650 178)'>" . fa_r(418, 170, 232, 16, '#4C4B55') . '</g>' . fa_truck(4, 172, '#5A6B4A', '#6E7A5C', 1) . fa_truck(680, 172, '#5A6B4A', '#6E7A5C', 1)
            . fa_c(150, 176, 12, '#8B877C') . fa_c(650, 176, 12, '#8B877C') . fa_c(300, 60, 4, '#A8453C') . syn_men(min(3, $n), 560, 170, 22, 1),
        'bridge/away' => fa_back('night', 'clear', $r, true) . fa_r(0, 60, 800, 18, '#33323A') . fa_r(90, 78, 40, 140, '#2A2930') . fa_r(670, 78, 40, 140, '#2A2930') . syn_water(208) . fa_l('M400 78v84', '#8B877C', 4) . syn_box(362, 200, 76, 42, '#5A6B4A') . fa_l('M362 158L400 140L438 158', '#8B877C', 3) . fa_p('M220 214h380l-26 44H246z', '#4A3230') . fa_r(214, 208, 392, 8, '#6B4A40') . fa_r(520, 172, 56, 36, '#33303D') . fa_r(532, 180, 20, 14, '#F2CF6B') . syn_box(270, 208, 50, 26, '#5A6B4A') . syn_box(322, 208, 50, 26, '#5A6B4A') . syn_men($n, 440, 210, 16, 1)
            . fa_p('M700 206h80l-10 20h-62z', '#1B2230') . fa_c(730, 194, 4, '#8FE0B5') . fa_c(748, 194, 4, '#A8453C'),
        'plain/inside' => syn_room('#2F2C33', '#1C1A1F', '#24212A') . fa_r(300, 60, 200, 162, '#4C4B55') . fa_r(312, 72, 176, 138, '#5C5B66') . fa_c(400, 140, 34, '#33323A') . fa_l('M400 112v56M372 140h56M380 120l40 40M420 120l-40 40', '#C9A24A', 5) . fa_c(400, 140, 8, '#C9A24A') . fa_r(486, 90, 8, 24, '#26262B') . fa_r(486, 168, 8, 24, '#26262B') . fa_p('M160 170L420 60V230z', '#F2CF6B', " opacity='.18'") . syn_box(560, 262, 70, 44) . syn_men($n, 190, 278, 34, 1.6),
        'plain/street' => $town() . fa_r(260, 70, 250, 172, '#33303A') . fa_windows(282, 90, 5, 3, [28, 30, 44, 44], $r, 14) . fa_r(364, 204, 40, 38, '#0B0B0D') . fa_r(0, 240, 800, 60, '#17171B') . syn_lamp(570) . fa_car(620, 280, '#1D2029', 1.4) . syn_men($n, 150, 276, 28),
        default => syn_road($r, ['#51303A', '#2B3A3C', '#3E4A5A'][$r(0, 2)], 'car', $n),
    };
    return "<svg class='syn-art' viewBox='0 0 800 300' role='img' aria-label='" . e($say) . "'>{$o}</svg>";
}

/** The table: a lamp, the plan pinned down at its corners, and the three strands filling in as the turns are put in. $strands are 0 to 100. */
function syn_table(array $plan, array $strands, int $filled, int $seed): string
{
    $o = fa_r(0, 0, 800, 300, '#141216') . "<ellipse cx='400' cy='178' rx='392' ry='150' fill='#4A3424'/><ellipse cx='400' cy='170' rx='384' ry='142' fill='#5E4430'/>" . "<ellipse cx='400' cy='160' rx='290' ry='112' fill='#F2CF6B' opacity='.13'/>";
    $r = art_random($seed * 7 + 3);
    // the plan: streets, and the way out, which is drawn in as far as it has been driven
    $d = '';
    for ($i = 0; $i < 7; $i++) {
        $d .= 'M' . (252 + $i * 48) . ' 84v148M236 ' . (96 + $i * 21) . 'h328';
    }
    $o .= "<g transform='rotate(-2 400 160)'>" . fa_r(230, 74, 340, 168, '#26384A') . fa_l($d, '#3B5268', 2) . fa_r(300, 117, 44, 38, '#7F9BB2') . fa_r(396, 159, 92, 40, '#7F9BB2') . fa_r(444, 96, 44, 38, '#5E7A92') . fa_t(400, 235, strtoupper($plan['name']), 13, '#DCE6EC', 310)
        . fa_l('M442 178H396V138H348V96H252V222', '#5E7A92', 3, " stroke-dasharray='4 7'") . "<path d='M442 178H396V138H348V96H252V222' fill='none' stroke='#E3B53A' stroke-width='5' pathLength='100' stroke-dasharray='{$strands['away']} 200'/>" . fa_c(442, 178, 7, '#A8453C') . '</g>';
    foreach ([[234, 84], [566, 72], [240, 248], [572, 234]] as [$x, $y]) {
        $o .= fa_c($x, $y, 7, '#8B877C') . fa_c($x - 2, $y - 2, 2.5, '#D8D2BE');
    }
    // tools, laid out one after another
    $kit = [fa_l('M92 120l58 -30M150 90q14 -4 12 -16', '#8B877C', 7), fa_l('M96 158h44', '#C9A24A', 6) . fa_c(150, 158, 11, 'none', " stroke='#C9A24A' stroke-width='6'") . fa_l('M100 158v12M112 158v9', '#C9A24A', 5), fa_r(88, 186, 74, 32, '#7E3B34') . fa_r(112, 178, 26, 8, '#5E2A25') . fa_r(120, 198, 10, 6, '#D8D2BE'),
        fa_l('M184 122v52', '#6B4A2E', 8) . fa_r(170, 108, 30, 16, '#8B877C'), fa_l('M178 196q30 -14 14 20q-20 20 8 24', '#A8453C', 5)];
    foreach ($kit as $i => $thing) {
        $o .= "<g opacity='" . ($strands['tools'] >= 20 * ($i + 1) ? '1' : '.16') . "'>{$thing}</g>";
    }
    // what has been seen: photographs and notes
    for ($i = 0; $i < 5; $i++) {
        [$x, $y, $turn] = [612 + ($i % 2) * 66 + $r(-4, 4), 92 + intdiv($i, 2) * 46 + ($i % 2) * 14, $r(-14, 14)];
        $o .= "<g transform='translate({$x} {$y}) rotate({$turn})' opacity='" . ($strands['scout'] >= 20 * ($i + 1) ? '1' : '.16') . "'>" . fa_r(0, 0, 54, 42, '#E7DFC8') . fa_r(5, 5, 44, 26, ['#3E4A5A', '#4B5A48', '#5A4038', '#33303D', '#4A4F55'][$i]) . fa_c(20 + $i * 3, 19, 5, '#E7DFC8', " opacity='.7'") . fa_r(16 + $i * 3, 24, 9, 7, '#E7DFC8', " opacity='.7'") . '</g>';
    }
    // a hat on the edge of the table for everybody who is in
    for ($i = 0; $i < count($plan['crew']); $i++) {
        $x = 400 + ($i - (count($plan['crew']) - 1) / 2) * 62;
        $o .= $i < $filled ? "<ellipse cx='{$x}' cy='282' rx='25' ry='8' fill='#0E0E12'/>" . fa_p('M' . ($x - 15) . ' 281q0 -22 6 -23q9 4 18 0q6 1 6 23z', '#1D1D24') . fa_l('M' . ($x - 15) . ' 276h30', '#A8453C', 4) : "<ellipse cx='{$x}' cy='282' rx='24' ry='7' fill='none' stroke='#8B877C' stroke-width='2' stroke-dasharray='5 5'/>";
    }
    $say = "The plan for {$plan['name']} on a table under a lamp. {$filled} of " . count($plan['crew']) . " places taken. Tools {$strands['tools']} percent, scouting {$strands['scout']}, the getaway {$strands['away']}.";
    return "<svg class='syn-art' viewBox='0 0 800 300' role='img' aria-label='" . e($say) . "'>{$o}</svg>";
}
