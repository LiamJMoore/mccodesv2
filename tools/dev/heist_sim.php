<?php
declare(strict_types=1);
/**
 * LMCodes: the last door of a heist where nothing was promised, worked out in full:  php tools/dev/heist_sim.php
 *
 * For crews of two, three and four, it looks for the mix of share, watch and run at which none of the three pays better than another, which is
 * where players who learn from each other end up. It uses the game's own sums, heist_moves(), and every way the others can choose and be caught.
 * "Won back" is how much of what a runner buries the others win again in fights. "Worth" is what a job brings each player, in parts of
 * the even share of an ordinary heist: it must never be above 1, or a crew with no promises would print money.
 * Exits 1 if one of the three is hardly ever played, or if the worth is above 1. No database.
 */
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
function bonus_provide(callable $f): void {}
function fight_listen(callable $f): void {}
require dirname(__DIR__, 2) . '/engine/mods/HeistCrew.php';

const EACH = 100000;

/** What one player can expect who does $me while the others do $them, with $back of the buried money won again. */
function sim_pays(string $me, array $them, float $back): float
{
    $quiet = array_merge([$me], $them);
    $run = array_keys($quiet, 'run', true);
    $watch = count(array_keys($quiet, 'watch', true));
    $p = $watch > 0 ? MCC_HEIST_CATCH[min(3, $watch)] / 100 : 0.0;
    $sum = 0.0;
    for ($mask = 0; $mask < 1 << count($run); $mask++) {
        $rolls = array_fill(0, count($quiet), 100);
        $odds = 1.0;
        foreach ($run as $i => $u) {
            $caught = ($mask >> $i & 1) === 1;
            $rolls[$u] = $caught ? 1 : 100;
            $odds *= $caught ? $p : 1 - $p;
        }
        if ($odds <= 0) {
            continue;
        }
        $m = heist_moves($quiet, EACH, $rolls);
        $lost = array_sum(array_map(fn (array $r): int => $r['buried'][0] ?? 0, $m));
        $sum += $odds * ($m[0]['now'] + array_sum($m[0]['buried']) * (1 - $back) + $lost * $back);
    }
    return $sum / EACH;
}

/** The same against others who choose at random in these proportions. */
function sim_expect(array $mix, int $n, float $back): array
{
    static $known = [];
    $moves = ['share', 'watch', 'run'];
    $out = [0.0, 0.0, 0.0];
    for ($k = 0; $k < 3 ** ($n - 1); $k++) {
        $them = [];
        $odds = 1.0;
        for ($i = 0, $x = $k; $i < $n - 1; $i++, $x = intdiv($x, 3)) {
            $them[] = $moves[$x % 3];
            $odds *= $mix[$x % 3];
        }
        foreach ($moves as $j => $me) {
            $out[$j] += $odds * ($known["{$back}:{$n}:{$k}:{$j}"] ??= sim_pays($me, $them, $back));
        }
    }
    return $out;
}

$bad = 0;
echo "players  won back   share  watch    run   worth\n";
foreach ([2, 3, 4] as $n) {
    foreach ([0.0, 1 / 3, 0.6] as $back) {
        $mix = [1 / 3, 1 / 3, 1 / 3];
        $avg = [0.0, 0.0, 0.0];
        for ($t = 0; $t < 5000; $t++) {
            $pay = sim_expect($mix, $n, $back);
            $w = array_map(fn (float $v): float => exp(60 * ($v - max($pay))), $pay);
            foreach ($mix as $j => $v) {
                $mix[$j] = $v + 0.01 * ($w[$j] / array_sum($w) - $v);
                $avg[$j] += $t >= 2500 ? $mix[$j] / 2500 : 0;
            }
        }
        $pay = sim_expect($avg, $n, $back);
        $worth = $avg[0] * $pay[0] + $avg[1] * $pay[1] + $avg[2] * $pay[2];
        printf("%7d  %7.0f%%  %5.0f%%  %4.0f%%  %4.0f%%   %.3f\n", $n, $back * 100, $avg[0] * 100, $avg[1] * 100, $avg[2] * 100, $worth);
        $bad += min($avg) < 0.05 || $worth > 1 ? 1 : 0;
    }
}
echo $bad === 0 ? "All three are played, and it is never worth more than an ordinary heist.\n" : "{$bad} of these are out of balance.\n";
exit($bad === 0 ? 0 : 1);
