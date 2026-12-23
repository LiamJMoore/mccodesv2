<?php
declare(strict_types=1);

/**
 * LMCodes: the hall in Bench.php, drawn: the window on the harbour, the bell and its rope, the pot, the bench from behind,
 * and three shelves which stand as full as they are. The right two thirds are what a telephone shows.
 */
const MCC_BENCH_ON_SHELF = 11;           // things on a full shelf

/** One thing on a shelf, standing on 0,0 and about 28 wide: a tin, something folded, or a loaf. */
function bench_thing(int $shelf, Closure $roll): string
{
    if ($shelf === 0) {
        $c = ['#B5493A', '#C99B3B', '#5F8FA0', '#7E8B5E', '#B5493A'][$roll(0, 4)];
        $tin = fn (int $x, int $y): string => "<path d='M{$x} {$y}v-20h15v20z' fill='#B9B2A6'/><path d='M{$x} " . ($y - 4) . "v-12h15v12z' fill='{$c}'/><path d='M" . ($x + 3) . ' ' . ($y - 8) . "h9v-4h-9z' fill='#F1EDE2'/>";
        return $roll(0, 2) === 0 ? $tin(2, 0) . $tin(4, -20) : $tin($roll(1, 6), 0);
    }
    if ($shelf === 1) {
        if ($roll(0, 4) === 0) {                                         // boots
            return "<path d='M3 0v-7q5-1 6-5v-13h8v18l1 7zM17 0v-7q4-1 5-5v-13h5v25z' fill='#4A3223'/><path d='M3 0h24v3H3z' transform='translate(0 -3)' fill='#1E1613'/>";
        }
        $out = '';
        for ($i = 0, $n = $roll(2, 4); $i < $n; $i++) {
            $c = ['#6E4A3A', '#4E6470', '#7C7F84', '#8A6B45', '#5E5A3C', '#7A3A34'][$roll(0, 5)];
            $y = -8 * $i;
            $out .= "<path d='M2 {$y}q-2-4 0-8h24q2 4 0 8z' fill='{$c}'/><path d='M4 " . ($y - 4) . "h20' stroke='#17120E' stroke-width='1' opacity='.45'/>";
        }
        return $out;
    }
    return match ($roll(0, 3)) {
        0 => "<path d='M3 0q-4-20 6-24l2-5h6l2 5q9 4 5 24z' fill='#C9B48A'/><path d='M9-24q5 3 10 0' stroke='#7E6240' stroke-width='2' fill='none'/><path d='M8-12h11' stroke='#8E3A2A' stroke-width='2'/>",
        1 => "<path d='M1 0v-9q2-8 14-8t13 8v9z' fill='#C08040'/><path d='M7-14l4 6M14-16l4 6M20-15l3 5' stroke='#E8C48A' stroke-width='2'/>",
        default => "<path d='M2 0v-10q-3-8 6-8h12q9 0 6 8v10z' fill='#A9682E'/><path d='M5 0v-10q-2-5 3-5h12q5 0 3 5v10z' fill='#D8A05A'/>",
    };
}

/** $full is how full each shelf is, 0 to 1; $big whether the big pot is on. */
function bench_hall(array $full, bool $big): string
{
    $roll = art_random(4417);
    $o = "<path d='M0 0h960v360H0z' fill='#3B362D'/><g stroke='#332F27' stroke-width='3'>";
    for ($x = 0; $x < 960; $x += 48) {
        $o .= "<path d='M{$x} 0v232'/>";
    }
    $o .= "</g><path d='M0 232h960v128H0z' fill='#29251F'/><path d='M0 228h960v7H0z' fill='#5A5140'/><path d='M0 270h960M0 306h960' stroke='#221F1A' stroke-width='3'/>";
    // the window: a wet night, a moon, and the masts of whatever is in
    $o .= "<path d='M36 34h196v150H36z' fill='#1B2A36'/><circle cx='190' cy='72' r='15' fill='#DDE3DC'/><path d='M36 150h196v34H36z' fill='#101A22'/><path d='M74 150V60M74 78l-26 34M74 78l28 34M130 150V48M130 70l-30 44M130 70l32 44M58 96h32M112 88h36' stroke='#0B1218' stroke-width='4' fill='none'/><path d='M50 150h54l-8 12H58zM104 150h62l-9 14h-45z' fill='#0B1218'/><path d='M182 158h18M176 166h28M186 174h12' stroke='#8FA3A0' stroke-width='2'/>";
    foreach ([[52, 44], [96, 92], [148, 58], [214, 110], [170, 128], [66, 134], [206, 46], [120, 120]] as [$x, $y]) {
        $o .= "<path d='M{$x} {$y}l-5 15' stroke='#5F7A86' stroke-width='1.500'/>";
    }
    $o .= "<path d='M36 34h196v150H36zM134 34v150M36 108h196' fill='none' stroke='#6B6046' stroke-width='8'/><path d='M26 184h216v10H26z' fill='#7A6D50'/>";
    // the bell and its rope
    $o .= "<path d='M270 0h64v12h-64z' fill='#5A4A34'/><path d='M302 12v12' stroke='#8C8880' stroke-width='5'/><path d='M274 78q6-8 7-28 2-26 21-26t21 26q1 20 7 28z' fill='#B98A22'/><path d='M282 78q5-8 6-28 1-20 10-25-15 4-17 25-1 20-7 28z' fill='#E3B53A'/><path d='M270 77h64v7h-64z' fill='#8A6618'/><circle cx='302' cy='89' r='6' fill='#5E4A1E'/><path d='M302 95q-4 40 2 74t-2 40' stroke='#C9B48A' stroke-width='4' fill='none'/><path d='M297 209h10l3 16h-16z' fill='#B5493A'/>";
    // the stove, the pot, and Edda with her back half turned
    $o .= "<path d='M452 0h22v150h-22z' fill='#1E1D1C'/><path d='M400 168h126v96H400z' fill='#22211F'/><path d='M392 160h142v12H392z' fill='#35332F'/><path d='M418 190h52v40h-52z' fill='#0F0E0D'/><path d='M424 226q2-18 10-24 0 10 6 12 2-12 10-18-1 14 8 18 4 4 4 12z' fill='#E0762E'/><path d='M434 226q2-9 6-11 3 6 8 2 5 3 5 9z' fill='#F2CF6B'/><path d='M412 264h12v10h-12zM502 264h12v10h-12z' fill='#1A1918'/><circle cx='500' cy='208' r='5' fill='#8C8880'/>"
        . ($big ? "<path d='M398 104h128q4 56-14 58h-100q-18-2-14-58z' fill='#7C8488'/><path d='M392 98h140v10H392z' fill='#A3ACB0'/><path d='M404 112q0 36 8 44' stroke='#A3ACB0' stroke-width='5' fill='none'/>" : "<path d='M412 118h100q4 42-10 44h-80q-14-2-10-44z' fill='#6A7276'/><path d='M406 112h112v9H406z' fill='#8E979B'/><path d='M418 126q0 24 7 30' stroke='#8E979B' stroke-width='4' fill='none'/>")
        . "<g fill='none' stroke='#D5D0C0' stroke-width='6' stroke-linecap='round' opacity='.28'><path class='hb-steam' d='M436 92q-12-16 0-32t0-34'/><path class='hb-steam' d='M466 88q12-16 0-32t0-38'/><path class='hb-steam' d='M494 92q-10-14 0-28t0-30'/></g>";
    $o .= "<path d='M342 268q-4-92 14-112 8-10 24-10t24 10q18 20 12 112z' fill='#7C7F84'/><path d='M352 182h56l8 86h-70z' fill='#D5D0C0'/><path d='M404 168q18 4 32-14l8-22 9 3-7 28q-14 26-40 22z' fill='#6B6E73'/><circle cx='449' cy='130' r='8' fill='#D0A070'/><path d='M449 128l10-30' stroke='#C9CDD2' stroke-width='4'/><path d='M362 268h14v14h-18zM392 268h14l4 14h-18z' fill='#2C1912'/><circle cx='382' cy='126' r='19' fill='#D0A070'/><path d='M360 130q-2-28 22-28 20 0 22 18-14-4-24 2-2 12-8 24-10-4-12-16z' fill='#3B7480'/><path d='M360 138l-10 10 6 4 10-8z' fill='#2F5C66'/><path d='M392 128h7M390 137q5 3 9 0' stroke='#5A3A28' stroke-width='2' fill='none'/>";
    // the shelves
    foreach ([84, 152, 220] as $i => $y) {
        $o .= "<path d='M576 {$y}h360v9H576z' fill='#7A5C38'/><path d='M576 " . ($y + 9) . "h360v4H576z' fill='#1F1B15'/><path d='M590 " . ($y + 9) . "v14l14-14zM922 " . ($y + 9) . "v14l-14-14z' fill='#5A4326'/>";
        $n = ($full[$i] ?? 0) >= 1 ? MCC_BENCH_ON_SHELF : (int)ceil(($full[$i] ?? 0) * (MCC_BENCH_ON_SHELF - 1));
        for ($k = 0; $k < MCC_BENCH_ON_SHELF; $k++) {
            $t = bench_thing($i, $roll);                               // drawn or not, so that the same thing is always in the same place
            $o .= $k < $n ? "<g transform='translate(" . (586 + $k * 31) . " {$y})'>{$t}</g>" : '';
        }
    }
    // the lamp, and the bench with its back to us
    $o .= "<path d='M664 0v14' stroke='#17120E' stroke-width='3'/><path d='M636 26q4-14 28-14t28 14z' fill='#1E1D1C'/><path d='M650 26h28q-2 8-14 8t-14-8z' fill='#F2CF6B'/>";
    foreach ([[330, '#4A3A32', 0], [404, '#33434C', 1], [500, '#554B38', 2], [584, '#3A3440', 0], [668, '#5A3B30', 3], [742, '#3C4A3C', 1], [838, '#4B4540', 2]] as $i => [$x, $coat, $hat]) {
        $y = 262 + [0, 8, -4, 12, 2, 6, -2][$i];
        $o .= "<g transform='translate({$x} {$y})'><path d='M-32 98q-4-62 12-74 8-6 20-6t20 6q16 12 12 74z' fill='{$coat}'/><path d='M-6 14h12v12H-6z' fill='#8E5B3A'/><circle cx='0' cy='4' r='15' fill='" . ['#8E5B3A', '#B97F55', '#D0A070', '#64402A'][$i % 4] . "'/>"
            . ["<path d='M-24-3q24-7 48 0l-2 5q-22-5-44 0z' fill='#17161A'/><path d='M-15-4l3-15h24l3 15q-15-4-30 0z' fill='#26242A'/>", "<path d='M-16 2q-3-21 16-21t16 21q-16-6-32 0z' fill='#8E3A2A'/><circle cx='0' cy='-20' r='4' fill='#D5D0C0'/>", "<path d='M-16 8q-3-26 16-26t16 26q-4 8-16 8t-16-8z' fill='#8C8378'/>", "<path d='M-18 0q0-18 18-18t18 18q-18-6-36 0z' fill='#4E5A52'/><path d='M8-2q14 0 16 4l-14 1z' fill='#38423C'/>"][$hat] . '</g>';
    }
    $o .= "<path d='M276 318h640v15H276z' fill='#8A6B45'/><path d='M276 333h640v5H276z' fill='#4A3621'/><path d='M306 338h14v22h-14zM872 338h14v22h-14zM590 338h14v22h-14z' fill='#5A4326'/><path d='M300 325h70M430 326h110M620 324h90M760 326h100' stroke='#6E5334' stroke-width='2'/>";
    // the box, on its post
    $o .= "<path d='M112 268h20v92h-20z' fill='#4A3621'/><path d='M76 206h92v66H76z' fill='#7A5C38'/><path d='M70 198h104v11H70z' fill='#97754A'/><path d='M104 201h36v4h-36z' fill='#17120E'/><path d='M76 228h92M76 252h92' stroke='#5A4326' stroke-width='2'/><path d='M114 236h16v14h-16z' fill='#C9CDD2'/><path d='M117 236v-5q5-6 10 0v5' stroke='#C9CDD2' stroke-width='3' fill='none'/><circle cx='122' cy='243' r='2.500' fill='#22262E'/>";
    return "<svg viewBox='0 0 960 360' preserveAspectRatio='xMaxYMid slice' role='img' aria-label='A bare hall at night. A woman stirs a pot by the stove, seven people sit on a long bench, and there are three shelves on the wall.'>{$o}</svg>";
}

/** The plate on the end of the bench, with something in it or with two buttons. */
function bench_plate_svg(bool $full): string
{
    return "<svg viewBox='0 0 150 84' aria-hidden='true' focusable='false'><path d='M0 56h150v12H0z' fill='#8A6B45'/><path d='M0 68h150v4H0z' fill='#4A3621'/><path d='M112 72h12v12h-12z' fill='#5A4326'/><ellipse cx='72' cy='48' rx='50' ry='12' fill='#6A7276'/><ellipse cx='72' cy='45' rx='50' ry='12' fill='#A3ACB0'/><ellipse cx='72' cy='45' rx='36' ry='7.500' fill='#7C8488'/>"
        . ($full ? "<path d='M48 42l26-9 8 7-26 9z' fill='#6F8F6A'/><path d='M66 36l26 2-2 9-27-2z' fill='#86A57E'/><circle cx='78' cy='42' r='3' fill='#D5DCC8'/><g fill='#E3B53A' stroke='#8A6618' stroke-width='1.500'><ellipse cx='56' cy='46' rx='6' ry='3.500'/><ellipse cx='88' cy='46' rx='6' ry='3.500'/><ellipse cx='74' cy='49' rx='6' ry='3.500'/><ellipse cx='74' cy='46' rx='6' ry='3.500'/></g>"
            : "<ellipse cx='62' cy='45' rx='4.500' ry='2.500' fill='#22262E'/><ellipse cx='78' cy='47' rx='4.500' ry='2.500' fill='#8E3A2A'/><ellipse cx='90' cy='44' rx='4' ry='2.200' fill='#B9B2A6'/>") . '</svg>';
}
