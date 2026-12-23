<?php
declare(strict_types=1);

/**
 * LMCodes: the night roads, drawn. convoy_map_art() is the whole country at once, as it would be on the wall of the yard, with whatever
 * lorry belongs to whoever is looking; convoy_hold_art() is a hold-up from the side of the road. Nothing here reads the database, and nothing
 * draws what the person looking is not meant to know: that is decided in ConvoyView.php.
 */

/** A lorry from the side, facing right, about 120 by 62 with its wheels at y = 0. $o: 'sort', 'paint', 'low', 'open', 'lamps', 'key' => who drives. */
function convoy_lorry_art(array $o): string
{
    $sort = $o['sort'];
    $len = ['van' => 62, 'lorry' => 84, 'heavy' => 112][$sort];
    $paint = $o['paint'] ?? '#5B5E55';
    $dark = art_mix($paint, '#000000', 45);
    $drop = ($o['low'] ?? 0) ? 5 : 0;
    $top = $sort === 'van' ? 40 : 46;
    $body = $sort === 'van'
        ? "<path d='M0 " . (-12 + $drop) . "V" . (-$top + 4 + $drop) . "Q0 " . (-$top + $drop) . " 5 " . (-$top + $drop) . "H{$len}V" . (-12 + $drop) . "Z' fill='{$paint}'/><path d='M4 " . (-26 + $drop) . "H" . ($len - 4) . "' stroke='{$dark}' stroke-width='2'/>"
        : "<path d='M0 " . (-14 + $drop) . "V" . (-22 + $drop) . "H{$len}V" . (-14 + $drop) . "Z' fill='{$dark}'/>" . (($o['open'] ?? 0)
            ? "<path d='M2 " . (-22 + $drop) . "V" . (-40 + $drop) . "H20V" . (-32 + $drop) . "H40V" . (-44 + $drop) . "H58V" . (-34 + $drop) . "H" . ($len - 6) . "V" . (-22 + $drop) . "Z' fill='#8A6A3A'/><path d='M2 " . (-31 + $drop) . "H" . ($len - 6) . "M20 " . (-22 + $drop) . "V" . (-40 + $drop) . "M40 " . (-22 + $drop) . "V" . (-44 + $drop) . "M58 " . (-22 + $drop) . "V" . (-44 + $drop) . "' stroke='#5A431F' stroke-width='2' fill='none'/>"
            : "<path d='M1 " . (-22 + $drop) . "V" . (-$top + 6 + $drop) . "Q" . ($len / 2) . " " . (-$top - 8 + $drop) . " " . ($len - 3) . " " . (-$top + 6 + $drop) . "V" . (-22 + $drop) . "Z' fill='{$paint}'/><path d='M" . ($len * .27) . " " . (-$top + 1 + $drop) . "V" . (-22 + $drop) . "M" . ($len * .52) . " " . (-$top - 1 + $drop) . "V" . (-22 + $drop) . "M" . ($len * .77) . " " . (-$top + 1 + $drop) . "V" . (-22 + $drop) . "' stroke='{$dark}' stroke-width='2'/>");
    $c = $len + 2;
    $cab = "<path d='M{$c} -12V-40H" . ($c + 18) . "L" . ($c + 26) . " -26H" . ($c + 34) . "V-12Z' fill='{$dark}'/><path d='M" . ($c + 5) . " -36H" . ($c + 16) . "L" . ($c + 21) . " -26H" . ($c + 5) . "Z' fill='" . (($o['lamps'] ?? 1) ? '#C9A860' : '#1C1F26') . "'/>"
        . "<circle cx='" . ($c + 11) . "' cy='-30' r='3.500' fill='#15161A'/><rect x='" . ($c + 31) . "' y='-24' width='4' height='6' fill='" . (($o['lamps'] ?? 1) ? '#FFE7A8' : '#3A3B40') . "'/>";
    $wheels = '';
    foreach ($sort === 'heavy' ? [16, 36, $c + 17] : [16, $c + 17] as $x) {
        $wheels .= "<g transform='translate({$x} -9)'><circle r='10' fill='#0C0C0E'/><circle r='4.500' fill='#6B675D'/><path class='cv-hub' d='M-4 0H4M0 -4V4' stroke='#0C0C0E' stroke-width='1.500'/></g>";
    }
    return $cab . $body . $wheels;
}

/** How long that drawing is. */
function convoy_lorry_long(string $sort): int
{
    return ['van' => 62, 'lorry' => 84, 'heavy' => 112][$sort] + 38;
}

/** What stands by the road half way along each stretch. Drawn around 0, 0, about 60 wide. */
function convoy_place_art(string $road): string
{
    $ink = '#8F897B';
    $lit = '#F0C75A';
    return match ($road) {
        'bridge' => "<path d='M-34 8H34' stroke='{$ink}' stroke-width='5'/><path d='M-30 10V20M30 10V20M-12 10A12 12 0 0 1 12 10' stroke='{$ink}' stroke-width='5' fill='none'/><path d='M-14 5V-20H2V5Z' fill='#4A463D'/><path d='M-18 -20L-6 -31L6 -20Z' fill='{$ink}'/><rect x='-10' y='-14' width='8' height='8' fill='{$lit}'/><path d='M6 -2L34 -14' stroke='#C9C2AF' stroke-width='3'/>",
        'moor' => "<path d='M-34 12Q-20 -4 -6 8Q8 -8 34 12' stroke='#5E6555' stroke-width='4' fill='none'/><path d='M-26 20H26' stroke='#5E6555' stroke-width='3'/><path d='M2 0V-14' stroke='{$ink}' stroke-width='3'/><circle class='cv-lamp' cx='2' cy='-19' r='4.500' fill='{$lit}'/>",
        'wood' => implode('', array_map(fn (array $t): string => "<path d='M{$t[0]} {$t[1]}l-10 22h20Z' fill='{$t[2]}'/><path d='M{$t[0]} " . ($t[1] + 22) . "v6' stroke='#2B2A22' stroke-width='3'/>", [[-26, -14, '#34412F'], [-10, -24, '#3F4D38'], [8, -18, '#34412F'], [25, -10, '#3F4D38'], [-2, -4, '#48583F']])),
        'pass' => "<path d='M-40 18L-16 -24L0 4L14 -16L40 18Z' fill='#45433E'/><path d='M-16 -24L-24 -10L-16 -14L-9 -8Z M14 -16L7 -6L14 -9L22 -5Z' fill='#C9C5B8'/>",
        'cafe' => "<path d='M-26 14V-8H26V14Z' fill='#4A3B34'/><path d='M-31 -8L-24 -20H24L31 -8Z' fill='#7A3B32'/><rect x='-20' y='-3' width='17' height='11' fill='{$lit}'/><rect x='6' y='-3' width='10' height='17' fill='#2A2220'/><path class='cv-smoke' d='M15 -20V-30Q15 -36 21 -38' stroke='{$ink}' stroke-width='3' fill='none'/>",
        'quarry' => "<path d='M-34 16V-14H-18V-5H-4V4H12V11H34V16Z' fill='#8B877A'/><path d='M16 11L28 -20M28 -20L38 -12M28 -20V-4' stroke='{$ink}' stroke-width='3' fill='none'/>",
        'hill' => "<path d='M-38 18Q-4 -24 38 18Z' fill='#3E4136'/><path d='M-2 -2V-32H14M14 -32V-24' stroke='{$ink}' stroke-width='3.500' fill='none'/>",
        'crossing' => "<path d='M-20 14V-16M20 14V-16' stroke='{$ink}' stroke-width='4'/><path d='M-20 -4H20' stroke='#D8D2C2' stroke-width='5'/><path d='M-14 -4H-6M2 -4H10' stroke='#A63A32' stroke-width='5'/><circle class='cv-lamp' cx='-20' cy='-20' r='4' fill='#E2574C'/><circle class='cv-lamp' cx='20' cy='-20' r='4' fill='#E2574C'/>",
        'marsh' => "<path d='M-32 12Q-22 6 -12 12T8 12T30 12' stroke='#4C6470' stroke-width='3' fill='none'/><path d='M-20 6V-14M-14 7V-9M4 6V-18M10 7V-11M22 6V-13' stroke='#7C7A5C' stroke-width='2.500'/><path d='M4 -18v-7M-20 -14v-6' stroke='#A08D5A' stroke-width='5'/>",
        default => "<ellipse cx='0' cy='10' rx='38' ry='11' fill='#26394A'/><path d='M-6 10V-12L1 -30L8 -12V10Z' fill='#6D6A60'/><circle cx='1' cy='-8' r='3.500' fill='{$lit}'/><path d='M-24 13H-12M14 14H28' stroke='#5D7C90' stroke-width='2'/>",
    };
}

/** Where the drawing of a place and its name go, from the middle of its stretch: [dx, dy, name's dx, dy, anchor]. */
const MCC_CONVOY_PLATES = [
    'bridge' => [0, -30, 0, 38, 'middle'], 'moor' => [-50, 0, -88, 44, 'start'], 'wood' => [48, 4, 56, -46, 'middle'], 'pass' => [0, -36, 6, 26, 'middle'], 'cafe' => [-46, -12, -38, 30, 'middle'],
    'quarry' => [52, 0, 90, 42, 'end'], 'hill' => [4, 42, 6, 88, 'middle'], 'crossing' => [54, 0, 88, 42, 'middle'], 'marsh' => [-56, 6, -146, 48, 'start'], 'lake' => [58, 4, 88, 48, 'end'],
];

/** A town: a few roofs and lit windows, more for the bigger ones. */
function convoy_town_art(int $n): string
{
    $r = art_random($n * 71 + 3);
    $o = '';
    $many = [1 => 9, 6, 7, 8, 5, 7][$n] ?? 6;
    for ($i = 0; $i < $many; $i++) {
        $x = (int)round(-34 + 68 * $i / ($many - 1)) + $r(-2, 2) - 5;
        $h = 14 + $r(0, 12) + (int)(16 - abs($x + 5) / 2.2);
        $o .= "<path d='M{$x} 0V-{$h}" . ($r(0, 1) ? "l5 -6l5 6" : 'h10') . "V0Z' fill='" . ['#57534A', '#6A655A', '#474339'][$i % 3] . "'/>";
        if ($r(0, 2) > 0) {
            $o .= "<path d='M" . ($x + 4) . ' -' . $r(5, max(6, $h - 5)) . "h3' stroke='#F2C14E' stroke-width='4'/>";
        }
    }
    return $n === 4 ? $o . "<path d='M-22 0V-48M-8 0V-54' stroke='#57534A' stroke-width='6'/><path class='cv-smoke' d='M-22 -50q2 -10 12 -10M-8 -56q2 -10 14 -9' stroke='#6A655A' stroke-width='4' fill='none'/>" : $o;
}

/**
 * The map. $o:
 *   'way' and 'from'   the stretches one's own lorries take
 *   'pos', 'was'       how much of it is behind them now, and when one last looked (0 to 1, null for none), 'rate' what they do in an hour, 'rolls'
 *   'decoy'            the way of the empty one
 *   'talk'             road => how many characters are said to be there
 *   'mine'             the stretch one is lying beside
 *   'yes', 'no'        stretches known to be on somebody's way, or not
 *   'sort', 'paint'    what the lorry looks like
 *   'phase'            the hour
 */
function convoy_map_art(array $o): string
{
    $o += ['way' => [], 'from' => 0, 'pos' => null, 'was' => null, 'rate' => 0, 'rolls' => false, 'decoy' => [], 'talk' => [], 'mine' => '', 'yes' => [], 'no' => [], 'sort' => 'lorry', 'paint' => '#D4AF37', 'towns' => [], 'phase' => 'night', 'link' => ''];
    $land = ['dawn' => '#25231F', 'day' => '#2A2A25', 'dusk' => '#221E1B', 'night' => '#1A1A1B'][$o['phase']] ?? '#1A1A1B';
    $sea = ['dawn' => '#1B2833', 'day' => '#20313D', 'dusk' => '#18222C', 'night' => '#101A23'][$o['phase']] ?? '#101A23';
    $svg = "<svg class='cv-map' viewBox='0 0 " . MCC_CONVOY_W . ' ' . MCC_CONVOY_H . "' role='img' aria-label='" . e($o['label'] ?? 'The roads between six towns') . "'>";
    $svg .= "<rect width='760' height='860' fill='{$land}'/>";
    // the sea on the left and at the bottom, with its soundings
    $svg .= "<path d='M0 0H44Q70 90 40 170T52 330Q84 396 62 462T96 590Q124 690 214 752T430 806Q540 800 620 826T760 812V860H0Z' fill='{$sea}'/>";
    $svg .= "<path d='M22 0Q46 92 18 172T30 334Q60 398 40 464T74 602Q104 710 202 774T430 830Q536 822 616 846' fill='none' stroke='#C9D6DE' stroke-opacity='.13' stroke-width='2'/><path d='M4 40Q22 100 0 170M8 340Q36 400 18 468T52 614Q84 730 190 796T420 852' fill='none' stroke='#C9D6DE' stroke-opacity='.09' stroke-width='2'/>";
    // high ground, by its contours
    foreach ([[372, 96, 150, 62], [598, 268, 110, 74], [520, 440, 84, 44], [690, 60, 90, 60]] as [$x, $y, $rx, $ry]) {
        foreach ([1, .72, .44] as $k) {
            $svg .= "<ellipse cx='{$x}' cy='{$y}' rx='" . round($rx * $k) . "' ry='" . round($ry * $k) . "' fill='none' stroke='#C8B68A' stroke-opacity='.13' stroke-width='2'/>";
        }
    }
    // the river under the toll bridge, the reservoir, and the railway
    $svg .= "<path d='M262 300Q236 350 256 396T240 500Q206 540 166 600T108 650' fill='none' stroke='{$sea}' stroke-width='16' stroke-linecap='round'/>";
    $svg .= "<path d='M664 560Q724 566 734 616T690 690Q650 700 640 650T664 560Z' fill='{$sea}'/>";
    $svg .= "<path d='M760 540Q560 560 400 590T96 556' fill='none' stroke='#5F5A4F' stroke-width='3'/><path d='M760 540Q560 560 400 590T96 556' fill='none' stroke='#5F5A4F' stroke-width='11' stroke-dasharray='2 12'/>";
    $trees = art_random(41);
    for ($i = 0; $i < 46; $i++) {
        [$x, $y] = [$trees(232, 366), $trees(214, 352)];
        $svg .= "<path d='M{$x} {$y}l-5 11h10Z' fill='#2C372A'/>";
    }
    for ($i = 0; $i < 34; $i++) {
        [$x, $y] = [$trees(74, 210), $trees(210, 372)];
        $svg .= "<path d='M{$x} {$y}h" . $trees(7, 16) . "' stroke='#39402F' stroke-width='2'/>";
    }
    // the roads
    $in = array_fill_keys($o['way'], 'way');
    foreach (MCC_CONVOY_ROADS as $road => $_) {
        $d = convoy_path(convoy_line($road));
        $cls = isset($in[$road]) ? ' way' : (in_array($road, $o['decoy'], true) ? ' decoy' : (in_array($road, $o['yes'], true) ? ' yes' : (in_array($road, $o['no'], true) ? ' no' : '')));
        $svg .= "<g class='cv-road{$cls}' data-road='{$road}'><path class='a' d='{$d}'/><path class='b' d='{$d}'/></g>";
    }
    if ($o['pos'] !== null && $o['way']) {
        $line = convoy_way_line($o['way'], $o['from']);
        if ($o['pos'] > 0.001) {
            $svg .= "<path class='cv-done' d='" . convoy_path($line, (float)$o['pos']) . "'/>";
        }
        if ($o['was'] !== null && $o['pos'] - $o['was'] > 0.004) {
            $svg .= "<path class='cv-since' id='cv-since' d='" . convoy_path($line, (float)$o['pos'], (float)$o['was']) . "'/>";
        }
    }
    foreach (MCC_CONVOY_ROADS as $road => $x) {
        [$mx, $my] = convoy_at(convoy_line($road), 0.5);
        [$dx, $dy, $nx, $ny, $anchor] = MCC_CONVOY_PLATES[$road];
        [$mx, $my] = [round($mx), round($my)];
        $svg .= "<g transform='translate(" . ($mx + $dx) . ' ' . ($my + $dy) . ")'>" . convoy_place_art($road) . '</g>'
            . "<text class='cv-place' x='" . ($mx + $nx) . "' y='" . ($my + $ny) . "' text-anchor='{$anchor}'>" . e(ucfirst(str_replace(['the ', '\'s cafe'], ['', '\'s'], $x['name']))) . '</text>';
        if (isset($o['talk'][$road])) {
            $svg .= "<g class='cv-talk' transform='translate({$mx} {$my})'><circle r='15'/><text y='8' text-anchor='middle'>?</text></g>";
        }
        if (in_array($road, $o['yes'], true) || in_array($road, $o['no'], true)) {
            $svg .= "<g class='cv-know' transform='translate({$mx} {$my})'><circle r='15'/><path d='" . (in_array($road, $o['yes'], true) ? 'M-7 0L-2 6L8 -6' : 'M-6 -6L6 6M6 -6L-6 6') . "'/></g>";
        }
        if ($o['mine'] === $road) {
            $svg .= "<g class='cv-mine' transform='translate({$mx} {$my})'><circle r='21'/><path d='M-13 0Q0 -13 13 0Q0 13 -13 0Z'/><circle class='p' r='4.500'/></g>";
        }
    }
    foreach (MCC_CONVOY_TOWNS as $n => [$x, $y, $side]) {
        $ends = $o['way'] ? ($n === $o['from'] ? ' from' : ($n === ($o['to'] ?? 0) ? ' to' : '')) : ($n === ($o['from'] ?: -1) ? ' from' : ($n === ($o['to'] ?? 0) ? ' to' : ''));
        $svg .= "<g class='cv-town{$ends}' data-town='{$n}' transform='translate({$x} {$y})'><circle r='13'/><g transform='translate(0 -13)'>" . convoy_town_art($n) . "</g><text y='" . ($side === 's' ? 44 : -62) . "' text-anchor='middle'>" . e($o['towns'][$n]['name'] ?? '') . '</text></g>';
    }
    if ($o['pos'] !== null && $o['way']) {
        [$x, $y, $a] = convoy_at($line, (float)$o['pos']);
        $left = cos(deg2rad($a)) < 0;
        $long = convoy_lorry_long($o['sort']);
        $svg .= "<g id='cv-lorry' class='cv-lorry" . ($o['rolls'] ? ' rolls' : '') . "' data-pos='" . round((float)$o['pos'], 5) . "' data-was='" . round((float)($o['was'] ?? $o['pos']), 5) . "' data-rate='" . round((float)$o['rate'], 5) . "' data-long='{$long}' transform='translate(" . round($x, 1) . ' ' . round($y, 1) . ")'>"
            . "<circle class='cv-ring' r='15'/><g class='body' transform='" . ($left ? 'scale(-1 1)' : 'scale(1)') . "'><path class='cv-beam' d='M" . ($long / 2) . " -20L" . ($long / 2 + 88) . " -46V14Z'/><g transform='translate(" . (-$long / 2) . " -8)'>" . convoy_lorry_art(['sort' => $o['sort'], 'paint' => $o['paint'], 'low' => 1]) . '</g></g></g>'
            . "<path id='cv-line' d='" . convoy_path($line) . "' fill='none' stroke='none'/>";
    }
    return $svg . '</svg>';
}

/** Somebody standing in the road, from the side, feet at 0. $arms: 'gun', 'lamp', 'up' or 'wave'. Facing left if $left. */
function convoy_figure(int $x, string $arms, bool $left = false, string $coat = '#403A32', string $hat = 'hat'): string
{
    $a = match ($arms) {
        'gun' => "<path d='M2 -38L24 -40' stroke='{$coat}' stroke-width='6'/><path d='M20 -42H42' stroke='#6B675D' stroke-width='3'/>",
        'lamp' => "<path d='M2 -38L20 -46' stroke='{$coat}' stroke-width='6'/><path d='M22 -48V-38' stroke='#8F897B' stroke-width='2'/><circle class='cv-lamp' cx='22' cy='-33' r='6' fill='#FFE08A'/>",
        'wave' => "<path d='M2 -38L18 -58' stroke='{$coat}' stroke-width='6'/><path d='M18 -58q10 -8 16 2q6 6 12 -2' stroke='#A8433A' stroke-width='5' fill='none'/>",
        default => "<path d='M-4 -38L-14 -60M4 -38L14 -60' stroke='{$coat}' stroke-width='6'/>",
    };
    return "<g transform='translate({$x} 0)" . ($left ? ' scale(-1 1)' : '') . "'><path d='M-7 0L-5 -20H5L8 0' stroke='{$coat}' stroke-width='6' fill='none'/><path d='M-10 -16L-8 -44H8L10 -16Z' fill='{$coat}'/>{$a}<circle cx='1' cy='-52' r='7' fill='#B9977A'/>"
        . ($hat === 'helmet' ? "<path d='M-8 -54Q-7 -68 1 -68T10 -54Z' fill='#1B2A3F'/><path d='M1 -68V-71' stroke='#C9C2AF' stroke-width='3'/>" : "<path d='M-11 -55H13L8 -57V-64H-5V-57Z' fill='#141416'/>") . '</g>';
}

/**
 * A hold-up, 1000 by 330, the column coming from the left. $o: 'fight' (ConvoyFight.php), 'cars' => what each looks like (sort, paint), 'side' => 'c'
 * or 'r': only the column knows what is in what is still shut.
 */
function convoy_hold_art(array $o): string
{
    $s = $o['fight'];
    $road = $s['road'];
    $dark = $s['dark'] || $s['fog'];
    [$top, $mid, $low] = art_sky($dark ? 'night' : 'dusk', $s['fog'] ? 'fog' : '');
    $n = count($s['cars']);
    $svg = "<svg class='cv-hold-art' viewBox='0 0 1000 330' role='img' aria-label='" . e($o['label'] ?? 'Lorries stopped on a road') . "' preserveAspectRatio='xMidYMax slice'><rect width='1000' height='330' fill='{$top}'/>"
        . "<rect y='70' width='1000' height='60' fill='" . art_mix($top, $mid, 40) . "'/><rect y='130' width='1000' height='50' fill='" . art_mix($top, $mid, 75) . "'/><rect y='180' width='1000' height='60' fill='{$mid}'/>";
    $r = art_random(crc32($road) % 9973);
    $far = art_mix($mid, '#000000', 30);
    $near = art_mix($mid, '#000000', 60);
    // the place itself, large, behind
    $ridge = 'M0 240';
    for ($x = 0; $x <= 1000; $x += 50) {
        $ridge .= 'L' . $x . ' ' . ($road === 'pass' ? $r(60, 190) : ($road === 'moor' || $road === 'marsh' ? $r(196, 208) : $r(150, 200)));
    }
    $svg .= "<path d='{$ridge}L1000 240Z' fill='{$far}'/>";
    if (in_array($road, ['wood', 'hill', 'lake'], true)) {
        for ($i = 0; $i < ($road === 'wood' ? 44 : 14); $i++) {
            [$x, $h] = [$r(0, 1000), $r(70, 160)];
            $svg .= "<path d='M{$x} " . (246 - $h) . 'l-' . intdiv($h, 4) . " {$h}h" . intdiv($h, 2) . "Z' fill='" . ($i % 2 ? $near : art_mix($near, '#2F3B2C', 45)) . "'/>";
        }
    }
    $svg .= "<g transform='translate(" . ($n > 2 ? 500 : 250) . " 196) scale(2.600)' opacity='.75'>" . convoy_place_art($road) . '</g>';
    $svg .= "<path d='M0 236H1000V330H0Z' fill='#17171A'/><path d='M0 236H1000' stroke='#2E2E33' stroke-width='3'/><path d='M0 256H1000' stroke='#4A463E' stroke-width='3' stroke-dasharray='34 26'/>";
    // the column, nose to tail, the first on the right
    $x = 770;
    foreach ($s['cars'] as $i => $c) {
        $sort = $o['cars'][$i]['sort'];
        $long = (int)(convoy_lorry_long($sort) * 1.55);
        $x -= $long;
        $st = $s['turn'] === 0 ? 'on' : $c['st'];
        $what = match (true) {
            $st === 'taken' => 'driven away', $st === 'gone' => 'got away', $st === 'empty' => 'stones', $st === 'done' => 'emptied', $st === 'open' => 'open',
            $o['side'] === 'c' && $c['load'] > 0 => $c['load'] . '%', $o['side'] === 'c' => 'stones', default => $c['low'] ? 'sits low' : 'rides high',
        };
        $here = !in_array($st, ['gone', 'taken'], true);
        $svg .= "<g class='cv-car" . ($here ? '' : ' away') . "' transform='translate({$x} 290)'>" . ($here
            ? "<g transform='scale(1.550)'>" . convoy_lorry_art(['sort' => $sort, 'paint' => $o['cars'][$i]['paint'], 'low' => $c['low'], 'open' => in_array($st, ['open', 'done', 'empty'], true) ? 1 : 0, 'lamps' => 1]) . '</g>'
            : "<path d='M8 0H" . ($long - 24) . "' stroke='#4A473F' stroke-width='5' stroke-dasharray='14 10'/>")
            . "<text x='" . intdiv($long - 14, 2) . "' y='28' text-anchor='middle'>" . $what . "</text><text class='n' x='" . intdiv($long - 14, 2) . "' y='" . ($here ? -86 : -14) . "' text-anchor='middle'>" . ucfirst(convoy_nth($i)) . '</text></g>';
        $x -= 8;
    }
    // what is in the road, and who, in the light of the first one
    $svg .= "<path d='M764 262L1000 214V312L764 276Z' fill='#FFE7A8' opacity='.16'/>";
    $svg .= "<g transform='translate(0 290)'>" . match ($s['trick']) {
        'tree' => "<path d='M770 -6L980 -30L985 -8L774 6Z' fill='#4A3A28'/><circle cx='775' cy='0' r='9' fill='#CDB48A'/><path d='M880 -20L900 -70M910 -24L940 -72M940 -28L980 -80' stroke='#3A4A32' stroke-width='9'/>",
        'nails' => "<path d='M776 -2l4 -8l4 8M800 2l4 -8l4 8M822 -4l4 -8l4 8M846 0l4 -8l4 8M868 -3l4 -8l4 8' stroke='#C9C2AF' stroke-width='2.500' fill='none'/>",
        'car' => "<g transform='translate(810 0)'><path d='M0 -12V-30H24L38 -50H92L104 -30H132V-12Z' fill='#3B2E2C'/><path d='M44 -46H88L96 -31H34Z' fill='#1C1F26'/><path d='M0 -30L-14 -62H8L24 -30' fill='#2A2120'/><circle cx='26' cy='-10' r='11' fill='#0C0C0E'/><circle cx='106' cy='-10' r='11' fill='#0C0C0E'/></g>",
        default => '',
    } . convoy_figure($s['trick'] === 'car' ? 792 : 860, ['lamp' => 'lamp', 'car' => 'wave'][$s['trick']] ?? 'gun', true, '#403A32', $s['trick'] === 'lamp' ? 'helmet' : 'hat')
        . ($s['turn'] > 0 || $o['side'] === 'r' ? ($s['post'] === 'behind' ? convoy_figure((int)max(26, $x - 24), 'gun') . convoy_figure((int)max(60, $x + 12), 'gun') : convoy_figure(930, 'gun', true) . convoy_figure(965, 'gun', true)) : '') . '</g>';
    if ($s['fog']) {
        $svg .= "<rect y='120' width='1000' height='120' fill='#59636D' opacity='.35'/><rect class='cv-fog' y='190' width='1200' height='70' fill='#7D8791' opacity='.22'/>";
    }
    return $svg . '</svg>';
}
