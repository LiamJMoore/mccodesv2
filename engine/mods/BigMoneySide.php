<?php
declare(strict_types=1);

/**
 * LMCodes: a player's side of a robbery among residents (BigMoneyJobs.php). Keep watch for the crew, or have a word with whoever is to be robbed. If your side has the better of the
 * night you are paid. If the company pays them to stay at home, both sides are paid as somebody who had a word. If not, or if the whole thing falls through, you are out by some energy.
 * One that an administrator asked for and that is called off again costs nobody anything: the energy, the side of that day and the heat are given back.
 * Everybody hears, either way.
 *
 * WHAT IT IS WORTH. MCC_BIG_SIDE_PAY percent of an ordinary day at the player's level, once a day (the primary key is player and day), and only out of what residents may still pay them
 * that day: resident_room() counts it three times over, as it does all profit, so it takes the place of other money from residents and adds none. With no room left it waits for the next day, for
 * MCC_BIG_SIDE_TRIES days. Crew work is dearer because it can go wrong for you: it draws a little heat.
 *
 * NOT TO BE WORKED. One account of a person on one robbery (accounts_shares()). Sides move the odds by a few points in all, so nobody can buy an ending. Nobody
 * takes a side about a gang they are in, or against a company they work for.
 */
const MCC_BIG_SIDE_LEVEL = 5;
const MCC_BIG_SIDE_ENERGY = 10;
const MCC_BIG_SIDE_PAY = ['crew' => 2.0, 'law' => 1.2];
const MCC_BIG_SIDE_HEAT = 6;
const MCC_BIG_SIDE_SHUT = 1800;            // seconds before the night when it is too late
const MCC_BIG_SIDE_TRIES = 3;
const MCC_BIG_SIDE_BACK = 99;              // in `tries`: nothing is owed here, and what it cost is to be given back
const MCC_BIG_SIDE_SEEN = 'were seen keeping watch in a doorway';

/** What a side pays somebody of this level: never more than residents could pay them in an empty day. */
function big_side_worth(int $level, string $side): int
{
    return min((int)(ordinary_day(max(1, $level)) * MCC_BIG_SIDE_PAY[$side] / 100), intdiv(resident_cap($level), MCC_RESIDENT_PRICE_ROOM));
}

/** Why this player cannot take a side in this robbery, or null. $u: their row. $day: the row of today's side, or null. $firm: the company they have a post in. */
function big_side_bar(array $u, array $job, string $side, ?array $day, int $firm): ?string
{
    return match (true) {
        (int)$u['level'] < MCC_BIG_SIDE_LEVEL => 'Nobody asks somebody they have never heard of. Come back at level ' . MCC_BIG_SIDE_LEVEL . '.',
        $day !== null => 'You have taken a side today already. One a day is what a face can stand.',
        $job['state'] !== 'plan' || (int)$job['due'] <= time() + MCC_BIG_SIDE_SHUT => 'It is too late for that. Everybody is where they are going to be.',
        (int)$u['location'] !== (int)$job['city'] => 'You would have to be in the city for that.',
        (int)$u['hospital'] > 0 || (int)$u['jail'] > 0 => 'You are in no position to help anybody.',
        (int)$u['gang'] > 0 && ((int)$u['gang'] === (int)$job['gang'] || ($job['kind'] === 'vault' && (int)$u['gang'] === (int)$job['target'])) => 'It is your own gang\'s business, and they would rather you were seen somewhere else.',
        $side === 'crew' && $job['kind'] === 'till' && $firm === (int)$job['target'] => 'You work there. They would only have to look at the rota.',
        (int)$u['energy'] < MCC_BIG_SIDE_ENERGY => 'You need ' . MCC_BIG_SIDE_ENERGY . ' energy to stand in a doorway all evening.',
        default => null,
    };
}

/** Take a side. Returns null, or why not. */
function big_side_take(int $userid, int $job, string $side): ?string
{
    global $db;
    if (!isset(MCC_BIG_SIDE_PAY[$side])) {
        return 'There are only two sides.';
    }
    $why = 'Somebody was quicker. Try again.';
    $done = $db->attempt(function () use ($db, $userid, $job, $side, &$why): bool {
        $u = $db->row('SELECT `userid`, `level`, `gang`, `location`, `hospital`, `jail`, `energy` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $j = $db->row('SELECT * FROM `v4_big_jobs` WHERE `id` = ? FOR UPDATE', [$job]);
        if ($u === null || $j === null) {
            $why = 'Nobody knows of any such business.';
            return false;
        }
        // who is in this one, today's side, the post they hold, and which of the gangs in it are residents' still: the first plain read of the transaction, so nothing in it is older than the two locks above
        [$day, $others, $post, $theirs] = [null, [], 0, []];
        foreach ($db->all("SELECT `userid`, `day`, `job`, `side` FROM `v4_big_sides` WHERE `job` = ? UNION SELECT `userid`, `day`, `job`, `side` FROM `v4_big_sides` WHERE `userid` = ? AND `day` = ? UNION ALL SELECT `userid`, NULL, `firm`, 'post' FROM `v4_firm_staff` WHERE `userid` = ? UNION ALL SELECT 0, NULL, `gang`, 'gang' FROM `v4_resident_gangs` WHERE `gang` IN (?, ?)",
            [$job, $userid, date('Y-m-d'), $userid, (int)$j['gang'], $j['kind'] === 'vault' ? (int)$j['target'] : 0]) as $s) {
            if ($s['side'] === 'gang') {
                $theirs[] = (int)$s['job'];
                continue;
            }
            if ($s['side'] === 'post') {
                $post = (int)$s['job'];
                continue;
            }
            $day = (int)$s['userid'] === $userid && $s['day'] === date('Y-m-d') ? $s : $day;
            (int)$s['job'] === $job && $others[] = (int)$s['userid'];
        }
        if (!in_array((int)$j['gang'], $theirs, true) || ($j['kind'] === 'vault' && !in_array((int)$j['target'], $theirs, true))) {
            $why = 'That gang is not what it was, and there will be no such night.';
            return false;
        }
        $why = big_side_bar($u, $j, $side, $day, $post);
        if ($why !== null) {
            return false;
        }
        if (in_array($userid, $others, true)) {
            $why = 'You have taken a side in that one already.';
            return false;
        }
        if (accounts_shares($userid, $others)) {
            $why = 'Somebody who shares your computer or your address is in on it already, and one between you is all there is.';
            return false;
        }
        if (!bar_spend($userid, 'energy', MCC_BIG_SIDE_ENERGY) || $db->exec('INSERT IGNORE INTO `v4_big_sides` (`userid`, `day`, `job`, `side`) VALUES (?, ?, ?, ?)', [$userid, date('Y-m-d'), $job, $side]) !== 1) {
            $why = 'You have taken a side today already. One a day is what a face can stand.';
            return false;
        }
        return true;
    });
    if ($done && $side === 'crew') {
        heat_add($userid, MCC_BIG_SIDE_HEAT, MCC_BIG_SIDE_SEEN);
    }
    return $done ? null : $why;
}

/** Whether this side is paid: the job's `state` and `took`, and which side it was. A job that is off with money in it is one the company bought off. */
function big_side_won(string $how, int $took, string $side): bool
{
    return match ($how) {
        'won' => $side === 'crew', 'lost' => $side === 'law', default => $took > 0,
    };
}

/** The robbery is over, and everybody with a side in it is to hear. In its transaction. No player's row is touched here: they may be holding it. $back: they are to have back what it cost them. */
function big_sides_close(int $job, bool $back = false): void
{
    global $db;
    $db->exec("UPDATE `v4_big_sides` SET `state` = 'owed', `next` = ?, `tries` = ? WHERE `job` = ? AND `state` = 'in'", [time(), $back ? MCC_BIG_SIDE_BACK : 0, $job]);
}

/** It never was: the energy, the side of that day, and what is left of the heat for being seen. $s: their side, locked, and their row before it. In a transaction. */
function big_side_back(array $s): void
{
    global $db;
    [$userid, $day] = [(int)$s['userid'], (string)$s['day']];
    $db->exec('DELETE FROM `v4_big_sides` WHERE `userid` = ? AND `day` = ?', [$userid, $day]);
    $db->exec('UPDATE `users` SET `energy` = GREATEST(`energy`, LEAST(`maxenergy`, `energy` + ?)) WHERE `userid` = ?', [MCC_BIG_SIDE_ENERGY, $userid]);
    $s['side'] !== 'crew' ?: heat_change($userid, function (array $row) use ($day): array {
        $file = json_decode((string)$row['file'], true) ?: [];
        foreach ($file as $i => [$at, $points, $why]) {
            if ($why === MCC_BIG_SIDE_SEEN && date('Y-m-d', (int)$at) === $day) {
                unset($file[$i]);
                return ['points' => $row['points'] - max(0, $points - (time() - $at) * MCC_HEAT_FADE / 3600), 'file' => json_encode(array_values($file))];
            }
        }
        return [];
    });
    event_add($userid, 'The business at ' . e((string)$s['name']) . " was called off before anybody had put a coat on. You have your energy back, and nobody remembers seeing you. <a href='follow.php'>Follow the money</a>");
}

/** Tell one player what one night came to, and pay them if it came to anything. In a transaction. */
function big_side_pay(int $userid, string $day): void
{
    global $db;
    $u = $db->row('SELECT `userid`, `level` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
    $s = $db->row("SELECT `s`.*, `j`.`name`, `j`.`gang_name`, `j`.`state` AS `how`, `j`.`took` FROM `v4_big_sides` AS `s` LEFT JOIN `v4_big_jobs` AS `j` ON `j`.`id` = `s`.`job` WHERE `s`.`userid` = ? AND `s`.`day` = ? AND `s`.`state` = 'owed' FOR UPDATE", [$userid, $day]);
    if ($s === null) {
        return;
    }
    if ($u === null || $s['how'] === null) {
        $db->exec("UPDATE `v4_big_sides` SET `state` = 'late' WHERE `userid` = ? AND `day` = ?", [$userid, $day]);
        return;
    }
    if ((int)$s['tries'] === MCC_BIG_SIDE_BACK) {
        big_side_back($s);
        return;
    }
    $where = e((string)$s['name']);
    if (!big_side_won((string)$s['how'], (int)$s['took'], $s['side'])) {
        $db->exec("UPDATE `v4_big_sides` SET `state` = 'lost' WHERE `userid` = ? AND `day` = ?", [$userid, $day]);
        event_add($userid, match (true) {
            $s['how'] === 'off' => "Nothing came of the business at {$where}. Nobody turned up but you, so there is nobody to pay you.",
            $s['side'] === 'crew' => e((string)$s['gang_name']) . " went to {$where} and were expected. There is nothing to share, and nobody saw you.",
            default => "You had a word at {$where}, and they came all the same. The heavy cupboard went too.",
        } . " <a href='follow.php'>Follow the money</a>");
        return;
    }
    $sum = big_side_worth((int)$u['level'], $s['how'] === 'off' ? 'law' : $s['side']);
    $all = MCC_RESIDENT_PRICE_ROOM * $sum;
    if (resident_room($userid, (int)$u['level'], $all) < $all) {
        if ((int)$s['tries'] + 1 >= MCC_BIG_SIDE_TRIES) {
            $db->exec("UPDATE `v4_big_sides` SET `state` = 'late' WHERE `userid` = ? AND `day` = ?", [$userid, $day]);
            event_add($userid, "What you were owed over {$where} has been drunk. Residents had paid you all they pay anybody, three days running.");
            return;
        }
        $db->exec('UPDATE `v4_big_sides` SET `next` = ?, `tries` = `tries` + 1 WHERE `userid` = ? AND `day` = ?', [strtotime('tomorrow') + 60, $userid, $day]);
        return;
    }
    ledger_as('follow.php', fn (): bool => wallet_give($userid, 'money', $sum));
    resident_book('sides', $sum);
    $db->exec("UPDATE `v4_big_sides` SET `state` = 'paid', `paid` = ? WHERE `userid` = ? AND `day` = ?", [$sum, $userid, $day]);
    event_add($userid, match (true) {
        $s['how'] === 'off' => "They were paid to stay at home, and {$where} is as it was. You had " . money_formatter($sum) . ' of it, for standing in the rain.',
        $s['side'] === 'crew' => e((string)$s['gang_name']) . " came out of {$where} at a walk. Your share for keeping watch is " . money_formatter($sum) . '.',
        default => "They were waiting behind the door at {$where}, because of you. You are " . money_formatter($sum) . ' better off and were never there.',
    } . " <a href='follow.php'>Follow the money</a>");
}
