<?php
declare(strict_types=1);

/**
 * LMCodes: the rules of a night. No database, no clock and no page: a night is an array, siege_round() plays one round of it, and
 * tools/dev/siege_sim.php plays thousands. engine/mods/Siege.php calls nights, keeps them and settles them.
 *
 * GROUND. Every city has two precincts, one round each mob, and each is ten places on a plan (siege_ground). A place has room for
 * so many and a rule of its own. Before the night each side names three places, in secret until it begins. Only named places score:
 * a point a round to whoever holds one, two if both sides named it. Each side is in the places only it named before anybody arrives;
 * the side whose ground it is has all the rest at the start, and wins if it comes out level. A place both named is nobody's until somebody takes it.
 *
 * A ROUND. People fight where they are posted. At a place with both sides in it each has a strength: its people, best first, the
 * second worth a little less than the first and so on, nobody past the room there is counting at all; more for being the
 * smaller side; more for holding the place,
 * for a barricade, for a brave act, for a street that is yours. Then the orders: going at them beats digging in, digging in beats
 * lying in wait, lying in wait beats going at them. The weaker side loses the place, and gets most of the wounds.
 *
 * WHY NUMBERS DO NOT WIN BY THEMSELVES: the room at each place, the falling worth of each further person, and ten places to be in.
 * Five who chose their ground, put up barricades and gave orders hold out about as often as not against fifteen who only turned
 * up. Against fifteen who prepared as well they do not, and should not.
 *
 * ORDERS FIGHT. Each person has a post, a way of fighting, what to do if it goes badly (stand, or fall back) and what to do if
 * nobody comes (stay, or go where they are wanted). All of it works for somebody asleep in bed.
 */
const MCC_SIEGE_ROUNDS = 6;
const MCC_SIEGE_NAMED = 3;                 // places each side names
const MCC_SIEGE_DIMS = [1.0, 0.76, 0.62, 0.52, 0.44, 0.36];      // what the best at a place is worth, the next, and so on
const MCC_SIEGE_LEVEL = [0.2, 0.82, 1.22];  // how much a level tells: the power it is raised to, and the least and most it can make of anybody
const MCC_SIEGE_KIT = 0.08;                // more for a weapon, and for armour
const MCC_SIEGE_HOLDER = 1.2;              // the side that has a place knows where the doors are
const MCC_SIEGE_STAIRS = 1.45;             // the same at the top of the tenement stairs
const MCC_SIEGE_BARRICADE = [1.45, 1.6, 3];        // what one is worth; in the market; and how many rounds it stands, except in the market
const MCC_SIEGE_EDGE = [0.5, 0.85];       // more for orders that beat theirs; lying in wait in the coal yard
const MCC_SIEGE_ROOF = 0.7;                // strength at each place beside the roofs, for whoever has the roofs
const MCC_SIEGE_HOME = 1.1;                // on a block one of yours holds; the same again under a plaque of your own
const MCC_SIEGE_LAWFUL = 1.35;             // by the police box, for the side that bought the constable
const MCC_SIEGE_LAW_FROM = 3;              // the round he closes the street in
const MCC_SIEGE_HIDE = 1.2;                // first round only: they did not think there were so many of you
const MCC_SIEGE_FEINT = [2, 2];            // rounds a feint works, and how many run to look
const MCC_SIEGE_STAND = 1.35;              // a brave act: standing up in front
const MCC_SIEGE_TIRED = 0.6;               // the first round after coming from further than next door
const MCC_SIEGE_HURT = 0.72;               // what somebody hurt once is worth. Twice and they are carried off
const MCC_SIEGE_WOUND = [0.18, 0.28, 0.15]; // chance of a wound for somebody on the losing side: this, and so much more when it was not close; and on the winning side
const MCC_SIEGE_FEW = 0.18;                // a side with fewer people fights harder: this, by how far short of the others it is
const MCC_SIEGE_WITS = 20;                // how often in a hundred one of the city's own changes to what beats what they have just seen
const MCC_SIEGE_LUCK = 22;                 // percent either way

const MCC_SIEGE_EVERY_DAYS = 2;            // days before a gang can call another, and before the same person is paid for another
const MCC_SIEGE_PAY = [[9, 3], [2, 1.5]];  // against the city's own, won and lost: percent of an ordinary day in money, and of the EXP to the next level
const MCC_SIEGE_PREP_PRICE = 1.5;          // percent of an ordinary day, for each preparation

/** kind => [name in a sentence, name as a title, people it has room for, the rule, icon] */
const MCC_SIEGE_PLACES = [
    'bridge' => ['the bridge', 'The bridge', 2, 'Two abreast and no more. A third is only company.', 'anchor'],
    'roof' => ['the rooftops', 'The rooftops', 3, 'Slates come down on every place beside it, for whoever is up there.', 'home'],
    'depot' => ['the tram depot', 'The tram depot', 6, 'Room for everybody, so here numbers tell. It burns.', 'car'],
    'pub' => ['the pub', 'The pub', 3, 'It has the telephone. Whoever has it can move people any distance and they arrive with breath to spare.', 'phone'],
    'church' => ['the church', 'The church', 4, 'People are seldom hurt in here. It would be noticed.', 'hall'],
    'market' => ['the market hall', 'The market hall', 5, 'Stalls make the best barricades in the city, and they last all night.', 'cart'],
    'stairs' => ['the tenement stairs', 'The tenement stairs', 2, 'Whoever is at the top has much the better of it.', 'chart'],
    'yard' => ['the coal yard', 'The coal yard', 4, 'Black as a hat. Nobody can scout it, and lying in wait works twice as well.', 'moon'],
    'station' => ['the police box', 'The police box', 3, 'If a side has bought the constable, this is where he stands, and he stands with them.', 'shield'],
    'signal' => ['the signal box', 'The signal box', 2, 'From up there you can see who is on the move. Whoever has it is shown where the others are going next.', 'eye'],
    'chemist' => ['the chemist', 'The chemist', 3, 'Mr Pask sews. Each round he puts right one hurt person of whoever has the shop.', 'cross'],
    'garage' => ['the cab garage', 'The cab garage', 4, 'Engines running. People sent from here to help can go anywhere, not only next door.', 'key'],
    'gasworks' => ['the gasworks', 'The gasworks', 5, 'No lamps and nothing that sparks: what people carry counts for nothing.', 'barrel'],
    'steps' => ['the river steps', 'The river steps', 3, 'There is a boat. Whoever falls back from here gets away clean, to anywhere you still have.', 'anchor'],
];
/** key => [name, what it is, what it beats, icon] */
const MCC_SIEGE_STANCES = [
    'push' => ['Go at them', 'Beats people who have dug in.', 'hold', 'fist'],
    'hold' => ['Dig in', 'Beats people lying in wait: nobody comes.', 'wait', 'shield'],
    'wait' => ['Lie in wait', 'Beats people who come at you.', 'push', 'eye'],
];
/** key => [name, what it does, needs a place, icon] */
const MCC_SIEGE_PREPS = [
    'block' => ['Barricades', 'At one place, for three rounds. Worth nearly half as much again to you there while you hold it.', true, 'crate'],
    'eyes' => ['Lookouts', 'Nobody lies in wait for you, and no feint fools you.', false, 'eye'],
    'feint' => ['A feint', 'Noise at one place. For two rounds, two of theirs from the places beside it run to look.', true, 'megaphone'],
    'law' => ['The constable', 'From the third round he closes one street. Whoever has the place then keeps it.', true, 'shield'],
    'hide' => ['Hidden numbers', 'Scouts cannot count you, and in the first round you hit a fifth harder.', false, 'moon'],
];
/** What somebody can do once in a night: key => [name, what it does, icon] */
const MCC_SIEGE_BRAVE = [
    'stand' => ['Stand up in front', 'Your side is worth a third more at your place this round. You are twice as likely to be hurt.', 'flag'],
    'window' => ['Go in by the window', 'Their barricade, and their hold on the place, count for nothing here this round.', 'key'],
    'lamp' => ['Put out the lamp', 'Nobody here can see to fight. The place stays with whoever has it, and nobody is hurt.', 'moon'],
];
/** Where the ten are on the plan, and which are beside which. Row 2 is on the river. */
const MCC_SIEGE_SPOTS = [[128, 118], [366, 92], [600, 126], [238, 278], [492, 268], [116, 452], [360, 470], [606, 448], [236, 652], [488, 644]];
const MCC_SIEGE_NEAR = [[1, 3], [0, 2, 3, 4], [1, 4], [0, 1, 4, 5, 6], [1, 2, 3, 6, 7], [3, 6, 8], [3, 4, 5, 7, 8, 9], [4, 6, 9], [5, 6, 9], [6, 7, 8]];

function siege_words(): array
{
    static $w = null;
    return $w ??= require dirname(__DIR__) . '/siege/words.php';
}

/**
 * A precinct: ['id', 'city', 'mob' => 0 or 1, 'name', 'places' => [kind => ['key', 'name', 'title', 'room', 'rule', 'icon', 'x', 'y', 'near' => [kinds], 'block' => which of the mob's five blocks it is on]]].
 * Worked out from its number (city times ten, and the mob), so it is the same for everybody and nothing is stored.
 */
function siege_ground(int $id): array
{
    static $kept = [];
    if (isset($kept[$id])) {
        return $kept[$id];
    }
    $r = art_random($id * 331 + 17);
    $r(0, 1);
    $w = siege_words()['names'];
    $mix = function (array $x) use ($r): array {
        for ($i = count($x) - 1; $i > 0; $i--) {
            $j = $r(0, $i);
            [$x[$i], $x[$j]] = [$x[$j], $x[$i]];
        }
        return $x;
    };
    $river = $mix(['steps', 'yard', 'gasworks', 'depot']);
    $wet = $mix(['bridge', $river[0], $river[1]]);
    $dry = array_values(array_diff(array_keys(MCC_SIEGE_PLACES), $wet, ['roof', 'pub', 'depot', 'steps']));
    $dry = $mix([...(in_array('depot', $wet, true) ? [] : ['depot']), 'roof', 'pub', ...array_slice($mix($dry), 0, in_array('depot', $wet, true) ? 5 : 4)]);
    $order = [...array_slice($dry, 0, 5), ...$wet, ...array_slice($dry, 5, 2)];
    $places = [];
    foreach ($order as $i => $key) {
        [$name, $title, $room, $rule, $icon] = MCC_SIEGE_PLACES[$key];
        if (isset($w[$key])) {
            $title = $w[$key][($id * 7 + intdiv($id, 10)) % count($w[$key])];
            $name = str_starts_with($title, 'The ') ? 'the ' . substr($title, 4) : $title;
        }
        $places[$key] = ['key' => $key, 'name' => $name, 'title' => $title, 'room' => $room, 'rule' => $rule, 'icon' => $icon, 'x' => MCC_SIEGE_SPOTS[$i][0] + $r(-14, 14), 'y' => MCC_SIEGE_SPOTS[$i][1] + ($i > 4 && $i < 8 ? 0 : $r(-10, 10)),
            'near' => array_map(fn (int $n): string => $order[$n], MCC_SIEGE_NEAR[$i]), 'block' => $i % 5];
    }
    return $kept[$id] = ['id' => $id, 'city' => intdiv($id, 10), 'mob' => $id % 10, 'name' => $w['precinct'][((intdiv($id, 10) - 1) * 2 + $id % 10) % count($w['precinct'])], 'places' => $places];
}

function siege_other(string $side): string
{
    return $side === 'a' ? 'b' : 'a';
}

/** A new night. $men: id => what siege_man() gives. $home: the side whose ground it is. */
function siege_new(array $men, string $home = 'b'): array
{
    return ['round' => 0, 'home' => $home, 'hold' => [], 'a' => ['ground' => [], 'prep' => []], 'b' => ['ground' => [], 'prep' => []], 'men' => $men, 'blocks' => [], 'marks' => [], 'score' => ['a' => 0, 'b' => 0], 'hist' => []];
}

function siege_man(string $side, string $name, int $level, int $kit = 0, string $post = '', string $stance = 'hold', string $fall = 'back', string $quiet = 'stay'): array
{
    return ['side' => $side, 'name' => $name, 'level' => $level, 'kit' => $kit, 'post' => $post, 'stance' => $stance, 'fall' => $fall, 'quiet' => $quiet, 'wounds' => 0, 'out' => '', 'tired' => 0, 'idle' => 0, 'act' => '', 'stood' => 0, 'feats' => 0];
}

function siege_has(array $s, string $side, string $prep, string $place = ''): bool
{
    foreach ($s[$side]['prep'] as [$kind, $at]) {
        if ($kind === $prep && ($place === '' || $at === $place)) {
            return true;
        }
    }
    return false;
}

/** Who has a place when the night begins: each side is in the places only it named before anybody arrives, one both named is nobody's yet, and the rest is the home side's. */
function siege_first(array $s, string $place): string
{
    $away = siege_other($s['home']);
    return !in_array($place, $s[$away]['ground'], true) ? $s['home'] : (in_array($place, $s[$s['home']]['ground'], true) ? '' : $away);
}

/** What the ground that was named is worth: place => points a round. */
function siege_worth(array $s): array
{
    $out = [];
    foreach ([...$s['a']['ground'], ...$s['b']['ground']] as $p) {
        $out[$p] = ($out[$p] ?? 0) + 1;
    }
    return $out;
}

/** What one person is worth at a place. $middle is the middling level of everybody there that night. */
function siege_weight(array $m, float $middle, string $place): float
{
    [$power, $least, $most] = MCC_SIEGE_LEVEL;
    return max($least, min($most, (($m['level'] + 15) / ($middle + 15)) ** $power)) * (1 + ($place === 'gasworks' ? 0 : MCC_SIEGE_KIT * $m['kit'])) * ($m['wounds'] > 0 ? MCC_SIEGE_HURT : 1) * ($m['tired'] ? MCC_SIEGE_TIRED : 1);
}

/** A side's people at a place, best first, as one number. */
function siege_crowd(array $men, float $middle, array $place): float
{
    $w = array_map(fn (array $m): float => siege_weight($m, $middle, $place['key']), $men);
    rsort($w);
    $sum = 0.0;
    foreach (array_slice($w, 0, $place['room']) as $i => $x) {
        $sum += $x * (MCC_SIEGE_DIMS[$i] ?? 0);
    }
    return $sum;
}

/** How far these orders have the better of those, from -1 to 1. $eyes: those who have lookouts are not surprised. */
function siege_edge(array $men, array $them, bool $eyes, string $place): float
{
    $part = function (array $x): array {
        $n = array_count_values(array_column($x, 'stance'));
        return array_map(fn (int $k): float => $k / count($x), $n);
    };
    [$a, $b] = [$part($men), $part($them)];
    $sum = 0.0;
    foreach ($a as $x => $n) {
        if ($x === 'wait' && $eyes) {
            continue;
        }
        $sum += $n * ($b[MCC_SIEGE_STANCES[$x][2]] ?? 0) * ($x === 'wait' && $place === 'yard' ? MCC_SIEGE_EDGE[1] : MCC_SIEGE_EDGE[0]);
    }
    return $sum;
}

/**
 * Play one round. $rand(lowest, highest) gives a whole number. Returns [the night, what happened].
 * What happened is a list of ['place', 'kind', 'side', 'who' => [ids], 'them' => [ids]]; engine/siege/words.php has the words for each kind.
 */
function siege_round(array $s, array $ground, callable $rand): array
{
    $r = ++$s['round'];
    $ev = [];
    $say = function (string $place, string $kind, string $side = '', array $who = [], array $them = []) use (&$ev): void {
        $ev[] = ['place' => $place, 'kind' => $kind, 'side' => $side, 'who' => array_values($who), 'them' => array_values($them)];
    };
    $chance = fn (float $p): bool => $rand(1, 10000) <= $p * 10000;
    $up = array_filter($s['men'], fn (array $m): bool => $m['out'] === '');
    $levels = array_column($up, 'level');
    $middle = $levels ? array_sum($levels) / count($levels) : 1.0;
    $n = array_count_values(array_column($up, 'side')) + ['a' => 0, 'b' => 0];
    $few = ['a' => 1 + MCC_SIEGE_FEW * max(0, 1 - $n['a'] / max(1, $n['b'])), 'b' => 1 + MCC_SIEGE_FEW * max(0, 1 - $n['b'] / max(1, $n['a']))];
    foreach (array_keys($ground['places']) as $p) {
        $s['hold'][$p] ??= siege_first($s, $p);
    }
    $there = fn (string $p, string $side): array => array_filter($s['men'], fn (array $m): bool => $m['out'] === '' && !$m['idle'] && $m['post'] === $p && $m['side'] === $side);
    // a feint draws people off before anything starts
    if ($r <= MCC_SIEGE_FEINT[0]) {
        foreach (['a', 'b'] as $side) {
            foreach ($s[$side]['prep'] as [$kind, $at]) {
                if ($kind !== 'feint' || !isset($ground['places'][$at])) {
                    continue;
                }
                $them = siege_other($side);
                if (siege_has($s, $them, 'eyes')) {
                    $r === 1 && $say($at, 'feintseen', $side);
                    continue;
                }
                $near = array_filter($s['men'], fn (array $m): bool => $m['side'] === $them && $m['out'] === '' && !$m['idle'] && in_array($m['post'], $ground['places'][$at]['near'], true));
                $gone = array_slice(array_keys($near), 0, MCC_SIEGE_FEINT[1]);
                foreach ($gone as $id) {
                    $s['men'][$id]['idle'] = 1;
                }
                $gone && $say($at, 'feint', $side, $gone);
            }
        }
    }
    // the roofs count as they stand when the round starts, not as it goes
    $roof = isset($ground['places']['roof']) && $there('roof', $s['hold']['roof']) ? $s['hold']['roof'] : '';
    $loud = $moved = [];
    foreach ($ground['places'] as $p => $place) {
        $men = ['a' => $there($p, 'a'), 'b' => $there($p, 'b')];
        $hold = $s['hold'][$p];
        foreach (['a', 'b'] as $side) {
            foreach (array_keys($men[$side]) as $id) {
                $s['men'][$id]['stood']++;
            }
        }
        if ($r >= MCC_SIEGE_LAW_FROM && (siege_has($s, 'a', 'law', $p) || siege_has($s, 'b', 'law', $p))) {
            $r === MCC_SIEGE_LAW_FROM && $say($p, 'law', $hold);
            continue;
        }
        if (!$men['a'] || !$men['b']) {
            $side = $men['a'] ? 'a' : ($men['b'] ? 'b' : '');
            if ($side !== '' && $side !== $hold) {
                $s['hold'][$p] = $side;
                $say($p, 'walkin', $side, array_keys($men[$side]));
            } elseif ($side !== '') {
                $say($p, 'quiet', $side, array_keys($men[$side]));
            }
            continue;
        }
        $loud[$p] = true;
        $place['room'] = max(2, $place['room'] - (isset($s['marks'][$p]['burned']) ? 1 : 0));      // half of it is not there any more
        $acts = [];
        foreach (['a', 'b'] as $side) {
            foreach ($men[$side] as $id => $m) {
                if ($m['act'] !== '') {
                    $acts[$side][$m['act']] = $id;
                    $s['men'][$id]['feats']++;
                    $say($p, 'act' . $m['act'], $side, [$id]);
                }
            }
        }
        if (isset($acts['a']['lamp']) || isset($acts['b']['lamp'])) {
            continue;
        }
        $n = [];
        foreach (['a', 'b'] as $side) {
            $them = siege_other($side);
            $x = siege_crowd($men[$side], $middle, $place);
            if ($roof === $side && in_array('roof', $place['near'], true)) {
                $x += MCC_SIEGE_ROOF;
            }
            if ($hold === $side && !isset($acts[$them]['window'])) {
                $x *= $p === 'stairs' ? MCC_SIEGE_STAIRS : MCC_SIEGE_HOLDER;
                if (siege_has($s, $side, 'block', $p) && ($r <= MCC_SIEGE_BARRICADE[2] || $p === 'market')) {
                    $x *= MCC_SIEGE_BARRICADE[$p === 'market' ? 1 : 0];
                }
            }
            $x *= $few[$side] * (1 + siege_edge($men[$side], $men[$them], siege_has($s, $them, 'eyes'), $p));
            $x *= ($s['blocks'][$p] ?? '') === $side ? MCC_SIEGE_HOME : 1;
            $x *= ($s['marks'][$p]['plaque'] ?? '') === $side ? MCC_SIEGE_HOME : 1;
            $x *= $p === 'station' && siege_has($s, $side, 'law') ? MCC_SIEGE_LAWFUL : 1;
            $x *= $r === 1 && siege_has($s, $side, 'hide') ? MCC_SIEGE_HIDE : 1;
            $x *= isset($acts[$side]['stand']) ? MCC_SIEGE_STAND : 1;
            $n[$side] = $x * $rand(100 - MCC_SIEGE_LUCK, 100 + MCC_SIEGE_LUCK) / 100;
        }
        $won = $n['a'] === $n['b'] ? ($hold ?: $s['home']) : ($n['a'] > $n['b'] ? 'a' : 'b');
        $lost = siege_other($won);
        $margin = log(max(0.01, $n[$won]) / max(0.01, $n[$lost]));
        $say($p, $won !== $hold ? 'take' : ($margin < 0.16 ? 'close' : 'held'), $won, array_keys($men[$won]), array_keys($men[$lost]));
        $s['hold'][$p] = $won;
        $kind = $p === 'church' ? 0.3 : 1;
        foreach ([$won, $lost] as $side) {
            $chanced = $side === $won ? MCC_SIEGE_WOUND[2] * exp(-1.2 * $margin) : MCC_SIEGE_WOUND[0] + MCC_SIEGE_WOUND[1] * min(1, $margin);
            foreach ($men[$side] as $id => $m) {
                $back = $side === $lost && $m['fall'] === 'back';
                if ($chance($chanced * $kind * ($back ? ($p === 'steps' ? 0 : 0.5) : 1) * (($acts[$side]['stand'] ?? null) === $id ? 2 : 1))) {
                    if (++$s['men'][$id]['wounds'] >= 2) {
                        $s['men'][$id]['out'] = 'hurt';
                        $say($p, 'out', $side, [$id]);
                        continue;
                    }
                    $say($p, 'hurt', $side, [$id]);
                }
                if ($side === $won) {
                    $s['men'][$id]['feats'] += $won !== $hold ? 2 : 1;
                } elseif ($back) {
                    $moved[$id] = $p;
                }
            }
        }
    }
    // those who fell back go to the nearest place they still have, their own ground first; with none left they are scattered for a round
    $worth = siege_worth($s);
    foreach ($s['men'] as $id => $m) {
        $s['men'][$id]['tired'] = $s['men'][$id]['idle'] = 0;
        $s['men'][$id]['act'] = '';
    }
    foreach ($moved as $id => $p) {
        $side = $s['men'][$id]['side'];
        if ($s['men'][$id]['out'] !== '') {
            continue;
        }
        $to = array_values(array_filter($p === 'steps' ? array_keys($ground['places']) : $ground['places'][$p]['near'], fn (string $x): bool => $s['hold'][$x] === $side));
        if (!$to) {
            $s['men'][$id]['idle'] = 1;
            continue;
        }
        usort($to, fn (string $x, string $y): int => ($worth[$y] ?? 0) <=> ($worth[$x] ?? 0));
        $s['men'][$id]['post'] = $to[0];
    }
    // the chemist
    if (isset($s['hold']['chemist'])) {
        foreach ($s['men'] as $id => $m) {
            if ($m['side'] === $s['hold']['chemist'] && $m['out'] === '' && $m['wounds'] === 1) {
                $s['men'][$id]['wounds'] = 0;
                $say('chemist', 'sew', $m['side'], [$id]);
                break;
            }
        }
    }
    // and whoever had nobody to fight, and was told to go where they are wanted: a fight next door, or on towards ground that counts and is not theirs. One always stays behind on ground that counts
    if ($r < MCC_SIEGE_ROUNDS) {
        $on = array_count_values(array_map(fn (array $m): string => $m['side'] . $m['post'], array_filter($s['men'], fn (array $m): bool => $m['out'] === '')));
        $open = fn (string $x): bool => isset($worth[$x]) && !($r + 1 >= MCC_SIEGE_LAW_FROM && (siege_has($s, 'a', 'law', $x) || siege_has($s, 'b', 'law', $x)));
        foreach ($s['men'] as $id => $m) {
            [$p, $side] = [$m['post'], $m['side']];
            if ($m['out'] !== '' || $m['quiet'] !== 'help' || isset($moved[$id]) || isset($loud[$p]) || !isset($ground['places'][$p]) || (isset($worth[$p]) && $s['hold'][$p] === $side && $on[$side . $p] < 2)) {
                continue;
            }
            $can = array_filter($p === 'garage' ? array_keys($ground['places']) : $ground['places'][$p]['near'], fn (string $x): bool => $open($x) && (isset($loud[$x]) || $s['hold'][$x] !== $side));
            if ($can) {
                usort($can, fn (string $x, string $y): int => [isset($loud[$y]), $worth[$y], $y] <=> [isset($loud[$x]), $worth[$x], $x]);
            } else {                                     // nothing next door: a street nearer to something
                $can = array_filter($ground['places'][$p]['near'], fn (string $x): bool => array_filter($ground['places'][$x]['near'], fn (string $z): bool => $open($z) && $s['hold'][$z] !== $side) !== []);
            }
            if ($can) {
                $to = array_values($can)[0];
                $s['men'][$id]['post'] = $to;
                $on[$side . $p]--;
                $on[$side . $to] = ($on[$side . $to] ?? 0) + 1;
                $say($to, 'help', $side, [$id]);
            }
        }
    }
    foreach ($worth as $p => $n) {
        if ($s['hold'][$p] !== '') {
            $s['score'][$s['hold'][$p]] += $n;
        }
    }
    foreach ($ground['places'] as $p => $_) {
        $s['hist'][$p][] = $s['hold'][$p];
    }
    return [$s, $ev];
}

/** Whether there is anybody left on both sides to go on with it. */
function siege_going(array $s): bool
{
    $left = array_count_values(array_column(array_filter($s['men'], fn (array $m): bool => $m['out'] === ''), 'side'));
    return $s['round'] < MCC_SIEGE_ROUNDS && isset($left['a'], $left['b']);
}

/** Everybody on one side has gone: whoever is left has the rest of the night to themselves. */
function siege_rest(array $s): array
{
    $left = array_unique(array_column(array_filter($s['men'], fn (array $m): bool => $m['out'] === ''), 'side'));
    $worth = array_sum(siege_worth($s));
    if (count($left) === 1 && $s['round'] < MCC_SIEGE_ROUNDS) {
        $s['score'][current($left)] += $worth * (MCC_SIEGE_ROUNDS - $s['round']);
        $s['hold'] = array_map(fn (): string => current($left), $s['hold']);
    }
    return $s;
}

function siege_winner(array $s): string
{
    return $s['score']['a'] === $s['score']['b'] ? $s['home'] : ($s['score']['a'] > $s['score']['b'] ? 'a' : 'b');
}

/** Send somebody somewhere else. Next door, or with the telephone, they arrive ready; otherwise out of breath. */
function siege_move(array $s, array $ground, int|string $id, string $to): array
{
    $m = $s['men'][$id];
    if ($m['post'] !== $to && isset($ground['places'][$to])) {
        $near = $m['post'] === '' || $s['round'] === 0 || in_array($to, $ground['places'][$m['post']]['near'] ?? [], true) || ($s['hold']['pub'] ?? '') === $m['side'];
        $s['men'][$id]['post'] = $to;
        $s['men'][$id]['tired'] = $near ? $m['tired'] : 1;
    }
    return $s;
}

/* ---- sides nobody is sitting at a desk for ---- */

/** How a side run by the city fights: [how often push, hold, wait; what it prepares; the ground it likes; what is known about it]. */
const MCC_SIEGE_TEMPERS = [
    'hot' => [[72, 18, 10], ['feint', 'hide'], ['depot', 'roof', 'bridge', 'gasworks', 'market', 'pub'], 'They go at people. They have always gone at people. Somebody lying in wait would be a new experience for them.'],
    'sly' => [[18, 22, 60], ['feint', 'eyes'], ['yard', 'stairs', 'signal', 'roof', 'steps', 'church'], 'You will not see them until you are among them. Do not go looking: dig in, and let them get cold.'],
    'rich' => [[26, 54, 20], ['block', 'law'], ['station', 'pub', 'stairs', 'market', 'bridge', 'chemist'], 'They buy the constable, put up a wall and sit behind it. Walls do not hit back.'],
    'loyal' => [[30, 52, 18], ['block', 'eyes'], ['bridge', 'church', 'stairs', 'roof', 'chemist', 'garage'], 'They stand where they are put until they are carried off it.'],
    'mixed' => [[34, 33, 33], ['block', 'hide'], ['roof', 'bridge', 'pub', 'depot', 'signal', 'garage'], 'Nobody has worked out how they fight. That may be how they fight.'],
];

/** One of the three ways to fight, by a side's habits. */
function siege_habit(string $temper, callable $rand): string
{
    $n = $rand(1, 100);
    foreach (array_combine(['push', 'hold', 'wait'], MCC_SIEGE_TEMPERS[$temper][0]) as $k => $odds) {
        if (($n -= $odds) <= 0) {
            return $k;
        }
    }
    return 'hold';
}

/** Choose ground, preparations and posts for one side: what a mob, a gang of residents, or a leader who lets somebody else do it gets. */
function siege_plan(array $s, array $ground, string $side, string $temper, callable $rand, bool $all = true): array
{
    [, $preps, $likes] = MCC_SIEGE_TEMPERS[$temper];
    $here = array_values(array_filter($likes, fn (string $p): bool => isset($ground['places'][$p])));
    $rest = array_values(array_diff(array_keys($ground['places']), $here));
    while (count($here) < MCC_SIEGE_NAMED) {
        $here[] = array_splice($rest, $rand(0, count($rest) - 1), 1)[0];
    }
    if ($all || count($s[$side]['ground']) !== MCC_SIEGE_NAMED) {
        $skip = $rand(0, min(3, count($here)) - 1);                                 // not the same three every time
        $s[$side]['ground'] = array_slice(count($here) > MCC_SIEGE_NAMED ? array_values(array_diff_key($here, [$skip => 1])) : $here, 0, MCC_SIEGE_NAMED);
    }
    $g = $s[$side]['ground'];
    if ($all && !$s[$side]['prep']) {
        foreach ($preps as $i => $k) {
            $s[$side]['prep'][] = [$k, MCC_SIEGE_PREPS[$k][2] ? $g[$i % count($g)] : ''];
        }
    }
    return siege_posts($s, $ground, $side, $temper, $rand, !$all);
}

/** Give everybody on a side a post: two or three to each place they named, and then the roofs, the telephone, and whatever is beside their own ground. $blank: only those who have none. */
function siege_posts(array $s, array $ground, string $side, string $temper, callable $rand, bool $blank = false): array
{
    $ids = array_keys(array_filter($s['men'], fn (array $m): bool => $m['side'] === $side && $m['out'] === '' && (!$blank || $m['post'] === '')));
    usort($ids, fn ($x, $y): int => $s['men'][$y]['level'] <=> $s['men'][$x]['level']);
    $g = $s[$side]['ground'];
    $want = [...$g];
    if (count($ids) > 3) {
        $want = [...$want, ...$g];
    }
    $more = array_values(array_diff(array_filter(['roof', 'pub', 'bridge'], fn (string $p): bool => isset($ground['places'][$p])), $g));
    $want = [...$want, ...$more, ...$g];
    $rest = array_values(array_diff(array_keys($ground['places']), $g, $more));
    foreach ($ids as $i => $id) {
        $p = $want[$i] ?? $rest[$rand(0, count($rest) - 1)];
        $s['men'][$id]['post'] = $p;
        $s['men'][$id]['stance'] = siege_habit($temper, $rand);
        $s['men'][$id]['fall'] = $temper === 'loyal' || in_array($p, $g, true) && $rand(1, 2) === 1 ? 'stand' : 'back';
        $s['men'][$id]['quiet'] = in_array($p, $g, true) ? 'stay' : 'help';
    }
    return $s;
}

/** What a side run by the city does between rounds. It knows what everybody saw: who has what, what was named, and how the others fought where there was a fight. $shown: place => how they mostly fought. $wits: how often in a hundred one of them learns from it. */
function siege_think(array $s, array $ground, string $side, string $temper, array $shown, callable $rand, int $wits = MCC_SIEGE_WITS): array
{
    $worth = siege_worth($s);
    $beats = array_flip(array_map(fn (array $x): string => $x[2], MCC_SIEGE_STANCES));
    $ids = array_keys(array_filter($s['men'], fn (array $m): bool => $m['side'] === $side && $m['out'] === ''));
    foreach ($ids as $id) {
        $p = $s['men'][$id]['post'];
        if (isset($shown[$p]) && $rand(1, 100) <= $wits) {
            $s['men'][$id]['stance'] = $beats[$shown[$p]];
        } elseif ($rand(1, 100) <= 30) {
            $s['men'][$id]['stance'] = siege_habit($temper, $rand);
        }
    }
    // the ground that counts and is not theirs: whoever is standing where nothing counts, or where nobody came, goes for the nearest
    $shut = fn (string $p): bool => $s['round'] + 1 >= MCC_SIEGE_LAW_FROM && (siege_has($s, 'a', 'law', $p) || siege_has($s, 'b', 'law', $p));
    $gone = array_filter(array_keys($worth), fn (string $p): bool => $s['hold'][$p] !== $side && !$shut($p));
    $on = array_count_values(array_map(fn ($id): string => $s['men'][$id]['post'], $ids));
    foreach ($ids as $id) {
        $p = $s['men'][$id]['post'];
        $idle = $shut($p) || ($s['hold'][$p] ?? '') === $side && !isset($shown[$p]) && (!isset($worth[$p]) || ($on[$p] ?? 0) > 1);
        if (!$idle || !$gone || $rand(1, 100) > 75) {
            continue;
        }
        usort($gone, fn (string $x, string $y): int => [in_array($y, $ground['places'][$p]['near'], true), $worth[$y]] <=> [in_array($x, $ground['places'][$p]['near'], true), $worth[$x]]);
        $on[$p]--;
        $s = siege_move($s, $ground, $id, $gone[0]);
        $on[$gone[0]] = ($on[$gone[0]] ?? 0) + 1;
    }
    return $s;
}

/** How each side mostly fought where there was a fight, for siege_think(): place => way. Work it out before the round changes anything. */
function siege_shown(array $s, array $events, string $of): array
{
    $out = [];
    foreach ($events as $e) {
        if (in_array($e['kind'], ['take', 'held', 'close'], true)) {
            $ids = $e['side'] === $of ? $e['who'] : $e['them'];
            $n = array_count_values(array_map(fn ($id): string => $s['men'][$id]['stance'], $ids));
            arsort($n);
            $out[$e['place']] = array_key_first($n);
        }
    }
    return $out;
}

/** How many of theirs a mob, or a gang of residents, brings against so many of yours. */
function siege_mob_size(int $n): int
{
    return max(2, $n + ($n > 3 ? 1 : 0) + ($n > 9 ? 1 : 0));
}

/* ---- what it pays. engine/mods/Payday.php has the day it is a share of ---- */

/** What one person gets for a night against the city's own: ['money', 'exp']. Two gangs of players fight for the stake, and learn as much from it. */
function siege_purse(int $level, bool $won): array
{
    [$money, $exp] = MCC_SIEGE_PAY[$won ? 0 : 1];
    return ['money' => (int)round(ordinary_day($level) * $money / 100, -1), 'exp' => max(1, (int)round(($level + 1) ** 3 * 2.2 * $exp / 100))];
}

/** What a preparation costs a side, by the level of whoever leads it. */
function siege_prep_price(int $level): int
{
    return max(100, (int)round(ordinary_day($level) * MCC_SIEGE_PREP_PRICE / 100, -1));
}
