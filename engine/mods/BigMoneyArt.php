<?php
declare(strict_types=1);

/**
 * LMCodes: who pays whom in a city, drawn (follow.php): the Hall on top, the gangs under it, the companies at the bottom. A gold line is money, going the way it goes, and as wide as
 * there is of it; a red broken one is fear, from whoever is feared to whoever is afraid. Drawn twice, wide and narrow, and the style sheet shows one. What the
 * lines say is also written out below them, for whoever cannot see them.
 */
const MCC_BIG_DRAW = ['wide' => ['w' => 900, 'h' => 512, 'gangs' => 5, 'firms' => 6, 'y' => [20, 210, 420], 'card' => [138, 78]], 'narrow' => ['w' => 360, 'h' => 552, 'gangs' => 3, 'firms' => 3, 'y' => [16, 224, 456], 'card' => [108, 82]]];

/**
 * A week of a city's lines, added up: ['nodes' => ['g12' => ['kind', 'id', 'name', 'in', 'out', 'fear', 'weight']], 'money' => [[from, to, sum], ...], 'fear' => [[from, to, most], ...]],
 * keys being 'hall', 'g' and a number, 'f' and a number. $rows: big_week().
 */
function big_web(array $rows): array
{
    $nodes = $money = $fear = [];
    foreach ($rows as $r) {
        $ends = [];
        foreach (['a', 'b'] as $x) {
            $key = $r[$x] === 'hall' ? 'hall' : ($r[$x] === 'gang' ? 'g' : 'f') . (int)$r["{$x}_id"];
            $nodes[$key] ??= ['kind' => (string)$r[$x], 'id' => (int)$r["{$x}_id"], 'name' => (string)$r["{$x}_name"], 'in' => 0, 'out' => 0, 'fear' => 0, 'weight' => 0.0];
            $ends[] = $key;
        }
        [$a, $b] = $ends;
        if ($a === $b) {
            continue;
        }
        [$sum, $most] = [(int)$r['money'], (int)$r['fear']];
        if ($sum > 0) {
            $money["{$a} {$b}"] = ($money["{$a} {$b}"] ?? 0) + $sum;
            $nodes[$a]['out'] += $sum;
            $nodes[$b]['in'] += $sum;
        }
        [$from, $to] = $sum > 0 ? [$b, $a] : [$a, $b];
        if ($most >= 20) {
            $fear["{$from} {$to}"] = max($fear["{$from} {$to}"] ?? 0, $most);
            $nodes[$to]['fear'] = max($nodes[$to]['fear'], $most);
        }
        foreach ($ends as $key) {
            $nodes[$key]['weight'] += sqrt($sum) + $most;
        }
    }
    arsort($money);
    arsort($fear);
    $list = fn (array $all): array => array_map(fn (string $k, int $n): array => [...explode(' ', $k), $n], array_keys($all), $all);
    return ['nodes' => $nodes, 'money' => $list($money), 'fear' => $list($fear)];
}

/** A name on two lines of so many letters at most. */
function big_two_lines(string $name, int $most): array
{
    $lines = explode("\n", wordwrap($name, $most, "\n", true));
    if (count($lines) > 2) {
        $lines = [$lines[0], rtrim(substr($lines[1], 0, $most - 1), ' .,') . '...'];
    }
    return $lines;
}

/** One of the powers: a card with what it is on top of it. $x, $y: the middle of its top edge. */
function big_card(array $n, float $x, float $y, array $size): string
{
    [$w, $h] = $size;
    $left = $x - $w / 2;
    $name = $n['kind'] === 'hall' ? ['The Hall'] : big_two_lines($n['name'], $w < 120 ? 14 : 18);
    $sum = max($n['in'], $n['out']);
    $says = $n['kind'] === 'firm' ? ($n['out'] > $n['in'] ? 'paid out ' : 'was paid ') : ($n['in'] >= $n['out'] ? 'took ' : 'gave out ');
    $top = match ($n['kind']) {
        // a pediment and four columns
        'hall' => "<path class='stone' d='M" . ($x - 66) . ' ' . ($y + 26) . "L{$x} {$y}L" . ($x + 66) . ' ' . ($y + 26) . "Z'/><path class='shade' d='M" . ($x - 40) . ' ' . ($y + 22) . "L{$x} " . ($y + 7) . 'L' . ($x + 40) . ' ' . ($y + 22) . "Z'/>",
        // a hat, pulled down
        'gang' => "<path class='hat' d='M" . ($x - 15) . ' ' . ($y - 4) . 'C' . ($x - 15) . ' ' . ($y - 24) . ' ' . ($x - 9) . ' ' . ($y - 25) . " {$x} " . ($y - 20) . 'C' . ($x + 9) . ' ' . ($y - 25) . ' ' . ($x + 15) . ' ' . ($y - 24) . ' ' . ($x + 15) . ' ' . ($y - 4) . "Z'/><path class='band' d='M" . ($x - 15) . ' ' . ($y - 9) . "h30v5h-30z'/><path class='hat' d='M" . ($x - 26) . ' ' . ($y - 5) . 'Q' . $x . ' ' . ($y + 5) . ' ' . ($x + 26) . ' ' . ($y - 5) . 'Q' . $x . ' ' . ($y + 1) . ' ' . ($x - 26) . ' ' . ($y - 5) . "Z'/>",
        default => '',
    };
    $box = $n['kind'] === 'hall' ? "<path class='stone' d='M" . ($x - 62) . ' ' . ($y + 28) . "h124v50h-124z'/>" : "<path class='card' d='M{$left} {$y}h{$w}v{$h}h-{$w}z'/>";
    if ($n['kind'] === 'firm') {                         // a shop's blind
        $step = $w / 8;
        for ($i = 0; $i < 8; $i++) {
            $at = round($left + $i * $step, 1);
            $top .= "<path class='" . ($i % 2 ? 'blind' : 'blind b') . "' d='M{$at} {$y}h" . round($step, 1) . 'v11q-' . round($step / 2, 1) . ' 8 -' . round($step, 1) . " 0z'/>";
        }
    }
    $line = $n['kind'] === 'hall' ? $y + 48 : $y + ($n['kind'] === 'firm' ? 35 : 25) - (count($name) - 1) * 3;
    $text = '';
    foreach ($name as $i => $part) {
        $text .= "<text class='n' x='{$x}' y='" . ($line + $i * 15) . "'>" . e($part) . '</text>';
    }
    $text .= $sum > 0 ? "<text class='s' x='{$x}' y='" . ($line + count($name) * 15 + 2) . "'>{$says}\$" . dash_short($sum) . '</text>' : '';
    $url = match ($n['kind']) {
        'hall' => 'cityhall.php', 'gang' => "gangs.php?action=view&amp;ID={$n['id']}", default => "firms.php?f={$n['id']}",
    };
    return "<a class='k-{$n['kind']}' href='{$url}'>{$box}{$top}{$text}</a>";
}

/** Where a line between the Hall and a company can go through the row of gangs: between two of them, or past the last. $x: where the gangs are. */
function big_gaps(array $x, float $card, float $wide): array
{
    sort($x);
    $out = [];
    foreach ($x as $i => $at) {
        $i > 0 && $out[] = ($x[$i - 1] + $at) / 2;
    }
    if ($x) {
        $x[0] - $card / 2 >= 24 && $out[] = $x[0] - $card / 2 - 14;
        end($x) + $card / 2 <= $wide - 24 && $out[] = end($x) + $card / 2 + 14;
    }
    return $out;
}

/** A line between two cards: money or fear. Each colour has a side of its own going up and another going down, so that no two lines between the same two cards lie on each other. $gaps: big_gaps(). */
function big_line(array $a, array $b, bool $money, array $size, array $gaps): string
{
    [[$ax, $ay, $ar], [$bx, $by, $br]] = [$a, $b];
    $side = $ar > $br ? ($money ? -7 : 16) : ($money ? -16 : 7);
    if (abs($ar - $br) === 2 && $gaps) {
        usort($gaps, fn (float $p, float $q): int => abs($p - ($ax + $bx) / 2) <=> abs($q - ($ax + $bx) / 2));
        [$x, $foot] = [$gaps[0] + ($money ? -2 : 3), $size[1]];
        [$hall, $row, $shop] = $ar === 0 ? [$ay + 78, MCC_BIG_DRAW[$size[0] < 120 ? 'narrow' : 'wide']['y'][1], $by] : [$by + 78, MCC_BIG_DRAW[$size[0] < 120 ? 'narrow' : 'wide']['y'][1], $ay];
        [$hx, $sx] = $ar === 0 ? [$ax + $side, $bx + $side] : [$bx + $side, $ax + $side];
        [$m, $n] = [($hall + $row) / 2, ($row + $foot + $shop) / 2];
        return $ar === 0 ? "M{$hx} {$hall}C{$hx} {$m} {$x} {$m} {$x} {$row}V" . ($row + $foot) . "C{$x} {$n} {$sx} {$n} {$sx} " . ($shop - 4)
            : "M{$sx} {$shop}C{$sx} {$n} {$x} {$n} {$x} " . ($row + $foot) . "V{$row}C{$x} {$m} {$hx} {$m} {$hx} " . ($hall + 4);
    }
    if ($ar === $br) {                                   // neighbours: over the top
        $go = $ax < $bx ? 1 : -1;
        $up = 41 + abs($ax - $bx) * 0.10 + ($go > 0 ? 0 : 16);
        $in = $go > 0 ? 30 : 44;                         // and back again a little further out
        return 'M' . round($ax + $go * $in) . " {$ay}C" . round($ax + $go * 40) . ' ' . round($ay - $up) . ' ' . round($bx - $go * 40) . ' ' . round($by - $up) . ' ' . round($bx - $go * $in) . ' ' . ($by - 4);
    }
    $down = $ar < $br;
    [$y1, $y2] = $down ? [$ay + ($ar === 0 ? 78 : $size[1]), $by - ($br === 1 ? 27 : 4)] : [$ay - ($ar === 1 ? 24 : 0), $by + ($br === 0 ? 78 : $size[1]) + 4];
    $mid = ($y1 + $y2) / 2;
    // spread along both edges towards one another, so that lines to one card do not end in one point
    $lean = max(-1, min(1, ($bx - $ax) / 260)) * $size[0] * 0.28;
    return 'M' . round($ax + $lean + $side, 1) . " {$y1}C" . round($ax + $lean + $side, 1) . " {$mid} " . round($bx - $lean + $side, 1) . " {$mid} " . round($bx - $lean + $side, 1) . " {$y2}";
}

/** The drawing. '' when there is nothing to draw. */
function big_drawing(array $web, string $city): string
{
    if (!$web['nodes']) {
        return '';
    }
    $out = '';
    foreach (MCC_BIG_DRAW as $which => $d) {
        $by = ['gang' => [], 'firm' => []];
        foreach ($web['nodes'] as $key => $n) {
            $n['kind'] !== 'hall' && $by[$n['kind']][$key] = $n['weight'];
        }
        $at = ['hall' => [$d['w'] / 2, $d['y'][0], 0]];
        $missed = 0;
        foreach (['gang' => ['gangs', 1], 'firm' => ['firms', 2]] as $kind => [$most, $row]) {
            // always drawn: both ends of the widest line, which the words below name, and whoever the Hall paid most, so that a Hall that gives out work does not stand alone
            $paid = array_values(array_filter($web['money'], fn (array $l): bool => $l[0] === 'hall'));
            foreach ([...array_slice($web['money'][0] ?? [], 0, 2), ...array_slice($paid[0] ?? [], 0, 2)] as $key) {
                isset($by[$kind][$key]) && $by[$kind][$key] += 1e9;
            }
            // and for each gang that is drawn, whichever company it had most from
            $seen = [];
            foreach ($row === 2 ? $web['money'] : [] as [$a, $b]) {
                if ($a[0] === 'f' && $b[0] === 'g' && isset($at[$b]) && !isset($seen[$b])) {
                    $seen[$b] = $by['firm'][$a] += 1e6;
                }
            }
            arsort($by[$kind]);
            $keys = array_keys(array_slice($by[$kind], 0, $d[$most], true));
            $missed += count($by[$kind]) - count($keys);
            if ($row === 2) {                            // each company near the gang it has most to do with
                $near = [];
                foreach ([...$web['fear'], ...$web['money']] as [$a, $b]) {
                    [$f, $g] = $a[0] === 'f' ? [$a, $b] : [$b, $a];
                    isset($at[$g]) && $g !== 'hall' && $near[$f] = $at[$g][0];
                }
                usort($keys, fn (string $a, string $b): int => ($near[$a] ?? $d['w'] / 2) <=> ($near[$b] ?? $d['w'] / 2));
            } else {
                sort($keys, SORT_NATURAL);
            }
            foreach ($keys as $i => $key) {
                $at[$key] = [round($d['w'] * ($i + 0.5) / count($keys), 1), $d['y'][$row], $row];
            }
        }
        $top = max(1, ...array_column($web['money'], 2) ?: [1]);
        $lines = '';
        $gaps = big_gaps(array_column(array_filter($at, fn (array $p): bool => $p[2] === 1), 0), $d['card'][0], $d['w']);
        foreach ($web['fear'] as [$a, $b, $n]) {
            if (isset($at[$a], $at[$b])) {
                $lines .= "<path class='fear' marker-end='url(#bf-{$which})' d='" . big_line($at[$a], $at[$b], false, $d['card'], $gaps) . "' style='--o:" . round(0.45 + $n / 180, 2) . "'><title>" . e($web['nodes'][$a]['name'] . ' is feared by ' . $web['nodes'][$b]['name']) . '</title></path>';
            }
        }
        foreach (array_reverse($web['money']) as [$a, $b, $n]) {
            if (isset($at[$a], $at[$b])) {
                $path = big_line($at[$a], $at[$b], true, $d['card'], $gaps);
                $width = round(2 + 7 * sqrt($n / $top), 1);
                $lines .= "<g><path class='bed' d='{$path}' stroke-width='" . ($width + 3) . "'/><path class='money' marker-end='url(#bm-{$which})' d='{$path}' stroke-width='{$width}'/><path class='run' d='{$path}'/><title>" . e($web['nodes'][$a]['name'] . ' to ' . $web['nodes'][$b]['name']) . ': ' . money_formatter($n) . '</title></g>';
            }
        }
        $cards = '';
        foreach ($at as $key => [$x, $y]) {
            $cards .= big_card($web['nodes'][$key] ?? ['kind' => 'hall', 'id' => 0, 'name' => 'The Hall', 'in' => 0, 'out' => 0], $x, $y, $d['card']);
        }
        $head = fn (string $id, string $class, int $size): string => "<marker id='{$id}-{$which}' viewBox='0 0 10 10' refX='6' refY='5' markerWidth='{$size}' markerHeight='{$size}' markerUnits='userSpaceOnUse' orient='auto'><path class='{$class}' d='M0 0L10 5L0 10z'/></marker>";
        $out .= "<svg class='{$which}' viewBox='0 0 {$d['w']} {$d['h']}' role='group' aria-label='" . e("Money and fear between the powers of {$city} this week") . "'><defs>" . $head('bm', 'hm', 15) . $head('bf', 'hf', 11) . "</defs>{$lines}{$cards}</svg>"
            . ($missed > 0 ? "<p class='quiet {$which}'>{$missed} more " . ($missed === 1 ? 'has' : 'have') . ' a smaller part in it, and ' . ($missed === 1 ? 'is' : 'are') . ' not drawn.</p>' : '');
    }
    return "<figure class='web'>{$out}<figcaption><span class='i-money'>Money, the way it goes</span><span class='i-fear'>Fear, towards whoever is afraid</span></figcaption></figure>";
}

/** The drawing in words: the widest line of each colour. Plain names go in, HTML comes out. */
function big_in_words(array $web): string
{
    $say = [];
    $name = fn (string $key): string => $key === 'hall' ? 'the Hall' : e($web['nodes'][$key]['name'] ?? '');
    if ($web['money']) {
        [$a, $b, $n] = $web['money'][0];
        $say[] = 'The most money went from ' . $name($a) . ' to ' . $name($b) . ': ' . money_formatter($n) . ' in seven days.';
    }
    if ($web['fear']) {
        $by = array_count_values(array_column($web['fear'], 0));
        arsort($by);
        $say[] = ucfirst($name((string)array_key_first($by))) . ' ' . (reset($by) === 1 ? 'frightens the one power that is frightened most.' : 'frightens ' . reset($by) . ' of the others.');
    }
    return $say ? "<p class='quiet'>" . implode(' ', $say) . '</p>' : '';
}
