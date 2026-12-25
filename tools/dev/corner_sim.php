<?php
/**
 * LMCodes: how the ring behaves:  php tools/dev/corner_sim.php [--n=600] [--book] [--life]
 *
 * Styles against styles, how bouts end, what a gap in class is worth (for the bookmaker's sum in corner_chance()), and
 * what a good corner is worth. --book holds the bookmaker's chances against the ring; --life plays a steady manager for sixty
 * days and says what it comes to. Needs no database.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
$engine = dirname(__DIR__, 2) . '/engine';
foreach (['Bonus', 'Art', 'mods/Motors', 'mods/CornerRing', 'mods/CornerTell', 'mods/Corner'] as $file) {
    require "{$engine}/{$file}.php";
}
$opt = getopt('', ['n::', 'book', 'life']);
$n = max(50, (int)($opt['n'] ?? 600));
if (isset($opt['book'])) {
    book($n);
    exit;
}
if (isset($opt['life'])) {
    require "{$engine}/mods/Phone.php";
    foreach ([5, 20, 50] as $level) {
        life($level);
    }
    exit;
}

/** The chances on the board against what happens, in tenths of the scale, and what a punter gets back who only ever backs that sort. */
function book(int $n): void
{
    $now = time();
    $bins = $by = [];
    $loss = 0.0;
    $all = $n * 40;
    for ($i = 0; $i < $all; $i++) {
        $rounds = [4, 6, 8, 10][$i % 4];
        $class = random_int(24, 80);
        $two = [];
        foreach ([0, random_int(-9, 9)] as $gap) {
            $two[] = corner_make(random_int(1, 2000000000), $class + $gap, 'house', $now) + ['fresh' => random_int(500, 1000), 'over' => random_int(-20, 40), 'morale' => random_int(30, 90), 'form' => random_int(-6, 6)];
        }
        [$a, $b] = $two;
        $p = corner_chance($a, $b, $rounds) / 1000;
        $o = ring_run(corner_first_bell(['city' => -1, 'grudge' => 0, 'rounds' => $rounds], ['a' => $a + ['state' => 'house'], 'b' => $b + ['state' => 'house']]))['over'];
        $w = $o['winner'] === 'a' ? 1 : ($o['winner'] === '' ? 0.5 : 0);
        $loss += ($w - $p) ** 2;
        foreach ([[$p, $w, 'a'], [1 - $p, 1 - $w, 'b']] as [$q, $v, $x]) {
            $k = (int)min(9, floor($q * 10));
            $bins[$k] ??= [0, 0, 0, 0];
            $bins[$k][0]++;
            $bins[$k][1] += $q;
            $bins[$k][2] += $v;
            $bins[$k][3] += $o['winner'] === '' ? 1 : ($v === 1 ? corner_pays((int)round($q * 1000)) / 100 : 0);
        }
        $by[$rounds] ??= [0, 0, 0];
        $k = $p > 0.5 ? 1 : -1;
        $by[$rounds][0]++;
        $by[$rounds][1] += $k > 0 ? $p : 1 - $p;
        $by[$rounds][2] += $k > 0 ? $w : 1 - $w;
    }
    ksort($bins);
    echo "On the board   happens   back for each dollar\n";
    foreach ($bins as [$c, $q, $v, $back]) {
        printf("%5.1f%%        %5.1f%%    %.2f   (%d)\n", 100 * $q / $c, 100 * $v / $c, $back / $c, $c);
    }
    foreach ($by as $r => [$c, $q, $v]) {
        printf("favourites over %d rounds: %.1f%% on the board, %.1f%% in the ring\n", $r, 100 * $q / $c, 100 * $v / $c);
    }
    printf("mean square error %.4f\n", $loss / $all);
}

/** Sixty days of somebody who fills every place, is in the corner every time, and reads it right two times in three. */
function life(int $level): void
{
    $day = 86400;
    $places = $level < 10 ? 2 : ($level < 30 ? 3 : 4);
    $help = ['gym' => 10, 'mend' => 0, 'trainer' => 0, 'read' => 66];
    $runs = 60;
    $sum = ['won' => 0, 'bouts' => 0, 'purse' => 0.0, 'spent' => 0.0, 'class' => 0.0, 'miles' => 0];
    for ($run = 0; $run < $runs; $run++) {
        for ($who = 0; $who < $places; $who++) {
            $t = 1000000000;
            $f = corner_make(random_int(1, 2000000000), 29, ['gym', 'jail', 'street'][$who % 3], $t) + ['fresh' => 900, 'over' => 0, 'morale' => 55, 'form' => 0, 'trust' => 40, 'miles' => 0, 'injury_until' => 0, 'rested_until' => 0, 'camp_at' => $t, 'focus' => 'bag', 'state' => 'own'];
            $sum['spent'] += 5;
            for ($d = 0; $d < 60; $d++) {
                $t += $day;
                $f['focus'] = $f['fresh'] < 700 ? 'rest' : ['ropes', 'spar', 'road', 'bag'][$d % 4];
                $f = corner_camp($f, $help, $t);
                $sum['spent'] += $d % 2 === 0 ? 0.5 : 0;
                if ($f['fresh'] < 700 || $f['rested_until'] > $t || $f['miles'] >= 100) {
                    continue;
                }
                $class = corner_class($f);
                $rounds = $class < 36 ? 4 : ($class < 48 ? 6 : 8);
                $o = corner_make(random_int(1, 2000000000), $class + random_int(-4, 4), 'house', $t) + ['fresh' => 900, 'over' => 0, 'morale' => 50, 'form' => 0, 'state' => 'house'];
                $chance = corner_chance($f, $o, $rounds);
                $s = corner_first_bell(['city' => -1, 'grudge' => 0, 'rounds' => $rounds], ['a' => $f, 'b' => $o]);
                while ($s['over'] === null) {
                    $next = ring_pick($s, 'b');
                    $see = random_int(1, 100) <= 66 ? $next : array_rand(MCC_RING_EDGE);
                    $see = $see === 'eye' ? 'box' : $see;
                    $word = 'box';
                    $top = -99;
                    foreach (array_keys(MCC_RING_EDGE) as $p) {
                        $v = MCC_RING_EDGE[$p][$see] * 4 + (MCC_RING_STYLES[$f['style']]['fits'][$p] ?? 0) + ($p === 'hold' ? ($s['a']['legs'] < 30 || $s['a']['dazed'] > 22 ? 20 : -8) : 0) + ($p === 'bomb' && $s['b']['dazed'] > 15 ? 15 : 0);
                        [$word, $top] = $v > $top ? [$p, $v] : [$word, $top];
                    }
                    $s = ring_round($s, random_int(1, 100) <= corner_listens($f, $s['a']) ? $word : array_key_first(MCC_RING_STYLES[$f['style']]['leans']), $next);
                }
                $won = $s['over']['winner'] === 'a';
                $units = MCC_CORNER_PURSE[$rounds] * (0.72 + (1000 - $chance) / 1700);
                $sum['purse'] += $won ? $units : $units * MCC_CORNER_LOSER / 100;
                $sum['won'] += $won ? 1 : 0;
                $sum['bouts']++;
                $hurt = min(120, $s['a']['head']);
                $out = !$won && in_array($s['over']['how'], ['ko', 'tko'], true);
                $f['miles'] += 1 + (int)round($hurt / 32) + ($out ? 4 : 0);
                $f['trust'] = min(100, $f['trust'] + ($won ? 6 : 3));
                $f['form'] = max(-10, min(10, $f['form'] + ($won ? 2 : -2)));
                $f['morale'] = max(0, min(100, $f['morale'] + ($won ? 14 : -12)));
                $f['rested_until'] = $t + (int)(3600 * (12 + $s['round'] * 3 + $hurt * 0.3 + ($out ? 50 : 0)));
                $f['fresh'] = max(50, $f['fresh'] - 250 - (int)(4 * $hurt) - 20 * $s['round']);
                $f['chin'] -= $out ? 11 : 0;
            }
            $sum['class'] += corner_class($f);
            $sum['miles'] += $f['miles'];
        }
    }
    $days = $runs * 60;
    $clear = ($sum['purse'] - $sum['spent']) / $days;
    printf("level %d, %d fighters: %.2f bouts a day, %d%% won, %.1f units in and %.1f out, so $%s a day. After 60 days: class %.0f, miles %.0f\n", $level, $places, $sum['bouts'] / $days, 100 * $sum['won'] / $sum['bouts'], $sum['purse'] / $days, $sum['spent'] / $days,
        number_format(phone_day($level) / 100 * $clear), $sum['class'] / $runs / $places, $sum['miles'] / $runs / $places);
}
/** Somebody of a class and style: their style's qualities are a little above it and the rest a little below. */
$make = function (string $style, float $class, int $spread = 5): array {
    $up = ['boxer' => ['speed', 'craft'], 'swarmer' => ['wind', 'heart'], 'slugger' => ['power', 'chin'], 'counter' => ['craft', 'speed'], 'mauler' => ['power', 'wind']][$style];
    $f = ['style' => $style, 'habit' => '', 'gift' => ''];
    foreach (MCC_RING_STATS as $k => $_) {
        $f[$k] = $class + (in_array($k, $up, true) ? 8 : -4) + random_int(-$spread, $spread);
    }
    return $f;
};
$styles = array_keys(MCC_RING_STYLES);
echo "Of a hundred bouts over eight rounds between equals of class 50, how many the one on the left wins (a draw is half)\n" . str_pad('', 10);
foreach ($styles as $b) {
    echo str_pad($b, 10, ' ', STR_PAD_LEFT);
}
echo "\n";
foreach ($styles as $a) {
    echo str_pad($a, 10);
    foreach ($styles as $b) {
        $w = 0;
        for ($i = 0; $i < $n; $i++) {
            $o = ring_run(ring_start($make($a, 50), $make($b, 50), 8))['over'];
            $w += $o['winner'] === 'a' ? 1 : ($o['winner'] === '' ? 0.5 : 0);
        }
        echo str_pad((string)round(100 * $w / $n), 10, ' ', STR_PAD_LEFT);
    }
    echo "\n";
}
echo "\nHow they end, by class and rounds: ko / tko / cut / split / points / draw, in a hundred, and downs in a bout\n";
foreach ([[20, 4], [35, 4], [50, 6], [50, 8], [65, 8], [80, 10]] as [$class, $rounds]) {
    $how = [];
    $downs = 0;
    for ($i = 0; $i < $n * 2; $i++) {
        $s = ring_run(ring_start($make($styles[random_int(0, 4)], $class), $make($styles[random_int(0, 4)], $class), $rounds));
        $how[$s['over']['how']] = ($how[$s['over']['how']] ?? 0) + 1;
        $downs += $s['a']['downs'] + $s['b']['downs'];
    }
    echo "class {$class}, {$rounds} rounds: " . implode(' / ', array_map(fn ($k) => round(100 * ($how[$k] ?? 0) / $n / 2), ['ko', 'tko', 'cut', 'split', 'points', 'draw'])) . '   ' . round($downs / $n / 2, 2) . "\n";
}
echo "\nA gap in class, over six rounds: in a hundred for the better one\n";
foreach ([0, 3, 6, 10, 15, 20, 30] as $gap) {
    $w = 0;
    for ($i = 0; $i < $n * 2; $i++) {
        $o = ring_run(ring_start($make($styles[random_int(0, 4)], 45 + $gap / 2), $make($styles[random_int(0, 4)], 45 - $gap / 2), 6))['over'];
        $w += $o['winner'] === 'a' ? 1 : ($o['winner'] === '' ? 0.5 : 0);
    }
    echo str_pad((string)$gap, 4) . round(100 * $w / $n / 2) . "\n";
}
/** A corner that reads: told the other's next plan so often in a hundred, it answers with the best word on paper. */
$reads = function (int $right) {
    return function (array $s, string $next) use ($right): string {
        $seen = random_int(1, 100) <= $right ? $next : array_rand(array_diff_key(MCC_RING_EDGE, [$next => 1]));
        $seen = $seen === 'eye' ? 'box' : $seen;
        if ($s['b']['dazed'] > 15) {
            return 'bomb';
        }
        if ($s['a']['legs'] < 30 || $s['a']['dazed'] > 22) {
            return 'hold';
        }
        $best = 'box';
        $top = -99;
        foreach (array_keys(MCC_RING_EDGE) as $p) {
            $v = ring_worth(['streak' => $s['a']['plan'] === $p ? $s['a']['streak'] + 1 : 1] + $s['a'], $p, $seen, $s['round'] + 1, $s['rounds']) + ($p === 'hold' ? -8 : 0);
            [$best, $top] = $v > $top ? [$p, $v] : [$best, $top];
        }
        return $best;
    };
};
echo "\nWhat a corner is worth between equals of class 45 over six rounds: in a hundred won\n";
$corner = function (string $what) use ($n, $make, $styles, $reads): float {
    $w = 0;
    for ($i = 0; $i < $n * 2; $i++) {
        $s = ring_start($make($styles[random_int(0, 4)], 45), $make($styles[random_int(0, 4)], 45), 6);
        while ($s['over'] === null) {
            $next = ring_pick($s, 'b');
            $mine = match ($what) { 'nobody' => ring_pick($s, 'a'), 'random' => array_rand(MCC_RING_EDGE), 'same' => array_key_first(MCC_RING_STYLES[$s['a']['style']]['leans']), 'worst' => $reads(100)($s, ['box' => 'press', 'press' => 'box', 'body' => 'counter', 'counter' => 'body', 'hold' => 'bomb', 'bomb' => 'hold', 'eye' => 'press'][$next]), default => $reads((int)$what)($s, $next) };
            $s = ring_round($s, $mine, $next);
        }
        $w += $s['over']['winner'] === 'a' ? 1 : ($s['over']['winner'] === '' ? 0.5 : 0);
    }
    return round(50 * $w / $n);
};
foreach (['nobody' => 'left to themselves', 'random' => 'any word that comes', 'same' => 'their own style every round', 'worst' => 'reading it wrong every time', '70' => 'reading it right 7 times in 10', '80' => '8 times in 10', '90' => '9 times in 10'] as $k => $say) {
    echo str_pad($say, 34) . $corner((string)$k) . "\n";
}
$t = microtime(true);
for ($i = 0; $i < 200; $i++) {
    ring_run(ring_start($make('boxer', 50), $make('mauler', 50), 8));
}
echo "\nA bout takes " . round((microtime(true) - $t) * 5, 2) . " ms\n";
