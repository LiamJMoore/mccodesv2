<?php
declare(strict_types=1);

/**
 * LMCodes: the races, drawn. A horse from its coat and its number, a rider's colours, the course from above, and how a race
 * went between the start and the post, for the replay (js/page/track.js) and for the words under it.
 */
/** coat => [body, shadow, mane and tail, legs below the knee, eye] */
const MCC_TRACK_PAINT = [
    'bay' => ['#8A4B26', '#653418', '#17110E', '#1F1612'], 'dark' => ['#4E2E1E', '#372014', '#120D0B', '#1A1210'], 'black' => ['#2C2A2E', '#1C1B1F', '#111013', '#1A191D'],
    'chestnut' => ['#B0602B', '#86431B', '#9A5226', '#A35727'], 'liver' => ['#7A3D22', '#582A16', '#6A351E', '#6E3820'], 'grey' => ['#A9A8A6', '#807F80', '#5E5D61', '#77767A'],
    'dapple' => ['#8E9096', '#696B72', '#D8D6D0', '#4B4C53'], 'roan' => ['#94726A', '#73554F', '#3A2B2A', '#40302E'], 'cream' => ['#CFA35C', '#A57D3E', '#EFE3C4', '#C1954F'], 'white' => ['#DAD6CC', '#AFAAA0', '#ECE8DE', '#BDB8AD'],
];

/** The marks a horse is told by, from its number: [blaze: 0 none, 1 star, 2 stripe, 3 blaze; socks, a bit for each leg]. */
function track_marks(int $looks): array
{
    return [[0, 0, 1, 1, 2, 3][$looks % 6], intdiv($looks, 7) % 5 < 2 ? 0 : intdiv($looks, 41) % 16];
}

/** A horse standing, looking right. $rug puts its owner's colours on its back. */
function track_horse_svg(string $coat, int $looks, int $width = 240, ?array $rug = null, bool $foal = false, string $label = ''): string
{
    [$body, $dark, $mane, $leg] = MCC_TRACK_PAINT[$coat] ?? MCC_TRACK_PAINT['bay'];
    [$face, $socks] = track_marks($looks);
    $id = 'th' . $looks % 100000 . $width;
    $legs = [
        // far hind, far fore, near hind, near fore: the leg, then its sock
        ["M66 92C64 104 58 112 60 122C62 132 57 142 57 156L55 163H65L66 156C66 144 71 134 71 124C73 114 80 108 82 96z", 'M57.500 146L55 163H65L66 146z', $dark],
        ["M152 96C153 110 151 118 151 126C151 138 149 146 149 156L147 163H157L158 156C158 146 161 136 161 126C162 116 166 108 166 96z", 'M149.500 146L147 163H157L158.500 146z', $dark],
        ["M42 82C38 98 46 104 44 114C43 120 37 122 38 130C40 142 38 150 37 158L35 166H47L48 158C48 148 50 140 50 130C52 122 62 116 66 104C70 96 72 90 72 84z", 'M38.500 148L35 166H47L48.500 148z', $body],
        ["M138 92C137 106 141 116 141 126C141 138 140 148 140 158L138 166H150L151 158C151 146 153 138 153 126C154 116 160 106 160 92z", 'M140.500 148L138 166H150L151 148z', $body],
    ];
    $out = "<svg class='tk-horse" . ($foal ? ' foal' : '') . "' viewBox='0 0 240 172' width='{$width}' height='" . (int)round($width * 172 / 240) . "'" . ($label === '' ? " aria-hidden='true'" : " role='img' aria-label='" . $label . "'") . " focusable='false'>"
        . "<ellipse cx='102' cy='167' rx='82' ry='4' fill='#000' opacity='.35'/>";
    $out .= "<path d='M40 62C22 60 17 78 20 98C22 114 16 122 20 134C28 126 32 116 32 100C32 86 32 76 42 74z' fill='{$mane}'/>";       // the tail, behind
    foreach ($legs as $i => [$d, $sock, $fill]) {
        $out .= "<path d='{$d}' fill='{$fill}'/>";
        $far = $i < 2;
        $low = $socks >> $i & 1 ? ($far ? '#A9A498' : '#E9E4D8') : ($leg !== $body ? $leg : '');
        $out .= $low !== '' ? "<path d='{$sock}' fill='{$low}'" . ($socks >> $i & 1 ? '' : " opacity='.9'") . '/>' : '';
        $hoof = $i === 0 ? 'M55 160L54 166H66L65.500 160z' : ($i === 1 ? 'M147.300 160L146 166H158.500L157.700 160z' : ($i === 2 ? 'M36 163L34 169H48L47.500 163z' : 'M139 163L137 169H151L150.500 163z'));
        $out .= "<path d='{$hoof}' fill='#1B1715'/>";
        if ($i === 1) {
            $out .= track_trunk($body, $dark, $mane, $face, $id, $coat);
        }
    }
    // the near shoulder and quarter over the legs, so they grow out of the body
    $out .= "<path d='M136 60C132 78 134 92 140 104C148 106 158 104 162 94C166 80 160 64 152 58z' fill='{$body}'/><path d='M44 60C36 74 38 92 48 106C62 104 72 94 74 82C74 68 62 58 52 57z' fill='{$body}'/>"
        . "<path d='M141 74C139 86 142 96 147 102' stroke='{$dark}' stroke-width='2' fill='none' opacity='.6'/><path d='M71 78C70 90 62 98 54 103' stroke='{$dark}' stroke-width='2' fill='none' opacity='.6'/>";
    if ($rug !== null) {
        $out .= "<path d='M52 55C74 60 104 62 134 54L138 92C110 98 76 98 50 92C46 80 47 66 52 55z' fill='{$rug[0]}'/><path d='M50 92C76 98 110 98 138 92L137.400 86C110 92 76 92 48.500 86z' fill='{$rug[1]}'/><path d='M134 54L138 92L132 93L128 55.600z' fill='{$rug[1]}'/>";
    }
    return $out . '</svg>';
}

/** Body, neck, head and mane. */
function track_trunk(string $body, string $dark, string $mane, int $face, string $id, string $coat): string
{
    $trunk = 'M40 66C46 54 62 52 78 56C96 61 112 60 128 52C138 47 146 38 156 26C162 18 170 13 180 13L186 6L190 15C197 19 203 28 211 37C216 41 219 45 217 50C215 55 208 57 202 54C195 51 190 49 185 49C179 51 176 58 172 68C169 78 168 88 162 96C150 106 128 104 112 106C94 109 72 104 56 98C40 92 35 80 40 66z';
    $dapple = '';
    if ($coat === 'dapple' || $coat === 'roan') {
        foreach ([[60, 70], [72, 80], [86, 72], [98, 84], [112, 72], [124, 84], [66, 92], [84, 94], [108, 95], [138, 70], [150, 58], [148, 82]] as $i => [$x, $y]) {
            $dapple .= "<ellipse cx='{$x}' cy='{$y}' rx='" . (3 + $i % 3) . "' ry='" . (2.4 + $i % 2) . "'/>";
        }
        $dapple = "<g fill='#fff' opacity='" . ($coat === 'dapple' ? '.2' : '.1') . "'>{$dapple}</g>";
    }
    $blaze = [
        1 => "<path d='M190 22l3.500 3.500-1.500 4-4-2z' fill='#EFEBE0'/>",
        2 => "<path d='M190.500 20C197 26 203 34 210 41L207.500 42C200 36 194 29 189 23z' fill='#EFEBE0'/>",
        3 => "<path d='M189.500 17C198 23 205 32 213 41C215 45 212 47 208 44C200 38 193 31 187 22z' fill='#EFEBE0'/>",
    ][$face] ?? '';
    return "<clipPath id='{$id}'><path d='{$trunk}'/></clipPath><path d='{$trunk}' fill='{$body}'/>"
        . "<g clip-path='url(#{$id})'><path d='M30 90C60 100 90 96 116 95C140 94 156 90 172 70L176 110H30z' fill='{$dark}' opacity='.75'/>{$dapple}<path d='M203 40C210 42 216 44 219 48L214 58L200 57z' fill='{$dark}' opacity='.7'/><path d='M150 62C160 54 168 48 176 44L170 74z' fill='{$dark}' opacity='.35'/></g>{$blaze}"
        . "<path d='M178 13L174 3C180 4 184 8 185 14z' fill='{$dark}'/>"
        . "<path d='M188 9C182 12 176 13 170 18C160 24 152 36 142 46C136 51 130 54 126 56C130 60 138 60 144 57C150 54 152 48 157 44C162 41 164 34 169 31C173 29 176 24 182 21C188 21 191 25 193 28C194 22 192 14 188 9z' fill='{$mane}'/>"
        . "<circle cx='192.500' cy='31' r='2.300' fill='#0E0B0A'/><circle cx='193.200' cy='30.300' r='.700' fill='#fff'/><path d='M212.500 46.500q1.500 .500 2 2' stroke='#0E0B0A' stroke-width='1.400' fill='none' stroke-linecap='round'/><path d='M209 53.500q-3 -.500 -5 -2.500' stroke='#0E0B0A' stroke-width='1.200' fill='none' stroke-linecap='round'/>";
}

/** A rider's colours, as the paper prints them: a jersey and a cap. */
function track_silk(array $c, int $size = 34): string
{
    [$a, $b, $kind] = $c;
    $cap = $c[3] ?? $b;
    $j = 'M11 14L4 20L8 28L12 25V40H28V25L32 28L36 20L29 14C26 17 14 17 11 14z';
    static $n = 0;
    $id = 'ts' . ++$n;
    $on = match ($kind) {
        'hoops' => "<path d='M0 18h40v4H0zM0 26h40v4H0zM0 34h40v4H0z' fill='{$b}'/>", 'sash' => "<path d='M10 12h7L31 40h-7z' fill='{$b}'/>", 'halves' => "<path d='M20 10h20v32H20z' fill='{$b}'/>",
        'cross' => "<path d='M10 13h5L31 40h-5zM30 13h-5L9 40h5z' fill='{$b}'/>", 'spots' => "<g fill='{$b}'><circle cx='16' cy='21' r='2.500'/><circle cx='24' cy='21' r='2.500'/><circle cx='20' cy='28' r='2.500'/><circle cx='15' cy='35' r='2.500'/><circle cx='25' cy='35' r='2.500'/><circle cx='8' cy='22' r='2'/><circle cx='32' cy='22' r='2'/></g>",
        'stars' => "<path d='M20 19l2.400 5 5.600 .700-4 3.900 1 5.400-5-2.700-5 2.700 1-5.400-4-3.900 5.600-.700z' fill='{$b}'/>", default => "<path d='M4 20L8 28L12 25L10 15zM36 20L32 28L28 25L30 15z' fill='{$b}'/>",
    };
    return "<svg class='tk-silk' viewBox='0 0 40 42' width='{$size}' height='" . (int)round($size * 1.05) . "' aria-hidden='true' focusable='false'><clipPath id='{$id}'><path d='{$j}'/></clipPath><path d='{$j}' fill='{$a}'/><g clip-path='url(#{$id})'>{$on}</g><path d='{$j}' fill='none' stroke='#F1EDE2' stroke-opacity='.28'/><path d='M13 9a7 6.500 0 0114 0h4v2H13z' fill='{$cap}'/></svg>";
}

/** The course from above, with the start of this trip marked and the way they go. */
function track_course_svg(string $shape, int $dist, string $label): string
{
    $d = ['oval' => 'M92 104H190A42 42 0 00190 20H60A42 42 0 0060 104z', 'long' => 'M92 104H214A30 30 0 00214 44C170 44 150 20 110 20H60A42 42 0 0060 104z', 'bend' => 'M92 104H200C250 104 246 60 210 54C176 48 190 20 150 18H64A43 43 0 0064 104z'][$shape];
    $run = min(100, $dist * 10);                         // a lap is ten furlongs, and every race ends at the post
    return "<svg class='tk-course' viewBox='0 0 260 124' role='img' aria-label='{$label}'><path d='{$d}' fill='#1B2A1E' stroke='#34513A' stroke-width='15'/><path d='{$d}' fill='none' stroke='#4A7051' stroke-width='11'/><path d='{$d}' pathLength='100' fill='none' stroke='#E3B53A' stroke-width='3' stroke-dasharray='0 " . (100 - $run) . " {$run} 0'/>"
        . "<path d='M92 92v24' stroke='#F1EDE2' stroke-width='3'/><circle cx='92' cy='90' r='4' fill='#B8413B'/></svg>";
}

// ---- how it went -----------------------------------------------------------------------------------------------------

const MCC_TRACK_STEPS = 12;                // the race is drawn between this many moments

/**
 * How far behind the leader's line a runner is at each moment, in lengths, from the start to the post. Made from the way it was ridden and the
 * race's own number, so everybody sees the same race; the last figure is the real distance it was beaten by.
 */
function track_path(int $race, int $no, string $orders, float $behind, int $field): array
{
    $r = art_random($race * 31 + $no * 7 + 5);
    $r(0, 1);
    $lie = ['f' => 0.2, 's' => 2.6, 'h' => 5.6][$orders] + $r(0, 20) / 10;
    $sway = [$r(4, 13) / 10, $r(0, 62) / 10, $r(3, 9) / 10, $r(0, 62) / 10];
    $move = 0.5 + $r(0, 18) / 100;                       // when it makes its run
    $out = [];
    for ($i = 0; $i <= MCC_TRACK_STEPS; $i++) {
        $t = $i / MCC_TRACK_STEPS;
        $k = max(0, min(1, ($t - $move) / (1 - $move)));
        $k = $k * $k * (3 - 2 * $k);
        $early = min(1, $t * 5);
        $way = $early * ($lie + (1 - $k) * ($sway[0] * sin($t * 7 + $sway[1]) + $sway[2] * sin($t * 15 + $sway[3])));
        $out[] = round((1 - $k) * max(0, $way) + $k * $behind, 2);
    }
    return $out;
}

/** What js/page/track.js needs to play a race: nothing in here is on the page before the off. */
function track_replay(array $r, array $run): array
{
    $field = [];
    foreach ($run as $x) {
        $field[] = ['no' => (int)$x['no'], 'name' => $x['name'], 'silk' => $x['silk'], 'coat' => array_slice(MCC_TRACK_PAINT[$x['coat']], 0, 4), 'marks' => track_marks((int)$x['looks']),
            'mine' => (bool)($x['mine'] ?? false), 'pos' => (int)$x['pos'], 'path' => track_path((int)$r['id'], (int)$x['no'], (string)$x['orders'], (int)$x['behind'] / 10, count($run))];
    }
    return ['id' => (int)$r['id'], 'dist' => (int)$r['dist'], 'ground' => (int)$r['ground'], 'wet' => function_exists('weather_at') ? !empty(weather_at((int)$r['city'], (int)$r['off'])['wet']) : track_rain((int)$r['city'], intdiv((int)$r['off'], 86400)) > 0.35, 'night' => art_phase((int)$r['off']), 'secs' => MCC_TRACK_SHOW - 5, 'off' => (int)$r['off'], 'now' => time(), 'field' => $field,
        'talk' => track_commentary($r, $run)];
}

/** The voice over the loudspeaker: [moment from 0 to 1, words]. The words follow the same paths the horses do. */
function track_commentary(array $r, array $run): array
{
    $dice = art_random((int)$r['id'] * 17 + 1);
    $dice(0, 1);
    $pick = fn (array $a): string => $a[$dice(0, count($a) - 1)];
    $paths = $name = [];
    foreach ($run as $x) {
        $paths[(int)$x['no']] = track_path((int)$r['id'], (int)$x['no'], (string)$x['orders'], (int)$x['behind'] / 10, count($run));
        $name[(int)$x['no']] = $x['name'];
        $orders[(int)$x['no']] = $x['orders'];
        $pos[(int)$x['pos']] = (int)$x['no'];
    }
    $at = function (int $i) use ($paths): array {
        $o = array_map(fn (array $p): float => $p[$i], $paths);
        asort($o);
        return array_keys($o);
    };
    $gap = (float)$paths[$pos[2]][MCC_TRACK_STEPS];
    $say = [[0.0, $pick(['They&#39;re off, and somebody has dropped an umbrella.', 'Gates open. Away they go.', 'And they are running at last.', 'The flag is down. So is half the ink in the city.'])]];
    [$a, $b, $c] = $at(2) + [0, 0, 0];
    $say[] = [0.14, $pick(["{$name[$a]} shows first, from {$name[$b]}.", "It is {$name[$a]} who wants the lead, and nobody argues.", "Early on {$name[$a]}, then {$name[$b]} and {$name[$c]}."])];
    $o = $at(5);
    $say[] = [0.36, $pick(["Down the far side, {$name[$o[0]]} from {$name[$o[1]]}, and {$name[end($o)]} has it all to do.", "{$name[$o[0]]} sets the pace. {$name[$o[1]]} sits in behind. {$name[end($o)]} is admiring the view.", 'Halfway, near enough, and ' . $name[$o[0]] . ' is still in front.'])];
    $o = $at(8);
    $say[] = [0.62, $pick(["Into the turn. {$name[$o[0]]}, {$name[$o[1]]}, {$name[$o[2] ?? $o[0]]}, and the whips are out.", "Here is the straight, and here comes {$name[$pos[1]]}.", "{$name[$o[0]]} leads them round. Behind, everybody has had the same idea at once."])];
    $o = $at(10);
    $say[] = [0.83, $o[0] === $pos[1] ? $pick(["{$name[$pos[1]]} has gone on. Who has an answer?", "{$name[$pos[1]]} from {$name[$pos[2]]}, and the crowd is on its feet."]) : $pick(["{$name[$o[0]]} is still there, but {$name[$pos[1]]} is flying.", "{$name[$o[0]]} is weakening. {$name[$pos[1]]} has seen it."])];
    $say[] = [1.0, match (true) { $gap <= 0.3 => $pick(["A nose! {$name[$pos[1]]}, I think. I hope. {$name[$pos[1]]} from {$name[$pos[2]]}.", "You could not get a cigarette paper between them. {$name[$pos[1]]} has it."]), $gap <= 1.2 => "{$name[$pos[1]]} holds on from {$name[$pos[2]]}.", $gap >= 5 => $pick(["{$name[$pos[1]]}, by the length of a street. The rest are still arriving.", "{$name[$pos[1]]} wins it alone. Somebody call the others a cab."]), default => "{$name[$pos[1]]} wins it, {$name[$pos[2]]} second." }];
    return $say;
}

/** A distance beaten, in the words they use. */
function track_lengths(float $n): string
{
    return match (true) { $n <= 0.2 => 'a nose', $n <= 0.4 => 'a head', $n <= 0.7 => 'half a length', $n <= 1.2 => 'a length', $n >= 20 => 'a long way', default => rtrim(rtrim(number_format(round($n * 2) / 2, 1), '0'), '.') . ' lengths' };
}
