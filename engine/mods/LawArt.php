<?php
declare(strict_types=1);

/** LMCodes: the drawings for the court. People from the shoulders up, the room, and the things in the file. */

/** Skin and hair of the people with names, so that no two of them share a face. */
const MCC_LAW_LOOKS = ['pike' => [0, 4], 'tolliver' => [5, 2], 'crane' => [1, 3], 'lisle' => [2, 0], 'quarrel' => [3, 0], 'halloran' => [4, 3], 'strake' => [5, 1], 'coyle' => [0, 3], 'harrow' => [3, 0],
    'stroud' => [4, 3], 'mott' => [0, 3], 'vane' => [1, 1], 'oake' => [5, 3], 'sallow' => [3, 3], 'thrale' => [2, 0]];

/**
 * Head and shoulders, 96 by 104. $hair is how they wear it, or what is on it; $mood runs from -3 to 3 and is in the
 * brows, the mouth and the shoulders, so that a face can be read. $seed gives them the rest: a number, or the key of somebody with a name.
 */
function law_bust(string $hair, string $coat, int|string $seed, int $mood = 0): string
{
    $r = art_random((is_int($seed) ? $seed : crc32($seed) % 997) * 71 + 29);
    $r(0, 5);
    [$face, $of] = MCC_LAW_LOOKS[$seed] ?? [$r(0, 5), $r(0, 4)];
    $skin = ['#EDC4A0', '#D6A47A', '#B47B54', '#8A5A3C', '#66432E', '#E3B48D'][$face];
    $c = $hair === 'wig' ? '#D9D4C6' : ['#1C1613', '#3B271B', '#6A4527', '#8E8A84', '#A8783E'][$of];
    $down = $mood <= -2 ? 4 : ($mood >= 2 ? -2 : 0);
    $back = match ($hair) {
        'wig' => "<path d='M26 42q-4-26 22-27 26 1 22 27l3 22H61V40H35v24H23z' fill='{$c}'/>", 'hair', 'curl' => "<path d='M26 44q-3-28 22-28t22 28l2 22H24z' fill='{$c}'/>",
        'bob' => "<path d='M27 42q-2-26 21-26t21 26v14H27z' fill='{$c}'/>", 'bun' => "<circle cx='48' cy='13' r='8' fill='{$c}'/>", 'scarf' => "<path d='M25 44q-1-29 23-29t23 29l-8 24H33z' fill='#8C3B34'/>", default => '' };
    $body = "<path d='M6 104q1-26 28-30h28q27 4 28 30z' transform='translate(0 {$down})' fill='{$coat}'/><path d='M40 60h16v14l-8 9-8-9z' fill='{$skin}'/><path d='M36 74l12 13 12-13 7 4-14 22H43L29 78z' fill='#E9E2D0' transform='translate(0 {$down})'/><path d='M45 86h6l3 18H42z' fill='#1A1A1E' transform='translate(0 {$down})'/>";
    $face = "<path d='M31 41q0-20 17-20t17 20q-1 24-17 27-16-3-17-27z' fill='{$skin}'/><path d='M48 21q17 0 17 20-1 24-17 27 8-14 0-47z' fill='#000' opacity='.13'/>";
    $top = match ($hair) {
        'wig' => "<path d='M30 40q-1-22 18-22t18 22q-6-10-18-10t-18 10z' fill='{$c}'/><path d='M26 46h9M26 53h9M61 46h9M61 53h9' stroke='#A9A392' stroke-width='2'/>",
        'hair' => "<path d='M30 42q-3-24 18-24t18 24q-4-13-14-14-11 8-22 14z' fill='{$c}'/>", 'curl' => "<path d='M29 40q-4-23 19-23t19 23q-3-7-8-6-3-6-9-4-5-4-9 1-6-2-7 4-4 0-5 5z' fill='{$c}'/>",
        'bob' => "<path d='M30 38q0-20 18-20t18 20q-18-7-36 0z' fill='{$c}'/>", 'bun' => "<path d='M30 40q-1-21 18-21t18 21q-7-12-18-12t-18 12z' fill='{$c}'/>",
        'scarf' => "<path d='M29 41q-1-24 19-24t19 24q-6-13-19-13t-19 13z' fill='#8C3B34'/>", 'part', 'glasses' => "<path d='M30 40q-2-22 17-22 21-1 19 22-3-9-7-11-14 3-22-3-5 5-7 14z' fill='{$c}'/>",
        'cap' => "<path d='M28 34q0-18 20-18t20 18z' fill='#3A3530'/><path d='M27 33h44q5 2 3 6-22-6-47-1z' fill='#26221E'/>", 'trilby' => "<path d='M18 34q30-9 60 0-8 5-30 5t-30-5z' fill='#26221E'/><path d='M31 32l3-18q14-7 18 0 7-6 11 1l3 17q-17-4-35 0z' fill='#3D3120'/>",
        'topper' => "<path d='M20 33h56v5H20z' fill='#131114'/><path d='M32 4h32v30H32z' fill='#1C191D'/><path d='M32 26h32v5H32z' fill='#4A2226'/>", default => "<path d='M31 38q-1-6 2-10M65 38q1-6-2-10' stroke='{$c}' stroke-width='3' fill='none'/>" };
    // brows go down in the middle when they are against you and up when they are not
    $b = [-3 => 5, -2 => 4, -1 => 2, 0 => 0, 1 => -1, 2 => -2, 3 => -3][$mood];
    $brow = 41 - ($mood > 0 ? 1 : 0);
    $eyes = "<path d='M36 {$brow}l9 {$b}M60 {$brow}l-9 {$b}' stroke='#1A1310' stroke-width='2.4' stroke-linecap='round'/>" . ($mood === 3 ? "<path d='M37 48q3-3 6 0M53 48q3-3 6 0' stroke='#17120E' stroke-width='2.4' fill='none' stroke-linecap='round'/>" : ($mood === -3 ? "<path d='M37 47h7M52 47h7' stroke='#17120E' stroke-width='2.2'/>" : "<circle cx='40.500' cy='47' r='2.300' fill='#17120E'/><circle cx='55.500' cy='47' r='2.300' fill='#17120E'/>"));
    $m = [-3 => -5, -2 => -4, -1 => -2, 0 => 0, 1 => 2, 2 => 5, 3 => 7][$mood];
    $mouth = "<path d='M41 " . (60 - ($m < 0 ? 0 : intdiv($m, 2))) . "q7 {$m} 14 0' stroke='#5A2A20' stroke-width='2.2' fill='none' stroke-linecap='round'/>";
    $extra = $hair === 'glasses' ? "<circle cx='40.500' cy='47' r='6.500' fill='none' stroke='#1A1A1E' stroke-width='1.800'/><circle cx='55.500' cy='47' r='6.500' fill='none' stroke='#1A1A1E' stroke-width='1.800'/><path d='M47 47h2' stroke='#1A1A1E' stroke-width='1.800'/>" : '';
    $arms = $mood <= -2 ? "<path d='M14 100q34-14 68 0M18 104q28-20 60-6' stroke='#000' stroke-opacity='.45' stroke-width='5' fill='none'/>" : '';      // arms folded
    return $back . $body . $arms . "<g" . ($mood >= 1 ? " transform='rotate(" . (2 * $mood) . " 48 70)'" : '') . ">{$face}{$top}{$eyes}<path d='M48 46l-2 8h4' stroke='#000' stroke-opacity='.3' stroke-width='1.500' fill='none'/>{$mouth}{$extra}</g>";
}

function law_portrait(array $who, int|string $seed, int $size = 72, int $mood = 0): string
{
    return "<svg class='bust' viewBox='0 0 96 104' width='{$size}' height='" . (int)round($size * 104 / 96) . "' aria-hidden='true' focusable='false'><path d='M0 0h96v104H0z' fill='#2A2620'/>" . law_bust($who['hat'], $who['coat'], $seed, $mood) . '</svg>';
}

/** Somebody who says they saw you. Their hats are in the order of the list in engine/law/words.php. */
function law_witness(array $e, int $size): string
{
    $hats = ['scarf', 'cap', 'bob', 'part', 'cap', 'scarf', 'bald', 'bun', 'cap', 'curl', 'cap', 'bun', 'glasses', 'hair', 'trilby', 'bob'];
    $i = (int)array_search($e['who'], law_words('witnesses'), true);
    return law_portrait(['hat' => $hats[$i], 'coat' => ['#4A4338', '#3A4148', '#54363A', '#3E4636'][$i % 4]], $i * 13 + 5, $size, $e['st'] === 'shaken' ? 0 : -1);
}

/** The courtroom, 960 by 380: the bench, both tables, and you. */
function law_room(array $c, bool $late = false): string
{
    $j = law_words('judges')[$c['judge']];
    $p = law_words('prosecutors')[$c['prosecutor']];
    $l = law_words('lawyers')[$c['lawyer']];
    $wall = $o = '';
    for ($x = 0; $x < 960; $x += 60) {
        $wall .= "M" . ($x + 6) . " 214h48v64h-48z";
    }
    $day = art_phase() === 'day';
    foreach ([150, 810] as $x) {
        $o .= "<path d='M" . ($x - 42) . " 200V62q0-40 42-40t42 40v138z' fill='" . ($day ? '#B9C4C4' : '#2B3A4C') . "'/><path d='M{$x} 22v178M" . ($x - 42) . " 78h84M" . ($x - 42) . " 136h84' stroke='#241C15' stroke-width='6'/><path d='M" . ($x - 50) . " 200h100v10h-100z' fill='#241C15'/>";
    }
    $who = "<g transform='translate(436 52) scale(.92)'>" . law_bust($j['hat'], '#7A1F24', $c['judge']) . "</g>";
    $bench = "<path d='M372 146h216v132H372z' fill='#5B3B22'/><path d='M360 138h240v14H360z' fill='#7A5230'/><path d='M388 166h56v96h-56zM452 166h56v96h-56zM516 166h56v96h-56z' fill='#4A2F1B'/><path d='M548 126h22l4 12h-30z' fill='#D9C59A'/><path d='M396 122h26v16h-26z' fill='#E9E2D0'/><path d='M399 127h20M399 131h14' stroke='#8A806A' stroke-width='1.500'/>";
    $arms = "<path d='M480 8l30 10v16q-6 16-30 24-24-8-30-24V18z' fill='#C9A24A'/><path d='M480 16v32M460 28h40M462 28l-5 10h10zM498 28l-5 10h10z' stroke='#3A2A16' stroke-width='2.500' fill='none'/>";
    $side = fn (int $x, string $inner, string $on): string => "<g transform='translate({$x} 196) scale(.95)'>{$inner}</g><path d='M" . ($x - 26) . " 288h150v12h-150z' fill='#7A5230'/><path d='M" . ($x - 18) . " 300h134v60h-134z' fill='#4A2F1B'/>{$on}";
    $them = $side(654, law_bust($p['hat'], $p['coat'], $c['prosecutor'], -1), "<path d='M700 272h44v16h-44z' fill='#C9B48A'/><path d='M704 266h40v6h-40z' fill='#E9E2D0'/><path d='M708 260h34v6h-34z' fill='#B9A47A'/>");
    $chair = "<path d='M240 232h46v56h-46z' fill='#3A2616'/><path d='M247 240h32v30h-32z' fill='#241810'/>";
    $us = $side(216, $late ? '' : law_bust($l['hat'], $l['coat'], $c['lawyer'], 1), '');
    // you, in the tan coat, in the dock
    $you = "<g transform='translate(480 344) scale(1.350)'>" . street_person('#C39A56', 'none') . "</g><path d='M434 296h92v7h-92z' fill='#C9A24A'/><path d='M438 303v58M456 303v58M474 303v58M492 303v58M510 303v58M522 303v58' stroke='#8A6A2E' stroke-width='4'/>";
    return "<svg class='room' viewBox='0 0 960 380' preserveAspectRatio='xMidYMid slice' role='img' aria-label='" . e("{$j['name']} on the bench, {$p['name']} for the city, " . ($late ? 'an empty chair' : $l['name']) . ' beside you') . "'><path d='M0 0h960v380H0z' fill='#3B2A1D'/><path d='M0 0h960v204H0z' fill='#4B3826'/><path d='M0 204h960v6H0z' fill='#6E4C2C'/><path d='{$wall}' fill='#332316'/>{$o}<path d='M0 300h960v80H0z' fill='#231A13'/>"
        . ($day ? "<path d='M108 210L20 380h170l2-170zM768 210l-60 170h180l-36-170z' fill='#E8DFC4' opacity='.07'/>" : '') . "{$arms}{$who}{$bench}{$chair}{$us}{$you}{$them}</svg>";
}

/** A thing out of the file, 96 by 72. */
function law_exhibit(string $what): string
{
    $paper = "<path d='M22 6h52v60H22z' fill='#E9E2D0'/>";
    $lines = "<path d='M29 18h38M29 26h38M29 34h30M29 42h38M29 50h22' stroke='#8A806A' stroke-width='2.500'/>";
    $o = match ($what) {
        'glove' => "<path d='M34 66V38l-8-10 5-5 8 8-1-21 6-1 4 19 1-21h6l1 21 5-17 6 2-4 22v31z' fill='#6B4A2C'/><path d='M33 58h29v8H33z' fill='#4A3220'/>",
        'bar' => "<path d='M14 58L70 18q8-6 12 2l-6 3q-3-3-7 1L18 63z' fill='#7D8790'/><path d='M14 58l4 5-9 2z' fill='#A9B2B9'/>",
        'print' => "<path d='M8 8h80v56H8z' fill='#BFB49C'/><path d='M30 20q14-8 26 2 12-2 18 6 6 12-8 16-16 2-22-4-18 4-20-8 0-8 6-12z' fill='#8E8470'/><path d='M34 24l4 14M42 22l4 16M58 28v12M66 28v12' stroke='#BFB49C' stroke-width='2.500'/>",
        'hat' => "<path d='M8 50q40-14 80 0-8 10-40 10T8 50z' fill='#2B2320'/><path d='M26 46l4-28q18-10 22 0 10-8 16 2l3 26q-22-7-45 0z' fill='#4A3A2C'/><path d='M27 40q22-7 43 0l1 6q-22-7-45 0z' fill='#8C3B34'/>",
        'key' => "<circle cx='28' cy='36' r='14' fill='none' stroke='#C9A24A' stroke-width='7'/><path d='M42 33h42v7h-6v9h-6v-9h-7v7h-6v-7H42z' fill='#C9A24A'/>",
        'match' => "<path d='M26 14h44v46H26z' fill='#8C3B34'/><path d='M26 50h44v10H26z' fill='#3A2A20'/><path d='M36 14V4M44 14V2M52 14V4M60 14V3' stroke='#D9C59A' stroke-width='3'/><path d='M34 24h28M34 32h18' stroke='#E9D9B4' stroke-width='2.500'/>",
        'watch' => "<path d='M40 0h16v14H40zM40 58h16v14H40z' fill='#4A3220'/><circle cx='48' cy='36' r='23' fill='#C9A24A'/><circle cx='48' cy='36' r='18' fill='#EFE8D6'/><path d='M48 24v12l9 6' stroke='#1A1A1E' stroke-width='3' fill='none'/><path d='M38 26l22 22' stroke='#8A806A' stroke-width='1.500'/>",
        'bottle' => "<path d='M42 4h12v16q10 6 10 16v32H32V36q0-10 10-16z' fill='#3F6B5A'/><path d='M34 40h28v16H34z' fill='#DACDB0'/><path d='M42 4h12v5H42z' fill='#8C3B34'/><path d='M38 45h20M38 50h12' stroke='#6A6250' stroke-width='2'/>",
        'ledger' => "<path d='M8 10h38l2 3 2-3h38v54H50l-2 3-2-3H8z' fill='#5A3A26'/><path d='M12 14h34v46H12zM50 14h34v46H50z' fill='#E9E2D0'/><path d='M17 22h24M17 30h24M17 38h24M17 46h16M55 22h24M55 30h24M55 46h24' stroke='#8A806A' stroke-width='2'/><path d='M55 38h24' stroke='#B23A2E' stroke-width='3'/>",
        'photo' => "<path d='M14 6h68v60H14z' fill='#EFE8D6'/><path d='M20 12h56v42H20z' fill='#4C4A4C'/><path d='M40 54V38l-4-2 2-4 4-1v-5h12v5l4 1 2 4-4 2v16z' fill='#1E1D20'/><path d='M34 27h26v3H34z' fill='#1E1D20'/><path d='M66 12h4v42h-4z' fill='#7A776F'/>",
        'ticket' => "<path d='M10 18h76v12a6 6 0 000 12v12H10V42a6 6 0 000-12z' fill='#C97A2B'/><path d='M62 18v36' stroke='#5A3A16' stroke-width='2' stroke-dasharray='3 3'/><path d='M22 28h32M22 36h24M22 44h30' stroke='#5A3A16' stroke-width='3'/>",
        'letter' => "<path d='M22 6h52v36l-7 5 3 7-9 3-4 9H22z' fill='#E3D9C0'/><path d='M74 42l-7 5 3 7-9 3-4 9 14-6z' fill='#2B211A'/><path d='M29 16h38M29 24h34M29 32h38M29 40h24M29 48h20' stroke='#5E5646' stroke-width='2'/>",
        'register' => $paper . $lines . "<path d='M28 54q6-8 10 0t10-2 12 0' stroke='#1D3557' stroke-width='2.500' fill='none'/>", 'envelope' => "<path d='M10 14h76v46H10z' fill='#D9C59A'/><path d='M10 14l38 28 38-28' stroke='#8A7548' stroke-width='3' fill='none'/><circle cx='48' cy='40' r='7' fill='#8C3B34'/>",
        default => $paper . $lines };
    return "<svg class='exhibit' viewBox='0 0 96 72' width='96' height='72' aria-hidden='true' focusable='false'>{$o}</svg>";
}
