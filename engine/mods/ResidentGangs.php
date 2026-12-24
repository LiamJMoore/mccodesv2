<?php
declare(strict_types=1);

/**
 * LMCodes: gangs run by residents: up to five, each with a charter in engine/residents/words.php. A player can apply to
 * one and is judged by its own rules. They hold a little turf, quarrel with one another and sometimes with a players'
 * gang, and give way: with no residents left to run it, a gang goes to its longest-serving player, or closes.
 *
 * Their points on the map are capped at MCC_RESIDENT_TURF a week, about what one player earns in an evening of crimes,
 * and what the city pays them for holding it is spent, not kept. They are left out of the lists of the best gangs.
 */
const MCC_RESIDENT_GANG_FROM = 40;         // residents there must be before they start one, and that many again for each further one, by halves
const MCC_RESIDENT_GANG_SIZE = 6;
const MCC_RESIDENT_GANG_ROOM = 12;
const MCC_RESIDENT_TURF = 24;              // influence one of their gangs gathers in a week (10 are needed to hold a city; a crime is 1, a fight 5)
const MCC_RESIDENT_VAULT = 50000;          // what they keep in the vault besides what players have put in
const MCC_RESIDENT_FEUD = [4 * 86400, 9 * 86400];   // from one war to the next
const MCC_RESIDENT_FEUD_RESPECT = 150;     // they do not start on a players' gang with less than this, or with fewer than three people about

function resident_charter(string $key): ?array
{
    return resident_words()['gangs'][$key] ?? null;
}

/** Start a gang if there are enough of them for one more, or bring one up to strength. */
function resident_gangs_form(int $here): void
{
    global $db;
    $have = $db->all('SELECT `x`.`gang`, `x`.`charter`, `x`.`city`, (SELECT COUNT(*) FROM `users` AS `u` WHERE `u`.`gang` = `x`.`gang` AND `u`.`user_level` = 0) AS `n` FROM `v4_resident_gangs` AS `x` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang`');
    foreach ($have as $g) {
        if ((int)$g['n'] < MCC_RESIDENT_GANG_SIZE && random_int(1, 4) === 1) {
            $id = (int)$db->value('SELECT `r`.`userid` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`state` = 1 AND `r`.`home` = ? AND `u`.`gang` = 0 ORDER BY RAND() LIMIT 1', [(int)$g['city']], 0);
            if ($id > 0) {
                $db->transaction(function () use ($db, $id, $g): void {
                    $db->exec('UPDATE `users` SET `gang` = ?, `daysingang` = 0 WHERE `userid` = ? AND `gang` = 0', [(int)$g['gang'], $id]);
                    gang_log((int)$g['gang'], gang_player_link($id, (string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$id])) . ' was taken in.');
                });
            }
            return;
        }
    }
    $words = resident_words()['gangs'];
    if (count($have) >= count($words) || $here < MCC_RESIDENT_GANG_FROM * (1 + count($have) / 2)) {
        return;
    }
    $city = $db->row('SELECT `r`.`home`, COUNT(*) AS `n` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`state` = 1 AND `u`.`gang` = 0
        GROUP BY `r`.`home` HAVING `n` >= 4 ORDER BY (SELECT COUNT(*) FROM `v4_resident_gangs` AS `x` WHERE `x`.`city` = `r`.`home`), `n` DESC LIMIT 1');
    if ($city === null) {
        return;
    }
    $left = array_values(array_diff(array_keys($words), array_column($have, 'charter')));
    $key = $left[random_int(0, count($left) - 1)];
    [$name, $tag, $about, , $level] = $words[$key];
    $full = "{$name} (residents)";
    $who = array_map('intval', array_column($db->all('SELECT `u`.`userid` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`state` = 1 AND `r`.`home` = ? AND `u`.`gang` = 0 ORDER BY `u`.`level` >= ? DESC, `u`.`level` DESC LIMIT ' . MCC_RESIDENT_GANG_SIZE, [(int)$city['home'], $level]), 'userid'));
    if ($db->value('SELECT 1 FROM `gangs` WHERE `gangNAME` = ? LIMIT 1', [e($full)]) !== null) {
        return;
    }
    $db->transaction(function () use ($db, $who, $full, $tag, $about, $key, $city): void {
        $gang = $db->insert('gangs', ['gangNAME' => e($full), 'gangPREF' => $tag, 'gangDESC' => nl2br(e($about . "\n\nThis gang is run by residents, who are played by the computer. Players can join it.")), 'gangRESPECT' => MCC_GANG_START_RESPECT, 'gangPRESIDENT' => $who[0], 'gangVICEPRES' => $who[1], 'gangCAPACITY' => MCC_RESIDENT_GANG_ROOM, 'gangAMENT' => '']);
        $db->insert('v4_gang', ['gang' => $gang, 'week' => turf_week()]);
        $db->exec('UPDATE `users` SET `gang` = ?, `daysingang` = 0 WHERE `userid` IN (' . implode(', ', array_fill(0, count($who), '?')) . ')', [$gang, ...$who]);
        $db->insert('v4_resident_gangs', ['gang' => $gang, 'charter' => $key, 'city' => (int)$city['home'], 'made' => time(), 'feud' => time() + random_int(...MCC_RESIDENT_FEUD)]);
        resident_news('gang', $who[0], "founded a gang: {$full}", (int)$city['home'], 3, 0, $gang);
    });
    unset($GLOBALS['mcc_pact_manners']);
}

/** The president's business: one thing at a time. $gang is its row in v4_resident_gangs. Returns whether there was any. */
function resident_gang_turn(array $gang, array $u): bool
{
    global $db;
    [$g, $id, $city] = [(int)$gang['gang'], (int)$u['userid'], (int)$gang['city']];
    $c = resident_charter((string)$gang['charter']);
    foreach (array_slice(gang_applications($g), 0, 1) as $a) {
        $them = (int)$a['userid'];
        $likes = (int)$db->value('SELECT COALESCE(SUM(`b`.`standing`), 0) FROM `v4_resident_bonds` AS `b` INNER JOIN `users` AS `u` ON `u`.`userid` = `b`.`resident` WHERE `b`.`userid` = ? AND `u`.`gang` = ?', [$them, $g], 0);
        $yes = $c !== null && (int)$a['level'] >= $c[4] && $likes >= $c[5];
        if (!gang_answer_application($g, $id, (int)$a['appID'], $yes, $c !== null && (int)$a['level'] < $c[4] ? 'level' : '')['ok'] && $yes) {
            gang_answer_application($g, $id, (int)$a['appID'], false, 'full');      // full, or already in another
        }
        return true;
    }
    $week = turf_week();
    if ($gang['week'] !== $week) {                       // a new week: what the city paid them for the last one is spent
        $db->exec('UPDATE `v4_resident_gangs` SET `week` = ?, `turf` = 0 WHERE `gang` = ?', [$week, $g]);
        [$money, $gold] = resident_gang_vault_trim($g, MCC_RESIDENT_VAULT)['took'];
        if ($money > 0 || $gold > 0) {
            gang_log($g, gang_sum($money, $gold) . ' of what the city paid went on rent, lawyers and a dinner.');
        }
        return true;
    }
    if ((int)$gang['turf'] < MCC_RESIDENT_TURF && random_int(1, 2) === 1) {
        $n = min(random_int(2, 5), MCC_RESIDENT_TURF - (int)$gang['turf']);
        $db->transaction(function () use ($db, $g, $city, $n): void {
            $db->exec('UPDATE `v4_resident_gangs` SET `turf` = `turf` + ? WHERE `gang` = ?', [$n, $g]);
            turf_add($city, $g, $n);
        });
        return true;
    }
    return (int)$gang['feud'] <= time() && resident_gang_feud($g, $id);
}

/**
 * Spend what is in the vault of a gang of theirs over what players have put in, and $spare. What the city pays residents is not for players to
 * share out: before a gang of theirs closes or changes hands nothing is spared. Call inside a transaction. Returns what the vault may hold, as
 * ['money', 'crystals'], and what was 'took' out of it.
 */
function resident_gang_vault_trim(int $gang, int $spare = 0): array
{
    global $db;
    $g = $db->row('SELECT `gangMONEY`, `gangCRYSTALS` FROM `gangs` WHERE `gangID` = ? FOR UPDATE', [$gang]);
    // the money is in the black book for the weeks that are over, and in the week's deeds after that (house_deeds() counts the same way). Gold is only in the vault's own book
    $may = ['money' => $spare + (int)$db->value("SELECT COALESCE(SUM(`d`.`amount`), 0) FROM (SELECT `userid`, `amount` FROM `v4_gang_tally` WHERE `gang` = ? AND `stat` = 'vault' UNION ALL
            SELECT `userid`, `amount` FROM `v4_gang_deeds` WHERE `gang` = ? AND `stat` = 'vault' AND `week` > COALESCE((SELECT `rolled` FROM `v4_gang_house` WHERE `gang` = ?), '')) AS `d` INNER JOIN `users` AS `u` ON `u`.`userid` = `d`.`userid` AND `u`.`user_level` <> 0", [$gang, $gang, $gang], 0),
        'crystals' => (int)$db->value("SELECT COALESCE(SUM(`b`.`crystals`), 0) FROM `v4_gang_book` AS `b` INNER JOIN `users` AS `u` ON `u`.`userid` = `b`.`userid` AND `u`.`user_level` <> 0 WHERE `b`.`gang` = ? AND `b`.`kind` = 'in' AND `b`.`crystals` > 0", [$gang], 0)];
    $took = [max(0, (int)($g['gangMONEY'] ?? 0) - $may['money']), max(0, (int)($g['gangCRYSTALS'] ?? 0) - $may['crystals'])];
    return $may + ['took' => vault_take($gang, ...$took) ? $took : [0, 0]];
}

/** Pick somebody to be at war with: another gang of residents, mostly. Never two wars at once, and never a stake. */
function resident_gang_feud(int $g, int $id): bool
{
    global $db;
    $db->exec('UPDATE `v4_resident_gangs` SET `feud` = ? WHERE `gang` = ?', [time() + random_int(...MCC_RESIDENT_FEUD), $g]);
    if (gang_close_gangs($g)) {
        return false;
    }
    $free = 'NOT EXISTS (SELECT 1 FROM `gangwars` AS `w` WHERE `w`.`warDECLARER` = `g`.`gangID` OR `w`.`warDECLARED` = `g`.`gangID`)';
    $on = [];
    if (random_int(1, 3) === 1) {                        // a players' gang that can look after itself
        $on = array_column($db->all("SELECT `g`.`gangID` FROM `gangs` AS `g` WHERE `g`.`gangRESPECT` >= ? AND {$free} AND NOT EXISTS (SELECT 1 FROM `v4_resident_gangs` AS `x` WHERE `x`.`gang` = `g`.`gangID`)
            AND (SELECT COUNT(*) FROM `users` AS `u` WHERE `u`.`gang` = `g`.`gangID` AND `u`.`laston` > ? AND `u`.`level` >= ?) >= 3 ORDER BY RAND() LIMIT 8", [MCC_RESIDENT_FEUD_RESPECT, time() - 2 * 86400, MCC_RESIDENT_FAIR_LEVEL]), 'gangID');
    }
    $on = [...$on, ...array_column($db->all("SELECT `g`.`gangID` FROM `gangs` AS `g` INNER JOIN `v4_resident_gangs` AS `x` ON `x`.`gang` = `g`.`gangID` WHERE `g`.`gangID` <> ? AND {$free} ORDER BY RAND() LIMIT 8", [$g]), 'gangID')];
    $bars = war_bars($g, array_map('intval', $on));
    foreach ($on as $o) {                                // the first of them it would be fair to start on
        if (isset($bars[(int)$o]) && $bars[(int)$o]['why'] === null && pact_free($g, (int)$o)) {
            return gang_declare($g, $id, (int)$o, 0)['ok'];
        }
    }
    return false;
}

/**
 * The president is leaving. Another resident takes the chair if two or more would be left; else the longest-serving
 * player has the gang, under its name without the mark; else it closes.
 */
function resident_gang_fold(int $gang): void
{
    global $db;
    $people = gang_close_people($gang);
    $others = gang_close_gangs($gang);
    $db->transaction(function () use ($db, $gang, $people, $others): void {
        $rows = gang_lock('SELECT `userid`, `username`, `user_level`, `gang`, `level`, `daysingang` FROM `users` WHERE `userid` IN (%s) ORDER BY `userid` FOR UPDATE', 'userid', $people ?: [0]);
        $gangs = gang_lock('SELECT * FROM `gangs` WHERE `gangID` IN (%s) ORDER BY `gangID` FOR UPDATE', 'gangID', [$gang, ...$others]);
        $g = $gangs[$gang] ?? null;
        if ($g === null) {
            return;
        }
        $in = array_filter($rows, fn (array $r): bool => (int)$r['gang'] === $gang && (int)$r['userid'] !== (int)$g['gangPRESIDENT']);
        $residents = array_filter($in, fn (array $r): bool => (int)$r['user_level'] === 0);
        $players = array_filter($in, fn (array $r): bool => (int)$r['user_level'] !== 0);
        if (count($residents) >= 2) {
            usort($residents, fn (array $a, array $b): int => (int)$b['level'] <=> (int)$a['level']);
            $db->exec('UPDATE `gangs` SET `gangPRESIDENT` = ?, `gangVICEPRES` = ? WHERE `gangID` = ?', [(int)$residents[0]['userid'], (int)$residents[1]['userid'], $gang]);
            gang_log($gang, gang_player_link((int)$residents[0]['userid'], $residents[0]['username']) . ' has the chair now.');
            return;
        }
        $city = (int)$db->value('SELECT `city` FROM `v4_resident_gangs` WHERE `gang` = ?', [$gang], 0);
        resident_gang_vault_trim($gang);
        if (!$players) {
            gang_close($g, true);
            resident_news('gang', (int)$g['gangPRESIDENT'], 'has turned the key on ' . gang_plain($g['gangNAME']) . ' for good', $city, 3, 0, $gang);
            return;
        }
        $db->exec('DELETE FROM `v4_resident_gangs` WHERE `gang` = ?', [$gang]);
        unset($GLOBALS['mcc_pact_manners']);
        usort($players, fn (array $a, array $b): int => [(int)$b['daysingang'], (int)$a['userid']] <=> [(int)$a['daysingang'], (int)$b['userid']]);
        $heir = $players[0];
        $name = resident_plain(gang_plain($g['gangNAME']));
        if (gang_name_wrong($name, $gang) !== '') {
            $name .= " {$gang}";
        }
        $db->exec('UPDATE `gangs` SET `gangNAME` = ?, `gangPRESIDENT` = ?, `gangVICEPRES` = ?, `gangDESC` = ? WHERE `gangID` = ?', [e($name), (int)$heir['userid'], (int)$heir['userid'], nl2br(e('Started by residents of the city, and left to the people who stayed.')), $gang]);
        foreach ($residents as $r) {
            gang_remove(['gangVICEPRES' => (int)$heir['userid']] + $g, (int)$r['userid']);
        }
        gang_log($gang, 'The residents have moved on. ' . gang_player_link((int)$heir['userid'], $heir['username']) . ' has the chair, having been here the longest.');
        event_add((int)$heir['userid'], 'The residents who ran ' . e($name) . " have moved on, and left you the chair. <a href='yourgang.php'>Your gang</a>");
        wire_post('gang', (int)$heir['userid'], "was left the running of {$name}");
        resident_news('gang', (int)$g['gangPRESIDENT'], "has moved on, and left {$name} to {$heir['username']}", $city, 1, (int)$heir['userid'], $gang);
    });
}
