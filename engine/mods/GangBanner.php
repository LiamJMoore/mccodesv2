<?php
declare(strict_types=1);

/**
 * The banner over a gang's door: a picture of the city, the light it is seen in, and a motto. The president picks from what
 * there is and the game draws it, so nobody can hang up anything that is not ours. A gang that has not picked has one that
 * its number gives it.
 *
 * Kept in v4_gang: `banner` is "scene-light", `motto` is plain text (print it with text_show()), and whoever wrote the words
 * answers for them, as for the card on the door: anybody can report a motto, and staff can take it down.
 *
 * A scene is drawn 960 by 260 with what matters in the middle, because a phone shows only that. Its colours are the CSS
 * variables of the light it is in: --s1 sky, --s2 far, --s3 nearer, --s4 near, --s5 lamps, --s6 ground or water.
 */
const MCC_MOTTO_MAX = 60;
const MCC_BANNER_SCENES = ['docks' => 'The docks', 'roofs' => 'Over the roofs', 'bridge' => 'The bridge', 'rails' => 'The night train', 'street' => 'Outside the club', 'heights' => 'The house on the hill'];
const MCC_BANNER_LIGHTS = [                // [name, sky, far, nearer, near, lamps, ground]
    'night' => ['Night', '#1B2A47', '#14203A', '#0D162A', '#060A14', '#F4D27A', '#111C33'],
    'dusk' => ['Dusk', '#774A5C', '#54344A', '#33203A', '#150D1A', '#FFC46B', '#472C41'],
    'ember' => ['Fire in the sky', '#A8482A', '#77301F', '#481D16', '#1A0A08', '#FFD27A', '#5F281C'],
    'fog' => ['Fog', '#87979A', '#6D7D81', '#4A595E', '#1B2327', '#FFEFBE', '#5D6D71'],
    'storm' => ['Storm coming', '#4C5D54', '#394740', '#25302B', '#0D1311', '#E4F3C4', '#303D37'],
    'snow' => ['First snow', '#A9BBCB', '#8699AD', '#5A6E85', '#1E2936', '#FFE3A3', '#CBD7E2'],
];

/** [scene, light] of a gang's banner, from what is kept or from its number. */
function banner_read(int $gang, string $banner): array
{
    $p = explode('-', $banner);
    if (count($p) === 2 && isset(MCC_BANNER_SCENES[$p[0]], MCC_BANNER_LIGHTS[$p[1]])) {
        return $p;
    }
    $r = art_random($gang * 6007 + 5);
    return [array_keys(MCC_BANNER_SCENES)[$r(0, count(MCC_BANNER_SCENES) - 1)], array_keys(MCC_BANNER_LIGHTS)[$r(0, count(MCC_BANNER_LIGHTS) - 1)]];
}

function banner_light(string $light): string
{
    $o = '';
    foreach (array_slice(MCC_BANNER_LIGHTS[$light], 1) as $i => $c) {
        $o .= '--s' . ($i + 1) . ":{$c};";
    }
    return $o;
}

function gang_set_banner(int $gang, int $by, string $scene, string $light, string $motto): array
{
    global $db;
    return gang_act($gang, $by, 'president', function (array $g, array $people) use ($db, $gang, $by, $scene, $light, $motto) {
        if (!isset(MCC_BANNER_SCENES[$scene], MCC_BANNER_LIGHTS[$light])) {
            gang_refuse('Pick a picture and the light to see it in.');
        }
        $motto = text_clean($motto);
        if (text_length($motto) > MCC_MOTTO_MAX || strlen($motto) > 160) {
            gang_refuse('A motto is short: ' . MCC_MOTTO_MAX . ' characters at most.');
        }
        $was = $db->row('SELECT `motto`, `motto_by` FROM `v4_gang` WHERE `gang` = ? FOR UPDATE', [$gang]);
        $who = $motto === '' ? 0 : ($was !== null && $was['motto'] === $motto && (int)$was['motto_by'] > 0 ? (int)$was['motto_by'] : $by);        // whoever wrote the words answers for them
        $db->run('INSERT INTO `v4_gang` (`gang`, `banner`, `motto`, `motto_by`, `motto_at`) VALUES (?, ?, ?, ?, ?)
                  ON DUPLICATE KEY UPDATE `banner` = VALUES(`banner`), `motto` = VALUES(`motto`), `motto_by` = VALUES(`motto_by`), `motto_at` = VALUES(`motto_at`)', [$gang, "{$scene}-{$light}", $motto, $who, time()]);
        if ($motto !== (string)($was['motto'] ?? '')) {
            gang_log($gang, gang_player_link($by, $people[$by]['username']) . ($motto === '' ? ' took the motto down.' : ' put new words over the door.'));
        }
        return ['motto' => $motto];
    });
}

/** Report the motto. Null when it went, else why not. */
function banner_report(int $gang, int $by): ?string
{
    global $db;
    $m = $db->row('SELECT `h`.`motto`, `h`.`motto_by`, `g`.`gangNAME`, `g`.`gangPRESIDENT` FROM `v4_gang` AS `h` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `h`.`gang` WHERE `h`.`gang` = ?', [$gang]);
    $who = (int)(($m['motto_by'] ?? 0) ?: ($m['gangPRESIDENT'] ?? 0));
    if ($m === null || $m['motto'] === '' || $who === $by) {
        return 'There is nothing there to report.';
    }
    return talk_report('gangmotto', crc32("{$gang}:{$m['motto']}"), $by, $who, 'Motto of ' . gang_plain($m['gangNAME']) . " (gangs.php?action=view&ID={$gang}): \"{$m['motto']}\"") ? null : 'You have reported that already. Staff have it.';
}

/** Staff take a motto down. The gang is told; what it said is in the staff log. */
function banner_strike(int $gang): bool
{
    global $db;
    $m = $db->row('SELECT `h`.`motto`, `h`.`motto_by`, `g`.`gangNAME` FROM `v4_gang` AS `h` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `h`.`gang` WHERE `h`.`gang` = ?', [$gang]);
    if ($m === null || $db->exec("UPDATE `v4_gang` SET `motto` = '', `motto_by` = 0 WHERE `gang` = ? AND `motto` = ? AND `motto` <> ''", [$gang, $m['motto']]) !== 1) {
        return false;
    }
    gang_log($gang, 'Staff took down the words over the door.');
    staff_log('Took down the motto of ' . gang_plain($m['gangNAME']) . " [{$gang}], by [{$m['motto_by']}]: " . text_from_html($m['motto']));
    if ((int)$m['motto_by'] > 0) {
        event_add((int)$m['motto_by'], 'Staff took down your gang\'s motto. Keep it clean and write another.');
    }
    return true;
}

/**
 * The banner itself. $g: gangID, gangNAME, gangPREF, `banner`, `motto`, `grade`; $under is HTML for the line below the name.
 */
function gang_banner(array $g, string $under = ''): string
{
    $id = (int)$g['gangID'];
    [$scene, $light] = banner_read($id, (string)($g['banner'] ?? ''));
    [$field, $mark] = gang_colours($id);
    $name = gang_plain($g['gangNAME']);
    $tag = gang_plain($g['gangPREF']);
    $residents = ($g['charter'] ?? null) !== null;
    $motto = (string)($g['motto'] ?? '');
    return "<header class='ban' style='--f:{$field};--m:{$mark};" . banner_light($light) . "'><svg class='ban-art' viewBox='0 0 960 260' preserveAspectRatio='xMidYMax slice' aria-hidden='true'>" . banner_scene($scene) . "</svg>
<div class='ban-in'>" . gang_crest($id, $name, $tag, 96) . "<div><h3>" . text_show($residents ? resident_plain($name) : $name) . ($tag !== '' && !$residents ? " <span class='ban-tag'>" . text_show($tag) . '</span>' : '') . '</h3>' . ($motto !== '' ? "<p class='ban-motto'>" . text_show($motto) . '</p>' : '') . $under . '</div></div></header>';
}

/** The back room's form for it. Pictures and swatches are radio buttons; js/page/yourgang.js shows the choice as it is made. */
function yg_banner(array $g): string
{
    [$scene, $light] = banner_read((int)$g['gangID'], (string)$g['banner']);
    $o = "<fieldset class='yg-pick yg-scenes'><legend>Picture</legend>";
    foreach (MCC_BANNER_SCENES as $key => $label) {
        $o .= "<label title='{$label}'><input type='radio' name='scene' value='{$key}'" . ($key === $scene ? ' checked' : '') . " /><span><svg viewBox='230 0 500 260' width='125' height='65' aria-hidden='true'>" . banner_scene($key) . "</svg><small>{$label}</small></span></label>";
    }
    $o .= "</fieldset><fieldset class='yg-pick'><legend>Light</legend>";
    foreach (MCC_BANNER_LIGHTS as $key => $l) {
        $o .= "<label title='{$l[0]}'><input type='radio' name='light' value='{$key}' data-light='" . banner_light($key) . "'" . ($key === $light ? ' checked' : '') . " /><span><i class='sw' style='background:linear-gradient({$l[1]} 60%,{$l[4]} 60%)'></i><span class='vh'>{$l[0]}</span></span></label>";
    }
    return yg_form('banner', "<div class='yg-banner-now' data-banner style='" . banner_light($light) . "'>{$o}</fieldset></div><label for='run-motto'>Motto</label><input type='text' id='run-motto' name='motto' value='" . text_show((string)$g['motto']) . "' maxlength='" . MCC_MOTTO_MAX . "' placeholder='Leave it empty for none' /><button>Hang it over the door</button>", [], 'yg-banner');
}

/* ---- the pictures ---- */

function banner_scene(string $scene): string
{
    $r = art_random(crc32($scene));
    [$s1, $s2, $s3, $s4, $s5, $s6] = array_map(fn (int $n): string => "style='fill:var(--s{$n})'", range(1, 6));
    $box = fn (int $x, int $y, int $w, int $h): string => "M{$x} {$y}h{$w}v{$h}h-{$w}z";
    /** A row of buildings standing on $floor. */
    $row = function (int $from, int $to, int $floor, int $low, int $high, int $wide) use ($r, $box): string {
        $d = '';
        for ($x = $from; $x < $to; $x += $w) {
            $w = $r($wide, $wide * 2);
            $h = $r($low, $high);
            $d .= $box($x, $floor - $h, $w, $h) . ($r(0, 2) === 0 ? $box($x + intdiv($w, 3), $floor - $h - 10, intdiv($w, 4), 10) : '');
        }
        return $d;
    };
    $lit = function (int $from, int $to, int $top, int $bottom, int $n) use ($r, $box): string {
        $d = '';
        for ($i = 0; $i < $n; $i++) {
            $d .= $box($from + 12 * $r(0, max(1, intdiv($to - $from, 12))), $top + 14 * $r(0, max(1, intdiv($bottom - $top, 14))), 4, 7);
        }
        return $d;
    };
    $sky = "<path d='M0 0H960V260H0Z' {$s1}/>";
    return $sky . match ($scene) {
        'docks' => "<circle cx='600' cy='62' r='26' {$s5} opacity='.85'/><path d='" . $row(0, 960, 176, 18, 60, 26) . "' {$s2}/><path d='" . $lit(20, 940, 134, 170, 34) . "' {$s5} opacity='.55'/><path d='M0 174H960V260H0Z' {$s6}/>
<path d='M300 176L322 206H640L672 168H640L632 180H560V150H470V180H352V172H316Z' {$s4}/><path d='M486 150V112H504V150ZM520 150V112H538V150Z' {$s4}/><path d='M486 120H504V128H486ZM520 120H538V128H520Z' style='fill:var(--m,#E3B53A)'/><path d='M362 176V120M362 128L430 176M610 180V128L560 160' style='stroke:var(--s4);fill:none' stroke-width='3'/><path d='M478 158h8v6h-8zM494 158h8v6h-8zM510 158h8v6h-8zM526 158h8v6h-8zM542 158h8v6h-8z' {$s5}/>
<path d='M330 214H610M380 224H560M584 218H620M428 234H520' style='stroke:var(--s5)' stroke-width='2.500' opacity='.4'/>
<g {$s4}><path d='M700 226L722 60H734L756 226H744L738 178H718L712 226ZM720 166H736L731 90H725ZM716 60L590 34V42L716 72ZM734 60L806 74V92H792V80L734 70Z'/><path d='M174 230L192 92H202L220 230H210L206 190H188L184 230ZM190 178H204L200 118H194ZM188 92L286 66V74L190 102ZM202 92L140 104V120H152V110L202 100Z'/></g><path d='M602 42V96M596 96H608V104H596ZM280 74V120M274 120H286V127H274Z' style='stroke:var(--s4);fill:var(--s4)' stroke-width='2.500'/>
<path d='M0 228H250V218H262V228H690V218H702V228H960V260H0Z' {$s4}/>",
        'roofs' => "<circle cx='390' cy='66' r='34' {$s5} opacity='.9'/><path d='" . $row(0, 960, 260, 90, 170, 34) . "' {$s2}/><path d='" . $lit(10, 940, 118, 240, 60) . "' {$s5} opacity='.45'/><path d='" . $row(-10, 960, 260, 56, 112, 46) . "' {$s3}/><path d='" . $lit(0, 950, 170, 250, 46) . "' {$s5} opacity='.8'/>
<g {$s4}><path d='M520 214V120L560 92L600 120V214H592V186H528V214ZM526 128V178H594V128Z'/><path d='M526 122H594V180H526Z'/><path d='M526 236L534 180H542L540 236ZM594 236L586 180H578L580 236Z'/><path d='M0 236H300V222H330V236H640V210H700V226H720V236H960V260H0Z'/><path d='M660 210V176H668V210ZM682 210V166H692V210Z'/></g>
<path d='M526 136H594M526 164H594' style='stroke:var(--s3)' stroke-width='2.500'/>
<path d='M420 236C420 214 424 204 434 200C428 196 428 186 434 183L426 181C432 178 434 170 442 170S452 178 458 181L450 183C456 186 456 196 450 200C460 204 464 214 464 236Z' {$s4}/><path d='M450 193l9 3' style='stroke:var(--s4)' stroke-width='2'/><circle cx='460' cy='196' r='2.400' {$s5}/>
<path d='M120 90q8-9 15 0q8-9 15 0M176 70q6-7 12 0q6-7 12 0M720 84q7-8 14 0q7-8 14 0' style='stroke:var(--s4);fill:none' stroke-width='3'/>",
        'bridge' => "<path d='" . $row(0, 960, 190, 24, 90, 30) . "' {$s2}/><path d='" . $lit(10, 940, 110, 182, 50) . "' {$s5} opacity='.55'/><path d='M0 188H960V260H0Z' {$s6}/>
<g {$s4}><path d='M286 230V44H300V30H322V44H336V230H318V140H304V230ZM304 126H318V76Q311 62 304 76Z'/><path d='M624 230V44H638V30H660V44H674V230H656V140H642V230ZM642 126H656V76Q649 62 642 76Z'/><path d='M0 150H960V162H0ZM0 168H960V172H0Z'/><path d='M270 222H352V240H270ZM608 222H690V240H608Z'/></g>
<path d='M0 88Q170 146 311 40Q480 250 649 40Q790 146 960 88' style='stroke:var(--s4);fill:none' stroke-width='5'/><path d='M40 100V150M80 111V150M120 116V150M160 116V150M200 105V150M240 86V150M366 92V150M400 119V150M434 136V150M526 136V150M560 119V150M594 92V150M720 86V150M760 105V150M800 116V150M840 116V150M880 111V150M920 100V150' style='stroke:var(--s4)' stroke-width='2.500'/>
<g {$s5}><circle cx='311' cy='25' r='4'/><circle cx='649' cy='25' r='4'/><path d='" . implode('', array_map(fn (int $x): string => $box($x, 143, 6, 6), range(30, 930, 60))) . "'/></g>
<path d='M438 150V141L446 132H474L486 141H498V150Z' {$s4}/><path d='M498 143L560 138V150L498 148Z' {$s5} opacity='.45'/><path d='M452 140V135H461V140ZM465 140V135H473L478 140Z' {$s5} opacity='.8'/>
<path d='M300 206H322M296 216H330M640 206H660M636 216H668M440 212H520M462 224H500' style='stroke:var(--s5)' stroke-width='2.500' opacity='.35'/>",
        'rails' => "<path d='M0 150L120 104L230 140L360 84L500 146L640 96L780 142L880 110L960 132V260H0Z' {$s2}/><path d='" . $row(600, 960, 200, 20, 66, 30) . "' {$s3}/><path d='" . $lit(610, 950, 146, 194, 26) . "' {$s5} opacity='.7'/><path d='M0 176Q200 160 400 184T960 180V260H0Z' {$s3}/>
<g {$s2} opacity='.95'><circle cx='330' cy='86' r='17'/><circle cx='298' cy='70' r='22'/><circle cx='256' cy='58' r='27'/><circle cx='204' cy='46' r='31'/><circle cx='142' cy='40' r='34'/></g>
<g {$s4}><path d='M352 214V150H372V104H366V96H398V104H392V150H420V136Q429 126 438 136V150H470V120H462V112H540V120H532V214Z'/><path d='M540 214V146H556V196H640V146H648V214ZM660 214V132H654V124H830V132H824V214ZM836 214V132H830V124H960V214Z'/><path d='M352 196L326 226H352Z'/><path d='M556 150Q598 130 640 150V200H556Z'/></g>
<path d='M480 126H524V152H480Z' {$s5}/><path d='" . implode('', array_map(fn (int $x): string => $box($x, 146, 20, 26), [674, 704, 734, 764, 794, 850, 880, 910, 940])) . "' {$s5}/><path d='M660 182H824M836 182H960' style='stroke:var(--m,#E3B53A)' stroke-width='4'/>
<circle cx='350' cy='160' r='8' {$s5}/><path d='M344 156L120 128V204L344 166Z' {$s5} opacity='.22'/>
<g style='fill:var(--s4);stroke:var(--s6)' stroke-width='3'><circle cx='384' cy='214' r='15'/><circle cx='424' cy='210' r='20'/><circle cx='470' cy='210' r='20'/><circle cx='512' cy='214' r='15'/><circle cx='574' cy='218' r='11'/><circle cx='622' cy='218' r='11'/><circle cx='690' cy='218' r='11'/><circle cx='794' cy='218' r='11'/><circle cx='866' cy='218' r='11'/></g><path d='M384 212H512' style='stroke:var(--s6)' stroke-width='4'/>
<path d='M0 230H960V260H0Z' {$s4}/><path d='M0 232H960' style='stroke:var(--s6)' stroke-width='3'/>",
        'street' => "<path d='" . $row(0, 960, 220, 120, 200, 60) . "' {$s2}/><path d='" . $lit(10, 940, 40, 200, 50) . "' {$s5} opacity='.4'/><path d='M180 34H330V220H180ZM640 20H800V220H640ZM0 74H176V220H0ZM804 60H960V220H804Z' {$s3}/><path d='" . $lit(196, 316, 50, 120, 9) . $lit(656, 790, 40, 130, 11) . $lit(16, 160, 94, 160, 8) . $lit(824, 940, 80, 160, 8) . "' {$s5} opacity='.85'/>
<path d='M334 56H636V220H334Z' {$s4}/><path d='M352 72H618V90H352Z' style='fill:var(--f,#7A2E2B)'/><path d='M362 81H608' style='stroke:var(--m,#E3B53A)' stroke-width='4' stroke-dasharray='14 7'/>
<path d='M364 104H424V148H364ZM546 104H606V148H546Z' {$s5}/><path d='M394 104V148M364 126H424M576 104V148M546 126H606' style='stroke:var(--s4)' stroke-width='4'/><path d='M446 146L460 118H510L524 146Z' style='fill:var(--m,#E3B53A)'/><path d='M446 146H524V153H446Z' style='fill:var(--f,#7A2E2B)'/><path d='M462 153H508V220H462Z' {$s5}/><path d='M485 153V220' style='stroke:var(--s4)' stroke-width='3'/>
<path d='M532 220V186Q533 176 542 174Q537 170 538 163L533 162Q538 158 540 153Q547 149 554 153Q556 158 561 162L556 163Q557 170 552 174Q561 176 562 186V220Z' {$s4}/>
<path d='M0 218H960V260H0Z' {$s6}/><path d='M462 220H508L540 260H420Z' {$s5} opacity='.4'/>
<g {$s4}><path d='M236 238V216Q238 206 252 204L276 184Q280 180 288 180H336Q344 180 350 186L366 204H396Q408 206 410 216V238Z'/><circle cx='272' cy='238' r='14'/><circle cx='376' cy='238' r='14'/></g><path d='M284 202L292 188H308V202ZM314 202V188H334L346 202Z' {$s5} opacity='.55'/><circle cx='408' cy='216' r='5' {$s5}/><circle cx='272' cy='238' r='5' {$s3}/><circle cx='376' cy='238' r='5' {$s3}/>
<path d='M690 236V112Q690 98 704 98H716' style='stroke:var(--s4);fill:none' stroke-width='6'/><path d='M708 98H730L726 112H712Z' {$s4}/><path d='M711 112H727L752 236H686Z' {$s5} opacity='.2'/><path d='M682 236H698V244H682Z' {$s4}/>",
        default => "<circle cx='610' cy='58' r='24' {$s5} opacity='.9'/><path d='M0 170Q150 110 300 150T620 130T960 160V260H0Z' {$s2}/><path d='" . $row(0, 330, 214, 14, 44, 20) . $row(680, 960, 214, 14, 50, 20) . "' {$s3}/><path d='" . $lit(10, 316, 176, 208, 26) . $lit(690, 950, 172, 208, 26) . "' {$s5} opacity='.6'/>
<path d='M150 260Q300 176 390 170H580Q680 176 830 260Z' {$s3}/><path d='M470 172Q500 190 460 206T500 260H566Q500 232 512 212T492 172Z' {$s6}/>
<g {$s4}><path d='M388 172V104L420 76L452 104V172ZM524 172V104L556 76L588 104V172ZM446 172V92L488 62L530 92V172Z'/><path d='M412 84V62H422V84ZM556 80V58H566V84Z'/></g>
<path d='M480 132H496V172H480ZM460 104H470V120H460ZM483 100H493V118H483ZM506 104H516V120H506ZM402 114H412V130H402ZM428 114H438V130H428ZM402 144H412V160H402ZM428 144H438V160H428ZM538 114H548V130H538ZM564 114H574V130H564ZM564 144H574V160H564Z' {$s5}/>
<g {$s4}><path d='M340 178L352 118L364 178ZM318 184L328 136L338 184ZM612 178L624 112L636 178ZM640 186L650 138L660 186Z'/><path d='M0 236Q100 214 200 238T420 246H440V206H452V246H530V206H542V246Q640 236 740 240T960 226V260H0Z'/></g><circle cx='446' cy='203' r='5' {$s5}/><circle cx='536' cy='203' r='5' {$s5}/>",
    };
}
