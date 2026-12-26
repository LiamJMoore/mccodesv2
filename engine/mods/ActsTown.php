<?php
declare(strict_types=1);

/**
 * LMCodes: what one of the acts in Acts.php does to a city: its blocks, the companies in them, and the people who live there.
 *
 * BLOCKS are the ten on the street map (racket_city()). Every company of residents and every resident belongs to one of them, by their number, always the same one. act_harm() is the only thing that
 * raises what is broken in a block; act_rebuild() (ActsRelief.php) lowers it. Who holds a block, and what a racket on it makes, is not touched by either.
 *
 * COMPANIES in a block that was hit are the worse for it: `cond` goes down, never under MCC_ACT_FIRM_LEAST, with a line in their book. They have it mended out of their own till when they next
 * think of it (firm_mend()), or out of a grant from the relief. A company with a player in it is not touched, and that is asked again under the lock.
 *
 * PEOPLE. Some are hurt, which is a hospital bed like any other for some hours. Some lose their beds: they sleep in the school hall, and as other cities say what they will do about it
 * (v4_act_towns), some of them are put up there. Only those go who have no post and no office to leave behind, and nobody a player is counting on. When it is nearly over they go home, those whose
 * street is mended first, and a few find that they like it where they are. Nobody is lost.
 *
 * WHAT IS SHORT. `short` drifts towards what the kind and the stage make of it (MCC_ACT_SHORT). What anybody carries or buys brings it down, and that lasts for some hours. While it is high, or the
 * street is broken, and nobody keeps watch, somebody will help themselves to a till: money that goes from a company of residents to a resident, and nowhere else.
 *
 * act_harm() only writes the block and puts the rest on a list, st.hit; act_town_piece() works the list off a few at a time, each few in one transaction with what is left of the list.
 */
const MCC_ACT_BEDS = [1 => [90, 4], 2 => [180, 7], 3 => [300, 10]];    // by strength: the most who lose their beds in one act, and the most in a hundred of those who live there
const MCC_ACT_HURT = [1 => 8, 2 => 16, 3 => 25];                       // ...and the most who are hurt
const MCC_ACT_HURT_SMALL = 60;             // one more for each so many who live there, over the first three: a small place has not got a full ward of them
const MCC_ACT_HURTS = ['fire', 'quake', 'storm'];                      // the kinds in which what happens to a block happens to people. The others see to that themselves (ActsSeason.php)
const MCC_ACT_POINTS = [1 => 120, 2 => 260, 3 => 400];                 // the points of harm, over all blocks, that all of those stand for
/** How many live in a block of each sort, as against the others. */
const MCC_ACT_CROWDED = ['tenement' => 1.8, 'lanes' => 1.4, 'hotel' => 1.2, 'lights' => 0.9, 'parade' => 0.9, 'yard' => 0.7, 'works' => 0.6, 'market' => 0.6, 'wharf' => 0.5, 'offices' => 0.4];
const MCC_ACT_FIRM_LEAST = 150;            // no act brings a company's condition under this
const MCC_ACT_FIRM_LOSS = 4;               // points of condition a point of harm costs a company
const MCC_ACT_BED = [120, 480];            // minutes in hospital
const MCC_ACT_WARD = [                     // what the ward writes on the card, by kind
    'fire' => 'Smoke, and a good deal of it', 'quake' => 'Something fell that had been up for a hundred years', 'storm' => 'A roof tile, from some way off',
];
const MCC_ACT_HALL = [1800, 10800];        // seconds in the school hall before somebody asks them whether they would mind a train
const MCC_ACT_TRAIN = 70;                  // of a hundred, how many would not mind
const MCC_ACT_STAYS = 18;                  // of a hundred who were put up in another city, how many stay
const MCC_ACT_CARRIAGE = 5;                // so many in one city are worth a line, of the first three cities
const MCC_ACT_AT_ONCE = [2, 2, 12, 8];     // in one piece: hurt, companies, beds lost, people on a train
const MCC_ACT_TURNS_TOWN = 4;              // pieces in one step that are the town's, so that the relief has a turn too
const MCC_ACT_FEED = 3;                    // companies in one piece that have a good or a bad day
/** kind => stage => how short it gets, of a hundred, when it is a bad one. For beds it goes by who is in the school hall as well. */
const MCC_ACT_SHORT = [
    'fire' => ['burning' => 20, 'ashes' => 35, 'building' => 10], 'quake' => ['shaking' => 20, 'digging' => 45, 'propping' => 30, 'building' => 10], 'storm' => ['warning' => 20, 'blowing' => 45, 'after' => 60, 'building' => 20],
    'heat' => ['hot' => 45, 'dry' => 85, 'rain' => 15], 'cold' => ['frost' => 40, 'deep' => 85, 'thaw' => 30], 'harvest' => ['thin' => 35, 'hungry' => 85, 'carts' => 25], 'gold' => ['word' => 15, 'rush' => 70, 'dregs' => 20],
];
const MCC_ACT_SHORT_BY = [1 => 0.7, 2 => 1.0, 3 => 1.15];              // ...and by strength
const MCC_ACT_DRIFT = 6;                   // points an hour
const MCC_ACT_LOOT = [3, 6000, 3];         // of a till in a hundred, the most of one, and how many a day for each point of strength
const MCC_ACT_LOOT_TELL = 8 * 3600;        // seconds between two lines about it
const MCC_ACT_LOOT_WATCH = 25;             // turns of watch, the later ones counting for most, that stop every second one. A constable who never goes home comes to about that
const MCC_ACT_LOOT_CELLS = 6;              // residents who see a cell for it in one act

/** A number from 0 to $n - 1 that belongs to this act and this question: asked again, it is the same. */
function act_lot(array $a, string $about, int $n): int
{
    return (int)(hexdec(substr(md5("{$a['st']['seed']}/{$about}"), 0, 12)) % max(1, $n));
}

/* ---- blocks ---- */

/** The blocks of a city: cell => ['name', 'sort', 'near' => [cells]]. Worked out from its number, so it costs nothing. */
function act_cells(int $city): array
{
    static $kept = [];
    return $kept[$city] ??= array_map(fn (array $b): array => ['name' => $b['name'], 'sort' => $b['kind'], 'near' => $b['near']], racket_city($city)['blocks']);
}

/** The block a company is in. */
function act_cell_firm(int $city, int $firm): int
{
    $cells = array_keys(act_cells($city));
    return $cells[crc32("{$city}/f{$firm}") % count($cells)];
}

/** The block a resident lives in. act_town_folk() asks the same of the database. */
function act_cell_folk(int $city, int $userid): int
{
    $cells = array_keys(act_cells($city));
    return $cells[crc32("{$city}/{$userid}") % count($cells)];
}

/** The blocks of an act as they are: cell => row. */
function act_blocks(int $act): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT * FROM `v4_act_blocks` WHERE `act` = ? ORDER BY `cell`', [$act]) as $b) {
        foreach (['act', 'cell', 'harm', 'worst', 'fire', 'need', 'done', 'firms', 'at'] as $k) {
            $b[$k] = (int)$b[$k];
        }
        $out[$b['cell']] = $b;
    }
    return $out;
}

/** The open companies in a city with nobody but residents in them: id => block. One query, kept for a minute; string_firm_free() asks again under the lock. */
function act_town_firms(int $city): array
{
    global $db;
    static $kept = [];
    if (($kept[$city][0] ?? 0) < time() - 60) {
        $none = implode('', array_map(fn (string $t): string => " AND NOT EXISTS (SELECT 1 FROM `{$t}` AS `s` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` WHERE `s`.`firm` = `f`.`id` AND `u`.`user_level` <> 0)", ['v4_firm_staff', 'v4_firm_owed', 'v4_firm_asks']));
        $ids = array_map('intval', array_column($db->all("SELECT `f`.`id` FROM `v4_firms` AS `f` WHERE `f`.`npc` = 1 AND `f`.`state` = 'open' AND `f`.`city` = ?{$none} ORDER BY `f`.`id`", [$city]), 'id'));
        $kept[$city] = [time(), $ids ? array_combine($ids, array_map(fn (int $id): int => act_cell_firm($city, $id), $ids)) : []];
    }
    return $kept[$city][1];
}

/**
 * More harm to a block, in $points of a hundred. $fire: it is burning, and what is in it is only counted when it has burned out (act_burned()). Returns the harm there is in it now.
 * It writes the block at once. Who is hurt, who has lost a bed and which companies are the worse for it go on the list in $a['st'], so whoever calls it has to be the step, which keeps that.
 */
function act_harm(array &$a, int $cell, int $points, int $now, bool $fire = false): int
{
    global $db;
    $points = max(0, min(100, $points));
    $b = $db->transaction(function () use ($db, $a, $cell, $points, $now, $fire): ?array {
        act_get($a['id'], true);
        $b = $db->row('SELECT `harm`, `worst`, `done`, `sort` FROM `v4_act_blocks` WHERE `act` = ? AND `cell` = ? FOR UPDATE', [$a['id'], $cell]);
        if ($b === null) {
            return null;                                 // a kind that breaks nothing
        }
        $harm = min(100, (int)$b['harm'] + $points);
        // what has been done stays done, and the rest is what the harm there is now comes to
        $db->exec('UPDATE `v4_act_blocks` SET `harm` = ?, `worst` = ?, `need` = ?, `fire` = IF(?, 1, `fire`), `at` = ? WHERE `act` = ? AND `cell` = ?',
            [$harm, max($harm, (int)$b['worst']), (int)$b['done'] + ($harm > 0 ? max(5, (int)ceil($harm / 4)) : 0), $fire ? 1 : 0, $now, $a['id'], $cell]);
        return ['harm' => $harm, 'more' => $harm - (int)$b['harm'], 'sort' => (string)$b['sort']];
    });
    if ($b === null) {
        return 0;
    }
    if ($fire) {
        $a['st']['burn'][$cell] = 1;
    }
    if ($b['more'] > 0) {
        [$beds, $hurt] = act_town_cap($a);
        $part = $b['more'] / MCC_ACT_POINTS[$a['strength']] * (MCC_ACT_CROWDED[$b['sort']] ?? 1.0);
        $a['st']['hit']['beds'][$cell] = round(($a['st']['hit']['beds'][$cell] ?? 0) + $part * $beds, 2);
        if (in_array($a['kind'], MCC_ACT_HURTS, true)) {
            $a['st']['hit']['hurt'][$cell] = round(($a['st']['hit']['hurt'][$cell] ?? 0) + $part * $hurt, 2);
        }
        foreach (array_keys(act_town_firms($a['city']), $cell, true) as $firm) {
            $a['st']['hit']['firms'][$firm] = ($a['st']['hit']['firms'][$firm] ?? 0) + $b['more'];
        }
    }
    return $b['harm'];
}

/** A block has burned out. */
function act_burned(array &$a, int $cell): void
{
    global $db;
    $db->exec('UPDATE `v4_act_blocks` SET `fire` = 2 WHERE `act` = ? AND `cell` = ? AND `fire` = 1', [$a['id'], $cell]);
    unset($a['st']['burn'][$cell]);
}

/** So many more people who cannot sleep where they live, wherever in the city that is. The step's alone, as act_harm(). */
function act_displace(array &$a, int $n, int $now): void
{
    $a['st']['hit']['beds'][0] = ($a['st']['hit']['beds'][0] ?? 0) + max(0, $n);
}

/** The most people an act can put out of their beds, and the most it can hurt: by its strength, and by how many live there. */
function act_town_most(int $strength, int $homes): array
{
    [$most, $part] = MCC_ACT_BEDS[$strength];
    return [min($most, (int)ceil($homes * $part / 100)), min(MCC_ACT_HURT[$strength], 3 + intdiv($homes, MCC_ACT_HURT_SMALL))];
}

/** The same for one that is on, as it was when it began. */
function act_town_cap(array &$a): array
{
    return $a['st']['town']['most'] ??= act_town_most($a['strength'], string_homes()[$a['city']] ?? 0);
}

/* ---- when it begins, and when it goes on ---- */

/** Every block has a row from the start, where the kind is one that breaks things. */
function act_town_go(array &$a, int $now): void
{
    global $db;
    act_town_cap($a);
    if (!MCC_ACTS[$a['kind']]['harm']) {
        return;
    }
    $firms = array_count_values(act_town_firms($a['city']));
    $rows = $with = [];
    foreach (act_cells($a['city']) as $cell => $c) {
        $rows[] = '(?, ?, ?, ?, ?, ?)';
        array_push($with, $a['id'], $cell, $c['name'], $c['sort'], $firms[$cell] ?? 0, $now);
    }
    $db->exec('INSERT IGNORE INTO `v4_act_blocks` (`act`, `cell`, `name`, `sort`, `firms`, `at`) VALUES ' . implode(', ', $rows), $with);
}

/** In the last stage people begin to go home: each at a time of their own, over the first four fifths of it. */
function act_town_stage(array &$a, string $stage, int $now): void
{
    global $db;
    if ($stage !== array_key_last($a['st']['at'])) {
        return;
    }
    $long = max(3600, intdiv(($a['ends'] - $now) * 4, 5));
    $n = $db->exec("UPDATE `v4_act_folk` SET `next` = ? + CRC32(CONCAT(`userid`, '/home')) % ? WHERE `act` = ? AND `state` IN (1, 2)", [$now, $long, $a['id']]);
    $n >= 5 && act_tell($a, act_line('town_home', (string)$a['id'], ['city' => city_name($a['city'])]), 1);
}

/* ---- the pieces ---- */

/** One small thing: somebody to bed, a few companies, a few people into the school hall, onto a train or home; or, twice an hour, what is short and whose till is open. */
function act_town_piece(array &$a, int $now): bool
{
    [$at, $n] = $a['st']['town']['turn'] ?? [0, 0];
    if ($at === $now && $n >= MCC_ACT_TURNS_TOWN) {
        return false;                                    // the relief has not had its turn yet
    }
    $did = act_town_hurt($a, $now) || act_town_shops($a, $now) || act_town_beds($a, $now)
        || ($a['stage'] === array_key_last($a['st']['at']) ? act_town_back($a, $now) : act_town_off($a, $now)) || act_town_hour($a, $now);
    if ($did) {
        $a['st']['town']['turn'] = [$now, $at === $now ? $n + 1 : 1];
    }
    return $did;
}

/** The first block on a list that comes to a whole person by now, or null: [cell, how many]. */
function act_town_next(array $a, string $list, int $most): ?array
{
    foreach ($a['st']['hit'][$list] ?? [] as $cell => $n) {
        if ($n >= 1) {
            return [(int)$cell, min($most, (int)$n)];
        }
    }
    return null;
}

/**
 * Residents of a city, of one block of it (0: of any), who are at home, up and about, on no train and in no fight, whom this act has not touched yet and no player is counting on. $loose: with no post
 * and no company either, no payroll they are on and no gang they run, so that they can leave. At most $n.
 */
function act_town_folk(array $a, int $cell, int $n, bool $loose): array
{
    global $db;
    $cells = array_keys(act_cells($a['city']));
    $k = array_search($cell, $cells, true);
    [$first, $last] = act_town_ends($a['city']);
    $from = random_int($first, $last);
    $got = [];
    foreach (['>=', '<'] as $side) {                     // by number from one thrown at random onwards, and then from the beginning: no more of them are looked at than it takes
        $ids = array_map('intval', array_column($db->all("SELECT STRAIGHT_JOIN `r`.`userid` FROM `v4_residents` AS `r` FORCE INDEX (`at_home`) INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid`
            WHERE `r`.`state` = 1 AND `r`.`home` = ? AND `r`.`userid` {$side} ?" . ($k === false ? '' : " AND CRC32(CONCAT('{$a['city']}/', `r`.`userid`)) % " . count($cells) . " = {$k}") . '
                AND `u`.`location` = ? AND `u`.`user_level` = 0 AND `u`.`hospital` = 0 AND `u`.`jail` = 0 AND NOT EXISTS (SELECT 1 FROM `v4_act_folk` AS `x` WHERE `x`.`act` = ? AND `x`.`userid` = `r`.`userid`) AND ' . act_unmoved_sql($a['id']) . '
            ORDER BY `r`.`userid` LIMIT ' . 2 * $n, [$a['city'], $from, $a['city'], $a['id']]), 'userid'));
        array_push($got, ...act_town_may($ids, $loose));
        if (count($got) >= $n) {
            break;
        }
    }
    return array_slice($got, 0, $n);
}

/** The first and the last number among those who live in a city. Out of an index. */
function act_town_ends(int $city): array
{
    global $db;
    $ends = $db->row('SELECT MIN(`userid`) AS `a`, MAX(`userid`) AS `b` FROM `v4_residents` WHERE `state` = 1 AND `home` = ?', [$city]);
    return [(int)$ends['a'], max((int)$ends['a'], (int)$ends['b'])];
}

/** Those of them no player is counting on and who are in the middle of nothing, and with $loose who have nothing there to look after, in the order they came. */
function act_town_may(array $ids, bool $loose): array
{
    global $db;
    if (!$ids) {
        return [];
    }
    $in = implode(', ', array_map('intval', $ids));
    $ok = array_flip(array_map('intval', array_column($db->all("SELECT `r`.`userid` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`userid` IN ({$in}) AND `r`.`state` = 1 AND `u`.`user_level` = 0 AND `u`.`hospital` = 0 AND `u`.`jail` = 0"
        . (!$loose ? '' : ' AND NOT EXISTS (SELECT 1 FROM `v4_firm_staff` AS `lp` WHERE `lp`.`userid` = `r`.`userid`) AND NOT EXISTS (SELECT 1 FROM `v4_resident_hands` AS `lh` WHERE `lh`.`userid` = `r`.`userid`)
            AND NOT EXISTS (SELECT 1 FROM `v4_firms` AS `lf` WHERE `lf`.`owner` = `r`.`userid`) AND NOT EXISTS (SELECT 1 FROM `gangs` AS `lg` WHERE `lg`.`gangID` = `u`.`gang` AND `r`.`userid` IN (`lg`.`gangPRESIDENT`, `lg`.`gangVICEPRES`))') . ' AND ' . nation_war_free() . ' AND ' . string_flood_free_sql()), 'userid')));      // nor anybody a war has moved or called up: they would never find their way back
    $ok = array_diff_key($ok, string_busy($ids));
    return array_values(array_filter($ids, fn (int $id): bool => isset($ok[$id])));
}

/** A few of those who were hurt: into a bed for some hours, as anybody else. */
function act_town_hurt(array &$a, int $now): bool
{
    global $db;
    [$cell, $n] = act_town_next($a, 'hurt', MCC_ACT_AT_ONCE[0]) ?? [0, 0];
    if ($n < 1) {
        return false;
    }
    $a['st']['hit']['hurt'][$cell] = round($a['st']['hit']['hurt'][$cell] - $n, 2);
    $n = min($n, act_town_cap($a)[1] - ($a['st']['town']['hurt'] ?? 0));
    $ids = $n < 1 ? [] : act_town_folk($a, $cell, $n, false);
    if (!$ids) {
        return true;                                     // nobody was at home
    }
    sort($ids);
    $db->transaction(function () use ($db, &$a, $ids): void {
        act_get($a['id'], true);
        $db->all('SELECT `userid` FROM `users` WHERE `userid` IN (' . implode(', ', $ids) . ') ORDER BY `userid` FOR UPDATE');
        foreach ($ids as $id) {
            $a['st']['town']['hurt'] = ($a['st']['town']['hurt'] ?? 0) + (act_town_bed($a, $id, random_int(...MCC_ACT_BED), MCC_ACT_WARD[$a['kind']]) ? 1 : 0);
        }
        if (($a['st']['town']['hurt'] ?? 0) >= 3) {
            act_town_once($a, 'hurt', 2, ['n' => $a['st']['town']['hurt']]);
        }
        act_keep($a);
    });
    return true;
}

/** One resident of the act's city into a hospital bed for so many minutes, unless a player is counting on them by now. In a transaction that has the act's row. Whether they are in it. */
function act_town_bed(array $a, int $id, int $minutes, string $why): bool
{
    global $db;
    if (!act_town_may([$id], false) || $db->exec('UPDATE `users` SET `hospital` = ?, `hospreason` = ? WHERE `userid` = ? AND `user_level` = 0 AND `hospital` = 0 AND `jail` = 0', [$minutes, $why, $id]) !== 1) {
        return false;
    }
    $db->exec('INSERT IGNORE INTO `v4_act_folk` (`act`, `userid`, `cell`, `state`, `from_city`, `next`) VALUES (?, ?, ?, 3, ?, ?)', [$a['id'], $id, act_cell_folk($a['city'], $id), $a['city'], time() + $minutes * 60]);
    return true;
}

/** Say something about the town that is said once in an act. In the transaction that keeps what it remembers. */
function act_town_once(array &$a, string $what, int $weight, array $with = []): void
{
    if (empty($a['st']['town']['said'][$what])) {
        $a['st']['town']['said'][$what] = 1;
        act_tell($a, act_line("town_{$what}", (string)$a['id'], $with + ['city' => city_name($a['city'])]), $weight);
    }
}

/** A few companies that were hit. One in a block that is still burning waits until it has burned out; one that somebody holds, for a moment longer; and one with a player in it by now is left alone. */
function act_town_shops(array &$a, int $now): bool
{
    $some = [];
    foreach ($a['st']['hit']['firms'] ?? [] as $firm => $points) {
        if (empty($a['st']['burn'][act_cell_firm($a['city'], (int)$firm)])) {
            $some[(int)$firm] = (int)$points;
            if (count($some) === MCC_ACT_AT_ONCE[1]) {
                break;
            }
        }
    }
    foreach ($some as $firm => $points) {
        unset($a['st']['hit']['firms'][$firm]);
        big_try(function () use ($a, $firm, $points): void {
            act_get($a['id'], true);
            $f = big_firm($firm);
            if ($f !== null && $f['city'] === $a['city'] && string_firm_free($firm, true)) {
                $f['cond'] = max(min($f['cond'], MCC_ACT_FIRM_LEAST), $f['cond'] - $points * MCC_ACT_FIRM_LOSS);
                if ($points >= 10) {
                    firm_note($firm, array_filter([act_line("firm_hit_{$a['kind']}", "{$a['id']}/{$firm}", ['block' => act_cells($a['city'])[act_cell_firm($a['city'], $firm)]['name'], 'city' => city_name($a['city'])])]));
                }
                firm_save($f);
            }
            act_keep($a);
        }, function (int $at) use (&$a, $firm, $points): void {
            if ($at < time() + 600) {                    // held by somebody, and not something that would go wrong again
                $a['st']['hit']['firms'][$firm] = $points;
            }
        });
    }
    return $some !== [];
}

/** A few of those who have lost their beds: into the school hall. */
function act_town_beds(array &$a, int $now): bool
{
    global $db;
    [$cell, $n] = act_town_next($a, 'beds', MCC_ACT_AT_ONCE[2]) ?? [0, 0];
    if ($n < 1) {
        return false;
    }
    $a['st']['hit']['beds'][$cell] = round($a['st']['hit']['beds'][$cell] - $n, 2);
    $n = min($n, act_town_cap($a)[0] - ($a['st']['town']['put'] ?? 0));
    $ids = $n < 1 ? [] : act_town_folk($a, $cell, $n, true);
    if (!$ids) {
        return true;                                     // they all have an aunt
    }
    sort($ids);
    $db->transaction(function () use ($db, &$a, $ids, $cell, $now): void {
        act_get($a['id'], true);
        $last = $a['stage'] === array_key_last($a['st']['at']);
        $rows = array_map(function (int $id) use ($a, $cell, $now, $last): string {
            $asked = $last || act_lot($a, "train/{$id}", 100) < MCC_ACT_TRAIN ? $now + MCC_ACT_HALL[0] + act_lot($a, "hall/{$id}", MCC_ACT_HALL[1] - MCC_ACT_HALL[0]) : 0;
            return "({$a['id']}, {$id}, " . ($cell ?: act_cell_folk($a['city'], $id)) . ", 1, {$a['city']}, {$asked})";
        }, $ids);
        $a['st']['town']['put'] = ($a['st']['town']['put'] ?? 0) + $db->exec('INSERT IGNORE INTO `v4_act_folk` (`act`, `userid`, `cell`, `state`, `from_city`, `next`) VALUES ' . implode(', ', $rows));
        if ($a['st']['town']['put'] >= 10) {
            act_town_once($a, 'hall', 2, ['n' => $a['st']['town']['put']]);
        }
        act_keep($a);
    });
    return true;
}

/* ---- to somebody else's city, and back ---- */

/** Those of them who have been in the school hall long enough: to the city with the most room among those that will have them. Where there is none they are asked again later. */
function act_town_off(array &$a, int $now): bool
{
    global $db;
    $ids = array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_act_folk` WHERE `act` = ? AND `state` = 1 AND `next` BETWEEN 1 AND ? ORDER BY `next`, `userid` LIMIT ' . MCC_ACT_AT_ONCE[3], [$a['id'], $now]), 'userid'));
    if (!$ids) {
        return false;
    }
    $towns = array_column($db->all("SELECT `city`, `room` - `took` AS `left` FROM `v4_act_towns` WHERE `act` = ? AND `answer` IN ('help', 'take') AND `room` > `took` AND `city` <> ? ORDER BY `room` - `took` DESC, `city`", [$a['id'], $a['city']]), 'left', 'city');
    $towns = array_filter($towns, fn (int $c): bool => !act_trouble($c), ARRAY_FILTER_USE_KEY);      // they said yes before it came over them as well
    if (!$towns) {
        $db->exec('UPDATE `v4_act_folk` SET `next` = ? + `userid` % 1800 WHERE `act` = ? AND `state` = 1 AND `next` BETWEEN 1 AND ?', [$now + 3600, $a['id'], $now]);
        return true;
    }
    sort($ids);
    $db->transaction(function () use ($db, &$a, $ids, $towns, $now): void {
        act_get($a['id'], true);
        $in = implode(', ', $ids);
        $level = array_column($db->all("SELECT `userid`, `level` FROM `users` WHERE `userid` IN ({$in}) AND `user_level` = 0 AND `location` = ? ORDER BY `userid` FOR UPDATE", [$a['city']]), 'level', 'userid');
        $go = array_filter(act_town_may($ids, true), fn (int $id): bool => isset($level[$id]));
        $to = 0;
        foreach (array_keys($towns) as $c) {             // the first that lets anybody of their standing off the train
            $fit = array_values(array_filter($go, fn (int $id): bool => (int)$level[$id] >= (hall_state()[$c]['min_level'] ?? PHP_INT_MAX)));
            if ($fit) {
                [$to, $go] = [(int)$c, $fit];
                break;
            }
        }
        $sent = [];
        if ($to > 0) {
            $home = array_map('intval', array_column($db->all('SELECT `r`.`userid` FROM `v4_residents` AS `r` INNER JOIN `v4_act_folk` AS `x` ON `x`.`act` = ? AND `x`.`userid` = `r`.`userid` AND `x`.`state` = 1 WHERE `r`.`userid` IN (' . implode(', ', $go) . ') AND `r`.`home` = ? AND ' . act_unmoved_sql($a['id']) . ' ORDER BY `r`.`userid`', [$a['id'], $a['city']]), 'userid'));
            $sent = array_slice($home, 0, (int)$towns[$to]);
            if ($sent && $db->exec("UPDATE `v4_act_towns` SET `took` = `took` + ? WHERE `act` = ? AND `city` = ? AND `answer` IN ('help', 'take') AND `took` + ? <= `room`", [count($sent), $a['id'], $to, count($sent)]) !== 1) {
                $sent = [];                              // somebody there has thought better of it
            }
        }
        if ($sent) {
            $who = implode(', ', $sent);
            $db->exec("UPDATE `users` SET `location` = ? WHERE `userid` IN ({$who}) AND `user_level` = 0", [$to]);
            $db->exec("UPDATE `v4_residents` SET `home` = ? WHERE `userid` IN ({$who})", [$to]);
            $db->exec("UPDATE `v4_act_folk` SET `state` = 2, `to_city` = ?, `next` = 0 WHERE `act` = ? AND `userid` IN ({$who})", [$to, $a['id']]);
            $a['st']['town']['sent'] = ($a['st']['town']['sent'] ?? 0) + count($sent);
            $was = $a['st']['town']['to'][$to] ?? 0;
            $a['st']['town']['to'][$to] = $n = $was + count($sent);
            if ($was < MCC_ACT_CARRIAGE && $n >= MCC_ACT_CARRIAGE && count(array_filter($a['st']['town']['to'], fn (int $k): bool => $k >= MCC_ACT_CARRIAGE)) <= 3) {
                act_tell($a, act_line('town_moved', "{$a['id']}/{$to}", ['n' => $n, 'city' => city_name($a['city']), 'to' => city_name($to)]), 2);
            }
        }
        if ($rest = array_diff($ids, $sent)) {           // in bed, on a train, with something to lose by now, or in nobody's good books
            $db->exec('UPDATE `v4_act_folk` SET `next` = ? WHERE `act` = ? AND `state` = 1 AND `userid` IN (' . implode(', ', $rest) . ')', [$now + 3 * 3600, $a['id']]);
        }
        act_keep($a);
    });
    return true;
}

/** Home, a few at a time. Those from the school hall when their street is half mended; those from another city unless they have found something there, or would rather not. */
function act_town_back(array &$a, int $now): bool
{
    global $db;
    $due = $db->all('SELECT `x`.`userid`, `x`.`state`, `x`.`to_city`, COALESCE(`b`.`harm`, 0) AS `harm` FROM `v4_act_folk` AS `x` LEFT JOIN `v4_act_blocks` AS `b` ON `b`.`act` = `x`.`act` AND `b`.`cell` = `x`.`cell`
        WHERE `x`.`act` = ? AND `x`.`state` IN (1, 2) AND `x`.`next` <= ? ORDER BY `x`.`userid` LIMIT ' . MCC_ACT_AT_ONCE[2], [$a['id'], $now]);
    if (!$due) {
        return false;
    }
    $wait = array_column(array_filter($due, fn (array $d): bool => (int)$d['harm'] >= 50 && $now < $a['ends'] - 7200), 'userid');
    if ($wait) {                                         // there is no roof on it yet
        $db->exec('UPDATE `v4_act_folk` SET `next` = ? WHERE `act` = ? AND `userid` IN (' . implode(', ', array_map('intval', $wait)) . ')', [min($now + 4 * 3600, $a['ends'] - 7200), $a['id']]);
    }
    act_town_return($a, array_filter($due, fn (array $d): bool => !in_array($d['userid'], $wait, true)), $now, false);
    return true;
}

/** These go home or stay. $end: it is over, and nobody is asked twice. $rows: from v4_act_folk, by number. */
function act_town_return(array &$a, array $rows, int $now, bool $end): void
{
    global $db;
    $hall = array_map('intval', array_column(array_filter($rows, fn (array $d): bool => (int)$d['state'] === 1), 'userid'));
    $away = array_map('intval', array_column(array_filter($rows, fn (array $d): bool => (int)$d['state'] === 2), 'to_city', 'userid'));
    if (!$hall && !$away) {
        return;
    }
    $db->transaction(function () use ($db, &$a, $hall, $away, $now, $end): void {
        act_get($a['id'], true);
        $set = fn (array $ids, int $state): int => $ids ? $db->exec('UPDATE `v4_act_folk` SET `state` = ?, `next` = 0 WHERE `act` = ? AND `state` IN (1, 2) AND `userid` IN (' . implode(', ', $ids) . ')', [$state, $a['id']]) : 0;
        $set($hall, 4);
        if ($away) {
            $in = implode(', ', array_keys($away));
            $db->all("SELECT `userid` FROM `users` WHERE `userid` IN ({$in}) ORDER BY `userid` FOR UPDATE");
            $where = array_column($db->all("SELECT `r`.`userid`, `r`.`home`, `u`.`location`, `u`.`hospital`, `u`.`jail`, `g`.`city` AS `crew` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid`
                LEFT JOIN `v4_resident_gangs` AS `g` ON `g`.`gang` = `u`.`gang` AND `u`.`gang` > 0 WHERE `r`.`userid` IN ({$in})"), null, 'userid');
            $may = array_flip(act_town_may(array_keys($away), true));
            $busy = string_busy(array_keys($away));
            $back = $stay = $later = [];
            foreach ($away as $id => $to) {
                $w = $where[$id] ?? null;
                if ($w === null || (int)$w['home'] !== $to || (int)$w['crew'] === $to || act_lot($a, "stays/{$id}", 100) < MCC_ACT_STAYS) {
                    $stay[] = $id;                       // they like it there, have a gang there, or have moved on of their own accord
                } elseif (isset($busy[$id]) || (int)$w['hospital'] > 0 || (int)$w['jail'] > 0) {
                    $end ? $stay[] = $id : $later[] = $id;
                } else {
                    isset($may[$id]) ? $back[$id] = $to : $stay[] = $id;      // a post, a company or somebody who counts on them: they live there now
                }
            }
            if ($back) {
                $who = implode(', ', array_keys($back));
                $db->exec("UPDATE `users` AS `u` INNER JOIN `v4_act_folk` AS `x` ON `x`.`act` = ? AND `x`.`userid` = `u`.`userid` AND `x`.`to_city` = `u`.`location` SET `u`.`location` = ? WHERE `u`.`userid` IN ({$who}) AND `u`.`user_level` = 0", [$a['id'], $a['city']]);
                $db->exec("UPDATE `v4_residents` SET `home` = ? WHERE `userid` IN ({$who})", [$a['city']]);
                $set(array_keys($back), 4);
            }
            $set($stay, 5);
            $later && $db->exec('UPDATE `v4_act_folk` SET `next` = ? WHERE `act` = ? AND `userid` IN (' . implode(', ', $later) . ')', [$now + 3600, $a['id']]);
        }
        act_keep($a);
    });
}

/* ---- what is short, and whose till is open ---- */

/** Twice an hour, by the clock: what is short, who is out of hospital, and whether somebody helps themselves. A game that stood still does it once. */
function act_town_hour(array &$a, int $now): bool
{
    global $db;
    $tick = intdiv($now - $a['began'], 1800);
    $was = $a['st']['town']['tick'] ?? 0;
    if ($tick <= $was) {
        return false;
    }
    $a['st']['town']['tick'] = $tick;
    $db->transaction(function () use ($db, &$a, $now, $was, $tick): void {
        $is = act_get($a['id'], true);
        $db->exec('UPDATE `v4_act_folk` SET `state` = 4, `next` = 0 WHERE `act` = ? AND `state` = 3 AND `next` <= ?', [$a['id'], $now]);
        act_town_drift($a, $is, min(4, $tick - $was));
        act_keep($a);
    });
    act_town_loot($a, $now);
    return true;
}

/** `short` goes a little towards what the stage makes of it. $is: the row as it is. What others have done about it since the last look counts for some hours. In a transaction, with the row. */
function act_town_drift(array &$a, array $is, int $ticks): void
{
    global $db;
    $of = MCC_ACT_SHORT[$a['kind']][$a['stage']] ?? 0;
    if (MCC_ACTS[$a['kind']]['short'] === '') {
        return;
    }
    if (in_array($a['kind'], ['fire', 'quake'], true)) {
        $n = (int)$db->value('SELECT COUNT(*) FROM `v4_act_folk` WHERE `act` = ? AND `state` = 1', [$a['id']], 0);
        $of += intdiv(50 * $n, max(1, act_town_cap($a)[0]));
    }
    $to = min(95, (int)round($of * MCC_ACT_SHORT_BY[$a['strength']]));
    [$last, $ease] = $a['st']['town']['short'] ?? [$is['short'], 0.0];
    $ease = min(60.0, max(0.0, $ease + $last - $is['short'])) - 1.0 * $ticks;
    $to = max(0, $to - (int)max(0, $ease));
    $by = max(-MCC_ACT_DRIFT * $ticks / 2, min(MCC_ACT_DRIFT * $ticks / 2, $to - $is['short']));
    $by = (int)$by;
    $by !== 0 && act_count($a['id'], 'short', $by);
    $a['short'] = max(0, min(100, $is['short'] + $by));
    $a['st']['town']['short'] = [$a['short'], round(max(0.0, $ease), 1)];
}

/** How short it is, in words. '' where nothing is. */
function act_shortage(array $a): string
{
    $what = MCC_ACTS[$a['kind']]['short'] ?? '';
    return $what === '' ? '' : match (true) {
        $a['short'] < 10 => "Enough {$what} to go round",
        $a['short'] < 30 => ucfirst($what) . ' for those who ask early',
        $a['short'] < 55 => "A queue for {$what}",
        $a['short'] < 80 => "Very little in the way of {$what}, and everybody knows somebody who has some",
        default => "No {$what} to be had for money or kindness",
    };
}

/** Somebody may help themselves to a till: likelier the shorter things are and the more is broken, and less so for every turn of watch anybody has stood lately. */
function act_town_loot(array &$a, int $now): void
{
    global $db;
    $t = &$a['st']['town'];
    $watch = round(0.96 * (float)($t['watch'][1] ?? 0) + max(0, $a['watch'] - (int)($t['watch'][0] ?? 0)), 1);       // what was stood this morning is half forgotten by night
    $t['watch'] = [$a['watch'], $watch];
    $day = firm_today($now);
    [$on, $n] = $t['loots'] ?? [$day, 0];
    $n = $on === $day ? $n : 0;
    if (!in_array('loot', MCC_ACTS[$a['kind']]['stages'][$a['stage']][2] ?? [], true) || $n >= MCC_ACT_LOOT[2] * $a['strength']) {
        return;
    }
    $blocks = act_blocks($a['id']);
    $harm = $blocks ? array_sum(array_column($blocks, 'harm')) / count($blocks) : 0;
    $base = 6 * $a['strength'] + $a['short'] / 4 + $harm / 3;
    $tick = (int)$t['tick'];
    $roll = act_lot($a, "loot/{$tick}", 100);
    if ($roll >= $base) {
        return;
    }
    // a broken street before a whole one
    $firms = array_filter(act_town_firms($a['city']), fn (int $cell): bool => ($blocks[$cell]['harm'] ?? 0) >= 20) ?: act_town_firms($a['city']);
    $thief = $firms ? act_town_thief($a, $tick) : null;
    if ($thief === null) {
        return;
    }
    $firm = array_keys($firms)[act_lot($a, "till/{$tick}", count($firms))];
    $foiled = $roll >= $base * MCC_ACT_LOOT_WATCH / (MCC_ACT_LOOT_WATCH + $watch);
    $t['loots'] = [$day, $n + 1];
    unset($t);                                           // or what is kept would change with it
    $kept = $a;
    if (!big_try(function () use (&$a, $firm, $thief, $foiled, $now): void {
        act_town_help_yourself($a, $firm, $thief, $foiled, $now);
        act_keep($a);
    }, fn () => null)) {
        $a = $kept;
    }
}

/** A resident of the city with the temper for it, found from a number thrown for the hour onwards, and not one of the last who did. */
function act_town_thief(array $a, int $tick): ?array
{
    global $db;
    [$first, $last] = act_town_ends($a['city']);
    $from = $first + act_lot($a, "thief/{$tick}", $last - $first + 1);
    $known = array_map('intval', $a['st']['town']['thieves'] ?? []);
    foreach (['>=', '<'] as $side) {
        $some = array_column($db->all("SELECT STRAIGHT_JOIN `r`.`userid`, `u`.`username` FROM `v4_residents` AS `r` FORCE INDEX (`at_home`) INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`state` = 1 AND `r`.`home` = ? AND `r`.`userid` {$side} ? AND `r`.`temper` IN ('hot', 'sly')
            AND `u`.`location` = ? AND `u`.`user_level` = 0 AND `u`.`hospital` = 0 AND `u`.`jail` = 0 ORDER BY `r`.`userid` LIMIT 12", [$a['city'], $from, $a['city']]), 'username', 'userid');
        $some = array_diff_key($some, array_flip($known));
        if ($ids = act_town_may(array_keys($some), false)) {
            return ['id' => $ids[0], 'name' => resident_plain((string)$some[$ids[0]])];
        }
    }
    return null;
}

/** The till, or the watch. In a transaction: the act, the company, the person. What a company needs for its wages is left in it. */
function act_town_help_yourself(array &$a, int $firm, array $thief, bool $foiled, int $now): void
{
    global $db;
    act_get($a['id'], true);
    $f = big_firm($firm);
    if ($f === null || $f['city'] !== $a['city'] || !string_firm_free($firm, true)) {
        return;
    }
    $take = min(MCC_ACT_LOOT[1], $f['till'] - big_floor($f), intdiv($f['till'] * MCC_ACT_LOOT[0], 100));
    if ($take < 50 || $db->value('SELECT 1 FROM `users` WHERE `userid` = ? AND `user_level` = 0 AND `hospital` = 0 AND `jail` = 0 FOR UPDATE', [$thief['id']]) === null || !act_town_may([$thief['id']], false)) {
        return;
    }
    $t = &$a['st']['town'];
    $with = ['name' => $thief['name'], 'firm' => big_name($f['name']), 'city' => city_name($a['city'])];
    $seed = "{$a['id']}/{$t['tick']}";
    $t['thieves'] = array_slice([...($t['thieves'] ?? []), $thief['id']], -8);
    $tell = ($t['told'] ?? 0) <= $now - MCC_ACT_LOOT_TELL;
    if ($foiled) {
        $t['foiled'] = ($t['foiled'] ?? 0) + 1;
        if ($t['foiled'] <= MCC_ACT_LOOT_CELLS) {
            resident_jailed($thief['id'], random_int(60, 180), 'Was found in somebody else\'s shop with a bag');
        }
        $line = act_line('town_loot_caught', $seed, $with);
    } else {
        $f['till'] -= $take;
        firm_book($firm, ['losses' => $take]);
        firm_note($firm, array_filter([act_line('firm_looted', "{$seed}/{$firm}", $with)]));
        firm_save($f);
        if (!resident_pay($thief['id'], $take, 'firms')) {
            act_no('They have no pocket to put it in.');
        }
        $t['looted'] = ($t['looted'] ?? 0) + $take;
        $t['tills'] = ($t['tills'] ?? 0) + 1;
        $line = act_line('town_loot', $seed, $with);
    }
    if ($tell) {
        $t['told'] = $now;
        act_tell($a, $line, 2, ['who' => $thief['id'], 'firm' => $firm, 'amount' => $foiled ? 0 : $take]);
    }
}

/* ---- trade ---- */

/** A good or a bad day for the companies of residents in a city, a few at a time: true while there are more to see to today. As string_feed(). A bad one leaves out whoever has a player at a post. */
function act_feed(array &$a, int $city, int $percent, int $now): bool
{
    global $db;
    $today = firm_today($now);
    [$day, $upto] = $a['st']['fed'][$city] ?? [0, 0];
    if ($percent === 0 || ($day >= $today && $upto < 0)) {
        return false;
    }
    $upto = $day < $today ? 0 : $upto;
    $next = array_map('intval', array_column($db->all("SELECT `id` FROM `v4_firms` WHERE `npc` = 1 AND `state` = 'open' AND `city` = ? AND `id` > ? ORDER BY `id` LIMIT " . MCC_ACT_FEED, [$city, $upto]), 'id'));
    foreach ($next as $id) {                             // each by itself: one that somebody holds has an ordinary day, and the rest do not wait for it
        $a['st']['fed'][$city] = [$today, $id];
        big_try(function () use ($a, $id, $percent): void {
            act_get($a['id'], true);
            $f = big_firm($id);
            if ($f === null || ($percent < 0 && !string_firm_free($id, true))) {
                return;
            }
            $f['st']['boost'][] = [$percent < 0 && $f['till'] < big_floor($f) ? intdiv($percent, 2) : $percent, 1];
            firm_save($f);
            act_keep($a);
        }, fn () => null);
    }
    $a['st']['fed'][$city] = [$today, count($next) < MCC_ACT_FEED ? -1 : end($next)];
    return true;
}

/* ---- it is over ---- */

/** Whoever is not home yet goes now, or stays; and what was still on the list is forgotten. In the transaction that ends it, which has the row. */
function act_town_over(array &$a, string $how): void
{
    global $db;
    $a['st']['hit'] = [];
    act_town_return($a, $db->all('SELECT `userid`, `state`, `to_city` FROM `v4_act_folk` WHERE `act` = ? AND `state` IN (1, 2) ORDER BY `userid`', [$a['id']]), time(), true);
    $db->exec('UPDATE `v4_act_folk` SET `state` = 4, `next` = 0 WHERE `act` = ? AND `state` = 3', [$a['id']]);
    $stay = array_map('intval', array_column($db->all('SELECT `to_city`, COUNT(*) AS `n` FROM `v4_act_folk` WHERE `act` = ? AND `state` = 5 AND `from_city` = ? GROUP BY `to_city` ORDER BY `n` DESC, `to_city`', [$a['id'], $a['city']]), 'n', 'to_city'));
    $a['st']['town']['stayed'] = array_sum($stay);
    $stay && act_tell($a, act_line('town_stay', (string)$a['id'], ['n' => array_sum($stay), 'city' => city_name($a['city']), 'to' => city_name((int)array_key_first($stay))]), 2, ['amount' => array_sum($stay)]);
}
