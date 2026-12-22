<?php
declare(strict_types=1);

/** The eight people on the phone, drawn: head and shoulders, 96 by 96. */
function phone_face(string $who, int $size = 56): string
{
    $face = fn (string $skin, string $wide = ''): string => "<path d='M39 58h18v14l-9 8-9-8z' fill='{$skin}'/><path d='M39 63q9 7 18 0v5q-9 7-18 0z' fill='#0003'/><path d='" . ($wide ?: 'M31 40q0-18 17-18t17 18q0 25-17 27-17-2-17-27z') . "' fill='{$skin}'/>";
    $eyes = "<path d='M38 44h5M53 44h5' stroke='#17120E' stroke-width='3.500' stroke-linecap='round'/>";
    $o = match ($who) {
        // the headset, the knitting-needle bun
        'dot' => "<path d='M0 0h96v96H0z' fill='#2C4A4A'/><path d='M12 20h72M12 34h72M12 48h72' stroke='#1E3636' stroke-width='4'/><circle cx='20' cy='20' r='3' fill='#E3B53A'/><circle cx='76' cy='34' r='3' fill='#E0533D'/><path d='M10 96q3-24 28-27h20q25 3 28 27z' fill='#7F3A44'/><path d='M26 46q-3-30 22-30t22 30q0 12-5 18H31q-5-6-5-18z' fill='#A9793B'/><circle cx='48' cy='13' r='10' fill='#A9793B'/><path d='M34 5l30 14' stroke='#DACDB0' stroke-width='2.500'/>"
            . $face('#E8B78F') . "<path d='M30 36q8-11 18-11t18 11q-9-5-18-5t-18 5z' fill='#A9793B'/>{$eyes}<path d='M29 45q0-25 19-25t19 25' stroke='#17161A' stroke-width='4' fill='none'/><path d='M25 40h8v14h-8zM63 40h8v14h-8z' fill='#17161A'/><path d='M67 53q0 10-14 10' stroke='#17161A' stroke-width='3' fill='none'/><path d='M42 58q6 5 12 0' stroke='#8C3B34' stroke-width='3' fill='none' stroke-linecap='round'/>",
        // the helmet on the desk, the moustache
        'quill' => "<path d='M0 0h96v96H0z' fill='#4A3B24'/><path d='M60 6h30v36H60z' fill='#2E2415'/><path d='M66 14h18M66 22h18M66 30h12' stroke='#8A7A5C' stroke-width='2'/><path d='M4 96q2-27 30-29h28q28 2 30 29z' fill='#1F2F47'/><path d='M48 76v20' stroke='#C9CDD2' stroke-width='4' stroke-dasharray='4 5'/><path d='M36 69l12 9 12-9 5 5-17 12-17-12z' fill='#16202E'/>"
            . $face('#D9A679', 'M28 42q0-20 20-20t20 20q1 25-20 27-21-2-20-27z') . "<path d='M28 36q0-16 20-16t20 16l-4-6q-16-6-32 0z' fill='#8C8880'/>{$eyes}<path d='M33 38h11M52 38h11' stroke='#8C8880' stroke-width='3'/><path d='M48 53q-5-3-9 1-4 5-10 3 3 8 11 6 5-1 8-4 3 3 8 4 8 2 11-6-6 2-10-3-4-4-9-1z' fill='#8C8880'/>",
        // the goggles, the oil
        'hob' => "<path d='M0 0h96v96H0z' fill='#54302A'/><path d='M-4 60V44q52-60 104 0v16' stroke='#3A201C' stroke-width='10' fill='none'/><path d='M8 96q2-25 28-28h24q26 3 28 28z' fill='#3F5160'/><path d='M34 68v28M62 68v28' stroke='#2C3A46' stroke-width='6'/>"
            . $face('#8E5B3A') . "<path d='M28 36q0-20 20-20t20 20l-3 2q-17-6-34 0z' fill='#2A2A30'/><path d='M27 33h42v5H27z' fill='#17161A'/><circle cx='39' cy='30' r='8' fill='#9DB4BC' stroke='#B98A22' stroke-width='3'/><circle cx='57' cy='30' r='8' fill='#9DB4BC' stroke='#B98A22' stroke-width='3'/>{$eyes}<path d='M42 58h12' stroke='#4A2A1C' stroke-width='3' stroke-linecap='round'/><path d='M57 50l8 3-7 3z' fill='#17120E'/>",
        // the pencil, the two notebooks
        'nib' => "<path d='M0 0h96v96H0z' fill='#8A7F68'/><path d='M8 12h34M8 20h30M8 28h34M8 36h26M58 12h30M62 20h26' stroke='#6D634E' stroke-width='3'/><path d='M12 96q2-25 26-28h20q24 3 26 28z' fill='#A8752F'/><path d='M36 69l12 16 12-16' stroke='#DACDB0' stroke-width='6' fill='none'/><path d='M27 44q-2-28 21-28t21 28v16h-8V40H35v20h-8z' fill='#7A2E1D'/>"
            . $face('#F0C8A0') . "<path d='M31 39q4-15 18-15 13 0 16 15-10-9-20-8-8 1-14 8z' fill='#7A2E1D'/><path d='M33 40h13v9H33zM50 40h13v9H50zM46 43h4' fill='#FFF3' stroke='#17161A' stroke-width='2.500'/><path d='M38 45h3M55 45h3' stroke='#17120E' stroke-width='3.500' stroke-linecap='round'/><path d='M42 58q7 4 13-1' stroke='#8C3B34' stroke-width='3' fill='none' stroke-linecap='round'/><path d='M62 34l18-13 3 4-18 13z' fill='#E3B53A'/><path d='M80 21l5-3-2 7z' fill='#17161A'/>",
        // the lace collar, the lavender
        'vesper' => "<path d='M0 0h96v96H0z' fill='#4B4160'/><path d='M12 0v96M30 0v96M66 0v96M84 0v96' stroke='#41385466' stroke-width='6'/><path d='M12 96q0-24 26-28h20q26 4 26 28z' fill='#2B2536'/><path d='M34 70q14 16 28 0l6 6q-20 22-40 0z' fill='#E9E3D0'/><circle cx='48' cy='85' r='4' fill='#B39AE0'/><path d='M25 42q-4-28 23-28t23 28q0 8-4 12l-4-14H33l-4 14q-4-4-4-12z' fill='#D9D5CC'/><circle cx='48' cy='12' r='9' fill='#D9D5CC'/>"
            . $face('#F0C8A0', 'M31 41q0-17 17-17t17 17q1 23-17 25-18-2-17-25z') . "<path d='M31 38q5-13 17-14 12 1 17 14-8-7-17-7t-17 7z' fill='#D9D5CC'/><path d='M37 45q3-3 6 0M53 45q3-3 6 0' stroke='#17120E' stroke-width='3' fill='none' stroke-linecap='round'/><path d='M40 55q8 7 16 0' stroke='#8C3B34' stroke-width='3' fill='none' stroke-linecap='round'/><circle cx='36' cy='52' r='4' fill='#E08A7A66'/><circle cx='60' cy='52' r='4' fill='#E08A7A66'/>",
        // the bowler, the gloves
        'pym' => "<path d='M0 0h96v96H0z' fill='#2F3A34'/><path d='M62 0h34v96H62z' fill='#26302B'/><path d='M10 96q2-26 26-28h24q24 2 26 28z' fill='#17161A'/><path d='M38 68l10 13 10-13 4 3-14 25-14-25z' fill='#E9E3D0'/><path d='M45 80h6l3 16H42z' fill='#5E3A5A'/>"
            . $face('#E8D3BC', 'M34 40q0-18 14-18t14 18q0 26-14 28-14-2-14-28z') . "<path d='M20 34q28-9 56 0-4 5-28 5t-28-5z' fill='#0C0C0E'/><path d='M31 33q-2-25 17-25t17 25q-17-5-34 0z' fill='#0C0C0E'/><path d='M31 29q17-5 34 0v4q-17-5-34 0z' fill='#3A3A40'/><path d='M39 45h5M52 45h5' stroke='#17120E' stroke-width='3' stroke-linecap='round'/><path d='M43 59h10' stroke='#7A4A3A' stroke-width='2.500' stroke-linecap='round'/><path d='M70 96q-2-16 6-20 9-2 10 8l2 12z' fill='#C9C4B6'/>",
        // the feather, a rooftop behind
        'kestrel' => "<path d='M0 0h96v96H0z' fill='#B5623A'/><path d='M0 70h18V54h16v16h34V48h12v22h16v26H0z' fill='#4A2620'/><path d='M14 96q3-22 25-27h18q22 5 25 27z' fill='#23222A'/><path d='M32 70q16 12 32 0l4 8q-20 13-40 0z' fill='#C9423A'/>"
            . $face('#B97F55') . "<path d='M29 40q-3-22 19-22t19 22q-3-8-8-9-14 4-24 1-4 3-6 8z' fill='#17130F'/><path d='M60 20q14-14 22-14-2 14-18 20z' fill='#E9E3D0'/><path d='M64 22l14-13' stroke='#8A7F68' stroke-width='1.500'/><path d='M37 41h22v7H37z' fill='#17161A'/><path d='M40 44h4M52 44h4' stroke='#F1EDE2' stroke-width='3' stroke-linecap='round'/><path d='M40 56q9 8 17-1' stroke='#6A2A20' stroke-width='3' fill='none' stroke-linecap='round'/>",
        // the head mirror, the whippet
        default => "<path d='M0 0h96v96H0z' fill='#3A4A54'/><path d='M4 8h22v40H4z' fill='#55676F'/><path d='M8 14h14M8 24h14M8 34h14' stroke='#B9AE98' stroke-width='4'/><path d='M12 96q2-25 26-28h20q24 3 26 28z' fill='#D9D5CC'/><path d='M38 69l10 14 10-14' stroke='#8C8880' stroke-width='3' fill='none'/><path d='M58 78h12v10H58z' fill='#C4BFB3'/>"
            . $face('#64402A') . "<path d='M29 40q-2-21 19-21t19 21l-4-7q-15-5-30 0z' fill='#8C8880'/><path d='M30 32h36v4H30z' fill='#17161A'/><circle cx='48' cy='29' r='8' fill='#C9CDD2'/><circle cx='48' cy='29' r='2.500' fill='#3A4A54'/>{$eyes}<path d='M36 40l8 2M60 40l-8 2' stroke='#8C8880' stroke-width='2.500'/><path d='M36 58q0 10 12 10t12-10q-4 4-12 3-8 1-12-3z' fill='#8C8880'/><path d='M43 56h10' stroke='#3A2016' stroke-width='2.500'/>",
    };
    return "<svg class='portrait' viewBox='0 0 96 96' width='{$size}' height='{$size}' aria-hidden='true' focusable='false'>{$o}</svg>";
}

/** The telephone on the hall table. $ringing: something has come in. */
function phone_drawing(bool $ringing): string
{
    $holes = '';
    for ($i = 0; $i < 10; $i++) {
        $a = deg2rad(-150 + $i * 30);
        $holes .= "<circle cx='" . round(90 + 21 * cos($a), 1) . "' cy='" . round(88 + 21 * sin($a), 1) . "' r='4.200'/>";
    }
    return "<svg class='handset" . ($ringing ? ' ringing' : '') . "' viewBox='0 0 180 140' aria-hidden='true' focusable='false'><path d='M10 124h160v8H10z' fill='#4A3520'/><path d='M44 122q2-52 26-64h40q24 12 26 64z' fill='#1C1B20'/><path d='M36 116h108v8H36z' fill='#2B2A30'/><circle cx='90' cy='88' r='30' fill='#C9A24A'/><g fill='#1C1B20'>{$holes}</g><circle cx='90' cy='88' r='10' fill='#F1EDE2'/><path d='M60 62v-12h10v8h40v-8h10v12z' fill='#2B2A30'/><g class='receiver'><path d='M20 42q0-18 18-20h104q18 2 18 20v10h-32V42H52v10H20z' fill='#2B2A30'/><path d='M16 50h40v9H16zM124 50h40v9h-40z' fill='#1C1B20'/></g><path d='M136 118q22 0 22-14 0-10 10-10' stroke='#8C3B34' stroke-width='4' fill='none' stroke-linecap='round'/></svg>";
}
