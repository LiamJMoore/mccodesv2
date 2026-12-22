<?php
declare(strict_types=1);

/**
 * LMCodes: the drawing of a job on paper. Every mark is a <symbol>, printed once a page by draft_symbols(), so that what PHP draws here and
 * what js/page/vaults.js draws in the editor and during a night are the same marks. A square is 20 units; colours are in css/page/vaults.css.
 */
const MCC_DRAFT_PX = 20;

/** The marks. Doors and glass are drawn for a wall that runs left to right; people and cameras look up. */
function draft_symbols(): string
{
    $s = [
        'd' => "<path class='vp-gap' d='M-10 -10H10V10H-10z'/><path class='vp-jamb' d='M-9.200 -10V10M9.200 -10V10'/><path class='vp-leaf' d='M-8 -1.800H8V1.800H-8z'/>",
        'dopen' => "<path class='vp-gap' d='M-10 -10H10V10H-10z'/><path class='vp-jamb' d='M-9.200 -10V10M9.200 -10V10'/><path class='vp-swing' d='M-8 0V-9A9 9 0 0 1 1 0'/><path class='vp-leaf' d='M-9 -9H-6V0H-9z'/>",
        'l' => "<path class='vp-gap' d='M-10 -10H10V10H-10z'/><path class='vp-jamb' d='M-9.200 -10V10M9.200 -10V10'/><path class='vp-lock' d='M-8 -2.500H8V2.500H-8z'/><path class='vp-lock vp-ink' d='M-4 -5H4V5.500H-4z'/><path class='vp-dark' d='M-1.500 -1.500A1.700 1.700 0 1 1 1.500 -1.500L1.800 3H-1.800z'/>",
        's' => "<path class='vp-gap' d='M-10 -10H10V10H-10z'/><path class='vp-jamb' d='M-9.200 -10V10M9.200 -10V10'/><path class='vp-steel vp-ink' d='M-9 -5H9V5H-9z'/><path class='vp-line' d='M-9 0H9M0 -5V5'/><path class='vp-dark' d='M-6 -3H-4.500V-1.500H-6zM4.500 -3H6V-1.500H4.500zM-6 1.500H-4.500V3H-6zM4.500 1.500H6V3H4.500z'/>",
        'g' => "<path class='vp-gap' d='M-10 -10H10V10H-10z'/><path class='vp-glass' d='M-10 -4H10V4H-10z'/><path class='vp-shine' d='M-6 3L-1 -3M0 3L5 -3'/>",
        'V' => "<path class='vp-safe vp-ink' d='M-9 -9H9V9H-9z'/><circle class='vp-dial' r='5.500'/><path class='vp-dial' d='M0 -7.500V7.500M-7.500 0H7.500'/><circle class='vp-hub' r='2'/>",
        'Vopen' => "<path class='vp-hollow vp-ink' d='M-9 -9H9V9H-9z'/><path class='vp-safe vp-ink' d='M-9 -9L-3 -6V6L-9 9z'/>",
        'K' => "<path class='vp-key' d='M-7.500 0A3.500 3.500 0 1 0 -0.500 0A3.500 3.500 0 1 0 -7.500 0M-0.500 0H8M5 0V4M7.800 0V3'/>",
        'P' => "<path class='vp-box vp-ink' d='M-7 -9H7V9H-7z'/><path class='vp-slot' d='M-2 -5H2V5H-2z'/><path class='vp-lever' d='M-4.500 -5.500H4.500V-1.500H-4.500z'/>",
        'Pdown' => "<path class='vp-box vp-ink' d='M-7 -9H7V9H-7z'/><path class='vp-slot' d='M-2 -5H2V5H-2z'/><path class='vp-lever vp-off' d='M-4.500 1.500H4.500V5.500H-4.500z'/>",
        'E' => "<path class='vp-gap' d='M-10 -10H10V10H-10z'/><path class='vp-go' d='M0 -8L7 1H2.500V8H-2.500V1H-7z'/>",
        'X' => "<path class='vp-gap' d='M-10 -10H10V10H-10z'/><path class='vp-out' d='M0 8L7 -1H2.500V-8H-2.500V-1H-7z'/>",
        't' => "<path class='vp-plate' d='M-7 -7H7V7H-7z'/><path class='vp-bell' d='M-4.500 3.500C-3 2 -3.500 -4 0 -4C3.500 -4 3 2 4.500 3.500zM-1.300 5H1.300M0 -4V-5.500'/>",
        'b' => "<path class='vp-plank' d='M-8 -6H8V-1H-8zM-8 1H8V6H-8z'/><path class='vp-crack' d='M-2 -6L0 -3.500L-1.500 -1M3 1L1.500 3.500L3.500 6'/>",
        'cam' => "<path class='vp-cam vp-ink' d='M-4.500 7H4.500V-3H-4.500z'/><path class='vp-lens vp-ink' d='M-3 -3L-5 -8H5L3 -3z'/><circle class='vp-lamp' cy='3' r='1.600'/>",
        'guard' => "<ellipse class='vp-body vp-ink' cy='1.500' rx='8.500' ry='5'/><circle class='vp-head vp-ink' cy='0' r='4.600'/><path class='vp-peak' d='M-4 -2.500C-2.500 -7.500 2.500 -7.500 4 -2.500z'/>",
        'me' => "<ellipse class='vp-coat vp-ink' cy='1.500' rx='7.500' ry='4.800'/><circle class='vp-brim vp-ink' r='5.600'/><circle class='vp-crown' r='3.200'/>",
        'coin' => "<circle class='vp-coin vp-ink' r='4'/><path class='vp-line' d='M0 -2V2'/>",
        'ghost' => "<path class='vp-ghost' d='M0 -6L5.500 5L0 2.500L-5.500 5z'/>",
        'fell' => "<path class='vp-fell' d='M-5 -5L5 5M5 -5L-5 5'/>",
    ];
    $out = '';
    foreach ($s as $k => $d) {
        $out .= "<symbol id='vp-{$k}' overflow='visible'>{$d}</symbol>";
    }
    return "<svg class='vp-defs' width='0' height='0' aria-hidden='true' focusable='false'>{$out}<defs><pattern id='vp-hatch' width='5' height='5' patternUnits='userSpaceOnUse' patternTransform='rotate(45)'><path class='vp-poche' d='M0 0V5'/></pattern>"
        . "<pattern id='vp-eye' width='4' height='4' patternUnits='userSpaceOnUse' patternTransform='rotate(-45)'><path class='vp-ray' d='M0 0V4'/></pattern></defs></svg>";
}

/** One mark on one square. $dir is a quarter turn clockwise for each. */
function draft_use(string $mark, int $at, int $dir = 0, string $class = '', string $data = ''): string
{
    $x = ($at % MCC_DRAFT_W) * MCC_DRAFT_PX + 10;
    $y = intdiv($at, MCC_DRAFT_W) * MCC_DRAFT_PX + 10;
    return '<use' . ($class !== '' ? " class='{$class}'" : '') . " href='#vp-{$mark}' transform='translate({$x} {$y})" . ($dir % 4 ? ' rotate(' . $dir % 4 * 90 . ')' : '') . "'{$data}/>";
}

/** Squares as one path. */
function draft_cells(array $cells): string
{
    return implode('', array_map(fn (int $c): string => 'M' . $c % MCC_DRAFT_W * MCC_DRAFT_PX . ' ' . intdiv($c, MCC_DRAFT_W) * MCC_DRAFT_PX . 'h20v20h-20z', $cells));
}

/** Whether a door or a pane in this square stands in a wall that runs up and down. */
function draft_upright(string $map, int $at): bool
{
    $solid = fn (int $d): int => ($n = draft_next($at, $d)) < 0 || str_contains('#=dlsVP', $map[$n]) ? 1 : 0;
    return $solid(0) + $solid(2) > $solid(1) + $solid(3);
}

/** The building: walls, doors and what is fixed to them. $open: squares whose door stands open, $v: the vault is empty, $p: the switch is down. */
function draft_building(string $map, array $open = [], bool $v = false, bool $p = false): string
{
    $size = MCC_DRAFT_W * MCC_DRAFT_H;
    $wall = array_values(array_filter(range(0, $size - 1), fn (int $c): bool => $map[$c] === '#'));
    $edge = '';
    foreach ($wall as $c) {
        $x = $c % MCC_DRAFT_W * MCC_DRAFT_PX;
        $y = intdiv($c, MCC_DRAFT_W) * MCC_DRAFT_PX;
        foreach (["M{$x} {$y}h20", 'M' . $x + 20 . " {$y}v20", "M{$x} " . $y + 20 . 'h20', "M{$x} {$y}v20"] as $d => $line) {
            $n = draft_next($c, $d);
            $edge .= $n >= 0 && $map[$n] !== '#' ? $line : '';
        }
    }
    $marks = '';
    for ($c = 0; $c < $size; $c++) {
        $tile = $map[$c];
        if ($tile === '.' || $tile === '#') {
            continue;
        }
        $turn = match ($tile) {
            'd', 'l', 's', '=' => draft_upright($map, $c) ? 1 : 0,
            'E', 'X' => array_values(array_filter([2, 3, 0, 1], fn (int $d): bool => draft_next($c, ($d + 2) % 4) < 0))[0] ?? 0,
            default => 0,
        };
        $mark = $tile === '=' ? 'g' : $tile;
        if (isset($open[$c]) && str_contains('dls', $tile)) {
            $mark = 'dopen';
        }
        $marks .= draft_use(($tile === 'V' && $v) ? 'Vopen' : (($tile === 'P' && $p) ? 'Pdown' : $mark), $c, $turn, '', " data-c='{$c}'");
    }
    $lines = implode('', array_map(fn (int $i): string => 'M' . $i * 20 . ' 0V280', range(1, 11))) . implode('', array_map(fn (int $i): string => 'M0 ' . $i * 20 . 'H240', range(1, 13)));
    $d = draft_cells($wall);
    return "<path class='vp-floor' d='M0 0H240V280H0z'/><path class='vp-grid' d='{$lines}'/><path class='vp-wall' d='{$d}'/><path class='vp-hatch' d='{$d}'/><path class='vp-edge' d='{$edge}'/><path class='vp-frame' d='M0 0H240V280H0z'/><g data-l='marks'>{$marks}</g>";
}

/**
 * The whole drawing. $show: 'watch' => the guards and cameras of a view, 'me' => [square, way], 'traps' => [[square, letter]], 'open', 'loot', 'pulled',
 * 'fell' => [square => how many were caught there], 'says' => what it is, in words, 'work' => [[square, turns done]].
 */
function draft_svg(string $map, array $show = [], string $more = ''): string
{
    $sees = [];
    $who = $trail = $next = '';
    foreach ($show['watch'] ?? [] as $k => $w) {
        $sees = [...$sees, ...$w['sees'] ?? []];
        $who .= draft_token($w['k'] === 'g' ? 'guard' : 'cam', $w['at'], $w['dir'], "data-w='{$k}'" . (($w['hark'] ?? 0) > 0 ? " class='harks'" : ''));
        if (isset($w['next']) && ($w['next'][0] !== $w['at'] || $w['next'][1] !== $w['dir'])) {
            $next .= draft_use('ghost', $w['next'][0], $w['next'][1]);
        }
        $trail .= count($w['trail'] ?? []) > 1 ? "<path d='" . draft_line($w['trail']) . "'/>" : '';
    }
    $fell = '';
    foreach ($show['fell'] ?? [] as $c => $n) {
        $fell .= "<circle class='vp-heat' cx='" . ($c % MCC_DRAFT_W * 20 + 10) . "' cy='" . (intdiv($c, MCC_DRAFT_W) * 20 + 10) . "' r='" . min(16, 6 + 2 * (int)round(sqrt($n * 4))) . "'/>" . draft_use('fell', $c) ;
    }
    $traps = implode('', array_map(fn (array $t): string => draft_use($t[1], $t[0]), $show['traps'] ?? []));
    return "<svg class='vp' viewBox='-6 -6 252 292' role='img' aria-label='" . e($show['says'] ?? 'A plan') . "'>" . "<g data-l='floor'>" . draft_building($map, $show['open'] ?? [], $show['loot'] ?? false, $show['pulled'] ?? false) . '</g>'
        . "<g data-l='traps'>{$traps}</g><g data-l='trail' class='vp-trail'>{$trail}</g><path data-l='sees' class='vp-sees' d='" . draft_cells(array_values(array_unique($sees))) . "'/><g data-l='fell'>{$fell}</g><g data-l='next'>{$next}</g><g data-l='watch'>{$who}</g><g data-l='me'>"
        . (isset($show['me']) ? draft_token('me', $show['me'][0], $show['me'][1], "data-me='1'") : '') . "</g><g data-l='over'></g>{$more}</svg>";
}

/** Somebody who moves: a group that slides, and in it one that turns, so a browser can animate the two. */
function draft_token(string $mark, int $at, int $dir, string $data): string
{
    return "<g {$data} style='transform:translate(" . ($at % MCC_DRAFT_W * 20 + 10) . 'px,' . (intdiv($at, MCC_DRAFT_W) * 20 + 10) . "px)'><g style='transform:rotate(" . $dir * 90 . "deg)'><use href='#vp-{$mark}'/></g></g>";
}

function draft_line(array $cells): string
{
    $out = '';
    foreach ($cells as $i => $c) {
        $out .= ($i ? (draft_way($cells[$i - 1], $c) < 0 ? 'M' : 'L') : 'M') . ($c % MCC_DRAFT_W * 20 + 10) . ' ' . (intdiv($c, MCC_DRAFT_W) * 20 + 10);
    }
    return $out;
}

/** A small drawing for the board: what anybody can see from the street, and nothing that is hidden. */
function draft_small(array $plan, string $says): string
{
    $s = draft_begin($plan);
    $watch = [];
    foreach ($s['watch'] as $k => $w) {
        [$at, $dir] = draft_at($s, $k);
        $watch[] = ['k' => $w[0], 'at' => $at, 'dir' => $dir];
    }
    return draft_svg(draft_floor($plan), ['watch' => $watch, 'says' => $says]);
}
