<?php
declare(strict_types=1);

/**
 * LMCodes: inside a big gang of residents (Underworld.php): how firmly the boss sits, who comes after, who grumbles and who talks. And the cells, where some of them go on with it.
 *
 *   The grip      0 to 100. Wars, raids, trials, plans, a word broken, rent that is late and a face everybody has seen for too long move it (uw_grip()); each time says why.
 *   Losing it     A boss who feels it go buys a round out of the kitty, shows somebody the door, looks for traitors, names an heir (and offends whoever is not it). Which of these, and how soon, is their temper.
 *   How it ends   A vote by the gang's own rules (resident_gang_vote()), a morning when nobody votes (uw_coup()), a walk-out with a part of the kitty (uw_split()), or they get up for the heir.
 *   Ears          v4_uw_ears: residents who tell a detective or another gang what they hear, for a grudge, for a shorter time in a cell, or for money. Every telling is worth something and makes it likelier that they are found.
 *   The cells     v4_uw_wings: three landings, and residents who are really inside. Whoever runs one goes on running it by post for a day or two after they are let out.
 *
 * WHO IS LEFT ALONE. Everything that costs anybody anything asks uw_free() for the gang and uw_house_touch() for the people, before and again under the locks: with a player in the gang, on its doorstep or
 * behind its president nothing in here moves a chair, a coin or a person. Players in a cell are not counted, named, charged or sorted.
 *
 * MONEY. A round goes the way of the rent, and nobody is paid it. What an ear is paid comes out of a kitty into a pocket, what a landing charges out of pockets into a pocket or a kitty, and what walks out goes into the tin of those who walk.
 *
 * WHAT IS KEPT. grip, boss and heir in v4_uw_gangs, and under 'house' in its `st`: reign (since when this boss, by the clock the turns go by), was (the one before), day (last look), form, rounds, thrown, hunt, bought, blow (the last time of each), named (why the heir),
 * sore [id => [why, when]], talk [id => [why, last told]], heard [what => when], log [[when, by how much, why], ...].
 *
 * Locks: users by number, gangs by number, v4_resident_gangs, v4_uw_gangs, then the rest. Coming out of a turn: at most one thing in it, some ten to twenty short queries when there is one, and none or two when there is not.
 */
const MCC_UW_HOUSE_DAY = 20 * 3600;        // from one look at how things stand to the next
const MCC_UW_HOUSE_REST = [                // days before the same again
    'rounds' => 4, 'thrown' => 9, 'hunt' => 7, 'bought' => 8, 'blow' => 12];
const MCC_UW_HOUSE_NEW = 6;                // days a new boss is left in peace, and is left without an heir
const MCC_UW_HOUSE_OLD = 25;               // days after which people have heard all the stories
const MCC_UW_HOUSE_CROWD = 60;             // members from which a president cannot know them all: for every five more it is harder to keep hold of them, so that nobody grows for ever
const MCC_UW_HOUSE_SORE = 5;               // who is remembered as grumbling
const MCC_UW_HOUSE_LEAST = [8, 4];         // people it takes for a walk-out, and that have to be left after one
/** temper => how likely, in a hundred, in one turn, once there is reason: a round, somebody thrown out, a hunt for traitors, buying an ear elsewhere, getting up for the heir. */
const MCC_UW_HOUSE_WAYS = [
    'hot' => ['rounds' => 5, 'thrown' => 10, 'hunt' => 4, 'bought' => 1, 'down' => 1], 'cold' => ['rounds' => 3, 'thrown' => 6, 'hunt' => 6, 'bought' => 4, 'down' => 2],
    'sly' => ['rounds' => 6, 'thrown' => 3, 'hunt' => 6, 'bought' => 7, 'down' => 3], 'proud' => ['rounds' => 9, 'thrown' => 6, 'hunt' => 2, 'bought' => 1, 'down' => 1],
    'kind' => ['rounds' => 12, 'thrown' => 1, 'hunt' => 1, 'bought' => 1, 'down' => 7], 'nervy' => ['rounds' => 6, 'thrown' => 3, 'hunt' => 11, 'bought' => 3, 'down' => 7]];
const MCC_UW_EARS = [2, 16];               // at once: in one gang, and in all of them
const MCC_UW_EAR_DAYS = [18, 34];          // before they have had enough of it
const MCC_UW_EAR_EVERY = 40 * 3600;        // from one telling to the next, at least
const MCC_UW_WINGS = [1 => 'the Chapel Landing', 2 => 'the Laundry', 3 => 'Cold Row'];
const MCC_UW_WING_EVERY = 2 * 3600;
const MCC_UW_WING_TELL = 14 * 3600;         // the city hears of the cells no more often than this
const MCC_UW_WING_TAX = [20 * 3600, 40, 6];         // how often, one part in so many of what one of their level carries, and from how many at most

/** The time the turn goes by, or the clock's. */
function uw_house_now(?int $set = null): int
{
    if ($set !== null) {
        $GLOBALS['mcc_uw_house_now'] = $set;
    }
    return $GLOBALS['mcc_uw_house_now'] ?? time();
}

/** Do something by another clock than the one on the wall. */
function uw_house_at(int $now, callable $do): mixed
{
    $was = $GLOBALS['mcc_uw_house_now'] ?? null;
    $GLOBALS['mcc_uw_house_now'] = $now;
    try {
        return $do();
    } finally {
        $GLOBALS['mcc_uw_house_now'] = $was;
    }
}

/** One of the lines for something that has just happened. They go round, so that the same one is not heard again until all the others have been: how far each has got is in v4_uw_marks, and what only the secret book hears is counted by itself. */
function uw_house_line(string $key, array $with = [], bool $aloud = true): string
{
    global $db;
    static $bank = null;
    $bank ??= require dirname(__DIR__) . '/underworld/house.php';
    $n = uw_unpack((string)$db->value("SELECT `st` FROM `v4_uw_marks` WHERE `key` = 'house_said'", [], ''));
    $said = $key . ($aloud ? '' : '~');
    $at = ($n[$said] ?? random_int(0, 99)) + 1;
    $db->run("INSERT INTO `v4_uw_marks` (`key`, `next`, `st`) VALUES ('house_said', 0, ?) ON DUPLICATE KEY UPDATE `st` = VALUES(`st`)", [uw_pack([$said => $at] + $n)]);
    return strtr($bank[$key][$at % count($bank[$key])], array_combine(array_map(fn (string $k): string => "{{$k}}", array_keys($with)), array_map(strval(...), $with)));
}

/* ---- what is kept ---- */

/** Change some of what is kept of the inside of a gang, under its lock. $to: key => what, null takes it out; or fn (array $h, array $row): array, all of it. $cols: grip, boss, heir with it. */
function uw_house_keep(int $gang, array|callable $to, array $cols = []): void
{
    global $db;
    $db->transaction(function () use ($db, $gang, $to, $cols): void {
        $row = $db->row('SELECT `grip`, `boss`, `heir`, `st` FROM `v4_uw_gangs` WHERE `gang` = ? FOR UPDATE', [$gang]);
        if ($row === null) {
            return;
        }
        $st = uw_unpack($row['st']);
        $h = $st['house'] ?? [];
        $st['house'] = array_filter(is_callable($to) ? $to($h, $row) : $to + $h, fn (mixed $v): bool => $v !== null && $v !== []);
        uw_gang_set($gang, $cols + ['st' => $st]);
    });
}

/** Remember that somebody is grumbling, and why: passed, thrown, accused, lost, robbed, waits. The last few of them. */
function uw_house_sore(int $gang, int $who, string $why): void
{
    uw_house_keep($gang, function (array $h) use ($who, $why): array {
        $sore = $h['sore'] ?? [];
        unset($sore[$who]);
        $sore[$who] = [$why, uw_house_now()];
        return ['sore' => array_slice($sore, -MCC_UW_HOUSE_SORE, null, true)] + $h;
    });
}

/** The grip of the boss goes up or down by so much, and is written down with why. The new grip; 0 for a gang that is not in it. */
function uw_grip(int $gang, int $by, string $why): int
{
    global $db;
    uw_house_keep($gang, function (array $h, array $row) use ($db, $gang, $by, $why): array {
        $to = max(0, min(100, (int)$row['grip'] + $by));
        if ($to !== (int)$row['grip']) {
            uw_gang_set($gang, ['grip' => $to]);
            $h['log'] = array_slice([...($h['log'] ?? []), [uw_house_now(), $to - (int)$row['grip'], substr($why, 0, 120)]], -12);
        }
        return $h;
    });
    return (int)$db->value('SELECT `grip` FROM `v4_uw_gangs` WHERE `gang` = ?', [$gang], 0);
}

/** Somebody new has the chair, and starts with this much of a grip. $why: how they came by it. $sore: who minds, id => why. What people have said and to whom goes on. */
function uw_house_reign(int $gang, int $boss, int $grip, string $why, array $sore = []): void
{
    $now = uw_house_now();
    uw_house_keep($gang, fn (array $h, array $row): array => ['reign' => $now, 'day' => $now, 'sore' => array_map(fn (string $w): array => [$w, $now], $sore), 'log' => array_slice([...($h['log'] ?? []), [$now, 0, $why]], -12)]
        + array_intersect_key($h, array_flip(['talk', 'form', 'bought', 'blow'])) + ['was' => (int)$row['boss']], ['grip' => $grip, 'boss' => $boss, 'heir' => 0]);
}

/** Why these residents are to be left as they are, or null: a player counts on one, stands behind one, or is on one in the street. $lock: under the locks. */
function uw_house_touch(array $ids, bool $lock = false): ?string
{
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
    return match (true) {
        !$ids => 'There is nobody there.',
        count(uw_unasked($ids)) !== count($ids) => 'A player is counting on one of them: a post, a room or a job that is open.',
        (bool)string_backed($ids, $lock) => 'A player stands behind one of them.',
        (bool)string_busy($ids) => 'One of them is on a train, or in the middle of a fight. Wait for that to be over.',
        default => null,
    };
}

/** A vote and a walk-out are talked about, and that is worth votes: not while one of these is on a ballot against a player, or somebody a player stands behind. Why not, or null. */
function uw_house_stands(array $ids): ?string
{
    return god_stands_against($ids) ? 'One of them is standing for the Hall against a player, or against somebody a player stands behind. After the count.' : null;
}

/** The people under a boss, by number, as a vote sees them. The heaviest first. */
function uw_house_people(array $g): array
{
    $all = array_filter(array_column(resident_gang_people($g['gang']), null, 'id'), fn (array $p): bool => $p['id'] !== $g['boss']);
    uasort($all, fn (array $a, array $b): int => [$b['weight'], $a['id']] <=> [$a['weight'], $b['id']]);
    return $all;
}

/* ---- who comes after ---- */

/** Whoever the boss has named, if they are still there: ['id', 'name' (plain), 'level', 'how' family, able or safe]. */
function uw_heir(int $gang): ?array
{
    global $db;
    $r = $db->row('SELECT `u`.`userid`, `u`.`username`, `u`.`level`, `w`.`st` FROM `v4_uw_gangs` AS `w` INNER JOIN `users` AS `u` ON `u`.`userid` = `w`.`heir` AND `u`.`gang` = `w`.`gang` AND `u`.`user_level` = 0 WHERE `w`.`gang` = ? AND `w`.`heir` > 0', [$gang]);
    return $r === null ? null : ['id' => (int)$r['userid'], 'name' => resident_plain((string)$r['username']), 'level' => (int)$r['level'], 'how' => (string)(uw_unpack($r['st'])['house']['named'] ?? 'able')];
}

/**
 * The boss says who comes after: one of the family (a surname, or a great house), whoever is most able, or somebody nobody could be afraid of. Whoever ought to have been it does not forget. Where no player is in the gang
 * the heir has the vice-president's chair as well. Why not, or null.
 */
function uw_house_name(array $g): ?string
{
    global $db;
    $all = array_diff_key(uw_house_people($g), [$g['st']['house']['was'] ?? 0 => 1]);          // nobody hands it back
    if (count($all) < 3) {
        return 'There are not enough of them for anybody to come after.';
    }
    $house = great_backs($g['boss'], array_keys($all));
    $last = resident_surname($g['boss_name']);
    $kin = array_filter($all, fn (array $p): bool => $p['last'] === $last || ($house[$p['id']] ?? 0) === 3);
    $best = reset($all);
    $how = match ($g['temper']) {
        'proud', 'kind' => $kin ? 'family' : 'able',
        'nervy' => 'safe',
        'hot' => $kin && random_int(0, 1) === 1 ? 'family' : 'able',
        default => 'able',
    };
    $who = match ($how) { 'family' => reset($kin), 'safe' => array_values($all)[intdiv(count($all) * 2, 3)], default => $best };
    if ($who['id'] === $best['id']) {
        $how = $how === 'safe' ? 'able' : $how;
    }
    uw_house_keep($g['gang'], ['named' => $how], ['heir' => $who['id']]);
    if ($who['id'] !== $best['id']) {
        uw_house_sore($g['gang'], $best['id'], 'passed');
    }
    uw_grip($g['gang'], ['family' => $who['id'] === $best['id'] ? 3 : -3, 'able' => 4, 'safe' => -4][$how], ['family' => 'named one of the family', 'able' => 'named the one everybody expected', 'safe' => 'named somebody nobody is afraid of'][$how]);
    if (uw_free([$g['gang']]) === null) {
        try {
            $db->transaction(function () use ($db, $g, $who): void {
                $rows = gang_lock('SELECT `userid`, `gang` FROM `users` WHERE `userid` IN (%s) ORDER BY `userid` FOR UPDATE', 'userid', [$who['id']]);
                $db->value('SELECT 1 FROM `gangs` WHERE `gangID` = ? FOR UPDATE', [$g['gang']]);
                if ((int)($rows[$who['id']]['gang'] ?? 0) !== $g['gang'] || uw_free([$g['gang']], true) !== null) {
                    string_no('Something has changed.');
                }
                $db->exec('UPDATE `gangs` SET `gangVICEPRES` = ? WHERE `gangID` = ? AND `gangPRESIDENT` = ?', [$who['id'], $g['gang'], $g['boss']]);
            });
        } catch (DomainException) {
            // the word was given, and that is all it is
        }
    }
    uw_note('heir', uw_house_line("heir_{$how}", ['boss' => $g['boss_name'], 'who' => resident_plain($who['name']), 'gang' => $g['name']]), ['open' => 1, 'gang' => $g['gang'], 'city' => $g['city'], 'who' => $who['id']]);
    return null;
}

/* ---- the chair ---- */

/**
 * The chair goes to $who, whatever anybody thinks of it. $how: 'coup' (nobody was asked) or 'down' (the boss got up). The same locks as a vote, and never where a player would feel it. Null, or why not.
 */
function uw_house_seat(int $gang, int $who, string $how, string $why): ?string
{
    global $db;
    $g = uw_gang($gang);
    if ($g === null || $g['boss'] === 0) {
        return 'That gang is not one of those that think.';
    }
    if ($who === $g['boss']) {
        return 'They have the chair already.';
    }
    if (($no = uw_free([$gang]) ?? uw_house_touch([$g['boss'], $who])) !== null) {
        return $no;
    }
    $all = uw_house_people($g);
    $new = $all[$who] ?? null;
    if ($new === null) {
        return 'They are not one of that gang.';
    }
    if (count($all) < 3) {
        return 'There are not enough of them for it to matter who sits where.';
    }
    unset($all[$who]);
    [$old, $vice] = [$g['boss'], (int)array_key_first($all)];
    $out = $how === 'coup' && in_array($new['temper'], ['hot', 'cold', 'proud'], true) && $g['members'] > MCC_UW_HOUSE_LEAST[1] + 1;        // or they may stay, and be looked at
    try {
        $db->transaction(function () use ($db, $gang, $g, $who, $old, $new, $vice, $how, $why, $out): void {
            $rows = gang_lock('SELECT `userid`, `username`, `gang`, `user_level` FROM `users` WHERE `userid` IN (%s) ORDER BY `userid` FOR UPDATE', 'userid', [$who, $old]);
            $row = $db->row('SELECT * FROM `gangs` WHERE `gangID` = ? FOR UPDATE', [$gang]);
            if ($row === null || (int)$row['gangPRESIDENT'] !== $old || (int)($rows[$who]['gang'] ?? 0) !== $gang || (int)$rows[$who]['user_level'] !== 0 || (int)($rows[$old]['user_level'] ?? 1) !== 0) {
                string_no('Somebody has moved. Look again.');
            }
            if (($no = uw_free([$gang], true) ?? uw_house_touch([$old, $who], true)) !== null) {
                string_no($no);
            }
            resident_gang_seat($gang, $who, $vice);
            house_note($gang, 'boss', $who, (string)$new['name'], 0, (string)$rows[$old]['username']);
            [$a, $b] = [gang_player_link($who, (string)$new['name']), gang_player_link($old, (string)$rows[$old]['username'])];
            gang_log($gang, $how === 'coup' ? "{$a} has the chair. There was no vote. {$b} was told on the stairs." : "{$b} got up, and {$a} has the chair.");
            if ($how === 'coup') {
                $db->exec('UPDATE `v4_residents` SET `rival` = IF(`userid` = ?, ?, ?) WHERE `userid` IN (?, ?) AND `rival` = 0', [$who, $old, $who, $who, $old]);
                resident_club_set($old, ['rest' => time() + 7 * 86400]);
            }
            if ($out) {
                gang_remove(['gangPRESIDENT' => $who, 'gangVICEPRES' => $vice] + $row, $old);
                $db->exec('UPDATE `v4_resident_gangs` SET `members` = GREATEST(1, `members`) - 1 WHERE `gang` = ?', [$gang]);
                resident_club_set($old, ['was' => $gang, 'paid' => 0, 'rest' => time() + MCC_CLUB_AFTER]);
            }
            uw_sway($who, $how === 'coup' ? 20 : 12);
            uw_sway($old, $how === 'coup' ? -15 : 3);
            uw_house_reign($gang, $who, $how === 'coup' ? 46 : 62, $why, $how === 'coup' && !$out ? [$old => 'lost'] : []);
            uw_house_keep($gang, ['blow' => uw_house_now()]);
        });
    } catch (DomainException $no) {
        return $no->getMessage();
    }
    uw_note($how === 'coup' ? 'coup' : 'chair', uw_house_line($how === 'coup' ? ($out ? 'coup_out' : 'coup') : 'down', ['who' => resident_plain($new['name']), 'old' => $g['boss_name'], 'gang' => $g['name']]),
        ['open' => 2, 'gang' => $gang, 'city' => $g['city'], 'who' => $who]);
    uw_note('house', "The reason {$g['boss_name']} no longer has {$g['name']}: {$why}", ['gang' => $gang, 'who' => $old]);
    uw_gangs(true);
    $how === 'coup' && uw_happened('coup', ['gang' => $gang, 'who' => $who, 'other' => 0]);
    return null;
}

/** One of them has the chair in the morning, and nobody was asked. $why is for the book. Null when it is done, or why not. */
function uw_coup(int $gang, int $who, string $why): ?string
{
    return uw_house_seat($gang, $who, 'coup', $why);
}

/** Whoever has more to say than the boss asks the gang, by the gang's own rules, and whatever comes of it comes of it. Null when it came to a vote. */
function uw_house_vote(array $g, int $who, string $why): ?string
{
    global $db;
    [$gang, $old] = [$g['gang'], $g['boss']];
    if (($no = uw_free([$gang]) ?? uw_house_touch([$old, $who]) ?? uw_house_stands([$old, $who])) !== null) {
        return $no;
    }
    $x = $db->row('SELECT `x`.*, `g`.`gangPRESIDENT`, `g`.`gangRESPECT`, `g`.`gangNAME` FROM `v4_resident_gangs` AS `x` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang` WHERE `x`.`gang` = ?', [$gang]);
    [$r, $u] = [$db->row('SELECT * FROM `v4_residents` WHERE `userid` = ? AND `state` = 1', [$who]), $db->row('SELECT * FROM `users` WHERE `userid` = ?', [$who])];
    if ($x === null || $r === null || $u === null || (int)$u['gang'] !== $gang || (int)$x['gangPRESIDENT'] !== $old) {
        return 'Somebody has moved. Look again.';
    }
    try {
        $db->transaction(function () use ($db, $gang, $old, $who, $x, $r, $u): void {
            $go = [];
            resident_gang_vote($r, $u, $x, function (array $ids) use (&$go): array { return $go = uw_house_may_go($ids); }) || string_no('They counted heads first, and thought better of it.');
            $went = $go ? array_map('intval', array_column($db->all('SELECT `userid` FROM `users` WHERE `userid` IN (' . implode(', ', $go) . ') AND `gang` <> ?', [$gang]), 'userid')) : [];
            if (($no = uw_free([$gang], true) ?? uw_house_touch([$old, $who, ...$went], true) ?? uw_house_stands([$old, $who])) !== null) {
                string_no($no);
            }
        });
    } catch (DomainException $no) {
        return $no->getMessage();
    } catch (RuntimeException $e) {
        if (!uw_house_nameless($e)) {
            throw $e;
        }
        return 'They could not agree on what to call the new one.';
    }
    $now = (int)$db->value('SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` = ?', [$gang], 0);
    $went = (int)$db->value('SELECT `gang` FROM `users` WHERE `userid` = ?', [$who], 0);
    $name = resident_plain((string)$u['username']);
    if ($now === $who) {
        uw_house_reign($gang, $who, 54, $why, [$old => 'lost']);
        uw_note('house', "{$name} asked {$g['name']} for the chair and was given it: {$why}", ['gang' => $gang, 'who' => $who]);
    } else {
        uw_grip($gang, $went === $gang ? 12 : 7, "{$name} wanted the chair and was told no");
        $went === $gang && uw_house_sore($gang, $who, 'lost');
        uw_note('house', "{$name} asked {$g['name']} for the chair and was told no: {$why}", ['gang' => $gang, 'who' => $who]);
    }
    uw_house_keep($gang, ['blow' => uw_house_now()]);
    uw_gangs(true);
    if ($now === $who) {
        uw_happened('coup', ['gang' => $gang, 'who' => $who, 'other' => 0]);
    } elseif ($went > 0 && $went !== $gang) {
        uw_house_parted($gang, $went, $who);
    }
    return null;
}

/** Whether it was only that no name could be found for a gang (resident_gang_walk()), and not somebody holding a row. */
function uw_house_nameless(RuntimeException $e): bool
{
    return str_contains($e->getMessage(), 'no name for a gang');
}

/** What is left to see to when some have gone and begun another: the two do not think well of each other. */
function uw_house_parted(int $gang, int $new, int $who): void
{
    global $db;
    $left = array_map('intval', array_column($db->all('SELECT `userid` FROM `users` WHERE `gang` = ?', [$new]), 'userid'));
    $heir = (int)$db->value('SELECT `heir` FROM `v4_uw_gangs` WHERE `gang` = ?', [$gang], 0);
    uw_house_keep($gang, fn (array $h): array => ['sore' => array_diff_key($h['sore'] ?? [], array_flip($left)), 'blow' => uw_house_now()] + $h, in_array($heir, $left, true) ? ['heir' => 0] : []);
    foreach ($left ? $db->all('SELECT `userid` FROM `v4_uw_ears` WHERE `userid` IN (' . implode(', ', $left) . ')') : [] as $e) {
        uw_ear_lose((int)$e['userid'], 'left');
    }
    function_exists('uw_trust') && uw_trust($gang, $new, -60, 'One walked out of the other');
    uw_happened('split', ['gang' => $gang, 'who' => $who, 'other' => $new]);
}

/** Which of these may walk out with somebody: nobody a player counts on or stands behind, and nobody on a train or in a fight. */
function uw_house_may_go(array $ids): array
{
    [$free, $held] = [uw_unasked($ids), string_backed($ids) + string_busy($ids)];
    return array_values(array_filter($ids, fn (int $id): bool => isset($free[$id]) && !isset($held[$id])));
}

/** Who would go with this one: family, whoever grumbles, whoever cannot stand the boss. The same people each time it is asked. At most a little under half. */
function uw_house_with(array $g, array $all, int $who): array
{
    $me = $all[$who];
    $sore = $g['st']['house']['sore'] ?? [];
    $of = great_backs($who, array_keys($all));
    $last = resident_surname($g['boss_name']);
    $go = [];
    foreach ($all as $id => $p) {
        $likes = crc32("walks/{$who}/{$id}") % 70 + ($p['last'] === $me['last'] ? 50 : 0) + ($p['temper'] === $me['temper'] ? 15 : 0) + ($p['rival'] === $g['boss'] ? 40 : 0) - ($p['rival'] === $who ? 90 : 0)
            + (isset($sore[$id]) ? 50 : 0) - ($p['last'] === $last ? 50 : 0) + 12 * ($of[$id] ?? 0) + intdiv(50 - $g['grip'], 3);
        if ($id !== $who && $id !== $g['heir'] && $likes > 48) {
            $go[$id] = $likes;
        }
    }
    arsort($go);
    $go = array_slice(array_keys($go), 0, min(MCC_CLUB_WALK, max(0, intdiv(count($all) * 45, 100) - 1)));
    return uw_house_may_go($go);
}

/**
 * $who walks out with whoever would come, and opens another gang (resident_gang_walk(), by its price and its rules). They take their part of the kitty along, as many heads as they are, and no more than a gang costs.
 * Not in the middle of a war. Null when they have gone, or why not.
 */
function uw_split(int $gang, int $who, string $why): ?string
{
    global $db;
    $g = uw_gang($gang);
    if ($g === null || $g['boss'] === 0) {
        return 'That gang is not one of those that think.';
    }
    if ($who === $g['boss']) {
        return 'They have the chair. It is the others who walk out.';
    }
    if (($no = uw_free([$gang]) ?? uw_house_touch([$who]) ?? uw_house_stands([$who])) !== null) {
        return $no;
    }
    if (gang_close_gangs($gang) || resident_gang_night($gang)) {
        return 'They have a fight on. Nobody walks out in the middle of one.';
    }
    $all = uw_house_people($g);
    if (!isset($all[$who])) {
        return 'They are not one of that gang.';
    }
    if (count($all) + 1 < MCC_UW_HOUSE_LEAST[0]) {
        return 'There are not enough of them to make two gangs.';
    }
    $with = uw_house_with($g, $all, $who);
    if (!$with) {
        return 'Nobody would go with them.';
    }
    $u = $db->row('SELECT * FROM `users` WHERE `userid` = ?', [$who]);
    $r = $db->row('SELECT * FROM `v4_residents` WHERE `userid` = ? AND `state` = 1', [$who]);
    if ($u === null || $r === null) {
        return 'They have left the city.';
    }
    try {
        $new = $db->transaction(function () use ($db, $gang, $g, $who, $with, $u, $r): int {
            gang_lock('SELECT `userid` FROM `users` WHERE `userid` IN (%s) ORDER BY `userid` FOR UPDATE', 'userid', [$who, ...$with]);
            $db->value('SELECT 1 FROM `gangs` WHERE `gangID` = ? FOR UPDATE', [$gang]);
            if (($no = uw_free([$gang], true) ?? uw_house_touch([$who, ...$with], true) ?? uw_house_stands([$who])) !== null) {
                string_no($no);
            }
            $heads = count($with) + 1;
            $kitty = (int)$db->value('SELECT `kitty` FROM `v4_resident_gangs` WHERE `gang` = ? FOR UPDATE', [$gang], 0);
            $tin = min(intdiv($kitty * $heads, max($heads + 1, $g['members'])), MCC_GANG_PRICE + max(0, $heads + 1 - MCC_GANG_START_ROOM) * MCC_GANG_ROOM_PRICE);
            if ($tin > 0) {                              // it is theirs from here, and goes where their savings go
                uw_kitty($gang, -$tin);
                resident_club_set($who, ['saved' => resident_club($who)['saved'] + $tin]);
            }
            resident_gang_walk($r, $u, ['gang' => $gang, 'gangPRESIDENT' => $g['boss']], $with, 'left') || string_no('They have not got the price of a gang between them.');
            return (int)$db->value('SELECT `gang` FROM `users` WHERE `userid` = ?', [$who], 0);
        });
    } catch (DomainException $no) {
        return $no->getMessage();
    } catch (RuntimeException $e) {
        if (!uw_house_nameless($e)) {
            throw $e;
        }
        return 'They could not agree on what to call the new one.';
    }
    $n = (int)$db->value('SELECT COUNT(*) FROM `users` WHERE `gang` = ?', [$new], 0);
    uw_grip($gang, -6, "{$n} of them walked out");
    uw_note('split', resident_plain((string)$u['username']) . " and " . ($n - 1) . " more walked out of {$g['name']}: {$why}", ['gang' => $gang, 'other' => $new, 'who' => $who, 'city' => $g['city']]);        // the city has been told already, by the gang they opened
    uw_gangs(true);
    uw_house_parted($gang, $new, $who);
    return null;
}

/* ---- what a boss does about it ---- */

/** A round for everybody out of the kitty. It works less well the second time. */
function uw_house_rounds(array $g): ?string
{
    global $db;
    $cost = intdiv(resident_pocket($g['near']), 40) * $g['members'];
    if ($g['kitty'] < $cost + 5 * resident_gang_rent($g['members'], $g['near'])) {
        return 'There is nothing in the kitty to buy one with.';
    }
    if (($no = uw_free([$g['gang']])) !== null) {
        return $no;
    }
    $again = isset($g['st']['house']['rounds']) && uw_house_now() - $g['st']['house']['rounds'] < 12 * 86400;
    if (!uw_kitty($g['gang'], -$cost)) {
        return 'Somebody has been in the kitty first.';
    }
    uw_house_keep($g['gang'], ['rounds' => uw_house_now()]);
    uw_grip($g['gang'], $again ? 3 : random_int(6, 9), $again ? 'bought another round, and it was noticed that it was another' : 'bought a round');
    $open = random_int(1, 3) === 1 ? 1 : 0;
    uw_note('house', uw_house_line($again ? 'rounds_again' : 'rounds', ['boss' => $g['boss_name'], 'gang' => $g['name']], $open === 1), ['open' => $open, 'gang' => $g['gang'], 'city' => $g['city'], 'money' => -$cost, 'who' => $g['boss']]);
    return null;
}

/** Out of the gang by the ordinary door, and not of their own accord. Only a resident nobody counts on, never the boss. $sour: the two of them do not forget it. Why not, or null. */
function uw_house_out(int $gang, int $who, bool $sour = true): ?string
{
    global $db;
    if (($no = uw_free([$gang]) ?? uw_house_touch([$who])) !== null) {
        return $no;
    }
    try {
        $db->transaction(function () use ($db, $gang, $who, $sour): void {
            $boss = (int)$db->value('SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` = ?', [$gang], 0);
            $rows = gang_lock('SELECT `userid`, `username`, `gang`, `user_level` FROM `users` WHERE `userid` IN (%s) ORDER BY `userid` FOR UPDATE', 'userid', [$who, $boss]);
            $row = $db->row('SELECT * FROM `gangs` WHERE `gangID` = ? FOR UPDATE', [$gang]);
            if ($row === null || (int)$row['gangPRESIDENT'] !== $boss || $boss === $who || (int)($rows[$who]['gang'] ?? 0) !== $gang || (int)$rows[$who]['user_level'] !== 0) {
                string_no('They are not somebody who can be shown the door.');
            }
            if (($no = uw_free([$gang], true) ?? uw_house_touch([$who], true)) !== null) {
                string_no($no);
            }
            gang_remove($row, $who);
            house_shown_out($gang, $who);
            gang_log($gang, gang_player_link($who, (string)$rows[$who]['username']) . ' was shown the door.');
            $db->exec('UPDATE `v4_resident_gangs` SET `members` = GREATEST(1, `members`) - 1 WHERE `gang` = ?', [$gang]);
            $db->exec('UPDATE `v4_uw_gangs` SET `heir` = 0 WHERE `gang` = ? AND `heir` = ?', [$gang, $who]);
            resident_club_set($who, ['was' => $gang, 'paid' => 0, 'rest' => time() + random_int(3, 10) * 86400]);
            uw_sway($who, -8);
            $sour && $db->exec('UPDATE `v4_residents` SET `rival` = IF(`userid` = ?, ?, ?) WHERE `userid` IN (?, ?) AND `rival` = 0', [$who, $boss, $who, $who, $boss]);
        });
    } catch (DomainException $no) {
        return $no->getMessage();
    }
    return null;
}

/** Somebody is made an example of. Sometimes it is even whoever had been talking. */
function uw_house_example(array $g, array $all): ?string
{
    if ($g['members'] < MCC_UW_LEAST) {
        return 'They cannot spare anybody.';
    }
    $sore = $g['st']['house']['sore'] ?? [];
    $may = array_diff_key($all, [$g['heir'] => 1]);
    $heavy = $all ? reset($all)['weight'] : 0;
    // whoever has been heard to grumble and does not count for too much; or else one of the lighter ones, who had nothing to do with it
    $who = array_values(array_filter($may, fn (array $p): bool => isset($sore[$p['id']]) && $p['weight'] < $heavy * 0.9)) ?: array_slice(array_values($may), -max(1, intdiv(count($may), 3)));
    $free = uw_unasked(array_column($who, 'id'));
    $who = array_values(array_filter($who, fn (array $p): bool => isset($free[$p['id']])));
    if (!$who) {
        return 'There is nobody it could be.';
    }
    $who = $who[random_int(0, count($who) - 1)];
    if (($no = uw_house_out($g['gang'], $who['id'])) !== null) {
        return $no;
    }
    $was = isset($sore[$who['id']]);
    uw_house_keep($g['gang'], fn (array $h): array => ['thrown' => uw_house_now(), 'sore' => array_diff_key($h['sore'] ?? [], [$who['id'] => 1])] + $h);
    uw_grip($g['gang'], $was ? 6 : random_int(-4, 3), $was ? 'threw out somebody who had it coming' : 'threw somebody out, and nobody could say what for');
    foreach ($all as $p) {                               // and whoever shares their name has an opinion
        if ($p['last'] === $who['last'] && $p['id'] !== $who['id']) {
            uw_house_sore($g['gang'], $p['id'], 'thrown');
            break;
        }
    }
    uw_note('door', uw_house_line($was ? 'thrown_sore' : 'thrown', ['boss' => $g['boss_name'], 'who' => resident_plain($who['name']), 'gang' => $g['name']]), ['open' => 1, 'gang' => $g['gang'], 'city' => $g['city'], 'who' => $who['id']]);
    if (isset(uw_house_ear_rows($g['gang'])[$who['id']])) {
        uw_note('ear', resident_plain($who['name']) . " had been talking for weeks, and {$g['name']} threw them out for something else.", ['gang' => $g['gang'], 'who' => $who['id']]);
        uw_ear_lose($who['id'], 'left');
    }
    return null;
}

/** The boss is sure that somebody talks. Sometimes somebody does. */
function uw_house_hunt(array $g, array $all): ?string
{
    if (($no = uw_free([$g['gang']])) !== null) {
        return $no;
    }
    uw_house_keep($g['gang'], ['hunt' => uw_house_now()]);
    foreach (uw_house_ear_rows($g['gang']) as $who => $e) {
        if (random_int(1, 100) <= (int)$e['risk'] + 12) {
            uw_ear_lose($who, 'found');
            return null;
        }
    }
    $who = array_values(array_diff_key($all, [$g['heir'] => 1]));
    $who = $who ? $who[random_int(0, count($who) - 1)] : null;
    if ($who === null) {
        return 'There is nobody to suspect.';
    }
    uw_house_sore($g['gang'], $who['id'], 'accused');
    uw_grip($g['gang'], -3, 'went looking for a traitor, and found ' . resident_plain($who['name']) . ', who was not one');
    $open = random_int(0, 1);
    uw_note('house', uw_house_line('hunt', ['boss' => $g['boss_name'], 'gang' => $g['name']], $open === 1), ['open' => $open, 'gang' => $g['gang'], 'city' => $g['city'], 'who' => $g['boss']]);
    return null;
}

/** Whoever would like the chair most and might get it: [who, why in words], or null. $all: uw_house_people(). */
function uw_house_rival(array $g, array $all): ?array
{
    $h = $g['st']['house'] ?? [];
    $says = ['passed' => 'was passed over for the heir', 'thrown' => 'has not forgiven who was thrown out', 'accused' => 'was called a traitor in front of everybody', 'lost' => 'had the chair or asked for it once', 'robbed' => 'was promised the chair by the last one', 'waits' => 'is tired of being next'];
    [$best, $most] = [null, 0];
    foreach ($all as $id => $p) {
        $why = isset($h['sore'][$id]) ? $says[$h['sore'][$id][0]] ?? 'grumbles' : ($p['rival'] === $g['boss'] ? 'cannot stand the boss' : 'thinks they would do it better');
        $drive = resident_drive($id);
        if ($id === $g['heir']) {                        // an heir can wait, but not for ever
            if ($drive < 80 || uw_house_now() - ($h['reign'] ?? uw_house_now()) < MCC_UW_HOUSE_OLD * 86400) {
                continue;
            }
            $why = $says['waits'];
        }
        $wants = $drive >= 70 || isset($h['sore'][$id]) || $p['rival'] === $g['boss'] ? $p['weight'] + intdiv($drive, 4) + (isset($h['sore'][$id]) ? 20 : 0) + ($p['rival'] === $g['boss'] ? 20 : 0) + random_int(0, 12) : 0;
        if ($wants > $most) {
            [$best, $most] = [[$p, $why], $wants];
        }
    }
    return $best;
}

/** It comes to a head: a vote, a morning when nobody votes, or the door. Whether it did. */
function uw_house_blow(array $g, array $all): bool
{
    $found = uw_house_rival($g, $all);
    if ($found === null) {
        return false;
    }
    [$who, $why] = $found;
    $name = resident_plain($who['name']);
    $does = fn (string $how): ?string => match ($how) {
        'coup' => uw_coup($g['gang'], $who['id'], "{$name} {$why}"),
        'split' => uw_split($g['gang'], $who['id'], "{$name} {$why}"),
        default => uw_house_vote($g, $who['id'], "{$name} {$why}"),
    };
    $ways = match (true) {
        $g['grip'] < 14 => ['coup'],
        in_array($who['temper'], ['proud', 'hot'], true) => random_int(1, 2) === 1 ? ['split', 'vote'] : ['vote', 'split'],
        $who['temper'] === 'sly' && $g['grip'] < 25 => ['coup'],
        default => ['vote', 'split'],
    };
    $no = '';
    foreach ($ways as $how) {
        if (($no = $does($how)) === null) {
            return true;
        }
    }
    // nothing came of it: they will be a few days about it, and the reason is worth having
    uw_house_keep($g['gang'], ['blow' => uw_house_now() - (MCC_UW_HOUSE_REST['blow'] - 3) * 86400]);
    uw_note('house', "{$name}, who {$why}, thought about the chair of {$g['name']} and let it be. {$no}", ['gang' => $g['gang'], 'who' => $who['id']]);
    return false;
}

/* ---- a turn ---- */

/** What the last day did to the grip: [by how much, why]. Money, the run of wars, how long, who listens, and how it was before. */
function uw_house_day(array $g): array
{
    global $db;
    $now = uw_house_now();
    $days = intdiv($now - ($g['st']['house']['reign'] ?? $now), 86400);
    $by = array_filter([
        'the rent is behind' => $g['broke'] > 0 ? -3 - min(5, $g['broke']) : 0,
        'there is a month in the kitty' => $g['kitty'] > 30 * resident_gang_rent($g['members'], $g['near']) ? 1 : 0,
        'they keep losing' => $g['form'] <= -2 ? -2 : 0,
        'they keep winning' => $g['form'] >= 2 ? 1 : 0,
        'everybody has heard the stories' => $days > MCC_UW_HOUSE_OLD ? -1 - min(3, intdiv($days - MCC_UW_HOUSE_OLD, 9)) : 0,
        'there are too many of them to know by name' => $g['members'] >= MCC_UW_HOUSE_CROWD ? -intdiv($g['members'] - MCC_UW_HOUSE_CROWD + 5, 5) : 0,
        'nobody listens much' => $g['grip'] > 25 && sway_of($g['boss']) < 8 ? -1 : 0,
        'things settled down' => $g['grip'] < 40 ? 1 : 0,
        'nobody can keep that up' => $g['grip'] > 74 ? -intdiv($g['grip'] - 68, 6) : 0,
        'a good day' => ($luck = random_int(-2, 2)) > 0 ? $luck : 0,
        'a bad day' => $luck < 0 ? $luck : 0,
    ]);
    $sum = array_sum($by);
    $sum < 0 ? asort($by) : arsort($by);                 // what weighs most on the side it came down on
    return [$sum, (string)(array_key_first($by) ?? '')];
}

/** A turn of a gang on its own people. Whether it was used up. */
function uw_house_turn(array $g, int $now): bool
{
    return uw_house_at($now, function () use ($g, $now): bool {
        $h = $g['st']['house'] ?? [];
        if ($g['sat'] !== $g['boss'] || !isset($h['reign'])) {
            uw_house_arrives($g, $h);
            return false;
        }
        if ($g['heir'] > 0 && uw_heir($g['gang']) === null) {
            uw_house_keep($g['gang'], ['named' => null], ['heir' => 0]);
            $g['heir'] = 0;
        }
        if ($now - ($h['day'] ?? 0) >= MCC_UW_HOUSE_DAY) {
            [$by, $why] = uw_house_day($g);
            $g['grip'] = uw_grip($g['gang'], $by, $why);
            $old = $now - 40 * 86400;
            uw_house_keep($g['gang'], fn (array $h): array => ['day' => $now, 'sore' => array_filter($h['sore'] ?? [], fn (array $s): bool => $s[1] > $old), 'form' => $g['form']] + $h);
            // a war nobody told us of: the president's own turn hears how they went
            $was = (int)($h['form'] ?? $g['form']);
            if ($g['form'] !== $was && $g['form'] !== 0) {
                uw_house_war($g['gang'], $g['form'] > $was);
            }
        }
        $may = fn (string $what): bool => $now - ($h[$what] ?? 0) >= MCC_UW_HOUSE_REST[$what] * 86400;
        $odds = MCC_UW_HOUSE_WAYS[$g['temper']] ?? MCC_UW_HOUSE_WAYS['cold'];
        $luck = fn (int $in): bool => random_int(1, 100) <= $in;
        [$grip, $days] = [$g['grip'], intdiv($now - $h['reign'], 86400)];
        $new = $days < MCC_UW_HOUSE_NEW;
        // what they would do today, the gravest first. One of them at most
        $what = match (true) {
            $grip < 42 && !$new && $may('blow') && $luck(intdiv(46 - $grip, 2)) => 'blow',
            $grip < 35 && $g['heir'] > 0 && $days >= MCC_UW_HOUSE_OLD && $luck($odds['down']) => 'down',
            $grip < 50 && !$new && $may('thrown') && $luck($odds['thrown']) => 'thrown',
            $grip < 60 && $may('rounds') && $luck($odds['rounds']) => 'rounds',
            $grip < 50 && !$new && $may('hunt') && $luck($odds['hunt']) => 'hunt',
            $may('bought') && $luck($odds['bought']) => 'bought',
            $g['heir'] === 0 && !$new && $luck(4) => 'heir',
            default => '',
        };
        if ($what === '' || ($what === 'blow' && uw_free([$g['gang']]) !== null)) {            // the others ask for themselves, before they touch anything
            return false;
        }
        return match ($what) {
            'rounds' => uw_house_rounds($g) === null,
            'bought' => uw_house_buys($g, $now),
            'heir' => uw_house_name($g) === null,
            'down' => uw_house_seat($g['gang'], $g['heir'], 'down', 'got up for the heir while it was still their own idea') === null,
            'blow' => uw_house_blow($g, uw_house_people($g)),
            'thrown' => uw_house_example($g, uw_house_people($g)) === null,
            'hunt' => uw_house_hunt($g, uw_house_people($g)) === null,
        };
    });
}
uw_think('house', 10, uw_house_turn(...));

/** Somebody is in the chair who was not when we last looked, or we have not looked before. */
function uw_house_arrives(array $g, array $h): void
{
    if (!isset($h['reign'])) {                           // the first look: they have been here as long as the gang says
        uw_house_keep($g['gang'], ['reign' => max(1, min(uw_house_now(), $g['chair_at'] ?: uw_house_now())), 'day' => uw_house_now(), 'form' => $g['form']], ['boss' => $g['boss']]);
        return;
    }
    $was = $g['heir'] === $g['boss'];
    $heir = $g['heir'] > 0 && !$was ? uw_heir($g['gang']) : null;
    uw_house_reign($g['gang'], $g['boss'], $was ? 62 : 50, $was ? 'the heir came into it' : 'the chair was free', $heir === null ? [] : [$heir['id'] => 'robbed']);
    uw_note('house', $was ? "{$g['boss_name']} has {$g['name']}, as had been said" : "{$g['boss_name']} has {$g['name']} now" . ($heir === null ? '' : ", and {$heir['name']} had been told it would be them"), ['gang' => $g['gang'], 'who' => $g['boss']]);
}

/* ---- what they hear of from the other parts ---- */

/** A war is over. Told by two doors, and counted once. */
function uw_house_war(int $gang, bool $won): void
{
    $new = false;
    uw_house_keep($gang, function (array $h) use ($won, &$new): array {
        $key = $won ? 'won' : 'lost';
        $new = uw_house_now() - ($h['heard'][$key] ?? 0) > 3 * 86400;
        return ['heard' => [$key => uw_house_now()] + ($h['heard'] ?? [])] + $h;
    });
    $new && uw_grip($gang, $won ? 12 : -14, $won ? 'won a war' : 'lost a war');
}

uw_heard('war_won', fn (array $a) => uw_house_war((int)$a['gang'], true));
uw_heard('war_lost', fn (array $a) => uw_house_war((int)$a['gang'], false));
foreach ([
    'raid' => [-7, 'the police came through the door'], 'convicted' => [-16, 'a judge believed it'], 'acquitted' => [10, 'a judge did not believe it'], 'plan_won' => [11, 'got what they said they would get'], 'plan_lost' => [-9, 'did not get what they said they would get'],
    'fallen' => [9, 'has a city'], 'risen' => [-10, 'had a city'],
] as $uw_what => [$uw_by, $uw_why]) {
    uw_heard($uw_what, function (array $a) use ($uw_by, $uw_why, $uw_what): void {
        uw_grip((int)$a['gang'], $uw_by - ($uw_what === 'raid' ? min(5, (int)($a['took'] ?? 0)) : 0), $uw_why);
    });
}
unset($uw_what, $uw_by, $uw_why);
uw_heard('betrayed', function (array $a): void {
    $sly = in_array(uw_gang((int)$a['gang'])['temper'] ?? '', ['sly', 'cold'], true);
    uw_grip((int)$a['gang'], $sly ? 3 : -5, $sly ? 'broke a word, and it paid' : 'broke a word, and their own people wonder about theirs');
    uw_grip((int)$a['other'], -8, 'trusted somebody they should not have');
});
uw_heard('peace', function (array $a): void {
    foreach ((array)($a['gangs'] ?? []) as $gang) {
        $hot = (uw_gangs()[(int)$gang]['temper'] ?? '') === 'hot';
        uw_grip((int)$gang, $hot ? -2 : 3, $hot ? 'shook hands, and some would sooner not have' : 'came home with a peace');
    }
});
uw_heard('gone', function (array $a): void {
    global $db;
    $gang = (int)$a['gang'];
    $db->exec("DELETE FROM `v4_uw_ears` WHERE `gang` = ? OR (`kind` = 'gang' AND `for` = ?)", [$gang, $gang]);
    $db->exec('UPDATE `v4_uw_wings` SET `gang` = 0 WHERE `gang` = ?', [$gang]);
});
resident_on_depart(function (int $id): void {
    global $db;
    $db->exec('DELETE FROM `v4_uw_ears` WHERE `userid` = ?', [$id]);
    $db->exec('UPDATE `v4_uw_gangs` SET `heir` = 0 WHERE `heir` = ?', [$id]);
    $db->exec('UPDATE `v4_uw_wings` SET `boss` = 0, `gang` = 0 WHERE `boss` = ?', [$id]);
});

/* ---- ears ---- */

/** Their rows, by who. */
function uw_house_ear_rows(int $gang = 0): array
{
    global $db;
    return array_column($gang > 0 ? $db->all('SELECT * FROM `v4_uw_ears` WHERE `gang` = ? ORDER BY `userid`', [$gang]) : $db->all('SELECT * FROM `v4_uw_ears` ORDER BY `userid`'), null, 'userid');
}

/** Whoever talks, in one gang or in all of them: who, name (plain), gang, gang_name, kind (law or gang), for, for_name, since, until, told, risk, why (grudge, cell or money), last (told). Nobody but the owner's room may see this. */
function uw_ears(int $gang = 0): array
{
    global $db;
    $all = $db->all('SELECT `e`.*, `u`.`username`, `u`.`gang` AS `now_in`, `u`.`jail`, `w`.`st` FROM `v4_uw_ears` AS `e` INNER JOIN `users` AS `u` ON `u`.`userid` = `e`.`userid` LEFT JOIN `v4_uw_gangs` AS `w` ON `w`.`gang` = `e`.`gang`' . ($gang > 0 ? ' WHERE `e`.`gang` = ?' : '') . ' ORDER BY `e`.`since`, `e`.`userid`', $gang > 0 ? [$gang] : []);
    $law = function_exists('uw_cops') && in_array('law', array_column($all, 'kind'), true) ? array_column(uw_cops(), 'name', 'id') : [];
    return array_map(function (array $e) use ($law): array {
        $talk = uw_unpack($e['st'] ?? '')['house']['talk'][(int)$e['userid']] ?? ['money', (int)$e['since']];
        return ['who' => (int)$e['userid'], 'name' => resident_plain((string)$e['username']), 'gang' => (int)$e['gang'], 'gang_name' => uw_name((int)$e['gang']), 'kind' => (string)$e['kind'], 'for' => (int)$e['for'],
            'for_name' => $e['kind'] === 'gang' ? uw_name((int)$e['for']) : (string)($law[(int)$e['for']] ?? 'the bureau'), 'since' => (int)$e['since'], 'until' => (int)$e['until'], 'told' => (int)$e['told'], 'risk' => (int)$e['risk'], 'why' => (string)$talk[0], 'last' => (int)$talk[1],
            'here' => (int)$e['now_in'] === (int)$e['gang']];
    }, $all);
}

/** Who in a gang would talk, and why: [who, 'grudge', 'cell' or 'money'], or null. For the law sooner somebody in a cell. */
function uw_house_ear_pick(array $g, string $kind): ?array
{
    global $db;
    $all = uw_house_people($g);
    $all = array_diff_key($all, uw_house_ear_rows($g['gang']), string_backed(array_keys($all)));
    $all = array_intersect_key($all, uw_unasked(array_keys($all)));
    if (!$all) {
        return null;
    }
    $in = $db->all('SELECT `userid` FROM `users` WHERE `gang` = ? AND `jail` > 0 AND `user_level` = 0', [$g['gang']]);
    [$cell, $sore] = [array_flip(array_map('intval', array_column($in, 'userid'))), $g['st']['house']['sore'] ?? []];
    [$best, $most] = [null, -1];
    foreach ($all as $id => $p) {
        $grudge = isset($sore[$id]) || $p['rival'] === $g['boss'];
        $why = $kind === 'law' && isset($cell[$id]) ? 'cell' : ($grudge ? 'grudge' : 'money');
        $would = random_int(0, 50) + ['cell' => 60, 'grudge' => 45, 'money' => 0][$why] + (['nervy' => 20, 'sly' => 25, 'kind' => 5, 'proud' => -20][$p['temper']] ?? 0) - ($id === $g['heir'] ? 40 : 0);
        if ($would > $most) {
            [$best, $most] = [[$id, $why], $would];
        }
    }
    return $best;
}

/** What one of them asks for it: a quarter of what somebody of their level carries. */
function uw_house_ear_price(int $level): int
{
    return intdiv(resident_pocket($level), 4);
}

/**
 * Somebody in $gang begins to talk. $kind 'law': to the detective $for (0: whoever is on the desk); 'gang': to the gang $for, which pays for it out of its kitty. $who: who, or 0 for whoever would. Null, or why not.
 */
function uw_ear_plant(int $gang, string $kind, int $for, int $now, int $who = 0): ?string
{
    global $db;
    $g = uw_gang($gang);
    if ($g === null || $g['boss'] === 0) {
        return 'That gang is not one of those that think.';
    }
    if (!in_array($kind, ['law', 'gang'], true)) {
        return 'They talk to the law, or to another gang.';
    }
    if ($kind === 'gang' && ($for === $gang || uw_gang($for) === null)) {
        return 'There is no such gang to tell.';
    }
    if ($kind === 'law' && $for > 0 && function_exists('uw_cop') && uw_cop($for) === null) {
        return 'There is no such detective.';
    }
    $of = $kind === 'gang' ? [$gang, $for] : [$gang];
    if (($no = uw_free($of)) !== null) {
        return $no;
    }
    [$who, $why] = $who > 0 ? [$who, 'money'] : uw_house_ear_pick($g, $kind) ?? [0, ''];
    if ($who === 0) {
        return 'Nobody there would talk.';
    }
    if ($who === $g['boss']) {
        return 'Nobody tells on themselves.';
    }
    if (($no = uw_house_touch([$who])) !== null) {
        return $no;
    }
    try {
        [$name, $why, $paid] = $db->transaction(function () use ($db, $g, $gang, $kind, $for, $now, $who, $why, $of): array {
            $u = gang_lock('SELECT `userid`, `username`, `level`, `gang`, `jail`, `user_level` FROM `users` WHERE `userid` IN (%s) ORDER BY `userid` FOR UPDATE', 'userid', [$who])[$who] ?? null;
            gang_lock('SELECT `gangID` FROM `gangs` WHERE `gangID` IN (%s) ORDER BY `gangID` FOR UPDATE', 'gangID', $of);
            if ($u === null || (int)$u['gang'] !== $gang || (int)$u['user_level'] !== 0) {
                string_no('They are not one of that gang.');
            }
            if (($no = uw_free($of, true) ?? uw_house_touch([$who], true)) !== null) {
                string_no($no);
            }
            // one at a time through here, so that nobody counts the same empty place twice
            $db->value('SELECT 1 FROM `v4_uw_gangs` WHERE `gang` = ? FOR UPDATE', [$gang]);
            $n = $db->row('SELECT COUNT(*) AS `all`, COALESCE(SUM(`gang` = ?), 0) AS `here`, COALESCE(SUM(`gang` = ? AND `kind` = ? AND `for` = ?), 0) AS `same` FROM `v4_uw_ears`', [$gang, $gang, $kind, $for]);
            if ((int)$n['here'] >= MCC_UW_EARS[0] || (int)$n['all'] >= MCC_UW_EARS[1] || ($kind === 'gang' && (int)$n['same'] > 0)) {
                string_no('There is enough talking going on as it is.');
            }
            if ($db->exec('INSERT IGNORE INTO `v4_uw_ears` (`userid`, `gang`, `kind`, `for`, `since`, `until`) VALUES (?, ?, ?, ?, ?, ?)', [$who, $gang, $kind, $for, $now, $now + random_int(...MCC_UW_EAR_DAYS) * 86400]) !== 1) {
                string_no('They are talking to somebody already.');
            }
            $paid = 0;
            if ($kind === 'gang') {
                $paid = uw_house_ear_price((int)$u['level']);
                if (!uw_kitty($for, -$paid)) {
                    string_no('They cannot pay for one.');
                }
                resident_book('living', -$paid);         // spent, and not to be seen in their pocket
            } elseif ((int)$u['jail'] > 0) {             // what the law pays with is time
                $why = 'cell';
                $db->exec('UPDATE `users` SET `jail` = CEIL(`jail` / 2) WHERE `userid` = ? AND `user_level` = 0', [$who]);
            }
            uw_house_keep($gang, fn (array $h): array => ['talk' => array_slice([$who => [$why, $now]] + ($h['talk'] ?? []), 0, 8, true)] + $h);
            return [resident_plain((string)$u['username']), $why, $paid];
        });
    } catch (DomainException $no) {
        return $no->getMessage();
    }
    $to = $kind === 'gang' ? uw_name($for) : 'a detective';
    uw_note('ear', "{$name} of {$g['name']} has begun to talk to {$to}. " . ['grudge' => 'It is about a grudge.', 'cell' => 'It began in a cell.', 'money' => 'It is about money.'][$why], ['gang' => $gang, 'other' => $kind === 'gang' ? $for : 0, 'who' => $who, 'money' => $paid]);
    return null;
}

/** A gang buys itself an ear: in the house of whoever its plan is about, or whoever it has a score to settle with. */
function uw_house_buys(array $g, int $now): bool
{
    $on = (int)((function_exists('uw_plan') ? uw_plan($g['gang'])['target'] ?? 0 : 0) ?: $g['foe']);
    if ($on === 0 || $on === $g['gang'] || $g['kitty'] < 6 * resident_gang_rent($g['members'], $g['near']) || uw_gang($on) === null) {
        return false;
    }
    if (uw_ear_plant($on, 'gang', $g['gang'], $now) !== null) {
        return false;
    }
    uw_house_keep($g['gang'], ['bought' => $now]);
    return true;
}

/** One of them tells what they have heard. What it was worth, and whether anybody noticed: 'told', 'quiet' (a player has come into it, and nothing goes on), 'found'. $e: a row of uw_ears(). */
function uw_ear_tell(array $e, int $now): string
{
    global $db;
    return uw_house_at($now, function () use ($db, $e, $now): string {
        [$gang, $who] = [$e['gang'], $e['who']];
        $g = uw_gang($gang);
        uw_house_keep($gang, fn (array $h): array => ['talk' => array_slice([$who => [$e['why'], $now]] + ($h['talk'] ?? []), 0, 8, true)] + $h);
        if ($g === null || uw_free($e['kind'] === 'gang' ? [$gang, $e['for']] : [$gang]) !== null || uw_house_touch([$who]) !== null) {
            return 'quiet';
        }
        $did = '';
        if ($e['kind'] === 'law') {
            if (function_exists('uw_case_add') && uw_case_add($gang, 'ear', random_int(4, 9), uw_house_line('ear_law', ['gang' => $g['name']]))) {
                $did = 'and it went into the file';
            }
        } else {
            $plan = function_exists('uw_plan') ? uw_plan($e['for']) : null;
            if ($plan !== null && function_exists('uw_plan_push')) {
                $about = (int)($plan['target'] ?? 0) === $gang;
                uw_plan_push($e['for'], $about ? random_int(4, 8) : 2, 'Somebody inside ' . $g['name'] . ' has been talking') && $did = $about ? 'and it was just what they wanted to hear' : 'and it was some use';
            }
            if (function_exists('uw_plan') && (int)(uw_plan($gang)['target'] ?? 0) === $e['for']) {
                function_exists('uw_trust') && uw_trust($gang, $e['for'], -12, 'One has heard what the other says about them');
                $did = 'and it was about them';
            }
        }
        $more = random_int(7, 14) + (in_array($g['temper'], ['nervy', 'cold', 'sly'], true) ? 3 : 0) + ($g['members'] < 12 ? 3 : 0);
        $risk = min(100, $e['risk'] + $more);
        $db->exec('UPDATE `v4_uw_ears` SET `told` = `told` + 1, `risk` = ? WHERE `userid` = ?', [$risk, $who]);
        $did === '' || uw_note('ear', "{$e['name']} of {$g['name']} told {$e['for_name']} something, {$did}.", ['gang' => $gang, 'other' => $e['kind'] === 'gang' ? $e['for'] : 0, 'who' => $who]);
        if (random_int(1, 100) <= intdiv($risk, 3) + ($g['grip'] < 35 ? 6 : 0)) {
            uw_ear_lose($who, 'found');
            return 'found';
        }
        return 'told';
    });
}

/**
 * It is over for one who talked. $how: 'found', and then there is the door, a feud, and with some bosses a bed in hospital, by an ordinary fight; or 'quit', 'left', 'gone', and nobody ever knew. Whoever a player counts on is found and nothing happens to them.
 */
function uw_ear_lose(int $who, string $how): void
{
    global $db;
    $e = array_column(uw_house_ear_one($who), null, 'who')[$who] ?? null;
    if ($e === null || $db->exec('DELETE FROM `v4_uw_ears` WHERE `userid` = ?', [$who]) !== 1) {
        return;
    }
    $gang = $e['gang'];
    uw_house_keep($gang, fn (array $h): array => ['talk' => array_diff_key($h['talk'] ?? [], [$who => 1])] + $h);
    $more = ['gang' => $gang, 'other' => $e['kind'] === 'gang' ? $e['for'] : 0, 'who' => $who];
    if ($how !== 'found') {
        uw_note('ear', "{$e['name']} has stopped telling {$e['for_name']} about {$e['gang_name']}. " . (['quit' => 'They had had enough of it.', 'left' => 'They are not there any more to hear anything.', 'boss' => 'They have the chair now, and would only be telling on themselves.'][$how] ?? 'There is nobody left to tell on.'), $more);
        return;
    }
    $g = uw_gang($gang);
    if ($g === null) {
        return;
    }
    uw_note('ear', "{$g['boss_name']} has found out that {$e['name']} was talking to {$e['for_name']}.", $more);
    $out = uw_house_out($gang, $who) === null;
    uw_grip($gang, $out ? 4 : 1, 'found out who had been talking');
    if ($out) {
        $bed = in_array($g['temper'], ['hot', 'cold', 'proud'], true) && uw_house_beaten($gang, $who);
        uw_note('door', uw_house_line($bed ? 'found_bed' : ($e['kind'] === 'law' ? 'found_law' : 'found_gang'), ['who' => $e['name'], 'boss' => $g['boss_name'], 'gang' => $g['name']]), ['open' => 1, 'gang' => $gang, 'who' => $who, 'city' => $g['city']]);
    }
    if ($e['kind'] === 'gang' && function_exists('uw_trust')) {
        uw_trust($gang, $e['for'], -25, 'One had somebody listening in the other\'s house');
    }
    uw_happened('ear_found', ['gang' => $gang, 'who' => $who, 'kind' => $e['kind']]);
}

/** One of uw_ears(), by who. */
function uw_house_ear_one(int $who): array
{
    global $db;
    $gang = (int)$db->value('SELECT `gang` FROM `v4_uw_ears` WHERE `userid` = ?', [$who], 0);
    return $gang > 0 ? array_values(array_filter(uw_ears($gang), fn (array $e): bool => $e['who'] === $who)) : [];
}

/** Somebody from the gang waits for them outside: a fight like any other between two residents, which can go either way. Whether they ended up in a bed. */
function uw_house_beaten(int $gang, int $who): bool
{
    global $db;
    $them = $db->row('SELECT `userid`, `level`, `location` FROM `users` WHERE `userid` = ? AND `user_level` = 0 AND `hospital` = 0 AND `jail` = 0', [$who]);
    $by = $them === null ? null : $db->row('SELECT `u`.* FROM `users` AS `u` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `u`.`gang` WHERE `u`.`gang` = ? AND `u`.`user_level` = 0 AND `u`.`userid` <> `g`.`gangPRESIDENT` AND `u`.`location` = ? AND `u`.`hospital` = 0 AND `u`.`jail` = 0 AND `u`.`hp` > `u`.`maxhp` / 2
        AND `u`.`energy` >= `u`.`maxenergy` * ' . MCC_FIGHT_ENERGY . ' ORDER BY `u`.`level` DESC, `u`.`userid` LIMIT 1', [$gang, (int)$them['location']]);
    if ($by === null || uw_house_touch([$who, (int)$by['userid']]) !== null) {
        return false;
    }
    resident_as($by, fn (): string => resident_fight((int)$by['userid'], $who, 'hospitalise'));
    return (int)$db->value('SELECT `hospital` FROM `users` WHERE `userid` = ?', [$who], 0) > 0;
}

/** Every three hours: whoever is no longer where they were is struck off, one who has waited longest tells something, and now and then somebody begins. $dice: 1 to 100, for tests. */
function uw_ears_turn(int $now, ?int $dice = null): string
{
    return uw_house_at($now, function () use ($now, $dice): string {
        $all = uw_ears();
        foreach ($all as $n => $e) {
            $how = match (true) { !$e['here'] => 'left', (uw_gangs()[$e['gang']]['boss'] ?? 0) === $e['who'] => 'boss', $e['until'] <= $now => 'quit', default => '' };
            if ($how !== '') {
                uw_ear_lose($e['who'], $how);
                unset($all[$n]);
            }
        }
        usort($all, fn (array $a, array $b): int => [$a['last'], $a['who']] <=> [$b['last'], $b['who']]);
        if ($all && $now - $all[0]['last'] >= MCC_UW_EAR_EVERY) {
            return uw_ear_tell($all[0], $now);
        }
        // the law listens too. One gang is asked about in a turn, sooner one with somebody in a cell
        if (($dice ?? random_int(1, 100)) > 7 || count($all) >= MCC_UW_EARS[1] || !($gangs = array_keys(uw_gangs()))) {
            return '';
        }
        $live = function_exists('uw_cases') ? array_values(array_intersect(array_keys(uw_cases()), $gangs)) : [];
        $gangs = $live && random_int(1, 2) === 1 ? $live : $gangs;
        $gang = $gangs[random_int(0, count($gangs) - 1)];
        $cop = function_exists('uw_case') ? (int)(uw_case($gang)['cop'] ?? 0) : 0;
        return uw_ear_plant($gang, 'law', $cop, $now) === null ? 'planted' : '';
    });
}
uw_clock('ears', 3 * 3600, function (array &$st, int $now): ?int {
    uw_ears_turn($now);
    return null;
});

/* ---- the cells ---- */

/** The three landings, by number: id, name, boss, boss_name (plain, '' when nobody runs it), gang, gang_name ('' for nobody's), heads (residents on it when last counted), since, hold (0 to 100). For anybody to read. */
function uw_wings(): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT `w`.*, `u`.`username` FROM `v4_uw_wings` AS `w` LEFT JOIN `users` AS `u` ON `u`.`userid` = `w`.`boss` AND `u`.`user_level` = 0 ORDER BY `w`.`id`') as $w) {
        $boss = $w['username'] === null ? 0 : (int)$w['boss'];
        $gang = $boss > 0 ? (int)$w['gang'] : 0;
        $out[(int)$w['id']] = ['id' => (int)$w['id'], 'name' => (string)$w['name'], 'boss' => $boss, 'boss_name' => $boss > 0 ? resident_plain((string)$w['username']) : '', 'gang' => $gang, 'gang_name' => $gang > 0 ? uw_name($gang) : '', 'heads' => (int)$w['heads'],
            'since' => (int)$w['since'], 'hold' => (int)(uw_unpack($w['st'])['hold'] ?? 0), 'st' => uw_unpack($w['st'])];
    }
    return $out;
}

/** Residents who are in a cell now, by number: id, name, level, jail, gang (0 for none), foe (of their gang), weight. Nobody who is in a gang with a player in it, and no player. */
function uw_house_inside(): array
{
    global $db;
    $all = $db->all('SELECT `u`.`userid`, `u`.`username`, `u`.`level`, `u`.`jail`, `u`.`gang`, COALESCE(`s`.`clout`, 0) AS `clout`, COALESCE(`x`.`foe`, 0) AS `foe` FROM `users` AS `u` FORCE INDEX (`idx_jail`) INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` AND `r`.`state` = 1
        LEFT JOIN `v4_resident_sway` AS `s` ON `s`.`userid` = `u`.`userid` LEFT JOIN `v4_resident_gangs` AS `x` ON `x`.`gang` = `u`.`gang` WHERE `u`.`jail` > 0 AND `u`.`user_level` = 0 LIMIT 300');
    $gangs = array_filter(array_unique(array_map('intval', array_column($all, 'gang'))));
    $with = $gangs ? array_flip(array_map('intval', array_column($db->all('SELECT DISTINCT `gang` FROM `users` WHERE `gang` IN (' . implode(', ', $gangs) . ') AND `user_level` <> 0'), 'gang'))) : [];
    $out = [];
    foreach ($all as $u) {
        if (!isset($with[(int)$u['gang']])) {
            $out[(int)$u['userid']] = ['id' => (int)$u['userid'], 'name' => resident_plain((string)$u['username']), 'level' => (int)$u['level'], 'jail' => (int)$u['jail'], 'gang' => (int)$u['gang'], 'foe' => (int)$u['foe'], 'weight' => resident_gang_weight((int)$u['userid'], (int)$u['level'], (int)$u['clout'])];
        }
    }
    return $out;
}

/** Who stands where: wing => [id => them]. Behind their own gang's man if there is one, never behind the one their gang cannot stand, and otherwise where they were put. */
function uw_house_sort(array $in, array $wings): array
{
    $out = array_fill_keys(array_keys($wings), []);
    foreach ($in as $id => $p) {
        $to = 0;
        foreach ($wings as $n => $w) {
            if ($w['boss'] === $id || ($p['gang'] > 0 && $w['gang'] === $p['gang'])) {
                $to = $n;
                break;
            }
        }
        $may = array_keys(array_filter($wings, fn (array $w): bool => $p['foe'] === 0 || $w['gang'] !== $p['foe'])) ?: array_keys($wings);
        $out[$to ?: $may[crc32("landing/{$id}") % count($may)]][$id] = $p;
    }
    return $out;
}

/** Two hours in the cells: everybody is counted, and one thing happens on one of the landings, if there is anybody to do it. What it was, for the tests. $st: the clock's own. */
function uw_wings_turn(array &$st, int $now): string
{
    global $db;
    return uw_house_at($now, function () use ($db, &$st, $now): string {
        $wings = uw_wings();
        if (count($wings) < count(MCC_UW_WINGS)) {
            foreach (MCC_UW_WINGS as $id => $name) {
                $db->run('INSERT IGNORE INTO `v4_uw_wings` (`id`, `name`, `since`, `st`) VALUES (?, ?, ?, ?)', [$id, $name, $now, uw_pack([])]);
            }
            $wings = uw_wings();
        }
        $in = uw_house_inside();
        $think = uw_gangs();
        $bosses = array_filter(array_column($wings, 'boss'));
        $of = $bosses ? array_map('intval', array_column($db->all('SELECT `userid`, `gang` FROM `users` WHERE `userid` IN (' . implode(', ', $bosses) . ')'), 'gang', 'userid')) : [];
        foreach ($wings as $n => $w) {                   // whose they are today, and whether anybody still does as they say
            $wings[$n]['gang'] = isset($think[$of[$w['boss']] ?? 0]) ? $of[$w['boss']] : 0;
        }
        $by = uw_house_sort($in, $wings);
        [$did, $keep] = ['', []];
        uasort($wings, fn (array $a, array $b): int => ($a['st']['did'] ?? 0) <=> ($b['st']['did'] ?? 0));       // whichever has been quiet longest goes first
        foreach ($wings as $n => $w) {
            $ours = array_filter($by[$n], fn (array $p): bool => $w['gang'] > 0 && $p['gang'] === $w['gang']);
            $hold = $w['boss'] === 0 ? 0 : max(0, min(100, $w['hold'] + (isset($in[$w['boss']]) ? 10 : ($ours ? -3 : -7))));
            if ($w['boss'] > 0 && $hold === 0) {
                uw_note('wing', "Nobody does what {$w['boss_name']} says in {$w['name']} any more.", ['gang' => $w['gang'], 'who' => $w['boss']]);
                $w = ['boss' => 0, 'gang' => 0, 'boss_name' => '', 'gang_name' => ''] + $w;
            }
            $w['hold'] = $hold;
            $w['gang_name'] = $w['gang'] > 0 ? $think[$w['gang']]['name'] : '';
            if ($did === '') {
                $was = $w['boss'];
                $did = uw_house_landing($w, $by[$n], $st, $now);
                if ($did !== '') {
                    $w['st']['did'] = $now;
                }
                $w['boss'] !== $was && $w['since'] = $now;
            }
            $keep[$n] = [$w['boss'], $w['gang'], count($by[$n]), $w['since'], uw_pack(['hold' => $w['hold']] + $w['st']), $n];
        }
        ksort($keep);
        $db->transaction(fn () => array_walk($keep, fn (array $k): int => $db->exec('UPDATE `v4_uw_wings` SET `boss` = ?, `gang` = ?, `heads` = ?, `since` = ?, `st` = ? WHERE `id` = ?', $k)));
        return $did;
    });
}
uw_clock('wings', MCC_UW_WING_EVERY, function (array &$st, int $now): ?int {
    uw_wings_turn($st, $now);
    return null;
});

/** What happens on one landing, or ''. $w: the wing, changed when it changes hands. $here: who is on it. */
function uw_house_landing(array &$w, array $here, array &$st, int $now): string
{
    if (!$here) {
        return '';
    }
    $think = uw_gangs();
    $tell = function (string $key, array $with, array $more) use (&$st, $now, $w): void {
        $open = $now - ($st['told'] ?? 0) >= MCC_UW_WING_TELL ? 1 : 0;
        $open && $st['told'] = $now;
        uw_note('wing', uw_house_line($key, $with + ['wing' => $w['name'], 'wing_c' => ucfirst($w['name'])], $open === 1), ['open' => $open] + $more);
    };
    // somebody else has it: nobody had, or whoever had is outside, or is only a little heavier
    $may = array_filter($here, fn (array $p): bool => $p['id'] !== $w['boss'] && resident_drive($p['id']) >= 35 && ($w['gang'] === 0 || $p['gang'] !== $w['gang']));
    uasort($may, fn (array $a, array $b): int => [isset($think[$b['gang']]), $b['weight'], $a['id']] <=> [isset($think[$a['gang']]), $a['weight'], $b['id']]);
    $next = reset($may) ?: null;
    if ($next !== null && ($w['boss'] === 0 || random_int(0, 100) + $next['weight'] / 2 > $w['hold'] + (isset($here[$w['boss']]) ? 75 : 60))) {
        $gang = isset($think[$next['gang']]) ? $next['gang'] : 0;
        [$old, $lost] = [$w['boss_name'], $w['gang']];
        $w = ['boss' => $next['id'], 'boss_name' => $next['name'], 'gang' => $gang, 'gang_name' => $gang > 0 ? $think[$gang]['name'] : '', 'hold' => 60] + $w;
        $tell($old === '' ? ($gang > 0 ? 'wing_takes' : 'wing_takes_own') : ($gang > 0 ? 'wing_turns' : 'wing_turns_own'), ['who' => $next['name'], 'gang' => $w['gang_name'], 'old' => $old], ['gang' => $gang, 'other' => $lost, 'who' => $next['id']]);
        uw_sway($next['id'], 4);
        $gang > 0 && uw_grip($gang, 1, "{$next['name']} has {$w['name']}");
        if ($gang > 0 && $lost > 0) {
            function_exists('uw_trust') && uw_trust($gang, $lost, -10, "One took {$w['name']} from the other");
        }
        return 'turns';
    }
    if ($w['boss'] === 0) {
        return '';
    }
    // two gangs on one landing: whoever runs it can settle something, or watch
    $two = array_values(array_unique(array_filter(array_column($here, 'gang'), fn (int $g): bool => isset($think[$g]))));
    if (count($two) > 1 && random_int(1, 7) === 1) {
        shuffle($two);
        [$a, $b] = $two;
        $bad = function_exists('uw_tie') ? (int)(uw_tie($a, $b)['trust'] ?? 0) : ($think[$a]['foe'] === $b || $think[$b]['foe'] === $a ? -40 : 0);
        $calm = $bad <= -20 && $w['hold'] >= 40 && !in_array($w['gang'], [$a, $b], true);
        if ($bad < 40 && uw_free([$a, $b]) === null) {  // friends share the blanket
            function_exists('uw_trust') && uw_trust($a, $b, $calm ? 12 : -6, $calm ? "Something was settled in {$w['name']}" : "There was trouble in {$w['name']}");
            $tell($calm ? 'wing_settles' : 'wing_trouble', ['boss' => $w['boss_name'], 'a' => $think[$a]['name'], 'b' => $think[$b]['name']], ['gang' => $a, 'other' => $b, 'who' => $w['boss']]);
            $w['hold'] = min(100, $w['hold'] + ($calm ? 8 : -4));
            return $calm ? 'settles' : 'trouble';
        }
    }
    if ($now - ($w['st']['tax'] ?? 0) >= MCC_UW_WING_TAX[0] && count($here) >= 3) {
        $w['st']['tax'] = $now;
        $sum = uw_house_tax($w, $here);
        if ($sum > 0) {
            $tell('wing_tax', ['boss' => $w['boss_name'], 'n' => count($here)], ['gang' => $w['gang'], 'who' => $w['boss'], 'money' => $sum]);
            $w['hold'] = max(0, $w['hold'] - 3);
            return 'tax';
        }
    }
    $own = array_values(array_filter($here, fn (array $p): bool => $w['gang'] > 0 && $p['gang'] === $w['gang'] && $p['id'] !== $w['boss'] && $p['jail'] >= 20));
    if ($own && random_int(1, 2) === 1) {
        return uw_house_shields($w, $own[0]) ? 'shields' : '';
    }
    return '';
}

/** Whoever runs a landing looks after their own: one of them has a word put in, and is out a quarter sooner. */
function uw_house_shields(array $w, array $p): bool
{
    global $db;
    if ($db->exec('UPDATE `users` SET `jail` = GREATEST(1, `jail` - FLOOR(`jail` / 4)) WHERE `userid` = ? AND `user_level` = 0 AND `jail` > 4', [$p['id']]) !== 1) {
        return false;
    }
    uw_note('wing', "{$w['boss_name']} put a word in for {$p['name']} in {$w['name']}. They will be out sooner.", ['gang' => $w['gang'], 'who' => $p['id']]);
    uw_grip($w['gang'], 1, 'looks after people who are inside');
    return true;
}

/** Everybody on the landing pays a little, out of what they have on them: to the kitty of the gang that runs it, or to whoever runs it. Only residents no player counts on, and never their own. What it came to. */
function uw_house_tax(array $w, array $here): int
{
    global $db;
    [, $part, $most] = MCC_UW_WING_TAX;
    $from = array_filter($here, fn (array $p): bool => $p['id'] !== $w['boss'] && ($w['gang'] === 0 || $p['gang'] !== $w['gang']));
    $from = array_slice(array_intersect_key($from, uw_unasked(array_keys($from))), 0, $most, true);
    $from = array_diff_key($from, string_backed(array_keys($from)), string_busy(array_keys($from)));
    if (!$from) {
        return 0;
    }
    return $db->transaction(function () use ($db, $w, $from, $part): int {
        $rows = gang_lock('SELECT `userid`, `money`, `jail`, `user_level` FROM `users` WHERE `userid` IN (%s) ORDER BY `userid` FOR UPDATE', 'userid', [$w['boss'], ...array_keys($from)]);
        $sum = 0;
        foreach ($from as $id => $p) {
            $each = min(intdiv(resident_pocket($p['level']), $part), intdiv((int)($rows[$id]['money'] ?? 0), 4));
            if ($each > 0 && (int)$rows[$id]['jail'] > 0 && (int)$rows[$id]['user_level'] === 0 && resident_pay($id, -$each, 'dues')) {
                $sum += $each;
            }
        }
        if ($sum > 0 && !($w['gang'] > 0 && uw_kitty($w['gang'], $sum)) && !((int)($rows[$w['boss']]['user_level'] ?? 1) === 0 && resident_pay($w['boss'], $sum, 'dues'))) {
            throw new RuntimeException('a landing that nobody runs, and money for it');
        }
        return $sum;
    });
}

/* ---- to look at ---- */

/**
 * The inside of a gang, for a page. $g: uw_gang(). 'grip' 0 to 100, 'band' 0 (nearly gone) to 4, 'says' (one sentence about how the boss sits), 'boss', 'since' (of the reign), 'heir' (uw_heir()): these are fit for the city. The rest is for the owner's room:
 * 'grumbles' => [[id, name, why in words, since], ...], 'ears' => uw_ears(), 'history' => [[at, by, why], ...] the newest first.
 */
function uw_house_shown(array $g): array
{
    global $db;
    $h = $g['st']['house'] ?? [];
    $band = min(4, intdiv($g['grip'], 20));
    $sore = $h['sore'] ?? [];
    $who = $sore ? array_column($db->all('SELECT `userid`, `username` FROM `users` WHERE `gang` = ? AND `user_level` = 0 AND `userid` IN (' . implode(', ', array_map('intval', array_keys($sore))) . ')', [$g['gang']]), 'username', 'userid') : [];
    $says = ['passed' => 'passed over for the heir', 'thrown' => 'a cousin was thrown out', 'accused' => 'called a traitor, and was not one', 'lost' => 'had the chair, or asked for it', 'robbed' => 'was promised the chair', 'waits' => 'tired of being next'];
    $grumbles = [];
    foreach ($who as $id => $name) {
        $grumbles[] = [(int)$id, resident_plain((string)$name), $says[$sore[$id][0]] ?? 'nobody knows', (int)$sore[$id][1]];
    }
    return ['grip' => $g['grip'], 'band' => $band, 'says' => uw_line('house', "grip_{$band}", "{$g['gang']}/{$g['boss']}", ['boss' => $g['boss_name'] ?: 'Nobody', 'gang' => $g['name']]), 'boss' => $g['boss_name'], 'since' => (int)($h['reign'] ?? $g['chair_at']),
        'heir' => $g['heir'] > 0 ? uw_heir($g['gang']) : null, 'grumbles' => $grumbles, 'ears' => uw_ears($g['gang']), 'history' => array_reverse($h['log'] ?? [])];
}
