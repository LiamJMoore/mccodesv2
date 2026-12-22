<?php
declare(strict_types=1);

/**
 * The drawings on the heist page: a cutaway of each place, drawn here as flat shapes. Loaded only by heist_plan().
 *
 * Each has 'back' (behind the rooms), 'rooms' (one shape and its contents for each phase, in order; the page lights
 * the one the crew is in), 'front', and 'stops' (where the crew stands for each phase; the route joins them up).
 * Colours come from classes in css/page/heist.css: w wall, d dark, m mid, l light, g gold, ln a line, lg a gold line.
 */
$box = fn (int|float $x, int|float $y, int|float $w, int|float $h, string $c): string => "<rect x='{$x}' y='{$y}' width='{$w}' height='{$h}' class='{$c}'/>";
$line = fn (string $d, string $c = 'ln'): string => "<path d='{$d}' class='{$c}'/>";
$dot = fn (int|float $x, int|float $y, int|float $r, string $c): string => "<circle cx='{$x}' cy='{$y}' r='{$r}' class='{$c}'/>";
$safe = fn (int $x, int $y, int $s): string => $box($x, $y, $s, $s, 'l') . $box($x + 5, $y + 5, $s - 10, $s - 10, 'm') . $dot($x + $s / 2, $y + $s / 2, $s / 5, 'lg') . $line('M' . ($x + $s / 2) . ' ' . ($y + $s / 2 - $s / 5) . 'v' . ($s / 2.5) . 'M' . ($x + $s / 2 - $s / 5) . ' ' . ($y + $s / 2) . 'h' . ($s / 2.5), 'lg');
$car = fn (int $x, int $y): string => "<path d='M{$x} {$y}v-22h22l14-18h34v40z' class='l'/>" . "<path d='M" . ($x + 27) . ' ' . ($y - 22) . "l10-13h12v13z' class='d'/>" . $dot($x + 17, $y, 9, 'tyre') . $dot($x + 54, $y, 9, 'tyre') . $box($x - 3, $y - 18, 5, 6, 'g');
$rep = function (int $n, callable $draw): string {
    $out = '';
    for ($i = 0; $i < $n; $i++) {
        $out .= $draw($i);
    }
    return $out;
};
$street = $box(0, 262, 640, 38, 'd') . $line('M0 262H640');

return [
    'pawn' => [
        'back' => $street . $box(0, 60, 118, 202, 'm') . $rep(3, fn ($i) => $box(18 + $i * 32, 84, 18, 26, 'd') . $box(18 + $i * 32, 132, 18, 26, $i === 1 ? 'g' : 'd')) . $box(196, 76, 384, 186, 'w') . $box(196, 66, 384, 10, 'l') . $rep(5, fn ($i) => $box(222 + $i * 72, 88, 34, 30, 'd')) . $line('M250 66V40h26v26'),
        'rooms' => [
            $box(204, 134, 92, 128, 'room') . $box(204, 176, 10, 86, 'g') . $box(236, 214, 36, 48, 'l') . $box(236, 204, 30, 10, 'm') . $line('M250 134v22') . $dot(250, 160, 5, 'g'),
            $box(302, 134, 116, 128, 'room') . $safe(352, 200, 58) . $box(312, 226, 30, 6, 'l') . $line('M316 232v30M338 232v30') . $line('M360 134v18'),
            $box(120, 190, 74, 72, 'room') . $car(110, 256),
        ],
        'front' => $box(424, 134, 148, 128, 'm') . $box(436, 170, 124, 52, 'd') . $rep(6, fn ($i) => $dot(448 + $i * 20, 212, 4, 'g')) . $line('M436 222H560') . $line('M596 96h-16M596 96v14') . $dot(588, 118, 6, 'g') . $dot(604, 118, 6, 'g') . $dot(596, 130, 6, 'g'),
        'stops' => [[232, 196], [330, 180], [152, 214]],
    ],
    'pier' => [
        'back' => $box(0, 216, 640, 84, 'water') . $line('M20 244h60M120 262h80M260 280h70M420 288h90M30 284h40') . $line('M470 216V44M470 60H300M470 44l70 172M330 60v34M470 44L320 60') . $box(320, 94, 20, 14, 'g') . "<path d='M20 150H420L396 250H60z' class='w'/>" . $box(60, 96, 74, 54, 'm') . $box(76, 60, 24, 36, 'l') . $box(76, 66, 24, 8, 'g') . $rep(3, fn ($i) => $box(70 + $i * 20, 108, 12, 12, 'd')),
        'rooms' => [
            $line('M404 152L500 212', 'wide') . $line('M404 140l96 60') . $rep(5, fn ($i) => $line('M' . (412 + $i * 18) . ' ' . (145 + $i * 11.3) . 'v12')) . $box(356, 126, 48, 26, 'room'),
            "<path d='M150 162H392L376 240H164z' class='room'/>" . $box(176, 200, 40, 34, 'l') . $box(220, 200, 40, 34, 'm') . $box(198, 168, 40, 32, 'm') . $box(276, 186, 56, 48, 'g') . $line('M276 186l56 48M332 186l-56 48', 'dk') . $box(338, 206, 28, 28, 'l'),
            $box(500, 170, 140, 46, 'room') . $car(556, 208),
        ],
        'front' => $box(486, 212, 154, 16, 'l') . $rep(3, fn ($i) => $box(500 + $i * 50, 228, 12, 72, 'm')) . $line('M600 170v-70h-16') . $dot(584, 104, 5, 'g'),
        'stops' => [[452, 152], [262, 176], [528, 194]],
    ],
    'mail' => [
        'back' => $line('M0 120L90 66l80 40 110-62 130 70 90-44 140 66') . $box(0, 236, 640, 64, 'd') . $line('M0 236H640', 'wide') . $rep(21, fn ($i) => $box(6 + $i * 31, 240, 16, 7, 'm')) . $dot(566, 52, 20, 'l') . $dot(575, 46, 18, 'sky'),
        'rooms' => [
            $box(24, 82, 56, 154, 'room') . $box(48, 100, 6, 136, 'l') . $box(36, 92, 30, 46, 'm') . $dot(51, 105, 7, 'g') . $dot(51, 125, 7, 'dk2') . $line('M42 236l9-16 9 16'),
            $box(250, 140, 56, 82, 'room') . $line('M250 208h56', 'wide') . $box(270, 200, 16, 16, 'g') . $line('M256 150v40M300 150v40'),
            $box(306, 118, 210, 104, 'room') . $box(300, 108, 222, 10, 'l') . $safe(452, 162, 50) . $rep(4, fn ($i) => "<path d='M" . (326 + $i * 28) . " 212q-4-24 10-34q14 10 10 34z' class='" . ($i === 3 ? 'm' : 'l') . "'/>") . $line('M320 140h110M320 150h110'),
            $box(550, 140, 90, 96, 'room') . $line('M550 232q50-60 90-60M550 190h90M564 190v46M592 190v46M620 190v46') . $car(560, 184),
        ],
        'front' => $box(104, 118, 146, 104, 'w') . $box(98, 108, 158, 10, 'l') . $rep(3, fn ($i) => $box(120 + $i * 42, 138, 28, 30, $i === 0 ? 'g' : 'd')) . $rep(3, fn ($i) => $dot(130 + $i * 46, 228, 11, 'tyre')) . $rep(4, fn ($i) => $dot(336 + $i * 48, 228, 11, 'tyre')),
        'stops' => [[52, 176], [278, 166], [398, 166], [606, 214]],
    ],
    'orph' => [
        'back' => $street . $box(80, 70, 440, 192, 'w') . "<path d='M66 70L300 18L534 70z' class='m'/>" . $dot(300, 50, 9, 'g'),
        'rooms' => [
            $box(92, 84, 116, 96, 'room') . $rep(2, fn ($i) => $box(100, 104 + $i * 38, 44, 6, 'l') . $line('M104 ' . (110 + $i * 38) . 'v16h36v-16') . "<path d='M100 " . (90 + $i * 38) . "h8v14h-8z' class='g'/>") . $rep(4, fn ($i) => $box(154 + $i * 13, 160, 8, 20, 'm')),
            $box(92, 188, 218, 74, 'room') . $rep(3, fn ($i) => "<ellipse cx='" . (130 + $i * 58) . "' cy='234' rx='22' ry='8' class='felt'/>" . $line('M' . (130 + $i * 58) . ' 242v20') . $dot(124 + $i * 58, 232, 2.5, 'g')) . $line('M130 188v14M188 188v14M246 188v14'),
            $box(318, 188, 130, 74, 'room') . $safe(390, 206, 50) . $box(328, 238, 48, 6, 'l') . $box(332, 228, 12, 10, 'g') . $box(348, 232, 12, 6, 'g') . $line('M334 244v18M370 244v18'),
            $box(456, 188, 184, 74, 'room') . $box(456, 200, 8, 62, 'g') . $car(536, 256),
        ],
        'front' => $box(216, 84, 292, 96, 'd') . "<path d='M216 84h40q0 60-40 88zM508 84h-40q0 60 40 88z' class='red'/>" . $box(256, 160, 212, 20, 'l') . "<path d='M362 84l-46 76h92z' class='beam'/>" . $dot(362, 134, 6, 'm') . $box(357, 141, 10, 19, 'm'),
        'stops' => [[178, 128], [218, 212], [342, 212], [498, 224]],
    ],
    'gem' => [
        'back' => $street . $box(20, 96, 130, 166, 'm') . $rep(12, fn ($i) => $box(34 + ($i % 4) * 28, 130 + intdiv($i, 4) * 40, 14, 20, $i === 6 ? 'g' : 'd')) . $box(300, 24, 250, 238, 'w') . $line('M424 24V4'),
        'rooms' => [
            $box(20, 56, 280, 40, 'room') . $line('M112 60L300 44', 'lg') . $line('M112 96V56') . $dot(206, 58, 5, 'g') . $line('M206 52v-2'),
            $box(308, 34, 234, 56, 'room') . $rep(6, fn ($i) => $box(318 + $i * 38, 42, 28, 40, 'glass')) . $dot(486, 60, 6, 'l') . $box(480, 67, 12, 23, 'l'),
            $box(308, 98, 164, 70, 'room') . $rep(3, fn ($i) => $box(322 + $i * 50, 140, 32, 28, 'l') . $box(324 + $i * 50, 118, 28, 22, 'glass') . "<path d='M" . (330 + $i * 50) . " 128l4-5h8l4 5-8 9z' class='" . ($i === 1 ? 'g' : 'l') . "'/>"),
            $box(480, 98, 62, 164, 'room') . $rep(4, fn ($i) => $line('M486 ' . (134 + $i * 32) . 'l24-14h26')) . $box(484, 232, 22, 30, 'g'),
        ],
        'front' => $box(308, 176, 164, 78, 'm') . $rep(8, fn ($i) => $box(320 + ($i % 4) * 38, 186 + intdiv($i, 4) * 34, 24, 20, 'd')) . $car(566, 256),
        'stops' => [[150, 74], [410, 62], [444, 112], [524, 176]],
    ],
    'bank' => [
        'back' => $box(0, 132, 640, 168, 'earth') . $line('M0 132H440') . $box(440, 132, 200, 60, 'water') . $line('M460 148h50M540 160h70M480 176h40') . "<path d='M196 60L300 22L404 60z' class='l'/>" . $box(204, 60, 192, 72, 'w') . $rep(5, fn ($i) => $box(214 + $i * 38, 66, 16, 66, 'l')) . $box(196, 124, 208, 8, 'm') . $line('M60 132V70h22') . $dot(82, 74, 5, 'g'),
        'rooms' => [
            $box(20, 200, 176, 56, 'room') . $line('M20 244q14-8 28 0t28 0 28 0 28 0 28 0 36 0') . $rep(4, fn ($i) => $line('M' . (44 + $i * 42) . ' 200v56', 'dk')) . $line('M52 200v-68M68 200v-68M52 148h16M52 164h16M52 180h16'),
            $box(204, 144, 130, 56, 'room') . $rep(3, fn ($i) => $box(216 + $i * 26, 152, 20, 15, 'glass')) . $box(214, 178, 72, 6, 'l') . $line('M220 184v16M280 184v16') . $dot(312, 168, 6, 'l') . $box(305, 175, 14, 25, 'l'),
            $box(204, 208, 266, 78, 'room') . $safe(212, 218, 60) . $rep(5, fn ($i) => $box(318 + $i * 28, 266, 24, 12, 'g') . ($i < 4 ? $box(332 + $i * 28, 252, 24, 12, 'g') : '')),
            $box(478, 100, 162, 186, 'room') . $box(478, 132, 162, 60, 'water') . $line('M490 192v94M506 192v94M490 210h16M490 230h16M490 250h16M490 270h16') . "<path d='M520 128h88l16-14h-30l-10-12h-20v12h-50z' class='l'/>" . $box(596, 118, 6, 5, 'g') . $line('M500 142h60M580 150h44'),
        ],
        'front' => $line('M470 262h8', 'wide'),
        'stops' => [[112, 222], [262, 170], [296, 244], [552, 176]],
    ],
];
