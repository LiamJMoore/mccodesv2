<?php
declare(strict_types=1);

/**
 * LMCodes: a film's poster, for link previews: the film's own stage painted by GD, with its title over it. This is a small
 * painter for the few kinds of SVG this game draws (paths, circles, ellipses, boxes and words; groups that move, turn and
 * grow; flat colours). Everything is painted at twice the size and made smaller, which is what smooths the edges.
 *
 * GD reads only .ttf, so fonts/big-shoulders-900.ttf and fonts/barlow-500.ttf are the game's own big-shoulders-display-latin-900-normal.woff2 and
 * barlow-latin-500-normal.woff2, unpacked once with fontTools (TTFont(file); flavor = None; save) and nothing else done to them. They are kept with the game: nobody has to make them
 * again, and nothing has to be installed. Without them a poster is painted without its words.
 */
const MCC_POSTER_ART = 4;                  // raise it when the drawing changes, and kept posters are painted again

/** a, b, c, d, e, f as SVG has them. */
function poster_by(array $m, array $n): array
{
    return [$m[0] * $n[0] + $m[2] * $n[1], $m[1] * $n[0] + $m[3] * $n[1], $m[0] * $n[2] + $m[2] * $n[3], $m[1] * $n[2] + $m[3] * $n[3], $m[0] * $n[4] + $m[2] * $n[5] + $m[4], $m[1] * $n[4] + $m[3] * $n[5] + $m[5]];
}

function poster_move(string $transform, array $m): array
{
    preg_match_all('/(translate|scale|rotate)\(([^)]*)\)/', $transform, $all, PREG_SET_ORDER);
    foreach ($all as [, $what, $n]) {
        $n = array_map('floatval', preg_split('/[\s,]+/', trim($n)) ?: []);
        if ($what === 'translate') {
            $m = poster_by($m, [1, 0, 0, 1, $n[0], $n[1] ?? 0]);
        } elseif ($what === 'scale') {
            $m = poster_by($m, [$n[0], 0, 0, $n[1] ?? $n[0], 0, 0]);
        } else {
            $c = cos(deg2rad($n[0]));
            $s = sin(deg2rad($n[0]));
            $m = poster_by(poster_by(poster_by($m, [1, 0, 0, 1, $n[1] ?? 0, $n[2] ?? 0]), [$c, $s, -$s, $c, 0, 0]), [1, 0, 0, 1, -($n[1] ?? 0), -($n[2] ?? 0)]);
        }
    }
    return $m;
}

/** A path's 'd' as lists of points: [[points, closed], ...]. Curves become short straight lines. */
function poster_points(string $d): array
{
    preg_match_all('/([MmLlHhVvQqTtCcAaZz])|(-?(?:\d+\.?\d*|\.\d+)(?:e-?\d+)?)/', $d, $t, PREG_SET_ORDER);
    $out = [];
    $now = [];
    [$x, $y, $sx, $sy, $qx, $qy] = [0.0, 0.0, 0.0, 0.0, 0.0, 0.0];
    $cmd = '';
    $i = 0;
    $n = count($t);
    $num = function () use (&$i, $t, $n): float {
        return $i < $n && ($t[$i][1] ?? '') === '' ? (float)$t[$i++][2] : 0.0 * $i++;
    };
    while ($i < $n) {
        if ($t[$i][1] !== '') {
            $cmd = $t[$i++][1];
        } elseif ($cmd === '' || $cmd === 'Z' || $cmd === 'z') {
            break;
        }
        $rel = ctype_lower($cmd);
        $bx = $rel ? $x : 0.0;
        $by = $rel ? $y : 0.0;
        $was = [$x, $y];
        switch (strtoupper($cmd)) {
            case 'M':
                $now && $out[] = [$now, false];
                [$x, $y] = [$bx + $num(), $by + $num()];
                [$sx, $sy] = [$x, $y];
                $now = [[$x, $y]];
                $cmd = $rel ? 'l' : 'L';
                break;
            case 'L':
                $now[] = [$x, $y] = [$bx + $num(), $by + $num()];
                break;
            case 'H':
                $now[] = [$x = $bx + $num(), $y];
                break;
            case 'V':
                $now[] = [$x, $y = $by + $num()];
                break;
            case 'Q':
            case 'T':
                [$qx, $qy] = strtoupper($cmd) === 'Q' ? [$bx + $num(), $by + $num()] : [2 * $x - $qx, 2 * $y - $qy];
                [$x, $y] = [$bx + $num(), $by + $num()];
                for ($k = 1; $k <= 10; $k++) {
                    $p = $k / 10;
                    $now[] = [(1 - $p) ** 2 * $was[0] + 2 * (1 - $p) * $p * $qx + $p * $p * $x, (1 - $p) ** 2 * $was[1] + 2 * (1 - $p) * $p * $qy + $p * $p * $y];
                }
                break;
            case 'C':
                $c = [$bx + $num(), $by + $num(), $bx + $num(), $by + $num()];
                [$x, $y] = [$bx + $num(), $by + $num()];
                for ($k = 1; $k <= 14; $k++) {
                    $p = $k / 14;
                    $q = 1 - $p;
                    $now[] = [$q ** 3 * $was[0] + 3 * $q * $q * $p * $c[0] + 3 * $q * $p * $p * $c[2] + $p ** 3 * $x, $q ** 3 * $was[1] + 3 * $q * $q * $p * $c[1] + 3 * $q * $p * $p * $c[3] + $p ** 3 * $y];
                }
                break;
            case 'A':
                [$rx, $ry, , $big, $sweep] = [abs($num()), abs($num()), $num(), $num(), $num()];
                [$x, $y] = [$bx + $num(), $by + $num()];
                $dx = ($was[0] - $x) / 2;
                $dy = ($was[1] - $y) / 2;
                if ($rx <= 0 || $ry <= 0 || ($dx == 0 && $dy == 0)) {
                    $now[] = [$x, $y];
                    break;
                }
                $l = $dx * $dx / ($rx * $rx) + $dy * $dy / ($ry * $ry);
                if ($l > 1) {
                    $rx *= sqrt($l);
                    $ry *= sqrt($l);
                    $l = 1;
                }
                $f = sqrt(max(0, (1 - $l) / $l)) * ($big == $sweep ? -1 : 1);
                $cx = $f * $rx * $dy / $ry + ($was[0] + $x) / 2;
                $cy = -$f * $ry * $dx / $rx + ($was[1] + $y) / 2;
                $from = atan2(($was[1] - $cy) / $ry, ($was[0] - $cx) / $rx);
                $turn = atan2(($y - $cy) / $ry, ($x - $cx) / $rx) - $from;
                $turn += $sweep && $turn < 0 ? 2 * M_PI : (!$sweep && $turn > 0 ? -2 * M_PI : 0);
                for ($k = 1; $k <= 16; $k++) {
                    $now[] = [$cx + $rx * cos($from + $turn * $k / 16), $cy + $ry * sin($from + $turn * $k / 16)];
                }
                break;
            default:
                [$x, $y] = [$sx, $sy];
                $now && $out[] = [$now, true];
                $now = [];
        }
        if (!in_array(strtoupper($cmd), ['Q', 'T'], true)) {
            [$qx, $qy] = [$x, $y];
        }
    }
    $now && $out[] = [$now, false];
    return $out;
}

/** The painter: a picture, and what to paint on it with. */
final class Poster
{
    public \GdImage $im;
    private array $inks = [];

    public function __construct(private int $w, private int $h)
    {
        $this->im = imagecreatetruecolor($w, $h);
        imagealphablending($this->im, true);
    }

    private function ink(string $hex, float $alpha): ?int
    {
        if (strlen($hex) === 4) {
            $hex = "#{$hex[1]}{$hex[1]}{$hex[2]}{$hex[2]}{$hex[3]}{$hex[3]}";
        }
        if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $hex) || $alpha <= 0.004) {
            return null;
        }
        $a = 127 - (int)round(127 * min(1, $alpha));
        return $this->inks["{$hex}{$a}"] ??= imagecolorallocatealpha($this->im, hexdec(substr($hex, 1, 2)), hexdec(substr($hex, 3, 2)), hexdec(substr($hex, 5, 2)), $a);
    }

    public function shape(array $lines, array $m, array $s): void
    {
        $fill = $this->ink($s['fill'], $s['opacity']);
        $line = $this->ink($s['stroke'], $s['opacity']);
        $wide = (float)$s['stroke-width'] * sqrt(abs($m[0] * $m[3] - $m[1] * $m[2]));
        $dash = $s['stroke-dasharray'] === '' ? [] : array_map(fn (string $n): float => (float)$n * sqrt(abs($m[0] * $m[3] - $m[1] * $m[2])), preg_split('/[\s,]+/', trim($s['stroke-dasharray'])) ?: []);
        foreach ($lines as [$pts, $closed]) {
            $at = array_map(fn (array $p): array => [$m[0] * $p[0] + $m[2] * $p[1] + $m[4], $m[1] * $p[0] + $m[3] * $p[1] + $m[5]], $pts);
            if ($fill !== null && count($at) > 2) {
                $flat = [];
                foreach ($at as $p) {
                    array_push($flat, (int)round($p[0]), (int)round($p[1]));
                }
                imagefilledpolygon($this->im, $flat, $fill);
            }
            if ($line !== null && $wide > 0) {
                $closed && $at[] = $at[0];
                $this->line($at, $wide, $line, $dash, $s['stroke-linecap'] === 'round', $s['opacity'] > .99);
            }
        }
    }

    private function line(array $at, float $wide, int $ink, array $dash, bool $round, bool $solid): void
    {
        $left = $dash[0] ?? INF;
        $k = 0;
        $n = count($at);
        for ($i = 1; $i < $n; $i++) {
            [$x, $y] = $at[$i - 1];
            $len = hypot($at[$i][0] - $x, $at[$i][1] - $y);
            if ($len < .01) {
                continue;
            }
            $ux = ($at[$i][0] - $x) / $len;
            $uy = ($at[$i][1] - $y) / $len;
            for ($go = 0.0; $go < $len - .01;) {
                $step = min($left, $len - $go);
                if ($k % 2 === 0) {
                    $a = [$x + $ux * $go, $y + $uy * $go];
                    $b = [$a[0] + $ux * $step, $a[1] + $uy * $step];
                    $px = -$uy * $wide / 2;
                    $py = $ux * $wide / 2;
                    imagefilledpolygon($this->im, array_map(fn (float $v): int => (int)round($v), [$a[0] + $px, $a[1] + $py, $b[0] + $px, $b[1] + $py, $b[0] - $px, $b[1] - $py, $a[0] - $px, $a[1] - $py]), $ink);
                    if ($solid && $wide > 3 && ($round || (!$dash && ($i > 1 || $go > 0)))) {              // corners, and round ends
                        imagefilledellipse($this->im, (int)round($a[0]), (int)round($a[1]), (int)round($wide), (int)round($wide), $ink);
                        $round && imagefilledellipse($this->im, (int)round($b[0]), (int)round($b[1]), (int)round($wide), (int)round($wide), $ink);
                    }
                }
                $go += $step;
                $left -= $step;
                if ($left <= .001) {
                    $left = $dash[++$k % count($dash)];
                }
            }
        }
    }

    public function words(string $text, float $x, float $y, float $size, string $fill, float $opacity = 1.0, string $anchor = 'start', bool $heavy = true): float
    {
        $font = dirname(__DIR__, 2) . '/fonts/' . ($heavy ? 'big-shoulders-900.ttf' : 'barlow-500.ttf');
        $ink = $this->ink($fill, $opacity);
        if ($ink === null || !function_exists('imagettftext') || !is_file($font)) {
            return 0.0;
        }
        $pt = $size * .75;
        $box = imagettfbbox($pt, 0, $font, $text);
        if ($box === false) {
            return 0.0;
        }
        $w = $box[2] - $box[0];
        imagettftext($this->im, $pt, 0, (int)round($x - ($anchor === 'middle' ? $w / 2 : ($anchor === 'end' ? $w : 0))), (int)round($y), $ink, $font, $text);
        return (float)$w;
    }

    public function svg(\SimpleXMLElement $el, array $m, array $s): void
    {
        foreach ($el->children() as $name => $c) {
            $own = $s;
            foreach (['fill', 'stroke', 'stroke-width', 'stroke-dasharray', 'stroke-linecap', 'font-size', 'text-anchor', 'font-family'] as $k) {
                isset($c[$k]) && $own[$k] = (string)$c[$k];
            }
            isset($c['opacity']) && $own['opacity'] *= (float)$c['opacity'];
            if ($own['opacity'] <= 0) {
                continue;
            }
            $at = isset($c['transform']) ? poster_move((string)$c['transform'], $m) : $m;
            $f = fn (string $k): float => (float)$c[$k];
            if ($name === 'g') {
                $this->svg($c, $at, $own);
            } elseif ($name === 'path') {
                $this->shape(poster_points((string)$c['d']), $at, $own);
            } elseif ($name === 'rect') {
                $this->shape([[[[$f('x'), $f('y')], [$f('x') + $f('width'), $f('y')], [$f('x') + $f('width'), $f('y') + $f('height')], [$f('x'), $f('y') + $f('height')]], true]], $at, $own);
            } elseif ($name === 'circle' || $name === 'ellipse') {
                $rx = $name === 'circle' ? $f('r') : $f('rx');
                $ry = $name === 'circle' ? $f('r') : $f('ry');
                $this->shape([[array_map(fn (int $i): array => [$f('cx') + $rx * cos($i * M_PI / 24), $f('cy') + $ry * sin($i * M_PI / 24)], range(0, 47)), true]], $at, $own);
            } elseif ($name === 'text') {
                $scale = sqrt(abs($at[0] * $at[3] - $at[1] * $at[2]));
                $x = $f('x');
                $y = $f('y');
                $heavy = !str_contains($own['font-family'], 'Barlow');
                $say = function (string $t, float $x, float $y) use ($at, $own, $scale, $heavy): float {
                    return trim($t) === '' ? 0.0 : $this->words($t, $at[0] * $x + $at[2] * $y + $at[4], $at[1] * $x + $at[3] * $y + $at[5], (float)$own['font-size'] * $scale, $own['fill'], $own['opacity'], $own['text-anchor'], $heavy) / max(.001, $scale);
                };
                foreach (dom_import_simplexml($c)->childNodes as $part) {
                    if ($part instanceof \DOMElement) {
                        if ($part->hasAttribute('x')) {
                            $x = (float)$part->getAttribute('x');
                            $y += (float)$part->getAttribute('dy');
                        }
                    }
                    $x += $say(rtrim((string)$part->textContent, "\n"), $x, $y) + (str_ends_with((string)$part->textContent, ' ') || str_starts_with((string)($part->nextSibling?->textContent ?? ''), ' ') ? 2 : 0);
                }
            }
        }
    }
}

/** A film's poster as a JPEG, or '' if it could not be painted. */
function poster_draw(array $film): string
{
    global $set;
    $svg = @simplexml_load_string(str_replace('&#039;', '&apos;', replay_stage($film)));
    if ($svg === false) {
        return '';
    }
    $p = new Poster(2 * MCC_REPLAY_W, 2 * MCC_REPLAY_H);
    [$z, $x, $y] = replay_kind((string)$film['kind'])['poster'] ?? [1, 0, 0];            // closer than on the page: the foot of a poster is covered
    imagefill($p->im, 0, 0, (int)imagecolorallocate($p->im, 11, 24, 36));
    $p->svg($svg, [2 * $z, 0, 0, 2 * $z, 2 * $x, 2 * $y], ['fill' => '#000000', 'stroke' => 'none', 'stroke-width' => '1', 'stroke-dasharray' => '', 'stroke-linecap' => 'butt', 'font-size' => '16', 'text-anchor' => 'start', 'font-family' => '', 'opacity' => 1.0]);
    // the foot of it: the title on a dark band, and a button that says what this is
    $box = fn (float $x, float $y, float $w, float $h, string $fill, float $o) => $p->shape([[[[$x, $y], [$x + $w, $y], [$x + $w, $y + $h], [$x, $y + $h]], true]], [2, 0, 0, 2, 0, 0], ['fill' => $fill, 'stroke' => 'none', 'stroke-width' => 0, 'stroke-dasharray' => '', 'stroke-linecap' => '', 'opacity' => $o]);
    $box(0, 478, 1200, 152, '#0B0B0D', .93);
    $box(0, 474, 1200, 4, '#E3B53A', 1);
    $title = (string)$film['title'];
    $size = 76;
    while ($size > 38 && function_exists('imagettfbbox') && is_file(dirname(__DIR__, 2) . '/fonts/big-shoulders-900.ttf') && (($b = imagettfbbox($size * 1.5, 0, dirname(__DIR__, 2) . '/fonts/big-shoulders-900.ttf', $title)) !== false) && $b[2] - $b[0] > 1960) {
        $size -= 4;
    }
    $p->words($title, 100, 2 * 558, 2 * $size, '#F1EDE2');
    $p->words(mb_convert_encoding(html_entity_decode((string)($set['game_name'] ?? ''), ENT_QUOTES, 'ISO-8859-1'), 'UTF-8', 'ISO-8859-1') . '.  ' . replay_line($film), 102, 2 * 602, 2 * 27, '#C9C3B4', 1.0, 'start', false);
    $p->shape([[array_map(fn (int $i): array => [1118 + 44 * cos($i * M_PI / 24), 554 + 44 * sin($i * M_PI / 24)], range(0, 47)), true]], [2, 0, 0, 2, 0, 0], ['fill' => '#E3B53A', 'stroke' => 'none', 'stroke-width' => 0, 'stroke-dasharray' => '', 'stroke-linecap' => '', 'opacity' => 1.0]);
    $p->shape([[[[1104, 530], [1142, 554], [1104, 578]], true]], [2, 0, 0, 2, 0, 0], ['fill' => '#181204', 'stroke' => 'none', 'stroke-width' => 0, 'stroke-dasharray' => '', 'stroke-linecap' => '', 'opacity' => 1.0]);
    $small = imagescale($p->im, MCC_REPLAY_W, MCC_REPLAY_H, IMG_BICUBIC_FIXED);
    if ($small === false) {
        return '';
    }
    ob_start();
    $ok = imagejpeg($small, null, 86);
    $jpeg = (string)ob_get_clean();
    return $ok ? $jpeg : '';
}
