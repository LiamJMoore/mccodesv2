<?php
declare(strict_types=1);

/**
 * LMCodes: gangs run by residents: up to ten, each with a charter in engine/residents/words.php and a city to itself. A player can
 * apply to one and is judged by its own rules. They hold a little turf, quarrel with one another (ResidentWars.php) and sometimes with a
 * players' gang, and give way: with no residents left to run it, a gang goes to its longest-serving player, or closes.
 *
 * They go by a clock of their own (`due` in v4_resident_gangs), one gang a round, whether or not whoever has the chair is awake, so that
 * somebody who applies has an answer within a quarter of an hour or so. A gang that is nearly out of respect, or has lost three wars in a row, gives up. Its
 * name rests for two weeks (v4_resident_charters), however it went, and may then be over a door again.
 *
 * Some cities are left without one, one of them where newcomers can go, so that there are always cities a small gang can take for next to nothing.
 * Their points on the map are capped at MCC_RESIDENT_TURF a week, about what one player earns in an evening of crimes,
 * and what the city pays them for holding it is spent, not kept. They are left out of the lists of the best gangs.
 */
const MCC_RESIDENT_GANGS = 10;             // the most of them there are...
const MCC_RESIDENT_GANG_EACH = 25;         // ...with this many residents in the city for each
const MCC_RESIDENT_GANG_SIZE = [5, 9];     // residents in one
const MCC_RESIDENT_GANG_ROOM = 15;         // chairs, so that there are always some for players
const MCC_RESIDENT_GANG_EMPTY = 4;         // cities without one (half of them, in a small world)
const MCC_RESIDENT_GANG_TURN = [1800, 3600];     // seconds from one piece of business to the next...
const MCC_RESIDENT_GANG_LETTER = 600;      // ...or this long at most, when somebody has asked to join
const MCC_RESIDENT_GANG_REST = 14 * 86400; // before a name that has come down can go up again...
const MCC_RESIDENT_GANG_REST_ANY = 2 * 86400;    // ...but one that takes anybody is not away for long: somebody who arrived today has nowhere else to ask
const MCC_RESIDENT_GANG_LOW = 40;          // with less respect than this they give up
const MCC_RESIDENT_GANG_LOST = 3;          // or after this many wars lost in a row
const MCC_RESIDENT_GANG_FORGET = 4;        // a week takes this part of what they are over or under a new gang's respect: people forget
const MCC_RESIDENT_TURF = 24;              // influence one of their gangs gathers in a week (10 are needed to hold a city; a crime is 1, a fight 5)
const MCC_RESIDENT_VAULT = 50000;          // what they keep in the vault besides what players have put in

/** What the words say of a gang: name, tag, founding words, what gets you in, lowest level, lowest standing, how it deals, and the level its people are around. */
function resident_charter(string $key): ?array
{
    return resident_words()['gangs'][$key] ?? null;
}

/** How a gang deals with others: a key of MCC_PACT_MANNERS, for the code that has five kinds and not ten names. */
function resident_manner(string $key): string
{
    return (string)(resident_charter($key)[6] ?? $key);
}

/** Their gangs' business, once a minute: whichever is due, or if none is, somebody new. A turn that goes wrong comes round again in five minutes. $m: the residents' marks. */
function resident_gangs_round(array &$m): void
{
    global $db;
    $now = time();
    $x = $db->row('SELECT `x`.*, `g`.`gangPRESIDENT`, `g`.`gangRESPECT`, `u`.`userid` AS `boss` FROM `v4_resident_gangs` AS `x` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang`
        LEFT JOIN `users` AS `u` ON `u`.`userid` = `g`.`gangPRESIDENT` AND `u`.`gang` = `g`.`gangID` WHERE `x`.`due` <= ? ORDER BY `x`.`due` LIMIT 1', [$now]);
    if ($x === null) {
        resident_gangs_form((int)$db->value('SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 1', [], 0));
        return;
    }
    $gang = (int)$x['gang'];
    $db->exec('UPDATE `v4_resident_gangs` SET `due` = ? WHERE `gang` = ?', [$now + 300, $gang]);
    if ($x['boss'] === null) {                           // nobody in the chair
        resident_gang_fold($gang);
        return;
    }
    gang_wars_settle([$gang]);
    if (($m['fell'] ?? 0) <= $now - 86400 && resident_gang_done($x)) {          // one a day, in the whole city
        $m['fell'] = $now;
        resident_gang_fold($gang, true);
        return;
    }
    $u = $db->row('SELECT * FROM `users` WHERE `userid` = ?', [(int)$x['boss']]);
    $did = $db->transaction(fn (): bool => resident_as($u, fn (): bool => resident_gang_turn($x, $u)));
    if ($did && (int)$u['hospital'] === 0 && (int)$u['jail'] === 0) {
        resident_did((int)$u['userid'], 'gang');
    }
    $more = $db->value('SELECT 1 FROM `applications` WHERE `appGANG` = ? LIMIT 1', [$gang]) !== null;
    $db->exec('UPDATE `v4_resident_gangs` SET `due` = ? WHERE `gang` = ?', [$now + ($more ? 60 : random_int(...MCC_RESIDENT_GANG_TURN)), $gang]);
}
resident_house_step('gangs', 60, 'resident_gangs_round');

/** Somebody has asked to join: their president reads it sooner. */
function resident_gang_asked(int $gang): void
{
    global $db;
    $db->exec('UPDATE `v4_resident_gangs` SET `due` = LEAST(`due`, ?) WHERE `gang` = ?', [time() + random_int(120, MCC_RESIDENT_GANG_LETTER), $gang]);
}

/** What the people of a gang think of a player between them. Under the sixth word of their charter they say no. */
function resident_gang_likes(int $gang, int $player): int
{
    global $db;
    return (int)$db->value('SELECT COALESCE(SUM(`b`.`standing`), 0) FROM `v4_resident_bonds` AS `b` INNER JOIN `users` AS `u` ON `u`.`userid` = `b`.`resident` WHERE `b`.`userid` = ? AND `u`.`gang` = ?', [$player, $gang], 0);
}

/** The city for a new gang whose people are around level $near: one with none, or null if the rest are to be left without. $taken: city ids. */
function resident_gang_city(int $near, array $taken): ?array
{
    global $db;
    $all = $db->all('SELECT `cityid`, `cityminlevel` FROM `cities` ORDER BY `cityminlevel`, `cityid`');
    $free = array_filter($all, fn (array $c): bool => !in_array((int)$c['cityid'], $taken, true));
    if (count($free) <= min(MCC_RESIDENT_GANG_EMPTY, intdiv(count($all), 2))) {
        return null;
    }
    $easy = array_filter(array_slice($all, 0, 3), fn (array $c): bool => !in_array((int)$c['cityid'], $taken, true));
    if (count($all) > 3 && count($easy) === 1) {         // the last of the three where newcomers can go stays open
        $free = array_udiff($free, $easy, fn (array $a, array $b): int => (int)$a['cityid'] <=> (int)$b['cityid']);
    }
    usort($free, fn (array $a, array $b): int => abs((int)$a['cityminlevel'] - $near) <=> abs((int)$b['cityminlevel'] - $near));
    return $free[0] ?? null;
}

/**
 * Up to $n residents who would join a gang in this city: allowed to live there, with no gang, and somewhere around level $near (the nearest to that, where there are too few), those who live there already first. With $clout, whoever has the most of it comes before chance.
 * Their levels are well spread, so that the weak of a strong gang and the strong of a weak one are a match, and a war can go either way.
 */
function resident_gang_pool(array $city, int $near, int $n, bool $clout = false): array
{
    global $db;
    return array_map('intval', array_column($db->all('SELECT `u`.`userid` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` ' . ($clout ? 'LEFT JOIN `v4_resident_sway` AS `s` ON `s`.`userid` = `r`.`userid` ' : '') . 'WHERE `r`.`state` = 1 AND `u`.`gang` = 0 AND `u`.`level` >= ?
        ORDER BY GREATEST(0, ? - CAST(`u`.`level` AS SIGNED), CAST(`u`.`level` AS SIGNED) - ?), `r`.`home` = ? DESC, ' . ($clout ? 'COALESCE(`s`.`clout`, 0) DESC, ' : '') . 'RAND() LIMIT ' . $n, [(int)$city['cityminlevel'], (int)($near * 0.6) - 2, (int)($near * 1.6) + 6, (int)$city['cityid']]), 'userid'));
}

/** Bring one gang up to strength, or start another if there are enough of them for one more. At most one of the two, and one newcomer. */
function resident_gangs_form(int $here): void
{
    global $db;
    $have = $db->all('SELECT `x`.`gang`, `x`.`charter`, `x`.`city`, `x`.`size`, `c`.`cityminlevel`, COUNT(`u`.`userid`) AS `n`, COALESCE(AVG(`u`.`level`), 1) AS `level` FROM `v4_resident_gangs` AS `x` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang`
        LEFT JOIN `cities` AS `c` ON `c`.`cityid` = `x`.`city` LEFT JOIN `users` AS `u` ON `u`.`gang` = `x`.`gang` AND `u`.`user_level` = 0 GROUP BY `x`.`gang`, `x`.`charter`, `x`.`city`, `x`.`size`, `c`.`cityminlevel`');
    foreach ($have as $g) {
        if ((int)$g['n'] >= (int)$g['size'] || random_int(1, 4) !== 1) {
            continue;
        }
        $id = resident_gang_pool(['cityid' => $g['city'], 'cityminlevel' => (int)$g['cityminlevel']], (int)$g['level'], 1)[0] ?? 0;
        if ($id === 0) {
            continue;
        }
        $db->transaction(function () use ($db, $id, $g): void {
            $name = (string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ? FOR UPDATE', [$id]);
            $row = $db->row('SELECT `gangCAPACITY`, (SELECT COUNT(*) FROM `users` WHERE `gang` = `gangID`) AS `n` FROM `gangs` WHERE `gangID` = ? FOR UPDATE', [(int)$g['gang']]);
            if ($row !== null && (int)$row['n'] < (int)$row['gangCAPACITY'] && $db->exec('UPDATE `users` SET `gang` = ?, `daysingang` = 0 WHERE `userid` = ? AND `gang` = 0', [(int)$g['gang'], $id]) === 1) {
                $db->exec('UPDATE `v4_residents` SET `home` = ? WHERE `userid` = ?', [(int)$g['city'], $id]);
                gang_log((int)$g['gang'], gang_player_link($id, $name) . ' was taken in.');
            }
        });
        return;
    }
    if (count($have) >= min(MCC_RESIDENT_GANGS, intdiv($here, MCC_RESIDENT_GANG_EACH))) {
        return;
    }
    $now = time();
    $words = resident_words()['gangs'];
    $been = array_column($db->all('SELECT `charter`, `rest` FROM `v4_resident_charters`'), 'rest', 'charter');
    $left = array_filter(array_diff(array_keys($words), array_column($have, 'charter')), fn (string $key): bool => (int)($been[$key] ?? 0) <= $now);
    usort($left, fn (string $a, string $b): int => $words[$a][7] <=> $words[$b][7]);
    // one that takes anybody comes before all others, so that somebody who arrived today has a gang to ask
    $any = fn (string $key): bool => isset($words[$key]) && $words[$key][4] <= 1 && $words[$key][5] <= 0;
    $first = array_filter(array_column($have, 'charter'), $any) ? [] : array_slice(array_values(array_filter($left, $any)), 0, 1);
    $left = array_slice($left, 0, 3);                    // in a small city, the ones newcomers can be of use to
    if (!$left) {
        return;
    }
    $size = random_int(...MCC_RESIDENT_GANG_SIZE);
    foreach ([...$first, $left[random_int(0, count($left) - 1)]] as $key) {
        [$name, $tag, $about, , , , , $near] = $words[$key];
        $city = resident_gang_city($near, array_map('intval', array_column($have, 'city')));
        $who = $city === null ? [] : array_slice(array_values(array_unique([...resident_gang_pool($city, $near, 1, true), ...resident_gang_pool($city, $near, $size)])), 0, $size);       // clout has one place, and the chair; the rest are chance
        if (count($who) >= MCC_RESIDENT_GANG_SIZE[0]) {
            break;
        }
    }
    $full = "{$name} (residents)";
    if (count($who) < MCC_RESIDENT_GANG_SIZE[0] || $db->value('SELECT 1 FROM `gangs` WHERE `gangNAME` = ? LIMIT 1', [e($full)]) !== null) {
        return;
    }
    $db->transaction(function () use ($db, $who, $full, $tag, $about, $key, $city, $size, $now, $been): void {
        $in = implode(', ', array_fill(0, count($who), '?'));
        $who = array_map('intval', array_column($db->all("SELECT `userid` FROM `users` WHERE `userid` IN ({$in}) AND `gang` = 0 ORDER BY `level` DESC, `userid` FOR UPDATE", $who), 'userid'));
        $who = king_first($who);                             // the one with the most clout has the chair (Kingmaker.php)
        $gang = $db->insert('gangs', ['gangNAME' => e($full), 'gangPREF' => $tag, 'gangDESC' => nl2br(e($about . "\n\nThis gang is run by residents, who are played by the computer. Players can join it.")), 'gangRESPECT' => MCC_GANG_START_RESPECT, 'gangPRESIDENT' => $who[0], 'gangVICEPRES' => $who[1], 'gangCAPACITY' => MCC_RESIDENT_GANG_ROOM, 'gangAMENT' => '']);
        $db->insert('v4_gang', ['gang' => $gang, 'week' => turf_week()]);
        $db->exec("UPDATE `users` SET `gang` = ?, `daysingang` = 0 WHERE `userid` IN ({$in})", [$gang, ...$who]);
        $db->exec("UPDATE `v4_residents` SET `home` = ? WHERE `userid` IN ({$in})", [(int)$city['cityid'], ...$who]);
        $db->insert('v4_resident_gangs', ['gang' => $gang, 'charter' => $key, 'city' => (int)$city['cityid'], 'made' => $now, 'feud' => $now + random_int(...MCC_RESIDENT_FEUD_FIRST), 'size' => $size, 'due' => $now + random_int(60, MCC_RESIDENT_GANG_TURN[1])]);
        resident_news('gang', $who[0], (isset($been[$key]) ? 'has put an old name back over a door: ' : 'founded a gang: ') . $full, (int)$city['cityid'], 3, 0, $gang);
    });
    unset($GLOBALS['mcc_pact_manners']);
}

/** The president's business: one thing at a time. $gang is its row in v4_resident_gangs, $u the president's own. Run as them. Returns whether there was any. */
function resident_gang_turn(array $gang, array $u): bool
{
    global $db;
    [$g, $id, $city] = [(int)$gang['gang'], (int)$u['userid'], (int)$gang['city']];
    $c = resident_charter((string)$gang['charter']);
    foreach (array_slice(gang_applications($g), 0, 1) as $a) {
        $them = (int)$a['userid'];
        $low = $c !== null && (int)$a['level'] < $c[4];
        $yes = $c !== null && !$low && resident_gang_likes($g, $them) >= $c[5];
        if (!gang_answer_application($g, $id, (int)$a['appID'], $yes, $low ? 'level' : 'turn')['ok'] && $yes) {
            gang_answer_application($g, $id, (int)$a['appID'], false, 'full');      // full, or already in another
        }
        return true;
    }
    if (resident_gang_peace($g, $id)) {
        return true;
    }
    $week = turf_week();
    if ($gang['week'] !== $week) {                       // a new week: what the city paid them for the last one is spent
        $db->exec('UPDATE `v4_resident_gangs` SET `week` = ?, `turf` = 0 WHERE `gang` = ?', [$week, $g]);
        $db->exec('UPDATE `gangs` SET `gangRESPECT` = ROUND(`gangRESPECT` + (? - CAST(`gangRESPECT` AS SIGNED)) / ?) WHERE `gangID` = ?', [MCC_GANG_START_RESPECT, MCC_RESIDENT_GANG_FORGET, $g]);
        [$money, $gold] = resident_gang_vault_trim($g, MCC_RESIDENT_VAULT)['took'];
        if ($money > 0 || $gold > 0) {
            gang_log($g, gang_sum($money, $gold) . ' of what the city paid went on rent, lawyers and a dinner.');
        }
        return true;
    }
    if ((int)$gang['turf'] < MCC_RESIDENT_TURF && random_int(1, 4) === 1) {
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

/** Whether a gang of theirs has had enough: next to no respect left, or nothing but wars lost. Never with a war or a night over a precinct on. $x: its row, with its respect. */
function resident_gang_done(array $x): bool
{
    global $db;
    $gang = (int)$x['gang'];
    if ((int)$x['gangRESPECT'] >= MCC_RESIDENT_GANG_LOW) {
        if ((int)$x['feud'] > time()) {                  // they look back when it is time for the next one
            return false;
        }
        $wars = $db->all("SELECT IF(`a` = ?, `state` = 'b', `state` = 'a') AS `lost` FROM `v4_wars` WHERE (`a` = ? OR `b` = ?) AND `state` <> 'on' ORDER BY `ended` DESC, `id` DESC LIMIT " . MCC_RESIDENT_GANG_LOST, [$gang, $gang, $gang]);
        if (array_sum(array_column($wars, 'lost')) < MCC_RESIDENT_GANG_LOST) {
            return false;
        }
    }
    return !gang_close_gangs($gang) && $db->value("SELECT 1 FROM `v4_sieges` WHERE `state` IN ('called', 'on') AND (`a` = ? OR `b` = ?) LIMIT 1", [$gang, $gang]) === null;
}

/** The name of a gang of theirs has come down, and rests. $how: 'broken' in a war, 'fell' by itself, or 'left' to somebody. Call it while the gang's row is still there. */
function resident_charter_rest(int $gang, string $how): void
{
    global $db;
    $c = resident_words()['gangs'][(string)$db->value('SELECT `charter` FROM `v4_resident_gangs` WHERE `gang` = ?', [$gang])] ?? null;
    $rest = $c !== null && $c[4] <= 1 && $c[5] <= 0 ? MCC_RESIDENT_GANG_REST_ANY : MCC_RESIDENT_GANG_REST;
    $db->run('INSERT INTO `v4_resident_charters` (`charter`, `rest`, `how`) SELECT `charter`, ?, ? FROM `v4_resident_gangs` WHERE `gang` = ? ON DUPLICATE KEY UPDATE `rest` = VALUES(`rest`), `how` = VALUES(`how`), `times` = `times` + 1', [time() + $rest, $how, $gang]);
}

/**
 * The president is leaving. Another resident takes the chair if two or more would be left; else the longest-serving
 * player has the gang (one who has been about lately, if there is one), under its name without the mark; else it closes. $fall: they have all had enough, and nobody takes the chair.
 * It takes its own locks: not inside a transaction that holds the gang.
 */
function resident_gang_fold(int $gang, bool $fall = false): void
{
    global $db;
    $people = gang_close_people($gang);
    $others = gang_close_gangs($gang);
    $db->transaction(function () use ($db, $gang, $people, $others, $fall): void {
        $rows = gang_lock('SELECT `userid`, `username`, `user_level`, `gang`, `level`, `daysingang`, `laston` FROM `users` WHERE `userid` IN (%s) ORDER BY `userid` FOR UPDATE', 'userid', $people ?: [0]);
        $gangs = gang_lock('SELECT * FROM `gangs` WHERE `gangID` IN (%s) ORDER BY `gangID` FOR UPDATE', 'gangID', [$gang, ...$others]);
        $g = $gangs[$gang] ?? null;
        if ($g === null) {
            return;
        }
        $in = array_filter($rows, fn (array $r): bool => (int)$r['gang'] === $gang && (int)$r['userid'] !== (int)$g['gangPRESIDENT']);
        $residents = array_filter($in, fn (array $r): bool => (int)$r['user_level'] === 0);
        $players = array_filter($in, fn (array $r): bool => (int)$r['user_level'] !== 0);
        if (count($residents) >= 2 && !$fall) {
            usort($residents, fn (array $a, array $b): int => (int)$b['level'] <=> (int)$a['level']);
            $by = array_column($residents, null, 'userid');
            $residents = array_map(fn (int $id): array => $by[$id], king_first(array_map('intval', array_keys($by))));     // clout before level
            $db->exec('UPDATE `gangs` SET `gangPRESIDENT` = ?, `gangVICEPRES` = ? WHERE `gangID` = ?', [(int)$residents[0]['userid'], (int)$residents[1]['userid'], $gang]);
            gang_log($gang, gang_player_link((int)$residents[0]['userid'], $residents[0]['username']) . ' has the chair now.');
            return;
        }
        $x = $db->row('SELECT `city`, `week`, `turf` FROM `v4_resident_gangs` WHERE `gang` = ?', [$gang]) ?? ['city' => 0, 'week' => '', 'turf' => 0];
        $city = (int)$x['city'];
        // whoever is left has a gang of their own and not the residents' war: nobody wins it, and what they staked is back in the vault before it is trimmed
        foreach ($players ? $db->all('SELECT `warID` FROM `gangwars` WHERE `warDECLARER` = ? OR `warDECLARED` = ? ORDER BY `warID`', [$gang, $gang]) : [] as $w) {
            gang_war_finish((int)$w['warID'], 'off');
        }
        $may = resident_gang_vault_trim($gang);
        resident_charter_rest($gang, $fall ? 'fell' : 'left');
        if (!$players) {
            gang_close($g, true);
            resident_news('gang', (int)$g['gangPRESIDENT'], 'has turned the key on ' . gang_plain($g['gangNAME']) . ($fall ? '. Nobody argued' : ''), $city, 3, 0, $gang);
            return;
        }
        // the players have what players made of it: not the residents' hold on the city, nor their standing, nor empty chairs somebody else would have to buy
        $db->exec('UPDATE `v3_turf` SET `points` = GREATEST(0, `points` - ?) WHERE `city` = ? AND `gang` = ? AND `week` = ?', [(int)$x['turf'], $city, $gang, $x['week']]);
        $db->exec('DELETE FROM `v4_resident_gangs` WHERE `gang` = ?', [$gang]);
        unset($GLOBALS['mcc_pact_manners']);
        $about = time() - 7 * 86400;
        usort($players, fn (array $a, array $b): int => [(int)$b['laston'] > $about, (int)$b['daysingang'], (int)$a['userid']] <=> [(int)$a['laston'] > $about, (int)$a['daysingang'], (int)$b['userid']]);
        $heir = $players[0];
        // the residents' treaties go with them: what they had put up for one would be the heir's when it ended, and the players here have a right to no more than they put in
        $held = pact_fold($gang);
        vault_give($gang, max(0, min($held, $may['money'] - (int)$db->value('SELECT `gangMONEY` FROM `gangs` WHERE `gangID` = ?', [$gang], 0))));
        $name = resident_plain(gang_plain($g['gangNAME']));
        if (gang_name_wrong($name, $gang) !== '') {
            $name .= " {$gang}";
        }
        $db->exec('UPDATE `gangs` SET `gangNAME` = ?, `gangPRESIDENT` = ?, `gangVICEPRES` = ?, `gangRESPECT` = LEAST(`gangRESPECT`, ?), `gangCAPACITY` = ?, `gangDESC` = ? WHERE `gangID` = ?', [e($name), (int)$heir['userid'], (int)$heir['userid'], MCC_GANG_START_RESPECT, max(MCC_GANG_START_ROOM, count($players)), nl2br(e('Started by residents of the city, and left to the people who stayed.')), $gang]);
        $chair = $rows[(int)$g['gangPRESIDENT']] ?? null;                  // still there, if they had all had enough
        if ($chair !== null && (int)$chair['gang'] === $gang) {
            $residents[] = $chair;
        }
        foreach ($residents as $r) {
            gang_remove(['gangVICEPRES' => (int)$heir['userid']] + $g, (int)$r['userid']);
        }
        gang_log($gang, 'The residents have moved on. ' . gang_player_link((int)$heir['userid'], $heir['username']) . ' has the chair, having been here the longest.');
        event_add((int)$heir['userid'], 'The residents who ran ' . e($name) . " have moved on, and left you the chair. <a href='yourgang.php'>Your gang</a>");
        wire_post('gang', (int)$heir['userid'], "was left the running of {$name}");
        resident_news('gang', (int)$g['gangPRESIDENT'], "has moved on, and left {$name} to {$heir['username']}", $city, 1, (int)$heir['userid'], $gang);
    });
}
