<?php
declare(strict_types=1);

/**
 * LMCodes: what hangs on the wall. The crest, built from five choices written as "heater.bend.oxblood.brass.key"; the
 * portrait of somebody who has retired; and the family tree with all of them in it. Drawn in code, nothing uploaded.
 */
const MCC_CREST_INK = ['oxblood' => '#7E2A26', 'midnight' => '#22304E', 'bottle' => '#1F4A3A', 'soot' => '#26262B', 'brass' => '#C9992E', 'bone' => '#E4D8BC', 'slate' => '#5C6B76', 'plum' => '#4B2A4A', 'rust' => '#A9552B', 'teal' => '#2E6E70'];
/** On a square 100 wide: the outline. */
const MCC_CREST_SHAPES = [
    'heater' => ['Shield', 'M10 8H90V46C90 72 70 88 50 96C30 88 10 72 10 46z'],
    'round' => ['Seal', 'M50 6A44 44 0 1050 94A44 44 0 1050 6z'],
    'lozenge' => ['Lozenge', 'M50 3L95 50L50 97L5 50z'],
    'badge' => ['Badge', 'M50 4L62 12H86V38L96 52L84 78L50 96L16 78L4 52L14 38V12H38z'],
    'banner' => ['Banner', 'M12 6H88V94L50 78L12 94z'],
];
/** The second colour's part of the field. */
const MCC_CREST_FIELDS = [
    'plain' => ['Plain', ''], 'pale' => ['Halved', 'M50 0H100V100H50z'], 'fess' => ['Band', 'M0 36H100V66H0z'], 'bend' => ['Sash', 'M-6 14L14 -6L106 86L86 106z'], 'chevron' => ['Roof', 'M0 78L50 32L100 78V100L50 54L0 100z'],
    'quarter' => ['Quartered', 'M50 0H100V50H50zM0 50H50V100H0z'], 'chief' => ['Capped', 'M0 0H100V30H0z'], 'rays' => ['Rays', 'M50 50L30 -10H70zM50 50L110 30V70zM50 50L70 110H30zM50 50L-10 70V30z'],
];
/** The thing in the middle: name, one path, drawn on the same square, filled even-odd. */
const MCC_CREST_CHARGES = [
    'key' => ['Key', 'M50 20A13 13 0 1050 46A13 13 0 1050 20zM50 27A6 6 0 1150 39A6 6 0 1150 27zM46 45H54V78H46zM54 60H64V66H54zM54 70H68V76H54z'],
    'hat' => ['Hat', 'M22 60Q50 50 78 60Q74 68 50 68T22 60zM34 55L37 34Q50 24 56 32Q64 26 66 36L67 55Q50 49 34 55z'],
    'crow' => ['Crow', 'M24 44L36 38Q40 28 50 30Q60 32 60 44L80 66L62 62L56 70V80H52V70H48V80H44V68Q34 60 36 46z'],
    'dagger' => ['Dagger', 'M46 18H54V30H46zM34 32H66V38H34zM45 40H55V68L50 82L45 68z'],
    'anchor' => ['Anchor', 'M50 18A7 7 0 1050 32A7 7 0 1050 18zM47 32H53V40H64V46H53V70Q66 68 70 56L76 62Q70 80 50 80T24 62L30 56Q34 68 47 70V46H36V40H47z'],
    'rose' => ['Rose', 'M50 22Q60 22 60 32Q72 30 73 41Q74 52 62 53Q64 62 54 63V82H47V63Q36 62 38 53Q26 52 27 41Q28 30 40 32Q40 22 50 22zM50 36A6 6 0 1150 48A6 6 0 1150 36z'],
    'wheel' => ['Wheel', 'M50 22A28 28 0 1050 78A28 28 0 1050 22zM50 29A21 21 0 1147 29.2V44A6 6 0 0144 47H29.200A21 21 0 0147 29.200zM29.200 53H44A6 6 0 0147 56V70.800A21 21 0 0129.200 53zM53 70.800V56A6 6 0 0156 53H70.800A21 21 0 0153 70.800zM70.800 47H56A6 6 0 0153 44V29.200A21 21 0 0170.800 47z'],
    'cat' => ['Cat', 'M32 24L42 34H58L68 24V52Q68 66 58 70V80H42V70Q32 66 32 52zM40 46A3.500 3.500 0 1140 53A3.500 3.500 0 1140 46zM60 46A3.500 3.500 0 1160 53A3.500 3.500 0 1160 46zM47 57H53L50 61z'],
    'tower' => ['Tower', 'M34 22H42V28H46V22H54V28H58V22H66V38H62V78H38V38H34zM46 60H54V78H46zM47 44H53V52H47z'],
    'coin' => ['Coins', 'M30 60H70V66H30zM30 69H70V75H30zM34 51H74V57H34zM28 42H68V48H28zM33 33H73V39H33zM30 24H70V30H30z'],
    'eye' => ['Eye', 'M18 50Q50 20 82 50Q50 80 18 50zM50 37A13 13 0 1150 63A13 13 0 1150 37zM50 44A6 6 0 1050 56A6 6 0 1050 44z'],
    'bottle' => ['Bottle', 'M45 18H55V36Q64 40 64 50V80H36V50Q36 40 45 36zM41 54H59V68H41z'],
];

/** The five parts of a crest, or null if it is not one. */
function crest_parts(string $crest): ?array
{
    $p = explode('.', $crest);
    return count($p) === 5 && isset(MCC_CREST_SHAPES[$p[0]], MCC_CREST_FIELDS[$p[1]], MCC_CREST_INK[$p[2]], MCC_CREST_INK[$p[3]], MCC_CREST_CHARGES[$p[4]]) ? $p : null;
}

function crest_ok(string $crest): bool
{
    $p = crest_parts($crest);
    return $p !== null && $p[2] !== $p[3];
}

function crest_svg(string $crest, int $size = 96): string
{
    static $n = 0;
    [$shape, $field, $a, $b, $charge] = crest_parts($crest) ?? ['heater', 'plain', 'soot', 'brass', 'key'];
    $id = 'cr' . ++$n;
    $d = MCC_CREST_SHAPES[$shape][1];
    return "<svg class='crest' viewBox='0 0 100 100' width='{$size}' height='{$size}' aria-hidden='true'><clipPath id='{$id}'><path d='{$d}'/></clipPath><g clip-path='url(#{$id})'><path class='c-a' d='M0 0H100V100H0z' fill='" . MCC_CREST_INK[$a] . "'/><path class='c-b' d='"
        . MCC_CREST_FIELDS[$field][1] . "' fill='" . MCC_CREST_INK[$b] . "'/><path d='M50 0H100V100H50z' opacity='.12'/></g><path class='c-c' d='" . MCC_CREST_CHARGES[$charge][1] . "' fill='#F0E6CC' stroke='#141416' stroke-width='4' stroke-linejoin='round' paint-order='stroke' fill-rule='evenodd'/><path class='c-s' d='{$d}' fill='none' stroke='#C9992E' stroke-width='3.500'/></svg>";
}

/** The player's face as it is today, as an SVG file, to be kept when they retire. */
function family_face(int $userid): string
{
    return art_face($userid);
}

/** What is behind somebody who has retired, on a square 100 wide. */
function family_backdrop(string $place): string
{
    return match ($place) {
        'sea' => "<path d='M0 0H100V100H0z' fill='#56707A'/><path d='M0 46H100V100H0z' fill='#2E4650'/><path d='M8 56h18M34 62h26M70 54h20M12 72h30' stroke='#8FA9AE' stroke-width='1.5'/><path d='M14 22q5 -5 9 0q4 -5 9 0M68 14q4 -4 7 0q3 -4 7 0' stroke='#E9E3CF' stroke-width='1.6' fill='none'/>",
        'vines' => "<path d='M0 0H100V100H0z' fill='#B88A52'/><circle cx='78' cy='24' r='11' fill='#F1CF85'/><path d='M0 60Q40 30 100 52V100H0z' fill='#5B6638'/><path d='M0 74Q40 46 100 66M0 88Q40 62 100 82' stroke='#3B4625' stroke-width='4' stroke-dasharray='3 5' fill='none'/>",
        'cinema' => "<path d='M0 0H100V100H0z' fill='#2A1520'/><path d='M0 0H12Q18 40 10 100H0zM100 0H88Q82 40 90 100H100zM18 0H26Q30 30 22 60H14Q22 30 18 0zM82 0H74Q70 30 78 60H86Q78 30 82 0z' fill='#7E2A26'/><path d='M50 0L100 70V100H0V70z' fill='#F2CF6B' opacity='.16'/>",
        default => "<path d='M0 0H100V100H0z' fill='#7D8B7E'/><path d='M0 40Q30 24 60 38T100 32V70H0z' fill='#4F5F4E'/><path d='M0 64H100V100H0z' fill='#33443F'/><path d='M4 58H60L66 66H8z' fill='#7E2A26'/><path d='M12 50H46V58H12z' fill='#C9992E'/><path d='M18 52h5v4h-5zM29 52h5v4h-5z' fill='#141416'/>",
    };
}

/**
 * A portrait, 100 wide and 124 high with its frame and its nail. $elder is a row of v4_family_elders. The face is the one
 * they had, with reading glasses: everybody gives in to them in the end.
 */
function family_portrait(array $elder, bool $frame = true): string
{
    $face = 'data:image/svg+xml;base64,' . base64_encode((string)$elder['face']);
    $gilt = (int)$elder['gilt'] === 1;
    [$edge, $in, $lit] = $gilt ? ['#C9992E', '#8A6417', '#F2CF6B'] : ['#4A3420', '#2E2013', '#6E5132'];
    $picture = family_backdrop((string)$elder['place']) . "<g><image href='{$face}' x='8' y='14' width='84' height='84' style='mix-blend-mode:luminosity' opacity='.35'/><image href='{$face}' x='8' y='14' width='84' height='84' clip-path='inset(0 round 42px 42px 0 0)' opacity='.9'/>"
        . "<g fill='none' stroke='#1A1410' stroke-width='1.500'><circle cx='43' cy='55' r='5.500'/><circle cx='57' cy='55' r='5.500'/><path d='M48.500 54h3M37.500 54l-6 -2M62.500 54l6 -2'/></g></g>";
    if (!$frame) {
        return $picture;
    }
    return "<path d='M50 1L30 14H70z' fill='none' stroke='#8C8880' stroke-width='1.2'/><circle cx='50' cy='2' r='2.200' fill='#C9C2B0'/><path d='M0 12H100V124H0z' fill='{$edge}'/><path d='M0 12L10 22M100 12L90 22M0 124L10 114M100 124L90 114' stroke='{$in}' stroke-width='1.500'/><path d='M3 15H97' stroke='{$lit}' stroke-width='1.500'/>"
        . "<path d='M9 21H91V115H9z' fill='{$in}'/><svg x='11' y='23' width='78' height='90' viewBox='0 4 100 94' preserveAspectRatio='xMidYMid slice'>{$picture}</svg>";
}

/** One portrait by itself. */
function family_portrait_svg(array $elder, int $width = 150, string $class = 'hung'): string
{
    return "<svg class='{$class}' viewBox='-3 -2 106 130' width='{$width}' height='" . (int)round($width * 130 / 106) . "' role='img' aria-label='Portrait of " . e((string)$elder['name']) . "'>" . family_portrait($elder) . '</svg>';
}

/**
 * The tree. The founder hangs lowest, by the roots; each generation is a branch higher on the other side; whoever is alive
 * now is at the top, with an empty frame above them for what comes next. Everything is drawn from the number of generations.
 */
function family_tree(array $f, array $elders, string $living, int $level, string $spouse, string $q = ''): string
{
    $w = 380;
    $step = 172;
    $n = count($elders);
    $h = 140 + ($n + 1) * $step;
    $ground = $h - 46;
    $r = art_random((int)$f['userid'] * 17 + 3);
    $o = "<svg class='tree' viewBox='0 0 {$w} {$h}' role='group' aria-label='The " . e((string)$f['name']) . " family tree'>";
    // the trunk leans a little, never the same way twice
    $trunk = [];
    for ($y = $ground; $y > 120; $y -= 50) {
        $trunk[] = [190 + $r(-9, 9), $y];
    }
    $trunk[] = [190, 84];
    $line = function (array $pts, float $from, float $to): string {
        $left = $right = [];
        $last = max(1, count($pts) - 1);
        foreach ($pts as $i => [$x, $y]) {
            $half = $from + ($to - $from) * $i / $last;
            $left[] = round($x - $half, 1) . ' ' . $y;
            array_unshift($right, round($x + $half, 1) . ' ' . $y);
        }
        return 'M' . implode('L', array_merge($left, $right)) . 'z';
    };
    $o .= "<path d='M20 {$ground}Q190 " . ($ground - 26) . " 360 {$ground}L380 {$h}H0z' fill='#1D1D21'/><path d='M176 " . ($ground - 6) . "Q150 " . ($ground + 6) . " 118 " . ($ground + 24) . "M204 " . ($ground - 6) . "Q236 " . ($ground + 8) . " 262 " . ($ground + 26) . "M190 {$ground}Q186 " . ($ground + 18) . " 176 " . ($ground + 34) . "' stroke='#5A4027' stroke-width='9' stroke-linecap='round' fill='none'/>";
    $leaf = '';
    $limbs = '';
    $hang = '';
    $y = $ground - 70;
    foreach ([...$elders, null] as $i => $el) {
        $side = $i % 2 === 0 ? -1 : 1;
        $cx = 190 + $side * 92;
        $limbs .= "<path d='M190 " . ($y + 6) . 'Q' . (190 + $side * 40) . ' ' . ($y - 40) . ' ' . (190 + $side * 150) . ' ' . ($y - 72) . "' stroke='#5A4027' stroke-width='" . max(6, 13 - $i) . "' stroke-linecap='round' fill='none'/>";
        for ($k = 0; $k < 11; $k++) {
            $lx = 190 + $side * $r(56, 176);
            $ly = $y - 74 + $r(-26, 14);
            $leaf .= "<path d='M{$lx} {$ly}q8 -9 17 -3q-6 10 -17 3z' transform='rotate(" . $r(0, 340) . " {$lx} {$ly})' fill='" . ['#3E5A3A', '#54713F', '#7A7A36', '#A9772F'][$r(0, 3)] . "'/>";
        }
        $name = e(substr($el === null ? $living : (string)$el['name'], 0, 18));
        $tx = $cx - 50;
        $other = 190 - $side * 92;
        $hang .= $el === null
            ? "<g class='now' transform='translate({$tx} " . ($y - 62) . ")'><path d='M0 12H100V124H0z' fill='#C9992E'/><path d='M8 20H92V116H8z' fill='#141416'/><image href='art.php?k=face&amp;id={$f['userid']}&amp;v=1' x='8' y='20' width='84' height='96' preserveAspectRatio='xMidYMid slice'/></g>"
            : "<a href='family.php?" . e($q) . "g={$el['generation']}#elder' aria-label='" . e((string)$el['name']) . ', ' . family_nth((int)$el['generation']) . " generation'><g transform='translate({$tx} " . ($y - 62) . ")'>" . family_portrait($el) . '</g></a>';
        $hang .= "<text x='{$cx}' y='" . ($y + 80) . "' class='t-name'>{$name}</text><text x='{$cx}' y='" . ($y + 96) . "' class='t-sub'>" . ($el === null ? 'level ' . $level . ', now' : 'retired at level ' . $el['level']) . '</text>';
        $with = $el === null ? $spouse : (string)$el['spouse'];
        if ($with !== '') {
            $hang .= "<path d='M" . ($cx - $side * 52) . ' ' . ($y + 10) . "L{$other} " . ($y + 10) . "' stroke='#C9992E' stroke-width='1.500' stroke-dasharray='2 5'/><circle cx='{$other}' cy='" . ($y + 10) . "' r='22' fill='#1D1D21' stroke='#C9992E' stroke-width='2'/><text x='{$other}' y='" . ($y + 18) . "' class='t-ring'>" . e(strtoupper(substr($with, 0, 1))) . "</text><text x='{$other}' y='" . ($y + 48) . "' class='t-sub'>" . e(substr($with, 0, 16)) . '</text>';
        }
        $y -= $step;
    }
    $limbs .= "<path d='M190 100Q176 66 150 52M190 100Q206 60 236 46M190 90V34' stroke='#5A4027' stroke-width='6' stroke-linecap='round' fill='none'/>";
    for ($k = 0; $k < 40; $k++) {
        $lx = $r(120, 262);
        $ly = $r(12, 84);
        $leaf .= "<path d='M{$lx} {$ly}q9 -10 18 -3q-6 11 -18 3z' transform='rotate(" . $r(0, 340) . " {$lx} {$ly})' fill='" . ['#3E5A3A', '#54713F', '#7A7A36', '#A9772F'][$r(0, 3)] . "'/>";
    }
    return $o . "<path d='" . $line($trunk, 17, 6) . "' fill='#5A4027'/>{$limbs}{$leaf}<g transform='translate(162 " . ($ground - 34) . ") scale(.56)'>" . preg_replace('/^<svg[^>]*>|<\/svg>$/', '', crest_svg((string)$f['crest'])) . "</g>{$hang}</svg>";
}
