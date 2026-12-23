<?php
declare(strict_types=1);
/**
 * What the old hands and the aftermath of jobs are worth, in money and experience a day:  php tools/dev/elders_sim.php      needs no database
 *
 * First, a job done properly with and without what they teach, worked out from the sums in Elders.php and CaperScene.php as tools/dev/capers.php does it:
 * always the choice worth most. Then a day at levels 5, 20 and 50 beside what crime brings (MCC_DAYS_WORK) and the missions with it. Exits 1 if the
 * techniques lift a job by more than MOST percent, or the whole of it adds more than DAY percent to an ordinary day.
 */
if (PHP_SAPI !== 'cli') {
    exit;
}
$root = dirname(__DIR__, 2);
foreach (['helpers', 'Bonus', 'Progress', 'mods/Payday', 'mods/Streets', 'mods/Caper', 'mods/CaperScene', 'mods/Wake', 'mods/Elders'] as $f) {
    require_once "{$root}/engine/{$f}.php";
}
const MOST = 22;
const DAY = 10;
const CELL = 12;                    // as in capers.php: percent of a crime's pay that being caught costs beside it
const OTHER = ['hp' => 5, 'heat' => 6, 'brave' => 15];         // what a price that is not money is worth, in percent of the crime's pay
$who = ['level' => 30];
foreach (['strength', 'agility', 'guard', 'labour', 'IQ'] as $stat) {
    $who[$stat] = caper_usual($stat, 30);
}
/** The worth of a job from its start, in percent of the crime's pay. $known: [[trade, n], ...]. */
$job = function (string $trade, array $ids, int $chance, int $steps, array $known) use ($who): float {
    $base = caper_step_chance($chance, $steps);
    $row = ['life' => ['m' => []]];
    foreach ($known as $t => $k) {
        $row['life']['m'][$t] = ['s' => 'in', 'k' => $k, 'r' => 50, 'at' => 0];
    }
    $techs = elder_known($row);
    $notes = array_keys(array_filter($techs, fn (array $t): bool => $t['kind'] === 'note'));
    $cost = fn (array $t, int $pot): int => $pot - elder_left($t, ['trade' => $trade, 'pot' => $pot]) + (OTHER[$t['by']] ?? 0);
    $can = fn (array $used, string $kind): array => count($used) >= MCC_ELDER_USES ? [] : array_filter($techs, fn (array $t, string $id): bool => $t['kind'] === $kind && !in_array($id, $used, true), ARRAY_FILTER_USE_BOTH);
    $value = function (?array $note) use ($trade, $ids, $steps, $base, $who, $techs, $cost, $can): float {
        $seen = [];
        $go = function (int $step, int $pot, int $marks, array $used, int $n, int $more) use (&$go, &$seen, $trade, $ids, $base, $steps, $who, $techs, $cost, $can, $note): float {
            $key = "{$step},{$pot},{$marks},{$n}," . implode('+', $used);
            if (isset($seen[$key])) {
                return $seen[$key];
            }
            $j = ['step' => $step, 'steps' => $n, 'pot' => $pot, 'marks' => $marks, 'look' => false, 'trade' => $trade, 'used' => $used, 'note' => $note];
            if ($step >= $n) {
                $best = (float)caper_hand($j);
                foreach ($more ? [] : $can($used, 'more') as $id => $t) {
                    $best = max($best, $go($step, $pot, $marks, [...$used, $id], $n + 1, elder_figure($t, 'pay', $trade)));
                }
                return $seen[$key] = $best;
            }
            $ways = $step === 0 ? caper_book()[$trade]['in'] : caper_moment($ids[$step - 1])['ways'];
            $best = $step > 0 ? (float)caper_hand($j) : -INF;
            foreach ($step === 0 ? $can($used, 'door') : [] as $id => $t) {
                $ways[$id] = elder_way($id, $t, $j);
            }
            if ($note !== null && $note[0] === $step && count($used) < MCC_ELDER_USES) {
                $ways[$note[1]] = elder_way($note[1], $techs[$note[1]], $j);
            }
            foreach ($step > 0 ? $can($used, 'dodge') : [] as $id => $t) {
                $best = max($best, $go($step + 1, max(10, $pot - $cost($t, $pot)), $marks, [...$used, $id], $n, $more));
            }
            foreach ($ways as $w) {
                $u = isset($w['tech']) ? [...$used, $w['tech']] : $used;
                $p = caper_way_odds($w, $base, $j, $who, 0)['chance'] / 100;
                $good = $go($step + 1, $pot + $w['pay'] + $more, $marks, $u, $n, $more);
                $near = $go($step + 1, $w['risk'] === 'drop' ? max(10, $pot - MCC_SCENE_DROP) : $pot, $marks + ($w['risk'] === 'drop' ? 0 : 1), $u, $n, $more);
                $run = 0.0;
                $jail = -(float)CELL;
                foreach ($can($u, 'slip') as $id => $t) {
                    $on = $go($step + 1, max(10, $pot - $cost($t, $pot)), $marks, [...$u, $id], $n, $more);
                    $run = max($run, $on);
                    $jail = max($jail, $on);
                }
                $best = max($best, $p * $good + (1 - $p) * ($near / 2 + $run / 4 + $jail / 4));
            }
            return $seen[$key] = $best;
        };
        return $go(0, 100, 0, [], $steps, 0);
    };
    if (!$notes) {
        return $value(null);
    }
    $with = 0.0;
    $of = 0;
    for ($s = 1; $s < $steps; $s++) {
        foreach ($notes as $id) {
            $with += $value([$s, $id, 0]);
            $of++;
        }
    }
    return (100 - MCC_ELDER_NOTE) / 100 * $value(null) + MCC_ELDER_NOTE / 100 * $with / $of;
};
mt_srand(5);
$bad = [];
$lift = [];
foreach ([1 => 'the first lesson', 2 => 'two of them', 4 => 'all four', 8 => 'two old hands, all of it'] as $k => $words) {
    printf("With %s:\n", $words);
    foreach (array_keys(MCC_ELDERS) as $trade) {
        $sum = [0.0, 0.0];
        foreach ([[80, 2], [70, 3], [60, 3], [70, 4]] as [$chance, $steps]) {
            for ($i = 0; $i < 3; $i++) {
                $ids = array_keys(caper_book()[$trade]['moments'] + caper_book()['any']['moments']);
                usort($ids, fn (): int => mt_rand(0, 1) * 2 - 1);
                $second = array_keys(MCC_ELDERS)[(array_search($trade, array_keys(MCC_ELDERS), true) + 1 + $i * 2) % 8];
                $sum[0] += $job($trade, $ids, $chance, $steps, []);
                $sum[1] += $job($trade, $ids, $chance, $steps, $k === 8 ? [$trade => 4, $second => 4] : [$trade => $k]);
            }
        }
        $up = 100 * ($sum[1] / $sum[0] - 1);
        $lift[$k][$trade] = $up;
        printf("  %-7s %5.1f to %5.1f, %+5.1f%%\n", $trade, $sum[0] / 12, $sum[1] / 12, $up);
        if ($up > MOST) {
            $bad[] = sprintf('%s with %s: %+.1f%%', $trade, $words, $up);
        }
    }
}
/** The best a scene pays, chosen for money, in percent of a day: the chance of a way times what it brings, less its price. */
$scene = [];
foreach (wake_book() as $s) {
    $worth = 0.0;
    foreach ($s['ways'] as $w) {
        $at = wake_odds($w, $who, ['life' => []])['chance'] / 100;
        $get = fn (array $fx): float => array_sum(array_map(fn (array $f): float => $f[0] === 'cash' ? (float)$f[1] : 0.0, $fx));
        $pay = (float)(array_column($w['fx'], 1, 0)['pay'] ?? 0);
        $worth = max($worth, $at * $get($w['fx']) + (1 - $at) * $get($w['badfx']) - $pay);
    }
    $scene[] = $worth;
}
$scene = array_sum($scene) / count($scene);
printf("\nA scene of the aftermath played for money and nothing else: %.2f%% of a day's work. At most %d a day.\n\n", $scene, MCC_WAKE_DAY);
printf("%-7s%14s%16s%18s%14s%12s%10s%10s%18s\n", 'level', 'crime a day', 'with missions', 'taught (jobs)', 'week\'s job', 'aftermath', 'fees', 'net', 'EXP a day');
$quarter = .5;                      // half of the day's brave spent on jobs done properly: far more than most do
foreach ([5 => 1, 20 => 2, 50 => 8] as $level => $k) {
    $day = days_work($level);
    $up = array_sum($lift[$k]) / 8 / 100;
    $taught = $level === 5 ? 0 : $day * $quarter * $up;                 // at level 5 there is nobody yet
    $week = ($level === 5 ? 0 : ($k === 8 ? 2 : 1)) * days_share(MCC_ELDER_TURN, $level) / 7;
    $wake = MCC_WAKE_DAY * .6 * $scene / 100 * $day;                    // 1.2 a day is what somebody busy sees
    $fees = $level === 5 ? 0 : array_sum(MCC_ELDER_FEE) / 100 * $day * ($k === 8 ? 2 : 1) / 60;       // spread over the two months it takes at the least
    $net = $taught + $week + $wake - $fees;
    printf("%-7d%14s%16s%18s%14s%12s%10s%10s%18s\n", $level, number_format($day), number_format($day * 1.63), number_format($taught), number_format($week), number_format($wake), '-' . number_format($fees), number_format($net), number_format($taught / 8) . ' on ' . number_format($day / 8));
    if ($net > $day * 1.63 * DAY / 100) {
        $bad[] = "level {$level}: too much of a day";
    }
}
echo $bad ? "\nOUT OF BOUNDS\n  " . implode("\n  ", $bad) . "\n" : "\nWithin bounds.\n";
exit($bad ? 1 : 0);
