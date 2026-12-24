<?php
declare(strict_types=1);

/** LMCodes: what year.php shows of a festival's own thing to do (YearActs.php): the city's drawing, today's choice, who did what, and what came of yesterday. */

const MCC_YEAR_SEEN = 6;                   // names under the drawing

/** The city's drawing: MCC_YEAR_MARKS of them, $lit filled in. $picks are colours for the rockets, the last ones sent first. */
function year_drawing(string $key, int $lit, array $picks = []): string
{
    $n = MCC_YEAR_MARKS;
    $lit = max(0, min($n, $lit));
    $d = '';
    $r = art_random(crc32($key) & 0xFFFF);
    $each = function (callable $at, callable $mark) use ($n, $lit): string {
        $out = '';
        for ($i = 0; $i < $n; $i++) {
            [$x, $y] = $at($i);
            $out .= $mark($x, $y, $i < $lit, $i);
        }
        return $out;
    };
    switch ($key) {
        case 'midwinter':                                          // the long wing: a lamp in every cell, and each goes out when somebody goes home. They leave footprints
            $sky = '#1A2233';
            $d = "<path d='M0 214q150 -14 320 -4t330 -4 250 0v44H0z' fill='#DDE3E8'/><path d='M62 34h776v180H62z' fill='#0D1119'/><path d='M50 26h800v12H50zM62 34V14h40v20M798 34V14h40v20' fill='#0D1119'/><path d='M56 26h788v5H56z' fill='#DDE3E8'/>";
            $d .= $each(fn (int $i): array => [84 + ($i * 7 % 16) * 46.5, 52 + intdiv($i * 7 % 48, 16) * 48], function (float $x, float $y, bool $on): string {
                return "<path d='M{$x} {$y}h32v30h-32z' fill='" . ($on ? '#1D2532' : '#E3B53A') . "'/><path d='M" . ($x + 8) . " {$y}v30m8-30v30m8-30v30' stroke='" . ($on ? '#2A3446' : '#0D1119') . "' stroke-width='3'/>";
            });
            $d .= "<path d='M426 182h48v34h-48z' fill='" . ($lit > 0 ? '#E3B53A' : '#1D2532') . "'/>";
            for ($i = 0; $i < min(12, (int)ceil($lit / 4)); $i++) {
                $d .= "<ellipse cx='" . (452 + $i * 34) . "' cy='" . (223 + $i % 2 * 7) . "' rx='6' ry='2.500' fill='#93A0AD'/>";
            }
            $d .= "<path d='" . implode('', array_map(fn (): string => 'M' . $r(0, 900) . ' ' . $r(0, 205) . 'h.1', range(0, 60))) . "' stroke='#fff' stroke-width='3' stroke-linecap='round' opacity='.7'/>";
            break;
        case 'firstlight':
            $sky = '#101624';
            $d = $each(fn (int $i): array => [30 + ($i * 11 % 24) * 36.500, 34 + ($i * 29 % 48) * 2.700], function (float $x, float $y, bool $on, int $i) use ($picks): string {
                if (!$on) {
                    return "<path d='M{$x} {$y}h.1' stroke='#3A4660' stroke-width='3' stroke-linecap='round'/>";
                }
                $c = year_words()['colours'][$picks[$i] ?? $i % 5][1] ?? '#E3B53A';
                $s = '';
                $far = 13 + $i * 7 % 10;
                for ($a = 0; $a < 8; $a++) {
                    $s .= sprintf('M%.1f %.1fL%.1f %.1f', $x + 5 * cos($a * M_PI / 4), $y + 5 * sin($a * M_PI / 4), $x + $far * cos($a * M_PI / 4), $y + $far * sin($a * M_PI / 4));
                }
                return "<path d='{$s}' stroke='{$c}' stroke-width='2.500' stroke-linecap='round'/>";
            }) . "<path d='M0 250V206l120 -16 130 10 160 -30 150 26 130 -12 210 20v46z' fill='#070A10'/><path d='M396 172h30v16h-30z' fill='#8A6A45'/><path d='M402 172v-10M410 172v-13M419 172v-9' stroke='#C5402F' stroke-width='4'/>";
            break;
        case 'longtable':
            $sky = '#1C1A24';
            $d = "<path d='M0 0h900v96H0z' fill='#14121A'/>" . implode('', array_map(fn (int $i): string => "<path d='M" . $i * 100 . ' 96V' . (18 + $i * 37 % 40) . "h84V96z' fill='#221F2C'/><path d='M" . ($i * 100 + 18) . " 62h14v18h-14zM" . ($i * 100 + 52) . " 62h14v18h-14z' fill='" . ($i % 3 ? '#3A3546' : '#E3B53A') . "'/>", range(0, 8)))
                . "<path d='M20 150h860l20 62H0z' fill='#EFE6CF'/><path d='M0 212h900v16H0z' fill='#C9BE9F'/><path d='M40 228v22M300 228v22M600 228v22M860 228v22' stroke='#5B3A28' stroke-width='10'/>";
            $d .= $each(fn (int $i): array => [26 + ($i * 5 % 48) * 18, 168 + ($i * 5 % 48) % 3 * 12], fn (float $x, float $y, bool $on): string => "<path d='M" . ($x - 3) . " {$y}h6v18h-6z' fill='" . ($on ? '#B98A22' : '#D3C8A8') . "'/>" . ($on ? "<path d='M{$x} " . ($y - 14) . "q6 8 0 13q-6 -5 0 -13z' fill='#F2B23E'/><circle cx='{$x}' cy='" . ($y - 6) . "' r='15' fill='#F2B23E' opacity='.16'/>" : ''));
            break;
        case 'masks':
            $sky = '#1D1420';
            $tone = ['#EFEAE0', '#C5402F', '#E3B53A', '#4C8FB3', '#2B2F38'];
            $d = "<path d='M0 0h900v22q-37 24 -75 0t-75 0 -75 0 -75 0 -75 0 -75 0 -75 0 -75 0 -75 0 -75 0 -75 0 -75 0z' fill='#8E2F2A'/>" . $each(fn (int $i): array => [48 + ($i * 5 % 16) * 53.500, 78 + ($i * 5 % 48 >= 32 ? 2 : ($i * 5 % 48 >= 16 ? 1 : 0)) * 58], function (float $x, float $y, bool $on, int $i) use ($tone): string {
                $c = $on ? $tone[$i % 5] : '#2C2130';
                $eye = $on && $i % 5 !== 4 ? '#17171A' : ($on ? '#E3B53A' : '#1D1420');
                $ears = $i % 3 === 0 ? "M-17 -10l-3 -14 12 7zM17 -10l3 -14 -12 7z" : ($i % 3 === 1 ? 'M-5 6l5 18 5 -18z' : '');
                return "<g transform='translate({$x} {$y})'><path d='M-18 -10q18 -9 36 0q2 26 -18 30q-20 -4 -18 -30z{$ears}' fill='{$c}'/><path d='M-12 -1q5 -5 9 1q-5 4 -9 -1zM12 -1q-5 -5 -9 1q5 4 9 -1z' fill='{$eye}'/></g>";
            });
            break;
        case 'longfrost':
            $sky = '#22303C';
            $d = "<path d='M0 0h900v52l-60 -12 -90 14 -120 -18 -140 16 -130 -12 -150 14 -100 -10 -110 12z' fill='#121A21'/><path d='M0 66q220 -14 450 0t450 0v184H0z' fill='#8FA9B8'/><path d='M60 130l110 24 60 -14M520 96l90 30 140 -10M300 210l130 -26 90 20M720 180l110 24' stroke='#B9CCD6' stroke-width='3'/>";
            $d .= $each(fn (int $i): array => [28 + ($i * 7 % 16) * 55 + intdiv($i * 7 % 48, 16) * 9, 104 + intdiv($i * 7 % 48, 16) * 56], fn (float $x, float $y, bool $on): string => ($on ? "<ellipse cx='{$x}' cy='" . ($y + 10) . "' rx='24' ry='9' fill='#F2B23E' opacity='.35'/><path d='M{$x} " . ($y - 22) . "q12 14 5 24h-11q-7 -8 6 -24z' fill='#E3702F'/><path d='M{$x} " . ($y - 9) . "q6 6 2 11h-5q-3 -4 3 -11z' fill='#F6D27A'/>" : '') . "<path d='M" . ($x - 10) . ' ' . $y . "h20l-4 12h-12z' fill='" . ($on ? '#17171A' : '#7D96A4') . "'/>");
            break;
        case 'highwater':
            $sky = '#26343C';
            $d = "<path d='M0 0h900v90H0z' fill='#18232A'/><path d='" . implode('', array_map(fn (): string => 'M' . $r(0, 900) . ' ' . $r(0, 80) . 'l-5 18', range(0, 50))) . "' stroke='#6E8796' stroke-width='2'/><path d='M0 " . (250 - 118) . "q37 -10 75 0t75 0 75 0 75 0 75 0 75 0 75 0 75 0 75 0 75 0 75 0 75 0V250H0z' fill='#33617A'/>";
            $d .= $each(fn (int $i): array => [6 + ($i % 16) * 56 + intdiv($i, 16) % 2 * 26, 216 - intdiv($i, 16) * 31], fn (float $x, float $y, bool $on): string => "<path d='M" . ($x + 6) . " {$y}h42q8 14 0 29h-42q-8 -15 0 -29z' " . ($on ? "fill='#B79B66' stroke='#6E5A34' stroke-width='3'/><path d='M" . ($x + 40) . ' ' . ($y + 4) . "v21' stroke='#6E5A34' stroke-width='3'/>" : "stroke='#4F7F98' stroke-width='2' stroke-dasharray='4 5'/>"));
            break;
        case 'fools':
            $sky = '#3A2440';
            $d = "<path d='M0 250V190h900v60z' fill='#20142A'/><path d='M330 100h240v110H330z' fill='#8E2F2A'/><path d='M390 100h120v10H390z' fill='#0B0B0D'/><path d='M400 146h100v34H400z' fill='#F1EDE2'/><path d='M412 158h76M412 168h50' stroke='#17171A' stroke-width='4'/><path d='M330 100l-14 -60 60 34 74 -58 74 58 60 -34 -14 60z' fill='#E3B53A'/>";
            $d .= $each(fn (int $i): array => [($i % 2 ? 610 : 26) + intdiv($i, 2) % 6 * 44, 34 + intdiv($i, 12) * 46], fn (float $x, float $y, bool $on, int $i): string => "<path d='M{$x} {$y}h30v34h-30z' transform='rotate(" . ($i * 13 % 21 - 10) . " {$x} {$y})' fill='" . ($on ? '#F1EDE2' : '#4A3350') . "'/>" . ($on ? "<path d='M" . ($x + 6) . ' ' . ($y + 12) . 'h18m-18 7h12' . "' stroke='#8E2F2A' stroke-width='3' transform='rotate(" . ($i * 13 % 21 - 10) . " {$x} {$y})'/>" : ''));
            break;
        case 'whistle':
            $sky = '#4A2A22';
            $d = '';
            for ($y = 0, $row = 0; $y < 250; $y += 25, $row++) {
                $d .= "M0 {$y}h900" . implode('', array_map(fn (int $i): string => 'M' . ($i * 60 + $row % 2 * 30) . " {$y}v25", range(0, 15)));
            }
            $d = "<path d='{$d}' stroke='#38201A' stroke-width='3'/>" . $each(fn (int $i): array => [42 + ($i * 5 % 16) * 54, 58 + intdiv($i * 5 % 48, 16) * 72], fn (float $x, float $y, bool $on, int $i): string => !$on ? '' : "<g transform='translate({$x} {$y}) rotate(" . ($i * 17 % 50 - 25) . ") scale(1.150)' stroke='#0E0A09' stroke-linecap='round'><path d='M-10 -6v-16M-3 -8v-20M4 -8v-19M11 -5v-14M-12 6l-9 -8' stroke-width='6'/><path d='M-10 0q10 -8 21 0v12q-10 10 -21 0z' fill='#0E0A09' stroke-width='4'/></g>");
            break;
        case 'nightraces':
            $sky = '#10141C';
            $path = 'M60 206C60 60 250 30 330 96S470 226 560 150 700 20 800 70 880 206 700 214 180 236 60 206z';
            $spot = function (int $i): array {                    // points along the same four curves
                $c = [[60, 206, 60, 60, 250, 30, 330, 96], [330, 96, 410, 162, 470, 226, 560, 150], [560, 150, 650, 74, 700, 20, 800, 70], [800, 70, 900, 120, 880, 206, 700, 214], [700, 214, 520, 222, 180, 236, 60, 206]][$i * 7 % 48 % 5];
                $t = (intdiv($i * 7 % 48, 5) + .5) / 10;
                $f = fn (int $o): float => round((1 - $t) ** 3 * $c[$o] + 3 * (1 - $t) ** 2 * $t * $c[$o + 2] + 3 * (1 - $t) * $t ** 2 * $c[$o + 4] + $t ** 3 * $c[$o + 6], 1);
                return [$f(0), $f(1)];
            };
            $d = "<path d='{$path}' stroke='#2B303B' stroke-width='34'/><path d='{$path}' stroke='#565D6B' stroke-width='2' stroke-dasharray='14 12'/>" . $each($spot, fn (float $x, float $y, bool $on): string => $on ? "<circle cx='{$x}' cy='" . ($y - 20) . "' r='13' fill='#F2B23E' opacity='.22'/><circle cx='{$x}' cy='" . ($y - 20) . "' r='5' fill='#F6D27A'/>" : "<circle cx='{$x}' cy='" . ($y - 20) . "' r='4' fill='#3B4250'/>")
                . "<path d='M388 128l26 20 -5 7 -26 -20zM612 96l28 -18 5 7 -28 18z' fill='#C5402F'/>";
            break;
        case 'shortnight':
            $sky = '#33304A';
            $d = "<path d='M0 150q450 -150 900 0v100H0z' fill='#16151F'/><path d='M0 150q450 -150 900 0' stroke='#E3912F' stroke-width='4'/><circle cx='826' cy='118' r='22' fill='#F2B23E'/><path d='M0 150q450 -150 900 0v100H0z' fill='#16151F'/>" . $each(fn (int $i): array => [44 + ($i * 5 % 16) * 54 + intdiv($i * 5 % 48, 16) * 8, 236 - intdiv($i * 5 % 48, 16) * 36 - 46 * (1 - ((($i * 5 % 16) - 7.500) / 7.500) ** 2)], fn (float $x, float $y, bool $on): string => "<path d='M" . round($x, 1) . ' ' . round($y, 1) . "v-14' stroke='#4A485C' stroke-width='3'/><circle cx='" . round($x, 1) . "' cy='" . round($y - 17, 1) . "' r='" . ($on ? 6 : 4) . "' fill='" . ($on ? '#F6D27A' : '#4A485C') . "'/>");
            break;
        case 'dogdays':
            $sky = '#C98A3C';
            $d = "<circle cx='770' cy='58' r='36' fill='#F6D27A'/><path d='M0 120h130V60h90v60h110V84h70v36h200V70h80v50h220v130H0z' fill='#8A5427'/><path d='M0 214h900v36H0z' fill='#5E3A1E'/>" . $each(function (int $i): array {
                $row = $i < 15 ? 0 : ($i < 28 ? 1 : ($i < 38 ? 2 : ($i < 44 ? 3 : 4)));
                $first = [0, 15, 28, 38, 44][$row];
                return [450 - [15, 13, 10, 6, 4][$row] * 21 + ($i - $first) * 42, 188 - $row * 34];
            }, fn (float $x, float $y, bool $on): string => $on ? "<path d='M{$x} {$y}h40v32h-40z' fill='#BFE0EA' stroke='#7FB4CC' stroke-width='2'/><path d='M" . ($x + 7) . ' ' . ($y + 24) . "l14 -15' stroke='#fff' stroke-width='3'/>" : "<path d='M{$x} {$y}h40v32h-40z' stroke='#A9702F' stroke-width='2' stroke-dasharray='4 5'/>");
            break;
        case 'lanterns':
            $sky = '#141B2B';
            $d = "<path d='M0 92V60h80V34h70v40h90V44h120v36h110V28h60v50h130V50h90v32h150v10z' fill='#0B0F18'/><path d='M0 92h900v158H0z' fill='#1B2C3F'/><path d='M0 120h900M0 164h900M0 212h900' stroke='#25405A' stroke-width='3' stroke-dasharray='60 26'/>";
            $d .= $each(fn (int $i): array => [30 + ($i * 7 % 16) * 55 + intdiv($i * 7 % 48, 16) * 11, 116 + intdiv($i * 7 % 48, 16) * 48], fn (float $x, float $y, bool $on, int $i): string => $on ? "<path d='M" . ($x - 3) . ' ' . ($y + 13) . "h6v17h-6z' fill='#E3702F' opacity='.35'/><path d='M" . ($x - 9) . ' ' . ($y - 14) . "h18l3 22h-24z' fill='" . ['#F2B23E', '#E3702F', '#F6D27A'][$i % 3] . "'/><path d='M" . ($x - 14) . ' ' . ($y + 8) . "h28l-5 6h-18z' fill='#0B0F18'/>" : "<path d='M" . ($x - 10) . ' ' . ($y + 10) . "h20' stroke='#25405A' stroke-width='4' stroke-linecap='round'/>");
            break;
        default:                                                   // alibi: the wall of the Lyric
            $sky = '#3B1F2B';
            $d = "<path d='M0 0h900v26H0z' fill='#E3B53A'/>" . implode('', array_map(fn (int $i): string => "<circle cx='" . (18 + $i * 36) . "' cy='13' r='6' fill='#F6E7B8'/>", range(0, 24))) . $each(fn (int $i): array => [22 + ($i * 5 % 12) * 73, 44 + intdiv($i * 5 % 48, 12) * 50], fn (float $x, float $y, bool $on, int $i): string => $on ? "<g transform='rotate(" . ($i * 11 % 13 - 6) . " {$x} {$y})'><path d='M{$x} {$y}h52v10a5 5 0 000 10v12h-52v-12a5 5 0 000 -10z' fill='" . ['#D8C9A3', '#E9E3D2', '#D9A79B'][$i % 3] . "'/><path d='M" . ($x + 10) . ' ' . ($y + 10) . "h30m-30 11h20' stroke='#5B4A2A' stroke-width='3'/></g>" : "<path d='M{$x} {$y}h52v32h-52z' stroke='#573241' stroke-width='2'/>");
    }
    return "<svg class='act-art' viewBox='0 0 900 250' preserveAspectRatio='xMidYMid slice' fill='none' aria-hidden='true' style='background:{$sky}'>{$d}</svg>";
}

/** What somebody did, for the list under the drawing: what follows their name. $names are the other players in it. */
function year_did_line(array $e, array $a, array $names): string
{
    $w = year_words();
    $who = isset($names[(int)$a['who']]) ? "<a href='viewuser.php?u={$a['who']}'>" . e($names[(int)$a['who']]) . '</a>' : '';
    return match ($e['key']) {
        'midwinter' => 'signed for ' . ($who !== '' ? $who : e(year_clerk()['files'][(int)$a['pick']]['who'] ?? 'somebody')),
        'firstlight' => 'sent up a ' . strtolower($w['colours'][(int)$a['pick']][0] ?? 'gold') . ' one for ' . ($who !== '' ? $who : 'everybody'),
        'longtable' => 'raised a glass' . ($who !== '' ? " to {$who}" : '') . ': ' . e($w['toasts'][(int)$a['says']] ?? ''),
        'masks' => (int)$a['ok'] ? "saw that it was {$who}" : ((int)$a['pick'] > 3 ? 'said the wrong name to ' . year_mask_name((int)$a['pick']) : 'put on a mask'),
        default => e(year_book()[$e['key']]['ways'][(int)$a['pick']]['did'][(int)$a['says']] ?? 'was there'),
    };
}

/** Names for a set of players: [id => name]. One query, or none. */
function year_names(array $ids): array
{
    global $db;
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
    return $ids === [] ? [] : array_column($db->all('SELECT `userid`, `username` FROM `users` WHERE `userid` IN (' . implode(',', array_fill(0, count($ids), '?')) . ')', $ids), 'username', 'userid');
}

/** The whole block for the festival that is on. */
function year_board(array $e, array $ir, int $now): string
{
    global $db;
    $act = year_act_of($e['key']);
    if ($act === null) {
        return '';
    }
    $userid = (int)$ir['userid'];
    $today = year_day($now);
    $mine = year_did($e, $userid, $today);
    $e['key'] === 'masks' && year_masks_fill($e, $now);
    $c = year_city($e, $now);
    $rows = $db->all('SELECT * FROM `v4_year_acts` WHERE `event` = ? ORDER BY `at` DESC LIMIT ' . ($e['key'] === 'firstlight' ? MCC_YEAR_MARKS : MCC_YEAR_SEEN), [$e['id']]);
    $seen = array_slice($rows, 0, MCC_YEAR_SEEN);
    $names = year_names(array_merge(array_column($seen, 'userid'), array_column($seen, 'who')));
    $lit = $c['all'] === 0 ? 0 : max(1, (int)floor(MCC_YEAR_MARKS * $c['share'] / 100));
    $all = min($c['all'], max($c['goal'], $c['n']));
    $out = "<section class='act' id='today'><div class='act-top'>" . year_drawing($e['key'], $lit, array_map('intval', array_column($rows, 'pick'))) . "</div><div class='act-count'><p><b>" . number_format($all) . '</b> ' . ($c['done_at'] > 0 ? '' : 'of ' . number_format($c['goal']) . ' ') . e($all === 1 && $c['done_at'] > 0 ? $act['one'] : $act['many']) . ($c['done_at'] > 0 ? ', and it is done' : '') . "</p><i class='bar'><i style='--v:{$c['share']}%'></i></i></div>"
        . "<div class='act-in'><h4>" . e($act['name']) . '</h4><p>' . e($act['about']) . '</p>';
    if ($mine !== null) {
        $out .= "<p class='act-did'>" . ui_icon('check', 20) . '<span>Today you ' . told_to_you(rtrim(year_did_line($e, $mine, $names + year_names([(int)$mine['who']])), '.')) . '. ' . ($e['to'] - $now > 86400 ? 'There will be another one tomorrow.' : 'That was the last day of it.') . '</span></p>';
    }
    $inside = (int)$ir['jail'] > 0 || (int)$ir['hospital'] > 0;
    $out .= match ($e['key']) {
        'midwinter' => year_board_clerk($e, $ir, $now, $mine !== null, $inside),
        'firstlight' => $mine !== null || $inside ? '' : year_board_rocket($e),
        'longtable' => year_board_table($e, $ir, $now, $mine !== null, $inside),
        'masks' => year_board_masks($e, $ir, $now, $mine !== null, $inside),
        default => $mine !== null || $inside ? '' : year_board_ways($e),
    };
    if ($inside && $mine === null && $e['key'] !== 'midwinter') {
        $out .= "<p class='quiet'>You will have to be out first. It will still be going on.</p>";
    }
    $out .= year_yesterday($e, $userid, $now);
    if ($seen) {
        $out .= "<h5>Lately</h5><ul class='act-seen'>";
        foreach ($seen as $a) {
            if (isset($names[(int)$a['userid']])) {
                $out .= "<li><a href='viewuser.php?u={$a['userid']}'>" . e($names[(int)$a['userid']]) . '</a> ' . rtrim(year_did_line($e, $a, $names), '.') . '. <small>' . notify_ago((int)$a['at']) . '</small></li>';
            }
        }
        $out .= '</ul>';
    }
    return $out . '</div></section>';
}

/** The form for today's thing: everything in it posts to year.php with the festival's name, so an old page cannot do it to the next one. */
function year_form(array $e, string $inner, array $more = [], string $class = ''): string
{
    return talk_form('year.php', $inner, ['do' => 'act', 'event' => $e['id']] + $more, $class);
}

function year_options(array $words, string $name, string $label): string
{
    return "<label>{$label}<select name='{$name}'>" . implode('', array_map(fn (int $i, string $w): string => "<option value='{$i}'>" . e($w) . '</option>', array_keys($words), $words)) . '</select></label>';
}

/** Three things to do, as three things to press. */
function year_board_ways(array $e): string
{
    $out = "<ul class='act-ways'>";
    foreach (year_book()[$e['key']]['ways'] as $i => $w) {
        $out .= '<li>' . year_form($e, '<div><b>' . e($w['do']) . '</b><p>' . e($w['hint']) . "</p></div><button aria-label='" . e($w['do']) . "'>Do it</button>", ['pick' => $i]) . '</li>';
    }
    return $out . '</ul>';
}

function year_board_clerk(array $e, array $ir, int $now, bool $done, bool $inside): string
{
    global $db;
    $c = year_clerk();
    $userid = (int)$ir['userid'];
    if ((int)$ir['jail'] > 0) {
        $has = $db->value('SELECT `pick` FROM `v4_year_places` WHERE `event` = ? AND `userid` = ?', [$e['id'], $userid]);
        return "<div class='act-plea'><p>" . ($has === null ? 'You are inside, so your own signature is no good. But there is a form.' : 'On your form it says: <q>' . e($c['pleas'][(int)$has] ?? '') . '</q>') . '</p>'
            . year_form($e, year_options($c['pleas'], 'pick', 'What it should say') . '<button>' . ($has === null ? 'Hand it to the clerk' : 'Write another') . '</button>', ['what' => 'plea'], 'act-line') . '</div>';
    }
    if ($done || $inside) {
        return '';
    }
    $out = "<h5>On the desk today</h5><ul class='act-files'>";
    foreach (year_files($e, year_day($now)) as $i => $f) {
        $out .= '<li>' . year_form($e, '<b>' . e($f['who']) . '</b><small>' . e($f['for']) . '</small><q>' . e(trim($f['says'], '"')) . "</q><button aria-label='Sign for " . e($f['who']) . "'>Sign</button>", ['pick' => $i]) . '</li>';
    }
    $out .= '</ul>';
    $real = $db->all('SELECT `u`.`userid`, `u`.`username`, `u`.`level`, `u`.`jail`, `p`.`pick` FROM `users` AS `u` LEFT JOIN `v4_year_places` AS `p` ON `p`.`event` = ? AND `p`.`userid` = `u`.`userid`
        WHERE `u`.`jail` > 0 AND `u`.`fedjail` = 0 AND `u`.`userid` <> ? AND NOT EXISTS (SELECT 1 FROM `v4_year_acts` AS `a` WHERE `a`.`event` = ? AND `a`.`who` = `u`.`userid` AND `a`.`day` = ?) ORDER BY `u`.`user_level` = 0, `p`.`pick` IS NULL, `u`.`jail` DESC, `u`.`userid` LIMIT 5', [$e['id'], $userid, $e['id'], year_day($now)]);
    if (!$real) {
        return $out . "<p class='quiet'>There is nobody you know in the cells just now. When there is, you can sign for them instead, here or <a href='jail.php'>at the jail</a>.</p>";
    }
    $out .= "<h5>In the cells now</h5><p class='quiet'>These are people. Whoever you sign for is out at once, and will hear who it was.</p><ul class='act-cells'>";
    foreach ($real as $r) {
        $out .= '<li>' . art_face_img((int)$r['userid'], 48) . "<div><a href='viewuser.php?u={$r['userid']}'>" . e($r['username']) . "</a> <small>level {$r['level']}, {$r['jail']} " . ((int)$r['jail'] === 1 ? 'minute' : 'minutes') . ' to go</small>' . ($r['pick'] !== null ? '<q>' . e($c['pleas'][(int)$r['pick']] ?? '') . '</q>' : '') . '</div>'
            . year_form($e, "<button aria-label='Sign for " . e($r['username']) . "'>Sign</button>", ['who' => $r['userid']]) . '</li>';
    }
    return $out . '</ul>';
}

function year_board_rocket(array $e): string
{
    $w = year_words();
    $out = "<fieldset class='act-colours'><legend>Colour</legend>";
    foreach ($w['colours'] as $i => [$name, $c]) {
        $out .= "<label><input type='radio' name='pick' value='{$i}'" . ($i === 0 ? ' checked' : '') . " /><i style='background:{$c}'></i>{$name}</label>";
    }
    return year_form($e, $out . '</fieldset>' . year_options($w['rockets'], 'says', 'What it says') . "<label>Who it is for<input type='text' name='name' maxlength='60' autocomplete='off' placeholder='A name. Leave it empty for everybody' /></label><button>Light it</button>", [], 'act-rocket');
}

function year_board_table(array $e, array $ir, int $now, bool $done, bool $inside): string
{
    global $db;
    $userid = (int)$ir['userid'];
    $by = year_beside($e, $userid);
    if ($by['spot'] === 0) {
        if ($inside) {
            return '';
        }
        $out = "<h5>Chairs that are free</h5><ul class='act-chairs'>";
        foreach (year_chairs($e) as $spot => $name) {
            $soul = year_seat_soul($e, year_seats_by($spot)['city']);
            $out .= '<li>' . year_form($e, souls_face($soul, 56) . '<div><b>' . ($name !== '' ? 'Between ' . e(souls_person($soul)['name']) . ' and ' . e($name) : 'Next to ' . e(souls_person($soul)['name'])) . '</b><small>' . ($name !== '' ? "Chair {$spot}" : "Chair {$spot}. The one on the other side is empty, so far") . "</small></div><button aria-label='Take chair {$spot}'>Sit</button>", ['what' => 'sit', 'spot' => $spot]) . '</li>';
        }
        return $out . '</ul>';
    }
    $soul = souls_person($by['soul']);
    $left = year_seats_by($by['spot'])['city'] < $by['spot'];
    $city = "<li>" . souls_face($by['soul'], 96) . '<b>' . e($soul['name']) . '</b><small>' . e($soul['trade']) . '</small></li>';
    $met = $by['who'] > 0 ? $db->row('SELECT `attacker`, `result`, `time` FROM `attacklogs` WHERE (`attacker` = ? AND `attacked` = ?) OR (`attacker` = ? AND `attacked` = ?) ORDER BY `time` DESC LIMIT 1', [$userid, $by['who'], $by['who'], $userid]) : null;
    $won = $met !== null && ((int)$met['attacker'] === $userid) === ($met['result'] === 'won');
    $theirs = $by['who'] > 0 ? year_did($e, $by['who'], year_day($now)) : null;
    $player = $by['who'] > 0 ? '<li>' . art_face_img($by['who'], 96) . "<b><a href='viewuser.php?u={$by['who']}'>" . e($by['name']) . '</a></b><small>' . ($met === null ? 'You have never fought' : 'You fought on ' . date('j F', (int)$met['time']) . '. ' . ($won ? 'You won' : 'You lost') . '. Pass the salt') . '</small></li>' : "<li class='empty'><i></i><b>An empty chair</b><small>Somebody may come yet</small></li>";
    $me = '<li>' . art_face_img($userid, 96) . "<b>You</b><small>Chair {$by['spot']}</small></li>";
    $out = "<ol class='act-seats'>" . ($left ? $city . $me . $player : $player . $me . $city) . '</ol>';
    if ($theirs !== null && (int)$theirs['who'] === $userid) {
        $out .= "<p class='act-did'>" . ui_icon('heart', 20) . '<span>' . e($by['name']) . ' raised a glass to you today: ' . e(year_words()['toasts'][(int)$theirs['says']] ?? '') . '</span></p>';
    }
    if ($done || $inside) {
        return $out;
    }
    $to = [0 => $soul['name']] + ($by['who'] > 0 ? [1 => $by['name']] : []);
    return $out . year_form($e, year_options(array_reverse($to, true), 'side', 'Raise a glass to') . year_options(year_words()['toasts'], 'says', 'And say') . '<button>Raise it</button>', [], 'act-line');
}

function year_board_masks(array $e, array $ir, int $now, bool $done, bool $inside): string
{
    global $db;
    $userid = (int)$ir['userid'];
    $own = $db->row('SELECT `p`.*, `u`.`username` FROM `v4_year_places` AS `p` LEFT JOIN `users` AS `u` ON `u`.`userid` = `p`.`found_by` WHERE `p`.`event` = ? AND `p`.`userid` = ?', [$e['id'], $userid]);
    $out = '';
    if ($own !== null) {
        $slips = array_slice(explode("\n", (string)$own['data']), 1);
        $wrong = (int)$db->value('SELECT COUNT(*) FROM `v4_year_acts` WHERE `event` = ? AND `pick` = ? AND `ok` = 0 AND `userid` <> ? AND `at` >= ? AND `who` = 0', [$e['id'], $own['spot'], $userid, $own['at']]);
        $out .= "<p class='act-you'>" . keepsake_svg('masks', 56) . '<span>You are <b>' . year_mask_name((int)$own['spot']) . '</b>. ' . ((int)$own['found_by'] > 0 ? 'Your mask is off: ' . e((string)($own['username'] ?? 'somebody')) . ' knew you.' : 'It has let slip: ' . e(lcfirst($slips[0] ?? '')) . ', and ' . e(lcfirst($slips[1] ?? '')) . '. ' . ($wrong === 0 ? 'Nobody has said a name to you yet.' : ($wrong === 1 ? 'One person has said the wrong name.' : number_format($wrong) . ' people have said the wrong name.'))) . '</span></p>';
    } elseif (!$done && !$inside) {
        $out .= '<h5>Put one on</h5>' . year_form($e, year_options(array_column(year_words()['slips'], 0), 'pick', 'It will let slip') . '<button>Put it on</button>', ['what' => 'mask'], 'act-line');
    }
    $masks = $db->all('SELECT `p`.`spot`, `p`.`userid`, `p`.`data`, `p`.`found_by`, `u`.`username` FROM `v4_year_places` AS `p` INNER JOIN `users` AS `u` ON `u`.`userid` = `p`.`userid` WHERE `p`.`event` = ? AND `p`.`userid` <> ? AND `p`.`spot` > 0 ORDER BY `p`.`found_by` > 0, `u`.`user_level` = 0, `p`.`at` DESC LIMIT 12', [$e['id'], $userid]);
    $ids = [];
    foreach ($masks as $m) {
        $ids = array_merge($ids, explode(',', (string)strstr($m['data'], "\n", true)), [(int)$m['found_by']]);
    }
    $names = year_names($ids);
    $on = $off = '';
    foreach ($masks as $m) {
        $is = year_mask_name((int)$m['spot']);
        if ((int)$m['found_by'] > 0) {
            $off .= "<li><b>{$is}</b> was <a href='viewuser.php?u={$m['userid']}'>" . e($m['username']) . '</a>, says ' . e($names[(int)$m['found_by']] ?? 'somebody') . '.</li>';
            continue;
        }
        $f = explode("\n", (string)$m['data']);
        $five = array_filter(array_combine(explode(',', $f[0]), array_map(fn (string $i): string => (string)($names[(int)$i] ?? ''), explode(',', $f[0]))));
        $on .= "<li><b>{$is}</b><small>" . e($f[1] ?? '') . '.<br />' . e($f[2] ?? '') . '.</small>' . ($done || $inside ? '' : year_form($e, year_options($five, 'who', 'It is') . "<button aria-label='Say it to {$is}'>Say it</button>", ['mask' => $m['spot']], 'act-line')) . '</li>';
    }
    return $out . ($on !== '' ? "<h5>In the room</h5><ul class='act-masks'>{$on}</ul>" : "<p class='quiet'>Nobody else is wearing one yet.</p>") . ($off !== '' ? "<h5>Masks that are off</h5><ul class='act-seen'>{$off}</ul>" : '');
}

/** What came of yesterday: whoever you signed for, or what most people did. '' on the first day. */
function year_yesterday(array $e, int $userid, int $now): string
{
    global $db;
    $day = year_day($now - 86400);
    if ($e['key'] === 'midwinter') {
        $a = $db->row('SELECT `pick` FROM `v4_year_acts` WHERE `event` = ? AND `userid` = ? AND `day` < ? AND `who` = 0 ORDER BY `day` DESC LIMIT 1', [$e['id'], $userid, year_day($now)]);
        $f = $a === null ? null : year_clerk()['files'][(int)$a['pick']] ?? null;
        return $f === null ? '' : '<h5>What came of ' . e($f['who']) . "</h5><p class='act-after'>" . e($f['after']) . '</p>';
    }
    if (!isset(year_book()[$e['key']])) {
        return '';
    }
    $top = $db->row('SELECT `pick`, COUNT(*) AS `n` FROM `v4_year_acts` WHERE `event` = ? AND `day` = ? GROUP BY `pick` ORDER BY `n` DESC, `pick` LIMIT 1', [$e['id'], $day]);
    return $top === null ? '' : "<h5>Since yesterday</h5><p class='act-after'>" . e(year_book()[$e['key']]['ways'][(int)$top['pick']]['after']) . '</p>';
}

/** One that has just finished: how the drawing ended, who was under the masks, and what came of the last ones. '' when nobody did anything at it. */
function year_past(array $e, int $userid, int $now): string
{
    global $db;
    $act = year_act_of($e['key']);
    $c = $act === null ? null : year_city($e, $e['to']);
    if ($c === null || $c['n'] === 0) {
        return '';
    }
    $out = "<section class='act past'><div class='act-top'>" . year_drawing($e['key'], (int)floor(MCC_YEAR_MARKS * $c['share'] / 100)) . "</div><div class='act-in'><h4>{$e['name']}, as it ended</h4><p>" . ($c['done_at'] > 0 ? e($act['full']) : number_format($c['all']) . ' ' . e($act['many']) . ' in the end, of the ' . number_format($c['goal']) . ' there was room for.') . '</p>';
    if ($e['key'] === 'masks') {
        $out .= "<h5>The masks are off</h5><ul class='act-seen'>";
        foreach ($db->all('SELECT `p`.`spot`, `p`.`userid`, `u`.`username`, `f`.`username` AS `by` FROM `v4_year_places` AS `p` INNER JOIN `users` AS `u` ON `u`.`userid` = `p`.`userid` LEFT JOIN `users` AS `f` ON `f`.`userid` = `p`.`found_by` WHERE `p`.`event` = ? AND `p`.`spot` > 0 ORDER BY `p`.`found_by` > 0, `u`.`user_level` = 0, `p`.`at` LIMIT 40', [$e['id']]) as $m) {
            $out .= '<li><b>' . year_mask_name((int)$m['spot']) . "</b> was <a href='viewuser.php?u={$m['userid']}'>" . e($m['username']) . '</a>. ' . ($m['by'] !== null ? 'Seen by ' . e($m['by']) . '.' : 'Nobody knew.') . '</li>';
        }
        $out .= '</ul>';
    }
    return $out . year_yesterday($e, $userid, $now) . '</div></section>';
}

/** For the cells (Locked.php) while Midwinter is on: ['note' => a line above them, 'sign' => fn(int $prisoner): a button, or '']. One query, and none in any other week. */
function year_clerk_at_jail(int $userid, bool $inside): array
{
    $now = time();
    $e = year_now($now);
    $none = ['note' => '', 'sign' => fn (int $id): string => ''];
    if (($e['key'] ?? '') !== 'midwinter') {
        return $none;
    }
    if ($inside) {
        return ['note' => "<p class='inside'>{$e['name']}: the clerk will send home anybody that somebody signs for. <a class='btn ghost' href='year.php#today'>Put in a plea</a></p>"] + $none;
    }
    if (year_did($e, $userid, year_day($now)) !== null) {
        return ['note' => "<p class='inside'>{$e['name']}: you have signed for somebody today. Tomorrow you can sign for another.</p>"] + $none;
    }
    return ['note' => "<p class='inside'>{$e['name']}: the clerk will send one of them home today if you sign for them. It costs nothing.</p>", 'sign' => fn (int $id): string => year_form($e, "<button class='sign'>Sign for them, free</button>", ['who' => $id])];
}
