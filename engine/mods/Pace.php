<?php
declare(strict_types=1);

/**
 * Pace: how fast anybody can go up. Experience comes from some thirty parts of the game, each weighed by itself, and one
 * of them (beating people up) had no ceiling at all: an equal is a third of a level, forty times a day. So what a day
 * can teach is settled here, once, for all of them.
 *
 * Everything is measured in shares of the next level. The first share of a day counts in full; past it a day teaches
 * less and less, and nothing that happens in one go is worth more than MCC_PACE_ONCE levels. The first levels hardly
 * feel it. It is experience only: money, stats, skills and medals carry on as they were. Nobody loses a level or a point.
 *
 * How it hangs together: every payer asks bonus_apply(..., 'exp_gain'), which asks pace_apply(). What a player has had
 * today is not reported by anybody: pace_mark(), from check_level() at the head of each page, sees that `exp` has
 * risen since it last looked. So a new mod is counted whether or not it knows about this file.
 *
 * tools/dev/pace.php plays four kinds of player through a year of it.
 */
const MCC_PACE_FULL = [1 => 600, 4 => 380, 7 => 120, 10 => 60, 15 => 32, 20 => 20, 30 => 12, 50 => 9, 100 => 8];    // level => percent of a level that counts in full each day; between them a straight line
/** After that, in times that share: up to here, percent of what is earned that still counts. Past the last, MCC_PACE_REST. */
const MCC_PACE_STEPS = [[1.0, 100], [1.6, 50], [2.0, 15]];
const MCC_PACE_REST = 1;
const MCC_PACE_ONCE = [1 => 3.0, 5 => 1.0, 10 => 0.4, 20 => 0.25];         // level => the most levels one thing can be worth, before the day is reckoned

/** The experience the next level takes. */
function level_need(int $level): int
{
    return (int)(($level + 1) ** 3 * 2.2);
}

/** A figure for this level off a list of them. */
function pace_at(array $list, int $level): float
{
    $was = null;
    foreach ($list as $l => $n) {
        if ($level <= $l) {
            return $was === null ? (float)$n : $was[1] + ($n - $was[1]) * ($level - $was[0]) / ($l - $was[0]);
        }
        $was = [$l, $n];
    }
    return (float)$was[1];
}

/** What $amount comes to for somebody of this level who has had $had (thousandths of a level) today. */
function pace_sum(float $amount, int $level, float $had): float
{
    $need = level_need($level);
    $left = min($amount / $need, pace_at(MCC_PACE_ONCE, $level));
    $full = pace_at(MCC_PACE_FULL, $level) / 100;
    $had /= 1000;
    $out = 0.0;
    foreach (MCC_PACE_STEPS as [$to, $percent]) {
        $room = $full * $to - $had;
        if ($room > 0 && $left > 0) {
            $take = min($left, $room * 100 / $percent);
            $out += $take * $percent / 100;
            $had += $take * $percent / 100;
            $left -= $take;
        }
    }
    return ($out + $left * MCC_PACE_REST / 100) * $need;
}

/** How much of what is earned counts at this moment, in percent. */
function pace_percent(int $level, float $had): int
{
    $full = pace_at(MCC_PACE_FULL, $level) * 10;
    foreach (MCC_PACE_STEPS as [$to, $percent]) {
        if ($had < $full * $to) {
            return $percent;
        }
    }
    return MCC_PACE_REST;
}

/** [their level, thousandths of a level they have had today], what has come in since the last page included. */
function pace_of(int $userid): array
{
    global $db, $ir;
    $r = isset($ir['pace_had'], $ir['userid'], $ir['exp']) && (int)$ir['userid'] === $userid ? $ir : $db->row('SELECT `level`, `exp`, `user_level`, `pace_day`, `pace_had`, `pace_seen` FROM `users` WHERE `userid` = ?', [$userid]);
    if ($r === null || (int)$r['user_level'] === 0) {
        return [max(1, (int)($r['level'] ?? 1)), 0.0];          // residents live by a clock of their own (engine/mods/ResidentLife.php)
    }
    $level = max(1, (int)$r['level']);
    return [$level, ((int)$r['pace_day'] === (int)date('Ymd') ? (float)$r['pace_had'] : 0.0) + max(0.0, (float)$r['exp'] - (float)$r['pace_seen']) * 1000 / level_need($level)];
}

/** From bonus_apply(): what an amount of experience really comes to today. At least 1 of anything. */
function pace_apply(int|float $amount, int $userid): int|float
{
    if ($amount <= 0) {
        return $amount;
    }
    [$level, $had] = pace_of($userid);
    $sum = pace_sum((float)$amount, $level, $had);
    return is_int($amount) ? max(1, (int)round($sum)) : $sum;
}

/** From check_level(), before a level is given: count what has come in since the last page. Writes only when something has. */
function pace_mark(array &$ir): void
{
    global $db;
    if (!isset($ir['pace_seen'])) {
        return;                            // the game is between two versions: the column is on its way
    }
    $today = (int)date('Ymd');
    $exp = (float)$ir['exp'];
    $seen = (float)$ir['pace_seen'];
    if (abs($exp - $seen) < 0.001) {
        return;
    }
    $had = ((int)$ir['pace_day'] === $today ? (int)$ir['pace_had'] : 0) + (int)round(max(0.0, $exp - $seen) * 1000 / level_need(max(1, (int)$ir['level'])));
    // whoever finds the old figure still there counts it: two pages at once do not count it twice
    $db->exec('UPDATE `users` SET `pace_day` = ?, `pace_had` = ?, `pace_seen` = ? WHERE `userid` = ? AND ABS(`pace_seen` - ?) < 0.001', [$today, min(60000, $had), $exp, (int)$ir['userid'], $seen]);
    [$ir['pace_day'], $ir['pace_had'], $ir['pace_seen']] = [$today, min(60000, $had), $exp];
}

/** A line for a page that gives experience, once the day has begun to tell; '' before that. No query. */
function pace_line(array $ir): string
{
    $p = pace_percent(max(1, (int)$ir['level']), (int)($ir['pace_day'] ?? 0) === (int)date('Ymd') ? (float)$ir['pace_had'] : 0.0);
    return $p === 100 ? '' : "<p class='pace'>You have learned a lot today, so experience counts for {$p}% until midnight. Money, stats and skills are not touched.</p>";
}
