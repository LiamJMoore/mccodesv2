<?php
declare(strict_types=1);

/**
 * LMCodes: housebreaking, drawn. Everything in these drawings is true: a window is lit because somebody is up in that room now, curtains are drawn because somebody is asleep behind them,
 * and open at night because nobody is home to draw them. Colours for the page are in css/page/prowl.css.
 *
 *     prowl_marks()                         the small things that stand in front of houses, once a page
 *     prowl_front_art($h, $at, $more)       the front of a house, 120 by 176
 *     prowl_plan_art($x)                    the plan of the house they are in, as they know it, 350 by 214
 *     prowl_week_art($h, $note, $now)       a week from the notebook: solid for up, hatched for asleep, bare paper for nobody home
 */
const MCC_PROWL_WALLS = ['#7A4A3C', '#6A5648', '#84735A', '#5C5F66', '#8A5A44', '#6E4E4A', '#77706A', '#5A6660', '#93806A', '#6B4438', '#5E5650', '#7D5E4C'];
const MCC_PROWL_PAINT = ['#8C2F2B', '#2F5B4A', '#2E4A6B', '#B98A22', '#5A3A5E', '#3B3B3F', '#7A5A2E', '#1F5A63', '#8A4A22', '#40562C', '#6B2540', '#2B2E48'];
/** How the light falls: what everything is mixed with and how much, the sky, the pavement, a dark pane, and a lit one. */
const MCC_PROWL_LIGHT = ['dawn' => ['#2B2A44', 42, '#4B4058', '#4A444C', '#2A2C3A', '#F0C878'], 'day' => ['#B9B7AE', 14, '#74868C', '#8A8780', '#39474F', '#39474F'], 'dusk' => ['#2A1822', 40, '#5A3540', '#463A3C', '#20202C', '#FFC658'], 'night' => ['#0B0D14', 58, '#10141F', '#24252B', '#0D1018', '#F2C14E']];

/** The things that stand about, as symbols. */
function prowl_marks(): string
{
    $s = fn (string $id, string $box, string $in): string => "<symbol id='pw-{$id}' viewBox='{$box}'>{$in}</symbol>";
    return "<svg width='0' height='0' style='position:absolute' aria-hidden='true'><defs><pattern id='pw-h' width='5' height='5' patternUnits='userSpaceOnUse' patternTransform='rotate(45)'><path d='M0 0v5' stroke='#5C4A2C' stroke-width='1.6'/></pattern><pattern id='pw-d' width='9' height='9' patternUnits='userSpaceOnUse' patternTransform='rotate(45)'><path d='M0 0v9' stroke='#2C3240' stroke-width='2'/></pattern>"
        . $s('bike', '0 0 30 18', "<path d='M6 7a5 5 0 100 10 5 5 0 000-10zM24 7a5 5 0 100 10 5 5 0 000-10zM6 12l5-8h10l3 8M11 4l5 8h-10M16 12l5-8M9 4h4M20 1h4' fill='none' stroke='#0C0C10' stroke-width='1.5'/>")
        . $s('cat', '0 0 16 14', "<path d='M2 13c-1-5 1-8 4-8l0-3 2 2h2l2-2v4c0 2-1 3-2 3l1 4zM2 13c-2-1-2-4 0-6' fill='#0B0B0E'/><path d='M8 5.500h.8M10 5.500h.8' stroke='#E3B53A'/>")
        . $s('pram', '0 0 26 22', "<path d='M4 8h16q0 8-8 8T4 8z' fill='#22283A'/><path d='M12 8V1Q4 1 4 8z' fill='#2F3850'/><path d='M20 8l5-4M7 17l3-2M17 17l-3-2' stroke='#C8C2B2' fill='none'/><circle cx='7' cy='19' r='2.500' fill='none' stroke='#C8C2B2'/><circle cx='17' cy='19' r='2.500' fill='none' stroke='#C8C2B2'/>")
        . $s('milk', '0 0 22 12', "<path d='M1 12V6l1-3V1h2v2l1 3v6zM7 12V6l1-3V1h2v2l1 3v6zM13 12V6l1-3V1h2v2l1 3v6z' fill='#E9E4D6'/><path d='M17 11l5-1v2h-5z' fill='#CFC8B4'/>")
        . $s('cart', '0 0 34 26', "<path d='M2 14h26v3H2z' fill='#5B4630'/><path d='M5 14V4h9v10zM15 14V8h8v6zM7 3l12-2 1 3-12 2z' fill='#7D6A50'/><path d='M28 15l6-4' stroke='#5B4630' stroke-width='2'/><circle cx='11' cy='20' r='5' fill='none' stroke='#A08C68' stroke-width='1.500'/>")
        . $s('trunk', '0 0 22 14', "<path d='M1 4h20v10H1zM7 4V1h8v3' fill='#5A3B26' stroke='#2A1C12'/><path d='M5 4v10M17 4v10' stroke='#B98A22'/>")
        . $s('kit', '0 0 12 22', "<path d='M2 5q4-6 8 0v15q-4 3-8 0z' fill='#8B8876'/><path d='M2 5h8' stroke='#2A2A22'/>")
        . $s('basin', '0 0 14 8', "<path d='M1 2h12l-2 5H3z' fill='#E9E4D6'/><path d='M4 1q3-2 6 0' stroke='#B8B2A2' fill='none'/>")
        . $s('gnome', '0 0 10 16', "<path d='M5 0l3 7H2z' fill='#B8413B'/><path d='M2 7h6v3l1 6H1l1-6z' fill='#3E6A58'/><path d='M3 7h4l-2 5z' fill='#E9E4D6'/>")
        . $s('barrel', '0 0 14 16', "<path d='M2 1h10q3 7 0 14H2q-3-7 0-14z' fill='#6B4A2C'/><path d='M1 5h12M1 11h12' stroke='#2A1C12' stroke-width='1.500'/>")
        . $s('cage', '0 0 14 18', "<path d='M1 17V7q0-6 6-6t6 6v10zM4 17V3M7 17V1M10 17V3' fill='none' stroke='#0D0D10' stroke-width='1.200'/><path d='M5 13q0-5 3-5l2 1-1 4z' fill='#2F7E58'/>")
        . $s('bobby', '0 0 16 40', "<path d='M4 9q0-8 4-8t4 8zM3 9h10v1.500H3z' fill='#0A0D18'/><path d='M5 10h6v4H5z' fill='#C99C78'/><path d='M3 15h10l1 12H2zM4 27h3.500v12H4zM8.500 27H12v12H8.500z' fill='#141A30'/><path d='M7.500 17v8' stroke='#C8C2B2' stroke-dasharray='1 2'/>")
        . $s('head', '0 0 14 16', "<path d='M7 1a4 4 0 014 4q0 3-2 4.500 5 1 5 6.500H0q0-5.500 5-6.500Q3 8 3 5a4 4 0 014-4z'/>") . '</defs></svg>';
}

/** One window: lit, dark with the curtains drawn, or dark with them open. $who: a head in it. */
function prowl_pane(array $box, string $as, array $light, bool $day, bool $who = false, string $trim = '#CFC8B4'): string
{
    [$x, $y, $w, $h] = $box;
    [, , , , $dark, $lit] = $light;
    $o = "<path d='M" . ($x - 2) . ' ' . ($y - 2) . 'h' . ($w + 4) . 'v' . ($h + 4) . "h-" . ($w + 4) . "z' fill='{$trim}' opacity='.5'/><path d='M{$x} {$y}h{$w}v{$h}h-{$w}z' fill='" . ($as === 'u' && !$day ? $lit : $dark) . "'/>";
    if ($who) {
        $o .= "<use href='#pw-head' x='" . ($x + $w / 2 - 6) . "' y='" . ($y + $h - 14) . "' width='12' height='14' fill='" . ($day ? '#12171C' : '#3A2708') . "'/>";
    }
    if ($as === 'a') {                                                       // drawn, from side to side
        $c = $day ? '#A79C84' : '#3A3842';
        $o .= "<path d='M{$x} {$y}h{$w}v{$h}h-{$w}z' fill='{$c}'/><path d='M" . ($x + $w / 2) . " {$y}v{$h}M" . ($x + $w / 4) . " {$y}v{$h}M" . ($x + $w * 3 / 4) . " {$y}v{$h}' stroke='#0003'/>";
    } else {
        $o .= "<path d='M{$x} {$y}q3 " . ($h / 2) . " 0 {$h}h3q3-" . ($h / 2) . " 0-{$h}zM" . ($x + $w) . " {$y}q-3 " . ($h / 2) . " 0 {$h}h-3q-3-" . ($h / 2) . " 0-{$h}z' fill='" . ($as === 'u' && !$day ? '#B9822A' : '#6B6558') . "'/>";
    }
    return $o . "<path d='M" . ($x + $w / 2) . " {$y}v{$h}M{$x} " . ($y + $h / 2) . "h{$w}' stroke='{$trim}' stroke-width='1.400' opacity='.75' fill='none'/>";
}

/**
 * The front of a house at a moment. $more: 'wall' how many days ago it was broken into, if lately; 'bobby' whether the constable is at the door; 'lamp' whether a street lamp stands there.
 */
function prowl_front_art(array $h, int $at, array $more = []): string
{
    $phase = art_phase($at);
    $light = MCC_PROWL_LIGHT[$phase];
    $day = $phase === 'day';
    $mix = fn (string $c): string => art_mix($c, $light[0], $light[1]);
    $r = art_random($h['city'] * 131 + $h['door'] * 17 + 5);
    $wall = $mix(MCC_PROWL_WALLS[($h['door'] * 5 + $h['city']) % 12]);
    $paint = $mix(MCC_PROWL_PAINT[($h['door'] * 7 + $h['stay'] * 3 + $h['city']) % 12]);
    $slate = $mix('#4A4C55');
    $trim = $mix('#D8D0BC');
    $has = fn (string $s): bool => in_array($s, $h['signs'], true);
    $u = fn (string $id, float $x, float $y, float $w, float $t): string => "<use href='#pw-{$id}' x='{$x}' y='{$y}' width='{$w}' height='{$t}'/>";
    $up = $in = [];                                                          // who is where
    foreach ($h['people'] as $i => $p) {
        [$s, $room] = prowl_where($h, $i, $at);
        if ($s === 'h') {
            $up[$room] = true;
        } elseif ($s === 'z') {
            $in[$room] = true;
        }
    }
    $as = fn (string $room): string => isset($up[$room]) ? 'u' : (isset($in[$room]) ? 'a' : 'e');
    $away = $h['event'] === 'away';
    $pane = fn (array $box, string $room, bool $head = true): string => prowl_pane($box, $away ? 'a' : $as($room), $light, $day, $head && isset($up[$room]), $trim);
    $flip = $r(0, 1) === 1;
    $top = ['T' => 60, 'F' => 46, 'V' => 34][$h['plan']] - $r(0, 7);
    $o = "<path d='M0 {$top}h120v104H0z' fill='{$wall}'/>";
    $o = "<path d='M0 {$top}V164h120V{$top}z' fill='{$wall}'/>";
    for ($k = 0; $k < 16; $k++) {                                            // a brick here and there
        $o .= "<path d='M" . $r(2, 108) . ' ' . $r($top + 4, 156) . "h8v3h-8z' fill='" . ($k % 2 ? '#0002' : '#FFF1') . "'/>";
    }
    $stack = $has('chimney') ? 26 : 16;
    $cx = $flip ? 92 : 14;
    $roof = "<path d='M{$cx} " . ($top - $stack - 4) . 'h14v' . ($stack + 10) . "h-14z' fill='" . $mix('#6A4238') . "'/><path d='M" . ($cx + 2) . ' ' . ($top - $stack - 10) . "h4v7h-4zM" . ($cx + 8) . ' ' . ($top - $stack - 9) . "h4v6h-4z' fill='" . $mix('#8A5A44') . "'/>";
    if ($up && !$away) {                                                     // somebody has a fire in
        $roof .= "<path class='pw-smoke' d='M" . ($cx + 4) . ' ' . ($top - $stack - 12) . "q-7-8 1-14t-1-14' fill='none' stroke='#C8C2B2' stroke-width='3' stroke-linecap='round' opacity='.28'/>";
    }
    if ($h['plan'] === 'T') {
        $roof .= "<path d='M-2 {$top}l10-18h104l10 18z' fill='{$slate}'/><path d='M2 " . ($top - 6) . 'h116M6 ' . ($top - 12) . "h108' stroke='#0003'/>";
        $dx = $flip ? 82 : 12;
        $wx = $flip ? 14 : 56;
        $o .= $pane([$flip ? 20 : 24, $top + 12, 22, 28], 'bed') . $pane([$flip ? 72 : 78, $top + 12, 22, 28], 'bed', false);
        $o .= "<path d='M" . ($wx - 6) . " 104h58l-4-7h-50z' fill='{$slate}'/>" . $pane([$wx, 108, 14, 38], 'parlour', false) . $pane([$wx + 17, 108, 18, 38], 'parlour') . $pane([$wx + 38, 108, 8, 38], 'parlour', false);
        $door = [$dx, 112, 26, 50];
        $sill = [$wx - 4, 148, 54];
        $high = [$flip ? 18 : 22, $top + 42, 26];
    } elseif ($h['plan'] === 'F') {
        $roof .= "<path d='M0 " . ($top - 7) . "h120v8H0z' fill='{$slate}'/><path d='M0 " . ($top + 3) . "h120' stroke='#0004' stroke-width='2'/>";
        foreach ([10, 49, 88] as $n => $x) {
            $o .= $pane([$x, $top + 14, 22, 30], 'sitting', $n === 1);
        }
        $name = '';
        foreach ($h['signs'] as $s) {
            $name = str_starts_with($s, 'shop:') ? substr($s, 5) : $name;
        }
        $o .= "<path d='M2 98h116v14H2z' fill='{$paint}'/><text x='60' y='109' text-anchor='middle' textLength='" . min(104, strlen($name) * 11) . "' font-size='12' font-weight='700' fill='" . $mix('#E9D9A8') . "'>{$name}</text>";
        $o .= "<path d='M6 116h74v38H6z' fill='" . (isset($up['shop']) && !$day ? $light[5] : $light[4]) . "'/><path d='M43 116v38M6 116h74v38H6z' stroke='{$trim}' fill='none' stroke-width='2'/>";
        for ($k = 0; $k < 6; $k++) {                                         // what is in the window
            $o .= "<path d='M" . (11 + $k * 11) . ' 153v-' . $r(4, 14) . 'h7v' . $r(8, 14) . "z' fill='" . $mix(['#B98A22', '#8C5A3C', '#C8BFA8'][$k % 3]) . "' opacity='.85'/>";
        }
        if ($has('awning')) {
            for ($k = 0; $k < 8; $k++) {
                $o .= "<path d='M" . (4 + $k * 10) . ' 112h10l' . ($k > 3 ? 2 : -2) . ' 11q-5 4-10 0z\' fill=\'' . ($k % 2 ? $trim : $paint) . "'/>";
            }
        }
        $door = [88, 116, 24, 46];
        $sill = [6, 154, 74];
        $high = [47, $top + 46, 26];
    } else {
        $roof .= "<path d='M-2 {$top}l16-26h92l16 26z' fill='{$slate}'/><path d='M48 " . ($top - 6) . 'v-14l12-10 12 10v14z\' fill=\'' . $wall . "'/>" . $pane([54, $top - 19, 12, 12], 'attic', false) . "<path d='M0 " . ($top - 1) . "h120v5H0z' fill='{$trim}' opacity='.7'/>";
        foreach ([10, 49, 88] as $n => $x) {
            $o .= $pane([$x, $top + 14, 22, 34], $n === 2 ? 'landing' : 'bed', $n === 1);
        }
        $o .= $pane([8, 102, 24, 40], 'study') . $pane([88, 102, 24, 40], 'dining');
        $o .= "<path d='M42 98h36l4-6H38z' fill='{$trim}'/><path d='M42 98h4v58h-4zM74 98h4v58h-4z' fill='{$trim}'/><path d='M38 156h44v4H38zM34 160h52v4H34z' fill='" . $mix('#A8A294') . "'/>";
        $o .= "<path d='M0 146h34M86 146h34M3 143v21M9 143v21M15 143v21M21 143v21M27 143v21M33 143v21M87 143v21M93 143v21M99 143v21M105 143v21M111 143v21M117 143v21' stroke='#0A0A0D' stroke-width='1.500' fill='none'/>";
        $door = [48, 104, 24, 52];
        $sill = [6, 142, 28];
        $high = [47, $top + 50, 26];
    }
    [$dx, $dy, $dw, $dh] = $door;
    $fan = isset($up['hall']) || isset($up['landing']) ? ($day ? $light[4] : $light[5]) : $light[4];
    $o .= "<path d='M" . ($dx - 3) . ' ' . ($dy - 3) . 'h' . ($dw + 6) . 'v' . ($dh + 3) . 'h-' . ($dw + 6) . "z' fill='{$trim}'/><path d='M{$dx} {$dy}h{$dw}v{$dh}h-{$dw}z' fill='{$paint}'/><path d='M" . ($dx + 3) . ' ' . ($dy + 2) . 'h' . ($dw - 6) . 'v9h-' . ($dw - 6) . "z' fill='{$fan}'/><path d='M" . ($dx + 4) . ' ' . ($dy + 16) . 'h' . ($dw / 2 - 6) . 'v12h-' . ($dw / 2 - 6) . 'zM' . ($dx + $dw / 2 + 2) . ' ' . ($dy + 16) . 'h' . ($dw / 2 - 6) . 'v12h-' . ($dw / 2 - 6) . "z' fill='#0003'/>";
    $o .= "<text x='" . ($dx + $dw / 2) . "' y='" . ($dy + 9.5) . "' text-anchor='middle' font-size='8' font-weight='700' fill='" . ($fan === $light[5] && !$day ? '#2A1C06' : '#D8D0BC') . "'>{$h['no']}</text><circle cx='" . ($dx + $dw - 4) . "' cy='" . ($dy + 32) . "' r='1.500' fill='#E3B53A'/>";
    if (isset($more['wall'])) {                                              // somebody has been: a new lock, and a plank over a pane
        $o .= "<path d='M" . ($dx + $dw - 7) . ' ' . ($dy + 21) . "h5v7h-5z' fill='#F2CF6B' stroke='#6F5320'/><path d='M" . ($sill[0] + 2) . " 118l26 12-2 5-26-12zM" . ($sill[0] + 2) . " 134l24-12 2 5-24 12z' fill='#A98656' stroke='#3A2A16'/>";
    }
    if ($has('boxes')) {
        $o .= "<path d='M{$high[0]} {$high[1]}h{$high[2]}v4h-{$high[2]}z' fill='" . $mix('#5B4630') . "'/><path d='M" . $high[0] . ' ' . $high[1] . "q3-6 6 0 3-7 7 0 3-6 6 0 3-6 7 0z' fill='" . $mix('#5B8A55') . "'/><path d='M" . ($high[0] + 3) . ' ' . ($high[1] - 3) . "h2M" . ($high[0] + 14) . ' ' . ($high[1] - 4) . "h2M" . ($high[0] + 21) . ' ' . ($high[1] - 3) . "h2' stroke='" . $mix('#E0705A') . "' stroke-width='2'/>";
    }
    if ($has('ivy')) {
        $o .= "<path d='M0 164V" . ($top + 22) . "q9 3 7 16 9 3 5 16 9 6 3 20 8 10 1 24-3 14 3 24z' fill='" . $mix('#3E5F45') . "'/><path d='M3 " . ($top + 40) . 'v90M9 ' . ($top + 66) . "v66' stroke='#0003' fill='none'/>";
    }
    if ($has('plate')) {
        $o .= "<path d='M" . ($dx > 60 ? $dx - 12 : $dx + $dw + 5) . " 126h7v10h-7z' fill='#E3B53A'/>";
    }
    if ($has('lamp')) {
        $lx = $dx > 60 ? $dx - 9 : $dx + $dw + 8;
        $o .= ($day ? '' : "<circle cx='{$lx}' cy='112' r='13' fill='" . ($h['kind'] === 'doctor' ? '#B8413B' : '#E3B53A') . "' opacity='.2'/>") . "<path d='M" . ($lx - 3) . " 108h6l1 8h-8z' fill='" . ($day ? '#7C7A70' : ($h['kind'] === 'doctor' ? '#E0584E' : '#F2CF6B')) . "'/>";
    }
    if ($has('bell')) {
        $o .= "<path d='M" . ($dx > 60 ? $dx - 7 : $dx + $dw + 6) . " 132v8' stroke='{$trim}'/><circle cx='" . ($dx > 60 ? $dx - 7 : $dx + $dw + 6) . "' cy='142' r='2.500' fill='#E3B53A'/>";
    }
    if ($has('flag')) {
        $o .= "<path d='M" . ($flip ? 8 : 112) . ' ' . ($top + 8) . "l" . ($flip ? 12 : -12) . "-20' stroke='" . $mix('#B8A888') . "' stroke-width='2'/><path d='M" . ($flip ? 20 : 100) . ' ' . ($top - 12) . "q5 4 11 1v11q-6 3-11-1z' fill='" . $mix('#8C2F2B') . "'/>";
    }
    if ($has('clocks')) {
        $o .= "<circle cx='60' cy='" . ($top + 26) . "' r='9' fill='" . $mix('#E9E4D6') . "' stroke='#0A0A0D' stroke-width='2'/><path d='M60 " . ($top + 26) . "v-6M60 " . ($top + 26) . "l4 2' stroke='#0A0A0D' stroke-width='1.500'/>";
    }
    if ($has('curtain') && prowl_where($h, 0, $at)[0] === 'h') {              // the one who watches
        $wx = $sill[0] + 4;
        $o .= "<path d='M{$wx} 108h46v38h-46z' fill='#EFE9DA' opacity='.3'/><use href='#pw-head' x='" . ($wx + 17) . "' y='122' width='18' height='23' fill='#0C0C10'/><path d='M{$wx} 108q12 20 4 38h-4z' fill='#EFE9DA' opacity='.75'/>";
    }
    if ($has('cage')) {
        $o .= $u('cage', $sill[0] + 24, 124, 15, 20);
    }
    if ($has('boards')) {
        $o .= "<path d='M" . $sill[0] . " 112l52 3v6l-52-3zM" . $sill[0] . " 128l52-3v6l-52 3z' fill='" . $mix('#8A6E48') . "'/>";
    }
    $foot = fn (string $id, float $x, float $w, float $t): string => $u($id, $x, 168 - $t, $w, $t);
    $clear = $dx > 60 ? 34 : 60;                                             // where there is room on the pavement
    $things = array_values(array_filter(['bike', 'gnome', 'barrel', 'cat'], $has));
    foreach ($things as $k => $t) {
        [$w, $t2] = ['bike' => [32, 19], 'gnome' => [9, 14], 'barrel' => [14, 16], 'cat' => [15, 13]][$t];
        $o .= $foot($t, $clear + ($k === 0 ? 0 : -14 + 46 * ($k - 1)), $w, $t2);
    }
    $o .= match ($h['event']) {
        'away' => $foot('milk', $dx + 1, 22, 12) . "<path d='M" . ($dx + 5) . ' ' . ($dy + 33) . "h14v4h-14z' fill='#E9E4D6'/>", 'new' => $foot('cart', $clear + 6, 38, 29), 'baby' => $foot('pram', $clear + 18, 27, 23), 'ashore' => $foot('kit', $dx - 9, 12, 22), 'guest', 'cross' => $foot('trunk', $dx - 14, 22, 14),
        'ill' => $u('basin', $high[0] + 5, $high[1] - 8, 15, 9), 'let' => "<path d='M30 74h60v22H30z' fill='#E9E4D6' stroke='#2A1C12' stroke-width='2'/><text x='60' y='90' text-anchor='middle' font-size='14' font-weight='700' fill='#8C2F2B'>TO LET</text>", default => ''
    };
    $street = "<path d='M0 164h120v12H0z' fill='{$light[3]}'/><path d='M0 172h120' stroke='#0005' stroke-width='2'/><path d='M" . ($h['door'] % 3 * 20 + 10) . " 164v8M" . ($h['door'] % 3 * 20 + 70) . " 164v8' stroke='#0003'/>";
    $post = '';
    if (!empty($more['lamp'])) {
        $px = 4;
        $post = ($day ? '' : "<circle cx='{$px}' cy='92' r='30' fill='#F2C14E' opacity='.13'/><path d='M{$px} 98L-26 172h60z' fill='#F2C14E' opacity='.08'/>") . "<path d='M" . ($px - 1) . " 98h2.500v74h-2.500zM" . ($px - 3) . " 168h7v4h-7z' fill='#0A0A0D'/><path d='M" . ($px - 4) . " 86h9l2 12h-13zM" . ($px - 3) . " 83h7v3h-7z' fill='" . ($day ? '#55565C' : '#F2C14E') . "' stroke='#0A0A0D'/>";
    }
    $bobby = empty($more['bobby']) ? '' : "<g class='pw-bobby'>" . $u('bobby', 26, 130, 17, 42) . '</g>';
    return "<svg viewBox='0 0 120 176' class='pw-front' aria-hidden='true'><path d='M0 0h120v176H0z' fill='{$light[2]}'/>{$roof}{$o}{$street}{$post}{$bobby}</svg>";
}

// ---------------------------------------------------------------- the plan

/** What stands in a room, by its key, inside [x, y, w, h]. */
function prowl_furniture(string $room, array $box): string
{
    [$x, $y, $w, $h] = $box;
    $bed = fn (float $a, float $b): string => "M{$a} {$b}h28v34h-28zM" . ($a + 3) . ' ' . ($b + 3) . "h22v8h-22zM{$a} " . ($b + 14) . 'h28';
    return match ($room) {
        'hall' => 'M' . ($x + 8) . ' ' . ($y + 8) . 'h' . ($w - 16) . 'M' . ($x + 8) . ' ' . ($y + 13) . 'h' . ($w - 16) . 'M' . ($x + 8) . ' ' . ($y + 18) . 'h' . ($w - 16) . 'M' . ($x + 8) . ' ' . ($y + 23) . 'h' . ($w - 16) . 'M' . ($x + 6) . ' ' . ($y + $h - 40) . 'v18',
        'parlour', 'sitting' => 'M' . ($x + $w - 8) . ' ' . ($y + $h / 2 - 16) . 'h8v32h-8zM' . ($x + $w - 36) . ' ' . ($y + 12) . 'h18v16h-18zM' . ($x + $w - 36) . ' ' . ($y + $h - 28) . 'h18v16h-18zM' . ($x + 24) . ' ' . ($y + 10) . 'h26v10h-26z',
        'kitchen' => 'M' . ($x + 4) . ' ' . ($y + 4) . 'h24v14h-24zM' . ($x + 9) . ' ' . ($y + 11) . 'h.1M' . ($x + 20) . ' ' . ($y + 11) . 'h.1M' . ($x + $w / 2 - 14) . ' ' . ($y + $h / 2 + 2) . 'h28v16h-28zM' . ($x + $w - 22) . ' ' . ($y + 4) . 'h18v12h-18z',
        'dining' => 'M' . ($x + $w / 2 - 11) . ' ' . ($y + 28) . 'h22v66h-22zM' . ($x + 6) . ' ' . ($y + 36) . 'h6v8h-6zM' . ($x + 6) . ' ' . ($y + 72) . 'h6v8h-6zM' . ($x + $w - 12) . ' ' . ($y + 36) . 'h6v8h-6zM' . ($x + $w - 12) . ' ' . ($y + 72) . 'h6v8h-6z',
        'study' => 'M' . ($x + 6) . ' ' . ($y + 56) . 'h30v18h-30zM' . ($x + 16) . ' ' . ($y + 80) . 'h10v9h-10zM' . ($x + 4) . ' ' . ($y + 4) . 'h' . ($w - 8) . 'v8h-' . ($w - 8) . 'z',
        'landing' => 'M' . ($x + 6) . ' ' . ($y + $h - 7) . 'h22M' . ($x + 6) . ' ' . ($y + $h - 12) . 'h22M' . ($x + 6) . ' ' . ($y + $h - 17) . 'h22',
        'bed' => $bed($x + $w - 40, $y + 8) . 'M' . ($x + 8) . ' ' . ($y + 5) . 'h34v11h-34z', 'back' => $bed($x + 8, $y + 8) . 'M' . ($x + $w - 26) . ' ' . ($y + $h - 16) . 'h20v11h-20z',
        'attic' => $bed($x + $w - 34, $y + 6) . 'M' . ($x + 6) . ' ' . ($y + 8) . 'h18v12h-18z',
        'shop' => 'M' . ($x + 20) . ' ' . ($y + 40) . 'h90v12h-90zM' . ($x + 20) . ' ' . ($y + 5) . 'h90v7h-90zM' . ($x + 122) . ' ' . ($y + 24) . 'h30v50h-30z', 'store' => 'M' . ($x + 6) . ' ' . ($y + 5) . 'h50v9h-50zM' . ($x + 66) . ' ' . ($y + 5) . 'h50v9h-50zM' . ($x + 14) . ' ' . ($y + 46) . 'h20v20h-20zM' . ($x + 38) . ' ' . ($y + 50) . 'h16v16h-16z',
        default => ''
    };
}

/** The house they are in, as far as they know it. */
function prowl_plan_art(array $x): string
{
    $plan = prowl_plan($x);
    $o = $over = '';
    $mid = fn (string $r): array => [$plan['rooms'][$r][2][0] + $plan['rooms'][$r][2][2] / 2, $plan['rooms'][$r][2][1] + $plan['rooms'][$r][2][3] / 2];
    foreach ($plan['rooms'] as $id => [$name, , $box]) {
        [$a, $b, $w, $h] = $box;
        $been = in_array($id, $x['been'], true);
        $lit = prowl_lit($x, $id) !== null;
        $o .= "<g class='r" . ($id === $x['room'] ? ' at' : '') . ($been ? ' been' : '') . ($lit ? ' lit' : '') . "'><path class='f' d='M{$a} {$b}h{$w}v{$h}h-{$w}z'/>" . ($been || $lit ? "<path class='u' d='" . prowl_furniture($id, $box) . "'/>" : "<path d='M" . ($a + 3) . ' ' . ($b + 3) . 'h' . ($w - 6) . 'v' . ($h - 6) . 'h-' . ($w - 6) . "z' fill='url(#pw-d)'/>") . '</g>';
        $left = count(array_filter($x['loot'][$id] ?? [], fn (array $t): bool => $t[2] === 1));
        for ($k = 0; $k < $left; $k++) {                                     // something worth having, that they know of
            $over .= "<path class='gem' d='M" . ($a + 9 + $k * 10) . ' ' . ($b + 7) . "l4 4-4 5-4-5z'/>";
        }
    }
    $doors = '';
    foreach ($plan['rooms'] as $id => [, $floor, , $to]) {
        foreach ($to as $t) {
            if (strcmp($id, $t) < 0 && $plan['rooms'][$t][1] === $floor) {
                [$ax, $ay, $aw, $ah] = $plan['rooms'][$id][2];
                [$bx, $by, $bw, $bh] = $plan['rooms'][$t][2];
                $x1 = max($ax, $bx);
                $x2 = min($ax + $aw, $bx + $bw);
                $y1 = max($ay, $by);
                $y2 = min($ay + $ah, $by + $bh);
                $doors .= $x2 - $x1 > $y2 - $y1 ? 'M' . (($x1 + $x2) / 2 - 8) . " {$y1}h16" : "M{$x1} " . (($y1 + $y2) / 2 - 8) . 'v16';
            }
        }
    }
    $spot = fn (string $r, int $by): array => [$mid($r)[0] + ($plan['rooms'][$r][2][2] > 50 ? $by : 0), $plan['rooms'][$r][2][1] + $plan['rooms'][$r][2][3] * 0.32];      // clear of the name, and of whoever else is in there
    foreach ($x['people'] as $p) {
        if ($p['s'] === '.' || (!$p['kn'] && !($p['s'] === 'h' && $p['mv'] === null))) {
            continue;
        }
        [$cx, $cy] = $spot($p['room'], 14);
        if ($p['mv'] !== null) {
            $line = array_map(fn (string $r): string => implode(' ', $spot($r, 14)), $p['mv']['path']);
            $over .= "<path class='way' d='M" . implode('L', $line) . "'/><g class='who up'><circle cx='{$cx}' cy='{$cy}' r='8'/><path d='M" . ($cx - 3) . " {$cy}h6M{$cx} " . ($cy - 3) . "v6'/></g>";
        } else {
            $over .= $p['s'] === 'z' ? "<text class='zz' x='" . ($cx + 10) . "' y='" . ($cy + 2) . "'>z z</text>" : "<g class='who'><circle cx='{$cx}' cy='{$cy}' r='7'/></g>";
        }
    }
    if ($x['dog'] !== null && (in_array('dog', $x['know'], true) || $x['dog']['s'] !== 'z' || in_array($x['dog']['room'], $x['been'], true))) {
        [$cx, $cy] = $mid($x['dog']['room']);
        $over .= "<path class='dog' d='M" . ($cx - 22) . ' ' . ($cy + 16) . "q-2-8 6-8h9l4-5 2 4 4 1-1 4h-5v5h-3v-4h-8v4h-3z'/>";
    }
    [$cx, $cy] = $x['room'] === '' ? [0, 0] : $spot($x['room'], -9);
    $me = $x['room'] === '' ? '' : "<g class='me'><ellipse cx='{$cx}' cy='" . ($cy + 1) . "' rx='13' ry='7'/><circle cx='{$cx}' cy='{$cy}' r='7.500'/><circle cx='{$cx}' cy='{$cy}' r='4.500'/></g>";
    $out = $plan['rooms'][$plan['exit']][2];
    $in = $plan['rooms'][prowl_front($x)][2];
    return "<svg viewBox='-4 -6 358 222' class='pw-plan' aria-hidden='true'>{$o}<path class='wall' d='M0 0h160v200H0zM190 0h160v200H190z'/><path class='gap' d='{$doors}M" . ($out[0] + $out[2] / 2 - 9) . ' 0h18M' . ($in[0] + $in[2] / 2 - 9) . " 200h18'/>{$over}{$me}<text class='fl' x='80' y='213'>Ground floor</text><text class='fl' x='270' y='213'>Upstairs</text></svg>";
}

// ---------------------------------------------------------------- the notebook

/** A week at one door, from six in the morning to six in the morning, as far as it was watched. */
function prowl_week_art(array $h, array $note, int $now): string
{
    $monday = (int)strtotime(date('Y-m-d', $now) . ' 00:00:00') - ((int)date('N', $now) - 1) * 86400;
    $o = '';
    foreach (['6', '9', '12', '15', '18', '21', '0', '3'] as $k => $t) {
        $o .= "<text class='t' x='" . (34 + $k * 40.5) . "' y='11'>{$t}</text>";
    }
    $today = intdiv(prowl_square($now), 4);
    foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $d => $name) {
        $y = 17 + $d * 21;
        $o .= "<text class='d" . ($d === $today ? ' now' : '') . "' x='0' y='" . ($y + 13) . "'>{$name}</text>";
        for ($q = 0; $q < 4; $q++) {
            $x0 = 34 + $q * 81;
            if ((($note['squares'] >> ($d * 4 + $q)) & 1) === 0) {
                $o .= "<path class='n' d='M" . ($x0 + 1) . ' ' . ($y + 9) . "h79'/>";
                continue;
            }
            $from = $monday + $d * 86400 + 6 * 3600 + $q * 21600;
            $was = '';
            $start = 0;
            for ($c = 0; $c <= 24; $c++) {                                   // quarters of an hour
                $s = $c === 24 ? '' : prowl_house($h, $from + $c * 900);
                if ($s !== $was) {
                    if ($was !== '') {
                        $o .= "<path class='s-{$was}' d='M" . round($x0 + $start * 3.375, 1) . " {$y}h" . round(($c - $start) * 3.375, 1) . "v17h-" . round(($c - $start) * 3.375, 1) . "z'/>";
                    }
                    $was = $s;
                    $start = $c;
                }
            }
        }
    }
    $m = (prowl_minute($now) - 360 + 10080) % 1440;
    return "<svg viewBox='0 0 360 166' class='pw-week' aria-hidden='true'>{$o}<path class='pin' d='M" . round(34 + $m * 324 / 1440, 1) . ' ' . (15 + $today * 21) . "v21'/></svg>";
}

/** The same week in words, for whoever cannot see the drawing. */
function prowl_week_words(array $h, array $note, int $now): string
{
    $monday = (int)strtotime(date('Y-m-d', $now) . ' 00:00:00') - ((int)date('N', $now) - 1) * 86400;
    $out = [];
    for ($d = 0; $d < 7; $d++) {
        for ($q = 0; $q < 4; $q++) {
            if (($note['squares'] >> ($d * 4 + $q)) & 1) {
                $from = $monday + $d * 86400 + 6 * 3600 + $q * 21600;
                $empty = $all = 0;
                for ($c = 0; $c < 12; $c++) {
                    $empty += prowl_house($h, $from + $c * 1800) === 'e' ? 1 : 0;
                    $all++;
                }
                $out[] = date('l', $monday + $d * 86400) . ' ' . ['morning', 'afternoon', 'evening', 'small hours'][$q] . ': ' . ($empty === 0 ? 'never empty' : ($empty === $all ? 'empty throughout' : 'empty for about ' . ($empty / 2) . ' hours of it'));
            }
        }
    }
    return $out ? implode('. ', $out) . '.' : 'Nothing watched yet.';
}
