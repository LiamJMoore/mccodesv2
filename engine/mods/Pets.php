<?php
declare(strict_types=1);

/**
 * Pets and pet racing. A player adopts one animal, feeds it, trains it, and enters it in races against five rivals
 * of its own class. Training makes it faster and tougher; a well-fed pet runs better; racing costs an entry fee and
 * pays the first three home.
 *
 * Every day has the same three races for everybody: one short, one middling, one long, one on each kind of ground, paired
 * differently from day to day. An animal has a ground and a distance it likes. Before each race its owner sees who else
 * is running and how they usually run, and gives one order: go off fast, sit behind, or save it. What matters is how many
 * others go off fast: with nobody else in front it is easy there, one is there to be followed, and two or more tire each other out.
 *
 * Racing teaches more than it trains, so a pet that races a lot is soon in a class above its own legs. The class therefore
 * never runs more than MCC_PET_AHEAD in a hundred ahead of what the pet is, and never harder than the class of its level.
 *
 * Races are a place to spend money more than make it. tools/dev/pet_sim.php plays them by the thousand: run anyhow, they
 * cost money; read well, for a pet that is fed, they pay a little. The fee stops growing at level MCC_PET_FEE_TOP so that
 * it stays a little.
 */
const MCC_PET_TYPES = ['pitbull' => 'Pit Bull', 'alleycat' => 'Alley Cat', 'hawk' => 'Hawk', 'ferret' => 'Ferret', 'greyhound' => 'Greyhound', 'python' => 'Python'];
const MCC_PET_PRICE = 5000;               // to adopt
const MCC_PET_FEED_PRICE = 250;           // fills it up
const MCC_PET_HUNGER_PER_HOUR = 4;        // fullness lost each hour, from 100
const MCC_PET_TRAIN_ENERGY = 5;
const MCC_PET_TRAIN_EVERY = 3600;         // seconds between training sessions
const MCC_PET_XP_PER_LEVEL = 100;
const MCC_PET_RACES_A_DAY = 10;
const MCC_PET_FEE_PER_LEVEL = 200;        // entry fee is this times the pet's level...
const MCC_PET_FEE_TOP = 5;                // ...up to this level
const MCC_PET_PRIZES = [1 => 3.0, 2 => 1.5, 3 => 0.5];     // times the entry fee
const MCC_PET_FED_BONUS = 1.10;           // a pet at 70% full or better runs this much better
/** What an animal is good at: the ground, the distance and the way of running that suit it. Everything else it does as well as any other. */
const MCC_PET_NATURE = [
    'greyhound' => ['ground' => 'cinders', 'dist' => 'short', 'way' => 'fast'], 'pitbull' => ['ground' => 'mud', 'dist' => 'middle', 'way' => 'fast'], 'alleycat' => ['ground' => 'yard', 'dist' => 'middle', 'way' => 'save'],
    'hawk' => ['ground' => 'cinders', 'dist' => 'long', 'way' => 'save'], 'ferret' => ['ground' => 'yard', 'dist' => 'short', 'way' => 'sit'], 'python' => ['ground' => 'mud', 'dist' => 'long', 'way' => 'sit'],
];
const MCC_PET_GROUNDS = ['cinders' => ['Cinders', 'cinders'], 'mud' => ['Mud', 'mud'], 'yard' => ['Scrapyard', 'the scrapyard']];        // name => [as a title, in a sentence]
const MCC_PET_DISTANCES = ['short' => ['Short', 'a short race'], 'middle' => ['Middle', 'the middle distance'], 'long' => ['Long', 'a long race']];
const MCC_PET_WAYS = ['fast' => 'Go off fast', 'sit' => 'Sit behind', 'save' => 'Save it for the finish'];
const MCC_PET_SUITS = ['ground' => 4, 'dist' => 3, 'way' => 2];      // percent faster for each of the three that suits it
const MCC_PET_LEAN = 3;                   // percent for a pet with twice the speed over a short race, or twice the stamina over a long one, or as much of both over a middling one; as much off for the wrong shape
const MCC_PET_PACE = 4;                   // percent for a way that fits how the others run, and off for one that does not
const MCC_PET_KEEPS = 80;                 // how often, in a hundred, a rival runs the way it usually does
const MCC_PET_RIVALS = [86, 110];         // a rival, in percent of its class
const MCC_PET_AHEAD = 110;                // the class is at most this percent of what the pet itself is
const MCC_PET_RUNS = 4;                   // times a day it can go in the same race
const MCC_PET_NAMES = ['Biscuit', 'Razor', 'Duchess', 'Knuckles', 'Smoke', 'Lucky', 'Tank', 'Whisper', 'Bandit', 'Queenie', 'Diesel', 'Ghost', 'Mrs Pell', 'Kipper', 'Alderman', 'Soot', 'Trouble', 'Half Pint'];

/** A player's pet with its fullness worked out for now, or null. */
function pet_of(int $userid, ?int $now = null): ?array
{
    global $db;
    $p = $db->row('SELECT * FROM `v3_pets` WHERE `userid` = ?', [$userid]);
    return $p === null ? null : pet_now($p, $now ?? time());
}

/** The same for a row that has been read already: it needs `last_fed`, `last_trained` and `level`. */
function pet_now(array $p, int $now): array
{
    $p['full'] = max(0, 100 - intdiv(max(0, $now - (int)$p['last_fed']) * MCC_PET_HUNGER_PER_HOUR, 3600));
    $p['can_train_in'] = max(0, (int)$p['last_trained'] + MCC_PET_TRAIN_EVERY - $now);
    $p['fee'] = MCC_PET_FEE_PER_LEVEL * min(MCC_PET_FEE_TOP, (int)$p['level']);
    return $p;
}

/** Adopt a pet. Null when adopted, or why not. */
function pet_adopt(int $userid, string $type, string $name): ?string
{
    global $db;
    $name = trim((string)preg_replace('/\s+/', ' ', $name));
    if (!isset(MCC_PET_TYPES[$type])) {
        return 'Choose an animal from the list.';
    }
    if (!preg_match('/^[A-Za-z][A-Za-z \'-]{1,19}$/', $name)) {
        return 'A name is 2 to 20 letters (spaces, hyphens and apostrophes are fine).';
    }
    $why = 'You already have a pet.';
    $ok = $db->attempt(function () use ($db, $userid, $type, $name, &$why) {
        // one pet per player: the primary key refuses a second
        if ($db->exec('INSERT IGNORE INTO `v3_pets` (`userid`, `name`, `type`, `level`, `xp`, `speed`, `stamina`, `last_fed`, `last_trained`, `races`, `wins`, `swap`) VALUES (?, ?, ?, 1, 0, 10, 10, ?, 0, 0, 0, 0)',
                [$userid, $name, $type, time()]) !== 1) {
            return false;
        }
        if (!wallet_take($userid, 'money', MCC_PET_PRICE)) {
            $why = 'Adopting costs ' . money_formatter(MCC_PET_PRICE) . '.';
            return false;
        }
        return true;
    });
    return $ok ? null : $why;
}

/** Those who had a pet before the animals differed may change what it is, once, for nothing. Everything else about it stays. */
function pet_change(int $userid, string $type): ?string
{
    global $db;
    if (!isset(MCC_PET_TYPES[$type])) {
        return 'Choose an animal from the list.';
    }
    return $db->exec('UPDATE `v3_pets` SET `type` = ?, `swap` = 0 WHERE `userid` = ? AND `swap` = 1 AND `type` <> ?', [$type, $userid, $type]) === 1 ? null : 'That can be done once, and into something else.';
}

function pet_feed(int $userid, ?int $now = null): ?string
{
    global $db;
    $now ??= time();
    $p = pet_of($userid, $now);
    if ($p === null) {
        return 'You have no pet.';
    }
    if ($p['full'] >= 95) {
        return $p['name'] . ' is not hungry.';
    }
    $ok = $db->attempt(function () use ($db, $userid, $now, $p) {
        return $db->exec('UPDATE `v3_pets` SET `last_fed` = ? WHERE `userid` = ? AND `last_fed` = ?', [$now, $userid, (int)$p['last_fed']]) === 1 && wallet_take($userid, 'money', MCC_PET_FEED_PRICE);
    });
    return $ok ? null : 'Food costs ' . money_formatter(MCC_PET_FEED_PRICE) . '.';
}

/** Train speed or stamina, or ('') whichever the pet feels like. Returns ['stat' => 'speed'|'stamina', 'gain' => , 'levelled' => bool] or why not. */
function pet_train(int $userid, ?int $now = null, string $what = ''): array|string
{
    global $db;
    $now ??= time();
    $p = pet_of($userid, $now);
    if ($p === null) {
        return 'You have no pet.';
    }
    if ($p['full'] < 30) {
        return $p['name'] . ' is too hungry to train. Feed it first.';
    }
    $stat = in_array($what, ['speed', 'stamina'], true) ? $what : (mt_rand(0, 1) ? 'speed' : 'stamina');
    $gain = mt_rand(1, 3);
    $out = $p['name'] . ' needs a rest before training again.';
    $db->attempt(function () use ($db, $userid, $now, $stat, $gain, &$out) {
        // the rest period is in the statement, so one session is one session
        if ($db->exec("UPDATE `v3_pets` SET `{$stat}` = `{$stat}` + ?, `xp` = `xp` + 10, `last_trained` = ? WHERE `userid` = ? AND `last_trained` <= ?", [$gain, $now, $userid, $now - MCC_PET_TRAIN_EVERY]) !== 1) {
            return false;
        }
        if (!bar_spend($userid, 'energy', MCC_PET_TRAIN_ENERGY)) {
            $out = 'Training takes ' . MCC_PET_TRAIN_ENERGY . ' energy.';
            return false;
        }
        $out = ['stat' => $stat, 'gain' => $gain, 'levelled' => pet_level_up($userid)];
        return true;
    });
    return $out;
}

/** Turn experience into levels. True if the pet went up. */
function pet_level_up(int $userid): bool
{
    global $db;
    return $db->exec('UPDATE `v3_pets` SET `level` = `level` + 1, `xp` = `xp` - ? WHERE `userid` = ? AND `xp` >= ?', [MCC_PET_XP_PER_LEVEL, $userid, MCC_PET_XP_PER_LEVEL]) === 1;
}

/** How fast a runner goes this race: mostly what it is made of, partly the day it is having. */
function pet_run(int $speed, int $stamina, float $bonus = 1.0): float
{
    return ($speed * (0.7 + mt_rand(0, 60) / 100) + $stamina * (0.7 + mt_rand(0, 60) / 100)) * $bonus;
}

// ---- the day's races

/** The three races of a day: [['dist', 'ground'], ...], short, middle and long. Every day has all three grounds; which goes with which is worked out from the date. */
function pet_card(string $day): array
{
    $of = array_keys(MCC_PET_GROUNDS);
    $n = hexdec(substr(hash('sha256', "pet|{$day}"), 0, 6)) % 6;
    $of = [[0, 1, 2], [0, 2, 1], [1, 0, 2], [1, 2, 0], [2, 0, 1], [2, 1, 0]][$n];
    return array_map(fn (string $dist, int $g): array => ['dist' => $dist, 'ground' => array_keys(MCC_PET_GROUNDS)[$g]], array_keys(MCC_PET_DISTANCES), $of);
}

/** The five others in one running of a race: [['name', 'type', 'way' => how it usually runs, 'good' => percent of its class], ...]. The same for everybody who looks. */
function pet_field(string $day, int $race, int $run): array
{
    $out = [];
    $names = MCC_PET_NAMES;
    for ($i = 0; $i < 5; $i++) {
        $h = hash('sha256', "pet|{$day}|{$race}|{$run}|{$i}");
        $n = fn (int $at, int $of): int => hexdec(substr($h, $at * 6, 6)) % $of;
        [$name] = array_splice($names, $n(0, count($names)), 1);
        $out[] = ['name' => $name, 'type' => array_keys(MCC_PET_TYPES)[$n(1, 6)], 'way' => ['fast', 'fast', 'sit', 'sit', 'sit', 'save', 'save'][$n(2, 7)], 'good' => MCC_PET_RIVALS[0] + $n(3, MCC_PET_RIVALS[1] - MCC_PET_RIVALS[0] + 1)];
    }
    return $out;
}

/** What suits an animal about a race run a certain way: which of 'ground', 'dist' and 'way'. */
function pet_suits(string $type, array $race, string $way = ''): array
{
    $n = MCC_PET_NATURE[$type] ?? [];
    return array_keys(array_filter(['ground' => ($n['ground'] ?? '') === $race['ground'], 'dist' => ($n['dist'] ?? '') === $race['dist'], 'way' => ($n['way'] ?? '') === $way]));
}

/** Percent for running a way when so many of the others go off fast. Nobody: go. One: follow it. More: wait for them to come back. */
function pet_pace(string $way, int $others): int
{
    return match (true) { $way === 'fast' => [0 => 1, 1 => 0][$others] ?? -1, $way === 'save' => [0 => -1, 1 => 0][$others] ?? 1, default => $others === 1 ? 1 : 0 } * MCC_PET_PACE;
}

/** What a pet made of so much speed and stamina gains or loses over a distance, in percent. */
function pet_lean(int $speed, int $stamina, string $dist): float
{
    $side = max(-1.0, min(1.0, 3 * ($speed - $stamina) / max(1, $speed + $stamina)));
    return ['short' => $side, 'middle' => 1 - 2 * abs($side), 'long' => -$side][$dist] * MCC_PET_LEAN;
}

/** The speed, and the stamina, of the class a pet runs in: that of its level, but not out of reach of what it is. */
function pet_class(array $p): int
{
    return min(10 + 10 * (int)$p['level'], (int)ceil(((int)$p['speed'] + (int)$p['stamina']) / 2 * MCC_PET_AHEAD / 100));
}

/** Run it. Everybody in the order they came: [['name', 'type', 'you' => bool, 'way', 'score'], ...]. No database. */
function pet_heat(array $p, array $race, array $field, string $way): array
{
    $class = pet_class($p);
    $all = [['name' => $p['name'], 'type' => $p['type'], 'you' => true, 'way' => $way, 'speed' => (int)$p['speed'], 'stamina' => (int)$p['stamina'], 'by' => ($p['full'] >= 70 ? MCC_PET_FED_BONUS : 1.0) * (1 + pet_lean((int)$p['speed'], (int)$p['stamina'], $race['dist']) / 100)]];
    foreach ($field as $f) {
        $of = (int)round($class * $f['good'] / 100);
        $all[] = ['name' => $f['name'], 'type' => $f['type'], 'you' => false, 'way' => mt_rand(1, 100) <= MCC_PET_KEEPS ? $f['way'] : array_keys(MCC_PET_WAYS)[mt_rand(0, 2)], 'speed' => $of, 'stamina' => $of, 'by' => 1.0];
    }
    $fast = count(array_filter($all, fn (array $r): bool => $r['way'] === 'fast'));
    foreach ($all as &$r) {
        $more = pet_pace($r['way'], $fast - ($r['way'] === 'fast' ? 1 : 0)) + array_sum(array_intersect_key(MCC_PET_SUITS, array_flip(pet_suits($r['type'], $race, $r['way']))));
        $r['score'] = pet_run($r['speed'], $r['stamina'], $r['by'] * (1 + $more / 100));
    }
    unset($r);
    usort($all, fn ($a, $b) => $b['score'] <=> $a['score']);
    return $all;
}

/** What the pet has run today: ['all' => races, 0 => runnings of the short one, 1 =>, 2 =>]. */
function pet_runs(int $userid, string $day): array
{
    global $db;
    $n = array_column($db->all("SELECT `perk`, `uses` FROM `v3_perk_uses` WHERE `userid` = ? AND `day` = ? AND `perk` IN ('pet_race', 'pet_race_0', 'pet_race_1', 'pet_race_2')", [$userid, $day]), 'uses', 'perk');
    return ['all' => (int)($n['pet_race'] ?? 0)] + array_map(fn (int $i): int => (int)($n["pet_race_{$i}"] ?? 0), [0, 1, 2]);
}

/**
 * Enter a race. $race is its place on the card, or null for the first that will still have it; $way one of MCC_PET_WAYS, or ''
 * for the way it ran last. $seen ('day:race:run') is the running the player was looking at: if that one has been run, nothing happens.
 * Returns ['place' => 1-6, 'fee' => , 'prize' => , 'field' => [['name', 'type', 'way', 'you' => bool], ...] in finishing
 * order, 'race', 'on' => ['dist', 'ground'], 'way'] or why not.
 */
function pet_race(int $userid, ?string $today = null, ?int $race = null, string $way = '', string $seen = ''): array|string
{
    global $db;
    $today ??= date('Y-m-d');
    if ($race !== null && !isset(pet_card($today)[$race])) {
        return 'There is no such race.';
    }
    $out = 'You have no pet.';
    $db->attempt(function () use ($db, $userid, $today, $race, $way, $seen, &$out) {
        // the pet is held until the race is over, so races from several logins are run one after another
        if ($db->row('SELECT `userid` FROM `v3_pets` WHERE `userid` = ? FOR UPDATE', [$userid]) === null) {
            $out = 'You have no pet.';
            return false;
        }
        $p = pet_of($userid);
        if ($p['full'] < 30) {
            $out = $p['name'] . ' is too hungry to race. Feed it first.';
            return false;
        }
        $runs = pet_runs($userid, $today);
        $at = $race ?? array_key_first(array_filter([$runs[0], $runs[1], $runs[2]], fn (int $n): bool => $n < MCC_PET_RUNS)) ?? 0;
        if ($seen !== '' && $seen !== "{$today}:{$at}:{$runs[$at]}") {
            $out = 'That one has been run. Have a look at who is in the next.';
            return false;
        }
        $out = 'You have run today\'s ' . MCC_PET_RACES_A_DAY . ' races. More tomorrow.';
        if (!perk_use($userid, 'pet_race', MCC_PET_RACES_A_DAY, $today)) {
            return false;
        }
        if (!perk_use($userid, "pet_race_{$at}", MCC_PET_RUNS, $today)) {
            $out = $p['name'] . ' has been in that one ' . MCC_PET_RUNS . ' times today. They want to see somebody else.';
            return false;
        }
        $fee = (int)$p['fee'];
        if (!wallet_take($userid, 'money', $fee)) {
            $out = 'The entry fee is ' . money_formatter($fee) . '.';
            return false;
        }
        $order = isset(MCC_PET_WAYS[$way]) ? $way : (isset(MCC_PET_WAYS[$p['way']]) ? $p['way'] : 'sit');
        $on = pet_card($today)[$at];
        $runners = pet_heat($p, $on, pet_field($today, $at, $runs[$at]), $order);
        $place = 1 + (int)array_search(true, array_column($runners, 'you'), true);
        $prize = (int)round($fee * (MCC_PET_PRIZES[$place] ?? 0));
        if ($prize > 0) {
            wallet_give($userid, 'money', $prize);
        }
        $db->exec('UPDATE `v3_pets` SET `races` = `races` + 1, `wins` = `wins` + ?, `xp` = `xp` + ?, `way` = ?, `form` = ? WHERE `userid` = ?', [$place === 1 ? 1 : 0, $place === 1 ? 15 : 5, $order, substr($p['form'] . $place, -8), $userid]);
        pet_level_up($userid);
        $out = ['place' => $place, 'fee' => $fee, 'prize' => $prize, 'field' => array_map(fn ($r) => array_intersect_key($r, ['name' => 1, 'type' => 1, 'way' => 1, 'you' => 1]), $runners), 'race' => $at, 'on' => $on, 'way' => $order];
        return true;
    });
    return $out;
}

/** The race in a sentence or two, from how it was run and where the pet came. Plain. */
function pet_told(array $r, string $name): string
{
    $fast = count(array_filter($r['field'], fn (array $f): bool => $f['way'] === 'fast' && !$f['you']));
    $good = $r['place'] <= 2;
    $first = $r['field'][0]['name'];
    return match (true) {
        $r['way'] === 'fast' && $fast === 0 => $good ? "Nobody went with {$name}, and by the time they wished they had it was over." : "{$name} had the front to itself and grew lonely there. {$first} came past at the rail.",
        $r['way'] === 'fast' && $fast === 1 => $good ? "Two of them went off together. Only {$name} meant it." : "Two of them went off together, and {$name} was the one who paid for it.",
        $r['way'] === 'fast' => $good ? "Too many wanted the front. {$name} wanted it more, and will feel it tonight." : "Too many wanted the front. They cut each other to ribbons, and {$first} walked through the ribbons.",
        $r['way'] === 'save' && $fast >= 2 => $good ? "They went off as if the gasworks were on fire. {$name} waited, and collected them one at a time." : "They went off as if the gasworks were on fire. {$name} waited for them to stop. {$first} never did.",
        $r['way'] === 'save' => $good ? "Nobody made any pace, and {$name} came from last all the same. People stood up." : "Nobody made any pace, so nobody was tired, and {$name} had saved it for a finish that had already been.",
        default => $good ? "{$name} sat in the pack, saw a gap by the lamp and went through it sideways." : "{$name} sat in the pack. It was comfortable there. {$first} was not in the pack.",
    };
}

/** The best racers: [['userid', 'username', 'name', 'type', 'level', 'wins', 'races'], ...]. */
function pets_top(int $limit = 10): array
{
    global $db;
    return $db->all('SELECT `p`.`userid`, `u`.`username`, `p`.`name`, `p`.`type`, `p`.`level`, `p`.`wins`, `p`.`races` FROM `v3_pets` AS `p` INNER JOIN `users` AS `u` ON `u`.`userid` = `p`.`userid`
                     WHERE `p`.`races` > 0 ORDER BY `p`.`wins` DESC, `p`.`level` DESC, `p`.`userid` LIMIT ' . max(1, min($limit, 50)));
}
