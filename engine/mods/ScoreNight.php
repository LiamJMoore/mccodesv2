<?php
declare(strict_types=1);

/**
 * LMCodes: the big scores: the night itself, as a sum with no database behind it. engine/mods/Score.php keeps what these
 * functions return, and holds the row while they work.
 *
 * The night goes in beats of about a quarter of an hour. In one beat everybody does one thing: goes through a door,
 * tries a lock, works on the vault, picks up a bag. Then the guards take one step of their rounds. Everybody follows the
 * orders they were given on the blueprint until something happens to them, and then it stops and asks: that is an "ask",
 * and nothing moves until each has been answered. So a good plan is a quiet night, and a bad one is a long one.
 *
 * The alarm runs from 0 to 100. Mistakes raise it, quiet lets it fall. Guards start looking at MCC_SCORE_LOOKING. At 100,
 * or when the night runs out, the bells go, and everybody has a few beats to get out before the street is full.
 *
 * A dry run (score_forecast) is the same sum with every roll coming off and only the guards the crew has seen.
 */
const MCC_SCORE_CARRY = 2;                           // bags one person can take; one less when hurt
const MCC_SCORE_LOOKING = 40;                        // the alarm at which guards leave their rounds to look for you
const MCC_SCORE_POLICE = 3;                          // beats from the bells to the street being full...
const MCC_SCORE_WHEEL = 1;                           // ...and how many more with somebody waiting at the wheel
const MCC_SCORE_ORDERS = 5;                          // the most orders one person can be given
const MCC_SCORE_CARS = ['van' => 9, 'wagon' => 9, 'pickup' => 9, 'limousine' => 8, 'sedan' => 7, 'coupe' => 6, 'fastback' => 6, 'roadster' => 5, 'estate' => 9, 'suv' => 8, 'saloon' => 7, 'electric' => 7, 'hatch' => 6, 'city' => 6, 'supercar' => 5, 'hypercar' => 5, '' => 4];       // bags that fit; '' is no car at all
const MCC_SCORE_ODDS = ['l' => 72, 's' => 50, 'front' => 60, 'cams' => 76, 'vault' => 64];          // before skill
const MCC_SCORE_EVENTS = [2, 2];                     // things that go wrong in one night: from the place's own list, and from anywhere

/** A night about to start. $men: slot => ['u', 'w', 'name', 'skill' => [...], 'bonus', 'quirk', 'way', 'when', 'orders']. */
function score_night(string $job, array $men, array $preps, string $rule, int $wary, string $car): array
{
    $p = score_place($job);
    $n = ['job' => $job, 'rule' => $rule, 'beat' => 0, 'end' => $rule === 'short' ? intdiv($p['night'] * 2, 3) : $p['night'], 'alarm' => $wary * 6 + ($rule === 'double' ? 12 : 0), 'peak' => 0, 'bells' => 0, 'cams' => true, 'blind' => in_array('insider', $preps, true) ? 7 : 0,
        'open' => [], 'preps' => $preps, 'car' => $car, 'vault' => 0, 'left' => array_column($p['loot'], 'bags'), 'crown' => 'there', 'asks' => [], 'no' => 0, 'log' => [], 'men' => [], 'guards' => [], 'events' => [], 'later' => [], 'heat' => 0, 'extra' => 0, 'hit' => false, 'hurt' => 0, 'seen' => [], 'dry' => false, 'done' => false];
    foreach ($men as $i => $m) {
        $n['men'][$i] = $m + ['bonus' => 0, 'quirk' => '', 'at' => '', 'from' => '', 'st' => $m['orders'][0] === 'van' ? 'van' : 'wait', 'bags' => [], 'hurt' => 0, 'lose' => 0, 'calm' => 0, 'eyes' => [], 'round' => '', 'luck' => $m['quirk'] === 'lucky' ? 1 : 0, 'left' => ''];
    }
    $guards = $p['guards'];
    if ($rule === 'double') {
        $guards[] = ['name' => 'The extra man', 'round' => array_reverse($guards[0]['round']), 'is' => 'Hired this week. Somebody has been talking.'];
    }
    foreach ($guards as $i => $g) {
        $n['guards'][$i] = ['name' => $g['name'], 'round' => $g['round'], 'i' => 0, 'at' => $g['round'][0], 'from' => '', 'down' => ''];
    }
    if (in_array('barrel', $preps, true)) {
        $n['guards'][count($p['guards']) - 1]['down'] = 'asleep';
    }
    foreach ([$p['events'], score_anywhere()] as $k => $all) {
        $ids = array_keys($all);
        for ($c = min(MCC_SCORE_EVENTS[$k], count($ids)); $c > 0; $c--) {
            $n['events'][] = array_splice($ids, random_int(0, count($ids) - 1), 1)[0];
        }
    }
    return $n;
}

function score_event(array $n, string $id): array
{
    return score_place($n['job'])['events'][$id] ?? score_anywhere()[$id];
}

/** The time by the clock on the wall. */
function score_clock(array $n): string
{
    $m = 23 * 60 + $n['beat'] * 15;
    return sprintf('%d:%02d', intdiv($m, 60) % 24, $m % 60);
}

/** A line in the story of the night. 'good', 'bad', 'big' or ''. */
function score_say(array &$n, string $text, string $tone = ''): void
{
    if (!$n['dry']) {
        $n['log'][] = [$n['beat'], $text, $tone];
    }
}

function score_noise(array &$n, int $by): void
{
    $n['alarm'] = max(0, min(100, $n['alarm'] + $by));
    $n['peak'] = max($n['peak'], $n['alarm']);
}

function score_open(array $n): bool
{
    return $n['vault'] >= score_place($n['job'])['vault']['work'];
}

/** The chance that is shown, and the chance that is rolled: the same number. */
function score_odds(array $n, array $m, string $skill, int $base): int
{
    $k = array_search($skill, array_keys(MCC_SCORE_SKILLS), true);
    $watch = array_filter($n['men'], fn (array $o): bool => $o['st'] === 'in' && $o !== $m && str_starts_with($o['orders'][0] ?? '', 'watch:') && $o['at'] === substr($o['orders'][0], 6));
    return (int)max(8, min(95, $base + ($k === false ? 0 : $m['skill'][$k]) + $m['bonus'] + ($watch ? 7 : 0) - ($m['hurt'] ? 10 : 0) - intdiv($n['alarm'], 10)));
}

/** Roll once. A lucky one gets it back, once a night. */
function score_roll(array &$n, int $i, int $odds): bool
{
    if ($n['dry'] || random_int(1, 100) <= $odds) {
        return true;
    }
    if ($n['men'][$i]['luck'] > 0) {
        $n['men'][$i]['luck'] = 0;
        score_say($n, "{$n['men'][$i]['name']} gets away with something that nobody gets away with.", 'good');
        return true;
    }
    return false;
}

/** The cheapest way through the building, counting what it takes to open the doors: rooms, the first step first. */
function score_route(array $n, string $from, string $to, array $avoid = []): array
{
    $p = score_place($n['job']);
    $cost = [$from => 0.0];
    $came = [];
    $todo = [$from => 0.0];
    while ($todo) {
        asort($todo);
        $at = (string)array_key_first($todo);
        unset($todo[$at]);
        if ($at === $to) {
            break;
        }
        foreach ($p['next'][$at] ?? [] as $r) {
            $pair = score_pair($at, $r);
            if (in_array($pair, $avoid, true)) {
                continue;
            }
            $c = $cost[$at] + (score_shut($n, $pair) === '' ? 1 : ($p['doors'][$pair] === 'l' ? 2.4 : 3.9));
            if (!isset($cost[$r]) || $c < $cost[$r]) {
                $cost[$r] = $c;
                $came[$r] = $at;
                $todo[$r] = $c;
            }
        }
    }
    if ($from === $to || !isset($came[$to])) {
        return [];
    }
    $out = [$to];
    while ($came[$out[0]] !== $from) {
        array_unshift($out, $came[$out[0]]);
    }
    return $out;
}

/** What stands in the way at a door now: '' for nothing, 'l' or 's'. */
function score_shut(array $n, string $pair): string
{
    $kind = score_place($n['job'])['doors'][$pair] ?? '-';
    return $kind === '-' || in_array($pair, $n['open'], true) || ($kind === 'l' && in_array('key', $n['preps'], true)) ? '' : $kind;
}

/** The ways in and out this crew can use. */
function score_ways_in(array $preps): array
{
    return ['front', 'back', ...(in_array('rope', $preps, true) ? ['roof'] : []), ...(in_array('cutters', $preps, true) ? ['low'] : [])];
}

function score_carry(array $m): int
{
    return MCC_SCORE_CARRY + ($m['quirk'] === 'carrier' ? 1 : 0) - ($m['hurt'] ? 1 : 0);
}

/** Every order there is at a place: key => words. $known: rooms the crew has seen (null for all). */
function score_orders(string $job, ?array $known = null): array
{
    $p = score_place($job);
    $name = fn (string $r): string => $p['rooms'][$r]['name'];
    $out = [];
    if ($known === null || in_array($p['desk'], $known, true)) {
        $out['cams'] = "Switch off the cameras ({$name($p['desk'])})";
    }
    $out['vault'] = "Open the vault ({$name($p['vault']['room'])})";
    foreach (array_unique(array_column($p['loot'], 'room')) as $r) {
        if ($known === null || in_array($r, $known, true)) {
            $out["take:{$r}"] = "Take what there is ({$name($r)})";
        }
    }
    $out['crown'] = "Take {$p['trophy'][0]}" . ($known === null || in_array($p['at'], $known, true) ? " ({$name($p['at'])})" : ' (you do not know where it is)');
    foreach ($p['rooms'] as $r => $_) {
        if ($known === null || in_array($r, $known, true)) {
            $out["watch:{$r}"] = "Keep watch ({$name($r)})";
        }
    }
    return $out + ['out' => 'Get out', 'van' => 'Wait outside, at the wheel'];
}

/** The room an order is done in. */
function score_where(array $n, string $order): string
{
    $p = score_place($n['job']);
    return match (true) {
        $order === 'cams' => $p['desk'],
        $order === 'vault' => $p['vault']['room'],
        $order === 'crown' => $p['at'],
        str_contains($order, ':') => explode(':', $order)[1],
        default => '',
    };
}

/** Put a question to one of them. Nothing moves until it is answered. */
function score_ask(array &$n, string $kind, int $i, string $about = ''): void
{
    if (!$n['dry']) {
        $n['asks'][] = ['no' => ++$n['no'], 'kind' => $kind, 'man' => $i, 'about' => $about];
    }
}

// ---- one beat

function score_step(array &$n): void
{
    if ($n['asks'] || $n['done']) {
        return;
    }
    $p = score_place($n['job']);
    $n['beat']++;
    foreach (array_keys($n['men']) as $i) {
        score_act($n, $p, $i);
        if ($n['men'][$i]['st'] === 'in' && !in_array($n['men'][$i]['at'], $n['seen'], true)) {
            $n['seen'][] = $n['men'][$i]['at'];
        }
    }
    foreach ($n['guards'] as $k => $g) {
        $n['guards'][$k]['from'] = $g['at'];
        if ($g['down'] !== '') {
            continue;
        }
        $in = array_column(array_filter($n['men'], fn ($m) => $m['st'] === 'in'), 'at');
        if ($n['alarm'] >= MCC_SCORE_LOOKING && $in && !$n['dry'] && random_int(1, 2) === 1) {
            $best = [];
            foreach ($in as $r) {
                $way = score_path($p, $g['at'], $r);
                $best = $way && (!$best || count($way) < count($best)) ? $way : $best;
            }
            $n['guards'][$k]['at'] = $best[0] ?? $g['at'];
        } elseif ($g['at'] !== $g['round'][$g['i']]) {
            $n['guards'][$k]['at'] = score_path($p, $g['at'], $g['round'][$g['i']])[0];
        } else {
            $n['guards'][$k]['i'] = ($g['i'] + 1) % count($g['round']);
            $n['guards'][$k]['at'] = $g['round'][$n['guards'][$k]['i']];
        }
    }
    foreach ($n['guards'] as $k => $g) {
        foreach ($n['men'] as $i => $m) {
            if ($g['down'] === '' && $m['st'] === 'in' && $m['calm'] < $n['beat'] && ($m['at'] === $g['at'] || ($m['from'] === $g['at'] && $m['at'] === $g['from'] && $m['from'] !== $m['at'] && ($n['dry'] || random_int(1, 2) === 1)))) {
                if ($n['dry']) {
                    $n['clash'][] = ['beat' => $n['beat'], 'man' => $i, 'guard' => $k, 'room' => $m['at']];
                    $n['men'][$i]['calm'] = $n['beat'] + 1;
                } else {
                    score_ask($n, 'meet', $i, (string)$k);
                }
                break;                                 // a guard can only look at one of you at a time
            }
        }
    }
    if ($n['cams'] && $n['beat'] > $n['blind']) {
        foreach ($n['men'] as $i => $m) {
            if ($m['st'] === 'in' && in_array($m['at'], $p['cams'], true) && !in_array($m['at'], $m['eyes'], true) && $m['quirk'] !== 'dark' && !(in_array('uniform', $n['preps'], true) && $p['rooms'][$m['at']]['seen'] === 'p')) {
                $n['men'][$i]['eyes'][] = $m['at'];
                if ($n['dry']) {
                    $n['clash'][] = ['beat' => $n['beat'], 'man' => $i, 'guard' => -1, 'room' => $m['at']];
                } else {
                    score_ask($n, 'cam', $i, $m['at']);
                }
            }
        }
    }
    if ($n['dry']) {
        $n['done'] = !array_filter($n['men'], fn ($m) => in_array($m['st'], ['in', 'wait'], true)) || $n['beat'] >= $n['end'];
        return;
    }
    if (!$n['bells'] && !$n['asks']) {
        foreach ($n['events'] as $k => $id) {
            $e = score_event($n, $id);
            $who = array_keys(array_filter($n['men'], fn ($m) => $m['st'] === 'in' && ($e['room'] === '' ? $n['beat'] >= $e['beat'] : $m['at'] === $e['room'])));
            if ($who) {
                unset($n['events'][$k]);
                score_ask($n, 'event', $who[random_int(0, count($who) - 1)], $id);
                break;
            }
        }
    }
    if ($n['alarm'] < MCC_SCORE_LOOKING && !$n['asks']) {
        score_noise($n, -1);
    }
    $n['film'][] = [$n['beat'], $n['alarm'], round($n['vault'], 2), array_map(fn (array $m): array => [$m['st'], $m['at'], count($m['bags'])], $n['men']), array_map(fn (array $g): array => [$g['at'], $g['down'] === '' ? 0 : 1], $n['guards'])];       // for engine/mods/Replay.php
    score_after($n);
}

/** What follows from how things stand: the bells, the police, the end. Called after every beat and every answer. */
function score_after(array &$n): void
{
    foreach ($n['men'] as $i => $m) {
        if ($m['quirk'] === 'nerves' && $m['st'] === 'in' && $n['alarm'] >= 60 && ($m['orders'][0] ?? '') !== 'out') {
            $n['men'][$i]['orders'] = ['out'];
            score_say($n, "{$m['name']} looks at the ceiling, says \"Strategic withdrawal\", and goes.", 'bad');
        }
    }
    $in = array_filter($n['men'], fn ($m) => $m['st'] === 'in');
    if (!$n['bells'] && ($n['alarm'] >= 100 || $n['beat'] >= $n['end']) && ($in || array_filter($n['men'], fn ($m) => $m['st'] === 'wait'))) {
        $morning = $n['alarm'] < 100;
        $n['bells'] = $n['beat'] + MCC_SCORE_POLICE + (array_filter($n['men'], fn ($m) => $m['st'] === 'van') ? MCC_SCORE_WHEEL : 0);
        score_noise($n, 100);
        score_say($n, $morning ? 'The night has run out. The day men are at the door, and one of them has seen the lock. The bells go.' : 'Every bell in the building goes off at once.', 'bad');
        foreach ($n['men'] as $i => $m) {
            if ($m['st'] === 'wait') {
                $n['men'][$i]['st'] = 'out';           // nobody goes in after that
            } elseif ($m['st'] === 'in') {
                $n['men'][$i]['orders'] = ['out'];
            }
        }
        $n['asks'] = [];                               // whoever they were talking to has other things to think about now
        if ($in) {
            score_ask($n, 'bells', (int)array_key_first($in));
        }
    }
    if ($n['bells'] && $n['beat'] >= $n['bells'] && !$n['asks']) {
        foreach ($in as $i => $m) {
            score_ask($n, 'corner', $i);
        }
    }
    if (!$n['asks'] && !array_filter($n['men'], fn ($m) => in_array($m['st'], ['in', 'wait'], true))) {
        $n['done'] = true;
    }
}

/** One of them does the next thing on their list. */
function score_act(array &$n, array $p, int $i): void
{
    $m = &$n['men'][$i];
    if (!in_array($m['st'], ['in', 'wait'], true)) {
        return;
    }
    $m['from'] = $m['at'];
    if ($m['lose'] > 0) {
        $m['lose']--;
        return;
    }
    if ($m['st'] === 'wait') {
        $when = $m['when'];
        if (($when === 'cams' && $n['cams'] && $n['beat'] < 12) || ($when === 'vault' && !score_open($n) && $n['beat'] < 14) || (is_numeric($when) && $n['beat'] <= (int)$when + ($m['quirk'] === 'slow' ? 1 : 0)) || ($n['beat'] === 1 && $m['quirk'] === 'slow')) {
            return;
        }
        $way = $m['way'];
        $easy = $way === 'roof' || $way === 'low' || ($way === 'front' && in_array('uniform', $n['preps'], true)) || ($way === 'back' && array_intersect(['key', 'insider'], $n['preps'])) || in_array("way:{$way}", $n['open'], true);
        if (!$easy && !score_roll($n, $i, score_odds($n, $m, $way === 'front' ? 'nerve' : 'locks', MCC_SCORE_ODDS[$way === 'front' ? 'front' : 'l']))) {
            score_noise($n, 5);
            score_say($n, "{$m['name']} is still outside: " . ($way === 'front' ? 'the man at the door wants a name.' : 'the lock is having none of it.'), 'bad');
            return;
        }
        $n['open'][] = "way:{$way}";
        $m['st'] = 'in';
        $m['at'] = $m['from'] = $p['ways'][$way]['room'];
        score_say($n, "{$m['name']} is in, by " . lcfirst($p['ways'][$way]['name']) . '.');
        if ($m['quirk'] !== 'diver' || $way !== 'low') {
            return;
        }
    }
    while ($m['orders'] && score_over($n, $p, $m)) {
        array_shift($m['orders']);
    }
    $order = $m['orders'][0] ?? 'out';
    if ($order === 'out') {
        $best = null;
        foreach (score_ways_in($n['preps']) as $w) {
            if ($w === 'roof' && $m['quirk'] === 'heights') {
                continue;
            }
            $r = $p['ways'][$w]['room'];
            $route = $r === $m['at'] ? [] : score_route($n, $m['at'], $r, $m['round'] === '' ? [] : [$m['round']]);
            if (($r === $m['at'] || $route) && ($best === null || count($route) < count($best[1]))) {
                $best = [$w, $route];
            }
        }
        if ($best === null) {
            $m['round'] = '';
            return;
        }
        if (!$best[1]) {
            $m['st'] = 'out';
            $m['left'] = $best[0];
            $c = count($m['bags']);
            score_say($n, "{$m['name']} is out" . ($c > 0 ? ', with ' . $c . ($c === 1 ? ' bag.' : ' bags.') : '') . ($n['crown'] === "m{$i}" ? ($c > 0 ? ' And' : ', with') . " {$p['trophy'][0]} under one arm." : ($c > 0 ? '' : ', with empty hands.')), $c > 0 || $n['crown'] === "m{$i}" ? 'good' : '');
            return;
        }
        score_walk($n, $p, $i, $best[1][0]);
        return;
    }
    $to = score_where($n, $order);
    if ($m['at'] !== $to) {
        $route = score_route($n, $m['at'], $to, $m['round'] === '' ? [] : [$m['round']]) ?: score_route($n, $m['at'], $to);
        score_walk($n, $p, $i, $route[0]);
        return;
    }
    $m['round'] = '';
    if ($order === 'cams') {
        if (score_roll($n, $i, score_odds($n, $m, 'nerve', MCC_SCORE_ODDS['cams']))) {
            $n['cams'] = false;
            score_say($n, "{$m['name']} pulls the right plug. Every camera in the place goes to sleep.", 'good');
        } else {
            score_noise($n, 4);
            score_say($n, "{$m['name']} pulls a plug. It was the kettle.", 'bad');
        }
    } elseif ($order === 'vault') {
        $drill = in_array('drill', $n['preps'], true);
        if (score_roll($n, $i, score_odds($n, $m, 'locks', MCC_SCORE_ODDS['vault'] + ($drill ? 8 : 0)))) {
            $n['vault'] += 1 + ($drill || $m['quirk'] === 'bang' ? 1 : 0);
            score_noise($n, ($drill ? 2 : 0) + ($m['quirk'] === 'bang' ? 4 : 0) + ($m['quirk'] === 'talker' ? 1 : 0));
            score_say($n, score_open($n) ? "{$p['vault']['name']} swings open. {$m['name']} does not say anything. Nobody does." : "{$m['name']} is getting somewhere with " . lcfirst($p['vault']['name']) . '.', score_open($n) ? 'big' : '');
        } else {
            score_noise($n, 2);
            score_say($n, "{$m['name']} loses the count, and starts that wheel again.", 'bad');
        }
    } elseif ($to === $p['vault']['room'] && !score_open($n) && ($order === 'crown' || str_starts_with($order, 'take:'))) {
        return;                                        // in front of a shut door, holding somebody's coat
    } elseif (str_starts_with($order, 'take:')) {
        $k = score_best($n, $p, $to);
        if ($k !== null) {
            $n['left'][$k]--;
            $m['bags'][] = [$k, round($p['loot'][$k]['worth'] / $p['loot'][$k]['bags'], 2)];
            score_say($n, "{$m['name']} has a bag of it: " . lcfirst($p['loot'][$k]['name']) . '.', 'good');
        }
    } elseif ($order === 'crown') {
        if ($n['dry']) {
            $n['crown'] = 'gone';
        } else {
            score_ask($n, 'crown', $i);
        }
    }
}

/** The loot in a room worth the most to a bag, or null when there is none to be had. */
function score_best(array $n, array $p, string $room): ?int
{
    $best = null;
    foreach ($p['loot'] as $k => $l) {
        if ($l['room'] === $room && $n['left'][$k] > 0 && ($best === null || $l['worth'] / $l['bags'] > $p['loot'][$best]['worth'] / $p['loot'][$best]['bags'])) {
            $best = $k;
        }
    }
    return $best;
}

/** Whether there is nothing more to do about the order somebody is on. */
function score_over(array $n, array $p, array $m): bool
{
    $order = $m['orders'][0];
    $to = score_where($n, $order);
    $coming = array_filter($n['men'], fn ($o) => in_array($o['st'], ['in', 'wait'], true) && in_array('vault', $o['orders'], true));
    if (str_starts_with($order, 'take:')) {
        return count($m['bags']) >= score_carry($m) || score_best($n, $p, $to) === null || ($to === $p['vault']['room'] && !score_open($n) && !$coming);
    }
    if (str_starts_with($order, 'watch:')) {
        return !array_filter($n['men'], fn ($o) => in_array($o['st'], ['in', 'wait'], true) && !str_starts_with($o['orders'][0] ?? 'out', 'watch:') && ($o['orders'][0] ?? 'out') !== 'out');
    }
    return match ($order) {
        'cams' => !$n['cams'],
        'vault' => score_open($n),
        'crown' => $n['crown'] !== 'there' || ($to === $p['vault']['room'] && !score_open($n) && !$coming),
        default => false,
    };
}

/** Through a door into the next room, or stopped at it. */
function score_walk(array &$n, array $p, int $i, string $next): void
{
    $m = &$n['men'][$i];
    $pair = score_pair($m['at'], $next);
    $kind = score_shut($n, $pair);
    if ($next === $p['vault']['room'] && $kind !== '' && $n['dry']) {
        $n['open'][] = $pair;
        return;
    }
    if ($kind === '') {
        $m['at'] = $next;
        return;
    }
    if (score_roll($n, $i, score_odds($n, $m, 'locks', MCC_SCORE_ODDS[$kind] + ($kind === 's' && in_array('drill', $n['preps'], true) ? 14 : 0)))) {
        $n['open'][] = $pair;
        score_say($n, "{$m['name']} has the door open: {$p['rooms'][$m['at']]['name']} to {$p['rooms'][$next]['name']}.");
    } else {
        score_ask($n, 'door', $i, $pair);
    }
}

// ---- being asked

/**
 * What can be done about an ask: key => ['label', 'hint', 'chance', 'skill', 'win' => effects, 'lose' => effects, 'say' => [win, lose]].
 * The first is always something anybody may do.
 */
function score_choices(array $n, array $ask): array
{
    $p = score_place($n['job']);
    $m = $n['men'][$ask['man']];
    $can = fn (string $label, string $skill, int $base, array $win, array $lose, string $yes, string $no, string $hint): array => ['label' => $label, 'skill' => $skill, 'chance' => $base >= 100 ? 100 : score_odds($n, $m, $skill, $base), 'win' => $win, 'lose' => $lose, 'say' => [$yes, $no], 'hint' => $hint];
    $uniform = in_array('uniform', $n['preps'], true);
    if ($ask['kind'] === 'event') {
        $out = [];
        foreach (score_event($n, $ask['about'])['ways'] as $k => $w) {
            $out[$k] = $can($w['label'], $w['skill'], $w['odds'], $w['do'][0], $w['do'][1], $w['say'][0], $w['say'][1], '');
        }
        return $out;
    }
    if ($ask['kind'] === 'meet') {
        $g = $n['guards'][(int)$ask['about']]['name'];
        $out = ['hide' => $can('Hide', 'feet', 66 + ($m['quirk'] === 'dark' ? 8 : 0), ['calm' => 3], ['a' => 16, 'calm' => 2], "{$g} goes by, near enough to touch.", "{$g} stops. A lamp comes round, and finds a shoe with a foot in it.", 'They walk on, or they see you'),
            'talk' => $can($uniform ? 'Be the staff' : 'Talk', 'nerve', 50 + ($uniform ? 18 : 0) + ($m['quirk'] === 'gentle' ? 8 : 0), ['a' => -2, 'calm' => 6], ['a' => 19, 'calm' => 2], "{$g} says good night, and means it.", "{$g} asks one more question, and it is the right one.", 'If it works they will leave you alone a good while'),
            'back' => $can('Back out', 'feet', 86, ['t' => 1, 'back' => 1, 'calm' => 2], ['a' => 8, 't' => 1, 'back' => 1, 'calm' => 2], 'Back round the corner, not breathing, until the steps have gone.', "Back round the corner, and into a fire bucket.", 'Costs a beat')];
        if ($m['quirk'] === 'proud') {
            unset($out['hide']);
        }
        if ($m['quirk'] !== 'gentle') {
            $out['hit'] = $can('Put them down', 'hands', 60, ['down' => 1, 'a' => 3], ['a' => 22, 'x' => 1, 'calm' => 2], "{$g} is lowered to the floor, almost kindly, and will not be walking round any more tonight.", "{$g} has been hit before, by better, and hits back.", 'Out of it for the night, or you are hurt');
        }
        if ($m['bags']) {
            $out['pay'] = $can('Give them a bag', '', 100, ['d' => 1, 'calm' => 50], [], "{$g} looks at the bag, and then at the ceiling. \"I never saw it so quiet,\" {$g} says.", '', 'Your lightest one. They have seen nobody');
        }
        return $out;
    }
    if ($ask['kind'] === 'door') {
        $steel = $p['doors'][$ask['about']] === 's';
        $out = ['again' => $can('Try it again', 'locks', MCC_SCORE_ODDS[$steel ? 's' : 'l'] + 6, ['open' => 1], ['a' => 4, 't' => 1], 'There. It only wanted to be asked twice.', 'No. It costs you a quarter of an hour and a good pick.', 'Quiet'),
            'force' => $can('Put a shoulder to it', 'hands', $steel ? 44 : 70, ['open' => 1, 'a' => 8], ['a' => 13, 'x' => $steel ? 1 : 0], 'It goes, with a noise like a dropped tray.', $steel ? 'It is steel. You are not.' : 'It holds. The whole building has heard you ask.', 'Loud either way')];
        if (in_array('drill', $n['preps'], true)) {
            $out['drill'] = $can('Use the drill', '', 100, ['open' => 1, 'a' => 9], [], 'The drill goes through it like a dull story, and about as quietly.', '', 'Certain, and not quiet');
        }
        $order = $m['orders'][0] ?? 'out';
        $to = $order === 'out' ? $p['ways']['front']['room'] : score_where($n, $order);
        if ($to !== '' && score_route($n, $m['at'], $to, [$ask['about']])) {
            $out['round'] = $can('Find another way round', '', 100, ['round' => 1], [], 'There is always another way round. It is always longer.', '', 'Leaves this door shut');
        }
        return $out;
    }
    if ($ask['kind'] === 'cam') {
        return ['wait' => $can('Wait for it to turn', 'feet', 80, ['t' => 1], ['a' => 8], 'It looks left. You go right.', 'It looked back.', 'Costs a beat'),
            'walk' => $can('Walk as if you belong', 'nerve', 64, [], ['a' => 11], 'Somewhere a man looks at a small grey picture of somebody with every right to be there.', 'Nobody who belongs here walks like that.', 'Costs nothing if it works'),
            'cut' => $can('Go for the wire', 'locks', 58, ['c' => 1, 'a' => 2], ['a' => 12], 'One snip, and the whole place shuts its eyes.', 'It was the bell for the maid.', 'All the cameras, for good'),
            'dash' => $can('Run through', '', 100, ['a' => 6], [], 'A blur, on a tape. They will slow it down tomorrow. It will still be a blur.', '', 'They get a picture of your back')];
    }
    if ($ask['kind'] === 'crown') {
        $t = $p['trophy'][0];
        return ['lift' => $can('Lift it, slowly', 'locks', 66, ['crown' => 1], ['crown' => 1, 'a' => 16], "It comes up without a sound. {$t}. It is smaller than in the pictures, and heavier.", "You have it. There was a hair across the back of it, and now there is not.", 'You have it either way. The question is who knows'),
            'grab' => $can('Take it and go', '', 100, ['crown' => 1, 'a' => 20], [], "Glass, and then {$t}, and then a bell a long way off that does not stop.", '', 'Certain, and loud'),
            'leave' => $can('Leave it where it is', '', 100, ['crown' => -1], [], 'You look at it for as long as you can afford. You leave it. You will be back, you tell it.', '', '')];
    }
    if ($ask['kind'] === 'bells') {
        return ['out' => $can('Everybody out, now', '', 100, [], [], 'Nobody has to be told twice.', '', ($n['bells'] - $n['beat']) . ' beats until the street is full'),
            'more' => $can('One more armful each', '', 100, ['armful' => 1], [], 'Everybody grabs what is nearest. It takes a moment. You do not have many of those.', '', 'A bag for each of you with a hand free and something to take. Costs everyone a beat'),
            'hold' => $can('Somebody hold the front door', 'hands', 60, ['hold' => 2], ['x' => 1], 'A bench, a bookcase and a shoulder. That is two more beats.', 'The door wins.', 'Two more beats, or somebody is hurt')];
    }
    return ['window' => $can('Out of a window', 'feet', 62, ['away' => 1], ['caught' => 1], 'You leave everything, and go. There is an awning. God bless awnings.', 'There is no awning.', 'Lose what you are carrying, keep yourself'),
        'talk' => $can($uniform ? 'Report to the inspector' : 'Raise your hat and walk', 'nerve', $uniform ? 56 : 40, ['away' => 2], ['caught' => 1], '"They went that way," you say. "All of them. Hurry." They hurry. You go the other way, with your bags.', '"Do you work here?" says the inspector. It is such a simple question.', 'Keep everything, or nothing'),
        'fight' => $can('Go through them', 'hands', 48, ['away' => 2, 'a' => 0], ['caught' => 1, 'x' => 1], 'Four of them in a doorway. And then you, on the other side of it, still holding the bags.', 'There were six of them.', 'Keep everything, or be caught and hurt'),
        'give' => $can('Put your hands up', '', 100, ['caught' => 1], [], 'You put down the bags. You put up your hands. Somebody has to be the one they catch, and it lets the others go.', '', 'They stop looking so hard for everybody else')];
}

/** What a choice comes to. $i is who it happened to. */
function score_do(array &$n, int $i, array $do, array $ask): void
{
    $p = score_place($n['job']);
    $m = &$n['men'][$i];
    foreach ($do as $k => $v) {
        switch ($k) {
            case 'a': score_noise($n, $v); break;
            case 't': $m['lose'] += $v; break;
            case 'x':
                if ($v > 0 && !$m['hurt']) {
                    $m['hurt'] = 1;
                    $n['hurt']++;
                }
                break;
            case 'd':
                if ($m['bags']) {
                    usort($m['bags'], fn ($a, $b) => $b[1] <=> $a[1]);
                    array_pop($m['bags']);
                }
                break;
            case 'g': $n['extra'] += $v; break;
            case 'f': $n['extra'] -= $v; break;
            case 'c': $n['cams'] = false; break;
            case 'o': $n['open'][] = score_pair($v[0], $v[1]); break;
            case 'v': $n['vault'] += $v; break;
            case 'h': $n['heat'] += $v; break;
            case 'l': $n['later'][] = [$v, $i]; break;
            case 'z':
                $near = null;
                foreach ($n['guards'] as $g => $x) {
                    $far = $x['at'] === $m['at'] ? 0 : count(score_path($p, $m['at'], $x['at']));
                    $near = $x['down'] === '' && ($near === null || $far < $near[1]) ? [$g, $far] : $near;
                }
                if ($near !== null) {
                    $n['guards'][$near[0]]['down'] = 'gone';
                }
                break;
            case 'down': $n['guards'][(int)$ask['about']]['down'] = 'hit'; $n['hit'] = true; break;
            case 'calm': $m['calm'] = $n['beat'] + $v; break;
            case 'back': $m['at'] = $m['from'] !== '' ? $m['from'] : $m['at']; break;
            case 'open': $n['open'][] = $ask['about']; break;
            case 'round': $m['round'] = $ask['about']; break;
            case 'crown':
                $n['crown'] = $v > 0 ? 'm' . $i : 'left';
                break;
            case 'hold': $n['bells'] += $v; break;
            case 'armful':
                foreach ($n['men'] as $j => $o) {
                    $b = $o['st'] === 'in' && count($o['bags']) < score_carry($o) && ($o['at'] !== $p['vault']['room'] || score_open($n)) ? score_best($n, $p, $o['at']) : null;
                    if ($b !== null) {
                        $n['left'][$b]--;
                        $n['men'][$j]['bags'][] = [$b, round($p['loot'][$b]['worth'] / $p['loot'][$b]['bags'], 2)];
                    }
                    $n['men'][$j]['lose'] += $o['st'] === 'in' ? 1 : 0;
                }
                break;
            case 'away':
                $m['st'] = 'out';
                $m['left'] = 'luck';
                if ($v === 1) {
                    $m['bags'] = [];
                    $n['crown'] = $n['crown'] === 'm' . $i ? 'left' : $n['crown'];
                }
                break;
            case 'caught':
                $m['st'] = 'caught';
                $m['bags'] = [];
                $n['crown'] = $n['crown'] === 'm' . $i ? 'left' : $n['crown'];
                break;
        }
    }
}

/** Answer the ask at the head of the line. */
function score_answer(array &$n, string $key): void
{
    $ask = array_shift($n['asks']);
    $c = score_choices($n, $ask)[$key];
    $i = $ask['man'];
    $ok = score_roll($n, $i, $c['chance']);
    $who = $n['men'][$i]['name'];
    score_do($n, $i, $c[$ok ? 'win' : 'lose'], $ask);
    $n['log'][] = [$n['beat'], ($ok ? $c['say'][0] : $c['say'][1]), $ok ? ($c['chance'] >= 100 ? '' : 'good') : 'bad', $who, $c['label'], $c['chance']];
    score_after($n);
}

/** What somebody does who is not there to be asked: their standing order when it fits, or else the first choice. */
function score_standing(array $n, array $ask, string $stand): string
{
    $c = score_choices($n, $ask);
    if ($ask['kind'] === 'meet' && isset($c[$stand])) {
        return $stand;
    }
    return match ($ask['kind']) {
        'event' => (string)array_key_last($c),
        default => (string)array_key_first($c),
    };
}

// ---- before and after

/** What the plan comes to if nothing goes wrong: ['rows' => man => [beat => room or ''], 'guards' => ..., 'clash', 'beats', 'bags', 'vault' => beat]. $guards: the ones whose rounds are known. */
function score_forecast(array $n, array $guards, bool $eyes): array
{
    $n['dry'] = true;
    $n['clash'] = [];
    $n['alarm'] = 0;
    $n['guards'] = array_intersect_key($n['guards'], array_flip($guards));
    $n['cams'] = $eyes;
    $out = ['rows' => [], 'guards' => [], 'vault' => 0];
    while (!$n['done'] && $n['beat'] < 40) {
        score_step($n);
        foreach ($n['men'] as $i => $m) {
            $out['rows'][$i][$n['beat']] = $m['st'] === 'in' ? $m['at'] : $m['st'];
        }
        foreach ($n['guards'] as $k => $g) {
            $out['guards'][$k][$n['beat']] = $g['down'] === '' ? $g['at'] : '';
        }
        if ($out['vault'] === 0 && score_open($n)) {
            $out['vault'] = $n['beat'];
        }
    }
    return $out + ['clash' => $n['clash'], 'beats' => $n['beat'], 'late' => (bool)array_filter($n['men'], fn ($m) => in_array($m['st'], ['in', 'wait'], true)), 'bags' => array_sum(array_map(fn ($m) => count($m['bags']), $n['men']))];
}

/** Orders for somebody who has not been given any, from what each of them is good at. $skills: slot => [locks, nerve, hands, feet]. */
function score_suggest(string $job, array $skills, array $preps, bool $car, ?array $known = null, array $players = []): array
{
    $p = score_place($job);
    $v = $p['vault']['room'];
    $crown = $p['at'] === $v ? ['crown'] : [];
    $side = array_values(array_filter(array_unique(array_column($p['loot'], 'room')), fn (string $r): bool => $r !== $v && ($known === null || in_array($r, $known, true))));
    $worth = fn (string $r): int => array_sum(array_map(fn ($l) => $l['room'] === $r ? $l['worth'] : 0, $p['loot']));
    usort($side, fn ($a, $b) => $worth($b) <=> $worth($a));
    $eyes = $known === null || in_array($p['desk'], $known, true) ? ['cams'] : [];
    $quiet = array_intersect(['key', 'insider'], $preps) || !in_array('uniform', $preps, true) ? 'back' : 'front';
    $left = $skills;
    $pick = function (int $k) use (&$left): int {
        uasort($left, fn ($a, $b) => $b[$k] <=> $a[$k]);
        $i = (int)array_key_first($left);
        unset($left[$i]);
        return $i;
    };
    $out = [];
    if ($car && count($skills) >= 4) {               // somebody hired minds the car, if there is anybody hired
        $drive = array_diff_key($left, array_flip($players)) ?: $left;
        uasort($drive, fn ($a, $b) => array_sum($a) <=> array_sum($b));
        $i = (int)array_key_first($drive);
        unset($left[$i]);
        $out[$i] = ['way' => 'back', 'when' => '0', 'orders' => ['van']];
    }
    $locks = $pick(0);
    if (count($skills) === 1) {
        return [$locks => ['way' => $quiet, 'when' => '0', 'orders' => [...$eyes, 'vault', "take:{$v}", ...($crown ?: []), 'out']]];
    }
    $out[$locks] = ['way' => $quiet, 'when' => $eyes ? '2' : '0', 'orders' => ['vault', ...$crown, "take:{$v}", 'out']];
    if ($left) {
        $out[$pick(1)] = ['way' => $quiet, 'when' => '0', 'orders' => [...$eyes, ...($crown || ($known !== null && !in_array($p['at'], $known, true)) ? [] : ['crown']), ...($side ? ["take:{$side[0]}"] : []), "take:{$v}", 'out']];
    }
    if ($left) {
        $out[$pick(2)] = ['way' => $quiet, 'when' => '4', 'orders' => ["take:{$v}", 'out']];
    }
    if ($left) {
        $out[$pick(3)] = ['way' => $quiet, 'when' => '3', 'orders' => [...array_map(fn ($r) => "take:{$r}", array_slice($side, 1, 2)), 'out']];
    }
    return $out;
}

/** What they got away with: ['worth' => percent of the haul, 'bags' => [[loot, worth], ...] kept, 'dropped' => how many, 'crown' => bool, 'caught' => slots]. */
function score_haul(array $n, int $lose = 0): array
{
    $bags = array_merge(...array_values(array_map(fn ($m) => $m['st'] === 'out' ? $m['bags'] : [], $n['men'])));
    usort($bags, fn ($a, $b) => $b[1] <=> $a[1]);
    $keep = max(0, min(count($bags), MCC_SCORE_CARS[$n['car']] ?? 6));
    $keep -= intdiv($keep * $lose + 99, 100);
    $kept = array_slice($bags, 0, max(0, $keep));
    return ['bags' => $kept, 'worth' => (float)max(0, array_sum(array_column($kept, 1)) + ($kept || $lose === 0 ? $n['extra'] : 0)), 'dropped' => count($bags) - count($kept), 'crown' => $n['crown'][0] === 'm' && $lose < 60, 'caught' => array_keys(array_filter($n['men'], fn ($m) => $m['st'] === 'caught'))];
}
