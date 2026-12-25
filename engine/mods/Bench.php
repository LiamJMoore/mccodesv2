<?php
declare(strict_types=1);

/**
 * LMCodes: the Hard Bench. A poor hall by the docks with a bell, a pot of soup, a box for money and a wall of names.
 * The page is hardbench.php, and Edda Cope, who runs it, is one of the people in Souls.php (engine/souls/bench.php).
 *
 * What is given fills three shelves in the course of a week. It is counted in tins, and a tin is a hundredth of an ordinary
 * day's money AT THE GIVER'S OWN LEVEL, so that a newcomer's tin is as good as anybody's; and one person's tins count only up
 * to MCC_BENCH_MOST in a week, so nobody can fill the place alone unless they nearly are alone. Each full shelf does the
 * whole city a small good turn for two days.
 *
 * The wall has two lists of the same size: who gave the most money, and who gave the most of what they had. The second has no
 * figures on it, since the two side by side would tell a mugger what somebody is worth. A gift without a name adds to the
 * shelves and to nothing else that anybody else can see.
 *
 * What it comes to. Giving is all cost. A full share of the shelves, 30 tins a week, is 4% of what somebody earns in it: about
 * $4,100 a week at level 5, $26,000 at 20 and $84,000 at 50. The plate is worth 1.6% of a day, once a week, to somebody who is
 * seen more than half the time: a tenth of a percent of a week. No money or thing given here ever reaches another player: the plate holds
 * what the sailors dropped in it, which has nothing to do with what players gave.
 */
const MCC_BENCH_TARGET = 30;             // tins for each player seen in the last week, to fill all three shelves...
const MCC_BENCH_FEWEST = 2;              // ...and never for fewer players than this
const MCC_BENCH_MOST = 60;               // tins of one player's that count in a week
const MCC_BENCH_MARKS = [8, 18, 30];     // of those thirty, where each shelf is full
const MCC_BENCH_GOOD_HOURS = 48;         // how long a good turn lasts, from the moment the shelf is full
const MCC_BENCH_GOODS = [                // what each shelf does: the bonus (engine/Bonus.php), or the pot
    ['name' => 'Soup', 'does' => ['hospital_time' => 8], 'line' => 'Hospital stays 8% shorter, for everybody', 'why' => 'Half of the ward was only hungry.', 'wire' => 'The soup shelf is full at the Hard Bench. Hospital stays are 8% shorter for two days'],
    ['name' => 'Coats', 'does' => ['jail_time' => 6], 'line' => 'Jail sentences 6% shorter, for everybody', 'why' => 'Fewer people steal a coat who have one, and the courts are in a better temper.', 'wire' => 'The coat shelf is full at the Hard Bench. Jail sentences are 6% shorter for two days'],
    ['name' => 'Bread', 'does' => [], 'line' => 'The big pot: a bowl puts back 40% of your health and 10% of your will', 'why' => 'There is meat in it. Nobody has asked.', 'wire' => 'Every shelf is full at the Hard Bench. The big pot is on for two days, and a bowl is free'],
];
const MCC_BENCH_BOWL = [15, 0];          // percent of full health and of full will in a bowl of soup, one a day...
const MCC_BENCH_BIG = [40, 10];          // ...and while the big pot is on
const MCC_BENCH_HEAT = [20, 12, 125];    // points of heat that enough money takes off, hours before it can again, and its price in percent of what Sergeant Quill asks for as much (he takes 35, every 8 hours)
const MCC_BENCH_THINGS = [2, 125, 30000];      // things in a day that count for a whole tin however cheap, what the rest count for in percent of their price, and the dearest thing she will take
const MCC_BENCH_WARM = 'jacket|coat|jersey|scarf|gloves|boots|oilskin|waistcoat|umbrella|bear|cloth';     // names of things that keep the cold off
const MCC_BENCH_PLATE = [120, 200];      // what is in the plate, in hundredths of a percent of the thief's own ordinary day
const MCC_BENCH_SEEN = 55;               // percent chance of being seen with a hand in it
const MCC_BENCH_THIEF_DAYS = [7, 14];    // days before the same hand can try again, and days that somebody seen is shut out, and stays on the wall
const MCC_BENCH_BACK = 3;                // times over, to put it right
const MCC_BENCH_THIEF_HEAT = [10, 18];   // points of heat for the plate: not seen, and seen
const MCC_BENCH_WALL = 6;                // names on each list

/** An ordinary day's money at a level: the yardstick for everything here. */
function bench_day(int $level): float
{
    return max(100.0, ordinary_day(max(1, $level)));
}

/** What a tin costs somebody of this level. */
function bench_tin(int $level): int
{
    return (int)ceil(bench_day($level) / 100);
}

/** What takes the heat off, at a level and with so many lamps lit (1 to 5). */
function bench_enough(int $level, int $heat): int
{
    [$points, , $dear] = MCC_BENCH_HEAT;
    return (int)ceil(heat_payoff_price($level, $heat) * $points / MCC_HEAT_PAYOFF[0] * $dear / 100 / 10) * 10;
}

/** Until when each of the good turns lasts, [soup, coats, bread]. It comes with the settings, so it costs no query. */
function bench_until(?string $raw = null): array
{
    global $set;
    return array_map('intval', array_slice(array_pad(explode(':', $raw ?? (string)($set['engine_bench_good'] ?? '')), 3, 0), 0, 3));
}

function bench_bonus(int $userid, string $kind): int
{
    $sum = 0;
    if ($kind === 'hospital_time' || $kind === 'jail_time') {
        foreach (bench_until() as $i => $until) {
            $sum += $until > time() ? MCC_BENCH_GOODS[$i]['does'][$kind] ?? 0 : 0;
        }
    }
    return $sum;
}

// ---- the week

/** What it takes this week to fill all three shelves, in hundredths of a tin. */
function bench_target(): int
{
    global $db;
    return 100 * MCC_BENCH_TARGET * max(MCC_BENCH_FEWEST, (int)$db->value('SELECT COUNT(*) FROM `users` WHERE `laston` > ? AND `user_level` <> 0' . cast_not_sql('`userid`'), [time() - 7 * 86400]));
}

/** This week and the last: [['target', 'tins', 'marks'], the same or null]. The target is settled by the first gift of the week, and does not move after that. */
function bench_weeks(): array
{
    global $db;
    [$now, $last] = [turf_week(), turf_week(strtotime('-7 days'))];
    $rows = array_column($db->all('SELECT * FROM `v4_bench_weeks` WHERE `week` IN (?, ?)', [$now, $last]), null, 'week');
    return [array_map('intval', array_diff_key($rows[$now] ?? ['target' => bench_target(), 'tins' => 0, 'marks' => 0], ['week' => 1])), $rows[$last] ?? null];
}

/** How full each shelf is, 0 to 1. */
function bench_shelves(array $week): array
{
    $from = 0;
    $out = [];
    foreach (MCC_BENCH_MARKS as $mark) {
        $to = $week['target'] * $mark / MCC_BENCH_TARGET;
        $out[] = max(0.0, min(1.0, ($week['tins'] - $from) / max(1, $to - $from)));
        $from = $to;
    }
    return $out;
}

/** Somebody's page in Edda's book, with the day's counts at nought if they are an earlier day's. */
function bench_giver(int $userid, bool $lock = false): array
{
    global $db;
    if ($lock) {
        $db->exec('INSERT IGNORE INTO `v4_bench_givers` (`userid`) VALUES (?)', [$userid]);
    }
    $g = $db->row('SELECT * FROM `v4_bench_givers` WHERE `userid` = ?' . ($lock ? ' FOR UPDATE' : ''), [$userid])
        ?? ['sum' => 0, 'share' => 0, 'open_sum' => 0, 'open_share' => 0, 'quiet' => 0, 'hidden' => 0, 'day' => '', 'day_sum' => 0, 'things' => 0, 'fed' => 0, 'thanked' => '', 'helped' => 0, 'stole' => 0, 'barred' => 0, 'owes' => 0];
    foreach ($g as $k => $v) {
        $g[$k] = in_array($k, ['day', 'thanked'], true) ? (string)$v : (int)$v;
    }
    if ($g['day'] !== date('Y-m-d')) {
        $g = ['day' => date('Y-m-d'), 'day_sum' => 0, 'things' => 0, 'fed' => 0] + $g;
    }
    $g['shut'] = $g['owes'] > 0 && $g['barred'] > time();                // seen with a hand in the plate, and has not put it right
    return $g;
}

function bench_write(int $userid, array $set): void
{
    global $db;
    $db->exec('UPDATE `v4_bench_givers` SET ' . implode(', ', array_map(fn (string $k): string => "`{$k}` = ?", array_keys($set))) . ' WHERE `userid` = ?', [...array_values($set), $userid]);
}

// ---- giving

/**
 * Put money in the box. Returns ['tins' (hundredths that went on the shelf), 'over' => whether some were past the most that count,
 * 'cooled' => points of heat, 'full' => shelves filled by it], or the words for why not.
 */
function bench_give(int $userid, int $amount, bool $quiet): array|string
{
    if ($amount < 1 || $amount > MCC_PRICE_MOST) {
        return 'Edda looks into the box, and then at you. It wants something in it.';
    }
    return bench_gift($userid, $quiet, function (array $u, array $g) use ($userid, $amount): array|string {
        return wallet_take($userid, 'money', $amount) ? [$amount, $amount / bench_day((int)$u['level']) * 10000, true] : 'You have not got that on you.';
    });
}

/** What Edda makes of a thing: 'food', 'doctor', 'warm', or '' for no thank you. */
function bench_takes(array $item): string
{
    if ((int)$item['itmsellprice'] > MCC_BENCH_THINGS[2]) {
        return '';
    }
    $type = strtolower((string)($item['itmtypename'] ?? ''));
    return str_contains($type, 'food') ? 'food' : (str_contains($type, 'medical') ? 'doctor' : (preg_match('/\b(' . MCC_BENCH_WARM . ')\b/i', (string)$item['itmname']) ? 'warm' : ''));
}

/** Give one thing out of the bag. The same answer as bench_give(), with 'item'. */
function bench_bring(int $userid, int $inv_id, bool $quiet): array|string
{
    $item = bag_stack($userid, $inv_id);
    if ($item === null) {
        return 'You have not got that.';
    }
    if (bench_takes($item) === '') {
        return 'Edda turns it over, and gives it back. She wants things to eat, things to wear and things to put on a cut.';
    }
    $out = bench_gift($userid, $quiet, function (array $u, array $g) use ($userid, $inv_id, $item): array|string {
        if (!item_take_row($userid, $inv_id, 1)) {
            return 'You have not got that.';
        }
        $worth = max(0, (int)$item['itmsellprice']);
        return [$worth, max($g['things'] < MCC_BENCH_THINGS[0] ? 100 : 0, $worth / bench_day((int)$u['level']) * 100 * MCC_BENCH_THINGS[1]), false];
    });
    return is_array($out) ? $out + ['item' => $item] : $out;
}

/** Everything a gift does. $pay takes it from the player and says [what it is worth in dollars, in hundredths of a tin, whether it is money], or why not. */
function bench_gift(int $userid, bool $quiet, callable $pay): array|string
{
    global $db;
    $out = 'Not just now. Try again.';
    $said = [];
    $thank = false;
    $done = $db->attempt(function () use ($db, $userid, $quiet, $pay, &$out, &$said, &$thank): bool {
        $said = [];
        $u = $db->row('SELECT `level`, `money`, `bankmoney`, `cybermoney` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $g = bench_giver($userid, true);
        if ($u === null || $g['shut']) {
            $out = 'Edda has her foot against the door. Put back what you took first.';
            return false;
        }
        $paid = $pay($u, $g);
        if (is_string($paid)) {
            $out = $paid;
            return false;
        }
        [$worth, $tins, $money] = $paid;
        // the share is of what they had this morning, or of an ordinary day if that is more: so giving it in slices, or hiding the rest, gains nothing
        $had = max(bench_day((int)$u['level']), max(0, (int)$u['money']) + max(0, (int)$u['bankmoney']) + max(0, (int)$u['cybermoney']) + $g['day_sum'] + ($money ? 0 : $worth));
        $share = (int)min(10000, floor($worth * 10000 / $had));
        $open = $quiet ? 0 : 1;
        $set = ['sum' => $g['sum'] + $worth, 'share' => $g['share'] + $share, 'open_sum' => $g['open_sum'] + $open * $worth, 'open_share' => $g['open_share'] + $open * $share,
            'quiet' => 1 - $open, 'day' => $g['day'], 'day_sum' => $g['day_sum'] + $worth, 'things' => min(200, $g['things'] + ($money ? 0 : 1)), 'fed' => $g['fed']];
        $out = ['tins' => 0, 'over' => false, 'cooled' => 0, 'full' => []];
        if ($money && $g['helped'] <= time() - MCC_BENCH_HEAT[1] * 3600) {
            $cold = heat_change($userid, fn (array $row): array|string => $row['points'] < 1 || $worth < bench_enough((int)$u['level'], heat_level($row['points'])) ? 'no' : ['points' => $row['points'] - MCC_BENCH_HEAT[0]]);
            if ($cold === null) {
                $out['cooled'] = MCC_BENCH_HEAT[0];
                $set['helped'] = time();
            }
        }
        $thank = $tins >= 100 && $g['thanked'] !== date('Y-m-d');
        if ($thank) {
            $set['thanked'] = date('Y-m-d');
        }
        bench_write($userid, $set);
        $week = turf_week();
        if ($db->value('SELECT 1 FROM `v4_bench_weeks` WHERE `week` = ?', [$week]) === null) {
            $db->exec('INSERT IGNORE INTO `v4_bench_weeks` (`week`, `target`) VALUES (?, ?)', [$week, bench_target()]);
            $db->exec('DELETE FROM `v4_bench_given` WHERE `week` < ?', [turf_week(strtotime('-35 days'))]);
        }
        $w = array_map('intval', $db->row('SELECT `target`, `tins`, `marks` FROM `v4_bench_weeks` WHERE `week` = ? FOR UPDATE', [$week]));
        $mine = (int)$db->value('SELECT `tins` FROM `v4_bench_given` WHERE `week` = ? AND `userid` = ?', [$week, $userid], 0);
        $add = (int)min(floor($tins), max(0, MCC_BENCH_MOST * 100 - $mine));
        $out['tins'] = $add;
        $out['over'] = $add < (int)floor($tins);
        $db->exec('INSERT INTO `v4_bench_given` (`week`, `userid`, `tins`, `open_sum`, `open_share`) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE `tins` = `tins` + VALUES(`tins`), `open_sum` = `open_sum` + VALUES(`open_sum`), `open_share` = `open_share` + VALUES(`open_share`)',
            [$week, $userid, $add, $open * $worth, $open * $share]);
        $w['tins'] += $add;
        $until = null;
        foreach (bench_shelves($w) as $i => $full) {
            if ($full >= 1 && $i >= $w['marks']) {
                $until ??= bench_until((string)$db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_bench_good' FOR UPDATE", [], ''));      // as it is now, not as it was when this page began
                $until[$i] = time() + MCC_BENCH_GOOD_HOURS * 3600;
                $out['full'][] = $i;
                $said[] = MCC_BENCH_GOODS[$i]['wire'];
            }
        }
        $db->exec('UPDATE `v4_bench_weeks` SET `tins` = ?, `marks` = ? WHERE `week` = ?', [$w['tins'], $w['marks'] + count($out['full']), $week]);
        if ($out['full']) {
            setting_put('engine_bench_good', implode(':', $until));
        }
        return true;
    });
    if (!$done) {
        return is_string($out) ? $out : 'Not just now. Try again.';
    }
    foreach ($said as $line) {
        wire_post('event', 0, $line);                                    // never who filled it
    }
    if ($thank) {
        souls_nudge($userid, 'edda', 2, 1, -3);
    }
    return $out;
}

/** Take their own name off the wall, or put it back. True if it is off now. */
function bench_hide(int $userid): bool
{
    global $db;
    $db->exec('UPDATE `v4_bench_givers` SET `hidden` = 1 - `hidden` WHERE `userid` = ?', [$userid]);
    return (int)$db->value('SELECT `hidden` FROM `v4_bench_givers` WHERE `userid` = ?', [$userid], 0) === 1;
}

// ---- the pot

/** What is in a bowl now: percent of health, percent of will. */
function bench_pot(): array
{
    return bench_until()[2] > time() ? MCC_BENCH_BIG : MCC_BENCH_BOWL;
}

/** A bowl of soup, one a day, free. ['hp', 'will'] as they went up, or why not. */
function bench_bowl(int $userid): array|string
{
    global $db;
    $out = 'Not just now. Try again.';
    $db->attempt(function () use ($db, $userid, &$out): bool {
        $u = $db->row('SELECT `hp`, `maxhp`, `will`, `maxwill` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $g = bench_giver($userid, true);
        if ($g['shut'] || $g['fed'] > 0) {
            $out = $g['shut'] ? 'Edda goes past you with the ladle, and does not stop.' : 'One bowl a day. There is a queue, and you are at the front of it for the second time.';
            return false;
        }
        [$hp, $will] = bench_pot();
        $got = ['hp' => max(0, min((int)$u['maxhp'] - (int)$u['hp'], (int)ceil((int)$u['maxhp'] * $hp / 100))), 'will' => max(0, min((int)$u['maxwill'] - (int)$u['will'], (int)ceil((int)$u['maxwill'] * $will / 100)))];
        if (array_sum($got) === 0) {
            $out = 'There is nothing the matter with you. Edda gives your bowl to the next one along.';
            return false;
        }
        $db->exec('UPDATE `users` SET `hp` = `hp` + ?, `will` = `will` + ? WHERE `userid` = ?', [$got['hp'], $got['will'], $userid]);
        bench_write($userid, ['day' => $g['day'], 'day_sum' => $g['day_sum'], 'things' => $g['things'], 'fed' => 1]);
        $out = $got;
        return true;
    });
    return $out;
}

// ---- the plate

/** Why there is no taking from the plate just now, or ''. $today is today's row of the plate, if there is one. */
function bench_plate_shut(array $g, ?array $today): string
{
    if ($g['shut']) {
        return 'Edda has moved it.';
    }
    if ($today !== null) {
        return 'There are two buttons and a foreign coin in it. Somebody has been here before you today.';
    }
    $again = $g['stole'] + MCC_BENCH_THIEF_DAYS[0] * 86400;
    return $g['stole'] > 0 && $again > time() ? 'You had it not long ago, and your hand remembers. Not before ' . date('l', $again) . '.' : '';
}

/** Take what is in the plate. ['money', 'seen'], or why not. $roll (1 to 100) is for the tests. */
function bench_steal(int $userid, ?int $roll = null): array|string
{
    global $db;
    $roll ??= random_int(1, 100);
    $out = 'Not just now.';
    $done = $db->attempt(function () use ($db, $userid, $roll, &$out): bool {
        $level = (int)$db->value('SELECT `level` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $g = bench_giver($userid, true);
        $why = bench_plate_shut($g, null);
        if ($why !== '') {
            $out = $why;
            return false;
        }
        $seen = $roll <= MCC_BENCH_SEEN;
        if ($db->exec('INSERT IGNORE INTO `v4_bench_plate` (`day`, `userid`, `caught`) VALUES (?, ?, ?)', [date('Y-m-d'), $userid, (int)$seen]) !== 1) {
            $out = bench_plate_shut($g, ['day' => 1]);
            return false;
        }
        $money = (int)max(5, round(bench_day($level) * random_int(...MCC_BENCH_PLATE) / 10000 / 5) * 5);
        bench_write($userid, ['stole' => time()] + ($seen ? ['barred' => time() + MCC_BENCH_THIEF_DAYS[1] * 86400, 'owes' => $money * MCC_BENCH_BACK] : []));
        $out = ['money' => $money, 'seen' => $seen];
        return $seen || wallet_give($userid, 'money', $money);
    });
    if (!$done || !is_array($out)) {
        return is_string($out) ? $out : 'Not just now.';
    }
    souls_nudge($userid, 'edda', $out['seen'] ? -12 : 0, $out['seen'] ? -10 : -4, $out['seen'] ? 45 : 8, $out['seen'] ? ['theft', 'You had your hand in the plate, in front of everybody'] : ['theft', 'The plate was light on the day you came. She has not said anything']);
    heat_add($userid, MCC_BENCH_THIEF_HEAT[(int)$out['seen']], 'took from the plate at a soup kitchen');
    return $out;
}

/** Put back what was taken, three times over. The amount, or why not. */
function bench_put_back(int $userid): int|string
{
    global $db;
    $out = 'You do not owe the hall anything.';
    $done = $db->attempt(function () use ($db, $userid, &$out): bool {
        players_lock($userid);
        $g = bench_giver($userid, true);
        if (!$g['shut']) {
            return false;
        }
        if (!wallet_take($userid, 'money', $g['owes'])) {
            $out = 'It is ' . money_formatter($g['owes']) . ', and you have not got that on you.';
            return false;
        }
        bench_write($userid, ['owes' => 0, 'barred' => 0]);
        $db->exec('UPDATE `v4_bench_plate` SET `paid` = 1 WHERE `userid` = ? AND `caught` = 1', [$userid]);
        $out = $g['owes'];
        return true;
    });
    if ($done) {
        souls_nudge($userid, 'edda', 2, 2, -20, ['did', 'You put it back in the plate, three times over']);
    }
    return $out;
}

// ---- the wall

/**
 * The names: ['week' => ['sum' => [[id, name, dollars], ...], 'share' => [[id, name], ...]], 'ever' => the same]. One query.
 * Only what was given under a name is in it, and only for those who have not taken theirs down.
 */
function bench_wall(): array
{
    global $db;
    $out = ['week' => ['sum' => [], 'share' => []], 'ever' => ['sum' => [], 'share' => []]];
    $parts = [];
    $values = [];
    foreach (['week', 'ever'] as $when) {
        foreach (['sum', 'share'] as $by) {
            $from = $when === 'ever' ? '`v4_bench_givers` AS `g`' : '`v4_bench_given` AS `n` INNER JOIN `v4_bench_givers` AS `g` ON `g`.`userid` = `n`.`userid`';
            $n = $when === 'ever' ? 'g' : 'n';
            $parts[] = "(SELECT '{$when}' AS `span`, '{$by}' AS `kind`, `u`.`userid`, `u`.`username`, `{$n}`.`open_{$by}` AS `amount` FROM {$from} INNER JOIN `users` AS `u` ON `u`.`userid` = `g`.`userid`
                WHERE " . ($when === 'week' ? '`n`.`week` = ? AND ' : '') . "`{$n}`.`open_{$by}` > 0 AND `g`.`hidden` = 0 AND `u`.`fedjail` = 0 ORDER BY `{$n}`.`open_{$by}` DESC, `u`.`userid` LIMIT " . MCC_BENCH_WALL . ')';
            if ($when === 'week') {
                $values[] = turf_week();
            }
        }
    }
    $rows = $db->all(implode(' UNION ALL ', $parts), $values);
    usort($rows, fn (array $a, array $b): int => [(int)$b['amount'], (int)$a['userid']] <=> [(int)$a['amount'], (int)$b['userid']]);
    foreach ($rows as $r) {
        $out[$r['span']][$r['kind']][] = $r['kind'] === 'sum' ? [(int)$r['userid'], (string)$r['username'], (int)$r['amount']] : [(int)$r['userid'], (string)$r['username']];
    }
    return $out;
}

/** The plate, these two weeks: [['day', 'userid', 'username' (only of somebody who was seen), 'paid'], ...], the newest first. */
function bench_thieves(): array
{
    global $db;
    return $db->all('SELECT `p`.`day`, `p`.`caught`, `p`.`paid`, IF(`p`.`caught` = 1, `p`.`userid`, 0) AS `userid`, IF(`p`.`caught` = 1, `u`.`username`, NULL) AS `username` FROM `v4_bench_plate` AS `p` LEFT JOIN `users` AS `u` ON `u`.`userid` = `p`.`userid`
        WHERE `p`.`day` > ? ORDER BY `p`.`day` DESC', [date('Y-m-d', time() - MCC_BENCH_THIEF_DAYS[1] * 86400)]);
}

/** What Edda says when somebody comes in. $k is what she has against and for them (souls_known), or null for a stranger. Plain text. */
function bench_says(array $g, ?array $k, int $heat, bool $hurt): string
{
    $like = $k === null ? 0 : $k['warm'] - $k['grudge'];
    return match (true) {
        $g['shut'] => souls_one(['"I can count," says Edda. "It is what I used to do." She does not move out of the doorway.', '"Everybody in here has taken something," says Edda. "They took it from people who had it."']),
        $k !== null && $k['grudge'] >= MCC_SOULS_COLD => souls_one(['Edda fills the bowl of the man on either side of you.', '"The box is there," says Edda. She is watching the plate.']),
        $heat >= 3 => souls_one(['"There were two of them in here asking," says Edda. "I said that you were a hundred and forty people. Sit at the back."', '"I have not seen you," says Edda, looking at you. "Take that hat off, and I shall not have seen you any better."']),
        $hurt => souls_one(['"You are dripping on my floor," says Edda, "and it is not rain." There is already a bowl out.', '"Eat first," says Edda. "Then you can tell me that you fell."']),
        $like >= 45 => souls_one(['"There you are," says Edda. She has kept you the end of the bench by the stove, and denies it.', 'Edda gives you a ladle without looking to see who it is. That is how you know that she has looked.']),
        $g['sum'] > 0 => souls_one(['"Mind the wet end," says Edda, which is what she says to people she expects to see again.', 'Edda nods. She has a hundred and forty to do and she has nodded at four.', '"The box does not bite," says Edda. "But you know that."']),
        default => souls_one(['"If you have got something, that is the box," says Edda. "If you have not, that is the pot. Nobody writes down which."', '"Shut the door," says Edda. "I am not heating the harbour."']),
    };
}

bonus_provide('bench_bonus', 'The Hard Bench, when the city has filled a shelf', 'hardbench.php');

/** What a gift came to, in words. HTML. */
function bench_thanks(array $r, bool $quiet): string
{
    $tins = $r['tins'] / 100;
    $n = $tins >= 10 ? number_format($tins) : rtrim(rtrim(number_format($tins, 2), '0'), '.');
    $out = $r['tins'] > 0 ? "It puts {$n} " . ($r['tins'] === 100 ? 'tin' : 'tins') . ' on the shelf.' : ($r['over'] ? 'It is kept for a worse week.' : 'It does not come to a tin, and it is not nothing.');
    if ($r['over']) {
        $out .= ' You have filled as much of the shelves as one person may this week. It still counts on the wall.';
    }
    foreach ($r['full'] as $i) {
        $out .= ' <b>That fills the ' . strtolower(MCC_BENCH_GOODS[$i]['name']) . ' shelf.</b> ' . MCC_BENCH_GOODS[$i]['line'] . ', for two days. ' . MCC_BENCH_GOODS[$i]['why'];
    }
    if ($r['cooled'] > 0) {
        $out .= " You were here all evening, Edda tells the constable: {$r['cooled']} off your heat.";
    }
    return $out . ($quiet ? ' Nobody will hear of it.' : '');
}
