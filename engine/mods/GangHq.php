<?php
declare(strict_types=1);

/**
 * Gang headquarters: eight rooms the members build together, the gang's level, and the week's goal and contribution board.
 *
 * A room goes up one level at a time. The vault pays the builders; then the members put in shifts (energy) and goods
 * (things from their pockets, worth what a shop would pay) until the work is done. Every level takes a floor space,
 * and a gang has far fewer spaces than the eight rooms could use, so no two houses end up the same.
 *
 * The level comes from what members already do. Everything in MCC_GANG_DEEDS is counted as it happens (progress_listen),
 * with a ceiling on each kind and on each person, so a week of small things counts for nearly as much as a week of big ones.
 *
 * What it costs a gang, for the balance: a room to the top is $2,000,000 and 325 shifts; a full house (20 spaces) about
 * $8,000,000. Ten members of level 10 to 20 earn about $600,000 to $1,000,000 a day between them.
 * What it brings each member, in money: the weekly goal is about $700 a day and the ladder $150 to $450, at any level, both
 * into the vault. Rolls (GangRoll.php) pay $2,000 on a day the gang gets to 10 and $7,000 on a day it gets to 25. The rooms
 * are percentages, so they grow with the player: a counting house and a garage at the top are worth at most a tenth of what
 * crimes and heists pay, under $2,500 a day at level 5 and under $12,000 at level 20, where a player earns about $26,000
 * and $117,000. At level 50 they are the same tenth. A house is a sink for months before it is a source.
 */
const MCC_HQ_ROOMS = [                     // key => [name, bonus => percent for each level, what it is, floor (0 the street) and side]
    'garage' => ['Garage', ['heist_pay' => 3], 'Clean cars and dirty plates. Heists pay more.', 0, 0],
    'bar' => ['Bar', ['exp_gain' => 1], 'People talk, other people learn. More experience from everything.', 0, 1],
    'armoury' => ['Armoury', [], 'A cage of things to lend. Holds more, and lends for longer.', 1, 0],
    'infirmary' => ['Infirmary', ['hospital_time' => 4], 'A doctor who asks nothing. Shorter stays in hospital, and more doses a day.', 1, 1],
    'counting' => ['Counting house', ['crime_pay' => 2], 'Somebody who can add. Crimes pay more.', 2, 0],
    'war' => ['War room', ['fight_damage' => 2], 'A big table and bad news. You hit harder while the gang is at war.', 2, 1],
    'training' => ['Training floor', ['gym_gain' => 1], 'Ropes, bags, a bell. More from every session in the gym.', 3, 0],
    'tower' => ['Watchtower', ['jail_time' => 4], 'Eyes on the street. Shorter stays in jail.', 4, 0],
];
const MCC_HQ_LEVELS = [                    // to reach each level: money from the vault, shifts, goods at what a shop pays for them
    1 => [25000, 10, 1000], 2 => [75000, 25, 4000], 3 => [200000, 50, 12000], 4 => [500000, 90, 30000], 5 => [1200000, 150, 75000],
];
const MCC_HQ_SPACE = 5;                    // floor spaces a gang starts with, one more for each gang level...
const MCC_HQ_SPACE_MAX = 20;               // ...up to this. All eight rooms at the top would take 40
const MCC_HQ_SHIFT_ENERGY = 5;
const MCC_HQ_SHIFTS_DAY = 10;              // for each player
const MCC_HQ_BONUS = ['heist_pay' => 'heist pay', 'exp_gain' => 'experience', 'hospital_time' => 'time in hospital', 'crime_pay' => 'crime pay', 'fight_damage' => 'damage in a fight, at war', 'gym_gain' => 'from the gym', 'jail_time' => 'time in jail'];

const MCC_GANG_LEVEL_STEP = 250;           // points to level n in all: 250 x n x (n - 1), so 500, 1,500, 3,000 ...
const MCC_GANG_LEVEL_MAX = 25;
const MCC_GANG_WEEK_CAP = 300;             // points one member can bring in a week
/** What counts: counter => [how many make a point (or points each, if a fraction), most points a week, one, many, "how much" in words]. */
const MCC_GANG_DEEDS = [
    'crimes' => [1, 100, 'crime', 'crimes'], 'gym' => [10, 60, 'gym session', 'gym sessions'], 'fights_won' => [1 / 4, 80, 'fight won', 'fights won'], 'missions' => [1 / 4, 80, 'mission', 'missions'],
    'daily' => [1 / 3, 21, 'daily reward', 'daily rewards'], 'heists' => [1 / 12, 60, 'heist', 'heists'], 'bounties' => [1 / 5, 40, 'bounty', 'bounties'], 'crafted' => [1 / 2, 40, 'thing made', 'things made'],
    'courses' => [1 / 15, 45, 'course finished', 'courses finished'], 'cars_stolen' => [1 / 3, 60, 'car stolen', 'cars stolen'], 'races_won' => [1 / 3, 45, 'race won', 'races won'], 'barrels' => [1, 40, 'barrel sold', 'barrels sold'],
    'errands' => [1 / 2, 40, 'errand', 'errands'], 'cases' => [1 / 8, 48, 'case cracked', 'cases cracked'], 'relics' => [1 / 4, 40, 'relic found', 'relics found'],
    'shift' => [1 / 4, 100, 'shift on the house', 'shifts on the house'], 'vault' => [1000, 80, 'dollar in the vault', 'dollars in the vault'], 'goods' => [500, 60, 'dollar of goods', 'dollars of goods'], 'armoury' => [500, 60, 'dollar of kit', 'dollars of kit'],
];
/** Deeds that ask for no work: an envelope, and what anybody can put in the vault for a dollar. They count for points, and say nothing about who is about. */
const MCC_GANG_IDLE = ['daily', 'vault', 'goods', 'armoury'];
/** What a week's goal can be, and what one from before may still be ('daily' is not picked any more: it is the one thing here that asks for no work): counter => [at least this much for each member, at most 20 of them, and what to ask for]. */
const MCC_GANG_GOALS = ['crimes' => [40, 'Pull off %s crimes'], 'gym' => [120, 'Train %s times in the gym'], 'fights_won' => [4, 'Win %s fights'], 'missions' => [6, 'Finish %s missions'], 'heists' => [1, 'Pull off %s heists'], 'daily' => [4, 'Collect %s daily rewards']];
const MCC_GANG_GOAL_PAY = 5000;            // to the vault when it is met, for each of them who did something in the last two weeks (up to 20)
const MCC_GANG_GOAL_XP = 200;
const MCC_GANG_DEEDS_WEEKS = 5;            // how long the board is kept, and what a goal is worked out from
$GLOBALS['mcc_hq_cache'] ??= [];

/* ---- the rooms ---- */

/** The gang's rooms: every key => its level. */
function hq_rooms(int $gang): array
{
    global $db;
    return array_map('intval', array_column($db->all('SELECT `room`, `level` FROM `v4_gang_rooms` WHERE `gang` = ?', [$gang]), 'level', 'room')) + array_fill_keys(array_keys(MCC_HQ_ROOMS), 0);
}

/** What the builders are on, or null: room, level (the one it will be), cost, shifts, shifts_need, goods, goods_need. */
function hq_works(int $gang, bool $lock = false): ?array
{
    global $db;
    return $db->row('SELECT * FROM `v4_gang_works` WHERE `gang` = ?' . ($lock ? ' FOR UPDATE' : ''), [$gang]);
}

function hq_space(int $level): int
{
    return min(MCC_HQ_SPACE_MAX, MCC_HQ_SPACE + $level);
}

/** What a room gives at a level, in words. */
function hq_gives(string $room, int $level): string
{
    if ($level === 0) {
        return 'Nothing yet.';
    }
    $out = [];
    foreach (MCC_HQ_ROOMS[$room][1] as $kind => $per) {
        $out[] = (in_array($kind, ['hospital_time', 'jail_time'], true) ? '&minus;' : '+') . $per * $level . '% ' . MCC_HQ_BONUS[$kind];
    }
    if ($room === 'infirmary') {
        $out[] = armoury_doses($level) . (armoury_doses($level) === 1 ? ' dose' : ' doses') . ' a day each';
    } elseif ($room === 'armoury') {
        $out[] = 'holds ' . armoury_room($level) . ', lends for up to ' . armoury_hours($level) . ' hours';
    }
    return implode(', ', $out);
}

/** Pay the builders to take a room up a level. */
function hq_start(int $gang, int $by, string $room): array
{
    global $db;
    return gang_act($gang, $by, 'build', function (array $g, array $people) use ($db, $gang, $by, $room) {
        if (!isset(MCC_HQ_ROOMS[$room])) {
            gang_refuse('There is no such room.');
        }
        if (hq_works($gang, true) !== null) {
            gang_refuse('The builders are busy. One room at a time.');
        }
        $rooms = hq_rooms($gang);
        $to = $rooms[$room] + 1;
        if (!isset(MCC_HQ_LEVELS[$to])) {
            gang_refuse('That room is as good as it gets.');
        }
        $xp = (int)$db->value('SELECT `xp` FROM `v4_gang` WHERE `gang` = ?', [$gang], 0);
        if (array_sum($rooms) >= hq_space(gang_level($xp + gang_week_points($gang))[0])) {
            gang_refuse('There is no floor space left. A higher gang level brings more, or knock something down.');
        }
        [$cost, $shifts, $goods] = MCC_HQ_LEVELS[$to];
        vault_why('build', $by);
        if (!vault_take($gang, $cost)) {
            gang_refuse('The builders want ' . money_formatter($cost) . ' and the vault holds ' . money_formatter((int)$g['gangMONEY']) . '.');
        }
        $db->insert('v4_gang_works', ['gang' => $gang, 'room' => $room, 'level' => $to, 'cost' => $cost, 'shifts_need' => $shifts, 'goods_need' => $goods, 'started' => time(), 'starter' => $by]);
        $name = MCC_HQ_ROOMS[$room][0];
        gang_log($gang, gang_player_link($by, $people[$by]['username']) . " set the builders to work on the {$name}, for " . money_formatter($cost) . '.');
        return ['name' => $name, 'cost' => $cost, 'level' => $to];
    });
}

/** Send the builders home. What they were paid goes back in the vault; shifts and goods already used are gone. */
function hq_stop(int $gang, int $by): array
{
    global $db;
    return gang_act($gang, $by, 'build', function (array $g, array $people) use ($db, $gang, $by) {
        $w = hq_works($gang, true) ?? gang_refuse('The builders are not in.');
        $db->exec('DELETE FROM `v4_gang_works` WHERE `gang` = ?', [$gang]);
        vault_why('build', $by);
        vault_give($gang, (int)$w['cost']);
        gang_log($gang, gang_player_link($by, $people[$by]['username']) . ' called off the work on the ' . MCC_HQ_ROOMS[$w['room']][0] . '. ' . money_formatter((int)$w['cost']) . ' went back in the vault.');
        return ['cost' => (int)$w['cost'], 'name' => MCC_HQ_ROOMS[$w['room']][0]];
    });
}

/** Take a room down a level, for the space. Nothing comes back. $from is the level the page showed. */
function hq_knock(int $gang, int $by, string $room, int $from): array
{
    global $db;
    return gang_act($gang, $by, 'build', function (array $g, array $people) use ($db, $gang, $by, $room, $from) {
        $level = isset(MCC_HQ_ROOMS[$room]) ? hq_rooms($gang)[$room] : 0;
        if ($level === 0 || $level !== $from) {
            gang_refuse('It is not at that level any more. Look again.');
        }
        if ((hq_works($gang, true)['room'] ?? '') === $room) {
            gang_refuse('The builders are working on it.');
        }
        if ($room === 'armoury' && armoury_count($gang) > armoury_room($level - 1)) {
            gang_refuse('There is more in it than a smaller one would hold. Hand some of it out first.');
        }
        $db->exec('UPDATE `v4_gang_rooms` SET `level` = ? WHERE `gang` = ? AND `room` = ?', [$level - 1, $gang, $room]);
        $GLOBALS['mcc_hq_cache'] = [];
        gang_log($gang, gang_player_link($by, $people[$by]['username']) . ' had the ' . MCC_HQ_ROOMS[$room][0] . ' knocked down to ' . ($level > 1 ? 'level ' . ($level - 1) : 'nothing') . '.');
        return ['name' => MCC_HQ_ROOMS[$room][0], 'level' => $level - 1];
    });
}

/** The shifts a player has left today. */
function hq_shifts_left(int $userid): int
{
    global $db;
    return max(0, MCC_HQ_SHIFTS_DAY - (int)$db->value('SELECT `n` FROM `v4_gang_shifts` WHERE `userid` = ? AND `day` = ?', [$userid, date('Y-m-d')], 0));
}

/** Work on the house: $n shifts, paid for in energy. */
function hq_shift(int $gang, int $userid, int $n): array
{
    global $db;
    return gang_act($gang, $userid, 'member', function (array $g, array $people) use ($db, $gang, $userid, $n) {
        $w = hq_works($gang, true) ?? gang_refuse('There is no work on at the moment.');
        $need = (int)$w['shifts_need'] - (int)$w['shifts'];
        if ($n < 1) {
            gang_refuse('How many shifts?');
        }
        if ($need <= 0) {
            gang_refuse('The hands are done. What it needs now is goods.');
        }
        if ($n > $need) {                       // not cut down to fit: the same request twice would then count twice
            gang_refuse('It only needs ' . yg_plural($need, 'more shift', 'more shifts') . '.');
        }
        $left = hq_shifts_left($userid);
        if ($n > $left) {
            gang_refuse($left > 0 ? "You have {$left} left in you today." : 'You have done your ' . MCC_HQ_SHIFTS_DAY . ' for today. Come back tomorrow.');
        }
        if (!bar_spend($userid, 'energy', $n * MCC_HQ_SHIFT_ENERGY)) {
            gang_refuse('That takes ' . $n * MCC_HQ_SHIFT_ENERGY . ' energy, and you do not have it.');
        }
        gang_log_once($gang, gang_player_link($userid, $people[$userid]['username']) . " put in {$n} " . ($n === 1 ? 'shift' : 'shifts') . ' on the ' . MCC_HQ_ROOMS[$w['room']][0] . '.');
        $db->run('INSERT INTO `v4_gang_shifts` (`userid`, `day`, `n`) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `n` = `n` + VALUES(`n`)', [$userid, date('Y-m-d'), $n]);
        $db->exec('UPDATE `v4_gang_works` SET `shifts` = `shifts` + ? WHERE `gang` = ?', [$n, $gang]);
        gang_deed($gang, $userid, 'shift', $n);
        return ['n' => $n, 'energy' => $n * MCC_HQ_SHIFT_ENERGY, 'done' => hq_finish($gang)];
    });
}

/** Give the builders things to work with: $qty of an item. */
function hq_goods(int $gang, int $userid, int $item, int $qty): array
{
    global $db;
    return gang_act($gang, $userid, 'member', function (array $g, array $people) use ($db, $gang, $userid, $item, $qty) {
        $w = hq_works($gang, true) ?? gang_refuse('There is no work on at the moment.');
        $i = $db->row('SELECT `itmname`, `itmsellprice` FROM `items` WHERE `itmid` = ?', [$item]);
        $need = (int)$w['goods_need'] - (int)$w['goods'];
        if ($need <= 0) {
            gang_refuse('They have all they need. What it wants now is hands.');
        }
        if ($i === null || (int)$i['itmsellprice'] < 1 || $qty < 1) {
            gang_refuse('That is no use to a builder.');
        }
        $most = (int)ceil($need / (int)$i['itmsellprice']);
        if ($qty > $most) {
            gang_refuse('They could only use ' . number_format($most) . ' of those.');
        }
        if (!item_take($userid, $item, $qty)) {
            gang_refuse('You do not have that many.');
        }
        $worth = min($need, $qty * (int)$i['itmsellprice']);
        $what = ($qty > 1 ? "{$qty} x " : '') . e(gang_plain($i['itmname']));
        gang_log_once($gang, gang_player_link($userid, $people[$userid]['username']) . " gave the builders {$what}.");
        $db->exec('UPDATE `v4_gang_works` SET `goods` = `goods` + ? WHERE `gang` = ?', [$worth, $gang]);
        gang_deed($gang, $userid, 'goods', $worth);
        return ['what' => $what, 'worth' => $worth, 'done' => hq_finish($gang)];
    });
}

/** If the work has all it needs, the room goes up. Returns [room name, level] or null. Call with the gang locked. */
function hq_finish(int $gang): ?array
{
    global $db;
    $w = hq_works($gang, true);
    if ($w === null || (int)$w['shifts'] < (int)$w['shifts_need'] || (int)$w['goods'] < (int)$w['goods_need']) {
        return null;
    }
    $db->run('INSERT INTO `v4_gang_rooms` (`gang`, `room`, `level`) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `level` = VALUES(`level`)', [$gang, $w['room'], (int)$w['level']]);
    $db->exec('DELETE FROM `v4_gang_works` WHERE `gang` = ?', [$gang]);
    $GLOBALS['mcc_hq_cache'] = [];
    $name = MCC_HQ_ROOMS[$w['room']][0];
    gang_log($gang, "The {$name} is finished: level {$w['level']}. " . ucfirst(hq_gives($w['room'], (int)$w['level'])) . '.');
    house_note($gang, 'room', 0, '', (int)$w['level'], lcfirst($name));
    return [$name, (int)$w['level']];
}

/** What the player's gang's house gives them. One query, once a page, for the kinds a room can give. */
function hq_bonus(int $userid, string $kind): int
{
    global $db;
    static $of = null;
    if ($of === null) {
        foreach (MCC_HQ_ROOMS as $key => $r) {
            foreach ($r[1] as $k => $per) {
                $of[$k] = [$key, $per];
            }
        }
    }
    if (!isset($of[$kind])) {
        return 0;
    }
    if (!isset($GLOBALS['mcc_hq_cache'][$userid])) {
        beside_row('hq', $userid);
    }
    $mine = $GLOBALS['mcc_hq_cache'][$userid];
    [$room, $per] = $of[$kind];
    $level = (int)($mine[$room]['level'] ?? 0);
    if ($level > 0 && $room === 'war') {
        $gang = (int)$mine[$room]['gang'];
        $war = $GLOBALS['mcc_hq_cache']["war{$gang}"] ??= [$db->value('SELECT 1 FROM `gangwars` AS `w` LEFT JOIN `v4_wars` AS `t` ON `t`.`id` = `w`.`warID` WHERE (`w`.`warDECLARER` = ? OR `w`.`warDECLARED` = ?) AND ' . MCC_WAR_LIVE . ' LIMIT 1', [$gang, $gang])];
        $level = $war[0] === null ? 0 : $level;
    }
    return $level * $per;
}
bonus_provide('hq_bonus', 'Your gang\'s house', 'yourgang.php');
beside('hq', "`u`.`gang`, (SELECT GROUP_CONCAT(`hr`.`room`, ':', `hr`.`level`) FROM `v4_gang_rooms` AS `hr` WHERE `hr`.`gang` = `u`.`gang` AND `hr`.`level` > 0) AS `rooms`", '', function (int $id, array $r): void {
    if (!isset($GLOBALS['mcc_hq_cache'][$id])) {
        $GLOBALS['mcc_hq_cache'][$id] = [];
        foreach (array_filter(explode(',', (string)$r['rooms'])) as $one) {
            [$room, $level] = explode(':', $one);
            $GLOBALS['mcc_hq_cache'][$id][$room] = ['room' => $room, 'level' => $level, 'gang' => $r['gang']];
        }
    }
});

/* ---- what members do ---- */

/** Count something a member did for the gang this week. */
function gang_deed(int $gang, int $userid, string $stat, int $amount): void
{
    global $db;
    if ($gang > 0 && $amount > 0 && isset(MCC_GANG_DEEDS[$stat])) {
        $db->run('INSERT INTO `v4_gang_deeds` (`gang`, `week`, `userid`, `stat`, `amount`) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE `amount` = `amount` + VALUES(`amount`)', [$gang, turf_week(), $userid, $stat, $amount]);
    }
}

progress_listen(function (int $userid, string $stat, int $added): void {
    global $db, $ir;
    if (isset(MCC_GANG_DEEDS[$stat])) {
        gang_deed((int)(isset($ir['userid']) && (int)$ir['userid'] === $userid ? $ir['gang'] : $db->value('SELECT `gang` FROM `users` WHERE `userid` = ?', [$userid], 0)), $userid, $stat, $added);
    }
});

/** Points for this much of one thing. */
function gang_points(string $stat, int $amount): int
{
    [$per, $cap] = MCC_GANG_DEEDS[$stat] ?? [1, 0];
    return (int)min($cap, floor(round($amount / $per, 4)));
}

/**
 * The board for a week: player => ['points', 'did' => [counter => how much, best first]], most points first.
 * $all takes in every gang: gang => player => the same.
 */
function gang_board(int $gang, ?string $week = null, bool $all = false): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT `gang`, `userid`, `stat`, `amount` FROM `v4_gang_deeds` WHERE `week` = ?' . ($all ? '' : ' AND `gang` = ?'), $all ? [$week ?? turf_week()] : [$week ?? turf_week(), $gang]) as $d) {
        $out[(int)$d['gang']][(int)$d['userid']]['did'][$d['stat']] = (int)$d['amount'];
    }
    foreach ($out as $g => $people) {
        foreach ($people as $id => $p) {
            $points = [];
            foreach ($p['did'] as $stat => $n) {
                $points[$stat] = gang_points($stat, $n);
            }
            uksort($p['did'], fn (string $a, string $b): int => $points[$b] <=> $points[$a]);
            $people[$id] = ['points' => min(MCC_GANG_WEEK_CAP, array_sum($points)), 'did' => $p['did']];
        }
        uasort($people, fn (array $a, array $b): int => $b['points'] <=> $a['points']);
        $out[$g] = $people;
    }
    return $all ? $out : ($out[$gang] ?? []);
}

function gang_week_points(int $gang, ?string $week = null): int
{
    return array_sum(array_column(gang_board($gang, $week), 'points'));
}

/** [level, points into it, points it takes] for a gang's points in all. */
function gang_level(int $xp): array
{
    $level = 1;
    while ($level < MCC_GANG_LEVEL_MAX && $xp >= MCC_GANG_LEVEL_STEP * $level * ($level + 1)) {
        $level++;
    }
    $from = MCC_GANG_LEVEL_STEP * $level * ($level - 1);
    return [$level, $xp - $from, MCC_GANG_LEVEL_STEP * 2 * $level];
}

/* ---- the week ---- */

/**
 * Bring the gang's week up to date: when a new one has begun, bank the points of the last and pay a goal that was met.
 * Called when somebody opens the gang's page; the gang's row is locked, so it is done once. Returns true if it did anything.
 */
function gang_week_turn(array $g): bool
{
    global $db;
    $gang = (int)$g['gangID'];
    $now = turf_week();
    if (($g['week'] ?? null) === $now || ($g['week'] ?? null) === '' && $db->exec("UPDATE `v4_gang` SET `week` = ? WHERE `gang` = ? AND `week` = ''", [$now, $gang]) >= 0) {
        return false;                                       // nothing to do, or a gang with no week behind it yet
    }
    return $db->transaction(function () use ($db, $gang, $now): bool {
        if ($db->value('SELECT `gangID` FROM `gangs` WHERE `gangID` = ? FOR UPDATE', [$gang]) === null) {
            return false;
        }
        $db->run('INSERT INTO `v4_gang` (`gang`) VALUES (?) ON DUPLICATE KEY UPDATE `gang` = `gang`', [$gang]);
        $was = (string)$db->value('SELECT `week` FROM `v4_gang` WHERE `gang` = ? FOR UPDATE', [$gang], '');
        if ($was === $now) {
            return false;
        }
        if ($was !== '') {
            gang_goal_pay($gang, $was);
            $db->exec('UPDATE `v4_gang` SET `xp` = `xp` + ? WHERE `gang` = ?', [gang_week_points($gang, $was), $gang]);
        }
        $db->exec('UPDATE `v4_gang` SET `week` = ? WHERE `gang` = ?', [$now, $gang]);
        house_roll($gang);                                   // the black book keeps what the week's board forgets (GangHouse.php)
        return true;
    });
}

/**
 * This week's goal: ['stat', 'target', 'have', 'money', 'paid', 'text']. Worked out once a week from what the members did in
 * the weeks before (a tenth more than their average, and never less than a fair amount for each member who took part), and paid into
 * the vault the moment somebody looks and it has been met. $g is from gang_get() and $board is gang_board(), for this week.
 */
function gang_goal(array $g, int $members, array $board): array
{
    global $db;
    $gang = (int)$g['gangID'];
    $week = turf_week();
    $goal = ['stat' => $g['stat'] ?? null, 'target' => (int)($g['target'] ?? 0), 'money' => (int)($g['money'] ?? 0), 'paid' => (int)($g['paid'] ?? 0)];
    if ($goal['stat'] === null) {
        $past = [];
        foreach ($db->all('SELECT `stat`, AVG(`n`) AS `n` FROM (SELECT `stat`, `week`, SUM(`amount`) AS `n` FROM `v4_gang_deeds` WHERE `gang` = ? AND `week` < ? GROUP BY `stat`, `week`) AS `w` GROUP BY `stat`', [$gang, $week]) as $r) {
            $past[$r['stat']] = (float)$r['n'];
        }
        $known = array_values(array_filter(array_keys(MCC_GANG_GOALS), fn (string $s): bool => $s !== 'daily' && ($past[$s] ?? 0) > 0)) ?: ['crimes', 'missions'];
        $stat = $known[crc32("{$gang}/{$week}") % count($known)];
        $heads = max(1, min(20, $members, gang_heads($gang)));
        $goal = ['stat' => $stat, 'target' => (int)max(ceil(MCC_GANG_GOALS[$stat][0] * $heads), ceil(1.1 * ($past[$stat] ?? 0))), 'money' => MCC_GANG_GOAL_PAY * $heads, 'paid' => 0];
        $db->run('INSERT IGNORE INTO `v4_gang_goals` (`gang`, `week`, `stat`, `target`, `money`) VALUES (?, ?, ?, ?, ?)', [$gang, $week, $goal['stat'], $goal['target'], $goal['money']]);
    }
    $goal['have'] = array_sum(array_map(fn (array $b): int => $b['did'][$goal['stat']] ?? 0, $board));
    if ($goal['paid'] === 0 && $goal['have'] >= $goal['target']) {
        $db->transaction(fn (): bool => $db->value('SELECT `gangID` FROM `gangs` WHERE `gangID` = ? FOR UPDATE', [$gang]) !== null && gang_goal_pay($gang, $week));
        $goal['paid'] = 1;
    }
    $goal['text'] = sprintf(MCC_GANG_GOALS[$goal['stat']][1], number_format((int)$goal['target']));
    return $goal;
}

/** MCC_GANG_IDLE as a list for a query. */
function gang_idle_sql(): string
{
    return "'" . implode("', '", MCC_GANG_IDLE) . "'";
}

/** The people a new goal is for: whoever has done some work for the gang in the two weeks before, or everybody when nobody has yet. One person counts once, whatever they call themselves. */
function gang_heads(int $gang): int
{
    global $db;
    $rows = $db->all("SELECT `u`.`userid`, EXISTS (SELECT 1 FROM `v4_gang_deeds` AS `d` WHERE `d`.`gang` = `u`.`gang` AND `d`.`week` IN (?, ?) AND `d`.`userid` = `u`.`userid` AND `d`.`stat` NOT IN (" . gang_idle_sql() . ")) AS `did` FROM `users` AS `u` WHERE `u`.`gang` = ?",
        [turf_week(time() - 7 * 86400), turf_week(time() - 14 * 86400), $gang]);
    return count(array_unique(accounts_hands(array_column(array_filter($rows, fn (array $r): bool => (int)$r['did'] === 1) ?: $rows, 'userid'))));
}

/** Pay a week's goal if it was met and has not been paid. Call with the gang locked. */
function gang_goal_pay(int $gang, string $week): bool
{
    global $db;
    $o = $db->row('SELECT * FROM `v4_gang_goals` WHERE `gang` = ? AND `week` = ? AND `paid` = 0 FOR UPDATE', [$gang, $week]);
    if ($o === null || (int)$db->value('SELECT COALESCE(SUM(`amount`), 0) FROM `v4_gang_deeds` WHERE `gang` = ? AND `week` = ? AND `stat` = ?', [$gang, $week, $o['stat']], 0) < (int)$o['target']) {
        return false;
    }
    $db->exec('UPDATE `v4_gang_goals` SET `paid` = 1 WHERE `gang` = ? AND `week` = ?', [$gang, $week]);
    vault_why('goal');
    vault_give($gang, (int)$o['money']);
    $db->exec('UPDATE `v4_gang` SET `xp` = `xp` + ? WHERE `gang` = ?', [MCC_GANG_GOAL_XP, $gang]);
    gang_log($gang, 'The week&#039;s goal was met: ' . lcfirst(sprintf(MCC_GANG_GOALS[$o['stat']][1], number_format((int)$o['target']))) . '. ' . money_formatter((int)$o['money']) . ' went in the vault.');
    return true;
}
