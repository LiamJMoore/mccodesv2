<?php
declare(strict_types=1);

/**
 * LMCodes: how a home is shown. loft_draw() is the room drawn from plain blocks as an SVG, which is what stands on the page before the real
 * one has loaded, in its place where WebGL 2 is missing, and on the front page. loft_scene() is everything js/loft/room.js needs.
 */

/** The hour outside, in words. */
const MCC_LOFT_HOURS = ['dawn' => 'getting light', 'day' => 'daytime', 'dusk' => 'getting dark', 'night' => 'night', 'deep' => 'the small hours'];

/** The furniture of a show home or a resident's, as rows like those of v4_loft_things. */
function loft_parse(string $list): array
{
    $out = [];
    foreach (explode(' ', trim($list)) as $i => $t) {
        if (preg_match('/^(\w+):(\d+)@(\d+),(\d+)\/([0-3])$/', $t, $m) && isset(loft_book()[$m[1]])) {
            $out[$i + 1] = ['id' => $i + 1, 'userid' => 0, 'kind' => $m[1], 'col' => (int)$m[2], 'placed' => 1, 'x' => (int)$m[3], 'y' => (int)$m[4], 'turn' => (int)$m[5], 'how' => 'new', 'by_id' => 0, 'by_who' => '', 'paid' => 0, 'got' => 0];
        }
    }
    return $out;
}

/** The show homes: who => [shape, wall, floor, name, line, list]. */
function loft_shows(): array
{
    static $s = null;
    return $s ??= require dirname(__DIR__) . '/loft/shows.php';
}

/** A character's home as a row like loft_of()'s, or null. */
function loft_show(string $who): ?array
{
    $s = loft_shows()[$who] ?? null;
    return $s === null ? null : ['userid' => 0, 'who' => $who, 'city' => (int)(souls_person($who)['city'] ?? 1), 'shape' => $s[0], 'wall' => $s[1], 'floor' => $s[2], 'name' => $s[3], 'line' => $s[4], 'door' => 'latch', 'stars' => 0, 'votes' => 0, 'score' => 0];
}

/**
 * Where a resident lives: worked out from who they are, so it is the same every time and there is nothing to keep. [home, things].
 * What they own goes with their number, not with their purse: it is a room to look at.
 */
function loft_resident(array $u): array
{
    $r = art_random((int)$u['userid'] * 7919 + 11);
    $shape = ['rented', 'rented', 'flat', 'flat', 'studio'][$r(0, 4)];
    $style = array_keys(MCC_LOFT_STYLES)[$r(0, 5)];
    $walls = ['sprig', 'cream', 'white', 'stripe', 'oxblood', 'bottle'];
    $home = ['userid' => (int)$u['userid'], 'city' => (int)$u['location'], 'shape' => $shape, 'wall' => $walls[$r(0, 5)], 'floor' => 'boards', 'name' => '', 'door' => 'latch', 'stars' => 0, 'votes' => 0, 'score' => 0];
    $book = loft_book();
    $pick = function (string $group, int $most) use ($book, $style, $r): string {
        $all = array_keys(array_filter($book, fn (array $b): bool => $b['group'] === $group && $b['price'] <= $most && !$b['gift']));
        $mine = array_values(array_filter($all, fn (string $k): bool => $book[$k]['style'] === $style));
        $from = $mine && $r(0, 2) > 0 ? $mine : $all;
        return $from[$r(0, count($from) - 1)];
    };
    $things = [];
    foreach (['rugs', 'beds', 'seats', 'tables', 'cases', 'seats', 'lamps', 'play', 'green', 'windows', 'walls', 'small', 'small', 'lamps', 'walls', 'green'] as $i => $group) {
        $kind = $pick($group, $shape === 'studio' ? 24000 : 12000);
        $at = loft_spot($shape, $things, $kind);
        if ($at !== null && !in_array($kind, array_column($things, 'kind'), true)) {
            $things[$i + 1] = ['id' => $i + 1, 'userid' => 0, 'kind' => $kind, 'col' => $r(0, count($book[$kind]['cols']) - 1), 'placed' => 1, 'x' => $at[0], 'y' => $at[1], 'turn' => $at[2], 'how' => 'new', 'by_id' => 0, 'by_who' => '', 'paid' => 0, 'got' => 0];
        }
    }
    return [$home, $things];
}

/** How high a thing stands: on the highest table under it, or on the floor. */
function loft_lift(array $thing, array $out): int
{
    if (loft_book()[$thing['kind']]['layer'] !== 'top') {
        return 0;
    }
    $up = 0;
    $r = loft_rect($thing['kind'], $thing['x'], $thing['y'], $thing['turn']);
    foreach ($out as $t) {
        $top = loft_book()[$t['kind']]['top'];
        if ($top > $up && loft_meet($r, loft_rect($t['kind'], $t['x'], $t['y'], $t['turn']))) {
            $up = $top;
        }
    }
    return $up;
}

function loft_ink(string $c, array $b, int $col): string
{
    return $c === '0' ? MCC_LOFT_COLOURS[$b['cols'][$col] ?? $b['cols'][0]] : MCC_LOFT_INK[$c];
}

/** One block of a drawing: its top, its front and its side. $r is [x, z, up, w, d, h], from its corner. */
function loft_block(array $r, string $c, bool $lit = false): string
{
    [$x, $z, $y, $w, $d, $h] = $r;
    $p = fn (float $x, float $y, float $z): string => round(($x - $z) * .87) . ' ' . round(($x + $z) * .5 - $y);
    $a = $p($x, $y + $h, $z);
    $b = $p($x + $w, $y + $h, $z);
    $e = $p($x + $w, $y + $h, $z + $d);
    $f = $p($x, $y + $h, $z + $d);
    $o = "<path d='M{$a}L{$b}L{$e}L{$f}z' fill='" . ($lit ? '#FFE7AE' : art_mix($c, '#FFE7B8', 26)) . "'/>";
    if ($h > 1) {
        $g = $p($x, $y, $z + $d);
        $i = $p($x + $w, $y, $z + $d);
        $j = $p($x + $w, $y, $z);
        $o .= "<path d='M{$f}L{$e}L{$i}L{$g}z' fill='" . ($lit ? '#FFD27A' : art_mix($c, '#120E14', 16)) . "'/><path d='M{$e}L{$b}L{$j}L{$i}z' fill='" . ($lit ? '#E9B45A' : art_mix($c, '#0E0C14', 46)) . "'/>";
    }
    return $o;
}

/** The blocks of one thing, turned and in place, back to front. $x and $z are its corner in centimetres. */
function loft_blocks(string $kind, int $col, int $turn, int $x, int $z, int $up): string
{
    $b = loft_book()[$kind];
    [$cw, $cd] = $turn % 2 === 1 ? [$b['d'] * 25, $b['w'] * 25] : [$b['w'] * 25, $b['d'] * 25];
    $out = [];
    foreach ($b['solids'] as $i => [$c, $bx, $bz, $by, $w, $d, $h]) {
        [$px, $pz] = [[$bx, $bz], [$bz, -$bx], [-$bx, -$bz], [-$bz, $bx]][$turn];
        if ($turn % 2 === 1) {
            [$w, $d] = [$d, $w];
        }
        $out[] = [$px + $pz + $by * 1.2, $i, loft_block([$x + $cw + $px - $w / 2, $z + $cd + $pz - $d / 2, $up + $by, $w, $d, $h], loft_ink($c, $b, $col), $c === 'l')];
    }
    usort($out, fn (array $a, array $b): int => $a[0] <=> $b[0] ?: $a[1] <=> $b[1]);
    return implode('', array_column($out, 2));
}

/** One piece from the book, drawn. For a reader of the page it is decoration: the name stands beside it. */
function loft_draw_piece(string $kind, int $col = 0, int $size = 96): string
{
    $b = loft_book()[$kind];
    $lo = min(array_map(fn (array $s): int => $s[3], $b['solids']));
    [$w, $d] = [$b['w'] * 50, $b['d'] * 50];
    $h = $b['tall'] - $lo;
    $l = (int)round(-$d * .87) - 6;
    $wide = (int)round(($w + $d) * .87) + 12;
    $high = (int)round(($w + $d) * .5 + $h) + 12;
    $s = max($wide, $high);
    return "<svg class='piece' width='{$size}' height='{$size}' viewBox='" . ($l - intdiv($s - $wide, 2)) . ' ' . (-$h - 6 - intdiv($s - $high, 2)) . " {$s} {$s}' aria-hidden='true' focusable='false'>" . loft_blocks($kind, $col, 0, 0, 0, -$lo) . '</svg>';
}

/** A whole room, drawn, in the hour and weather of its city. $small leaves out what stands on tables. $alt '' makes it decoration. */
function loft_draw(array $home, array $things, string $alt = '', bool $small = false): string
{
    $s = MCC_LOFT_SHAPES[$home['shape']];
    [$w, $d, $h] = [$s['w'] * 50, $s['d'] * 50, min(330, $s['h'])];
    $wall = MCC_LOFT_WALLS[$home['wall']][2];
    $floor = MCC_LOFT_FLOORS[$home['floor']][2];
    $sky = art_sky(art_hour(), weather_at($home['city'])['key']);
    $p = fn (float $x, float $y, float $z): string => round(($x - $z) * .87) . ' ' . round(($x + $z) * .5 - $y);
    $quad = fn (array $q, string $c, string $more = ''): string => "<path d='M" . implode('L', $q) . "z' fill='{$c}'{$more}/>";
    $o = $quad([$p(0, 0, 0), $p($w, 0, 0), $p($w, 0, $d), $p(0, 0, $d)], $floor);
    $lines = '';
    for ($z = 50; $z < $d; $z += 50) {
        $lines .= 'M' . $p(0, 0, $z) . 'L' . $p($w, 0, $z);
    }
    $o .= "<path d='{$lines}' stroke='#000' stroke-opacity='.16' stroke-width='2' fill='none'/>";
    $o .= $quad([$p(0, 0, 0), $p($w, 0, 0), $p($w, $h, 0), $p(0, $h, 0)], $wall) . $quad([$p(0, 0, 0), $p(0, 0, $d), $p(0, $h, $d), $p(0, $h, 0)], art_mix($wall, '#0E0C14', 34));
    $r = art_random($home['userid'] * 31 + $home['city'] * 7 + $s['up']);
    foreach ($s['panes'] as [$on, $a, $b, $lo, $hi]) {
        if ($on !== 'back' && $on !== 'left') {
            continue;
        }
        $hi = min($hi, $h - 12);
        $at = fn (float $u, float $v): string => $on === 'back' ? $p($u, $v, 0) : $p(0, $v, $u);
        $pane = fn (float $u, float $v, float $uu, float $vv): array => [$at($u, $v), $at($uu, $v), $at($uu, $vv), $at($u, $vv)];
        $mid = $lo + ($hi - $lo) * .45;
        $o .= $quad($pane($a, $mid, $b, $hi), $sky[0]) . $quad($pane($a, $lo, $b, $mid), art_mix($sky[1], $sky[2], 45));
        $lights = '';
        for ($u = $a; $u < $b - 8; $u += $n) {                // the street over the way, cut off by the frame
            $n = min($b - $u, $r(26, 60));
            $top = $lo + ($hi - $lo) * $r(18, $s['up'] > 60 ? 48 : 74) / 100;
            $o .= $quad($pane($u, $lo, $u + $n, $top), $sky[3 + $r(0, 1)]);
            for ($v = $lo + 12; $v < $top - 10; $v += 18) {
                for ($q = $u + 5; $q < $u + $n - 7; $q += 11) {
                    $lights .= $r(1, 100) <= $sky[6] ? 'M' . implode('L', $pane($q, $v, $q + 5, $v + 8)) . 'z' : '';
                }
            }
        }
        $o .= "<path d='{$lights}' fill='{$sky[5]}'/>";
        $bars = '';
        for ($u = $a; $u <= $b; $u += ($b - $a) / max(1, round(($b - $a) / 90))) {
            $bars .= 'M' . $at($u, $lo) . 'L' . $at($u, $hi);
        }
        $o .= "<path d='{$bars}M" . $at($a, $lo) . 'L' . $at($b, $lo) . 'M' . $at($a, $hi) . 'L' . $at($b, $hi) . "' stroke='#17151A' stroke-width='6' fill='none'/>";
    }
    [$f, $n, $sort] = $s['fire'];
    [$fz, $fd] = [$f * 50, $n * 50];
    $stone = ['stove' => '#2B2A2E', 'brick' => '#6A4234', 'deco' => '#26252B', 'marble' => '#B9B4AA'][$sort];
    $o .= loft_block([0, $fz, 0, 40, $fd, 112], $stone) . $quad([$p(40, 10, $fz + $fd * .25), $p(40, 10, $fz + $fd * .75), $p(40, 66, $fz + $fd * .75), $p(40, 66, $fz + $fd * .25)], '#1A0D0A')
        . $quad([$p(40, 12, $fz + $fd * .34), $p(40, 12, $fz + $fd * .66), $p(40, 46, $fz + $fd * .5)], '#FF9A3C');
    $rows = [];
    foreach ($things as $t) {
        $b = loft_book()[$t['kind']];
        if ($small && $b['layer'] === 'top') {
            continue;
        }
        $q = loft_rect($t['kind'], $t['x'], $t['y'], $t['turn']);
        $layer = ['rug' => 0, 'wall' => 1, 'glass' => 1][$b['layer']] ?? 2;
        if ($t['turn'] === 3 && $layer === 1) {
            continue;                                         // on the wall nearest to us, which is not there
        }
        $rows[] = [$layer, $q[0] + $q[1] + ($q[2] + $q[3]) / 2 + ($b['layer'] === 'top' ? 1 : ($b['layer'] === 'ceil' ? 60 : 0)), loft_blocks($t['kind'], $t['col'], $t['turn'], $q[0] * 50, $q[1] * 50, loft_lift($t, $things))];
    }
    foreach ($s['posts'] as [$x, $y]) {
        $rows[] = [2, $x + $y + 1, loft_block([$x * 50 + 14, $y * 50 + 14, 0, 22, 22, $h], '#3A3B40')];
    }
    usort($rows, fn (array $a, array $b): int => $a[0] <=> $b[0] ?: $a[1] <=> $b[1]);
    $o .= implode('', array_column($rows, 2));
    $l = (int)round(-$d * .87) - 10;
    return "<svg class='loft-drawn' viewBox='{$l} " . (-$h - 10) . ' ' . ((int)round(($w + $d) * .87) + 20) . ' ' . ((int)round(($w + $d) * .5) + $h + 20) . "' " . ($alt === '' ? "aria-hidden='true' focusable='false'" : "role='img' aria-label='" . e($alt) . "'") . ">{$o}</svg>";
}

/** What there is in a room, in words, for a picture's label. */
function loft_words(array $things): string
{
    $n = array_count_values(array_map(fn (array $t): string => $t['kind'], $things));
    arsort($n);
    uksort($n, fn (string $a, string $b): int => loft_book()[$b]['price'] <=> loft_book()[$a]['price']);
    $some = array_map(fn (string $k): string => lcfirst(loft_name($k)), array_slice(array_keys($n), 0, 6));
    return $some ? implode(', ', $some) . (count($n) > 6 ? ' and ' . (count($n) - 6) . ' more' : '') : 'nothing yet';
}

/** The colours a figure is dressed in: a player's from their portrait, a character's from theirs. */
function loft_dress(string|int $who): array
{
    if (is_int($who)) {
        $c = look_colours($who);
        return ['skin' => $c['skin'], 'hair' => $c['hair'], 'coat' => $c['coat'], 'dark' => $c['dark'], 'hat' => $c['hat'], 'band' => $c['band'], 'kind' => $c['kind']];
    }
    $l = souls_look($who);
    preg_match_all('/fill=\'(#[0-9A-F]{6})\'/i', $l['coat'] ?? '', $m);
    $coat = $m[1][0] ?? '#3A3B46';
    return ['skin' => MCC_SOULS_SKIN[$l['skin'] ?? 'fair'][0], 'hair' => $l['brow'] ?? '#2A2220', 'coat' => $coat, 'dark' => art_mix($coat, '#120E14', 45), 'hat' => '#141416', 'band' => '#B98A3A', 'kind' => (souls_person($who)['they'] ?? 'he') === 'she' ? 3 : 4];
}

/**
 * The room for js/loft/room.js. $yours is what the owner has done (loft_deeds()), $people who is in it: [key, name, dress, place] with place 'host', 'guest'
 * or 'pet'. Colours are hex, lengths centimetres.
 */
function loft_scene(array $home, array $things, array $deeds = [], array $people = [], bool $party = false): array
{
    $s = MCC_LOFT_SHAPES[$home['shape']];
    $w = weather_at($home['city']);
    $hour = art_hour();
    $kinds = [];
    foreach ($things as $t) {
        $b = loft_book()[$t['kind']];
        $kinds[$t['kind']] ??= ['name' => $b['name'], 'w' => $b['w'], 'd' => $b['d'], 'layer' => $b['layer'], 'top' => $b['top'], 'tall' => $b['tall'], 'cols' => array_map(fn (string $c): string => MCC_LOFT_COLOURS[$c], $b['cols']), 'solids' => $b['solids']];
    }
    return ['home' => $home['userid'], 'shape' => $home['shape'], 'w' => $s['w'], 'd' => $s['d'], 'h' => $s['h'], 'up' => $s['up'], 'panes' => $s['panes'], 'fire' => $s['fire'], 'posts' => $s['posts'], 'wall' => $home['wall'], 'floor' => $home['floor'],
        'city' => $home['city'], 'sky' => array_slice(art_sky($hour, $w['key']), 0, 8), 'hour' => $hour, 'weather' => $w['as'], 'temp' => $w['temp'], 'out' => (happening_now()['key'] ?? '') === 'blackout', 'party' => $party, 'kinds' => (object)$kinds,
        'things' => array_values(array_map(fn (array $t): array => [$t['id'], $t['kind'], $t['col'], $t['placed'], $t['x'], $t['y'], $t['turn']], $things)), 'deeds' => (object)$deeds, 'people' => $people, 'ink' => MCC_LOFT_INK];
}

/** What a player has really done, for the shelves: SVGs of trophies, relics and medals, their car, the sign of their club, their pet, their portrait. Six queries. */
function loft_deeds(int $userid): array
{
    $out = ['face' => html_entity_decode(art_face_url($userid)), 'trophies' => [], 'relics' => [], 'medals' => []];
    foreach (array_slice(score_loot($userid)['wall'], 0, 8) as $r) {
        $out['trophies'][] = score_picture($r['sort'], (string)$r['job']);
    }
    $relics = relics_of($userid);
    uasort($relics, fn (array $a, array $b): int => $b['shown'] <=> $a['shown']);
    foreach (array_slice(array_keys($relics), 0, 6) as $key) {
        $out['relics'][] = relic_svg($key, 96);
    }
    $earned = achievements_public(achievements_earned($userid));
    arsort($earned);
    foreach (array_slice(array_keys(array_intersect_key($earned, medal_metals())), 0, 8) as $key) {
        $out['medals'][] = medal_svg($key);
    }
    $cars = motors_cars($userid);
    if ($cars) {
        usort($cars, fn (array $a, array $b): int => (MCC_MOTORS_MODELS[$b['model']][1] ?? 0) <=> (MCC_MOTORS_MODELS[$a['model']][1] ?? 0));
        $m = MCC_MOTORS_MODELS[$cars[0]['model']] ?? null;
        if ($m !== null) {
            $out['car'] = [$m[0], $m[2], MCC_MOTORS_PAINTS[$cars[0]['paint']][1] ?? '#26272D'];
        }
    }
    $club = club_of($userid);
    if ($club !== null) {
        $sign = is_array($club['sign']) ? $club['sign'] : [];
        $out['club'] = [(string)$club['name'], (string)($sign['colour'] ?? '#F2555A'), $club['dark'] ? 0 : 1];
    }
    $pet = pet_of($userid);
    if ($pet !== null) {
        $out['pet'] = [(string)$pet['type'], (string)$pet['name']];
    }
    return $out;
}
