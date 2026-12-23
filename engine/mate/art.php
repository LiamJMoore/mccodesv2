<?php
declare(strict_types=1);

/**
 * LMCodes: the machines themselves, drawn. Six cases, and one face that goes on all of them in six moods.
 * The body takes its colour from --c, its dark side from --cd and its light from --cl, which the page sets: so one drawing does for every colour.
 */

/** Where the face goes on each case: [x of the middle, y of the eyes, half the space between them, size of an eye, y of the mouth, half its width]. */
const MATE_FACES = ['wireless' => [120, 98, 34, 19, 158, 34], 'tin' => [120, 112, 30, 15, 158, 26], 'telly' => [106, 104, 27, 14, 142, 24], 'kettle' => [116, 128, 27, 15, 168, 22], 'meter' => [120, 92, 37, 26, 152, 24], 'toaster' => [120, 118, 33, 17, 160, 28]];

function mate_vars(string $colour): string
{
    [, $c] = MCC_MATE_COLOURS[$colour] ?? reset(MCC_MATE_COLOURS);
    $mix = function (string $hex, int $to, float $by): string {
        $o = '#';
        for ($i = 0; $i < 3; $i++) {
            $v = (int)hexdec(substr($hex, 1 + 2 * $i, 2));
            $o .= sprintf('%02X', (int)round($v + ($to - $v) * $by));
        }
        return $o;
    };
    return "--c:{$c};--cd:" . $mix($c, 12, .42) . ';--cl:' . $mix($c, 255, .28);
}

/** Eyes and mouth. The whites are lamps behind glass; a lid comes down over them for a mood. */
function mate_mood(string $shell, string $mood): string
{
    [$x, $y, $gap, $r, $my, $w] = MATE_FACES[$shell];
    $glow = $shell === 'telly';
    $white = $glow ? '#BFE3D0' : '#F2E3B6';
    [$dx, $dy, $lid, $tilt] = ['calm' => [0, 0, .18, 0], 'pleased' => [0, -.1, 0, 0], 'cross' => [0, .12, .42, 16], 'thinking' => [.36, -.34, .1, 0], 'sorry' => [0, .3, .3, -14], 'smug' => [.3, .05, .46, 0]][$mood] ?? [0, 0, .18, 0];
    $o = "<g class='mt-eyes'>";
    foreach ([-1, 1] as $s) {
        $ex = $x + $s * $gap;
        $o .= "<circle cx='{$ex}' cy='{$y}' r='" . ($r + 4) . "' fill='#15161B'/><circle cx='{$ex}' cy='{$y}' r='{$r}' fill='{$white}'/>"
            . "<g class='mt-pupil'><circle cx='" . round($ex + $dx * $r, 1) . "' cy='" . round($y + $dy * $r, 1) . "' r='" . round($r * .42, 1) . "' fill='#1B1A1F'/><circle cx='" . round($ex + $dx * $r + $r * .14, 1) . "' cy='" . round($y + $dy * $r - $r * .16, 1) . "' r='" . round($r * .12, 1) . "' fill='#FFF'/></g>";
        if ($mood === 'pleased') {                                  // pushed up from below, as a smile does
$half = round($r * .87, 1);
            $o .= "<path d='M" . ($ex - $half) . ' ' . ($y + $r * .5) . 'Q' . $ex . ' ' . ($y + $r * .05) . ' ' . ($ex + $half) . ' ' . ($y + $r * .5) . "A{$r} {$r} 0 0 1 " . ($ex - $half) . ' ' . ($y + $r * .5) . "z' fill='#2A2A31' stroke='#2A2A31'/>";
        } elseif ($lid > 0) {
            // the part of the glass above a line across it, turned for a frown or the other thing
            $k = $r * (2 * $lid - 1);
            $half = round(sqrt($r * $r - $k * $k), 1);
            $o .= '<path d="M' . ($ex - $half) . ' ' . round($y + $k, 1) . "A{$r} {$r} 0 " . ($k > 0 ? 1 : 0) . ' 1 ' . ($ex + $half) . ' ' . round($y + $k, 1) . "z\" fill='#2A2A31' stroke='#2A2A31' transform='rotate(" . $tilt * $s . " {$ex} {$y})'/>";
        }
    }
    $o .= '</g>';
    $l = $x - $w;
    $rr = $x + $w;
    $d = ['calm' => "M{$l} {$my}h" . 2 * $w, 'pleased' => "M{$l} " . ($my - 5) . "Q{$x} " . ($my + 18) . " {$rr} " . ($my - 5), 'cross' => "M{$l} " . ($my + 5) . 'l' . $w / 2 . ' -7 ' . $w / 2 . ' 6 ' . $w / 2 . ' -6 ' . $w / 2 . ' 7', 'thinking' => 'M' . ($l + $w * .5) . " {$my}q" . $w * .4 . ' -6 ' . $w * .8 . ' 1',
        'sorry' => "M{$l} " . ($my + 7) . "Q{$x} " . ($my - 9) . " {$rr} " . ($my + 7), 'smug' => "M{$l} " . ($my + 1) . "Q{$x} " . ($my + 5) . " {$rr} " . ($my - 9)][$mood] ?? "M{$l} {$my}h" . 2 * $w;
    return $o . "<rect x='" . ($l - 10) . "' y='" . ($my - 15) . "' width='" . (2 * $w + 20) . "' height='30' rx='8' fill='#15161B'/><path class='mt-mouth' d='{$d}' fill='none' stroke='{$white}' stroke-width='4.5' stroke-linecap='round' stroke-linejoin='round'/>";
}

/** A machine: which case, in which mood. $class and $title go on the svg; without a title it is only a picture. */
function mate_draw(string $shell, string $mood = 'calm', string $class = '', string $title = ''): string
{
    $shell = isset(MCC_MATE_SHELLS[$shell]) ? $shell : 'wireless';
    $wire = "stroke='#8B8F9A' stroke-width='4' fill='none' stroke-linecap='round'";
    $body = match ($shell) {
        // an arched cabinet, cloth behind slats, two dials
        'wireless' => "<path d='M36 214V104a84 84 0 0 1 168 0v110z' fill='var(--c)'/><path d='M184 48a84 84 0 0 1 20 56v110h-22z' fill='var(--cd)'/><path d='M36 214V104a84 84 0 0 1 60-80' fill='none' stroke='var(--cl)' stroke-width='4'/>"
            . "<path d='M60 192h120M60 201h120' stroke='var(--cd)' stroke-width='4'/><path d='M120 30l9 20h-18zM100 38l3 14M140 38l-3 14' fill='var(--cd)' stroke='var(--cd)' stroke-width='4'/><path d='M44 214h36v10H44zM160 214h36v10h-36z' fill='#15161B'/><circle cx='64' cy='158' r='9' fill='var(--cd)'/><circle cx='176' cy='158' r='9' fill='#15161B'/><path d='M64 158l5-5M176 158l-5-5' stroke='var(--cl)' stroke-width='3'/>",
        // a biscuit tin with a dent, a lid, and a length of wire for an aerial
        'tin' => "<path d='M150 60c4-30 26-22 22-44' {$wire}/><circle cx='172' cy='14' r='6' fill='#D9A441'/><path d='M44 78h152v128a10 10 0 0 1-10 10H54a10 10 0 0 1-10-10z' fill='var(--c)'/><path d='M176 78h20v128a10 10 0 0 1-10 10h-10z' fill='var(--cd)'/><rect x='36' y='56' width='168' height='28' rx='7' fill='var(--cl)'/><path d='M36 76h168v2a7 7 0 0 1-7 7H43a7 7 0 0 1-7-7z' fill='var(--cd)'/>"
            . "<path d='M58 190h104' stroke='var(--cl)' stroke-width='3' stroke-dasharray='2 9' stroke-linecap='round'/><path d='M58 200h104' stroke='var(--cl)' stroke-width='3' stroke-dasharray='2 9' stroke-dashoffset='5' stroke-linecap='round'/><path d='M44 150q9 8 0 20' fill='var(--cd)'/><circle cx='56' cy='70' r='3' fill='var(--cd)'/><circle cx='184' cy='70' r='3' fill='var(--cd)'/>",
        // a television on legs. The face is on the screen
        'telly' => "<path d='M96 46L70 12M130 46l30-36' {$wire}/><circle cx='70' cy='12' r='5' fill='#8B8F9A'/><circle cx='160' cy='10' r='5' fill='#8B8F9A'/><path d='M66 206l-12 22M174 206l12 22' stroke='#5B4632' stroke-width='8' stroke-linecap='round'/><rect x='28' y='46' width='184' height='162' rx='14' fill='var(--c)'/><path d='M176 46h22a14 14 0 0 1 14 14v134a14 14 0 0 1-14 14h-22z' fill='var(--cd)'/>"
            . "<path d='M46 80q0-16 16-16h88q16 0 16 16v92q0 16-16 16H62q-16 0-16-16z' fill='#15161B'/><path d='M56 84q0-10 10-10h46l-56 70z' fill='#FFF' opacity='.06'/><circle cx='192' cy='82' r='10' fill='#15161B'/><path d='M192 82l6-6' stroke='var(--cl)' stroke-width='3'/><circle cx='192' cy='112' r='10' fill='#15161B'/><path d='M192 112v-8' stroke='var(--cl)' stroke-width='3'/><path d='M184 146h16M184 156h16M184 166h16M184 176h16' stroke='#15161B' stroke-width='4' stroke-linecap='round'/>",
        // a kettle that boils when it is cross
        'kettle' => ($mood === 'cross' ? "<path class='mt-steam' d='M214 92q10-12 0-24t4-26M226 98q9-10 2-20t4-20' stroke='#8B8F9A' stroke-width='4' fill='none' stroke-linecap='round'/>" : '') . "<path d='M66 78C60 14 172 14 166 78' stroke='#2A2A31' stroke-width='13' fill='none' stroke-linecap='round'/><path d='M178 168l34-58 16 6-34 78z' fill='var(--cd)'/><path d='M52 100q2-24 28-26h72q26 2 28 26l12 98q2 16-14 16H54q-16 0-14-16z' fill='var(--c)'/><path d='M160 76q18 4 20 24l12 98q2 16-14 16h-20q16 0 14-18z' fill='var(--cd)'/>"
            . "<path d='M56 104q2-16 18-18' stroke='var(--cl)' stroke-width='5' fill='none' stroke-linecap='round'/><path d='M82 74q34-16 68 0z' fill='var(--cl)'/><circle cx='116' cy='60' r='8' fill='#2A2A31'/><path d='M46 214h140v8H46z' fill='#15161B'/>",
        // a gas meter: two dials that turn, and a slot
        'meter' => "<path d='M74 44V14h-26M166 44V14h26' stroke='#8B8F9A' stroke-width='12' fill='none'/><rect x='40' y='40' width='160' height='172' rx='10' fill='var(--c)'/><path d='M182 40h8a10 10 0 0 1 10 10v152a10 10 0 0 1-10 10h-8z' fill='var(--cd)'/><path d='M50 50h124' stroke='var(--cl)' stroke-width='4' stroke-linecap='round'/><rect x='82' y='180' width='76' height='20' rx='3' fill='#15161B'/>"
            . "<path d='M97 183v14M112 183v14M127 183v14M142 183v14' stroke='var(--cd)' stroke-width='2'/><path d='M89 187v6M104 187h4v6M119 187v6M134 187h4v6M150 187v6' stroke='#F2E3B6' stroke-width='2.5' fill='none'/><circle cx='54' cy='198' r='4' fill='var(--cd)'/><circle cx='186' cy='198' r='4' fill='#15161B'/><circle cx='54' cy='62' r='4' fill='var(--cd)'/>",
        // a toaster. Something comes up when it is pleased
        default => "<path d='M74 " . ($mood === 'pleased' ? 34 : 58) . "q0-12 12-12h22q12 0 12 12v50H74zM124 " . ($mood === 'pleased' ? 42 : 62) . "q0-12 12-12h20q12 0 12 12v44h-44z' fill='#B9803F'/><path d='M81 " . ($mood === 'pleased' ? 36 : 60) . "q0-7 7-7h18q7 0 7 7v44H81zM131 " . ($mood === 'pleased' ? 44 : 64) . "q0-7 7-7h16q7 0 7 7v40h-30z' fill='#E0B878'/>"
            . "<path d='M30 124q0-46 46-46h88q46 0 46 46v78a10 10 0 0 1-10 10H40a10 10 0 0 1-10-10z' fill='var(--c)'/><path d='M176 79q34 6 34 45v78a10 10 0 0 1-10 10h-24z' fill='var(--cd)'/><path d='M40 122q2-32 36-33' stroke='var(--cl)' stroke-width='5' fill='none' stroke-linecap='round'/><path d='M70 82h52M130 82h42' stroke='#15161B' stroke-width='6' stroke-linecap='round'/><rect x='206' y='128' width='16' height='10' rx='3' fill='#2A2A31'/><path d='M44 212h28v9H44zM168 212h28v9h-28z' fill='#15161B'/><path d='M44 192h122' stroke='var(--cl)' stroke-width='3'/>",
    };
    return "<svg viewBox='0 0 240 232' class='mt-art m-{$mood}" . ($class !== '' ? ' ' . $class : '') . "'" . ($title === '' ? " aria-hidden='true'" : " role='img' aria-label='" . e($title) . "'") . ">{$body}" . mate_mood($shell, $mood) . '</svg>';
}
