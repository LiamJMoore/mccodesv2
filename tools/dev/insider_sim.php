<?php
/**
 * LMCodes: what being the insider comes to:  php tools/dev/insider_sim.php [--n=400]
 *
 * One shift a day for a year, over and over, with the game's own rolls (engine/mods/Insider.php and InsiderJob.php). What turns up is sold, to whoever
 * pays best without talk. The big job is done as often as it can be, in four ways. Prints a day's money beside crimes and missions, how the
 * jobs end, and what is lost with the post. It needs no database. Experience is before what a day can teach (engine/mods/Pace.php).
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
$root = dirname(__DIR__, 2);
foreach (['helpers', 'Bonus', 'Formula', 'Progress', 'mods/Payday', 'mods/Pace', 'mods/Careers', 'mods/Phone', 'mods/Score', 'mods/Insider', 'mods/InsiderJob'] as $f) {
    require_once "{$root}/engine/{$f}.php";
}
$times = max(20, (int)(getopt('', ['n::'])['n'] ?? 400));
$folk = [
    'careful' => ['bold' => 60, 'low' => 26, 'pips' => 9, 'greedy' => false, 'run' => 60, 'plant' => false],
    'quick' => ['bold' => 0, 'low' => 101, 'pips' => 6, 'greedy' => false, 'run' => 60, 'plant' => false],
    'greedy' => ['bold' => 20, 'low' => 45, 'pips' => 8, 'greedy' => true, 'run' => 75, 'plant' => false],
    'cold' => ['bold' => 60, 'low' => 40, 'pips' => 10, 'greedy' => false, 'run' => 60, 'plant' => true],
];
/** One big job. Returns [how it ended, percent of the haul kept, shifts it took]. */
$play = function (array $w, string $trade): array {
    $method = insider_book()[$trade]['eye'][2];
    $p = ['trade' => $trade, 'pips' => [0, 0, 0], 'you' => 5, 'men' => array_map(fn (int $m): array => [$m, random_int(0, 10), 0], [0, 1, 2, 3]), 'ask' => null, 'owes' => false, 'log' => [], 'slips' => 0];
    $settle = function () use (&$p, $w): void {
        if ($p['ask'] === null) {
            return;
        }
        if ($w['plant']) {
            $p['men'][$p['ask']][2] = 1;
            $p['you'] = max(0, $p['you'] - MCC_INSIDER_LET);
        } else {
            $p['men'][$p['ask']][1] = 0;
            $p['you'] = min(100, $p['you'] + MCC_INSIDER_SPOKE);
            $p['owes'] = true;
        }
        $p['ask'] = null;
    };
    $away = function () use (&$p, $w, $method): void {              // an hour spent on not being the one
        $in = array_keys(array_filter($p['men'], fn (array $m): bool => $m[2] === 0));
        if ($w['plant'] && $in) {
            if (random_int(1, 100) <= insider_plant_odds($method)) {
                insider_lay($p, $in[0], MCC_INSIDER_PLANT[0]);
                $p['you'] = max(0, $p['you'] - MCC_INSIDER_PLANT[1]);
            } else {
                $p['you'] = min(100, $p['you'] + MCC_INSIDER_PLANT[0]);
            }
        } else {
            $p['you'] = max(0, $p['you'] - MCC_INSIDER_LOW);
        }
    };
    for ($shifts = 1; $shifts < 60 && (array_sum($p['pips']) < $w['pips'] || min($p['pips']) < 1 || $p['you'] >= $w['low'] + 10); $shifts++) {
        if ($p['you'] >= $w['low']) {
            $away();
        } else {
            $i = array_search(min($p['pips']), $p['pips'], true);
            $bold = random_int(1, 100) > $w['bold'] ? 1 : 0;
            $p['pips'][$i] = min(MCC_INSIDER_TOP, $p['pips'][$i] + 1 + $bold);
            insider_trace($p, ...[...MCC_INSIDER_TRACE[$bold], insider_leaves($method, $i)]);
        }
        $settle();
        if ($p['you'] >= 100) {
            return ['sacked', 0, $shifts];
        }
    }
    $took = 0;
    for ($i = 0; $i < 3; $i++) {
        $way = $w['greedy'] ? 1 : 0;
        $won = random_int(1, 100) <= insider_chance($p, $i, $way);
        $took += insider_part($i, $way)[$won ? 0 : 1];
        if (!$won && ++$p['slips'] > 1) {
            return ['court', 0, $shifts];
        }
        $p['you'] = $won ? $p['you'] : min(95, $p['you'] + MCC_INSIDER_SLIP);
    }
    for ($i = 0; $i < MCC_INSIDER_SIT; $i++) {
        insider_trace($p, 8, 40, $method);
        $settle();
        $away();
        $settle();
        if ($p['you'] >= $w['run']) {
            return ['gone', $took * MCC_INSIDER_GONE / 100, $shifts + $i + 1];
        }
    }
    $named = random_int(1, 100) <= insider_named($p);
    return [$named ? ($p['you'] >= MCC_INSIDER_COURT ? 'court' : 'sacked') : 'stay', $named ? $took / 2 : $took, $shifts + MCC_INSIDER_SIT];
};
$ends = [];
$year = [];
foreach ($folk as $name => $w) {
    $sum = ['stay' => 0, 'gone' => 0, 'sacked' => 0, 'court' => 0, 'kept' => 0.0, 'shifts' => 0, 'lost' => 0];
    for ($t = 0; $t < $times * 9; $t++) {
        [$how, $kept, $shifts] = $play($w, array_keys(insider_book())[$t % 9]);
        $sum[$how]++;
        $sum['kept'] += $kept;
        $sum['shifts'] += $shifts;
        $sum['lost'] += $how === 'stay' ? 0 : 12;              // days until standing somewhere else is high enough
    }
    $n = $times * 9;
    $days = $sum['shifts'] / $n + MCC_INSIDER_REST[0] / 86400 + $sum['lost'] / $n * .3;       // most of getting settled again fits into the rest
    $year[$name] = $sum['kept'] / $n / 100 * MCC_INSIDER_HAUL / $days;
    $ends[$name] = sprintf("%-9s %5.0f%% %5.0f%% %6.0f%% %6.0f%% %8.0f%% %8.1f %9.1f\n", $name, ...array_map(fn (string $k): float => 100 * $sum[$k] / $n, ['stay', 'gone', 'sacked', 'court']), ...[$sum['kept'] / $n, $sum['shifts'] / $n, $days]);
}
echo "The big job, once a shift a day:\nplayer     stays   goes  sacked   court   keeps %   shifts   a round of days\n" . implode('', $ends);
// what turns up: a shift a day at a standing of 60, sold where it brings most without the talk
$pieces = 0.0;
foreach (MCC_INSIDER_FORMS as $f => $d) {
    $pieces += $d['worth'] / count(MCC_INSIDER_FORMS);
}
$per = (MCC_INSIDER_SHIFT[0] + MCC_INSIDER_SHIFT[1] * 60) / 100;
$wants = 1 + MCC_INSIDER_WANTS / 100 / count(MCC_INSIDER_FORMS);
$small = $per * $pieces / 100;
printf("\nSomething turns up every %.1f shifts. Sold: %.1f%% of a day's work a day to the dearest buyer, %.1f%% to the most discreet.\n\n", 1 / $per, 100 * $small * MCC_INSIDER_BUYERS['sable'][2] / 100 * $wants, 100 * $small * MCC_INSIDER_BUYERS['bell'][2] / 100 * $wants);
echo "A day, everything together:\nlevel   sold       big job (careful / quick / greedy / cold)          both, best   crimes+missions   of it   big scores   a day's work   experience   of a level\n";
foreach ([5, 20, 50] as $l) {
    $work = days_work($l);
    $sold = $work * $small * MCC_INSIDER_BUYERS['sable'][2] / 100 * $wants;
    $jobs = array_map(fn (float $x): float => $x * $work, $year);
    $both = $sold + max($jobs);
    $exp = max($year) / MCC_INSIDER_HAUL * insider_exp(insider_haul($l), $l);
    printf("%5d %6s   %-46s %11s %17s %6.1f%% %12s %14s %12s %11.1f%%\n", $l, number_format($sold), implode(' / ', array_map('number_format', $jobs)), number_format($both), number_format(phone_day($l)), 100 * $both / phone_day($l), number_format(score_day($l) * .2), number_format($work), number_format($exp), 100 * $exp / level_need($l));
}
