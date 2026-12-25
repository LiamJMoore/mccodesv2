<?php
declare(strict_types=1);

/**
 * LMCodes: people, drawn in code. A person is a list of choices (skin, face, hair...) and a list of clothes, and this file
 * turns them into an SVG: a head and shoulders for lists, letters and posters, the same head at any size.
 *
 * No database and no session here: art.php loads this file by itself. What a player chose is kept by
 * engine/mods/Looks.php; the clothes are listed in engine/Clothes.php; full-length figures are in engine/Figure.php.
 *
 * How it is lit: one lamp, high on the left. The left of a face is in the light, the right is one hard-edged shadow whose
 * edge runs down the brow, the nose and the lips, with a patch of light left on the far cheek. The backdrop is the other
 * way round, dark on the left and bright on the right, so the outline reads at 48 pixels. Everything else is flat colour.
 *
 * Drawn on a 480 square and shown on 96, so a picture can be put inside another one just as before.
 */

/** Every choice about a body, free to everybody. trait => [what it is called, [key => name]] */
const MCC_PERSON = [
    'skin' => ['Skin', ['porcelain' => 'Porcelain', 'fair' => 'Fair', 'rose' => 'Rose', 'sand' => 'Sand', 'olive' => 'Olive', 'honey' => 'Honey', 'amber' => 'Amber', 'copper' => 'Copper', 'umber' => 'Umber', 'walnut' => 'Walnut', 'ebony' => 'Ebony', 'onyx' => 'Onyx']],
    'age' => ['Years', ['young' => 'Young', 'grown' => 'Grown', 'worn' => 'Seen a few winters', 'old' => 'Seen them all']],
    'build' => ['Build', ['slim' => 'Slight', 'even' => 'Even', 'broad' => 'Broad', 'heavy' => 'Heavy']],
    'shape' => ['Face', ['oval' => 'Oval', 'round' => 'Round', 'square' => 'Square', 'long' => 'Long', 'heart' => 'Heart', 'sharp' => 'Sharp', 'wide' => 'Wide']],
    'eyes' => ['Eyes', ['calm' => 'Calm', 'wide' => 'Wide', 'narrow' => 'Narrow', 'almond' => 'Almond', 'upturned' => 'Upturned', 'hooded' => 'Hooded', 'smooth' => 'Smooth-lidded', 'tired' => 'Tired']],
    'iris' => ['Eye colour', ['black' => 'Black', 'brown' => 'Brown', 'hazel' => 'Hazel', 'green' => 'Green', 'grey' => 'Grey', 'blue' => 'Blue']],
    'brow' => ['Brows', ['straight' => 'Straight', 'arched' => 'Arched', 'heavy' => 'Heavy', 'thin' => 'Pencilled', 'stern' => 'Stern', 'soft' => 'Soft', 'raised' => 'One raised']],
    'nose' => ['Nose', ['straight' => 'Straight', 'narrow' => 'Narrow', 'broad' => 'Broad', 'button' => 'Button', 'hooked' => 'Hooked', 'broken' => 'Broken once']],
    'mouth' => ['Mouth', ['level' => 'Level', 'full' => 'Full', 'thin' => 'Thin', 'smirk' => 'Half a smile', 'smile' => 'A smile', 'down' => 'Unimpressed']],
    'paint' => ['Make-up', ['none' => 'None', 'liner' => 'Liner', 'red' => 'Red lips', 'plum' => 'Plum lips', 'rose' => 'Rose lips', 'full' => 'Liner and red lips', 'smoke' => 'Smoked eyes', 'dusk' => 'Smoked eyes, plum lips']],
    'hair' => ['Hair', ['bald' => 'None', 'shaved' => 'Shaved', 'crop' => 'Cropped', 'side' => 'Side parting', 'slick' => 'Combed back', 'pomp' => 'Pompadour', 'quiff' => 'Quiff', 'receding' => 'Going', 'fringe' => 'Fringe', 'shag' => 'Uncombed', 'curls' => 'Curls', 'afro' => 'Afro',
        'rows' => 'Cornrows', 'locs' => 'Locs', 'crest' => 'Crest', 'pixie' => 'Pixie', 'waves' => 'Finger waves', 'bob' => 'Bob', 'veil' => 'Over one eye', 'long' => 'Long', 'ripple' => 'Long and wavy', 'cloud' => 'Long curls', 'rolls' => 'Rolled and pinned', 'bun' => 'Top knot', 'tail' => 'Ponytail', 'braid' => 'Braid', 'braids' => 'Two braids']],
    'tint' => ['Hair colour', ['jet' => 'Jet', 'dark' => 'Dark brown', 'brown' => 'Brown', 'chestnut' => 'Chestnut', 'auburn' => 'Auburn', 'copper' => 'Copper', 'honey' => 'Honey', 'blond' => 'Blond', 'platinum' => 'Platinum', 'steel' => 'Steel', 'white' => 'White', 'wine' => 'Wine', 'ink' => 'Ink blue']],
    'beard' => ['Beard', ['none' => 'None', 'stubble' => 'Stubble', 'pencil' => 'Pencil moustache', 'moustache' => 'Moustache', 'walrus' => 'Walrus', 'handlebar' => 'Handlebar', 'goatee' => 'Goatee', 'chinstrap' => 'Trimmed', 'full' => 'Full beard', 'long' => 'Long beard', 'chops' => 'Side whiskers']],
    'scar' => ['Scar', ['none' => 'None', 'brow' => 'Through the brow', 'eye' => 'Down over the eye', 'cheek' => 'Across the cheek', 'lip' => 'At the lip', 'nose' => 'Over the nose', 'chin' => 'On the chin', 'burn' => 'A burn']],
    'mark' => ['Skin', ['none' => 'Plain', 'freckles' => 'Freckles', 'spot' => 'Beauty spot', 'patches' => 'Vitiligo', 'star' => 'Neck tattoo: a star', 'swallow' => 'Neck tattoo: a swallow', 'dots' => 'Three dots']],
    'specs' => ['Glasses', ['none' => 'None', 'round' => 'Round', 'square' => 'Square', 'wing' => 'Winged', 'half' => 'Half-moon', 'dark' => 'Dark', 'darkround' => 'Dark, round', 'monocle' => 'Monocle', 'patch' => 'Eye patch']],
    'air' => ['Bearing', ['level' => 'Straight at you', 'tilt' => 'Head to one side', 'chin' => 'Chin up', 'low' => 'Head down']],
    'light' => ['Behind you', ['lamp' => 'Street lamp', 'neon' => 'Red neon', 'harbour' => 'Harbour', 'moon' => 'Moon', 'smoke' => 'Smoke', 'blinds' => 'Blinds', 'window' => 'Window', 'dawn' => 'First light', 'green' => 'Green baize', 'paper' => 'Newsprint', 'beam' => 'Searchlight', 'rain' => 'Rain']],
];

const MCC_PERSON_SKIN = ['porcelain' => '#F3D9C6', 'fair' => '#EEC7A6', 'rose' => '#E6B092', 'sand' => '#DDB083', 'olive' => '#C99C6B', 'honey' => '#C68A55', 'amber' => '#AF7443', 'copper' => '#9A5E38', 'umber' => '#84502F', 'walnut' => '#6B3F28', 'ebony' => '#553121', 'onyx' => '#42261C'];
const MCC_PERSON_TINT = ['jet' => '#1C1A20', 'dark' => '#38241B', 'brown' => '#5A3A24', 'chestnut' => '#74401F', 'auburn' => '#8A3420', 'copper' => '#B3552A', 'honey' => '#B08040', 'blond' => '#D3AA5E', 'platinum' => '#E6D9B4', 'steel' => '#7E8288', 'white' => '#DAD6CC', 'wine' => '#6B1F35', 'ink' => '#27406B'];
const MCC_PERSON_IRIS = ['black' => '#17120F', 'brown' => '#5B3418', 'hazel' => '#86652B', 'green' => '#4F7A4B', 'grey' => '#71808A', 'blue' => '#3F74A6'];
const MCC_PERSON_LIGHT = [         // backdrop: dark side, bright side, what is drawn there
    'lamp' => ['#241A0E', '#D9A038', 'disc'], 'neon' => ['#230C11', '#B8343A', 'sign'], 'harbour' => ['#0C1F23', '#3F8C8A', 'water'], 'moon' => ['#111A2C', '#8FA6C6', 'moon'], 'smoke' => ['#1C1626', '#7F6A9C', 'smoke'], 'blinds' => ['#17130F', '#C98F3D', 'blinds'],
    'window' => ['#141A24', '#D8B36A', 'window'], 'dawn' => ['#2A1B2B', '#D9825A', 'dawn'], 'green' => ['#10201A', '#4C8A5E', 'disc'], 'paper' => ['#3B372F', '#B7AC94', 'dots'], 'beam' => ['#15171C', '#A9B0A6', 'beam'], 'rain' => ['#10161D', '#4D6C82', 'rain']];
const MCC_INK = '#120E12';
const MCC_PERSON_KEEP = 7 * 86400;          // how long a browser may keep a portrait without asking again; see look_version()
const MCC_PERSON_ART = 3;                   // raise it after changing the drawings, so that nobody keeps an old one
// for the query that reads `me`.`id`'s row of v4_looks: the gender of a resident, or of one of the Twelve (Cast.php), null for anybody else. See person_seed()
const MCC_PERSON_SEX_SQL = '(SELECT `u`.`gender` FROM `users` AS `u` LEFT JOIN `v4_residents` AS `z` ON `z`.`userid` = `u`.`userid` WHERE `u`.`userid` = `me`.`id` AND (`z`.`userid` IS NOT NULL OR `u`.`username` LIKE \'% (AI)\')) AS `sex`';

/** One colour moved towards another: $t from 0 (all $a) to 1 (all $b). */
function px_mix(string $a, string $b, float $t): string
{
    $o = '#';
    foreach ([1, 3, 5] as $i) {
        $x = hexdec(substr($a, $i, 2));
        $o .= sprintf('%02X', (int)round($x + (hexdec(substr($b, $i, 2)) - $x) * $t));
    }
    return $o;
}

/** A path that turns up in the drawing many times. */
function px_path(string $d, string $fill, string $more = ''): string
{
    return "<path d='{$d}' fill='{$fill}'" . ($more === '' ? '' : " {$more}") . '/>';
}

function px_line(string $d, string $stroke, float $width, string $more = ''): string
{
    return "<path d='{$d}' fill='none' stroke='{$stroke}' stroke-width='{$width}' stroke-linecap='round' stroke-linejoin='round'" . ($more === '' ? '' : " {$more}") . '/>';
}

/** Numbers in a path worked out from the middle line: L or R right before a number is a distance to the left or right of 240 (so a line to 246 is 'L 246'). */
function px_at(string $d): string
{
    return (string)preg_replace_callback('/([LR])(-?\d+(?:\.\d+)?)/', fn (array $m): string => (string)round($m[1] === 'L' ? 240 - (float)$m[2] : 240 + (float)$m[2], 1), $d);
}

/** Keep only choices that exist; anything missing or unknown gets the first of its list, or $base's. */
function person_clean(array $look, array $base = []): array
{
    $out = [];
    foreach (MCC_PERSON as $k => [, $all]) {
        $v = $look[$k] ?? null;
        $b = $base[$k] ?? null;
        $out[$k] = is_string($v) && isset($all[$v]) ? $v : (is_string($b) && isset($all[$b]) ? $b : array_key_first($all));
    }
    $out['wear'] = is_array($look['wear'] ?? null) ? array_filter($look['wear'], 'is_string') : (array)($base['wear'] ?? []);
    $out['signs'] = is_array($look['signs'] ?? null) ? array_values(array_filter($look['signs'], 'is_string')) : [];
    return $out;
}

/** Somebody made up from a number, always the same for the same number: every computer character, and a player who has not chosen yet. */
function person_from(int $id): array
{
    $r = art_random($id * 131 + 17);
    $r(0, 9);
    $pick = function (string $list) use ($r): string {       // 'a*3 b c': a is three times as likely
        $bag = [];
        foreach (explode(' ', $list) as $w) {
            [$name, $n] = array_pad(explode('*', $w), 2, 1);
            $bag = array_merge($bag, array_fill(0, (int)$n, $name));
        }
        return $bag[$r(0, count($bag) - 1)];
    };
    $soft = $r(0, 1) === 1;                                  // two families of likely choices, so that nobody made by chance looks thrown together
    $old = $pick('young*2 grown*5 worn*3 old');
    $skin = array_keys(MCC_PERSON_SKIN)[$r(0, 11)];
    $deep = in_array($skin, ['copper', 'umber', 'walnut', 'ebony', 'onyx'], true);
    $look = [
        'skin' => $skin, 'age' => $old, 'build' => $soft ? $pick('slim*2 even*3 broad heavy') : $pick('slim even*3 broad*3 heavy*2'),
        'shape' => $soft ? $pick('oval*3 round*2 heart*3 long sharp*2') : $pick('oval*2 square*3 long*2 sharp*2 wide*2 round'),
        'eyes' => $pick('calm*3 narrow*2 almond*3 upturned*2 hooded*2 smooth tired' . ($soft ? ' wide*2' : '')),
        'iris' => $deep ? $pick('black*3 brown*4 hazel') : $pick('brown*4 hazel*2 green*2 grey*2 blue*2 black'),
        'brow' => $soft ? $pick('arched*4 thin*2 soft*2 raised straight') : $pick('straight*3 heavy*3 stern*3 raised soft'),
        'nose' => $soft ? $pick('straight*3 narrow*2 button*2 broad hooked') : $pick('straight*3 broad*2 hooked*2 broken*2 narrow'),
        'mouth' => $soft ? $pick('full*4 level*2 smirk*2 smile') : $pick('level*4 thin*3 smirk*2 down*2'),
        'paint' => $soft ? $pick('none*2 red*3 plum liner full*3 dusk rose') : 'none',
        'hair' => $soft
            ? ($deep ? $pick('afro*3 waves*2 rows locs*2 cloud*2 bob rolls braids bun*2 pixie') : $pick('waves*3 bob*3 veil*3 long ripple*2 rolls*3 bun tail braid pixie*2 fringe cloud'))
            : ($deep ? $pick('shaved*3 crop*3 bald*2 rows locs*2 afro slick curls') : $pick('slick*4 side*4 pomp quiff receding*2 crop*2 shag*2 curls bald shaved fringe')),
        'tint' => match ($old) { 'old' => $pick('steel*2 white*2'), 'worn' => $deep ? $pick('jet*3 steel') : $pick('dark*2 brown steel*2 jet auburn'), default => $deep ? $pick('jet*5 dark') : $pick('jet*3 dark*3 brown*2 chestnut auburn*2 copper honey blond*2 platinum' . ($soft ? '*2' : '')) },
        'beard' => $soft ? 'none' : $pick('none*6 stubble*4 pencil*2 moustache*2 walrus handlebar goatee chinstrap full*2 long chops'),
        'scar' => $pick('none*12 brow eye cheek lip nose chin'), 'mark' => $pick('none*9 freckles*2 spot*' . ($soft ? 3 : 1) . ' star'),
        'specs' => $pick('none*14 round*2 square half dark darkround monocle patch' . ($soft ? ' wing*2' : '')),
        'air' => $pick('level*3 tilt*2 chin low'), 'light' => array_keys(MCC_PERSON_LIGHT)[$r(0, 11)],
    ];
    $dress = $r(0, 9);
    $look['wear'] = ($soft
        ? ['coat' => $pick('dress_black*2 dress_wine*2 gown_red gown_green suit_grey trench_sand*2 coat_camel*2 fur_silver roll_black*2 suit_black jacket_leather blouse_white'), 'hat' => $dress < 5 ? $pick('cloche_plum*2 beret_black*2 picture_black*2 fedora_grey pillbox_black*2 scarf_red cloche_grey') : '', 'neck' => $pick('* *2 pearls*2 chain_gold choker_black locket'), 'ears' => $pick('*2 *2 studs_gold drops_ruby hoops_gold studs_pearl')]
        : ['coat' => $pick('suit_black*3 suit_grey*3 suit_navy*2 pin_navy*2 trench_sand*3 over_black*2 over_grey jacket_leather*2 pea_navy vest_brown*2 work_blue roll_black dinner_black braces'), 'hat' => $dress < 7 ? $pick('fedora_black*3 fedora_grey*3 fedora_brown*3 cap_tweed*3 cap_grey bowler_black homburg_black watch_navy*2 porkpie_brown') : '', 'mouth' => $pick('*7 cigarette*2 toothpick cigar')])
        + ['shirt' => $soft ? $pick('open_white*2 silk_cream') : $pick('tie_red*2 tie_black*2 tie_gold tie_green open_white*2 tie_blue')];
    $look['wear'] = array_filter($look['wear']);
    return person_clean($look);
}

/** Whose number to draw $id from. A resident's name says Queenie or Boris, and their own number may be the other family's face: then it is the next that goes with the name. */
function person_seed(int $id, string $sex): int
{
    for ($seed = $id, $n = 0; $sex !== '' && $n < 60; $n++, $seed += 1000003) {
        $r = art_random($seed * 131 + 17);                   // as person_from() begins: the second roll decides which family it is
        $r(0, 9);
        if (($r(0, 1) === 1) === ($sex === 'Female')) {
            return $seed;
        }
    }
    return $id;
}

/** A row of v4_looks, with its `marks` as 'eye,tan', as a person. Null, or one who has not chosen: worked out from the number. */
function person_row(int $id, ?array $r): array
{
    $look = json_decode((string)($r['look'] ?? ''), true);
    $wear = json_decode((string)($r['wear'] ?? ''), true);
    $marks = array_filter(explode(',', (string)($r['marks'] ?? '')));
    $base = person_from(person_seed($id, (string)($r['sex'] ?? '')));
    return ['signs' => $marks] + (is_array($look) && $look ? person_clean($look + ['wear' => is_array($wear) ? $wear : []], $base) : $base);
}

/** A person as a short code of letters for the mirror: a letter for each choice in the order of MCC_PERSON, then two for each piece worn. js/page/looks.js writes the same. */
function person_encode(array $look): string
{
    $o = '';
    foreach (MCC_PERSON as $k => [, $all]) {
        $o .= base_convert((string)max(0, (int)array_search($look[$k] ?? '', array_keys($all), true)), 10, 36);
    }
    $list = array_flip(array_keys(MCC_CLOTHES));
    foreach (MCC_CLOTHES_SLOTS as $slot => $name) {
        $o .= isset($list[$look['wear'][$slot] ?? '']) ? str_pad(base_convert((string)$list[$look['wear'][$slot]], 10, 36), 2, '0', STR_PAD_LEFT) : '__';
    }
    return $o;
}

function person_decode(string $code): array
{
    $look = ['wear' => []];
    $i = 0;
    foreach (MCC_PERSON as $k => [, $all]) {
        $c = $code[$i++] ?? '0';
        $look[$k] = array_keys($all)[ctype_alnum($c) ? (int)base_convert($c, 36, 10) : 0] ?? null;
    }
    $list = array_keys(MCC_CLOTHES);
    foreach (MCC_CLOTHES_SLOTS as $slot => $name) {
        $two = substr($code, $i, 2);
        $i += 2;
        $piece = strlen($two) === 2 && ctype_alnum($two) ? ($list[(int)base_convert($two, 36, 10)] ?? '') : '';
        if ($piece !== '' && MCC_CLOTHES[$piece][0] === $slot) {
            $look['wear'][$slot] = $piece;
        }
    }
    return person_clean($look);
}

/** The measurements everything else is drawn from. */
function person_frame(array $p): array
{
    [$w, $jaw, $chin, $end, $corner] = ['oval' => [78, 61, 21, 350, 24], 'round' => [84, 73, 34, 343, 24], 'square' => [80, 74, 40, 349, 12], 'long' => [73, 58, 24, 366, 20], 'heart' => [82, 55, 13, 350, 24], 'sharp' => [77, 63, 19, 356, 6], 'wide' => [87, 80, 36, 350, 16]][$p['shape']];
    [$f, $neck, $sh] = ['slim' => [-3, 33, 126], 'even' => [0, 39, 142], 'broad' => [2, 49, 166], 'heavy' => [7, 56, 176]][$p['build']];
    return ['w' => $w + $f, 'jaw' => $jaw + $f + ($p['build'] === 'heavy' ? 4 : 0), 'chin' => $chin + ($p['build'] === 'heavy' ? 7 : 0), 'end' => $end, 'corner' => $corner, 'neck' => $neck, 'sh' => $sh];
}

/** The outline of a face. */
function person_outline(array $f): string
{
    [$w, $j, $c, $e, $k] = [$f['w'], $f['jaw'], $f['chin'], $f['end'], $f['corner']];
    return px_at("ML{$w} 200CL{$w} 132 L" . $w * .62 . " 92 240 92CR" . $w * .62 . " 92 R{$w} 132 R{$w} 200CR{$w} 244 R" . ($j + 6) . " 272 R{$j} 300CR" . ($j - $k / 3) . ' ' . (300 + $k) . " R" . ($c + $k) . " {$e} R{$c} {$e}Q240 " . ($e + 5) . " L{$c} {$e}CL" . ($c + $k) . " {$e} L" . ($j - $k / 3) . ' ' . (300 + $k) . " L{$j} 300CL" . ($j + 6) . " 272 L{$w} 244 L{$w} 200Z");
}

/** The wall behind them. */
function person_back(string $light, string $u): string
{
    [$dark, $hot, $kind] = MCC_PERSON_LIGHT[$light];
    $mid = px_mix($dark, $hot, .3);
    $o = "<path d='M0 0h480v480H0z' fill='{$dark}'/>";
    return $o . match ($kind) {
        'disc' => "<circle cx='330' cy='180' r='190' fill='{$mid}'/><circle cx='338' cy='176' r='138' fill='{$hot}'/>",
        'sign' => px_path('M250 0h230v480H190z', $mid) . px_line('M300 60h150M300 60v210h150', $hot, 22) . px_line('M340 110h110M340 110v110h110', px_mix($hot, '#FFFFFF', .45), 9),
        'water' => px_path('M0 250h480v230H0z', px_mix($dark, '#000000', .25)) . "<circle cx='350' cy='170' r='120' fill='{$hot}'/>" . px_path('M230 262h230v10H230zM270 286h210v8H270zM250 310h170v7H250zM300 334h180v7H300z', $hot) . px_path('M0 250l40-60h16v-40h10v40h40l30 60z', '#0A1012'),
        'moon' => "<circle cx='346' cy='150' r='158' fill='{$mid}'/><circle cx='346' cy='150' r='104' fill='" . px_mix($hot, '#FFFFFF', .35) . "'/><circle cx='316' cy='130' r='16' fill='{$hot}'/><circle cx='378' cy='182' r='24' fill='{$hot}'/><circle cx='384' cy='104' r='11' fill='{$hot}'/>",
        'smoke' => px_path('M480 0v480H300c60-60 10-120 60-180S280 160 330 90 300 20 320 0z', $mid) . px_path('M480 0v480H390c30-70-20-120 20-190S360 140 396 70s0-50 4-70z', $hot),
        'blinds' => implode('', array_map(fn (int $i): string => px_path('M200 ' . ($i * 46 - 30) . 'l280-46v28l-280 46z', $i % 3 === 1 ? px_mix($hot, '#FFFFFF', .2) : $hot), range(1, 13))),
        'window' => px_path('M250 20h210v330H250z', $hot) . px_line('M355 20v330M250 130h210M250 240h210', '#0B0D11', 14) . px_line('M250 20h210v330H250z', '#0B0D11', 18),
        'dawn' => px_path('M0 210h480v270H0z', $mid) . "<circle cx='330' cy='230' r='130' fill='{$hot}'/>" . px_path('M0 300h60v-60h50v30h40v-70h50v80h60v-40h60v-60h40v90h60v-40h60v250H0z', '#1A111C'),
        'dots' => px_path('M200 0h280v480H280z', $mid) . "<g stroke='{$hot}' stroke-linecap='round' stroke-dasharray='0 40'>" . implode('', array_map(fn (int $i): string => "<path d='M" . (290 + $i * 36) . " 24v441' stroke-width='" . (12 + $i * 4.8) . "'/>", range(0, 5))) . '</g>',
        'beam' => px_path('M480 480L300 480 180 0h90z', $mid) . px_path('M480 0L240 0 420 480h60z', $hot),
        default => px_path('M240 0h240v480H200z', $mid) . "<circle cx='360' cy='150' r='110' fill='{$hot}'/>" . px_line('M40 20l-20 70M120 120l-24 84M60 260l-20 70M150 330l-22 76M210 30l-20 70M290 20l-24 84M400 40l-24 84M450 200l-22 76M370 290l-22 76M440 360l-20 70', px_mix($hot, '#FFFFFF', .5), 4, "opacity='.7'"),
    };
}

/** An eye. $s is 1 for the one on the left of the picture, in the light, and -1 for the one in shadow. */
function person_eye(array $p, int $s, string $skin, string $shade, string $line): string
{
    [$hw, $up, $down, $tilt] = ['calm' => [22, 11, 7, 1], 'wide' => [22, 15, 10, 0], 'narrow' => [23, 7, 4, 1], 'almond' => [24, 10, 5, 5], 'upturned' => [24, 10, 4, 11], 'hooded' => [22, 9, 6, -1], 'smooth' => [23, 8, 5, 5], 'tired' => [22, 9, 8, -5]][$p['eyes']];
    $x = 240 - $s * 37;
    $y = 224;
    $in = $x + $s * $hw * .92;
    $out = $x - $s * $hw;
    $oy = $y - $tilt;
    $white = $s === 1 ? '#EFE6D8' : px_mix('#EFE6D8', $shade, .42);
    $paint = in_array($p['paint'], ['liner', 'full'], true) ? 1 : (in_array($p['paint'], ['smoke', 'dusk'], true) ? 2 : 0);
    $lid = 'M' . $in . ' ' . ($y + 3) . 'Q' . ($x + $s * 5) . ' ' . ($y - $up * 1.9) . ' ' . $out . ' ' . $oy;
    $o = '';
    if ($paint === 2) {
        $o .= px_path('M' . ($in + $s * 3) . ' ' . ($y + 3) . 'Q' . $x . ' ' . ($y - 32) . ' ' . ($out - $s * 11) . ' ' . ($oy - 10) . 'Q' . $x . ' ' . ($y + 20) . ' ' . ($in + $s * 3) . ' ' . ($y + 3) . 'z', $p['paint'] === 'dusk' ? '#4A2342' : '#241C24', "opacity='.8'");
    } else {                                                 // the hollow above the lid
        $o .= px_path('M' . ($in + $s * 5) . ' ' . ($y - 3) . 'Q' . ($x + $s * 3) . ' ' . ($y - 27) . ' ' . ($out - $s * 5) . ' ' . ($oy - 7) . 'Q' . $x . ' ' . ($y - 12) . ' ' . ($in + $s * 5) . ' ' . ($y - 3) . 'z', $line, "opacity='" . ($s === 1 ? ($p['eyes'] === 'smooth' ? '.16' : '.42') : '.5') . "'");
    }
    $o .= px_path($lid . 'Q' . $x . ' ' . ($y + $down * 1.9) . ' ' . $in . ' ' . ($y + 3) . 'z', $white);
    $r = min(9.6, ($up + $down) * .56);
    $o .= "<circle cx='" . ($x + 1.5) . "' cy='" . ($y - $up * .22) . "' r='{$r}' fill='" . ($s === 1 ? MCC_PERSON_IRIS[$p['iris']] : px_mix(MCC_PERSON_IRIS[$p['iris']], MCC_INK, .4)) . "'/><circle cx='" . ($x + 1.5) . "' cy='" . ($y - $up * .22) . "' r='" . $r * .5 . "' fill='#0B090B'/>";
    if ($s === 1 || $p['eyes'] === 'wide') {
        $o .= "<circle cx='" . ($x - 2) . "' cy='" . ($y - $up * .22 - 3) . "' r='2.2' fill='#FFF'/>";
    }
    $wing = $paint === 1 ? 'L' . ($out - $s * 10) . ' ' . ($oy - 8) : '';
    $o .= px_line($lid . $wing, MCC_INK, $paint ? 7.5 : 5.6);
    $o .= px_line('M' . ($in - $s * 6) . ' ' . ($y + $down - 1) . 'Q' . $x . ' ' . ($y + $down * 1.2 + 2) . ' ' . ($out + $s * 2) . ' ' . ($oy + 4), $line, $paint === 2 ? 4 : 2.4, "opacity='.7'");
    if ($p['eyes'] === 'hooded') {
        $o .= px_path('M' . ($in + $s) . ' ' . ($y - 5) . 'Q' . $x . ' ' . ($y - 25) . ' ' . ($out - $s * 6) . ' ' . ($oy + 1) . 'Q' . $x . ' ' . ($y - 14) . ' ' . ($in + $s) . ' ' . ($y - 5) . 'z', $s === 1 ? px_mix($skin, $shade, .35) : $shade);
    }
    if ($p['eyes'] === 'tired' || in_array($p['age'], ['worn', 'old'], true)) {
        $o .= px_line('M' . ($in - $s * 3) . ' ' . ($y + $down + 8) . 'Q' . $x . ' ' . ($y + $down + 16) . ' ' . ($out + $s * 4) . ' ' . ($oy + $down + 8), $line, 3, "opacity='.55'");
    }
    if ($p['age'] === 'old' && $s === 1) {
        $o .= px_line('M' . ($out - 6) . ' ' . ($oy + 2) . 'l-10 -4M' . ($out - 6) . ' ' . ($oy + 7) . 'l-10 3', $line, 2.4, "opacity='.6'");
    }
    return $o;
}

function person_brow(array $p, int $s, string $hair): string
{
    [$in, $peak, $out, $t] = ['straight' => [201, 194, 199, 9], 'arched' => [203, 184, 200, 7], 'heavy' => [203, 191, 200, 14], 'thin' => [201, 182, 199, 4], 'stern' => [211, 193, 191, 11], 'soft' => [199, 192, 202, 7], 'raised' => [$s === 1 ? 198 : 206, $s === 1 ? 176 : 195, $s === 1 ? 192 : 198, 8]][$p['brow']];
    if ($p['age'] === 'old') {
        $t += 1;
    }
    $a = 240 - $s * 15;
    $b = 240 - $s * 68;
    $m = 240 - $s * 50;
    return px_path("M{$a} " . ($in - $t / 2) . "Q{$m} " . ($peak - $t) . " {$b} {$out}Q{$m} " . ($peak + $t * .45) . " " . ($a - $s) . ' ' . ($in + $t / 2) . 'z', $hair);
}

/**
 * Hair: [behind the head, over the head, what shows at the sides under a hat or null for the same]. Drawn for a head 80 wide
 * to each side of 240. $h, $d and $l are its colour in the light, in shadow and where it shines.
 */
function person_hair(string $style, string $h, string $d, string $l, string $u): array
{
    $cap = 'M159 214C150 122 190 84 240 84C290 84 330 122 321 214L312 192';
    $sh = fn (string $path): string => px_path($path, $d);
    $in = fn (string $path, float $w = 4, string $o = '.75'): string => px_line($path, $l, $w, "opacity='{$o}'");
    $ink = fn (string $path, float $w = 4): string => px_line($path, $d, $w);
    $dots = function (array $at, string $fill): string {
        return "<g fill='{$fill}'>" . implode('', array_map(fn (array $c): string => "<circle cx='{$c[0]}' cy='{$c[1]}' r='{$c[2]}'/>", $at)) . '</g>';
    };
    $side = px_path('M159 226C154 196 156 170 164 150L176 150C170 172 170 200 168 222zM321 226C326 196 324 170 316 150L304 150C310 172 310 200 312 222z', $h);
    switch ($style) {
        case 'bald':
            return ['', '', ''];
        case 'shaved':
            return ['', px_path('M160 208C156 128 190 90 240 90C290 90 324 128 320 208L311 188C310 160 296 144 240 143C184 144 170 160 169 188z', $h, "opacity='.62'"), null];
        case 'crop':
            return ['', px_path($cap . 'L309 172L302 160L290 158L280 150L266 155L254 148L240 154L226 148L212 156L198 151L186 162L176 164L170 192z', $h) . $sh('M262 86C312 92 326 140 321 214L312 192L309 172L302 160L290 158C292 130 284 104 262 86z') . $in('M186 128Q200 106 224 102M200 134Q212 120 230 116'), $side];
        case 'side':
            return ['', px_path('M158 216C142 128 176 70 246 70C312 70 336 122 322 216L313 190C314 168 308 154 298 144C262 150 226 138 200 112C198 138 176 156 169 192z', $h) . $sh('M270 73C322 84 334 134 322 216L313 190C314 168 308 154 298 144C304 116 292 90 270 73z') . $in('M212 104Q246 132 292 132M222 92Q254 114 292 116', 5) . $ink('M200 112Q202 92 214 80', 5), $side];
        case 'slick':
            return ['', px_path('M159 212C148 118 184 72 240 72C296 72 332 118 321 212L313 184C308 152 288 130 240 126C192 130 172 152 167 184z', $h) . $sh('M262 74C312 84 330 134 321 212L313 184C310 160 298 144 278 135C284 112 278 90 262 74z') . $in('M182 142Q186 104 216 86M200 134Q206 104 230 88M222 128Q226 104 244 90', 5) . $ink('M254 128Q258 106 262 92', 4), $side];
        case 'pomp':
            return ['', px_path('M160 212C152 168 150 128 162 104C172 58 226 36 276 46C326 54 342 98 332 134C328 160 324 184 321 212L312 184C312 164 306 152 298 146C250 158 204 150 180 132C172 150 170 168 168 186z', $h) . $sh('M286 48C328 58 342 98 332 134C328 160 324 184 321 212L312 184C312 164 306 152 298 146C314 116 308 76 286 48z') . $in('M176 116Q190 68 250 62M186 126Q214 88 280 88M206 138Q240 116 294 122', 6), $side];
        case 'quiff':
            return ['', px_path('M159 214C150 160 154 120 176 98C186 70 214 46 250 44C288 44 316 60 324 88C330 104 322 118 316 122C324 146 324 180 321 214L312 190C312 168 306 156 296 150C270 156 226 150 200 128C186 142 172 162 169 192z', $h) . $sh('M282 49C302 56 318 70 324 88C330 104 322 118 316 122C324 146 324 180 321 214L312 190C312 168 306 156 296 150C304 116 300 78 282 49z') . $in('M186 116Q206 64 262 60M200 122Q222 82 280 78M218 134Q244 104 296 100', 6), $side];
        case 'receding':
            return ['', px_path('M160 218C150 158 158 120 182 102C176 128 178 148 176 164L170 196zM320 218C330 158 322 120 298 102C304 128 302 148 304 164L310 196z', $h) . px_path('M184 104C204 82 276 82 296 104C284 96 268 118 240 118C212 118 196 96 184 104z', $h, "opacity='.85'") . $in('M212 100Q240 108 262 100', 3), null];
        case 'fringe':
            return ['', px_path('M157 220C146 124 184 76 240 76C296 76 334 124 323 220L314 194L306 186L292 192L278 184L262 191L246 183L230 191L214 184L198 192L184 186L167 200z', $h) . $sh('M266 80C318 92 334 144 323 220L314 194L306 186L292 192C300 150 292 112 266 80z') . $in('M182 166Q184 122 214 100M206 170Q208 128 232 106M232 170Q234 132 250 112', 5), $side];
        case 'shag':
            return ['', px_path('M154 232L148 200L156 196L144 166L158 160L154 126L174 118L178 88L204 92L222 68L244 82L272 66L284 90L312 90L310 116L334 128L322 150L338 172L324 190L330 224L316 212L312 184L298 176L290 158L276 172L262 152L246 170L234 150L214 172L204 158L188 184L176 180L168 210z', $h) . $sh('M284 90L312 90L310 116L334 128L322 150L338 172L324 190L330 224L316 212L312 184L298 176L290 158C300 134 296 110 284 90z') . $in('M182 148Q188 112 214 96M214 144Q222 112 246 98', 5), $side];
        case 'curls':
            $c = [[172, 140, 22], [166, 172, 18], [164, 200, 14], [186, 110, 26], [214, 92, 28], [246, 86, 30], [278, 94, 28], [302, 114, 26], [314, 144, 22], [317, 176, 18], [318, 202, 13], [204, 132, 20], [236, 126, 22], [268, 130, 20], [292, 140, 16]];
            return ['', $dots($c, $h) . $dots([[290, 98, 22], [306, 118, 22], [316, 146, 20], [318, 176, 17], [318, 202, 12], [284, 134, 14]], $d) . $in('M174 134a16 16 0 0 1 18 -14M202 92a18 18 0 0 1 20 -14M234 82a18 18 0 0 1 20 -12M196 128a13 13 0 0 1 14 -10M228 122a13 13 0 0 1 14 -10M160 168a12 12 0 0 1 8 -12', 5), $dots([[165, 172, 17], [163, 198, 14], [317, 176, 17], [318, 202, 13]], $h)];
        case 'afro':
            $back = "<path d='M240 30C330 28 382 92 372 168C368 226 336 262 306 258L174 258C144 262 112 226 108 168C98 92 150 28 240 30z' fill='{$h}'/>" . $sh('M288 38C352 56 384 108 372 168C368 226 336 262 306 258C344 190 340 100 288 38z') . $in('M132 130Q146 76 202 56M150 146Q166 100 212 80M134 178Q130 160 134 150', 8, '.45');
            return [$back, px_path('M155 214C140 110 184 66 240 66C296 66 340 110 325 214L311 192C308 176 300 168 288 166L276 160L264 164L250 158L236 163L222 158L208 164L196 162L186 170C176 174 170 182 169 194z', $h) . $sh('M268 70C318 84 338 126 325 214L311 192C308 176 300 168 288 166L278 161C292 130 288 96 268 70z') . $in('M176 150Q184 112 214 96M206 134Q216 114 236 104', 7, '.4'), null];
        case 'rows':
            return ['', px_path('M160 212C152 126 190 86 240 86C290 86 328 126 320 212L311 186C306 158 288 144 240 142C192 144 174 158 169 186z', $h) . px_line('M180 158Q184 118 208 96M200 148Q204 114 224 92M222 143Q224 112 236 88M244 142V88M264 143Q262 112 252 90M286 150Q284 116 266 94M304 164Q306 126 288 104', px_mix($h, '#8A6A50', .5), 3.4) . $ink('M166 214Q160 250 168 282M176 214Q174 250 178 278M314 214Q320 250 312 282M304 214Q306 250 302 278', 9), null];
        case 'locs':
            $fall = fn (array $xs, string $c, int $to): string => px_line(implode('', array_map(fn (int $x): string => "M{$x} 170Q" . ($x + ($x < 240 ? -12 : 12)) . ' 260 ' . ($x + ($x % 4 ? -4 : 5)) . ' ' . ($to - $x % 5 * 6), $xs)), $c, 14);
            return [$fall([150, 166, 182, 298], $h, 400) . $fall([314, 330, 306], $d, 396), px_path('M154 214C142 116 184 72 240 72C296 72 338 116 326 214L316 190C310 160 288 146 240 146C192 146 170 160 164 190z', $h) . $sh('M268 76C322 92 338 140 326 214L316 190C312 166 298 154 280 149C288 122 284 96 268 76z') . $in('M176 160Q180 112 210 88M198 150Q202 110 226 86M222 146Q226 108 240 84', 5) . $ink('M256 146Q256 108 250 84M276 150Q276 112 262 86', 4) . $fall([158], $h, 330) . $fall([322], $d, 334), null];
        case 'crest':
            return ['', px_path('M160 208C156 134 188 92 240 92C292 92 324 134 320 208L311 188C308 160 292 146 240 145C188 146 172 160 169 188z', $h, "opacity='.4'") . px_path('M210 150C196 90 204 38 240 20C276 38 286 90 270 150C252 142 228 142 210 150z', $h) . $sh('M244 22C276 38 286 90 270 150C262 146 256 145 250 144C262 100 260 56 244 22z') . $in('M222 132Q214 84 232 44M238 128Q232 84 242 50', 5), $side];
        case 'pixie':
            return ['', px_path('M158 232C142 128 180 74 244 74C308 74 338 126 324 234L314 222L312 186C304 168 292 156 280 150C250 176 214 186 178 182C172 196 170 214 168 232z', $h) . $sh('M272 78C322 92 338 146 324 234L314 222L312 186C304 168 292 156 280 150C292 126 288 98 272 78z') . $in('M180 164Q214 162 252 128M184 146Q216 140 246 108M196 122Q216 114 234 94', 5), px_path('M158 236C152 200 156 170 162 150L178 150C172 176 172 206 168 236zM324 236C328 200 324 170 318 150L304 150C310 176 312 206 314 236z', $h)];
        case 'waves':
            $l1 = 'M240 72C176 70 142 116 150 160C154 184 138 196 142 218C146 238 134 248 140 270C146 292 168 300 184 292C172 272 180 258 172 242C164 224 178 208 170 192C176 172 196 160 208 138C226 156 276 160 300 156C312 176 306 196 312 212C318 230 306 246 312 262C314 276 304 286 300 294C322 298 342 286 342 266C342 248 334 240 338 220C342 200 328 190 332 164C338 112 306 72 240 72z';
            return ['', px_path($l1, $h) . $sh('M264 74C316 80 338 116 332 164C328 190 342 200 338 220C334 240 342 248 342 266C342 286 322 298 300 294C304 286 314 276 312 262C306 246 318 230 312 212C306 196 312 176 300 156C304 126 294 94 264 74z') . $in('M158 152Q182 128 196 96M156 206Q166 196 164 176M150 262Q160 250 158 232M210 128Q232 142 288 140M218 110Q240 124 286 122M232 92Q250 102 276 104', 6), null];
        case 'bob':
            return [px_path('M148 180C138 240 138 290 150 318C172 330 200 326 208 312L272 312C280 326 308 330 330 318C342 290 342 240 332 180z', $h) . $sh('M272 312C280 326 308 330 330 318C342 290 342 240 332 180L280 180z'), px_path('M148 300C132 160 156 70 240 70C324 70 348 160 332 300L330 318C318 322 308 322 302 318C312 276 314 230 306 190C262 178 218 178 174 190C166 230 168 276 178 318C172 322 162 322 150 318z', $h) . $sh('M268 73C330 88 346 170 332 300L330 318C318 322 308 322 302 318C312 276 314 230 306 190L288 185C298 146 292 104 268 73z') . $in('M160 280Q152 180 186 118M178 176Q188 120 220 94M204 172Q212 126 236 100M230 172Q236 134 250 112', 6), null];
        case 'veil':
            return [px_path('M150 170C130 250 128 330 120 390C150 410 190 400 210 380L270 380C300 404 340 404 356 384C344 330 350 250 330 170z', $h) . $sh('M270 380C300 404 340 404 356 384C344 330 350 250 330 170L280 170z'), px_path('M146 300C126 190 146 72 226 68C318 62 346 140 340 220C340 290 354 330 342 384C318 388 298 372 288 340C284 306 270 290 262 256C254 214 244 160 206 118C202 158 182 176 172 200C164 232 170 280 168 330C158 330 150 320 146 300z', $h) . $sh('M280 78C326 98 344 150 340 220C340 290 354 330 342 384C318 388 298 372 288 340C292 300 316 262 312 206C310 160 302 112 280 78z') . $in('M158 290Q146 200 180 128M186 150Q190 116 212 90M224 114Q262 160 274 236M240 98Q290 150 296 226M264 90Q316 140 318 214M282 262Q290 300 304 330', 6), null];
        case 'long':
            return [px_path('M150 160C132 240 132 340 126 420L354 420C348 340 348 240 330 160z', $h) . $sh('M260 420L354 420C348 340 348 240 330 160L270 160z'), px_path('M146 420C128 300 136 72 240 70C344 72 352 300 334 420L300 420C318 330 318 236 304 186C292 158 262 138 240 104C218 138 188 158 176 186C162 236 162 330 180 420z', $h) . $sh('M258 71C346 90 350 310 334 420L300 420C318 330 318 236 304 186C292 158 262 138 240 104C250 96 256 84 258 71z') . $in('M156 400Q146 240 188 142M170 330Q160 220 210 130M206 120Q218 104 230 90', 6) . $ink('M240 72V104', 4), null];
        case 'ripple':
            return [px_path('M148 160C120 210 140 250 118 290C100 330 126 360 112 410L368 410C354 360 380 330 362 290C340 250 360 210 332 160z', $h) . $sh('M270 410L368 410C354 360 380 330 362 290C340 250 360 210 332 160L280 160z'), px_path('M240 70C150 66 132 140 144 190C150 220 126 240 132 276C138 310 118 330 130 372C150 380 172 372 178 356C164 326 178 300 168 272C158 244 176 222 172 196C186 164 214 150 226 116C250 150 290 164 306 194C312 222 304 244 314 272C322 300 308 326 316 356C322 372 338 378 352 372C362 330 342 310 348 276C354 240 330 220 336 190C348 140 330 66 240 70z', $h) . $sh('M262 71C334 80 346 144 336 190C330 220 354 240 348 276C342 310 362 330 352 372C338 378 322 372 316 356C308 326 322 300 314 272C304 244 312 222 306 194C290 164 250 150 226 116C246 108 258 92 262 71z') . $in('M154 178Q172 130 206 100M148 270Q162 240 156 212M142 350Q156 330 150 304M246 126Q290 150 314 184', 6), null];
        case 'cloud':
            $c = [[150, 180, 34], [138, 220, 36], [130, 264, 38], [134, 310, 38], [148, 350, 34], [180, 372, 30], [172, 120, 40], [212, 90, 42], [256, 86, 42]];
            $c2 = [[300, 108, 42], [326, 148, 38], [338, 190, 36], [346, 234, 38], [350, 280, 38], [342, 326, 38], [324, 362, 32]];
            return [$dots($c, $h) . $dots($c2, $d) . px_path('M150 200h180v160H150z', $d), $dots([[180, 142, 24], [208, 118, 26], [240, 106, 28], [166, 176, 20], [160, 210, 18], [158, 246, 18]], $h) . $dots([[272, 114, 26], [298, 138, 24], [314, 172, 20], [320, 208, 18], [322, 246, 18]], $d) . $in('M176 134a20 20 0 0 1 22 -18M224 100a22 22 0 0 1 24 -16M116 262a24 24 0 0 1 12 -24M122 312a24 24 0 0 1 10 -26M160 116a26 26 0 0 1 22 -24M200 84a26 26 0 0 1 26 -18', 6), $dots([[162, 190, 18], [156, 222, 20], [318, 190, 18], [324, 222, 20]], $h)];
        case 'rolls':
            return [px_path('M164 230C150 280 168 318 196 322L284 322C312 318 330 280 316 230z', $d), px_path('M160 214C150 122 186 80 240 80C294 80 330 122 320 214L312 190C300 158 270 140 236 136C200 142 176 160 168 190z', $d) . px_path('M157 236C146 196 150 160 170 138C160 100 192 70 228 82C250 92 252 120 236 132C256 140 282 150 300 176L312 194L314 236L324 236C336 190 330 150 312 132C318 92 286 66 254 78C240 62 214 60 196 68C160 74 142 110 152 144C140 176 144 210 157 236z', $h) . $sh('M254 78C286 66 318 92 312 132C330 150 336 190 324 236L314 236L312 194L300 176C282 150 256 140 236 132C262 128 270 104 254 78z') . $in('M176 124Q168 96 196 88Q224 84 226 104Q224 120 206 116M164 212Q156 178 176 156Q206 144 240 146', 6) . px_line('M274 116Q292 120 296 104Q294 88 276 92', px_mix($d, $l, .5), 5), null];
        case 'bun':
            return ["<circle cx='240' cy='48' r='40' fill='{$h}'/>" . $sh('M250 9A40 40 0 0 1 250 87C262 66 262 30 250 9z') . $in('M212 52Q214 28 236 20M226 60Q226 42 240 34', 5), px_path('M159 218C148 122 184 76 240 74C296 76 332 122 321 218L312 188C304 156 284 142 240 138C196 142 176 156 168 188z', $h) . $sh('M264 77C314 90 332 136 321 218L312 188C308 164 296 150 276 144C284 118 280 96 264 77z') . $in('M180 156Q188 114 222 90M200 148Q208 116 232 92M224 142Q230 116 240 96', 5) . px_line('M212 80Q240 90 268 80', '#B53A34', 7), null];
        case 'tail':
            return [px_path('M300 90C376 96 398 170 380 240C376 290 392 330 372 380C350 360 340 320 344 270C348 210 330 170 296 150z', $h) . $sh('M330 104C376 120 394 176 380 240C376 290 392 330 372 380C366 330 362 300 362 250C364 190 356 140 330 104z'), px_path('M159 220C146 120 184 74 240 74C300 74 334 122 321 218L312 190C302 162 284 150 262 146C232 160 196 162 176 178C170 190 170 204 168 220z', $h) . $sh('M266 78C318 92 332 140 321 218L312 190C304 168 292 156 276 150C286 124 282 98 266 78z') . $in('M182 156Q214 144 262 110M184 136Q212 124 246 96', 5), null];
        case 'braid':
            return [px_path('M160 180C150 240 150 280 160 310L320 310C330 280 330 240 320 180z', $d), px_path('M157 226C142 122 180 72 240 72C300 72 338 122 323 226L314 236L312 192C304 164 270 148 240 110C210 148 176 164 168 192L166 236z', $h) . $sh('M260 74C318 86 338 140 323 226L314 236L312 192C304 164 270 148 240 110C252 100 258 88 260 74z') . $in('M180 160Q188 120 224 96', 5) . px_path('M150 236C172 244 186 262 180 290C194 304 190 324 178 338C188 354 182 374 170 386C178 404 170 424 152 434C136 424 130 404 138 386C126 374 124 354 134 338C122 324 122 304 134 290C126 266 132 246 150 236z', $h) . $ink('M134 290Q160 296 180 270M180 290Q156 300 134 322M134 338Q160 344 184 318M178 338Q156 348 134 370M138 386Q160 390 178 366M170 386Q156 398 140 412', 5) . px_line('M140 430h26', '#B53A34', 8), null];
        case 'braids':
            $b = 'C172 244 182 262 176 286C188 300 184 318 174 330C184 346 178 366 166 376C174 394 164 412 150 420C136 412 130 394 138 376C126 366 124 346 134 330C122 318 122 300 134 286C126 264 134 246 150 236z';
            $x = 'M134 286Q160 292 176 268M176 286Q156 296 134 314M134 330Q160 336 180 312M174 330Q156 340 134 360M138 376Q158 380 174 358';
            return [px_path('M160 180C152 220 152 250 162 270L318 270C328 250 328 220 320 180z', $d) . px_path('M150 236' . $b, $h) . $ink($x, 5) . "<g transform='matrix(-1 0 0 1 480 0)'>" . px_path('M150 236' . $b, $d) . px_line($x, $h, 5) . px_line('M140 416h20', '#C9A03A', 8) . '</g>' . px_line('M140 416h20', '#C9A03A', 8), px_path('M157 236C142 122 180 74 240 74C300 74 338 122 323 236L312 236L312 190C304 162 270 146 240 112C210 146 176 162 168 190L168 236z', $h) . $sh('M260 76C318 88 338 140 323 236L312 236L312 190C304 162 270 146 240 112C252 102 258 90 260 76z') . $in('M180 158Q190 120 224 98M192 164Q206 138 230 118', 5), null];
    }
    return ['', '', ''];
}

/** Facial hair, on a face whose jaw is $f. */
function person_beard(string $kind, array $f, string $h, string $d, string $skin): string
{
    [$w, $j, $c, $e] = [$f['w'] - 1, $f['jaw'], $f['chin'], $f['end']];
    $full = fn (float $drop, float $wide): string => px_at("ML{$w} 226CL" . ($w - 1) . " 262 L" . ($j + 5) . " 284 L" . ($j + $wide) . " 304CL" . ($j + $wide - 6) . ' ' . ($e - 6 + $drop * .5) . " L" . ($c + 12 + $wide) . ' ' . ($e + 6 + $drop) . " 240 " . ($e + 10 + $drop) . "CR" . ($c + 12 + $wide) . ' ' . ($e + 6 + $drop) . " R" . ($j + $wide - 6) . ' ' . ($e - 6 + $drop * .5) . " R" . ($j + $wide) . " 304CR" . ($j + 5) . " 284 R" . ($w - 1) . " 262 R{$w} 226CR" . ($w - 12) . " 262 R46 272 R40 290CR24 284 R12 290 240 290CL12 290 L24 284 L40 290CL46 272 L" . ($w - 12) . " 262 L{$w} 226Z");
    $dark = fn (float $drop, float $wide): string => px_at('M246 292CR12 290 R24 284 R40 290CR46 272 R' . ($w - 12) . " 262 R{$w} 226CR" . ($w - 1) . " 262 R" . ($j + 5) . " 284 R" . ($j + $wide) . " 304CR" . ($j + $wide - 6) . ' ' . ($e - 6 + $drop * .5) . " R" . ($c + 12 + $wide) . ' ' . ($e + 6 + $drop) . ' 246 ' . ($e + 10 + $drop) . 'Z');
    $gap = px_path('M216 306Q240 300 264 306Q240 322 216 306z', px_mix($h, MCC_INK, .5));         // where the mouth is, drawn over again after
    $tache = 'M240 290C226 282 206 288 196 306C212 302 228 304 240 300C252 304 268 302 284 306C274 288 254 282 240 290z';
    return match ($kind) {
        'stubble' => px_path($full(-8, 0), $h, "opacity='.34'"),
        'pencil' => px_path('M237 294L204 302L206 306L237 299zM243 294L276 302L274 306L243 299z', $h),
        'moustache' => px_path($tache, $h) . px_path('M240 290C254 282 274 288 284 306C268 302 252 304 240 300z', $d),
        'walrus' => px_path('M240 286C220 276 192 290 184 326C200 330 216 322 240 316C264 322 280 330 296 326C288 290 260 276 240 286z', $h) . px_path('M240 286C260 276 288 290 296 326C280 330 264 322 240 316z', $d) . px_line('M208 298Q202 308 200 318M224 294Q220 304 218 314', px_mix($h, '#FFFFFF', .22), 4),
        'handlebar' => px_path('M240 290C224 280 206 294 190 298C178 300 170 292 172 282C160 294 170 314 192 312C212 310 226 304 240 302C254 304 268 310 288 312C310 314 320 294 308 282C310 292 302 300 290 298C274 294 256 280 240 290z', $h) . px_path('M240 290C256 280 274 294 290 298C302 300 310 292 308 282C320 294 310 314 288 312C268 310 254 304 240 302z', $d),
        'goatee' => px_path($tache, $h) . px_path(px_at("ML42 302CL40 330 L26 " . ($e + 14) . ' 240 ' . ($e + 20) . 'CR26 ' . ($e + 14) . " R40 330 R42 302CR30 316 R20 324 240 324CL20 324 L30 316 L42 302Z"), $h) . px_path(px_at('M250 290CR34 288 R42 298 R42 302CR40 330 R26 ' . ($e + 14) . ' 246 ' . ($e + 20) . 'L 246 324CR20 324 R30 316 R38 304Q262 302 246 300Z'), $d),
        'chinstrap' => px_path($tache, $h) . px_path($full(-2, 0) . px_at('ML' . ($w - 9) . " 262CL" . ($j - 6) . " 300 L" . ($j - 16) . " 334 240 336CR" . ($j - 16) . " 334 R" . ($j - 6) . " 300 R" . ($w - 9) . ' 262CR46 272 R40 290 R40 300L 240 288LL40 300CL40 290 L46 272 L' . ($w - 9) . ' 262Z'), $h, "fill-rule='evenodd'") . px_line('M240 326V340', $h, 10),
        'full' => px_path($full(10, 3), $h) . px_path($dark(10, 3), $d) . px_line('M186 296Q188 324 206 344M206 318Q210 336 222 350', px_mix($h, '#FFFFFF', .2), 5) . $gap,
        'long' => px_path($full(84, 5), $h) . px_path($dark(84, 5), $d) . px_line('M184 300Q190 350 214 392M204 326Q210 366 228 404M226 340V376', px_mix($h, '#FFFFFF', .2), 5) . $gap,
        'chops' => px_path(px_at("ML{$w} 220CL" . ($w + 5) . " 270 L" . ($j + 8) . " 312 L" . ($j - 14) . " 326CL" . ($j - 24) . ' 300 L' . ($w - 18) . ' 262 L' . ($w - 9) . ' 222Z'), $h) . px_path(px_at("MR{$w} 220CR" . ($w + 5) . " 270 R" . ($j + 8) . " 312 R" . ($j - 14) . " 326CR" . ($j - 24) . ' 300 R' . ($w - 18) . ' 262 R' . ($w - 9) . ' 222Z'), $d),
        default => '',
    };
}

function person_specs(string $kind, string $u): string
{
    $k = '#141216';
    $glass = "fill='#DCE6E6' fill-opacity='.2'";
    $arms = px_line('M182 218L160 212M298 218L320 212', $k, 5);
    $glint = px_path('M190 212l10-8h8l-20 22zM264 212l10-8h8l-20 22z', '#FFF', "opacity='.75'");
    return match ($kind) {
        'round' => $arms . "<g {$glass} stroke='{$k}' stroke-width='6'><circle cx='203' cy='224' r='26'/><circle cx='277' cy='224' r='26'/></g>" . px_line('M229 219Q240 212 251 219', $k, 6) . $glint,
        'square' => $arms . "<path d='M176 206h54v28q0 10-10 10h-34q-10 0-10-10zM250 206h54v28q0 10-10 10h-34q-10 0-10-10z' {$glass} stroke='{$k}' stroke-width='8' stroke-linejoin='round'/>" . px_line('M230 214h20', $k, 8) . $glint,
        'wing' => $arms . "<path d='M166 198Q200 204 230 210Q232 246 204 246Q176 246 166 198zM314 198Q280 204 250 210Q248 246 276 246Q304 246 314 198z' {$glass} stroke='#7A1F2B' stroke-width='8' stroke-linejoin='round'/>" . px_line('M230 214h20', '#7A1F2B', 8) . $glint,
        'half' => px_line('M182 236L160 216M298 236L320 216', '#B98A2E', 4) . "<path d='M178 234h50a25 21 0 0 1-50 0zM252 234h50a25 21 0 0 1-50 0z' {$glass} stroke='#B98A2E' stroke-width='5' stroke-linejoin='round'/>" . px_line('M228 236Q240 230 252 236', '#B98A2E', 5),
        'dark' => $arms . px_path('M172 204h60v18q0 26-28 26t-32-28zM248 204h60v16q-4 28-32 28t-28-26z', $k) . px_line('M230 208h20', $k, 8) . px_path('M182 210h18l-14 20zM258 210h18l-14 20z', '#8B9AA0', "opacity='.8'"),
        'darkround' => $arms . "<g fill='{$k}' stroke='#8C6B2A' stroke-width='4'><circle cx='203' cy='225' r='26'/><circle cx='277' cy='225' r='26'/></g>" . px_line('M229 219Q240 212 251 219', '#8C6B2A', 5) . px_path('M188 222l14-14h8l-20 24zM262 222l14-14h8l-20 24z', '#8B9AA0', "opacity='.8'"),
        'monocle' => "<circle cx='277' cy='225' r='25' {$glass} stroke='#C79A34' stroke-width='6'/>" . px_line('M300 236Q322 290 306 360', '#C79A34', 3) . px_path('M264 216l12-10h7l-19 20z', '#FFF', "opacity='.8'"),
        'patch' => px_line('M158 178L322 204M250 206L160 262', $k, 6) . px_path('M248 204Q280 194 306 208Q308 246 278 250Q250 246 248 204z', $k) . px_line('M262 212Q278 208 294 214', '#4A464E', 3),
        default => '',
    };
}

/** What life has done lately, on top of what they chose: 'eye', 'plaster', 'tan', 'pale', 'soot', 'kiss', 'stitches'. */
function person_signs(array $signs, array $f): string
{
    $o = '';
    foreach ($signs as $s) {
        $o .= match ($s) {
            'eye' => px_path('M176 214Q200 194 228 212Q232 242 206 250Q178 248 176 214z', '#4A1F45', "opacity='.6'") . px_path('M182 236Q204 252 226 236Q222 256 204 256Q188 254 182 236z', '#7B6A2A', "opacity='.55'"),
            'plaster' => "<g transform='rotate(-24 196 266)'><path d='M172 257h48q6 0 6 9t-6 9h-48q-6 0-6-9t6-9z' fill='#E9D9BC'/><path d='M188 257h16v18h-16z' fill='#CDB78F'/></g>",
            'stitches' => px_line('M180 160L214 172', '#7A2A28', 5) . px_line('M184 154l-2 14M194 158l-2 14M204 162l-2 14', '#1C1418', 3.4),
            'soot' => px_path('M172 250q18-8 40 2-8 12-26 12t-14-14zM222 150q26-10 44 2-14 14-30 10-14-2-14-12zM216 330q18 8 40-2-6 16-22 16t-18-14z', '#1B1719', "opacity='.5'"),
            'kiss' => "<g transform='rotate(-18 188 272)' fill='#C2263A'><path d='M172 270q8-10 16-4 8-6 16 4-8 3-16 2-8 1-16-2zM174 275q14 5 28 0-6 11-14 11t-14-11z'/></g>",
            default => '',
        };
    }
    return $o;
}

/** The head alone, on the 480 square: [behind the shoulders, neck, head]. */
function person_head(array $p, string $u): array
{
    $f = person_frame($p);
    [$w, $n, $end] = [$f['w'], $f['neck'], $f['end']];
    $skin = MCC_PERSON_SKIN[$p['skin']];
    if (in_array('tan', $p['signs'], true)) {
        $skin = px_mix($skin, '#A8562A', .3);
    } elseif (in_array('pale', $p['signs'], true)) {
        $skin = px_mix($skin, '#B9C0B4', .28);
    }
    $deep = hexdec(substr($skin, 1, 2)) < 0x8C;
    $shade = px_mix($skin, '#241019', $deep ? .52 : .5);                    // the side away from the lamp
    $mid = px_mix($skin, $shade, .5);
    $lit = px_mix($skin, '#FFE9C4', $deep ? .24 : .42);
    $line = px_mix($shade, MCC_INK, .45);
    $tint = MCC_PERSON_TINT[$p['tint']];
    if ($p['age'] === 'old' && !in_array($p['tint'], ['steel', 'white', 'platinum'], true)) {
        $tint = px_mix($tint, '#A7A49C', .35);
    }
    $hd = px_mix($tint, '#0C0A10', .55);
    $hl = px_mix($tint, '#FFE7C0', .34);
    $k = $w / 80;
    [$back, $over, $under] = person_hair($p['hair'], $tint, $hd, $hl, $u);
    $piece = clothes_piece($p['wear']['hat'] ?? '');
    $hat = $piece === null ? null : hat_draw($piece['style'], $piece['col'], $u);
    $fit = fn (string $svg): string => $svg === '' || abs($k - 1) < .01 ? $svg : "<g transform='matrix(" . round($k, 3) . ' 0 0 1 ' . round(240 - 240 * $k, 1) . " 0)'>{$svg}</g>";
    if ($hat !== null) {
        $over = $hat['hides'] ? '' : ($under ?? "<g clip-path='url(#h{$u})'>{$over}</g>");
        $back = $hat['hides'] ? '' : ($back === '' ? '' : "<g clip-path='url(#h{$u})'>{$back}</g>");
    }

    $o = '';
    // ears, then the face and its shadow
    if (!in_array($p['hair'], ['bob', 'veil', 'long', 'ripple', 'cloud', 'waves', 'locs'], true) && !($hat['hides'] ?? false)) {
        $o .= px_path(px_at('ML' . ($w - 4) . ' 212CL' . ($w + 16) . ' 200 L' . ($w + 16) . ' 252 L' . ($w - 6) . ' 256Z'), $skin) . px_line(px_at('ML' . ($w + 3) . ' 220Q' . (240 - $w - 9) . ' 232 L' . ($w + 1) . ' 244'), $mid, 4)
            . px_path(px_at('MR' . ($w - 4) . ' 212CR' . ($w + 16) . ' 200 R' . ($w + 16) . ' 252 R' . ($w - 6) . ' 256Z'), $shade);
    }
    $face = person_outline($f);
    [$nw, $tip, $ridge, $end_n] = ['straight' => [17, 280, 250, 0], 'narrow' => [13, 282, 247, 0], 'broad' => [24, 281, 253, 0], 'button' => [15, 274, 248, -3], 'hooked' => [17, 289, 256, 5], 'broken' => [19, 281, 257, 0]][$p['nose']];
    $dent = $p['nose'] === 'broken' ? 'L262 236L250 250L' : 'L';
    $o .= "<g clip-path='url(#f{$u})'>" . px_path('M120 60h240v340H120z', $skin);
    if ($p['mark'] === 'patches') {
        $o .= px_path('M150 246Q186 232 200 262Q210 292 184 300Q176 330 150 320zM214 90Q250 104 236 140Q250 160 226 170Q206 158 212 140Q190 120 214 90zM218 318Q246 326 256 372L206 372Q204 340 218 318z', px_mix('#F4DCC8', $skin, .12));
    }
    if (in_array($p['shape'], ['sharp', 'long'], true) || in_array($p['age'], ['worn', 'old'], true)) {       // hollow under the cheekbone
        $o .= px_path(px_at('ML' . $w . ' 256CL' . ($w - 14) . ' 268 L48 284 L40 312CL50 306 L' . ($w - 8) . ' 300 L' . $w . ' 288Z'), $mid, "opacity='.75'");
    }
    $o .= px_path(px_at('ML' . ($w - 9) . ' 244Q' . (240 - 48) . ' 234 L26 248Q' . (240 - 44) . ' 262 L' . ($w - 9) . ' 244Z'), $lit, "opacity='.7'")
        . px_path('M186 128Q206 106 236 108Q214 128 204 160Q188 150 186 128z', $lit, "opacity='.45'");
    $edge = "M264 60C288 116 282 164 266 184C254 190 247 200 249 212{$dent}{$ridge} " . ($tip - 18) . 'C' . (246 + $nw) . ' ' . ($tip - 10) . ' ' . (244 + $nw * .8) . ' ' . ($tip + 5) . ' 243 ' . ($tip + 7) . 'C240 296 244 299 249 303C254 309 250 318 243 325C254 334 258 344 248 390L400 390L400 60z';
    $o .= px_path($edge, $shade);
    if ($p['mark'] === 'patches') {
        $o .= px_path('M288 262Q318 250 340 270L330 330Q300 320 292 300Q280 280 288 262z', px_mix(px_mix('#F4DCC8', '#241019', .5), $shade, .1));
    }
    $o .= px_path('M264 241Q284 238 304 243Q302 262 279 290Q268 268 264 241z', $mid);                          // the light that gets past the nose
    if ($p['build'] === 'heavy') {
        $o .= px_line('M200 ' . ($end - 8) . 'Q240 ' . ($end + 6) . ' 280 ' . ($end - 8), $line, 4, "opacity='.5'");
    }
    if ($p['mark'] === 'freckles') {
        $o .= "<g fill='" . px_mix($skin, '#7A3414', .6) . "' opacity='.75'>" . implode('', array_map(fn (array $c): string => "<circle cx='{$c[0]}' cy='{$c[1]}' r='{$c[2]}'/>", [[180, 250, 3], [190, 258, 2.6], [200, 250, 3], [210, 259, 2.6], [186, 268, 2.4], [202, 268, 2.8], [218, 251, 2.4], [230, 256, 2.4], [240, 250, 2.6], [174, 260, 2.4], [272, 256, 2.6], [284, 250, 2.4], [280, 266, 2.4]])) . '</g>';
    }
    if ($p['scar'] === 'burn') {
        $o .= px_path('M150 230Q176 224 186 250Q204 262 192 284Q200 312 178 322Q160 330 150 300z', px_mix($skin, '#A2433A', .45), "opacity='.85'") . px_line('M164 246Q176 256 170 272M180 272Q172 292 180 308M160 288Q168 296 164 310', px_mix($skin, '#6E241F', .6), 3);
    }
    $o .= '</g>';

    // nose
    $o .= px_path('M' . (240 - $nw) . ' ' . ($tip - 2) . 'Q' . (240 - $nw - 3) . ' ' . ($tip + 7) . ' ' . (240 - $nw + 7) . ' ' . ($tip + 5) . 'Q240 ' . ($tip + 13 + $end_n) . ' ' . (240 + $nw - 5) . ' ' . ($tip + 5) . 'Q240 ' . ($tip + 4) . ' ' . (240 - $nw) . ' ' . ($tip - 2) . 'z', $line)
        . px_path("M236 226L243 226L" . ($ridge - 4) . ' ' . ($tip - 18) . 'Q246 ' . ($tip - 8) . ' 238 ' . ($tip - 10) . 'z', $lit, "opacity='.6'");
    if ($p['nose'] === 'broken') {
        $o .= px_line('M244 238L252 247', $line, 4, "opacity='.7'");
    }
    // mouth
    [$mw, $curve, $upper, $lower] = ['level' => [24, 0, 5, 9], 'full' => [24, 0, 9, 14], 'thin' => [25, -1, 2, 5], 'smirk' => [25, 2, 5, 9], 'smile' => [29, 6, 5, 9], 'down' => [24, -4, 5, 8]][$p['mouth']];
    $lip = ['red' => '#B3202E', 'full' => '#B3202E', 'plum' => '#6A1C3C', 'dusk' => '#6A1C3C', 'rose' => '#C4606A'][$p['paint']] ?? '';
    $ly = 309 - $curve * .5;
    $r_y = $p['mouth'] === 'smirk' ? $ly + 1 : $ly - $curve;
    $l_y = $p['mouth'] === 'smirk' ? $ly - 7 : $ly - $curve;
    $ml = 240 - $mw;
    $mr = 240 + $mw - 2;
    $lips = fn (string $c1, string $c2, string $op): string =>
        px_path("M{$ml} {$l_y}Q228 " . ($ly - $upper * 1.8) . " 240 " . ($ly - $upper) . 'Q250 ' . ($ly - $upper * 1.8) . " {$mr} {$r_y}Q240 " . ($ly + 4) . " {$ml} {$l_y}z", $c1, "opacity='{$op}'") . px_path("M" . ($ml + 5) . ' ' . ($l_y + 1) . "Q240 " . ($ly + $lower * 2) . ' ' . ($mr - 5) . ' ' . ($r_y + 1) . 'Q240 ' . ($ly + 4) . ' ' . ($ml + 5) . ' ' . ($l_y + 1) . 'z', $c2, "opacity='{$op}'");
    $mouth = $lip !== '' ? $lips(px_mix($lip, MCC_INK, .16), $lip, '1') . px_path('M222 ' . ($ly + $lower * .45) . 'q9 3 16 1l-1 4q-9 1-15-5z', px_mix($lip, '#FFFFFF', .5), "opacity='.8'") . px_path('M244 ' . ($ly + 3) . 'L' . ($mr - 5) . ' ' . ($r_y + 1) . 'Q250 ' . ($ly + $lower * 1.5) . ' 244 ' . ($ly + $lower) . 'z', px_mix($lip, MCC_INK, .5))
        : $lips(px_mix($skin, '#5A1E22', $deep ? .5 : .55), px_mix($skin, '#9A3E38', $deep ? .34 : .4), '.9') . px_path('M246 ' . ($ly + 3) . 'L' . ($mr - 5) . ' ' . ($r_y + 1) . 'Q252 ' . ($ly + $lower * 1.5) . ' 246 ' . ($ly + $lower) . 'z', $shade, "opacity='.7'");
    $mouth .= px_line("M{$ml} {$l_y}Q240 " . ($ly + 4 + $curve * .6) . " {$mr} {$r_y}", MCC_INK, $lip === '' ? 4.4 : 3);
    if ($p['mouth'] === 'smirk' || $p['mouth'] === 'smile') {
        $mouth .= px_line('M' . ($ml - 6) . ' ' . ($l_y - 9) . 'Q' . ($ml - 11) . ' ' . $l_y . ' ' . ($ml - 5) . ' ' . ($l_y + 8), $line, 3, "opacity='.7'");
    }
    // the years
    if ($p['age'] !== 'young') {
        $a = ['grown' => .32, 'worn' => .6, 'old' => .75][$p['age']];
        $o .= px_line('M' . (240 - $nw - 6) . ' 280Q' . (240 - $nw - 20) . ' 292 ' . ($ml - 8) . ' ' . ($p['age'] === 'grown' ? 298 : 316), $line, $p['age'] === 'grown' ? 3 : 4, "opacity='{$a}'");
        if ($p['age'] !== 'grown') {
            $o .= px_line('M196 162Q222 156 250 160' . ($p['age'] === 'old' ? 'M190 146Q224 138 258 144M202 176Q222 172 240 175' : ''), $line, 3, "opacity='.45'") . px_line('M233 194l-3 10M246 194l2 10', $line, 3, "opacity='.5'");
        }
    }
    // the hollow between lip and chin
    $o .= px_path('M226 ' . ($ly + $lower + 9) . 'Q240 ' . ($ly + $lower + 16) . ' 252 ' . ($ly + $lower + 9) . 'Q240 ' . ($ly + $lower + 9) . ' 226 ' . ($ly + $lower + 9) . 'z', $mid);

    $beard = $p['beard'];
    $big = in_array($beard, ['full', 'long'], true);
    $o .= $big ? person_beard($beard, $f, $tint, $hd, $skin) . $mouth : $mouth . person_beard($beard, $f, $tint, $hd, $skin);

    $o .= person_eye($p, 1, $skin, $shade, $line) . person_eye($p, -1, $skin, $shade, $line);
    $brow = px_mix($tint, MCC_INK, in_array($p['tint'], ['white', 'steel'], true) ? .25 : (in_array($p['tint'], ['blond', 'platinum', 'honey'], true) ? .5 : .55));
    $o .= person_brow($p, 1, $brow) . person_brow($p, -1, px_mix($brow, MCC_INK, .5));
    $cut = px_mix($skin, '#FFE9DC', .45);
    $o .= match ($p['scar']) {
        'brow' => px_line('M188 176L200 212', $cut, 7) . px_line('M191 178L202 211', '#9A4A40', 2),
        'eye' => px_line('M190 170Q204 220 196 268', $cut, 6) . px_line('M193 172Q207 220 199 266', '#8C3B34', 2.4),
        'cheek' => px_line('M172 248Q196 262 214 290', $cut, 6.5) . px_line('M173 251Q196 265 213 291', '#8C3B34', 2.6) . px_line('M182 248l-4 10M194 256l-5 10M205 268l-7 8', '#8C3B34', 2.4),
        'lip' => px_line('M226 290L219 326', $cut, 5) . px_line('M228 290L221 326', '#8C3B34', 2.2),
        'nose' => px_line('M216 244L262 252', $cut, 6) . px_line('M217 247L261 255', '#8C3B34', 2.4),
        'chin' => px_line('M222 336L246 350', $cut, 5.5) . px_line('M223 339L245 352', '#8C3B34', 2.2),
        default => '',
    };
    $o .= match ($p['mark']) { 'spot' => "<circle cx='211' cy='294' r='4.4' fill='#24130F'/>", 'dots' => "<g fill='#1D2A3A'><circle cx='178' cy='240' r='3.4'/><circle cx='186' cy='246' r='3.4'/><circle cx='178' cy='252' r='3.4'/></g>", default => '' };
    $o .= person_signs($p['signs'], $f);
    if ($hat !== null && $hat['shadow'] > 0) {               // the brim keeps the lamp off the forehead
        $y = $hat['shadow'];
        $o .= "<g clip-path='url(#f{$u})'>" . px_path("M100 60H380V{$y}Q300 " . ($y - 6) . ' 240 ' . ($y + 8) . 'Q190 ' . ($y + 18) . ' 100 ' . ($y - 2) . 'z', px_mix($shade, '#0B0710', .55), "opacity='.62'") . '</g>';
    }
    $o .= $fit($over);
    $specs = person_specs($p['specs'], $u);
    $ears = clothes_piece($p['wear']['ears'] ?? '');
    $o .= $ears === null || ($hat['hides'] ?? false) ? '' : ears_draw($ears['style'], $ears['col'], $w);
    $o .= $specs;
    $bite = clothes_piece($p['wear']['mouth'] ?? '');
    $o .= $bite === null ? '' : mouth_draw($bite['style'], $bite['col']);
    $o .= $hat === null ? '' : $fit($hat['front']);

    $neck = px_path(px_at("ML{$n} 290LL" . ($n + 2) . " 366LL" . ($n + 22) . " 400LR" . ($n + 22) . " 400LR" . ($n + 2) . " 366LR{$n} 290Z"), $skin)
        . px_path(px_at("ML{$n} 318Q" . (240 - $n * .3) . " 372 240 376L 236 420LR" . ($n + 30) . " 420LR{$n} 290LL{$n} 290Z"), px_mix($shade, MCC_INK, .22))
        . px_line(px_at('ML' . ($n - 12) . ' 356Q' . (240 - 22) . ' 380 L10 392'), $mid, 5, "opacity='.7'");
    $neck .= match ($p['mark']) {
        'star' => px_path('M208 352l5 10 11 1-8 8 2 11-10-5-10 5 2-11-8-8 11-1z', '#1C2C40', "opacity='.85'"),
        'swallow' => px_path('M188 350q12 2 18 10 10-8 22-6-10 6-14 14l8 10-14-6-10 6 2-12q-4-10-12-16z', '#1C2C40', "opacity='.85'"),
        default => '',
    };
    $clip = "<clipPath id='f{$u}'>" . "<path d='{$face}'/></clipPath>" . ($hat !== null ? "<clipPath id='h{$u}'><path d='M0 {$hat['line']}H480V480H0z'/></clipPath>" : '');
    $behind = $fit(($hat['back'] ?? '') . $back);
    return [$behind, $neck, $o, $clip, $f, $skin, $shade];
}

/** The inside of a portrait, on the 480 square. $bare leaves the backdrop out. */
function person_bust(array $p, string $u, bool $bare = false): string
{
    [$behind, $neck, $head, $clip, $f, $skin, $shade] = person_head($p, $u);
    [$turn, $dy] = ['level' => ['', 0], 'tilt' => ["rotate(-5 240 340)", 0], 'chin' => ["rotate(3 240 340)", -6], 'low' => ['rotate(2 240 340)', 9]][$p['air']];
    $move = trim(($dy !== 0 ? "translate(0 {$dy})" : '') . ' ' . $turn);
    $g = fn (string $svg): string => $move === '' || $svg === '' ? $svg : "<g transform='{$move}'>{$svg}</g>";
    $coat = clothes_piece($p['wear']['coat'] ?? '') ?? clothes_piece('braces');
    return "<defs>{$clip}</defs>" . ($bare ? '' : person_back($p['light'], $u)) . $g($behind) . $neck . coat_draw($coat, $p, $f, $skin, $shade, $u) . $g($head);
}

/** A person's portrait as a whole SVG, 96 by 96 on the outside. $extra is drawn over it. */
function person_svg(array $look, string $extra = ''): string
{
    $p = person_clean($look);
    $u = substr(md5(json_encode($p) . $extra), 0, 6);        // names inside the picture, so that several can share a page
    return "<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 96 96'><g transform='scale(.2)'>" . person_bust($p, $u) . $extra . '</g></svg>';
}
