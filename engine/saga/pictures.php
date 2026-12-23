<?php
declare(strict_types=1);

/**
 * LMCodes: the drawings of The Fourth Column. Flat shapes and one lamp, as in engine/story/pictures.php, but each place has a
 * colour of its own, so that a player knows where they are before reading a word. 1000 by 340, cropped at the sides on
 * a phone: what matters stands between 280 and 720. saga_face() draws the people, saga_thing_svg() the keepsakes.
 */

/** Somebody standing with their feet at ($x, $y), $s times life size. $hat: brim, cap, none, bun, short; $skirt for a coat that ends in one. */
function saga_figure(int $x, int $y, float $s = 1, string $hat = 'brim', string $fill = '#08080B', bool $skirt = false): string
{
    $top = ['brim' => 'M-21 -138q21 -7 42 0l-1 4q-20 -5 -40 0zM-13 -138l2 -15q11 -5 14 0q7 -4 9 2l1 13z', 'cap' => 'M-13 -136q0 -14 13 -14t13 11l8 3v3z', 'none' => 'M-11 -132q-2 -17 11 -17t11 17z',
        'bun' => 'M-12 -130q-2 -18 12 -18t12 18zM-6 -148a7 6 0 1 1 12 0z', 'short' => 'M-13 -124q-2 -25 13 -25t13 25l-4 0q0 -12 -9 -13t-9 13z', 'top' => 'M-19 -138h38v4h-38zM-12 -138v-26h24v26z', 'naval' => 'M-17 -136q17 -9 34 0l-3 5h-28zM-15 -139q1 -11 15 -11t15 11z'][$hat];
    $body = $skirt ? 'M-22 -92q4 -20 22 -20t22 20l4 42l10 50h-72l10 -50z' : 'M-24 -92q4 -20 24 -20t24 20l7 62h-9l3 30h-20l-5 -28l-5 28h-20l3 -30h-9z';
    return "<g transform='translate({$x} {$y}) scale({$s})' fill='{$fill}'><path d='M-11 -128a11 13 0 1 0 22 0a11 13 0 1 0 -22 0{$body}'/><path d='{$top}'/></g>";
}

function saga_picture(string $key): string
{
    $r = art_random(crc32($key) % 9973 + 3);
    $gold = '#E3B53A';
    $dark = '#08080B';
    $sky = fn (string $c): string => "<rect width='1000' height='340' fill='{$c}'/>";
    $box = fn (int $x, int $y, int $w, int $h, string $c, string $more = ''): string => "<rect x='{$x}' y='{$y}' width='{$w}' height='{$h}' fill='{$c}' {$more}/>";
    $line = fn (string $d, string $c, float $w = 4, string $more = ''): string => "<path d='{$d}' stroke='{$c}' stroke-width='{$w}' fill='none' {$more}/>";
    $fill = fn (string $d, string $c, string $more = ''): string => "<path d='{$d}' fill='{$c}' {$more}/>";
    $man = saga_figure(...);
    $roofs = function (int $base, int $lo, int $hi, string $c, int $from = 0, int $to = 1000, int $w1 = 40, int $w2 = 96) use ($r): string {
        $d = '';
        for ($x = $from; $x < $to; $x += $w) {
            $w = min($r($w1, $w2), $to - $x);
            $d .= "M{$x} {$base}V" . ($base - $r($lo, $hi)) . "h{$w}V{$base}z";
        }
        return "<path fill='{$c}' d='{$d}'/>";
    };
    $gables = function (int $base, int $lo, int $hi, string $c) use ($r): string {
        $d = '';
        for ($x = -10; $x < 1000; $x += $w) {
            $w = $r(54, 92);
            $h = $r($lo, $hi);
            $d .= "M{$x} {$base}v-{$h}l" . ($w / 2) . ' -' . $r(24, 52) . 'l' . ($w / 2) . " " . $r(24, 40) . "V{$base}z";
        }
        return "<path fill='{$c}' d='{$d}'/>";
    };
    $wet = function (int $many, string $c = '#9FB4C4', int $dx = -7, float $o = .3) use ($r): string {
        $d = '';
        for ($i = 0; $i < $many; $i++) {
            $d .= 'M' . $r(0, 1020) . ' ' . $r(-10, 320) . "l{$dx} 24";
        }
        return "<path d='{$d}' stroke='{$c}' stroke-width='1.6' opacity='{$o}'/>";
    };
    $snow = function (int $many) use ($r): string {
        $d = '';
        for ($i = 0; $i < $many; $i++) {
            $d .= 'M' . $r(0, 1000) . ' ' . $r(0, 330) . 'h.1';
        }
        return "<path d='{$d}' stroke='#E8EEF2' stroke-width='5' stroke-linecap='round' opacity='.7'/>";
    };
    $panes = function (int $x, int $y, int $cols, int $rows, int $w, int $h, int $gap, string $off, string $on, int $lit) use ($r): string {
        $a = $b = '';
        for ($i = 0; $i < $cols * $rows; $i++) {
            $p = 'M' . ($x + ($i % $cols) * ($w + $gap)) . ' ' . ($y + intdiv($i, $cols) * ($h + $gap)) . "h{$w}v{$h}h-{$w}z";
            if ($r(1, 100) <= $lit) {
                $b .= $p;
            } else {
                $a .= $p;
            }
        }
        return "<path d='{$a}' fill='{$off}'/><path d='{$b}' fill='{$on}'/>";
    };
    $cone = fn (int $x, int $y, int $half, int $to, float $o = .16): string => "<path fill='{$gold}' opacity='{$o}' d='M{$x} {$y}L" . ($x - $half) . " {$to}H" . ($x + $half) . "z'/>";
    $shade = fn (int $x, int $y, string $c = '#B98A22'): string => "<path stroke='{$dark}' stroke-width='4' d='M{$x} 0V" . ($y - 26) . "'/><path fill='{$c}' d='M" . ($x - 34) . " {$y}l18 -28h32l18 28z'/><ellipse cx='{$x}' cy='" . ($y + 1) . "' rx='24' ry='6' fill='#FFE9A8'/>";
    $bottles = function (int $y, int $from, int $to) use ($r): string {
        $o = '';
        for ($x = $from; $x < $to; $x += $r(17, 25)) {
            $h = $r(24, 44);
            $o .= "<path fill='" . ['#4A5B3A', '#6E3A22', '#8A6A2A', '#3A4A52', '#5B2A2E'][$r(0, 4)] . "' d='M{$x} {$y}v-" . ($h - 12) . "l4 -6v-8h5v8l4 6v" . ($h - 12) . "z'/>";
        }
        return $o;
    };
    $drawers = function (int $x0, int $x1, int $y0, int $y1, int $w, int $h, string $c, string $face, string $knob) use ($r): string {
        $a = $k = '';
        for ($y = $y0; $y < $y1; $y += $h) {
            for ($x = $x0; $x < $x1; $x += $w) {
                $a .= "M{$x} {$y}h" . ($w - 4) . 'v' . ($h - 4) . 'h-' . ($w - 4) . 'z';
                $k .= 'M' . ($x + $w / 2 - 6) . ' ' . ($y + $h / 2) . 'h8';
            }
        }
        return "<rect x='{$x0}' y='{$y0}' width='" . ($x1 - $x0) . "' height='" . ($y1 - $y0) . "' fill='{$c}'/><path d='{$a}' fill='{$face}'/><path d='{$k}' stroke='{$knob}' stroke-width='4'/>";
    };
    $ship = fn (int $x, int $y, float $s, string $c): string => "<g transform='translate({$x} {$y}) scale({$s})' fill='{$c}'><path d='M-150 0h300l-22 26h-262zM-80 0v-20h150v20zM-40 -20v-18h70v18zM-12 -38v-30h8v30zM24 -38v-22h18v22zM-120 0v-10h26v10z'/><path d='M-8 -66L-148 0M-8 -66L148 0M-14 -80h12' stroke='{$c}' stroke-width='2.5' fill='none'/></g>";
    switch ($key) {
        case 'lantern':                                                        // the bar, late
            return $sky('#1D1714') . $box(0, 0, 1000, 250, '#2A1F18') . $box(180, 40, 640, 150, '#1A120E') . $box(180, 108, 640, 6, '#4A3524') . $box(180, 184, 640, 8, '#4A3524') . $bottles(108, 200, 800) . $bottles(184, 194, 810)
                . $cone(420, 78, 190, 300, .13) . $cone(640, 78, 190, 300, .13) . $shade(420, 78) . $shade(640, 78) . $man(566, 306, 1.35, 'bun', '#0B0908', true) . $box(0, 236, 1000, 18, '#6B4426') . $box(0, 254, 1000, 86, '#3A2416')
                . $line('M90 254v86M260 254v86M430 254v86M600 254v86M770 254v86M920 254v86', '#2A190F', 5) . $fill('M356 206h20l-3 30h-14z', '#C9D6D0', "opacity='.7'") . $fill('M359 222h14l-1 13h-12z', $gold)
                . $box(690, 214, 34, 22, '#8E8E94') . $box(694, 219, 26, 3, '#3A3A40') . $box(694, 226, 18, 2, '#3A3A40');
        case 'rain':                                                           // a street in the wet, somebody waiting
            return $sky('#141A22') . $roofs(230, 60, 170, '#1C2530') . $box(0, 230, 1000, 110, '#0F141A') . $panes(300, 96, 3, 3, 18, 22, 20, '#121820', '#5B4A24', 30) . $panes(620, 80, 4, 3, 18, 22, 20, '#121820', '#5B4A24', 35)
                . $line('M516 340V70h-38', '#050507', 9) . $fill('M456 64h36l10 18h-56z', '#050507') . $cone(474, 82, 130, 322) . $fill('M340 330q130 -22 260 0z', $gold, "opacity='.3'") . $man(430, 326, 1.4) . $fill('M690 250h74v90h-74z', '#0A0D12') . $man(728, 336, 1.1, 'cap', '#050608') . $wet(170);
        case 'alley':                                                          // dustbins, a big coat, cards
            return $sky('#191C24') . $fill('M0 0h400l-30 340H0z', '#101218') . $fill('M620 0h380v340H650z', '#0C0E13') . $box(400, 0, 222, 200, '#262B36') . $line('M0 70h394M0 140h388M0 210h382M0 280h376M630 70h370M634 140h366M640 210h360', '#1B1E27', 3)
                . $cone(560, 40, 120, 330, .2) . $line('M560 0v26', '#050507', 5) . $fill('M540 26h40l8 16h-56z', '#050507') . $man(520, 330, 1.7) . $box(600, 226, 76, 104, '#30343F') . $fill('M590 216h96l-8 -14h-80z', '#444A58') . $box(690, 244, 66, 86, '#272B35') . $fill('M682 236h82l-8 -12h-66z', '#3B404D')
                . $fill('M556 214l30 -8l4 16l-30 8zM574 196l28 -4l2 16l-28 4z', '#A9AAB0') . $fill('M430 326l26 -6l3 8l-26 6zM462 334l24 3l-1 6l-24 -3z', '#8E8E94') . $wet(110);
        case 'customs':                                                        // two clocks that disagree
            $clock = fn (int $x, string $hands): string => "<circle cx='{$x}' cy='92' r='50' fill='#3B2A1C'/><circle cx='{$x}' cy='92' r='42' fill='#EFE7D3'/><path d='M{$x} 58v8M{$x} 118v8M" . ($x - 34) . ' 92h8M' . ($x + 26) . " 92h8' stroke='#6B5A44' stroke-width='3'/><path d='{$hands}' stroke='#17120E' stroke-width='5' stroke-linecap='round'/><circle cx='{$x}' cy='92' r='4' fill='#17120E'/>";
            return $sky('#24403F') . $box(0, 0, 1000, 20, '#1A302F') . $box(0, 176, 1000, 164, '#1A302F') . $clock(420, 'M420 92L420 66M420 92l18 10') . $clock(580, 'M580 92L597 71M580 92l17 13') . $box(700, 40, 130, 118, '#8FB0AE') . $line('M765 40v118M700 99h130', '#1A302F', 7) . $ship(765, 140, .3, '#24403F')
                . $man(500, 330, 1.3, 'bun', '#0A1414', true) . $box(230, 232, 540, 18, '#8A6236') . $box(250, 250, 500, 90, '#5A3D20') . $box(300, 220, 60, 12, '#EFE7D3') . $box(306, 214, 52, 8, '#D9CDB2') . $fill('M640 232q-4 -30 14 -34l2 -10l8 8h10l8 -8l2 12q14 8 10 32z', '#0A0D0D') . $line('M688 230q22 -4 14 -24', '#0A0D0D', 7, "stroke-linecap='round'");
        case 'quay':                                                           // crane, sack, night watch
            return $sky('#152430') . "<circle cx='300' cy='70' r='26' fill='#D8DCD2'/>" . $roofs(210, 20, 70, '#1D3140', 0, 440) . $box(620, 70, 380, 190, '#0E1820') . $fill('M600 74l200 -54l200 54z', '#0A1218') . $box(700, 110, 74, 84, '#2A2010') . $box(706, 116, 62, 72, '#B98A22', "opacity='.55'") . $line('M560 0v96', '#05080B', 4) . $line('M430 30L700 14M480 340V24', '#05080B', 11) . $line('M480 90l-46 -56M480 110l80 -84', '#05080B', 5)
                . $fill('M536 98q24 -14 48 0l8 66q-32 20 -64 0z', '#7E8188') . $fill('M546 98q14 -20 28 0z', '#5B5E66') . $box(0, 262, 1000, 78, '#0B1319') . $line('M0 290h380M120 312h500M560 288h260', '#24404F', 3) . $man(642, 262, .85, 'cap') . $box(660, 236, 40, 26, '#1D1810') . "<circle cx='690' cy='222' r='20' fill='{$gold}' opacity='.3'/><circle cx='690' cy='222' r='6' fill='#FFE9A8'/>" . $man(360, 336, 1.1, 'cap');
        case 'cards':                                                          // rows of grey cards on the boards
            $o = $sky('#2A211A') . $line('M0 60h1000M0 130h1000M0 200h1000M0 270h1000', '#1D1611', 4);
            for ($i = 0; $i < 28; $i++) {
                $x = 150 + ($i % 7) * 104 + $r(-6, 6);
                $y = 26 + intdiv($i, 7) * 76 + $r(-5, 5);
                $hot = $i === 17;
                $o .= "<g transform='rotate(" . $r(-5, 5) . " {$x} {$y})'>" . $box($x, $y, 84, 54, $hot ? '#EADFC4' : ['#8E8E94', '#83838A', '#96969B'][$i % 3]) . $box($x + 9, $y + 12, 52, 4, $hot ? '#7E2F2A' : '#4A4A50') . $box($x + 9, $y + 22, 64, 3, '#5F5F66') . $box($x + 9, $y + 31, 40, 3, '#5F5F66') . '</g>';
            }
            return $o . "<circle cx='500' cy='150' r='330' fill='none' stroke='#0C0907' stroke-width='250' opacity='.45'/>";
        case 'shop':
        case 'shopnight':                                                      // clocks, clocks, a cuckoo
            $night = $key === 'shopnight';
            $wall = $night ? '#171A24' : '#3A2E1F';
            $wood = $night ? '#2A2430' : '#6B4A28';
            $dial = $night ? '#8E93A8' : '#EFE7D3';
            $o = $sky($wall);
            foreach ([[210, 80, 34], [300, 60, 24], [382, 98, 30], [640, 70, 28], [720, 104, 36], [806, 66, 24], [130, 130, 26], [880, 130, 30], [300, 150, 22], [806, 152, 20]] as [$x, $y, $s]) {
                $a = $r(0, 359);
                $b = $r(0, 359);
                $o .= "<circle cx='{$x}' cy='{$y}' r='" . ($s + 6) . "' fill='{$wood}'/><circle cx='{$x}' cy='{$y}' r='{$s}' fill='{$dial}'/><path d='M{$x} {$y}v-" . ($s * .7) . "' transform='rotate({$a} {$x} {$y})' stroke='#17120E' stroke-width='3'/><path d='M{$x} {$y}v-" . ($s * .45) . "' transform='rotate({$b} {$x} {$y})' stroke='#17120E' stroke-width='4'/>";
            }
            $o .= $fill('M452 90l58 -44l58 44v82H452z', $night ? '#4A2F22' : '#5A3018') . $fill('M440 96l70 -54l70 54l-10 6l-60 -46l-60 46z', $night ? '#33201A' : '#3A1E10') . "<circle cx='510' cy='136' r='24' fill='{$dial}'/><path d='M510 136v-18M510 136l10 8' stroke='#17120E' stroke-width='3'/>" . $fill('M498 76h24v26h-24z', $dark) . $fill('M506 92q-2 -12 8 -12q8 0 8 8l8 3l-8 4q-2 6 -16 5z', $gold)
                . $line('M490 172v46M530 172v66', '#8E6A1D', 3) . $fill('M484 216h12v20h-12zM524 236h12v20h-12z', '#8E6A1D') . $box(0, 268, 1000, 72, $night ? '#0E1018' : '#241A10') . $box(220, 256, 560, 14, $wood);
            return $o . ($night ? "<path fill='#FFE9A8' opacity='.2' d='M352 214L560 60v150z'/>" . $man(330, 330, 1.05, 'short') . $line('M340 232l18 -16', $dark, 12, "stroke-linecap='round'") . $man(700, 332, 1.2) : $man(640, 330, 1.2, 'none', '#120D09') . $box(560, 238, 40, 18, '#B98A22'));
        case 'roofs':                                                          // somebody on the ridge
            return $sky('#1B2138') . "<circle cx='640' cy='110' r='62' fill='#E9E3CF'/><circle cx='622' cy='96' r='9' fill='#D5CDB4'/><circle cx='660' cy='128' r='13' fill='#D5CDB4'/>" . $gables(250, 20, 90, '#262E4A') . $fill('M0 300L300 214h420L1000 300v40H0z', '#10131F') . $line('M300 214h420', '#050710', 8)
                . $line('M60 296l260 -70M160 306l220 -78M680 230l240 70M620 230l200 74', '#1A1F33', 3) . $man(560, 216, .9, 'short') . $fill('M572 150h28v34h-28z', '#050710') . $man(430, 216, .92) . $box(770, 170, 34, 80, '#0B0D17') . $line('M787 170q-14 -30 6 -50t-6 -46', '#3A4466', 9, "stroke-linecap='round' opacity='.6'");
        case 'foundry':                                                        // chimneys and people sitting down
            $o = $sky('#4A2A1E') . $box(0, 120, 1000, 100, '#6A3520') . "<circle cx='300' cy='160' r='70' fill='#E07A35' opacity='.5'/>" . $roofs(262, 50, 110, '#2A1712');
            foreach ([190, 262, 640, 716, 800] as $x) {
                $o .= $fill("M{$x} 262l6 -" . ($h = $r(170, 226)) . 'h22l6 ' . $h . 'z', '#1F110D') . $line('M' . ($x + 16) . ' ' . (262 - $h) . 'q30 -20 12 -44t30 -40', '#8A5A48', 14, "opacity='.4' stroke-linecap='round'");
            }
            $o .= $panes(400, 178, 7, 2, 18, 22, 8, '#180C09', '#E07A35', 45) . $box(0, 262, 1000, 78, '#140B09');
            foreach ([250, 306, 356, 420, 590, 640, 696, 744] as $i => $x) {
                $o .= $box($x - 18, 304, 40, 28, '#3A2418') . "<g transform='translate(0 " . (4 * ($i % 2)) . ")'>" . $fill('M' . ($x - 20) . ' 306q0 -44 22 -44t22 44z', $dark) . "<circle cx='{$x}' cy='250' r='11' fill='{$dark}'/>" . $fill('M' . ($x - 13) . ' 248q0 -14 13 -14t13 11l8 3v2z', $dark) . '</g>';
            }
            return $o . $box(486, 280, 50, 56, '#5A3A22') . $man(510, 282, 1.02, 'none', $dark, true) . $line('M524 194l30 -26', $dark, 11, "stroke-linecap='round'");
        case 'fire':                                                           // the pay office
            return $sky('#2A1310') . $box(230, 40, 540, 260, '#160A09') . $panes(262, 70, 8, 3, 40, 50, 22, '#0C0605', '#F09A3E', 62) . $fill('M300 300q-20 -60 20 -96q4 30 20 36q-8 -60 34 -96q2 50 28 66q0 -44 30 -70q8 60 34 90q20 -20 16 -56q42 50 26 126z', '#E5652E') . $fill('M340 300q-8 -40 18 -62q4 20 16 24q0 -36 22 -54q4 34 22 44q6 -22 20 -32q6 40 20 80z', '#FFD27A')
                . $box(0, 300, 1000, 40, '#0C0605') . $line('M0 8q140 40 260 10t300 14t440 -10', '#3A1C18', 46, "opacity='.6'") . $man(620, 334, 1.1, 'cap') . $man(672, 336, 1.12, 'none', $dark, true) . $man(724, 334, 1.05) . $man(776, 336, 1.1, 'cap') . $fill('M640 270h20l-3 18h-14zM692 272h20l-3 18h-14zM744 270h20l-3 18h-14z', '#6A707C');
        case 'lawn':                                                           // croquet under a pale sky
            return $sky('#9DB4A8') . "<circle cx='700' cy='70' r='34' fill='#F4EBC8'/>" . $fill('M0 180q250 -70 500 -30t500 10v180H0z', '#5F8161') . $fill('M330 60h340v96H330z', '#D9D3BE') . $fill('M314 62l186 -44l186 44z', '#6A6458') . $panes(352, 82, 9, 1, 18, 44, 18, '#7E8C8C', '#F4EBC8', 30) . $fill('M0 226q300 -50 1000 -14v128H0z', '#456A4A')
                . $line('M300 300v-34q0 -12 14 -12t14 12v34M590 316v-38q0 -14 16 -14t16 14v38', '#F1EDE2', 5) . "<circle cx='420' cy='304' r='11' fill='#B8413B'/><circle cx='660' cy='318' r='12' fill='#24405F'/>" . $man(480, 306, 1.2, 'bun', '#6E5A8C', true) . $line('M502 200l34 100M522 302h34', '#5A3D20', 7) . $man(240, 270, .8, 'brim', '#EFEBDD') . $man(196, 268, .78, 'bun', '#EFEBDD', true) . $man(790, 274, .85, 'top', '#23262B') . $man(840, 272, .8, 'brim', '#EFEBDD');
        case 'vault':                                                          // four thousand small boxes
            return $sky('#14191B') . $drawers(150, 850, 14, 260, 50, 27, '#0D1112', '#566066', '#C9A24B') . $fill('M0 0h150v340H0zM850 0h150v340H850z', '#0B0E0F') . $cone(500, 0, 260, 340, .1) . $box(0, 262, 1000, 78, '#1B2123') . $fill('M500 95h46v23h-46z', $gold) . $fill('M492 100h62l6 26h-74z', '#3B4347') . $man(424, 332, 1.4) . $man(610, 330, 1.12, 'bun', '#3A2F4A', true) . $line('M632 226l22 98', '#5A3D20', 6);
        case 'box':                                                            // white cards, in pencil
            $o = $sky('#1A1613') . $cone(500, -40, 420, 340, .13) . $fill('M260 250l480 -30l40 60l-540 40z', '#0C0A08', "opacity='.6'") . $fill('M300 120h400v150H300z', '#6A737A') . $fill('M300 120l30 -40h340l30 40z', '#4B535A') . $fill('M316 126h368v26H316z', '#23282C');
            foreach ([[336, -8], [398, 5], [452, -3], [520, 6], [580, -6]] as [$x, $a]) {
                $o .= "<g transform='rotate({$a} {$x} 90)'>" . $box($x, 48, 96, 82, '#F1EBDC') . $line('M' . ($x + 12) . ' 68h60M' . ($x + 12) . ' 82h72M' . ($x + 12) . ' 96h44', '#8C8880', 3) . '</g>';
            }
            return $o . $box(300, 152, 400, 118, '#7A848B') . $box(440, 182, 120, 46, '#D9CDB2') . $line('M456 200h88M456 212h60', '#6B5A44', 4) . "<circle cx='500' cy='250' r='8' fill='#23282C'/>";
        case 'light':                                                          // the big lamp and the rocks
            return $sky('#16222C') . $fill('M486 74L0 -30v96zM514 74L1000 -20v110z', '#FFE9A8', "opacity='.22'") . $fill('M462 340l16 -230h44l16 230z', '#D9D5C6') . $fill('M469 240l5 -44h52l5 44zM457 330l4 -44h78l4 44z', '#9A3B34') . $box(470, 100, 60, 10, '#0B1116') . $box(480, 50, 40, 50, '#FFE9A8') . $line('M480 50v50M500 50v50M520 50v50', '#0B1116', 4) . $fill('M472 50l28 -26l28 26z', '#0B1116')
                . $fill('M0 288q120 -14 250 0t250 0t250 0t250 0v52H0z', '#0E1820') . $fill('M250 306l30 -34l22 20l26 -30l40 44zM610 312l24 -40l30 24l20 -16l34 32z', '#070C10') . "<path d='M784 262h70l-10 16h-52zM812 262v-26h6v26z' fill='#070C10'/><circle cx='808' cy='256' r='4' fill='#4CC38A'/><circle cx='832' cy='256' r='4' fill='#E5484D'/>" . $wet(80, '#9FB4C4', -14, .25);
        case 'storm':                                                          // the Good Intent, going down by the head
            return $sky('#101A22') . $line('M0 60q200 40 420 6t580 20', '#1B2A35', 50) . $line('M0 130q260 -40 520 0t480 -10', '#18242E', 40) . "<g transform='rotate(17 520 220)'><path fill='#05080B' d='M300 200h420l-40 70H350zM420 200v-26h180v26zM470 174v-110h9v110zM590 174v-84h9v84z'/><path d='M474 66L320 200M474 66L594 92L720 200' stroke='#05080B' stroke-width='4' fill='none'/><path d='M430 182h12v10h-12zM460 182h12v10h-12zM490 182h12v10h-12zM560 182h12v10h-12z' fill='{$gold}'/></g>"
                . $fill('M0 256q90 -34 180 0t180 0t180 0t180 0t180 0t180 0v84H0z', '#16303C') . $fill('M0 288q80 -24 160 0t160 0t160 0t160 0t160 0t160 0t160 0v52H0z', '#0C1C25') . $fill('M330 270h96l-14 24h-70z', '#05080B') . $man(378, 280, .55, 'cap') . $line('M352 262l-34 34', '#05080B', 5) . "<circle cx='404' cy='246' r='16' fill='{$gold}' opacity='.35'/><circle cx='404' cy='246' r='5' fill='#FFE9A8'/>" . $wet(200, '#B7C8D3', -22, .34);
        case 'shingle':                                                        // dawn, hats, a cello
            return $sky('#A9A59B') . $box(0, 120, 1000, 80, '#C9BFA9') . $fill('M0 190q250 -14 500 0t500 0v40H0z', '#6F8288') . $fill('M560 196l80 -40l14 6l-60 40zM650 200l20 -70l6 2l-14 70z', '#2B3135') . $fill('M0 226q400 -26 1000 0v114H0z', '#4F4B45') . $fill('M330 306q100 -52 220 0l-20 14H350z', '#2E241C')
                . $man(440, 276, .92, 'none') . $fill('M456 262q-16 -6 -10 -26q-6 -20 10 -24l2 -36h5l2 36q16 4 10 24q6 20 -10 26z', '#7A3E1E') . $line('M428 226l66 20', '#1A1210', 3) . $man(620, 322, 1.05, 'none', '#1A1D20', true) . $man(668, 324, 1.1, 'cap', '#1A1D20') . $man(716, 320, 1.02, 'none', '#1A1D20') . $man(270, 322, 1.15, 'cap', '#1A1D20') . $fill('M760 322q14 -16 28 0zM800 326q14 -16 28 0zM842 322q14 -16 28 0zM160 326q14 -16 28 0zM116 322q14 -16 28 0z', '#1A1D20');
        case 'strip':                                                          // the lights of Port Meridian
            $o = $sky('#1A1230') . $roofs(250, 60, 190, '#2A1C48') . $box(300, 30, 400, 112, '#0C0818') . "<rect x='300' y='30' width='400' height='112' fill='none' stroke='#E5709A' stroke-width='5'/>";
            for ($i = 0; $i < 22; $i++) {
                $o .= "<circle cx='" . (310 + $i * 18) . "' cy='22' r='5' fill='" . ($i % 2 ? '#FFE9A8' : '#8A6A2A') . "'/><circle cx='" . (310 + $i * 18) . "' cy='150' r='5' fill='" . ($i % 2 ? '#8A6A2A' : '#FFE9A8') . "'/>";
            }
            return $o . "<text x='500' y='88' text-anchor='middle' font-family='Big Shoulders,Arial Narrow,sans-serif' font-weight='900' font-size='58' fill='#FFE9A8'>WREN TARN</text><text x='500' y='126' text-anchor='middle' font-family='Big Shoulders,Arial Narrow,sans-serif' font-weight='900' font-size='28' fill='#E5709A'>SATURDAY. FOR THE BELT.</text>"
                . $fill('M160 90l40 0l-20 34zM176 124h8v26h-8zM164 150h32v5h-32z', '#5FC9C0') . $fill('M800 70q40 -20 60 10l22 6l-20 12l-4 40h-10l-4 -30h-28l-6 30h-10z', '#5FC9C0') . $box(0, 250, 1000, 90, '#0C0818') . $line('M330 264h340M360 280h280M400 300h200', '#E5709A', 4, "opacity='.4'") . $man(530, 334, 1.12, 'short') . $man(460, 336, 1.2) . $man(690, 326, .9, 'top') . $man(300, 324, .85, 'bun', $dark, true);
        case 'ring':                                                           // one light, two people
            return $sky('#120F14') . $cone(500, 0, 330, 300, .26) . $box(420, 0, 160, 12, '#FFE9A8') . $fill('M200 268h600l70 40H130z', '#CFC4AB') . $fill('M130 308h740v32H130z', '#5E211E') . $line('M200 160h600M196 196h608M192 232h616', '#B8413B', 6) . $box(188, 140, 14, 170, '#2B2D35') . $box(798, 140, 14, 170, '#2B2D35')
                . $man(446, 286, 1.12, 'short') . $line('M462 184l42 -12M460 192l30 8', $dark, 15, "stroke-linecap='round'") . "<circle cx='510' cy='170' r='13' fill='#B8413B'/><circle cx='494' cy='202' r='12' fill='#B8413B'/>" . "<g transform='translate(1156 0) scale(-1 1)'>" . $man(576, 288, 1.24, 'none') . $line('M594 180l24 -10', $dark, 16, "stroke-linecap='round'") . "<circle cx='624' cy='166' r='14' fill='#24405F'/></g>"
                . $fill('M0 340v-40q30 -22 56 0q26 -26 54 0q30 -20 54 2v38zM1000 340v-40q-30 -22 -56 0q-26 -26 -54 0q-30 -20 -54 2v38z', '#050406');
        case 'lecture':                                                        // a chart, and empty seats
            $o = $sky('#2A3A32') . $box(260, 20, 480, 176, '#E9E0C8') . $box(260, 14, 480, 8, '#4A3520') . $drawers(300, 700, 44, 176, 57, 66, '#B7A67E', '#D9CBA5', '#7E2F2A') . $man(780, 262, 1.15, 'none', '#0D1512') . $line('M766 160L706 118', '#0D1512', 10, "stroke-linecap='round'") . $line('M706 118l-30 -16', '#8A6236', 4) . $box(810, 176, 70, 90, '#4A3520');
            for ($row = 0; $row < 3; $row++) {
                for ($x = 60 + $row * 20; $x < 960; $x += 68) {
                    $o .= $fill("M{$x} " . (270 + $row * 26) . 'q22 -16 44 0v40h-44z', ['#1D2A24', '#18231E', '#121B17'][$row]);
                }
            }
            return $o . $man(420, 340, .9, 'cap', '#070B09') . $man(500, 344, .92, 'brim', '#070B09');
        case 'library':                                                        // the book on its chain
            return $sky('#1D1A24') . $drawers(0, 330, 0, 270, 22, 54, '#14121A', '#4A2F2A', '#14121A') . $drawers(670, 1000, 0, 270, 22, 54, '#14121A', '#2F3A4A', '#14121A') . $fill('M400 270V90q0 -84 100 -84t100 84v180z', '#33405A') . $line('M500 8v262M400 120h200M400 200h200', '#1D1A24', 6) . $box(0, 270, 1000, 70, '#0F0D14')
                . $fill('M404 236l96 -14l96 14v18l-96 -12l-96 12z', '#7E2F2A') . $fill('M412 230q50 -22 88 -6q38 -16 88 6l-2 10q-46 -14 -86 0q-40 -14 -86 0z', '#F1EBDC') . $box(486, 246, 28, 94, '#4A3520') . $line('M420 250q-20 40 10 60t20 30', '#8E8E94', 4, "stroke-dasharray='9 5'") . $man(650, 334, 1.3, 'bun', $dark, true) . $line('M624 226l-26 98', '#C9CDD4', 5) . $man(350, 336, 1.3);
        case 'pit':                                                            // winding gear, grey snow
            return $sky('#4B4F55') . $fill('M0 210l240 -96l200 84l240 -110l320 120v132H0z', '#3A3D43') . $line('M440 270L500 60L560 270M462 190h76M476 140h48', '#0F1012', 12) . "<circle cx='500' cy='62' r='36' fill='none' stroke='#0F1012' stroke-width='9'/>" . $line('M500 26v72M464 62h72M474 36l52 52M526 36l-52 52', '#0F1012', 4) . $line('M536 62L760 200', '#0F1012', 4) . $box(700, 190, 170, 80, '#1A1B1E') . $panes(720, 206, 5, 1, 18, 24, 10, '#0F1012', $gold, 70)
                . $box(0, 268, 1000, 72, '#8E9298') . $fill('M200 268h110v-60h-110zM196 210l59 -34l59 34z', '#1A1B1E') . $box(236, 224, 34, 44, '#B98A22') . $man(380, 326, 1.15, 'none', '#141517', true) . $line('M398 222l26 14l8 -14', '#141517', 8) . $man(630, 330, 1.2, 'cap', '#141517') . $snow(130);
        case 'gallery':                                                        // desks nine hundred feet down
            $o = $sky('#0E0D0C') . $fill('M0 340V120Q500 -90 1000 120v220z', '#24201B') . $fill('M330 230V150q170 -90 340 0v80z', '#0A0908') . $line('M120 340V92M880 340V92M250 300V62M750 300V62', '#4A3A26', 14) . $line('M110 92L890 92M240 58H760', '#4A3A26', 10);
            foreach ([[270, 1.0, 5], [306, 1.3, 4]] as $k => [$y, $s, $many]) {
                for ($i = 0; $i < $many; $i++) {
                    $x = (int)(500 + ($i - ($many - 1) / 2) * 150 * $s);
                    $o .= $man($x, $y + 18, .62 * $s, ['none', 'bun', 'short'][($i + $k) % 3], '#080706') . $box($x - (int)(46 * $s), $y - 14, (int)(92 * $s), 10, '#6B4A28') . "<ellipse cx='" . ($x + 26) . "' cy='" . ($y - 16) . "' rx='34' ry='16' fill='{$gold}' opacity='.18'/>" . $fill('M' . ($x + 14) . ' ' . ($y - 22) . 'l5 -10h14l5 10z', '#2F6B4A') . $box($x - 30, $y - 20, 26, 6, '#A9AAB0');
                }
            }
            return $o . $fill('M0 322q60 -10 120 0t120 0t120 0t120 0t120 0t120 0t120 0t120 0t120 0v20H0z', '#2E4A52') . $line('M200 330h90M430 332h120M700 330h80', '#6F98A2', 3);
        case 'pithead':                                                        // everybody up, in the snow
            $o = $sky('#6E7681') . $line('M700 262L742 90L784 262M716 196h52', '#23262B', 10) . "<circle cx='742' cy='90' r='26' fill='none' stroke='#23262B' stroke-width='8'/>" . $fill('M0 220q300 -40 1000 0v120H0z', '#C9CED4') . $box(130, 150, 190, 90, '#2B2723') . $fill('M118 152l107 -44l107 44z', '#1E1B18') . $panes(150, 172, 4, 1, 26, 34, 14, '#1E1B18', $gold, 100);
            for ($i = 0; $i < 26; $i++) {
                $o .= $man(300 + $i * 18 + $r(-5, 5), 262 + ($i % 3) * 22, .62 + ($i % 3) * .14, ['none', 'bun', 'cap', 'short'][$r(0, 3)], ['#1B1D21', '#23262B', '#2B2723'][$i % 3], $i % 4 === 1);
            }
            return $o . $snow(150);
        case 'mountain':                                                       // hairpins and headlamps
            return $sky('#24324A') . "<circle cx='330' cy='70' r='24' fill='#E9EEF2'/>" . $fill('M0 340L240 130l90 60L520 20l170 150l80 -40l230 210z', '#AEBBC9') . $fill('M520 20l170 150l-60 20l-40 -50l-30 40zM240 130l90 60l-50 10z', '#E9EEF2') . $fill('M0 340L300 190l200 40l260 -30l240 140z', '#8496AA') . $line('M640 336Q300 330 470 290T560 250T470 214T540 184T500 160', '#37455C', 13, "stroke-linecap='round'") . $box(486, 74, 60, 32, '#2A2420') . $fill('M478 76l38 -22l38 22z', '#1B1714') . $panes(494, 84, 4, 1, 8, 12, 5, '#1B1714', $gold, 80)
                . $fill('M560 318h70q8 0 10 10v10h-90v-12q0 -8 10 -8zM574 318l10 -14h34l8 14z', '#0C0E14') . $fill('M552 326L400 296v52z', '#FFE9A8', "opacity='.5'") . "<circle cx='534' cy='184' r='4' fill='#FFE9A8'/><circle cx='522' cy='182' r='4' fill='#FFE9A8'/><circle cx='480' cy='212' r='4' fill='#FFE9A8'/>" . $snow(160);
        case 'ward':                                                           // a room with a view of four countries
            return $sky('#B9C4C0') . $box(300, 24, 400, 190, '#7F9DB8') . $fill('M300 214l90 -90l50 40l70 -90l90 100l40 -30l60 70z', '#E9EEF2') . $fill('M300 214q200 -50 400 0z', '#5F7A6A') . $line('M300 24h400v190H300zM433 24v190M566 24v190', '#F1EDE2', 10) . $box(0, 250, 1000, 90, '#8A7A62') . $box(110, 214, 150, 56, '#F1EDE2') . $box(100, 180, 12, 110, '#5F6A6E') . $box(256, 200, 12, 90, '#5F6A6E') . $box(124, 200, 50, 20, '#DDE3E0')
                . $box(540, 238, 210, 12, '#5A3D20') . $box(554, 250, 10, 80, '#5A3D20') . $box(726, 250, 10, 80, '#5A3D20') . $man(500, 336, 1.25, 'bun', '#3B4A42', true) . $box(590, 216, 70, 22, '#F4EFE0') . $line('M590 222h70M590 230h70', '#C9BFA9', 2) . $fill('M690 238h34l-5 -24h-24z', '#A2552F') . $line('M707 214v-20M707 204l-14 -12M707 200l14 -14', '#3F6B45', 5) . "<circle cx='707' cy='188' r='9' fill='#C8463E'/><circle cx='691' cy='190' r='8' fill='#C8463E'/><circle cx='723' cy='184' r='8' fill='#C8463E'/>";
        case 'station':                                                        // a platform, and somebody who has waited
            return $sky('#2B2F3A') . $fill('M0 40h1000v26H0z', '#171A21') . $line('M180 66v220M500 66v220M820 66v220M180 100l-40 -34M180 100l40 -34M500 100l-40 -34M500 100l40 -34M820 100l-40 -34M820 100l40 -34', '#10131A', 10) . $box(0, 130, 1000, 116, '#3A1F22') . $panes(30, 150, 12, 1, 54, 40, 26, '#1D1012', '#E8C979', 60) . $line('M0 214h1000', $gold, 4) . $box(0, 284, 1000, 56, '#4A4D57') . $box(0, 280, 1000, 6, '#8A8D96')
                . $man(446, 324, 1.35) . $man(566, 324, 1.22, 'bun', '#12141A', true) . $line('M586 232l22 20', '#12141A', 10) . "<ellipse cx='614' cy='262' rx='26' ry='6' fill='#8E6A1D'/>" . $box(590, 262, 48, 30, '#B98A22') . "<circle cx='660' cy='106' r='26' fill='#EFE7D3' stroke='#10131A' stroke-width='6'/><path d='M660 106v-16M660 106l10 6' stroke='#17120E' stroke-width='3'/>";
        case 'ministry':                                                       // columns, a bench, a flag
            $o = $sky('#8D9AA6') . $fill('M250 66h500L500 6z', '#CFC9BA') . $box(250, 66, 500, 22, '#BDB6A4');
            foreach ([270, 350, 430, 530, 610, 690] as $x) {
                $o .= $box($x, 88, 40, 150, '#DAD4C5') . $box($x + 26, 88, 14, 150, '#B3AC9A') . $box($x - 5, 84, 50, 8, '#CFC9BA');
            }
            return $o . $box(482, 120, 36, 118, '#2A2A30') . $roofs(238, 60, 130, '#6D7985', 0, 240) . $roofs(238, 60, 130, '#6D7985', 760, 1000) . $box(210, 238, 580, 14, '#C4BDAC') . $box(180, 252, 640, 14, '#B3AC9A') . $box(150, 266, 700, 14, '#A29B8A') . $box(0, 280, 1000, 60, '#5B6067') . $line('M500 6v-20', '#2A2A30', 4) . $line('M150 60v178', '#2A2A30', 6) . $fill('M153 60h70l-14 18l14 18h-70z', '#B8413B')
                . $box(600, 296, 170, 9, '#3A2A1C') . $box(600, 274, 170, 8, '#3A2A1C') . $box(612, 300, 8, 36, '#1B1512') . $box(750, 300, 8, 36, '#1B1512') . $fill('M660 300q-4 -52 22 -52t24 52l14 34h-14l-14 -26h-22z', '#14151A') . "<circle cx='682' cy='238' r='12' fill='#14151A'/>" . $fill('M664 234q18 -8 36 0l-6 -14q-12 -6 -24 0z', '#14151A') . $man(420, 336, 1.2, 'brim', '#14151A');
        case 'office':                                                         // the better chair
            return $sky('#4A2F2A') . $box(0, 0, 1000, 250, '#5A3A32') . $line('M0 40h1000M0 190h1000', '#6F4A3E', 5) . $box(420, 50, 160, 104, '#C9A24B') . $box(432, 62, 136, 80, '#7E93A0') . $fill('M432 142v-26h136v26z', '#566E7C') . $ship(486, 122, .22, '#3B4A54') . $ship(540, 128, .16, '#3B4A54') . $box(130, 100, 170, 150, '#E4DCCB') . $box(156, 134, 118, 116, '#120C0A') . $fill('M176 250q-6 -44 22 -62q2 22 14 26q2 -30 22 -40q18 34 20 76z', '#E5802E') . $fill('M196 250q-2 -24 14 -34q8 14 22 34z', '#FFD27A')
                . $box(0, 250, 1000, 90, '#2A1A17') . $box(470, 222, 330, 16, '#3A2016') . $box(486, 238, 298, 80, '#2B1710') . $man(640, 262, 1.18, 'none', '#15110F') . $box(470, 222, 330, 16, '#4A2A1C') . $box(550, 212, 70, 10, '#F4EFE0') . "<circle cx='610' cy='214' r='9' fill='#B8413B'/>" . $box(720, 196, 28, 26, '#C9A24B') . $fill('M330 330V210q0 -34 40 -34t40 34v64h30v56h-18v-24h-74v24z', '#6E2426') . $fill('M352 270q-2 -56 20 -58t22 58z', '#0F0C0B') . "<circle cx='373' cy='200' r='13' fill='#0F0C0B'/>";
        case 'fleet':                                                          // steam up, grass on the ropes
            return $sky('#8A979E') . $box(0, 100, 1000, 90, '#A5B0B3') . $ship(180, 178, .7, '#7A878E') . $ship(420, 176, .62, '#7A878E') . $ship(850, 178, .72, '#7A878E') . $ship(640, 186, .8, '#6A777E') . $box(0, 190, 1000, 150, '#5F6F77') . $ship(330, 226, 1.25, '#3E4A51') . $line('M340 150q-20 -34 14 -60t0 -60', '#C5CCCE', 16, "opacity='.5' stroke-linecap='round'") . $line('M160 268h180M420 262h260M700 280h200', '#7F9098', 3) . $ship(720, 268, 1.6, '#2B353B') . $line('M740 170q-24 -40 16 -70t4 -80', '#C5CCCE', 20, "opacity='.5' stroke-linecap='round'")
                . $fill('M0 306h470v34H0z', '#2A2622') . $box(420, 280, 26, 30, '#141210') . $line('M432 288Q500 312 572 282', '#8A7A52', 7) . $line('M470 300v-9M482 303v-10M496 304v-9M512 303v-10M528 299v-9', '#5F8A4A', 3) . $man(330, 312, 1.1, 'naval', '#14181B', true) . $man(270, 314, 1.12, 'brim', '#14181B');
        case 'wardroom':                                                       // the long table
            $o = $sky('#2A2119') . $box(0, 0, 1000, 220, '#3A2C1F') . $line('M0 24h1000M0 200h1000', '#5A4028', 6);
            foreach ([200, 380, 620, 800] as $x) {
                $o .= "<circle cx='{$x}' cy='94' r='38' fill='#8E6A1D'/><circle cx='{$x}' cy='94' r='29' fill='#22343F'/><path d='M" . ($x - 29) . ' 100q14 -8 29 0t29 0v2a29 29 0 0 1 -58 0z' . "' fill='#3B5866'/>";
            }
            $o .= $cone(500, 40, 330, 250, .15) . $shade(500, 44);
            foreach ([210, 282, 354, 426, 574, 646, 718, 790] as $i => $x) {
                $o .= $man($x, 300, 1.02, $i % 3 === 1 ? 'none' : 'naval', '#10181F');
            }
            return $o . $man(500, 284, 1.05, 'bun', '#10181F', true) . $fill('M130 232h740l70 108H60z', '#EFE7D3') . $fill('M130 232h740l8 12H122z', '#CFC4AB') . $fill('M340 226h10l3 28h-16zM640 226h10l3 28h-16z', '#6E3A22') . "<ellipse cx='250' cy='262' rx='30' ry='7' fill='#D9CDB2'/><ellipse cx='420' cy='266' rx='30' ry='7' fill='#D9CDB2'/><ellipse cx='560' cy='266' rx='30' ry='7' fill='#D9CDB2'/><ellipse cx='740' cy='262' rx='30' ry='7' fill='#D9CDB2'/>" . $line('M500 250v44M480 294h40', '#C9A24B', 5);
        case 'auction':                                                        // gilt chairs, black silk, a gavel
            $o = $sky('#2E1A2A') . $box(0, 0, 1000, 70, '#1F111C') . $box(0, 64, 1000, 10, '#C9A24B') . $line('M60 74v40M160 74v40M260 74v40M740 74v40M840 74v40M940 74v40', '#C9A24B', 5) . $box(800, 4, 90, 58, '#6E2426') . $line('M815 4v58M830 4v58M845 4v58M860 4v58M875 4v58', '#8E3436', 4) . $cone(500, 40, 230, 300, .16) . $fill('M420 210h160l14 84H406z', '#5A3D20') . $box(410, 204, 180, 12, '#8A6236')
                . $man(500, 226, 1.3, 'bun', '#050406', true) . $line('M520 104l34 -34', '#050406', 13, "stroke-linecap='round'") . $fill('M546 50l26 20l-10 14l-26 -20z', '#8A6236') . $box(0, 292, 1000, 48, '#170C15') . $box(640, 214, 60, 8, '#6E2426') . $box(646, 222, 48, 70, '#4A1A1E') . $box(652, 202, 36, 12, '#8E8E94');
            for ($x = 40; $x < 980; $x += 74) {
                $o .= $line("M{$x} 340v-52q17 -16 34 0v52M{$x} 316h34", $gold, 4);
                $o .= $r(0, 2) > 0 && abs($x - 500) > 40 ? $man($x + 17, 352, .72, ['brim', 'bun', 'top', 'none'][$r(0, 3)]) : '';
            }
            return $o;
        case 'duel':                                                           // two blades and two hundred chairs
            return $sky('#3A2E33') . $fill('M0 0h1000v110H0z', '#2A2025') . $box(0, 106, 1000, 8, '#C9A24B') . $panes(70, 16, 11, 1, 50, 70, 30, '#4F6070', '#E8C979', 40) . $fill('M0 230h1000v110H0z', '#6A4A38') . $line('M500 230v110M0 284h1000', '#E9E0CC', 3, "opacity='.5'") . $line('M120 230v-30q13 -12 26 0v30M190 230v-30q13 -12 26 0v30M260 230v-30q13 -12 26 0v30M714 230v-30q13 -12 26 0v30M784 230v-30q13 -12 26 0v30M854 230v-30q13 -12 26 0v30', $gold, 4)
                . $man(400, 316, 1.4) . $line('M424 194l40 -8', '#08080B', 14, "stroke-linecap='round'") . $line('M464 186l106 -34', '#E9EEF2', 4) . "<g transform='translate(1180 0) scale(-1 1)'>" . $man(580, 316, 1.42, 'none') . $line('M604 192l34 -4', '#08080B', 14, "stroke-linecap='round'") . $line('M638 188l110 -22', '#E9EEF2', 4) . '</g>' . $man(300, 306, 1.35) . $fill('M320 230h26v44h-26z', '#3B3F49');
        case 'halt':                                                           // the lamps coming on again
            return $sky('#0B0F17') . $line('M0 60h1000', '#121826', 60) . $fill('M0 210h1000v40H0z', '#0E1B26') . $line('M60 226h120M260 236h90M640 224h130M820 238h100', '#24404F', 3) . $box(0, 236, 1000, 14, '#262B36') . $box(330, 132, 420, 106, '#171B26') . $fill('M316 134h448l-20 -22H336z', '#0E1119') . $panes(352, 160, 9, 1, 24, 34, 20, '#0D1018', '#0D1018', 0) . $box(660, 160, 24, 34, $gold) . $cone(672, 176, 90, 330, .2)
                . $box(0, 250, 1000, 90, '#1B1F2A') . $box(0, 250, 1000, 5, '#6B7080') . "<circle cx='300' cy='110' r='28' fill='#EFE7D3' stroke='#050709' stroke-width='6'/><path d='M300 110v-18M300 110l12 6' stroke='#17120E' stroke-width='3'/>" . $line('M300 138v112', '#050709', 7) . "<circle cx='930' cy='228' r='6' fill='#E5484D'/><circle cx='930' cy='228' r='16' fill='#E5484D' opacity='.25'/>"
                . $man(400, 316, 1, 'none') . $man(450, 312, .96, 'bun', $dark, true) . $man(500, 318, 1.02) . $man(554, 314, .98, 'cap') . $fill('M414 292h22v24h-22zM516 294h22v24h-22zM464 290h20v22h-20z', '#2A1A12') . $man(690, 326, 1.2, 'cap') . "<circle cx='722' cy='262' r='22' fill='{$gold}' opacity='.3'/><circle cx='722' cy='262' r='7' fill='#FFE9A8'/>";
        case 'reading':
        case 'end_chair':                                                      // one lamp at the end of it
            $o = $sky('#0E1210') . $drawers(0, 300, 0, 340, 50, 34, '#0A0D0B', '#1D2620', '#5A4A22') . $drawers(700, 1000, 0, 340, 50, 34, '#0A0D0B', '#1D2620', '#5A4A22') . $line('M276 0v340M250 0v340M250 60h26M250 120h26M250 180h26M250 240h26', '#4A3A20', 6) . $fill('M300 340L440 150h120l140 190z', '#1A1F1C');
            foreach ([[380, 300, 1.2], [620, 300, 1.2], [412, 246, .9], [588, 246, .9], [434, 208, .65], [566, 208, .65]] as [$x, $y, $s]) {
                $o .= $box($x - (int)(34 * $s), $y, (int)(68 * $s), (int)(8 * $s), '#3A2A1C') . $fill("M" . ($x - 12 * $s) . " {$y}l" . 5 * $s . ' -' . 12 * $s . 'h' . 14 * $s . 'l' . 5 * $s . ' ' . 12 * $s . 'z', '#1F3A2C');
            }
            return $o . "<circle cx='500' cy='150' r='110' fill='{$gold}' opacity='.13'/><circle cx='500' cy='150' r='60' fill='{$gold}' opacity='.18'/>" . $man(500, 214, $key === 'reading' ? .82 : .95, $key === 'reading' ? 'none' : 'brim', '#060806') . $box(430, 168, 140, 12, '#6B4A28') . $box(438, 180, 124, 34, '#3A2817') . $fill('M536 146h34l-7 -18h-20z', '#3F8A62') . $box(551, 146, 4, 22, '#C9A24B') . $box(470, 162, 40, 6, '#F1EBDC');
        case 'drawers':                                                        // all of it, with the shade off
            return $sky('#1A1712') . $drawers(0, 1000, 0, 270, 50, 30, '#120F0B', '#5B4A30', '#E3B53A') . "<circle cx='500' cy='190' r='270' fill='#FFE9A8' opacity='.1'/><circle cx='500' cy='190' r='150' fill='#FFE9A8' opacity='.14'/>" . $box(0, 270, 1000, 70, '#0C0A08') . $man(400, 330, 1.35) . $man(600, 330, 1.15, 'none') . $man(680, 328, 1.25, 'none', '#14110D') . $man(300, 328, 1.25, 'brim', '#14110D') . $man(246, 328, 1.12, 'bun', '#14110D', true) . $box(480, 250, 56, 8, '#6B4A28') . $box(505, 206, 5, 46, '#C9A24B') . "<circle cx='507' cy='198' r='13' fill='#FFF6D8'/>";
        case 'end_ashes':
            return $sky('#2B1512') . $line('M500 0q-60 60 20 120t-30 110', '#4A2A26', 150, "opacity='.7'") . $fill('M320 250v-90l180 -40l180 40v90z', '#120807') . $panes(344, 176, 9, 1, 22, 40, 14, '#F09A3E', '#FFD27A', 45) . $fill('M340 160q-10 -50 26 -80q6 34 24 40q0 -60 44 -92q4 54 34 72q4 -50 34 -72q8 60 38 80q18 -22 14 -56q44 40 40 108l-94 -40z', '#E5652E') . $fill('M400 140q0 -40 30 -60q6 36 26 46q8 -28 26 -40q4 34 30 60l-20 -10z', '#FFD27A') . $box(0, 250, 1000, 90, '#140A09') . $line('M330 262h340M300 280h400', '#E5652E', 4, "opacity='.4'")
                . $man(430, 332, 1.25) . $fill('M408 206q-26 -4 -22 -34q16 -20 38 0l6 34z', '#2B1D1A') . "<circle cx='404' cy='160' r='11' fill='#2B1D1A'/>" . $man(610, 330, 1.15, 'none') . $man(664, 330, 1.05, 'cap') . $fill('M240 60l12 4l-4 10l-12 -4zM760 50l10 8l-7 9l-10 -8zM700 20l9 3l-3 9l-9 -3zM290 20l9 5l-5 8l-9 -5zM820 110l9 3l-3 9l-9 -3z', '#8E8E94');
        case 'end_morning':                                                    // six hundred thousand doormats
            $o = $sky('#B9BFC4') . $gables(230, 60, 110, '#8E979E') . $box(0, 230, 1000, 110, '#6F777D');
            foreach ([300, 440, 580, 720, 160, 860] as $x) {
                $o .= $box($x - 34, 128, 68, 122, '#4A3A34') . $box($x - 26, 136, 52, 114, '#E8C979') . $man($x, 252, .74, ['none', 'bun', 'short', 'none', 'bun', 'cap'][$r(0, 5)], '#2B2723', $r(0, 1) === 1) . $box($x + 4, 188, 18, 12, '#8E8E94') . $box($x - 40, 250, 80, 10, '#3E3630');
            }
            return $o . $man(500, 336, 1.15, 'cap', '#1D2A3A') . $fill('M516 240h40v44h-40z', '#5A3D20') . $fill('M522 234h28v10h-28z', '#A9AAB0');
        case 'end_coats':                                                      // the lamps all lit
            $o = $sky('#3A3324') . $drawers(0, 1000, 0, 150, 50, 30, '#2A2418', '#7A6440', '#E3B53A') . $box(330, 20, 340, 116, '#EFE7D3') . $line('M352 46h210M352 78h130M352 110h166', '#7E2F2A', 9);
            foreach ([[250, 236, 1], [420, 236, 1], [590, 236, 1], [760, 236, 1], [160, 300, 1.25], [380, 300, 1.25], [620, 300, 1.25], [850, 300, 1.25]] as $i => [$x, $y, $s]) {
                $o .= $man($x, $y + 34, .8 * $s, ['bun', 'none', 'short', 'cap'][$i % 4], ['#2A3440', '#3A2A35', '#24382E', '#40301E'][$i % 4], $i % 2 === 0) . $box($x - (int)(52 * $s), $y - 6, (int)(104 * $s), 9, '#8A6236') . $box($x - (int)(46 * $s), $y + 3, (int)(92 * $s), 34, '#5A3D20') . "<circle cx='" . ($x + 30) . "' cy='" . ($y - 22) . "' r='26' fill='#FFE9A8' opacity='.3'/>" . $fill('M' . ($x + 16) . ' ' . ($y - 18) . 'l6 -14h16l6 14z', '#3F8A62');
            }
            return $o . $man(500, 338, 1.1, 'none', '#14110D') . $fill('M474 232q26 -8 52 0l6 70h-64z', '#7A5A3A');
        case 'end_ferry':
            $o = $sky('#121B2B') . "<circle cx='720' cy='66' r='26' fill='#E9E3CF'/>" . $box(0, 176, 1000, 164, '#0E2430') . $line('M640 196h160M672 212h100M690 230h64', '#E9E3CF', 4, "opacity='.35'");
            foreach ([[130, 184, .34], [240, 188, .42], [380, 184, .36], [500, 192, .5], [640, 186, .4], [780, 192, .5], [900, 186, .4]] as [$x, $y, $s]) {
                $o .= $ship($x, $y, $s, '#050A10') . "<circle cx='{$x}' cy='" . ($y - (int)(70 * $s)) . "' r='13' fill='#FFE9A8' opacity='.3'/><circle cx='{$x}' cy='" . ($y - (int)(70 * $s)) . "' r='4' fill='#FFE9A8'/>";
            }
            $o .= $fill('M0 278h1000v62H0z', '#232833') . $box(0, 274, 1000, 6, '#4A5160') . $fill('M560 262h170l-22 26H582z', '#0A0D12') . $man(600, 268, .6, 'naval', '#0A0D12', true);
            for ($i = 0; $i < 13; $i++) {
                $o .= $man(130 + $i * 26 + $r(-4, 4), 320 + $r(0, 10), .82, ['none', 'bun', 'cap', 'brim'][$r(0, 3)], '#07090D', $i % 3 === 0);
            }
            return $o . $man(508, 330, 1.2) . $line('M528 226l30 -44', $dark, 12, "stroke-linecap='round'") . "<circle cx='564' cy='172' r='46' fill='{$gold}' opacity='.25'/><circle cx='564' cy='172' r='11' fill='#FFF6D8'/>";
        case 'end_register':                                                   // a building with a great many windows
            return $sky('#BBD2DA') . $box(250, 24, 500, 236, '#EDEAE0') . $panes(270, 44, 14, 6, 24, 20, 10, '#9FC0CC', '#F6DC83', 55) . $box(450, 200, 100, 60, '#7FA3B0') . $box(430, 192, 140, 10, '#E8B93A') . $box(0, 260, 1000, 80, '#A9B7A0') . $fill('M440 260h120l50 80H390z', '#D9D5C6') . $line('M180 260v-120M820 260v-120', '#6B7A80', 5) . $fill('M183 140h60v34h-60zM823 140h60v34h-60z', '#E8B93A')
                . $man(360, 328, 1.02, 'none', '#4A5A60') . $man(640, 326, 1, 'bun', '#4A5A60', true) . $man(690, 330, 1.05, 'cap', '#4A5A60') . $man(500, 334, 1.12, 'brim', '#23292C') . $box(372, 236, 20, 13, '#F6DC83') . $box(652, 236, 20, 13, '#F6DC83') . $box(702, 240, 20, 13, '#F6DC83') . $box(512, 236, 20, 13, '#F6DC83');
        case 'end_hat':                                                        // forty yards, one at a time
            return $sky('#141A22') . $roofs(236, 60, 150, '#1C2530') . $box(560, 110, 250, 130, '#241A14') . $box(576, 128, 96, 76, $gold, "opacity='.85'") . $box(700, 124, 60, 116, '#FFE9A8') . $man(730, 240, .74, 'bun', '#1A1009', true) . $line('M624 128v76M576 166h96', '#241A14', 5) . $line('M560 96h60', '#050507', 6) . $box(574, 98, 34, 30, '#FFE9A8') . $line('M574 98h34v30h-34z', '#050507', 4) . $box(0, 240, 1000, 100, '#0F141A') . $fill('M700 240h60l120 100H560z', '#FFE9A8', "opacity='.22'")
                . $line('M300 262h400M260 290h360M240 318h420', '#2A3540', 3) . $man(420, 322, 1.25) . $line('M448 236l18 84', '#08080B', 5) . $man(270, 326, 1.3, 'none', '#0A0C10') . $wet(150);
    }
    return $sky('#14141A') . $roofs(260, 40, 150, '#1D1D26') . $box(0, 260, 1000, 80, '#0D0D12') . $man(500, 326, 1.4);
}

/** The whole picture, ready for the head of the page. */
function saga_scene_svg(string $key): string
{
    return "<svg viewBox='0 0 1000 340' preserveAspectRatio='xMidYMid slice' aria-hidden='true'>" . saga_picture($key) . '</svg>';
}

/**
 * A portrait, 96 by 96, in the manner of art_face() but to order: 'bg=2 skin=1 hair=0 coat=0 hat=brim brow=low mouth=flat
 * extra=beard'. A number alone is one of the city's own faces, and soul:mags is somebody who can be met (engine/mods/SoulsArt.php).
 */
function saga_face(string $face, int $size = 72): string
{
    if (ctype_digit($face)) {
        return (int)$face > 0 ? art_face_img((int)$face, $size) : '';
    }
    if (str_starts_with($face, 'soul:')) {
        return souls_face(substr($face, 5), $size);
    }
    preg_match_all('/(\w+)=(\w+)/', $face, $m);
    $f = array_combine($m[1], $m[2]) + ['bg' => 0, 'skin' => 0, 'hair' => 0, 'coat' => 0, 'hat' => 'none', 'brow' => 'low', 'mouth' => 'flat', 'extra' => 'none'];
    [$wall, $lamp] = [['#3B2E1A', '#D4AF37'], ['#16302F', '#5FA8A0'], ['#3A1D1E', '#C4574F'], ['#1D2740', '#7C97CC'], ['#2D2438', '#A98AC4'], ['#24301C', '#98AF62']][(int)$f['bg']];
    $skin = ['#F0C8A0', '#D9A679', '#B97F55', '#8E5B3A', '#64402A', '#E8B78F'][(int)$f['skin']];
    $hair = ['#17130F', '#3A2517', '#6B4423', '#A9793B', '#B9B5AC', '#7A2E1D'][(int)$f['hair']];
    $coat = ['#1B1B1E', '#4A3B24', '#2A3440', '#4A2226', '#5B5344'][(int)$f['coat']];
    $woman = in_array($f['hat'], ['bun', 'scarf', 'short', 'tall', 'naval'], true);
    $o = "<rect width='96' height='96' fill='{$wall}'/><circle cx='70' cy='24' r='34' fill='{$lamp}' opacity='.55'/>";
    if ($f['hat'] === 'wild') {
        $o .= "<path d='M20 40q-8 -10 4 -14q-2 -12 10 -10q6 -12 16 -4q12 -8 16 6q12 0 8 12q8 6 -2 14l-6 8h-40z' fill='{$hair}'/>";
    } elseif ($f['hat'] === 'tall') {
        $o .= "<path d='M28 44q-6 -40 20 -42q26 2 20 42l2 14h-44z' fill='{$hair}'/>";
    } elseif ($f['hat'] === 'bun') {
        $o .= "<circle cx='48' cy='14' r='10' fill='{$hair}'/>";
    } elseif ($f['hat'] === 'short') {
        $o .= "<path d='M27 38q-1 -22 21 -22t21 22l-1 18h-40z' fill='{$hair}'/>";
    }
    $o .= "<path d='M8 96q2 -24 28 -28h24q26 4 28 28z' fill='{$coat}'/><path d='M39 60h18v12l-9 9l-9 -9z' fill='{$skin}'/><path d='M39 63q9 8 18 0v5q-9 8 -18 0z' opacity='.25'/>"
        . "<path d='M36 68l12 14l12 -14l8 5l-14 23h-12l-14 -23z' fill='{$coat}'/><path d='M36 68l12 14l12 -14M28 73l14 23M68 73l-14 23' fill='none' stroke='#000' stroke-opacity='.35' stroke-width='2'/>"
        . ($woman ? "<path d='M32 40q0 -17 16 -17t16 17q0 23 -16 28q-16 -5 -16 -28z' fill='{$skin}'/>" : "<path d='M31 40q0 -17 17 -17t17 17q0 26 -17 28q-17 -2 -17 -28z' fill='{$skin}'/>") . "<path d='M48 23q17 0 17 17q0 26 -17 28q9 -14 0 -45z' opacity='.16'/>";
    $o .= match ($f['hat']) {
        'brim' => "<path d='M18 36q30 -10 60 0q-8 5 -30 5t-30 -5z' fill='#141416'/><path d='M30 35l3 -20q15 -9 18 0q8 -6 12 1l3 19q-18 -5 -36 0z' fill='#141416'/><path d='M30.500 31q17 -5 35 0l.5 4q-18 -5 -36 0z' fill='{$lamp}'/>",
        'cap' => "<path d='M28 35q0 -18 21 -18t20 16q9 1 9 5q-26 -6 -50 -3z' fill='#1C2733'/>",
        'naval' => "<path d='M26 32q22 -10 44 0l4 -12q-26 -14 -52 0z' fill='#22303D'/><path d='M27 32q21 -8 42 0v6q-21 -7 -42 0z' fill='#0E151B'/><circle cx='48' cy='24' r='4' fill='#E3B53A'/><path d='M28 40l3 16M68 40l-3 16' stroke='{$hair}' stroke-width='4'/>",
        'scarf' => "<path d='M28 42q-1 -25 20 -25t20 25q-4 -12 -20 -12t-20 12z' fill='#B8413B'/><path d='M30 34q18 -9 36 0' stroke='#E9E0CC' stroke-width='2' stroke-dasharray='3 4' fill='none'/><path d='M66 30l10 -6l-1 9z' fill='#B8413B'/>",
        'slick' => "<path d='M30 38q-1 -20 18 -20q19 0 18 20q-3 -11 -8 -12q-16 1 -28 12z' fill='{$hair}'/><path d='M36 24q12 -6 24 2' stroke='#fff' stroke-opacity='.25' stroke-width='2' fill='none'/>",
        'bun' => "<path d='M30 42q-1 -23 18 -23t18 23q-4 -14 -18 -14t-18 14z' fill='{$hair}'/>",
        'short' => "<path d='M29 42q0 -22 19 -22t19 20q-8 -4 -12 -12q-10 12 -26 14z' fill='{$hair}'/>",
        'tall' => "<path d='M30 42q-1 -22 18 -22t18 22q-6 -13 -18 -13t-18 13z' fill='{$hair}'/>",
        'wild' => "<path d='M29 40q-2 -10 6 -14l26 0q8 4 6 14q-8 -10 -19 -10t-19 10z' fill='{$hair}'/>",
        'bald' => "<path d='M30 44q-3 -4 -1 -10l3 0v12zM66 44q3 -4 1 -10l-3 0v12z' fill='{$hair}'/><path d='M38 28q8 -4 16 -1' stroke='#fff' stroke-opacity='.3' stroke-width='2.500' fill='none'/>",
        default => "<path d='M29 44q-2 -26 19 -26t19 24q-2 -10 -8 -13q-10 6 -22 3q-6 4 -8 12z' fill='{$hair}'/>",
    };
    $o .= "<path d='M37 47h6M53 47h6' stroke='#17120E' stroke-width='3' stroke-linecap='round'/>" . ($f['brow'] === 'low' ? "<path d='M35 42l9 1.500M61 42l-9 1.500' stroke='{$hair}' stroke-width='2.600' stroke-linecap='round'/>" : "<path d='M35 41q4 -3 9 -1M61 41q-4 -3 -9 -1' stroke='{$hair}' stroke-width='2' fill='none' stroke-linecap='round'/>");
    $o .= match ($f['extra']) {
        'beard' => "<path d='M31 48q2 22 17 24q15 -2 17 -24q-3 9 -9 9q-8 -4 -16 0q-6 0 -9 -9z' fill='{$hair}'/>",
        'stubble' => "<path d='M32 52q4 15 16 16q12 -1 16 -16q-4 6 -8 6h-16q-4 0 -8 -6z' fill='#17120E' opacity='.3'/><path d='M57 38l4 14' stroke='#7A2A22' stroke-width='1.500' opacity='.7'/>",
        'moustache' => "<path d='M36 58q12 -7 24 0q-5 4 -12 1.500q-7 2.500 -12 -1.500z' fill='{$hair}'/>",
        'glasses' => "<circle cx='40' cy='47' r='6.500' fill='#fff' fill-opacity='.14' stroke='#17120E' stroke-width='1.800'/><circle cx='56' cy='47' r='6.500' fill='#fff' fill-opacity='.14' stroke='#17120E' stroke-width='1.800'/><path d='M46.500 47h3' stroke='#17120E' stroke-width='1.800'/>",
        'loupe' => "<circle cx='56' cy='47' r='8' fill='#0B0B0C'/><circle cx='56' cy='47' r='5' fill='#BFD6DC'/><path d='M64 45l5 -6' stroke='#0B0B0C' stroke-width='2'/>",
        'pencil' => "<path d='M62 38l18 -9l2 4l-18 9z' fill='#E3B53A'/><path d='M62 38l-4 5l6 -1z' fill='#17120E'/>",
        'pearls' => "<path d='M37 68q11 14 22 0' stroke='#F1EDE2' stroke-width='4' stroke-dasharray='.1 5' stroke-linecap='round' fill='none'/>",
        'plaster' => "<path d='M55 38l10 -3l1 4l-10 3z' fill='#F1E0C4'/><path d='M44 64l5 4' stroke='#F7DCC0' stroke-width='1.500'/>",
        'ribbons' => "<path d='M60 80h18v4h-18z' fill='#B8413B'/><path d='M60 85h18v4h-18z' fill='#E3B53A'/><path d='M66 80v9M72 80v9' stroke='#24405F' stroke-width='2'/>",
        'earring' => "<circle cx='30' cy='54' r='2.500' fill='#E3B53A'/><circle cx='66' cy='54' r='2.500' fill='#E3B53A'/>",
        'tiepin' => "<path d='M48 82l-4 14h8z' fill='#6E2426'/><circle cx='48' cy='88' r='1.800' fill='#E3B53A'/>",
        'ink' => "<path d='M46 50q3 -2 4 1q-1 3 -4 1z' fill='#24405F'/><circle cx='51' cy='54' r='1' fill='#24405F'/>",
        default => '',
    };
    $o .= match ($f['mouth']) {
        'smile' => "<path d='M41 60q7 5 14 -1' stroke='#5A2A20' stroke-width='1.900' fill='none' stroke-linecap='round'/>",
        'small' => "<path d='M45 61h6' stroke='#5A2A20' stroke-width='2' stroke-linecap='round'/>",
        'set' => "<path d='M42 61q6 -2 12 0' stroke='#5A2A20' stroke-width='2' fill='none' stroke-linecap='round'/>",
        default => "<path d='M42 61h12' stroke='#5A2A20' stroke-width='1.900' stroke-linecap='round'/>",
    };
    return "<svg class='face' viewBox='0 0 96 96' width='{$size}' height='{$size}' aria-hidden='true'>{$o}</svg>";
}

/** A keepsake, 64 by 64; an outline of nothing in particular when it has not been found. */
function saga_thing_svg(string $key, int $size = 72): string
{
    $card = fn (string $c, string $ink): string => "<path d='M10 16l42 -4l3 34l-42 5z' fill='{$c}'/><path d='M16 24l20 -2M16 31l30 -3M17 38l24 -2' stroke='{$ink}' stroke-width='2.500'/>";
    $o = match ($key) {
        'card' => $card('#8E8E94', '#3A3A40'),
        'clock' => "<circle cx='32' cy='32' r='25' fill='#5A3D20'/><circle cx='32' cy='32' r='20' fill='#EFE7D3'/><path d='M32 15v4M32 45v4M15 32h4M45 32h4' stroke='#6B5A44' stroke-width='2'/><path d='M32 32V20M32 32l9 7' stroke='#17120E' stroke-width='3' stroke-linecap='round'/>",
        'cuckoo' => "<path d='M12 28l20 -18l20 18v24H12z' fill='#6B4A28'/><path d='M8 30l24 -22l24 22l-4 3l-20 -18l-20 18z' fill='#3A2416'/><circle cx='32' cy='40' r='9' fill='#EFE7D3'/><path d='M32 40v-6M32 40l4 3' stroke='#17120E' stroke-width='2'/><path d='M27 18h10v9H27z' fill='#0B0B0D'/><path d='M29 24q0 -5 5 -5q3 0 3 3l5 1l-5 2q-3 2 -8 -1z' fill='#E3B53A'/>",
        'type' => "<path d='M8 24l10 -4v28l-10 4zM22 18l10 -4v28l-10 4zM36 24l10 -4v28l-10 4z' fill='#6A6E78'/><path d='M8 24l10 -4l5 3l-10 4zM22 18l10 -4l5 3l-10 4zM36 24l10 -4l5 3l-10 4z' fill='#B9BDC6'/><path d='M18 20l5 3v28l-5 -3zM32 14l5 3v28l-5 -3zM46 20l5 3v28l-5 -3z' fill='#444852'/>",
        'mallet' => "<path d='M30 26l5 0l3 32h-6z' fill='#C9A24B'/><path d='M10 12h42v16H10z' fill='#8A5A30'/><path d='M10 12h6v16h-6zM46 12h6v16h-6z' fill='#E3B53A'/><path d='M24 12h4v16h-4z' fill='#B8413B'/>",
        'wick' => "<path d='M20 44h24v10H20z' fill='#8E6A1D'/><path d='M24 36h16v8H24z' fill='#C9A24B'/><path d='M30 36q-6 -12 2 -22q8 10 2 22z' fill='#E9E0CC'/><path d='M31 15q-3 -5 2 -11q4 6 1 11z' fill='#17120E'/>",
        'gloves' => "<path d='M10 22q0 -12 12 -12t12 12v16H16q-8 -2 -6 -16z' fill='#B8413B'/><path d='M16 38h18v14H16z' fill='#E9E0CC'/><path d='M34 26q0 -10 10 -10t10 12v14H38z' fill='#9A322D'/><path d='M38 42h16v12H38z' fill='#D9CDB2'/><path d='M19 46q4 -4 6 0t6 0' stroke='#3A3A40' stroke-width='1.500' fill='none'/>",
        'drawer' => "<path d='M8 22l8 -10h32l8 10z' fill='#5A3D20'/><path d='M14 21l6 -7h24l6 7z' fill='#241810'/><path d='M8 22h48v26H8z' fill='#8A6236'/><path d='M22 32h20v5H22z' fill='#E3B53A'/><path d='M24 40h16' stroke='#5A3D20' stroke-width='2'/>",
        'tally' => "<circle cx='32' cy='36' r='20' fill='#C9A24B'/><circle cx='32' cy='36' r='16' fill='none' stroke='#8E6A1D' stroke-width='2'/><circle cx='32' cy='23' r='3.500' fill='#17171A'/><path d='M32 20q-8 -12 6 -16' stroke='#8E8E94' stroke-width='2.500' fill='none'/>",
        'chart' => "<path d='M14 10h34l2 42l-36 3z' fill='#F4EFE0'/><path d='M10 14h34l2 42H10z' fill='#E9E0CC'/><path d='M18 22q10 -5 20 0' stroke='#7E2F2A' stroke-width='2.500' fill='none'/><path d='M16 30h22M16 36h18M16 42h24M16 48h14' stroke='#5F5F66' stroke-width='1.500'/>",
        'pardon' => "<path d='M12 8h40v46H12z' fill='#F4EFE0'/><path d='M20 16h24M18 24h28M18 30h28M18 36h16' stroke='#5F5F66' stroke-width='2'/><path d='M40 46l-5 14l7 -4l6 5l1 -14z' fill='#7E2F2A'/><circle cx='44' cy='44' r='9' fill='#B8413B'/><circle cx='44' cy='44' r='5' fill='none' stroke='#7E2F2A' stroke-width='1.500'/>",
        'orange' => "<circle cx='32' cy='36' r='20' fill='#E07A2E'/><path d='M46 24a20 20 0 0 1 -26 28a22 22 0 0 0 26 -28z' fill='#B9551C'/><path d='M32 17q2 -8 14 -8q-2 9 -14 8z' fill='#4C7A45'/><path d='M22 32h.1M28 42h.1M36 30h.1M25 25h.1' stroke='#F4A55E' stroke-width='3' stroke-linecap='round'/>",
        'pennant' => "<path d='M12 6v52' stroke='#8A6236' stroke-width='4'/><path d='M14 10l42 14l-42 14z' fill='#8D9AA6'/><path d='M14 18l18 6l-18 6z' fill='#24405F'/>",
        'gavel' => "<path d='M28 26l6 -5l22 26l-6 5z' fill='#C9A24B'/><path d='M8 26l20 -18l12 13l-20 18z' fill='#6B3A1E'/><path d='M12 22l4 -3l12 13l-4 4zM26 10l3 -3l12 13l-4 3z' fill='#E3B53A'/><path d='M8 52h26v6H8z' fill='#4A2A16'/>",
        'hat' => "<path d='M50 6v18' stroke='#8A6236' stroke-width='5' stroke-linecap='round'/><path d='M6 42q26 -10 52 0q-6 7 -26 7t-26 -7z' fill='#3D3120'/><path d='M16 41l3 -19q14 -9 17 0q8 -5 11 1l2 18q-17 -5 -33 0z' fill='#4A3B24'/><path d='M16.500 36q16 -5 32 0l.5 5q-17 -5 -33 0z' fill='#E3B53A'/>",
        'end_ashes' => "<path d='M12 40q20 -30 40 0' stroke='#8E6A1D' stroke-width='7' fill='none' stroke-linecap='round'/><circle cx='12' cy='42' r='6' fill='#5A4416'/><circle cx='52' cy='42' r='6' fill='#5A4416'/><path d='M20 30q10 -8 20 -2' stroke='#1B1512' stroke-width='4' fill='none'/><path d='M14 56h36' stroke='#5F5F66' stroke-width='4' stroke-dasharray='6 4'/>",
        'end_morning' => $card('#8E8E94', '#3A3A40') . "<path d='M14 24l24 -3M14 31l34 -4M15 38l28 -3' stroke='#E3B53A' stroke-width='1.800'/><path d='M18 45q6 -5 10 -1t10 -2' stroke='#F1EDE2' stroke-width='2.500' fill='none'/>",
        'end_coats' => "<path d='M22 40L46 8M42 40L18 8' stroke='#C5CCD4' stroke-width='6' stroke-linecap='round'/><circle cx='17' cy='48' r='8' fill='none' stroke='#E3B53A' stroke-width='5'/><circle cx='47' cy='48' r='8' fill='none' stroke='#E3B53A' stroke-width='5'/><circle cx='32' cy='26' r='2.500' fill='#17171A'/>",
        'end_ferry' => "<path d='M8 44l12 -26h24l12 26z' fill='#3F8A62'/><path d='M20 18h24l3 7H17z' fill='#2F6B4A'/><path d='M8 44h48v4H8z' fill='#C9A24B'/><path d='M28 12h8v6h-8z' fill='#C9A24B'/>",
        'end_register' => $card('#F6DC83', '#8A6A1A') . "<path d='M40 40q4 5 9 -1' stroke='#8A6A1A' stroke-width='2.500' fill='none'/><circle cx='42' cy='33' r='1.500' fill='#8A6A1A'/><circle cx='48' cy='32' r='1.500' fill='#8A6A1A'/>",
        'end_chair' => "<path d='M28 6h8v18h-8z' fill='#8E8E94'/><path d='M18 24h28l-4 18H22z' fill='#6A6E78'/><circle cx='32' cy='44' r='13' fill='#23252B'/><circle cx='32' cy='44' r='5' fill='#C9A24B'/>",
        default => "<path d='M14 14h36v36H14z' fill='none' stroke='#3B3A3C' stroke-width='2' stroke-dasharray='4 4'/>",
    };
    return "<svg class='sg-pic' viewBox='0 0 64 64' width='{$size}' height='{$size}' aria-hidden='true'>{$o}</svg>";
}
