<?php
declare(strict_types=1);

/**
 * How a won fight ends. v2 had three pages (mug, hospitalise, leave) each carrying its own copy of the same code,
 * and each read the loser's row, decided, then wrote: so two requests arriving together both passed the "already
 * finished?" check, and a mugging could take the loser's money twice. Here the loser's row is locked while the
 * outcome is worked out and written, so a fight is finished once.
 *
 * Anything that wants to react to a fight being won (bounties, for one) registers with fight_listen().
 */
const MCC_FIGHT_ENDINGS = ['mug', 'hospitalise', 'leave'];

/** Things to call when a fight is won: fn(array $winner, array $loser, string $how, array $result): ?string (a line to show the winner). */
$GLOBALS['mcc_fight_listeners'] ??= [];

function fight_listen(callable $listener): void
{
    $GLOBALS['mcc_fight_listeners'][] = $listener;
}

/** Whether two gangs are at war with each other. A war whose time is up is over, whether or not it has been settled yet. */
function fight_at_war(int $a, int $b): bool
{
    global $db;
    return $a > 0 && $b > 0 && $a !== $b && (int)$db->value(
        'SELECT COUNT(*) FROM `gangwars` AS `w` LEFT JOIN `v4_wars` AS `t` ON `t`.`id` = `w`.`warID` WHERE ((`w`.`warDECLARER` = ? AND `w`.`warDECLARED` = ?) OR (`w`.`warDECLARED` = ? AND `w`.`warDECLARER` = ?)) AND ' . MCC_WAR_LIVE, [$a, $b, $a, $b]) > 0;
}

/**
 * What the endings do: minutes in hospital, before anything for the winner's level is added, and the respect that
 * changes hands when the two gangs are at war.
 */
const MCC_FIGHT_STAY = ['mug' => [20, 40], 'hospitalise' => [50, 150], 'leave' => [10, 20]];
/** The tent's easiest fighters are the only ones a newcomer can beat, so they are on their feet again in minutes: [up to this level, minutes]. */
const MCC_FIGHT_NURSE = [3, 2];
const MCC_FIGHT_RESPECT = ['mug' => 2, 'hospitalise' => 3, 'leave' => 1];

/** Beating the same house fighter again is worth one part in this many of the experience. */
const MCC_FIGHT_AGAIN = 10;
/** And a win teaches a resident one part in this many: most of what they learn is at work, or they would all be at the top in a few months. */
const MCC_FIGHT_RESIDENT = 40;

/**
 * Finish a fight $me (the winner's player row, as in $ir) has won against player $loser_id.
 *
 * $also is said at the end of the loser's message, as HTML with a space before it. Returns null if there is nothing to finish (no such player, or they have already been dealt with). Otherwise:
 * ['loser' => their row, 'stole' => money taken, 'exp' => experience gained, 'hospital' => minutes,
 *  'respect' => gang respect gained, 'bot_money' => challenge-bot prize, 'notes' => lines from listeners]
 */
function fight_win(array $me, int $loser_id, string $how, string $log = '', string $also = ''): ?array
{
    global $db;
    if (!in_array($how, MCC_FIGHT_ENDINGS, true)) {
        throw new InvalidArgumentException('Not a way to end a fight.');
    }
    $userid = (int)$me['userid'];
    $result = null;
    // If this could break the loser's gang, everybody and every gang its end would touch is locked too, players first.
    // Worked out before the transaction starts, so that everything read inside it is current.
    [$people, $gangs] = [[$userid, $loser_id], [(int)$me['gang']]];
    $theirs = $db->row('SELECT `g`.`gangID`, `g`.`gangRESPECT` FROM `users` AS `u` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `u`.`gang` WHERE `u`.`userid` = ?', [$loser_id]);
    if ($theirs !== null) {
        $gangs[] = (int)$theirs['gangID'];
        if ((int)$theirs['gangRESPECT'] <= MCC_FIGHT_RESPECT[$how] && fight_at_war((int)$me['gang'], (int)$theirs['gangID'])) {
            array_push($people, ...gang_close_people((int)$theirs['gangID']));
            array_push($gangs, ...gang_close_gangs((int)$theirs['gangID']));
        }
    }
    $db->transaction(function () use ($db, $me, $userid, $loser_id, $how, $log, $also, $people, $gangs, &$result) {
        // lock both, lower number first as everywhere: anything else finishing this fight waits here, then sees hp = 1 and stops
        gang_lock('SELECT `userid` FROM `users` WHERE `userid` IN (%s) ORDER BY `userid` FOR UPDATE', 'userid', $people);
        $r = $db->row('SELECT * FROM `users` WHERE `userid` = ? FOR UPDATE', [$loser_id]);
        if ($r === null || (int)$r['hp'] === 1 || $loser_id === $userid) {
            return;
        }
        // the gangs before anything is read without a lock: what a gang has when it is broken is what it has now, and not what it had before the wait
        $locked = (int)$me['gang'] > 0 && (int)$r['gang'] > 0 ? gang_lock('SELECT * FROM `gangs` WHERE `gangID` IN (%s) ORDER BY `gangID` FOR UPDATE', 'gangID', [...$gangs, (int)$r['gang']]) : [];
        $stole = 0;
        $exp = 0;
        $share = fair_share($me, $r);          // the same person again, or somebody far weaker, is worth less (engine/mods/Fair.php)
        $link = "<a href='viewuser.php?u={$userid}'>" . e($me['username']) . '</a>';
        if ($how === 'mug') {
            // the winner's bonus is more out of the same pocket: nothing is paid that the loser did not have
            $pocket = max(0, (int)$r['money']);
            $stole = min($pocket, bonus_apply((int)round($share * $pocket / (random_int(200, 5000) / 10)), $userid, 'mug_pay'));
            $hospital = random_int(...MCC_FIGHT_STAY['mug']) + (int)floor($me['level'] / 8);
            $reason = "Mugged by {$link}";
            $event = "{$link} mugged you and stole " . money_formatter($stole) . '.';
            $logged = $stole;
        } elseif ($how === 'hospitalise') {
            $hospital = random_int(...MCC_FIGHT_STAY['hospitalise']) + (int)floor($me['level'] / 2);
            $reason = "Hospitalized by {$link}";
            $event = "{$link} beat you up.";
            $logged = -1;
        } else {
            $qe = (int)$r['level'] ** 3;
            if ((int)$r['user_level'] === 0 && (resident_named($r['username']) ? !resident_named($me['username']) && resident_taught($userid, $loser_id) : $db->value('SELECT 1 FROM `challengesbeaten` WHERE `userid` = ? AND `npcid` = ? LIMIT 1', [$userid, $loser_id]) !== null)) {
                $qe = intdiv($qe, MCC_FIGHT_AGAIN);      // a house fighter teaches most of it the first time
            }
            if (resident_named($me['username'])) {
                $qe = (int)($qe / MCC_FIGHT_RESIDENT / resident_quicker(resident_at_war((int)$me['gang'])));      // as with their work (resident_earns()): more fights in a day, and no more learned in it
            }
            $exp = bonus_apply((int)round($share * random_int(intdiv($qe, 2), $qe)), $userid, 'exp_gain');
            $hospital = random_int(...MCC_FIGHT_STAY['leave']);
            $reason = "Left by {$link}";
            $event = "{$link} attacked you and left you lying outside the hospital.";
            $logged = -2;
        }
        $hospital = fair_stay(max(1, bonus_apply($hospital, $loser_id, 'hospital_time')), $share);
        if ((int)$r['user_level'] === 0 && (int)$r['level'] <= MCC_FIGHT_NURSE[0] && $db->value('SELECT 1 FROM `challengebots` WHERE `cb_npcid` = ? LIMIT 1', [$loser_id]) !== null) {
            $hospital = min($hospital, MCC_FIGHT_NURSE[1]);
        }
        $db->exec('UPDATE `users` SET `hp` = 1, `money` = `money` - ?, `hospital` = ?, `hospreason` = ? WHERE `userid` = ?', [$stole, $hospital, $reason, $loser_id]);
        $db->exec('UPDATE `users` SET `exp` = `exp` + ?, `money` = `money` + ?, `attacking` = 0 WHERE `userid` = ?', [$exp, $stole, $userid]);
        ledger_add($loser_id, 'money', -$stole, 'mugged');
        ledger_add($userid, 'money', $stole, 'mugging');
        $rest = fair_beaten($me, $r, $hospital);
        event_add($loser_id, $event . $also . ($rest > 0 ? ' When you are back on your feet, nobody can start on you for ' . fair_left($rest * 60) . ', unless you start on somebody.' : ''));
        $db->insert('attacklogs', ['attacker' => $userid, 'attacked' => $loser_id, 'result' => 'won', 'time' => time(), 'stole' => $logged, 'attacklog' => $log]);

        // gangs at war: respect moves from the loser's gang to the winner's, the war's score goes up, and a gang with none
        // left is finished. (It used to be finished by any lost fight once it had none, at war or not. Now only a war can.)
        $respect = 0;
        if ((int)$me['gang'] > 0 && (int)$r['gang'] > 0) {
            $ga = $locked[(int)$r['gang']] ?? null;
            if ($ga !== null && fight_at_war((int)$me['gang'], (int)$r['gang'])) {
                $points = $respect = MCC_FIGHT_RESPECT[$how];
                if (resident_named($ga['gangNAME']) !== resident_named($locked[(int)$me['gang']]['gangNAME'] ?? '')
                    && ((resident_named($ga['gangNAME']) && (int)$r['user_level'] !== 0) || gang_war_same((int)$me['gang'], (int)$r['gang'], $userid, $loser_id))) {
                    $respect = 0;              // between players and residents, what does not score moves no respect either, nor does beating a player who sits with them: a gang of theirs is not to be farmed for it
                }
                $db->exec('UPDATE `gangs` SET `gangRESPECT` = `gangRESPECT` - ? WHERE `gangID` = ?', [$respect, (int)$r['gang']]);
                $db->exec('UPDATE `gangs` SET `gangRESPECT` = `gangRESPECT` + ? WHERE `gangID` = ?', [$respect, (int)$me['gang']]);
                gang_war_hit((int)$me['gang'], (int)$r['gang'], $userid, $loser_id, (int)$r['location'], $points);
                if ($respect > 0 && (int)$ga['gangRESPECT'] <= $respect) {
                    gang_close($ga);
                }
            }
        }

        // challenge bots pay a prize the first time a player beats them. (v2 had this test the wrong way round:
        // it paid only players already recorded as having beaten the bot, which nobody could be, so it never paid.)
        $bot_money = 0;
        if ((int)$r['user_level'] === 0) {
            $prize = $db->value('SELECT `cb_money` FROM `challengebots` WHERE `cb_npcid` = ?', [$loser_id]);
            if ($prize !== null && (int)$db->value('SELECT COUNT(*) FROM `challengesbeaten` WHERE `userid` = ? AND `npcid` = ?', [$userid, $loser_id]) === 0) {
                $bot_money = (int)$prize;
                $db->exec('UPDATE `users` SET `money` = `money` + ? WHERE `userid` = ?', [$bot_money, $userid]);
                $db->insert('challengesbeaten', ['userid' => $userid, 'npcid' => $loser_id]);
                ledger_add($userid, 'money', $bot_money, 'challenge bot prize');
            }
        }
        $result = ['loser' => $r, 'stole' => $stole, 'exp' => $exp, 'hospital' => $hospital, 'respect' => $respect, 'bot_money' => $bot_money, 'notes' => []];
    });
    if ($result === null) {
        return null;
    }
    if (function_exists('progress_add')) {
        progress_add($userid, 'fights_won');
    }
    if ((int)$result['loser']['user_level'] !== 0 || resident_named($result['loser']['username'])) {          // nobody calls the police about a challenge bot
        heat_add($userid, arms_heat($userid, MCC_HEAT_FIGHTS[$how]), ['mug' => 'mugged', 'hospitalise' => 'put in hospital', 'leave' => 'left in the gutter'][$how] . ' ' . $result['loser']['username']);
    }
    foreach ($GLOBALS['mcc_fight_listeners'] as $listener) {
        $note = $listener($me, $result['loser'], $how, $result);
        if (is_string($note) && $note !== '') {
            $result['notes'][] = $note;
        }
    }
    return $result;
}
