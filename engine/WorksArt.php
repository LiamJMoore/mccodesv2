<?php
declare(strict_types=1);

/**
 * LMCodes: the great works, drawn. Loaded by art.php for the skyline and by engine/mods/WorksView.php for the pages, so it
 * uses no database and nothing else of the engine.
 *
 * Every work stands on a baseline: 0, 0 is the middle of its foot and it goes up into negative numbers. $far is how much of it
 * there is: 0 a plot with a hut on it, 1 to 3 the stages under scaffolding, 4 finished.
 */
/** kind => [half its width, its height, where it stands across the 1600 of a city's picture, how big it is drawn there] */
const MCC_WORKS_SHAPE = ['bridge' => [300, 190, 1300, .9], 'light' => [60, 210, 1290, 1.0], 'hospital' => [120, 170, 540, .95], 'court' => [115, 150, 540, 1.05], 'theatre' => [110, 160, 790, 1.05], 'library' => [115, 160, 790, 1.05], 'statue' => [40, 170, 975, .95], 'park' => [130, 100, 985, .8], 'fountain' => [34, 74, 890, .9]];
/** What they are built of, by the light of each part of the day. */
const MCC_WORKS_TONE = ['dawn' => '#6A5560', 'day' => '#7F8580', 'dusk' => '#5C4146', 'night' => '#3C4351'];

function works_shape(string $kind, string $body, string $dark, string $lamp): string
{
    $rows = function (int $x, int $to, int $dx, int $y, int $down, int $dy, string $box): string {
        $d = '';
        for ($i = $x; $i <= $to; $i += $dx) {
            for ($j = $y; $j <= $down; $j += $dy) {
                $d .= "M{$i} {$j}{$box}";
            }
        }
        return $d;
    };
    $lit = fn (string $d): string => "<path d='{$d}' fill='{$lamp}'/>";
    switch ($kind) {
        case 'bridge':
            $hang = $lamps = '';
            for ($x = -290; $x <= 290; $x += 20) {
                $in = abs($x) <= 130;
                $top = $in ? -52 - 118 * ($x / 130) ** 2 : -52 - 118 * (1 - (abs($x) - 130) / 170) ** 1.6;
                $hang .= 'M' . $x . ' ' . round($top) . 'V-44';
                $lamps .= 'M' . ($x - 2) . ' -50h4v4h-4z';
            }
            return "<path d='M-300 -46H300V-32H-300z' fill='{$body}'/><path d='M-146 0L-140 -188H-120L-114 0zM114 0L120 -188H140L146 0z' fill='{$body}'/><path d='M-138 -150h16v26h-16zM-140 -104h20v40h-20zM122 -150h16v26h-16zM120 -104h20v40h-20z' fill='{$dark}'/>"
                . "<path d='{$hang}' stroke='{$body}' stroke-width='1.600'/><path d='M-300 -52Q-190 -70 -130 -176Q0 70 130 -176Q190 -70 300 -52' stroke='{$body}' stroke-width='5' fill='none'/>" . $lit($lamps . 'M-133 -194h6v6h-6zM127 -194h6v6h-6z');
        case 'light':
            return "<path d='M-60 0Q-40 -22 -18 -18H22Q44 -20 60 0z' fill='{$dark}'/><path d='M-20 -16L-12 -166H12L20 -16z' fill='{$body}'/><path d='M-18 -56L-16 -86H16L18 -56zM-14.500 -114L-13 -140H13L14.500 -114z' fill='{$dark}'/><path d='M-18 -166H18V-172H-18zM-12 -192L0 -208L12 -192z' fill='{$body}'/><path d='M10 -190L190 -222V-150L10 -176z' fill='{$lamp}' opacity='.22'/>" . $lit('M-10 -191H10V-173H-10zM-3 -46h6v9h-6z');
        case 'hospital':
            return "<path d='M-120 0V-104H-44V-150H44V-104H120V0z' fill='{$body}'/><path d='M-50 -150H50V-157H-50zM-124 -104H-44V-110H-124zM44 -104H124V-110H44zM-16 0V-30H16V0z' fill='{$dark}'/>"
                . $lit($rows(-110, -58, 17, -92, -24, 20, 'h9v11h-9z') . $rows(58, 110, 17, -92, -24, 20, 'h9v11h-9z') . $rows(-34, 26, 15, -94, -46, 20, 'h9v11h-9z') . 'M-5 -146h10v9h9v10h-9v9h-10v-9h-9v-10h9z');
        case 'court':
            $col = '';
            foreach ([-88, -56, -24, 14, 46, 78] as $x) {
                $col .= "M{$x} -22V-92h12v70z";
            }
            return "<path d='M-115 0V-10H-106V-20H106V-10H115V0zM-104 -94H104V-106H-104zM-108 -106L0 -148L108 -106z' fill='{$body}'/><path d='M-96 -20V-94H96V-20z' fill='{$dark}'/><path d='{$col}' fill='{$body}'/><path d='M0 -140V-112M-20 -132H20M-20 -132l-7 13h14zM20 -132l-7 13h14z' stroke='{$dark}' stroke-width='2.500' fill='none'/>" . $lit('M-9 -20V-60H9V-20zM-70 -70h8v14h-8zM62 -70h8v14h-8zM-38 -70h8v14h-8zM30 -70h8v14h-8z');
        case 'theatre':
            $bulbs = '';
            for ($x = -78; $x <= 78; $x += 12) {
                $bulbs .= "M{$x} -56h4v4h-4zM{$x} -38h4v4h-4z";
            }
            return "<path d='M-110 0V-112H-60V-134Q0 -176 60 -134V-112H110V0z' fill='{$body}'/><path d='M-52 -120Q0 -156 52 -120V-66H-52zM-86 -60H86V-32H-86zM-60 0V-28H60V0z' fill='{$dark}'/>" . $lit($bulbs . 'M-34 -68V-104h12v36zM-6 -68V-116h12v48zM22 -68V-104h12v36zM-50 0V-24h20V0zM-10 0V-24h20V0zM30 0V-24h20V0zM-98 -98h10v14h-10zM88 -98h10v14h-10z');
        case 'library':
            $col = '';
            foreach ([-98, -76, 62, 84] as $x) {
                $col .= "M{$x} -14V-66h12v52z";
            }
            return "<path d='M-115 0V-14H-108V-80H-52V-92H52V-80H108V-14H115V0z' fill='{$body}'/><path d='M-50 -92Q-46 -146 0 -148Q46 -146 50 -92z' fill='{$body}'/><path d='M-6 -148V-160H6V-148zM-104 -14V-68H-48V-14zM48 -14V-68H104V-14zM-54 -92H54V-97H-54z' fill='{$dark}'/><path d='M0 -146V-97M-24 -138Q-32 -120 -32 -97M24 -138Q32 -120 32 -97' stroke='{$dark}' stroke-width='2' fill='none'/><path d='{$col}' fill='{$body}'/>" . $lit('M-36 -30V-66Q-28 -78 -20 -66V-30zM-8 -14V-66Q0 -80 8 -66V-14zM20 -30V-66Q28 -78 36 -66V-30z');
        case 'statue':
            return "<path d='M-40 0V-10H-30V-20H30V-10H40V0zM-24 -20L-20 -66H20L24 -20zM-26 -66H26V-73H-26z' fill='{$body}'/><path d='M-14 -73L-10 -112Q-16 -132 -4 -138H4Q16 -132 12 -112L16 -73H5L1 -100L-3 -73z' fill='{$body}'/><path d='M8 -130L30 -156L34 -152L13 -118zM-10 -130L-20 -102L-15 -100L-6 -118z' fill='{$body}'/><path d='M0 -156A8.500 9 0 100 -138.100A8.500 9 0 100 -156zM-15 -150Q0 -157 15 -150Q8 -146 0 -146T-15 -150zM-8 -153L-6 -163Q0 -167 6 -163L8 -153z' fill='{$body}'/>" . $lit('M-9 -52H9V-38H-9z');
        case 'fountain':                                    // a basin, a stem, a brass cup on a chain
            return "<path d='M-34 0V-7H-27V-12H27V-7H34V0zM-8 -12L-6 -36H6L8 -12zM-28 -36Q-22 -47 -20 -47H20Q22 -47 28 -36zM-6 -47L-4 -60H4L6 -47zM0 -74A7 7 0 100 -60A7 7 0 100 -74z' fill='{$body}'/><path d='M-20 -47H20V-44H-20zM15 -36V-24M12 -24h6v6h-6z' fill='{$dark}' stroke='{$dark}' stroke-width='1.500'/>"
                . "<path d='M-6 -57Q-19 -62 -17 -48M6 -57Q19 -62 17 -48M-22 -36V-14M-16 -36V-14' stroke='#8FB6C4' stroke-width='2' fill='none'/>" . $lit('M-3 -70h6v6h-6z');
        default:
            $trees = '';
            foreach ([[-112, 58], [-86, 74], [-62, 54], [64, 60], [90, 78], [114, 56]] as [$x, $t]) {
                $trees .= 'M' . ($x - 2) . ' 0V-' . intdiv($t, 2) . 'h4V0zM' . $x . ' -' . $t . 'a16 17 0 1 0 .1 0zM' . ($x - 11) . ' -' . ($t - 16) . 'a12 13 0 1 0 .1 0zM' . ($x + 11) . ' -' . ($t - 18) . 'a12 13 0 1 0 .1 0z';
            }
            return "<path d='{$trees}' fill='{$body}'/><path d='M-40 0V-10H40V0zM-34 -10V-48h4v38zM-12 -10V-48h4v38zM8 -10V-48h4v38zM30 -10V-48h4v38zM-46 -48L0 -82L46 -48zM-3 -82V-96H3V-82z' fill='{$body}'/>" . $lit('M-23 -40h5v6h-5zM-2 -40h5v6h-5zM19 -40h5v6h-5z');
    }
}

/** A work as it stands: whole, or as much of it as has been built, with the scaffolding, the hut and the crane. $key keeps two on one page apart. */
function works_picture(string $kind, int $far, string $key, string $body = '#4A4B50', string $dark = '#1B1B1F', string $lamp = '#F2C14E', bool $shut = false): string
{
    if (!isset(MCC_WORKS_SHAPE[$kind])) {
        return '';
    }
    [$half, $tall] = MCC_WORKS_SHAPE[$kind];
    $shape = works_shape($kind, $body, $dark, $shut ? $dark : $lamp);
    if ($far >= 4) {
        return $shape . ($shut ? "<path d='M-34 -8L34 -40M-34 -40L34 -8' stroke='#7A5A34' stroke-width='6'/>" : '');
    }
    $up = intdiv($tall * $far, 3);
    $hut = $half + 14;
    $poles = '';
    if ($far > 0) {
        for ($x = -$half; $x <= $half; $x += max(20, intdiv($half, 6))) {
            $poles .= "M{$x} 0V-" . ($up + 12);
        }
        for ($y = 18; $y <= $up + 12; $y += 24) {
            $poles .= "M-{$half} -{$y}H{$half}";
        }
    }
    $crane = $tall + 26;
    $lift = "<path d='M{$hut} 0V-{$crane}M" . ($hut + 14) . " 0V-{$crane}M" . ($hut - 90) . " -{$crane}H" . ($hut + 50) . 'M' . ($hut + 7) . ' -' . ($crane + 24) . 'L' . ($hut - 86) . " -{$crane}M" . ($hut + 7) . ' -' . ($crane + 24) . 'L' . ($hut + 46) . " -{$crane}M" . ($hut - 70) . " -{$crane}v44M{$hut} -20l14 -20l-14 -20l14 -20l-14 -20l14 -20l-14 -20' stroke='{$body}' stroke-width='3' fill='none'/><circle cx='" . ($hut + 7) . "' cy='-" . ($crane + 26) . "' r='3' fill='#E5484D'/>";
    if ($half < 38) {                                      // a small job has a barrow and a man's coat on a post, not a crane
        $lift = "<path d='M{$hut} -5l-4 -15h22l-4 15zM" . ($hut + 14) . " -16l14 -5' fill='{$body}' stroke='{$body}' stroke-width='2'/><circle cx='" . ($hut + 3) . "' cy='-4' r='4' fill='{$dark}' stroke='#8A6A3C' stroke-width='2'/>";
    }
    return ($far > 0 ? "<clipPath id='w{$key}'><path d='M-" . ($half + 200) . " -{$up}H" . ($half + 200) . "V6H-" . ($half + 200) . "z'/></clipPath><g clip-path='url(#w{$key})'>{$shape}</g>" : "<path d='M-{$half} 0V-9H{$half}V0z' fill='{$dark}'/>")
        . "<path d='{$poles}' stroke='#8A6A3C' stroke-width='1.800' fill='none' opacity='.85'/>{$lift}"
        . "<path d='M-" . ($half + 34) . ' 0v-18l13 -8l13 8V0z' . "' fill='#8A6A3C'/><path d='M-" . ($half + 25) . " -14h8v7h-8z' fill='{$lamp}'/>";
}

/** The works of a city, for its picture, from the word works_mark() makes: "bridge4-park2". Anything else is left out. */
function works_skyline(string $mark, string $body, string $dark, string $lamp): string
{
    $out = '';
    foreach (array_slice(explode('-', $mark), 0, 5) as $i => $one) {
        if (preg_match('/^([a-z]{4,8})([0-4])$/', $one, $m) && isset(MCC_WORKS_SHAPE[$m[1]])) {
            [, , $x, $size] = MCC_WORKS_SHAPE[$m[1]];
            $out .= "<g transform='translate({$x} 318) scale({$size})'>" . works_picture($m[1], (int)$m[2], "s{$i}", $body, $dark, $lamp) . '</g>';
        }
    }
    return $out === '' ? '' : "<path d='M150 420V322Q600 306 1600 318V420z' fill='{$dark}' opacity='.75'/>" . $out;
}
