<?php
declare(strict_types=1);

/**
 * LMCodes: what a player can do about a fire, a hard winter or a hole with gold in it (disaster.php). The thing itself is in Acts.php.
 *
 * A TURN is a share of the energy bar, MCC_ACT_TURNS of them a day over everything that is on, and only for somebody who stands in the city with nothing wrong with them. Which jobs there are
 * goes by the stage (MCC_ACTS). What each does is real: somebody is found, something is carried, somebody stands in a doorway, a block is nearer to being a block.
 *
 * WHAT IT PAYS is act_pay() out of the relief fund, and the fund is what the Hall, the neighbours and other people have put in it. When there is not that much in it the turn counts all the same
 * and pays nothing, and the page says so before the button is pressed. Six turns come to a few percent of a day: people are paid for turning up, and not enough to wish for a fire.
 * Digging pays by luck, a little under a day's turn on average, out of the same fund.
 *
 * LOOTING is the other thing. It takes from the till of a company with nobody but residents in it, a small part of what is over what the wages need, and the chance of a cell is written on the
 * button: it goes up with every turn anybody has stood guard, and with every turn of it that somebody has done that day. It earns no medal and no good word, and heat like any other crime.
 *
 * Locks: the act, the block, the company, then the people by number, as in Acts.php. What a turn is told as is in engine/acts/words.php under work_*.
 */
const MCC_ACT_TURNS = 6;                   // a day, over all of them
const MCC_ACT_TIRED = 8;                   // percent of the energy bar, for each
const MCC_ACT_CARRY = 3;                   // points off what is short, for a load
const MCC_ACT_BUILD = 2;                   // turns of work on a block, for one of a player's
/** Digging: up to this roll of a hundred => [percent of act_pay(), from and to]. 74 percent of it on average. */
const MCC_ACT_DIG = [35 => [0, 0], 80 => [30, 120], 100 => [140, 260]];
const MCC_ACT_POCKET = [120, 250];           // percent of act_pay() there is in a pocketful, if the till has it
const MCC_ACT_LOOT_PART = 3;               // percent of what a till holds over its wages, and never more
const MCC_ACT_LOOT_LEAST = 25;             // dollars. For less than that nobody climbs through a window
const MCC_ACT_LOOT_HEAT = 6;
const MCC_ACT_LOOT_CELL = 12;              // minutes, and one more for every four levels
const MCC_ACT_RISK = [15, 45, 25, 12, 90]; // of a hundred: to begin with, what the watch can add, how many turns of watch add half of that, for each turn of looting that day, and the most
/** job => name, icon, verb (on the button), does (what it is for), done (said when engine/acts/words.php has no line for it). */
const MCC_ACT_JOBS = [
    'rescue' => ['name' => 'Look for people', 'icon' => 'heart', 'verb' => 'Go and look', 'does' => 'Somebody who is hurt is seen to sooner, or somebody sleeping in a school gets a bed.', 'done' => 'You looked, and called, and looked again.'],
    'haul' => ['name' => 'Carry things', 'icon' => 'crate', 'verb' => 'Take a load', 'does' => 'Whatever is short is a little less short.', 'done' => 'You carried it from where it was to where it was wanted.'],
    'guard' => ['name' => 'Stand guard', 'icon' => 'shield', 'verb' => 'Take a corner', 'does' => 'The more people stand about, the less goes missing.', 'done' => 'You stood where you could be seen, which is most of the job.'],
    'build' => ['name' => 'Put it back', 'icon' => 'hammer', 'verb' => 'Pick up a hammer', 'does' => 'Two turns of work on one block.', 'done' => 'You held one end of a beam for as long as it took.'],
    'dig' => ['name' => 'Dig', 'icon' => 'pick', 'verb' => 'Dig', 'does' => 'Mostly mud. Now and then, not.', 'done' => 'You dug until it got dark.'],
    'loot' => ['name' => 'Help yourself', 'icon' => 'mask', 'verb' => 'Through the window', 'does' => 'A till that nobody is standing next to.', 'done' => 'You were in and out before anybody looked round.'],
];
const MCC_ACT_FOUND_TOLD = [10, 25, 50, 100, 250];
const MCC_ACT_CARRIED_TOLD = [25, 100, 250, 500];

/* ---- the sums ---- */

/** What the relief pays somebody of this level for a turn: at most, and with what is in the $fund no more than a twentieth of it, or a newcomer's wage. One big name does not take the soup money. */
function act_pay(int $level, ?int $fund = null): int
{
    $level = max(1, min(100, $level));
    $pay = (int)(round((120 + 12 * $level + 1.1 * $level * $level) / 5) * 5);
    return $fund === null ? $pay : min($pay, max(act_pay(5), 5 * intdiv($fund, 100)));
}

function act_tires(int $maxenergy): int
{
    return max(1, (int)ceil($maxenergy * MCC_ACT_TIRED / 100));
}

/** The chance in a hundred of being caught at it: $looted is how many turns of it they have done today. */
function act_risk(array $a, int $looted): int
{
    [$from, $watch, $half, $each, $most] = MCC_ACT_RISK;
    return min($most, $from + (int)round($watch * $a['watch'] / ($a['watch'] + $half)) + $each * $looted);
}

/** What digging comes to, for a roll of 1 to 100 and another. */
function act_dug(int $pay, int $roll, int $fine): int
{
    foreach (MCC_ACT_DIG as $upto => [$from, $to]) {
        if ($roll <= $upto) {
            return intdiv($pay * ($from + intdiv(($to - $from) * $fine, 100)), 100);
        }
    }
    return 0;
}

/** The turns somebody has done today, over everything that is on: job => n. */
function act_turns_today(int $userid, ?int $now = null): array
{
    global $db;
    return array_map('intval', array_column($db->all('SELECT `job`, SUM(`n`) AS `n` FROM `v4_act_hands` WHERE `userid` = ? AND `day` = ? GROUP BY `job`', [$userid, date('Y-m-d', $now ?? time())]), 'n', 'job'));
}

/** What somebody has done in one of them: ['turns' => honest ones, 'paid' => dollars for those, 'jobs' => [job => ['n', 'paid']]]. */
function act_mine(int $act, int $userid): array
{
    global $db;
    $out = ['turns' => 0, 'paid' => 0, 'jobs' => []];
    foreach ($db->all('SELECT `job`, SUM(`n`) AS `n`, SUM(`paid`) AS `paid` FROM `v4_act_hands` WHERE `act` = ? AND `userid` = ? GROUP BY `job`', [$act, $userid]) as $r) {
        $out['jobs'][$r['job']] = ['n' => (int)$r['n'], 'paid' => (int)$r['paid']];
        if ($r['job'] !== 'loot') {
            $out['turns'] += (int)$r['n'];
            $out['paid'] += (int)$r['paid'];
        }
    }
    return $out;
}

/** The players who have done most in one of them, as $me may read it: ['userid', 'username', 'n'], the most first. Looting is not on the list, nor is anybody who is not to be named or found: who did a turn was in that city. */
function act_hands_most(int $act, int $me, int $most = 8): array
{
    global $db;
    return $db->all("SELECT `h`.`userid`, `u`.`username`, SUM(`h`.`n`) AS `n` FROM `v4_act_hands` AS `h` INNER JOIN `users` AS `u` ON `u`.`userid` = `h`.`userid` WHERE `h`.`act` = ? AND `h`.`job` <> 'loot'
        AND (`u`.`userid` = {$me} OR (" . real_shown_sql('u', $me) . ' AND NOT ' . seek_unseen_sql('u', time()) . ' AND NOT ' . seek_away_sql('u', time()) . "))
        GROUP BY `h`.`userid`, `u`.`username` ORDER BY `n` DESC, `h`.`userid` LIMIT " . max(1, $most), [$act]);
}

/** What people say to somebody who has done so many turns in one of them. */
function act_thanks(int $turns): string
{
    return match (true) {
        $turns >= 40 => 'Children are told to be more like you. They do not like you for it.', $turns >= 24 => 'There is a mug in the school kitchen with your name on it, spelt nearly right.',
        $turns >= 12 => 'People move up on the bench when you come in, and nobody asks whether you take sugar.', $turns >= 5 => 'They know your face by now, and somebody has lent you a better pair of gloves.', default => 'Somebody has asked what you are called, and written it on the back of a form.',
    };
}

/** Whether a block is boarded up rather than mended: there is a storm coming and nothing is broken yet. */
function act_boards(array $a): bool
{
    return $a['kind'] === 'storm' && $a['stage'] === 'warning';
}

/** The blocks a player can work on, the worst first: cell => row. $blocks is act_blocks(). */
function act_wants_work(array $a, array $blocks): array
{
    $open = array_filter($blocks, fn (array $b): bool => act_boards($a) || ((int)$b['harm'] > 0 && (int)$b['fire'] !== 1));
    uasort($open, fn (array $x, array $y): int => [$y['harm'], $x['cell']] <=> [$x['harm'], $y['cell']]);
    return $open;
}

/** The jobs there are now, in the order of the stage. One with nothing to be done in it is left out. */
function act_jobs(array $a, array $blocks): array
{
    $jobs = $a['ended'] > 0 ? [] : (MCC_ACTS[$a['kind']]['stages'][$a['stage']][2] ?? []);
    return array_values(array_filter($jobs, fn (string $j): bool => $j !== 'build' || act_wants_work($a, $blocks) !== []));
}

/** Where looting is to be had: the blocks that are the worse for it, or every one where nothing is broken but there is a crowd. cell => name. */
function act_unlit(array $a, array $blocks): array
{
    if (!MCC_ACTS[$a['kind']]['harm']) {
        return array_map(fn (array $c): string => (string)$c['name'], act_cells($a['city']));
    }
    $dark = array_filter($blocks, fn (array $b): bool => (int)$b['harm'] >= 10 && (int)$b['fire'] !== 1);
    uasort($dark, fn (array $x, array $y): int => [$y['harm'], $x['cell']] <=> [$x['harm'], $y['cell']]);
    return array_map(fn (array $b): string => (string)$b['name'], $dark);
}

/* ---- who and what a turn is about, looked up before anything is held ---- */

/** Somebody who is hurt or has no bed of their own, those in hospital first: ['userid', 'state', 'cell'], or null. */
function act_lost(int $act): ?array
{
    global $db;
    foreach ([3, 1] as $state) {
        $some = $db->all('SELECT `userid`, `state`, `cell` FROM `v4_act_folk` WHERE `act` = ? AND `state` = ? ORDER BY `next`, `userid` LIMIT 8', [$act, $state]);
        if ($some) {
            return array_map('intval', $some[array_rand($some)]);
        }
    }
    return null;
}

/** Up to three companies in a block, by number, that somebody could go through the window of. Whether they may is asked again when they are held. */
function act_tills(array $a, int $cell): array
{
    global $db;
    $there = array_filter(array_map('intval', array_column($db->all("SELECT `id` FROM `v4_firms` WHERE `npc` = 1 AND `state` = 'open' AND `city` = ? AND `till` > 0", [$a['city']]), 'id')), fn (int $f): bool => act_cell_firm($a['city'], $f) === $cell);
    shuffle($there);
    $there = array_slice($there, 0, 3);
    sort($there);
    return $there;
}

/* ---- a turn ---- */

/**
 * One turn at a job. $cell: the block, for those who build or loot. $done: how many turns the page said they had done today, so that a form sent twice counts once. $risk: the chance of a cell the
 * page said, for those who loot: if it has got worse by more than a few points since, they are told instead. ['ok', 'tone', 'title', 'text', 'gains'], as play_outcome() likes them; text is HTML.
 */
function act_work(int $userid, int $act, string $job, int $cell, int $done, int $risk = 100): array
{
    global $db;
    $no = fn (string $why, string $title = 'Not now'): array => ['ok' => false, 'tone' => 'info', 'title' => $title, 'text' => e($why), 'gains' => []];
    $now = time();
    $a = act_get($act);
    if (!isset(MCC_ACT_JOBS[$job]) || $a === null) {
        return $no('Nobody knows of any such work.');
    }
    $folk = $job === 'rescue' ? act_lost($act) : null;
    $tills = $job === 'loot' && isset(act_unlit($a, act_blocks($act))[$cell]) ? act_tills($a, $cell) : [];
    if ($job === 'loot' && !$tills) {
        return $no('There is nothing there worth a broken window. Try another street.', 'Slim pickings');
    }
    $did = [];
    try {
        $db->transaction(function () use ($userid, $act, $job, $cell, $done, $risk, $now, $folk, $tills, &$did): void {
            $did = act_turn($userid, $act, $job, $cell, $done, $risk, $now, $folk, $tills);
        });
    } catch (DomainException $why) {
        return $no($why->getMessage());
    }
    act_turn_told($userid, $did, $now);
    return act_turn_said($did);
}

/** The turn itself, in its transaction. What came of it, for act_turn_told() and act_turn_said(). */
function act_turn(int $userid, int $act, string $job, int $cell, int $done, int $risk, int $now, ?array $folk, array $tills): array
{
    global $db;
    $a = act_get($act, true);
    if ($a === null || $a['ended'] > 0 || $now >= $a['ends']) {
        act_no('That is over. People have gone home, or gone to have a look at what home is now.');
    }
    if (!in_array($job, MCC_ACTS[$a['kind']]['stages'][$a['stage']][2] ?? [], true)) {
        act_no('Things have moved on, and there is no call for that any more.');
    }
    $block = null;
    if ($job === 'build') {
        $db->value('SELECT 1 FROM `v4_act_blocks` WHERE `act` = ? AND `cell` = ? FOR UPDATE', [$act, $cell]);
        $block = act_wants_work($a, act_blocks($act))[$cell] ?? act_no('There is nothing left to do on that block. Somebody has even swept.');
    }
    [$firm, $take] = $job === 'loot' ? act_till_free($tills, $userid) : [[], 0];
    [$me, $them] = act_turn_people($userid, $folk);
    act_turn_may($a, $me, $now);
    $today = act_turns_today($userid, $now);
    if (array_sum($today) !== $done) {
        act_no('That turn is in the book already. This is how things stand now.');
    }
    if ($done >= MCC_ACT_TURNS) {
        act_no('You have done your ' . MCC_ACT_TURNS . ' for today. Somebody takes the shovel out of your hands and tells you to go to bed.');
    }
    $cost = act_tires((int)$me['maxenergy']);
    if (!bar_spend($userid, 'energy', $cost)) {
        act_no("A turn takes {$cost} energy, and you have not got it. Sit down before you are one of the people who need finding.");
    }
    $out = ['a' => $a, 'job' => $job, 'cell' => $cell, 'block' => (string)($block['name'] ?? ''), 'level' => (int)$me['level'], 'cost' => $cost, 'pay' => 0, 'line' => "work_{$job}", 'with' => [], 'tell' => [], 'jail' => 0, 'seed' => "{$act}/{$userid}/{$now}"];
    if ($job === 'loot') {
        $out = act_turn_loot($out, $userid, $firm, $take, act_risk($a, $today['loot'] ?? 0), $risk);
    } else {
        $out = match ($job) {
            'rescue' => act_turn_rescue($out, $folk, $them),
            'haul' => act_turn_haul($out),
            'guard' => act_turn_guard($out),
            'build' => act_turn_build($out, $block),
            'dig' => $out,
        };
        $out = act_turn_paid($out, $userid);
    }
    $db->run('INSERT INTO `v4_act_hands` (`act`, `userid`, `day`, `job`, `n`, `paid`) VALUES (?, ?, ?, ?, 1, ?) ON DUPLICATE KEY UPDATE `n` = `n` + 1, `paid` = `paid` + VALUES(`paid`)', [$act, $userid, date('Y-m-d', $now), $job, $out['pay']]);
    return $out;
}

/** The player, and whoever is to be helped, locked by number: [row, row or null]. */
function act_turn_people(int $userid, ?array $folk): array
{
    global $db;
    $ids = array_unique([$userid, (int)($folk['userid'] ?? $userid)]);
    sort($ids);
    $rows = array_column($db->all('SELECT `userid`, `username`, `user_level`, `level`, `location`, `energy`, `maxenergy`, `jail`, `hospital` FROM `users` WHERE `userid` IN (' . implode(', ', $ids) . ') ORDER BY `userid` FOR UPDATE'), null, 'userid');
    $them = $folk === null ? null : ($rows[$folk['userid']] ?? null);
    return [$rows[$userid] ?? act_no('Nobody has heard of you.'), $them !== null && (int)$them['user_level'] === 0 ? $them : null];
}

/** Whether they are there, and on their feet. */
function act_turn_may(array $a, array $me, int $now): void
{
    global $db;
    if ((int)$me['hospital'] > 0) {
        act_no('You are in hospital. They have enough people to look for.');
    }
    if ((int)$me['jail'] > 0) {
        act_no('You are in a cell, and it is one of the few places in the city where nothing is being asked of anybody.');
    }
    $away = $db->row('SELECT (SELECT 1 FROM `v3_travel` WHERE `userid` = ?) AS `road`, (SELECT `there` FROM `v4_islands` WHERE `userid` = ?) AS `isle`', [$me['userid'], $me['userid']]);
    if ((int)$me['location'] !== $a['city'] || $away['road'] !== null || island_is_there((int)$away['isle'], $now)) {
        act_no('You would have to be in ' . city_name($a['city']) . ' for that. It cannot be done by letter.');
    }
}

/** Somebody hurt is seen to, and has half as long to lie there; somebody without a bed gets one. When nobody is missing, it is a turn all the same. */
function act_turn_rescue(array $out, ?array $folk, ?array $them): array
{
    global $db;
    $a = $out['a'];
    if ($folk === null || $them === null || $db->exec('UPDATE `v4_act_folk` SET `state` = 4, `next` = 0 WHERE `act` = ? AND `userid` = ? AND `state` = ?', [$a['id'], $folk['userid'], $folk['state']]) !== 1) {
        // in a heatwave or a hard winter nobody is under anything: people are carried in, and there is always one more
        $in = in_array($a['kind'], ['heat', 'cold'], true);
        $out['line'] = $in ? 'work_rescue_in' : 'work_rescue_none';
        return $in ? act_turn_found($out) : $out;
    }
    if ($folk['state'] === 3) {
        $db->exec('UPDATE `users` SET `hospital` = FLOOR(`hospital` / 2) WHERE `userid` = ? AND `user_level` = 0', [$folk['userid']]);
    }
    $out['line'] = $folk['state'] === 3 ? 'work_rescue_hurt' : 'work_rescue_home';
    $out['with'] = ['name' => big_name((string)$them['username'])];
    $out['block'] = (string)(act_cells($a['city'])[$folk['cell']]['name'] ?? 'the next street');
    return act_turn_found($out);
}

function act_turn_found(array $out): array
{
    act_count($out['a']['id'], 'found', 1);
    $n = $out['a']['found'] + 1;                         // the row is held, so nobody else has counted meanwhile
    in_array($n, MCC_ACT_FOUND_TOLD, true) && $out['tell'][] = ['work_tell_found', ['n' => $n]];
    return $out;
}

/** What they carry: water by the bucket while a block burns, what is short if anything is, and otherwise chairs. */
function act_turn_haul(array $out): array
{
    global $db;
    $a = $out['a'];
    $short = MCC_ACTS[$a['kind']]['short'];
    $a['short'] > 0 && act_count($a['id'], 'short', -MCC_ACT_CARRY);
    act_count($a['id'], 'carried', 1);
    $n = $a['carried'] + 1;
    in_array($n, MCC_ACT_CARRIED_TOLD, true) && $out['tell'][] = ['work_tell_carried', ['n' => $n, 'short' => $short ?: 'things']];
    $burns = $a['kind'] === 'fire' && $db->value('SELECT 1 FROM `v4_act_blocks` WHERE `act` = ? AND `fire` = 1 LIMIT 1', [$a['id']]) !== null;
    $out['line'] = $burns ? 'work_haul_fire' : ($short === '' ? 'work_haul_plain' : 'work_haul');
    $out['with'] = ['short' => $short];
    return $out;
}

function act_turn_guard(array $out): array
{
    act_count($out['a']['id'], 'watch', 1);
    return $out;
}

/** Two turns of work on a block, or boards over its windows before there is anything to mend. */
function act_turn_build(array $out, array $block): array
{
    $a = $out['a'];
    if (act_boards($a)) {
        $out['line'] = 'work_board';                     // act_storm_boards() counts the turns themselves when the wind comes
        return $out;
    }
    act_rebuild($a, $out['cell'], MCC_ACT_BUILD);
    if ((int)$block['need'] - (int)$block['done'] <= MCC_ACT_BUILD) {
        $out['line'] = 'work_build_last';
        $out['tell'][] = ['work_tell_block', ['block' => $out['block']]];
    }
    return $out;
}

/** What the relief pays for it, or for digging what the ground does. Nothing, when the fund has not got it: the turn is written down. */
function act_turn_paid(array $out, int $userid): array
{
    $pay = $full = act_pay($out['level'], $out['a']['fund']);
    if ($out['job'] === 'dig') {
        $pay = act_dug($pay, random_int(1, 100), random_int(0, 100));
        $out['line'] = $pay === 0 ? 'work_dig_none' : ($pay > $full * 1.3 ? 'work_dig_much' : 'work_dig_some');
        if ($pay === 0) {
            return $out;
        }
    }
    if ($out['a']['fund'] >= $pay && act_fund($out['a']['id'], -$pay, 'pay', MCC_ACT_JOBS[$out['job']]['name'], $userid) && wallet_give($userid, 'money', $pay)) {
        $out['pay'] = $pay;
    } else {
        $out['owed'] = $pay;
    }
    return $out;
}

/** The first of these companies that has nobody but residents in it and something over what its wages need, and the most a pocket holds of that: [firm, dollars]. It is held from here on. */
function act_till_free(array $tills, int $userid): array
{
    foreach ($tills as $id) {
        $f = big_firm($id);
        if ($f === null || $f['owner'] === $userid || !string_firm_free($id, true)) {
            continue;
        }
        $over = intdiv(max(0, $f['till'] - big_floor($f)) * MCC_ACT_LOOT_PART, 100);
        if ($over >= MCC_ACT_LOOT_LEAST) {
            return [$f, $over];
        }
    }
    act_no('Every till on that block is empty, or bolted, or has somebody sitting on it. You are out again before it is worth calling it a crime.');
}

/** Through the window. Whoever is caught has nothing and goes to a cell. */
function act_turn_loot(array $out, int $userid, array $firm, int $most, int $odds, int $said): array
{
    if ($odds > $said + 5) {
        act_no("There are more people about than there were when you looked. It is {$odds} in 100 now that you are caught. Think about it.");
    }
    $out['with'] = ['firm' => big_name((string)$firm['name'])];
    if (random_int(1, 100) <= $odds) {
        $out['line'] = 'work_loot_caught';
        $out['jail'] = law_jail($userid, MCC_ACT_LOOT_CELL + intdiv($out['level'], 4), 'Found on the wrong side of a shop window');
        return $out;
    }
    $out['pay'] = min($most, intdiv(act_pay($out['level']) * random_int(...MCC_ACT_POCKET), 100));
    $firm['till'] -= $out['pay'];
    firm_book($firm['id'], ['losses' => $out['pay']]);
    firm_note($firm['id'], ['Somebody came in through the window while everybody was looking the other way. $' . number_format($out['pay']) . ' is gone. Nobody\'s wages were in it.']);
    firm_save($firm);
    if (!wallet_give($userid, 'money', $out['pay'])) {
        throw new RuntimeException('a pocket that money does not go into');
    }
    return $out;
}

/** What the rest of the game hears of it, when nothing is held any more. */
function act_turn_told(int $userid, array $did, int $now): void
{
    $a = $did['a'];
    if ($did['job'] === 'loot') {
        if ($did['jail'] > 0) {
            law_arrest($userid, heat_facts($userid)['level'], 'were found on the wrong side of a shop window');
            heat_cool($userid, MCC_HEAT_JAIL);
        } else {
            heat_add($userid, MCC_ACT_LOOT_HEAT, 'helped yourself while ' . city_name($a['city']) . ' was looking the other way');
        }
        return;
    }
    progress_add($userid, 'relief');
    hall_favour($userid, $a['city'], 'site', $now);
    foreach ($did['tell'] as [$key, $with]) {
        act_tell($a, act_line($key, $did['seed'], $with + ['city' => city_name($a['city'])]));
    }
}

/** The card for the page. */
function act_turn_said(array $did): array
{
    $caught = $did['jail'] > 0;
    $loot = $did['job'] === 'loot';
    $line = act_line($did['line'], $did['seed'], $did['with'] + ['city' => city_name($did['a']['city']), 'block' => $did['block']]) ?: ($caught ? 'A hand on your collar, and a voice asking whether you work here.' : MCC_ACT_JOBS[$did['job']]['done']);
    $title = match (true) {
        $caught => 'Caught', $loot => 'In and out', $did['line'] === 'work_build_last' => ucfirst(e($did['block'])) . ' is right again',
        $did['job'] === 'dig' => ['work_dig_none' => 'Mud', 'work_dig_some' => 'A pinch of it', 'work_dig_much' => 'There it is'][$did['line']], str_starts_with($did['line'], 'work_rescue_h') => 'Found: ' . e($did['with']['name']), default => 'A turn done',
    };
    $more = isset($did['owed']) ? ' <b>They wrote it down.</b> There is not enough in the relief fund to pay you, and nobody pretended that there was.' : '';
    return ['ok' => true, 'tone' => $caught ? 'lose' : ($did['line'] === 'work_dig_much' || $did['line'] === 'work_build_last' ? 'jackpot' : ($did['line'] === 'work_dig_none' ? 'info' : 'win')),
        'title' => $title, 'text' => e($line) . $more, 'gains' => ['money' => $did['pay'], 'energy' => -$did['cost'], 'jail' => $did['jail']]];
}

/* ---- on the home page ---- */

/** One line on the way to somewhere else: what is on where they are, or else the first there is elsewhere. No query: it is all in a setting (acts_known()). */
function act_home(array $ir): string
{
    $on = acts_known();
    if (!$on) {
        return '';
    }
    $here = (int)$ir['location'];
    $city = isset($on[$here]) ? $here : (int)array_key_first($on);
    $kind = MCC_ACTS[$on[$city]['kind']] ?? null;
    $left = (int)$on[$city]['ends'] - time();
    if ($kind === null || $left <= 0) {
        return '';
    }
    $stage = $kind['stages'][$on[$city]['stage']][0] ?? '';
    $more = count($on) - 1;
    return "<section class='hap" . ($city === $here ? ' on' : '') . "' aria-label='What has come over a city'><div class='hap-next'>" . ui_icon($kind['icon'], 20) . '<p><b>' . $kind['name'] . ' in ' . e(city_name($city)) . '</b> <small>' . ($stage !== '' ? "{$stage}. " : '')
        . "<a href='disaster.php" . ($city === $here ? '' : "?city={$city}") . "'>" . ($city === $here ? 'See what you can do' : 'It is not here. See how bad it is') . '</a>' . ($more > 0 ? ', and ' . ($more === 1 ? 'one other city' : "{$more} other cities") : '') . ".</small></p><p class='hap-clock'></p></div></section>";
}
