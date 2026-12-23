<?php
declare(strict_types=1);
/**
 * What a crime is worth with one press, and done properly, worked out exactly from the sums in engine/mods/Caper.php and the book.
 *     php tools/dev/capers.php          needs no database
 * "Sensible" always takes the choice worth most; "bold" and "careful" never think about it. Worth is in percent of the crime's
 * pay, with a minute in a cell for a crime of ordinary size costed at what the player would have earned in it. Exits 1 if
 * doing it properly is worse than a press by much, or better by much. tests/v4/craft.py runs it.
 */
if (PHP_SAPI !== 'cli') {
    exit;
}
$root = dirname(__DIR__, 2);
foreach (['helpers', 'Bonus', 'Progress', 'mods/Payday', 'mods/Streets', 'mods/Caper', 'mods/CaperScene'] as $f) {
    require_once "{$root}/engine/{$f}.php";
}
function money_formatter(int $n): string
{
    return '$' . number_format($n);
}
const CELL = 12;              // percent of a crime's pay that being caught costs beside it
/** The most (or what a habit gets) from here on, in percent of the crime's pay: ['worth', 'money', 'cell' => chance of one, 'end' => chance of finishing]. */
$play = function (string $trade, array $ids, float $base, int $steps, array $who, string $how) use (&$play): array {
    $go = function (int $step, int $pot, int $marks) use (&$go, $trade, $ids, $base, $steps, $who, $how): array {
        $job = ['step' => $step, 'steps' => $steps, 'pot' => $pot, 'marks' => $marks, 'look' => false];
        if ($step >= $steps) {
            $m = caper_hand($job);
            return ['worth' => $m, 'money' => $m, 'cell' => 0.0, 'end' => 1.0];
        }
        $ways = $step === 0 ? caper_book()[$trade]['in'] : caper_moment($ids[$step - 1])['ways'];
        $best = $how === 'sensible' && $step > 0 ? ['worth' => caper_hand($job), 'money' => caper_hand($job), 'cell' => 0.0, 'end' => 0.0] : null;
        foreach ($how === 'bold' ? [$ways[0]] : ($how === 'careful' ? [end($ways)] : $ways) as $w) {
            $p = caper_way_odds($w, $base, $job, $who, 0)['chance'] / 100;
            $a = $go($step + 1, $pot + $w['pay'], $marks);
            $b = $go($step + 1, $w['risk'] === 'drop' ? max(10, $pot - MCC_SCENE_DROP) : $pot, $marks + ($w['risk'] === 'drop' ? 0 : 1));
            $r = ['cell' => $p * $a['cell'] + (1 - $p) * ($b['cell'] / 2 + .25), 'worth' => $p * $a['worth'] + (1 - $p) * ($b['worth'] / 2 - CELL / 4)];
            foreach (['money', 'end'] as $k) {
                $r[$k] = $p * $a[$k] + (1 - $p) * $b[$k] / 2;
            }
            if ($best === null || $r['worth'] > $best['worth']) {
                $best = $r;
            }
        }
        return $best;
    };
    return $go(0, 100, 0);
};
$bad = [];
mt_srand(7);
foreach ([['usual for the level', 1.0], ['twice the usual', 2.0], ['half of it', 0.5]] as [$words, $times]) {
    $who = ['level' => 30];
    foreach (['strength', 'agility', 'guard', 'labour', 'IQ'] as $stat) {
        $who[$stat] = caper_usual($stat, 30) * $times;
    }
    $own = caper_stats('touch', $who);
    printf("Stats %s: %+d on a press\n%8s%8s%10s%26s%22s%22s\n", $words, $own, 'chance', 'steps', 'one press', 'sensible (ends, cell)', 'bold', 'careful');
    foreach ([[90, 2], [70, 2], [50, 2], [80, 3], [60, 3], [40, 3], [70, 4], [50, 4], [25, 4]] as [$chance, $steps]) {
        $p = max(1, min(MCC_CAPER_TOP, $chance + $own));
        $keep = array_sum(MCC_CAPER_KEEP) / 3;
        $press = $p + caper_near($p) * $keep / 100 - (100 - $p) / 2 * CELL / 100;
        $sum = [];
        $n = 0;
        foreach (array_diff(array_keys(MCC_CAPER_TRADES), []) as $trade) {
            $ids = array_keys(caper_book()[$trade]['moments'] + caper_book()['any']['moments']);
            for ($i = 0; $i < 6; $i++, $n++) {
                usort($ids, fn (): int => mt_rand(0, 1) * 2 - 1);
                foreach (['sensible', 'bold', 'careful'] as $how) {
                    foreach ($play($trade, $ids, caper_step_chance($chance, $steps), $steps, $who, $how) as $k => $v) {
                        $sum[$how][$k] = ($sum[$how][$k] ?? 0) + $v;
                    }
                }
            }
        }
        $f = fn (string $how, string $k): float => $sum[$how][$k] / $n;
        printf("%7d%%%8d%10.1f%10.1f (%2d%%, %2d%%)%22.1f%22.1f\n", $chance, $steps, $press, $f('sensible', 'worth'), $f('sensible', 'end') * 100, $f('sensible', 'cell') * 100, $f('bold', 'worth'), $f('careful', 'worth'));
        $more = $f('sensible', 'worth') / $press;
        if ($chance >= 40 && ($more < 0.98 || $more > 1.35)) {
            $bad[] = sprintf('%s, %d%% in %d: %.2f times a press', $words, $chance, $steps, $more);
        }
    }
}
echo "\nA trade, with five bars of brave a day in it: level 10 after ", round(caper_need(10) / 500, 1), ' days, 25 after ', round(caper_need(25) / 500), ', 50 after ', round(caper_need(50) / 500), ', 100 after ', round(caper_need(100) / 500), ".\n";
echo 'A kit: ', implode(', ', array_map(fn (int $l): string => money_formatter(caper_kit_price($l)) . " at level {$l}", [1, 5, 10, 20, 50, 100])), ".\n";
foreach ([1, 10, 20, 50, 100] as $l) {      // what the kit's points earn over its life, a bar of brave being worth what the yardstick in Heist.php says
    $bar = (3 + 2 * $l) * (80 + 4 * $l);
    echo "  level {$l}: brings about ", money_formatter((int)($bar * MCC_CAPER_KIT['bars'] * MCC_CAPER_KIT['points'] / 70)), "\n";
}
echo $bad ? "\n" . implode("\n", $bad) . "\n" : "\nIn balance.\n";
exit($bad ? 1 : 0);
