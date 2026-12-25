<?php
declare(strict_types=1);

/**
 * Gang wars: declaring one, what is staked on it, the score, and how it ends.
 *
 * `gangwars` says who is at war, as it always did, and a fight between the two still moves respect (engine/Combat.php).
 * `v4_wars` holds the terms and the score of each, and is kept when the war is over. A war ends when its time is up
 * (the better score wins), when one side's surrender is accepted, or when a gang is out of respect. Whoever wins takes
 * what was staked. Wars from before this had no end and no stake, and keep it that way.
 *
 * Who may be declared on is in GangWarFair.php, and what everybody is told in GangWarNews.php. A war keeps the rules it began
 * with (`rules` in v4_wars): in one from before MCC_WAR_RULES only fights and nights score.
 */
const MCC_WAR_DAYS = 7;                    // how long a war lasts
const MCC_WAR_MEET_HOURS = 24;             // how long the other side has to match the stake: later would be betting on a known result
const MCC_WAR_STAKE_MAX = 50000000;
const MCC_WAR_TRUCE_HOURS = 48;            // after a war, before either can declare on the other again
const MCC_WAR_SAME = 3;                    // wins by one player over one other that score in a day: a war is not one unlucky person's
const MCC_WAR_HELD = 1;                    // points for beating off an attack
const MCC_WAR_RULES = 2;                   // the rules a war begins with today
// what scores beside a fight, in a war with rules 2: points each. A lorry of theirs robbed of at least MCC_WAR_LORRY percent, or a block taken from one of theirs
const MCC_WAR_SIDE = ['lorry' => 4, 'block' => 4];
const MCC_WAR_LORRY = 25;
const MCC_WAR_SIDE_DAY = 2;                // of the two together, how many score for one gang in 24 hours
const MCC_WAR_SIDE_MOST = 5;               // and in the whole war: 20 points, and no more to be had from a friend on the other side

/* ---- reading ---- */

/** SQL: the war `w` is still being fought (`t` is its v4_wars row, if it has one). */
const MCC_WAR_LIVE = '(`t`.`id` IS NULL OR `t`.`ends` = 0 OR `t`.`ends` > UNIX_TIMESTAMP())';

/** A gang's wars: each with 'them' (the other gang), 'ours' (we declared it), the terms and score, the rules it goes by, and the surrender offers from each side. */
function gang_wars(int $gang): array
{
    global $db;
    $wars = [];
    foreach ($db->all('SELECT `w`.*, `g`.`gangID`, `g`.`gangNAME`, `g`.`gangPREF`, `g`.`gangRESPECT`, `t`.`ends`, `t`.`stake`, `t`.`met`, `t`.`a_score`, `t`.`b_score`, `t`.`rules`, `o`.`surID`, `o`.`surMSG`, `s`.`surID` AS `sent`
                       FROM `gangwars` AS `w` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = IF(`w`.`warDECLARER` = ?, `w`.`warDECLARED`, `w`.`warDECLARER`) LEFT JOIN `v4_wars` AS `t` ON `t`.`id` = `w`.`warID`
                       LEFT JOIN `surrenders` AS `o` ON `o`.`surWAR` = `w`.`warID` AND `o`.`surTO` = ? LEFT JOIN `surrenders` AS `s` ON `s`.`surWAR` = `w`.`warID` AND `s`.`surWHO` = ?
                       WHERE `w`.`warDECLARER` = ? OR `w`.`warDECLARED` = ? ORDER BY `w`.`warTIME` DESC', [$gang, $gang, $gang, $gang, $gang]) as $w) {
        $ours = (int)$w['warDECLARER'] === $gang;
        $wars[(int)$w['warID']] = ['id' => (int)$w['warID'], 'since' => (int)$w['warTIME'], 'ours' => $ours, 'them' => $w, 'offered' => $w['surID'] !== null ? ['surID' => (int)$w['surID'], 'surMSG' => $w['surMSG']] : null, 'sent' => $w['sent'] !== null, 'ends' => (int)$w['ends'], 'stake' => (int)$w['stake'], 'met' => (int)$w['met'] === 1, 'rules' => (int)$w['rules'],
            'score' => (int)$w[$ours ? 'a_score' : 'b_score'], 'against' => (int)$w[$ours ? 'b_score' : 'a_score']];
    }
    return array_values($wars);
}

/** Every war in the city: those with a players' gang in them, then the residents' among themselves, biggest gangs first. */
function gang_all_wars(): array
{
    global $db;
    return $db->all('SELECT `w`.*, `g1`.`gangNAME` AS `declarer`, `g1`.`gangPREF` AS `dtag`, `g1`.`gangRESPECT` AS `drespect`, `g2`.`gangNAME` AS `defender`, `g2`.`gangPREF` AS `ftag`, `g2`.`gangRESPECT` AS `frespect`, `t`.`ends`, `t`.`stake`, `t`.`met`, `t`.`a_score`, `t`.`b_score`
                     FROM `gangwars` AS `w` INNER JOIN `gangs` AS `g1` ON `w`.`warDECLARER` = `g1`.`gangID` INNER JOIN `gangs` AS `g2` ON `w`.`warDECLARED` = `g2`.`gangID` LEFT JOIN `v4_wars` AS `t` ON `t`.`id` = `w`.`warID`
                     WHERE ' . MCC_WAR_LIVE . ' ORDER BY (SELECT COUNT(*) FROM `v4_resident_gangs` AS `x` WHERE `x`.`gang` IN (`w`.`warDECLARER`, `w`.`warDECLARED`)) = 2, `g1`.`gangRESPECT` + `g2`.`gangRESPECT` DESC, `w`.`warID` LIMIT 100');
}

/** Wars that are over, latest first: ['them' => name as HTML, 'won' => true, false or null for a draw, 'how', 'score', 'against', 'pot', 'ended']. */
function gang_old_wars(int $gang, int $limit = 6): array
{
    global $db;
    $out = [];
    foreach ($db->all("(SELECT * FROM `v4_wars` WHERE `a` = ? AND `ended` > 0 ORDER BY `ended` DESC LIMIT {$limit}) UNION (SELECT * FROM `v4_wars` WHERE `b` = ? AND `ended` > 0 ORDER BY `ended` DESC LIMIT {$limit}) ORDER BY `ended` DESC LIMIT {$limit}", [$gang, $gang]) as $w) {
        $side = (int)$w['a'] === $gang ? 'a' : 'b';
        $out[] = ['them' => $w[$side === 'a' ? 'b_name' : 'a_name'], 'won' => $w['state'] === 'draw' ? null : $w['state'] === $side, 'how' => $w['how'], 'score' => (int)$w["{$side}_score"], 'against' => (int)$w[$side === 'a' ? 'b_score' : 'a_score'],
            'pot' => (int)$w['stake'] * (1 + (int)$w['met']), 'ended' => (int)$w['ended']];
    }
    return $out;
}

/** Every fight there has been in these wars, oldest first: war => its rows. */
function gang_war_hits(array $wars): array
{
    global $db;
    $out = [];
    foreach ($wars ? array_reverse($db->all('SELECT `war`, `at`, `side`, `winner`, `loser`, `city`, `points`, `kind` FROM `v4_war_hits` WHERE `war` IN (' . implode(', ', array_map('intval', $wars)) . ') ORDER BY `at` DESC, `id` DESC LIMIT 3000')) : [] as $h) {
        $out[(int)$h['war']][] = $h;
    }
    return $out;
}

/**
 * How a war has gone, from its rows in gang_war_hits(): ['days' => [date => ['us', 'them', 'best' => [player, points]]], 'cities' => [id => ['us', 'them']],
 * 'people' => [player => ['ours', 'points', 'wins', 'run', 'best', 'night', 'lorry', 'block']], 'streak' => [side, how many in a row now], 'from' => [side => points by kind]].
 * 'run' is a fighter's wins since they last lost. Only a fight is a win, or a loss. Somebody who has changed sides is there twice: what they did for the second one is under minus their number.
 * Whoever robs a lorry may not have been known: their name is left out of it, but for their own gang ($own).
 */
function gang_war_story(array $hits, bool $ours, bool $own = false): array
{
    $out = ['days' => [], 'cities' => [], 'people' => [], 'streak' => ['', 0], 'from' => ['us' => [], 'them' => []]];
    $day = [];
    foreach ($hits as $h) {
        $us = ($h['side'] === 'a') === $ours;
        $side = $us ? 'us' : 'them';
        $date = date('Y-m-d', (int)$h['at']);
        [$w, $l, $n] = [(int)$h['winner'], (int)$h['loser'], (int)$h['points']];
        $out['days'][$date] ??= ['us' => 0, 'them' => 0, 'best' => null];
        $out['days'][$date][$side] += $n;
        $out['cities'][(int)$h['city']] ??= ['us' => 0, 'them' => 0];
        $out['cities'][(int)$h['city']][$side] += $n;
        $kind = (string)($h['kind'] ?? 'fight');
        $out['from'][$side][$kind] = ($out['from'][$side][$kind] ?? 0) + $n;
        if ($kind === 'lorry' && !($us && $own)) {
            continue;
        }
        $day[$date][$w] = ($day[$date][$w] ?? 0) + $n;
        $k = ($out['people'][$w]['ours'] ?? $us) === $us ? $w : -$w;
        $out['people'][$k] ??= ['ours' => $us, 'points' => 0, 'wins' => 0, 'run' => 0, 'best' => 0, 'night' => 0, 'lorry' => 0, 'block' => 0];
        $out['people'][$k]['points'] += $n;
        if ($kind !== 'fight') {
            $out['people'][$k][$kind] = ($out['people'][$k][$kind] ?? 0) + 1;
            continue;
        }
        $out['people'][$k]['wins']++;
        $out['people'][$k]['best'] = max($out['people'][$k]['best'], ++$out['people'][$k]['run']);
        foreach ([$l, -$l] as $beaten) {
            if (isset($out['people'][$beaten])) {
                $out['people'][$beaten]['run'] = 0;
            }
        }
        $out['streak'] = $out['streak'][0] === $side ? [$side, $out['streak'][1] + 1] : [$side, 1];
    }
    foreach ($day as $date => $scores) {
        arsort($scores);
        $out['days'][$date]['best'] = [array_key_first($scores), current($scores)];
    }
    uasort($out['people'], fn (array $x, array $y): int => $y['points'] <=> $x['points']);
    return $out;
}

/* ---- declaring, and terms ---- */

function gang_war_between(int $a, int $b): bool
{
    global $db;
    return $db->value('SELECT 1 FROM `gangwars` WHERE (`warDECLARER` = ? AND `warDECLARED` = ?) OR (`warDECLARER` = ? AND `warDECLARED` = ?) LIMIT 1', [$a, $b, $b, $a]) !== null;
}

/** $called is an ally answering a call to a war that is on already (Pacts.php): they keep their word, whoever it is against. */
function gang_declare(int $gang, int $by, int $on, int $stake = 0, bool $called = false): array
{
    global $db;
    gang_wars_settle([$gang, $on]);
    $out = gang_act($gang, $by, 'war', function (array $g, array $people, array $gangs) use ($db, $gang, $by, $on, $stake, $called) {
        if ($on === $gang) {
            gang_refuse('You cannot declare war on your own gang.');
        }
        if (!isset($gangs[$on])) {
            gang_refuse('There is no such gang.');
        }
        if (gang_war_between($gang, $on)) {
            gang_refuse('You are at war with them already.');
        }
        if ($stake < 0 || $stake > MCC_WAR_STAKE_MAX) {
            gang_refuse('A stake is a plain amount, up to ' . money_formatter(MCC_WAR_STAKE_MAX) . '.');
        }
        $bar = war_bar($gang, $on);
        if ($bar['why'] !== null && !($called && $bar['yields'])) {
            gang_refuse($bar['why']);
        }
        if (resident_named($g['gangNAME']) && !resident_named($gangs[$on]['gangNAME']) && resident_war_rest($on)) {          // called or not, and whichever gang of theirs it was
            gang_refuse('Residents have been at their door this fortnight already.');
        }
        vault_why('war', $by);
        if (!vault_take($gang, $stake)) {
            gang_refuse('The stake comes out of the vault, and the vault does not hold that much.');
        }
        gang_war_begin($g, $gangs[$on], $by, $stake);
        return ['name' => gang_plain($gangs[$on]['gangNAME']), 'stake' => $stake];
    }, [], [$on]);
    if ($out['ok']) {
        war_news_out();
    }
    return $out;
}

/** A war begins, with today's rules. Both gangs are locked, there is none between them, and the stake has left the vault of $g. $agreed: the other side was asked, and said yes. */
function gang_war_begin(array $g, array $on, int $by, int $stake, bool $agreed = false): int
{
    global $db;
    [$a, $b] = [(int)$g['gangID'], (int)$on['gangID']];
    $now = time();
    $war = $db->insert('gangwars', ['warDECLARER' => $a, 'warDECLARED' => $b, 'warTIME' => $now]);
    $db->run('REPLACE INTO `v4_wars` (`id`, `a`, `b`, `a_name`, `b_name`, `started`, `ends`, `stake`, `rules`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)', [$war, $a, $b, $g['gangNAME'], $on['gangNAME'], $now, $now + MCC_WAR_DAYS * 86400, $stake, MCC_WAR_RULES]);
    $line = gang_link($g) . ($agreed ? ' and ' . gang_link($on) . ' agreed on a war' : ' declared war on ' . gang_link($on)) . ($stake > 0 ? ', with ' . money_formatter($stake) . ' on it' : '');
    gang_log($a, $line);
    gang_log($b, $line);
    $db->exec("UPDATE `v4_war_asks` SET `state` = 'gone', `answered` = ? WHERE `state` = 'open' AND ((`gang` = ? AND `on_gang` = ?) OR (`gang` = ? AND `on_gang` = ?))", [$now, $a, $b, $b, $a]);
    pact_declared($a, $b);
    war_begun(['id' => $war, 'a' => $a, 'b' => $b, 'a_name' => $g['gangNAME'], 'b_name' => $on['gangNAME'], 'stake' => $stake, 'ends' => $now + MCC_WAR_DAYS * 86400], $agreed);
    wire_post('gang', $by, 'led ' . gang_plain($g['gangNAME']) . ' to war with ' . gang_plain($on['gangNAME']));
    return $war;
}

/** The side that was declared on puts up as much as the side that declared: now the winner takes both. */
function gang_meet_stake(int $gang, int $by, int $war): array
{
    global $db;
    $them = gang_war_against($gang, $war);
    return gang_act($gang, $by, 'war', function (array $g, array $people, array $gangs) use ($db, $gang, $by, $war, $them) {
        $w = $db->row("SELECT * FROM `v4_wars` WHERE `id` = ? AND `b` = ? AND `state` = 'on' FOR UPDATE", [$war, $gang]);
        if ($w === null || !isset($gangs[$them]) || (int)$w['stake'] === 0) {
            gang_refuse('There is no stake to meet there.');
        }
        if ((int)$w['met'] === 1) {
            gang_refuse('You have met it already.');
        }
        if ((int)$w['started'] < time() - MCC_WAR_MEET_HOURS * 3600) {
            gang_refuse('You had ' . MCC_WAR_MEET_HOURS . ' hours to meet it, and they are gone.');
        }
        vault_why('war', $by);
        if (!vault_take($gang, (int)$w['stake'])) {
            gang_refuse('The vault does not hold that much.');
        }
        $db->exec('UPDATE `v4_wars` SET `met` = 1 WHERE `id` = ?', [$war]);
        $line = gang_link($g) . ' met the stake in the war with ' . gang_link($gangs[$them]) . ': ' . money_formatter(2 * (int)$w['stake']) . ' to the winner';
        gang_log($gang, $line);
        gang_log($them, $line);
        return ['pot' => 2 * (int)$w['stake']];
    }, [], $them > 0 ? [$them] : []);
}

/** Which gang is on the other side of one of $gang's wars, or 0 if that war is not theirs or is over. */
function gang_war_against(int $gang, int $war): int
{
    global $db;
    $w = $db->row('SELECT `warDECLARER`, `warDECLARED` FROM `gangwars` WHERE `warID` = ? AND (`warDECLARER` = ? OR `warDECLARED` = ?)', [$war, $gang, $gang]);
    return $w === null ? 0 : ((int)$w['warDECLARER'] === $gang ? (int)$w['warDECLARED'] : (int)$w['warDECLARER']);
}

function gang_offer_surrender(int $gang, int $by, int $war, string $words): array
{
    global $db;
    $them = gang_war_against($gang, $war);
    return gang_act($gang, $by, 'war', function (array $g, array $people, array $gangs) use ($db, $gang, $war, $words, $them) {
        if ($them === 0 || !isset($gangs[$them]) || gang_war_against($gang, $war) !== $them) {
            gang_refuse('That is not a war of yours, or it is over.');
        }
        if ($db->value('SELECT 1 FROM `surrenders` WHERE `surWAR` = ? AND `surWHO` = ? LIMIT 1', [$war, $gang]) !== null) {
            gang_refuse('You have offered already. It is up to them now.');
        }
        $db->insert('surrenders', ['surWAR' => $war, 'surWHO' => $gang, 'surTO' => $them, 'surMSG' => gang_fit($words, 255)]);
        $line = gang_link($g) . ' have asked to surrender the war against ' . gang_link($gangs[$them]);
        gang_log($gang, $line);
        gang_log($them, $line);
        return ['name' => gang_plain($gangs[$them]['gangNAME'])];
    }, [], $them > 0 ? [$them] : []);
}

/** Accept an offer to surrender, which ends the war and wins it, or refuse it, which does not. */
function gang_answer_surrender(int $gang, int $by, int $offer, bool $accept): array
{
    global $db;
    $them = (int)$db->value('SELECT `surWHO` FROM `surrenders` WHERE `surID` = ? AND `surTO` = ?', [$offer, $gang], 0);
    $out = gang_act($gang, $by, 'war', function (array $g, array $people, array $gangs) use ($db, $gang, $offer, $accept, $them) {
        $s = $db->row('SELECT `surWAR` FROM `surrenders` WHERE `surID` = ? AND `surTO` = ? AND `surWHO` = ? FOR UPDATE', [$offer, $gang, $them]);
        if ($s === null || !isset($gangs[$them]) || gang_war_against($gang, (int)$s['surWAR']) !== $them) {
            gang_refuse('That offer is not there any more.');
        }
        $pot = 0;
        if ($accept) {
            $pot = gang_war_finish((int)$s['surWAR'], 'surrender', $them)['pot'];
        } else {
            $db->exec('DELETE FROM `surrenders` WHERE `surID` = ?', [$offer]);
            $line = gang_link($g) . ' have refused the surrender from ' . gang_link($gangs[$them]) . '. The war goes on.';
            gang_log($gang, $line);
            gang_log($them, $line);
        }
        return ['name' => gang_plain($gangs[$them]['gangNAME']), 'pot' => $pot];
    }, [], $them > 0 ? [$them] : []);
    if ($out['ok'] && $accept) {
        war_news_out();
    }
    return $out;
}

/* ---- the score ---- */

/** The terms and score of a war, locked. A war with no row (declared before v4, or by hand) gets one, with no end and no stake. */
function gang_war_row(int $war): ?array
{
    global $db;
    $find = fn (): ?array => $db->row('SELECT * FROM `v4_wars` WHERE `id` = ? FOR UPDATE', [$war]);
    $row = $find();
    if ($row === null) {
        $db->run('INSERT IGNORE INTO `v4_wars` (`id`, `a`, `b`, `a_name`, `b_name`, `started`) SELECT `w`.`warID`, `w`.`warDECLARER`, `w`.`warDECLARED`, `g1`.`gangNAME`, `g2`.`gangNAME`, `w`.`warTIME` FROM `gangwars` AS `w`
                  LEFT JOIN `gangs` AS `g1` ON `g1`.`gangID` = `w`.`warDECLARER` LEFT JOIN `gangs` AS `g2` ON `g2`.`gangID` = `w`.`warDECLARED` WHERE `w`.`warID` = ?', [$war]);
        $row = $find();
    }
    return $row;
}

/** Whether this winner has scored over this loser as often as counts in a day, in the war between their gangs. */
function gang_war_same(int $won, int $lost, int $winner, int $loser): bool
{
    global $db;
    return (int)$db->value('SELECT COUNT(*) FROM `v4_war_hits` WHERE `war` = (SELECT MAX(`warID`) FROM `gangwars` WHERE (`warDECLARER` = ? AND `warDECLARED` = ?) OR (`warDECLARER` = ? AND `warDECLARED` = ?)) AND `winner` = ? AND `loser` = ? AND `at` > ? AND `points` > 0',
        [$won, $lost, $lost, $won, $winner, $loser, time() - 86400]) >= MCC_WAR_SAME;
}

/**
 * A fight between two gangs at war is over: add it to the score. Call with both gangs locked, and only once
 * fight_at_war() has said they are. Only the first few wins by one player over another in a day score, so a war is not
 * won on one person. (The respect they are fighting over moves with every win, as it always has.)
 */
function gang_war_hit(int $won, int $lost, int $winner, int $loser, int $city, int $points): void
{
    global $db;
    $war = (int)$db->value('SELECT `warID` FROM `gangwars` WHERE (`warDECLARER` = ? AND `warDECLARED` = ?) OR (`warDECLARER` = ? AND `warDECLARED` = ?) ORDER BY `warID` DESC LIMIT 1', [$won, $lost, $lost, $won], 0);
    $w = $war > 0 ? gang_war_row($war) : null;
    if ($w === null || $w['state'] !== 'on') {
        return;
    }
    if (gang_war_same($won, $lost, $winner, $loser)) {
        $points = 0;
    }
    $side = (int)$w['a'] === $won ? 'a' : 'b';
    $db->insert('v4_war_hits', ['war' => $war, 'at' => time(), 'side' => $side, 'winner' => $winner, 'loser' => $loser, 'city' => $city, 'points' => $points]);
    $db->exec("UPDATE `v4_wars` SET `{$side}_score` = `{$side}_score` + ? WHERE `id` = ?", [$points, $war]);
    war_scored($w, $side, $points);
}

/**
 * Something else one gang has done to another: a 'lorry' of theirs robbed, or a 'block' taken from one of theirs. $winner did it, $loser had it.
 * It scores in a war with today's rules, once for each kind and loser in a war, and only so many in a day and in the whole of it. Nothing at all
 * between two accounts that look like one person's. Call inside a transaction, as the last thing in it that locks. Returns the points.
 */
function gang_war_side(string $kind, int $won, int $lost, int $winner, int $loser, int $city): int
{
    global $db;
    if ($won <= 0 || $lost <= 0 || $won === $lost || $winner <= 0 || $loser <= 0) {
        return 0;
    }
    $war = (int)$db->value("SELECT `t`.`id` FROM `v4_wars` AS `t` INNER JOIN `gangwars` AS `w` ON `w`.`warID` = `t`.`id` WHERE `t`.`state` = 'on' AND `t`.`rules` >= 2 AND `t`.`ends` > ? AND ((`t`.`a` = ? AND `t`.`b` = ?) OR (`t`.`a` = ? AND `t`.`b` = ?)) ORDER BY `t`.`id` DESC LIMIT 1", [time(), $won, $lost, $lost, $won], 0);
    if ($war === 0 || kin_same_hand($winner, $loser)) {
        return 0;
    }
    $w = $db->row("SELECT * FROM `v4_wars` WHERE `id` = ? AND `state` = 'on' FOR UPDATE", [$war]);         // everybody who scores waits here, so the counts below are true
    if ($w === null) {
        return 0;
    }
    $side = (int)$w['a'] === $won ? 'a' : 'b';
    $had = $db->all("SELECT `at`, `kind`, `loser` FROM `v4_war_hits` WHERE `war` = ? AND `side` = ? AND `kind` IN ('lorry', 'block') LOCK IN SHARE MODE", [$war, $side]);
    if (count($had) >= MCC_WAR_SIDE_MOST || count(array_filter($had, fn (array $h): bool => (int)$h['at'] > time() - 86400)) >= MCC_WAR_SIDE_DAY || array_filter($had, fn (array $h): bool => $h['kind'] === $kind && (int)$h['loser'] === $loser)) {
        return 0;
    }
    $points = MCC_WAR_SIDE[$kind];
    $db->insert('v4_war_hits', ['war' => $war, 'at' => time(), 'side' => $side, 'winner' => $winner, 'loser' => $loser, 'city' => $city, 'points' => $points, 'kind' => $kind]);
    $db->exec("UPDATE `v4_wars` SET `{$side}_score` = `{$side}_score` + ? WHERE `id` = ?", [$points, $war]);
    $name = (string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$winner], '');
    chat_notice("g{$won}", "{$name} " . ['lorry' => 'has had a lorry off ', 'block' => 'has taken a block from '][$kind] . gang_plain($w[$side === 'a' ? 'b_name' : 'a_name']) . ". {$points} points in the war.", 'war');
    war_scored($w, $side, $points);
    return $points;
}

/**
 * A night over a precinct (Siege.php) has been won by one of two gangs. If they are at war it counts: $best stood best for the winners, $foe is
 * somebody from the other side. Respect moves too, and never the last of it, so no gang is finished by a night. Both gangs are locked. Returns the points.
 */
function gang_war_night(int $won, int $lost, int $best, int $foe, int $city): int
{
    global $db;
    $war = (int)$db->value('SELECT `w`.`warID` FROM `gangwars` AS `w` LEFT JOIN `v4_wars` AS `t` ON `t`.`id` = `w`.`warID` WHERE ((`w`.`warDECLARER` = ? AND `w`.`warDECLARED` = ?) OR (`w`.`warDECLARER` = ? AND `w`.`warDECLARED` = ?)) AND ' . MCC_WAR_LIVE . ' ORDER BY `w`.`warID` DESC LIMIT 1', [$won, $lost, $lost, $won], 0);
    $w = $war > 0 ? gang_war_row($war) : null;
    if ($w === null || $w['state'] !== 'on') {
        return 0;
    }
    $side = (int)$w['a'] === $won ? 'a' : 'b';
    $db->insert('v4_war_hits', ['war' => $war, 'at' => time(), 'side' => $side, 'winner' => $best, 'loser' => $foe, 'city' => $city, 'points' => MCC_SIEGE_WAR, 'kind' => 'night']);
    $db->exec("UPDATE `v4_wars` SET `{$side}_score` = `{$side}_score` + ? WHERE `id` = ?", [MCC_SIEGE_WAR, $war]);
    war_scored($w, $side, MCC_SIEGE_WAR);
    $move = min(MCC_SIEGE_RESPECT, max(0, (int)$db->value('SELECT `gangRESPECT` FROM `gangs` WHERE `gangID` = ?', [$lost], 0) - 20));
    if ($move > 0) {
        $db->exec('UPDATE `gangs` SET `gangRESPECT` = `gangRESPECT` - ? WHERE `gangID` = ?', [$move, $lost]);
        $db->exec('UPDATE `gangs` SET `gangRESPECT` = `gangRESPECT` + ? WHERE `gangID` = ?', [$move, $won]);
    }
    return MCC_SIEGE_WAR;
}

/* ---- the end ---- */

/**
 * End a war and settle its stake. $loser is the gang that gave up or broke, or 0 to go by the score. Call inside a
 * transaction with both gangs locked. The winner takes what was staked; a draw gives each side its own back.
 * Returns ['pot' => what the winner was paid], or pot 0 if the war was over already.
 */
function gang_war_finish(int $war, string $how, int $loser = 0): array
{
    global $db;
    $w = gang_war_row($war);
    if ($w === null || $w['state'] !== 'on') {
        $db->exec('DELETE FROM `gangwars` WHERE `warID` = ?', [$war]);
        return ['pot' => 0];
    }
    [$a, $b, $stake] = [(int)$w['a'], (int)$w['b'], (int)$w['stake']];
    $state = match (true) {
        $how === 'off' => 'draw',
        $loser === $a => 'b',
        $loser === $b => 'a',
        default => ['b', 'draw', 'a'][($w['a_score'] <=> $w['b_score']) + 1],
    };
    $pot = $stake * (1 + (int)$w['met']);
    if ($state === 'draw') {
        vault_why('war');
        vault_give($a, $stake);
        vault_why('war');
        vault_give($b, (int)$w['met'] === 1 ? $stake : 0);
    } else {
        vault_why('war');
        vault_give($state === 'a' ? $a : $b, $pot);
    }
    $db->exec('UPDATE `v4_wars` SET `state` = ?, `how` = ?, `ended` = ? WHERE `id` = ?', [$state, $how, time(), $war]);
    $db->exec('DELETE FROM `surrenders` WHERE `surWAR` = ?', [$war]);
    $db->exec('DELETE FROM `gangwars` WHERE `warID` = ?', [$war]);
    armoury_war_over($a);
    armoury_war_over($b);
    war_ended($w, $state, $how, $state === 'draw' ? 0 : $pot);
    $names = [$a => "<a href='gangs.php?action=view&amp;ID={$a}'>" . e(gang_plain($w['a_name'])) . '</a>', $b => "<a href='gangs.php?action=view&amp;ID={$b}'>" . e(gang_plain($w['b_name'])) . '</a>'];
    [$win, $lose] = $state === 'b' ? [$b, $a] : [$a, $b];
    $score = max((int)$w['a_score'], (int)$w['b_score']) . ' to ' . min((int)$w['a_score'], (int)$w['b_score']);
    $line = match (true) {
        $how === 'off' => "The war between {$names[$a]} and {$names[$b]} has been called off." . ($stake > 0 ? ' The stake went back.' : ''),
        $state === 'draw' => "The war between {$names[$a]} and {$names[$b]} ended level, {$score}." . ($stake > 0 ? ' The stake went back.' : ''),
        $how === 'surrender' => "{$names[$win]} have accepted the surrender from {$names[$lose]}, the war is over!",
        $how === 'broken' => "{$names[$lose]} are finished. {$names[$win]} win the war.",
        default => "{$names[$win]} beat {$names[$lose]}, {$score}. The war is over.",
    } . ($state !== 'draw' && $pot > 0 ? ' ' . money_formatter($pot) . ' went to the winners.' : '');
    gang_log($a, $line);
    gang_log($b, $line);
    $boss = (int)$db->value('SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` = ?', [$win], 0);
    if ($state !== 'draw' && $boss > 0) {
        wire_post('gang', $boss, 'led ' . gang_plain($state === 'a' ? $w['a_name'] : $w['b_name']) . ' to win the war with ' . gang_plain($state === 'a' ? $w['b_name'] : $w['a_name']));
    }
    return ['pot' => $state === 'draw' ? 0 : $pot];
}

/** Staff call a war off: nobody wins it and stakes go back. False if it was over already. */
function gang_war_call_off(int $war): bool
{
    global $db;
    return $db->transaction(function () use ($db, $war): bool {
        $w = $db->row('SELECT `warDECLARER`, `warDECLARED` FROM `gangwars` WHERE `warID` = ?', [$war]);
        if ($w === null) {
            return false;
        }
        gang_lock('SELECT `gangID` FROM `gangs` WHERE `gangID` IN (%s) ORDER BY `gangID` FOR UPDATE', 'gangID', [(int)$w['warDECLARER'], (int)$w['warDECLARED']]);
        if ($db->value('SELECT 1 FROM `gangwars` WHERE `warID` = ? FOR UPDATE', [$war]) === null) {
            return false;
        }
        gang_war_finish($war, 'off');
        return true;
    });
}

/** End the wars whose time is up: every one, or only those of these gangs. Each is settled once, by whoever gets there first. */
function gang_wars_settle(array $gangs = []): int
{
    global $db;
    $gangs = array_values(array_filter(array_map('intval', $gangs)));
    $in = implode(', ', array_fill(0, count($gangs), '?'));
    $due = $db->all("SELECT `id`, `a`, `b` FROM `v4_wars` WHERE `state` = 'on' AND `ends` BETWEEN 1 AND ?" . ($gangs ? " AND (`a` IN ({$in}) OR `b` IN ({$in}))" : '') . ' LIMIT 50', [time(), ...$gangs, ...$gangs]);
    foreach ($due as $w) {
        $db->transaction(function () use ($w) {
            gang_lock('SELECT `gangID` FROM `gangs` WHERE `gangID` IN (%s) ORDER BY `gangID` FOR UPDATE', 'gangID', [(int)$w['a'], (int)$w['b']]);
            gang_war_finish((int)$w['id'], 'time');
        });
    }
    return count($due);
}
