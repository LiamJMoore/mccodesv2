<?php
declare(strict_types=1);

/**
 * Heists: a job for a crew of one to four players, planned in a lobby and played phase by phase.
 *
 * A player opens a crew and takes a role. The other places are filled by players (from the city or the gang) or by
 * hired hands, who cost a fee, are never better than average and take a slightly bigger cut than a player would. The
 * leader may buy preparation. When all are ready the leader starts, and brave is taken from everybody or nobody.
 *
 * Each phase is led by one role. Its player picks an approach; the server rolls once, under a lock on the heist's row.
 *   - A phase that works adds its part of the stake to the take. One that fails adds a third of it and a lot of heat.
 *   - Heat takes points off every later roll, most of all the getaway. At 100 the job is blown there and then.
 *   - The last phase is the getaway. If that fails, the take is gone and some of the crew are jailed or hurt.
 *   - Between phases the crew can walk away with half of what they hold, and no roll.
 * Who is asked, the same crew again, and crews that promise each other nothing are in HeistCrew.php.
 *
 * WHAT IT IS WORTH (the sums; tests/v4/crew.py works them out again from the numbers below and fails if they drift)
 * The yardstick is an evening of crimes. Brave comes back at (maxbrave / 10 + 0.5) every 5 minutes and maxbrave is
 * 3 + 2 a level, so a player of level L gets 2.4 L + 9.6 brave an hour. We take a point of brave to be worth
 * $80 + $4 L in crimes: $80 is the best a new player finds, and better crimes open with level. Three hours of that, the
 * time between two heists, is $3,000 at level 1, $6,500 at 5, $12,100 at 10, $19,200 at 15, $37,600 at 25, $76,000 at 40.
 * Against it, the average result of one heist for each player, counting busts, fees and preparation, with every choice
 * made well and each player at one and a half times the skill the job asks for:
 *   - a full crew of players: 1.75 to 1.8 times the crimes
 *   - one player with hired hands: 1.2 to 1.25 times
 * About four heists in five come off when played like that; played badly, many fewer.
 * Experience is about what the same evening of crimes gives (a crime gives an eighth of its money), less on the first job,
 * where levels are cheap. Brave for a heist is about half a bar, so most of an evening's crimes can still be done beside it. If crimes are
 * retuned, MCC_HEIST_PAY_PERCENT moves every stake together.
 */
const MCC_HEIST_PAY_PERCENT = 50;           // of the sums above: four a day at the full rate came to more than everything else put together
const MCC_HEIST_COOLDOWN = 10800;          // seconds between one player's heists, from the start of the last
const MCC_HEIST_LOBBY_LIFE = 1800;         // a lobby nobody has touched for this long closes, and the leader is refunded
const MCC_HEIST_RUN_LIFE = 1800;           // a crew that stops choosing for this long walks away
const MCC_HEIST_WAIT = 60;                 // seconds the phase's own player has the choice to themself; then the leader may choose
const MCC_HEIST_WAIT_ALL = 120;            // and after this anybody in the crew may
const MCC_HEIST_FAIL_KEEP = 35;            // percent of a phase's money that is still grabbed when it goes wrong
const MCC_HEIST_BAIL_KEEP = 50;            // percent of the take kept by walking away
const MCC_HEIST_HEAT_DRAG = 20;            // points off a phase at 100 heat...
const MCC_HEIST_HEAT_CHASE = 45;           // ...and off the getaway
const MCC_HEIST_HAND_SKILL = -7;           // points a hired hand adds to a phase they lead
const MCC_HEIST_HAND_CUT = [3 => 36, 4 => 26];    // percent of the split each hired hand takes, by places in the crew
const MCC_HEIST_CAUGHT = ['jail' => 55, 'hospital' => 20];     // chance of each for each player when a job is blown; the rest slip away

/** The four roles: name, the column in userstats, its name, its icon. */
const MCC_HEIST_ROLES = [
    'mastermind' => ['name' => 'Mastermind', 'stat' => 'IQ', 'word' => 'IQ', 'icon' => 'cap'],
    'driver' => ['name' => 'Driver', 'stat' => 'agility', 'word' => 'agility', 'icon' => 'key'],
    'muscle' => ['name' => 'Muscle', 'stat' => 'strength', 'word' => 'strength', 'icon' => 'fist'],
    'safecracker' => ['name' => 'Safecracker', 'stat' => 'labour', 'word' => 'labour', 'icon' => 'vault'],
];

/** Preparation. 'price' is a percentage of the job's 'prep' figure; the points go on the first phase, the last, or those between. */
const MCC_HEIST_PREP = [
    'inside' => ['name' => 'Inside man', 'text' => 'Somebody leaves a door on the latch.', 'where' => 'first', 'points' => 12, 'price' => 100, 'icon' => 'user'],
    'plans' => ['name' => 'Blueprints', 'text' => 'You know which wall is only plaster.', 'where' => 'middle', 'points' => 7, 'price' => 90, 'icon' => 'map'],
    'van' => ['name' => 'A better van', 'text' => 'New tyres, old plates.', 'where' => 'last', 'points' => 10, 'price' => 120, 'icon' => 'key'],
];

/**
 * The jobs. 'par' is the skill at which a player adds nothing and loses nothing. 'phases' run in order, one to a role:
 * 'part' is the percentage of the stake waiting there. A way of doing it is
 *     [name, what it means, chance, heat if it works, heat if it fails, percent of that phase's money]
 * and on the last phase, the getaway,
 *     [name, what it means, chance, percent of the heat that counts, 0, percent of the whole take kept].
 * Keys are stored with old heists: change the numbers and words freely, not the keys.
 */
const MCC_HEIST_JOBS = [
    'pawn' => ['name' => 'Lucky Star Pawn', 'level' => 1, 'stake' => 20000, 'brave' => 3, 'par' => 10, 'prep' => 350, 'fee' => 300, 'jail' => 6, 'hospital' => 5, 'exp' => 120,
        'text' => 'A pawnbroker with a bad lock, a worse safe and a dog who has met too many people to care.',
        'phases' => [
            ['name' => 'The back door', 'role' => 'muscle', 'part' => 20, 'ways' => [
                'pry' => ['Pry it open', 'Slow, with a rag round the bar.', 72, 4, 22, 100],
                'kick' => ['Kick it in', 'One boot. The whole alley hears it.', 86, 20, 34, 100],
            ]],
            ['name' => 'The office safe', 'role' => 'safecracker', 'part' => 80, 'ways' => [
                'dial' => ['Work the dial', 'Ear to the door, breath held.', 70, 5, 24, 100],
                'drill' => ['Drill it', 'Quick. Sounds like a dentist for giants.', 82, 22, 36, 95],
                'both' => ['Safe and display case', 'The rings in the window too, if there is time.', 57, 10, 30, 135],
            ]],
            ['name' => 'The alley', 'role' => 'driver', 'part' => 0, 'ways' => [
                'gun' => ['Straight out', 'Foot down, lights off.', 80, 100, 0, 100],
                'dump' => ['Drop a bag', 'Travel light. A quarter of it stays in the gutter.', 89, 85, 0, 75],
            ]],
        ]],
    'pier' => ['name' => 'Pier Nine', 'level' => 5, 'stake' => 43000, 'brave' => 6, 'par' => 60, 'prep' => 800, 'fee' => 700, 'jail' => 10, 'hospital' => 8, 'exp' => 750,
        'text' => 'A freighter with a crate that is not on the manifest. Customs look at it in the morning.',
        'phases' => [
            ['name' => 'The gangway', 'role' => 'mastermind', 'part' => 10, 'ways' => [
                'papers' => ['Forged papers', 'A clipboard opens most doors.', 71, 3, 24, 100],
                'bluff' => ['Shout at the watch', 'Be somebody important, loudly.', 82, 16, 32, 100],
            ]],
            ['name' => 'The hold', 'role' => 'muscle', 'part' => 90, 'ways' => [
                'carry' => ['Carry it up', 'Four flights, by hand, in socks.', 70, 5, 25, 100],
                'crane' => ['Use the crane', 'Fast. Also the tallest thing in the harbour.', 82, 24, 36, 100],
                'two' => ['Take the next crate too', 'Nobody knows what is in it. It is heavy.', 55, 12, 30, 140],
            ]],
            ['name' => 'The dock road', 'role' => 'driver', 'part' => 0, 'ways' => [
                'road' => ['Out by the main gate', 'Wave at the man in the box.', 78, 110, 0, 100],
                'rails' => ['Along the rail tracks', 'No lights, no tarmac. Things fall off.', 82, 60, 0, 85],
            ]],
        ]],
    'mail' => ['name' => 'The Night Mail', 'level' => 10, 'stake' => 112000, 'brave' => 11, 'par' => 300, 'prep' => 1500, 'fee' => 1100, 'jail' => 15, 'hospital' => 12, 'exp' => 1400,
        'text' => 'The 2:10 sorting train carries four sacks of used notes. It slows for ninety seconds at Gallows Bend.',
        'phases' => [
            ['name' => 'The signal', 'role' => 'mastermind', 'part' => 10, 'ways' => [
                'glove' => ['Glove over the green', 'A lamp, a glove, a six-volt battery.', 72, 3, 24, 100],
                'flare' => ['Flare on the line', 'He will stop. He will also ask why.', 85, 18, 33, 100],
            ]],
            ['name' => 'The coupling', 'role' => 'muscle', 'part' => 15, 'ways' => [
                'pins' => ['Draw the pins', 'Cut the mail car loose and let the rest roll on.', 71, 5, 25, 100],
                'climb' => ['Over the roof', 'Wet tin at twenty miles an hour.', 58, 2, 28, 150],
                'bar' => ['Take an axe to it', 'No finesse whatsoever.', 84, 21, 34, 100],
            ]],
            ['name' => 'The strongroom car', 'role' => 'safecracker', 'part' => 75, 'ways' => [
                'lock' => ['Pick the mail lock', 'Seven levers and a guard who snores.', 70, 5, 25, 100],
                'blow' => ['Blow the door', 'You will lose some of it to the fire.', 85, 26, 36, 88],
                'all' => ['Every sack in the car', 'Including the registered post.', 55, 10, 30, 135],
            ]],
            ['name' => 'The bend', 'role' => 'driver', 'part' => 0, 'ways' => [
                'bridge' => ['Over the bridge', 'The short way, and the obvious one.', 78, 110, 0, 100],
                'field' => ['Across the fields', 'Lights off until the river.', 76, 60, 0, 95],
                'split' => ['Leave two sacks', 'Something for them to stop and count.', 89, 90, 0, 72],
            ]],
        ]],
    'orph' => ['name' => 'The Orpheum', 'level' => 15, 'stake' => 184000, 'brave' => 16, 'par' => 1000, 'prep' => 2500, 'fee' => 1800, 'jail' => 20, 'hospital' => 16, 'exp' => 2300,
        'text' => 'A theatre upstairs, a casino under the stage. The count is done in the interval, while the band plays.',
        'phases' => [
            ['name' => 'Front of house', 'role' => 'mastermind', 'part' => 10, 'ways' => [
                'box' => ['Take a box', 'Evening dress, and a door behind the curtain.', 71, 3, 25, 100],
                'fire' => ['Set off the fire bell', 'Six hundred people leave. So does your cover.', 84, 20, 34, 100],
            ]],
            ['name' => 'Under the stage', 'role' => 'muscle', 'part' => 25, 'ways' => [
                'door' => ['Talk past the doormen', 'You are carrying a cello case. Look bored.', 69, 4, 26, 100],
                'floor' => ['Put them on the floor', 'Two of them. Large ones.', 82, 21, 36, 100],
                'tables' => ['Clear the tables too', 'The chips cash at any bar in town.', 56, 14, 30, 145],
            ]],
            ['name' => 'The count room', 'role' => 'safecracker', 'part' => 65, 'ways' => [
                'time' => ['Beat the time lock', 'It opens at ten. Make it think it is ten.', 69, 5, 26, 100],
                'torch' => ['Burn through', 'The band has a loud number. One.', 82, 22, 36, 92],
                'books' => ['Take the ledger as well', 'People will pay to have it back.', 54, 10, 31, 140],
            ]],
            ['name' => 'Stage door', 'role' => 'driver', 'part' => 0, 'ways' => [
                'cab' => ['A row of taxis', 'Four cabs, four directions, one bag.', 77, 85, 0, 97],
                'race' => ['Down the boulevard', 'Everyone will be watching the show. Probably.', 81, 125, 0, 100],
                'coat' => ['Walk out with the crowd', 'Only what fits under a coat.', 90, 80, 0, 70],
            ]],
        ]],
    'gem' => ['name' => 'Halloran Diamonds', 'level' => 25, 'stake' => 352000, 'brave' => 26, 'par' => 5000, 'prep' => 5000, 'fee' => 3500, 'jail' => 28, 'hospital' => 22, 'exp' => 4500,
        'text' => 'Nineteenth floor, one lift, glass on every side. Halloran says it cannot be done, and has it on the letterhead.',
        'phases' => [
            ['name' => 'The next roof', 'role' => 'driver', 'part' => 10, 'ways' => [
                'wire' => ['Wire across', 'Sixty feet of cable, and the street under it.', 69, 2, 26, 100],
                'lift' => ['Ride on top of the lift', 'It goes up when it likes.', 78, 12, 32, 100],
            ]],
            ['name' => 'The glass floor', 'role' => 'mastermind', 'part' => 15, 'ways' => [
                'walk' => ['Learn the guard\'s walk', 'Nine minutes, then he stops for a smoke.', 70, 4, 25, 100],
                'cut' => ['Cut the power', 'Dark for you. Dark for everyone, on every floor.', 83, 21, 34, 100],
            ]],
            ['name' => 'The stone room', 'role' => 'safecracker', 'part' => 75, 'ways' => [
                'glass' => ['Lift the cases', 'Suction cups and a steady hand.', 68, 5, 26, 100],
                'smash' => ['Smash and sweep', 'Every bell in the building.', 84, 28, 38, 92],
                'star' => ['The Halloran Star', 'One stone, on its own scale. Leave its weight in sand.', 53, 9, 31, 145],
            ]],
            ['name' => 'Nineteen floors', 'role' => 'muscle', 'part' => 0, 'ways' => [
                'stairs' => ['Down the stairs', 'Through whoever is coming up them.', 77, 110, 0, 100],
                'chute' => ['Down the laundry chute', 'You fit. Not all of the bags do.', 84, 75, 0, 84],
            ]],
        ]],
    'bank' => ['name' => 'First Reserve', 'level' => 40, 'stake' => 710000, 'brave' => 40, 'par' => 25000, 'prep' => 10000, 'fee' => 7000, 'jail' => 40, 'hospital' => 30, 'exp' => 9500,
        'text' => 'The bank the other banks use. The vault is under the river, and nobody has opened it who did not work there.',
        'phases' => [
            ['name' => 'The storm drain', 'role' => 'muscle', 'part' => 5, 'ways' => [
                'dig' => ['Dig by hand', 'Three nights of it, and this is the last.', 69, 3, 25, 100],
                'charge' => ['Time it with the thunder', 'One charge, one clap. Do not miss.', 81, 17, 34, 100],
            ]],
            ['name' => 'The guard room', 'role' => 'mastermind', 'part' => 15, 'ways' => [
                'loop' => ['Call them upstairs', 'You have the manager\'s voice, nearly.', 69, 4, 26, 100],
                'gas' => ['Gas in the vents', 'They sleep. Their telephone check does not.', 82, 21, 35, 100],
                'boxes' => ['Stop for the deposit boxes', 'Other people\'s secrets, by the drawer.', 56, 13, 30, 160],
            ]],
            ['name' => 'The river vault', 'role' => 'safecracker', 'part' => 80, 'ways' => [
                'hands' => ['By touch', 'Five wheels. Forty minutes. No talking.', 67, 5, 27, 100],
                'lance' => ['Thermic lance', 'It goes through steel, and some of the money.', 82, 24, 37, 90],
                'gold' => ['Load the gold', 'You came for paper. It is right there.', 52, 12, 32, 145],
            ]],
            ['name' => 'Out to the river', 'role' => 'driver', 'part' => 0, 'ways' => [
                'boat' => ['The fast boat', 'Under four bridges. They will have two of them.', 79, 115, 0, 100],
                'drift' => ['Drift with the coal barges', 'Cold, slow, invisible.', 74, 50, 0, 95],
                'sink' => ['Sink half, come back later', 'Somebody else will find it first. They always do.', 91, 85, 0, 68],
            ]],
        ]],
];

// ---- the sums, with no database behind them ------------------------------------------------------------------------

function heist_stake(string $job): int
{
    return intdiv(MCC_HEIST_JOBS[$job]['stake'] * MCC_HEIST_PAY_PERCENT, 100);
}

/** The roles a job has places for, in the order they work. */
function heist_places(string $job): array
{
    return array_column(MCC_HEIST_JOBS[$job]['phases'], 'role');
}

/** What a player's skill is worth, in points: 8 for twice what the job asks, 16 at most either way. */
function heist_skill(float $stat, int $par): int
{
    return (int)max(-16, min(16, round(8 * log(max(0.1, $stat) / $par, 2))));
}

function heist_prep_price(string $job, string $prep): int
{
    return intdiv(MCC_HEIST_JOBS[$job]['prep'] * MCC_HEIST_PREP[$prep]['price'], 100);
}

/** Points the preparation bought adds to a phase. */
function heist_prep_points(string $job, int $phase, array $prep): int
{
    $last = count(MCC_HEIST_JOBS[$job]['phases']) - 1;
    $where = $phase === 0 ? 'first' : ($phase === $last ? 'last' : 'middle');
    $sum = 0;
    foreach (MCC_HEIST_PREP as $key => $p) {
        $sum += in_array($key, $prep, true) && $p['where'] === $where ? $p['points'] : 0;
    }
    return $sum;
}

/** Points that heat takes off one way of doing a phase. */
function heist_heat_points(string $job, int $phase, string $way, int $heat): int
{
    $getaway = $phase === count(MCC_HEIST_JOBS[$job]['phases']) - 1;
    $w = MCC_HEIST_JOBS[$job]['phases'][$phase]['ways'][$way];
    return (int)round($getaway ? $heat * MCC_HEIST_HEAT_CHASE * $w[3] / 10000 : $heat * MCC_HEIST_HEAT_DRAG / 100);
}

/** The chance that is shown and the chance that is rolled: the same number. $skill is the points of whoever leads the phase. */
function heist_chance(string $job, int $phase, string $way, int $heat, int $skill, array $prep, int $bonus = 0): int
{
    $w = MCC_HEIST_JOBS[$job]['phases'][$phase]['ways'][$way];
    return max(5, min(95, $w[2] + $skill + $bonus + heist_prep_points($job, $phase, $prep) - heist_heat_points($job, $phase, $way, $heat)));
}

/** What a phase leaves behind: ['heat', 'take', 'blown']. */
function heist_after(string $job, int $phase, string $way, bool $ok, int $heat, int $take): array
{
    $p = MCC_HEIST_JOBS[$job]['phases'][$phase];
    $w = $p['ways'][$way];
    if ($phase === count(MCC_HEIST_JOBS[$job]['phases']) - 1) {
        return ['heat' => $heat, 'take' => $ok ? intdiv($take * $w[5], 100) : 0, 'blown' => !$ok];
    }
    $heat = min(100, $heat + ($ok ? $w[3] : $w[4]));
    $gain = (int)floor(heist_stake($job) * $p['part'] / 100 * ($ok ? $w[5] : MCC_HEIST_FAIL_KEEP) / 100);
    return $heat >= 100 ? ['heat' => 100, 'take' => 0, 'blown' => true] : ['heat' => $heat, 'take' => $take + $gain, 'blown' => false];
}

/**
 * How a take is shared: the leader's outlay comes back first, then the hired hands' cuts, then an even split.
 * ['back' => to the leader, 'hands' => to all the hired hands, 'each' => to each player]. Odd dollars are lost down a drain.
 */
function heist_split(int $take, int $outlay, int $places, int $players): array
{
    $back = min($take, $outlay);
    $hands = (int)ceil(($take - $back) * MCC_HEIST_HAND_CUT[$places] * ($places - $players) / 100);
    return ['back' => $back, 'hands' => $hands, 'each' => intdiv($take - $back - $hands, max(1, $players))];
}

// ---- reading -------------------------------------------------------------------------------------------------------

/** A player's own line: ['heist' => crew now or 0, 'report' => finished heist to look at, 'free_at', 'best']. */
function heist_player(int $userid): array
{
    global $db;
    $r = $db->row('SELECT `heist`, `report`, `free_at`, `best` FROM `v4_heist_players` WHERE `userid` = ?', [$userid]);
    return array_map('intval', $r ?? ['heist' => 0, 'report' => 0, 'free_at' => 0, 'best' => 0]);
}

/**
 * A heist with its crew, or null. $lock holds its row until the transaction ends: everything that changes a heist
 * takes this lock first, so two requests about one heist happen one after the other.
 * 'crew' is role => ['userid', 'name', 'ready', ...], hired hands with userid 0, in the order they work.
 */
function heist_load(int $id, bool $lock = false): ?array
{
    global $db;
    $h = $id > 0 ? $db->row('SELECT * FROM `v4_heists` WHERE `id` = ?' . ($lock ? ' FOR UPDATE' : ''), [$id]) : null;
    if ($h === null || !isset(MCC_HEIST_JOBS[$h['job']])) {
        return null;
    }
    foreach (['id', 'leader', 'city', 'gang', 'phase', 'heat', 'take', 'outlay', 'rev', 'created', 'touched', 'ended', 'life', 'again'] as $k) {
        $h[$k] = (int)$h[$k];
    }
    $h['prep'] = $h['prep'] === '' ? [] : explode(',', $h['prep']);
    $h['log'] = json_decode($h['log'], true) ?: [];
    $h['crew'] = array_fill_keys(heist_places($h['job']), null);
    foreach ($db->all('SELECT `m`.*, `u`.`username`, `u`.`level`, `u`.`brave` AS `has_brave`, `u`.`jail` AS `in_jail`, `u`.`hospital` AS `in_hospital`, `s`.`strength`, `s`.`agility`, `s`.`labour`, `s`.`IQ`, `p`.`free_at`, `p`.`fair`, `p`.`ran`
                       FROM `v4_heist_crew` AS `m` LEFT JOIN `users` AS `u` ON `u`.`userid` = `m`.`userid` LEFT JOIN `userstats` AS `s` ON `s`.`userid` = `m`.`userid` LEFT JOIN `v4_heist_players` AS `p` ON `p`.`userid` = `m`.`userid`
                       WHERE `m`.`heist` = ? ORDER BY `m`.`joined`, `m`.`userid`', [$id]) as $m) {
        foreach (['userid', 'ready', 'fee', 'joined', 'paid', 'exp', 'jail', 'hospital', 'level', 'has_brave', 'in_jail', 'in_hospital', 'ready_at', 'free_at', 'fair', 'ran'] as $k) {
            $m[$k] = (int)$m[$k];
        }
        if ($h['state'] === 'lobby' && $h['life'] > MCC_HEIST_LOBBY_LIFE && $m['userid'] > 0 && $m['userid'] !== $h['leader'] && $m['ready_at'] < time() - MCC_HEIST_READY) {
            $m['ready'] = 0;                              // a crew can wait a day; being ready does not
        }
        $m['name'] = $m['userid'] > 0 ? (string)($m['username'] ?? 'Somebody') : 'Hired hand';
        $m['stat'] = (float)$m[MCC_HEIST_ROLES[$m['role']]['stat']];
        $m['skill'] = $m['userid'] > 0 ? heist_skill($m['stat'], MCC_HEIST_JOBS[$h['job']]['par']) : MCC_HEIST_HAND_SKILL;
        $m['free'] = $m['userid'] > 0 && $m['in_jail'] === 0 && $m['in_hospital'] === 0;
        $h['crew'][$m['role']] = $m;
    }
    return $h;
}

/** The players in a crew (not the hired hands), the longest there first: userid => member. */
function heist_players(array $h): array
{
    $out = [];
    foreach (array_filter($h['crew']) as $m) {
        if ($m['userid'] > 0) {
            $out[$m['userid']] = $m;
        }
    }
    uasort($out, fn ($a, $b) => [$a['joined'], $a['userid']] <=> [$b['joined'], $b['userid']]);
    return $out;
}

/** The bonus points on a phase: those of the player who leads it, or the leader's when a hired hand does. */
function heist_bonus(array $h, int $phase): int
{
    static $known = [];
    $m = $h['crew'][MCC_HEIST_JOBS[$h['job']]['phases'][$phase]['role']];
    $who = $m !== null && $m['userid'] > 0 ? $m['userid'] : $h['leader'];
    return $known[$who] ??= bonus_percent($who, 'heist_success');
}

/** The chance of one way, for a crew as it stands. An empty place counts as a hired hand. */
function heist_odds(array $h, int $phase, string $way): int
{
    $m = $h['crew'][MCC_HEIST_JOBS[$h['job']]['phases'][$phase]['role']];
    return heist_chance($h['job'], $phase, $way, $h['heat'], $m['skill'] ?? MCC_HEIST_HAND_SKILL, $h['prep'], heist_bonus($h, $phase));
}

/**
 * Who may choose now, as user ids. The phase's own player has it to themself for a minute. If they are a hired hand,
 * locked up or slow, the leader may; and if the leader is no better, anybody. One absent player never holds up a crew.
 */
function heist_deciders(array $h, ?int $now = null): array
{
    $age = ($now ?? time()) - heist_since($h);
    $players = heist_players($h);
    $lead = $h['crew'][MCC_HEIST_JOBS[$h['job']]['phases'][$h['phase']]['role']];
    $able = $lead['free'] ? [$lead['userid']] : [];
    if ($age >= MCC_HEIST_WAIT_ALL) {
        return array_keys($players);
    }
    if ($able && $age < MCC_HEIST_WAIT) {
        return $able;
    }
    if ($players[$h['leader']]['free'] ?? false) {
        return array_values(array_unique([...$able, $h['leader']]));
    }
    $free = array_keys(array_filter($players, fn ($m) => $m['free']));
    return $free ?: array_keys($players);
}

/** Who may call it off: the leader, or anybody once the leader has had two minutes. */
function heist_can_bail(array $h, int $userid, ?int $now = null): bool
{
    return $h['state'] === 'running' && $h['phase'] > 0 && isset(heist_players($h)[$userid])
        && ($userid === $h['leader'] || ($now ?? time()) - $h['touched'] >= MCC_HEIST_WAIT_ALL);
}

/** Crews this player could join: open to the city they stand in, or to their gang. */
function heist_open_crews(int $userid, int $city, int $gang, int $level): array
{
    global $db;
    $rows = $db->all("SELECT `h`.`id`, `h`.`job`, `h`.`share`, `h`.`deal`, `h`.`leader`, `u`.`username`, `u`.`level`, COALESCE(`p`.`fair`, 0) AS `fair`, COALESCE(`p`.`ran`, 0) AS `ran`, (SELECT GROUP_CONCAT(`role`) FROM `v4_heist_crew` WHERE `heist` = `h`.`id`) AS `taken`
                      FROM `v4_heists` AS `h` INNER JOIN `users` AS `u` ON `u`.`userid` = `h`.`leader` LEFT JOIN `v4_heist_players` AS `p` ON `p`.`userid` = `h`.`leader`
                      WHERE `h`.`state` = 'lobby' AND `h`.`touched` + `h`.`life` > ? AND ((`h`.`share` = 'city' AND `h`.`city` = ?) OR (`h`.`share` = 'gang' AND `h`.`gang` = ? AND `h`.`gang` > 0))
                          AND `h`.`leader` NOT IN (SELECT `bl_ADDED` FROM `blacklist` WHERE `bl_ADDER` = ?) AND NOT EXISTS (SELECT 1 FROM `blacklist` WHERE `bl_ADDER` = `h`.`leader` AND `bl_ADDED` = ?)
                      ORDER BY `h`.`touched` DESC LIMIT 30", [time(), $city, $gang, $userid, $userid]);
    $out = [];
    foreach ($rows as $r) {
        if (!isset(MCC_HEIST_JOBS[$r['job']])) {
            continue;
        }
        $r['free'] = array_values(array_diff(heist_places($r['job']), explode(',', (string)$r['taken'])));
        $r['can'] = $level >= MCC_HEIST_JOBS[$r['job']]['level'];
        if ($r['free'] && (int)$r['leader'] !== $userid) {
            $out[] = $r;
        }
    }
    return $out;
}

/** A player's last finished heists, newest first. */
function heist_history(int $userid, int $limit = 8): array
{
    global $db;
    return $db->all("SELECT `h`.`id`, `h`.`job`, `h`.`state`, `h`.`take`, `h`.`ended`, `m`.`role`, `m`.`paid`, `m`.`jail`, `m`.`hospital` FROM `v4_heist_crew` AS `m` INNER JOIN `v4_heists` AS `h` ON `h`.`id` = `m`.`heist`
                     WHERE `m`.`userid` = ? AND `h`.`state` IN ('won', 'bailed', 'busted') ORDER BY `h`.`id` DESC LIMIT " . max(1, min(50, $limit)), [$userid]);
}

// ---- the lobby -----------------------------------------------------------------------------------------------------
// Each of these returns null when it was done, or a plain sentence saying why not.

/** Money in or out with a line in the ledger that names the job. The wallet function writes the line; this words it. */
function heist_money(int $userid, int $amount, string $note): bool
{
    global $db;
    if ($amount === 0) {
        return true;
    }
    if (!($amount > 0 ? wallet_give($userid, 'money', $amount) : wallet_take($userid, 'money', -$amount))) {
        return false;
    }
    $db->exec('UPDATE `v3_ledger` SET `note` = ? WHERE `id` = ? AND `userid` = ?', [substr($note, 0, 80), (int)$db->prepared_insert_id, $userid]);
    return true;
}

/** Something about the crew changed: move its revision on (open pages watch it) and its clock, and save the fields given. */
function heist_save(int $id, array $set = []): void
{
    global $db;
    $sql = '';
    foreach ($set as $k => $v) {
        $sql .= ", `{$k}` = ?";
    }
    $db->exec("UPDATE `v4_heists` SET `rev` = `rev` + 1, `touched` = ?{$sql} WHERE `id` = ?", [time(), ...array_values($set), $id]);
}

/** Do $work on a heist with its row held. $work gets the heist and returns why not, or null when it is done. */
function heist_locked(int $id, callable $work): ?string
{
    global $db;
    $why = 'That crew is no longer there.';
    $db->attempt(function () use ($id, $work, &$why) {
        $h = heist_load($id, true);
        $why = $h === null ? $why : $work($h);
        return $why === null;
    });
    return $why;
}

/** Put a player on a crew's books. They can be in one crew at a time, and this statement is what says so. */
function heist_claim(int $userid, int $id): bool
{
    global $db;
    $db->exec('INSERT IGNORE INTO `v4_heist_players` (`userid`) VALUES (?)', [$userid]);
    return $db->exec('UPDATE `v4_heist_players` SET `heist` = ?, `report` = 0 WHERE `userid` = ? AND `heist` = 0', [$id, $userid]) === 1;
}

/** Why this player cannot take on a job now, or null. With $rested false they may still be lying low, or lying in hospital: that crew waits for its people, and the start asks again. */
function heist_unfit(int $userid, string $job, bool $rested = true): ?string
{
    global $db;
    $u = $db->row('SELECT `level`, `jail`, `hospital` FROM `users` WHERE `userid` = ?', [$userid]);
    if ($u === null || ($rested && ((int)$u['jail'] > 0 || (int)$u['hospital'] > 0))) {
        return 'You are in no state to join a crew.';
    }
    if ((int)$u['level'] < MCC_HEIST_JOBS[$job]['level']) {
        return 'Nobody will take you on that job before level ' . MCC_HEIST_JOBS[$job]['level'] . '.';
    }
    return $rested && heist_player($userid)['free_at'] > time() ? 'You are lying low after the last one.' : null;
}

/** Open a crew. $share is 'city', 'gang' or 'none'; $deal 'even', or 'open' for no promises; $again the old heist whose crew is being called together. */
function heist_open(int $userid, string $job, string $role, string $share, string $deal = 'even', int $again = 0): ?string
{
    global $db;
    if (!isset(MCC_HEIST_JOBS[$job]) || !in_array($role, heist_places($job), true) || !in_array($share, ['city', 'gang', 'none'], true) || !in_array($deal, ['even', 'open'], true)) {
        return 'Pick a job and a role on it.';
    }
    $why = heist_unfit($userid, $job, $again === 0) ?? ($deal === 'open' ? heist_open_bar($userid) : null);
    $u = $db->row('SELECT `location`, `gang` FROM `users` WHERE `userid` = ?', [$userid]);
    if ($why === null && $share === 'gang' && (int)$u['gang'] === 0) {
        $why = 'You have no gang to share it with.';
    }
    if ($why !== null) {
        return $why;
    }
    $why = 'You are already in a crew.';
    $db->attempt(function () use ($db, $userid, $job, $role, $share, $deal, $again, $u, &$why) {
        $now = time();
        $id = $db->insert('v4_heists', ['job' => $job, 'leader' => $userid, 'city' => (int)$u['location'], 'gang' => (int)$u['gang'], 'share' => $share, 'deal' => $deal, 'again' => $again, 'life' => $again > 0 ? MCC_HEIST_KEEP : MCC_HEIST_LOBBY_LIFE, 'log' => '[]', 'created' => $now, 'touched' => $now]);
        if (!heist_claim($userid, $id)) {
            return false;
        }
        $db->insert('v4_heist_crew', ['heist' => $id, 'role' => $role, 'userid' => $userid, 'ready' => 1, 'joined' => $now]);
        $why = null;
        return true;
    });
    return $why;
}

/** Take a place, by being asked or because the crew is open. $deal is what the player was told about the shares: joining on other terms than were read is not joining. */
function heist_join(int $userid, int $id, string $role, string $deal = 'even'): ?string
{
    return heist_locked($id, function (array $h) use ($userid, $role, $deal) {
        global $db;
        $u = $db->row('SELECT `username`, `location`, `gang` FROM `users` WHERE `userid` = ?', [$userid]);
        if ($h['state'] !== 'lobby') {
            return 'They have gone without you.';
        }
        $state = crewask_state('heist', $h['id'], $userid);
        $asked = $state === '' ? $h['again'] > 0 && $db->value('SELECT 1 FROM `v4_heist_crew` WHERE `heist` = ? AND `userid` = ?', [$h['again'], $userid]) !== null : $state !== 'out';
        if (!$asked && !($h['share'] === 'city' && $h['city'] === (int)$u['location']) && !($h['share'] === 'gang' && $h['gang'] > 0 && $h['gang'] === (int)$u['gang'])) {
            return 'That crew is not open to you.';
        }
        if (!array_key_exists($role, $h['crew']) || $h['crew'][$role] !== null) {
            return 'That place is taken.';
        }
        if ($deal !== $h['deal']) {
            return $h['deal'] === 'open' ? 'That crew makes no promises, and you had not read that. Look again.' : 'That crew shares evenly after all. Look again.';
        }
        $why = heist_unfit($userid, $h['job'], !$asked) ?? ($h['deal'] === 'open' ? heist_open_bar($userid, array_keys(heist_players($h))) : null);
        if ($why !== null) {
            return $why;
        }
        if (!heist_claim($userid, $h['id'])) {
            return 'You are already in a crew.';
        }
        $db->insert('v4_heist_crew', ['heist' => $h['id'], 'role' => $role, 'userid' => $userid, 'joined' => time()]);
        crewask_joined('heist', $h['id'], $userid);
        heist_save($h['id']);
        $left = count(array_filter($h['crew'], fn ($m) => $m === null)) - 1;
        event_add($h['leader'], "<a href='viewuser.php?u={$userid}'>" . e((string)$u['username']) . '</a> is in on ' . MCC_HEIST_JOBS[$h['job']]['name'] . ', as ' . strtolower(MCC_HEIST_ROLES[$role]['name']) . '. ' . ($left === 0 ? 'The crew is full.' : ($left === 1 ? 'One place left.' : "{$left} places left.")) . " <a href='heist.php'>To the crew</a>");
        return null;
    });
}

/** For what only the leader does, and only before the start. */
function heist_as_leader(int $userid, int $id, callable $work): ?string
{
    return heist_locked($id, fn (array $h) => $h['leader'] !== $userid ? 'Only the leader decides that.' : ($h['state'] !== 'lobby' ? 'The job has already started.' : $work($h)));
}

function heist_hire(int $userid, int $id, string $role): ?string
{
    return heist_as_leader($userid, $id, function (array $h) use ($userid, $role) {
        global $db;
        if (!array_key_exists($role, $h['crew']) || $h['crew'][$role] !== null) {
            return 'That place is taken.';
        }
        $fee = MCC_HEIST_JOBS[$h['job']]['fee'];
        if (!heist_money($userid, -$fee, 'hired hand, ' . MCC_HEIST_JOBS[$h['job']]['name'])) {
            return 'A hired hand wants ' . money_formatter($fee) . ' up front, and you do not have it.';
        }
        $db->insert('v4_heist_crew', ['heist' => $h['id'], 'role' => $role, 'userid' => 0, 'ready' => 1, 'fee' => $fee, 'joined' => time()]);
        heist_save($h['id'], ['outlay' => $h['outlay'] + $fee]);
        return null;
    });
}

/** Show somebody the door: a player, or a hired hand, whose fee comes back. */
function heist_kick(int $userid, int $id, string $role): ?string
{
    return heist_as_leader($userid, $id, function (array $h) use ($userid, $role) {
        global $db;
        $m = $h['crew'][$role] ?? null;
        if ($m === null || $m['userid'] === $userid) {
            return 'There is nobody to send away there.';
        }
        $db->exec('DELETE FROM `v4_heist_crew` WHERE `heist` = ? AND `role` = ?', [$h['id'], $role]);
        if ($m['userid'] > 0) {
            $db->exec('UPDATE `v4_heist_players` SET `heist` = 0 WHERE `userid` = ? AND `heist` = ?', [$m['userid'], $h['id']]);
            crewask_dropped('heist', $h['id'], $userid, $m['userid']);
            event_add($m['userid'], 'You were dropped from the crew for ' . MCC_HEIST_JOBS[$h['job']]['name'] . ". <a href='heist.php'>Find another</a>");
        }
        heist_money($userid, $m['fee'], 'hired hand sent home');
        heist_save($h['id'], ['outlay' => $h['outlay'] - $m['fee']]);
        return null;
    });
}

/** Buy a piece of preparation, or hand it back for what it cost. */
function heist_prepare(int $userid, int $id, string $prep, bool $want): ?string
{
    return heist_as_leader($userid, $id, function (array $h) use ($userid, $prep, $want) {
        if (!isset(MCC_HEIST_PREP[$prep]) || in_array($prep, $h['prep'], true) === $want) {
            return $want ? 'You have that already.' : 'There is nothing to hand back.';
        }
        $price = heist_prep_price($h['job'], $prep);
        if (!heist_money($userid, $want ? -$price : $price, strtolower(MCC_HEIST_PREP[$prep]['name']) . ', ' . MCC_HEIST_JOBS[$h['job']]['name'])) {
            return 'That costs ' . money_formatter($price) . ', and you do not have it.';
        }
        $have = $want ? [...$h['prep'], $prep] : array_values(array_diff($h['prep'], [$prep]));
        heist_save($h['id'], ['prep' => implode(',', $have), 'outlay' => $h['outlay'] + ($want ? $price : -$price)]);
        return null;
    });
}

function heist_share(int $userid, int $id, string $share): ?string
{
    return heist_as_leader($userid, $id, function (array $h) use ($share) {
        global $db;
        $gang = (int)$db->value('SELECT `gang` FROM `users` WHERE `userid` = ?', [$h['leader']], 0);
        if (!in_array($share, ['city', 'gang', 'none'], true) || ($share === 'gang' && $gang === 0)) {
            return 'You have no gang to share it with.';
        }
        heist_save($h['id'], ['share' => $share, 'gang' => $gang]);
        return null;
    });
}

function heist_ready(int $userid, int $id, bool $ready): ?string
{
    return heist_locked($id, function (array $h) use ($userid, $ready) {
        global $db;
        $me = heist_players($h)[$userid] ?? null;
        if ($me === null || $h['state'] !== 'lobby') {
            return 'There is nothing to be ready for.';
        }
        $need = MCC_HEIST_JOBS[$h['job']]['brave'];
        if ($ready && $me['has_brave'] < $need) {
            return "The job takes {$need} brave and you have {$me['has_brave']}. Come back when you have it.";
        }
        $db->exec('UPDATE `v4_heist_crew` SET `ready` = ?, `ready_at` = ? WHERE `heist` = ? AND `userid` = ?', [(int)$ready, time(), $h['id'], $userid]);
        heist_save($h['id']);
        $others = array_filter($h['crew'], fn ($m) => $m === null || ($m['userid'] !== $userid && $m['ready'] === 0));
        if ($ready && !$others && $me['ready'] === 0 && $h['life'] > MCC_HEIST_LOBBY_LIFE) {
            event_add($h['leader'], 'The whole crew is ready for ' . MCC_HEIST_JOBS[$h['job']]['name'] . ". <a href='heist.php'>Start the job</a>");
        }
        return null;
    });
}

/**
 * Leave before the start. When the leader goes, their money goes with them: the hired hands and the preparation are
 * given back, and whoever has been in the crew longest leads what is left. With nobody left the crew is gone.
 */
function heist_leave(int $userid, int $id): ?string
{
    return heist_locked($id, function (array $h) use ($userid) {
        global $db;
        $players = heist_players($h);
        if (!isset($players[$userid])) {
            return 'You are not in that crew.';
        }
        if ($h['state'] !== 'lobby') {
            return 'You are in it now. The only way out is with the others.';
        }
        if (count($players) === 1) {
            heist_disband($h);
            return null;
        }
        $db->exec('DELETE FROM `v4_heist_crew` WHERE `heist` = ? AND `userid` = ?', [$h['id'], $userid]);
        $db->exec('UPDATE `v4_heist_players` SET `heist` = 0 WHERE `userid` = ? AND `heist` = ?', [$userid, $h['id']]);
        if ($userid !== $h['leader']) {
            heist_save($h['id']);
            return null;
        }
        unset($players[$userid]);
        $next = array_key_first($players);
        heist_money($userid, $h['outlay'], 'left the crew, ' . MCC_HEIST_JOBS[$h['job']]['name']);
        $db->exec('DELETE FROM `v4_heist_crew` WHERE `heist` = ? AND `userid` = 0', [$h['id']]);
        $db->exec('UPDATE `v4_heist_crew` SET `ready` = (`userid` = ?) WHERE `heist` = ?', [$next, $h['id']]);
        heist_save($h['id'], ['leader' => $next, 'outlay' => 0, 'prep' => '', 'gang' => (int)$db->value('SELECT `gang` FROM `users` WHERE `userid` = ?', [$next], 0)]);
        event_add($next, 'The leader walked out. The crew for ' . MCC_HEIST_JOBS[$h['job']]['name'] . " is yours now. <a href='heist.php'>To the crew</a>");
        return null;
    });
}

/** Close a lobby and give the leader back what they spent. The caller holds the heist's row. */
function heist_disband(array $h): void
{
    global $db;
    heist_money($h['leader'], $h['outlay'], 'crew broke up, ' . MCC_HEIST_JOBS[$h['job']]['name']);
    $db->exec('UPDATE `v4_heist_players` SET `heist` = 0 WHERE `heist` = ?', [$h['id']]);
    $db->exec('DELETE FROM `v4_heist_crew` WHERE `heist` = ?', [$h['id']]);
    $db->exec('DELETE FROM `v4_heists` WHERE `id` = ?', [$h['id']]);
}

/** Close what has been left lying about: lobbies nobody touches, and crews that stopped halfway. Runs when the heist page is opened. */
function heist_sweep(): void
{
    global $db;
    $old = $db->all("(SELECT `id`, 0 AS `runner`, 0 AS `victim` FROM `v4_heists` WHERE (`state` = 'lobby' AND `touched` + `life` <= ?) OR (`state` = 'running' AND `touched` <= ?) LIMIT 5)
                     UNION ALL (SELECT `heist`, `runner`, `victim` FROM `v4_heist_buried` WHERE `state` = 'held' AND `until` <= ? LIMIT 6)", [time(), time() - MCC_HEIST_RUN_LIFE, time()]);
    foreach ($old as $r) {
        if ((int)$r['runner'] > 0) {
            heist_dig_due((int)$r['id'], (int)$r['runner'], (int)$r['victim']);
            continue;
        }
        heist_locked((int)$r['id'], function (array $h) {
            $age = time() - $h['touched'];              // looked at again now the row is held: somebody may have moved it on
            if ($h['state'] === 'lobby' && $age >= $h['life']) {
                foreach (heist_players($h) as $id => $m) {
                    event_add($id, 'The crew for ' . MCC_HEIST_JOBS[$h['job']]['name'] . ' sat too long and broke up.' . ($id === $h['leader'] && $h['outlay'] > 0 ? ' You got your ' . money_formatter($h['outlay']) . ' back.' : ''));
                }
                heist_disband($h);
            } elseif ($h['state'] === 'running' && $age >= MCC_HEIST_RUN_LIFE) {
                heist_finish($h, 'bailed', intdiv($h['take'] * MCC_HEIST_BAIL_KEEP, 100));
            }
            return null;
        });
    }
}

// ---- the job -------------------------------------------------------------------------------------------------------

/** Go. Brave comes from everybody or from nobody. */
function heist_start(int $userid, int $id): ?string
{
    return heist_as_leader($userid, $id, function (array $h) {
        global $db;
        if (in_array(null, $h['crew'], true)) {
            return 'There is an empty place. Find somebody, or hire a hand.';
        }
        $job = MCC_HEIST_JOBS[$h['job']];
        $players = heist_players($h);
        $ids = array_keys($players);
        sort($ids);                                      // everybody's rows in one order, so two starts cannot wait for each other
        $in = implode(', ', array_fill(0, count($ids), '?'));
        foreach ($db->all("SELECT `userid`, `username`, `level`, `brave`, `jail`, `hospital` FROM `users` WHERE `userid` IN ({$in}) ORDER BY `userid` FOR UPDATE", $ids) as $u) {
            $uid = (int)$u['userid'];
            $name = $uid === $h['leader'] ? 'You' : e($u['username']);
            $is = $uid === $h['leader'] ? 'are' : 'is';
            $problem = match (true) {
                (int)$u['jail'] > 0 => "{$is} in jail",
                (int)$u['hospital'] > 0 => "{$is} in hospital",
                travel_of($uid) !== null => "{$is} on the road",
                island_there($uid) => ($uid === $h['leader'] ? 'are on your' : 'is on their') . ' island',
                (int)$u['level'] < $job['level'] => "{$is} below level {$job['level']}",
                heist_player($uid)['free_at'] > time() => "{$is} still lying low",
                $players[$uid]['ready'] === 0 => "{$is} not ready",
                (int)$u['brave'] < $job['brave'] => ($uid === $h['leader'] ? 'have' : 'has') . " {$u['brave']} brave, and the job takes {$job['brave']}",
                default => null,
            };
            if ($problem !== null || !bar_spend($uid, 'brave', $job['brave'])) {
                return "{$name} {$problem}. Nobody has paid anything yet.";
            }
        }
        $db->exec("UPDATE `v4_heist_players` SET `free_at` = ? WHERE `userid` IN ({$in})", [time() + MCC_HEIST_COOLDOWN, ...$ids]);
        heist_save($h['id'], ['state' => 'running', 'phase' => 0]);
        foreach ($ids as $uid) {
            if ($uid !== $h['leader']) {
                event_add($uid, "The {$job['name']} job is on. <a href='heist.php'>Get in there</a>");
            }
        }
        return null;
    });
}

/**
 * Play a phase. $phase is the one the player was looking at: if somebody has chosen since, this does nothing, so
 * each phase is rolled once however many requests arrive.
 */
function heist_choose(int $userid, int $id, int $phase, string $way): ?string
{
    return heist_locked($id, function (array $h) use ($userid, $phase, $way) {
        if (!isset(heist_players($h)[$userid])) {
            return 'You are not in that crew.';
        }
        if ($h['state'] !== 'running' || $h['phase'] !== $phase) {
            return 'That call has already been made.';
        }
        $phases = MCC_HEIST_JOBS[$h['job']]['phases'];
        if (!isset($phases[$phase]['ways'][$way])) {
            return 'There is no such way in.';
        }
        if (heist_quiet_left($h) > 0) {
            return 'Somebody is still making up their mind. The door waits for them, but not for long.';
        }
        if (!in_array($userid, heist_deciders($h), true)) {
            return 'This one is not your call.';
        }
        $chance = heist_odds($h, $phase, $way);
        $ok = random_int(1, 100) <= $chance;
        $after = heist_after($h['job'], $phase, $way, $ok, $h['heat'], $h['take']);
        $h['log'][] = ['phase' => $phase, 'way' => $way, 'by' => $userid, 'chance' => $chance, 'ok' => $ok, 'heat' => $after['heat'] - $h['heat'], 'take' => $after['take'] - $h['take']];
        $h['heat'] = $after['heat'];
        $h['take'] = $after['take'];
        if ($after['blown'] || $phase === count($phases) - 1) {
            heist_finish($h, $after['blown'] ? 'busted' : 'won', $h['take']);
            return null;
        }
        heist_save($h['id'], ['phase' => $phase + 1, 'heat' => $h['heat'], 'take' => $h['take'], 'log' => json_encode($h['log'])]);
        return null;
    });
}

/** Walk away between phases with part of what is in the bags. */
function heist_bail(int $userid, int $id, int $phase): ?string
{
    return heist_locked($id, function (array $h) use ($userid, $phase) {
        if ($h['state'] !== 'running' || $h['phase'] !== $phase) {
            return 'Too late for that.';
        }
        if (!heist_can_bail($h, $userid)) {
            return 'The leader calls it off, not you.';
        }
        heist_finish($h, 'bailed', intdiv($h['take'] * MCC_HEIST_BAIL_KEEP, 100));
        return null;
    });
}

/**
 * The end, whichever way it went: pay, lock up, count and tell. The caller holds the heist's row and has checked that
 * it is running, and this changes its state in the same transaction, so a heist ends once.
 */
function heist_finish(array $h, string $state, int $take): void
{
    global $db;
    $job = MCC_HEIST_JOBS[$h['job']];
    $players = heist_players($h);
    ksort($players);                                     // the same order as heist_start
    $split = heist_split($take, $h['outlay'], count($h['crew']), count($players));
    $moves = $state === 'won' && heist_deal_on($h) ? heist_moves(array_column($players, 'quiet', 'userid'), $split['each'], array_map(fn () => random_int(1, 100), $players)) : [];
    $fate = array_fill_keys(array_keys($players), '');
    if ($state === 'busted') {
        foreach ($fate as $uid => $_) {
            $n = random_int(1, 100);
            $fate[$uid] = $n <= MCC_HEIST_CAUGHT['jail'] ? 'jail' : ($n <= MCC_HEIST_CAUGHT['jail'] + MCC_HEIST_CAUGHT['hospital'] ? 'hospital' : '');
        }
        if (!array_filter($fate)) {
            $fate[array_rand($fate)] = 'jail';           // a blown job always costs somebody
        }
    }
    foreach ($players as $uid => $m) {
        $pay = $state === 'busted' ? 0 : bonus_apply($split['each'], $uid, 'heist_pay');
        $pay = max(0, $pay + ($moves[$uid]['now'] ?? $split['each']) - $split['each']);      // a bonus is on their own share, and stays theirs
        $back = $uid === $h['leader'] ? $split['back'] : 0;
        $exp = (int)bonus_apply($state === 'won' ? $job['exp'] : intdiv($job['exp'], $state === 'bailed' ? 4 : 10), $uid, 'exp_gain');
        $jail = $fate[$uid] === 'jail' ? arrest_minutes($job['jail'], $uid) : 0;
        $hospital = $fate[$uid] === 'hospital' ? max(1, (int)bonus_apply($job['hospital'], $uid, 'hospital_time')) : 0;
        heist_money($uid, $pay, $job['name'] . ($state === 'won' ? ', your cut' : ', walked away'));
        heist_money($uid, $back, $job['name'] . ', costs back');
        $db->exec('UPDATE `users` SET `exp` = `exp` + ?' . ($jail > 0 ? ', `jail` = GREATEST(`jail`, ?), `jail_reason` = ?' : '') . ($hospital > 0 ? ', `hospital` = GREATEST(`hospital`, ?), `hospreason` = ?' : '') . ' WHERE `userid` = ?',
            [$exp, ...($jail > 0 ? [$jail, "Caught on the {$job['name']} job"] : []), ...($hospital > 0 ? [$hospital, "Hurt on the {$job['name']} job"] : []), $uid]);
        $db->exec('UPDATE `v4_heist_crew` SET `paid` = ?, `exp` = ?, `jail` = ?, `hospital` = ? WHERE `heist` = ? AND `userid` = ?', [$pay, $exp, $jail, $hospital, $h['id'], $uid]);
        $db->exec('UPDATE `v4_heist_players` SET `heist` = 0, `report` = ?, `best` = GREATEST(`best`, ?) WHERE `userid` = ? AND `heist` = ?', [$h['id'], $pay, $uid, $h['id']]);
        $state === 'won' ? best_try($uid, 'heist', $pay, true) : null;      // said on the report each of them opens
        missions_today($uid, $m['level']);               // made here at the member's own level, before a counter makes them for a stranger
        if ($state === 'won') {
            progress_add($uid, 'heists');
        }
        progress_add($uid, 'heist_money', $pay);
        heat_add($uid, MCC_HEAT_HEISTS[$state], ($state === 'won' ? 'pulled off' : 'were on') . " the {$job['name']} job");
        event_add($uid, match ($state) {
            'won' => "You got away with the {$job['name']} job. Your cut is " . money_formatter($pay) . '.' . (($moves[$uid]['buried'] ?? []) ? ' You have ' . money_formatter(array_sum($moves[$uid]['buried'])) . ' more in the ground, for three days.' : ''),
            'bailed' => "The crew walked away from the {$job['name']} job. " . ($pay > 0 ? 'Your cut is ' . money_formatter($pay) . '.' : 'There was nothing to share.'),
            default => "The {$job['name']} job went wrong. " . ($jail > 0 ? "You are in jail for {$jail} minutes." : ($hospital > 0 ? "You are in hospital for {$hospital} minutes." : 'You slipped away.')),
        } . " <a href='heist.php?view={$h['id']}'>How it went</a>");
    }
    heist_settle_moves($h, $moves);
    heist_save($h['id'], ['state' => $state, 'heat' => $h['heat'], 'take' => $take, 'log' => json_encode($h['log']), 'ended' => time()]);
    $with = count($players) - 1;
    $with = $with === 0 ? '' : " with {$with} other" . ($with === 1 ? '' : 's');
    if ($state === 'won') {
        wire_post('heist', $h['leader'], "pulled off the {$job['name']} job{$with} and got away with " . money_formatter($take), $h['city']);
    } elseif ($state === 'busted') {
        wire_post('heist', $h['leader'], "tried the {$job['name']} job{$with}. It went badly", $h['city']);
    }
}

/** The pieces of a job's drawing, as engine/heist_plans.php describes them. */
function heist_drawing(string $job): array
{
    static $plans = null;
    $plans ??= require dirname(__DIR__) . '/heist_plans.php';
    return $plans[$job];
}

/**
 * The drawing of a job. $at is the phase the crew is in (its room is lit, the ones before it are ticked off);
 * -1 draws the plan before the job, and the number of phases draws it finished. $failed lists phases that went wrong.
 */
function heist_plan(string $job, int $at = -1, array $failed = []): string
{
    $p = heist_drawing($job);
    $rooms = $marks = '';
    $route = $walked = 'M' . implode(' ', $p['stops'][0]);
    foreach ($p['stops'] as $i => [$x, $y]) {
        $is = in_array($i, $failed, true) ? 'bad' : ($i === $at ? 'now' : ($i < $at ? 'done' : 'next'));
        $rooms .= "<g class='hp-{$is}'>{$p['rooms'][$i]}</g>";
        $marks .= "<g class='hp-mark hp-{$is}'><circle cx='{$x}' cy='{$y}' r='16'/>" . match ($is) {
            'done' => "<path d='M" . ($x - 7) . " {$y}l5 6 9-11'/>",
            'bad' => "<path d='M" . ($x - 5) . ' ' . ($y - 5) . "l10 10m0-10l-10 10'/>",
            default => "<text x='{$x}' y='" . ($y + 7) . "'>" . ($i + 1) . '</text>',
        } . '</g>';
        $route .= " L{$x} {$y}";
        $walked .= $i <= $at ? " L{$x} {$y}" : '';
    }
    return "<svg class='hp' viewBox='0 0 640 300' role='img' aria-label='Plan of " . e(MCC_HEIST_JOBS[$job]['name']) . "'><rect width='640' height='300' class='sky'/>{$p['back']}{$rooms}{$p['front']}"
        . "<path d='{$route}' class='hp-route'/>" . ($at > 0 ? "<path d='{$walked}' class='hp-walked'/>" : '') . "{$marks}</svg>";
}
