<?php
declare(strict_types=1);

/**
 * What a day's work is worth, level by level: the yardstick for everything the game gives away.
 *
 * The figures are what tools/dev/economy.php says a steady player of the ready-made city takes from crime in a day,
 * emptying their brave eight times. The daily reward and the missions are written as shares of it, so if crimes are
 * retuned these numbers move and the rest follows. The first two levels go by in an hour, and are paid a little more
 * than crime would pay them.
 */
const MCC_DAYS_WORK = [1 => 5000, 5 => 8400, 10 => 19000, 15 => 35000, 20 => 53000, 25 => 73000, 30 => 104000, 35 => 148000, 40 => 211000, 45 => 298000, 50 => 403000,
    60 => 646000, 70 => 938000, 80 => 1400000, 90 => 1970000, 100 => 2620000];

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
