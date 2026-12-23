<?php
declare(strict_types=1);

/**
 * The modern cars, drawn: the same frame as the classics (232 by 92, nose to the right, wheels on the ground at 86.5),
 * and all to one scale, 40 to the metre, so a city car stands small beside a pickup and a supercar comes up to its door
 * handles. engine/mods/MotorsArt.php comes here for every model in MCC_MODERN_CARS. Flat shapes, nothing stored, and
 * nobody's badge: a car is known by its line.
 *
 * What has been done to a car is part of the drawing: the paint and its wrap, the glass, the wheels, the lamps, how low it
 * sits (that is its suspension), the rubber, and the brakes behind the spokes.
 *
 * For each: w rear wheel, front wheel, their radius; s the wheels it comes on; b the outline; g the glass; p the pillars
 * between the panes; d where the doors open; h the handles; c the crease that catches the light; l and t the lamps, front
 * and back; x whatever else makes it that car. In x: {P} paint, {D} darker, {L} lighter, {C} chrome, {K} black trim, {T} the rear lamps, {H} the front ones.
 */
const MCC_MOTORS_LINES = [
    'pico' => ['w' => [70, 163, 12.5], 's' => 'steel', 'b' => 'M46 77L45 60Q45 50 49 45L55 32Q58 26 68 25.5L112 25.5Q126 26 136 37L146 48L172 52Q186 55 188 66L188 75L185 77Z',
        'g' => 'M57 46L63 34Q65 30.5 70 30.5L111 30.5Q122 31 130 40L137 48L57 47Z', 'p' => 'M79 30V47M107 30V48', 'd' => 'M79 47Q80 58 88 67V74M107 47V74M134 49Q134 62 129 74', 'h' => 'M97 53h6M112 53h6', 'c' => 'M50 53H146',
        'l' => 'M172 53Q182 55 185 63L176 62Z', 't' => 'M45.5 50L51 47L50 59L45 60Z', 'x' => "<path d='M46 70H188V77H46Z' fill='{K}' opacity='.55'/><path d='M180 66h8v4h-8Z' fill='{K}'/>"],
    'jotter' => ['w' => [62, 174, 13.5], 's' => 'steel', 'b' => 'M30 78L29 20Q29 13 36 12L118 12Q130 13 138 24L154 46L190 52Q202 54 204 66L204 76L201 78Z',
        'g' => 'M121 21L127 21Q133 22 138 30L149 46L121 46Z', 'p' => '', 'd' => 'M69 18V73M115 18V74M152 48Q154 62 148 74M36 18V74', 'h' => 'M119 52h7M73 52h7', 'c' => 'M118 50H188',
        'l' => 'M186 53Q198 55 201 64L188 62Z', 't' => 'M29 40h5v17h-5Z', 'x' => "<path d='M40 47H113' stroke='{K}' stroke-width='1.6'/><path d='M46 5.5H106M46 9.5H106M52 5v5M62 5v5M72 5v5M82 5v5M92 5v5M101 5v5' stroke='#A9ADB1' stroke-width='1.5' fill='none'/><path d='M29 68H204V78H29Z' fill='{K}' opacity='.75'/><path d='M76 25h33v15h-33Z' fill='#E9E3D2'/><path d='M80 30h25M80 35h17' stroke='#B8413B' stroke-width='2'/>"],
    'hexgti' => ['w' => [64, 169, 14], 's' => 'five', 'b' => 'M33 77L30.5 64Q29 56 33 49L41 34Q44 28.5 54 28L108 28Q121 28 132 36.5L147 47L184 50.5Q198 52 200 60L201.5 74L198 78L36 78Z',
        'g' => 'M58 47.5L64 36Q65.5 33 71 33L106 33Q117 33 127 40.5L137 47.5Z', 'p' => 'M97 32V48', 'd' => 'M66 48Q70 57 78 62M97 48V74M132 48Q133 62 127 74', 'h' => 'M84 53h7M102 53h7', 'c' => 'M36 55H176',
        'l' => 'M180 52L197 55.5L194 60.5L179 58.5Z', 't' => 'M32 51L42 51L40.5 58L30.5 58Z', 'x' => "<path d='M42 32L31 30.5L46 27.5H58Z' fill='{K}'/><path d='M190 65L200 66M31 71H52M182 71H200' stroke='#D8372F' stroke-width='1.7'/><path d='M188 67.5H200V74H184Z' fill='{K}'/><path d='M80 74H152V78H80Z' fill='{K}'/>"],
    'minx' => ['w' => [66, 165, 13.5], 's' => 'five', 'b' => 'M41 78L39 62Q39 52 43 47L49 33Q51 29.5 58 29L118 29Q126 30 132 38L140 48L174 50Q190 52 192 62L193 75L190 78Z',
        'g' => 'M48 47L53 36.5Q54 34.5 59 34.5L116 34.5Q123 35.5 128 41L134 48Z', 'p' => 'M86 34V48', 'd' => 'M86 48V74M129 49Q130 63 124 74', 'h' => 'M90 53h8', 'c' => 'M44 54H170',
        'l' => 'M177 51.5Q188 53 188 60Q182 63.5 176 60Q174 54 177 51.5Z', 't' => 'M40.5 50h6.5v11h-7Z', 'x' => "<path d='M50 34L52 31.5Q54 29.5 59 29.5L118 29.5Q125 30.5 130 36' stroke='#ECE7DA' stroke-width='4' fill='none'/><path d='M44 30.5L55 27.5L56 32Z' fill='#ECE7DA'/><path d='M148 47.5h16l3 2.5h-20Z' fill='{K}'/><path d='M184 65h9v7h-10Z' fill='{K}'/><path d='M81 75H150V78H81Z' fill='{K}'/>"],
    'dogger' => ['w' => [51, 181, 16.5], 's' => 'steel', 'b' => 'M12 70L10 44L12 41.5L85 41.5L92 18Q94 12 102 11.5L136 11.5Q144 12 150 21L162 40L206 43Q219 45 221 56L222 69L216 73L14 73Z',
        'g' => 'M95 39L100 20Q101 17.5 105 17.5L132 17.5Q139 17.5 144 25L153 39Z', 'p' => 'M122 17V40', 'd' => 'M86 42V70M122 40V70M156 41Q160 56 154 70', 'h' => 'M108 46h8M127 46h8', 'c' => 'M12 48H86M88 48H208',
        'l' => 'M206 46L218 48L219.5 56L207 54Z', 't' => 'M10.5 46h5.5v13h-5.5Z', 'x' => "<path d='M27 73A24 24 0 0 1 75 73L70 73A19 19 0 0 0 32 73ZM157 73A24 24 0 0 1 205 73L200 73A19 19 0 0 0 162 73Z' fill='{K}'/><path d='M165 44L165 39L150 12L158 9' stroke='{K}' stroke-width='3.6' fill='none' stroke-linejoin='round'/><path d='M103 7.5H130' stroke='{K}' stroke-width='5'/><path d='M106 7.5h.1M112 7.5h.1M118 7.5h.1M124 7.5h.1' stroke='{H}' stroke-width='3.4' stroke-linecap='round'/><path d='M80 76H154' stroke='{K}' stroke-width='3.5'/><path d='M209 58h13v9h-14Z' fill='{K}'/><path d='M12 41.5L84 41.5' stroke='{K}' stroke-width='2.6'/><path d='M84 38L78 30L95 18' stroke='{K}' stroke-width='3' fill='none'/>"],
    'hexr' => ['w' => [64, 169, 15], 's' => 'twin', 'b' => 'M32 79L29.5 65Q28 56 33 50L41 35Q44 30 54 29.5L108 29.5Q121 29.5 132 37.5L147 48L184 51.5Q199 53 201.5 61L203 76L199 80L35 80Z',
        'g' => 'M57 48.5L63.5 37.5Q65 34.5 71 34.5L106 34.5Q117 34.5 127 41.5L137 48.5Z', 'p' => 'M97 33V49', 'd' => 'M64 49Q68 58 78 63M97 49V76M132 49Q133 63 127 76', 'h' => 'M84 54h7M102 54h7', 'c' => 'M34 56H176',
        'l' => 'M179 53L198.5 56.5L193 60.5L177 58.5Z', 't' => 'M31.5 52L44 51.5L41 58L30 59Z', 'x' => "<path d='M45 33L28 27L30 24.5L58 28.5Z' fill='{K}'/><path d='M29 74H47L45 80H31ZM184 69L201 68L202 78L183 78Z' fill='{K}'/><path d='M34 77.5h.1M38.5 77.5h.1' stroke='{C}' stroke-width='3' stroke-linecap='round'/><path d='M80 75.5H152L155 80H78Z' fill='{K}'/><path d='M180 63L201 64' stroke='#4B8FD6' stroke-width='1.5'/>"],
    'volta3' => ['w' => [59, 174, 14.2], 's' => 'aero', 'b' => 'M24 77L22 58Q22 50 30 46.5Q54 31 88 28Q112 26 128 33Q142 40 152 47L190 53Q207 57 210 68L209 77Z',
        'g' => 'M50 46Q66 35 90 32.5Q110 31 124 37.5Q133 42 141 48L52 47.5Z', 'p' => 'M94 31V48', 'd' => 'M58 48Q62 56 74 62M94 48V74M136 48Q138 62 131 74', 'h' => '', 'c' => 'M32 53Q90 49 186 57',
        'l' => 'M186 55L202 60L197 63.5Q190 61 186 55Z', 't' => 'M23 51L38 47.5L36 53L23 57Z', 'x' => "<path d='M82 55.5h7M99 55.5h7' stroke='{D}' stroke-width='1.3'/><path d='M76 75H156V78H76Z' fill='{K}'/><path d='M150 53l4 .6' stroke='{C}' stroke-width='1.5'/>"],
    'type4' => ['w' => [62, 170, 14.5], 's' => 'ten', 'b' => 'M27 78L24 55Q24 48 30 46.5L62 45L80 31Q83 28.5 90 28.5L116 28.5Q124 28.5 131 34L146 47L188 51Q203 53 206 62L208 78Z',
        'g' => 'M69 45L83 34.5Q85 33 90 33L115 33Q121 33 127 37.5L137 47L70 46.5Z', 'p' => 'M102 32V47', 'd' => 'M74 47L80 60M102 47V75M134 48Q136 62 129 75', 'h' => 'M88 52h7M107 52h7', 'c' => 'M27 54L198 57',
        'l' => 'M184 52.5L203 56L204 61L186 59Z', 't' => 'M25 48.5L39 48L38 57L24.5 57Z', 'x' => "<path d='M33 46.5L32 32M43 46L43 33' stroke='{K}' stroke-width='2.6'/><path d='M22 27L51 30L51 33.5L22 31.5Z' fill='{P}'/><path d='M22 24.5h3.5v9h-3.5ZM48 27.5h3.5v8h-3.5Z' fill='{K}'/><path d='M192 63L207 64L208 76H190Z' fill='{K}'/><path d='M193 67h14M192.5 71h15' stroke='#8D9196' stroke-width='1'/><path d='M152 45.5l14 1.5-1 1.5-15-1Z' fill='{K}'/><path d='M150 58l8 1-1 6-7-1Z' fill='{K}'/><path d='M80 75.5H152V79H80Z' fill='{K}'/>"],
    'adler3' => ['w' => [62, 178, 14.5], 's' => 'mesh', 'b' => 'M26 78L23 57Q23 48.5 32 46.5L58 44L78 31Q84 28 94 28L114 28Q124 28 133 35L149 46L194 49.5Q207 50.5 210 57L207 65L209 76L206 78Z',
        'g' => 'M68 41L80 34Q85 32.5 94 32.5L113 32.5Q121 32.5 129 38L139 46L72 46Z', 'p' => 'M104 32V47', 'd' => 'M72 46L82 61M104 46V74M138 47Q141 62 134 74', 'h' => 'M91 51.5h7M109 51.5h7', 'c' => 'M26 53Q110 49 200 54',
        'l' => 'M187 51.5L206 53.5L205 58L191 57.5Z', 't' => 'M24 49.5L41 47.5L40 55L23.5 56Z', 'x' => "<path d='M205 54.5L210 57L207 65L203 64Z' fill='{K}'/><path d='M192 68L208 68L209 76H190Z' fill='{K}'/><path d='M157 54L160 66' stroke='{K}' stroke-width='2.6'/><path d='M80 75H160V78H80Z' fill='{K}'/><path d='M66 41.5L80 33.5Q85 31.5 94 31.5L113 31.5Q121 31.5 130 37.5' stroke='{C}' stroke-width='1' fill='none'/>"],
    'sternc' => ['w' => [61, 177, 15], 's' => 'five', 'b' => 'M25 79L22 60Q22 50 34 47L54 44Q76 29.5 98 28.5L112 28.5Q126 29 138 38L151 47Q180 47.5 198 53Q208 57 209 66L211 77L207 79Z',
        'g' => 'M61 45Q80 33.5 98 33L111 33Q122 33.5 132 40.5L141 47.5L62 47Z', 'p' => 'M103 32V48', 'd' => 'M70 48L81 61M103 48V75M139 48Q142 62 135 75', 'h' => 'M90 53h7M108 53h7', 'c' => 'M30 55Q110 50 196 58',
        'l' => 'M184 51.5Q200 54 204 60.5L190 59.5Z', 't' => 'M23 51L40 48Q41 53 36 57L22.5 58Z', 'x' => "<path d='M202 61L210 62L211 71H203Z' fill='{K}'/><path d='M206 61.5V71' stroke='{C}' stroke-width='1.2'/><path d='M151 57l10 1' stroke='{C}' stroke-width='2'/><path d='M27 73H46L44 79H28ZM192 72H210V78H190Z' fill='{K}'/><path d='M31 76.5h3M37 76.5h3' stroke='{C}' stroke-width='3'/><path d='M80 75.5H158V79H80Z' fill='{K}'/><path d='M160 46l16-1.5 8 2.5Z' fill='{L}' opacity='.6'/>"],
    'roninr' => ['w' => [60, 173, 15.2], 's' => 'twin', 'b' => 'M26 80L23 57Q23 49 30 47.5L52 46.5L74 35.5Q80 32.5 88 32L116 31.5Q124 31.5 131 37L146 48L194 50.5Q207 52 210 62L212.5 78L208 80Z',
        'g' => 'M66 47L82 38.5Q85 36.5 91 36.5L114 36Q121 36 126.5 40L138 48L72 48.5Z', 'p' => 'M93 35L98 49', 'd' => 'M94 48Q90 60 93 76M136 49Q140 62 133 76', 'h' => 'M97 53.5h8', 'c' => 'M26 54L200 57',
        'l' => 'M186 52L205 55L203 59L189 57.5Z', 't' => 'M24 52a4.5 4.5 0 1 1 0 9ZM33 51.5a3.5 4 0 1 1 0 8 3.5 4 0 1 1 0-8Z', 'x' => "<path d='M32 47.5L31 39M46 46.5L46 40' stroke='{K}' stroke-width='2.6'/><path d='M22 35.5L52 38.5L52 41.5L22 39Z' fill='{P}'/><path d='M22 33.5h3v7h-3Z' fill='{D}'/><path d='M149 53L158 54L155 66L150 66Z' fill='{K}'/><path d='M192 64H211L212 77H189Z' fill='{K}'/><path d='M25 72H45L42 80H27Z' fill='{K}'/><path d='M30 77h2.5M36 77h2.5' stroke='{C}' stroke-width='3.6'/><path d='M80 76H153V80H80Z' fill='{K}'/><path d='M156 47.5l12 .5 1 1.8-13-.5Z' fill='{K}'/>"],
    'stagv8' => ['w' => [59, 178, 14.8], 's' => 'five', 'b' => 'M23 79L20 58Q20 50 28 47.5L44 46Q74 33 96 31L112 31Q124 32 133 40L144 48L196 50.5Q210 52 212 61L212 77L208 79Z',
        'g' => 'M68 47Q84 37 98 35.5L111 35.5Q121 36 128 42L135 48Z', 'p' => 'M91 34L95 48', 'd' => 'M93 48Q88 60 92 76M133 49Q136 62 130 76', 'h' => 'M96 53.5h8', 'c' => 'M24 55L56 50Q66 49 76 54H200',
        'l' => 'M196 52.5L209 54.5L209 59L198 58Z', 't' => 'M22 50h3v9h-3ZM27 49.5h3v9h-3ZM32 49h3v9h-3Z', 'x' => "<path d='M205 60L212 60V69H203Z' fill='{K}'/><path d='M150 47l24-3 3 4.5Z' fill='{P}'/><path d='M171 44.7l4 .3 1 3h-4Z' fill='{K}'/><path d='M80 68H156' stroke='{L}' stroke-width='3.4'/><path d='M80 73.5H156' stroke='{L}' stroke-width='1.3'/><path d='M28 46.5L24 42.5L46 43.5L46 46Z' fill='{K}'/><path d='M78 76H159V79H78Z' fill='{K}'/><path d='M27 76.5h7' stroke='{C}' stroke-width='3.4'/>"],
    'warden' => ['w' => [63, 184, 16.2], 's' => 'steel', 'b' => 'M24 71L24 13Q24 8.5 30 8L128 8Q135 8.5 138 14L149 37L194 39.5Q207 41 209 51L210 71L205 74.5L28 74.5Z',
        'g' => 'M31 35V17Q31 14 34 14H58V35ZM71 14H99V35H71ZM104 14H126Q130 14 132 18L141 35H104Z', 'p' => '', 'd' => 'M67 12V52M101 12V71M148 38Q151 54 146 71M67 52Q70 58 78 62', 'h' => 'M88 41h8M107 41h8', 'c' => 'M25 46H206',
        'l' => 'M197 43h10.5v11h-10.5Z', 't' => 'M24 42h5v6h-5ZM24 51h5v6h-5Z', 'x' => "<path d='M13 30Q13 26 17 26H24V60H17Q13 60 13 56Z' fill='#101013'/><path d='M16 34V52' stroke='#3A3A40' stroke-width='2'/><path d='M36 9.5h10M50 9.5h10' stroke='#15191E' stroke-width='2.6'/><path d='M58 14h13v21h-13Z' fill='{P}'/><path d='M41 74A23 23 0 0 1 85 74L80 74A18 18 0 0 0 46 74ZM162 74A23 23 0 0 1 206 74L201 74A18 18 0 0 0 167 74Z' fill='{K}'/><path d='M86 76.5H160' stroke='{K}' stroke-width='3.5'/><path d='M158 39l32 2v-2.5l-32-2Z' fill='{K}'/><path d='M28 4H112M34 4v4M56 4v4M80 4v4M106 4v4' stroke='{K}' stroke-width='2'/><path d='M207 57h3.5v10h-6Z' fill='{K}'/><path d='M202.3 45a3.5 3.5 0 1 1 0 7 3.5 3.5 0 1 1 0-7Z' fill='#fff'/>"],
    'rs6' => ['w' => [58, 177, 15.8], 's' => 'blade', 'b' => 'M19 80L16 58Q16 50 21 46L34 32Q37 28.5 44 28L112 28Q126 28 138 36L153 47L198 50.5Q212 52.5 215 62L217 78L212 80Z',
        'g' => 'M33 46L43 34.5Q45 32.5 50 32.5L112 32.5Q122 32.5 132 39L142 47Z', 'p' => 'M69 32L67 47M105 32V47', 'd' => 'M67 47Q70 57 80 62M105 47V76M140 48Q143 62 136 76', 'h' => 'M91 52.5h7M110 52.5h7', 'c' => 'M20 55H52Q58 49 74 54H160Q176 48 196 55',
        'l' => 'M190 52L210 56L207 60.5L192 59Z', 't' => 'M18 49L38 48.5L37 54L17 56Z', 'x' => "<path d='M48 25.5H114M50 25.5v3M112 25.5v3' stroke='{K}' stroke-width='1.8' fill='none'/><path d='M36 32L22 29.5L40 27Z' fill='{K}'/><path d='M201 62L215 62L216.5 76H196L199 68Z' fill='{K}'/><path d='M203 66h12M202 70h13.5' stroke='#5D6066' stroke-width='.9'/><path d='M18 72H40L37 80H20Z' fill='{K}'/><ellipse cx='29' cy='76.5' rx='5' ry='2.3' fill='#4A4C50' stroke='{C}' stroke-width='.8'/><path d='M80 76H157V80H80Z' fill='{K}'/>"],
    'rsq8' => ['w' => [55, 177, 17], 's' => 'blade', 'b' => 'M18 74L14 55Q14 45 22 40Q40 23 66 19L112 18Q128 18.5 140 28L155 42L198 45.5Q212 47.5 215 58L217 73L212 77L21 77Z',
        'g' => 'M34 40.5Q50 27.5 68 24L112 23.5Q124 24 133 31L145 42L36 42Z', 'p' => 'M73 23L69 42M107 23V42', 'd' => 'M68 42Q72 53 80 59M107 42V72M143 43Q147 58 140 72', 'h' => 'M91 47.5h8M112 47.5h8', 'c' => 'M20 51H46Q55 44 73 50H156Q176 43 198 51',
        'l' => 'M190 47L212 51L209 56L193 54.5Z', 't' => 'M15.5 46.5L40 44L38 49L15 52Z', 'x' => "<path d='M34 32L16 31L30 27L46 26Z' fill='{K}'/><path d='M33 75A22.5 22.5 0 0 1 77 75L73 75A18.5 18.5 0 0 0 37 75ZM155 75A22.5 22.5 0 0 1 199 75L195 75A18.5 18.5 0 0 0 159 75Z' fill='{K}'/><path d='M202 57L215 57L217 73H198L201 66Z' fill='{K}'/><path d='M205 58v14M209 58v14M213 58v14' stroke='#5D6066' stroke-width='.9'/><path d='M76 71H157V77H76ZM17 67H33L32 77H20Z' fill='{K}'/><ellipse cx='26' cy='73' rx='4.5' ry='2.3' fill='#4A4C50' stroke='{C}' stroke-width='.8'/><path d='M72 20.5Q90 17 112 17.5' stroke='{K}' stroke-width='1.8' fill='none'/>"],
    'gwagen' => ['w' => [62, 181, 16.5], 's' => 'twin', 'b' => 'M24 72L24 12Q24 8 29 7.5L133 7.5Q137 7.5 139 11L148 36L197 38.5Q206 39.5 207 44L209 72L205 75L27 75Z',
        'g' => 'M32 14H62V34H32ZM69 14H99V34H69ZM104 14H131L139 34H104Z', 'p' => '', 'd' => 'M66 11V52M101 11V71M147 36V71M66 52Q70 58 80 62', 'h' => 'M88 41h7M106 41h7', 'c' => 'M25 38H147',
        'l' => 'M203 45a5.5 6 0 1 1 0 12 5.5 6 0 1 1 0-12Z', 't' => 'M24 56h4.5v11h-4.5Z', 'x' => "<path d='M13 27Q13 24 16 24H24V56H16Q13 56 13 53Z' fill='{P}'/><path d='M13 27Q13 24 16 24H24V56H16Q13 56 13 53Z' fill='none' stroke='{C}' stroke-width='1.3'/><path d='M24 49H61M150 49H206M82 49H146' stroke='{K}' stroke-width='4'/><path d='M24 49H61M150 49H206M82 49H146' stroke='{C}' stroke-width='1'/><path d='M190 34h9q2 0 2 4.5h-11Z' fill='#E39A3B'/><path d='M39 75A24 24 0 0 1 85 75L80 75A19 19 0 0 0 44 75ZM158 75A24 24 0 0 1 204 75L199 75A19 19 0 0 0 163 75Z' fill='{P}'/><path d='M39 75A24 24 0 0 1 85 75M158 75A24 24 0 0 1 204 75' stroke='{D}' stroke-width='1.2' fill='none'/><path d='M68 20v5M68 40v5M103 20v5M103 40v5' stroke='{C}' stroke-width='2'/><path d='M88 77H156' stroke='{K}' stroke-width='4'/><path d='M92 78.5h16' stroke='{C}' stroke-width='3.4' stroke-linecap='round'/><path d='M206 58h3v11h-5Z' fill='{K}'/><path d='M152 41h36' stroke='{D}' stroke-width='1.2'/>"],
    'sovereign' => ['w' => [56, 178, 17], 's' => 'ten', 'b' => 'M19 73L16 50L20 39L30 17Q32 12.5 40 12L122 12Q132 12.5 140 21L153 38L200 42Q213 44 215 53L217 72L212 76L21 76Z',
        'g' => 'M27 37.5L36 19.5Q38 16.5 43 16.5L121 16.5Q130 17 136 24.5L146 38Z', 'p' => '', 'd' => 'M72 38Q74 50 81 57M108 38V71M145 39Q149 56 142 71', 'h' => 'M93 43.5h8M113 43.5h8', 'c' => 'M18 47H210',
        'l' => 'M197 44.5L213 46.5L213 53L199 52Z', 't' => 'M17.5 45h5v16h-5.5Z', 'x' => "<path d='M72 16.5V38M108 16.5V38' stroke='#0A0C0F' stroke-width='3.5'/><path d='M126 48v13M130 48v13M134 48v13' stroke='{C}' stroke-width='2'/><path d='M78 66H157' stroke='{C}' stroke-width='1.3'/><path d='M206 55h11v11h-12Z' fill='{K}'/><path d='M208 57.5h9M207.5 61h9.5' stroke='{C}' stroke-width='1'/><path d='M78 71H157V76H78ZM19 69H34V76H21ZM200 69H217L213 76H200Z' fill='{K}' opacity='.8'/><path d='M31 15L23 16L36 10.5L48 11.5Z' fill='{K}'/>"],
    'carrera' => ['w' => [66, 169, 14.6], 's' => 'five', 'b' => 'M31 80L27 65Q25 56 33 51.5Q54 38 84 34.5L104 33.5Q120 34 131 42L144 51Q170 49.5 188 54Q204 59 207 69L208 78L204 80Z',
        'g' => 'M61 50Q76 39.5 96 38L104 38Q116 38.5 125 45L132 51Z', 'p' => 'M88 36L91 51', 'd' => 'M90 51Q86 62 90 77M131 51Q135 64 128 77', 'h' => 'M94 56h8', 'c' => 'M34 58Q52 49 76 57T186 60',
        'l' => 'M184 53.5Q194 55 194.5 63Q188 65.5 182.5 61Q181 56 184 53.5Z', 't' => 'M27 58.5L48 55.5L47 58.5L26.8 61.5Z', 'x' => "<path d='M32 52L25 47L46 43.5L52 41Z' fill='{P}'/><path d='M25 47L46 43.5' stroke='{D}' stroke-width='1.5'/><path d='M44 44.5l10-4M47 46l10-4.5' stroke='{K}' stroke-width='1.3'/><path d='M192 71H207L208 78H189Z' fill='{K}'/><path d='M28 72H48L46 80H31Z' fill='{K}'/><path d='M34 77h.1M39 77h.1' stroke='{C}' stroke-width='3.8' stroke-linecap='round'/><path d='M83 77H151V80H83Z' fill='{K}'/><path d='M186.5 56Q191 57.5 191.5 62' stroke='#fff' stroke-width='1.2' fill='none'/>"],
    'voltap' => ['w' => [58, 178, 15.4], 's' => 'turbine', 'b' => 'M19 79L16 59Q17 50 26 46.5Q56 30.5 92 28.5Q114 27.5 130 34Q144 41 155 48L198 53Q212 56.5 215 68L216 77L212 79Z',
        'g' => 'M46 46Q68 35 94 33Q112 32 126 38Q136 43 144 48.5L48 47.5Z', 'p' => 'M96 32V48', 'd' => 'M60 48Q63 56 77 63M96 48V76M139 49Q142 63 135 76', 'h' => '', 'c' => 'M24 54Q100 48 194 57',
        'l' => 'M190 54L210 60L204 63Q194 61 190 54Z', 't' => 'M17.5 52L42 47.5L36 53L17 57.5Z', 'x' => "<path d='M27 46.5L22 43.5L44 41L50 37Z' fill='{K}'/><path d='M84 55.5h8M101 55.5h8' stroke='{C}' stroke-width='1.3'/><path d='M44 47.5Q68 34 94 32Q113 31 127 37' stroke='{K}' stroke-width='1.6' fill='none'/><path d='M200 69L215 68L216 77H198Z' fill='{K}'/><path d='M19 72H38L36 79H21ZM78 76H159V79H78Z' fill='{K}'/>"],
    'toro' => ['w' => [62, 171, 14.4], 's' => 'blade', 'b' => 'M27 81L22 65L25 54L50 49L86 41.5L112 41Q120 41.5 129 46.5L150 55.5Q162 52.5 176 54Q198 58 209 67L213 75L211 81Z',
        'g' => 'M84 53L95 46L112 45.5Q118 46 125 50L139 56.5L90 56Z', 'p' => '', 'd' => 'M92 57L88 76M137 58L141 68L132 77M89 48L94 57', 'h' => '', 'c' => 'M28 58L66 54M96 62L148 60L192 64',
        'l' => 'M184 58.5L203 64.5L197 66.5L192 64L184 64Z', 't' => 'M23 58L38 55.5L33 60L38 63.5L22 64Z', 'x' => "<path d='M34 52L26 44L50 45L56 47.5Z' fill='{K}'/><path d='M22 41.5L50 43.5L49 46L22 44.5Z' fill='{P}'/><path d='M52 49.5L84 43L79 50L58 53Z' fill='{K}'/><path d='M60 51.5l5-4M67 50.2l5-4M74 49l5-3.8' stroke='{P}' stroke-width='1.5'/><path d='M76 59L94 58.5L88 71L79 70Z' fill='{K}'/><path d='M80 62h9M81 66h7' stroke='#4A4C50' stroke-width='1'/><path d='M192 72L213 75L211 81H186Z' fill='{K}'/><path d='M22 67L42 66L46 72L42 81H26Z' fill='{K}'/><path d='M31 71l3-1.8 3 1.8v3.4l-3 1.8-3-1.8Z' fill='#4A4C50' stroke='{C}' stroke-width='.8'/><path d='M80 77L152 75L156 81H78Z' fill='{K}'/>"],
    'uragano' => ['w' => [55, 178, 17], 's' => 'blade', 'b' => 'M19 74L14 54L20 42L34 29.5Q48 22.5 70 21L110 21Q124 21.5 136 31L153 43L199 48.5Q213 51.5 216 62L218 73L212 78L22 78Z',
        'g' => 'M36 41.5L52 30.5Q58 27 72 26L110 26Q121 26.5 130 33.5L142 43.5L42 43Z', 'p' => 'M76 25L70 43M107 25V43', 'd' => 'M69 43L80 60M107 43V73M141 44L146 58L138 73', 'h' => 'M92 49h7M111 49h7', 'c' => 'M18 52L44 47L74 53L150 50L200 55',
        'l' => 'M189 50L213 55L206 58.5L198 56L191 56.5Z', 't' => 'M15.5 50L38 46L32 51L37 55L14.5 56Z', 'x' => "<path d='M34 30.5L18 31L30 25.5L48 24.5Z' fill='{K}'/><path d='M31 77L36 60L46 53H64L74 60L79 77H74L70 63L62 58H48L40 63L36 77ZM154 77L159 60L169 53H187L197 60L202 77H197L193 63L185 58H171L163 63L159 77Z' fill='{K}'/><path d='M203 60L216 62L218 73H200Z' fill='{K}'/><path d='M206 63l4 4 6-1M205 70l5-3' stroke='{P}' stroke-width='1.4' fill='none'/><path d='M146 56l9-1-4 9h-6Z' fill='{K}'/><path d='M77 72L157 70V78H78ZM17 66L33 65L31 78H21Z' fill='{K}'/><path d='M24 71l2.5-1.5 2.5 1.5v3l-2.5 1.5-2.5-1.5Z' fill='#4A4C50' stroke='{C}' stroke-width='.8'/>"],
    'cavallo' => ['w' => [63, 169, 14.6], 's' => 'five', 'b' => 'M29 81L25 66Q25 56 34 52L58 49.5Q76 40.5 94 38Q112 36.5 124 43L143 53Q160 50.5 176 53.5Q198 58.5 208 70L209.5 76L207 81Z',
        'g' => 'M80 51.5Q90 43 102 42Q112 41.5 120 46.5L131 54L84 53Z', 'p' => '', 'd' => 'M88 54Q82 66 88 77M130 55Q136 66 129 77', 'h' => '', 'c' => 'M30 58Q60 48 80 60Q110 68 146 60Q176 55 197 65',
        'l' => 'M176 55.5L199 65L193 66Q180 63.5 176 55.5Z', 't' => 'M27 57a4 4 0 1 1 1 8 4 4 0 1 1-1-8ZM37 55.5a3.3 3.5 0 1 1 .1 7 3.3 3.5 0 1 1-.1-7Z', 'x' => "<path d='M46 51L76 43.5L82 50L66 53Z' fill='#15191E'/><path d='M52 50.5L74 45M57 51.5l20-4.5' stroke='#8FA6AE' stroke-width='.9' opacity='.6'/><path d='M66 57L87 55Q82 66 84 70Q72 68 66 57Z' fill='{K}'/><path d='M33 52.5L28 49L50 47L58 49Z' fill='{P}'/><path d='M190 73L209 75L207 81H186Z' fill='{K}'/><path d='M26 71L45 70L43 81H29Z' fill='{K}'/><path d='M33 75.5h.1M38.5 75.5h.1' stroke='{C}' stroke-width='4' stroke-linecap='round'/><path d='M81 77H152L155 81H79Z' fill='{K}'/><path d='M196 66l9 3 2 3-9-2Z' fill='{K}'/>"],
    'phantasm' => ['w' => [46, 186, 16.6], 's' => 'disc', 'b' => 'M12 76L8 52Q9 43.5 20 41L38 39L52 24Q56 20 66 19.5L118 19.5Q130 20 139 29L148 39.5L210 41.5Q221 42 222 47L225 75L221 77L15 77Z',
        'g' => 'M58 37.5L66 26Q67 24.5 71 24.5H92V38ZM97 24.5H117Q126 25 132 31L138 38H97Z', 'p' => '', 'd' => 'M58 40Q62 54 67 60V73M95 24V73M145 41V73', 'h' => 'M85 45h7M98 45h7', 'c' => 'M12 49H216',
        'l' => 'M207 47h9v5h-9Z', 't' => 'M9.5 47h4.5v9h-4.5Z', 'x' => "<path d='M14 43Q40 39.5 52 40H148L214 42.5' stroke='{C}' stroke-width='1.7' fill='none'/><path d='M216 44L222.5 45L225 68H217Z' fill='{C}'/><path d='M218.5 47l1.5 20M221 47l1.7 20' stroke='#3A3C40' stroke-width='.9'/><path d='M70 73H164' stroke='{C}' stroke-width='1.5'/><path d='M10 68H26M206 71H224' stroke='{C}' stroke-width='1.5'/><path d='M150 46l12 .5v3l-12-.5Z' fill='{C}'/><path d='M66 24.5Q67 24.5 71 24.5H117Q126 25 132 31L138 38H58Z' fill='none' stroke='{C}' stroke-width='1.2'/>"],
    'veloce' => ['w' => [65, 174, 15], 's' => 'turbine', 'b' => 'M29 81L25 65Q25 55 36 50.5Q64 39 92 37.5Q112 37 124 43L142 53Q160 50.5 178 53.5Q199 58 209 69L211 76L209 81Z',
        'g' => 'M86 50Q94 42.5 104 42Q113 41.5 121 47L132 54L88 53Z', 'p' => '', 'd' => 'M130 55Q136 66 130 77M92 54Q88 58 89 64', 'h' => '', 'c' => 'M140 57Q176 54 202 67',
        'l' => 'M181 57L202 65L200 68L180 61.5Z', 't' => 'M25.5 58H48L47 60.5H25.5Z', 'x' => "<path d='M29 81L25 64Q25 55 36 50.5Q64 39 92 37.5Q100 37.2 106 37.5Q78 42 76 58Q75 72 98 77L100 81Z' fill='{K}' opacity='.82'/><path d='M126 44Q82 32 77 56Q74 74 112 75L130 75' stroke='{C}' stroke-width='2.8' fill='none' stroke-linecap='round'/><path d='M82 57Q82 70 100 72L94 62Q88 60 88 55Z' fill='#0B0B0D'/><path d='M30 50L26 45.5L52 44L58 46Z' fill='{K}'/><path d='M192 72L211 75L209 81H188Z' fill='{K}'/><path d='M200 66.5q7 2 10 7l-7-.6Z' fill='{C}'/><path d='M36 77h9' stroke='{C}' stroke-width='4' stroke-linecap='round'/><path d='M100 77H156L158 81H98Z' fill='{K}'/>"],
];

/** Wheels: name, and what is said of them. 'stock' is whatever the car comes on. */
const MCC_MOTORS_RIMS = [
    'stock' => ['As it came', 'The ones on the brochure.'],
    'black' => ['Black fives', 'Gloss black. Kerbs show up lovely.'],
    'mesh' => ['Bronze mesh', 'Forty spokes to clean with a toothbrush.'],
    'deep' => ['Deep dish', 'A lip you could serve soup in.'],
    'disc' => ['Polished discs', 'The middle stays upright. So does the owner, mostly.'],
    'white' => ['Rally white', 'White until Thursday.'],
];
/** Glass: name, colour, how much light comes back off it, and what is said of it. */
const MCC_MOTORS_TINTS = [
    'clear' => ['Clear', '#1B2229', .30, 'They can see it is you.'],
    'smoke' => ['Smoked', '#111418', .17, 'They can see it is somebody.'],
    'limo' => ['Blacked out', '#060607', .07, 'They will assume it is you anyway.'],
    'mirror' => ['Mirrored', '#7F919C', .55, 'They can see it is them.'],
];
/** Lamps: name, front, back, a strip under the sills or '', and what is said of them. */
const MCC_MOTORS_GLOWS = [
    'stock' => ['As it came', '#F4F1E6', '#D23A33', '', 'White at the front, red at the back. It has worked for years.'],
    'ice' => ['Ice white', '#BFE3FF', '#E8443C', '', 'Oncoming traffic will let you know.'],
    'amber' => ['Rally amber', '#F2B632', '#D23A33', '', 'For fog, or for looking as if there might be some.'],
    'smoked' => ['Smoked lamps', '#8C8F94', '#5E2220', '', 'Harder to see from behind, which is sometimes the idea.'],
    'violet' => ['Violet underneath', '#E9E4FF', '#E8443C', '#9B6BF2', 'Your street now has a nightclub. It is you.'],
    'green' => ['Green underneath', '#E6FFE9', '#E8443C', '#4FD08A', 'Visible from the flight path.'],
];

/** One wheel. $style is a key of what is drawn here; $behind the colour of the caliper, or '' for a small plain one. */
function motors_wheel_svg(float $x, float $r, string $style, string $wall, string $behind, string $metal, bool $clean = true): string
{
    $y = 86.5 - $r;
    $low = $style === 'steel' ? 4.6 : 3.4;                        // how much rubber there is: none to speak of, on anything quick
    $in = round($r - $low, 1);
    $s = "<circle cx='{$x}' cy='{$y}' r='{$r}' fill='#0C0C0E'/>" . ($wall !== '' ? "<circle cx='{$x}' cy='{$y}' r='" . ($r - 1.8) . "' fill='none' stroke='{$wall}' stroke-width='1.1' stroke-dasharray='" . ($wall === '#E8E2D2' ? '9 6' : '99') . "'/>" : '')
        . "<circle cx='{$x}' cy='{$y}' r='{$in}' fill='#1C1D20'/>";
    if (!in_array($style, ['disc', 'steel'], true)) {            // the disc, and what grips it
        $d = round($in * .76, 1);
        $a = round($in * .68, 1);
        $s .= "<circle cx='{$x}' cy='{$y}' r='{$d}' fill='" . ($behind !== '' ? '#6E7276' : '#515458') . "'/>" . "<path d='M" . round($x - $a * .94, 1) . ' ' . round($y - $a * .34, 1) . 'A' . $a . ' ' . $a . ' 0 0 0 ' . round($x - $a * .94, 1) . ' ' . round($y + $a * .34, 1) . "' stroke='" . ($behind !== '' ? $behind : '#2C2D31') . "' stroke-width='" . ($behind !== '' ? 3.6 : 2.6) . "' fill='none'/>";
    }
    $spokes = function (int $n, float $from, float $to, float $lean = 0.0, float $off = -90.0) use ($x, $y): string {
        $d = '';
        for ($i = 0; $i < $n; $i++) {
            $a = deg2rad($off + $i * 360 / $n);
            $d .= sprintf('M%.1f %.1fL%.1f %.1f', $x + $from * cos($a), $y + $from * sin($a), $x + $to * cos($a + $lean), $y + $to * sin($a + $lean));
        }
        return $d;
    };
    $dark = motors_shade($metal, -45);
    [$rim, $w] = [$in - .7, 1.5];
    $s .= match ($style) {
        'five' => "<path d='" . $spokes(5, 1, $rim) . "' stroke='{$metal}' stroke-width='3.4'/>",
        'twin' => "<path d='" . $spokes(5, 1.5, $rim, .2) . $spokes(5, 1.5, $rim, -.2) . "' stroke='{$metal}' stroke-width='1.9'/>",
        'ten' => "<path d='" . $spokes(10, 1, $rim) . "' stroke='{$metal}' stroke-width='1.9'/>",
        'mesh' => "<path d='" . $spokes(10, 2, $rim, .3) . $spokes(10, 2, $rim, -.3) . "' stroke='{$metal}' stroke-width='1.15'/>",
        'blade' => "<path d='" . $spokes(5, 1, $rim, .1) . "' stroke='{$metal}' stroke-width='3.6'/><path d='" . $spokes(5, 1, $rim, .28) . "' stroke='{$dark}' stroke-width='1.6'/>",
        'turbine' => "<path d='" . $spokes(14, 2, $rim, .55) . "' stroke='{$metal}' stroke-width='1.6'/>",
        'aero' => "<circle cx='{$x}' cy='{$y}' r='" . ($in - 1.2) . "' fill='{$metal}'/><path d='" . $spokes(5, $in * .45, $in - 2.4, .45) . "' stroke='#1C1D20' stroke-width='2' stroke-linecap='round'/>",
        'disc' => "<circle cx='{$x}' cy='{$y}' r='" . ($in - .8) . "' fill='{$metal}'/><circle cx='{$x}' cy='{$y}' r='" . round($in * .62, 1) . "' fill='none' stroke='{$dark}' stroke-width='1'/>",
        'deep' => "<circle cx='{$x}' cy='{$y}' r='" . ($in - 1.4) . "' fill='none' stroke='#E4E7EA' stroke-width='2.8'/><path d='" . $spokes(6, 1, $in - 3) . "' stroke='#8F959B' stroke-width='2.4'/>",
        default => "<circle cx='{$x}' cy='{$y}' r='" . ($in - .8) . "' fill='{$metal}'/><path d='" . $spokes(8, $in * .66, $in * .68) . "' stroke='#1C1D20' stroke-width='2.2' stroke-linecap='round'/>",
    };
    return $s . "<circle cx='{$x}' cy='{$y}' r='" . round($in - .4, 1) . "' fill='none' stroke='" . ($clean ? $metal : '#6B5A48') . "' stroke-width='1.2'/><circle cx='{$x}' cy='{$y}' r='2' fill='{$dark}'/>";
}

/** A modern car in profile. $car needs only a model, a paint and a cond; whatever else is missing is as the maker left it. */
function motors_modern_svg(array $car, string $class = 'car'): string
{
    $car += ['paint' => 'navy', 'trim' => 'plain', 'cond' => 100];
    static $n = 0;
    $id = 'mc' . ++$n;                                            // the outline is also what wraps and dirt are cut to, and a page may hold many
    $m = MCC_MOTORS_LINES[$car['model']];
    [$back, $front, $r] = $m['w'];
    $of = fn (string $k, string $else): string => (string)($car[$k] ?? $else);
    [$pname, $paint] = MCC_MOTORS_PAINTS[$car['paint']] ?? MCC_MOTORS_PAINTS['black'];
    [$wrap, $rims, $cond] = [$of('trim', 'plain'), $of('rims', 'stock'), (int)$car['cond']];
    [, $glass, $shine] = MCC_MOTORS_TINTS[$of('tint', 'clear')] ?? MCC_MOTORS_TINTS['clear'];
    [, $lamp, $tail, $under] = MCC_MOTORS_GLOWS[$of('glow', 'stock')] ?? MCC_MOTORS_GLOWS['stock'];
    $black = $wrap === 'blackout';
    $dark = motors_shade($paint, -38);
    $light = motors_shade($paint, 30);
    $chrome = $black ? '#1A1A1D' : ($cond >= 60 ? '#C9CDD1' : '#8E8D86');
    $trim = '#121215';
    $sit = ['air' => 5, 'coils' => 2.5][$of('frame', 'stock')] ?? 0;
    $flat = in_array($wrap, ['satin', 'blackout'], true);
    $s = "<svg class='{$class}' viewBox='0 0 232 92' role='img' aria-label='" . e(MCC_MOTORS_MODELS[$car['model']][0] . ', ' . strtolower($pname)) . "'><clipPath id='{$id}'><path d='{$m['b']}'/></clipPath><ellipse cx='" . round(($back + $front) / 2) . "' cy='86.5' rx='" . round(($front - $back) / 2 + 40) . "' ry='3.6' fill='#000' opacity='.5'/>";
    if ($under !== '') {
        $s .= "<ellipse cx='" . round(($back + $front) / 2) . "' cy='86' rx='" . round(($front - $back) / 2 + 36) . "' ry='4.4' fill='{$under}' opacity='.4'/><path d='M" . ($back + $r) . ' 84.5H' . ($front - $r) . "' stroke='{$under}' stroke-width='2.4'/>";
    }
    $s .= $sit !== 0 ? "<g transform='translate(0 {$sit})'>" : '<g>';
    $s .= "<path d='{$m['b']}' fill='{$paint}'/><g clip-path='url(#{$id})'>";
    $s .= match ($wrap) {
        'twotone' => "<path d='M0 56H232V92H0Z' fill='" . ($car['paint'] === 'cream' ? '#4A3B2C' : '#D3C8AA') . "'/>",
        'stripe' => "<path d='M0 58.5H232M0 63.5H232' stroke='#E3B53A' stroke-width='2.4'/>",
        'carbon' => "<path d='M0 0H232V36H0ZM" . ($front - 34) . ' 36H232V56H' . ($front - 28) . "Z' fill='#1A1B1E'/><path d='" . motors_weave($front) . "' stroke='#34363B' stroke-width='1.2'/>",
        'camo' => "<path d='" . motors_blots(1) . "' fill='{$dark}'/><path d='" . motors_blots(2) . "' fill='{$light}'/><path d='" . motors_blots(3) . "' fill='#17181B'/>",
        'fade' => "<path d='" . motors_shards($back, $front) . "' fill='#141518'/>",
        'livery' => "<path d='M0 78L74 20H104L40 92H0ZM120 92L176 40H190L140 92Z' fill='#EDE6D4'/><path d='M44 92L108 20H116L52 92ZM146 92L196 44H202L156 92Z' fill='#D8372F'/>",
        default => '',
    };
    // the light falls from above: a band along the shoulder, and the doors turning under towards the road
    $s .= "<path d='M0 63H232V92H0ZM0 71H232V92H0Z' fill='#000' opacity='.13'/><path d='M0 71H232V92H0Z' fill='#000' opacity='" . ($flat ? '.12' : '.2') . "'/>" . ($flat ? '' : "<path d='{$m['c']}V48H20Z' fill='none'/><path d='{$m['c']}' stroke='#fff' stroke-width='5' opacity='.09' fill='none' transform='translate(0 -3)'/>")
        . "<path d='{$m['c']}' stroke='{$dark}' stroke-width='1.2' fill='none'/><path d='{$m['b']}' fill='none' stroke='#fff' stroke-width='" . ($flat ? '1.4' : '2.2') . "' opacity='.26'/>";
    foreach ([$back, $front] as $x) {
        $s .= "<circle cx='{$x}' cy='" . (86.5 - $r) . "' r='" . ($r + 2) . "' fill='#08080A'/>";
    }
    $s .= '</g>';
    $s .= "<path d='{$m['g']}' fill='{$glass}'/><path d='{$m['g']}' fill='#A9C0CA' opacity='" . ($shine * .55) . "'/>";
    $gid = $id . 'g';
    $s .= "<clipPath id='{$gid}'><path d='{$m['g']}'/></clipPath><g clip-path='url(#{$gid})'><path d='M112 0L82 60H96L126 0ZM132 0L102 60H107L137 0Z' fill='#DDE9EE' opacity='" . ($shine * .8) . "'/>" . ($of('tint', 'clear') === 'clear' && $m['w'][2] > 0 ? "<path d='" . motors_seats($car['model']) . "' fill='#090A0C' opacity='.75'/>" : '') . '</g>';
    $s .= $m['p'] !== '' ? "<path d='{$m['p']}' stroke='#0B0C0E' stroke-width='3' fill='none'/>" : '';
    $s .= "<path d='{$m['d']}' stroke='" . motors_shade($paint, -55) . "' stroke-width='1.1' fill='none'/>" . ($m['h'] !== '' ? "<path d='{$m['h']}' stroke='" . ($black ? '#0E0E10' : motors_shade($paint, $cond >= 60 ? -48 : -30)) . "' stroke-width='1.9' stroke-linecap='round'/>" : '');
    $s .= strtr($m['x'], ['{P}' => $paint, '{D}' => $dark, '{L}' => $light, '{C}' => $chrome, '{K}' => $trim, '{H}' => $lamp, '{T}' => $tail]);
    $s .= "<path d='{$m['l']}' fill='#101115'/><path d='{$m['l']}' fill='{$lamp}' opacity='.88'/><path d='{$m['t']}' fill='{$tail}' stroke='#1A0B0B' stroke-width='.8' stroke-opacity='.6'/>";
    if ($wrap === 'number') {
        [$nx, $ny] = in_array(MCC_MOTORS_MODELS[$car['model']][2], ['supercar', 'hypercar'], true) ? [111, 66] : [118, 61];
        $s .= "<circle cx='{$nx}' cy='{$ny}' r='9' fill='#EDE6D4'/><text x='{$nx}' y='" . ($ny + 4.5) . "' text-anchor='middle' font-size='12.5' font-weight='900' fill='#17171A' font-family='Big Shoulders,Arial Narrow,sans-serif'>" . (1 + (int)($car['id'] ?? 6) % 98) . '</text>';
    }
    if ($of('engine', 'stock') === 'exhaust') {                  // two more pipes than it left the factory with
        $s .= '<path d=\'M' . ($back - $r - 14) . ' 80.5h7M' . ($back - $r - 14) . " 77.5h7' stroke='#C98F5A' stroke-width='2.2' stroke-linecap='round'/>";
    }
    // what it has been through
    if ($cond < 72) {
        $s .= "<g clip-path='url(#{$id})'><path d='M" . ($back + $r + 4) . ' 74l9-5 6 2 9-3 12 4 10-3 8 5v9h-54ZM' . ($front + 8) . " 58l12 3 9-2 4 5-9 3-14-4Z' fill='#5B4B3A' opacity='.75'/><path d='M" . ($back + $r + 10) . " 61l26-2M" . ($back + $r + 16) . " 64l14-1' stroke='#D7D9DB' stroke-width='.9' opacity='.8'/></g>";
    }
    if ($cond < 55) {                                            // filler that somebody meant to paint over
        $s .= "<g clip-path='url(#{$id})'><path d='M" . ($front - 34) . " 56l16-4 13 3 1 9-14 4-15-3ZM0 58h30l4 7-6 9H0Z' fill='#77787A'/></g>";
    }
    if ($cond < 45) {
        $s .= "<g clip-path='url(#{$gid})'><path d='M124 26l-3 9 6 5-4 9M121 35l-9 2M127 40l8 1M112 30l-2 9 4 5' stroke='#E4ECEF' stroke-width='.9' fill='none'/></g>";
    }
    if ($cond < 40) {
        $s .= "<path d='M" . ($front - 12) . " 70l16 3-2 3-14-2Z' fill='#C9B037'/><path d='M" . ($front + 2) . " 67l5 8M" . ($front + 7) . " 67l4 8' stroke='#C9B037' stroke-width='2'/>";       // held on with tape
    }
    $s .= '</g>';
    $metal = ['black' => '#2B2C30', 'mesh' => '#B08A4E', 'deep' => '#C9CDD1', 'white' => '#ECE9E0', 'disc' => '#C4C8CC'][$rims] ?? ($black ? '#2B2C30' : '#B9BDC2');
    $style = ['black' => 'five', 'mesh' => 'mesh', 'deep' => 'deep', 'white' => 'ten', 'disc' => 'disc'][$rims] ?? $m['s'];
    $behind = ['carbon' => '#E0B12F', 'discs' => '#D8372F'][$of('brakes', 'stock')] ?? (MCC_MOTORS_MODELS[$car['model']][1] >= 4 || $car['model'] === 'hexr' ? ($car['model'] === 'hexr' ? '#4B8FD6' : '#8F2B27') : '');
    $wall = ['slicks' => '#E8E2D2', 'runflat' => '#5D6066'][$of('tyres', 'stock')] ?? '';
    $spare = $cond < 55;                                         // one of them is the spare
    return $s . motors_wheel_svg($back, $spare ? $r - 1.5 : $r, $spare ? 'steel' : $style, $spare ? '' : $wall, $behind, $spare ? '#4E4A44' : $metal, !$spare) . motors_wheel_svg($front, $r, $style, $wall, $behind, $metal, $cond >= 60) . '</svg>';
}

/** Carbon cloth: a fine cross weave over the roof and the bonnet. */
function motors_weave(float $front): string
{
    $d = '';
    for ($x = -20; $x < 232; $x += 4) {
        $d .= "M{$x} 36l12-18";
    }
    for ($x = (int)$front - 30; $x < 236; $x += 4) {
        $d .= "M{$x} 58l10-15";
    }
    return $d;
}

/** One colour of three in a camouflage that is the same on every car it is put on, as it is on vans. */
function motors_blots(int $layer): string
{
    return ['', 'M10 40l18-8 16 6 6 12-14 8-22-4ZM70 24l24-4 10 9-8 9-20 0ZM86 58l22-7 16 7-5 12-26 4ZM140 34l20 2 8 12-14 8-18-8ZM176 60l20-6 20 8-6 14-26 0Z',
        'M36 60l18-8 12 8-8 12-20 0ZM52 26l12 0 4 12-14 8-8-8ZM112 34l18-6 6 12-10 10-16-4ZM128 66l22-6 10 10-12 12-22-4ZM164 44l18-4 14 8-10 8-20-2Z',
        'M20 52l14 0 4 8-12 8-12-6ZM60 44l16-4 14 6-8 9-18 0ZM98 44l12 2 2 9-14 2-6-6ZM150 50l12-2 10 8-8 8-14-4ZM106 72l14-2 6 8-14 6-10-4ZM198 46l16 4 0 8-14-2Z'][$layer];
}

/** Paint breaking up towards the tail: whole behind the back wheel, a few splinters by the bonnet. */
function motors_shards(float $back, float $front): string
{
    $d = 'M0 0H' . ($back - 8) . 'L' . ($back - 26) . ' 92H0Z';
    foreach ([9, 7.5, 6, 4.5, 3.2, 2] as $i => $w) {
        $x = $back + 2 + $i * ($front - $back) / 7;
        $d .= sprintf('M%.0f 0h%.1fL%.0f 92h-%.1fZ', $x, $w, $x - 18 + $w, $w);
    }
    return $d;
}

/** Headrests and a wheel, seen through clear glass. */
function motors_seats(string $model): string
{
    [$back, $front] = MCC_MOTORS_LINES[$model]['w'];
    $low = ['supercar' => 48, 'hypercar' => 48, 'coupe' => 42, 'van' => 30, 'pickup' => 26, 'suv' => 30, 'limousine' => 30, 'city' => 35][MCC_MOTORS_MODELS[$model][2]] ?? 40;
    $x = round($back + ($front - $back) * .5);
    $rear = in_array(MCC_MOTORS_MODELS[$model][2], ['supercar', 'hypercar', 'van'], true) ? '' : 'M' . ($x - 32) . " {$low}h6l1 5h-1v12h-8v-12h-1Z";
    return "{$rear}M" . ($x + 2) . " {$low}h6l1 5h-1v12h-8v-12h-1ZM" . ($x + 25) . ' ' . ($low + 8) . 'l3-1 3 8-3 1Z';
}

/** A small picture of one choice of glass, wheels or lamps, 44 by 34. */
function motors_look_svg(string $what, string $key, array $car): string
{
    $s = "<svg viewBox='0 0 44 34' width='44' height='34' aria-hidden='true'>";
    if ($what === 'rims') {
        $style = ['black' => 'five', 'mesh' => 'mesh', 'deep' => 'deep', 'white' => 'ten', 'disc' => 'disc'][$key] ?? MCC_MOTORS_LINES[$car['model']]['s'];
        return $s . "<g transform='translate(0 -55)'>" . motors_wheel_svg(22, 14.8, $style, '', '', ['black' => '#2B2C30', 'mesh' => '#B08A4E', 'white' => '#ECE9E0'][$key] ?? '#B9BDC2') . '</g></svg>';
    }
    if ($what === 'tint') {
        [, $glass, $shine] = MCC_MOTORS_TINTS[$key] ?? MCC_MOTORS_TINTS['clear'];
        $pane = 'M3 29L14 8Q16 5 20 5H41V29Z';
        return $s . "<path d='{$pane}' fill='{$glass}'/><path d='{$pane}' fill='#A9C0CA' opacity='" . $shine * .55 . "'/><path d='M27 5H35L22 29H14Z' fill='#DDE9EE' opacity='" . $shine * .8 . "'/><path d='{$pane}' fill='none' stroke='#6B7076' stroke-width='1.6'/></svg>";
    }
    [, $lamp, $tail, $under] = MCC_MOTORS_GLOWS[$key] ?? MCC_MOTORS_GLOWS['stock'];
    return $s . "<path d='M24 8L39 11 42 20 27 17Z' fill='{$lamp}'/><path d='M3 10H15L13 18H2Z' fill='{$tail}'/>" . ($under !== '' ? "<path d='M4 28H40' stroke='{$under}' stroke-width='3.4' stroke-linecap='round'/>" : "<path d='M4 28H40' stroke='#3A3A40' stroke-width='1.6'/>") . '</svg>';
}
