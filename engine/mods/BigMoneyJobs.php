<?php
declare(strict_types=1);

/**
 * LMCodes: robberies among the residents (the whole of it is told in BigMoney.php). A gang of theirs means to empty the till of a company of theirs, or the vault of another gang
 * of theirs. Word is out for most of a day before, and in that time a player can take a side (BigMoneySide.php). What decides it is in big_job_odds(), and the page shows it.
 *
 * Out of a till come 35 to 60 percent of what is over big_floor(), and never more than MCC_BIG_TILL days of its takings. Out of a vault come 25 to 45 percent of what is over the players' part.
 * One that goes well frightens the company, shames the gang it was paying (which means to have a war with them over it), may move it to the robbers' own round, and may put a price on the
 * leader's head: an ordinary one, on the ordinary board. One that goes badly puts the leader in a cell.
 */
const MCC_BIG_JOB_WAIT = [36000, 72000];   // seconds from the first word to the night itself
const MCC_BIG_JOBS = [3, 30];              // planned in one city at once: so many, and one more for each so many companies
const MCC_BIG_JOB_REST = 5 * 86400;        // before the same place is robbed again
const MCC_BIG_TILL = 3;
const MCC_BIG_TILL_PART = [35, 60];
const MCC_BIG_VAULT_PART = [25, 45];
const MCC_BIG_VAULT_LEAST = 8000;          // less than this over the players' part is not worth the ladder
const MCC_BIG_ODDS = ['base' => 50, 'slump' => 10, 'boom' => -5, 'soft' => 5, 'hard' => -5, 'crack' => -20, 'cover' => -10, 'from' => 15, 'to' => 85];
const MCC_BIG_SIDE_ODDS = [2, 8];          // what one player's side is worth, and all of them at most
const MCC_BIG_BUY_OFF = [30, 20];          // how often in a hundred a company pays to be left alone, and what: percent of an ordinary day's takings
const MCC_BIG_CLOUT = 3;                   // what one that goes well is worth to whoever led it, and one that does not costs (ResidentSway.php)
const MCC_BIG_CELL = [45, 120];            // minutes

/** Plan one in this city. In a transaction. */
function big_job_new(int $city): bool
{
    global $db;
    $now = time();
    if ((int)$db->value("SELECT COUNT(*) FROM `v4_big_jobs` WHERE `state` = 'plan' AND `city` = ?", [$city], 0) >= MCC_BIG_JOBS[0] + intdiv(big_towns()[$city] ?? 0, MCC_BIG_JOBS[1]) || big_cracked($city)) {
        return false;
    }
    $gangs = $db->all('SELECT `x`.`gang`, `x`.`city`, `x`.`made`, `g`.`gangNAME`, `g`.`gangMONEY` FROM `v4_resident_gangs` AS `x` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang` WHERE `g`.`gangRESPECT` >= ? ORDER BY `x`.`gang`', [MCC_BIG_LEAST]);
    $busy = array_column($db->all("SELECT `gang` FROM `v4_big_jobs` WHERE `state` = 'plan'"), 'gang');
    $free = array_values(array_filter($gangs, fn (array $g): bool => !in_array($g['gang'], $busy)));
    if (!$free) {
        return false;
    }
    $been = $db->all("SELECT `kind`, `target` FROM `v4_big_jobs` WHERE `at` > ?", [$now - MCC_BIG_JOB_REST]);
    $been = array_fill_keys(array_map(fn (array $j): string => $j['kind'] . $j['target'], $been), true);
    // where there is most to be had for the least trouble: somebody who pays nobody, or is behind with it, counts double
    $marks = [];
    foreach ($db->all("SELECT `f`.`id`, `f`.`name`, `f`.`till`, `f`.`kind`, `c`.`gang`, `c`.`missed` FROM `v4_firms` AS `f` LEFT JOIN `v4_big_covers` AS `c` ON `c`.`firm` = `f`.`id` WHERE `f`.`npc` = 1 AND `f`.`state` = 'open' AND `f`.`city` = ? AND `f`.`opened` < ? ORDER BY `f`.`id`", [$city, $now - 2 * 86400]) as $f) {
        if ((int)$f['till'] > MCC_FIRMS[$f['kind']]['gross'] && !isset($been['till' . $f['id']])) {
            $marks[] = $mark = ['till', (int)$f['id'], $f['name'], (int)$f['gang']];
            if ((int)$f['gang'] === 0 || (int)$f['missed'] > 0) {
                $marks[] = $mark;
            }
        }
    }
    foreach ($gangs as $g) {
        if ((int)$g['city'] === $city && (int)$g['gangMONEY'] >= MCC_BIG_VAULT_LEAST && (int)$g['made'] < $now - 3 * 86400 && !isset($been['vault' . $g['gang']])) {
            $marks[] = ['vault', (int)$g['gang'], $g['gangNAME'], (int)$g['gang']];
        }
    }
    if (!$marks) {
        return false;
    }
    [$kind, $target, $name, $theirs] = $marks[random_int(0, count($marks) - 1)];
    $free = array_values(array_filter($free, fn (array $g): bool => (int)$g['gang'] !== $theirs));
    if (!$free || ($kind === 'vault' && big_spare(['gangID' => $target, 'gangMONEY' => array_column($gangs, 'gangMONEY', 'gang')[$target]]) < MCC_BIG_VAULT_LEAST)) {
        return false;
    }
    $near = array_values(array_filter($free, fn (array $g): bool => (int)$g['city'] === $city));
    $near = $near ?: $free;
    $g = $near[random_int(0, count($near) - 1)];
    $leader = big_leader((int)$g['gang'], $kind === 'till' ? (int)$db->value('SELECT `owner` FROM `v4_firms` WHERE `id` = ?', [$target], 0) : 0);
    if ($leader === null) {
        return false;
    }
    big_job_put($kind, $city, $g, $target, $name, (int)$leader['userid'], $now + random_int(...MCC_BIG_JOB_WAIT));
    return true;
}

function big_job_put(string $kind, int $city, array $g, int $target, string $name, int $leader, int $due): int
{
    global $db;
    $id = $db->insert('v4_big_jobs', ['kind' => $kind, 'city' => $city, 'gang' => (int)$g['gang'], 'gang_name' => substr(big_name($g['gangNAME']), 0, 80), 'target' => $target, 'name' => substr(big_name($name), 0, 80), 'leader' => $leader, 'at' => time(), 'due' => $due]);
    big_flow($city, 'plan', ['gang', (int)$g['gang'], big_name($g['gangNAME'])], [$kind === 'till' ? 'firm' : 'gang', $target, big_name($name)], 0, 25, big_name($g['gangNAME']) . ' have been asking when ' . big_name($name) . ($kind === 'till' ? ' takes its money to the bank.' : ' changes the lock on the vault.'));
    return $id;
}

/** Who leads it: one of the strongest of them on their feet, and never whoever has the chair, nor $not, whose shop it is. */
function big_leader(int $gang, int $not = 0): ?array
{
    global $db;
    $all = $db->all('SELECT `u`.`userid`, `u`.`username`, `u`.`level` FROM `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `u`.`gang` WHERE `u`.`gang` = ? AND `u`.`user_level` = 0 AND `r`.`state` = 1 AND `u`.`hospital` = 0 AND `u`.`jail` = 0 AND `u`.`userid` NOT IN (`g`.`gangPRESIDENT`, ?) ORDER BY `u`.`level` DESC, `u`.`userid` LIMIT 4', [$gang, $not]);
    return $all ? $all[random_int(0, count($all) - 1)] : null;
}

/** How many in a hundred go well, and why: ['odds' => n, 'why' => [[words, points], ...]]. $covered: the gang the place pays, or 0. $sides: ['crew' => n, 'law' => n] players. */
function big_job_odds(array $job, array $pulse, string $lean, int $covered, array $sides): array
{
    $o = MCC_BIG_ODDS;
    $why = [];
    if ($pulse['state'] !== 'even') {
        $why[] = $pulse['state'] === 'slump' ? ['Bad trade: half the watchmen have been let go', $o['slump']] : ['Good trade: the streets are full until late', $o['boom']];
    }
    if ($lean !== 'even') {
        $why[] = $lean === 'soft' ? ['The Hall looks the other way', $o['soft']] : ['The Hall does not look the other way', $o['hard']];
    }
    if ($pulse['crack'] > (int)$job['due'] && !string_crack_spares((int)($job['city'] ?? 0), (int)$job['gang'])) {
        $why[] = ['The police are in every doorway', $o['crack']];
    }
    if ($job['kind'] === 'till' && $covered > 0 && $covered !== (int)$job['gang']) {
        $why[] = ['The place pays another gang to see that this does not happen', $o['cover']];
    }
    [$each, $most] = MCC_BIG_SIDE_ODDS;
    foreach (['crew' => ['Players on the crew', 1], 'law' => ['Players who have had a word', -1]] as $side => [$words, $way]) {
        if (($n = min($most, $each * (int)($sides[$side] ?? 0))) > 0) {
            $why[] = [$words, $way * $n];
        }
    }
    return ['odds' => max($o['from'], min($o['to'], $o['base'] + array_sum(array_column($why, 1)))), 'why' => $why];
}

/**
 * What a robbery goes by: [how trade and the police stand, the lean of the Hall], for big_job_odds(). When somebody had the policy changed, or the police sent, or trade is bad because cities fell out or a wage buys too little, that is kept out of it where a player is in the
 * company, in the gang that means to rob or in the gang it would cost: then it is as it would have been. $covered: the gang the company pays, or 0. $lock: under the locks of big_job_end().
 */
function big_job_air(array $job, int $covered, bool $lock = false): array
{
    $city = (int)$job['city'];
    [$pulse, $lean, $told, $sent] = [big_pulse($city), big_hall($city)['lean'], big_told($city), big_told_police($city)];
    $quarrel = nation_slump($city) || econ_slump($city);
    if (!$told && !$sent && !$quarrel) {
        return [$pulse, $lean];
    }
    $till = $job['kind'] === 'till';
    if ((!$till || string_firm_free((int)$job['target'], $lock)) && !string_players_in([(int)$job['gang'], $till ? $covered : (int)$job['target']], $lock)) {
        return [$pulse, $lean];
    }
    return [($sent ? ['crack' => 0] : []) + ($quarrel ? ['state' => 'even'] : []) + $pulse, $told ? MCC_BIG_LEAN[hall_state()[$city]['own_policy']] ?? 'even' : $lean];
}

/** Players on each side of these jobs: job => ['crew' => n, 'law' => n]. */
function big_job_sides(array $jobs): array
{
    global $db;
    $out = array_fill_keys(array_map('intval', $jobs), ['crew' => 0, 'law' => 0]);
    foreach ($out ? $db->all('SELECT `job`, `side`, COUNT(*) AS `n` FROM `v4_big_sides` WHERE `job` IN (' . implode(', ', array_keys($out)) . ') GROUP BY `job`, `side`') : [] as $r) {
        $out[(int)$r['job']][$r['side']] = (int)$r['n'];
    }
    return $out;
}

/** The night itself. $dice: [who buys them off, how it goes], 1 to 100 each; for tests. In a transaction. */
function big_job_end(int $id, ?array $dice = null): void
{
    global $db;
    $j = $db->row("SELECT * FROM `v4_big_jobs` WHERE `id` = ? AND `state` = 'plan' FOR UPDATE", [$id]);
    if ($j === null) {
        return;
    }
    $dice ??= [random_int(1, 100), random_int(1, 100)];
    [$city, $by, $target, $till] = [(int)$j['city'], (int)$j['gang'], (int)$j['target'], $j['kind'] === 'till'];
    $f = $till ? big_firm($target) : null;
    $cover = $till ? $db->row('SELECT * FROM `v4_big_covers` WHERE `firm` = ? FOR UPDATE', [$target]) : null;
    $paid = (int)($cover['gang'] ?? 0);
    $who = fn (int $id): ?array => $db->row('SELECT `u`.`userid`, `u`.`username`, `u`.`level` FROM `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` WHERE `u`.`userid` = ? AND `u`.`gang` = ? AND `u`.`user_level` = 0 AND `r`.`state` = 1 AND `u`.`hospital` = 0 AND `u`.`jail` = 0 FOR UPDATE', [$id, $by]);
    $owner = (int)($f['owner'] ?? 0);
    $lead = ((int)$j['leader'] === $owner ? null : $who((int)$j['leader'])) ?? $who((int)(big_leader($by, $owner)['userid'] ?? 0));          // putting one of them in hospital stops nothing: somebody else has the ladder
    $g = big_gangs(...array_values(array_unique(array_filter([$by, $till ? $paid : $target]))));
    [$us, $them] = [(string)$j['gang_name'], (string)$j['name']];
    if (!isset($g[$by]) || ($till ? $f === null : !isset($g[$target])) || $lead === null) {
        big_job_close($j, 'off', 0);
        big_flow($city, 'off', ['gang', $by, $us], [$till ? 'firm' : 'gang', $target, $them], 0, 0, "Nothing came of the business at {$them}. Somebody did not turn up, and it was the one with the keys.");
        return;
    }
    if (string_job_off($id, $till ? $target : 0, [$by, $till ? $paid : $target]) || uw_job_off($id, $by, $till ? $target : 0, [$by, $till ? $paid : $target])) {
        big_job_close($j, 'off', 0, true);               // one that was asked for from above, or that a gang planned for weeks, costs no player anything: Strings.php, UnderworldAims.php
        big_flow($city, 'off', ['gang', $by, $us], [$till ? 'firm' : 'gang', $target, $them], 0, 0, "{$us} thought better of the business at {$them}.");
        return;
    }
    // somebody at the company has heard, and would rather pay
    $sum = $till ? (int)(firm_gross($f) * MCC_BIG_BUY_OFF[1] / 100) : 0;
    if ($till && $paid !== $by && $dice[0] <= MCC_BIG_BUY_OFF[0] && $f['till'] - big_floor($f) >= $sum) {
        $f['till'] -= $sum;
        firm_book($target, ['running' => $sum]);
        firm_note($target, ['Somebody was paid to be elsewhere last night, and was.']);
        firm_save($f);
        big_vault_in($g[$by], $sum, 'cover');
        big_job_close($j, 'off', $sum);
        big_flow($city, 'peace', ['firm', $target, $them], ['gang', $by, $us], $sum, 45, "{$them} paid {$us} " . money_formatter($sum) . ' to be somewhere else for the night.');
        if (isset($g[$paid])) {
            big_shame($g[$paid], $by, $city, "{$them} has been paying two lots of people, and " . big_name($g[$paid]['gangNAME']) . ' found out which came second.');
            $db->exec('UPDATE `v4_big_covers` SET `rate` = LEAST(?, `rate` + 1), `fear` = LEAST(100, `fear` + 20) WHERE `firm` = ?', [MCC_BIG_RATE[1], $target]);
        }
        return;
    }
    $odds = big_job_odds($j, ...big_job_air($j, $paid, true), covered: $paid, sides: big_job_sides([$id])[$id])['odds'];
    $over = $till ? $f['till'] - big_floor($f) : big_spare($g[$target]);
    $part = random_int(...($till ? MCC_BIG_TILL_PART : MCC_BIG_VAULT_PART));
    $take = min(max(0, intdiv(max(0, $over) * $part, 100)), $till ? MCC_BIG_TILL * firm_gross($f) : MCC_BIG_VAULT);
    if ($dice[1] > $odds) {
        $minutes = random_int(...MCC_BIG_CELL);
        if (!resident_held((int)$lead['userid'])) {      // not out of the hands of a player who is fighting them
            resident_jailed((int)$lead['userid'], $minutes, $till ? 'Found in the storeroom of ' . $them : 'Found in somebody else\'s vault');
        }
        big_respect($by, -2);
        big_job_close($j, 'lost', 0);
        big_flow($city, 'failed', [$till ? 'firm' : 'gang', $target, $them], ['gang', $by, $us], 0, 20, "{$us} went to rob {$them} and were expected.");
        resident_news('robbery', (int)$lead['userid'], "was caught with one leg through a window at {$them}. {$us} say they have never met", $city, 2, 0, $by);
        big_note($till ? 'firm' : 'gang', 'robbery', "{$us} tried to rob {$them} and failed.", ['city' => $city, 'who' => (int)$lead['userid'], 'gang' => $by, $till ? 'firm' : 'other' => $till ? $target : 0]);
        big_clout((int)$lead['userid'], -MCC_BIG_CLOUT);
        return;
    }
    if ($take < 1) {
        big_job_close($j, 'won', 0);
        big_flow($city, 'robbed', [$till ? 'firm' : 'gang', $target, $them], ['gang', $by, $us], 0, 0, "{$us} got into {$them} without a sound and found a sandwich.");
        return;
    }
    if ($till) {
        $f['till'] -= $take;
        firm_book($target, ['losses' => $take]);
        firm_note($target, ['The till was emptied in the night. $' . number_format($take) . ' is gone. Nobody\'s wages were in it.']);
        firm_save($f);
    } else {
        vault_why('robbed');
        if (!vault_take($target, $take)) {
            throw new RuntimeException('a vault without what was counted in it');
        }
        gang_log($target, e("Somebody has been in the vault. {$us} are buying the drinks. ") . money_formatter($take) . ' is gone, and none of it was a player\'s.');
        big_respect($target, -3);
    }
    big_vault_in($g[$by], $take, 'robbery');
    big_respect($by, 3);
    big_job_close($j, 'won', $take);
    big_flow($city, 'robbed', [$till ? 'firm' : 'gang', $target, $them], ['gang', $by, $us], $take, 80, "{$us} emptied the " . ($till ? 'till' : 'vault') . " of {$them}: " . money_formatter($take) . '.');
    resident_news('robbery', (int)$lead['userid'], "led {$us} through the back of {$them} and out with " . money_formatter($take), $city, 3, 0, $by);
    big_note($till ? 'firm' : 'gang', 'robbery', "{$us} robbed {$them} of " . money_formatter($take) . '.', ['city' => $city, 'weight' => 2, 'who' => (int)$lead['userid'], 'gang' => $by, $till ? 'firm' : 'other' => $till ? $target : 0, 'amount' => $take]);
    big_clout((int)$lead['userid'], MCC_BIG_CLOUT);
    if (!$till) {
        big_shame($g[$target], $by, $city, "{$them} have sworn to be even with {$us}. Several of them wrote it down.");
    } elseif ($paid > 0 && $paid !== $by && isset($g[$paid])) {
        big_shame($g[$paid], $by, $city, big_name($g[$paid]['gangNAME']) . " were paid to see that nothing happened to {$them}. Something happened to {$them}.");
        if ($dice[1] % 2 === 0 && (int)$db->value('SELECT COUNT(*) FROM `v4_big_covers` WHERE `gang` = ?', [$by], 0) < big_round((int)$g[$by]['members'])) {
            big_cover_put($f, $g[$by], (int)$cover['rate'], 60);
            big_flow($city, 'moved', ['gang', $by, $us], ['firm', $target, $them], 0, 60, "{$them} pays {$us} from now on. They seem to be the ones who know how to get in.");
        }
    }
    big_price($till ? $f['owner'] : (int)$g[$target]['gangPRESIDENT'], (int)$lead['userid'], (int)$lead['level'], $city);
}

function big_job_close(array $job, string $state, int $took, bool $back = false): void
{
    global $db;
    $db->exec('UPDATE `v4_big_jobs` SET `state` = ?, `took` = ?, `ended` = ? WHERE `id` = ?', [$state, $took, time(), (int)$job['id']]);
    big_sides_close((int)$job['id'], $back);
    if ((int)$job['id'] % 20 === 0) {
        $old = time() - MCC_BIG_KEEP * 86400;
        $db->exec("DELETE FROM `v4_big_jobs` WHERE `at` < ? AND `state` <> 'plan' LIMIT 500", [$old]);
        $db->exec("DELETE FROM `v4_big_contracts` WHERE `at` < ? AND `state` <> 'open' LIMIT 500", [$old]);
        $db->exec("DELETE FROM `v4_big_sides` WHERE `day` < ? AND `state` <> 'in' LIMIT 500", [date('Y-m-d', $old)]);
    }
}

/** A gang of theirs has lost face to another: it has a little less respect, and means to have a war with that one over it, and with nobody else. $g: its row, locked. */
function big_shame(array $g, int $to, int $city, string $text): void
{
    global $db;
    $id = (int)$g['gangID'];
    $db->exec('INSERT INTO `v4_big_grudges` (`gang`, `against`, `due`) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `against` = VALUES(`against`), `due` = VALUES(`due`)', [$id, $to, time() + random_int(7200, 43200)]);
    big_respect($id, -1);
    big_flow($city, 'shame', ['gang', $to, big_name($db->value('SELECT `gangNAME` FROM `gangs` WHERE `gangID` = ?', [$to]))], ['gang', $id, big_name($g['gangNAME'])], 0, 35, $text);
}

/** One gang with a grudge starts its war, or thinks better of it: by every rule of an ordinary war between two gangs of residents. Whether there was one whose time had come. */
function big_grudge_step(): bool
{
    global $db;
    $x = $db->row('SELECT `gang`, `against` FROM `v4_big_grudges` WHERE `due` <= ? ORDER BY `due` LIMIT 1', [time()]);
    if ($x === null) {
        return false;
    }
    big_grudge((int)$x['gang'], (int)$x['against']);
    return true;
}

/** Whether there is a war. */
function big_grudge(int $gang, int $against): bool
{
    global $db;
    $db->exec('DELETE FROM `v4_big_grudges` WHERE `gang` = ?', [$gang]);
    $both = $db->all('SELECT `g`.`gangID`, `g`.`gangPRESIDENT`, `g`.`gangRESPECT`, `u`.`user_level` FROM `gangs` AS `g` INNER JOIN `v4_resident_gangs` AS `x` ON `x`.`gang` = `g`.`gangID` INNER JOIN `users` AS `u` ON `u`.`userid` = `g`.`gangPRESIDENT` WHERE `g`.`gangID` IN (?, ?)
        AND NOT EXISTS (SELECT 1 FROM `gangwars` AS `w` WHERE `w`.`warDECLARER` = `g`.`gangID` OR `w`.`warDECLARED` = `g`.`gangID`)', [$gang, $against]);
    $both = array_column($both, null, 'gangID');
    if (count($both) !== 2 || (int)$both[$gang]['user_level'] !== 0 || min(array_column($both, 'gangRESPECT')) < MCC_RESIDENT_WAR_FIT || resident_wars() >= resident_wars_most() || gang_close_gangs($gang) || !pact_free($gang, $against)) {
        return false;
    }
    try {
        $did = gang_declare($gang, (int)$both[$gang]['gangPRESIDENT'], $against, 0)['ok'];
    } catch (Throwable $e) {
        error_log('Residents: big money: a grudge: ' . $e->getMessage());
        return false;
    }
    if ($did) {
        unset($GLOBALS['mcc_resident_fighting']);
        big_note('gang', 'war', resident_gang_says($gang) . ' went to war with ' . resident_gang_says($against) . ', over a robbery', ['weight' => 2, 'who' => (int)$both[$gang]['gangPRESIDENT'], 'gang' => $gang, 'other' => $against]);
    }
    $did && $db->exec('UPDATE `v4_resident_gangs` SET `feud` = GREATEST(`feud`, ?) WHERE `gang` = ?', [time() + MCC_RESIDENT_FEUD[0], $gang]);      // that was their war for now
    return $did;
}

/** Whoever was robbed puts a price on the head of whoever led it, if there is room among the residents' prices. By every rule of the board, out of their own pocket. */
function big_price(int $placer, int $target, int $level, int $city): bool
{
    global $db;
    if ($placer <= 0 || $level < MCC_RESIDENT_PRICE_LEVEL || (int)$db->value("SELECT COUNT(*) FROM `v3_bounties` AS `b` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `b`.`placer` WHERE `b`.`status` = 'open'") >= MCC_RESIDENT_PRICES
        || $db->value("SELECT 1 FROM `v3_bounties` AS `b` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `b`.`placer` WHERE `b`.`status` = 'open' AND (`b`.`target` = ? OR `b`.`placer` = ?) LIMIT 1", [$target, $placer]) !== null) {
        return false;
    }
    $u = $db->row('SELECT `u`.* FROM `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` WHERE `u`.`userid` = ? AND `u`.`user_level` = 0 AND `r`.`state` = 1', [$placer]);
    $amount = resident_price_amount($level);
    if ($u === null || (int)$u['money'] < $amount + bounty_fee($amount)) {
        return false;
    }
    return resident_as($u, function () use ($db, $placer, $target, $amount, $city): bool {
        if (bounty_place($placer, $target, $amount) !== null) {
            return false;
        }
        $db->exec("UPDATE `v3_bounties` SET `ends` = ? WHERE `placer` = ? AND `status` = 'open'", [time() + MCC_RESIDENT_PRICE_DAYS * 86400, $placer]);
        resident_book('prices', -bounty_fee($amount));
        resident_news('price', $placer, 'has put ' . money_formatter($amount) . ' on the head of whoever led it, and knows the name', $city, 2, $target);
        return true;
    });
}
