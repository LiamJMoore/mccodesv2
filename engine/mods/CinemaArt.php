<?php
declare(strict_types=1);

/**
 * LMCodes: everything that is drawn at the Picture House (engine/mods/Cinema.php): the sets a scene is played on, the
 * actors, the posters outside and the front of the house.
 *
 * A scene is 800 by 600, drawn in greys because the film is; the stylesheet washes a colour over it, as they did with real
 * ones. The actors are the fighters of FightView.php in the player's own colours. A poster shows them as they look on their
 * profile (art.php), and somebody whose name is off the screen as a shape: no address on it says who that is.
 */
/** Joints of an actor, as MCC_REPLAY_POSES: front arm and forearm, back arm and forearm, body, then the whole figure across, down and round. */
const MCC_CINEMA_POSES = [
    'stand' => [84, -14, 98, -12, 0, 0, 0, 0], 'sneak' => [52, -40, 74, -60, 17, 0, 0, 0], 'up' => [-72, -14, -104, 10, -3, 0, 0, 0], 'point' => [-10, 6, 96, -14, 3, 0, 0, 0], 'run' => [34, -100, 132, -62, 15, 0, 0, 7],
    'carry' => [66, 14, 80, 10, 5, 0, 0, 0], 'think' => [66, -138, 58, -84, 4, 0, 0, 0], 'cheer' => [-62, -30, -118, 26, -4, 0, 0, 0], 'bow' => [70, -80, 112, -20, 34, 0, 0, 0], 'fold' => [58, -112, 64, -104, -2, 0, 0, 0],
    'strike' => [-4, 46, 42, -88, 4, 10, 0, 4], 'heavy' => [-120, -30, 42, -88, -6, 0, 0, 0], 'guard' => [8, -108, 6, -104, -4, 0, 0, 0], 'reel' => [84, -60, 70, -40, -19, -8, 0, -4], 'down' => [130, -20, 80, 10, 0, 40, -4, -88], 'work' => [30, -30, 46, -44, 12, 0, 0, 0],
];
/** What an actor can have in their hand, hanging from 0,0. */
const MCC_CINEMA_HELD = [
    'bag' => "<path d='M-15 12q-8 32 4 40h22q12-8 4-40l-6-6h-18z' fill='#D8D2C2'/><path d='M-9 6h18v5h-18z' fill='#6B675E'/>", 'lamp' => "<path d='M-5 4h10l4 8v18h-18v-18z' fill='#FFF6D8'/><path d='M-10 30h20v4h-20zM-7 2h14v4h-14z' fill='#2A2A2C'/>",
    'case' => "<path d='M-19 8h38v27h-38z' fill='#4A4742'/><path d='M-19 18h38v3h-38z' fill='#8C877C'/>", 'paper' => "<path d='M-4-14l26 5-5 32-26-5z' fill='#F1EDE2'/><path d='M1-5l15 3M0 2l15 3M-1 9l10 2' stroke='#6B675E' stroke-width='2'/>",
    'club' => "<path d='M-4 6L22-46l8 4L4 10z' fill='#3A3733'/>", 'cup' => "<path d='M-14-34h28q0 22-10 25v7h7v5h-22v-5h7v-7q-10-3-10-25z' fill='#F1EDE2'/>", 'flag' => "<path d='M-2 30V-92h4V30z' fill='#6B675E'/><path d='M2-92q22-10 40 0t34 0v36q-18 10-36 0t-38 0z' fill='#D8D2C2'/>",
    'wheel' => "<circle r='23' cx='10' fill='none' stroke='#BDB7A8' stroke-width='6'/>", 'pick' => "<path d='M-3 34L10-46l5 1L3 35z' fill='#8C877C'/><path d='M-20-42q34-16 58 14-32-14-58-7z' fill='#D8D2C2'/>",
];
/** Extras: people the picture needs and the story does not name. */
const MCC_CINEMA_EXTRAS = [
    'c' => ['band' => '#C9C3B4', 'skin' => '#C9A587', 'hair' => '#222222', 'coat' => '#33363C', 'dark' => '#1D1F23', 'hat' => '#1D1F23', 'kind' => 2], 'g' => ['band' => '#8C877C', 'skin' => '#B98F6D', 'hair' => '#222222', 'coat' => '#6B675E', 'dark' => '#45423C', 'hat' => '#45423C', 'kind' => 2],
    'm' => ['band' => '#111111', 'skin' => '#C9A587', 'hair' => '#222222', 'coat' => '#23221F', 'dark' => '#121110', 'hat' => '#2D2B27', 'kind' => 0], 'w' => ['band' => '#111111', 'skin' => '#DDB998', 'hair' => '#3A3127', 'coat' => '#8C877C', 'dark' => '#5A564D', 'hat' => '#2D2B27', 'kind' => 3],
];

/** An actor with their feet at $x, $y. */
function cinema_actor(array $look, int $x, int $y, string $pose, string $held = '', bool $left = false, float $size = 1.8): string
{
    $p = MCC_CINEMA_POSES[$pose] ?? MCC_CINEMA_POSES['stand'];
    $turn = $p[0] + $p[1] + $p[4] + $p[7] - 62;                                   // what is in the hand hangs straight, however the arm is held
    $thing = isset(MCC_CINEMA_HELD[$held]) ? "<g transform='rotate(" . -$turn . ")'>" . MCC_CINEMA_HELD[$held] . '</g>' : '';
    $svg = (string)preg_replace(["/^<svg[^>]*>/", '~</svg>$~'], '', fight_drawn($look, $thing, ''));
    $svg = strtr($svg, ["class='up-f'" => "transform='rotate({$p[0]})'", "class='lo-f'" => "transform='rotate({$p[1]})'", "class='up-b'" => "transform='rotate({$p[2]})'", "class='lo-b'" => "transform='rotate({$p[3]})'",
        "class='torso'" => "transform='rotate({$p[4]} 84 134)'", "class='whole'" => "transform='translate({$p[5]} {$p[6]}) rotate({$p[7]} 62 186)'", " class='shade'" => '', "\n" => '']);
    $s = $size;
    return "<g transform='translate(" . round($x - ($left ? -1 : 1) * 82 * $s, 1) . ' ' . round($y - 188 * $s, 1) . ') scale(' . ($left ? -$s : $s) . " {$s})'>{$svg}</g>";
}

/** Rows of houses: [walls, lit windows], as paths. */
function cinema_houses(Closure $r, int $base, int $low, int $high, int $lit, int $w0 = 60, int $w1 = 130): array
{
    $d = $win = '';
    for ($x = -20; $x < 800; $x += $w) {
        $w = $r($w0, $w1);
        $t = $base - $r($low, $high);
        $d .= "M{$x} {$base}V{$t}" . ($r(0, 2) === 0 ? 'l' . ($w >> 1) . ' -26l' . ($w - ($w >> 1)) . ' 26' : "h{$w}") . "V{$base}z";
        for ($y = $t + 18; $y < $base - 24; $y += 34) {
            for ($q = $x + 14; $q < $x + $w - 18; $q += 26) {
                $win .= $r(1, 100) <= $lit ? "M{$q} {$y}h12v18h-12z" : '';
            }
        }
    }
    return [$d, $win];
}

/** The set, without anybody on it. Everything stands on a floor at y 520. */
function cinema_set(string $set, int $seed): string
{
    $r = art_random($seed % 90000 + 7);
    $all = fn (string $c): string => "<path d='M0 0H800V600H0z' fill='{$c}'/>";
    $p = fn (string $d, string $c, string $more = ''): string => "<path d='{$d}' fill='{$c}'{$more}/>";
    $l = fn (string $d, string $c, float $w = 4, string $more = ''): string => "<path d='{$d}' fill='none' stroke='{$c}' stroke-width='{$w}'{$more}/>";
    $floor = fn (string $c, string $light): string => $p('M0 520H800V600H0z', $c) . "<ellipse cx='400' cy='540' rx='330' ry='26' fill='{$light}'/>";
    switch ($set) {
        case 'street':
            [$far, $w1] = cinema_houses($r, 440, 190, 330, 26);
            [$near, $w2] = cinema_houses($r, 520, 90, 210, 34, 110, 190);
            $x = $r(120, 640);
            return $all('#4A4A4A') . $p('M0 0H800V150H0z', '#2E2E2E') . "<circle cx='" . ($x > 380 ? 150 : 640) . "' cy='110' r='44' fill='#E8E4D8'/>" . $p($far, '#333333') . $p($w1, '#8E8A80') . $p($near, '#191919') . $p($w2, '#E8E0C4') . $floor('#0E0E0E', '#3D3B36')
                . $p("M{$x} 520V250h9V520zM" . ($x - 14) . " 250l7-36h23l7 36z", '#070707') . $p('M' . ($x - 7) . ' 246l6-28h11l6 28z', '#FFF8DC') . $p("M" . ($x + 4) . " 230L" . ($x - 130) . " 520H" . ($x + 138) . 'z', '#FFF8DC', " opacity='.13'");
        case 'alley':
            $b = '';
            for ($i = 0; $i < 46; $i++) {
                $b .= 'M' . $r(0, 760) . ' ' . $r(0, 32) * 16 . 'h30v11h-30z';
            }
            return $all('#2B2A28') . $p($b, '#383632') . $p('M300 0h200l70 520H230z', '#6B675E') . $p('M330 0h140l40 520H290z', '#9C968A') . $p('M362 210h76v160h-76z', '#2B2A28') . $l('M362 290h76M400 210v160', '#9C968A', 5) . $l('M90 0V520M104 0V520M660 90h110M660 170h110M676 60v220M752 60v220', '#141413', 7) . $floor('#121211', '#55514A') . $p('M612 440h84v90h-84zM604 428h100v14h-100z', '#0B0B0B') . $p('M40 470h96v60H40z', '#0B0B0B') . $l('M40 490h96M40 510h96', '#33312D', 4);
        case 'harbour':
            $x = $r(60, 380);
            return $all('#8E8E8A') . $p('M0 0H800V210H0z', '#6C6C69') . "<circle cx='600' cy='220' r='70' fill='#EFEBDD'/>" . $p('M0 300H800V520H0z', '#3A3B3B') . $l('M470 330h260M500 356h200M440 386h300M520 420h170M80 340h120M40 392h170', '#C9C6BA', 5)
                . $p("M{$x} 330l26 60h270l44-74h-90v-40h-120v40h-30v-84h-34v84h-40v14z", '#141414') . $p('M' . ($x + 130) . ' 290h20v14h-20zM' . ($x + 166) . ' 290h20v14h-20zM' . ($x + 202) . ' 290h20v14h-20z', '#F4EED6') . $p('M690 520V70h16v450zM560 70h230v13H560zM576 83h5v120h-5zM556 203h46v36h-46z', '#101010') . $l('M698 74L580 130M698 74l80 30', '#101010', 5) . $floor('#1C1B1A', '#4B4842') . $p('M30 520v-70h22v70zM300 520v-46h18v46zM500 520v-46h18v46z', '#0C0C0C');
        case 'roofs':
            [$far, $w1] = cinema_houses($r, 520, 120, 330, 40);
            return $all('#3B3B3D') . $p('M0 0H800V190H0z', '#252527') . "<circle cx='" . $r(120, 680) . "' cy='130' r='62' fill='#EFEBDD'/>" . $p($far, '#1D1D1E') . $p($w1, '#D8CFA8') . $p('M0 520V430h120v-70h54v70h96V520z', '#0C0C0C') . $p('M116 346h62v18h-62z', '#222222') . $l('M620 520V300M586 340h68M598 372h44', '#0C0C0C', 7) . $p('M0 520H800V600H0z', '#0C0C0C') . $l('M0 526H800', '#5B584F', 6);
        case 'vault':
            $bolts = '';
            for ($i = 0; $i < 16; $i++) {
                $bolts .= "<circle cx='" . round(400 + 178 * cos($i * M_PI / 8)) . "' cy='" . round(280 + 178 * sin($i * M_PI / 8)) . "' r='9' fill='#2B2B2B'/>";
            }
            return $all('#3E3D3A') . $p('M0 0h130v520H0zM670 0h130v520H670z', '#2A2927') . $l('M130 60h540M130 150h540M130 240h540M130 330h540M130 420h540M220 0v520M310 0v520M400 0v520M490 0v520M580 0v520', '#33322F', 4) . "<circle cx='400' cy='280' r='214' fill='#1A1A19'/><circle cx='400' cy='280' r='204' fill='#8E8A80'/><circle cx='400' cy='280' r='152' fill='#B8B3A5'/><circle cx='400' cy='280' r='138' fill='#77736A'/>{$bolts}"
                . $l('M400 200v160M331 240l138 80M331 320l138-80', '#E6E1D2', 13) . "<circle cx='400' cy='280' r='28' fill='#E6E1D2'/>" . $p('M400 76A204 204 0 0 1 604 280h-66A138 138 0 0 0 400 142z', '#FFF8E0', " opacity='.2'") . $floor('#151514', '#5B584F');
        case 'gallery':
            $o = $all('#6F6A60') . $p('M0 430H800V520H0z', '#3B3833') . $p('M0 424H800v8H0z', '#96907F');
            foreach ([[60, 90, 170, 210], [300, 60, 200, 260], [570, 110, 170, 180]] as $i => [$x, $y, $w, $h]) {
                $o .= $p("M{$x} {$y}h{$w}v{$h}h-{$w}z", '#D8D0B8') . $p('M' . ($x + 14) . ' ' . ($y + 14) . 'h' . ($w - 28) . 'v' . ($h - 28) . 'h-' . ($w - 28) . 'z', '#23221F')
                    . ($i === 1 ? "<circle cx='400' cy='158' r='34' fill='#C9BDA2'/>" . $p('M340 292q4-86 60-86t60 86z', '#8E8778') . $p('M362 140q38-40 76 0l-4-26q-34-26-68 0z', '#4A453C') : $p('M' . ($x + 14) . ' ' . ($y + $h - 14) . 'v-50l44-46 36 34 30-24 ' . ($w - 138) . ' 40v46z', '#8E8778'))
                    . $p('M' . ($x + ($w >> 1)) . ' ' . ($y - 40) . 'l' . ($w >> 1) . ' ' . ($h + 60) . 'h-' . $w . 'z', '#FFF8E0', " opacity='.12'");
            }
            return $o . $floor('#24221F', '#6B665A') . $p('M350 520v-60h100v60z', '#4A463E') . $l('M250 500v-56M550 500v-56M250 450q50 34 100 0M450 450q50 34 100 0', '#C9C3B4', 5);
        case 'prison':
            return $all('#1E1E1F') . $p('M650 60L-40 470v90L680 100z', '#F4EED6', " opacity='.3'") . $p('M0 250H800V520H0z', '#4A4844') . $l('M0 300H800M0 350H800M0 400H800M0 450H800', '#3B3936', 4) . $l('M60 250v50M200 300v50M340 250v50M480 300v50M620 250v50M120 350v50M300 400v50M520 350v50M700 400v50', '#3B3936', 4)
                . $p('M600 520V120h120V520z', '#2B2A28') . $p('M580 120l20-60h120l20 60z', '#121212') . $p('M640 74h40v34h-40z', '#FFF8DC') . $l('M0 238q20-24 40 0t40 0 40 0 40 0 40 0 40 0 40 0 40 0 40 0 40 0 40 0 40 0 40 0 40 0 40 0', '#8C877C', 4) . $p('M150 520V390q0-60 60-60t60 60v130z', '#141413') . $l('M176 340v180M210 332v188M244 340v180M150 420h120', '#6B675E', 7) . $floor('#111110', '#45423C');
        case 'road':
            [$far, $w1] = cinema_houses($r, 400, 90, 250, 30);
            return $all('#4F4F50') . $p($far, '#262627') . $p($w1, '#CFC7A6') . $p('M0 400H800V600H0z', '#1A1A1A') . $l('M20 560h110M190 560h110M360 560h110M530 560h110M700 560h110', '#A8A294', 9) . $l('M0 430h230M560 446h240M80 470h150M610 478h130', '#8C877C', 4);
        case 'rail':
            return $all('#3F4042') . "<circle cx='140' cy='110' r='46' fill='#E8E4D8'/>" . $p('M0 380L160 250l130 90 150-130 190 150 170-70V520H0z', '#28292A') . $p('M0 470H800V600H0z', '#141414') . $l('M0 536H800M0 566H800', '#8C877C', 6) . $l('M20 526l-20 54M100 526l-16 54M180 526l-12 54M260 526l-8 54M340 526l-4 54M420 526v54M500 526l4 54M580 526l8 54M660 526l12 54M740 526l16 54', '#2F2D2A', 12)
                . $p('M330 500V330h360v170zM316 330h388l-16-22H332z', '#0A0A0A') . $p('M360 356h54v56h-54zM440 356h54v56h-54zM520 356h54v56h-54zM600 356h54v56h-54z', '#F4E9BE') . "<circle cx='410' cy='508' r='27' fill='#23221F' stroke='#8C877C' stroke-width='6'/><circle cx='610' cy='508' r='27' fill='#23221F' stroke='#8C877C' stroke-width='6'/>" . $p('M700 480h100v18H700z', '#0A0A0A') . $p('M760 500V300h40v200zM772 300v-50h22v50z', '#0A0A0A') . $p('M784 236q-60-60-150-40t-200-30q110-50 210-20t156 60z', '#B8B3A5', " opacity='.5'");
        case 'ring':
            $o = $all('#161616') . $p('M330-10h140l210 440H120z', '#F4EED6', " opacity='.18'");
            for ($i = 0; $i < 26; $i++) {
                $x = $i * 32 + $r(-6, 6);
                $y = 330 + $r(-14, 14);
                $o .= "<circle cx='{$x}' cy='{$y}' r='15' fill='#2D2C2A'/>" . $p('M' . ($x - 24) . " 400q2-52 24-52t24 52z", '#242321') . ($i % 3 ? $p('M' . ($x - 22) . ' ' . ($y - 4) . 'h44l-9-5-2-14h-22l-2 14z', '#1C1B1A') : '');
            }
            return $o . $p('M40 400H760L800 520H0z', '#CFC8B4') . $p('M0 520H800V600H0z', '#5B564B') . $p('M0 556H800V600H0z', '#24221F') . $p('M70 420V230h16v190zM714 420V230h16v190z', '#E8E4D8') . $l('M78 260H722M78 312H722M78 364H722', '#F1EDE2', 5);
        case 'hall':
            $o = $all('#8A877F') . $p('M90 210L400 70 710 210z', '#D8D2C2') . $p('M150 196L400 86 650 196z', '#A8A294') . $p('M80 210H720V240H80z', '#E8E4D8') . $p('M100 240H700V430H100z', '#5B584F');
            for ($i = 0; $i < 7; $i++) {
                $x = 112 + $i * 90;
                $o .= $p("M{$x} 246h36v184h-36z", '#E8E4D8') . $p('M' . ($x + 24) . ' 246h12v184h-12z', '#A8A294');
            }
            return $o . $p('M70 430H730V460H70zM40 460H760V490H40zM0 490H800V600H0z', '#C9C3B4') . $l('M70 460H730M40 490H760M0 522H800', '#77736A', 4) . $p('M394 70V10h5V70z', '#33312D') . $p('M399 12h56l-14 14 14 14h-56z', '#33312D');
        case 'office':
            $o = $all('#35322D');
            for ($i = 0; $i < 11; $i++) {
                $o .= $p('M470 ' . (40 + $i * 30) . 'h250v18H470z', '#BDB7A8');
            }
            return $o . $l('M462 30H728V376H462zM595 30V376', '#141413', 9) . $p('M400 160L190 470H610z', '#FFF8DC', " opacity='.16'") . $p('M396 0h8v120h-8zM340 160q4-44 60-44t60 44z', '#0E0E0E') . $p('M40 180h140v300H40z', '#1E1C19') . $l('M52 260h116M52 340h116M52 420h116M100 224h20M100 304h20M100 384h20', '#6B675E', 5) . $floor('#191816', '#3F3B34');
        case 'bar':
            $o = $all('#2B2826') . $p('M80 60H720V330H80z', '#47413A') . $l('M80 190H720M80 326H720', '#1B1917', 12);
            for ($i = 0; $i < 22; $i++) {
                $x = 100 + $i * 28;
                $h = $r(36, 74);
                foreach ([184, 320] as $y) {
                    $o .= $p("M{$x} {$y}v-{$h}h5v-16h7v16h5v{$h}z", ['#BDB7A8', '#77736A', '#E8E0C4', '#5B584F'][$r(0, 3)]);
                }
            }
            return $o . $p('M0 400H800V430H0z', '#8C877C') . $p('M0 430H800V520H0z', '#1E1B19') . $floor('#121110', '#3B3731') . $l('M200 0v70M600 0v70', '#0E0E0E', 5) . $p('M160 96q4-30 40-30t40 30zM560 96q4-30 40-30t40 30z', '#F4E9BE');
        case 'island':
            return $all('#D3D0C5') . "<circle cx='600' cy='120' r='52' fill='#FFFDF2'/>" . $p('M0 300H800V600H0z', '#8E8E8A') . $l('M60 330h170M500 346h230M340 372h120M30 396h110M620 404h150', '#EFEBDD', 5) . $p('M-20 560q200-130 460-120t400 130v40H-20z', '#EDE6D2') . $p('M170 470q-14-140 26-240l12 4q-34 100-16 236z', '#2B2A28') . $p('M202 232q-70-40-120 16 60-22 116-6-60 10-70 70 40-52 78-58 0 50 30 76 0-50-18-80 60 6 76 50 8-60-66-66 40-28 88-10-50-50-114 8z', '#1E1E1D') . $p('M440 456v-90h200v90zM424 370l116-60 116 60z', '#4A4742') . $p('M470 390h36v36h-36zM580 390h36v36h-36zM526 392h34v64h-34z', '#D8D2C2');
        case 'war':
            [$far, $w1] = cinema_houses($r, 420, 110, 260, 16);
            return $all('#6B6A66') . $p('M80 0q60 90 20 170t60 200h180q-60-120 10-200t-30-170z', '#8E8A80', " opacity='.5'") . $p($far, '#2B2A28') . $p($w1, '#D8CFA8') . $floor('#151514', '#4F4B43') . $p('M250 520l40-70 60 10 30-50 70 24 40-34 66 60 34 60z', '#0C0C0C') . $l('M300 470l110-70M380 500l130-90M330 420l150 80', '#3F3C36', 9) . "<circle cx='470' cy='476' r='34' fill='none' stroke='#2F2D2A' stroke-width='10'/>";
        case 'tunnel':
            return $all('#0E0E0E') . $p('M120 520V300Q120 60 400 60t280 240v220z', '#4A4742') . $p('M190 520V320Q190 130 400 130t210 190v200z', '#2B2A28') . $p('M270 520V350Q270 210 400 210t130 140v170z', '#0A0A0A') . $l('M160 520V310Q160 96 400 96t240 214v210M230 520V336Q230 170 400 170t170 166v184', '#23221F', 5) . "<circle cx='400' cy='350' r='30' fill='#F4EED6'/><circle cx='400' cy='350' r='90' fill='#F4EED6' opacity='.14'/>" . $floor('#121212', '#4F4B43');
        case 'home':
            return $all('#7A7468') . $p('M0 0h800v300H0z', '#867F71') . $p('M90 70h210v240H90z', '#2B2A28') . $p('M104 84h84v100h-84zM202 84h84v100h-84zM104 198h84v98h-84zM202 198h84v98h-84z', '#D3D0C5') . $p('M70 50h40q10 180-30 280H50q30-160 20-280zM280 50h40q-10 120 20 280h-30q-40-100-30-280z', '#4A453C') . $p('M520 520V300h190v220z', '#33302A') . $p('M548 520V350h134v170z', '#0E0E0E') . $p('M570 520q-10-70 24-90 0 24 14 34 6-40 26-54-4 40 24 60 10 28-4 50z', '#FFF8DC') . $p('M500 284h230v18H500z', '#4A453C') . "<circle cx='615' cy='220' r='40' fill='#E8E4D8'/>" . $l('M615 220v-26M615 220l18 10', '#23221F', 5) . $floor('#2B2823', '#5B5447');
        case 'track':
            $o = $all('#C9C6BA') . $p('M0 0H800V120H0z', '#B3B0A4') . $p('M60 130H560V300H60z', '#4A4742') . $p('M40 130L90 80H590L570 130z', '#23221F');
            for ($i = 0; $i < 120; $i++) {
                $o .= "<circle cx='" . (78 + $i % 24 * 20) . "' cy='" . (160 + intdiv($i, 24) * 28) . "' r='8' fill='" . ['#D8CFB8', '#8E8778', '#2B2A28', '#BDB19A'][$r(0, 3)] . "'/>";
            }
            return $o . $p('M0 300H800V600H0z', '#7A776C') . $l('M0 340H800M0 366H800', '#F1EDE2', 6) . $l('M40 330v60M180 330v60M320 330v60M460 330v60M600 330v60M740 330v60', '#F1EDE2', 6) . $p('M660 330V120h10v210z', '#F1EDE2') . "<circle cx='665' cy='110' r='24' fill='#23221F'/>";
    }
    return $all('#2B2A28') . $floor('#111110', '#45423C');
}

/** Things in front of the actors, or beside them. */
function cinema_prop(string $what, int $x): string
{
    $car = fn (string $model, string $paint): string => "<g transform='translate({$x} 0)'>" . (string)preg_replace(['/^<svg[^>]*>/', '~</svg>$~'], '', motors_car_svg(['model' => $model, 'paint' => $paint, 'trim' => 'plain', 'tyres' => 'stock', 'cond' => 90])) . '</g>';
    return match ($what) {
        'car' => "<g transform='translate(0 330) scale(1.75)'>" . str_replace("translate({$x} 0)", 'translate(' . round($x / 1.75) . ' 0)', $car('calloway', 'cream')) . '</g>',
        'law' => "<g transform='translate(0 356) scale(1.4)'>" . str_replace("translate({$x} 0)", 'translate(' . round($x / 1.4) . ' 0)', $car('patrol', 'dove')) . "<path d='M" . round($x / 1.4 + 206) . " 48L" . round($x / 1.4 + 420) . " 26V96z' fill='#FFF8DC' opacity='.35'/></g>",
        'table' => "<path d='M{$x} 440h300v16h-300zM" . ($x + 20) . ' 456h16v84h-16zM' . ($x + 264) . " 456h16v84h-16z' fill='#0E0D0C'/><path d='M" . ($x + 60) . " 436l30-14h130l30 14z' fill='#F1EDE2'/><path d='M" . ($x + 96) . " 432l22-6h30l-4 6M" . ($x + 160) . " 426l30 6' stroke='#5B584F' stroke-width='3' fill='none'/>",
        'crowd' => implode('', array_map(fn (int $i): string => "<circle cx='" . ($i * 74 + 30) . "' cy='" . (540 + $i % 3 * 9) . "' r='21' fill='#0A0A0A'/><path d='M" . ($i * 74 - 12) . " 610q4-54 42-54t42 54z' fill='#0A0A0A'/>" . ($i % 2 ? "<path d='M" . ($i * 74) . ' ' . (534 + $i % 3 * 9) . "h60l-12-6-3-19h-30l-3 19z' fill='#0A0A0A'/>" : ''), range(0, 10))),
        'horse' => "<g transform='translate({$x} 270) scale(1.5)'><path d='M20 78q-6-34 30-36l48-2q14-22 34-32l6 8 18 14-6 10-20-4-12 24q2 14-6 24l22 26 18-4 2 8-28 6-30-28-34 4-20 24-22 22-7-5 18-24 2-22q-14 4-20 22-8-20 7-35z' fill='#23221F'/><path d='M70 38q6-22 24-22l12-8 9 8-6 11-9 3 6 14-14 4z' fill='#E8E4D8'/></g>",
        'boat' => "<path d='M{$x} 470l40 60h260l50-76h-110v-34h-96v34z' fill='#0C0C0C'/><path d='M" . ($x + 166) . " 430h26v16h-26zM" . ($x + 200) . " 430h26v16h-26z' fill='#F4EED6'/>",
        'bags' => "<path d='M{$x} 530q-14-46 8-66l-6-12h34l-6 12q22 20 8 66zM" . ($x + 50) . " 532q-12-38 8-56l-6-10h30l-6 10q20 18 6 56z' fill='#E8E4D8'/><path d='M" . ($x + 4) . " 462h22v5h-22zM" . ($x + 60) . " 474h20v5h-20z' fill='#5B584F'/>",
        'beast' => "<path d='M{$x} 530q-10-96 40-170 30-40 90-36 52-4 78 36 54 78 46 170z' fill='#0A0A0A'/><circle cx='" . ($x + 100) . "' cy='330' r='46' fill='#0A0A0A'/><path d='M" . ($x + 46) . " 322h108l-20-14-6-40h-56l-6 40z' fill='#0A0A0A'/><path d='M" . ($x + 84) . ' 336h10M' . ($x + 112) . " 336h10' stroke='#F4EED6' stroke-width='6'/>",
        'burst' => replay_burst($x, 350, 56),
        default => '',
    };
}

/**
 * A scene: its set, then who and what is on it. $on is written 'who:x:pose:held' with spaces between them: 'who' is a number in the cast or one
 * of the extras, a '<' at the end turns them to the left, and '*car:120' is a thing.
 */
function cinema_scene(array $scene, array $cast, int $seed): string
{
    $o = cinema_set($scene['set'], $seed);
    $lit = fn (array $look): array => ['coat' => px_mix($look['coat'], '#FFFFFF', .3), 'dark' => px_mix($look['dark'], '#FFFFFF', .12), 'hat' => px_mix($look['hat'], '#FFFFFF', .14)] + $look;       // a lamp of their own, or a dark coat is lost at night
    foreach (array_filter(explode(' ', $scene['on'])) as $x) {
        if ($x[0] === '*') {
            [$what, $at] = explode(':', substr($x, 1)) + [1 => '0'];
            $o .= cinema_prop($what, (int)$at);
            continue;
        }
        [$who, $at, $pose, $held] = explode(':', rtrim($x, '<')) + [1 => '400', 2 => 'stand', 3 => ''];
        $look = MCC_CINEMA_EXTRAS[$who] ?? $cast[(int)$who]['look'] ?? null;
        $o .= $look === null ? '' : cinema_actor($lit($look), (int)$at, 556, $pose, $held, str_ends_with($x, '<'));
    }
    return $o;
}

// ---------------------------------------------------------------- posters

/** Four inks to a poster: paper, a middle, the dark, and the one that shouts. */
const MCC_CINEMA_INKS = [
    ['#E9DCBB', '#D98E32', '#1B1614', '#A8261F'], ['#17323B', '#2F6A6E', '#0B1417', '#F0C24B'], ['#B7352A', '#7E1E1B', '#160D0D', '#F3E3BE'], ['#DDD3BE', '#6F8F8A', '#1A2426', '#C2491D'], ['#2A2138', '#5A3A66', '#120D1A', '#F2A65A'],
    ['#E2B13C', '#C07A1E', '#1C1408', '#F7EBCB'], ['#23402F', '#4E7A50', '#0C1710', '#F1D9A0'], ['#C9D3CF', '#8AA0A3', '#1C2229', '#B5303A'], ['#1B1D24', '#3C4152', '#0A0B0E', '#E8604C'],
];

/** Words in lines that fill a width, and no more than so much height: [[line, size], ...]. */
function cinema_type(string $title, int $wide, int $most, int $lines, int $high): array
{
    $words = explode(' ', $title);
    $long = max(7, (int)ceil(mb_strlen($title) / min($lines, max(1, count($words)))) + 1, ...array_map(mb_strlen(...), array_map(fn (string $w): string => mb_substr($w, 0, 18), $words)));
    $out = [''];
    foreach ($words as $w) {
        $i = count($out) - 1;
        if ($out[$i] !== '' && mb_strlen("{$out[$i]} {$w}") > $long && count($out) < $lines) {
            $out[] = $w;
        } else {
            $out[$i] = trim("{$out[$i]} {$w}");
        }
    }
    $out = array_map(fn (string $l): array => [$l, min($most, $wide / (.44 * max(3, mb_strlen($l))))], $out);
    $fit = min(1, ($high - 3 * count($out)) / (.92 * array_sum(array_column($out, 1))));
    return array_map(fn (array $l): array => [$l[0], (int)($l[1] * $fit)], $out);
}

/** The title set in a column down from $y: [svg, where it ends]. */
function cinema_title(array $lines, int $x, int $y, string $fill, string $at = 'middle'): array
{
    $o = '';
    foreach ($lines as [$l, $size]) {
        $y += (int)round($size * .86);
        $o .= "<text x='{$x}' y='{$y}' font-size='{$size}' text-anchor='{$at}' fill='{$fill}'>" . replay_html($l) . '</text>';
        $y += (int)round($size * .06) + 2;
    }
    return [$o, $y];
}

/** The poster of a picture, as cinema_show() gives it: 300 by 450. Which of the eight layouts and which inks follow from its number. */
function cinema_poster(array $pic): string
{
    $id = (int)$pic['id'];
    $r = art_random($id * 31 + 11);
    [$paper, $mid, $dark, $loud] = MCC_CINEMA_INKS[$r(0, count(MCC_CINEMA_INKS) - 1)];
    $house = (int)$pic['house'] === 1;
    $bad = $pic['genre'] === 'boss';
    $kind = [...($bad ? [7] : []), $id % 8][0];
    // somebody at full length: as they look on their profile, a made-up person for a classic, and only a shape for a stranger
    $fig = function (int $n, float $x, float $y, float $h, bool $left = false, string $flat = '') use ($pic, $id, $house): string {
        $c = $pic['cast'][$n] ?? null;
        $w = round($h * .625, 1);
        $src = $c !== null && $c['id'] > 0 ? str_replace('k=face', 'k=figure&amp;bare=1', art_face_url($c['id'])) : 'art.php?k=figure&amp;bare=1&amp;id=' . (900000000 + $id * 7 + $n);
        $shape = $flat !== '' || (!$house && ($c['id'] ?? 0) === 0);
        return "<image href='{$src}' x='" . ($left ? -$x - $w : $x) . "' y='{$y}' width='{$w}' height='{$h}'" . ($left ? " transform='scale(-1 1)'" : '') . ($shape ? " class='" . ($flat === 'pale' ? 'pale' : 'shape') . "'" : '') . '/>';
    };
    $n = array_keys($pic['cast']);
    $a = $n[0] ?? 0;
    $b = $n[1] ?? null;
    $names = implode(' and ', array_map(fn (array $c): string => preg_match('/^(A|The|Somebody) /', $c['name']) ? lcfirst($c['name']) : $c['name'], array_slice($pic['cast'], 0, 2)));
    $names = ($pic['cast'][$a]['id'] ?? 0) > 0 ? $names : ucfirst($names);
    $size = (int)min(17, 620 / max(24, mb_strlen($names)));
    $with = fn (string $fill, int $y = 432, int $x = 150, string $at = 'middle'): string => "<text x='{$x}' y='{$y}' font-size='{$size}' text-anchor='{$at}' fill='{$fill}' class='with'>" . replay_html($names) . '</text>';
    $sheet = fn (string $c): string => "<path d='M0 0H300V450H0z' fill='{$c}'/>";
    $light = fn (string $c): bool => array_sum(sscanf($c, '#%02x%02x%02x')) > 420;
    $on = fn (string $c): string => $light($c) ? $dark : '#F6EDD6';
    switch ($kind) {
        case 0:                                                  // rays, and somebody in the middle of them
            $rays = '';
            for ($i = 0; $i < 18; $i += 2) {
                $rays .= 'M150 300L' . round(150 + 520 * cos($i * M_PI / 9)) . ' ' . round(300 + 520 * sin($i * M_PI / 9)) . 'L' . round(150 + 520 * cos(($i + 1) * M_PI / 9)) . ' ' . round(300 + 520 * sin(($i + 1) * M_PI / 9)) . 'z';
            }
            [$t] = cinema_title(cinema_type($pic['title'], 268, 70, 3, 118), 150, 12, $on($paper));
            $o = $sheet($paper) . "<path d='{$rays}' fill='{$mid}'/><circle cx='150' cy='300' r='104' fill='{$loud}'/>" . $fig($a, 26, 128, 396) . "<path d='M0 404H300V450H0z' fill='{$dark}'/>{$t}" . $with('#F6EDD6');
            break;
        case 1:                                                  // one face, too close
            $o = $sheet($mid) . "<path d='M0 0H300L0 330z' fill='{$paper}'/>" . $fig($a, -62, 20, 760) . "<path d='M0 338L300 296V450H0z' fill='{$dark}'/>";
            [$t] = cinema_title(cinema_type($pic['title'], 270, 58, 2, 82), 16, 332, $light($loud) ? $loud : '#F6EDD6', 'start');
            $o .= "<g transform='rotate(-8 16 340)'>{$t}</g>" . $with('#F6EDD6', 438, 16, 'start');
            break;
        case 2:                                                  // two people, and a line between them
            $o = $sheet($paper) . "<path d='M300 0V450H60L240 0z' fill='{$loud}'/>" . $fig($a, -36, 34, 430) . ($b !== null ? $fig($b, 116, 66, 400, true) : $fig($a, 116, 66, 400, true, 'shape'));
            [$t] = cinema_title(cinema_type($pic['title'], 262, 60, 2, 104), 150, 296, '#F6EDD6');
            $o .= "<path d='M0 290L300 278V450H0z' fill='{$dark}'/>{$t}" . $with('#F6EDD6');
            break;
        case 3:                                                  // a door with a light behind it
            $o = $sheet($dark) . "<path d='M96 74H204V312H96z' fill='{$loud}'/><path d='M96 312H204L300 450H0z' fill='{$loud}' opacity='.42'/><path d='M96 74L70 60V322L96 312z' fill='{$mid}'/>" . $fig($a, 82, 104, 218, false, 'shape') . "<path d='M120 312h60l64 138H44z' fill='{$dark}' opacity='.75'/>";
            [$t] = cinema_title(cinema_type($pic['title'], 270, 58, 3, 118), 150, 322, '#F6EDD6');
            $o .= $t . $with($light($loud) ? $loud : '#F6EDD6', 40);
            break;
        case 4:                                                  // the same person, going away
            $o = $sheet($loud) . "<path d='M0 450V250L300 90V450z' fill='{$mid}'/>" . $fig($a, 120, -6, 300, false, 'pale') . $fig($a, 66, 40, 350, false, 'pale') . $fig($a, -30, 92, 430);
            [$t] = cinema_title(cinema_type($pic['title'], 190, 62, 4, 180), 288, 226, $on($mid), 'end');
            $o .= $t . "<path d='M0 412H300V450H0z' fill='{$dark}'/>" . $with('#F6EDD6', 437);
            break;
        case 5:                                                  // a moon and a town under it
            [$d, $win] = cinema_houses($r, 450, 60, 170, 50, 30, 62);
            $o = $sheet($paper) . "<circle cx='150' cy='246' r='112' fill='{$loud}'/><path d='{$d}' fill='{$mid}'/><path d='{$win}' fill='{$paper}'/>" . $fig($a, 48, 150, 326) . "<path d='M0 398H300V450H0z' fill='{$dark}'/>";
            [$t] = cinema_title(cinema_type($pic['title'], 270, 64, 2, 112), 150, 8, $on($paper));
            $o .= $t . $with('#F6EDD6', 431);
            break;
        case 6:                                                  // a printer's bill: all type, and one small oval
            [$t, $end] = cinema_title(cinema_type($pic['title'], 256, 82, 4, 210), 150, 48, array_sum(sscanf($loud, '#%02x%02x%02x')) > 330 ? '#8E1F19' : $loud);
            $ry = min(112, (394 - $end) >> 1);
            $rx = (int)($ry * .82);
            $cy = ($end + 400) >> 1;
            $o = $sheet('#EADFC3') . "<path d='M10 10H290V440H10z' fill='none' stroke='#1B1614' stroke-width='5'/><path d='M18 18H282V432H18z' fill='none' stroke='#1B1614' stroke-width='1.5'/><text x='150' y='44' font-size='16' text-anchor='middle' fill='#1B1614'>For one week only</text>{$t}"
                . "<clipPath id='ov{$id}'><ellipse cx='150' cy='{$cy}' rx='{$rx}' ry='{$ry}'/></clipPath><ellipse cx='150' cy='{$cy}' rx='" . ($rx + 4) . "' ry='" . ($ry + 4) . "' fill='#1B1614'/><ellipse cx='150' cy='{$cy}' rx='{$rx}' ry='{$ry}' fill='{$mid}'/><g clip-path='url(#ov{$id})'>" . $fig($a, 150 - 2.27 * $ry, $cy - 1.27 * $ry, 7.27 * $ry) . '</g>' . $with('#1B1614', 418);
            break;
        default:                                                 // a still from the picture, in two inks
            $f = $pic['frames'][$bad ? 1 : count($pic['frames']) - 1 - $id % 3];
            $o = $sheet($dark) . "<svg x='0' y='0' width='300' height='300' viewBox='100 0 600 600' preserveAspectRatio='xMidYMid slice'><g class='still'>" . cinema_scene($f, $pic['cast'], $id) . "</g><path d='M0 0H800V600H0z' fill='{$mid}' class='wash'/></svg><path d='M0 300L300 272V450H0z' fill='{$paper}'/>";
            [$t] = cinema_title(cinema_type($pic['title'], 268, 64, 2, 106), 150, 300, $on($paper));
            $o .= $t . $with($on($paper));
    }
    return "<svg class='poster' viewBox='0 0 300 450' role='img' aria-label='Poster: " . replay_html($pic['title']) . "'>{$o}</svg>";
}

/** The front of the house: 1200 by 540, standing on its pavement. What is written on it is put there by the page. */
function cinema_front(): string
{
    $fins = $doors = $queue = '';
    for ($i = 0; $i < 7; $i++) {
        $h = [380, 420, 460, 500, 460, 420, 380][$i];
        $x = 390 + $i * 60;
        $fins .= "<path d='M{$x} 520V" . (520 - $h) . "h60V520z' fill='" . ($i % 2 ? '#31262B' : '#3A2D33') . "'/><path d='M" . ($x + 26) . ' ' . (530 - $h) . "h8V520h-8z' fill='#E3B53A'/>";
    }
    for ($i = 0; $i < 6; $i++) {
        $x = 434 + $i * 56;
        $doors .= "<path d='M{$x} 520V438h50v82z' fill='#F0B95A'/><path d='M" . ($x + 6) . ' 520v-34h38v34z' . "' fill='#B9762A'/><path d='M" . ($x + ($i % 2 ? 6 : 38)) . " 474h6v18h-6z' fill='#3A1613'/>";
    }
    foreach ([[372, 0], [404, 1], [338, 1], [800, 0], [846, 1]] as [$x, $hat]) {
        $queue .= "<circle cx='{$x}' cy='462' r='9'/><path d='M" . ($x - 15) . " 520q-2-46 15-46t15 46z'/>" . ($hat ? "<path d='M" . ($x - 15) . " 459h30l-6-4-2-10h-14l-2 10z'/>" : '');
    }
    [$d, $win] = cinema_houses(art_random(41), 520, 90, 290, 34, 70, 120);
    [$d2, $win2] = cinema_houses(art_random(97), 520, 90, 280, 34, 70, 120);
    return "<svg class='facade' viewBox='0 0 1200 540' aria-hidden='true'><path d='M0 0H1200V540H0z' fill='#0D0E14'/><path d='M0 260H1200V540H0z' fill='#1A1720'/><path d='M600 480L220 0h130zM600 480L850 0h130z' fill='#F2CF6B' opacity='.09'/><g transform='translate(-560 0)'><path d='{$d}' fill='#111218'/><path d='{$win}' fill='#7A6432'/></g><g transform='translate(950 0)'><path d='{$d2}' fill='#111218'/><path d='{$win2}' fill='#7A6432'/></g>"
        . "<path d='M240 520V230h150v290zM810 520V230h150v290z' fill='#2A2126'/><path d='M262 270h36v130h-36zM310 270h36v130h-36zM854 270h36v130h-36zM902 270h36v130h-36z' fill='#C98F2E'/><path d='M262 312h84M262 356h84M854 312h84M854 356h84' stroke='#2A2126' stroke-width='6'/><path d='M230 220h160v14H230zM810 220h160v14H810z' fill='#4A3A41'/>{$fins}<path d='M420 520V430h360v90z' fill='#3A1613'/>{$doors}<path d='M0 520H1200V540H0z' fill='#2B2830'/><path d='M420 520h360l60 20H360z' fill='#8E1F19'/><g fill='#07070A'>{$queue}</g></svg>";
}

/** The brass usher, 60 by 100: a small man with a lamp. */
function cinema_usher(int $size = 60): string
{
    return "<svg class='usher' viewBox='0 0 60 100' width='" . $size . "' height='" . (int)round($size * 100 / 60) . "' aria-hidden='true'><path d='M10 90h40l4 10H6zM16 82h28v8H16z' fill='#4A3A1A'/><path d='M22 82l2-26h5v26zM31 82V56h5l3 26z' fill='#B98A22'/><path d='M20 30h20l2 28H18z' fill='#E3B53A'/><path d='M31 30h9l2 28H31z' fill='#B98A22'/><path d='M26 34h2v3h-2zM26 41h2v3h-2zM26 48h2v3h-2zM33 34h2v3h-2zM33 41h2v3h-2zM33 48h2v3h-2z' fill='#4A3A1A'/><circle cx='30' cy='21' r='8' fill='#F2CF6B'/><path d='M21 17V9h18v8q-9-4-18 0z' fill='#B98A22'/><path d='M21 14h18v3H21z' fill='#4A3A1A'/>"
        . "<path d='M39 32l12-8 3 4-13 12z' fill='#E3B53A'/><path d='M49 12h8v12h-8z' fill='#FFF6D8'/><path d='M48 9h10v4H48zM48 23h10v3H48z' fill='#4A3A1A'/><path d='M20 32l-7 20 5 2 6-18z' fill='#B98A22'/></svg>";
}
