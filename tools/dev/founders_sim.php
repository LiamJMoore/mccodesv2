<?php
/**
 * LMCodes: what bringing friends pays, next to a day's ordinary work, and what ten false accounts would make in a month:
 *     php tools/dev/founders_sim.php
 *
 * The false accounts here are everything a cheat could wish for: ten devices, ten addresses, never noticed, every one of them
 * played properly on every day it needs, and all they are given handed over to one player. Exits 1 if that comes to more than a tenth of what the same ten
 * accounts earn on those days by ordinary work. No database.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
$root = dirname(__DIR__, 2);
require $root . '/engine/Progress.php';
require $root . '/engine/mods/Payday.php';
require $root . '/engine/mods/Invites.php';
const GOLD = 5000;                         // dollars for a gold, a round guess at what players ask for one
const DAYS = 30;
$usd = fn (float $n): string => '$' . number_format($n);

echo "One real friend, all three steps:\n";
$you = $them = 0;
foreach (MCC_INVITE_STEPS as $step => [$days, [$m, $r], [$money, $gold]]) {
    $you += $money + $gold * GOLD;
    $them += $m;
    printf("  level %-3d after %2d days: them %9s and %d refills (%d%% of an ordinary day at that level), you %9s and %d gold\n", $step, $days, $usd($m), $r, round($m / ordinary_day($step) * 100), $usd($money), $gold);
}
echo '  together: them ' . $usd($them) . ', you ' . $usd($you) . " counting gold at \$5,000\n\nIn a week you can be paid for " . MCC_INVITE_WEEK . " steps. At the very best, all of them the last step:\n";
$top = MCC_INVITE_WEEK * (MCC_INVITE_STEPS[25][2][0] + MCC_INVITE_STEPS[25][2][1] * GOLD) / 7;
foreach ([5, 20, 50] as $level) {
    printf("  level %-3d %s a day beside %s of ordinary work (%d%%)\n", $level, $usd($top), $usd(ordinary_day($level)), round($top / ordinary_day($level) * 100));
}
echo "\nExperience: none, at any level.\n\nTen false accounts for " . DAYS . " days:\n";
$bad = 0;
// how far each is taken, and on which day of play it gets there. Level 25 in a month takes somebody who does little else
foreach (['left at level 5' => [5 => 2], 'taken to level 10' => [5 => 3, 10 => 9], 'taken to level 25' => [5 => 2, 10 => 5, 25 => 22]] as $how => $plan) {
    $steps = [];
    $last = max($plan);
    $gave = $refills = $work = 0;
    for ($i = 0; $i < 10; $i++) {
        foreach ($plan as $step => $day) {
            $day = max($day, MCC_INVITE_STEPS[$step][0]);
            $steps[] = [$day, $step];
            $gave += MCC_INVITE_STEPS[$step][1][0];
            $refills += MCC_INVITE_STEPS[$step][1][1];
        }
        for ($d = 1; $d <= $last; $d++) {
            $work += ordinary_day(max(1, (int)round(max(array_keys($plan)) * $d / $last)));
        }
    }
    sort($steps);                                              // paid in the order they were reached
    $got = $gold = 0;
    for ($week = 1; $week * 7 <= DAYS + 6; $week++) {
        for ($k = 0; $k < MCC_INVITE_WEEK && $steps && $steps[0][0] <= min(DAYS, $week * 7); $k++) {
            [, $step] = array_shift($steps);
            $got += MCC_INVITE_STEPS[$step][2][0];
            $gold += MCC_INVITE_STEPS[$step][2][1];
        }
    }
    $all = $gave + $got + $gold * GOLD;
    printf("  %-18s %3d days of play: they get %s and %d refills, you get %s and %d gold: %s. The same days of ordinary work: %s (%.1f%%)\n", $how, $last * 10, $usd($gave), $refills, $usd($got), $gold, $usd($all), $usd($work), $all / $work * 100);
    printf("  %-18s that is %s for each day an account is played\n", '', $usd($all / ($last * 10)));
    $bad += $all > $work * 0.1 ? 1 : 0;
}
echo $bad === 0 ? "\nNot worth doing.\n" : "\nWORTH DOING in {$bad} of 3: lower the rewards.\n";
exit($bad === 0 ? 0 : 1);
