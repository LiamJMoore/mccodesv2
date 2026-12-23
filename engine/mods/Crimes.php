<?php
declare(strict_types=1);

/**
 * Crimes. Staff write them (staff_crimes.php); this works out the odds, commits them and keeps two tallies:
 *
 * Mastery: each time a crime comes off it counts towards five ranks in that crime. A rank adds a little to its pay
 * and its chance, so an old favourite stays worth doing.
 * The streak: clean crimes in a row, of any kind. Each adds a little to the next one's pay; one failure ends it.
 *
 * How it is told: a crime can end in several ways that read differently and are otherwise the same (crime_words()). Staff write more than one
 * with --- on a line between them; the ready-made crimes have more in engine/capers/endings.php.
 *
 * What the player is good at, near things, and doing one properly: engine/mods/Caper.php.
 */
const MCC_MASTERY = [10 => 'Rookie', 50 => 'Regular', 150 => 'Old hand', 400 => 'Professional', 1000 => 'Master'];   // successes needed => the rank's name
const MCC_MASTERY_PAY = 2;                 // percent added to the crime's pay by each rank...
const MCC_MASTERY_CHANCE = 1;              // ...and points added to its chance
const MCC_STREAK_PAY = 1;                  // percent added to pay by each clean crime in a row...
const MCC_STREAK_MAX = 10;                 // ...counting this many at most
const MCC_CRIME_ENDS = ['win' => 'crimeSTEXT', 'fail' => 'crimeFTEXT', 'jail' => 'crimeJTEXT'];
const MCC_CRIME_SAID = 24;                 // endings remembered, so that none of them comes round again soon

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
 * exp, will and IQ. $points is what their trade adds (caper_points()): it lifts nothing past MCC_CAPER_TOP, and a crime that
 * cannot fail stays one. Throws FormulaError if staff's sum cannot be worked out.
 */
function crime_chance(string $formula, array $who, int $extra = 0, int $points = 0): int
{
    $v = formula_value($formula, ['LEVEL' => $who['level'], 'CRIMEXP' => $who['crimexp'], 'EXP' => $who['exp'], 'WILL' => $who['will'], 'IQ' => $who['IQ']]);
    $v += $extra;
    if ($points !== 0 && $v < MCC_CAPER_TOP) {
        $v = min(MCC_CAPER_TOP, $v + $points);
    }
    return (int)floor(max(0.0, min(100.0, $v)));
}

/** The chance to show: ['chance', 'about']. A sum that uses rand() changes every time, so its average is shown and marked. */
function crime_odds(string $formula, array $who, int $extra = 0, int $points = 0): array
{
    if (!preg_match('/\brand\s*\(/i', $formula)) {
        return ['chance' => crime_chance($formula, $who, $extra, $points), 'about' => false];
    }
    $sum = 0;
    for ($i = 0; $i < 60; $i++) {
        $sum += crime_chance($formula, $who, $extra, $points);
    }
    return ['chance' => (int)round($sum / 60), 'about' => true];
}

function crime_streak(int $userid): array
{
    global $db;
    $r = $db->row('SELECT `streak`, `best` FROM `v4_crime_streak` WHERE `userid` = ?', [$userid]);
    return ['streak' => (int)($r['streak'] ?? 0), 'best' => (int)($r['best'] ?? 0)];
}

/** Every crime by group, in the order staff set, each with the player's own tally: [['id' => , 'name' => , 'trade' => , 'crimes' => [rows]], ...]. */
function crime_board(int $userid): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT `c`.*, `g`.`cgNAME`, `g`.`craft`, `i`.`itmname`, COALESCE(`m`.`done`, 0) AS `done` FROM `crimes` AS `c`
                       LEFT JOIN `crimegroups` AS `g` ON `g`.`cgID` = `c`.`crimeGROUP` LEFT JOIN `items` AS `i` ON `i`.`itmid` = `c`.`crimeSUCCESSITEM`
                       LEFT JOIN `v4_crime_mastery` AS `m` ON `m`.`userid` = ? AND `m`.`crime` = `c`.`crimeID`
                       ORDER BY `g`.`cgID` IS NULL, `g`.`cgORDER`, `g`.`cgID`, `c`.`crimeBRAVE`, `c`.`crimeID`', [$userid]) as $c) {
        $id = $c['cgNAME'] === null ? 0 : (int)$c['crimeGROUP'];
        $out[$id] ??= ['id' => $id, 'name' => $c['cgNAME'] ?? 'Odd jobs', 'trade' => caper_of($c), 'crimes' => []];
        $out[$id]['crimes'][] = $c;
    }
    return array_values($out);
}

/**
 * Commit a crime. Returns ['result' => 'win', 'fail' or 'jail', 'crime' => row, 'money', 'crystals', 'exp', 'item', 'jail', 'streak' (after),
 * 'rank_up' => the new rank or 0, 'learned' => from caper_learn(), 'hurt', 'part' => how a near thing went, or ''], or ['result' => 'missing', 'broken', 'locked', 'hours', 'snag' or 'brave'] when nothing happened and nothing was spent.
 */
function crime_commit(int $userid, int $crime): array
{
    global $db;
    $c = caper_crime($crime);
    if ($c === null) {
        return ['result' => 'missing'];
    }
    if (weather_crime_shut($c, weather_city_of($userid)) !== '') {
        return ['result' => 'hours', 'crime' => $c];
    }
    $bonus = ['pay' => bonus_percent($userid, 'crime_pay') + (weather_crime_hours($c) !== '' ? MCC_WEATHER_HOURS_PAY : 0), 'chance' => bonus_percent($userid, 'crime_success')];
    $later = [];
    $out = $db->transaction(function () use ($db, $userid, $crime, $c, $bonus, &$later): array {
        $later = [];
        // the player's row is held until the end, so crimes from several logins happen one after another
        $me = caper_player($userid, true);
        if ($me === null || $me['jail'] > 0 || $me['hospital'] > 0) {
            return ['result' => 'locked'];
        }
        $streak = crime_streak($userid);
        $done = (int)$db->value('SELECT `done` FROM `v4_crime_mastery` WHERE `userid` = ? AND `crime` = ?', [$userid, $crime], 0);
        $extra = crime_extra($bonus['pay'], $bonus['chance'], $done, $streak['streak']);
        $row = caper_row($userid, true);
        if (isset($row['job']['snag'])) {                                    // somebody has them by the collar: that first (CaperScene.php)
            return ['result' => 'snag'];
        }
        $trade = caper_of($c);
        $bar = (int)$c['crimeBRAVE'] / max(1, (int)$me['maxbrave']);
        try {
            $chance = crime_chance((string)$c['crimePERCFORM'], $me, $extra['chance'], array_sum(caper_points($trade, $me, $row)) + (wake_mark($row, $crime)[0] ?? 0));
        } catch (FormulaError) {
            return ['result' => 'broken'];
        }
        if (!bar_spend($userid, 'brave', (int)$c['crimeBRAVE'])) {
            return ['result' => 'brave'];
        }
        $out = ['result' => 'fail', 'crime' => $c, 'money' => 0, 'crystals' => 0, 'exp' => 0, 'item' => '', 'jail' => 0, 'streak' => 0, 'rank_up' => 0, 'part' => '', 'hurt' => 0];
        $roll = random_int(1, 100);
        if ($roll > $chance) {
            $out['ran'] = $streak['streak'];
            $db->exec('UPDATE `v4_crime_streak` SET `streak` = 0 WHERE `userid` = ?', [$userid]);
            if (random_int(1, 2) === 2) {
                $out['result'] = 'jail';
                $out['jail'] = crime_jail($userid, $c);
            } elseif ($chance > 0 && $roll <= $chance + MCC_CAPER_NEAR) {          // so near that you come away with part of it
                $out['part'] = caper_mishap($trade);
                $level = caper_level((int)($row['skill'][$trade] ?? 0));
                $out = array_merge($out, crime_pay($userid, $c, $extra['pay'], MCC_CAPER_KEEP[$out['part']] + ($out['part'] === 'drop' && $level >= 10 ? 15 : 0), false));
                $out['hurt'] = $out['part'] === 'hurt' ? caper_hurt($userid, $me, $level) : 0;
            }
        } else {
            $out['result'] = 'win';
            $out = array_merge($out, crime_pay($userid, $c, $extra['pay'], 100, true));
            $out['streak'] = $streak['streak'] + 1;
            $out['rank_up'] = crime_tally($userid, $crime, $done);
        }
        if ($out['part'] === '') {
            $out['said'] = crime_words($c, $out['result'], $row, $out['streak'], (int)$me['location']);
        }
        $out['learned'] = caper_learn($row, $trade, $bar, $out['result'] === 'win' ? 'win' : ($out['part'] !== '' ? 'part' : 'fail'), $out['result'] === 'win' ? MCC_CAPER_FIND['press'] : 0);
        $out['learned']['more'] = wake_saw($userid, $row, $trade, ['end' => $out['result'], 'last' => $row['last'], 'seen' => $out['part'] === 'seen', 'hurt' => $out['part'] === 'hurt', 'drop' => $out['part'] === 'drop'], $c, $bar, $later);
        $row['last'] = $crime;
        caper_save($userid, $row);
        return $out;
    });
    if (isset($out['part'])) {
        crime_after($userid, $c, $out['result'], $out, $out['result'] === 'win', $out['part'] === 'seen' ? 1 : 0);
        wake_after($userid, $later);
    }
    return $out;
}

// ---- the parts a crime is made of, for one press and for a job done properly (engine/mods/CaperScene.php). The first three want the player's row held.

/** Pay $share percent of a crime: money and experience, and for all of it the gold and the item too. $extra is percent more money. */
function crime_pay(int $userid, array $c, int $extra, int $share, bool $whole): array
{
    global $db;
    $base = (int)$c['crimeSUCCESSMUNY'];
    $out = ['money' => (int)round($base * (100 + $extra) / 100 * $share / 100), 'crystals' => $whole ? (int)$c['crimeSUCCESSCRYS'] : 0, 'exp' => bonus_apply((int)((int)($base / 8) * $share / 100), $userid, 'exp_gain'), 'item' => ''];
    $db->exec('UPDATE `users` SET `money` = `money` + ?, `crystals` = `crystals` + ?, `exp` = `exp` + ?, `crimexp` = `crimexp` + ? WHERE `userid` = ?',
        [$out['money'], $out['crystals'], $out['exp'], $whole ? (int)$c['crimeXP'] : 0, $userid]);
    ledger_add($userid, 'money', $out['money'], (string)$c['crimeNAME']);
    ledger_add($userid, 'crystals', $out['crystals'], (string)$c['crimeNAME']);
    if ($whole && (int)$c['crimeSUCCESSITEM'] > 0) {
        item_add($userid, (int)$c['crimeSUCCESSITEM'], 1);
        $out['item'] = (string)($c['itmname'] ?? '');
    }
    return $out;
}

/** One more clean one on the streak and on the crime's own tally. Returns the rank just reached, or 0. */
function crime_tally(int $userid, int $crime, int $done): int
{
    global $db;
    $db->run('INSERT INTO `v4_crime_mastery` (`userid`, `crime`, `done`) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE `done` = `done` + 1', [$userid, $crime]);
    $db->run('INSERT INTO `v4_crime_streak` (`userid`, `streak`, `best`) VALUES (?, 1, 1) ON DUPLICATE KEY UPDATE `streak` = `streak` + 1, `best` = GREATEST(`best`, `streak`)', [$userid]);
    return crime_rank($done + 1) > crime_rank($done) ? crime_rank($done + 1) : 0;
}

/** To a cell, for as long as the crime says. Returns the minutes. */
function crime_jail(int $userid, array $c): int
{
    global $db;
    $minutes = (int)$c['crimeJAILTIME'] > 0 ? arrest_minutes((int)$c['crimeJAILTIME'], $userid) : 0;
    $db->exec('UPDATE `users` SET `jail` = ?, `jail_reason` = ? WHERE `userid` = ?', [$minutes, $c['crimeJREASON'], $userid]);
    return $minutes;
}

/** When it is over and nothing is locked: the counters, the news and the heat. $counts: whether it is a crime that came off; $seen: witnesses. */
function crime_after(int $userid, array $c, string $result, array $out, bool $counts, int $seen): void
{
    if ($counts) {
        progress_add($userid, 'crimes');
    }
    ability_crime($userid, $c, $result, $out);
    if ($out['money'] > 0) {
        progress_add($userid, 'crime_money', $out['money']);
        $counts ? best_try($userid, 'crime', $out['money']) : null;
    }
    if (($out['ran'] ?? 0) > 0) {                // the clean ones in a row that this has put an end to (Bests.php)
        best_try($userid, 'clean', $out['ran']);
    }
    if ($out['rank_up'] === count(MCC_MASTERY)) {
        wire_post('crime', $userid, 'has mastered a crime: ' . $c['crimeNAME']);
    }
    if (!empty($out['tidy'])) {                  // left as it was found (Elders.php): nobody knows there is anything to look for
        return;
    }
    heat_crime($userid, $c, $result);
    if ($seen > 0 && $result !== 'jail') {
        heat_add($userid, MCC_CAPER_SEEN * $seen, 'were seen at it: ' . $c['crimeNAME']);
    }
}

/** What staff wrote for one end of a crime: one way of putting it, or several with --- on a line of its own between them. */
function crime_versions(string $text): array
{
    $all = array_values(array_filter(array_map(trim(...), preg_split('/^[ \t]*---+[ \t]*\r?$/m', $text)), fn (string $x): bool => $x !== ''));
    return $all ?: [''];
}

/** The ready-made city's own words for a crime: [how it starts, works, fails, caught], or null. */
function crime_ready_made(string $name): ?array
{
    static $all = null;
    if ($all === null) {
        $all = [];
        foreach ([require __DIR__ . '/../world/crimes.php', (require __DIR__ . '/../world/more/crimes.php')['crimes']] as $groups) {
            foreach (array_merge(...array_values($groups)) as $c) {
                $all[$c[0]] = array_map(trim(...), array_slice($c, 6, 4));
            }
        }
    }
    return $all[$name] ?? null;
}

/** The further endings: engine/capers/endings.php. */
function crime_endings(): array
{
    static $all = null;
    return $all ??= require __DIR__ . '/../capers/endings.php';
}

/** Every way one end ('win', 'fail' or 'jail') of a crime can be told now. The further endings join in only where both the start and that end are still the ready-made city's words. */
function crime_tellings(array $c, string $end, int $streak = 0, int $city = 0): array
{
    $all = crime_versions((string)$c[MCC_CRIME_ENDS[$end]]);
    $n = array_search($end, array_keys(MCC_CRIME_ENDS), true);
    $made = crime_ready_made((string)$c['crimeNAME']);
    if ($made === null || $all !== [$made[$n + 1]] || trim((string)$c['crimeITEXT']) !== $made[0]) {
        return $all;
    }
    $more = crime_endings();
    $all = [...$all, ...($more['crimes'][$c['crimeNAME']] ?? $more['any'])[$n]];
    if ($streak >= MCC_STREAK_MAX) {
        $all = [...$all, ...$more['when']['run'][$n]];
    }
    if ($city > 0 && !($sky = weather_at($city))['off']) {
        $all = [...$all, ...(in_array($sky['as'] ?? $sky['key'], ['rain', 'storm'], true) ? $more['when']['rain'][$n] : []), ...(weather_dark($city) ? $more['when']['night'][$n] : [])];
    }
    return $all;
}

/**
 * Choose how it is told, and remember it in the player's row (caper_row(), to be saved by whoever asked): one they have not read lately, or
 * when they have read them all lately, one of the two they read longest ago. So never the same twice running where there are two.
 */
function crime_words(array $c, string $end, array &$row, int $streak = 0, int $city = 0): string
{
    $all = [];
    foreach (crime_tellings($c, $end, $streak, $city) as $x) {
        $all[substr(hash('crc32b', $x), 0, 6)] = $x;
    }
    $read = array_values((array)($row['life']['said'] ?? []));
    $fresh = array_values(array_diff(array_map(strval(...), array_keys($all)), $read));
    if (!$fresh) {
        $fresh = array_slice(array_values(array_filter($read, fn ($k): bool => isset($all[$k]))), 0, count($all) > 2 ? 2 : 1);
    }
    $key = $fresh[random_int(0, count($fresh) - 1)];
    $row['life']['said'] = array_slice([...array_values(array_diff($read, [$key])), $key], -MCC_CRIME_SAID);
    return $all[$key];
}

/** 'a regular', 'an old hand'. */
function crime_rank_a(int $rank): string
{
    return ($rank === 3 ? 'an ' : 'a ') . strtolower(crime_rank_name($rank));
}

/** What crime_commit() returned, as the card the player sees. The words of a crime are staff's own and may hold HTML. $level: a level just reached. */
function crime_said(array $r, int $level = 0): string
{
    $c = $r['crime'] ?? null;
    $words = fn (string $end): string => $r['said'] ?? crime_versions((string)$c[MCC_CRIME_ENDS[$end]])[0];
    $more = (($r['rank_up'] ?? 0) > 0 ? ' ' . (crime_endings()['rank'][$r['rank_up']] ?? '') : '') . ($level > 0 ? " <b>You are now level {$level}.</b>" : '') . (isset($r['learned']) ? caper_after($r['learned']) : '');
    switch ($r['result']) {
        case 'missing':
            return play_outcome('info', 'No such crime', 'Invalid crime. Whoever told you about it was having you on.');
        case 'broken':
            return play_outcome('info', 'Not today', 'This crime has not been set up correctly, so it cannot be attempted. It cost you nothing. Please tell a member of staff.');
        case 'locked':
            return play_outcome('info', 'You are going nowhere', 'No crimes from a cell or a hospital bed. Nothing was spent.');
        case 'snag':
            return play_outcome('info', 'Not now', 'You are still in the middle of a job that has gone wrong. Nothing was spent.');
        case 'hours':
            return play_outcome('info', 'Wrong time of day', weather_crime_hours($c) === 'dark' ? 'That one wants the dark. Come back from 17:00, or when the weather turns the lights down. Nothing was spent.' : 'That one is for daylight and office hours. Come back from 05:00. Nothing was spent.');
        case 'brave':
            return play_outcome('info', 'Not enough brave', 'You do not have enough brave for this one. It comes back every five minutes.');
        case 'win':
            $text = $c['crimeITEXT'] . ' ' . str_replace('{money}', number_format($r['money']), $words('win')) . $more;
            $gains = ['money' => $r['money'], 'crystals' => $r['crystals'], 'exp' => $r['exp'], 'item' => $r['item']];
            return $r['rank_up'] > 0
                ? play_outcome('jackpot', 'You are now ' . crime_rank_a($r['rank_up']), $text, $gains + ['mastery' => "Rank {$r['rank_up']} of " . count(MCC_MASTERY)])
                : play_outcome($r['learned']['find'] !== '' ? 'jackpot' : 'win', 'It came off', $text, $gains);
        case 'jail':
            return play_outcome('lose', 'Caught', $c['crimeITEXT'] . ' ' . $words('jail') . $more, ['jail' => $r['jail']]);
        default:
            [$title, $text] = ['drop' => ['You dropped the bag', 'You are three streets away before you feel how light it is.'], 'seen' => ['Somebody saw you', 'You got away with part of it. So did they, with your description.'],
                'hurt' => ['It cost you some skin', 'There was a fence. You have part of it, and part of the money.']][$r['part']] ?? ['It went wrong', $words('fail')];
            return play_outcome('lose', $title, $c['crimeITEXT'] . ' ' . $text . $more, ['money' => $r['money'], 'exp' => $r['exp'], 'hp' => -$r['hurt']]);
    }
}
