<?php
declare(strict_types=1);

/**
 * LMCodes: the real economy (economy.php, staff_bank.php). What everybody else asks of it is here; how a day is worked out is in EconomyDay.php, moving and strikes in EconomyPeople.php,
 * the Reserve's levers in EconomyBank.php.
 *
 * It is the residents' economy. They pay for bread, rent, fuel and medicine out of savings no player can reach, they work for residents' companies, and the Reserve lends to those. A player is
 * never charged for any of it: a dear city pays a player's freight a little more, and a cheap one no less than it always did.
 *
 * What is so today is kept in one setting (engine_econ), so that asking costs no query. While there is nothing in it, or it is old, or residents are switched off, everything is as usual: 1.0.
 */
const MCC_ECON_GOODS = ['bread' => 40, 'rent' => 30, 'fuel' => 15, 'medicine' => 15];       // what a resident's day of living is made of, in hundredths
const MCC_ECON_NAMES = ['bread' => 'Bread', 'rent' => 'Rent', 'fuel' => 'Fuel', 'medicine' => 'Medicine'];
const MCC_ECON_LOW = 700;                  // no price is lower than this, in thousandths of the usual
const MCC_ECON_HIGH = 1600;                // nor higher. Above two and a half times the usual, savers would sink under the line where Harrow's men leave them alone (engine/mods/Harrow.php), and that rule is not ours
const MCC_ECON_WAGE = [800, 1400];
const MCC_ECON_TRADE = [920, 1060];        // how much better or worse companies do for the city they are in
const MCC_ECON_FEES = [500, 1150];         // what they pay the city: half in a holiday, and more afterwards
const MCC_ECON_FREIGHT = 80;               // thousandths at most that a short city pays a player more for a load. Never less than nothing
const MCC_ECON_OLD = 3;                    // days after which what is kept is no longer believed
const MCC_ECON_KEEP = 120;                 // days of history
const MCC_ECON_RATE = [0, 200, 50];        // the Reserve's rate, in tenths of a percent: lowest, highest, and what is ordinary
const MCC_ECON_BANKS = ['Tallow & Wick', 'The Orrery Savings House', 'Penhallow Mutual', 'The Seamen\'s Box', 'Gantry & Daughters'];

function econ_day(?int $now = null): int
{
    return intdiv(($now ?? time()) + (int)date('Z', $now ?? time()), 86400);
}

/** What is so today, as it was kept: ['day' =>, 'c' => [city => [cost, wage, trade, fees, bread, fuel, medicine]], 'save' => thousandths of a day's living that saving is worth more (or less) for the rate]. [] while there is nothing to go by. */
function econ_now(): array
{
    static $was = null, $got = [];
    $set = is_array($GLOBALS['set'] ?? null) ? $GLOBALS['set'] : [];
    $kept = (string)($set['engine_econ'] ?? '');
    if ($kept !== $was) {
        $was = $kept;
        $got = $kept === '' ? [] : (array)json_decode($kept, true);
    }
    return (int)($set['resident_target'] ?? 0) > 0 && $got !== [] && abs(econ_day() - (int)($got['day'] ?? 0)) <= MCC_ECON_OLD && !empty($got['on']) ? $got : [];
}

/** Keep it: the day's work does this last of all (EconomyDay.php), and a page that has changed something. */
function econ_keep(array $what): void
{
    setting_put('engine_econ', (string)json_encode($what));
    $GLOBALS['set']['engine_econ'] = (string)json_encode($what);
}

function econ_of(int $city, int $which, int $low, int $high): float
{
    return max($low, min($high, (int)(econ_now()['c'][$city][$which] ?? 1000))) / 1000;
}

/** What living costs a resident of this city, 1.0 as usual. */
function econ_cost(int $city): float
{
    return econ_of($city, 0, MCC_ECON_LOW, MCC_ECON_HIGH);
}

/** What a day's work on a payroll fetches there. */
function econ_wage(int $city): float
{
    return econ_of($city, 1, ...MCC_ECON_WAGE);
}

/** How residents' companies there do. Never asked for a player's. */
function econ_trade(int $city): float
{
    return econ_of($city, 2, ...MCC_ECON_TRADE);
}

/** What part of the usual they pay the city. */
function econ_fees(int $city): float
{
    return econ_of($city, 3, ...MCC_ECON_FEES);
}

/** What the rate adds to (or takes from) the part of their savings a resident lives on in a day: dear money is kept, cheap money is spent. 1.0 as usual. */
function econ_thrift(): float
{
    return max(800, min(1200, (int)(econ_now()['save'] ?? 1000))) / 1000;
}

/** What a player's load of this is worth more in a city that is short of it: 1.0 to 1.08, and never under. $good: food, fuel or medicine (the city's market, engine/mods/LivingMarket.php). */
function econ_freight(string $good, int $city): float
{
    $which = ['food' => 4, 'fuel' => 5, 'medicine' => 6][$good] ?? null;
    return $which === null ? 1.0 : 1 + max(0, min(MCC_ECON_FREIGHT, (int)round(((int)(econ_now()['c'][$city][$which] ?? 1000) - 1000) / 5))) / 1000;
}

/** Which house a resident's savings are with. */
function econ_bank_of(int $id): int
{
    return $id % count(MCC_ECON_BANKS);
}

/** A line in the public record. Whoever writes one says what happened, and never who had it done. */
function econ_note(string $kind, string $line, int $city = 0, int $weight = 1): void
{
    global $db;
    $db->run('INSERT INTO `v4_econ_log` (`at`, `city`, `kind`, `line`) VALUES (?, ?, ?, ?)', [time(), $city, $kind, mb_substr($line, 0, 255)]);
    if ($weight > 1 && function_exists('power_note')) {
        power_note('city', 'econ', $line, ['weight' => $weight, 'city' => $city]);
    }
}
