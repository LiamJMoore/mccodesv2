<?php
declare(strict_types=1);

/**
 * LMCodes: the blueprint of a place for the big scores, drawn from its map. score_blueprint() shows only what it is told is known:
 * the rest of the paper is hatched, with a question mark on it. Colours and movement are in css/page/score.css.
 *
 * $show: 'known' (what score_known returns, or null for everything), 'men' => [number => ['at', 'from', 'st', 'you' => bool]],
 * 'guards' => [number => ['at', 'from', 'down']], 'rounds' => draw the guards' rounds, 'open' => doors that are open now,
 * 'left' => bags left of each loot, 'crown' => still there, 'cams' => working, 'vault' => 0 to 1, 'moved' => slide from 'from',
 * 'seen' => rooms found out about on the night.
 */
function score_blueprint(string $job, array $show = []): string
{
    $p = score_place($job);
    $px = MCC_SCORE_PX;
    $known = $show['known'] ?? null;
    $seen = $show['seen'] ?? [];
    $rooms = $known === null ? array_keys($p['rooms']) : array_values(array_unique([...$known['rooms'], ...$seen]));
    $loot = $known === null ? $rooms : [...$known['loot'], ...$seen];
    $w = MCC_SCORE_W * $px;
    $hgt = MCC_SCORE_H * $px;
    $at = fn (int $x, int $y): string => $x < 0 || $y < 0 ? '.' : ($p['map'][$y][$x] ?? '.');
    $box = [];
    $floor = array_fill_keys(['yes', 'no', 'vault'], '');
    $wall = $thin = '';
    for ($y = 0; $y <= MCC_SCORE_H; $y++) {
        for ($x = 0; $x <= MCC_SCORE_W; $x++) {
            $r = $at($x, $y);
            if ($r !== '.') {
                $b = $box[$r] ?? [99, 99, 0, 0];
                $box[$r] = [min($b[0], $x), min($b[1], $y), max($b[2], $x + 1), max($b[3], $y + 1)];
                $floor[$r === $p['vault']['room'] ? 'vault' : (in_array($r, $rooms, true) ? 'yes' : 'no')] .= 'M' . $x * $px . ' ' . $y * $px . "h{$px}v{$px}h-{$px}z";
            }
            foreach ([[$at($x - 1, $y), 'M' . $x * $px . ' ' . $y * $px . "v{$px}"], [$at($x, $y - 1), 'M' . $x * $px . ' ' . $y * $px . "h{$px}"]] as [$o, $line]) {
                if ($o !== $r) {
                    in_array($r, $rooms, true) || in_array($o, $rooms, true) || $r === '.' || $o === '.' ? $wall .= $line : $thin .= $line;
                }
            }
        }
    }
    $out = "<path class='bp-no' d='{$floor['no']}'/><path class='bp-floor' d='{$floor['yes']}'/><path class='bp-safe' d='{$floor['vault']}'/><path class='bp-thin' d='{$thin}'/><path class='bp-wall' d='{$wall}'/>";
    // doors: a gap in the wall, and what is on it
    $locks = $known === null || $known['locks'];
    foreach ($p['doors'] as $pair => $kind) {
        if (!in_array($pair[0], $rooms, true) && !in_array($pair[1], $rooms, true)) {
            continue;
        }
        [$x, $y, $dir] = score_wall($p, $pair[0], $pair[1]);
        $x *= $px;
        $y *= $px;
        $open = in_array($pair, $show['open'] ?? [], true);
        $out .= "<g class='bp-door" . ($open ? ' is-open' : '') . "' transform='translate({$x} {$y})" . ($dir === 'v' ? ' rotate(90)' : '') . "'><path class='gap' d='M-9 0H9'/>"
            . ($kind === '-' || !$locks || $open ? "<path class='leaf' d='M-9 0V-12A12 12 0 0 1 3 0'/>" : ($kind === 'l' ? "<path class='lock' d='M-9 0H9'/><rect class='bolt' x='-4' y='-3.5' width='8' height='7' rx='1'/>" : "<path class='steel' d='M-9 -2.5H9M-9 2.5H9'/><rect class='bolt' x='-4' y='-4.5' width='8' height='9' rx='1'/>")) . '</g>';
    }
    // the ways in
    foreach ($p['ways'] as $k => $way) {
        if (($known !== null && !in_array($k, $known['ways'], true)) || !in_array($way['side'], ['n', 'e', 's', 'w'], true)) {
            continue;
        }
        $spot = score_wall($p, $way['room'], '.', $way['side']);
        if ($spot !== null) {
            $x = $spot[0] * $px;
            $y = $spot[1] * $px;
            $turn = ['n' => 180, 'e' => 270, 's' => 0, 'w' => 90][$way['side']];
            $out .= "<g class='bp-way' transform='translate({$x} {$y}) rotate({$turn})'><path class='gap' d='M-10 0H10'/><path class='go' d='M0 -11L-7 1H7z'/></g>";
        }
    }
    $mid = fn (string $r): float => ($box[$r][0] + $box[$r][2]) / 2 * $px;
    foreach ($p['rooms'] as $r => $room) {
        [$l, $t, $rgt, $b] = array_map(fn (int $n): int => $n * $px, $box[$r]);
        if (!in_array($r, $rooms, true)) {
            $out .= "<text class='bp-q' x='" . ($l + $rgt) / 2 . "' y='" . (($t + $b) / 2 + 9) . "'>?</text>";
            continue;
        }
        $words = $room['name'];
        $fit = max(6, (int)(($rgt - $l - 20) / 5.7));
        $lines = strlen($words) <= $fit ? [$words] : explode("\n", wordwrap($words, $fit, "\n"));
        $out .= "<text class='bp-name' x='" . ($l + 6) . "' y='" . ($t + 15) . "'><tspan class='bp-l'>{$r}</tspan> " . implode('', array_map(fn (string $s, int $i): string => $i === 0 ? e($s) : "<tspan x='" . ($l + 6) . "' dy='12'>" . e($s) . '</tspan>', $lines = array_slice($lines, 0, 2), array_keys($lines))) . '</text>';
        $mark = [];
        if ($r === $p['vault']['room']) {
            $v = (float)($show['vault'] ?? 0);
            $mark[] = "<g class='bp-wheel" . ($v >= 1 ? ' is-open' : '') . "'><circle r='9'/><path d='M0 -9V9M-9 0H9M-6.4 -6.4L6.4 6.4M-6.4 6.4L6.4 -6.4'/>" . ($v > 0 && $v < 1 ? "<circle class='part' r='12' pathLength='100' stroke-dasharray='" . round($v * 100) . " 100' transform='rotate(-90)'/>" : '') . '</g>';
        }
        if (in_array($r, $loot, true)) {
            $bags = 0;
            foreach ($p['loot'] as $k => $x) {
                $bags += $x['room'] === $r ? ($show['left'][$k] ?? $x['bags']) : 0;
            }
            if ($bags > 0) {
                $mark[] = "<g class='bp-bag'><path d='M-7 7C-10 -1 -4 -3 -3 -5L-5 -8H5L3 -5C4 -3 10 -1 7 7z'/><text y='5'>{$bags}</text></g>";
            }
            if ($r === $p['at'] && ($show['crown'] ?? true)) {
                $mark[] = "<path class='bp-crown' d='M0 -9L2.6 -3L9 -2.6L4 1.6L5.8 8L0 4.4L-5.8 8L-4 1.6L-9 -2.6L-2.6 -3z'/>";
            }
        }
        if (in_array($r, $p['cams'], true) && ($known === null || $known['cams'] || in_array($r, $seen, true))) {
            $mark[] = "<g class='bp-cam" . (($show['cams'] ?? true) ? '' : ' is-off') . "'><path class='sees' d='M-2 0L-16 9L-16 -7z'/><rect x='-3' y='-4' width='11' height='8' rx='1.5'/></g>";
        }
        if ($r === $p['desk'] && ($known === null || $known['staff'] || in_array($r, $seen, true))) {
            $mark[] = "<path class='bp-desk' d='M-8 -6H8V4H-8zM-3 8H3M0 4V8'/>";
        }
        foreach ($p['ways'] as $k => $way) {
            if ($way['room'] === $r && $way['side'] === '.' && ($known === null || in_array($k, $known['ways'], true))) {
                $mark[] = "<path class='bp-hole' d='M-8 -8H8V8H-8zM0 " . ($k === 'roof' ? '-5V4M-4 0L0 4.5L4 0' : '5V-4M-4 0L0 -4.5L4 0') . "'/>";
            }
        }
        $high = $b - $t >= 80;
        $top = $t + ($high ? 34 : 14) + (count($lines) > 1 && $high ? 8 : 0);
        foreach ($mark as $i => $m) {
            $out .= "<g transform='translate(" . ($high ? $l + 25 + $i * 25 : $rgt - 15 - $i * 24) . " {$top})'>{$m}</g>";
        }
    }
    // rounds the crew has seen, and everybody
    $spot = function (string $r, int $i, int $of) use ($box, $px): array {
        [$l, $t, $rgt, $b] = $box[$r];
        $step = min(23, (($rgt - $l) * $px - 20) / max(1, $of));
        return [round(($l + $rgt) / 2 * $px + ($i - ($of - 1) / 2) * $step, 1), $b * $px - 13];
    };
    foreach ($show['rounds'] ?? [] as $k) {
        $d = '';
        foreach ([...$p['guards'][$k]['round'], $p['guards'][$k]['round'][0]] as $i => $r) {
            $d .= ($i ? 'L' : 'M') . ($mid($r) + ($k - 1) * 9) . ' ' . (($box[$r][1] + $box[$r][3]) / 2 * $px + 6 + ($k - 1) * 7);
        }
        $out .= "<path class='bp-round r{$k}' d='{$d}'/>";
    }
    $tokens = [];
    foreach ($show['guards'] ?? [] as $k => $g) {
        $tokens[$g['at']][] = ['g', $k, $g];
    }
    foreach ($show['men'] ?? [] as $k => $m) {
        if ($m['st'] === 'in') {
            $tokens[$m['at']][] = ['m', $k, $m];
        }
    }
    foreach ($tokens as $r => $here) {
        foreach ($here as $i => [$sort, $k, $who]) {
            [$x, $y] = $spot((string)$r, $i, count($here));
            $from = ($show['moved'] ?? false) && $who['from'] !== '' && $who['from'] !== $r ? $spot($who['from'], 0, 1) : null;
            $out .= "<g class='bp-tok " . ($sort === 'g' ? 'bp-guard' . ($who['down'] !== '' ? ' is-down' : '') : 'bp-man' . ($who['you'] ? ' is-you' : '')) . ($from ? ' slides' : '') . "' data-tok='{$sort}{$k}' transform='translate({$x} {$y})'" . ($from ? " style='--fx:" . ($from[0] - $x) . 'px;--fy:' . ($from[1] - $y) . "px'" : '') . '><g>'
                . ($sort === 'g' ? "<path d='M0 -11L10 -3V6L0 11L-10 6V-3z'/>" : "<circle r='10'/>") . "<text y='4.5'>" . ($sort === 'g' ? chr(65 + $k) : $k) . '</text></g></g>';
        }
    }
    $centres = [];
    foreach ($box as $r => $_) {
        $centres[$r] = $spot((string)$r, 0, 1);
    }
    $grid = "<path class='bp-grid' d='" . implode('', array_map(fn (int $i): string => 'M' . $i * 40 . " 0V{$hgt}", range(1, 11))) . implode('', array_map(fn (int $i): string => 'M0 ' . $i * 40 . "H{$w}", range(1, 6))) . "'/>";
    $hatch = "<defs><pattern id='bp-h' width='7' height='7' patternUnits='userSpaceOnUse' patternTransform='rotate(45)'><path d='M0 0V7' class='bp-hatch'/></pattern></defs>";
    return "<svg class='bp' viewBox='-12 -12 " . ($w + 24) . ' ' . ($hgt + 24) . "' role='img' aria-label='" . e("The plan of {$p['name']}. " . score_in_words($p, $rooms, $show)) . "' data-spots='" . e((string)json_encode($centres)) . "'>{$hatch}{$grid}{$out}</svg>";
}

/** The drawing in words, for people who cannot see it. */
function score_in_words(array $p, array $rooms, array $show): string
{
    $out = 'Rooms you know: ' . implode(', ', array_map(fn (string $r): string => $p['rooms'][$r]['name'], $rooms)) . '. ';
    foreach ($show['men'] ?? [] as $k => $m) {
        $out .= $m['st'] === 'in' ? "Number {$k} is in: {$p['rooms'][$m['at']]['name']}. " : '';
    }
    foreach ($show['guards'] ?? [] as $k => $g) {
        $out .= 'Guard ' . chr(65 + $k) . ' is in: ' . $p['rooms'][$g['at']]['name'] . ($g['down'] !== '' ? ', out of it. ' : '. ');
    }
    return trim($out);
}

/** What the marks on the blueprint mean. */
function score_legend(): string
{
    $is = [["<path class='go' d='M10 3L3 15H17z'/>", 'way in'], ["<path class='bp-hole' transform='translate(10 10)' d='M-8 -8H8V8H-8zM0 -5V4M-4 0L0 4.5L4 0'/>", 'hatch'], ["<path class='lock' d='M1 10H19'/><rect class='bolt' x='6' y='6' width='8' height='8' rx='1'/>", 'locked'], ["<path class='steel' d='M1 7H19M1 13H19'/><rect class='bolt' x='6' y='5' width='8' height='10' rx='1'/>", 'steel'],
        ["<g class='bp-cam' transform='translate(11 10)'><path class='sees' d='M-2 0L-10 6V-6z'/><rect x='-3' y='-4' width='11' height='8' rx='1.5'/></g>", 'camera'], ["<path class='bp-desk' transform='translate(10 10)' d='M-8 -6H8V4H-8zM-3 8H3M0 4V8'/>", 'the cameras\' screens'],
        ["<path class='bp-crown' transform='translate(10 10)' d='M0 -9L2.6 -3L9 -2.6L4 1.6L5.8 8L0 4.4L-5.8 8L-4 1.6L-9 -2.6L-2.6 -3z'/>", 'the famous thing'], ["<path class='bp-g' d='M10 1L19 7V14L10 19L1 14V7z'/>", 'guard']];
    return "<ul class='s-key'>" . implode('', array_map(fn (array $k): string => "<li><svg class='bp-k' viewBox='0 0 20 20' width='20' height='20' aria-hidden='true'>{$k[0]}</svg>{$k[1]}</li>", $is)) . '</ul>';
}

/** Trophies and pieces on the wall at home, for home.php. '' when there is nothing on it. One query. */
function score_wall_html(int $userid, bool $mine): string
{
    global $db;
    $all = $db->all("SELECT `name`, `sort`, `job` FROM `v4_score_loot` WHERE `userid` = ? AND `place` = 'wall' ORDER BY `sort` = 'crown' DESC, `worth` DESC LIMIT 24", [$userid]);
    if (!$all) {
        return '';
    }
    $out = '';
    foreach ($all as $r) {
        $out .= "<li class='" . ($r['sort'] === 'crown' ? 'crown' : '') . "'>" . score_picture($r['sort'], $r['job']) . '<span>' . e($r['name']) . '</span></li>';
    }
    return "<link rel='stylesheet' href='css/page/score.css' /><section class='s-wall'><h4>On the wall</h4><ul class='s-hung'>{$out}</ul>" . ($mine ? "<p><a href='score.php?see=take'>Hang something, or sell it</a></p>" : '') . '</section>';
}

/** A small drawing of a stolen thing. $job: whose famous thing it is, for 'crown'. */
function score_picture(string $sort, string $job = ''): string
{
    $wheel = implode('', array_map(fn (int $i): string => "<path class='" . ($i % 2 ? 'd' : 'e') . "' transform='rotate(" . $i * 30 . " 32 26)' d='M32 26L27.3 8.600A18 18 0 0 1 36.700 8.600z'/>", range(0, 11)));
    $famous = [
        'meridew' => "<path class='c' d='M12 42H52V48H12z'/><path class='a' d='M14 40C14 24 21 17 32 17C43 17 50 24 50 40z'/><rect class='c' x='30' y='10' width='4' height='7'/><rect class='a' x='26' y='7' width='12' height='4' rx='2'/><path class='h' d='M20 36C20 28 24 23 29 21'/>",
        'corvane' => "<rect class='a' x='13' y='2' width='38' height='48'/><rect class='b' x='17' y='6' width='30' height='40'/><circle class='d' cx='32' cy='19' r='6.500'/><circle class='d' cx='32' cy='11.500' r='3'/><path class='e' d='M20 46C20 33 25 27 32 27C39 27 44 33 44 46z'/><path class='l' d='M32 29V44'/>",
        'ashmoor' => "<path class='c' d='M22 45H42V50H22z'/><path class='g' d='M18 10C6 8 8 26 22 25M46 10C58 8 56 26 42 25'/><path class='a' d='M17 6H47C47 24 41 32 34 33V41H40V45H24V41H30V33C23 32 17 24 17 6z'/><path class='h' d='M22 11C23 20 25 24 28 27'/>",
        'aurelia' => "<path class='e' d='M12 48V44H16V20C16 10 24 4 32 4C40 4 48 10 48 20V44H52V48z'/><circle class='p' cx='32' cy='21' r='11'/><path class='l' d='M32 21V13M32 21L38 24'/><path class='a' d='M26 43C26 37 28 35 32 35C36 35 38 37 38 43z'/>",
        'mint' => "<rect class='c' x='6' y='11' width='52' height='30' rx='2'/><rect class='s' x='10' y='15' width='44' height='22'/><circle class='s' cx='32' cy='26' r='8'/><text x='32' y='31'>9</text><path class='s' d='M14 20H20M14 32H20M44 20H50M44 32H50'/>",
        'halcyon' => "<circle class='a' cx='32' cy='26' r='22'/>{$wheel}<circle class='a' cx='32' cy='26' r='8'/><circle class='d' cx='32' cy='26' r='3'/><circle class='p' cx='43' cy='14' r='2.500'/>",
        'greywater' => "<path class='g' d='M18 26A8 8 0 1 0 18 25.900M26 26H56M47 26V36M54 26V35'/><text x='18' y='29.500' class='n'>9</text>",
        'hardcastle' => "<path class='d' d='M12 5H48C51 5 52 7 52 9V47H16C13 47 12 45 12 43z'/><path class='p' d='M15 42H49V45H17C15.500 45 15 44 15 42z'/><path class='g2' d='M19 5V41M26 14H44M26 20H40'/><rect class='a' x='46' y='21' width='9' height='8' rx='1'/>",
        'evangeline' => "<path class='a' d='M10 42L6 14L20 26L32 6L44 26L58 14L54 42z'/><path class='c' d='M10 44H54V49H10z'/><circle class='r' cx='32' cy='33' r='4'/><circle class='a' cx='6' cy='12' r='3'/><circle class='a' cx='32' cy='5' r='3'/><circle class='a' cx='58' cy='12' r='3'/>",
    ];
    $d = ['stone' => "<path class='a' d='M14 20L22 11H42L50 20L32 44z'/><path class='l' d='M14 20H50M22 11L27 20L32 44L37 20L42 11'/>", 'picture' => "<rect class='a' x='10' y='8' width='44' height='38'/><rect class='b' x='15' y='13' width='34' height='28'/><path class='c' d='M15 41L27 26L35 34L41 29L49 38V41z'/><circle class='a' cx='40' cy='20' r='3'/>",
        'paper' => "<path class='c' d='M18 7H40L48 15V47H18z'/><path class='l' d='M24 21H42M24 28H42M24 35H35'/><circle class='a' cx='40' cy='40' r='5'/>", 'metal' => "<path class='a' d='M8 44L13 32H31L36 44zM30 44L35 32H53L58 44zM19 30L24 18H42L47 30z'/>", 'curio' => "<path class='a' d='M24 8H40V13C40 19 46 21 46 31C46 41 39 45 32 45C25 45 18 41 18 31C18 21 24 19 24 13z'/><path class='l' d='M19 26H45M19 34H45'/>",
        'crown' => "<path class='c' d='M14 40H50V48H14z'/><path class='a' d='M32 5L37 17L50 18L40 26L43.500 39L32 32L20.500 39L24 26L14 18L27 17z'/>"];
    return "<svg class='s-pic' viewBox='0 0 64 52' width='64' height='52' aria-hidden='true'>" . ($sort === 'crown' && isset($famous[$job]) ? $famous[$job] : $d[$sort] ?? $d['curio']) . '</svg>';
}
