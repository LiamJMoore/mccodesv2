<?php
declare(strict_types=1);

/**
 * Percentage bonuses, from wherever they come (skills, crime mastery, an event running in the city).
 *
 * A system that grants bonuses registers once:      bonus_provide(fn (int $userid, string $kind): int => ...);
 * A page that pays something out asks for the sum:   $pay = bonus_apply($pay, $userid, 'crime_pay');
 *
 * so neither needs to know the other exists. The total for each kind is capped, whatever is added later. A provider
 * may also answer with a negative number (a city policy with a downside); the total never falls below the floor.
 */
const MCC_BONUS_FLOOR = -25;
const MCC_BONUS_KINDS = [                  // kind => the most it can ever add up to, in percent
    'crime_success' => 20,                 // added to the chance itself, in points
    'crime_pay' => 100, 'exp_gain' => 100, 'gym_gain' => 75, 'job_pay' => 50, 'heist_pay' => 75,
    'heist_success' => 20,                 // points, as crime_success
    'fight_damage' => 30, 'fight_guard' => 30, 'mug_pay' => 50, 'jail_time' => 60, 'hospital_time' => 60,   // the last two shorten the stay
];
$GLOBALS['mcc_bonus_providers'] ??= [];

function bonus_provide(callable $provider): void
{
    $GLOBALS['mcc_bonus_providers'][] = $provider;
}

function bonus_percent(int $userid, string $kind): int
{
    if (!isset(MCC_BONUS_KINDS[$kind])) {
        throw new InvalidArgumentException("Not a kind of bonus: {$kind}");
    }
    $sum = 0;
    foreach ($GLOBALS['mcc_bonus_providers'] as $p) {
        $sum += (int)$p($userid, $kind);
    }
    return max(MCC_BONUS_FLOOR, min(MCC_BONUS_KINDS[$kind], $sum));
}

/** $amount with the player's bonus of that kind added (or, for jail and hospital time, taken off). */
function bonus_apply(int|float $amount, int $userid, string $kind): int|float
{
    $p = bonus_percent($userid, $kind);
    $r = in_array($kind, ['jail_time', 'hospital_time'], true) ? $amount * (100 - $p) / 100 : $amount * (100 + $p) / 100;
    $r = is_int($amount) ? (int)round($r) : $r;
    return $kind === 'exp_gain' && function_exists('pace_apply') ? pace_apply($r, $userid) : $r;       // and what a day can teach (engine/mods/Pace.php)
}
