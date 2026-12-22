<?php
declare(strict_types=1);

/**
 * Companies, drawn: one scene for each kind, 800 by 300, in inline SVG. A scene is made from the company as it is:
 * every size adds something you can count, every improvement can be seen, the machines stand where the work has got
 * to, and the hour and the weather are today's. Everything is flat colour; only the lamps are gold.
 */
const MCC_FIRM_LIGHT = [       // sky, band above the roofs, far roofs, near roofs, ground, wall, wall in shade, trim, sun or moon
    'dawn' => ['#3B3344', '#8C6158', '#33303D', '#25232C', '#2A2729', '#5A4C49', '#40383A', '#221F24', '#F3D3A5'],
    'day' => ['#55656C', '#8E9A94', '#4C585B', '#394346', '#3E3F3C', '#7A7264', '#5C564C', '#2A2B2B', '#F2E7C6'],
    'dusk' => ['#2B2331', '#9A5638', '#2A2029', '#1D171E', '#231E20', '#574238', '#3C2F2B', '#1A1517', '#F1A25A'],
    'night' => ['#0D111A', '#1E2430', '#222938', '#10141C', '#17171B', '#3B3632', '#2A2725', '#121215', '#E6E0CC'],
];

function fa_r(float $x, float $y, float $w, float $h, string $fill, string $more = ''): string
{
    return "<rect x='{$x}' y='{$y}' width='{$w}' height='{$h}' fill='{$fill}'{$more}/>";
}

function fa_p(string $d, string $fill, string $more = ''): string
{
    return "<path d='{$d}' fill='{$fill}'{$more}/>";
}

function fa_l(string $d, string $stroke, float $w = 3, string $more = ''): string
{
    return "<path d='{$d}' fill='none' stroke='{$stroke}' stroke-width='{$w}'{$more}/>";
}

function fa_c(float $x, float $y, float $r, string $fill, string $more = ''): string
{
    return "<circle cx='{$x}' cy='{$y}' r='{$r}' fill='{$fill}'{$more}/>";
}

/** Words on a sign, squeezed to fit. $text is plain. */
function fa_t(float $x, float $y, string $text, int $size, string $fill, float $room = 0): string
{
    $fit = $room > 0 && strlen($text) * $size * 0.46 > $room ? " textLength='{$room}' lengthAdjust='spacingAndGlyphs'" : '';
    return "<text x='{$x}' y='{$y}' font-size='{$size}' fill='{$fill}' text-anchor='middle'{$fit}>" . e($text) . '</text>';
}

/** Rows of windows, some of them lit. */
function fa_windows(float $x, float $y, int $cols, int $rows, array $size, Closure $r, int $lit, string $lamp = '#E3B53A', string $dark = '#16151A'): string
{
    [$w, $h, $gx, $gy] = $size;
    $on = $off = '';
    for ($i = 0; $i < $rows; $i++) {
        for ($j = 0; $j < $cols; $j++) {
            $d = 'M' . ($x + $j * $gx) . ' ' . ($y + $i * $gy) . "h{$w}v{$h}h-{$w}z";
            $r(1, 100) <= $lit ? $on .= $d : $off .= $d;
        }
    }
    return ($off !== '' ? fa_p($off, $dark) : '') . ($on !== '' ? fa_p($on, $lamp) : '');
}

/** Somebody standing with their feet at $y. */
function fa_man(float $x, float $y, string $coat = '#1B1D26', bool $hat = true, float $s = 1, string $skin = '#B97F55'): string
{
    return "<g transform='translate({$x} {$y}) scale({$s})'><path d='M-7 0V-14L-9 -34Q-9 -40 0 -40T9 -34L7 -14V0H2V-13H-2V0z' fill='{$coat}'/><circle cy='-45' r='5.500' fill='{$skin}'/>" . ($hat ? "<path d='M-9 -47H9V-49H6L5 -55H-5L-6 -49H-9z' fill='#0E0E12'/>" : "<path d='M-6 -46Q-6 -52 0 -52T6 -46z' fill='#2A1B12'/>") . '</g>';
}

/** People waiting, as many as the trade is good. */
function fa_queue(float $x, float $y, int $n, Closure $r, int $step = 19): string
{
    $o = '';
    $coats = ['#22252F', '#3A2A24', '#4A3B2B', '#2B3A3C', '#51303A', '#30303A'];
    for ($i = 0; $i < $n; $i++) {
        $o .= fa_man($x + $i * $step + $r(-3, 3), $y + $r(0, 4), $coats[$r(0, 5)], $r(0, 2) > 0, $r(90, 106) / 100, ['#B97F55', '#8A5A3A', '#D9A77E'][$r(0, 2)]);
    }
    return $o;
}

function fa_car(float $x, float $y, string $paint, float $s = 1): string
{
    return "<g transform='translate({$x} {$y}) scale({$s})'><path d='M0 -8V-18Q2 -23 14 -24L24 -36Q26 -39 32 -39H54Q60 -39 63 -35L70 -24Q84 -23 86 -17V-8z' fill='{$paint}'/><path d='M28 -25L34 -34H43V-25zM47 -25V-34H54L60 -25z' fill='#C9D3CE' opacity='.55'/><path d='M82 -19h5v4h-5z' fill='#F2CF6B'/><circle cx='17' cy='-8' r='8' fill='#0B0B0D'/><circle cx='17' cy='-8' r='3' fill='#8B877C'/><circle cx='69' cy='-8' r='8' fill='#0B0B0D'/><circle cx='69' cy='-8' r='3' fill='#8B877C'/></g>";
}

function fa_truck(float $x, float $y, string $paint, string $box, float $s = 1, bool $guard = false): string
{
    return "<g transform='translate({$x} {$y}) scale({$s})'><path d='M0 -12V-50H70V-12z' fill='{$box}'/><path d='M0 -34H70' stroke='#00000040' stroke-width='3'/><path d='M74 -12V-42H92L100 -28H112V-12z' fill='{$paint}'/><path d='M80 -37H90L96 -28H80z' fill='#C9D3CE' opacity='.6'/><path d='M108 -24h5v5h-5z' fill='#F2CF6B'/>" . ($guard ? "<circle cx='86' cy='-48' r='4.500' fill='#B97F55'/><path d='M80 -43h12l6 -9' stroke='#0B0B0D' stroke-width='3' fill='none'/>" : '')
        . "<circle cx='16' cy='-9' r='9' fill='#0B0B0D'/><circle cx='16' cy='-9' r='3.500' fill='#8B877C'/><circle cx='54' cy='-9' r='9' fill='#0B0B0D'/><circle cx='54' cy='-9' r='3.500' fill='#8B877C'/><circle cx='97' cy='-9' r='9' fill='#0B0B0D'/><circle cx='97' cy='-9' r='3.500' fill='#8B877C'/></g>";
}

function fa_barrel(float $x, float $y, float $s = 1): string
{
    return "<g transform='translate({$x} {$y}) scale({$s})'><path d='M-9 0Q-13 -12 -9 -24H9Q13 -12 9 0z' fill='#7E5630'/><path d='M-10.500 -6H10.500M-10.500 -18H10.500' stroke='#2A2522' stroke-width='2.500'/></g>";
}

/** The sky, the light and the far side of town, or the sea. */
function fa_back(string $phase, string $sky, Closure $r, bool $sea = false): string
{
    [$top, $band, $far, $near, $ground, , , , $orb] = MCC_FIRM_LIGHT[$phase];
    $grey = in_array($sky, ['storm', 'fog', 'rain'], true);
    $o = fa_r(0, 0, 800, 300, $top) . fa_r(0, 118, 800, 122, $band, $grey ? " opacity='.35'" : " opacity='.6'");
    if (!$grey) {
        $o .= fa_c(664, 62, $phase === 'night' ? 17 : 24, $orb, " opacity='.9'") . ($phase === 'night' ? fa_c(657, 57, 15, $top) : '');
    }
    if ($sky !== 'clear') {
        for ($i = 0; $i < ($grey ? 5 : 3); $i++) {
            $x = $i * 190 + $r(-20, 60);
            $y = $r(22, 62);
            $o .= fa_p("M{$x} {$y}q8 -20 34 -16q16 -20 44 -8q24 -8 34 10q24 0 26 14z", $phase === 'day' ? ($grey ? '#465056' : '#9AA39C') : ($grey ? '#0A0C12' : '#2A2B35'), " opacity='.8'");
        }
    }
    if ($sea) {
        $o .= fa_r(0, 168, 800, 132, $phase === 'day' ? '#2F4A50' : ($phase === 'night' ? '#0E1A22' : '#2A3038'));
    } else {
        $d = 'M0 236';
        for ($x = 0; $x < 800; $x += $w) {
            $w = $r(28, 62);
            $d .= 'V' . $r(118, 186) . "h{$w}";
        }
        $o .= fa_p($d . 'V236z', $far) . fa_r(0, 236, 800, 64, $ground) . fa_r(0, 236, 800, 4, $near);
    }
    return $o;
}

/** What is falling in front of everything. */
function fa_weather(string $sky, Closure $r): string
{
    if ($sky === 'fog') {
        return fa_r(0, 90, 800, 60, '#B9BDB6', " opacity='.13'") . fa_r(0, 150, 800, 150, '#B9BDB6', " opacity='.24'");
    }
    if ($sky !== 'rain' && $sky !== 'storm') {
        return '';
    }
    $d = '';
    for ($i = 0; $i < ($sky === 'storm' ? 90 : 55); $i++) {
        $d .= 'M' . $r(0, 830) . ' ' . $r(0, 280) . ($sky === 'storm' ? 'l-11 22' : 'l-5 17');
    }
    return ($sky === 'storm' ? fa_l('M212 0l-16 38h15l-22 46', '#F6EBCB', 4) : '') . fa_l($d, '#C9D6DA', 1.4, " opacity='.45' class='falls'");
}

/** The company's own scene. $f is the company; what it looks like today is all in it. */
function firm_scene(array $f, string $sky = 'clear', string $phase = 'night'): string
{
    $r = art_random((int)($f['id'] ?? 0) * 131 + 17);
    $k = MCC_FIRMS[$f['kind']];
    $sea = $f['kind'] === 'rig' || $f['kind'] === 'ships';
    $fn = 'fa_' . $f['kind'];
    $label = $k['name'] . ', size ' . (int)$f['size'] . ' of ' . MCC_FIRM_SIZE_MAX . ($f['state'] === 'quiet' ? ', shutters down' : '');
    return "<svg class='firm-scene' viewBox='0 0 800 300' preserveAspectRatio='xMidYMax slice' role='img' aria-label='{$label}'>" . fa_back($phase, $sky, $r, $sea)
        . $fn($f, MCC_FIRM_LIGHT[$phase], $r, ['sky' => $sky, 'phase' => $phase, 'busy' => $f['state'] === 'quiet' ? 0 : max(1, min(9, (int)round((int)$f['pull'] / firm_scale((int)$f['size']) / 22))), 'lit' => $phase !== 'day', 'open' => $f['state'] !== 'quiet'])
        . fa_weather($sky, $r) . '</svg>';
}

/* ---- one function a kind ---- */

function fa_stand(array $f, array $c, Closure $r, array $on): string
{
    $n = (int)$f['size'];
    $w = 78;
    $x0 = 330 - $n * 26;
    $pile = ['thin' => 2, 'usual' => 4, 'tall' => 7][$f['st']['plan'] ?? 'usual'] ?? 4;
    // the buildings behind, and a lamp to read by
    $o = fa_r(60, 60, 170, 176, $c[6]) . fa_windows(78, 78, 5, 4, [18, 24, 30, 38], $r, $on['lit'] ? 45 : 5) . fa_r(590, 84, 160, 152, $c[6]) . fa_windows(606, 100, 4, 3, [20, 26, 36, 42], $r, $on['lit'] ? 45 : 5);
    $o .= fa_l('M262 236V84h20', '#0B0B0D', 6) . fa_p('M274 84h22l5 14h-32z', '#0B0B0D') . ($on['lit'] ? fa_p('M270 98h30l28 138h-86z', '#E3B53A', " opacity='.14'") . fa_r(273, 97, 24, 4, '#F2CF6B') : '');
    for ($i = 0; $i < $n; $i++) {
        $x = $x0 + $i * $w;
        $o .= fa_r($x, 136, $w, 100, '#2F4A3C') . fa_r($x, 136, 4, 100, '#22362C');
        if (!$on['open']) {
            $o .= fa_r($x + 8, 152, $w - 14, 80, '#4B4A48') . fa_l('M' . ($x + 8) . ' 164h64M' . ($x + 8) . ' 178h64M' . ($x + 8) . ' 192h64M' . ($x + 8) . ' 206h64', '#38373A', 2);
            continue;
        }
        $o .= fa_r($x + 8, 152, $w - 14, 38, $on['lit'] ? '#E3B53A' : '#8F8464');
        $o .= $i === 0 ? "<g transform='translate(" . ($x + 40) . " 0)'>" . fa_man(0, 206, '#4A3B2B', true, 1) . '</g>' : fa_p('M' . ($x + 14) . ' 158h16v22h-16zM' . ($x + 34) . ' 158h16v22h-16zM' . ($x + 54) . ' 158h14v22h-14z', '#EDE6D4');
        if ((int)$f['wa'] > $i && $i < 3) {
            $o .= fa_p('M' . ($x + 10) . ' 176h10v14h-10zM' . ($x + 60) . ' 178h10v12h-10z', '#8A3A36') . fa_r($x + 11, 172, 8, 4, '#EDE6D4');
        }
        $o .= fa_r($x + 2, 190, $w - 4, 8, '#1C2E25');
        for ($j = 0; $j < $pile; $j++) {
            $o .= fa_r($x + 10 + ($j % 2), 230 - $j * 5, 26, 4, $j % 2 ? '#D8D0BC' : '#EDE6D4') . fa_r($x + 42 - ($j % 2), 230 - max(0, $j - 1) * 5, 26, 4, $j % 2 ? '#EDE6D4' : '#CFC6B0');
        }
    }
    $wide = $n * $w;
    $o .= fa_p('M' . ($x0 - 10) . ' 138L' . ($x0 + 4) . ' 112H' . ($x0 + $wide - 4) . 'L' . ($x0 + $wide + 10) . ' 138z', (int)$f['wb'] > 0 ? '#54606A' : '#8A3A36');
    for ($i = 0; $i < $n * 3 && (int)$f['wb'] === 0; $i++) {
        $o .= fa_p('M' . ($x0 + 8 + $i * 26) . ' 112h12l1 26h-14z', '#EDE6D4');
    }
    $o .= (int)$f['wb'] > 1 ? fa_l('M' . ($x0 + 6) . ' 112v26M' . ($x0 + $wide - 6) . ' 112v26', '#C9A24A', 3) : '';
    $o .= fa_r($x0 + $wide / 2 - 74, 84, 148, 26, '#17130F') . fa_t($x0 + $wide / 2, 103, $f['name'], 19, '#F2CF6B', 136);
    return $o . fa_queue($x0 + $wide + 28, 250, $on['busy'], $r);
}

function fa_cart(array $f, array $c, Closure $r, array $on): string
{
    $at = ($f['st']['roster'] ?? 'sssssss')[firm_dow(firm_today()) - 1] ?? 's';
    // where it stands today
    $o = match ($at) {
        'd' => fa_r(0, 206, 800, 30, '#1B2C33') . fa_l('M560 236V70M600 236V70M560 70h40M560 110l40 40M600 110l-40 40M560 160l40 40M600 160l-40 40M470 84h230M580 50L470 84M580 50l120 34', '#0B0B0D', 5) . fa_l('M490 84v60', '#0B0B0D', 2) . fa_r(474, 144, 34, 24, '#7E5630') . fa_p('M40 206h190l-20 -30H54z', '#26201E') . fa_r(90, 128, 54, 50, '#3C2F2B') . fa_r(106, 96, 16, 34, '#8A3A36'),
        'p' => implode('', array_map(fn (int $x): string => fa_r($x - 4, 170, 9, 66, '#2A1F18') . fa_c($x, 140, 40, '#21382B') . fa_c($x + 24, 156, 28, '#1B2E24') . fa_c($x - 26, 158, 26, '#27432F'), [70, 210, 610, 742])) . fa_r(0, 230, 800, 70, '#25382B') . fa_l('M590 224h80M596 224v12M664 224v12M590 210h80', '#4A3B28', 5),
        't' => fa_r(430, 40, 320, 196, $c[5]) . fa_windows(450, 52, 8, 2, [18, 24, 38, 34], $r, 60) . fa_r(420, 128, 340, 34, '#8A3A36') . fa_t(590, 153, 'TONIGHT: ' . strtoupper(MCC_FIRM_TITLES['comedy'][1]), 22, '#F6EBCB', 310) . fa_p('M430 165h12v4h-12zM470 165h12v4h-12zM510 165h12v4h-12zM550 165h12v4h-12zM590 165h12v4h-12zM630 165h12v4h-12zM670 165h12v4h-12zM710 165h12v4h-12z', '#F2CF6B') . fa_r(560, 172, 70, 64, '#17130F'),
        default => fa_p('M400 236V96L570 40L740 96V236z', $c[5]) . fa_p('M400 96L570 40L740 96z', $c[6]) . fa_c(570, 82, 17, '#EDE6D4') . fa_l('M570 82v-11M570 82l7 5', '#17130F', 3) . fa_p('M430 120h22v96h-22zM490 120h22v96h-22zM628 120h22v96h-22zM688 120h22v96h-22z', $c[6]) . fa_p('M380 236h380v-7H380zM394 229h352v-7H394zM408 222h324v-7H408z', '#6B655B') . fa_r(540, 130, 62, 86, '#17130F'),
    };
    $n = (int)$f['size'];
    for ($i = $n - 1; $i >= 0; $i--) {
        $x = 116 + $i * 88 + ($i % 2) * 6;
        $y = 262 - ($i % 2) * 14;
        $o .= "<g transform='translate({$x} {$y})'>" . fa_man(16, -2, '#EDE6D4', false, 1.05) . fa_l('M34 -44V-104', '#8B877C', 4)
            . fa_p((int)$f['wa'] > 0 ? 'M-26 -92Q34 -138 94 -92z' : 'M-10 -96Q34 -128 78 -96z', '#8A3A36') . fa_p((int)$f['wa'] > 0 ? 'M4 -98Q14 -118 34 -122Q24 -106 24 -92H2zM44 -92Q46 -108 34 -122Q56 -116 66 -92z' : 'M14 -96Q18 -112 34 -115V-96zM50 -96Q48 -110 34 -115Q58 -112 62 -96z', '#EDE6D4')
            . fa_r(-4, -44, 78, 32, '#C9A24A') . fa_r(-4, -44, 78, 7, '#8B6A22') . fa_r(4, -52, 26, 8, '#5C564C') . ((int)$f['wb'] > 0 ? fa_r(34, -58, 34, 14, '#8B877C') . fa_l('M38 -58v14M46 -58v14M54 -58v14M62 -58v14', '#2A2522', 2) : '')
            . ($on['open'] ? fa_l('M12 -56q-7 -9 0 -17t0 -17M22 -56q-7 -9 0 -17t0 -17', '#EDE6D4', 2.5, " opacity='.5' class='steam'") : '') . fa_c(12, -10, 11, '#17130F') . fa_c(12, -10, 6, '#8B877C') . fa_c(58, -10, 11, '#17130F') . fa_c(58, -10, 6, '#8B877C') . ($i === 0 ? fa_t(35, -20, $f['name'], 15, '#17130F', 70) : '') . '</g>';
    }
    return $o . fa_queue(146 + $n * 88, 262, $on['busy'], $r, 20);
}

function fa_garage(array $f, array $c, Closure $r, array $on): string
{
    $bays = (int)$f['size'] + 1;
    $w = 84;
    $x0 = 400 - $bays * $w / 2 - 20;
    $wide = $bays * $w;
    $night = ($f['st']['plan'] ?? '') === 'night';
    $o = fa_p('M' . ($x0 - 14) . ' 236V122h' . ($wide + 98) . 'v114z', '#6B3B32') . fa_r($x0 - 20, 114, $wide + 110, 12, $c[7]) . fa_l('M' . ($x0 - 14) . ' 142h' . ($wide + 98) . 'M' . ($x0 - 14) . ' 158h' . ($wide + 98), '#54302A', 2);
    $o .= fa_r($x0 + 10, 78, $wide - 20, 36, '#17130F') . fa_t($x0 + $wide / 2, 104, $f['name'], 27, $night ? '#EF6A62' : '#F2CF6B', $wide - 40);
    $paint = ['#2F4A50', '#8A3A36', '#C9A24A', '#33302E', '#4C6B4A', '#6C5A7A', '#8B877C'];
    for ($i = 0; $i < $bays; $i++) {
        $x = $x0 + $i * $w;
        $o .= fa_r($x, 164, 74, 72, $on['open'] ? ($on['lit'] ? '#B08A3A' : '#2B2622') : '#4B4A48');
        if (!$on['open']) {
            $o .= fa_l("M{$x} 178h74M{$x} 192h74M{$x} 206h74M{$x} 220h74", '#38373A', 2);
            continue;
        }
        $up = (int)$f['wa'] > 0 && $i <= (int)$f['wa'] - 1 ? 26 : 0;
        $o .= ($up ? fa_r($x + 32, 208, 10, 28, '#5C564C') . fa_r($x + 8, 206, 58, 5, '#8B877C') : '') . fa_car($x + 3, 236 - $up, $paint[($i + (int)($f['id'] ?? 0)) % 7], 0.78);
        $o .= $i % 2 ? fa_man($x + 64, 238, '#3C5566', false, 0.92) : '';
        $o .= fa_r($x, 164, 74, 7, '#4B4A48');
    }
    // the office, and the way out nobody mentions
    $x = $x0 + $wide + 4;
    $o .= fa_r($x, 168, 64, 34, $on['lit'] ? '#E3B53A' : '#8F9A96') . fa_l("M{$x} 185h64M" . ($x + 32) . ' 168v34', '#17130F', 3) . fa_man($x + 20, 214, '#22252F', true, 0.8) . fa_r($x, 202, 64, 34, '#6B3B32');
    if ((int)$f['wb'] > 0) {
        $g = $x + 80;
        $o .= fa_l("M{$g} 236V160h56V236M" . ($g + 14) . ' 160v76M' . ($g + 28) . ' 160v76M' . ($g + 42) . ' 160v76', '#0B0B0D', 4) . ((int)$f['wb'] > 1 ? fa_car($g + 40, 242, '#0E0E12', 0.8) : '');
    }
    for ($i = 0; $i < min(3, $on['busy']); $i++) {
        $o .= fa_car(24 + $i * 104 + $r(0, 12), 286, $paint[$r(0, 6)], 1);
    }
    return $o . fa_l('M' . ($x0 - 40) . ' 236V150h-16v-12h32v12', '#8A3A36', 6);
}

function fa_laundry(array $f, array $c, Closure $r, array $on): string
{
    $n = (int)$f['size'];
    $wide = 190 + $n * 62;
    $x0 = 400 - $wide / 2;
    $o = fa_r($x0, 60, $wide, 176, $c[5]) . fa_r($x0 - 6, 54, $wide + 12, 10, $c[7]) . fa_windows($x0 + 16, 72, intdiv((int)$wide - 24, 34), 1, [18, 24, 34, 40], $r, $on['lit'] ? 40 : 6);
    if ((int)$f['wb'] > 0) {                                     // the second set of books is upstairs, with the lamp on
        $o .= fa_r($x0 + $wide - 66, 70, 46, 28, '#F2CF6B') . fa_man($x0 + $wide - 44, 106, '#22252F', false, 0.7) . fa_r($x0 + $wide - 66, 98, 46, 10, $c[5]);
    }
    $o .= fa_r($x0, 108, $wide, 24, '#2F5A66') . fa_t(400, 127, $f['name'], 22, '#F6EBCB', $wide - 40);
    $o .= fa_r($x0 + 12, 138, $wide - 90, 92, $on['open'] ? ($on['lit'] ? '#D9C68A' : '#9FAFAE') : '#4B4A48');
    $cols = max(2, intdiv((int)$wide - 96, 40));
    $drums = $n * 3 + 1;
    for ($i = 0; $i < min($drums, $cols * 2) && $on['open']; $i++) {
        $x = $x0 + 36 + ($i % $cols) * 40;
        $y = 210 - intdiv($i, $cols) * 40;
        $o .= fa_r($x - 18, $y - 18, 36, 37, (int)$f['wa'] > 0 ? '#3A3D42' : '#EDE6D4') . fa_c($x, $y, 13, '#5C564C') . fa_c($x, $y, 10, '#6FA3B5') . fa_p('M' . ($x - 9) . " {$y}q5 -6 9 0t9 0q-1 10 -9 10t-9 -10z", ['#EDE6D4', '#C97A6B', '#D8D0BC'][$i % 3], " class='spin'");
    }
    if (!$on['open']) {
        $o .= fa_l('M' . ($x0 + 12) . ' 156h' . ($wide - 90) . 'M' . ($x0 + 12) . ' 174h' . ($wide - 90) . 'M' . ($x0 + 12) . ' 192h' . ($wide - 90) . 'M' . ($x0 + 12) . ' 210h' . ($wide - 90), '#38373A', 2);
    }
    $o .= fa_r($x0 + $wide - 62, 146, 44, 90, '#17130F') . fa_r($x0 + $wide - 56, 152, 32, 44, $on['lit'] && $on['open'] ? '#E3B53A' : '#4A5355');
    $o .= fa_r($x0 + 24, 20, 14, 36, $c[7]) . ($on['open'] ? fa_c($x0 + 34, 12, 11, '#D8D6CC', " opacity='.4' class='steam'") . fa_c($x0 + 50, 2, 15, '#D8D6CC', " opacity='.25' class='steam'") : '');
    if ((int)$f['wash'] > 0 && $on['open']) {                    // somebody bringing in more than shirts
        $o .= fa_man($x0 + $wide + 24, 246, '#0E0E12', true, 1.1) . fa_p('M' . ($x0 + $wide + 32) . ' 222h22v16h-22z', '#7E5630');
    }
    // sheets on the line
    $l = $x0 - 130;
    $o .= $l > -60 ? fa_l("M{$l} 236V150M" . ($x0 - 16) . " 236V150M{$l} 156Q" . ($l + 55) . ' 166 ' . ($x0 - 16) . ' 156', '#0B0B0D', 4) . fa_p('M' . ($l + 12) . ' 159h30v44h-30zM' . ($l + 50) . ' 161h26v34h-26zM' . ($l + 82) . ' 160h20v48h-20z', '#EDE6D4') : '';
    return $o . fa_queue($x0 + $wide - 30, 262, min(5, $on['busy']), $r, 22);
}

/** The inside of a hall cut open: walls, roof and lamps. */
function fa_hall(array $c, array $on, float $x, float $w, float $top, string $name, string $wall = ''): string
{
    $o = fa_p("M{$x} 236V{$top}h{$w}V236z", $wall ?: $c[6]);
    $teeth = 'M' . ($x - 8) . " {$top}";
    $n = max(2, (int)round($w / 90));
    for ($i = 0; $i < $n; $i++) {
        $a = $x - 8 + ($w + 16) * $i / $n;
        $teeth .= 'L' . round($a, 1) . ' ' . ($top - 34) . 'L' . round($a + ($w + 16) / $n, 1) . " {$top}";
    }
    $o .= fa_p($teeth . 'z', $c[7]) . fa_r($x - 8, $top - 2, $w + 16, 7, $c[7]);
    for ($i = 0; $i < $n; $i++) {
        $l = round($x + $w * ($i + 0.5) / $n, 1);
        $o .= fa_l("M{$l} " . ($top + 4) . 'v14', '#0B0B0D', 3) . fa_p('M' . ($l - 11) . ' ' . ($top + 25) . 'l6 -8h10l6 8z', $on['open'] ? '#F2CF6B' : '#38373A');
    }
    return $o . fa_r($x + $w / 2 - 105, $top - 64, 210, 30, '#17130F') . fa_l('M' . ($x + $w / 2 - 80) . ' ' . ($top - 34) . 'v32M' . ($x + $w / 2 + 80) . ' ' . ($top - 34) . 'v32', '#0B0B0D', 4) . fa_t($x + $w / 2, $top - 42, $name, 22, '#F2CF6B', 196);
}

function fa_press(array $f, array $c, Closure $r, array $on): string
{
    $u = $f['st']['units'];
    $n = count($u);
    $each = min(118, 620 / $n);
    $w = $n * $each + 30;
    $x0 = 400 - $w / 2;
    $o = fa_hall($c, $on, $x0, $w, 108, $f['name']);
    foreach ($u as $i => $m) {
        $x = $x0 + 15 + $i * $each;
        $s = $each / 118;
        $ink = ['papers' => '#EDE6D4', 'posters' => '#EF6A62', 'book' => '#C9A24A', 'coupons' => '#7FB08A'][$m['t']];
        $o .= "<g transform='translate({$x} 236) scale({$s})'>" . fa_p('M6 0V-66h20v-18h40v18h20V0z', '#33363C') . fa_r(6, -8, 80, 8, '#17130F') . fa_c(26, -46, 15, '#8B877C') . fa_c(26, -46, 5, '#33363C') . fa_c(64, -46, 15, '#8B877C') . fa_c(64, -46, 5, '#33363C') . fa_c(46, -72, 10, '#5C564C')
            . fa_l('M26 -31L46 -20L64 -31M41 -63L20 -60M52 -64L74 -60M78 -46h12v22h20', $ink, 5) . fa_p('M94 0v-10h20V0zM96 -10v-8h16v8z', $ink) . ((int)$f['wb'] > 0 ? fa_l('M12 -26h66', '#E3B53A', 3) : '') . '</g>';
        $o .= $i % 2 === 0 ? fa_man($x + 100 * $s, 246, '#3C5566', false, 0.95) : '';
    }
    for ($i = 0; $i < 2 + (int)$f['wa'] * 3; $i++) {              // rolls of paper by the door
        $x = $x0 + $w + 24 + ($i % 4) * 30;
        $y = 224 - intdiv($i, 4) * 25;
        $o .= fa_c($x, $y, 13, '#D8D0BC') . fa_c($x, $y, 5, '#7E5630');
    }
    $o .= fa_truck(max(-20, $x0 - 142), 262, '#2F4A50', '#D8D0BC', 0.95);
    $stock = (int)($f['st']['stock']['papers'] ?? 0);
    for ($i = 0; $i < min(12, intdiv($stock, 60)); $i++) {
        $o .= fa_r($x0 + 40 + intdiv($i, 3) * 26, 258 - ($i % 3) * 9, 22, 7, '#EDE6D4') . fa_r($x0 + 49 + intdiv($i, 3) * 26, 258 - ($i % 3) * 9, 3, 7, '#7E5630');
    }
    return $o;
}

function fa_brewery(array $f, array $c, Closure $r, array $on): string
{
    $u = $f['st']['units'];
    $n = count($u);
    $each = min(92, 560 / $n);
    $w = $n * $each + 30;
    $x0 = 372 - $w / 2;
    $o = fa_hall($c, $on, $x0, $w, 98, $f['name'], (int)$f['wa'] > 0 ? '#2C3C44' : '');
    foreach ($u as $i => $m) {
        $x = $x0 + 15 + $i * $each;
        $s = $each / 92;
        $days = MCC_FIRM_TASKS['brewery'][$m['t']]['days'];
        $done = 1 - min(1, (int)($m['left'] ?? $days) / $days);
        $h = round(8 + 62 * $done);
        $beer = ['ale' => '#D79A3A', 'stout' => '#3A241A', 'reserve' => '#8C3B24'][$m['t']];
        $o .= "<g transform='translate({$x} 236) scale({$s})'>" . fa_l('M14 0v-12M70 0v-12', '#0B0B0D', 6) . fa_p('M4 -92h76v74q0 8 -8 8H12q-8 0 -8 -8z', '#7E5630') . fa_r(30, -86, 24, 72, '#17130F') . fa_r(30, -14 - $h, 24, $h, $beer) . fa_r(30, -18 - $h, 24, 5, '#EDE6D4') . fa_l('M4 -78h26M54 -78h26M4 -50h26M54 -50h26M4 -26h26M54 -26h26', '#2A2522', 4) . fa_l('M42 -92v-12h30', '#8B877C', 4) . fa_r(60, -10, 10, 6, '#E3B53A') . '</g>';
    }
    $o .= fa_man($x0 + $w - 34, 248, '#EDE6D4', false, 1) . ($n > 3 ? fa_man($x0 + 90, 250, '#4A3B2B', true, 1) : '');
    $n = min(16, max(1, (int)ceil((int)($f['st']['stock']['beer'] ?? 0) / max(1, firm_store_room($f, true)) * (8 + 3 * (int)$f['wb']))));
    for ($i = 0; $i < $n; $i++) {                                 // the yard
        $o .= fa_barrel($x0 + $w + 26 + ($i % 6) * 25 + (intdiv($i, 6) % 2) * 12, 262 - intdiv($i, 6) * 23, 0.95);
    }
    return $o . fa_r($x0 + 12, 24, 24, 52, '#6B3B32') . ($on['open'] ? fa_c($x0 + 28, 14, 13, '#D8D6CC', " opacity='.35' class='steam'") : '') . fa_truck(max(-30, $x0 - 140), 266, '#8A3A36', '#7E5630', 0.95);
}

function fa_club(array $f, array $c, Closure $r, array $on): string
{
    $n = (int)$f['size'];
    $w = 240 + $n * 46;
    $top = 96 - min(3, $n) * 14;
    $x0 = 330 - $w / 2;
    $act = MCC_FIRM_ACTS[($f['st']['roster'] ?? 'bbbbbbb')[firm_dow(firm_today()) - 1]] ?? MCC_FIRM_ACTS['b'];
    $shut = !$on['open'] || $act['draw'] <= 0;
    $wall = (int)$f['wa'] > 0 ? '#4A2030' : '#33262C';
    $o = fa_r($x0, $top, $w, 236 - $top, $wall) . fa_r($x0 - 6, $top - 8, $w + 12, 10, $c[7]) . fa_windows($x0 + 18, $top + 14, max(4, intdiv((int)$w - 30, 36)), max(1, intdiv(110 - $top, 34) + 1), [20, 24, 36, 36], $r, $shut ? 8 : 70, '#E08A5A');
    // the sign: a tall blade and the name along the front
    $sx = $x0 + $w - 34;
    $o .= fa_r($sx, $top - 46, 30, 124, '#17130F') . fa_l('M' . ($sx + 3) . ' ' . ($top - 43) . 'h24v118h-24z', $shut ? '#4B4A48' : '#EF6A62', 2.5);
    foreach (str_split('MUSIC') as $i => $ch) {
        $o .= fa_t($sx + 15, $top - 20 + $i * 22, $ch, 22, $shut ? '#4B4A48' : '#F2CF6B');
    }
    $mid = $x0 + $w / 2 - 14;
    $o .= fa_p('M' . ($mid - 110) . ' 146h220l14 36h-248z', '#17130F') . fa_t($mid, 172, $f['name'], 27, $shut ? '#6F6B62' : '#EF6A62', 210) . fa_r($mid - 124, 182, 248, 7, $shut ? '#38373A' : '#F2CF6B');
    $o .= fa_r($mid - 32, 189, 64, 47, '#0E0D0C') . fa_r($mid - 26, 193, 24, 43, $shut ? '#2A2725' : '#8A3A36') . fa_r($mid + 2, 193, 24, 43, $shut ? '#2A2725' : '#8A3A36');
    $o .= fa_r($mid - 122, 194, 58, 38, '#17130F') . fa_t($mid - 93, 208, 'TONIGHT', 11, '#A39E92', 44) . fa_t($mid - 93, 225, $shut ? 'CLOSED' : ['House band' => 'THE BAND', 'A torch singer' => 'A SINGER', 'A name' => 'A NAME'][$act['name']] ?? '', 14, '#F2CF6B', 48);
    if ((int)$f['wa'] > 0) {
        $o .= fa_p('M' . ($mid - 26) . ' 236h52l22 34h-96z', '#8A3A36') . fa_l('M' . ($mid - 38) . ' 262v-22M' . ($mid + 38) . ' 262v-22', '#E3B53A', 4) . fa_l('M' . ($mid + 38) . ' 244q24 14 46 0t46 0', '#C04A50', 4);
    }
    if ((int)$f['wb'] > 0) {
        $o .= fa_r($x0 + 10, 196, 22, 40, '#0E0D0C') . fa_c($x0 + 21, 190, 3, '#EF6A62');
    }
    if ($shut) {
        return $o;
    }
    $o .= fa_man($mid - 46, 246, '#0E0E12', true, 1.25) . fa_queue($mid + 54, 256, min(9, $on['busy'] + ($act['draw'] > 1.2 ? 3 : 0)), $r, 20);
    return $o . fa_car(max(4, $x0 - 118), 268, '#0E0E12', 1.25) . ($n > 3 ? fa_car(690, 274, '#6C2F36', 1.2) : '');
}

function fa_trucks(array $f, array $c, Closure $r, array $on): string
{
    $n = (int)$f['size'];
    $w = 220 + $n * 34;
    $o = fa_r(40, 96, $w, 140, $c[5]) . fa_p('M32 98L' . (40 + $w / 2) . ' 58L' . (48 + $w) . ' 98z', $c[7]) . fa_t(40 + $w / 2, 90, $f['name'], 21, '#F2CF6B', $w * 0.52);
    $doors = $n + 1;
    for ($i = 0; $i < $doors; $i++) {
        $x = 54 + $i * (($w - 24) / $doors);
        $o .= fa_r($x, 130, ($w - 24) / $doors - 8, 106, $on['lit'] && $on['open'] ? '#8A6A2A' : '#1E1C1E') . fa_r($x, 130, ($w - 24) / $doors - 8, 18 + ($i % 2) * 20, '#5C564C');
    }
    $paint = ['#8A3A36', '#2F4A50', '#C9A24A', '#4C6B4A', '#6C5A7A', '#8B877C', '#33302E'];
    $out = 0;
    $in = 0;
    foreach ($f['st']['units'] as $i => $m) {
        if ($m['t'] === 'yard' || (int)($m['c'] ?? 90) < 25) {    // up on blocks
            $x = 70 + $in++ * 104;
            $o .= fa_truck($x, 234, $paint[$i % 7], '#6B655B', 0.8) . ((int)$f['wb'] > 0 ? fa_man($x + 96, 238, '#3C5566', false, 0.9) : '');
            continue;
        }
        $row = $out % 2;
        $o .= fa_truck(330 + intdiv($out, 2) * 128 + $row * 46, 254 + $row * 34, $paint[$i % 7], ['town' => '#D8D0BC', 'coast' => '#7E8E8A', 'night' => '#26262C'][$m['t']], 0.95, (int)$f['wa'] > 0);
        $out++;
    }
    return $o . fa_l('M' . ($w + 62) . ' 236V120h20', '#0B0B0D', 5) . ($on['lit'] ? fa_r($w + 76, 118, 16, 6, '#F2CF6B') : '') . ((int)$f['wb'] > 0 ? fa_r($w + 100, 168, 76, 68, '#3C2F2B') . fa_r($w + 110, 186, 56, 50, '#E3B53A') . fa_man($w + 136, 236, '#3C5566', false, 0.85) : '');
}

function fa_studio(array $f, array $c, Closure $r, array $on): string
{
    $u = $f['st']['units'];
    $n = count($u);
    $each = min(200, 560 / $n);
    $x0 = 420 - $n * $each / 2;
    // the tower with the name on it, seen from the whole city
    $o = fa_l('M' . ($x0 - 96) . ' 236l16 -128M' . ($x0 - 36) . ' 236l-16 -128M' . ($x0 - 92) . ' 200h52M' . ($x0 - 86) . ' 160h40', '#0B0B0D', 5) . fa_p('M' . ($x0 - 122) . ' 60q56 -22 112 0v46q-56 14 -112 0z', '#8A3A36') . fa_p('M' . ($x0 - 122) . ' 58q56 -40 112 0z', '#54302A') . fa_t($x0 - 66, 92, $f['name'], 19, '#F6EBCB', 98);
    foreach ($u as $i => $m) {
        $x = $x0 + $i * $each;
        $w = $each - 12;
        $o .= fa_p("M{$x} 236V130q" . ($w / 2) . ' -56 ' . $w . ' 0V236z', $i % 2 ? $c[5] : $c[6]) . fa_t($x + $w / 2, 132, (string)($i + 1), 30, '#EDE6D4');
        $shoot = $m['t'] !== 'rent';
        $o .= fa_r($x + $w * 0.2, 150, $w * 0.6, 86, $shoot && $on['open'] ? '#F2CF6B' : '#1E1C1E');
        if ($shoot) {
            $set = ['crime' => fa_p('M0 0v-46h16v46zM22 0v-58h18v58zM46 0v-36h20v36z', '#2A2A36'), 'romance' => fa_c(33, -34, 20, '#EF8A7A') . fa_p('M0 0q33 -22 66 0z', '#54302A'), 'comedy' => fa_p('M4 0v-44h58V0z', '#7FB08A') . fa_r(24, -30, 18, 30, '#EF6A62'), 'war' => fa_p('M0 0q14 -26 30 -10t36 -8V0z', '#4A4632') . fa_l('M10 -8l22 -34l-4 20l20 -26', '#8A3A36', 4)][$m['t']];
            $o .= "<g transform='translate(" . ($x + $w / 2 - 33) . " 232)'>{$set}</g>" . fa_man($x + $w * 0.34, 240, '#22252F', true, 0.9) . fa_l('M' . ($x + $w * 0.72) . ' 240l-8 -30l-8 30M' . ($x + $w * 0.72 - 8) . ' 210v-4', '#0B0B0D', 3) . fa_r($x + $w * 0.72 - 18, 194, 20, 13, '#0B0B0D') . fa_c($x + $w * 0.2 - 8, 180, 5, '#EF6A62');
        }
    }
    // what is in the picture houses now
    $x = $x0 + $n * $each + 6;
    foreach (array_slice($f['st']['out'] ?? [], -3) as $i => $p) {
        if ($x + 60 > 800) {
            break;
        }
        $o .= fa_l('M' . ($x + 8) . ' 236v-34M' . ($x + 46) . ' 236v-34', '#0B0B0D', 4) . fa_r($x, 126 + $i * 4, 54, 78, '#EDE6D4') . fa_r($x + 4, 130 + $i * 4, 46, 42, ['crime' => '#2A2A36', 'romance' => '#B8413B', 'comedy' => '#4C8A62', 'war' => '#6B5A34'][$p['t']]) . fa_t($x + 27, 188 + $i * 4, strtoupper($p['name']), 12, '#17130F', 46);
        $x += 62;
    }
    $o .= (int)$f['wa'] > 0 ? fa_l('M190 300L130 0M610 300L690 0', '#F6EBCB', 10 * (int)$f['wa'], " opacity='.12'") : '';
    $o .= (int)$f['wb'] > 0 ? fa_r($x0 + 14, 246, 92, 26, '#3C2F2B') . fa_t($x0 + 60, 265, 'CUTTING ROOM', 14, '#EDE6D4', 80) : '';
    return $o . fa_car(610, 282, '#EDE6D4', 1.1) . fa_queue(300, 280, min(5, $on['busy']), $r, 34);
}

function fa_ships(array $f, array $c, Closure $r, array $on): string
{
    $hull = ['#8A3A36', '#2A2F3A', '#3C5B4C', '#5C564C', '#4A3B5A', '#7E5630', '#33302E'];
    $ship = function (float $x, float $y, float $s, string $paint, bool $sails) use ($on): string {
        return "<g transform='translate({$x} {$y}) scale({$s})'>" . fa_p('M0 -24H190L176 0H16z', $paint) . fa_r(0, -28, 190, 5, '#EDE6D4') . fa_r(26, -58, 46, 30, '#D8D0BC') . fa_r(32, -52, 34, 7, $on['lit'] ? '#F2CF6B' : '#33414C') . fa_r(40, -84, 16, 28, '#8A3A36') . fa_r(40, -84, 16, 7, '#17130F') . fa_l('M112 -28v-46M112 -70l40 34M112 -70l-30 34M156 -28v-30', '#0B0B0D', 3.5) . fa_p('M86 -28h22v-14H86zM120 -28h26v-12h-26z', '#C9A24A') . ($sails ? fa_c(54, -96, 8, '#D8D6CC', " opacity='.35'") . fa_c(68, -108, 12, '#D8D6CC', " opacity='.22'") : '') . '</g>';
    };
    $o = '';
    $home = [];
    $far = 0;
    foreach ($f['st']['units'] as $i => $m) {
        if (!empty($m['left']) && ($m['now'] ?? '') !== 'dock') {
            $days = MCC_FIRM_TASKS['ships'][$m['now']]['days'];
            $o .= $ship(330 + $far * 82 % 400, 188 + ($far % 3) * 9, 0.3 + 0.05 * ($far % 3), $hull[$i % 7], true);
            $far++;
        } else {
            $home[] = $i;
        }
    }
    foreach (array_slice($home, 0, 4) as $j => $i) {
        $o .= $ship(196 + $j * 146, 246 - ($j % 2) * 14, 0.92, $hull[$i % 7], false);
    }
    $o .= fa_l('M0 214q20 -6 40 0t40 0t40 0t40 0t40 0t40 0t40 0t40 0t40 0t40 0t40 0t40 0t40 0t40 0t40 0t40 0t40 0t40 0t40 0t40 0', '#8FA8A8', 1.6, " opacity='.35' class='waves'");
    // the quay, the sheds and the cranes: a shed for each size
    $o .= fa_r(0, 250, 800, 50, '#4A4540') . fa_r(0, 250, 800, 5, '#6B655B');
    $n = (int)$f['size'];
    for ($i = 0; $i < $n; $i++) {
        $x = $i < 3 ? 8 + $i * 58 : 800 - ($i - 2) * 58;
        $o .= fa_p("M{$x} 250V178l27 -20l27 20v72z", $i % 2 ? '#5A3B32' : '#6B4A3A') . fa_r($x + 14, 210, 26, 40, '#17130F') . fa_r($x + 20, 186, 14, 10, $on['lit'] ? '#F2CF6B' : '#33414C');
    }
    for ($i = 0; $i < intdiv($n + 1, 2); $i++) {
        $x = 214 + $i * 190;
        $o .= fa_l("M{$x} 250V108M" . ($x + 26) . " 250V108M{$x} 140l26 30M{$x} 190l26 30M" . ($x - 14) . ' 108h122M' . ($x + 12) . ' 84l96 24M' . ($x + 12) . ' 84v24', '#0B0B0D', 4) . fa_l('M' . ($x + 92) . ' 108v44', '#0B0B0D', 2) . fa_r($x + 78, 152, 28, 18, '#C9A24A');
    }
    $o .= fa_r(26, 262, 196, 28, '#17130F') . fa_t(124, 283, $f['name'], 21, '#F2CF6B', 180);
    $o .= (int)$f['wa'] > 0 ? fa_l('M760 158V70', '#0B0B0D', 4) . fa_p('M760 74l-30 8v14l30 -6z', '#EF6A62') . fa_l('M748 118h24', '#0B0B0D', 3) : '';
    $o .= (int)$f['wb'] > 0 ? fa_man(690, 292, '#0E0E12', true, 1.05) . fa_r(702, 272, 24, 18, '#7E5630') : '';
    return $o . fa_queue(260, 290, min(4, $on['busy']), $r, 90);
}

function fa_mine(array $f, array $c, Closure $r, array $on): string
{
    $u = $f['st']['units'];
    $n = count($u);
    // the hill is cut open: what matters is under it
    $o = fa_p('M0 150Q120 96 260 118T520 104T800 134V300H0z', '#3A332B') . fa_p('M0 196Q200 176 420 190T800 184V300H0z', '#2D2721') . fa_p('M0 246Q220 232 430 244T800 238V300H0z', '#231E19');
    $each = 560 / $n;
    foreach ($u as $i => $m) {
        $x = round(110 + $i * $each + $each / 2 - 20);
        $deep = min(172, 34 + (int)$m['depth'] * 17);
        $down = !empty($m['down']);
        $o .= fa_r($x - 8, 122, 16, $deep, '#0E0D0C') . fa_l("M{$x} 122v" . ($deep - 14), '#8B877C', 1.5) . fa_r($x - 6, 108 + $deep, 12, 13, '#C9A24A');
        $w = min(38, $each / 2 - 12);
        for ($g = 1; $g <= min(4, (int)ceil((int)$m['depth'] / 2)); $g++) {
            $y = 122 + $deep - 12 - ($g - 1) * 26;
            if ($y < 140) {
                break;
            }
            $o .= fa_r($x - $w, $y - 7, $w * 2, 15, '#0E0D0C') . fa_l('M' . ($x - $w + 8) . ' ' . ($y - 7) . 'v15M' . ($x + $w - 8) . ' ' . ($y - 7) . 'v15', '#7E5630', (int)$m['props'] < 40 ? 1.5 : 4);
        }
        $shine = (int)$m['g'];                                    // the richer the rock, the more of it shows
        $d = '';
        for ($j = 0; $j < max(1, intdiv($shine - 40, 14)); $j++) {
            $d .= 'M' . ($x + ($r(0, 1) ? 1 : -1) * $r(14, 40)) . ' ' . (122 + $deep - $r(-6, 24)) . 'l5 -4l4 5l-5 4z';
        }
        $o .= fa_p($d, $shine >= 130 ? '#F2CF6B' : '#A9A08C');
        // the headframe
        $o .= fa_l('M' . ($x - 20) . ' 124L' . ($x - 5) . ' 66M' . ($x + 20) . ' 124L' . ($x + 5) . ' 66M' . ($x - 14) . ' 102h28M' . ($x - 10) . ' 84h20', '#0B0B0D', 4.5) . fa_c($x, 62, 10, 'none', " stroke='#8B877C' stroke-width='3.500'") . fa_l("M{$x} 53v18M" . ($x - 9) . ' 62h18', '#8B877C', 2);
        $o .= $down ? fa_p('M' . ($x - 26) . ' 176l10 -16l12 8l10 -12l14 10l8 14z', '#5C5246') . fa_l('M' . ($x - 12) . ' 40l24 0', '#EF6A62', 5) : fa_man($x + $w - 14, 122 + $deep - 4, '#C9A24A', false, 0.3);
    }
    $o .= fa_r(12, 82, 92, 52, $c[5]) . fa_p('M6 84L58 58L110 84z', $c[7]) . fa_windows(22, 96, 4, 1, [12, 16, 20, 20], $r, $on['lit'] ? 80 : 10) . fa_r(4, 134, 108, 24, '#17130F') . fa_t(58, 152, $f['name'], 18, '#F2CF6B', 98);
    $o .= (int)$f['wa'] > 0 ? fa_r(118, 96, 26, 30, '#5C564C') . fa_c(131, 111, 10, '#17130F') . fa_l('M131 102v18M122 111h18', '#8B877C', 3, " class='spin'") . fa_l('M131 126v150', '#4B6A78', 4) : '';
    $ore = (int)($f['st']['stock']['metal'] ?? 0) / max(1, firm_store_room($f, true));
    $h = round(10 + 62 * min(1, $ore));
    $x = 668;
    return $o . fa_p("M{$x} 134l" . round(30 + $h * 0.5) . " -{$h}h14l" . round(30 + $h * 0.5) . " {$h}z", '#7D7468') . fa_p('M' . ($x + 40) . ' 130l8 -10l9 10z', '#B9AF9A') . ((int)$f['wb'] > 0 ? fa_l('M' . ($x - 8) . ' 136h122M' . ($x - 8) . ' 136v-34M' . ($x + 114) . ' 136v-34', '#7E5630', 5) : '') . fa_queue(200, 122, min(4, $on['busy']), $r, 130);
}

function fa_plane(float $x, float $y, float $s, string $paint, float $turn = 0): string
{
    return "<g transform='translate({$x} {$y}) rotate({$turn}) scale({$s})'>" . fa_p('M0 -22Q-14 -30 -16 -52h18L22 -30H118Q140 -28 146 -17Q140 -8 118 -6H20Q6 -10 0 -22z', '#C9CCC6') . fa_p('M-16 -52h18L22 -30H10Q-8 -34 -16 -52z', $paint) . fa_l('M22 -20H132', $paint, 4) . fa_p('M30 -28h7v5h-7zM44 -28h7v5h-7zM58 -28h7v5h-7zM72 -28h7v5h-7zM86 -28h7v5h-7zM100 -28h7v5h-7zM120 -28h12l4 6h-16z', '#22303A') . fa_p('M52 -14H98L70 4H40z', '#8F948F') . fa_r(76, -8, 24, 8, '#5C564C') . fa_l('M103 -16v24', '#17130F', 3) . fa_c(70, 5, 5, '#0B0B0D') . fa_c(122, 5, 4, '#0B0B0D') . '</g>';
}

function fa_airline(array $f, array $c, Closure $r, array $on): string
{
    $n = (int)$f['size'];
    $paint = ['#8A3A36', '#2F5A66', '#C9A24A', '#4C6B4A', '#6C5A7A'][(int)($f['id'] ?? 0) % 5];
    $o = fa_r(0, 236, 800, 64, '#33353A') . fa_l('M20 284h60M130 284h60M240 284h60M350 284h60M460 284h60M570 284h60M680 284h60', '#D8D0BC', 4);
    $w = 120 + $n * 22;
    $o .= fa_p("M24 236V130Q" . (24 + $w / 2) . ' 76 ' . (24 + $w) . ' 130V236z', (int)$f['wa'] > 0 ? '#6B7A7C' : $c[5]) . fa_p('M40 236V146Q' . (24 + $w / 2) . ' 106 ' . (8 + $w) . ' 146V236z', $on['lit'] && $on['open'] ? '#B08A3A' : '#1E1C1E') . fa_t(24 + $w / 2, 120, $f['name'], 19, '#17130F', $w * 0.6);
    // the terminal grows a floor with every second size, the tower stands over it
    $t = 24 + $w + 20;
    $h = 40 + intdiv($n + 1, 2) * 26;
    $o .= fa_r($t, 236 - $h, 170, $h, $c[5]) . fa_windows($t + 10, 236 - $h + 8, 7, intdiv($h, 26), [15, 13, 22, 25], $r, $on['lit'] ? 75 : 15) . fa_r($t + 180, 116, 18, 120, $c[6]) . fa_p('M' . ($t + 166) . ' 92h46l-7 26h-32z', '#22303A') . fa_r($t + 162, 86, 54, 7, $c[7]) . fa_r($t + 172, 98, 34, 10, $on['lit'] ? '#F2CF6B' : '#8FA0A4') . fa_l('M' . ($t + 189) . ' 86v-22', '#0B0B0D', 3) . fa_c($t + 189, 62, 3.5, '#EF6A62');
    $grounded = in_array($on['sky'], ['storm', 'fog'], true) || !$on['open'];
    $down = $up = 0;
    foreach ($f['st']['units'] as $i => $m) {
        if ($m['t'] === 'hangar') {
            $o .= fa_plane(48, 230, 0.75, $paint) . fa_man(140, 238, '#C9A24A', false, 0.8);
        } elseif ($grounded || $i % 2 === 0) {
            $o .= fa_plane($t + 150 + ($down % 3) * 150 - intdiv($down, 3) * 420, 262 + intdiv($down, 3) * 24, 0.86, $paint);
            $down++;
        } else {
            $o .= fa_plane(420 + ($up * 134) % 330, 132 - ($up % 3) * 38, 0.4 + 0.1 * ($up % 2), $paint, -11);
            $up++;
        }
    }
    return $o . ((int)$f['wb'] > 0 ? fa_p('M' . ($t + 40) . ' 236h52l10 40h-72z', '#8A3A36') : '') . fa_queue($t + 30, 262, min(5, $on['busy']), $r, 20);
}

function fa_casino(array $f, array $c, Closure $r, array $on): string
{
    $n = (int)$f['size'];
    $wall = $on['lit'] ? '#3A2A34' : '#75606A';
    $o = '';
    for ($i = 0; $i < $n - 1; $i++) {                             // the wings, one a size, left and right by turns
        $x = 400 + ($i % 2 ? 1 : -1) * (150 + intdiv($i, 2) * 92) - 46;
        $top = 122 + intdiv($i, 2) * 14;
        $o .= fa_r($x, $top, 92, 236 - $top, $c[5]) . fa_r($x - 4, $top - 7, 100, 9, '#C9A24A') . fa_windows($x + 11, $top + 12, 4, intdiv(210 - $top, 28), [12, 17, 19, 28], $r, $on['open'] ? 82 : 6);
    }
    $o .= fa_r(292, 88, 216, 148, $wall) . fa_p('M280 90h240l-22 -18H302z', '#C9A24A') . fa_p('M340 72Q400 14 460 72z', '#2F5A4C') . fa_l('M400 42V14', '#C9A24A', 4) . fa_c(400, 12, 5, '#F2CF6B');
    $o .= fa_windows(308, 104, 7, 1, [16, 22, 30, 30], $r, $on['open'] ? 100 : 5) . fa_r(300, 136, 200, 38, '#17130F') . fa_t(400, 165, $f['name'], 30, $on['open'] ? '#F2CF6B' : '#6F6B62', 184);
    $dots = '';
    for ($i = 0; $i < 14; $i++) {
        $dots .= 'M' . (304 + $i * 14.6) . ' 131h5v5h-5zM' . (304 + $i * 14.6) . ' 175h5v5h-5z';
    }
    $o .= fa_p($dots, $on['open'] ? '#F6EBCB' : '#4B4A48', " class='bulbs'");
    $o .= fa_p('M306 236v-50h12v50zM346 236v-50h12v50zM442 236v-50h12v50zM482 236v-50h12v50z', '#D8D0BC') . fa_r(366, 186, 68, 50, $on['open'] ? '#E3B53A' : '#17130F') . ($on['open'] && (int)$f['wa'] > 0 ? fa_l('M400 186v10', '#7A5A1A', 2) . fa_p('M384 196h32l-6 10h-20z', '#FFF6DA') . fa_p('M390 206h4v5h-4zM398 206h4v7h-4zM406 206h4v5h-4z', '#FFF6DA') : '') . fa_l('M400 186v50', '#17130F', 3);
    $o .= fa_p('M366 236h68l34 64H332z', '#8A3A36');
    if ((int)$f['wb'] > 0) {
        $o .= fa_p('M384 60q16 -12 32 0q-16 12 -32 0z', '#F6EBCB') . fa_c(400, 60, 5, '#17130F');
    }
    if (!$on['open']) {
        return $o;
    }
    $o .= fa_man(352, 252, '#8A3A36', true, 1.15) . fa_man(448, 252, '#8A3A36', true, 1.15) . fa_queue(474, 262, min(6, $on['busy']), $r, 22);
    foreach (array_slice([[196, '#0E0E12'], [84, '#6C2F36'], [650, '#EDE6D4']], 0, 1 + intdiv($n, 2)) as [$x, $p]) {
        $o .= fa_car($x, 284, $p, 1.25);
    }
    return $o . ($on['lit'] ? fa_l('M320 90L250 0M480 90L560 0', '#F6EBCB', 16, " opacity='.1'") : '');
}

/** The rig, cut open from the derrick to the oil. */
function fa_rig(array $f, array $c, Closure $r, array $on): string
{
    $u = $f['st']['units'];
    $n = count($u);
    $storm = $on['sky'] === 'storm';
    $wide = 190 + $n * 46;
    $x0 = 372 - $wide / 2;
    $deck = 112;
    // under the water: the bed, the wells and what they found
    $o = fa_p('M0 238Q160 228 340 240T800 234V300H0z', '#2E2822') . fa_p('M0 268Q220 258 460 270T800 264V300H0z', '#211C18');
    $slot = fn (int $i): float => $x0 + 70 + ($wide - 110) * ($i + 0.5) / $n;
    foreach ($u as $i => $w) {
        $x = round($slot($i));
        if ($w['s'] === 'empty') {
            continue;
        }
        $share = $w['s'] === 'flow' || $w['s'] === 'dry' ? 1 : ($w['s'] === 'blown' ? 0.6 : (int)($w['stage'] ?? 0) / max(1, (int)($w['depth'] ?? 5)));
        $end = round(238 + 44 * $share);
        $o .= fa_l("M{$x} 126V{$end}", $w['s'] === 'blown' ? '#5A2A26' : '#8B877C', 4) . ($w['s'] === 'flow' ? fa_l("M{$x} 126V{$end}", '#0B0B0D', 2) : '');
        if ($w['s'] === 'flow') {
            $rx = round(8 + 17 * min(1, sqrt((int)$w['left'] / 500000)));
            $o .= "<ellipse cx='{$x}' cy='" . ($end + 4) . "' rx='{$rx}' ry='7' fill='#0B0B0D' stroke='#C9A24A' stroke-width='1.500'/>";
        } elseif ($w['s'] === 'drill') {
            $o .= fa_p('M' . ($x - 6) . " {$end}h12l-6 10z", '#E3B53A');
        } elseif ($w['s'] === 'kick') {
            $o .= fa_l('M' . ($x - 12) . " {$end}l6 -10M" . ($x + 12) . " {$end}l-6 -10M{$x} " . ($end + 12) . 'v-14', '#EF6A62', 4);
        }
    }
    // the legs, and the water in front of the far pair
    $legs = 'M' . ($x0 + 20) . " {$deck}L" . ($x0 + 4) . ' 244M' . ($x0 + $wide - 20) . " {$deck}L" . ($x0 + $wide - 4) . ' 244M' . ($x0 + $wide * 0.36) . " {$deck}V240M" . ($x0 + $wide * 0.66) . " {$deck}V240";
    $o .= fa_l($legs, '#17191F', 13) . fa_l($legs, '#C9702E', 6) . fa_l('M' . ($x0 + 14) . ' 158L' . ($x0 + $wide * 0.36) . ' 130M' . ($x0 + 14) . ' 130L' . ($x0 + $wide * 0.36) . ' 158M' . ($x0 + $wide * 0.66) . ' 130L' . ($x0 + $wide - 14) . ' 158M' . ($x0 + $wide * 0.66) . ' 158L' . ($x0 + $wide - 14) . ' 130', '#17191F', 4);
    $h = $storm ? 11 : 5;
    $wave = "M-40 176";
    for ($i = 0; $i < 22; $i++) {
        $wave .= 'q20 -' . $h * 2 . " 40 0";
    }
    $o .= fa_p($wave . 'V200H-40z', $on['phase'] === 'day' ? '#3F6068' : '#1B2F3A', " opacity='.85' class='waves'");
    // the deck: a block for each size, stacked two high
    $o .= fa_r($x0, $deck - 4, $wide, 14, '#2A2D33') . fa_r($x0, $deck - 8, $wide, 4, '#C9A24A');
    for ($i = 0; $i < (int)$f['size'] + 1; $i++) {
        $x = $x0 + 8 + intdiv($i, 3) * 48;
        $y = $deck - 30 - ($i % 3) * 22;
        $o .= fa_r($x, $y, 44, 22, $i % 2 ? '#8F948F' : '#B7B3A5') . fa_windows($x + 6, $y + 7, 3, 1, [7, 7, 12, 12], $r, $on['lit'] ? 85 : 20);
    }
    // the derrick stands over whichever slot is being drilled
    $at = 0;
    foreach ($u as $i => $w) {
        if (in_array($w['s'], ['drill', 'kick'], true)) {
            $at = $i;
            break;
        }
    }
    $x = max($x0 + 92, round($slot($at)));
    $o .= fa_l('M' . ($x - 26) . " {$deck}L" . ($x - 6) . ' 10M' . ($x + 26) . " {$deck}L" . ($x + 6) . ' 10M' . ($x - 7) . ' 12h14M' . ($x - 21) . ' 86L' . ($x + 15) . ' 58M' . ($x + 21) . ' 86L' . ($x - 15) . ' 58M' . ($x - 15) . ' 58L' . ($x + 10) . ' 34M' . ($x + 15) . ' 58L' . ($x - 10) . ' 34M' . ($x - 21) . ' 86h42M' . ($x - 15) . ' 58h30M' . ($x - 10) . ' 34h20', '#C9702E', 3.5) . fa_l("M{$x} 12v96", '#0B0B0D', 2) . fa_c($x, 7, 3.5, '#EF6A62');
    if ((int)$f['wa'] > 0) {
        $o .= fa_r($x - 9, $deck - 6 - 8 * (int)$f['wa'], 18, 8 * (int)$f['wa'], '#EF6A62') . fa_l('M' . ($x - 13) . ' ' . ($deck - 10) . 'h26', '#17130F', 3);
    }
    $tanks = 1 + (int)$f['wb'];
    $full = min(1, (int)($f['st']['stock']['oil'] ?? 0) / max(1, firm_store_room($f, true)));
    for ($i = 0; $i < $tanks; $i++) {
        $tx = $x0 + $wide - 34 - $i * 30;
        $o .= fa_r($tx, $deck - 42, 26, 34, '#D8D0BC') . fa_r($tx, $deck - 8 - round(34 * $full), 26, round(34 * $full), '#17130F') . fa_l('M' . $tx . ' ' . ($deck - 42) . 'h26v34h-26z', '#5C564C', 2);
    }
    // the flare burns while oil comes up
    $flow = array_filter($u, fn (array $w): bool => $w['s'] === 'flow');
    $fx = $x0 + $wide;
    $o .= fa_l("M{$fx} {$deck}l44 -52", '#5C564C', 4) . ($flow ? fa_p('M' . ($fx + 44) . ' ' . ($deck - 50) . 'q-12 -16 0 -34q4 10 12 12q12 14 -4 24z', '#F0A63C', " class='flame'") . fa_p('M' . ($fx + 46) . ' ' . ($deck - 52) . 'q-5 -8 1 -17q7 8 4 16z', '#F6EBCB') : '');
    foreach ($u as $i => $w) {
        if ($w['s'] === 'blown') {
            $bx = round($slot($i));
            $o .= fa_p('M' . ($bx - 16) . ' ' . ($deck + 8) . 'l6 -20l8 9l5 -14l9 16l6 9z', '#17130F') . fa_c($bx, $deck - 30, 15, '#0B0B0D', " opacity='.6'") . fa_c($bx + 14, $deck - 52, 21, '#0B0B0D', " opacity='.4'");
        } elseif ($w['s'] === 'kick') {
            $bx = round($slot($i));
            $o .= fa_p('M' . ($bx - 5) . ' ' . ($deck - 8) . 'l-9 -70l14 24l14 -24l-9 70z', '#3A3128', " opacity='.9'");
        }
    }
    $o .= fa_r($x0 + $wide * 0.3, $deck + 10, $wide * 0.4, 20, '#17130F') . fa_t($x0 + $wide / 2, $deck + 26, $f['name'], 18, '#F2CF6B', $wide * 0.38);
    // a tanker calls when there is something to take and the sea lets it
    if (!$storm && $full > 0.02) {
        $o .= "<g transform='translate(" . min(620, $fx + 40) . " 196)'>" . fa_p('M0 -20H168L156 4H14z', '#2A2F3A') . fa_r(0, -24, 168, 5, '#8A3A36') . fa_r(18, -48, 32, 24, '#D8D0BC') . fa_r(24, -66, 12, 18, '#8A3A36') . fa_l('M64 -26h88', '#8B877C', 4) . '</g>';
    }
    return $o;
}
