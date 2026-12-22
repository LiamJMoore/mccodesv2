<?php
declare(strict_types=1);

/**
 * The drawing at the head of each chapter: flat shapes, one lamp. 1000 by 340, cropped at the sides on a phone, so
 * what matters stands between 280 and 720.
 */
function story_picture(int|string $n): string
{
    // somebody in a long coat, standing with their feet at ($x, $y), $s times life size; $hat: brim, cap or none
    $man = function (int $x, int $y, float $s = 1, string $hat = 'brim', string $fill = '#08080B'): string {
        $top = ['brim' => 'M-21 -138q21 -7 42 0l-1 4q-20 -5 -40 0zM-13 -138l2 -15q11 -5 14 0q7 -4 9 2l1 13z', 'cap' => 'M-13 -136q0 -14 13 -14t13 11l8 3v3z', 'none' => 'M-11 -132q-2 -17 11 -17t11 17z'][$hat];
        return "<g transform='translate({$x} {$y}) scale({$s})' fill='{$fill}'><path d='M-11 -128a11 13 0 1 0 22 0a11 13 0 1 0 -22 0M-24 -92q4 -20 24 -20t24 20l7 62h-9l3 30h-20l-5 -28l-5 28h-20l3 -30h-9z'/><path d='{$top}'/></g>";
    };
    $r = art_random(is_int($n) ? $n * 13 + 3 : crc32($n) % 997);
    $gold = '#E3B53A';
    $sky = fn (string $c): string => "<rect width='1000' height='340' fill='{$c}'/>";
    $roofs = function (int $base, int $lo, int $hi, string $fill) use ($r): string {
        $d = '';
        for ($x = 0; $x < 1000; $x += $w) {
            $w = $r(40, 96);
            $d .= "M{$x} {$base}V" . ($base - $r($lo, $hi)) . "h{$w}V{$base}z";
        }
        return "<path fill='{$fill}' d='{$d}'/>";
    };
    $rain = function (int $many) use ($r): string {
        $d = '';
        for ($i = 0; $i < $many; $i++) {
            $d .= 'M' . $r(0, 1020) . ' ' . $r(-10, 320) . 'l-7 24';
        }
        return "<path d='{$d}' stroke='#9FB4C4' stroke-width='1.6' opacity='.3'/>";
    };
    $o = '';
    switch ($n) {
        case 1:                                                                // the train going, one passenger, one lamp
            $o = $sky('#12141D') . $roofs(210, 40, 130, '#1B1E2A') . "<path fill='#0D0E14' d='M0 118h430q70 0 96 50l22 58H0z'/><path fill='{$gold}' opacity='.9' d='M30 142h58v36H30zM112 142h58v36h-58zM194 142h58v36h-58zM276 142h58v36h-58zM358 142h58v36h-58z'/><circle cx='532' cy='204' r='6' fill='#E5484D'/><rect y='226' width='1000' height='8' fill='#2A2B33'/>"
                . "<path fill='#1C1B20' d='M0 250h1000v90H0z'/><path fill='#6B5A2A' opacity='.5' d='M0 250h1000v5H0z'/><path fill='{$gold}' opacity='.16' d='M690 78L560 318h270z'/><ellipse cx='694' cy='318' rx='140' ry='14' fill='{$gold}' opacity='.22'/><path d='M690 340V66h-34' fill='none' stroke='#050507' stroke-width='9'/><path fill='#050507' d='M640 62h32l10 16h-52z'/><ellipse cx='656' cy='80' rx='15' ry='6' fill='#FFE9A8'/>"
                . $man(626, 316, 1.3) . "<path fill='#08080B' d='M650 282h42v32h-42zM662 282v-9h18v9h-5v-5h-8v5z'/>";
            break;
        case 2:                                                                // a bag, a window, somebody small hitting it
            $o = $sky('#1C1A1D') . "<path fill='#25222A' d='M0 0h1000v24H0zM0 270h1000v70H0z'/><path fill='#8FA3A8' d='M560 46h190v128H560z'/><path fill='{$gold}' opacity='.13' d='M560 46h190l-190 294H190z'/><path stroke='#1C1A1D' stroke-width='9' d='M623 46v128M687 46v128M560 110h190'/>"
                . "<path stroke='#0A0A0D' stroke-width='6' d='M452 0v66M438 66h28'/><path fill='#7E2F2A' d='M416 72q36 -12 72 0v172q-36 14 -72 0z'/><path fill='#5E211E' d='M462 67q14 1 26 5v172q-12 5 -26 6z'/><path stroke='#E8DCC0' stroke-width='5' d='M416 112q36 9 72 0'/>"
                . $man(590, 312, 1.15, 'none') . "<path stroke='#08080B' stroke-width='17' stroke-linecap='round' d='M570 200l-54 -14M574 212l-34 14'/><circle cx='506' cy='184' r='15' fill='#B8413B'/><circle cx='534' cy='228' r='14' fill='#B8413B'/>" . $man(318, 316, 1.3)
                . "<path stroke='#08080B' stroke-width='17' stroke-linecap='round' d='M340 200l70 -22'/><path d='M0 232h230M0 256h230M770 232h230M770 256h230' stroke='#4A3E2A' stroke-width='5'/>";
            break;
        case 3:                                                                // your room, your chair, somebody in it
            $o = $sky('#191A20') . "<path fill='#101116' d='M0 286h1000v54H0z'/><path fill='#2B3242' d='M150 50h150v140H150z'/><path stroke='#0C0D11' stroke-width='8' d='M225 50v140M150 120h150M150 50h150v140H150z' fill='none'/><path fill='{$gold}' opacity='.17' d='M604 92L430 290h380z'/><path stroke='#08080B' stroke-width='4' d='M604 0v66'/><path fill='#B98A22' d='M574 92l16 -28h28l16 28z'/><ellipse cx='604' cy='93' rx='20' ry='6' fill='#FFE9A8'/>"
                . "<path fill='#3A2A20' d='M536 158h20v152h-14v-54h-6zM536 236h96v18h-14v56h-14v-56h-68z'/><path fill='#0A0A0D' d='M556 172q4 -18 26 -18t24 20l4 60h32l10 76h-20l-8 -52h-68z'/><circle cx='582' cy='136' r='15' fill='#C79A73'/><path fill='#3D3120' d='M565 133q0 -17 17 -17t18 13l12 5v4q-24 -7 -47 -5z'/><path d='M592 134l4 12' stroke='#7A2A22' stroke-width='2'/>"
                . "<path fill='#EFE7D3' transform='rotate(-8 640 220)' d='M620 196h38v46h-38z'/><path stroke='#7C7464' stroke-width='2' transform='rotate(-8 640 220)' d='M626 206h26M626 214h26M626 222h18M626 230h24'/><path fill='#08080B' d='M330 340V64h112v276h-14V78h-84v262z'/>" . $man(386, 340, 1.35, 'none');
            break;
        case 4:                                                                // walls close in; a big coat in the gap
            $o = $sky('#23252F') . "<path fill='#5B4A24' d='M420 0h170l40 340H380z'/><ellipse cx='505' cy='60' rx='100' ry='70' fill='{$gold}' opacity='.35'/><path fill='#12131A' d='M0 0h420l-40 340H0z'/><path fill='#0B0C11' d='M590 0h410v340H630z'/><path stroke='#1D1F29' stroke-width='3' d='M0 60h412M0 120h404M0 180h396M0 240h390M0 300h384M90 0v60M250 0v60M170 60v60M330 60v60M90 120v60M260 120v60M180 180v60M340 180v60M100 240v60M270 240v60'/>"
                . "<path stroke='#050507' stroke-width='8' fill='none' d='M716 340V74h-44'/><path fill='#050507' d='M650 72h34l8 14h-50z'/><path stroke='#6F6B62' stroke-width='2' d='M660 88l-4 9M668 88l3 12M677 88l-1 8'/><path fill='#08080B' opacity='.55' d='M476 322l58 0L640 340H360z'/>" . $man(506, 326, 1.75) . $man(306, 340, 1.5, 'none', '#050507')
                . "<path fill='#1D1F29' d='M812 236h84v104h-84z'/><path fill='#2B2D39' d='M806 226h96v12h-96z'/>";
            break;
        case 5:                                                                // white cloth, two chairs, an envelope
            $o = $sky('#241518') . "<path fill='#31191C' d='M0 0h1000v230H0z'/><path stroke='#3F2226' stroke-width='14' d='M70 0v230M210 0v230M790 0v230M930 0v230'/><path fill='{$gold}' opacity='.14' d='M500 56L210 300h580z'/><path stroke='#0C0A0A' stroke-width='4' d='M500 0v30'/><path fill='#8E6A1D' d='M440 58q60 -46 120 0z'/><path fill='#FFE9A8' d='M452 58h96v7h-96z'/>"
                . "<path fill='#0C0A0B' d='M640 252q-6 -92 44 -104q50 6 58 104zM258 260q-2 -84 46 -96q48 8 52 96z'/><circle cx='686' cy='124' r='21' fill='#C79A73'/><path fill='#57442F' d='M650 116q36 -12 72 0q-36 9 -72 0zM666 113l3 -24q16 -8 34 0l3 24z'/><path fill='#8C8880' d='M674 132q12 -6 24 0q-12 4 -24 0z'/><circle cx='306' cy='140' r='19' fill='#0C0A0B'/>"
                . "<path fill='#E9E0CC' d='M210 236q290 -30 580 0l-26 104H236z'/><path fill='#CFC4AB' d='M210 236q290 26 580 0l-4 16q-286 26 -572 0z'/><ellipse cx='628' cy='238' rx='46' ry='9' fill='#FFF9EA'/><path fill='#C9A24B' d='M428 226h86l10 22h-92z'/><path d='M430 228l44 13l38 -13' stroke='#8E6A1D' stroke-width='2' fill='none'/><path stroke='#C79A73' stroke-width='6' stroke-linecap='round' d='M546 236l-34 -2M548 242l-36 0'/><path stroke='#0C0A0B' stroke-width='20' stroke-linecap='round' d='M648 212l-92 26'/><path fill='#7E2F2A' d='M366 206h18l-3 16h-3v14h8v3h-22v-3h8v-14h-3z'/>";
            break;
        case 6:                                                                // the vault
            $o = $sky('#1B1D22') . "<path fill='#262931' d='M0 0h1000v44H0zM0 296h1000v44H0z'/><path fill='#30343E' d='M60 44h64v252H60zM196 44h64v252h-64zM740 44h64v252h-64zM876 44h64v252h-64z'/><path fill='#3C414D' d='M52 44h80v12H52zM188 44h80v12h-80zM732 44h80v12h-80zM868 44h80v12h-80zM52 284h80v12H52zM188 284h80v12h-80zM732 284h80v12h-80zM868 284h80v12h-80z'/>"
                . "<circle cx='500' cy='170' r='124' fill='#0C0D11'/><circle cx='500' cy='170' r='112' fill='#6A6E78'/><circle cx='500' cy='170' r='92' fill='#4B4F5A'/><circle cx='500' cy='170' r='101' fill='none' stroke='#2C2F37' stroke-width='9' stroke-dasharray='6 20.4'/><path stroke='{$gold}' stroke-width='11' stroke-linecap='round' d='M500 112v116M442 170h116M459 129l82 82M541 129l-82 82'/><circle cx='500' cy='170' r='26' fill='{$gold}'/><circle cx='500' cy='170' r='11' fill='#4B4F5A'/>" . $man(676, 330, 1.3) . $man(344, 330, 1.22, 'none', '#111218');
            break;
        case 7:                                                                // rows of desks, one light left on
            $o = $sky('#16201D') . "<path fill='#0F1614' d='M0 276h1000v64H0z'/><path fill='#5C4526' d='M262 34h476v166H262z'/><path fill='#1E3A32' d='M274 46h452v142H274z'/><path stroke='#C9D6CC' stroke-width='3' fill='none' opacity='.85' d='M306 160V76M306 160h150M320 146l30 -20l28 10l30 -34l34 -16M500 78h92M500 98h62M500 118h84M500 138h48M500 158h92M632 78h52M632 98h38M632 118h52M632 138h30'/><path stroke='{$gold}' stroke-width='4' fill='none' d='M624 150h70v18h-70z'/>"
                . "<path fill='{$gold}' opacity='.15' d='M500 20L330 300h340z'/><path fill='#0A0D0C' d='M462 6h76l14 16h-104z'/><path fill='#FFE9A8' d='M456 22h88v5h-88z'/>" . $man(790, 316, 1.4) . "<path fill='#3A2C1A' d='M90 262h170v14H90zM104 276h12v64h-12zM234 276h12v64h-12zM400 268h200v16H400zM418 284h14v56h-14zM568 284h14v56h-14z'/><path fill='#EFE7D3' d='M462 262l40 -6l40 6v5l-40 -4l-40 4z'/><path fill='#070A09' d='M462 340q-8 -48 38 -52q46 4 38 52z'/><circle cx='500' cy='270' r='0' fill='#070A09'/>";
            break;
        case 8:                                                                // the line out of town
            $o = $sky('#141C2B') . "<circle cx='662' cy='92' r='40' fill='#E9E3CF'/><circle cx='678' cy='84' r='36' fill='#141C2B'/>" . $roofs(206, 14, 60, '#1E2A3E') . "<path fill='#0C1119' d='M0 200q240 -22 500 0t500 0v140H0z'/><path fill='#1B222E' d='M494 202h12l210 138H284z'/><path stroke='#8D98A8' stroke-width='4' fill='none' d='M497 203L340 340M503 203L660 340'/><path stroke='#5B4A35' stroke-width='6' d='M480 218h40M466 230h68M446 248h108M418 272h164M380 306h240'/>"
                . "<path stroke='#05070A' stroke-width='7' d='M250 330V110M214 128h72M356 262V148M334 158h44M412 226v-52M400 180h24M750 330V110M714 128h72M644 262V148M622 158h44M588 226v-52M576 180h24'/><path stroke='#05070A' stroke-width='2' fill='none' d='M0 92q120 44 218 34q80 42 118 30q40 26 66 24M1000 92q-120 44 -218 34q-80 42 -118 30q-40 26 -66 24'/><path fill='{$gold}' d='M494 186h12v12h-12z'/><circle cx='500' cy='192' r='30' fill='{$gold}' opacity='.25'/><circle cx='500' cy='192' r='62' fill='{$gold}' opacity='.1'/>";
            break;
        case 9:                                                                // five of them and a pair of headlamps
            $o = $sky('#1D1B22') . "<path fill='#2A2731' d='M140 0h720v262H140z'/><path stroke='#1D1B22' stroke-width='4' d='M140 36h720M140 78h720M140 120h720M140 162h720M140 204h720M140 246h720'/><path fill='#0F0E12' d='M0 262h1000v78H0z'/><circle cx='398' cy='216' r='82' fill='{$gold}' opacity='.2'/><circle cx='602' cy='216' r='82' fill='{$gold}' opacity='.2'/><path fill='#0A0A0D' d='M330 260q4 -74 40 -84l26 -48h208l26 48q36 10 40 84z'/><path fill='#3B4250' d='M412 138h176l18 38H394z'/><circle cx='398' cy='216' r='21' fill='#FFE9A8'/><circle cx='602' cy='216' r='21' fill='#FFE9A8'/><path stroke='#4A4B55' stroke-width='4' d='M446 204h108M446 216h108M446 228h108'/>"
                . $man(238, 336, 1.36, 'none') . $man(328, 340, 1.3, 'cap') . $man(500, 340, 1.5) . $man(672, 340, 1.24, 'none') . $man(764, 336, 1.4);
            break;
        case 10:                                                               // the harbour office, one window lit, rain
            $o = $sky('#131922') . "<path fill='#1B2430' d='M0 150h210v100H0zM790 130h210v120H790z'/><path stroke='#0A0E14' stroke-width='9' fill='none' d='M838 252V70M880 252V70M730 70h210M838 70l21 -46l21 46M859 24L738 70M756 70v70'/><path fill='#0A0E14' d='M744 138h24v20h-24z'/><path fill='#2A313C' d='M372 60h270v204H372z'/><path fill='#1C222B' d='M360 50h294v14H360zM480 20h54v32h-54z'/><path fill='#141A22' d='M396 86h36v46h-36zM456 86h36v46h-36zM578 86h36v46h-36zM396 158h36v46h-36zM456 158h36v46h-36zM518 158h36v46h-36zM578 158h36v46h-36zM486 218h44v46h-44z'/><path fill='{$gold}' d='M518 86h36v46h-36z'/><path fill='{$gold}' opacity='.14' d='M518 132h36l110 208H400z'/><path fill='#08080B' d='M530 132v-22q0 -10 8 -10t8 10v22z'/>"
                . "<path fill='#0B1016' d='M0 262h1000v78H0z'/><path stroke='{$gold}' stroke-width='4' opacity='.5' d='M506 284h62M520 298h40M498 314h76'/><path fill='#06080B' d='M180 340v-46q0 -20 20 -20h92l34 34h20q12 0 12 14v18z'/><path fill='#3B4250' d='M262 282h26l22 24h-48z'/><circle cx='352' cy='322' r='7' fill='#FFE9A8'/>" . $man(420, 336, 1.12, 'cap') . $rain(130);
            break;
        default:                                                               // morning, whichever way it went
            $o = $sky('#E0A070') . "<path fill='#EBC08C' d='M0 150h1000v110H0z'/><circle cx='620' cy='196' r='54' fill='#FFE2B8'/>" . $roofs(270, 40, 130, '#8A5A52') . $roofs(300, 16, 84, '#3A2A35') . "<path fill='#17131A' d='M0 284h1000v56H0z'/><path stroke='#17131A' stroke-width='6' d='M0 262h1000M60 262v30M180 262v30M300 262v30M420 262v30M540 262v30M660 262v30M780 262v30M900 262v30'/>" . $man(430, 330, 1.45)
                . ($n === 'burn' ? "<path fill='none' stroke='#fff' stroke-opacity='.35' stroke-width='16' stroke-linecap='round' d='M720 240q30 -30 6 -62t26 -66t10 -60'/>" : ($n === 'give' ? $man(520, 330, 1.4, 'brim', '#241C26') : "<path fill='#17131A' d='M452 268h56v44h-56z'/><path stroke='{$gold}' stroke-width='3' d='M458 280h44M458 290h44'/>"));
    }
    return "<svg viewBox='0 0 1000 340' preserveAspectRatio='xMidYMid slice' aria-hidden='true'>{$o}</svg>";
}
