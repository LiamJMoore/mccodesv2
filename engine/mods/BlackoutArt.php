<?php
declare(strict_types=1);

/**
 * LMCodes: the city from above on the night the lights go out (blackout.php), and the two keepsakes. Drawn here, from numbers:
 * nine districts on ground that runs away from you, some sixty lamps in each, and as many of them lit as the district is.
 */
const MCC_BO_MAP = [900, 690];
const MCC_BO_NODES = [[[150, 96], [345, 88], [562, 92], [776, 104]], [[104, 246], [328, 236], [574, 246], [820, 236]], [[62, 430], [302, 424], [596, 434], [866, 422]], [[10, 672], [288, 678], [612, 676], [908, 670]]];

/** A spot in a district: $u from its left to its right, $v from its far side to its near one, both 0 to 1. */
function blackout_at(int $place, float $u, float $v): array
{
    [$r, $c] = [intdiv($place, 3), $place % 3];
    [$a, $b, $d, $e] = [MCC_BO_NODES[$r][$c], MCC_BO_NODES[$r][$c + 1], MCC_BO_NODES[$r + 1][$c], MCC_BO_NODES[$r + 1][$c + 1]];
    $x = fn (int $i): float => ($a[$i] * (1 - $u) + $b[$i] * $u) * (1 - $v) + ($d[$i] * (1 - $u) + $e[$i] * $u) * $v;
    return [(int)round($x(0)), (int)round($x(1))];
}

/** The lamps of a district, in the order they are lit: [[x, y], ...]. They stand along the streets between the blocks. */
function blackout_lamps(int $night, int $place): array
{
    $out = [];
    foreach ([0.05, 0.36, 0.67, 0.96] as $v) {
        for ($i = 0; $i < 9; $i++) {
            $out[] = blackout_at($place, 0.05 + $i * 0.113, $v);
        }
    }
    foreach ([0.05, 0.28, 0.51, 0.74, 0.96] as $u) {
        foreach ([0.2, 0.51, 0.82] as $v) {
            $out[] = blackout_at($place, $u, $v);
        }
    }
    $r = art_random($night * 31 + $place * 7 + 2);
    for ($i = count($out) - 1; $i > 0; $i--) {
        $j = $r(0, $i);
        [$out[$i], $out[$j]] = [$out[$j], $out[$i]];
    }
    return $out;
}

function blackout_dots(array $at): string
{
    return implode('', array_map(fn (array $p): string => "M{$p[0]} {$p[1]}h0", $at));
}

/** What stands in each district that stands nowhere else, about 90 wide with its foot at nought. $w wall, $f roof, $g glass. */
function blackout_landmark(int $place, string $w, string $f, string $g): string
{
    return match ($place) {
        0 => "<path d='M-30 0V-62M-16 0V-62M-30-16l14-16M-16-16l-14-16M-30-48l14-14' stroke='{$f}' stroke-width='4'/><path d='M-58-62H46M-23-62V-84L46-62M-23-84l-35 22' stroke='{$f}' stroke-width='4' fill='none'/><path d='M34-62v26' stroke='{$f}' stroke-width='2'/><path d='M27-36h15v10H27z' fill='{$g}'/>",
        1 => "<path d='M-17 0v-92h34V0z' fill='{$w}'/><path d='M-12-92v-14h24v14zM-3-106v-24h5v24z' fill='{$f}'/><path d='M-10-82h4v72h-4zM-2-82h4v72h-4zM6-82h4v72H6z' fill='{$g}'/>",
        2 => "<circle cx='0' cy='-44' r='36' stroke='{$f}' stroke-width='4' fill='none'/><path d='M0-80v72M-36-44h72M-25-69L25-19M25-69L-25-19' stroke='{$f}' stroke-width='2'/><path d='M-20 0L0-44 20 0' stroke='{$f}' stroke-width='4' fill='none'/><path d='M0-80h0M36-44h0M-36-44h0M25-69h0M-25-69h0M25-19h0M-25-19h0' stroke='{$g}' stroke-width='8' stroke-linecap='round'/>",
        3 => "<path d='M-44 0v-26l15-10v10l15-10v10l15-10v10H46V0z' fill='{$w}'/><path d='M12-26l3-62h12l3 62zM32-26l2-50h10l2 50z' fill='{$f}'/><path d='M-38-16h10v9h-10zM-22-16h10v9h-10zM-6-16H4v9H-6z' fill='{$g}'/>",
        4 => "<path d='M-46 0v-20h92V0z' fill='{$w}'/><path d='M-52-20l10-16h84l10 16z' fill='{$f}'/><path d='M-52-20l10-16h13l-6 16zM-19-20l3-16h13l1 16zM16-20l-3-16h13l7 16z' fill='{$g}'/>",
        5 => "<path d='M-44 0v-44h24V0zM-18 0v-58H8V0zM10 0v-38h30V0z' fill='{$w}'/><path d='M-44-44l12-10 12 10zM-18-58l13-11L8-58zM10-38l15-11 15 11z' fill='{$f}'/><path d='M-39-34h5v7h-5zM-29-22h5v7h-5zM-12-48h5v7h-5zM-2-30h5v7h-5zM17-28h5v7h-5zM29-16h5v7h-5z' fill='{$g}'/>",
        6 => "<path d='M-34 0v-32H16V0z' fill='{$w}'/><path d='M-38-32l12-18h34l12 18z' fill='{$f}'/><path d='M16 0v-60h20V0z' fill='{$w}'/><path d='M14-60l12-44 12 44z' fill='{$f}'/><path d='M22-46a4 4 0 018 0v10h-8zM-25-24a4 4 0 018 0v14h-8zM-7-24a4 4 0 018 0v14h-8z' fill='{$g}'/>",
        7 => "<path d='M-48 0v-28h96V0z' fill='{$w}'/><path d='M-26-28L0-44l26 16zM-13-46a13 15 0 0126 0zM-2-60h4v-12h-4z' fill='{$f}'/><path d='M-40-22h5V0h-5zM-28-22h5V0h-5zM-16-22h5V0h-5zM11-22h5V0h-5zM23-22h5V0h-5zM35-22h5V0h-5z' fill='{$g}'/>",
        default => "<ellipse cx='0' cy='-14' rx='66' ry='21' stroke='{$f}' stroke-width='10' fill='none'/><path d='M-30-38l6-22h56l6 22z' fill='{$w}'/><path d='M-32-60l8-9h60l6 9z' fill='{$f}'/><path d='M-20-52h48v4h-48zM-22-44h53v4h-53z' fill='{$g}'/>",
    };
}

/** The whole map. $s is how things stand (blackout_ring()); the change of the last bell is what moves. Decoration: the figures are beside it in words. */
function blackout_map(array $s, int $night, bool $still = false): string
{
    [$w, $h] = MCC_BO_MAP;
    $o = "<svg class='bo-art' viewBox='0 0 {$w} {$h}' fill='none' aria-hidden='true'><path d='M0 0h{$w}v{$h}H0z' fill='#07090D'/>";
    // the hills, the sky above them and the sea on the left
    $r = art_random($night * 3 + 1);
    $stars = [];
    for ($i = 0; $i < 26; $i++) {
        $stars[] = [$r(4, $w - 4), $r(4, 52)];
    }
    $o .= "<path d='" . blackout_dots($stars) . "' stroke='#5D6675' stroke-width='1.6' stroke-linecap='round'/><path d='M0 78l90-22 120 14 130-26 150 24 140-20 120 22 150-18v70H0z' fill='#0D1017'/>"
        . "<path d='M0 96l150-4-46 154-42 184L10 {$h}H0z' fill='#0C141C'/><path d='M12 150h40M30 176h46M6 214h34M36 250h38M8 300h30M20 352h34M4 410h28M22 470h20M4 540h22M96 120h30M60 128h24' stroke='#1B2B38' stroke-width='2'/>";
    foreach (range(0, 8) as $p) {
        $o .= blackout_district($s, $night, $p, $still);
    }
    // the engineers' cable, laid to the last district there is
    if ($s['x'] >= 0) {
        [$x, $y] = blackout_at($s['x'], 0.5, 0.62);
        [$a, $b, $c, $d] = [blackout_at($s['x'], 0.02, 0.02), blackout_at($s['x'], 0.98, 0.02), blackout_at($s['x'], 0.98, 0.98), blackout_at($s['x'], 0.02, 0.98)];
        $o .= "<path d='M{$a[0]} {$a[1]}L{$b[0]} {$b[1]} {$c[0]} {$c[1]} {$d[0]} {$d[1]}z' stroke='#F1EDE2' stroke-width='3' stroke-dasharray='14 8'/><path d='M{$w} 40Q" . intdiv($w + $x, 2) . ' ' . ($y - 60) . " {$x} {$y}' stroke='#F1EDE2' stroke-width='2.5' stroke-dasharray='3 7'/>";
    }
    return $o . '</svg>';
}

function blackout_district(array $s, int $night, int $p, bool $still): string
{
    $light = (float)$s['l'][$p];
    $burnt = $p === $s['b'];
    $fire = $p === ($s['f'][0] ?? -1);
    $warm = $burnt || $fire ? 0 : (int)max(0, min(100, ($light - 15) * 1.35));              // more told apart than they are, or a map the size of a phone would be all one colour
    $corner = fn (float $u, float $v): string => implode(' ', blackout_at($p, $u, $v));
    $o = "<g><path d='M" . $corner(0.015, 0.015) . 'L' . $corner(0.985, 0.015) . ' ' . $corner(0.985, 0.985) . ' ' . $corner(0.015, 0.985) . "z' fill='" . ($burnt ? '#120C0A' : ($fire ? '#2A130B' : art_mix('#0D1017', '#46371C', $warm))) . "'/>";
    $all = blackout_lamps($night, $p);
    $n = count($all);
    $lit = $burnt || $fire ? 0 : (int)round($light / 100 * $n);
    $was = $burnt || $fire || $still ? $lit : max(0, min($n, (int)round(($light - $s['d'][$p]) / 100 * $n)));
    $keep = array_slice($all, 0, min($lit, $was));
    $new = array_slice($all, $was, max(0, $lit - $was));
    $gone = array_slice($all, $lit, max(0, $was - $lit));
    $o .= $keep ? "<path d='" . blackout_dots($keep) . "' stroke='#E3A53A' stroke-opacity='.16' stroke-width='19' stroke-linecap='round'/>" : '';
    // the blocks, from the far side to the near one
    $r = art_random($night * 17 + $p * 101 + 9);
    $roof = $front = $glass = '';
    $tall = [16, 34, 20, 18, 12, 22, 16, 20, 7][$p];
    $mark = [[0.5, 0.6], [0.5, 0.66], [0.5, 0.64], [0.5, 0.62], [0.5, 0.62], [0.5, 0.63], [0.5, 0.62], [0.5, 0.63], [0.5, 0.62]][$p];
    $size = [0.62, 0.8, 1.05][intdiv($p, 3)];
    foreach ([[0.09, 0.32], [0.4, 0.63], [0.71, 0.92]] as $row => [$v0, $v1]) {
        foreach ([[0.075, 0.255], [0.305, 0.485], [0.535, 0.715], [0.765, 0.935]] as $col => [$u0, $u1]) {
            if ($row === 1 && ($col === 1 || $col === 2)) {
                continue;                                                        // the square in the middle, where the thing itself stands
            }
            $um = $u0 + ($u1 - $u0) * $r(35, 65) / 100;
            foreach ([[$u0, $um - 0.006], [$um + 0.006, $u1]] as [$a, $b]) {
                $up = (int)round($r((int)($tall * 0.5), (int)($tall * 1.35)) * $size * ($burnt ? 0.25 : 1));
                [$x0, $y0] = blackout_at($p, $a, $v0);
                [$x1, $y1] = blackout_at($p, $b, $v0);
                [$x2, $y2] = blackout_at($p, $b, $v1);
                [$x3, $y3] = blackout_at($p, $a, $v1);
                $roof .= "M{$x0} " . ($y0 - $up) . 'l' . ($x1 - $x0) . ' ' . ($y1 - $y0) . ' ' . ($x2 - $x1) . ' ' . ($y2 - $y1) . ' ' . ($x3 - $x2) . ' ' . ($y3 - $y2) . 'z';
                $front .= "M{$x3} {$y3}l" . ($x2 - $x3) . ' ' . ($y2 - $y3) . "v-{$up}l" . ($x3 - $x2) . ' ' . ($y3 - $y2) . 'z';
                for ($k = 0; $k < 2 && $up > 7; $k++) {
                    if ($r(1, 100) <= $light && !$burnt) {
                        $glass .= 'M' . ($x3 + 3 + $r(0, max(1, $x2 - $x3 - 7))) . ' ' . ($y3 - $r(3, $up - 3)) . 'h3';
                    }
                }
            }
        }
    }
    $o .= "<path d='{$roof}' fill='" . ($burnt ? '#1C1613' : art_mix('#171B25', '#735A30', $warm)) . "'/><path d='{$front}' fill='" . ($burnt ? '#0E0A09' : art_mix('#11141B', '#2B2114', $warm)) . "'/>"
        . ($glass !== '' ? "<path d='{$glass}' stroke='#F2CF6B' stroke-width='3.4'/>" : '');
    [$x, $y] = blackout_at($p, ...$mark);
    if ($burnt) {
        $o .= "<path d='M" . ($x - 40) . " {$y}l8-26 9 10 7-32 12 20 9-14 8 24 12-9 7 27z' fill='#1C1613'/><path d='M{$x} " . ($y - 40) . "h0m-7-17h0m-3-20h0m4-24h0m12-27h0' stroke='#2A2523' stroke-width='15' stroke-linecap='round'/>";
    } else {
        $o .= "<g transform='translate({$x} {$y}) scale({$size})'>" . blackout_landmark($p, art_mix('#20242F', '#6B5228', $warm), art_mix('#2C3240', '#94733A', $warm), $light >= 50 && !$fire ? '#FFDF8C' : '#3A4152') . '</g>';
    }
    $o .= $lit < $n && !$burnt ? "<path d='" . blackout_dots(array_slice($all, $lit)) . "' stroke='#39404F' stroke-width='3' stroke-linecap='round'/>" : '';
    $o .= $keep ? "<path d='" . blackout_dots($keep) . "' stroke='#FFDF8C' stroke-width='4.6' stroke-linecap='round'/>" : '';
    $o .= $new ? "<g class='bo-new'><path d='" . ($d = blackout_dots($new)) . "' stroke='#E3A53A' stroke-opacity='.3' stroke-width='26' stroke-linecap='round'/><path d='{$d}' stroke='#FFF3CC' stroke-width='6' stroke-linecap='round'/></g>" : '';
    $o .= $gone ? "<path class='bo-gone' d='" . blackout_dots($gone) . "' stroke='#FFDF8C' stroke-width='4.6' stroke-linecap='round'/>" : '';
    if ($fire) {
        $o .= "<g class='bo-fire' transform='translate({$x} {$y}) scale(" . ($size * (0.7 + $s['f'][1] / 160)) . ")'><path d='M-60 0c-14-34 12-42 8-74 22 14 20 34 24 40 2-28 20-44 18-76 30 22 30 52 34 70 6-8 8-22 4-34 28 22 38 48 26 74z' fill='#C9431F'/><path d='M-38 0c-8-22 10-28 10-46 14 12 14 22 18 30 4-20 14-30 14-52 18 18 18 38 22 52 6-6 8-12 6-20 14 14 16 26 8 36z' fill='#F0A63C'/><path d='M-14 0c-4-14 8-20 8-34 14 10 18 24 14 34z' fill='#FFF0C0'/></g>";
    }
    return $o . '</g>';
}

/** The keepsakes: a burner off a street lamp, or a fuse that did what fuses do. The number on the end is how the night ended. */
function blackout_keep_name(string $kind): string
{
    $at = (string)substr($kind, 2, 8);
    return ($kind[10] ?? '0') === '0' ? 'A brass burner, ' . (int)substr($at, 6, 2) . '.' . (int)substr($at, 4, 2) : 'A blown fuse, ' . (int)substr($at, 6, 2) . '.' . (int)substr($at, 4, 2);
}

/** What goes inside the drawing of a keepsake, 64 by 64 (keepsake_svg() in engine/mods/Year.php). */
function blackout_keep_svg(string $kind): string
{
    $end = (int)($kind[11] ?? 0);                                              // from the brightest night to the blackest
    $mark = implode('', array_map(fn (int $i): string => "<circle cx='" . (20 + $i * 6) . "' cy='55' r='2' fill='" . ($i <= 4 - $end ? '#FFDF8C' : '#17171A') . "'/>", range(0, 4)));
    return ($kind[10] ?? '0') === '0'
        ? "<path d='M12 50h40v10H12z' fill='#8A6A2A'/><path d='M18 38h28l4 12H14z' fill='#B98A22'/><path d='M23 28h18v10H23z' fill='#E3B53A'/><path d='M27 30v6M32 30v6M37 30v6' stroke='#5B4517' stroke-width='2'/><path d='M46 42h9v5h-7' stroke='#E3B53A' stroke-width='3'/><path d='M32 4c8 9 9 14 6 19a7 7 0 01-12 0c-3-5-2-10 6-19z' fill='#F0A63C'/><path d='M32 13c4 5 4 8 2 10h-4c-2-2-2-5 2-10z' fill='#FFF0C0'/>{$mark}"
        : "<path d='M12 50h40v10H12z' fill='#3B3A3C'/><path d='M14 14h12v28H14zM38 14h12v28H38z' fill='#B9803F'/><path d='M18 8h4v6h-4zM42 8h4v6h-4z' fill='#8A5A28'/><path d='M22 18h20v20H22z' fill='#D9DEDF'/><path d='M22 18h20v20H22z' stroke='#8FA0A6' stroke-width='2'/><path d='M22 28h5l3-4M42 28h-6l-2 5' stroke='#17171A' stroke-width='2'/><path d='M27 22c6-3 11 1 10 6s-9 8-11 3 0-8 1-9z' fill='#17171A' fill-opacity='.55'/><path d='M14 20h12M14 36h12M38 20h12M38 36h12' stroke='#6E4720' stroke-width='2'/>{$mark}";
}
