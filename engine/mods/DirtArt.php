<?php
declare(strict_types=1);

/**
 * LMCodes: photographs nobody posed for. A print is the person as they are drawn everywhere else (engine/Figure.php, or
 * souls_face() for a character), put in a place, with the thing they would rather not be seen with, then taken through
 * a cheap lens: no colour, and out of focus by as much as the photographer was afraid.
 */

/** What is in the picture beside them, on the figure's own 400 by 640. */
function dirt_prop(string $what): string
{
    $k = '#17120F';
    return match ($what) {
        'bag' => "<path d='M60 380h112l14 118H46z' fill='#6B4A30'/><path d='M86 382q0-34 30-34t30 34' stroke='#2A1C12' stroke-width='9' fill='none'/><path d='M46 420h140v10H46z' fill='#2A1C12'/><path d='M84 372l18-16 10 14 16-18 12 20z' fill='#EDE3C8'/>",
        'sack' => "<path d='M-10 120h118v440H-10z' fill='#33271F'/><path d='M-10 104h126v18H-10zM100 122h8v440h-8z' fill='{$k}'/><path d='M14 172h62v84H14z' fill='#FFE9AE'/><path d='M42 172h6v84h-6zM14 210h62v6H14z' fill='#33271F'/><path d='M-10 292h110v7H-10zM-10 310h110v7H-10z' fill='#B8934E'/><path d='M116 330v150M132 330v150M116 366h16M116 402h16M116 438h16' stroke='#8A8478' stroke-width='5' fill='none'/><circle cx='88' cy='350' r='11' fill='#FFE9AE'/><path d='M80 334h16v5H80z' fill='{$k}'/>"
            . "<path d='M62 470q-8-66 34-86l-10-22q28 10 56 0l-10 22q44 20 36 86z' fill='#B9A98A'/><path d='M92 380h44v8H92z' fill='#5B4226'/><path d='M80 418q34 10 72-2M76 444q40 10 80-2' stroke='#8D7C5E' stroke-width='4' fill='none'/><circle cx='116' cy='424' r='15' fill='#7A2620'/><path d='M108 424h16M116 416v16' stroke='#E8D9B8' stroke-width='4'/>",
        'press' => "<path d='M10 350h170v22H10zM24 372h20v170H24zM146 372h20v170h-20zM30 430h130v18H30z' fill='#3A4852'/><path d='M40 420h110v10H40z' fill='#F0E6CE'/><circle cx='95' cy='300' r='56' fill='none' stroke='#A98A4A' stroke-width='11'/><path d='M95 244v112M39 300h112' stroke='#A98A4A' stroke-width='8'/><path d='M84 300h22v60H84z' fill='#4A5A65'/>",
        'envelope' => "<path d='M96 300l92-26 14 50-92 26z' fill='#F4ECD8'/><path d='M96 300l58 14 34-40' stroke='{$k}' stroke-width='4' fill='none'/>",
        'horse' => "<path d='M-10 540V350q0-60 46-84l22-54 14 36 26-26-2 44q34 30 40 96l-26 22-34-22-10 34q22 90 14 194z' fill='#4A3324'/><path d='M58 214q-40 40-58 130l-12-6 8-96z' fill='{$k}'/><circle cx='88' cy='300' r='6' fill='{$k}'/><path d='M124 352q8 4 12-2' stroke='{$k}' stroke-width='4' fill='none'/><path d='M70 268h48M96 266l22 96' stroke='#C9A24B' stroke-width='5' fill='none'/>",
        'crate' => "<path d='M34 380h150v124H34z' fill='#7A5A36'/><path d='M34 380h150v16H34zM34 488h150v16H34zM34 380h16v124H34zM168 380h16v124h-16z' fill='#5B4226'/><path d='M50 396l118 92' stroke='#5B4226' stroke-width='14'/>",
        'barrel' => "<path d='M34 400h128q18 60 0 132H34q-18-72 0-132z' fill='#6E4526'/><path d='M27 432h142v10H27zM27 492h142v10H27z' fill='#26282C'/><ellipse cx='98' cy='400' rx='64' ry='14' fill='#4B2D18'/>",
        'ledger' => "<path d='M0 470h400v30H0z' fill='#3C2C16'/><path d='M40 446l70-14 70 14v24l-70-12-70 12zM230 446l64-14 66 14v24l-66-12-64 12z' fill='#F0E6CE'/><path d='M54 452l48-9M54 460l48-9M244 452l42-9M244 460l42-9M306 443l42 9M306 451l42 9' stroke='#6B6250' stroke-width='3'/>",
        'note' => "<path d='M70 270l112-34 16 54-112 34z' fill='#EADFC4'/><path d='M80 274l96-29 10 34-96 29z' fill='none' stroke='#8C6A88' stroke-width='4'/><circle cx='133' cy='277' r='14' fill='#8C6A88'/>",
        'lamp' => "<path d='M330 90h20v470h-20z' fill='{$k}'/><path d='M316 90l12-40h24l12 40z' fill='#FFE9AE'/><path d='M-6 200q60-20 90 30v330H-6z' fill='{$k}'/><path d='M4 188q30-30 62 0l-4 16H8z' fill='{$k}'/><path d='M30 196h12v10H30z' fill='#D9D2C2'/>",
        'car' => "<path d='M-20 420q30-90 110-90h60q50 6 70 90l60 14v90H-20z' fill='#26313A'/><path d='M20 414q20-60 70-60h20v60zM124 354h26q34 8 46 60h-72z' fill='#90A0A8'/><circle cx='50' cy='528' r='36' fill='{$k}'/><circle cx='210' cy='528' r='36' fill='{$k}'/><circle cx='50' cy='528' r='14' fill='#8A8478'/><circle cx='210' cy='528' r='14' fill='#8A8478'/><path d='M258 448h20v18h-20z' fill='#FFE9AE'/>",
        default => '',
    };
}

/** What the lens saw, without a frame, as a nested picture for viewBox 0 0 300 340. $soft is how far out of focus. */
function dirt_shot(array $d, float $soft, string $u): string
{
    static $places = ['alley', 'harbour', 'station', 'rain', 'bar', 'parlour', 'office', 'snow'];
    if ($d['deed'] === 'soul') {
        $look = souls_look($d['who']);
        $face = str_replace($look['bg'] ?? "\0", '', souls_face($d['who'], 96));
        $face = preg_replace('/<svg [^>]*>/', "<svg x='20' y='150' width='360' height='360' viewBox='0 0 96 96'>", $face, 1);
        $in = fig_place($places[crc32($d['who'] . $d['ref']) % 8]) . $face;
    } else {
        [, , $place, $pose, $prop] = DIRT_DEEDS[$d['deed']];
        $id = $d['target'] > 0 ? $d['target'] : dirt_folk($d['who']);
        $poses = ['walk', 'hip', 'lean', 'brim', 'easy', 'behind'];
        $svg = figure_svg(look_of($id), $pose !== '' ? $pose : $poses[$d['ref'] % 6], $place !== '' ? $place : $places[($id + $d['ref']) % 8]);
        $in = preg_replace(['/^<svg [^>]*>/', '/<\/svg>$/'], '', $svg) . dirt_prop($prop);
    }
    $tone = ($d['seed'] ?? 1) % 3 === 0 ? '.42 .5 .16 0 .05 .34 .42 .13 0 .03 .22 .3 .09 0 .01 0 0 0 1 0' : '.32 .52 .16 0 .02 .32 .52 .16 0 .01 .32 .52 .16 0 0 0 0 0 1 0';
    return "<defs><filter id='{$u}' color-interpolation-filters='sRGB' x='0' y='0' width='1' height='1'><feColorMatrix values='{$tone}'/>" . ($soft > 0 ? "<feGaussianBlur stdDeviation='{$soft}'/>" : '') . '</filter></defs>'
        . "<g filter='url(#{$u})'><svg width='300' height='340' viewBox='20 56 360 408' preserveAspectRatio='xMidYMid slice'>{$in}</svg></g>";
}

/** A print: 300 by 340 of picture in a white border. $d is a row of v4_dirt, with looks_prime() called for whoever is in it. */
function dirt_print(array $d, string $say = ''): string
{
    $u = 'dp' . ($GLOBALS['mcc_dirt_drawn'] = ($GLOBALS['mcc_dirt_drawn'] ?? 0) + 1);
    $soft = [1 => 5.5, 2 => 1.4, 3 => 0][$d['sharp']];
    $s = $d['seed'] ?? 1;
    $scratch = "<path d='M" . (40 + $s % 200) . ' 0l' . ($s % 23 - 11) . " 340' stroke='#fff' stroke-width='.8' opacity='.35'/><path d='M0 " . (60 + $s % 210) . 'h' . (40 + $s % 90) . "' stroke='#fff' stroke-width='.7' opacity='.4'/>";
    return "<svg class='print' viewBox='0 0 324 372'" . ($say === '' ? " aria-hidden='true'" : " role='img' aria-label='" . e($say) . "'") . "><rect width='324' height='372' fill='#EDE8DC'/><svg x='12' y='12' width='300' height='340' viewBox='0 0 300 340'>" . dirt_shot($d, $soft, $u) . $scratch . '</svg></svg>';
}

/** Through the finder of the camera, on the lookout. */
function dirt_finder(array $w): string
{
    $soft = [1 => 7, 2 => 2.2, 3 => 0][$w['step']];
    $zoom = [1 => '-10 -6 320 352', 2 => '18 8 262 288', 3 => '48 12 204 224'][$w['step']];
    return "<svg class='finder' viewBox='0 0 400 440' aria-hidden='true'><rect width='400' height='440' fill='#0A0708'/><svg x='0' y='0' width='400' height='440' viewBox='{$zoom}' preserveAspectRatio='xMidYMid slice'>" . dirt_shot($w + ['seed' => 1], $soft, 'finder') . '</svg>'
        . "<path d='M0 0h400v440H0zM26 26h348v388H26z' fill='#0A0708' fill-rule='evenodd' opacity='.85'/><path d='M42 82V42h40M358 82V42h-40M42 358v40h40M358 358v40h-40' stroke='#F1EDE2' stroke-width='3' fill='none'/><circle cx='200' cy='220' r='30' fill='none' stroke='#F1EDE2' stroke-width='1.500' opacity='.8'/><path d='M200 180v22M200 238v22M160 220h22M218 220h22' stroke='#F1EDE2' stroke-width='1.500' opacity='.8'/></svg>";
}

/** The room, by the red lamp: a shelf of bottles, a sink, an enlarger, and the line across it all. */
function dirt_room(): string
{
    $o = "<path d='M0 0h900v420H0z' fill='#1A0608'/><path d='M450-40L-60 420h1020z' fill='#2C090C'/><path d='M450-20L170 420h560z' fill='#420D10'/>";
    $o .= "<path d='M440 0h20v26h-20z' fill='#0B0304'/><path d='M414 26h72l14 34H400z' fill='#0B0304'/><path d='M408 60h84q-6 24-42 24t-42-24z' fill='#FF4A38'/>";
    $o .= "<path d='M0 330h900v90H0z' fill='#100405'/><path d='M0 326h900v8H0z' fill='#5E1719'/>";
    foreach ([[36, 262, 26, '#5E1719'], [70, 246, 22, '#3A0E11'], [98, 270, 30, '#7A2022'], [136, 254, 20, '#4A1214'], [690, 268, 28, '#7A2022'], [726, 250, 20, '#3A0E11']] as [$x, $y, $w, $c]) {
        $o .= "<path d='M{$x} {$y}h{$w}v" . (326 - $y) . "h-{$w}z' fill='{$c}'/><path d='M" . ($x + $w * .3) . ' ' . ($y - 14) . 'h' . ($w * .4) . "v14h-" . ($w * .4) . "z' fill='#0B0304'/><path d='M{$x} " . ($y + 18) . "h{$w}v18h-{$w}z' fill='#C98F7A' opacity='.5'/>";
    }
    $o .= "<path d='M780 326v-190h12v190zM740 316h110v10H740z' fill='#0B0304'/><path d='M744 150h78l-14 54h-50z' fill='#3A0E11'/><path d='M752 126h62v26h-62z' fill='#0B0304'/><path d='M762 204h42l24 112h-90z' fill='#7A2022' opacity='.45'/>";
    $o .= "<path d='M240 312h150l-8 20H248zM430 312h150l-8 20H438z' fill='#7A2022'/><path d='M246 312h138v5H246zM436 312h138v5H436z' fill='#D9746A'/>";
    return "<svg class='room' viewBox='0 0 900 420' preserveAspectRatio='xMidYMax slice' aria-hidden='true'>{$o}</svg>";
}

/** A frame of the film: one of DIRT_SPOTS, empty. */
function dirt_frame(string $spot): string
{
    [$place, $more] = ['quay' => ['harbour', ''], 'lane' => ['alley', "<path d='M20 470h120v60H20z' fill='#C98F3D'/><path d='M20 496h120v6H20zM76 470h6v60h-6z' fill='#0D0B0C'/>"], 'rail' => ['snow', dirt_prop('horse')], 'steps' => ['rain', "<path d='M150 560V300h200v260z' fill='#0B1016'/><path d='M140 300l110-60 110 60z' fill='#0B1016'/><path d='M236 420h40v140h-40z' fill='#E9C66A'/><path d='M176 340h26v40h-26zM298 340h26v40h-26z' fill='#5C88B0'/><path d='M130 560h240v14H130zM110 574h280v16H110z' fill='#22303C'/>"],
        'cafe' => ['bar', "<path d='M0 60h400v24H0zM196 60h10v520h-10z' fill='#0D0708'/><path d='M60 470h110v10H60zM108 480h12v90h-12z' fill='#E6DFD0'/><path d='M96 446h34v24H96z' fill='#F4ECD8'/><path d='M100 436q6-10 0-20M114 436q6-10 0-20' stroke='#F4ECD8' stroke-width='3' fill='none'/>"]][$spot];
    return "<svg viewBox='0 240 400 330' preserveAspectRatio='xMidYMid slice' aria-hidden='true'>" . fig_place($place) . $more . '</svg>';
}
