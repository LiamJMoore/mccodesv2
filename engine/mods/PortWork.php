<?php
declare(strict_types=1);

/**
 * LMCodes: the Port, in the dark. Boats, and the three jobs that are played out choice by choice:
 *
 *     lift    into a ship that is lying in the harbour, and out with as much of one container as you dare
 *     run     your own boat, what is in your shed, and the patrol, to another harbour where it fetches its full price
 *     dive    down to a container a ship lost in a storm
 *
 * All three are one thing underneath. A job is a list of stages; a stage is a scene drawn from engine/streets/port.php
 * with two or three ways to go, or ('*') the moment with your hands in it, when you can take more or go. Everything
 * that goes wrong adds to one meter. When it is full you are caught. You can always drop everything and walk away.
 *
 * Before a job starts the page lists every point for and against (port_edge), and they are fixed when it begins. A choice
 * is rolled once, under a lock, for the stage the page was showing.
 *
 * engine/streets/port.php is written as engine/mods/Chase.php explains, with these differences:
 *     # id | Title | set=in by=fence                      (set: the stage; by: the way in, the lane or the way out)
 *     > Label | agility 62 | 0 2 | drop:1 hull:8           (stat and odds | meter if it works, if not | what else going wrong costs)
 *     odds may also say need:mate, need:boat, need:car, cost:0.3 (loads)
 */
const MCC_PORT_JOBS_DAY = 3;               // lifts, runs and dives together
const MCC_PORT_METER = 5;                  // full is caught
const MCC_PORT_METER_DRAG = 2;             // points off every choice for each notch
const MCC_PORT_LOAD_DRAG = 2;              // points off getting out for each load carried
const MCC_PORT_JOB_LIFE = 1200;            // seconds without a choice, and the tide decides
const MCC_PORT_JOB_BRAVE = 10;             // percent of a full bar, for a lift or a run
const MCC_PORT_JOB_ENERGY = 12;            // percent of a full bar, for a dive
const MCC_PORT_HARD = ['lift' => -2, 'run' => -10, 'dive' => -9];         // points against anybody, on any night
const MCC_PORT_CARRY = ['foot' => 2, 'car' => 4, 'boat' => 5];         // the most loads that leave with you, by how you leave
const MCC_PORT_TAKE = [1 => [72, 1], 2 => [48, 2]];                    // loads in one go => chance it makes no sound, and the meter if it does
const MCC_PORT_HEAT = ['lift' => [8, 14], 'run' => [6, 16]];           // heat for getting away with it, and for being caught
const MCC_PORT_JAIL = [8, 14];             // minutes
const MCC_PORT_WARD = 12;                  // minutes in hospital for a dive that ends badly
const MCC_PORT_GATE = 0.25;                // loads, for the man on the gate
const MCC_PORT_SKIFF = [0.5, 3];           // loads to hire one for a dive, and what it holds
const MCC_PORT_PILOT = [1.4, 3, 8];        // loads for bringing a ship in, hours ahead you can sign on, percent of full energy
/** Boats: name, price, loads she holds, points for being quiet, how much of the sea's temper she feels, points on a run, a line. */
const MCC_PORT_BOATS = [
    'row' => ['Rowing boat', 2500, 3, 6, 1.4, -6, 'Two oars, one bench, and a tin to bail with.'],
    'launch' => ['Motor launch', 22000, 5, 0, 1.0, 0, 'Coughs, then goes. Everybody has one, which is the point of it.'],
    'smack' => ['Fishing smack', 90000, 8, 3, 0.6, 2, 'Smells of an honest living. Nobody searches the bottom of the hold twice.'],
    'cutter' => ['Fast cutter', 380000, 10, -3, 0.8, 9, 'Built for the customs service, and sold by it, by mistake.'],
    'tug' => ['Harbour tug', 1300000, 16, -7, 0.15, 1, 'Slow, loud, and it would take a cathedral to stop her.'],
];
const MCC_PORT_BOAT_BACK = 50;             // percent of the price, traded in
const MCC_PORT_MEND = 0.0004;              // of the price, for each point of hull
const MCC_PORT_AFLOAT = 25;                // under this she stays on the slip
const MCC_PORT_PILOTS = ['smack', 'cutter', 'tug'];                    // big enough to bring a ship in
const MCC_PORT_PAINTS = ['black' => ['Tar black', '#26262B'], 'green' => ['Weed green', '#2F5044'], 'blue' => ['Harbour blue', '#2B4E70'], 'red' => ['Rust red', '#7E3A2C'], 'cream' => ['Old cream', '#CFC3A2'], 'grey' => ['Navy grey, borrowed', '#6D747B']];
/** Ways into the docks: name, a line. */
const MCC_PORT_WAYS_IN = ['fence' => ['Over the fence', 'Free, dark, and hard on the trousers'], 'gate' => ['Through the gate', 'With a docket, and something folded inside it'], 'water' => ['Off the water', 'In your own boat, under the stern']];
/** Lanes for a run: name, a line, points by the sea. */
const MCC_PORT_LANES = [
    'shore' => ['Under the cliffs', 'Dark and close. The rocks are close too.', ['calm' => 5, 'fair' => 4, 'haze' => 1, 'fog' => -8, 'rain' => -3, 'storm' => -14]],
    'traffic' => ['In with the traffic', 'One more light among the lights. They do stop a few.', ['calm' => 0, 'fair' => 1, 'haze' => 3, 'fog' => 6, 'rain' => 2, 'storm' => -6]],
    'open' => ['Far out', 'Nobody to see you. Nobody to fish you out.', ['calm' => 7, 'fair' => 5, 'haze' => 2, 'fog' => 0, 'rain' => -7, 'storm' => -22]],
];
const MCC_PORT_STAGES = ['lift' => ['in', 'watch', 'lock', '*', 'out'], 'run' => ['slip', 'lane', 'patrol', 'land'], 'dive' => ['down', '*', 'up']];
const MCC_PORT_WORDS = ['lift' => ['Noise', 'heard'], 'run' => ['Eyes on you', 'seen'], 'dive' => ['Cold', 'chilled']];

// ---------------------------------------------------------------- boats

function port_boat(int $userid, bool $lock = false): ?array
{
    global $db;
    $b = $db->row('SELECT * FROM `v4_port_boats` WHERE `userid` = ?' . ($lock ? ' FOR UPDATE' : ''), [$userid]);
    return $b === null || !isset(MCC_PORT_BOATS[$b['type']]) ? null : ['hull' => (int)$b['hull'], 'trips' => (int)$b['trips']] + $b;
}

/** A boat's name: letters, figures, spaces and - ' . only, 2 to 24 of them. '' when it will not do. */
function port_boat_name(string $typed): string
{
    $name = trim((string)preg_replace('/\s+/', ' ', $typed));
    return preg_match("/^[A-Za-z0-9][A-Za-z0-9 '.\\-]{1,23}$/", $name) ? $name : '';
}

function port_boat_buy(int $userid, string $type, string $typed): array|string
{
    global $db;
    $name = port_boat_name($typed);
    if (!isset(MCC_PORT_BOATS[$type])) {
        return 'Nobody here is selling one of those.';
    }
    if ($name === '') {
        return 'She needs a name: 2 to 24 letters and figures.';
    }
    return port_do($userid, function (array $u) use ($db, $userid, $type, $name): array|string {
        if (!isset(port_cities()[$u['location']])) {
            return 'Boats are sold where there is water.';
        }
        $old = port_boat($userid, true);
        if ($old !== null && $old['type'] === $type) {
            return 'You have one already.';
        }
        if (port_job_on($userid)) {
            return 'Finish what you are doing first.';
        }
        $net = MCC_PORT_BOATS[$type][1] - ($old === null ? 0 : port_boat_worth($old));
        if ($net > 0 ? !wallet_take($userid, 'money', $net) : ($net < 0 && !wallet_give($userid, 'money', -$net))) {
            return 'She is ' . money_formatter($net) . ($old === null ? '' : ' with yours in part exchange') . '.';
        }
        $db->run("REPLACE INTO `v4_port_boats` (`userid`, `type`, `name`, `paint`, `hull`, `bought`, `trips`) VALUES (?, ?, ?, ?, 100, ?, 0)", [$userid, $type, $name, $old['paint'] ?? 'black', time()]);
        return ['money' => -$net, 'name' => $name];
    });
}

/** What a boat fetches in part exchange: less for a hull with holes in it. */
function port_boat_worth(array $boat): int
{
    return intdiv(MCC_PORT_BOATS[$boat['type']][1] * MCC_PORT_BOAT_BACK * (50 + intdiv((int)$boat['hull'], 2)), 10000);
}

function port_mend_price(array $boat): int
{
    return (int)ceil((100 - (int)$boat['hull']) * max(4, MCC_PORT_BOATS[$boat['type']][1] * MCC_PORT_MEND));
}

function port_boat_mend(int $userid): array|string
{
    global $db;
    return port_do($userid, function () use ($db, $userid): array|string {
        $b = port_boat($userid, true);
        if ($b === null || $b['hull'] >= 100) {
            return $b === null ? 'You have no boat.' : 'There is nothing wrong with her.';
        }
        $cost = port_mend_price($b);
        if (!wallet_take($userid, 'money', $cost)) {
            return 'The yard wants ' . money_formatter($cost) . '.';
        }
        $db->exec('UPDATE `v4_port_boats` SET `hull` = 100 WHERE `userid` = ?', [$userid]);
        return ['money' => -$cost, 'name' => $b['name']];
    });
}

/** A new name and a coat of paint. The paint is a fiftieth of what she cost; the name is free. */
function port_boat_paint(int $userid, string $typed, string $paint): array|string
{
    global $db;
    $name = port_boat_name($typed);
    if ($name === '' || !isset(MCC_PORT_PAINTS[$paint])) {
        return $name === '' ? 'She needs a name: 2 to 24 letters and figures.' : 'Nobody mixes that colour.';
    }
    return port_do($userid, function () use ($db, $userid, $name, $paint): array|string {
        $b = port_boat($userid, true);
        if ($b === null) {
            return 'You have no boat.';
        }
        $cost = $b['paint'] === $paint ? 0 : port_paint_price($b['type']);
        if (!wallet_take($userid, 'money', $cost)) {
            return 'A coat of paint is ' . money_formatter($cost) . '.';
        }
        $db->exec('UPDATE `v4_port_boats` SET `name` = ?, `paint` = ? WHERE `userid` = ?', [$name, $paint, $userid]);
        return ['money' => -$cost, 'name' => $name];
    });
}

function port_paint_price(string $type): int
{
    return intdiv(MCC_PORT_BOATS[$type][1], 50);
}

/** Sign on to bring a ship in. One boat to a ship, whoever asks first; the pay comes when she is tied up (port_pilot_paid). */
function port_pilot(int $userid, int $call): array|string
{
    global $db;
    return port_do($userid, function (array $u) use ($db, $userid, $call): array|string {
        $b = port_boat($userid, true);
        if ($b === null || !in_array($b['type'], MCC_PORT_PILOTS, true) || $b['hull'] < MCC_PORT_AFLOAT) {
            return 'That takes a smack, a cutter or a tug, and one that floats.';
        }
        $c = $db->row('SELECT * FROM `v4_port_calls` WHERE `id` = ? FOR UPDATE', [$call]);
        if ($c === null || (int)$c['city'] !== $u['location'] || $c['state'] !== 'due' || (int)$c['eta'] > time() + MCC_PORT_PILOT[1] * 3600) {
            return 'She does not want a pilot now.';
        }
        if ((int)$c['pilot'] > 0 || !port_count($userid, 'pilots', 1, 1)) {
            return (int)$c['pilot'] > 0 ? 'Somebody else has the rope.' : 'One ship a day. The pilots have a union.';
        }
        $cost = max(1, (int)ceil($u['maxenergy'] * MCC_PORT_PILOT[2] / 100));
        if (!bar_spend($userid, 'energy', $cost)) {
            return "It takes {$cost} energy, and you will want it.";
        }
        $db->exec('UPDATE `v4_port_calls` SET `pilot` = ? WHERE `id` = ?', [$userid, $call]);
        return ['energy' => -$cost, 'ship' => (int)$c['ship'], 'eta' => (int)$c['eta']];
    });
}

/** The call is 'in' by one request's hand only, and that one calls this. */
function port_pilot_paid(array $call): void
{
    global $db;
    $db->transaction(function () use ($db, $call): void {
        $id = (int)$call['pilot'];
        $u = $db->row('SELECT `level` FROM `users` WHERE `userid` = ? FOR UPDATE', [$id]);
        if ($u === null || $db->exec('UPDATE `v4_port_calls` SET `pilot` = 0 WHERE `id` = ? AND `pilot` = ?', [$call['id'], $id]) !== 1) {
            return;
        }
        $storm = port_sea((int)$call['city'], (int)$call['eta'])['key'] === 'storm';
        $pays = port_price((int)$u['level'], MCC_PORT_PILOT[0] * ($storm ? 1.6 : 1));
        wallet_give($id, 'money', $pays);
        port_earned($id, $pays);
        $db->exec('UPDATE `v4_port_boats` SET `hull` = GREATEST(10, CAST(`hull` AS SIGNED) - ?) WHERE `userid` = ?', [$storm ? 10 : 3, $id]);
        event_add($id, 'You brought the ' . e(MCC_PORT_SHIPS[(int)$call['ship']][0]) . ' in to ' . e(port_name((int)$call['city'])) . ($storm ? ', through that' : '') . '. The pilotage is ' . money_formatter($pays) . ". <a href='port.php'>The Port</a>");
    });
}

// ---------------------------------------------------------------- before a job: what is for you, and what is against

/** Everything that will count: [[words, points], ...]. $ctx: 'ship' and 'by' for a lift, 'by' for a run; 'boat', 'mate' if there are any. */
function port_edge(string $kind, int $userid, int $city, array $me, array $ctx): array
{
    global $db;
    $sea = port_sea($city);
    $boat = $ctx['boat'] ?? null;
    $by = $ctx['by'] ?? '';
    $out = [[['lift' => 'Every ship keeps a watch', 'run' => 'The patrol is out every night', 'dive' => 'Nine fathoms down'][$kind], MCC_PORT_HARD[$kind]]];
    if ($kind !== 'dive') {
        [, $dark, $words] = port_dark($city);
        $out[] = [$words, $dark];
        $out[] = [$sea['name'], $sea['seen']];
        $wary = $ctx['wary'] ?? array_column($db->all('SELECT * FROM `v4_port_wary` WHERE `ref` IN (?, ?)', [$ctx['ship'] ?? 0, 1000 + $city]), null, 'ref');
        if (isset($wary[1000 + $city])) {
            $out[] = ['The harbour is awake tonight', -min(9, (int)round(port_wary($wary[1000 + $city], 'port', time()) / 4))];
        }
        $on = happening_now()['key'] ?? '';
        $out[] = ['Blackout', $on === 'blackout' ? 6 : 0];
        $out[] = ['Police sweep', $on === 'sweep' ? -6 : 0];
        $out[] = ['Customs know your face', $me['customs'] <= -3 ? intdiv($me['customs'], 2) : 0];
        $out[] = ['What you know about this trade', $ctx['skill'] ?? bonus_percent($userid, 'crime_success')];
    }
    if ($kind === 'lift') {
        $temper = MCC_PORT_TEMPERS[MCC_PORT_SHIPS[$ctx['ship']][5]];
        $out[] = [MCC_PORT_SHIPS[$ctx['ship']][4] . ': ' . strtolower($temper[0]), $temper[1]];
        if (isset($wary[$ctx['ship']])) {
            $out[] = ['This ship has been robbed lately', -min(12, (int)round(port_wary($wary[$ctx['ship']], 'ship', time()) / 3))];
        }
        $out[] = ['The man on the gate has been paid', $by === 'gate' ? 5 : 0];
        if ($by === 'water' && $boat !== null) {
            $out[] = [MCC_PORT_BOATS[$boat['type']][0], MCC_PORT_BOATS[$boat['type']][3]];
            $out[] = ['The water', (int)round(min(0, $sea['sea']) * MCC_PORT_BOATS[$boat['type']][4] / 2)];
        }
        $out[] = ['They have seen you come this way before', port_habit_points($me, 'in' . $by)];
    } elseif ($boat !== null) {
        $b = MCC_PORT_BOATS[$boat['type']];
        $out[] = ['Handling a ' . strtolower($b[0]) . ' in this', (int)round($sea['sea'] * $b[4] * ($sea['sea'] > 0 ? 0.5 : 1))];
        if ($kind === 'run') {
            $out[] = ['Her speed, and how she looks', $b[5]];
            $out[] = [MCC_PORT_LANES[$by][0], MCC_PORT_LANES[$by][2][$sea['key']]];
            $out[] = ['They know you take this lane', port_habit_points($me, 'lane' . $by)];
        }
        $out[] = ['She is letting in water', $boat['hull'] < 60 ? -(int)ceil((60 - $boat['hull']) / 5) : 0];
    } else {
        $out[] = ['A hired skiff, in this', (int)round($sea['sea'])];
    }
    $out[] = ['What you learned of the sea', $kind !== 'lift' && school_knows($userid, 'sea') ? MCC_SCHOOL_SEA : 0];
    if (isset($ctx['mate'])) {
        $out[] = [$ctx['mate']['name'] . ' at your side', port_mate_points($ctx['mate'], $kind)];
    }
    return array_values(array_filter($out, fn (array $x): bool => $x[1] !== 0));
}

/** What somebody from the outfit is worth on a job: a lookout for a lift, a driver for a run, a bruiser for a dive. */
function port_mate_points(array $m, string $kind): int
{
    return 2 + intdiv((int)$m['level'], 2) + (['lift' => 'lookout', 'run' => 'driver', 'dive' => 'bruiser'][$kind] === $m['trade'] ? 4 : 0);
}

/** Who could come: people of the outfit who are free, paid and not worked out. */
function port_mates(int $userid): array
{
    $now = time();
    return array_values(array_filter(outfit_members($userid), fn (array $m): bool => outfit_state($m, $now) === 'free' && (int)$m['paid_until'] > $now && outfit_worked($m, $now) + 2 <= MCC_OUTFIT_DAY_HOURS));
}

// ---------------------------------------------------------------- a job

function port_scenes(): array
{
    return once('port_scenes', fn (): array => streets_parse('port'));
}

function port_job(int $userid, bool $lock = false): ?array
{
    global $db;
    $j = $db->row('SELECT * FROM `v4_port_jobs` WHERE `userid` = ?' . ($lock ? ' FOR UPDATE' : ''), [$userid]);
    if ($j === null) {
        return null;
    }
    foreach (['serial', 'ref', 'city', 'step', 'noise', 'loads', 'room', 'edge', 'mate', 'touched'] as $k) {
        $j[$k] = (int)$j[$k];
    }
    foreach (['cargo', 'scenes', 'log'] as $k) {
        $j[$k] = json_decode((string)$j[$k], true) ?: [];
    }
    return $j;
}

/** For use with the player's row locked. */
function port_job_on(int $userid): bool
{
    global $db;
    return $db->value("SELECT 1 FROM `v4_port_jobs` WHERE `userid` = ? AND `state` = 'on' FOR UPDATE", [$userid]) !== null;
}

/**
 * Begin a job. $ref is the container for a lift, the harbour to make for on a run, the wreck for a dive. $by is the way in
 * or the lane, $mate somebody from the outfit or 0, $loads how much of the shed to take on a run.
 */
function port_start(int $userid, string $kind, int $ref, string $by, int $mate, int $loads = 0): array|string
{
    global $db;
    $ride = $kind === 'lift' ? chase_ride($userid) : '';
    $skill = $kind === 'dive' ? 0 : bonus_percent($userid, 'crime_success');
    return port_do($userid, function (array $u, array $me) use ($db, $userid, $kind, $ref, $by, $mate, $loads, $ride, $skill): array|string {
        $city = $u['location'];
        if (!isset(port_cities()[$city], MCC_PORT_STAGES[$kind])) {
            return 'There is no water here to do it on.';
        }
        if (port_job_on($userid)) {
            return 'You have your hands full already.';
        }
        $boat = port_boat($userid, true);
        $ctx = ['by' => $by, 'boat' => $boat, 'skill' => $skill];
        if ($kind !== 'dive' && !port_dark($city)[0]) {
            return 'In broad daylight? Come back when the lamps are lit.';
        }
        if (($kind === 'run' || $by === 'water') && $boat === null) {
            return 'You would need a boat.';
        }
        if (($kind !== 'lift' || $by === 'water') && $boat !== null && $boat['hull'] < MCC_PORT_AFLOAT) {
            return "The {$boat['name']} is on the slip with holes in her. Have her mended.";
        }
        [$room, $cargo, $way] = [0, [], 'foot'];
        if ($kind === 'lift') {
            if (!isset(MCC_PORT_WAYS_IN[$by])) {
                return 'Choose a way in.';
            }
            $b = $db->row('SELECT `b`.`id`, `b`.`slot`, `b`.`state`, `b`.`loads`, `b`.`call_id` FROM `v4_port_boxes` AS `b` WHERE `b`.`id` = ?', [$ref]);
            $c = $b === null ? 'There is no such container.' : port_alongside((int)$b['call_id'], $u);
            if (is_string($c)) {
                return $c;
            }
            if ($b['state'] !== 'aboard' || (int)$b['loads'] < 1) {
                return $b['state'] === 'seized' ? 'Customs have that one.' : 'There is nothing left in it.';
            }
            $ctx['ship'] = (int)$c['ship'];
            $way = $by === 'water' ? 'boat' : ($ride !== '' ? 'car' : 'foot');
            $room = $way === 'boat' ? min(MCC_PORT_CARRY['boat'], MCC_PORT_BOATS[$boat['type']][2]) : MCC_PORT_CARRY[$way];
            if ($by === 'gate' && !wallet_take($userid, 'money', port_price($u['level'], MCC_PORT_GATE))) {
                return 'The man on the gate wants ' . money_formatter(port_price($u['level'], MCC_PORT_GATE)) . '.';
            }
        } elseif ($kind === 'run') {
            if (!isset(MCC_PORT_LANES[$by], port_cities()[$ref]) || $ref === $city) {
                return 'Choose a harbour, and a way to it.';
            }
            $room = MCC_PORT_BOATS[$boat['type']][2];
            if ($loads < 1 || $loads > $room) {
                return "The {$boat['name']} holds {$room}.";
            }
            $have = port_shed($userid)[$city] ?? [];
            uasort($have, fn (array $a, array $b): int => $b['worth'] / $b['loads'] <=> $a['worth'] / $a['loads']);      // the best of it goes first
            $left = $loads;
            foreach ($have as $what => $lot) {
                $n = min($left, $lot['loads']);
                if ($n > 0) {
                    $cargo[] = [$what, $n, (int)port_shed_take($userid, $city, $what, $n)];
                    $left -= $n;
                }
            }
            if ($left > 0) {
                return 'There is not that much in your shed.';
            }
        } else {
            $w = $db->row('SELECT * FROM `v4_port_wrecks` WHERE `id` = ?', [$ref]);
            if ($w === null || (int)$w['city'] !== $city || (int)$w['until'] <= time() || (int)$w['loads'] < 1) {
                return 'There is nothing down there now but crabs.';
            }
            $room = min(MCC_PORT_CARRY['boat'], $boat === null ? MCC_PORT_SKIFF[1] : MCC_PORT_BOATS[$boat['type']][2]);
            if ($boat === null && !wallet_take($userid, 'money', port_price($u['level'], MCC_PORT_SKIFF[0]))) {
                return 'You would have to hire a skiff, and that is ' . money_formatter(port_price($u['level'], MCC_PORT_SKIFF[0])) . '.';
            }
        }
        if (!port_count($userid, 'jobs', 1, MCC_PORT_JOBS_DAY)) {
            return 'Three jobs in one day is as much as any harbour will put up with.';
        }
        [$bar, $cost] = port_job_cost($kind, $u);
        if (!bar_spend($userid, $bar, $cost)) {
            return "That takes {$cost} {$bar}.";
        }
        if ($mate > 0) {
            $free = array_column(port_mates($userid), null, 'id');
            if (!isset($free[$mate])) {
                return 'They cannot come tonight.';
            }
            $ctx['mate'] = $free[$mate];
            $db->exec('UPDATE `v4_outfit` SET `day_hours` = ?, `day` = ? WHERE `id` = ?', [outfit_worked($free[$mate], time()) + 2, date('Y-m-d'), $mate]);
        }
        $edge = array_sum(array_column(port_edge($kind, $userid, $city, $me, $ctx), 1));
        port_habit_add($userid, $me, ['lift' => 'in', 'run' => 'lane', 'dive' => 'dive'][$kind] . $by);
        $scenes = [];
        foreach (MCC_PORT_STAGES[$kind] as $stage) {
            $fits = array_keys(array_filter(port_scenes(), fn (array $s): bool => $s['set'] === $stage && (!isset($s['by']) || in_array($stage === 'out' ? $way : $by, $s['by'], true))));
            $scenes[] = $stage === '*' ? '*' : $fits[random_int(0, count($fits) - 1)];
        }
        $db->run("INSERT INTO `v4_port_jobs` (`userid`, `kind`, `ref`, `city`, `loads`, `room`, `edge`, `mate`, `cargo`, `scenes`, `log`, `touched`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, '[]', ?)
            ON DUPLICATE KEY UPDATE `serial` = `serial` + 1, `state` = 'on', `step` = 0, `noise` = 0, `kind` = VALUES(`kind`), `ref` = VALUES(`ref`), `city` = VALUES(`city`), `loads` = VALUES(`loads`), `room` = VALUES(`room`), `edge` = VALUES(`edge`),
            `mate` = VALUES(`mate`), `cargo` = VALUES(`cargo`), `scenes` = VALUES(`scenes`), `log` = '[]', `touched` = VALUES(`touched`)",
            [$userid, $kind, $ref, $city, $kind === 'run' ? $loads : 0, $room, max(-30, min(30, $edge)), $mate, json_encode($cargo), json_encode($scenes), time()]);
        return ['kind' => $kind];
    });
}

function port_job_cost(string $kind, array $u): array
{
    return $kind === 'dive' ? ['energy', max(1, (int)ceil((int)$u['maxenergy'] * MCC_PORT_JOB_ENERGY / 100))] : ['brave', max(1, (int)ceil((int)$u['maxbrave'] * MCC_PORT_JOB_BRAVE / 100))];
}

/** What a choice comes to: ['chance', 'cost', 'why' => the reason it is shut, or '']. $me is streets_player(). */
function port_odds(array $job, array $way, array $me, bool $boat): array
{
    $stage = MCC_PORT_STAGES[$job['kind']][$job['step']] ?? '';
    $n = $way['odds'] + $job['edge'] + ($way['stat'] === '' ? 0 : streets_skill((float)$me[$way['stat']], (int)$me['level'])) - MCC_PORT_METER_DRAG * $job['noise']
        - (in_array($stage, ['out', 'up'], true) ? MCC_PORT_LOAD_DRAG * $job['loads'] : 0);
    $cost = $way['cost'] > 0 ? port_price((int)$me['level'], $way['cost']) : 0;
    $why = match (true) {
        ($way['need'][0] ?? '') === 'mate' && $job['mate'] === 0 => 'You came alone',
        ($way['need'][0] ?? '') === 'boat' && !$boat => 'No boat',
        $cost > (int)$me['money'] => 'You are short',
        default => '',
    };
    return ['chance' => max(8, min(95, $n)), 'cost' => $cost, 'why' => $why];
}

/** The words after the third bar: "drop:1 hull:8" as an array. */
function port_tags(string $f): array
{
    preg_match_all('/(\w+):(\d+)/', $f, $m);
    return array_map('intval', array_combine($m[1], $m[2]));
}

/**
 * Make a choice. $serial and $step are the ones the page was showing, so nothing is chosen twice. $key is a way in the
 * scene; with your hands in it, '1' or '2' loads or 'go'; and at any time 'leave'. Null, or why nothing happened.
 */
function port_choose(int $userid, int $serial, int $step, string $key): ?string
{
    global $db;
    $end = null;
    $why = $db->transaction(function () use ($db, $userid, $serial, $step, $key, &$end): ?string {
        $me = streets_player($userid, true);
        $j = port_job($userid, true);
        if ($j === null || $j['state'] !== 'on' || $j['serial'] !== $serial || count($j['log']) !== $step) {
            return 'That moment has gone.';
        }
        if ($j['touched'] <= time() - MCC_PORT_JOB_LIFE) {
            $end = port_finish($userid, $j, $me, 'left', true);
            return null;
        }
        $stages = MCC_PORT_STAGES[$j['kind']];
        if ($key === 'leave') {
            $end = port_finish($userid, $j, $me, 'left');
            return null;
        }
        if ($stages[$j['step']] === '*') {
            if ($key === 'go') {
                if ($j['loads'] === 0) {
                    return 'With nothing? Then walk away, and call it a walk.';
                }
                $j['step']++;
                $j['log'][] = ['*', 'go', 1, 0, $j['noise'], $j['loads']];
            } else {
                $n = (int)$key;
                if (!isset(MCC_PORT_TAKE[$n]) || $j['loads'] + $n > $j['room']) {
                    return 'You cannot carry any more.';
                }
                if ($j['kind'] === 'lift' && (int)$db->value('SELECT `c`.`leaves` FROM `v4_port_boxes` AS `b` INNER JOIN `v4_port_calls` AS `c` ON `c`.`id` = `b`.`call_id` WHERE `b`.`id` = ?', [$j['ref']], 0) <= time()) {
                    return 'The deck is moving. She has cast off, and you are going, now, with what you have.';
                }
                if (!port_take_loads($j['kind'] === 'dive' ? 'wreck' : 'box', $j['ref'], $n)) {
                    return $n > 1 ? 'There is not that much left in here.' : 'You reach in, and touch the back of it. Somebody has been here before you.';
                }
                $chance = max(8, min(95, MCC_PORT_TAKE[$n][0] + intdiv($j['edge'], 2)));
                $ok = random_int(1, 100) <= $chance;
                $j['loads'] += $n;
                $j['noise'] += $ok ? 0 : MCC_PORT_TAKE[$n][1];
                $j['log'][] = ['*', $key, $ok ? 1 : 0, $chance, $j['noise'], $j['loads']];
            }
        } else {
            $way = port_scenes()[$j['scenes'][$j['step']]]['ways'][$key] ?? null;
            if ($way === null) {
                return 'There is no such way.';
            }
            $boat = port_boat($userid, true);
            $odds = port_odds($j, $way, $me, $boat !== null);
            if ($odds['why'] !== '' || ($odds['cost'] > 0 && !wallet_take($userid, 'money', $odds['cost']))) {
                return ($odds['why'] ?: 'You are short') . '.';
            }
            $ok = random_int(1, 100) <= $odds['chance'];
            [$won, $lost] = array_map('intval', explode(' ', $way['f2']));
            $j['noise'] = max(0, $j['noise'] + ($ok ? $won : $lost));
            $tags = $ok ? [] : port_tags($way['f3']);
            if (isset($tags['drop'])) {
                $j['loads'] = max(0, $j['loads'] - $tags['drop']);
            }
            if (isset($tags['hull'])) {
                $db->exec('UPDATE `v4_port_boats` SET `hull` = GREATEST(10, CAST(`hull` AS SIGNED) - ?) WHERE `userid` = ?', [$tags['hull'], $userid]);
            }
            $j['log'][] = [$j['scenes'][$j['step']], $key, $ok ? 1 : 0, $odds['chance'], $j['noise'], $j['loads']];
            $j['step']++;
        }
        $j['noise'] = min(MCC_PORT_METER, $j['noise']);
        $db->exec('UPDATE `v4_port_jobs` SET `step` = ?, `noise` = ?, `loads` = ?, `log` = ?, `touched` = ? WHERE `userid` = ?', [$j['step'], $j['noise'], $j['loads'], json_encode($j['log']), time(), $userid]);
        if ($j['noise'] >= MCC_PORT_METER) {
            $end = port_finish($userid, $j, $me, 'caught');
        } elseif ($j['step'] >= count($stages)) {
            $end = port_finish($userid, $j, $me, $j['loads'] > 0 ? 'away' : 'left');
        }
        return null;
    });
    if ($end !== null && isset(MCC_PORT_HEAT[$end['kind']]) && $end['state'] !== 'left') {       // outside the lock: this can start a chase
        if ($end['state'] === 'away') {
            progress_add($userid, 'crimes');
        }
        heat_add($userid, MCC_PORT_HEAT[$end['kind']][$end['state'] === 'away' ? 0 : 1], ['lift' => ['took something off a ship', 'were found inside a container'], 'run' => ['ran a boat past the patrol', 'were stopped by the patrol boat']][$end['kind']][$end['state'] === 'away' ? 0 : 1]);
    }
    return $why;
}

/** The end of a job, once: the caller holds the player and the job, and it is still 'on'. What came of it is the last line of the log. */
function port_finish(int $userid, array $j, array $me, string $state, bool $late = false): array
{
    global $db;
    $r = ['money' => 0, 'worth' => 0, 'exp' => 0, 'jail' => 0, 'hospital' => 0, 'loads' => $j['loads'], 'what' => '', 'mate' => '', 'late' => $late];
    $level = (int)$me['level'];
    $city = $j['city'];
    $boat = port_boat($userid, true);
    $box = $j['kind'] === 'lift' ? $db->row('SELECT `b`.*, `c`.`ship` FROM `v4_port_boxes` AS `b` INNER JOIN `v4_port_calls` AS `c` ON `c`.`id` = `b`.`call_id` WHERE `b`.`id` = ?', [$j['ref']]) : null;
    $r['what'] = (string)($j['kind'] === 'dive' ? $db->value('SELECT `what` FROM `v4_port_wrecks` WHERE `id` = ?', [$j['ref']], '') : ($box['what'] ?? ''));
    $opened = false;
    foreach ($j['log'] as $l) {
        $opened = $opened || $l[0] === '*';
    }
    if ($j['kind'] === 'lift' && $box !== null) {
        port_wake((int)$box['ship'], $city, $state === 'left' && !$opened ? 0.2 : ($state === 'caught' ? 1.8 : 1.0));
        if ($opened) {
            port_learn($userid, [$j['ref']], MCC_PORT_KNOW['truth']);
        }
        if ($opened && $state !== 'left' && $box['kind'] === 'contra') {
            port_grudge($userid, (int)$box['crew'], $state === 'away' ? -2 : -1);
        }
    }
    if ($state === 'away') {
        $r['exp'] = (int)bonus_apply(max(2, (int)round(streets_unit($level) * (0.35 + 0.05 * $j['loads']))), $userid, 'exp_gain');
        $db->exec('UPDATE `users` SET `exp` = `exp` + ? WHERE `userid` = ?', [$r['exp'], $userid]);
        if ($j['kind'] === 'run') {
            $all = max(1, array_sum(array_column($j['cargo'], 1)));
            $r['money'] = intdiv((int)array_sum(array_column($j['cargo'], 2)) * $j['loads'], $all);       // some of it may have gone over the side
            wallet_give($userid, 'money', $r['money']);
            port_earned($userid, $r['money']);
            $db->exec('UPDATE `v4_port_me` SET `runs` = `runs` + 1 WHERE `userid` = ?', [$userid]);
            if ($j['loads'] >= 8) {
                wire_post('crime', $userid, "ran the {$boat['name']} into " . port_name($j['ref']) . ' under the nose of the patrol', $city);
            }
        } else {
            $kept = min($j['loads'], max(0, MCC_PORT_SHED - (int)$db->value('SELECT COALESCE(SUM(`loads`), 0) FROM `v4_port_shed` WHERE `userid` = ? AND `city` = ?', [$userid, $city])));
            $r['worth'] = port_shed_add($userid, $city, $r['what'], $kept);
            $db->exec('UPDATE `v4_port_me` SET `lifted` = `lifted` + ? WHERE `userid` = ?', [$j['loads'], $userid]);
            if ($j['kind'] === 'lift') {
                port_talk($city, 0, 0, "Somebody took {$j['loads']} " . ($j['loads'] === 1 ? 'load' : 'loads') . " out of number {$box['slot']} on the " . MCC_PORT_SHIPS[(int)$box['ship']][0] . ', and nobody saw a thing.');
            } else {
                port_talk($city, $userid, 0, "brought {$j['loads']} " . ($j['loads'] === 1 ? 'load' : 'loads') . ' up off the bottom');
            }
        }
    } elseif ($state === 'left' && $j['loads'] > 0) {
        if ($j['kind'] === 'run') {                        // turned back: what is left of it goes home
            foreach ($j['cargo'] as [$what, $n, $worth]) {
                $n2 = min($n, $j['loads']);
                $j['loads'] -= $n2;
                if ($n2 > 0) {
                    $db->run('INSERT INTO `v4_port_shed` (`userid`, `city`, `what`, `loads`, `worth`) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE `loads` = `loads` + VALUES(`loads`), `worth` = `worth` + VALUES(`worth`)', [$userid, $city, $what, $n2, intdiv($worth * $n2, $n)]);
                }
            }
        } elseif ($j['kind'] === 'dive') {
            $db->exec('UPDATE `v4_port_wrecks` SET `loads` = `loads` + ? WHERE `id` = ?', [$j['loads'], $j['ref']]);
        } else {
            $db->exec("UPDATE `v4_port_boxes` SET `loads` = LEAST(?, `loads` + ?) WHERE `id` = ? AND `state` = 'aboard'", [MCC_PORT_LOADS, $j['loads'], $j['ref']]);
        }
    } elseif ($state === 'caught') {
        $db->exec('UPDATE `v4_port_me` SET `caught` = `caught` + 1, `customs` = GREATEST(-10, `customs` - ?) WHERE `userid` = ?', [$j['kind'] === 'dive' ? 0 : 1, $userid]);
        if ($j['kind'] === 'dive') {
            $r['hospital'] = max(1, (int)bonus_apply(MCC_PORT_WARD, $userid, 'hospital_time'));
            $db->exec("UPDATE `users` SET `hospital` = GREATEST(`hospital`, ?), `hospreason` = 'Fished out of the harbour, blue' WHERE `userid` = ?", [$r['hospital'], $userid]);
        } else {
            $r['jail'] = max(1, (int)bonus_apply(random_int(...MCC_PORT_JAIL), $userid, 'jail_time'));
            $db->exec('UPDATE `users` SET `jail` = GREATEST(`jail`, ?), `jail_reason` = ? WHERE `userid` = ?', [$r['jail'], $j['kind'] === 'lift' ? 'Found inside a container that was not theirs' : 'Stopped by the patrol boat', $userid]);
        }
        if ($j['kind'] === 'run' && $boat !== null) {
            port_talk($city, 0, 0, "The patrol boat brought the {$boat['name']} in on a rope.");
        }
    }
    if ($boat !== null && ($j['kind'] === 'run' || ($j['kind'] === 'dive' && $state !== 'left'))) {
        $db->exec('UPDATE `v4_port_boats` SET `trips` = `trips` + 1, `hull` = GREATEST(10, CAST(`hull` AS SIGNED) - ?) WHERE `userid` = ?', [random_int(2, 5) + ($state === 'caught' ? 12 : 0), $userid]);
    }
    if ($j['mate'] > 0 && $state !== 'left') {
        $m = $db->row('SELECT * FROM `v4_outfit` WHERE `id` = ? AND `userid` = ? FOR UPDATE', [$j['mate'], $userid]);
        if ($m !== null) {
            $r['mate'] = $m['name'];
            if ($state === 'caught' && $j['kind'] !== 'dive') {
                $db->exec('UPDATE `v4_outfit` SET `cells_until` = ?, `right_hand` = 0, `loyalty` = ? WHERE `id` = ?', [time() + MCC_OUTFIT_CELLS[0] * 3600, outfit_loyalty($m, MCC_OUTFIT_LOYALTY['cells']), $m['id']]);
            } elseif ($state === 'away') {
                $db->exec('UPDATE `v4_outfit` SET `xp` = `xp` + ?, `loyalty` = ? WHERE `id` = ?', [(int)$m['level'] < MCC_OUTFIT_MAX ? 2 : 0, outfit_loyalty($m, 1), $m['id']]);
            }
        }
    }
    $j['log'][] = ['end', $state, $r];
    $db->exec('UPDATE `v4_port_jobs` SET `state` = ?, `log` = ?, `touched` = ? WHERE `userid` = ?', [$state, json_encode($j['log']), time(), $userid]);
    return ['kind' => $j['kind'], 'state' => $state] + $r;
}

/** Jobs nobody came back to: the player dropped everything and went home. */
function port_stale(int $now): void
{
    global $db;
    foreach ($db->all("SELECT `userid` FROM `v4_port_jobs` WHERE `state` = 'on' AND `touched` <= ? LIMIT 20", [$now - MCC_PORT_JOB_LIFE]) as $r) {
        $db->transaction(function () use ($r): void {
            $id = (int)$r['userid'];
            $me = streets_player($id, true);
            $j = port_job($id, true);
            if ($j !== null && $j['state'] === 'on' && $j['touched'] <= time() - MCC_PORT_JOB_LIFE) {
                port_finish($id, $j, $me, 'left', true);
            }
        });
    }
}

/** Wrecks that can be dived for off a harbour. */
function port_wrecks(int $city): array
{
    global $db;
    return $db->all('SELECT * FROM `v4_port_wrecks` WHERE `city` = ? AND `until` > ? AND `loads` > 0 ORDER BY `until`', [$city, time()]);
}
