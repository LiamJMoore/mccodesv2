<?php
declare(strict_types=1);

/** LMCodes: the drawings of Earwig: its mark, and the faces of the shops, the powers and the machines that post there. 96 by 96. */

/** Whatever stands beside a voice of the city, as a picture of its own. Needs engine/Art.php, PhoneArt.php and SoulsArt.php, and no database. */
function feed_face(string $voice): string
{
    $c = (require dirname(__DIR__) . '/feed/cast.php')[$voice] ?? null;
    $face = $c[4] ?? 'none';
    $svg = match (true) {
        $face === 'soul' => souls_face($voice, 96),
        $face === 'own' => feed_person(feed_looks()[$voice]),
        default => "<svg viewBox='0 0 96 96'>" . feed_drawn($face) . '</svg>',
    };
    return str_contains(substr($svg, 0, 200), 'xmlns=') ? $svg : '<svg xmlns="http://www.w3.org/2000/svg"' . substr($svg, 4);
}

function feed_drawn(string $what): string
{
    $eyes = fn (int $x, int $y, int $gap, string $ink = '#17120E'): string => "<g fill='{$ink}'><circle cx='" . ($x - $gap) . "' cy='{$y}' r='3.200'/><circle cx='" . ($x + $gap) . "' cy='{$y}' r='3.200'/></g>";
    $bg = fn (string $c): string => "<path d='M0 0h96v96H0z' fill='{$c}'/>";
    return match ($what) {
        // ---- the shops: what hangs over the door
        'milk' => $bg('#23424A') . "<path d='M0 74h96v22H0z' fill='#1A3138'/><path d='M22 78V44l10-14V20h16v10l10 14v34z' fill='#F1EDE2'/><path d='M48 20v10l10 14v34h-9V44l-9-14V20z' fill='#CFC9B8'/><path d='M30 14h20v9H30z' fill='#C9423A'/><path d='M22 50h36v14H22z' fill='#4C7FC3'/>"
            . "<path d='M58 80q-2-20 10-24l-2-11 8 6h6l8-6-1 12q7 7 5 23z' fill='#D98A3A'/><path d='M70 60h.1M81 60h.1' stroke='#17120E' stroke-width='4' stroke-linecap='round'/><path d='M73 66q2.500 2 5 0' stroke='#17120E' stroke-width='1.600' fill='none'/><path d='M60 74q8-3 12 0M92 72q-4-2-8 0' stroke='#B96E26' stroke-width='3' fill='none'/>",
        'balls' => $bg('#4A2A2E') . "<path d='M48 0v22M20 22h56' stroke='#2B181B' stroke-width='6' stroke-linecap='round'/><path d='M24 24v10M72 24v10M48 24v30' stroke='#8A6A2A' stroke-width='3'/><g fill='#D9A52E'><circle cx='24' cy='46' r='14'/><circle cx='72' cy='46' r='14'/><circle cx='48' cy='68' r='16'/></g><g fill='#F2D27A'><circle cx='19' cy='41' r='4'/><circle cx='67' cy='41' r='4'/><circle cx='42' cy='62' r='4.500'/></g>",
        'shell' => $bg('#2F5A66') . "<path d='M0 70q12-7 24 0t24 0 24 0 24 0v26H0z' fill='#1F4350'/><path d='M14 52q4-34 40-36 28 0 30 24 0 18-20 24-34 10-50-12z' fill='#8C8478'/><path d='M22 50q6-24 34-26 20 0 21 16-1 13-17 17-26 7-38-7z' fill='#E7E1D3'/><path d='M30 48q8-15 26-16 13 1 13 9-2 9-14 11-16 4-25-4z' fill='#C7BFAE'/><circle cx='56' cy='42' r='6.500' fill='#FFFDF6'/><circle cx='54' cy='40' r='2' fill='#D7D2C6'/>",
        'cup' => $bg('#5A3B2C') . "<path d='M0 76h96v20H0z' fill='#46291D'/><ellipse cx='46' cy='76' rx='34' ry='6' fill='#E9E1D0'/><path d='M22 42h48q0 32-24 32T22 42z' fill='#F4EFE2'/><path d='M70 46q14-2 12 10-2 9-16 9' stroke='#F4EFE2' stroke-width='6' fill='none'/><ellipse cx='46' cy='42' rx='24' ry='5' fill='#3A1F14'/><path d='M36 30q-6-7 0-13M48 30q-6-7 0-13M60 30q-6-7 0-13' stroke='#C9B79F' stroke-width='3' fill='none' stroke-linecap='round'/>",
        'bell' => $bg('#2E2A44') . "<path d='M12 74h72v7H12z' fill='#B98A22'/><path d='M18 74q2-36 30-36t30 36z' fill='#C9CDD2'/><path d='M60 42q15 8 16 32h-9q0-20-7-32z' fill='#9AA0A8'/><circle cx='48' cy='33' r='6' fill='#E3B53A'/><path d='M28 66q2-16 12-20' stroke='#F4F6F8' stroke-width='4' fill='none' stroke-linecap='round'/>",
        'book' => $bg('#3C4A34') . "<path d='M10 72h76v8H10z' fill='#2A3524'/><path d='M16 24h12v48H16z' fill='#8E3A2C'/><path d='M30 16h14v56H30z' fill='#C9A24A'/><path d='M46 28h10v44H46z' fill='#3E5F7A'/><path d='M59 26l13-4 13 47-13 4z' fill='#6B3E5E'/><g stroke='#0004' stroke-width='3'><path d='M16 32h12M16 62h12M30 26h14M30 60h14M46 38h10'/><path d='M62 34l13-4M69 62l13-4'/></g>",
        'hatchb' => $bg('#56605A') . "<path d='M12 14h72v64H12z' fill='#2B312E'/><path d='M12 14h72v26H12z' fill='#8B958E'/><path d='M12 20h72M12 27h72M12 34h72' stroke='#6D776F' stroke-width='2'/><path d='M8 76h80v8H8z' fill='#A98B55'/><path d='M34 76V60q14-9 28 0v16z' fill='#1A1E1C'/>" . $eyes(48, 54, 9, '#F0E9A8') . "<path d='M62 4h26v24H62z' fill='#E9E3D0'/><path d='M70 9v14M70 9h5q5 0 5 3.500t-5 3.500h-5M70 16h6q5 0 5 3.500t-5 3.500h-6' stroke='#1A1E1C' stroke-width='2.600' fill='none'/>",
        // ---- the powers: a seal each, in the colour they have on the city's pages
        'union' => $bg('#1C3A4C') . "<circle cx='48' cy='48' r='36' fill='none' stroke='#5AA9D6' stroke-width='6' stroke-dasharray='10 4'/><path d='M48 24v44M36 34h24M28 52q2 18 20 18t20-18' stroke='#E6F1F7' stroke-width='6' fill='none' stroke-linecap='round'/><circle cx='48' cy='23' r='5' fill='none' stroke='#E6F1F7' stroke-width='4'/><path d='M22 56l6-8 7 7M74 56l-6-8-7 7' fill='none' stroke='#E6F1F7' stroke-width='4'/>",
        'press' => $bg('#E9E3CF') . "<path d='M14 16h68v64H14z' fill='#F8F4E6' stroke='#1A1814' stroke-width='3'/><path d='M20 23h56v9H20z' fill='#1A1814'/><path d='M20 39h26v22H20z' fill='#8A8474'/><path d='M27 57q0-10 6-10t6 10z' fill='#1A1814'/><circle cx='33' cy='45' r='4' fill='#1A1814'/><path d='M51 41h25M51 48h25M51 55h25M51 62h18M20 68h56M20 74h40' stroke='#1A1814' stroke-width='2.600'/>",
        'old' => $bg('#2C2440') . "<path d='M48 12l30 8v26q0 26-30 38Q18 72 18 46V20z' fill='#B39AE0'/><path d='M48 12l30 8v26q0 26-30 38z' fill='#8F75C4'/><path d='M18 44h60M48 14v68' stroke='#2C2440' stroke-width='4'/><g fill='#F1EBFB'><path d='M28 36V26l4 4 3-5 3 5 4-4v10z'/><circle cx='63' cy='30' r='5.500'/><path d='M34 52l6 8-6 8-6-8z'/><path d='M57 66V54h4v4h4v-4h4v12z'/></g>",
        'law' => $bg('#1B2A46') . "<path d='M48 10l9 9 13-2 2 13 11 7-6 11 6 11-11 7-2 13-13-2-9 9-9-9-13 2-2-13-11-7 6-11-6-11 11-7 2-13 13 2z' fill='#C9CDD2'/><circle cx='48' cy='48' r='21' fill='#4C7FC3'/><circle cx='48' cy='48' r='15' fill='#1B2A46'/><path d='M41 50v-6a7 7 0 0 1 14 0v6' stroke='#E9EDF2' stroke-width='4' fill='none'/><path d='M38 48h20v12H38z' fill='#E9EDF2'/><circle cx='48' cy='54' r='2.500' fill='#1B2A46'/>",
        'money' => $bg('#143A2C') . "<path d='M4 82q18-44 44-46t44 46z' fill='#1F5A43'/><path d='M34 82V46h28v36z' fill='#E6F2EA'/><path d='M30 46h36L48 30z' fill='#4CC38A'/><path d='M39 52v24M48 52v24M57 52v24' stroke='#143A2C' stroke-width='4'/><path d='M28 82h40' stroke='#E6F2EA' stroke-width='5'/><circle cx='74' cy='22' r='9' fill='#E3B53A'/>",
        'street' => $bg('#5A1F1B') . "<path d='M10 52h76v9H10z' fill='#EFC9A4'/><path d='M18 61v24M78 61v24' stroke='#EFC9A4' stroke-width='6'/><g fill='#EF6A62'><circle cx='24' cy='30' r='8'/><circle cx='48' cy='25' r='8'/><circle cx='72' cy='30' r='8'/><path d='M12 52q0-12 12-12t12 12zM36 52q0-16 12-16t12 16zM60 52q0-12 12-12t12 12z'/></g><path d='M40 52q0-7 8-7t8 7z' fill='#F7E3B4'/>",
        // ---- the machines: they have been looked at for so long that they look back
        'bus' => $bg('#3A3F47') . "<path d='M0 78h96v18H0z' fill='#24272C'/><path d='M14 78V22q0-10 10-10h48q10 0 10 10v56z' fill='#B23A32'/><path d='M20 34h56v22H20z' fill='#CFE3E8'/><path d='M46 34h4v22h-4z' fill='#B23A32'/><path d='M28 17h40v12H28z' fill='#17161A'/><path d='M52 20q-5-3-7 1t3 4q5 0 4-5 1 7-5 7' stroke='#F2C94C' stroke-width='2.200' fill='none' stroke-linecap='round'/>" . $eyes(48, 46, 14) . "<g fill='#F7E9B0'><circle cx='25' cy='67' r='5'/><circle cx='71' cy='67' r='5'/></g><path d='M38 66q10 6 20 0' stroke='#5E1713' stroke-width='3.500' fill='none' stroke-linecap='round'/><path d='M20 78h12v9H20zM64 78h12v9H64z' fill='#111'/>",
        'lift' => $bg('#6A5636') . "<path d='M20 8h56v82H20z' fill='#3A2E1B'/><path d='M25 24h22v62H25zM49 24h22v62H49z' fill='#C6A867'/><path d='M43 24h4v62h-4zM49 24h4v62h-4z' fill='#A98B4E'/><path d='M34 11h28v10H34z' fill='#17120E'/><path d='M45 13l5 3-5 3' fill='none' stroke='#EF6A62' stroke-width='2.500'/><g fill='#17120E'><circle cx='36' cy='46' r='3.500'/><circle cx='60' cy='46' r='3.500'/></g><path d='M38 60q10-6 20 0' stroke='#17120E' stroke-width='3' fill='none' stroke-linecap='round'/><circle cx='84' cy='52' r='4.500' fill='#F2C94C'/>",
        'vend' => $bg('#2B3550') . "<path d='M20 6h56v80H20z' fill='#D9D2C0'/><path d='M26 12h32v46H26z' fill='#17233B'/><g><path d='M29 17h7v9h-7zM39 17h7v9h-7z' fill='#EF6A62'/><path d='M49 17h7v9h-7zM29 31h7v9h-7z' fill='#F2C94C'/><path d='M39 31h7v9h-7z' fill='#4CC38A'/><path d='M50 33l7 3-4 8-7-3z' fill='#5AA9D6'/></g>" . $eyes(68, 22, 4, '#17120E') . "<path d='M64 30q4 3 8 0' stroke='#17120E' stroke-width='2' fill='none'/><path d='M64 38h8M64 43h8M64 48h8' stroke='#8A8474' stroke-width='3'/><path d='M28 66h30v12H28z' fill='#17120E'/><path d='M24 86h8v5h-8zM64 86h8v5h-8z' fill='#17120E'/>",
        'cam' => $bg('#7D98A3') . "<path d='M0 80h96v16H0z' fill='#5B7079'/><path d='M44 50h8v46h-8z' fill='#4A4F55'/><path d='M22 14h52v38H22z' fill='#E3B53A'/><path d='M22 14h52v7H22z' fill='#F2D27A'/><circle cx='42' cy='35' r='12' fill='#17161A'/><circle cx='42' cy='35' r='7' fill='#34506B'/><circle cx='39' cy='32' r='2.500' fill='#E9F1F6'/><path d='M60 27h9v8h-9z' fill='#FFF7D8'/><path d='M60 42h9' stroke='#17161A' stroke-width='3'/><path d='M27 21q15-8 30 0' stroke='#17161A' stroke-width='3' fill='none' stroke-linecap='round'/>",
        'till' => $bg('#4B5D52') . "<path d='M10 66h76v24H10z' fill='#C9CDD2'/><path d='M18 72h34v12H18z' fill='#2A2E33'/><path d='M60 70h20v16H60z' fill='#EF6A62' opacity='.85'/><path d='M42 46h12v20H42z' fill='#8D939A'/><path d='M22 12h52v36H22z' fill='#2A2E33'/><path d='M26 16h44v28H26z' fill='#BFE3CB'/>" . $eyes(48, 27, 9) . "<path d='M43 37q5-4 10 0' stroke='#17120E' stroke-width='2.500' fill='none' stroke-linecap='round'/><path d='M80 66V10' stroke='#8D939A' stroke-width='4'/><circle cx='80' cy='9' r='6' fill='#EF6A62'/>",
        'fridge' => $bg('#A9674A') . "<path d='M0 82h96v14H0z' fill='#7E4A33'/><path d='M24 6h48v80H24z' fill='#EDEFEA'/><path d='M62 6h10v80H62z' fill='#CDD2CC'/><path d='M24 36h48' stroke='#A3AAA4' stroke-width='3'/><path d='M30 16v13M30 43v18' stroke='#8D938E' stroke-width='4' stroke-linecap='round'/>" . $eyes(51, 52, 8) . "<path d='M45 62q6-3 12 0' stroke='#17120E' stroke-width='2.400' fill='none' stroke-linecap='round'/><path d='M44 13h14v14H44z' fill='#F2D27A'/><path d='M46 18h10M46 22h7' stroke='#8A6A2A' stroke-width='1.600'/><path d='M50 10h3v4h-3z' fill='#C9423A'/>",
        'clock' => $bg('#2E3A34') . "<path d='M42 0h12v14H42z' fill='#17161A'/><circle cx='48' cy='50' r='37' fill='#17161A'/><circle cx='48' cy='50' r='31' fill='#F4EFE2'/><g stroke='#17161A' stroke-width='3.500'><path d='M48 22v6M48 72v6M20 50h6M70 50h6'/></g>" . $eyes(48, 58, 10) . "<path d='M43 67q5 3 10 0' stroke='#17161A' stroke-width='2.500' fill='none' stroke-linecap='round'/><path d='M48 50V30M48 50l13-9' stroke='#17161A' stroke-width='4.500' stroke-linecap='round'/><circle cx='48' cy='50' r='3.500' fill='#C9423A'/>",
        default => $bg('#2A2A2E') . "<circle cx='48' cy='38' r='16' fill='#4A4A50'/><path d='M16 96q2-32 32-32t32 32z' fill='#4A4A50'/>",
    };
}

/** The mark: an earwig, walking off with something. For a reader of the page it is decoration. */
function feed_mark(int $size = 44): string
{
    return "<svg class='ew-mark' viewBox='0 0 72 44' width='" . round($size * 72 / 44) . "' height='{$size}' aria-hidden='true' focusable='false'><g fill='none' stroke='currentColor' stroke-width='2.400' stroke-linecap='round' stroke-linejoin='round'>"
        . "<path d='M57 17q5-10 12-10M58 20q7-6 12-2M47 27l3 9 5 2M39 28l-1 9 4 3M31 28l-5 8 2 4M47 14l2-7 5-2M39 13l-1-7 4-3M31 14l-5-6 1-4'/><path d='M14 18Q3 15 3 6M14 24Q3 27 4 37' stroke-width='3.600'/></g>"
        . "<g fill='currentColor'><path d='M14 21q0-7 11-8l13-1q6 0 6 9t-6 9l-13-1q-11-1-11-8z'/><path d='M45 13h4q4 0 4 8t-4 8h-4q2-8 0-16z'/><ellipse cx='58.500' cy='21' rx='5.500' ry='6'/></g><path d='M22 14v14M28 13v16M34 12.500v17' stroke='var(--bg2,#17171A)' stroke-width='1.600'/><circle cx='60.500' cy='18.500' r='1.400' fill='var(--bg2,#17171A)'/></svg>";
}

/** The people who came with the telephones, drawn on the same head as the rest of the city (engine/mods/SoulsArt.php). */
function feed_looks(): array
{
    return [
        // white perm, big glasses, a cardigan, the kettle with the hat on
        'bea' => ['skin' => 'pale', 'brow' => '#C9C4B6', 'age' => 1, 'mouth' => 'M41 58.500q7 6 14 0',
            'bg' => "<path d='M0 0h96v96H0z' fill='#9C5B66'/><path d='M8 0v96M24 0v96M72 0v96M88 0v96' stroke='#8B4C58' stroke-width='4'/><path d='M70 40h22v4H70z' fill='#5E2F39'/><path d='M74 40q-1-14 7-14t7 14z' fill='#C9CDD2'/><path d='M74 27q1-9 7-9t7 9z' fill='#4CC38A'/><circle cx='81' cy='17' r='2.500' fill='#F4EFE2'/>",
            'back' => "<g fill='#EDEAE2'><circle cx='29' cy='34' r='10'/><circle cx='67' cy='34' r='10'/><circle cx='27' cy='46' r='8'/><circle cx='69' cy='46' r='8'/><circle cx='38' cy='23' r='11'/><circle cx='58' cy='23' r='11'/><circle cx='48' cy='19' r='10'/></g>",
            'coat' => "<path d='M10 96q2-24 27-28h22q25 4 27 28z' fill='#6D7FB3'/><path d='M38 67l10 12 10-12 5 3-12 26h-6L33 70z' fill='#F4EFE2'/><path d='M44 84h.1M44 92h.1' stroke='#3D4A73' stroke-width='4' stroke-linecap='round'/>",
            'hair' => "<g fill='#F7F5EF'><circle cx='36' cy='28' r='7'/><circle cx='47' cy='25' r='7'/><circle cx='59' cy='28' r='7'/></g>",
            'over' => "<g fill='#FFF4' stroke='#B8493C' stroke-width='2.400'><circle cx='39.500' cy='46' r='7'/><circle cx='56.500' cy='46' r='7'/></g><path d='M46.500 46h3' stroke='#B8493C' stroke-width='2.400'/>"],
        // a headset round the neck, three screens, no sleep
        'kev' => ['skin' => 'fair', 'brow' => '#5A3A22', 'mouth' => 'M42 59.500q7 4 13-2',
            'bg' => "<path d='M0 0h96v96H0z' fill='#1B222C'/><path d='M4 8h26v18H4zM66 8h26v18H66zM4 32h22v18H4z' fill='#0E141B'/><path d='M7 22l6-6 5 4 9-9' stroke='#4CC38A' stroke-width='2.400' fill='none'/><path d='M69 12l6 5 5-3 9 9' stroke='#EF6A62' stroke-width='2.400' fill='none'/><path d='M7 46l5-9 5 6 6-4' stroke='#5AA9D6' stroke-width='2.400' fill='none'/>",
            'back' => '', 'coat' => "<path d='M10 96q2-25 28-28h20q26 3 28 28z' fill='#46505E'/><path d='M36 68q12 13 24 0l5 4q-17 18-34 0z' fill='#5B6776'/><path d='M40 80v12M56 80v12' stroke='#DDE1E6' stroke-width='2'/><path d='M28 71q20 22 40 0' stroke='#17161A' stroke-width='6' fill='none'/><path d='M23 64h9v13h-9zM64 64h9v13h-9z' fill='#C9423A'/>",
            'hair' => "<path d='M28 44q-3-25 20-25 24 0 20 25l-3-8-6 2-3-7-7 6-6-6-6 7-5-2z' fill='#5A3A22'/><path d='M52 20l6-8 1 9M42 20l-4-7 9 5' fill='#5A3A22'/>",
            'over' => "<path d='M37 50.500q4 2 7 0M52 50.500q4 2 7 0' stroke='#8E6A78' stroke-width='1.800' fill='none'/><path d='M36 60q3 7 12 7t12-7' stroke='#5A3A2266' stroke-width='4' fill='none' stroke-dasharray='1 2'/>"],
        // curtains, binoculars, a whistle
        'moira' => ['skin' => 'fair', 'brow' => '#6B4A34', 'age' => 1, 'mouth' => 'M42 60.500q6-2 12 0',
            'bg' => "<path d='M0 0h96v96H0z' fill='#22303C'/><path d='M0 0h26q2 50-12 96H0zM96 0H70q-2 50 12 96h14z' fill='#7E8F5A'/><path d='M8 0q3 50-3 96M18 0q2 40-7 80M88 0q-3 50 3 96M78 0q-2 40 7 80' stroke='#66764A' stroke-width='3' fill='none'/><path d='M0 0h96v8H0z' fill='#4A5636'/>",
            'back' => "<path d='M27 50q-4-30 21-31 25 1 21 31-1 8-7 9H34q-6-1-7-9z' fill='#8C6A4A'/>", 'coat' => "<path d='M10 96q2-24 27-28h22q25 4 27 28z' fill='#3F5C52'/><path d='M36 68l12 12 12-12 4 5-16 16-16-16z' fill='#E9E3D0'/><path d='M36 70q0 18 12 20 12-2 12-20' stroke='#17161A' stroke-width='2' fill='none'/><path d='M37 84h9v11h-9zM50 84h9v11h-9zM45 87h6v4h-6z' fill='#17161A'/>",
            'hair' => "<path d='M29 45q-2-24 19-24 21 0 19 24-3-13-12-15-12 5-21 3-4 5-5 12z' fill='#8C6A4A'/><g fill='#C97B8A'><circle cx='34' cy='22' r='4.500'/><circle cx='48' cy='17' r='4.500'/><circle cx='62' cy='22' r='4.500'/></g>", 'over' => ''],
        // a rosette, a very good haircut, a wall of himself
        'hatch' => ['skin' => 'fair', 'brow' => '#6E6256', 'mouth' => 'M39 57q9 9 18 0-9 3-18 0z',
            'bg' => "<path d='M0 0h96v96H0z' fill='#5AA9D6'/><path d='M0 58l96-22v12L0 70z' fill='#F4EFE2'/><path d='M4 6h20v26H4zM72 4h20v24H72z' fill='#F4EFE2'/><path d='M8 28q0-10 6-10t6 10zM76 24q0-9 6-9t6 9z' fill='#2C3A56'/><circle cx='14' cy='14' r='4' fill='#2C3A56'/><circle cx='82' cy='11' r='4' fill='#2C3A56'/>",
            'back' => '', 'coat' => "<path d='M6 96q2-26 30-28h24q28 2 30 28z' fill='#2C3A56'/><path d='M37 67l11 13 11-13 3 4-14 25-14-25z' fill='#F4EFE2'/><path d='M45 78h6l2 18H43z' fill='#C9423A'/><g fill='#E3B53A'><circle cx='72' cy='80' r='7'/><path d='M68 85l-2 10 5-3 1-6zM76 85l2 10-5-3-1-6z'/></g><circle cx='72' cy='80' r='3.500' fill='#F4EFE2'/>",
            'hair' => "<path d='M29 42q-3-24 18-25 22-2 21 25-2-9-6-12-14 4-27-2-5 5-6 14z' fill='#8A7A66'/><path d='M31 27q12-12 34-3' stroke='#A99A84' stroke-width='2.500' fill='none'/>", 'over' => ''],
        // the helmet, the square bag, the rain
        'jaz' => ['skin' => 'brown', 'brow' => '#17120E', 'mouth' => 'M41 58.500q7 6 14 0',
            'bg' => "<path d='M0 0h96v96H0z' fill='#2F4A4F'/><path d='M12 4l-5 14M30 0l-5 14M86 8l-5 14M70 0l-4 11M8 40l-4 12M92 44l-4 12' stroke='#7FA3A8' stroke-width='2' stroke-linecap='round'/><path d='M14 44h68v52H14z' fill='#E3B53A'/><path d='M14 44h68v8H14z' fill='#B98A22'/>",
            'back' => "<path d='M30 44q-8 16-3 30h8V44zM66 44q8 16 3 30h-8V44z' fill='#17120E'/>", 'coat' => "<path d='M12 96q2-25 27-28h18q25 3 27 28z' fill='#C9423A'/><path d='M34 70l-6 26h9l3-28zM62 70l6 26h-9l-3-28z' fill='#17161A'/><path d='M40 68l8 6 8-6v5l-8 7-8-7z' fill='#8E2F2A'/><path d='M18 88h60' stroke='#F2E9B0' stroke-width='4'/>",
            'hair' => "<path d='M26 38q-1-24 22-24t22 24q-22-8-44 0z' fill='#F4EFE2'/><path d='M36 16q-5 8-5 19M48 14v20M60 16q5 8 5 19' stroke='#2F4A4F' stroke-width='3.500' fill='none'/><path d='M29 38q-1 24 19 30 20-6 19-30' stroke='#17161A' stroke-width='2' fill='none'/>", 'over' => ''],
        // a ring light, sunglasses pushed up, somebody else's scarf
        'lexi' => ['skin' => 'tan', 'brow' => '#5A3A22', 'mouth' => 'M42 58q6 5 12 0-6-3-12 0z',
            'bg' => "<path d='M0 0h96v96H0z' fill='#D8A7A0'/><circle cx='48' cy='42' r='38' fill='none' stroke='#FFF6EE' stroke-width='6'/><path d='M4 96V72h12v24zM82 96V66h10v30z' fill='#7E9A78'/><path d='M10 72q-8-10-2-18 6 8 2 18zM87 66q-7-8 0-18 7 10 0 18z' fill='#7E9A78'/>",
            'back' => "<path d='M22 82q-2-62 26-63 28 1 26 63-8 4-14-1V44H36v37q-6 5-14 1z' fill='#C98F4A'/>", 'coat' => "<path d='M14 96q2-23 25-28h18q23 5 25 28z' fill='#F4EFE2'/><path d='M35 68q13 9 26 0l5 8q-18 14-36 0z' fill='#E77F6D'/><path d='M56 78l5 18h-9l-2-16z' fill='#D26555'/>",
            'hair' => "<path d='M28 48q-2-28 20-28 22 0 20 28-3-16-20-22-17 6-20 22z' fill='#C98F4A'/><path d='M31 27h14v7q-7 5-12 0zM51 27h14l-2 7q-5 5-12 0zM44 29h8' fill='#17161A' stroke='#17161A' stroke-width='2'/>", 'over' => "<path d='M37 53h5M54 53h5' stroke='#D9785F88' stroke-width='4' stroke-linecap='round'/>"],
        // the map behind him, and a jumper
        'sunny' => ['skin' => 'brown', 'brow' => '#17120E', 'mouth' => 'M40 58q8 7 16 0',
            'bg' => "<path d='M0 0h96v96H0z' fill='#3A6E9A'/><path d='M6 14q14-10 22 2t4 26-18 28L2 60zM70 6q18-4 24 16t-8 36-16-10 0-42z' fill='#6FA05A'/><circle cx='17' cy='26' r='7' fill='#F2C94C'/><path d='M74 30q0-6 6-6t6 5q5 1 4 6H74q-4-2 0-5z' fill='#F4EFE2'/><path d='M76 39l-2 5M82 39l-2 5M88 39l-2 5' stroke='#CFE3F0' stroke-width='2'/>",
            'back' => '', 'coat' => "<path d='M8 96q2-25 29-28h22q27 3 29 28z' fill='#E08A2E'/><path d='M36 67q12 10 24 0v7q-12 10-24 0z' fill='#B8691C'/><path d='M12 86l6-5 6 5 6-5 6 5 6-5 6 5 6-5 6 5 6-5 6 5 6-5 6 5' stroke='#F4EFE2' stroke-width='3' fill='none'/>",
            'hair' => "<path d='M28 42q-2-25 20-25t20 25q-1-7-5-10-9 3-15-1-7 5-15 1-4 4-5 10z' fill='#17120E'/>", 'over' => "<path d='M37 55.500q5-3 11-.5 6-2.500 11 .5-5 2.500-11 1.500-6 1-11-1.500z' fill='#17120E'/>"],
        // sideburns, a bow tie that lights up, a glitter ball
        'terry' => ['skin' => 'pale', 'brow' => '#3A2A22', 'age' => 1, 'mouth' => 'M40 58q8 7 16 0',
            'bg' => "<path d='M0 0h96v96H0z' fill='#33204A'/><path d='M80 0v12' stroke='#8A7F9A' stroke-width='2'/><circle cx='80' cy='23' r='12' fill='#C9CDD2'/><path d='M69 19h22M68 26h24M74 13q-3 10 0 20M86 13q3 10 0 20' stroke='#7C7F9A' stroke-width='1.500' fill='none'/><g fill='#F2C94C'><path d='M10 14h5v5h-5zM22 34h4v4h-4zM6 48h5v5H6z'/></g><g fill='#EF6A62'><path d='M26 10h4v4h-4zM8 32h4v4H8zM88 52h5v5h-5z'/></g>",
            'back' => '', 'coat' => "<path d='M6 96q2-26 31-28h22q29 2 31 28z' fill='#7A2E6B'/><path d='M36 67l12 15 12-15 5 4-17 25-17-25z' fill='#F4EFE2'/><path d='M27 72l13 24h-7L20 76zM69 72L56 96h7l13-20z' fill='#A24A90'/><path d='M36 74l12 5 12-5v11l-12-5-12 5z' fill='#F2C94C'/>",
            'hair' => "<path d='M27 52q-4-34 21-34 26 0 21 34h-5l-1-18q-16-8-30 1l-1 17z' fill='#3A2A22'/><path d='M36 22q8-10 22-5 8 3 8 12-14-8-30-7z' fill='#54403A'/>", 'over' => ''],
        // the van, seen past him
        'gaz' => ['skin' => 'fair', 'brow' => '#A8752F', 'mouth' => 'M42 59q6 4 14-1',
            'bg' => "<path d='M0 0h96v96H0z' fill='#8A9AA0'/><path d='M0 66h96v30H0z' fill='#5E6A6E'/><path d='M2 22h56l14 0 18 20v28H2z' fill='#EDEFEA'/><path d='M68 28h6l11 13H68z' fill='#3E5563'/><path d='M8 50h44' stroke='#C9423A' stroke-width='5'/><circle cx='16' cy='70' r='8' fill='#17161A'/><circle cx='80' cy='70' r='8' fill='#17161A'/>",
            'back' => '', 'coat' => "<path d='M8 96q2-25 29-28h22q27 3 29 28z' fill='#C9D94A'/><path d='M36 68q12 11 24 0l4 4q-16 17-32 0z' fill='#3F4A52'/><path d='M27 72l5 24M69 72l-5 24' stroke='#9AA0A8' stroke-width='6'/><path d='M62 34h9' stroke='#0000'/>",
            'hair' => "<path d='M28 44q-1-24 20-24t20 24l-3-7H31z' fill='#C98F4A'/><path d='M27 36q1-20 21-20t21 20q-20-7-42 0z' fill='#2C3A56'/><path d='M27 36q-9 0-12 5 12 0 22-7z' fill='#22304A'/>",
            'over' => "<path d='M66 41l8-14' stroke='#E3B53A' stroke-width='3' stroke-linecap='round'/><path d='M66 41l1.500-2.600' stroke='#17161A' stroke-width='3'/><path d='M35 57q4 11 13 11t13-11' stroke='#C98F4A77' stroke-width='5' fill='none' stroke-dasharray='1.500 1.500'/>"],
    ];
}

function feed_person(array $l): string
{
    [$skin, $shade] = MCC_SOULS_SKIN[$l['skin']];
    $head = 'M31 41q0-19 17-19t17 19q0 25-17 27-17-2-17-27z';
    return "<svg viewBox='0 0 96 96'>{$l['bg']}{$l['back']}<path d='M40 56h16v14l-8 9-8-9z' fill='{$shade}'/>{$l['coat']}<defs><clipPath id='h'><path d='{$head}'/></clipPath></defs><path d='{$head}' fill='{$skin}'/><path clip-path='url(#h)' d='M96 16v60H40q14-4 13-18l1-14q0-14 6-24z' fill='{$shade}' opacity='.35'/>"
        . (isset($l['age']) ? "<path d='M39 55l-1.500 4M57 55l1.500 4' stroke='{$shade}' stroke-width='1.300' fill='none' stroke-linecap='round'/>" : '')
        . "<path d='M36.500 45.500q4-3.500 8 0-4 2.800-8 0zM51.500 45.500q4-3.500 8 0-4 2.800-8 0z' fill='#F6F1E6'/><g fill='#17120E'><circle cx='41' cy='45.300' r='1.900'/><circle cx='56' cy='45.300' r='1.900'/></g><path d='M36 45.500q4.500-4.500 9 0M51 45.500q4.500-4.500 9 0' stroke='#17120E' stroke-width='1.300' fill='none'/>"
        . "<path d='M36 39.500q5-2 9 0M51 39.500q4-2 9 0' stroke='{$l['brow']}' stroke-width='2.600' fill='none' stroke-linecap='round'/><path d='M49 45q3 6 2.500 8.500-1.500 1.500-4 .5' stroke='{$shade}' stroke-width='2' fill='none' stroke-linecap='round' stroke-linejoin='round'/>"
        . "<path d='{$l['mouth']}' stroke='#7A3229' stroke-width='2.200' fill='" . (str_ends_with($l['mouth'], 'z') ? '#F6F1E6' : 'none') . "' stroke-linecap='round' stroke-linejoin='round'/>{$l['hair']}{$l['over']}</svg>";
}
