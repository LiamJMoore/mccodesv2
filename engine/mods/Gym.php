<?php
declare(strict_types=1);

/**
 * The gym. One energy is one session; each adds a little to a stat, more when will is high, and wears will down.
 * Training in jail counts for half.
 */
const MCC_GYM_STATS = [                    // the value the form sends => the column, the kit, one session, several, and the words for it
    'Strength' => ['strength', 'Weights', 'set', 'sets', 'You load the bar and lift.'],
    'Agility' => ['agility', 'Treadmill', 'mile', 'miles', 'You run until the belt squeals.'],
    'Guard' => ['guard', 'Heavy bag', 'round', 'rounds', 'You take the bag&#039;s side for once.'],
    'Labour' => ['labour', 'Crates', 'crate', 'crates', 'You shift crates nobody asked about.'],
];
const MCC_GYM_WILL_COST = [1, 3];          // will lost by each session, between these

/** What one session is worth, on average, at a level of will. */
function gym_expected(int $will, int $times = 1, int $bonus = 0, bool $jail = false): float
{
    $sum = 0.0;
    for ($i = 0; $i < $times; $i++) {
        $sum += 2 * ($will + 20) / 150;
        $will = max(0, $will - 2);
    }
    return $sum * (100 + $bonus) / 100 / ($jail ? 2 : 1);
}

/** Train. Returns the gain, or null (and nothing changes) without the energy. $stat is a column from MCC_GYM_STATS. */
function gym_train(int $userid, string $stat, int $times): ?float
{
    global $db;
    if (!in_array($stat, array_column(MCC_GYM_STATS, 0), true) || $times < 1) {
        throw new InvalidArgumentException('Not a stat, or no sessions.');
    }
    $gain = $db->transaction(function () use ($db, $userid, $stat, $times): ?float {
        $me = $db->row('SELECT `will`, `jail` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        if ($me === null || !bar_spend($userid, 'energy', $times)) {
            return null;
        }
        $will = family_will($userid, (int)$me['will']);     // an heir's grand house counts for no more than their level
        $worn = 0;
        $gain = 0.0;
        for ($i = 0; $i < $times; $i++) {
            $gain += random_int(1, 3) / random_int(800, 1000) * random_int(800, 1000) * ((max(0, $will - $worn) + 20) / 150);
            $worn += random_int(...MCC_GYM_WILL_COST);
        }
        $gain = bonus_apply($gain, $userid, 'gym_gain') / ($me['jail'] > 0 ? 2 : 1);
        $db->exec("UPDATE `userstats` SET `{$stat}` = `{$stat}` + ? WHERE `userid` = ?", [$gain, $userid]);
        $db->exec('UPDATE `users` SET `will` = GREATEST(`will` - ?, 0) WHERE `userid` = ?', [$worn, $userid]);
        return $gain;
    });
    if ($gain !== null) {
        progress_add($userid, 'gym', $times);
    }
    return $gain;
}

/** The player's place in the city for each stat, counted as get_rank() does, in one query. */
function gym_ranks(int $userid): array
{
    global $db;
    $sums = [];
    foreach (array_column(MCC_GYM_STATS, 0) as $s) {
        $sums[] = "COALESCE(SUM(`s`.`{$s}` > `me`.`{$s}`), 0) + 1 AS `{$s}`";
    }
    return array_map('intval', $db->row('SELECT ' . implode(', ', $sums) . ' FROM `userstats` AS `me` LEFT JOIN (`userstats` AS `s` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` AND `u`.`user_level` != 0)
                                         ON `s`.`userid` != `me`.`userid` WHERE `me`.`userid` = ?', [$userid]) ?? array_fill_keys(array_column(MCC_GYM_STATS, 0), 1));
}

/** A stat as a person would write it: 10, 11.62, 1,284. */
function stat_text(float $n): string
{
    return $n >= 1000 ? number_format(floor($n)) : rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.');
}
