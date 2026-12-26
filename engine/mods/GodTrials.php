<?php
declare(strict_types=1);

/**
 * LMCodes: The Hand, being unkind (God.php has the frame, engine/god/trials.php the words). Four things that may be done to a resident nobody is counting on: a week of bad luck, the loss of what they had
 * put by, an illness, and an arrest. Each is one push, and then days of what they and the people around them make of it, by who they are.
 *
 * WHAT IS NEVER TAKEN. A chair, a company or a marriage. They may lose those afterwards the way anybody does, by the game's own rules, and the room is told if they did. Clout, a sweetheart who was
 * hardly one yet and the friendship of a neighbour are taken here.
 *
 * MONEY goes from what they have put by into Old Man Harrow's vault (god_take()), from one resident's savings to another's (god_trial_lend()), or from their own pocket to their own savings. None is made.
 *
 * WHO IS LEFT ALONE. god_do() has seen to it that no player is counting on them. That may change in the days after, so every bed, and everybody whose money is touched, is asked about again (god_trial_spared()).
 *
 * What is kept in `st`: 'did' (how often each thing has happened), 'last' (the one before this), 'said' (how many lines of each kind), and what each power says below.
 */
const MCC_TRIAL_CURSE_DAYS = 7;
const MCC_TRIAL_CURSE_BED = [20, 90];            // minutes
const MCC_TRIAL_CURSE_PURSE = [3, 8];            // percent of what they have put by, and never more than half an ordinary day's work
const MCC_TRIAL_CURSE_CLOUT = [3, 8];
const MCC_TRIAL_CURSE_HARD = ['cold' => 70, 'proud' => 65, 'hot' => 55, 'kind' => 50, 'sly' => 40, 'nervy' => 25];     // in a hundred, that it makes them harder and not lonelier. Ten more with somebody at home
const MCC_TRIAL_WORDS = 3;                       // after so many mishaps somebody is kind to them
const MCC_TRIAL_TURNS = 6;                       // turns' worth of experience (resident_exp_turn()) in whatever has taught them something: a day and a half of theirs

const MCC_TRIAL_POOR_DAYS = 6;
const MCC_TRIAL_POOR = ['half' => ['Half of it', 50], 'most' => ['Nearly all of it', 90]];                    // percent
const MCC_TRIAL_POOR_LEAST = 2000;               // less than this put by is next to nothing
const MCC_TRIAL_POOR_WAYS = ['hot' => ['work', 'sell', 'borrow'], 'cold' => ['work', 'work', 'sell'], 'sly' => ['sell', 'borrow', 'work'], 'proud' => ['work', 'sell', 'work'], 'kind' => ['borrow', 'work', 'work'], 'nervy' => ['borrow', 'sell', 'work']];
const MCC_TRIAL_POOR_PLUCK = ['cold' => 50, 'proud' => 45, 'kind' => 40, 'hot' => 40, 'sly' => 35, 'nervy' => 20];       // in a hundred, that they begin again; more for work done, and for somebody at home
const MCC_TRIAL_LOAN = [5, 10];                  // one part in so many of what was lost, and no more than one in so many of what the other has
const MCC_TRIAL_REFUSE = 50;                     // in a hundred, that somebody cold or proud says no. A husband or a wife never does
const MCC_TRIAL_SELL = [4, 15, 20];              // one part in so many of their clout, at most so much of it, at a day's work for so much, and never for more than half of what was lost
const MCC_TRIAL_SUM = 500;                       // no loan or sale is for less

const MCC_TRIAL_ILL = [                          // days it goes on, minutes in bed at a time, seconds on their feet between two beds
    'cough' => ['name' => 'A few days with a cough', 'days' => 2, 'bed' => [60, 150], 'up' => [6 * 3600, 12 * 3600]],
    'fever' => ['name' => 'A proper fever', 'days' => 3, 'bed' => [180, 420], 'up' => [2 * 3600, 5 * 3600]],
    'touch' => ['name' => 'Touch and go', 'days' => 5, 'bed' => [480, 720], 'up' => [1200, 5400]],
];
const MCC_TRIAL_ILL_LOOK = [3 * 3600, 6 * 3600];           // between two looks at somebody in bed
const MCC_TRIAL_UP = 30;                         // minutes, at most, that are left of a bed when it is over

const MCC_TRIAL_CELL_DAYS = 4;
const MCC_TRIAL_CELL = ['60' => 'An hour', '180' => 'Three hours', '480' => 'Eight hours'];                   // minutes. Eight hours is what the game itself gives a president (life_fall())
const MCC_TRIAL_CELL_NAME = ['proud' => 75, 'hot' => 70, 'sly' => 65, 'cold' => 65, 'nervy' => 20, 'kind' => 15];        // in a hundred, that they come out of it with a name and not with a stain on it
const MCC_TRIAL_CELL_CLOUT = 3;                  // and one more for every hour and a half

/* ---- shared ---- */

/** A line for the room about this story. The next one of its kind each time, so that a long illness does not say the same thing twice running. */
function god_trial_beat(array &$a, string $kind, string $key, int $now, array $with = [], int $who = 0): void
{
    $all = god_words('trials')[$key];
    $n = $a['st']['said'][$key] = ($a['st']['said'][$key] ?? -1) + 1;
    $line = $all[(crc32("{$a['id']}/{$key}") + $n) % count($all)];
    god_beat($a['id'], $kind, strtr($line, array_combine(array_map(fn (string $k): string => "{{$k}}", array_keys($with)), array_map(strval(...), $with))), $who, $now);
}

function god_trial_name(?array $u): string
{
    return resident_plain((string)($u['username'] ?? 'somebody'));
}

/** One of a list, by chance. null of an empty one. */
function god_trial_any(array $all): mixed
{
    return $all ? array_values($all)[random_int(0, count($all) - 1)] : null;
}

/** Whether to leave them alone for now: on a train, in a player's fight, or somebody a player has begun to count on since. $chair: or whose gang has (god_trial_chair()). */
function god_trial_spared(int $id, bool $chair = false): bool
{
    return string_busy([$id]) || god_counted_on([$id]) !== null || ($chair && god_trial_chair($id, false) !== null);
}

/** Who they are with, and how that stands: sweet, spouse, warmth, heir, house, and as id, username, temper and near (in the same city, and free to come) whoever it is. id 0: nobody. One query. */
function god_trial_home(array $u): array
{
    global $db;
    $l = $db->row('SELECT `l`.`sweet`, `l`.`spouse`, `l`.`warmth`, `l`.`heir`, `l`.`house`, `r`.`userid` AS `id`, `r`.`temper`, `x`.`username`, `x`.`location`, `x`.`hospital`, `x`.`jail` FROM `v4_lives` AS `l` LEFT JOIN `v4_residents` AS `r` ON `r`.`userid` = IF(`l`.`spouse` > 0, `l`.`spouse`, `l`.`sweet`) AND `r`.`state` = 1
        LEFT JOIN `users` AS `x` ON `x`.`userid` = `r`.`userid` AND `x`.`user_level` = 0 WHERE `l`.`userid` = ?', [(int)$u['userid']]) ?? [];
    $out = ['temper' => (string)($l['temper'] ?? ''), 'username' => (string)($l['username'] ?? '')];
    foreach (['sweet', 'spouse', 'warmth', 'heir', 'house', 'id'] as $k) {
        $out[$k] = (int)($l[$k] ?? 0);
    }
    $out['near'] = $out['id'] > 0 && $out['username'] !== '' && (int)$l['location'] === (int)$u['location'] && (int)$l['hospital'] === 0 && (int)$l['jail'] === 0;
    return $out;
}

/** Warmer or cooler between the two of them, never as cold as what ends a marriage: that is for the two of them. */
function god_trial_warmth(int $id, int $with, int $by): void
{
    global $db;
    $db->exec('UPDATE `v4_lives` SET `warmth` = LEAST(?, GREATEST(LEAST(`warmth`, 0), `warmth` + ?)) WHERE `userid` IN (?, ?) AND (`spouse` IN (?, ?) OR `sweet` IN (?, ?))', [MCC_LIFE_WARM[1], $by, min($id, $with), max($id, $with), $id, $with, $id, $with]);
}

/** Residents of their gang who are up and in the same city, or with $anybody and no such colleague, people of about their level there. At most twenty. */
function god_trial_company(array $u, bool $anybody = false): array
{
    global $db;
    $cols = '`u`.`userid`, `u`.`username`, `u`.`level`, `r`.`temper`, `r`.`rival` FROM `users` AS `u`';
    $them = (int)$u['gang'] === 0 ? [] : $db->all("SELECT {$cols} INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` WHERE `u`.`gang` = ? AND `u`.`user_level` = 0 AND `u`.`location` = ? AND `u`.`hospital` = 0 AND `u`.`jail` = 0 AND `r`.`state` = 1 AND `u`.`userid` <> ? LIMIT 20", [(int)$u['gang'], (int)$u['location'], (int)$u['userid']]);
    return $them || !$anybody ? $them : $db->all("SELECT {$cols} FORCE INDEX (`v8_town`) INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` WHERE `u`.`location` = ? AND `u`.`user_level` = 0 AND `u`.`level` BETWEEN ? AND ? AND `u`.`hospital` = 0 AND `u`.`jail` = 0 AND `r`.`state` = 1 AND `u`.`userid` <> ? LIMIT 20",
        [(int)$u['location'], (int)$u['level'] - 5, (int)$u['level'] + 5, (int)$u['userid']]);
}

/** Whoever they cannot stand: userid, username, temper, rival, near, and feud when the two have one on. null when there is nobody. */
function god_trial_rival(array $x): ?array
{
    global $db;
    [$id, $them] = [(int)$x['u']['userid'], (int)$x['r']['rival']];
    $v = $them === 0 ? null : $db->row('SELECT `u`.`userid`, `u`.`username`, `u`.`location` = ? AND `u`.`hospital` = 0 AND `u`.`jail` = 0 AS `near`, `r`.`temper`, `r`.`rival`, COALESCE(`t`.`kind`, \'\') = \'feud\' AS `feud` FROM `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` AND `r`.`state` = 1
        LEFT JOIN `v4_resident_ties` AS `t` ON `t`.`a` = ? AND `t`.`b` = ? WHERE `u`.`userid` = ? AND `u`.`user_level` = 0', [(int)$x['u']['location'], min($id, $them), max($id, $them), $them]);
    return $v;
}

/** A little experience, for what cannot be learned at a bench. Nobody goes up a level by it: they do that in a turn of their own. */
function god_trial_learn(array $u, int $turns = MCC_TRIAL_TURNS): void
{
    global $db;
    (int)$u['level'] < 100 && $db->exec('UPDATE `users` SET `exp` = `exp` + ? WHERE `userid` = ? AND `user_level` = 0', [round($turns * resident_exp_turn((int)$u['level']), 2), (int)$u['userid']]);
}

/** Clout they lose by it, or nothing when a player has come to stand behind them since: it would be that player's word that was worth less. Returns how much it was. */
function god_trial_fall(int $id, int $n): int
{
    $n = string_backed([$id]) ? 0 : min($n, sway_of($id));
    sway_give($id, -$n);
    return $n;
}

/** Something else to want. False when they want that already. */
function god_trial_wants(array $r, string $what): bool
{
    global $db;
    $all = resident_words()['ambitions'][$what];
    return $r['ambition'] !== $what && $db->exec('UPDATE `v4_residents` SET `ambition` = ?, `goal` = ?, `got` = 0 WHERE `userid` = ? AND `state` = 1', [$what, random_int($all[2], $all[3]), (int)$r['userid']]) === 1;
}

/** Up to $most from what one of them has put by to what another has. Returns how much it was. `next` stays as it was with both: see god_take(). */
function god_trial_lend(int $from, int $level, int $to, int $most): int
{
    global $db;
    $rows = array_column($db->all('SELECT `userid`, `next` FROM `v4_resident_means` WHERE `userid` IN (?, ?) ORDER BY `userid` FOR UPDATE', [min($from, $to), max($from, $to)]), 'next', 'userid');
    if ($most <= 0 || $from === $to || !isset($rows[$from])) {
        return 0;
    }
    $p = resident_means($from, $level);
    $p['next'] = (int)$rows[$from];
    $sum = min($most, $p['saved']);
    $p['saved'] -= $sum;
    $p['worth'] = max(0, $p['worth'] - $sum);
    resident_means_keep($p);
    resident_purses([$to => $sum]);
    return $sum;
}

/** Whoever is in a bed of ours, by what it says on the card, is up within the half hour. Another bed is not touched, nor is a player. They may have gone away. */
function god_trial_up(int $id, string $why): void
{
    global $db;
    $why !== '' && $db->exec('UPDATE `users` SET `hospital` = LEAST(`hospital`, ?) WHERE `userid` = ? AND `user_level` = 0 AND `hospreason` = ?', [MCC_TRIAL_UP, $id, $why]);
}

/** Into a hospital bed. False when they are in one, or in a cell. */
function god_trial_bed(int $id, int $minutes, string $why): bool
{
    global $db;
    return $db->exec('UPDATE `users` SET `hospital` = ?, `hospreason` = ? WHERE `userid` = ? AND `user_level` = 0 AND `hospital` = 0 AND `jail` = 0', [$minutes, substr($why, 0, 255), $id]) === 1;
}

/** Why it would be players who had to do without them, or null: they run a gang with a player in it, on its doorstep, beside it in a treaty, or about to stand with it at a precinct. */
function god_trial_chair(int $id, bool $lock): ?string
{
    global $db;
    $gang = (int)$db->value('SELECT `gangID` FROM `gangs` WHERE `gangPRESIDENT` = ? LIMIT 1', [$id], 0);
    if ($gang === 0) {
        return null;
    }
    if (string_players_in([$gang], $lock) || string_asked_in([$gang], $lock)) {
        return 'They run a gang with a player in it, or one who has asked to be. It would be left without a president.';
    }
    $friends = array_map(intval(...), array_column($db->all("SELECT IF(`a` = ?, `b`, `a`) AS `them` FROM `v4_pacts` WHERE `state` = 'on' AND (`a` = ? OR `b` = ?)", [$gang, $gang, $gang]), 'them'));
    return string_besieged($gang) || string_players_in($friends, $lock) ? 'A gang with players in it is counting on theirs.' : null;
}

/* ---- a run of bad luck. st: day (of the last mishap), n (mishaps), kind (somebody was), turn (it has done its work), why (on the card) ---- */

function god_trial_curse_go(array $x, int $act, int $now): array
{
    return ['title' => god_trial_name($x['u']) . ': a run of bad luck', 'said' => god_line('trials', 'curse_said', (string)$act), 'next' => $now + random_int(1800, 3 * 3600), 'ends' => $now + MCC_TRIAL_CURSE_DAYS * 86400, 'st' => ['n' => 0, 'did' => []]];
}

/** What could go wrong for them today: only what they have. $has: saved and clout. */
function god_trial_curse_ways(array $x, array $home, array $has): array
{
    return array_keys(array_filter(['bed' => (int)$x['u']['hospital'] === 0 && (int)$x['u']['jail'] === 0, 'purse' => $has['saved'] >= MCC_TRIAL_POOR_LEAST, 'clout' => $has['clout'] >= 2 * MCC_TRIAL_CURSE_CLOUT[1], 'cool' => $home['id'] > 0 && $home['warmth'] > 0,
        'row' => (int)$x['r']['rival'] === 0 && (int)$x['u']['jail'] === 0 && (int)$x['u']['hospital'] === 0, 'dream' => (int)$x['r']['got'] > 0]));
}

function god_trial_curse_step(array &$a, int $now): int
{
    global $db;
    $id = $a['who'];
    $st = &$a['st'];
    $tomorrow = strtotime(date('Y-m-d', $now) . ' +1 day');
    $soon = $tomorrow + random_int(7 * 3600, 21 * 3600);
    if (($x = god_one($id, true)) === null) {
        return $now + 3600;
    }
    $name = god_trial_name($x['u']);
    $home = god_trial_home($x['u']);
    if ($now >= $a['ends'] - 86400) {
        empty($st['turn']) && god_trial_curse_turn($a, $x, $home, $now);
        return $a['ends'];
    }
    if (($st['day'] ?? '') === date('Y-m-d', $now)) {
        return $soon;                                    // one a day is bad luck. Two is somebody
    }
    if (god_trial_spared($id)) {
        ($st['spared'] ?? 0) === 0 && god_trial_beat($a, 'spared', 'curse_spared', $now, ['name' => $name]);
        $st['spared'] = 1;
        return $now + 4 * 3600;
    }
    if ((int)$st['n'] >= MCC_TRIAL_WORDS && empty($st['kind'])) {
        $st['kind'] = 1;
        if (god_trial_curse_friend($a, $x, $home, $now)) {
            $st['day'] = date('Y-m-d', $now);
            return min($soon, $a['ends'] - 86400);
        }
    }
    $has = array_map(intval(...), $db->row('SELECT COALESCE((SELECT `saved` FROM `v4_resident_means` WHERE `userid` = ?), 0) AS `saved`, COALESCE((SELECT `clout` FROM `v4_resident_sway` WHERE `userid` = ?), 0) AS `clout`', [$id, $id]));
    $ways = god_trial_curse_ways($x, $home, $has);
    $did = false;
    while ($ways && !$did) {
        $few = min(array_map(fn (string $w): int => 2 * ($st['did'][$w] ?? 0) + ($w === ($st['last'] ?? '') ? 3 : 0), $ways));          // what has happened least, and not what happened yesterday
        $way = god_trial_any(array_filter($ways, fn (string $w): bool => 2 * ($st['did'][$w] ?? 0) + ($w === ($st['last'] ?? '') ? 3 : 0) === $few));
        $did = god_trial_curse_does($a, $way, $x, $home, $has, $now);
        $ways = array_values(array_diff($ways, [$way]));
    }
    $st['day'] = date('Y-m-d', $now);
    if ($did) {
        $st['n']++;
        $st['last'] = $way;
        $st['did'][$way] = ($st['did'][$way] ?? 0) + 1;
    } else {
        god_trial_beat($a, 'none', 'curse_none', $now, ['name' => $name]);
    }
    return min($soon, $a['ends'] - 86400);
}

/** One mishap. False when it could not be. What it takes is taken last. */
function god_trial_curse_does(array &$a, string $way, array $x, array $home, array $has, int $now): bool
{
    global $db;
    ['u' => $u, 'r' => $r] = $x;
    [$id, $name, $city] = [$a['who'], god_trial_name($x['u']), (int)$x['u']['location']];
    $seed = "{$a['id']}/{$now}";
    switch ($way) {
        case 'bed':
            [$n, $why] = [random_int(...MCC_TRIAL_CURSE_BED), god_line('trials', 'bed_curse', $seed)];
            if (!god_trial_bed($id, $n, $why)) {
                return false;
            }
            $a['st']['why'] = $why;
            resident_news('luck', $id, god_line('trials', 'news_bed', $seed, ['n' => $n]), $city);
            god_trial_beat($a, 'bed', 'curse_bed', $now, ['name' => $name, 'n' => $n, 'why' => $why]);
            return true;
        case 'purse':
            $sum = min((int)(ordinary_day((int)$u['level']) / 2), intdiv($has['saved'] * random_int(...MCC_TRIAL_CURSE_PURSE), 100));
            if ($sum < 1 || ($took = god_take($id, (int)$u['level'], (int)$r['home'], $sum)) < 1) {
                return false;
            }
            resident_news('luck', $id, god_line('trials', 'news_purse', $seed, ['sum' => money_formatter($took)]), $city);
            god_trial_beat($a, 'purse', 'curse_purse', $now, ['name' => $name, 'sum' => money_formatter($took)]);
            $a['st']['cost'] = ($a['st']['cost'] ?? 0) + $took;
            return true;
        case 'clout':
            $n = random_int(...MCC_TRIAL_CURSE_CLOUT);
            sway_give($id, -$n);
            god_trial_beat($a, 'clout', 'curse_clout', $now, ['name' => $name, 'n' => $n]);
            return true;
        case 'cool':
            god_trial_warmth($id, $home['id'], -1);
            god_trial_beat($a, 'cool', 'curse_cool', $now, ['name' => $name, 'them' => god_trial_name($home)], $home['id']);
            return true;
        case 'row':
            $them = god_trial_any(array_filter(god_trial_company($u, true), fn (array $v): bool => !in_array((int)$v['userid'], [$home['id'], $home['heir']], true)));
            if ($them === null || !god_may_quarrel($id, (int)$them['userid'])) {
                return false;
            }
            $db->exec('UPDATE `v4_residents` SET `rival` = IF(`userid` = ?, ?, ?) WHERE `userid` IN (?, ?) AND `rival` = 0 AND `state` = 1', [$id, (int)$them['userid'], $id, $id, (int)$them['userid']]);
            resident_news('luck', $id, god_line('trials', 'news_row', $seed, ['them' => $them['username']]), $city, 1, (int)$them['userid']);
            god_trial_beat($a, 'row', 'curse_row', $now, ['name' => $name, 'them' => god_trial_name($them)], (int)$them['userid']);
            return true;
        case 'dream':
            $n = min((int)$r['got'], max(1, intdiv((int)$r['goal'], 20)));
            $db->exec('UPDATE `v4_residents` SET `got` = GREATEST(0, CAST(`got` AS SIGNED) - ?) WHERE `userid` = ?', [$n, $id]);
            god_trial_beat($a, 'dream', 'curse_dream', $now, ['name' => $name, 'n' => $n]);
            return true;
    }
    return false;
}

/** In the middle of it, somebody is kind. */
function god_trial_curse_friend(array &$a, array $x, array $home, int $now): bool
{
    $name = god_trial_name($x['u']);
    if ($home['near']) {
        god_trial_warmth($a['who'], $home['id'], 1);
        god_trial_beat($a, 'kind', 'curse_friend', $now, ['name' => $name, 'them' => god_trial_name($home)], $home['id']);
        return true;
    }
    $them = (int)$x['u']['hospital'] + (int)$x['u']['jail'] > 0 ? null : god_trial_any(array_filter(god_trial_company($x['u']), fn (array $v): bool => (int)$v['userid'] !== (int)$x['r']['rival'] && (int)$v['rival'] !== $a['who']));
    if ($them === null) {
        return false;
    }
    if (god_clout($a['who'], 2) === 0) {
        return false;
    }
    god_trial_beat($a, 'kind', 'curse_drink', $now, ['name' => $name, 'them' => god_trial_name($them), 'n' => 2], (int)$them['userid']);
    return true;
}

/** What a week like that makes of them. */
function god_trial_curse_turn(array &$a, array $x, array $home, int $now): void
{
    $id = $a['who'];
    $with = ['name' => god_trial_name($x['u']), 'n' => (int)$a['st']['n']];
    $a['st']['turn'] = 1;
    if ($with['n'] < 2) {
        return;                                          // hardly a week to speak of
    }
    if (random_int(1, 100) <= (MCC_TRIAL_CURSE_HARD[$x['r']['temper']] ?? 50) + ($home['id'] > 0 ? 10 : 0)) {
        $a['st']['came'] = 'hard';
        god_trial_learn($x['u']);
        life_note($id, 'luck', god_line('trials', 'life_hard', (string)$a['id']), 0, $home['house']);
        god_trial_beat($a, 'turn', 'curse_hard', $now, $with);
        return;
    }
    $a['st']['came'] = 'alone';
    god_trial_fall($id, MCC_TRIAL_CURSE_CLOUT[0]);
    life_note($id, 'luck', god_line('trials', 'life_alone', (string)$a['id']), 0, $home['house']);
    god_trial_beat($a, 'turn', 'curse_alone', $now, $with);
    if ($home['spouse'] === 0 && $home['id'] > 0 && $home['warmth'] <= 1) {       // two evenings in: nobody has promised anybody anything
        life_apart($id);
        god_trial_beat($a, 'left', 'curse_left', $now, ['name' => $with['name'], 'them' => god_trial_name($home)], $home['id']);
    }
}

god_power('curse', ['name' => 'Bad luck', 'line' => 'A week in which something small goes wrong every day: a ladder, a tin, a word out of place. It makes some of them harder, and some of them lonelier.', 'icon' => 'rain', 'group' => 'trial', 'harm' => true, 'days' => MCC_TRIAL_CURSE_DAYS, 'rest' => 10,
    'plan' => fn (array $x): array => ['Something goes wrong for them once a day, and never twice, for about ' . (MCC_TRIAL_CURSE_DAYS - 1) . ' days. What it is depends on what they have to lose.', 'The worst of it: ' . MCC_TRIAL_CURSE_BED[1] . ' minutes in a hospital bed, ' . MCC_TRIAL_CURSE_PURSE[1] . '% of their savings, ' . MCC_TRIAL_CURSE_CLOUT[1] . ' of clout, a quarrel, or a colder welcome at home.',
        'No chair, company or marriage is taken from them.'],
    'go' => god_trial_curse_go(...), 'step' => god_trial_curse_step(...), 'over' => function (array $a, int $now): void {
        god_trial_up($a['who'], (string)($a['st']['why'] ?? ''));
    }]);

/* ---- nothing in the tin. st: took, low (what was left), ways (still to try), work (shifts), lent [who, sum], home and others (they have had their say), turn, came ---- */

function god_trial_poor_bar(array $x, bool $lock): ?string
{
    return god_saved($x['id']) < MCC_TRIAL_POOR_LEAST ? 'They have next to nothing put by. There is no poorer to make them.' : null;
}

function god_trial_poor_plan(array $x): array
{
    [$saved, $part] = [god_saved($x['id']), MCC_TRIAL_POOR[$x['arg']][1]];
    return ['They have about ' . money_formatter($saved) . ' put by. ' . money_formatter(intdiv($saved * $part, 100)) . ' of it goes into the vault.', 'What is in their pocket is left alone, and so is any company of theirs.', 'Then they have ' . MCC_TRIAL_POOR_DAYS . ' days to show what they are made of. They may work, borrow from their own people, or sell what their name is worth.'];
}

function god_trial_poor_go(array $x, int $act, int $now): array
{
    ['id' => $id, 'u' => $u, 'r' => $r] = $x;
    resident_news('luck', $id, god_line('trials', 'news_poor', (string)$act), (int)$u['location'], $x['arg'] === 'most' ? 2 : 1);
    life_note($id, 'luck', god_line('trials', 'life_poor', (string)$act));
    $saved = god_saved($id);
    $took = god_take($id, (int)$u['level'], (int)$r['home'], intdiv($saved * MCC_TRIAL_POOR[$x['arg']][1], 100));
    $took > 0 || string_no('They have next to nothing put by. There is no poorer to make them.');
    $left = god_saved($id);
    $with = ['name' => god_trial_name($u), 'sum' => money_formatter($took), 'left' => money_formatter($left)];
    god_beat($act, 'go', god_line('trials', 'poor_go', (string)$act, $with), 0, $now);
    return ['title' => "{$with['name']}: " . ($x['arg'] === 'most' ? 'nearly all they had put by' : 'half of what they had put by') . ", {$with['sum']}", 'said' => god_line('trials', 'poor_said', (string)$act, $with), 'next' => $now + random_int(2 * 3600, 6 * 3600), 'ends' => $now + MCC_TRIAL_POOR_DAYS * 86400,
        'st' => ['took' => $took, 'low' => $left, 'ways' => MCC_TRIAL_POOR_WAYS[$r['temper']] ?? ['work', 'borrow', 'sell'], 'work' => 0, 'did' => []]];
}

function god_trial_poor_step(array &$a, int $now): int
{
    $id = $a['who'];
    $st = &$a['st'];
    if (($x = god_one($id, true)) === null) {
        return $now + 3600;
    }
    $name = god_trial_name($x['u']);
    if (empty($st['felt'])) {                            // how they take it
        $st['felt'] = 1;
        god_trial_beat($a, 'felt', 'poor_' . (isset(MCC_TRIAL_POOR_WAYS[$x['r']['temper']]) ? $x['r']['temper'] : 'cold'), $now, ['name' => $name]);
        return $now + random_int(8 * 3600, 16 * 3600);
    }
    if ($now >= $a['ends'] - 86400) {
        empty($st['turn']) && god_trial_poor_turn($a, $x, $now);
        return $a['ends'];
    }
    $next = min($a['ends'] - 86400, $now + random_int(14 * 3600, 22 * 3600));
    if ((int)$x['u']['jail'] > 0 || (int)$x['u']['hospital'] > 0 || string_busy([$id])) {
        return min($next, $now + 3 * 3600);
    }
    if (empty($st['home'])) {
        if (count($st['ways']) < 3) {                    // after the first thing they tried
            $st['home'] = 1;
            if (god_trial_poor_others($a, $x, $now)) {
                return min($a['ends'] - 86400, $now + random_int(5 * 3600, 10 * 3600));
            }
        }
    }
    $did = false;
    while ($st['ways'] && !$did) {
        $way = array_shift($st['ways']);
        $did = match ($way) {
            'borrow' => god_trial_poor_borrow($a, $x, $now),
            'sell' => god_trial_poor_sell($a, $x, $now),
            default => god_trial_poor_work($a, $x, $now),
        };
        $did && $st['did'][$way] = ($st['did'][$way] ?? 0) + 1;
    }
    if (!$did) {
        if ($st['did'] || !empty($st['none'])) {
            return $a['ends'] - 86400;
        }
        $st['none'] = 1;
        god_trial_beat($a, 'none', 'poor_none', $now, ['name' => $name]);
    }
    return $next;
}

/** Every hour there is: it teaches them something, and a part of what is in their pocket goes back in the tin. */
function god_trial_poor_work(array &$a, array $x, int $now): bool
{
    $id = $a['who'];
    $a['st']['work']++;
    god_trial_learn($x['u'], 2);
    resident_got($id, 'job');
    $sum = min(intdiv((int)$x['u']['money'], 4), $a['st']['took']);
    if ($sum >= 100 && resident_as($x['u'], fn (): bool => resident_pay($id, -$sum, 'savings'))) {
        resident_purses([$id => $sum]);
        god_trial_beat($a, 'work', 'poor_work', $now, ['name' => god_trial_name($x['u']), 'sum' => money_formatter($sum)]);
        return true;
    }
    god_trial_beat($a, 'work', 'poor_work0', $now, ['name' => god_trial_name($x['u'])]);
    return true;
}

/** From whoever they are married to, or the best off of their house. */
function god_trial_poor_borrow(array &$a, array $x, int $now): bool
{
    global $db;
    $id = $a['who'];
    $home = god_trial_home($x['u']);
    $cols = 'SELECT `u`.`userid`, `u`.`username`, `u`.`level`, `r`.`temper`, `r`.`rival`, `m`.`saved` FROM `v4_lives` AS `l` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `l`.`userid` AND `r`.`state` = 1 INNER JOIN `users` AS `u` ON `u`.`userid` = `l`.`userid` AND `u`.`user_level` = 0 INNER JOIN `v4_resident_means` AS `m` ON `m`.`userid` = `l`.`userid`';
    $may = $home['spouse'] > 0 ? $db->all("{$cols} WHERE `l`.`userid` = ?", [$home['spouse']]) : [];
    if ($home['house'] > 0 && (int)($may[0]['saved'] ?? 0) < MCC_TRIAL_SUM * MCC_TRIAL_LOAN[1]) {
        $may = $db->all("{$cols} WHERE `l`.`house` = ? AND `l`.`gone` = 0 AND `l`.`userid` <> ? ORDER BY `m`.`saved` DESC LIMIT 1", [$home['house'], $id]);
    }
    $them = $may[0] ?? null;
    if ($them === null) {
        return false;
    }
    $who = (int)$them['userid'];
    $sum = min(intdiv($a['st']['took'], MCC_TRIAL_LOAN[0]), intdiv((int)$them['saved'], MCC_TRIAL_LOAN[1]));
    if ($sum < MCC_TRIAL_SUM || god_counted_on([$who]) !== null || god_one($who, true) === null) {
        return false;
    }
    $with = ['name' => god_trial_name($x['u']), 'them' => god_trial_name($them)];
    if ($who !== $home['spouse'] && in_array($them['temper'], ['cold', 'proud'], true) && random_int(1, 100) <= MCC_TRIAL_REFUSE) {
        if (in_array($x['r']['temper'], ['hot', 'proud'], true) && god_may_quarrel($id, $who)) {                    // and that is not forgotten
            $db->exec('UPDATE `v4_residents` SET `rival` = ? WHERE `userid` = ? AND `rival` = 0', [$who, $id]);
        }
        god_trial_beat($a, 'refused', 'poor_refused', $now, $with, $who);
        return true;
    }
    if (($sum = god_trial_lend($who, (int)$them['level'], $id, $sum)) < 1) {
        return false;
    }
    $a['st']['lent'] = [$who, $sum];
    $seed = (string)$a['id'];
    resident_news('luck', $id, god_line('trials', 'news_borrow', $seed, ['them' => $them['username']]), (int)$x['u']['location'], 1, $who);
    life_note($id, 'luck', god_line('trials', 'life_borrow', $seed, ['them' => $with['them']]), $who, $home['house']);
    life_note($who, 'luck', god_line('trials', 'life_lent', $seed, ['them' => $with['name']]), $id, $home['house']);
    god_trial_beat($a, 'borrow', 'poor_borrow', $now, $with + ['sum' => money_formatter($sum)], $who);
    return true;
}

/** What people think of them, to somebody of their gang or their city who has the money for it. */
function god_trial_poor_sell(array &$a, array $x, int $now): bool
{
    global $db;
    [$id, $level] = [$a['who'], (int)$x['u']['level']];
    [$part, $most, $day] = MCC_TRIAL_SELL;
    $n = min($most, intdiv(sway_of($id), $part));
    $near = $n < 1 ? [] : array_column(god_trial_company($x['u'], true), null, 'userid');
    if (!$near) {
        return false;
    }
    $who = $db->row('SELECT `userid`, `saved` FROM `v4_resident_means` WHERE `userid` IN (' . implode(', ', array_map(intval(...), array_keys($near))) . ') ORDER BY `saved` DESC LIMIT 1');
    $them = $near[(int)($who['userid'] ?? 0)] ?? null;
    $sum = $them === null ? 0 : min((int)($n * ordinary_day($level) / $day), intdiv((int)$who['saved'], MCC_TRIAL_LOAN[1]), intdiv($a['st']['took'], 2));
    if ($sum < MCC_TRIAL_SUM || god_stands_against([(int)$them['userid']]) || god_counted_on([$id, (int)$them['userid']]) !== null || god_one((int)$them['userid'], true) === null || ($sum = god_trial_lend((int)$them['userid'], (int)$them['level'], $id, $sum)) < 1) {
        return false;
    }
    sway_give($id, -$n);
    sway_give((int)$them['userid'], $n);
    resident_news('luck', $id, god_line('trials', 'news_sell', (string)$a['id'], ['them' => $them['username']]), (int)$x['u']['location'], 1, (int)$them['userid']);
    god_trial_beat($a, 'sell', 'poor_sell', $now, ['name' => god_trial_name($x['u']), 'them' => god_trial_name($them), 'n' => $n, 'sum' => money_formatter($sum)], (int)$them['userid']);
    return true;
}

/** What they hear at home, or if there is nobody at home, from whoever cannot stand them. */
function god_trial_poor_others(array &$a, array $x, int $now): bool
{
    $home = god_trial_home($x['u']);
    $name = god_trial_name($x['u']);
    if ($home['near']) {
        $warm = $home['temper'] === 'kind' || random_int(1, 100) > (MCC_LIFE_QUARREL[$home['temper']] ?? 30) + 10;
        god_trial_warmth($a['who'], $home['id'], $warm ? 1 : -1);
        $a['st']['warm'] = $warm ? 1 : 0;
        god_trial_beat($a, 'home', $warm ? 'poor_warm' : 'poor_chill', $now, ['name' => $name, 'them' => god_trial_name($home)], $home['id']);
        return true;
    }
    $them = god_trial_rival($x);
    if ($them === null || (int)$them['near'] !== 1 || $them['temper'] === 'kind') {
        return false;
    }
    god_trial_fall($a['who'], 1);
    god_trial_beat($a, 'rival', 'poor_gloat', $now, ['name' => $name, 'them' => god_trial_name($them)], (int)$them['userid']);
    return true;
}

/** The last day of it: they have begun again, or they have not. */
function god_trial_poor_turn(array &$a, array $x, int $now): void
{
    global $db;
    $id = $a['who'];
    $st = &$a['st'];
    $st['turn'] = 1;
    $saved = god_saved($id);
    $back = intdiv(100 * max(0, $saved - $st['low']), max(1, $st['took']));
    $with = ['name' => god_trial_name($x['u']), 'sum' => money_formatter($saved)];
    [$who, $sum] = $st['lent'] ?? [0, 0];
    $them = $who > 0 ? god_one((int)$who, true) : null;
    if (random_int(1, 100) <= (MCC_TRIAL_POOR_PLUCK[$x['r']['temper']] ?? 40) + 10 * $st['work'] + 10 * ($st['warm'] ?? 0) + min(20, $back)) {
        $st['came'] = 'again';
        god_trial_learn($x['u']);
        god_clout($id, 3);
        $x['r']['ambition'] === 'fat' && god_trial_wants($x['r'], 'shop');             // dividends are for people who have something
        life_note($id, 'luck', god_line('trials', 'life_again', (string)$a['id']));
        god_trial_beat($a, 'turn', 'poor_again', $now, $with);
        if ($them !== null && god_counted_on([$id]) === null && ($paid = god_trial_lend($id, (int)$x['u']['level'], (int)$who, min((int)$sum, intdiv($saved, 3)))) > 0) {
            $st['repaid'] = $paid;
            god_trial_beat($a, 'repaid', 'poor_repaid', $now, ['name' => $with['name'], 'them' => god_trial_name($them['u']), 'sum' => money_formatter($paid)], (int)$who);
        }
        return;
    }
    $st['came'] = 'sunk';
    god_trial_fall($id, 5);
    $db->exec('UPDATE `v4_residents` SET `got` = FLOOR(`got` / 2) WHERE `userid` = ?', [$id]);
    life_note($id, 'luck', god_line('trials', 'life_sunk', (string)$a['id']));
    god_trial_beat($a, 'turn', 'poor_sunk', $now, $with);
    if ($them !== null && $them['r']['temper'] !== 'kind' && (int)$db->value('SELECT `spouse` FROM `v4_lives` WHERE `userid` = ?', [$id], 0) !== (int)$who
        && god_may_quarrel($id, (int)$who) && $db->exec('UPDATE `v4_residents` SET `rival` = ? WHERE `userid` = ? AND `rival` = 0', [$id, (int)$who]) === 1) {
        god_trial_beat($a, 'sore', 'poor_sore', $now, ['name' => $with['name'], 'them' => god_trial_name($them['u'])], (int)$who);
    }
}

god_power('poor', ['name' => 'Make them poor', 'line' => 'Most of what they have put by goes, and they have to do something about it. Some work, some borrow, and some sell the only thing they have left, which is their name.', 'icon' => 'bank', 'group' => 'trial', 'harm' => true, 'heavy' => true, 'days' => MCC_TRIAL_POOR_DAYS, 'rest' => 14, 'fields' => ['arg'],
    'options' => fn (array $x): array => array_map(fn (array $o): string => $o[0], MCC_TRIAL_POOR), 'bar' => god_trial_poor_bar(...), 'plan' => god_trial_poor_plan(...), 'go' => god_trial_poor_go(...), 'step' => god_trial_poor_step(...)]);

/* ---- ill. st: how, why (on the card), until (it is over), bed (when this bed ends), again (when they are due in the next), beds, seen (who has been), worst, well ---- */

function god_trial_ill_bar(array $x, bool $lock): ?string
{
    if ((int)$x['u']['hospital'] > 0 || (int)$x['u']['jail'] > 0) {
        return 'They are in a bed or a cell already. Wait until they are on their feet.';
    }
    return $x['arg'] === 'cough' ? null : god_trial_chair($x['id'], $lock);
}

function god_trial_ill_go(array $x, int $act, int $now): array
{
    $k = MCC_TRIAL_ILL[$x['arg']];
    $why = god_line('trials', "bed_{$x['arg']}", (string)$act);
    $n = random_int(...$k['bed']);
    god_trial_bed($x['id'], $n, $why) || string_no('They are in a bed or a cell already. Wait until they are on their feet.');
    resident_news('ill', $x['id'], god_line('trials', "news_{$x['arg']}", (string)$act), (int)$x['u']['location'], $x['arg'] === 'touch' ? 2 : 1);
    $name = god_trial_name($x['u']);
    god_beat($act, 'bed', god_line('trials', 'ill_first', (string)$act, ['name' => $name, 'n' => $n]), 0, $now);
    return ['title' => "{$name}: " . lcfirst($k['name']), 'said' => god_line('trials', "ill_said_{$x['arg']}", (string)$act), 'next' => $now + random_int(3600, 2 * 3600), 'ends' => $now + ($k['days'] + 1) * 86400,
        'st' => ['how' => $x['arg'], 'why' => $why, 'until' => $now + $k['days'] * 86400, 'bed' => $now + $n * 60, 'again' => $now + $n * 60 + random_int(...$k['up']), 'beds' => 1, 'seen' => []]];
}

function god_trial_ill_step(array &$a, int $now): int
{
    $id = $a['who'];
    $st = &$a['st'];
    $k = MCC_TRIAL_ILL[$st['how']];
    if (($x = god_one($id, true)) === null) {
        return $now + 3600;
    }
    ['u' => $u] = $x;
    $name = god_trial_name($u);
    if ($now >= $st['until']) {
        empty($st['well']) && god_trial_ill_well($a, $x, $now);
        return $a['ends'];
    }
    if ((int)$u['jail'] > 0) {
        return min($st['until'], $now + 2 * 3600);
    }
    if ((int)$u['hospital'] > 0) {
        return $u['hospreason'] === $st['why'] ? god_trial_ill_lies($a, $x, $now) : min($st['until'], $now + 2 * 3600);
    }
    if ($now < $st['bed'] && empty($st['early'])) {      // medicine, or their own two feet: residents may (resident_ward())
        $st['early'] = 1;
        $st['again'] = min($st['again'], $now + random_int(...$k['up']));
        god_trial_beat($a, 'up', 'ill_early', $now, ['name' => $name]);
    }
    if ($now < $st['again']) {
        return min($st['until'], $st['again']);
    }
    if (god_trial_spared($id, $st['how'] !== 'cough')) {     // a player may have joined the gang they run since
        empty($st['spared']) && god_trial_beat($a, 'spared', 'ill_spared', $now, ['name' => $name]);
        $st['spared'] = 1;
        return min($st['until'], $now + 3 * 3600);
    }
    $n = max(MCC_TRIAL_UP, min(random_int(...$k['bed']), intdiv($st['until'] - $now, 60)));
    if (!god_trial_bed($id, $n, $st['why'])) {
        return $now + 3600;
    }
    $st['beds']++;
    [$st['bed'], $st['again'], $st['early']] = [$now + $n * 60, $now + $n * 60 + random_int(...$k['up']), 0];
    god_trial_beat($a, 'bed', 'ill_again', $now, ['name' => $name, 'n' => $n]);
    return min($st['until'], $now + random_int(3600, 2 * 3600));
}

/** Somebody at the bedside, one thing at a time and each of them once: husband or wife, the gang, whoever cannot stand them, and if it is that bad, the worst night. */
function god_trial_ill_lies(array &$a, array $x, int $now): int
{
    global $db;
    $id = $a['who'];
    $st = &$a['st'];
    ['u' => $u, 'r' => $r] = $x;
    $name = god_trial_name($u);
    $next = min($st['until'], $now + random_int(...MCC_TRIAL_ILL_LOOK));
    $said = false;
    if ($st['how'] === 'touch' && empty($st['worst']) && $now >= $a['began'] + intdiv(2 * MCC_TRIAL_ILL['touch']['days'] * 86400, 5)) {
        $st['worst'] = 1;
        god_trial_beat($a, 'worst', 'ill_worst', $now, ['name' => $name]);
        if ((int)life_of($id)['heir'] === 0 && array_filter(life_holds($id)) && ($heir = life_pick($id)) > 0) {       // what a night like that is good for
            god_trial_beat($a, 'heir', 'ill_heir', $now, ['name' => $name, 'them' => god_trial_name(god_one($heir)['u'] ?? null)], $heir);
        }
        return $next;
    }
    foreach (['home', 'gang', 'rival'] as $who) {
        if ($said || !empty($st['seen'][$who])) {
            continue;
        }
        $st['seen'][$who] = 1;
        if ($who === 'home') {
            $home = god_trial_home($u);
            if ($said = $home['near']) {
                $st['came'] = 1;
                god_trial_warmth($id, $home['id'], 1);
                god_trial_beat($a, 'visit', 'ill_spouse', $now, ['name' => $name, 'them' => god_trial_name($home)], $home['id']);
            }
        } elseif ($who === 'gang') {
            $them = god_trial_any(array_filter(god_trial_company($u), fn (array $v): bool => (int)$v['userid'] !== (int)$r['rival'] && (int)$v['rival'] !== $id));
            if ($said = $them !== null) {
                $st['came'] = 1;
                god_clout($id, 1);
                god_trial_beat($a, 'visit', 'ill_mate', $now, ['name' => $name, 'them' => god_trial_name($them)], (int)$them['userid']);
            } elseif ($said = empty($st['came'])) {
                god_trial_beat($a, 'visit', 'ill_nobody', $now, ['name' => $name]);
            }
        } elseif (($them = god_trial_rival($x)) !== null && (int)$them['near'] === 1) {
            $said = true;
            $v = (int)$them['userid'];
            // a quarrel can end at a bedside. A feud that is on ends when it is won
            $soft = $st['how'] !== 'cough' && (int)$them['feud'] === 0 && ($them['temper'] === 'kind' || ($them['temper'] !== 'cold' && random_int(1, 3) === 1));
            if ($soft) {
                $db->exec('UPDATE `v4_residents` SET `rival` = 0 WHERE `userid` IN (?, ?) AND `rival` IN (?, ?)', [$id, $v, $id, $v]);
                $db->exec("DELETE FROM `v4_god_hearts` WHERE `who` = ? AND `heart` = ? AND `kind` = 'envy'", [$id, $v]);      // or it would be a grudge again by the evening (god_ripple_rival())
                life_note($id, 'luck', 'made it up with ' . god_trial_name($them) . ' from a hospital bed', $v);
            }
            god_trial_beat($a, $soft ? 'peace' : 'rival', $soft ? 'ill_soft' : 'ill_gloat', $now, ['name' => $name, 'them' => god_trial_name($them)], $v);
        }
    }
    return $next;
}

/** On their feet, and what it has left them with. */
function god_trial_ill_well(array &$a, array $x, int $now): void
{
    $id = $a['who'];
    $st = &$a['st'];
    $st['well'] = 1;
    $name = god_trial_name($x['u']);
    god_trial_up($id, $st['why']);
    god_trial_beat($a, 'well', "ill_well_{$st['how']}", $now, ['name' => $name]);
    if ($st['how'] === 'cough') {
        return;
    }
    resident_news('ill', $id, god_line('trials', $st['how'] === 'touch' ? 'news_alive' : 'news_well', (string)$a['id']), (int)$x['u']['location'], $st['how'] === 'touch' ? 2 : 1);
    life_note($id, 'luck', god_line('trials', "life_ill_{$st['how']}", (string)$a['id']));
    if ($st['how'] === 'touch') {
        god_trial_learn($x['u']);
        if (in_array($x['r']['ambition'], ['job', 'fat', 'lots'], true) && god_trial_wants($x['r'], 'world')) {
            god_trial_beat($a, 'want', 'ill_world', $now, ['name' => $name]);
        }
    }
}

god_power('ill', ['name' => 'Make them ill', 'line' => 'To bed with them. How bad it is, is up to you. Who comes to sit by the bed is up to the others.', 'icon' => 'heat', 'group' => 'trial', 'harm' => true, 'days' => 4, 'rest' => 10, 'fields' => ['arg'],
    'options' => fn (array $x): array => array_map(fn (array $k): string => $k['name'], MCC_TRIAL_ILL), 'bar' => god_trial_ill_bar(...),
    'plan' => function (array $x): array {
        $k = MCC_TRIAL_ILL[$x['arg']];
        return ["In and out of a hospital bed for {$k['days']} days, " . (int)round($k['bed'][0] / 60) . ' to ' . (int)round($k['bed'][1] / 60) . ' hours at a time. While they lie there they do nothing else, and nobody can fight them.',
            $x['arg'] === 'touch' ? 'It will look bad, and they will live. Nobody dies of this.' : 'Nobody dies of this, and nobody else catches it.', 'Medicine may have them up early. It will not keep them up.'];
    }, 'go' => god_trial_ill_go(...), 'step' => god_trial_ill_step(...), 'over' => function (array $a, int $now): void {
        god_trial_up($a['who'], (string)($a['st']['why'] ?? ''));
    }]);

/* ---- a cell. st: why (the charge), n (minutes), until, gang (whose chair they had), seen, out, turn, came ---- */

function god_trial_arrest_bar(array $x, bool $lock): ?string
{
    if ((int)$x['u']['hospital'] > 0 || (int)$x['u']['jail'] > 0) {
        return 'They are in a bed or a cell already. Wait until they are on their feet.';
    }
    return god_trial_chair($x['id'], $lock);
}

/** What the sergeant writes: something out of their own trade that they have not been in for lately, or failing that anything. */
function god_trial_charge(array $x): string
{
    global $db;
    $had = [(string)$x['u']['jail_reason'], ...array_column($db->all("SELECT `st` FROM `v4_god_acts` WHERE `who` = ? AND `power` = 'arrest' AND `ended` > 0 ORDER BY `id` DESC LIMIT 8", [$x['id']]), 'st')];
    $had = array_map(fn (string $s): string => str_starts_with($s, '{') ? (string)(firm_unpack_st($s)['why'] ?? '') : $s, $had);
    $all = god_words('trials');
    $new = array_diff($all['charge_' . $x['r']['trade']] ?? [], $had);
    return (string)god_trial_any($new ?: (array_diff($all['charge_any'], $had) ?: $all['charge_any']));
}

function god_trial_arrest_go(array $x, int $act, int $now): array
{
    global $db;
    ['id' => $id, 'u' => $u] = $x;
    [$n, $why, $name] = [(int)$x['arg'], god_trial_charge($x), god_trial_name($x['u'])];
    resident_jailed($id, $n, $why);
    resident_news('jail', $id, "is in a cell for {$n} minutes. The charge: {$why}", (int)$u['location'], $n >= MCC_RESIDENT_CRIME_BIG ? 2 : 1);
    god_beat($act, 'cell', god_line('trials', 'arrest_go', (string)$act, ['name' => $name, 'n' => $n, 'why' => $why]), 0, $now);
    $gang = (int)$db->value('SELECT `gangID` FROM `gangs` WHERE `gangPRESIDENT` = ? LIMIT 1', [$id], 0);
    return ['title' => "{$name}: " . lcfirst(MCC_TRIAL_CELL[$x['arg']]) . ' in a cell', 'said' => god_line('trials', 'arrest_said', (string)$act), 'next' => $now + random_int(1500, 2700), 'ends' => $now + MCC_TRIAL_CELL_DAYS * 86400, 'st' => ['why' => $why, 'n' => $n, 'until' => $now + $n * 60, 'gang' => $gang, 'seen' => []]];
}

function god_trial_arrest_step(array &$a, int $now): int
{
    global $db;
    $id = $a['who'];
    $st = &$a['st'];
    if (($x = god_one($id, true)) === null) {
        return $now + 3600;
    }
    ['u' => $u] = $x;
    $name = god_trial_name($u);
    if ($st['gang'] > 0 && $db->value('SELECT 1 FROM `gangs` WHERE `gangID` = ? AND `gangPRESIDENT` = ?', [$st['gang'], $id]) === null) {
        $st['gang'] = 0;
        $st['lost'] = 1;
        god_trial_beat($a, 'chair', 'cell_lost', $now, ['name' => $name]);
        return $now + random_int(3600, 3 * 3600);
    }
    if (empty($st['out'])) {
        if ((int)$u['jail'] > 0 && $u['jail_reason'] === $st['why']) {
            $st['until'] = $now + (int)$u['jail'] * 60;  // the clock is the cell's, not ours
            god_trial_arrest_visit($a, $x, $now);
            return min($now + random_int(3600, 2 * 3600), max($now + 300, $st['until'] + 60));
        }
        $st['out'] = $now;
        $early = $now < $st['until'] - 300;
        $by = $early ? $db->row("SELECT `n`.`a`, `v`.`username` FROM `v4_resident_news` AS `n` INNER JOIN `users` AS `v` ON `v`.`userid` = `n`.`a` WHERE `n`.`b` = ? AND `n`.`at` >= ? AND `n`.`kind` = 'jail' AND `n`.`text` LIKE 'got %' ORDER BY `n`.`at` DESC LIMIT 1", [$id, $a['began']]) : null;
        god_trial_beat($a, 'out', $by !== null ? 'cell_sprung' : ($early ? 'cell_early' : 'cell_out'), $now, ['name' => $name, 'them' => god_trial_name($by)], (int)($by['a'] ?? 0));
        return $now + random_int(12 * 3600, 20 * 3600);
    }
    if (empty($st['turn'])) {
        god_trial_arrest_turn($a, $x, $now);
        return $now + random_int(18 * 3600, 26 * 3600);
    }
    if (empty($st['after'])) {                           // and what they want now
        $st['after'] = 1;
        $new = $st['came'] === 'name' ? 'name' : 'job';
        $key = !in_array($x['r']['ambition'], ['name', 'job'], true) && god_trial_wants($x['r'], $new) ? ($new === 'name' ? 'cell_bold' : 'cell_straight') : 'cell_same';
        god_trial_beat($a, 'after', $key, $now, ['name' => $name]);
    }
    return $now + 12 * 3600;                             // somebody else may still sit down in their chair
}

/** Visiting hours: one visit at a look. */
function god_trial_arrest_visit(array &$a, array $x, int $now): void
{
    $id = $a['who'];
    $seen = &$a['st']['seen'];
    $name = god_trial_name($x['u']);
    if (empty($seen['home'])) {
        $seen['home'] = 1;
        $home = god_trial_home($x['u']);
        if ($home['near']) {
            $true = $home['temper'] === 'kind' || random_int(1, 100) > (MCC_LIFE_QUARREL[$home['temper']] ?? 30) + 10;
            god_trial_warmth($id, $home['id'], $true ? 1 : -1);
            god_trial_beat($a, 'visit', $true ? 'cell_loyal' : 'cell_sore', $now, ['name' => $name, 'them' => god_trial_name($home)], $home['id']);
            return;
        }
    }
    if (empty($seen['gang'])) {
        $seen['gang'] = 1;
        $them = god_trial_any(array_filter(god_trial_company($x['u']), fn (array $v): bool => (int)$v['userid'] !== (int)$x['r']['rival'] && (int)$v['rival'] !== $id));
        god_trial_beat($a, 'visit', $them === null ? 'cell_alone' : 'cell_mate', $now, ['name' => $name, 'them' => god_trial_name($them)], (int)($them['userid'] ?? 0));
        return;
    }
    if (empty($seen['rival'])) {
        $seen['rival'] = 1;
        $them = god_trial_rival($x);
        if ($them !== null && (int)$them['near'] === 1 && $them['temper'] !== 'kind') {
            god_trial_beat($a, 'rival', 'cell_gloat', $now, ['name' => $name, 'them' => god_trial_name($them)], (int)$them['userid']);
        }
    }
}

/** What people make of somebody who has been inside. A longer sentence is a bigger name, or a bigger stain. */
function god_trial_arrest_turn(array &$a, array $x, int $now): void
{
    $id = $a['who'];
    $st = &$a['st'];
    $st['turn'] = 1;
    $n = MCC_TRIAL_CELL_CLOUT + intdiv($st['n'], 90);
    $up = random_int(1, 100) <= (MCC_TRIAL_CELL_NAME[$x['r']['temper']] ?? 50) + ((int)$x['u']['gang'] > 0 ? 10 : 0);      // a gang thinks well of anybody who keeps quiet
    $st['came'] = $up ? 'name' : 'shame';
    if (($n = $up ? god_clout($id, $n) : god_trial_fall($id, $n)) === 0) {
        god_trial_beat($a, 'turn', 'cell_same', $now, ['name' => god_trial_name($x['u'])]);
        return;                                          // nobody thought anything of them before, either
    }
    life_note($id, 'luck', god_line('trials', $up ? 'life_name' : 'life_shame', (string)$a['id']));
    god_trial_beat($a, 'turn', $up ? 'cell_name' : 'cell_shame', $now, ['name' => god_trial_name($x['u']), 'n' => $n]);
}

god_power('arrest', ['name' => 'Have them arrested', 'line' => 'A charge out of their own trade, and a cell. Their friends may have them out again before the tea is cold. What it does for their name depends on them.', 'icon' => 'lock', 'group' => 'trial', 'harm' => true, 'heavy' => true, 'days' => MCC_TRIAL_CELL_DAYS, 'rest' => 7, 'fields' => ['arg'],
    'options' => fn (array $x): array => MCC_TRIAL_CELL, 'bar' => god_trial_arrest_bar(...),
    'plan' => fn (array $x): array => [MCC_TRIAL_CELL[$x['arg']] . " in a cell, on an ordinary charge. The city hears of it the way it hears of any arrest.", 'Friends in their gang may get them out after ' . intdiv(MCC_RESIDENT_SPRING_WAIT, 60) . ' minutes, and anybody can pay their bail.',
        'If they run a gang and have picked somebody to come after them, they may find that the chair has been filled.'],
    'go' => god_trial_arrest_go(...), 'step' => god_trial_arrest_step(...)]);
