<?php
declare(strict_types=1);

/**
 * LMCodes: drawings for the Night Mail. The train runs from right to left, so that the carriages read one to five. Flat
 * shapes in the colours of the hour (art_sky). Nothing here is stored or asked of the database, and nothing is drawn that
 * whoever is looking could not know: rail_see() has been over it first.
 */
const MCC_RAIL_W = 1500;                             // the scene, in units...
const MCC_RAIL_H = 400;
const MCC_RAIL_Y = 318;                              // ...and where the rails are

function rail_car_x(int $car): int
{
    return 352 + ($car - 1) * 224;
}

/**
 * The scene. $o: 'mode' => 'platform' | 'run' | 'stop', 'place' (for 'stop'), 'phase', 'weather', 'city' (the platform's number),
 * 'part' => 0 to 1, 'cars' => car => ['men' => n or null, 'open', 'lit'], 'strong', 'real' (or null), 'at' => where the robbers are or 0,
 * 'hands' => how many, 'roof', 'engine' => men or null, 'cut' => the back is on another line, 'alarm', 'open' => show the insides, 'say' => for those who cannot see it.
 */
function rail_scene_art(array $o): string
{
    [$top, $mid, $low, $far, $near, $lamp, , $orb] = art_sky($o['phase'], $o['weather']);
    $dark = in_array($o['phase'], ['night', 'deep'], true);
    $w = MCC_RAIL_W;
    $y = MCC_RAIL_Y;
    $r = art_random((int)($o['city'] ?? 1) * 37 + 11);
    $s = "<svg class='rl-art' viewBox='0 0 {$w} " . MCC_RAIL_H . "' role='img' aria-label='" . e($o['say'] ?? 'The train') . "'><defs><linearGradient id='rlS' x1='0' y1='0' x2='0' y2='1'><stop offset='0' stop-color='{$top}'/><stop offset='.6' stop-color='{$mid}'/><stop offset='1' stop-color='{$low}'/></linearGradient></defs>"
        . "<path d='M0 0h{$w}v" . MCC_RAIL_H . "H0z' fill='url(#rlS)'/>";
    $tunnel = $o['mode'] === 'stop' && $o['place'] === 'tunnel';
    $bridge = $o['mode'] === 'stop' && $o['place'] === 'bridge';
    if ($dark && !$tunnel) {
        $d = '';
        for ($i = 0; $i < 46; $i++) {
            $d .= 'M' . $r(0, $w) . ' ' . $r(4, 150) . 'h' . ($i % 6 ? '1.6' : '2.8');
        }
        $s .= "<path d='{$d}' stroke='#fff' stroke-width='1.8' opacity='" . ($o['weather'] === '' || $o['weather'] === 'clear' ? '.5' : '.12') . "'/>";
    }
    $s .= "<circle cx='1210' cy='74' r='30' fill='{$orb}' opacity='" . ($o['weather'] === '' ? '.95' : '.3') . "'/>" . ($dark ? "<circle cx='1223' cy='66' r='27' fill='{$top}'/>" : '');
    // far hills, near hills, a village now and then. Each is as wide as the picture and drawn twice, so that it can go round
    $hills = fn (int $base, int $up, int $down): string => (function () use ($base, $up, $down, $r, $w): string {
        $d = "M0 400V{$base}";
        $from = $base;
        for ($x = 0; $x < $w; $x += 250) {
            $to = $x + 250 >= $w ? $base : $base + $r(-$up, $down);
            $d .= 'C' . ($x + 90) . " {$from} " . ($x + 160) . " {$to} " . ($x + 250) . " {$to}";
            $from = $to;
        }
        return $d . 'V400z';
    })();
    $twice = fn (string $class, string $inner): string => "<g class='{$class}'><g>{$inner}</g><g transform='translate(-{$w} 0)'>{$inner}</g></g>";
    if (!$tunnel) {
        $s .= $twice('rl-far', "<path d='" . $hills(196, 62, 18) . "' fill='{$far}'/>");
        $v = '';
        $lit = '';
        foreach ([180, 860] as $x) {
            for ($i = 0; $i < 7; $i++) {
                $h = $r(16, 34);
                $v .= "M{$x} 262v-{$h}l11-9 11 9v{$h}z";
                $lit .= $r(0, 2) ? 'M' . ($x + 7) . ' ' . (268 - $h) . 'h6v7h-6z' : '';
                $x += $r(20, 34);
            }
            $v .= 'M' . $x . ' 262v-46l7-22 7 22v46z';
        }
        $s .= $twice('rl-mid', "<path d='" . $hills(244, 26, 12) . "{$v}' fill='{$near}'/><path d='{$lit}' fill='{$lamp}'/>");
        if (!$bridge && $o['mode'] !== 'platform') {
            $d = '';
            for ($x = 60; $x < $w; $x += 250) {
                $d .= "M{$x} {$y}V118M" . ($x - 17) . ' 130h34M' . ($x - 12) . ' 143h24';
            }
            $wire = '';
            for ($x = -190; $x < $w; $x += 250) {
                $wire .= "M{$x} 128q125 26 250 0M{$x} 141q125 26 250 0";
            }
            $s .= $twice('rl-poles', "<path d='{$d}' stroke='{$near}' stroke-width='6'/><path d='{$wire}' stroke='{$near}' stroke-width='1.6' fill='none'/>");
        }
    }
    $ground = art_mix($near, '#000000', 25);
    $s .= $bridge ? rail_bridge_art($near, $ground) : ($tunnel ? rail_tunnel_art() : "<path d='M0 " . ($y + 2) . "h{$w}V400H0z' fill='{$ground}'/>");
    $s .= match (true) {
        $o['mode'] === 'platform' => rail_platform_art($near, $lamp, (int)$o['city']),
        $o['mode'] === 'stop' && $o['place'] === 'water' => rail_water_art($near),
        $o['mode'] === 'stop' && $o['place'] === 'junction' => rail_junction_art($near, $o['cut'] ?? false),
        default => '',
    };
    // sleepers and rail
    $d = '';
    for ($x = 0; $x < $w; $x += 30) {
        $d .= "M{$x} " . ($y + 5) . 'h17';
    }
    $s .= $twice('rl-line', "<path d='{$d}' stroke='#2E2A26' stroke-width='7'/>") . "<path d='M0 {$y}h{$w}' stroke='#7D7A73' stroke-width='4'/>";
    // the train
    $s .= "<g class='rl-train'>" . ($o['mode'] === 'run' ? rail_smoke_art($dark) : ($tunnel ? '' : "<path d='M96 150q-6-30 16-44t8-42q26 26 6 50t-10 36z' fill='#C9C5BA' opacity='.32'/>")) . rail_engine_art($lamp, $o['engine'] ?? null);
    foreach (MCC_RAIL_CARS as $c => $_) {
        $car = $o['cars'][$c] ?? ['men' => null, 'open' => 0];
        $s .= "<g" . (($o['cut'] ?? false) && $c > 3 ? " transform='translate(24 6)'" : '') . '>' . rail_car_art($c, $car + ['lit' => 1], $o, $lamp) . '</g>';
    }
    if (($o['roof'] ?? 0) > 0) {
        for ($i = 0; $i < $o['roof']; $i++) {
            $s .= rail_man_art(930 + $i * 34, 182, 'g', '#0B0B0D', '#E6DEC6');
        }
    }
    $s .= '</g>';
    if ($tunnel) {
        $s .= "<path d='M0 0h{$w}v56H0z' fill='#08080A'/><g class='rl-fume'><path d='M0 92q190-40 380-6t380-10 380 8 360-12v52q-190 26-380 6t-380 14-380-10-360 10z' fill='#6A665E' opacity='.34'/></g>";
    }
    if ($o['mode'] !== 'run') {                           // what each is called, where it can be read
        foreach (array_keys(MCC_RAIL_CARS) as $c) {
            $mine = ($o['at'] ?? 0) === $c;
            $s .= "<text x='" . (rail_car_x($c) + 105 + (($o['cut'] ?? false) && $c > 3 ? 24 : 0)) . "' y='372' text-anchor='middle' class='rl-name" . ($mine ? ' on' : '') . "'>" . rail_plate($c) . '</text>';
        }
    }
    if ($o['mode'] === 'run') {                           // grass, close by
        $d = '';
        for ($x = 0; $x < $w; $x += $r(40, 150)) {
            $h = $r(16, 38);
            $d .= "M{$x} 400q4-{$h} -7-" . ($h + 10) . 'q14 12 13 ' . ($h + 2) . 'q6-20 15-' . ($h - 4) . "q-7 14-5 {$h}z";
        }
        $s .= $twice('rl-near', "<path d='{$d}' fill='#050507'/>");
    }
    $fall = MCC_ART_WEATHER[$o['weather']][5] ?? '';
    if (!$tunnel && in_array($o['weather'], ['rain', 'storm', 'redrain', 'fisthail', 'fishrain'], true)) {
        $d = '';
        for ($i = 0; $i < 90; $i++) {
            $d .= 'M' . $r(0, $w) . ' ' . $r(0, 370) . 'l9 24';
        }
        $s .= "<path d='{$d}' stroke='#C8D2DA' stroke-width='1.500' opacity='.3'/>";
    } elseif (!$tunnel && $fall === 'fog') {
        $s .= "<path d='M0 176q190-26 400-4t420-6 680 8v34q-200 18-420 2t-420 10-660-6zM0 262q230-20 460-2t460-6 580 6v30q-240 20-480 4t-460 8-560-6z' fill='" . art_mix($mid, '#FFFFFF', 26) . "' opacity='.4'/>";
    } elseif (!$tunnel && $fall === 'snow') {
        $d = '';
        for ($i = 0; $i < 110; $i++) {
            $d .= 'M' . $r(0, $w) . ' ' . $r(0, 390) . 'h.1';
        }
        $s .= "<path d='{$d}' stroke='#F1F3F5' stroke-width='5' stroke-linecap='round' opacity='.6'/>";
    }
    return $s . '</svg>';
}

function rail_bridge_art(string $near, string $ground): string
{
    $y = MCC_RAIL_Y;
    $w = MCC_RAIL_W;
    $d = '';
    for ($x = 90; $x < $w - 60; $x += 110) {
        $d .= "M{$x} " . ($y + 14) . "l55 66 55-66M" . ($x + 55) . ' ' . ($y + 80) . "V" . ($y + 14);
    }
    return "<path d='M0 " . ($y + 2) . "h64l40 82H0zM{$w} " . ($y + 2) . "h-64l-40 82h104z' fill='{$ground}'/><path d='M60 {$y}h" . ($w - 120) . "v14H60z' fill='#3A332C'/><path d='{$d}' stroke='#3A332C' stroke-width='7' fill='none'/><path d='M300 392q60-7 120 0t120 0 120 0 120 0 120 0' stroke='#4C6472' stroke-width='2.500' fill='none' opacity='.7'/>";
}

function rail_tunnel_art(): string
{
    $w = MCC_RAIL_W;
    $d = '';
    for ($row = 0; $row < 9; $row++) {
        for ($x = $row % 2 * 45 - 45; $x < $w; $x += 90) {
            $d .= "M{$x} " . (60 + $row * 29) . 'h84v23h-84z';
        }
    }
    return "<path d='M0 0h{$w}v400H0z' fill='#0E0D0F'/><path d='{$d}' fill='#17151A'/><path d='M0 " . (MCC_RAIL_Y + 2) . "h{$w}V400H0z' fill='#0A0A0C'/><path d='M210 96h26M640 96h26M1070 96h26' stroke='#A8772A' stroke-width='9'/>";
}

function rail_platform_art(string $near, string $lamp, int $city): string
{
    $d = '';
    $g = '';
    for ($x = 70; $x < MCC_RAIL_W; $x += 230) {
        $d .= "M{$x} 318V92h9v226z";
        $g .= $x > 500 && $x < 800 ? '' : 'M' . ($x + 92) . ' 100v14h-13l-7 16h46l-7-16h-13v-14z';
    }
    $name = strtoupper(substr(rail_cities()[$city] ?? '', 0, 1)) . substr(rail_cities()[$city] ?? '', 1);
    return "<path d='M0 62h1500l-22 32H22z' fill='" . art_mix($near, '#4A4038', 40) . "'/><path d='M0 94h1500v7H0z' fill='#0B0B0D'/><path d='{$d}' fill='#2B2622'/><path d='{$g}' fill='{$lamp}'/>"
        . "<g><path d='M610 108h280v42H610z' fill='#15242B' stroke='#D9CFB4' stroke-width='3'/><text x='750' y='138' text-anchor='middle' font-family='Big Shoulders,sans-serif' font-weight='900' font-size='28' fill='#F1EDE2'>" . e($name) . '</text></g>'
        . "<path d='M0 344h1500v56H0z' fill='#2A2724'/><path d='M0 344h1500v6H0z' fill='#A39E92'/>";
}

function rail_water_art(string $near): string
{
    return "<path d='M120 318V150M190 318V150M120 250l70-60M190 250l-70-60' stroke='#3B342E' stroke-width='8'/><path d='M92 66h126v86H92z' fill='#4A4038'/><path d='M92 86h126M92 128h126' stroke='#2B2622' stroke-width='5'/><path d='M84 66l71-30 71 30z' fill='#2B2622'/><path d='M218 134h74v30' stroke='#6B635A' stroke-width='11' fill='none'/><path d='M292 164v44' stroke='#8FB3C4' stroke-width='5'/>";
}

function rail_junction_art(string $near, bool $cut): string
{
    $y = MCC_RAIL_Y;
    return "<path d='M880 {$y}q240 4 620 34' stroke='#7D7A73' stroke-width='4' fill='none'/><path d='M300 {$y}V96' stroke='#3B342E' stroke-width='9'/><path d='M300 104l58 " . ($cut ? '30' : '-2') . "v14l-58 " . ($cut ? '-28' : '2') . "z' fill='#B8413B'/><circle cx='300' cy='122' r='8' fill='" . ($cut ? '#E3B53A' : '#EF6A62') . "'/>";
}

function rail_smoke_art(bool $dark): string
{
    $s = "<g class='rl-smoke' fill='" . ($dark ? '#6E6B66' : '#E4E0D6') . "'>";
    foreach ([[108, 134, 12], [122, 114, 18], [148, 98, 24], [184, 88, 29], [228, 82, 33], [280, 78, 36], [340, 78, 38], [408, 80, 38], [482, 84, 36], [560, 88, 32], [636, 92, 26]] as $i => [$x, $y, $r]) {
        $s .= "<circle cx='{$x}' cy='{$y}' r='{$r}' opacity='" . round(0.46 - $i * 0.036, 2) . "'/>";
    }
    return $s . '</g>';
}

function rail_wheels(array $xs, int $r, int $y): string
{
    $s = '';
    foreach ($xs as $x) {
        $a = $r - 3;
        $s .= "<g class='rl-w'><circle cx='{$x}' cy='{$y}' r='{$r}' fill='#141416' stroke='#6B665C' stroke-width='3.500'/><path d='M" . ($x - $a) . " {$y}h" . (2 * $a) . "M{$x} " . ($y - $a) . 'v' . (2 * $a) . "' stroke='#6B665C' stroke-width='2.500'/></g>";
    }
    return $s;
}

function rail_engine_art(string $lamp, ?int $men): string
{
    $s = "<path d='M44 214h176v62H44z' fill='#23262A'/><path d='M44 214q-14 31 0 62h10v-62z' fill='#34383D'/><path d='M96 214h26v-46h-26z' fill='#1B1D20'/><path d='M89 160h40v11H89z' fill='#34383D'/><path d='M150 214q14-24 28 0z' fill='#8A6A2B'/><path d='M70 214v62M134 214v62M196 214v62' stroke='#8A6A2B' stroke-width='4'/>"
        . "<path d='M212 178h72v98h-72z' fill='#1B1D20'/><path d='M204 168h90v12h-90z' fill='#34383D'/><path d='M224 194h46v34h-46z' fill='" . $lamp . "'/><path d='M20 276h268v14H20z' fill='#4A1F1B'/><path d='M20 290l-14 20h34l6-20z' fill='#2B2B2F'/><circle cx='40' cy='232' r='9' fill='{$lamp}'/><path d='M40 232L-10 214v44z' fill='{$lamp}' opacity='.16'/>"
        . "<path d='M296 214h46v66h-46z' fill='#23262A'/><path d='M296 214q12-18 23-6t23 6z' fill='#0B0B0D'/><path d='M296 280h46v8h-46z' fill='#4A1F1B'/>" . rail_wheels([88, 142, 196], 25, 293) . rail_wheels([48, 250, 308, 332], 13, 305) . "<path d='M88 300h108' stroke='#8A857A' stroke-width='5'/>";
    return $s . rail_man_art(258, 230, 'g', '#17130C', '#17130C', 0.8, false) . ($men === null ? '' : implode('', array_map(fn (int $i): string => rail_man_art(300 + $i * 18, 212, 'g', '#0B0B0D', '#E6DEC6', 0.85), $men > 0 ? range(0, $men - 1) : [])));
}

/** Somebody standing with their feet at ($x, $y): 'g' a guard, in a peaked cap with a rifle; 'r' a robber, in a brim and a long coat. */
function rail_man_art(int $x, int $y, string $who, string $fill, string $edge, float $size = 1.0, bool $gun = true): string
{
    $d = $who === 'g'
        ? "<path d='M-6 0v-19h-3v-17q0-6 6-6h6q6 0 6 6v17h-3V0h-4v-16h-4V0z'/><circle cy='-48' r='6'/><path d='M-8-51q0-8 8-8t8 8h4v3h-12z'/>" . ($gun ? "<path d='M11-14l-1-44' stroke='{$fill}' stroke-width='3'/>" : '')
        : "<path d='M-9-3l2-32q1-7 7-7t7 7l2 32h-6v3h-3v-3h-1v3h-3v-3z'/><circle cy='-48' r='6'/><path d='M-13-51h26l-6-3-1-7h-12l-1 7z'/>";
    return "<g class='rl-{$who}' transform='translate({$x} {$y})" . ($size !== 1.0 ? " scale({$size})" : '') . "' fill='{$fill}' stroke='{$edge}' stroke-width='" . ($edge === $fill ? 0 : 2.6) . "' paint-order='stroke' stroke-linejoin='round'>{$d}</g>";
}

/** One carriage. The five are different vehicles, so that nobody has to read the numbers. */
function rail_car_art(int $c, array $car, array $o, string $lamp): string
{
    $x = rail_car_x($c);
    $w = 210;
    $body = [1 => '#5A2420', '#2F4038', '#3B2B47', '#4A3B2A', '#33404C'][$c];
    $lit = $car['lit'] && !($car['men'] === 0 && ($o['alarm'] ?? 0));
    $in = $lit ? art_mix($lamp, '#3A2A12', 34) : '#19191E';
    $ink = $lit ? '#17130C' : '#77736A';
    $s = "<path d='M" . ($x - 14) . " 284h18' stroke='#4A463D' stroke-width='5'/><path d='M{$x} 196h{$w}v88h-{$w}z' fill='{$body}'/>";
    $s .= match ($c) {                                  // roofs
        3 => "<path d='M" . ($x - 4) . " 196q0-14 18-14h" . ($w - 28) . "q18 0 18 14z' fill='#26262B'/><path d='M" . ($x + 34) . " 182v-9h142v9z' fill='#34343A'/>",
        4 => "<path d='M" . ($x - 4) . ' 196v-9h' . ($w + 8) . "v9z' fill='#26262B'/>",
        5 => "<path d='M" . ($x - 4) . ' 196q0-12 16-12h' . ($w - 24) . "q16 0 16 12z' fill='#26262B'/><path d='M" . ($x + 34) . " 184v-24h12v24z' fill='#17171A'/><path d='M" . ($x + 120) . " 184v-20h52v20z' fill='#33404C'/><path d='M" . ($x + 128) . " 169h36v10h-36z' fill='{$lamp}'/>",
        default => "<path d='M" . ($x - 4) . ' 196q0-14 18-14h' . ($w - 28) . "q18 0 18 14z' fill='#26262B'/>",
    };
    if ($o['open'] ?? false) {                          // the side taken off
        $s .= "<path d='M" . ($x + 8) . " 204h194v68H" . ($x + 8) . "z' fill='{$in}'/>";
        $furn = match ($c) {
            1 => 'M' . ($x + 12) . ' 206h60v3h-60zm0 16h60v3h-60zm0 16h60v3h-60zM' . ($x + 26) . ' 206h3v66h-3zm18 0h3v66h-3zm18 0h3v66h-3z',
            2 => 'M' . ($x + 14) . ' 250h22v22h-4v-14h-18zm40 0h22v22h-4v-14h-18zm84 0h22v22h-4v-14h-18z',
            3 => 'M' . ($x + 16) . ' 252h30v4h-13v16h-4v-16h-13zm54 0h30v4h-13v16h-4v-16h-13zm74 0h30v4h-13v16h-4v-16h-13z',
            4 => 'M' . ($x + 12) . ' 246h30v26h-30zm8-20h24v18h-24zm26 26h20v20h-20z',
            default => 'M' . ($x + 14) . ' 240h22v32h-22zm8-36h6v36h-6zM' . ($x + 52) . ' 256h34v5h-34zm4 5h4v11h-4zm24 0h4v11h-4z',
        };
        $s .= "<path d='{$furn}' fill='" . ($lit ? '#6B4A1A' : '#2B2B31') . "'/>";
        // the compartment at the back of each: shut, or open with what was in it
        $cx = $x + 148;
        $s .= $car['open'] ? "<path d='M{$cx} 210h50v62h-50z' fill='#0B0B0D'/><path d='M{$cx} 210l-16 8v58l16-4z' fill='#4A463D'/>" : "<path d='M{$cx} 210h50v62h-50z' fill='#4A3720'/><path d='M" . ($cx + 4) . " 214h42v54h-42z' fill='none' stroke='#2B2012' stroke-width='3'/><circle cx='" . ($cx + 10) . "' cy='242' r='3.500' fill='#E3B53A'/>";
        if (($o['real'] ?? null) === $c) {
            $s .= "<path d='M" . ($cx + 14) . " 246h26v22h-26z' fill='#E3B53A'/><path d='M" . ($cx + 14) . " 256h26M" . ($cx + 27) . " 246v22' stroke='#5A4210' stroke-width='2.500'/>";
        }
    } else {
        $wins = match ($c) {
            1 => [[24, 34], [152, 34]],
            2 => [[14, 24], [46, 24], [78, 24], [110, 24], [142, 24], [174, 24]],
            3 => [[14, 38], [62, 38], [110, 38], [158, 38]],
            4 => [],
            default => [[18, 26], [160, 30]],
        };
        foreach ($wins as [$wx, $ww]) {
            $s .= "<path d='M" . ($x + $wx) . " 208h{$ww}v32h-{$ww}z' fill='{$in}'/>";
        }
        $s .= match ($c) {
            1 => "<path d='M" . ($x + 74) . " 204h62v74h-62z' fill='#431A17'/><path d='M" . ($x + 82) . " 216h46v7h-46z' fill='#0B0B0D'/>",
            2 => rail_heads($x, [26, 58, 122, 154, 186], $ink),
            3 => "<path d='M" . ($x + 33) . ' 240v-12h-6l4-9h10l4 9h-6v12zm96 0v-12h-6l4-9h10l4 9h-6v12z' . "' fill='{$ink}'/>" . rail_heads($x, [72, 90, 168], $ink),
            4 => "<path d='M" . ($x + 26) . ' 198v84M' . ($x + 52) . ' 198v84M' . ($x + 158) . ' 198v84M' . ($x + 184) . " 198v84' stroke='#33281B' stroke-width='3'/><path d='M" . ($x + 72) . " 202h66v78h-66z' fill='#33281B'/><path d='M" . ($x + 74) . ' 204l62 74m0-74l-62 74' . "' stroke='#4A3B2A' stroke-width='5'/>",
            default => rail_heads($x, [176], $ink) . "<path d='M" . ($x + 62) . " 204h34v74h-34z' fill='#232D36'/>",
        };
    }
    if (($o['strong'] ?? 0) === $c) {                   // plates and rivets: anybody can see it from the platform
        $s .= "<path d='M" . ($x + 2) . ' 198h206v84H' . ($x + 2) . "z' fill='none' stroke='#8C9299' stroke-width='6'/><path d='M" . ($x + 8) . ' 198h194M' . ($x + 8) . " 282h194' stroke='#2B2F33' stroke-width='3' stroke-dasharray='3 13'/>"
            . ($o['open'] ?? false ? '' : "<path d='M" . ($x + 8) . ' 214h194M' . ($x + 8) . ' 234h194' . "' stroke='#8C9299' stroke-width='3'/>");
    }
    $s .= "<path d='M{$x} 284h{$w}v6h-{$w}z' fill='#17171A'/>" . rail_wheels([$x + 28, $x + 58, $x + 152, $x + 182], 12, 306);
    if ($c === 5) {
        $s .= "<circle cx='" . ($x + 206) . "' cy='214' r='7' fill='#EF6A62'/>";
    }
    // who is in there, as far as whoever is looking knows
    $here = ($o['at'] ?? 0) === $c;
    $men = (int)($car['men'] ?? 0);
    for ($i = 0; $i < $men; $i++) {
        $s .= rail_man_art($x + ($here ? 104 : 84) + $i * 21, 272, 'g', $ink, $ink, 1.0);
    }
    if ($here) {
        for ($i = 0; $i < min(5, (int)($o['hands'] ?? 3)); $i++) {
            $s .= rail_man_art($x + 20 + $i * 18, 272, 'r', '#0B0B0D', '#F2CF6B', 1.0);
        }
    }
    return $s;
}

/** Heads at the windows. */
function rail_heads(int $x, array $at, string $ink): string
{
    $d = '';
    foreach ($at as $a) {
        $d .= 'M' . ($x + $a - 9) . ' 240q0-9 6-10a5 5 0 1 1 6 0q6 1 6 10z';
    }
    return "<path d='{$d}' fill='{$ink}'/>";
}

/** "Mail van", as on a plate. */
function rail_plate(int $car): string
{
    return ucfirst((string)preg_replace('/^the /', '', MCC_RAIL_CARS[$car]));
}

/** The country, with the line through it and where the train is. $t: rail_times(); $part: how much of the way. */
function rail_map_art(array $t, float $part, bool $stopped): string
{
    $cities = [];
    foreach (rail_cities() as $id => $name) {
        $cities[$id] = travel_place($id) + ['name' => $name, 'place' => travel_place($id)];
    }
    $line = $here = '';
    $ids = array_keys($cities);
    $dot = $cities[$t['from']] ?? [0, 0];
    for ($i = 0; $i + 1 < count($ids); $i++) {
        [$a, $b] = [$cities[$ids[$i]], $cities[$ids[$i + 1]]];
        $on = in_array($t['from'], [$ids[$i], $ids[$i + 1]], true) && in_array($t['to'], [$ids[$i], $ids[$i + 1]], true);
        $d = "M{$a[0]} {$a[1]}L{$b[0]} {$b[1]}";
        $on ? $here .= $d : $line .= $d;
    }
    if (isset($cities[$t['from']], $cities[$t['to']])) {
        $a = $cities[$t['from']];
        $b = $cities[$t['to']];
        $dot = [round($a[0] + ($b[0] - $a[0]) * $part, 1), round($a[1] + ($b[1] - $a[1]) * $part, 1)];
    }
    $s = "<svg class='rl-map' viewBox='0 0 1000 620' role='img' aria-label='" . e('The line: ' . rail_name($t) . ', ' . round($part * 100) . ' percent of the way') . "'>" . travel_ground($cities, null)
        . "<path d='{$line}' class='rl-track'/><path d='{$here}' class='rl-track on'/>";
    foreach ($cities as $id => $c) {
        $end = $id === $t['from'] || $id === $t['to'];
        $west = $c[0] > 760;
        $s .= "<circle cx='{$c[0]}' cy='{$c[1]}' r='" . ($end ? 10 : 7) . "' class='" . ($end ? 'c-end' : 'c-dot') . "'/><text x='" . ($c[0] + ($west ? -16 : 16)) . "' y='" . ($c[1] + 8) . "'" . ($west ? " text-anchor='end'" : '') . ($end ? " class='on'" : '') . '>' . e($c['name']) . '</text>';
    }
    return $s . "<g transform='translate({$dot[0]} {$dot[1]})' class='rl-here" . ($stopped ? ' held' : '') . "'><circle r='19'/><path d='M-10 6v-9h6v-6h5v6h9v9z'/></g></svg>";
}
