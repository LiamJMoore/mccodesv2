<?php
declare(strict_types=1);

/** LMCodes: how the books are drawn (books.php), and the inked line that the bank and the Investment Bank use too. */

/** A sum short enough for the side of a chart: $950, $12.5k, $3m. */
function worth_short(int|float $n): string
{
    $a = abs($n);
    foreach ([[1e9, 'bn'], [1e6, 'm'], [1e4, 'k']] as [$of, $w]) {
        if ($a >= $of) {
            $of = $w === 'k' ? 1e3 : $of;
            return ($n < 0 ? '-' : '') . '$' . rtrim(rtrim(number_format($a / $of, $a / $of < 100 ? 2 : 1, '.', ','), '0'), '.') . $w;
        }
    }
    return ($n < 0 ? '-' : '') . '$' . number_format($a);
}

/** A sum with its sign, in green or red ink, never told by the colour alone. */
function worth_signed(int $n): string
{
    return $n === 0 ? '$0' : "<span class='" . ($n > 0 ? 'ink-in' : 'ink-out') . "'>" . ($n > 0 ? '+' : '&minus;') . money_formatter(abs($n)) . '</span>';
}

/** Where to rule the paper between $low and $high: a handful of round figures. */
function worth_ruling(float $low, float $high): array
{
    $step = 10 ** floor(log10(max(1, ($high - $low) / 3)));
    foreach ([1, 2, 5, 10] as $m) {
        if (($high - $low) / ($step * $m) <= 4) {
            $step = max(1, $step * $m);
            break;
        }
    }
    $out = [];
    for ($v = ceil($low / $step) * $step; $v <= $high; $v += $step) {
        $out[] = $v;
    }
    return $out;
}

/**
 * A line in ink on ruled paper. $lines is [['points' => [[x, value], ...], 'name' => said at its end, 'as' => '' or a class], ...]; the first is the one that is read under the finger.
 * $o: 'say' for a screen reader, 'x' => fn (x): string for a date, 'at' => where to write them, if not evenly, 'y' => fn (value): string, 'step' true when it moves in jumps, 'mark' => [x, words] for a line across at that moment,
 * 'low' and 'high' to hold the paper open that far, 'dots' to ink each point.
 */
function worth_chart(array $lines, array $o): string
{
    $all = array_merge(...array_column($lines, 'points'));
    $values = array_column($all, 1);
    [$low, $high] = [min($o['low'] ?? INF, ...$values), max($o['high'] ?? -INF, ...$values)];
    $pad = max(1, ($high - $low) * .12, abs($high) * .005);
    [$min, $max] = [$low >= 0 && $low - $pad < 0 ? 0 : $low - $pad, $high + $pad];
    [$x0, $x1] = [min(array_column($all, 0)), max(array_column($all, 0))];
    $x1 = max($x0 + 1, $x1);
    $y_says = $o['y'] ?? worth_short(...);
    $main = $lines[0]['points'];
    $out = '';
    foreach (['wide' => [720, 300, 62, 18, 26, 32], 'narrow' => [350, 240, 52, 14, 24, 30]] as $kind => [$w, $h, $l, $r, $t, $b]) {
        $x = fn (float $v): float => round($l + ($w - $l - $r) * ($v - $x0) / ($x1 - $x0), 1);
        $y = fn (float $v): float => round($t + ($h - $t - $b) * (1 - ($v - $min) / ($max - $min)), 1);
        $g = '';
        foreach (worth_ruling($min, $max) as $v) {
            $g .= "<path d='M{$l} {$y($v)}H" . ($w - $r) . "' class='rule" . ((float)$v === 0.0 && $min < 0 ? ' nil' : '') . "'/><text x='" . ($l - 8) . "' y='" . ($y($v) + 4.5) . "' text-anchor='end'>" . e($y_says($v)) . '</text>';
        }
        $n = $kind === 'wide' ? 5 : 3;
        $ticks = $o['at'] ?? array_map(fn (int $i): float => $x0 + ($x1 - $x0) * $i / ($n - 1), range(0, $n - 1));
        $n = count($ticks);
        $said = '';
        foreach ($ticks as $i => $at) {
            $words = $o['x']($at);
            $g .= $words === $said ? '' : "<text x='{$x($at)}' y='" . ($h - 8) . "' text-anchor='" . ($i === 0 ? 'start' : ($i === $n - 1 ? 'end' : 'middle')) . "'>" . e($words) . '</text>';
            $said = $words;
        }
        if (isset($o['mark'])) {
            $mx = $x(max($x0, min($x1, $o['mark'][0])));
            $g .= "<path d='M{$mx} {$t}V" . ($h - $b) . "' class='now'/><text x='" . ($mx + ($mx > $w / 2 ? -6 : 6)) . "' y='" . ($t + 4) . "' class='now-t' text-anchor='" . ($mx > $w / 2 ? 'end' : 'start') . "'>" . e($o['mark'][1]) . '</text>';
        }
        $words = '';                                              // after every line, so that none runs through them
        foreach (array_reverse($lines, true) as $line) {
            $d = '';
            foreach ($line['points'] as $i => [$px, $v]) {
                $d .= $i === 0 ? "M{$x($px)} {$y($v)}" : (($o['step'] ?? false) ? "H{$x($px)}V{$y($v)}" : "L{$x($px)} {$y($v)}");
            }
            [$ex, $ev] = $line['points'][count($line['points']) - 1];
            $g .= "<path d='{$d}' class='line " . ($line['as'] ?? '') . "'/>";
            if ($o['dots'] ?? false) {
                foreach ($line['points'] as [$px, $v]) {
                    $g .= "<circle cx='{$x($px)}' cy='{$y($v)}' r='3' class='pt " . ($line['as'] ?? '') . "'/>";
                }
            }
            $g .= "<circle cx='{$x($ex)}' cy='{$y($ev)}' r='5' class='end " . ($line['as'] ?? '') . "'/>";
            $words .= ($line['name'] ?? '') !== '' ? "<text x='" . ($x($ex) - 9) . "' y='" . ($y($ev) - 9) . "' text-anchor='end' class='end-t'>" . e($line['name']) . '</text>' : '';
        }
        $out .= "<svg class='{$kind}' viewBox='0 0 {$w} {$h}' data-box='{$l},{$t}," . ($w - $l - $r) . ',' . ($h - $t - $b) . "' role='img' aria-label='" . e($o['say']) . "'><path d='M" . ($l - 2) . ' ' . ($t - 10) . 'V' . ($h - $b) . "' class='margin'/>{$g}{$words}<g class='read' hidden><path d='M0 {$t}V" . ($h - $b) . "'/><circle r='5'/></g></svg>";
    }
    $read = isset($o['read']) ? " data-points='" . e((string)json_encode(array_map(fn (array $p): array => [$p[0], $p[1], $o['read']($p[0])], $main))) . "' data-min='{$min}' data-max='{$max}' data-x='{$x0},{$x1}' tabindex='0' role='group' aria-label='" . e($o['read_as'] ?? 'Chart. The left and right arrows read it a point at a time.') . "'" : '';
    return "<div class='ln'{$read}>{$out}" . (isset($o['read']) ? "<p class='readout' role='status'></p>" : '') . '</div>';
}

/** The same figures as rows, closed until asked for. */
function worth_table(string $title, array $heads, array $rows): string
{
    $o = "<details class='figures'><summary>{$title}</summary><div><table><thead><tr>";
    foreach ($heads as $h) {
        $o .= "<th scope='col'>{$h}</th>";
    }
    $o .= '</tr></thead><tbody>';
    foreach ($rows as $r) {
        $o .= "<tr><th scope='row'>" . implode('</th><td>', [array_shift($r), implode('</td><td>', $r)]) . '</td></tr>';
    }
    return $o . '</tbody></table></div></details>';
}

/** The shelf: one account book for each kind of thing, as broad as its share of the whole; then what is in each. */
function worth_shelf(array $w): string
{
    $by = array_fill_keys(array_keys(MCC_WORTH_SHELF), []);
    $owed = [];
    foreach ($w['parts'] as $part => $n) {
        $n < 0 || MCC_WORTH_PARTS[$part][2] === 'owed' ? $owed[$part] = $n : $by[MCC_WORTH_PARTS[$part][2]][$part] = $n;
    }
    $sums = array_filter(array_map('array_sum', $by));
    $all = array_sum($sums);
    $line = function (string $part, int $n) use ($w): string {
        $what = array_count_values($w['names'][$part] ?? []);
        $names = implode(', ', array_map(fn (string $k, int $c): string => ($c > 1 ? "{$c} x " : '') . e($k), array_keys($what), $what));
        return "<li><a href='" . MCC_WORTH_PARTS[$part][1] . "'>" . MCC_WORTH_PARTS[$part][0] . ($names !== '' ? "<small>{$names}</small>" : '') . '</a><b>' . ($n < 0 ? "<span class='amt-out'>&minus;" . money_formatter(-$n) . '</span>' : money_formatter($n)) . '</b></li>';
    };
    if ($all < 1) {
        $o = "<p class='quiet'>The shelf is bare. Anything you own that could be sold for cash stands here.</p>";
    } else {
        // no book thinner than can be seen or touched; those that are broad enough give up the room
        $wide = array_map(fn (int $n): float => max(1.6, $n * 100 / $all), $sums);
        $o = "<ol class='shelf'>";
        $list = '';
        foreach (MCC_WORTH_SHELF as $k => [$name, $colour]) {
            if (!isset($sums[$k])) {
                continue;
            }
            $more = count($by[$k]) > 1 || $k !== 'cash';                         // one line under a heading still says which bank, or which house
            $share = $sums[$k] * 100 / $all;
            $pc = $share < 1 ? 'under 1%' : round($share) . '%';
            $o .= "<li style='--w:" . round($wide[$k], 2) . ";--c:{$colour}'" . ($k === 'goods' ? " class='pale'" : '') . " title='{$name}: " . money_formatter($sums[$k]) . ", {$pc}'><span>" . ($share >= 11 ? "<b>{$name}</b><em>{$pc}</em>" : '') . "<i class='vh'>{$name}: " . money_formatter($sums[$k]) . ", {$pc}</i></span></li>";
            $list .= "<section><h4><i style='--c:{$colour}'></i>" . ($more ? $name : "<a href='" . MCC_WORTH_PARTS[array_key_first($by[$k])][1] . "'>{$name}</a>") . "<b>" . money_formatter($sums[$k]) . "</b><small>{$pc}</small></h4>" . ($more ? "<ul class='slip'>" . implode('', array_map($line, array_keys($by[$k]), $by[$k])) . '</ul>' : '') . '</section>';
        }
        $o .= "</ol><div class='contents'>{$list}</div>";
    }
    if ($owed) {
        $o .= "<div class='owing'><h4>What you owe<b class='amt-out'>&minus;" . money_formatter(-array_sum($owed)) . "</b></h4><ul class='slip'>" . implode('', array_map($line, array_keys($owed), $owed)) . '</ul></div>';
    }
    return $o;
}

/** What came in and what went, by kind: ['in' => the left hand page, 'out' => the right]. */
function worth_inout(array $moves): array
{
    $most = max(1, ...array_map(fn (array $k): int => abs($k['net']), array_values($moves['kinds']) ?: [['net' => 1]]));
    $pages = [];
    foreach (['in' => ['Made', 1], 'out' => ['Cost', -1]] as $side => [$title, $sign]) {
        $some = array_filter($moves['kinds'], fn (array $k): bool => $k['net'] * $sign > 0);
        $sum = array_sum(array_column($some, 'net'));
        $o = "<div class='inout w-{$side}'><h4>{$title}<b>" . ($sum === 0 ? 'Nothing' : worth_signed($sum)) . '</b></h4>';
        $top = array_slice($some, 0, 6, true);
        if (count($some) === 7) {
            $top = $some;
        }
        $rest = $sum - array_sum(array_column($top, 'net'));
        $rest === 0 || $top['rest'] = ['name' => count($some) - 6 . ' smaller things', 'net' => $rest];
        $o .= $top ? '<ul>' : '';
        foreach ($top as $k) {
            $o .= '<li><span>' . e($k['name']) . '</span><b>' . worth_signed($k['net']) . "</b><i style='--v:" . round(min(100, 100 * abs($k['net']) / $most), 1) . "%'></i></li>";
        }
        $pages[$side] = $o . ($top ? '</ul>' : '') . '</div>';
    }
    return $pages;
}

/** The inside of the cover: a stamp for every sum they have passed, and the next one in outline. */
function worth_stamps(array $marks, int $total): string
{
    $o = '';
    $next = true;
    foreach (MCC_WORTH_MARKS as $i => $m) {
        $has = $marks[(string)$m] ?? null;
        if ($has === null && !$next) {
            continue;
        }
        $say = strtoupper(ltrim(worth_short($m), '$'));
        $say = $m >= 100000 && $m < 1000000 ? $m / 1000 . 'K' : $say;
        $when = $has === null ? 'Not yet' : ((int)$has['day'] === 0 ? 'On opening' : worth_date((int)$has['day'], 'j M Y'));
        $o .= '<li' . ($has === null ? " class='to-come'" : " style='--t:" . [-7, 4, -3, 8, -5, 6, -9, 3][$i % 8] . "deg'") . "><svg viewBox='0 0 120 120' aria-hidden='true'><circle cx='60' cy='60' r='56'/><circle cx='60' cy='60' r='48'/><path d='M14 44h92M14 78h92'/><text x='60' y='70' text-anchor='middle' class='sum'>\${$say}</text><text x='60' y='35' text-anchor='middle'>" . ($has === null ? 'NEXT' : 'WORTH') . "</text><text x='60' y='95' text-anchor='middle'>" . ($has === null ? '' : 'OR MORE') . "</text></svg><span><b>" . money_formatter($m) . "</b><small>{$when}" . ($has === null ? ', ' . money_formatter($m - $total) . ' to go' : '') . '</small></span></li>';
        $next = $has !== null;
    }
    return "<ul class='stamps'>{$o}</ul>";
}
