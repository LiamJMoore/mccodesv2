<?php
declare(strict_types=1);

/**
 * LMCodes: the plan of a precinct, drawn as somebody would who had been up on a roof with a pencil: the roofs from above, the
 * streets between them, the river across the middle, and the ten places that matter standing up off the paper. Whoever holds a place has
 * a flag on it: a pennant for your side, a forked one for theirs, so it is never told by colour alone. A ring is ground you have named.
 */
const MCC_SIEGE_W = 720;
const MCC_SIEGE_H = 760;
const MCC_SIEGE_FLAGS = ['us' => ['#E3B53A', 'M0 0L40 11 0 22z'], 'them' => ['#6FB4C8', 'M0 0H42L30 11 42 22H0z'], '' => ['#8A857A', '']];

/** The places, each drawn round its own middle, about 116 wide and 84 high, with the ground at y 34. */
function siege_vignette(string $kind): string
{
    [$dk, $wall, $roof, $edge, $lit] = ['#1E1C1A', '#4B4038', '#6E5D4E', '#8D7A66', '#F2CF6B'];
    $r = fn (float $x, float $y, float $w, float $h, string $f): string => "<path d='M{$x} {$y}h{$w}v{$h}h-{$w}z' fill='{$f}'/>";
    $win = fn (string $at, string $f = '#F2CF6B', float $w = 7, float $h = 9): string => "<path d='" . preg_replace('/(-?\d+),(-?\d+) ?/', "M$1 $2h{$w}v{$h}h-{$w}z", $at) . "' fill='{$f}'/>";
    return match ($kind) {
        'bridge' => px_path('M-64 -8H64V6H52C46 -2 30 -2 24 12H8C2 -4 -2 -4 -8 12H-24C-30 -2 -46 -2 -52 6H-64z', $roof) . px_line('M-64 -14H64', $edge, 4) . px_line('M-50 -14V-32M50 -14V-32M0 -14V-38', $edge, 4) . px_path('M-55 -40h10v9h-10zM45 -40h10v9h-10zM-5 -47h10v10h-10z', $lit) . px_line('M-40 24h22M12 28h30', '#4E7480', 3),
        'roof' => px_path('M-58 34V-8L-30 -30 -4 -8V34z', $wall) . px_path('M-4 34V-20L26 -44 58 -20V34z', '#584A3F') . px_line('M-62 -5L-30 -31 0 -6M-8 -17L26 -45 62 -17', $edge, 6) . $r(-48, -40, 11, 22, $dk) . $r(38, -56, 12, 28, $dk) . $r(35, -59, 18, 5, $edge) . $win('-38,2 -22,2 8,-6 24,-6 40,-6 24,14') . px_line('M8 -30L-20 -22', '#D8D2C2', 2),
        'depot' => px_path('M-60 34V-20L-40 -36V-20L-20 -36V-20L0 -36V-20L20 -36V-20L40 -36V-20L60 -36V34z', $wall) . $r(-60, -18, 120, 5, $edge) . $r(-46, -6, 40, 40, $dk) . $r(6, -6, 40, 40, $dk) . px_path('M-42 32V4q0 -6 6 -6h20q6 0 6 6v28z', '#8E3B34') . $win('-37,4 -28,4 -19,4', $lit, 6, 9) . "<circle cx='-26' cy='22' r='3.5' fill='{$lit}'/>" . px_line('M12 34L24 2M40 34L28 2', '#5E574C', 2),
        'pub' => $r(-46, -26, 92, 60, $wall) . px_path('M-52 -26L-38 -46H38L52 -26z', $roof) . $r(-46, -2, 92, 5, $edge) . $r(-8, 8, 16, 26, $dk) . $win('-38,-18 -16,-18 8,-18 30,-18', '#8A7A4C') . $win('-38,8 14,8', $lit, 24, 16) . px_line('M-26 8V24M26 8V24', $wall, 3) . px_line('M46 -20H62', $edge, 3) . $r(52, -18, 18, 20, '#8E3B34') . "<circle cx='61' cy='-8' r='5' fill='{$lit}'/>",
        'church' => $r(-14, -20, 66, 54, $wall) . px_path('M-18 -18L-6 -36H44L56 -18z', $roof) . $r(-46, -34, 32, 68, '#584A3F') . px_path('M-50 -34L-30 -72 -10 -34z', $roof) . px_line('M-30 -72V-86M-36 -80H-24', $edge, 3) . "<circle cx='-30' cy='-18' r='8' fill='{$lit}'/>" . px_line('M-30 -23V-18L-26 -16', $dk, 2) . px_path('M-38 34V16q8 -12 16 0V34zM0 14V-4q5 -8 10 0V14zM20 14V-4q5 -8 10 0V14zM38 14V-4q5 -8 10 0V14z', $dk) . px_path('M2 12V-3q3 -5 6 0V12zM22 12V-3q3 -5 6 0V12z', '#B98A22'),
        'market' => px_path('M-60 -10Q0 -62 60 -10z', $roof) . px_line('M-40 -14V-24M-20 -14V-34M0 -14V-37M20 -14V-34M40 -14V-24', $wall, 4) . $r(-60, -12, 120, 7, $edge) . $r(-56, -5, 112, 39, $dk) . px_line('M-54 -5V34M-18 -5V34M18 -5V34M54 -5V34', $wall, 6) . px_path('M-50 12h28v5h-28zM-14 12h28v5h-28zM22 12h28v5h-28z', '#8E3B34') . $win('-46,18 -38,18 -8,18 2,18 26,18 36,18', '#6E8A5A', 7, 6) . "<circle cx='-36' cy='2' r='4' fill='{$lit}'/><circle cx='0' cy='2' r='4' fill='{$lit}'/><circle cx='36' cy='2' r='4' fill='{$lit}'/>",
        'stairs' => $r(-50, -58, 100, 92, $wall) . $r(-54, -62, 108, 7, $edge) . $win('-42,-48 -42,-24 -42,2 34,-48 34,-24 34,2') . $r(-24, -50, 48, 84, $dk) . px_line('M-20 32L18 14M18 12L-18 -8M-18 -10L18 -30M18 -32L-14 -48', $edge, 6) . px_line('M-22 14H22M-22 -9H22M-22 -31H22', $roof, 3),
        'yard' => $r(-62, 2, 124, 32, '#2C2A29') . px_path('M-54 34L-30 -18 -8 20 10 -30 44 34z', '#0C0C0D') . px_path('M-30 -18L-22 0 -34 6zM10 -30L20 -10 4 -4z', '#3A3A3E') . px_line('M-62 34V-2M62 34V-2M-62 2H-40M44 2H62', $roof, 4) . px_line('M30 34V-46H-2M30 -46L46 -30', $edge, 4) . px_line('M2 -46V-34', '#D8D2C2', 2) . px_path('M-5 -34H9L5 -24H-1z', $roof),
        'station' => $r(-20, -40, 40, 74, '#2F4C66') . $r(-24, -46, 48, 8, '#46688A') . $r(-14, 2, 12, 28, '#263E54') . $r(2, 2, 12, 28, '#263E54') . $win('-14,-24 3,-24', $lit, 11, 16) . px_path('M-6 -46V-56h12v10z', '#9DC3E6') . px_line('M44 34V-28M36 -28H52', $edge, 4) . px_path('M37 -42h14l-3 12h-8z', $lit),
        'signal' => px_line('M-24 34V-6M24 34V-6M-24 34L24 -2M24 34L-24 -2', $edge, 4) . $r(-40, -40, 80, 34, $wall) . px_path('M-48 -38L-34 -54H34L48 -38z', $roof) . $win('-34,-32 -16,-32 2,-32 20,-32', $lit, 14, 16) . px_line('M40 -6L56 34M46 8H52M50 18H57', $roof, 3) . px_line('M-58 34V-44M-58 -40H-44', '#D8D2C2', 3) . px_path('M-56 -45h20v8h-20z', '#C24B42'),
        'chemist' => $r(-44, -38, 88, 72, $wall) . $r(-48, -44, 96, 8, $edge) . $r(-44, -8, 88, 8, '#3F6652') . $win('-36,-30 -4,-30 28,-30', '#8A7A4C') . $win('-38,4 8,4', $lit, 30, 22) . $r(-6, 4, 12, 30, $dk) . px_path('M-28 26V18q-4 -4 0 -8h7q4 4 0 8v8z', '#3E8C6A') . px_path('M16 26V18q-4 -4 0 -8h7q4 4 0 8v8z', '#8E3B34') . px_path('M52 -36h7v7h7v7h-7v7h-7v-7h-7v-7h7z', '#8FE0B5'),
        'garage' => $r(-58, -22, 116, 56, $wall) . px_path('M-62 -22H62L54 -34H-54z', $roof) . $r(-50, -8, 100, 42, $dk) . px_path('M-40 28V16l8 -4 8 -12h30l9 12 11 4v12z', '#2E3B4A') . $win('-21,3 -4,3', '#9DC3E6', 14, 8) . "<circle cx='-25' cy='28' r='7' fill='#0C0C0D'/><circle cx='12' cy='28' r='7' fill='#0C0C0D'/><circle cx='-38' cy='19' r='3.5' fill='{$lit}'/>" . px_path('M34 2h12v32h-12z', '#8E3B34') . "<circle cx='40' cy='-2' r='7' fill='{$lit}'/>",
        'gasworks' => px_path('M-58 34V-26Q-26 -44 6 -26V34z', '#3F4A50') . px_path('M-58 -26Q-26 -44 6 -26 -26 -12 -58 -26z', '#5E6D74') . px_line('M-58 34V-46M-26 34V-52M6 34V-46M-58 -46Q-26 -58 6 -46M-58 -10Q-26 4 6 -10M-58 12Q-26 26 6 12', '#8FA0A8', 3) . $r(20, -2, 40, 36, $wall) . $r(40, -58, 12, 56, $roof) . px_line('M46 -64q8 -8 2 -16', '#5A5A60', 5),
        default => px_path('M-52 -14H52V34H-52z', $wall) . px_path('M-40 -14H40L48 -4H-48z', $edge) . px_path('M-46 2H46L52 12H-52z', $roof) . px_path('M-50 18H50L56 28H-56z', '#4E443B') . px_line('M-44 -14V-40M44 -14V-40', $edge, 4) . px_path('M-49 -50h10v11h-10zM39 -50h10v11h-10z', $lit) . px_path('M-26 38Q0 52 30 38L22 50H-18z', '#8E3B34') . px_line('M2 38V20', '#D8D2C2', 2),
    };
}

/** The roofs, streets and water under it all, the same every time for the same precinct. */
function siege_paper(array $ground): string
{
    $p = $ground['places'];
    $lines = [];
    $d = '';
    foreach ($p as $k => $x) {
        foreach ($x['near'] as $n) {
            if ($k < $n) {
                $lines[] = [$x['x'], $x['y'], $p[$n]['x'], $p[$n]['y']];
                $d .= "M{$x['x']} {$x['y']}L{$p[$n]['x']} {$p[$n]['y']}";
            }
        }
    }
    foreach ($p as $x) {                                 // and out of the picture at the edges
        $x['x'] < 160 && $d .= "M{$x['x']} {$x['y']}H-10";
        $x['x'] > 570 && $d .= "M{$x['x']} {$x['y']}H730";
    }
    $off = function (float $x, float $y) use ($lines): float {
        $best = 999.0;
        foreach ($lines as [$a, $b, $c, $e]) {
            $t = max(0, min(1, (($x - $a) * ($c - $a) + ($y - $b) * ($e - $b)) / max(1, ($c - $a) ** 2 + ($e - $b) ** 2)));
            $best = min($best, hypot($x - $a - $t * ($c - $a), $y - $b - $t * ($e - $b)));
        }
        return $best;
    };
    $r = art_random($ground['id'] * 97 + 5);
    $r(0, 1);
    $light = $dark = $stack = '';
    for ($y = 18; $y < MCC_SIEGE_H; $y += 38) {
        for ($x = 20 + $r(-8, 8); $x < MCC_SIEGE_W; $x += 46) {
            if (abs($y - 456) < 56 || $off($x, $y) < 36) {
                continue;
            }
            foreach ($p as $q) {
                if (abs($q['x'] - $x) < 84 && $y - $q['y'] > -76 && $y - $q['y'] < 82) {
                    continue 2;
                }
            }
            [$w, $h] = [$r(30, 40), $r(12, 15)];
            [$l, $t] = [(int)($x - $w / 2), $y - $h];
            $light .= "M{$l} {$t}h{$w}v{$h}h-{$w}z";
            $dark .= "M{$l} {$y}h{$w}v{$h}h-{$w}z";
            $r(0, 2) === 0 && $stack .= 'M' . ($l + $r(4, 22)) . ' ' . ($t + 3) . 'h6v7h-6z';
        }
    }
    return "<rect width='720' height='760' fill='#141518'/>" . px_path($light, '#2B2A2A') . px_path($dark, '#201F20') . px_path($stack, '#4A4038')
        . px_path('M-5 418C120 404 230 432 360 424S600 404 725 420V488C600 476 480 500 360 492S120 478 -5 494z', '#1B333C') . px_line('M-5 418C120 404 230 432 360 424S600 404 725 420M-5 494C120 478 230 484 360 492S600 476 725 488', '#3E3A33', 5)
        . px_line('M20 446h46M196 440h40M214 466h30M452 452h52M470 474h26M660 462h40M262 478h30', '#2F5561', 3)
        . px_line($d, '#0E0E10', 30) . px_line($d, '#34343A', 24) . px_line($d, '#4A4A50', 2, "stroke-dasharray='9 13'");
}

/**
 * The plan. $show: place => ['flag' => 'us', 'them' or '', 'ours' => we named it, 'theirs' => they did, 'men' => ours there, 'foes' => theirs, or null if not known,
 * 'mark' => 'burned', 'plaque' or '', 'wall' => a barricade of ours]. $link gives the address of a place, $on the one that is open.
 */
function siege_map(array $ground, array $show, string $on, callable $link): string
{
    $o = '';
    foreach ($ground['places'] as $k => $p) {
        $s = $show[$k] + ['flag' => '', 'ours' => false, 'theirs' => false, 'men' => 0, 'foes' => null, 'mark' => '', 'wall' => false];
        [$x, $y] = [$p['x'], $p['y']];
        $say = $p['title'] . ', ' . ['us' => 'yours', 'them' => 'theirs', '' => 'nobody\'s'][$s['flag']] . ($s['ours'] ? ', a place you named' : '') . ($s['theirs'] ? ', a place they named' : '') . ($s['men'] > 0 ? ", {$s['men']} of yours there" : '') . ($s['foes'] ? ", {$s['foes']} of theirs" : '');
        $o .= "<a href='" . e($link($k)) . "' class='pl" . ($k === $on ? ' on' : '') . "' aria-label=\"" . e($say) . "\"" . ($k === $on ? " aria-current='true'" : '') . "><g transform='translate({$x} {$y})'><ellipse class='rg' cy='22' rx='80' ry='40' fill='#1A1A1D' stroke='" . ($k === $on ? '#F1EDE2' : ($s['ours'] ? '#E3B53A' : '#3B3A3C')) . "' stroke-width='" . ($k === $on ? 5 : ($s['ours'] ? 4 : 2)) . "'/>";
        $o .= ($s['theirs'] ? "<ellipse cy='22' rx='70' ry='32' fill='none' stroke='#6FB4C8' stroke-width='3' stroke-dasharray='10 7'/>" : '') . siege_vignette($k);
        if ($s['mark'] === 'burned') {
            $o .= px_path('M4 -66H66V10L56 -2 48 12 38 -8 28 8 20 -12 10 2 2 -22z', '#151518') . px_line('M2 -22L10 2 20 -12 28 8 38 -8 48 12 56 -2', '#C8592B', 3) . px_line('M22 -20q-10 -10 0 -18t0 -18M40 -18q8 -9 0 -16t2 -14', '#55555B', 5);
        } elseif ($s['mark'] === 'plaque') {
            $o .= px_path('M34 14h24v15h-24z', '#C9A24A') . px_line('M39 19h14M39 24h10', '#4A3A10', 2);
        }
        $o .= $s['wall'] ? px_path('M-66 20h18v14h-18zM-46 20h18v14h-18zM-56 7h18v12h-18z', '#8D6B3E') . px_line('M-66 27h38M-56 13h18', '#4F3B20', 2) : '';
        if ($s['flag'] !== '') {
            [$c, $d] = MCC_SIEGE_FLAGS[$s['flag']];
            $o .= px_line('M-62 36V-54', '#D8D2C2', 4) . "<g transform='translate(-60 -54)'>" . px_path($d, $c, "stroke='#0B0B0D' stroke-width='2'") . '</g>';
        }
        $o .= "<text class='nm' y='66' text-anchor='middle'>" . e(siege_short($p['title'])) . '</text>';
        foreach ([['men', '#E3B53A', 36], ['foes', '#6FB4C8', 58]] as [$who, $c, $at]) {
            if ((int)$s[$who] > 0) {
                $dx = $who === 'foes' && (int)$s['men'] === 0 ? 47 : ($who === 'men' && (int)$s['foes'] === 0 ? 47 : ($who === 'men' ? 30 : 66));
                $o .= "<g transform='translate({$dx} -46)'><rect x='-17' y='-15' width='34' height='30' rx='" . ($who === 'men' ? 15 : 3) . "' fill='{$c}' stroke='#0B0B0D' stroke-width='3'/><text class='ct' y='8' text-anchor='middle'>{$s[$who]}</text></g>";
            }
        }
        $o .= '</g></a>';
    }
    return "<svg class='plan' viewBox='0 0 " . MCC_SIEGE_W . ' ' . MCC_SIEGE_H . "' role='group' aria-label='The plan of " . e($ground['name']) . "'>" . siege_paper($ground) . $o . '</svg>';
}

/** A title short enough to go under its drawing on a telephone. */
function siege_short(string $title): string
{
    $t = str_starts_with($title, 'The ') ? ucfirst(substr($title, 4)) : $title;
    return strlen($t) > 17 ? preg_replace('/ (by|and|of) .*$/', '', $t) : $t;
}

/** Who had a place, round by round, as a strip: 'a', 'b' or ''. $us is the side that is yours. */
function siege_strip(array $hist, string $us): string
{
    $o = '';
    foreach ($hist as $i => $side) {
        $x = $i * 26;
        $o .= $side === '' ? "<path d='M{$x} 9h22' stroke='#5A564E' stroke-width='2'/>" : ($side === $us ? "<path d='M{$x} 0h22v18h-22z' fill='#E3B53A'/>" : "<path d='M{$x} 0h22l-6 9 6 9h-22z' fill='#6FB4C8'/>");
    }
    return "<svg class='strip' viewBox='0 0 " . (26 * MCC_SIEGE_ROUNDS - 4) . " 18' width='" . (26 * MCC_SIEGE_ROUNDS - 4) . "' height='18' aria-hidden='true'>{$o}</svg>";
}
