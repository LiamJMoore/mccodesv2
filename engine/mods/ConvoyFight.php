<?php
declare(strict_types=1);

/**
 * LMCodes: a hold-up on the road, from the first sight of it to the end. Nothing here touches the database: a hold-up is one
 * array ($s), and convoy_turn() moves it on, given what each side does. Both choose at once, and neither is told what the other
 * chose until it is done. Nobody's level or strength is asked for anywhere in this file.
 *
 * THE COLUMN is one, two or three lorries, in order. The goods are in some of them. A lorry with nothing in it is a decoy, and has
 * stones under the sheet. One may have a man in the back. THE PARTY has chosen a trick to stop them with, and stands either
 * ahead of the column or behind it.
 *
 *   1 STOP   The party lets some lorries by, or none, and stops the next. The column pulls up, drives at it, or turns round.
 *            Standing ahead is good against driving through, standing behind against turning round.
 *   2 LOOK   The party opens one lorry, or leans on a driver. The column keeps quiet, sends the man in the back, or has one lorry slip off.
 *            How a lorry sits on its springs says something about what is in it. Whoever is leaned on may say what they were told to say.
 *   3 TAKE   The party fills its bags and goes, drives the lorry away, or fills its bags and opens another. The column sits still,
 *            goes for them while their hands are full, or throws away the keys. A lorry driven off cannot be rushed; a lorry without
 *            keys cannot be driven; and nobody can throw away a bag that is full.
 *
 * NERVE is what each side has to begin with, and a side with none left is gone. It is lost by being made a fool of: opening a
 * lorry full of stones, being met by a man with a gun, being caught slipping away. The CLOCK is the turns until somebody comes along.
 */
const MCC_CONVOY_TRICKS = [                // name, percent of the time a lorry gets through it, what it is, what the column sees
    'tree' => ['A tree across the road', 6, 'Hardest to drive through. It is heard going down, and somebody comes a turn sooner.', 'There is a tree across the road, and the cut end of it is white.'],
    'nails' => ['Nails', 20, 'Nobody sees them, unless somebody rides ahead. A lorry on four flat tyres cannot be driven away, by anybody.', 'There is nothing on the road at all.'],
    'car' => ['A car with its bonnet up', 28, 'They pull up close to it before they think, and have no room to turn, unless somebody rode ahead.', 'There is a car with its bonnet up, and somebody waving.'],
    'lamp' => ['A constable with a lamp', 36, 'The easiest to drive at, if they dare. But nobody closes up and gets ready for a constable.', 'There is a lamp swinging in the road, and a helmet above it.'],
];
const MCC_CONVOY_POSTS = ['ahead' => ['Ahead of them', 'Harder to drive through'], 'behind' => ['Behind them', 'Nobody turns round, and nobody slips off']];
const MCC_CONVOY_BAG = 60;                 // percent of what is in a lorry that goes in the bags
const MCC_CONVOY_STOPS = ['brake' => 'Pull up, close together, and wait', 'gun' => 'Drive straight at it', 'back' => 'The last one turns round and goes'];
const MCC_CONVOY_LOOKS = ['calm' => 'Say nothing', 'man' => 'The man in the back, when the sheet moves', 'slip' => 'A lorry they are not looking at slips off'];
const MCC_CONVOY_TAKES = ['sit' => 'Hands up, and look at their boots', 'rush' => 'Go for them while their hands are full', 'keys' => 'Throw the keys in the ditch'];
const MCC_CONVOY_READS = ['low' => 'The one that sits lowest', 'ask' => 'Lean on a driver first', 'first' => 'The first', 'last' => 'The last'];
const MCC_CONVOY_ENDS = ['bag' => 'Fill the bags and go', 'drive' => 'Drive the lorry away', 'more' => 'Fill the bags, and open another'];

/**
 * A hold-up as it begins. $cars: 1 to 3 => ['load' => percent of everything, 'man' => 0 or 1, 'road', 'nerve' => the driver's, 'heavy' => 0 or 1].
 * $r, the party: 'trick', 'post', 'cut', 'read', 'end'. $with: 'road', 'ahead' (somebody rides ahead, or has been warned), 'lie' (the lorry
 * drivers point to), 'cn' and 'rn' (points on nerve), 'dark', 'fog', 'heavy' (percent more).
 */
function convoy_fight(array $cars, array $r, array $with): array
{
    $place = MCC_CONVOY_ROADS[$with['road']];
    $dark = $with['dark'] ? 10 : 0;
    $sure = max(5, 38 + $place['eyes'] - $dark - ($with['fog'] ? 15 : 0));
    foreach ($cars as $i => $c) {
        $low = $c['load'] > 0;
        $cars[$i] += ['st' => 'on', 'low' => (random_int(1, 100) <= intdiv(100 + $sure, 2)) === $low ? 1 : 0];
    }
    $brave = array_sum(array_column($cars, 'nerve')) / max(1, count($cars));
    $s = ['k' => 'stop', 'turn' => 0, 'road' => $with['road'], 'clock' => $place['clock'], 'cars' => $cars, 'trick' => $r['trick'], 'post' => $r['post'], 'ahead' => $with['ahead'] ? 1 : 0, 'lie' => $with['lie'],
        'nc' => max(1, min(6, 2 + (int)round($brave / 2) + $with['cn'])), 'nr' => max(1, min(6, 4 + $with['rn'])), 'open' => 0, 'told' => 0, 'bag' => 0, 'keys' => 1, 'sat' => 0, 'over' => '', 'hurt' => 0, 'broke' => 0, 'by' => 0,
        'flat' => 0, 'dark' => $with['dark'] ? 1 : 0, 'fog' => $with['fog'] ? 1 : 0, 'log' => []];
    if ($r['trick'] === 'tree') {
        $s['clock'] = max(2, $s['clock'] - 1);
    }
    convoy_note($s, 'see_' . $r['trick'] . ($s['ahead'] ? '_known' : ''));
    return $s;
}

/** Whether a party's plan makes sense: null, or why not. */
function convoy_party_wrong(array $r): ?string
{
    return isset(MCC_CONVOY_TRICKS[$r['trick'] ?? ''], MCC_CONVOY_POSTS[$r['post'] ?? ''], MCC_CONVOY_READS[$r['read'] ?? ''], MCC_CONVOY_ENDS[$r['end'] ?? '']) && in_array($r['cut'] ?? 0, [1, 2, 3], true) ? null : 'Those orders do not make sense.';
}

/** Something to remember about a turn: what happened, which lorry, and a figure. The words are put to it when it is read, by convoy_told(). */
function convoy_note(array &$s, string $what, int $car = 0, int $n = 0): void
{
    $s['log'][] = [$s['turn'], $what, $car, $n, random_int(0, 5)];
}

/** Lorries that are stopped and not yet opened. */
function convoy_held(array $s): array
{
    return array_keys(array_filter($s['cars'], fn (array $c): bool => $c['st'] === 'held'));
}

/** How often in a hundred a lorry gets through, if it is this one they stop. Both sides are shown it as they would guess it. */
function convoy_gun(array $s, int $car, bool $post = true): int
{
    $p = MCC_CONVOY_ROADS[$s['road']];
    $c = $s['cars'][$car];
    return max(3, min(85, MCC_CONVOY_TRICKS[$s['trick']][1] + $p['gun'] - $p[$s['trick']] + 5 * ($c['road'] - 1) + ($c['heavy'] ? 10 : 0) + ($s['ahead'] ? 10 : 0) + ($post ? ($s['post'] === 'behind' ? 12 : -14) : -1)));
}

/** How often in a hundred going for them works. */
function convoy_rush(array $s, bool $more = false): int
{
    $man = array_filter($s['cars'], fn (array $c): bool => $c['man'] && $c['st'] !== 'gone') ? 15 : 0;
    return max(10, min(85, 30 + 10 * ($s['nc'] - $s['nr']) + $man + ($more ? 20 : 0)));
}

/** What the party can do now: key => [label, what comes of it]. Only what they can see. */
function convoy_moves_r(array $s): array
{
    $n = count($s['cars']);
    $out = [];
    if ($s['k'] === 'stop') {
        foreach (range(1, $n) as $i) {
            $out["cut{$i}"] = $i === 1 ? ['Stop the first', $n > 1 ? 'And so all of them' : ''] : ['Let ' . ($i === 2 ? 'one' : 'two') . ' by, stop ' . ($i === $n ? 'the last' : 'the second'), 'Whatever is in ' . ($i === 2 ? 'the first' : 'the first two') . ' is gone'];
        }
    } elseif ($s['k'] === 'look') {
        foreach (convoy_held($s) as $i) {
            $out["open{$i}"] = ['Open the ' . convoy_nth($i), ($s['cars'][$i]['low'] ? 'Low on its springs' : 'Rides high') . ($s['told'] === $i ? '. The driver says this one' : '')];
        }
        $s['told'] || $out['ask'] = ['Lean on a driver', 'It takes a turn, and they may tell you anything'];
    } else {
        $c = $s['cars'][$s['open']];
        $out['bag'] = ['Fill the bags and go', intdiv($c['load'] * MCC_CONVOY_BAG, 100) . '% of everything, unless they go for you'];
        if ($s['keys'] && $s['flat'] !== $s['open']) {
            $out['drive'] = ['Drive it away', $c['load'] . '%, unless there are no keys'];
        }
        if (convoy_held($s)) {
            $out['more'] = ['Fill the bags, and open another', 'It takes a turn, and your hands are full'];
        }
    }
    if ($s['k'] !== 'stop') {
        $out['go'] = ['Leave', $s['bag'] > 0 ? "With {$s['bag']}%" : 'With nothing'];
    }
    return $out;
}

/** What the column can do now: key => [label, what comes of it]. */
function convoy_moves_c(array $s): array
{
    $out = [];
    if ($s['k'] === 'stop') {
        $out['brake'] = ['Pull up', $s['trick'] === 'lamp' && !$s['ahead'] ? 'Close together, engines running. It may only be a constable' : 'Close together, lamps on. You have more nerve that way, and they have less time'];
        $odds = array_map(fn (int $i): int => convoy_gun($s, $i, false), array_keys($s['cars']));
        $out['gun'] = ['Drive at it', 'About ' . (int)(round(array_sum($odds) / count($odds) / 5) * 5) . ' in 100, better if they are standing behind you'];
        $can = convoy_room($s);
        $out['back'] = [count($s['cars']) > 1 ? 'The last one turns round' : 'Turn round', $can ? 'It gets away, unless they are standing behind you' : 'There is no room here for that. It will look foolish'];
    } elseif ($s['k'] === 'look') {
        $out['calm'] = ['Say nothing', 'If they open a load of stones, that is one up to you'];
        $man = array_keys(array_filter($s['cars'], fn (array $c): bool => $c['man'] === 1 && $c['st'] === 'held'));
        $out['man'] = $man ? ['The man in the back', 'He is in the ' . convoy_nth($man[0]) . '. If it is another they open, they will find him'] : ['Shout for a man who is not there', 'It works on people who are only talking'];
        foreach (convoy_held($s) as $i) {
            if (count(convoy_held($s)) > 1) {
                $out["slip{$i}"] = ['The ' . convoy_nth($i) . ' slips off', ($s['cars'][$i]['load'] > 0 ? $s['cars'][$i]['load'] . '% is in it' : 'Nothing is in it') . '. Not if it is the one they open'];
            }
        }
    } else {
        $out['sit'] = ['Hands up', 'And look at their boots. Somebody may know them again'];
        $out['rush'] = ['Go for them', 'About ' . convoy_rush($s) . ' in 100 while their hands are full, and more if they are greedy. If it goes wrong they take the lot'];
        if ($s['keys'] && $s['flat'] !== $s['open']) {
            $out['keys'] = ['Throw the keys away', 'Nobody drives it anywhere. It does nothing about their bags'];
        }
    }
    return $out;
}

/** Whether there is room to turn a lorry round. Somebody who rides ahead gives them time to. */
function convoy_room(array $s): bool
{
    return $s['ahead'] || (MCC_CONVOY_ROADS[$s['road']]['back'] && $s['trick'] !== 'car');
}

function convoy_nth(int $i): string
{
    return ['', 'first', 'second', 'third'][$i] ?? 'last';
}

/** Play one turn. A move that is not there is the dullest one that is. */
function convoy_turn(array &$s, string $r, string $c): void
{
    $rs = convoy_moves_r($s);
    $cs = convoy_moves_c($s);
    $r = isset($rs[$r]) ? $r : (string)array_key_first($rs);
    $c = isset($cs[$c]) ? $c : (string)array_key_first($cs);
    $s['turn']++;
    $s['moves'][] = [$s['k'], $r, $c];
    match ($s['k']) {
        'stop' => convoy_turn_stop($s, (int)substr($r, 3), $c),
        'look' => convoy_turn_look($s, $r, $c),
        default => convoy_turn_take($s, $r, $c),
    };
    if ($s['over'] === '') {
        convoy_settled($s);
    }
}

function convoy_turn_stop(array &$s, int $cut, string $c): void
{
    $last = array_key_last($s['cars']);
    $s['by'] = $cut - 1;
    foreach ($s['cars'] as $i => $_) {
        $s['cars'][$i]['st'] = $i < $cut ? 'gone' : 'held';
    }
    $s['flat'] = $s['trick'] === 'nails' ? $cut : 0;
    $cut > 1 && convoy_note($s, 'by', $cut, $cut - 1);
    if ($c === 'gun') {
        if (random_int(1, 100) <= convoy_gun($s, $cut)) {
            foreach (convoy_held($s) as $i) {
                $s['cars'][$i]['st'] = 'gone';
            }
            convoy_note($s, 'gun_yes', $cut);
            $s['over'] = 'through';
            return;
        }
        $s['broke'] = $cut;
        $s['nc'] -= 2;
        convoy_note($s, 'gun_no', $cut);
    } elseif ($c === 'back') {
        $can = convoy_room($s) && $s['post'] !== 'behind' && ($last > $cut || random_int(1, 100) <= 45);
        if ($can) {
            $s['cars'][$last]['st'] = 'gone';
            convoy_note($s, 'back_yes', $last);
        } else {
            $s['nc']--;
            convoy_note($s, $s['post'] === 'behind' ? 'back_met' : 'back_no', $last);
        }
    } else {
        if ($s['trick'] !== 'lamp' || $s['ahead']) {
            $s['nc'] = min(6, $s['nc'] + 1);
        }
        $s['clock'] = max(1, $s['clock'] - 1);
        convoy_note($s, $s['trick'] === 'lamp' && !$s['ahead'] ? 'brake_lamp' : 'brake', $cut);
    }
    $s['k'] = 'look';
}

function convoy_turn_look(array &$s, string $r, string $c): void
{
    $slip = str_starts_with($c, 'slip') ? (int)substr($c, 4) : 0;
    $man = array_keys(array_filter($s['cars'], fn (array $x): bool => $x['man'] === 1 && $x['st'] === 'held'))[0] ?? 0;
    $open = str_starts_with($r, 'open') ? (int)substr($r, 4) : 0;
    $s['clock']--;
    if ($slip && $slip !== $open) {
        if (random_int(1, 100) <= ($s['post'] === 'behind' ? 30 : ($open ? 90 : 60))) {
            $s['cars'][$slip]['st'] = 'gone';
            convoy_note($s, 'slip_yes', $slip);
        } else {
            $s['nc']--;
            convoy_note($s, 'slip_no', $slip);
        }
    } elseif ($slip) {
        $s['nc']--;
        convoy_note($s, 'slip_met', $slip);
    }
    if ($r === 'go') {
        $s['over'] = 'away';
        convoy_note($s, 'go', 0, $s['bag']);
        return;
    }
    if ($r === 'ask') {
        $held = convoy_held($s);
        if (!$held) {
            return;
        }
        $full = array_values(array_filter($held, fn (int $i): bool => $s['cars'][$i]['load'] > 0));
        $who = $held[random_int(0, count($held) - 1)];
        $tells = random_int(1, 100) <= max(10, 78 - 12 * $s['cars'][$who]['nerve'] + 5 * ($s['nr'] - $s['nc']));
        $lie = in_array($s['lie'], $held, true) ? $s['lie'] : $held[random_int(0, count($held) - 1)];
        $s['told'] = $tells && $full ? $full[random_int(0, count($full) - 1)] : $lie;
        convoy_note($s, 'told', $who, $s['told']);
        if ($c === 'man') {
            $s['nr'] -= $man ? 2 : 1;
            $man && $s['cars'][$man]['man'] = 0;
            convoy_note($s, $man ? 'man_ask' : 'man_shout', $man);
        }
        return;
    }
    if ($c === 'man' && $man === $open) {                  // the sheet comes back, and there he is
        $s['cars'][$open]['man'] = 0;
        $s['nr'] -= $s['cars'][$open]['load'] > 0 ? 2 : 3; // stones, and a gun
        convoy_note($s, 'man_yes', $open);
        return;
    }
    if ($c === 'man') {
        $s['nc']--;
        $man && $s['cars'][$man]['man'] = 0;
        convoy_note($s, $man ? 'man_no' : 'man_none', $man ?: $open);
    }
    if ($s['cars'][$open]['load'] < 1) {
        $s['cars'][$open]['st'] = 'empty';
        $s['nr']--;
        $s['clock']--;                                     // it takes a while to be sure that it is only stones
        convoy_note($s, 'stones', $open);
        return;
    }
    if ($s['cars'][$open]['man']) {                        // he was told to keep still, and is taken for a parcel, and then not
        $s['cars'][$open]['man'] = 0;
        convoy_note($s, 'man_kept', $open);
    }
    $s['cars'][$open]['st'] = 'open';
    $s['open'] = $open;
    $s['k'] = 'take';
    $s['clock']++;                                         // looking is quick when it is the right one
    convoy_note($s, 'found', $open, $s['cars'][$open]['load']);
}

function convoy_turn_take(array &$s, string $r, string $c): void
{
    $i = $s['open'];
    $load = $s['cars'][$i]['load'];
    $bags = intdiv($load * MCC_CONVOY_BAG, 100);
    $s['sat'] += $c === 'sit' ? 1 : 0;
    if ($c === 'keys') {
        $s['keys'] = 0;
    }
    if ($r === 'go') {
        $s['over'] = 'away';
        convoy_note($s, 'go', 0, $s['bag']);
        return;
    }
    if ($r === 'drive') {
        if ($c === 'keys') {
            $s['clock']--;
            convoy_note($s, 'drive_keys', $i);
            return;
        }
        if ($c === 'rush' && random_int(1, 100) <= 20) {
            convoy_note($s, 'drive_rush', $i);
            $s['over'] = 'beaten';
            return;
        }
        if ($c === 'rush') {
            $s['nc']--;
        }
        $s['bag'] += $load;
        $s['cars'][$i] = ['load' => 0, 'st' => 'taken'] + $s['cars'][$i];
        $s['over'] = 'away';
        convoy_note($s, $c === 'rush' ? 'drive_late' : 'drive', $i, $load);
        return;
    }
    if ($c === 'rush') {
        if (random_int(1, 100) <= convoy_rush($s, $r === 'more')) {
            $s['over'] = 'beaten';
            convoy_note($s, 'rush_yes', $i, $s['bag']);
            return;
        }
        $s['nc'] -= 2;
        $s['hurt'] = $i;
        $bags = $load;                                     // and now they take all of it
        convoy_note($s, 'rush_no', $i);
    } elseif ($c === 'keys') {
        convoy_note($s, 'keys_late', $i);
    }
    $s['bag'] += $bags;
    $s['cars'][$i] = ['load' => $load - $bags, 'st' => 'done'] + $s['cars'][$i];
    convoy_note($s, $r, $i, $bags);
    if ($r === 'bag') {
        $s['over'] = 'away';
        return;
    }
    $s['clock'] -= $c === 'keys' ? 2 : 1;
    $s['k'] = 'look';
    $s['keys'] = 1;
    $s['told'] = 0;
}

/** Whether that was the end of it: a side out of nerve, nothing left to open, or lamps on the road. */
function convoy_settled(array &$s): void
{
    if ($s['nr'] <= 0) {
        $s['over'] = 'beaten';
        convoy_note($s, 'broke_r', 0, $s['bag']);
    } elseif ($s['nc'] <= 0) {
        $left = 0;                                         // the drivers are over the hedge: whatever is standing there is theirs
        foreach ($s['cars'] as $i => $c) {
            if (in_array($c['st'], ['held', 'open'], true)) {
                $got = intdiv($c['load'] * 8, 10);
                $left += $got;
                $s['cars'][$i] = ['load' => $c['load'] - $got, 'st' => 'done'] + $c;
            }
        }
        $s['bag'] += $left;
        $s['over'] = 'away';
        convoy_note($s, 'broke_c', 0, $s['bag']);
    } elseif ($s['k'] === 'look' && !convoy_held($s)) {
        $s['over'] = $s['bag'] > 0 ? 'away' : 'fooled';
        convoy_note($s, $s['bag'] > 0 ? 'go' : 'fooled', 0, $s['bag']);
    } elseif ($s['clock'] <= 0) {
        $s['over'] = 'law';
        convoy_note($s, 'law', 0, $s['bag']);
    }
}

/** Percent of everything the party has when it is over, and the column has lost. Beaten, they drop it all; if somebody comes, two fifths. */
function convoy_haul_of(array $s): int
{
    return match ($s['over']) {
        'away' => $s['bag'],
        'law' => intdiv($s['bag'] * 3, 5),
        default => 0,
    };
}

// ---------------------------------------------------------------- standing orders

/** What a column does by its orders: 'stop', 'look' and 'take', as in the tables at the top. */
function convoy_think_c(array $s, array $orders): string
{
    if ($s['k'] === 'stop') {
        return $orders['stop'];
    }
    if ($s['k'] === 'take') {
        return $orders['take'] === 'keys' && (!$s['keys'] || $s['flat'] === $s['open']) ? 'sit' : $orders['take'];
    }
    $held = convoy_held($s);
    $man = array_filter($s['cars'], fn (array $c): bool => $c['man'] === 1 && $c['st'] === 'held');
    if ($orders['look'] === 'slip' && count($held) > 1) {      // the one with most in it, of those that do not look it
        usort($held, fn (int $a, int $b): int => [$s['cars'][$b]['load'], $s['cars'][$a]['low'], $b] <=> [$s['cars'][$a]['load'], $s['cars'][$b]['low'], $a]);
        return 'slip' . $held[0];
    }
    return $orders['look'] === 'man' && $man ? 'man' : 'calm';
}

/** What a party does by its orders: 'cut', 'read' and 'end'. */
function convoy_think_r(array $s, array $r): string
{
    if ($s['k'] === 'stop') {
        return 'cut' . min(count($s['cars']), $r['cut']);
    }
    if ($s['k'] === 'take') {
        return $r['end'] === 'more' && !convoy_held($s) ? ($s['keys'] && $s['flat'] !== $s['open'] ? 'drive' : 'bag') : ($r['end'] === 'drive' && (!$s['keys'] || $s['flat'] === $s['open']) ? 'bag' : $r['end']);
    }
    $held = convoy_held($s);
    if ($s['told'] && in_array($s['told'], $held, true)) {
        return 'open' . $s['told'];
    }
    if ($r['read'] === 'ask' && !$s['told'] && count($held) > 1 && $s['clock'] > 1) {
        return 'ask';
    }
    $low = array_values(array_filter($held, fn (int $i): bool => $s['cars'][$i]['low'] === 1));
    return 'open' . match ($r['read']) {
        'first' => $held[0],
        'last' => $held[count($held) - 1],
        default => ($low ?: $held)[0],
    };
}
