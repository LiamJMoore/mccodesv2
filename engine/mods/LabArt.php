<?php
declare(strict_types=1);
/**
 * LMCodes: the hall and its models, drawn from what is really there. The hall is seen from above one corner with its near walls taken
 * away: a cabinet for every rack, in the colours of its generation, dark when it sleeps; what keeps it cool on the far wall; the people.
 * A model is the terminal it lives in: its own case and eyes, a mouth from its manner, a hat from its trade, and dust from its age.
 */
const MCC_LAB_FLOOR = [[8, 1], [8, 3], [14, 4], [20, 5]];           // racks to a row, rows
/** Front, side, top and lamps of a cabinet, by how many generations old it is. They used to be beige. */
const MCC_LAB_SKINS = [['#2B3440', '#1D242D', '#465363', '#7FE0B4'], ['#3E4046', '#2B2D32', '#5C5F68', '#8FC7E8'], ['#8E7F62', '#6A5E48', '#AD9D7C', '#F2CF6B'], ['#6B4F38', '#4E3928', '#86664A', '#F0A63C']];

function lab_hall(array $L, int $day, float $temp, int $now): string
{
    [$cols, $rows] = MCC_LAB_FLOOR[$L['place']];
    [$W, $H] = [900, 430];
    $gap = 2.3;
    [$gx, $gy] = [$cols + 2.6, $rows * $gap + 1.4];                  // the floor, in cabinets
    $c = min(46.0, 830 / ($gx + $gy), 610 / ($gx + $gy + 4.4));
    $ox = $W / 2 + ($gy - $gx) * $c / 2;
    $oy = max(2.9 * $c + 8, ($H - ($gx + $gy) * $c / 2 + 2.6 * $c) / 2);
    $at = fn (float $x, float $y, float $z = 0): string => round($ox + ($x - $y) * $c, 1) . ' ' . round($oy + ($x + $y) * $c / 2 - $z * $c, 1);
    $poly = fn (string $fill, array ...$p): string => "<path fill='{$fill}' d='M" . implode('L', array_map(fn (array $q): string => $at(...$q), $p)) . "z'/>";
    $line = fn (string $stroke, float $w, array ...$p): string => "<path fill='none' stroke='{$stroke}' stroke-width='" . round($w, 1) . "' stroke-linejoin='round' d='M" . implode('L', array_map(fn (array $q): string => $at(...$q), $p)) . "'/>";
    $dark = $L['till'] < 0;
    $over = lab_over($L, $temp);
    $sky = art_sky(art_phase($now), weather_at($L['city'], $now)['as']);
    $out = $sky[1];
    $h = 2.6;
    $as = weather_at($L['city'], $now)['as'];
    $ground = $as === 'snow' ? '#3A3F49' : '#17181C';
    $o = "<path fill='" . art_mix($out, '#0C0D10', 72) . "' d='M0 0h{$W}v{$H}H0z'/>" . $poly($ground, [-7, -7], [$gx + 9, -7], [$gx + 9, $gy + 9], [-7, $gy + 9]);
    $o .= $poly($as === 'snow' ? '#4A505C' : '#1F2126', [$gx + 3.2, -7], [$gx + 9, -7], [$gx + 9, $gy + 9], [$gx + 3.2, $gy + 9]);              // the road past the door
    for ($y = -6; $y < $gy + 8; $y += 3.2) {
        $o .= $line('#8A8270', $c * .09, [$gx + 6, $y], [$gx + 6, $y + 1.5]);
    }
    if (in_array($as, ['rain', 'storm'], true)) {
        foreach ([[$gx + 1.7, $gy * .7], [$gx * .4, $gy + 2.2], [$gx + 4.6, 1.5]] as [$px, $py]) {
            [$ax, $ay] = explode(' ', $at($px, $py));
            $o .= "<ellipse cx='{$ax}' cy='{$ay}' rx='" . round($c * 1.1) . "' ry='" . round($c * .36) . "' fill='#3B4657'/>";
        }
    }
    // the cable comes in from a pole at the back
    [$px, $py] = [$gx + 1.6, -1.6];
    $o .= $line('#5B4A35', $c * .16, [$px, $py, 0], [$px, $py, 5]) . $line('#5B4A35', $c * .12, [$px - .8, $py, 4.5], [$px + .8, $py, 4.5]);
    [$a, $b, $e, $f] = [...explode(' ', $at($px, $py, 4.5)), ...explode(' ', $at($gx, 0, 2.45))];
    $o .= "<path d='M{$a} {$b}Q" . round(((float)$a + (float)$e) / 2, 1) . ' ' . round(max((float)$b, (float)$f) + $c * .5, 1) . " {$e} {$f}' stroke='#000' stroke-width='" . round($c * .13, 1) . "' fill='none'/>";
    $o .= $poly($dark ? '#17181B' : '#23262B', [0, 0], [$gx, 0], [$gx, $gy], [0, $gy]);
    $rim = $dark ? '#2A2C31' : '#4A4E57';
    $o .= $poly($rim, [$gx, 0, 0], [$gx, $gy, 0], [$gx, $gy, -.22], [$gx, 0, -.22]) . $poly('#1E2025', [0, $gy, 0], [$gx, $gy, 0], [$gx, $gy, -.22], [0, $gy, -.22]);
    if (!$dark) {                                                     // light from the tubes, along each aisle
        for ($r = 0; $r < $rows; $r++) {
            $o .= $poly('#39404A', [1.4, $r * $gap + 2.05], [$gx - .5, $r * $gap + 2.05], [$gx - .5, $r * $gap + 2.75], [1.4, $r * $gap + 2.75]);
        }
    }
    // tiles, and a cold aisle in front of each row
    $grid = '';
    for ($x = 1; $x < $gx; $x += 2) {
        $grid .= 'M' . $at($x, 0) . 'L' . $at($x, $gy);
    }
    for ($y = 1; $y < $gy; $y += 2) {
        $grid .= 'M' . $at(0, $y) . 'L' . $at($gx, $y);
    }
    $o .= "<path d='{$grid}' stroke='#2F333A' stroke-width='1' fill='none'/>";
    // the two far walls
    $o .= $poly($dark ? '#1C1D21' : '#2E3138', [0, 0, 0], [$gx, 0, 0], [$gx, 0, $h], [0, 0, $h]) . $poly($dark ? '#18191C' : '#272A30', [0, 0, 0], [0, $gy, 0], [0, $gy, $h], [0, 0, $h]);
    $o .= $line('#4A4E57', 2, [0, $gy, $h], [0, 0, $h], [$gx, 0, $h]);
    for ($x = 1.2; $x + 1.6 < $gx; $x += max(3.2, $gx / 6)) {        // a window onto whatever weather there is
        $o .= $poly(art_mix($sky[2], '#FFFFFF', 8), [$x, 0, 1.55], [$x + 1.5, 0, 1.55], [$x + 1.5, 0, 2.25], [$x, 0, 2.25]) . $line('#4A4E57', 1.5, [$x + .75, 0, 1.55], [$x + .75, 0, 2.25]);
    }
    // what cools it, along the short wall
    $n = max(1, (int)floor($gy / 2.2));
    for ($i = 0; $i < $n; $i++) {
        $y = ($i + 0.5) * $gy / $n;
        if ($L['cool'] === 0) {
            [$cx, $cy] = explode(' ', $at(0, $y, 1.6));
            $o .= "<g transform='translate({$cx} {$cy}) skewY(-26.6)'><circle r='" . round($c * .62) . "' fill='#0E0F12' stroke='#5C616B' stroke-width='3'/><g class='" . ($dark ? '' : 'spin') . "'><path d='M0 0Q" . round($c * .2) . ' -' . round($c * .5) . ' ' . round($c * .4) . ' -' . round($c * .3) . 'L0 0Q' . round($c * .2) . ' ' . round($c * .5) . ' -' . round($c * .2) . ' ' . round($c * .45) . 'L0 0Q-' . round($c * .5) . ' 0 -' . round($c * .4) . ' -' . round($c * .3) . "z' fill='#7C828E'/></g></g>";
        } elseif ($L['cool'] === 1) {
            $o .= $poly('#9AA3AE', [0, $y - .8, .1], [.7, $y - .8, .1], [.7, $y - .8, 1.9], [0, $y - .8, 1.9]) . $poly('#C6CDD6', [.7, $y - .8, .1], [.7, $y + .8, .1], [.7, $y + .8, 1.9], [.7, $y - .8, 1.9]) . $poly('#E4E9EF', [0, $y - .8, 1.9], [.7, $y - .8, 1.9], [.7, $y + .8, 1.9], [0, $y + .8, 1.9])
                . $line('#6E7884', 1.5, [.7, $y - .55, 1.4], [.7, $y + .55, 1.4]) . $line('#6E7884', 1.5, [.7, $y - .55, 1.15], [.7, $y + .55, 1.15]) . $line('#6E7884', 1.5, [.7, $y - .55, .9], [.7, $y + .55, .9]);
        }
    }
    if ($L['cool'] === 2) {
        $o .= $line('#1F5B7A', $c * .34, [.35, 0, 1.9], [.35, $gy, 1.9]) . $line('#5AA9D6', $c * .14, [.35, 0, 2], [.35, $gy, 2]) . $line('#7A3431', $c * .24, [.35, 0, 1.2], [.35, $gy, 1.2]);
        $o .= $poly('#1F5B7A', [.2, $gy - 1, 0], [1.7, $gy - 1, 0], [1.7, $gy - .1, 0], [.2, $gy - .1, 0]);
        [$dx, $dy] = array_map('floatval', explode(' ', $at(1, $gy - .5, 0)));
        $o .= "<g transform='translate({$dx} {$dy}) scale(" . round($c / 34, 2) . ")'><path d='M-11 -2q-3-6 3-5 6 2 9-2-1-7 5-7 6 1 4 6l5 1-5 2q1 8-9 8-9 1-12-3z' fill='#E9DFC4'/><path d='M10-9l6 1-6 2z' fill='#E3B53A'/><circle cx='7' cy='-11' r='1.2' fill='#111'/></g>";
    }
    // the cabinets, far rows first
    $lots = [];
    foreach ($L['racks'] as $g => [$q, $worn, $on]) {
        for ($i = 0; $i < $q; $i++) {
            $lots[] = [min(3, max(0, lab_gen($day) - (int)$g)), $on && !$dark, $worn];
        }
    }
    $defs = '';
    foreach (MCC_LAB_SKINS as $k => [$front, $side, $top, $lamp]) {
        foreach ([1, 0] as $on) {
            $s = "<g id='lr{$k}{$on}'><path fill='{$side}' d='M20-28L40-38V10L20 20z'/><path fill='{$front}' d='M0-38L20-28V20L0 10z'/><path fill='{$top}' d='M0-38L20-48 40-38 20-28z'/><path stroke='#0C0D10' stroke-width='1.6' d='M3-30l14 7M3-23l14 7M3-16l14 7M3-9l14 7M3-2l14 7M3 5l14 7'/>";
            $defs .= $s . ($on ? "<path class='led' stroke='{$lamp}' stroke-width='2.4' stroke-dasharray='3 5' d='M4-26l12 6M4-12l12 6M4 2l12 6'/>" : '') . '</g>';
        }
    }
    $k = round($c / 20, 3);
    $i = 0;
    $cells = $holes = '';
    for ($r = 0; $r < $rows; $r++) {
        for ($q = 0; $q < $cols; $q++, $i++) {
            [$x, $y] = array_map('floatval', explode(' ', $at($q + 1.9, $r * $gap + 1.9)));
            $lot = $lots[$i] ?? null;
            if ($lot === null) {
                $holes .= 'M' . $at($q + 1.95, $r * $gap + 1.0) . 'L' . $at($q + 2.8, $r * $gap + 1.0) . 'L' . $at($q + 2.8, $r * $gap + 1.85) . 'L' . $at($q + 1.95, $r * $gap + 1.85) . 'z';
                continue;
            }
            $cells .= "<use href='#lr{$lot[0]}" . ($lot[1] ? 1 : 0) . "' transform='translate(" . round($x - $c + $c, 1) . ' ' . round($y - $c / 2, 1) . ") scale({$k})'" . ($lot[1] && $i % 3 ? " class='b" . ($i % 3) . "'" : '') . '/>';
        }
    }
    $o .= "<path d='{$holes}' fill='none' stroke='#454A54' stroke-width='1.5' stroke-dasharray='4 5'/>{$cells}";
    if (!$dark && $L['userid'] % 2 === 0) {                          // somebody's van
        [$vx, $vy, $u] = [$gx + 3.5, $gy * .45, min(1.0, 26 / $c)];
        $b = fn (float $x, float $y, float $z): array => [$vx + $x * $u, $vy + $y * $u, $z * $u];
        $o .= $poly('#7C3A34', $b(0, 3.4, .35), $b(1.5, 3.4, .35), $b(1.5, 3.4, 1.7), $b(0, 3.4, 1.7)) . $poly('#A44B42', $b(1.5, 0, .35), $b(1.5, 3.4, .35), $b(1.5, 3.4, 1.7), $b(1.5, .9, 1.7), $b(1.5, .5, 1), $b(1.5, 0, .9)) . $poly('#C46A5E', $b(0, .9, 1.7), $b(1.5, .9, 1.7), $b(1.5, 3.4, 1.7), $b(0, 3.4, 1.7))
            . $poly('#1A2530', $b(1.5, .62, 1.05), $b(1.5, 1.5, 1.05), $b(1.5, 1.5, 1.52), $b(1.5, .92, 1.52));
        foreach ([.7, 2.7] as $w) {
            [$wx, $wy] = explode(' ', $at(...$b(1.5, $w, .32)));
            $o .= "<ellipse cx='{$wx}' cy='{$wy}' rx='" . round($c * $u * .26, 1) . "' ry='" . round($c * $u * .34, 1) . "' fill='#0A0A0C' stroke='#5B5F68' stroke-width='1.5'/>";
        }
    }
    // whoever is in tonight
    $person = function (float $x, float $y, string $coat, string $more) use ($at, $c): string {
        [$px, $py] = explode(' ', $at($x, $y));
        return "<g transform='translate({$px} {$py}) scale(" . round(max(.62, $c / 36), 2) . ")'><ellipse cx='0' cy='0' rx='12' ry='5' fill='#0008'/><path d='M-9 0q-2-30 9-31 11 1 9 31z' fill='{$coat}'/><circle cx='0' cy='-38' r='7.500' fill='#C99B74'/>{$more}</g>";
    };
    $o .= $L['lead'] > 0 ? $person($gx - .8, 1.2, '#D8D4C8', "<path d='M-8-40q0-8 8-8t8 8q-8-4-16 0z' fill='#3A2A20'/><path d='M8-22h13v-9H10z' fill='#E3B53A'/>") : '';
    $o .= $L['sales'] > 0 ? $person($gx - .6, $gy - .7, '#6E2F3C', "<path d='M-8-41q2-8 9-7 8 0 7 8-8-5-16-1z' fill='#1B1512'/><path d='M6-42l5 2-2 7-4-1z' fill='#111'/>") : '';
    $o .= $L['night'] > 0 ? $person(1.1, $gy - 1.4, '#2F4A63', "<path d='M-10-41h20l-3-6H-7z' fill='#1C2A38'/><path d='M9-18l34 14-30 9z' fill='#F2CF6B' opacity='.28'/><path d='M6-20h7v4H6z' fill='#111'/>") : '';
    $label = lab_racks($L) . ' of ' . MCC_LAB_PLACES[$L['place']]['racks'] . ' racks in place' . ($dark ? ', in the dark' : ($over > 0 ? ', and too warm' : ''));
    return "<svg class='hallart" . ($over > 0 && !$dark ? ' hot' : '') . "' viewBox='0 0 {$W} {$H}' preserveAspectRatio='xMidYMid slice' role='img' aria-label='{$label}'><defs>{$defs}</defs>{$o}" . ($over > 0 && !$dark ? "<path d='M0 0h{$W}v{$H}H0z' fill='#EF6A62' opacity='.09'/>" : '') . '</svg>';
}

/** The terminal a model lives in. $day tells how much dust there is on it. */
function lab_face(array $m, int $day, int $size = 92): string
{
    $s = $m['seed'];
    $h = fn (string $of, int $n): int => lab_hash("face|{$of}|{$s}", $n);
    [$case, $edge] = [['#C9BC9C', '#978A6C'], ['#4A5563', '#323B46'], ['#8C5A44', '#653F2F'], ['#5F7A6B', '#43584C'], ['#A9AEB6', '#7C828C'], ['#6B5678', '#4B3B55']][$h('case', 6)];
    $glow = ['#7FE0B4', '#F2CF6B', '#8FC7E8', '#F0A63C'][$h('glow', 4)];
    $asleep = in_array($m['state'], ['gone'], true);
    $busy = $m['state'] === 'training';
    $stale = $m['made'] > 0 && lab_fresh($m, $day) < 60;
    $x = [14, 17, 12][$h('wide', 3)];
    $gap = 9 + $h('gap', 7);
    $y = 40 + $h('eyes', 5);
    $eye = fn (int $cx, int $side): string => $asleep || $busy ? "<path d='M" . ($cx - 5) . " {$y}q5 4 10 0' fill='none'/>" : match ($h('eye', 6)) {
        0 => "<circle cx='{$cx}' cy='{$y}' r='4' fill='{$glow}'/>",
        1 => "<path d='M{$cx} " . ($y - 5) . "v10'/>",
        2 => "<rect x='" . ($cx - 4) . "' y='" . ($y - 4) . "' width='8' height='8' fill='none'/><path d='M{$cx} {$y}h0' stroke-width='4'/>",
        3 => "<path d='M" . ($cx - 5) . ' ' . ($y + 2) . "l5-6 5 6' fill='none'/>",
        4 => $side ? "<path d='M" . ($cx - 5) . " {$y}h10'/>" : "<circle cx='{$cx}' cy='{$y}' r='5' fill='none'/><path d='M{$cx} {$y}h0' stroke-width='4'/>",
        default => "<path d='M" . ($cx - 4) . ' ' . ($y - 4) . 'l8 8M' . ($cx + 4) . ' ' . ($y - 4) . "l-8 8'/>",
    };
    $mouth = $busy ? "<path d='M44 60h12' fill='none'/>" : ['plain' => "<path d='M40 60h20' fill='none'/>", 'sure' => "<path d='M38 57q14 12 25-2' fill='none'/><path d='M62 53l4 2' fill='none'/>", 'humble' => "<path d='M42 61q4-4 8 0t8 0' fill='none'/>", 'sweet' => "<path d='M36 55q14 15 28 0z' fill='{$glow}'/>"][$m['manner']];
    $hat = ['words' => "<path d='M30 16l4-12h32l4 12z' fill='#2A2A2E'/><path d='M24 16h52v4H24z' fill='#1B1B1E'/><path d='M58 3l9 1-3 9-8-1z' fill='#F1EDE2'/>", 'sums' => "<path d='M24 21q26-14 52 0l5 7q-31-9-62 0z' fill='#4CC38A' opacity='.85'/><path d='M22 21q28-15 56 0' fill='none' stroke='#2E6B4F' stroke-width='3'/>",
        'faces' => "<path d='M27 18q0-14 23-14t23 14z' fill='#22324A'/><path d='M23 18h54l-4 5H27z' fill='#16202F'/><path d='M50 7l3 5h-6z' fill='#E3B53A'/>", 'odds' => "<path d='M34 17V1h32v16z' fill='#1B1B1E'/><path d='M34 13h32v4H34z' fill='#B8413B'/><path d='M25 17h50v4H25z' fill='#1B1B1E'/>"][$m['trade']];
    $o = "<path d='M38 82h24l6 10H32z' fill='{$edge}'/><rect x='{$x}' y='20' width='" . (100 - 2 * $x) . "' height='64' rx='" . [4, 11, 7][$h('round', 3)] . "' fill='{$case}'/><path d='M" . ($x + 5) . ' 77h' . (90 - 2 * $x) . "v3h-" . (90 - 2 * $x) . "z' fill='{$edge}'/><rect x='" . ($x + 7) . "' y='27' width='" . (86 - 2 * $x) . "' height='44' rx='6' fill='#0D1210' stroke='{$edge}' stroke-width='3'/>";
    $o .= "<g stroke='{$glow}' stroke-width='3' stroke-linecap='round' stroke-linejoin='round'>" . $eye(50 - $gap, 0) . $eye(50 + $gap, 1) . $mouth . '</g>' . $hat;
    $o .= $busy ? "<path d='M30 94l18-8 2 2 2-2 18 8v-14l-18-6-2 2-2-2-18 6z' fill='#E9DFC4' stroke='#6B5A3A' stroke-width='1.5'/>" : '';
    $o .= $stale ? "<path d='M" . ($x + 1) . " 24l16 0M" . ($x + 1) . " 24l0 17M" . ($x + 1) . " 24l13 13M" . ($x + 9) . " 24q0 8-8 8M" . ($x + 14) . " 24q0 13-13 13' stroke='#E8E4DA' stroke-width='1' fill='none' opacity='.75'/>" : '';
    $o .= $m['cups'] > 0 ? "<circle cx='" . (100 - $x - 6) . "' cy='76' r='8' fill='#E3B53A'/><path d='M" . (100 - $x - 11) . " 82l-2 12 7-4 7 4-2-12z' fill='#B98A22'/><text x='" . (100 - $x - 6) . "' y='80' text-anchor='middle' font-size='11' font-weight='900' fill='#181204'>" . min(9, $m['cups']) . '</text>' : '';
    return "<svg class='mface' viewBox='0 0 100 96' width='{$size}' height='{$size}' aria-hidden='true'>{$o}</svg>";
}
