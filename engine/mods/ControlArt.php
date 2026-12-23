<?php
declare(strict_types=1);

/** LMCodes: the drawings of the control room and the field (control.php). Everything is drawn from the state it is given; nothing here decides anything. */

/** Points as a path. */
function control_path(array $xy): string
{
    $o = '';
    foreach ($xy as $i => [$x, $y]) {
        $o .= ($i ? 'L' : 'M') . round($x, 1) . ' ' . round($y, 1);
    }
    return $o;
}

/** A house front with its windows lit or not: 26 wide, standing on $y. $n makes it a different house. */
function control_house(float $x, float $y, bool $lit, int $n): string
{
    $h = 20 + $n * 7 % 12;
    $w = $lit ? '#F2C14E' : '#0C0F14';
    $o = "<path class='ho' d='M{$x} {$y}v-{$h}l12-9 12 9v{$h}z'/><path fill='{$w}' d='M" . ($x + 4) . ' ' . ($y - $h + 4) . 'h6v6h-6z';
    return $o . ($n % 3 ? 'M' . ($x + 14) . ' ' . ($y - $h + 4) . 'h6v6h-6z' : '') . ($n % 2 ? 'M' . ($x + 4) . ' ' . ($y - 10) . 'h6v6h-6z' : '') . "'/>";
}

/** The room: a wall with the network on it, a long desk, whoever is on, and the city through the glass. $f: what the big figure says. */
function control_room(float $f, string $caption, int $seed = 3): string
{
    $r = art_random($seed * 7 + 5);
    $city = '';
    for ($x = 652; $x < 900; $x += $w) {
        $w = $r(22, 40);
        $h = $r(60, 150);
        $city .= "<path fill='#1B2430' d='M{$x} 214v-{$h}h" . ($w - 3) . "v{$h}z'/>";
        for ($wy = 214 - $h + 8; $wy < 204; $wy += 13) {
            for ($wx = $x + 4; $wx < $x + $w - 8; $wx += 8) {
                if ($r(0, 9) < 5) {
                    $city .= "<path fill='" . ($r(0, 5) ? '#E3B53A' : '#8FA6C6') . "' d='M{$wx} {$wy}h4v6h-4z'/>";
                }
            }
        }
    }
    $lamps = '';
    foreach ([[92, 70], [180, 70], [180, 128], [268, 128], [92, 176], [268, 176], [446, 70], [540, 70], [540, 128], [446, 176], [596, 176]] as $i => [$x, $y]) {
        $lamps .= "<circle cx='{$x}' cy='{$y}' r='6.5' fill='" . ($i % 5 === 3 ? '#EF6A62' : '#E3B53A') . "'/>";
    }
    $needle = max(-62, min(62, ($f - 50) * 124));
    $person = fn (int $x, string $hair, string $coat, string $more = ''): string => "<path fill='{$coat}' d='M" . ($x - 34) . " 300c0-44 12-58 34-58s34 14 34 58z'/><path fill='{$hair}' d='M" . ($x - 17) . ' 226c0-26 6-34 17-34s17 8 17 34c0 14-7 20-17 20s-17-6-17-20z\'/>' . $more;
    return "<svg class='ct-room' viewBox='0 0 900 340' role='img' aria-label='" . e($caption) . "'><path fill='#13201D' d='M0 0h900v340H0z'/><path fill='#0D1614' d='M0 236h900v104H0z'/>"
        . "<path fill='#1C2E2A' d='M34 26h586v196H34z'/><path fill='none' stroke='#2F4A43' stroke-width='2' d='M34 26h586v196H34zM148 26v196M262 26v196M376 26v196M490 26v196'/>"
        . "<g fill='none' stroke='#C9C3AE' stroke-width='4'><path d='M60 70h250M60 128h60M150 128h170M60 176h250M92 70v58M180 70v58M268 128v48M416 70h186M416 176h186M446 70v106M540 70v58h62'/></g><g fill='none' stroke='#E3B53A' stroke-width='4'><path d='M180 128v48h-88M540 128v48'/></g>{$lamps}"
        . "<path fill='#0A1110' d='M296 40h126v124H296z'/><path fill='none' stroke='#C9C3AE' stroke-width='3' d='M296 40h126v124H296z'/><path fill='none' stroke='#5D6F69' stroke-width='3' d='M318 116a46 46 0 0 1 82 0'/><path stroke='#EF6A62' stroke-width='4' d='M359 122V66' transform='rotate({$needle} 359 122)'/><circle cx='359' cy='122' r='6' fill='#C9C3AE'/><text class='ct-n' x='359' y='154' text-anchor='middle'>" . number_format($f, 2) . '</text>'
        . "<path fill='#0B1118' d='M648 26h252v190H648z'/><circle cx='834' cy='64' r='17' fill='#D9D2BD'/>{$city}<path fill='none' stroke='#2F4A43' stroke-width='9' d='M648 26h260v192H648zM772 26v190'/>"
        . $person(196, '#7E8288', '#2F4A3B', "<path fill='none' stroke='#A3302F' stroke-width='7' d='M176 292q-40 14-30 40'/>") . $person(470, '#1C1A20', '#2A2930') . $person(604, '#B3552A', '#24242A', "<path stroke='#E3B53A' stroke-width='4' d='M586 214l-14-6'/>")
        . "<path fill='#25352F' d='M0 286h900v14H0z'/><path fill='#182420' d='M0 300h900v40H0z'/><g fill='#D9D2BD'><path d='M300 286v-14h30v14zM312 272v-9q0-9 14-9' /><path d='M690 286v-20h22v20zM712 270h7v10h-7'/></g><path fill='none' stroke='#D9D2BD' stroke-width='3' d='M694 258q-5-7 0-13M704 258q-5-7 0-13'/><path fill='#A3302F' d='M394 278h36l6 8h-48z'/><path fill='none' stroke='#A3302F' stroke-width='6' d='M388 274q24-16 48 0'/></svg>";
}

/** The dial: 49 to 51, with the part that is allowed drawn on it. */
function desk_dial(float $f): string
{
    $at = fn (float $v): float => max(-78, min(78, ($v - 50) * 78));
    $arc = function (float $from, float $to, float $r) use ($at): string {
        $p = fn (float $v): string => round(150 + $r * sin(deg2rad($at($v))), 1) . ' ' . round(150 - $r * cos(deg2rad($at($v))), 1);
        return 'M' . $p($from) . "A{$r} {$r} 0 0 1 " . $p($to);
    };
    $ticks = '';
    for ($i = -10; $i <= 10; $i++) {
        $a = $at(50 + $i / 10);
        $ticks .= "<path d='M150 " . ($i % 5 ? 34 : 28) . "V42' transform='rotate({$a} 150 150)'/>";
    }
    $n = '';
    foreach ([49, 49.5, 50, 50.5, 51] as $v) {
        $a = deg2rad($at($v));
        $n .= "<text x='" . round(150 + 134 * sin($a), 1) . "' y='" . round(155 - 134 * cos($a), 1) . "' text-anchor='middle'>" . ($v == (int)$v ? (int)$v : $v) . '</text>';
    }
    return "<svg class='ct-dial' viewBox='0 0 300 176' role='img' aria-label='" . number_format($f, 2) . " hertz'><path class='bad' d='" . $arc(49, 49.5, 104) . $arc(50.5, 51, 104) . "'/><path class='mid' d='" . $arc(49.5, 49.8, 104) . $arc(50.2, 50.5, 104) . "'/><path class='ok' d='" . $arc(49.8, 50.2, 104) . "'/><g class='tk'>{$ticks}</g><g class='tn'>{$n}</g><path class='nd' d='M147 150L150 46l3 104z' style='transform:rotate(" . round($at($f), 1) . "deg)' data-dial/><circle cx='150' cy='150' r='11' class='hub'/></svg>";
}

/** Where the needle has been: the last five minutes, or the whole hour. */
function desk_trace(array $trace, string $label, int $h = 120): string
{
    $lo = min(49.7, min($trace ?: [50]) - 0.05);
    $hi = max(50.3, max($trace ?: [50]) + 0.05);
    $y = fn (float $v): float => 8 + ($hi - $v) / ($hi - $lo) * ($h - 16);
    $n = max(1, count($trace) - 1);
    $p = [];
    foreach (array_values($trace) as $i => $v) {
        $p[] = [40 + $i / $n * 554, $y($v)];
    }
    $g = '';
    foreach ([49.0, 49.5, 49.8, 50.0, 50.2, 50.5, 51.0] as $v) {
        if ($v > $lo && $v < $hi) {
            $g .= "<path class='g" . ($v === 50.0 ? ' g0' : '') . "' d='M40 " . round($y($v), 1) . "H594'/><text x='34' y='" . round($y($v) + 4, 1) . "' text-anchor='end'>" . $v . '</text>';
        }
    }
    return "<svg class='ct-trace' viewBox='0 0 600 {$h}' role='img' aria-label='" . e($label) . "'><path class='in' d='M40 " . round($y(min($hi, 50.2)), 1) . 'H594V' . round($y(max($lo, 49.8)), 1) . "H40z'/>{$g}<path class='tr' pathLength='100' d='" . control_path($p) . "' data-trace/></svg>";
}

/** What is wanted for the next half hour, and what there will be if nothing more is done. $see: [[minutes, demand, wind, band], ...], $plan: what is made without the wind. */
function desk_ahead(array $see, int $plan, array $times): string
{
    $all = [];
    foreach ($see as [, $d, $w, $b]) {
        array_push($all, $d - $b, $d + $b, $plan + $w);
    }
    $lo = floor((min($all) - 30) / 100) * 100;
    $hi = ceil((max($all) + 30) / 100) * 100;
    $y = fn (float $v): float => 12 + ($hi - $v) / max(1, $hi - $lo) * 150;
    $x = fn (int $i): float => 48 + $i * (540 / max(1, count($see) - 1));
    $up = $down = $mid = $made = [];
    $t = $g = '';
    foreach ($see as $i => [, $d, $w, $b]) {
        $up[] = [$x($i), $y($d - $b)];
        array_unshift($down, [$x($i), $y($d + $b)]);
        $mid[] = [$x($i), $y($d)];
        $made[] = [$x($i), $y($plan + $w)];
        $t .= "<text x='" . round($x($i)) . "' y='184' text-anchor='" . ($i === 0 ? 'start' : ($i === count($see) - 1 ? 'end' : 'middle')) . "'>{$times[$i]}</text>";
    }
    $step = $hi - $lo > 500 ? 200 : 100;
    for ($v = $lo; $v <= $hi; $v += $step) {
        $g .= "<path class='g' d='M48 " . round($y($v), 1) . "H588'/><text x='42' y='" . round($y($v) + 4, 1) . "' text-anchor='end'>" . number_format($v) . '</text>';
    }
    return "<svg class='ct-ahead' viewBox='0 0 600 190' role='img' aria-label='Expected demand, and what there will be if nothing more is done'>{$g}<path class='band' d='" . control_path([...$up, ...$down]) . "z'/><path class='mid' d='" . control_path($mid) . "'/><path class='made' d='" . control_path($made) . "'/>{$t}</svg>";
}

/** The network in a black start, as a map of lamps. */
function black_map(array $s): string
{
    $o = $lines = '';
    foreach (MCC_BLACK_LINES as $k => [$a, $z]) {
        [, $x1, $y1] = MCC_BLACK_PLACES[$a];
        [, $x2, $y2] = MCC_BLACK_PLACES[$z];
        $on = in_array($k, $s['lines'], true);
        $lines .= "<path class='" . ($on ? 'on' : ($k === $s['down'] ? 'dn' : '')) . "' d='M{$x1} {$y1}L{$x2} {$y2}'/>";
        if ($k === $s['down']) {
            [$mx, $my] = [($x1 + $x2) / 2, ($y1 + $y2) / 2];
            $lines .= "<path class='x' d='M" . ($mx - 8) . ' ' . ($my - 8) . 'l16 16m0-16l-16 16\'/>';
        }
    }
    foreach (MCC_BLACK_PLACES as $k => [$name, $x, $y]) {
        $live = in_array($k, $s['live'], true);
        $blocks = array_filter(MCC_BLACK_BLOCKS, fn (array $b): bool => $b[0] === $k);
        $i = 0;
        $o .= "<g class='pl" . ($live ? ' live' : '') . "'><circle cx='{$x}' cy='{$y}' r='21'/>" . ($k === 'q' ? "<path class='sy' d='M" . ($x - 10) . ' ' . ($y + 7) . "l10-15 10 15z'/>" : ($k === 'c' ? "<path class='sy' d='M" . ($x - 9) . ' ' . $y . "q5-9 9 0t9 0' fill='none'/>" : "<path class='sy' d='M" . ($x + 2) . ' ' . ($y - 11) . "l-9 13h7l-2 9 9-13h-7z'/>")) . '</g>';
        foreach ($blocks as $b => $row) {
            $on = in_array($b, $s['on'], true);
            $wx = $x - count($blocks) * 9 + 1 + $i * 18;
            $o .= "<g class='bl" . ($on ? ' on' : (in_array($b, $s['missed'], true) ? ' dry' : '')) . "'><path d='M{$wx} " . ($y + 27) . "h15v13h-15z'/>" . ($row[5] > 0 ? "<path class='cr' d='M" . ($wx + 7.5) . ' ' . ($y + 29.5) . 'v8m-4-4h8\'/>' : '') . '</g>';
            $i++;
        }
        $o .= "<text x='{$x}' y='" . ($y - 28) . "' text-anchor='middle'>{$name}</text>";
    }
    return "<svg class='ct-black' viewBox='0 0 510 400' role='img' aria-label='The network. " . count($s['lines']) . ' lines live, ' . count($s['on']) . " blocks on'><g class='ln'>{$lines}</g>{$o}</svg>";
}

/** A synchroscope: how far apart two systems are, and which way and how fast the needle goes. */
function black_dial(array $d): string
{
    [$at, $turn] = $d;
    $a = deg2rad($at);
    $trail = '';
    for ($i = 1; $i <= 4; $i++) {                                      // where the needle has just been
        $b = deg2rad($at - $turn * 7 * $i);
        $trail .= "<path opacity='" . (0.6 - $i * 0.13) . "' d='M60 60L" . round(60 + 40 * sin($b), 1) . ' ' . round(60 - 40 * cos($b), 1) . "'/>";
    }
    $say = 'The needle is ' . ((abs($at) <= 20) ? ($at < -2 ? 'just before' : ($at > 2 ? 'just past' : 'at')) : 'nowhere near') . ' twelve, going ' . ($turn > 0 ? 'clockwise' : 'backwards') . (abs($turn) > 2 ? ', fast' : ', slowly');
    return "<svg class='ct-sync' viewBox='0 0 120 120' role='img' aria-label='{$say}'><circle cx='60' cy='60' r='52'/><path class='tw' d='M60 8v14'/><g class='tl'>{$trail}</g><path class='nd' d='M60 60L" . round(60 + 44 * sin($a), 1) . ' ' . round(60 - 44 * cos($a), 1) . "'/><circle class='hub' cx='60' cy='60' r='5'/></svg>";
}

/** Where a station stands on the map of a feeder: it goes across, down, and back. 0 is one end, count + 1 the other. */
function fault_at(int $i, int $n): array
{
    $row = intdiv($i, 3);
    $col = $i % 3;
    return [70 + ($row % 2 ? 2 - $col : $col) * 130, 62 + $row * 118];
}

/** The feeder as streets: huts with houses round them, lit or not, the switches at each, and the van. */
function fault_map(array $s): string
{
    $n = count($s['st']);
    $live = fault_live($s)['live'];
    $rows = intdiv($n + 1, 3) + 1;
    $h = 62 + ($rows - 1) * 118 + 62;
    $o = $c = '';
    for ($j = 0; $j <= $n; $j++) {
        [$x1, $y1] = fault_at($j, $n);
        [$x2, $y2] = fault_at($j + 1, $n);
        $feed = ($s['a'] && $j === 0) || ($s['b'] && $j === $n) || (isset($live[$j]) && $s['st'][$j]['r']) || (isset($live[$j + 1]) && $s['st'][$j + 1]['l']);
        $cls = in_array($j, $s['known'], true) ? 'dug' : ($feed ? 'on' : '');
        if (!empty($s['over']) && $j === $s['bad']) {
            $cls = 'bad';
        }
        $edge = $y1 === $y2 ? 0 : ($x1 > 200 ? 383 : 17);              // down a side street, clear of the names
        $c .= "<path class='{$cls}' d='M{$x1} {$y1}" . ($edge ? "H{$edge}V{$y2}H{$x2}" : "L{$x2} {$y2}") . "'/>";
        foreach ([[$j, 'r', $x1, $y1, $x2, $y2], [$j + 1, 'l', $x2, $y2, $x1, $y1]] as [$i, $side, $ax, $ay, $bx, $by]) {   // a gap where a switch is open
            $open = $i === 0 ? !$s['a'] : ($i === $n + 1 ? !$s['b'] : !$s['st'][$i][$side]);
            $dx = $bx <=> $ax;
            $dy = $by <=> $ay;
            [$px, $py] = $edge ? [$edge, $ay + $dy * 26] : [$ax + $dx * 49, $ay];
            $o .= $open ? "<g class='sw op'><circle cx='{$px}' cy='{$py}' r='8'/><path d='M" . ($px - 4) . ' ' . ($py + 4) . "l8-8'/></g>" : "<g class='sw'><circle cx='{$px}' cy='{$py}' r='5'/></g>";
        }
    }
    for ($i = 0; $i <= $n + 1; $i++) {
        [$x, $y] = fault_at($i, $n);
        if ($i === 0 || $i === $n + 1) {
            $on = $i === 0 ? $s['a'] : $s['b'];
            $o .= "<g class='end" . ($on ? ' on' : '') . "'><path d='M" . ($x - 24) . ' ' . ($y - 20) . "h48v40h-48z'/><path class='z' d='M" . ($x + 3) . ' ' . ($y - 13) . "l-11 15h8l-3 11 11-15h-8z'/></g>";
            continue;
        }
        $p = $s['st'][$i];
        $lit = isset($live[$i]);
        $o .= "<g class='hut" . ($lit ? ' on' : '') . "'>" . control_house($x - 40, $y + 20, $lit, $i * 5 + 1) . control_house($x + 16, $y + 20, $lit, $i * 3 + 2) . "<path class='h' d='M" . ($x - 14) . ' ' . ($y + 20) . "v-24h28v24z'/><path class='f' d='M" . ($x - 7) . ' ' . ($y + 1) . "h14v9h-14z'/>";
        if ($p['read']) {
            $o .= $p['flag'] === 'dud' ? "<text x='{$x}' y='" . ($y + 9.5) . "' text-anchor='middle'>?</text>" : "<path class='" . ($p['flag'] === 'yes' ? 'fy' : 'fn') . "' d='M" . ($x - 5) . ' ' . ($y + ($p['flag'] === 'yes' ? 2.5 : 5)) . 'h10v' . ($p['flag'] === 'yes' ? '6' : '1.5') . "h-10z'/>";
        }
        $o .= '</g>' . (empty($s['over']) ? '' : "<text class='nm' x='{$x}' y='" . ($y + 36) . "' text-anchor='middle'>{$p['name']}</text>");
    }
    [$vx, $vy] = fault_at($s['at'], $n);
    $van = !empty($s['over']) ? '' : "<g class='van' transform='translate(" . ($vx - 23) . ' ' . ($vy + 21) . ")'><path class='b' d='M0 0h30l10 8v10H0z'/><path class='w' d='M31 2l7 6h-7z'/><path class='p' d='M4 5h20v3H4z'/><circle cx='9' cy='18' r='4'/><circle cx='31' cy='18' r='4'/></g>";
    return "<svg class='ct-map' viewBox='0 0 400 {$h}' role='img' aria-label='The feeder: " . count($live) . " of {$n} stations have light'><g class='cb'>{$c}</g>{$o}{$van}</svg>";
}

/** The drawing for a switching job. It shows where every handle stands, and what has been proved and earthed: not what is live, which is for the player to find out. */
function switch_drawing(array $s, array $j): string
{
    $lit = switch_live($j, $s['on']);
    $o = $t = '';
    foreach ($j['wire'] as $n => $d) {
        $o .= "<path class='wi" . (isset($s['earth'][$n]) ? ' ea' : '') . "' d='{$d}'/>";
    }
    foreach ($j['src'] as $n => $name) {                               // where it comes from: an arrow in
        preg_match('/^M(-?[\d.]+) ([\d.]+)(?:V([\d.]+)|H([\d.]+))/', $j['wire'][$n] ?? '', $m);
        if ($n === 'i') {
            $m = [0, 34, 372];
        } elseif ($n === 'k') {
            $m = [0, 376, 404];
        } elseif ($n === 'g') {
            $m = [0, 200, 404];
        }
        if ($m) {
            [$x, $y] = [(float)$m[1], (float)$m[2]];
            $down = $y < 200;
            $bar = isset($m[4]) && $m[4] !== '';
            $x = $bar ? ($x + (float)$m[4]) / 2 : $x;
            $o .= "<path class='src' d='M" . ($x - 9) . ' ' . ($y + ($down ? -12 : 12)) . 'h18l-9 ' . ($down ? 12 : -12) . "z'/>";
            $t .= "<text class='sm' x='" . max(6, min(394, $x + ($x > 200 ? 13 : 13))) . "' y='" . ($y + ($down ? -3 : 11)) . "' text-anchor='" . ($x > 300 ? 'end' : 'start') . "'" . ($x > 300 ? " dx='-26'" : '') . ">{$name}</text>";
        }
    }
    foreach ($j['load'] as $n => [, $name]) {
        [$x, $y] = ['l' => [130, 404], 'p' => $s['job'] === 'line' ? [28, 84] : [200, 366], 'q' => [372, 84], 'w' => [326, 276], 'f' => [124, 372], 'h' => [214, 372]][$n];
        $on = isset($lit[$n]);
        $o .= "<path class='ld" . ($on ? ' on' : '') . "' d='M" . ($x - 9) . " {$y}v13h18v-13l-9-8z'/>";
    }
    if (($j['shape'] ?? '') === 'trampoline' && !$s['worked']) {
        $o .= "<g class='tramp'><path d='M96 254q32-12 64 0l-4 8q-28-9-56 0z'/><path fill='none' d='M102 262v12M154 262v12M128 258v-10'/></g>";
    }
    foreach ($j['tx'] ?? [] as [$x, $y]) {
        $o .= "<g class='tx'><circle cx='{$x}' cy='" . ($y - 11) . "' r='17'/><circle cx='{$x}' cy='" . ($y + 11) . "' r='17'/></g>";
    }
    foreach ($j['dev'] as $k => [$num, $kind, , , , $x, $y, $lying]) {
        $on = $s['on'][$k];
        $turn = $lying ? " transform='rotate(90 {$x} {$y})'" : '';
        $o .= "<g class='dv" . ($on ? '' : ' op') . "'{$turn}>" . ($kind === 'cb'
            ? "<path class='pad' d='M" . ($x - 14) . ' ' . ($y - 18) . "h28v36h-28z'/><path class='bx' d='M" . ($x - 10) . ' ' . ($y - 14) . 'h20v28h-20z\'/>' . ($on ? "<path class='wi' d='M{$x} " . ($y - 14) . "v28'/>" : "<path class='wi' d='M" . ($x - 6) . " {$y}h12'/>")
            : "<path class='pad' d='M" . ($x - 14) . ' ' . ($y - 18) . "h28v36h-28z'/><circle cx='{$x}' cy='" . ($y - 14) . "' r='3.5'/><circle cx='{$x}' cy='" . ($y + 14) . "' r='3.5'/><path class='wi' d='M{$x} " . ($y + 14) . ($on ? "V" . ($y - 14) : 'l-15-22') . "'/>" . ($kind === 'sw' ? "<circle class='bk' cx='" . ($on ? $x : $x - 15) . "' cy='" . ($on ? $y - 3 : $y - 8) . "' r='3.5'/>" : '')) . '</g>';
        $side = $x > 345 ? -1 : 1;
        $t .= $lying ? "<text x='{$x}' y='" . ($y - 18) . "' text-anchor='middle'>{$num}</text>" : "<text x='" . ($x + $side * 19) . "' y='" . ($y + 5) . "' text-anchor='" . ($side > 0 ? 'start' : 'end') . "'>{$num}</text>";
        if (isset($s['lock'][$k])) {
            [$lx, $ly] = $lying ? [$x - 6, $y + 18] : [$x + ($side > 0 ? 20 : -32), $y + 12];
            $o .= "<g class='lk'><path d='M{$lx} {$ly}h12v10h-12z'/><path fill='none' d='M" . ($lx + 2.5) . " {$ly}v-3a3.500 3.500 0 0 1 7 0v3'/></g>";
        }
    }
    $spot = ['oil' => ['w' => [250, 246]], 'breaker' => ['x' => [48, 128], 'y' => [48, 216]], 'line' => ['w' => [250, 288]], 'bars' => ['m' => [206, 92]]][$s['job']];
    foreach ($j['work'] as $n) {
        [$x, $y] = $spot[$n];
        if (isset($s['earth'][$n])) {
            $o .= "<g class='er'><path d='M{$x} " . ($y - 14) . "v10M" . ($x - 12) . ' ' . ($y - 4) . 'h24M' . ($x - 8) . " {$y}h16M" . ($x - 4) . ' ' . ($y + 4) . "h8'/></g>";
            $t .= "<text class='sm' x='" . ($x + 16) . "' y='{$y}'>earthed</text>";
        } elseif (isset($s['dead'][$n])) {
            $t .= "<text class='sm dd' x='{$x}' y='{$y}'>dead</text>";
        }
    }
    return "<svg class='ct-draw' viewBox='0 0 400 {$j['high']}' role='img' aria-label='The drawing: where every switch stands'>{$o}{$t}</svg>";
}
