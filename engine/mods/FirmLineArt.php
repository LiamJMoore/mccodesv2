<?php
declare(strict_types=1);

/**
 * LMCodes: a company's own line, drawn, 360 by 240, in inline SVG. The kind says what it is, and the four parts of its
 * sketch say which one: its body, its colour, its finish, and the wall behind it, which is its temper. The name is on it.
 * Flat colour, as in FirmArt.php, whose fa_ helpers it uses.
 */
const MCC_LINE_PAINT = [       // the five characters of a kind, as [body, shade]
    'stand' => [['#D9D2BE', '#17171B'], ['#DDA7A2', '#4A1F22'], ['#9DBFAE', '#1C3A30'], ['#D8BE8C', '#3E2C17'], ['#B9BBB8', '#2A2C2F']],
    'cart' => [['#8A4B2D', '#4A2416'], ['#C0412F', '#6E1D16'], ['#D59A54', '#7E4E20'], ['#A8A651', '#565526'], ['#3A302C', '#1B1614']],
    'garage' => [['#7C2A2A', '#4B1718'], ['#2E5A41', '#183526'], ['#2B3A5E', '#16203A'], ['#DCCFAF', '#8F8468'], ['#6B7178', '#3A3F45']],
    'laundry' => [['#A99ACB', '#5C4F80'], ['#5F8F6B', '#2D4C36'], ['#B5564A', '#6A2B24'], ['#DCCB62', '#87792C'], ['#D9D5C8', '#86837A']],
    'press' => [['#B2392F', '#5E1A16'], ['#C9C5B8', '#2A2C2F'], ['#D8B741', '#6B5414'], ['#79609F', '#3C2C56'], ['#3F6E7E', '#B2392F']],
    'brewery' => [['#4A3A33', '#241A17'], ['#B9782F', '#6A3F13'], ['#D7A83E', '#7E5C16'], ['#5B6E86', '#2E3A4A'], ['#5F7A66', '#2E4034']],
    'club' => [['#3C5C86', '#1D2F4A'], ['#C08A34', '#694614'], ['#5B5560', '#2C2830'], ['#8A4A63', '#4A2333'], ['#5A2A45', '#321427']],
    'trucks' => [['#25262C', '#0F1014'], ['#A33A2E', '#5C1D17'], ['#A5ABAF', '#5B6167'], ['#3F6B4C', '#203A29'], ['#D2A83A', '#7B5F15']],
    'studio' => [['#2A2B36', '#C9C2AE'], ['#8C8F92', '#1D1E22'], ['#A53A35', '#E2C45C'], ['#33496B', '#D9DCD2'], ['#C6D0D2', '#2B3C48']],
    'ships' => [['#DAD6CA', '#8E8A7E'], ['#22242B', '#0E0F13'], ['#2F5478', '#19304A'], ['#A53B30', '#5C1D17'], ['#7B848A', '#434A50']],
    'mine' => [['#3A3C44', '#17181C'], ['#4A4038', '#221C18'], ['#2F4A68', '#152536'], ['#5C5A55', '#2C2B29'], ['#28262A', '#0E0D0F']],
    'airline' => [['#B9BEC1', '#6D7478'], ['#3E6A93', '#1F3B57'], ['#E2DFD4', '#98958A'], ['#C78B34', '#6F4A14'], ['#2A2B31', '#111216']],
    'casino' => [['#8F2D2B', '#4B1515'], ['#25262C', '#0F1014'], ['#D9D0B8', '#8A8268'], ['#2C5E45', '#153324'], ['#B48B34', '#634A14']],
    'rig' => [['#CFA03A', '#74561A'], ['#A9C0C4', '#5C7276'], ['#33302E', '#151312'], ['#9A2F3C', '#54161F'], ['#4E7391', '#27405A']],
];
/** What the five finishes put on it. */
const MCC_LINE_MARKS = ['stand' => ['cat', 'horse', 'border', 'clock', 'ribbon'], 'cart' => ['cone', 'fork', 'mustard', 'stripes', 'sprig'], 'garage' => ['nose', 'stripe', 'wires', 'split', 'bone'], 'laundry' => ['wax', 'swan', 'string', 'box', 'anchor'], 'press' => ['skull', 'window', 'question', 'scissors', 'blank'],
    'brewery' => ['crow', 'seal', 'stone', 'star', 'bell'], 'club' => ['clarinet', 'question', 'gap', 'feet', 'star'], 'trucks' => ['hare', 'bell', 'lamps', 'number', 'tyres'], 'studio' => ['mask', 'train', 'dog', 'cliff', 'hand'], 'ships' => ['notes', 'goldline', 'funnels', 'lights', 'cat'],
    'mine' => ['pick', 'cord', 'bucket', 'canary', 'clean'], 'airline' => ['swallow', 'glass', 'tailstripe', 'curtains', 'star'], 'casino' => ['queen', 'gap', 'dice', 'bell', 'glass'], 'rig' => ['redcan', 'gull', 'tall', 'flame', 'cap']];

/** A small device, about 40 across, centred on 0 0. */
function la_mark(string $key, float $x, float $y, float $s, string $c, string $dark = '#17171B'): string
{
    $o = match ($key) {
        'cat' => fa_p('M-14 16Q-18 -2 -10 -8L-12 -20L-3 -13H5L13 -20L12 -7Q18 2 14 16z', $c) . fa_c(-5, -3, 2.6, $dark) . fa_l('M3 -3h6', $dark, 2.4),
        'horse', 'hare' => $key === 'horse' ? fa_p('M-14 18Q-12 0 -4 -6L-8 -16L2 -12Q14 -10 18 2L13 8L4 4Q6 12 8 18z', $c) . fa_c(4, -4, 2, $dark) : fa_p('M-20 8Q-14 -4 0 -2L6 -20L10 -20L9 -4L15 -18L18 -16L14 0Q20 4 18 8L6 10L12 16H2L-6 10L-14 16H-20L-14 9z', $c),
        'dog' => fa_p('M-16 16V0L-20 -6L-12 -8Q-4 -16 6 -12L18 -4L14 4L6 4L8 16H1V8H-9V16z', $c) . fa_c(3, -5, 2, $dark),
        'crow', 'swallow', 'gull', 'canary' => match ($key) {
            'swallow' => fa_p('M-22 -8Q-8 -10 0 0Q8 -10 22 -10Q12 -2 6 4L12 18L0 8L-12 18L-6 4Q-14 0 -22 -8z', $c), 'gull' => fa_l('M-20 2Q-10 -12 0 2Q10 -12 20 2', $c, 5),
            default => fa_p('M-18 12L-6 4Q-8 -10 4 -13Q12 -15 14 -8L21 -5L13 -3Q12 10 0 12L2 18H-1L-4 12z', $c) . fa_c(8, -8, 1.8, $dark) },
        'swan' => fa_p('M-18 12Q-20 -2 -4 0Q6 2 8 -8Q8 -14 2 -14L-2 -11Q-2 -20 6 -20Q15 -19 14 -8Q14 4 18 8Q12 16 0 16H-10z', $c),
        'skull' => fa_p('M-14 -2Q-14 -18 0 -18T14 -2Q14 5 8 7V15H-8V7Q-14 5 -14 -2z', $c) . fa_c(-5, -3, 3.6, $dark) . fa_c(5, -3, 3.6, $dark) . fa_l('M-3 10v5M3 10v5', $dark, 2),
        'question' => "<text y='15' font-size='44' text-anchor='middle' fill='{$c}'>?</text>",
        'star' => fa_p('M0 -18L5 -6L18 -5L8 3L12 16L0 9L-12 16L-8 3L-18 -5L-5 -6z', $c),
        'bell' => fa_p('M-14 10Q-10 6 -10 -4Q-10 -15 0 -16T10 -4Q10 6 14 10zM-4 13H4Q3 18 0 18T-4 13z', $c),
        'anchor' => fa_l('M0 -12V16M-8 -5H8M-14 4Q-12 16 0 16T14 4', $c, 4) . fa_l('M0 -20a4 4 0 100 8a4 4 0 100 -8', $c, 3),
        'seal' => fa_c(0, 0, 15, '#A53A2E') . fa_c(0, 0, 9, '#7C231B'), 'flame' => fa_p('M0 -20Q14 -6 12 6Q10 18 0 18T-12 6Q-12 -2 -5 -8Q-3 -2 0 -4Q3 -10 0 -20z', $c),
        'pick' => fa_l('M-12 14L8 -10', $c, 4) . fa_l('M-8 -14Q8 -18 16 2', $c, 5), 'clock' => fa_c(0, 0, 15, $c) . fa_l('M0 -9V0L6 4', $dark, 3), 'window' => fa_r(-13, -17, 26, 34, $c) . fa_p('M-6 17V4Q-6 -7 0 -7T6 4V17z', $dark),
        'scissors' => fa_l('M-12 -14L8 10M12 -14L-8 10', $c, 4) . fa_l('M-11 9a5 5 0 100 10a5 5 0 100 -10M11 9a5 5 0 100 10a5 5 0 100 -10', $c, 3), 'mask' => fa_p('M-20 -8Q-8 -14 0 -7Q8 -14 20 -8Q20 8 10 9Q4 9 0 3Q-4 9 -10 9Q-20 8 -20 -8z', $c) . fa_p('M-13 -4h8v5h-7zM5 -4h8l-1 5h-7z', $dark),
        'train' => fa_p('M-20 12V-4H-6V-14H4V-4H14Q20 -4 20 4V12z', $c) . fa_c(-11, 13, 5, $dark) . fa_c(2, 13, 5, $dark) . fa_c(13, 13, 4, $dark) . fa_r(8, -14, 5, 10, $c), 'hand' => fa_p('M-10 18V-4H-6V-16H-2V-5H1V-19H5V-5H8V-14H12V8Q12 18 6 18z', $c),
        'cliff' => fa_p('M-20 18V-10H4L-2 -2L6 4L0 18z', $c) . fa_man(-6, -10, $c, false, .35), 'notes', 'clarinet' => fa_l('M-8 12V-12L10 -16V8', $c, 4) . fa_c(-12, 12, 5, $c) . fa_c(6, 8, 5, $c),
        'feet' => fa_p('M-14 -14q8 -4 8 6t-6 6zM-10 2h6v5h-6zM4 -4q8 -4 8 6t-6 6zM7 12h6v5h-6z', $c), 'queen' => fa_p('M-14 8L-16 -10L-7 -2L0 -14L7 -2L16 -10L14 8z', $c) . fa_r(-14, 11, 28, 5, $c), 'glass' => fa_p('M-12 -16H12L2 0V12H9V16H-9V12H-2V0z', $c), 'dice' => fa_r(-13, -13, 26, 26, $c) . fa_c(-6, -6, 3, $dark) . fa_c(6, 6, 3, $dark) . fa_c(0, 0, 3, $dark),
        default => '',
    };
    return "<g transform='translate({$x} {$y}) scale({$s})'>{$o}</g>";
}

/** The wall, which is the temper of the thing, and what it stands on. */
function la_wall(string $temper): string
{
    $o = fa_r(0, 0, 360, 240, '#1D2029');
    if ($temper === 'showy') {
        for ($x = 0; $x < 360; $x += 40) {
            $o .= fa_p("M{$x} 0h20v186h-20z", '#33202A') . fa_p('M' . ($x + 20) . ' 0h6v186h-6z', '#251820');
        }
    } elseif ($temper === 'clever') {
        $o .= fa_l('M0 31H360M0 62H360M0 93H360M0 124H360M0 155H360M30 0V186M75 0V186M120 0V186M165 0V186M210 0V186M255 0V186M300 0V186M345 0V186', '#2A2F3C', 1.5);
    } elseif ($temper === 'old') {
        $o .= fa_r(0, 0, 360, 186, '#2A231F') . fa_l('M14 14H112V172H14zM131 14H229V172H131zM248 14H346V172H248z', '#3B3029', 4);
    } else {
        $o .= fa_r(0, 120, 360, 66, '#242833');
    }
    return $o . fa_r(0, 186, 360, 54, '#3A2C22') . fa_r(0, 186, 360, 5, '#57412F');
}

/** @param array $s [body 0-4, character 0-4, finish 0-4, temper] */
function line_art(string $kind, array $s, string $name = '', bool $sketch = false): string
{
    [$a, $b, $c, $t] = $s;
    [$p, $q] = MCC_LINE_PAINT[$kind][$b];
    $m = MCC_LINE_MARKS[$kind][$c];
    $ink = '#17171B';
    $pale = '#E6DFCB';
    $gold = '#E3B53A';
    $on = $name !== '' ? $name : '';
    $t1 = fn (float $x, float $y, int $size, string $fill, float $room): string => $on !== '' ? fa_t($x, $y, $on, $size, $fill, $room) : fa_l('M' . ($x - $room / 3) . ' ' . ($y - $size / 3) . 'H' . ($x + $room / 3), $fill, 3, " stroke-dasharray='7 6'");
    $o = '';
    switch ($kind) {
        case 'stand':
            $w = [150, 130, 140, 164, 122][$a];
            $x = 180 - $w / 2;
            $o .= fa_p('M' . ($x + 12) . " 34h{$w}v164h-{$w}z", '#00000055') . fa_r($x, 26, $w, 170, $p) . ($m === 'border' ? fa_l('M' . ($x + 6) . ' 32h' . ($w - 12) . 'v158h-' . ($w - 12) . 'z', $ink, 8) : '') . $t1(180, 58, 27, $q, $w - ($m === 'clock' ? 70 : 34));
            $o .= fa_l('M' . ($x + 14) . ' 68h' . ($w - 28), $q, 3);
            $col = [3, 2, 1, 2, 4][$a];
            $cw = ($w - 28 - ($col - 1) * 8) / $col;
            for ($i = 0; $i < $col; $i++) {
                for ($y = 82; $y < 184; $y += 9) {
                    $o .= ($a !== 2 && $i === 0 && $y > 84 && $y < 140) ? '' : fa_r(round($x + 14 + $i * ($cw + 8), 1), $y, round($cw - ($y % 27 === 1 ? 10 : 0), 1), 3, $q, " opacity='.7'");
                }
            }
            if ($a === 2) {
                for ($i = 0; $i < 36; $i++) {
                    $o .= fa_r(132 + ($i % 6) * 16, 84 + intdiv($i, 6) * 16, 15, 15, in_array($i * 7 % 11, [1, 4, 8], true) ? $ink : '#F3EEDF');
                }
            } else {
                $o .= fa_r($x + 14, 82, $cw, 54, $q);
            }
            $o .= $a === 2 ? '' : la_mark(in_array($m, ['cat', 'horse', 'clock'], true) ? $m : ['horse', 'question', 'star', 'window', 'anchor'][$a], $x + 14 + $cw / 2, 110, $cw > 60 ? 1.25 : .8, $p, $q);
            $o .= $m === 'ribbon' ? fa_p('M' . ($x + $w - 14) . ' 26h9v182l-4.500 -8l-4.500 8z', '#A53A2E') : '';
            break;
        case 'press':
            $o .= fa_p('M116 196L112 38L240 30L250 194z', '#00000055') . fa_p('M104 196V34H236V196z', $p) . fa_r(104, 34, 9, 162, $q) . $t1(174, 66, 27, $b === 1 || $b === 2 ? ($b === 1 ? $q : $ink) : $pale, 112) . fa_r(122, 78, 104, 90, $q);
            $o .= $m === 'blank' ? fa_l('M150 140Q170 100 196 132', $pale, 3) : la_mark($m, 174, 122, 1.9, $pale, $q);
            $o .= fa_t(174, 187, ['WEEKLY CRIMES', 'IN PICTURES', 'TO BE CONTINUED', 'FOR THE YEAR', 'WHAT I HEARD'][$a], 14, $b === 1 || $b === 2 ? $ink : $pale, 104);
            break;
        case 'cart':
            $m = $a === 4 && in_array($m, ['cone', 'stripes'], true) ? '' : $m;             // nobody has sold soup in paper twice
            $o .= $m === 'stripes' ? fa_p('M100 196L120 116H240L260 196z', $pale) . fa_p('M116 196L132 116H148L136 196zM156 196L164 116H180V196zM200 196L196 116H212L220 196z', '#A53A2E') : ($m === 'cone' ? fa_p('M134 104H226L184 212z', $pale) . fa_l('M150 104L190 190M176 104L200 172', '#C9BE9F', 2) : fa_p('M88 152H272Q262 196 180 196T88 152z', $pale) . fa_p('M88 152H272L268 162H92z', '#C9BE9F'));
            $o .= match ($a) {
                0 => fa_p('M104 126Q104 106 124 106H236Q256 106 256 126T236 146H124Q104 146 104 126z', $p) . fa_l('M128 112L140 140M156 112L168 140M184 112L196 140M212 112L224 140', $q, 5), 1 => fa_c(150, 124, 27, $p) . fa_c(204, 122, 29, $p) . fa_c(204, 122, 14, '#D9A73C') . fa_c(150, 120, 7, $q),
                2 => fa_p('M112 142Q104 112 138 106Q180 90 224 104Q258 112 248 142z', $p) . fa_c(150, 120, 4, $q) . fa_c(182, 112, 5, $q) . fa_c(214, 124, 4, $q) . fa_c(170, 132, 4, $q), 3 => fa_p('M108 144Q104 92 180 88T252 144z', $p) . fa_l('M134 122Q180 96 226 122M124 138Q180 112 236 138', $q, 5), default => fa_p('M100 152Q104 132 180 132T260 152z', $p) . fa_c(152, 142, 6, $q) . fa_c(200, 144, 7, $q),
            };
            $o .= fa_l('M150 80q-10 -14 0 -26t0 -26M182 76q-10 -14 0 -26t0 -26M214 80q-10 -14 0 -26t0 -26', '#C9CDC6', 4, " opacity='.4' class='steam'");
            $o .= match ($m) { 'fork' => fa_l('M286 196V120M278 96V116Q278 122 286 122T294 116V96M286 96V120', '#B98B55', 5), 'mustard' => fa_l('M120 116q12 -12 24 0t24 0t24 0t24 0t24 0', $gold, 7), 'sprig' => fa_l('M180 100Q190 80 210 74M190 88l-10 -8M200 80l0 -12', '#6E9A5B', 5), default => '' } . fa_r(28, 160, 52, 36, '#17171B') . fa_l('M54 160V150', '#8B877C', 3) . $t1(54, 183, 17, $pale, 46);
            break;
        case 'garage':
            $body = ['M44 172Q40 140 84 136L150 132L176 112H214L238 134Q306 136 318 156V176H44z', 'M44 172Q40 138 86 134L116 98Q122 92 134 92H224Q236 92 242 98L268 134Q312 138 318 156V176H44z', 'M44 172Q40 138 92 134L134 96Q196 84 280 134Q314 140 318 156V176H44z', 'M44 172Q40 138 86 134L112 96Q118 90 128 90H290Q304 90 306 104L318 176H44z', 'M44 170Q48 134 104 130L132 98H206Q250 100 300 152L306 176H44z'][$a];
            $glass = ['M180 132L190 118H210L224 132z', 'M106 130L128 102H172V130zM182 130V102H224L246 130z', 'M118 130L146 104Q190 96 240 130z', 'M104 130L124 100H172V130zM182 130V100H232V130zM242 130V100H288L294 130z', 'M118 128L140 106H190V128z'][$a];
            $w = fn (float $x): string => fa_c($x, 176, 26, '#0D0D10') . fa_c($x, 176, 15, $m === 'wires' ? '#3A3C40' : '#8B877C') . ($m === 'wires' ? fa_l("M{$x} 161V191M" . ($x - 15) . ' 176h30M' . ($x - 10) . ' 166l20 20M' . ($x + 10) . ' 166l-20 20', '#D7D3C6', 1.6) : fa_c($x, 176, 5, $ink));
            $o .= fa_p('M30 202H330L318 210H42z', '#00000055') . fa_p($body, $p) . fa_p('M44 160H318V176H44z', $q) . fa_p($glass, '#A9BDBE') . ($m === 'split' ? fa_l('M150 128L166 100', $q, 5) : '') . ($m === 'stripe' ? fa_l('M46 148H316', $pale, 7) : '') . ($m === 'nose' ? fa_p('M44 172Q40 146 62 140V176H44z', '#C99A3B') : '')
                . ($m === 'bone' ? fa_l('M62 128h22', $pale, 5) . fa_c(61, 124, 4, $pale) . fa_c(61, 131, 4, $pale) . fa_c(86, 124, 4, $pale) . fa_c(86, 131, 4, $pale) : '') . fa_c(54, 152, 7, '#F2CF6B') . $w(100) . ($a === 4 ? $w(250) : $w(268)) . fa_r(126, 30, 108, 36, '#17171B') . $t1(180, 56, 24, $pale, 96);
            break;
        case 'laundry':
            $o .= fa_p('M96 202H280L268 210H108z', '#00000055');
            $o .= match ($a) { 0 => fa_p('M92 132Q92 118 106 118H254Q268 118 268 132V182Q268 196 254 196H106Q92 196 92 182z', $p) . fa_p('M92 170H268V182Q268 196 254 196H106Q92 196 92 182z', $q), 3 => fa_r(112, 84, 136, 112, $p) . fa_r(106, 72, 148, 20, $q), 4 => fa_p('M128 70H232V88Q262 100 262 130V180Q262 196 246 196H114Q98 196 98 180V130Q98 100 128 88z', $p) . fa_r(122, 56, 116, 20, $q),
                default => fa_r(116, 44, 128, 152, $m === 'box' ? '#33587C' : $p) . fa_p('M244 44L262 56V196H244z', $q) . fa_r(116, 44, 128, 14, $q) };
            $y = [152, 112, 112, 134, 134][$a];
            $o .= fa_r(124, $y - 24, 112, 44, $pale) . $t1(180, $y + 9, 25, $ink, 100) . match ($m) { 'swan', 'anchor' => la_mark($m, 180, $a === 0 ? 98 : $y + 42, $a === 0 ? 1 : .85, $a === 0 ? $p : $pale), 'string' => fa_l($a === 0 ? 'M136 118V196M224 118V196' : 'M180 ' . ($y + 20) . 'V196M124 176H236', '#C9A86A', 4), 'wax' => fa_p($a === 0 ? 'M92 126L108 118H128L112 134z' : 'M116 176L136 196H116z', $pale), default => '' };
            break;
        case 'brewery':
            $stone = $m === 'stone' || $a === 3;
            $glass = $stone ? '#A08D72' : '#2B2320';
            $bot = [['M150 196V104Q150 86 164 76V34H196V76Q210 86 210 104V196z', 'M146 196V108Q146 92 166 72V30H194V72Q214 92 214 108V196z', 'M144 196V96Q144 82 164 74V40H196V74Q216 82 216 96V196z', 'M138 196V112Q138 84 166 74V50H194V74Q222 84 222 112V196z', 'M156 196V118Q156 100 168 84V46H192V84Q204 100 204 118V196z'][$a]];
            $o .= fa_p('M130 202H236L226 210H140z', '#00000055') . fa_p($bot[0], $glass) . fa_r(162, [34, 30, 40, 50, 46][$a] - 8, 36, 10, '#B98B55') . fa_r([150, 146, 144, 138, 156][$a], 112, [60, 68, 72, 84, 48][$a], 66, $p) . $t1(180, 136, 22, $pale, [54, 62, 66, 78, 44][$a]) . (in_array($m, ['crow', 'star', 'bell'], true) ? la_mark($m, 180, 158, .75, $m === 'star' ? $gold : $pale, $q) : '') . ($m === 'seal' ? la_mark('seal', 180, 90, .9, '') : '');
            $o .= fa_p('M250 130H292L286 196H256z', '#C9D3CE', " opacity='.25'") . fa_p('M253 146H289L286 196H256z', $b === 0 ? '#2A1A12' : '#B9782F') . fa_r(251, 134, 40, 13, $pale) . fa_barrel(76, 196, 2.2);
            break;
        case 'club':
            $o .= fa_c(228, 116, 74, '#0D0D10') . fa_l('M228 60a56 56 0 100 112a56 56 0 100 -112M228 76a40 40 0 100 80a40 40 0 100 -80', '#2B2C33', 1.5) . fa_c(228, 116, 21, $p) . fa_c(228, 116, 4, $ink) . fa_r(74, 40, 152, 152, $p) . fa_p([
                'M74 192L226 96V192z', 'M74 40H226V88H74z', 'M74 192A152 152 0 01226 40V192z', 'M74 40L226 192H74z', 'M74 104H226V150H74z'][$a], $q) . la_mark($m === 'gap' ? 'clarinet' : $m, 150, 132, 2.1, $pale, $q) . ($m === 'gap' ? fa_r(136, 128, 28, 12, $q) : '') . $t1(150, 78, 30, $pale, 136);
            break;
        case 'trucks':
            $box = $b === 2 ? '#5B6167' : $q;
            $o .= fa_p('M30 202H336L324 210H42z', '#00000055') . fa_p([
                'M40 178V80H222V178z', 'M40 178V92Q40 84 48 84H222V178z', 'M40 178V128H222V178z', 'M34 178V62H222V178z', 'M40 178V96L60 80H222V178z'][$a], $p) . ($a === 2 ? fa_r(52, 96, 24, 34, '#C9C5B8') . fa_r(84, 96, 24, 34, '#C9C5B8') . fa_r(116, 96, 24, 34, '#C9C5B8') . fa_r(148, 96, 24, 34, '#C9C5B8') . fa_r(180, 96, 24, 34, '#C9C5B8') : '') . fa_p('M230 178V100H282L308 138H326V178z', $p) . fa_p('M244 112H276L294 138H244z', '#A9BDBE') . fa_r(40, 170, 286, 10, $box);
            $o .= fa_r(56, $a === 2 ? 136 : 104, 150, $a === 2 ? 28 : 40, $q) . $t1(131, $a === 2 ? 158 : 133, $a === 2 ? 22 : 28, $pale, 136) . ($m === 'hare' || $m === 'bell' ? la_mark($m, 262, 156, .75, $pale, $q) : '') . ($m === 'number' ? fa_t(262, 166, '7', 26, $pale) : '') . fa_c(322, 152, 6, '#F2CF6B') . ($m === 'lamps' ? fa_c(312, 128, 6, '#F2CF6B') . fa_c(262, 92, 6, '#F2CF6B') : '');
            foreach ([78, 122, 284] as $x) {
                $o .= fa_c($x, 182, 20, '#0D0D10') . ($m === 'tyres' ? fa_l("M{$x} 167a15 15 0 100 30a15 15 0 100 -30", $pale, 4) : '') . fa_c($x, 182, 8, '#8B877C');
            }
            break;
        case 'studio':
            $o .= fa_r(98, 18, 164, 180, '#0B0B0E') . fa_r(106, 26, 148, 164, $p) . fa_p(['M106 190L180 96L254 190z', 'M106 150Q180 126 254 150V190H106z', 'M106 190V150L140 118V190zM254 190V130L214 104V190z', 'M106 168L150 140L190 160L254 132V190H106z', 'M106 96H124V190H106zM236 96H254V190H236zM106 160H254V190H106z'][$a], $q, " opacity='.75'") . la_mark($m, 180, 124, 2.1, $b === 0 || $b === 3 ? $gold : '#F0E9D6', $ink) . fa_r(106, 34, 148, 34, $ink) . $t1(180, 60, 26, $pale, 136) . fa_t(180, 184, 'IN TWELVE PARTS', 14, '#F0E9D6', 130);
            break;
        case 'ships':
            $o .= fa_r(0, 150, 360, 90, '#16303A') . fa_p('M22 140H342L312 186H56z', $p) . fa_p('M46 172H322L312 186H56z', $q) . fa_r(84, 112, 200, 28, $pale) . fa_r(108, 90, 148, 22, '#CFC8B4');
            $n = $m === 'funnels' ? 2 : [1, 3, 1, 1, 2][$a];
            for ($i = 0; $i < $n; $i++) {
                $o .= fa_p('M' . (160 + $i * 40 - $n * 12) . ' 90V46h24V90z', $p) . fa_r(160 + $i * 40 - $n * 12, 46, 24, 9, $q);
            }
            $o .= fa_p('M96 121h8v8h-8zM120 121h8v8h-8zM144 121h8v8h-8zM168 121h8v8h-8zM192 121h8v8h-8zM216 121h8v8h-8zM240 121h8v8h-8zM264 121h8v8h-8z', $a === 0 || $a === 1 ? $gold : '#3A4A52') . fa_l('M60 140V56M300 140V62', '#8B877C', 3) . ($m === 'lights' ? fa_l('M60 56L180 40L300 62', $gold, 4, " stroke-dasharray='2 9' stroke-linecap='round'") : '') . ($m === 'goldline' ? fa_l('M28 149H336', $gold, 4) : '') . ($m === 'cat' ? la_mark('cat', 300, 128, .7, $ink, $gold) : '') . ($m === 'notes' ? la_mark('notes', 300, 96, .8, $pale) : '') . $t1(178, 168, 19, $b === 0 ? $ink : $pale, 150) . fa_l('M0 194q18 -8 36 0t36 0t36 0t36 0t36 0t36 0t36 0t36 0t36 0t36 0M0 216q18 -8 36 0t36 0t36 0t36 0t36 0t36 0t36 0t36 0t36 0t36 0', '#2F5560', 3);
            break;
        case 'mine':
            $sack = $m === 'clean' ? '#E6DFCB' : '#8A744F';
            $o .= fa_p('M96 202H276L264 210H108z', '#00000055') . ($m === 'bucket' ? fa_p('M112 96H248L234 196H126z', '#6B7178') . fa_l('M112 96Q180 30 248 96', '#8B877C', 5) : fa_p('M112 196Q96 140 120 92L108 74H252L240 92Q264 140 248 196z', $sack));
            $o .= fa_p(['M116 92L134 66L164 58L188 70L214 56L240 78L246 92z', 'M124 92L132 72H158L166 62H200L208 76H232L238 92z', 'M118 92L150 52L180 74L206 48L242 92z', 'M118 92V68H158V60H202V68H242V92z', 'M130 92L150 72L180 64L214 72L230 92z'][$a], $p) . fa_p('M140 92L160 70L176 92zM196 92L214 72L224 92z', $q) . ($b === 2 ? fa_p('M180 58q9 -14 0 -28q-12 14 0 28', '#5AA0D6') : '') . fa_r(126, 116, 108, 34, $ink) . $t1(180, 141, 25, $pale, 98) . (in_array($m, ['pick', 'canary'], true) ? la_mark($m, 180, 172, 1, $m === 'canary' ? $gold : $ink, $sack) : '') . ($m === 'cord' ? fa_l('M106 100Q180 112 254 100', '#A53A2E', 6) : '');
            break;
        case 'airline':
            $o .= fa_p('M40 60q8 -14 26 -10q14 -14 34 -4q22 -4 26 14zM230 44q8 -12 24 -9q12 -12 30 -3q18 -3 22 12z', '#3A3F4C') . fa_p('M34 110Q40 92 72 90H262Q312 92 332 122Q318 140 262 142H96Q60 140 34 110z', $p) . fa_p('M34 112L20 52H54L86 92z', $m === 'tailstripe' ? $pale : $q) . ($m === 'tailstripe' ? fa_p('M24 66H64L70 74H26zM29 86H80L84 92H31z', '#A53A2E') : '') . fa_p('M150 122H222L166 178H128z', $q) . fa_p('M290 100Q308 104 318 114H288z', '#A9BDBE');
            for ($x = 104; $x < 276; $x += 22) {
                $o .= fa_r($x, 101, 12, 12, $a === 1 ? $gold : '#2A3440') . ($m === 'curtains' ? fa_p("M{$x} 101h5l-5 12z", '#A53A2E') : '');
            }
            $o .= fa_l('M334 96V148', '#C9C5B8', 4) . (in_array($m, ['swallow', 'star'], true) ? la_mark($m, $m === 'star' ? 304 : 48, $m === 'star' ? 124 : 74, .6, $m === 'star' ? $gold : $pale) : '') . ($m === 'glass' ? la_mark('glass', 60, 166, 1, '#C9D3CE') : '') . $t1(180, 135, 20, $b === 1 || $b === 4 ? $pale : $ink, 150);
            break;
        case 'casino':
            $o .= fa_p('M30 168Q180 118 330 168L310 206H50z', '#255A43') . fa_l('M30 168Q180 118 330 168', '#5F4430', 9);
            $o .= match ($a) { 1 => fa_p('M118 110l44 -14l16 40l-44 16z', $p) . fa_p('M196 128l40 6l-6 40l-40 -8z', $p) . fa_c(140, 118, 5, $pale) . fa_c(156, 132, 5, $pale) . fa_c(213, 150, 5, $pale) . ($m === 'dice' ? fa_p('M256 148l28 4l-4 28l-28 -5z', $p) . fa_c(268, 164, 4, $pale) : ''), 2 => fa_c(180, 118, 62, $q) . fa_c(180, 118, 54, $p) . fa_l('M180 64V172M126 118H234M142 80L218 156M218 80L142 156', $pale, 3) . fa_c(180, 118, 14, $gold), 3 => fa_r(92, 104, 40, 60, $p) . fa_r(138, 98, 40, 60, $p) . fa_r(184, 98, 40, 60, $p) . fa_r(230, 104, 40, 60, $p) . fa_c(112, 134, 8, $pale) . fa_c(158, 128, 8, $pale) . fa_c(204, 128, 8, $pale) . fa_c(250, 134, 8, $pale),
                default => implode('', array_map(fn (int $i): string => "<g transform='translate(" . (124 + $i * 38) . ' ' . (128 - (3 - abs(3 - 2 * $i)) * 4) . ') rotate(' . (-18 + $i * 12) . ")'>" . fa_r(-26, -40, 52, 78, $i === 3 && $a === 0 ? $pale : $p) . fa_l('M-20 -34H20V32H-20z', $i === 3 && $a === 0 ? $p : $pale, 2) . '</g>', [0, 1, 2, 3])) };
            $o .= (in_array($m, ['queen', 'bell', 'glass'], true) ? la_mark($m, 290, 146, 1.1, $m === 'glass' ? '#C9D3CE' : $gold) : '') . ($m === 'gap' ? fa_c(290, 150, 11, $ink) . fa_l('M290 140v-14', $gold, 3) : '') . fa_r(100, 20, 160, 36, $ink) . $t1(180, 47, 26, $gold, 146);
            break;
        default:                                                  // the rig's can
            $w = $m === 'tall' ? 96 : [116, 108, 124, 132, 112][$a];
            $top = $m === 'tall' ? 34 : [70, 60, 66, 78, 54][$a];
            $x = 180 - $w / 2;
            $can = $m === 'redcan' ? '#A5342B' : $p;
            $o .= fa_p('M' . ($x - 8) . ' 202H' . ($x + $w + 20) . 'L' . ($x + $w + 8) . " 210H{$x}z", '#00000055') . ($a % 2 === 0 ? fa_r($x, $top, $w, 196 - $top, $can) . fa_r($x + $w - 16, $top, 16, 196 - $top, $q) : fa_p("M{$x} " . ($top + 14) . 'L' . ($x + 14) . " {$top}H" . ($x + $w - 14) . 'L' . ($x + $w) . ' ' . ($top + 14) . "V196H{$x}z", $can)) . fa_r($x + 14, $top - 12, 26, 14, $m === 'cap' ? '#D2A34A' : '#8B877C') . fa_l('M' . ($x + 54) . " {$top}v-12h" . ($w - 72) . 'v12', '#8B877C', 6)
                . fa_r($x + 8, 116, $w - 24, 34, $pale) . $t1($x + $w / 2 - 4, 141, 24, $ink, $w - 34) . (in_array($m, ['gull', 'flame'], true) ? la_mark($m, $x + $w / 2 - 4, 174, .9, $pale, $q) : fa_c($x + $w / 2 - 4, 173, 12, $q)) . fa_p('M292 196q-16 -22 0 -46q16 24 0 46', $p);
    }
    $title = e(ucfirst(line_called($kind, $s)));
    return "<svg class='line-art" . ($sketch ? ' sketch' : '') . "' viewBox='0 0 360 240' role='img' aria-label='{$title}'>" . la_wall($t) . $o . '</svg>';
}
