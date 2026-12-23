<?php
declare(strict_types=1);

/**
 * LMCodes: how the Grid is drawn (grid.php). Everything that moves or is lit in the picture is a figure of this half hour: the blades turn as fast as it blows,
 * the stacks smoke as hard as they burn, the windows are lit as much as the city uses, and what runs along the wires runs the way the power goes.
 */
const MCC_GRID_PAINT = ['night' => ['#0A101C', '#141D2E', '#10151F', '#1A212C'], 'dawn' => ['#2A2440', '#8A5148', '#1C2130', '#242A33'], 'day' => ['#2E5672', '#7FA2AE', '#22424F', '#2F3A38'], 'dusk' => ['#251C3C', '#A2523C', '#1C1B2C', '#242631']];

function grid_mw(int|float $mw): string
{
    return ($mw < 0 ? '&minus;' : '') . number_format(abs($mw)) . ' MW';
}

/** The size of a player's plant, in words anybody would use. */
function grid_kw(int $kw): string
{
    return $kw < 1000 ? "{$kw} kW" : rtrim(rtrim(number_format($kw / 1000, 2), '0'), '.') . ' MW';
}

/** Two pictures that make one: where it comes from over the water, and where it goes. Side by side when there is room, one above the other on a phone. */
function grid_picture(array $r, int $now): string
{
    $phase = art_phase($now);
    [$sky, $low, $sea, $land] = MCC_GRID_PAINT[$phase];
    $lit = $phase === 'night' || $phase === 'dusk';
    $m = $r['mix'];
    $mw = fn (string $f): int => (int)($m[$f] ?? 0);
    $tag = function (int $x, int $y, string $name, string $sum, string $color = '#EDE6D4', string $anchor = 'middle'): string {
        return "<g class='tag-g'><text x='{$x}' y='{$y}' text-anchor='{$anchor}'>{$name}</text><text x='{$x}' y='" . ($y + 26) . "' text-anchor='{$anchor}' class='n' fill='{$color}'>{$sum}</text></g>";
    };
    $col = fn (string $f): string => MCC_GRID_FUELS[$f][1];
    $wind = array_sum(array_map(fn (int $c, int $w): float => $w * grid_wind_share($r['wind'][$c]), array_keys(MCC_GRID_WIND), MCC_GRID_WIND)) / array_sum(MCC_GRID_WIND);
    $sun = array_sum(array_map(fn (int $c, int $w): float => $w * $r['sun'][$c], array_keys(MCC_GRID_SUN), MCC_GRID_SUN)) / array_sum(MCC_GRID_SUN);
    $turbine = function (float $x, float $y, float $s, float $delay) use ($wind, $lit): string {
        $turn = $wind > 0.01 ? " class='turn' style='--t:" . round(2.2 + 9 * (1 - $wind) ** 2, 1) . "s;--d:-{$delay}s'" : '';
        return "<g transform='translate({$x} {$y}) scale({$s})'><path d='M-2.500 0L-1.200-88H1.200L2.500 0Z' fill='" . ($lit ? '#8E99A8' : '#E4E8E6') . "'/><g transform='translate(0-88)'><g{$turn}><path d='M0 0C5-12 4-34 0-50C-3-34-3-12 0 0ZM0 0C8 10 27 21 43 25C32 13 14 3 0 0ZM0 0C-13 3-32 13-43 25C-27 21-8 10 0 0Z' fill='" . ($lit ? '#B9C3CF' : '#F6F7F4') . "'/></g><circle r='3.500' fill='#C6CCD2'/>" . ($lit ? "<circle cy='-1' r='2' fill='#EF6A62' class='blip'/>" : '') . '</g></g>';
    };
    $pylon = fn (float $x, float $y, float $s): string => "<path transform='translate({$x} {$y}) scale({$s})' class='pylon' d='M-9 0L-2.500-62L0-74L2.500-62L9 0M-7-18L6-32L-5-44M7-18L-6-32L5-44M-17-52H17L0-60ZM-13-38H13L0-45Z'/>";
    $wire = function (array $pts, string $class) : string {
        $d = "M{$pts[0][0]} {$pts[0][1]}";
        for ($i = 1; $i < count($pts); $i++) {
            $d .= 'Q' . ($pts[$i - 1][0] + $pts[$i][0]) / 2 . ' ' . (max($pts[$i - 1][1], $pts[$i][1]) + 13) . " {$pts[$i][0]} {$pts[$i][1]}";
        }
        return "<path class='wire' d='{$d}'/>" . ($class !== '' ? "<path class='run {$class}' d='{$d}'/>" : '');
    };
    $pace = round(max(0.8, 4.4 - $r['supply'] / 6000), 1);
    $smoke = fn (float $x, float $y, float $load, float $w): string => $load < 0.03 ? '' : "<g class='smoke' style='opacity:" . round(0.25 + 0.5 * $load, 2) . "'><path d='M{$x} {$y}c-3-14 6-20 2-34c-3-12 9-18 " . round(6 + $w * $load) . '-' . round(26 + 18 * $load) . "c12 10 4 20 4 30c0 14-6 18-6 30z'/></g>";
    $dome = $lit ? '#77808C' : '#C9CFCB';
    $dark = $lit ? '#151B26' : '#3A4648';
    $clouds = '';
    $g = art_random(intdiv($now, 86400) * 24 + intdiv($now, 7200));
    $w = weather_at(1, $now);
    $n = ['clear' => 1, 'heat' => 0, 'cloud' => 5, 'rain' => 6, 'storm' => 7, 'fog' => 4, 'snow' => 5][$w['as'] ?? $w['key']] ?? 2;
    $cloud = function () use ($g, $lit): string {
        [$x, $y, $s] = [$g(20, 560), $g(26, 104), $g(7, 13) / 10];
        return "<path transform='translate({$x} {$y}) scale({$s})' d='M-44 8h92c10 0 10-14-2-14c-2-14-20-16-26-7c-8-14-32-12-34 3c-12-5-22 2-20 9c-12-1-18 9-10 9z' fill='" . ($lit ? '#29313F' : '#DCE4E4') . "' opacity='.55'/>";
    };
    $stars = '';
    if ($phase === 'night') {
        for ($i = 0; $i < 26; $i++) {
            $stars .= "<circle cx='" . $g(4, 596) . "' cy='" . $g(6, 130) . "' r='" . $g(5, 11) / 10 . "' fill='#fff' opacity='." . $g(3, 8) . "'/>";
        }
    }
    $hour = (int)date('G', $now) + (int)date('i', $now) / 60;
    $up = grid_sun_height(1, grid_slot_of($now));
    $orb = $up > 0.02 ? "<circle cx='" . round(60 + ($hour - 5) / 14 * 480) . "' cy='" . round(150 - 118 * $up) . "' r='21' fill='#F6D472'/>" : ($phase === 'night' ? "<circle cx='" . round(520 - fmod($hour + 4, 24) * 34) . "' cy='46' r='14' fill='#E9E3CF'/>" : '');
    // ---- the coast
    $cable = $mw('cable');
    $store = $mw('store');
    $left = "<svg viewBox='0 0 600 392' role='img' aria-label='The coast. Wind " . number_format($mw('wind')) . ' MW, nuclear ' . number_format($mw('nuke')) . ' MW, water ' . number_format($mw('water')) . ' MW, the cable ' . number_format($cable) . " MW.'><defs><linearGradient id='gsky' x2='0' y2='1'><stop stop-color='{$sky}'/><stop offset='1' stop-color='{$low}'/></linearGradient></defs>
<path d='M0 0H600V300H0Z' fill='url(#gsky)'/>{$stars}{$orb}" . implode('', array_map(fn () => $cloud(), $n ? range(1, $n) : []))
        // hills, the dam and its water
        . "<path d='M330 262C380 190 420 150 470 158C520 120 560 140 600 128V300H330Z' fill='{$dark}' opacity='.75'/><path d='M452 196L570 188L562 240L462 244Z' fill='" . ($lit ? '#5E6976' : '#AEB8B4') . "'/><path d='M452 196L570 188L580 178L446 186Z' fill='#5AA9D6' opacity='.75'/>"
        . ($mw('water') > 0 ? "<path class='spill' d='M486 214v28M508 212v30M530 210v32' stroke='#CFE8F2' stroke-width='6'/>" : '')
        . "<path d='M0 232H400V400H0Z' fill='{$sea}'/><path d='M0 226q14-9 30-4t34-1t26 5V234H0Z' fill='#0C1119'/>" . ($lit ? "<path d='M6 226h3M17 223h3M26 225h3M40 224h3M52 226h3M64 224h3M75 227h3' stroke='#F2CF6B' stroke-width='2.500'/>" : '')
        . "<path d='M30 262h40M150 286h54M96 306h30M250 270h44M210 254h26' stroke='#fff' stroke-opacity='.13' stroke-width='2'/>"
        . $turbine(128, 262, .92, 0.7) . $turbine(196, 246, .72, 2.1) . $turbine(246, 272, 1.08, 1.3) . $turbine(300, 244, .62, 3.2) . $turbine(160, 238, .5, 2.9)
        . "<path d='M300 330C330 270 350 258 392 254C450 246 540 250 600 246V400H280Z' fill='{$land}'/>"
        // the cable under the water
        . "<path class='sea-cable' d='M52 232C70 330 190 352 350 318'/>" . ($cable !== 0 ? "<path class='run r-cable" . ($cable < 0 ? ' back' : '') . "' style='--p:2.200s' d='M52 232C70 330 190 352 350 318'/>" : '')
        // two domes and a hall
        . "<path d='M352 262V236a22 22 0 0 1 44 0V262ZM404 260V238a19 19 0 0 1 38 0V260Z' fill='{$dome}'/><path d='M392 262V244H470V260Z' fill='" . ($lit ? '#4B5564' : '#98A3A0') . "'/>" . ($lit ? "<path d='M402 251h6M416 251h6M430 251h6M444 251h6M458 251h4' stroke='#F2CF6B' stroke-width='5'/>" : '')
        . $pylon(500, 262, 1.0) . $pylon(590, 252, 1.12)
        . "<g style='--p:{$pace}s'>" . $wire([[440, 232], [483, 210], [571, 193], [604, 200]], 'r-on') . $wire([[440, 236], [517, 210], [609, 193]], '') . '</g>'
        . $tag(64, 300, $cable < 0 ? 'We sell' : 'We buy', grid_mw(abs($cable)), $col('cable')) . $tag(206, 322, 'Wind', grid_mw($mw('wind')), $col('wind')) . $tag(398, 296, 'Nuclear', grid_mw($mw('nuke')), $col('nuke')) . $tag(532, 296, 'Water', grid_mw($mw('water')), $col('water'))
        . '</svg>';
    // ---- the land
    $gas = array_sum(array_map(fn (array $s): int => $s[1] === 'gas' ? $s[3] : 0, MCC_GRID_STATIONS));
    $load = $mw('gas') / $gas;
    $other = $mw('coal') + $mw('peak');
    $panels = '';
    for ($j = 0; $j < 3; $j++) {
        for ($i = 0; $i < 4 - ($j === 0 ? 1 : 0); $i++) {
            [$x, $y, $s] = [16 + $i * 34 + $j * 5, 252 + $j * 19, 1];
            $panels .= "<path d='M{$x} {$y}l24-3l5 12l-25 3z'/>";
        }
    }
    $city = '';
    $h = art_random(808);
    $glow = $r['state'] === 2 ? 0.45 : 1.0;
    $share = min(0.92, max(0.06, ($r['demand'] - 8000) / 13500)) * $glow * ($lit || $phase === 'dawn' ? 1 : 0.35);
    $x = 428;
    foreach ([[26, 92], [22, 128], [30, 104], [20, 168], [28, 140], [18, 118], [30, 84]] as $b => [$bw, $bh]) {
        $top = 262 - $bh;
        $city .= "<path d='M{$x} 270V{$top}" . ($b === 3 ? "L" . ($x + 10) . ' ' . ($top - 22) . "L" . ($x + $bw) . " {$top}" : "H" . ($x + $bw)) . "V270Z' fill='" . ($lit ? ($b % 2 ? '#0F141D' : '#161D29') : ($b % 2 ? '#2B3A42' : '#37474D')) . "'/>";
        for ($wy = $top + 8; $wy < 256; $wy += 10) {
            for ($wx = $x + 4; $wx < $x + $bw - 4; $wx += 7) {
                if ($h(1, 100) <= $share * 100) {
                    $wins[] = "M{$wx} {$wy}h3.500";
                }
            }
        }
        $x += $bw + 2;
    }
    $city .= "<path class='win' d='" . implode('', $wins ?? []) . "'/>";
    $boxes = '';
    for ($i = 0; $i < 3; $i++) {
        $bx = 344 + $i * 24;
        $boxes .= "<path d='M{$bx} 270v-19h20v19z' fill='" . ($lit ? '#39505A' : '#D9E0DC') . "'/><path d='M" . ($bx + 5) . " 256h10M" . ($bx + 5) . " 261h10' stroke='" . ($store < 0 ? '#F0A63C' : '#4CC38A') . "' stroke-width='2.500' class='" . ($store !== 0 ? 'blip' : '') . "'/>";
    }
    $right = "<svg viewBox='0 0 600 392' role='img' aria-label='The land and the city. Sun " . number_format($mw('sun')) . ' MW, gas ' . number_format($mw('gas')) . ' MW, coal and peakers ' . number_format($other) . ' MW, storage ' . number_format($store) . ' MW, and the city using ' . number_format($r['demand']) . " MW.'>
<path d='M0 0H600V300H0Z' fill='url(#gsky)'/>" . str_replace('cx=', 'transform="translate(600 0) scale(-1 1)" cx=', $stars) . implode('', array_map(fn () => $cloud(), $n > 1 ? range(2, $n) : []))
        . "<path d='M0 128C60 116 120 176 200 170C280 164 330 190 420 180C500 172 560 190 600 184V300H0Z' fill='{$dark}' opacity='.75'/><path d='M0 246C160 240 400 256 600 262V400H0Z' fill='{$land}'/>"
        . "<g class='panels' fill='" . ($sun > 0.02 ? '#3E78A8' : '#1C2C3E') . "' stroke='" . ($sun > 0.02 ? '#CFE2EE' : '#3B4B5C') . "'>{$panels}</g>"
        // gas: two stacks and a hall. Coal and the peakers behind them
        . $smoke(188, 158, $load, 14) . $smoke(214, 166, max(0, $load - 0.25), 12) . "<path d='M182 266V158h11V266ZM208 266V166h11V266Z' fill='" . ($lit ? '#5B6370' : '#B9B3A6') . "'/><path d='M182 164h11v7h-11zM208 172h11v7h-11z' fill='#B8413B'/><path d='M160 268V226L200 218L242 226V268Z' fill='" . ($lit ? '#2D3440' : '#6E7672') . "'/>" . ($load > 0.02 ? "<path d='M168 240h8M182 240h8M196 240h8M210 240h8M224 240h8' stroke='#F2A65A' stroke-width='7'/>" : '')
        . ($other > 5 ? $smoke(290, 190, min(1, $other / 1500), 16) : '') . "<path d='M268 268C278 240 278 214 274 190H306C302 214 302 240 312 268Z' fill='" . ($lit ? '#454B55' : '#A39E92') . "'/>"
        . $boxes . $city . $pylon(60, 244, 1.12) . $pylon(150, 240, .95) . $pylon(256, 248, .95) . $pylon(334, 252, .9) . $pylon(418, 256, .85)
        . "<g style='--p:{$pace}s'>" . $wire([[-4, 199], [41, 186], [134, 191], [240, 199], [319, 205], [404, 212], [446, 226]], 'r-on') . $wire([[-4, 190], [79, 186], [166, 191], [272, 199], [349, 205], [432, 212], [470, 230]], '') . '</g>'
        . $tag(66, 330, 'Sun', grid_mw($mw('sun')), $col('sun')) . $tag(196, 304, 'Gas', grid_mw($mw('gas')), $col('gas')) . $tag(296, 354, 'Coal, peakers', grid_mw($other), $other > 5 ? $col('peak') : '#A39E92') . $tag(376, 304, $store < 0 ? 'Filling up' : 'Storage', grid_mw(abs($store)), $col('store')) . $tag(520, 304, 'The city', grid_mw($r['demand']), '#F2CF6B')
        . '</svg>';
    return "<div class='living s-" . MCC_GRID_STATES[$r['state']] . "'>{$left}{$right}</div>";
}

/** The needle. The figures for the next minutes go with it, so that it moves as the system does (js/page/grid.js); it stands still without. */
function grid_dial(array $r, int $now): string
{
    $at = fn (float $hz): float => max(-78, min(78, ($hz - 50) / 0.5 * 70));
    $hz = grid_hz($r, $now);
    $ticks = '';
    for ($i = -10; $i <= 10; $i++) {
        $a = deg2rad($i * 7 - 90);
        [$c, $s, $r1] = [cos($a), sin($a), $i % 5 === 0 ? 92 : 100];
        $ticks .= 'M' . round(150 + $r1 * $c, 1) . ' ' . round(142 + $r1 * $s, 1) . 'L' . round(150 + 110 * $c, 1) . ' ' . round(142 + 110 * $s, 1);
        if ($i % 5 === 0) {
            $words[] = "<text x='" . round(150 + 126 * $c) . "' y='" . round(147 + 122 * $s) . "'>" . number_format(50 + $i * 0.05, 2) . '</text>';
        }
    }
    $arc = function (float $a, float $b, string $class): string {
        [$a, $b] = [deg2rad($a - 90), deg2rad($b - 90)];
        return "<path class='{$class}' d='M" . round(150 + 82 * cos($a), 1) . ' ' . round(142 + 82 * sin($a), 1) . 'A82 82 0 0 1 ' . round(150 + 82 * cos($b), 1) . ' ' . round(142 + 82 * sin($b), 1) . "'/>";
    };
    $next = [];
    for ($i = 0; $i < 90; $i++) {
        $next[] = number_format(grid_hz($r, min($now + $i * 4, ($r['slot'] + 1) * MCC_GRID_SLOT - 1)), 3);
    }
    return "<div class='dial' data-hz='" . implode(',', $next) . "'><svg viewBox='0 0 300 168' role='img' aria-label='Frequency: " . number_format($hz, 2) . " hertz'>" . $arc(-70, -28, 'z-low') . $arc(-28, 28, 'z-ok') . $arc(28, 70, 'z-high')
        . "<path class='ticks' d='{$ticks}'/>" . implode('', $words) . "<g class='needle' style='transform:rotate(" . round($at($hz), 1) . "deg)'><path d='M146.500 146L150 48L153.500 146Z'/></g><circle cx='150' cy='142' r='9'/></svg><p><b data-hz-now>" . number_format($hz, 2) . '</b> Hz</p></div>';
}

/** The day so far: what made it, stacked, and the price under it, with what is expected after now in dashes. Drawn twice, for a wide page and a narrow one. */
function grid_day(array $rows, array $ahead, int $now): string
{
    $all = array_merge($rows, $ahead);
    $s0 = $all[0]['slot'];
    $n = count($all);
    $here = count($rows);
    $order = ['nuke', 'water', 'gas', 'coal', 'peak', 'store', 'cable', 'wind', 'sun'];
    $top = max(1, ...array_map(fn (array $r): int => max($r['demand'], array_sum(array_filter($r['mix'], fn ($v) => $v > 0))), $all)) * 1.05;
    $prices = array_column($all, 'price');
    $ptop = max(120, ...$prices) * 1.08;
    $plow = min(0, ...$prices);
    $out = '';
    foreach (['wide' => [900, 260, 150, 58], 'narrow' => [350, 210, 130, 44]] as $class => [$w, $h1, $h2, $l]) {
        $x = fn (float $i): float => round($l + ($w - $l - 6) * $i / $n, 1);
        $y = fn (float $v): float => round(16 + ($h1 - 20) * (1 - $v / $top), 1);
        $ground = round($y(0));
        $p0 = $h1 + 34;
        $z = fn (float $v): float => round($p0 + $h2 * (1 - ($v - $plow) / ($ptop - $plow)), 1);
        $g = '';
        foreach (range(0, (int)floor($top / 5000)) as $k) {
            $g .= "<path class='rule' d='M{$l} {$y($k * 5000)}H" . ($w - 6) . "'/><text x='" . ($l - 6) . "' y='" . ($y($k * 5000) + 4) . "' text-anchor='end'>" . ($k * 5) . ($k ? ' GW' : '') . '</text>';
        }
        // from the top layer down, each filled to the ground and the next painted over it: half the figures a stack of closed bands would take
        foreach ([[0, $here, 'was'], [$here, $n, 'may']] as [$a, $b, $c]) {
            $stack = '';
            $under = array_fill(0, $n, 0.0);
            foreach ($order as $f) {
                $has = false;
                $d = '';
                $was = null;
                for ($i = $a; $i < $b; $i++) {
                    $mw = max(0, $all[$i]['mix'][$f] ?? 0);
                    $has = $has || $mw > 0;
                    $under[$i] += $mw;
                    $v = round($y($under[$i]));
                    $d .= $v === $was ? '' : ($was === null ? 'M' . $x($a) . " {$ground}" : 'H' . $x($i)) . "V{$v}";
                    $was = $v;
                }
                $stack = $has ? "<path fill='" . MCC_GRID_FUELS[$f][1] . "' d='{$d}H{$x($b)}V{$ground}Z'/>{$stack}" : $stack;
            }
            $g .= $stack === '' ? '' : "<g class='{$c}'>{$stack}</g>";
        }
        $line = function (int $a, int $b, callable $v, callable $to) use ($x, $all): string {
            $d = '';
            for ($i = $a; $i < $b; $i++) {
                $d .= ($d === '' ? 'M' . $x($i) . ' ' : 'V') . $to($v($all[$i])) . 'H' . $x($i + 1);
            }
            return $d;
        };
        $want = fn (array $r): int => $r['demand'];
        $cost = fn (array $r): int => $r['price'];
        $g .= "<path class='want' d='" . $line(0, $here, $want, $y) . "'/>";
        // the price
        $step = $ptop > 450 ? 200 : ($ptop > 200 ? 100 : 50);
        for ($v = 0; $v < $ptop; $v += $step) {
            $g .= "<path class='rule" . ($v === 0 ? ' nil' : '') . "' d='M{$l} {$z($v)}H" . ($w - 6) . "'/><text x='" . ($l - 6) . "' y='" . ($z($v) + 4) . "' text-anchor='end'>\${$v}</text>";
        }
        $ahead && $g .= "<path class='price may' d='" . $line($here - 1, $n, $cost, $z) . "'/>";
        $g .= "<path class='price' d='" . $line(0, $here, $cost, $z) . "'/>";
        for ($i = 0; $i < $n; $i++) {
            $at = ($s0 + $i) * MCC_GRID_SLOT;
            if ((int)date('i', $at) === 0 && (int)date('G', $at) % ($class === 'wide' ? 3 : 6) === 0) {
                $g .= "<text x='{$x($i)}' y='" . ($p0 + $h2 + 20) . "' text-anchor='middle'>" . date('H:i', $at) . '</text>';
            }
        }
        $g .= "<path class='now-l' d='M{$x($here)} 10V" . ($p0 + $h2) . "'/><text class='now-t' x='" . ($x($here) - 5) . "' y='12' text-anchor='end'>Now</text>";
        $out .= "<svg class='{$class}' viewBox='0 0 {$w} " . ($p0 + $h2 + 26) . "' role='img' aria-label='The last day: what was made, by fuel, and the price. It was " . money_formatter(min(array_column($rows, 'price'))) . ' at its lowest, ' . money_formatter(max(array_column($rows, 'price'))) . " at its highest.'>{$g}</svg>";
    }
    $last = $rows[$here - 1]['mix'];
    $key = '';
    foreach (array_reverse($order) as $f) {
        $used = array_filter($all, fn (array $r): bool => ($r['mix'][$f] ?? 0) > 0);
        $key .= $used ? "<li><i style='background:" . MCC_GRID_FUELS[$f][1] . "'></i>" . MCC_GRID_FUELS[$f][0] . ' <b>' . grid_mw(max(0, $last[$f] ?? 0)) . '</b></li>' : '';
    }
    return "<figure class='day'>{$out}<figcaption><ul class='key'>{$key}<li><i class='l'></i>What was wanted</li></ul></figcaption></figure>";
}

/** The merit order as a street: each block as wide as the station is big and as high as it asks, cheapest first, and a line where the city stopped buying. */
function grid_ladder(array $r): string
{
    $blocks = [['Wind', 'wind', -12, max(0, $r['mix']['wind'] ?? 0), max(0, $r['mix']['wind'] ?? 0)], ['Sun', 'sun', -4, max(0, $r['mix']['sun'] ?? 0), max(0, $r['mix']['sun'] ?? 0)]];
    foreach (MCC_GRID_STATIONS as $key => [$name, $fuel, , $mw, $ask]) {
        if (($r['by'][$key] ?? 0) > 0 || grid_out($key, $r['slot']) === null) {
            $blocks[] = [$name, $fuel, $fuel === 'nuke' ? 0 : ($fuel === 'water' ? $ask : (int)round($ask * $r['gas'])), $mw, $r['by'][$key] ?? 0];
        }
    }
    $cable = $r['mix']['cable'] ?? 0;
    $blocks[] = ['The cable', 'cable', $r['far'] + 4, max(MCC_GRID_CABLE, $cable), max(0, $cable)];
    usort($blocks, fn (array $a, array $b): int => $a[2] <=> $b[2]);
    $blocks = array_values(array_filter($blocks, fn (array $b): bool => $b[3] > 60));
    $all = array_sum(array_column($blocks, 3));
    $high = max(array_column($blocks, 2)) * 1.05;
    $out = '';
    foreach (['wide' => [900, 200, 44], 'narrow' => [350, 170, 34]] as $class => [$w, $h, $l]) {
        $x = $l;
        $g = "<text x='" . ($l - 6) . "' y='" . ($h - 2) . "' text-anchor='end'>\$0</text><text x='" . ($l - 6) . "' y='26' text-anchor='end'>\$" . (int)round($high) . '</text>';
        $edge = null;
        foreach ($blocks as [$name, $fuel, $ask, $mw, $run]) {
            $bw = ($w - $l - 4) * $mw / $all;
            $bh = max(5, ($h - 24) * max(0, $ask) / $high);
            $on = min(1, $run / $mw);
            $g .= "<g><title>{$name}: " . number_format($run) . ' of ' . number_format($mw) . " MW, asks \${$ask}</title><rect x='" . round($x, 1) . "' y='" . round($h - $bh, 1) . "' width='" . round(max(1, $bw - 1.5), 1) . "' height='" . round($bh, 1) . "' fill='" . MCC_GRID_FUELS[$fuel][1] . "' opacity='.22'/>"
                . ($on > 0.01 ? "<rect x='" . round($x, 1) . "' y='" . round($h - $bh, 1) . "' width='" . round(max(1, $on * $bw - 1.5), 1) . "' height='" . round($bh, 1) . "' fill='" . MCC_GRID_FUELS[$fuel][1] . "'/>" : '') . '</g>';
            $x += $bw;
        }
        $y = round($h - ($h - 24) * min(1, max(0, $r['price']) / $high), 1);
        $g .= "<path class='price' d='M{$l} {$y}H{$w}'/><text class='now-t' x='" . ($l + 4) . "' y='" . ($y - 6) . "'>Everybody running is paid \${$r['price']}</text>";
        $out .= "<svg class='{$class}' viewBox='0 0 {$w} " . ($h + 4) . "' aria-hidden='true'>{$g}</svg>";
    }
    return "<figure class='ladder'>{$out}</figure>";
}

/** The lines between the cities: [from, to, kV, the most it carries in MW]. */
const MCC_GRID_WIRES = [[1, 8, 400, 3300], [8, 3, 400, 2600], [3, 7, 400, 3000], [7, 11, 400, 3000], [11, 4, 400, 3000], [4, 13, 400, 2600], [13, 6, 400, 2600], [6, 2, 400, 3000], [2, 10, 400, 2600], [10, 1, 400, 3000], [1, 5, 400, 3000], [5, 9, 400, 3000], [9, 4, 400, 3000],
    [8, 12, 400, 3000], [12, 7, 400, 3000], [12, 4, 275, 1600], [14, 2, 275, 1400], [14, 5, 275, 1400], [9, 13, 275, 1400], [2, 9, 275, 1600]];

/** What runs along each of them, in MW, by the ordinary sum: power takes every way there is, and most of it the shortest. Returns [[a, b, kV, most, MW], ...], positive from a to b. */
function grid_flows(array $r): array
{
    $net = array_fill(1, 14, 0.0);
    foreach ($r['by'] as $key => $mw) {
        $net[$key === 'hollow' ? 5 : (MCC_GRID_STATIONS[$key][2] ?? 1)] += $mw;
    }
    foreach (MCC_GRID_WIND as $c => $mw) {
        $net[$c] += $mw * grid_wind_share($r['wind'][$c]);
    }
    foreach (MCC_GRID_SUN as $c => $mw) {
        $net[$c] += $mw * $r['sun'][$c];
    }
    $net[7] += $r['mix']['cable'] ?? 0;
    $over = array_sum($net);
    foreach (MCC_GRID_USE as $c => $use) {
        $net[$c] -= $over * $use / 100;                                        // what is used is what is made
    }
    // B x angle = net, with the last city as the one the others are measured against
    $n = 13;
    $m = array_fill(0, $n, array_fill(0, $n + 1, 0.0));
    $pull = [];
    foreach (MCC_GRID_WIRES as $i => [$a, $b, $kv]) {
        [$ax, $ay] = travel_place($a);
        [$bx, $by] = travel_place($b);
        $pull[$i] = ($kv === 400 ? 100 : 40) / max(40, hypot($ax - $bx, $ay - $by));
        foreach ([[$a, $b], [$b, $a]] as [$p, $q]) {
            if ($p <= $n) {
                $m[$p - 1][$p - 1] += $pull[$i];
                $q <= $n ? $m[$p - 1][$q - 1] -= $pull[$i] : null;
            }
        }
    }
    for ($i = 0; $i < $n; $i++) {
        $m[$i][$n] = $net[$i + 1];
    }
    for ($i = 0; $i < $n; $i++) {
        for ($j = $i + 1; $j < $n; $j++) {
            $f = $m[$j][$i] / $m[$i][$i];
            for ($k = $i; $f != 0 && $k <= $n; $k++) {
                $m[$j][$k] -= $f * $m[$i][$k];
            }
        }
    }
    $at = array_fill(0, $n + 1, 0.0);
    for ($i = $n - 1; $i >= 0; $i--) {
        $v = $m[$i][$n];
        for ($k = $i + 1; $k < $n; $k++) {
            $v -= $m[$i][$k] * $at[$k];
        }
        $at[$i] = $v / $m[$i][$i];
    }
    return array_map(fn (array $w, float $s): array => [...$w, (int)round($s * ($at[$w[0] - 1] - $at[$w[1] - 1]))], MCC_GRID_WIRES, $pull);
}

/** The ring, as it hangs on the wall of the control room: every city, every line, which way it runs and how hard. */
function grid_ring(array $r, int $here): string
{
    $flows = grid_flows($r);
    $lines = '';
    usort($flows, fn (array $a, array $b): int => abs($a[4]) / $a[3] <=> abs($b[4]) / $b[3]);
    foreach ($flows as [$a, $b, $kv, $most, $mw]) {
        [$from, $to] = $mw >= 0 ? [$a, $b] : [$b, $a];
        [$ax, $ay] = travel_place($from);
        [$bx, $by] = travel_place($to);
        $full = min(1.2, abs($mw) / $most);
        $class = $full > 0.9 ? 'hot' : ($full > 0.6 ? 'warm' : '');
        $d = "M{$ax} {$ay}L{$bx} {$by}";
        $lines .= "<g class='l {$class}'><path class='bed' d='{$d}' stroke-width='" . ($kv === 400 ? 9 : 5) . "'/>" . ($full > 0.02 ? "<path class='run' d='{$d}' style='--p:" . round(3.4 - 2.4 * min(1, $full), 1) . "s' stroke-width='" . round(1.5 + 5 * min(1, $full), 1) . "'/>" : '')
            . "<title>" . grid_name($from) . ' to ' . grid_name($to) . ', ' . $kv . ' kV: ' . number_format(abs($mw)) . ' of ' . number_format($most) . ' MW</title></g>';
    }
    $dots = '';
    $side = [1 => [0, -16, 'middle'], 2 => [-2, 32, 'middle'], 3 => [14, -8, 'start'], 4 => [16, 24, 'start'], 5 => [16, -6, 'start'], 6 => [-6, 32, 'middle'], 7 => [16, 6, 'start'], 8 => [0, -16, 'middle'], 9 => [18, -4, 'start'], 10 => [-2, -16, 'middle'], 11 => [14, 22, 'start'], 12 => [-14, 24, 'end'], 13 => [0, 32, 'middle'], 14 => [16, 24, 'start']];
    foreach (MCC_GRID_USE as $c => $use) {
        [$x, $y] = travel_place($c);
        $makes = array_sum(array_map(fn (string $k, int $v): int => (MCC_GRID_STATIONS[$k][2] ?? 0) === $c ? $v : 0, array_keys($r['by']), $r['by'])) + (MCC_GRID_WIND[$c] ?? 0) * grid_wind_share($r['wind'][$c]) + (MCC_GRID_SUN[$c] ?? 0) * $r['sun'][$c];
        $gives = $makes > $r['demand'] * $use / 100;
        $dots .= "<g class='c" . ($gives ? ' gives' : '') . ($c === $here ? ' here' : '') . "'><circle cx='{$x}' cy='{$y}' r='" . round(6 + sqrt($use) * 1.5, 1) . "'/>" . ($gives ? "<path d='M" . ($x - 4) . ' ' . $y . "h8M{$x} " . ($y - 4) . "v8'/>" : '') . "<text x='" . ($x + $side[$c][0]) . "' y='" . ($y + $side[$c][1]) . "' text-anchor='{$side[$c][2]}'>" . e(grid_name($c)) . '</text></g>';
    }
    $worst = end($flows);
    [$from, $to] = $worst[4] >= 0 ? $worst : [$worst[1], $worst[0]];
    $full = (int)round(100 * abs($worst[4]) / $worst[3]);
    return "<div class='ring'><svg viewBox='30 84 800 450' role='img' aria-label='The lines between the cities.'>{$lines}{$dots}</svg></div><p class='quiet'>The hardest worked line is " . e(grid_name($from)) . ' to ' . e(grid_name($to)) . ', at ' . $full . '% of what it can carry. ' . ($full > 90 ? 'It is warm enough to dry socks on.' : ($full > 60 ? 'Somebody is keeping an eye on it.' : 'Nobody is losing sleep over it.')) . ' Cities with a cross in them make more than they use.</p>';
}

/** Three days of one figure as a small curve, for a plant's card and the yard. */
function grid_spark(array $v, string $color): string
{
    if (count($v) < 2) {
        return '';
    }
    [$lo, $hi] = [min(0, ...$v), max(1, ...$v)];
    $w = 200 / (count($v) - 1);
    $pts = implode(' ', array_map(fn (int $i, $n): string => round($i * $w, 1) . ',' . round(38 - 34 * ($n - $lo) / ($hi - $lo), 1), array_keys($v), $v));
    return "<svg class='spark' viewBox='0 0 200 40' preserveAspectRatio='none' aria-hidden='true'><polyline points='{$pts}' fill='none' stroke='{$color}' stroke-width='2' vector-effect='non-scaling-stroke'/></svg>";
}

/** One plant, drawn. $on: it is running. */
function grid_plant_art(string $kind, bool $on = true): string
{
    $c = MCC_GRID_FUELS[MCC_GRID_KINDS[$kind]['fuel']][1];
    $in = match ($kind) {
        'solar' => "<path d='M8 78L34 52H92L112 78Z' fill='#2B2F36'/><path d='M30 74L42 57H62L56 74ZM60 74L66 57H86L88 74Z' fill='#3E78A8' stroke='#CFE2EE' stroke-width='1.500'/><path d='M36 65.500H87M51 57l-8 17M76 57l-2 17' stroke='#CFE2EE'/>" . ($on ? "<circle cx='98' cy='22' r='11' fill='{$c}'/>" : "<circle cx='98' cy='22' r='11' fill='#3B3A3C'/>"),
        'wind' => "<path d='M4 84Q60 62 116 84Z' fill='#2B2F36'/><path d='M57.500 74L59 30H61L62.500 74Z' fill='#B9C3CF'/><g transform='translate(60 30)'><g" . ($on ? " class='turn' style='--t:4s'" : '') . "><path d='M0 0C3-7 2-18 0-27C-2-18-2-7 0 0ZM0 0C5 5 14 11 23 13C17 7 8 2 0 0ZM0 0C-7 2-17 7-23 13C-14 11-5 5 0 0Z' fill='#EDE6D4'/></g><circle r='2.500' fill='{$c}'/></g>",
        'batt' => "<path d='M12 78V40H52V78ZM60 78V40H100V78Z' fill='#39505A'/><path d='M16 46H48M16 52H48M16 58H48M64 46H96M64 52H96M64 58H96' stroke='#22333A' stroke-width='3'/><path d='M22 70h20M70 70h20' stroke='" . ($on ? $c : '#3B3A3C') . "' stroke-width='5'/><path d='M6 80H110' stroke='#3B3A3C' stroke-width='3'/>",
        'peak' => "<path d='M14 78V54L84 48V78Z' fill='#4A4F58'/><path d='M84 78V20H98V78Z' fill='#8D857A'/><path d='M84 26h14v7H84z' fill='{$c}'/><path d='M24 66h10M42 65h10M60 64h10' stroke='" . ($on ? '#F2A65A' : '#2A2A2E') . "' stroke-width='8'/><path d='M6 80H110' stroke='#3B3A3C' stroke-width='3'/>" . ($on ? "<path d='M90 16c-3-8 6-8 3-15' stroke='#A39E92' stroke-width='4' fill='none'/>" : ''),
        'nuke' => "<path d='M20 78V46a20 20 0 0 1 40 0V78Z' fill='#C9CFCB'/><path d='M60 78V56H108V78Z' fill='#6E7672'/><path d='M66 67h8M80 67h8M94 67h8' stroke='" . ($on ? '#F2CF6B' : '#2A2A2E') . "' stroke-width='7'/><path d='M34 78V68h12V78Z' fill='{$c}'/><path d='M6 80H112' stroke='#3B3A3C' stroke-width='3'/>",
        default => "<path d='M0 52H34L42 84H0Z' fill='#2B2F36'/><path d='M84 84L92 52H120V84Z' fill='#2B2F36'/><path d='M30 60C44 60 40 78 60 78S78 60 92 60' stroke='#6B3550' stroke-width='7' fill='none'/><path d='M30 60C44 60 40 78 60 78S78 60 92 60' stroke='{$c}' stroke-width='2.500' stroke-dasharray='5 6' fill='none'" . ($on ? " class='run'" : '') . "/><path d='M10 52V26M4 34H16M110 52V26M104 34H116' stroke='#B9C3CF' stroke-width='2.500'/>",
    };
    return "<svg class='plant-art' viewBox='0 0 120 88' aria-hidden='true'>{$in}</svg>";
}

/** What to know before buying one. */
const MCC_GRID_TIPS = [
    'solar' => 'Panels wear slowly. When everybody&#39;s are earning at noon, noon is worth less.',
    'wind' => 'The Weather page is your friend. Works are best booked for a still day, and a gale takes a week off its life in an evening.',
    'batt' => 'Empty it when people come home and put the kettle on. On windy days, standing by for the frequency can pay better.',
    'peak' => 'It burns gas: it makes money above its fuel, and loses it below. Paid a little every half hour for being there.',
    'nuke' => 'Nothing to mend and nothing to press. If you think next week will be windy and cheap, sell it today at one price.',
    'cable' => 'The Far Shore gets up an hour before us, and its evening comes first too. That is most of the secret.',
];

/** One plant of the player's own: what it is, how it is, and what it can be told. $form makes a form with the page's token. */
function grid_plant_card(array $p, array $r, array $day, int $last, callable $form): string
{
    $k = MCC_GRID_KINDS[$p['kind']] ?? null;
    if ($k === null) {
        return '';
    }
    $key = ['plant' => $p['id']];
    $cond = (int)floor($p['cond'] / 1000);
    $works = $p['out_why'] === 'works';
    $owes = $p['due'] <= -intdiv($p['paid'] * 100 * MCC_GRID_OWES, 100);
    $out = $p['out_why'] !== '' && $p['out_from'] <= $last + 1;
    $when = fn (int $slot): string => date(intdiv($slot, 48) === intdiv($last, 48) ? 'H:i' : 'l H:i', $slot * MCC_GRID_SLOT);
    $status = match (true) {
        $owes => ['bad', 'Stopped. It owes ' . money_formatter((int)ceil(-$p['due'] / 100)) . ', which is as much as anybody will let it'],
        $works && $out => ['off', 'In pieces. The fitters have it until ' . $when($p['out_to'])],
        $works => ['ok', 'Running, and booked for works at ' . $when($p['out_from'])],
        $out => ['bad', 'Tripped. Back at ' . $when($p['out_to']) . ' if nobody touches it'],
        default => [grid_busy($p, $r) ? 'ok' : 'idle', grid_doing($p, $r)],
    };
    $book = [];
    foreach (array_filter(explode(',', $p['book'])) as $d) {
        [$n, $c] = explode(':', $d);
        $book[(int)$n] = (int)$c;
    }
    $yes = $book[intdiv($last, 48) - 1] ?? null;
    $o = "<article class='plant k-{$p['kind']}' id='p{$p['id']}'><header>" . grid_plant_art($p['kind'], $status[0] === 'ok') . '<div><h4>' . grid_plant_name($p) . "</h4><p>{$k['name']}, " . grid_kw($p['kw']) . ', ' . e(grid_name($p['city'])) . "</p><p class='st {$status[0]}'>{$status[1]}.</p></div></header>
<dl><div><dt>In it</dt><dd>" . ($p['due'] < 0 ? '&minus;' : '') . money_formatter(intdiv(abs($p['due']), 100)) . '</dd></div><div><dt>Yesterday</dt><dd>' . ($yes === null ? 'Not yet' : ($yes < 0 ? '&minus;' : '') . money_formatter(intdiv(abs($yes), 100))) . '</dd></div><div><dt>All told</dt><dd>' . ($p['earned'] < 0 ? '&minus;' : '') . money_formatter(intdiv(abs($p['earned']), 100)) . '</dd></div>'
        . ($p['kind'] === 'nuke' ? '' : "<div><dt>Condition</dt><dd>{$cond}% <span class='bar' style='--v:{$cond}%'><i></i></span></dd></div>") . ($p['kind'] === 'batt' ? "<div><dt>In the cells</dt><dd>" . round($p['soc'] / 1000) . "% <span class='bar' style='--v:" . round($p['soc'] / 1000) . "%'><i></i></span></dd></div>" : '') . '</dl>'
        . (count($book) > 2 ? "<div class='week' title='Day by day'>" . grid_spark(array_values($book), MCC_GRID_FUELS[$k['fuel']][1]) . '</div>' : '');
    if ($owes) {
        $o .= $form('<button>Pay what it owes</button>', ['do' => 'pay'] + $key);
    }
    $radio = fn (string $name, string $value, string $on, string $label, string $more): string => "<label><input type='radio' name='{$name}' value='{$value}'" . ($value === $on ? ' checked' : '') . " /><span><b>{$label}</b><small>{$more}</small></span></label>";
    $res = '$' . number_format($r['res'] / 100, 2);
    $hours = function (string $name, int $on, bool $none = false): string {
        $o = $none ? "<option value='no'>Not twice</option>" : '';
        for ($i = 0; $i < 48; $i++) {
            $o .= "<option value='{$i}'" . ($i === $on ? ' selected' : '') . '>' . sprintf('%02d:%02d', intdiv($i, 2), $i % 2 * 30) . '</option>';
        }
        return "<select name='{$name}'>{$o}</select>";
    };
    $wait = in_array($p['kind'], MCC_GRID_DAILY, true) ? grid_wait($p) : 0;
    $tell = "<button class='ghost'" . ($wait > 0 ? ' disabled' : '') . '>Set it</button><small>' . ($wait > 0 ? 'It can be told again at ' . $when($last + $wait) : 'Once a day') . '.</small>';
    switch ($p['kind']) {
        case 'solar':
            $wait = MCC_GRID_TURN - ($last - $p['turned']);
            $other = $p['mode'] === 'noon' ? 'split' : 'noon';
            $o .= "<div class='ask'><p>" . ($p['mode'] === 'noon' ? '<b>They all face the noon sun.</b> The most power there is to be had, at the hour when everybody has some.' : '<b>Half face the morning and half the evening.</b> Less in all, and more of it when people are up.') . '</p>'
                . ($p['turned'] > 0 && $wait > 0 ? "<p class='quiet'>They can be turned again at " . $when($last + $wait) . '.</p>' : $form("<button class='ghost'>" . ($other === 'split' ? 'Turn them to the morning and the evening' : 'Turn them all to noon') . '</button>', ['do' => 'set', 'mode' => $other] + $key)) . '</div>';
            break;
        case 'wind':
            $o .= $form("<fieldset class='pick'><legend>When it blows a gale</legend>" . $radio('mode', 'early', $p['mode'], 'Stop early', 'Feather the blades and miss the best of it') . $radio('mode', 'late', $p['mode'], 'Stay up there', 'Paid to the last gust, and shaken to bits by it') . "</fieldset><button class='ghost'>Set it</button>", ['do' => 'set'] + $key, 'ask');
            break;
        case 'peak':
            $fuel = (int)round($r['gas'] * 1.4);
            $o .= $form("<fieldset class='pick'><legend>When it runs</legend>" . $radio('mode', 'run', $p['mode'], 'When the price is right', "Its fuel costs \${$fuel} a megawatt hour today. Starting it cold costs too") . $radio('mode', 'reserve', $p['mode'], 'Stand by', "{$res} a megawatt for each hour of waiting, and extra when the frequency drops")
                . "</fieldset><label class='bid'>Start at <span>\$</span><input type='number' name='bid' value='{$p['bid']}' min='1' max='" . MCC_GRID_TOP . "' inputmode='numeric' /> a megawatt hour</label>{$tell}", ['do' => 'set'] + $key, 'ask');
            break;
        case 'batt':
            [$one, $two] = array_pad(explode(',', $p['plan']), 2, '');
            [$i1, $o1] = array_map('intval', explode('-', $one . '-0'));
            [$i2, $o2] = $two === '' ? [-1, 34] : array_map('intval', explode('-', $two));
            $o .= $form(grid_plan_art($p, $day) . "<fieldset class='pick'><legend>What it does</legend>" . $radio('mode', 'trade', $p['mode'], 'Buy and sell', 'By the clock, below') . $radio('mode', 'reserve', $p['mode'], 'Stand by', "{$res} a megawatt for each hour of waiting, and extra when the frequency drops")
                . "</fieldset><div class='clock'><label>Fill from " . $hours('in1', $i1) . '</label><label>Empty from ' . $hours('out1', $o1) . "</label><label>Fill again from " . $hours('in2', $i2, true) . '</label><label>and empty from ' . $hours('out2', $o2) . "</label></div>{$tell}<p class='quiet'>Filling takes two and a half hours, emptying two. A second round wears it twice as fast.</p>", ['do' => 'set'] + $key, 'ask');
            break;
        case 'nuke':
            $fix = $p['mode'] === 'ahead' ? 0 : grid_ahead_now($last);
            $o .= "<div class='ask'>" . ($p['mode'] === 'ahead' ? "<p><b>Sold ahead at \${$p['fix']} a megawatt hour</b> until " . date('l j F, H:i', $p['fix_to'] * MCC_GRID_SLOT) . '. The price this half hour is $' . $r['price'] . '.</p>' : "<p><b>It takes each half hour as it comes.</b> The desk will buy the next week of it at <b>\${$fix}</b>, whatever happens. This half hour is \${$r['price']}.</p>"
                . $form("<button class='ghost'>Sell the week at \${$fix}</button>", ['do' => 'set', 'mode' => 'ahead'] + $key)) . '</div>';
            break;
        default:
            $q = '';
            $chunks = [[], [], [], []];
            foreach ($day as $d) {
                $chunks[intdiv((int)date('G', $d['slot'] * MCC_GRID_SLOT), 6)][] = $d;
            }
            foreach (MCC_GRID_QUARTERS as $i => $name) {
                $ours = $chunks[$i] ? (int)round(array_sum(array_column($chunks[$i], 'price')) / count($chunks[$i])) : 0;
                $far = $chunks[$i] ? (int)round(array_sum(array_column($chunks[$i], 'far')) / count($chunks[$i])) : 0;
                $q .= "<label><span>{$name}<small>Here \${$ours}, there \${$far}</small></span><select name='q{$i}'>";
                foreach (['i' => 'Bring it here', 'o' => 'Send it there', '-' => 'Nothing'] as $v => $words) {
                    $q .= "<option value='{$v}'" . (($p['plan'][$i] ?? '-') === $v ? ' selected' : '') . ">{$words}</option>";
                }
                $q .= '</select></label>';
            }
            $o .= $form("<div class='quarters'>{$q}</div>{$tell}<p class='quiet'>The prices are what each quarter averaged over the last day.</p>", ['do' => 'set'] + $key, 'ask');
    }
    if ($p['kind'] !== 'nuke') {
        $opts = '';
        foreach (grid_works_when($last) as $v => [$words, $slot]) {
            $opts .= "<option value='{$v}'>{$words}</option>";
        }
        $o .= "<details><summary>Works, and selling</summary>" . ($works ? "<p>The fitters are booked. It comes back as good as new.</p>" : ($cond > 97 ? '<p>There is nothing wrong with it worth taking a spanner to.</p>'
            : $form('<p>' . ($k['works'][0] / 2) . ' hours out, and it comes back as new. ' . money_formatter(grid_works_price($p)) . ".</p><label>Start <select name='when'>{$opts}</select></label><button class='ghost'>Send the fitters in</button>", ['do' => 'works'] + $key)));
    } else {
        $o .= '<details><summary>Selling</summary>';
    }
    return $o . ($p['mode'] === 'ahead' ? '<p>It cannot be sold while its week is.</p>' : $form('<p>It would fetch ' . money_formatter(grid_resale($p)) . ($p['due'] >= 100 ? ', and you keep what is in it' : '') . ".</p><button class='danger'>Sell it</button>", ['do' => 'sell'] + $key)) . '</details></article>';
}

/** Whether there is anything going on in it. */
function grid_busy(array $p, array $r): bool
{
    return $p['mode'] === 'reserve' || match ($p['kind']) {
        'solar' => $r['price'] > 0 && ($r['sun'][$p['city']] ?? 0) >= 0.01, 'wind' => $r['price'] > 0 && grid_wind_share($r['wind'][$p['city']] ?? 0, $p['mode'] === 'late' ? 1.5 : 1.16) >= 0.01, 'peak' => $r['price'] >= $p['bid'],
        'nuke' => ($r['by'][grid_set_of($p['city'])] ?? 0) > 0, 'cable' => !str_contains(grid_doing($p, $r), 'Nothing'), default => true };
}

/** What one is doing this minute, in a few words. */
function grid_doing(array $p, array $r): string
{
    $half = (int)date('G', $r['slot'] * MCC_GRID_SLOT) * 2 + intdiv((int)date('i', $r['slot'] * MCC_GRID_SLOT), 30);
    if ($p['mode'] === 'reserve') {
        return $r['trip'] !== '' ? 'Called on, and holding the frequency up' : 'Standing by, and paid for it';
    }
    $paid = 'at $' . $r['price'] . ' a megawatt hour';
    $of = fn (float $s): string => grid_kw((int)round($p['kw'] * $s)) . ' of it running, ' . $paid;
    switch ($p['kind']) {
        case 'solar':
            $s = $r['sun'][$p['city']] ?? 0;
            return $r['price'] <= 0 ? 'Switched off: nobody is paying' : ($s < 0.01 ? 'Dark. It is thinking about breakfast' : $of($s));
        case 'wind':
            $b = $r['wind'][$p['city']] ?? 0;
            return $r['price'] <= 0 ? 'Switched off: nobody is paying' : ($b < 0.01 ? 'Not a breath. It is standing still' : (grid_wind_share($b, $p['mode'] === 'late' ? 1.5 : 1.16) == 0 ? 'Feathered: it is blowing too hard' : $of(grid_wind_share($b))));
        case 'batt':
            $w = grid_battery_plan($p['plan'])[$half];
            return $w < 0 ? ($p['soc'] >= 100000 ? 'Full' : "Filling, {$paid}") : ($w > 0 ? ($p['soc'] <= 0 ? 'Empty' : "Emptying, {$paid}") : ($p['soc'] > 50000 ? 'Full, and waiting' : 'Waiting for its hour'));
        case 'peak':
            return $r['price'] >= $p['bid'] ? "Running, {$paid}" : "Cold. It starts at \${$p['bid']}, and the price is \${$r['price']}";
        case 'nuke':
            $set = grid_set_of($p['city']);
            return ($r['by'][$set] ?? 0) > 0 ? 'Humming' : 'The set is down, and so is your slice of it';
        default:
            $w = $p['plan'][intdiv($half, 12)] ?? '-';
            return $w === '-' ? 'Nothing in it this quarter' : ($w === 'i' ? 'Bringing power in' : 'Sending power out') . ": \${$r['price']} here, \${$r['far']} there";
    }
}

/** Yesterday's price by the hour of the day, with the hours a battery fills and empties marked on it. js/page/grid.js moves the marks as the hours are chosen. */
function grid_plan_art(array $p, array $day): string
{
    $by = array_fill(0, 48, null);
    foreach ($day as $d) {
        $by[(int)date('G', $d['slot'] * MCC_GRID_SLOT) * 2 + intdiv((int)date('i', $d['slot'] * MCC_GRID_SLOT), 30)] = $d['price'];
    }
    $got = array_filter($by, fn ($v) => $v !== null);
    [$lo, $hi] = [min(0, ...$got ?: [0]), max(100, ...$got ?: [100])];
    $plan = grid_battery_plan($p['plan']);
    $o = '';
    foreach ($by as $i => $v) {
        $hgt = max(2, round(70 * (($v ?? 0) - $lo) / ($hi - $lo), 1));
        $o .= "<rect x='" . $i * 10 . "' y='" . (72 - $hgt) . "' width='9' height='{$hgt}' class='" . ($plan[$i] < 0 ? 'in' : ($plan[$i] > 0 ? 'out' : '')) . "'/>";
    }
    return "<div class='plan'><svg viewBox='0 0 480 74' preserveAspectRatio='none' role='img' aria-label='The last day of prices, hour by hour, with the hours it fills and empties'>{$o}</svg><p><span>Midnight</span><span>6</span><span>Noon</span><span>6</span><span>Midnight</span></p><p class='key'><i class='in'></i> filling <i class='out'></i> emptying. The bars are the last day&#39;s prices, up to \$" . (int)$hi . '</p></div>';
}

/** The whole thing for somebody who has never thought about it: from the station to the kettle, and the eight words that matter. */
function grid_plain_words(): string
{
    $steps = [['400,000', 'V', 'Between cities. The big towers.', 'Birds sit on one wire and are fine. Do not take that as advice.'], ['132,000', 'V', 'Round the edge of a city.', 'Same idea, shorter towers, nearer the allotments.'], ['33,000', 'V', 'Into a district.', 'Behind a green fence, with a sign nobody has ever needed to read twice.'],
        ['11,000', 'V', 'Down the road.', 'The brick hut that hums, with the ivy on it.'], ['230', 'V', 'Your kettle.', 'And half the city&#39;s kettles at the same moment, which is the whole difficulty.']];
    $o = "<p class='lede'>Electricity cannot be put on a shelf. What is made has to be what is used, every second, for ever. Everything else here follows from that.</p><section><h4>How it gets to you</h4><ol class='volts'>";
    foreach ($steps as $i => [$v, $u, $where, $line]) {
        $o .= "<li style='--n:{$i}'><b>{$v} <i>{$u}</i></b><span>{$where}<small>{$line}</small></span></li>";
    }
    $o .= "</ol><p class='quiet'>High to travel, because the same power at a higher voltage needs less current, and it is the current that is lost as heat. A transformer steps it down at each door. In a substation the lines meet on a thick bar, the busbar, and a breaker can cut any one of them off faster than you can blink.</p></section><section class='words'><h4>The words</h4><dl>";
    foreach (['Frequency' => 'Fifty beats a second, everywhere at once. Use more than is made and every machine in the city slows down together, and the needle drops. At 48.8 whole districts are cut off by themselves, to save the rest.',
        'Inertia' => 'The big sets weigh hundreds of tonnes and do not like to stop. When something trips, that weight carries everybody for a few seconds. Panels weigh nothing, so on a bright windy day the needle falls faster.',
        'Reserve' => 'Plant that is paid to do nothing, ready to do something at once. When a station trips it is the reserve that catches the city. The less weight there is spinning, the better it pays.',
        'The half hour' => 'Power is bought and sold in half hours. When one begins, its gate is shut: what you change now counts from the next.',
        'The merit order' => 'The cheapest runs first, then the next, until there is enough. The last one needed sets the price, and everybody who is running is paid it. That is why a windy night is cheap and a still, frozen one is not.',
        'Less than nothing' => 'Some stations cannot stop for an afternoon, and some are paid to blow whatever happens. When there is more than anybody wants, the price goes under nothing, and people with batteries become unbearable.',
        'The cable' => 'A line under the water to the Far Shore, whose prices are not ours. Power goes to whoever is paying more.',
        'Black start' => 'If all of it ever stops, most stations need power to make power. A few with a diesel, or a dam, go first, and wake the rest one at a time. Hospitals before water, water before streets, streets before anybody&#39;s hot tub.'] as $word => $says) {
        $o .= "<div><dt>{$word}</dt><dd>{$says}</dd></div>";
    }
    return $o . "</dl></section><section><h4>And you</h4><p>Own a piece of it, and you are paid by the half hour like everybody else. Each kind of plant wants something different: panels want turning, a battery wants the right hours, a peaker wants a price. All of them wear, and works are cheapest when there was nothing to earn anyway.</p><a class='btn' href='grid.php?t=yard'>See what is for sale</a></section>";
}
