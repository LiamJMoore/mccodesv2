<?php
declare(strict_types=1);

/**
 * What a day's work is worth, level by level: the yardstick for everything the game gives away.
 *
 * The figures are what tools/dev/economy.php says a steady player of the ready-made city takes from crime in a day,
 * emptying their brave eight times. The daily reward and the missions are written as shares of it, so if crimes are
 * retuned these numbers move and the rest follows. The first four levels go by in an evening, and are paid as if
 * they were the fifth.
 */
const MCC_DAYS_WORK = [1 => 5000, 5 => 5900, 10 => 13000, 15 => 22500, 20 => 38000, 25 => 52000, 30 => 67000, 40 => 103000, 50 => 139000, 100 => 275000];

function days_work(int $level): float
{
    $level = max(1, min($level, max(array_keys(MCC_DAYS_WORK))));
    $from = 1;
    foreach (MCC_DAYS_WORK as $at => $pay) {
        if ($level <= $at) {
            $low = MCC_DAYS_WORK[$from];
            return $at === $from ? (float)$pay : $low + ($pay - $low) * ($level - $from) / ($at - $from);
        }
        $from = $at;
    }
    return (float)$pay;
}

/** A share of a day's work, in percent, as a round sum somebody might actually hand over. */
function days_share(float $percent, int $level): int
{
    $sum = days_work($level) * $percent / 100;
    $step = $sum < 1000 ? 10 : ($sum < 10000 ? 50 : 100);
    return (int)(round($sum / $step) * $step);
}
