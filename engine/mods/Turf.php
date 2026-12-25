<?php
declare(strict_types=1);

/**
 * Gang territory. Every city is turf. A gang's members earn influence for their gang in whichever city they are in:
 * a point for each successful crime, five for each fight won. Through the week the gang with the most influence in a
 * city holds it; when the week ends (Monday, 00:00 server time) each city pays its holder's vault, and the count
 * starts again.
 *
 * So turf is held by turning up and being active there, it can change hands any day, and a small gang can take a
 * quiet city from a big one that is busy elsewhere.
 *
 * A city pays in full whoever turns up for it, and not whoever passes through (turf_shares()): a gang has the whole of it for as many cities as
 * it has people, who count for one city between all the gangs they are in, for any city where MCC_TURF_PEOPLE of them did something, and for a good week's work. For less it has a part.
 *
 * Under that lies the street map (engine/mods/Rackets.php): each city is ten blocks, and a gang whose members hold some
 * of them is paid a share for each on the same Monday, whoever holds the city. The two parts together come to what the
 * city alone used to pay, so a gang has to have both to see all of it.
 */
const MCC_TURF_POINTS = ['crimes' => 1, 'fights_won' => 5];
const MCC_TURF_ALSO = ['load' => 3, 'train' => 5];         // for each of the gang on a load that gets in (Convoy.php), or on a train that goes their way (Rail.php). Tills are in Rackets.php, nights in Siege.php
const MCC_TURF_MIN_POINTS = 10;            // a city with less influence than this is held by nobody
const MCC_TURF_PAY_BASE = 30000;           // weekly payout to the holder's vault...
const MCC_TURF_PAY_PER_LEVEL = 3000;       // ...plus this for each level a player must be to enter the city
const MCC_TURF_BLOCK_PAY = [2000, 200];    // the same for each of its ten blocks, to the gang whose member holds it
const MCC_TURF_BLOCK_HOURS = 24;           // held at least this long by then
const MCC_TURF_PAY_CRYSTALS = 10;
const MCC_TURF_PEOPLE = 5;                 // this many different people in a city...
const MCC_TURF_WORK = 300;                 // ...or this much influence there is a whole payout, and less is a part of one

/** The week a moment falls in, as "2026-W46" (weeks start on Monday). */
function turf_week(?int $now = null): string
{
    return date('o-\WW', $now ?? time());
}

function turf_week_left(?int $now = null): int
{
    $now ??= time();
    return max(0, (int)strtotime('next monday', strtotime(date('Y-m-d', $now))) - $now);
}

function turf_payout(int $min_level): array
{
    return ['money' => MCC_TURF_PAY_BASE + MCC_TURF_PAY_PER_LEVEL * max(1, $min_level), 'crystals' => MCC_TURF_PAY_CRYSTALS];
}

/** What one block of a city is worth to its holder's gang on a Monday. */
function turf_block_pay(int $min_level): int
{
    return MCC_TURF_BLOCK_PAY[0] + MCC_TURF_BLOCK_PAY[1] * max(1, $min_level);
}

/** What the streets would pay each gang now: [gang => ['blocks', 'money']]. One query. */
function turf_streets(?int $now = null): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT `u`.`gang`, `c`.`cityminlevel`, COUNT(*) AS `n` FROM `v4_blocks` AS `b` INNER JOIN `users` AS `u` ON `u`.`userid` = `b`.`userid` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `u`.`gang`
                       INNER JOIN `cities` AS `c` ON `c`.`cityid` = `b`.`city` WHERE `b`.`userid` > 0 AND `u`.`gang` > 0 AND `b`.`since` <= ? GROUP BY `u`.`gang`, `c`.`cityid`, `c`.`cityminlevel`', [($now ?? time()) - MCC_TURF_BLOCK_HOURS * 3600]) as $r) {
        $gang = (int)$r['gang'];
        $out[$gang] ??= ['blocks' => 0, 'money' => 0];
        $out[$gang]['blocks'] += (int)$r['n'];
        $out[$gang]['money'] += (int)$r['n'] * turf_block_pay((int)$r['cityminlevel']);
    }
    return $out;
}

/** Add influence for a gang in a city this week. $by is the player who earned it, so that their gang can see who did (TurfPlan.php); 0 for the gang as a whole. */
function turf_add(int $city, int $gang, int $points, ?string $week = null, int $by = 0): void
{
    global $db;
    if ($city > 0 && $gang > 0 && $points > 0) {
        $db->run('INSERT INTO `v3_turf` (`city`, `gang`, `week`, `points`) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE `points` = `points` + VALUES(`points`)', [$city, $gang, $week ?? turf_week(), $points]);
        turf_name($city, $gang, $points, $week ?? turf_week(), $by);
    }
}

/** A counter moved: if it is one that earns influence and the player is in a gang, credit their gang where they stand. */
function turf_progress(int $userid, string $stat, int $added, int $total): void
{
    global $db, $ir;
    if (!isset(MCC_TURF_POINTS[$stat]) || $added <= 0) {
        return;
    }
    $who = isset($ir['userid']) && (int)$ir['userid'] === $userid ? $ir : $db->row('SELECT `gang`, `location` FROM `users` WHERE `userid` = ?', [$userid]);
    if ($who !== null && (int)$who['gang'] > 0) {
        turf_add((int)$who['location'], (int)$who['gang'], MCC_TURF_POINTS[$stat] * $added, null, $userid);
    }
}

/**
 * Every city with its standings for a week: [city id => ['name', 'min_level', 'payout', 'holder' => gang row or null,
 * 'top' => [['gang', 'name', 'points'], ...]]]. The holder is the top gang if it has enough influence; a tie goes to
 * the gang with the lower id (the older gang), so the answer is always the same.
 */
function turf_standings(?string $week = null, int $top = 3, ?array &$points = null): array
{
    global $db;
    $week ??= turf_week();
    $out = [];
    foreach ($db->all('SELECT `c`.`cityid`, `c`.`cityname`, `c`.`cityminlevel`, `p`.`gang` AS `g0`, `p`.`name` AS `n0`, `p`.`since` AS `s0`, `q`.`gang` AS `g1`, `q`.`name` AS `n1`, `q`.`since` AS `s1` FROM `cities` AS `c`
                       LEFT JOIN `v4_precincts` AS `p` ON `p`.`id` = `c`.`cityid` * 10 LEFT JOIN `v4_precincts` AS `q` ON `q`.`id` = `c`.`cityid` * 10 + 1 ORDER BY `c`.`cityminlevel`, `c`.`cityid`') as $c) {
        $out[(int)$c['cityid']] = ['name' => $c['cityname'], 'min_level' => (int)$c['cityminlevel'], 'payout' => turf_payout((int)$c['cityminlevel']), 'holder' => null, 'top' => [],
            'precincts' => [['gang' => (int)$c['g0'], 'name' => (string)$c['n0'], 'since' => (int)$c['s0']], ['gang' => (int)$c['g1'], 'name' => (string)$c['n1'], 'since' => (int)$c['s1']]]];           // who took them from the mob (Siege.php), 0 for nobody
    }
    foreach ($db->all('SELECT `t`.`city`, `t`.`gang`, `t`.`points`, `g`.`gangNAME` FROM `v3_turf` AS `t` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `t`.`gang`
                       WHERE `t`.`week` = ? ORDER BY `t`.`city`, `t`.`points` DESC, `t`.`gang`', [$week]) as $r) {
        $city = (int)$r['city'];
        $points[(int)$r['gang']][$city] = (int)$r['points'];              // everybody's, for whoever asks
        if (!isset($out[$city])) {
            continue;
        }
        $row = ['gang' => (int)$r['gang'], 'name' => $r['gangNAME'], 'points' => (int)$r['points']];
        if (!$out[$city]['top'] && $row['points'] >= MCC_TURF_MIN_POINTS) {
            $out[$city]['holder'] = $row;
        }
        if (count($out[$city]['top']) < $top) {
            $out[$city]['top'][] = $row;
        }
    }
    return $out;
}

/**
 * How much of its payout each city brings whoever holds it: [gang => [city => 0 to 1]], for every gang that holds one. $cities is from turf_standings()
 * for that week. A city pays in full for one person who earned something for its gang in any city the gang holds, and one person stands for one city, whatever they
 * call themselves and however many gangs they are in: the cities where the most was done choose first. So does one that was won by a gang as a whole, with
 * nobody's name on it. Any other pays for the people who did something there, or for the work, whichever comes to more. Residents' gangs are left as they are.
 */
function turf_shares(string $week, array $cities): array
{
    global $db;
    $held = array_filter($cities, fn (array $c): bool => $c['holder'] !== null);
    $out = [];
    foreach ($held as $city => $c) {
        $out[$c['holder']['gang']][$city] = 1.0;
    }
    if (!$out) {
        return [];
    }
    $in = implode(', ', array_fill(0, count($out), '?'));
    $folk = array_map('intval', array_column($db->all("SELECT `gang` FROM `v4_resident_gangs` WHERE `gang` IN ({$in})", array_keys($out)), 'gang'));
    $held = array_filter($held, fn (array $c): bool => !in_array($c['holder']['gang'], $folk, true));
    if (!$held) {
        return $out;
    }
    $rows = array_filter($db->all("SELECT `gang`, `city`, `userid`, `points` FROM `v4_turf_by` WHERE `week` = ? AND `gang` IN ({$in})", [$week, ...array_keys($out)]),
        fn (array $r): bool => ($held[(int)$r['city']]['holder']['gang'] ?? 0) === (int)$r['gang']);
    $hands = accounts_hands(array_column($rows, 'userid'));
    $did = $named = $of = $own = [];
    foreach ($rows as $r) {
        $own[(int)$r['gang']][] = (int)$r['userid'];
    }
    $own = array_map('accounts_hands', $own);        // who did something is counted within the gang: at a crowd's address another gang's people do not use up the number there
    foreach ($rows as $r) {
        [$city, $gang, $id] = [(int)$r['city'], (int)$r['gang'], (int)$r['userid']];
        $did[$city][$own[$gang][$id]] = true;
        $of[$gang][$hands[$id]] = $hands[$id];
        $named[$city] = ($named[$city] ?? 0) + (int)$r['points'];
    }
    uksort($held, fn (int $a, int $b): int => [$held[$b]['holder']['points'], $held[$b]['payout']['money'], $a] <=> [$held[$a]['holder']['points'], $held[$a]['payout']['money'], $b]);
    $stands = [];                                    // who stands for which city: hand => city
    /** Find somebody of the gang's to stand for this city, asking those who stand for another whether somebody else can. */
    $find = function (int $city, array &$asked) use (&$find, &$stands, $held, $of): bool {
        foreach ($of[$held[$city]['holder']['gang']] ?? [] as $hand) {
            if (!isset($asked[$hand])) {
                $asked[$hand] = true;
                if (!isset($stands[$hand]) || $find($stands[$hand], $asked)) {
                    $stands[$hand] = $city;
                    return true;
                }
            }
        }
        return false;
    };
    foreach ($held as $city => $c) {
        $asked = [];
        if ($c['holder']['points'] - ($named[$city] ?? 0) < MCC_TURF_MIN_POINTS && !$find($city, $asked)) {
            $out[$c['holder']['gang']][$city] = min(1.0, max(count($did[$city] ?? []) / MCC_TURF_PEOPLE, $c['holder']['points'] / MCC_TURF_WORK));
        }
    }
    return $out;
}

/** A payout, or the part of it that is due. */
function turf_part(array $payout, float $share): array
{
    return array_map(fn (int $n): int => (int)floor($n * $share + 0.0001), $payout);
}

/**
 * Pay out the week that has ended, if it has not been paid. One request claims the job; the rest carry on.
 * Returns the number of cities paid.
 */
function turf_settle(?int $now = null): int
{
    global $db;
    $now ??= time();
    $this_week = turf_week($now);
    $last = (string)$db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_turf_week'", [], '');
    if ($last === $this_week) {
        return 0;
    }
    // the first week the game has this feature there is nothing to pay yet
    if (!owed_close('engine_turf_week', $last, $this_week, 'turf', $last === '' ? null : $last) || $last === '') {
        return 0;
    }
    owed_pay('turf', $last);
    return (int)$db->value('SELECT COUNT(*) FROM `v3_turf_wins` WHERE `week` = ?', [$last], 0);
}

/** Pay everybody who held something in a week that is over, and has not been paid. True when nobody is left out (engine/mods/Owed.php). */
function turf_pay(string $last): bool
{
    global $db;
    $all = true;
    $cities = turf_standings($last, 1);
    $shares = turf_shares($last, $cities);
    foreach ($cities as $city => $c) {
        if ($c['holder'] === null) {
            continue;
        }
        $share = $shares[$c['holder']['gang']][$city];
        $c['payout'] = turf_part($c['payout'], $share);
        $all = backstage(fn () => $db->transaction(function () use ($db, $city, $c, $last, $share): bool {
            if ($db->exec('INSERT IGNORE INTO `v3_turf_wins` (`week`, `city`, `gang`, `points`, `money`, `crystals`) VALUES (?, ?, ?, ?, ?, ?)',
                    [$last, $city, $c['holder']['gang'], $c['holder']['points'], $c['payout']['money'], $c['payout']['crystals']]) !== 1) {
                return true;                 // there is a receipt: they have been paid
            }
            vault_give($c['holder']['gang'], $c['payout']['money'], $c['payout']['crystals']);
            $db->insert('gangevents', ['gevGANG' => $c['holder']['gang'], 'gevTIME' => time(),
                'gevTEXT' => 'The gang held ' . e($c['name']) . ' last week. ' . money_formatter($c['payout']['money']) . " and {$c['payout']['crystals']} gold have been paid into the vault." . ($share < 1 ? ' With more of you there it would have been more.' : '')]);
            return true;
        }), false) && $all;
    }
    foreach (turf_streets(time()) as $gang => $s) {
        $all = backstage(fn () => $db->transaction(function () use ($db, $gang, $s, $last): bool {
            if ($db->exec('INSERT IGNORE INTO `v4_block_pay` (`week`, `gang`, `blocks`, `money`) VALUES (?, ?, ?, ?)', [$last, $gang, $s['blocks'], $s['money']]) === 1) {
                vault_give($gang, $s['money']);
                $db->insert('gangevents', ['gevGANG' => $gang, 'gevTIME' => time(), 'gevTEXT' => "The streets paid their share: {$s['blocks']} " . ($s['blocks'] === 1 ? 'block' : 'blocks') . ' in the hands of the gang, and ' . money_formatter($s['money']) . ' into the vault.']);
            }
            return true;
        }), false) && $all;
    }
    $all = turf_tell($last) && $all;           // and everybody hears how their gang's week went (TurfPlan.php)
    if ($all) {                        // while somebody is owed, the standings say who
        $db->exec('DELETE FROM `v3_turf` WHERE `week` < ?', [date('o-\WW', strtotime('-8 weeks'))]);
        turf_forget(date('o-\WW', strtotime('-8 weeks')));
    }
    return $all;
}

progress_listen('turf_progress');
