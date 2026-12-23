<?php
declare(strict_types=1);

/**
 * LMCodes: a person at full length, 400 by 640: the head from engine/Person.php on a body in the clothes of engine/Clothes.php,
 * in one of a few poses, in front of one of a few places. The lamp is still high on the left.
 *
 * Bodies are built from the middle line $x: a shape for the coat, tapering limbs, and hands. A pose is only the
 * places of the elbows, hands, knees and feet, so a coat needs drawing once and works in all of them.
 */
/** pose => [name, left elbow, left hand, right elbow, right hand, left knee, left foot, right knee, right foot, how far down the body sits]. Hands and feet are from the middle line; a hand of null is out of sight. */
const MCC_POSES = [
    'easy' => ['Hands in your pockets', [-68, 248], null, [68, 250], null, [-21, 466], [-27, 588], [25, 464], [36, 586], 0],
    'crossed' => ['Arms folded', [-62, 252], [22, 232], [62, 254], [-20, 250], [-24, 466], [-34, 588], [24, 466], [34, 588], 0],
    'hip' => ['One hand on your hip', [-90, 246], [-40, 290], [60, 254], [58, 328], [-26, 464], [-40, 586], [18, 466], [20, 590], 0],
    'brim' => ['A hand to the brim', [-66, 250], null, [92, 204], [44, 96], [-22, 466], [-28, 588], [24, 464], [38, 586], 0],
    'walk' => ['Walking', [-60, 250], [-78, 318], [58, 250], [72, 312], [-34, 458], [-50, 592], [26, 462], [58, 572], 0],
    'lean' => ['Leaning', [-66, 246], null, [64, 252], [-14, 256], [-12, 466], [-6, 590], [34, 452], [-34, 584], 0],
    'behind' => ['Hands behind your back', [-66, 246], null, [66, 246], null, [-24, 466], [-32, 588], [24, 466], [32, 588], 0],
    'sit' => ['Sitting', [-58, 336], [-14, 424], [58, 336], [16, 428], [-48, 482], [-44, 590], [48, 482], [44, 590], 92],
];
const MCC_PLACES = ['alley' => 'An alley', 'office' => 'An office, late', 'harbour' => 'The harbour', 'roof' => 'A rooftop', 'bar' => 'A bar', 'stage' => 'A stage', 'lineup' => 'The line-up', 'rain' => 'Rain', 'station' => 'The station', 'parlour' => 'A parlour', 'snow' => 'First snow', 'plain' => 'Plain card'];

/** A limb through points of [x, y, half width], in one colour. */
function fig_limb(array $pts, string $fill): string
{
    $d = '';
    foreach ($pts as $i => [$x, $y, $r]) {
        $d .= 'M' . round($x - $r, 1) . ' ' . round($y, 1) . "a{$r} {$r} 0 1 0 " . 2 * $r . " 0a{$r} {$r} 0 1 0 -" . 2 * $r . ' 0z';
        if ($i > 0) {
            [$px, $py, $pr] = $pts[$i - 1];
            $len = max(1, hypot($x - $px, $y - $py));
            $nx = -($y - $py) / $len;
            $ny = ($x - $px) / $len;
            $d .= 'M' . round($px + $nx * $pr, 1) . ' ' . round($py + $ny * $pr, 1) . 'L' . round($x + $nx * $r, 1) . ' ' . round($y + $ny * $r, 1) . ' ' . round($x - $nx * $r, 1) . ' ' . round($y - $ny * $r, 1) . ' ' . round($px - $nx * $pr, 1) . ' ' . round($py - $ny * $pr, 1) . 'z';
        }
    }
    return px_path($d, $fill);
}

/** The place they are standing in. */
function fig_place(string $place): string
{
    $all = fn (string $c): string => "<path d='M0 0h400v640H0z' fill='{$c}'/>";
    $floor = fn (string $c, int $y = 560): string => px_path("M0 {$y}H400V640H0z", $c);
    switch ($place) {
        case 'alley':
            $bricks = '';
            foreach ([[20, 60], [70, 90], [30, 180], [84, 210], [16, 300], [66, 330], [36, 420], [90, 450], [300, 300], [340, 420], [310, 480]] as [$x, $y]) {
                $bricks .= "M{$x} {$y}h34v12h-34z";
            }
            return $all('#1B1613') . px_path('M210 0h190v560H150z', '#4B361A') . px_path('M286 0h114v560H226z', '#A9762A') . px_path($bricks, '#2E2621') . px_path('M322 150h12v430h-12z', '#0D0B0C') . px_path('M306 150l10-34h24l10 34z', '#0D0B0C') . px_path('M314 150l6-26h16l6 26z', '#FFE3A0') . $floor('#120F0E') . px_path('M190 640l60-80h120l30 40v40z', '#6A4A1C') . px_path('M40 500h70v66H40zM34 490h82v12H34z', '#0E0C0D');
        case 'office':
            return $all('#1A1712') . implode('', array_map(fn (int $i): string => px_path('M170 ' . ($i * 38 - 60) . 'l230-50v24l-230 50z', '#C98F3D'), range(1, 14))) . px_path('M0 420h120v150H0zM0 404h134v18H0z', '#0F0C0B') . px_path('M30 404v-60h-14l12-30h40l12 30H64v60z', '#2E6A4C') . px_path('M20 344h56l16 60H10z', '#E9C66A', "opacity='.28'") . $floor('#0F0C0B') . px_path('M170 640l30-80h200v80z', '#3C2C16');
        case 'harbour':
            return $all('#0B1A20') . "<circle cx='290' cy='150' r='92' fill='#9CB9B4'/>" . px_path('M0 360h400v220H0z', '#0E2A31') . px_path('M230 372h150v8H230zM250 398h110v7H250zM214 424h170v8H214zM270 452h70v7h-70z', '#7FA39E') . px_path('M0 360V210h26v-90h12v90h100v14H56v136zM138 224h6v60h-6zM128 284h26v20h-26z', '#050B0E') . px_path('M290 360l12-34h70l16-26h12v60z', '#050B0E') . $floor('#0A1013') . px_path('M0 560h400v10H0z', '#22383C') . px_path('M326 520h36v46h-36zM318 508h52v16h-52z', '#040708');
        case 'roof':
            return $all('#141A2B') . px_path('M180 0h220v560H180z', '#22304B') . "<circle cx='320' cy='110' r='60' fill='#C6D2DE'/>" . px_path('M0 560V330h50v-60h60v90h40V240h70v140h50V290h60v60h70v210z', '#0B0F1A') . px_path('M170 260h8v12h-8zM192 290h8v12h-8zM170 320h8v12h-8zM66 300h8v12h-8zM286 320h8v12h-8zM306 350h8v12h-8zM24 360h8v12h-8zM356 400h8v12h-8zM192 380h8v12h-8z', '#F2C14E') . px_path('M36 520l14-130h-8V300l40-26 40 26v90h-8l14 130h-10l-12-100H58L46 520z', '#05070D') . $floor('#080A12') . px_path('M0 540h400v26H0z', '#111728');
        case 'bar':
            $b = '';
            foreach ([[206, 60, 30], [234, 44, 46], [262, 66, 24], [288, 50, 40], [316, 58, 32], [344, 42, 48], [370, 62, 28]] as $i => [$x, $h, $k]) {
                $b .= px_path("M{$x} " . (200 - $h) . "h6v14q8 4 8 12v" . ($h - 26) . "h-22v-" . ($h - 26) . 'q0-8 8-12z', ['#8E2A2E', '#C98F3D', '#3F7A5A', '#D9A93A'][$i % 4]) . px_path("M{$x} " . (320 - $k - 14) . "h6v14q8 4 8 12v" . ($k - 12) . "h-22v-" . ($k - 12) . 'q0-8 8-12z', ['#C98F3D', '#3F6E8A', '#8E2A2E'][$i % 3]);
            }
            return $all('#160E10') . px_path('M180 70h220v300H180z', '#4B2219') . $b . px_path('M180 200h220v8H180zM180 320h220v8H180z', '#1A0D0C') . px_path('M0 400h400v30H0z', '#6E3A20') . px_path('M0 430h400v140H0z', '#241312') . px_path('M20 446h90v110H20zM290 446h90v110h-90z', '#170C0C') . "<circle cx='66' cy='130' r='46' fill='#7E2A2C'/><circle cx='66' cy='130' r='30' fill='#E3A24A'/>" . $floor('#0F0809');
        case 'stage':
            $f = '';
            for ($i = 0; $i < 9; $i++) {
                $f .= px_path('M' . ($i * 46 - 8) . ' 0h22l4 540h-30z', $i > 4 ? '#A3262F' : '#6A171F');
            }
            return $all('#4A1017') . $f . px_path('M0 0h400v36q-50 40-100 0-50 40-100 0-50 40-100 0-50 40-100 0z', '#C2343A') . px_path('M110 0h110l110 580H60z', '#FFE3A0', "opacity='.13'") . $floor('#22100E', 540) . "<ellipse cx='200' cy='594' rx='170' ry='34' fill='#C98F3D' opacity='.55'/>" . px_path('M0 620h400v20H0z', '#0C0607');
        case 'lineup':
            $n = '';
            foreach ([70, 160, 250, 340, 430] as $i => $y) {
                $n .= px_path("M0 {$y}h400v3H0zM0 " . ($y + 45) . 'h30v3H0zM370 ' . ($y + 45) . 'h30v3h-30z', '#4A4740') . "<text x='14' y='" . ($y - 8) . "' font-family='Arial Narrow,Arial,sans-serif' font-weight='700' font-size='26' fill='#4A4740'>" . (7 - $i) . "</text><text x='372' y='" . ($y - 8) . "' font-family='Arial Narrow,Arial,sans-serif' font-weight='700' font-size='26' fill='#4A4740'>" . (7 - $i) . '</text>';
            }
            return $all('#A79D88') . px_path('M250 0h150v560H290z', '#C3B99F') . $n . $floor('#5B5548') . px_path('M0 552h400v10H0z', '#3E3A32');
        case 'rain':
            return $all('#0F151C') . px_path('M190 0h210v560H150z', '#1E2D3A') . "<circle cx='330' cy='330' r='90' fill='#35506180'/><circle cx='300' cy='430' r='22' fill='#FFE9B8'/><circle cx='372' cy='430' r='22' fill='#FFE9B8'/>" . px_path('M262 430q4-50 30-52l16-34h56l16 34h20v90H262z', '#070A0E') . "<circle cx='292' cy='426' r='16' fill='#FFE9B8'/><circle cx='380' cy='426' r='16' fill='#FFE9B8'/>" . px_path('M276 440L190 560h120zM366 440l-20 120h54V452z', '#FFE9B8', "opacity='.16'") . $floor('#0A0F14') . px_path('M210 600h160v6H210zM250 618h120v5H250z', '#FFE9B8', "opacity='.4'")
                . px_line('M30 40l-14 60M90 160l-16 70M40 300l-14 60M120 420l-16 70M160 60l-14 60M240 130l-16 70M320 60l-14 60M380 200l-16 70M250 300l-14 60M60 500l-12 50M390 40l-10 44', '#7E9AAE', 3, "opacity='.7'");
        case 'station':
            return $all('#1B1A1E') . px_path('M0 0h400v120Q200 20 0 120z', '#0D0D10') . px_path('M40 560V260q60-90 120 0v300zM240 560V260q60-90 120 0v300z', '#C98F3D') . px_line('M100 210v350M300 210v350M40 330h120M40 430h120M240 330h120M240 430h120', '#1B1A1E', 8) . "<circle cx='200' cy='120' r='46' fill='#0D0D10'/><circle cx='200' cy='120' r='38' fill='#EDE3CC'/>" . px_line('M200 120V94M200 120l16 14', '#0D0D10', 5) . $floor('#121116') . px_path('M50 640l30-80h70l-10 80zM250 640l0-80h80l30 80z', '#7A5524');
        case 'parlour':
            $w = '';
            foreach ([24, 74, 124, 224, 274, 324, 374] as $i => $x) {
                foreach ([50, 130, 210, 290, 370] as $j => $y) {
                    $yy = $y + ($i % 2) * 40;
                    $w .= "M{$x} {$yy}q10 14 0 28q-10-14 0-28z";
                }
            }
            return $all('#23352F') . px_path('M230 0h170v560H190z', '#31493F') . px_path($w, '#4C6A58') . px_path('M250 90h120v150H250z', '#8A6428') . px_path('M264 104h92v122h-92z', '#141E1E') . px_path('M264 226v-40l26-30 20 24 16-14 30 34v26z', '#5A7A70') . px_path('M0 470h400v96H0z', '#17211D') . px_path('M20 560V380q0-30 30-30h70v210z', '#6E2A2E') . px_path('M10 560V440q0-16 18-16h18v136z', '#4E1C22') . $floor('#130F0E') . "<ellipse cx='200' cy='600' rx='180' ry='28' fill='#5B2328'/>";
        case 'snow':
            $s = '';
            for ($i = 0; $i < 46; $i++) {
                $s .= "<circle cx='" . ($i * 137 % 400) . "' cy='" . ($i * 211 % 560) . "' r='" . (2 + $i % 4) . "'/>";
            }
            return $all('#1C2432') . px_path('M190 0h210v560H150z', '#33435A') . px_path('M0 560V300l60-60 60 60v90h60V250h90v120l50-50 80 70v170z', '#121826') . px_path('M0 300l60-60 60 60v12l-60-56-60 56zM180 250h90v12h-90zM270 370l50-50 80 70v12l-80-66-50 48z', '#D7DEE6') . px_path('M34 340h22v30H34zM206 300h20v28h-20zM312 390h22v30h-22z', '#F2C14E') . px_path('M0 556q100-18 200 0t200-2v90H0z', '#C3CDD8') . px_path('M210 640q30-60 190-66v66z', '#EDF1F4') . "<g fill='#EDF1F4'>{$s}</g>";
    }
    return $all('#B7AC94') . px_path('M210 0h190v640H170z', '#C9BFA8') . $floor('#9A8F78', 590);
}

/** Somebody's whole length. $pose and $place are keys of the lists above. $alone: with nothing behind them, to stand in another picture. */
function figure_svg(array $look, string $pose = 'easy', string $place = 'alley', bool $alone = false): string
{
    $p = person_clean($look);
    $u = 'b' . substr(md5(json_encode($p) . $pose . $place), 0, 6);
    [$name, $le, $lh, $re, $rh, $lk, $lf, $rk, $rf, $sit] = MCC_POSES[$pose] ?? MCC_POSES['easy'];
    $place = isset(MCC_PLACES[$place]) ? $place : 'alley';
    $x = 200;
    [$sh, $wa, $hi] = ['slim' => [43, 27, 32], 'even' => [49, 32, 35], 'broad' => [59, 40, 39], 'heavy' => [62, 55, 52]][$p['build']];
    [, , , , , $skin, $shade] = $head = person_head($p, $u);
    $get = fn (string $slot): ?array => clothes_piece($p['wear'][$slot] ?? '');
    $coat = $get('coat') ?? clothes_piece('braces');
    [$c, $b] = $coat['col'];
    $b = $b === '' ? $c : $b;
    $style = $coat['style'];
    $d = px_mix($c, MCC_INK, .5);
    $dd = px_mix($c, MCC_INK, .74);
    $l = px_mix($c, '#FFE9C4', .22);
    $bd = px_mix($b, MCC_INK, .45);
    $frock = in_array($style, ['dress', 'dots', 'gown'], true);

    // what is below: their own choice, or what goes with the coat
    $legs = $get('legs') ?? match (true) {
        $frock => null,
        $style === 'fitted' => ['style' => 'pencil', 'col' => [$c, $c]],
        $style === 'blouse' => clothes_piece('skirt_black'),
        in_array($style, ['suit', 'double', 'check', 'boiler'], true) => ['style' => 'trousers', 'col' => [$c, $c]],
        $style === 'stripes' => ['style' => 'trousers', 'col' => ['#8F897E', '#2C2A33']],
        default => clothes_piece('trousers_black'),
    };
    $legs = $style === 'boiler' ? ['style' => 'trousers', 'col' => [$c, $c]] : $legs;
    $skirt = $frock || in_array($legs['style'] ?? '', ['pencil', 'pleated', 'long'], true);
    $shoes = $get('shoes') ?? clothes_piece($skirt ? 'heels_black' : 'oxford_black');

    // ---- legs and feet
    $hy = 336 + $sit;
    $o = '';
    $lc = $skirt ? px_mix($skin, '#1A1418', .38) : $legs['col'][0];                    // stockings, or cloth
    $rc = px_mix($lc, MCC_INK, .5);
    [$w1, $w2, $w3] = $skirt ? [13, 9, 6] : ['joggers' => [18, 14, 9], 'skinny' => [14, 9, 7], 'cargo' => [19, 16, 12], 'jeans' => [17, 13, 12], 'wide' => [19, 19, 21], 'breeches' => [21, 13, 9], 'cuffed' => [17, 13, 11]][$legs['style']] ?? [17, 13, 10];
    if ($p['build'] === 'heavy' || $p['build'] === 'broad') {
        $w1 += 4;
        $w2 += 2;
        $w3 += 1;
    }
    $foot = function (array $f, int $side) use ($x, $shoes, $lc, $rc, $skin): string {
        [$fx, $fy] = [$x + $f[0], $f[1] + 4];
        $k = $side < 0 ? $shoes['col'][0] : px_mix($shoes['col'][0], MCC_INK, .4);
        $s = $side;
        $k2 = $side < 0 ? $shoes['col'][1] : px_mix($shoes['col'][1], MCC_INK, .4);
        $toe = 'M' . ($fx - $s * 9) . ' ' . ($fy + 8) . 'L' . ($fx - $s * 10) . ' ' . ($fy - 8) . 'L' . ($fx + $s * 9) . ' ' . ($fy - 8) . 'Q' . ($fx + $s * 14) . ' ' . ($fy - 1) . ' ' . ($fx + $s * 25) . ' ' . ($fy + 2) . 'Q' . ($fx + $s * 29) . ' ' . ($fy + 8) . ' ' . ($fx + $s * 25) . ' ' . ($fy + 9) . 'z';
        return match ($shoes['style']) {
            'heels' => px_path('M' . ($fx - $s * 7) . ' ' . ($fy - 10) . 'L' . ($fx + $s * 6) . ' ' . ($fy - 9) . 'Q' . ($fx + $s * 12) . ' ' . ($fy + 2) . ' ' . ($fx + $s * 22) . ' ' . ($fy + 6) . 'L' . ($fx + $s * 22) . ' ' . ($fy + 9) . 'H' . ($fx + $s * 9) . 'L' . ($fx - $s * 2) . ' ' . $fy . 'L' . ($fx - $s * 5) . ' ' . ($fy + 9) . 'H' . ($fx - $s * 8) . 'z', $k),
            'spats' => px_path($toe, $k) . px_path('M' . ($fx - $s * 11) . ' ' . ($fy + 2) . 'L' . ($fx - $s * 10) . ' ' . ($fy - 18) . 'H' . ($fx + $s * 9) . 'L' . ($fx + $s * 15) . ' ' . ($fy - 1) . 'z', $k2),
            'boots' => px_path($toe, $k) . px_path('M' . ($fx - $s * 11) . ' ' . ($fy + 8) . 'V' . ($fy - 40) . 'H' . ($fx + $s * 10) . 'V' . ($fy - 4) . 'z', $k) . px_line('M' . ($fx - $s * 11) . ' ' . ($fy + 10) . 'H' . ($fx + $s * 26), '#0B090B', 5),
            'tall' => px_path($toe, $k) . px_path('M' . ($fx - $s * 10) . ' ' . ($fy + 8) . 'L' . ($fx - $s * 13) . ' ' . ($fy - 96) . 'H' . ($fx + $s * 13) . 'L' . ($fx + $s * 9) . ' ' . ($fy - 4) . 'z', $k),
            'trainers' => px_path('M' . ($fx - $s * 12) . ' ' . ($fy + 6) . 'L' . ($fx - $s * 13) . ' ' . ($fy - 14) . 'L' . ($fx + $s * 9) . ' ' . ($fy - 14) . 'Q' . ($fx + $s * 14) . ' ' . ($fy - 4) . ' ' . ($fx + $s * 26) . ' ' . ($fy - 1) . 'Q' . ($fx + $s * 31) . ' ' . ($fy + 2) . ' ' . ($fx + $s * 30) . ' ' . ($fy + 7) . 'z', $k)
                . px_line('M' . ($fx - $s * 13) . ' ' . ($fy + 8) . 'H' . ($fx + $s * 29), $side < 0 ? '#F1EDE2' : '#8E8A80', 6) . px_line('M' . ($fx - $s * 4) . ' ' . ($fy + 2) . 'L' . ($fx + $s * 9) . ' ' . ($fy - 9), $k2, 4) . px_line('M' . ($fx + $s * 9) . ' ' . ($fy - 11) . 'l' . ($s * 5) . ' 6', px_mix($k, '#FFFFFF', .5), 2),
            'sliders' => px_path('M' . ($fx - $s * 9) . ' ' . ($fy + 5) . 'L' . ($fx - $s * 9) . ' ' . ($fy - 18) . 'H' . ($fx + $s * 8) . 'Q' . ($fx + $s * 12) . ' ' . ($fy - 5) . ' ' . ($fx + $s * 23) . ' ' . ($fy - 1) . 'L' . ($fx + $s * 25) . ' ' . ($fy + 5) . 'z', $k2) . px_path('M' . ($fx + $s * 4) . ' ' . ($fy + 6) . 'L' . ($fx + $s * 9) . ' ' . ($fy - 8) . 'L' . ($fx + $s * 20) . ' ' . ($fy - 2) . 'L' . ($fx + $s * 21) . ' ' . ($fy + 6) . 'z', $k) . px_line('M' . ($fx - $s * 11) . ' ' . ($fy + 8) . 'H' . ($fx + $s * 28), px_mix($k, MCC_INK, .3), 6),
            default => px_path($toe, $k) . px_line('M' . ($fx + $s * 2) . ' ' . ($fy - 5) . 'L' . ($fx + $s * 9) . ' ' . ($fy - 1), px_mix($k, '#FFFFFF', .3), 2),
        };
    };
    $leg = function (array $k, array $f, int $side) use ($x, $hy, $hi, $lc, $rc, $w1, $w2, $w3, $foot, $legs, $skirt): string {
        $col = $side < 0 ? $lc : $rc;
        $o = $foot($f, $side < 0 ? -1 : 1) . fig_limb([[$x + $side * ($hi - $w1 + 2), $hy, $w1], [$x + $k[0], $k[1], $w2], [$x + $f[0], $f[1] - ($skirt ? 4 : 8), $w3]], $col);
        if (($legs['style'] ?? '') === 'cuffed') {
            $o .= fig_limb([[$x + $f[0] - 3, $f[1] - 14, 10], [$x + $f[0] + 3, $f[1] - 14, 10]], px_mix($col, '#FFFFFF', .3));
        } elseif (($legs['style'] ?? '') === 'joggers') {                     // gathered at the ankle, and a line down the side
            $o .= fig_limb([[$x + $f[0] - 2, $f[1] - 14, 9], [$x + $f[0] + 2, $f[1] - 14, 9]], px_mix($col, MCC_INK, .35)) . px_line('M' . ($x + $k[0] - 9) . ' ' . ($k[1] + 6) . 'q8 6 16 2M' . ($x + $f[0] - 8) . ' ' . ($f[1] - 32) . 'q8 7 16 1', px_mix($col, MCC_INK, .4), 2.5);
        } elseif (($legs['style'] ?? '') === 'cargo') {
            [$cx, $cy] = [$x + $k[0] + $side * 3, $k[1] - 42];
            $o .= px_path('M' . ($cx - 13) . " {$cy}h26l-2 32h-22z", px_mix($col, '#FFE9C4', $side < 0 ? .13 : .05)) . px_line('M' . ($cx - 13) . ' ' . ($cy + 9) . 'h26', px_mix($col, MCC_INK, .5), 2.5);
        } elseif (!$skirt && $side < 0) {
            $o .= px_line('M' . ($x - $hi * .5) . ' ' . ($hy + 20) . 'L' . ($x + $k[0]) . ' ' . $k[1] . 'L' . ($x + $f[0]) . ' ' . ($f[1] - 14), px_mix($col, MCC_INK, .4), 2.5);
        }
        return $o;
    };
    $o .= $leg($rk, $rf, 1) . $leg($lk, $lf, -1);
    if (($legs['style'] ?? '') === 'jeans') {                                             // turned up, and paler at the knees
        $o .= fig_limb([[$x + $lf[0] - 4, $lf[1] - 11, 7], [$x + $lf[0] + 4, $lf[1] - 11, 7]], px_mix($lc, '#FFFFFF', .42)) . fig_limb([[$x + $rf[0] - 4, $rf[1] - 11, 7], [$x + $rf[0] + 4, $rf[1] - 11, 7]], px_mix($rc, '#FFFFFF', .25)) . "<ellipse cx='" . ($x + $lk[0]) . "' cy='" . ($lk[1] - 6) . "' rx='7' ry='17' fill='" . px_mix($lc, '#FFFFFF', .1) . "'/>";
    }
    if (!$skirt) {                                                                       // the seat of the trousers, for the short jackets
        $o .= px_path('M' . ($x - $wa) . ' ' . ($hy - 62) . "H{$x}V" . ($hy + 26) . 'Q' . ($x - $hi) . ' ' . ($hy + 22) . ' ' . ($x - $hi - 2) . ' ' . $hy . 'z', $lc) . px_path('M' . ($x + $wa) . ' ' . ($hy - 62) . "H{$x}V" . ($hy + 26) . 'Q' . ($x + $hi) . ' ' . ($hy + 22) . ' ' . ($x + $hi + 2) . ' ' . $hy . 'z', $rc);
    }
    if ($style === 'stripes') {
        foreach ([0, 1] as $s) {
            [$k, $f] = [[$lk, $lf], [$rk, $rf]][$s];
            for ($t = .06; $t < 1; $t += .125) {
                [$px, $py] = $t < .5 ? [($s ? 1 : -1) * ($hi - 15) + ($k[0] - ($s ? 1 : -1) * ($hi - 15)) * $t * 2, $hy + ($k[1] - $hy) * $t * 2] : [$k[0] + ($f[0] - $k[0]) * ($t * 2 - 1), $k[1] + ($f[1] - $k[1]) * ($t * 2 - 1)];
                $o .= px_line('M' . round($x + $px - 17 + $t * 7, 1) . ' ' . round($py, 1) . 'h' . round(34 - $t * 14, 1), '#2C2A33', 7);
            }
        }
    }

    // ---- a skirt, over the legs
    $shape = function (float $sy, float $a, float $wy, float $bb, float $hyy, float $cc, float $hem, float $dw) use ($x): string {        // shoulders, waist, hips, hem
        $half = fn (int $s): string => ($s < 0 ? 'M' . ($x - 12) . ' ' . ($sy - 12) . 'L' . ($x - $a + 10) . ' ' . ($sy - 1) . 'Q' . ($x - $a) . ' ' . ($sy + 3) . ' ' . ($x - $a) . ' ' . ($sy + 18) . 'Q' . ($x - $bb - 4) . ' ' . ($wy - 34) . ' ' . ($x - $bb) . ' ' . $wy . 'Q' . ($x - $cc) . ' ' . ($hyy - 14) . ' ' . ($x - $cc - 1) . ' ' . $hyy . 'L' . ($x - $dw) . ' ' . $hem . 'Q' . $x . ' ' . ($hem + 9) . ' ' . ($x + $dw) . ' ' . $hem : '')
            . 'L' . ($x + $cc + 1) . ' ' . $hyy . 'Q' . ($x + $cc) . ' ' . ($hyy - 14) . ' ' . ($x + $bb) . ' ' . $wy . 'Q' . ($x + $bb + 4) . ' ' . ($wy - 34) . ' ' . ($x + $a) . ' ' . ($sy + 18) . 'Q' . ($x + $a) . ' ' . ($sy + 3) . ' ' . ($x + $a - 10) . ' ' . ($sy - 1) . 'L' . ($x + 12) . ' ' . ($sy - 12) . 'z';
        return $half(-1);
    };
    $sy = 168 + $sit;
    $wy = 274 + $sit;
    $hp = 322 + $sit;
    if (!$frock && $skirt) {
        [$kc] = $legs['col'];
        [$hem, $fl] = ['pencil' => [468, 1], 'pleated' => [452, 26], 'long' => [566, 24]][$legs['style']];
        $hem += $sit ? ($legs['style'] === 'long' ? 0 : 36) : 0;
        $sk = 'M' . ($x - $wa) . " {$wy}Q" . ($x - $hi - 3) . ' ' . ($hp - 18) . ' ' . ($x - $hi - 2) . " {$hp}L" . ($x - $hi - $fl) . " {$hem}Q{$x} " . ($hem + 10) . ' ' . ($x + $hi + $fl) . " {$hem}L" . ($x + $hi + 2) . " {$hp}Q" . ($x + $hi + 3) . ' ' . ($hp - 18) . ' ' . ($x + $wa) . " {$wy}z";
        $o .= px_path($sk, $kc) . px_path('M' . ($x + 4) . " {$wy}L" . ($x + 8) . ' ' . ($hem + 7) . 'Q' . ($x + 30) . ' ' . ($hem + 5) . ' ' . ($x + $hi + $fl) . " {$hem}L" . ($x + $hi + 2) . " {$hp}Q" . ($x + $hi + 3) . ' ' . ($hp - 18) . ' ' . ($x + $wa) . " {$wy}z", px_mix($kc, MCC_INK, .5));
        if ($legs['style'] === 'pleated') {
            $o .= px_line("M" . ($x - 24) . " {$hp}L" . ($x - 42) . " {$hem}M" . ($x - 12) . " {$hp}L" . ($x - 20) . " {$hem}M" . ($x + 14) . " {$hp}L" . ($x + 24) . " {$hem}", px_mix($kc, MCC_INK, .6), 3);
        }
    }

    // ---- the body
    [$hem, $flare, $puff] = ['trench' => [482, 20, 4], 'over' => [488, 16, 6], 'fur' => [452, 16, 12], 'band' => [506, 12, 1], 'robe' => [536, 14, 3], 'cape' => [500, 46, 4], 'uniform' => [306, 1, 5], 'suit' => [350, 6, 4], 'check' => [350, 6, 4], 'dinner' => [348, 5, 4], 'fitted' => [340, 12, 6], 'pea' => [342, 6, 6], 'double' => [360, 7, 8],
        'leather' => [308, 1, 3], 'roll' => [322, 1, 0], 'cardigan' => [330, 2, 0], 'vest' => [306, 0, 0], 'braces' => [292, 0, 0], 'work' => [336, 4, 3], 'boiler' => [336, 1, 1], 'gown' => [594, 44, -2], 'dress' => [470, 34, 1], 'dots' => [470, 34, 1], 'blouse' => [288, 0, 0], 'stripes' => [330, 2, 0],
        'hood' => [330, 1, 4], 'puffer' => [324, 3, 11], 'gilet' => [322, 2, 2], 'track' => [320, 1, 2], 'bomber' => [308, 0, 6], 'hivis' => [336, 4, 3], 'tee' => [322, 2, 0], 'kit' => [326, 3, 1]][$style] ?? [340, 4, 0];
    if ($sit) {
        $hem = $hem > 400 ? min(590, $hem + 60) : $hem + $sit - 6;
    }
    $a = $sh + $puff;
    $wa2 = in_array($style, ['trench', 'fitted', 'robe', 'dress', 'dots', 'gown'], true) ? $wa - 1 : $wa + 4 + (in_array($style, ['over', 'fur', 'double', 'cape'], true) ? 5 : 0);
    $hi2 = $hi + ($hem > 400 ? 5 : 3);
    $bod = $hem < 320 + $sit ? $shape($sy, $a, $wy, $wa2, $hem - 6, $wa2 + 1, $hem, $wa2 + 1) : $shape($sy, $a, $wy, $wa2, $hp, $hi2, $hem, $hi2 + $flare);
    $main = $style === 'vest' ? $b : $c;
    $md = px_mix($main, MCC_INK, .5);
    $dark = px_path('M' . ($x + 6) . ' ' . ($sy - 20) . 'C' . ($x + 14) . ' ' . $wy . ' ' . ($x + 2) . ' ' . $hp . ' ' . ($x + 10) . ' 640H400V' . ($sy - 20) . 'z', $style === 'gown' ? $d : $md);
    $defs = "<clipPath id='k{$u}'><path d='{$bod}'/></clipPath>";
    $body = ($style === 'cape' ? px_path($bod, $c) : px_path($bod, $main)) . "<g clip-path='url(#k{$u})'>" . $dark;
    $body .= match ($style) {
        'double' => $coat['col'][1] === '' ? '' : px_line(implode('', array_map(fn (int $i): string => 'M' . ($x + $i * 13) . ' 160V640', range(-7, 7))), $b, 1.6, "opacity='.7'"),
        'check' => px_line(implode('', array_map(fn (int $i): string => 'M' . ($x + $i * 22) . ' 160V640M100 ' . (170 + $sit + ($i + 5) * 22) . 'H300', range(-5, 5))), $b, 3, "opacity='.8'"),
        'stripes' => px_line(implode('', array_map(fn (int $i): string => 'M120 ' . (180 + $sit + $i * 20) . 'h160', range(0, 8))), $b, 8),
        'dots' => "<g fill='{$b}'>" . implode('', array_map(fn (int $i): string => "<circle cx='" . (130 + $i * 47 % 150) . "' cy='" . (190 + $sit + $i * 29 % 290) . "' r='3.4'/>", range(0, 34))) . '</g>',
        'puffer', 'gilet' => px_line(implode('', array_map(fn (int $i): string => 'M' . ($x - 80) . ' ' . (188 + $sit + $i * 21) . "Q" . ($x - 34) . ' ' . (199 + $sit + $i * 21) . " {$x} " . (190 + $sit + $i * 21) . 'Q' . ($x + 34) . ' ' . (199 + $sit + $i * 21) . ' ' . ($x + 80) . ' ' . (188 + $sit + $i * 21), range(0, 6))), $dd, 3) . px_line(implode('', array_map(fn (int $i): string => 'M' . ($x - 40) . ' ' . (184 + $sit + $i * 21) . 'q14 5 30 2', range(1, 6))), $l, 2.5, "opacity='.7'"),
        'hivis' => px_path('M' . ($x - $sh + 12) . " 140H{$x}V640H" . ($x - $wa2 - 20) . 'V' . ($sy + 62) . 'Q' . ($x - $sh + 8) . ' ' . ($sy + 40) . ' ' . ($x - $sh + 12) . ' 140z', $b) . px_path('M' . ($x + $sh - 12) . " 140H{$x}V640H" . ($x + $wa2 + 20) . 'V' . ($sy + 62) . 'Q' . ($x + $sh - 8) . ' ' . ($sy + 40) . ' ' . ($x + $sh - 12) . ' 140z', px_mix($b, MCC_INK, .3))
            . px_line('M' . ($x - 25) . " 140V640M" . ($x - 90) . ' ' . ($wy - 6) . "H{$x}M" . ($x - 90) . ' ' . ($wy + 26) . "H{$x}", $coat['col'][2] ?? '#D9DDE0', 9) . px_line('M' . ($x + 25) . " 140V640M{$x} " . ($wy - 6) . 'h90M' . $x . ' ' . ($wy + 26) . 'h90', px_mix($coat['col'][2] ?? '#D9DDE0', MCC_INK, .35), 9),
        'kit' => px_path('M' . ($x - $sh) . ' ' . ($sy - 6) . 'h24L' . ($x + $sh + 4) . ' ' . ($wy + 40) . 'v26z', $b) . px_path("M{$x} " . ($sy + 46) . 'L' . ($x + $sh + 4) . ' ' . ($wy + 40) . "v26L{$x} " . ($sy + 74) . 'z', $bd),
        'vest' => px_path('M' . ($x - $sh + 14) . ' ' . ($sy - 10) . 'Q' . ($x - $sh + 10) . ' ' . ($sy + 40) . ' ' . ($x - $wa2 - 6) . ' ' . ($sy + 56) . "V{$hem}L{$x} " . ($hem + 12) . 'L' . ($x + $wa2 + 6) . " {$hem}V" . ($sy + 56) . 'Q' . ($x + $sh - 10) . ' ' . ($sy + 40) . ' ' . ($x + $sh - 14) . ' ' . ($sy - 10) . 'z', $c) . px_path("M{$x} " . ($sy - 10) . "V" . ($hem + 12) . 'L' . ($x + $wa2 + 6) . " {$hem}V" . ($sy + 56) . 'Q' . ($x + $sh - 10) . ' ' . ($sy + 40) . ' ' . ($x + $sh - 14) . ' ' . ($sy - 10) . 'z', $d),
        default => '',
    };
    if ($style === 'fur') {
        $body .= px_line(implode('', array_map(fn (int $i): string => 'M' . ($x - 46 + $i * 37 % 92) . ' ' . (200 + $sit + $i * 53 % 250) . 'l-4 12', range(0, 22))), $l, 4, "opacity='.6'");
    }
    if ($hem > 400 && !in_array($style, ['dots'], true)) {                                                  // folds
        $body .= px_line('M' . ($x - 18) . ' ' . ($hp + 10) . 'L' . ($x - 26) . " {$hem}M" . ($x + 24) . ' ' . ($hp + 16) . 'L' . ($x + 32) . " {$hem}", $style === 'cape' ? $dd : $d, 4) . px_line('M' . ($x + 24) . ' ' . ($hp + 16) . 'L' . ($x + 32) . " {$hem}", $dd, 4);
    }
    $body .= '</g>' . px_line('M' . ($x - $a + 3) . ' ' . ($sy + 26) . 'Q' . ($x - $a + 2) . ' ' . ($sy + 4) . ' ' . ($x - $a + 14) . ' ' . $sy . 'L' . ($x - 22) . ' ' . ($sy - 9), $style === 'gown' ? $skin : px_mix($main, '#FFE9C4', .28), 3);

    // the front: what shows at the neck, the lapels, buttons and belt. $two draws a shape on both sides of the middle line
    $two = fn (string $path, string $m, string $z): string => px_path((string)preg_replace_callback('/X(-?\d+(?:\.\d+)?)/', fn (array $q): string => (string)($x - (float)$q[1]), $path), $m) . px_path((string)preg_replace_callback('/X(-?\d+(?:\.\d+)?)/', fn (array $q): string => (string)($x + (float)$q[1]), $path), $z);
    $y = fn (int $v): int => $v + $sit;
    $shirt = $get('shirt');
    [$sc, $tc] = $shirt['col'] ?? ['#E4DCCB', '#1F1E24'];
    $sd = px_mix($sc, MCC_INK, .42);
    $kind = $shirt['style'] ?? 'tie';
    $tie = in_array($kind, ['tie', 'striped'], true) ? px_path("M{$x} {$y(162)}l-5 6 4 8-5 44 6 12 6-12-5-44 4-8z", $tc) : ($kind === 'bow' ? px_path("M{$x} {$y(166)}l-12-6v13zM{$x} {$y(166)}l12-6v13z", $tc) : '');
    $vee = fn (int $to): string => px_path("M" . ($x - 13) . " {$y(148)}L{$x} {$y($to)}L" . ($x + 13) . " {$y(148)}z", in_array($kind, ['open', 'under'], true) ? $skin : $sc) . px_path("M{$x} {$y(150)}V{$y($to)}L" . ($x + 13) . " {$y(148)}z", in_array($kind, ['open', 'under'], true) ? $shade : $sd) . $tie;
    $lap = fn (int $to, string $m, string $z, int $wide = 28): string => $two("MX11 {$y(146)}LX{$wide} {$y(166)}LX" . ($wide - 7) . " {$y(171)}LX{$wide} {$y(180)}LX-1 {$y($to)}LX10 {$y(158)}z", $m, $z);
    $belt = fn (string $m, string $z, string $buckle = ''): string => px_path('M' . ($x - $wa2 - 1) . ' ' . ($wy - 5) . "Q{$x} " . ($wy + 4) . ' ' . ($x + $wa2 + 1) . ' ' . ($wy - 5) . 'V' . ($wy + 7) . "Q{$x} " . ($wy + 16) . ' ' . ($x - $wa2 - 1) . ' ' . ($wy + 7) . 'z', $m) . px_path("M" . ($x + 8) . ' ' . ($wy - 1) . 'Q' . ($x + 26) . ' ' . ($wy - 2) . ' ' . ($x + $wa2 + 1) . ' ' . ($wy - 5) . 'V' . ($wy + 7) . 'Q' . ($x + 26) . ' ' . ($wy + 11) . ' ' . ($x + 8) . ' ' . ($wy + 11) . 'z', $z) . ($buckle === '' ? '' : "<path d='M" . ($x - 8) . ' ' . ($wy - 1) . "h16v14h-16z' fill='none' stroke='{$buckle}' stroke-width='3'/>");
    $dot = fn (array $at, string $col, float $r = 2.8): string => implode('', array_map(fn (array $q): string => "<circle cx='" . ($x + $q[0]) . "' cy='{$y($q[1])}' r='{$r}' fill='{$col}'/>", $at));
    $seam = fn (int $from, int $to): string => px_line("M" . ($x + 1) . " {$y($from)}L" . ($x + 2) . ' ' . ($to > 400 && $sit ? $hem : $y($to)), $dd, 2.5);
    $front = match ($style) {
        'suit', 'check' => $vee(246) . $lap(248, $l, $d) . $seam(246, 346) . $dot([[4, 256], [4, 274]], $dd) . $two("MX{$hi} {$y(300)}LX20 {$y(304)}LX20 {$y(309)}LX{$hi} {$y(305)}z", $d, $dd),
        'fitted' => $vee(226) . $lap(228, $l, $d) . $seam(226, 336) . $dot([[4, 240], [4, 256], [4, 272]], $b) . $two("MX" . ($hi + 4) . " {$y(302)}LX16 {$y(306)}LX16 {$y(313)}LX" . ($hi + 5) . " {$y(310)}z", $d, $dd),
        'dinner' => $vee(254) . $two("MX11 {$y(146)}QX30 {$y(178)} X-1 {$y(256)}LX10 {$y(158)}z", px_mix($b, '#FFFFFF', .12), px_mix($b, MCC_INK, .5)) . $seam(254, 344) . $dot([[4, 264]], $dd),
        'double' => $vee(236) . $lap(252, $l, $d, 34) . px_line("M" . ($x + 6) . " {$y(248)}V{$y(354)}", $dd, 2.5) . $dot([[-14, 262], [14, 262], [-14, 284], [14, 284]], $coat['col'][1] === '' ? '#8A6A34' : $b, 3.2),
        'trench' => $vee(214) . $two("MX11 {$y(140)}LX26 {$y(150)}LX36 {$y(176)}LX-1 {$y(218)}LX10 {$y(158)}z", $l, $d) . $two("MX" . ($a - 2) . " {$y(172)}LX" . ($a - 24) . " {$y(162)}LX" . ($a - 24) . " {$y(168)}LX" . ($a - 3) . " {$y(179)}z", $b, $bd) . $seam(216, 480) . $dot([[-14, 226], [16, 226], [-14, 248], [16, 248], [-14, 306], [16, 306]], '#2A2118', 3.2) . $belt($b, $bd, '#C9A24B'),
        'pea', 'over' => $vee(228) . $lap(230, $style === 'pea' ? $l : $b, $style === 'pea' ? $d : $bd, 34) . $seam(228, $style === 'pea' ? 338 : 486) . $dot($style === 'pea' ? [[-14, 242], [16, 242], [-14, 268], [16, 268], [-14, 294], [16, 294]] : [[-8, 244], [-8, 272], [-8, 300]], $style === 'pea' ? $b : $dd, 3.4),
        'leather' => $vee(212) . $two("MX11 {$y(142)}LX32 {$y(166)}LX22 {$y(172)}LX26 {$y(184)}LX-1 {$y(214)}LX10 {$y(158)}z", $l, $d) . px_line("M" . ($x + 4) . " {$y(212)}L" . ($x - 4) . " {$y(302)}", $b, 3) . $belt($dd, MCC_INK),
        'work' => $vee(192) . $two("MX11 {$y(144)}LX26 {$y(160)}LX2 {$y(192)}LX10 {$y(158)}z", $l, $d) . $seam(192, 332) . $two("MX38 {$y(206)}LX12 {$y(206)}LX12 {$y(232)}LX38 {$y(232)}zMX40 {$y(284)}LX12 {$y(284)}LX12 {$y(318)}LX40 {$y(318)}z", $d, $dd) . $dot([[1, 206], [1, 232], [1, 258], [1, 284]], $b),
        'boiler' => $vee(186) . $two("MX11 {$y(144)}LX26 {$y(160)}LX2 {$y(188)}LX10 {$y(158)}z", $l, $d) . $seam(188, 330) . $two("MX38 {$y(200)}LX12 {$y(200)}LX12 {$y(224)}LX38 {$y(224)}z", $d, $dd) . px_path("M" . ($x - 36) . " {$y(192)}h20v7h-20z", $b) . $belt($d, $dd),
        'uniform' => $two("MX12 {$y(142)}LX14 {$y(158)}LX0 {$y(166)}LX0 {$y(152)}z", $c, $d) . px_line("M" . ($x - 13) . " {$y(146)}Q{$x} {$y(158)} " . ($x + 13) . " {$y(146)}", $b, 2.5) . $seam(164, 304) . $dot([[-14, 184], [14, 184], [-14, 206], [14, 206], [-14, 228], [14, 228], [-13, 250], [13, 250]], $b, 3) . px_line("M" . ($x - 14) . " {$y(184)}h28M" . ($x - 14) . " {$y(206)}h28M" . ($x - 14) . " {$y(228)}h28M" . ($x - 13) . " {$y(250)}h26", $b, 2) . $two("MX" . ($a - 1) . " {$y(172)}LX" . ($a - 22) . " {$y(161)}LX" . ($a - 22) . " {$y(168)}LX" . ($a - 1) . " {$y(182)}z", $b, $bd),
        'band' => $two("MX12 {$y(142)}LX15 {$y(158)}LX0 {$y(168)}LX0 {$y(152)}z", $l, $d) . px_line("M{$x} {$y(156)}V" . ($sit ? $hem : 500), $b, 2.5) . $dot(array_map(fn (int $i): array => [0, 176 + $i * 17], range(0, 11)), $b, 2.6),
        'roll' => $two("MX13 {$y(140)}LX16 {$y(158)}LX0 {$y(166)}LX0 {$y(150)}z", $l, $d) . px_line("M" . ($x - 24) . " {$y(186)}V{$y(312)}M" . ($x - 14) . " {$y(188)}V{$y(312)}M" . ($x + 18) . " {$y(188)}V{$y(312)}M" . ($x + 28) . " {$y(186)}V{$y(312)}", $dd, 1.6, "opacity='.6'") . px_line('M' . ($x - $wa2) . ' ' . ($hem - 10) . "Q{$x} " . ($hem) . ' ' . ($x + $wa2) . ' ' . ($hem - 10), $dd, 2.5),
        'cardigan' => $vee(236) . $two("MX11 {$y(150)}LX18 {$y(156)}LX0 {$y(240)}LX-3 {$y(240)}LX9 {$y(158)}z", $l, $dd) . $seam(238, 326) . $dot([[4, 250], [4, 270], [4, 290], [4, 310]], $b),
        'vest' => $vee(222) . $seam(222, 304) . $dot([[4, 232], [4, 248], [4, 264], [4, 280]], $b) . px_line("M" . ($x + 6) . " {$y(262)}q12 12 24 2", '#DCA938', 2),
        'braces' => $vee(190) . $seam(186, 288) . $two("MX26 {$y(158)}LX31 {$y(157)}LX26 " . ($hem) . "LX20 " . ($hem) . "z", $b, $bd) . $belt('#3B2A1E', '#1E1512', '#C9A24B'),
        'blouse' => $two("MX12 {$y(144)}LX14 {$y(158)}LX0 {$y(168)}LX0 {$y(154)}z", $l, $d) . $two("MX0 {$y(166)}QX14 {$y(152)} X22 {$y(168)}QX18 {$y(182)} X0 {$y(166)}LX12 {$y(206)}LX2 {$y(206)}z", $l, $d) . $seam(206, 286) . $belt('#25242B', '#131217'),
        'fur' => $two("MX10 {$y(138)}QX40 {$y(142)} X44 {$y(174)}QX40 {$y(212)} X6 {$y(262)}LX4 " . ($sit ? $hem : 448) . "LX-2 " . ($sit ? $hem : 448) . "LX0 {$y(230)}LX11 {$y(160)}z", $b, $bd),
        'robe' => px_path("M" . ($x - 13) . " {$y(148)}L{$x} {$y(240)}L" . ($x + 13) . " {$y(148)}z", $skin) . px_path("M{$x} {$y(150)}V{$y(240)}L" . ($x + 13) . " {$y(148)}z", $shade) . $two("MX11 {$y(144)}LX24 {$y(158)}LX-6 {$y(262)}LX-6 " . ($hem + 4) . "LX4 " . ($hem + 4) . "LX4 {$y(236)}LX10 {$y(158)}z", $b, $bd) . $belt($b, $bd) . px_line("M" . ($x - 6) . " {$y(282)}l-8 46M" . ($x - 2) . " {$y(282)}l2 40", $b, 4),
        'cape' => $vee(250) . $two("MX12 {$y(124)}LX34 {$y(138)}LX26 {$y(172)}LX6 " . ($hem + 4) . "LX-2 " . ($hem + 4) . "LX10 {$y(158)}z", $b, $bd) . px_line("M" . ($x - 14) . " {$y(168)}Q{$x} {$y(178)} " . ($x + 14) . " {$y(168)}", '#D0A43C', 3),
        'gown' => px_path("M" . ($x - $sh - 2) . " {$y(150)}H" . ($x + $sh + 2) . "V{$y(196)}Q" . ($x + 20) . " {$y(188)} {$x} {$y(204)}Q" . ($x - 20) . " {$y(188)} " . ($x - $sh - 2) . " {$y(196)}z", $skin, "clip-path='url(#k{$u})'") . px_path("M" . ($x + 6) . " {$y(150)}H" . ($x + $sh + 2) . "V{$y(196)}Q" . ($x + 20) . " {$y(188)} " . ($x + 4) . " {$y(201)}z", $shade, "clip-path='url(#k{$u})'") . px_line("M" . ($x - $sh + 8) . " {$y(195)}L" . ($x - 18) . " {$y(158)}M" . ($x + $sh - 8) . " {$y(195)}L" . ($x + 18) . " {$y(158)}", $c, 3.5) . px_line("M" . ($x - $sh + 3) . " {$y(195)}Q" . ($x - 20) . " {$y(189)} {$x} {$y(205)}", $b, 2.5) . px_line("M" . ($x - $wa2) . " {$y(272)}Q{$x} {$y(290)} " . ($x + $wa2) . " {$y(270)}", $b, 3),
        'dress', 'dots' => px_path("M" . ($x - 12) . " {$y(148)}L{$x} {$y(196)}L" . ($x + 12) . " {$y(148)}z", $skin) . px_path("M{$x} {$y(150)}V{$y(196)}L" . ($x + 12) . " {$y(148)}z", $shade) . $two("MX11 {$y(145)}QX30 {$y(160)} X22 {$y(182)}LX0 {$y(198)}LX9 {$y(160)}z", $b, $bd) . $dot([[0, 210], [0, 230], [0, 250]], $b) . $belt($dd, MCC_INK, '#C9A24B'),
        'hood' => px_path("M" . ($x - 12) . " {$y(144)}H" . ($x + 12) . "L{$x} {$y(172)}z", $dd) . $two("MX11 {$y(136)}QX34 {$y(134)} X34 {$y(156)}QX30 {$y(174)} X0 {$y(182)}LX0 {$y(168)}QX11 {$y(164)} X11 {$y(136)}z", $l, $d) . px_line("M" . ($x - 7) . " {$y(172)}L" . ($x - 10) . " {$y(206)}M" . ($x + 7) . " {$y(172)}L" . ($x + 11) . " {$y(204)}", $b, 2.4) . $two("MX0 {$y(276)}LX20 {$y(276)}LX30 {$y(306)}LX30 {$y(314)}LX0 {$y(314)}z", px_mix($c, MCC_INK, .22), px_mix($c, MCC_INK, .62)) . px_line('M' . ($x - $wa2) . ' ' . ($hem - 9) . "Q{$x} {$hem} " . ($x + $wa2) . ' ' . ($hem - 9), $dd, 2.5),
        'puffer', 'gilet' => $two("MX11 {$y(136)}QX26 {$y(138)} X26 {$y(158)}QX20 {$y(168)} X0 {$y(170)}LX0 {$y(156)}QX10 {$y(154)} X11 {$y(136)}z", $l, $d) . px_line("M{$x} {$y(158)}V" . ($hem + 2), $style === 'gilet' ? '#B9BEC5' : $b, 2.6),
        'track' => $two("MX11 {$y(138)}LX20 {$y(156)}QX12 {$y(168)} X0 {$y(170)}LX0 {$y(158)}QX10 {$y(154)} X11 {$y(138)}z", $l, $d) . px_line("M" . ($x - 17) . " {$y(152)}Q{$x} {$y(174)} " . ($x + 17) . " {$y(152)}", $b, 2) . px_line("M{$x} {$y(158)}V" . ($hem + 2), '#C6CBD1', 1.8) . px_path("M" . ($x - 32) . " {$y(196)}h12v7h-12z", $b) . px_line('M' . ($x - $wa2) . ' ' . ($hem - 8) . "Q{$x} " . ($hem + 1) . ' ' . ($x + $wa2) . ' ' . ($hem - 8), $dd, 2.5),
        'bomber' => px_path("M" . ($x - 12) . " {$y(146)}H" . ($x + 12) . "L{$x} {$y(210)}z", '#2A2A30') . $two("MX11 {$y(140)}LX20 {$y(156)}LX0 {$y(216)}LX-3 {$y(216)}LX9 {$y(160)}z", $b, $bd) . $two("MX11 {$y(138)}LX24 {$y(152)}LX20 {$y(168)}LX10 {$y(160)}z", $dd, MCC_INK) . px_line("M{$x} {$y(214)}V" . ($hem + 2), '#C6CBD1', 2) . $two("MX40 {$y(262)}LX22 {$y(276)}LX24 {$y(280)}LX42 {$y(267)}z", $d, $dd) . px_path('M' . ($x - $wa2 - 3) . ' ' . ($hem - 12) . "Q{$x} " . ($hem - 1) . ' ' . ($x + $wa2 + 3) . ' ' . ($hem - 12) . 'V' . ($hem + 2) . "Q{$x} " . ($hem + 12) . ' ' . ($x - $wa2 - 3) . ' ' . ($hem + 2) . 'z', $dd),
        'hivis' => $vee(196) . $seam(196, 334),
        'tee' => px_path("M" . ($x - 13) . " {$y(147)}Q{$x} {$y(172)} " . ($x + 13) . " {$y(147)}z", $skin) . px_line("M" . ($x - 13) . " {$y(149)}Q{$x} {$y(172)} " . ($x + 13) . " {$y(149)}", $d, 3) . "<circle cx='{$x}' cy='{$y(214)}' r='15' fill='{$b}'/>" . px_path("M" . ($x - 8) . " {$y(217)}l6-14 3 8 6-3-7 16z", $c) . px_line('M' . ($x - 26) . ' ' . ($hem - 30) . 'q12 10 22 8M' . ($x + 14) . ' ' . ($hem - 44) . 'q10 4 18-2', $d, 2.2),
        'kit' => px_path("M" . ($x - 12) . " {$y(147)}L{$x} {$y(176)}L" . ($x + 12) . " {$y(147)}z", $skin) . px_line("M" . ($x - 13) . " {$y(148)}L{$x} {$y(176)}L" . ($x + 13) . " {$y(148)}", $b, 3.5) . px_path("M" . ($x + 18) . " {$y(186)}h13v9q0 6-6.500 9-6.500-3-6.500-9z", '#E6DCC8'),
        'stripes' => px_path("M" . ($x - 12) . " {$y(148)}L{$x} {$y(182)}L" . ($x + 12) . " {$y(148)}z", $skin) . px_path("M" . ($x - 36) . " {$y(204)}h24v11h-24z", '#ECE5D6') . px_line("M" . ($x - 32) . " {$y(209)}h16", '#2C2A33', 2.5),
        default => $vee(230),
    };
    $lapel = $get('lapel');
    $neckwear = $get('neck');
    $small = trim_draw(null, $lapel, 40);
    $front .= $small === '' ? '' : "<g transform='translate(" . ($x - 76) . " {$y(32)}) scale(.33)'>{$small}</g>";
    if (($neckwear['style'] ?? '') === 'sling') {                                       // it hangs lower than anything else worn at the neck
        [$gc, $gb] = $neckwear['col'];
        $front .= px_line('M' . ($x - $sh + 16) . " {$y(160)}L" . ($x + 24) . " {$y(262)}", $gc, 5) . px_path('M' . ($x + 2) . " {$y(238)}l34-6 6 34-36 6q-8-14-4-34z", $gc) . px_path('M' . ($x + 24) . " {$y(234)}l12-2 6 34-14 2z", px_mix($gc, MCC_INK, .45)) . px_line('M' . ($x + 5) . " {$y(247)}l32-6", $gb, 2.5);
        $neckwear = null;
    }
    $front .= $neckwear === null ? '' : "<g transform='translate(" . ($x - 72) . " {$y(38)}) scale(.3)'>" . trim_draw($neckwear, null, $head[4]['neck']) . '</g>';

    // ---- arms. The right hand has whatever they carry, wherever the pose wanted it
    $prop = $get('hand');
    if ($prop !== null) {
        [$re, $rh] = match ($prop['style']) { 'bouquet' => [[62, 250], [22, 232]], 'book' => [[64, 250], [30, 276]], 'gloves' => [[64, 236], [40, 178]], 'cane' => [[66, 252], [66, 330]], 'lantern' => [[70, 246], [92, 268]], 'mobile' => [[62, 252], [26, 226]], 'coffee' => [[64, 250], [32, 236]], 'board' => [[64, 252], [58, 306]], default => [[62, 254], [64, 330]] };
        $re[1] += $sit;
        $rh[1] = min(478, $rh[1] + $sit);
        $re[1] -= $sit && $pose === 'sit' ? 0 : 0;
    }
    $sleeve = ['vest' => $b, 'gilet' => $b, 'gown' => $skin, 'cape' => '#2A2930'][$style] ?? $c;
    $bare = $style === 'gown' || ($style === 'braces' && $kind === 'under');
    $sleeve = $bare ? $skin : $sleeve;
    $sleeved = $bare ? $shade : px_mix($sleeve, MCC_INK, .5);
    [$r1, $r2, $r3] = $bare ? [9, 7.5, 6] : [13 + ($puff > 4 ? 2 : 0), 10.5, 8];
    if ($p['build'] === 'heavy' || $p['build'] === 'broad') {
        $r1 += 3;
        $r2 += 2;
        $r3 += 1;
    }
    $short = in_array($style, ['dress', 'dots', 'tee', 'kit'], true);
    $hand = function (?array $h, array $e, bool $lit) use ($x, $skin, $shade): string {
        if ($h === null) {
            return '';
        }
        $len = max(1, hypot($h[0] - $e[0], $h[1] - $e[1]));
        $ux = ($h[0] - $e[0]) / $len;
        $uy = ($h[1] - $e[1]) / $len;
        return fig_limb([[$x + $h[0], $h[1], 6], [$x + $h[0] + $ux * 11, $h[1] + $uy * 11, 6.5]], $lit ? $skin : $shade) . px_line('M' . round($x + $h[0] + $ux * 4, 1) . ' ' . round($h[1] + $uy * 4, 1) . 'l' . round(-$uy * 8 + $ux * 4, 1) . ' ' . round($ux * 8 + $uy * 4, 1), $lit ? $skin : $shade, 5);
    };
    $arm = function (int $s, array $e, ?array $h) use ($x, $sy, $a, $r1, $r2, $r3, $sleeve, $sleeved, $hand, $short, $skin, $shade, $hi, $wy, $pose, $style, $b, $bd, $bare, $kind, $sit): string {
        $col = $s < 0 ? $sleeve : $sleeved;
        $top = [$x + $s * ($a - $r1 + 1), $sy + 15, $r1];
        $end = $h ?? ($pose === 'behind' ? [$s * 34, $wy + 20] : [$s * ($hi + 2), $wy + 42]);
        $m = [$x + $e[0], $e[1], $r2];
        $o = $hand($h, $e, $s < 0);
        if ($short) {
            return $o . fig_limb([$top, [$m[0], $m[1], 7.5], [$x + $end[0], $end[1], 5.5]], $s < 0 ? $skin : $shade) . fig_limb([$top, [$top[0] + ($m[0] - $top[0]) * .5, $top[1] + ($m[1] - $top[1]) * .5, $r2]], $col);
        }
        $o .= fig_limb([$top, $m, [$x + $end[0], $end[1], $r3]], $col);
        if ($h !== null && !$bare && in_array($style, ['suit', 'check', 'dinner', 'double', 'over', 'trench', 'fitted', 'pea', 'uniform', 'fur'], true)) {      // a cuff
            $cx = $x + $h[0];
            $o .= in_array($style, ['uniform', 'fur'], true) ? "<circle cx='{$cx}' cy='{$h[1]}' r='" . ($r3 + 1.5) . "' fill='" . ($s < 0 ? $b : $bd) . "'/>" : '';
        }
        return $o . px_line('M' . round($m[0] - $s * $r2 * .4, 1) . ' ' . round($m[1] - 4, 1) . 'l' . (-$s * 6) . ' -7', px_mix($col, MCC_INK, .55), 2.5);
    };
    $held = '';
    if ($prop !== null) {
        [$pc, $pb] = $prop['col'];
        $pd = px_mix($pc, MCC_INK, .45);
        [$hx, $hhy] = [$x + $rh[0], $rh[1]];
        $held = match ($prop['style']) {
            'cane' => px_line("M{$hx} " . ($hhy + 8) . 'L' . ($hx + 8) . ' 596', $pc, 6) . "<circle cx='{$hx}' cy='" . ($hhy + 6) . "' r='8' fill='{$pb}'/>",
            'umbrella' => px_path('M' . ($hx - 9) . ' ' . ($hhy + 30) . 'L' . ($hx + 9) . ' ' . ($hhy + 30) . 'L' . ($hx + 3) . ' ' . ($hhy + 226) . 'h-2z', $pc) . px_path("M{$hx} " . ($hhy + 30) . 'h9L' . ($hx + 3) . ' ' . ($hhy + 226) . 'z', $pd) . px_line("M{$hx} " . ($hhy + 30) . 'V' . ($hhy + 6) . 'q0 -14 12 -12', $pb, 5) . px_line('M' . ($hx + 2) . ' ' . ($hhy + 226) . 'v16', $pb, 3),
            'case' => px_path('M' . ($hx - 38) . ' ' . ($hhy + 22) . 'h76v52h-76z', $pc) . px_path('M' . ($hx + 6) . ' ' . ($hhy + 22) . 'h32v52h-32z', $pd) . px_line('M' . ($hx - 12) . ' ' . ($hhy + 22) . 'v-10h24v10', $pd, 5) . px_path('M' . ($hx - 26) . ' ' . ($hhy + 34) . 'h8v10h-8zM' . ($hx + 18) . ' ' . ($hhy + 34) . 'h8v10h-8z', $pb),
            'violin' => px_path('M' . ($hx - 70) . ' ' . ($hhy + 30) . 'q-4 -14 14 -14h44q12 0 20 8t24 6q18 -4 22 14q2 20 -20 22q-14 0 -26 -4t-22 6h-42q-18 0 -14 -16z', $pc) . px_path('M' . ($hx + 6) . ' ' . ($hhy + 26) . 'q10 6 26 4q18 -4 22 14q2 20 -20 22q-14 0 -26 -4z', $pd) . px_line('M' . ($hx - 12) . ' ' . ($hhy + 18) . 'v-8h22v10', $pc, 5) . px_line('M' . ($hx - 66) . ' ' . ($hhy + 40) . 'h112', $pb, 2),
            'paper' => px_path('M' . ($hx - 12) . ' ' . ($hhy - 30) . 'l26 -4 8 70 -26 4z', $pc) . px_line('M' . ($hx - 6) . ' ' . ($hhy - 22) . 'l16 -2M' . ($hx - 5) . ' ' . ($hhy - 12) . 'l16 -2M' . ($hx - 4) . ' ' . ($hhy - 2) . 'l16 -2M' . ($hx - 2) . ' ' . ($hhy + 14) . 'l16 -2', '#5B5548', 2.5),
            'bouquet' => px_path('M' . ($hx - 10) . ' ' . ($hhy + 30) . "L{$hx} " . ($hhy - 10) . 'l14 38z', $pb) . px_line("M{$hx} " . ($hhy + 6) . 'l-16 -26M' . $hx . ' ' . ($hhy + 6) . 'l0 -30M' . $hx . ' ' . ($hhy + 6) . 'l16 -24', '#3F6B47', 3) . "<g fill='{$pc}'><circle cx='" . ($hx - 17) . "' cy='" . ($hhy - 22) . "' r='9'/><circle cx='{$hx}' cy='" . ($hhy - 30) . "' r='10'/><circle cx='" . ($hx + 17) . "' cy='" . ($hhy - 20) . "' r='9'/><circle cx='" . ($hx + 2) . "' cy='" . ($hhy - 13) . "' r='9'/></g>",
            'lantern' => px_path('M' . ($hx - 16) . ' ' . ($hhy + 34) . 'h32v38h-32z', $pb) . px_path('M' . ($hx - 20) . ' ' . ($hhy + 70) . 'h40v12h-40zM' . ($hx - 18) . ' ' . ($hhy + 34) . 'l8 -14h20l8 14z', $pc) . px_line('M' . ($hx - 14) . ' ' . ($hhy + 26) . 'Q' . $hx . ' ' . ($hhy - 6) . ' ' . ($hx + 14) . ' ' . ($hhy + 26), $pc, 3) . "<circle cx='{$hx}' cy='" . ($hhy + 52) . "' r='52' fill='{$pb}' opacity='.16'/>",
            'mobile' => "<g transform='rotate(-12 {$hx} {$hhy})'><rect x='" . ($hx - 12) . "' y='" . ($hhy - 34) . "' width='24' height='44' rx='4' fill='{$pc}'/><rect x='" . ($hx - 9) . "' y='" . ($hhy - 30) . "' width='18' height='35' rx='1.500' fill='{$pb}'/>" . px_line('M' . ($hx - 9) . ' ' . ($hhy - 10) . 'l8 -7 -1 -7 9 -5', '#DCEBF0', 1.4) . '</g>',
            'coffee' => px_path('M' . ($hx - 12) . ' ' . ($hhy - 30) . 'h24l-4 40h-16z', $pc) . px_path('M' . ($hx - 11) . ' ' . ($hhy - 20) . 'h22l-2 16h-18z', $pb) . px_path('M' . ($hx - 14) . ' ' . ($hhy - 36) . 'h28v7h-28z', '#2A2622') . px_line('M' . ($hx - 2) . ' ' . ($hhy - 44) . 'q-6 -8 0 -15t0 -14', '#E9E4DA', 2.5, "opacity='.4'"),
            'tote' => px_line('M' . ($hx - 12) . ' ' . ($hhy + 34) . 'Q' . ($hx - 9) . ' ' . ($hhy + 2) . " {$hx} " . ($hhy + 4) . 'T' . ($hx + 12) . ' ' . ($hhy + 34), $pd, 4) . px_path('M' . ($hx - 25) . ' ' . ($hhy + 32) . 'h50l4 66q-28 8 -58 0z', $pc) . px_path('M' . ($hx + 8) . ' ' . ($hhy + 32) . 'h17l4 66q-9 3 -19 4z', $pd) . px_path('M' . ($hx - 14) . ' ' . ($hhy + 50) . 'h18v26h-18z', $pb) . px_line('M' . ($hx - 10) . ' ' . ($hhy + 58) . 'h10M' . ($hx - 10) . ' ' . ($hhy + 65) . 'h7', $pc, 2),
            'board' => "<g transform='rotate(14 {$hx} {$hhy})'><rect x='" . ($hx + 2) . "' y='" . ($hhy - 78) . "' width='20' height='150' rx='10' fill='{$pc}'/><rect x='" . ($hx + 2) . "' y='" . ($hhy - 78) . "' width='6' height='150' rx='3' fill='{$pb}'/>" . px_path('M' . ($hx + 20) . ' ' . ($hhy - 52) . 'h8v10h-8zM' . ($hx + 20) . ' ' . ($hhy + 36) . 'h8v10h-8z', '#8E8A80') . "<g fill='#E6E2D8'><circle cx='" . ($hx + 30) . "' cy='" . ($hhy - 47) . "' r='6'/><circle cx='" . ($hx + 30) . "' cy='" . ($hhy + 41) . "' r='6'/></g></g>",
            'book' => px_path('M' . ($hx - 24) . ' ' . ($hhy - 24) . 'l40 -4 6 50 -40 4z', $pc) . px_path('M' . ($hx - 24) . ' ' . ($hhy - 24) . 'l6 0 6 50 -6 0z', $pb),
            'gloves' => px_line("M{$hx} {$hhy}l-6 26M{$hx} {$hhy}l12 30", '#E6DCC8', 2.5) . px_path('M' . ($hx - 22) . ' ' . ($hhy + 24) . 'q16 -8 26 4q6 24 -8 30q-18 4 -22 -12z', $pc) . px_path('M' . ($hx + 2) . ' ' . ($hhy + 30) . 'q16 -8 26 4q6 24 -8 30q-18 4 -22 -12z', $pd),
            default => '',
        };
    }
    $hidden = $lh === null && $pose !== 'behind';                                               // pockets: the arm goes over the coat; behind the back, under it
    $right = $arm(1, $re, $rh);
    $left = $arm(-1, $le, $lh);
    $under = $pose === 'behind' && $prop === null ? $right . $left : ($pose === 'behind' ? $left : '');
    $over = $pose === 'behind' ? ($prop !== null ? $held . $right : '') : ($prop !== null && in_array($prop['style'], ['bouquet', 'book', 'paper', 'gloves', 'mobile', 'coffee', 'board'], true) ? $left . $held . $right : $held . $right . $left);
    if ($style === 'cape') {                                                                    // under the cloak, only the hands come out
        $over = $prop !== null ? $held . $hand($rh, $re, false) : '';
        $under = '';
    }

    // ---- the head, on top of the collar
    [$behind, $neck, $face, $clip] = $head;
    [$turn, $dy] = ['level' => ['', 0], 'tilt' => ['rotate(-5 240 340)', 0], 'chin' => ['rotate(3 240 340)', -6], 'low' => ['rotate(2 240 340)', 9]][$p['air']];
    $put = "transform='translate(" . ($x - 81.6) . ' ' . (27 + $sit + $dy * .34) . ") scale(.34)'";
    $wrap = fn (string $svg): string => $svg === '' ? '' : "<g {$put}>" . ($turn === '' ? $svg : "<g transform='{$turn}'>{$svg}</g>") . '</g>';
    $tilt = $pose === 'lean' ? "transform='rotate(4 200 590)'" : '';
    $up = $pose === 'brim' && $prop === null ? [$right, $left] : null;                           // that hand is in front of the hat
    $dim = $place === 'plain' ? .25 : .5;
    $seat = $sit ? px_path('M140 ' . ($hy + 4) . 'h120v ' . (596 - $hy - 4) . 'h-120z', '#5B4226') . px_path('M208 ' . ($hy + 4) . 'h52v ' . (596 - $hy - 4) . 'h-52z', '#33251A') . px_line('M140 ' . ($hy + 40) . 'h120M140 ' . ($hy + 90) . 'h120M148 ' . ($hy + 8) . 'V592M252 ' . ($hy + 8) . 'V592', '#1D140E', 4) : '';
    return "<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 400 640'><defs>{$clip}{$defs}</defs>" . ($alone ? '' : fig_place($place)) . ($pose === 'lean' && $place !== 'alley' ? px_path('M236 96h16v500h-16z', '#0D0B0C') : '')
        . "<path d='M160 596L330 640H400V622L250 590z' fill='#000' opacity='{$dim}'/><ellipse cx='200' cy='600' rx='78' ry='9' fill='#000' opacity='{$dim}'/>{$seat}<g {$tilt}>" . $wrap($behind) . $under . $o . "<g {$put}>{$neck}</g>" . $body . $front
        . ($up !== null ? $up[1] : $over) . $wrap($face) . ($up !== null ? $up[0] : '') . '</g></svg>';
}

/**
 * A print from the photo booth, 480 by 360: up to six people, heads and shoulders, in front of a place. $print is
 * 'colour', 'sepia' or 'silver'. The first of $people stands in the middle.
 */
function photo_svg(array $people, string $place, string $print = 'colour'): string
{
    $people = array_slice(array_values(array_filter($people, 'is_array')), 0, 6);
    $n = count($people);
    $rows = $n > 4 ? [array_slice($people, $n - 2), array_slice($people, 0, $n - 2)] : [$people];       // five or six: two stand behind, in the gaps
    $o = '';
    $i = 0;
    foreach ($rows as $row => $line) {
        $front = $row === count($rows) - 1;
        $m = count($line);
        $size = count($rows) > 1 ? ($front ? .4 : .38) : [1 => .62, 2 => .58, 3 => .5, 4 => .43][max(1, $m)];
        $step = count($rows) > 1 ? ($n === 6 ? ($front ? 108 : 216) : 144) : [1 => 0, 2 => 165, 3 => 122, 4 => 106][max(1, $m)];
        $order = $m > 2 && $front ? array_slice([2, 0, 1, 3], 0, $m) : range(0, max(0, $m - 1));            // whoever called them in goes in the middle
        foreach ($m === 0 ? [] : $order as $k => $who) {
            $x = 240 + ($k - ($m - 1) / 2) * $step - 240 * $size;
            $y = 316 - 480 * $size + ($front ? 14 : -78) + ($k % 2 ? -7 : 5);
            $p = person_clean($line[$who]);
            $coat = clothes_piece($p['wear']['coat'] ?? '') ?? clothes_piece('braces');
            $o .= ($front ? '' : px_path('M' . round($x + 62 * $size) . ' ' . round($y + 474 * $size) . 'h' . round(356 * $size) . 'v90h-' . round(356 * $size) . 'z', px_mix($coat['col'][0], MCC_INK, .55)))
                . "<g transform='translate(" . round($x, 1) . ' ' . round($y, 1) . ") scale({$size})'>" . person_bust($p, 'p' . $i++ . substr(md5(json_encode($p)), 0, 5), true) . '</g>';
        }
    }
    $tone = ['sepia' => '.42 .5 .16 0 .06 .34 .42 .13 0 .03 .22 .3 .09 0 .01 0 0 0 1 0', 'silver' => '.34 .5 .16 0 0 .34 .5 .16 0 0 .34 .5 .16 0 .02 0 0 0 1 0'][$print] ?? '';
    $place = isset(MCC_PLACES[$place]) ? $place : 'bar';
    return "<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 480 360'><defs><clipPath id='print'><path d='M16 16h448v300H16z'/></clipPath>" . ($tone === '' ? '' : "<filter id='tone' color-interpolation-filters='sRGB' x='0' y='0' width='1' height='1'><feColorMatrix values='{$tone}'/></filter>")
        . "</defs><path d='M0 0h480v360H0z' fill='#E6DFD0'/><g clip-path='url(#print)'><g" . ($tone === '' ? '' : " filter='url(#tone)'") . "><svg x='16' y='16' width='448' height='300' viewBox='0 70 400 268' preserveAspectRatio='xMidYMid slice'>" . fig_place($place) . "</svg>{$o}</g></g></svg>";
}
