<?php
declare(strict_types=1);

/**
 * LMCodes: housebreaking, the night itself, as a sum with no database behind it. Prowl.php keeps what these functions return and holds the row
 * while they work; tools/dev/prowl_sim.php plays it by the thousand.
 *
 * NOTHING IN HERE IS A ROLL OF THE DICE. Every button says how many minutes it takes and how much noise it makes, and that is what it takes and
 * makes. What a player cannot see, they could have found out: who is in, how they sleep, which stair creaks, when the constable goes by.
 *
 * NOISE runs from 0 to 100 and dies down by one a minute. Everybody asleep has a number at which they wake, and the same sound counts double in the room
 * they are asleep in. Whoever wakes goes to the room the last noise came from, looks for MCC_PROWL_LOOK minutes, and goes back to bed, sleeping lighter.
 * So a burglar who has moved on and keeps still is not found. The second time anybody is woken they send for the constable.
 *
 * PEOPLE keep to their week while it goes on: a key in the front door at twenty to eleven is the same twenty to eleven as in the notebook.
 *
 * The scene ($x):  stage: step (outside), in, met (somebody is looking at you), law (the police are in the road), and 'end' once it is over
 *   at the moment it began, m minutes since, in the minute they went to the door, room, noise, bag [[room, n, thing, weight], ...], cap what the bag holds, loot by room [[thing, how, state], ...] with state 0 not
 *   found, 1 found, 2 in the bag, people, dog, police the minute they come (or null), log [[tone, words], ...]
 */
const MCC_PROWL_BAG = 8;
const MCC_PROWL_TOOLS = [                  // name, what it does
    'picks' => ['A roll of picks', 'Any lock, quietly. It takes a few minutes. Desks and boxes too.'],
    'cutter' => ['Glass cutter and putty', 'A pane at the back, with hardly a sound, whatever the lock is like.'],
    'jemmy' => ['A jemmy', 'Anything at all, in a minute, and they will know that you did it.'],
    'soles' => ['Rubber soles', 'You walk like a rumour. The stairs still have their say, but a quiet one.'],
    'sausage' => ['A pound of sausages', 'For the dog. There may not be a dog. Then they are breakfast.'],
    'lantern' => ['A dark lantern', 'You search in half the time.'],
    'sack' => ['A second sack', 'Half as much again to carry.'],
];
const MCC_PROWL_LOOK = 4;                  // minutes somebody spends looking about
const MCC_PROWL_CALL = 9;                  // minutes the police take, once they are sent for
const MCC_PROWL_LONG = 240;                // minutes in one house, before somebody wonders, and the most that anybody waits outside one
const MCC_PROWL_CURTAIN = 14;              // and from when a neighbour sees a door being tried
const MCC_PROWL_RUN = [12, 8, 6, 4];       // what you can carry and still outrun somebody, by how fast they are
const MCC_PROWL_STAIR = 13;                // the stair that creaks, for somebody who has not been told which

function prowl_plan(array $x): array
{
    return MCC_PROWL_PLANS[prowl_book()[$x['kind']]['plan']];
}

/** The first room in from the street. */
function prowl_front(array $x): string
{
    return (string)array_key_first(prowl_plan($x)['rooms']);
}

function prowl_say(array &$x, string $tone, string $text): void
{
    $x['log'][] = [$tone, ucfirst_after($text)];
    $x['log'] = array_slice($x['log'], -16);
}

/** One of several ways to say it, by where the night has got to. */
function prowl_one(array $x, array $of): string
{
    return $of[($x['m'] + $x['step'] + $x['door']) % count($of)];
}

/**
 * Begin a night outside a door. $h is a household from prowl_home(); $with:
 *   tools two of MCC_PROWL_TOOLS, locks [front, back], gone ["room|n", ...] taken before, know a list of what the notebook has (sleep, bluff, stair, loot, weak, locks, in, dog),
 *   nosy whether somebody is at the window over the road, beside the neighbours who are up by daylight, beat minutes past the hour, sky a key of the weather, wary how jumpy the street is
 */
function prowl_begin(array $h, int $at, array $with): array
{
    $know = $with['know'];
    $x = ['city' => $h['city'], 'door' => $h['door'], 'stay' => $h['stay'], 'kind' => $h['kind'], 'stage' => 'step', 'at' => $at, 'm' => 0, 'room' => '', 'way' => '', 'in' => 0, 'noise' => 0, 'tools' => $with['tools'], 'locks' => $with['locks'], 'know' => $know, 'cap' => MCC_PROWL_BAG + (in_array('sack', $with['tools'], true) ? 4 : 0),
        'bag' => [], 'loot' => [], 'done' => [], 'been' => [], 'people' => [], 'dog' => null, 'police' => null, 'why' => '', 'woken' => 0, 'still' => false, 'said' => false, 'round' => false, 'nosy' => $with['nosy'], 'beside' => $with['beside'], 'beat' => $with['beat'], 'sky' => $with['sky'], 'wary' => $with['wary'],
        'by' => -1, 'hurt' => 0, 'step' => 0, 'last' => 0, 'log' => []];
    $deaf = in_array($x['sky'], ['rain', 'storm'], true) ? 6 : 0;                       // rain on the roof covers a good deal
    foreach ($h['people'] as $i => $p) {
        [$s, $room] = prowl_where($h, $i, $at);
        $x['people'][] = ['n' => $p['name'], 'wake' => $p['wake'] + $deaf - 3 * $x['wary'], 'legs' => $p['legs'], 'grip' => $p['grip'], 's' => $s, 'room' => $room, 'bed' => $p['bed'], 'sit' => $h['event'] === 'ill' && $h['who'] === $i ? $p['bed'] : $p['sit'],
            'mv' => null, 'kn' => in_array('in', $know, true), 'chg' => []];
    }
    foreach (prowl_changes($h, $at, $at + (2 * MCC_PROWL_LONG + 60) * 60) as [$t, $i, , $to]) {
        $x['people'][$i]['chg'][] = [intdiv($t - $at, 60), $to];
    }
    if (isset($with['dog'])) {
        $x['dog'] = $with['dog'] + ['s' => 'z'];
        if ($h['event'] === 'away') {
            $x['dog'] = null;
        }
    }
    foreach ($h['event'] === 'let' ? [] : $h['loot'] as $room => $things) {
        foreach ($things as $n => $t) {
            $x['loot'][$room][$n] = [$t['id'], $t['how'], in_array("{$room}|{$n}", $with['gone'], true) ? 3 : 0];
        }
    }
    if (in_array('loot', $know, true)) {
        foreach (prowl_best($x, 3) as [$room, $n]) {
            $x['loot'][$room][$n][2] = 1;
        }
    }
    return $x;
}

/** Where the most valuable things still in the house are: [[room, n], ...]. */
function prowl_best(array $x, int $many): array
{
    $all = [];
    foreach ($x['loot'] as $room => $things) {
        foreach ($things as $n => [$id, , $s]) {
            if ($s < 2) {
                $all[] = [$room, $n, prowl_thing($id, $x['kind'])['v']];
            }
        }
    }
    usort($all, fn (array $a, array $b): int => $b[2] <=> $a[2] ?: strcmp($a[0] . $a[1], $b[0] . $b[1]));
    return array_map(fn (array $a): array => [$a[0], $a[1]], array_slice($all, 0, $many));
}

// ---------------------------------------------------------------- what a thing costs. The page prints these, and the night uses them

/** A way in, as [minutes, noise, how, the room it comes to]. $way is front, back or weak. */
function prowl_cost_in(array $x, string $way): array
{
    $plan = prowl_plan($x);
    $weak = prowl_book()[$x['kind']]['weak'];
    if ($way === 'weak') {
        return [$weak['kind'] === 'coal' ? 3 : 1, ['key' => 1, 'latch' => 2, 'sash' => 4, 'coal' => 8][$weak['kind']], ['key' => 'with their own key', 'latch' => 'by the latch', 'sash' => 'through the window', 'coal' => 'down the coal hole'][$weak['kind']], $weak['room']];
    }
    $g = $x['locks'][$way === 'front' ? 0 : 1];
    $room = $way === 'front' ? prowl_front($x) : $plan['exit'];
    return match (true) {
        in_array('picks', $x['tools'], true) => [1 + 2 * $g, 1 + 2 * $g, 'with the picks', $room],
        $way === 'back' && in_array('cutter', $x['tools'], true) => [5, 3, 'through a pane', $room],
        in_array('jemmy', $x['tools'], true) => [1, 10 + 6 * $g, 'with the jemmy', $room],
        default => [2, 20 + 8 * $g, 'with your shoulder', $room],
    };
}

/** To the next room: [minutes, noise]. */
function prowl_cost_go(array $x, string $to): array
{
    $rooms = prowl_plan($x)['rooms'];
    $soft = in_array('soles', $x['tools'], true);
    $up = $rooms[$x['room']][1] !== $rooms[$to][1];
    return $up ? [2, ($soft ? 2 : 4) + (in_array('stair', $x['know'], true) || $rooms[$to][1] === 2 || $rooms[$x['room']][1] === 2 ? 0 : ($soft ? 6 : MCC_PROWL_STAIR))] : [1, $soft ? 1 : 3];
}

/** To search a room: [minutes, noise]. */
function prowl_cost_look(array $x, bool $slow): array
{
    $lamp = in_array('lantern', $x['tools'], true);
    return $slow ? [$lamp ? 3 : 7, 3] : [$lamp ? 1 : 3, 12];
}

/** To take the $n th thing in this room: [minutes, noise, how, if it is locked away]. */
function prowl_cost_take(array $x, int $n): array
{
    [$id, $how] = $x['loot'][$x['room']][$n];
    $noise = prowl_thing($id, $x['kind'])['n'];
    if ($how !== '^') {
        return [1, $noise, ''];
    }
    return in_array('picks', $x['tools'], true) ? [3, 3 + $noise, 'pick the lock'] : (in_array('jemmy', $x['tools'], true) ? [1, 20 + $noise, 'force it'] : [6, 11 + $noise, 'work at it with a bread knife']);
}

function prowl_weight(array $x): int
{
    return array_sum(array_column($x['bag'], 3));
}

/** How loud a sound is in here: twice as loud where somebody is asleep. */
function prowl_loud(array $x, int $noise): int
{
    foreach ($x['people'] as $p) {
        if ($p['s'] === 'z' && $p['room'] === $x['room'] && $x['room'] !== '') {
            return $noise * 2;
        }
    }
    return $noise;
}

/** Somebody up and about in a room, or null. That can always be seen, as a light under the door. */
function prowl_lit(array $x, string $room): ?int
{
    foreach ($x['people'] as $i => $p) {
        if ($p['s'] === 'h' && $p['mv'] === null && $p['room'] === $room) {
            return $i;
        }
    }
    return null;
}

/** Whether there is a way out of the room they are in, and what it is called: front, back, side, drop (from an upstairs window) or ''. */
function prowl_out(array $x): string
{
    $plan = prowl_plan($x);
    $room = $x['room'];
    return match (true) {
        $room === prowl_front($x) => 'front', $room === $plan['exit'] => 'back', $room === '' => '',
        $room === prowl_book()[$x['kind']]['weak']['room'] && ($x['way'] === 'weak' || in_array('weak', $x['know'], true)) => 'side',
        $plan['rooms'][$room][1] === 1 && $room !== 'landing' => 'drop', default => ''
    };
}

/** Minutes until the constable can see the front door, 0 while he can. */
function prowl_copper(array $x): int
{
    $m = ((int)date('i', $x['at']) + $x['m']) % 60;
    $next = 60;
    foreach ($x['beat'] as $b) {
        $to = ($b - $m + 60) % 60;
        if ($to > 57 || $to === 0) {
            return 0;                                                        // he is in sight for three minutes
        }
        $next = min($next, $to);
    }
    return $next;
}

// ---------------------------------------------------------------- time, and noise

/** The way from one room to another, both ends included. */
function prowl_path(array $x, string $from, string $to): array
{
    $rooms = prowl_plan($x)['rooms'];
    $came = [$from => ''];
    $todo = [$from];
    while ($todo && !isset($came[$to])) {
        $r = array_shift($todo);
        foreach ($rooms[$r][3] as $n) {
            if (!isset($came[$n])) {
                $came[$n] = $r;
                $todo[] = $n;
            }
        }
    }
    $path = [$to];
    while (($came[$path[0]] ?? '') !== '') {
        array_unshift($path, $came[$path[0]]);
    }
    return $path;
}

/** A sound of this size, made in the room they are in. $from: who made it, if it was not them. */
function prowl_noise(array &$x, int $noise): void
{
    if ($noise <= 0 || isset($x['end'])) {
        return;
    }
    $x['noise'] = min(100, $x['noise'] + prowl_loud($x, $noise));
    if ($x['dog'] !== null && $x['dog']['s'] === 'z' && $x['noise'] >= $x['dog']['wake']) {
        prowl_bark($x);
    }
    foreach (array_keys($x['people']) as $i) {
        $p = $x['people'][$i];
        if ($p['mv'] === null && (($p['s'] === 'z' && $x['noise'] >= $p['wake']) || ($p['s'] === 'h' && $x['noise'] >= 25))) {
            prowl_rouse($x, $i);
        }
    }
}

function prowl_bark(array &$x): void
{
    $x['dog']['s'] = 'up';
    prowl_say($x, 'lose', prowl_one($x, ["{$x['dog']['name']} has an opinion, and gives it.", "{$x['dog']['name']} barks. It is a bark with a good deal of house behind it.", "There is a scrabble of claws, and {$x['dog']['name']} says what everybody will be saying."]));
    $x['noise'] = min(100, $x['noise'] + 18);
}

function prowl_rouse(array &$x, int $i): void
{
    $p = &$x['people'][$i];
    $p['kn'] = true;
    $asleep = $p['s'] === 'z';
    foreach ($x['people'] as $k => $o) {
        if ($k !== $i && $o['mv'] !== null && $o['mv']['why'] === 'look') {                // one goes and the other sits up and listens
            if ($asleep) {
                $p['s'] = 'h';
                prowl_say($x, 'lose', "{$p['n']} is awake as well.");
            }
            return;
        }
    }
    $path = prowl_path($x, $p['room'], $x['room'] === '' ? prowl_front($x) : $x['room']);
    $p['mv'] = ['path' => $path, 'from' => $x['m'] + ($asleep ? 3 : 1), 'why' => 'look', 'was' => $p['s'], 'home' => $p['room']];
    $p['s'] = 'h';
    $x['woken']++;
    $where = strtolower(prowl_plan($x)['rooms'][end($path)][0]);
    prowl_say($x, 'lose', prowl_one($x, $asleep ? ["A bed creaks, and it is not the bed's idea. {$p['n']} is up, and coming to look in {$where}.", "\"Who's there?\" It is {$p['n']}, feeling for slippers. {$where} is where they will look.", "A match is struck somewhere. {$p['n']} is coming to see about the noise in {$where}."]
        : ["{$p['n']} stops, and listens, and gets up to look in {$where}.", "A chair goes back. {$p['n']} is coming to look in {$where}."]));
    if ($x['woken'] === 2 && $x['police'] === null) {
        $x['police'] = $x['m'] + MCC_PROWL_CALL;
        $x['why'] = 'sent';
        prowl_say($x, 'lose', 'And that is twice. Somebody has a window up and is shouting for the constable. ' . MCC_PROWL_CALL . ' minutes, if he runs.');
    }
}

/** Somebody has come face to face with them. */
function prowl_met(array &$x, int $i): void
{
    $x['stage'] = 'met';
    $x['by'] = $i;
    $x['people'][$i]['kn'] = true;
}

/** Let time go by, a minute at a time, with everybody in the house doing what they do. */
function prowl_wait(array &$x, int $minutes): void
{
    for ($n = 0; $n < $minutes && !isset($x['end']) && in_array($x['stage'], ['in', 'step'], true); $n++) {
        $x['m']++;
        if ($x['dog'] === null || $x['dog']['s'] !== 'up' || $x['room'] === '') {
            $x['noise'] = max(0, $x['noise'] - 1);
        }
        foreach (array_keys($x['people']) as $i) {
            prowl_person($x, $i);
            if ($x['stage'] === 'met') {
                return;
            }
        }
        if ($x['stage'] === 'in' && $x['police'] === null && $x['m'] - $x['in'] >= MCC_PROWL_LONG) {
            [$x['police'], $x['why']] = [$x['m'] + MCC_PROWL_CALL, 'late'];
            prowl_say($x, 'lose', 'You have been in here so long that the house has got used to you. The street has not.');
        }
        if ($x['police'] !== null && $x['m'] >= $x['police'] && $x['stage'] === 'in') {
            $x['stage'] = 'law';
            return;
        }
    }
}

/** One minute of one person. */
function prowl_person(array &$x, int $i): void
{
    $p = &$x['people'][$i];
    while ($p['chg'] && $p['chg'][0][0] <= $x['m']) {
        [, $to] = array_shift($p['chg']);
        if ($p['mv'] !== null && $p['mv']['why'] === 'look') {
            $p['mv']['was'] = $to === '.' ? 'h' : $to;                       // they are busy; they will do it when they have looked
            continue;
        }
        $in = $x['stage'] === 'in';
        if ($to === '.') {
            $p['kn'] = $p['kn'] || $in;
            $in && prowl_say($x, 'info', "The front door shuts. {$p['n']} has gone out.");
            [$p['s'], $p['room'], $p['mv']] = ['.', '', null];
        } elseif ($p['s'] === '.') {
            $p['kn'] = true;
            prowl_say($x, 'lose', $in ? "A key in the front door. {$p['n']} is home." : "{$p['n']} comes up the street, looks at nothing, and goes in.");
            $p['s'] = 'h';
            $p['room'] = prowl_front($x);
            $p['mv'] = ['path' => prowl_path($x, $p['room'], $to === 'z' ? $p['bed'] : $p['sit']), 'from' => $x['m'], 'why' => 'home', 'was' => $to, 'home' => ''];
        } elseif ($to === 'z' || $p['s'] === 'z') {
            $in && $p['kn'] && prowl_say($x, 'info', $to === 'z' ? "{$p['n']} goes to bed." : "{$p['n']} is getting up, as they do at this hour.");
            $p['mv'] = ['path' => prowl_path($x, $p['room'], $to === 'z' ? $p['bed'] : $p['sit']), 'from' => $x['m'] + ($to === 'z' ? 0 : 4), 'why' => 'home', 'was' => $to, 'home' => ''];
            $p['s'] = 'h';
        }
    }
    if ($p['mv'] !== null) {
        $mv = $p['mv'];
        $at = $x['m'] - $mv['from'];
        $end = count($mv['path']) - 1;
        $p['room'] = $mv['path'][max(0, min($at, $end))];
        if ($mv['why'] === 'home' && $at >= $end) {
            $p['s'] = $mv['was'];
            $p['mv'] = null;
        } elseif ($mv['why'] === 'look' && $at > $end + MCC_PROWL_LOOK) {
            $p['room'] = $mv['home'];
            $p['s'] = $mv['was'] === 'z' || $mv['was'] === 'h' ? $mv['was'] : 'h';
            $p['wake'] = max(12, $p['wake'] - 10);
            $p['mv'] = null;
            $x['noise'] = min($x['noise'], 8);
            foreach ($x['people'] as $k => $o) {
                if ($k !== $i && $o['s'] === 'h' && $o['mv'] === null && $o['room'] === $o['bed'] && $o['bed'] !== $o['sit']) {
                    $x['people'][$k]['s'] = 'z';                             // the one who sat up lies down
                }
            }
            $x['stage'] === 'in' && prowl_say($x, 'win', prowl_one($x, ["\"The cat,\" says {$p['n']}. There may not even be a cat. The house lies down again.", "{$p['n']} looks behind the door, and not behind the other door, and goes back.", "\"Nothing,\" says {$p['n']}, to somebody, or to the house. You have been called worse."]));
        }
    }
    $rising = $p['mv'] !== null && $x['m'] < $p['mv']['from'];               // still looking for the other slipper
    if ($x['stage'] === 'in' && $p['s'] === 'h' && !$rising && $p['room'] === $x['room']) {
        $passing = $x['still'] && $p['mv'] !== null && $p['room'] !== end($p['mv']['path']);
        if ($passing) {
            prowl_say($x, 'win', prowl_one($x, ["{$p['n']} goes by so close that the candle warms your ear.", "{$p['n']} walks past the coat stand. You are the coat stand."]));
        } else {
            prowl_met($x, $i);
        }
    }
}

// ---------------------------------------------------------------- the buttons. Each returns null, or why nothing happened

function prowl_act(array &$x, string $do, string $what): ?string
{
    if (isset($x['end'])) {
        return 'That night is over.';
    }
    $fn = ['step' => 'prowl_on_step', 'in' => 'prowl_inside', 'met' => 'prowl_face', 'law' => 'prowl_law'][$x['stage']];
    return $fn($x, $do, $what);
}

/** Outside: in by the front, the back or the way that only a neighbour would know; look round the back; wait; or go home. */
function prowl_on_step(array &$x, string $do, string $what): ?string
{
    if ($do === 'home') {
        prowl_say($x, 'info', 'You walk on, with your hands in your pockets, like somebody who was only ever walking.');
        $x['end'] = 'away';
        return null;
    }
    if ($do === 'wait' && $x['m'] < MCC_PROWL_LONG) {
        prowl_wait($x, 15);
        prowl_say($x, 'info', prowl_one($x, ['A quarter of an hour in a doorway. You read the same bill for liver salts eleven times.', 'Fifteen minutes. A cat sits down to watch you, and gives you up.', 'You wait. It is most of the job, and nobody ever sings about it.']));
        return null;
    }
    if ($do === 'round' && !$x['round']) {
        $x['round'] = true;
        prowl_wait($x, 3);
        prowl_say($x, 'info', 'Down the passage, past the bins, and over the wall. You can see the back of the house now.');
        return null;
    }
    if ($do !== 'enter' || !in_array($what, ['front', 'back', 'weak'], true) || ($what === 'weak' && !in_array('weak', $x['know'], true))) {
        return 'Not that way.';
    }
    [$min, $noise, $how, $room] = prowl_cost_in($x, $what);
    if (prowl_lit($x, $room) !== null) {
        return 'There is a light on in there, and somebody sitting in it.';
    }
    $key = $what === 'weak' && prowl_book()[$x['kind']]['weak']['kind'] === 'key';
    $front = $room === prowl_front($x);
    $seen = $front && !$key && prowl_copper($x) === 0 && $x['sky'] !== 'fog';
    $x['way'] = $what;
    $x['in'] = $x['m'];
    $x['room'] = $room;
    $x['been'][] = $room;
    prowl_wait($x, $min);
    if ($x['stage'] !== 'step') {
        return null;
    }
    $x['stage'] = 'in';
    if (!in_array('locks', $x['know'], true) && $what !== 'weak') {
        $x['know'][] = 'locks';
    }
    prowl_say($x, 'win', ucfirst($how) . ', and you are in. ' . prowl_one($x, ['It smells of soap and somebody else\'s dinner.', 'Every house has its own dark. This one ticks.', 'You stand on their mat, being quiet at it.', 'You shut it behind you as if you lived here.']));
    if ($seen) {
        [$x['police'], $x['why']] = [$x['m'] + 6, 'beat'];
        prowl_say($x, 'lose', 'Boots, on the pavement. They had been going by. They have stopped.');
    } elseif ($front && !$key && $x['nosy'] && $x['sky'] !== 'fog') {
        [$x['police'], $x['why']] = [$x['m'] + MCC_PROWL_CURTAIN, 'curtain'];
        prowl_say($x, 'lose', 'Across the road, a curtain moves back into its place.');
    } elseif (!$key && $x['beside']) {
        [$x['police'], $x['why']] = [$x['m'] + MCC_PROWL_CURTAIN, 'beside'];
        prowl_say($x, 'lose', 'Next door somebody has stopped beating a carpet, in the middle of a beat.');
    }
    prowl_company($x);
    prowl_noise($x, $noise);
    return null;
}

/** Who else is in the room they have just come into, asleep or on four legs. */
function prowl_company(array &$x): void
{
    foreach (array_keys($x['people']) as $i) {
        $p = $x['people'][$i];
        if ($p['s'] === 'z' && $p['room'] === $x['room']) {
            $x['people'][$i]['kn'] = true;
            prowl_say($x, 'info', prowl_one($x, ["There is a shape under the blankets. It is {$p['n']}, breathing like a slow saw.", "{$p['n']} is asleep, an arm's length away, with one hand open.", "You can see {$p['n']}'s nose over the counterpane. In here a pin would sound like a poker."]));
        }
    }
    if ($x['dog'] !== null && $x['dog']['room'] === $x['room'] && $x['dog']['s'] === 'z') {
        if (in_array('sausage', $x['tools'], true)) {
            $x['dog']['s'] = 'fed';
            prowl_say($x, 'win', "{$x['dog']['name']} gets up to do its duty, meets the sausages, and thinks again.");
        } elseif ($x['dog']['wake'] < 50) {
            prowl_bark($x);
            prowl_noise($x, 1);
        } else {
            prowl_say($x, 'info', "{$x['dog']['name']} is lying across the floor like a draught stopper, and is dreaming about you.");
        }
    }
}

function prowl_inside(array &$x, string $do, string $what): ?string
{
    $rooms = prowl_plan($x)['rooms'];
    $x['still'] = false;
    switch ($do) {
        case 'go':
            if (!in_array($what, $rooms[$x['room']][3], true)) {
                return 'There is no door to that from here.';
            }
            if (prowl_lit($x, $what) !== null) {
                return 'There is a light under that door, and somebody behind it.';
            }
            [$min, $noise] = prowl_cost_go($x, $what);
            $stair = $noise >= 6 && !in_array('stair', $x['know'], true) && $rooms[$x['room']][1] + $rooms[$what][1] === 1;
            prowl_noise($x, $noise);
            if ($stair) {
                $x['know'][] = 'stair';
                $x['stair'] = true;
                prowl_say($x, 'lose', prowl_one($x, ['The fourth stair says something. It has been waiting all day to say it. You will know it again.', 'One of the stairs groans like an uncle. You make a note of which.', 'There is always one, and it is always the one you put your weight on. The sixth. You will not forget it.']));
            }
            $x['room'] = $what;
            if (!in_array($what, $x['been'], true)) {
                $x['been'][] = $what;
            }
            foreach ($x['people'] as $i => $p) {                             // somebody already on their way through there
                if ($p['s'] === 'h' && $p['room'] === $what) {
                    prowl_met($x, $i);
                    return null;
                }
            }
            prowl_company($x);
            prowl_wait($x, $min);
            return null;
        case 'slow':
        case 'quick':
            $deep = $do === 'slow' ? 2 : 1;
            if (($x['done'][$x['room']] ?? 0) >= $deep) {
                return 'You have been through this room.';
            }
            [$min, $noise] = prowl_cost_look($x, $deep === 2);
            prowl_noise($x, $noise);
            $x['done'][$x['room']] = $deep;
            $found = [];
            foreach ($x['loot'][$x['room']] ?? [] as $n => [$id, $how, $s]) {
                if ($s === 0 && ($how !== '~' || $deep === 2)) {
                    $x['loot'][$x['room']][$n][2] = 1;
                    $found[] = lcfirst(prowl_thing($id, $x['kind'])['name']);
                }
            }
            prowl_say($x, $found ? 'win' : 'info', $found ? prowl_one($x, ['By feel, and by a match: ', 'Drawers, from the bottom up, so that you need not shut them. ', 'You go round the room the way a doctor goes round a chest. ']) . ucfirst(prowl_list($found)) . '.' : 'Nothing in here but the people who live here.');
            prowl_wait($x, $min);
            return null;
        case 'take':
            $n = ctype_digit($what) ? (int)$what : -1;
            if (($x['loot'][$x['room']][$n][2] ?? 0) !== 1) {
                return 'It is not there.';
            }
            [$id, $how] = $x['loot'][$x['room']][$n];
            $t = prowl_thing($id, $x['kind']);
            if (prowl_weight($x) + $t['w'] > $x['cap']) {
                return 'It will not go in. Something would have to come out.';
            }
            [$min, $noise, $open] = prowl_cost_take($x, $n);
            $x['loot'][$x['room']][$n][2] = 2;
            $x['bag'][] = [$x['room'], $n, $id, $t['w']];
            prowl_say($x, 'win', ($open !== '' ? "You {$open}. " : '') . $t['name'] . '. ' . $t['text']);
            prowl_noise($x, $noise);
            prowl_wait($x, $min);
            return null;
        case 'put':
            $n = ctype_digit($what) ? (int)$what : -1;
            if (!isset($x['bag'][$n])) {
                return 'It is not in the bag.';
            }
            [$room, $k, $id] = $x['bag'][$n];
            array_splice($x['bag'], $n, 1);
            $x['loot'][$room][$k][2] = 0;                                    // set down here, and nobody goes back for it
            $x['loot'][$room][$k][1] = '~';
            prowl_say($x, 'info', prowl_thing($id, $x['kind'])['name'] . ' stays. You set it down as if it had only been moved for dusting.');
            prowl_wait($x, 1);
            return null;
        case 'still':
            $x['still'] = true;
            prowl_say($x, 'info', prowl_one($x, ['You stand in the dark and are furniture.', 'Five minutes. You count them, and then you count the things that you can hear.', 'Behind the door, with your breath held, like a child who has broken something.']));
            prowl_wait($x, 5);
            $x['noise'] = $x['stage'] === 'in' ? max(0, $x['noise'] - 12) : $x['noise'];
            return null;
        case 'hear':
            prowl_wait($x, 2);
            if ($x['stage'] !== 'in') {
                return null;
            }
            $all = [];
            foreach ($x['people'] as $i => $p) {
                if ($p['s'] !== '.') {
                    $x['people'][$i]['kn'] = true;
                    $all[] = ($p['s'] === 'z' ? 'somebody asleep in ' : 'somebody awake in ') . strtolower($rooms[$p['room']][0]);
                }
            }
            $x['heard'] = true;
            prowl_say($x, 'info', $all ? 'You listen to the house until it forgets you are there. There is ' . prowl_list($all) . '.' : 'You listen. A tap. A clock. There is nobody in this house but you.');
            return null;
        case 'feed':
            if (!in_array('sausage', $x['tools'], true) || $x['dog'] === null || $x['dog']['s'] !== 'up') {
                return 'There is nobody to feed.';
            }
            $x['dog']['s'] = 'fed';
            prowl_say($x, 'win', "A pound of sausages goes across the floor. {$x['dog']['name']} was never here, and nor were you.");
            prowl_wait($x, 1);
            return null;
        case 'a':
        case 'b':
            $s = prowl_scene($x);
            if ($s === null) {
                return 'That moment has passed.';
            }
            $x['said'] = true;
            $w = $s['ways'][$do === 'a' ? 0 : 1];
            prowl_say($x, 'info', $w['text']);
            foreach ($w['does'] as $d) {
                match ($d[0]) {
                    'n' => prowl_noise($x, (int)substr($d, 1)), 't' => prowl_wait($x, (int)substr($d, 1)), 'q' => $x['noise'] = max(0, $x['noise'] - 12), 'k' => array_walk($x['people'], function (array &$p): void {
                        $p['wake'] += 12;
                    }), '+' => $x['bag'][] = ['', -1, substr($d, 1), prowl_thing(substr($d, 1))['w']], default => null
                };
            }
            return null;
        case 'leave':
            $out = prowl_out($x);
            if ($out === '') {
                return 'There is no way out of here.';
            }
            if ($out === 'drop') {
                $x['hurt'] = 12;
                prowl_say($x, 'lose', 'You hang by your hands, and let go, and the ground is a good deal closer to the window than your knees had been told.');
            } elseif ($out === 'front' && prowl_copper($x) === 0 && $x['bag'] && $x['sky'] !== 'fog') {
                $x['stage'] = 'law';
                $x['why'] = 'step';
                return null;
            } else {
                prowl_say($x, 'win', $x['bag'] ? prowl_one($x, ['You pull the door to behind you. The street is exactly as you left it.', 'Out, and over, and round the corner, and only then do you breathe like a person.', 'You go home the long way, with somebody else\'s evening on your back.']) : 'You leave with what you brought. The house will never know that it was looked at.');
            }
            $x['end'] = $x['bag'] ? 'clear' : 'empty';
            return null;
    }
    return 'That moment has passed.';
}

/** "a, b and c". */
function prowl_list(array $of): string
{
    $last = array_pop($of);
    return $of ? implode(', ', $of) . ' and ' . $last : (string)$last;
}

/** The thing that happens in this house, if it is this room and it has not happened yet. */
function prowl_scene(array $x): ?array
{
    $s = prowl_book()[$x['kind']]['scene'];
    if ($x['stage'] !== 'in' || $x['said'] || $s['room'] !== $x['room'] || $s['when'] === 'done') {
        return null;
    }
    foreach ($x['people'] as $p) {
        if ($p['mv'] !== null && $p['mv']['why'] === 'look') {
            return null;                                                     // there are other things to think about
        }
    }
    $fill = prowl_home($x['city'], $x['door'], $x['at']);
    $s['text'] = strtr($s['text'], ['{s}' => $fill['s'], '{n}' => (string)$fill['no']]);
    foreach ($s['ways'] as $i => $w) {
        $s['ways'][$i]['text'] = strtr($w['text'], ['{s}' => $fill['s']]);
    }
    return $s;
}

/** Face to face: say the right thing, if they know it; run with the bag; drop it and run; or out of the window. */
function prowl_face(array &$x, string $do, string $what): ?string
{
    $p = $x['people'][$x['by']];
    $drop = prowl_plan($x)['rooms'][$x['room']][1] === 1 && $x['room'] !== 'landing';
    if ($do === 'bluff' && in_array('bluff', $x['know'], true) && !isset($x['bluffed'])) {
        $x['bluffed'] = true;
        $x['stage'] = 'in';
        $x['noise'] = 0;
        $i = $x['by'];
        $x['people'][$i]['room'] = $x['people'][$i]['bed'];
        $x['people'][$i]['s'] = 'z';
        $x['people'][$i]['mv'] = null;
        $x['people'][$i]['wake'] += 8;
        prowl_say($x, 'win', prowl_home($x['city'], $x['door'], $x['at'])['bluff'][1]);
        $x['m']++;
        if ($x['people'][$i]['room'] === $x['room']) {                       // it is their bed that you are standing by. Go
            $rooms = prowl_plan($x)['rooms'][$x['room']][3];
            $x['room'] = $rooms[0];
            prowl_say($x, 'info', 'You back out of the door, as one does.');
        }
        return null;
    }
    if ($do === 'drop') {
        $x['bag'] = [];
        $x['end'] = 'seen';
        prowl_say($x, 'lose', prowl_one($x, ["You put the bag down, almost politely, and go. {$p['n']} has it before you have the door.", "The bag goes one way and you go the other. {$p['n']} looks at the bag, as people do.", 'Nothing in your hands and your heart in your mouth. You have run faster, but not lately.']));
        return null;
    }
    if ($do === 'window' && $drop) {
        $x['hurt'] = 18;
        $x['end'] = 'seen';
        prowl_say($x, 'lose', "Through it, sash and all, and into somebody's sweet peas, with the bag on top of you. {$p['n']} is at the window, telling the whole street what you look like.");
        return null;
    }
    if ($do === 'run') {
        if (prowl_weight($x) <= MCC_PROWL_RUN[$p['legs']]) {
            prowl_say($x, 'win', prowl_one($x, ["Past {$p['n']}, through the door, and gone, with the bag banging on your back like a second heart.", "{$p['n']} takes hold of your coat. You let {$p['n']} keep a button."]));
            $x['end'] = 'seen';
        } elseif ($p['grip']) {
            prowl_say($x, 'lose', "You get as far as the length of {$p['n']}'s arm. It is a long arm, and there is a hand on the end of it. You are both still there when the police come.");
            $x['end'] = 'jail';
        } else {
            $x['bag'] = prowl_shed($x['bag'], MCC_PROWL_RUN[$p['legs']]);
            prowl_say($x, 'lose', "You run, and the bag runs slower. By the gate you have thrown {$p['n']} the best of it, and kept what was left.");
            $x['end'] = 'seen';
        }
        return null;
    }
    return 'There is somebody looking at you.';
}

/** Throw the heaviest things out until the rest weighs no more than this. */
function prowl_shed(array $bag, int $to): array
{
    usort($bag, fn (array $a, array $b): int => $a[3] <=> $b[3]);
    while ($bag && array_sum(array_column($bag, 3)) > $to) {
        array_pop($bag);
    }
    return $bag;
}

/** The police are in the road: over the back with a little of it, out empty-handed, or sit down and wait for them. */
function prowl_law(array &$x, string $do, string $what): ?string
{
    if ($do === 'drop') {
        $x['bag'] = [];
        $x['end'] = 'seen';
        prowl_say($x, 'info', 'You leave the bag in the middle of the floor for them to find. It is a great comfort to a constable, a bag. He stays with it.');
        return null;
    }
    if ($do === 'over') {
        $up = $x['room'] !== '' && prowl_plan($x)['rooms'][$x['room']][1] >= 1 && $x['why'] !== 'step';
        $x['hurt'] = $up ? 18 : 0;
        $x['bag'] = prowl_shed($x['bag'], 5);
        $x['end'] = 'law';
        prowl_say($x, 'lose', $up ? 'Out of the window, along the gutter, and down somebody\'s washing. There is a whistle behind you, and it is being answered.' : 'Over the wall with as much as you can carry in one hand. There is a whistle behind you, and it is being answered.');
        return null;
    }
    if ($do === 'sit') {
        $x['end'] = 'jail';
        prowl_say($x, 'lose', 'You sit down on the stairs and wait for them. The sergeant is so touched by it that he lets you do up your own coat.');
        return null;
    }
    return 'They are coming up the path.';
}
