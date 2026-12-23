<?php
/**
 * LMCodes: what the ladder of gyms is worth:  php tools/dev/gyms_sim.php
 *
 * First, the day on which each gym's training is done, for somebody who puts so many full bars a day into the gym, and
 * what the fee is against an ordinary day's money at the level they are then. The levels by day are the steady player's in
 * tools/dev/income.php. Then a day of training at levels 5, 20 and 50 (four bars, the home and the other bonuses usual at
 * that level) in the cellar, which is the game as it was, and with the gyms open by then, each stat where it does best. No
 * database. Exits 1 if the most anybody gains is more than eight percent, or the top is reached in under two months of heavy training.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
$root = dirname(__DIR__, 2);
foreach (['Bonus', 'mods/Payday', 'mods/Gym'] as $f) {
    require_once "{$root}/engine/{$f}.php";
}
const DAYS = [1 => 0, 5 => 1, 10 => 7, 15 => 19, 20 => 39, 30 => 93, 40 => 154, 50 => 218, 75 => 389, 100 => 577];
const BARS = ['Casual, 1 bar' => 1, 'Keen, 4 bars' => 4, 'Heavy, 8 bars' => 8];
$level = function (float $day): int {
    [$l0, $d0] = [1, 0];
    foreach (DAYS as $l => $d) {
        if ($day <= $d) {
            return (int)($l0 + ($l - $l0) * ($day - $d0) / max(1, $d - $d0));
        }
        [$l0, $d0] = [$l, $d];
    }
    return 100;
};
$when = [];
foreach (BARS as $who => $bars) {
    $did = 0;
    for ($d = 0; $d < 3000; $d++) {
        $did += $bars * (10 + 2 * $level($d * ($bars === 1 ? .45 : 1)));               // the casual one goes up at about that share of the speed
        foreach (MCC_GYMS as $k => $g) {
            $when[$who][$k] ??= $did >= $g['train'] ? $d : null;
        }
    }
}
printf("%-20s%10s%12s%s%14s\n", 'Training done on day', 'sessions', 'fee', implode('', array_map(fn (string $w): string => str_pad($w, 16, ' ', STR_PAD_LEFT), array_keys(BARS))), 'days of money');
foreach (MCC_GYMS as $k => $g) {
    $l = max(1, $level($when['Keen, 4 bars'][$k]));
    printf("%-20s%10s%12s%s%14.1f\n", html_entity_decode($g['name'], ENT_QUOTES), number_format($g['train']), number_format($g['fee']), implode('', array_map(fn (string $w): string => str_pad((string)$when[$w][$k], 16, ' ', STR_PAD_LEFT), array_keys(BARS))), $g['fee'] / ordinary_day($l));
}
$most = 0.0;
echo "\nA day of four bars, points of stat (all of it in one stat; even over the four)\n";
foreach ([5 => [100, 0], 20 => [450, 15], 50 => [2070, 35]] as $l => [$will, $bonus]) {
    $open = array_filter(array_keys(MCC_GYMS), fn (string $k): bool => $when['Keen, 4 bars'][$k] <= DAYS[$l]);
    $day = function (int $adds) use ($l, $will, $bonus): float {
        $sum = 0.0;
        $w = $will;
        for ($b = 0; $b < 4; $b++) {
            $sum += gym_expected($w, 10 + 2 * $l, gym_percent($bonus, $adds));
            $w = min($will, max(0, $w - 2 * (10 + 2 * $l)) + 480);
        }
        return $sum;
    };
    $was = $day(0);
    $line = '';
    $even = 0.0;
    foreach (array_column(MCC_GYM_STATS, 0) as $stat) {
        $now = $day(max(array_map(fn (string $k): int => gym_adds($k, $stat), $open)));
        $line .= sprintf('  %s %s (+%.1f%%)', $stat, number_format($now), ($now / $was - 1) * 100);
        $even += $now / 4;
        $most = max($most, $now / $was - 1);
    }
    printf("Level %d, will %s, other bonuses %d%%, %s: before %s.%s  even %s (+%.1f%%)\n", $l, number_format($will), $bonus, count($open) . ' gyms open', number_format($was), $line, number_format($even), ($even / $was - 1) * 100);
}
$bad = $most > .08 || $when['Heavy, 8 bars']['ormolu'] < 60;
echo $bad ? "NOT RIGHT\n" : "Steady.\n";
exit($bad ? 1 : 0);
