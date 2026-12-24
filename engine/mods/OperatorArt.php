<?php
declare(strict_types=1);

/**
 * LMCodes: what Margin looks like, and the pictures of its story (operator.php). All drawn here.
 *
 * It has no face. It has a steel cabinet with two round dials in it, a window of reeds and eight lamps, and people see what they see.
 * All of it is real: the left dial is how much it may do without asking, the right one how straight it is with people, the reeds are a
 * frequency meter of the old sort, where the one that is in step with the current shakes the most, and each lamp is a part of the city.
 */

/** One round dial, which is also an eye. $lid is how much of it the shutter covers (0 to 100) and $tilt how it hangs. */
function operator_dial(int $x, int $n, int $lid, int $tilt, string $id, bool $dead): string
{
    $ticks = '';
    for ($i = 0; $i <= 10; $i++) {
        $a = deg2rad(-215 + 25 * $i);
        $in = $i % 5 === 0 ? 58 : 66;
        $ticks .= sprintf('M%.1f %.1fL%.1f %.1f', $x + $in * cos($a), 150 + $in * sin($a), $x + 74 * cos($a), 150 + 74 * sin($a));
    }
    $deg = round(-125 + 2.5 * $n, 1);
    $face = $dead ? '#3A413F' : '#EFE7D2';
    $ink = $dead ? '#20262A' : '#23282A';
    return "<g><circle cx='{$x}' cy='150' r='98' fill='#1A2223'/><circle cx='{$x}' cy='150' r='92' fill='#8E7A45'/><circle cx='{$x}' cy='150' r='86' fill='{$face}'/>
        <path d='" . sprintf('M%.1f %.1fA72 72 0 0 1 %.1f %.1f', $x + 72 * cos(deg2rad(-15)), 150 + 72 * sin(deg2rad(-15)), $x + 72 * cos(deg2rad(35)), 150 + 72 * sin(deg2rad(35))) . "' fill='none' stroke='#B5483F' stroke-width='7'" . ($dead ? " opacity='.3'" : '') . "/>
        <path d='{$ticks}' stroke='{$ink}' stroke-width='3.5' fill='none'/>
        <g class='op-needle' style='--a:{$deg}deg;transform-origin:{$x}px 150px'><path d='M" . ($x - 5) . " 166L{$x} 82L" . ($x + 5) . " 166z' fill='{$ink}'/></g><circle cx='{$x}' cy='150' r='21' fill='{$ink}'/><circle cx='" . ($x + 7) . "' cy='143' r='5.5' fill='" . ($dead ? '#3A413F' : '#EFE7D2') . "'/>
        <g clip-path='url(#{$id})'><g transform='rotate({$tilt} {$x} 150)'><rect class='op-lid' x='" . ($x - 130) . "' y='" . (-136 + (int)round($lid * 1.72)) . "' width='260' height='200' fill='#46605B'/><rect class='op-lid' x='" . ($x - 130) . "' y='" . (60 + (int)round($lid * 1.72)) . "' width='260' height='5' fill='#2B3B39'/></g></g></g>";
}

/** The cabinet. $mood as operator_mood(); $cut the blocks that are dark. */
function operator_face(string $mood, float $hz, int $reach, int $candour, array $cut): string
{
    // shutter in percent, tilt of the left one (the right one is its mirror), and how the window bends: up at the ends is above nought
    [$lid, $tilt, $bend] = ['even' => [14, 0, 5], 'warm' => [20, 5, 20], 'cold' => [44, 0, 0], 'grand' => [30, -5, 12], 'strained' => [10, 13, -8], 'sorry' => [28, -15, -16], 'night' => [60, 0, 6], 'gone' => [100, 0, 0]][$mood] ?? [14, 0, 5];
    $dead = $mood === 'gone';
    if ($mood === 'strained') {
        $tilt = 13;
    }
    $reeds = '';
    for ($i = -10; $i <= 10; $i++) {
        $f = 50 + $i / 10;
        $x = 380 + $i * 17;
        $y = 309 - $bend * ($i / 10) ** 2;
        $h = $dead ? 5 : 6 + 40 * exp(-((($f - $hz) / 0.13) ** 2));
        $reeds .= sprintf("<rect%s x='%d' y='%.1f' width='9' height='%.1f' rx='2' style='--o:%.1fpx'/>", $h > 12 ? " class='op-reed'" : '', $x - 4, $y - $h, $h, $y);
    }
    $lip = fn (float $up): string => sprintf('M190 %.1fQ380 %.1f 570 %.1f', 304 - $up - $bend, 304 - $up + $bend, 304 - $up - $bend);
    $lamps = '';
    $i = 0;
    foreach (MCC_OP_BLOCKS as $k => $b) {
        $x = 135 + 70 * $i++;
        $lit = !$dead && !in_array($k, $cut, true);
        $lamps .= "<g><circle cx='{$x}' cy='372' r='17' fill='#1A2223'/><circle cx='{$x}' cy='372' r='11' fill='" . ($lit ? '#F0B64A' : '#33403F') . "'" . ($lit ? '' : " stroke='#6F7F7C' stroke-width='2'") . '/>' . ($lit ? "<circle cx='" . ($x - 4) . "' cy='368' r='3' fill='#FFF3D0'/>" : '') . '<title>' . $b[0] . ($lit ? ', on' : ', dark') . '</title></g>';
    }
    $rivets = '';
    foreach ([30, 730] as $x) {
        foreach ([36, 145, 254, 390] as $y) {
            $rivets .= "<circle cx='{$x}' cy='{$y}' r='6' fill='#2B3B39'/><circle cx='" . ($x - 1) . "' cy='" . ($y - 2) . "' r='3' fill='#6C8A84'/>";
        }
    }
    $words = ['even' => 'calm', 'warm' => 'pleased to see you', 'cold' => 'giving nothing away', 'grand' => 'rather grand', 'strained' => 'under strain', 'sorry' => 'sorry', 'night' => 'half asleep', 'gone' => 'switched off'][$mood] ?? 'calm';
    return "<svg class='op-face m-{$mood}' viewBox='0 0 760 420' role='img' aria-label='A steel cabinet with two dials and a window of reeds. It looks {$words}.'>
        <defs><clipPath id='op-l'><circle cx='215' cy='150' r='87'/></clipPath><clipPath id='op-r'><circle cx='545' cy='150' r='87'/></clipPath></defs>
        <path d='M8 14h744v402H8z' fill='#2B3B39'/><path d='M14 8h732v400H14z' fill='#46605B'/><path d='M14 8h732v9H14z' fill='#6C8A84'/><path d='M14 8h9v400h-9z' fill='#587570'/>{$rivets}
        <path d='M320 40h120M320 54h120M320 68h120' stroke='#2B3B39' stroke-width='6' stroke-linecap='round'/>
        " . operator_dial(215, $reach, $lid, $tilt, 'op-l', $dead) . operator_dial(545, $candour, $lid, -$tilt, 'op-r', $dead) . "
        <g><path d='M336 104h88v40h-88z' fill='#8E7A45'/><path d='M340 108h80v32h-80z' fill='#D8BE73'/><text x='380' y='132' text-anchor='middle' font-family='Big Shoulders,Arial Narrow,sans-serif' font-weight='900' font-size='25' fill='#23282A'>MARGIN</text></g>
        <g><circle cx='380' cy='206' r='17' fill='#8E7A45'/><circle cx='380' cy='206' r='13' fill='#D8BE73'/><path d='M380 199a4.500 4.500 0 0 1 2.500 8.200l2 8h-9l2-8a4.500 4.500 0 0 1 2.500-8.200z' fill='#23282A'/></g>
        <path d='" . $lip(26) . "' transform='translate(0 4)' stroke='#8E7A45' stroke-width='76' fill='none' stroke-linecap='round'/><path d='" . $lip(26) . "' transform='translate(0 4)' stroke='#12181A' stroke-width='66' fill='none' stroke-linecap='round'/>
        <g fill='" . ($dead ? '#3A413F' : '#EFE7D2') . "'>{$reeds}</g>{$lamps}</svg>";
}

/** The picture for a chapter: the thing it is about. */
function operator_scene_of(string $story, int $chapter): string
{
    return [2 => $story === 'lake' ? 'stars' : 'street', 3 => $story === 'lake' ? 'pipe' : 'cable', 4 => $story, 5 => $story === 'governor' ? 'storm' : 'lever', 6 => 'key'][$chapter] ?? 'wall';
}

/** A row of terraced houses climbing or level, lit or not. $lit is percent, $by the drop from one house to the next. */
function operator_houses(int $seed, int $x, int $y, int $n, int $w, int $by, int $lit, string $wall, string $dark): string
{
    $r = art_random($seed);
    $r(0, 9);
    $out = '';
    for ($i = 0; $i < $n; $i++) {
        $px = $x + $i * $w;
        $py = $y - $i * $by;
        $out .= "<path d='M{$px} 280V{$py}l" . ($w / 2) . " -22 " . ($w / 2) . " 22V280z' fill='{$wall}'/><path d='M" . ($px + $w - 14) . ' ' . ($py - 6) . "v-24h8v32z' fill='{$wall}'/><path d='M" . ($px + $w) . " {$py}V280' stroke='{$dark}' stroke-width='2'/>";
        foreach ([[8, 12], [$w - 20, 12], [8, 44]] as [$wx, $wy]) {
            $on = $r(1, 100) <= $lit;
            $out .= "<path d='M" . ($px + $wx) . ' ' . ($py + $wy) . "h12v18h-12z' fill='" . ($on ? '#F0B64A' : $dark) . "'/>";
        }
        $out .= "<path d='M" . ($px + $w - 20) . ' ' . ($py + 44) . "h12v30h-12z' fill='{$dark}'/>";
    }
    return $out;
}

/** A picture of the story: wall street stars cable pipe steps governor lake lever storm key, and the six endings. */
function operator_picture(string $what): string
{
    $lamp = fn (int $x, int $y, bool $on = true): string => "<path d='M{$x} 280V{$y}h20' stroke='#0A0D0F' stroke-width='5' fill='none'/>" . ($on ? "<path d='M" . ($x + 20) . " {$y}l-34 " . (280 - $y) . "h68z' fill='#F0B64A' opacity='.16'/>" : '') . "<circle cx='" . ($x + 20) . "' cy='" . ($y + 4) . "' r='6' fill='" . ($on ? '#FFE2A0' : '#2B343A') . "'/>";
    $person = fn (int $x, int $y, string $c = '#0A0D0F', float $s = 1): string => "<g transform='translate({$x} {$y}) scale({$s})' fill='{$c}'><circle cx='0' cy='-58' r='9'/><path d='M-12 0l2-40q10-10 20 0l2 40h-9l-3-22-3 22z'/></g>";
    $dials = function (int $x, int $y, int $n, int $cols, string $face) : string {
        $o = '';
        $r = art_random($x * 7 + $n);
        $r(0, 9);
        for ($i = 0; $i < $n; $i++) {
            $cx = $x + 62 * ($i % $cols);
            $cy = $y + 62 * intdiv($i, $cols);
            $a = deg2rad($r(-150, -30));
            $o .= "<circle cx='{$cx}' cy='{$cy}' r='23' fill='#8E7A45'/><circle cx='{$cx}' cy='{$cy}' r='20' fill='{$face}'/>" . sprintf("<path d='M%d %dL%.1f %.1f' stroke='#23282A' stroke-width='3'/>", $cx, $cy, $cx + 15 * cos($a), $cy + 15 * sin($a));
        }
        return $o;
    };
    $stars = function (int $n, int $down) : string {
        $r = art_random(4711);
        $r(0, 9);
        $o = '';
        for ($i = 0; $i < $n; $i++) {
            $o .= "<circle cx='" . $r(6, 714) . "' cy='" . $r(4, $down) . "' r='" . ($r(6, 20) / 10) . "'/>";
        }
        return "<g fill='#EFE7D2'>{$o}</g>";
    };
    $lever = function (string $wall) use ($person): string {
        return "<path d='M0 0h720v280H0z' fill='{$wall}'/><path d='M0 236h720v44H0z' fill='#151A1C'/><path d='M92 236V44h150v192z' fill='#23302F'/><path d='M104 236V56h126v180z' fill='#30423F'/><circle cx='214' cy='150' r='6' fill='#D8BE73'/>
            <path d='M392 34h112v170H392z' fill='#23282A'/><path d='M400 42h96v154h-96z' fill='#D9CDB0'/><path d='M440 60h16v118h-16z' fill='#23282A'/><path d='M412 60h16M412 178h16M468 60h16M468 178h16' stroke='#23282A' stroke-width='6'/><path d='M448 160L556 74' stroke='#B5483F' stroke-width='17' stroke-linecap='round'/><circle cx='562' cy='69' r='17' fill='#D2584C'/><circle cx='448' cy='160' r='12' fill='#8E7A45'/>
            <path d='M392 212h112v14H392z' fill='#B5483F'/>";
    };
    $body = match ($what) {
        'street', 'stars' => "<path d='M0 0h720v280H0z' fill='" . ($what === 'stars' ? '#0B1420' : '#131A20') . "'/>" . ($what === 'stars' ? $stars(150, 150) : "<path d='M0 96l120-30 90 40 130-60 170 50 210-40v230H0z' fill='#1A242B'/>")
            . operator_houses(3, 0, 172, 6, 60, 0, 78, '#26333A', '#10171B') . operator_houses(9, 360, 172, 6, 60, 0, 0, '#161F25', '#0B1013') . "<path d='M0 256h720v24H0z' fill='#0A0D0F'/>" . $lamp(150, 132) . $lamp(560, 132, false) . $person(420, 266) . $person(452, 266, '#0A0D0F', .72) . $person(640, 268)
            . "<path d='M419 212l-3 -8' stroke='#0A0D0F' stroke-width='5'/><circle cx='620' cy='236' r='5' fill='#F0B64A'/>",
        'cable' => "<path d='M0 0h720v280H0z' fill='#121A20'/>" . operator_houses(5, -20, 26, 9, 60, 0, 40, '#26333A', '#10171B') . "<path d='M0 70h720v210H0z' fill='#1B1512'/><path d='M0 70h720v8H0z' fill='#0A0D0F'/>
            <path d='M0 120q80-12 160 4t170-6 180 10 210-8M0 205q120 18 240-4t250 8 230-6' stroke='#2A211B' stroke-width='9' fill='none'/><g fill='#3A2F26'><circle cx='90' cy='150' r='9'/><circle cx='330' cy='232' r='12'/><circle cx='610' cy='112' r='8'/><circle cx='500' cy='248' r='7'/></g>
            <path d='M-10 172q110-34 220-6t200 24 190-52 130-20' stroke='#0A0D0F' stroke-width='22' fill='none'/><path d='M-10 170q110-34 220-6t200 24 190-52 130-20' stroke='#4C6A66' stroke-width='13' fill='none'/><path class='op-run' d='M-10 170q110-34 220-6t200 24 190-52 130-20' stroke='#F0B64A' stroke-width='4' stroke-dasharray='26 34' fill='none'/>
            <path d='M548 78v30h26V78z' fill='#0A0D0F'/><path d='M561 92l-150 188h300z' fill='#F0B64A' opacity='.13'/>" . $person(561, 76, '#0A0D0F', .95) . "<path d='M566 40l20 10' stroke='#0A0D0F' stroke-width='6'/><circle cx='590' cy='52' r='7' fill='#FFE2A0'/>",
        'pipe', 'lake' => "<path d='M0 0h720v280H0z' fill='#0D1722'/>" . $stars($what === 'lake' ? 130 : 40, 110) . "<path d='M0 170L130 96l90 42L360 54l130 74 90-38 140 70v120H0z' fill='#15222B'/>"
            . ($what === 'lake' ? "<path d='M110 190q250-34 500 0 44 30-20 52-230 34-460 0-64-22-20-52z' fill='#0A1016'/><path d='M124 196q236-28 472 0 26 20-14 36-222 28-444 0-40-16-14-36z' fill='#1D3444'/><g fill='#EFE7D2' opacity='.85'><circle cx='210' cy='208' r='1.600'/><circle cx='262' cy='226' r='1.200'/><circle cx='330' cy='204' r='1.900'/><circle cx='392' cy='232' r='1.300'/><circle cx='438' cy='212' r='1.700'/><circle cx='505' cy='222' r='1.300'/><circle cx='548' cy='206' r='1.500'/><circle cx='300' cy='238' r='1.200'/></g>
                <path d='M604 196v-52h34v58z' fill='#26333A'/><path d='M598 146l23-18 23 18z' fill='#10171B'/><path d='M614 158h12v14h-12z' fill='#F0B64A'/>" . $person(170, 196, '#05080A', .8)
                : "<path d='M0 280q160-70 330-30T720 150v130z' fill='#0F191F'/><path d='M60 262L386 96' stroke='#0A0D0F' stroke-width='24'/><path d='M60 260L386 94' stroke='#5F7F7A' stroke-width='14'/><path class='op-run' d='M60 260L386 94' stroke='#9CC7D6' stroke-width='4' stroke-dasharray='14 24'/><path d='M96 236l10 20M176 196l10 20M256 155l10 20M336 114l10 20' stroke='#0A0D0F' stroke-width='6'/>
                <path d='M20 268v-52h64v52z' fill='#26333A'/><path d='M34 230h14v14H34z' fill='#F0B64A'/>" . $person(520, 236, '#05080A') . $person(560, 230, '#05080A', .9) . "<path d='M530 196l-24 4' stroke='#05080A' stroke-width='6'/><circle cx='500' cy='201' r='6' fill='#FFE2A0'/><path d='M500 201L300 150l10 74z' fill='#F0B64A' opacity='.12'/>"),
        'steps' => "<path d='M0 0h720v280H0z' fill='#101820'/><circle cx='110' cy='62' r='26' fill='#D9CDB0'/><circle cx='121' cy='55' r='23' fill='#101820'/><path d='M20 280V120h16v-34h70v34h16v160z' fill='#0B1115'/><path d='M36 120h70M36 150h86M36 186h86' stroke='#1A242B' stroke-width='4'/><path d='M130 280L720 88v192z' fill='#0C1216'/>" . operator_houses(31, 176, 220, 9, 58, 16, 100, '#2A3840', '#12191D')
            . "<path d='M130 280L720 124v34L230 280z' fill='#1C262B'/><path d='M190 280v-14M250 266v-14M310 250v-14M370 234v-14M430 218v-14M490 203v-14M550 188v-14M610 172v-14M670 156v-14' stroke='#0A0D0F' stroke-width='4'/>" . "<path d='M330 258v-58h16M560 200v-58h16' stroke='#0A0D0F' stroke-width='5' fill='none'/><g fill='#FFE2A0'><circle cx='348' cy='203' r='6'/><circle cx='578' cy='145' r='6'/></g><path d='M348 205l-26 50h52zM578 147l-26 50h52z' fill='#F0B64A' opacity='.2'/><path d='M452 226l3-9 3 9zM460 224l3-9 3 9z' fill='#D2584C'/>",
        'governor' => "<path d='M0 0h720v280H0z' fill='#141B1D'/><path d='M0 28h720M0 70h720M0 112h720M0 154h720M0 196h720' stroke='#1C2628' stroke-width='3'/><path d='M0 232h720v48H0z' fill='#0C1112'/><path d='M360 0l-150 236h300z' fill='#F0B64A' opacity='.09'/><path d='M360 0v18' stroke='#0A0D0F' stroke-width='5'/><path d='M340 18h40l8 14h-56z' fill='#8E7A45'/>
            <path d='M70 232v-66q0-44 44-44h120q34 0 34 44v66z' fill='#30423F'/><path d='M96 122v110M130 122v110M164 122v110M198 122v110M232 128v104' stroke='#1F2C2A' stroke-width='6'/><path d='M268 176h70v20h-70z' fill='#8E7A45'/><path d='M452 232v-52q0-30 30-30h110q30 0 30 30v52z' fill='#30423F'/><path d='M382 176h70v20h-70z' fill='#8E7A45'/><circle cx='537' cy='192' r='24' fill='#D9CDB0'/><path d='M537 192l12-16' stroke='#23282A' stroke-width='4'/>
            <path d='M326 232h68v-36h-68z' fill='#23302F'/><g class='op-spin'><path d='M356 56h8v140h-8z' fill='#D8BE73'/><path d='M360 64L292 122M360 64l68 58M292 122l62 40M428 122l-62 40' stroke='#D8BE73' stroke-width='7' stroke-linecap='round'/><circle cx='292' cy='124' r='21' fill='#5C6B6B'/><circle cx='286' cy='117' r='6' fill='#93A5A3'/><circle cx='428' cy='124' r='21' fill='#5C6B6B'/><circle cx='422' cy='117' r='6' fill='#93A5A3'/><path d='M344 156h32v14h-32z' fill='#8E7A45'/><circle cx='360' cy='58' r='9' fill='#D8BE73'/></g>
            <path d='M640 60h46v40h-46z' fill='#23282A'/><path d='M648 68h30M648 76h30M648 84h30M648 92h30' stroke='#5C6B6B' stroke-width='3'/>" . $person(110, 262, '#060809', .001),
        'lever' => $lever('#3A504C') . $person(610, 262, '#0C1112', 1.5) . $person(330, 262, '#0C1112', 1.5) . "<path d='M592 206l-8 34M628 206l8 34M312 206l-8 34M348 206l8 34' stroke='#0C1112' stroke-width='10' stroke-linecap='round'/>",
        'storm' => $lever('#2C3D41') . "<path d='M104 56h126v104H104z' fill='#0B1218'/><path d='M176 56l-26 48h22l-16 52 46-64h-24l20-36z' fill='#EFE7D2'/><path d='M112 70l-4 14M134 92l-4 14M210 120l-4 14M122 128l-4 14M216 74l-4 14' stroke='#54799A' stroke-width='3'/><path d='M166 56v104M104 108h126' stroke='#30423F' stroke-width='6'/>" . $person(636, 262, '#0C1112', 1.5),
        'key' => "<path d='M0 0h720v280H0z' fill='#23302F'/><path d='M0 120h720v160H0z' fill='#3B2A1E'/><path d='M0 120h720v8H0z' fill='#54402F'/><path d='M0 176q180 10 360 0t360 4M0 232q200-10 400 2t320-6' stroke='#33241A' stroke-width='4' fill='none'/>
            <g fill='none' stroke='#2C1F16' stroke-width='5'><ellipse cx='120' cy='206' rx='44' ry='17'/><ellipse cx='172' cy='236' rx='44' ry='17'/><ellipse cx='628' cy='172' rx='40' ry='15'/></g>
            <path d='M450 158l170 26-22 74-176-30z' fill='#EFE7D2'/><path d='M468 178l120 18M464 192l110 17M460 206l84 13' stroke='#8C8672' stroke-width='4'/><path d='M540 236l16-10 8 12 18-10' stroke='#54799A' stroke-width='4' fill='none'/>
            <path d='M252 200h150v16H252z' fill='#6E5628'/><path d='M252 194h150v16H252z' fill='#E3B53A'/><path d='M366 210h12v22h-12zM388 210h12v16h-12z' fill='#E3B53A'/><circle cx='226' cy='206' r='34' fill='#6E5628'/><circle cx='226' cy='201' r='34' fill='#E3B53A'/><circle cx='226' cy='201' r='17' fill='#3B2A1E'/>
            <path d='M60 60h70v60H60z' fill='#EFE7D2'/><path d='M130 74q24 0 20 20-4 16-20 14' stroke='#EFE7D2' stroke-width='8' fill='none'/><path d='M84 50q-6-10 0-18M104 50q-6-10 0-18' stroke='#6C8A84' stroke-width='4' fill='none'/>",
        'warm' => "<path d='M0 0h720v280H0z' fill='#1B2430'/><path d='M0 110l120-40 100 30 160-60 150 60 190-50v230H0z' fill='#25313D'/>" . operator_houses(14, 0, 150, 8, 90, 0, 100, '#3A4650', '#161D22') . "<path d='M0 256h720v24H0z' fill='#0E1316'/>" . $lamp(80, 120) . $lamp(300, 120) . $lamp(520, 120) . $person(210, 266) . $person(400, 266) . $person(428, 268, '#0A0D0F', .7) . $person(660, 266),
        'locked' => "<path d='M0 0h720v280H0z' fill='#2A3937'/><path d='M0 238h720v42H0z' fill='#11181A'/><path d='M262 238V22h196v216z' fill='#1A2423'/><path d='M276 238V36h168v202z' fill='#46605B'/><path d='M292 54h136v76H292zM292 146h136v76H292z' fill='#3A504C'/><circle cx='424' cy='140' r='9' fill='#D8BE73'/><path d='M276 238h168l40 42H236z' fill='#F0B64A' opacity='.55'/><path d='M276 234h168v5H276z' fill='#FFE2A0'/><path d='M330 236h54l16 40h-64z' fill='#EFE7D2'/><path d='M344 248h34M348 258h36' stroke='#23282A' stroke-width='3'/><path d='M318 74h84v34h-84z' fill='#D8BE73'/><text x='360' y='99' text-anchor='middle' font-family='Big Shoulders,Arial Narrow,sans-serif' font-weight='900' font-size='21' fill='#23282A'>ALL IS WELL</text>",
        'two', 'chair' => "<path d='M0 0h720v280H0z' fill='#1D2827'/><path d='M0 236h720v44H0z' fill='#11181A'/><path d='M60 236V30h360v206z' fill='#46605B'/><path d='M60 30h360v8H60z' fill='#6C8A84'/>" . $dials(110, 86, 10, 5, $what === 'two' ? '#EFE7D2' : '#77796E') . ($what === 'two' ? '' : $dials(110, 86, 2, 5, '#EFE7D2')) . "<path d='M110 186h250v26H110z' fill='#12181A'/><path d='M228 206h6v-14h-6zM240 206h6v-9h-6zM216 206h6v-9h-6zM204 206h6v-5h-6zM252 206h6v-5h-6z' fill='#EFE7D2'/>
            <path d='M500 128h22v108h-22zM500 184h96v16h-96zM580 196h14v40h-14z' fill='#6B4630'/><path d='M494 118h32v70h-32z' fill='#8A5A3C'/>"
            . ($what === 'two' ? "<g fill='#0C1112'><circle cx='548' cy='104' r='17'/><path d='M524 190v-46q24-26 48 0v46l22 4v44h-16v-30h-54z'/><path d='M530 142l-66-6v-12l74 4z'/></g><path d='M420 128h40v6h-40zM430 134v8M438 134v6' stroke='#E3B53A' stroke-width='5' fill='#E3B53A'/><circle cx='468' cy='130' r='11' fill='none' stroke='#E3B53A' stroke-width='6'/>"
                : "<g fill='#0C1112'><circle cx='544' cy='112' r='17'/><path d='M524 192v-42q22-24 44 0v42l30 4v40h-14v-28h-60z'/></g><path d='M600 172h60v8h-60zM628 180h6v56h-6z' fill='#6B4630'/><path d='M616 154h20v18h-20z' fill='#EFE7D2'/><path d='M622 146q-4-8 0-14M630 146q-4-8 0-14' stroke='#6C8A84' stroke-width='3' fill='none'/>"),
        'night' => "<path d='M0 0h720v280H0z' fill='#090D0F'/><path d='M120 280V60h480v220z' fill='#10181A'/><path d='M120 60h480v5H120z' fill='#1B2729'/><g fill='#0B1113' stroke='#1B2729' stroke-width='3'><circle cx='190' cy='116' r='26'/><circle cx='260' cy='116' r='26'/><circle cx='330' cy='116' r='26'/><circle cx='460' cy='116' r='26'/><circle cx='530' cy='116' r='26'/></g><circle cx='395' cy='116' r='60' fill='#F0B64A' opacity='.12'/><circle cx='395' cy='116' r='32' fill='#F0B64A' opacity='.2'/><circle cx='395' cy='116' r='12' fill='#FFE2A0'/><path d='M160 172h470' stroke='#1B2729' stroke-width='4'/><g fill='#8C8672'><path d='M180 182h34v14h-34zM252 182h34v14h-34zM324 182h34v14h-34zM468 182h34v14h-34z'/></g>"
            . $person(330, 276, '#040607', 1.3) . $person(374, 278, '#040607', 1.2) . $person(430, 276, '#040607', 1.35) . $person(468, 278, '#040607', 1.1) . $person(290, 278, '#040607', 1.15),
        'gone' => "<path d='M0 0h720v280H0z' fill='#2A3937'/><path d='M0 238h720v42H0z' fill='#11181A'/><path d='M230 238V26h210v212z' fill='#6C8A84'/><path d='M242 238V38h186v200z' fill='#0B1012'/><path d='M440 26l96 26v196l-96-10z' fill='#46605B'/><path d='M456 48l64 17v34l-64-14zM456 120l64 12v80l-64-7z' fill='#3A504C'/><path d='M262 38v34q0 14 12 20M300 38v56q0 10-10 18M360 38v26q0 16 14 22M396 38v70' stroke='#5C6B6B' stroke-width='5' fill='none'/><path d='M320 70h22v96q-14 8-8 22l-20-6q8-10 6-18z' fill='#EFE7D2'/><path d='M325 84h12M325 94h12M325 104h9M325 118h12M325 128h8' stroke='#23282A' stroke-width='3'/>
            <path d='M590 208h64v30h-64z' fill='#30423F'/><path d='M600 208v-18q0-16 20-16t20 16v18z' fill='#B9BDB4'/><path d='M640 190l18-10M612 174v-8h16v8' stroke='#B9BDB4' stroke-width='6' fill='none'/><path d='M660 172q8-10 0-20t4-20M674 176q8-12 0-22' stroke='#D9CDB0' stroke-width='4' fill='none' opacity='.7'/>",
        default => "<path d='M0 0h720v280H0z' fill='#1D2827'/><path d='M0 236h720v44H0z' fill='#11181A'/><path d='M0 26h720v182H0z' fill='#3F5753'/><path d='M0 26h720v7H0zM0 200h720v8H0z' fill='#6C8A84'/>" . $dials(48, 74, 10, 5, '#EFE7D2') . $dials(430, 74, 10, 5, '#EFE7D2') . "<path d='M344 46h34v148h-34z' fill='#12181A'/><circle cx='361' cy='66' r='7' fill='#F0B64A'/><circle cx='361' cy='90' r='7' fill='#F0B64A'/><circle cx='361' cy='114' r='7' fill='#F0B64A'/><circle cx='361' cy='138' r='7' fill='#33403F'/><circle cx='361' cy='162' r='7' fill='#F0B64A'/>
            <path d='M90 224h540v12H90zM110 236h12v44h-12zM598 236h12v44h-12z' fill='#6B4630'/><g fill='#6B4630'><path d='M204 200h40v8h-40zM340 200h40v8h-40zM476 200h40v8h-40z' opacity='0'/></g><path d='M150 206h24v18h-24zM206 206h24v18h-24zM262 206h24v18h-24zM420 206h24v18h-24zM476 206h24v18h-24zM532 206h24v18h-24z' fill='#EFE7D2'/><path d='M174 210q9 0 8 6t-8 5M230 210q9 0 8 6t-8 5M286 210q9 0 8 6t-8 5M444 210q9 0 8 6t-8 5M500 210q9 0 8 6t-8 5M556 210q9 0 8 6t-8 5' stroke='#EFE7D2' stroke-width='3' fill='none'/><path d='M330 224v-22q0-14 22-14t22 14v22z' fill='#B9BDB4'/><path d='M374 204l14-8' stroke='#B9BDB4' stroke-width='6'/>",
    };
    return "<svg class='op-pic' viewBox='0 0 720 280' preserveAspectRatio='xMidYMid slice' aria-hidden='true'>{$body}</svg>";
}
