<?php
declare(strict_types=1);

/**
 * LMCodes: what a tender is for, drawn, 480 by 200, in inline SVG: the thing itself going up behind its scaffolding, as far as
 * the work has got, in a street that depends on its number. And the notice board the page opens with. Uses the fa_ helpers of FirmArt.php.
 */
const MCC_TENDER_LOOKS = [       // the seven clerks, as engine/Person.php wants them; the rest of the face comes from the number
    'city' => [71, ['age' => 'worn', 'specs' => 'half', 'hair' => 'bun', 'tint' => 'steel', 'beard' => 'none', 'paint' => 'none', 'mouth' => 'thin', 'brow' => 'thin', 'light' => 'window', 'wear' => ['coat' => 'cardigan_green']]],
    'union' => [72, ['age' => 'grown', 'build' => 'heavy', 'shape' => 'square', 'hair' => 'rolls', 'beard' => 'none', 'paint' => 'none', 'specs' => 'none', 'light' => 'harbour', 'wear' => ['coat' => 'pea_navy', 'hat' => 'scarf_red']]],
    'press' => [73, ['age' => 'grown', 'build' => 'slim', 'shape' => 'long', 'hair' => 'shag', 'beard' => 'stubble', 'paint' => 'none', 'specs' => 'none', 'light' => 'lamp', 'wear' => ['coat' => 'braces', 'shirt' => 'tie_red']]],
    'old' => [74, ['age' => 'old', 'shape' => 'long', 'hair' => 'waves', 'tint' => 'white', 'beard' => 'none', 'paint' => 'plum', 'specs' => 'none', 'air' => 'chin', 'light' => 'smoke', 'wear' => ['coat' => 'dress_black', 'hat' => 'pillbox_black']]],
    'law' => [75, ['age' => 'worn', 'build' => 'broad', 'shape' => 'wide', 'hair' => 'crop', 'beard' => 'walrus', 'paint' => 'none', 'specs' => 'none', 'light' => 'blinds', 'wear' => ['coat' => 'suit_navy', 'shirt' => 'tie_black']]],
    'money' => [76, ['age' => 'worn', 'build' => 'slim', 'shape' => 'sharp', 'hair' => 'slick', 'tint' => 'steel', 'beard' => 'pencil', 'paint' => 'none', 'specs' => 'monocle', 'mouth' => 'smirk', 'light' => 'window', 'wear' => ['coat' => 'pin_black', 'shirt' => 'cravat_wine']]],
    'street' => [77, ['age' => 'old', 'build' => 'heavy', 'shape' => 'round', 'hair' => 'cloud', 'beard' => 'none', 'paint' => 'none', 'specs' => 'none', 'mouth' => 'smile', 'light' => 'dawn', 'wear' => ['coat' => 'vest_brown', 'hat' => 'scarf_red', 'shirt' => 'collarless']]],
];

function tender_face(string $client, int $size): string
{
    static $code = [];
    if (!isset($code[$client])) {
        [$id, $look] = MCC_TENDER_LOOKS[$client];
        $code[$client] = person_encode(person_clean($look, person_from($id)));
    }
    return "<img class='face' src='art.php?k=try&amp;c={$code[$client]}&amp;v=" . MCC_PERSON_ART . "' width='{$size}' height='{$size}' alt='' loading='lazy' />";
}

/** The thing itself, standing on y = 160 around x = 240. $c is its colour, $d the shade, $l what is lit. */
function tender_shape(string $icon, string $c, string $d, string $l): string
{
    return match ($icon) {
        'pot' => fa_p('M170 92H310L298 150Q296 160 284 160H196Q184 160 182 150z', $c) . fa_r(160, 84, 160, 12, $d) . fa_l('M160 100h-14v22h18M320 100h14v22h-18', $d, 7) . fa_l('M200 74q-10 -12 0 -24t0 -24M240 70q-10 -12 0 -24t0 -24M280 74q-10 -12 0 -24t0 -24', '#C9CDC6', 5, " opacity='.4'") . fa_man(120, 160, '#51303A') . fa_man(360, 160, '#2B3A3C') . fa_man(382, 160, '#3A2A24'),
        'hut' => fa_r(176, 72, 128, 88, $c) . fa_p('M162 72L240 34L318 72z', $d) . fa_r(192, 92, 60, 34, $l) . fa_r(188, 126, 68, 7, $d) . fa_r(266, 96, 26, 64, $d) . fa_l('M340 160V70q0 -12 14 -12', '#0E0E12', 5) . fa_c(356, 62, 7, $l),
        'tents' => fa_p('M60 160L76 98L130 62L184 98L200 160z', $c) . fa_p('M96 160L110 90L130 62L150 90L164 160z', '#D9D0B8') . fa_p('M190 160L208 84L270 36L332 84L350 160z', $d) . fa_p('M236 160L250 74L270 36L290 74L304 160z', '#D9D0B8') . fa_p('M340 160L354 106L392 78L430 106L444 160z', $c) . fa_p('M374 160L382 100L392 78L402 100L410 160z', '#D9D0B8') . fa_p('M270 36V16l18 7l-18 7z', $l) . fa_p('M262 160V130H278V160z', '#17171B'),
        'papers' => implode('', array_map(fn (int $i): string => fa_r(120 + ($i % 4) * 62, 132 - intdiv($i, 4) * 32 + 0, 56, 28, $i % 3 ? '#D9D2BE' : '#BDB49C') . fa_r(144 + ($i % 4) * 62, 132 - intdiv($i, 4) * 32, 7, 28, $c), range(0, 9))) . fa_man(400, 160, '#22252F'),
        'stand' => fa_p('M60 160V96L420 56V160z', $c) . fa_l('M60 116L420 82M60 136L420 112', $d, 6) . fa_p('M50 84L430 36V48L50 96z', $d) . fa_l('M110 90V160M210 78V160M310 66V160', '#17171B', 5) . fa_l('M84 126h330', $l, 5, " stroke-dasharray='3 12'"),
        'flags' => fa_l('M60 160V30M200 160V30M340 160V30M440 160V44', '#8B877C', 5) . fa_l('M60 40Q130 78 200 40T340 40T440 52', '#8B877C', 2) . implode('', array_map(fn (int $x): string => fa_p("M{$x} " . (44 + abs(($x + 10) % 140 - 70) * -0.2 + 14) . 'h22l-11 26z', $x % 3 === 0 ? $c : ($x % 3 === 1 ? $l : '#D9D0B8')), range(72, 420, 25))) . fa_man(130, 160) . fa_man(266, 160, '#51303A') . fa_man(290, 160, '#2B3A3C'),
        'coats' => fa_l('M90 60H390M104 60V160M376 60V160', '#8B877C', 6) . implode('', array_map(fn (int $x): string => fa_p("M{$x} 70l-20 10l4 68h32l4 -68z", $c) . fa_p("M{$x} 70v78h16l4 -68z", $d) . fa_c($x, 96, 2, $l) . fa_c($x, 112, 2, $l) . fa_l("M{$x} 70v-8", '#8B877C', 2), range(134, 350, 43))),
        'van' => fa_p('M112 142V66Q112 58 120 58H292V142z', $c) . fa_p('M300 142V80H344L372 112H380V142z', $c) . fa_p('M312 90H338L358 114H312z', '#A9BDBE') . fa_r(112, 118, 268, 8, $l) . fa_p('M194 74h16v14h14v16h-14v14h-16v-14h-14v-16h14z', '#E6DFCB') . fa_c(160, 144, 18, '#0D0D10') . fa_c(160, 144, 7, '#8B877C') . fa_c(338, 144, 18, '#0D0D10') . fa_c(338, 144, 7, '#8B877C') . fa_r(326, 70, 14, 10, $l),
        'stage' => fa_r(110, 26, 260, 134, $c) . fa_r(130, 46, 220, 100, '#0F1014') . fa_p('M130 46H240Q232 100 160 146H130z', '#7C2A2A') . fa_p('M350 46H240Q248 100 320 146H350z', '#7C2A2A') . fa_p('M196 146L228 46H252L284 146z', '#E9D9A6', " opacity='.16'") . fa_man(240, 146, '#D9D0B8') . fa_r(110, 146, 260, 14, $d) . fa_l('M134 38H350', $l, 5, " stroke-dasharray='2 11' stroke-linecap='round'"),
        'coal' => fa_p('M70 160L120 96L160 112L206 62L262 104L300 82L360 160z', '#24252B') . fa_p('M120 96L160 112L140 160H96zM206 62L262 104L230 160H190z', '#3A3C44') . fa_l('M330 44L396 160M330 44L300 60', $c, 8) . fa_p('M282 56h28l-4 22h-20z', $d) . fa_man(400, 160, '#3A2A24') . fa_c(180, 134, 3, $l) . fa_c(252, 126, 3, $l),
        'bridge' => fa_r(0, 146, 480, 54, '#16303A') . fa_r(0, 104, 480, 14, $c) . fa_r(120, 24, 18, 136, $d) . fa_r(342, 24, 18, 136, $d) . fa_l('M0 70Q80 98 129 28Q240 130 351 28Q400 98 480 70', $c, 5) . fa_l('M40 80V104M80 76V104M170 72V104M205 88V104M240 94V104M275 88V104M310 72V104M400 76V104M440 80V104', $c, 3) . fa_c(129, 20, 5, $l) . fa_c(351, 20, 5, $l) . fa_l('M10 170q14 -7 28 0t28 0t28 0t28 0M250 180q14 -7 28 0t28 0t28 0t28 0', '#2F5560', 3),
        'wall' => fa_r(40, 74, 400, 86, $c) . fa_l('M40 96H440M40 118H440M40 140H440M80 74V96M140 74V96M200 74V96M260 74V96M320 74V96M380 74V96M110 96V118M170 96V118M230 96V118M290 96V118M350 96V118M80 118V140M140 118V140M200 118V140M260 118V140M320 118V140M380 118V140', $d, 3) . fa_p('M40 74V60h24v14zM100 74V60h24v14zM160 74V60h24v14zM220 74V60h24v14zM280 74V60h24v14zM340 74V60h24v14zM400 74V60h24v14z', $c) . fa_c(112, 52, 5, $l) . fa_c(352, 52, 5, $l),
        'ship' => fa_r(0, 138, 480, 62, '#16303A') . fa_p('M60 124H420L388 160H98z', $c) . fa_r(300, 78, 76, 46, '#CFC8B4') . fa_r(326, 44, 24, 34, $d) . fa_r(326, 44, 24, 8, $l) . fa_l('M150 124V50M150 60L240 104M240 124V58', '#8B877C', 5) . fa_r(120, 104, 60, 20, $d) . fa_r(196, 108, 60, 16, $d) . fa_p('M312 90h8v8h-8zM332 90h8v8h-8zM352 90h8v8h-8z', $l) . fa_l('M20 176q14 -7 28 0t28 0t28 0M300 184q14 -7 28 0t28 0t28 0', '#2F5560', 3),
        'hall' => fa_p('M70 84Q240 -14 410 84z', $d) . fa_r(80, 84, 320, 76, $c) . fa_p('M100 160V114Q100 100 114 100T128 114V160zM148 160V114Q148 100 162 100T176 114V160zM304 160V114Q304 100 318 100T332 114V160zM352 160V114Q352 100 366 100T380 114V160z', $l) . fa_p('M206 160V112Q206 90 240 90T274 112V160z', '#17171B') . fa_l('M100 72Q240 0 380 72', $c, 3),
        'lamps' => implode('', array_map(fn (int $x): string => fa_p('M' . ($x - 26) . " 160L" . ($x - 5) . " 56h10L" . ($x + 26) . ' 160z', $l, " opacity='.13'") . fa_l("M{$x} 160V54", '#0E0E12', 6) . fa_p("M{$x} 34l12 10l-4 14h-16l-4 -14z", $l) . fa_r($x - 9, 154, 18, 6, '#0E0E12'), [60, 150, 240, 330, 420])) . fa_man(196, 160) . fa_man(372, 160, '#51303A'),
        'tunnel' => fa_r(60, 30, 360, 130, $c) . fa_l('M60 56H420M60 82H420M60 108H420M60 134H420', $d, 3) . fa_p('M150 160V110Q150 50 240 50T330 110V160z', $d) . fa_p('M168 160V112Q168 66 240 66T312 112V160z', '#0B0B0E') . fa_l('M200 160L232 104M280 160L248 104M206 150H274M216 134H264M224 118H256', '#5B4A38', 4) . fa_c(240, 84, 5, $l) . fa_c(240, 98, 3, $l),
        default => fa_p('M60 118Q80 92 120 92H320Q378 94 402 122Q380 142 320 142H140Q90 142 60 118z', $c) . fa_p('M62 118L42 58H78L118 94z', $d) . fa_p('M190 122H268L214 172H168z', $d) . fa_p('M140 104h12v12h-12zM166 104h12v12h-12zM192 104h12v12h-12zM218 104h12v12h-12zM244 104h12v12h-12zM270 104h12v12h-12z', $l) . fa_l('M404 100V146', '#C9C5B8', 4),
    };
}

/** $t: id, grp, work, state, grade. $far: how much is done, 0 to 5; 5 and no scaffolding when it is finished. */
function tender_picture(array $t, int $far, bool $done): string
{
    $id = (int)$t['id'];
    $r = art_random($id * 97 + 5);
    $phase = art_phase();
    [$top, $band, $back, $near, $ground, , , , $orb] = MCC_FIRM_LIGHT[$phase];
    [$c, $d] = [['#7A5A48', '#4C362B'], ['#4F6B66', '#2F4441'], ['#8A7A5C', '#584C36'], ['#5E5570', '#393345'], ['#7B4A44', '#4A2B28'], ['#56687C', '#34414F']][$id % 6];
    $icon = tender_words()['groups'][(int)$t['grp']]['works'][$t['work']][2] ?? 'hall';
    $o = fa_r(0, 0, 480, 200, $top) . fa_r(0, 70, 480, 90, $band, " opacity='.5'") . fa_c(404, 38, 14, $orb, " opacity='.85'");
    $sky = 'M0 160';
    for ($x = 0; $x < 480; $x += $w) {
        $w = $r(24, 52);
        $sky .= 'V' . $r(70, 126) . "h{$w}";
    }
    $o .= fa_p($sky . 'V160z', $back) . fa_r(0, 160, 480, 40, $ground);
    $shape = tender_shape($icon, $c, $d, $phase === 'day' ? '#D9C27A' : '#E3B53A');
    if ($done) {
        $o .= $shape;
        if ((int)$t['grade'] === 1) {
            $o .= fa_l('M150 40l30 34l-16 22l34 40', '#0B0B0E', 5) . fa_p('M230 160L250 84H390L410 160z', '#6B6A58') . fa_l('M250 84L262 160M320 84V160M390 84L378 160', '#4E4D40', 4) . fa_l('M40 176H440', '#D9D0B8', 7, " stroke-dasharray='20 20'");
        } elseif ((int)$t['grade'] === 2) {
            $o .= fa_l('M30 172H250', '#D9D0B8', 7, " stroke-dasharray='18 18'") . fa_l('M330 40V160M360 40V160M322 70H368M322 104H368', '#8A6A3C', 4);
        } else {
            $o .= fa_l('M60 178Q240 194 420 178', '#A53A2E', 5) . fa_l('M60 160V182M420 160V182', '#8B877C', 5) . ((int)$t['grade'] === 4 ? fa_man(40, 192, '#22252F') . fa_man(86, 196, '#51303A', false) . fa_man(112, 194, '#2B3A3C') . fa_man(398, 196, '#4A3B2B') . fa_man(440, 192, '#30303A', false) : '');
        }
    } elseif ($far === 0) {                                       // still a sheet of paper: the plot, and what they have in mind for it
        $o .= "<g opacity='.42'>{$shape}</g>" . fa_l('M24 178V150M96 178V150M168 178V150M312 178V150M384 178V150M456 178V150M24 158H168M24 169H168M312 158H456M312 169H456', '#8A6A3C', 4) . fa_l('M240 184V150', '#8A6A3C', 5) . fa_r(208, 126, 64, 34, '#E3DCC8') . fa_l('M216 135H264M216 143H258M216 151H250', '#6E6655', 3) . fa_man(196, 186, '#22252F', true, .8);
    } else {
        $y = (int)round(160 - (160 - 10) * max(0.05, $far / 5));
        $low = 200 - $y;
        $o .= "<clipPath id='tw{$id}'><path d='M0 {$y}H480V200H0z'/></clipPath><g opacity='.16'>{$shape}</g><g clip-path='url(#tw{$id})'>{$shape}</g>"
            . fa_l('M100 160V20M170 160V20M240 160V20M310 160V20M380 160V20M92 124H388M92 88H388M92 52H388', '#8A6A3C', 3) . fa_l('M100 124L170 88M240 160L310 124M310 88L380 52', '#8A6A3C', 2) . fa_man(200, max(52, 160 - 36 * min(3, $far)), '#2B3A3C', true, .7) . fa_man(346, 124, '#3A2A24', true, .7) . fa_r(28, 134, 46, 26, '#2A2522') . fa_r(36, 140, 14, 12, '#E3B53A');
    }
    return "<svg class='tender-art' viewBox='0 0 480 200' preserveAspectRatio='xMidYMax slice' role='img' aria-label='" . e($t['title'] ?? 'The work') . "'>{$o}</svg>";
}

/** The notice board outside the Office of Works: a sheet for every open tender, the ribbon gold on those somebody of yours could take. */
function tender_board(array $open, array $fits): string
{
    $o = fa_r(0, 0, 960, 230, '#2B2926') . fa_l('M0 40H960M0 84H960M0 128H960M0 172H960M120 0V40M360 0V40M600 0V40M840 0V40M240 40V84M480 40V84M720 40V84M120 84V128M840 84V128M240 128V172M720 128V172', '#35322D', 3);
    $o .= fa_r(70, 14, 820, 178, '#4B3626') . fa_r(82, 26, 796, 154, '#6A5237') . fa_r(0, 206, 960, 24, '#1B1A19') . fa_p('M430 14V0h100v14z', '#17171B');
    $n = count($open);
    $w = $n > 0 ? min(118, intdiv(780, $n)) : 0;
    foreach (array_values($open) as $i => $t) {
        $r = art_random((int)$t['id'] * 31 + 3);
        $x = 480 - $n * $w / 2 + $i * $w + $w / 2;
        $icon = tender_words()['groups'][(int)$t['grp']]['works'][$t['work']][2] ?? 'hall';
        $mine = in_array((int)$t['id'], $fits, true);
        $o .= "<a href='tenders.php?t={$t['id']}' aria-label='" . e($t['title']) . "'><g transform='translate({$x} 104) rotate(" . ($r(-30, 30) / 10) . ")'>" . fa_r(-46, -64, 96, 132, '#00000055') . fa_r(-50, -68, 96, 132, '#E3DCC8') . "<g transform='translate(-46 -50) scale(.183)'>" . fa_r(0, 0, 480, 200, '#B9AF95') . tender_shape($icon, '#4B453C', '#2A2622', '#E3DCC8') . '</g>'
            . fa_l('M-38 4H34M-38 14H30M-38 24H34M-38 34H10', '#6E6655', 3) . fa_c(-2, -62, 5, $mine ? '#E3B53A' : '#8F2D2B') . ($mine ? fa_p('M18 38h16v26l-8 -7l-8 7z', '#E3B53A') : '') . '</g></a>';
    }
    return "<svg class='board' viewBox='0 0 960 230' role='group' aria-label='The notice board'>{$o}" . fa_man(38, 216, '#22252F', true, 1.5) . fa_man(926, 218, '#51303A', false, 1.5) . '</svg>';
}

/** A small brass plate for a finished tender. */
function tender_plate(int $grade): string
{
    [$c, $d] = $grade === 4 ? ['#C9992E', '#7B5F15'] : ['#8B877C', '#55524A'];
    return "<svg class='brass-plate' viewBox='0 0 60 40' width='60' height='40' aria-hidden='true'>" . fa_r(2, 2, 56, 36, $c) . fa_r(6, 6, 48, 28, $d) . fa_l('M12 14H48M12 20H40M12 26H44', $c, 2) . fa_c(9, 9, 1.4, $c) . fa_c(51, 9, 1.4, $c) . fa_c(9, 31, 1.4, $c) . fa_c(51, 31, 1.4, $c) . '</svg>';
}
