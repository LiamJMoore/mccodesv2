<?php
declare(strict_types=1);

/**
 * Gang wars: declaring one, what is staked on it, the score, and how it ends.
 *
 * `gangwars` says who is at war, as it always did, and a fight between the two still moves respect (engine/Combat.php).
 * `v4_wars` holds the terms and the score of each, and is kept when the war is over. A war ends when its time is up
 * (the better score wins), when one side's surrender is accepted, or when a gang is out of respect. Whoever wins takes
 * what was staked. Wars from before this had no end and no stake, and keep it that way.
 */
const MCC_WAR_DAYS = 7;                    // how long a war lasts
const MCC_WAR_MEET_HOURS = 24;             // how long the other side has to match the stake: later would be betting on a known result
const MCC_WAR_STAKE_MAX = 50000000;
const MCC_WAR_TRUCE_HOURS = 48;            // after a war, before either can declare on the other again
const MCC_WAR_SAME = 3;                    // wins by one player over one other that score in a day: a war is not one unlucky person's
const MCC_WAR_HELD = 1;                    // points for beating off an attack

/* ---- reading ---- */

/** SQL: the war `w` is still being fought (`t` is its v4_wars row, if it has one). */
const MCC_WAR_LIVE = '(`t`.`id` IS NULL OR `t`.`ends` = 0 OR `t`.`ends` > UNIX_TIMESTAMP())';

/** A gang's wars: each with 'them' (the other gang), 'ours' (we declared it), the terms and score, and the surrender offers from each side. */
function gang_wars(int $gang): array
{
    global $db;
    $wars = [];
    foreach ($db->all('SELECT `w`.*, `g`.`gangID`, `g`.`gangNAME`, `g`.`gangPREF`, `g`.`gangRESPECT`, `t`.`ends`, `t`.`stake`, `t`.`met`, `t`.`a_score`, `t`.`b_score`, `o`.`surID`, `o`.`surMSG`, `s`.`surID` AS `sent`
                       FROM `gangwars` AS `w` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = IF(`w`.`warDECLARER` = ?, `w`.`warDECLARED`, `w`.`warDECLARER`) LEFT JOIN `v4_wars` AS `t` ON `t`.`id` = `w`.`warID`
                       LEFT JOIN `surrenders` AS `o` ON `o`.`surWAR` = `w`.`warID` AND `o`.`surTO` = ? LEFT JOIN `surrenders` AS `s` ON `s`.`surWAR` = `w`.`warID` AND `s`.`surWHO` = ?
                       WHERE `w`.`warDECLARER` = ? OR `w`.`warDECLARED` = ? ORDER BY `w`.`warTIME` DESC', [$gang, $gang, $gang, $gang, $gang]) as $w) {
        $ours = (int)$w['warDECLARER'] === $gang;
        $wars[(int)$w['warID']] = ['id' => (int)$w['warID'], 'since' => (int)$w['warTIME'], 'ours' => $ours, 'them' => $w, 'offered' => $w['surID'] !== null ? ['surID' => (int)$w['surID'], 'surMSG' => $w['surMSG']] : null, 'sent' => $w['sent'] !== null, 'ends' => (int)$w['ends'], 'stake' => (int)$w['stake'], 'met' => (int)$w['met'] === 1,
            'score' => (int)$w[$ours ? 'a_score' : 'b_score'], 'against' => (int)$w[$ours ? 'b_score' : 'a_score']];
    }
    return array_values($wars);
}

/** Every war in the city, biggest gangs first. */
function gang_all_wars(): array
{
    global $db;
    return $db->all('SELECT `w`.*, `g1`.`gangNAME` AS `declarer`, `g1`.`gangPREF` AS `dtag`, `g1`.`gangRESPECT` AS `drespect`, `g2`.`gangNAME` AS `defender`, `g2`.`gangPREF` AS `ftag`, `g2`.`gangRESPECT` AS `frespect`, `t`.`ends`, `t`.`stake`, `t`.`met`, `t`.`a_score`, `t`.`b_score`
                     FROM `gangwars` AS `w` INNER JOIN `gangs` AS `g1` ON `w`.`warDECLARER` = `g1`.`gangID` INNER JOIN `gangs` AS `g2` ON `w`.`warDECLARED` = `g2`.`gangID` LEFT JOIN `v4_wars` AS `t` ON `t`.`id` = `w`.`warID`
                     WHERE ' . MCC_WAR_LIVE . ' ORDER BY `g1`.`gangRESPECT` + `g2`.`gangRESPECT` DESC, `w`.`warID` LIMIT 100');
}

/** Gangs a war can be declared on: every other one there is no war with. */
function gang_rivals(int $gang): array
{
    global $db;
    return $db->all("SELECT `gangID`, `gangNAME`, `gangRESPECT` FROM `gangs` AS `g` WHERE `gangID` <> ? AND NOT EXISTS (SELECT 1 FROM `gangwars` AS `w` WHERE (`w`.`warDECLARER` = ? AND `w`.`warDECLARED` = `g`.`gangID`)
                     OR (`w`.`warDECLARED` = ? AND `w`.`warDECLARER` = `g`.`gangID`)) ORDER BY `gangRESPECT` DESC LIMIT 500", [$gang, $gang, $gang]);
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
    foreach ($wars ? array_reverse($db->all('SELECT `war`, `at`, `side`, `winner`, `loser`, `city`, `points` FROM `v4_war_hits` WHERE `war` IN (' . implode(', ', array_map('intval', $wars)) . ') ORDER BY `at` DESC, `id` DESC LIMIT 3000')) : [] as $h) {
        $out[(int)$h['war']][] = $h;
    }
    return $out;
}

/**
 * How a war has gone, from its rows in gang_war_hits(): ['days' => [date => ['us', 'them', 'best' => [player, points]]], 'cities' => [id => ['us', 'them']],
 * 'people' => [player => ['ours', 'points', 'wins', 'run', 'best']], 'streak' => [side, how many in a row now]].
 * 'run' is a fighter's wins since they last lost.
 */
function gang_war_story(array $hits, bool $ours): array
{
    $out = ['days' => [], 'cities' => [], 'people' => [], 'streak' => ['', 0]];
    $day = [];
    foreach ($hits as $h) {
        $us = ($h['side'] === 'a') === $ours;
        $side = $us ? 'us' : 'them';
        $date = date('Y-m-d', (int)$h['at']);
        [$w, $l, $n] = [(int)$h['winner'], (int)$h['loser'], (int)$h['points']];
        $out['days'][$date] ??= ['us' => 0, 'them' => 0, 'best' => null];
        $out['days'][$date][$side] += $n;
        $day[$date][$w] = ($day[$date][$w] ?? 0) + $n;
        $out['cities'][(int)$h['city']] ??= ['us' => 0, 'them' => 0];
        $out['cities'][(int)$h['city']][$side] += $n;
        $out['people'][$w] ??= ['ours' => $us, 'points' => 0, 'wins' => 0, 'run' => 0, 'best' => 0];
        $out['people'][$w]['points'] += $n;
        $out['people'][$w]['wins']++;
        $out['people'][$w]['best'] = max($out['people'][$w]['best'], ++$out['people'][$w]['run']);
        if (isset($out['people'][$l])) {
            $out['people'][$l]['run'] = 0;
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

function gang_declare(int $gang, int $by, int $on, int $stake = 0): array
{
    global $db;
    gang_wars_settle([$gang, $on]);
    return gang_act($gang, $by, 'war', function (array $g, array $people, array $gangs) use ($db, $gang, $by, $on, $stake) {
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
        $over = (int)$db->value('SELECT MAX(`ended`) FROM `v4_wars` WHERE (`a` = ? AND `b` = ?) OR (`a` = ? AND `b` = ?)', [$gang, $on, $on, $gang], 0);
        if ($over > time() - MCC_WAR_TRUCE_HOURS * 3600) {
            gang_refuse('There is a truce between you for ' . MCC_WAR_TRUCE_HOURS . ' hours after a war. Let them bury their dead.');
        }
        vault_why('war', $by);
        if (!vault_take($gang, $stake)) {
            gang_refuse('The stake comes out of the vault, and the vault does not hold that much.');
        }
        $now = time();
        $war = $db->insert('gangwars', ['warDECLARER' => $gang, 'warDECLARED' => $on, 'warTIME' => $now]);
        $db->run('REPLACE INTO `v4_wars` (`id`, `a`, `b`, `a_name`, `b_name`, `started`, `ends`, `stake`) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', [$war, $gang, $on, $g['gangNAME'], $gangs[$on]['gangNAME'], $now, $now + MCC_WAR_DAYS * 86400, $stake]);
        $line = gang_link($g) . ' declared war on ' . gang_link($gangs[$on]) . ($stake > 0 ? ', with ' . money_formatter($stake) . ' on it' : '');
        gang_log($gang, $line);
        gang_log($on, $line);
        $them = gang_plain($gangs[$on]['gangNAME']);
        pact_declared($gang, $on);
        event_add((int)$gangs[$on]['gangPRESIDENT'], gang_link($g) . " have declared war on your gang. <a href='yourgang.php?action=warview'>The war room</a>");
        wire_post('gang', $by, 'led ' . gang_plain($g['gangNAME']) . ' to war with ' . $them);
        return ['name' => $them, 'stake' => $stake];
    }, array_filter([(int)$db->value('SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` = ?', [$on], 0)]), [$on]);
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
    return gang_act($gang, $by, 'war', function (array $g, array $people, array $gangs) use ($db, $gang, $offer, $accept, $them) {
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
    if ((int)$db->value('SELECT COUNT(*) FROM `v4_war_hits` WHERE `war` = ? AND `winner` = ? AND `loser` = ? AND `at` > ? AND `points` > 0', [$war, $winner, $loser, time() - 86400]) >= MCC_WAR_SAME) {
        $points = 0;
    }
    $side = (int)$w['a'] === $won ? 'a' : 'b';
    $db->insert('v4_war_hits', ['war' => $war, 'at' => time(), 'side' => $side, 'winner' => $winner, 'loser' => $loser, 'city' => $city, 'points' => $points]);
    $db->exec("UPDATE `v4_wars` SET `{$side}_score` = `{$side}_score` + ? WHERE `id` = ?", [$points, $war]);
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
    $db->insert('v4_war_hits', ['war' => $war, 'at' => time(), 'side' => $side, 'winner' => $best, 'loser' => $foe, 'city' => $city, 'points' => MCC_SIEGE_WAR]);
    $db->exec("UPDATE `v4_wars` SET `{$side}_score` = `{$side}_score` + ? WHERE `id` = ?", [MCC_SIEGE_WAR, $war]);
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
