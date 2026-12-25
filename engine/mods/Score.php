<?php
declare(strict_types=1);

/**
 * LMCodes: the big scores: nine legendary jobs, each a place with a blueprint, and days of getting ready for one night.
 *
 *   1. THE PLAN. A player takes a job on, alone or open to the city or their gang (four at the most, hired specialists
 *      included). The blueprint starts almost empty. Looking the place over at dawn, by day, at dusk and at night each
 *      fills in a different part of it. Up to MCC_SCORE_PREPS things can be got ready: each can be done by doing something
 *      in another part of the game (score_prep), or paid for and waited for. Then everybody is given orders.
 *   2. THE NIGHT. engine/mods/ScoreNight.php. It stops whenever something happens to somebody, and asks that person. If
 *      they are not there, after MCC_SCORE_WAIT anybody in the crew can have their standing orders carried out, and after
 *      MCC_SCORE_WAIT_ALL can choose for them. So a night can be played over days, or in ten minutes.
 *   3. GETTING AWAY. If the bells went, whoever drives is chased (engine/mods/Chase.php), and how it ends decides how much
 *      is still in the car.
 *   4. THE COUNT. The leader says how each specialist is treated. They remember it, player by player: their price, their
 *      skill, whether they come at all, and whether they talk to the police.
 *   5. AFTERWARDS. Cash is cash. Pieces are hot: the fence pays more for each day they are left to cool, or they go on the
 *      wall at home. The famous thing in each place is not for sale. Some choices come back days later (score_tick).
 *
 * MONEY. One score in MCC_SCORE_REST. The whole haul of a place, for one player, is MCC_SCORE_PAY times what a steady
 * player of its level makes in a day by tools/dev/economy.php (score_day). `php tools/dev/score_odds.php` plays each
 * place hundreds of times and prints what a player is left with, after the specialists' cuts and before what they spent
 * getting ready. Those are simulated; how well real players choose is a guess.
 *
 * Every change takes the score's row first and then the players', and the page sends the beat or the number of the
 * question it was looking at, so a thing pressed twice, or by two people, happens once.
 */
const MCC_SCORE_PAY = 1.2;                           // the whole haul for one player, in days of ordinary income
const MCC_SCORE_MORE = 0.6;                          // and this much again for each player more
const MCC_SCORE_REST = 518400;                       // six days from the start of one night to the next
const MCC_SCORE_CREW = 4;
const MCC_SCORE_PREPS = 5;                           // of the eight, for one job
const MCC_SCORE_ERRAND = 14400;                      // seconds until something paid for arrives
const MCC_SCORE_WAIT = 900;                          // seconds a question waits for its own player before their standing orders can be used...
const MCC_SCORE_WAIT_ALL = 21600;                    // ...and before anybody in the crew can choose
const MCC_SCORE_STALE = ['plan' => 1814400, 'night' => 172800, 'away' => 86400, 'count' => 86400];      // left alone this long, it settles itself
const MCC_SCORE_LOOK = 10;                           // percent of the energy bar to look a place over
const MCC_SCORE_INSIDE_CUT = 4;                      // percent for whoever is on the inside
const MCC_SCORE_TREAT = ['more' => [125, 3, 'A quarter more'], 'fair' => [100, 1, 'What was agreed'], 'short' => [50, -4, 'Half of it']];       // percent of their cut, what they think of you after
const MCC_SCORE_CELL = 604800;                       // how long a specialist who is caught sits there, unless you pay
const MCC_SCORE_LOSE = ['clean' => 0, 'scrape' => 25, 'caught' => 60, 'slow' => 15];                    // percent of the bags lost on the way home, by how the chase went
const MCC_SCORE_FENCE = [45, 11];                    // percent of what a piece is worth on the first day, and more for each day it cools
const MCC_SCORE_WALL = 12;                           // pieces on the wall, besides the trophies

/** Harder ways to do a place again: name, what it means. Each pays 15% more. */
const MCC_SCORE_RULES = ['blind' => ['Unseen', 'You may not look the place over first.'], 'clean' => ['No hands', 'Nobody is to be put down. Put one down and it does not count.'],
    'short' => ['Summer night', 'A third less night to do it in.'], 'double' => ['Expected', 'One more guard, and they are nervous before you start.']];
const MCC_SCORE_GRADES = [1 => 'Blown', 2 => 'By a whisker', 3 => 'Loud', 4 => 'Clean', 5 => 'Never there'];

/** What looking the place over shows at each part of the day: a first look, and a good one. */
const MCC_SCORE_LOOKS = ['dawn' => ['Dawn', 'The back of the house, and where the deliveries go in', 'The hatches, and every lock'], 'day' => ['Day', 'The rooms the public sees', 'The cameras, and what is worth taking there'],
    'dusk' => ['Dusk', 'The rooms the staff keep to themselves', 'Who is on tonight, and what the staff rooms hold'], 'night' => ['Night', 'Half of the rounds the guards walk', 'All of them']];

/**
 * What can be got ready: name, icon, what it does, percent of the haul it costs to buy, and how to do it yourself:
 * a counter from engine/Progress.php, how many, where, and what you are doing it for.
 */
const MCC_SCORE_PREP = [
    'van' => ['A car', 'car', 'Holds more than your pockets do, and somebody can wait at the wheel.', 3.0, null, 'One from your own lock-up. It will come home a little worse. If they chase you, this is what you are in.'],
    'uniform' => ['Uniforms', 'user', 'The front door opens, talking works better, and cameras in the public rooms do not look twice.', 2.5, ['encounters', 4, 'streets.php', 'Walk the streets on washing day'], 'Four encounters on the streets. Somebody will have left their line out.'],
    'key' => ['A copied key', 'key', 'Every ordinary lock in the place opens without a sound.', 3.0, ['crimes', 6, 'criminal.php', 'Get the porter\'s key out of his coat, and back in it'], 'Six crimes that come off. The sixth coat is his.'],
    'insider' => ['Somebody inside', 'eye', 'The back door is on the latch, and for the first hours the cameras see nothing. Wants paying after.', 1.5, null, 'Somebody on your phone has a cousin there. It costs you some of their trust.'],
    'rope' => ['Ropes', 'plane', 'You can go in, and out, by the roof.', 1.5, ['gym', 12, 'gym.php', 'Climb the rope at the gym until you can do it in the dark'], 'Twelve sessions at the gym, all of them on the rope. They let you keep it.'],
    'cutters' => ['Bolt cutters', 'gear', 'You can go in, and out, by the low way.', 1.5, ['fights_won', 1, 'userlist.php', 'The man who has a pair does not lend'], 'Win one fight. He does not lend, but he does bet.'],
    'drill' => ['A drill', 'hammer', 'Vaults go twice as fast, and steel doors open. It is not quiet.', 3.0, ['cars_stolen', 1, 'motors.php', 'The motor for it comes out of a car'], 'Take one car. The motor for it is under the bonnet.'],
    'barrel' => ['A barrel for the watch', 'barrel', 'One of the guards will sleep all night.', 1.5, ['barrels', 1, 'still.php', 'Sell a barrel, and keep a jug back'], 'Sell a barrel from your still, and send the last jug round with your compliments.'],
];

// ---- the sums

/** What a steady player of a level makes in a day, from tools/dev/economy.php. */
function score_day(int $level): float
{
    $t = [1 => 5100, 5 => 14000, 10 => 31000, 15 => 57000, 20 => 87000, 25 => 120000, 30 => 170000, 40 => 346000, 50 => 660000, 60 => 1058000];
    $from = 1;
    foreach ($t as $l => $v) {
        if ($level <= $l) {
            return $l === $from ? (float)$v : $t[$from] + ($v - $t[$from]) * ($level - $from) / ($l - $from);
        }
        $from = $l;
    }
    return 1058000.0;
}

/** The whole haul of a place, by how many players are in on it. */
function score_stake(string $job, int $players = 1): int
{
    return (int)round(score_day(score_place($job)['level']) * MCC_SCORE_PAY * (1 + MCC_SCORE_MORE * ($players - 1)) / 100) * 100;
}

function score_prep_price(string $job, string $prep): int
{
    return max(50, (int)round(score_stake($job) * MCC_SCORE_PREP[$prep][3] / 100 / 10) * 10);
}

/** What the player's own figures are worth on a job: points for locks, nerve, hands and feet, as for heists. */
function score_points(array $stats, int $level): array
{
    $par = max(10, (int)round(0.19 * $level ** 3.2));
    return array_map(fn (array $s): int => heist_skill((float)($stats[$s[0]] ?? 0), $par), array_values(MCC_SCORE_SKILLS));
}

/** What a specialist brings, and wants, given what they think of the player. */
function score_terms(string $who, int $regard): array
{
    $p = score_people()[$who];
    $by = $regard >= 5 ? 2 : ($regard <= -3 ? -3 : 0);
    return ['points' => array_map(fn (int $n): int => $n + $by, $p['points']), 'cut' => max(4, $p['cut'] - max(-4, min(3, intdiv($regard, 3)))), 'comes' => $regard > -7];
}

/** What of a place has been seen: ['rooms', 'loot' => rooms, 'ways', 'cams' => bool, 'guards' => numbers, 'staff' => bool, 'locks' => bool]. */
function score_known(string $job, array $looks): array
{
    $p = score_place($job);
    $at = fn (string $when): int => (int)($looks[$when] ?? 0);
    $by = ['p' => 'day', 's' => 'dusk', 'b' => 'dawn'];
    $rooms = [$p['ways']['front']['room'], $p['vault']['room']];
    $loot = [$p['vault']['room']];
    foreach ($p['rooms'] as $r => $x) {
        $l = $x['seen'] === 'v' ? 2 : $at($by[$x['seen']]);
        $rooms = $l >= 1 ? [...$rooms, $r] : $rooms;
        $loot = $l >= 2 ? [...$loot, $r] : $loot;
    }
    $g = count($p['guards']);
    return ['rooms' => array_values(array_unique($rooms)), 'loot' => $loot, 'ways' => ['front', 'back', ...($at('dawn') >= 2 ? ['roof', 'low'] : [])], 'cams' => $at('day') >= 2,
        'guards' => $at('night') === 0 ? [] : range(0, $at('night') >= 2 ? $g - 1 : (int)ceil($g / 2) - 1), 'staff' => $at('dusk') >= 2, 'locks' => $at('dawn') >= 2];
}

/** Today's price for a piece: percent of what it is worth. */
function score_fence_rate(array $piece, int $heat, ?int $now = null): int
{
    $days = intdiv(($now ?? time()) - (int)$piece['got'], 86400);
    return max(20, min(100, MCC_SCORE_FENCE[0] + MCC_SCORE_FENCE[1] * $days) + ($piece['sort'] === score_wanted($now) ? 12 : 0) - 3 * $heat);
}

/** What the fence has a buyer for today. */
function score_wanted(?int $now = null): string
{
    return ['stone', 'picture', 'paper', 'metal', 'curio'][crc32('fence' . date('Y-m-d', $now ?? time())) % 5];
}

// ---- reading

function score_me(int $userid): array
{
    global $db;
    return array_map('intval', $db->row('SELECT `score`, `report`, `free_at` FROM `v4_score_players` WHERE `userid` = ?', [$userid]) ?? ['score' => 0, 'report' => 0, 'free_at' => 0]);
}

/** A score with its crew, or null. $lock holds its row until the transaction ends. 'crew' is slot => member; a specialist has userid 0. */
function score_load(int $id, bool $lock = false): ?array
{
    global $db;
    $s = $id > 0 ? $db->row('SELECT * FROM `v4_scores` WHERE `id` = ?' . ($lock ? ' FOR UPDATE' : ''), [$id]) : null;
    if ($s === null || !in_array($s['job'], MCC_SCORE_JOBS, true)) {
        return null;
    }
    foreach (['id', 'leader', 'city', 'gang', 'wary', 'lose', 'driver', 'chase', 'rev', 'created', 'touched', 'ended'] as $k) {
        $s[$k] = (int)$s[$k];
    }
    foreach (['looks', 'prep', 'night', 'result'] as $k) {
        $s[$k] = json_decode((string)$s[$k], true) ?: [];
    }
    $s['crew'] = [];
    $level = score_place($s['job'])['level'];
    foreach ($db->all('SELECT `c`.*, `u`.`username`, `u`.`jail`, `u`.`hospital`, `u`.`level`, `u`.`location`, `t`.`strength`, `t`.`agility`, `t`.`labour`, `t`.`IQ`, `p`.`regard`
                       FROM `v4_score_crew` AS `c` LEFT JOIN `users` AS `u` ON `u`.`userid` = `c`.`userid` LEFT JOIN `userstats` AS `t` ON `t`.`userid` = `c`.`userid`
                       LEFT JOIN `v4_score_people` AS `p` ON `p`.`userid` = ? AND `p`.`who` = `c`.`who` WHERE `c`.`score` = ? ORDER BY `c`.`slot`', [$s['leader'], $id]) as $m) {
        foreach (['slot', 'userid', 'joined', 'jail', 'hospital', 'level', 'location', 'regard'] as $k) {
            $m[$k] = (int)$m[$k];
        }
        $m['plan'] = json_decode($m['plan'], true) ?: [];
        if ($m['userid'] > 0) {
            $m += ['name' => (string)($m['username'] ?? 'Somebody'), 'points' => score_points($m, $level), 'cut' => 0, 'quirk' => ''];
        } else {
            $t = score_terms($m['who'], $m['regard']);
            $m += ['name' => score_people()[$m['who']]['name'], 'points' => $t['points'], 'cut' => $t['cut'], 'quirk' => score_people()[$m['who']]['quirk']];
        }
        $s['crew'][$m['slot']] = $m;
    }
    return $s;
}

/** The players on it, the longest there first: userid => member. */
function score_players(array $s): array
{
    $out = [];
    foreach ($s['crew'] as $m) {
        if ($m['userid'] > 0) {
            $out[$m['userid']] = $m;
        }
    }
    return $out;
}

/** The things that are ready now: those done, and those paid for that have arrived. */
function score_ready(array $s, ?int $now = null): array
{
    return array_keys(array_filter($s['prep'], fn (array $p): bool => ($p['done'] ?? 0) > 0 && $p['done'] <= ($now ?? time())));
}

/** Whose question it is. */
function score_owner(array $s): int
{
    $ask = $s['night']['asks'][0] ?? null;
    $u = $ask === null || $ask['kind'] === 'bells' ? 0 : (int)$s['night']['men'][$ask['man']]['u'];
    return $u ?: $s['leader'];
}

/** What a player may do about the question: 'choose', 'standing' or ''. */
function score_may(array $s, int $userid, ?int $now = null): string
{
    $age = ($now ?? time()) - $s['touched'];
    return !isset(score_players($s)[$userid]) ? '' : (score_owner($s) === $userid || $age >= MCC_SCORE_WAIT_ALL ? 'choose' : ($age >= MCC_SCORE_WAIT ? 'standing' : ''));
}

/** Crews with a place free that this player could join. */
function score_crews(int $userid, int $city, int $gang): array
{
    global $db;
    return $db->all("SELECT `s`.`id`, `s`.`job`, `s`.`rule`, `s`.`leader`, `s`.`share`, `u`.`username`, `u`.`level`, (SELECT COUNT(*) FROM `v4_score_crew` WHERE `score` = `s`.`id`) AS `n`
                     FROM `v4_scores` AS `s` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`leader`
                     WHERE `s`.`state` = 'plan' AND `s`.`touched` > ? AND `s`.`leader` <> ? AND ((`s`.`share` = 'city' AND `s`.`city` = ?) OR (`s`.`share` = 'gang' AND `s`.`gang` = ? AND `s`.`gang` > 0))
                     HAVING `n` < ? ORDER BY `s`.`touched` DESC LIMIT 12", [time() - MCC_SCORE_STALE['plan'], $userid, $city, $gang, MCC_SCORE_CREW]);
}

/** What each specialist thinks of a player: who => ['regard', 'jobs', 'cells', 'last']. */
function score_memory(int $userid): array
{
    global $db;
    return array_column($db->all('SELECT `who`, `regard`, `jobs`, `cells`, `last` FROM `v4_score_people` WHERE `userid` = ?', [$userid]), null, 'who');
}

/** Who can be hired this week: some of them, by the calendar, and anybody who likes this player. who => ['regard', 'cells', 'comes', 'points', 'cut']. */
function score_offers(int $level, array $memory, ?int $now = null): array
{
    $now ??= time();
    $out = [];
    foreach (score_people() as $who => $p) {
        $regard = (int)($memory[$who]['regard'] ?? 0);
        if ($p['from'] <= $level && ($regard >= 4 || (int)($memory[$who]['cells'] ?? 0) > $now || crc32($who . date('o-W', $now)) % 10 < 7)) {
            $out[$who] = ['regard' => $regard, 'cells' => max(0, (int)($memory[$who]['cells'] ?? 0) - $now), 'jobs' => (int)($memory[$who]['jobs'] ?? 0), 'last' => (string)($memory[$who]['last'] ?? '')] + score_terms($who, $regard);
        }
    }
    return $out;
}

function score_sheet(int $userid): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT * FROM `v4_score_sheet` WHERE `userid` = ?', [$userid]) as $r) {
        $out[$r['job']][$r['rule']] = ['grade' => (int)$r['grade'], 'times' => (int)$r['times'], 'best' => (int)$r['best']];
    }
    return $out;
}

// ---- changing. Each of these returns null when it was done, or a plain sentence saying why not.

function score_save(int $id, array $set = []): void
{
    global $db;
    $sql = '';
    foreach ($set as $k => $v) {
        $sql .= ", `{$k}` = ?";
        $set[$k] = is_array($v) ? json_encode($v ?: (object)[]) : $v;
    }
    $db->exec("UPDATE `v4_scores` SET `rev` = `rev` + 1, `touched` = ?{$sql} WHERE `id` = ?", [time(), ...array_values($set), $id]);
}

/** Do $work on a score with its row held. $state: what it must be at. */
function score_locked(int $userid, int $id, string $state, callable $work, bool $leads = false): ?string
{
    global $db;
    $why = 'That job is no longer there.';
    $db->attempt(function () use ($userid, $id, $state, $work, $leads, &$why) {
        $s = score_load($id, true);
        $why = match (true) {
            $s === null => $why,
            $userid > 0 && !isset(score_players($s)[$userid]) => 'You are not in that crew.',
            $s['state'] !== $state => 'It has moved on since then.',
            $leads && $s['leader'] !== $userid => 'Only the one who leads decides that.',
            default => $work($s),
        };
        return $why === null;
    });
    return $why;
}

function score_claim(int $userid, int $id): bool
{
    global $db;
    $db->exec('INSERT IGNORE INTO `v4_score_players` (`userid`) VALUES (?)', [$userid]);
    return $db->exec('UPDATE `v4_score_players` SET `score` = ?, `report` = 0 WHERE `userid` = ? AND `score` = 0', [$id, $userid]) === 1;
}

/** Why this player cannot take a job on, or null. */
function score_unfit(int $userid, string $job): ?string
{
    global $db;
    $u = $db->row('SELECT `level`, `jail`, `hospital` FROM `users` WHERE `userid` = ?', [$userid]);
    if ($u === null || (int)$u['jail'] > 0 || (int)$u['hospital'] > 0) {
        return 'You are in no state to plan anything.';
    }
    $from = score_place($job)['level'];
    return (int)$u['level'] < $from ? "Nobody will talk to you about that one before level {$from}." : null;
}

function score_take_on(int $userid, string $job, string $rule, string $share): ?string
{
    global $db;
    if (!in_array($job, MCC_SCORE_JOBS, true) || ($rule !== '' && !isset(MCC_SCORE_RULES[$rule])) || !in_array($share, ['city', 'gang', 'none'], true)) {
        return 'Pick a place first.';
    }
    if (($why = score_unfit($userid, $job)) !== null) {
        return $why;
    }
    if ($rule !== '' && (int)$db->value("SELECT `grade` FROM `v4_score_sheet` WHERE `userid` = ? AND `job` = ? AND `rule` = ''", [$userid, $job], 0) < 3) {
        return 'Do it the ordinary way first.';
    }
    $u = $db->row('SELECT `location`, `gang` FROM `users` WHERE `userid` = ?', [$userid]);
    if ($share === 'gang' && (int)$u['gang'] === 0) {
        return 'You have no gang to share it with.';
    }
    $why = 'You have a job on already.';
    $db->attempt(function () use ($db, $userid, $job, $rule, $share, $u, &$why) {
        $now = time();
        $id = $db->insert('v4_scores', ['job' => $job, 'rule' => $rule, 'leader' => $userid, 'city' => (int)$u['location'], 'gang' => (int)$u['gang'], 'share' => $share, 'prep' => '{}', 'night' => '', 'result' => '', 'created' => $now, 'touched' => $now]);
        if (!score_claim($userid, $id)) {
            return false;
        }
        $db->insert('v4_score_crew', ['score' => $id, 'slot' => 1, 'userid' => $userid, 'joined' => $now]);
        $why = null;
        return true;
    });
    return $why;
}

/** The first empty place in a crew, or 0. */
function score_slot(array $s): int
{
    for ($i = 1; $i <= MCC_SCORE_CREW; $i++) {
        if (!isset($s['crew'][$i])) {
            return $i;
        }
    }
    return 0;
}

function score_join(int $userid, int $id): ?string
{
    return score_locked(0, $id, 'plan', function (array $s) use ($userid): ?string {
        global $db;
        $u = $db->row('SELECT `location`, `gang` FROM `users` WHERE `userid` = ?', [$userid]);
        $asked = in_array(crewask_state('score', $s['id'], $userid), ['asked', 'in', 'no'], true);      // by name, wherever they are
        if (!$asked && !($s['share'] === 'city' && $s['city'] === (int)$u['location']) && !($s['share'] === 'gang' && $s['gang'] > 0 && $s['gang'] === (int)$u['gang'])) {
            return 'That crew is not open to you.';
        }
        $slot = score_slot($s);
        if ($slot === 0) {
            return 'They have everybody they need.';
        }
        if (($why = score_unfit($userid, $s['job'])) !== null) {
            return $why;
        }
        if (!score_claim($userid, $s['id'])) {
            return 'You have a job on already.';
        }
        $db->insert('v4_score_crew', ['score' => $s['id'], 'slot' => $slot, 'userid' => $userid, 'joined' => time()]);
        crewask_joined('score', $s['id'], $userid);
        score_save($s['id']);
        event_add($s['leader'], e((string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$userid])) . ' is in on ' . e(score_place($s['job'])['name']) . ". <a href='score.php'>The plan</a>");
        return null;
    });
}

/** Ask somebody by name. The rules of asking are HeistCrew.php's, and so is the day's lot of requests, which heists and big scores share. */
function score_invite(int $userid, int $id, int $who): ?string
{
    return score_locked($userid, $id, 'plan', function (array $s) use ($userid, $who): ?string {
        if (score_slot($s) === 0) {
            return 'There is no place left for them.';
        }
        if (isset(score_players($s)[$who])) {
            return 'They are here already.';
        }
        if (!isset(crewask_company($userid, 'score', $s['id'], score_place($s['job'])['level'])[$who])) {
            return 'It has to be a friend, somebody from your gang or an old partner, who has been about this week and has the level for it.';
        }
        if (($why = crewask_send('score', $s['id'], $userid, $who)) !== null) {
            return $why;
        }
        score_save($s['id']);
        event_add($who, "<a href='viewuser.php?u={$userid}'>" . e(score_players($s)[$userid]['name']) . '</a> wants you in the crew for ' . e(score_place($s['job'])['name']) . ". <a href='score.php#asked'>Answer them</a>");
        return null;
    }, true);
}

/** Crews this player has been asked into that still have a place, the newest first, in the form score_crews() gives them. */
function score_asked(int $userid): array
{
    global $db;
    return $db->all("SELECT `s`.`id`, `s`.`job`, `s`.`rule`, `s`.`leader`, `u`.`username`, (SELECT COUNT(*) FROM `v4_score_crew` WHERE `score` = `s`.`id`) AS `n`
                     FROM `v4_crew_asks` AS `a` INNER JOIN `v4_scores` AS `s` ON `s`.`id` = `a`.`crew` AND `s`.`state` = 'plan' INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`leader`
                     WHERE `a`.`userid` = ? AND `a`.`kind` = 'score' AND `a`.`state` = 'asked' AND `s`.`touched` > ? AND NOT EXISTS (SELECT 1 FROM `blacklist` WHERE `bl_ADDER` = ? AND `bl_ADDED` = `s`.`leader`)
                     HAVING `n` < ? ORDER BY `a`.`at` DESC LIMIT 5", [$userid, time() - MCC_SCORE_STALE['plan'], $userid, MCC_SCORE_CREW]);
}

function score_hire(int $userid, int $id, string $who): ?string
{
    return score_locked($userid, $id, 'plan', function (array $s) use ($userid, $who): ?string {
        global $db;
        $level = (int)$db->value('SELECT `level` FROM `users` WHERE `userid` = ?', [$userid], 1);
        $o = score_offers($level, score_memory($userid))[$who] ?? null;
        $slot = score_slot($s);
        if ($o === null || in_array($who, array_column($s['crew'], 'who'), true) || $slot === 0) {
            return $slot === 0 ? 'There is no place left. Four is a crew. Five is a parade.' : 'They are not to be had this week.';
        }
        if (!$o['comes'] || $o['cells'] > 0) {
            return score_people()[$who]['name'] . ($o['cells'] > 0 ? ' is in a cell. You know why.' : ' heard who was asking, and went out by the back.');
        }
        $db->insert('v4_score_crew', ['score' => $s['id'], 'slot' => $slot, 'who' => $who, 'joined' => time()]);
        score_save($s['id']);
        return null;
    }, true);
}

/** Send somebody away. A player is told. */
function score_drop(int $userid, int $id, int $slot): ?string
{
    return score_locked($userid, $id, 'plan', function (array $s) use ($userid, $slot): ?string {
        $m = $s['crew'][$slot] ?? null;
        if ($m === null || $m['userid'] === $userid) {
            return 'There is nobody there to send away.';
        }
        score_out($s, $m);
        if ($m['userid'] > 0) {
            crewask_dropped('score', $s['id'], $userid, $m['userid']);
            event_add($m['userid'], 'You were dropped from the crew for ' . e(score_place($s['job'])['name']) . '. What you paid for has been paid back.');
        }
        return null;
    }, true);
}

/** Take somebody off a crew that is still planning. Anything they paid for goes with them, and so does its price. */
function score_out(array $s, array $m): void
{
    global $db;
    foreach ($s['prep'] as $k => $p) {
        if ($m['userid'] > 0 && (int)$p['by'] === $m['userid']) {
            heist_money($m['userid'], (int)($p['paid'] ?? 0), strtolower(MCC_SCORE_PREP[$k][0]) . ', given back');
            unset($s['prep'][$k]);
        }
    }
    $db->exec('DELETE FROM `v4_score_crew` WHERE `score` = ? AND `slot` = ?', [$s['id'], $m['slot']]);
    $db->exec('UPDATE `v4_score_players` SET `score` = 0 WHERE `userid` = ? AND `score` = ? AND `userid` > 0', [$m['userid'], $s['id']]);
    score_save($s['id'], ['prep' => $s['prep']]);
}

/** Leave while it is still a plan. The next player leads, and the last one out burns the drawing. */
function score_leave(int $userid, int $id): ?string
{
    return score_locked($userid, $id, 'plan', function (array $s) use ($userid): ?string {
        global $db;
        $players = score_players($s);
        if (count($players) === 1) {
            score_disband($s);
            return null;
        }
        score_out($s, $players[$userid]);
        unset($players[$userid]);
        if ($s['leader'] === $userid) {
            $next = array_key_first($players);
            $db->exec('DELETE FROM `v4_score_crew` WHERE `score` = ? AND `userid` = 0', [$s['id']]);       // the specialists came for the one who asked them
            score_save($s['id'], ['leader' => $next]);
            event_add($next, 'The job at ' . e(score_place($s['job'])['name']) . " is yours to lead now. <a href='score.php'>The plan</a>");
        }
        return null;
    });
}

function score_disband(array $s): void
{
    global $db;
    foreach (score_players($s) as $m) {
        score_out($s, $m);
        $s['prep'] = array_filter($s['prep'], fn (array $p): bool => (int)$p['by'] !== $m['userid']);
    }
    $db->exec('DELETE FROM `v4_score_crew` WHERE `score` = ?', [$s['id']]);
    $db->exec('DELETE FROM `v4_scores` WHERE `id` = ?', [$s['id']]);
}

function score_share(int $userid, int $id, string $share): ?string
{
    return score_locked($userid, $id, 'plan', function (array $s) use ($userid, $share): ?string {
        global $db;
        $gang = (int)$db->value('SELECT `gang` FROM `users` WHERE `userid` = ?', [$userid], 0);
        if (!in_array($share, ['city', 'gang', 'none'], true) || ($share === 'gang' && $gang === 0)) {
            return 'You have no gang to share it with.';
        }
        score_save($s['id'], ['share' => $share, 'gang' => $gang]);
        return null;
    }, true);
}

/** Whether a player is where the job is and on their feet. Holds their row. */
function score_there(array $s, int $userid): ?string
{
    global $db;
    $u = $db->row('SELECT `location`, `jail`, `hospital` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
    return (int)$u['jail'] > 0 || (int)$u['hospital'] > 0 ? 'You are in no state to go anywhere.' : ((int)$u['location'] !== $s['city'] || travel_of($userid) !== null ? 'It is in ' . city_name($s['city']) . ', and you are not.' : null);
}

/**
 * Look the place over. From across the road is safe and shows a little; from close to shows all there is to see at that
 * hour, or gets you noticed. Each player can look once in each part of a day. $got: ['level', 'ok', 'chance'].
 */
function score_look(int $userid, int $id, bool $close, ?array &$got = null): ?string
{
    return score_locked($userid, $id, 'plan', function (array $s) use ($userid, $close, &$got): ?string {
        global $db;
        $when = art_phase();
        $have = (int)($s['looks'][$when] ?? 0);
        if ($s['rule'] === 'blind') {
            return 'Unseen, you said. That goes for you as well.';
        }
        if ($have >= 2) {
            return 'There is nothing more to see at this hour.';
        }
        $mark = $when . date('md') . '-' . $userid;
        if (in_array($mark, $s['looks']['who'] ?? [], true)) {
            return 'You have been once already at this hour. Twice is a habit, and people notice habits.';
        }
        if (($why = score_there($s, $userid)) !== null) {
            return $why;
        }
        $cost = max(1, (int)ceil((int)$db->value('SELECT `maxenergy` FROM `users` WHERE `userid` = ?', [$userid], 10) * MCC_SCORE_LOOK / 100));
        if (!bar_spend($userid, 'energy', $cost)) {
            return "It takes {$cost} energy to stand about looking like nobody.";
        }
        $chance = $close ? score_look_chance(score_players($s)[$userid], heat_facts($userid)['level']) : 100;
        $ok = random_int(1, 100) <= $chance;
        $level = $close && $ok ? 2 : min(2, $have + ($close ? 0 : 1));
        $s['looks'][$when] = max($have, $level);
        $s['looks']['who'] = array_slice([$mark, ...($s['looks']['who'] ?? [])], 0, 12);
        score_save($s['id'], ['looks' => $s['looks'], 'wary' => min(4, $s['wary'] + ($ok ? 0 : 1))]);
        $got = ['level' => $level, 'ok' => $ok, 'chance' => $chance, 'when' => $when, 'new' => $level > $have];
        return null;
    });
}

function score_look_chance(array $m, int $heat): int
{
    return max(15, min(92, 62 + intdiv(max($m['points'][1], $m['points'][3]), 1) - 6 * $heat));
}

/** Start getting something ready, or buy it. $with: the car for 'van', the contact for 'insider'. */
function score_prep(int $userid, int $id, string $prep, bool $buy, string $with = ''): ?string
{
    return score_locked($userid, $id, 'plan', function (array $s) use ($userid, $prep, $buy, $with): ?string {
        global $db;
        $is = MCC_SCORE_PREP[$prep] ?? null;
        $old = $s['prep'][$prep] ?? null;
        if ($is === null || ($old !== null && (($old['done'] ?? 0) > 0 || !$buy))) {
            return 'That is in hand already.';
        }
        if ($old === null && count($s['prep']) >= MCC_SCORE_PREPS) {
            return 'Five things to remember is as many as anybody can. Drop one first.';
        }
        $now = time();
        $new = ['by' => $userid, 'at' => $now, 'done' => 0];
        if ($buy) {
            $price = score_prep_price($s['job'], $prep);
            if (!heist_money($userid, -$price, strtolower($is[0]) . ', ' . score_place($s['job'])['name'])) {
                return 'That comes to ' . money_formatter($price) . ', in advance, and you do not have it.';
            }
            $new = ['paid' => $price, 'done' => $now + MCC_SCORE_ERRAND, 'body' => $prep === 'van' ? 'sedan' : ''] + $new;
        } elseif ($prep === 'van') {
            $car = $db->row('SELECT * FROM `v4_motor_cars` WHERE `id` = ? AND `userid` = ?', [(int)$with, $userid]);
            if ($car === null || !isset(MCC_MOTORS_MODELS[$car['model']])) {
                return 'That car is not in your lock-up.';
            }
            $new = ['done' => $now, 'car' => (int)$car['id'], 'body' => MCC_MOTORS_MODELS[$car['model']][2], 'name' => MCC_MOTORS_MODELS[$car['model']][0]] + $new;
        } elseif ($prep === 'insider') {
            $c = phone_contacts($userid)[$with] ?? null;
            if ($c === null || $c['trust'] < MCC_PHONE_FAVOUR[0]) {
                return 'They do not know you well enough to lend you a cousin.';
            }
            phone_trust($userid, $with, -MCC_PHONE_FAVOUR[1]);
            phone_say($userid, $with, 'You want somebody at ' . score_place($s['job'])['name'] . '. I have a cousin there. Everybody has a cousin somewhere. The back door will be on the latch. You will see them right, after. I said that you would.');
            $new = ['done' => $now, 'name' => phone_book()[$with]['name'] . '\'s cousin'] + $new;
        } else {
            $new['base'] = progress_get($userid, $is[4][0]);
        }
        $s['prep'][$prep] = $new;
        score_save($s['id'], ['prep' => $s['prep']]);
        return null;
    });
}

/** Say that it is done. It is checked against what the player has done since they said they would. */
function score_prep_done(int $userid, int $id, string $prep): ?string
{
    return score_locked($userid, $id, 'plan', function (array $s) use ($userid, $prep): ?string {
        $p = $s['prep'][$prep] ?? null;
        if ($p === null || !isset($p['base']) || ($p['done'] ?? 0) > 0 || (int)$p['by'] !== $userid) {
            return 'There is nothing to hand over.';
        }
        [$stat, $need] = MCC_SCORE_PREP[$prep][4];
        if (progress_get($userid, $stat) - (int)$p['base'] < $need) {
            return 'Not yet.';
        }
        $s['prep'][$prep]['done'] = time();
        score_save($s['id'], ['prep' => $s['prep']]);
        return null;
    });
}

/** Do without it after all. What was paid comes back to whoever paid. */
function score_prep_drop(int $userid, int $id, string $prep): ?string
{
    return score_locked($userid, $id, 'plan', function (array $s) use ($userid, $prep): ?string {
        $p = $s['prep'][$prep] ?? null;
        if ($p === null || ((int)$p['by'] !== $userid && $s['leader'] !== $userid)) {
            return 'That is not yours to give up.';
        }
        heist_money((int)$p['by'], (int)($p['paid'] ?? 0), strtolower(MCC_SCORE_PREP[$prep][0]) . ', given back');
        unset($s['prep'][$prep]);
        score_save($s['id'], ['prep' => $s['prep']]);
        return null;
    });
}

/** Everybody's orders as they stand: what they were told, or what they would do if nobody told them. slot => ['way', 'when', 'orders', 'set' => bool]. */
function score_plans(array $s): array
{
    $ready = array_keys($s['prep']);                 // counting what is still on its way
    $known = score_known($s['job'], $s['looks']);
    $plans = score_suggest($s['job'], array_map(fn (array $m): array => $m['points'], $s['crew']), $ready, isset($s['prep']['van']), $known['rooms'], array_keys(array_filter($s['crew'], fn (array $m): bool => $m['userid'] > 0)));
    foreach ($s['crew'] as $i => $m) {
        $plans[$i] = $m['plan'] ? $m['plan'] + ['set' => true] : $plans[$i] + ['set' => false];
        if (!in_array($plans[$i]['way'], score_ways_in($ready), true) || ($plans[$i]['way'] === 'roof' && $m['quirk'] === 'heights')) {
            $plans[$i]['way'] = 'back';
        }
        if (!isset($s['prep']['van'])) {
            $plans[$i]['orders'] = array_values(array_diff($plans[$i]['orders'], ['van'])) ?: ['out'];
        }
    }
    ksort($plans);
    return $plans;
}

/** Give somebody their orders. A player sets their own; the leader can set anybody's. */
function score_brief(int $userid, int $id, int $slot, string $way, string $when, array $orders, string $stand): ?string
{
    return score_locked($userid, $id, 'plan', function (array $s) use ($userid, $slot, $way, $when, $orders, $stand): ?string {
        global $db;
        $m = $s['crew'][$slot] ?? null;
        if ($m === null || ($m['userid'] !== $userid && $s['leader'] !== $userid)) {
            return 'Those are not your orders to give.';
        }
        $all = score_orders($s['job'], score_known($s['job'], $s['looks'])['rooms']);
        $orders = array_values(array_filter($orders, fn ($o): bool => $o !== ''));
        if (!in_array($way, ['front', 'back', 'roof', 'low'], true) || !in_array($when, ['0', '1', '2', '3', '4', '6', '8', '10', 'cams', 'vault'], true) || !in_array($stand, ['hide', 'talk', 'back', 'hit'], true) || !$orders || count($orders) > MCC_SCORE_ORDERS || array_filter($orders, fn (string $o): bool => !isset($all[$o]))) {
            return 'Those orders do not make sense.';
        }
        if (!in_array($way, score_ways_in(array_keys($s['prep'])), true)) {
            return $way === 'roof' ? 'That way wants ropes.' : 'That way wants bolt cutters.';
        }
        if ($way === 'roof' && $m['quirk'] === 'heights') {
            return "{$m['name']} will not go on a roof.";
        }
        if (in_array('van', $orders, true) && !isset($s['prep']['van'])) {
            return 'There is no wheel to wait at yet.';
        }
        $orders = in_array('van', $orders, true) ? ['van'] : [...array_values(array_unique(array_diff($orders, ['out']))), 'out'];
        $db->exec('UPDATE `v4_score_crew` SET `plan` = ?, `stand` = ? WHERE `score` = ? AND `slot` = ?', [json_encode(['way' => $way, 'when' => $when, 'orders' => $orders]), $stand, $s['id'], $slot]);
        score_save($s['id']);
        return null;
    });
}

/** The night these plans would make, before anything has happened. */
function score_set_out(array $s, array $ready): array
{
    $plans = score_plans(['prep' => array_intersect_key($s['prep'], array_flip($ready))] + $s);
    $men = [];
    foreach ($s['crew'] as $i => $m) {
        $men[$i] = ['u' => $m['userid'], 'w' => $m['who'], 'name' => $m['name'], 'skill' => $m['points'], 'quirk' => $m['quirk'], 'way' => $plans[$i]['way'], 'when' => $plans[$i]['when'], 'orders' => $plans[$i]['orders']];
    }
    return score_night($s['job'], $men, $ready, $s['rule'], $s['wary'], in_array('van', $ready, true) ? (string)$s['prep']['van']['body'] : '');
}

/** Go in. Everybody must be there, free, and rested. */
function score_go(int $userid, int $id): ?string
{
    return score_locked($userid, $id, 'plan', function (array $s): ?string {
        global $db;
        $players = score_players($s);
        $ids = array_keys($players);
        sort($ids);
        foreach ($ids as $uid) {
            $name = $uid === $s['leader'] ? 'You are' : "{$players[$uid]['name']} is";
            if (score_there($s, $uid) !== null) {
                return "{$name} not here, or not fit. Everybody goes, or nobody.";
            }
            if (score_me($uid)['free_at'] > time()) {
                return "{$name} still lying low after the last one.";
            }
        }
        $ready = score_ready($s);
        if (isset($s['prep']['van']['car']) && $db->value('SELECT 1 FROM `v4_motor_cars` WHERE `id` = ? AND `userid` = ?', [$s['prep']['van']['car'], $s['prep']['van']['by']]) === null) {
            $ready = array_values(array_diff($ready, ['van']));       // sold it, since
        }
        $n = score_set_out($s, $ready);
        foreach ($n['men'] as $i => $m) {
            $n['men'][$i]['bonus'] = bonus_percent($m['u'] ?: $s['leader'], 'heist_success');
        }
        if (!array_filter($n['men'], fn ($m) => $m['st'] === 'wait')) {
            return 'Somebody has to go in.';
        }
        $in = implode(', ', array_fill(0, count($ids), '?'));
        $db->exec("UPDATE `v4_score_players` SET `free_at` = ? WHERE `userid` IN ({$in})", [time() + MCC_SCORE_REST, ...$ids]);
        score_say($n, 'Eleven o\'clock. The street is empty, apart from you.');
        score_save($s['id'], ['state' => 'night', 'night' => $n]);
        foreach ($ids as $uid) {
            if ($uid !== $s['leader']) {
                event_add($uid, 'Tonight is the night at ' . e(score_place($s['job'])['name']) . ". <a href='score.php'>You are in it</a>");
            }
        }
        return null;
    }, true);
}

// ---- the night

/** Keep a night after something has happened in it, tell whoever has to choose next, and go home if it is over. */
function score_keep(array $s, array $n, int $by): void
{
    $s['night'] = $n;
    if ($n['done']) {
        score_home($s);
        return;
    }
    score_save($s['id'], ['night' => $n]);
    if ($n['asks'] && ($owner = score_owner($s)) !== $by) {
        event_add($owner, 'They are waiting for you to say something at ' . e(score_place($s['job'])['name']) . ". <a href='score.php'>It is your call</a>");
    }
}

/** Let the night go on by a beat, or until something happens. $beat is the one the player was looking at. */
function score_next(int $userid, int $id, int $beat, bool $far): ?string
{
    return score_locked($userid, $id, 'night', function (array $s) use ($userid, $beat, $far): ?string {
        $n = $s['night'];
        if ($n['beat'] !== $beat || $n['asks']) {
            return 'That moment has gone.';
        }
        do {
            score_step($n);
        } while ($far && !$n['asks'] && !$n['done'] && $n['beat'] < 60);
        score_keep($s, $n, $userid);
        return null;
    });
}

/** Answer. $no is the number of the question the player was looking at. $way '' has the standing orders carried out. */
function score_choose(int $userid, int $id, int $no, string $way): ?string
{
    return score_locked($userid, $id, 'night', function (array $s) use ($userid, $no, $way): ?string {
        $n = $s['night'];
        $ask = $n['asks'][0] ?? null;
        if ($ask === null || $ask['no'] !== $no) {
            return 'That has been settled.';
        }
        $may = score_may($s, $userid);
        if ($may === '' || ($may === 'standing' && $way !== '')) {
            return 'That one is not your call.';
        }
        $way = $way === '' ? score_standing($n, $ask, $s['crew'][$ask['man']]['stand'] ?? 'hide') : $way;
        if (!isset(score_choices($n, $ask)[$way])) {
            return 'There is no such way out of it.';
        }
        score_answer($n, $way);
        score_keep($s, $n, $userid);
        return null;
    });
}

/** Change somebody's mind in the middle of it: a new order goes first, before what they were told. */
function score_whisper(int $userid, int $id, int $beat, int $slot, string $order): ?string
{
    return score_locked($userid, $id, 'night', function (array $s) use ($userid, $beat, $slot, $order): ?string {
        $n = $s['night'];
        $m = $n['men'][$slot] ?? null;
        if ($n['beat'] !== $beat || $n['asks'] || $n['bells']) {
            return 'There is no time for that now.';
        }
        if ($m === null || !in_array($m['st'], ['in', 'wait'], true) || ($m['u'] !== $userid && $s['leader'] !== $userid)) {
            return 'They are not yours to tell.';
        }
        $known = array_unique([...score_known($s['job'], $s['looks'])['rooms'], ...($n['seen'] ?? [])]);
        if ($order === 'van' || !isset(score_orders($s['job'], $known)[$order])) {
            return 'They do not know what you mean.';
        }
        $n['men'][$slot]['orders'] = $order === 'out' ? ['out'] : [$order, ...array_values(array_diff($m['orders'], [$order]))];
        $n['men'][$slot]['when'] = '0';
        $n['men'][$slot]['round'] = '';
        score_say($n, "{$m['name']} gets a new word: " . lcfirst(score_orders($s['job'])[$order]) . '.');
        score_save($s['id'], ['night' => $n]);
        return null;
    });
}

/** What the night is driven away in: the car that was brought for it. Null when there was none, and then the driver has whatever they usually have. */
function score_wheels(array $s, array $n, int $driver): ?array
{
    if (!in_array('van', $n['preps'], true)) {
        return null;
    }
    $van = $s['prep']['van'] ?? [];
    $car = isset($van['car']) ? chase_car((int)$van['car'], (int)$van['by']) : null;
    return $car !== null ? ['ride' => 'car', 'car' => (int)$car['id'], 'of' => (int)$van['by']] : ['ride' => chase_ride($driver) ?: 'car', 'car' => 0, 'of' => 0];
}

/** The night is over, whoever is out of it. Somebody has to drive. */
function score_home(array $s): void
{
    $n = $s['night'];
    $free = array_filter($n['men'], fn (array $m): bool => $m['u'] > 0 && $m['st'] !== 'caught');
    $wheel = array_filter($free, fn (array $m): bool => $m['st'] === 'van');
    $lead = array_filter($free, fn (array $m): bool => $m['u'] === $s['leader']);
    $driver = (int)(reset($wheel)['u'] ?? reset($lead)['u'] ?? reset($free)['u'] ?? 0);
    $set = ['state' => 'count', 'night' => $n, 'driver' => $driver, 'lose' => 0];
    if (($n['bells'] || $n['alarm'] >= 60) && score_haul($n)['bags']) {
        $set['lose'] = MCC_SCORE_LOSE['slow'];
        if ($driver > 0) {
            if (heat_boon($driver, 'dot')) {
                $set['lose'] = 0;                    // every call about you goes to the fire brigade
            } elseif (($on = chase_get($driver)) !== null || chase_start($driver, min(5, MCC_CHASE_FROM + ($n['bells'] ? 1 : 0) + ($n['hit'] ? 1 : 0)), 'were seen leaving ' . score_place($s['job'])['name'], score_wheels($s, $n, $driver))) {
                $set = ['state' => 'away', 'chase' => ($on ?? chase_get($driver))['id'], 'lose' => 0] + $set;
            }
        }
    }
    score_save($s['id'], $set);
    foreach (score_players($s) as $uid => $m) {
        if ($uid !== (int)($GLOBALS['userid'] ?? 0)) {
            event_add($uid, 'It is over at ' . e(score_place($s['job'])['name']) . ". <a href='score.php'>What you came away with</a>");
        }
    }
}

/** See whether the chase is over, and what it cost. */
function score_lost_them(int $id): void
{
    score_locked(0, $id, 'away', function (array $s): ?string {
        global $db;
        $c = $db->row('SELECT `state`, `touched` FROM `v4_chases` WHERE `id` = ?', [$s['chase']]);
        $state = $c === null ? 'scrape' : ($c['state'] === 'on' && (int)$c['touched'] <= time() - MCC_CHASE_WAIT - 600 ? 'scrape' : $c['state']);
        if ($state === 'on') {
            return 'Still running.';
        }
        score_save($s['id'], ['state' => 'count', 'lose' => MCC_SCORE_LOSE[$state] ?? 25]);
        return null;
    });
}

// ---- the count

/** What there is to share, before anybody has been paid: ['total', 'haul', 'cuts' => slot => money (0 is the insider), 'each', 'kept' => whether the rule was]. */
function score_sum(array $s, array $treat = []): array
{
    $n = $s['night'];
    $p = score_place($s['job']);
    $players = count(score_players($s));
    $haul = score_haul($n, $s['lose']);
    $kept = $s['rule'] !== '' && !($s['rule'] === 'clean' && $n['hit']);
    $worth = max(0, $haul['worth']) * (in_array('fingers', array_column(array_filter($s['crew'], fn ($m) => $n['men'][$m['slot']]['st'] !== 'caught'), 'quirk'), true) ? 0.96 : 1);
    $total = (int)floor(score_stake($s['job'], $players) * $worth / 100 * ($kept ? 1.15 : 1));
    $cuts = [];
    foreach ($s['crew'] as $i => $m) {
        if ($m['userid'] === 0 && $n['men'][$i]['st'] !== 'caught') {
            $cuts[$i] = $m['cut'] + ($m['quirk'] === 'collector' && !$haul['crown'] ? 4 : 0);
        }
    }
    if (in_array('insider', $n['preps'], true)) {
        $cuts[0] = MCC_SCORE_INSIDE_CUT;
    }
    foreach ($cuts as $i => $cut) {
        $cuts[$i] = intdiv((int)($total * $cut / 100) * MCC_SCORE_TREAT[$treat[$i] ?? 'fair'][0], 100);
    }
    return ['total' => $total, 'haul' => $haul, 'cuts' => $cuts, 'each' => intdiv(max(0, $total - array_sum($cuts)), max(1, $players)), 'kept' => $kept, 'stake' => score_stake($s['job'], $players)];
}

/** How well it went, 1 to 5. */
function score_grade(array $n, array $haul, int $lose): int
{
    return match (true) {
        $haul['worth'] < 5 => 1,
        $haul['caught'] || $lose >= 60 || $haul['worth'] < 40 => 2,
        $n['bells'] > 0 || $lose > 0 => 3,
        $n['peak'] >= 30 || $n['hurt'] > 0 || $haul['worth'] < 80 => 4,
        default => 5,
    };
}

/** Share it out. $treat: slot (0 for the insider) => 'more', 'fair' or 'short'. $userid 0 is the calendar, when nobody has come to do it. */
function score_count(int $userid, int $id, array $treat): ?string
{
    return score_locked($userid, $id, 'count', function (array $s) use ($userid, $treat): ?string {
        global $db;
        if ($userid > 0 && $s['leader'] !== $userid && time() - $s['touched'] < MCC_SCORE_WAIT_ALL) {
            return 'The one who leads does the sharing out.';
        }
        $treat = array_filter($treat, fn ($t): bool => is_string($t) && isset(MCC_SCORE_TREAT[$t]));
        $n = $s['night'];
        $p = score_place($s['job']);
        $sum = score_sum($s, $treat);
        $grade = score_grade($n, $sum['haul'], $s['lose']);
        $players = score_players($s);
        ksort($players);
        $now = time();
        // the pieces go round, the best first to whoever has least; cash makes it even
        $pieces = array_fill_keys(array_keys($players), []);
        $has = array_fill_keys(array_keys($players), 0);
        $scale = $sum['stake'] / 100 * ($sum['kept'] ? 1.15 : 1);
        foreach ($sum['haul']['bags'] as $b => [$k, $worth]) {
            $l = $p['loot'][$k];
            $value = (int)floor($worth * $scale);
            asort($has);
            $uid = (int)array_key_first($has);
            if ($l['sort'] !== 'cash' && $has[$uid] + $value <= $sum['each']) {
                $pieces[$uid][] = [$b, $l, $value];
                $has[$uid] += $value;
            }
        }
        $slots = array_column($s['crew'], 'slot', 'userid');
        $result = ['total' => $sum['total'], 'grade' => $grade, 'players' => [], 'people' => [], 'crown' => $sum['haul']['crown'], 'dropped' => $sum['haul']['dropped']];
        foreach ($players as $uid => $m) {
            $man = $n['men'][$slots[$uid]];
            $cash = (int)bonus_apply(max(0, $sum['each'] - $has[$uid]), $uid, 'heist_pay');
            $exp = (int)bonus_apply((int)round(score_stake($s['job']) / 8 * max(0.08, min(1, $sum['haul']['worth'] / 100))), $uid, 'exp_gain');
            $jail = $man['st'] === 'caught' ? arrest_minutes(12 + intdiv($p['level'], 2), $uid) : 0;
            $hurt = $man['hurt'] && $jail === 0 ? max(1, (int)bonus_apply(8 + intdiv($p['level'], 4), $uid, 'hospital_time')) : 0;
            heist_money($uid, $cash, $p['name'] . ', your share');
            $db->exec('UPDATE `users` SET `exp` = `exp` + ?, `jail` = GREATEST(`jail`, ?), `jail_reason` = IF(? > 0, ?, `jail_reason`), `hospital` = GREATEST(`hospital`, ?), `hospreason` = IF(? > 0, ?, `hospreason`) WHERE `userid` = ?',
                [$exp, $jail, $jail, substr("Caught at {$p['name']}", 0, 60), $hurt, $hurt, substr("Hurt at {$p['name']}", 0, 60), $uid]);
            foreach ($pieces[$uid] as [$b, $l, $value]) {
                $db->insert('v4_score_loot', ['userid' => $uid, 'once' => "{$s['id']}:{$b}", 'job' => $s['job'], 'name' => $l['name'], 'sort' => $l['sort'], 'worth' => $value, 'got' => $now]);
            }
            $crown = $sum['haul']['crown'] && $db->exec('INSERT IGNORE INTO `v4_score_loot` (`userid`, `once`, `job`, `name`, `sort`, `got`, `place`) VALUES (?, ?, ?, ?, ?, ?, ?)', [$uid, 'crown:' . $s['job'], $s['job'], $p['trophy'][0], 'crown', $now, 'wall']) === 1;
            if ($s['rule'] === '' || $sum['kept']) {
                $db->run('INSERT INTO `v4_score_sheet` (`userid`, `job`, `rule`, `grade`, `best`) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE `grade` = GREATEST(`grade`, VALUES(`grade`)), `times` = `times` + 1, `best` = GREATEST(`best`, VALUES(`best`))', [$uid, $s['job'], $s['rule'], $grade, $sum['each']]);
            }
            $db->exec('UPDATE `v4_score_players` SET `score` = 0, `report` = ? WHERE `userid` = ? AND `score` = ?', [$s['id'], $uid, $s['id']]);
            missions_today($uid, $m['level']);
            if ($grade >= 3) {
                progress_add($uid, 'heists');
            }
            progress_add($uid, 'heist_money', $cash);
            $result['players'][$uid] = ['cash' => $cash, 'exp' => $exp, 'jail' => $jail, 'hospital' => $hurt, 'pieces' => count($pieces[$uid]), 'crown' => $crown, 'st' => $man['st']];
        }
        $cut = (int)round(score_stake($s['job']) * 0.6);
        $soon = function (int $uid, string $what, string $who = '') use ($db, $now, $cut): void {
            $l = (require dirname(__DIR__) . '/scores/later.php')[$what];
            $db->insert('v4_score_later', ['userid' => $uid, 'at' => $now + $l[0] * 86400 + random_int(-3, 5) * 3600, 'what' => $what, 'who' => $who, 'money' => intdiv($cut * $l[2], 100)]);
        };
        foreach ($n['later'] as [$what, $i]) {
            $soon((int)$n['men'][$i]['u'] ?: $s['leader'], $what);
        }
        foreach ($s['crew'] as $i => $m) {
            if ($m['userid'] > 0) {
                continue;
            }
            $caught = $n['men'][$i]['st'] === 'caught';
            $how = $caught ? 'cell' : ($treat[$i] ?? 'fair');
            $by = $caught ? -2 : MCC_SCORE_TREAT[$how][1] - ($n['men'][$i]['hurt'] ? 1 : 0);
            $db->run('INSERT INTO `v4_score_people` (`userid`, `who`, `regard`, `jobs`, `cells`, `last`) VALUES (?, ?, ?, 1, ?, ?) ON DUPLICATE KEY UPDATE `regard` = GREATEST(-10, LEAST(10, `regard` + VALUES(`regard`))), `jobs` = `jobs` + 1, `cells` = VALUES(`cells`), `last` = VALUES(`last`)',
                [$s['leader'], $m['who'], $by, $caught ? $now + MCC_SCORE_CELL : 0, $how]);
            if ($how === 'short' && $m['quirk'] !== 'loyal') {
                $soon($s['leader'], 'short', $m['who']);
            }
            $result['people'][$i] = ['who' => $m['who'], 'how' => $how, 'paid' => $sum['cuts'][$i] ?? 0];
        }
        if (isset($sum['cuts'][0])) {
            $result['people'][0] = ['who' => '', 'how' => $treat[0] ?? 'fair', 'paid' => $sum['cuts'][0]];
            if (($treat[0] ?? 'fair') === 'short') {
                $soon($s['leader'], 'inside');
            }
        }
        if (isset($s['prep']['van']['car'])) {
            // a car that was chased home has its dents already: it is only the night itself that is left to come off
            $chased = $s['chase'] > 0 && (int)$db->value('SELECT `car` FROM `v4_chases` WHERE `id` = ?', [$s['chase']], 0) === (int)$s['prep']['van']['car'];
            $db->exec('UPDATE `v4_motor_cars` SET `cond` = GREATEST(5, CAST(`cond` AS SIGNED) - ?) WHERE `id` = ? AND `userid` = ?', [$n['bells'] && !$chased ? 12 : 4, $s['prep']['van']['car'], $s['prep']['van']['by']]);
        }
        $result['first'] = $sum['haul']['crown'] && !cast_is((int)$s['leader']) && $db->exec('INSERT IGNORE INTO `v4_score_first` (`job`, `userid`, `at`) VALUES (?, ?, ?)', [$s['job'], $s['leader'], $now]) === 1;
        score_save($s['id'], ['state' => 'done', 'result' => $result, 'ended' => $now]);
        $with = count($players) - 1;
        $with = $with === 0 ? '' : " with {$with} other" . ($with === 1 ? '' : 's');
        if ($grade >= 3) {
            wire_post('heist', $s['leader'], $result['first'] ? "is the first ever to walk out with {$p['trophy'][0]}{$with}" : "did {$p['name']}{$with}. " . money_formatter($sum['total']) . ' is missing', $s['city']);
        } elseif ($grade === 1) {
            wire_post('heist', $s['leader'], "went into {$p['name']}{$with}, and came out with nothing", $s['city']);
        }
        foreach ($players as $uid => $m) {
            $points = ($n['bells'] ? 30 : ($n['peak'] >= 30 ? 20 : 10)) + max(0, $n['heat']);
            heat_add($uid, $points, "were at {$p['name']}, on the night");
            heat_cool($uid, max(0, -$n['heat']));
            if ($uid !== $userid) {
                event_add($uid, 'The money from ' . e($p['name']) . " has been shared out. <a href='score.php'>Your part of it</a>");
            }
        }
        return null;
    });
}

// ---- afterwards

/** Loot that is not cash: ['bag' => rows, 'wall' => rows]. */
function score_loot(int $userid): array
{
    global $db;
    $out = ['bag' => [], 'wall' => []];
    foreach ($db->all('SELECT * FROM `v4_score_loot` WHERE `userid` = ? AND `place` IN (?, ?) ORDER BY `sort` = ? DESC, `worth` DESC, `id` LIMIT 60', [$userid, 'bag', 'wall', 'crown']) as $r) {
        $out[$r['place']][] = $r;
    }
    return $out;
}

/** Sell a piece at today's price. The statement that marks it sold is what says it happens once. */
function score_fence(int $userid, int $piece, ?int &$got = null): ?string
{
    global $db;
    $why = 'That is not under your bed.';
    $db->attempt(function () use ($db, $userid, $piece, &$got, &$why): bool {
        $r = $db->row("SELECT * FROM `v4_score_loot` WHERE `id` = ? AND `userid` = ? AND `place` = 'bag' AND `sort` <> 'crown' FOR UPDATE", [$piece, $userid]);
        if ($r === null) {
            return false;
        }
        $got = intdiv((int)$r['worth'] * score_fence_rate($r, heat_facts($userid)['level']), 100);
        $why = null;
        return $db->exec("UPDATE `v4_score_loot` SET `place` = 'sold' WHERE `id` = ? AND `place` = 'bag'", [$piece]) === 1 && heist_money($userid, $got, 'fenced: ' . $r['name']);
    });
    if ($why === null && $got > 0) {
        progress_add($userid, 'heist_money', $got);
    }
    return $why;
}

/** Up on the wall, or down again. */
function score_hang(int $userid, int $piece, bool $up): ?string
{
    global $db;
    $why = 'That is not yours to hang.';
    $db->attempt(function () use ($db, $userid, $piece, $up, &$why): bool {
        $db->value('SELECT 1 FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        if ($up && (int)$db->value("SELECT COUNT(*) FROM `v4_score_loot` WHERE `userid` = ? AND `place` = 'wall' AND `sort` <> 'crown'", [$userid], 0) >= MCC_SCORE_WALL) {
            $why = 'There is no wall left.';
            return false;
        }
        if ($db->exec("UPDATE `v4_score_loot` SET `place` = ? WHERE `id` = ? AND `userid` = ? AND `place` = ? AND `sort` <> 'crown'", [$up ? 'wall' : 'bag', $piece, $userid, $up ? 'bag' : 'wall']) === 1) {
            $why = null;
        }
        return $why === null;
    });
    return $why;
}

function score_bail_price(string $who, int $level): int
{
    return (int)round(score_day($level) * score_people()[$who]['cut'] / 100 * 0.45 / 50) * 50;
}

/** Get a specialist out. They remember that as well. */
function score_bail(int $userid, string $who): ?string
{
    global $db;
    $why = 'There is nobody there to get out.';
    $db->attempt(function () use ($db, $userid, $who, &$why): bool {
        $level = (int)$db->value('SELECT `level` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid], 1);
        if (!isset(score_people()[$who]) || $db->exec("UPDATE `v4_score_people` SET `cells` = 0, `regard` = LEAST(10, `regard` + 5), `last` = 'bail' WHERE `userid` = ? AND `who` = ? AND `cells` > ?", [$userid, $who, time()]) !== 1) {
            return false;
        }
        $price = score_bail_price($who, $level);
        if (!heist_money($userid, -$price, 'bail, ' . score_people()[$who]['name'])) {
            $why = 'They want ' . money_formatter($price) . '.';
            return false;
        }
        $why = null;
        return true;
    });
    return $why;
}

/**
 * Whatever has come due: news from days ago, specialists nobody fetched, and jobs that were left lying. Called from
 * city_tick(), about once an hour, and for the player's own when they open the page.
 */
function score_tick(?int $now = null, int $userid = 0): void
{
    global $db;
    $now ??= time();
    $mine = $userid > 0 ? ' AND `userid` = ' . $userid : '';
    $later = null;
    foreach ($db->all("SELECT * FROM `v4_score_later` WHERE `at` <= ?{$mine} ORDER BY `at` LIMIT 40", [$now]) as $r) {
        $later ??= require dirname(__DIR__) . '/scores/later.php';
        $l = $later[$r['what']] ?? null;
        $did = backstage(fn () => $db->transaction(function () use ($db, $r, $l): bool {      // all of it or none, and one that breaks does not hold up the rest
            if ($db->exec('DELETE FROM `v4_score_later` WHERE `id` = ?', [$r['id']]) !== 1 || $l === null) {
                return true;                                 // somebody else is delivering this one
            }
            $uid = (int)$r['userid'];
            $who = score_people()[$r['who']]['name'] ?? '';
            if ((int)$r['money'] > 0) {
                heist_money($uid, (int)$r['money'], 'something from the old days');
            }
            $l[1] > 0 ? heat_add($uid, $l[1], 'were talked about') : heat_cool($uid, -$l[1]);
            event_add($uid, e(str_replace('{who}', $who, $l[3])) . ((int)$r['money'] > 0 ? ' <b>' . money_formatter((int)$r['money']) . '</b>.' : ''));
            return true;
        }), false);
        if (!$did) {
            $db->exec('UPDATE `v4_score_later` SET `at` = ? WHERE `id` = ?', [$now + 3600, $r['id']]);
        }
    }
    foreach ($db->all("SELECT `userid`, `who` FROM `v4_score_people` WHERE `cells` BETWEEN 1 AND ?{$mine} LIMIT 40", [$now]) as $r) {
        if ($db->exec("UPDATE `v4_score_people` SET `cells` = 0, `regard` = GREATEST(-10, `regard` - 4), `last` = 'left' WHERE `userid` = ? AND `who` = ? AND `cells` BETWEEN 1 AND ?", [$r['userid'], $r['who'], $now]) === 1 && (score_people()[$r['who']]['quirk'] ?? '') !== 'loyal') {
            $db->insert('v4_score_later', ['userid' => (int)$r['userid'], 'at' => $now + 86400, 'what' => 'cell', 'who' => $r['who']]);
        }
    }
    if ($userid > 0) {
        return;
    }
    foreach (MCC_SCORE_STALE as $state => $after) {
        foreach ($db->all('SELECT `id` FROM `v4_scores` WHERE `state` = ? AND `touched` <= ? LIMIT 10', [$state, $now - $after]) as $r) {
            $id = (int)$r['id'];
            if ($state === 'away') {
                score_lost_them($id);
            } elseif ($state === 'count') {
                score_count(0, $id, []);
            } else {
                score_locked(0, $id, $state, function (array $s) use ($state): ?string {
                    if ($state === 'plan') {
                        foreach (score_players($s) as $uid => $m) {
                            event_add($uid, 'Nobody has touched the plan for ' . e(score_place($s['job'])['name']) . ' in weeks. It went on the fire. Anything you paid for has been paid back.');
                        }
                        score_disband($s);
                        return null;
                    }
                    foreach ($s['night']['men'] as $i => $m) {
                        $s['night']['men'][$i]['st'] = $m['st'] === 'in' || $m['st'] === 'wait' ? 'out' : $m['st'];
                    }
                    $s['night']['asks'] = [];
                    $s['night']['done'] = true;
                    score_save($s['id'], ['state' => 'count', 'night' => $s['night'], 'lose' => 50]);
                    foreach (score_players($s) as $uid => $m) {
                        event_add($uid, 'Nobody said anything for so long at ' . e(score_place($s['job'])['name']) . " that everybody went home, with half of it. <a href='score.php'>What is left</a>");
                    }
                    return null;
                });
            }
        }
    }
}

/** One percent more from heists and scores for each trophy, up to nine: people have heard of you. One small query, only where it is asked for. */
function score_bonus(int $userid, string $kind): int
{
    static $kept = [];
    if ($kind !== 'heist_pay') {
        return 0;
    }
    global $db;
    return $kept[$userid] ??= (int)$db->value("SELECT COUNT(*) FROM `v4_score_loot` WHERE `userid` = ? AND `once` LIKE 'crown:%'", [$userid], 0);
}

/** For chase.php: where the bags are, when a chase that came out of a score is over. */
function score_after_chase(int $userid): string
{
    global $db;
    return $db->value("SELECT 1 FROM `v4_scores` WHERE `state` = 'away' AND `driver` = ? LIMIT 1", [$userid]) === null ? '' : "<p class='on'><a class='btn' href='score.php'>Count what is left in the car</a></p>";
}

bonus_provide('score_bonus', 'Trophies from big scores', 'score.php');
