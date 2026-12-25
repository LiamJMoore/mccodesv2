<?php
declare(strict_types=1);

/**
 * LMCodes: residents on the wrong side of the law. They commit crimes and are caught at some of them, so the cells have people in them; those in a gang try
 * to get each other out; and now and then one puts a price on whoever keeps beating them.
 *
 * CRIME. Staff's own crimes, at staff's own odds, paid for in brave. It is not crime_commit(): for them there is no gold, no item, no heat, no chase and no
 * line of news, and a crime teaches what a shift does, so that they stay at the levels they came in at. What it pays goes through the same pocket as wages.
 *
 * WHAT A PLAYER GETS OUT OF IT. Getting a resident out teaches a player MCC_BUST_RESIDENTS times a day (jail_bust(), Locked.php). Friends leave one another
 * in there for MCC_RESIDENT_SPRING_WAIT first, so that players have first pick.
 *
 * PRICES. Always by a resident on a resident, never on a player: a price takes away the protection a player has. Nothing is sold for one, so all of it is
 * profit, and it takes MCC_RESIDENT_PRICE_ROOM times its amount out of what residents will pay that player in the day (resident_room()). So prices are worth
 * a third of resident_cap() at the very most, to somebody who sells them nothing. More than that, and the poster stays up. They count towards nothing:
 * no mission, ladder, season or achievement (bounty_collect()).
 */
const MCC_RESIDENT_CRIME_ODDS = ['' => 3, 'cards' => 5, 'fence' => 5, 'docks' => 5, 'watch' => 5, 'nurse' => 0, 'organ' => 0];     // beside those in resident_live(): with a thousand of them, about ten are inside at any hour
const MCC_RESIDENT_CRIME_PART = 6;         // no crime that pays more than one part in this many of their pocket, which is what a shift pays
const MCC_RESIDENT_CRIME_JAIL = [15, 120]; // minutes, whatever staff's crime says: long enough to be found, short enough not to hold up a player's job
const MCC_RESIDENT_CRIME_BIG = 90;         // a sentence that long is news...
const MCC_RESIDENT_CRIME_REST = 43200;     // ...for the Wire twice a day at most: there is one every couple of hours, and they read alike
const MCC_RESIDENT_SPRING_WAIT = 1200;     // seconds a friend stays inside before anybody tries
const MCC_RESIDENT_SPRING_ODDS = 45;       // in a hundred
const MCC_RESIDENT_SPRING_JAIL = [15, 45]; // minutes for being caught at it
const MCC_RESIDENT_PRICES = 6;             // on the board at once
const MCC_RESIDENT_PRICE_LEVEL = 10;       // on nobody below this: the least there can be would not fit in what a hunter of that level may be paid
const MCC_RESIDENT_PRICE_PART = 6;         // one part in this many of resident_cap() at the level of the hunted
const MCC_RESIDENT_PRICE_ROOM = 3;
const MCC_RESIDENT_PRICE_EVERY = 1800;     // seconds between one and the next
const MCC_RESIDENT_PRICE_DAYS = 4;         // how long one stays up
const MCC_RESIDENT_PRICE_SORE = 1;         // days they are sore about a beating

/** One crime. True when they did it, however it went; false when there is nothing for them to do or no brave to do it with. */
function resident_crime(array $u): bool
{
    global $db;
    [$id, $level] = [(int)$u['userid'], (int)$u['level']];
    $may = $db->all('SELECT `crimeNAME`, `crimeBRAVE`, `crimePERCFORM`, `crimeSUCCESSMUNY`, `crimeXP`, `crimeJAILTIME`, `crimeJREASON`, `crimeHOURS` FROM `crimes`
        WHERE `crimeBRAVE` BETWEEN 1 AND ? AND `crimeSUCCESSMUNY` BETWEEN 0 AND ? ORDER BY `crimeBRAVE` DESC, `crimeID` LIMIT 6', [(int)$u['brave'], intdiv(resident_pocket($level), MCC_RESIDENT_CRIME_PART)]);
    $may = array_values(array_filter($may, fn (array $c): bool => weather_crime_shut($c, (int)$u['location']) === ''));
    if (!$may) {
        return false;
    }
    $c = $may[random_int(0, count($may) - 1)];
    try {
        $chance = crime_chance((string)$c['crimePERCFORM'], $u + ['IQ' => (float)$db->value('SELECT `IQ` FROM `userstats` WHERE `userid` = ?', [$id], 0)]);
    } catch (FormulaError) {
        return false;                       // staff are told of it on their own page
    }
    if ($chance < 1 || !bar_spend($id, 'brave', (int)$c['crimeBRAVE'])) {
        return false;
    }
    if (random_int(1, 100) <= $chance) {
        resident_earns($id, $level, (int)$c['crimeSUCCESSMUNY'], 'crimes');
        $db->exec('UPDATE `users` SET `crimexp` = `crimexp` + ? WHERE `userid` = ?', [max(0, (int)$c['crimeXP']), $id]);
        return true;
    }
    // half of those who fail get away with nothing, and so does anybody a player is in the middle of a fight with
    if ((int)$c['crimeJAILTIME'] > 0 && random_int(1, 2) === 1 && $db->value('SELECT 1 FROM `v4_fights` WHERE `defender` = ? AND `ended` = 0 LIMIT 1', [$id]) === null) {
        $minutes = min(MCC_RESIDENT_CRIME_JAIL[1], max(MCC_RESIDENT_CRIME_JAIL[0], (int)$c['crimeJAILTIME']));
        $why = trim(text_from_html((string)$c['crimeJREASON']));
        resident_jailed($id, $minutes, (string)$c['crimeJREASON']);
        resident_news('jail', $id, "is in a cell for {$minutes} minutes" . ($why !== '' ? '. The charge: ' . $why : ''), (int)$u['location'], $minutes >= MCC_RESIDENT_CRIME_BIG ? 2 : 1);
    }
    return true;
}

/** Into a cell. The minutes run down with everybody else's. Never a player: their sentences are for arrest_minutes() (Arrest.php), which has the first of them written down. */
function resident_jailed(int $id, int $minutes, string $why): void
{
    global $db;
    $db->exec('UPDATE `users` SET `jail` = ?, `jail_reason` = ? WHERE `userid` = ? AND `user_level` = 0', [$minutes, substr($why, 0, 255), $id]);
    resident_book('jailed');
}

/** Try to get somebody of their own gang out, if there is a resident of it who has been inside for a while. Players are left to other players. */
function resident_spring(array $u): bool
{
    global $db;
    $id = (int)$u['userid'];
    if ((int)$u['gang'] <= 0 || (int)$u['energy'] < MCC_BUST_ENERGY) {
        return false;
    }
    $them = $db->row('SELECT `u`.`userid`, `u`.`username` FROM `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` WHERE `u`.`gang` = ? AND `u`.`jail` > 0 AND `u`.`fedjail` = 0 AND `u`.`userid` <> ? AND `r`.`state` = 1 AND `r`.`did_at` < ? ORDER BY `r`.`did_at` LIMIT 1',
        [(int)$u['gang'], $id, time() - MCC_RESIDENT_SPRING_WAIT]);
    if ($them === null) {
        return false;
    }
    players_lock($id, (int)$them['userid']);
    if (!bar_spend($id, 'energy', MCC_BUST_ENERGY)) {
        return false;
    }
    if (random_int(1, 100) <= MCC_RESIDENT_SPRING_ODDS) {
        if ($db->exec('UPDATE `users` SET `jail` = 0 WHERE `userid` = ? AND `jail` > 0', [(int)$them['userid']]) === 1) {      // or somebody was quicker
            resident_book('sprung');
            resident_news('jail', $id, "got {$them['username']} out of a cell", (int)$u['location'], 1, (int)$them['userid'], (int)$u['gang']);
        }
        return true;
    }
    resident_jailed($id, random_int(...MCC_RESIDENT_SPRING_JAIL), "Caught trying to bust out {$them['username']}");
    resident_news('jail', $id, "went in for {$them['username']} and got the cell next door", (int)$u['location'], 1, (int)$them['userid'], (int)$u['gang']);
    return true;
}

/** What a resident offers for somebody of this level. */
function resident_price_amount(int $level): int
{
    return max(MCC_BOUNTY_MIN, intdiv(resident_cap($level), MCC_RESIDENT_PRICE_PART));
}

/** Put one price on the board, if there is room on it: by a resident on another who has just beaten them, a rival before anybody else. It is about one of the last four thousand fights: a throng has that many in a day. Returns whose it is, or 0. Holding the residents' lock. */
function resident_price(): int
{
    global $db;
    if ((int)$db->value("SELECT COUNT(*) FROM `v3_bounties` AS `b` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `b`.`placer` WHERE `b`.`status` = 'open'") >= MCC_RESIDENT_PRICES) {
        return 0;
    }
    $r = $db->row("SELECT `r`.`userid`, `t`.`userid` AS `them`, `t`.`level`, `t`.`username` FROM `attacklogs` AS `a` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `a`.`attacked` INNER JOIN `v4_residents` AS `x` ON `x`.`userid` = `a`.`attacker` INNER JOIN `users` AS `t` ON `t`.`userid` = `a`.`attacker`
        WHERE `a`.`time` > ? AND `a`.`log_id` > (SELECT COALESCE(MAX(`log_id`), 0) FROM `attacklogs`) - 4000 AND `a`.`result` = 'won' AND `r`.`state` = 1 AND `x`.`state` = 1 AND `r`.`temper` IN ('hot', 'cold', 'proud') AND `t`.`user_level` = 0 AND `t`.`level` >= ?
        AND NOT EXISTS (SELECT 1 FROM `v3_bounties` AS `b` WHERE `b`.`status` = 'open' AND `b`.`placer` = `r`.`userid`)
        AND NOT EXISTS (SELECT 1 FROM `v3_bounties` AS `o` INNER JOIN `v4_residents` AS `p` ON `p`.`userid` = `o`.`placer` WHERE `o`.`status` = 'open' AND `o`.`target` = `t`.`userid`)
        ORDER BY `r`.`rival` = `t`.`userid` DESC, RAND() LIMIT 1", [time() - MCC_RESIDENT_PRICE_SORE * 86400, MCC_RESIDENT_PRICE_LEVEL]);
    $u = $r === null ? null : $db->row('SELECT * FROM `users` WHERE `userid` = ?', [(int)$r['userid']]);
    if ($u === null) {
        return 0;
    }
    [$id, $them, $amount] = [(int)$r['userid'], (int)$r['them'], resident_price_amount((int)$r['level'])];
    return resident_as($u, fn (): int => $db->transaction(function () use ($db, $id, $them, $amount, $r, $u): int {
        $why = array_key_first(bounty_reasons($id, $them));
        if ($why === null || bounty_place($id, $them, $amount, false, $why) !== null) {
            return 0;
        }
        $db->exec("UPDATE `v3_bounties` SET `ends` = ? WHERE `placer` = ? AND `status` = 'open'", [time() + MCC_RESIDENT_PRICE_DAYS * 86400, $id]);
        resident_book('prices', -bounty_fee($amount));
        resident_news('price', $id, 'has put ' . money_formatter($amount) . " on the head of {$r['username']}", (int)$u['location'], 2, $them);
        return $id;
    }));
}

/** Whether residents will still pay this player so much for a head today. If they will, it is counted. In a transaction that holds the player. */
function resident_price_pays(int $player, int $amount): bool
{
    global $db;
    $all = MCC_RESIDENT_PRICE_ROOM * $amount;
    if (resident_room($player, (int)$db->value('SELECT `level` FROM `users` WHERE `userid` = ? FOR UPDATE', [$player], 0), $all) < $all) {
        return false;
    }
    resident_book('bounties', $amount);
    return true;
}

/** The biggest price of a resident's that this player can still be paid today, for the board. $open: the rows on it; with none of theirs among them nothing is asked. */
function resident_price_most(int $player, int $level, array $open): int
{
    global $db;
    if (!array_filter($open, fn (array $b): bool => resident_named($b['username']))) {
        return 0;
    }
    return intdiv(max(0, resident_cap($level) - (int)$db->value('SELECT `spent` FROM `v4_resident_sales` WHERE `userid` = ? AND `day` = ?', [$player, date('Y-m-d')], 0)), MCC_RESIDENT_PRICE_ROOM);
}

resident_does('crime', MCC_RESIDENT_CRIME_ODDS, fn (array $r, array $u, array $marks): bool => resident_crime($u), 'Out on a job');
resident_does('spring', 2, fn (array $r, array $u, array $marks): bool => resident_spring($u), 'Seeing about a friend');
resident_house_step('price', MCC_RESIDENT_PRICE_EVERY, function (array &$m): void {
    resident_price();
});
