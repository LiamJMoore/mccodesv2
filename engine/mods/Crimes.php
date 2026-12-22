<?php
declare(strict_types=1);

/**
 * Crimes. Staff write them (staff_crimes.php); this works out the odds, commits them and keeps two tallies:
 *
 * Mastery: each time a crime comes off it counts towards five ranks in that crime. A rank adds a little to its pay
 * and its chance, so an old favourite stays worth doing.
 * The streak: clean crimes in a row, of any kind. Each adds a little to the next one's pay; one failure ends it.
 */
const MCC_MASTERY = [10 => 'Rookie', 50 => 'Regular', 150 => 'Old hand', 400 => 'Professional', 1000 => 'Master'];   // successes needed => the rank's name
const MCC_MASTERY_PAY = 2;                 // percent added to the crime's pay by each rank...
const MCC_MASTERY_CHANCE = 1;              // ...and points added to its chance
const MCC_STREAK_PAY = 1;                  // percent added to pay by each clean crime in a row...
const MCC_STREAK_MAX = 10;                 // ...counting this many at most

/** The rank a tally of successes has reached: 0 to 5. */
function crime_rank(int $done): int
{
    return count(array_filter(array_keys(MCC_MASTERY), fn (int $need) => $done >= $need));
}

function crime_rank_name(int $rank): string
{
    return array_values(MCC_MASTERY)[$rank - 1] ?? 'Unranked';
}

/** Where a tally stands: ['rank', 'name', 'next' => successes for the next rank or null, 'percent' of the way there]. */
function crime_mastery(int $done): array
{
    $needs = array_merge([0], array_keys(MCC_MASTERY));
    $rank = crime_rank($done);
    $next = $needs[$rank + 1] ?? null;
    return ['rank' => $rank, 'name' => crime_rank_name($rank), 'next' => $next, 'percent' => $next === null ? 100 : intdiv(100 * ($done - $needs[$rank]), $next - $needs[$rank])];
}

/** What is added to a crime's pay (percent) and chance (points), kept under the caps in Bonus.php whatever the source. */
function crime_extra(int $bonus_pay, int $bonus_chance, int $done, int $streak): array
{
    $rank = crime_rank($done);
    return ['pay' => min(MCC_BONUS_KINDS['crime_pay'], $bonus_pay + $rank * MCC_MASTERY_PAY + min($streak, MCC_STREAK_MAX) * MCC_STREAK_PAY),
            'chance' => min(MCC_BONUS_KINDS['crime_success'], $bonus_chance + $rank * MCC_MASTERY_CHANCE)];
}

/**
 * The chance of success as a whole percentage, exactly as crime_commit() rolls it. $who is a row with level, crimexp,
 * exp, will and IQ. Throws FormulaError if staff's sum cannot be worked out.
 */
function crime_chance(string $formula, array $who, int $extra = 0): int
{
    $v = formula_value($formula, ['LEVEL' => $who['level'], 'CRIMEXP' => $who['crimexp'], 'EXP' => $who['exp'], 'WILL' => $who['will'], 'IQ' => $who['IQ']]);
    return (int)floor(max(0.0, min(100.0, $v + $extra)));
}

/** The chance to show: ['chance', 'about']. A sum that uses rand() changes every time, so its average is shown and marked. */
function crime_odds(string $formula, array $who, int $extra = 0): array
{
    if (!preg_match('/\brand\s*\(/i', $formula)) {
        return ['chance' => crime_chance($formula, $who, $extra), 'about' => false];
    }
    $sum = 0;
    for ($i = 0; $i < 60; $i++) {
        $sum += crime_chance($formula, $who, $extra);
    }
    return ['chance' => (int)round($sum / 60), 'about' => true];
}

function crime_streak(int $userid): array
{
    global $db;
    $r = $db->row('SELECT `streak`, `best` FROM `v4_crime_streak` WHERE `userid` = ?', [$userid]);
    return ['streak' => (int)($r['streak'] ?? 0), 'best' => (int)($r['best'] ?? 0)];
}

/** Every crime by group, in the order staff set, each with the player's own tally: [['name' => , 'crimes' => [rows]], ...]. */
function crime_board(int $userid): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT `c`.*, `g`.`cgNAME`, `i`.`itmname`, COALESCE(`m`.`done`, 0) AS `done` FROM `crimes` AS `c`
                       LEFT JOIN `crimegroups` AS `g` ON `g`.`cgID` = `c`.`crimeGROUP` LEFT JOIN `items` AS `i` ON `i`.`itmid` = `c`.`crimeSUCCESSITEM`
                       LEFT JOIN `v4_crime_mastery` AS `m` ON `m`.`userid` = ? AND `m`.`crime` = `c`.`crimeID`
                       ORDER BY `g`.`cgID` IS NULL, `g`.`cgORDER`, `g`.`cgID`, `c`.`crimeBRAVE`, `c`.`crimeID`', [$userid]) as $c) {
        $out[$c['cgNAME'] === null ? 0 : (int)$c['crimeGROUP']]['name'] = $c['cgNAME'] ?? 'Odd jobs';
        $out[$c['cgNAME'] === null ? 0 : (int)$c['crimeGROUP']]['crimes'][] = $c;
    }
    return array_values($out);
}

/**
 * Commit a crime. Returns ['result' => 'win', 'fail' or 'jail', 'crime' => row, 'money', 'crystals', 'exp', 'item', 'jail', 'streak' (after),
 * 'rank_up' => the new rank or 0], or ['result' => 'missing', 'broken', 'locked', 'hours' or 'brave'] when nothing happened and nothing was spent.
 */
function crime_commit(int $userid, int $crime): array
{
    global $db;
    $c = $db->row('SELECT `c`.*, `i`.`itmname` FROM `crimes` AS `c` LEFT JOIN `items` AS `i` ON `i`.`itmid` = `c`.`crimeSUCCESSITEM` WHERE `c`.`crimeID` = ?', [$crime]);
    if ($c === null) {
        return ['result' => 'missing'];
    }
    if (weather_crime_shut($c, weather_city_of($userid)) !== '') {
        return ['result' => 'hours', 'crime' => $c];
    }
    $bonus = ['pay' => bonus_percent($userid, 'crime_pay') + (weather_crime_hours($c) !== '' ? MCC_WEATHER_HOURS_PAY : 0), 'chance' => bonus_percent($userid, 'crime_success')];
    $out = $db->transaction(function () use ($db, $userid, $crime, $c, $bonus): array {
        // the player's row is held until the end, so crimes from several logins happen one after another
        $me = $db->row('SELECT `u`.`level`, `u`.`crimexp`, `u`.`exp`, `u`.`will`, `u`.`jail`, `u`.`hospital`, `s`.`IQ` FROM `users` AS `u`
                        INNER JOIN `userstats` AS `s` ON `s`.`userid` = `u`.`userid` WHERE `u`.`userid` = ? FOR UPDATE', [$userid]);
        if ($me === null || $me['jail'] > 0 || $me['hospital'] > 0) {
            return ['result' => 'locked'];
        }
        $streak = crime_streak($userid);
        $done = (int)$db->value('SELECT `done` FROM `v4_crime_mastery` WHERE `userid` = ? AND `crime` = ?', [$userid, $crime], 0);
        $extra = crime_extra($bonus['pay'], $bonus['chance'], $done, $streak['streak']);
        try {
            $chance = crime_chance((string)$c['crimePERCFORM'], $me, $extra['chance']);
        } catch (FormulaError) {
            return ['result' => 'broken'];
        }
        if (!bar_spend($userid, 'brave', (int)$c['crimeBRAVE'])) {
            return ['result' => 'brave'];
        }
        $out = ['result' => 'fail', 'crime' => $c, 'money' => 0, 'crystals' => 0, 'exp' => 0, 'item' => '', 'jail' => 0, 'streak' => 0, 'rank_up' => 0];
        if (random_int(1, 100) > $chance) {
            $db->exec('UPDATE `v4_crime_streak` SET `streak` = 0 WHERE `userid` = ?', [$userid]);
            if (random_int(1, 2) === 2) {
                $out['result'] = 'jail';
                $out['jail'] = (int)$c['crimeJAILTIME'] > 0 ? max(1, bonus_apply((int)$c['crimeJAILTIME'], $userid, 'jail_time')) : 0;
                $db->exec('UPDATE `users` SET `jail` = ?, `jail_reason` = ? WHERE `userid` = ?', [$out['jail'], $c['crimeJREASON'], $userid]);
            }
            return $out;
        }
        $base = (int)$c['crimeSUCCESSMUNY'];
        $out['result'] = 'win';
        $out['money'] = (int)round($base * (100 + $extra['pay']) / 100);
        $out['crystals'] = (int)$c['crimeSUCCESSCRYS'];
        $out['exp'] = bonus_apply((int)($base / 8), $userid, 'exp_gain');
        $out['streak'] = $streak['streak'] + 1;
        $db->exec('UPDATE `users` SET `money` = `money` + ?, `crystals` = `crystals` + ?, `exp` = `exp` + ?, `crimexp` = `crimexp` + ? WHERE `userid` = ?',
            [$out['money'], $out['crystals'], $out['exp'], (int)$c['crimeXP'], $userid]);
        ledger_add($userid, 'money', $out['money'], (string)$c['crimeNAME']);
        ledger_add($userid, 'crystals', $out['crystals'], (string)$c['crimeNAME']);
        if ((int)$c['crimeSUCCESSITEM'] > 0) {
            item_add($userid, (int)$c['crimeSUCCESSITEM'], 1);
            $out['item'] = (string)($c['itmname'] ?? '');
        }
        $db->run('INSERT INTO `v4_crime_mastery` (`userid`, `crime`, `done`) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE `done` = `done` + 1', [$userid, $crime]);
        $db->run('INSERT INTO `v4_crime_streak` (`userid`, `streak`, `best`) VALUES (?, 1, 1) ON DUPLICATE KEY UPDATE `streak` = `streak` + 1, `best` = GREATEST(`best`, `streak`)', [$userid]);
        if (crime_rank($done + 1) > crime_rank($done)) {
            $out['rank_up'] = crime_rank($done + 1);
        }
        return $out;
    });
    if ($out['result'] === 'win') {
        progress_add($userid, 'crimes');
        progress_add($userid, 'crime_money', $out['money']);
        if ($out['rank_up'] === count(MCC_MASTERY)) {
            wire_post('crime', $userid, 'has mastered a crime: ' . $c['crimeNAME']);
        }
    }
    heat_crime($userid, $c, $out['result']);
    return $out;
}

/** What crime_commit() returned, as the card the player sees. The words of a crime are staff's own and may hold HTML. $level: a level just reached. */
function crime_said(array $r, int $level = 0): string
{
    $c = $r['crime'] ?? null;
    switch ($r['result']) {
        case 'missing':
            return play_outcome('info', 'No such crime', 'Invalid crime. Whoever told you about it was having you on.');
        case 'broken':
            return play_outcome('info', 'Not today', 'This crime has not been set up correctly, so it cannot be attempted. It cost you nothing. Please tell a member of staff.');
        case 'locked':
            return play_outcome('info', 'You are going nowhere', 'No crimes from a cell or a hospital bed. Nothing was spent.');
        case 'hours':
            return play_outcome('info', 'Wrong time of day', weather_crime_hours($c) === 'dark' ? 'That one wants the dark. Come back from 17:00, or when the weather turns the lights down. Nothing was spent.' : 'That one is for daylight and office hours. Come back from 05:00. Nothing was spent.');
        case 'brave':
            return play_outcome('info', 'Not enough brave', 'You do not have enough brave for this one. It comes back every five minutes.');
        case 'win':
            $text = $c['crimeITEXT'] . ' ' . str_replace('{money}', number_format($r['money']), (string)$c['crimeSTEXT']) . ($level > 0 ? " <b>You are now level {$level}.</b>" : '');
            $gains = ['money' => $r['money'], 'crystals' => $r['crystals'], 'exp' => $r['exp'], 'item' => $r['item']];
            return $r['rank_up'] > 0
                ? play_outcome('jackpot', 'You are now ' . ($r['rank_up'] === 3 ? 'an ' : 'a ') . strtolower(crime_rank_name($r['rank_up'])), $text, $gains + ['mastery' => "Rank {$r['rank_up']} of " . count(MCC_MASTERY)])
                : play_outcome('win', 'It came off', $text, $gains);
        case 'jail':
            return play_outcome('lose', 'Caught', $c['crimeITEXT'] . ' ' . $c['crimeJTEXT'], ['jail' => $r['jail']]);
        default:
            return play_outcome('lose', 'It went wrong', $c['crimeITEXT'] . ' ' . $c['crimeFTEXT']);
    }
}
