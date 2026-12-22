<?php
declare(strict_types=1);

/**
 * LMCodes: the pictures for the Corner. Everybody is drawn from the number they were made from, so a face is the same face at the
 * weigh-in, in the ring and twenty years later on the door. Flat shapes, no outlines, one shadow down the side away from the lamp.
 * Nothing here reads the database.
 */
const MCC_CORNER_SKIN = [['#F0C8A0', '#C99870'], ['#D9A679', '#AD7B50'], ['#B97F55', '#8D5B38'], ['#8E5B3A', '#683F26'], ['#64402A', '#45291A'], ['#E8B78F', '#BC8A62']];
const MCC_CORNER_HAIR = ['#17130F', '#2A1B12', '#5A3A20', '#A9793B', '#8C8880', '#7A2E1D'];
const MCC_CORNER_SILKS = ['#9C2F2C', '#2F5E9E', '#2E7A5A', '#C7772B', '#6B4B93', '#D9D2C0', '#3D4149', '#A3903A'];

/** The colours and features that make somebody look like themselves. */
function corner_looks_like(array $f): array
{
    $r = art_random((int)$f['seed'] % 99999989 + 5);
    $r(0, 9);
    $sex = $f['sex'] === 't' ? ($r(0, 1) ? 'm' : 'f') : $f['sex'];
    return ['sex' => $sex, 'skin' => MCC_CORNER_SKIN[$r(0, 5)], 'hair' => MCC_CORNER_HAIR[$r(0, 5)], 'cut' => $r(0, 5), 'silk' => $r(0, 7), 'jaw' => $r(0, 2), 'nose' => $r(0, 3), 'brow' => $r(0, 2), 'face' => $r(0, 5), 'back' => $r(0, 4)];
}

/** Two colours for the ring that cannot be taken for each other. */
function corner_silks(array $a, array $b): array
{
    $x = corner_looks_like($a)['silk'];
    $y = corner_looks_like($b)['silk'];
    return [MCC_CORNER_SILKS[$x], MCC_CORNER_SILKS[$x === $y || ($x === 5 && $y === 7) ? ($y + 3) % 8 : $y]];
}

/**
 * A face, 100 by 112. $mark: how marked it is, 0 to 3; $cut: 0 to 3. The marks are always in the drawing, and shown by the classes
 * m1 to m3 and c1 to c3, so js/page/corner.js can add to them as the round goes on.
 */
function corner_face(array $f, int $mark = 0, int $cut = 0, string $class = '', string $silk = ''): string
{
    $l = corner_looks_like($f);
    [$skin, $dark] = $l['skin'];
    $silk = $silk !== '' ? $silk : MCC_CORNER_SILKS[$l['silk']];
    $back = ['#23211D', '#1E2426', '#28201D', '#22242B', '#262420'][$l['back']];
    $woman = $l['sex'] === 'f';
    $w = $woman ? 0 : 2;
    $o = "<svg class='cn-face " . e($class) . ' m' . min(3, $mark) . ' c' . min(3, $cut) . "' viewBox='0 0 100 112' role='img' aria-label='" . e(corner_name($f)) . "'><rect width='100' height='112' fill='{$back}'/><path d='M62 0h38v112H78z' fill='#000' opacity='.22'/>";
    if ($woman && in_array($l['cut'], [0, 1], true)) {
        $o .= $l['cut'] === 0 ? "<path d='M27 40Q24 78 32 88h36q8-10 5-48z' fill='{$l['hair']}'/>" : "<path d='M66 34q18 4 15 24q-1 14 -9 20q1-14 -8-24z' fill='{$l['hair']}'/>";
    }
    // shoulders, robe or vest, neck
    $o .= "<path d='M" . (4 - $w) . " 112q2-26 30-31h32q28 5 30 31z' fill='{$skin}'/><path d='M62 81h4q28 5 30 31H74z' fill='{$dark}'/><path d='M39 66h22v18q-11 9-22 0z' fill='{$dark}'/>";
    $o .= $woman || $l['back'] < 2 ? "<path d='M20 112q2-20 12-29l7 1q2 14 11 14t11-14l7-1q10 9 12 29z' fill='{$silk}'/>" : "<path d='M4 112q3-22 24-29l22 29zM96 112q-3-22-24-29l-22 29z' fill='{$silk}'/><path d='M96 112q-3-22-24-29l-22 29z' fill='#000' opacity='.25'/>";
    // ears, head, the shadow side
    $jaw = [["M29 44q0-22 21-22t21 22q0 18-7 26q-7 7-14 7t-14-7q-7-8-7-26z"], ["M28 43q0-21 22-21t22 21v14q-2 12-10 17q-6 4-12 4t-12-4q-8-5-10-17z"], ["M30 44q0-22 20-22t20 22q0 14-6 25q-6 10-14 10t-14-10q-6-11-6-25z"]][$l['jaw']][0];
    $o .= "<path d='M29 46q-6-1-5 6t6 8zM71 46q6-1 5 6t-6 8z' fill='{$dark}'/><path d='{$jaw}' fill='{$skin}'/><path d='M54 22q17 2 17.500 22q0 18-7.500 26q-6 7-13 7q11-15 6-30q-3-13-3-25z' fill='{$dark}' opacity='.62'/>";
    // hair
    $o .= match (true) {
        $woman && $l['cut'] === 0 => "<path d='M27 48q-2-30 23-30t23 30q-6-14-15-17q-12 9-31 17z' fill='{$l['hair']}'/>",
        $woman && $l['cut'] === 1 => "<path d='M28 42q0-23 22-23t22 23q-8-13-22-13t-22 13z' fill='{$l['hair']}'/>",
        $woman => "<path d='M27 45q-1-27 23-27t23 26q-7-5-9-13q-14 10-29 4q-6 3-8 10z' fill='{$l['hair']}'/>",
        $l['cut'] === 0 => "<path d='M29 41q1-20 21-20t21 20q-3-8-7-10q-14-4-28 0q-4 2-7 10z' fill='{$l['hair']}' opacity='.75'/>",
        $l['cut'] === 1 => "<path d='M28 42q-2-24 22-24t22 23q-4-3-6-10q-10 3-24-2q-10 4-14 13z' fill='{$l['hair']}'/>",
        $l['cut'] === 2 => "<path d='M28 42q-1-18 8-22q14-8 28 0q8 4 8 22q-3-9-7-12q-15-5-30 0q-4 3-7 12z' fill='{$l['hair']}'/>",
        $l['cut'] === 3 => "<path d='M28 41q0-6 3-12q9-4 9-13q14-4 24 4q9 7 8 21q-4-11-14-13q-12 6-25 4q-3 3-5 9z' fill='{$l['hair']}'/>",
        $l['cut'] === 4 => "<path d='M40 26q0-11 10-11t10 11q-10-4-20 0z' fill='{$l['hair']}'/>",
        default => '',
    };
    // brows, eyes, nose, mouth
    $b = [43, 44, 42][$l['brow']];
    $o .= "<g class='eyes'><path d='M37 51q4-3 8 0q-4 2.500-8 0zM55 51q4-3 8 0q-4 2.500-8 0z' fill='#EDE6D6'/><circle cx='41.500' cy='50.800' r='1.900' fill='#14100D'/><circle cx='59.500' cy='50.800' r='1.900' fill='#14100D'/></g><path d='M35 " . ($b + 2) . "l11 " . ($l['brow'] - 1) . "M65 " . ($b + 2) . "l-11 " . ($l['brow'] - 1) . "' stroke='{$l['hair']}' stroke-width='" . ($woman ? 2.2 : 3.4) . "' stroke-linecap='round'/>";
    $o .= ["<path d='M50 47l4 13q-3 3-8 1' ", "<path d='M49 46l6 7l-2 8q-3 2-7 0' ", "<path d='M51 47l-3 6l5 7q-3 4-8 1' ", "<path d='M50 48l3 12q-4 2-7 0' "][$l['nose']] . "fill='none' stroke='{$dark}' stroke-width='2.4' stroke-linecap='round' stroke-linejoin='round'/>";
    $o .= "<path d='M42 " . (68 - $l['brow']) . "q8 " . (2 - $l['nose']) . " 16 0' stroke='#5A2A20' stroke-width='" . ($woman ? 3 : 2.2) . "' fill='none' stroke-linecap='round'/>";
    $o .= match (true) {
        !$woman && $l['face'] === 0 => "<path d='M39 65q11-6 22 0q-11 2-22 0z' fill='{$l['hair']}'/>",
        !$woman && $l['face'] === 1 => "<path d='M32 58q2 21 18 21t18-21q-4 7-8 6h-20q-4 1-8-6z' fill='{$l['hair']}' opacity='.8'/>",
        $l['face'] === 2 => "<path d='M61 40l4 12' stroke='#7A2A22' stroke-width='1.600' opacity='.8'/>",
        !$woman && $l['face'] === 3 => "<path d='M33 58q3 20 17 20t17-20q0 14-7 18q-10 6-20 0q-7-4-7-18z' fill='{$l['hair']}' opacity='.28'/>",
        default => '',
    };
    // what the night has done to it
    $o .= "<g class='mk mk1'><ellipse cx='64' cy='58' rx='7' ry='4' fill='#8E3B3B' opacity='.42'/></g><g class='mk mk2'><ellipse cx='41' cy='52' rx='8' ry='6' fill='#5E2F4A' opacity='.66'/><path d='M34 52q7 3 14 0' stroke='#2A1420' stroke-width='1.8' fill='none'/><path d='M55 67q5-3 6 2q-3 3-6-2z' fill='#7E2A2A'/></g><g class='mk mk3'><ellipse cx='60' cy='52' rx='9' ry='7' fill='#53263C' opacity='.78'/><path d='M53 52q7 2 14 0' stroke='#1E0D16' stroke-width='2' fill='none'/><path d='M38 60q-6 6 0 11q4-5 0-11z' fill='#7A3340' opacity='.6'/></g>";
    $o .= "<g class='ct ct1'><path d='M34 42l8 3' stroke='#8E1F1C' stroke-width='2.4' stroke-linecap='round'/></g><g class='ct ct2'><path d='M35 43q-3 8-1 15' stroke='#9C2421' stroke-width='2.2' fill='none' stroke-linecap='round'/></g><g class='ct ct3'><path d='M39 45q-2 14 2 30M34 57q-1 10 2 17' stroke='#A82824' stroke-width='2.6' fill='none' stroke-linecap='round'/></g>";
    return $o . '</svg>';
}

/**
 * Somebody on their feet, 0,0 between them, facing right, about 215 tall. Every pose is in the drawing and one is shown at a time,
 * by a class on the group: p-guard, p-jab, p-body, p-bomb, p-hold, p-down, p-arms (up, at the end).
 */
function corner_figure(array $f, string $silk, string $pose = 'guard'): string
{
    $l = corner_looks_like($f);
    [$skin, $dark] = $l['skin'];
    $woman = $l['sex'] === 'f';
    $big = 0.86 + 0.045 * (int)$f['weight'];
    $glove = $silk === '#9C2F2C' ? '#D9D2C0' : '#8E2B28';
    $limb = fn (string $d, float $w, string $c): string => "<path d='{$d}' stroke='{$c}' stroke-width='{$w}' fill='none' stroke-linecap='round' stroke-linejoin='round'/>";
    $fist = fn (float $x, float $y, string $shade = ''): string => "<circle cx='{$x}' cy='{$y}' r='12.500' fill='{$glove}'/><path d='M" . ($x - 9) . ' ' . ($y - 8) . "q8-6 15 0' stroke='#fff' stroke-opacity='.25' stroke-width='3' fill='none' stroke-linecap='round'/>{$shade}";
    $rear = fn (string $d): string => $limb($d, 15, $dark);
    $lead = fn (string $d): string => $limb($d, 16, $skin);
    $legs = $limb('M-6-98L-24-54L-40-10', 23, $dark) . $limb('M-25-50L-40-10', 17, $dark) . "<path d='M-54 0l3-22h20l4 11q8 2 8 11z' fill='#101012'/>"
        . $limb('M6-98L28-56L24-10', 25, $skin) . $limb('M28-52L24-10', 18, $skin) . "<path d='M10 0l3-24h20l3 12q11 2 11 12z' fill='#19191C'/><path d='M13-20h20' stroke='#EDE6D6' stroke-width='3'/>";
    $trunks = "<path d='M-20-112h40l20 46q-13 9-27 6l-10-22l-13 24q-14-1-23-9z' fill='{$silk}'/><path d='M-20-112l-13 45q9 8 23 9l4-7q-12-20-3-47z' fill='#000' opacity='.28'/><path d='M-21-116h42v9h-42z' fill='#EDE6D6'/>";
    $trunk = "<path d='M-21-112q-9-34-12-54q6-14 24-15h14q20 1 24 14q1 26-8 55z' fill='{$skin}'/><path d='M-21-112q-9-34-12-54q6-14 24-15q-12 22-6 69z' fill='{$dark}'/>"
        . ($woman ? "<path d='M-22-128q-7-22-10-36l12-12q4 14 16 14t14-16l10 5q8 6 8 14q0 16-4 31z' fill='{$silk}'/><path d='M-22-128q-7-22-10-36l12-12q-3 20 2 48z' fill='#000' opacity='.28'/>" : "<path d='M4-150q10 4 20-1M0-134q8 3 17 0M0-124q8 3 16 0' stroke='{$dark}' stroke-width='2.4' fill='none' opacity='.7'/>");
    $hair = $l['cut'] === 5 && !$woman ? '' : "<path d='M-7-203q0-19 19-19q17 0 18 14q-9-4-17-3q-8 3-10 18q-9 0-10-10z' fill='{$l['hair']}'/>" . ($woman && $l['cut'] < 2 ? "<path d='M-5-206q-17 1-16 20q0 8 5 13q1-12 13-19z' fill='{$l['hair']}'/>" : '');
    $head = "<g class='hd'><path d='M-2-186l14 0l4 16h-20z' fill='{$dark}'/><path d='M-6-202q0-18 17-18q18 0 18 17l4 9l-5 2q1 15-11 15q-23 0-23-25z' fill='{$skin}'/><path d='M-6-202q0-18 17-18q-9 8-7 22q2 14 8 21q-18-2-18-25z' fill='{$dark}' opacity='.75'/>{$hair}<path d='M20-203h6' stroke='#17120E' stroke-width='3' stroke-linecap='round'/><path d='M22-186h5' stroke='#5A2A20' stroke-width='2' stroke-linecap='round'/></g>";
    $body = "<g class='tr'>%s{$trunk}%s{$head}%s</g>";
    $arms = [                                       // the far arm, behind; the near one, in front of the head
        'guard' => [$rear('M12-164L36-142L46-172') . $fist(47, -180), $lead('M-14-162L10-134L28-164') . $fist(31, -173)],
        'jab' => [$rear('M12-164L52-170L88-182') . $fist(100, -184), $lead('M-14-162L10-134L26-164') . $fist(29, -173)],
        'body' => [$rear('M12-164L36-142L44-172') . $fist(46, -180), $lead('M-10-160L34-132L70-134') . $fist(82, -134)],
        'bomb' => [$rear('M12-164L30-140L36-166') . $fist(38, -174), $lead('M-10-164L40-178L82-196') . $fist(94, -200)],
        'hold' => [$rear('M12-164L48-158L70-142') . $fist(76, -136), $lead('M-10-160L36-150L62-166') . $fist(70, -170)],
        'arms' => [$rear('M12-164L36-196L40-232') . $fist(41, -242), $lead('M-16-164L-38-194L-34-230') . $fist(-34, -240)]];
    $o = "<g class='cn-fig p-{$pose}' transform='scale({$big})'>";
    $o .= "<ellipse class='sh' cx='0' cy='2' rx='62' ry='9' fill='#000' opacity='.3'/><g class='up'>{$legs}{$trunks}";
    foreach ($arms as $name => [$behind, $front]) {
        $o .= "<g class='po po-{$name}'>" . sprintf($body, $behind, '', $front) . '</g>';
    }
    // on the floor: the same person, lying down
    $o .= "</g><g class='po-down' transform='translate(-40 -16)'>" . $limb('M-30 0L-66-14L-98 2', 22, $dark) . $limb('M-28 2L-64 4L-104 6', 23, $skin) . "<path d='M-124 14l2-20h18l6 20zM-112 6l2-18h16l4 18z' fill='#19191C'/><path d='M-40-14q30-8 46-2v26q-26 8-52 2z' fill='{$silk}'/><path d='M0-16q34-10 62 0q8 12 0 22q-30 10-62 4z' fill='{$skin}'/>" . ($woman ? "<path d='M22-20q24-4 40 4q8 12 0 22q-20 7-40 5z' fill='{$silk}'/>" : '')
        . $limb('M54-2L78 8L104 10', 15, $skin) . $fist(114, 8) . "<path d='M62-12q8-14 24-10q14 5 11 18q-4 13-20 11q-14-3-15-19z' fill='{$skin}'/><path d='M66-16q10-13 24-5q9 7 6 17q-6-8-14-8q-9 0-16-4z' fill='{$l['hair']}'/></g>";
    return $o . '</g>';
}

/** One hat, or a head without one, for the dark: a silhouette on 0,0. */
function corner_onlooker(int $kind, float $s, string $c): string
{
    return "<g transform='scale({$s})'><path d='M-20 30q1-16 13-19q-7-5-7-14q0-13 14-13t14 13q0 9-7 14q12 3 13 19z' fill='{$c}'/>" . match ($kind % 5) {
        0 => "<path d='M-20-8q20-7 40 0l-6-3l-2-13q-12-7-24 0l-2 13z' fill='{$c}'/>",
        1 => "<path d='M-14-6q0-15 15-14q12 1 13 10l8 4z' fill='{$c}'/>",
        2 => "<circle cx='-2' cy='-19' r='7' fill='{$c}'/>",
        3 => "<path d='M-11-12h22v-16h-22zM-18-10h36v-4h-36z' fill='{$c}'/>",
        default => '',
    } . '</g>';
}

/** The hall and everybody in it, 1000 by 470. $a and $b go in the red and the blue corner. $inner goes on the canvas last. */
function corner_ring(array $a, array $b, array $silks, int $seed, string $tier, array $pose = ['guard', 'guard'], string $sign = ''): string
{
    $r = art_random($seed % 9973 + 3);
    $o = "<svg class='cn-ring' viewBox='0 0 1000 470' preserveAspectRatio='xMidYMax slice' aria-hidden='true'><rect width='1000' height='470' fill='#0C0C0F'/>";
    // the far wall: beams, a balcony on a big night, a sign
    $o .= "<path d='M0 0h1000v60H0z' fill='#101014'/>";
    for ($x = 40; $x < 1000; $x += 115) {
        $o .= "<path d='M{$x} 0h9v150h-9z' fill='#141419'/>";
    }
    $o .= $tier === 'club' ? "<path d='M0 40l1000-26v8L0 50z' fill='#17171C'/>" : "<path d='M0 92h1000v20H0z' fill='#19191F'/><path d='M0 96h1000' stroke='#2B2A2C' stroke-width='3'/>";
    // the light over the ring: two flat steps of it, and the shade it comes from
    $o .= "<path d='M400 60h200l330 300H70z' fill='#F2E3B8' opacity='.055'/><path d='M430 60h140l220 300H210z' fill='#F2E3B8' opacity='.07'/>";
    // the seats: three rows, further ones darker
    $o .= "<g class='cn-crowd'>";
    foreach ([[0.62, 118, '#1C1C22', 42], [0.8, 152, '#26252C', 50], [1.0, 194, '#323038', 60]] as $row => [$s, $y, $c, $gap]) {
        if ($tier !== 'club' && $row === 0) {
            for ($x = 10; $x < 1000; $x += 38) {
                $o .= "<g transform='translate(" . ($x + $r(-6, 6)) . " 84)'>" . corner_onlooker($r(0, 9), 0.5, '#141418') . '</g>';
            }
        }
        for ($x = -10 + $row * 20; $x < 1010; $x += $gap) {
            if ($r(0, 100) > ($tier === 'club' ? 78 : 94)) {
                continue;
            }
            $o .= "<g class='hc h" . $r(1, 4) . "' transform='translate(" . ($x + $r(-9, 9)) . ' ' . ($y + $r(-5, 5)) . ")'><g>" . corner_onlooker($r(0, 9), $s, $c) . '</g></g>';
        }
        $o .= "<path d='M0 " . ($y + 26 * $s) . "h1000v40H0z' fill='{$c}'/>";
    }
    $o .= '</g>';
    // the ring: apron, canvas, ropes at the back
    $o .= "<path d='M150 262h700l118 148H32z' fill='#CFC7B2'/><path d='M150 262h700l22 28H128z' fill='#B9B09A'/><path d='M500 352m-120 0a120 26 0 10240 0a120 26 0 10-240 0' fill='none' stroke='#A2977C' stroke-width='3' opacity='.6'/><path d='M32 410h936v60H32z' fill='#2A1A1A'/><path d='M32 410h936v8H32z' fill='#8A816B'/><path d='M0 418h32v52H0zM968 418h32v52h-32z' fill='#0C0C0F'/>";
    foreach ([182, 208, 234] as $i => $y) {
        $o .= "<path d='M150 {$y}H850' stroke='" . ['#B5423C', '#D9D2C0', '#3E639B'][$i] . "' stroke-width='5'/><path d='M150 {$y}L32 " . (268 + $i * 44) . "M850 {$y}L968 " . (268 + $i * 44) . "' stroke='" . ['#8A322E', '#A8A190', '#2F4C78'][$i] . "' stroke-width='6'/>";
    }
    $o .= "<path d='M143 168h15v96h-15zM842 168h15v96h-15z' fill='#4A4640'/><path d='M140 172h21v52h-21z' fill='#9C2F2C'/><path d='M839 172h21v52h-21z' fill='#2F5E9E'/>";
    // the referee, who would rather be behind them
    $o .= "<g class='cn-ref' transform='translate(500 330) scale(.8)'><g><path d='M-14-96L-16-4M12-96L14-4' stroke='#1C1C20' stroke-width='19' stroke-linecap='round'/><path d='M-24-104q-6-44 0-64q24-12 48 0q6 24 0 64z' fill='#DCD6C6'/><path d='M-20-158L-38-126L-30-96M20-158L38-126L30-96' stroke='#C8C1AE' stroke-width='14' fill='none' stroke-linecap='round'/><path d='M-9-168l9 6l9-6v10l-9-5l-9 5z' fill='#141416'/><path d='M-14-190q0-17 14-17t14 17q0 19-14 20q-14-1-14-20z' fill='#C79A72'/><path d='M-15-193q1-18 15-18t15 18q-15-9-30 0z' fill='#5B554C'/></g></g>";
    $o .= "<g class='cn-at at-a' transform='translate(418 392)'><g class='mv'>" . corner_figure($a, $silks[0], $pose[0]) . "</g></g><g class='cn-at at-b' transform='translate(582 392) scale(-1 1)'><g class='mv'>" . corner_figure($b, $silks[1], $pose[1]) . '</g></g>';
    $o .= "<g class='cn-pow' transform='translate(500 200)'><path d='M0-34l7 20l19-10l-9 19l21 6l-21 7l9 18l-19-9l-7 20l-7-20l-19 9l9-18l-21-7l21-6l-9-19l19 10z' fill='#F1EDE2'/></g>";
    if ($sign !== '') {                              // whose ring it is, on the apron
        $o .= "<text x='500' y='446' text-anchor='middle' class='cn-sign'>" . e(preg_replace('/^the /', '', $sign)) . '</text>';
    }
    // the front row, close enough to touch
    for ($x = 30; $x < 1000; $x += 96) {
        if ($sign !== '' && abs($x - 500) < 40 + 7 * strlen($sign)) {
            continue;                                     // nobody sits in front of the name
        }
        $o .= "<g class='hc h" . $r(1, 4) . "' transform='translate(" . ($x + $r(-14, 14)) . " 458)'><g>" . corner_onlooker($r(0, 9), 1.5, '#08080A') . '</g></g>';
    }
    return $o . '</svg>';
}

/** The gym: everybody at what they are doing today. $stable: rows; each stands at their own thing and is a link to them. */
function corner_gym(array $stable, int $places, ?array $trainer): string
{
    $slots = [130, 372, 614, 856];
    $o = "<svg class='cn-gym' viewBox='0 0 980 330' role='group' aria-label='Your gym'><rect width='980' height='330' fill='#17161A'/><path d='M0 0h980v212H0z' fill='#1F1D20'/>";
    // brick, high windows with the street in them, a pipe
    foreach ([[40, 40], [310, 64], [560, 30], [720, 120], [180, 150], [880, 60], [470, 160], [20, 120], [640, 176]] as [$x, $y]) {
        $o .= "<path d='M{$x} {$y}h34v11h-34zM" . ($x + 18) . ' ' . ($y + 15) . "h34v11h-34z' fill='#262327'/>";
    }
    foreach ([212, 454, 696] as $x) {
        $o .= "<path d='M{$x} 22h78v44h-78z' fill='#0F1216'/><path d='M" . ($x + 6) . " 28h30v32h-30zM" . ($x + 42) . " 28h30v32h-30z' fill='#4B4430'/>";
    }
    $o .= "<path d='M0 12h980v5H0z' fill='#2D2A2C'/><path d='M0 212h980v118H0z' fill='#2B2520'/><path d='M0 212h980v5H0z' fill='#120F0E'/><path d='M0 250h980M0 292h980' stroke='#231E1A' stroke-width='3'/>";
    // old bills on the wall, from nights that somebody remembers
    foreach ([[92, 60, '#7A2F2B'], [150, 74, '#3A4A5C'], [330, 92, '#6B5630'], [402, 78, '#7A2F2B'], [574, 88, '#3F5444'], [644, 70, '#6B5630'], [822, 66, '#3A4A5C'], [884, 84, '#7A2F2B']] as [$x, $y, $c]) {
        $o .= "<path d='M{$x} {$y}h46v66h-46z' fill='#A79C82'/><path d='M" . ($x + 5) . ' ' . ($y + 5) . "h36v12h-36zM" . ($x + 5) . ' ' . ($y + 53) . "h36v7h-36z' fill='{$c}'/><path d='M" . ($x + 8) . ' ' . ($y + 47) . "q0-14 8-14q-5-3-3-8q4-5 8 0q2 5-3 8q6 2 6 14zM" . ($x + 24) . ' ' . ($y + 47) . "q0-14 7-14q-4-3-2-8q4-5 8 0q2 5-3 8q6 2 5 14z' fill='#3B342A'/>";
    }
    for ($i = 0; $i < 4; $i++) {
        $x = $slots[$i];
        $f = $stable[$i] ?? null;
        $do = $f === null ? '' : corner_doing($f);
        if ($i >= $places) {
            $o .= "<g><path d='M" . ($x - 54) . " 216h108v76h-108z' fill='#3A3027'/><path d='M" . ($x - 54) . " 216h108v8h-108zM" . ($x - 40) . " 190h70v26h-70z' fill='#4A3D30'/></g>";       // crates, until there is room
            continue;
        }
        $o .= match ($do) {
            'bag' => "<path d='M" . ($x + 78) . " 14v78' stroke='#6A655C' stroke-width='3'/><path d='M" . ($x + 56) . " 92h44v112q-22 12-44 0z' fill='#6B3A25'/><path d='M" . ($x + 56) . " 92h12v116q-7-1-12-4z' fill='#4B2718'/><path d='M" . ($x + 56) . " 122h44M" . ($x + 56) . " 172h44' stroke='#3A1E12' stroke-width='3'/>",
            'ropes' => "<path d='M" . ($x + 42) . " 84h62v126h-62z' fill='#3A4246'/><path d='M" . ($x + 48) . " 90h50v114h-50z' fill='#59666B'/><path d='M" . ($x + 54) . " 180l34-78M" . ($x + 66) . " 192l26-60' stroke='#7F8F94' stroke-width='4'/>",
            'road' => "<path d='M" . ($x + 46) . " 72h64v140h-64z' fill='#0E1115'/><path d='M" . ($x + 46) . " 150l64-22v84h-64z' fill='#20262B'/><path d='M" . ($x + 90) . " 82v52' stroke='#4A4638' stroke-width='3'/><circle cx='" . ($x + 90) . "' cy='82' r='6' fill='#E9C66A'/>",
            'spar' => "<path d='M" . ($x - 90) . " 148h210M" . ($x - 90) . " 172h210M" . ($x - 90) . " 196h210' stroke='#8A837A' stroke-width='4'/><path d='M" . ($x + 112) . " 134h12v82h-12z' fill='#9C2F2C'/>",
            'hurt', 'rest' => "<path d='M" . ($x - 108) . " 246h204v13h-204zM" . ($x - 92) . " 258h11v36h-11zM" . ($x + 70) . " 258h11v36h-11z' fill='#5A4630'/>",
            default => '',
        };
        if ($f === null) {
            $o .= "<a href='corner.php?do=find' class='cn-peg'><title>An empty peg. Find somebody</title><rect x='" . ($x - 80) . "' y='90' width='160' height='220' fill='transparent'/><path d='M" . ($x - 46) . " 132h92' stroke='#4A4238' stroke-width='9' stroke-linecap='round'/><path d='M{$x} 134v14' stroke='#8A7C66' stroke-width='5'/><path d='M" . ($x - 4) . " 146q-22 6-20 24q4 16 20 12q10-4 6-18zM" . ($x + 4) . " 146q22 6 20 24q-4 16-20 12q-10-4-6-18z' fill='#4F3630'/><text x='{$x}' y='300' text-anchor='middle'>An empty peg</text></a>";
            continue;
        }
        $sit = in_array($do, ['rest', 'hurt'], true);
        $o .= "<a href='corner.php?f=" . (int)$f['id'] . "' class='cn-who'><title>" . e(corner_name($f)) . "</title><rect x='" . ($x - 100) . "' y='70' width='210' height='246' fill='transparent'/><g transform='translate(" . ($x - 12) . ' ' . ($sit ? 262 : 286) . ") scale(" . ($sit ? .74 : .88) . ")'>" . corner_figure($f, MCC_CORNER_SILKS[corner_looks_like($f)['silk']], $do === 'bag' ? 'body' : ($do === 'spar' ? 'jab' : ($sit ? 'down' : 'guard'))) . '</g>'
            . "<text x='{$x}' y='318' text-anchor='middle'>" . e($f['last']) . '</text></a>';
    }
    return $o . '</svg>';
}

/** What a fighter is really doing today, whatever they were told. */
function corner_doing(array $f): string
{
    return (int)$f['injury_until'] > time() ? 'hurt' : ((int)$f['fresh'] < MCC_CORNER_SPENT || (int)$f['rested_until'] > time() + 43200 ? 'rest' : (string)$f['focus']);
}

/** A belt, 120 by 44. */
function corner_belt_svg(string $belt): string
{
    $c = $belt === 'crown' ? ['#E3B53A', '#8F6D1C', '#4A2226'] : ['#B9BDC2', '#6D7278', '#26303A'];
    return "<svg class='cn-belt' viewBox='0 0 120 44' aria-hidden='true'><path d='M0 14q60 14 120 0v16q-60 14-120 0z' fill='{$c[2]}'/><path d='M36 6h48l7 16l-7 18H36l-7-18z' fill='{$c[0]}'/><path d='M60 6h24l7 16l-7 18H60z' fill='{$c[1]}' opacity='.45'/>" . ($belt === 'crown' ? "<path d='M46 31v-14l7 6l7-10l7 10l7-6v14z' fill='{$c[2]}'/>" : "<path d='M48 16h24v14h-24zM52 20h16' fill='none' stroke='{$c[2]}' stroke-width='3'/>")
        . "<path d='M12 17h9v13h-9zM99 17h9v13h-9z' fill='{$c[0]}'/></svg>";
}
