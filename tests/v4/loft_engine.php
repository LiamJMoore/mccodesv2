<?php
declare(strict_types=1);
/** LMCodes: homes in the round, without a database. Run by tests/v4/loft.py. */
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
chdir(dirname(__DIR__, 2));
require 'engine/mods/Loft.php';
$bad = 0;
$check = function (bool $ok, string $what, mixed $more = '') use (&$bad): void {
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok || $more === '' ? '' : "\n      " . json_encode($more)) . "\n";
    $bad += $ok ? 0 : 1;
};
$book = loft_book();
$models = (string)file_get_contents('js/loft/things.js');
$check(count(array_filter($book, fn (array $b): bool => $b['won'] === null && !$b['yours'])) >= 60, 'at least sixty pieces can be bought', count($book));
$check(array_filter(array_keys($book), fn (string $k): bool => !preg_match('/\b' . $k . '\s*[:=]/', $models)) === [], 'every piece has a model', array_values(array_filter(array_keys($book), fn (string $k): bool => !preg_match('/\b' . $k . '\s*[:=]/', $models))));
$check(array_filter($book, fn (array $b): bool => array_diff($b['cols'], array_keys(MCC_LOFT_COLOURS)) !== [] || !isset(MCC_LOFT_GROUPS[$b['group']], MCC_LOFT_STYLES[$b['style']]) || !in_array($b['layer'], MCC_LOFT_LAYERS, true) || $b['line'] === '' || $b['says'] === '') === [], 'each has colours, a group, a style and words');
$shows = require 'engine/loft/shows.php';
$check(count($shows) >= 8, 'there are eight show homes or more', count($shows));
$fit = function (string $shape, array $list): ?string {
    $have = [];
    foreach ($list as $i => [$kind, $col, $x, $y, $turn]) {
        $why = isset(loft_book()[$kind]['cols'][$col]) ? loft_fits($shape, $have, $kind, $x, $y, $turn) : 'no such colour';
        if ($why !== null) {
            return "{$kind} at {$x},{$y}: {$why}";
        }
        $have[] = ['id' => $i + 1, 'kind' => $kind, 'x' => $x, 'y' => $y, 'turn' => $turn];
    }
    return null;
};
$wrong = [];
foreach ($shows as $who => $s) {
    preg_match_all('/(\w+):(\d+)@(\d+),(\d+)\/([0-3])/', $s[5], $m, PREG_SET_ORDER);
    $list = array_map(fn (array $t): array => [$t[1], (int)$t[2], (int)$t[3], (int)$t[4], (int)$t[5]], $m);
    if (count($list) !== count(explode(' ', trim((string)preg_replace('/\s+/', ' ', $s[5])))) || ($why = $fit($s[0], $list)) !== null) {
        $wrong[$who] = $why ?? 'a piece that cannot be read';
    }
}
$check($wrong === [], 'everything in every show home stands where it may', $wrong);
$check($fit('rented', MCC_LOFT_FIRST) === null, 'so does what is there the first time', $fit('rented', MCC_LOFT_FIRST));
$t = fn (string $kind, int $x, int $y, int $turn = 0): array => ['id' => 9, 'kind' => $kind, 'x' => $x, 'y' => $y, 'turn' => $turn];
$check(str_contains((string)loft_fits('flat', [], 'chester', 10, 4, 0), 'through the wall') && str_contains((string)loft_fits('flat', [], 'chester', 0, 3, 0), 'hearth') && loft_fits('flat', [], 'chester', 4, 4, 0) === null, 'walls and the hearth are in the way of a sofa');
$check(str_contains((string)loft_fits('flat', [$t('chester', 4, 4)], 'chester', 5, 5, 0), 'in the way') && loft_fits('flat', [$t('chester', 4, 4)], 'chester', 5, 5, 0, 9) === null, 'and so is another, but not itself');
$check(str_contains((string)loft_fits('flat', [], 'medalboard', 4, 4, 0), 'wall') && str_contains((string)loft_fits('flat', [], 'medalboard', 2, 0, 0), 'glass'), 'what hangs needs a wall, and one that is not glass');
$p = array_column(MCC_LOFT_SHAPES, 'price');
$s = $p;
sort($s);
$check($p === $s && loft_shape_price('crown', 0) === loft_shape_price('flat', 0) + loft_shape_price('crown', 1), 'going up a step at a time costs what going at once does');
$full = [];
foreach (array_keys($book) as $k) {
    foreach (array_keys(MCC_LOFT_SHAPES) as $shape) {
        $at = loft_spot($shape, [], $k);
        if ($at !== null && loft_fits($shape, [], $k, ...$at) !== null) {
            $full[] = "{$k} in {$shape}";
        }
    }
    if (loft_spot('crown', [], $k) === null) {
        $full[] = "{$k} nowhere";
    }
}
$check($full === [], 'a place that is found for a piece is one where it fits', $full);
exit($bad ? 1 : 0);
