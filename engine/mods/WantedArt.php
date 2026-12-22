<?php
declare(strict_types=1);

/**
 * The Most Wanted posters: a printed bill with a drawn portrait, one drawing per villain, all flat shapes lit from the
 * left as in engine/Art.php. A new villain without a drawing here gets a shape in a doorway.
 */

/** The portrait alone, drawn in a 260 by 230 frame. */
function wanted_portrait(string $villain): string
{
    // a head lit from one side: [skin, centre x, top, width, height]
    $head = function (string $skin, int $x, int $y, int $w, int $h): string {
        $a = intdiv($w, 2);
        $path = "M" . ($x - $a) . ' ' . ($y + intdiv($h * 2, 5)) . "Q" . ($x - $a) . " {$y} {$x} {$y}T" . ($x + $a) . ' ' . ($y + intdiv($h * 2, 5)) . 'Q' . ($x + $a) . ' ' . ($y + $h - 14) . " {$x} " . ($y + $h) . 'Q' . ($x - $a) . ' ' . ($y + $h - 14) . ' ' . ($x - $a) . ' ' . ($y + intdiv($h * 2, 5)) . 'z';
        return "<path d='{$path}' fill='{$skin}'/><path d='M" . ($x + 6) . " {$y}Q" . ($x + $a) . " {$y} " . ($x + $a) . ' ' . ($y + intdiv($h * 2, 5)) . 'Q' . ($x + $a) . ' ' . ($y + $h - 14) . " {$x} " . ($y + $h) . 'Q' . ($x + 26) . ' ' . ($y + intdiv($h, 2)) . ' ' . ($x + 6) . " {$y}z' opacity='.28'/>";
    };
    return match ($villain) {
        // hooks behind her, a bun, pearls, and the cleaver
        'marrow' => "<rect width='260' height='230' fill='#5B1F1C'/><path d='M0 34H260M28 34v22q0 14 12 14t12 -12M208 34v30q0 14 12 14t12 -12' fill='none' stroke='#2A0E0D' stroke-width='6'/><path d='M34 66q-14 44 4 78q22 -30 12 -76z' fill='#8E3A33'/><path d='M216 74q-16 46 4 74q18 -30 12 -74z' fill='#8E3A33'/>
            <path d='M34 230q4 -62 62 -72h68q58 10 62 72z' fill='#E4DCC8'/><path d='M96 158l34 34l34 -34l14 72h-96z' fill='#2B2420'/><path d='M60 214l24 -10M176 200l20 14l-12 8M66 190l8 14' stroke='#A3241C' stroke-width='7' stroke-linecap='round' fill='none'/>
            <circle cx='130' cy='30' r='22' fill='#B9B3A6'/><path d='M80 96q-6 -58 50 -58t50 58l-8 26h-84z' fill='#B9B3A6'/>" . $head('#DDAE8B', 130, 54, 84, 108) . "<path d='M88 88q10 -36 42 -34t42 34q-22 -20 -42 -18t-42 18z' fill='#D0CABC'/>
            <path d='M98 98l24 6M162 98l-24 6' stroke='#4B4339' stroke-width='6' stroke-linecap='round'/><path d='M103 110h16M141 110h16' stroke='#17120E' stroke-width='6' stroke-linecap='round'/><path d='M130 106l-6 22h12M100 120q8 5 18 1M142 121q10 4 18 -1' fill='none' stroke='#8A5A3E' stroke-width='3'/>
            <path d='M112 142q18 -9 36 0q-18 7 -36 0z' fill='#8E1F1A'/><path d='M94 166q36 32 72 0' fill='none' stroke='#F4EFE0' stroke-width='9' stroke-dasharray='.1 11' stroke-linecap='round'/>
            <path d='M204 230l10 -66' stroke='#4A2E1B' stroke-width='14'/><path d='M192 96l52 8l-9 64l-52 -8z' fill='#C9CDD0'/><path d='M192 96l-9 64l12 2l9 -64z' fill='#F2F4F4'/><circle cx='232' cy='114' r='5' fill='#5B1F1C'/>",
        // ledgers to the ceiling, a thin face, round glasses, a pencil behind the ear
        'ledger' => "<rect width='260' height='230' fill='#26413C'/><path d='M8 0v230M60 0v230M200 0v230M252 0v230M8 70h52M8 140h52M200 70h52M200 140h52' stroke='#132320' stroke-width='6'/><path d='M14 26h9v41h-9zM26 18h11v49h-11zM40 30h8v37h-8zM15 94h12v43h-12zM30 88h8v49h-8zM206 22h10v45h-10zM219 30h8v37h-8zM230 16h13v51h-13zM207 98h9v39h-9zM232 90h12v47h-12z' fill='#8A6A2B'/><path d='M41 96h11v41h-11zM219 88h10v49h-10zM14 164h30v8h-30zM16 176h32v9h-32zM208 160h30v9h-30z' fill='#6E2A26'/>
            <path d='M54 230q4 -48 48 -58h56q44 10 48 58z' fill='#1B1D22'/><path d='M104 170l26 32l26 -32v-20h-52z' fill='#EDE7D6'/><path d='M130 200l-9 -12l9 -8l9 8zM124 198l6 32l6 -32z' fill='#7A2A22'/>" . $head('#E6C9A6', 130, 34, 68, 132) . "
            <path d='M96 80q-4 -54 36 -52q34 0 32 52q-4 -26 -14 -34q-26 12 -46 4q-6 12 -8 30z' fill='#211C19'/><path d='M160 74l30 -20' stroke='#D9A93A' stroke-width='6' stroke-linecap='round'/><path d='M190 54l6 -4' stroke='#17120E' stroke-width='5' stroke-linecap='round'/>
            <circle cx='114' cy='94' r='14' fill='#DDE9E4'/><circle cx='147' cy='94' r='14' fill='#DDE9E4'/><path d='M104 102l16 -18M138 102l16 -18' stroke='#fff' stroke-width='5'/><path d='M100 94a14 14 0 1028 0a14 14 0 10-28 0M133 94a14 14 0 1028 0a14 14 0 10-28 0M128 92h5' fill='none' stroke='#17120E' stroke-width='3.5'/><path d='M131 100l-7 26h10' fill='none' stroke='#A67C58' stroke-width='3'/>
            <path d='M116 142h28' stroke='#5A2A20' stroke-width='4' stroke-linecap='round'/><path d='M112 132q18 -8 36 0l-6 4q-12 -5 -24 0z' fill='#211C19'/>",
        // a wall of a person in a doorway: no neck, a scar, one gold tooth
        'tuesday' => "<rect width='260' height='230' fill='#B0702C'/><path d='M22 0h216v230h-216z' fill='#40210F'/><path d='M34 0h192v230h-192z' fill='#D99A45'/><path d='M34 0h192v18h-192z' fill='#40210F'/>
            <path d='M0 230q-2 -92 70 -104h120q72 12 70 104z' fill='#17171B'/><path d='M96 126l34 52l34 -52z' fill='#EFE8D8'/><path d='M130 160l-26 -14v26zM130 160l26 -14v26z' fill='#8E1F1A'/><path d='M96 126l34 104M164 126l-34 104' stroke='#33333A' stroke-width='4'/>
            <path d='M80 84q-14 -2 -12 16t18 16zM180 84q14 -2 12 16t-18 16z' fill='#9A6240'/>" . $head('#B67A50', 130, 22, 104, 134) . "<path d='M86 116q0 40 44 42t44 -42q-6 26 -44 26t-44 -26z' fill='#3A2418' opacity='.75'/>
            <path d='M92 74q18 -8 34 4M168 74q-18 -8 -34 4' stroke='#2A1810' stroke-width='9' fill='none' stroke-linecap='round'/><path d='M102 90h14M144 90h14' stroke='#17120E' stroke-width='6' stroke-linecap='round'/><path d='M118 94q-10 22 12 22t12 -22' fill='#A56C45'/><path d='M150 44l10 46M148 56l12 -4M152 70l12 -4' stroke='#E3B08A' stroke-width='3'/>
            <path d='M108 128q22 10 44 0l-5 12h-34z' fill='#2A100C'/><path d='M112 130h36v5h-36z' fill='#EFE8D8'/><path d='M136 129h9v8h-9z' fill='#F2C230'/>",
        // a match held under the chin, goggles on a tall hat, a burning street behind
        'lamplighter' => "<rect width='260' height='230' fill='#1A1626'/><path d='M0 230V150l22 -30l14 26l18 -50l22 44l16 -22l14 32h48l18 -46l20 30l20 -52l22 52l26 -26v122z' fill='#B8441C'/><path d='M0 230v-46l26 -20l18 22l24 -30l26 34h72l24 -36l22 28l24 -20l24 24v44z' fill='#EE9A2E'/>
            <path d='M50 230q6 -54 52 -62h56q46 8 52 62z' fill='#22202A'/><path d='M94 170q36 24 72 0l6 -20q-42 18 -84 0z' fill='#8E2F1C'/>" . $head('#D8A67C', 130, 66, 78, 100) . "<path d='M91 128q4 40 39 40t39 -40q-10 14 -22 12q-17 -8 -34 0q-12 2 -22 -12z' fill='#7A3416'/>
            <path d='M70 82q60 -20 120 0q-14 10 -60 10t-60 -10z' fill='#0E0D13'/><path d='M94 76l-4 -66q40 -12 80 0l-4 66q-36 -10 -72 0z' fill='#0E0D13'/><path d='M92 48q38 -10 76 0v16q-38 -10 -76 0z' fill='#6B5230'/><circle cx='113' cy='54' r='15' fill='#6B5230'/><circle cx='147' cy='54' r='15' fill='#6B5230'/><circle cx='113' cy='54' r='10' fill='#F0A63C'/><circle cx='147' cy='54' r='10' fill='#F0A63C'/><path d='M107 52l6 -6M141 52l6 -6' stroke='#FFE9B0' stroke-width='3'/>
            <path d='M104 104l18 4M156 104l-18 4' stroke='#5A2712' stroke-width='6' stroke-linecap='round'/><circle cx='114' cy='115' r='5.500' fill='#17120E'/><circle cx='146' cy='115' r='5.500' fill='#17120E'/><circle cx='115.500' cy='113.500' r='1.800' fill='#FFD98A'/><circle cx='147.500' cy='113.500' r='1.800' fill='#FFD98A'/><path d='M114 144q16 12 34 -2q-16 -2 -34 2z' fill='#F1E6CC'/>
            <path d='M212 230l-6 -46q-2 -14 10 -14h20q10 0 8 14l-6 46z' fill='#3B2A1C'/><path d='M222 176l-6 -58' stroke='#D9C6A0' stroke-width='5'/><path d='M216 122q-20 -14 -2 -44q4 12 12 16q10 16 -10 28z' fill='#FFC93F'/><path d='M216 119q-8 -8 0 -20q8 10 0 20z' fill='#FFF3CF'/>",
        // a hat wide enough to hide behind, a net veil, a cigarette in a holder
        'vane' => "<rect width='260' height='230' fill='#4B3560'/><path d='M150 0h110v230h-110z' fill='#332246'/><path d='M150 0q-16 60 0 120t-8 110M186 0q-14 70 2 130t-6 100M224 0q-12 60 0 120t-6 110' stroke='#241733' stroke-width='6' fill='none'/><circle cx='56' cy='60' r='34' fill='#E3B53A' opacity='.85'/>
            <path d='M58 230q0 -40 48 -54q8 -4 10 -30h30q2 26 10 30q46 14 48 54z' fill='#E3B79A'/><path d='M146 150q2 24 10 28q46 14 48 52h-40q0 -40 -30 -56z' opacity='.25'/><path d='M50 230q4 -40 44 -46q12 34 36 36t38 -36q38 6 44 46z' fill='#17131C'/><path d='M104 176q26 24 52 0' fill='none' stroke='#EDE7D6' stroke-width='6' stroke-dasharray='.1 9' stroke-linecap='round'/>
            <path d='M84 80q-10 60 14 76h66q22 -18 12 -76z' fill='#7E2318'/>" . $head('#EBC3A6', 130, 58, 72, 100) . "<path d='M94 90q4 40 -4 62q-14 -30 -4 -66zM166 90q-4 40 4 62q14 -30 4 -66z' fill='#7E2318'/>
            <path d='M106 106q9 -8 19 0q-9 6 -19 0zM136 106q9 -8 19 0q-9 6 -19 0z' fill='#F7F1E6'/><circle cx='116' cy='106' r='4.500' fill='#234D3E'/><circle cx='145' cy='106' r='4.500' fill='#234D3E'/><path d='M102 105q13 -11 25 -1M134 104q13 -10 25 1' stroke='#17120E' stroke-width='4' fill='none'/><path d='M130 110l-4 16h7' stroke='#B98264' stroke-width='2.500' fill='none'/><path d='M116 138q7 -7 14 -3q7 -4 14 3q-14 12 -28 0z' fill='#B01E24'/><circle cx='152' cy='130' r='2.200' fill='#3A1D14'/>
            <path d='M94 84l72 50M94 100l58 44M108 84l58 40M122 84l44 28M166 84l-72 50M166 100l-58 44M152 84l-58 40M138 84l-44 28' stroke='#17131C' stroke-width='1.300' opacity='.75'/>
            <path d='M22 92Q70 40 130 44T246 66Q200 96 130 86T22 92z' fill='#17131C'/><path d='M84 66q4 -44 50 -44t48 40q-48 16 -98 4z' fill='#17131C'/><path d='M84 62q50 14 98 -4l1 10q-50 18 -99 6z' fill='#B01E24'/><path d='M176 60q34 -48 58 -42q-10 34 -50 50z' fill='#E3B53A'/>
            <path d='M142 142l58 18' stroke='#17131C' stroke-width='4.500'/><path d='M200 160l14 4' stroke='#F7F1E6' stroke-width='6'/><path d='M214 164l4 1' stroke='#F0803C' stroke-width='6'/><path d='M222 160q20 -16 4 -36t14 -44' stroke='#fff' stroke-width='6' fill='none' opacity='.3' stroke-linecap='round'/>",
        // stained glass, a dog collar, and coins where his eyes should be
        'nickel' => "<rect width='260' height='230' fill='#16202E'/><path d='M40 230V104Q40 8 130 0Q220 8 220 104v126z' fill='#0C121B'/><path d='M50 230V106Q50 18 125 10v82z' fill='#2F6F73'/><path d='M210 230V106Q210 18 135 10v82z' fill='#8A3A2C'/><path d='M50 116l75 -20v134h-75z' fill='#C48A2C'/><path d='M210 116l-75 -20v134h75z' fill='#2E4F86'/><path d='M50 170l75 -16M210 170l-75 -16M88 20v210M172 20v210' stroke='#0C121B' stroke-width='5'/>
            <path d='M40 230q4 -52 54 -62h72q50 10 54 62z' fill='#121214'/><path d='M100 156h60v22h-60z' fill='#121214'/><path d='M116 160h28v15h-28z' fill='#F4EFE2'/>" . $head('#CDA383', 130, 40, 80, 122) . "<path d='M88 92q-6 -34 8 -46l8 24zM172 92q6 -34 -8 -46l-8 24z' fill='#8C8880'/>
            <path d='M94 82l32 8M166 82l-32 8' stroke='#8C8880' stroke-width='8' stroke-linecap='round'/><circle cx='112' cy='102' r='13' fill='#C7CCD0'/><circle cx='148' cy='102' r='13' fill='#C7CCD0'/><path d='M103 102a9 9 0 1018 0a9 9 0 10-18 0M139 102a9 9 0 1018 0a9 9 0 10-18 0' fill='none' stroke='#6C7378' stroke-width='2'/><path d='M112 96v12M109 98l3 -2M148 96v12M145 98l3 -2' stroke='#4B5257' stroke-width='3'/>
            <path d='M130 104l-9 24q8 6 18 0' fill='none' stroke='#8A5F43' stroke-width='3'/><path d='M106 138q24 18 48 0q-4 16 -24 16t-24 -16z' fill='#F4EFE2'/><path d='M106 138q24 18 48 0M118 144v7M130 146v8M142 144v7' stroke='#4A2018' stroke-width='2.500' fill='none'/>
            <path d='M176 230l8 -40q4 -10 16 -6l24 12q10 6 6 16l-8 18z' fill='#CDA383'/><ellipse cx='206' cy='184' rx='40' ry='10' fill='#6B4A1E'/><ellipse cx='206' cy='181' rx='33' ry='6' fill='#2E1F0C'/><circle cx='194' cy='176' r='8' fill='#E3B53A'/><circle cx='210' cy='173' r='8' fill='#F2CF6B'/><circle cx='220' cy='179' r='7' fill='#E3B53A'/>",
        // back to back: one face in the light, the same face in the dark
        'ferro' => "<rect width='130' height='230' fill='#D8C08A'/><rect x='130' width='130' height='230' fill='#1F2A3A'/><path d='M10 26h50v30h-50zM16 74h50v30h-50zM4 122h40v30h-40z' fill='#7E9A6B'/><path d='M35 34a7 7 0 100 14a7 7 0 100 -14M41 82a7 7 0 100 14a7 7 0 100 -14M24 130a7 7 0 100 14a7 7 0 100 -14' fill='#D8C08A'/><path d='M206 26h44v30h-44zM198 74h50v30h-50zM214 122h40v30h-40z' fill='#35506B'/>
            <path d='M4 230q6 -56 56 -64h70v64z' fill='#7A2A22'/><path d='M256 230q-6 -56 -56 -64h-70v64z' fill='#C9BB97'/><path d='M62 164l22 36l18 -36zM198 164l-22 36l-18 -36z' fill='#EFE8D8'/><path d='M84 196l-8 34h16zM176 196l-8 34h16z' fill='#17120E'/>"
            . $head('#E2B48C', 84, 50, 76, 118) . $head('#A97C60', 176, 50, 76, 118) . "<path d='M44 98q-6 -58 42 -58q34 0 38 34q-14 -12 -40 -12q-28 6 -40 36z' fill='#17120E'/><path d='M216 98q6 -58 -42 -58q-34 0 -38 34q14 -12 40 -12q28 6 40 36z' fill='#0B0A0C'/><path d='M58 58q14 -12 34 -10' stroke='#5B4C3E' stroke-width='4' fill='none' stroke-linecap='round'/>
            <path d='M56 96l18 -6M106 94l-16 -4M154 94l16 -4M204 96l-18 -6' stroke='#17120E' stroke-width='5' stroke-linecap='round'/><path d='M60 107h13M93 107h12M155 107h12M187 107h13' stroke='#17120E' stroke-width='6' stroke-linecap='round'/><path d='M84 104l-7 24h11M176 104l7 24h-11' fill='none' stroke='#6E452D' stroke-width='3'/>
            <path d='M64 136q20 -9 40 0q-10 -1 -20 -1t-20 1zM156 136q20 -9 40 0q-10 -1 -20 -1t-20 1z' fill='#17120E' stroke='#17120E' stroke-width='3'/><path d='M72 146q14 8 28 -2' stroke='#5A2A20' stroke-width='3.500' fill='none' stroke-linecap='round'/><path d='M160 150q14 -8 28 0' stroke='#3A1810' stroke-width='3.500' fill='none' stroke-linecap='round'/>",
        // a gale, a cap, an eyepatch, a beard like a net and a pipe
        'oakum' => "<rect width='260' height='230' fill='#33505C'/><path d='M0 150q30 -22 60 0t60 0t60 0t80 -4v84H0z' fill='#1E343E'/><path d='M0 176q34 -20 66 0t66 0t66 0t62 -2v56H0z' fill='#152730'/><path d='M206 146V44M206 52l-34 62h34M206 60l26 50h-26M168 128h74l-10 22h-54z' fill='#12202A' stroke='#12202A' stroke-width='5'/><path d='M20 10l-14 34M64 4l-16 40M104 0l-10 26M154 8l-16 38M238 6l-14 32M36 70l-12 30M250 70l-10 26' stroke='#8FB0BB' stroke-width='2.500' opacity='.55'/>
            <path d='M36 230q6 -54 60 -62h68q54 8 60 62z' fill='#1B2433'/><path d='M130 176v54' stroke='#0D1320' stroke-width='4'/><circle cx='116' cy='204' r='6' fill='#E3B53A'/><circle cx='146' cy='204' r='6' fill='#E3B53A'/>" . $head('#C98F67', 130, 48, 86, 110) . "
            <path d='M84 100q-4 88 46 98q50 -10 46 -98q-6 24 -22 26q-24 -10 -48 0q-16 -2 -22 -26z' fill='#C4BFB2'/><path d='M96 134q6 34 26 48M112 138q2 26 14 48M164 134q-6 34 -26 48M148 138q-2 26 -12 48' stroke='#8C877A' stroke-width='3' fill='none'/><path d='M104 130q26 -14 52 0q-10 8 -26 4q-16 4 -26 -4z' fill='#E0DBCE'/>
            <path d='M80 76q-2 -14 12 -18h76q14 4 12 18q-50 -14 -100 0z' fill='#0F1722'/><path d='M76 58q-6 -34 54 -36q62 2 56 36q-54 -14 -110 0z' fill='#22304A'/><path d='M76 58q54 -14 110 0l-2 12q-52 -14 -106 0z' fill='#E3B53A'/><path d='M130 32v20M122 40h16M120 48q10 10 20 0' stroke='#E3B53A' stroke-width='3.500' fill='none'/>
            <path d='M84 80l92 26' stroke='#121212' stroke-width='4'/><path d='M136 90h28q0 24 -14 24t-14 -24z' fill='#121212'/><path d='M98 90l20 2' stroke='#8C877A' stroke-width='6' stroke-linecap='round'/><path d='M102 102h13' stroke='#17120E' stroke-width='6' stroke-linecap='round'/><path d='M124 100q-10 24 6 24t10 -10' fill='#B87A55'/>
            <path d='M118 146l-44 10' stroke='#3B2412' stroke-width='7' stroke-linecap='round'/><path d='M58 138h24v22q-12 8 -24 0z' fill='#5E3A1D'/><path d='M58 138h24v5h-24z' fill='#F0803C'/><path d='M70 130q-14 -14 0 -30t-6 -32' stroke='#fff' stroke-width='7' fill='none' opacity='.28' stroke-linecap='round'/>",
        default => "<rect width='260' height='230' fill='#3B2E1A'/><path d='M70 0h120v230h-120z' fill='#D4AF37'/><path d='M84 230q0 -70 30 -80q-14 -46 16 -48t16 48q30 10 30 80z' fill='#121214'/>",
    };
}

/** The whole bill. $status stamps it: 'fallen' or 'escaped'. $pot prints the reward. The page says all of this in words too, so it is hidden from screen readers. */
function wanted_poster(string $villain, string $status = 'open', int $pot = 0): string
{
    $name = MCC_WANTED[$villain]['name'] ?? 'Unknown';
    $size = min(38, (int)floor(640 / max(10, strlen(html_entity_decode($name, ENT_QUOTES, 'ISO-8859-1')))));
    $o = "<svg class='mw-poster' viewBox='0 0 300 400' aria-hidden='true'><path d='M3 5L297 2L298 394L268 398L150 395L4 398z' fill='#E6DABB'/><path d='M150 3l148 -1v392l-30 4l-118 -3z' fill='#D9CBA7'/>
        <text x='150' y='66' text-anchor='middle' font-size='72' textLength='256' lengthAdjust='spacingAndGlyphs' fill='#1A1410'>WANTED</text>
        <svg x='20' y='80' width='260' height='230' viewBox='0 0 260 230'>" . wanted_portrait($villain) . "</svg><rect x='20' y='80' width='260' height='230' fill='none' stroke='#1A1410' stroke-width='5'/>
        <text x='150' y='" . ($pot > 0 ? 346 : 360) . "' text-anchor='middle' font-size='{$size}' fill='#1A1410'>{$name}</text>";
    if ($pot > 0) {
        $o .= "<path d='M20 357H280' stroke='#1A1410' stroke-width='2'/><text x='150' y='386' text-anchor='middle' font-size='28' fill='#8E1F1A'>Reward " . money_formatter($pot) . '</text>';
    }
    $o .= "<circle cx='150' cy='11' r='5' fill='#5B4C3E'/><path d='M3 5l28 -1l-26 24zM297 370v24l-29 4z' fill='#BFAF86'/>";
    if ($status !== 'open') {
        [$word, $ink] = $status === 'fallen' ? ['TAKEN DOWN', '#A3171B'] : ['GOT AWAY', '#27394F'];
        $o .= "<g transform='rotate(-10 150 268)'><rect x='26' y='240' width='248' height='56' fill='#E6DABB' stroke='{$ink}' stroke-width='7'/><text x='150' y='283' text-anchor='middle' font-size='44' textLength='220' lengthAdjust='spacingAndGlyphs' fill='{$ink}'>{$word}</text></g>";
    }
    return $o . '</svg>';
}
