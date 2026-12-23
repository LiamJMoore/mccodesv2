<?php
declare(strict_types=1);

/**
 * The drawings for the streets and the chase: a stretch of road 960 by 320 with the pavement at 262, in the light of
 * the hour. street_scene() puts it together from a district's buildings, what stands in the road, and the player,
 * who is always the one in the tan coat.
 */
const MCC_STREET_W = 960;
const MCC_STREET_ROAD = 262;

/** Somebody standing with their feet at 0,0, about 100 high. $hat: trilby, cap, helmet, scarf, topper or none. */
function street_person(string $coat, string $hat = 'trilby', string $arm = '', float $size = 1.0): string
{
    $head = ['trilby' => "<path d='M-13-86h26v3h-26zM-8-96h16l1 10H-9z' fill='#1A181C'/>", 'cap' => "<path d='M-9-91q9-9 18 0v4H-9zM5-89h11v3H5z' fill='#3A3530'/>", 'helmet' => "<path d='M-10-86q0-16 10-18 10 2 10 18zM-12-86h24v3h-24z' fill='#16202E'/><path d='M-2-97h4v5h-4z' fill='#C9CDD2'/>",
        'scarf' => "<path d='M-10-80q-1-15 10-15t10 15l-3 7H-7z' fill='#8C3B34'/>", 'topper' => "<path d='M-13-86h26v3h-26zM-8-106H8v20H-8z' fill='#131114'/>", 'hair' => "<path d='M-9-80q-3-15 9-15t9 15l3 8h-5l-2-9h-10l-2 9h-5z' fill='#2B1D16'/>", 'none' => "<path d='M-8-86q0-8 8-8t8 8z' fill='#2B1D16'/>"][$hat];
    $legs = $hat === 'scarf' || $hat === 'hair' ? "<path class='legs' d='M-6-28h4v28h-7v-3h3zM3-28h4v25h3V0H3z' fill='#C79A78'/>" : "<path class='legs' d='M-9-34h8l-1 34h-9v-3h3zM1-34h8l-1 31h3v3H2z' fill='#17161A'/>";
    return "<g transform='scale({$size})'>{$legs}<path d='M-9-72h18l7 44h-32z' fill='{$coat}'/><path d='M-1-70h2v40h-2z' fill='#0006'/><circle cy='-81' r='8.500' fill='#D2A682'/>{$head}{$arm}</g>";
}

/** What stands in the road: a figure from the encounters, or something out of a chase. Its feet are at 0,0. */
function street_figure(string $what): string
{
    $box = "<path d='M-30-44h60V0h-60z' fill='#7B5A36'/><path d='M-30-44h60v5h-60zM-30-5h60v5h-60zM-30-44h5V0h-5zM25-44h5V0h-5zM-25-9l46-31 4 4-46 31z' fill='#5A4026'/>";
    return match ($what) {
        'man' => street_person('#5B6470'), 'woman' => street_person('#7F3A44', 'scarf'), 'cop' => street_person('#24364F', 'helmet', "<path d='M14-62l12 22-4 3-13-20z' fill='#24364F'/>"),
        'pair' => "<g transform='translate(-20)'>" . street_person('#4D5A4C') . "</g><g transform='translate(20)'>" . street_person('#6A4B3A', 'cap') . '</g>',
        'kid' => street_person('#4F6B7A', 'cap', '', 0.68),
        'crowd' => implode('', array_map(fn (int $i): string => "<g transform='translate(" . (-78 + $i * 31) . ' ' . (-4 * ($i % 2)) . ")'>" . street_person(['#5B6470', '#7F3A44', '#4D5A4C', '#6A4B3A', '#3F4658', '#75603C'][$i], ['trilby', 'scarf', 'cap', 'topper', 'hair', 'trilby'][$i], '', 0.9 + 0.05 * ($i % 3)) . '</g>', range(0, 5))),
        'car' => "<path d='M-70-20q2-16 18-17l18-20h46l16 20h24q12 2 13 20v8H-70z' fill='#54303A'/><path d='M-28-53h16v15h-29zM-7-53h15l12 15H-7z' fill='#9DB4BC'/><circle cx='-42' cy='-9' r='12' fill='#111'/><circle cx='-42' cy='-9' r='5' fill='#8A857B'/><circle cx='38' cy='-9' r='12' fill='#111'/><circle cx='38' cy='-9' r='5' fill='#8A857B'/><path d='M62-30h6v7h-6z' fill='#F2D98A'/>",
        'dog' => "<path d='M-26-34h34l6-12 6 5h9v8l-13 5-2 6V0h-6v-15h-20V0h-6v-18l-7-16-6-6 3-3z' fill='#8A6A48'/><circle cx='18' cy='-38' r='1.600' fill='#111'/>",
        'cat' => "<path d='M-8 0q-6-22 4-28l-2-14 6 5h5l5-5v14q12 8 9 28z' fill='#23222A'/><path d='M18-2q14-2 12-18' stroke='#23222A' stroke-width='5' fill='none' stroke-linecap='round'/><path d='M-1-34h3v3h-3zM6-34h3v3H6z' fill='#F2C14E'/>",
        'crate' => $box . "<g transform='translate(-44) scale(.7)'>{$box}</g>",
        'door' => "<path d='M-34-112h68V0h-68z' fill='#2A2A30'/><path d='M-26-104h52V0h-52z' fill='#6B3A30'/><path d='M-20-98h40v36h-40z' fill='#F2C14E'/><path d='M-2-98h4v36h-4zM16-48h5v8h-5z' fill='#2A2A30'/>",
        'bag' => "<path d='M-26-30h52l4 30h-60z' fill='#6B4A2C'/><path d='M-10-30v-10h20v10h-5v-5H-5v5z' fill='#3D2917'/><path d='M-4-20h8v7h-8z' fill='#D9B45A'/>",
        'boat' => "<path d='M-86-24H86L66 6H-66z' fill='#5E3A2E'/><path d='M-40-24v-26h50v26z' fill='#8B7F6B'/><path d='M-32-44h12v10h-12zM-10-44H2v10h-12z' fill='#F2D98A'/><path d='M26-24v-66h4v66zM30-88l30 22H30z' fill='#A89C86'/>",
        'cart' => "<path d='M-46-46h84v26h-84z' fill='#6E5130'/><path d='M-50-88h92l6 16h-104z' fill='#8C3B34'/><path d='M-32-88h18l-2 16h-18zM4-88h18l4 16H4z' fill='#DACDB0'/><path d='M-44-72h3v26h-3zM34-72h3v26h-3zM38-40h24v4H38z' fill='#4A3520'/><path d='M-36-50a8 8 0 0116 0zM-18-50a8 8 0 0116 0zM0-50a8 8 0 0116 0z' fill='#C97A2B'/><circle cx='-22' cy='-12' r='12' fill='none' stroke='#2B2018' stroke-width='4'/><circle cx='22' cy='-12' r='12' fill='none' stroke='#2B2018' stroke-width='4'/>",
        'window' => "<g transform='translate(0 -84)'><path d='M-34-52h68v72h-68z' fill='#2A2A30'/><path d='M-28-46h56v60h-56z' fill='#F2C14E'/><path d='M-2-46h4v60h-4zM-28-18h56v4h-56z' fill='#2A2A30'/><path d='M8 14v-22a9 9 0 0118 0v22z' fill='#3A2A22'/><path d='M-40 18h80v7h-80z' fill='#55515A'/></g>",
        'lamp' => "<path d='M-3 0v-150h6V0zM-9-4H9v4H-9zM-12-150h24l-4-18H-8z' fill='#1A1A1E'/><path d='M-8-150H8l-3-14H-5z' fill='#FFE08A'/>",
        'tram' => "<path d='M-110-104h220v88h-220z' fill='#7A3A2E'/><path d='M-110-104h220v10h-220zM-110-40h220v6h-220z' fill='#D9C69A'/><path d='M-98-86h34v38h-34zM-56-86h34v38h-34zM-14-86h34v38h-34zM28-86h34v38H28zM70-86h30v38H70z' fill='#F2D98A'/><path d='M-90-16h40v12h-40zM50-16h40v12H50zM-2-104v-34h4v34z' fill='#17161A'/>",
        'rail' => "<path d='M-90-78h180v60h-180z' fill='#2C2A2E'/><path d='M-82-70h52v44h-52zM-20-70h52v44h-52zM42-70h40v44H42z' fill='#5A4334'/><path d='M-96-18h192v5h-192z' fill='#111'/><circle cx='-60' cy='-8' r='8' fill='#8A857B'/><circle cx='0' cy='-8' r='8' fill='#8A857B'/><circle cx='60' cy='-8' r='8' fill='#8A857B'/><path d='M-120-70h12V0h-12zM-120-58H-8v8h-112z' fill='#D9D2C0'/><path d='M-100-58h18v8h-18zM-64-58h18v8h-18z' fill='#B23A2E'/>",
        'junction' => "<path d='M-3 0v-122h6V0z' fill='#1A1A1E'/><path d='M-13-166h26v54h-26z' fill='#26262B'/><circle cy='-156' r='7' fill='#E0533D'/><circle cy='-139' r='7' fill='#4A3A1E'/><circle cy='-122' r='7' fill='#1E3A2A'/>",
        'bridge' => "<path d='M-60 0v-150h24V0zM60 0v-150H36V0z' fill='#3A3C44'/><path d='M-64-156h32v8h-32zM32-156h32v8H32z' fill='#55585F'/><path d='M-36-6L20-70l6 6-52 58z' fill='#8A7A5C'/>",
        'hill' => "<path d='M-150 0L150 0 150-70z' fill='#2E2B33'/><path d='M60-24h8v-50h26v-14H60z' fill='#D9D2C0'/><path d='M72-84l18 3-14 6z' fill='#B23A2E'/>",
        'alley' => "<path d='M-36 0l4-46h34l4 46z' fill='#6B7076'/><path d='M-36-52h42v7h-42z' fill='#8B9096'/><path d='M16 0l3-38h28l3 38z' fill='#5A5F65'/><path d='M14-20l40 8-4 7-40-8z' fill='#8B9096'/>",
        'roofs' => "<path d='M-90 0v-46h50v-24h26v24h64V0z' fill='#3A2F30'/><path d='M-36-96h18v26h-18zM22-74h14v28H22z' fill='#6E4438'/><path d='M-40-100h26v6h-26zM18-78h22v6H18z' fill='#8A5A4A'/>",
        default => '',
    };
}

/** The buildings of a district, along the whole of the road. */
function street_buildings(string $district, array $sky, int $seed): string
{
    $r = art_random($seed * 131 + crc32($district) % 9973);
    [, , , $far, $near, $lamp, $lit] = $sky;
    $o = $win = '';
    $base = MCC_STREET_ROAD;
    $windows = function (int $x, int $y, int $w, int $h, int $sx, int $sy, int $ww, int $wh) use (&$win, $r, $lit): void {
        for ($wy = $y; $wy + $wh <= $h; $wy += $sy) {
            for ($wx = $x; $wx + $ww <= $w; $wx += $sx) {
                $win .= $r(1, 100) <= $lit ? "M{$wx} {$wy}h{$ww}v{$wh}h-{$ww}z" : '';
            }
        }
    };
    $front = ['docks' => '#26262C', 'downtown' => '#24252C', 'market' => '#2C2528', 'strip' => '#251F2B', 'yard' => '#2B2A2C', 'back' => '#2A2324'][$district] ?? '#26262C';
    for ($x = -10; $x < MCC_STREET_W;) {
        [$w, $h] = match ($district) {
            'docks' => [$r(150, 230), $r(82, 116)], 'downtown' => [$r(74, 120), $r(170, 246)], 'market' => [$r(84, 124), $r(112, 150)],
            'strip' => [$r(110, 170), $r(120, 180)], 'yard' => [$r(210, 300), $r(92, 108)], default => [$r(90, 130), $r(150, 205)] };
        $y = $base - $h;
        $shade = ['#0000', '#0002', '#0003'][$r(0, 2)];
        $o .= "<path d='M{$x} {$y}h{$w}v{$h}h-{$w}z' fill='{$front}'/><path d='M{$x} {$y}h{$w}v{$h}h-{$w}z' fill='{$shade}'/><path d='M{$x} {$y}h{$w}v4h-{$w}z' fill='#0004'/>";
        $m = $x + intdiv($w, 2);
        if ($district === 'docks') {
            $o .= "<path d='M" . ($m - 24) . ' ' . ($base - 58) . "h48v58h-48z' fill='#17161A'/><path d='M{$x} {$y}l{$m} 0' stroke='none'/><path d='M" . ($x + 8) . " {$y}L{$m} " . ($y - 24) . 'L' . ($x + $w - 8) . " {$y}z' fill='{$front}'/>";
            $windows($x + 14, $y + 16, $m - 30, $y + 34, 22, 40, 12, 14);
            $windows($m + 34, $y + 16, $x + $w - 10, $y + 34, 22, 40, 12, 14);
        } elseif ($district === 'market') {
            [$a, $b] = [['#8C3B34', '#DACDB0'], ['#3F6B5A', '#DACDB0'], ['#B7842F', '#4A3520']][$r(0, 2)];
            $o .= "<path d='M" . ($x + 6) . ' ' . ($base - 60) . 'h' . ($w - 12) . "l8 22h-" . ($w + 4) . "z' fill='{$a}'/>";
            for ($s = $x + 14; $s < $x + $w - 18; $s += 24) {
                $o .= "<path d='M{$s} " . ($base - 60) . 'h11v22h-12z\' fill=\'' . $b . "'/>";
            }
            $o .= "<path d='M" . ($x + 10) . ' ' . ($base - 38) . 'h' . ($w - 20) . "v38h-" . ($w - 20) . "z' fill='#171317'/><path d='M" . ($x + 14) . ' ' . ($base - 18) . 'h' . ($w - 28) . "v18h-" . ($w - 28) . "z' fill='#5B4227'/>";
            for ($s = $x + 20; $s < $x + $w - 20; $s += 13) {
                $o .= "<circle cx='{$s}' cy='" . ($base - 20) . "' r='6' fill='" . ['#C97A2B', '#8FA04A', '#B5483B'][$r(0, 2)] . "'/>";
            }
            $windows($x + 14, $y + 14, $x + $w - 10, $base - 66, 26, 32, 12, 18);
        } elseif ($district === 'strip') {
            $c = ['#E0533D', '#F2C14E', '#4FA3A0', '#D9709A'][$r(0, 3)];
            $sy = $y + $r(18, 34);
            $o .= "<path d='M" . ($x + 14) . " {$sy}h" . ($w - 28) . "v34h-" . ($w - 28) . "z' fill='#120F16' stroke='{$c}' stroke-width='3'/><path class='bulbs' d='M" . ($x + 26) . ' ' . ($sy + 17) . 'h' . ($w - 52) . "' stroke='{$c}' stroke-width='7' stroke-dasharray='" . ['14 6', '4 8', '22 5 6 5'][$r(0, 2)] . "'/>";
            $o .= "<path d='M" . ($m - 17) . ' ' . ($base - 52) . "h34v52h-34z' fill='{$c}' opacity='.85'/><path d='M" . ($m - 11) . ' ' . ($base - 46) . "h22v46h-22z' fill='#120F16'/><path d='M" . ($m - 30) . ' ' . ($base - 60) . "h60v8h-60z' fill='#120F16'/>";
            $windows($x + 14, $sy + 46, $x + $w - 10, $base - 62, 24, 28, 12, 16);
        } elseif ($district === 'yard') {
            for ($s = $x + 6; $s < $x + $w; $s += 14) {
                $o .= "<path d='M{$s} " . ($y - 9) . "l5 9 5-9' stroke='#55525A' stroke-width='2' fill='none'/>";
            }
            for ($by = $y + 14; $by < $base; $by += 16) {
                $o .= "<path d='M{$x} {$by}h{$w}' stroke='#0003' stroke-width='2'/>";
            }
            $o .= "<path d='M" . ($x - 14) . ' ' . ($y - 50) . 'h44v' . ($h + 50) . "h-44z' fill='#201F23'/><path d='M" . ($x - 20) . ' ' . ($y - 60) . "h56v12h-56z' fill='#17161A'/>";
            $win .= 'M' . ($x - 6) . ' ' . ($y - 42) . 'h28v16h-28z';
        } else {
            $o .= "<path d='M" . ($m - 13) . ' ' . ($base - 44) . "h26v44h-26z' fill='#141216'/>";
            $windows($x + 12, $y + 14, $x + $w - 10, $base - 54, $district === 'downtown' ? 18 : 26, $district === 'downtown' ? 22 : 34, $district === 'downtown' ? 9 : 13, $district === 'downtown' ? 12 : 19);
            if ($district === 'back') {
                for ($fy = $y + 40; $fy < $base - 60; $fy += 34) {                    // the fire escape
                    $o .= "<path d='M" . ($x + 10) . " {$fy}h44M" . ($x + 12) . " {$fy}v-9h40v9M" . ($x + 18) . " {$fy}l28 34' stroke='#4A444A' stroke-width='2.5' fill='none'/>";
                }
            } elseif ($r(0, 2) === 0) {
                $o .= "<path d='M" . ($m - 3) . ' ' . ($y - 30) . "h4v30h-4zM" . ($x + 16) . ' ' . ($y - 14) . 'h' . ($w - 32) . 'v14h-' . ($w - 32) . "z' fill='{$near}'/>";
            }
        }
        $x += $w + ($district === 'yard' ? 0 : $r(2, 12));
    }
    $more = match ($district) {
        'docks' => "<path d='M700 178V30h8v148zM640 34h190v7H640zM704 32l90-20 4 6-90 20zM652 41v46h3V41zM640 87h28v18h-28z' fill='{$far}'/><path d='M120 176V60h6v116zM60 62h150v5H60z' fill='{$far}'/>",
        'back' => "<path d='M300 118q90 26 190 0' stroke='#55515A' stroke-width='2' fill='none'/><path d='M330 124l22 4-2 26-22-4zM374 130h24v30h-24zM420 130l20-3 3 24-20 4z' fill='#B9AE98'/>", default => '' };
    return $more . $o . "<path d='{$win}' fill='{$lamp}' opacity='.9'/>";
}

/** What is between you and the street: rain, snow, banks of fog. It stands still, as the rest of the drawing does. */
function street_weather(string $weather, int $wide): string
{
    $as = MCC_WEATHER_RARE[$weather]['as'] ?? $weather;
    $r = art_random(crc32($weather) % 9973);
    $d = '';
    if ($as === 'rain' || $as === 'storm') {
        for ($i = 0; $i < ($as === 'storm' ? 130 : 80); $i++) {
            $d .= 'M' . $r(0, $wide) . ' ' . $r(-10, 300) . 'l-6 22';
        }
        return "<path d='{$d}' stroke='" . ($weather === 'redrain' ? '#D0584A' : '#DCE8F2') . "' stroke-width='1.500' stroke-linecap='round' opacity='.4'/><path d='M60 312h150M380 306h90M640 314h200' stroke='#DCE8F2' stroke-width='3' stroke-linecap='round' opacity='.22'/>";
    }
    if ($as === 'snow') {
        for ($i = 0; $i < ($weather === 'whiteout' ? 260 : 110); $i++) {
            $d .= 'M' . $r(0, $wide) . ' ' . $r(0, 316) . 'h.1';
        }
        return "<path d='M0 262h{$wide}v7H0zM0 310h{$wide}v10H0z' fill='#EEF2F6' opacity='.75'/><path d='{$d}' stroke='#fff' stroke-width='4' stroke-linecap='round' opacity='.7'/>";
    }
    if ($as === 'fog') {
        $c = art_sky('dusk', $weather)[1];
        for ($i = 0; $i < 6; $i++) {
            $d .= "<rect x='" . $r(-260, 500) . "' y='" . $r(90, 270) . "' width='" . $r(420, 900) . "' height='44' rx='22'/>";
        }
        return "<g fill='" . art_mix($c, '#C8C8C0', 45) . "' opacity='.2'>{$d}</g>";
    }
    return '';
}

/**
 * The whole drawing, as <svg>. $opt: 'district', 'phase', 'seed', 'figure' (standing by the player), 'walk' => true
 * while they have just set off, and for a chase 'gap', 'ride' and 'set'. $says is what it shows, for a screen reader.
 */
function street_scene(string $says, array $opt): string
{
    $opt += ['weather' => '', 'district' => 'downtown', 'phase' => art_phase(), 'seed' => 1, 'figure' => '', 'gap' => null, 'ride' => '', 'set' => '', 'car' => null];
    $sky = art_sky($opt['phase'], $opt['weather']);
    $road = MCC_STREET_ROAD;
    $W = MCC_STREET_W;
    $day = $opt['phase'] === 'day';
    $o = "<path d='M0 0h{$W}v320H0z' fill='{$sky[1]}'/><path d='M0 150h{$W}v120H0z' fill='{$sky[2]}' opacity='.55'/>";
    $r = art_random($opt['seed'] * 17 + 3);
    $o .= "<circle cx='" . $r(560, 880) . "' cy='" . $r(44, 80) . "' r='" . ($day ? 24 : 17) . "' fill='{$sky[7]}' opacity='" . round((MCC_ART_WEATHER[$opt['weather']][4] ?? 100) * 0.009, 2) . "'/>";
    $far = '';
    for ($x = 0; $x < $W; $x += $w) {
        $w = $r(44, 90);
        $h = $r(120, 200);
        $far .= "M{$x} " . ($road - $h) . "h{$w}v{$h}h-{$w}z";
    }
    $o .= "<g class='far'><path d='{$far}' fill='{$sky[3]}'/></g>";
    $houses = street_buildings($opt['district'], $sky, $opt['seed']);
    $lamps = '';
    foreach ([150, 470, 790] as $x) {
        $lamps .= ($day ? '' : "<path d='M" . ($x - 14) . " 108L" . ($x - 74) . " {$road}h148L" . ($x + 14) . " 108z' fill='#FFE08A' opacity='.09'/>") . "<g transform='translate({$x} {$road})'>" . street_figure('lamp') . '</g>';
    }
    $chase = $opt['gap'] !== null;
    $strip = "<g class='near'>{$houses}{$lamps}</g>";
    $o .= $chase ? "<g class='rolling'>{$strip}<g transform='translate({$W})'>{$strip}</g></g>" : $strip;
    $o .= "<path d='M0 {$road}h{$W}v14H0z' fill='#4A474C'/><path d='M0 " . ($road + 14) . "h{$W}v44H0z' fill='" . ($day ? '#3B3B40' : '#1D1C21') . "'/><g class='" . ($chase ? 'line' : '') . "'><path d='M0 300h1920' stroke='" . ($day ? '#8A857B' : '#5A5750') . "' stroke-width='4' stroke-dasharray='46 34'/></g>";
    if ($chase) {
        $gap = (int)$opt['gap'];
        $you = 660;
        $law = $you - 118 - $gap * 62;
        $o .= $opt['set'] !== '' ? "<g class='ahead' transform='translate(850 {$road}) scale(.9)'>" . street_figure(['market' => 'cart', 'docks' => 'crate', 'crowd' => 'crowd', 'door' => 'door'][$opt['set']] ?? $opt['set']) . '</g>' : '';
        $o .= "<g class='law' transform='translate({$law} 298)'><g class='bob'>" . ($opt['ride'] === ''
            ? "<g transform='translate(-22 -6) skewX(-9)'>" . street_person('#24364F', 'helmet') . "</g><g transform='translate(22 2) skewX(-9)'>" . street_person('#24364F', 'helmet') . '</g>'
            : "<path d='M-72-20q2-14 16-16l18-20h48l18 20h26q12 2 13 18v9H-72z' fill='#1C2A40'/><path d='M-30-52h18v15h-31zM-7-52h15l12 15H-7z' fill='#9DB4BC'/><path d='M-44-30h84v5h-84z' fill='#C9CDD2'/><path class='beacon' d='M-10-68h16v11h-16z' fill='#E0533D'/><circle cx='-42' cy='-8' r='12' fill='#0C0C0E'/><circle cx='-42' cy='-8' r='5' fill='#8A857B'/><circle cx='40' cy='-8' r='12' fill='#0C0C0E'/><circle cx='40' cy='-8' r='5' fill='#8A857B'/><path d='M66-28L150-44v36z' fill='#FFE9A8' opacity='.3'/>") . '</g></g>';
        $o .= "<g class='you' transform='translate({$you} 298)'><g class='bob'>" . ($opt['car'] !== null && $opt['ride'] === 'car' ? street_motor($opt['car']) : match ($opt['ride']) {
            '' => "<g transform='skewX(-12)'>" . street_person('#C39A56') . '</g>',
            'bike' => "<g transform='translate(-4 -14) skewX(-14) scale(.86)'>" . street_person('#C39A56') . "</g><path d='M-34-24h50l12-16 5 3-14 28h-50z' fill='#7A3A2E'/><circle cx='-30' cy='-10' r='13' fill='none' stroke='#0C0C0E' stroke-width='6'/><circle cx='34' cy='-10' r='13' fill='none' stroke='#0C0C0E' stroke-width='6'/>",
            default => "<g transform='translate(-2 -28) scale(.62)'>" . street_person('#C39A56') . "</g><path d='M-72-20q2-14 16-16h96q26 0 28 18v9H-72z' fill='" . ($opt['ride'] === 'sports' ? '#B23A2E' : '#8A6A2E') . "'/><path d='M14-36l12-18 4 2-8 16z' fill='#9DB4BC'/><circle cx='-42' cy='-8' r='12' fill='#0C0C0E'/><circle cx='-42' cy='-8' r='5' fill='#C9CDD2'/><circle cx='40' cy='-8' r='12' fill='#0C0C0E'/><circle cx='40' cy='-8' r='5' fill='#C9CDD2'/>" }) . '</g></g>';
    } else {
        $o .= $opt['figure'] !== '' && $opt['figure'] !== 'nobody' ? "<g transform='translate(548 " . (in_array($opt['figure'], ['door', 'window'], true) ? $road : 290) . ")'><g class='them'>" . street_figure($opt['figure']) . '</g></g>' : '';
        $o .= "<g transform='translate(418 292)'><g class='you" . (empty($opt['walk']) ? '' : ' walking') . "'>" . street_person('#C39A56') . '</g></g>';
    }
    $o .= street_weather($opt['weather'], $W);
    return "<svg class='street p-{$opt['phase']}' viewBox='0 0 {$W} 320' preserveAspectRatio='xMidYMax slice' role='img' aria-label='" . e($says) . "'>{$o}</svg>";
}

/** A car out of somebody's lock-up, as it is, with its wheels on the line a street's traffic runs on. */
function street_motor(array $car): string
{
    return str_replace("<svg class='car'", "<svg class='car' x='-104' y='-74' width='200' height='79.3'", motors_car_svg($car));
}

/** What there is to do about it: one button for each way, with its odds. $odds is given a way and returns ['chance', 'cost', 'why'], and 'also' if there is more to say (HTML). */
function street_ways(array $ways, callable $odds): string
{
    $out = '';
    foreach ($ways as $k => $w) {
        $o = $odds($w);
        $sure = $w['odds'] >= 100;
        $stat = ['IQ' => 'IQ', '' => 'luck'][$w['stat']] ?? $w['stat'];
        $under = $o['why'] !== '' ? "<small class='shut'>" . e($o['why']) . '</small>'
            : "<small>" . implode(', ', array_filter([$sure ? '' : "on your {$stat}", $o['cost'] > 0 ? 'costs ' . money_formatter($o['cost']) : '', !$sure || $o['cost'] > 0 ? '' : 'nothing to it', $o['also'] ?? ''])) . '</small>';
        $out .= "<button name='way' value='{$k}'" . ($o['why'] !== '' ? ' disabled' : '') . "><span><b>" . e($w['label']) . "</b>{$under}</span><em>" . ($sure ? 'Sure' : "{$o['chance']}%") . "<i style='--v:{$o['chance']}%'></i></em></button>";
    }
    return $out;
}
