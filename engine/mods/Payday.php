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

/**
 * What an ordinary day comes to in all: crime, and the missions and the daily reward beside it, which are 63% of it again
 * by the same table. Everything written as a share of a day (phone_day()) hangs on this. The old sum it replaces, $3,300 a
 * level in missions, ran far ahead of what missions pay below level 25, and stays as a ceiling above it, so nothing pays more
 * than it did. tools/dev/income.php adds up what the whole game pays.
 */
function ordinary_day(int $level): float
{
    return min(ordinary_day_once($level), days_work($level) * 1.63);
}

function ordinary_day_once(int $level): float
{
    return 3300 * min($level, 50) + 4 * (3 + 2 * $level) * (80 + 4 * $level);
}

/** For the parts of the game that pay so much for each level: the level to pay at, which is lower while the old sum ran ahead. */
function pay_level(int $level, int $cap): int
{
    $level = max(1, $level);
    return max(1, min($cap, (int)round($level * ordinary_day($level) / ordinary_day_once($level))));
}

/** A share of a day's work, in percent, as a round sum somebody might actually hand over. */
function days_share(float $percent, int $level): int
{
    $sum = days_work($level) * $percent / 100;
    $step = $sum < 1000 ? 10 : ($sum < 10000 ? 50 : 100);
    return (int)(round($sum / $step) * $step);
}
