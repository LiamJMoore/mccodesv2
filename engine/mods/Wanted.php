<?php
declare(strict_types=1);

/**
 * The Most Wanted: one villain at a time that the whole city fights together.
 *
 * There is one health bar and everybody hits it. Its size comes from who has been playing: how many players were on
 * in the last week and how hard they hit, so a server of three and a server of three thousand both need two or three
 * days. It then learns: a target that fell too fast makes the next one tougher, one that got away makes it softer.
 *
 * A hit costs a quarter of a full bar of energy, whatever the player's level, and there are eight a day. The choice
 * is how to go in. Each way uses a different battle stat, and is worth more or less against what the target is doing,
 * which changes through the day in an order anybody can read off the page. Each villain also has a habit of their own.
 *
 * When the target falls the pot is shared out by damage, with a part split evenly between all who really helped and
 * something for the last hit. Nobody has to collect it. If time runs out, helpers are still paid something.
 */
const MCC_WANTED_HITS_A_DAY = 8;
const MCC_WANTED_ENERGY = 0.25;            // of the player's full bar, for one hit
const MCC_WANTED_DAYS = 2.5;               // how long a target should last...
const MCC_WANTED_STAYS = 4 * 86400;        // ...and how long before they get away
const MCC_WANTED_REST = 8 * 3600;          // between one target and the next
const MCC_WANTED_MIN_HITS = 3;             // hits that count as real help: a share of the even part, and the takedown on your record

const MCC_WANTED_BASE = 40;                // damage = this x (stat to the power below) x guard x habit x luck
const MCC_WANTED_POWER = 0.35;             // ten times the stat hits a bit over twice as hard, so newcomers matter
const MCC_WANTED_CRIT = 10;                // percent of hits that do double
const MCC_WANTED_HOME = 15;                // percent more for hitting them in the city they are hiding in
const MCC_WANTED_TYPICAL = 1.45;           // what guard, luck and doubles come to for an average hit; sets the health

const MCC_WANTED_POT_BASE = 6000;          // the pot, for each player expected to help...
const MCC_WANTED_POT_LEVEL = 2500;         // ...plus this for each level of the average active player (up to 50)
const MCC_WANTED_EVEN = 30;                // percent of the pot split evenly between those who really helped
const MCC_WANTED_LAST = 5;                 // percent of the pot for the last hit, on top
const MCC_WANTED_ESCAPE = 40;              // percent of a share that is paid if the target gets away
const MCC_WANTED_CRYSTALS = ['helper' => 3, 'top' => 7, 'last' => 5, 'escaped' => 1];

/** The ways to go in: name, the stat that drives it, icon, what it looks like. */
const MCC_WANTED_WAYS = [
    'rush' => ['name' => 'Kick the door in', 'stat' => 'strength', 'icon' => 'fist'],
    'ambush' => ['name' => 'Wait in the alley', 'stat' => 'agility', 'icon' => 'mask'],
    'press' => ['name' => 'Trade blows', 'stat' => 'guard', 'icon' => 'shield'],
];
/** What the target is doing, in the order they do it, and what each way is worth meanwhile. */
const MCC_WANTED_GUARDS = [
    ['name' => 'Watching the street', 'text' => 'Eyes on the alley. Nobody on the door.', 'worth' => ['rush' => 1.6, 'ambush' => 0.6, 'press' => 1.0]],
    ['name' => 'Behind the muscle', 'text' => 'Hired hands at the front, and nothing at the back.', 'worth' => ['rush' => 0.6, 'ambush' => 1.6, 'press' => 1.0]],
    ['name' => 'Out of breath', 'text' => 'Backed up against a wall and swinging wide.', 'worth' => ['rush' => 1.0, 'ambush' => 0.6, 'press' => 1.6]],
];
const MCC_WANTED_TURN = 1200;              // seconds before they change what they are doing

/**
 * The roster. 'habit' is one of: thick (rushing does a third less), slippery (one hit in four only grazes, unless you
 * waited in the alley), spiteful (every hit costs you health), learns (the way you used last time does a third less),
 * restless (changes guard three times as fast), crowded (more damage for each other player who hit in the last hour),
 * glass (doubles come up far more often, other hits do less), cornered (all hits do more once they are under half).
 */
const MCC_WANTED = [
    'marrow' => ['name' => 'Mother Marrow', 'crime' => 'Owner of nine butcher shops and no cattle', 'habit' => 'spiteful', 'habit_name' => 'Keeps the cleaver handy',
        'habit_text' => 'Every hit you land costs you a tenth of your health.', 'story' => 'She fed half of {city} through the hard winter and never once said on what. The recipe has come to light.'],
    'ledger' => ['name' => 'Silas Crane, the Ledger', 'crime' => 'Embezzlement, with footnotes', 'habit' => 'learns', 'habit_name' => 'Writes everything down',
        'habit_text' => 'Go in the same way twice running and it does a third less.', 'story' => 'He kept the books for every crooked outfit in {city}, and he kept copies. Four bosses want him quiet. So does the taxman.'],
    'tuesday' => ['name' => 'Big Tuesday', 'crime' => 'Eleven doors, two trams, one bridge', 'habit' => 'thick', 'habit_name' => 'Built like a vault',
        'habit_text' => 'Kicking the door in does a third less. The door is Tuesday.', 'story' => 'Nobody remembers what happened to Monday. Big Tuesday works the doors in {city} and has stopped letting people out.'],
    'lamplighter' => ['name' => 'The Lamplighter', 'crime' => 'Arson, by appointment', 'habit' => 'restless', 'habit_name' => 'Cannot stand still',
        'habit_text' => 'Changes guard three times as often as anybody else.', 'story' => 'Used to light the lamps in {city} for a wage. Then the city went electric, and the lamplighter went freelance.'],
    'vane' => ['name' => 'Dolores Vane', 'crime' => 'Widowed five times, twice in one week', 'habit' => 'slippery', 'habit_name' => 'Gone before you look twice',
        'habit_text' => 'One hit in four only grazes her, unless you waited in the alley.', 'story' => 'Five husbands, five policies, one hat. She is somewhere in {city}, and there is an engagement notice in the paper.'],
    'nickel' => ['name' => 'Father Nickel', 'crime' => 'Selling the same church four times', 'habit' => 'crowded', 'habit_name' => 'Has a flock',
        'habit_text' => 'Hits do 4% more for each other player who hit him in the last hour, up to 40%.', 'story' => 'No parish will own up to him. The collection plate goes round {city} twice a day, and there are men walking behind it.'],
    'ferro' => ['name' => 'The Ferro Twins', 'crime' => 'Forgery, and each other&#39;s alibis', 'habit' => 'glass', 'habit_name' => 'Two heads, one plan',
        'habit_text' => 'One hit in three catches them both and does double. The rest do a fifth less.', 'story' => 'One prints the money and the other spends it. {city} has been arguing for years about which is which.'],
    'oakum' => ['name' => 'Captain Oakum', 'crime' => 'Sank his own ship, then sold it', 'habit' => 'cornered', 'habit_name' => 'Takes on water',
        'habit_text' => 'Under half health, every hit does 30% more.', 'story' => 'Brought crates into {city} for thirty years and never opened one in front of a customs man. Now he is living in one.'],
];

/** What the villain is doing at a moment: ['at' => which guard, 'turn' => how many turns so far, 'left' => seconds, 'length' => of a turn]. */
function wanted_guard(array $boss, int $now): array
{
    $length = MCC_WANTED[$boss['villain']]['habit'] === 'restless' ? intdiv(MCC_WANTED_TURN, 3) : MCC_WANTED_TURN;
    $since = max(0, $now - (int)$boss['began']);
    $turn = intdiv($since, $length);
    return ['at' => $turn % count(MCC_WANTED_GUARDS), 'turn' => $turn, 'left' => $length - $since % $length, 'length' => $length];
}

/** Damage before luck: stat, guard, habit, being in the right city, and the player's bonuses. */
function wanted_strength(array $boss, array $who, string $way, int $guard, string $last_way, int $others): float
{
    $d = MCC_WANTED_BASE * max(1.0, (float)$who[MCC_WANTED_WAYS[$way]['stat']]) ** MCC_WANTED_POWER * MCC_WANTED_GUARDS[$guard]['worth'][$way];
    $d *= match (MCC_WANTED[$boss['villain']]['habit']) {
        'thick' => $way === 'rush' ? 0.67 : 1,
        'learns' => $way === $last_way ? 0.67 : 1,
        'crowded' => 1 + min(40, 4 * $others) / 100,
        'cornered' => (int)$boss['health'] * 2 < (int)$boss['maxhealth'] ? 1.3 : 1,
        default => 1,
    };
    if ((int)$who['location'] === (int)$boss['city']) {
        $d *= 1 + MCC_WANTED_HOME / 100;
    }
    return bonus_apply($d, (int)$who['userid'], 'fight_damage');
}

function wanted_energy(int $maxenergy): int
{
    return max(1, (int)ceil($maxenergy * MCC_WANTED_ENERGY));
}

/** The target being hunted, or the last one if nobody is. Null on a game that has never had one. For a player, `today` and `day` of their wanted_mine() as well. */
function wanted_current(int $userid = 0): ?array
{
    global $db;
    return $db->row('SELECT `w`.*, `c`.`cityname`, `u`.`username` AS `last_name`' . ($userid > 0 ? ', `h`.`today`, `h`.`day`' : '') . ' FROM `v4_wanted` AS `w` LEFT JOIN `cities` AS `c` ON `c`.`cityid` = `w`.`city`
                     LEFT JOIN `users` AS `u` ON `u`.`userid` = `w`.`last_hit`' . ($userid > 0 ? " LEFT JOIN `v4_wanted_hits` AS `h` ON `h`.`boss` = `w`.`id` AND `h`.`userid` = {$userid}" : '') . ' ORDER BY `w`.`id` DESC LIMIT 1');
}

/** What this player has done to a target. Hits from an earlier day do not count towards today's. */
function wanted_mine(int $boss, int $userid): array
{
    global $db;
    $r = $db->row('SELECT * FROM `v4_wanted_hits` WHERE `boss` = ? AND `userid` = ?', [$boss, $userid])
        ?? ['damage' => 0, 'hits' => 0, 'today' => 0, 'day' => '', 'last_way' => '', 'money' => 0, 'crystals' => 0, 'paid' => 0];
    if ($r['day'] !== date('Y-m-d')) {
        $r['today'] = 0;
    }
    return $r;
}

/** How many other players hit this target in the last hour. */
function wanted_others(int $boss, int $userid, int $now): int
{
    global $db;
    return (int)$db->value('SELECT COUNT(*) FROM `v4_wanted_hits` WHERE `boss` = ? AND `last_at` > ? AND `userid` <> ?', [$boss, $now - 3600, $userid]);
}

/**
 * One hit. Returns ['error' => why not] or what happened: 'damage', 'double', 'graze', 'exp', 'hurt' (health lost),
 * 'guard' (which one it met), 'way', 'fell' (this was the last hit), 'boss'.
 *
 * The target's row is locked first and everything is read after that, so hits from the whole city arrive one at a
 * time: the health bar, the day's limit, the energy and the last hit are each right however many come at once.
 * $saw is the turn the player was looking at: a hit sent just as the guard changes is taken as it was seen.
 */
function wanted_hit(int $userid, int $id, string $way, int $saw = -1, ?int $now = null): array
{
    global $db;
    $now ??= time();
    if (!isset(MCC_WANTED_WAYS[$way])) {
        return ['error' => 'Pick a way in first.'];
    }
    $out = $db->transaction(function () use ($db, $userid, $id, $way, $saw, $now) {
        $boss = $db->row('SELECT * FROM `v4_wanted` WHERE `id` = ? FOR UPDATE', [$id]);
        if ($boss === null || $boss['status'] !== 'open') {
            return ['error' => $boss !== null && $boss['status'] === 'fallen' ? 'Too late. Somebody else got the last hit in.' : 'They are gone.'];
        }
        if ((int)$boss['ends'] <= $now) {
            return ['error' => 'They have slipped out of town.'];
        }
        $who = $db->row('SELECT `u`.`userid`, `level`, `energy`, `maxenergy`, `hp`, `maxhp`, `location`, `hospital`, `jail`, `strength`, `agility`, `guard`
                         FROM `users` AS `u` INNER JOIN `userstats` AS `s` ON `s`.`userid` = `u`.`userid` WHERE `u`.`userid` = ? FOR UPDATE', [$userid]);
        if ($who === null || $who['hospital'] > 0 || $who['jail'] > 0) {
            return ['error' => 'You are in no position to hit anybody.'];
        }
        $mine = wanted_mine($id, $userid);
        if ((int)$mine['today'] >= MCC_WANTED_HITS_A_DAY) {
            return ['error' => 'You have had your ' . MCC_WANTED_HITS_A_DAY . ' hits for today. More at midnight.'];
        }
        $habit = MCC_WANTED[$boss['villain']]['habit'];
        $hurt = $habit === 'spiteful' ? (int)ceil($who['maxhp'] / 10) : 0;
        if ((int)$who['hp'] <= max(1, $hurt)) {
            return ['error' => 'You are too badly hurt to go in. Heal up first.'];
        }
        if (!bar_spend($userid, 'energy', wanted_energy((int)$who['maxenergy']))) {
            return ['error' => 'You need ' . wanted_energy((int)$who['maxenergy']) . ' energy for a hit.'];
        }
        if ($hurt > 0) {
            bar_spend($userid, 'hp', $hurt);
        }
        $g = wanted_guard($boss, $now);
        $guard = $saw === $g['turn'] - 1 && $g['length'] - $g['left'] < 10 ? $saw % count(MCC_WANTED_GUARDS) : $g['at'];
        $d = wanted_strength($boss, $who, $way, $guard, $mine['last_way'], $habit === 'crowded' ? wanted_others($id, $userid, $now) : 0) * random_int(85, 115) / 100;
        $double = random_int(1, 100) <= ($habit === 'glass' ? 33 : MCC_WANTED_CRIT);
        $graze = $habit === 'slippery' && $way !== 'ambush' && random_int(1, 4) === 1;
        $d *= ($double ? 2 : ($habit === 'glass' ? 0.8 : 1)) * ($graze ? 0.5 : 1);
        $damage = min((int)$boss['health'], max(1, (int)round($d)));
        $left = (int)$boss['health'] - $damage;
        $half = $left * 2 <= (int)$boss['maxhealth'];
        $db->run('INSERT INTO `v4_wanted_hits` (`boss`, `userid`, `damage`, `hits`, `day`, `today`, `last_way`, `last_at`) VALUES (?, ?, ?, 1, ?, 1, ?, ?)
                  ON DUPLICATE KEY UPDATE `damage` = `damage` + VALUES(`damage`), `hits` = `hits` + 1, `today` = ?, `day` = VALUES(`day`), `last_way` = VALUES(`last_way`), `last_at` = VALUES(`last_at`)',
            [$id, $userid, $damage, date('Y-m-d'), $way, $now, (int)$mine['today'] + 1]);
        $db->exec('UPDATE `v4_wanted` SET `health` = ?, `last_hit` = ?, `half` = ? WHERE `id` = ?', [$left, $userid, $half ? 1 : 0, $id]);
        $exp = (int)bonus_apply(max(1, intdiv((int)(($who['level'] + 1) ** 3 * 2.2), 250)), $userid, 'exp_gain');
        $db->exec('UPDATE `users` SET `exp` = `exp` + ? WHERE `userid` = ?', [$exp, $userid]);
        $boss['health'] = $left;
        if ($left === 0) {
            wanted_close($boss, 'fallen', $userid, $now);
        } elseif ($half && !(int)$boss['half']) {
            wire_post('boss', $userid, 'put ' . wanted_name($boss) . ' under half health', (int)$boss['city']);
        }
        return ['error' => '', 'damage' => $damage, 'double' => $double, 'graze' => $graze, 'exp' => $exp, 'hurt' => $hurt, 'guard' => $guard, 'way' => $way, 'fell' => $left === 0, 'boss' => $boss];
    });
    if ($out['error'] === '') {
        progress_add($userid, 'boss_damage', $out['damage']);
        if ($out['fell']) {
            wanted_pay($id);
        }
    }
    return $out;
}

/** The villain's name as plain text (the roster holds HTML). */
function wanted_name(array $boss): string
{
    return html_entity_decode(MCC_WANTED[$boss['villain']]['name'], ENT_QUOTES, 'ISO-8859-1');
}

/**
 * The hunt is over: write down what everybody is owed. Runs inside the transaction that holds the target's row, and
 * only while its status is 'open', so there is one reckoning. wanted_pay() then hands the money over.
 * The Twelve (Cast.php) have their share of the pot for what they did. What only one can have, for the last hit and for the most damage, goes to the best of the others.
 */
function wanted_close(array $boss, string $status, int $killer, int $now): void
{
    global $db;
    $id = (int)$boss['id'];
    $pot = (int)$boss['pot'];
    if ($db->exec("UPDATE `v4_wanted` SET `status` = ?, `ended` = ? WHERE `id` = ? AND `status` = 'open'", [$status, $now, $id]) !== 1) {
        return;
    }
    $sum = $db->row('SELECT COALESCE(SUM(`damage`), 0) AS `damage`, COALESCE(SUM(`hits` >= ?), 0) AS `helpers`, COUNT(*) AS `all` FROM `v4_wanted_hits` WHERE `boss` = ?', [MCC_WANTED_MIN_HITS, $id]);
    $c = MCC_WANTED_CRYSTALS;
    if ($status === 'escaped') {
        // the same share of the pot as the share of the health they took off, cut down
        $db->exec('UPDATE `v4_wanted_hits` SET `money` = FLOOR(? * `damage` / ?), `crystals` = IF(`hits` >= ?, ?, 0) WHERE `boss` = ?',
            [intdiv($pot * MCC_WANTED_ESCAPE, 100), max(1, (int)$boss['maxhealth']), MCC_WANTED_MIN_HITS, $c['escaped'], $id]);
        wire_post('boss', 0, wanted_name($boss) . ' slipped out of town with ' . max(1, (int)round(100 * $boss['health'] / max(1, $boss['maxhealth']))) . '% health left', (int)$boss['city']);
        return;
    }
    $even = (int)$sum['helpers'] > 0 ? intdiv($pot * MCC_WANTED_EVEN, 100) : 0;
    $db->exec('UPDATE `v4_wanted_hits` SET `money` = FLOOR(? * `damage` / ?) + IF(`hits` >= ?, ?, 0), `crystals` = IF(`hits` >= ?, ?, 0) WHERE `boss` = ?',
        [$pot - $even, max(1, (int)$sum['damage']), MCC_WANTED_MIN_HITS, intdiv($even, max(1, (int)$sum['helpers'])), MCC_WANTED_MIN_HITS, $c['helper'], $id]);
    $from = 'FROM `v4_wanted_hits` WHERE `boss` = ?' . cast_not_sql('`userid`');
    $people = (int)$db->value("SELECT COUNT(*) {$from}", [$id]);
    $top = (int)$db->value("SELECT `userid` {$from} ORDER BY `damage` DESC, `last_at` LIMIT 1", [$id], 0);
    $db->exec('UPDATE `v4_wanted_hits` SET `money` = `money` + ?, `crystals` = `crystals` + ? WHERE `boss` = ? AND `userid` = ?', [intdiv($pot * MCC_WANTED_LAST, 100), $c['last'], $id, cast_is($killer) ? $top : $killer]);
    if ($people > 1) {                                // no prize for beating nobody
        $db->exec('UPDATE `v4_wanted_hits` SET `crystals` = `crystals` + ? WHERE `boss` = ? AND `userid` = ?', [$c['top'], $id, $top]);
    }
    wire_post('boss', $killer, 'landed the last hit on ' . wanted_name($boss) . '. ' . ((int)$sum['all'] === 1 ? 'They did it alone.' : implode(' and ', array_filter([$people > 0 ? number_format($people) . ($people === 1 ? ' player' : ' players') : '', $people < (int)$sum['all'] ? 'some of the Twelve' : ''])) . ' share ' . money_formatter($pot)), (int)$boss['city']);
}

/**
 * Hand over what wanted_close() wrote down, fifty players at a time, each fifty in one transaction: their rows are
 * locked while unpaid, credited, told, and marked paid together. A second request waits and then finds the next
 * fifty, or none. If a request dies part way, city_tick() carries on from there. Returns the number of players paid.
 */
function wanted_pay(int $id, int $rounds = 20): int
{
    global $db;
    $boss = $db->row('SELECT * FROM `v4_wanted` WHERE `id` = ?', [$id]);
    if ($boss === null || $boss['status'] === 'open') {
        return 0;
    }
    $name = MCC_WANTED[$boss['villain']]['name'];
    $said = $boss['status'] === 'fallen' ? "{$name} is down. Your share: \$" : "{$name} got away. For your trouble: \$";
    $paid = 0;
    do {
        $n = $db->transaction(function () use ($db, $id, $name, $said) {
            $ids = array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_wanted_hits` WHERE `boss` = ? AND `paid` = 0 ORDER BY `userid` LIMIT 50 FOR UPDATE', [$id]), 'userid'));
            if (!$ids) {
                return 0;
            }
            $in = '(' . implode(',', array_fill(0, count($ids), '?')) . ')';
            $from = "FROM `v4_wanted_hits` AS `h` INNER JOIN `users` AS `u` ON `u`.`userid` = `h`.`userid` WHERE `h`.`boss` = ? AND `h`.`userid` IN {$in}";
            $db->exec("UPDATE `users` AS `u` INNER JOIN `v4_wanted_hits` AS `h` ON `h`.`userid` = `u`.`userid` SET `u`.`money` = `u`.`money` + `h`.`money`, `u`.`crystals` = `u`.`crystals` + `h`.`crystals`,
                       `u`.`new_events` = `u`.`new_events` + 1 WHERE `h`.`boss` = ? AND `h`.`userid` IN {$in}", [$id, ...$ids]);
            foreach (['money', 'crystals'] as $wallet) {
                $db->run("INSERT INTO `v3_ledger` (`userid`, `wallet`, `delta`, `at`, `page`, `note`) SELECT `h`.`userid`, '{$wallet}', `h`.`{$wallet}`, ?, 'wanted.php', ? {$from} AND `h`.`{$wallet}` > 0",
                    [time(), substr(html_entity_decode($name, ENT_QUOTES, 'ISO-8859-1'), 0, 80), $id, ...$ids]);
            }
            $db->run("INSERT INTO `events` (`evUSER`, `evTIME`, `evREAD`, `evTEXT`) SELECT `h`.`userid`, ?, 0, CONCAT(?, FORMAT(`h`.`money`, 0), IF(`h`.`crystals` > 0, CONCAT(' and ', `h`.`crystals`, ' gold'), ''), '. <a href=\\'wanted.php\\'>Most Wanted</a>') {$from}",
                [time(), $said, $id, ...$ids]);
            $db->exec("UPDATE `v4_wanted_hits` SET `paid` = 1 WHERE `boss` = ? AND `userid` IN {$in}", [$id, ...$ids]);
            return count($ids);
        });
        $paid += $n;
    } while ($n === 50 && --$rounds > 0);
    return $paid;
}

/**
 * Put takedowns on this player's record. Done by the player's own next visit, not when the target falls, because
 * counters set off missions and badges that need the player themselves. Each takedown is counted once.
 */
function wanted_count(int $userid): int
{
    global $db;
    $n = $db->exec("UPDATE `v4_wanted_hits` AS `h` INNER JOIN `v4_wanted` AS `w` ON `w`.`id` = `h`.`boss` SET `h`.`counted` = 1
                    WHERE `h`.`userid` = ? AND `h`.`counted` = 0 AND `h`.`hits` >= ? AND `w`.`status` = 'fallen'", [$userid, MCC_WANTED_MIN_HITS]);
    if ($n > 0) {
        progress_add($userid, 'bosses', $n);
    }
    return $n;
}

/** How many of $n active players can be expected to turn up, as a number of players hitting every day. */
function wanted_turnout(int $n): float
{
    return $n * (0.35 + 0.65 / sqrt(max(1, $n)));
}

/** How much tougher or softer than usual the next target should be, from how the last one went. */
function wanted_factor(array $last, int $now): float
{
    $dealt = max(0.02, 1 - $last['health'] / max(1, $last['maxhealth']));
    $days = max(3600, ((int)$last['ended'] ?: $now) - (int)$last['began']) / 86400 / $dealt;      // how long a full bar would have taken at that pace
    return max(0.2, min(4.0, (float)$last['factor'] * max(0.5, min(1.6, MCC_WANTED_DAYS / $days))));
}

/** Put up a new face. Not one of the last five. Returns its id. */
function wanted_start(int $now, ?string $villain = null): int
{
    global $db;
    $last = $db->all('SELECT * FROM `v4_wanted` ORDER BY `id` DESC LIMIT 5');
    if ($villain === null) {
        $free = array_values(array_diff(array_keys(MCC_WANTED), array_column($last, 'villain')));
        $villain = $free[random_int(0, count($free) - 1)];
    }
    $a = $db->row('SELECT COUNT(*) AS `n`, COALESCE(AVG(`u`.`level`), 1) AS `level`, AVG(POW(GREATEST(1, (`s`.`strength` + `s`.`agility` + `s`.`guard`) / 3), ?)) AS `power`
                   FROM `users` AS `u` INNER JOIN `userstats` AS `s` ON `s`.`userid` = `u`.`userid` WHERE `u`.`laston` > ?', [MCC_WANTED_POWER, $now - 7 * 86400]);
    $n = max(1, (int)$a['n']);
    $factor = $last ? wanted_factor($last[0], $now) : 1.0;
    $health = (int)round(wanted_turnout($n) * MCC_WANTED_HITS_A_DAY * MCC_WANTED_DAYS * MCC_WANTED_BASE * (float)($a['power'] ?? 10 ** MCC_WANTED_POWER) * MCC_WANTED_TYPICAL * $factor);
    $pot = (int)round(max(1, wanted_turnout($n)) * (MCC_WANTED_POT_BASE + MCC_WANTED_POT_LEVEL * max(1, min(50, (float)$a['level']))), -2);
    $cities = $db->all('SELECT `cityid`, `cityname` FROM `cities` WHERE `cityminlevel` <= ? ORDER BY `cityid`', [max(1, (int)$a['level'])]);      // somewhere most players could go
    $city = $cities ? $cities[random_int(0, count($cities) - 1)] : ['cityid' => 0, 'cityname' => 'the city'];
    $id = $db->insert('v4_wanted', ['villain' => $villain, 'city' => (int)$city['cityid'], 'health' => $health, 'maxhealth' => $health, 'factor' => $factor, 'players' => $n, 'pot' => $pot, 'began' => $now, 'ends' => $now + MCC_WANTED_STAYS]);
    wire_post('boss', 0, wanted_name(['villain' => $villain]) . " has been seen in {$city['cityname']}. There is " . money_formatter($pot) . ' in it for whoever helps', (int)$city['cityid']);
    return $id;
}

/** Let a target go whose time is up, finish any payments, put up the next one. Returns when it next has something to do. Called by city_tick(). */
function wanted_tick(int $now): int
{
    global $db;
    $boss = $db->row('SELECT * FROM `v4_wanted` ORDER BY `id` DESC LIMIT 1');
    if ($boss !== null && $boss['status'] === 'open' && (int)$boss['ends'] <= $now) {
        $db->transaction(function () use ($db, $boss, $now) {
            $fresh = $db->row("SELECT * FROM `v4_wanted` WHERE `id` = ? AND `status` = 'open' FOR UPDATE", [$boss['id']]);
            if ($fresh !== null) {                         // a last hit may have beaten us to it
                wanted_close($fresh, 'escaped', 0, $now);
            }
        });
        $boss = $db->row('SELECT * FROM `v4_wanted` WHERE `id` = ?', [$boss['id']]);
    }
    if ($boss !== null && $boss['status'] !== 'open') {
        wanted_pay((int)$boss['id']);
    }
    if ($boss === null || ($boss['status'] !== 'open' && (int)$boss['ended'] + MCC_WANTED_REST <= $now)) {
        wanted_start($now);
        return $now + MCC_WANTED_STAYS;
    }
    return $boss['status'] === 'open' ? (int)$boss['ends'] : (int)$boss['ended'] + MCC_WANTED_REST;
}

/** A length of time in words: '2 days and 5 hours', '40 minutes'. */
function wanted_span(int $s): string
{
    $say = fn (int $n, string $what): string => "{$n} {$what}" . ($n === 1 ? '' : 's');
    [$d, $h] = [intdiv($s, 86400), intdiv($s % 86400, 3600)];
    return $d > 0 ? $say($d, 'day') . ($h > 0 ? ' and ' . $say($h, 'hour') : '') : ($h > 0 ? $say($h, 'hour') : $say(max(1, intdiv($s, 60)), 'minute'));
}

/** The people on a target, hardest first: ['userid', 'username', 'damage', 'hits', 'last_at']. */
function wanted_board(int $boss, int $limit = 10): array
{
    global $db;
    return $db->all('SELECT `h`.`userid`, `h`.`damage`, `h`.`hits`, `h`.`last_at`, `h`.`money`, `u`.`username` FROM `v4_wanted_hits` AS `h` INNER JOIN `users` AS `u` ON `u`.`userid` = `h`.`userid`
                     WHERE `h`.`boss` = ? ORDER BY `h`.`damage` DESC, `h`.`last_at` LIMIT ' . max(1, min(50, $limit)), [$boss]);
}

/** The big health bar, with what is left in figures. */
function wanted_bar(array $boss): string
{
    $p = $boss['maxhealth'] > 0 ? 100 * $boss['health'] / $boss['maxhealth'] : 0;
    $shown = (int)$boss['health'] > 0 ? max(1, (int)round($p)) : 0;
    return "<div class='mw-health' role='meter' aria-label='How much fight they have left' aria-valuemin='0' aria-valuemax='100' aria-valuenow='{$shown}'><i style='--v:" . round($p, 2) . "%'></i></div>
        <p class='mw-left'><b data-mw='left'>" . number_format((int)$boss['health']) . "</b> <span>of " . number_format((int)$boss['maxhealth']) . " health left</span><em data-mw='share'>{$shown}%</em></p>";
}

/** For the dashboard: who the city is hunting, how it is going, and the way there. Two or three queries. */
function wanted_home(): string
{
    global $userid;
    $boss = wanted_current((int)$userid);
    if ($boss === null) {
        return '';
    }
    if ($boss['status'] === 'fallen') {
        wanted_count((int)$userid);         // anything older is counted when they next open wanted.php
    }
    $v = MCC_WANTED[$boss['villain']];
    $now = time();
    $text = '';
    if ($boss['status'] === 'open' && (int)$boss['ends'] > $now) {
        $left = MCC_WANTED_HITS_A_DAY - ($boss['day'] === date('Y-m-d') ? (int)$boss['today'] : 0);
        $text = wanted_bar($boss) . "<p class='mw-go'><a class='btn' href='wanted.php'>" . ($left > 0 ? 'Take a swing' : 'See the board') . '</a> <small>' . ($left > 0 ? "{$left} hit" . ($left === 1 ? '' : 's') . ' left today' : 'No hits left today') . '</small></p>';
        $head = 'Seen in ' . e((string)$boss['cityname']);
    } else {
        $head = $boss['status'] === 'fallen' ? 'Taken down by ' . e((string)$boss['last_name']) . ' and friends' : 'Got away';
        $text = "<p class='mw-go'><a class='btn ghost' href='wanted.php'>Who got what</a></p>";
    }
    return "<section class='box mw-home'><a class='mw-small' href='wanted.php' tabindex='-1' aria-hidden='true'>" . wanted_poster($boss['villain'], $boss['status']) . "</a><div><h4>{$v['name']}</h4><p>{$head}</p>{$text}</div></section>";
}
