<?php
/**
 * LMCodes: what a job does for a new player:  php tools/dev/careers_sim.php [--n=60] [--all]
 *
 * Every firm of the ready-made city, joined on the first day that it will have them by somebody who starts with ten of everything, works a
 * shift a day and asks for a promotion whenever it is not hopeless. Prints the stats that the work alone gave after a day, a
 * week, a month and three months, beside what the gym gives a
 * keen player, and the rung and the wage. They do train: half their gym goes evenly into strength and labour. They never go to school, which
 * is the quick way to IQ. --all prints every rung and the day it came. The sums are the game's own (engine/mods/Careers.php). Needs no
 * database, and takes a few seconds.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
$engine = dirname(__DIR__, 2) . '/engine';
foreach (['helpers', 'Bonus', 'world/World', 'mods/Work', 'mods/Careers'] as $f) {
    require_once "{$engine}/{$f}.php";
}
$o = getopt('', ['n::', 'all']);
$n = max(5, (int)($o['n'] ?? 60));
mt_srand(7);
$firms = [];
foreach (world_data()['jobs'] as [$name, , , $ranks]) {
    $firms[$name] = array_map(fn (array $r): array => array_combine(['jrNAME', 'jrPAY', 'jrIQG', 'jrLABOURG', 'jrSTRG', 'jrIQN', 'jrLABOURN', 'jrSTRN'], $r), $ranks);
}
const DAYS = [1, 7, 30, 90];
/** What the gym has given a keen player by then, all stats together: the steady life in tools/dev/economy.php (eight bars a day, a third on a house). */
const GYM = [1 => 350, 7 => 2400, 30 => 33000, 90 => 265000];
/** The same for any day: straight lines on a paper with a logarithm both ways. */
$gym = function (int $day): float {
    foreach ([[1, 7], [7, 30], [30, 90]] as [$a, $b]) {
        if ($day <= $b) {
            return GYM[$a] * ($day / $a) ** (log(GYM[$b] / GYM[$a]) / log($b / $a));
        }
    }
    return GYM[90];
};
/** One bar of energy at level 1, with the will at a hundred. */
$bar = array_sum(array_map(fn (int $i): float => 2.0 * (120 - 2 * $i) / 150, range(0, 11)));
$pct = fn (): int => mt_rand(1, 100);
$book = career_book();
/** One life: [day => [stats from work by stat, rung, money from work that day]], and [rung => day]. $train false: never sees the gym. */
$life = function (string $name, array $rungs, bool $train) use ($book, $gym, $pct): array {
    [$trade, $temper] = MCC_CAREER_FIRMS[$name];
    $me = array_fill_keys(['strength', 'agility', 'guard', 'labour', 'IQ'], 10.0);
    $work = array_fill_keys(array_keys($me), 0.0);
    $at = -1;
    $standing = MCC_CAREER_START;
    $here = $total = 0;
    $out = $when = [];
    for ($day = 1; $day <= max(DAYS); $day++) {
        $cash = 0;
        if ($at < 0 && job_qualified($rungs[0], $me)) {
            $at = 0;
            $when[0] = $day;
        }
        for ($s = 0; $at >= 0 && $s < ($total < MCC_CAREER_FREE ? MCC_CAREER_FREE : 1); $s++) {
            $sum = 0;
            foreach ((array)array_rand($book[$trade]['happens'], 2) as $h) {
                // whichever way is worth most to the shift on average
                $best = [-9, 0];
                foreach ($book[$trade]['happens'][$h][1] as $i => $w) {
                    $c = career_chance($me, $rungs[$at], $w[1], $i);
                    $best = max($best, [($c * MCC_CAREER_LEVELS[$i][2] + (100 - $c) * MCC_CAREER_LEVELS[$i][3]) / 100, $i]);
                }
                $i = $best[1];
                $stat = $book[$trade]['happens'][$h][1][$i][1];
                $won = $pct() <= career_chance($me, $rungs[$at], $stat, $i);
                $sum += MCC_CAREER_LEVELS[$i][$won ? 2 : 3];
                $gain = career_learn($me[$stat], $stat, $i, $won, $at);
                $me[$stat] += $gain;
                $work[$stat] += $gain;
            }
            foreach (MCC_CAREER_MARKS as $from => [, $percent, $up]) {
                if ($sum >= $from) {
                    break;
                }
            }
            $standing = max(0, min(100, $standing + $up));
            $cash += $rungs[$at]['jrPAY'] * $percent / 100;
            $here++;
            $total++;
        }
        if (isset($rungs[$at + 1]) && $at >= 0 && job_qualified($rungs[$at + 1], $me) && $here >= MCC_CAREER_SHIFTS[min($at, 5)] && $standing >= MCC_CAREER_ASK_FROM) {
            $like = MCC_CAREER_TEMPERS[$temper][2];
            $need = MCC_CAREER_SHIFTS[min($at, 5)];
            $c = max(10, min(95, 40 + ($at === 0 ? 25 : 0) + ($standing - 50) * .8 + min(20, ($here - $need) * 4) + MCC_CAREER_ASKS[$like][2] + 12));
            if ($c >= 50) {
                if ($pct() <= $c) {
                    $at++;
                    $here = 0;
                    $when[$at] = $day;
                } else {
                    $standing -= min($standing, MCC_CAREER_ASKS[$like][3]);
                }
            }
        }
        if ($at >= 0) {
            foreach (['jrSTRG' => 'strength', 'jrLABOURG' => 'labour', 'jrIQG' => 'IQ'] as $col => $stat) {
                $me[$stat] += $rungs[$at][$col];
                $work[$stat] += $rungs[$at][$col];
            }
            $cash += $rungs[$at]['jrPAY'] * career_share(1, $standing) / 100;
        }
        if ($train) {
            $me['strength'] += ($gym($day) - ($day > 1 ? $gym($day - 1) : 0)) / 4;
            $me['labour'] += ($gym($day) - ($day > 1 ? $gym($day - 1) : 0)) / 4;
        }
        if (in_array($day, DAYS, true)) {
            $out[$day] = [array_sum($work), $at + 1, $cash, $work, $rungs[max(0, $at)]['jrPAY'] * ($at >= 0)];
        }
    }
    return [$out, $when];
};
printf("One bar of energy in the gym on the first day: %.0f points. The first three shifts: see day 1.\nPoints from work, all stats together, and that as a share of what the gym has given a keen player by then:\n%-24s%s\n", $bar, '', implode('', array_map(fn (int $d): string => str_pad("day {$d}", 30, ' ', STR_PAD_LEFT), DAYS)));
foreach ($firms as $name => $rungs) {
    $all = $days = [];
    for ($i = 0; $i < $n; $i++) {
        [$out, $when] = $life($name, $rungs, true);
        foreach ($out as $d => $r) {
            foreach ([0, 1, 4] as $k) {
                $all[$d][$k] = ($all[$d][$k] ?? 0) + $r[$k] / $n;
            }
        }
        foreach ($when as $r => $d) {
            $days[$r][] = $d;
        }
    }
    printf("%-24s", $name);
    foreach (DAYS as $d) {
        printf('%30s', sprintf('%s (%d%%) rung %.1f $%s', number_format($all[$d][0]), 100 * $all[$d][0] / GYM[$d], $all[$d][1], number_format($all[$d][4])));
    }
    echo "\n";
    if (isset($o['all'])) {
        foreach ($rungs as $r => $rank) {
            isset($days[$r]) && sort($days[$r]);
            printf("    %-26s %s\n", $rank['jrNAME'], !isset($days[$r]) ? 'not in ' . max(DAYS) . ' days' : 'day ' . $days[$r][intdiv(count($days[$r]), 2)] . ' (' . count($days[$r]) . " of {$n})");
        }
    }
}
