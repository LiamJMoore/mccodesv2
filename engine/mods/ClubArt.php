<?php
declare(strict_types=1);

/**
 * LMCodes: drawing a player's club (engine/mods/Club.php): the sign, the rooms with the people in them, the pavement
 * outside, and a playbill for each act. All inline SVG, worked out from numbers; nothing is stored. Everything that is
 * drawn is decoration beside words that say the same, so it is hidden from screen readers, except the sign.
 */

/** Somebody, standing with their feet at $y, about 60 high. Pose: stand, drink, dance, sit, lean. */
function club_person(int $x, int $y, int $seed, string $pose = 'stand', float $size = 1): string
{
    $r = art_random($seed * 31 + 7);
    $r(0, 9);
    $skin = ['#F0C8A0', '#D9A679', '#B97F55', '#8E5B3A', '#64402A', '#E8B78F'][$r(0, 5)];
    $coat = ['#23242B', '#5A2A2C', '#2C4640', '#3B3F63', '#6B5A3A', '#7A3A56', '#B7A98A', '#1A1A1E'][$r(0, 7)];
    $hair = ['#17130F', '#3A2517', '#6B4423', '#A9793B', '#8C8880', '#7A2E1D'][$r(0, 5)];
    $gown = $r(0, 1) === 1;
    $flip = $r(0, 1) ? -1 : 1;
    $legs = $pose === 'sit' ? "<path d='M-7 -24h20v7h-13v17h-7z' fill='#121215'/>" : ($gown ? "<path d='M-7 -30L-12 -3h24L7 -30z' fill='{$coat}'/><path d='M-5 -3v3h4v-3M2 -3v3h4v-3' fill='#121215'/>"
        : ($pose === 'dance' ? "<path d='M-7 -28h14l5 26h-6l-5 -18l-6 16l-7 -1z' fill='#121215'/>" : "<path d='M-7 -28h14v28h-6v-20h-2v20h-6z' fill='#121215'/>"));
    $body = "<path d='M-8 -27V-41q0 -7 8 -7t8 7v14z' fill='{$coat}'/>" . ($gown ? '' : "<path d='M-3 -48h6l-3 8z' fill='#E9E3D2'/>");
    $arm = match ($pose) {
        'drink' => "<path d='M7 -42l8 9l-3 -12' fill='none' stroke='{$coat}' stroke-width='5' stroke-linejoin='round'/><path d='M9 -52h7l-2 7h-3z' fill='#F2D27A'/>",
        'dance' => "<path d='M-7 -43l-9 -10M7 -43l11 -5' stroke='{$coat}' stroke-width='5' stroke-linecap='round'/><circle cx='-17' cy='-54' r='2.6' fill='{$skin}'/><circle cx='19' cy='-49' r='2.6' fill='{$skin}'/>",
        'lean' => "<path d='M7 -42l9 7h6' fill='none' stroke='{$coat}' stroke-width='5' stroke-linejoin='round'/>",
        default => "<path d='M-8 -42v14M8 -42v14' stroke='{$coat}' stroke-width='4.500' stroke-linecap='round'/>",
    };
    $head = "<circle cx='0' cy='-54' r='6' fill='{$skin}'/>" . match ($r(0, 3) + ($gown ? 4 : 0)) {
        0 => "<path d='M-10 -57h20v2.400h-20zM-6 -57l1.500 -7h9l1.500 7z' fill='#121215'/>",
        1 => "<path d='M-6.500 -54q0 -8 7 -8t6 6q-6 -2 -9 -1z' fill='{$hair}'/>",
        2 => "<path d='M-7 -56q1 -6 7 -6q7 0 9 5h-9z' fill='#4A4B50'/>",
        3 => "<path d='M-6.500 -53q-1 -9 6.500 -9q8 0 6.500 7q-5 -3 -10 -2z' fill='{$hair}'/>",
        4 => "<path d='M-7 -48q-3 -14 7 -14q10 0 7 14q-1 -9 -5 -10q-7 0 -9 10z' fill='{$hair}'/>",
        5 => "<path d='M-7 -55q0 -8 7 -8t7 8q-7 -3 -14 0z' fill='{$hair}'/><circle cx='-5' cy='-62' r='3.500' fill='{$hair}'/>",
        6 => "<path d='M-9 -57q9 -8 18 0q-9 -2 -18 0z' fill='#8E2B22'/><path d='M-7 -56q-1 5 1 8l2 -7z' fill='{$hair}'/><path d='M6 -60q5 -6 3 -11' stroke='#E9E3D2' stroke-width='1.500' fill='none'/>",
        default => "<path d='M-7 -50q-2 -12 7 -12q9 0 7 12l-3 -6h-8z' fill='{$hair}'/>",
    };
    $sx = round($size * $flip, 2);
    $sy = round($size, 2);
    return "<g transform='translate({$x} {$y}) scale({$sx} {$sy})'><g class='p-{$pose}'>{$legs}{$body}{$arm}{$head}</g></g>";
}

/** An act, performing, with its feet at $y. $ink colours the figures, $lit the instruments. */
function club_act_art(string $figure, int $seed, string $ink = '#0D0C0E', string $lit = '#D9A93A', string $skin = '#C98F62'): string
{
    $man = fn (int $x, int $y, float $s, string $arms, string $more = ''): string => "<g transform='translate({$x} {$y}) scale({$s})'><path d='M-9 0l2 -44h14l2 44h-7l-2 -30l-2 30z' fill='{$ink}'/><path d='M-11 -40V-62q0 -9 11 -9t11 9v22z' fill='{$ink}'/><path d='M-3 -71h6l-3 11z' fill='#E9E3D2'/><circle cx='0' cy='-79' r='8' fill='{$skin}'/><path d='M-8.500 -80q0 -10 9 -10t8 8q-9 -3 -17 2z' fill='{$ink}'/>{$arms}{$more}</g>";
    $gown = fn (int $x, int $y, float $s, string $arms, string $c): string => "<g transform='translate({$x} {$y}) scale({$s})'><path d='M-8 -46Q-11 -18 -22 0H22Q10 -18 8 -46z' fill='{$c}'/><path d='M-9 -44Q-7 -54 -9 -66q9 5 18 0q-2 12 0 22z' fill='{$c}'/><path d='M-9 -66q9 5 18 0l-3 -6h-12z' fill='{$skin}'/><circle cx='0' cy='-80' r='8' fill='{$skin}'/><path d='M-9 -72q-4 -18 9 -18q14 0 9 18q-1 -10 -7 -12q-9 1 -11 12z' fill='{$ink}'/>{$arms}</g>";
    $mic = fn (int $x, int $y, int $h): string => "<path d='M{$x} {$y}v-{$h}M" . ($x - 9) . " {$y}h18' stroke='#B9BCC0' stroke-width='2.500'/><rect x='" . ($x - 4) . "' y='" . ($y - $h - 10) . "' width='8' height='13' rx='4' fill='#E6E3DA'/><path d='M" . ($x - 4) . ' ' . ($y - $h - 5) . "h8' stroke='#6F6B62' stroke-width='1.500'/>";
    $horn = fn (string $c): string => "<path d='M8 -62l14 -8M-8 -60l22 -8' stroke='{$ink}' stroke-width='6' stroke-linecap='round'/><path d='M7 -76l26 -6' stroke='{$c}' stroke-width='4'/><path d='M31 -90l13 -4v18l-13 -4z' fill='{$c}'/><path d='M16 -78v8h9v-10' fill='none' stroke='{$c}' stroke-width='2.500'/>";
    $gownc = ['#8E2B22', '#2F6B5C', '#5B3A7A', '#A8772A', '#2F4E7C'][$seed % 5];
    $drum = "<g><circle cx='0' cy='-22' r='21' fill='#E9E3D2'/><circle cx='0' cy='-22' r='21' fill='none' stroke='#8E2B22' stroke-width='5'/><path d='M-34 -36h18v14h-18zM16 -36h18v14h-18z' fill='#8E2B22'/><path d='M-40 -62l24 5M40 -66l-24 5' stroke='{$lit}' stroke-width='3'/><path d='M-28 -60V0M28 -63V0' stroke='#B9BCC0' stroke-width='1.500'/></g>";
    $who = array_keys(club_cast()['acts'])[$seed] ?? '';
    return match ($figure) {
        'singer' => $gown(0, 0, 1.16, "<path d='M-9 -64l-12 12l8 12M9 -64l10 6l-6 -8' fill='none' stroke='{$skin}' stroke-width='4.500' stroke-linejoin='round' stroke-linecap='round'/>", $gownc) . $mic(17, 0, 78),
        'piano' => "<path d='M-6 -62Q30 -72 62 -52Q74 -44 72 -32H-6z' fill='{$ink}'/><path d='M0 -62L58 -98L66 -52' fill='{$ink}' opacity='.92'/><path d='M-14 -40h22v7h-22z' fill='#E9E3D2'/><path d='M-12 -40v4M-8 -40v4M-4 -40v4M0 -40v4M4 -40v4' stroke='{$ink}' stroke-width='1.600'/><path d='M0 -32v32h5v-32M58 -32v32h5v-32M30 -32l-3 32h6z' fill='{$ink}'/>"
            . "<g transform='translate(-36 0)'><path d='M-10 -26h22v5h-22zM-6 -21v21M8 -21v21' stroke='{$ink}' stroke-width='3' fill='{$ink}'/><path d='M-10 -27V-52q0 -9 10 -9t10 9v25z' fill='{$gownc}'/><path d='M4 -52l18 11l8 -1' fill='none' stroke='{$gownc}' stroke-width='6' stroke-linejoin='round'/><path d='M-6 -27h20l6 27h-7l-6 -19h-13z' fill='{$ink}'/><circle cx='1' cy='-69' r='8' fill='{$skin}'/><path d='M-8 -68q-1 -10 9 -10t8 6q-8 -1 -10 6z' fill='{$ink}'/></g>",
        'horn' => $man(0, 0, 1.18, $horn($lit)),
        'magic' => $man(0, 0, 1.16, "<path d='M9 -62l16 -14M-9 -62l-14 12' stroke='{$ink}' stroke-width='6' stroke-linecap='round'/><path d='M22 -74l14 -12' stroke='#E9E3D2' stroke-width='2.500'/><path d='M-10 -88h20v3h-20zM-7 -104h14v17h-14z' fill='{$ink}'/>") . "<path d='M-52 -30h26l-3 30h-20zM-56 -33h34v4h-34z' fill='{$ink}'/><path d='M-44 -34q-6 -20 0 -22q5 4 4 20q2 -18 8 -18q4 5 -3 20z' fill='#E9E3D2'/><path d='M34 -112l4 6M46 -104l-7 2M44 -118l-3 8' stroke='{$lit}' stroke-width='2.500'/>",
        'squeeze' => $man(0, 0, 1.16, "<path d='M-9 -60l-13 12M9 -60l13 12' stroke='{$ink}' stroke-width='6' stroke-linecap='round'/><path d='M-24 -62h9v26h-9zM15 -62h9v26h-9z' fill='#8E2B22'/><path d='M-15 -60l4 -2l4 4l4 -4l4 4l4 -4l4 4l3 -2v22l-3 2l-4 -4l-4 4l-4 -4l-4 4l-4 -4l-4 2z' fill='#E9E3D2'/>"),
        'duo' => ($who === 'locke' ? $gown(-26, 0, 1.02, "<path d='M-9 -64l-8 14l8 10M9 -64l12 6l8 -4' fill='none' stroke='{$skin}' stroke-width='4.500' stroke-linejoin='round'/>", '#E9E3D2') : $man(-24, 0, 1.06, "<path d='M-8 -60l12 12l16 -4M9 -60l-10 18' fill='none' stroke='{$ink}' stroke-width='5.500'/><ellipse cx='-2' cy='-42' rx='12' ry='10' fill='{$lit}'/><path d='M6 -46l28 -14' stroke='#7A4A2A' stroke-width='4'/><circle cx='-2' cy='-42' r='4' fill='{$ink}'/>")) . ($who === 'brandt' ? $man(28, 0, 1.06, "<path d='M-8 -60l-12 -12M9 -60l12 14l-8 6' fill='none' stroke='{$ink}' stroke-width='5.500' stroke-linejoin='round'/>") : $gown(28, 0, 1.02, "<path d='M-9 -64l-8 12l10 8M9 -64l8 14l-8 10' fill='none' stroke='{$skin}' stroke-width='4.500' stroke-linejoin='round'/>", $gownc)),
        'trio' => $man(-44, 0, 1, "<path d='M10 -88v70' stroke='#7A4A2A' stroke-width='4'/><path d='M10 -50q16 6 10 20q12 12 0 24h-20q-12 -12 0 -24q-6 -14 10 -20z' fill='#7A4A2A'/><path d='M8 -60l4 -14M-9 -58l16 16' stroke='{$ink}' stroke-width='5'/>") . $gown(2, 0, 1.12, "<path d='M-9 -64l-10 12l6 10M9 -64l12 8l-6 -10' fill='none' stroke='{$skin}' stroke-width='4.500' stroke-linejoin='round'/>", $gownc) . $mic(20, 0, 74) . $man(50, 0, 1, $horn($lit)),
        default => $man(-62, 0, .96, $horn($lit)) . "<g transform='translate(0 -18)'>" . $man(0, 0, .9, "<path d='M-9 -60l-14 14M9 -60l14 14' stroke='{$ink}' stroke-width='5.500'/><path d='M-23 -46l12 6M23 -46l-12 6' stroke='#E9E3D2' stroke-width='2.500'/>") . '</g>' . $drum
            . $man(40, 0, .96, "<path d='M-8 -60l10 14l12 0M9 -60l4 18' fill='none' stroke='{$ink}' stroke-width='5.500'/><path d='M4 -70q8 2 8 16v18q0 10 8 10q7 0 8 -12l5 -2' fill='none' stroke='{$lit}' stroke-width='5'/>") . $man(-32, 0, .96, "<path d='M-8 -60l-6 18l22 -2M9 -60l2 14' fill='none' stroke='{$ink}' stroke-width='5'/><path d='M4 -68l-30 -4' stroke='{$lit}' stroke-width='3.500'/><path d='M-26 -80v16l-12 5v-26z' fill='{$lit}'/>"),
    };
}

/**
 * The sign: 900 by 170. Everything about it is on classes and variables, so the page's script can show a change before it is
 * paid for. $all draws every frame and motif, for that; otherwise only the ones in use.
 */
function club_sign(string $name, array $sign, bool $all = false, bool $lit = true): string
{
    $sign += ['style' => 'tube', 'colour' => '#F2555A', 'frame' => 'none', 'motif' => 'none', 'dead' => 0];
    $frames = [
        'box' => "<rect class='tubing' x='70' y='22' width='760' height='126' rx='10'/>", 'arch' => "<path class='tubing' d='M70 152V74Q450 -42 830 74V152z'/>",
        'arrow' => "<path class='tubing' d='M60 26H760L850 85L760 146H60z'/>", 'rays' => "<path class='tubing' d='M70 148h760M450 34V6M340 38l-14 -26M560 38l14 -26M232 48l-26 -24M668 48l26 -24M140 70l-34 -18M760 70l34 -18'/>",
    ];
    $motifs = [
        'glass' => 'M-26 -34H26L0 0V32M-17 34H17M-15 -20H15', 'moon' => 'M12 -34A36 36 0 1012 34A28 28 0 0112 -34z', 'note' => 'M-10 26V-30L24 -36V18M-10 26a9 7 0 11-3 -7M24 18a9 7 0 11-3 -7', 'cat' => 'M-20 34Q-26 4 -10 -6L-14 -32L-2 -20H8L20 -32L16 -4Q26 10 18 34zM18 30Q38 30 32 8',
        'shoe' => 'M-24 32H-12Q-22 -20 0 -20T12 32H24Q36 -34 0 -34T-24 32z', 'rose' => 'M0 -2Q-14 -2 -14 -16T0 -34T14 -16T0 -2zM-6 -18Q0 -28 6 -18T0 -8M0 -2V34M0 18Q-18 18 -20 4Q-4 4 0 18M0 26Q16 26 20 12Q4 12 0 26', 'fish' => 'M-34 0Q-8 -28 20 0Q-8 28 -34 0zM20 0L36 -14V14zM-20 -4v.5M-8 -10Q0 0 -8 10', 'eye' => 'M-34 0Q0 -34 34 0Q0 34 -34 0zM0 -11a11 11 0 100 22 11 11 0 000 -22z', 'key' => 'M0 -34a13 13 0 100 26 13 13 0 000 -26zM0 -8V34M0 34H14M0 22H11',
    ];
    $n = max(1, strlen($name));
    $motif = $sign['motif'] !== 'none';
    // the letters are as big as fit: 'Big Shoulders' runs to about half its size for each letter
    $size = (int)min($sign['frame'] === 'none' ? 118 : 90, max(38, ($motif ? 610 : 700) / ($n * 0.53)));
    $letters = '';
    foreach (str_split($name) as $i => $ch) {
        $letters .= $i + 1 === (int)$sign['dead'] ? "<tspan class='dead'>" . e($ch) . '</tspan>' : e($ch);
    }
    $o = "<svg class='sign s-{$sign['style']}" . ($lit ? '' : ' off') . "' viewBox='0 0 900 170' style='--neon:" . e($sign['colour']) . "' role='img' aria-label='" . e($name) . ", in lights'>";
    foreach ($frames as $k => $d) {
        $o .= $all || $k === $sign['frame'] ? "<g data-frame='{$k}'" . ($k === $sign['frame'] ? '' : " class='no'") . ">{$d}</g>" : '';
    }
    foreach ($motifs as $k => $d) {
        $o .= $all || $k === $sign['motif'] ? "<g data-motif='{$k}'" . ($k === $sign['motif'] ? '' : " class='no'") . " transform='translate(142 88)'><path class='tubing' d='{$d}'/></g>" : '';
    }
    $y = 88 + (int)round($size * 0.34);
    $x = $motif ? 484 : 450;
    return $o . "<text class='halo' x='{$x}' y='{$y}' font-size='{$size}' text-anchor='middle' xml:space='preserve'>{$letters}</text><text class='name' x='{$x}' y='{$y}' font-size='{$size}' text-anchor='middle' xml:space='preserve'>{$letters}</text></svg>";
}

/** A bill for an act: 240 by 320. */
function club_bill(array $a): string
{
    $seed = (int)array_search($a['key'], array_keys(club_cast()['acts']), true);
    [$paper, $ink, $lit] = ['nervous' => ['#C9D3CC', '#1D2A2A', '#7C9C94'], 'proud' => ['#E3C15A', '#1A1512', '#B4482F'], 'wild' => ['#C8452F', '#160F0D', '#F0C24B'], 'sweet' => ['#E7B8A2', '#2A1A1C', '#A23E48'], 'sharp' => ['#5FA08E', '#101B19', '#EBD9A0'], 'gloomy' => ['#3A4C74', '#0C101C', '#C6CBE0']][$a['temper']];
    $r = art_random($seed * 77 + 3);
    $r(0, 9);
    $back = match ($seed % 5) {
        0 => "<circle cx='120' cy='132' r='92' fill='{$lit}'/>",
        1 => "<path d='M120 246L-20 40V-20H40zM120 246L90 -20H150zM120 246L200 -20H260V40z' fill='{$lit}' opacity='.75'/>",
        2 => "<path d='M0 60h240v34H0zM0 120h240v34H0zM0 180h240v34H0z' fill='{$lit}' opacity='.7'/>",
        3 => "<path d='M0 246V90L240 20V246z' fill='{$lit}'/>",
        default => "<path d='M30 246V120a90 90 0 01180 0V246z' fill='{$lit}'/>",
    };
    $big = ['singer' => 1.75, 'piano' => 1.5, 'horn' => 1.75, 'magic' => 1.65, 'squeeze' => 1.75, 'duo' => 1.6, 'trio' => 1.45, 'band' => 1.32][$a['figure']];
    $skin = ['#D9A679', '#B97F55', '#8E5B3A', '#E8B78F', '#64402A'][$r(0, 4)];
    // the name on one line or two, whichever sits better
    $words = explode(' ', $a['name']);
    $cut = 1;
    for ($i = 1, $best = 99; $i < count($words); $i++) {
        $long = max(strlen(implode(' ', array_slice($words, 0, $i))), strlen(implode(' ', array_slice($words, $i))));
        [$best, $cut] = $long < $best ? [$long, $i] : [$best, $cut];
    }
    $two = array_filter([implode(' ', array_slice($words, 0, $cut)), implode(' ', array_slice($words, $cut))]);
    $size = (int)min(35, 212 / (0.5 * max(array_map('strlen', $two))));
    $o = "<svg class='bill' viewBox='0 0 240 320' aria-hidden='true'><path d='M0 0h240v320H0z' fill='{$paper}'/>{$back}<path d='M0 246h240v74H0z' fill='{$ink}'/><g transform='translate(" . (in_array($a['figure'], ['piano'], true) ? 98 : 118) . " 246) scale({$big})'>" . club_act_art($a['figure'], $seed, $ink, $lit === '#E7B8A2' ? '#A23E48' : ($a['temper'] === 'proud' ? '#8E2B22' : $paper), $skin) . '</g>';
    foreach (array_values($two) as $i => $t) {
        $o .= "<text x='120' y='" . (count($two) === 1 ? 294 : 278 + $i * ($size > 30 ? 32 : 28)) . "' font-size='{$size}' text-anchor='middle' fill='{$paper}'>" . e($t) . '</text>';
    }
    return $o . '</svg>';
}

/**
 * One room, 360 by 170, with its wall off. $x says what is going on: 'level', 'full' (nought to one), 'open', 'act' (a row of club_acts() or
 * null), 'cat', 'staff' => its bar, 'stock' => cases, 'seed'.
 */
function club_room_art(string $kind, array $x): string
{
    $level = max(1, min(3, $x['level']));
    $open = $x['open'];
    $seed = $x['seed'];
    $r = art_random($seed * 13 + strlen($kind) * 101 + 5);
    $r(0, 9);
    [$wall, $trim, $floor] = ['stage' => ['#3B1A22', '#2A1118', '#4A3020'], 'bar' => ['#20352F', '#162621', '#3A281B'], 'floor' => ['#2C2A48', '#1F1D35', '#5A3D26'], 'booth' => ['#3A2418', '#291810', '#2A1C14'], 'dress' => ['#5B4350', '#43303B', '#3A2A2A'], 'cellar' => ['#2B2622', '#221D1A', '#1C1815'],
        'office' => ['#39402E', '#282D20', '#3E2C1D'], 'cloak' => ['#2F3E4C', '#212C37', '#33271F'], 'kitchen' => ['#8B938C', '#5F6964', '#3A3A3C'], 'roof' => ['#141B30', '#141B30', '#35302C']][$kind] ?? ['#1F1E20', '#171618', '#24201D'];
    $lamp = fn (int $x, string $c = '#FFE19A'): string => "<path d='M{$x} 0v16' stroke='#0B0B0D' stroke-width='3'/><path d='M" . ($x - 14) . " 28l8 -12h12l8 12z' fill='#0B0B0D'/>" . ($open ? "<path d='M" . ($x - 6) . " 28a6 5 0 0012 0z' fill='#FFF3CF'/><path d='M" . ($x - 14) . " 28h28l46 112h-120z' fill='{$c}' opacity='.13'/>" : '');
    // people: as many as the night is full, in the places that this room has for them
    $crowd = function (array $places) use ($open, $x, $seed): string {
        if (!$open) {
            return '';
        }
        $o = '';
        $n = (int)round(count($places) * min(1, 0.12 + 0.95 * $x['full']));
        foreach (array_slice($places, 0, $n) as $i => [$px, $py, $pose]) {
            $o .= club_person($px, $py, $seed * 7 + $i * 13 + $px, $pose);
        }
        return $o;
    };
    $o = "<svg viewBox='0 0 360 170' preserveAspectRatio='xMidYMax slice' aria-hidden='true'><path d='M0 0h360v142H0z' fill='{$wall}'/>";
    if (in_array($kind, ['bar', 'booth', 'dress', 'office', 'cloak', 'floor'], true)) {
        for ($i = $r(8, 20), $step = ['bar' => 40, 'booth' => 26, 'dress' => 22, 'office' => 34, 'cloak' => 30, 'floor' => 52][$kind]; $i < 360; $i += $step) {
            $o .= "<path d='M{$i} 0v104' stroke='{$trim}' stroke-width='" . ($kind === 'dress' ? 8 : 3) . "' opacity='.6'/>";
        }
        $o .= "<path d='M0 104h360v38H0z' fill='{$trim}'/>";
    }
    $o .= "<path d='M0 142h360v28H0z' fill='{$floor}'/><path d='M0 142h360v3H0z' fill='#0005'/>";
    $crate = fn (int $cx, int $cy, string $c = '#7A5A36'): string => "<path d='M{$cx} {$cy}h34v24h-34z' fill='{$c}'/><path d='M{$cx} " . ($cy + 8) . "h34M{$cx} " . ($cy + 16) . "h34' stroke='#0006' stroke-width='2'/>";
    $o .= match ($kind) {
        'stage' => "<path d='M34 0h292v118H34z' fill='#1B0D12'/>" . ($open ? "<path d='M128 0L70 128H290L232 0z' fill='#FFE9B8' opacity='.2'/><ellipse cx='180' cy='126' rx='106' ry='9' fill='#FFE9B8' opacity='.3'/>" : '')
            . ($x['act'] !== null && $open ? "<g transform='translate(" . ($x['act']['figure'] === 'piano' ? 168 : 180) . " 124) scale(" . (['band' => .98, 'trio' => 1.02][$x['act']['figure']] ?? 1.08) . ")'><g class='playing'>" . club_act_art($x['act']['figure'], (int)array_search($x['act']['key'], array_keys(club_cast()['acts']), true), '#0B0A0C') . '</g></g>'
                : "<path d='M196 98h40v26h-40z' fill='#5B3A20'/><path d='M216 98q-2 -20 16 -34l16 20q-18 2 -32 14z' fill='#C99A3A'/><circle cx='232' cy='74' r='10' fill='#7A5A22'/><path d='M196 106h40' stroke='#0006' stroke-width='2'/>")
            . ($x['cat'] ? "<g transform='translate(70 124)'><path d='M-9 0q-3 -14 5 -18l-1 -9l5 4h5l5 -4l-1 10q5 7 2 17z' fill='#0B0A0C'/><path d='M10 -2q12 0 9 -12' stroke='#0B0A0C' stroke-width='3' fill='none'/><path d='M1 -19h2M7 -19h2' stroke='#F2CF6B' stroke-width='2'/></g>" : '')
            . "<path d='M0 0h360v14q-14 12 -30 0q-15 12 -30 0q-15 12 -30 0q-15 12 -30 0q-15 12 -30 0q-15 12 -30 0q-15 12 -30 0q-15 12 -30 0q-15 12 -30 0q-15 12 -30 0q-15 12 -30 0q-15 12 -30 0z' fill='#8E2230'/><path d='M0 0h58q6 70 -14 124H0zM360 0h-58q-6 70 14 124h44z' fill='#A82A3A'/><path d='M14 0q4 70 -4 124M34 0q6 70 -6 124M346 0q-4 70 4 124M326 0q-6 70 6 124' stroke='#7A1B28' stroke-width='5' fill='none'/>"
            . "<path d='M0 124h360v18H0z' fill='#6B4426'/><path d='M0 124h360v4H0z' fill='#8A5A33'/>" . implode('', array_map(fn (int $i): string => "<path d='M" . (40 + $i * 40) . " 142a8 8 0 0116 0z' fill='" . ($open && $level > 1 ? '#F2CF6B' : '#2A1C11') . "'/>", range(0, 6))) . ($level > 2 ? "<path d='M34 16h292' stroke='#D9A93A' stroke-width='4' stroke-dasharray='2 12' stroke-linecap='round'/>" : ''),
        'bar' => $lamp(70) . $lamp(290) . "<path d='M92 22h176v70H92z' fill='#0F1B18'/><path d='M100 28h160v58H100z' fill='#5E7A78' opacity='.55'/><path d='M92 54h176v5H92zM92 86h176v5H92z' fill='#7A5030'/>"
            . implode('', array_map(fn (int $i): string => $i < 6 + $level * 6 ? "<path d='M" . (98 + ($i % 12) * 14) . ' ' . ($i < 12 ? 86 : 54) . "v-15q0 -3 2.500 -4v-6h4v6q2.500 1 2.500 4v15z' fill='" . ['#8A3B1E', '#3F7D5E', '#C99A3A', '#4A5C82', '#B9C3BE'][($i * 7) % 5] . "'/>" : '', range(0, 23)))
            . ($open ? club_person(184, 132, 900 + $x['bar'], 'drink') : '') . "<path d='M54 106h252v8H54z' fill='#A36B3C'/><path d='M62 114h236v32H62z' fill='#5B361F'/><path d='M74 120h50v20H74zM132 120h50v20h-50zM190 120h50v20h-50zM248 120h42v20h-42z' fill='#472817'/>" . ($open ? "<path d='M120 98h7l-1 8h-5zM214 98h7l-1 8h-5z' fill='#F2D27A'/>" : '')
            . $crowd([[40, 158, 'lean'], [322, 158, 'drink'], [104, 163, 'stand'], [262, 163, 'drink'], [150, 165, 'stand'], [222, 166, 'lean'], [14, 164, 'drink'], [346, 165, 'stand']]),
        'floor' => ($open ? "<path d='M180 0v14' stroke='#0B0B0D' stroke-width='3'/><circle cx='180' cy='26' r='13' fill='#C9CCD0'/><path d='M168 22h24M168 30h24M176 14v24M184 14v24' stroke='#7C8490' stroke-width='1.500'/><path d='M170 36L60 142h50zM190 36L250 142h50zM180 40l-22 102h44z' fill='#C9B8FF' opacity='.12'/>" : "<path d='M180 0v14' stroke='#0B0B0D' stroke-width='3'/><circle cx='180' cy='26' r='13' fill='#5A5C66'/>") . "<path d='M24 34h40v50H24zM296 34h40v50h-40z' fill='#14132A'/><path d='M30 40h28v38H30zM302 40h28v38h-28z' fill='#4A4680'/>"
            . "<path d='M0 142h360l0 28H0z' fill='#8A5A33'/><path d='M0 156h360M40 142l-14 28M100 142l-8 28M160 142l-3 28M220 142l4 28M280 142l9 28M330 142l14 28' stroke='#5F3B1F' stroke-width='2'/>"
            . $crowd([[92, 154, 'dance'], [118, 158, 'dance'], [236, 154, 'dance'], [262, 159, 'dance'], [172, 160, 'dance'], [198, 156, 'dance'], [40, 162, 'dance'], [66, 158, 'dance'], [306, 163, 'dance'], [332, 158, 'dance'], [146, 164, 'dance'], [16, 156, 'stand']]),
        'booth' => "<path d='M180 0v44' stroke='#0B0B0D' stroke-width='3'/><path d='M164 58l8 -14h16l8 14z' fill='#2F6B4C'/>" . ($open ? "<path d='M164 58h32l70 84H94z' fill='#FFE19A' opacity='.16'/>" : '') . "<path d='M60 40q0 -10 10 -10h46q10 0 10 10v104H60zM234 40q0 -10 10 -10h46q10 0 10 10v104h-66z' fill='#6E1F24'/><path d='M74 42v60M93 42v60M112 42v60M248 42v60M267 42v60M286 42v60' stroke='#521418' stroke-width='3'/><path d='M60 106h66v38H60zM234 106h66v38h-66z' fill='#8A2A30'/>"
            . ($open ? club_person(104, 142, $seed + 41, 'sit') . club_person(254, 142, $seed + 77, 'sit') : '') . "<path d='M132 104h96v7h-96z' fill='#A36B3C'/><path d='M176 111h8v33h-8z' fill='#3A2213'/>" . ($open ? "<path d='M150 97h30l8 7h-46z' fill='#E6DAB9'/><path d='M158 100l10 -1l4 3' stroke='#8E2B22' stroke-width='1.500' fill='none'/><path d='M206 92h8v12h-8z' fill='#F2D27A' opacity='.85'/>" : ''),
        'dress' => "<path d='M112 20h136v88H112z' fill='#2A1D24'/><path d='M120 28h120v72H120z' fill='#A9B9C4'/><path d='M130 96l40 -64M150 98l40 -64' stroke='#fff' stroke-width='5' opacity='.3'/>" . implode('', array_map(fn (int $i): string => "<circle cx='" . (116 + $i * 16) . "' cy='24' r='4.500' fill='" . ($open && $i !== 6 ? '#FFE9AE' : '#6B5A4A') . "'/>", range(0, 8)))
            . "<path d='M96 112h168v8H96z' fill='#8A5A33'/><path d='M104 120h8v24h-8zM248 120h8v24h-8z' fill='#4A2D1A'/><path d='M128 112v-10h8v10zM144 112v-6h10v6zM214 112v-14h6v14z' fill='#8E2B22'/><path d='M30 40h54' stroke='#C9CCD0' stroke-width='3'/><path d='M36 40v104M78 40v104' stroke='#C9CCD0' stroke-width='2.500'/><path d='M42 42l-4 66h14l-2 -66zM56 42l-6 74h18l-4 -74z' fill='#2F6B5C'/><path d='M66 42l-2 62h14l-4 -62z' fill='#B98A2F'/>"
            . "<path d='M288 84q-4 -20 14 -22q18 2 14 22zM300 84h4v60h-4zM290 142h24v4h-24z' fill='#3A2426'/>" . ($open && $x['act'] !== null ? club_person(186, 160, $seed + 5, 'stand') : '') . ($level > 1 ? "<path d='M316 122h26v22h-26z' fill='#5E7A78'/><path d='M320 122q-4 -18 8 -26q14 8 10 26z' fill='#C4485A'/>" : ''),
        'cellar' => implode('', array_map(fn (int $i): string => "<path d='M" . (($i % 2) * 24) . ' ' . (12 + $i * 18) . "h360' stroke='#1A1613' stroke-width='2'/>", range(0, 7))) . "<path d='M0 0h360v10H0z' fill='#17130F'/>" . $lamp(180)
            . "<path d='M20 36h108v106H20z' fill='#3A2818'/>" . implode('', array_map(fn (int $i): string => "<circle cx='" . (32 + ($i % 6) * 17) . "' cy='" . (46 + intdiv($i, 6) * 18) . "' r='6.500' fill='" . ($i < min(30, $x['stock']) ? ['#3F7D5E', '#7C2F22', '#8A6A2A'][$i % 3] : '#1C1410') . "'/>", range(0, 29)))
            . implode('', array_map(fn (int $i): string => $i < min(6, intdiv($x['stock'] + 3, 4)) ? $crate(146 + ($i % 3) * 37, 118 - intdiv($i, 3) * 25) : '', range(0, 5))) . "<path d='M272 34h66v108h-66z' fill='#332C26'/><path d='M272 34h66v108h-66z' fill='none' stroke='#100D0B' stroke-width='" . ($level > 1 ? 2 : 4) . "' stroke-dasharray='" . ($level > 1 ? '3 4' : '0') . "'/><path d='M284 52h20M310 64h18M282 84h26M300 104h28M284 122h18' stroke='#1A1613' stroke-width='3'/>",
        'office' => $lamp(120) . "<path d='M24 20h52v124H24z' fill='#4A2D1A'/><circle cx='50' cy='46' r='17' fill='#E6DAB9'/><path d='M50 46v-11M50 46l8 5' stroke='#17130F' stroke-width='2.500'/><path d='M34 72h32v60H34z' fill='#20140B'/><path d='M50 72v34' stroke='#D9A93A' stroke-width='2'/><circle cx='50' cy='110' r='7' fill='#D9A93A'/>"
            . "<path d='M112 104h150v9H112z' fill='#8A5A33'/><path d='M118 113h40v31h-40zM216 113h40v31h-40z' fill='#5B3A20'/><path d='M130 96h38v8h-38zM134 88h34v8h-34z' fill='#7A2A1D'/><path d='M196 100l30 -5l8 9h-42z' fill='#E6DAB9'/><path d='M240 104v-18' stroke='#B98A2F' stroke-width='3'/><path d='M226 88q14 -16 28 0z' fill='#2F6B4C'/>" . ($open ? club_person(190, 146, $seed + 19, 'sit') : '')
            . "<path d='M288 " . (98 - $level * 14) . 'h48v' . (46 + $level * 14) . "h-48z' fill='#5E666B'/><circle cx='312' cy='" . (124 - $level * 7) . "' r='10' fill='#C9CCD0'/><path d='M312 " . (116 - $level * 7) . "v16M304 " . (124 - $level * 7) . "h16' stroke='#2A2D30' stroke-width='2.500'/>",
        'cloak' => $lamp(190) . "<path d='M20 30h200' stroke='#C9CCD0' stroke-width='4'/>" . implode('', array_map(fn (int $i): string => $i < ($open ? 3 + (int)round(8 * $x['full']) : 2) ? "<path d='M" . (32 + $i * 17) . " 32l-9 12v56h18v-56z' fill='" . ['#5A4A34', '#23242B', '#5A2A2C', '#6E6A60', '#2C4640'][($i * 3) % 5] . "'/>" : '', range(0, 10)))
            . "<path d='M20 18h200v5H20z' fill='#4A2D1A'/><path d='M30 18v-6h18v6zM70 18v-7h16v7zM116 18v-6h20v6zM166 18v-8h15v8z' fill='#121215'/><path d='M236 26h96v60h-96z' fill='#1B242D'/><path d='M250 38h12v5h-5l-1 8h-6zM284 38h12v5h-5l-1 8h-6zM250 62h12v5h-5l-1 8h-6z' fill='#8A9297'/><path d='M190 102h150v8H190z' fill='#A36B3C'/><path d='M198 110h134v34H198z' fill='#5B361F'/>"
            . ($open ? club_person(262, 124, $seed + 23, 'stand') . "<path d='M190 102h150v8H190zM198 110h134v34H198z' fill='#7A4A2A'/>" : '') . $crowd([[150, 160, 'stand'], [170, 164, 'stand'], [348, 162, 'stand']]),
        'kitchen' => implode('', array_map(fn (int $i): string => "<path d='M0 " . ($i * 18) . "h360' stroke='#737C76' stroke-width='1.500'/>", range(1, 6))) . $lamp(180) . "<path d='M40 34h140' stroke='#2A2D30' stroke-width='4'/><path d='M56 34v10M50 44h12l-2 24h-8zM92 34v10M92 58a13 13 0 110 .1zM132 34v8M124 42h16v18q-8 6 -16 0z' fill='#3A3F42' stroke='#2A2D30' stroke-width='2'/>"
            . "<path d='M30 98h130v46H30z' fill='#23262A'/><path d='M40 106h34v28H40zM82 106h34v28H82zM124 106h28v28h-28z' fill='" . ($open ? '#D9692E' : '#101214') . "'/><path d='M48 98v-14h26v14zM96 98v-8h36v8z' fill='#6C7378'/>" . ($open ? "<path d='M56 80q-6 -10 2 -18q8 -8 2 -18M112 86q-6 -8 2 -16q6 -8 0 -14' stroke='#fff' stroke-width='3' fill='none' opacity='.35'/>" : '')
            . ($open ? club_person(210, 146, $seed + 51, 'lean') . "<path d='M203 85q-3 -14 7 -14t7 14z' fill='#fff'/>" : '') . "<path d='M232 102h110v7H232z' fill='#C9CCD0'/><path d='M240 109h6v35h-6zM328 109h6v35h-6z' fill='#6C7378'/><path d='M250 102q14 -20 28 0zM288 102h34l-5 -8h-24z' fill='#E6DAB9'/>",
        'roof' => "<path d='M22 14h2M70 30h2M130 12h2M184 34h2M232 16h2M300 22h2M340 40h2M150 48h2' stroke='#fff' stroke-width='2' opacity='.7'/><circle cx='312' cy='34' r='14' fill='#E9E3CF'/><circle cx='318' cy='30' r='12' fill='#141B30'/><path d='M0 142V92h30v-22h26v30h30v-46h34v60h46v-28h30v20h40v-42h28v52h36v-26h30v14h30v38z' fill='#0D1322'/><path d='M38 80h5v6h-5zM96 64h5v6h-5zM106 82h5v6h-5zM204 98h5v6h-5zM246 74h5v6h-5zM256 94h5v6h-5zM308 100h5v6h-5z' fill='#F2C14E'/>"
            . "<path d='M0 40q90 34 180 4q90 34 180 -2' stroke='#0B0B0D' stroke-width='2' fill='none'/>" . implode('', array_map(fn (int $i): string => "<ellipse cx='" . (28 + $i * 50) . "' cy='" . [60, 68, 62, 56, 66, 64, 54][$i] . "' rx='10' ry='8' fill='" . ($open ? ['#F2C14E', '#E0705A', '#8FC7A6'][$i % 3] : '#3A3F4C') . "'/>", range(0, 6))) . "<path d='M0 116h360v6H0z' fill='#4A443E'/><path d='M0 122h360v20H0z' fill='#3E3833'/><path d='M20 122v20M60 122v20M100 122v20M140 122v20M180 122v20M220 122v20M260 122v20M300 122v20M340 122v20' stroke='#2A2522' stroke-width='4'/>"
            . $crowd([[70, 156, 'drink'], [96, 158, 'stand'], [264, 156, 'lean'], [290, 160, 'drink'], [170, 162, 'dance'], [196, 158, 'dance'], [30, 162, 'stand'], [334, 158, 'stand']]),
        default => $crate(60, 118) . $crate(96, 118, '#6A4E30') . $crate(78, 94) . "<path d='M250 142l20 -86h7l20 86h-7l-5 -22h-24l-5 22zM263 112h20l-10 -42z' fill='#5B4028'/><path d='M180 0v26' stroke='#0B0B0D' stroke-width='2'/><circle cx='180' cy='31' r='5' fill='#5A5040'/>",
    };
    return $o . '</svg>';
}

/** The pavement: the step, whoever is on the door, and as long a queue as there is. 1000 by 96. */
function club_street_art(array $x): string
{
    $open = $x['open'];
    $o = "<svg class='pavement' viewBox='0 0 1000 96' preserveAspectRatio='xMidYMax slice' aria-hidden='true'><path d='M0 0h1000v78H0z' fill='#1A1719'/><path d='M0 20h1000M0 40h1000M0 60h1000' stroke='#231F21' stroke-width='2'/><path d='M452 0h96v78h-96z' fill='#0B0B0D'/><path d='M460 6h38v72h-38zM502 6h38v72h-38z' fill='" . ($open ? '#C98F3A' : '#241E1C') . "'/><path d='M466 14h26v26h-26zM508 14h26v26h-26z' fill='" . ($open ? '#FFE3A0' : '#17130F') . "'/>"
        . ($open ? "<path d='M452 78L380 96H620L548 78z' fill='#FFE3A0' opacity='.16'/>" : '') . "<path d='M0 78h1000v5H0z' fill='#4A464A'/><path d='M0 83h1000v13H0z' fill='#2A282C'/>";
    foreach ([110, 890] as $l) {
        $o .= "<path d='M{$l} 78V12' stroke='#0B0B0D' stroke-width='5'/><path d='M" . ($l - 12) . " 12h24l-5 -9h-14z' fill='#0B0B0D'/><path d='M" . ($l - 9) . " 12h18l-3 11h-12z' fill='#F2CF6B'/><path d='M" . ($l - 9) . " 22h18l34 56h-86z' fill='#F2CF6B' opacity='.12'/>";
    }
    if ($open) {
        $o .= club_person(566, 80, 700 + $x['door'], 'stand', 1.12);
        $n = (int)round(11 * max(0, $x['full'] - 0.1));
        for ($i = 0; $i < $n; $i++) {
            $o .= club_person(430 - $i * 27, 80 + ($i % 2) * 2, $x['seed'] * 3 + $i * 17, $i % 4 === 2 ? 'drink' : 'stand');
        }
        $o .= "<path d='M700 74q0 -9 10 -11l14 -17h46l17 17q18 2 18 14v3H700z' fill='#141B26'/><path d='M730 50h17v13h-28zM752 50h15l11 13h-26z' fill='#6A87A0'/><circle cx='724' cy='77' r='8' fill='#0B0B0D' stroke='#6F6B62' stroke-width='2'/><circle cx='782' cy='77' r='8' fill='#0B0B0D' stroke='#6F6B62' stroke-width='2'/><path d='M742 46v-6h16v6z' fill='#F2CF6B'/>";
    }
    return $o . '</svg>';
}

/** A house front with nobody in it, for somebody who has not got one yet. 900 by 300. */
function club_empty_art(): string
{
    return "<svg class='to-let' viewBox='0 0 900 300' preserveAspectRatio='xMidYMax slice' aria-hidden='true'><path d='M0 0h900v262H0z' fill='#12131B'/><path d='M0 262V120h90v-40h70v182zM740 262V96h60V60h100v202z' fill='#0C0D13'/><path d='M30 150h14v20H30zM110 110h14v20h-14zM820 90h14v20h-14zM860 140h14v20h-14z' fill='#E3B53A' opacity='.6'/>"
        . "<path d='M180 262V40h540v222z' fill='#2A2224'/><path d='M168 28h564v16H168z' fill='#3A3032'/><path d='M200 62h70v64h-70zM310 62h70v64h-70zM520 62h70v64h-70zM630 62h70v64h-70z' fill='#0E0D10'/><path d='M196 126h78v7h-78zM306 126h78v7h-78zM516 126h78v7h-78zM626 126h78v7h-78z' fill='#3A3032'/><path d='M200 62l70 64M380 62l-70 64' stroke='#3E3436' stroke-width='6'/>"
        . "<path d='M230 146h440v34H230z' fill='#17130F'/><path d='M230 146h440v34H230z' fill='none' stroke='#4A3E3A' stroke-width='3'/><path d='M404 194h92v68h-92z' fill='#0B0B0D'/><path d='M410 200h38v62h-38zM452 200h38v62h-38z' fill='#3B1F1B'/><path d='M200 196h170v66H200zM530 196h170v66H530z' fill='#0E0D10'/><path d='M196 214l178 18M196 246l178 -14M526 210l178 26M526 248l178 -16' stroke='#5B4028' stroke-width='9'/>"
        . "<g transform='rotate(-5 600 226)'><path d='M556 200h92v50h-92z' fill='#E6DAB9'/><text x='602' y='222' text-anchor='middle' font-size='20' fill='#221C12'>TO LET</text><text x='602' y='241' text-anchor='middle' font-size='13' fill='#7A2A1D'>ask Fitch</text></g><path d='M0 262h900v8H0z' fill='#4A464A'/><path d='M0 270h900v30H0z' fill='#232126'/>" . club_person(470, 268, 4, 'lean', 1.15) . "<path d='M120 262V136' stroke='#0B0B0D' stroke-width='6'/><path d='M106 136h28l-6 -12h-16z' fill='#0B0B0D'/><path d='M109 136h22l-4 14h-14z' fill='#F2CF6B'/><path d='M109 148h22l44 114H65z' fill='#F2CF6B' opacity='.1'/></svg>";
}

/** Somebody on the staff, from the chest up: 72 by 84. */
function club_portrait(string $who): string
{
    $r = art_random(crc32('club|' . $who) & 0xFFFFFF);
    $r(0, 9);
    $as = [      // skin, hair, coat, hair or hat, what else
        'gethin' => ['#D9A679', '#3A2517', '#4A5C82', 'short', 'scarf'], 'mags' => ['#E8B78F', '#7A2E1D', '#2C4640', 'bun', ''], 'bishop' => ['#8E5B3A', '#17130F', '#17181C', 'bald', 'collar'], 'lenny' => ['#F0C8A0', '#6B4423', '#6B5A3A', 'flat', 'coat'], 'ivo' => ['#E8B78F', '#A9793B', '#5A2A2C', 'crop', 'scar'],
        'sal' => ['#B97F55', '#17130F', '#E9E3D2', 'short', 'apron'], 'concha' => ['#B97F55', '#17130F', '#8E2B22', 'long', 'rings'], 'aldous' => ['#64402A', '#8C8880', '#E9E3D2', 'short', 'glasses'], 'peg' => ['#F0C8A0', '#A9793B', '#5B4350', 'bun', 'apron'], 'roman' => ['#D9A679', '#17130F', '#20352F', 'wave', ''],
        'edie' => ['#F0C8A0', '#7A2E1D', '#3B3F63', 'long', 'collar'], 'castor' => ['#D9A679', '#8C8880', '#17181C', 'wave', 'tie'], 'hollis' => ['#8E5B3A', '#17130F', '#5F6964', 'crop', 'tie'], 'minna' => ['#E8B78F', '#8E5A2B', '#7A3A56', 'bun', 'rings'], 'tobit' => ['#F0C8A0', '#A9793B', '#3A3532', 'flat', 'tie'],
        'fitch' => ['#E8B78F', '#B9B5AC', '#4A4B50', 'bald', 'moustache'],
    ][$who] ?? ['#D9A679', '#3A2517', '#23242B', 'short', ''];
    [$skin, $hair, $coat, $top, $with] = $as;
    $back = ['#3A2418', '#20352F', '#2C2A48', '#39402E', '#43303B'][$r(0, 4)];
    $o = "<svg class='portrait' viewBox='0 0 72 84' aria-hidden='true'><path d='M0 0h72v84H0z' fill='{$back}'/>" . ($top === 'long' ? "<path d='M17 62V32q0 -20 19 -20t19 20v30z' fill='{$hair}'/>" : '') . ($top === 'bun' ? "<circle cx='36' cy='11' r='8' fill='{$hair}'/>" : '')
        . "<path d='M8 84q0 -24 20 -26h16q20 2 20 26z' fill='{$coat}'/><path d='M29 48h14v13q-7 6 -14 0z' fill='{$skin}'/><path d='M29 53q7 6 14 0v4q-7 5 -14 0z' fill='#0002'/><ellipse cx='36' cy='36' rx='13' ry='16' fill='{$skin}'/>";
    $o .= match ($top) {
        'bald' => "<path d='M22 38q-2 -4 1 -7l1 9zM50 38q2 -4 -1 -7l-1 9z' fill='{$hair}'/>", 'flat' => "<path d='M20 28q2 -13 17 -13q14 0 16 11l5 3H20z' fill='#6E6A60'/>", 'crop' => "<path d='M23 31q-1 -13 13 -13t13 13q-13 -7 -26 0z' fill='{$hair}'/>", 'bun', 'long' => "<path d='M21 38q-3 -22 15 -22t15 22q-2 -13 -13 -14q-14 2 -17 14z' fill='{$hair}'/>",
        'wave' => "<path d='M22 34q-4 -20 13 -20q18 -2 16 19q-3 -8 -9 -9q-12 3 -16 1q-3 3 -4 9z' fill='{$hair}'/>", default => "<path d='M22 33q-2 -17 14 -17t14 17q-3 -7 -10 -8q-13 0 -18 8z' fill='{$hair}'/>",
    };
    $o .= "<path d='M28 34h5M39 34h5' stroke='#17130F' stroke-width='2.500' stroke-linecap='round'/><path d='M27 30h7M38 30h7' stroke='{$hair}' stroke-width='1.800'/><path d='M36 35v6h-3M32 46h8' stroke='#0007' stroke-width='1.600' fill='none'/>";
    return $o . match ($with) {
        'scarf' => "<path d='M25 56q11 8 22 0v8q-11 6 -22 0z' fill='#8E2B22'/><path d='M40 62l5 20h-8z' fill='#8E2B22'/>", 'collar' => "<path d='M28 58l8 8l8 -8l3 7l-11 6l-11 -6z' fill='#E9E3D2'/>", 'coat' => "<path d='M22 60l-8 24h10l4 -22zM50 60l8 24H48l-4 -22z' fill='#4A3A22'/>", 'scar' => "<path d='M44 37l3 8' stroke='#9A4A3A' stroke-width='1.600'/>",
        'apron' => "<path d='M26 62h20l4 22H22z' fill='#8A9297'/><path d='M27 62l3 -5M45 62l-3 -5' stroke='#8A9297' stroke-width='2'/>", 'rings' => "<circle cx='22' cy='44' r='3' fill='none' stroke='#D9A93A' stroke-width='1.800'/><circle cx='50' cy='44' r='3' fill='none' stroke='#D9A93A' stroke-width='1.800'/>", 'glasses' => "<path d='M25 34a5 5 0 1010 0a5 5 0 10-10 0zM37 34a5 5 0 1010 0a5 5 0 10-10 0zM35 34h2' fill='none' stroke='#D9A93A' stroke-width='1.500'/>",
        'tie' => "<path d='M29 58l7 8l7 -8v5l-7 21l-7 -21z' fill='#E9E3D2'/><path d='M34 65h4l3 15l-5 4l-5 -4z' fill='#8E2B22'/>", 'moustache' => "<path d='M27 45q5 -6 9 -2q4 -4 9 2q-5 1 -9 0q-4 1 -9 0z' fill='{$hair}'/>", default => '',
    } . '</svg>';
}
