<?php
declare(strict_types=1);
/**
 * What a day at a post does for the player who holds it: a little of the stat that the post leans on, each night the
 * books are closed. The owner's side of a company is in Business.php; this is the reason to work for somebody else.
 *
 * How much: a part of what one full bar of energy would do for them in the gym, so it is worth the same at every level
 * and in every house. 6 to 10 percent of a bar at a company, 8 to 14 at a giant, growing with what they know of the trade.
 * Somebody who empties the bar four times a day gets 1.5 to 3.5 percent more than they would have; the more they train, the less it counts.
 *
 *              level 5, will 150   level 20, will 450   level 45, will 1000   level 70, will 2000     (gym_expected(), an old hand)
 *   one bar           40                 281                1,228                  3,742
 *   company            4.0                28                  123                    374   a day
 *   giant              5.6                39                  172                    524   a day
 *
 * IQ is not trained in a gym, so it has a rule of its own that fades as work does (career_learn()): well under what a shift at the city job teaches.
 *
 * Who gets it: a player who held a post there for the whole of that day, from midnight to midnight, and has been in the
 * game in the last MCC_FIRM_LESSON_AWAY days. Not a hired hand, and not the owner, who cannot hold a post at their own place. Walking out
 * and starting somewhere else pays for neither day. It is given inside the transaction that closes the day, so once.
 */
const MCC_FIRM_LESSON = [1 => [6, 10], 2 => [8, 14]];     // by class: percent of a bar, new to the trade and once you know it
const MCC_FIRM_LESSON_KNOWS = 60;                         // of 100: how much of the trade that takes
const MCC_FIRM_LESSON_AWAY = 3;                           // days without a sign of somebody after which they learn nothing
const MCC_FIRM_LESSON_IQ = 0.25;                          // IQ for each of those percent, halved at career_learn()'s mark

/** The part of a full bar's training that a day is worth, in percent. */
function firm_lesson_percent(string $kind, int $skill): int
{
    [$new, $old] = MCC_FIRM_LESSON[MCC_FIRMS[$kind]['class']];
    return (int)round($new + ($old - $new) * min(1, $skill / MCC_FIRM_LESSON_KNOWS));
}

/** What a day at a post adds to its stat. $who: maxenergy, will (the size of the bar that counts), IQ. */
function firm_lesson(string $kind, string $post, int $skill, array $who): float
{
    $p = firm_lesson_percent($kind, $skill);
    if ((MCC_FIRMS[$kind]['posts'][$post][1] ?? '') === 'IQ') {
        return round($p * MCC_FIRM_LESSON_IQ / (1 + max(0.0, (float)$who['IQ']) / MCC_CAREER_FADE['IQ']), 2);
    }
    return round(gym_expected((int)$who['will'], max(0, (int)$who['maxenergy'])) * $p / 100, 2);
}

/** What the reader would learn at a post, before the first day is over. */
function firm_lesson_for(array $me, string $kind, string $post, int $skill): float
{
    return firm_lesson($kind, $post, $skill, ['maxenergy' => $me['maxenergy'], 'will' => family_will((int)$me['userid'], (int)$me['maxwill']), 'IQ' => $me['IQ']]);
}

/** A stat as it is written. */
function firm_stat_name(string $stat): string
{
    return $stat === 'IQ' ? 'IQ' : ucfirst($stat);
}

/** "+3.6 Strength". */
function firm_lesson_words(float $n, string $stat): string
{
    return '+' . number_format($n, $n < 100 ? ($n < 1 ? 2 : 1) : 0) . ' ' . firm_stat_name($stat);
}

/** Give a day's lessons. Inside the transaction that closes day $d, after the wages. $staff is from firm_staff(). */
function firm_teach(string $kind, array $staff, int $d): void
{
    global $db;
    $from = firm_midnight($d - 1);                        // firm_midnight() is the end of a day
    foreach ($staff as $s) {
        $stat = MCC_FIRMS[$kind]['posts'][$s['post']][1] ?? null;
        if ($stat === null || (int)$s['since'] > $from || (int)$s['laston'] < firm_midnight($d) - MCC_FIRM_LESSON_AWAY * 86400) {
            continue;
        }
        $will = family_will($s['userid'], (int)$s['maxwill']);
        $n = firm_lesson($kind, $s['post'], (int)$s['skill'], ['maxenergy' => $s['maxenergy'], 'will' => $will, 'IQ' => $s['IQ']]);
        // the column is one of five names from MCC_FIRMS. The day in the row refuses a second go
        $db->exec("UPDATE `v4_firm_staff` AS `s` INNER JOIN `userstats` AS `u` ON `u`.`userid` = `s`.`userid` SET `u`.`{$stat}` = `u`.`{$stat}` + ?, `s`.`lesson` = ?, `s`.`taught` = `s`.`taught` + ?, `s`.`lesson_day` = ?
            WHERE `s`.`userid` = ? AND `s`.`lesson_day` < ?", [$n, $n, $n, $d, $s['userid'], $d]);
    }
}
