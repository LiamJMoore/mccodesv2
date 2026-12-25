<?php
declare(strict_types=1);

/**
 * LMCodes: a great fire, an earthquake and a great storm (Acts.php). What they do to a block, a company or a person is act_harm()'s business (ActsTown.php); here is only which block, when, and how much.
 *
 * FIRE begins in one block, more often than not one with a good deal of wood in it. Every half hour each block that burns is the worse for it, and may set fire to a neighbour: by how strong it is,
 * by what the neighbour is made of, by the weather there now, and less for every bucket carried and every turn of watch. A block burns for three hours. When the stage is over it is out.
 *
 * EARTHQUAKE. Every block gets something and two or three get most, those first, and the rest while people are still under the tables. Some hours later there is another one, smaller, and then another.
 *
 * STORM. There are six hours in which to board things up: whatever anybody carries, watches or nails down counts, once, when the wind comes. Then it goes over the city block by block, the open ones
 * first, and each is hit once.
 *
 * What happens is settled by a number the act was given when it began (act_lot()), and by the clock, so a piece that has to be done again comes out the same, and a game that stood still finds a
 * fire that has burned for no longer than a fire does.
 */
const MCC_FIRE_TICK = 1800;                // seconds between two looks at a fire
const MCC_FIRE_BURNS = 6;                  // looks for which a block burns
const MCC_FIRE_LATE = 4;                   // looks that are made up for when the game stood still. The rest did not happen
const MCC_FIRE_FULL = [1 => 42, 2 => 62, 3 => 84];     // harm to a block that has burned out, by strength
const MCC_FIRE_JUMPS = [1 => 60, 2 => 105, 3 => 160];  // in a thousand, that it gets from one block to one neighbour by the next look
/** How well each sort of block burns, in a hundred. */
const MCC_FIRE_WOOD = ['yard' => 150, 'wharf' => 145, 'lanes' => 135, 'tenement' => 125, 'market' => 105, 'works' => 100, 'lights' => 95, 'hotel' => 80, 'parade' => 75, 'offices' => 60];
const MCC_FIRE_SKY = ['storm' => 160, 'heat' => 125, 'clear' => 100, 'cloud' => 95, 'fog' => 85, 'rain' => 50, 'snow' => 55];    // ...and how well under each sky
const MCC_HARD_HANDS = 10;                 // turns, for each point of strength, that do half of what can be done
const MCC_HARD_HELP = ['fire' => 80, 'storm' => 65];   // of a hundred, what can be done at the most
const MCC_QUAKE_ALL = [1 => [5, 10], 2 => [10, 19], 3 => [16, 28]];       // harm to every block
const MCC_QUAKE_MOST = [1 => [2, 24], 2 => [3, 38], 3 => [3, 54]];        // how many get most, and how much more
const MCC_QUAKE_AGAIN = [2 * 3600, 44 * 3600];         // when the later ones come
const MCC_STORM_HITS = [1 => 16, 2 => 28, 3 => 44];
/** How open each sort of block is to the wind, in a hundred. */
const MCC_STORM_OPEN = ['wharf' => 150, 'yard' => 135, 'market' => 130, 'works' => 105, 'tenement' => 100, 'lights' => 95, 'hotel' => 90, 'parade' => 85, 'lanes' => 75, 'offices' => 70];
const MCC_STORM_OVER = 0.85;               // of the hours it blows, the part in which it does all its harm
/** What a day of it does to the takings of residents' companies there, when it is a bad one; a little more or less by strength. A company has one of them a day, so the hours before it begins in earnest have none. */
const MCC_HARD_TRADE = [
    'fire' => ['burning' => -50, 'ashes' => -25, 'building' => 6], 'quake' => ['shaking' => -55, 'digging' => -45, 'propping' => -20, 'building' => 6], 'storm' => ['blowing' => -55, 'after' => -25, 'building' => 6],
];

/** How much of what can be done about it has been done, in a hundred: the first dozen turns count for more than the fifth. */
function act_hard_help(array $a, int $turns): int
{
    return $turns < 1 ? 0 : (int)round(MCC_HARD_HELP[$a['kind']] * $turns / ($turns + MCC_HARD_HANDS * $a['strength']));
}

/** On the record, with the city's name in it. $again: what makes this one another line than the last of the same kind. */
function act_hard_tell(array $a, string $key, array $with = [], int $weight = 2, string $again = ''): void
{
    act_tell($a, act_line($key, "{$a['id']}/{$again}", $with + ['city' => city_name($a['city'])]), $weight);
}

function act_hard_name(array $a, int $cell): string
{
    return act_cells($a['city'])[$cell]['name'];
}

/** Of these, one, as likely as each is heavy: cell => weight. Always the same one for the same question. */
function act_hard_pick(array $a, string $about, array $weights): int
{
    $at = act_lot($a, $about, (int)array_sum($weights));
    foreach ($weights as $cell => $w) {
        if (($at -= $w) < 0) {
            return (int)$cell;
        }
    }
    return (int)array_key_last($weights);
}

/** What goes for each block by its sort: cell => points. */
function act_hard_sorts(int $city, array $by): array
{
    return array_map(fn (array $c): int => $by[$c['sort']] ?? 100, act_cells($city));
}

/** One bad day for the companies there, or one a little better than usual while it is put back. */
function act_hard_feed(array &$a, int $now): bool
{
    $by = MCC_HARD_TRADE[$a['kind']][$a['stage']] ?? 0;
    return act_feed($a, $a['city'], $by < 0 ? $by - 8 * ($a['strength'] - 2) : $by, $now);
}

/** One thing in a transaction that has the act's row, with what the act remembers of it, both or neither. */
function act_hard_do(array &$a, callable $do): bool
{
    global $db;
    $db->transaction(function () use (&$a, $do): void {
        act_get($a['id'], true);
        $do($a);
        act_keep($a);
    });
    return true;
}

/** The first lines of a plan: who and what there is, and what the most of it is. */
function act_hard_plan(array $args): array
{
    $homes = string_homes()[$args['city']] ?? 0;
    $firms = count(act_town_firms($args['city']));
    [$beds, $hurt] = act_town_most($args['strength'], $homes);
    return [number_format($homes) . ' residents live there, in ' . count(act_cells($args['city'])) . ' blocks, with ' . number_format($firms) . ($firms === 1 ? ' company' : ' companies') . ' that could be damaged.',
        'Up to ' . number_format($beds) . ' of them will have to sleep somewhere else for a while, and up to ' . $hurt . ' will see the inside of a hospital. Nobody is lost.',
        'Players there lose nothing. A company with a player in it is left out of it.'];
}

/* ---- fire ---- */

function act_fire_plan(array $args): array
{
    [$first, $least, $most] = [act_hard_plan($args), ...[1 => [1, 3], 2 => [2, 6], 3 => [3, 9]][$args['strength']]];
    return [...$first, "It begins in one block and is likely to have had {$least} to {$most} of them by the time it is out. The weather there decides part of it (now: " . lcfirst((string)weather_at($args['city'])['name']) . '), and whoever carries water the rest.'];
}

function act_fire_go(array &$a, int $now): void
{
    $wood = array_filter(act_hard_sorts($a['city'], MCC_FIRE_WOOD), fn (int $c): bool => act_cells($a['city'])[$c]['near'] !== [], ARRAY_FILTER_USE_KEY);       // a block with nothing next to it: no fire gets further than that
    $start = act_hard_pick($a, 'start', array_map(fn (int $w): int => intdiv($w * $w, 100) + ($w >= 120 ? 150 : 0), $wood));
    $a['st']['fire'] = ['start' => $start, 'lit' => [$start => 0], 'out' => []];      // lit: cell => the look at which it caught
    $a['st']['tick'] = 0;
    act_hard_tell($a, 'fire_go', ['block' => act_hard_name($a, $start)], 3);
}

function act_fire_stage(array &$a, string $stage, int $now): void
{
    if ($stage === 'smoke') {
        act_harm($a, $a['st']['fire']['start'], 3 + 2 * $a['strength'], $now, true);
    } elseif ($stage === 'burning') {
        act_hard_tell($a, 'fire_burn', ['block' => act_hard_name($a, $a['st']['fire']['start'])], 2);
    } elseif ($stage === 'ashes') {
        act_fire_end($a);
        act_hard_tell($a, 'fire_ashes', ['n' => count($a['st']['fire']['lit'])], 3);
    } else {
        act_hard_tell($a, 'fire_build', [], 1);
    }
}

/** Whatever burns stops burning. */
function act_fire_end(array &$a): void
{
    foreach (act_fire_burning($a) as $cell) {
        act_burned($a, $cell);
        $a['st']['fire']['out'][] = $cell;
    }
}

/** The blocks that burn now. */
function act_fire_burning(array $a): array
{
    return array_values(array_diff(array_map('intval', array_keys($a['st']['fire']['lit'])), $a['st']['fire']['out']));
}

function act_fire_piece(array &$a, int $now): bool
{
    if ($a['stage'] === 'burning') {
        $tick = intdiv($now - act_span($a)[0], MCC_FIRE_TICK);
        if ($tick > $a['st']['tick'] && act_fire_burning($a)) {
            return act_hard_do($a, function (array &$a) use ($tick, $now): void {
                $missed = max(0, $tick - $a['st']['tick'] - MCC_FIRE_LATE);
                if ($missed > 0) {                       // the game stood still, and so did the fire
                    $a['st']['fire']['lit'] = array_map(fn (int $t): int => $t + $missed, $a['st']['fire']['lit']);
                }
                $a['st']['tick'] += $missed + 1;
                act_fire_look($a, $a['st']['tick'], $now);
            });
        }
    }
    return act_hard_feed($a, $now);
}

/** One look at a fire: what burns is the worse for it, some of it has burned out, and some of it has gone next door. */
function act_fire_look(array &$a, int $tick, int $now): void
{
    $sky = weather_at($a['city'], $now)['as'];
    $help = act_hard_help($a, $a['watch'] + $a['carried']);
    act_fire_say($a, $sky, $help);
    $wood = act_hard_sorts($a['city'], MCC_FIRE_WOOD);
    $burning = act_fire_burning($a);
    $jumps = [];
    foreach ($burning as $cell) {
        $each = MCC_FIRE_FULL[$a['strength']] / MCC_FIRE_BURNS * (0.7 + 0.3 * $wood[$cell] / 100) * (1 - $help / 200);
        act_harm($a, $cell, max(1, (int)round($each + act_lot($a, "burn/{$tick}/{$cell}", 5) - 2)), $now, true);
        foreach (act_cells($a['city'])[$cell]['near'] as $next) {
            if (!isset($a['st']['fire']['lit'][$next]) && act_lot($a, "jump/{$tick}/{$cell}/{$next}", 1000) < MCC_FIRE_JUMPS[$a['strength']] * $wood[$next] / 100 * MCC_FIRE_SKY[$sky] / 100 * (100 - $help) / 100) {
                $jumps[$next] ??= $cell;
            }
        }
    }
    // a fire that is worth the name does not go out by itself in the block where it began, unless somebody sees to it
    if (!$jumps && count($burning) === 1 && count($a['st']['fire']['lit']) < $a['strength'] && $help < 40 && $tick - $a['st']['fire']['lit'][$burning[0]] >= MCC_FIRE_BURNS - 1) {
        $near = array_diff_key(array_intersect_key($wood, array_flip(act_cells($a['city'])[$burning[0]]['near'])), $a['st']['fire']['lit']);
        $near && $jumps = [act_hard_pick($a, "jump/{$tick}", $near) => $burning[0]];
    }
    foreach (array_slice($jumps, 0, 2, true) as $next => $from) {
        $a['st']['fire']['lit'][$next] = $tick;
        act_harm($a, $next, 4 + 2 * $a['strength'], $now, true);
        $n = count($a['st']['fire']['lit']);
        act_hard_tell($a, 'fire_lit', ['block' => act_hard_name($a, $next), 'from' => act_hard_name($a, $from)], $n === 4 ? 3 : ($n < 4 ? 2 : 1), (string)$next);
    }
    foreach ($burning as $cell) {
        if ($tick - $a['st']['fire']['lit'][$cell] >= MCC_FIRE_BURNS) {
            act_burned($a, $cell);
            $a['st']['fire']['out'][] = $cell;
            act_hard_tell($a, 'fire_out', ['block' => act_hard_name($a, $cell)], 1, (string)$cell);
        }
    }
}

/** What helps it and what does not, each said once. */
function act_fire_say(array &$a, string $sky, int $help): void
{
    foreach (['wind' => $sky === 'storm', 'rain' => in_array($sky, ['rain', 'snow'], true), 'buckets' => $help >= 30] as $what => $is) {
        if ($is && empty($a['st']['fire']['said'][$what])) {
            $a['st']['fire']['said'][$what] = 1;
            act_hard_tell($a, "fire_{$what}", [], 2);
        }
    }
}

function act_fire_over(array &$a, string $how): void
{
    act_fire_end($a);
    act_hard_tell($a, 'fire_over', ['n' => count($a['st']['fire']['lit'])], 2);
}

function act_fire_reasons(array $a, int $city): array
{
    if ($city !== $a['city']) {
        return act_hard_trade_next($a, $city);
    }
    $n = count($a['st']['fire']['lit'] ?? []);
    return match ($a['stage']) {
        'smoke' => [['There is smoke, and people have come to look at it instead of at the shops', -8]],
        'burning' => [['Half the customers are carrying water and the other half are carrying furniture', -20 - 5 * min(5, $n) - 3 * $a['strength']]],
        'ashes' => [['There are streets where the shops used to be', -12 - 3 * min(6, $n)]],
        default => [['Everybody with a hammer has work', 10]],
    };
}

/** What a city that has to be put back is worth to the others: boards, nails and glass. */
function act_hard_trade_next(array $a, int $city): array
{
    return $a['stage'] === 'building' && act_lot($a, "sells/{$city}", 3) === 0 ? [['There are orders for timber and glass from ' . city_name($a['city']), 4 + $a['strength']]] : [];
}

/* ---- earthquake ---- */

function act_quake_plan(array $args): array
{
    return [...act_hard_plan($args), 'Every block gets something, and ' . MCC_QUAKE_MOST[$args['strength']][0] . ' of them get most of it. There will be ' . (1 + $args['strength']) . ' smaller ones in the two days after.'];
}

function act_quake_go(array &$a, int $now): void
{
    $weights = array_fill_keys(array_keys(act_cells($a['city'])), 10);
    $worst = [];
    for ($i = 0; $i < MCC_QUAKE_MOST[$a['strength']][0]; $i++) {
        $worst[] = $cell = act_hard_pick($a, "worst/{$i}", $weights);
        unset($weights[$cell]);
    }
    $again = [];
    [$from, $to] = MCC_QUAKE_AGAIN;
    $n = 1 + $a['strength'];
    for ($i = 0; $i < $n; $i++) {                        // one in each part of the two days, so that they do not come all at once
        $long = intdiv($to - $from, $n);
        $again[] = $now + $from + $i * $long + act_lot($a, "again/{$i}", $long);
    }
    $a['st']['quake'] = ['worst' => $worst, 'left' => [...$worst, ...array_keys($weights)], 'again' => $again, 'n' => 0];
    act_hard_tell($a, 'quake_go', [], 3);
}

function act_quake_stage(array &$a, string $stage, int $now): void
{
    if ($stage === 'shaking') {
        act_quake_hit($a, count($a['st']['quake']['worst']), $now);
        return;
    }
    act_hard_tell($a, ['digging' => 'quake_dig', 'propping' => 'quake_prop', 'building' => 'quake_build'][$stage] ?? '', [], $stage === 'digging' ? 2 : 1);
}

/** The next few blocks that the first one has not got to yet. */
function act_quake_hit(array &$a, int $n, int $now): void
{
    [$from, $to] = MCC_QUAKE_ALL[$a['strength']];
    foreach (array_splice($a['st']['quake']['left'], 0, $n) as $cell) {
        $most = in_array($cell, $a['st']['quake']['worst'], true);
        act_harm($a, $cell, $from + act_lot($a, "hit/{$cell}", $to - $from + 1) + ($most ? MCC_QUAKE_MOST[$a['strength']][1] + act_lot($a, "most/{$cell}", 9) - 4 : 0), $now);
        $most && act_hard_tell($a, 'quake_worst', ['block' => act_hard_name($a, $cell)], 2, (string)$cell);
    }
}

function act_quake_piece(array &$a, int $now): bool
{
    $q = $a['st']['quake'];
    if ($q['left']) {
        return act_hard_do($a, function (array &$a) use ($now): void {
            act_quake_hit($a, 2, $now);
        });
    }
    if ($q['again'] && $q['again'][0] <= $now) {
        return act_hard_do($a, function (array &$a) use ($now): void {
            array_shift($a['st']['quake']['again']);
            act_quake_after($a, ++$a['st']['quake']['n'], $now);
        });
    }
    return act_hard_feed($a, $now);
}

/** A smaller one, in two or three blocks: those that had most of the first are the likelier. */
function act_quake_after(array &$a, int $n, int $now): void
{
    $weights = array_map(fn (array $b): int => 10 + $b['harm'], act_blocks($a['id']));
    $felt = [];
    for ($i = 0; $i < min(3, 1 + $a['strength']); $i++) {
        $felt[] = $cell = act_hard_pick($a, "after/{$n}/{$i}", $weights);
        unset($weights[$cell]);
        act_harm($a, $cell, 2 + 2 * $a['strength'] + act_lot($a, "after/{$n}/{$cell}", 4), $now);
    }
    act_hard_tell($a, 'quake_after', ['block' => act_hard_name($a, $felt[0])], 2, (string)$n);
}

function act_quake_over(array &$a, string $how): void
{
    act_hard_tell($a, 'quake_over', [], 2);
}

function act_quake_reasons(array $a, int $city): array
{
    if ($city !== $a['city']) {
        return act_hard_trade_next($a, $city);
    }
    return match ($a['stage']) {
        'shaking', 'digging' => [['Everything that was on a shelf is on the floor', -26 - 8 * $a['strength']]],
        'propping' => [['Shops are open where the ceiling is', -12 - 4 * $a['strength']]],
        default => [['Everybody with a hammer has work', 10]],
    };
}

/* ---- storm ---- */

function act_storm_plan(array $args): array
{
    return [...act_hard_plan($args), 'There are ' . MCC_ACTS['storm']['stages']['warning'][1] . ' hours before it comes. What players carry, watch and nail down by then takes off up to ' . MCC_HARD_HELP['storm'] . '% of the harm. After that it goes over every block once, the open ones first.'];
}

function act_storm_go(array &$a, int $now): void
{
    $open = [];
    foreach (act_hard_sorts($a['city'], MCC_STORM_OPEN) as $cell => $w) {
        $open[$cell] = $w + act_lot($a, "way/{$cell}", 40);
    }
    arsort($open);
    $a['st']['storm'] = ['left' => array_keys($open), 'help' => 0, 'n' => count($open)];
    act_hard_tell($a, 'storm_go', [], 3);
}

function act_storm_stage(array &$a, string $stage, int $now): void
{
    if ($stage === 'blowing') {
        $a['st']['storm']['help'] = $help = act_hard_help($a, act_storm_boards($a));
        act_hard_tell($a, 'storm_blow', [], 3);
        $help >= 20 && act_hard_tell($a, 'storm_boards', [], 2);
    } elseif ($stage === 'after') {
        act_hard_tell($a, 'storm_after', ['n' => count(array_filter(act_blocks($a['id']), fn (array $b): bool => $b['worst'] >= 15))], 2);
    } elseif ($stage === 'building') {
        act_hard_tell($a, 'storm_build', [], 1);
    }
}

/** Turns anybody has done before it comes: loads carried, watches stood, and boards nailed over windows. */
function act_storm_boards(array $a): int
{
    global $db;
    return $a['watch'] + $a['carried'] + (int)$db->value("SELECT COALESCE(SUM(`n`), 0) FROM `v4_act_hands` WHERE `act` = ? AND `job` = 'build'", [$a['id']], 0);
}

function act_storm_piece(array &$a, int $now): bool
{
    $s = $a['st']['storm'];
    if ($s['left'] && $a['stage'] !== 'warning') {       // what a game that stood still missed of it is done as soon as it goes on
        [$from, $until] = act_span($a, 'blowing');
        if ($now >= $from + ($s['n'] - count($s['left'])) * intdiv((int)(($until - $from) * MCC_STORM_OVER), $s['n'])) {
            return act_hard_do($a, function (array &$a) use ($now): void {
                act_storm_hit($a, (int)array_shift($a['st']['storm']['left']), $now);
            });
        }
    }
    return act_hard_feed($a, $now);
}

/** It goes over one block. */
function act_storm_hit(array &$a, int $cell, int $now): void
{
    $open = act_hard_sorts($a['city'], MCC_STORM_OPEN)[$cell];
    $sky = weather_at($a['city'], $now)['as'] === 'storm' ? 1.1 : 1.0;       // there was one on already
    $points = (int)round(MCC_STORM_HITS[$a['strength']] * $open / 100 * $sky * (75 + act_lot($a, "hit/{$cell}", 51)) / 100 * (100 - $a['st']['storm']['help']) / 100);
    $harm = act_harm($a, $cell, max(2, $points), $now);
    if ($harm >= 20 && ($a['st']['storm']['told'] ?? 0) < 3) {
        $a['st']['storm']['told'] = ($a['st']['storm']['told'] ?? 0) + 1;
        act_hard_tell($a, 'storm_hit', ['block' => act_hard_name($a, $cell)], 2, (string)$cell);
    }
}

function act_storm_over(array &$a, string $how): void
{
    act_hard_tell($a, 'storm_over', [], 2);
}

function act_storm_reasons(array $a, int $city): array
{
    if ($city !== $a['city']) {
        return act_hard_trade_next($a, $city);
    }
    return match ($a['stage']) {
        'warning' => [['Everybody is buying nails, lamp oil and rope', 8]],
        'blowing' => [['The only things going down the street are signs and hats', -30 - 6 * $a['strength']]],
        'after' => [['The shops are open, most of them at the top', -12 - 4 * $a['strength']]],
        default => [['Everybody with a hammer has work', 10]],
    };
}
