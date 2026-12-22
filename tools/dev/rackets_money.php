<?php
/**
 * LMCodes: what the street map is worth, by playing it:  php tools/dev/rackets_money.php [--days=28] [--runs=60]
 *
 * It runs engine/mods/Rackets.php itself, hour by hour, with no database. Three players at each level: a careful one who
 * looks in three times a day, one who squeezes everything, and one who comes once a day and collects. Then the odds of
 * taking a block, and of keeping one when a mob comes for it.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
$root = dirname(__DIR__, 2);
$GLOBALS['mcc_bonus_providers'] = [];
foreach (['Art', 'Bonus', 'Combat', 'mods/Outfit', 'mods/Turf', 'mods/Rackets'] as $f) {
    if ($f === 'mods/Turf') {
        require $root . '/engine/Progress.php';
    }
    require "{$root}/engine/{$f}.php";
}
$o = getopt('', ['days::', 'runs::']);
[$days, $runs] = [max(1, (int)($o['days'] ?? 28)), max(1, (int)($o['runs'] ?? 60))];
$from = 1800000000;
$city_of = [5 => [2, 3], 20 => [4, 14], 50 => [9, 50]];          // where each lives: a city and the level it opens at

$play = function (string $how, int $level, string $racket, int $id, int $city_level) use ($days, $from): array {
    $x = ['level' => $level, 'gang' => 0, 'city_level' => $city_level, 'quill' => false, 'guard' => $how === 'careful' ? ['trade' => 'lookout', 'level' => 3, 'name' => 'Lou'] : null, 'minds' => 0, 'near' => $how === 'careful' ? 1 : 0, 'here' => 2];
    $unit = racket_unit($level, $city_level);
    $b = ['id' => $id, 'city' => intdiv($id, 100), 'inc_seq' => 0] + racket_fresh([], 2, $from);
    $b['racket'] = $racket;
    $b['rate'] = $how === 'squeeze' ? 3 : 1;
    $money = -$unit * MCC_RACKET_SETUP;
    $spent = $raids = 0;
    for ($h = 0; $h < $days * 24; $h++) {
        $now = $from + $h * 3600;
        $visit = in_array($h % 24, $how === 'daily' ? [20] : [8, 14, 22], true);
        if (!$visit) {
            continue;
        }
        $b['tended'] = $now;
        [$b, $said] = racket_advance($b, $now, $x);
        $raids += count(array_filter($said, fn (array $s): bool => $s[0] === 'raid'));
        $pay = $b['till'] / 100 * ($racket === 'book' ? random_int(40, 160) / 100 : 1);
        $money += $pay;
        $b['till'] = $b['filled'] = 0;
        if ($how === 'careful') {
            if ($b['walked'] <= $now - 20 * 3600 && $b['good'] < 9000) {
                $b['walked'] = $now;
                $b['good'] = min(10000, $b['good'] + MCC_RACKET_WALK[1] * 100);
            }
            if ($b['treated'] <= $now - 2 * 86400 && $b['good'] < 6500) {
                $b['treated'] = $now;
                $b['good'] += MCC_RACKET_TREAT[1] * 100;
                $spent += $unit * MCC_RACKET_TREAT[0];
            }
            if ($b['beat_until'] <= $now && $b['eyes'] > 2500) {
                $b['beat_until'] = $now + 3 * 86400;
                $spent += $unit * MCC_RACKET_BEAT[2];
            }
            if ($b['raid_at'] > 0 && $b['raid_told'] > 0) {
                $b['shut_until'] = $b['raid_at'] + 3600;
            }
        }
        if ($b['inc'] !== '') {                      // the first way for the careful, the last for the rest
            $ways = racket_incidents()[$b['inc']]['ways'];
            [, $cost, $fx] = $how === 'careful' ? $ways[0] : end($ways);
            $spent += $unit * ($cost['money'] ?? 0) / 10;
            $money += $unit * ($fx['till'] ?? 0) / 10;
            $b['good'] = max(0, min(10000, $b['good'] + 100 * ($fx['good'] ?? 0)));
            $b['eyes'] = max(0, min(10000, $b['eyes'] + 100 * ($fx['eyes'] ?? 0)));
            $b['inc'] = '';
            $b['inc_at'] = $now + random_int(...MCC_RACKET_INCIDENT) * 3600;
        }
    }
    return [($money - $spent) / $days, $b['good'] / 100, $b['eyes'] / 100, $raids / $days * 7];
};
printf("What one block clears a day, after its costs, over %d days (wages of whoever is posted are not in it). A block that suits the racket fairly.\n", $days);
printf("%-12s", '');
foreach ($city_of as $level => [, $cl]) {
    printf("| level %-3d day's takings %6s ", $level, number_format(racket_unit($level, $cl)));
}
echo "\n";
$sum = [];
foreach (['careful', 'squeeze', 'daily'] as $how) {
    foreach (array_keys(MCC_RACKETS) as $racket) {
        printf('%-8s %-11s', $how, $racket);
        foreach ($city_of as $level => [$city, $cl]) {
            $id = 0;
            foreach (racket_city($city)['blocks'] as $k => $a) {
                $id = racket_suit($racket, $a['kind']) === 'fine' && !$a['beside'] ? $a['id'] : ($id ?: $a['id']);
            }
            $t = [0, 0, 0, 0];
            for ($i = 0; $i < $runs; $i++) {
                foreach ($play($how, $level, $racket, $id, $cl) as $k => $n) {
                    $t[$k] += $n / $runs;
                }
            }
            $sum[$how][$level] = ($sum[$how][$level] ?? 0) + $t[0] / count(MCC_RACKETS);
            printf('| %7s  good %3d eyes %3d raids %.1f/wk ', number_format($t[0]), $t[1], $t[2], $t[3]);
        }
        echo "\n";
    }
}
echo "\nThe average racket, times the blocks a player can hold (one more in a gang)\n";
foreach ($sum as $how => $by) {
    printf("%-8s", $how);
    foreach ($by as $level => $n) {
        printf(' level %d: %s (%s in a gang)', $level, number_format($n * racket_places($level, false)), number_format($n * racket_places($level, true)));
    }
    echo "\n";
}

echo "\nTaking a block from a mob: percent of attempts that work\n";
$others = fn (string $not): string => array_values(array_diff(array_keys(MCC_LEAN_ORDERS), [$not]))[random_int(0, 1)];
$beats = array_combine(array_column(MCC_LEAN_ORDERS, 'weak'), array_keys(MCC_LEAN_ORDERS));
$answer = array_flip($beats);
foreach (['guessing', 'reading the signs'] as $style) {
    printf('%-18s', $style);
    foreach (MCC_LEAN_GRIP as $grade => $grip) {
        $won = 0;
        for ($i = 0; $i < 20000; $i++) {
            for ($n = $dmg = 0; $n < 3 && $dmg < $grip; $n++) {
                $orders = racket_random_orders();
                if ($style === 'guessing') {
                    $move = array_rand(MCC_LEAN_MOVES);
                } elseif ($grade === 'loose') {
                    $move = $answer[$orders];
                } else {                             // told one thing it is not: the move that beats one of the other two and is not stopped by the other
                    $not = $others($orders);
                    $left = array_values(array_diff(array_keys(MCC_LEAN_ORDERS), [$not]));
                    $move = MCC_LEAN_ORDERS[$left[1]]['stops'] === $answer[$left[0]] ? $answer[$left[1]] : $answer[$left[0]];
                }
                $dmg += racket_hit($move, $orders, 2);
            }
            $won += $dmg >= $grip ? 1 : 0;
        }
        printf(' %s %.0f%%', $grade, $won / 200);
    }
    echo "\n";
}
echo "\nKeeping a block when somebody comes for it: percent held, by its grip\n";
foreach ([['a mob, orders that suit its temper', 'good', MCC_MOB_HIT, 2], ['a mob, orders chosen badly', 'bad', MCC_MOB_HIT, 2], ['a player with no idea', 'any', MCC_LEAN_HIT[0], 0], ['a player who guesses right half the time', 'half', MCC_LEAN_HIT[0], 0]] as [$say, $kind, $base, $edge]) {
    printf('%-42s', $say);
    foreach ([35, 50, 65, 80, 95] as $grip) {
        $held = 0;
        for ($i = 0; $i < 10000; $i++) {
            $dmg = 0;
            for ($n = 0; $n < 3; $n++) {
                $likes = random_int(1, 100) <= 60 ? 'muscle' : ['money', 'whisper'][random_int(0, 1)];
                $orders = racket_random_orders();
                $move = match ($kind) { 'good', 'bad' => $likes, 'any' => array_rand(MCC_LEAN_MOVES), 'half' => random_int(0, 1) ? $answer[$orders] : array_rand(MCC_LEAN_MOVES) };
                $dmg += racket_hit($move, match ($kind) { 'good' => 'men', 'bad' => 'terms', default => $orders }, $edge, $base);
            }
            $held += $dmg < $grip ? 1 : 0;
        }
        printf(' %d: %.0f%%', $grip, $held / 100);
    }
    echo "\n";
}
