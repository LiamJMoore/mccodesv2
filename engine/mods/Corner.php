<?php
declare(strict_types=1);

/**
 * LMCodes: the Corner. A stable of up to four fighters, found in gyms, in jail and on the street, trained, matched, made to
 * the weight and stood behind on the night with one word to say between rounds. The bouts themselves are in CornerRing.php, how
 * they are told in CornerTell.php, the pictures in CornerArt.php and everybody's names in engine/corner/people.php.
 *
 * THE CLOCK. A fight night opens at MCC_CORNER_HOUR and its bouts can be stood in for a day. Whoever does not come has their
 * bout fought without them, by the note they left with the trainer. Nothing here needs a cron: corner_tick() runs from the
 * first corner page asked for after a night opens, corner_settle() from the player's own.
 *
 * THE TOWN. Sixty or so of the game's own fighters box each other every night, in eight stables that remember who beat them.
 * They are matched against players, bet on, get old, and are replaced. A player's fighters stand on the same ladder.
 *
 * MONEY is in units of one percent of an ordinary day (phone_day()), so it stays small at every level. A fighter boxes about
 * once in two days. tools/dev/corner_sim.php --life plays a steady manager for sixty days; what it says comes to, after
 * signing, dinners and debts, with everybody busy, is under MCC_CORNER_PURSE.
 * Any dollars quoted above were measured before the pay below level 25 came down (ordinary_day() in Payday.php): there it is less
 * now, by up to two fifths. tools/dev/income.php adds up the whole game.
 */
const MCC_CORNER_HOUR = 20;                // when the doors open, by the server's clock
const MCC_CORNER_WEIGHTS = [1 => ['Bantam', 118], ['Light', 135], ['Welter', 147], ['Middle', 160], ['Heavy', 200]];
const MCC_CORNER_TIERS = ['club' => 'Club night', 'hall' => 'Fight night', 'big' => 'Big night'];
const MCC_CORNER_PLACES = [2 => 2, 4 => 3, 6 => 4];         // rooms in the player's house => how many fighters they can keep
/**
 * Units for a win, by rounds, and the percent of it for a loss.
 * Simulated with --life, for a manager with every place filled (2, 3 and 4), a fight whenever somebody is fit, even matches and two reads in
 * three right: about $920 a day at level 5, $5,600 at level 20 and $22,800 at level 50. Beside the active day in
 * tools/dev/economy.php that is 7%, 6% and 4%. Belts, grudges, tickets, fixes and callers are not in it. Sixty days played through the real
 * functions, with four fighters, callers, belts and some fixes, came to $1,300, $5,900 and $17,200. The undercard and a ticket on your own
 * would add about two and a half units a day between them: that part is reckoned, not simulated.
 */
const MCC_CORNER_PURSE = [4 => 5.0, 6 => 7.0, 8 => 9.0, 10 => 12.0, 12 => 15.0];
const MCC_CORNER_LOSER = 40;
const MCC_CORNER_FEE = ['gym' => 8.0, 'jail' => 5.0, 'street' => 2.5, 'find' => 3.0];
const MCC_CORNER_SHORT = 80;               // percent of the purse for coming in on the night
const MCC_CORNER_CARDS_A_DAY = 2;          // how many of one manager's fighters can be on the same date
const MCC_CORNER_YEAR = 14 * 86400;        // a fighter is a year older after this long
const MCC_CORNER_OLD = [31, 37];           // when it starts to tell, and when the Commission takes the licence
const MCC_CORNER_MILES = [55, 100];        // the same for the blows taken
/** What a day of each routine does, in tenths: quality => gain, and to freshness and weight. */
const MCC_CORNER_CAMP = [
    'bag' => ['name' => 'Heavy bag', 'gives' => ['power' => 30, 'chin' => 7], 'fresh' => -130, 'over' => 2, 'line' => 'Power, and a little chin'],
    'ropes' => ['name' => 'Ropes and mirrors', 'gives' => ['speed' => 30, 'craft' => 8], 'fresh' => -110, 'over' => -5, 'line' => 'Speed, and a little craft. Weight comes down'],
    'road' => ['name' => 'Road work', 'gives' => ['wind' => 32, 'heart' => 10], 'fresh' => -100, 'over' => -12, 'line' => 'Wind, and a little heart. Weight falls off'],
    'spar' => ['name' => 'Sparring', 'gives' => ['craft' => 28, 'chin' => 10, 'heart' => 10], 'fresh' => -170, 'over' => -1, 'line' => 'Craft, chin and heart. Hard on the body'],
    'rest' => ['name' => 'Feet up', 'gives' => [], 'fresh' => 420, 'over' => 6, 'line' => 'Gets fresh again. Puts on weight'],
];
const MCC_CORNER_STEP = 21600;             // training is worked out in quarters of a day
const MCC_CORNER_SPENT = 250;              // under this freshness the trainer sends them home, whatever you said
const MCC_CORNER_PADS = [10, 26];          // percent of the energy bar to hold the pads, and what it is worth
const MCC_CORNER_SUPPER = 0.5;             // units
const MCC_CORNER_BOIL = 3;                 // pounds that can be sweated off on the day. Any more, and they have missed the weight
const MCC_CORNER_MISSED = 20;              // percent off the purse for that
/**
 * The house: units on one bout, on your own fighter, bets in a day, the house's percent, and the longest price. The price does not know
 * who is in the corner. Somebody who reads it well beats the price on their own fighter, so that ticket is the smaller one.
 */
const MCC_CORNER_BET = ['cap' => 2.0, 'own' => 1.0, 'day' => 3, 'house' => 7, 'most' => 800];
const MCC_CORNER_FIX = ['level' => 4, 'chance' => 14, 'cards' => 32, 'pays' => 1.9];  // from which level, how often in a hundred, the same for somebody who plays cards, and times the purse
const MCC_CORNER_READ = [66, 82];          // how often in a hundred the trainer reads the other corner right: the one who comes with the place, and the best there is
const MCC_CORNER_HURT = ['hand' => ['A bad hand', 4], 'eye' => ['A stitched eye', 3], 'ribs' => ['Cracked ribs', 5]];
const MCC_CORNER_SELF = ['energy' => 20, 'win' => 2.6, 'lose' => 0.8, 'exp' => 1.0];     // boxing yourself: percent of the energy bar, units, and percent of the EXP for a level

function corner_people(): array
{
    static $p = null;
    return $p ??= require dirname(__DIR__) . '/corner/people.php';
}

/** So many units, in money, at a level. */
function corner_units(int $level, float $units): int
{
    return (int)round(phone_day(max(1, $level)) / 100 * $units / 5) * 5;
}

function corner_places(int $maxwill): int
{
    $n = 2;
    foreach (MCC_CORNER_PLACES as $rooms => $fighters) {
        $n = hide_rooms($maxwill) >= $rooms ? $fighters : $n;
    }
    return $n;
}

function corner_name(array $f, bool $nick = true): string
{
    return ($f['state'] ?? '') === 'self' ? $f['last'] : ($nick && $f['nick'] !== '' ? "{$f['nick']} {$f['last']}" : trim("{$f['first']} {$f['last']}"));
}

function corner_record(array $f): string
{
    return "{$f['won']}-{$f['lost']}" . ((int)$f['drawn'] > 0 ? "-{$f['drawn']}" : '');
}

function corner_age(array $f, ?int $now = null): int
{
    return intdiv(($now ?? time()) - (int)$f['born'], MCC_CORNER_YEAR);
}

/** A fighter with the numbers as numbers, and the six qualities in whole points for the ring. */
function corner_ringside(array $f): array
{
    foreach (MCC_RING_STATS as $k => $_) {
        $f[$k] = intdiv((int)$f[$k], 10);
    }
    return $f;
}

function corner_class(array $f): float
{
    return ring_class($f) / 10;
}

// ---- people

/**
 * Somebody, worked out from a number: the same number is always the same person. $class is how good they are out of a hundred,
 * $where: gym, jail, street, or house for one of the game's own. What nobody can see in them is worked out with the game's own secret
 * as well, so that it cannot be had by reading this file.
 */
function corner_make(int $seed, float $class, string $where, int $now, int $weight = 0, string $style = ''): array
{
    $p = corner_people();
    $r = art_random($seed % 100000007 + 11);
    $r(0, 9);
    $of = fn (array $list) => $list[$r(0, count($list) - 1)];
    $sex = $r(1, 100) <= 42 ? 'f' : 'm';
    $style = $style !== '' ? $style : $of(array_keys(MCC_RING_STYLES));
    $good = ['boxer' => ['speed', 'craft'], 'swarmer' => ['wind', 'heart'], 'slugger' => ['power', 'chin'], 'counter' => ['craft', 'speed'], 'mauler' => ['power', 'wind']][$style];
    $extra = ['jail' => ['power' => 5, 'heart' => 4, 'craft' => -4], 'street' => ['craft' => -7, 'chin' => 4, 'heart' => 3], 'gym' => ['craft' => 4, 'speed' => 1]][$where] ?? [];
    $f = ['seed' => $seed, 'first' => $of($p[$sex === 'f' ? 'women' : 'men']), 'nick' => $r(1, 100) <= ($where === 'house' ? 55 : 45) ? $of($p['nick']) : '', 'last' => $of($p['last']), 'sex' => $sex, 'city' => 0, 'weight' => $weight > 0 ? $weight : $r(1, count(MCC_CORNER_WEIGHTS)), 'style' => $style];
    foreach (MCC_RING_STATS as $k => $_) {
        $f[$k] = max(80, min(960, (int)round($class * 10) + (in_array($k, $good, true) ? 80 : -40) + 10 * ($extra[$k] ?? 0) + $r(-50, 50)));
    }
    $within = function (Closure $r) use ($p, $where, $class): array {
        $of = fn (array $list) => $list[$r(0, count($list) - 1)];
        return [
            'ceiling' => match ($where) { 'gym' => $r(560, 760), 'jail' => $r(540, 790), 'street' => intdiv($r(440, 860) + $r(440, 860), 2), 'find' => $r(760, 880), default => min(900, (int)round($class * 10) + $r(0, 90)) },
            'habit' => $r(1, 100) <= ($where === 'house' ? 50 : 85) ? $of(array_keys($p['habits'])) : '',
            'gift' => $r(1, 100) <= ($where === 'house' ? 40 : 65) ? $of(array_keys($p['gifts'])) : '',
        ];
    };
    $within($r);                                               // only to keep their past and their age, which come after it, what they have always been
    $f += $within(motors_random("corner|{$seed}"));
    $f['origin'] = $where === 'find' ? 'street' : $where;
    $f['past'] = $r(0, count($p['past'][$f['origin']]) - 1);
    $f['born'] = $now - ($where === 'house' ? $r(20, 33) : $r(18, 25)) * MCC_CORNER_YEAR - $r(0, MCC_CORNER_YEAR - 1);
    return $f;
}

/** What is behind them, in a sentence. */
function corner_past(array $f): string
{
    $p = corner_people()['past'][$f['origin']] ?? corner_people()['past']['house'];
    return $p[(int)$f['past'] % count($p)];
}

/** The best a quality of theirs can get: what they were born with, less what age and the blows have taken. */
function corner_cap(array $f, string $stat, int $now): int
{
    $good = array_slice(MCC_RING_STYLES[$f['style']]['leans'], 0, 1);
    $key = array_key_exists($stat, MCC_RING_PLANS[array_key_first($good)]['uses']) ? 60 : -20;
    $gone = max(0, corner_age($f, $now) - MCC_CORNER_OLD[0]) * (in_array($stat, ['speed', 'wind', 'chin'], true) ? 45 : 15) + max(0, (int)$f['miles'] - MCC_CORNER_MILES[0]) * ($stat === 'chin' ? 7 : 3);
    return max(150, min(970, (int)$f['ceiling'] + $key - $gone));
}

/**
 * The player's gym and hospital bonuses, from home, happenings, skills and the rest: ['gym' => percent, 'mend' => percent]. Asking for them is a
 * query for every part of the game that gives one, so they are kept with the manager, and asked for again ($ask) when the player does
 * something here and they are more than ten minutes old.
 */
function corner_home(int $userid, bool $ask = false): array
{
    global $db;
    static $kept = [];
    if (!isset($kept[$userid]) || $ask) {
        $m = $db->row('SELECT `gym`, `mend`, `asked_at` FROM `v4_corner_managers` WHERE `userid` = ?', [$userid]);
        if ($ask && ($m === null || (int)$m['asked_at'] < time() - 600)) {
            corner_manager($userid);
            $m = ['gym' => bonus_percent($userid, 'gym_gain'), 'mend' => bonus_percent($userid, 'hospital_time')];
            $db->exec('UPDATE `v4_corner_managers` SET `gym` = ?, `mend` = ?, `asked_at` = ? WHERE `userid` = ?', [$m['gym'], $m['mend'], time(), $userid]);
        }
        $kept[$userid] = ['gym' => (int)($m['gym'] ?? 0), 'mend' => (int)($m['mend'] ?? 0)];
    }
    return $kept[$userid];
}

/** What the player's own life does for their fighters: the bonuses above, and whoever trains them. */
function corner_help(int $userid, ?array $trainer): array
{
    return corner_home($userid) + ['trainer' => $trainer === null ? 0 : 5 + intdiv((int)$trainer['craft'], 60),
        'read' => $trainer === null ? MCC_CORNER_READ[0] : min(MCC_CORNER_READ[1], MCC_CORNER_READ[0] + 3 + intdiv((int)$trainer['craft'], 80) + ($trainer['gift'] === 'eyes' ? 3 : 0))];
}

/** One share of training in something: $n tenths for a day of it, less as they come near to the best they can be. */
function corner_learn(array $f, string $stat, float $n, array $help, int $now): float
{
    $room = max(0, min(1, (corner_cap($f, $stat, $now) - (int)$f[$stat]) / 250));
    return $n * $room * (100 + $help['gym'] + $help['trainer']) / 100 * ($f['habit'] === 'late' ? 0.75 : 1) * ($f['gift'] === 'student' ? 1.25 : 1);
}

/** Bring a fighter up to this moment: the days in camp since anybody looked. Nothing is left to luck, so looking changes nothing. */
function corner_camp(array $f, array $help, ?int $now = null): array
{
    $now ??= time();
    $steps = min(240, intdiv(max(0, $now - (int)$f['camp_at']), MCC_CORNER_STEP));
    if ($steps < 1) {
        return $f;
    }
    $got = array_fill_keys(array_keys(MCC_RING_STATS), 0.0);
    $fresh = (float)$f['fresh'];
    $over = (float)$f['over'];
    $morale = (float)$f['morale'];
    for ($i = 0; $i < $steps; $i++) {
        $at = (int)$f['camp_at'] + ($i + 1) * MCC_CORNER_STEP;
        $do = $fresh < MCC_CORNER_SPENT || (int)$f['injury_until'] > $at || (int)$f['rested_until'] > $at + 43200 ? 'rest' : $f['focus'];
        $c = MCC_CORNER_CAMP[$do] ?? MCC_CORNER_CAMP['rest'];
        foreach ($c['gives'] as $stat => $n) {
            $got[$stat] += corner_learn(array_merge($f, [$stat => $f[$stat] + $got[$stat]]), $stat, $n / 4, $help, $at);
        }
        $fresh = max(0, min(1000, $fresh + $c['fresh'] / 4 * ($do === 'rest' && $f['habit'] === 'drink' ? 0.7 : 1)));
        $over = max(-20, min(130, $over + ($c['over'] + ($f['habit'] === 'eats' ? 5 : 0)) / 4));
        $morale += ($morale < 55 ? 0.6 : ($morale > 60 ? -0.5 : 0));
    }
    foreach ($got as $stat => $n) {
        $f[$stat] = (int)$f[$stat] + (int)round($n);
    }
    $f['fresh'] = (int)round($fresh);
    $f['over'] = (int)round($over);
    $f['morale'] = (int)round(max(0, min(100, $morale)));
    $f['camp_at'] = (int)$f['camp_at'] + $steps * MCC_CORNER_STEP;
    if ((int)$f['injury_until'] > 0 && (int)$f['injury_until'] <= $now) {
        $f['injury'] = '';
        $f['injury_until'] = 0;
    }
    return $f;
}

const MCC_CORNER_KEEPS = ['power', 'speed', 'chin', 'wind', 'craft', 'heart', 'miles', 'form', 'morale', 'trust', 'fresh', 'over', 'focus', 'camp_at', 'pads_day', 'supper_day', 'injury', 'injury_until', 'rested_until', 'booked', 'standing', 'won', 'lost', 'drawn', 'kos', 'streak', 'earned', 'state', 'userid', 'stable'];

function corner_keep(array $f): void
{
    global $db;
    foreach (['morale' => 100, 'trust' => 100, 'fresh' => 1000, 'miles' => 999] as $k => $most) {
        $f[$k] = max(0, min($most, (int)$f[$k]));
    }
    $f['form'] = max(-10, min(10, (int)$f['form']));
    $set = array_intersect_key($f, array_flip(MCC_CORNER_KEEPS));
    $db->exec('UPDATE `v4_corner_fighters` SET ' . implode(', ', array_map(fn (string $k): string => "`{$k}` = ?", array_keys($set))) . ' WHERE `id` = ?', [...array_values($set), $f['id']]);
}

/** A player's side of it. Made the first time it is asked for. */
function corner_manager(int $userid, bool $lock = false): array
{
    global $db;
    $sql = 'SELECT * FROM `v4_corner_managers` WHERE `userid` = ?' . ($lock ? ' FOR UPDATE' : '');
    $m = $db->row($sql, [$userid]);
    if ($m === null) {
        $db->run("INSERT IGNORE INTO `v4_corner_managers` (`userid`, `seen`, `made`) VALUES (?, '', ?)", [$userid, time()]);
        $m = $db->row($sql . ($lock ? '' : ' FOR UPDATE'), [$userid]);          // made this instant by another of their windows: only a locking read sees that
    }
    return $m;
}

/** Everybody who is with a player: ['stable' => fighters by id, brought up to now, 'trainer', 'door', 'self' => row or null, 'help']. */
function corner_stable(int $userid): array
{
    global $db;
    $out = ['stable' => [], 'trainer' => null, 'door' => null, 'self' => null];
    $rows = $db->all("SELECT * FROM `v4_corner_fighters` WHERE `userid` = ? AND `state` IN ('own', 'trainer', 'door', 'self') ORDER BY `id`", [$userid]);
    foreach ($rows as $f) {
        if ($f['state'] !== 'own') {
            $out[$f['state']] = $f;
        }
    }
    $out['help'] = corner_help($userid, $out['trainer']);
    foreach ($rows as $f) {
        if ($f['state'] === 'own') {
            $out['stable'][(int)$f['id']] = corner_camp($f, $out['help']);
        }
    }
    return $out;
}

/**
 * Change one of a player's own fighters. The player's row is the lock. $work gets the fighter as they are now and the player's
 * row (level, money, energy, city...), and returns the fighter to keep, or a string saying why not.
 */
function corner_change(int $userid, int $id, callable $work): ?string
{
    global $db;
    $why = null;
    $db->attempt(function () use ($db, $userid, $id, $work, &$why): bool {
        $me = $db->row('SELECT `userid`, `username`, `level`, `money`, `energy`, `maxenergy`, `maxwill`, `location`, `jail`, `hospital` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $f = $db->row("SELECT * FROM `v4_corner_fighters` WHERE `id` = ? AND `userid` = ? AND `state` = 'own' FOR UPDATE", [$id, $userid]);
        if ($f === null) {
            $why = 'Nobody by that name trains here.';
            return false;
        }
        $trainer = $db->row("SELECT * FROM `v4_corner_fighters` WHERE `userid` = ? AND `state` = 'trainer' LIMIT 1", [$userid]);
        $new = $work(corner_camp($f, corner_help($userid, $trainer)), $me, corner_help($userid, $trainer));
        if (is_string($new)) {
            $why = $new;
            return false;
        }
        corner_keep($new);
        return true;
    });
    return $why;
}

// ---- finding them

/** Who is about today, in the city where the player is: [slot => a person, with 'fee' in units and 'where']. */
function corner_prospects(int $userid, int $city, array $m, bool $jailed = false, ?int $now = null): array
{
    $now ??= time();
    $out = [];
    $class = ['gym' => 31, 'jail' => 30, 'street' => 26, 'find' => 33];
    foreach (['gym', 'jail', 'street'] + ((int)$m['find_seed'] > 0 ? [3 => 'find'] : []) as $where) {
        $seed = $where === 'find' ? (int)$m['find_seed'] : crc32("{$userid}|{$city}|" . date('Ymd', $now) . "|{$where}");
        $f = corner_make($seed, $class[$where], $where, strtotime('today', $now));
        $fee = MCC_CORNER_FEE[$where];
        $why = '';
        if ($where === 'gym' && (int)$m['honour'] <= -40) {
            $why = 'The gym has asked you, politely, not to call.';
        } elseif ($where === 'gym' && (int)$m['honour'] >= 40) {
            $fee *= 0.75;
        } elseif ($where === 'jail') {
            $fee = $jailed ? 0 : ((int)$m['mob'] >= 25 ? $fee / 2 : $fee);         // from the next bunk, or by way of a friend
        }
        $out[$where] = $f + ['fee' => $fee, 'where' => $where, 'why' => $why, 'city' => $city];
    }
    return $out;
}

/** Two or three things you would notice about somebody, best and worst first. On the street you see less, and you may be wrong. */
function corner_looks(array $f): array
{
    $looks = corner_people()['looks'];
    $s = array_intersect_key($f, MCC_RING_STATS);
    asort($s);
    $keys = array_keys($s);
    $low = $keys[0];
    $top = $keys[count($keys) - 1];
    return ['street' => [$looks[$top][1]], 'jail' => [$looks[$top][1], $looks[$low][0]], 'gym' => [$looks[$top][1], $looks[$keys[count($keys) - 2]][1], $looks[$low][0]]][$f['origin']] ?? [$looks[$top][1]];
}

/** Sign somebody. Null, or why not; $new is their id. */
function corner_sign_up(int $userid, string $where, int &$new = 0, int &$cost = 0): ?string
{
    global $db;
    $why = null;
    $db->attempt(function () use ($db, $userid, $where, &$new, &$cost, &$why): bool {
        $me = $db->row('SELECT `level`, `maxwill`, `location`, `jail`, `hospital` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $m = corner_manager($userid, true);
        $who = corner_prospects($userid, (int)$me['location'], $m, (int)$me['jail'] > 0)[$where] ?? null;
        $have = $db->all("SELECT `seed` FROM `v4_corner_fighters` WHERE `userid` = ? AND `state` = 'own'", [$userid]);
        $why = match (true) {
            $who === null => 'There is nobody like that about.',
            $who['why'] !== '' => $who['why'],
            (int)$me['jail'] > 0 && $where !== 'jail' => 'You are in a cell. The only people you can sign are in it with you.',
            count($have) >= corner_places((int)$me['maxwill']) => 'You have nowhere to put them. A bigger house has more beds in it.',
            $db->value('SELECT 1 FROM `v4_corner_fighters` WHERE `userid` = ? AND `seed` = ? LIMIT 1', [$userid, $who['seed']]) !== null => 'You have signed them already.',
            default => null,
        };
        if ($why !== null) {
            return false;
        }
        $cost = corner_units((int)$me['level'], $who['fee']);
        if (!wallet_take($userid, 'money', $cost)) {
            $why = 'You need ' . money_formatter($cost) . ' on you.';
            return false;
        }
        unset($who['fee'], $who['where'], $who['why']);
        $new = $db->insert('v4_corner_fighters', ['userid' => $userid, 'state' => 'own', 'standing' => (int)round(corner_class($who) * 10), 'trust' => (int)$me['jail'] > 0 ? 65 : 40, 'camp_at' => time(), 'signed' => time()] + $who);
        if ($where === 'find') {
            $db->exec('UPDATE `v4_corner_managers` SET `find_seed` = 0 WHERE `userid` = ?', [$userid]);
        }
        return true;
    });
    return $why;
}

// ---- looking after them

function corner_routine(int $userid, int $id, string $focus): ?string
{
    return corner_change($userid, $id, fn (array $f): array|string => !isset(MCC_CORNER_CAMP[$focus]) ? 'There is no such thing in this gym.' : ['focus' => $focus] + $f);
}

/** Hold the pads: your energy, once a day for each of them, for a quality you choose. */
function corner_pads(int $userid, int $id, string $stat, float &$got = 0, int &$cost = 0): ?string
{
    return corner_change($userid, $id, function (array $f, array $me, array $help) use ($userid, $stat, &$got, &$cost): array|string {
        if (!in_array($stat, ['power', 'speed', 'wind', 'craft'], true)) {
            return 'You cannot teach that with a pair of pads.';
        }
        $today = (int)date('Ymd');
        $cost = max(1, (int)ceil((int)$me['maxenergy'] * MCC_CORNER_PADS[0] / 100));
        $why = match (true) {
            (int)$me['jail'] > 0 || (int)$me['hospital'] > 0 => 'Not from in there.',
            (int)$f['pads_day'] === $today => 'You have done the pads today. Your wrists agree.',
            (int)$f['injury_until'] > time() => 'Not while there is something wrong with them.',
            (int)$f['fresh'] < 150 => 'They can hardly lift their hands. Let them rest.',
            !bar_spend($userid, 'energy', $cost) => "It takes {$cost} energy.",
            default => null,
        };
        if ($why !== null) {
            return $why;
        }
        $got = max(1, round(corner_learn($f, $stat, MCC_CORNER_PADS[1], $help, time())));
        return [$stat => (int)$f[$stat] + (int)$got, 'pads_day' => $today, 'trust' => (int)$f['trust'] + 2, 'fresh' => (int)$f['fresh'] - 30] + $f;
    });
}

/** Take them to supper: good for the spirits, bad for the scales. */
function corner_supper(int $userid, int $id, int &$cost = 0): ?string
{
    return corner_change($userid, $id, function (array $f, array $me) use ($userid, &$cost): array|string {
        $today = (int)date('Ymd');
        if ((int)$f['supper_day'] === $today) {
            return 'They have eaten. They would eat again, which is why you should not.';
        }
        if ((int)$me['jail'] > 0 || (int)$me['hospital'] > 0) {
            return 'Not from in there.';
        }
        $cost = corner_units((int)$me['level'], MCC_CORNER_SUPPER);
        return !wallet_take($userid, 'money', $cost) ? 'You need ' . money_formatter($cost) . ' on you.' : ['supper_day' => $today, 'morale' => (int)$f['morale'] + 10, 'trust' => (int)$f['trust'] + 2, 'over' => (int)$f['over'] + 8] + $f;
    });
}

/** The end of a career: 'trainer', 'door' (of your place), or 'gone', home. Whoever had the job goes home with thanks. */
function corner_hang_up(int $userid, int $id, string $as): ?string
{
    global $db;
    return corner_change($userid, $id, function (array $f) use ($db, $userid, $as): array|string {
        if (!in_array($as, ['trainer', 'door', 'gone'], true)) {
            return 'There is no such job.';
        }
        if ((int)$f['booked'] > 0) {
            return 'There is a contract out with that name on it. After the fight.';
        }
        if ($as !== 'gone' && (int)$f['won'] + (int)$f['lost'] + (int)$f['drawn'] < 5) {
            return 'Nobody listens to somebody with fewer than five bouts behind them.';
        }
        if ($as !== 'gone') {
            $db->exec("UPDATE `v4_corner_fighters` SET `state` = 'gone' WHERE `userid` = ? AND `state` = ?", [$userid, $as]);
        }
        $db->exec('UPDATE `v4_corner_belts` SET `fighter` = 0 WHERE `fighter` = ?', [$f['id']]);
        return ['state' => $as] + $f;
    });
}

/** Whoever is on the door helps the player keep on their feet; a trainer helps nobody but the fighters. */
function corner_bonus(int $userid, string $kind): int
{
    return $kind === 'fight_guard' ? (int)outfit_beside($userid)['door'] : 0;
}

bonus_provide('corner_bonus', 'Whoever is on your door', 'outfit.php');

// ---- the calendar

/**
 * The fight nights from a date on: [['card' => 20260131, 'slot', 'city', 'tier', 'hall', 'line', 'opens', 'closes'], ...]. Worked out
 * from the date. The Tin Hall, in the city where everybody starts, has one every night; another city has one each night too, in
 * turn, and on Saturdays there is a big one.
 */
function corner_nights(int $from, int $days): array
{
    $cities = once('corner_cities', function (): array {
        global $db;
        return $db->all('SELECT `cityid`, `cityname`, `cityminlevel` FROM `cities` ORDER BY `cityminlevel`, `cityid`');
    });
    $halls = corner_people()['halls'];
    $names = array_keys($halls);
    $out = [];
    for ($d = 0; $d < $days; $d++) {
        $day = strtotime(date('Y-m-d', $from) . " +{$d} day");
        $n = intdiv((int)strtotime(date('Y-m-d', $day) . ' 00:00:00 UTC'), 86400);
        $big = (int)date('N', $day) === 6;
        $on = [['club', $cities[0]]];
        $rest = array_slice($cities, 1) ?: $cities;
        $on[] = ['hall', $rest[$n % count($rest)]];
        $low = array_values(array_filter($rest, fn (array $c): bool => (int)$c['cityminlevel'] <= 22)) ?: $rest;
        $near = $low[($big ? intdiv($n, 7) : $n) % count($low)];
        if ($big || $near !== $on[1][1]) {
            $on[] = [$big ? 'big' : 'hall', $near];        // the near end of the line has more of them
        }
        foreach ($on as $slot => [$tier, $c]) {
            $hall = $tier === 'club' ? '' : $names[((int)$c['cityid'] * 5 + ($tier === 'big' ? 3 : 0)) % count($names)];
            $opens = strtotime(date('Y-m-d', $day) . sprintf(' %02d:00', MCC_CORNER_HOUR));
            $out[] = ['card' => (int)date('Ymd', $day), 'slot' => $slot, 'city' => (int)$c['cityid'], 'town' => (string)$c['cityname'], 'level' => (int)$c['cityminlevel'], 'tier' => $tier, 'hall' => $hall === '' ? corner_people()['club']['name'] : $hall,
                'line' => $hall === '' ? corner_people()['club']['line'] : $halls[$hall], 'opens' => $opens, 'closes' => $opens + 86400];
        }
    }
    return $out;
}

/** The nights that are open now or still to come. */
function corner_ahead(int $days = 6, ?int $now = null): array
{
    $now ??= time();
    return array_values(array_filter(corner_nights($now - 86400, $days + 1), fn (array $c): bool => $c['closes'] > $now));
}

function corner_night(int $card, int $slot, ?int $now = null): ?array
{
    foreach (corner_ahead(7, $now) as $c) {
        if ($c['card'] === $card && $c['slot'] === $slot) {
            return $c;
        }
    }
    return null;
}

// ---- matches

/**
 * The chance that a beats b, by the bookmaker's reckoning: how good they are, how their styles meet, how they come, and how long it
 * is. The figures are fitted to the ring by tools/dev/corner_sim.php --book, which also says how far out they are.
 */
const MCC_CORNER_SLOPE = [4 => 0.200, 6 => 0.226, 8 => 0.248, 10 => 0.265, 12 => 0.280];
const MCC_CORNER_STYLES = [
    'boxer' => ['boxer' => 0, 'swarmer' => -0.25, 'slugger' => 0.85, 'counter' => 0.40, 'mauler' => -0.45],
    'swarmer' => ['boxer' => 0.25, 'swarmer' => 0, 'slugger' => -0.55, 'counter' => -0.70, 'mauler' => -0.10],
    'slugger' => ['boxer' => -0.85, 'swarmer' => 0.55, 'slugger' => 0, 'counter' => -1.10, 'mauler' => 0.25],
    'counter' => ['boxer' => -0.40, 'swarmer' => 0.70, 'slugger' => 1.10, 'counter' => 0, 'mauler' => -0.65],
    'mauler' => ['boxer' => 0.45, 'swarmer' => 0.10, 'slugger' => -0.25, 'counter' => 0.65, 'mauler' => 0],
];

function corner_chance(array $a, array $b, int $rounds, int $a_home = 0, int $b_home = 0): int
{
    $worth = function (array $f, int $home): float {
        return corner_class($f) + ((int)$f['morale'] - 50) * 0.06 + (int)$f['form'] * 0.25 + $home * 1.5 - (1000 - (int)$f['fresh']) / 10 * 0.055 - max(0, min(MCC_CORNER_BOIL, (int)$f['over'] / 10)) * 0.7;
    };
    $z = ($worth($a, $a_home) - $worth($b, $b_home)) * (MCC_CORNER_SLOPE[$rounds] ?? 0.25) + MCC_CORNER_STYLES[$a['style']][$b['style']] * (0.7 + $rounds / 26);
    return (int)round(max(40, min(960, 1000 / (1 + exp(-$z)))));
}

/**
 * What the house reckons a manager's own fighter is worth: as they will be if they have their feet up from now until the doors open. A match
 * is often made while they are still sore from the last one, and by the night they are not. Never less than when the match was made.
 */
function corner_own_chance(array $b, array $people, ?int $now = null): int
{
    $f = $people['a'];
    $steps = (int)ceil(max(0, (int)$b['opens'] - ($now ?? time())) / MCC_CORNER_STEP);
    $ready = ['fresh' => min(1000, (int)$f['fresh'] + intdiv(MCC_CORNER_CAMP['rest']['fresh'] * $steps, 4)), 'over' => (int)$f['over'] + intdiv(MCC_CORNER_CAMP['road']['over'] * $steps, 4)] + $f;
    return max((int)$b['chance'], corner_chance($ready, $people['b'], (int)$b['rounds'], 0, (int)$people['b']['city'] === (int)$b['city'] ? 1 : 0));
}

/** What a hundred on somebody comes back as, stake included, from their chance in a thousand. */
function corner_pays(int $chance): int
{
    return (int)max(103, min(MCC_CORNER_BET['most'], floor((100 - MCC_CORNER_BET['house']) * 1000 / max(1, $chance))));
}

/** One of the game's own as they would turn up: they are kept simply, and are always in fair shape. */
function corner_opponent(array $f): array
{
    return ['fresh' => 900, 'over' => 0] + $f;
}

/**
 * Who a fighter can be matched with on a night: up to three, from the one they should beat to the one they should not. Each is
 * ['pick' => a key to sign by, 'who' => row, 'rounds', 'chance', 'purse' in units, 'belt', 'grudge']. The same until something changes.
 */
function corner_offers(array $f, array $night, array $m, array $feuds, array $belts, ?int $now = null): array
{
    global $db;
    $now ??= time();
    $standing = (int)$f['standing'];
    if (($night['tier'] === 'hall' && $standing < 300) || ($night['tier'] === 'big' && $standing < 420)) {
        return [];
    }
    $rounds = match ($night['tier']) { 'club' => $standing < 360 ? 4 : 6, 'hall' => $standing < 480 ? 6 : 8, default => $standing < 560 ? 8 : 10 };
    $all = $db->all("SELECT * FROM `v4_corner_fighters` WHERE `weight` = ? AND `state` = 'house' AND `booked` = 0 AND `rested_until` <= ? AND `standing` BETWEEN ? AND ? ORDER BY CRC32(CONCAT(`id`, ?)) LIMIT 14",
        [$f['weight'], $night['opens'], $standing - 160, $standing + 170, "|{$f['id']}|{$night['card']}"]);
    $at = fn (array $o): int => corner_chance($f, corner_opponent($o), $rounds, 0, (int)$o['city'] === $night['city'] ? 1 : 0);
    $pool = [];
    foreach ($all as $o) {
        if ($o['last'] === $f['last']) {                       // or nobody could follow the telling
            continue;
        }
        $pool[] = ['pick' => 'h' . $o['id'], 'who' => $o, 'chance' => $at($o)];
    }
    foreach ([-7, -1, 4] as $i => $gap) {                      // and somebody off the train, if the town has nobody
        $seed = crc32("{$f['id']}|{$night['card']}|{$night['slot']}|{$i}");
        $o = corner_make($seed, max(12, corner_class($f) + $gap), 'house', strtotime('today', $now), (int)$f['weight']) + ['id' => 0, 'stable' => 0, 'state' => 'house', 'fresh' => 900, 'over' => 0, 'morale' => 50, 'form' => 0, 'standing' => max(100, (int)round((corner_class($f) + $gap) * 10)), 'trust' => 40, 'streak' => 0, 'kos' => 0, 'drawn' => 0, 'miles' => 10];
        if ($o['last'] === $f['last']) {
            $o['last'] = $o['last'] === 'Marsh' ? 'Pell' : 'Marsh';
        }
        $n = 3 + $seed % 14;
        $o['won'] = (int)round($n * (0.32 + $i * 0.12));
        $o['lost'] = $n - $o['won'];
        $o['kos'] = intdiv($o['won'], 3);
        $pool[] = ['pick' => 'j' . $i, 'who' => $o, 'chance' => $at($o) - 0.4];             // the town's own come first
    }
    $out = [];
    foreach ([660, 510, 350] as $want) {
        usort($pool, fn (array $x, array $y): int => abs($x['chance'] - $want) + ($x['who']['stable'] ? 0 : 60) <=> abs($y['chance'] - $want) + ($y['who']['stable'] ? 0 : 60));
        $out[] = array_shift($pool);
    }
    usort($out, fn (array $x, array $y): int => $y['chance'] <=> $x['chance']);
    // a belt, if there is one to be had: yours to defend, or somebody's to take
    $belt = $night['tier'] === 'club' ? '' : ($night['tier'] === 'big' ? 'crown' : 'tin');
    $champ = $belt === '' ? null : ($belts[(int)$f['weight']][$belt] ?? null);
    if ($champ !== null) {
        $long = $belt === 'crown' ? 10 : 8;
        if ((int)$champ['fighter'] === (int)$f['id']) {
            $out[2] = ['belt' => $belt, 'rounds' => $long] + $out[2];
        } elseif ($champ['state'] === 'house' && (int)$champ['booked'] === 0 && (int)$champ['rested_until'] <= $night['opens']
            && ($belt === 'tin' ? $standing >= 330 && $standing <= 520 : corner_rank((int)$f['weight'], $standing) <= ((int)$m['honour'] >= 20 ? 7 : ((int)$m['honour'] <= -40 ? 3 : 5)))) {
            $out = array_values(array_filter($out, fn (array $o): bool => (int)$o['who']['id'] !== (int)$champ['fighter']));
            $out[2] = ['pick' => 'h' . $champ['fighter'], 'who' => $champ['row'], 'belt' => $belt, 'rounds' => $long, 'chance' => corner_chance($f, corner_opponent($champ['row']), $long, 0, (int)$champ['row']['city'] === $night['city'] ? 1 : 0)];
        }
    }
    foreach ($out as $i => $o) {
        $o += ['belt' => '', 'rounds' => $rounds];
        $o['chance'] = (int)round($o['chance']);
        $o['grudge'] = (int)$o['who']['stable'] > 0 && (int)($feuds[(int)$o['who']['stable']]['grudge'] ?? 0) >= 30;
        $o['purse'] = MCC_CORNER_PURSE[$o['rounds']] * (0.72 + (1000 - $o['chance']) / 1700) * ($f['gift'] === 'crowd' ? 1.15 : 1) * ($o['grudge'] ? 1.25 : 1) * ($o['belt'] !== '' ? 1.5 : 1) * (1 + max(-100, min(100, (int)$m['honour'])) / 600) * ($night['opens'] <= $now ? MCC_CORNER_SHORT / 100 : 1);
        $out[$i] = $o;
    }
    return $out;
}

/** Where a standing comes at a weight: 1 is the top. */
function corner_rank(int $weight, int $standing): int
{
    global $db;
    return once("corner_rank_{$weight}_{$standing}", fn (): int => 1 + (int)$db->value("SELECT COUNT(*) FROM `v4_corner_fighters` WHERE `weight` = ? AND `state` IN ('house', 'own') AND `standing` > ?", [$weight, $standing]));
}

/** Every belt and who has it: [weight => ['tin' => ['fighter', 'since', 'defended', 'row' => the fighter, ...], 'crown' => ...]]. */
function corner_belts(): array
{
    global $db;
    return once('corner_belts', function () use ($db): array {
        $out = [];
        foreach ($db->all('SELECT `t`.`weight` AS `at`, `t`.`belt`, `t`.`fighter`, `t`.`since`, `t`.`defended`, `t`.`last` AS `last_def`, `f`.*, `u`.`username` FROM `v4_corner_belts` AS `t` INNER JOIN `v4_corner_fighters` AS `f` ON `f`.`id` = `t`.`fighter` LEFT JOIN `users` AS `u` ON `u`.`userid` = `f`.`userid` ORDER BY `t`.`weight`') as $r) {
            $out[(int)$r['at']][$r['belt']] = ['fighter' => (int)$r['fighter'], 'since' => (int)$r['since'], 'defended' => (int)$r['defended'], 'last' => (int)$r['last_def'], 'state' => $r['state'], 'booked' => (int)$r['booked'], 'rested_until' => (int)$r['rested_until'], 'username' => $r['username'], 'row' => $r];
        }
        return $out;
    });
}

function corner_feuds(int $userid): array
{
    global $db;
    return once("corner_feuds_{$userid}", fn (): array => array_column($db->all('SELECT * FROM `v4_corner_feuds` WHERE `userid` = ?', [$userid]), null, 'stable'));
}

function corner_grudge(int $userid, int $stable, int $by, int $won = 0, int $lost = 0): void
{
    global $db;
    if ($stable > 0 && $userid > 0) {
        $db->run('INSERT INTO `v4_corner_feuds` (`userid`, `stable`, `grudge`, `won`, `lost`, `at`) VALUES (?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE `grudge` = GREATEST(-100, LEAST(100, `grudge` + ?)), `won` = `won` + VALUES(`won`), `lost` = `lost` + VALUES(`lost`), `at` = VALUES(`at`)', [$userid, $stable, max(-100, min(100, $by)), $won, $lost, time(), $by]);
    }
}

/** Why somebody cannot be put on a night, or null. */
function corner_unfit(array $f, array $night, ?int $now = null): ?string
{
    $now ??= time();
    return match (true) {
        (int)$f['booked'] > 0 => 'They have a fight already.',
        corner_age($f, $now) >= MCC_CORNER_OLD[1] || (int)$f['miles'] >= MCC_CORNER_MILES[1] => 'The Commission has taken the licence away. It is time to hang them up.',
        (int)$f['injury_until'] > $night['opens'] => 'They will not have mended by then.',
        (int)$f['rested_until'] > max($now, $night['opens']) => 'The Commission makes them rest until ' . date('l H:i', (int)$f['rested_until']) . '.',
        default => null,
    };
}

/** Take a match. Null, or why not; $bout is its number. */
function corner_book(int $userid, int $id, int $card, int $slot, string $pick, int &$bout = 0): ?string
{
    global $db;
    $m = corner_manager($userid);
    $feuds = corner_feuds($userid);
    $belts = corner_belts();
    return corner_change($userid, $id, function (array $f, array $me) use ($db, $userid, $card, $slot, $pick, $m, $feuds, $belts, &$bout): array|string {
        $now = time();
        $night = corner_night($card, $slot, $now);
        if ($night === null || $night['closes'] < $now + 1800) {
            return 'That night is over.';
        }
        if ($night['level'] > (int)$me['level'] && $night['city'] !== (int)$me['location']) {
            return "Nobody in {$night['town']} would know you from the hat stand. Come back at level {$night['level']}.";
        }
        $why = corner_unfit($f, $night, $now);
        if ($why !== null) {
            return $why;
        }
        if ((int)$db->value("SELECT COUNT(*) FROM `v4_corner_bouts` WHERE `card` = ? AND ((`a_user` = ? AND `a` <> 0) OR `b_user` = ?) AND `state` <> 'off' AND `slot` < 9", [$card, $userid, $userid]) >= MCC_CORNER_CARDS_A_DAY) {
            return 'You have ' . MCC_CORNER_CARDS_A_DAY . ' on that date already, and only one pair of hands.';
        }
        foreach (corner_offers($f, $night, $m, $feuds, $belts, $now) as $o) {
            if ($o['pick'] !== $pick) {
                continue;
            }
            $them = $o['who'];
            if ((int)$them['id'] === 0) {                      // off the train, and here to stay. If they were signed before and it was called off, they are still about
                $them['id'] = (int)$db->value("SELECT `id` FROM `v4_corner_fighters` WHERE `weight` = ? AND `state` = 'house' AND `standing` = ? AND `seed` = ? AND `stable` = 0 AND `booked` = 0 AND `won` = ? AND `lost` = ? AND `drawn` = 0 LIMIT 1", [$them['weight'], $them['standing'], $them['seed'], $them['won'], $them['lost']], 0);
            }
            if ((int)$them['id'] === 0) {
                $row = array_diff_key($them, ['id' => 1]);
                $them['id'] = $db->insert('v4_corner_fighters', ['booked' => $card, 'camp_at' => $now, 'signed' => $now] + $row);
            } elseif ($db->exec("UPDATE `v4_corner_fighters` SET `booked` = ? WHERE `id` = ? AND `booked` = 0 AND `state` = 'house'", [$card, $them['id']]) !== 1) {
                return 'Somebody else has just signed that one.';
            }
            $purse = corner_units((int)$me['level'], $o['purse']);
            // somebody may already know how they would like it to come out. Not within a week of this manager calling something off, on whatever card, which is as far ahead as the cards go: he does not come round twice
            $again = $db->value("SELECT 1 FROM `v4_corner_bouts` WHERE `a_user` = ? AND `state` = 'off' AND `done_at` > ? AND `slot` < 9 LIMIT 1", [$userid, $now - 7 * 86400]) !== null;
            $odds = $f['habit'] === 'cards' ? MCC_CORNER_FIX['cards'] : MCC_CORNER_FIX['chance'];
            $fix = !$again && $o['belt'] === '' && $o['rounds'] >= 4 && (int)$me['level'] >= MCC_CORNER_FIX['level'] && $o['chance'] >= 420 && random_int(1, 100) <= $odds;
            $bout = $db->insert('v4_corner_bouts', ['card' => $card, 'slot' => $slot, 'city' => $night['city'], 'tier' => $night['tier'], 'opens' => $night['opens'], 'closes' => $night['closes'], 'weight' => $f['weight'], 'rounds' => $o['rounds'], 'a' => $f['id'], 'b' => $them['id'], 'a_user' => $userid,
                'belt' => $o['belt'], 'grudge' => $o['grudge'] ? 1 : 0, 'purse' => $purse, 'chance' => $o['chance'], 'fix' => $fix ? 'offered' : '', 'fix_round' => $fix ? random_int(2, $o['rounds'] - 1) : 0, 'fix_pay' => $fix ? (int)round($purse * MCC_CORNER_FIX['pays'] * ((int)$m['mob'] >= 30 ? 1.15 : 1) / 5) * 5 : 0]);
            if ($fix && phone_knows($userid, 'pym')) {
                phone_say($userid, 'pym', 'Good evening. It is Pym. I see that ' . corner_name($f) . ' is to box. Some gentlemen have a view as to how it might end. I have left a card at your gym.', $now + 60);
            }
            return ['booked' => $card] + $f;
        }
        return 'That one has gone. Look again.';
    });
}

/** Leave word with the trainer: what to do early, in the middle and late, when you are not there. */
function corner_note(int $userid, array $plans): ?string
{
    global $db;
    $plans = array_values($plans);
    if (count($plans) !== 3 || array_diff($plans, array_keys(MCC_RING_EDGE))) {
        return 'The trainer does not know what that means.';
    }
    corner_manager($userid);
    $db->exec('UPDATE `v4_corner_managers` SET `note` = ? WHERE `userid` = ?', [implode(',', $plans), $userid]);
    return null;
}

/** The note as something the ring can ask: what this side does next. Without one they do as they please. */
function corner_noted(string $note, string $side): callable
{
    $plans = array_filter(explode(',', $note), fn (string $p): bool => isset(MCC_RING_EDGE[$p]));
    return function (array $s) use ($plans, $side): string {
        if (count($plans) !== 3 || $s[$side]['dazed'] > 20 || $s[$side]['legs'] < 28 || $s[$side === 'a' ? 'b' : 'a']['dazed'] > 20 || random_int(1, 100) <= 25) {
            return ring_pick($s, $side);
        }
        return $plans[min(2, intdiv($s['round'] * 3, $s['rounds']))];
    };
}

/** Yes or no to Mr Pym. */
function corner_fix(int $userid, int $id, bool $yes): ?string
{
    global $db;
    return $db->transaction(function () use ($db, $userid, $id, $yes): ?string {
        $db->value('SELECT 1 FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $m = corner_manager($userid, true);
        if ($db->exec("UPDATE `v4_corner_bouts` SET `fix` = ? WHERE `id` = ? AND `a_user` = ? AND `state` = 'booked' AND `fix` = 'offered'", [$yes ? 'taken' : 'refused', $id, $userid]) !== 1) {
            return 'He has gone. He does not ask twice.';
        }
        if (!$yes) {
            corner_regard($userid, $m, 4, -3);
        }
        return null;
    });
}

/** Change what the town thinks of a manager, and what certain gentlemen do. */
function corner_regard(int $userid, array $m, int $honour, int $mob): void
{
    global $db;
    $db->exec('UPDATE `v4_corner_managers` SET `honour` = ?, `mob` = ? WHERE `userid` = ?', [max(-100, min(100, (int)$m['honour'] + $honour)), max(-100, min(100, (int)$m['mob'] + $mob)), $userid]);
}

/** Pull somebody out of a fight that has not begun. It costs a little of everybody's regard. */
function corner_pull_out(int $userid, int $id): ?string
{
    global $db;
    return $db->transaction(function () use ($db, $userid, $id): ?string {
        $db->value('SELECT 1 FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $m = corner_manager($userid, true);
        $b = $db->row("SELECT * FROM `v4_corner_bouts` WHERE `id` = ? AND (`a_user` = ? OR `b_user` = ?) FOR UPDATE", [$id, $userid, $userid]);
        if ($b === null || !in_array($b['state'], ['booked', 'asked'], true) || ((int)$b['opens'] <= time() && $b['state'] === 'booked')) {
            return 'It is too late for that. They have sold the tickets.';
        }
        if ($b['fix'] === 'taken') {
            return 'You gave Mr Pym your word. That is not a thing that you can take back.';
        }
        $db->exec("UPDATE `v4_corner_bouts` SET `state` = 'off', `done_at` = ? WHERE `id` = ?", [time(), $id]);
        // one that was called off is kept for each card, so that it is known, and any that had a ticket on it. More would only be paper
        foreach ($db->all("SELECT `id` FROM `v4_corner_bouts` WHERE `a_user` = ? AND `state` = 'off' AND `card` = ? AND (`slot` = 9) = ? AND `id` <> ? AND NOT EXISTS (SELECT 1 FROM `v4_corner_bets` WHERE `bout` = `v4_corner_bouts`.`id`) LIMIT 20", [$b['a_user'], $b['card'], (int)$b['slot'] === 9 ? 1 : 0, $id]) as $old) {
            $db->exec("DELETE FROM `v4_corner_bouts` WHERE `id` = ? AND `state` = 'off'", [$old['id']]);
        }
        if ($b['state'] === 'booked') {
            $db->exec('UPDATE `v4_corner_fighters` SET `booked` = 0 WHERE `id` IN (?, ?)', [$b['a'], $b['b']]);
            foreach ($db->all("SELECT * FROM `v4_corner_bets` WHERE `bout` = ? AND `state` = 'open' FOR UPDATE", [$id]) as $bet) {
                wallet_give((int)$bet['userid'], 'money', (int)$bet['stake']);
                $db->exec("UPDATE `v4_corner_bets` SET `state` = 'back' WHERE `id` = ?", [$bet['id']]);
            }
            corner_regard($userid, $m, -3, 0);
        }
        return null;
    });
}

// ---- other players' stables

/** Ask another player for a match, on the next night at the Tin Hall that has not begun. The bout is fought by both managers' notes. */
function corner_ask(int $userid, int $mine, int $theirs): ?string
{
    global $db;
    return corner_change($userid, $mine, function (array $f, array $me) use ($db, $userid, $theirs): array|string {
        $t = $db->row("SELECT `f`.*, `u`.`level` FROM `v4_corner_fighters` AS `f` INNER JOIN `users` AS `u` ON `u`.`userid` = `f`.`userid` WHERE `f`.`id` = ? AND `f`.`state` = 'own'", [$theirs]);
        $why = match (true) {
            $t === null || (int)$t['userid'] === $userid => 'There is nobody there to ask.',
            (int)$t['weight'] !== (int)$f['weight'] => 'They are not the same weight.',
            abs((int)$t['standing'] - (int)$f['standing']) > 200 => 'The Commission would not allow it. They are too far apart.',
            (int)$f['booked'] > 0 => 'Yours has a fight already.',
            (int)$t['booked'] > 0 => 'Theirs has a fight already.',
            accounts_shared([$userid, (int)$t['userid']]) !== [] => 'The Commission would not allow it. You two are a little too close.',
            $db->value("SELECT 1 FROM `v4_corner_bouts` WHERE `state` <> 'off' AND `slot` = 9 AND `card` >= ? AND ((`a_user` = ? AND `b_user` = ?) OR (`a_user` = ? AND `b_user` = ?)) LIMIT 1", [(int)date('Ymd', time() - 6 * 86400), $userid, $t['userid'], $t['userid'], $userid]) !== null => 'Your two stables have met this week, or are about to. Give it seven days.',
            default => null,
        };
        if ($why !== null) {
            return $why;
        }
        $night = array_values(array_filter(corner_ahead(4), fn (array $c): bool => $c['slot'] === 0 && $c['opens'] > time() + 18 * 3600))[0];
        $rounds = (int)$f['standing'] < 360 ? 4 : ((int)$f['standing'] < 520 ? 6 : 8);
        $db->insert('v4_corner_bouts', ['card' => $night['card'], 'slot' => 9, 'city' => $night['city'], 'tier' => 'club', 'opens' => $night['opens'], 'closes' => $night['closes'], 'weight' => $f['weight'], 'rounds' => $rounds, 'a' => $f['id'], 'b' => $t['id'], 'a_user' => $userid, 'b_user' => $t['userid'], 'state' => 'asked',
            'purse' => corner_units((int)$me['level'], MCC_CORNER_PURSE[$rounds]), 'b_purse' => corner_units((int)$t['level'], MCC_CORNER_PURSE[$rounds]), 'chance' => corner_chance($f, $t, $rounds)]);
        event_add((int)$t['userid'], "<a href='viewuser.php?u={$userid}'>" . e($me['username']) . '</a> wants to match ' . e(corner_name($f)) . ' with your ' . e(corner_name($t)) . ". <a href='corner.php'>Answer</a>");
        return $f;
    });
}

function corner_answer(int $userid, int $id, bool $yes): ?string
{
    global $db;
    return $db->transaction(function () use ($db, $userid, $id, $yes): ?string {
        $b = $db->row("SELECT * FROM `v4_corner_bouts` WHERE `id` = ? AND `b_user` = ? AND `state` = 'asked'", [$id, $userid]);
        if ($b === null || (int)$b['opens'] <= time()) {
            return 'That has gone.';
        }
        if ($yes && accounts_shared([(int)$b['a_user'], $userid]) !== []) {
            return 'The Commission would not allow it. You two are a little too close.';
        }
        players_lock((int)$b['a_user'], $userid);
        if ($db->exec("UPDATE `v4_corner_bouts` SET `state` = ? WHERE `id` = ? AND `state` = 'asked'", [$yes ? 'booked' : 'off', $id]) !== 1) {
            return 'That has gone.';
        }
        if ($yes && $db->exec("UPDATE `v4_corner_fighters` SET `booked` = ? WHERE `id` IN (?, ?) AND `booked` = 0 AND `state` = 'own' AND `rested_until` <= ? AND `injury_until` <= ? AND `miles` < ?", [$b['card'], $b['a'], $b['b'], $b['opens'], $b['opens'], MCC_CORNER_MILES[1]]) !== 2) {
            throw new DomainException('One of them has found something else to do.');
        }
        event_add((int)$b['a_user'], $yes ? "The match is made. It is <a href='corner.php?bout={$id}'>on the card</a>, and will be fought by the note that you leave with your trainer." : 'Your match was turned down. They said that it was a scheduling matter.');
        return null;
    });
}

// ---- the house

/** Why a player cannot bet on a bout, or null. The house will not take a stake against your own, nor on a match between two players. */
function corner_no_bet(array $b, int $userid, int $on): ?string
{
    return match (true) {
        $b['state'] !== 'booked' || (int)$b['step'] > 0 || ((int)$b['opens'] <= time() && (int)$b['a_user'] === 0) || (int)$b['closes'] <= time() => 'The book is shut on that one.',
        !in_array($on, [(int)$b['a'], (int)$b['b']], true) => 'They are not boxing.',
        (int)$b['b_user'] > 0 || ((int)$b['a_user'] > 0 && (int)$b['a_user'] !== $userid) => 'The house does not take bets on another manager\'s bout.',
        (int)$b['a_user'] === $userid && $on !== (int)$b['a'] => 'You cannot bet against your own fighter. Nobody would say a word. They would only look at you.',
        (int)$b['a_user'] === $userid && in_array($b['fix'], ['offered', 'taken'], true) => 'Not while Mr Pym has his card on your desk.',
        default => null,
    };
}

function corner_bet(int $userid, int $id, int $on, int $stake, int &$pays = 0): ?string
{
    global $db;
    $why = null;
    $db->attempt(function () use ($db, $userid, $id, $on, $stake, &$pays, &$why): bool {
        $level = (int)$db->value('SELECT `level` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $b = $db->row('SELECT * FROM `v4_corner_bouts` WHERE `id` = ? FOR UPDATE', [$id]);
        $cap = corner_units($level, MCC_CORNER_BET[$b !== null && (int)$b['a_user'] === $userid ? 'own' : 'cap']);
        $mine = $db->row('SELECT COUNT(*) AS `n`, SUM(`bout` = ?) AS `this` FROM `v4_corner_bets` WHERE `userid` = ? AND `at` >= ?', [$id, $userid, time() - 86400]);
        $why = $b === null ? 'There is no such bout.' : corner_no_bet($b, $userid, $on) ?? match (true) {
            $stake < 10 || $stake > $cap => 'The house takes from $10 to ' . money_formatter($cap) . ' of yours on one bout.',
            (int)$mine['this'] > 0 => 'You have a ticket on that one already.',
            (int)$mine['n'] >= MCC_CORNER_BET['day'] => 'That is ' . MCC_CORNER_BET['day'] . ' tickets in a day, and the house would rather you ate something.',
            !wallet_take($userid, 'money', $stake) => 'You have not got that on you.',
            default => null,
        };
        if ($why !== null) {
            return false;
        }
        $chance = (int)$b['a_user'] === $userid ? corner_own_chance($b, corner_pair($b)) : (int)$b['chance'];
        $pays = corner_pays($on === (int)$b['a'] ? $chance : 1000 - $chance);
        $db->run('INSERT IGNORE INTO `v4_corner_bets` (`userid`, `bout`, `fighter`, `stake`, `pays`, `at`) VALUES (?, ?, ?, ?, ?, ?)', [$userid, $id, $on, $stake, $pays, time()]);
        if ((int)$db->prepared_affected !== 1) {
            $why = 'You have a ticket on that one already.';
            return false;
        }
        return true;
    });
    return $why;
}

/** Pay out a bout that is over. Part of the transaction that ends it. A draw gives the stakes back. */
function corner_pay_bets(int $id, int $winner, string $name): void
{
    global $db;
    foreach ($db->all("SELECT * FROM `v4_corner_bets` WHERE `bout` = ? AND `state` = 'open' ORDER BY `userid` FOR UPDATE", [$id]) as $bet) {
        $won = $winner === (int)$bet['fighter'];
        $back = $winner === 0 ? (int)$bet['stake'] : ($won ? intdiv((int)$bet['stake'] * (int)$bet['pays'], 100) : 0);
        $db->exec('UPDATE `v4_corner_bets` SET `state` = ? WHERE `id` = ?', [$winner === 0 ? 'back' : ($won ? 'won' : 'lost'), $bet['id']]);
        if ($back > 0) {
            wallet_give((int)$bet['userid'], 'money', $back);
            event_add((int)$bet['userid'], $winner === 0 ? "It was a draw. The house gave you back your " . money_formatter($back) . ". <a href='corner.php?bout={$id}'>Read it</a>" : 'Your ticket on ' . e($name) . ' came in: ' . money_formatter($back) . ". <a href='corner.php?bout={$id}'>Read it</a>");
        }
    }
}

// ---- the night itself

/** How often in a hundred somebody does what the corner says. */
function corner_listens(array $f, ?array $side = null): int
{
    $n = 62 + (int)$f['trust'] * 0.34 - ($f['habit'] === 'deaf' ? ($side !== null && ($side['dazed'] > 12 || $side['legs'] < 45) ? 26 : 6) : 0) - ($side !== null && $side['dazed'] > 30 ? 8 : 0);
    return (int)max(35, min(97, $n));
}

/** Both fighters of a bout, a and b, brought up to now. $lock holds them. */
function corner_pair(array $b, array $help = [], bool $lock = false): array
{
    global $db;
    $rows = array_column($db->all('SELECT * FROM `v4_corner_fighters` WHERE `id` IN (?, ?) ORDER BY `id`' . ($lock ? ' FOR UPDATE' : ''), [$b['a'], $b['b']]), null, 'id');
    $out = ['a' => $rows[$b['a']], 'b' => $rows[$b['b']]];
    foreach ($out as $x => $f) {
        $out[$x] = $f['state'] === 'own' ? corner_camp($f, $help ?: corner_help((int)$f['userid'], null)) : ($f['state'] === 'house' ? corner_opponent($f) : $f);
    }
    return $out;
}

/** The bout before the first bell: both of them on the scales and through the ropes. 'late' is by how much a missed the weight. */
function corner_first_bell(array $b, array $people, array &$late = []): array
{
    $in = [];
    foreach ($people as $x => $f) {
        $over = max(0, (int)$f['over'] / 10);
        $late[$x] = $f['state'] === 'own' && $over > MCC_CORNER_BOIL ? round($over - MCC_CORNER_BOIL, 1) : 0;
        $in[$x] = ['fresh' => intdiv((int)$f['fresh'], 10), 'dry' => min(MCC_CORNER_BOIL, $over), 'home' => (int)$f['city'] === (int)$b['city'], 'morale' => (int)$f['morale'] + ($b['grudge'] && $x === 'b' ? 25 : 0)] + corner_ringside($f);
    }
    $lean = ($in['a']['home'] ? 3 : 0) - ($in['b']['home'] ? 3 : 0) + ($people['a']['gift'] === 'crowd' ? 2 : 0) - ($people['b']['gift'] === 'crowd' ? 2 : 0);
    return ring_start($in['a'], $in['b'], (int)$b['rounds'], $lean);
}

function corner_bout(int $id, bool $lock = false): ?array
{
    global $db;
    $b = $db->row('SELECT * FROM `v4_corner_bouts` WHERE `id` = ?' . ($lock ? ' FOR UPDATE' : ''), [$id]);
    if ($b === null) {
        return null;
    }
    foreach ($b as $k => $v) {
        $b[$k] = is_numeric($v) && !in_array($k, ['data', 'log', 'after'], true) ? (int)$v : $v;
    }
    return $b;
}

/** Keep the other corner's next move, and what your trainer makes of it, so that looking twice does not change the answer. */
function corner_look_across(array &$d, array $people, int $read): void
{
    $d['next'] = ring_pick($d['s'], 'b');
    $right = random_int(1, 100) <= $read + ($people['a']['gift'] === 'eyes' ? 6 : 0);
    $says = $right ? $d['next'] : array_rand(array_diff_key(MCC_RING_EDGE, [$d['next'] => 1]));
    $d['sign'] = corner_sign($says, $people['b'], $people['a'], $d['used']);
}

/**
 * Fight the next round with a word from the corner. $step is the round the button was for, so one press is one round however often
 * it arrives. Returns why not, or null.
 */
function corner_bell(int $userid, int $id, int $step, string $word): ?string
{
    global $db;
    $done = null;
    $why = $db->transaction(function () use ($db, $userid, $id, $step, $word, &$done): ?string {
        $me = $db->row('SELECT `userid`, `username`, `level`, `location`, `jail`, `hospital` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $b = corner_bout($id, true);
        if ($b === null || $b['a_user'] !== $userid || !in_array($b['state'], ['booked', 'on'], true) || $b['b_user'] > 0) {
            return 'That bout is over.';
        }
        $why = match (true) {
            $b['opens'] > time() => 'The doors are not open yet.',
            $b['closes'] <= time() => 'They have put the lamps out.',
            (int)$me['hospital'] > 0 => 'You are in hospital. They will have to manage without you.',
            (int)$me['jail'] > 0 => 'You are in a cell. They will have to manage without you.',
            (int)$me['location'] !== $b['city'] => 'You have to be in ' . city_name($b['city']) . ' to stand in the corner.',
            $b['step'] !== $step => 'That round has been fought.',
            !isset(MCC_RING_PLANS[$word]) && !in_array($word, ['dive', 'towel'], true) => 'Nobody in the corner knows what that means.',
            default => null,
        };
        if ($why !== null) {
            return $why;
        }
        $trainer = $db->row("SELECT * FROM `v4_corner_fighters` WHERE `userid` = ? AND `state` = 'trainer' LIMIT 1", [$userid]);
        $help = corner_help($userid, $trainer);
        $people = corner_pair($b, $help);
        if ($b['state'] === 'booked') {
            $m = corner_manager($userid);
            $d = corner_open_up($b, $people, (string)$m['seen'], $help['read']);
        } else {
            $d = json_decode((string)$b['data'], true);
        }
        $log = json_decode((string)$b['log'], true) ?: [];
        if ($word === 'dive' && ($b['fix'] !== 'taken' || $d['s']['round'] < 1)) {
            return 'Nobody has asked for that.';
        }
        if ($word === 'eye' && $d['s']['b']['cut'] < 1) {
            return 'There is no cut to work on.';
        }
        if ($word === 'towel') {
            if ($d['s']['round'] < 1) {
                return 'Let the thing begin.';
            }
            $d['s']['over'] = ['how' => 'towel', 'winner' => 'b', 'round' => $d['s']['round']];
            $log[] = ['r' => $d['s']['round'], 'word' => 'towel', 'lines' => []];
        } else {
            corner_round($d, $log, $b, $people, $word, $help['read']);
        }
        $b['step']++;
        if ($d['s']['over'] !== null) {
            $d['end'] = corner_ending($d['s']['over'], $people, $d['hall'], $d['used']);
            $done = corner_finish($b, $d, $log, true);
        } else {
            $db->exec("UPDATE `v4_corner_bouts` SET `state` = 'on', `step` = ?, `data` = ?, `log` = ? WHERE `id` = ?", [$b['step'], json_encode($d), json_encode($log), $id]);
        }
        return null;
    });
    if ($why === null && $done !== null) {
        corner_after($done);
    }
    return $why;
}

/** The start of what is kept of a bout while it is on. */
function corner_open_up(array $b, array $people, string $seen, int $read): array
{
    $night = corner_nights((int)strtotime((string)$b['card']), 1)[$b['slot'] === 9 ? 0 : $b['slot']] ?? null;
    $late = [];
    $d = ['hall' => $night['hall'] ?? 'the Tin Hall', 'used' => $seen === '' ? [] : explode(',', $seen), 's' => corner_first_bell($b, $people, $late), 'next' => '', 'sign' => ''];
    $d['late'] = $late;
    corner_look_across($d, $people, $read);
    return $d;
}

/** One round, fought and told. */
function corner_round(array &$d, array &$log, array $b, array $people, string $word, int $read): void
{
    $heard = $people['a']['state'] === 'self' || random_int(1, 100) <= ($word === 'dive' ? max(20, corner_listens($people['a']) - intdiv((int)$people['a']['heart'], 25)) : corner_listens($people['a'], $d['s']['a']));
    $plan = $heard ? $word : array_key_first(MCC_RING_STYLES[$people['a']['style']]['leans']);
    $d['s'] = ring_round($d['s'], $plan, $d['next']);
    if (!empty($d['s']['over']['dive'])) {
        $d['s']['over']['clean'] = $d['s']['over']['sold'] > 1.1 || random_int(1, 100) <= intdiv((int)$people['a']['craft'], 12);
    }
    $lines = corner_tell($d['s'], $people, $d['hall'], $d['used'], $heard || $plan === $word ? '' : 'a');
    $log[] = ['r' => $d['s']['round'], 'word' => $word, 'heard' => $heard, 'plans' => [$d['s']['a']['plan'], $d['s']['b']['plan']], 'lines' => $lines, 'mine' => $d['s']['mine'][$d['s']['round'] - 1] ?? null];
    unset($d['s']['beats']);
    if ($d['s']['over'] === null) {
        corner_look_across($d, $people, $read);
    }
}

/**
 * A bout is over: write down what it did to everybody. Runs inside a transaction that holds the bout (and the players' rows, if any).
 * $there: the manager was in the corner. Returns what corner_after() needs once it is safe to tell the rest of the game.
 */
function corner_finish(array $b, array $d, array $log, bool $there): array
{
    global $db;
    $now = time();
    $s = $d['s'];
    $over = $s['over'];
    $people = [];
    foreach ($db->all('SELECT * FROM `v4_corner_fighters` WHERE `id` IN (?, ?) ORDER BY `id` FOR UPDATE', [$b['a'], $b['b']]) as $f) {
        $x = (int)$f['id'] === (int)$b['a'] ? 'a' : 'b';
        $people[$x] = $f['state'] === 'own' ? corner_camp($f, corner_help((int)$f['userid'], null)) : $f;
    }
    $win = $over['winner'];
    $ko = in_array($over['how'], ['ko', 'tko', 'cut', 'towel'], true);
    $fair = 1 / (1 + exp(-((int)$people['a']['standing'] - (int)$people['b']['standing']) * 0.02));
    $got = $win === 'a' ? 1 : ($win === 'b' ? 0 : 0.5);
    $after = ['bout' => (int)$b['id'], 'how' => $over['how'], 'winner' => $win, 'users' => [], 'belt' => ''];
    $dive = !empty($over['dive']);
    foreach (['a', 'b'] as $x) {
        $f = $people[$x];
        $y = $x === 'a' ? 'b' : 'a';
        $won = $win === $x;
        $lost = $win === $y;
        $f['booked'] = $f['state'] === 'self' ? (int)$f['booked'] : 0;     // a player keeps the date: once a night
        $f['won'] += $won ? 1 : 0;
        $f['lost'] += $lost ? 1 : 0;
        $f['drawn'] += $win === '' ? 1 : 0;
        $f['kos'] += $won && $ko ? 1 : 0;
        $f['streak'] = $won ? max(1, (int)$f['streak'] + 1) : ($lost ? min(-1, (int)$f['streak'] - 1) : 0);
        $f['streak'] = max(-99, min(99, $f['streak']));
        $step = 30 * ($x === 'a' ? $got - $fair : $fair - $got);
        $f['standing'] = max(80, min(1000, (int)round((int)$f['standing'] + $step)));
        $hurt = min(120, $s[$x]['head']);
        $out = $lost && in_array($over['how'], ['ko', 'tko'], true) && !$dive;
        $f['miles'] += 1 + (int)round($hurt / 32) + ($out ? 4 : 0);
        $f['form'] = (int)$f['form'] + ($won ? 2 : ($lost ? -2 : 0));
        $f['rested_until'] = $now + (int)(3600 * (12 + $s['round'] * 3 + $hurt * 0.3 + ($out ? 50 : 0)));
        if ($f['state'] === 'own') {
            $mend = (100 - corner_home((int)$f['userid'])['mend'] - (phone_knows((int)$f['userid'], 'doc') ? 15 : 0)) / 100;
            $f['fresh'] = max(50, (int)$f['fresh'] - 250 - (int)(4 * $hurt) - 20 * $s['round']);
            $f['over'] = max(5, (int)$f['over']) + 15;
            $f['craft'] += $f['craft'] < corner_cap($f, 'craft', $now) ? 6 : 0;
            $f['heart'] += $f['heart'] < corner_cap($f, 'heart', $now) ? 4 : 0;
            $f['chin'] -= $out ? random_int(6, 16) : 0;
            $f['morale'] += $dive ? -25 : ($won ? 14 : ($lost ? ($over['how'] === 'towel' ? -8 : -12) : 1));
            $f['trust'] += $dive ? -18 : ($there ? 3 : -1) + ($won ? 3 : 0) + ($over['how'] === 'towel' && $hurt > 70 ? 6 : 0);
            $bad = $s[$x]['cut'] >= 2 ? 'eye' : (random_int(1, 100) <= 4 + (int)($s[$x]['body'] / 9) && $s[$x]['body'] > 14 ? 'ribs' : (random_int(1, 100) <= 5 && !$dive ? 'hand' : ''));
            if ($bad !== '') {
                $f['injury'] = $bad;
                $f['injury_until'] = $now + (int)(MCC_CORNER_HURT[$bad][1] * 86400 * $mend);
            }
            $f['rested_until'] = $now + (int)(($f['rested_until'] - $now) * $mend);
        } elseif ($f['state'] === 'house') {                 // the town's own are kept simply: they learn a little and fade a little
            $gain = (int)$f['miles'] < 60 && corner_class($f) * 10 < (int)$f['ceiling'] ? 3 : ((int)$f['miles'] > 75 ? -6 : 0);
            foreach (MCC_RING_STATS as $k => $_) {
                $f[$k] = max(80, (int)$f[$k] + $gain);
            }
        }
        $people[$x] = $f;
    }
    // the belt
    if ($b['belt'] !== '') {
        $held = $db->row('SELECT * FROM `v4_corner_belts` WHERE `weight` = ? AND `belt` = ? FOR UPDATE', [$b['weight'], $b['belt']]);
        $heavy = ($d['late'][$win] ?? 0) > 0;
        if ($held !== null && $win !== '' && !$heavy && in_array((int)$held['fighter'], [0, (int)$b['a'], (int)$b['b']], true)) {
            $new = (int)$people[$win]['id'];
            if ($new === (int)$held['fighter']) {
                $db->exec('UPDATE `v4_corner_belts` SET `defended` = `defended` + 1, `last` = ? WHERE `weight` = ? AND `belt` = ?', [$now, $b['weight'], $b['belt']]);
                $after['belt'] = 'kept';
            } else {
                $db->exec('UPDATE `v4_corner_belts` SET `fighter` = ?, `since` = ?, `last` = ?, `defended` = 0 WHERE `weight` = ? AND `belt` = ?', [$new, $now, $now, $b['weight'], $b['belt']]);
                $after['belt'] = 'new';
            }
            $after['belt_name'] = corner_belt_name($b['belt'], (int)$b['weight']);
        }
    }
    // everybody who has somebody in it
    foreach (['a' => (int)$b['a_user'], 'b' => (int)$b['b_user']] as $x => $uid) {
        if ($uid < 1) {
            continue;
        }
        $y = $x === 'a' ? 'b' : 'a';
        $f = $people[$x];
        $won = $win === $x;
        $me = $db->row('SELECT `level`, `maxhp`, `hp` FROM `users` WHERE `userid` = ?', [$uid]);
        $m = corner_manager($uid, true);
        $full = (int)$b[$x === 'a' ? 'purse' : 'b_purse'];
        $u = ['user' => $uid, 'won' => $won, 'side' => $x, 'self' => $f['state'] === 'self', 'name' => corner_name($f), 'them' => corner_name($people[$y]), 'notes' => [], 'there' => $there];
        $pay = $won ? $full : ($win === '' ? intdiv($full * 7, 10) : intdiv($full * MCC_CORNER_LOSER, 100));
        if (($d['late'][$x] ?? 0) > 0) {
            $u['notes'][] = "Came in {$d['late'][$x]} pounds over what could be sweated off, and was fined " . money_formatter(intdiv($pay * MCC_CORNER_MISSED, 100)) . '.';
            $pay -= intdiv($pay * MCC_CORNER_MISSED, 100);
        }
        if ($b['belt'] !== '' && $won && $after['belt'] === '') {
            $u['notes'][] = 'You cannot win a belt over the weight. It stayed where it was.';
        }
        $honour = $won ? 1 : 0;
        $mob = 0;
        if ($u['self']) {
            $pay = $won ? $full : corner_units((int)$me['level'], MCC_CORNER_SELF['lose']);
            $loss = min((int)$me['hp'] - 1, (int)round((int)$me['maxhp'] * min(0.7, $s[$x]['head'] / 170)));
            $ward = !$won && $over['how'] === 'ko' ? (int)max(3, bonus_apply(10 + min(30, intdiv((int)$me['level'], 2)), $uid, 'hospital_time')) : 0;
            $db->exec("UPDATE `users` SET `hp` = `hp` - ?, `hospital` = `hospital` + ?, `hospreason` = IF(? > 0, 'Counted out on the undercard', `hospreason`) WHERE `userid` = ?", [max(0, $loss), $ward, $ward, $uid]);
            $u += ['hp' => -max(0, $loss), 'ward' => $ward];
        }
        if ($x === 'a' && $b['fix'] === 'taken') {
            if ($dive || !$won) {
                $right = $dive && $over['round'] === (int)$b['fix_round'];
                $extra = $right ? (int)$b['fix_pay'] : ($win === '' ? 0 : intdiv((int)$b['fix_pay'], 2));
                $u['fix'] = $extra;
                $honour -= $dive ? 16 : 6;
                $mob += $right ? 12 : 4;
                $u['notes'][] = $win === '' ? 'A draw. Mr Pym did not come round. He sent the bill for his cab.' : ($right ? 'Mr Pym was waiting by the coats, with an envelope. "Most convincing," he said.' : 'It ended as they wanted, but not when. Mr Pym counted out half.');
                if ($dive) {
                    $u['heat'] = 12;
                    if (empty($over['clean'])) {
                        $honour -= 8;
                        $u['notes'][] = 'Nobody in the hall believed it. Some of them threw things. Somebody will write to the Commission.';
                        corner_later($uid, 'inspector', (int)$f['id'], 0, 1, 3);
                    }
                }
            } else {
                $mob -= 25;
                $honour += 6;
                $u['crossed'] = true;
                $u['notes'][] = 'You had given your word to Mr Pym that it would go the other way. His hat was gone from the peg before the count was over.';
                corner_later($uid, 'visit', (int)$f['id'], 0, 1, 3);
            }
        }
        if ($over['how'] === 'towel' && $x === 'a') {
            $honour += 2;
        }
        $stable = (int)$people[$y]['stable'];
        if ($stable > 0) {
            corner_grudge($uid, $stable, $won ? 10 + ($ko ? 6 : 0) + ($b['belt'] !== '' ? 12 : 0) : ($win === '' ? 2 : -8), $won ? 1 : 0, $win === $y ? 1 : 0);
            $u['notes'][] = $won ? corner_people()['stables'][$stable]['sore'] : ($win === $y ? corner_people()['stables'][$stable]['glad'] : '');
            if ($won && random_int(1, 100) <= 30) {
                corner_later($uid, 'rematch', $u['self'] ? 0 : (int)$f['id'], $stable, 1, 2);
            }
        }
        if ($f['state'] === 'own' && $f['injury'] !== '' && (int)$f['injury_until'] > $now) {
            $u['notes'][] = MCC_CORNER_HURT[$f['injury']][0] . '. Back in the gym on ' . date('l', (int)$f['injury_until']) . '.';
        }
        $u['notes'] = array_values(array_filter($u['notes']));
        $u['money'] = $pay;
        wallet_give($uid, 'money', $pay + ($u['fix'] ?? 0));
        $people[$x]['earned'] = min(4000000000, (int)$f['earned'] + $pay);
        if ($won) {
            $u['exp'] = (int)bonus_apply(max(1, (int)round(((int)$me['level'] + 1) ** 3 * 2.2 * MCC_CORNER_SELF['exp'] / 100)), $uid, 'exp_gain');
            $db->exec('UPDATE `users` SET `exp` = `exp` + ? WHERE `userid` = ?', [$u['exp'], $uid]);
        }
        $db->exec('UPDATE `v4_corner_managers` SET `honour` = ?, `mob` = ?, `won` = `won` + ?, `lost` = `lost` + ?, `seen` = ? WHERE `userid` = ?',
            [max(-100, min(100, (int)$m['honour'] + $honour)), max(-100, min(100, (int)$m['mob'] + $mob)), $won ? 1 : 0, $win === $y ? 1 : 0, $x === 'a' && $there ? implode(',', $d['used']) : (string)$m['seen'], $uid]);
        $u['honour'] = $honour;
        $after['users'][] = $u;
    }
    corner_keep($people['a']);
    corner_keep($people['b']);
    $winner = $win === '' ? 0 : (int)$people[$win]['id'];
    corner_pay_bets((int)$b['id'], $winner, $win === '' ? '' : corner_name($people[$win]));
    $keep = ['hall' => $d['hall'], 's' => $s, 'end' => $d['end'] ?? '', 'late' => $d['late'] ?? []];
    $db->exec("UPDATE `v4_corner_bouts` SET `state` = 'done', `step` = ?, `data` = ?, `log` = ?, `winner` = ?, `how` = ?, `ended` = ?, `after` = ?, `done_at` = ? WHERE `id` = ?",
        [$b['step'], json_encode($keep), json_encode($log), $winner, $over['how'], $over['round'], json_encode($after), $now, $b['id']]);
    return $after + ['tier' => $b['tier'], 'city' => (int)$b['city'], 'weight' => (int)$b['weight'], 'round' => $over['round']];
}

/** What the rest of the game hears about it, once it is written down. */
function corner_after(array $a): void
{
    foreach ($a['users'] as $u) {
        $uid = $u['user'];
        if ($u['won']) {
            progress_add($uid, 'bouts');
            if ($u['self']) {
                progress_add($uid, 'fights_won');
            }
        }
        if (!empty($u['heat'])) {
            heat_add($uid, $u['heat'], 'were seen with an envelope after a fight that nobody believed');
        }
        if (isset($u['fix']) && $u['fix'] > 0 && phone_knows($uid, 'pym')) {
            phone_trust($uid, 'pym', 1);
            phone_say($uid, 'pym', 'I wished to say how much my friends enjoyed the evening. They found it restful, knowing how it would end.');
        } elseif (!empty($u['crossed']) && phone_knows($uid, 'pym')) {
            phone_trust($uid, 'pym', -2);
            phone_say($uid, 'pym', 'It is Pym. I was at the Hall this evening. I am sure that there has been a misunderstanding, and I am sure that I shall be asked to clear it up.');
        }
        if (phone_knows($uid, 'nib') && !$u['self'] && ($a['belt'] !== '' || $a['how'] === 'ko')) {
            phone_say($uid, 'nib', $u['won'] ? "I was in row B! \"{$u['name']} Turns Out The Lights\". It is going in tonight, and I have kept you a copy." : "I am so sorry about {$u['name']}. I have had to write it down. I have written it down kindly.");
        }
        if ($u['won'] && $a['belt'] === 'new') {
            wire_post('fight', $uid, ($u['self'] ? 'won ' : "took {$u['name']} to ") . $a['belt_name'] . ", past {$u['them']}", $a['city']);
        } elseif ($u['won'] && $a['belt'] === 'kept') {
            wire_post('fight', $uid, "saw {$u['name']} hold on to {$a['belt_name']} against {$u['them']}", $a['city']);
        } elseif ($u['won'] && $a['how'] === 'ko' && $a['tier'] === 'big') {
            wire_post('fight', $uid, "had the winner at the big fight: {$u['name']} knocked out {$u['them']} in the " . MCC_CORNER_ROUNDS[$a['round']], $a['city']);
        }
    }
    if ($a['belt'] === 'new' && !$a['users'] && $a['winner'] !== '') {
        wire_post('fight', 0, "{$a['new_name']} took {$a['belt_name']} from {$a['old_name']}.", $a['city']);
    }
}

function corner_belt_name(string $belt, int $weight): string
{
    return $belt === 'crown' ? 'the ' . MCC_CORNER_WEIGHTS[$weight][0] . 'weight Crown' : 'the ' . MCC_CORNER_WEIGHTS[$weight][0] . 'weight Tin Belt';
}

/** Fight a bout with nobody in the player's corner but the trainer, and finish it. Runs in a transaction that holds the bout. */
function corner_unattended(array $b): array
{
    global $db;
    $help = $b['a_user'] > 0 ? ['read' => MCC_CORNER_READ[0]] : [];
    $people = corner_pair($b);
    $note = ['a' => '', 'b' => ''];
    foreach (['a', 'b'] as $x) {
        $note[$x] = $b["{$x}_user"] > 0 ? (string)corner_manager($b["{$x}_user"])['note'] : '';
    }
    $log = json_decode((string)$b['log'], true) ?: [];
    if ($b['state'] === 'on' && $b['data'] !== null) {                       // begun, and walked away from
        $d = json_decode((string)$b['data'], true);
    } else {
        $d = corner_open_up($b, $people, '', $help['read'] ?? 66);
    }
    $s = $d['s'];
    $ask = ['a' => corner_noted($note['a'], 'a'), 'b' => corner_noted($note['b'], 'b')];
    while ($s['over'] === null) {
        $dive = $b['fix'] === 'taken' && $s['round'] + 1 >= min($b['fix_round'], $b['rounds'] - 1);
        $s = ring_round($s, $dive ? 'dive' : $ask['a']($s), $ask['b']($s));
        if (!empty($s['over']['dive'])) {
            $s['over']['clean'] = $s['over']['sold'] > 1.1;
        }
        $log[] = ['r' => $s['round'], 'plans' => [$s['a']['plan'], $s['b']['plan']], 'lines' => corner_tell($s, $people, $d['hall'], $d['used']), 'mine' => $s['mine'][$s['round'] - 1] ?? null];
        unset($s['beats']);
    }
    $d['s'] = $s;
    $d['end'] = corner_ending($s['over'], $people, $d['hall'], $d['used']);
    $b['step'] = $s['round'];
    $after = corner_finish($b, $d, $log, false);
    $w = $s['over']['winner'];
    return $after + ['new_name' => $w === '' ? '' : corner_name($people[$w]), 'old_name' => $w === '' ? '' : corner_name($people[$w === 'a' ? 'b' : 'a'])];
}

/** Finish what this player did not turn up for, and forget questions nobody answered. Returns how many were fought. */
function corner_settle(int $userid): int
{
    global $db;
    $n = 0;
    foreach ($db->all("SELECT `id` FROM `v4_corner_bouts` WHERE `a_user` = ? AND `state` IN ('booked', 'on', 'asked') AND `b_user` = 0 AND `closes` <= ? LIMIT 4", [$userid, time()]) as $r) {
        $after = $db->transaction(function () use ($db, $userid, $r): ?array {
            $db->value('SELECT 1 FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
            $b = corner_bout((int)$r['id'], true);
            return in_array($b['state'], ['booked', 'on'], true) ? corner_unattended($b) : null;
        });
        if ($after !== null) {
            corner_after($after);
            $n++;
        }
    }
    return $n;
}

// ---- yourself

/** What a player is worth in the ring at their level: from their own strength, agility and guard, and what they have learned in there. */
function corner_yourself(array $me, ?array $row): array
{
    $level = (int)$me['level'];
    $of = fn (float $stat): int => 10 * max(18, min(74, 40 + (int)round(2.2 * streets_skill($stat, $level))));
    $bouts = $row === null ? 0 : min(40, (int)$row['won'] + (int)$row['lost']);
    return ['power' => $of((float)$me['strength']), 'speed' => $of((float)$me['agility']), 'chin' => $of((float)$me['guard']), 'wind' => $of(((float)$me['agility'] + (float)$me['labour']) / 2), 'craft' => 300 + 6 * $bouts, 'heart' => 400 + 3 * $bouts];
}

/** Put your own name down for tonight's undercard. Once a night, in the city where you are, for a share of your energy. */
function corner_enter(int $userid, string $style, int &$bout = 0): ?string
{
    global $db;
    $why = null;
    $db->attempt(function () use ($db, $userid, $style, &$bout, &$why): bool {
        $me = $db->row('SELECT `u`.`username`, `u`.`level`, `u`.`energy`, `u`.`maxenergy`, `u`.`hp`, `u`.`maxhp`, `u`.`location`, `u`.`jail`, `u`.`hospital`, `s`.`strength`, `s`.`agility`, `s`.`guard`, `s`.`labour` FROM `users` AS `u` INNER JOIN `userstats` AS `s` ON `s`.`userid` = `u`.`userid` WHERE `u`.`userid` = ? FOR UPDATE', [$userid]);
        $night = array_values(array_filter(corner_ahead(1), fn (array $c): bool => $c['opens'] <= time() && $c['closes'] > time() + 120 && $c['city'] === (int)$me['location']))[0] ?? null;
        $cost = max(1, (int)ceil((int)$me['maxenergy'] * MCC_CORNER_SELF['energy'] / 100));
        $row = $db->row("SELECT * FROM `v4_corner_fighters` WHERE `userid` = ? AND `state` = 'self' LIMIT 1", [$userid]);
        $why = match (true) {
            !isset(MCC_RING_STYLES[$style]) => 'Decide how you mean to fight first.',
            (int)$me['jail'] > 0 || (int)$me['hospital'] > 0 => 'Not from in there.',
            $night === null => 'There is no fight night on where you are.',
            (int)$me['hp'] < (int)$me['maxhp'] / 2 => 'The doctor would not pass you. Get patched up first.',
            $row !== null && (int)$row['booked'] === $night['card'] => 'You have been in once tonight. They will not have you twice.',
            !bar_spend($userid, 'energy', $cost) => "It takes {$cost} energy.",
            default => null,
        };
        if ($why !== null) {
            return false;
        }
        $as = corner_yourself($me, $row) + ['last' => substr((string)$me['username'], 0, 40), 'style' => $style];
        if ($row === null) {
            $as += ['userid' => $userid, 'state' => 'self', 'seed' => $userid, 'first' => '', 'sex' => 't', 'city' => $night['city'], 'weight' => 3, 'ceiling' => 900, 'born' => time() - 25 * MCC_CORNER_YEAR, 'fresh' => 1000, 'morale' => 50, 'standing' => 300, 'booked' => $night['card']];
            $id = $db->insert('v4_corner_fighters', $as);
        } else {
            $id = (int)$row['id'];
            $as += ['booked' => $night['card'], 'fresh' => 1000, 'morale' => 50, 'over' => 0];
            $db->exec('UPDATE `v4_corner_fighters` SET ' . implode(', ', array_map(fn (string $k): string => "`{$k}` = ?", array_keys($as))) . ' WHERE `id` = ?', [...array_values($as), $id]);
        }
        $self = $as + ($row ?? []) + ['form' => 0, 'morale' => 50];
        $seed = motors_random("corner|self|{$userid}|{$night['card']}")(1, 8000000);
        $edge = $row === null ? -4 : max(-4, min(8, (int)$row['streak']));             // win, and they find somebody better
        $them = corner_make($seed, max(16, corner_class($self) + $edge), 'house', time(), 3);
        $them += ['standing' => (int)round(corner_class($them) * 10), 'won' => 2 + $seed % 7, 'lost' => 1 + intdiv($seed, 7) % 6, 'booked' => $night['card'], 'camp_at' => time(), 'signed' => time()];
        $tid = $db->insert('v4_corner_fighters', $them);
        $bout = $db->insert('v4_corner_bouts', ['card' => $night['card'], 'slot' => $night['slot'], 'city' => $night['city'], 'tier' => $night['tier'], 'opens' => $night['opens'], 'closes' => $night['closes'], 'weight' => 3, 'rounds' => 4, 'a' => $id, 'b' => $tid, 'a_user' => $userid,
            'purse' => corner_units((int)$me['level'], MCC_CORNER_SELF['win']), 'chance' => corner_chance(['fresh' => 1000, 'over' => 0] + $self, corner_opponent($them + ['morale' => 50, 'form' => 0]), 4)]);
        return true;
    });
    return $why;
}

// ---- the door

/** Something that will come back to somebody, between so many days from now. */
function corner_later(int $userid, string $kind, int $fighter, int $stable, int $from, int $to): void
{
    global $db;
    $db->insert('v4_corner_knocks', ['userid' => $userid, 'kind' => $kind, 'at' => time() + random_int($from * 86400 - 14400, $to * 86400), 'fighter' => $fighter, 'stable' => $stable]);
}

/** Whoever is at the door now, if anybody: the row, with 'k' from the book, 'f' the fighter and 'cost' for {$}. Once a day somebody may come. */
function corner_knock(int $userid, array $m, array $stable, int $level): ?array
{
    global $db;
    $today = (int)date('Ymd');
    if ((int)$m['knock_day'] !== $today && $stable) {
        $db->transaction(function () use ($db, $userid, $today, $stable): void {
            if ($db->exec('UPDATE `v4_corner_managers` SET `knock_day` = ? WHERE `userid` = ? AND `knock_day` <> ?', [$today, $userid, $today]) !== 1 || random_int(1, 100) > 50) {
                return;
            }
            $f = $stable[array_rand($stable)];
            $any = [];
            foreach (corner_people()['knocks'] as $kind => $k) {
                $any[$kind] = in_array($kind, ['lean', 'cake', 'scout', 'thanks', 'visit', 'inspector', 'rematch'], true) ? 0 : ($k['who'] === $f['habit'] || $k['who'] === $f['origin'] ? 6 : (in_array($k['who'], ['any', 'none'], true) ? 2 : 0));
            }
            $kind = ring_weighted($any);
            $db->insert('v4_corner_knocks', ['userid' => $userid, 'kind' => $kind, 'at' => time(), 'fighter' => corner_people()['knocks'][$kind]['who'] === 'none' ? 0 : $f['id'], 'stable' => empty(corner_people()['knocks'][$kind]['stable']) ? 0 : random_int(1, 8)]);
        });
    }
    foreach ($db->all("SELECT * FROM `v4_corner_knocks` WHERE `userid` = ? AND `state` = 'open' AND `at` <= ? ORDER BY `at`, `id` LIMIT 3", [$userid, time()]) as $n) {
        $k = corner_people()['knocks'][$n['kind']];
        $f = $stable[(int)$n['fighter']] ?? null;
        if ($k['who'] !== 'none' && $f === null) {
            $db->exec("UPDATE `v4_corner_knocks` SET `state` = 'gone' WHERE `id` = ?", [$n['id']]);       // about somebody who has left
            continue;
        }
        return $n + ['k' => $k, 'f' => $f, 'cost' => corner_knock_cost($k, $level)];
    }
    return null;
}

/** The sum a knock talks about: the larger of what its two answers cost or bring. */
function corner_knock_cost(array $k, int $level): int
{
    $most = 0.0;
    foreach (['a', 'b'] as $x) {
        $most = max($most, abs((float)(corner_effects($k[$x][2])['units'] ?? 0)));
    }
    return corner_units($level, $most);
}

/** "units=-2 morale=12" as ['units' => -2.0, ...]. */
function corner_effects(string $short): array
{
    $out = [];
    foreach (array_filter(explode(' ', $short)) as $bit) {
        [$k, $v] = explode('=', $bit);
        $out[$k] = is_numeric($v) ? (float)$v : $v;
    }
    return $out;
}

/** The words of a knock with everybody's names in them. */
function corner_knock_say(string $line, array $n): string
{
    $f = $n['f'] ?? ['last' => '', 'nick' => '', 'first' => '', 'sex' => 't', 'state' => 'own'];
    [, , $he, $his, $him] = corner_calls($f);
    $boss = (int)$n['stable'] > 0 ? corner_people()['stables'][(int)$n['stable']]['boss'] : '';
    $line = strtr($line, ['{F}' => $f['last'], '{f\'s}' => $his, '{ff}' => $him, '{f}' => $he, '{S}' => $boss, '{$}' => money_formatter($n['cost'])]);
    return preg_replace_callback('/(^"?|[.?!]"? "?)([a-z])/', fn (array $m): string => $m[1] . strtoupper($m[2]), $line);
}

/** Answer the door. Null, or why not; $said is what happened and $gains what the outcome card lists. */
function corner_open_door(int $userid, int $id, string $way, string &$said = '', array &$gains = []): ?string
{
    global $db;
    $why = null;
    $later = [];
    $db->attempt(function () use ($db, $userid, $id, $way, &$said, &$gains, &$why, &$later): bool {
        $me = $db->row('SELECT `level` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $n = $db->row("SELECT * FROM `v4_corner_knocks` WHERE `id` = ? AND `userid` = ? AND `state` = 'open' AND `at` <= ? FOR UPDATE", [$id, $userid, time()]);
        if ($n === null || !in_array($way, ['a', 'b'], true)) {
            $why = 'They have gone.';
            return false;
        }
        $k = corner_people()['knocks'][$n['kind']];
        $f = (int)$n['fighter'] > 0 ? $db->row("SELECT * FROM `v4_corner_fighters` WHERE `id` = ? AND `userid` = ? AND `state` = 'own' FOR UPDATE", [$n['fighter'], $userid]) : null;
        if ($k['who'] !== 'none' && $f === null) {
            $why = 'They have gone.';
            return false;
        }
        $does = corner_effects($k[$way][2]);
        $level = (int)$me['level'];
        $money = corner_units($level, abs((float)($does['units'] ?? 0)));
        if (($does['units'] ?? 0) < 0 && !wallet_take($userid, 'money', $money)) {
            $why = 'You need ' . money_formatter($money) . ' on you.';
            return false;
        }
        if (($does['units'] ?? 0) > 0) {
            wallet_give($userid, 'money', $money);
        }
        if (($does['energy'] ?? 0) < 0) {
            $e = (int)ceil((int)$db->value('SELECT `maxenergy` FROM `users` WHERE `userid` = ?', [$userid]) * -$does['energy'] / 100);
            if (!bar_spend($userid, 'energy', $e)) {
                $why = "It takes {$e} energy.";
                return false;
            }
            $gains['energy'] = -$e;
        }
        $gains['money'] = ($does['units'] ?? 0) < 0 ? -$money : ($money > 0 ? $money : 0);
        if ($f !== null) {
            $f = corner_camp($f, corner_help($userid, null));
            foreach (['morale', 'trust', 'fresh', 'over', 'form'] as $what) {
                $f[$what] = (int)$f[$what] + (int)($does[$what] ?? 0);
            }
            if (isset($does['injury'])) {
                $f['injury'] = $does['injury'];
                $f['injury_until'] = time() + (int)bonus_apply(MCC_CORNER_HURT[$does['injury']][1] * 86400, $userid, 'hospital_time');
            }
            corner_keep($f);
        }
        $m = corner_manager($userid, true);
        corner_regard($userid, $m, (int)($does['honour'] ?? 0), (int)($does['mob'] ?? 0));
        if (isset($does['find'])) {
            $db->exec('UPDATE `v4_corner_managers` SET `find_seed` = ? WHERE `userid` = ?', [random_int(1, 2000000000), $userid]);
        }
        if (isset($does['grudge'])) {
            corner_grudge($userid, (int)$n['stable'] ?: random_int(1, 8), (int)$does['grudge']);
        }
        if (isset($does['later'])) {
            corner_later($userid, (string)$does['later'], (int)$n['fighter'], (int)$n['stable'], 2, 5);
        }
        $db->exec("UPDATE `v4_corner_knocks` SET `state` = ? WHERE `id` = ?", [$way, $id]);
        $said = corner_knock_say($k[$way][1], $n + ['f' => $f, 'cost' => corner_knock_cost($k, $level)]);
        $later = $does;
        return true;
    });
    if ($why === null) {
        if (!empty($later['heat'])) {
            heat_add($userid, (int)$later['heat'], 'let the wrong sort of trouble into your gym');
        }
        foreach (['pym', 'nib'] as $who) {
            if (!empty($later[$who]) && phone_knows($userid, $who)) {
                phone_trust($userid, $who, (int)$later[$who]);
            }
        }
    }
    return $why;
}

// ---- the town

/** Fill the town with people, once: eight stables, twelve to a weight, and a belt or two for the best of them. */
function corner_populate(int $now): void
{
    global $db;
    $rows = [];
    foreach (MCC_CORNER_WEIGHTS as $w => $_) {
        foreach ([24, 28, 31, 34, 38, 42, 46, 50, 55, 61, 68, 76] as $i => $class) {
            $rows[] = corner_newcomer($class + random_int(-2, 2), $w, ($w * 5 + $i) % 8 + 1, $now);
        }
    }
    corner_insert($rows);
    foreach (MCC_CORNER_WEIGHTS as $w => $_) {
        $db->run("INSERT IGNORE INTO `v4_corner_belts` (`weight`, `belt`, `fighter`, `since`, `last`) SELECT ?, 'crown', `id`, ?, ? FROM `v4_corner_fighters` WHERE `state` = 'house' AND `weight` = ? ORDER BY `standing` DESC LIMIT 1", [$w, $now, $now, $w]);
        $db->run("INSERT IGNORE INTO `v4_corner_belts` (`weight`, `belt`, `fighter`, `since`, `last`) SELECT ?, 'tin', `id`, ?, ? FROM `v4_corner_fighters` WHERE `state` = 'house' AND `weight` = ? AND `standing` <= 460 ORDER BY `standing` DESC LIMIT 1", [$w, $now, $now, $w]);
    }
}

function corner_newcomer(float $class, int $weight, int $stable, int $now): array
{
    $likes = corner_people()['stables'][$stable]['likes'];
    $f = corner_make(random_int(1, 2000000000), $class, 'house', $now, $weight, random_int(1, 100) <= 70 ? $likes[random_int(0, 1)] : '');
    $n = (int)round($class / 2.4) + random_int(0, 6);
    $f['won'] = (int)round($n * min(0.9, 0.35 + $class / 160));
    $f['lost'] = $n - $f['won'];
    $f['kos'] = (int)round($f['won'] * ($f['style'] === 'slugger' ? 0.6 : 0.3));
    $cities = array_column(corner_nights($now, 1), 'city');
    return ['stable' => $stable, 'state' => 'house', 'city' => corner_city_of($stable) ?: $cities[0], 'standing' => (int)round($class * 10), 'miles' => random_int(5, 40), 'camp_at' => $now, 'signed' => $now] + $f;
}

/** The city a stable works from: the first few on the line, by the place they have in the list. */
function corner_city_of(int $stable): int
{
    $ids = once('corner_city_ids', function (): array {
        global $db;
        return array_map('intval', array_column($db->all('SELECT `cityid` FROM `cities` ORDER BY `cityminlevel`, `cityid`'), 'cityid'));
    });
    return $ids[min(count($ids), corner_people()['stables'][$stable]['city']) - 1] ?? 0;
}

function corner_insert(array $rows): void
{
    global $db;
    if ($rows) {
        $cols = array_keys($rows[0]);
        $db->run('INSERT INTO `v4_corner_fighters` (`' . implode('`, `', $cols) . '`) VALUES ' . implode(', ', array_fill(0, count($rows), '(' . implode(', ', array_fill(0, count($cols), '?')) . ')')),
            array_merge(...array_map(fn (array $r): array => array_map(fn (string $c) => $r[$c], $cols), $rows)));
    }
}

/**
 * The town's day: fight the bouts of the card that has just opened, make the next one, send home whoever is finished and bring somebody in
 * for them. One request does it: whoever moves `due` on. Bouts between two players are fought here as well.
 */
function corner_tick(?int $now = null): bool
{
    global $db;
    $now ??= time();
    $t = $db->row('SELECT `due` FROM `v4_corner_town` WHERE `id` = 1');
    if ($t === null) {
        $db->transaction(function () use ($db, $now): void {
            $db->run('INSERT IGNORE INTO `v4_corner_town` (`id`, `due`) VALUES (1, ?)', [$now]);
            if ((int)$db->prepared_affected === 1) {
                corner_populate($now);
            }
        });
        $t = $db->row('SELECT `due` FROM `v4_corner_town` WHERE `id` = 1');
    }
    if ((int)$t['due'] > $now || $db->exec('UPDATE `v4_corner_town` SET `due` = ? WHERE `id` = 1 AND `due` = ?', [$now + 120, $t['due']]) !== 1) {
        return false;
    }
    foreach ($db->all("SELECT `id`, `a_user`, `b_user` FROM `v4_corner_bouts` WHERE `state` = 'booked' AND (`a_user` = 0 OR `b_user` > 0) AND `opens` <= ? ORDER BY `id` LIMIT 30", [$now]) as $r) {
        $after = $db->transaction(function () use ($db, $r): ?array {
            // everybody who may be paid is held first, in order, as everywhere else in the game
            players_lock(...array_map('intval', array_filter([$r['a_user'], $r['b_user'], ...array_column($db->all("SELECT `userid` FROM `v4_corner_bets` WHERE `bout` = ? AND `state` = 'open'", [$r['id']]), 'userid')])));
            $b = corner_bout((int)$r['id'], true);
            return $b['state'] === 'booked' ? corner_unattended($b) : null;
        });
        if ($after !== null) {
            corner_after($after);
            foreach ($after['users'] as $u) {
                event_add($u['user'], e($u['name']) . ($u['won'] ? ' beat ' : ($after['winner'] === '' ? ' drew with ' : ' lost to ')) . e($u['them']) . ". <a href='corner.php?bout={$after['bout']}'>Read it</a>");
            }
        }
    }
    $db->exec("UPDATE `v4_corner_bouts` SET `state` = 'off' WHERE `state` = 'asked' AND `opens` <= ?", [$now]);
    $db->exec('UPDATE `v4_corner_bouts` SET `log` = NULL WHERE `done_at` BETWEEN 1 AND ? AND `log` IS NOT NULL', [$now - 30 * 86400]);
    corner_turnover($now);
    corner_make_card($now);
    $next = $now;
    foreach (corner_nights($now, 2) as $c) {
        if ($c['opens'] > $now) {
            $next = $c['opens'];
            break;
        }
    }
    $db->exec('UPDATE `v4_corner_town` SET `due` = ? WHERE `id` = 1', [$next]);
    return true;
}

/** Who is too old or too hurt goes home, and somebody young comes in. A belt nobody holds, or nobody defends, goes to the best there is. */
function corner_turnover(int $now): void
{
    global $db;
    $done = $db->all("SELECT `id`, `weight`, `stable` FROM `v4_corner_fighters` WHERE `state` = 'house' AND `booked` = 0 AND (`miles` >= ? OR `born` < ?) LIMIT 20", [MCC_CORNER_MILES[1], $now - MCC_CORNER_OLD[1] * MCC_CORNER_YEAR]);
    $new = [];
    foreach ($done as $f) {
        $db->exec("UPDATE `v4_corner_fighters` SET `state` = 'gone' WHERE `id` = ?", [$f['id']]);
        if ((int)$f['stable'] > 0) {
            $new[] = corner_newcomer(random_int(26, 60), (int)$f['weight'], (int)$f['stable'], $now);
        }
    }
    corner_insert($new);
    // whoever came off the train goes back to it after a week, and after two months only belts and players' people are remembered
    $db->exec("UPDATE `v4_corner_fighters` SET `state` = 'gone' WHERE `state` = 'house' AND `stable` = 0 AND `signed` < ? AND `rested_until` < ? AND `id` NOT IN (SELECT `fighter` FROM `v4_corner_belts`) AND `id` NOT IN (SELECT `b` FROM `v4_corner_bouts` WHERE `state` IN ('booked', 'on'))", [$now - 7 * 86400, $now]);
    $db->exec("DELETE FROM `v4_corner_bouts` WHERE `state` IN ('done', 'off') AND `belt` = '' AND `opens` < ? LIMIT 500", [$now - 60 * 86400]);
    $db->exec("DELETE FROM `v4_corner_fighters` WHERE `state` = 'gone' AND `userid` = 0 AND `signed` < ? AND `id` NOT IN (SELECT `a` FROM `v4_corner_bouts` UNION SELECT `b` FROM `v4_corner_bouts`) LIMIT 500", [$now - 60 * 86400]);
    $db->exec("DELETE FROM `v4_corner_knocks` WHERE `state` <> 'open' AND `at` < ? LIMIT 500", [$now - 60 * 86400]);
    $db->exec("DELETE FROM `v4_corner_bets` WHERE `state` <> 'open' AND `at` < ? LIMIT 500", [$now - 60 * 86400]);
    foreach ($db->all("SELECT `t`.`weight`, `t`.`belt`, `f`.`state`, `f`.`standing` FROM `v4_corner_belts` AS `t` LEFT JOIN `v4_corner_fighters` AS `f` ON `f`.`id` = `t`.`fighter`
                       WHERE (`f`.`id` IS NULL OR `f`.`state` NOT IN ('house', 'own') OR (`t`.`belt` = 'tin' AND `f`.`standing` > 560) OR (`f`.`state` = 'own' AND `t`.`last` < ?)) AND (`f`.`booked` IS NULL OR `f`.`booked` = 0)", [$now - 21 * 86400]) as $t) {
        $best = $db->value("SELECT `id` FROM `v4_corner_fighters` WHERE `state` = 'house' AND `weight` = ? AND `standing` <= ? ORDER BY `standing` DESC LIMIT 1", [$t['weight'], $t['belt'] === 'tin' ? 500 : 9999], 0);
        $db->exec('UPDATE `v4_corner_belts` SET `fighter` = ?, `since` = ?, `last` = ?, `defended` = 0 WHERE `weight` = ? AND `belt` = ?', [$best, $now, $now, $t['weight'], $t['belt']]);
    }
}

/** Match the town's own for the next night: two bouts in each hall, between people who ought to have a fight of it. */
function corner_make_card(int $now): void
{
    global $db;
    $next = array_values(array_filter(corner_nights($now, 2), fn (array $c): bool => $c['opens'] > $now));
    $next = array_values(array_filter($next, fn (array $c): bool => $c['card'] === $next[0]['card']));
    if ((int)$db->value('SELECT COUNT(*) FROM `v4_corner_bouts` WHERE `card` = ? AND `a_user` = 0', [$next[0]['card']]) > 0) {
        return;
    }
    $belts = $db->all('SELECT `weight`, `belt`, `fighter` FROM `v4_corner_belts`');
    $holds = [];
    foreach ($belts as $t) {
        $holds[(int)$t['fighter']] = $t['belt'];
    }
    $free = $db->all("SELECT * FROM `v4_corner_fighters` WHERE `state` = 'house' AND `stable` > 0 AND `booked` = 0 AND `rested_until` <= ? ORDER BY RAND()", [$next[0]['opens']]);
    $want = ['club' => [0, 420], 'hall' => [330, 640], 'big' => [520, 1000]];
    $taken = [];
    foreach ($next as $c) {
        $n = 0;
        foreach ($free as $i => $a) {
            if ($n >= 2 || isset($taken[$i]) || (int)$a['standing'] < $want[$c['tier']][0] || (int)$a['standing'] > $want[$c['tier']][1]) {
                continue;
            }
            $j = null;                                         // whoever is nearest on the ladder, from another stable
            foreach ($free as $k => $o) {
                $gap = abs((int)$a['standing'] - (int)$o['standing']);
                if ($k !== $i && !isset($taken[$k]) && (int)$o['weight'] === (int)$a['weight'] && (int)$o['stable'] !== (int)$a['stable'] && $o['last'] !== $a['last'] && $gap <= 90 && ($j === null || $gap < abs((int)$a['standing'] - (int)$free[$j]['standing']))) {
                    $j = $k;
                }
            }
            if ($j !== null) {
                $b = $free[$j];
                $rounds = match ($c['tier']) { 'club' => 6, 'hall' => 8, default => 10 };
                $belt = $c['tier'] === 'club' ? '' : ($holds[(int)$a['id']] ?? $holds[(int)$b['id']] ?? '');
                $belt = $belt === ($c['tier'] === 'big' ? 'crown' : 'tin') ? $belt : '';
                $db->insert('v4_corner_bouts', ['card' => $c['card'], 'slot' => $c['slot'], 'city' => $c['city'], 'tier' => $c['tier'], 'opens' => $c['opens'], 'closes' => $c['closes'], 'weight' => $a['weight'], 'rounds' => $rounds, 'a' => $a['id'], 'b' => $b['id'], 'belt' => $belt,
                    'chance' => corner_chance(corner_opponent($a), corner_opponent($b), $rounds, (int)$a['city'] === $c['city'] ? 1 : 0, (int)$b['city'] === $c['city'] ? 1 : 0)]);
                $taken[$i] = (int)$a['id'];
                $taken[$j] = (int)$b['id'];
                $n++;
            }
        }
    }
    if ($taken) {
        $db->exec('UPDATE `v4_corner_fighters` SET `booked` = ? WHERE `id` IN (' . implode(', ', array_fill(0, count($taken), '?')) . ')', [$next[0]['card'], ...array_values($taken)]);
    }
}
