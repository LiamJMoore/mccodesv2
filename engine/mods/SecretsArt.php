<?php
declare(strict_types=1);

/** LMCodes: the drawings for the city's secrets: marks on the map, what a thing looks like close to, and the torn map. */

/** Close to: shapes on a 64 by 64 square, written as in engine/mods/Relics.php. */
const MCC_SECRET_PICS = [
    'chalk' => 'K r4 8 56 48 1;-D1 M4 20h56M4 32h56M4 44h56M20 8v12M44 8v12M12 20v12M34 20v12M54 20v12M22 32v12M46 32v12;-C3 M18 20l-2 24M27 19l-1 25M36 20l-1 24M45 19l-1 25M11 40l42-15',
    'window' => 'D r6 4 52 56 1;U r11 9 42 46 0;G r15 13 34 38 0;C M15 13h34v12L15 40z;K M30 13h4v38h-4zM15 30h34v3H15z;D M38 51V40q0-5-4-5t-4 5v11z;D o34 33 4',
    'phone' => 'R r14 4 36 56 2;D r19 12 26 34 1;-C2 M19 23h26M19 34h26M32 12v34;G r20 6 24 4 1',
    'statue' => 'S M20 60h24v-8H20zM24 52h16l-2-22H26z;S o32 21 6;S M27 28h11l4 9-3 14H26z;-S5 M37 32l17-11;S o56 20 3;D M25 14q7-8 14 0l3 2H22z;-W1 M30 34v12M35 34v12',
    'key' => '-G5 o20 20 11;-G5 M28 28l24 24;-G5 M44 44l6-6M50 50l5-5;B o20 20 3',
    'photo' => 'C r6 10 52 44 1;W r10 14 44 32 0;K M10 38h44v8H10z;D M15 38v-8h5v8zM23 38V28h5v10zM31 38v-9h5v9zM39 38V27h5v11zM47 38v-7h4v7z;D o17.5 27 2.500;D o25.500 25 2.500;D o33.500 26 2.500;D o41.500 24 2.500;D o49 28 2.500;N M10 46h44v0z',
    'letter' => 'C M6 14h52v36H6z;-K1 M6 14l26 20 26-20M6 50l19-21M58 50L39 29;R o32 35 6;B o32 35 3',
    'ticket' => 'G M4 20h56v7a5 5 0 000 10v7H4v-7a5 5 0 000-10z;-K1 M42 20v24;-K2 M12 27h22M12 33h16M12 39h20;K r48 28 6 8 0',
    'coin' => 'B o32 33 24;G o32 31 24;-B2 o32 31 18;B M28 21h8v20h-8zM24 21h16v3H24zM24 38h16v3H24z;D M8 24l5 2-1 3-5-2zM7 33h5v3H7z',
    'glove' => 'W M20 58V38l-9-10q-2-5 3-5l9 7V10q0-4 4-4t4 4v14-16q0-4 4-4t3 4v16l2-12q1-4 5-3t2 5l-1 14 3-7q2-4 5-2t1 6l-7 24v9z;-K1 M20 50h27M29 30v8M36 30v8M42 31v7;G o46 54 1.500',
    'bottle' => 'N M26 6h12v14q8 5 8 13v25H18V33q0-8 8-13z;K r25 3 14 6 1;C r20 36 24 14 0;-K1 M23 41h18M23 45h12;W M22 30q1-5 5-8l1 2q-3 3-3 7z',
    'clock' => 'K o32 32 27;C o32 32 22;-D2 M32 12v4M32 48v4M12 32h4M48 32h4;-D3 M32 32V19M32 32l9 6;D o32 32 2.500',
    'door' => 'D r12 2 40 60 0;K r16 6 32 56 0;-D1 M20 10h10v20H20zM34 10h10v20H34zM20 35h10v21H20zM34 35h10v21H34z;G o45 34 2.500;G M16 58h32v4H16z',
    'book' => 'K M6 12q14-5 26 2 12-7 26-2v40q-14-5-26 2-12-7-26-2z;C M9 14q12-4 22 2v35q-10-6-22-2zM55 14q-12-4-22 2v35q10-6 22-2z;-K1 M13 22l14 2M13 29l14 2M13 36l10 1M37 24l14-2M37 31l14-2M37 38l9-1',
    'bell' => 'B M26 8h12v6H26z;G M12 46q8-4 8-18 0-14 12-14t12 14q0 14 8 18z;B M10 45h44v5H10z;C M25 22q2-5 6-5-3 5-3 14z;D o32 54 5',
    'lamp' => 'B M20 54h24v6H20zM24 48h16v6H24z;S M22 24h20l4 24H18z;G M27 45q-3-8 5-17 8 9 5 17z;C M30 45q-1-5 2-9 3 4 2 9z;B M22 18h20v6H22z;-B2 M24 18Q24 4 32 4t8 14',
    'cat' => 'D M16 58q-4-18 8-27l-3-15 7 6h8l7-6-2 15q12 9 8 27z;G e26 29 2 3;G e37 29 2 3;D e26 29 .6 3;D e37 29 .6 3;-D4 M48 55q12-1 8-14;C M24 58v-5q3-3 5 0v5z;-W1 M31 34l-10-1M31 35l-9 3M32 34l10-1M32 35l9 3',
    'boat' => 'U M0 44h64v20H0z;K M6 38h52l-8 14H14z;W M10 41h44l-2 3H12z;-K2 M20 38L44 12M44 12v26;G o46 14 3;-C1 M2 56q6-4 12 0t12 0 12 0 12 0 12 0',
    'map' => 'W M4 12l18-5 20 6 18-5v44l-18 5-20-6-18 5z;-K1 M22 7v44M42 13v44;-U3 M8 22q12 6 14 14t20 8 16 4;-K1 M10 40l10-8 20 10 14-20;-R3 M46 24l7 7M53 24l-7 7',
    'shoe' => 'K M8 20h18q2 12 14 15 14 3 16 10v6H8z;D M8 51h48v5H26v-2h-6v2H8z;-C1.500 M24 26l7-3M27 31l7-4M32 35l6-5;W M8 20h18l-1 4H8z',
    'disc' => 'D o32 32 28;-S1 o32 32 23;-S1 o32 32 19;-S1 o32 32 15;R o32 32 9;C o32 32 2;-C2 M52 8L42 26',
    'reel' => 'C M6 46q18-8 30 2t24 0v8q-12 8-24-1t-30 1z;R o32 26 18;D o32 26 5;-K1 M10 50h4M20 48h3M28 51h5M42 55h5',
    'badge' => 'G M32 4l8 10 13-1-2 13 9 10-12 5-1 13-15-4-15 4-1-13-12-5 9-10-2-13 13 1z;B o32 31 13;-G2 M26 25v12M30 25v12M34 25v12M38 25v12M23 36l18-10',
    'ring' => '-G5 o32 40 16;S M24 14h16l5 7-13 13-13-13z;C M24 14h16l-8 7zM19 21h13v13z',
    'cup' => 'C M12 24h34v16q0 12-12 12H24q-12 0-12-12z;-C4 M46 28h6q5 0 5 6t-6 6h-6;K e29 25 15 3;W M8 54h42v4H8z;-W2 M22 18q-4-5 0-9M31 18q-4-5 0-9',
    'hat' => 'D M4 46q28 12 56 0l-2-5H6z;K M16 42q-2-26 8-28 8 5 16 0 10 2 8 28-16 6-32 0z;R M15 36q17 6 34 0v6q-17 6-34 0z',
    'coat' => 'K M20 8h24l12 14-4 22-6-1v17H18V43l-6 1L8 22z;D M26 8l6 14 6-14-3 18v34h-6V26z;G o36 32 1.500;G o36 40 1.500;G o36 48 1.500;-D1 M18 26v17M46 26v17',
    'spoon' => 'S M20 6q10 0 10 13 0 9-6 12l4 27q0 4-3 4t-3-4l-6-27q-6-3-6-12 0-13 10-13z;W M15 14q2-5 6-5-3 5-3 12z;-S3 M44 6v14M50 6v14M38 6v14M38 20q0 6 6 6t6-6M44 26v34',
    'flower' => '-N3 M32 62V32M32 50q-10 0-13-9M32 46q9-1 12-8;R o32 16 7;R o22 22 7;R o42 22 7;R o26 32 7;R o38 32 7;G o32 24 6',
    'bird' => 'W M8 30q6-10 18-6L42 6q2 12-6 22 10 2 20 14-12 0-18 4-14 6-22-6l-8-6z;D o15 29 1.500;G M8 30l-6 2 7 3z;R r30 47 7 4 1;-K1 M32 43v5',
    'radio' => 'D M10 14q22-12 44 0l4 12H44l-2-8H22l-2 8H6z;D M18 28h28l8 26q1 4-4 4H14q-5 0-4-4z;C o32 43 10;D o32 43 4;D o32 36 1.500;D o38 40 1.500;D o38 46 1.500;D o32 50 1.500;D o26 46 1.500;D o26 40 1.500',
    'card' => 'W M16 6h30v44H16z;C M22 12h30v46H22z;R M37 24q5-6 8 0 2 6-8 14-10-8-8-14 3-6 8 0z;-D1 M26 17v4M48 49v4',
    'needle' => '-S3 M8 56L52 12;-S2 M50 14q6-8 8-6 1 3-6 8;-R2 M54 9q-20-2-24 14t-14 12-8 14 12 8 14-8',
    'knife' => 'S M36 38L8 10q22-2 36 20z;W M36 38L8 10q18 6 30 26z;B M33 37l12-12 4 4-12 12z;K M40 39l6-6 14 16q1 6-4 7z;G o54 51 1.500',
    'tin' => 'S r8 22 48 34 3;S r6 16 52 10 2;B r14 32 36 16 1;G M20 36h24v2H20zM24 41h16v2H24z;W M10 17h30v2H10z',
    'stamp' => 'K M26 6h12q2 8-2 14l1 14h-10l1-14q-4-6-2-14z;K r12 34 40 10 2;R r14 44 36 4 0;-R2 M10 56h44M16 60h32',
    'ledger' => 'N r8 6 48 52 2;K r8 6 9 52 1;C r22 13 28 12 0;-K1 M25 17h22M25 21h14;-G2 M30 34v14M35 34v14M40 34v14M45 34v14M26 47l24-11',
    'stone' => 'S M6 44l10-22 18-10 18 12 8 22-14 12H16z;D M6 44l10-22 6 20-6 16zM46 58l-4-18 18 6z;W M20 22l14-7 10 8-14 4z',
    'bone' => 'W M14 26q-8-2-6-9t9-4q1-8 8-6t4 11l18 18q9-3 11 4t-6 8q-1 8-8 7t-5-10L21 27q-3 2-7-1z;-K1 M24 24l18 18',
];

/** Seen from the street: [paths drawn dark, paths drawn light], 32 by 32. */
const MCC_SECRET_MARKS = [
    'chalk' => ['M4 7h24v18H4z', 'M9 11l-1 10M13 11v10M18 11l-1 10M22 11v10M6 19l20-6'],
    'window' => ['M7 4h18v24H7z', 'M11 8h10v14H11zM16 8v14M11 15h10'],
    'boat' => ['M3 19h26l-5 8H8z', 'M10 19L20 6v13M4 30q4-3 8 0t8 0 8 0'],
    'kite' => ['M19 3l9 9-12 9-6-10z', 'M19 3l-3 18M10 11l18 1M16 21q-6 1-5 5t-6 4'],
    'lamp' => ['M13 9h6l2 8H11zM14 17h4v12h-4z', 'M16 2v3M7 6l3 2M25 6l-3 2M16 11v4'],
    'cat' => ['M8 28q-1-10 5-13l-2-8 4 3h3l4-3-1 8q6 4 4 13zM24 27q6-2 4-8l-2 1q1 4-3 4z', 'M14 14v1M19 14v1'],
    'smoke' => ['M12 18h8v11h-8z', 'M16 15q-6-3-1-6t0-6M21 14q-3-3 1-5t1-5'],
    'flag' => ['M8 5h17l-4 5 4 6H8z', 'M8 3v26'],
    'bird' => ['M4 17q4-6 10-4l8-9q2 7-2 12 5 1 9 7-7 0-10 3-7 2-11-4z', 'M8 15v1M15 26v4'],
    'bell' => ['M6 23q5-3 5-10 0-7 5-7t5 7q0 7 5 10z', 'M16 3v3M13 27q3 3 6 0'],
    'ladder' => ['M3 4h7v25H3z', 'M14 29L21 4M22 29l7-25M16 24h7M17 19h8M19 14h7M20 9h7'],
    'statue' => ['M11 30h10v-5H11zM13 25h6l-1-11h-4zM16 6a4 4 0 110 8 4 4 0 010-8z', 'M18 16l10-5'],
];

/** A drawing from its short form. */
function secret_draw(string $pic, int $size = 64): string
{
    return relic_draw(MCC_SECRET_PICS[$pic] ?? MCC_SECRET_PICS['tin'], $size);
}

function secret_sign(string $sign): string
{
    [$dark, $light] = MCC_SECRET_MARKS[$sign] ?? MCC_SECRET_MARKS['chalk'];
    return "<svg viewBox='0 0 32 32' width='28' height='28' aria-hidden='true' focusable='false'><path d='{$dark}' fill='#14151A' stroke='#000' stroke-opacity='.5'/><path d='{$light}' fill='none' stroke='" . (in_array($sign, ['window', 'lamp'], true) ? '#FFD98A' : '#EDE6D4') . "' stroke-width='1.8' stroke-linecap='round' stroke-linejoin='round'/></svg>";
}

/** So many strokes, the fifth across the other four. */
function secret_strokes(int $n): string
{
    $d = '';
    $x = 5;
    for ($i = 1; $i <= $n; $i++) {
        if ($i % 5 === 0) {
            $d .= 'M' . ($x - 31) . ' 22L' . ($x - 1) . ' 9';
            $x += 5;
        } else {
            $d .= "M{$x} 5l-1 21";
            $x += 7;
        }
    }
    return "<svg class='sc-strokes' role='img' aria-label='" . ($n === 1 ? 'one stroke' : "{$n} strokes") . "' viewBox='0 0 {$x} 31' width='{$x}' height='31'><path d='{$d}' fill='none' stroke='currentColor' stroke-width='2.500' stroke-linecap='round'/></svg>";
}

/** A tune on five lines, with the names of the notes for whoever cannot read it. */
function secret_stave(string $tune): string
{
    $lines = $notes = '';
    foreach ([12, 20, 28, 36, 44] as $y) {
        $lines .= "M4 {$y}H" . (40 + 44 * strlen($tune));
    }
    foreach (str_split($tune) as $i => $n) {
        $x = 36 + 44 * $i;
        $y = ['C' => 52, 'D' => 48, 'E' => 44, 'G' => 36, 'A' => 32][$n];
        $notes .= ($n === 'C' ? "<path d='M" . ($x - 11) . " 52h22' stroke='currentColor' stroke-width='1.500'/>" : '') . "<ellipse cx='{$x}' cy='{$y}' rx='6.500' ry='4.800' transform='rotate(-18 {$x} {$y})'/><path d='M" . ($x + 5.8) . " {$y}v-26' stroke='currentColor' stroke-width='1.800'/>"
            . "<text x='{$x}' y='74' text-anchor='middle' font-size='14'>{$n}</text>";
    }
    $w = 44 + 44 * strlen($tune);
    return "<span class='sc-stave' data-tune='{$tune}'><svg role='img' aria-label='The notes " . implode(', ', str_split($tune)) . "' viewBox='0 0 {$w} 80' width='{$w}' height='80'><path d='{$lines}' stroke='currentColor' stroke-opacity='.55'/><g fill='currentColor'>{$notes}</g></svg></span>";
}

/** The page of the Tallymen's sums. The one that is wrong is not marked. */
function secret_ledger_html(array $rows): string
{
    $out = "<span class='sc-scroll' tabindex='0' role='group' aria-label='A page of sums'><table class='sc-sums'><tbody>";
    foreach ($rows as [$name, $sums, $total]) {
        $out .= "<tr><th scope='row'>" . e($name) . '</th>' . implode('', array_map(fn (int $n): string => "<td>{$n}</td>", $sums)) . "<td><b>{$total}</b></td></tr>";
    }
    return $out . '</tbody></table></span>';
}

/**
 * The torn map: six across and four down. A piece that is not held is a hole, and nothing about it is on the page. Each piece is worked out from
 * where its edges are, so neighbours join up: streets cross an edge at the same place on both sides, and the tear between them is one line.
 */
function secret_map_svg(array $pieces, bool $whole = false): string
{
    [$w, $h] = [120, 110];
    $edge = fn (string $k, int $lo, int $hi): int => $lo + crc32("tear{$k}") % ($hi - $lo + 1);
    $tear = function (string $k, float $x1, float $y1, float $x2, float $y2) use ($edge): string {       // a ragged line from one corner to the next
        $d = '';
        for ($i = 1; $i <= 6; $i++) {
            $t = $i / 6;
            $off = $i === 6 ? 0 : $edge("{$k}/{$i}", -5, 5);
            $d .= 'L' . round($x1 + ($x2 - $x1) * $t + ($x1 === $x2 ? $off : 0), 1) . ' ' . round($y1 + ($y2 - $y1) * $t + ($y1 === $y2 ? $off : 0), 1);
        }
        return $d;
    };
    $back = function (string $d, float $x, float $y): string {                                          // the same line the other way
        $p = explode('L', substr($d, 1));
        array_pop($p);
        return implode('', array_map(fn (string $q): string => "L{$q}", array_reverse($p))) . "L{$x} {$y}";
    };
    $out = '';
    for ($n = 1; $n <= MCC_MAP_PIECES; $n++) {
        [$c, $r] = [($n - 1) % 6, intdiv($n - 1, 6)];
        [$x, $y] = [10 + $c * $w, 10 + $r * $h];
        [$X, $Y] = [$x + $w, $y + $h];
        $shape = "M{$x} {$y}" . $tear("h{$c}/{$r}", $x, $y, $X, $y) . $tear('v' . ($c + 1) . "/{$r}", $X, $y, $X, $Y)
            . $back($tear("h{$c}/" . ($r + 1), $x, $Y, $X, $Y), $x, $Y) . $back($tear("v{$c}/{$r}", $x, $y, $x, $Y), $x, $y) . 'z';
        if (!$whole && !isset($pieces[$n])) {
            $out .= "<path class='m-gap' d='{$shape}'/><text class='m-no' x='" . ($x + 60) . "' y='" . ($y + 62) . "'>{$n}</text>";
            continue;
        }
        $at = fn (string $side): int => match ($side) {      // where the road, the water and the tunnel cross each edge
            'l' => $y + $edge("r{$c}/{$r}", 20, 90), 'r' => $y + $edge('r' . ($c + 1) . "/{$r}", 20, 90), 't' => $x + $edge("q{$c}/{$r}", 20, 100), default => $x + $edge("q{$c}/" . ($r + 1), 20, 100),
        };
        [$l, $e, $t, $b] = [$at('l'), $at('r'), $at('t'), $at('b')];
        [$mx, $my] = [$x + $edge("m{$n}", 40, 80), $y + $edge("k{$n}", 35, 75)];
        $roads = "M{$x} {$l}L{$mx} {$my}L{$X} {$e}M{$t} {$y}L{$mx} {$my}L{$b} {$Y}";
        $water = $r === 1 ? "M{$x} " . ($y + $edge("w{$c}", 25, 85)) . 'Q' . ($x + 60) . ' ' . ($y + $edge("u{$c}", 10, 100)) . " {$X} " . ($y + $edge('w' . ($c + 1), 25, 85)) : '';
        $tunnel = ($c + $r) % 2 === 0 ? 'M' . ($x + $edge("a{$n}", 10, 40)) . ' ' . ($y + 14) . "L{$mx} {$my}L" . ($X - $edge("b{$n}", 10, 40)) . ' ' . ($Y - 14) : '';
        $blocks = '';
        for ($i = 0; $i < 5; $i++) {
            $blocks .= 'M' . ($x + $edge("x{$n}{$i}", 12, 92)) . ' ' . ($y + $edge("y{$n}{$i}", 12, 88)) . 'h' . $edge("z{$n}{$i}", 7, 17) . 'v' . $edge("s{$n}{$i}", 6, 13) . 'h-' . $edge("z{$n}{$i}", 7, 17) . 'z';
        }
        $id = "mp{$n}";
        $out .= "<clipPath id='{$id}'><path d='{$shape}'/></clipPath><g clip-path='url(#{$id})'><path class='m-paper p" . ($n % 3) . "' d='{$shape}'/>" . ($water !== '' ? "<path class='m-water' d='{$water}'/>" : '')
            . "<path class='m-block' d='{$blocks}'/><path class='m-road' d='{$roads}'/>" . ($tunnel !== '' ? "<path class='m-tunnel' d='{$tunnel}'/>" : '')
            . ($n % 5 === 2 ? "<path class='m-tally' d='M" . ($x + 20) . ' ' . ($y + 80) . 'l-1 14m6-14l-1 14m6-14l-1 14m6-14l-1 14m-20-4l24-7' . "'/>" : '') . "</g><path class='m-edge' d='{$shape}'/><text class='m-no' x='" . ($x + 12) . "' y='" . ($y + 22) . "'>{$n}</text>";
    }
    return "<svg class='sc-map' viewBox='0 0 740 460' role='img' aria-label='" . ($whole ? 'The whole map' : 'A map in pieces: you have ' . count($pieces)) . "'>{$out}</svg>";
}
