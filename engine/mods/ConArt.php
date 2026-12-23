<?php
declare(strict_types=1);

/**
 * LMCodes: the drawings of the long con: twelve faces, the hats they come back in, five rooms to meet people in and six stages.
 *
 * A face is drawn on 96 by 96, in the manner of SoulsArt.php: flat, lit from the left, and each with a shape of its own. Under a
 * hat it is the same head with something put on top, so that a player who looks can see who it is. A room is 720 by 300 with
 * the mark at a table in it, and the player's own two cuffs at the bottom edge. For a reader of the page it is all decoration.
 */

/** 'coat', 'back' behind the head, 'head' its outline, 'skin' (MCC_SOULS_SKIN), 'brow', 'hair', 'over'; 'hat' and 'hatcoat' for when they come back. */
function con_look(string $who): array
{
    static $looks = null;
    $looks ??= [
        // pink, round, side whiskers, a gold fish in the buttonhole
        'pomfret' => ['skin' => 'fair', 'brow' => '#C9803A', 'head' => 'M27 43q0-21 21-21t21 21v8q-3 17-21 19-18-2-21-19z', 'back' => '',
            'coat' => "<path d='M0 96q2-28 33-30h30q31 2 33 30z' fill='#2B2F3E'/><path d='M36 66l12 10 12-10 4 6-10 24H42L32 72z' fill='#F1EDE2'/><path d='M41 73l7 4 7-4v9l-7-3-7 3z' fill='#8E2F3A'/><path d='M66 82q5-5 10 0l4-3v7l-4-3q-5 5-10-1z' fill='#E3B53A'/>",
            'hair' => "<path d='M27 42q-2-20 21-20t21 20q-5-10-10-11-12 4-22 0-6 2-10 11z' fill='#C9803A'/><path d='M27 42q-4 14 4 20l3-9-3-12zM69 42q4 14-4 20l-3-9 3-12z' fill='#C9803A'/>", 'over' => "<circle cx='34' cy='54' r='4.500' fill='#D9614A' opacity='.35'/><circle cx='62' cy='54' r='4.500' fill='#D9614A' opacity='.35'/>", 'age' => 1,
            'hat' => "<path d='M30 52q3 8 9 6 9-4 18 0 6 2 9-6 3 18-7 24-11 6-22 0-10-6-7-24z' fill='#3A2A20'/><path d='M43 62q5 2 10 0' stroke='#7A3229' stroke-width='2.400' fill='none'/><path d='M22 33q26-10 52 0l-3 4q-23-8-46 0z' fill='#4A4E3A'/><path d='M30 32q1-17 18-17t18 17q-18-5-36 0z' fill='#5C614A'/>", 'hatcoat' => '#5C5038'],
        // narrow, black, cameo, a pencil in the bun
        'vasser' => ['skin' => 'pale', 'brow' => '#6E6A66', 'head' => 'M33 41q0-20 15-20t15 20q0 24-15 28-15-4-15-28z', 'back' => "<ellipse cx='48' cy='17' rx='11' ry='8' fill='#8C8780'/><path d='M52 6l14 8' stroke='#E3B53A' stroke-width='2.500'/>",
            'coat' => "<path d='M12 96q2-25 26-29h20q24 4 26 29z' fill='#1B1A20'/><path d='M38 64h20l2 9H36z' fill='#2A2932'/><path d='M36 73q12 7 24 0' stroke='#D9D5CC' stroke-width='2' fill='none' stroke-dasharray='2 2'/><ellipse cx='48' cy='77' rx='4' ry='5' fill='#E9E3D0' stroke='#B98A22' stroke-width='1.500'/>",
            'hair' => "<path d='M31 42q-1-23 17-23t17 23q-3-13-17-15-14 2-17 15z' fill='#8C8780'/><path d='M48 20v7' stroke='#6E6A66' stroke-width='1.500'/>", 'over' => "<path d='M62 56v8' stroke='#D9D5CC' stroke-width='1.500'/><circle cx='62.500' cy='65' r='1.800' fill='#F1EDE2'/>", 'age' => 1,
            'hat' => "<path d='M24 36q3-19 24-19t24 19q-24-8-48 0z' fill='#6B5236'/><path d='M26 33q22-8 44 0' stroke='#4A3824' stroke-width='3' fill='none'/><circle cx='40.500' cy='46' r='7' fill='none' stroke='#2A2932' stroke-width='2'/><circle cx='55.500' cy='46' r='7' fill='none' stroke='#2A2932' stroke-width='2'/>", 'hatcoat' => '#5A4A36'],
        // heavy, white wig of his own hair, jowls, red nose
        'braddle' => ['skin' => 'fair', 'brow' => '#F1EDE2', 'head' => 'M28 40q0-19 20-19t20 19l2 14q-4 15-22 16-18-1-22-16z', 'back' => "<path d='M22 58q-4-38 26-40 30 2 26 40l-7 6H29z' fill='#D9D5CC'/>",
            'coat' => "<path d='M2 96q3-27 32-30h28q29 3 32 30z' fill='#4A2326'/><path d='M36 66l12 8 12-8 5 5-6 25H37l-6-25z' fill='#22181A'/><path d='M43 72h10l3 24H40z' fill='#F1EDE2'/><path d='M66 84q6 6 12-2' stroke='#E3B53A' stroke-width='2' fill='none'/>",
            'hair' => "<path d='M27 45q-2-25 21-25t21 25q-3-14-10-15-11 5-22 0-7 1-10 15z' fill='#F1EDE2'/><path d='M27 40q-5 5-2 12-5 5 1 11M69 40q5 5 2 12 5 5-1 11' stroke='#F1EDE2' stroke-width='6' fill='none' stroke-linecap='round'/>", 'over' => "<ellipse cx='50' cy='52.500' rx='4' ry='3' fill='#C9523F' opacity='.55'/><path d='M34 58q-1 6 4 8M62 58q1 6-4 8' stroke='#BE8762' stroke-width='1.800' fill='none'/>", 'age' => 1,
            'hat' => "<path d='M21 42q-2-28 27-28t27 28l-5 4q0-18-9-20-13 4-26 0-9 2-9 20z' fill='#17120E'/><path d='M22 42v20M74 42v20' stroke='#D9D5CC' stroke-width='0'/><circle cx='40.500' cy='45.500' r='6.500' fill='#22262E'/><circle cx='55.500' cy='45.500' r='6.500' fill='#22262E'/><path d='M47 45h2M34 44l-6-2M62 44l6-2' stroke='#22262E' stroke-width='2'/><path d='M38 57q10-5 20 0-4 4-10 2-6 2-10-2z' fill='#17120E'/>", 'hatcoat' => '#D9D5CC'],
        // auburn waves, beauty spot, feathers, a great deal of chin
        'odile' => ['skin' => 'pale', 'brow' => '#5A2A1C', 'head' => 'M31 41q0-20 17-20t17 20v9q-2 17-17 20-15-3-17-20z', 'back' => "<path d='M22 60q-6-44 26-44t26 44q-5 9-12 8H34q-7 1-12-8z' fill='#8E3A22'/>",
            'coat' => "<path d='M4 96q4-24 32-29 12 9 24 0 28 5 32 29z' fill='#6B4A86'/><path d='M8 90q6-16 26-22 14 12 28 0 20 6 26 22-10-10-22-10-18 6-36 0-12 0-22 10z' fill='#C9B0DA'/><path d='M37 68q11 9 22 0' stroke='#F1EDE2' stroke-width='3.500' stroke-dasharray='.1 4.500' stroke-linecap='round' fill='none'/>",
            'hair' => "<path d='M29 48q-4-28 19-28 24 0 19 28-1-11-7-14-3 5-10 1-6 5-12-1-8 4-9 14z' fill='#A8482A'/><path d='M34 27q6-4 12-2M52 26q7 0 9 5' stroke='#D06A42' stroke-width='2' fill='none'/><path d='M58 20q8-14 14-10-2 10-12 13z' fill='#C9B0DA'/>", 'over' => "<circle cx='59' cy='56' r='1.400' fill='#17120E'/><path d='M43 59q5-3 10 0-5 5-10 0z' fill='#B23A3A'/><circle cx='31' cy='57' r='2.500' fill='#E3B53A'/><circle cx='65' cy='57' r='2.500' fill='#E3B53A'/>", 'mouth' => '',
            'hat' => "<path d='M22 32q4-20 26-20t26 20l4 44q-10 8-14 4V40H32v40q-6 3-14-4z' fill='#15141A' opacity='.92'/><path d='M32 40h32v15H32z' fill='#15141A' opacity='.38'/><path d='M36 14l4-10 5 6 5-9 5 9 6-5 1 11q-13-5-26-2z' fill='#22262E'/>", 'hatcoat' => '#15141A'],
        // wide as a door, small eyes, bald, watch chain
        'hobday' => ['skin' => 'tan', 'brow' => '#4A3424', 'head' => 'M25 42q1-21 23-21t23 21v10q-3 18-23 19-20-1-23-19z', 'back' => '',
            'coat' => "<path d='M-4 96q2-29 36-31h32q34 2 36 31z' fill='#8A7A5C'/><path d='M34 66l14 12 14-12 6 6-8 24H36l-8-24z' fill='#E4DDC8'/><path d='M44 74h8l3 22H41z' fill='#3E5B4A'/><path d='M30 90q18 9 36 0' stroke='#E3B53A' stroke-width='2.500' fill='none'/>",
            'hair' => "<path d='M25 46q-3-9 1-16l5 6-1 10zM71 46q3-9-1-16l-5 6 1 10z' fill='#4A3424'/><path d='M36 25q12-5 24 0' stroke='#D9A07A' stroke-width='3' fill='none' opacity='.5'/>", 'over' => "<path d='M34 58q-3 6 3 10M62 58q3 6-3 10M41 66q7 4 14 0' stroke='#8E5B38' stroke-width='1.800' fill='none'/>",
            'hat' => "<path d='M27 40q-2-26 21-26t21 26l4 14-7-3q0-16-6-21-12-5-24 0-6 5-6 21l-7 3z' fill='#9A8A6A'/><path d='M36 57q12-7 24 0l5 5q-9 1-17-3-8 4-17 3z' fill='#9A8A6A'/>", 'hatcoat' => '#3E4650'],
        // moustache like a shelf, eye-glass, medals
        'blandish' => ['skin' => 'olive', 'brow' => '#2A2320', 'head' => 'M32 40q0-19 16-19t16 19q1 27-16 30-17-3-16-30z', 'back' => '',
            'coat' => "<path d='M8 96q2-27 28-30h24q26 3 28 30z' fill='#6E2A2A'/><path d='M40 65h16v9H40z' fill='#4A1A1C'/><path d='M46 74h4v22h-4z' fill='#E3B53A'/><path d='M14 78h16M66 78h18' stroke='#E3B53A' stroke-width='4'/><g fill='#C9CDD2'><circle cx='60' cy='88' r='3'/><circle cx='68' cy='88' r='3'/><circle cx='76' cy='88' r='3'/><circle cx='64' cy='94' r='3'/><circle cx='72' cy='94' r='3'/></g><path d='M58 82h4v4h-4zM66 82h4v4h-4zM74 82h4v4h-4z' fill='#5AA9D6'/>",
            'hair' => "<path d='M30 42q-1-23 18-23t18 23q-2-11-7-13H37q-5 2-7 13z' fill='#2A2320'/><path d='M48 20v8' stroke='#6E5A4A' stroke-width='1.500'/>", 'over' => "<path d='M28 57q8-7 20-2 12-5 20 2 3 4 2 7-10 0-22-5-12 5-22 5-1-3 2-7z' fill='#2A2320'/><circle cx='56' cy='45.500' r='6' fill='#FFF2' stroke='#E3B53A' stroke-width='1.800'/><path d='M62 47q6 10 2 24' stroke='#E3B53A' stroke-width='1.200' fill='none'/>", 'mouth' => '',
            'hat' => "<path d='M18 34q30-10 60 0-5 7-30 7t-30-7z' fill='#17120E'/><path d='M31 33q-1-15 17-15t17 15q-17-5-34 0z' fill='#22201E'/><path d='M34 68h28v7H34z' fill='#F1EDE2'/>", 'hatcoat' => '#1B1A20'],
        // long, fair, long-necked, looks down it
        'peverell' => ['skin' => 'pale', 'brow' => '#A08A5A', 'head' => 'M34 38q0-18 14-18t14 18q0 27-14 32-14-5-14-32z', 'back' => "<path d='M26 54q-3-36 22-36t22 36l-7 8H33z' fill='#CDB98A'/>",
            'coat' => "<path d='M14 96q3-22 25-27h18q22 5 25 27z' fill='#4E6A5C'/><path d='M39 68q9 7 18 0l5 6q-14 10-28 0z' fill='#3A5246'/><path d='M22 86l6-3M70 83l6 3M30 92l6-2M62 90l6 2' stroke='#8FB09E' stroke-width='2'/>",
            'hair' => "<path d='M30 47q-2-29 18-29t18 29q-2-10-8-16-10 8-22 4-5 4-6 12z' fill='#D8C9A0'/>", 'over' => "<path d='M45 60q3 2 6 0' stroke='#9A4A3E' stroke-width='2' fill='none'/><circle cx='32' cy='58' r='1.800' fill='#5AA9D6'/><circle cx='64' cy='58' r='1.800' fill='#5AA9D6'/>", 'nose' => 'M48 40l5 13q-3 3-6 1',
            'hat' => "<path d='M25 40q-1-26 23-26t23 26q4 18 5 30l-10-4q1-22-6-30-12-6-24 0-7 8-6 30l-10 4q1-12 5-30z' fill='#F1EDE2'/><path d='M44 18h8M48 14v8' stroke='#B23A2E' stroke-width='3.500'/>", 'hatcoat' => '#5AA9D6'],
        // hollow, tall, black silk hat
        'gant' => ['skin' => 'olive', 'brow' => '#17120E', 'head' => 'M33 38q0-17 15-17t15 17q3 24-15 33-18-9-15-33z', 'back' => '',
            'coat' => "<path d='M16 96q2-26 23-29h18q21 3 23 29z' fill='#141318'/><path d='M38 67l10 7 10-7 4 6-9 23H43l-9-23z' fill='#D9D5CC'/><path d='M46 74h4l2 22h-8z' fill='#141318'/><path d='M68 80q4-4 6 0t6 0' stroke='#D9D5CC' stroke-width='2' fill='none'/>",
            'hair' => "<path d='M31 42v-10h5v12zM65 42v-10h-5v12z' fill='#17120E'/><path d='M22 32q26-6 52 0v4q-26-6-52 0z' fill='#0E0D12'/><path d='M31 31V6q17-4 34 0v25q-17-3-34 0z' fill='#141318'/><path d='M31 26q17-3 34 0v5q-17-3-34 0z' fill='#3A3944'/>", 'over' => "<path d='M36 52l4 8M60 52l-4 8' stroke='#A2744A' stroke-width='2.500' fill='none'/>", 'age' => 1,
            'hat' => "<path d='M20 38h56L48-2z' fill='#D9722E'/><path d='M20 38h56l-3 5H23z' fill='#E3B53A'/><path d='M36 12l24 5M29 24l38 6' stroke='#E9E3D0' stroke-width='3'/><circle cx='48' cy='1' r='5' fill='#5AA9D6'/>", 'hatcoat' => '#D9614A'],
        // pointed beard, duelling scar, order round the neck
        'felsing' => ['skin' => 'pale', 'brow' => '#8E8A80', 'head' => 'M32 40q0-20 16-20t16 20q0 22-16 30-16-8-16-30z', 'back' => '',
            'coat' => "<path d='M4 96q3-26 32-30h24q29 4 32 30z' fill='#3E4A66'/><path d='M36 66l12 12 12-12 5 5-17 25-17-25z' fill='#F1EDE2'/><path d='M4 96q3-22 26-29l6 29zM92 96q-3-22-26-29l-6 29z' fill='#6B5236'/><path d='M40 72q8 7 16 0' stroke='#8E2F3A' stroke-width='3' fill='none'/><path d='M48 76l2 5 5 .5-4 3 1.500 5-4.500-3-4.500 3 1.500-5-4-3 5-.5z' fill='#E3B53A'/>",
            'hair' => "<path d='M30 42q-2-23 18-23t18 23l-4-11q-14-5-28 0z' fill='#B9B4A8'/><path d='M36 22q-5 3-6 11' stroke='#D9D5CC' stroke-width='2' fill='none'/>", 'over' => "<path d='M40 58q-8-5-13-1 6 4 13 3h16q7 1 13-3-5-4-13 1-8-3-16 0z' fill='#B9B4A8'/><path d='M42 65q6-3 12 0l-6 14z' fill='#B9B4A8'/><path d='M37 48l3 8' stroke='#9A4A3E' stroke-width='1.800'/>", 'mouth' => '',
            'hat' => "<path d='M28 36q2-20 20-20t20 20q-20-6-40 0z' fill='#3A2A20'/><path d='M27 36q21-7 42 0l1 4q-22-6-44 0z' fill='#22181A'/><path d='M32 51q-3 24 16 27 19-3 16-27-4 8-9 7-7-3-14 0-5 1-9-7z' fill='#3A2A20'/><circle cx='40.500' cy='46' r='6.500' fill='#FFF2' stroke='#17120E' stroke-width='2'/><circle cx='55.500' cy='46' r='6.500' fill='#FFF2' stroke='#17120E' stroke-width='2'/>", 'hatcoat' => '#5A4A36'],
        // enormous hair, sensible jaw, pince-nez
        'mortlake' => ['skin' => 'fair', 'brow' => '#2A1A12', 'head' => 'M30 42q0-19 18-19t18 19v9q-3 17-18 19-15-2-18-19z', 'back' => "<path d='M16 50q-8-14 4-24 2-18 28-18t28 18q12 10 4 24l-8 12H24z' fill='#3E2418'/>",
            'coat' => "<path d='M8 96q2-26 28-29h24q26 3 28 29z' fill='#A04A3A'/><path d='M38 64h20v12H38z' fill='#F1EDE2'/><path d='M38 68h20M38 72h20' stroke='#C9C4B6'/><path d='M42 76l6 6 6-6v18l-6-4-6 4z' fill='#22262E'/>",
            'hair' => "<path d='M27 46q-4-26 21-26t21 26q-4-12-11-15-10 6-20 0-8 3-11 15z' fill='#5A3422'/><path d='M22 28q8-14 26-14M74 28q-5-9-14-12M20 42q-3-7 1-12M76 42q3-7-1-12' stroke='#7A4A30' stroke-width='2.500' fill='none'/>", 'over' => "<circle cx='41' cy='47' r='5.500' fill='#FFF2' stroke='#C9CDD2' stroke-width='1.600'/><circle cx='55' cy='47' r='5.500' fill='#FFF2' stroke='#C9CDD2' stroke-width='1.600'/><path d='M46.500 46q1.500-1.500 3 0' stroke='#C9CDD2' stroke-width='1.600' fill='none'/>",
            'hat' => "<path d='M18 58q-2-34 10-40h40q12 6 10 40l-8 4q0-20-6-30H32q-6 10-6 30z' fill='#D8B04A'/><path d='M22 30q2-18 26-18t26 18l2 4q-28-7-56 0z' fill='#F1EDE2'/><path d='M23 33q25-7 50 0l3 5q-28-9-56 0z' fill='#17203A'/><circle cx='48' cy='24' r='4' fill='#E3B53A'/>", 'hatcoat' => '#17203A'],
        // cravat, sleek, a glass in one eye, a sale look
        'quince' => ['skin' => 'brown', 'brow' => '#17120E', 'head' => 'M32 40q0-19 16-19t16 19q0 24-16 29-16-5-16-29z', 'back' => '',
            'coat' => "<path d='M10 96q2-26 27-29h22q25 3 27 29z' fill='#5E2A4A'/><path d='M36 66l12 9 12-9 5 6-10 24H41L31 72z' fill='#E9E3D0'/><path d='M40 70q8 6 16 0l3 10q-11 8-22 0z' fill='#3E8A7A'/><circle cx='48' cy='78' r='2.500' fill='#E3B53A'/><path d='M68 78l8-3 2 8-8 3z' fill='#F1EDE2'/>",
            'hair' => "<path d='M30 44q-3-25 18-25t18 25q-1-11-6-14-7-3-22 1-7 3-8 13z' fill='#17120E'/><path d='M38 24q10-4 20 1' stroke='#4A4038' stroke-width='2' fill='none'/>", 'over' => "<path d='M51 41h10v9H51z' fill='#22262E'/><circle cx='56' cy='45.500' r='5' fill='#9DB4BC' stroke='#22262E' stroke-width='2.500'/><circle cx='56' cy='45.500' r='2.400' fill='#17120E'/><path d='M42 57q6-2 12 0' stroke='#17120E' stroke-width='2' fill='none'/>",
            'hat' => "<path d='M18 78q-2-66 30-68 32 2 30 68l-14 4q8-30 0-46-8-10-16-10t-16 10q-8 16 0 46z' fill='#6B5236'/><path d='M34 30q14-9 28 0' stroke='#4A3824' stroke-width='3' fill='none'/>", 'hatcoat' => '#6B5236'],
        // turban, big beads, cigarette in a holder, green lids
        'fanshawe' => ['skin' => 'fair', 'brow' => '#17120E', 'head' => 'M32 41q0-19 16-19t16 19q0 24-16 29-16-5-16-29z', 'back' => "<path d='M26 62q-3-30 6-36h32q9 6 6 36l-6 4H32z' fill='#17120E'/>",
            'coat' => "<path d='M6 96q3-26 31-29 11 10 22 0 28 3 31 29z' fill='#1F6E64'/><path d='M12 96q4-16 20-24l6 24zM84 96q-4-16-20-24l-6 24z' fill='#D9722E'/><path d='M36 70q12 22 24 0' stroke='#E3B53A' stroke-width='6' stroke-dasharray='.1 7.500' stroke-linecap='round' fill='none'/>",
            'hair' => "<path d='M28 40q-4-26 20-28 24 2 20 28-8-9-20-9t-20 9z' fill='#B23A5A'/><path d='M30 34q14-14 34-16M34 38q12-12 32-10M42 13q14 6 24 20' stroke='#8A2A44' stroke-width='2.500' fill='none'/><path d='M45 14q3-14 9-12 1 8-4 15z' fill='#5AA9D6'/><circle cx='48' cy='20' r='4' fill='#E3B53A'/>", 'over' => "<path d='M36 43.500q4-4 9 0M51 43.500q4-4 9 0' stroke='#3E8A6A' stroke-width='2.500' fill='none'/><path d='M43 59q5-3 10 0-5 4-10 0z' fill='#A8323A'/><path d='M52 60l16 6' stroke='#17120E' stroke-width='2'/><path d='M68 66l5 2' stroke='#F1EDE2' stroke-width='2'/><path d='M74 66q4-6 0-11t2-10' stroke='#fff' stroke-width='1.500' fill='none' opacity='.4'/>", 'mouth' => '',
            'hat' => "<path d='M24 38q0-24 24-24t24 24q-24-8-48 0z' fill='#7C7568'/><path d='M22 38q26-10 52 0l-2 4q-24-8-48 0z' fill='#5A5448'/><path d='M34 66h28v8H34z' fill='#9A9284'/><path d='M42 59.500q6 1 12 0' stroke='#7A3229' stroke-width='2.400' fill='none'/>", 'hatcoat' => '#7C7568'],
    ];
    return $looks[$who] ?? reset($looks);
}

/** Head and shoulders, without anything behind them. $mood: good, plain, worried or sore. */
function con_bust(string $who, bool $hat = false, string $mood = 'plain'): string
{
    $l = con_look($who);
    [$skin, $shade] = MCC_SOULS_SKIN[$l['skin']];
    $n = $GLOBALS['mcc_con_drawn'] = ($GLOBALS['mcc_con_drawn'] ?? 0) + 1;
    $ink = '#17120E';
    $brow = ['good' => 'M36 39.500q4-3.500 9-1M51 38.500q5-2.500 9 1', 'worried' => 'M36 40.500l8-3.500M52 37l8 3.500', 'sore' => 'M36 37.500l9 3.500M51 41l9-3.500'][$mood] ?? 'M36 39.500q5-2 9 0M51 39.500q4-2 9 0';
    $mouth = ['good' => 'M41 58.500q7 6 14 0', 'worried' => 'M43 60q3-1.500 5 0t5 0', 'sore' => 'M42 61.500q6-3.500 12 0'][$mood] ?? 'M42.500 59.500q5 1.500 11 0';
    $look = $mood === 'worried' ? 1.6 : 0;                                    // they have looked away
    $eyes = "<path d='M36.500 45.500q4-3.500 8 0-4 2.800-8 0zM51.500 45.500q4-3.500 8 0-4 2.800-8 0z' fill='#F6F1E6'/><g fill='{$ink}'><circle cx='" . (41 + $look) . "' cy='45.300' r='1.900'/><circle cx='" . (56 + $look) . "' cy='45.300' r='1.900'/></g><path d='M36 45.500q4.500-4.500 9 0M51 45.500q4.500-4.500 9 0' stroke='{$ink}' stroke-width='1.600' fill='none' stroke-linecap='round'/>";
    $coat = $hat ? "<path d='M4 96q3-27 32-30h24q29 3 32 30z' fill='{$l['hatcoat']}'/><path d='M38 66l10 12 10-12 5 5-15 20-15-20z' fill='#0003'/>" : $l['coat'];
    return ($hat ? '' : $l['back']) . "<path d='M40 56h16v14l-8 9-8-9z' fill='{$shade}'/>{$coat}<clipPath id='cf{$n}'><path d='{$l['head']}'/></clipPath><path d='{$l['head']}' fill='{$skin}'/><g clip-path='url(#cf{$n})'><path d='M96 16v60H40q14-4 13-18l1-14q0-14 6-24z' fill='{$shade}' opacity='.5'/><path d='M30 41q18-8 36 0V20H30z' fill='{$shade}' opacity='.35'/></g>"
        . (isset($l['age']) ? "<path d='M36.500 50.500q3 2 6 .5M53.500 51q3 1.500 6-.5M39 55l-1.500 4M57 55l1.500 4' stroke='{$shade}' stroke-width='1.300' fill='none' stroke-linecap='round'/>" : '')
        . $eyes . "<path d='{$brow}' stroke='{$l['brow']}' stroke-width='2.600' fill='none' stroke-linecap='round'/><path d='" . ($l['nose'] ?? 'M49 45q3 6 2.500 8.500-1.500 1.500-4 .5') . "' stroke='{$shade}' stroke-width='2' fill='none' stroke-linecap='round' stroke-linejoin='round'/>"
        . ($hat || !array_key_exists('mouth', $l) ? "<path d='{$mouth}' stroke='#7A3229' stroke-width='2.400' fill='none' stroke-linecap='round'/>" : '') . ($hat ? $l['hat'] : $l['hair'] . $l['over']);
}

/** A portrait. */
function con_face(string $who, int $size = 96, bool $hat = false, string $mood = 'plain', bool $gone = false): string
{
    $bg = ['pomfret' => '#4E6A5C', 'vasser' => '#7A6A72', 'braddle' => '#3E5B4A', 'odile' => '#3A2A4A', 'hobday' => '#4A3A2E', 'blandish' => '#5C614A', 'peverell' => '#7E5A4A', 'gant' => '#6E7476', 'felsing' => '#7A8E9A', 'mortlake' => '#8A7A5C', 'quince' => '#A08A5A', 'fanshawe' => '#C9A24A'][$who] ?? '#4A4A50';
    $in = $gone ? "<path d='M22 96V64q0-30 26-30t26 30v32z' fill='" . art_mix($bg, '#000000', 45) . "'/><path d='M22 66h52M30 66v30M48 66v30M66 66v30' stroke='" . art_mix($bg, '#000000', 65) . "' stroke-width='4'/>" : con_bust($who, $hat, $mood);
    return "<svg class='con-face' viewBox='0 0 96 96' width='{$size}' height='{$size}' aria-hidden='true' focusable='false'><path d='M0 0h96v96H0z' fill='{$bg}'/><path d='M0 0h96v96z' fill='" . art_mix($bg, '#000000', 30) . "'/>{$in}</svg>";
}

/** The rooms, each a backcloth of 720 by 300 with a table's worth of space in the middle. */
function con_backcloth(string $room): string
{
    $lamp = fn (int $x, int $y): string => "<path d='M{$x} 0v{$y}' stroke='#15120E' stroke-width='3'/><path d='M" . ($x - 24) . ' ' . ($y + 18) . 'q24-30 48 0z' . "' fill='#E3B53A'/><path d='M" . ($x - 24) . ' ' . ($y + 18) . 'h48l64 250H' . ($x - 88) . "z' fill='#F2CF6B' opacity='.07'/>";
    $n = fn (int $count, callable $f): string => implode('', array_map($f, range(0, $count - 1)));
    return match ($room) {
        // glass roof, palms in tubs
        'palm' => "<path d='M0 0h720v300H0z' fill='#24463C'/><path d='M0 0h720v96Q360 10 0 96z' fill='#3E6E62'/><path d='M0 96Q360 10 720 96" . $n(9, fn ($i) => 'M' . (40 + $i * 80) . ' 0V' . (80 - (int)(40 * sin(($i + 0.5) / 9 * M_PI)))) . "' stroke='#1A332C' stroke-width='5' fill='none'/>"
            . $n(4, fn ($i) => "<path d='M" . (60 + $i * 200) . " 110v150' stroke='#D8CBA8' stroke-width='16'/><path d='M" . (46 + $i * 200) . " 112h28M" . (46 + $i * 200) . " 256h28' stroke='#B8A982' stroke-width='9'/>")
            . $n(2, fn ($i) => "<g transform='translate(" . (150 + $i * 420) . " 262)'><path d='M0-20Q-6-90 2-130' stroke='#5A4028' stroke-width='9' fill='none'/><path d='M2-128q-60-20-84 28 44-24 84-20zM2-128q58-34 92 10-50-12-90-2zM2-128q-28-58-76-48 38 12 68 52zM2-128q26-60 78-44-46 10-70 50zM2-128q-46 14-46 66 14-40 48-58zM2-128q46 18 42 70-10-42-46-62z' fill='#5E9A5A'/><path d='M-28-26h56l-8 40h-40z' fill='#B8683A'/></g>"),
        // a ladies' club: panels, a window seat, curtains
        'club' => "<path d='M0 0h720v300H0z' fill='#5A3E4E'/><path d='M0 190h720v110H0z' fill='#452E3C'/>" . $n(6, fn ($i) => "<path d='M" . (14 + $i * 120) . " 204h92v70h-92z' fill='none' stroke='#6E4E60' stroke-width='3'/>")
            . "<path d='M60 24h170v166H60z' fill='#8FA8A6'/><path d='M60 120q40-24 80-6t90-14v90H60z' fill='#5E7A6E'/><path d='M145 24v166M60 100h170' stroke='#E9E3D0' stroke-width='7'/><path d='M60 24h170v166H60z' fill='none' stroke='#E9E3D0' stroke-width='9'/><path d='M36 10h70q4 100-34 184H36zM254 10h-70q-4 100 34 184h36z' fill='#A8485A'/><path d='M50 10q4 90-6 184M72 10q4 90-12 150M240 10q-4 90 6 184M218 10q-4 90 12 150' stroke='#7E3040' stroke-width='4' fill='none'/>"
            . "<path d='M520 40h120v92H520z' fill='#C9A24A'/><path d='M530 50h100v72H530z' fill='#7A8E9A'/><path d='M530 100q30-26 50-8t50-14v44H530z' fill='#4E6A5C'/><circle cx='606' cy='68' r='8' fill='#F1EDE2'/>",
        // the smoking room: books, green leather, a stuffed pike
        'smoke' => "<path d='M0 0h720v300H0z' fill='#2E1F18'/>" . $n(3, fn ($r) => "<path d='M0 " . (62 + $r * 66) . "h250M470 " . (62 + $r * 66) . "h250' stroke='#5A3C28' stroke-width='9'/>") . $n(66, function ($i) {
                $r = art_random($i * 31 + 7);
                $x = $i % 22;
                $h = $r(34, 48);
                return "<path d='M" . ($x < 11 ? 6 + $x * 22 : 474 + ($x - 11) * 22) . ' ' . (58 + intdiv($i, 22) * 66 - $h) . 'h' . $r(12, 19) . "v{$h}h-14z' fill='" . ['#7A2E34', '#3E5B4A', '#8A6B2A', '#2C3A56', '#5E4030'][$r(0, 4)] . "'/>";
            }) . "<path d='M268 26h184v76H268z' fill='#17120E'/><path d='M276 34h168v60H276z' fill='#8FB09E'/><path d='M288 66q30-22 96-12l34-14-8 26 8 22-34-12q-66 8-96-10z' fill='#5E6E4A'/><circle cx='306' cy='62' r='3' fill='#17120E'/><path d='M290 70l14 2M330 54l6-9 12 8M330 82l8 7 10-7' stroke='#3E4A32' stroke-width='3' fill='none'/><path d='M214 300v-96q0-32 34-32h224q34 0 34 32v96z' fill='#2C4A3A'/>" . $n(5, fn ($i) => "<circle cx='" . (264 + $i * 48) . "' cy='206' r='4' fill='#1A2E24'/>"),
        // commercial rooms: tiles, clock, hatstand, blinds
        'dining' => "<path d='M0 0h720v300H0z' fill='#8A7448'/><path d='M0 150h720v150H0z' fill='#3E3A34'/>" . $n(12, fn ($i) => "<path d='M" . ($i * 60) . " 150v150' stroke='#2E2B26' stroke-width='3'/>") . "<path d='M0 150h720M0 206h720' stroke='#2E2B26' stroke-width='3'/><path d='M0 144h720v9H0z' fill='#C9B684'/>"
            . "<circle cx='360' cy='54' r='38' fill='#17120E'/><circle cx='360' cy='54' r='32' fill='#F1EDE2'/><path d='M360 54V32M360 54l16 10' stroke='#17120E' stroke-width='4'/><path d='M42 22h150v104H42zM528 22h150v104H528z' fill='#D9D2B4'/>" . $n(7, fn ($i) => "<path d='M42 " . (34 + $i * 14) . 'h150M528 ' . (34 + $i * 14) . "h150' stroke='#A89A70' stroke-width='4'/>")
            . "<path d='M250 300V100M236 110q14 14 28 0M232 130q18 14 36 0' stroke='#3A2417' stroke-width='6' fill='none'/><path d='M262 96q14-16 30 0l6 4h-42z' fill='#22262E'/>",
        // the terrace: lake, hills, balustrade
        'terrace' => "<path d='M0 0h720v300H0z' fill='#D9A877'/><path d='M0 0h720v70H0z' fill='#B98A76'/><circle cx='560' cy='74' r='26' fill='#F6EBCB'/><path d='M0 130Q90 50 190 104T400 70T590 112T720 76v90H0z' fill='#7A6A72'/><path d='M0 150q120-50 260-10t460-14v50H0z' fill='#5A5464'/><path d='M0 158h720v82H0z' fill='#7A8E9A'/><path d='M500 172h120M520 184h80M536 196h50M80 180h70M210 200h60M330 176h40' stroke='#F6EBCB' stroke-width='3' opacity='.7'/>"
            . "<g transform='translate(170 186)'><path d='M0 10q30 14 56 0 0-12-14-10-24 4-34 0-2-26 10-24 6-4-2-7-18-2-16 41z' fill='#F1EDE2'/><path d='M18-23l9 3-9 2z' fill='#D9722E'/></g><path d='M0 226h720v14H0z' fill='#E9E0C8'/>" . $n(24, fn ($i) => "<path d='M" . (6 + $i * 30) . " 240h16q-10 14 0 28 4 14 0 32h-16q-4-18 0-32 10-14 0-28z' fill='#D8CBA8'/>"),
        // the false betting room: blackboard, telephones, smoke
        'wire' => "<path d='M0 0h720v300H0z' fill='#33302A'/><path d='M0 210h720v90H0z' fill='#211E1A'/><path d='M196 22h328v124H196z' fill='#6B4A2A'/><path d='M204 30h312v108H204z' fill='#1F2E28'/><g stroke='#D9D5CC' stroke-width='3' opacity='.8' fill='none'>" . $n(5, fn ($i) => "<path d='M220 " . (48 + $i * 19) . 'q12-6 24 0t30 0 28 0M320 ' . (48 + $i * 19) . 'q10-6 22 0t18 0M400 ' . (48 + $i * 19) . 'h14M430 ' . (48 + $i * 19) . "l8-6 6 8M470 " . (48 + $i * 19) . "h26'/>") . '</g>'
            . $n(4, fn ($i) => "<g transform='translate(" . [40, 112, 566, 638][$i] . " 158)'><path d='M4-18q22-18 44 0v10H36v-7q-10-5-20 0v7H4z' fill='#121013'/><path d='M12-6h28l8 34H4z' fill='#1C1A1E'/><circle cx='26' cy='12' r='9' fill='#D9D5CC'/><circle cx='26' cy='12' r='4' fill='#1C1A1E'/><path d='M26 28q-6 20 4 26t-2 12' stroke='#121013' stroke-width='3' fill='none'/></g>")
            . "<path d='M0 190h170v12H0zM550 190h170v12H550z' fill='#6B4A2A'/>" . $lamp(96, 34) . $lamp(620, 34),
        // a borrowed drawing-room: the portrait with the ears, a fire
        'drawing' => "<path d='M0 0h720v300H0z' fill='#3E5B5E'/>" . $n(18, fn ($i) => "<path d='M" . (20 + $i * 40) . " 0v300' stroke='#37514F' stroke-width='9'/>") . "<path d='M284 8h152v132H284z' fill='#C9A24A'/><path d='M294 18h132v112H294z' fill='#4A2A24'/><path d='M318 130q2-34 42-38 40 4 42 38z' fill='#22262E'/><path d='M342 62q0-24 18-24t18 24q0 24-18 28-18-4-18-28z' fill='#E8B78F'/><path d='M342 58q-16-12-17 2 2 14 17 12zM378 58q16-12 17 2-2 14-17 12z' fill='#D9A07A'/><path d='M341 54q0-20 19-20t19 20q-8-9-19-9t-19 9z' fill='#D9D5CC'/><path d='M352 60h4M365 60h4M354 78q6 3 12 0' stroke='#17120E' stroke-width='2.500'/>"
            . "<path d='M250 300V158h220v142z' fill='#E4DDC8'/><path d='M236 146h248v14H236z' fill='#F1EDE2'/><path d='M284 300v-104h152v104z' fill='#17120E'/><path d='M310 300q-12-40 16-64 0 22 14 26 2-34 24-52-4 30 20 46 10-8 8-24 28 32 12 68z' fill='#D9722E'/><path d='M340 300q-6-22 18-42 24 18 16 42z' fill='#F2CF6B'/><path d='M36 30h110v200H36zM574 30h110v200H574z' fill='#14141F'/><path d='M91 30v200M36 120h110M629 30v200M574 120h110' stroke='#E4DDC8' stroke-width='6'/><path d='M36 30h110v200H36zM574 30h110v200H574z' fill='none' stroke='#E4DDC8' stroke-width='8'/><circle cx='648' cy='70' r='12' fill='#F1EDE2'/>",
        // an attic: easel, cows, skylight
        'gallery' => "<path d='M0 0h720v300H0z' fill='#5E4A34'/><path d='M0 0h720L560 60H160z' fill='#46362A'/><path d='M0 0l160 60v170L0 300zM720 0L560 60v170l160 70z' fill='#4E3D2C'/><path d='M300 0h130l-20 50h-90z' fill='#8FA8B6'/><path d='M365 0v50M310 24h110' stroke='#2E241A' stroke-width='5'/><path d='M300 0h130l74 300H226z' fill='#D9E0DC' opacity='.08'/>"
            . "<path d='M560 300l40-210 40 210M600 90V60M572 214h60' stroke='#8A6B45' stroke-width='9' fill='none'/><path d='M524 100h156v104H524z' fill='#C9A24A'/><path d='M534 110h136v84H534z' fill='#7E9A5E'/><path d='M534 110h136v34q-60-16-136 4z' fill='#9DB4BC'/>" . $n(3, fn ($i) => "<path d='M" . (546 + $i * 40) . ' ' . (160 + ($i % 2) * 10) . "h24l6-6v9l-6 3v14h-4v-10h-14v10h-4v-12z' fill='" . ['#4A2A1C', '#E4DDC8', '#4A2A1C'][$i] . "'/>") . "<path d='M648 110h22v24h-22z' fill='#2C1A3A'/><path d='M652 132q4-14 14-16' stroke='#E8B78F' stroke-width='4' fill='none'/>"
            . "<path d='M50 300V150h90v150M64 164h62v58H64z' fill='#3A2C20' stroke='#8A6B45' stroke-width='6'/><path d='M166 300V196h76v104' fill='#46362A' stroke='#C9A24A' stroke-width='6'/>",
        // the shed: the engine
        'workshop' => "<path d='M0 0h720v300H0z' fill='#3A4046'/>" . $n(16, fn ($i) => "<path d='M" . ($i * 46) . " 0v300' stroke='#30353B' stroke-width='4'/>") . "<path d='M30 26h120v94H30z' fill='#A9B2B6'/><path d='M90 26v94M30 73h120' stroke='#22262A' stroke-width='6'/><path d='M0 120q60-24 130 0t150-8 110 10 160-10 170 8v46q-90 24-170 4t-160 8-140-4T0 176z' fill='#C9D0D2' opacity='.16'/>"
            . "<path d='M470 86h190v152H470z' fill='#8E5A2A'/><path d='M470 86h190v18H470zM470 220h190v18H470z' fill='#6B401C'/><path d='M520 86l-18-46h90l-18 46z' fill='#C98A3A'/><path d='M494 40h106v-9H494z' fill='#E3B53A'/><circle cx='520' cy='160' r='42' fill='none' stroke='#22262A' stroke-width='10'/><path d='M520 118v84M478 160h84M490 130l60 60M550 130l-60 60' stroke='#22262A' stroke-width='5'/><circle cx='520' cy='160' r='9' fill='#E3B53A'/><circle cx='618' cy='136' r='20' fill='#F1EDE2' stroke='#22262A' stroke-width='5'/><path d='M618 136l10-10' stroke='#B23A2E' stroke-width='4'/>"
            . $n(6, fn ($i) => "<path d='M" . (586 + $i * 13) . " 178v12M" . (581 + $i * 13) . " 178h10' stroke='" . ($i === 3 ? '#5AA9D6' : '#E3B53A') . "' stroke-width='4'/>") . "<path d='M488 238v62M642 238v62' stroke='#22262A' stroke-width='12'/><path d='M180 60v60M210 50v80M240 60v50' stroke='#8C8880' stroke-width='6'/><path d='M168 50h90' stroke='#22262A' stroke-width='6'/>" . $lamp(330, 30),
        // the order: banner with a heron, candles, cloaks
        'hall' => "<path d='M0 0h720v300H0z' fill='#1E2338'/><path d='M0 300V60Q60 0 120 60v240M600 300V60q60-60 120 0v240' fill='#161A2B'/><path d='M280 0h160v170l-80 40-80-40z' fill='#2F5A8A'/><path d='M280 0h160v170l-80 40-80-40z' fill='none' stroke='#E3B53A' stroke-width='6'/><path d='M352 178v-52M372 128q6 12-6 18M352 178h14' stroke='#E3B53A' stroke-width='5' fill='none'/><path d='M336 122q-12-34 22-40 14-4 14-18-2-14-16-14 6-10 20-6 16 6 14 24-2 16-10 26 8 28-44 28zM356 50l-22 5 20 4z' fill='#F1EDE2'/>"
            . $n(10, fn ($i) => "<g transform='translate(" . ($i < 5 ? 20 + $i * 50 : 460 + ($i - 5) * 50) . ' ' . (150 - ($i % 2) * 14) . ")'><path d='M0 0h9v44H0z' fill='#F1EDE2'/><path d='M4.500-20q9 12 0 18-9-6 0-18z' fill='#F2CF6B'/><circle cx='4.500' cy='-8' r='20' fill='#F2CF6B' opacity='.1'/></g>")
            . $n(8, fn ($i) => "<path d='M" . ($i < 4 ? -10 + $i * 62 : 480 + ($i - 4) * 62) . " 300q2-74 34-78 32 4 34 78z' fill='" . ($i % 2 ? '#263A66' : '#2F4A7E') . "'/><circle cx='" . ($i < 4 ? 24 + $i * 62 : 514 + ($i - 4) * 62) . "' cy='214' r='16' fill='#C99A76'/><path d='M" . ($i < 4 ? 8 + $i * 62 : 498 + ($i - 4) * 62) . " 214q0-20 16-20t16 20q-16-10-32 0z' fill='" . ['#3A2A20', '#8C8880'][$i % 2] . "'/>"),
        // over the harbour office: window, ship, telescope, clock
        default => "<path d='M0 0h720v300H0z' fill='#3E4A4E'/><path d='M70 20h300v170H70z' fill='#8FA8B0'/><path d='M70 120h300v70H70z' fill='#4E6E7A'/><path d='M90 136h60M200 150h80M120 170h90M290 140h50' stroke='#8FB0BA' stroke-width='3'/><g transform='translate(268 92)'><path d='M-40 24h84l-12 18h-60z' fill='#22262E'/><path d='M-18 24v-14h36v14z' fill='#D9D5CC'/><path d='M-4 10V-14H8V10z' fill='#B23A2E'/><path d='M2-14q-14-18-36-14' stroke='#D9D5CC' stroke-width='6' fill='none' opacity='.6'/></g><path d='M70 20h300v170H70z' fill='none' stroke='#22282B' stroke-width='10'/><path d='M220 20v170' stroke='#22282B' stroke-width='6'/>"
            . "<path d='M96 300l34-110 34 110M130 190v-8' stroke='#6B4A2A' stroke-width='7' fill='none'/><path d='M84 188l96-34 6 16-96 34z' fill='#C98A3A'/><path d='M180 150l22-8 8 22-22 8z' fill='#E3B53A'/><circle cx='600' cy='76' r='48' fill='#6B4A2A'/><circle cx='600' cy='76' r='40' fill='#F1EDE2'/><path d='M600 76l-14-20M600 76l-30 8' stroke='#17120E' stroke-width='5'/><path d='M568 124h64v96h-64z' fill='#6B4A2A'/><circle cx='600' cy='176' r='13' fill='#E3B53A'/><path d='M600 128v44' stroke='#17120E' stroke-width='3'/><path d='M440 60h80v110h-80z' fill='#E9E3D0'/><path d='M450 74h60M450 88h50M450 102h60M450 116h36' stroke='#8C8880' stroke-width='3'/>",
    };
}

/** The mark across the table from you, in a room. */
function con_room(string $room, string $who, bool $hat = false, string $mood = 'plain', bool $table = true): string
{
    $o = "<svg class='con-room' viewBox='0 0 720 300' preserveAspectRatio='xMidYMid slice' aria-hidden='true' focusable='false'>" . con_backcloth($room)
        . "<path d='M0 0h720v300H0z' fill='#0B0B0D' opacity='.24'/><g transform='translate(" . ($table ? '246 44) scale(2.36' : '252 84) scale(2.26') . ")'>" . con_bust($who, $hat, $mood) . '</g>';
    if ($table) {
        $o .= "<path d='M110 300q14-46 250-46t250 46z' fill='#EDE6D4'/><path d='M110 300q14-46 250-46 60 0 104 3-210 2-262 43z' fill='#fff' opacity='.5'/>"
            . "<path d='M214 262h36v8q0 14-18 14t-18-14z' fill='#fff'/><path d='M250 264q10 0 8 8t-12 5' stroke='#fff' stroke-width='3' fill='none'/><path d='M204 285q28 8 56 0' stroke='#C9C0A8' stroke-width='4' fill='none'/><path d='M470 236h16l3 22q0 8-11 8t-11-8z' fill='#9A3A2E' opacity='.9'/><path d='M478 266v18M466 286h24' stroke='#D9E0DC' stroke-width='3'/>"
            . "<g><path d='M258 300q2-24 22-26l26-2q9 0 9 8t-9 9l4 11z' fill='#E8D3B4'/><path d='M236 300q0-28 22-32l12 32z' fill='#F1EDE2'/><path d='M196 300q6-28 50-30l-6 30z' fill='#22232B'/><circle cx='257' cy='284' r='3.500' fill='#E3B53A'/><path d='M462 300q-2-24-22-26l-26-2q-9 0-9 8t9 9l-4 11z' fill='#E8D3B4'/><path d='M484 300q0-28-22-32l-12 32z' fill='#F1EDE2'/><path d='M524 300q-6-28-50-30l6 30z' fill='#22232B'/><circle cx='463' cy='284' r='3.500' fill='#E3B53A'/></g>";
    }
    return $o . '</svg>';
}

/** Five small marks in a row, so many of them filled. The words are beside them. */
function con_pips(int $n, int $of = 5): string
{
    $o = '';
    for ($i = 0; $i < $of; $i++) {
        $o .= "<i" . ($i < $n ? " class='on'" : '') . '></i>';
    }
    return "<span class='con-pips' aria-hidden='true'>{$o}</span>";
}
