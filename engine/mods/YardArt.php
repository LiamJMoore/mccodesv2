<?php
declare(strict_types=1);

/** LMCodes: pictures of Blackmoor: its people, its four places, a player's cell, and the way over the wall. Colours are in css/page/inside.css and breakout.css. */

/** The address of somebody's portrait: art.php draws it once and a browser keeps it. */
function yard_face(string $who, int $size = 48, bool $named = false): string
{
    $p = yard_person($who);
    $code = person_encode(person_clean($p['look']));
    return "<img class='face' src='art.php?k=try&amp;c={$code}&amp;v=" . MCC_PERSON_ART . "' width='{$size}' height='{$size}' alt='" . ($named ? e($p['name']) : '') . "' loading='lazy' />";
}

/** One of the four places, empty. */
function yard_place_art(string $place): string
{
    $in = match ($place) {
        // the yard: walls on three sides, the tower, a football that has seen better days, and the hatch
        'yard' => "<path class='a' d='M0 0h400v96H0z'/><path class='b' d='M0 34h400v62H0z'/><path class='l' d='M0 34h400M0 55h400M0 76h400M30 34v21M90 34v21M150 34v21M210 34v21M270 34v21M330 34v21M390 34v21M60 55v21M120 55v21M180 55v21M240 55v21M300 55v21M360 55v21M30 76v20M90 76v20M150 76v20M210 76v20M270 76v20M330 76v20'/><path class='wire' d='M0 28c6-12 14-12 20 0s14 12 20 0 14-12 20 0 14 12 20 0 14-12 20 0 14 12 20 0 14-12 20 0 14 12 20 0 14-12 20 0 14 12 20 0 14-12 20 0 14 12 20 0 14-12 20 0 14 12 20 0 14-12 20 0 14 12 20 0 14-12 20 0 14 12 20 0 14-12 20 0 14 12 20 0'/><path class='c' d='M0 96h400v84H0z'/><path class='chalk' d='M40 180l34-70h250l34 70M200 110v70'/><path class='d' d='M306 60h56v36h-56z'/><path class='g' d='M312 66h44v18h-44z'/><path class='e' d='M302 84h64v5h-64z'/><circle class='e' cx='116' cy='142' r='8'/><path class='l' d='M110 138l6 4 6-4M116 142v7'/>",
        // the laundry: three mangles, a line of shirts, steam
        'laundry' => "<path class='b' d='M0 0h400v128H0z'/><path class='c' d='M0 128h400v52H0z'/><path class='l' d='M0 24c130 16 270 16 400 0'/><path class='p' d='M40 29l14-3 8 6 8-5 14 4-4 16-8-2v30H52V45l-8 2zM150 36l14-3 8 6 8-5 14 4-4 16-8-2v30h-20V52l-8 2zM264 36l14-3 8 6 8-5 14 4-4 16-8-2v30h-20V52l-8 2z'/><g class='d'><path d='M20 92h92v52H20zM154 92h92v52h-92zM288 92h92v52h-92z'/></g><g class='e'><path d='M14 84h104v8H14zM148 84h104v8H148zM282 84h104v8H282zM28 112h76v8H28zM162 112h76v8h-76zM296 112h76v8h-76z'/></g><g class='wheel'><circle cx='112' cy='116' r='14'/><circle cx='246' cy='116' r='14'/><circle cx='380' cy='116' r='14'/></g><path class='steam' d='M60 82c-10-12 10-18 0-32M200 82c-10-12 10-18 0-32M334 82c-10-12 10-18 0-32'/>",
        // the library: one good window and four hundred books with the last page gone
        'library' => "<path class='b' d='M0 0h400v136H0z'/><path class='c' d='M0 136h400v44H0z'/><path class='beam' d='M176 20h48l70 160H106z'/><path class='g' d='M176 14h48v62h-48z'/><path class='bars' d='M188 14v62M200 14v62M212 14v62M176 44h48'/><path class='d' d='M14 8h138v128H14zM248 8h138v128H248z'/><path class='books' d='M20 40V18M27 40V14M33 40V20M40 40V15M46 40V18M56 40V13M63 40V20M71 40V16M88 40l8-22M104 40V15M111 40V19M118 40V13M130 40V17M140 40V20M22 80V56M30 80V60M37 80V54M52 80V58M59 80V55M66 80V61M74 80V56M98 80V59M105 80V54M112 80V60M126 80l7-22M20 122V100M28 122V96M36 122V103M58 122V98M65 122V101M80 122V96M87 122V104M94 122V99M120 122V97M128 122V102M138 122V98M256 40V15M263 40V20M270 40V14M284 40V18M291 40V14M298 40V20M318 40V16M326 40l8-23M346 40V14M353 40V19M360 40V16M374 40V20M255 80V57M262 80V61M270 80V55M290 80V59M297 80V54M304 80V60M322 80V56M330 80V60M350 80V55M358 80V59M372 80V56M256 122V99M264 122V96M282 122V102M290 122V97M310 122V100M318 122V96M326 122V103M346 122V98M354 122V101M376 122V97'/><path class='shelf' d='M14 42h138M14 82h138M14 124h138M248 42h138M248 82h138M248 124h138'/><path class='e' d='M150 142h100v7H150zM160 149h6v24h-6zM234 149h6v24h-6z'/>",
        // the exercise pen: a cage of bars going round, and the ring worn by walking
        'pen' => "<path class='a' d='M0 0h400v110H0z'/><circle class='moon' cx='324' cy='30' r='13'/><path class='far' d='M0 110V74h40V58h30v24h56V66h22v44zM236 110V78h50V64h34v20h80v26z'/><path class='c' d='M0 104h400v76H0z'/><ellipse class='ring' cx='200' cy='146' rx='150' ry='24'/><path class='pen' d='M20 14v98M52 10v98M84 8v98M116 6v98M148 5v98M180 4v98M212 4v98M244 5v98M276 6v98M308 8v98M340 10v98M372 14v98'/><path class='rail' d='M0 16C130 0 270 0 400 16M0 62c130-12 270-12 400 0M0 112c130-12 270-12 400 0'/><path class='e' d='M168 126h64v5h-64zM174 131h5v13h-5zM221 131h5v13h-5z'/>",
        default => '',
    };
    return "<svg class='place' viewBox='0 0 400 180' preserveAspectRatio='xMidYMid slice' aria-hidden='true' focusable='false'>{$in}</svg>";
}

/** What each keepsake looks like, about 40 wide and standing on 0. */
function yard_keep_art(string $what): string
{
    return match ($what) {
        'halfpenny' => "<path class='wood' d='M0-22h40V0H0z'/><path class='ink' d='M2-20h9v9H2zM20-20h9v9h-9zM11-11h9v9h-9zM29-11h9v9h-9z'/>",
        'vetch' => "<path class='red' d='M10-14h20l-3 14H13z'/><path class='green' d='M20-14c-2-14-14-14-16-22 12 0 16 8 16 16 0-12 6-18 16-20 0 12-10 14-16 26z'/>",
        'marlow' => "<path class='paper' d='M0-26l13 4 13-4 13 4V0L26-4 13 0 0-4z'/><path class='pen1' d='M5-8c8-14 14 4 28-12M30-20l5 3-4 4'/>",
        'gussie' => '',
        'tick' => "<path class='paper' d='M3-24h30V0H3z'/><path class='pen1' d='M8-18h18M8-13h12M8-8h16'/><circle class='ink' cx='26' cy='-11' r='3'/>",
        'deacon' => "<path class='red' d='M4-28h28V0H4z'/><path class='gold' d='M16-23h4v6h5v4h-5v8h-4v-8h-5v-4h5z'/>",
        'fisk' => "<path class='slate' d='M6-30l22-2 4 31L4 0z'/><circle class='ink' cx='17' cy='-26' r='2'/>",
        'pellet' => "<path class='paper' d='M8-20h24V0l-4-3-4 3-4-3-4 3-4-3-4 3z'/><path class='pen1' d='M12-15h15M12-10h9'/>",
        'ferrule' => "<path class='wood' d='M2-28h36V0H2z'/><path class='paper' d='M6-24h28v20H6z'/><circle class='gold' cx='28' cy='-9' r='4'/><path class='pen1' d='M10-19h18M10-15h12'/>",
        'oddy' => "<path class='red' d='M8-30h9v20l11 4c5 2 4 6 0 6H13c-4 0-5-3-5-6z'/><path class='gold' d='M8-30h9v5H8z'/>",
        'prewett' => "<circle class='steel' cx='14' cy='-9' r='9'/><path class='steel' d='M14-18h22v8H20z'/><circle class='ink' cx='14' cy='-9' r='3'/>",
        'colley' => "<circle class='ring1' cx='9' cy='-10' r='7'/><path class='key1' d='M16-10h20M30-10v7M35-10v6'/>",
        default => '',
    };
}

/** A player's cell with everything in it that is theirs. $scratches is how many times they have been here. */
function yard_cell_art(array $y, int $scratches): string
{
    $c = $y['cell'];
    $marks = '';
    for ($i = 0, $n = min(40, $scratches); $i < $n; $i++) {
        $x = 598 + intdiv($i, 5) % 4 * 34 + $i % 5 * 5;
        $t = 118 + intdiv($i, 20) * 24;
        $marks .= $i % 5 === 4 ? 'M' . ($x - 23) . ' ' . ($t + 14) . 'l22-11' : "M{$x} {$t}v15";
    }
    $poster = match ($c['poster'] ?? '') {
        'sea' => "<path class='sea0' d='M0 0h84v110H0z'/><path class='sea1' d='M0 58h84v52H0z'/><path class='sail' d='M44 26v34M46 28l18 26H46zM42 34L28 54h14zM24 60h40l-6 9H31z'/><path class='foam' d='M6 78c6-5 10 5 16 0s10 5 16 0M40 92c6-5 10 5 16 0s10 5 16 0'/>",
        'horse' => "<path class='turf0' d='M0 0h84v110H0z'/><path class='turf1' d='M0 78h84v32H0z'/><path class='horse' d='M14 62c4-14 18-16 32-15l12-14 4-6 3 5 9 9-4 6-8-2-5 14 2 26h-4l-4-22-16-1-6 12 3 12h-4l-4-13 3-13-6-3-5 13-7 12-3-2 6-14z'/>",
        'train' => "<path class='rail0' d='M0 0h84v110H0z'/><circle class='lamp1' cx='42' cy='52' r='22'/><path class='engine' d='M18 100V44c0-34 48-34 48 0v56z'/><circle class='lamp1' cx='42' cy='50' r='9'/><path class='rails' d='M24 100l-8 10M60 100l8 10M22 82h40'/>",
        default => '',
    };
    $keeps = '';
    $at = 0;
    $shelf = isset($c['shelf']);
    foreach (array_keys($c) as $k) {
        if (!str_starts_with($k, 'k_') || $k === 'k_gussie') {
            continue;
        }
        [$x, $t] = $shelf ? [284 + $at % 4 * 48, 78 + intdiv($at, 4) * 50] : [286 + $at % 4 * 42, 244 + intdiv($at, 4) * 22];
        $keeps .= "<g transform='translate({$x} {$t})'>" . yard_keep_art(substr($k, 2)) . '</g>';
        $at++;
    }
    $photos = '';
    $n = 0;
    $scrap = (bool)array_filter(array_keys($c), fn (string $k): bool => str_starts_with($k, 'f_'));       // what the first time left them (Arrest.php), pinned over the bunk
    foreach (array_keys($c) as $k) {
        if (str_starts_with($k, 'o_') && $n < 8) {
            $photos .= "<g transform='translate(" . (590 + $n % 4 * 32) . ' ' . (34 + intdiv($n, 4) * 38) . ") rotate(" . [-4, 3, -2, 5][$n % 4] . ")'><path class='paper' d='M0 0h25v31H0z'/><path class='ink' d='M3 3h19v19H3z'/><path class='skin' d='M8 22c0-9 9-9 9 0z'/><circle class='skin' cx='12.500' cy='11' r='4'/></g>";
            $n++;
        }
    }
    $name = $y['mouse'] !== '' && $y['mouse'] !== '?' ? $y['mouse'] : '';
    $label = yard_cell_name(yard_kept($y)) . '. ' . ($c ? (count($c) === 1 ? 'One thing in it is yours' : count($c) . ' things in it are yours') : 'Nothing in it is yours yet') . ($name !== '' ? ", and {$name} lives in the corner" : '') . '.';
    return "<svg class='cell-art' viewBox='0 0 740 300' role='img' aria-label='" . e($label) . "'>
<path class='wall1' d='M0 0h740v232H0z'/><path class='floor1' d='M0 232h740v68H0z'/><path class='seam' d='M0 46h740M0 92h740M0 138h740M0 184h740M120 0v46M300 0v46M480 0v46M660 0v46M40 46v46M220 46v46M400 46v46M560 46v46M120 92v46M300 92v46M480 92v46M660 92v46M40 138v46M220 138v46M400 138v46M580 138v46M120 184v48M300 184v48M480 184v48M660 184v48M0 262h740'/>
<path class='night1' d='M196 30h62v56h-62z'/><circle class='moon' cx='240' cy='48' r='8'/><path class='bars1' d='M211 28v60M227 28v60M243 28v60M194 30h66v56h-66z'/>"
        . ($marks !== '' ? "<path class='marks1' d='{$marks}'/>" : '')
        . (isset($c['lamp']) ? "<path class='glow' d='M22 134h48l52 98H0v-60z'/>" : '')
        . "<path class='iron' d='M24 140h8v112h-8zM258 176h8v76h-8zM24 214h242v9H24z'/><path class='tick1' d='M32 196h226v20H32z'/>" . (isset($c['k_gussie']) ? "<path class='quilt' d='M92 190h168v36H92z'/><path class='patch' d='M92 190h28v18H92zM148 190h28v18h-28zM204 190h28v18h-28zM120 208h28v18h-28zM176 208h28v18h-28zM232 208h28v18h-28z'/><path class='patch2' d='M120 190h28v18h-28zM232 190h28v18h-28zM148 208h28v18h-28z'/>" : "<path class='grey' d='M100 192h160v28H100z'/>") . "<path class='pillow' d='M36 184c18-6 34-6 50 0v13H36z'/>"
        . ($poster !== '' ? "<g transform='translate(486 38)'>{$poster}</g>" : '')
        . (isset($c['brick']) ? "<path class='brick1' d='M" . ($poster !== '' ? '556 138h30v22h-30' : '500 98h44v32h-44') . "z'/>" : '')
        . ($shelf ? "<path class='plank' d='M278 78h196v6H278zM278 128h196v6H278zM278 178h196v6H278z'/>" : '') . $keeps . $photos
        . ($scrap ? "<g transform='translate(120 128) rotate(-5)'><path class='paper' d='M0 0h34v26H0z'/><path class='ink' d='M7 9h20v2H7zM7 15h13v2H7z'/><circle class='ink' cx='17' cy='3' r='2'/></g>" : '')
        . (isset($c['lamp']) ? "<path class='iron' d='M44 134h4v40h-4z'/><path class='shade' d='M22 134l10-26h28l10 26z'/>" : '')
        . (isset($c['mirror']) ? "<path class='iron' d='M700 168h4v62h-4z'/><path class='glass1' d='M688 134h28v36h-28z'/><path class='shine' d='M694 160l14-18'/>" : '')
        . "<path class='bucket' d='M640 236h44l-6 42h-32z'/><path class='rim' d='M642 238c0-24 40-24 40 0'/>"
        . (isset($c['kettle']) ? "<path class='tin' d='M560 246h40v34h-40z'/><path class='rim' d='M564 246c0-14 32-14 32 0M600 252l14-6'/><path class='steam1' d='M614 240c-6-8 6-12 0-20'/>" : '')
        . ($y['crumbs'] > 0 && $y['mouse'] === '' ? "<path class='crumb' d='M452 284h5M463 288h4M472 283h5M481 288h4'/>" : '')
        . ($y['mouse'] !== '' ? "<path class='hole1' d='M432 232v-14c0-14 24-14 24 0v14z'/><g transform='translate(462 270)'><path class='tail' d='M44 10c14 4 16-8 26-4'/><path class='mouse' d='M4 12C4-2 40-6 44 8c1 6-6 6-12 6H8z'/><circle class='ear' cx='14' cy='0' r='6'/><circle class='ink' cx='7' cy='7' r='1.600'/><path class='whisk' d='M2 10l-9-2M2 12l-9 2'/></g>" : '')
        . '</svg>';
}

/** Blackmoor by night with the way out marked: turns done well, done badly, now, and to come. $state is how each of $turns stands: good, bad, now or ''. */
function spring_art(array $turns, array $state, string $way, int $lit = 0): string
{
    $at = ['count' => [122, 118], 'lock' => [214, 118], 'landing' => [306, 118], 'yard' => [430, 214], 'wall' => [558, 126], 'road' => [686, 214]];
    $path = 'M' . match ($way) {
        'drain' => '122 118H306V270H520V214L558 126 640 214H686',
        'roof' => '122 118H214V34H346L430 214 558 126 640 214H686',
        default => '122 118H306V214H686',
    };
    $dots = '';
    foreach ($turns as $i => $t) {
        [$x, $y] = $at[$t];
        $s = $state[$i] ?? '';
        $dots .= "<g class='dot {$s}' transform='translate({$x} {$y})'><circle r='15'/><text y='6.500'>" . ($i + 1) . '</text></g>';
    }
    $lamps = '';
    for ($i = 0; $i < min(4, $lit); $i++) {
        $lamps .= "<path class='search' d='M600 40L" . (330 + $i * 70) . ' 232h' . (60 + $i * 8) . "z'/>";
    }
    return "<svg class='spring-art' viewBox='0 0 760 290' role='img' aria-label='Blackmoor at night, with " . count($turns) . " places marked on the way out'>
<path class='sky' d='M0 0h760v232H0z'/><circle class='moon' cx='700' cy='42' r='17'/><path class='far' d='M590 232v-34c40-22 110-24 170-8v42z'/>
<path class='block' d='M58 232V44h296v188z'/><path class='block' d='M50 44l12-16h288l12 16z'/><path class='stacks' d='M92 28V8h16v20zM150 28V8h16v20zM246 28V8h16v20zM304 28V8h16v20z'/><path class='inner' d='M76 66h72v74H76zM166 66h96v74h-96zM280 66h56v74h-56zM76 158h260v60H76z'/><path class='bunks' d='M84 130h40M84 104h40M84 104v32M124 104v32'/><path class='stair' d='M290 218v-12h12v-12h12v-12h12v-14'/><path class='bars1' d='M176 66v74M188 66v74M200 66v74M236 66v74M248 66v74'/>
{$lamps}<path class='ground' d='M0 232h760v58H0z'/><path class='wall' d='M544 232V112h28v120z'/><path class='wire' d='M540 110c4-10 10-10 14 0s10 10 14 0 8-10 10 0'/><path class='tower' d='M584 232V62h34v170zM576 62V34h50v28z'/><path class='g' d='M582 40h38v16h-38z'/>
<path class='car' d='M654 222v-10c0-4 4-6 8-6l8-14h32l10 14h14c6 0 8 4 8 16z'/><g class='tyre'><circle cx='672' cy='224' r='8'/><circle cx='718' cy='224' r='8'/></g>
<path class='route' d='{$path}'/>{$dots}</svg>";
}
