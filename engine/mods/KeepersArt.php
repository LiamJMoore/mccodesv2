<?php
declare(strict_types=1);

/** LMCodes: the drawings of the people behind the counters: the shop as it is from the customer's side, and the face that shows in a lit window. All of it flat, and ours. */

/** For each trade: the wall, the boards of the shelves, the counter and its top, and one colour that sings. */
const MCC_KEEPERS_ROOMS = [
    'grocer' => ['#33473F', '#22312B', '#5A4128', '#7D5E3A', '#E3B53A'], 'food' => ['#5A3229', '#3E211B', '#4A3A26', '#6B5437', '#E9E2CF'], 'chemist' => ['#33504F', '#223837', '#3C3A36', '#5C5850', '#A7C6B4'],
    'pawn' => ['#4A3B2A', '#33281C', '#3A2A1B', '#5C452C', '#E3B53A'], 'flowers' => ['#3F4F3A', '#2C3928', '#4E4A3A', '#6F6A53', '#D98A7C'], 'sea' => ['#2C4456', '#1F3140', '#4B4436', '#6C6450', '#A9C2CE'],
    'guns' => ['#3B3F33', '#282B22', '#33291D', '#54442F', '#C98A3A'], 'blades' => ['#4B3034', '#341F23', '#2F2B2A', '#4D4745', '#C9C4B6'], 'tailor' => ['#473A4F', '#30263A', '#4A3626', '#6E5238', '#E9E2CF'],
    'books' => ['#4F3B2B', '#35261A', '#3B2C1E', '#5D4731', '#B8493C'], 'iron' => ['#3C444A', '#282F34', '#4A4034', '#6D5F4C', '#C98A3A'], 'gym' => ['#54382B', '#39241B', '#3D3A38', '#5B5653', '#B8493C'],
    'jewel' => ['#2E3350', '#1F2339', '#2B2431', '#4A3F54', '#E3B53A'], 'clocks' => ['#4A4030', '#322B1F', '#3A2A1B', '#5C452C', '#E9E2CF'], 'tech' => ['#2B3E4C', '#1C2A35', '#2E2E33', '#4A4A52', '#7FC1B8'],
    'games' => ['#54364A', '#392332', '#3A3140', '#5A4C62', '#E3B53A'], 'home' => ['#4F4636', '#362F23', '#51402B', '#74603F', '#D98A7C'], 'any' => ['#40403F', '#2B2B2B', '#4A3A26', '#6B5437', '#E3B53A'],
];

/** One thing on a shelf: standing on $y, starting at $x. [svg, width]. $n picks which, $c are the colours of the room. */
function keepers_thing(string $kind, float $x, float $y, int $n, array $c): array
{
    $dark = $c[1];
    $dim = $c[3];
    $lit = $c[4];
    $at = fn (string $svg, int $w): array => ["<g transform='translate({$x} {$y})'>{$svg}</g>", $w];
    $jar = fn (string $a, string $b): array => $at("<path d='M2 0v-20q0-4 4-4h10q4 0 4 4v20z' fill='{$a}'/><path d='M4-28h14v5H4z' fill='{$b}'/><path d='M5-14h12v8H5z' fill='{$b}'/>", 26);
    $tin = fn (string $a, string $b): array => $at("<path d='M0-18h15v18H0z' fill='{$a}'/><path d='M0-13h15v7H0z' fill='{$b}'/>", 18);
    $box = fn (string $a, string $b, int $w = 26, int $h = 20): array => $at("<path d='M0-{$h}h{$w}v{$h}H0z' fill='{$a}'/><path d='M0-{$h}h{$w}v5H0z' fill='{$b}'/>", $w + 4);
    $bottle = fn (string $a, string $b): array => $at("<path d='M2 0v-20q0-5 4-7v-8h5v8q4 2 4 7v20z' fill='{$a}'/><path d='M2-14h13v8H2z' fill='{$b}'/>", 19);
    $set = match ($kind) {
        'grocer', 'any' => [$tin($dim, $lit), $jar('#7A5A3A', $dim), $tin('#8C3F34', '#E9E2CF'), $box('#6B5437', $dim), $tin('#46645A', $lit), $bottle('#2C3A30', $dim), $at("<path d='M0 0v-22q8-8 16 0v22z' fill='#C9B48A'/><path d='M4-14h8' stroke='#6B5437' stroke-width='2'/>", 20)],
        'food' => [$at("<path d='M0 0v-8q0-10 13-10t13 10v8z' fill='#B9803F'/><path d='M5-10l5-4M12-11l5-4' stroke='#7A5024' stroke-width='2'/>", 30), $bottle('#8C3F34', '#E9E2CF'), $at("<path d='M0-14h22v7q0 7-11 7T0-7z' fill='#C9C4B6'/><path d='M6-18q2-4 0-8M13-18q2-4 0-8' stroke='#C9C4B6' stroke-width='2' fill='none'/>", 27), $jar('#5F6B3C', $dim), $box('#7D5E3A', '#E9E2CF', 24, 14)],
        'chemist' => [$bottle('#355F58', '#E9E2CF'), $jar('#6E8F8A', '#E9E2CF'), $bottle('#6A3A2C', '#E9E2CF'), $box('#E9E2CF', '#B8493C', 20, 16), $at("<path d='M9-30h7v10l9 16q1 4-3 4H3q-4 0-3-4l9-16z' fill='#8FB3A2'/><path d='M4-8h17l2 4q0 2-2 2H4q-2 0-2-2z' fill='{$dark}'/>", 28)],
        'pawn' => [$at("<circle cx='13' cy='-15' r='13' fill='{$lit}'/><circle cx='13' cy='-15' r='10' fill='#E9E2CF'/><path d='M13-22v7h5' stroke='#1B1812' stroke-width='2' fill='none'/><path d='M4 0l4-5h10l4 5z' fill='{$lit}'/>", 31), $at("<path d='M8 0h10v-14q9-2 9-16H-1q0 14 9 16z' fill='#B9B2A6'/>", 32), $at("<path d='M0-22q0-10 9-10 5 0 5 6l8 4v10l-8-2v14H4V-12Q0-15 0-22z' fill='#8A6A3A'/>", 28), $box('#5C452C', $lit, 30, 22), $at("<path d='M0-26h22v26H0z' fill='{$lit}'/><path d='M3-23h16v20H3z' fill='#46645A'/><path d='M3-6l6-7 4 4 3-3 3 5v4H3z' fill='{$dark}'/>", 28)],
        'flowers' => [...array_map(fn (string $f): array => $at("<path d='M4 0l-2-14h18L18 0z' fill='{$dim}'/><path d='M11-14v-16M11-16q-7-2-8-12M11-16q7-2 9-11' stroke='#6E8F5A' stroke-width='2' fill='none'/><circle cx='11' cy='-32' r='5' fill='{$f}'/><circle cx='3' cy='-29' r='4.500' fill='{$f}'/><circle cx='20' cy='-28' r='4.500' fill='{$f}'/>", 28), ['#D98A7C', '#E3B53A', '#E9E2CF', '#8C7AA8', '#B8493C'])],
        'sea' => [$at("<path d='M0-9q14-12 30-3l8-6v18l-8-6Q14 3 0-9z' fill='#A9C2CE'/><circle cx='7' cy='-10' r='1.800' fill='{$dark}'/><path d='M14-14q4 5 0 9' stroke='{$dark}' stroke-width='1.500' fill='none'/>", 43), $at("<path d='M0-20h22v16q0 4-4 4H4q-4 0-4-4z' fill='#5E7A88'/><path d='M0-14h22' stroke='{$dark}' stroke-width='2'/>", 27), $at("<circle cx='12' cy='-14' r='12' fill='none' stroke='#E9E2CF' stroke-width='6'/><path d='M12-29v6M12-5v6M-3-14h6M21-14h6' stroke='#B8493C' stroke-width='6'/>", 32), $jar('#46645A', '#E9E2CF')],
        'guns' => [$at("<path d='M0-7l28-7h20v5H32l-6 3-12 1-4 5H2z' fill='#17171A'/><path d='M0-7l12-3 2 5-4 5H2z' fill='#7D5E3A'/>", 54), $box('#5B5F3F', $lit, 26, 16), $at("<path d='M0-16h22v6h-9l-3 10H3l2-10H0z' fill='#17171A'/><path d='M3 0l2-9h6L9 0z' fill='#7D5E3A'/>", 28), $box('#6B4A2C', '#E9E2CF', 22, 12), $box('#5B5F3F', $lit, 30, 20)],
        'blades' => [$at("<path d='M8 0h4v-10H8z' fill='#7D5E3A'/><path d='M2-10h16v-3H2z' fill='{$lit}'/><path d='M7-13h6v-20l-3-5-3 5z' fill='#D8D4C8'/>", 24), $at("<path d='M0-3h14v-5H0z' fill='#5C452C'/><path d='M14-2q18 0 26-10-10 2-26 2z' fill='#D8D4C8'/>", 45), $at("<path d='M7 0h5v-34H7z' fill='#7D5E3A'/><path d='M12-34q14 2 14 14-6-4-14-4z' fill='#C9C4B6'/>", 31), $box('#33241C', '#C9C4B6', 28, 10)],
        'tailor' => [...array_map(fn (array $f): array => $at("<path d='M0-10h30v10H0zM2-20h27v9H2zM1-29h28v8H1z' fill='{$f[0]}'/><path d='M0-10h30v3H0zM1-29h28v2H1z' fill='{$f[1]}'/>", 36), [['#5E4E6B', '#8C7AA8'], ['#6B5437', '#C9B48A'], ['#46525E', '#8FA3B0']]), $at("<path d='M2-6h26v4q-13 4-26 0z' fill='#17171A'/><path d='M7-6v-14q8-4 16 0v14z' fill='#17171A'/><path d='M7-11h16v4H7z' fill='#B8493C'/>", 34), $at("<path d='M4-14h16v14H4zM0-20h24v6H0z' fill='{$dim}'/><path d='M4-10h16M4-5h16' stroke='{$lit}' stroke-width='1.500'/>", 28)],
        'books' => [...array_map(fn (array $b): array => $at(implode('', array_map(fn (int $i): string => "<path d='M" . $i * 7 . "-{$b[$i]}h6v{$b[$i]}h-6z' fill='" . ['#8C3F34', '#46645A', '#C9B48A', '#3F5F8C', '#6B4A7E'][($i + $b[0]) % 5] . "'/>", range(0, 3))), 29), [[28, 25, 30, 26], [24, 29, 27, 22], [30, 23, 26, 28]]), $at("<path d='M0-6h26v6H0zM2-12h23v5H2zM1-17h20v4H1z' fill='#8C3F34'/><path d='M2-12h23v5H2z' fill='#C9B48A'/>", 31)],
        'iron' => [$at("<path d='M10 0h5v-24h-5z' fill='#7D5E3A'/><path d='M0-32h20l6 5-6 4H0z' fill='#9AA3A8'/>", 30), $at("<path d='M9-2v-18q-8-3-7-12l6 5 5-5q5 8-2 12v18z' fill='#9AA3A8'/>", 20), $tin('#8A6A3A', $dark), $at("<circle cx='13' cy='-13' r='13' fill='#7E878C'/><circle cx='13' cy='-13' r='5' fill='{$dark}'/><path d='M13-28v5M13-3v5M-2-13h5M23-13h5' stroke='#7E878C' stroke-width='5'/>", 32), $box('#6D5F4C', $lit, 28, 18)],
        'gym' => [$at("<path d='M0-22h8v22H0zM34-22h8v22h-8zM8-13h26v4H8z' fill='#17171A'/>", 48), $at("<path d='M2 0q-6-14 6-22 14-4 14 10 6 2 2 8l-6 4z' fill='#B8493C'/><path d='M4 0h16v-4H4z' fill='#E9E2CF'/>", 30), $at("<path d='M5-20q8-8 16 0l-3 4q-5-4-10 0z' fill='#17171A'/><circle cx='13' cy='-9' r='10' fill='#17171A'/>", 30), $tin('#E9E2CF', '#B8493C')],
        'jewel' => [$at("<path d='M0-4h26v4H0z' fill='{$dim}'/><path d='M3-4v-12q0-12 10-12t10 12v12z' fill='#46507A'/><circle cx='13' cy='-12' r='5' fill='none' stroke='{$lit}' stroke-width='2.500'/><path d='M10-19h6l-3 4z' fill='#E9E2CF'/>", 32), $at("<path d='M5 0q-6-18 4-24l4-6 4 6q10 6 4 24z' fill='#17171A'/><path d='M5-20q8 14 16 0' stroke='{$lit}' stroke-width='2.500' fill='none'/><circle cx='13' cy='-12' r='3' fill='#7FC1B8'/>", 32), $box('#6B2F3A', $lit, 24, 12)],
        'clocks' => [$at("<circle cx='13' cy='-15' r='14' fill='{$dim}'/><circle cx='13' cy='-15' r='11' fill='#E9E2CF'/><path d='M13-23v8l5 3' stroke='#1B1812' stroke-width='2' fill='none'/>", 32), $at("<path d='M0 0v-24l12-10 12 10V0z' fill='#7D5E3A'/><circle cx='12' cy='-18' r='7' fill='#E9E2CF'/><path d='M12-22v4h3' stroke='#1B1812' stroke-width='1.500' fill='none'/><path d='M12-9v6' stroke='{$dim}' stroke-width='3'/>", 30), $at("<path d='M3 0h18v-4H3zM3-30h18v4H3z' fill='{$dim}'/><path d='M5-26h14q0 7-5 11 5 4 5 11H5q0-7 5-11-5-4-5-11z' fill='#A7C6B4'/>", 28)],
        'tech' => [$at("<path d='M0-26h36v22H0z' fill='#121317'/><path d='M3-23h30v16H3z' fill='#7FC1B8'/><path d='M6-18h14M6-13h20' stroke='#1C2A35' stroke-width='2'/><path d='M12-4h12v4H12z' fill='#121317'/>", 42), $at("<path d='M0-24h13v24H0z' fill='#121317'/><path d='M2-21h9v16H2z' fill='#8C7AA8'/>", 18), $box('#4A4A52', '#7FC1B8', 28, 16), $at("<path d='M2-6v-8q0-12 12-12t12 12v8' stroke='#121317' stroke-width='4' fill='none'/><path d='M-1-12h7V0h-7zM22-12h7V0h-7z' fill='#B8493C'/>", 34)],
        'games' => [$box('#B8493C', '#E9E2CF', 34, 10), $at("<path d='M0-20h20V0H0z' fill='#E9E2CF'/><g fill='#1B1812'><circle cx='5' cy='-15' r='2'/><circle cx='15' cy='-5' r='2'/><circle cx='10' cy='-10' r='2'/></g>", 25), $at("<path d='M3 0h18v-4q-4-2-5-10 5-3 3-8-2-5-7-5t-7 5q-2 5 3 8-1 8-5 10z' fill='#3F5F8C'/>", 28), $box('#46645A', '#E3B53A', 30, 22), $at("<circle cx='12' cy='-12' r='12' fill='#E3B53A'/><path d='M0-12h24M12-24q-8 12 0 24M12-24q8 12 0 24' stroke='#392332' stroke-width='2' fill='none'/>", 29)],
        default => [$at("<path d='M4-34h18l6 16H-2z' fill='{$lit}'/><path d='M11-18h4v14h-4zM5-4h16v4H5z' fill='{$dim}'/>", 34), $at("<path d='M0-14q0-6 6-6h24q6 0 6 6V0H0z' fill='#6E8F8A'/><path d='M0-8h36' stroke='{$dark}' stroke-width='2'/>", 42), $at("<path d='M5 0q-8-12 0-20v-8h10v8q8 8 0 20z' fill='#3F5F8C'/><path d='M1-12h18' stroke='#E9E2CF' stroke-width='3'/>", 26), $box('#8C7AA8', '#E9E2CF', 26, 24)],
    };
    return $set[$n % count($set)];
}

/** The window: what hour it is and what is coming down. */
function keepers_window(int $city, int $now): string
{
    $sky = weather_at($city, $now);
    $h = (int)date('G', $now);
    [$air, $far, $near] = $h < 5 || $h >= 21 ? ['#161B2C', '#0F1320', '#0B0D16'] : ($h < 8 ? ['#8A6A62', '#5B474A', '#3A2F35'] : ($h < 17 ? ['#8FA9B0', '#64797F', '#45545A'] : ['#A8643F', '#6B3F33', '#3E2826']));
    $as = ($sky['off'] ?? false) ? 'clear' : $sky['as'];
    if ($as !== 'clear' && $as !== 'heat' && $h >= 8 && $h < 17) {
        [$air, $far, $near] = ['#6F7C82', '#525E64', '#3A4449'];
    }
    $o = "<path d='M26 34h126v132H26z' fill='{$air}'/>";
    $o .= $as === 'clear' && ($h < 5 || $h >= 21) ? "<circle cx='124' cy='62' r='11' fill='#E9E2CF'/>" : ($as === 'heat' && $h >= 8 && $h < 17 ? "<circle cx='120' cy='64' r='15' fill='#E3B53A'/>" : '');
    $o .= "<path d='M26 166v-58h16V94h18v18h14V84h22v22h12v-14h18v20h26v52z' fill='{$far}'/><path d='M26 166v-34h24v-10h20v18h26v-22h22v16h34v32z' fill='{$near}'/>";
    if ($h < 7 || $h >= 17) {
        $o .= "<path d='M34 138h5v7h-5zM56 128h5v7h-5zM102 126h5v7h-5zM102 144h5v7h-5zM136 142h5v7h-5zM78 150h5v7h-5z' fill='#E3B53A'/>";
    }
    if (in_array($as, ['rain', 'storm'], true)) {
        $o .= "<path d='M36 44l-6 18M58 40l-6 18M82 48l-6 18M106 40l-6 18M130 50l-6 18M148 42l-6 18M46 78l-6 18M70 84l-6 18M96 80l-6 18M120 86l-6 18M142 82l-6 18M56 116l-6 18M88 120l-6 18M116 124l-6 18' stroke='#C6D3D8' stroke-width='2' opacity='.7'/>";
    } elseif ($as === 'snow') {
        $o .= "<g fill='#F1EDE2'><circle cx='42' cy='52' r='3'/><circle cx='70' cy='70' r='2.500'/><circle cx='96' cy='48' r='3'/><circle cx='134' cy='72' r='3'/><circle cx='56' cy='96' r='2.500'/><circle cx='112' cy='92' r='3'/><circle cx='84' cy='112' r='2.500'/><path d='M26 166v-7q30-7 63-2t63-3v12z'/></g>";
    } elseif ($as === 'fog') {
        $o .= "<path d='M26 88h126v14H26zM26 116h126v18H26zM26 146h126v20H26z' fill='#B9C0BE' opacity='.55'/>";
    }
    return $o . "<path d='M20 28h138v144H20zM28 36v128h122V36z' fill='#17140F' fill-rule='evenodd'/><path d='M87 36h5v128h-5zM28 96h122v5H28z' fill='#17140F'/>";
}

/** A keeper's head and shoulders alone, on a square of 480 to be put into another drawing. Somebody of Souls.php keeps their own drawing. */
function keepers_bust(array $p): string
{
    if ($p['soul'] !== '' && ($look = souls_look($p['soul']))) {
        $svg = str_replace($look['bg'], '', souls_face($p['soul'], 97));
        return "<g transform='scale(5)'>" . preg_replace('/^<svg[^>]*>|<\/svg>$/', '', $svg) . '</g>';
    }
    return person_bust(person_clean(keepers_look($p)), 'k' . substr(md5($p['id']), 0, 5), true);
}

/** Their looks as engine/Person.php has them, from the line in the books. $line is for whoever minds the shop. */
function keepers_look(array $p, ?string $line = null): array
{
    if ($line === null && isset($p['face'])) {
        return $p['face'];
    }
    preg_match_all('/(\w+)=(\w+)/', $line ?? $p['look'], $m);
    $look = ['wear' => []];
    foreach (array_combine($m[1], $m[2]) as $k => $v) {
        if (isset(MCC_PERSON[$k])) {
            $look[$k] = $v;
        } else {
            $look['wear'][$k === 'smoke' ? 'mouth' : $k] = $v;
        }
    }
    return $look + ['beard' => 'none', 'paint' => 'none'];
}

/** The face for a lit window: a portrait that the browser keeps. The four who belong to Souls.php are drawn in place. $relief is the look of whoever minds the shop. */
function keepers_face(array $p, int $size, ?string $relief = null): string
{
    return $relief === null && $p['soul'] !== '' ? souls_face($p['soul'], $size)
        : "<img src='art.php?k=try&amp;c=" . person_encode(person_clean(keepers_look($p, $relief))) . "' width='{$size}' height='{$size}' alt='' loading='lazy' />";
}

/** The shop from the customer's side. $relief is the look of whoever is minding it, '' for nobody to be seen, or null; $on is an item to draw on the counter. */
function keepers_scene_svg(array $p, int $now, ?string $relief = null, ?array $on = null): string
{
    $c = MCC_KEEPERS_ROOMS[$p['kind']] ?? MCC_KEEPERS_ROOMS['any'];
    $r = keepers_dice("shelf|{$p['shop']}");
    $r(0, 9);
    $turn = $p['shop'] % 2 === 0 ? " transform='matrix(-1 0 0 1 640 0)'" : '';                 // every other shop is the other way about
    $o = "<g{$turn}><path d='M0 0h640v300H0z' fill='{$c[0]}'/><path d='M0 0h640v10H0z' fill='{$c[1]}'/><path d='M0 214h640v30H0z' fill='{$c[1]}'/>";
    foreach ([86, 146, 206] as $n => $y) {                              // the shelves, with a gap here and there
        $o .= "<path d='M180 {$y}h446v7H180z' fill='{$c[1]}'/><path d='M196 " . ($y + 7) . "v10M406 " . ($y + 7) . "v10M610 " . ($y + 7) . "v10' stroke='{$c[1]}' stroke-width='5'/>";
        for ($x = 190 + $r(0, 12); $x < 584;) {
            if ($r(0, 6) === 0) {
                $x += 16;
                continue;
            }
            if ($x > 250 && $x < 372 && $n > 0) {                       // nobody sees what is behind them
                $x = 376;
                continue;
            }
            [$svg, $w] = keepers_thing($p['kind'], $x, $y, $r(0, 9), $c);
            $o .= $svg;
            $x += $w + $r(1, 7);
        }
    }
    $o .= keepers_window($p['city'], $now);
    $o .= "<path d='M560 0v30' stroke='#17140F' stroke-width='3'/><path d='M536 46q2-18 24-18t24 18z' fill='#17140F'/><path d='M546 46h28q-2 9-14 9t-14-9z' fill='{$c[4]}'/>";
    $o .= "</g><g transform='translate(186 6) scale(.52)'>" . ($relief === null ? keepers_bust($p) : ($relief === '' ? '' : person_bust(person_clean(keepers_look($p, $relief)), 'k' . substr(md5($relief), 0, 5), true))) . '</g>';
    $o .= "<g{$turn}><path d='M0 240h640v60H0z' fill='{$c[2]}'/><path d='M0 234h640v12H0z' fill='{$c[3]}'/><path d='M0 266h640M108 246v54M320 246v54M532 246v54' stroke='{$c[1]}' stroke-width='2' opacity='.6'/>";
    $o .= "<g transform='translate(76 234)'><path d='M0 0h64v-9H0z' fill='#17140F'/><path d='M5-9l6-32h42l6 32z' fill='#2E2A26'/><path d='M14-37h36v12H14z' fill='#A7C6B4'/><path d='M18-29h6M28-29h6M38-29h6' stroke='#17140F' stroke-width='3'/><g fill='{$c[4]}'><circle cx='17' cy='-17' r='2.500'/><circle cx='27' cy='-17' r='2.500'/><circle cx='37' cy='-17' r='2.500'/><circle cx='47' cy='-17' r='2.500'/></g></g>";      // the till
    if ($relief === '') {                                               // a card, propped up where they would be
        $o .= "<path d='M272 234l8-62h84l8 62z' fill='#B9B2A6'/><path d='M268 236l10-66h82l10 66z' fill='#E9E2CF'/><path d='M288 184h62M284 196h68M294 208h48' stroke='#1B1812' stroke-width='4'/><path d='M292 222h52' stroke='#B8493C' stroke-width='4'/>";
    }
    $o .= '</g>' . ($on !== null ? "<g transform='translate(436 158)'>" . preg_replace('/^<svg /', "<svg x='0' y='0' ", item_art($on, 78)) . '</g>'
        : "<g{$turn}><g transform='translate(492 234)'><path d='M-15 0h30v-4h-30z' fill='#17140F'/><path d='M-12-4q0-14 12-14t12 14z' fill='{$c[4]}'/><circle cy='-20' r='2.500' fill='{$c[4]}'/></g></g>");                                       // a bell, or what is being talked about
    return "<svg class='room' viewBox='0 0 640 300' preserveAspectRatio='xMidYMid slice' aria-hidden='true' focusable='false'>{$o}</svg>";
}
