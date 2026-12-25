<?php
declare(strict_types=1);

/**
 * LMCodes: what a resident brings to a fight: how strong they are for their level, what they carry and wear, and how they
 * go about it.
 *
 * GRADES. Three in five are plain: weaker than a player who has kept up. The others are a fair fight or a hard one. Which
 * it is follows from their number, so it never changes, and nobody below MCC_RESIDENT_GRADE_LEVEL is anything but plain. How
 * often a player exactly on resident_stat(), as well armed, beats them by trading blows (tests/v4/res2_fights_engine.php plays it):
 * plain 9 times in 10 or more, fit 7 to 8, hard about half.
 *
 * GEAR. Out of the shops, from a tenth of what somebody of their level could afford to all of it. What they put on in place of
 * something worse is paid for as far as their pocket goes, which is money out of the game: nothing they wear is ever handed on,
 * dropped or sold. What a player has sold them (resident_buys) they wear if it is better.
 *
 * ORDERS. A temper is also a set of standing orders (FightOrders.php), for when a player starts on them.
 */
const MCC_RESIDENT_GRADES = [              // how many in a hundred; and strength, agility and guard, in percent of resident_stat()
    'plain' => [60, 65, 88],
    'fit' => [27, 90, 100],
    'hard' => [13, 100, 106],
];
const MCC_RESIDENT_GRADE_LEVEL = 8;
const MCC_RESIDENT_GEAR = [10, 100];       // percent of resident_gear_budget() that a thing of theirs may have cost
const MCC_RESIDENT_GEAR_POOR = 35;         // with less than this in their hands they go and get something better
const MCC_RESIDENT_SECOND = [15, 3];       // a second weapon from this level, for one in so many
const MCC_RESIDENT_LEAN = [                // the type of weapon a trade leans to: 3 is blades and clubs, 4 is firearms
    'docks' => 3, 'bar' => 3, 'grease' => 3, 'boxer' => 3, 'butcher' => 3, 'tailor' => 3, 'cab' => 4, 'watch' => 4, 'broker' => 4, 'cards' => 4, 'fence' => 4, 'pawn' => 4,
];
const MCC_RESIDENT_GEAR_STEP = [300, 40];  // those who were here before there were grades: every so many seconds, so many of them

/** plain, fit or hard. */
function resident_grade(int $id, int $level): string
{
    if ($level < MCC_RESIDENT_GRADE_LEVEL) {
        return 'plain';
    }
    $n = crc32("grade{$id}") % 100;
    foreach (MCC_RESIDENT_GRADES as $grade => [$share]) {
        if (($n -= $share) < 0) {
            break;
        }
    }
    return $grade;
}

/** The most strength, agility or guard this one trains to at this level. */
function resident_stat_most(int $id, int $level): float
{
    return resident_stat($level) * MCC_RESIDENT_GRADES[resident_grade($id, $level)][2] / 100;
}

/** Strength, agility and guard for somebody of this grade. What their temper likes best is better, but not above the top of the grade. */
function resident_stats(string $grade, int $level, string $likes): array
{
    [, $from, $to] = MCC_RESIDENT_GRADES[$grade];
    $out = [];
    foreach (['strength', 'agility', 'guard'] as $s) {
        $out[$s] = round(resident_stat($level) * min($to, random_int($from, $to) * ($likes === $s ? 1.15 : 1)) / 100, 4);
    }
    return $out;
}

/** What somebody of this level could spend on one weapon or one coat. */
function resident_gear_budget(int $level): int
{
    return 300 + 22 * $level ** 3;
}

/** Everything a shop has to fight in or with, the cheapest first: item => its row. Read once. */
function resident_gear_list(): array
{
    global $db;
    static $all = null;
    return $all ??= array_column($db->all('SELECT `itmid`, `itmtype`, `weapon`, `armor`, `itmbuyprice` FROM `items` WHERE `itmbuyable` = 1 AND `itmbuyprice` > 0 AND (`weapon` > 0 OR `armor` > 0) ORDER BY `itmbuyprice`, `itmid`'), null, 'itmid');
}

/** A weapon or some armour ('armor') for somebody of this level and trade: mostly from the better half of what suits them. $not: what they have already. 0 when the shops have none at all. */
function resident_gear_pick(string $what, int $level, string $trade, int $not = 0): int
{
    // a dustbin lid is a coat that hits people: not somebody's one weapon
    $all = array_filter(resident_gear_list(), fn (array $i): bool => (int)$i[$what] > 0 && ($what === 'armor' || (int)$i['armor'] === 0) && (int)$i['itmid'] !== $not);
    $most = resident_gear_budget($level);
    $fits = array_values(array_filter($all, fn (array $i): bool => (int)$i['itmbuyprice'] * 100 >= $most * MCC_RESIDENT_GEAR[0] && (int)$i['itmbuyprice'] * 100 <= $most * MCC_RESIDENT_GEAR[1]));
    if (!$fits) {
        return (int)(array_key_first($all) ?? 0);
    }
    $odds = [];
    foreach ($fits as $n => $i) {
        $odds[$n] = ($n >= intdiv(count($fits), 2) ? 2 : 1) * ($what === 'weapon' && (int)$i['itmtype'] === (MCC_RESIDENT_LEAN[$trade] ?? 0) ? 2 : 1);
    }
    $n = random_int(1, array_sum($odds));
    foreach ($odds as $at => $o) {
        if (($n -= $o) <= 0) {
            break;
        }
    }
    return (int)$fits[$at]['itmid'];
}

/** Whether this one carries a second weapon. */
function resident_second(int $id, int $level): bool
{
    return $level >= MCC_RESIDENT_SECOND[0] && crc32("second{$id}") % MCC_RESIDENT_SECOND[1] === 0;
}

/** What a thing costs new, or near enough: nothing, if there is no such thing. */
function resident_gear_worth(int $item): int
{
    global $db;
    static $known = [];
    if ($item <= 0) {
        return 0;
    }
    return $known[$item] ??= (int)(resident_gear_list()[$item]['itmbuyprice'] ?? $db->value('SELECT IF(`itmbuyprice` > 0, `itmbuyprice`, FLOOR(`itmsellprice` * ? / 100)) FROM `items` WHERE `itmid` = ?', [MCC_RESIDENT_UNSOLD, $item], 0));
}

/** What is missing on them, or poor for their level: [column => weapon or armor]. $poor: 0 for only what is missing. $u: their row in `users`. */
function resident_gear_wants(array $u, int $poor = MCC_RESIDENT_GEAR_POOR): array
{
    $out = [];
    [$id, $level] = [(int)$u['userid'], (int)$u['level']];
    foreach (['equip_primary' => 'weapon', 'equip_armor' => 'armor', 'equip_secondary' => 'weapon'] as $slot => $what) {
        if ($slot === 'equip_secondary' && !resident_second($id, $level)) {
            continue;
        }
        $has = resident_gear_worth((int)$u[$slot]);
        if ($has === 0 || $has * 100 < resident_gear_budget($level) * $poor) {
            $out[$slot] = $what;
        }
    }
    return $out;
}

/** Get one thing better than what they have, if that is poor for their level. They pay what it costs or half of what is in their pocket, whichever is less. */
function resident_rearm(array $r, array $u): bool
{
    global $db;
    foreach (resident_gear_wants($u) as $slot => $what) {
        $has = (int)$u[$slot];
        $item = resident_gear_pick($what, (int)$u['level'], (string)$r['trade'], $has);
        $price = resident_gear_worth($item);
        if ($price <= resident_gear_worth($has)) {
            continue;                       // nothing better on the shelf today
        }
        if (!resident_pay((int)$u['userid'], -min($price, intdiv((int)$u['money'], 2)), 'gear')) {
            return false;
        }
        $db->exec("UPDATE `users` SET `{$slot}` = ? WHERE `userid` = ?", [$item, (int)$u['userid']]);
        return true;
    }
    return false;
}

/** Something a player has just sold them: they put it on, if it is better than what they have and no grander than their level. It is in their bag. */
function resident_wears(array $u, int $item): bool
{
    global $db;
    $i = fight_items([$item])[$item] ?? null;
    if ($i === null || ((int)$i['weapon'] <= 0 && (int)$i['armor'] <= 0) || resident_gear_worth($item) > resident_gear_budget((int)$u['level'])) {
        return false;
    }
    [$slot, $what] = (int)$i['armor'] > 0 ? ['equip_armor', 'armor'] : ['equip_primary', 'weapon'];
    $has = (int)$u[$slot];
    if ((int)$i[$what] <= (int)(fight_items([$has])[$has][$what] ?? 0) || !item_take((int)$u['userid'], $item, 1)) {
        return false;
    }
    $db->exec("UPDATE `users` SET `{$slot}` = ? WHERE `userid` = ?", [$item, (int)$u['userid']]);
    return true;
}

/** How a resident fights when a player starts on them, as orders_of() has it for a player: it is in their temper. */
function resident_orders(int $id): ?array
{
    global $db;
    return resident_words()['tempers'][(string)$db->value('SELECT `temper` FROM `v4_residents` WHERE `userid` = ?', [$id], '')][5] ?? null;
}

/**
 * Those who came before there were grades: some of them at a time, each made as strong as their grade begins, and given what they lack.
 * Nobody is made weaker. $m['gear'] is how far it has got, and -1 when it is over.
 */
function resident_gear_step(array &$m): void
{
    global $db;
    $at = (int)($m['gear'] ?? 0);
    if ($at < 0) {
        return;
    }
    $rows = $db->all('SELECT `r`.`userid`, `r`.`trade`, `r`.`temper`, `u`.`level`, `u`.`equip_primary`, `u`.`equip_secondary`, `u`.`equip_armor` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid`
        WHERE `r`.`userid` > ? AND `r`.`state` <> 2 ORDER BY `r`.`userid` LIMIT ' . MCC_RESIDENT_GEAR_STEP[1], [$at]);
    $db->transaction(function () use ($db, $rows): void {
        foreach ($rows as $u) {
            [$id, $level] = [(int)$u['userid'], (int)$u['level']];
            $grade = resident_grade($id, $level);
            if ($grade !== 'plain') {
                $s = resident_stats($grade, $level, resident_words()['tempers'][$u['temper']][2] ?? '');
                $db->exec('UPDATE `userstats` SET `strength` = GREATEST(`strength`, ?), `agility` = GREATEST(`agility`, ?), `guard` = GREATEST(`guard`, ?) WHERE `userid` = ?', [...array_values($s), $id]);
            }
            foreach (resident_gear_wants($u, 0) as $slot => $what) {
                $db->exec("UPDATE `users` SET `{$slot}` = ? WHERE `userid` = ?", [resident_gear_pick($what, $level, (string)$u['trade'], $slot === 'equip_secondary' ? (int)$u['equip_primary'] : 0), $id]);
            }
        }
    });
    $m['gear'] = count($rows) < MCC_RESIDENT_GEAR_STEP[1] ? -1 : (int)end($rows)['userid'];
}

resident_does('gear', 1, fn (array $r, array $u, array $marks): bool => resident_rearm($r, $u), 'Trying on a coat');
resident_house_step('gear', MCC_RESIDENT_GEAR_STEP[0], resident_gear_step(...));
