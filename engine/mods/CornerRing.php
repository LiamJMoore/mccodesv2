<?php
declare(strict_types=1);

/**
 * LMCodes: the ring. Two fighters, a plan each, and what comes of it, round by round. No database and no words: the
 * stable is in engine/mods/Corner.php, the telling in CornerTell.php and the pictures in CornerArt.php.
 *
 * A round is seven exchanges. In each, both sides are worth so much for what they are asked to do: the two qualities
 * the plan leans on, how well it suits their style, how much of their legs is left, and MCC_RING_EDGE, which says what
 * each plan does to each other plan. The better of the two lands more. What lands takes legs, wits and blood, all of
 * which last into later rounds, so a word that was wrong in the second can be right in the seventh.
 *
 * How styles beat styles is not written down anywhere as such: it comes out of the plans they fall back on. Sums from
 * tools/dev/corner_sim.php, equals against equals over eight rounds, are in the comment on MCC_RING_STYLES.
 */
const MCC_RING_EXCHANGES = 7;
/**
 * legs: what one exchange takes out of them. out: how much they throw. head and body: what it does there. open: how much
 * of what comes back gets through. uses: the qualities it leans on, adding up to 1.
 */
const MCC_RING_PLANS = [
    'box' => ['name' => 'Stick and move', 'legs' => 2.1, 'out' => 1.12, 'head' => 0.62, 'body' => 0.08, 'open' => 0.82, 'uses' => ['speed' => 0.55, 'craft' => 0.45], 'for' => 'Wins rounds against somebody who loads up or waits. A fighter who walks through jabs will ruin it.'],
    'press' => ['name' => 'Get inside', 'legs' => 3.1, 'out' => 1.22, 'head' => 0.88, 'body' => 0.42, 'open' => 1.08, 'uses' => ['wind' => 0.45, 'heart' => 0.30, 'power' => 0.25], 'for' => 'Smothers a mover. Costs legs, and a fighter who waits for it will pick you off.'],
    'body' => ['name' => 'Go downstairs', 'legs' => 2.6, 'out' => 0.92, 'head' => 0.36, 'body' => 1.20, 'open' => 1.00, 'uses' => ['power' => 0.50, 'craft' => 0.25, 'wind' => 0.25], 'for' => 'Takes the legs away for later. Best early, and against anybody standing still.'],
    'counter' => ['name' => 'Make them miss', 'legs' => 1.6, 'out' => 0.80, 'head' => 1.18, 'body' => 0.10, 'open' => 0.78, 'uses' => ['craft' => 0.60, 'speed' => 0.40], 'for' => 'Punishes a charge or a big swing. Against a jab, or a fighter working underneath, you only wait.'],
    'hold' => ['name' => 'Tie them up', 'legs' => -1.3, 'out' => 0.36, 'head' => 0.30, 'body' => 0.20, 'open' => 0.52, 'uses' => ['craft' => 0.50, 'heart' => 0.50], 'for' => 'Buys a minute and gets the wind back. Gives the round away to do it.'],
    'bomb' => ['name' => 'Let the big one go', 'legs' => 3.5, 'out' => 0.74, 'head' => 1.85, 'body' => 0.25, 'open' => 1.32, 'uses' => ['power' => 0.70, 'heart' => 0.30], 'for' => 'Ends it, if they are hurt or have no legs. If they are fresh, they will see it coming.'],
    'eye' => ['name' => 'Work on the cut', 'legs' => 2.3, 'out' => 0.95, 'head' => 0.78, 'body' => 0.0, 'open' => 0.98, 'uses' => ['craft' => 0.60, 'speed' => 0.40], 'for' => 'The doctor is looking at that eye as well. Not pretty, and it is over sooner.'],
];
/** What the first does to the second, from -2 to 2. The other way round is the same with the sign changed. */
const MCC_RING_EDGE = [
    'box' => ['box' => 0, 'press' => -2, 'body' => 1, 'counter' => 1, 'hold' => 0, 'bomb' => 2],
    'press' => ['box' => 2, 'press' => 0, 'body' => 1, 'counter' => -2, 'hold' => -1, 'bomb' => -1],
    'body' => ['box' => -1, 'press' => -1, 'body' => 0, 'counter' => 2, 'hold' => 1, 'bomb' => -1],
    'counter' => ['box' => -1, 'press' => 2, 'body' => -2, 'counter' => 0, 'hold' => -1, 'bomb' => 2],
    'hold' => ['box' => 0, 'press' => 1, 'body' => -1, 'counter' => 1, 'hold' => 0, 'bomb' => 0],
    'bomb' => ['box' => -2, 'press' => 1, 'body' => 1, 'counter' => -2, 'hold' => 0, 'bomb' => 0],
];
const MCC_RING_EDGE_POINTS = 4.0;          // what one step of the above is worth, on the scale the qualities are on
const MCC_RING_NOISE = 13;                 // and luck, on the same scale: about two exchanges in three fall within this
/**
 * fits: points for each plan. leans: how often it is what they do when nobody tells them otherwise.
 *
 * Wins in a hundred for the row, equals of class 50 over eight rounds, from tools/dev/corner_sim.php --n=400 (give or take three):
 *             boxer  swarmer  slugger  counter  mauler
 *   boxer        50       40       70       55      35
 *   swarmer      57       49       35       36      45
 *   slugger      32       67       46       26      60
 *   counter      46       68       74       51      39
 *   mauler       65       51       42       64      46
 */
const MCC_RING_STYLES = [
    'boxer' => ['name' => 'Boxer', 'line' => 'Fast hands and somewhere else to be.', 'fits' => ['box' => 6, 'counter' => 3, 'press' => -4, 'bomb' => -5], 'leans' => ['box' => 9, 'counter' => 3, 'body' => 1, 'press' => 1, 'hold' => 1]],
    'swarmer' => ['name' => 'Swarmer', 'line' => 'Comes forward. Has no other direction.', 'fits' => ['press' => 7, 'body' => 3, 'counter' => -5, 'box' => -3], 'leans' => ['press' => 9, 'body' => 4, 'bomb' => 2]],
    'slugger' => ['name' => 'Slugger', 'line' => 'One hand, one idea, and patience about both.', 'fits' => ['bomb' => 8, 'body' => 3, 'press' => 2, 'box' => -5, 'counter' => -3], 'leans' => ['bomb' => 8, 'body' => 3, 'press' => 3]],
    'counter' => ['name' => 'Counter-puncher', 'line' => 'Waits for you to make the mistake, then introduces it to you.', 'fits' => ['counter' => 7, 'box' => 3, 'press' => -5, 'bomb' => -2], 'leans' => ['counter' => 9, 'box' => 4, 'hold' => 1]],
    'mauler' => ['name' => 'Mauler', 'line' => 'Elbows, shoulders, ribs. The referee gets tired first.', 'fits' => ['body' => 3, 'hold' => 3, 'press' => -2, 'box' => -6, 'counter' => -3], 'leans' => ['body' => 8, 'hold' => 2, 'press' => 4]],
];
const MCC_RING_STATS = ['power' => 'Power', 'speed' => 'Speed', 'chin' => 'Chin', 'wind' => 'Wind', 'craft' => 'Craft', 'heart' => 'Heart'];

/** A number with a hump in the middle: nought on average, and $spread the usual distance from it. */
function ring_luck(float $spread): float
{
    return (random_int(-1000, 1000) + random_int(-1000, 1000) + random_int(-1000, 1000)) / 1000 * $spread;
}

function ring_chance(float $p): bool
{
    return random_int(0, 99999) < $p * 100000;
}

/** One key of [key => weight], by weight. */
function ring_weighted(array $weights): string
{
    $weights = array_map(fn (float|int $w): int => (int)max(0, round($w * 100)), $weights);
    $n = random_int(1, max(1, array_sum($weights)));
    foreach ($weights as $k => $w) {
        if (($n -= $w) <= 0) {
            return (string)$k;
        }
    }
    return (string)array_key_first($weights);
}

/**
 * A fighter as they climb through the ropes. $f has the six qualities from 1 to 99, 'style', 'habit', 'gift', and how
 * they come: 'fresh' and 'morale' from 0 to 100, 'form' from -10 to 10, 'dry' pounds boiled off since yesterday, 'home'
 * if the hall is theirs.
 */
function ring_enter(array $f): array
{
    $legs = 100 - (100 - (int)($f['fresh'] ?? 100)) * 0.35 - 4 * (float)($f['dry'] ?? 0);
    $out = ['style' => (string)$f['style'], 'habit' => (string)($f['habit'] ?? ''), 'gift' => (string)($f['gift'] ?? ''), 'legs' => max(35.0, $legs), 'cap' => max(35.0, $legs), 'head' => 0.0, 'dazed' => 0.0, 'body' => 0.0, 'cut' => 0,
        'downs' => 0, 'fouls' => 0, 'plan' => '', 'streak' => 0, 'mood' => ((int)($f['morale'] ?? 50) - 50) * 0.06 + (int)($f['form'] ?? 0) * 0.25 + (!empty($f['home']) ? 1.5 : 0)];
    foreach (MCC_RING_STATS as $k => $_) {
        $out[$k] = (int)max(1, min(99, $f[$k]));
    }
    return $out;
}

/** A bout before the first bell. $lean: points in a hundred by which the judges like a, or b if it is below nought. */
function ring_start(array $a, array $b, int $rounds, int $lean = 0): array
{
    return ['round' => 0, 'rounds' => $rounds, 'lean' => $lean, 'a' => ring_enter($a), 'b' => ring_enter($b), 'cards' => [[0, 0], [0, 0], [0, 0]], 'mine' => [], 'sum' => 0.0, 'over' => null];
}

/** What a side is worth in an exchange, doing this against that. */
function ring_worth(array $me, string $plan, string $theirs, int $round, int $rounds): float
{
    $sum = 0.0;
    foreach (MCC_RING_PLANS[$plan]['uses'] as $stat => $share) {
        $sum += $me[$stat] * $share;
    }
    $as = fn (string $p): string => $p === 'eye' ? 'box' : $p;
    $sum *= 0.62 + 0.38 * min(100, $me['legs']) / 100;
    $sum += (MCC_RING_STYLES[$me['style']]['fits'][$as($plan)] ?? 0) + MCC_RING_EDGE[$as($plan)][$as($theirs)] * MCC_RING_EDGE_POINTS + $me['mood'] - $me['dazed'] * 0.22;
    $sum += $me['gift'] === 'clock' && $round > $rounds * 0.6 ? 5 : 0;
    $sum -= max(0, $me['streak'] - 1) * 1.5;               // the third time running, they have seen it
    return $sum;
}

/**
 * Fight a round. $pa and $pb are plans; 'dive' is a fighter who has been told which round to lie down in. Returns the bout
 * with 'beats' for this round: what happened, in order, as [what, who did it, how hard, both sides as they were left].
 */
function ring_round(array $s, string $pa, string $pb): array
{
    $dive = $pa === 'dive' ? 'a' : ($pb === 'dive' ? 'b' : '');
    $plan = ['a' => $pa === 'dive' ? 'box' : $pa, 'b' => $pb === 'dive' ? 'box' : $pb];
    $s['round']++;
    $s['beats'] = [];
    $won = ['a' => 0.0, 'b' => 0.0];
    $down = ['a' => 0, 'b' => 0];
    $lost = ['a' => 0, 'b' => 0];
    foreach (['a', 'b'] as $x) {
        $s[$x]['streak'] = $s[$x]['plan'] === $plan[$x] ? $s[$x]['streak'] + 1 : 1;
        $s[$x]['plan'] = $plan[$x];
    }
    $falls = $dive === '' ? 0 : random_int(3, MCC_RING_EXCHANGES - 1);
    $beat = function (string $what, string $by, float $hard = 0) use (&$s): void {
        $s['beats'][] = ['t' => $what, 'by' => $by, 'n' => round($hard, 1), 'a' => [(int)round($s['a']['legs']), (int)round($s['a']['head']), $s['a']['cut']], 'b' => [(int)round($s['b']['legs']), (int)round($s['b']['head']), $s['b']['cut']]];
    };
    for ($i = 1; $i <= MCC_RING_EXCHANGES && $s['over'] === null; $i++) {
        $gap = ring_worth($s['a'], $plan['a'], $plan['b'], $s['round'], $s['rounds']) - ring_worth($s['b'], $plan['b'], $plan['a'], $s['round'], $s['rounds']) + ring_luck(MCC_RING_NOISE);
        $share = 1 / (1 + exp(-$gap / 13));
        $hit = [];
        foreach (['a' => $share, 'b' => 1 - $share] as $x => $part) {
            $y = $x === 'a' ? 'b' : 'a';
            $p = MCC_RING_PLANS[$plan[$x]];
            $me = $s[$x];
            $them = $s[$y];
            $land = $p['out'] * $part * 2 * random_int(70, 130) / 100 * (0.6 + 0.4 * $me['legs'] / 100);
            $open = MCC_RING_PLANS[$plan[$y]]['open'] * ($them['habit'] === 'lowleft' && in_array($plan[$x], ['counter', 'bomb'], true) ? 1.15 : 1) * ($them['legs'] < 25 ? 1.2 : 1) * (1 + $them['dazed'] / 250);
            $power = (0.55 + $me['power'] / 95) * ($me['gift'] === 'hand' && $plan[$x] === 'bomb' ? 1.2 : 1) * ($me['habit'] === 'temper' && $me['head'] > 40 ? 1.08 : 1);
            $hit[$x] = ['land' => $land, 'head' => $land * $p['head'] * $power * $open * (1.42 - $them['chin'] / 120) * ($them['gift'] === 'granite' ? 0.92 : 1), 'body' => $land * $p['body'] * $power * $open];
        }
        foreach (['a', 'b'] as $x) {
            $y = $x === 'a' ? 'b' : 'a';
            $s[$y]['head'] += $hit[$x]['head'] * 1.55;
            $s[$y]['dazed'] = min(100, $s[$y]['dazed'] * 0.86 + max(0, $hit[$x]['head'] - 1.1) * 6.5);
            $s[$y]['body'] += $hit[$x]['body'] * 1.9;
            $s[$y]['legs'] = max(4, $s[$y]['legs'] - $hit[$x]['body'] * 1.7 - $hit[$x]['head'] * 0.5);
            $s[$x]['legs'] = min($s[$x]['cap'], max(4, $s[$x]['legs'] - MCC_RING_PLANS[$plan[$x]]['legs'] * (1.55 - $s[$x]['wind'] / 110)));
            $won[$x] += $hit[$x]['land'] * (0.7 + 0.3 * (MCC_RING_PLANS[$plan[$x]]['head'] + MCC_RING_PLANS[$plan[$x]]['body']));
        }
        $x = $hit['a']['head'] + $hit['a']['body'] >= $hit['b']['head'] + $hit['b']['body'] ? 'a' : 'b';     // whose exchange it was
        $y = $x === 'a' ? 'b' : 'a';
        $best = $hit[$x]['head'] + $hit[$x]['body'];
        $other = $hit[$y]['head'] + $hit[$y]['body'];
        if ($dive !== '' && $i === $falls) {
            $y = $dive;
            $x = $y === 'a' ? 'b' : 'a';
            $s[$y]['downs']++;
            $down[$y]++;
            $beat('dive', $x, $hit[$x]['head']);
            $s['over'] = ['how' => 'ko', 'winner' => $x, 'round' => $s['round'], 'dive' => true, 'sold' => $hit[$x]['head']];
            break;
        }
        // who goes down, if anybody does
        $fell = '';
        foreach ([$y, $x] as $z) {
            $h = $hit[$z === 'a' ? 'b' : 'a']['head'];
            if ($fell === '' && ring_chance(max(0, min(0.8, ($h * 9.6 + $s[$z]['dazed'] * 0.45 + $s[$z]['head'] * 0.12 - 22.5 - $s[$z]['chin'] * 0.16) / 100)))) {
                $fell = $z;
            }
        }
        if ($fell !== '') {
            $by = $fell === 'a' ? 'b' : 'a';
            $s[$fell]['downs']++;
            $down[$fell]++;
            $s[$fell]['dazed'] = min(100, $s[$fell]['dazed'] + 22);
            $beat('down', $by, $hit[$by]['head']);
            $up = 0.70 + $s[$fell]['heart'] / 300 + $s[$fell]['legs'] / 500 - $s[$fell]['head'] / 210 - ($s[$fell]['downs'] - 1) * 0.07 + ($s[$fell]['gift'] === 'dog' ? 0.14 : 0);
            if (!ring_chance(max(0.05, min(0.97, $up)))) {
                $beat('out', $by);
                $s['over'] = ['how' => 'ko', 'winner' => $by, 'round' => $s['round']];
            } elseif ($down[$fell] >= 3 || ($s[$fell]['head'] > 92 && ring_chance(0.5))) {
                $beat('stop', $by);
                $s['over'] = ['how' => 'tko', 'winner' => $by, 'round' => $s['round']];
            } else {
                $beat('up', $fell);
            }
            continue;
        }
        // a cut, or a worse one
        $cuts = $hit[$x]['head'] * 0.011 * ($plan[$x] === 'eye' ? 3.4 : 1) * ($s[$y]['habit'] === 'cuts' ? 2.4 : 1) * ($s[$y]['cut'] > 0 ? 1.5 : 1);
        if ($s[$y]['cut'] < 4 && ring_chance(min(0.5, $cuts))) {
            $s[$y]['cut']++;
            $beat($s[$y]['cut'] === 1 ? 'cut' : 'cutworse', $x, $s[$y]['cut']);
            if ($s[$y]['cut'] === 4 || ($s[$y]['cut'] === 3 && ring_chance(0.35))) {
                $beat('doctor', $x);
                $s['over'] = ['how' => 'cut', 'winner' => $x, 'round' => $s['round']];
            }
            continue;
        }
        $foul = 0.006 + ($s[$y]['habit'] === 'temper' ? 0.025 : 0) + ($plan[$y] === 'hold' ? 0.02 : 0) + ($s[$y]['style'] === 'mauler' ? 0.012 : 0);
        if (ring_chance($foul)) {
            $s[$y]['fouls']++;
            if ($s[$y]['fouls'] >= 2) {
                $lost[$y]++;
            }
            $beat($s[$y]['fouls'] >= 2 ? 'point' : 'foul', $y);
            continue;
        }
        if ($s[$y]['head'] > 104 && $s[$y]['dazed'] > 45) {
            $beat('stop', $x);
            $s['over'] = ['how' => 'tko', 'winner' => $x, 'round' => $s['round']];
            continue;
        }
        $beat(match (true) {
            $s[$y]['dazed'] > 34 && $hit[$x]['head'] > 2.2 => 'stagger',
            $plan[$x] === 'hold' || ($plan[$y] === 'hold' && $best < 1.6) => 'clinch',
            $best > 1.5 && $other > $best * 0.78 => 'trade',
            $best < 0.75 => 'miss',
            $s[$x]['legs'] < 30 && $s[$y]['legs'] < 30 => 'tired',
            default => $plan[$x],
        }, $x, $best);
    }
    if ($s['over'] === null) {
        $s = ring_score($s, $won, $down, $lost);
        foreach (['a', 'b'] as $x) {                       // a minute on the stool
            $s[$x]['cap'] = max(22, $s[$x]['cap'] - $s[$x]['body'] * 0.10 - 0.6);
            $s[$x]['legs'] = min($s[$x]['cap'], $s[$x]['legs'] + 7 + $s[$x]['wind'] * 0.11 + ($s[$x]['gift'] === 'lungs' ? 3 : 0));
            $s[$x]['dazed'] *= 0.5 - $s[$x]['heart'] / 400;
        }
        if ($s['round'] >= $s['rounds']) {
            $s['over'] = ring_verdict($s);
        }
    }
    return $s;
}

/** Three judges put down their pencils. 'mine' is the round as an honest person in the corner had it. */
function ring_score(array $s, array $won, array $down, array $lost): array
{
    $gap = ($won['a'] - $won['b']) / max(0.1, $won['a'] + $won['b']) * 100;
    $mark = function (float $g) use ($down, $lost): array {
        $a = $b = 10;
        if ($down['a'] !== $down['b']) {
            $n = min(2, abs($down['a'] - $down['b']));
            $down['a'] > $down['b'] ? $a = 9 - $n : $b = 9 - $n;
        } elseif (abs($g) >= 1.0) {
            $g > 0 ? $b = 9 : $a = 9;
        }
        return [$a - $lost['a'], $b - $lost['b']];
    };
    foreach ($s['cards'] as $i => $card) {
        [$a, $b] = $mark($gap + $s['lean'] * 0.6 + ring_luck(4.5));
        $s['cards'][$i] = [$card[0] + $a, $card[1] + $b];
    }
    $s['mine'][] = $mark($gap);
    $s['sum'] += $gap + 12 * ($down['b'] - $down['a']);
    return $s;
}

function ring_verdict(array $s): array
{
    foreach ($s['cards'] as $i => $c) {                    // a level card: most judges will still say who had the better of it
        if ($c[0] === $c[1] && ring_chance(0.65)) {
            $s['cards'][$i][$s['sum'] >= 0 ? 0 : 1]++;
        }
    }
    $a = count(array_filter($s['cards'], fn (array $c): bool => $c[0] > $c[1]));
    $b = count(array_filter($s['cards'], fn (array $c): bool => $c[1] > $c[0]));
    $winner = $a >= 2 || ($a === 1 && $b === 0) ? 'a' : ($b >= 2 || ($b === 1 && $a === 0) ? 'b' : '');
    return ['how' => $winner === '' ? 'draw' : (max($a, $b) === 3 ? 'points' : 'split'), 'winner' => $winner, 'round' => $s['round'], 'cards' => $s['cards']];
}

/** How far ahead a side is by the corner's own card, in points. */
function ring_ahead(array $s, string $side): int
{
    $n = array_sum(array_map(fn (array $m): int => $m[0] - $m[1], $s['mine']));
    return $side === 'a' ? $n : -$n;
}

/**
 * What a side would do next with nobody to tell them, or with somebody ordinary telling them: what they are, what state
 * they are in, how the cards stand, and, the more craft they have, an answer to what they have just been shown.
 */
function ring_pick(array $s, string $side): string
{
    $me = $s[$side];
    $them = $s[$side === 'a' ? 'b' : 'a'];
    $w = array_map(fn (int $n): float => (float)$n, MCC_RING_STYLES[$me['style']]['leans']) + ['box' => 0.6, 'press' => 0.6, 'body' => 0.6, 'counter' => 0.6, 'hold' => 0.2, 'bomb' => 0.4];
    $left = $s['rounds'] - $s['round'];
    $ahead = ring_ahead($s, $side);
    if ($me['dazed'] > 18 || $me['head'] > 80) {
        $w['hold'] += 6;
        $w['box'] += 2;
    }
    if ($me['legs'] < 38) {
        $w['hold'] += 4;
        $w['counter'] += 3;
        $w['press'] *= 0.4;
        $w['bomb'] *= 0.7;
    }
    if ($them['dazed'] > 18 || $them['head'] > 80) {
        $w['bomb'] += 6;
        $w['press'] += 3;
    }
    if ($left <= 2 && $ahead <= -2) {
        $w['bomb'] += 7;
        $w['press'] += 3;
        $w['hold'] = 0;
    } elseif ($left <= 2 && $ahead >= 3) {
        $w['box'] += 3;
        $w['hold'] += 2;
    }
    if ($s['round'] <= 2 && $s['rounds'] >= 6) {
        $w['body'] += 1.5;
    }
    if ($them['cut'] >= 2) {
        $w['eye'] = 6;
    }
    if ($them['plan'] !== '') {
        $last = $them['plan'] === 'eye' ? 'box' : $them['plan'];
        foreach (MCC_RING_EDGE as $p => $row) {
            if ($row[$last] > 0) {
                $w[$p] += $row[$last] * $me['craft'] / 45 * min(3, $them['streak']);
            }
        }
    }
    return ring_weighted($w);
}

/** A whole bout with nobody in either corner. $fall: [side, round] for somebody who has been paid to lie down. */
function ring_run(array $s, array $fall = [], ?callable $a = null, ?callable $b = null): array
{
    $all = [];
    while ($s['over'] === null) {
        $go = fn (string $side): string => $fall && $fall[0] === $side && $s['round'] + 1 >= min($fall[1], $s['rounds']) ? 'dive' : (($side === 'a' ? $a : $b) !== null ? ($side === 'a' ? $a : $b)($s) : ring_pick($s, $side));
        $s = ring_round($s, $go('a'), $go('b'));
        $all[$s['round']] = ['beats' => $s['beats'], 'plans' => [$s['a']['plan'], $s['b']['plan']]];
    }
    $s['log'] = $all;
    return $s;
}

/** One number for how good somebody is, from the six. */
function ring_class(array $f): float
{
    return $f['power'] * 0.19 + $f['speed'] * 0.17 + $f['chin'] * 0.17 + $f['wind'] * 0.15 + $f['craft'] * 0.18 + $f['heart'] * 0.14;
}
