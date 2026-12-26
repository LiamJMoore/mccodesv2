<?php
declare(strict_types=1);

/**
 * LMCodes: the wars of the residents' gangs: whom they start on, and what their people do about it.
 *
 * Between two gangs of residents the members of each look for the other's, in their own city or by taking the train to theirs, so the score moves and
 * somebody wins. There is a war for every MCC_RESIDENT_WAR_EACH gangs of theirs at most (and never fewer than MCC_RESIDENT_WARS allowed): people in a war take their turns at the pace of a
 * small city, so that a cheap host has to be spared a war of everybody on everybody. One that is losing badly gives in to the other before it is broken,
 * or half their gangs would be gone at any time.
 *
 * They have reasons. First comes whoever they have a score to settle with (`foe` in v4_resident_gangs): those who walked out on them or whom they walked out on, or who beat them last
 * time. Then a gang whose president is their president's rival, then one that wants the same city, and always somebody near their own strength.
 *
 * With a players' gang it is another matter. Residents begin a war on the same one at most once in MCC_RESIDENT_WAR_REST, however many gangs
 * of theirs there are, and not while it is in a war already. That goes for whoever is called in by a treaty too: gang_declare() refuses it, and pact_call() says so before anybody's
 * word is at stake. And a war gives no resident leave to attack a player: only what resident_street() and resident_grudge() call fair.
 */
const MCC_RESIDENT_WARS = 3;               // between gangs of theirs at once, however few there are...
const MCC_RESIDENT_WAR_EACH = 5;           // ...and one for every so many gangs, when that is more
const MCC_RESIDENT_WAR_LOOK = 30;          // gangs of theirs weighed up for one war, at most
const MCC_RESIDENT_WAR_ODDS = 8;           // one turn in so many goes to the war, for somebody who is in one
const MCC_RESIDENT_WAR_ENOUGH = 60;        // with less respect than this they give in to another gang of residents
const MCC_RESIDENT_WAR_FIT = 80;           // ...and with less than this none of them starts on them, nor they on anybody: a war is not to be over before a blow is struck
const MCC_RESIDENT_WAR_REST = 14 * 86400;  // a players' gang is left alone this long from the day residents began a war on it
const MCC_RESIDENT_FEUD = [4 * 86400, 9 * 86400];   // from one war to the next
const MCC_RESIDENT_FEUD_FIRST = [6 * 3600, 4 * 86400];   // from the founding to the first
const MCC_RESIDENT_FEUD_RESPECT = 150;     // they do not start on a players' gang with less than this, or with fewer than three people about

/** SQL: residents have begun a war on the gang `g` lately. One value: resident_war_since(). The name says who it was, for the gang itself may be gone. */
const MCC_RESIDENT_WAR_LATELY = "EXISTS (SELECT 1 FROM `v4_wars` AS `lately` WHERE `lately`.`b` = `g`.`gangID` AND `lately`.`started` > ? AND `lately`.`a_name` LIKE '%(residents)%')";

function resident_war_since(): int
{
    return time() - MCC_RESIDENT_WAR_REST;
}

/** Whether a players' gang is to be left alone by residents for now. */
function resident_war_rest(int $gang): bool
{
    global $db;
    return $db->value('SELECT 1 FROM `gangs` AS `g` WHERE `g`.`gangID` = ? AND ' . MCC_RESIDENT_WAR_LATELY, [$gang, resident_war_since()]) !== null;
}

/** How many wars there are between two gangs of theirs. */
function resident_wars(): int
{
    global $db;
    return (int)$db->value('SELECT COUNT(*) FROM `gangwars` AS `w` INNER JOIN `v4_resident_gangs` AS `x` ON `x`.`gang` = `w`.`warDECLARER` INNER JOIN `v4_resident_gangs` AS `y` ON `y`.`gang` = `w`.`warDECLARED`', [], 0);
}

/** How many there may be. */
function resident_wars_most(): int
{
    return max(MCC_RESIDENT_WARS, intdiv(resident_gangs_count(), MCC_RESIDENT_WAR_EACH));
}

/** The gangs of theirs that are in a war with another of theirs, by number. Read once a request, and again when one has begun: whoever is in one is about more often. */
function resident_gangs_fighting(): array
{
    global $db;
    return $GLOBALS['mcc_resident_fighting'] ??= array_fill_keys(array_map('intval', [...array_column($rows = $db->all('SELECT `w`.`warDECLARER` AS `a`, `w`.`warDECLARED` AS `b` FROM `gangwars` AS `w` INNER JOIN `v4_resident_gangs` AS `x` ON `x`.`gang` = `w`.`warDECLARER` INNER JOIN `v4_resident_gangs` AS `y` ON `y`.`gang` = `w`.`warDECLARED`'), 'a'), ...array_column($rows, 'b')]), true);
}

/**
 * How the wars of a gang have gone since it last looked: its run of wars won (above nothing) or lost (below), which people join for and leave for. The president
 * is thought more of, or less, the loser has a score to settle, and it goes on the record once. $x: the gang's row. In the president's turn.
 */
function resident_war_heard(array $x): int
{
    global $db;
    [$g, $boss, $form] = [(int)$x['gang'], (int)$x['boss'], (int)$x['form']];
    $wars = $db->all("SELECT * FROM (SELECT * FROM `v4_wars` WHERE `a` = ? AND `id` > ? UNION SELECT * FROM `v4_wars` WHERE `b` = ? AND `id` > ?) AS `w` ORDER BY `id` LIMIT 8", [$g, (int)$x['war'], $g, (int)$x['war']]);
    foreach ($wars as $w) {
        if ($w['state'] === 'on') {
            break;
        }
        $db->exec('UPDATE `v4_resident_gangs` SET `war` = ? WHERE `gang` = ?', [(int)$w['id'], $g]);
        if ($w['state'] === 'draw') {
            continue;
        }
        $we = (int)$w['a'] === $g ? 'a' : 'b';
        $them = $we === 'a' ? 'b' : 'a';
        $won = $w['state'] === $we;
        $form = $won ? min(9, max(0, $form) + 1) : max(-9, min(0, $form) - 1);
        sway_give($boss, $won ? 10 : -10);
        $won || $db->exec("UPDATE `v4_resident_gangs` SET `foe` = ?, `foe_why` = 'lost' WHERE `gang` = ?", [(int)$w[$them], $g]);
        $won && $db->exec("UPDATE `v4_resident_gangs` SET `foe` = 0, `foe_why` = '' WHERE `gang` = ? AND `foe` = ?", [$g, (int)$w[$them]]);
        if ($won || !resident_marked(gang_plain($w["{$them}_name"]))) {
            [$ours, $others] = [(int)$w[($won ? $we : $them) . '_score'], (int)$w[($won ? $them : $we) . '_score']];
            $says = gang_plain($w[($won ? $we : $them) . '_name']) . ' beat ' . gang_plain($w[($won ? $them : $we) . '_name']) . ', ' . "{$ours} to {$others}"
                . ($w['how'] === 'broken' ? ', and that was the end of them' : ($w['how'] === 'surrender' ? ', who asked for it to stop' : ''));
            if ($ours <= $others && in_array($w['how'], ['broken', 'surrender'], true)) {          // nobody beat them: they broke up, or had enough, when it was going their way
                [$one, $two] = [gang_plain($w[($won ? $we : $them) . '_name']), gang_plain($w[($won ? $them : $we) . '_name'])];
                $says = "{$one} won their war with {$two}" . ($w['how'] === 'broken' ? " without another blow: there are no {$two} left" : ', who asked for it to stop');
            }
            power_note('gang', 'won', $says, ['weight' => 2, 'city' => (int)$x['city'], 'who' => $boss, 'gang' => $won ? $g : (int)$w[$them], 'other' => $won ? (int)$w[$them] : $g, 'amount' => max((int)$w['a_score'], (int)$w['b_score'])]);
        }
    }
    return $form;
}

/** Pick somebody to be at war with: another gang of residents near their own strength, mostly; not one led by a house they are kin to, and sooner one led by a house they have a feud with (great_gangs()). Never two wars at once, and never a stake. */
function resident_gang_feud(int $g, int $id): bool
{
    global $db;
    $next = fn (int $at): int => $db->exec('UPDATE `v4_resident_gangs` SET `feud` = ? WHERE `gang` = ?', [$at, $g]);
    $next(time() + random_int(...MCC_RESIDENT_FEUD));
    $grudge = $db->exec("UPDATE `v4_resident_gangs` SET `foe_why` = 'words' WHERE `gang` = ? AND `foe_why` = 'grudge'", [$g]) === 1;          // sooner than it would have been, over somebody of their own (uw_grudge())
    if (gang_close_gangs($g) || (int)$db->value('SELECT `gangRESPECT` FROM `gangs` WHERE `gangID` = ?', [$g], 0) < MCC_RESIDENT_WAR_FIT) {
        return false;
    }
    $free = 'NOT EXISTS (SELECT 1 FROM `gangwars` AS `w` WHERE `w`.`warDECLARER` = `g`.`gangID` OR `w`.`warDECLARED` = `g`.`gangID`)';
    $on = $theirs = [];
    $kin = great_gangs($g);                              // engine/mods/ResidentHouses.php
    $pals = uw_pals($g);                                 // engine/mods/UnderworldTable.php
    if (!$grudge && random_int(1, 3) === 1) {            // a players' gang that can look after itself
        $on = array_column($db->all("SELECT `g`.`gangID` FROM `gangs` AS `g` WHERE `g`.`gangRESPECT` >= ? AND {$free} AND NOT EXISTS (SELECT 1 FROM `v4_resident_gangs` AS `x` WHERE `x`.`gang` = `g`.`gangID`) AND NOT " . MCC_RESIDENT_WAR_LATELY . '
            AND (SELECT COUNT(*) FROM `users` AS `u` WHERE `u`.`gang` = `g`.`gangID` AND `u`.`laston` > ? AND `u`.`level` >= ?) >= 3 ORDER BY RAND() LIMIT 8', [MCC_RESIDENT_FEUD_RESPECT, resident_war_since(), time() - 2 * 86400, MCC_RESIDENT_FAIR_LEVEL]), 'gangID');
    }
    $x = $db->row('SELECT `x`.`city`, `x`.`members`, `x`.`near`, `x`.`foe`, `x`.`foe_why`, `r`.`rival` FROM `v4_resident_gangs` AS `x` LEFT JOIN `v4_residents` AS `r` ON `r`.`userid` = ? WHERE `x`.`gang` = ?', [$id, $g]) ?? ['city' => 0, 'members' => 0, 'near' => 0, 'foe' => 0, 'foe_why' => '', 'rival' => 0];
    $why = [];
    $hate = implode(', ', array_keys($kin, 'feud', true) ?: [0]);
    $most = resident_wars_most();
    if (resident_wars() < $most - intdiv($most, 10)) {                        // one place in ten is left for whoever goes to war with a reason (uw_war()), or the city would always be full of those who have none
        // those they have a reason for first, then whoever is near their own strength: a hundred and fifty rows at worst, and no more than MCC_RESIDENT_WAR_LOOK of them weighed
        foreach ($db->all("SELECT `g`.`gangID`, `g`.`gangPRESIDENT`, `x`.`city`, `x`.`foe` FROM `gangs` AS `g` INNER JOIN `v4_resident_gangs` AS `x` ON `x`.`gang` = `g`.`gangID` WHERE `g`.`gangID` <> ? AND `g`.`gangRESPECT` >= ? AND {$free}
            ORDER BY `g`.`gangID` = ? DESC, `g`.`gangPRESIDENT` = ? DESC, `g`.`gangID` IN ({$hate}) DESC, ABS(CAST(`x`.`members` * `x`.`near` AS SIGNED) - ?), `g`.`gangID` LIMIT " . MCC_RESIDENT_WAR_LOOK, [$g, MCC_RESIDENT_WAR_FIT, (int)$x['foe'], (int)$x['rival'], (int)$x['members'] * (int)$x['near']]) as $o) {
            if (in_array($kin[(int)$o['gangID']] ?? '', ['own', 'kin'], true) || isset($pals[(int)$o['gangID']])) {
                continue;                                // not on their own family, nor on whoever they shook hands with
            }
            $theirs[] = (int)$o['gangID'];
            $why[(int)$o['gangID']] = match (true) {
                (int)$o['gangID'] === (int)$x['foe'] => match ($x['foe_why']) { 'split' => ['over who walked out on whom', 1.2], 'gate' => ['over a gate that was shut in the rain', 1.1], 'words' => ['over bad blood between the two of them', 1.0], default => ['to settle the last one', 1.0] },
                (int)$x['rival'] > 0 && (int)$o['gangPRESIDENT'] === (int)$x['rival'] => ['because their presidents cannot stand each other', 1.0],
                ($kin[(int)$o['gangID']] ?? '') === 'feud' => ['because their families are not speaking', 1.0],
                (int)$o['city'] === (int)$x['city'] => ['over one city too small for both', 0.3],
                default => ['over nothing anybody can remember', 0.0],
            };
        }
    } elseif (!$on) {
        $next(time() + random_int(6 * 3600, 2 * 86400));  // enough going on: they wait for one to be over
        return false;
    }
    $all = array_map('intval', [...$on, ...$theirs]);
    $bars = $all ? war_bars($g, $all) : [];
    $far = fn (string|int $o): float => isset($bars[(int)$o]) ? abs(log($bars[(int)$o]['strength'] / $bars[(int)$o]['mine'])) + random_int(0, 40) / 100 - ($why[(int)$o][1] ?? 0) : INF;
    $by = array_combine($theirs, array_map($far, $theirs));
    asort($by);
    foreach ([...$on, ...array_keys($by)] as $o) {       // the first of them it would be fair to start on
        if (isset($bars[(int)$o]) && $bars[(int)$o]['why'] === null && pact_free($g, (int)$o)) {
            if (!gang_declare($g, $id, (int)$o, 0)['ok']) {
                return false;
            }
            unset($GLOBALS['mcc_resident_fighting']);
            power_note('gang', 'war', resident_gang_says($g) . ' went to war with ' . $bars[(int)$o]['name'] . (isset($why[(int)$o]) ? ', ' . $why[(int)$o][0] : ''), ['weight' => ($why[(int)$o][1] ?? 1) >= 1 ? 2 : 1, 'city' => (int)$x['city'], 'who' => $id, 'gang' => $g, 'other' => (int)$o]);
            return true;
        }
    }
    return false;
}

/**
 * The war they are in, seen from the chair: take it when the others give in, or give in themselves, to residents only. One of the two in a turn, so that
 * each president signs with their own people locked. Whether there was anything to do.
 */
function resident_gang_peace(int $g, int $id): bool
{
    global $db;
    $offer = (int)$db->value('SELECT `s`.`surID` FROM `surrenders` AS `s` INNER JOIN `gangwars` AS `w` ON `w`.`warID` = `s`.`surWAR` WHERE `s`.`surTO` = ? LIMIT 1', [$g], 0);
    if ($offer > 0) {
        return gang_answer_surrender($g, $id, $offer, true)['ok'];
    }
    $war = (int)$db->value('SELECT `w`.`warID` FROM `gangwars` AS `w` INNER JOIN `v4_resident_gangs` AS `x` ON `x`.`gang` = IF(`w`.`warDECLARER` = ?, `w`.`warDECLARED`, `w`.`warDECLARER`) INNER JOIN `gangs` AS `g` ON `g`.`gangID` = ?
        WHERE (`w`.`warDECLARER` = ? OR `w`.`warDECLARED` = ?) AND `g`.`gangRESPECT` < ? AND NOT EXISTS (SELECT 1 FROM `surrenders` AS `s` WHERE `s`.`surWAR` = `w`.`warID` AND `s`.`surWHO` = ?) LIMIT 1', [$g, $g, $g, $g, MCC_RESIDENT_WAR_ENOUGH, $g], 0);
    return $war > 0 && gang_offer_surrender($g, $id, $war, 'Enough. We would like our street back.')['ok'];
}

/** A member's part in a war with another gang of residents, now and then: a fight with one of them who is about, mostly somebody they expect to beat, or the train to where they live. Whether it was done. */
function resident_war_turn(array $u): bool
{
    global $db;
    [$id, $gang] = [(int)$u['userid'], (int)$u['gang']];
    if ($gang === 0 || random_int(1, MCC_RESIDENT_WAR_ODDS) !== 1 || (int)$u['hp'] < (int)$u['maxhp'] * 0.6 || (int)$u['energy'] < (int)$u['maxenergy'] * MCC_FIGHT_ENERGY) {
        return false;
    }
    $foe = $db->row('SELECT `x`.`gang`, `x`.`city` FROM `gangwars` AS `w` INNER JOIN `v4_resident_gangs` AS `x` ON `x`.`gang` = IF(`w`.`warDECLARER` = ?, `w`.`warDECLARED`, `w`.`warDECLARER`) LEFT JOIN `v4_wars` AS `t` ON `t`.`id` = `w`.`warID`
        WHERE (`w`.`warDECLARER` = ? OR `w`.`warDECLARED` = ?) AND EXISTS (SELECT 1 FROM `v4_resident_gangs` WHERE `gang` = ?) AND ' . MCC_WAR_LIVE . ' ORDER BY RAND() LIMIT 1', [$gang, $gang, $gang, $gang]);
    if ($foe === null) {
        return false;
    }
    $them = $db->all('SELECT `u`.`userid` FROM `users` AS `u` WHERE `u`.`gang` = ? AND `u`.`user_level` = 0 AND `u`.`location` = ? AND `u`.`hospital` = 0 AND `u`.`jail` = 0 AND `u`.`hp` > `u`.`maxhp` / 2 AND `u`.`level` <= ? AND NOT EXISTS (SELECT 1 FROM `v3_travel` AS `t` WHERE `t`.`userid` = `u`.`userid`)
        ORDER BY ABS(CAST(`u`.`level` AS SIGNED) - ?) LIMIT 3', [(int)$foe['gang'], (int)$u['location'], random_int(1, 5) === 1 ? 500 : (int)ceil((int)$u['level'] * 1.1), (int)$u['level']]);
    if ($them) {
        $did = resident_fight($id, (int)$them[random_int(0, count($them) - 1)]['userid'], ['leave', 'leave', 'hospitalise'][random_int(0, 2)]) !== '';
        $did && resident_did($id, 'street');
        return $did;
    }
    $did = (int)$u['location'] !== (int)$foe['city'] && travel_start($id, (int)$foe['city']) === null;          // refused where their level does not let them
    $did && resident_did($id, 'travel');
    return $did;
}
