<?php
declare(strict_types=1);

/**
 * LMCodes: the note of a bank that never was, and the press that makes more of them. Drawn in code, 600 by 260.
 *
 * The note shows a Founder nobody founded anything with, a bridge that is in no city, and a promise that promises nothing.
 * Each thing in FUNNY_TELLS is drawn one way on a good note and another way when its name is in $wrong. What is wrong is
 * decided by funny_wrong() from the note's number; a player has to see it, by comparing, and that is the whole of the game.
 */

/** Where each thing is on the note, as [left, top, width, height] of 600 by 260: the rings, and the places that can be pressed. */
const FUNNY_ZONES = ['founder' => [84, 120, 72, 30], 'buttons' => [92, 172, 56, 36], 'bird' => [22, 14, 54, 40], 'number' => [452, 12, 130, 30], 'moon' => [398, 44, 42, 40], 'bridge' => [222, 122, 232, 54], 'lamps' => [222, 84, 170, 40], 'boat' => [310, 172, 60, 36],
    'clock' => [500, 56, 74, 74], 'motto' => [206, 218, 262, 26], 'seal' => [502, 142, 70, 64], 'sign' => [478, 208, 104, 34]];

/** A fine line that goes in and out, as on anything that wants to look official. */
function funny_wave(float $y, float $h, float $turns, float $shift, int $from = 12, int $to = 588): string
{
    $d = '';
    for ($x = $from; $x <= $to; $x += 6) {
        $d .= ($d === '' ? 'M' : 'L') . $x . ' ' . round($y + $h * sin(($x / 600) * $turns * M_PI + $shift), 1);
    }
    return $d;
}

/** The note itself. $wrong is a list of FUNNY_TELLS keys. $say is what it is, for somebody who cannot see it. */
function funny_note(array $wrong = [], int $seed = 7, string $say = 'A banknote', string $class = ''): string
{
    $w = array_flip($wrong);
    $is = fn (string $k): bool => isset($w[$k]);
    $dice = souls_dice("no|{$seed}");
    $no = sprintf('%d%d%d %03d', $dice(1, 9), $dice(0, 9), $dice(0, 9), $dice(100, 999));
    $other = $no;
    if ($is('number')) {                                                       // one figure of six, and never the first
        $at = [1, 2, 4, 5, 6][$dice(0, 4)];
        $other[$at] = (string)(((int)$no[$at] + $dice(2, 7)) % 10);
    }
    $ink = '#3A2440';
    $soft = '#8C6A88';
    $gold = '#A8702A';
    $o = "<rect width='600' height='260' rx='5' fill='#EADFC4'/><rect x='6' y='6' width='588' height='248' rx='3' fill='#F0E6CE' stroke='{$ink}' stroke-width='2'/>";
    $lines = '';
    for ($i = 0; $i < 9; $i++) {
        $lines .= funny_wave(130, 92, 6, $i * 0.35) . funny_wave(130, 92, 6, -$i * 0.35);
    }
    $o .= "<path d='{$lines}' fill='none' stroke='#D9B98C' stroke-width='.7' opacity='.75'/>";
    $o .= "<rect x='12' y='12' width='576' height='236' fill='none' stroke='{$soft}' stroke-width='1' stroke-dasharray='5 3'/>";
    // the name of the bank, and what it says it will do
    $type = "font-family='Big Shoulders,Arial Narrow,Impact,sans-serif' font-weight='900'";
    $o .= "<text x='336' y='45' text-anchor='middle' {$type} font-size='25' fill='{$ink}' textLength='226' lengthAdjust='spacingAndGlyphs'>THE BANK OF THE RIVER</text>"
        . "<text x='300' y='65' text-anchor='middle' font-family='Georgia,serif' font-style='italic' font-size='11.500' fill='{$ink}'>will give the bearer something or other</text>";
    // the Founder, in his oval
    $o .= "<ellipse cx='120' cy='132' rx='84' ry='98' fill='#E2CFA8' stroke='{$ink}' stroke-width='2.500'/><ellipse cx='120' cy='132' rx='77' ry='91' fill='none' stroke='{$gold}' stroke-width='1.200' stroke-dasharray='2 3'/>";
    $h = '';
    for ($y = 50; $y < 214; $y += 5) {
        $r = 76 * sqrt(max(0, 1 - (($y - 132) / 90) ** 2));
        $h .= 'M' . round(120 - $r, 1) . " {$y}H" . round(120 + $r, 1);
    }
    $o .= "<path d='{$h}' stroke='{$soft}' stroke-width='.8' opacity='.45'/>";
    $o .= "<path d='M50 188q18-22 48-26h44q32 4 48 26-28 40-70 41-44-1-70-41z' fill='{$ink}'/><path d='M100 160l20 26 20-26-6-12h-28z' fill='#F4ECD8'/><path d='M114 166l6 5 6-5 3 8-9 12-9-12z' fill='{$gold}'/>";
    $o .= "<path d='M92 98q0-34 28-34t28 34q2 30-8 46-10 14-20 14t-20-14q-10-16-8-46z' fill='#E9C9A2' stroke='{$ink}' stroke-width='1.800'/><path d='M120 66q28-2 28 32 1 28-7 44-9 14-21 15 14-20 12-44-1-22-12-47z' fill='#C79A72' opacity='.6'/>";
    $o .= "<path d='M84 84q4-40 36-40 34 0 37 42l-9 2q-2-20-14-22-26-3-40 20z' fill='{$ink}'/><path d='M100 98q7-5 14 0M127 98q7-5 14 0' stroke='{$ink}' stroke-width='3' fill='none' stroke-linecap='round'/><circle cx='108' cy='106' r='2.600' fill='{$ink}'/><circle cx='133' cy='106' r='2.600' fill='{$ink}'/><path d='M121 104l4 17-7 2' stroke='{$ink}' stroke-width='1.800' fill='none'/>";
    $o .= $is('founder') ? "<path d='M121 128q-10-4-18 2-8 5-13 14 14-3 20-5 7-2 11-6 4 4 11 6 6 2 20 5-5-9-13-14-8-6-18-2z' fill='{$ink}'/>" : "<path d='M121 128q-10-3-17 3-9 6-15-5 1 17 16 16 10-1 16-8 6 7 16 8 15 1 16-16-6 11-15 5-7-6-17-3z' fill='{$ink}'/>";
    $o .= "<path d='M112 147q9 4 17 0' stroke='{$ink}' stroke-width='1.800' fill='none' stroke-linecap='round'/>";
    foreach ($is('buttons') ? [182, 199] : [180, 191, 202] as $y) {
        $o .= "<circle cx='120' cy='{$y}' r='3.400' fill='#F0D9A0'/>";
    }
    // the bird in the corner
    $bird = "<path d='M0 12q8-12 20-8 5-7 12-3l6 3-7 3q0 11-12 13l-3 7h-3l1-7q-9 0-14-8z' fill='{$ink}'/><circle cx='29' cy='4' r='1.500' fill='#F0E6CE'/>";
    $o .= $is('bird') ? "<g transform='translate(70 24) scale(-1.050 1.050)'>{$bird}</g>" : "<g transform='translate(28 24) scale(1.050)'>{$bird}</g>";
    // the river, the bridge, its lamps, the boat, the moon
    $o .= "<path d='M222 176q20-6 38 0t38 0 38 0 38 0 38 0 42 0M228 188q20-5 36 0t36 0M392 190q18-5 32 0t30 0M236 200q18-4 32 0t34 0M384 203q18-4 32 0t36 0' stroke='{$soft}' stroke-width='2' fill='none'/>";
    $arches = $is('bridge') ? 3 : 4;
    $span = 216 / $arches;
    $d = 'M226 128h224v44H226z';
    for ($i = 0; $i < $arches; $i++) {
        $x = 230 + $i * $span;
        $d .= 'M' . round($x + 4, 1) . ' 172v-10q0-24 ' . round($span / 2 - 4, 1) . '-24t' . round($span / 2 - 4, 1) . ' 24v10z';
    }
    $o .= "<path d='{$d}' fill='{$ink}' fill-rule='evenodd'/><path d='M218 122h240v6H218z' fill='{$gold}'/>";
    foreach ($is('lamps') ? [264, 350] : [246, 306, 366] as $x) {
        $o .= "<path d='M{$x} 122v-22' stroke='{$ink}' stroke-width='3'/><circle cx='{$x}' cy='95' r='6' fill='{$gold}' stroke='{$ink}' stroke-width='1.500'/>";
    }
    $o .= "<path d='M318 196h44l-7 9h-30z' fill='{$ink}'/>" . ($is('boat') ? "<path d='M340 196v-20' stroke='{$ink}' stroke-width='2.500'/><path d='M331 190l18-4' stroke='{$ink}' stroke-width='2'/>" : "<path d='M340 196v-20' stroke='{$ink}' stroke-width='2.500'/><path d='M343 176l14 17h-14z' fill='{$gold}' stroke='{$ink}' stroke-width='1'/>");
    $o .= "<path d='M419 49a15 15 0 1 0 0 30 18 18 0 0 1 0-30z' fill='{$ink}'" . ($is('moon') ? " transform='rotate(180 415 64)'" : '') . '/>';
    // the clock
    $o .= "<circle cx='537' cy='93' r='32' fill='#F4ECD8' stroke='{$ink}' stroke-width='3'/>";
    for ($i = 0; $i < 12; $i++) {
        $a = $i * M_PI / 6;
        $r = $i % 3 === 0 ? 22 : 25;
        $o .= "<path d='M" . round(537 + $r * sin($a), 1) . ' ' . round(93 - $r * cos($a), 1) . 'L' . round(537 + 28 * sin($a), 1) . ' ' . round(93 - 28 * cos($a), 1) . "' stroke='{$ink}' stroke-width='2'/>";
    }
    [$hour, $minute] = $is('clock') ? [2, 50] : [10, 10];
    foreach ([[($hour % 12 + $minute / 60) / 6 * M_PI, 14, 4], [$minute / 30 * M_PI, 22, 2.5]] as [$a, $r, $k]) {
        $o .= "<path d='M537 93L" . round(537 + $r * sin($a), 1) . ' ' . round(93 - $r * cos($a), 1) . "' stroke='{$ink}' stroke-width='{$k}' stroke-linecap='round'/>";
    }
    // the seal
    $points = $is('seal') ? 5 : 6;
    $d = '';
    for ($i = 0; $i < $points * 2; $i++) {
        $a = $i * M_PI / $points;
        $r = $i % 2 === 0 ? 20 : 9.5;
        $d .= ($i === 0 ? 'M' : 'L') . round(537 + $r * sin($a), 1) . ' ' . round(174 - $r * cos($a), 1);
    }
    $o .= "<circle cx='537' cy='174' r='29' fill='{$gold}'/><circle cx='537' cy='174' r='25' fill='none' stroke='#F0E6CE' stroke-width='1.500' stroke-dasharray='3 2'/><path d='{$d}z' fill='#F0E6CE'/>";
    // the numbers, the motto, the cashier
    $o .= "<text x='576' y='36' text-anchor='end' {$type} font-size='22' fill='#9C2F2A' letter-spacing='1.500'>{$other}</text><text x='26' y='242' {$type} font-size='15' fill='#9C2F2A' letter-spacing='1'>{$no}</text>";
    $o .= "<path d='M206 220h262l-8 11 8 11H206l8-11z' fill='{$ink}'/><text x='337' y='236.500' text-anchor='middle' {$type} font-size='15' fill='#F0E6CE' letter-spacing='1.200'>" . ($is('motto') ? 'WORTH IT IF THEY THINK SO' : 'WORTH IT IF YOU THINK SO') . '</text>';
    $o .= "<path d='M484 226q8-16 12-4t9-3 8 2 8-6 5 9 12-8 8 5 14-7' stroke='{$ink}' stroke-width='2' fill='none' stroke-linecap='round'/><path d='M488 235h82' stroke='{$ink}' stroke-width='1.600'/>" . ($is('sign') ? '' : "<path d='M494 240h70' stroke='{$ink}' stroke-width='1.600'/>");
    return "<svg class='note " . e($class) . "' viewBox='0 0 600 260' role='img' aria-label='" . e($say) . "'>{$o}</svg>";
}

/** The cellar: the press, the lamp, sheets on a line. $run is how many are drying (0 for none), $wet whether they still are, $on whether there is a press at all. */
function funny_cellar(bool $on, int $run, bool $wet, int $paper, int $notes): string
{
    $o = "<path d='M0 0h900v340H0z' fill='#14181A'/>";
    $b = '';
    for ($y = 0; $y < 9; $y++) {
        for ($x = 0; $x < 11; $x++) {
            $b .= ($x * 7 + $y * 5) % 4 === 0 ? 'M' . ($x * 90 + ($y % 2) * 45 - 40) . ' ' . ($y * 30 + 4) . 'h82v22h-82z' : '';
        }
    }
    $o .= "<path d='{$b}' fill='#1C2326'/><path d='M0 270h900v70H0z' fill='#0C0E0F'/><path d='M330 0h160l150 272H180z' fill='#2C3426'/><path d='M400 0h20l84 272H316z' fill='#3E4630'/>";
    $o .= "<path d='M408 0h4v44h-4z' fill='#050606'/><path d='M382 64q0-20 28-20t28 20z' fill='#2F6F5A'/><circle cx='410' cy='66' r='9' fill='#FFE9AE'/>";
    $o .= "<path d='M700 30h150v64H700z' fill='#0A0C0D'/><path d='M706 36h66v52h-66zM778 36h66v52h-66z' fill='#26384A'/><path d='M720 88l8-34h8l4 34zM742 88l-2-30h9l4 30z' fill='#0A0C0D'/>";    // the street, at the height of somebody's ankles
    if ($on) {
        $o .= "<path d='M250 262h230v14H250zM262 176h22v90h-22zM446 176h22v90h-22z' fill='#28323A'/><path d='M244 150h242v30H244z' fill='#3A4852'/><path d='M244 150h242v7H244z' fill='#5C6F7B'/><path d='M282 200h166v16H282z' fill='#A8702A'/><path d='M290 194h150v6H290z' fill='#F0E6CE'/>"
            . "<path d='M352 84h26v70h-26z' fill='#4A5A65'/><path d='M356 90h18v6h-18zM356 102h18v6h-18zM356 114h18v6h-18zM356 126h18v6h-18z' fill='#2A343B'/><path d='M326 176h78v20h-78z' fill='#2A343B'/>"
            . "<g class='wheel'><circle cx='365' cy='84' r='42' fill='none' stroke='#C98F3D' stroke-width='8'/><path d='M365 42v84M323 84h84M335 54l60 60M395 54l-60 60' stroke='#C98F3D' stroke-width='5'/><circle cx='365' cy='84' r='9' fill='#E3B53A'/></g>"
            . "<path d='M486 160h46v10h-46z' fill='#3A4852'/><path d='M500 128h30v32h-30z' fill='#5A1F2E'/><path d='M496 122h38v8h-38z' fill='#7E2D40'/>";
    } else {
        $o .= "<path d='M250 268h230v8H250z' fill='#1E2629'/><path d='M262 262h22v8h-22zM446 262h22v8h-22z' fill='#28323A'/><path d='M356 236h26l4 34h-34z' fill='#28323A'/><path d='M352 230h34v8h-34z' fill='#3A4852'/>";
    }
    // the line, and what is on it: a sheet for every four
    $o .= "<path d='M520 108q180 34 372 0' stroke='#6B6250' stroke-width='2.500' fill='none'/>";
    for ($i = 0, $n = min(9, (int)ceil($run / 4)); $i < $n; $i++) {
        $x = 548 + $i * 36;
        $y = 114 + 16 * sin(($x - 520) / 372 * M_PI);
        $o .= "<g class='sheet" . ($wet ? ' wet' : '') . "'><path d='M{$x} " . round($y) . "h28v60h-28z' fill='" . ($wet ? '#B9A9A0' : '#F0E6CE') . "'/><path d='M" . ($x + 4) . ' ' . round($y + 8) . 'h20v11h-20zM' . ($x + 4) . ' ' . round($y + 25) . 'h20v11h-20zM' . ($x + 4) . ' ' . round($y + 42) . "h20v11h-20z' fill='#8C6A88'/><path d='M" . ($x + 12) . ' ' . round($y - 5) . "h4v11h-4z' fill='#C98F3D'/></g>";
    }
    // paper on the shelf, notes in the tin
    $o .= "<path d='M40 190h150v8H40zM52 198h8v72h-8zM170 198h8v72h-8z' fill='#4A3524'/>";
    for ($i = 0, $n = min(9, (int)ceil($paper / 8)); $i < $n; $i++) {
        $o .= "<path d='M" . (56 + $i % 2 * 3) . ' ' . (184 - $i * 7) . "h70v6H" . (56 + $i % 2 * 3) . "z' fill='" . ($i % 2 ? '#E5DAC0' : '#F0E6CE') . "'/>";
    }
    $o .= "<path d='M600 226h110v44H600z' fill='#7A2F2A'/><path d='M594 216h122v14H594z' fill='#9C4038'/>" . ($notes > 0 ? "<path d='M610 216l6-16h84l6 16z' fill='#EADFC4'/><path d='M622 206h70v4h-70z' fill='#8C6A88'/>" : '') . "<path d='M640 240h30v14h-30z' fill='#EADFC4'/>";
    return "<svg class='cellar' viewBox='0 0 900 340' aria-hidden='true' preserveAspectRatio='xMidYMax slice'>{$o}</svg>";
}

/** A counter, seen from the door: small, flat, and different for each. */
function funny_counter(string $place): string
{
    $c = ['grocer' => ['#20301F', "<path d='M0 0h120v44H0z' fill='#2F4A2C'/><path d='M8 8h12v18H8zM24 12h12v14H24zM40 6h12v20H40zM58 12h16v14H58zM80 8h12v18H80zM98 10h14v16H98z' fill='#C9A24B'/><path d='M8 14h12v6H8zM40 12h12v6H40zM80 14h12v6H80z' fill='#A3322B'/><path d='M0 26h120v4H0z' fill='#16210F'/>"],
        'stall' => ['#2A1D16', "<path d='M0 4h120l-6 22H6z' fill='#A3322B'/><path d='M20 4h16l-4 22H18zM54 4h14v22H54zM86 4h16l2 22H90z' fill='#EADFC4'/><path d='M14 26h4v34h-4zM102 26h4v34h-4z' fill='#6B4A30'/><path d='M34 34v14q0 6-8 6M56 34v14q0 6-8 6M80 34v14q0 6-8 6' stroke='#C9A24B' stroke-width='6' fill='none'/>"],
        'cage' => ['#2B1016', "<path d='M10 6h100v54H10z' fill='#6E1F2A'/><path d='M16 12h88v48H16z' fill='#1A0A0D'/><path d='M24 12v48M36 12v48M48 12v48M60 12v48M72 12v48M84 12v48M96 12v48' stroke='#D9A93A' stroke-width='2.500'/><path d='M40 46h40v14H40z' fill='#1A0A0D' stroke='#D9A93A' stroke-width='2.500'/>"],
        'docks' => ['#10212A', "<path d='M14 14h70v46H14z' fill='#5B4226'/><path d='M8 14l41-14 41 14z' fill='#3C2C16'/><path d='M26 24h34v18H26z' fill='#E9C66A'/><path d='M92 60V8h5v10h20v5H97v37z' fill='#7FA39E'/><path d='M112 23v16' stroke='#7FA39E' stroke-width='2'/>"],
        'ticket' => ['#1F1D2B', "<path d='M18 2h84v58H18z' fill='#3D3A5A'/><path d='M34 14q26-22 52 0v30H34z' fill='#E9C66A'/><path d='M46 14v30M60 6v38M74 14v30' stroke='#3D3A5A' stroke-width='3'/><path d='M28 44h64v6H28z' fill='#C9A24B'/>"],
        'folk' => ['#26221C', "<path d='M36 2h48v58H36z' fill='#7A4A2C'/><path d='M42 8h16v20H42zM62 8h16v20H62zM42 34h16v20H42zM62 34h16v20H62z' fill='#5C3620'/><circle cx='78' cy='32' r='2.500' fill='#E9C66A'/><path d='M26 60h68v4H26z' fill='#8A8478'/><path d='M92 18h16v14H92z' fill='#E9C66A'/>"]][$place];
    return "<svg class='till' viewBox='0 0 120 76' aria-hidden='true' preserveAspectRatio='xMidYMid slice'><path d='M0 0h120v76H0z' fill='{$c[0]}'/>{$c[1]}<path d='M0 60h120v16H0z' fill='#0D0D0F'/><path d='M0 58h120v5H0z' fill='#6B4A30'/></svg>";
}
