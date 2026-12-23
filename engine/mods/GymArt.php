<?php
declare(strict_types=1);

/**
 * LMCodes: the gyms, drawn. Each is one room, 480 by 150, with the floor at 126 and what matters between 150 and 330 across, so
 * that a phone can show the middle of it. gym_scenes() puts all the rooms on the page once; gym_scene() shows one of them.
 */

/** Somebody at it, as a dark shape: head, neck, hips, then each arm (elbow, hand) and leg (knee, foot). */
function gym_body(array $head, array $neck, array $hips, array $arms, array $legs, string $fill = '#0C0B0E'): string
{
    $d = function (array $from, array $limb): string {
        return "M{$from[0]} {$from[1]}L{$limb[0]} {$limb[1]} {$limb[2]} {$limb[3]}";
    };
    return "<g fill='none' stroke='{$fill}' stroke-linecap='round' stroke-linejoin='round'><circle cx='{$head[0]}' cy='{$head[1]}' r='6.5' fill='{$fill}' stroke='none'/>"
        . "<path stroke-width='13' d='M{$neck[0]} " . ($neck[1] + 5) . "L{$hips[0]} {$hips[1]}'/><path stroke-width='6' d='" . implode('', array_map(fn (array $l): string => $d([$neck[0], $neck[1] + 2], $l), $arms)) . "'/>"
        . "<path stroke-width='7.5' d='" . implode('', array_map(fn (array $l): string => $d($hips, $l), $legs)) . "'/></g>";
}

/** The inside of one room. */
function gym_room(string $gym): string
{
    $r = fn (string $fill, float $x, float $y, float $w, float $h, string $more = ''): string => "<rect x='{$x}' y='{$y}' width='{$w}' height='{$h}' fill='{$fill}'{$more}/>";
    $p = fn (string $fill, string $d, string $more = ''): string => "<path d='{$d}' fill='{$fill}'{$more}/>";
    $l = fn (string $stroke, float $w, string $d, string $more = ''): string => "<path d='{$d}' fill='none' stroke='{$stroke}' stroke-width='{$w}'{$more}/>";
    $many = fn (int $from, int $to, int $step, callable $f): string => implode('', array_map($f, range($from, $to, $step)));
    $room = fn (string $wall, string $floor): string => $r($wall, 0, 0, 480, 126) . $r($floor, 0, 126, 480, 24);
    return match ($gym) {
        'cellar' => $room('#2A3642', '#1B232B')
            . $l('#222C36', 1.5, $many(14, 110, 16, fn ($y) => "M0 {$y}H480") . $many(0, 5, 1, fn ($i) => $many(20 + $i % 2 * 20, 460, 40, fn ($x) => "M{$x} " . (14 + $i * 16) . 'v16')))
            . $p('#141B22', 'M0 0H480V26C420 26 400 60 396 126H372C372 50 330 26 240 26S108 50 108 126H84C80 60 60 26 0 26Z')
            . $p('#4B6176', 'M404 46l44-8v34l-44 6z') . $l('#141B22', 3, 'M418 43v33M432 40v34') . $p('#5D788F', 'M404 78l44-6 22 54H384z', " opacity='.22'")
            . $l('#0F151B', 7, 'M108 38H372') . $p('#C9DDEA', 'M128 41h6l-3 16zM140 41h5l-2 10zM176 41h6l-3 20zM300 41h6l-3 13zM312 41h5l-2 22zM346 41h6l-3 12z')
            . $p('#E9C56A', 'M240 58l60 68H180z', " opacity='.2'") . $l('#0F151B', 1.5, 'M240 38v14') . "<circle cx='240' cy='57' r='5.5' fill='#FBE3A0'/>"
            . $l('#0C0B0E', 3, 'M196 72H284') . $r('#8C3F36', 184, 62, 15, 20) . $r('#66707A', 281, 62, 15, 20) . $l('#0C0B0E', 1.5, 'M184 67h15M281 67h15')
            . gym_body([240, 79], [240, 88], [240, 104], [[222, 86, 222, 73], [258, 86, 258, 73]], [[232, 114, 226, 125], [248, 114, 254, 125]])
            . "<ellipse cx='330' cy='136' rx='46' ry='5' fill='#5D788F' opacity='.5'/><path d='M286 92q8-6 14-1t13-4M292 100q6-4 11-1' fill='none' stroke='#C9DDEA' stroke-width='2.5' stroke-linecap='round' opacity='.45'/>",
        'boiler' => $room('#4A2B1E', '#22140F')
            . $l('#3A2017', 9, 'M0 22H150V60M480 34H352V60M60 22V126M430 34V126') . $l('#6B4030', 3, 'M0 20H147M480 32H355M58 26V126M428 38V126')
            . "<circle cx='292' cy='72' r='58' fill='#1A1210'/><circle cx='292' cy='72' r='50' fill='#2E211D'/><circle cx='292' cy='72' r='50' fill='none' stroke='#7A5240' stroke-width='2' stroke-dasharray='1 12.1' stroke-linecap='round'/>"
            . "<circle cx='262' cy='44' r='10' fill='#E9DFC8'/><path d='M262 44l5-6' stroke='#8C2F22' stroke-width='2'/><circle cx='322' cy='44' r='10' fill='#E9DFC8'/><path d='M322 44l-6 4' stroke='#8C2F22' stroke-width='2'/>"
            . $p('#F08A2C', 'M264 104V84a28 22 0 0156 0v20z') . $p('#FFD56B', 'M274 104q2-18 9-22 0 8 6 10 1-11 8-14 0 10 6 13 4-4 4-7 6 10 4 20z') . $r('#1A1210', 250, 104, 84, 22)
            . $p('#F08A2C', 'M250 126H172L132 150H300z', " opacity='.3'") . $p('#0F0B0A', 'M96 126q18-34 44-26 18 6 24 26z') . $p('#2B211E', 'M112 112l10-8 9 7-10 6zM130 118l9-7 9 7z')
            . gym_body([210, 62], [206, 72], [196, 94], [[220, 84, 234, 90], [212, 90, 222, 96]], [[206, 108, 202, 125], [186, 108, 178, 125]]) . $l('#0C0B0E', 3.5, 'M206 99L250 88') . $p('#0C0B0E', 'M246 82l18 1 2 9-18 2z')
            . $p('#EADCCB', 'M330 12q14-12 26 0 16-6 18 8 14 4 4 14H326q-10-12 4-22z', " opacity='.16'"),
        'church' => $room('#3C4A3E', '#6A4B2E')
            . $l('#2F3B32', 2, 'M0 84H480') . $r('#33402F', 0, 86, 480, 40) . $l('#2B3628', 1.5, $many(16, 470, 24, fn ($x) => "M{$x} 88V126"))
            . $many(70, 410, 85, fn ($x) => $p('#1F2922', "M{$x} 78V36q0-20 21-28 21 8 21 28V78z") . $p($x === 240 ? '#F4DFA0' : '#C7B97E', 'M' . ($x + 4) . ' 74V38q0-16 17-23 17 7 17 23V74z') . $l('#1F2922', 2.5, 'M' . ($x + 21) . ' 14V76M' . ($x + 2) . ' 42h38M' . ($x + 2) . ' 58h38'))
            . $p('#F4DFA0', 'M262 126H318L346 150H272z', " opacity='.22'") . $l('#54391F', 1.2, $many(-60, 470, 44, fn ($x) => "M{$x} 150l46-24"))
            . $l('#B79A66', 4, 'M352 0V112') . "<circle cx='352' cy='114' r='5' fill='#B79A66'/>"
            . $l('#A8773F', 3, $many(0, 32, 8, fn ($y) => 'M118 ' . (80 + $y) . 'h30M118 ' . (80 + $y) . 'v-16') . 'M121 112v14M146 112v14')
            . "<path d='M212 96Q198 20 240 22 284 20 268 96 266 134 240 134 214 134 212 96Z' fill='none' stroke='#E9C56A' stroke-width='2'/>"
            . gym_body([240, 50], [240, 60], [240, 82], [[226, 78, 213, 92], [254, 78, 267, 92]], [[231, 96, 237, 113], [250, 95, 245, 112]]) . "<ellipse cx='240' cy='130' rx='22' ry='3' fill='#2C1C0F' opacity='.6'/>"
            . "<circle cx='430' cy='104' r='9' fill='#E6E0CF'/><path d='M430 104v-6M430 104h4' stroke='#1F2922' stroke-width='1.6'/>",
        'dockers' => $room('#2B3940', '#1C2226')
            . $r('#7E97A0', 92, 18, 296, 108) . $r('#9BB2B8', 92, 18, 296, 40) . "<circle cx='330' cy='44' r='11' fill='#EFE6CB'/>" . $r('#55707A', 92, 92, 296, 34) . $l('#89A3AB', 1.5, 'M110 102h40M196 99h30M330 100h36M300 110h30')
            . $p('#2A2F35', 'M92 58h62l22 46H92z') . $p('#7C2F27', 'M92 88h77l8 16H92z') . $r('#EDE4CF', 100, 40, 34, 18) . $p('#2A2F35', 'M108 24h11v16h-11z') . $l('#4A6069', 3, 'M356 92V30L296 44M356 30l20 10')
            . $l('#1A1F23', 2, 'M296 44V62') . $p('#1A1F23', 'M291 62h10v5q6 8-4 12-8 1-8-6h4q1 4 4 2 3-4-2-6h-4z')
            . $p('#1E272C', 'M0 0H480V18H0zM0 0H92V126H0zM388 0h92V126h-92z') . $l('#263238', 2, 'M20 18V126M46 18V126M72 18V126M408 18V126M434 18V126M460 18V126')
            . $many(0, 2, 1, fn ($i) => $r('#A87B45', 330 + $i * 4, 100 - $i * 26, 50 - $i * 6, 26) . $l('#6D4B26', 2, 'M' . (331 + $i * 4) . ' ' . (107 - $i * 26) . 'h' . (48 - $i * 6) . 'M' . (331 + $i * 4) . ' ' . (118 - $i * 26) . 'h' . (48 - $i * 6)))
            . $r('#B98A4E', 196, 34, 46, 30) . $l('#6D4B26', 2, 'M197 42h44M197 55h44M206 35v28M232 35v28')
            . gym_body([219, 74], [217, 82], [212, 100], [[202, 76, 204, 66], [234, 76, 234, 66]], [[224, 110, 226, 125], [202, 111, 194, 124]])
            . $p('#8D8468', 'M120 126q-4-20 14-22 20 2 16 22zM146 126q-2-16 12-18 16 2 14 18z') . $l('#5F583F', 1.5, 'M127 106l14 0M152 110l12 0'),
        'canvas' => $room('#40211F', '#1C1010')
            . $many(26, 90, 32, fn ($x) => $r('#D8C9A2', $x, 40, 24, 34) . $r('#8C2F22', $x + 3, 44, 18, 8) . $l('#40211F', 1.5, 'M' . ($x + 4) . ' 58h16M' . ($x + 4) . ' 63h16M' . ($x + 4) . ' 68h10'))
            . $p('#FFF0C2', 'M214 18h52l92 90H122z', " opacity='.17'") . $p('#120B0B', 'M222 0h36l10 16h-56z') . $p('#FFF0C2', 'M212 16h56l-3 5h-50z')
            . $p('#D9CBAA', 'M112 108H368L392 122H88z') . $r('#6E2A24', 88, 122, 304, 18) . $l('#4A1B17', 2, $many(108, 380, 24, fn ($x) => "M{$x} 123v16"))
            . $l('#D8C9A2', 2.5, 'M112 62H368M112 77H368M112 92H368', " opacity='.75'") . $r('#B3372B', 106, 54, 10, 56) . $r('#3B5E86', 364, 54, 10, 56)
            . gym_body([216, 54], [213, 64], [206, 86], [[226, 70, 240, 63], [224, 78, 230, 68]], [[217, 98, 215, 112], [196, 98, 188, 112]]) . "<circle cx='242' cy='62' r='5.5' fill='#B3372B'/><circle cx='231' cy='66' r='5.5' fill='#8C2A20'/>"
            . gym_body([266, 56], [269, 66], [275, 87], [[258, 74, 254, 58], [264, 82, 258, 68]], [[264, 99, 266, 112], [285, 98, 293, 112]], '#1C1518') . "<circle cx='254' cy='57' r='5.5' fill='#3B5E86'/><circle cx='258' cy='67' r='5.5' fill='#2F4B6C'/>"
            . $l('#D8C9A2', 2.5, 'M88 70H392', " opacity='.9'") . $l('#120B0B', 3, 'M432 0V34') . $p('#120B0B', 'M422 34h20l3 8v46q-13 8-26 0V42z') . $l('#5A2E2A', 2, 'M419 54h26M419 76h26'),
        'baths' => $room('#7FB1A9', '#2B5551')
            . $p('#CFE3DA', 'M0 0H480V44Q240-18 0 44z') . $l('#4E837C', 2.5, 'M0 44Q240-18 480 44M60 0V31M120 0V20M180 0V15M240 0V13M300 0V15M360 0V20M420 0V31')
            . $r('#E7EEE4', 0, 56, 480, 9) . $r('#3F7D76', 0, 65, 480, 85) . $l('#579A91', 1.2, $many(75, 125, 10, fn ($y) => "M0 {$y}H480") . $many(10, 470, 20, fn ($x) => "M{$x} 65V126"))
            . $p('#2C625C', 'M0 150V112L480 138V150z') . $l('#3F7D76', 1.2, 'M0 124L240 137M60 150V116M140 150V120M220 150V125M300 150V129M380 150V133')
            . "<g fill='#E7EEE4' font-family='Big Shoulders,Impact,sans-serif' font-weight='900' font-size='17'><text x='150' y='86'>9 FT</text><text x='318' y='86'>6 FT</text></g>"
            . $l('#D9E4DC', 3, 'M84 48V116M102 48V118M84 72h18M84 86h18M84 100h18M84 48q0-8 9-8t9 8') . $p('#E9C56A', 'M392 50h70v6h-70z') . $r('#4E837C', 446, 56, 8, 10)
            . gym_body([252, 74], [247, 83], [236, 103], [[256, 97, 268, 90], [234, 91, 222, 98]], [[254, 110, 246, 125], [222, 112, 206, 108]], '#0F1F1E')
            . $l('#CFE3DA', 2, 'M178 96h18M172 106h22M184 116h12', " stroke-linecap='round' opacity='.7'"),
        'chain' => $room('#4B3A33', '#1D1614')
            . $r('#3B2C27', 0, 0, 480, 20) . $l('#2A1F1B', 6, 'M0 20H480') . $l('#5D493F', 2, 'M40 26V126M120 26V126M360 26V126M440 26V126')
            . $many(0, 1, 1, fn ($k) => $many(22, 84, 18, fn ($y) => "<rect x='" . (150 + $k * 168 - ($y % 36 === 22 ? 6 : 3)) . "' y='{$y}' width='" . ($y % 36 === 22 ? 12 : 6) . "' height='22' rx='" . ($y % 36 === 22 ? 6 : 3) . "' fill='none' stroke='#17110F' stroke-width='4.5'/>"))
            . $p('#E46A2A', 'M388 126V84q0-20 22-20t22 20v42z') . $p('#FFC85A', 'M397 126V96q0-14 13-14t13 14v30z') . $p('#E46A2A', 'M388 126H432L462 150H330z', " opacity='.35'")
            . $p('#17110F', 'M40 104h50q16 0 18-10h6v10q-8 12-28 12v4h12v6H52v-6h10v-4q-18 0-22-12z')
            . "<g fill='none' stroke='#17110F' stroke-width='6'><rect x='170' y='38' width='34' height='20' rx='10'/><rect x='276' y='38' width='34' height='20' rx='10'/><rect x='150' y='41' width='28' height='14' rx='7' stroke='#2B211D'/><rect x='302' y='41' width='28' height='14' rx='7' stroke='#2B211D'/></g>" . $l('#8C7A70', 4.5, 'M196 48H284')
            . gym_body([240, 58], [240, 68], [240, 92], [[218, 66, 216, 50], [262, 66, 264, 50]], [[229, 106, 222, 125], [251, 106, 258, 125]])
            . $l('#E9A15A', 2, 'M236 53q4-4 9 0', " opacity='.7'"),
        'ormolu' => $room('#4A2C1D', '#5C3A20')
            . $r('#3A2115', 0, 84, 480, 42) . $l('#6B4326', 1.5, 'M0 84H480' . $many(8, 470, 58, fn ($x) => "M{$x} 92h42v26h-42z"))
            . $r('#141B2E', 150, 12, 180, 72) . $p('#26324F', 'M150 84V60h16V44h20v14h14V36h12V26h10v10h10v26h20V46h22v16h14V38h18v18h24v28z') . "<g fill='#F2CF6B'><path d='M172 50h3v4h-3zM179 58h3v4h-3zM214 42h3v4h-3zM222 52h3v4h-3zM258 52h3v4h-3zM266 60h3v4h-3zM290 46h3v4h-3zM298 58h3v4h-3zM316 62h3v4h-3z'/></g><circle cx='306' cy='26' r='7' fill='#EFE6CB'/>"
            . $l('#D9A93A', 4, 'M150 12H330V84H150z') . $l('#D9A93A', 2.5, 'M210 12V84M270 12V84')
            . $p('#8A2B2E', 'M134 6h24q4 44-14 90h-14zM322 6h24l4 90h-14q-18-46-14-90z') . $p('#E3B53A', 'M128 4h224v6H128z')
            . $p('#6E4526', 'M88 0h26v126H88zM366 0h26v126h-26z') . $p('#E3B53A', 'M84 0h34v7H84zM362 0h34v7h-34zM84 119h34v7H84zM362 119h34v7h-34z')
            . $r('#E3B53A', 26, 24, 38, 50) . $r('#241812', 30, 28, 30, 42) . "<circle cx='45' cy='42' r='7' fill='#C9A98A'/><path d='M33 70q0-18 12-18t12 18z' fill='#7A2F2A'/>"
            . $l('#1C110B', 4, 'M412 92H470M412 108H470M418 86V126M464 86V126') . $many(422, 458, 18, fn ($x) => "<g fill='#D9A93A'><circle cx='{$x}' cy='87' r='5'/><circle cx='{$x}' cy='103' r='5'/></g>")
            . $p('#8A2B2E', 'M150 126H330L366 146H114z') . $l('#E3B53A', 1.5, 'M156 129H324L350 143H130z')
            . $l('#E9D29A', 3.5, 'M204 82H232M248 82H276') . $l('#E9D29A', 3, 'M208 82V128M272 82V128')
            . gym_body([240, 42], [240, 52], [240, 76], [[223, 64, 219, 80], [257, 64, 261, 80]], [[254, 90, 274, 94], [250, 96, 268, 102]], '#0C0B0E'),
        'press' => $room('#39434A', '#1A1F23')
            . $l('#2D363C', 2, 'M0 40H480M0 84H480M70 0V126M410 0V126') . $r('#20272C', 158, 0, 22, 126) . $r('#20272C', 300, 0, 22, 126) . $r('#C79A2E', 158, 100, 22, 26) . $r('#C79A2E', 300, 100, 22, 26)
            . $p('#1A1F23', 'M158 104l22 12v8l-22-12zM300 104l22 12v8l-22-12z') . $r('#8FA0A9', 222, 0, 36, 20) . $r('#B9C7CE', 228, 0, 8, 20)
            . $p('#20272C', 'M172 18h136v22h-10v7H182v-7h-10z') . $l('#8C2F22', 3, 'M184 26h112') . "<circle cx='356' cy='46' r='15' fill='#E9E1CD'/><path d='M356 46l9-8' stroke='#8C2F22' stroke-width='2.5'/><path d='M346 54a13 13 0 1120 0' fill='none' stroke='#20272C' stroke-width='2'/>"
            . $l('#20272C', 3, 'M341 46H322') . gym_body([240, 62], [240, 70], [240, 94], [[219, 66, 217, 50], [261, 66, 263, 50]], [[222, 104, 224, 125], [258, 104, 256, 125]])
            . $l('#E3B53A', 2.5, 'M196 56l-7 5M284 56l7 5M204 60l-4 7M276 60l4 7', " stroke-linecap='round'") . $p('#59666E', 'M46 126q0-34 40-34h22q18 0 18 34z') . $p('#39434A', 'M60 112q2-14 26-14h18q8 0 9 14z')
            . $p('#59666E', 'M392 126q0-26 30-26h20q14 0 14 26z'),
        'roof' => $r('#2B2C4A', 0, 0, 480, 150) . "<circle cx='196' cy='42' r='24' fill='#F1E7CC'/><circle cx='188' cy='36' r='4' fill='#DDD0AE'/><circle cx='203' cy='49' r='6' fill='#DDD0AE'/>"
            . $p('#F1E7CC', 'M40 24h2v2h-2zM96 50h2v2h-2zM290 18h2v2h-2zM352 40h2v2h-2zM440 22h2v2h-2zM136 14h2v2h-2zM410 58h2v2h-2z')
            . $p('#3B3C60', 'M0 150V84h34V70h26v18h40V62l18-12 18 12v32h44v14h66V78h40v12h30V58h26v32h38V74h30v14h70v62z')
            . $p('#15151F', 'M0 150V104h26V88h16v16H206V112h-6V150zM282 150V114h-6v-8h70V76h60v30h74v44z') . $l('#4B4C74', 2, 'M0 104H26M42 104H206M276 106h70M406 106h74')
            . $p('#F2CF6B', 'M60 118h10v12H60zM84 118h10v12H84zM310 122h10v12h-10zM420 118h10v12h-10zM444 118h10v12h-10z') . $p('#15151F', 'M352 76l2-20h42l2 20zM350 56l25-16 25 16z') . $l('#15151F', 3, 'M100 104V66M160 104V70')
            . $l('#8486B0', 1.5, 'M100 68Q130 76 160 72') . $p('#C9BFA6', 'M108 71l12 2v16l-12-2zM136 74l16-1v14l-16 1z')
            . gym_body([252, 52], [245, 60], [232, 76], [[258, 70, 270, 62], [232, 64, 222, 74]], [[250, 82, 268, 88], [216, 84, 200, 80]], '#09090E')
            . $l('#F1E7CC', 2, 'M186 78q-12 6-16 18M196 90q-8 4-10 12', " stroke-linecap='round' opacity='.45'"),
        'blind' => $room('#7A4A30', '#2A1C15')
            . $l('#5F3722', 1.6, $many(12, 120, 12, fn ($y) => "M0 {$y}H480") . $many(0, 9, 1, fn ($i) => $many(12 + $i % 2 * 12, 470, 24, fn ($x) => "M{$x} " . ($i * 12) . 'v12')))
            . $p('#94603F', 'M48 24h24v12H48zM336 60h24v12h-24zM156 84h24v12h-24zM408 12h24v12h-24zM96 96h24v12H96z') . $p('#3A2216', 'M0 0H480V7H0z')
            . $l('#EADCC0', 2.5, 'M384 40v20M391 40v20M398 40v20M405 40v20M380 57l30-14M384 68v20M391 68v20M398 68v20M405 68v20M380 85l30-14M384 96v14M391 96v14', " stroke-linecap='round'")
            . $p('#4F2E1D', 'M214 126q-6-50 6-68 0-26 20-26t20 26q14 18 6 68z') . $p('#E9C56A', 'M480 0v126H330L452 0z', " opacity='.12'")
            . gym_body([240, 48], [240, 58], [240, 84], [[222, 70, 232, 60], [258, 70, 248, 60]], [[229, 102, 226, 125], [251, 102, 254, 125]])
            . "<circle cx='182' cy='66' r='13' fill='#C08A4A'/><path d='M171 60q11 6 22 0M171 72q11-6 22 0M182 53v26' fill='none' stroke='#6B4520' stroke-width='1.6'/>" . $l('#EADCC0', 2, 'M160 60h-22M162 68h-32M160 76h-20', " stroke-linecap='round' opacity='.6'")
            . $p('#3A2216', 'M20 126q-2-14 14-16h20q16 2 14 16z') . "<circle cx='92' cy='118' r='8' fill='#9A6A38'/>",
        default => '',
    };
}

/** Every room, once, out of sight. */
function gym_scenes(): string
{
    $out = "<svg class='rooms' width='0' height='0' aria-hidden='true' focusable='false'><defs>";
    foreach (array_keys(MCC_GYMS) as $gym) {
        $out .= "<symbol id='room-{$gym}' viewBox='0 0 480 150' preserveAspectRatio='xMidYMid slice'>" . gym_room($gym) . '</symbol>';
    }
    return $out . '</defs></svg>';
}

/** One of them, where it is wanted. It fills whatever it is put in. */
function gym_scene(string $gym): string
{
    return "<svg class='room' aria-hidden='true' focusable='false'><use href='#room-{$gym}' width='100%' height='100%'/></svg>";
}
