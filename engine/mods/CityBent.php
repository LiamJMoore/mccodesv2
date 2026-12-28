<?php
declare(strict_types=1);

/**
 * LMCodes: a Don with a hand in the till. A resident in the office, or one of the Twelve, may help themselves to a part of the city fund. For a day or so nobody knows. Then somebody does the sum again: either it is never
 * found, or it is, and then the Don is out, what they still have of it goes back into the fund, and the whole city hears. The more they take the likelier it is, and a police headquarters makes it half as likely again.
 *
 * NEVER A PLAYER. What players have given to a city no player can carry home, whoever they are: city_bent_bar() asks who it is, under the lock too.
 *
 * Whoever it is, they decide it: the Twelve on the page, by what they are like; a resident by temper (MCC_BENT_TEMPERS). An administrator sees it on cityhall.php before anybody else does.
 */
const MCC_BENT_FUND = 500000;              // nobody bothers with less
const MCC_BENT_MOST = 2000000;
const MCC_BENT_REST = 2 * 86400;           // between two helpings
const MCC_BENT_DUE = [6 * 3600, 30 * 3600];
const MCC_BENT_SIZES = ['bit' => ['A rounding error', 10, 12], 'some' => ['A consulting fee', 40, 30], 'lots' => ['Whatever fits in the car', 100, 55]];       // name, thousandths of the fund, how likely it is found in a hundred
const MCC_BENT_TEMPERS = ['sly' => 6, 'cold' => 4, 'hot' => 2, 'proud' => 2, 'nervy' => 1, 'kind' => 0];                   // in a thousand looks; there are some fifteen in a day
const MCC_BENT_TWELVE = ['silas', 'odette', 'mags', 'jonah', 'vera', 'walt'];                                               // who is told that it can be done. The others find it on the page
const MCC_BENT_FOUND = ['in a hat box', 'under a horse blanket', 'in eleven biscuit tins', 'behind the portrait of their predecessor', 'in a piano', 'in the name of an aunt who has been dead since the flood'];

/** Whether somebody may do it here now: null, or why not. */
function city_bent_bar(int $userid, int $city, ?int $now = null, bool $lock = false): ?string
{
    global $db;
    $now ??= time();
    $u = $db->row('SELECT `username`, `user_level` FROM `users` WHERE `userid` = ?', [$userid]);
    if ($u === null || ((int)$u['user_level'] !== 0 && !in_array($userid, cast_ids(), true)) || ((int)$u['user_level'] === 0 && !resident_named((string)$u['username']))) {
        return 'The clerk has counted it twice, and is looking at you.';
    }
    $last = (int)$db->value('SELECT MAX(`at`) FROM `v4_city_bent` WHERE `who` = ? AND `at` > ?', [$userid, $now - MCC_BENT_REST], 0);
    return $last > 0 ? 'Not so soon after the last time.' : null;
}

/** What a helping comes to. */
function city_bent_sum(string $size, int $fund): int
{
    return min(MCC_BENT_MOST, intdiv($fund * (MCC_BENT_SIZES[$size][1] ?? 0), 1000));
}

/** They take it. Null, or why not. */
function city_bent_take(int $userid, int $city, string $size, ?int $now = null): ?string
{
    global $db;
    $now ??= time();
    if (!isset(MCC_BENT_SIZES[$size])) {
        return 'How much?';
    }
    $why = 'Only the Don has the key.';
    $ok = $db->attempt(function () use ($db, $userid, $city, $size, $now, &$why): bool {
        $t = hall_office($userid, $city);
        if ($t === null) {
            return false;
        }
        $why = city_bent_bar($userid, $city, $now, true) ?? '';
        if ($why !== '') {
            return false;
        }
        $db->value('SELECT 1 FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $fund = (int)$db->value('SELECT `balance` FROM `v4_hall_fund` WHERE `city` = ? FOR UPDATE', [$city], 0);
        $sum = city_bent_sum($size, $fund);
        if ($fund < MCC_BENT_FUND || $sum < 1) {
            $why = 'There is not enough in it for anybody not to notice.';
            return false;
        }
        $db->exec('UPDATE `v4_hall_fund` SET `balance` = `balance` - ? WHERE `city` = ?', [$sum, $city]);       // it is not down as spent: that is how somebody finds it
        in_array($userid, cast_ids(), true) ? wallet_give($userid, 'money', $sum) : harrow_plan_people([$userid], $sum, 0);
        $odds = min(90, intdiv(MCC_BENT_SIZES[$size][2] * (in_array('police', city_projects_open($city, $now), true) ? 3 : 2), 2));
        $db->insert('v4_city_bent', ['city' => $city, 'week' => $t['week'], 'who' => $userid, 'amount' => $sum, 'odds' => $odds, 'at' => $now, 'due' => $now + random_int(...MCC_BENT_DUE)]);
        return true;
    });
    hall_state(true);
    return $ok ? null : $why;
}

/** Somebody does the sum again. $found: for a test. Whether it came out. */
function city_bent_look(int $id, int $now, ?bool $found = null): bool
{
    global $db;
    $out = null;
    $db->transaction(function () use ($db, $id, $now, $found, &$out): void {
        $out = null;
        $b = $db->row('SELECT * FROM `v4_city_bent` WHERE `id` = ?', [$id]);
        $t = $b === null ? null : $db->row('SELECT * FROM `v4_hall_terms` WHERE `city` = ? AND `week` = ? FOR UPDATE', [$b['city'], $b['week']]);
        $b = $db->row('SELECT * FROM `v4_city_bent` WHERE `id` = ? AND `state` = 0 FOR UPDATE', [$id]);
        if ($b === null) {
            return;
        }
        $found ??= random_int(1, 100) <= (int)$b['odds'];
        [$who, $city, $sum] = [(int)$b['who'], (int)$b['city'], (int)$b['amount']];
        $u = $db->row('SELECT `userid`, `username`, `user_level`, `money`, `bankmoney` FROM `users` WHERE `userid` = ? FOR UPDATE', [$who]);
        if (!$found || $u === null) {
            $db->exec('UPDATE `v4_city_bent` SET `state` = 1 WHERE `id` = ?', [$id]);
            return;
        }
        $pocket = min($sum, max(0, (int)$u['money']));
        $bank = min($sum - $pocket, max(0, (int)$u['bankmoney']));
        if ($pocket + $bank > 0) {
            $db->exec('UPDATE `users` SET `money` = `money` - ?, `bankmoney` = `bankmoney` - ? WHERE `userid` = ?', [$pocket, $bank, $who]);
            $pocket > 0 && ledger_add($who, 'money', -$pocket, 'given back to a city');
        }
        $saved = 0;
        if ((int)$u['user_level'] === 0 && $pocket + $bank < $sum) {     // and what they had put by
            $saved = min($sum - $pocket - $bank, max(0, (int)$db->value('SELECT `saved` FROM `v4_resident_means` WHERE `userid` = ? FOR UPDATE', [$who], 0)));
            $saved > 0 && $db->exec('UPDATE `v4_resident_means` SET `worth` = GREATEST(0, `worth` - IF(`next` = ' . MCC_HANDS_NEVER . ', 0, ?)), `saved` = `saved` - ? WHERE `userid` = ?', [$saved, $saved, $who]);
        }
        $back = $pocket + $bank + $saved;
        $db->exec('UPDATE `v4_hall_fund` SET `balance` = `balance` + ? WHERE `city` = ?', [$back, $city]);
        $db->exec('UPDATE `v4_city_bent` SET `state` = 2, `back` = ? WHERE `id` = ?', [$back, $id]);
        $fell = $t !== null && (int)$t['userid'] === $who && (int)$t['closed'] === 0 && $t['week'] === turf_week($now)
            && $db->exec('UPDATE `v4_hall_terms` SET `ousted` = ? WHERE `city` = ? AND `week` = ? AND `userid` = ? AND `ousted` = 0', [$now, $city, $b['week'], $who]) === 1;
        nation_player($city) || nation_anger($city, 150);
        $where = city_name($city);
        $place = MCC_BENT_FOUND[$id % count(MCC_BENT_FOUND)];
        $text = 'had ' . money_formatter($sum) . " of {$where}'s money {$place}." . ($back > 0 ? ' ' . ($back === $sum ? 'All' : money_formatter($back)) . ' of it is back.' : ' None of it is left.') . ($fell ? ' They are out.' : '');
        power_note('hall', 'bent', "{$u['username']} {$text}", ['weight' => 3, 'city' => $city, 'who' => $who, 'amount' => $sum]);
        if ((int)$u['user_level'] === 0) {
            sway_give($who, -MCC_HALL_SWAY['out']);
            $fell && great_deed($who, 'fell');
            resident_news('hall', $who, $text, $city, 3);
        } else {
            wire_post('event', $who, $text, $city);
            event_add($who, 'Somebody did the sum again. ' . money_formatter($sum) . ' of ' . e($where) . "'s money was found with you, and " . money_formatter($back) . ' has gone back.' . ($fell ? ' You are not Don any more.' : ''));
        }
        $out = [$fell, "{$u['username']} is out in {$where}."];
    });
    hall_state(true);
    if ($out !== null && $out[0]) {
        dons_hold($out[1], $now);
    }
    return $out !== null;
}

function city_bent_step(int $now): void
{
    global $db;
    foreach ($db->all('SELECT `id` FROM `v4_city_bent` WHERE `state` = 0 AND `due` <= ? ORDER BY `due` LIMIT 3', [$now]) as $b) {
        city_bent_look((int)$b['id'], $now);
    }
}
