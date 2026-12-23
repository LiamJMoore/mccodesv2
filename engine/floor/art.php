<?php
declare(strict_types=1);

/**
 * LMCodes: what is drawn on the casino floor. The reel symbols, the cabinets, the wheel, and the tables on the front page.
 * Loaded by the pages that draw (casino.php, slotsmachine.php, roulette.php), not on every page.
 */

/** The reel symbols, 64 by 64, on cream enamel. Ink 1B1812. */
const MCC_FLOOR_PICTURES = [
    'tram' => "<path d='M22 9l10-6 10 6' fill='none' stroke='#1B1812' stroke-width='3'/><rect x='10' y='10' width='44' height='41' rx='7' fill='#A2352F' stroke='#1B1812' stroke-width='3'/><path d='M12 33h40' stroke='#E9DDBE' stroke-width='4'/><path d='M16 17h14v13H16zM34 17h14v13H34z' fill='#F0C95A' stroke='#1B1812' stroke-width='2.5'/><circle cx='32' cy='42' r='5.5' fill='#FFF3C9' stroke='#1B1812' stroke-width='2.5'/><path d='M15 51v6h8v-6M41 51v6h8v-6' fill='#1B1812'/><path d='M5 60h54' stroke='#1B1812' stroke-width='3'/>",
    'bell' => "<path d='M32 6v6' stroke='#1B1812' stroke-width='5' stroke-linecap='round'/><path d='M14 46c5-5 5-10 5-17 0-10 5-17 13-17s13 7 13 17c0 7 0 12 5 17z' fill='#D9A232' stroke='#1B1812' stroke-width='3' stroke-linejoin='round'/><path d='M25 20c-2 5-1 12-2 19' fill='none' stroke='#FBE3A0' stroke-width='4' stroke-linecap='round'/><path d='M9 46h46v5H9z' fill='#B27F1D' stroke='#1B1812' stroke-width='3' stroke-linejoin='round'/><circle cx='32' cy='56' r='4.5' fill='#1B1812'/>",
    'lamp' => "<path d='M32 60V31' stroke='#1B1812' stroke-width='5'/><path d='M22 60h20' stroke='#1B1812' stroke-width='5' stroke-linecap='round'/><path d='M20 12h24l-5 21H25z' fill='#F0C95A' stroke='#1B1812' stroke-width='3' stroke-linejoin='round'/><path d='M17 12L32 4l15 8z' fill='#2C6A62' stroke='#1B1812' stroke-width='3' stroke-linejoin='round'/><path d='M32 13v19' stroke='#1B1812' stroke-width='2'/><path d='M10 20l-5-2M10 28l-5 2M54 20l5-2M54 28l5 2' stroke='#D9A232' stroke-width='3' stroke-linecap='round'/>",
    'ticket' => "<g transform='rotate(-14 32 32)'><path d='M6 19h52v9a5 5 0 000 9v9H6v-9a5 5 0 000-9z' fill='#E7A98F' stroke='#1B1812' stroke-width='3' stroke-linejoin='round'/><path d='M43 20v25' stroke='#1B1812' stroke-width='2' stroke-dasharray='3 3'/><path d='M14 27h21M14 33h21M14 39h13' stroke='#8C2F28' stroke-width='3'/><circle cx='50' cy='32.5' r='3' fill='#1B1812'/></g>",
    'rain' => "<path d='M6 53c7-5 45-5 52 0-7 6-45 6-52 0z' fill='#7E96A3' stroke='#5E7480' stroke-width='2'/><path d='M22 53c3-2 17-2 20 0' fill='none' stroke='#C8D5DB' stroke-width='2'/><path d='M18 8l-5 13M34 6l-5 13M50 8l-5 13M26 26l-5 13M42 26l-5 13' stroke='#8FA5B0' stroke-width='3.5' stroke-linecap='round'/>",
    'hat' => "<path d='M16 40c0-17 3-28 10-28 3 0 4 3 7 3s4-3 7-3c6 0 9 11 9 28z' fill='#5B4A3A' stroke='#1B1812' stroke-width='3' stroke-linejoin='round'/><path d='M15 33h35v8H15z' fill='#1B1812'/><path d='M3 41c14 6 45 6 58 0-4 11-14 14-29 14S7 52 3 41z' fill='#6E5A46' stroke='#1B1812' stroke-width='3' stroke-linejoin='round'/><path d='M43 33l6-9 3 10z' fill='#A2352F' stroke='#1B1812' stroke-width='2'/>",
    'gloves' => "<path d='M37 58V42l-8-11c-2-4 3-7 6-4l5 6V13c0-5 6-5 6 0v-3c0-5 6-5 6 0v5c0-4 6-4 6 0v26l-3 7v10z' fill='#3A3630' stroke='#1B1812' stroke-width='2.5' stroke-linejoin='round' transform='translate(-1 2)'/><path d='M27 58V42l8-11c2-4-3-7-6-4l-5 6V13c0-5-6-5-6 0v-3c0-5-6-5-6 0v5c0-4-6-4-6 0v26l3 7v10z' fill='#8A6A43' stroke='#1B1812' stroke-width='2.5' stroke-linejoin='round'/><path d='M9 50h18' stroke='#1B1812' stroke-width='2.5'/><path d='M12 19v13M18 17v15' stroke='#5E462A' stroke-width='2'/>",
    'key' => "<g transform='rotate(38 32 32)'><circle cx='32' cy='15' r='11' fill='#D9A232' stroke='#1B1812' stroke-width='3'/><circle cx='32' cy='15' r='4.5' fill='#EDE5D0' stroke='#1B1812' stroke-width='2.5'/><path d='M29 26h6v34h-6z' fill='#D9A232' stroke='#1B1812' stroke-width='2.5'/><path d='M35 44h9v6h-5v4h5v6h-9z' fill='#D9A232' stroke='#1B1812' stroke-width='2.5' stroke-linejoin='round'/></g>",
    'watch' => "<path d='M32 12V6M27 5h10' stroke='#1B1812' stroke-width='4' stroke-linecap='round'/><circle cx='32' cy='36' r='22' fill='#8E9AA1' stroke='#1B1812' stroke-width='3'/><circle cx='32' cy='36' r='16' fill='#FBF6E6' stroke='#1B1812' stroke-width='2'/><path d='M32 23v3M32 46v3M19 36h3M42 36h3' stroke='#1B1812' stroke-width='2.5'/><path d='M32 26v10l7 6' fill='none' stroke='#A2352F' stroke-width='3.5' stroke-linecap='round' stroke-linejoin='round'/>",
    'match' => "<path d='M17 28V11M26 28V8M35 28V10M44 28V8' stroke='#C9A56B' stroke-width='5'/><path d='M17 12V9M26 9V6M35 11V8M44 9V6' stroke='#A2352F' stroke-width='7' stroke-linecap='round'/><path d='M10 26h42v32H10z' fill='#2C6A62' stroke='#1B1812' stroke-width='3' stroke-linejoin='round'/><path d='M10 50h42' stroke='#1B1812' stroke-width='6'/><path d='M31 30l4 6 7-1-4 6 4 5-7-1-4 3-4-3-7 1 4-5-4-6 7 1z' fill='#F0C95A'/>",
    'cat' => "<path d='M14 58c-3-18 3-26 9-29L20 12l9 7h7l9-7-2 17c7 4 12 13 8 29z' fill='#26241F' stroke='#1B1812' stroke-width='2' stroke-linejoin='round'/><path d='M50 56c10-1 10-14 3-17' fill='none' stroke='#26241F' stroke-width='5' stroke-linecap='round'/><path d='M24 27c2-2 5-1 6 1-2 2-5 1-6-1zM41 27c-2-2-5-1-6 1 2 2 5 1 6-1z' fill='#D8E07A'/><path d='M30.500 32h4l-2 2.500z' fill='#E7A98F'/><path d='M20 34l-9-1M20 37l-8 3M45 34l9-1M45 37l8 3' stroke='#8A8373' stroke-width='1.500'/>",
    'door' => "<rect x='6' y='5' width='52' height='54' rx='4' fill='#5F6C73' stroke='#1B1812' stroke-width='3'/><circle cx='32' cy='32' r='21' fill='#98A5AB' stroke='#1B1812' stroke-width='3'/><circle cx='32' cy='32' r='14' fill='none' stroke='#5F6C73' stroke-width='3'/><path d='M32 14v36M16.400 23l31.200 18M47.600 23L16.400 41' stroke='#A2352F' stroke-width='4.500' stroke-linecap='round'/><circle cx='32' cy='32' r='6' fill='#D9A232' stroke='#1B1812' stroke-width='2.500'/><path d='M11 11h1M52 11h1M11 53h1M52 53h1' stroke='#1B1812' stroke-width='4' stroke-linecap='round'/>",
    'dial' => "<circle cx='32' cy='34' r='25' fill='#22201C' stroke='#1B1812' stroke-width='2'/><g stroke='#EDE5D0' stroke-width='2.500'><path d='M32 12v7M32 49v7M10 34h7M47 34h7M16.500 18.500l5 5M42.500 44.500l5 5M47.500 18.500l-5 5M21.500 44.500l-5 5'/></g><circle cx='32' cy='34' r='12' fill='#98A5AB' stroke='#EDE5D0' stroke-width='2'/><path d='M32 34V24' stroke='#1B1812' stroke-width='4' stroke-linecap='round'/><path d='M26 2h12l-6 8z' fill='#A2352F' stroke='#1B1812' stroke-width='2'/>",
    'bar' => "<path d='M3 55l5-17h20l5 17zM31 55l5-17h20l5 17z' fill='#C48F25' stroke='#1B1812' stroke-width='3' stroke-linejoin='round'/><path d='M17 35l5-17h20l5 17z' fill='#E6B544' stroke='#1B1812' stroke-width='3' stroke-linejoin='round'/><path d='M25 23h14M12 43h12M40 43h12' stroke='#FBE3A0' stroke-width='3' stroke-linecap='round'/>",
    'coin' => "<ellipse cx='32' cy='49' rx='22' ry='9' fill='#A9791C' stroke='#1B1812' stroke-width='3'/><ellipse cx='32' cy='42' rx='22' ry='9' fill='#C48F25' stroke='#1B1812' stroke-width='3'/><circle cx='32' cy='25' r='19' fill='#E6B544' stroke='#1B1812' stroke-width='3'/><circle cx='32' cy='25' r='13.500' fill='none' stroke='#A9791C' stroke-width='2'/><path d='M27 17v16M37 17v16M27 25h10' stroke='#1B1812' stroke-width='3.500' stroke-linecap='round'/>",
    'mouse' => "<path d='M52 48c9 0 9-12 2-14' fill='none' stroke='#B08A83' stroke-width='3' stroke-linecap='round'/><path d='M4 46c4-10 13-20 28-20 13 0 22 9 22 24H12c-5 0-8-1-8-4z' fill='#8B8478' stroke='#1B1812' stroke-width='2.500' stroke-linejoin='round'/><circle cx='22' cy='25' r='8' fill='#8B8478' stroke='#1B1812' stroke-width='2.500'/><circle cx='22' cy='25' r='4' fill='#D9ADA3'/><circle cx='15' cy='39' r='2.200' fill='#1B1812'/><circle cx='4' cy='46' r='2.500' fill='#1B1812'/><path d='M20 51v4M38 51v4' stroke='#1B1812' stroke-width='3' stroke-linecap='round'/>",
];

/** What each cabinet is painted in: body, trim, dark, and the light over it. */
const MCC_FLOOR_PAINT = ['tram' => ['#24507A', '#E0B04A', '#16304B', '#F0C95A'], 'alibi' => ['#6B2436', '#D8C08A', '#3D1420', '#E7A98F'], 'vault' => ['#3E4B4A', '#B9C2BE', '#222B2A', '#9FD0C0']];

/** The pictures these machines need, once a page, for floor_pic() to point at. */
function floor_pictures(array $names): string
{
    $out = '';
    foreach (array_unique($names) as $s) {
        $out .= "<symbol id='cs-{$s}' viewBox='0 0 64 64'>" . MCC_FLOOR_PICTURES[$s] . '</symbol>';
    }
    return "<svg class='cs-defs' width='0' height='0' aria-hidden='true'><defs>{$out}</defs></svg>";
}

/** One symbol, in a page that has floor_pictures(). It is said in words beside it, so it is hidden from a reader. */
function floor_pic(string $s): string
{
    return "<svg viewBox='0 0 64 64' aria-hidden='true'><use href='#cs-{$s}'/></svg>";
}

/** The sign over a machine, 360 by 92: a tram coming in, a rail of hats, a round door. */
function floor_sign(string $machine): string
{
    [$body, $trim, $dark, $light] = MCC_FLOOR_PAINT[$machine];
    $name = MCC_MACHINES[$machine]['name'];
    $bulbs = '';
    for ($i = 0; $i < 13; $i++) {
        $x = 24 + $i * 26;
        $y = round(20 - 13 * sin(M_PI * $i / 12), 1);
        $bulbs .= "<circle cx='{$x}' cy='{$y}' r='3.4'/>";
    }
    $side = [
        'tram' => "<g transform='translate(14 30)'><path d='M0 46h54' stroke='{$trim}' stroke-width='2'/><use href='#cs-tram' width='46' height='46' x='4' y='0'/></g><g transform='translate(296 30)'><use href='#cs-bell' width='42' height='42' x='2' y='2'/></g>",
        'alibi' => "<use href='#cs-hat' width='50' height='50' x='12' y='28'/><use href='#cs-key' width='46' height='46' x='300' y='30'/>",
        'vault' => "<use href='#cs-door' width='46' height='46' x='14' y='30'/><use href='#cs-dial' width='46' height='46' x='300' y='30'/>",
    ][$machine];
    return "<svg class='cs-sign' viewBox='0 0 360 92' role='img' aria-label='{$name}'><path d='M0 92V34C60 4 120-2 180-2s120 6 180 36v58z' fill='{$dark}'/><path d='M8 92V39C64 12 122 6 180 6s116 6 172 33v53z' fill='{$body}'/><g fill='{$light}'>{$bulbs}</g>{$side}<text x='180' y='70' text-anchor='middle' textLength='" . ([9 => 176, 14 => 214][strlen($name)] ?? 176) . "' lengthAdjust='spacingAndGlyphs' fill='{$trim}'>{$name}</text></svg>";
}

/** A whole machine, small, for the front page: 120 by 190. */
function floor_cabinet(string $machine): string
{
    [$body, $trim, $dark, $light] = MCC_FLOOR_PAINT[$machine];
    $m = MCC_MACHINES[$machine];
    $w = 84 / $m['reels'];
    $reels = '';
    $top = array_slice(array_values(array_unique($m['strip'])), 0, $m['reels']);
    foreach ($top as $i => $s) {
        $x = 18 + $i * $w;
        $reels .= "<rect x='" . round($x + 1, 1) . "' y='62' width='" . round($w - 2, 1) . "' height='34' fill='#EDE5D0'/><use href='#cs-{$s}' x='" . round($x + $w / 2 - min(13, $w / 2 - 1), 1) . "' y='" . round(79 - min(13, $w / 2 - 1), 1) . "' width='" . round(min(26, $w - 2), 1) . "' height='" . round(min(26, $w - 2), 1) . "'/>";
    }
    $crown = [
        'tram' => "<path d='M22 40V22c0-9 8-14 38-14s38 5 38 14v18z' fill='{$body}'/><path d='M30 34V20h26v14zM64 34V20h26v14z' fill='{$light}'/><path d='M44 8l16-7 16 7' fill='none' stroke='{$trim}' stroke-width='3'/>",
        'alibi' => "<path d='M12 40C12 14 40 6 60 6s48 8 48 34z' fill='{$body}'/><use href='#cs-hat' x='38' y='2' width='44' height='38'/>",
        'vault' => "<path d='M12 40V10h96v30z' fill='{$body}'/><circle cx='60' cy='25' r='17' fill='{$trim}' stroke='{$dark}' stroke-width='3'/><path d='M60 12v26M49 18.500l22 13M71 18.500l-22 13' stroke='{$dark}' stroke-width='3'/>",
    ][$machine];
    return "<svg viewBox='0 0 128 190' aria-hidden='true'>{$crown}<path d='M10 40h100v146H10z' fill='{$body}'/><path d='M10 40h100v7H10z' fill='{$trim}'/><path d='M14 56h92v46H14z' fill='{$dark}'/>{$reels}<path d='M16 79h88' stroke='#A2352F' stroke-width='1.500'/><path d='M20 112h80l6 14H14z' fill='{$trim}'/><path d='M44 116h32v5H44z' fill='{$dark}'/><path d='M22 136h76v26H22z' fill='{$dark}'/><path d='M30 152h60v6H30z' fill='#0E0E10'/><path d='M6 178h108v10H6z' fill='{$dark}'/><path d='M112 104V66' stroke='#B9B4A6' stroke-width='5' stroke-linecap='round'/><circle cx='112' cy='60' r='8' fill='#A2352F'/><path d='M108 100h10v14h-10z' fill='#77736A'/></svg>";
}

/**
 * The wheel, with the ball in the pocket of $ball (null: no ball yet). $turn is how far round the wheel has stopped, in degrees; it
 * says nothing about the number, which is read off the pocket the ball is in. The hair of brass is beside the nine, where the city's
 * secrets say it is.
 */
function floor_wheel(?int $ball, int $turn = 0, bool $spun = false): string
{
    $step = 360 / 37;
    $at = fn (float $deg, float $r): string => round($r * sin(deg2rad($deg)), 1) . ' ' . round(-$r * cos(deg2rad($deg)), 1);
    $out = '';
    foreach (MCC_WHEEL as $i => $n) {
        $a = ($i - .5) * $step;
        $b = $a + $step;
        $c = $n === 0 ? 'z' : (in_array($n, MCC_REDS, true) ? 'r' : 'b');
        $out .= "<path class='{$c}' d='M" . $at($a, 150) . 'A150 150 0 0 1 ' . $at($b, 150) . 'L' . $at($b, 84) . 'A84 84 0 0 0 ' . $at($a, 84) . "z'/><text transform='rotate(" . round($i * $step, 1) . ") translate(0 -132)'>{$n}</text>";
    }
    $nine = (array_search(9, MCC_WHEEL, true) + .5) * $step;
    $deflect = '';
    for ($i = 0; $i < 8; $i++) {
        $deflect .= "<path transform='rotate(" . ($i * 45 + 22) . ") translate(0 -172)' d='M0-7l" . ($i % 2 ? '3 7-3 7-3-7z' : '7 3-7 3-7-3z') . "'/>";
    }
    $arms = '';
    for ($i = 0; $i < 4; $i++) {
        $arms .= "<g transform='rotate(" . ($i * 90) . ")'><path d='M-3 0h6l-1-44h-4z'/><circle cy='-46' r='6'/></g>";
    }
    $place = $ball === null ? 0 : array_search($ball, MCC_WHEEL, true) * $step;
    return "<svg class='wheel" . ($spun ? ' spun' : '') . "' viewBox='-200 -200 400 400' role='img' aria-label='" . ($ball === null ? 'The wheel, at rest' : "The wheel. The ball is in {$ball}") . "' style='--w:{$turn}deg;--p:" . round($place, 2) . "deg'>
<circle r='199' fill='#2B1A10'/><circle r='194' fill='#5A3620'/><circle r='182' fill='#6E452A'/><circle r='164' fill='#3B2415'/><g fill='#D9B45A'>{$deflect}</g><circle r='154' fill='#C9A24B'/>
<g class='turn'><g class='pockets'>{$out}</g><circle r='110' class='ring'/><circle r='84' fill='#5A3620'/><circle r='78' fill='#7A4D2E'/><path d='M" . $at($nine, 150) . 'L' . $at($nine, 112) . "' stroke='#F5D68A' stroke-width='1.600'/><g fill='#D9B45A'>{$arms}</g><circle r='17' fill='#D9B45A'/><circle r='9' fill='#8A6A2A'/>"
        . ($ball === null ? '' : "<g class='orbit'><circle class='ball' cy='-97' r='7.500'/></g>") . '</g></svg>';
}

/** A bet on the felt, in words for a reader and in print for everybody else. */
function floor_colour(int $n): string
{
    return $n === 0 ? 'green' : (in_array($n, MCC_REDS, true) ? 'red' : 'black');
}

/** The things on the front page that are not slot machines. Each is drawn to stand on the floor: the bottom of its box is the ground. */
function floor_thing(string $which): string
{
    $legs = "<path d='M58 118l-8 42h12l6-42zM202 118l8 42h-12l-6-42z' fill='#2B1A10'/>";
    $in = match ($which) {
        'wheel' => (function () use ($legs): string {
            $seg = '';
            for ($i = 0; $i < 18; $i++) {
                [$a, $b] = [deg2rad($i * 20), deg2rad($i * 20 + 20)];
                $seg .= "<path fill='" . ($i === 0 ? '#2F7D5F' : ($i % 2 ? '#A2352F' : '#17171A')) . "' d='M72 74L" . round(72 + 46 * sin($a), 1) . ' ' . round(74 - 19 * cos($a), 1) . 'L' . round(72 + 46 * sin($b), 1) . ' ' . round(74 - 19 * cos($b), 1) . "z'/>";
            }
            $cells = '';
            for ($c = 0; $c < 6; $c++) {
                for ($r = 0; $r < 3; $r++) {
                    $x = 132 + $c * 15 + $r * 1.6 * ($c - 2);
                    $cells .= "<path fill='" . (($c + $r) % 2 ? '#A2352F' : '#17171A') . "' d='M" . round($x, 1) . ' ' . (62 + $r * 11) . "h12.500l1 9h-13z'/>";
                }
            }
            return "{$legs}<path d='M22 104h216v18H22z' fill='#4A2C1A'/><path d='M36 48h188l22 58H14z' fill='#6E452A'/><path d='M44 53h172l19 48H25z' fill='#1D4A39'/><ellipse cx='72' cy='77' rx='54' ry='24' fill='#4A2C1A'/><ellipse cx='72' cy='74' rx='50' ry='21' fill='#C9A24B'/>{$seg}<ellipse cx='72' cy='74' rx='20' ry='8' fill='#7A4D2E'/><path d='M72 74V56' stroke='#D9B45A' stroke-width='5'/><circle cx='72' cy='54' r='5' fill='#F2CF6B'/><circle cx='101' cy='68' r='3.200' fill='#fff'/>{$cells}<g stroke='#fff' stroke-width='1' stroke-dasharray='3 2'><ellipse cx='176' cy='66' rx='6' ry='3.500' fill='#E3B53A'/><ellipse cx='176' cy='63' rx='6' ry='3.500' fill='#E3B53A'/><ellipse cx='206' cy='88' rx='6' ry='3.500' fill='#24507A'/></g>";
        })(),
        'jack' => "{$legs}<path d='M18 66h224c0 34-46 58-112 58S18 100 18 66z' fill='#4A2C1A'/><path d='M18 58h224c0 34-46 58-112 58S18 92 18 58z' fill='#6E452A'/><path d='M32 60h196c-4 27-44 46-98 46S36 87 32 60z' fill='#1D4A39'/><path d='M66 84c36 16 92 16 128 0' fill='none' stroke='#D9B45A' stroke-width='2'/><g fill='#F4EFE2' stroke='#17171A'><path d='M112 62h16l1 18h-18zM132 62h16l1 18h-18z'/></g><path d='M120 66l4 5-4 5-4-5z' fill='#A2352F'/><path d='M134 64h12l1 14h-14z' fill='#1C1C20'/><path d='M44 52h34v8H44z' fill='#17171A'/><path d='M48 48h26v5H48z' fill='#F4EFE2'/><g stroke='#fff' stroke-dasharray='3 2'><ellipse cx='88' cy='88' rx='7' ry='4' fill='#A2352F'/><ellipse cx='88' cy='84' rx='7' ry='4' fill='#A2352F'/><ellipse cx='172' cy='88' rx='7' ry='4' fill='#24507A'/></g>",
        'dice' => "{$legs}<path d='M28 70h204l12 50H16z' fill='#4A2C1A'/><path d='M44 62h172l14 42H30z' fill='#1D4A39'/><g stroke='#17171A' stroke-width='1.500'><path d='M96 62l22-7 6 20-22 7z' fill='#F4EFE2'/><path d='M136 70h22v21h-22z' fill='#F4EFE2'/></g><g fill='#17171A'><circle cx='105' cy='66' r='2.400'/><circle cx='110' cy='68.500' r='2.400'/><circle cx='115' cy='71' r='2.400'/><circle cx='142' cy='76' r='2.400'/><circle cx='152' cy='76' r='2.400'/><circle cx='142' cy='86' r='2.400'/><circle cx='152' cy='86' r='2.400'/><circle cx='147' cy='81' r='2.400'/></g><path d='M178 58c0-9 28-9 28 0l-4 30c-1 6-19 6-20 0z' fill='#7A4D2E' stroke='#2B1A10' stroke-width='2'/><ellipse cx='192' cy='58' rx='14' ry='5' fill='#2B1A10'/>",
        'draw' => "<path d='M70 160V44c0-14 14-22 60-22s60 8 60 22v116z' fill='#2E2E35'/><path d='M78 60h104v46H78z' fill='#0E0E10'/><g fill='#F4EFE2'><path d='M83 66h17v30H83zM103 66h17v30h-17zM123 66h17v30h-17zM143 66h17v30h-17zM163 66h15v30h-15z'/></g><g fill='#A2352F'><path d='M91 75l4 6-4 6-4-6zM131 75l4 6-4 6-4-6z'/></g><g fill='#17171A'><path d='M111 75l4 6-4 6-4-6zM151 75l4 6-4 6-4-6zM170 75l4 6-4 6-4-6z'/></g><path d='M84 34h92' stroke='#E3B53A' stroke-width='6' stroke-linecap='round' stroke-dasharray='1 12'/><path d='M74 114h112l6 12H68z' fill='#B9B4A6'/><g fill='#A2352F'><circle cx='92' cy='120' r='3'/><circle cx='111' cy='120' r='3'/><circle cx='130' cy='120' r='3'/><circle cx='149' cy='120' r='3'/><circle cx='168' cy='120' r='3'/></g><path d='M92 138h76v12H92z' fill='#0E0E10'/>",
        'hold' => "<path d='M62 160V14h136v146z' fill='#3A2416'/><path d='M72 160V24h116v136z' fill='#120D0A'/><path d='M130 24v18' stroke='#77736A' stroke-width='2'/><path d='M112 52c2-10 34-10 36 0z' fill='#2C6A62'/><path d='M112 52h36l22 62H90z' fill='#E3B53A' opacity='.22'/><ellipse cx='130' cy='124' rx='46' ry='13' fill='#1D4A39' stroke='#6E452A' stroke-width='5'/><g fill='#F4EFE2'><path d='M114 119l9-2 2 7-9 2zM134 118l9 1-1 8-9-1z'/></g><path d='M126 122a6 3 0 108 0 6 3 0 10-8 0z' fill='#A2352F'/><path d='M72 24h34c0 50-10 90-34 112zM188 24h-24c0 40 6 70 24 92z' fill='#6B2436'/><path d='M82 26c0 40-3 70-10 90M94 26c0 40-6 72-18 98M178 26c0 30 3 52 10 68' stroke='#4A1826' stroke-width='3' fill='none'/>",
        'mate' => "{$legs}<path d='M34 74h192l10 46H24z' fill='#4A2C1A'/><path d='M48 66h164l12 40H36z' fill='#D8C9A3'/><path d='M58 92h28l12-16h34l14 16h56' fill='none' stroke='#A2352F' stroke-width='4'/><path d='M70 72l18 28h96' fill='none' stroke='#24507A' stroke-width='4'/><path d='M200 72h-60l-24 30' fill='none' stroke='#2F7D5F' stroke-width='4'/><g fill='#fff' stroke='#17171A' stroke-width='2'><circle cx='98' cy='76' r='4'/><circle cx='132' cy='76' r='4'/><circle cx='146' cy='92' r='4'/><circle cx='86' cy='92' r='4'/></g><g stroke='#17171A' stroke-width='1.500'><path d='M160 50l16-4 7 20-16 5z' fill='#F4EFE2'/><path d='M178 47l17 2-1 21-17-1z' fill='#F4EFE2'/></g><path d='M166 58l8-2M181 57l10 1' stroke='#A2352F' stroke-width='3'/>",
        'race' => "<path d='M4 128h252M4 146h252' stroke='#E9E3D2' stroke-width='4'/><path d='M30 122v38M100 122v38M170 122v38M236 122v38' stroke='#E9E3D2' stroke-width='5'/><path d='M66 78c14-10 52-12 76-6l20-20 14-6 4-7 4 9 10 14-4 6-14-3-12 18c-4 12-14 18-26 18-20 0-40 0-54-8-8 2-16 6-22 2 2-8 2-12 4-17z' fill='#5B3A22'/><path d='M88 96l-22 18-16-4M96 98l-4 22 10 8M144 96l20 12 18-6M150 92l24 4 10 16' fill='none' stroke='#5B3A22' stroke-width='6' stroke-linejoin='round' stroke-linecap='round'/><path d='M66 78c-12-4-24 2-34 12 12 0 22-2 32 0zM160 54l-16 18 10 0 10-12z' fill='#26160C'/><path d='M104 70c-2-12 6-20 20-24l12 8-12 4-4 14z' fill='#A2352F'/><circle cx='134' cy='42' r='7' fill='#D9B08C'/><path d='M126 41c0-9 15-10 16 0l5 1z' fill='#E3B53A'/><path d='M132 56l22 6' stroke='#E9E3D2' stroke-width='4' stroke-linecap='round'/><path d='M108 70l4 18' stroke='#E9E3D2' stroke-width='6' stroke-linecap='round'/>",
        'lotto' => "<path d='M70 160V62h120v98z' fill='#24507A'/><path d='M60 62l14-30h112l14 30z' fill='#A2352F'/><path d='M84 32l-6 30h22l3-30zM122 32v30h20l-3-30zM158 32l7 30h22l-10-30z' fill='#EDE5D0'/><path d='M82 74h96v40H82z' fill='#F0C95A'/><path d='M114 114c0-22 4-28 16-28s16 6 16 28z' fill='#2B2320'/><circle cx='130' cy='82' r='8' fill='#D9B08C'/><path d='M120 80c1-10 18-10 20 0z' fill='#2B2320'/><path d='M74 114h112v8H74z' fill='#EDE5D0'/><g fill='#E7A98F' stroke='#1B1812'><path d='M88 78h10v16H88zM88 97h10v14H88zM162 78h10v16h-10zM162 97h10v14h-10z'/></g><path d='M92 134h76v14H92z' fill='#16304B'/><path d='M98 141h64' stroke='#F0C95A' stroke-width='3' stroke-dasharray='8 4'/>",
        'box' => "<path d='M36 116h150v12H36z' fill='#6E4A2A'/><path d='M186 116l34-22' stroke='#6E4A2A' stroke-width='6' stroke-linecap='round'/><circle cx='70' cy='140' r='19' fill='none' stroke='#8A6A43' stroke-width='6'/><circle cx='152' cy='140' r='19' fill='none' stroke='#8A6A43' stroke-width='6'/><path d='M70 121v38M51 140h38M152 121v38M133 140h38' stroke='#8A6A43' stroke-width='3'/><g stroke='#2B1A10' stroke-width='1.500'><path d='M44 80h44v36H44zM92 84h40v32H92zM136 78h42v38h-42z' fill='#A17F54'/><path d='M60 46h42v34H60zM108 50h42v34h-42z' fill='#8A6A43'/></g><path d='M62 80h8v36h-8zM108 84h8v32h-8zM153 78h8v38h-8zM77 46h8v34h-8zM125 50h8v34h-8z' fill='#D8C9A3'/><path d='M206 160v-38l-6-44c0-14 34-14 36 0l-2 44v38z' fill='#3A3A42'/><path d='M204 84l12 24-4 4z' fill='#2A2A30'/><circle cx='218' cy='58' r='10' fill='#D9B08C'/><path d='M202 54c6-4 26-4 32 0M208 53c0-14 20-14 21 0z' fill='#1B1812' stroke='#1B1812' stroke-width='3'/>",
        default => '',
    };
    return "<svg viewBox='" . (in_array($which, ['wheel', 'jack'], true) ? '0 36 260 128' : '0 0 260 164') . "' aria-hidden='true'>{$in}</svg>";
}

/** The man with the cart, under his lamp, with as many boxes as he will still sell you. */
function floor_boxes(int $left): string
{
    $boxes = '';
    foreach ([[196, 150, 74, 58], [276, 142, 66, 66], [348, 156, 78, 52], [218, 92, 66, 58], [292, 84, 72, 58]] as $i => [$x, $y, $w, $h]) {
        $boxes .= $i < $left
            ? "<g transform='translate({$x} {$y})'><path d='M0 0h{$w}v{$h}H0z' fill='" . ($i % 2 ? '#8A6A43' : '#A17F54') . "' stroke='#2B1A10' stroke-width='2'/><path d='M" . ($w / 2 - 7) . " 0h14v{$h}h-14z' fill='#D8C9A3'/><path d='M8 " . ($h - 12) . "h12M8 " . ($h - 18) . "h8' stroke='#2B1A10' stroke-width='2'/></g>"
            : ($i < 3 ? "<g transform='translate({$x} {$y})'><path d='M0 " . ($h - 24) . "h{$w}v24H0z' fill='#5E462A' stroke='#2B1A10' stroke-width='2'/><path d='M0 " . ($h - 24) . 'l-12-14M' . $w . ' ' . ($h - 24) . "l12-14' stroke='#8A6A43' stroke-width='5'/></g>" : '');
    }
    return "<svg viewBox='0 0 640 300' role='img' aria-label='{$left} boxes left on the cart'><path d='M0 0h640v300H0z' fill='#14181D'/><path d='M0 0h210v236H0z' fill='#1B2128'/><path d='M22 26h44v60H22zM92 26h44v60H92zM22 116h44v60H22zM92 116h44v60H92z' fill='#0F1317'/><path d='M92 116h44v60H92z' fill='#4A3A1C'/><path d='M440 40h200v196H440z' fill='#191E25'/><path d='M560 66h50v70h-50z' fill='#0F1317'/><path d='M0 236h640v64H0z' fill='#22282F'/><path d='M0 236h640v7H0z' fill='#3B424A'/><path d='M452 40l-120 214h250z' fill='#E3B53A' opacity='.1'/><path d='M452 250V40h34' fill='none' stroke='#3F464E' stroke-width='8'/><path d='M424 40h52l-9-18h-34z' fill='#3F464E'/><path d='M432 40h36v8h-36z' fill='#F2CF6B'/>
<ellipse cx='310' cy='268' rx='170' ry='11' fill='#14181D'/><path d='M176 208h262v18H176z' fill='#6E4A2A'/><path d='M176 208h262v5H176z' fill='#8A6A43'/><path d='M438 212l64-34' stroke='#6E4A2A' stroke-width='9' stroke-linecap='round'/>{$boxes}
<g fill='none' stroke='#8A6A43' stroke-width='8'><circle cx='230' cy='240' r='27'/><circle cx='386' cy='240' r='27'/></g><path d='M230 213v54M203 240h54M386 213v54M359 240h54' stroke='#8A6A43' stroke-width='4'/>
<path d='M508 266h14l4-62h8l6 62h14l2-132c0-28-60-28-60 0l-6 70 12 2z' fill='#3B3A44'/><path d='M500 128c-14 18-14 38 2 52l10-8c-8-10-8-22 0-30z' fill='#474652'/><path d='M524 112l4 92' stroke='#24232A' stroke-width='3'/><path d='M508 110h34l-8 22-9-8-9 8z' fill='#A2352F'/><circle cx='525' cy='92' r='17' fill='#D9B08C'/><path d='M518 99c4 3 10 3 14 0' stroke='#5B3A22' stroke-width='3' fill='none' stroke-linecap='round'/><path d='M494 84c12-6 50-6 62 0l-14-4c-1-24-33-24-34 0z' fill='#15151A' stroke='#15151A' stroke-width='3' stroke-linejoin='round'/></svg>";
}
