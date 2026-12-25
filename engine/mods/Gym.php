<?php
declare(strict_types=1);

/**
 * The gyms. One energy is one session; each adds a little to a stat, more when will is high, and wears will down.
 * Training in jail counts for half, and is the same whatever you have joined outside.
 *
 * Everybody starts in the cellar, which adds nothing. Seven more gyms make a ladder, and three rooms beside it are for one kind of
 * fighter each. A gym is joined once, for good: so much training (the counter 'gym'), usually one other thing, and a fee.
 * What a gym adds is by stat, so the best one depends on what is being trained. It is added to the player's other gym
 * bonuses before the ceiling in Bonus.php is laid on the sum, so nobody can train faster than somebody at that ceiling
 * always could. tools/dev/gyms_sim.php says when each one opens and what they are worth against no gyms at all.
 */
const MCC_GYM_STATS = [                    // the value the form sends => the column, the kit, one session, several, and the words for it
    'Strength' => ['strength', 'Weights', 'set', 'sets', 'You load the bar and lift.'],
    'Agility' => ['agility', 'Treadmill', 'mile', 'miles', 'You run until the belt squeals.'],
    'Guard' => ['guard', 'Heavy bag', 'round', 'rounds', 'You take the bag&#039;s side for once.'],
    'Labour' => ['labour', 'Crates', 'crate', 'crates', 'You shift crates nobody asked about.'],
];
const MCC_GYM_WILL_COST = [1, 3];          // will lost by each session, between these
/**
 * Every gym. adds: percent on strength, agility, guard, labour. train: sessions ever. fee: once. ask: another counter, and how far.
 * members: how many gyms you must have joined. lead: [stat, percent] of strength, agility and guard together that must be in that one.
 * The first eight are the ladder, in order; those with a lead are the rooms. says: what the keeper has for a new face, one they know, and a regular.
 */
const MCC_GYMS = [
    'cellar' => ['name' => 'The Cellar', 'at' => 'Under the fishmonger', 'keeper' => 'Old Pask', 'adds' => [0, 0, 0, 0], 'train' => 0, 'fee' => 0,
        'line' => 'One bulb, two paint tins on a pole, ice on the pipe. It is free.',
        'says' => ['Mind the ice. Mind the other ice.', 'Still here? I will find you a dry corner. There is not one.', 'You could go anywhere now. Leave the bulb as you found it.']],
    'boiler' => ['name' => 'The Boiler House', 'at' => 'Behind the laundry', 'keeper' => 'Whelk', 'adds' => [1, 0, 0, 2], 'train' => 250, 'fee' => 3500,
        'line' => 'You shovel, they get hot water, and everybody calls it training.',
        'says' => ['There is the coal. There is where it goes.', 'You have stopped holding it like a spoon.', 'The whole street washes in your work. Nobody will ever thank you.']],
    'church' => ['name' => 'St Osyth&#039;s Hall', 'at' => 'Behind the church', 'keeper' => 'the verger', 'adds' => [0, 2, 1, 0], 'train' => 900, 'fee' => 25000, 'ask' => ['missions', 10],
        'line' => 'Skipping ropes, stacked chairs, a clock that is wrong. Out by six for choir.',
        'says' => ['Soft shoes on the parquet, please.', 'The choir has asked who thumps. I said the pipes.', 'I have put your name on a chair. It is a chair for sitting on.']],
    'dockers' => ['name' => 'Dockers&#039; Hall', 'at' => 'At the end of the quay', 'keeper' => 'Bo Halloran', 'adds' => [2, 0, 1, 4], 'train' => 2500, 'fee' => 70000, 'ask' => ['travel', 5],
        'line' => 'Everything in here weighs what it says on the side. Bring gloves.',
        'says' => ['If it has a ship&#039;s name on it, put it back after.', 'They bet on how many you will carry. I am up.', 'Two of the crews have asked for you by name. I said you were busy being strong.']],
    'canvas' => ['name' => 'The Canvas Rooms', 'at' => 'Over the snooker hall', 'keeper' => 'Mags Orlo', 'adds' => [1, 2, 4, 1], 'train' => 5500, 'fee' => 160000, 'ask' => ['fights_won', 25],
        'line' => 'A proper ring under a proper lamp. Here you learn to be hit properly.',
        'says' => ['Hands up. Higher. That was the lesson.', 'You are getting hit less, or they are getting bored.', 'The new ones ask me who you are. I tell them to go and find out.']],
    'baths' => ['name' => 'The Old Baths', 'at' => 'Drained in the spring', 'keeper' => 'the attendant', 'adds' => [1, 4, 2, 1], 'train' => 10000, 'fee' => 350000, 'ask' => ['streak', 7],
        'line' => 'No water. You run the bottom of the pool, uphill, from the deep end.',
        'says' => ['No running at the side. Running in the pool is allowed.', 'You were six lengths up before I had found my whistle.', 'I have stopped blowing the whistle. It was only slowing you down.']],
    'chain' => ['name' => 'The Chainworks', 'at' => 'Across the canal', 'keeper' => 'Ida Kranz', 'adds' => [5, 1, 2, 3], 'train' => 18000, 'fee' => 800000, 'ask' => ['crafted', 10],
        'line' => 'They made anchor chain here. Nobody ever came to take the last of it away.',
        'says' => ['One link is forty pounds. Start with one link.', 'That is nine links. The crane used to do nine.', 'I sold the crane.']],
    'ormolu' => ['name' => 'The Ormolu', 'at' => 'A brass door with no number', 'keeper' => 'the porter', 'adds' => [5, 5, 5, 5], 'train' => 32000, 'fee' => 2000000, 'members' => 5,
        'line' => 'A private hall. Warm towels, waxed oak, a view. Nobody grunts.',
        'says' => ['Good evening. We had heard you might come.', 'Your usual bench. A member was on it. They have been spoken to.', 'The committee would like to hang your portrait. Something with the chin down.']],
    'press' => ['name' => 'The Press Shop', 'at' => 'Down the side of the Chainworks', 'keeper' => 'Dunstan', 'adds' => [7, -3, 0, 0], 'train' => 6000, 'fee' => 250000, 'lead' => ['strength', 50],
        'line' => 'It stamped out car doors. Now it comes down and you argue with it.',
        'says' => ['It goes down. You go up. That is the whole of it.', 'It has started to slow down when it sees you.', 'We had to put a new motor in it. That was you.']],
    'roof' => ['name' => 'The Roof Run', 'at' => 'Up the fire ladder', 'keeper' => 'Swift Lena', 'adds' => [0, 7, -3, 0], 'train' => 6000, 'fee' => 250000, 'lead' => ['agility', 50],
        'line' => 'Eleven roofs, ten gaps, one washing line at neck height.',
        'says' => ['Do not look at the gap. The gap knows.', 'You are leaving the slates where they are now. Good.', 'I timed you. Then I had the watch looked at.']],
    'blind' => ['name' => 'The Blind Wall', 'at' => 'A yard with no windows', 'keeper' => 'Mr Tolliver', 'adds' => [-3, 0, 7, 0], 'train' => 6000, 'fee' => 250000, 'lead' => ['guard', 50],
        'line' => 'You stand against the bricks. People throw things. You stay there.',
        'says' => ['Back to the wall. No, all of your back.', 'The wall has asked if you are all right. The wall is impressed.', 'There is a shape of you in the bricks. We tell people it is subsidence.']],
];
const MCC_GYM_KNOWN = [0 => 'New face', 300 => 'Known here', 2000 => 'A regular'];       // sessions done in one gym => what you are there
const MCC_GYM_ASKS = [                     // the other things a gym may ask: what the count is of, and where to see to it
    'missions' => ['missions done', 'missions.php'], 'travel' => ['trips to another city', 'monorail.php'], 'fights_won' => ['fights won', 'battletent.php'],
    'streak' => ['daily rewards in a row', 'daily.php'], 'crafted' => ['things made in the workshop', 'craft.php'],
];

/** What one session is worth, on average, at a level of will. */
function gym_expected(int $will, int $times = 1, int $bonus = 0, bool $jail = false): float
{
    $sum = 0.0;
    for ($i = 0; $i < $times; $i++) {
        $sum += 2 * ($will + 20) / 150;
        $will = max(0, $will - 2);
    }
    return $sum * (100 + $bonus) / 100 / ($jail ? 2 : 1);
}

/** Train. Returns the gain, or null (and nothing changes) without the energy. $stat is a column from MCC_GYM_STATS. */
function gym_train(int $userid, string $stat, int $times): ?float
{
    global $db;
    if (!in_array($stat, array_column(MCC_GYM_STATS, 0), true) || $times < 1) {
        throw new InvalidArgumentException('Not a stat, or no sessions.');
    }
    $gain = $db->transaction(function () use ($db, $userid, $stat, $times): ?float {
        $me = $db->row('SELECT `will`, `jail` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        if ($me === null || !bar_spend($userid, 'energy', $times)) {
            return null;
        }
        $will = family_will($userid, (int)$me['will']);     // an heir's grand house counts for no more than their level
        $worn = 0;
        $gain = 0.0;
        for ($i = 0; $i < $times; $i++) {
            $gain += random_int(1, 3) / random_int(800, 1000) * random_int(800, 1000) * ((max(0, $will - $worn) + 20) / 150);
            $worn += random_int(...MCC_GYM_WILL_COST);
        }
        $gym = $me['jail'] > 0 ? '' : gym_here($userid);
        $gain = $gain * (100 + gym_percent(bonus_percent($userid, 'gym_gain'), gym_adds($gym, $stat))) / 100 / ($me['jail'] > 0 ? 2 : 1);
        if ($gym !== '') {
            $db->run('INSERT INTO `v4_gym_members` (`userid`, `gym`, `joined`, `here`, `sessions`) VALUES (?, ?, ?, 1, ?) ON DUPLICATE KEY UPDATE `sessions` = `sessions` + VALUES(`sessions`)', [$userid, $gym, time(), $times]);
        }
        $db->exec("UPDATE `userstats` SET `{$stat}` = `{$stat}` + ? WHERE `userid` = ?", [$gain, $userid]);
        $db->exec('UPDATE `users` SET `will` = GREATEST(`will` - ?, 0) WHERE `userid` = ?', [$worn, $userid]);
        gym_week_add($userid, $times, $gain, time());        // the diary (GymBook.php)
        return $gain;
    });
    if ($gain !== null) {
        progress_add($userid, 'gym', $times);
    }
    return $gain;
}

// ---- which gym

/** What a gym adds to one stat, in percent. Nothing in jail (''). */
function gym_adds(string $gym, string $stat): int
{
    return (MCC_GYMS[$gym]['adds'] ?? [0, 0, 0, 0])[(int)array_search($stat, array_column(MCC_GYM_STATS, 0), true)];
}

/** The gym and everything else together: under the same ceiling, and over the same floor, as everything else alone. */
function gym_percent(int $bonus, int $adds): int
{
    return max(MCC_BONUS_FLOOR, min(MCC_BONUS_KINDS['gym_gain'], $bonus + $adds));
}

/** Where a player trains. Until they join somewhere, the cellar. */
function gym_here(int $userid): string
{
    global $db;
    $g = (string)$db->value('SELECT `gym` FROM `v4_gym_members` WHERE `userid` = ? AND `here` = 1 ORDER BY `joined` DESC LIMIT 1', [$userid], 'cellar');
    return isset(MCC_GYMS[$g]) ? $g : 'cellar';
}

/** The gyms a player has: ['here' => 'boiler', 'mine' => ['cellar' => sessions done there, ...]]. The cellar is everybody's. */
function gym_mine(int $userid): array
{
    global $db;
    $out = ['here' => 'cellar', 'mine' => ['cellar' => 0]];
    foreach ($db->all('SELECT `gym`, `here`, `sessions` FROM `v4_gym_members` WHERE `userid` = ? ORDER BY `joined`', [$userid]) as $r) {
        if (isset(MCC_GYMS[$r['gym']])) {
            $out['mine'][$r['gym']] = (int)$r['sessions'];
            $out['here'] = (int)$r['here'] === 1 ? $r['gym'] : $out['here'];
        }
    }
    return $out;
}

/** The first rung of the ladder a player does not have, or null at the top. */
function gym_next(array $mine): ?string
{
    foreach (MCC_GYMS as $key => $g) {
        if (!isset($g['lead']) && !isset($mine[$key])) {
            return $key;
        }
    }
    return null;
}

/**
 * What a gym wants before it lets somebody in: [[words, have, need, '' or '$' or '%', page to see to it], ...], the fee last.
 * $done is progress_all() or the 'done' of gym_card(), $me a row with money, strength, agility and guard, $joined how many gyms they have.
 */
function gym_wants(string $gym, array $done, array $me, int $joined): array
{
    $g = MCC_GYMS[$gym];
    $out = [['sessions of training', (int)($done['gym'] ?? 0), $g['train'], '', '']];
    if (isset($g['ask'])) {
        [$stat, $need] = $g['ask'];
        $out[] = [MCC_GYM_ASKS[$stat][0], (int)($done[$stat] ?? 0), $need, '', MCC_GYM_ASKS[$stat][1]];
    }
    if (isset($g['members'])) {
        $out[] = ['gyms joined, the cellar too', $joined, $g['members'], '', ''];
    }
    if (isset($g['lead'])) {
        $all = (float)$me['strength'] + (float)$me['agility'] + (float)$me['guard'];
        $out[] = ["of your strength, agility and guard in {$g['lead'][0]}", $all > 0 ? (int)floor((float)$me[$g['lead'][0]] / $all * 100 + 1e-6) : 0, $g['lead'][1], '%', ''];
    }
    $out[] = ['to join, once', (int)$me['money'], $g['fee'], '$', ''];
    return $out;
}

/** Whether everything asked is there. */
function gym_open(array $wants): bool
{
    foreach ($wants as [, $have, $need]) {
        if ($have < $need) {
            return false;
        }
    }
    return true;
}

/** Join: checked and paid with the player's row locked, once. They train there from now on. Null when in, or why not. $known: somebody of the city's own, who is only asked for the training and the fee. */
function gym_join(int $userid, string $gym, bool $known = false): ?string
{
    global $db;
    if (!isset(MCC_GYMS[$gym])) {
        return 'There is no such gym.';
    }
    $why = 'That did not go through.';
    $ok = $db->attempt(function () use ($db, $userid, $gym, $known, &$why): bool {
        $me = $db->row('SELECT `u`.`money`, `u`.`jail`, `u`.`hospital`, `s`.`strength`, `s`.`agility`, `s`.`guard` FROM `users` AS `u` INNER JOIN `userstats` AS `s` ON `s`.`userid` = `u`.`userid` WHERE `u`.`userid` = ? FOR UPDATE', [$userid]);
        $mine = gym_mine($userid)['mine'];
        if ($me === null || (int)$me['jail'] > 0 || (int)$me['hospital'] > 0) {
            $why = 'Not from where you are.';
            return false;
        }
        if (isset($mine[$gym])) {
            $why = 'You have joined it already.';
            return false;
        }
        $wants = gym_wants($gym, progress_all($userid), $me, count($mine));
        foreach ($known ? [$wants[0], end($wants)] : $wants as [$what, $have, $need, $unit]) {
            if ($have < $need) {
                $why = $unit === '$' ? 'It is ' . money_formatter($need) . ' to join, and you do not have it on you.' : 'They want ' . number_format($need) . "{$unit} {$what}. You have " . number_format($have) . "{$unit}.";
                return false;
            }
        }
        if (!trade_money($userid, -MCC_GYMS[$gym]['fee'], 'joined ' . html_entity_decode(MCC_GYMS[$gym]['name'], ENT_QUOTES))) {
            $why = 'It is ' . money_formatter(MCC_GYMS[$gym]['fee']) . ' to join, and you do not have it on you.';
            return false;
        }
        $db->exec('UPDATE `v4_gym_members` SET `here` = 0 WHERE `userid` = ?', [$userid]);
        $db->run('INSERT INTO `v4_gym_members` (`userid`, `gym`, `joined`, `here`) VALUES (?, ?, ?, 1)', [$userid, $gym, time()]);
        return true;
    });
    if ($ok && !$known && $gym === 'ormolu') {
        wire_post('level', $userid, 'has been let into the Ormolu. The porter took their coat');
    }
    return $ok ? null : $why;
}

/** Go and train somewhere else you have joined. False if you have not. */
function gym_move(int $userid, string $gym): bool
{
    global $db;
    return isset(MCC_GYMS[$gym]) && $db->transaction(function () use ($db, $userid, $gym): bool {
        $db->value('SELECT 1 FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        if (!isset(gym_mine($userid)['mine'][$gym])) {
            return false;
        }
        $db->exec('UPDATE `v4_gym_members` SET `here` = 0 WHERE `userid` = ? AND `gym` <> ?', [$userid, $gym]);
        $db->run('INSERT INTO `v4_gym_members` (`userid`, `gym`, `joined`, `here`) VALUES (?, ?, ?, 1) ON DUPLICATE KEY UPDATE `here` = 1', [$userid, $gym, time()]);
        return true;
    });
}

/** A resident on the way to train: now and then they join the next gym, if the fee is small change to them, and they go where that stat does best. */
function gym_resident(int $userid, string $stat, ?bool $look = null): void
{
    global $db;
    $has = gym_mine($userid);
    $next = gym_next($has['mine']);
    if ($next !== null && ($look ?? random_int(1, 8) === 1) && (int)$db->value('SELECT `money` FROM `users` WHERE `userid` = ?', [$userid], 0) >= 3 * MCC_GYMS[$next]['fee'] && gym_join($userid, $next, true) === null) {
        $has = ['here' => $next, 'mine' => $has['mine'] + [$next => 0]];
    }
    $best = $has['here'];
    foreach (array_keys($has['mine']) as $g) {
        $best = gym_adds($g, $stat) > gym_adds($best, $stat) ? $g : $best;
    }
    if ($best !== $has['here']) {
        gym_move($userid, $best);
    }
}

/** What somebody with this many sessions behind them is to a gym: [0 to 2, in words]. */
function gym_known(int $sessions): array
{
    $n = -1;
    $is = '';
    foreach (MCC_GYM_KNOWN as $from => $word) {
        if ($sessions >= $from) {
            $n++;
            $is = $word;
        }
    }
    return [$n, $is];
}

/** All the gym page needs to know of a player, in one query: as gym_mine(), with 'done' (the counters a gym may ask about), 'kept' (energy saved, as wind_kept()) and 'diary' (GymBook.php). */
function gym_card(int $userid): array
{
    global $db;
    $asks = ['gym', ...array_keys(MCC_GYM_ASKS)];
    $r = $db->row("SELECT (SELECT GROUP_CONCAT(`gym`, ':', `here`, ':', `sessions` ORDER BY `joined`) FROM `v4_gym_members` WHERE `userid` = ?) AS `gyms`,
                          (SELECT GROUP_CONCAT(`stat`, ':', `amount`) FROM `v3_progress` WHERE `userid` = ? AND `stat` IN (" . implode(',', array_fill(0, count($asks), '?')) . ")) AS `done`,
                          (SELECT `kept` FROM `v4_second_wind` WHERE `userid` = ?) AS `kept`,
                          " . MCC_GYM_DIARY_SQL, [$userid, $userid, ...$asks, $userid, $userid, gym_week(time()) - MCC_GYM_DIARY, $userid]);
    $out = ['here' => 'cellar', 'mine' => ['cellar' => 0], 'done' => array_fill_keys($asks, 0), 'kept' => (int)floor((float)$r['kept']), 'diary' => gym_diary((string)$r['weeks'], (string)$r['best'])];
    foreach (array_filter(explode(',', (string)$r['gyms'])) as $one) {
        [$gym, $here, $n] = explode(':', $one);
        if (isset(MCC_GYMS[$gym])) {
            $out['mine'][$gym] = (int)$n;
            $out['here'] = $here === '1' ? $gym : $out['here'];
        }
    }
    foreach (array_filter(explode(',', (string)$r['done'])) as $one) {
        [$stat, $n] = explode(':', $one);
        $out['done'][$stat] = (int)$n;
    }
    return $out;
}

/** The players who have done the most in one gym: rows with userid, username, sessions, and heads, how many train there who have been in the city this week. The names come ready for plate_name(). */
function gym_board(string $gym): array
{
    global $db;
    $rows = $db->all("SELECT `m`.`userid`, `u`.`username`, `m`.`sessions`, `c`.`value` AS `colour`, `p`.`value` AS `plate`,
                             (SELECT COUNT(*) FROM `v4_gym_members` AS `h` INNER JOIN `users` AS `w` ON `w`.`userid` = `h`.`userid` WHERE `h`.`here` = 1 AND `h`.`gym` = ? AND `w`.`laston` > ? AND `w`.`user_level` <> 0" . cast_not_sql('`w`.`userid`') . ") AS `heads`
                      FROM `v4_gym_members` AS `m` INNER JOIN `users` AS `u` ON `u`.`userid` = `m`.`userid` LEFT JOIN `v3_perks` AS `c` ON `c`.`userid` = `m`.`userid` AND `c`.`perk` = 'name_colour'
                      LEFT JOIN `v3_perks` AS `p` ON `p`.`userid` = `m`.`userid` AND `p`.`perk` = 'plate' WHERE `m`.`gym` = ? AND `m`.`sessions` > 0 AND `u`.`user_level` <> 0" . cast_not_sql() . " ORDER BY `m`.`sessions` DESC, `m`.`userid` LIMIT 3", [$gym, time() - 7 * 86400, $gym]);
    foreach ($rows as $r) {                // what people_prime() would have asked for
        $GLOBALS['mcc_people'][(int)$r['userid']] = in_array($r['colour'], MCC_PERK_COLOURS, true) ? $r['colour'] : '';
        $GLOBALS['mcc_plates'][(int)$r['userid']] = isset(MCC_PLATES[$r['plate'] ?? '']) ? $r['plate'] : '';
    }
    return $rows;
}

/** The player's place in the city for each stat, counted as get_rank() does, in one query. */
function gym_ranks(int $userid): array
{
    global $db;
    $sums = [];
    foreach (array_column(MCC_GYM_STATS, 0) as $s) {
        $sums[] = "COALESCE(SUM(`s`.`{$s}` > `me`.`{$s}`), 0) + 1 AS `{$s}`";
    }
    return array_map('intval', $db->row('SELECT ' . implode(', ', $sums) . ' FROM `userstats` AS `me` LEFT JOIN (`userstats` AS `s` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` AND `u`.`user_level` != 0' . cast_not_sql() . ')
                                         ON `s`.`userid` != `me`.`userid` WHERE `me`.`userid` = ?', [$userid]) ?? array_fill_keys(array_column(MCC_GYM_STATS, 0), 1));
}

/** A stat as a person would write it: 10, 11.62, 1,284. */
function stat_text(float $n): string
{
    return $n >= 1000 ? number_format(floor($n)) : rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.');
}
