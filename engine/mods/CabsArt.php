<?php
declare(strict_types=1);

/**
 * LMCodes: the drawings for the cabs. cab_inside() is the view from the back seat, or from the wheel: a street going away to
 * a point, seen through the glass, with whoever else is in the cab in the mirror. cab_outside() is the rank, and the kerb
 * where a ride ends.
 *
 * How the street moves: everything along it is drawn once, four buildings deep, and used three times, each a fixed number of times
 * smaller than the last, about the point where the lines meet. Growing the lot by that same number brings it back to exactly
 * where it began, so css/page/taxi.css can run it round for ever.
 */
const MCC_CAB_VIEW = [960, 430];
const MCC_CAB_POINT = [480, 196];               // where the street ends
const MCC_CAB_STEP = 1.42;                      // how much further off each building is than the last
const MCC_CAB_GROWS = 4.0658;                   // the step, four times over: the same number is in the keyframes

/** Something standing along the street, as a path: corners given as [side, how far out, how high, how far off]. */
function cab_quad(int $side, array $corners): string
{
    [$cx, $cy] = MCC_CAB_POINT;
    $d = '';
    foreach ($corners as $i => [$out, $up, $z]) {
        $d .= ($i === 0 ? 'M' : 'L') . round($cx + $side * $out / $z, 1) . ' ' . round($cy + $up / $z, 1);
    }
    return $d . 'z';
}

/** Four buildings, a lamp and a stretch of road on both sides, in the colours of an hour, for a district. */
function cab_street(string $district, array $sky, int $seed, bool $day): string
{
    [, , , $far, , $lamp, $lit] = $sky;
    $r = art_random($seed * 71 + crc32($district) % 9973);
    [$low, $high, $walls, $signs] = [                                       // how high, in units of the drawing at arm's length; the walls; what is lit up on them
        'docks' => [170, 330, ['#2B3036', '#33302E', '#262C33'], []], 'downtown' => [640, 1150, ['#2A2D36', '#323239', '#25272E'], ['#D9B45A']], 'strip' => [330, 620, ['#2B2333', '#33262F', '#231F2B'], ['#E0533D', '#F2C14E', '#4FA3A0', '#D9709A']],
        'yard' => [200, 340, ['#35302D', '#2C2B2E', '#3A332E'], []], 'market' => [280, 430, ['#382C2C', '#2F2A31', '#3B322B'], ['#B7842F', '#8C3B34', '#3F6B5A']], 'back' => [420, 640, ['#30282B', '#2A2529', '#382E2C'], []],
        'old' => [260, 520, ['#3A322E', '#40372F', '#332D30'], ['#B7842F']], 'square' => [430, 640, ['#3B3B40', '#44433F', '#33343A'], []], 'fields' => [90, 210, ['#26332B', '#2D3A2E', '#223027'], []]][$district] ?? [420, 640, ['#30282B', '#2A2529', '#382E2C'], []];
    $o = $win = '';
    $green = $district === 'fields';
    for ($i = 3; $i >= 0; $i--) {
        foreach ([-1, 1] as $side) {
            $z = .74 * MCC_CAB_STEP ** $i;
            $z2 = $z * (MCC_CAB_STEP - .035);
            $h = $r($low, $high);
            $wall = $walls[$r(0, 2)];
            $wall = $day ? art_mix($wall, '#B9B7AE', 28) : $wall;
            $x = 560;
            $o .= "<path d='" . cab_quad($side, [[$x, -$h, $z], [$x, -$h, $z2], [$x, 178, $z2], [$x, 178, $z]]) . "' fill='{$wall}'/><path d='" . cab_quad($side, [[$x, -$h, $z], [$x + 90, -$h - ($district === 'old' ? 60 : 0), $z2], [$x, -$h, $z2]]) . "' fill='{$far}'/>"
                . "<path d='" . cab_quad($side, [[$x, -$h, $z2], [$x + 70, -$h, $z2], [$x + 70, 178, $z2], [$x, 178, $z2]]) . "' fill='#0005'/>";
            if ($green) {                                                    // hedges, and a tree now and then
                $o .= "<path d='" . cab_quad($side, [[430, 40, $z], [430, 40, $z2], [430, 178, $z2], [430, 178, $z]]) . "' fill='#1C2A21'/>";
                [$tx, $ty, $tr] = [480 + $side * 520 / $z, 196 - 170 / $z, 120 / $z];
                $o .= "<path d='M" . round($tx - 7 / $z, 1) . ' ' . round($ty, 1) . 'h' . round(14 / $z, 1) . 'v' . round(300 / $z, 1) . 'h-' . round(14 / $z, 1) . "z' fill='#1A1512'/><circle cx='" . round($tx, 1) . "' cy='" . round($ty, 1) . "' r='" . round($tr, 1) . "' fill='" . ($day ? '#4C6B4E' : '#20332A') . "'/>";
                continue;
            }
            $cols = 4;
            for ($c = 0; $c < $cols; $c++) {
                $a = $z * MCC_CAB_STEP ** (($c + .22) / $cols);
                $b = $z * MCC_CAB_STEP ** (($c + .7) / $cols);
                for ($y = -$h + 46; $y < -30; $y += 96) {
                    if ($r(1, 100) <= max(10, $lit)) {
                        $win .= cab_quad($side, [[$x, $y, $a], [$x, $y, $b], [$x, $y + 50, $b], [$x, $y + 50, $a]]);
                    }
                }
            }
            $o .= "<path d='" . cab_quad($side, [[$x, 10, $z * 1.05], [$x, 10, $z2 * .97], [$x, 178, $z2 * .97], [$x, 178, $z * 1.05]]) . "' fill='#0000004D'/>";       // the shop fronts
            if ($signs) {
                $c = $signs[$r(0, count($signs) - 1)];
                [$a, $b] = [$z * 1.08, $z * 1.28];
                $o .= $district === 'strip'
                    ? "<path d='" . cab_quad($side, [[$x, -150, $a], [$x - 110, -150, $a], [$x - 110, 0, $a], [$x, 0, $a]]) . "' fill='#120F16' stroke='{$c}' stroke-width='" . round(9 / $z, 1) . "'/><path d='" . cab_quad($side, [[$x - 24, -112, $a], [$x - 88, -112, $a], [$x - 88, -38, $a], [$x - 24, -38, $a]]) . "' fill='{$c}'/>"
                    : "<path d='" . cab_quad($side, [[$x, 0, $a], [$x, 0, $b * 1.06], [$x - 96, 48, $b * 1.06], [$x - 96, 48, $a]]) . "' fill='{$c}'/>";
                $win .= cab_quad($side, [[$x, 62, $a], [$x, 62, $b], [$x, 150, $b], [$x, 150, $a]]);
            } elseif ($district === 'square' && ($i + ($side > 0 ? 1 : 0)) % 2) {       // columns, on every other one
                foreach ([.12, .44, .76] as $part) {
                    $a = $z * MCC_CAB_STEP ** $part;
                    $o .= "<path d='" . cab_quad($side, [[$x - 34, -190, $a], [$x, -190, $a], [$x, 178, $a], [$x - 34, 178, $a]]) . "' fill='" . ($day ? '#85837B' : '#504E47') . "'/>";
                }
            } elseif ($district === 'docks' && $r(0, 1)) {                  // a crane over the roofs
                $o .= "<path d='" . cab_quad($side, [[$x + 60, -$h - 330, $z2], [$x + 84, -$h - 330, $z2], [$x + 84, -$h, $z2], [$x + 60, -$h, $z2]]) . cab_quad($side, [[$x + 110, -$h - 320, $z2], [$x - 190, -$h - 400, $z2], [$x - 190, -$h - 382, $z2], [$x + 110, -$h - 292, $z2]]) . "' fill='{$far}'/>";
            }
        }
    }
    $o .= "<path d='{$win}' fill='{$lamp}' opacity='.88'/>";
    for ($i = 3; $i >= 0; $i -= 1) {
        $z = .82 * MCC_CAB_STEP ** $i;
        foreach ($i % 2 ? [-1, 1] : [] as $side) {
            $o .= "<path d='" . cab_quad($side, [[418, -250, $z], [430, -250, $z], [432, 186, $z], [416, 186, $z]]) . cab_quad($side, [[424, -262, $z], [340, -262, $z], [340, -248, $z], [424, -248, $z]]) . "' fill='#131216'/>"
                . ($day ? '' : "<path d='" . cab_quad($side, [[368, -246, $z], [318, -246, $z], [210, 186, $z], [470, 186, $z]]) . "' fill='#FFE08A' opacity='.07'/>") . "<path d='" . cab_quad($side, [[368, -250, $z], [318, -250, $z], [330, -222, $z], [356, -222, $z]]) . "' fill='" . ($day ? '#8E8B80' : '#FFE9A8') . "'/>";
        }
        $o .= "<path d='" . cab_quad(1, [[-8, 186, $z], [8, 186, $z], [8, 186, $z * 1.2], [-8, 186, $z * 1.2]]) . "' fill='" . ($day ? '#A8A498' : '#77725F') . "'/>";
    }
    return $o;
}

/** What is hung from the mirror. It starts at 0,0 and goes down. */
function cab_charm(string $what): string
{
    $string = "<path d='M0 0v22' stroke='#8A857B' stroke-width='1.500'/>";
    return $string . match ($what) {
        'fish' => "<path d='M0 22q11 12 0 30q-11-18 0-30zM0 50l8 11H-8z' fill='#8FB0B4'/><circle cx='2.500' cy='30' r='1.600' fill='#111'/>",
        'flag' => "<path d='M-11 22h22v18h-22z' fill='#E9E3D2'/><path d='M-11 22h5.500v4.500H-11zM0 22h5.500v4.500H0zM-5.500 26.500H0V31h-5.500zM5.500 26.500H11V31H5.500zM-11 31h5.500v4.500H-11zM0 31h5.500v4.500H0zM-5.500 35.500H0V40h-5.500zM5.500 35.500H11V40H5.500z' fill='#17151A'/>",
        'dice' => "<path d='M-14 24l13-4 4 13-13 4zM2 34l12-7 7 12-12 7z' fill='#E9E3D2'/><circle cx='-7' cy='26' r='1.700' fill='#A3302F'/><circle cx='-3' cy='31' r='1.700' fill='#A3302F'/><circle cx='11' cy='36' r='1.700' fill='#A3302F'/>",
        'key' => "<circle cy='29' r='7' fill='none' stroke='#C9A24A' stroke-width='4'/><path d='M-2 35h4v24h-4zM2 48h7v4H2zM2 54h5v4H2z' fill='#C9A24A'/>",
        'shoe' => "<path d='M-9 24h9l2 9q12 1 12 10H-9z' fill='#B58A5A'/><path d='M-10 43h25v3h-25z' fill='#5A4026'/><path d='M0 30l6 2M0 34l7 1' stroke='#E9E3D2' stroke-width='1.500'/>",
        'bird' => "<path d='M-12 32q2-10 12-10 6 0 8 6l7 2-7 3q-2 9-12 9l-9 6 3-9z' fill='#D9B45A'/><circle cx='3' cy='28' r='1.600' fill='#111'/>",
        'bell' => "<path d='M-10 42q3-2 3-10 0-9 7-10 7 1 7 10 0 8 3 10z' fill='#C9A24A'/><circle cy='45' r='3' fill='#8C6A22'/>",
        default => "<path d='M0 20q16 14 0 34Q-16 34 0 20z' fill='#6F8A4E'/><path d='M0 24v34' stroke='#3E5230' stroke-width='1.500'/>",
    };
}

/** A driver from behind, on the back seat's side of them: the top of a coat, a neck, a head. $back is [hat, its colour, the coat's, the hair's]. Shoulders at 0, the head above. */
function cab_back(array $back, string $skin): string
{
    [$hat, $hc, $coat, $hair] = $back;
    $skin = MCC_PERSON_SKIN[$skin] ?? '#C99C6B';
    $dark = art_mix($skin, '#120E12', 48);
    $hd = art_mix($hc, '#000000', 38);
    $body = "<path d='M-128 130q-6-92 58-112L-28 0h56l42 18q64 20 58 112z' fill='{$coat}'/><path d='M28 0l42 18q64 20 58 112H64Q82 40 20 4z' fill='#0004'/><path d='M-30-6Q0 14 30-6l8 14Q0 34-38 8z' fill='" . art_mix($coat, '#FFE9C4', 14) . "'/>";
    $head = "<path d='M-24-44h48V2Q0 16-24 2z' fill='{$dark}'/><path d='M-47-84q-10-3-9 9 2 14 11 14zM47-84q10-3 9 9-2 14-11 14z' fill='{$dark}'/><path d='M-46-92q0-50 46-50t46 50q0 58-46 60-46-2-46-60z' fill='{$skin}'/><path d='M8-142q38 4 38 50 0 58-46 60 30-20 26-60-2-34-18-50z' fill='#0003'/>";
    $cut = "<path d='M-49-88q-2-58 49-58t49 58q-2 12-7 20-8 16-42 17-34-1-42-17-5-8-7-20z' fill='{$hair}'/>";
    $o = match ($hat) {
        'cap' => $cut . "<path d='M-54-96q-4-52 54-54 58 2 54 54Q0-80-54-96z' fill='{$hc}'/><path d='M-54-96Q0-80 54-96v9Q0-72-54-87z' fill='{$hd}'/><path d='M0-150v60M-26-146q-12 26-8 54M26-146q12 26 8 54' stroke='{$hd}' stroke-width='2' fill='none'/>",
        'trilby' => $cut . "<path d='M-46-100q-6-62 26-64 20 12 40 0 32 2 26 64z' fill='{$hc}'/><path d='M-47-112Q0-98 47-112v14Q0-84-47-98z' fill='{$hd}'/><path d='M-76-96Q0-68 76-96q-4 14-26 20-50 12-100 0-22-6-26-20z' fill='{$hc}'/>",
        'bowler' => $cut . "<path d='M-48-98q-4-66 48-66t48 66z' fill='{$hc}'/><path d='M-49-108Q0-94 49-108v11Q0-82-49-97z' fill='{$hd}'/><path d='M-68-100q8 14 68 14t68-14q2 20-30 24-38 6-76 0-32-4-30-24z' fill='{$hc}'/>",
        'scarf' => "<path d='M-55-86q-2-64 55-64t55 64q2 30-14 52 24 18 24 40-34 22-65 22t-65-22q0-22 24-40-16-22-14-52z' fill='{$hc}'/><path d='M-40-32Q0-8 40-32M-56-6Q0 22 56-6M-30-140q26 30 20 104' stroke='{$hd}' stroke-width='4' fill='none'/>",
        'bun' => $cut . "<circle cy='-104' r='25' fill='{$hair}'/><path d='M-18-112q18-14 36 0M-20-100q20 12 40 0' stroke='" . art_mix($hair, '#000000', 40) . "' stroke-width='3' fill='none'/><path d='M-34-98l68-10' stroke='#C9A24A' stroke-width='3'/>",
        default => $cut . "<path d='M-34-132q30-14 62 4M-42-104q40-22 84 0' stroke='" . art_mix($hair, '#8A857B', 22) . "' stroke-width='2.500' fill='none'/>",
    };
    return $body . $head . $o;
}

/** The mirror, with whoever is in it. */
function cab_mirror(?array $look, string $phase): string
{
    $glass = ['dawn' => '#4A3B48', 'day' => '#5C676B', 'dusk' => '#33262F'][$phase] ?? '#171C26';
    $in = '';
    if ($look !== null) {
        $p = person_clean($look);
        $in = "<svg x='352' y='22' width='256' height='104' viewBox='90 142 300 122' preserveAspectRatio='xMidYMid slice'>" . person_bust($p, 'm' . substr(md5(json_encode($p)), 0, 5), true) . '</svg>';
    }
    return "<path d='M472 0h16v26h-16z' fill='#0C0B0D'/><path d='M352 14h256q16 0 14 16l-6 80q-2 16-18 16H362q-16 0-18-16l-6-80q-2-16 14-16z' fill='#0C0B0D'/><clipPath id='cab-glass'><path d='M356 22h248q10 0 9 10l-6 74q-1 12-13 12H366q-12 0-13-12l-6-74q-1-10 9-10z'/></clipPath>"
        . "<g clip-path='url(#cab-glass)'><path d='M340 14h280v120H340z' fill='{$glass}'/><path d='M370 52h220v46H370z' fill='#FFE9A8' opacity='.1'/>{$in}<path d='M340 14h72l-46 120h-60z' fill='#fff' opacity='.07'/></g>";
}

/**
 * Inside a cab. $opt: 'district' outside, 'city', 'mirror' => the look of whoever is in it, 'driver' => their row from cab_drivers() or null when the player is driving,
 * 'skin' of the driver, 'fare' on the clock, 'going' => moving, 'waiting' => the look of somebody at the kerb, 'time' for the clock on the dash.
 */
function cab_inside(string $says, array $opt): string
{
    $opt += ['mirror' => null, 'driver' => null, 'skin' => 'olive', 'going' => true, 'waiting' => null, 'time' => date('H:i'), 'phase' => art_hour(), 'fare' => ''];
    $weather = weather_at($opt['city'])['key'];
    $sky = art_sky($opt['phase'], $weather);
    $day = in_array($opt['phase'], ['day', 'dawn'], true);
    $as = weather_at($opt['city'])['as'];
    [$W, $H] = MCC_CAB_VIEW;
    [$cx, $cy] = MCC_CAB_POINT;
    $seed = $opt['city'] * 13 + 5;
    $r = art_random($seed);
    $o = "<path d='M0 0h{$W}v{$H}H0z' fill='{$sky[1]}'/><path d='M0 0h{$W}v80H0z' fill='{$sky[0]}'/><path d='M0 140h{$W}v70H0z' fill='{$sky[2]}' opacity='.6'/><circle cx='" . $r(400, 560) . "' cy='118' r='" . ($opt['phase'] === 'day' ? 15 : 11) . "' fill='{$sky[7]}' opacity='" . round((MCC_ART_WEATHER[$weather][4] ?? 100) * 0.009, 2) . "'/>";
    $end = '';
    for ($x = 330; $x < 630; $x += $w) {
        $w = $r(11, 26);
        $end .= "M{$x} {$cy}v-" . $r(12, 58 - intdiv(abs($x - 480), 6)) . "h{$w}V{$cy}z";
    }
    $road = $day ? '#46474A' : '#1B1B20';
    $o .= "<path d='{$end}' fill='{$sky[3]}'/><path d='M0 {$cy}h{$W}v" . ($H - $cy) . "H0z' fill='" . ($opt['district'] === 'fields' ? ($day ? '#4F6B4C' : '#1C2A22') : ($day ? '#5E5F60' : '#26252A')) . "'/><path d='M{$cx} {$cy}L-700 {$H}h2360z' fill='{$road}'/><path d='M{$cx} {$cy}l-1180 234h26zM{$cx} {$cy}l1180 234h-26z' fill='" . ($day ? '#A19E94' : '#54525A') . "'/>";
    $o .= "<defs><g id='cab-row'>" . cab_street($opt['district'], $sky, $seed, $day) . '</g></defs>';
    $rows = '';
    foreach ([2, 1, 0] as $n) {
        $s = round(1 / MCC_CAB_GROWS ** $n, 4);
        $rows .= $n === 0 ? "<use href='#cab-row'/>" : "<use href='#cab-row' transform='translate(" . round($cx * (1 - $s), 1) . ' ' . round($cy * (1 - $s), 1) . ") scale({$s})'/>";
    }
    $o .= "<g class='" . ($opt['going'] ? 'cab-goes' : '') . "'>{$rows}</g>";
    if ($as === 'fog') {
        $o .= "<path d='M0 60h{$W}v240H0z' fill='" . art_mix($sky[1], '#C8C8C0', 38) . "' opacity='.42'/>";
    }
    if ($opt['waiting'] !== null) {                                          // somebody at the kerb, with a hand to their hat
        $o .= preg_replace("/^<svg xmlns='[^']+'/", "<svg x='222' y='74' width='134' height='214'", figure_svg($opt['waiting'], 'brim', 'alley', true));
    }
    $o .= street_weather($weather, $W);
    // the cab: all of it one dark shape, with three holes in it
    $skin = ['dawn' => ['#1B1617', '#2E2526', '#5A4038'], 'day' => ['#221C19', '#3A302A', '#6B4F3C'], 'dusk' => ['#171214', '#2A1F20', '#59382F']][$opt['phase']] ?? ['#0F0D0F', '#1D181A', '#3F2A27'];
    $o .= "<path fill-rule='evenodd' d='M0 0h{$W}v{$H}H0zM214 66Q480 46 746 66L806 274Q480 252 154 274zM-10 86L172 70 114 280-10 302zM970 86L788 70l58 210 124 22z' fill='{$skin[0]}'/>"
        . "<path d='M0 0h{$W}v40Q480 22 0 40z' fill='{$skin[1]}'/><path d='M214 66Q480 46 746 66M172 70L114 280M788 70l58 210' stroke='{$skin[2]}' stroke-width='3' fill='none'/><path d='M100 292Q480 254 860 292v40H100z' fill='{$skin[1]}'/><path d='M100 292Q480 254 860 292' stroke='{$skin[2]}' stroke-width='3' fill='none'/>";
    if ($as === 'rain' || $as === 'storm' || $as === 'snow') {
        $o .= "<g class='" . ($opt['going'] ? 'cab-wipe' : '') . "'><path d='M470 270L330 120' stroke='#0A090B' stroke-width='5'/></g><g class='" . ($opt['going'] ? 'cab-wipe' : '') . "' style='transform-origin:700px 274px'><path d='M700 274L560 124' stroke='#0A090B' stroke-width='5'/></g>";
    }
    // the clock that counts the money
    $mx = $opt['driver'] !== null ? 396 : 640;
    $meter = "<g transform='translate({$mx} 262)'><path d='M-58 4q0-10 10-10h96q10 0 10 10v52h-116z' fill='#8C6A2A'/><path d='M-58 4q0-10 10-10h96q10 0 10 10v3h-116z' fill='#D1A94E'/><path d='M-48 14h96v32h-96z' fill='#100E10'/><text y='39' text-anchor='middle' class='cab-sum'>" . e($opt['fare']) . "</text><path d='M58 8V-24h5V8z' fill='#5A4026'/><path d='M61-26h23v15H61z' fill='#A3302F'/></g>";
    if ($opt['driver'] !== null) {
        $o .= $meter;
        foreach ([[116, 424], [508, 844]] as [$a, $b]) {                     // the front seats
            $m = ($a + $b) / 2;
            $o .= $a > 400 ? "<g transform='translate(646 322)'><path d='M-150 10q0-74 150-74t150 74' stroke='#0A090B' stroke-width='11' fill='none'/>" . "<g class='cab-back'>" . cab_back($opt['driver']['back'], $opt['skin']) . '</g></g>' : '';
            $o .= "<path d='M{$a} {$H}V380q0-26 30-28h" . ($b - $a - 60) . "q30 2 30 28v" . ($H - 380) . "z' fill='#4A1F22'/><path d='M{$a} 380q0-26 30-28h" . ($b - $a - 60) . "q30 2 30 28v8q0-24-30-24H" . ($a + 30) . 'q-30 0-30 24z\' fill=\'#6F2F31\'/>';
            for ($x = $a + 46; $x < $b - 20; $x += 46) {
                $o .= "<path d='M{$x} 368v62' stroke='#331316' stroke-width='3'/>";
            }
        }
        $o .= "<g transform='translate(302 372)'><path d='M-52-6h104v54H-52z' fill='#E4DCC8'/><path d='M-52-6h104v13H-52z' fill='#A3302F'/><text y='36' text-anchor='middle' class='cab-plate'>No. {$opt['driver']['plate']}</text></g>";
    } else {                                                                 // your own hands on it
        $o .= $meter . "<g transform='translate(392 262)'><path d='M-40 2h80v44h-80z' fill='#100E10'/><path d='M-44-4h88v7h-88z' fill='{$skin[2]}'/><text y='32' text-anchor='middle' class='cab-time'>" . e($opt['time']) . '</text></g>'
            . "<g class='cab-wheel'><circle cx='470' cy='486' r='176' fill='none' stroke='#0A090B' stroke-width='24'/><path d='M294 470h352v18H294zM461 320h18v170h-18z' fill='#0A090B'/><circle cx='470' cy='486' r='58' fill='#17141A'/><circle cx='470' cy='486' r='176' fill='none' stroke='#3A3238' stroke-width='3'/>"
            . "<path d='M300 430q-18-52 22-72 30-10 40 18l-8 34q-10 30-30 40z' fill='#5A4026'/><path d='M640 430q18-52-22-72-30-10-40 18l8 34q10 30 30 40z' fill='#4A3420'/><path d='M318 372l24 26M306 390l26 20M622 372l-24 26M634 390l-26 20' stroke='#33220F' stroke-width='3'/></g>";
    }
    $o .= cab_mirror($opt['mirror'], $opt['phase']);
    if ($opt['driver'] !== null) {
        $o .= "<g transform='translate(480 124)'><g class='cab-charm'>" . cab_charm($opt['driver']['charm']) . '</g></g>';
    }
    return "<svg class='cab-in' viewBox='0 0 {$W} {$H}' preserveAspectRatio='xMidYMid slice' role='img' aria-label='" . e($says) . "'>{$o}</svg>";
}

/** A cab from the side, about 230 long, its wheels on 0. $hat: what can be seen of the driver, or '' for nobody. */
function cab_side(int $plate, string $hat = '', bool $lit = true): string
{
    return "<ellipse cy='2' rx='122' ry='6' fill='#0006'/><path d='M-112-14v-26q2-14 20-16l30-4 22-32q4-6 12-6h62q9 0 13 7l18 32 34 5q14 3 14 18v22z' fill='#23242A'/><path d='M-112-36h226v6h-226z' fill='#D9A93F'/><path d='M-46-62l19-26h24v26zM5-88h28q5 0 8 5l13 21H5z' fill='" . ($lit ? '#C9A965' : '#7E8E92') . "'/>"
        . ($hat === '' ? '' : "<path d='M12-62q0-18 13-18t13 18z' fill='#131216'/><path d='M10-76h30v4H10zM16-84h18v9H16z' fill='{$hat}'/>")
        . "<path d='M-22-106h34l4 9h-42z' fill='" . ($lit ? '#F6E3A0' : '#77736A') . "'/><path d='M-1-62v44M-50-60v42M58-58v40' stroke='#0C0B0D' stroke-width='2'/><path d='M-116-20h12v8h-12zM104-20h12v8h-12z' fill='#8A857B'/><circle cx='-68' cy='-12' r='17' fill='#0C0C0E'/><circle cx='-68' cy='-12' r='7' fill='#B9B4A6'/><circle cx='70' cy='-12' r='17' fill='#0C0C0E'/><circle cx='70' cy='-12' r='7' fill='#B9B4A6'/>"
        . "<path d='M108-40h9v9h-9z' fill='#FFE9A8'/><path d='M-116-40h6v8h-6z' fill='#C9402F'/><text x='-26' y='-40' text-anchor='middle' class='cab-no'>{$plate}</text>";
}

/** The street outside, from the other pavement. $cabs is a list of [plate, colour of a hat]; $you: standing on the pavement; $goes: the cab is leaving. */
function cab_outside(string $says, int $city, string $district, array $cabs, bool $you, bool $goes = false): string
{
    $weather = weather_at($city)['key'];
    $phase = art_hour();
    $sky = art_sky($phase, $weather);
    $day = $phase === 'day';
    $r = art_random($city * 29 + 7);
    $o = "<path d='M0 0h960v360H0z' fill='{$sky[1]}'/><path d='M0 130h960v140H0z' fill='{$sky[2]}' opacity='.55'/><circle cx='" . $r(300, 660) . "' cy='52' r='" . ($day ? 24 : 17) . "' fill='{$sky[7]}' opacity='" . round((MCC_ART_WEATHER[$weather][4] ?? 100) * 0.009, 2) . "'/>";
    $far = '';
    for ($x = 0; $x < 960; $x += $w) {
        $w = $r(44, 90);
        $h = $r(120, 196);
        $far .= "M{$x} " . (262 - $h) . "h{$w}v{$h}h-{$w}z";
    }
    $o .= "<path d='{$far}' fill='{$sky[3]}'/>" . street_buildings(['old' => 'back', 'square' => 'downtown', 'fields' => 'yard'][$district] ?? $district, $sky, $city * 7 + strlen($district));
    foreach ([330, 742] as $x) {
        $o .= ($day ? '' : "<path d='M" . ($x - 14) . " 108L" . ($x - 74) . " 262h148L" . ($x + 14) . " 108z' fill='#FFE08A' opacity='.1'/>") . "<g transform='translate({$x} 262)'>" . street_figure('lamp') . '</g>';
    }
    $o .= "<path d='M0 262h960v18H0z' fill='#4A474C'/><path d='M0 280h960v80H0z' fill='" . ($day ? '#3B3B40' : '#1D1C21') . "'/><path d='M0 350h960' stroke='" . ($day ? '#8A857B' : '#5A5750') . "' stroke-width='4' stroke-dasharray='46 34'/>";
    if (!$goes) {                                                            // the post that says it is a rank
        $o .= "<path d='M598 262v-116h5v116z' fill='#131216'/><path d='M572 128h58v26h-58z' fill='#D9A93F'/><text x='601' y='147' text-anchor='middle' class='cab-rank'>CABS</text>";
    }
    if ($you) {
        $o .= "<g transform='translate(" . ($goes ? '404 274' : '545 272') . ") scale(1.12)'>" . street_person('#C39A56') . '</g>';
    }
    $n = count($cabs);
    foreach ($cabs as $i => [$plate, $hat]) {
        $o .= "<g transform='translate(" . ($n === 1 ? 560 : 480 + ($i - intdiv($n, 2)) * 262) . " 326) scale(1.06)'><g class='" . ($goes ? 'cab-leaves' : '') . "'>" . cab_side($plate, $hat, !$day) . '</g></g>';
    }
    $o .= "<g transform='translate(0 40)'>" . street_weather($weather, 960) . '</g>';
    return "<svg class='cab-out' viewBox='0 0 960 360' preserveAspectRatio='xMidYMax slice' role='img' aria-label='" . e($says) . "'>{$o}</svg>";
}

/** A little map of the nine districts, with the two ways drawn on it. $s is a shift that is choosing its way, or null. */
function cab_map(int $city, string $from, string $to, array $ways, string $dug): string
{
    $grid = cab_grid($city);
    $names = cab_districts();
    $at = fn (string $d): array => [62 + $grid[$d][0] * 118, 34 + $grid[$d][1] * 58];
    $o = '';
    foreach ($ways as $key => $w) {
        $path = 'M' . implode(' ', $at($from));
        foreach ([...$w['by'], $to] as $d) {
            $path .= 'L' . implode(' ', $at($d));
        }
        $o .= "<path d='{$path}' class='way-{$key}'/>";
    }
    foreach ($grid as $d => $_) {
        [$x, $y] = $at($d);
        $on = $d === $from || $d === $to;
        $o .= "<path d='M" . ($x - 52) . ' ' . ($y - 20) . "h104v40h-104z' class='" . ($on ? 'on' : ($d === $dug ? 'dug' : 'lot')) . "'/><text x='{$x}' y='" . ($y + 5) . "' text-anchor='middle'" . ($on ? " class='on'" : '') . '>' . str_replace(['The ', 'Courthouse '], ['', ''], $names[$d]) . '</text>';
    }
    return "<svg class='cab-map' viewBox='0 0 360 184' role='img' aria-label='A map of the city: " . e($names[$from] . ' to ' . $names[$to]) . "'>{$o}</svg>";
}

// ---- small pieces of the page

/** What a favour, or a police car, came to. */
function cab_came(array $did): string
{
    $o = '';
    $sum = $did['gains']['money'] ?? 0;
    $o .= $sum > 0 ? " <b class='up'>" . money_formatter($sum) . ' for you.</b>' : ($sum < 0 ? " <b class='down'>" . money_formatter(-$sum) . ' gone.</b>' : '');
    $o .= ($did['gains']['hp'] ?? 0) < 0 ? " <b class='down'>" . -$did['gains']['hp'] . ' health.</b>' : '';
    $o .= isset($did['cool']) ? " <b class='up'>{$did['cool']} off your heat.</b>" : '';
    return $o . (isset($did['heat']) ? " <b class='down'>{$did['heat']} on your heat.</b>" : '') . (!empty($did['ended']) ? " <b class='up'>That is the end of the story. Half fare with them, for good.</b>" : '');
}

/** What every driver in the city knows: when each part of it is slow. */
function cab_notes(): string
{
    $o = "<details class='cab-book'><summary>What the drivers know: when each district is slow</summary><ul class='cab-hours'>";
    foreach (cab_districts() as $d => $name) {
        $when = [];
        foreach (MCC_CABSHIFT_BUSY[$d] as [$from, $to]) {
            $when[] = $from === 0 ? 'midnight to ' . sprintf('%02d:00', $to) : sprintf('%02d:00', $from) . ' to ' . ($to === 24 ? 'midnight' : sprintf('%02d:00', $to));
        }
        $o .= "<li><b>{$name}</b> " . cab_and($when) . '</li>';
    }
    return $o . '</ul><p>A district takes ' . MCC_CABSHIFT_BLOCK . ' minutes to cross, and ' . (MCC_CABSHIFT_BLOCK + MCC_CABSHIFT_JAM) . ' when it is slow or dug up. Only the ones you go through count, not the one that you start from or the one that you stop in.</p></details>';
}

/** The slip at the end of a shift. */
function cab_slip(array $s): string
{
    $o = '';
    $ran = 0;
    foreach ($s['log'] as $l) {
        if (isset($l['fare'])) {
            $p = cabshift_who($l['who']);
            $name = isset($p['soul']) ? $p['soul']['name'] : strtok(preg_replace('/^(A|An) /', '', $p['text']), ',.');
            $o .= '<li><span>' . e(ucfirst((string)$name)) . '</span><b>' . ($l['fare'] === 0 ? (empty($l['ran']) ? 'on the house' : 'ran for it') : money_formatter($l['fare'] + $l['tip'])) . '</b></li>';
        }
    }
    return "<section class='cab-slip' role='status'><h4 tabindex='-1' data-now>End of shift</h4>" . ($o === '' ? '<p>Nobody at all.</p>' : "<ol>{$o}</ol>") . '<p><span>In your pocket</span><b>' . money_formatter($s['take']) . '</b></p><small>' . ($s['bested'] ? 'The best you have done. ' : '')
        . ($s['ways'] > 0 ? "The quick way {$s['rights']} " . ($s['rights'] === 1 ? 'time' : 'times') . " out of {$s['ways']}." : '') . '</small></section>';
}
