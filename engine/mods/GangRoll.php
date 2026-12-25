<?php
declare(strict_types=1);

/**
 * Two things a gang does together against the rest of the city.
 *
 * A roll: one member wins a fight against somebody outside the gang, and the count is at one. Any other win by any
 * member before the clock runs out makes it two, and starts the clock again. Each person beaten counts once in a roll,
 * and a win is a win: a new member's puts the count up exactly as far as a veteran's. Milestones pay everybody who took
 * part the same. People who are hardly a fight (idle, far below the winner, beaten by the gang yesterday, once in the
 * gang, or bots) count for a quarter and leave the clock alone; newcomers to the city count for nothing at all. All the
 * quarters in a roll together never count for more than its full wins do: there are thousands of residents to beat, and
 * a milestone is paid for people. So a roll is at most twice as long as its full wins, however many bots go down in it.
 *
 * The ladder: every Monday each active gang is matched with another of about its strength, and the week's
 * contribution points (GangHq.php) of the best ten members are the score. Winning goes up a rung, losing goes down.
 */
const MCC_ROLL_HOURS = 3;                  // from one win to the next
const MCC_ROLL_LEVEL = 5;                  // nobody below this level is ever worth hitting
const MCC_ROLL_IDLE_DAYS = 7;              // not seen for this long: hardly a fight
const MCC_ROLL_FAR = 3;                    // nor is somebody whose level is a third of the winner's
const MCC_ROLL_AGAIN_HOURS = 24;           // nor somebody the gang beat in another roll this recently
const MCC_ROLL_FRIEND_DAYS = 14;           // nor somebody who was in the gang this recently
const MCC_ROLL_FULL = 4;                   // a full win, in quarters
const MCC_ROLL_RESPECT = [100 => 4, 50 => 3, 25 => 2, 5 => 1];                        // from this count, each full win brings the gang this much respect
const MCC_ROLL_PAYS = [5 => [500, 0], 10 => [1500, 0], 25 => [5000, 1], 50 => [12000, 2], 100 => [30000, 5], 250 => [80000, 10]];     // to everybody who took part: money, gold

const MCC_LADDER = ['The Gutter', 'Back Street', 'Main Street', 'The Boulevard', 'The Penthouse'];
const MCC_LADDER_RUNGS = 3;                // in each division: three wins to climb out of one
const MCC_LADDER_BEST = 10;                // members whose points count, so a big gang is not stronger for being big
const MCC_LADDER_PAY = 10000;              // to the winner's vault, and half as much again for each division above the first
const MCC_LADDER_CRYSTALS = 5;
const MCC_LADDER_ACTIVE_DAYS = 7;          // a gang with nobody in the city for this long sits the week out

/* ---- rolls ---- */

/** A gang's roll, if one is on: ['id', 'count', 'quarters', 'until', 'started', 'respect', 'next' => milestone or null, 'pays', 'respect_each']. */
function gang_roll(int $gang, bool $lock = false): ?array
{
    global $db;
    if ($gang < 1) {
        return null;
    }
    $read = fn (): ?array => $db->row('SELECT * FROM `v4_rolls` WHERE `gang` = ? AND `until` > ? ORDER BY `id` DESC LIMIT 1' . ($lock ? ' FOR UPDATE' : ''), [$gang, time()]);
    $r = $lock ? $read() : ($GLOBALS['mcc_rolls'][$gang] ??= [$read()])[0];           // the skyline and the gang's page both ask
    if ($r === null) {
        return null;
    }
    $count = intdiv((int)$r['quarters'], MCC_ROLL_FULL);
    $next = null;
    foreach (array_keys(MCC_ROLL_PAYS) as $m) {
        $next ??= $m > $count ? $m : null;
    }
    return ['id' => (int)$r['id'], 'count' => $count, 'quarters' => (int)$r['quarters'], 'until' => (int)$r['until'], 'started' => (int)$r['started'], 'respect' => (int)$r['respect'], 'paid' => (int)$r['paid'], 'next' => $next, 'pays' => $next === null ? null : MCC_ROLL_PAYS[$next],
        'respect_each' => gang_roll_respect($count)];
}

/** The respect each full win brings at this count. */
function gang_roll_respect(int $count): int
{
    foreach (MCC_ROLL_RESPECT as $from => $n) {
        if ($count >= $from) {
            return $n;
        }
    }
    return 0;
}

/** Who has taken part in a roll: player => ['username', 'wins']. */
function gang_roll_people(int $roll): array
{
    global $db;
    return array_column($db->all('SELECT `h`.`winner`, `u`.`username`, COUNT(*) AS `wins` FROM `v4_roll_hits` AS `h` INNER JOIN `users` AS `u` ON `u`.`userid` = `h`.`winner` WHERE `h`.`roll` = ? GROUP BY `h`.`winner`, `u`.`username` ORDER BY MIN(`h`.`at`)', [$roll]), null, 'winner');
}

/** The record book: ['city' => the best rolls in it, 'gang' => this gang's own], best first. */
function gang_roll_records(int $gang, int $limit = 5): array
{
    global $db;
    $out = ['city' => [], 'gang' => []];
    $sql = 'SELECT `r`.`gang`, `r`.`last`, `r`.`quarters`, `g`.`gangNAME`, `g`.`gangID`, (SELECT COUNT(DISTINCT `h`.`winner`) FROM `v4_roll_hits` AS `h` WHERE `h`.`roll` = `r`.`id`) AS `people` FROM `v4_rolls` AS `r` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `r`.`gang` WHERE `r`.`quarters` >= ' . 2 * MCC_ROLL_FULL;
    $end = ' ORDER BY `r`.`quarters` DESC, `r`.`id` LIMIT ' . max(1, min(20, $limit));
    foreach ($db->all("(SELECT 'city' AS `book`, `x`.* FROM ({$sql}{$end}) AS `x`) UNION ALL (SELECT 'gang', `x`.* FROM ({$sql} AND `r`.`gang` = ?{$end}) AS `x`) ORDER BY `quarters` DESC", [$gang]) as $r) {
        $out[$r['book']][] = $r;
    }
    return $out;
}

/** For the gang's public page, in one question: [the roll it is on, as gang_roll() gives it, or null, the longest it has had: ['quarters', 'last', 'people'] or null]. */
function gang_roll_seen(int $gang): array
{
    global $db;
    $best = null;
    $GLOBALS['mcc_rolls'][$gang] = [null];
    foreach ($db->all('(SELECT 1 AS `now`, `r`.*, 0 AS `people` FROM `v4_rolls` AS `r` WHERE `r`.`gang` = ? AND `r`.`until` > ? ORDER BY `r`.`id` DESC LIMIT 1)
        UNION ALL (SELECT 0, `r`.*, (SELECT COUNT(DISTINCT `h`.`winner`) FROM `v4_roll_hits` AS `h` WHERE `h`.`roll` = `r`.`id`) FROM `v4_rolls` AS `r` WHERE `r`.`gang` = ? AND `r`.`quarters` >= ' . 2 * MCC_ROLL_FULL . ' ORDER BY `r`.`quarters` DESC, `r`.`id` LIMIT 1)', [$gang, time(), $gang]) as $r) {
        if ((int)$r['now'] === 1) {
            $GLOBALS['mcc_rolls'][$gang] = [$r];
        } else {
            $best = $r;
        }
    }
    return [gang_roll($gang), $best];
}

/** What beating this player is worth to the gang, in quarters: [0 to 4, why it is not the full four]. $winner and $loser are player rows. */
function gang_roll_worth(array $winner, array $loser, int $gang, int $roll): array
{
    global $db;
    if ((int)$loser['gang'] === $gang) {
        return [0, ''];
    }
    if ((int)$loser['user_level'] !== 0 && (int)$loser['level'] < MCC_ROLL_LEVEL) {
        return [0, 'Nobody below level ' . MCC_ROLL_LEVEL . ' counts towards a roll. Pick on somebody your own size.'];
    }
    if (($home = accounts_home((string)$loser['lastip'])) !== '' && $home === accounts_home((string)$winner['lastip'])) {          // behind a proxy that is not set up, everybody has that one
        return [0, 'That one does not count towards the roll.'];
    }
    if ($db->value('SELECT 1 FROM `v4_roll_hits` WHERE `roll` = ? AND `victim` = ?', [$roll, (int)$loser['userid']]) !== null) {
        return [0, 'They have been counted in this roll already. Find somebody new.'];
    }
    $why = match (true) {
        (int)$loser['user_level'] === 0 => 'a bot',
        (int)$loser['laston'] < time() - MCC_ROLL_IDLE_DAYS * 86400 => 'somebody nobody has seen for a week',
        (int)$loser['level'] * MCC_ROLL_FAR < (int)$winner['level'] => 'far below your level',
        $db->value('SELECT 1 FROM `v4_gang_left` WHERE `userid` = ? AND `gang` = ? AND `at` > ?', [(int)$loser['userid'], $gang, time() - MCC_ROLL_FRIEND_DAYS * 86400]) !== null => 'an old friend of the gang',
        $db->value('SELECT 1 FROM `v4_roll_hits` WHERE `gang` = ? AND `victim` = ? AND `at` > ? LIMIT 1', [$gang, (int)$loser['userid'], time() - MCC_ROLL_AGAIN_HOURS * 3600]) !== null => 'beaten by your gang within the day',
        default => '',
    };
    if ($why === '') {
        return [MCC_ROLL_FULL, ''];
    }
    $sum = $db->row('SELECT COALESCE(SUM(IF(`worth` < ?, `worth`, 0)), 0) AS `part`, COALESCE(SUM(IF(`worth` < ?, 0, `worth`)), 0) AS `full` FROM `v4_roll_hits` WHERE `roll` = ?', [MCC_ROLL_FULL, MCC_ROLL_FULL, $roll]);
    if ($roll > 0 && (int)$sum['part'] >= (int)$sum['full']) {
        return [0, "That does not count: they are {$why}, and the quarters in this roll already come to as much as the full wins. A full win makes room for more."];
    }
    return [1, "That counts for a quarter: they are {$why}."];
}

/**
 * A member has won a fight. Everybody who has taken part is locked before the gang (they may be about to be paid), and
 * the roll is read again under the lock, so wins at the same moment are counted one after the other and a milestone is
 * paid once. Returns the line the winner sees, or null.
 */
function gang_roll_win(array $winner, array $loser): ?string
{
    global $db;
    $me = (int)$winner['userid'];
    $gang = (int)$db->value('SELECT `gang` FROM `users` WHERE `userid` = ?', [$me], 0);
    if ($gang === 0 || (int)$loser['gang'] === $gang) {
        return null;
    }
    $on = gang_roll($gang);
    $people = $on !== null ? array_keys(gang_roll_people($on['id'])) : [];
    unset($GLOBALS['mcc_rolls'][$gang]);
    return $db->transaction(function () use ($db, $me, $loser, $gang, $people): ?string {
        $rows = gang_lock('SELECT `userid`, `username`, `level`, `gang`, `lastip` FROM `users` WHERE `userid` IN (%s) ORDER BY `userid` FOR UPDATE', 'userid', [$me, ...$people]);
        $g = $db->row('SELECT `gangID`, `gangNAME` FROM `gangs` WHERE `gangID` = ? FOR UPDATE', [$gang]);
        if ($g === null || (int)$rows[$me]['gang'] !== $gang) {
            return null;
        }
        $roll = gang_roll($gang, true);
        [$worth, $why] = gang_roll_worth($rows[$me], $loser, $gang, $roll['id'] ?? 0);
        if ($worth === 0 || ($roll === null && $worth < MCC_ROLL_FULL)) {               // nothing, or not enough to start one
            return $worth === 0 && $why !== '' ? $why : null;
        }
        $now = time();
        $until = $now + MCC_ROLL_HOURS * 3600;
        if ($roll === null) {
            $id = $db->insert('v4_rolls', ['gang' => $gang, 'started' => $now, 'last' => $now, 'until' => $until, 'quarters' => 0]);
            $roll = gang_roll($gang, true);
        }
        $id = $roll['id'];
        $db->insert('v4_roll_hits', ['roll' => $id, 'victim' => (int)$loser['userid'], 'winner' => $me, 'gang' => $gang, 'at' => $now, 'worth' => $worth]);
        $count = intdiv($roll['quarters'] + $worth, MCC_ROLL_FULL);
        $respect = $worth === MCC_ROLL_FULL ? gang_roll_respect($count) : 0;
        $db->exec('UPDATE `v4_rolls` SET `quarters` = `quarters` + ?, `last` = ?, `until` = ?, `respect` = `respect` + ? WHERE `id` = ?', [$worth, $now, $worth === MCC_ROLL_FULL ? $until : $roll['until'], $respect, $id]);
        if ($respect > 0) {
            $db->exec('UPDATE `gangs` SET `gangRESPECT` = `gangRESPECT` + ? WHERE `gangID` = ?', [$respect, $gang]);
        }
        $note = $why !== '' ? $why . ($count > 0 ? " The roll is at {$count}." : '') : ($count > 1 ? "Your gang is on a roll: {$count} in a row." . ($respect > 0 ? " +{$respect} respect." : '') . ' ' . MCC_ROLL_HOURS . ' hours for the next.' : 'That could be the start of a roll. ' . MCC_ROLL_HOURS . ' hours for somebody to make it two.');
        if (isset(MCC_ROLL_PAYS[$count]) && $roll['paid'] < $count) {
            [$money, $crystals] = MCC_ROLL_PAYS[$count];
            $db->exec('UPDATE `v4_rolls` SET `paid` = ? WHERE `id` = ?', [$count, $id]);
            $paid = 0;
            foreach ($db->all('SELECT DISTINCT `h`.`winner` FROM `v4_roll_hits` AS `h` INNER JOIN `users` AS `u` ON `u`.`userid` = `h`.`winner` AND `u`.`gang` = `h`.`gang` WHERE `h`.`roll` = ? ORDER BY `h`.`winner`', [$id]) as $p) {
                wallet_give((int)$p['winner'], 'money', $money);
                wallet_give((int)$p['winner'], 'crystals', $crystals);
                $paid++;
                if ((int)$p['winner'] !== $me) {
                    event_add((int)$p['winner'], "Your gang's roll reached {$count}. You took part, so you were paid " . gang_sum($money, $crystals) . '.');
                }
            }
            gang_log($gang, "The roll reached {$count}, on a win by " . gang_player_link($me, $rows[$me]['username']) . ". Everybody who took part ({$paid}) was paid " . gang_sum($money, $crystals) . '.');
            chat_notice("g{$gang}", "The roll is at {$count}, on a win by " . text_from_html($rows[$me]['username']) . '. ' . MCC_ROLL_HOURS . ' hours for the next one.', 'roll');
            $note .= " A milestone: everybody who took part gets " . gang_sum($money, $crystals) . '.';
            if ($count >= 25) {
                wire_post('gang', $me, 'took ' . gang_plain($g['gangNAME']) . " to {$count} on a roll");
            }
        }
        return $note;
    });
}

fight_listen(function (array $winner, array $loser, string $how, array $result): ?string {
    $line = gang_roll_win($winner, $loser);
    gang_grade_turn((int)$winner['gang']);              // respect may have come in, from the roll or from a war
    if ((int)$result['respect'] > 0) {
        gang_grade_turn((int)$loser['gang']);
    }
    return $line;
});

/** The line on the skyline while the player's gang is on a roll, with the clock (js/shell/roll.js runs it). */
function gang_roll_scene(array $ir): string
{
    $r = (int)$ir['gang'] > 0 ? gang_roll((int)$ir['gang']) : null;
    return $r === null || $r['count'] < 2 ? '' : "<a href='yourgang.php'>Your gang is on a roll: {$r['count']}</a>. " . gang_clock($r['until']) . ' left';
}
$GLOBALS['mcc_scene_notes'][] = 'gang_roll_scene';

/** A clock that runs down to a moment: right when the page is made, and kept right by js/shell/roll.js. */
function gang_clock(int $until): string
{
    $left = max(0, $until - time());
    return "<time class='clock' data-until='{$until}' data-now='" . time() . "'>" . sprintf('%d:%02d:%02d', intdiv($left, 3600), intdiv($left, 60) % 60, $left % 60) . '</time>';
}

/* ---- the ladder ---- */

/** A rung in words: ['Back Street', 2]: the division, and how far up it (1 to MCC_LADDER_RUNGS). */
function ladder_name(int $rung): array
{
    $top = count(MCC_LADDER) * MCC_LADDER_RUNGS - 1;
    $rung = max(0, min($top, $rung));
    return [MCC_LADDER[intdiv($rung, MCC_LADDER_RUNGS)], $rung % MCC_LADDER_RUNGS + 1];
}

/** A gang's score for the week: the points of its best members. $board is from gang_board(). */
function ladder_score(array $board): int
{
    return array_sum(array_column(array_slice($board, 0, MCC_LADDER_BEST), 'points'));
}

/**
 * Pair gangs off for a week. $gangs: number => ['rung', 'last' => last week's score, 'met' => last week's rival, 'alone' => sat out last week].
 * Neighbours in strength meet; two who met last week are kept apart if there is anybody else near. With an odd number
 * the odd one out is the weakest who was not left over last week. Returns number => rival, 0 for the odd one out;
 * empty with fewer than two.
 */
function ladder_pairs(array $gangs): array
{
    if (count($gangs) < 2) {
        return [];
    }
    $ids = array_keys($gangs);
    usort($ids, fn (int $a, int $b): int => [$gangs[$b]['rung'], $gangs[$b]['last'], $a] <=> [$gangs[$a]['rung'], $gangs[$a]['last'], $b]);
    $out = [];
    if (count($ids) % 2 === 1) {
        $pick = end($ids);
        foreach (array_reverse($ids) as $id) {
            if (!$gangs[$id]['alone']) {
                $pick = $id;
                break;
            }
        }
        $out[$pick] = 0;
        $ids = array_values(array_diff($ids, [$pick]));
    }
    while ($ids) {
        $a = array_shift($ids);
        $at = 0;
        foreach (array_slice($ids, 0, 3) as $n => $b) {
            if ($gangs[$a]['met'] !== $b) {
                $at = $n;
                break;
            }
        }
        [$b] = array_splice($ids, $at, 1);
        $out[$a] = $b;
        $out[$b] = $a;
    }
    return $out;
}

/**
 * A new week: settle last week's matches and draw this week's. Whichever request finds the week has turned does it, once,
 * in one transaction; the others carry on. Returns the number of gangs drawn, or null if there was nothing to do.
 */
function ladder_tick(): ?int
{
    global $db, $set;
    $week = turf_week();
    if (($set['engine_ladder_week'] ?? '') === $week || (int)$db->value("SELECT GET_LOCK(CONCAT('mcc_ladder', '_', LEFT(MD5(DATABASE()), 16)), 0)") !== 1) {
        return null;
    }
    try {
        return $db->transaction(function () use ($db, $week, &$set): ?int {
            $was = (string)$db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_ladder_week' FOR UPDATE", [], $week);
            $set['engine_ladder_week'] = $week;
            if ($was === $week) {
                return null;
            }
            $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_ladder_week'", [$week]);
            $gangs = array_column($db->all('SELECT `gangID`, `gangNAME` FROM `gangs` ORDER BY `gangID` FOR UPDATE'), null, 'gangID');
            $db->run('INSERT IGNORE INTO `v4_gang` (`gang`) SELECT `gangID` FROM `gangs`');
            $rungs = array_map('intval', array_column($db->all('SELECT `gang`, `rung` FROM `v4_gang`'), 'rung', 'gang'));
            $scores = $was === '' ? [] : array_map('ladder_score', gang_board(0, $was, true));
            $before = $was === '' ? [] : array_column($db->all('SELECT * FROM `v4_ladder` WHERE `week` = ?', [$was]), null, 'gang');
            $top = count(MCC_LADDER) * MCC_LADDER_RUNGS - 1;
            foreach ($before as $id => $m) {
                if (!isset($gangs[$id]) || $m['result'] !== '') {
                    continue;
                }
                $rival = (int)$m['rival'];
                $us = $scores[$id] ?? 0;
                $them = $rival > 0 ? (isset($gangs[$rival]) ? $scores[$rival] ?? 0 : 0) : (int)$m['against'];      // a rival that has closed scores nothing; the odd one out has its own last week to beat
                $result = $us === 0 && $them === 0 ? 'none' : ['lost', 'drew', 'won'][($us <=> $them) + 1];
                $division = intdiv((int)$m['rung'], MCC_LADDER_RUNGS);
                $money = $result === 'won' ? MCC_LADDER_PAY + intdiv(MCC_LADDER_PAY, 2) * $division : 0;
                $db->exec('UPDATE `v4_ladder` SET `score` = ?, `against` = ?, `result` = ?, `money` = ? WHERE `week` = ? AND `gang` = ?', [$us, $them, $result, $money, $was, $id]);
                if ($result === 'won' || $result === 'lost') {
                    $rungs[$id] = max(0, min($top, $rungs[$id] + ($result === 'won' ? 1 : -1)));
                    $db->exec('UPDATE `v4_gang` SET `rung` = ? WHERE `gang` = ?', [$rungs[$id], $id]);
                }
                if ($money > 0) {
                    vault_why('ladder');
                    vault_give($id, $money, MCC_LADDER_CRYSTALS);
                }
                if ($result !== 'none') {
                    [$name, $step] = ladder_name($rungs[$id]);
                    $who = $rival > 0 ? (isset($gangs[$rival]) ? gang_link($gangs[$rival]) : 'a gang that is no more') : 'your own week before';
                    gang_log($id, 'The ladder: ' . ['won' => 'beat', 'lost' => 'lost to', 'drew' => 'drew with'][$result] . " {$who}, " . number_format($us) . ' to ' . number_format($them) . ". "
                        . ($money > 0 ? gang_sum($money, MCC_LADDER_CRYSTALS) . ' went in the vault. ' : '') . "Now on {$name}, rung {$step}.");
                }
            }
            $active = $db->all('SELECT DISTINCT `u`.`gang` FROM `users` AS `u` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `u`.`gang` WHERE `u`.`laston` > ?', [time() - MCC_LADDER_ACTIVE_DAYS * 86400]);
            $in = [];
            foreach ($active as $a) {
                $id = (int)$a['gang'];
                $in[$id] = ['rung' => $rungs[$id] ?? 0, 'last' => $scores[$id] ?? 0, 'met' => (int)($before[$id]['rival'] ?? 0), 'alone' => isset($before[$id]) && (int)$before[$id]['rival'] === 0];
            }
            $pairs = ladder_pairs($in);
            foreach ($pairs as $id => $rival) {
                $db->run('REPLACE INTO `v4_ladder` (`week`, `gang`, `rival`, `rung`, `against`) VALUES (?, ?, ?, ?, ?)', [$week, $id, $rival, $in[$id]['rung'], $rival === 0 ? $in[$id]['last'] : 0]);
            }
            $db->exec('DELETE FROM `v4_gang_deeds` WHERE `week` < ?', [turf_week(time() - (MCC_GANG_DEEDS_WEEKS + 1) * 7 * 86400)]);
            $db->exec('DELETE FROM `v4_gang_paid` WHERE `day` < ?', [date('Y-m-d', time() - 7 * 86400)]);
            $db->exec('DELETE FROM `v4_gang_shifts` WHERE `day` < ?', [date('Y-m-d', time() - 7 * 86400)]);
            $db->exec('DELETE FROM `v4_ladder` WHERE `week` < ?', [turf_week(time() - 26 * 7 * 86400)]);
            return count($pairs);
        });
    } finally {
        $db->run("SELECT RELEASE_LOCK(CONCAT('mcc_ladder', '_', LEFT(MD5(DATABASE()), 16)))");
    }
}

/** This week's match for a gang: its row with the rival's gangNAME, gangPREF and 'theirs' (the rival's score now), or null if it is not in one. */
function ladder_match(int $gang): ?array
{
    global $db;
    $m = $db->row('SELECT `l`.*, `g`.`gangID`, `g`.`gangNAME`, `g`.`gangPREF` FROM `v4_ladder` AS `l` LEFT JOIN `gangs` AS `g` ON `g`.`gangID` = `l`.`rival` WHERE `l`.`week` = ? AND `l`.`gang` = ?', [turf_week(), $gang]);
    return $m === null ? null : $m + ['theirs' => $m['gangID'] !== null ? ladder_score(gang_board((int)$m['rival'])) : (int)$m['against']];
}

/** The whole ladder, top first: gangID, gangNAME, gangPREF, rung, and place (equal rungs share one). */
function ladder_table(int $limit = 50): array
{
    global $db;
    return $db->all('SELECT `g`.`gangID`, `g`.`gangNAME`, `g`.`gangPREF`, `g`.`gangRESPECT`, `h`.`rung`, (SELECT COUNT(*) + 1 FROM `v4_gang` AS `x` WHERE `x`.`rung` > `h`.`rung`) AS `place` FROM `v4_gang` AS `h` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `h`.`gang`
                     WHERE `g`.`gangID` NOT IN (SELECT `gang` FROM `v4_resident_gangs`) ORDER BY `h`.`rung` DESC, `g`.`gangRESPECT` DESC, `g`.`gangID` LIMIT ' . max(1, min(200, $limit)));
}

/* ---- newcomers ---- */

const MCC_GANG_PITCH = 120;                // characters in the line on a gang's card: see gang_set_card() (Crewlist.php)

/**
 * Gangs that want newcomers and have room, busiest first. Each: id, name and pitch (plain text as typed: pass them through e()),
 * members, active (members seen in the last seven days), place (on the ladder), division (its name).
 * With $level, those that would take somebody of that level: after the ones with a card, the players' gangs that never said, unless their door is shut; and none that $me still has to wait to ask again.
 */
function gangs_recruiting(int $limit = 5, ?int $level = null, int $me = 0): array
{
    global $db;
    $out = [];
    [$which, $params] = ['`h`.`open` > 0', []];
    if ($level !== null) {
        [$may, $params] = crew_may_ask_sql('`g`.`gangID`', $me);
        $which = "`h`.`open` >= 0 AND `h`.`want_level` <= ? AND NOT EXISTS (SELECT 1 FROM `v4_resident_gangs` AS `r` WHERE `r`.`gang` = `g`.`gangID`) AND {$may}";
        array_unshift($params, $level);
    }
    foreach ($db->all("SELECT * FROM (SELECT `g`.`gangID`, `g`.`gangNAME`, `g`.`gangCAPACITY`, `h`.`pitch`, `h`.`rung`, `h`.`open`, (SELECT COUNT(*) FROM `users` AS `u` WHERE `u`.`gang` = `g`.`gangID`) AS `members`, (SELECT COUNT(*) FROM `users` AS `u` WHERE `u`.`gang` = `g`.`gangID` AND `u`.`laston` > ?) AS `active`,
                              (SELECT COUNT(*) + 1 FROM `v4_gang` AS `x` WHERE `x`.`rung` > `h`.`rung`) AS `place`
                              FROM `v4_gang` AS `h` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `h`.`gang` WHERE {$which}) AS `o` WHERE `members` < `gangCAPACITY` AND `active` > 0 ORDER BY `open` > 0 DESC, `active` DESC, `place`, `gangID` LIMIT " . max(1, min(50, $limit)), [time() - 7 * 86400, ...$params]) as $r) {
        $out[] = ['id' => (int)$r['gangID'], 'name' => gang_plain($r['gangNAME']), 'pitch' => (string)$r['pitch'], 'members' => (int)$r['members'], 'active' => (int)$r['active'], 'place' => (int)$r['place'], 'division' => ladder_name((int)$r['rung'])[0]];
    }
    return $out;
}
