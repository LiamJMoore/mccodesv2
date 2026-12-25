<?php
declare(strict_types=1);

/**
 * LMCodes: residents on the race wall (motors.php). Now and then one with a car puts up a challenge to anybody, with their own money, through
 * motors_challenge() like a player, so that there is always somebody to race. If no player has taken it by the last hours of its day,
 * another resident does.
 *
 * It is no way to earn more: a player races one resident a day, whichever of the two asked (resident_race_refusal(), looked at by
 * motors_accept() while both lock-ups are held), and for resident_race_most() of the player's level at the most. Residents never enter the day's courses, which pay prizes.
 */
const MCC_RESIDENT_WALL = 8;                       // challenges of theirs up at once...
const MCC_RESIDENT_WALL_SHOWN = 3;                 // ...of which a player sees the nearest few...
const MCC_RESIDENT_WALL_LOW = [4, 12, 3];          // ...with room among them for this many from residents between these levels
const MCC_RESIDENT_WALL_STAKE = [60, 100];         // percent of the most they race for at their own level...
const MCC_RESIDENT_WALL_STAKE_LOW = [60, 70];      // ...and between those levels, so that a player somewhat below them may take it too
const MCC_RESIDENT_WALL_HOURS = 20;                // so long they leave one another's challenges to players
const MCC_RESIDENT_WALL_KEEP = 3 * 86400;          // and a race between two of them is forgotten after this

/** Whether this player has raced a resident in the last day, whoever asked. $lock: read what is so at this moment, for use with the player's lock-up held. */
function resident_raced(int $player, bool $lock = false): bool
{
    global $db;
    $since = time() - 86400;
    if (!$lock) {                                 // the page's way: one query
        return $db->value("SELECT 1 FROM ((SELECT `to_user` AS `id` FROM `v4_motor_duels` WHERE `from_user` = ? AND `status` = 'done' AND `closed` > ?) UNION ALL (SELECT `from_user` FROM `v4_motor_duels` WHERE `to_user` = ? AND `status` = 'done' AND `closed` > ?)) AS `d`
            INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `d`.`id` LIMIT 1", [$player, $since, $player, $since]) !== null;
    }
    $them = [];
    foreach (['from_user' => 'to_user', 'to_user' => 'from_user'] as $me => $other) {
        array_push($them, ...array_column($db->all("SELECT `{$other}` AS `id` FROM `v4_motor_duels` WHERE `{$me}` = ? AND `status` = 'done' AND `closed` > ? LOCK IN SHARE MODE", [$player, $since]), 'id'));
    }
    return $them && $db->value('SELECT 1 FROM `v4_residents` WHERE `userid` IN (' . implode(', ', array_fill(0, count($them), '?')) . ') LIMIT 1', $them) !== null;
}

/** Why a player of this level cannot race a resident for this stake now, or null. Told to the player, so it is in their words. */
function resident_race_refusal(int $player, int $level, int $stake, bool $lock = false): ?string
{
    if ($stake > resident_race_most($level)) {
        return 'Residents race you for ' . money_formatter(resident_race_most($level)) . ' at the most.';
    }
    return resident_raced($player, $lock) ? 'You have raced a resident in the last 24 hours. One a day is all their mechanics will stand.' : null;
}

/** The figures after a player took a resident's challenge. When it is the resident who takes one, resident_duels() sees to it. */
function resident_race_ran(int $player, int $resident, array $did): void
{
    global $db;
    $db->transaction(function () use ($player, $resident, $did): void {
        resident_book('races', $did['winner'] === $player ? $did['stake'] : 0);
        resident_bond($resident, $player, 1, 'raced');
    });
}

/** The car they would race, put right if it needs it; or null. */
function resident_race_car(int $id): ?int
{
    global $db;
    $car = $db->row('SELECT `id`, `cond` FROM `v4_motor_cars` WHERE `userid` = ? AND `duel` = 0 ORDER BY `cond` DESC LIMIT 1', [$id]);
    if ($car === null) {
        return null;
    }
    if ((int)$car['cond'] < 50) {
        $db->exec('UPDATE `v4_motor_cars` SET `cond` = 85 WHERE `id` = ?', [$car['id']]);
    }
    return (int)$car['id'];
}

/** A turn at the wall: put up a challenge to anybody, if there is room for one and they have not put one up in the last day. */
function resident_race_post(array $u): bool
{
    global $db;
    [$id, $level] = [(int)$u['userid'], (int)$u['level']];
    [$from, $to, $kept] = MCC_RESIDENT_WALL_LOW;
    $up = $db->row("SELECT COUNT(*) AS `n`, COALESCE(SUM(`u`.`level` BETWEEN ? AND ?), 0) AS `low` FROM `v4_motor_duels` AS `d` INNER JOIN `users` AS `u` ON `u`.`userid` = `d`.`from_user`
        WHERE `d`.`status` = 'open' AND `d`.`to_user` = 0 AND `u`.`user_level` = 0", [$from, $to]);
    if ((int)$up['n'] >= MCC_RESIDENT_WALL || (($level < $from || $level > $to) && (int)$up['n'] - (int)$up['low'] >= MCC_RESIDENT_WALL - $kept)) {
        return false;
    }
    // each stands for a day at the most, so one that has not run out yet was put up in the last day, whatever became of it
    if ($db->value('SELECT 1 FROM `v4_motor_duels` WHERE `from_user` = ? AND `expires` > ? LIMIT 1', [$id, time() + (MCC_MOTORS_DUEL_HOURS - 24) * 3600]) !== null) {
        return false;
    }
    $share = random_int(...($level >= $from && $level <= $to ? MCC_RESIDENT_WALL_STAKE_LOW : MCC_RESIDENT_WALL_STAKE));
    $stake = max(MCC_MOTORS_STAKE_MIN, intdiv(resident_race_most($level) * $share, 1000) * 10);
    if ($stake > (int)$u['money'] || ($car = resident_race_car($id)) === null) {
        return false;
    }
    return is_array(motors_challenge($id, '', date('Y-m-d'), random_int(1, count(motors_courses())), $car, array_rand(MCC_MOTORS_PLANS), $stake));
}

/** The last races, for the wall: those with a player in them first, and then what residents had with one another. Not of a player who has asked not to be named (follow_open()). */
function resident_races_lately(int $most = 3): array
{
    global $db;
    return $db->all("SELECT `d`.`day`, `d`.`course`, `d`.`winner`, `d`.`closed`, `d`.`from_user`, `d`.`to_user`, `a`.`username` AS `from_name`, `b`.`username` AS `to_name` FROM `v4_motor_duels` AS `d`
        INNER JOIN `users` AS `a` ON `a`.`userid` = `d`.`from_user` AND (`a`.`user_level` = 0 OR " . follow_open('a') . ") INNER JOIN `users` AS `b` ON `b`.`userid` = `d`.`to_user` AND (`b`.`user_level` = 0 OR " . follow_open('b') . ")
        WHERE `d`.`status` = 'done' AND `d`.`expires` > ? ORDER BY `a`.`user_level` = 0 AND `b`.`user_level` = 0, `d`.`closed` DESC, `d`.`id` DESC LIMIT {$most}", [time() - MCC_RESIDENT_WALL_KEEP]);
}

/** The same in words, or ''. */
function resident_races_said(): string
{
    $out = '';
    foreach (resident_races_lately() as $d) {
        $who = fn (string $side): string => "<a href='viewuser.php?u={$d[$side . '_user']}'>" . e((string)$d[$side . '_name']) . '</a>';
        [$first, $second] = (int)$d['winner'] === (int)$d['to_user'] ? ['to', 'from'] : ['from', 'to'];
        $out .= '<li>' . $who($first) . ((int)$d['winner'] === 0 ? ' ran level with ' : ' beat ') . $who($second) . ' at ' . e(motors_courses($d['day'])[(int)$d['course']]['name']) . '</li>';
    }
    return $out === '' ? '' : "<h5>Raced lately</h5><ul class='lately'>{$out}</ul>";
}

resident_does('race', 1, fn (array $r, array $u, array $marks): bool => resident_race_post($u), 'At the races');

resident_house_step('races', 600, function (array &$m): void {
    global $db;
    motors_expire();                             // players' too: until now a stake waited for somebody to open the page
    $old = time() - MCC_RESIDENT_WALL_KEEP;
    // by the day they would have run out, for which there is an index, and only a month back: players' old races are kept, and need not all be gone through every time
    $ids = array_column($db->all("SELECT `d`.`id` FROM `v4_motor_duels` AS `d` WHERE `d`.`status` IN ('done', 'refused', 'expired', 'cancelled') AND `d`.`expires` BETWEEN ? AND ? AND `d`.`closed` < ?
        AND EXISTS (SELECT 1 FROM `v4_residents` AS `a` WHERE `a`.`userid` = `d`.`from_user`) AND (`d`.`to_user` = 0 OR EXISTS (SELECT 1 FROM `v4_residents` AS `b` WHERE `b`.`userid` = `d`.`to_user`)) LIMIT 100", [$old - 30 * 86400, $old + MCC_MOTORS_DUEL_HOURS * 3600, $old]), 'id');
    if ($ids) {
        $db->exec('DELETE FROM `v4_motor_duels` WHERE `id` IN (' . implode(', ', array_fill(0, count($ids), '?')) . ')', $ids);
    }
});

resident_on_depart(function (int $id): void {
    global $db;
    $db->row('SELECT `userid` FROM `v4_motor_garage` WHERE `userid` = ? FOR UPDATE', [$id]);
    foreach ($db->all("SELECT * FROM `v4_motor_duels` WHERE `from_user` = ? AND `status` = 'open' FOR UPDATE", [$id]) as $d) {
        motors_return($d, 'cancelled');
    }
});
