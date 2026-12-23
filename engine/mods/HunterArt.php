<?php
declare(strict_types=1);

/**
 * LMCodes: the drawings for the hunter's trade: the picture on a file and the people in a room (drawn from the same
 * facts that the leads are about, so what you read is what you see), the chart of the lines, the tram ring, the office
 * with its door, and the run and the fight. Flat shapes, no filters.
 */
const MCC_HUNT_HAIR = ['black' => '#1D1815', 'red' => '#A3421F', 'fair' => '#D9B25F', 'grey' => '#A9A59B', 'brown' => '#5E3C24'];
const MCC_HUNT_CLOTH = ['grey' => '#83888E', 'red' => '#A23A33', 'green' => '#3F6E4C', 'blue' => '#3C5C8C', 'tan' => '#B98F55'];

/**
 * Head and shoulders, 120 by 140, from what somebody looks like. $where: 'file' puts them against the height lines,
 * 'room' at a table with a glass in the hand they use, 'desk' on nothing.
 */
function hunt_bust(array $look, int $face, string $sex, string $where = 'file'): string
{
    $r = art_random($face);
    $skin = ['#E9C6A2', '#D3A57D', '#B07C56', '#875A3C', '#644331', '#DFB593'][$r(0, 5)];
    $hair = MCC_HUNT_HAIR[$look['hair']];
    $cloth = MCC_HUNT_CLOTH[$look['coat']];
    $y = ['short' => 20, 'middling' => 10, 'tall' => 0][$look['tall'] ?? 'middling'];
    $wide = $r(0, 2);                                // the shape of the face
    $long = $sex === 'f' ? $r(0, 2) > 0 : $r(0, 7) === 0;
    $o = '';
    if ($where === 'file') {
        $o .= "<path d='M0 0h120v140H0z' fill='#C6BDA6'/><path d='M0 14h120M0 24h120M0 34h120M0 44h120M0 54h120M0 64h120' stroke='#A79D85' stroke-width='1'/><path d='M0 14h120M0 44h120' stroke='#857B64' stroke-width='1.600'/><g fill='#6B614C' font-family='Barlow,sans-serif' font-size='7' font-weight='700'><text x='3' y='12'>6 ft</text><text x='3' y='42'>5 ft 6</text></g>";
    } elseif ($where === 'room') {
        $o .= "<path d='M0 0h120v140H0z' fill='#2A2421'/><path d='M0 0h120v70H0z' fill='#332B26'/><path d='M8 0v70M34 0v70M60 0v70M86 0v70M112 0v70' stroke='#2A2421' stroke-width='2'/><circle cx='" . $r(20, 100) . "' cy='4' r='40' fill='#E3B53A' opacity='.13'/>";
    }
    $w = 17 + $wide;
    $o .= "<g transform='translate(12 " . (6 + $y) . ")'>";
    if ($long) {
        $o .= "<path d='M" . (46 - $w) . " 42q-4 34 5 44h42q8-10 4-44z' fill='{$hair}'/>";
    }
    $o .= "<path d='M2 " . (134 - $y) . "V108q4-26 30-30h32q26 4 30 30v" . (26 - $y) . "z' fill='{$cloth}'/><path d='M39 62h18v14l-9 9-9-9z' fill='{$skin}'/><path d='M39 66q9 8 18 0v6q-9 8-18 0z' opacity='.22'/>"
        . "<path d='M35 74l13 17 13-17 9 5-15 30H41L26 79z' fill='{$cloth}'/><path d='M35 74l13 17 13-17M26 79l15 30M70 79l-15 30' fill='none' stroke='#000' stroke-opacity='.38' stroke-width='2'/>";
    $o .= "<path d='M" . (48 - $w) . " 42q0-18 {$w}-18t{$w} 18q0 27-{$w} 30-{$w}-3-{$w}-30z' fill='{$skin}'/><path d='M48 24q{$w} 0 {$w} 18 0 27-{$w} 30 9-14 0-48z' opacity='.13'/>";
    $eyes = "<circle cx='41' cy='47' r='2.300' fill='#1F1A16'/><circle cx='55' cy='47' r='2.300' fill='#1F1A16'/>";
    $o .= $eyes . ($sex === 'f' ? "<path d='M37 45.500q4-3 8-.5M51 45q4-2.500 8 .5' fill='none' stroke='#1F1A16' stroke-width='1.500'/>" : '') . "<path d='M36 " . (41 - $r(0, 2)) . "q5-3 9 0M51 " . (41 - $r(0, 2)) . "q5-3 9 0' fill='none' stroke='{$hair}' stroke-width='" . ($sex === 'f' ? '1.800' : '2.800') . "' stroke-linecap='round'/>";
    $o .= $look['mark'] === 'a broken nose' ? "<path d='M48 46l4 4-5 3 3 4h-5' fill='none' stroke='#5E3423' stroke-width='2.400' stroke-linejoin='round'/><path d='M44 50.500h8' stroke='#F4ECDC' stroke-width='3'/>" : "<path d='M48 48l-3 8h5' fill='none' stroke='#1F1A16' stroke-opacity='.45' stroke-width='1.600'/>";
    $mouth = ["<path d='M42 63q6 4 12-1' ", "<path d='M42 64q6-4 12 0' ", "<path d='M42 63h12' "][$r(0, 2)];
    $o .= $mouth . "fill='none' stroke='" . ($sex === 'f' ? '#A8352F' : '#6A2E24') . "' stroke-width='2.400' stroke-linecap='round'/>";
    $o .= match ($look['mark']) {
        'a scar on the cheek' => "<path d='M57 51l5 11M57.500 55l4-1.500M59.500 59l4-1.500' stroke='#8E2F26' stroke-width='1.700' stroke-linecap='round'/>",
        'a mole by the mouth' => "<circle cx='57.500' cy='60' r='2' fill='#3A1F16'/>",
        'a gold tooth' => "<path d='M41 61h14v4q-7 3-14 0z' fill='#5A211B'/><path d='M43 61h10v2.500H43z' fill='#F4ECDC'/><path d='M48 61h3.500v3H48z' fill='#E3B53A'/>",
        'a split eyebrow' => "<path d='M55 36.500l2 6.500' stroke='{$skin}' stroke-width='3.200'/><path d='M56 35l1.500 8' stroke='#8E2F26' stroke-width='1.300'/>",
        default => '' };
    if ($look['specs'] === 'wearing spectacles') {
        $o .= "<circle cx='41' cy='47' r='6.200' fill='#fff' fill-opacity='.3' stroke='#15130F' stroke-width='1.900'/><circle cx='55' cy='47' r='6.200' fill='#fff' fill-opacity='.3' stroke='#15130F' stroke-width='1.900'/><path d='M47 47h2M35 46l-5-1M61 46l5-1' stroke='#15130F' stroke-width='1.900'/>";
    }
    $a = 48 - $w;
    $b = 48 + $w;
    $o .= $long ? "<path d='M" . ($a - 2) . " 52q-4-30 " . ($w + 2) . '-32 ' . ($w + 6) . " 2 " . ($w + 2) . " 32-3-14-10-19-14 3-26 1-5 5-8 18z' fill='{$hair}'/>" : "<path d='M{$a} 46q-5-26 {$w}-26t{$w} 26q-2-9-6-13-12 4-22 1-4 4-6 12z' fill='{$hair}'/>";
    $o .= match ($look['hat']) {
        'flat cap' => "<path d='M26 36q-3-19 22-20t24 13q0 5-3 7-21-7-43 0z' fill='#5F5B4A'/><path d='M50 35q20-3 28 5-14 1-30-2z' fill='#45422F'/><path d='M44 17l-3 16M57 18l3 14' stroke='#45422F' stroke-width='1.500'/>",
        'homburg' => "<path d='M14 35q34-9 68 0-9 6-34 6t-34-6z' fill='#26272C'/><path d='M28 34l2-22q9-7 18-2 9-5 18 2l2 22q-20-5-40 0z' fill='#26272C'/><path d='M28.500 28q19-5 39 0l.5 6q-20-5-40 0z' fill='#7F2C27'/>",
        'beret' => "<path d='M25 33q-6-18 24-19 32 0 24 12-3 5-10 5-20-4-38 2z' fill='#2F4468'/><path d='M27 32q20-7 40-1l-1 4q-19-6-38 1z' fill='#1F2F4B'/><path d='M49 14q0-4 3-5' stroke='#1F2F4B' stroke-width='2' fill='none'/>",
        'straw hat' => "<path d='M10 34q38-8 76 0-10 6-38 6t-38-6z' fill='#D8BE7B'/><path d='M30 33V17q18-6 36 0v16q-18-4-36 0z' fill='#D8BE7B'/><path d='M30 26q18-5 36 0v7q-18-4-36 0z' fill='#2C5A55'/><path d='M16 34q32-6 64 0' stroke='#B0924E' stroke-width='1.200' fill='none'/>",
        default => "<path d='M20 35q28-8 56 0-6 5-28 5t-28-5z' fill='#141316'/><path d='M29 34q-2-24 19-24t19 24q-19-5-38 0z' fill='#141316'/><path d='M37 15q6-4 12-2' stroke='#fff' stroke-opacity='.3' stroke-width='2' fill='none'/>",
    };
    $o .= '</g>';
    if ($where === 'room') {
        // seen from the front: their left hand is on our right
        $x = ($look['hand'] ?? 'right') === 'left' ? 88 : 32;
        $o .= "<path d='M0 122h120v18H0z' fill='#6B4A2C'/><path d='M0 122h120v3H0z' fill='#8A6239'/><path d='M" . ($x - 7) . " 100h14l-2 24h-10z' fill='#E9E3CF' fill-opacity='.35'/><path d='M" . ($x - 6) . " 110h12l-1 14h-10z' fill='#C98A2C'/><path d='M" . ($x - 10) . " 108q10-6 20 0v7q-10-4-20 0z' fill='{$skin}'/>";
    }
    return "<svg class='bust' viewBox='0 0 120 140' aria-hidden='true' focusable='false'>{$o}</svg>";
}

/** What somebody looks like, in words: everything that is in the drawing. */
function hunt_look_words(array $look, bool $hand = true): string
{
    return ucfirst(($look['tall'] === 'middling' ? 'middling height' : $look['tall'])) . ", {$look['hair']} hair, a {$look['hat']}, a {$look['coat']} coat, {$look['specs']}, {$look['mark']}" . ($hand ? ", glass in the {$look['hand']} hand" : '');
}

/** The cities on the papers, where they lie, with the lines out of the one the board hangs in. $out: cities struck off; $been: where they have been, in order. */
function hunt_chart(array $cities, int $from, array $been, int $here): string
{
    $lines = $dots = '';
    [$fx, $fy] = travel_place($from);
    $path = '';
    foreach ($been as $i => $c) {
        [$x, $y] = travel_place($c);
        $path .= ($i ? 'L' : 'M') . "{$x} {$y}";
    }
    $says = [];
    foreach ($cities as $c) {
        [$x, $y] = travel_place($c);
        $gone = in_array($c, $been, true);
        if (!$gone && $c !== $from) {
            $lines .= "<path class='line' data-line='{$c}' d='M{$fx} {$fy}L{$x} {$y}'/>";
        }
        $right = $x > 780;
        $is = hunt_city($from, $c);
        $dots .= "<g class='" . ($c === $from ? 'from' : ($gone ? 'been' : 'to')) . "' data-dot='{$c}'><circle cx='{$x}' cy='{$y}' r='" . ($c === $from ? 15 : 10) . "'/>" . ($c === $here ? "<path class='me' d='M{$x} " . ($y - 18) . "l-10-20h20z'/>" : '')
            . "<text x='" . ($x + ($right ? -20 : 20)) . "' y='" . ($y + 4) . "'" . ($right ? " text-anchor='end'" : '') . '>' . e(city_name($c)) . '</text>'
            . ($c === $from ? '' : "<text class='sub' x='" . ($x + ($right ? -20 : 20)) . "' y='" . ($y + 30) . "'" . ($right ? " text-anchor='end'" : '') . '>' . MCC_HUNT_SORT[$is['sort']][1] . ', ' . $is['water'] . '</text>') . '</g>';
        $says[] = city_name($c);
    }
    return "<svg class='chart' viewBox='40 60 940 500' role='img' aria-label='" . e('The lines from ' . city_name($from) . ': ' . implode(', ', $says)) . "'><path class='sheet' d='M40 60h940v500H40z'/><path class='grid' d='M40 160h940M40 260h940M40 360h940M40 460h940M140 60v500M240 60v500M340 60v500M440 60v500M540 60v500M640 60v500M740 60v500M840 60v500M940 60v500'/>{$lines}" . ($path !== '' && count($been) > 1 ? "<path class='trail' d='{$path}'/>" : '') . $dots
        . "<g class='north' transform='translate(70 520)'><path d='M0 20V-14M-7-4L0-16 7-4'/><text x='14' y='4'>N</text></g></svg>";
}

/** The tram ring: six stops, in the order the tram goes. */
function hunt_ring_map(): string
{
    $o = '';
    foreach (MCC_HUNT_RING as $i => $p) {
        $a = deg2rad(-90 + $i * 60);
        [$x, $y] = [(int)round(160 + 74 * cos($a)), (int)round(105 + 62 * sin($a))];
        $side = $i === 0 || $i === 3 ? 'middle' : ($i < 3 ? 'start' : 'end');
        [$tx, $ty] = [$x + ($side === 'start' ? 14 : ($side === 'end' ? -14 : 0)), $y + ($i === 0 ? -14 : ($i === 3 ? 24 : 5))];
        $o .= "<circle cx='{$x}' cy='{$y}' r='8'/><text x='{$tx}' y='{$ty}' text-anchor='{$side}'>" . ucfirst(str_replace('the ', '', MCC_HUNT_PLACES[$p])) . '</text>';
    }
    return "<svg class='ring' viewBox='0 10 320 200' role='img' aria-label='The tram ring: Docks, Market, Downtown, Strip, Back Streets, Yard, and round to the Docks again'><ellipse cx='160' cy='105' rx='74' ry='62'/>{$o}</svg>";
}

/** The office, 960 by 300. The door carries the name once there is one to put on it. $on: how many files are open. */
function hunt_office(string $name, int $rank, array $works, string $partner, int $on): string
{
    $has = fn (string $w): bool => in_array($w, $works, true);
    $phase = art_phase();
    [$top, $mid, $low, $far, , $lamp] = MCC_ART_SKY[$phase];
    $r = art_random(crc32($name) % 9999);
    $o = "<path d='M0 0h960v300H0z' fill='" . ($rank < 2 ? '#262329' : '#2B2622') . "'/><path d='M0 188h960v62H0z' fill='" . ($rank < 2 ? '#1F1D22' : '#3A2A1E') . "'/><path d='M0 186h960v4H0z' fill='#0004'/><path d='M0 250h960v50H0z' fill='#17140F'/>";
    // the window, and the city in it
    $o .= "<path d='M372 26h216v136H372z' fill='#0F0D0B'/><path d='M380 34h200v120H380z' fill='{$mid}'/><path d='M380 34h200v44H380z' fill='{$top}'/><path d='M380 120h200v34H380z' fill='{$low}'/>";
    for ($x = 380; $x < 580; $x += $w) {
        $w = min($r(18, 34), 580 - $x);
        $h = $r(30, 82);
        $o .= "<path d='M{$x} " . (154 - $h) . "h{$w}v{$h}h-{$w}z' fill='{$far}'/>";
        for ($y = 154 - $h + 8; $y < 146; $y += 11) {
            $o .= $r(0, 2) === 0 && $w > 12 ? "<path d='M" . ($x + $r(4, $w - 7)) . " {$y}h4v5h-4z' fill='{$lamp}'/>" : '';
        }
    }
    if ($has('sign')) {
        $o .= "<g class='neon'><path d='M424 52h112v46H424z' fill='none' stroke='#4CC38A' stroke-width='3'/><text x='480' y='88' text-anchor='middle' font-family='Big Shoulders,sans-serif' font-weight='900' font-size='36' fill='#7BE0B0' transform='translate(960 0) scale(-1 1)'>EYES</text></g>";
    }
    $o .= "<path d='M478 34h4v120h-4zM380 92h200v4H380z' fill='#0F0D0B'/><path d='M366 160h228v7H366z' fill='#4A3626'/>";
    // the door
    $o .= "<path d='M726 34h160v216H726z' fill='#120F0C'/><path d='M734 42h144v208H734z' fill='" . ($rank < 1 ? '#4A4A4E' : '#5B3B25') . "'/><path d='M746 54h120v104H746z' fill='" . ($phase === 'day' ? '#C9C2AE' : '#B7A77E') . "'/><path d='M746 54h50l-50 70z' fill='#fff' opacity='.12'/><path d='M746 172h120v64H746z' fill='#0003'/><circle cx='748' cy='166' r='6' fill='#D9B45A'/>";
    $t = fn (int $y, int $size, string $text, string $more = ''): string => "<text x='806' y='{$y}' text-anchor='middle' font-family='Big Shoulders,sans-serif' font-weight='900' font-size='{$size}' fill='#1B1510'{$more}>{$text}</text>";
    if ($rank >= 2) {
        $size = max(11, min(26, (int)floor(210 / max(4, strlen($name)))));
        $o .= ($rank >= 5 ? $t(86, 13, 'THE AGENCY OF') : '') . $t($rank >= 5 ? 112 : 100, $size, e($name)) . $t($rank >= 5 ? 134 : 124, 13, $rank >= 5 ? 'PEOPLE FOUND' : 'Finds people') . "<path d='M776 " . ($rank >= 5 ? 142 : 132) . "h60' stroke='#1B1510' stroke-width='1.500'/>";
    } else {
        $o .= $t(98, 17, 'STAFF') . $t(118, 12, 'please knock');
    }
    // what has been bought
    if ($has('files')) {
        $o .= "<path d='M632 104h70v146h-70z' fill='#56604F'/><path d='M638 110h58v41h-58zM638 156h58v41h-58zM638 202h58v41h-58z' fill='#48523F'/><path d='M657 124h20v5h-20zM657 170h20v5h-20zM657 216h20v5h-20z' fill='#D9B45A'/><path d='M640 98l50-3 2 8h-52z' fill='#E6DAB8'/>";
    }
    if ($has('map')) {
        $o .= "<path d='M206 30h136v92H206z' fill='#3D2917'/><path d='M213 37h122v78H213z' fill='#D8CBA8'/><path d='M226 96l30-34 28 20 40-30M256 62l12-16M284 82l24 22' stroke='#A2433A' stroke-width='2' fill='none'/><g fill='#1B1510'><circle cx='226' cy='96' r='3'/><circle cx='256' cy='62' r='3'/><circle cx='284' cy='82' r='3'/><circle cx='324' cy='52' r='3'/><circle cx='268' cy='46' r='3'/><circle cx='308' cy='104' r='3'/></g>";
    } elseif ($rank >= 2) {
        $o .= "<path d='M236 40h70v80h-70z' fill='#1F1A16' opacity='.35'/>";
    }
    if ($has('couch')) {
        $o .= "<path d='M24 180q0-20 22-20h146q22 0 22 20v44H24z' fill='#5A2D22'/><path d='M12 192q14-8 26 4v20h162v-20q12-12 26-4v52H12z' fill='#6E392B'/><path d='M38 214h162v16H38z' fill='#7F4536'/><path d='M20 244h8v8h-8zM208 244h8v8h-8z' fill='#17110D'/><path d='M70 172v36M119 172v36M168 172v36' stroke='#45221A' stroke-width='2'/>";
    } else {
        $o .= "<path d='M70 178h52v6H70zM74 184h5v66h-5zM113 184h5v66h-5zM72 128h5v52h-5zM116 128h5v52h-5zM72 132h48v8H72zM72 150h48v7H72z' fill='#4A3626'/>";
    }
    // the desk, the lamp and the files on it
    $o .= "<path d='M286 196h330v12H286z' fill='#8A5E37'/><path d='M296 208h310v50H296z' fill='#6B4526'/><path d='M306 216h84v34h-84zM512 216h84v34h-84z' fill='#5B3A20'/><path d='M342 228h12v4h-12zM548 228h12v4h-12z' fill='#D9B45A'/>";
    $o .= "<path d='M334 192h34v5h-34zM349 160h4v34h-4z' fill='#2C2A26'/><path d='M330 160q21-26 42 0z' fill='#2F6B4C'/><path d='M332 160h38l26 36H306z' fill='#FFE08A' opacity='.16'/>";
    for ($i = 0; $i < min(4, 1 + $on); $i++) {
        $o .= "<path d='M" . (396 + $i * 3) . ' ' . (189 - $i * 6) . 'h64v6h-64z' . "' fill='" . ($i % 2 ? '#D8C48F' : '#C9A65B') . "'/>";
    }
    if ($has('phone')) {
        $o .= "<g transform='translate(566 196)'><path d='M-24 0q2-20 24-20t24 20z' fill='#141316'/><path d='M-26-22q26-14 52 0l-4 8q-4-5-10-5h-24q-6 0-10 5z' fill='#141316'/><circle cy='-8' r='7' fill='#C9C2AE'/><circle cy='-8' r='2.500' fill='#141316'/></g>";
    }
    // whoever is on the other side of it
    $p = MCC_HUNT_PARTNERS[$partner];
    $o .= "<svg x='442' y='78' width='104' height='121' viewBox='0 0 120 140'>" . preg_replace('~^<svg[^>]*>|</svg>$~', '', hunt_bust($p['look'] + ['tall' => 'middling', 'hand' => 'right'], crc32($partner) % 99991, $partner === 'otti' ? 'f' : ($partner === 'wren' ? 'f' : 'm'), 'desk')) . '</svg>';
    return "<svg class='office' viewBox='0 0 960 300' preserveAspectRatio='xMaxYMid slice' role='img' aria-label='" . e(($rank >= 2 ? "Your office. The door says {$name}" : 'A desk in the corridor of the agency') . ". {$p['name']} is behind the desk") . "'>{$o}</svg>";
}

/** The run, with you behind: 960 by 320 as the chase is. $gap is 0 to 8, how close. */
function hunt_run(array $m, array $who, array $look, string $set, int $seed, ?array $mine = null): string
{
    $brawl = $m['step'] === 'brawl';
    $them = MCC_HUNT_CLOTH[$look['coat']];
    $hat = ['flat cap' => 'cap', 'beret' => 'scarf', 'bowler' => 'topper'][$look['hat']] ?? 'trilby';
    $road = MCC_STREET_ROAD;
    if ($brawl) {
        $apart = 34 + (MCC_MEET_CLOSE - $m['gap']) * 9;
        $o = "<path d='M0 0h960v320H0z' fill='#2A2320'/><path d='M0 0h960v176H0z' fill='#3A2E28'/><path d='M0 172h960v6H0z' fill='#1C1714'/><path d='M0 262h960v58H0z' fill='#1A1512'/><path d='M120 40h120v92H120zM720 40h120v92H720z' fill='#1C1714'/><path d='M128 48h104v76H128zM728 48h104v76H728z' fill='#4A5A66'/>";
        $o .= "<path d='M478 0h4v52h-4z' fill='#111'/><path d='M452 52h56l-12-22h-32z' fill='#7F2C27'/><path d='M452 52h56l120 210H332z' fill='#FFE08A' opacity='.1'/><g transform='translate(250 268) rotate(-24)'><path d='M-60-10H60V0H-60zM-52 0h8v52h-8zM44 0h8v52h-8z' fill='#6B4526'/></g><path d='M660 268l10-26 14 22 16-14-4 22z' fill='#8FA7A0' opacity='.7'/>";
        $o .= "<g class='you' transform='translate(" . (480 - $apart) . " 292) scale(1.500)'>" . street_person('#C39A56', 'trilby', "<path d='M7-66l22 4v7l-22-1z' fill='#C39A56'/><circle cx='31' cy='-58' r='5' fill='#D2A682'/>") . "</g><g class='them' transform='translate(" . (480 + $apart) . " 292) scale(-1.500 1.500)'>" . street_person($them, $hat, "<path d='M7-64l20-12 3 6-21 14z' fill='{$them}'/><circle cx='31' cy='-75' r='5' fill='#D2A682'/>") . '</g>';
    } else {
        $sky = MCC_ART_SKY[art_phase()];
        $day = art_phase() === 'day';
        $houses = street_buildings(MCC_HUNT_RING[$seed % 6], $sky, $seed);
        $o = "<path d='M0 0h960v320H0z' fill='{$sky[1]}'/><path d='M0 150h960v120H0z' fill='{$sky[2]}' opacity='.55'/><g class='rolling'>{$houses}<g transform='translate(960)'>{$houses}</g></g><path d='M0 {$road}h960v14H0z' fill='#4A474C'/><path d='M0 " . ($road + 14) . "h960v44H0z' fill='" . ($day ? '#3B3B40' : '#1D1C21') . "'/><g class='line'><path d='M0 300h1920' stroke='#5A5750' stroke-width='4' stroke-dasharray='46 34'/></g>";
        $o .= $set !== '' ? "<g class='ahead' transform='translate(872 {$road}) scale(.85)'>" . street_figure(['market' => 'cart', 'docks' => 'crate'][$set] ?? $set) . '</g>' : '';
        $x = 210;
        $tx = $x + 120 + (MCC_MEET_CLOSE - $m['gap']) * 56;
        $car = fn (string $c): string => "<path d='M-72-20q2-14 16-16l18-20h48l18 20h26q12 2 13 18v9H-72z' fill='{$c}'/><path d='M-30-52h18v15h-31zM-7-52h15l12 15H-7z' fill='#9DB4BC'/><circle cx='-42' cy='-8' r='12' fill='#0C0C0E'/><circle cx='-42' cy='-8' r='5' fill='#C9CDD2'/><circle cx='40' cy='-8' r='12' fill='#0C0C0E'/><circle cx='40' cy='-8' r='5' fill='#C9CDD2'/><path d='M66-28L150-44v36z' fill='#FFE9A8' opacity='.3'/>";
        $o .= "<g class='you' transform='translate({$x} 298)'><g class='bob'>" . ($m['ride'] !== '' ? ($mine !== null ? street_motor($mine) : $car('#8A6A2E')) : "<g transform='skewX(-12)'>" . street_person('#C39A56') . '</g>') . "</g></g><g class='them' transform='translate({$tx} 298)'><g class='bob'>" . ($m['ride'] !== '' ? $car($them) : "<g transform='skewX(-14)'>" . street_person($them, $hat) . '</g>') . '</g></g>';
    }
    return "<svg class='street' viewBox='0 0 960 320' preserveAspectRatio='xMidYMax slice' role='img' aria-label='" . e($brawl ? "You and {$who['last']}, across what is left of a table" : "{$who['last']}, with you behind") . "'>{$o}</svg>";
}
