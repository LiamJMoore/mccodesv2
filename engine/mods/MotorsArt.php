<?php
declare(strict_types=1);

/**
 * The pictures for the Lock-up, drawn in code: cars in profile, the stretch of street each one is parked on, and the
 * line of a race course. All flat shapes, all inline, nothing stored.
 */

/** A darker or lighter shade of a colour: $by is -100 to 100. */
function motors_shade(string $hex, int $by): string
{
    $out = '#';
    foreach (str_split(substr($hex, 1), 2) as $c) {
        $n = hexdec($c);
        $out .= sprintf('%02X', (int)round($by < 0 ? $n * (100 + $by) / 100 : $n + (255 - $n) * $by / 100));
    }
    return $out;
}

/** Each body: the outline above the wings, the glass (a list of panes), and whatever else makes it that body. Nose to the right. */
const MCC_MOTORS_SHAPES = [
    'coupe' => ['M22 62 L22 52 Q26 41 52 39 L84 38 Q92 17 110 15 L126 15 Q140 17 149 38 L196 41 Q210 43 213 54 L213 62Z', ['M91 37 Q97 21 111 20 L117 20 L117 37Z', 'M121 20 L126 20 Q135 22 142 37 L121 37Z'], [119]],
    'sedan' => ['M22 62 L22 50 Q24 40 48 38 L58 37 Q66 16 86 13 L122 13 Q138 15 148 38 L196 41 Q210 43 213 54 L213 62Z', ['M65 36 Q71 20 87 18 L93 18 L93 36Z', 'M97 18 L119 18 L119 36 L97 36Z', 'M123 18 Q134 20 141 37 L123 36Z'], [95, 121]],
    'fastback' => ['M16 62 L18 56 Q48 22 92 13 L122 13 Q138 16 148 37 L198 40 Q212 43 214 55 L214 62Z', ['M62 35 Q78 21 94 18 L98 18 L98 36Z', 'M102 18 L121 18 Q133 21 141 36 L102 36Z'], [100]],
    'roadster' => ['M22 62 L22 52 Q26 42 50 41 L74 41 Q78 47 92 47 L122 47 L132 40 L198 41 Q211 43 214 55 L214 62Z', [], [126]],
    'van' => ['M18 62 L18 13 Q18 8 24 8 L120 8 Q138 10 149 38 L196 41 Q210 43 213 54 L213 62Z', ['M118 14 L121 14 Q132 17 140 36 L118 36Z'], [114]],
    'pickup' => ['M94 62 L94 40 Q98 16 112 14 L126 14 Q140 17 149 38 L196 41 Q210 43 213 54 L213 62Z', ['M103 36 Q105 20 114 19 L126 19 Q135 22 142 37Z'], [99]],
    'wagon' => ['M20 62 L22 24 Q24 12 38 12 L122 12 Q138 15 148 38 L196 41 Q210 43 213 54 L213 62Z', ['M28 35 L30 23 Q31 17 40 17 L60 17 L60 35Z', 'M64 17 L91 17 L91 35 L64 35Z', 'M95 17 L118 17 L118 35 L95 35Z', 'M122 17 Q134 20 141 36 L122 35Z'], [93, 120]],
    'limousine' => ['M16 62 L18 48 Q20 38 34 36 L38 35 Q46 11 62 10 L124 10 Q139 13 148 37 L198 39 Q213 41 216 54 L216 62Z', ['M44 34 Q50 16 62 15 L64 15 L64 34Z', 'M68 15 L92 15 L92 34 L68 34Z', 'M96 15 L118 15 L118 34 L96 34Z', 'M122 15 Q134 18 141 35 L122 34Z'], [66, 94, 120]],
];

/** A car in profile, 232 by 92. Its condition shows: rust, then a missing hubcap, then a cracked window and a door off another car. */
function motors_car_svg(array $car, string $class = 'car'): string
{
    if (isset(MCC_MOTORS_LINES[$car['model']])) {
        return motors_modern_svg($car, $class);                  // the modern cars have a hand of their own: engine/mods/MotorsModern.php
    }
    [$name, , $body] = MCC_MOTORS_MODELS[$car['model']];
    [$outline, $panes, $doors] = MCC_MOTORS_SHAPES[$body];
    $paint = MCC_MOTORS_PAINTS[$car['paint']][1] ?? '#26272D';
    $trim = (string)($car['trim'] ?? 'plain');
    $cond = (int)$car['cond'];
    $dark = motors_shade($paint, -42);
    $light = motors_shade($paint, 24);
    $chrome = $cond >= 60 ? '#C9CDD1' : '#83827C';
    $s = "<svg class='{$class}' viewBox='0 0 232 92' role='img' aria-label='" . e($name . ', ' . strtolower(MCC_MOTORS_PAINTS[$car['paint']][0] ?? 'black')) . "'><ellipse cx='116' cy='86' rx='106' ry='4' fill='#000' opacity='.45'/>";
    if ($body === 'pickup') {
        $s .= "<path d='M18 38H94V64H18Z' fill='{$dark}'/><path d='M16 36H96V41H16ZM18 47H94V49H18ZM18 55H94V57H18Z' fill='#7A5C38'/>";
    }
    $s .= "<path d='{$outline}' fill='{$paint}'/><path d='M58 60H176V74H58Z' fill='{$paint}'/>";
    if ($trim === 'twotone') {
        $s .= "<path d='M20 50H213V62H20Z' fill='" . ($car['paint'] === 'cream' ? '#4A3B2C' : '#D3C8AA') . "'/>";
    }
    if ($body === 'wagon') {
        $s .= "<path d='M21 39H147V60H21Z' fill='#8A6238'/><path d='M21 39H147M21 60H147M44 39V60M93 39V60M120 39V60' stroke='#5E4124' stroke-width='3' fill='none'/>";
    }
    if ($body === 'roadster') {           // folded hood, seat back, wheel and a low windscreen
        $s .= "<path d='M66 41Q70 33 86 35L92 42Z' fill='#1B1A1C'/><path d='M94 47Q92 34 100 33L104 47Z' fill='#5A3A28'/><path d='M118 46L124 36' stroke='#1B1A1C' stroke-width='3'/><path d='M130 41L124 23' stroke='{$chrome}' stroke-width='2.5' stroke-linecap='round'/><path d='M129 40L124 24L127 24L133 40Z' fill='#A9BDC4' opacity='.5'/>";
    }
    foreach ($panes as $d) {
        $s .= "<path d='{$d}' fill='#15191E'/><path d='{$d}' fill='#8FA6AE' opacity='.24'/>";
    }
    if ($body === 'van' && $car['model'] === 'payroll') {
        $s .= "<path d='M26 16H108V56H26Z' fill='none' stroke='{$dark}' stroke-width='2'/><path d='M30 20h.1M104 20h.1M30 52h.1M104 52h.1M67 20h.1M67 52h.1' stroke='{$chrome}' stroke-width='3' stroke-linecap='round'/><path d='M58 28H76V34H58Z' fill='#15191E'/>";
    } elseif ($body === 'van') {
        $s .= "<path d='M28 20H106V40H28Z' fill='{$light}' opacity='.5'/><path d='M36 27H98M46 33H88' stroke='{$dark}' stroke-width='2.5'/>";
    }
    foreach ($doors as $x) {
        $s .= "<path d='M{$x} 38V64' stroke='{$dark}' stroke-width='1.4'/><path d='M" . ($x - 9) . " 46h6' stroke='{$chrome}' stroke-width='2' stroke-linecap='round'/>";
    }
    if ($cond < 40 && $doors) {
        $x = $doors[0];
        $s .= "<path d='M{$x} 39h20v24h-20Z' fill='#5B5A55'/>";
    }
    // bonnet line and vents, wings, running board
    $s .= "<path d='M150 44Q180 42 206 46' stroke='{$light}' stroke-width='1.6' fill='none'/><path d='M158 50v7M163 50v7M168 49v7' stroke='{$dark}' stroke-width='1.6'/>"
        . "<path d='M14 72Q14 47 44 46Q74 47 80 72L160 72Q162 46 190 45Q216 47 219 70L210 70A19 19 0 0 0 169 72L64 72A20 20 0 0 0 24 72Z' fill='{$paint}'/>"
        . "<path d='M17 64Q20 50 44 48Q66 49 74 62' stroke='{$light}' stroke-width='1.6' fill='none'/><path d='M165 62Q171 48 190 47Q208 48 214 60' stroke='{$light}' stroke-width='1.6' fill='none'/>"
        . "<path d='M72 72H168V76H72Z' fill='{$dark}'/>";
    if ($trim === 'stripe') {
        $s .= "<path d='M60 43.5H212' stroke='#E3B53A' stroke-width='2.6'/>";
    } elseif ($trim === 'number') {
        $s .= "<circle cx='106' cy='53' r='9.5' fill='#EDE6D4'/><text x='106' y='57.5' text-anchor='middle' font-size='13' font-weight='900' fill='#17171A' font-family='Big Shoulders,Arial Narrow,sans-serif'>" . (1 + (int)($car['id'] ?? 6) % 98) . '</text>';
    }
    if ($cond < 72) {
        $s .= "<path d='M22 66l5-7 6 3 5-4 4 6-8 1-4 4ZM150 66l6-5 5 3-2 6-8 1Z' fill='#8A4B26'/>";
    }
    if ($cond < 55) {
        $s .= "<path d='M178 50l7-2 9 3-5 4-8 0ZM84 58l9-4 8 4-6 4Z' fill='#7A4122'/>";
    }
    if ($cond < 45 && $panes) {
        $s .= "<path d='M126 20l5 7-4 4 7 5M131 27l6 2' stroke='#D8E2E5' stroke-width='1' fill='none'/>";
    }
    // lamps, bumpers, wheels
    $s .= "<circle cx='211' cy='50' r='5' fill='{$chrome}'/><circle cx='212.5' cy='50' r='3.2' fill='#F6E7B0'/><path d='M12 58h4v5h-4Z' fill='#B8413B'/><path d='M216 66q8 0 8 5v3h-8ZM16 66q-8 0-8 5v3h8Z' fill='{$chrome}'/>";
    foreach ([44, 190] as $i => $x) {
        $wall = ($car['tyres'] ?? 'stock') === 'stock' ? "<circle cx='{$x}' cy='72' r='10.4' fill='none' stroke='#D9D3C3' stroke-width='2.4'/>" : (($car['tyres'] ?? '') === 'soft' ? "<circle cx='{$x}' cy='72' r='11' fill='none' stroke='#B8413B' stroke-width='1.4'/>" : '');
        $s .= "<circle cx='{$x}' cy='72' r='14.5' fill='#0D0D0F'/>{$wall}<circle cx='{$x}' cy='72' r='7.4' fill='" . ($i === 0 && $cond < 55 ? '#3A2E26' : $chrome) . "'/><circle cx='{$x}' cy='72' r='2.6' fill='#3B3B3F'/>";
    }
    return $s . '</svg>';
}

/** The wall a car is parked in front of, 480 by 170: $kind comes from what there is to notice about the owner. */
function motors_wall_svg(int $seed, string $owner, string $phase): string
{
    $r = art_random($seed);
    [, , $low, , , $lamp] = MCC_ART_SKY[$phase];
    $lit = $phase === 'day' ? '#33363A' : $lamp;
    $wall = ['#24242A', '#2A2627', '#22282A', '#2B2824'][$r(0, 3)];
    $brick = motors_shade($wall, -22);
    $s = "<svg class='wall' viewBox='0 0 480 170' preserveAspectRatio='xMidYMax slice' aria-hidden='true'><path d='M0 0H480V170H0Z' fill='{$wall}'/><path d='";
    for ($i = 0; $i < 26; $i++) {
        $s .= 'M' . $r(0, 46) * 10 . ' ' . $r(1, 11) * 11 . 'h' . $r(10, 26);
    }
    $s .= "' stroke='{$brick}' stroke-width='3'/>";
    $window = fn (int $x, bool $on, int $y = 12) => "<path d='M{$x} {$y}h34v46h-34Z' fill='" . ($on ? $lit : '#121317') . "'/><path d='M" . ($x + 17) . " {$y}v46M{$x} " . ($y + 22) . "h34' stroke='{$wall}' stroke-width='3'/><path d='M" . ($x - 4) . ' ' . ($y + 46) . "h42v5h-42Z' fill='{$brick}'/>";
    $door = fn (int $x, bool $on) => "<path d='M{$x} 48h42v84h-42Z' fill='{$brick}'/><path d='M" . ($x + 5) . " 53h32v79h-32Z' fill='#17171A'/><path d='M" . ($x + 10) . " 58h22v18h-22Z' fill='" . ($on ? $lit : '#26272D') . "'/>";
    $s .= $window(36, $owner === 'asleep') . $window(98, $r(1, 100) < 30) . $door(414, in_array($owner, ['known', 'dog'], true));
    if ($owner === 'bar' || $owner === 'known') {          // a shop front with its light on
        $s .= "<path d='M200 36h180v96h-180Z' fill='{$brick}'/><path d='M208 58h164v62h-164Z' fill='{$lit}' opacity='.85'/><path d='M262 58v62M318 58v62' stroke='{$brick}' stroke-width='4'/><path d='M200 36h180v15h-180Z' fill='#5E2B2A'/>"
            . "<circle cx='236' cy='92' r='8' fill='{$wall}'/><path d='M222 120q14-28 28 0Z' fill='{$wall}'/><circle cx='344' cy='94' r='8' fill='{$wall}'/><path d='M330 120q14-26 28 0Z' fill='{$wall}'/>";
    } elseif ($owner === 'crowd') {                        // the picture house
        $s .= "<path d='M190 24h200v28h-200Z' fill='#D9CFB4'/><path d='M206 38h40M256 38h26M292 38h78' stroke='#26272D' stroke-width='6'/><path d='M190 52h200' stroke='{$lamp}' stroke-width='4' stroke-dasharray='3 9' stroke-linecap='round'/><path d='M222 60h136v72h-136Z' fill='#17171A'/><path d='M290 60v72' stroke='{$wall}' stroke-width='4'/>";
    } elseif ($owner === 'beat') {                         // the police box
        $s .= "<path d='M300 40h56v92h-56Z' fill='#22405E'/><path d='M294 34h68v8h-68Z' fill='#1A3048'/><path d='M308 52h16v18h-16ZM332 52h16v18h-16Z' fill='{$lamp}'/><circle cx='328' cy='28' r='6' fill='{$lamp}'/><path d='M308 78h16v46h-16ZM332 78h16v46h-16Z' fill='#1A3048'/>" . $window(216, false);
    } elseif ($owner === 'dog') {                          // a yard fence, and ears above it
        $s .= "<path d='M190 66h200v66h-200Z' fill='#3A2E22'/><path d='M214 66v66M239 66v66M264 66v66M289 66v66M314 66v66M339 66v66M364 66v66' stroke='#241C15' stroke-width='3'/><path d='M284 66q2-20 14-20l3-9 6 8 8 0 6-8 2 10q8 4 6 19Z' fill='#0E0E10'/><circle cx='303' cy='54' r='1.8' fill='{$lamp}'/><circle cx='315' cy='54' r='1.8' fill='{$lamp}'/>";
    } elseif ($owner === 'dust') {                         // shuttered
        $s .= "<path d='M200 40h180v92h-180Z' fill='#35363A'/><path d='M200 52h180M200 64h180M200 76h180M200 88h180M200 100h180M200 112h180' stroke='#26272B' stroke-width='3'/>";
    } else {
        $s .= $window(216, false) . $window(276, true) . $window(336, false);
    }
    return $s . "<path d='M0 130H480V146H0Z' fill='#3A3A3E'/><path d='M0 144H480V170H0Z' fill='#0E0E11'/><path d='M0 144H480' stroke='#55555A' stroke-width='3'/>"
        . ($phase === 'day' ? '' : "<path d='M168 132V22q0-12 14-12' stroke='#0B0B0D' stroke-width='5' fill='none'/><circle cx='186' cy='13' r='6' fill='{$lamp}'/><path d='M186 16L96 146H276Z' fill='{$lamp}' opacity='.08'/>") . '</svg>';
}

/**
 * The line of a course, in a frame of 640 by 320: ['line' => svg path, 'sections' => a path for each section,
 * 'ends' => [x, y] where each section begins, and the finish, 'share' => how far along the line each of those is, 0 to 1].
 */
function motors_track(array $course): array
{
    $r = art_random($course['seed']);
    $turn = $r(0, 1) === 1 ? 1 : -1;
    $from = $r(0, 359);
    $ends = [];
    for ($i = 0; $i < 6; $i++) {                    // six points most of the way round an oval
        $a = deg2rad($from + $turn * $i * 58);
        $far = $r(80, 100) / 100;
        $ends[] = [320 + 262 * $far * cos($a), 160 + 112 * $far * sin($a)];
    }
    $all = [];
    $sections = [];
    $long = [0.0];
    foreach ($course['roads'] as $i => $road) {
        [$ax, $ay] = $ends[$i];
        [$bx, $by] = $ends[$i + 1];
        $len = hypot($bx - $ax, $by - $ay);
        [$nx, $ny] = [-($by - $ay) / $len, ($bx - $ax) / $len];
        [$waves, $deep] = ['straight' => [0, 0], 'climb' => [1, 16], 'bends' => [2, 17], 'hairpins' => [3, 24], 'cobbles' => [1, 9]][$road];
        $side = $r(0, 1) === 1 ? 1 : -1;
        $pts = [];
        for ($k = 0; $k <= 40; $k++) {
            $t = $k / 40;
            $ease = min(1, $t * 5, (1 - $t) * 5);
            $w = $waves === 0 ? 0 : sin($t * $waves * 2 * M_PI) * $deep * $side * $ease;
            if ($road === 'hairpins') {             // lean the waves over so they fold back
                $w = max(-1, min(1, sin($t * $waves * 2 * M_PI) * 1.7)) * $deep * $side * $ease;
            }
            $pts[] = [$ax + ($bx - $ax) * $t + $nx * $w, $ay + ($by - $ay) * $t + $ny * $w];
        }
        foreach ($pts as $k => [$x, $y]) {
            if ($k > 0) {
                $long[$i + 1] = ($long[$i + 1] ?? $long[$i]) + hypot($x - $pts[$k - 1][0], $y - $pts[$k - 1][1]);
            }
        }
        $sections[] = 'M' . implode('L', array_map(fn ($p) => round($p[0], 1) . ' ' . round($p[1], 1), $pts));
        array_push($all, ...($i === 0 ? $pts : array_slice($pts, 1)));
    }
    return ['line' => 'M' . implode('L', array_map(fn ($p) => round($p[0], 1) . ' ' . round($p[1], 1), $all)), 'sections' => $sections, 'ends' => $ends, 'share' => array_map(fn ($l) => round($l / $long[5], 4), $long)];
}

/** A course drawn on a street map. $big adds the numbered sections, the shortcut and room for the drivers' markers. */
function motors_track_svg(array $course, bool $big = false, string $extra = ''): string
{
    $t = motors_track($course);
    if (!$big) {
        return "<svg class='mini' viewBox='20 20 600 280' aria-hidden='true'><path d='{$t['line']}'/><circle cx='" . round($t['ends'][0][0]) . "' cy='" . round($t['ends'][0][1]) . "' r='15'/></svg>";
    }
    $r = art_random($course['seed'] + 7);
    $words = implode(', ', array_map(fn ($x) => strtolower(MCC_MOTORS_ROADS[$x][0]), $course['roads']));
    $s = "<svg class='track' viewBox='0 0 640 320' role='img' aria-label='The course: {$words}.'><g class='blocks' transform='rotate(" . $r(-14, 14) . " 320 160)'>";
    for ($x = -40; $x < 680; $x += 62) {
        for ($y = -60; $y < 380; $y += 46) {
            if ($r(1, 100) <= 86) {
                $s .= "<path d='M{$x} {$y}h" . $r(36, 52) . 'v' . $r(28, 37) . 'h-' . $r(36, 52) . "z'/>";
            }
        }
    }
    $s .= "</g><path class='road' d='{$t['line']}'/>";
    foreach ($t['sections'] as $i => $d) {
        $s .= "<path class='way w-{$course['roads'][$i]}' d='{$d}'/>";
    }
    [$ax, $ay] = $t['ends'][$course['cut_at']];
    [$bx, $by] = $t['ends'][$course['cut_at'] + 1];
    // the way through leaves a third of the way along and comes back at the end, on the side away from the middle
    [$mx, $my] = [($ax + $bx) / 2 + (($ax + $bx) / 2 < 320 ? -34 : 34), ($ay + $by) / 2 + (($ay + $by) / 2 < 160 ? -26 : 26)];
    $s .= sprintf("<path class='cutway' d='M%.0f %.0fQ%.0f %.0f %.0f %.0f'/>", $ax, $ay, max(14, min(626, $mx)), max(12, min(308, $my)), $bx, $by);
    $s .= "<path class='whole' d='{$t['line']}'/>";
    foreach (array_slice($t['ends'], 0, 5) as $i => [$x, $y]) {
        $s .= sprintf("<g class='mark' transform='translate(%.0f %.0f)'><circle r='12'/><text y='5' text-anchor='middle'>%d</text></g>", $x, $y, $i + 1);
    }
    [$fx, $fy] = $t['ends'][5];
    return $s . sprintf("<g class='flag' transform='translate(%.0f %.0f)'><path d='M0 0V-34'/><path class='cloth' d='M0 -34h24v15h-24Z'/><path class='check' d='M0 -34h6v5h6v5h6v5h6v-5h-6v-5h-6v-5h-6zM12 -34h6v5h-6zM18 -29h6v5h-6zM0 -24h6v5h-6z'/></g>", $fx, $fy) . $extra . '</svg>';
}
