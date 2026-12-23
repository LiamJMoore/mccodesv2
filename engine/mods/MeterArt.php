<?php
declare(strict_types=1);

/**
 * LMCodes: what the meter looks like: the hall cupboard it hangs in, the day's prices as a strip, the kit on a cutaway of the house, Miss Quorn on the step
 * and a street with its lights out. The sums are in Meter.php. Everything is drawn in flat colours, like the rest of the city.
 */

/**
 * The cupboard under the stairs, with the meter in it. $kwh is what is on the dial, $pace how fast the wheel goes (seconds for a turn, 0 for still), $a decides
 * what else is on the board: the brass key of a night rate, a small dancing plug, an envelope if there is a bill.
 */
function meter_cupboard(int $kwh, float $pace, array $a, bool $signed, float $rate): string
{
    $digits = str_split(str_pad((string)($kwh % 100000), 5, '0', STR_PAD_LEFT));
    $o = "<svg class='mt-cup' viewBox='0 0 560 340' role='img' aria-label='" . ($signed ? "Your meter. It says {$kwh} kilowatt hours" : 'A meter with somebody else&#39;s name on it') . "'>"
        . "<rect width='560' height='340' fill='#221C17'/><path d='M0 0h560v18H0z' fill='#17130F'/><path d='M0 340V120L118 18H0z' fill='#2E261E'/><path d='M0 120L118 18h14L0 134z' fill='#4A3B28'/>"
        // coats, a broom, and what lives in there
        . "<path d='M30 176q18-22 36 0l12 118H18z' fill='#31404F'/><path d='M48 160v18M40 160h16' stroke='#8C7A50' stroke-width='4'/><path d='M92 340L104 150' stroke='#8D6B3E' stroke-width='6'/><path d='M78 340q6-34 16-36t20 36z' fill='#B98A22'/>"
        // the board
        . "<path d='M150 40h270v270H150z' fill='#5C3D20'/><path d='M150 100h270M150 170h270M150 238h270' stroke='#4C3119' stroke-width='3'/><path d='M150 40h270v270H150z' fill='none' stroke='#3A2714' stroke-width='6'/>"
        . "<path d='M285 340v-46M210 18v52M352 18v52' stroke='#0E0D0C' stroke-width='11'/><path d='M285 340v-46M210 18v52M352 18v52' stroke='#3B3A3C' stroke-width='5'/>";
    // the meter itself
    $o .= "<rect x='186' y='62' width='198' height='226' rx='16' fill='#0E0D0C'/><rect x='194' y='70' width='182' height='210' rx='11' fill='#D9D2BD'/><rect x='194' y='70' width='182' height='28' rx='11' fill='#B8413B'/><path d='M194 88h182v12H194z' fill='#B8413B'/>"
        . "<text x='285' y='92' class='mt-made' text-anchor='middle'>" . ($signed ? 'IN YOUR OWN NAME' : 'PROPERTY OF THE CITY') . '</text>';
    foreach ($digits as $i => $d) {
        $x = 211 + $i * 30;
        $o .= "<rect x='{$x}' y='110' width='27' height='40' rx='3' fill='#17171A'/><text x='" . ($x + 13.5) . "' y='141' class='mt-n' text-anchor='middle'>{$d}</text>";
    }
    $o .= "<text x='285' y='167' class='mt-small' text-anchor='middle'>kWh this week</text><rect x='212' y='178' width='146' height='34' rx='4' fill='#17171A'/>"
        . "<g class='mt-wheel" . ($pace > 0 ? '' : ' still') . "'" . ($pace > 0 ? " style='--t:{$pace}s'" : '') . "><ellipse cx='285' cy='195' rx='64' ry='8' fill='#A7AAB0'/><ellipse cx='285' cy='193' rx='64' ry='7' fill='#D5D8DC'/><rect class='mark' x='222' y='189' width='15' height='8' fill='#B8413B'/></g>"
        . "<rect x='212' y='222' width='146' height='42' rx='4' fill='#23301F'/><text x='285' y='251' class='mt-lcd' text-anchor='middle'>" . html_entity_decode(meter_c($rate), ENT_QUOTES, 'ISO-8859-1') . '</text>';
    // what else is on the board
    $on = $signed ? (string)$a['tariff'] : '';
    if ($on === 'night') {
        $o .= "<g fill='none' stroke='#E3B53A' stroke-width='6'><circle cx='402' cy='132' r='10' /><path d='M402 142v44M402 172h12M402 184h9'/></g>";
    } elseif ($on === 'grid') {
        $o .= "<g class='mt-plug'><rect x='430' y='196' width='46' height='40' rx='10' fill='#F2CF6B'/><path d='M442 196v-16M464 196v-16' stroke='#D5D8DC' stroke-width='6'/><circle cx='445' cy='212' r='3.500' fill='#17130F'/><circle cx='461' cy='212' r='3.500' fill='#17130F'/><path d='M445 222q8 7 16 0' stroke='#17130F' stroke-width='3' fill='none'/><path d='M443 236l-5 14M463 236l6 13' stroke='#F2CF6B' stroke-width='5'/></g>";
    } elseif ($on === 'fix') {
        $o .= "<path d='M432 70h84v104h-84z' fill='#F1EDE2' transform='rotate(3 474 120)'/><text x='474' y='104' class='mt-card' text-anchor='middle' transform='rotate(3 474 120)'>Maureen</text><path d='M446 122h56M446 134h50M446 146h40' stroke='#A39E92' stroke-width='3' transform='rotate(3 474 120)'/><circle cx='474' cy='74' r='5' fill='#B8413B'/>";
    }
    if ((int)$a['due'] > 0) {
        $o .= "<g transform='rotate(-5 470 280)'><path d='M412 244h116v72H412z' fill='#F1EDE2'/><path d='M412 244l58 40 58-40' fill='none' stroke='#A39E92' stroke-width='3'/><path d='M494 300h26' stroke='#B8413B' stroke-width='5'/></g>";
    } else {
        $o .= "<path d='M440 340v-44h70v44z' fill='#7C3426'/><path d='M440 296h70v9h-70z' fill='#582219'/><path d='M452 296q22-26 46 0' fill='#4A5A42'/>";      // a flowerpot with nobody's bulbs in it
    }
    // what is not on any drawing: a mouse, when the wheel is slow
    return $o . ($pace > 9 || $pace <= 0 ? "<path d='M150 334q2-13 16-13t18 13z' fill='#7D786E'/><circle cx='153' cy='326' r='4' fill='#7D786E'/><path d='M184 333q14 2 18-6' stroke='#7D786E' stroke-width='2.500' fill='none'/>" : '') . '</svg>';
}

/** The next day of prices, half hour by half hour, for whoever pays by them: a bar for each, the cheap ones pale and the dear ones red, and now. */
function meter_strip(array $a, int $now, ?string $as = null): string
{
    $from = intdiv($now, 1800) * 1800;
    $r = [];
    for ($i = 0; $i < 48; $i++) {
        $r[] = meter_rate($a, $from + $i * 1800, $as);
    }
    $top = max(30, ceil(max($r) / 10) * 10);
    [$lo, $hi] = [min($r), max($r)];
    $flat = $hi - $lo < 1;
    $w = 20;
    $o = "<svg class='mt-strip' viewBox='0 0 1000 190' role='img' aria-label='The next day: from " . round($lo, 1) . ' to ' . round($hi, 1) . " cents a kWh'>";
    foreach ([0, 0.5, 1] as $g) {
        $y = 158 - 138 * $g;
        $o .= "<path d='M28 {$y}H1000' class='g'/><text x='0' y='" . ($y + 5) . "'>" . round($top * $g) . '</text>';
    }
    foreach ($r as $i => $c) {
        $t = $from + $i * 1800;
        $hgt = max(3, 138 * max(0, $c) / $top);
        $kind = $flat ? 'mid' : ($c <= $lo + ($hi - $lo) * 0.25 ? 'low' : ($c >= $lo + ($hi - $lo) * 0.75 ? 'high' : 'mid'));
        $x = 28 + $i * $w;
        $o .= "<rect class='{$kind}' x='{$x}' y='" . round(158 - $hgt, 1) . "' width='" . ($w - 3) . "' height='" . round($hgt, 1) . "'><title>" . date('H:i', $t) . ', ' . round($c, 1) . 'c</title></rect>';
        if ((int)date('G', $t) % 6 === 0 && date('i', $t) === '00') {
            $o .= "<text x='{$x}' y='180'>" . date('H:i', $t) . '</text>';
        }
    }
    return $o . "<path d='M33 12v146' class='now'/><text x='40' y='12' class='nowt'>now</text></svg>";
}

/** The house with what has been done to it: walls, roof, garage. */
function meter_house(array $a, bool $dark = false): string
{
    $lag = (int)$a['lag'];
    $pan = (int)$a['panels'];
    $bat = (int)$a['battery'];
    $lit = $dark ? ($bat > 0 ? '#F2CF6B' : '#17171A') : '#E3B53A';
    $o = "<svg class='mt-house' viewBox='0 0 640 300' role='img' aria-label='Your house: " . ($lag ? "{$lag} of 3 jobs done on the walls" : 'draughty') . ', ' . ($pan ? 'panels on the roof' : 'a bare roof') . ', ' . ($bat ? 'a battery in the garage' : 'nothing in the garage but a bicycle') . "'>"
        . "<rect x='-600' width='1840' height='300' fill='" . ($dark ? '#0B0B10' : '#1B2230') . "'/><path d='M-600 252h1840v48H-600z' fill='#16150F'/>" . ($dark ? '' : "<circle cx='566' cy='50' r='20' fill='#E3B53A' opacity='.8'/>");
    if ($pan === 4) {
        $o .= "<path d='M470 214l170-26h600v66H470z' fill='#26321F'/>";
        for ($i = 0; $i < 6; $i++) {
            $x = 484 + $i * 27;
            $y = 214 - $i * 4;
            $o .= "<path d='M{$x} {$y}l20-8 4 18-20 8z' fill='#2F5F8F' stroke='#8FB8DE' stroke-width='1.500'/>";
        }
        $o .= "<ellipse cx='560' cy='240' rx='11' ry='7' fill='#F1EDE2'/><circle cx='570' cy='235' r='4' fill='#17130F'/><ellipse cx='606' cy='236' rx='11' ry='7' fill='#F1EDE2'/><circle cx='596' cy='231' r='4' fill='#17130F'/>";
    }
    // walls: the more is done the thicker
    $o .= "<path d='M120 128h230v124H120z' fill='#3A2A22'/>" . ($lag > 2 ? "<path d='M120 128h13v124h-13zM337 128h13v124h-13z' fill='#E9A8A0'/>" : '') . "<path d='M100 132L235 44l135 88z' fill='#4A3B30'/>";
    if ($lag > 1) {
        $o .= "<path d='M146 124l89-58 89 58z' fill='#E9A8A0'/><path d='M168 118q8-9 16 0t16 0 16 0 16 0 16 0 16 0 16 0 16 0' fill='none' stroke='#C97F77' stroke-width='3'/>";
    } else {
        $o .= "<path d='M146 124l89-58 89 58z' fill='#1A1410'/><path d='M206 124h34v-20h-34zM250 124h22v-14h-22z' fill='#5C4F40'/>";      // boxes
    }
    if ($pan > 0) {
        for ($i = 0; $i < ($pan > 1 ? 5 : 2); $i++) {
            $x = 252 + $i * 21;
            $y = 52 + $i * 13.7;
            $o .= "<path d='M" . round($x) . ' ' . round($y - 3) . "l17 11-9 7-17-11z' fill='#2F5F8F' stroke='#8FB8DE' stroke-width='2'/>";
        }
    }
    $o .= "<path d='M152 156h54v44h-54zM264 156h54v44h-54z' fill='{$lit}'/><path d='M179 156v44M152 178h54M291 156v44M264 178h54' stroke='#17130F' stroke-width='4'/><path d='M216 190h38v62h-38z' fill='#17130F'/><circle cx='246' cy='222' r='3' fill='#E3B53A'/>";
    if ($lag < 1) {
        $o .= "<g class='mt-draught' fill='none' stroke='#8FB8DE' stroke-width='3' stroke-linecap='round'><path d='M96 172q14-8 26 0M92 186q18-8 34 0'/><path d='M206 246q-14 8-28 0'/><path d='M350 166q14 8 26 0'/></g>";
    } else {
        $o .= "<path d='M212 186h46v66h-4v-62h-38v62h-4z' fill='#E9A8A0'/><path d='M148 152h62v4h-62zM260 152h62v4h-62z' fill='#E9A8A0'/>";
    }
    // the garage, with its door up
    $o .= "<path d='M372 160h112v92H372z' fill='#3A2A22'/><path d='M364 148h128v14H364z' fill='#4A3B30'/><path d='M384 172h88v80h-88z' fill='#0E0D0C'/><path d='M384 172h88v8h-88z' fill='#6F6B62'/>";
    if ($bat > 0) {
        [$bw, $bh] = [[22, 34], [34, 56], [78, 60]][$bat - 1];
        $bx = $bat === 3 ? 389 : 392;
        $by = $bat === 1 ? 196 : 252 - $bh;
        $o .= "<rect x='{$bx}' y='{$by}' width='{$bw}' height='{$bh}' rx='4' fill='#D9D2BD'/>";
        for ($i = 0; $i < ($bat === 3 ? 4 : $bat); $i++) {
            $o .= "<path d='M" . ($bx + 5 + $i * 18) . ' ' . ($by + 7) . "h9v" . ($bh - 14) . "h-9z' fill='#4CC38A'/>";
        }
        $o .= "<path d='M" . ($bx + $bw / 2) . " {$by}V184H372' stroke='#E3B53A' stroke-width='3' fill='none'/>";
    }
    if ($bat < 3) {
        $o .= "<g fill='none' stroke='#A39E92' stroke-width='3'><circle cx='436' cy='242' r='9'/><circle cx='460' cy='242' r='9'/><path d='M436 242l8-14h12l4 14M444 228l6 14 6-14M441 224h6M455 222h6'/></g>";
    }
    // the pole and the wire that all of it comes down
    return $o . "<path d='M44 252V70M26 84h36M30 98h28' stroke='#0B0B0D' stroke-width='7'/><path d='M60 84Q110 122 124 134' stroke='#0B0B0D' stroke-width='3' fill='none'/>" . ((int)$a['lamps'] > 0 && (!$dark || $bat > 0) ? "<path d='M226 176h18l-4-9h-10z' fill='#F1EDE2'/><path d='M222 176h26l6 10h-38z' fill='#F1EDE2' opacity='.35'/>" : '') . '</svg>';
}

/** Miss Quorn on the step, with her torch and her bicycle. $mood by what she thinks: 1 pleased, 0 as she is, -1 not. */
function meter_quorn(int $mood = 0): string
{
    $mouth = [1 => 'M112 92q9 7 18 0', 0 => 'M113 94h16', -1 => 'M113 97q8-6 16 0'][$mood];
    $brow = $mood < 0 ? 'M105 71l13 4M137 71l-13 4' : 'M106 73h12M124 73h12';
    return "<svg class='mt-quorn' viewBox='0 0 240 230' aria-hidden='true'><rect width='240' height='230' fill='#17171A'/><path d='M142 0h98v230h-98z' fill='#221C17'/><path d='M156 14h70v216h-70z' fill='#31404F'/><circle cx='168' cy='126' r='5' fill='#E3B53A'/>"
        . "<path d='M0 210h240v20H0z' fill='#2A2A2E'/>"
        . "<g fill='none' stroke='#6F6B62' stroke-width='4'><circle cx='30' cy='184' r='24'/><path d='M30 184l22-40h26M52 144l14 30M44 138h16'/></g>"
        // coat, bag, collar
        . "<path d='M62 230q2-92 34-104l25 10 25-10q32 12 34 104z' fill='#2F3E34'/><path d='M96 126l25 34 25-34-25 10z' fill='#F1EDE2'/><path d='M121 136l-6 10 6 40 6-40z' fill='#7C3426'/><path d='M88 128l44 102' stroke='#7C5A2E' stroke-width='6'/>"
        // face, hair in a bun, glasses, hat
        . "<path d='M111 108h20v24l-10 8-10-8z' fill='#B98060'/><path d='M97 66q0-28 24-28t24 28v20q0 30-24 32-24-2-24-32z' fill='#C99272'/><path d='M94 74q-4-40 27-40t27 40l-6-14q-20 4-42 0z' fill='#8A8780'/><circle cx='121' cy='26' r='10' fill='#8A8780'/>"
        . "<path d='M90 50q31-14 62 0l4 8q-35-12-70 0z' fill='#1F2A23'/><path d='M100 48q2-22 21-22t21 22q-21-8-42 0z' fill='#2F3E34'/><path d='M101 45q20-7 40 0' stroke='#E3B53A' stroke-width='3' fill='none'/>"
        . "<g fill='none' stroke='#17130F' stroke-width='2.500'><circle cx='111' cy='79' r='8'/><circle cx='131' cy='79' r='8'/><path d='M119 79h4'/><path d='{$brow}'/></g><circle cx='111' cy='79' r='2.200' fill='#17130F'/><circle cx='131' cy='79' r='2.200' fill='#17130F'/><path d='M121 82l-3 8h5' stroke='#A5714F' stroke-width='2' fill='none'/><path d='{$mouth}' stroke='#7C3426' stroke-width='3' fill='none' stroke-linecap='round'/>"
        // the book and the torch
        . "<path d='M150 176h40v30h-40z' fill='#7C3426'/><path d='M154 180h32v22h-32z' fill='#F1EDE2'/><path d='M158 186h24M158 192h20' stroke='#A39E92' stroke-width='2'/><circle cx='152' cy='196' r='8' fill='#C99272'/><path d='M66 176h26v12H66z' fill='#6F6B62'/><path d='M66 172l-10-4v28l10-4z' fill='#A39E92'/><path d='M56 170L0 146v72l56-24z' fill='#F2CF6B' opacity='.16'/><circle cx='88' cy='186' r='8' fill='#C99272'/></svg>";
}

/** The cellar: what is in it, the meter by the hatch and its wheel, and a card on the step if one has come. */
function meter_cellar(int $barrels, bool $wire, bool $card, bool $hot = false): string
{
    $o = "<svg class='mt-cellarpic' viewBox='0 0 440 330' role='img' aria-label='A cellar with " . ($barrels === 0 ? 'nothing' : ($barrels === 1 ? 'one barrel' : "{$barrels} barrels")) . ' in it. The meter ' . ($wire ? 'is not turning' : 'is turning') . "'><rect width='440' height='330' fill='#1D1815'/>";
    for ($y = 14; $y < 250; $y += 26) {
        $o .= "<path d='M" . ($y % 52 === 14 ? 12 : 40) . " {$y}h36M" . ($y % 52 === 14 ? 120 : 176) . " {$y}h36M" . ($y % 52 === 14 ? 236 : 292) . " {$y}h36M" . ($y % 52 === 14 ? 352 : 392) . " {$y}h36' stroke='#2B2420' stroke-width='14'/>";
    }
    $o .= "<path d='M0 262h440v68H0z' fill='#120F0D'/>";
    // the hatch and its steps
    $o .= "<path d='M316 0h104v26H316z' fill='#5C3D20'/><path d='M326 26l-34 236h20l32-236zM400 26l34 236h-20l-30-236z' fill='#4A3B28'/><path d='M318 88h92M310 136h104M304 184h114M298 232h124' stroke='#6B5334' stroke-width='11'/>";
    // the bulb
    $o .= "<path d='M150 0v52' stroke='#0B0B0D' stroke-width='3'/><path d='M150 60L20 262h260z' fill='#F2CF6B' opacity='.07'/><circle cx='150' cy='62' r='10' fill='#F2CF6B'/><path d='M145 48h10v8h-10z' fill='#0B0B0D'/>";
    // the meter
    $o .= "<path d='M236 60V0M236 160v102' stroke='" . ($hot ? '#8A3A36' : '#3B3A3C') . "' stroke-width='6'/><rect x='198' y='58' width='78' height='104' rx='9' fill='#0E0D0C'/><rect x='203' y='63' width='68' height='94' rx='6' fill='#D9D2BD'/><path d='M203 74h68' stroke='#B8413B' stroke-width='9'/><rect x='211' y='86' width='52' height='16' rx='2' fill='#17171A'/><rect x='211' y='112' width='52' height='20' rx='3' fill='#17171A'/>"
        . "<g class='mt-wheel" . ($wire ? '' : ' small') . "' style='--t:" . round(max(1.4, 7 - $barrels * 0.7), 1) . "s'><ellipse cx='237' cy='122' rx='23' ry='4' fill='#D5D8DC'/><rect class='" . ($wire ? '' : 'mark') . "' x='215' y='119' width='7' height='5' fill='#B8413B'/></g>";
    if ($wire) {
        $o .= "<path d='M203 148h68' stroke='#A39E92' stroke-width='2'/><path d='M206 40q-26 34-14 84t8 82' fill='none' stroke='" . ($hot ? '#EF6A62' : '#4A5A42') . "' stroke-width='5'/>" . ($hot ? "<path d='M184 116q-10-12 0-22t0-22' fill='none' stroke='#6F6B62' stroke-width='3' opacity='.7'/>" : '');
    }
    // barrels on their racks, up to eight
    foreach ([[30, 226], [82, 226], [134, 226], [56, 182], [108, 182], [186, 226], [160, 182], [82, 138]] as $i => [$x, $y]) {
        if ($i >= $barrels) {
            break;
        }
        $o .= "<circle cx='{$x}' cy='{$y}' r='25' fill='#3A2714'/><circle cx='{$x}' cy='{$y}' r='21' fill='#7A5530'/><path d='M" . ($x - 19) . ' ' . ($y - 7) . 'h38M' . ($x - 20) . ' ' . ($y + 7) . "h40' stroke='#5C3D20' stroke-width='2'/><circle cx='{$x}' cy='" . ($y + 9) . "' r='3' fill='#17130F'/>";
    }
    if ($barrels === 0) {
        $o .= "<path d='M40 250h96v-8H40zM52 250v12M124 250v12' stroke='#4A3B28' stroke-width='6' fill='#4A3B28'/><circle cx='88' cy='232' r='7' fill='none' stroke='#A39E92' stroke-width='3'/>";
    }
    if ($card) {
        $o .= "<g transform='rotate(-7 356 282)'><path d='M318 262h76v42h-76z' fill='#E9E3CF'/><path d='M328 274h48M328 283h54M350 295h32' stroke='#31404F' stroke-width='2.500'/></g><path d='M356 262L330 26h52z' fill='#F1EDE2' opacity='.06'/>";
    }
    return $o . '</svg>';
}

/** A hill of houses by the railway, $out of them dark: the part of it that is lit is drawn lit. */
function meter_hill(bool $dark, int $seed): string
{
    $r = art_random($seed * 31 + 7);
    $o = "<svg class='mt-hill' viewBox='0 0 640 190' role='img' aria-label='" . ($dark ? 'A hill of houses by the railway with every window dark' : 'A hill of houses by the railway, lit') . "'><rect width='640' height='190' fill='#0C0E16'/>";
    foreach ([[40, 20], [86, 44], [132, 10]] as $row => [$y, $shift]) {
        for ($x = -$shift; $x < 640; $x += 46) {
            $h = 34 + $r(0, 10);
            $o .= "<path d='M{$x} " . ($y + 46) . 'v-' . $h . "l20-13 20 13v{$h}z' fill='" . ['#171A24', '#1D1F28', '#24232A'][$row] . "'/>";
            $lit = !$dark ? $r(0, 9) < 8 : false;
            $o .= "<path d='M" . ($x + 8) . ' ' . ($y + 46 - $h + 8) . "h9v10h-9zM" . ($x + 24) . ' ' . ($y + 46 - $h + 8) . "h9v10h-9z' fill='" . ($lit ? '#E3B53A' : '#0B0B0D') . "'/>";
        }
    }
    // the line, its posts, and a signal
    return $o . "<path d='M0 166h640v24H0z' fill='#17130F'/><path d='M0 174h640M0 184h640' stroke='#6F6B62' stroke-width='3'/><path d='M60 170V104h44M260 170V104h44M460 170V104h44' stroke='#3B3A3C' stroke-width='5' fill='none'/>" . ($dark ? "<path d='M0 112q80 9 160 0M330 112q90 9 170 0t140 0M160 112q12 20 8 40' " : "<path d='M0 112q80 9 160 0t160 0 160 0 160 0' ") . "stroke='#8C7A50' stroke-width='2.500' fill='none'/>"
        . "<path d='M584 170v-60' stroke='#3B3A3C' stroke-width='5'/><rect x='575' y='84' width='18' height='34' rx='5' fill='#0B0B0D'/><circle cx='584' cy='" . ($dark ? 93 : 109) . "' r='6' fill='" . ($dark ? '#EF6A62' : '#4CC38A') . "'/></svg>";
}

/** For the Big Blackout's page: whose windows are still lit, and whether theirs is. One query. */
function meter_windows(int $userid): string
{
    global $db;
    $n = (int)$db->value('SELECT COUNT(*) FROM `v4_meter` WHERE `battery` > 0 AND `signed` > 0 AND (`due` = 0 OR `due_at` > ?)', [time() - MCC_METER_GRACE], 0);
    $mine = meter_lit($userid);
    if ($n < 1) {
        return '';
    }
    return "<p class='bo-note'><b>" . ($mine ? 'Your window stays lit.' : ($n === 1 ? 'One window in the city stays lit.' : "{$n} windows in the city stay lit.")) . '</b> ' . ($mine ? 'There is a battery in the garage, and it is worth a can of oil to you' . ($n > 1 ? '. ' . ($n - 1) . ' more like it, if you stand on the hill' : '') . '.'
        : "There is a battery behind " . ($n === 1 ? 'it' : 'each of them') . ". <a href='meter.php?at=house'>So could yours</a>.") . '</p>';
}
