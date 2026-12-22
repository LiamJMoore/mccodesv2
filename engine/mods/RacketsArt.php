<?php
declare(strict_types=1);

/**
 * LMCodes: the street map, drawn. Twelve cells, three across and four down, on a grid pushed out of true by the city's
 * number. Ten are blocks of buildings seen from a high window across the way: every lot is a wall towards you and a
 * roof above it, drawn from the back of town to the front. The other two are the precinct and the city's landmark.
 * Whoever holds a block is shown by its pavement, by a flag, and in words on its plate, so never by colour alone.
 */
const MCC_BLOCKS_W = 720;
const MCC_BLOCKS_H = 920;
/** whose it is => [pavement, edge, flag] */
const MCC_MAP_FLAGS = ['me' => ['#6E5418', '#E3B53A', '#F2CF6B'], 'gang' => ['#2F5136', '#7FC08A', '#A5E0AF'], 'other' => ['#463A60', '#A893D8', '#C6B5EE'], 'mob0' => ['#5A2A28', '#B9544C', '#D9756C'], 'mob1' => ['#204650', '#4E98A6', '#79BCC9']];
/** kind of block => [lots across, lots deep, lowest, highest, wall, roof, how: flat, gable, saw or mix] */
const MCC_MAP_BUILDS = ['parade' => [5, 2, 20, 34, '#4A3B32', '#6B5645', 'flat'], 'wharf' => [2, 2, 24, 36, '#3E4148', '#565B64', 'gable'], 'works' => [3, 2, 20, 32, '#4B332C', '#6A4A3E', 'saw'], 'lights' => [3, 2, 30, 58, '#3C2F42', '#56455E', 'flat'],
    'tenement' => [4, 3, 34, 48, '#48342B', '#5E473B', 'flat'], 'market' => [2, 1, 24, 30, '#3F4A41', '#5D6D5E', 'gable'], 'offices' => [3, 2, 50, 84, '#363B45', '#4C535F', 'flat'], 'hotel' => [2, 2, 46, 80, '#493A34', '#675249', 'flat'],
    'lanes' => [5, 3, 16, 28, '#46382F', '#684E3E', 'gable'], 'yard' => [3, 2, 14, 26, '#443B2E', '#61543F', 'gable']];

/** The corners of a city's grid: [row][column] => [x, y]. */
function racket_corners(int $city): array
{
    $r = art_random($city * 389 + 77);
    $r(0, 1);
    $out = [];
    for ($y = -1; $y <= 5; $y++) {
        for ($x = -1; $x <= 4; $x++) {
            $out[$y][$x] = [(int)($x * 240 + ($x % 3 === 0 ? 0 : $r(-16, 16))), 50 + $y * 210 + $r(-11, 11) + (int)(($x - 1.5) * (($city % 5) - 2) * 7)];
        }
    }
    return $out;
}

/** Four points pulled in from the middle of the streets: top left, top right, bottom right, bottom left. */
function racket_quad(array $corners, int $cell, int $in = 14): array
{
    [$cx, $cy] = [($cell - 1) % 3, intdiv($cell - 1, 3)];
    [$a, $b, $c, $d] = [$corners[$cy][$cx], $corners[$cy][$cx + 1], $corners[$cy + 1][$cx + 1], $corners[$cy + 1][$cx]];
    return [[$a[0] + $in, $a[1] + $in], [$b[0] - $in, $b[1] + $in], [$c[0] - $in, $c[1] - $in], [$d[0] + $in, $d[1] - $in]];
}

/** A point inside four corners: $u across and $v down, both 0 to 1. */
function racket_at(array $q, float $u, float $v): array
{
    $x = fn (int $i): float => ($q[0][$i] * (1 - $u) + $q[1][$i] * $u) * (1 - $v) + ($q[3][$i] * (1 - $u) + $q[2][$i] * $u) * $v;
    return [(int)round($x(0)), (int)round($x(1))];
}

function racket_poly(array $points): string
{
    return 'M' . implode('L', array_map(fn (array $p): string => "{$p[0]} {$p[1]}", $points)) . 'z';
}

/** The buildings of a block. */
function racket_buildings(array $about, array $q, int $lit): string
{
    [$across, $deep, $lo, $hi, $wall, $roof, $how] = MCC_MAP_BUILDS[$about['kind']];
    $r = art_random($about['id'] * 57 + 3);
    $r(0, 1);
    $o = $win = $dark = '';
    for ($j = 0; $j < $deep; $j++) {
        [$v0, $v1] = [0.17 + $j * 0.66 / $deep, 0.17 + ($j + 1) * 0.66 / $deep - 0.05];
        for ($i = 0; $i < $across; $i++) {
            if ($about['kind'] === 'yard' && $j === 1 && $i === 1) {
                continue;                            // the yard itself
            }
            [$u0, $u1] = [0.05 + $i * 0.9 / $across, 0.05 + ($i + 1) * 0.9 / $across - ($r(0, 2) === 0 ? 0.03 : 0.008)];
            [$a, $b, $c, $d] = [racket_at($q, $u0, $v0), racket_at($q, $u1, $v0), racket_at($q, $u1, $v1), racket_at($q, $u0, $v1)];
            $h = $r($lo, $hi);
            $up = fn (array $p, int $by = 0): array => [$p[0], $p[1] - $h - $by];
            $tone = $r(0, 2) * 0.09;
            $o .= "<path d='" . racket_poly([$d, $c, $up($c), $up($d)]) . "' fill='{$wall}'/>";
            if ($how === 'gable') {
                [$m, $n] = [[intdiv($a[0] + $d[0], 2), intdiv($a[1] + $d[1], 2) - $h - 11], [intdiv($b[0] + $c[0], 2), intdiv($b[1] + $c[1], 2) - $h - 11]];
                $o .= "<path d='" . racket_poly([$up($a), $up($b), $n, $m]) . "' fill='{$roof}'/><path d='" . racket_poly([$m, $n, $up($c), $up($d)]) . "' fill='{$roof}'/><path d='" . racket_poly([$m, $n, $up($c), $up($d)]) . "' opacity='.28'/>";
            } else {
                $o .= "<path d='" . racket_poly([$up($a), $up($b), $up($c), $up($d)]) . "' fill='{$roof}'/>";
                $w = $c[0] - $d[0];
                if ($how === 'saw') {
                    for ($k = 0; $k < 3; $k++) {
                        [$p, $s] = [$d[0] + (int)($w * $k / 3), (int)($w / 3)];
                        $o .= "<path d='M{$p} " . ($a[1] - $h + 4) . 'l' . $s . ' -7V' . ($d[1] - $h - 4) . "l-{$s} 7z' fill='#fff' opacity='.13'/>";
                    }
                } elseif ($w > 26) {                 // something on the roof
                    [$p, $t] = [$d[0] + $r(5, max(6, $w - 20)), intdiv($a[1] + $d[1], 2) - $h];
                    $o .= ["<path d='M{$p} {$t}h12v-9h-12z' fill='#2A2320'/><path d='M{$p} " . ($t - 9) . "h12v-4h-12z' fill='#8A7460'/>", "<path d='M{$p} {$t}v-12h13v12z' fill='#5B4636'/><path d='M" . ($p - 2) . ' ' . ($t - 12) . "l8.500 -7 8.500 7z' fill='#7D6450'/>", "<path d='M{$p} {$t}h15v-6h-15z' fill='#BFD0D2' opacity='.35'/>", ''][$r(0, 3)];
                }
            }
            if ($tone > 0) {
                $o .= "<path d='" . racket_poly([$d, $c, $up($c), $up($d)]) . "' opacity='{$tone}'/>";
            }
            for ($y = 9; $y < $h - 3; $y += 11) {    // windows, following the slope of the street
                for ($x = $d[0] + 5; $x < $c[0] - 7; $x += 10) {
                    $ground = $d[1] + ($c[1] - $d[1]) * ($x - $d[0]) / max(1, $c[0] - $d[0]);
                    $at = "M{$x} " . (int)($ground - $y) . 'h5v-6h-5z';
                    $r(1, 100) <= $lit ? $win .= $at : $dark .= $at;
                }
            }
            if ($j === $deep - 1 && in_array($about['kind'], ['parade', 'market', 'lights', 'hotel', 'lanes'], true)) {
                $o .= "<path d='M" . ($d[0] + 3) . ' ' . ($d[1] - 8) . 'L' . ($c[0] - 3) . ' ' . ($c[1] - 8) . 'l3 6L' . $d[0] . ' ' . ($d[1] - 2) . "z' fill='" . ['#9C4A3C', '#4C7A6B', '#B58A35', '#5C6E94'][$r(0, 3)] . "'/>";
            }
            $o .= "<path d='{$dark}' fill='#000' opacity='.3'/><path d='{$win}' fill='#F2C14E'/>";
            $win = $dark = '';
        }
    }
    return $o;
}

/** The precinct, or what the city is known for. */
function racket_spot(string $what, array $q, int $seed): string
{
    [$x, $y] = racket_at($q, 0.5, 0.5);
    $r = art_random($seed);
    $r(0, 1);
    $ground = racket_poly($q);
    $base = "<path d='{$ground}' fill='" . (['precinct' => '#232A36', 'park' => '#26372A', 'harbour' => '#16303B', 'track' => '#2F3D28'][$what] ?? '#2B2928') . "'/>";
    $trees = function (int $n) use ($q, $r): string {
        $o = '';
        $at = [];
        for ($i = 0; $i < $n; $i++) {
            $at[] = racket_at($q, $r(8, 92) / 100, $r(12, 78) / 100);
        }
        usort($at, fn (array $a, array $b): int => $a[1] <=> $b[1]);
        foreach ($at as [$tx, $ty]) {
            $s = $r(8, 14);
            $o .= "<ellipse cx='{$tx}' cy='" . ($ty + 2) . "' rx='{$s}' ry='" . intdiv($s, 2) . "' opacity='.35'/><circle cx='{$tx}' cy='" . ($ty - $s) . "' r='{$s}' fill='" . ['#3F5E42', '#4B6B45', '#35523E'][$r(0, 2)] . "'/><circle cx='" . ($tx - 3) . "' cy='" . ($ty - $s - 3) . "' r='" . intdiv($s, 2) . "' fill='#6E8E5C' opacity='.5'/>";
        }
        return $o;
    };
    return $base . "<g transform='translate({$x} {$y})'>" . match ($what) {
        'precinct' => "<path d='M-72 34h144V-30H-72z' fill='#3B4557'/><path d='M-72-30L-58-56H86L72-30z' fill='#546179'/><path d='M-24 34h48V-52h-48z' fill='#465269'/><path d='M-24-52L0-74 24-52z' fill='#66758F'/><path d='M-9 34h18V6H-9z' fill='#11151C'/><path d='M-62 20h14V2h-14zM-42 20h14V2h-14zM30 20h14V2H30zM50 20h14V2H50zM-62-6h14v-14h-14zM-42-6h14v-14h-14zM30-6h14v-14H30zM50-6h14v-14H50z' fill='#F2D98A'/><circle cx='-17' cy='4' r='5' fill='#6FA8FF'/><circle cx='17' cy='4' r='5' fill='#6FA8FF'/><path d='M-4-34h8v12h-8z' fill='#F2D98A'/>"
            . "<g transform='translate(-52 50)'><path d='M-18 6h36v-8l-7-1-5-8H-8l-4 8-6 1z' fill='#1B2230'/><circle cx='-9' cy='6' r='4' fill='#0A0A0C'/><circle cx='9' cy='6' r='4' fill='#0A0A0C'/><path d='M-3-14h6v3h-6z' fill='#6FA8FF'/></g>",
        'station' => "<path d='M-92 26H92V-16H-92z' fill='#4A3A33'/><path d='M-92-16q92-62 184 0z' fill='#6B8084' opacity='.85'/><path d='M-60-30V-16M-30-40V-16M0-44V-16M30-40V-16M60-30V-16' stroke='#2B3336' stroke-width='3'/><path d='M-20 26V-34h40V26z' fill='#5E4A40'/><path d='M-20-34L0-52l20 18z' fill='#7C6354'/><circle cy='-20' r='10' fill='#F4EBD0'/><path d='M0-20v-6M0-20h5' stroke='#1A1614' stroke-width='2'/><path d='M-80 16h10V-4h-10zM-60 16h10V-4h-10zM-40 16h10V-4h-10zM30 16h10V-4H30zM50 16h10V-4H50zM70 16h10V-4H70z' fill='#F2C14E'/><path d='M-108 44H108M-108 52H108' stroke='#7D7468' stroke-width='2'/><path d='M-70 50h120l10-8v-10H-70z' fill='#2E3F4E'/><path d='M-62 42h14v-7h-14zM-42 42h14v-7h-14zM-22 42h14v-7h-14zM-2 42h14v-7H-2zM18 42h14v-7H18z' fill='#F2D98A'/>",
        'harbour' => "<path d='M-90-34q20-8 40 0t40 0 40 0 40 0M-94-6q20-8 40 0t40 0 40 0 40 0M-88 24q20-8 40 0t40 0 40 0 40 0' fill='none' stroke='#5A8FA0' stroke-width='2.500' opacity='.6'/><path d='M-66 26H54L40 46H-54z' fill='#6A3D33'/><path d='M-34 26V4h44v22z' fill='#B7AB93'/><path d='M-10 4v-24h12V4z' fill='#8C3B34'/><path d='M-28 18h8v-7h-8zM-14 18h8v-7h-8zM0 18h8v-7H0z' fill='#F2C14E'/><path d='M62 34V-58M62-58L10-40M62-58l26 14M62-46h-34' stroke='#A38642' stroke-width='5' fill='none'/><path d='M22-44v26' stroke='#A38642' stroke-width='2'/><path d='M14-18h16V-6H14z' fill='#7B5A36'/>",
        'market' => "<path d='M-86 34H86V0H-86z' fill='#4E4238'/><path d='M-86 0l22-34h128L86 0z' fill='#6F8076'/><path d='M-64-34h128l-14-14h-100z' fill='#8FA296'/><path d='M-60-6l14-24M-20-6l5-24M20-6l-5-24M60-6L46-30' stroke='#3C4741' stroke-width='3'/><path d='M-76 34V12h20v22zM-46 34V12h20v22zM26 34V12h20v22zM56 34V12h20v22z' fill='#F2C14E'/><path d='M-14 34V6h28v28z' fill='#1B1714'/><path d='M-70 52h26v-10h-26zM-30 52H-4v-10h-26zM12 52h26v-10H12zM50 52h26v-10H50z' fill='#7B5A36'/><path d='M-72 42h30l-4-8h-22zM10 42h30l-4-8H14z' fill='#9C4A3C'/><path d='M-32 42H-2l-4-8h-22zM48 42h30l-4-8H52z' fill='#4C7A6B'/>",
        'gasworks' => "<g fill='none' stroke='#8D7A62' stroke-width='3'><ellipse cx='-38' cy='26' rx='48' ry='16' fill='#4A4038'/><path d='M-86 26V-40M-62 38V-28M-38 42V-24M-14 38V-28M10 26V-40'/><ellipse cx='-38' cy='-40' rx='48' ry='16'/></g><path d='M-80 26V-10a42 13 0 0184 0V26a42 13 0 01-84 0z' fill='#6B4F3F'/><ellipse cx='-38' cy='-10' rx='42' ry='13' fill='#8A6A54'/><path d='M34 40h54V4H34z' fill='#4B332C'/><path d='M34 4l18-14V4l18-14V4l18-14V4z' fill='#6A4A3E'/><path d='M74-6l3-62h10l3 62z' fill='#5E4438'/><path d='M82-70q14-16 2-30t18-24' stroke='#fff' stroke-width='10' fill='none' stroke-linecap='round' opacity='.1'/><path d='M42 32h9V18h-9zM58 32h9V18h-9z' fill='#F2C14E'/>",
        'park' => "<path d='M-96 30Q-20 10 6-10T96-36' stroke='#8A7A5C' stroke-width='9' fill='none' opacity='.7'/><ellipse cx='-30' cy='-22' rx='34' ry='14' fill='#2F5A6B'/><path d='M-44-24h12M-30-18h16' stroke='#8FC0CC' stroke-width='2' opacity='.7'/><path d='M30 30h44V14H30z' fill='#CFC4A8'/><path d='M26 14l26-18 26 18z' fill='#9C4A3C'/><path d='M34 30V14M44 30V14M60 30V14M70 30V14' stroke='#6B6250' stroke-width='3'/>",
        'cathedral' => "<path d='M-40 40H84V-2H-40z' fill='#5A5650'/><path d='M-40-2l16-24H84V-2z' fill='#77716A'/><path d='M-80 40h42V-46h-42z' fill='#67625B'/><path d='M-80-46l21-54 21 54z' fill='#8A847B'/><path d='M-59-100v-14M-64-108h10' stroke='#C9BE9F' stroke-width='3'/><circle cx='-59' cy='-20' r='11' fill='#F2C14E'/><path d='M-59-31v22M-70-20h22' stroke='#67625B' stroke-width='2'/><path d='M-68 40V20q9-14 18 0v20z' fill='#1D1916'/><path d='M-24 28V10q6-9 12 0v18zM2 28V10q6-9 12 0v18zM28 28V10q6-9 12 0v18zM54 28V10q6-9 12 0v18z' fill='#E08A4A'/>",
        'track' => "<ellipse rx='94' ry='54' cy='4' fill='#8C7350'/><ellipse rx='66' ry='32' cy='4' fill='#3D5536'/><ellipse rx='80' ry='43' cy='4' fill='none' stroke='#E8DFC9' stroke-width='1.500' stroke-dasharray='5 7' opacity='.7'/><path d='M-60-52H60v-22H-60z' fill='#4B4038'/><path d='M-68-74H68l-8-14H-60z' fill='#9C4A3C'/><path d='M-52-54h8v-10h-8zM-32-54h8v-10h-8zM-12-54h8v-10h-8zM8-54h8v-10H8zM28-54h8v-10h-8zM44-54h8v-10h-8z' fill='#F2C14E'/><g fill='#2B1D16'><ellipse cx='30' cy='44' rx='8' ry='3.500'/><path d='M36 42l6-7 3 3-4 7zM23 45l-2 8M27 46l-3 8M33 46l3 8M36 45l4 6' stroke='#2B1D16' stroke-width='2'/><circle cx='29' cy='37' r='3' fill='#E3B53A'/></g><g transform='translate(-34 6)' fill='#5B4636'><ellipse cx='30' cy='44' rx='8' ry='3.500'/><path d='M36 42l6-7 3 3-4 7zM23 45l-2 8M27 46l-3 8M33 46l3 8M36 45l4 6' stroke='#5B4636' stroke-width='2'/><circle cx='29' cy='37' r='3' fill='#B9544C'/></g>",
    } . '</g>' . ($what === 'park' ? $trees(15) : '');
}

/**
 * The whole map. $show is [cell => ['flag' => a key of MCC_MAP_FLAGS, 'holder' => short words, 'icon' => of the racket or '', 'fill' => 0 to 100 or null,
 * 'marks' => ['lean', 'word', 'raid', 'shut', 'post'], 'says' => what a screen reader says, 'on' => is it the one picked]].
 */
function racket_map(int $city, array $show, ?string $phase = null): string
{
    $town = racket_city($city);
    $corners = racket_corners($city);
    $phase ??= art_phase();
    $lit = ['dawn' => 24, 'day' => 7, 'dusk' => 42, 'night' => 50][$phase];
    $street = ['dawn' => '#1D1C24', 'day' => '#26262A', 'dusk' => '#1C1920', 'night' => '#131318'][$phase];
    $r = art_random($city * 91 + 13);
    $r(0, 1);
    [$w, $h] = [MCC_BLOCKS_W, MCC_BLOCKS_H];
    $o = "<svg class='blocks-map' viewBox='0 0 {$w} {$h}' role='group' aria-label='The blocks of " . e(city_name($city)) . "'><rect width='{$w}' height='{$h}' fill='{$street}'/>";
    $lines = $lamps = '';                            // the middle of the road, and the lamps along it
    for ($y = 0; $y <= 4; $y++) {
        for ($x = 0; $x < 3; $x++) {
            [$p, $q] = [$corners[$y][$x], $corners[$y][$x + 1]];
            $lines .= "M{$p[0]} {$p[1]}L{$q[0]} {$q[1]}";
            foreach ([0.25, 0.75] as $f) {
                $lamps .= 'M' . (int)($p[0] + ($q[0] - $p[0]) * $f) . ' ' . (int)($p[1] + ($q[1] - $p[1]) * $f + 7) . 'h.1';
            }
        }
    }
    for ($x = 1; $x <= 2; $x++) {
        for ($y = 0; $y < 4; $y++) {
            $lines .= "M{$corners[$y][$x][0]} {$corners[$y][$x][1]}L{$corners[$y + 1][$x][0]} {$corners[$y + 1][$x][1]}";
        }
    }
    $o .= "<path d='{$lines}' stroke='#D9C69A' stroke-width='1.500' stroke-dasharray='9 11' opacity='.28' fill='none'/><path d='{$lamps}' stroke='#FFE08A' stroke-width='26' stroke-linecap='round' opacity='.09'/>";
    $plates = '';                                    // drawn last, so that no roof ever covers a name
    foreach (range(1, 12) as $cell) {
        $q = racket_quad($corners, $cell);
        if (isset($town['spots'][$cell])) {
            $what = $town['spots'][$cell];
            $o .= "<g class='spot'>" . racket_spot($what, $q, $city * 7 + $cell);
            [$x, $y] = racket_at($q, 0.5, 1);
            $o .= '</g>';
            $plates .= "<text class='sp' x='{$x}' y='" . ($y - 8) . "' text-anchor='middle'>" . ($what === 'precinct' ? 'The precinct' : MCC_MAP_SPOTS[$what]) . '</text>';
            continue;
        }
        $b = $town['blocks'][$cell];
        $s = $show[$cell];
        [$ground, $edge, $flag] = MCC_MAP_FLAGS[$s['flag']];
        $d = racket_poly($q);
        [$x, $y] = racket_at($q, 0.5, 1);
        [$fx, $fy] = racket_at($q, 0.04, 0.84);
        $o .= "<a href='turf.php?block={$b['id']}#block' class='bk f-{$s['flag']}" . ($s['on'] ? ' on' : '') . "' data-block='{$b['id']}'" . ($s['on'] ? " aria-current='true'" : '') . " aria-label='" . e($s['says']) . "'><path class='lot' d='{$d}' fill='{$ground}' stroke='{$edge}'/>"
            . racket_buildings($b, $q, in_array('shut', $s['marks'], true) ? 2 : $lit);
        if ($s['flag'] !== 'mob0' && $s['flag'] !== 'mob1') {
            $o .= "<path d='M{$fx} {$fy}v-92' stroke='#0B0B0D' stroke-width='7'/><path d='M{$fx} {$fy}v-92' stroke='#D9D2C0' stroke-width='3'/><path d='M" . ($fx + 2) . ' ' . ($fy - 92) . "h38l-9 12 9 12h-38z' fill='{$flag}' stroke='#0B0B0D' stroke-width='2'/>";
        }
        if (in_array('post', $s['marks'], true)) {
            [$px, $py] = racket_at($q, 0.9, 0.87);
            $o .= "<g transform='translate({$px} {$py})'>" . street_person('#C79A55', 'trilby', '', 0.42) . '</g>';
        }
        // the plate: what it is called, and whose it is
        $wide = 184;
        $px = max(6, min($w - $wide - 6, $x - intdiv($wide, 2)));
        $py = min($h - 56, $y - 44);
        $o .= '</a>';
        $plates .= "<a href='turf.php?block={$b['id']}#block' class='bk f-{$s['flag']}" . ($s['on'] ? ' on' : '') . "' data-block='{$b['id']}' tabindex='-1' aria-hidden='true'><g class='plate'><rect x='{$px}' y='{$py}' width='{$wide}' height='54' rx='5' fill='#0B0B0D' stroke='{$edge}' stroke-width='1.500'/><text class='bn' x='" . ($px + 10) . "' y='" . ($py + 23) . "'>" . e($b['name']) . "</text><text class='bh' x='" . ($px + 10) . "' y='" . ($py + 43) . "' fill='{$flag}'>" . $s['holder'] . '</text>';
        if ($s['icon'] !== '') {
            $plates .= "<g transform='translate(" . ($px + $wide - 34) . ' ' . ($py + 8) . ") scale(1.050)' fill='none' stroke='{$flag}' stroke-width='1.900' stroke-linecap='round' stroke-linejoin='round'><path d='" . MCC_ICONS[$s['icon']] . "'/></g>";
        }
        if ($s['fill'] !== null) {
            $plates .= "<rect x='{$px}' y='" . ($py + 49) . "' width='{$wide}' height='5' fill='#2E2E33'/><rect x='{$px}' y='" . ($py + 49) . "' width='" . (int)round($wide * $s['fill'] / 100) . "' height='5' fill='{$edge}'/>";
        }
        $plates .= '</g>';
        $mx = $px + $wide - 14;
        foreach (['lean' => ['#C4433B', MCC_ICONS['swords']], 'raid' => ['#3565B8', MCC_ICONS['alert']], 'word' => ['#E3B53A', MCC_ICONS['chat']]] as $mark => [$fill, $path]) {
            if (in_array($mark, $s['marks'], true)) {
                $plates .= "<g class='mk mk-{$mark}' transform='translate({$mx} " . ($py - 14) . ")'><circle class='ring' r='21' fill='none' stroke='{$fill}' stroke-width='3'/><circle r='19' fill='{$fill}' stroke='#0B0B0D' stroke-width='2.500'/><g transform='translate(-12 -12)' fill='none' stroke='" . ($mark === 'word' ? '#181204' : '#fff') . "' stroke-width='2.200' stroke-linecap='round' stroke-linejoin='round'><path d='{$path}'/></g></g>";
                $mx -= 46;
            }
        }
        $plates .= '</a>';
    }
    // a little traffic, standing at the lights
    foreach ([[$r(0, 2), $r(1, 3), '#54303A'], [$r(0, 2), $r(1, 3), '#2E3F4E']] as [$x, $y, $paint]) {
        [$p, $q] = [$corners[$y][$x], $corners[$y][$x + 1]];
        [$cx, $cy] = [intdiv($p[0] + 2 * $q[0], 3), intdiv($p[1] + 2 * $q[1], 3) + 8];
        $o .= "<g transform='translate({$cx} {$cy}) scale(.3)' opacity='.95'><path d='M-70-20q2-16 18-17l18-20h46l16 20h24q12 2 13 20v8H-70z' fill='{$paint}'/><path d='M-28-53h16v15h-29zM-7-53h15l12 15H-7z' fill='#9DB4BC'/><circle cx='-42' cy='-9' r='12' fill='#0A0A0C'/><circle cx='38' cy='-9' r='12' fill='#0A0A0C'/><path d='M62-32h8v9h-8z' fill='#FFE08A'/></g>";
    }
    return $o . $plates . '</svg>';
}
