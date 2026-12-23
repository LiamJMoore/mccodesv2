<?php
declare(strict_types=1);

/**
 * LMCodes: the pictures for the showroom, drawn in code: modern cars in profile, large enough to choose a wheel on, the
 * floor they stand on, what is seen from the driver's seat, a road for the test drive, and a number plate.
 *
 * A car is drawn in 520 by 170 with its nose to the right. Its colours are CSS variables on the <svg> (--p the paint,
 * --pd in shadow, --pl in the light, --g the glass), and each set of wheels is a <symbol>, so that js/page/showroom.js
 * can try something on without asking the server.
 */

/** Each shape: outline, panes, door lines, wheels [rear x, front x, radius], sill height, lamp [x, y], tail [x, y], and what is particular to it. */
const MCC_SHOWROOM_SHAPES = [
    'city' => ['M112 130L108 100Q108 80 116 72L132 40Q138 30 154 29L270 29Q298 33 322 72L374 84Q398 91 400 110L401 130Q399 138 388 138H124Q114 138 112 130Z',
        ['M134 70L147 42Q150 37 158 37H206V71Z', 'M213 37H264Q286 41 306 74L213 71Z'], [209, 300], [160, 348, 24], [386, 97], [111, 84], ''],
    'hatch' => ['M72 131L68 104Q67 88 78 78L104 48Q112 40 130 39H262Q300 44 338 77L412 86Q448 92 454 112L456 130Q454 138 442 138H84Q74 138 72 131Z',
        ['M106 76L124 52Q128 47 138 47H200V78Z', 'M208 47H258Q290 52 320 80L208 78Z'], [204, 306], [138, 380, 29], [441, 101], [71, 88], 'spoiler'],
    'van' => ['M50 131L48 38Q48 24 62 23H300Q340 26 374 73L442 88Q468 95 470 112L471 131Q468 138 460 138H58Q51 138 50 131Z',
        ['M288 34H306Q332 38 357 76L288 75Z'], [188, 280, 366], [130, 406, 28], [455, 101], [51, 78], 'van'],
    'pickup' => ['M34 128L32 76L190 77V73L206 33Q210 25 222 25H300Q328 29 354 68L450 76Q484 82 488 100L490 128Q488 136 478 136H44Q35 136 34 128Z',
        ['M202 70L215 39Q218 34 226 34H256V71Z', 'M264 34H298Q318 37 339 71L264 71Z'], [196, 260, 336], [114, 412, 34], [474, 91], [34, 88], 'pickup'],
    'electric' => ['M38 130L34 106Q38 92 60 84Q130 40 226 38Q302 40 368 82L450 96Q484 104 488 118L488 130Q485 138 474 138H50Q40 138 38 130Z',
        ['M112 79Q160 48 222 46V79Z', 'M230 46Q292 48 344 81L230 79Z'], [226, 330], [116, 404, 31], [470, 107], [42, 95], 'bow'],
    'saloon' => ['M34 131L32 104Q33 92 48 88L104 81Q150 45 200 41H262Q306 45 348 78L442 88Q482 94 488 112L490 130Q488 138 476 138H48Q36 138 34 131Z',
        ['M124 79Q160 51 200 48H226V79Z', 'M234 48H260Q298 51 332 81L234 79Z'], [230, 328], [112, 404, 30], [472, 101], [36, 97], ''],
    'coupe' => ['M36 130L33 106Q37 95 58 90L112 82Q160 48 220 45H252Q294 48 340 83L444 92Q482 98 488 114L490 130Q487 138 476 138H50Q38 138 36 130Z',
        ['M138 80Q176 55 222 52H248Q286 55 322 85L146 83Q138 83 138 80Z'], [168, 322], [112, 404, 31], [472, 105], [36, 99], 'long'],
    'estate' => ['M34 131L31 92Q31 78 40 70L66 44Q74 38 90 37L262 38Q306 42 350 77L444 88Q483 94 489 112L491 130Q489 138 477 138H48Q36 138 34 131Z',
        ['M60 73L82 49Q86 45 96 45H142V75Z', 'M150 45H230V77L150 75Z', 'M238 45H260Q298 48 334 80L238 77Z'], [146, 234, 330], [112, 406, 32], [473, 101], [34, 84], 'rails'],
    'suv' => ['M36 128L32 86Q32 68 42 60L68 33Q76 25 96 24H262Q300 27 336 63L442 71Q482 77 488 98L490 126Q488 135 476 135H48Q38 135 36 128Z',
        ['M64 60L84 37Q88 32 98 32H150V61Z', 'M158 32H234V62L158 61Z', 'M242 32H262Q290 36 317 64L242 62Z'], [154, 238, 322], [114, 408, 35], [472, 87], [34, 76], 'rails'],
    'supercar' => ['M36 124L33 104Q40 91 76 86L150 74Q206 55 262 54Q312 57 364 89L456 108Q488 115 492 126L490 134Q486 138 476 138H48Q38 137 36 124Z',
        ['M202 74Q232 61 262 61Q302 65 338 90L218 86Q200 84 202 74Z'], [210, 344], [112, 408, 32], [462, 115], [38, 100], 'intake'],
    'hypercar' => ['M34 124Q31 101 54 91Q112 68 190 60Q240 50 286 55Q334 61 376 90L458 104Q490 111 493 126L489 138H46Q36 137 34 124Z',
        ['M214 72Q246 58 282 62Q326 67 356 92L236 90Q208 88 214 72Z'], [230, 362], [112, 410, 33], [464, 113], [36, 103], 'arc'],
    'limousine' => ['M16 129L13 94Q15 82 32 79L84 73Q108 33 142 27L272 25Q314 29 342 65L476 69Q503 73 505 92L507 129Q505 138 494 138H28Q18 138 16 129Z',
        ['M98 70Q116 38 144 35H176V71Z', 'M184 35H252V72L184 71Z', 'M260 34H272Q302 37 326 68L260 71Z'], [180, 256, 334], [98, 426, 33], [489, 86], [15, 90], 'grille'],
];
/** Cars that are not the shape their class would suggest: the same list, by model. Same order as above. */
const MCC_SHOWROOM_OWN = [
    'gwagen' => ['M46 128L44 32Q44 23 54 22H300Q308 22 312 30L326 62L458 65Q473 67 474 80L476 128L468 136H54Z',
        ['M58 32H122V60H58Z', 'M130 32H214V60H130Z', 'M222 32H294L308 60H222Z'], [126, 218, 312], [118, 408, 35], [463, 82], [46, 84], 'box'],
    'warden' => ['M42 128L40 38Q40 27 52 26H290Q304 26 312 36L330 64L456 69Q474 72 476 86L478 128L468 136H52Z',
        ['M56 62V38Q56 34 62 34H124V61Z', 'M132 34H218V61H132Z', 'M226 34H288Q298 34 303 42L313 62H226Z'], [128, 222, 318], [118, 410, 35], [463, 86], [41, 82], 'box'],
    'sovereign' => ['M36 128L32 84Q32 64 46 56L74 31Q80 26 96 25H268Q300 27 334 60L450 66Q482 70 487 90L490 126Q488 135 476 135H48Q38 135 36 128Z',
        ['M62 56L84 36Q88 33 98 33H150V56Z', 'M156 33H236V56H156Z', 'M242 33H266Q290 35 316 57L242 56Z'], [153, 239, 322], [114, 408, 35], [472, 83], [34, 74], 'float'],
    'rsq8' => ['M36 128L32 88Q33 74 54 66Q120 30 190 26H262Q300 29 338 64L444 72Q483 78 488 98L490 126Q488 135 476 135H48Q38 135 36 128Z',
        ['M94 61Q136 38 190 34H222V63Z', 'M230 34H262Q292 37 320 65L230 63Z'], [226, 325], [114, 408, 36], [472, 88], [34, 82], ''],
    'uragano' => ['M36 126L32 92Q34 80 58 72Q126 34 200 29H256Q304 34 350 72L452 86Q486 93 491 108L492 126Q490 135 478 135H48Q38 135 36 126Z',
        ['M104 67Q144 42 200 37H224V70Z', 'M232 37H256Q298 41 332 74L232 70Z'], [228, 338], [114, 410, 36], [468, 98], [36, 86], 'intake'],
    'carrera' => ['M34 128L32 108Q36 97 56 91Q124 50 214 45H246Q290 49 338 84L432 90Q476 94 486 112L488 130Q486 138 474 138H50Q36 138 34 128Z',
        ['M142 81Q180 55 216 52H242Q282 56 320 86L152 84Q142 84 142 81Z'], [178, 320], [116, 402, 31], [462, 102], [36, 102], 'round'],
    'phantasm' => ['M16 129L13 94Q15 82 32 79L84 73Q108 33 142 27L272 25Q314 29 342 65L476 69Q503 73 505 92L507 129Q505 138 494 138H28Q18 138 16 129Z',
        ['M98 70Q116 38 144 35H176V71Z', 'M184 35H252V72L184 71Z', 'M260 34H272Q302 37 326 68L260 71Z'], [180, 256, 334], [98, 426, 33], [489, 86], [15, 90], 'grille'],
];

/** A set of wheels as a <symbol> two units across, turning about nought. */
function showroom_rim(string $key): string
{
    $spokes = fn (int $n, string $d, string $fill): string => implode('', array_map(fn (int $i): string => "<path d='{$d}' fill='{$fill}' transform='rotate(" . round($i * 360 / $n, 1) . ")'/>", range(0, $n - 1)));
    return match ($key) {
        'five' => "<circle r='1' fill='#1A1B1E'/>" . $spokes(5, 'M-.17 0L-.12-.93H.12L.17 0Z', '#C6CACD') . "<circle r='.94' fill='none' stroke='#C6CACD' stroke-width='.1'/><circle r='.2' fill='#8E9296'/>",
        'split' => "<circle r='1' fill='#1A1B1E'/>" . $spokes(7, 'M-.05 0L-.17-.93H-.07L0-.3L.07-.93H.17L.05 0Z', '#B4B9BE') . "<circle r='.94' fill='none' stroke='#E4E7E9' stroke-width='.09'/><circle r='.16' fill='#5D6166'/>",
        'aero' => "<circle r='1' fill='#A9AEB3'/>" . $spokes(6, 'M.14-.34L.2-.88Q.5-.8.68-.6L.3-.2Z', '#33363A') . "<circle r='.95' fill='none' stroke='#D7DADC' stroke-width='.07'/><circle r='.17' fill='#6B7075'/>",
        'ink' => "<circle r='1' fill='#2A2B2F'/>" . $spokes(10, 'M-.06 0L-.08-.9H.08L.06 0Z', '#0C0C0E') . "<circle r='.95' fill='none' stroke='#0C0C0E' stroke-width='.1'/><circle r='.99' fill='none' stroke='#55585D' stroke-width='.03'/><circle r='.17' fill='#0C0C0E'/>",
        'dish' => "<circle r='1' fill='#D9DCDE'/><circle r='.7' fill='#1A1B1E'/>" . $spokes(5, 'M-.13 0L-.2-.7H.2L.13 0Z', '#EDEFF0') . "<circle r='.71' fill='none' stroke='#8A8E92' stroke-width='.05'/><circle r='.14' fill='#8A8E92'/>",
        'gold' => "<circle r='1' fill='#1A1B1E'/>" . $spokes(12, 'M-.035 0L-.09-.92H-.03L0-.4L.03-.92H.09L.035 0Z', '#D9A93A') . "<circle r='.94' fill='none' stroke='#D9A93A' stroke-width='.1'/><circle r='.17' fill='#8E6A1C'/>",
        default => "<circle r='1' fill='#2A2B2F'/>" . $spokes(9, 'M-.09 0L-.1-.9H.1L.09 0Z', '#8E9398') . "<circle r='.95' fill='none' stroke='#8E9398' stroke-width='.1'/><circle r='.2' fill='#5D6166'/>",
    };
}

/** All the wheels there are, once on a page that lets somebody choose. */
function showroom_rims(): string
{
    $o = '';
    foreach (array_keys(MCC_SHOWROOM_RIMS) as $k) {
        $o .= "<symbol id='rim-{$k}' viewBox='-1 -1 2 2' overflow='visible'>" . showroom_rim($k) . '</symbol>';
    }
    return "<svg class='sr-defs' width='0' height='0' aria-hidden='true'>{$o}</svg>";
}

/** What a finish makes of a colour: [paint, in shadow, in the light]. $own is a colour out of the lock-up's paint shop: [name, #colour]. */
function showroom_tones(string $coat, ?array $own = null): array
{
    [, $hex, $finish] = $own !== null ? [$own[0], $own[1], 'solid'] : (MCC_SHOWROOM_COATS[$coat] ?? MCC_SHOWROOM_COATS['slate']);
    return [$hex, motors_shade($hex, $finish === 'matt' ? -30 : -46), motors_shade($hex, ['solid' => 22, 'metal' => 42, 'matt' => 9, 'pearl' => 55][$finish])];
}

/**
 * A modern car. $look: 'model', 'coat', 'rims', 'extras' (a list), 'plate'. $live: the wheels are looked up on the page
 * (showroom_rims() is on it), so they can be changed there; otherwise they are drawn into the picture.
 */
function showroom_svg(array $look, string $class = 'sr-car', bool $live = false): string
{
    static $n = 0;
    $id = 'sr' . (++$n);
    $model = (string)$look['model'];
    [$maker, $name, $body] = MCC_MODERN_CARS[$model];
    [$out, $panes, $doors, [$rx, $fx, $r], [$lx, $ly], [$tx, $ty], $own] = MCC_SHOWROOM_OWN[$model] ?? MCC_SHOWROOM_SHAPES[$body] ?? MCC_SHOWROOM_SHAPES['saloon'];
    $coat = (string)($look['coat'] ?? 'slate');
    $extras = (array)($look['extras'] ?? []);
    [$p, $pd, $pl] = showroom_tones($coat, $look['paint'] ?? null);
    $colour = $look['paint'][0] ?? MCC_SHOWROOM_COATS[$coat][0] ?? MCC_SHOWROOM_COATS['slate'][0];
    $rim = (string)($look['rims'] ?? 'plain');
    $y = 156 - $r;                                             // the road is at 156
    $sill = $r > 32 ? 135 : 138;
    $wheel = $r * .72;
    $glass = in_array('tint', $extras, true) ? '#0A0C0F' : '#1D2A33';
    $s = "<svg class='{$class}' viewBox='0 0 520 170' role='img' aria-label='" . e("{$maker} {$name}, {$colour}") . "' style='--p:{$p};--pd:{$pd};--pl:{$pl};--g:{$glass}'>"
        . "<defs><clipPath id='{$id}'><path d='{$out}'/></clipPath><clipPath id='{$id}g'><path d='" . implode('', $panes) . "'/></clipPath></defs><ellipse cx='262' cy='157' rx='240' ry='6' fill='#000' opacity='.55'/>"
        . "<g class='x-glow'" . (in_array('glow', $extras, true) ? '' : " display='none'") . "><ellipse cx='262' cy='155' rx='190' ry='9' fill='#7C5CFF' opacity='.55'/><ellipse cx='262' cy='153' rx='130' ry='4' fill='#CFC2FF' opacity='.6'/></g>";
    // what stands behind the body: a rack, a snorkel, a spoiler, the spare
    if ($own === 'rails') {
        $s .= $body === 'suv' ? "<path d='M92 25Q96 18 104 18H240Q248 18 254 25' fill='none' stroke='#15161A' stroke-width='4'/>" : "<path d='M92 38Q96 31 104 31H236Q246 31 252 38' fill='none' stroke='#A9AEB3' stroke-width='3'/>";
    } elseif ($own === 'van') {
        $s .= "<path d='M70 16H262M78 23V13M118 23V13M158 23V13M198 23V13M238 23V13' stroke='#8A8E92' stroke-width='3'/>";
    } elseif ($own === 'box') {
        $s .= "<path d='M28 64H46V108H28Z' fill='#15161A'/><path d='M31 68H42V104H31Z' fill='var(--pd)'/>" . ($model === 'warden' ? "<path d='M64 18H284M70 26V17M124 26V17M178 26V17M232 26V17M280 26V17' stroke='#26272C' stroke-width='4'/>" : '');
    } elseif ($own === 'pickup') {
        $s .= "<path d='M350 66V26Q350 20 358 20H366V28H358V68Z' fill='#15161A'/><path d='M196 74Q188 44 168 42H60' fill='none' stroke='#15161A' stroke-width='6'/><path d='M66 76V44M118 76V43' stroke='#15161A' stroke-width='5'/>";
    } elseif ($own === 'spoiler') {
        $s .= "<path d='M86 40L128 36L132 45L92 49Z' fill='var(--pd)'/>";
    }
    if ($model === 'type4' || $model === 'roninr') {
        $s .= "<path d='M58 88V66M86 84V64' stroke='#15161A' stroke-width='5'/><path d='M36 60H104L98 69H38Z' fill='var(--pd)'/>";
    }
    [$bx, $by] = ['suv' => [0, -5], 'estate' => [0, 7], 'hatch' => [26, 16]][$body] ?? [0, 0];
    $s .= "<path class='x-box' transform='translate({$bx} {$by})' d='M96 24V12Q98 4 112 4H214Q236 5 244 17V24Z' fill='#1B1C20'" . (in_array('box', $extras, true) ? '' : " display='none'") . '/>';
    // the body: one coat, the light along its shoulder, the dark along its sill
    $s .= "<path d='{$out}' fill='var(--p)'/><g clip-path='url(#{$id})'><path d='M0 " . ($ly + 12) . 'Q260 ' . ($ly + 2) . " 520 " . ($ly + 16) . "V170H0Z' fill='var(--pd)' opacity='.62'/><path d='M0 126H520V170H0Z' fill='#0E0F12' opacity='.72'/>"
        . "<path d='M20 " . ($ly - 2) . 'Q260 ' . ($ly - 15) . ' 500 ' . ($ly + 1) . "L500 " . ($ly + 5) . 'Q260 ' . ($ly - 9) . ' 20 ' . ($ly + 3) . "Z' fill='var(--pl)' opacity='.9'/><path d='M70 0H300V40Q180 30 70 44Z' fill='var(--pl)' opacity='.35'/>";
    if ($own === 'float' || $model === 'minx') {               // a roof of another colour
        $s .= $model === 'minx' ? "<path d='M60 0H350V46H100Z' fill='#EDEAE2'/>" : "<path d='M40 0H350V57H40Z' fill='#0F1013'/>";
    }
    if ($model === 'veloce') {                                 // two colours that meet along a curve
        $s .= "<path d='M0 0H222Q178 84 224 170H0Z' fill='#101217' opacity='.86'/>";
    }
    if ($model === 'hexgti') {
        $s .= "<path d='M426 96H470V99H426Z' fill='#C0312B'/>";
    }
    $s .= '</g>';
    foreach ($panes as $d) {
        $s .= "<path class='x-glass' d='{$d}' fill='var(--g)'" . (in_array($model, ['sternc', 'sovereign', 'phantasm', 'adler3'], true) ? " stroke='#C9CDD1' stroke-width='1.6'" : '') . '/>';
    }
    $s .= "<g opacity='.2' fill='#DCE8EE' clip-path='url(#{$id}g)'>" . "<path d='" . match ($own) { 'box' => 'M250 32H268L254 60H236ZM150 32H168L154 60H136Z', 'van' => 'M304 36L322 42L306 74H292Z', default => 'M262 40L280 40L252 94H232ZM182 40L198 40L168 94H150Z' } . "'/></g>";
    foreach ($doors as $i => $x) {
        $from = $own === 'box' || $own === 'van' ? 62 : $ly - 18;
        $s .= "<path d='M{$x} {$from}Q" . ($x + ($i === count($doors) - 1 ? 5 : 2)) . " {$ly} {$x} " . ($sill - 6) . "' fill='none' stroke='#000' stroke-opacity='.45' stroke-width='1.6'/>" . ($i > 0 || count($doors) < 2 || $own === 'long' || $own === 'round' ? "<path d='M" . ($x - 74 + ($i ? 0 : 40)) . ' ' . ($ly - 3) . "h15' stroke='var(--pl)' stroke-width='3' stroke-linecap='round'/>" : '');
    }
    // particulars
    $s .= in_array($own, ['grille', 'pickup', 'box'], true) ? '<g>' : "<g clip-path='url(#{$id})'>";
    $s .= match ($own) {
        'intake' => $model === 'uragano' ? "<path d='M438 104L486 110L484 122L450 120Z' fill='#0C0D10'/><path d='M150 106L204 100L186 118Z' fill='#0C0D10' opacity='.75'/>" : "<path d='M150 98L212 92L190 122L160 124Z' fill='#0C0D10'/><path d='M118 78L176 70L170 76L122 84Z' fill='#0C0D10'/><path d='M428 122L484 126L480 135H440Z' fill='#0C0D10'/>",
        'arc' => "<path d='M356 92Q300 50 246 56Q186 64 190 108Q194 130 224 136' fill='none' stroke='#D5D9DC' stroke-width='4'/><path d='M440 120Q470 116 486 124L482 134H446Z' fill='#0C0D10'/>",
        'grille' => "<path d='M492 74H506V126H492Z' fill='#D5D9DC'/><path d='M495 78V122M499 78V122M503 78V122' stroke='#55585D' stroke-width='1.4'/><path d='M494 73Q496 62 504 58Q500 66 502 73Z' fill='#E9EBEC'/><path d='M330 66L476 70L334 73Z' fill='#D5D9DC'/>",
        'pickup' => "<path d='M34 84H188' stroke='#15161A' stroke-width='5'/><path d='M478 102H492V124H478Z' fill='#15161A'/>",
        'van' => "<path d='M72 78H270' stroke='#000' stroke-opacity='.4' stroke-width='3'/><path d='M96 96h62M96 105h40' stroke='#E9EBEC' stroke-opacity='.75' stroke-width='4'/>",
        'box' => "<path d='M50 112H320M334 112H470' stroke='#0E0F12' stroke-width='6'/><path d='M452 64V58H462V65' fill='#D9822B'/>",
        'bow' => "<path d='M452 99Q474 102 484 110' stroke='#EAF6FF' stroke-width='3.4' stroke-linecap='round' fill='none'/>",
        default => "<path d='M" . ($lx - 4) . ' ' . ($ly + 13) . "h30v13h-34Z' fill='#0C0D10'/>",
    };
    $s .= "</g><g clip-path='url(#{$id})'><path class='x-line' d='M0 " . ($sill - 14) . "H520' stroke='#E3B53A' stroke-width='2.4'" . (in_array('line', $extras, true) ? '' : " display='none'") . '/></g>';
    // wheels in their arches
    foreach ([$rx, $fx] as $x) {
        $s .= "<circle cx='{$x}' cy='{$y}' r='" . ($r + 5) . "' fill='#08090B'/><circle cx='{$x}' cy='{$y}' r='{$r}' fill='#141518'/><circle cx='{$x}' cy='{$y}' r='" . ($r - 2) . "' fill='none' stroke='#2B2D31' stroke-width='1.6'/>"
            . "<svg class='x-rim' x='" . ($x - $wheel) . "' y='" . ($y - $wheel) . "' width='" . ($wheel * 2) . "' height='" . ($wheel * 2) . "' viewBox='-1 -1 2 2' overflow='visible'>" . ($live ? "<use href='#rim-{$rim}' x='-1' y='-1' width='2' height='2'/>" : showroom_rim($rim)) . '</svg>';
    }
    // lamps, front and back, and a mirror
    $round = in_array($own, ['round', 'box'], true) || $model === 'minx';
    $s .= $round ? "<circle cx='{$lx}' cy='{$ly}' r='8.5' fill='#0C0D10'/><circle cx='{$lx}' cy='{$ly}' r='6.6' fill='#F4F8FA'/><circle cx='{$lx}' cy='{$ly}' r='3.4' fill='#BFD6E2'/>"
        : "<path d='M" . ($lx - 24) . ' ' . ($ly - 6) . 'L' . ($lx + 9) . ' ' . ($ly - 1) . 'L' . ($lx + 11) . ' ' . ($ly + 6) . 'L' . ($lx - 14) . ' ' . ($ly + 1) . "Z' fill='#0C0D10'/><path d='M" . ($lx - 19) . ' ' . ($ly - 4) . 'L' . ($lx + 9) . ' ' . ($ly + 1) . 'L' . ($lx + 10) . ' ' . ($ly + 4) . "' fill='none' stroke='#F4F8FA' stroke-width='2.6' stroke-linecap='round'/>";
    $s .= "<path d='M{$tx} " . ($ty - 3) . "h" . ($own === 'box' || $own === 'van' || $own === 'pickup' ? "7v20h-7" : "26l-5 7h-20") . "Z' fill='#C42B2B'/><path d='M" . ($tx + 1) . ' ' . $ty . "h" . ($own === 'box' || $own === 'van' || $own === 'pickup' ? '3v12' : '17') . "' stroke='#FF7A6E' stroke-width='1.6' fill='none'/>";
    $my = $ly - ($own === 'box' || $own === 'float' ? 24 : 21);
    return $s . "<path d='M" . (end($doors) - 14) . " {$my}h13q4 0 4 5v4h-14q-5-1-3-9Z' fill='var(--pd)'/></svg>";
}

/** Any car somebody owns, old or new, as it should be seen: [svg, name]. $car is a row of v4_motor_cars, with the showroom's own columns if it has any. */
function showroom_any(array $car, string $class = 'sr-car'): string
{
    $look = showroom_look($car);
    if (isset(MCC_MOTORS_MODELS[$car['model']], MCC_MODERN_CARS[$car['model']]) && ($car['trim'] ?? 'plain') !== 'plain') {
        return motors_car_svg($car, $class . ' old');          // wrapped since, in the lock-up, which has the drawings of that
    }
    return isset(MCC_MODERN_CARS[$car['model']]) ? showroom_svg($look, $class) : (isset(MCC_MOTORS_MODELS[$car['model']]) ? motors_car_svg($car, $class . ' old') : '');
}

/** A number plate: white in front, yellow behind. */
function showroom_plate(string $text, bool $rear = false): string
{
    return $text === '' ? '' : "<b class='sr-plate" . ($rear ? ' rear' : '') . "'>" . e($text) . '</b>';
}

/** The glass wall of the showroom at night, 1200 by 420: the ring road going past behind it, the lamps above, and the floor. $n picks whose windows are lit. */
function showroom_hall(int $n): string
{
    $r = art_random($n * 17 + 5);
    $s = "<svg class='sr-hall' viewBox='0 0 1200 420' preserveAspectRatio='xMidYMax slice' aria-hidden='true'><path d='M0 0H1200V420H0Z' fill='#0C0F17'/>";
    for ($x = 0; $x < 1200; $x += $w + 8) {                    // the city, over the road
        $w = $r(46, 104);
        $h = $r(60, 172);
        $s .= "<path d='M{$x} " . (232 - $h) . "h{$w}V232h-{$w}Z' fill='" . ($r(0, 1) ? '#141926' : '#181E2D') . "'/>";
        $lit = '';
        for ($i = 0; $i < 5; $i++) {
            $lit .= 'M' . ($x + 7 + 9 * $r(0, intdiv($w - 16, 9))) . ' ' . (240 - $h + 13 * $r(0, max(0, intdiv($h - 24, 13)))) . 'h4v6h-4Z';
        }
        $s .= "<path d='{$lit}' fill='" . ['#F2C04A', '#BFD6E2', '#E79A4A'][$r(0, 2)] . "' opacity='.7'/>";
    }
    $s .= "<path d='M0 226H1200V252H0Z' fill='#1D2230'/>";
    for ($i = 0; $i < 9; $i++) {                               // tail lamps one way, headlamps the other
        $x = $r(0, 1100);
        $s .= "<path d='M{$x} " . ($i % 2 ? 233 : 244) . 'h' . $r(26, 90) . "' stroke='" . ($i % 2 ? '#C43B33' : '#F4E6C0') . "' stroke-width='2.4' opacity='.8'/>";
    }
    $s .= "<path d='M0 252H1200V300H0Z' fill='#12151E'/>";
    for ($x = 0; $x <= 1200; $x += 150) {                      // the frame the glass is in
        $s .= "<path d='M" . ($x - 3) . " 36h6v264h-6Z' fill='#07080B'/>";
    }
    $s .= "<path d='M210 36L280 300H330L260 36ZM820 36L890 300H908L838 36Z' fill='#DCE8EE' opacity='.05'/><path d='M0 0H1200V38H0Z' fill='#07080B'/>";
    for ($x = 100; $x < 1200; $x += 200) {
        $s .= "<path d='M" . ($x - 34) . " 38h68v7h-68Z' fill='#FBF3DE'/><path d='M" . ($x - 34) . ' 45L' . ($x - 130) . ' 420H' . ($x + 130) . 'L' . ($x + 34) . " 45Z' fill='#FBF3DE' opacity='.045'/>";
    }
    return $s . "<path d='M0 300H1200V420H0Z' fill='#1B1C22'/><path d='M0 300H1200V304H0Z' fill='#34363F'/><path d='M0 420L190 300M240 420L330 300M480 420L470 300M720 420L610 300M960 420L750 300M1200 420L890 300M1440 420L1030 300M0 338H1200' stroke='#24262E' stroke-width='2'/></svg>";
}

/** From the driver's seat, 640 by 330: the wheel, the screens, and through the glass either the showroom or the road ($road: 0 to 9, which stretch of it). */
function showroom_inside(array $look, int $road = -1): string
{
    static $n = 0;
    $id = 'si' . (++$n);
    [, , $body, $class] = MCC_MODERN_CARS[$look['model']];
    [, , $hide, $stitch] = MCC_SHOWROOM_SEATS[$look['seats'] ?? 'cloth'] ?? MCC_SHOWROOM_SEATS['cloth'];
    [$p] = showroom_tones((string)($look['coat'] ?? 'slate'), $look['paint'] ?? null);
    $extras = (array)($look['extras'] ?? []);
    $dark = motors_shade($hide, -45);
    $s = "<svg class='sr-in' viewBox='0 0 640 330' preserveAspectRatio='xMidYMid slice' role='img' aria-label='" . ($road < 0 ? 'From the driver&rsquo;s seat, in the showroom' : 'The road through the windscreen') . "' style='--p:{$p};--h:{$hide};--hd:{$dark};--s:{$stitch}'><defs><clipPath id='{$id}'><path d='M70 164Q86 36 116 26Q320 8 524 26Q554 36 570 164Q320 140 70 164Z'/></clipPath></defs><g transform='translate(640)scale(-1 1)'><path d='M0 0H640V330H0Z' fill='#0B0C0F'/><g clip-path='url(#{$id})'>";      // drawn from the left and turned over: the wheel is on the right here
    if ($road < 0) {
        $s .= "<path d='M0 0H640V120H0Z' fill='#141926'/><path d='M0 104H640V180H0Z' fill='#24262E'/><path d='M112 0V110M216 0V108M320 0V108M424 0V108M528 0V110' stroke='#07080B' stroke-width='5'/><path d='M150 28h60v6h-60ZM290 26h60v6h-60ZM430 28h60v6h-60Z' fill='#FBF3DE'/><path d='M136 60h9v12h-9ZM168 44h9v12h-9ZM244 70h9v12h-9ZM372 52h9v12h-9ZM470 66h9v12h-9ZM500 44h9v12h-9Z' fill='#F2C04A' opacity='.7'/>"
            . "<path d='M392 132V92Q392 78 404 78Q416 78 416 92V132Z' fill='#1F3A4A'/><circle cx='404' cy='66' r='10' fill='#B98563'/><path d='M396 88L412 96' stroke='#EDE6D4' stroke-width='3'/>";      // somebody waiting with a folder
    } else {
        $r = art_random(40 + $road);
        $wet = $road % 3 === 1;
        $s .= "<path d='M0 0H640V110H0Z' fill='" . ['#1A2136', '#232737', '#16202E'][$road % 3] . "'/>";
        for ($x = 60; $x < 590; $x += $w + 4) {
            $w = $r(24, 60);
            $h = $r(14, 62);
            $s .= "<path d='M{$x} " . (104 - $h) . "h{$w}V108h-{$w}Z' fill='#0E1320'/><path d='M" . ($x + 6) . ' ' . (110 - $h) . "h4v5h-4ZM" . ($x + $w - 11) . ' ' . (106 - intdiv($h, 2)) . "h4v5h-4Z' fill='#F2C04A' opacity='.75'/>";
        }
        $bend = ($road % 5 - 2) * 34;
        $s .= "<path d='M0 104H640V190H0Z' fill='#12151B'/><path d='M" . (314 + $bend) . ' 104H' . (330 + $bend) . "L560 190H60Z' fill='#2B2D33'/><path d='M" . (321 + $bend) . ' 106L300 190H316L' . (323 + $bend) . " 106Z' fill='#E9E2CC' opacity='.8'/>";
        for ($i = 0; $i < 4; $i++) {                           // lamp posts, nearer and nearer
            $d = 1 - $i / 4;
            foreach ([-1, 1] as $side) {
                $x = 322 + $bend * $d + $side * (24 + 260 * (1 - $d) ** 1.3);
                $s .= sprintf("<path d='M%.0f %.0fV%.0f' stroke='#5A5E68' stroke-width='%.1f'/><circle cx='%.0f' cy='%.0f' r='%.1f' fill='#FFC46A'/>", $x, 112 + 40 * (1 - $d), 92 - 74 * (1 - $d), 1 + 3 * (1 - $d), $x - $side * 6 * (1.2 - $d), 92 - 74 * (1 - $d), 1.6 + 4 * (1 - $d));
            }
        }
        $s .= "<path d='M" . (296 + $bend) . " 118h22v13h-22Z' fill='#090A0D'/><path d='M" . (298 + $bend) . " 122h5v4h-5ZM" . (311 + $bend) . " 122h5v4h-5Z' fill='#FF4C40'/>" . ($wet ? "<path d='M150 40l-7 22M240 60l-6 20M360 36l-7 22M430 70l-6 20M500 44l-7 22M196 96l-5 16M300 90l-5 16' stroke='#BFD6E2' stroke-width='1.6' opacity='.6'/>" : '');
    }
    $s .= "</g><path d='M70 164Q86 36 116 26Q320 8 524 26Q554 36 570 164' fill='none' stroke='#17181C' stroke-width='14'/>";
    $s .= "<g class='x-stars'" . (in_array('stars', $extras, true) ? '' : " display='none'") . "><path d='M0 0H640V18Q320 0 0 18Z' fill='#0B0D16'/><path d='M40 8h1M96 13h1M150 6h1M212 10h1M268 4h1M330 8h1M392 5h1M448 11h1M506 6h1M560 12h1M604 7h1M120 4h1M360 3h1M480 3h1' stroke='#EAF2FF' stroke-width='2.6' stroke-linecap='round'/></g>";
    // a line of the bonnet, the dashboard, its stitching, and the seat at the edge of the eye
    $s .= "<path d='M190 158Q330 132 450 158Q330 146 190 158Z' fill='var(--p)'/><path d='M0 176Q120 146 320 146Q520 146 640 176V330H0Z' fill='#17181C'/><path d='M0 214Q320 186 640 214V252Q320 226 0 252Z' fill='var(--h)'/><path d='M0 219Q320 191 640 219' fill='none' stroke='var(--s)' stroke-width='1.6' stroke-dasharray='6 4'/><path d='M0 330V262Q46 256 62 330Z' fill='var(--h)'/><path d='M640 330V256Q560 250 548 330Z' fill='var(--h)'/><path d='M572 330Q584 276 640 272' fill='none' stroke='var(--s)' stroke-width='1.6' stroke-dasharray='6 4'/>";
    $s .= "<path class='x-tartan'" . (($look['seats'] ?? '') === 'tartan' ? '' : " display='none'") . " d='M0 282L52 296M0 304L58 320M18 262L26 330M40 268L50 330M640 280L556 300M640 304L550 322M606 262L596 330M626 260L620 330' stroke='#B33A32' stroke-width='3' opacity='.8'/>";
    if ($body === 'electric') {                                // one enormous television
        $s .= "<path d='M300 152H484Q492 152 492 160V256Q492 264 484 264H300Q292 264 292 256V160Q292 152 300 152Z' fill='#07080B'/><path d='M300 160H484V256H300Z' fill='#10202B'/><path d='M300 226L352 206L396 222L440 188L484 198' stroke='#5AA9D6' stroke-width='5' fill='none'/><circle cx='396' cy='222' r='6' fill='#E3B53A'/><path d='M310 172h54M310 184h34' stroke='#8FA6AE' stroke-width='4'/>";
    } else {
        $s .= "<path d='M348 156H458Q464 156 464 162V200Q464 206 458 206H348Q342 206 342 200V162Q342 156 348 156Z' fill='#07080B'/><path d='M349 162H457V200H349Z' fill='#18222B'/><path d='M356 190L384 178L410 188L450 170' stroke='#5AA9D6' stroke-width='3' fill='none'/><path d='M352 226h22M386 226h22M420 226h22' stroke='#0C0D10' stroke-width='9' stroke-linecap='round'/>" . ($class === 5 ? "<circle cx='403' cy='254' r='15' fill='#8E2320'/><circle cx='403' cy='254' r='11' fill='#C9352F'/><path d='M403 247v8' stroke='#FBE3E1' stroke-width='3' stroke-linecap='round'/>" : '');
    }
    $sharp = $class >= 4 && $body !== 'suv' && $body !== 'limousine';
    // the dials, and the wheel in front of them
    $s .= $class <= 1 ? "<circle cx='172' cy='182' r='25' fill='#07080B'/><circle cx='224' cy='182' r='25' fill='#07080B'/><circle cx='172' cy='182' r='21' fill='none' stroke='#C6CACD' stroke-width='2' stroke-dasharray='3 4'/><circle cx='224' cy='182' r='21' fill='none' stroke='#C6CACD' stroke-width='2' stroke-dasharray='3 4'/><path d='M172 182L160 170M224 182L214 194' stroke='#EF6A62' stroke-width='3'/>"
        : "<path d='M132 160H264Q270 160 268 168L262 204H134L128 168Q126 160 132 160Z' fill='#07080B'/><circle cx='166' cy='184' r='17' fill='none' stroke='#5AA9D6' stroke-width='4' stroke-dasharray='70 40'/><circle cx='230' cy='184' r='17' fill='none' stroke='#EF6A62' stroke-width='4' stroke-dasharray='54 60'/><path d='M190 178h16M192 187h12' stroke='#EDE6D4' stroke-width='3'/>";
    $s .= "<path d='" . ($sharp ? 'M116 252Q116 176 198 176Q280 176 280 252Q280 300 250 312H146Q116 300 116 252Z' : 'M112 262A86 86 0 1 0 284 262A86 86 0 1 0 112 262Z') . "' fill='none' stroke='#0A0B0D' stroke-width='19'/><path d='" . ($sharp ? 'M116 252Q116 176 198 176Q280 176 280 252Q280 300 250 312H146Q116 300 116 252Z' : 'M112 262A86 86 0 1 0 284 262A86 86 0 1 0 112 262Z') . "' fill='none' stroke='var(--hd)' stroke-width='12'/><path d='M120 250H168V272H120ZM228 250H276V272H228ZM186 284H210V322H186Z' fill='#0A0B0D'/><path d='M160 240H236Q242 240 240 250L230 286Q228 292 222 292H174Q168 292 166 286L156 250Q154 240 160 240Z' fill='#1F2024'/><circle cx='198' cy='262' r='9' fill='#8E9296'/><path d='M130 261h22M244 261h22' stroke='#8E9296' stroke-width='3' stroke-linecap='round'/>";
    return $s . '</g></svg>';
}
