<?php
/**
 * What comes up at a post, away from any page: that there is enough of it, that every choice is a choice, and that a company can neither be fed nor ruined by it. Run by tests/v4/up_shift.py.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
chdir(dirname(__DIR__, 2));
require 'lib/basic_error_handler.php';
const MONO_ON = 1;
foreach (['version', 'helpers', 'Ui', 'Art', 'Play', 'Bonus', 'Wire', 'Economy', 'Items', 'Formula', 'Combat', 'Schema', 'Progress'] as $f) {
    require "engine/{$f}.php";
}
foreach (glob('engine/mods/*.php') as $f) {
    require_once $f;
}
$bad = 0;
function check(bool $ok, string $what, mixed $detail = ''): void
{
    global $bad;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok ? '' : "\n      " . json_encode($detail)) . "\n";
    $bad += $ok ? 0 : 1;
}

if (($argv[1] ?? '') === 'key') {                                // which one a player has today: up_shift.py asks, to put them in front of a gamble
    [, , $uid, $kind, $post, $since] = $argv;
    foreach (firm_turn_order((int)$uid, $kind, $post) as $i => $k) {
        $t = firm_turn_find($kind, $post, $k);
        echo $i, ' ', $k, ' ', implode(',', array_map(fn (array $c): string => is_int($c[2]) ? 'g' : (str_contains($c[2], 'S') ? 's' : 'n'), array_slice($t, 3))), "\n";
    }
    exit;
}

$few = $words = $worse = $codes = $long = [];
$seen = [];
foreach (MCC_FIRMS as $kind => $k) {
    if (count(firm_words('turns')['kind'][$kind] ?? []) < 4) {
        $few[] = $kind;
    }
    foreach (array_keys($k['posts']) as $post) {
        $pool = firm_turn_pool($kind, $post);
        if (count($pool['own']) + count($pool['all']) < 31 || !isset(firm_words('turns')['words'][$kind])) {
            $few[] = "{$kind}.{$post}";
        }
        foreach ($pool['own'] + $pool['all'] as $key => $t) {
            $id = $key[0] === 'a' ? $key : "{$kind}.{$post}.{$key}";
            $picks = array_slice($t, 3);
            if (count($picks) < 2 || count($picks) > 3 || ($t[2] !== null && (!in_array($t[2][0], MCC_TURN_TIPS, true) || count($t[2]) !== 3))) {
                $few[] = $id;
            }
            $worth = [];
            foreach ($picks as $c) {
                $gamble = is_int($c[2]);
                if (count($c) !== ($gamble ? 7 : 4)) {
                    $few[] = "{$id}: {$c[0]}";
                    continue;
                }
                foreach (array_filter($gamble ? [$t[0], $t[1], $c[0], $c[1], $c[5], $c[6]] : [$t[0], $t[1], $c[0], $c[1], $c[3]]) as $line) {
                    $text = firm_turn_text($line, $kind, 'Nell Gant', 'Somebody', 'The Works');
                    if (preg_match('/[{}\\x80-\\xff]|[.?!] [a-z]/', $text) || $text === '') {
                        $words[] = "{$id}: {$text}";
                    }
                }
                if (strlen($c[0]) > 46) {
                    $long[] = $c[0];
                }
                $sum = array_fill_keys(['T', 'R', 'C', 'M', 'H', 'S', 'L', 'F'], 0.0);
                foreach ($gamble ? [[$c[3], $c[2] / 100], [$c[4], 1 - $c[2] / 100]] : [[$c[2], 1]] as [$does, $p]) {
                    if (strlen($does) > 24 || ($does !== '' && !preg_match('/^([TRCMHSLFtrcmhf]\\d?)( [TRCMHSLFtrcmhf]\\d?)*$/', $does))) {
                        $codes[] = "{$id}: {$does}";
                        continue;
                    }
                    foreach (firm_turn_parts($does) as [$what, $n]) {
                        $sum[strtoupper($what)] += $p * $n * (ctype_upper($what) ? 1 : -1);
                    }
                }
                $worth[$c[0]] = $sum;
            }
            foreach ($worth as $a => $x) {
                foreach ($worth as $b => $y) {
                    if ($a !== $b && !array_filter($x, fn (float $v, string $i): bool => $v < $y[$i] - 0.001, ARRAY_FILTER_USE_BOTH)) {
                        $worse["{$id}: {$b}"] = $a;
                    }
                }
            }
        }
    }
}
check(!$few, 'every trade has at least four of its own, every post at least 31 that can come up, each with two or three ways to go', $few);
check(!$words && !$long, 'every line reads as a sentence with the names in it, and fits its button', [array_slice($words, 0, 6), $long]);
check(!$codes, 'every choice does something the rules know', $codes);
check(!$worse, 'no choice is better than another in every way: there is always something to weigh', $worse);

$again = $first = [];
foreach (['stand' => 'seller', 'rig' => 'geologist', 'garage' => 'desk', 'club' => 'bar'] as $kind => $post) {
    for ($uid = 1; $uid <= 60; $uid++) {
        $done = $last = [];
        for ($day = 20000; $day < 20120; $day++) {
            $key = firm_turn_key($uid, $kind, $post, 20000, $day, $done);
            if (isset($last[$key]) && $day - $last[$key] < MCC_TURN_AGAIN + 1) {
                $again[] = "{$kind} {$uid}: {$key} after " . ($day - $last[$key]);
            }
            $last[$key] = $day;
            array_unshift($done, ['day' => $day, 'what' => $key, 'kind' => $kind, 'post' => $post]);
        }
        $first[] = firm_turn_key($uid, $kind, $post, 20000, 20000)[0];
    }
}
check(!$again, 'somebody who comes every day for four months sees nothing twice in a month', array_slice($again, 0, 5));
check(!array_diff($first, ['k', 'p']), "the first day is always the trade's own", array_count_values($first));
$own = array_map(fn (string $k): bool => $k[0] !== 'a', firm_turn_order(7, 'garage', 'mechanic'));
$gap = $most = 0;
foreach ($own as $is) {
    $gap = $is ? 0 : $gap + 1;
    $most = max($most, $gap);
}
check($most <= 6, "and there is one of the trade's own most weeks", $most);
$moved = firm_turn_key(5, 'garage', 'desk', 20000, 20000, []);
check(firm_turn_key(5, 'garage', 'desk', 20001, 20001, [['day' => 20000, 'what' => $moved, 'kind' => 'garage', 'post' => 'desk']]) !== $moved, 'leaving and coming back does not bring the same one round again');

$f = ['id' => 7, 'kind' => 'garage', 'name' => 'The Works', 'size' => 2, 'rep' => 500, 'cond' => 800, 'morale' => 50, 'heat' => 300, 'till' => 12345, 'tended' => 20000, 'st' => ['boost' => []]];
[$low] = firm_turn_chance(50, 0.78, ['wet', -20, 'rain'], $f, 'rain');
[$high, $why] = firm_turn_chance(50, 1.21, ['wet', -20, 'rain'], $f, 'clear');
check($low === 20 && $high === 66 && count($why) === 1, 'who you are and what the day is like move the chance, and only what is true is counted', [$low, $high, $why]);
check(firm_turn_chance(5, 0.78, null, $f, 'clear')[0] === 10 && firm_turn_chance(89, 1.21, null, $f, 'clear')[0] === 90, 'nothing is certain either way');

$g = $f;
$did = firm_turns_count($g, array_fill(0, 12, 'T3 R3 C3 M3 H3'), 20001);
check($g['st']['boost'] === [[3, 1]] && $g['rep'] === 500 && $g['cond'] === 800 && $did[0] === 'T3' && implode('', array_slice($did, 1)) === '', 'twelve people at their best are worth three points in a day and no more', [$g, $did]);
$g = $f;
firm_turns_count($g, array_fill(0, 12, 't3 r3 c3 m3 h3'), 20001);
check($g['st']['boost'] === [[-2, 1]] && $g['rep'] === 500 && $g['cond'] === 800, 'twelve people at their worst cost two', $g);
$g = $f;
$did = firm_turns_count($g, ['T2 c', 't R2', 'S F L'], 20001);
check($g['st']['boost'] === [[1, 1]] && $g['rep'] === 502 && $g['cond'] === 797 && $did === ['T2 c', 't R', ''], 'what each did is counted in order, until the day is full', [$g, $did]);
$g = $f;
for ($d = 20001; $d < 20400; $d++) {
    $g['tended'] = $d;
    firm_turns_count($g, ['r2', 'c2', 'm2', 'h2'], $d);
}
for ($i = 0; $i < 4; $i++) {
    $h = ['tended' => 20400, 'heat' => 0] + $f;
    for ($d = 20400; $d < 20800; $d++) {
        $h['tended'] = $d;
        firm_turns_count($h, [['r2', 'c2', 'm2', 'h2'][$i]], $d);
    }
    $g = ['rep' => min($g['rep'], $h['rep']), 'cond' => min($g['cond'], $h['cond']), 'morale' => min($g['morale'], $h['morale']), 'heat' => $i === 3 ? $h['heat'] : 0] + $g;
}
check($g['rep'] >= 350 && $g['cond'] >= 650 && $g['morale'] >= 40 && $g['heat'] <= 200 && $g['till'] === 12345, 'four hundred days of spite with nothing to mend it stop at the floors, and never touch the till', $g);
$g = $f;
firm_turns_count($g, ['t2 r2 c2 m2 h2', 'C2'], 20000 + MCC_FIRM_AWAY[0] + 1);
check($g['st']['boost'] === [] && $g['rep'] === 500 && $g['cond'] === 806 && $g['heat'] === 300, 'while the owner is away nothing that goes wrong counts, and what goes right still does', $g);
check(firm_turn_purse('garage', 'mechanic', 1500) === 750 && firm_turn_purse('garage', 'mechanic', 5700) === 300 && firm_turn_purse('garage', 'mechanic', 6000) === 0 && firm_turn_purse('garage', 'mechanic', null) === 0, 'a purse and a wage together are never more than a wage alone may be');
exit($bad ? 1 : 0);
