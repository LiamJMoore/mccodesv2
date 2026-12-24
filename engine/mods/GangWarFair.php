<?php
declare(strict_types=1);

/**
 * LMCodes: whether a gang war is fair to start.
 *
 *   Strength      The levels of everybody in the gang who has been about in the last two weeks, added up. Anything under
 *                 MCC_WAR_FLOOR counts as that, so the smallest gangs can fight each other.
 *   The range     From half the declarer's own strength to three times it. Somebody who left the declaring gang in the last two weeks
 *                 still counts for it: a gang does not get smaller by sending its best people out of the room.
 *   The young     A gang in its first two weeks is left alone.
 *   The same one  Whoever declared the last war on a gang waits two weeks before the next on the same one. The other side can answer sooner.
 *   Unless asked  All three give way if the other gang says yes (v4_war_asks). Nothing is staked on a war like that.
 *   Residents     A gang of the city's residents can be declared on at any age, however strong, and down to a quarter.
 *                 A players' gang is in one war with a gang of theirs at a time, or their respect would be there for the taking.
 *   Treaties      A gang there is a treaty of peace or of arms with is not asked, and cannot agree: that war would break the treaty, and the bond of
 *                 whoever asked would go to whoever said yes. It can still be declared on, which is for the declarer to weigh.
 *   Allies        Somebody who comes because they are called (Pacts.php) is held only by a truce.
 */
const MCC_WAR_ABOUT = 14 * 86400;            // not seen for this long: no part of a gang's strength
const MCC_WAR_FLOOR = 10;
const MCC_WAR_LEAST = 0.5;                   // of the declarer's strength
const MCC_WAR_MOST = 3.0;
const MCC_WAR_LEAST_RESIDENT = 0.25;
const MCC_WAR_YOUNG = 14 * 86400;            // from the day it was founded; a gang from before anybody wrote the day down is old
const MCC_WAR_AGAIN = 14 * 86400;            // from the end of the last war on the same gang
const MCC_WAR_ASK_DAYS = 3;                  // to answer
const MCC_WAR_ASK_AGAIN = 7 * 86400;         // after a no
const MCC_WAR_ASKS = 3;                      // open at once, by one gang
const MCC_WAR_SIGNED = 'There is a treaty between you. It has to end before there can be a war you both agree to.';

/**
 * Whether $gang may declare on others: every gang, or only $ids. For each: ['id', 'name', 'row' => id, name, tag and respect, and `ask`, `asker` and `until` of a question between the two that nobody has answered, 'strength', 'mine' => our own, 'why' => null
 * or a sentence, 'yields' => that would not matter if they agreed to it or we were called, 'ask' => they can be asked, 'residents', 'pact' => a treaty with them would be broken]. A gang at war with ours is not in it. One query, however many gangs.
 */
function war_bars(int $gang, array $ids = []): array
{
    global $db;
    $now = time();
    $since = $now - MCC_WAR_ABOUT;
    $in = $ids ? implode(', ', array_map('intval', $ids)) : '';
    $rows = $db->all("SELECT `g`.`gangID`, `g`.`gangNAME`, `g`.`gangPREF`, `g`.`gangRESPECT`, COALESCE(`h`.`founded`, 0) AS `founded`, `x`.`gang` IS NOT NULL AS `residents`, COALESCE(`p`.`any_at`, 0) AS `any_at`, COALESCE(`p`.`ours_at`, 0) AS `ours_at`, `q`.`id` AS `ask`, `q`.`gang` AS `asker`, `q`.`until`, COALESCE(`f`.`n`, 0) AS `strength`,
            (SELECT COALESCE(SUM(`level`), 0) FROM `users` WHERE `gang` = ? AND (`user_level` = 0 OR `laston` > ?)) + (SELECT COALESCE(SUM(`u`.`level`), 0) FROM `v4_gang_left` AS `l` INNER JOIN `users` AS `u` ON `u`.`userid` = `l`.`userid` AND `u`.`gang` <> `l`.`gang` WHERE `l`.`gang` = ? AND `l`.`at` > ? AND `u`.`laston` > ?) AS `mine`,
            EXISTS (SELECT 1 FROM `v4_pacts` AS `k` WHERE `k`.`state` = 'on' AND ((`k`.`a` = ? AND `k`.`b` = `g`.`gangID`) OR (`k`.`b` = ? AND `k`.`a` = `g`.`gangID`)) AND (`k`.`terms` LIKE '%\"war\"%' OR `k`.`terms` LIKE '%\"arms\"%')) AS `pact`,
            (`x`.`gang` IS NOT NULL AND NOT EXISTS (SELECT 1 FROM `v4_resident_gangs` WHERE `gang` = ?) AND EXISTS (SELECT 1 FROM `gangwars` AS `w` INNER JOIN `v4_resident_gangs` AS `y` ON `y`.`gang` = IF(`w`.`warDECLARER` = ?, `w`.`warDECLARED`, `w`.`warDECLARER`) LEFT JOIN `v4_wars` AS `t` ON `t`.`id` = `w`.`warID` WHERE (`w`.`warDECLARER` = ? OR `w`.`warDECLARED` = ?) AND " . MCC_WAR_LIVE . ")) AS `another`
        FROM `gangs` AS `g`
        LEFT JOIN (SELECT `gang`, SUM(`level`) AS `n` FROM `users` WHERE " . ($in !== '' ? "`gang` IN ({$in})" : '`gang` > 0') . " AND (`user_level` = 0 OR `laston` > ?) GROUP BY `gang`) AS `f` ON `f`.`gang` = `g`.`gangID`
        LEFT JOIN `v4_gang_house` AS `h` ON `h`.`gang` = `g`.`gangID` LEFT JOIN `v4_resident_gangs` AS `x` ON `x`.`gang` = `g`.`gangID`
        LEFT JOIN (SELECT IF(`a` = ?, `b`, `a`) AS `them`, MAX(`ended`) AS `any_at`, MAX(IF(`a` = ? AND `how` <> 'off', `ended`, 0)) AS `ours_at` FROM `v4_wars` WHERE (`a` = ? OR `b` = ?) AND `ended` > ? GROUP BY `them`) AS `p` ON `p`.`them` = `g`.`gangID`
        LEFT JOIN `v4_war_asks` AS `q` ON `q`.`state` = 'open' AND `q`.`until` > ? AND ((`q`.`gang` = ? AND `q`.`on_gang` = `g`.`gangID`) OR (`q`.`on_gang` = ? AND `q`.`gang` = `g`.`gangID`))
        WHERE `g`.`gangID` <> ?" . ($in !== '' ? " AND `g`.`gangID` IN ({$in})" : '') . " AND NOT EXISTS (SELECT 1 FROM `gangwars` AS `w` WHERE (`w`.`warDECLARER` = ? AND `w`.`warDECLARED` = `g`.`gangID`) OR (`w`.`warDECLARED` = ? AND `w`.`warDECLARER` = `g`.`gangID`))
        ORDER BY `x`.`gang` IS NOT NULL, `g`.`gangRESPECT` DESC, `g`.`gangID` LIMIT 500", [$gang, $since, $gang, $since, $since, $gang, $gang, $gang, $gang, $gang, $gang, $since, $gang, $gang, $gang, $gang, $now - MCC_WAR_AGAIN, $now, $gang, $gang, $gang, $gang, $gang]);
    $out = [];
    foreach ($rows as $r) {
        $id = (int)$r['gangID'];
        $name = gang_plain($r['gangNAME']);
        [$has, $mine] = [max(MCC_WAR_FLOOR, (int)$r['strength']), max(MCC_WAR_FLOOR, (int)$r['mine'])];
        $pact = (int)$r['pact'] === 1;
        $npc = (int)$r['residents'] === 1;
        [$any, $last] = [(int)$r['any_at'], (int)$r['ours_at']];
        $young = (int)$r['founded'] > 0 ? (int)$r['founded'] + MCC_WAR_YOUNG : 0;
        [$why, $yields] = match (true) {
            $any > $now - MCC_WAR_TRUCE_HOURS * 3600 => ['There is a truce between you for ' . MCC_WAR_TRUCE_HOURS . ' hours after a war. Let them bury their dead.', false],
            $last > 0 => ["You declared the last war on {$name}. The next one from you has to wait until " . date('j F', $last + MCC_WAR_AGAIN) . '.', true],
            (int)$r['another'] === 1 => ['You are at war with a gang of residents already. One at a time.', true],
            !$npc && $young > $now => ["{$name} are new. They are left alone until " . date('j F', $young) . ', unless they agree to it.', true],
            $has < $mine * ($npc ? MCC_WAR_LEAST_RESIDENT : MCC_WAR_LEAST) => ["{$name} are too weak for you: {$has}, and you are " . number_format($mine) . '.', true],
            !$npc && $has > $mine * MCC_WAR_MOST => ["{$name} are too strong for you: " . number_format($has) . ', and you are ' . number_format($mine) . '.', true],
            default => [null, true],
        };
        $out[$id] = ['id' => $id, 'name' => $name, 'row' => $r, 'strength' => $has, 'mine' => $mine, 'why' => $why, 'yields' => $yields, 'ask' => $why !== null && $yields && !$npc && !$pact, 'residents' => $npc, 'pact' => $pact];
    }
    return $out;
}

/** The same for one gang, read again under the locks of an order. A gang there is a war with already, or that is not there, is refused as such by whoever asks. */
function war_bar(int $gang, int $on): array
{
    return war_bars($gang, [$on])[$on] ?? ['why' => 'You cannot declare on them.', 'yields' => false, 'ask' => false, 'pact' => false, 'mine' => 0, 'strength' => 0];
}

/* ---- asking ---- */

/** Who is asking a gang for a war: rows with the gang that asks. For members who have no say; whoever has reads the same in war_bars(). */
function war_asked(int $gang): array
{
    global $db;
    return $db->all("SELECT `q`.`id` AS `ask`, `q`.`until`, `g`.`gangID`, `g`.`gangNAME`, `g`.`gangPREF` FROM `v4_war_asks` AS `q` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `q`.`gang` WHERE `q`.`on_gang` = ? AND `q`.`state` = 'open' AND `q`.`until` > ? ORDER BY `q`.`id` LIMIT 20", [$gang, time()]);
}

/** Ask a gang that cannot be declared on whether it wants a war. Its president and vice-president are told. */
function war_ask(int $gang, int $by, int $on): array
{
    global $db;
    $boss = $db->row('SELECT `gangPRESIDENT`, `gangVICEPRES` FROM `gangs` WHERE `gangID` = ?', [$on]) ?? [];
    return gang_act($gang, $by, 'war', function (array $g, array $people, array $gangs) use ($db, $gang, $by, $on, $boss): array {
        $now = time();
        if ($on === $gang || !isset($gangs[$on])) {
            gang_refuse('There is no such gang.');
        }
        if (gang_war_between($gang, $on)) {
            gang_refuse('You are at war with them already.');
        }
        $bar = war_bar($gang, $on);
        if ($bar['why'] === null) {
            gang_refuse('There is no need to ask. You can declare it.');
        }
        if ($bar['pact']) {
            gang_refuse(MCC_WAR_SIGNED);
        }
        if (!$bar['ask']) {
            gang_refuse($bar['why']);
        }
        if ($db->value("SELECT 1 FROM `v4_war_asks` WHERE `state` = 'open' AND `until` > ? AND ((`gang` = ? AND `on_gang` = ?) OR (`gang` = ? AND `on_gang` = ?)) LIMIT 1", [$now, $gang, $on, $on, $gang]) !== null) {
            gang_refuse('That question is on the table already, and somebody has to answer it.');
        }
        if ($db->value("SELECT 1 FROM `v4_war_asks` WHERE `gang` = ? AND `on_gang` = ? AND `state` = 'no' AND `answered` > ? LIMIT 1", [$gang, $on, $now - MCC_WAR_ASK_AGAIN]) !== null) {
            gang_refuse('They have said no. Ask again in a week.');
        }
        if ((int)$db->value("SELECT COUNT(*) FROM `v4_war_asks` WHERE `gang` = ? AND `state` = 'open' AND `until` > ?", [$gang, $now], 0) >= MCC_WAR_ASKS) {
            gang_refuse('You have asked ' . MCC_WAR_ASKS . ' gangs already. Wait for an answer.');
        }
        $db->insert('v4_war_asks', ['gang' => $gang, 'on_gang' => $on, 'by_user' => $by, 'at' => $now, 'until' => $now + MCC_WAR_ASK_DAYS * 86400]);
        war_book($now + MCC_WAR_ASK_DAYS * 86400);
        gang_log($gang, 'We have asked ' . gang_link($gangs[$on]) . ' for a war.');
        gang_log($on, gang_link($g) . ' have asked us for a war.');
        foreach (array_unique(array_filter(array_map('intval', $boss))) as $uid) {
            if (isset($people[$uid]) && (int)$people[$uid]['gang'] === $on) {
                event_add($uid, gang_link($g) . ' ask your gang for a war, with nothing staked on it. It is yours to say yes or no. ' . MCC_WAR_DOOR);
            }
        }
        return ['name' => gang_plain($gangs[$on]['gangNAME'])];
    }, array_values(array_filter(array_map('intval', $boss))), [$on]);
}

/** Answer one: yes begins the war there and then. */
function war_answer(int $gang, int $by, int $ask, bool $yes): array
{
    global $db;
    $from = (int)$db->value('SELECT `gang` FROM `v4_war_asks` WHERE `id` = ? AND `on_gang` = ?', [$ask, $gang], 0);
    gang_wars_settle(array_filter([$gang, $from]));
    $out = gang_act($gang, $by, 'war', function (array $g, array $people, array $gangs) use ($db, $gang, $ask, $yes, $from): array {
        $now = time();
        $q = $db->row("SELECT * FROM `v4_war_asks` WHERE `id` = ? AND `on_gang` = ? AND `state` = 'open' AND `until` > ? FOR UPDATE", [$ask, $gang, $now]);
        if ($q === null || !isset($gangs[$from])) {
            gang_refuse('Nobody is asking that any more.');
        }
        $name = gang_plain($gangs[$from]['gangNAME']);
        if ($yes && gang_war_between($gang, $from)) {
            gang_refuse('You are at war with them already.');
        }
        $bar = $yes ? war_bar($from, $gang) : null;
        if ($yes && $bar['pact']) {
            gang_refuse(MCC_WAR_SIGNED);                                    // signed since they asked: a yes now would cost them their bond
        }
        if ($yes && $bar['why'] !== null && !$bar['yields']) {
            gang_refuse($bar['why']);                                       // a truce holds, whatever two presidents say
        }
        $db->exec('UPDATE `v4_war_asks` SET `state` = ?, `answered` = ? WHERE `id` = ?', [$yes ? 'yes' : 'no', $now, $ask]);
        if ($yes) {
            gang_war_begin($gangs[$from], $g, (int)$q['by_user'], 0, true);
        } else {
            gang_log($gang, 'We have told ' . gang_link($gangs[$from]) . ' that there will be no war.');
            gang_log($from, gang_link($g) . ' have said no to a war.');
        }
        return ['name' => $name, 'yes' => $yes];
    }, [], $from > 0 ? [$from] : []);
    if ($out['ok'] && $yes) {
        war_news_out();
    }
    return $out;
}
