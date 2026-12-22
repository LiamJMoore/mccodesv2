<?php
declare(strict_types=1);

/**
 * LMCodes: drawings for the Port. Flat shapes, a few colours, the harbour at whatever hour it is. Nothing here is stored
 * or asked of the database.
 */
const MCC_PORT_NIGHT = [                   // sky, far town, near quay, water, water line, lamp
    'dawn' => ['#4A4152', '#332D3C', '#1C1A22', '#3A4A5C', '#6E7C8A', '#FFD98A'],
    'day' => ['#6C7A7D', '#4C5759', '#2A2F31', '#46616E', '#7D97A1', '#D9D2B4'],
    'dusk' => ['#54333A', '#33232B', '#191319', '#2B3A4C', '#80603F', '#FFC658'],
    'night' => ['#10151F', '#1A202B', '#0B0D12', '#0F2233', '#2C4860', '#F2C14E'],
];

/** A flag, 30 by 20. */
function port_flag(string $flag, int $w = 30): string
{
    $d = [
        'sablonne' => "<path d='M0 0h30v20H0z' fill='#D9CFB4'/><path d='M0 0h10v20H0z' fill='#26406B'/><circle cx='20' cy='10' r='4' fill='#B8413B'/>",
        'merrow' => "<path d='M0 0h30v20H0z' fill='#2F6A5B'/><path d='M0 12q5-5 10 0t10 0 10 0v3q-5 5-10 0t-10 0-10 0z' fill='#E6DEC6'/>",
        'tarsk' => "<path d='M0 0h30v20H0z' fill='#8E2F2B'/><path d='M0 0l13 10L0 20z' fill='#17171A'/>",
        'free' => "<path d='M0 0h30v20H0z' fill='#E6DEC6'/><path d='M0 0h15v10H0zM15 10h15v10H15z' fill='#33302C'/>",
        'dorn' => "<path d='M0 0h30v20H0z' fill='#3A3A44'/><path d='M0 8h30v4H0zM9 0h4v20H9z' fill='#D9A03B'/>",
        'kestria' => "<path d='M0 0h30v20H0z' fill='#26406B'/><path d='M15 3l2 5h5l-4 3 1.500 5-4.500-3-4.500 3 1.500-5-4-3h5z' fill='#E6DEC6'/>",
    ][$flag];
    return "<svg class='flag' viewBox='0 0 30 20' width='{$w}' height='" . (int)round($w * 2 / 3) . "' role='img' aria-label='Flag of " . MCC_PORT_FLAGS[$flag] . "'>{$d}</svg>";
}

/** Where a kind of ship keeps her bridge, and so where the four containers on deck stand: [x of the house, its width, its height, [x, x, x, x]]. */
function port_ship_plan(string $kind): array
{
    return [
        'tramp' => [272, 96, 70, [78, 170, 384, 476]], 'reefer' => [262, 112, 78, [72, 166, 390, 484]], 'freighter' => [66, 92, 92, [186, 282, 378, 474]],
        'coaster' => [70, 78, 58, [176, 272, 368, 464]], 'collier' => [64, 84, 64, [178, 276, 374, 472]],
    ][$kind];
}

/**
 * A ship from the side, 640 by 230 with the water at 196. $boxes: [slot => ['state', 'loads']] to draw what she carries, with
 * the two below deck seen through the plates; with none she is drawn small and plain.
 */
function port_ship_shape(int $ship, array $boxes = [], string $lamp = '#F2C14E', bool $links = false): string
{
    [$name, , $kind, $hull] = MCC_PORT_SHIPS[$ship];
    [$hx, $hw, $hh, $spots] = port_ship_plan($kind);
    $dark = motors_shade($hull, -30);
    $white = $kind === 'reefer' ? '#BDB7A6' : '#8F8B80';
    $top = 112 - $hh;
    $fx = $hx + intdiv($hw, 2) - 14;
    $up = min(40, $top - 3);                               // a tall house leaves less sky for the funnel
    $s = "<path d='M{$fx} {$top}v-{$up}h28v{$up}z' fill='{$dark}'/><path d='M{$fx} " . ($top - $up + 5) . "h28v" . ($up > 20 ? 9 : 6) . "h-28z' fill='#D9CFB4'/>";
    if ($kind !== 'coaster') {
        $m = $spots[1] + 88;
        $s .= "<path d='M{$m} 112V28M{$m} 36L" . ($m - 60) . " 84M{$m} 36L" . ($m + 52) . " 80' stroke='#77736A' stroke-width='4' fill='none'/>";
    }
    $s .= "<path d='M{$hx} 112V" . ($top + 26) . 'h8V' . $top . 'h' . ($hw - 16) . 'v26h8V112z' . "' fill='{$white}'/><path d='M" . ($hx + 14) . ' ' . ($top + 8) . 'h' . ($hw - 28) . "v11h-" . ($hw - 28) . "z' fill='#1B2026'/><path d='";
    for ($x = $hx + 12; $x < $hx + $hw - 12; $x += 17) {
        $s .= "M{$x} " . ($top + 36) . 'h8v8h-8z';
    }
    $s .= "' fill='{$lamp}'/><path d='M14 104q300 20 612-14l-34 106H52z' fill='{$hull}'/><path d='M46 180h552l-5 16H52z' fill='#6B2A24'/><path d='M14 104q300 20 612-14l-2 7q-310 34-608 14z' fill='{$dark}'/>";
    $s .= "<text x='600' y='128' text-anchor='end' font-family='Big Shoulders,sans-serif' font-weight='900' font-size='17' fill='" . ($kind === 'reefer' ? '#33302C' : '#E6DEC6') . "'>" . e($name) . '</text>';
    $colours = ['#8A5A2B', '#3F6472', '#6B3B3B', '#5C6B3E', '#7A6A3A', '#4B4A63'];
    for ($slot = 1; $slot <= MCC_PORT_SLOTS; $slot++) {
        $b = $boxes[$slot] ?? null;
        if ($b === null) {
            if (!$boxes && $slot <= 4) {
                $s .= "<path d='M" . $spots[$slot - 1] . " 72h80v40h-80z' fill='" . $colours[($slot + $ship) % 6] . "'/>";
            }
            continue;
        }
        $hold = $slot > 4;
        $x = $hold ? 150 + ($slot - 5) * 108 : $spots[$slot - 1];
        $y = $hold ? 134 : 68;
        $c = $colours[($slot + $ship) % 6];
        $d = '';
        if ($b['state'] === 'lost') {
            $d = "<path d='M{$x} {$y}h84v44h-84z' fill='none' stroke='#A39E92' stroke-width='2' stroke-dasharray='5 5'/>";
        } else {
            $empty = (int)$b['loads'] === 0;
            $d = "<path d='M{$x} {$y}h84v44h-84z' fill='{$c}'/><path d='M" . ($x + 10) . " {$y}v44M" . ($x + 20) . " {$y}v44M" . ($x + 64) . " {$y}v44M" . ($x + 74) . " {$y}v44' stroke='" . motors_shade($c, -26) . "' stroke-width='3'/>";
            if ($b['state'] === 'seized') {
                $d .= "<path d='M" . ($x + 2) . ' ' . ($y + 2) . "l80 40m0-40l-80 40' stroke='#D9CFB4' stroke-width='5'/>";
            } elseif ($empty) {
                $d .= "<path d='M" . ($x + 26) . ' ' . ($y + 5) . "h32v34h-32z' fill='#08080A'/>";
            }
        }
        $d .= "<path d='M" . ($x + 28) . ' ' . ($y + 9) . "h28v26h-28z' fill='#111114'/><text x='" . ($x + 42) . "' y='" . ($y + 30) . "' text-anchor='middle' font-family='Big Shoulders,sans-serif' font-weight='900' font-size='23' fill='" . ($b['state'] === 'aboard' && (int)$b['loads'] > 0 ? '#F2CF6B' : '#8C877B') . "'>{$slot}</text>";
        if ($hold) {
            $d = "<path d='M" . ($x - 6) . ' ' . ($y - 6) . "h96v54h-96z' fill='#0D0D10' opacity='.72'/>" . $d;
        }
        $s .= $links ? "<a href='#box{$slot}' aria-label='Container {$slot}'>{$d}</a>" : $d;
    }
    return $s;
}

/** One ship alongside, large. */
function port_ship_svg(int $ship, array $boxes, ?int $now = null): string
{
    [$sky, $far, $quay, $water, $line, $lamp] = MCC_PORT_NIGHT[art_phase($now)];
    return "<svg class='ship' viewBox='0 0 640 236' role='group' aria-label='The " . e(MCC_PORT_SHIPS[$ship][0]) . "'><path d='M0 0h640v236H0z' fill='{$sky}'/><path d='M0 150V96h40V70h54v34h60V84h36v30h80V92h50v-20h26v40h70V88h64v26h46V74h40v30h74V150z' fill='{$far}'/><path d='M0 150h640v86H0z' fill='{$water}'/>"
        . port_ship_shape($ship, $boxes, $lamp, true) . "<path d='M0 196q20-6 40 0t40 0 40 0 40 0 40 0 40 0 40 0 40 0 40 0 40 0 40 0 40 0 40 0 40 0 40 0 40 0v40H0z' fill='{$water}'/><path d='M30 212h70M180 220h50M330 211h80M520 222h60' stroke='{$line}' stroke-width='3'/></svg>";
}

/** The moon as it is, 0 to 1 round its month, at a place in a larger drawing. */
function port_moon_shape(float $age, int $x, int $y, int $r, string $sky): string
{
    $p = $age / 29.530588;
    $lit = abs(cos(2 * M_PI * $p)) * $r;
    $grow = $p < 0.5;
    $more = $p > 0.25 && $p < 0.75;
    $edge = $grow ? 1 : 0;
    [$top, $bottom] = ["{$x} " . ($y - $r), "{$x} " . ($y + $r)];
    return "<circle cx='{$x}' cy='{$y}' r='{$r}' fill='" . motors_shade($sky, 14) . "'/><path d='M{$top}A{$r} {$r} 0 0 {$edge} {$bottom}A" . round($lit, 1) . " {$r} 0 0 " . ($more ? $edge : 1 - $edge) . " {$top}Z' fill='#E9E3CF'/>";
}

/** The whole harbour, 1200 by 300: the hour, the weather, the moon, and the ships that are really there. */
function port_harbour_svg(int $city, array $ships, ?array $boat = null): string
{
    $phase = art_phase();
    [$sky, $far, $quay, $water, $line, $lamp] = MCC_PORT_NIGHT[$phase];
    $sea = port_sea($city)['key'];
    $r = art_random($city * 31 + 7);
    $s = "<svg class='harbour' viewBox='0 0 1200 300' preserveAspectRatio='xMidYMax slice' aria-hidden='true'><path d='M0 0h1200v300H0z' fill='{$sky}'/>";
    if ($phase !== 'day' && in_array($sea, ['calm', 'fair'], true)) {
        $s .= port_moon_shape(port_moon()['age'], 760, 62, 26, $sky);
    }
    $s .= "<path d='M0 196";
    for ($x = 0; $x < 900; $x += $w) {
        $w = $r(26, 64);
        $s .= 'V' . $r(108, 168) . 'h' . $w;
    }
    $s .= "V196z' fill='{$far}'/><path d='";
    for ($i = 0; $i < 46; $i++) {
        $s .= 'M' . $r(8, 880) . ' ' . $r(160, 188) . 'h4v5h-4z';
    }
    $s .= "' fill='{$lamp}'/>";
    // the mole, and the light on the end of it
    $s .= "<path d='M900 200l20-10h240l40 12v14H900z' fill='{$quay}'/><path d='M1096 190l8-84h24l8 84z' fill='#BDB7A6'/><path d='M1100 154h32l2 18h-36z' fill='#8E2F2B'/><path d='M1102 92h28v14h-28z' fill='{$lamp}'/><path d='M1098 92l18-14 18 14z' fill='{$quay}'/>";
    if ($phase !== 'day') {
        $s .= "<path class='beam' d='M1102 96L700 58v60z' fill='{$lamp}' opacity='.10'/>";
    }
    $s .= "<path d='M0 200h1200v100H0z' fill='{$water}'/>";
    // cranes on the quay
    foreach ([70, 430, 800] as $x) {
        $s .= "<path d='M{$x} 212V74M" . ($x + 34) . ' 212V74M' . ($x - 62) . ' 82H' . ($x + 118) . "M{$x} 82l17-34 17 34M" . ($x + 17) . ' 48L' . ($x + 112) . ' 82M' . ($x - 48) . " 82v44' stroke='{$quay}' stroke-width='6' fill='none'/>";
    }
    $at = [410, 30, 760, 225, 610];
    foreach (array_reverse(array_slice($ships, 0, 5), true) as $i => $c) {        // the fourth and fifth lie behind the others
        $s .= "<g transform='translate({$at[$i]} " . ($i > 2 ? 118 : 124) . ') scale(' . ($i > 2 ? '.42' : '.54') . ")'>" . port_ship_shape((int)$c['ship'], [], $lamp) . '</g>';
    }
    $s .= "<path d='M0 232q15-5 30 0" . str_repeat('t30 0', 39) . "v70H0z' fill='{$water}'/><path d='M60 252h90M300 268h60M470 248h70M690 272h110M930 250h60M1080 270h70' stroke='{$line}' stroke-width='3'/>";
    if ($boat !== null) {
        $s .= "<g transform='translate(905 214) scale(.62)'>" . port_boat_shape($boat['type'], $boat['paint'], '') . '</g>';
    }
    if ($sea === 'fog' || $sea === 'haze') {
        $s .= "<path class='mist' d='M0 120q150-24 300 0t300 0 300 0 300 0v70q-150 20-300 0t-300 0-300 0-300 0z' fill='#B9BDBD' opacity='" . ($sea === 'fog' ? '.5' : '.2') . "'/><path d='M0 196q200-16 400 0t400 0 400 0v50H0z' fill='#B9BDBD' opacity='" . ($sea === 'fog' ? '.55' : '.16') . "'/>";
    }
    if ($sea === 'rain' || $sea === 'storm') {
        $d = '';
        for ($i = 0; $i < 130; $i++) {
            $d .= 'M' . $r(0, 1220) . ' ' . $r(0, 270) . 'l-' . ($sea === 'storm' ? '14 18' : '6 22');
        }
        $s .= "<path d='{$d}' stroke='#C9D3D8' stroke-width='1.500' opacity='.42'/>";
    }
    if ($sea === 'storm') {
        $s .= "<path d='M0 262q40-34 80 0t80 0 80 0 80 0 80 0 80 0 80 0 80 0 80 0 80 0 80 0 80 0 80 0 80 0 80 0v40H0z' fill='" . motors_shade($water, -14) . "'/>";
    }
    return $s . '</svg>';
}

/** A boat, 220 by 120 with the water at 92. */
function port_boat_shape(string $type, string $paint, string $name): string
{
    $p = MCC_PORT_PAINTS[$paint][1] ?? '#26262B';
    $dark = motors_shade($p, -24);
    $trim = $paint === 'cream' ? '#7E3A2C' : '#D9CFB4';
    $s = match ($type) {
        'row' => "<path d='M52 74q58 12 122-4l-14 26H74z' fill='{$p}'/><path d='M52 74q58 12 122-4l-2 6q-62 14-117 4z' fill='{$trim}'/><path d='M96 80L60 104M132 80l34 26' stroke='#9A7B47' stroke-width='5' stroke-linecap='round'/><path d='M90 74h44v5H90z' fill='#6B4C31'/>",
        'launch' => "<path d='M86 70V44h50l12 26z' fill='#BDB7A6'/><path d='M94 50h18v13H94zM118 50h15l6 13h-21z' fill='#1B2026'/><path d='M34 68q70 10 158-6l-22 34H48z' fill='{$p}'/><path d='M34 68q70 10 158-6l-4 7q-86 14-152 6z' fill='{$trim}'/>",
        'smack' => "<path d='M118 66V6M118 10l-46 50M118 14l50 48' stroke='#8C7450' stroke-width='4' fill='none'/><path d='M112 16v42H72z' fill='#A65A3A'/><path d='M56 66V44h34v22z' fill='#BDB7A6'/><path d='M62 49h9v10h-9zM76 49h9v10h-9z' fill='#F2C14E'/><path d='M22 58q86 22 184-4l-26 42H46z' fill='{$p}'/><path d='M22 58q86 22 184-4l-4 8q-96 24-176 5z' fill='{$trim}'/>",
        'cutter' => "<path d='M70 60l10-24h52l16 24z' fill='#BDB7A6'/><path d='M86 41h14v12H82zM106 41h23l7 12h-30z' fill='#1B2026'/><path d='M104 36V14M104 18h16' stroke='#8D969B' stroke-width='3'/><path d='M12 58l196-4q-20 24-40 42H30z' fill='{$p}'/><path d='M12 58l196-4-6 8-188 4z' fill='{$trim}'/>",
        default => "<path d='M94 40V8h24v32z' fill='#B8413B'/><path d='M94 14h24v8H94z' fill='#17171A'/><path d='M60 64V38h70v26z' fill='#BDB7A6'/><path d='M68 44h12v11H68zM88 44h12v11H88zM108 44h12v11h-12z' fill='#F2C14E'/><path d='M14 50q20 14 110 14 60-2 82-24l-14 56H30z' fill='{$p}'/><path d='M14 50q20 14 110 14 60-2 82-24l-3 10q-28 20-80 22-86 0-107-14z' fill='{$dark}'/><path d='M200 60a7 7 0 11-1 14M186 70a7 7 0 11-1 14' stroke='#17171A' stroke-width='6' fill='none'/>",
    };
    return $s . ($name === '' ? '' : "<text x='" . ($type === 'tug' ? 100 : 108) . "' y='" . ($type === 'row' ? 92 : 89) . "' text-anchor='middle' font-family='Big Shoulders,sans-serif' font-weight='700' font-size='" . (strlen($name) > 14 ? 9 : 13) . "' fill='{$trim}'>" . e($name) . '</text>');
}

function port_boat_svg(string $type, string $paint = 'black', string $name = '', int $hull = 100): string
{
    $low = $hull < 60 ? intdiv(60 - $hull, 6) : 0;             // she sits lower with holes in her
    return "<svg class='boat' viewBox='0 0 220 120' role='img' aria-label='" . MCC_PORT_BOATS[$type][0] . ($name === '' ? '' : ', ' . e($name)) . "'><path d='M0 0h220v120H0z' fill='#141B24'/><g transform='translate(0 {$low})'>" . port_boat_shape($type, $paint, $name) . "</g><path d='M0 94q14-6 28 0t28 0 28 0 28 0 28 0 28 0 28 0 28 0v26H0z' fill='#1D3A50'/><path d='M20 106h40M100 110h50M170 104h30' stroke='#3D6482' stroke-width='3'/></svg>";
}

/** What is on the door of a container: the first of its two signs, drawn. $sign '' for one nobody has looked at. */
function port_box_svg(int $slot, int $ship, string $sign, string $state, int $loads): string
{
    $c = ['#8A5A2B', '#3F6472', '#6B3B3B', '#5C6B3E', '#7A6A3A', '#4B4A63'][($slot + $ship) % 6];
    $d = motors_shade($c, -26);
    $l = motors_shade($c, 22);
    $s = "<svg class='door' viewBox='0 0 96 84' aria-hidden='true'><path d='M0 74h96v10H0z' fill='#0E0E11'/>";
    if ($state === 'lost') {
        return $s . "<path d='M6 10h84v64H6z' fill='none' stroke='#5B5850' stroke-width='3' stroke-dasharray='6 6'/><path d='M20 60q9-8 18 0t18 0 18 0' stroke='#3D6482' stroke-width='4' fill='none'/></svg>";
    }
    $tilt = $sign === 'list' ? " transform='rotate(-4 48 74)'" : ($sign === 'high' ? " transform='translate(0 -7)'" : '');
    $s .= "<g{$tilt}><path d='M6 10h84v64H6z' fill='{$c}'/><path d='M6 10h84v6H6zM6 68h84v6H6z' fill='{$d}'/><path d='M48 16v52M18 16v52M78 16v52' stroke='{$d}' stroke-width='3'/><path d='M36 16v52M60 16v52' stroke='{$l}' stroke-width='3'/>";
    $s .= $loads === 0 && $state !== 'seized' ? "<path d='M48 16h27v52H48z' fill='#08080A'/><path d='M75 16l14 7v52l-14-7z' fill='{$d}'/>" : match ($sign) {
        'tidy' => "<path d='M22 24h11v15H22zM63 24h11v15H63z' fill='#E6DEC6'/><path d='M24 29h7M24 33h7M65 29h7M65 33h7' stroke='#33302C' stroke-width='1.500'/>",
        'dust' => "<path d='M8 52q20-9 40-2t40-4v22H8z' fill='#B9B09A' opacity='.42'/><circle cx='48' cy='44' r='5' fill='#8D8778'/>",
        'lock' => "<path d='M43 40v-6a5 5 0 0110 0v6' stroke='#D7DBDE' stroke-width='3.500' fill='none'/><path d='M39 40h18v14H39z' fill='#E3B53A'/><circle cx='48' cy='46' r='2' fill='#17171A'/>",
        'stencil' => "<path d='M20 26h22M20 33h16M58 27h16' stroke='#E6DEC6' stroke-width='4' opacity='.85'/><path d='M23 29h24M22 36h13M55 30h18' stroke='#17171A' stroke-width='4' opacity='.8'/>",
        'list' => "<path d='M40 42h16v6H40z' fill='#8D969B'/>",
        'high' => "<path d='M14 10Q48-6 82 10' stroke='#8D969B' stroke-width='2.500' fill='none'/><path d='M40 42h16v6H40z' fill='#8D969B'/>",
        default => "<path d='M40 42h16v6H40z' fill='#8D969B'/>",
    };
    if ($state === 'seized') {
        $s .= "<path d='M4 30l88 22v10L4 40z' fill='#D9CFB4'/><path d='M12 37l68 17' stroke='#8E2F2B' stroke-width='4' stroke-dasharray='8 5'/>";
    }
    return $s . '</g></svg>';
}

/** The picture over a job: where the player is, at what stage, and how the light is. 640 by 200. */
function port_job_svg(string $kind, string $set, string $by, int $noise): string
{
    [$sky, $far, $quay, $water, $line, $lamp] = MCC_PORT_NIGHT['night'];
    $man = fn (int $x, int $y, float $size = 1.0, string $c = '#060709'): string => "<g transform='translate({$x} {$y}) scale({$size})'><path d='M-13 0l4-34q1-10 9-10t9 10l4 34z' fill='{$c}'/><circle cx='0' cy='-52' r='7' fill='{$c}'/><path d='M-12-54h24l-5-3v-6H-7v6z' fill='{$c}'/></g>";
    $sea = "<path d='M0 130h640v70H0z' fill='{$water}'/><path d='M40 148h80M200 160h60M360 145h90M520 165h70M120 182h90M420 184h60' stroke='{$line}' stroke-width='3'/>";
    $boat = fn (int $x, int $y, float $z): string => "<g transform='translate({$x} {$y}) scale({$z})'>" . port_boat_shape('launch', 'black', '') . '</g>';
    $wall = "<path d='M0 0h640v200H0z' fill='{$sky}'/>";
    $s = match (true) {
        $set === 'in' && $by === 'fence' => $wall . "<path d='M300 170V60h150v-24h40v24h150v110z' fill='{$far}'/><path d='M0 170h640v30H0z' fill='{$quay}'/><path d='M0 60h640M0 76h640M0 92h640' stroke='#4A5261' stroke-width='2'/><path d='M40 56v116M160 56v116M280 56v116M400 56v116M520 56v116' stroke='#4A5261' stroke-width='6'/><path d='M0 172l40-80M40 172L0 92M60 172l60-80M100 172l-40-80' stroke='#313845' stroke-width='2'/><path d='M560 40v132' stroke='{$quay}' stroke-width='7'/><circle cx='560' cy='38' r='9' fill='{$lamp}'/><path d='M560 38l-90 134h180z' fill='{$lamp}' opacity='.10'/>" . $man(218, 172),
        $set === 'in' && $by === 'gate' => $wall . "<path d='M0 170V40h200v130zM440 170V40h200v130z' fill='{$far}'/><path d='M200 30h240v24H200z' fill='{$quay}'/><path d='M0 170h640v30H0z' fill='{$quay}'/><path d='M452 92h70v78h-70z' fill='#2A303B'/><path d='M464 104h46v30h-46z' fill='{$lamp}'/><circle cx='487' cy='118' r='8' fill='{$quay}'/><path d='M472 134q15-18 30 0z' fill='{$quay}'/><path d='M200 128l240-8v8l-240 8z' fill='#D9CFB4'/><path d='M240 127l24-1v8l-24 1zM300 125l24-1v8l-24 1zM360 123l24-1v8l-24 1z' fill='#8E2F2B'/>" . $man(168, 172),
        $set === 'in' => $wall . "<path d='M260 0h380v128q-190 24-350-2z' fill='#26333F'/><path d='M282 100h358v28q-190 24-350-2z' fill='#6B2A24'/>{$sea}<path d='M330 0q-10 70 4 140' stroke='#9A8B62' stroke-width='4' fill='none'/>" . $boat(150, 74, 0.8),
        $set === 'watch' => $wall . "<path d='M0 150V70h120V40h90v110zM470 150V50h170v100z' fill='{$far}'/><path d='M0 150h640v50H0z' fill='{$quay}'/><path d='M330 150h40l-6 24h-28z' fill='#3B3A3C'/><path d='M334 150q4-16 10-8 6-20 12 0 6-6 10 8z' fill='#E08A3A'/><circle cx='350' cy='140' r='70' fill='#E08A3A' opacity='.12'/>" . $man(410, 176, 1.1, '#1D2129') . "<path d='M420 134l60-20v44z' fill='{$lamp}' opacity='.5'/>" . $man(96, 178),
        $set === 'lock' => "<path d='M0 0h640v200H0z' fill='#4B4A3A'/><path d='M40 0v200M90 0v200M140 0v200M190 0v200M240 0v200M400 0v200M450 0v200M500 0v200M550 0v200M600 0v200' stroke='#3A392C' stroke-width='12'/><path d='M320 0v200' stroke='#1B1A14' stroke-width='6'/><path d='M290 0v200M350 0v200' stroke='#77735C' stroke-width='9'/><path d='M262 92h116v20H262z' fill='#8D969B'/><path d='M306 112v-22a14 14 0 0128 0v22' stroke='#D7DBDE' stroke-width='8' fill='none'/><path d='M294 108h52v44h-52z' fill='#E3B53A'/><circle cx='320' cy='126' r='5' fill='#17171A'/><path d='M318 128h4v13h-4z' fill='#17171A'/>",
        $set === '*' && $kind === 'lift' => "<path d='M0 0h640v200H0z' fill='#0C0C0E'/><path d='M60 200V24h520v176' stroke='#4B4A3A' stroke-width='16' fill='#15140F'/><path d='M100 200v-54h70v54zM174 200v-54h70v54zM128 146V96h70v50zM420 200v-60h80v60zM440 140V84h70v56zM330 200v-40h80v40z' fill='#6B4C31'/><path d='M100 172h70M174 172h70M128 120h70M420 168h80M440 112h70M330 180h80' stroke='#4A3422' stroke-width='4'/><path d='M300 200l-60-150h150z' fill='{$lamp}' opacity='.14'/>" . $man(300, 200, 1.3),
        $set === '*' || $set === 'down' || $set === 'up' => "<path d='M0 0h640v200H0z' fill='" . ($set === 'up' ? '#1A4257' : '#0B2130') . "'/><path d='M0 0h640l-40 14H60z' fill='#2B5D77' opacity='" . ($set === '*' ? '.3' : '.8') . "'/><path d='M0 200v-24q80-20 160-6t180-8 160 10 140-10v38z' fill='#091620'/><g transform='rotate(-9 430 150)'><path d='M360 112h150v62H360z' fill='#5C6B3E'/><path d='M380 112v62M400 112v62M470 112v62M490 112v62' stroke='#45512E' stroke-width='6'/><path d='M416 118h38v50h-38z' fill='" . ($set === '*' ? '#04090D' : '#6C7D49') . "'/></g><path d='M220 0v" . ($set === 'up' ? 60 : 110) . "' stroke='#9A8B62' stroke-width='3'/><g transform='translate(220 " . ($set === 'up' ? 100 : ($set === 'down' ? 104 : 140)) . ")'><circle cx='0' cy='-26' r='13' fill='#B98A22'/><circle cx='4' cy='-26' r='6' fill='#0B2130'/><path d='M-13-12h26l4 34H6l-6-14-6 14h-11z' fill='#3B3630'/></g><path d='M236 56q8-10 0-18M246 40q6-8 0-14' stroke='#9FC3D2' stroke-width='3' fill='none'/>",
        $set === 'out' && $by === 'car' => $wall . "<path d='M0 150V60h90V30h80v120zM230 150V50h110v100zM400 150V20h90v130zM540 150V64h100v86z' fill='{$far}'/><path d='M0 150h640v50H0z' fill='{$quay}'/><g transform='translate(190 86)'>" . str_replace("<svg class='in'", "<svg width='232' height='92'", motors_car_svg(['model' => 'parcel', 'paint' => 'black', 'cond' => 60], 'in')) . "</g><path d='M420 156l220-26v60z' fill='{$lamp}' opacity='.3'/><path d='M30 188h80M180 188h80M330 188h80M480 188h80' stroke='#454A58' stroke-width='4'/>",
        $set === 'out' && $by === 'foot' => $wall . "<path d='M0 150V50h140v100zM170 150V80h120v70zM330 150V40h130v110zM500 150V70h140v80z' fill='{$far}'/><path d='M0 150h640v50H0z' fill='{$quay}'/><path d='M120 150V56M320 150V56M520 150V56' stroke='#2C323E' stroke-width='6'/><path d='M120 56l-60 110h120zM320 56l-60 110h120zM520 56l-60 110h120z' fill='{$lamp}' opacity='.12'/><circle cx='120' cy='54' r='7' fill='{$lamp}'/><circle cx='320' cy='54' r='7' fill='{$lamp}'/><circle cx='520' cy='54' r='7' fill='{$lamp}'/>" . $man(222, 182),
        $set === 'slip' => $wall . "<path d='M380 130V80h120V50h140v80z' fill='{$far}'/>{$sea}<path d='M0 200l210-66H0z' fill='{$quay}'/><path d='M560 82h34v46h-34z' fill='#2A303B'/><path d='M568 90h18v14h-18z' fill='{$lamp}'/>" . $boat(150, 62, 0.9),
        $set === 'patrol' => $wall . $sea . "<path d='M470 92L60 60v90z' fill='#E9E3CF' opacity='.32'/><g transform='translate(400 40) scale(1.1)'>" . port_boat_shape('cutter', 'grey', '') . '</g>' . $boat(40, 82, 0.62),
        $set === 'land' => $wall . "<path d='M300 130q80-90 190-84t150 20v64z' fill='{$far}'/>{$sea}<path d='M330 200q60-60 160-64t150-4v68z' fill='#2B2620'/>" . $man(470, 156, 0.7) . $man(510, 154, 0.7) . $man(560, 150, 0.7) . "<circle cx='484' cy='126' r='6' fill='{$lamp}'/>" . $boat(130, 78, 0.8),
        $by === 'shore' => $wall . "<path d='M330 130V40l50-40h260v130z' fill='#1B1F28'/><path d='M330 130l26-50 14 50zM420 130l18-34 24 34z' fill='#2C323E'/>{$sea}<path d='M330 132q14-12 28 0t28 0 28 0' stroke='#C9D3D8' stroke-width='4' fill='none'/><circle cx='560' cy='34' r='5' fill='{$lamp}'/>" . $boat(150, 72, 0.8),
        $by === 'traffic' => $wall . $sea . "<g transform='translate(270 14) scale(.62)'>" . port_ship_shape(7, [], $lamp) . "</g><path d='M80 130V96h14v34z' fill='#8E2F2B'/><circle cx='87' cy='90' r='6' fill='#EF6A62'/>" . $boat(70, 88, 0.7),
        default => $wall . "<path d='M80 30h2M190 54h2M300 24h3M420 60h2M520 20h2M600 48h3M250 80h2' stroke='#fff' stroke-width='3'/><path d='M0 130q80-40 160 0t160 0 160 0 160 0v70H0z' fill='{$water}'/><path d='M0 160q80-40 160 0t160 0 160 0 160 0v40H0z' fill='#0B1A28'/>" . $boat(230, 48, 0.8),
    };
    return "<svg class='job-art' viewBox='0 0 640 200' preserveAspectRatio='xMidYMid slice' aria-hidden='true'>{$s}" . ($noise >= 3 ? "<path d='M0 0h640v200H0z' fill='#8E2F2B' opacity='" . ($noise >= 4 ? '.24' : '.12') . "'/>" : '') . '</svg>';
}
