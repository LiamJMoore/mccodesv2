<?php
declare(strict_types=1);

/**
 * The living city. Six powers run it between them, whether or not anybody is looking: each has money, strength, a
 * leader with a temper, cities it holds and moods towards the other five. One of them moves each day, on its own
 * weekday, by the short list of rules in living_plan(), so a player who watches can say what is coming.
 *
 * The rest of this layer hangs from that:
 *   standing    what a player does anywhere moves where they stand with the powers (living_deed), up with some and
 *               down with others. In a city a power holds, its opinion of you counts double.
 *   prices      engine/mods/LivingMarket.php: supply and demand per city, with the reasons kept beside the figure.
 *   callers     engine/mods/LivingFolk.php: people from earlier come back with an offer, a grudge or a favour.
 *   storylines  one a month, chosen by the state of the powers, ended by what players did (engine/living/arcs.php).
 *
 * How it runs. The whole state is one row (v4_living). Nothing happens at midnight: the first page of the day works
 * out the days since anyone last looked, one step at a time, in one transaction with the row locked. living_step()
 * is a plain function of the state, the day and what players did, so tools/dev/living_year.php can run a year of it
 * without a database.
 *
 * What it costs a page: nothing on most; two small reads (the state and the player's standing) where a bonus or a
 * price is asked for. What players do is written down after the page has been sent, one short write for each request.
 */
const MCC_POWERS = [
    'union' => ['name' => 'The Ropewalk', 'what' => 'the harbour union', 'icon' => 'crate', 'day' => 1, 'color' => '#5AA9D6', 'good' => 'fuel',
        'aim' => 'Work for its members, and a say in anything that comes by water.'],
    'press' => ['name' => 'The Courier', 'what' => 'the newspapers', 'icon' => 'news', 'day' => 2, 'color' => '#E9E3CF', 'good' => 'work',
        'aim' => 'The truth, by the last edition, about whoever is biggest this week.'],
    'old' => ['name' => 'The Four Houses', 'what' => 'the old families', 'icon' => 'key', 'day' => 3, 'color' => '#B39AE0', 'good' => 'drink',
        'aim' => 'To be left alone with what they took, and to go on taking it.'],
    'law' => ['name' => 'The Department', 'what' => 'the police', 'icon' => 'shield', 'day' => 4, 'color' => '#4C7FC3', 'good' => 'favours',
        'aim' => 'Quiet streets, and a share of whatever keeps them quiet.'],
    'money' => ['name' => 'The Hill', 'what' => 'city money', 'icon' => 'bank', 'day' => 5, 'color' => '#4CC38A', 'good' => 'finery',
        'aim' => 'To own the ground everybody else is standing on.'],
    'street' => ['name' => 'The Long Table', 'what' => 'the street movement', 'icon' => 'users', 'day' => 6, 'color' => '#EF6A62', 'good' => 'food',
        'aim' => 'Bread first. Then the rest of it.'],
];
/** Which power calls which city home, by the order the cities stand in: towers, docks, old town, factories, hills, big lights. */
const MCC_POWER_HOMES = ['law', 'union', 'old', 'street', 'money', 'press'];
/** Where moods settle when nothing happens. Pairs not listed settle at 0. */
const MCC_POWER_NATURE = ['union|money' => -40, 'union|street' => 30, 'union|law' => -15, 'press|old' => -35, 'press|street' => 15, 'press|law' => -32, 'press|money' => 10,
    'old|law' => -35, 'old|money' => 20, 'old|street' => -10, 'law|money' => 25, 'law|street' => -30, 'money|street' => -35, 'union|press' => 5];
/** A leader's temper. 'broke': squeezes under this much wealth; 'war': fights at this mood or worse; 'pact': deals at this mood or better. */
const MCC_POWER_TEMPERS = [
    'bold' => ['name' => 'Bold', 'text' => 'Picks a fight sooner than most.', 'broke' => 25, 'war' => -38, 'pact' => 38],
    'careful' => ['name' => 'Careful', 'text' => 'Waits for a grudge to ripen, and shakes hands early.', 'broke' => 25, 'war' => -62, 'pact' => 26],
    'greedy' => ['name' => 'Greedy', 'text' => 'Squeezes long before there is any need to.', 'broke' => 42, 'war' => -50, 'pact' => 38],
    'fair' => ['name' => 'Fair', 'text' => 'Squeezes only when the till is empty.', 'broke' => 14, 'war' => -50, 'pact' => 34],
];
const MCC_LIVING_CATCH_UP = 30;            // days worked out at most in one go, however long the game has been asleep
const MCC_LIVING_PAST = 14;                // a new game starts with this many days already behind it
const MCC_LIVING_RECRUIT = 34;             // a power weaker than this spends its turn hiring
const MCC_LIVING_PACT_DAYS = 14;
const MCC_LIVING_TOO_MANY = 3;             // a power holding this many cities loses one back to its own people each Sunday
const MCC_LIVING_LOG_DAYS = 90;
const MCC_LIVING_LAWS = 3;                 // laws left by storylines in force at once; a fourth repeals the oldest

/** The seat of standing: from -100 to 100. Bands: at or above the first two you are close, a friend; at or below the last two, marked, unwelcome. */
const MCC_STANDING_CLOSE = 60;
const MCC_STANDING_FRIEND = 25;
const MCC_STANDING_FADE = 200;             // standing drifts back towards nothing by this many hundredths of a point a day
const MCC_STANDING_AMENDS = 8;             // points one visit with an envelope puts right, never past zero
const MCC_STANDING_FAVOUR = 12;            // points a favour costs
/** What a power's opinion does for you: kind (engine/Bonus.php) => [close, friend, unwelcome, marked]. Doubled in a city it holds. */
const MCC_STANDING_GIVES = [
    'union' => ['job_pay' => [8, 4, -3, -6]],
    'old' => ['crime_pay' => [8, 4, -3, -6]],
    'law' => ['jail_time' => [12, 6, -4, -8]],
    'money' => ['heist_pay' => [8, 4, -3, -6]],
    'press' => ['exp_gain' => [4, 2, -1, -2]],
    'street' => ['crime_success' => [2, 1, -1, -1]],
];
const MCC_STANDING_GUARD = [8, 4, 0, -4];  // fight_guard, only in a city the power holds: its people step in, or look away

/**
 * What players do, and who minds. 'who' is points for each power, 'most' how many of a kind count in one day (after
 * that it is a living, not a statement), 'push' a good and how far it moves its price where it happened, and 'seed'
 * the kind of caller it may bring to the door later. A deed done on somebody's ground also costs 0.3 with the holder
 * where 'ground' is set.
 */
const MCC_DEEDS = [
    'crimes' => ['say' => 'Crimes', 'most' => 10, 'who' => ['law' => -0.5, 'old' => 0.3], 'ground' => true, 'push' => ['favours', 0.004], 'seed' => 'robbed'],
    'mug' => ['say' => 'Muggings', 'most' => 4, 'who' => ['law' => -1, 'street' => -1.2, 'old' => 0.8], 'push' => ['medicine', 0.006], 'seed' => 'mugged'],
    'hospitalise' => ['say' => 'Putting people in hospital', 'most' => 4, 'who' => ['law' => -1.2, 'old' => 0.8, 'press' => 0.5, 'street' => -0.5], 'push' => ['medicine', 0.01], 'seed' => 'beat'],
    'leave' => ['say' => 'Winning and walking away', 'most' => 4, 'who' => ['union' => 0.8, 'street' => 0.5, 'old' => -0.5], 'push' => ['medicine', 0.004], 'seed' => 'spared'],
    'bounties' => ['say' => 'Bounties collected', 'most' => 3, 'who' => ['law' => 2, 'old' => -1.5, 'money' => 0.5], 'seed' => 'helped'],
    'heists' => ['say' => 'Heists', 'most' => 2, 'who' => ['money' => -3, 'law' => -2, 'old' => 2.5, 'press' => 1], 'push' => ['favours', 0.02], 'seed' => 'deal'],
    'boss_damage' => ['say' => 'Going after the Most Wanted', 'most' => 4, 'who' => ['law' => 0.8, 'press' => 0.4, 'old' => -0.5], 'once' => true],
    'bosses' => ['say' => 'Taking down the Most Wanted', 'most' => 2, 'who' => ['law' => 3, 'press' => 2, 'old' => -2], 'seed' => 'helped'],
    'barrels' => ['say' => 'Barrels sold', 'most' => 8, 'who' => ['street' => 0.5, 'union' => 0.3, 'law' => -0.6, 'old' => -0.2], 'push' => ['drink', -0.012], 'seed' => 'deal'],
    'cars_stolen' => ['say' => 'Cars stolen', 'most' => 5, 'who' => ['money' => -0.8, 'law' => -0.6, 'union' => 0.5], 'push' => ['parts', -0.01], 'seed' => 'car'],
    'races_won' => ['say' => 'Races won', 'most' => 4, 'who' => ['street' => 0.7, 'press' => 0.4, 'law' => -0.5], 'push' => ['fuel', 0.008]],
    'errands' => ['say' => 'Your outfit\'s errands', 'most' => 4, 'who' => ['old' => 0.6, 'street' => -0.4], 'push' => ['work', 0.006]],
    'relics' => ['say' => 'Digging up the past', 'most' => 4, 'who' => ['press' => 0.6, 'street' => 0.3, 'old' => -0.5], 'push' => ['finery', -0.008]],
    'cases' => ['say' => 'Cases cracked', 'most' => 1, 'who' => ['law' => 3, 'press' => 1.5, 'old' => -1.5], 'seed' => 'helped'],
    'votes_cast' => ['say' => 'Voting', 'most' => 1, 'who' => ['street' => 2, 'press' => 1, 'old' => -1]],
    'crafted' => ['say' => 'Things made', 'most' => 6, 'who' => ['union' => 0.5, 'street' => 0.2, 'money' => -0.2], 'push' => ['parts', 0.006]],
    'hunts' => ['say' => 'Fugitives brought in', 'most' => 2, 'who' => ['law' => 2.5, 'money' => 1, 'street' => -1, 'old' => -1], 'seed' => 'helped'],
    'courses' => ['say' => 'Courses finished', 'most' => 1, 'who' => ['press' => 2, 'money' => 1, 'union' => -0.5]],
    'trade_profit' => ['say' => 'Goods carried between cities', 'most' => 4, 'who' => ['union' => 0.8, 'money' => 0.4, 'law' => -0.3], 'once' => true, 'push' => ['fuel', 0.006], 'seed' => 'deal'],
    'spend' => ['say' => 'Money spent in shops', 'most' => 5, 'who' => ['money' => 0.3, 'union' => 0.1], 'once' => true],
    // for systems that call living_deed() themselves
    'drill' => ['say' => 'Oil brought up', 'most' => 3, 'who' => ['money' => 0.8, 'union' => 0.5, 'street' => -0.6], 'push' => ['fuel', -0.02]],
    'ship' => ['say' => 'Cargo landed', 'most' => 4, 'who' => ['union' => 0.8, 'law' => -0.4], 'push' => ['fuel', 0.006], 'seed' => 'deal'],
    'payroll' => ['say' => 'Wages paid by your company', 'most' => 1, 'who' => ['union' => 1.5, 'street' => 0.5, 'money' => -0.3], 'push' => ['work', 0.01]],
    'sprung' => ['say' => 'Getting somebody out of Blackmoor', 'most' => 1, 'who' => ['law' => -3, 'old' => 2, 'street' => 1.5, 'press' => 1], 'seed' => 'sprung'],
    'hid' => ['say' => 'Letting the wanted walk', 'most' => 2, 'who' => ['street' => 1.5, 'old' => 1, 'law' => -2]],
    'exposed' => ['say' => 'Your picture in the paper', 'most' => 1, 'who' => ['press' => -1.5, 'money' => -1.5, 'law' => -1]],
    'honest' => ['say' => 'False notes handed in', 'most' => 1, 'who' => ['law' => 1, 'money' => 0.5]],
    'prowl' => ['say' => 'Houses broken into', 'most' => 1, 'who' => ['street' => -1, 'law' => -0.6, 'old' => 0.5], 'seed' => 'house'],
    'returned' => ['say' => 'Something put back where it came from', 'most' => 2, 'who' => ['street' => 1.5, 'press' => 0.5], 'seed' => 'returned'],
    'night' => ['say' => 'Nights fought over a precinct', 'most' => 1, 'who' => ['law' => -1.5, 'press' => 1, 'street' => -0.5, 'old' => 0.8], 'push' => ['medicine', 0.012], 'seed' => 'beat'],
    'stood' => ['say' => 'Settling things at work', 'most' => 1, 'who' => ['union' => 2, 'street' => 1, 'money' => -0.5]],
    'gave_back' => ['say' => 'Putting something right', 'most' => 2, 'who' => ['street' => 1.5, 'press' => 0.5, 'old' => -0.5]],
    'leaned' => ['say' => 'Leaning on somebody who saw', 'most' => 2, 'who' => ['old' => 0.8, 'street' => -1.2, 'law' => -0.5]],
    'hushed' => ['say' => 'Paying people to forget', 'most' => 2, 'who' => ['old' => 0.5, 'law' => 0.3, 'press' => -0.8]],
    'conned' => ['say' => 'Long cons', 'most' => 1, 'who' => ['money' => -1.5, 'old' => 1, 'street' => 0.6, 'law' => -0.5], 'seed' => 'conned'],
    'outran' => ['say' => 'Losing the police', 'most' => 4, 'who' => ['law' => -1, 'street' => 0.6, 'press' => 0.3], 'seed' => 'chase'],
    'lamps' => ['say' => 'Keeping the lamps lit', 'most' => 3, 'who' => ['law' => 0.4, 'union' => 0.4, 'street' => -0.3]],
    'dark' => ['say' => 'A night in the dark', 'most' => 3, 'who' => ['street' => 0.4, 'old' => 0.4, 'law' => -0.3]],
];

// ---------------------------------------------------------------- the calendar

/** The day a moment falls on, as a number that goes up by one at each midnight. */
function living_day(?int $now = null): int
{
    return intdiv((int)strtotime(date('Y-m-d', $now ?? time()) . ' 00:00:00 UTC'), 86400);
}

function living_date(int $day, string $format = 'j F'): string
{
    return gmdate($format, $day * 86400);
}

/** Whose turn it is on a day. Sunday is nobody's. */
function living_turn(int $day): ?string
{
    $n = (int)gmdate('N', $day * 86400);
    foreach (MCC_POWERS as $key => $p) {
        if ($p['day'] === $n) {
            return $key;
        }
    }
    return null;
}

// ---------------------------------------------------------------- reading the state

function living_mood(array $s, string $a, string $b): int
{
    return (int)round($s['m'][$a . '|' . $b] ?? $s['m'][$b . '|' . $a] ?? 0);
}

function living_mood_add(array &$s, string $a, string $b, float $by): void
{
    $k = isset($s['m'][$a . '|' . $b]) ? $a . '|' . $b : $b . '|' . $a;
    $s['m'][$k] = round(max(-100, min(100, ($s['m'][$k] ?? 0) + $by)), 1);
}

/** The cities a power holds: [city => grip], firmest first. */
function living_held(array $s, string $f): array
{
    $out = array_map(fn (array $c): float => $c['g'], array_filter($s['c'], fn (array $c): bool => $c['h'] === $f));
    arsort($out);
    return $out;
}

function living_home_of(array $s, string $f): int
{
    foreach ($s['c'] as $id => $c) {
        if ($c['home'] === $f) {
            return (int)$id;
        }
    }
    return 0;
}

/** The other five, best liked first: [power => mood]. */
function living_moods(array $s, string $f): array
{
    $out = [];
    foreach (MCC_POWERS as $k => $p) {
        if ($k !== $f) {
            $out[$k] = living_mood($s, $f, $k);
        }
    }
    arsort($out);
    return $out;
}

/** Who a power has a pact with, or null. */
function living_ally(array $s, string $f): ?string
{
    foreach ($s['pacts'] as [$a, $b]) {
        if ($a === $f || $b === $f) {
            return $a === $f ? $b : $a;
        }
    }
    return null;
}

/**
 * What a power will do on its day, as things stand. The rules are the same for all six, are tried in this order, and
 * are printed on every power's page: ['act', 'on' => a power, 'city' => where, 'why' => in words].
 */
function living_plan(array $s, string $f): array
{
    $me = $s['f'][$f];
    $t = MCC_POWER_TEMPERS[$me['t']];
    $held = living_held($s, $f);
    $moods = living_moods($s, $f);
    $worst = (string)array_key_last($moods);
    $best = (string)array_key_first($moods);
    if ($me['w'] < $t['broke'] && $held) {
        return ['act' => 'squeeze', 'on' => '', 'city' => (int)array_key_first($held), 'why' => 'The till is low (' . round($me['w']) . ', and they squeeze under ' . $t['broke'] . ').'];
    }
    $home = living_home_of($s, $f);
    if ($home > 0 && $s['c'][$home]['h'] !== $f && $me['s'] >= 32) {
        return ['act' => 'push', 'on' => $s['c'][$home]['h'], 'city' => $home, 'why' => 'Somebody else holds their home city, and they feel strong enough to say so.'];
    }
    $theirs = living_held($s, $worst);
    if ($moods[$worst] <= $t['war'] && $me['s'] >= $s['f'][$worst]['s'] - 5 && $theirs) {
        return ['act' => 'push', 'on' => $worst, 'city' => (int)array_key_last($theirs), 'why' => 'Bad blood (' . $moods[$worst] . '), and they think they can win.'];
    }
    if ($me['s'] < MCC_LIVING_RECRUIT) {
        return ['act' => 'recruit', 'on' => '', 'city' => $home ?: (int)(array_key_first($held) ?? 0), 'why' => 'They are weak (' . round($me['s']) . ') and know it.'];
    }
    if ($moods[$best] >= $t['pact'] && living_ally($s, $f) === null && living_ally($s, $best) === null) {
        return ['act' => 'pact', 'on' => $best, 'city' => $home, 'why' => 'On good terms (' . $moods[$best] . '), and neither has a partner.'];
    }
    // the Courier's trade is exposing whoever is on top; the Department's is leaning on whoever it likes least
    $on = '';
    if ($f === 'press') {
        $by = array_map(fn (array $p): float => $p['s'], array_diff_key($s['f'], ['press' => 1]));
        arsort($by);
        $on = (string)array_key_first($by);
    } elseif ($f === 'law') {
        $on = $worst;
    }
    return ['act' => 'craft', 'on' => $on, 'city' => (int)(array_key_first($held) ?? $home), 'why' => 'Nothing pressing, so they go about their business.'];
}

// ---------------------------------------------------------------- moving it on

/** A first state. The seed makes each game's city its own; everything after comes from it, the date and the players. */
function living_new(array $cities, int $day, int $seed): array
{
    $s = ['seed' => $seed, 'day' => $day, 'f' => [], 'm' => [], 'c' => [], 'x' => [], 'base' => [], 'laws' => [], 'marks' => [], 'pacts' => [], 'arc' => null, 'told' => [], 'n' => 0, 'op' => []];
    $r = art_random($seed + 7);
    $r(0, 1);
    $tempers = array_keys(MCC_POWER_TEMPERS);
    foreach (MCC_POWERS as $k => $p) {
        $s['f'][$k] = ['w' => (float)$r(42, 62), 's' => (float)$r(44, 58)] + living_face($r, $tempers[$r(0, 3)], $day - $r(5, 40));
        foreach (MCC_POWERS as $o => $q) {
            if ($o !== $k && !isset($s['m'][$o . '|' . $k])) {
                $s['m'][$k . '|' . $o] = (float)((MCC_POWER_NATURE[$k . '|' . $o] ?? MCC_POWER_NATURE[$o . '|' . $k] ?? 0) + $r(-8, 8));
            }
        }
    }
    living_cities($s, $cities);
    return $s;
}

/** A leader: a face in the picture book, a name, a temper, and the day they took the chair. */
function living_face(Closure $r, string $temper, int $day): array
{
    static $names = null;
    $names ??= require dirname(__DIR__) . '/living/names.php';
    return ['face' => 700000 + $r(0, 99999), 'who' => $names['first'][$r(0, count($names['first']) - 1)] . ' ' . $names['last'][$r(0, count($names['last']) - 1)], 't' => $temper, 'since' => $day];
}

/** Cities come and go when staff edit the map: give a new one to the power it falls to, forget one that has gone. */
function living_cities(array &$s, array $cities): void
{
    $i = 0;
    $was = $s['c'];
    $s['c'] = [];
    foreach (array_keys($cities) as $id) {
        $home = MCC_POWER_HOMES[$i % count(MCC_POWER_HOMES)];
        $home = $i < count(MCC_POWER_HOMES) ? $home : '';                  // past the sixth, a city is nobody's home
        $s['c'][$id] = $was[$id] ?? ['h' => MCC_POWER_HOMES[$i % count(MCC_POWER_HOMES)], 'g' => 60.0, 'home' => $home];
        $s['c'][$id]['home'] = $home;
        $i++;
    }
}

/** Something that moves a price for a few days: kept in the state with its reason, which is what the page shows. */
function living_fx(array &$s, int $day, int $city, string $good, float $by, int $days, string $why): void
{
    $s['x'][] = ['c' => $city, 'g' => $good, 'a' => $by, 'to' => $day + $days, 'why' => $why];
    $s['x'] = array_slice($s['x'], -30);
}

/**
 * One day. Takes the state and what went in, gives back the state after it and what happened, as lines for the log.
 * $in: 'cities' => [id => name], 'n' => players active lately, 'op' => [power => their average standing with it],
 * 'weight' => [side a, side b] of the storyline that is running.
 */
function living_step(array $s, array $in): array
{
    $day = $s['day'] + 1;
    $s['day'] = $day;
    $said = [];
    $r = art_random(($s['seed'] * 31 + $day * 7919) & 0x7fffffff);
    $r(0, 1);
    $say = function (string $kind, string $f, string $o, int $city, string $text, string $why = '', bool $big = false) use (&$said, $day): void {
        $said[] = ['day' => $day, 'kind' => $kind, 'power' => $f, 'other' => $o, 'city' => $city, 'big' => $big ? 1 : 0, 'text' => substr($text, 0, 255), 'why' => substr($why, 0, 255)];
    };
    $name = fn (string $f): string => MCC_POWERS[$f]['name'];
    $place = fn (int $c): string => (string)($in['cities'][$c] ?? 'the city');
    living_cities($s, $in['cities']);
    $s['n'] = (int)($in['n'] ?? 0);
    $s['op'] = $in['op'] ?? [];
    $s['x'] = array_values(array_filter($s['x'], fn (array $x): bool => $x['to'] >= $day && isset($in['cities'][$x['c']])));
    $s['pacts'] = array_values(array_filter($s['pacts'], fn (array $p): bool => $p[2] > $day));

    // money and strength: income from what is held, upkeep that grows faster than income does, and what players think
    foreach (MCC_POWERS as $f => $p) {
        $me = &$s['f'][$f];
        $held = living_held($s, $f);
        $me['w'] += 1.7 + 1.5 * array_sum($held) / 100 - 0.058 * $me['s'] - 0.8 * max(0, count($held) - 1) ** 1.4 - ($me['w'] > 70 ? 1.2 : 0) + ($r(0, 20) - 10) / 10;
        $me['s'] += ($me['w'] - $me['s']) * 0.02 + (50 - $me['s']) * 0.03 + ($s['op'][$f] ?? 0) * 0.04 + ($held ? 0 : 1.2);      // a power with nothing left is everybody's favourite
        $me['w'] = round(max(0, min(100, $me['w'])), 2);
        $me['s'] = round(max(8, min(92, $me['s'])), 2);
        unset($me);
    }
    foreach ($s['c'] as $id => &$c) {
        // at home a hold settles firm. In somebody else's city it loosens, the longer the looser, until they can take it back
        $firm = $c['home'] === $c['h'] ? 66 : max(12, 45 - ($day - ($c['since'] ?? $day)) / 2);
        $c['g'] = round(max(6, min(95, $c['g'] + ($c['g'] < $firm ? 1.3 : -0.9))), 1);
    }
    unset($c);
    foreach ($s['m'] as $k => $m) {
        [$a, $b] = explode('|', $k);
        $rest = MCC_POWER_NATURE[$k] ?? MCC_POWER_NATURE[$b . '|' . $a] ?? 0;
        $s['m'][$k] = round($m + ($rest - $m) * 0.03 + ($r(0, 20) - 10) / 10, 1);
    }

    // the move
    $f = living_turn($day);
    if ($f !== null) {
        $plan = living_plan($s, $f);
        $me = &$s['f'][$f];
        $on = $plan['on'];
        $city = $plan['city'];
        $lines = living_lines();
        $pick = fn (array $of): string => strtr($of[$r(0, count($of) - 1)], ['{me}' => $name($f), '{city}' => $place($city), '{on}' => $on !== '' ? $name($on) : '', '{lead}' => $me['who'], '{rival}' => $on !== '' ? $s['f'][$on]['who'] : '']);
        if ($plan['act'] === 'squeeze') {
            $me['w'] = min(100, $me['w'] + 16);
            $s['c'][$city]['g'] = max(5, $s['c'][$city]['g'] - 12);
            living_mood_add($s, $f, $f === 'street' ? 'money' : 'street', -5);
            $good = MCC_POWERS[$f]['good'];
            living_fx($s, $day, $city, $good, 0.14, 4, $name($f) . ' is squeezing ' . $place($city));
            living_fx($s, $day, $city, 'favours', 0.05, 4, $name($f) . ' is squeezing ' . $place($city));
            $say('squeeze', $f, '', $city, $pick($lines['squeeze'][$f]), $plan['why']);
        } elseif ($plan['act'] === 'push') {
            // strength against strength, with a little luck; the defender's partner stands in the way
            $foe = &$s['f'][$on];
            $friend = living_ally($s, $on);
            $force = max(8, 30 + ($me['s'] - $foe['s']) / 2 + $r(-8, 8)) * ($friend !== null && $friend !== $f ? 0.55 : 1);
            $me['w'] = max(0, $me['w'] - 8);
            $me['s'] = max(8, $me['s'] - 2.5);
            $foe['s'] = max(8, $foe['s'] - 3);
            living_mood_add($s, $f, $on, -4);
            $s['pacts'] = array_values(array_filter($s['pacts'], fn (array $p): bool => !(in_array($f, $p, true) && in_array($on, $p, true))));
            $why = $name($f) . ' and ' . $name($on) . ' are fighting over ' . $place($city);
            living_fx($s, $day, $city, 'arms', 0.12, 4, $why);
            living_fx($s, $day, $city, 'medicine', 0.10, 4, $why);
            living_fx($s, $day, $city, 'work', -0.06, 4, $why);
            $s['c'][$city]['g'] = round($s['c'][$city]['g'] - $force, 1);
            if ($s['c'][$city]['g'] <= 5) {
                $s['c'][$city]['h'] = $f;
                $s['c'][$city]['g'] = 40.0;
                $s['c'][$city]['since'] = $day;
                $say('turn', $f, $on, $city, $pick($lines['turn']), $plan['why'], true);
            } else {
                $say('push', $f, $on, $city, $pick($lines['push'][$f]) . ($friend !== null && $friend !== $f ? ' ' . $name($friend) . ' stood with them.' : ''), $plan['why']);
            }
            unset($foe);
        } elseif ($plan['act'] === 'recruit') {
            $me['w'] = max(0, $me['w'] - 5);
            $me['s'] = min(92, $me['s'] + 9);
            living_fx($s, $day, $city, 'work', 0.12, 5, $name($f) . ' is hiring in ' . $place($city));
            $say('recruit', $f, '', $city, $pick($lines['recruit']), $plan['why']);
        } elseif ($plan['act'] === 'pact') {
            $s['pacts'][] = [$f, $on, $day + MCC_LIVING_PACT_DAYS];
            living_mood_add($s, $f, $on, 6);
            foreach ([$f, $on] as $both) {
                $s['f'][$both]['s'] = min(92, $s['f'][$both]['s'] + 2);
            }
            foreach (living_moods($s, $f) as $o => $mood) {                  // the friend of my enemy
                if ($o !== $on && living_mood($s, $on, $o) <= -40) {
                    living_mood_add($s, $f, $o, -4);
                }
            }
            $say('pact', $f, $on, $city, $pick($lines['pact']), $plan['why'], false);
        } else {
            $me['w'] = min(100, $me['w'] + 1.5);
            $me['s'] = min(92, $me['s'] + 1);
            $where = array_filter(array_keys(living_held($s, $f)) ?: [$city], fn (int $id): bool => isset($s['c'][$id]));      // a game may have no cities yet
            foreach ($where as $id) {
                $s['c'][$id]['g'] = min(95, $s['c'][$id]['g'] + ($s['c'][$id]['h'] === $f ? 5 : 0));
            }
            foreach (['union' => [['fuel', -0.12, 'The Ropewalk is landing everything on time'], ['food', -0.06, 'The Ropewalk is landing everything on time']], 'press' => [['work', 0.06, 'The Courier is printing extra editions']],
                'old' => [['finery', -0.12, 'The Four Houses are clearing an attic'], ['drink', -0.08, 'The Four Houses have opened a cellar']], 'law' => [['favours', 0.14, 'The Department is sweeping the streets']],
                'money' => [['work', 0.12, 'The Hill is building'], ['parts', 0.10, 'The Hill is building']], 'street' => [['food', -0.12, 'The Long Table is feeding people'], ['medicine', -0.10, 'The Long Table is running a clinic']]][$f] as [$good, $by, $why]) {
                foreach (array_slice($where, 0, 3) as $id) {
                    living_fx($s, $day, (int)$id, $good, $by, 4, $why);
                }
            }
            if ($on !== '') {
                $s['f'][$on]['s'] = max(8, $s['f'][$on]['s'] - ($f === 'press' ? 4 : 2));
                living_mood_add($s, $f, $on, -6);
            }
            $say('craft', $f, $on, $city, $pick($lines['craft'][$f]), $plan['why']);
        }
        unset($me);
    } else {
        // Sunday. Nobody moves, but a power stretched over too many cities loses the one that wants it least
        foreach (array_keys(MCC_POWERS) as $k) {
            $held = living_held($s, $k);
            if (count($held) < MCC_LIVING_TOO_MANY) {
                continue;
            }
            foreach (array_reverse(array_keys($held)) as $id) {
                $own = $s['c'][$id]['home'];
                $to = $own !== '' && $own !== $k ? $own : '';
                if ($to === '' && $own === '') {                            // nobody's home: the weakest of the rest picks it up
                    $by = array_map(fn (array $p): float => $p['s'], array_diff_key($s['f'], [$k => 1]));
                    asort($by);
                    $to = (string)array_key_first($by);
                }
                if ($to !== '') {
                    $s['c'][$id]['h'] = $to;
                    $s['c'][$id]['g'] = 45.0;
                    $s['c'][$id]['since'] = $day;
                    $s['f'][$to]['s'] = min(92, $s['f'][$to]['s'] + 5);
                    $say('turn', $to, $k, (int)$id, $place((int)$id) . ' has turned out ' . $name($k) . '. The streets are ' . $name($to) . '\'s again.', 'Nobody holds ' . MCC_LIVING_TOO_MANY . ' cities for long: on a Sunday the one that wants them least throws them out.', true);
                    break;
                }
            }
        }
        // a chair changes hands: when a power is on its knees, or when somebody has sat in it a long time
        foreach (array_keys(MCC_POWERS) as $k) {
            $years = $day - $s['f'][$k]['since'];
            $chance = ($s['f'][$k]['s'] < 24 ? 30 : 0) + ($years > 75 ? 12 : 0) + ($s['f'][$k]['t'] === 'greedy' && $s['f'][$k]['w'] > 70 ? 8 : 0);
            if ($years > 13 && $r(1, 100) <= $chance) {
                living_succeed($s, $k, $day, $r, $say, $s['f'][$k]['s'] < 24 ? 'They were losing, and somebody had to be to blame.' : 'Nobody keeps a chair for ever.');
            }
        }
    }
    living_arc_day($s, $day, $in, $r, $say);
    return [$s, $said];
}

/** A new leader takes over a power, and lets some of the old quarrels go. */
function living_succeed(array &$s, string $f, int $day, Closure $r, callable $say, string $why): void
{
    $old = $s['f'][$f]['who'];
    $tempers = array_values(array_diff(array_keys(MCC_POWER_TEMPERS), [$s['f'][$f]['t']]));
    $new = living_face($r, $tempers[$r(0, count($tempers) - 1)], $day);
    $s['f'][$f] = ['w' => min(100, $s['f'][$f]['w'] + 5), 's' => min(92, $s['f'][$f]['s'] + 8)] + $new;
    foreach (array_keys(living_moods($s, $f)) as $o) {
        living_mood_add($s, $f, $o, (((MCC_POWER_NATURE[$f . '|' . $o] ?? MCC_POWER_NATURE[$o . '|' . $f] ?? 0)) - living_mood($s, $f, $o)) / 2);
    }
    $gone = ['has retired to the coast, by train, with one bag', 'was found in the river, dressed for dinner', 'is assisting with enquiries', 'went out for cigarettes on Friday', 'has resigned, according to a letter in somebody else\'s handwriting'];
    $say('face', $f, '', living_home_of($s, $f), MCC_POWERS[$f]['name'] . ": {$old} " . $gone[$r(0, count($gone) - 1)] . ". {$new['who']} has the chair now.", $why, true);
}

function living_lines(): array
{
    static $lines = null;
    return $lines ??= require dirname(__DIR__) . '/living/lines.php';
}

// ---------------------------------------------------------------- the month's storyline

function living_arcs(): array
{
    static $arcs = null;
    return $arcs ??= require dirname(__DIR__) . '/living/arcs.php';
}

/** How the storyline stands, as side A's share in percent: half from the strength of the two powers, half from what players have done. */
function living_arc_share(array $s, array $weight): int
{
    $a = $s['f'][$s['arc']['a']]['s'];
    $b = $s['f'][$s['arc']['b']]['s'];
    $powers = $a / max(1, $a + $b);
    $people = $weight[0] + $weight[1] > 0 ? ($weight[0] + 2) / ($weight[0] + $weight[1] + 4) : 0.5;
    return (int)round(100 * (0.5 * $powers + 0.5 * $people));
}

/** The ending a share comes to: 'a', 'b', or 'c' when neither side has it by enough. */
function living_arc_end(int $share): string
{
    return $share >= 54 ? 'a' : ($share <= 46 ? 'b' : 'c');
}

function living_arc_text(array $s, string $text, array $cities): string
{
    [$a, $b] = [$s['arc']['a'], $s['arc']['b']];
    return strtr($text, ['{city}' => (string)($cities[$s['arc']['city']] ?? 'the city'), '{a}' => MCC_POWERS[$a]['name'], '{b}' => MCC_POWERS[$b]['name'], '{leada}' => $s['f'][$a]['who'], '{leadb}' => $s['f'][$b]['who']]);
}

/** Begins a storyline on the first day of a month, moves it on through the month, and ends it when the month has gone. */
function living_arc_day(array &$s, int $day, array &$in, Closure $r, callable $say): void
{
    $month = living_date($day, 'Y-m');
    $arcs = living_arcs();
    $weight = $in['weight'] ?? [0, 0];
    if ($s['arc'] !== null && $s['arc']['month'] !== $month) {
        $arc = $s['arc'];
        $def = $arcs[$arc['key']];
        $share = living_arc_share($s, $weight);
        $how = living_arc_end($share);
        $end = $def['ends'][$how];
        $text = living_arc_text($s, $end['text'], $in['cities']);
        $say('end', $arc['a'], $arc['b'], $arc['city'], $def['title'] . ': ' . $end['name'] . '. ' . $text, 'It ended ' . $share . ' to ' . (100 - $share) . '.', true);
        $GLOBALS['mcc_living_ended'][] = ['month' => $arc['month'], 'arc' => $arc['key'], 'ending' => $how, 'a' => $arc['a'], 'b' => $arc['b'], 'city' => $arc['city'], 'share' => $share];
        if ($how !== 'c') {
            $won = $arc[$how];
            $lost = $arc[$how === 'a' ? 'b' : 'a'];
            $s['f'][$won]['s'] = min(92, $s['f'][$won]['s'] + 6);
            $s['f'][$lost]['s'] = max(8, $s['f'][$lost]['s'] - 6);
            if (isset($end['face'])) {
                living_succeed($s, $end['face'] === 'won' ? $won : $lost, $day, $r, $say, 'It followed from ' . $def['title'] . '.');
            }
        }
        if (isset($end['law'])) {
            foreach ($s['laws'] as $i => $l) {
                if ($l['name'] === $end['law'][0]) {
                    array_splice($s['laws'], $i, 1);
                    break;
                }
            }
            $s['laws'][] = ['name' => $end['law'][0], 'does' => $end['law'][1], 'text' => $end['law'][2], 'since' => $day];
            while (count($s['laws']) > MCC_LIVING_LAWS) {
                $gone = array_shift($s['laws']);
                $say('law', '', '', 0, $gone['name'] . ' has been struck off the books.', 'The city keeps ' . MCC_LIVING_LAWS . ' such laws at a time. The oldest goes.', true);
            }
        }
        if (isset($end['price'])) {
            [$good, $by] = $end['price'];
            $k = $arc['city'] . '|' . $good;
            $was = $s['base'][$k]['a'] ?? 0;
            $s['base'][$k] = ['a' => round(max(-0.12, min(0.12, $was + $by)), 3), 'why' => $def['title'] . ', ' . living_date($day - 1, 'F Y')];
        }
        if (isset($end['mark'])) {
            $s['marks'][$arc['city']] = ['is' => $end['mark'][0], 'text' => $end['mark'][1], 'since' => $day];
        }
        $s['told'] = array_slice(array_merge($s['told'], [$arc['key']]), -5);
        $s['arc'] = null;
        $in['weight'] = [0, 0];                      // the next one starts level
    }
    if ($s['arc'] === null) {
        // the storyline whose two sides are angriest with each other and strongest, of those not told lately
        $best = null;
        foreach ($arcs as $key => $def) {
            if (in_array($key, $s['told'], true)) {
                continue;
            }
            $score = -living_mood($s, $def['a'], $def['b']) + ($s['f'][$def['a']]['s'] + $s['f'][$def['b']]['s']) / 4 + $r(0, 20);
            if ($best === null || $score > $best[1]) {
                $best = [$key, $score];
            }
        }
        $key = $best[0];
        $def = $arcs[$key];
        $s['arc'] = ['key' => $key, 'month' => $month, 'a' => $def['a'], 'b' => $def['b'], 'city' => living_home_of($s, $def['at']) ?: (int)array_key_first($s['c']), 'day' => $day, 'part' => 0, 'text' => []];
        $text = living_arc_text($s, $def['open'], $in['cities']);
        $s['arc']['text'][] = [$day, $text];
        $say('arc', $def['a'], $def['b'], $s['arc']['city'], $def['title'] . '. ' . $text, 'Of all the quarrels in the city, this one was nearest the boil.', true);
        return;
    }
    // two turns on the way, told from the side that is ahead
    $date = (int)living_date($day, 'j');
    $part = $date >= 21 ? 2 : ($date >= 11 ? 1 : 0);
    if ($part > $s['arc']['part']) {
        $s['arc']['part'] = $part;
        $ahead = living_arc_share($s, $weight) >= 50 ? 'a' : 'b';
        $text = living_arc_text($s, $arcs[$s['arc']['key']]['turns'][$part - 1][$ahead], $in['cities']);
        $s['arc']['text'][] = [$day, $text];
        $say('arc', $s['arc']['a'], $s['arc']['b'], $s['arc']['city'], $text, 'The storyline turns towards whoever is ahead.');
    }
}

// ---------------------------------------------------------------- keeping it, and settling it once

/** To and from the text a row holds. The game's words are ISO-8859-1 and JSON's are UTF-8, so a city called Zurich with its dots on survives the trip. */
function living_pack(array $data): string
{
    array_walk_recursive($data, function (mixed &$v): void {
        $v = is_string($v) ? mb_convert_encoding($v, 'UTF-8', 'ISO-8859-1') : $v;
    });
    return json_encode($data, JSON_THROW_ON_ERROR);
}

function living_unpack(?string $text): ?array
{
    $data = json_decode((string)$text, true);
    if (!is_array($data)) {
        return null;
    }
    array_walk_recursive($data, function (mixed &$v): void {
        $v = is_string($v) ? mb_convert_encoding($v, 'ISO-8859-1', 'UTF-8') : $v;
    });
    return $data;
}

/** The state of the city, read once for a page. */
function living_state(bool $fresh = false): array
{
    global $db, $set;
    static $kept = null;
    if (!$fresh && $kept === null && ($set['engine_living_day'] ?? '') === (string)living_day()) {
        $kept = living_unpack((string)($set['engine_living_state'] ?? ''));          // the copy that came with the settings
    }
    if ($fresh || $kept === null) {
        $read = fn (): ?array => living_unpack((string)$db->value('SELECT `state` FROM `v4_living` WHERE `id` = 1', [], ''));
        $kept = $read();
        if ($kept === null) {
            living_settle();
            $kept = $read() ?? living_new([], living_day(), 1);
        }
    }
    return $kept;
}

/**
 * Bring the city up to today. Whoever loads the first page of the day does it, with the row locked; anybody arriving
 * at the same moment waits a few thousandths of a second and then finds nothing left to do. Either every day owed is
 * worked out, logged and reported, or none is. Returns the number of days moved.
 */
function living_settle(?int $now = null): int
{
    global $db, $set;
    $now ??= time();
    $today = living_day($now);
    $moved = 0;
    $db->transaction(function () use ($db, $today, &$moved, &$set) {
        // not INSERT IGNORE: that shares the row, and two sharers who both want it to themselves wait for each other for ever
        $db->run('INSERT INTO `v4_living` (`id`, `day`, `state`) VALUES (1, 0, \'\') ON DUPLICATE KEY UPDATE `id` = `id`');
        $row = $db->row('SELECT `day`, `state` FROM `v4_living` WHERE `id` = 1 FOR UPDATE');
        $s = living_unpack((string)$row['state']);
        $cities = [];
        foreach ($db->all('SELECT `cityid`, `cityname` FROM `cities` ORDER BY `cityid`') as $c) {
            $cities[(int)$c['cityid']] = html_entity_decode((string)$c['cityname'], ENT_QUOTES, 'ISO-8859-1');
        }
        $new = !is_array($s);
        if ($new) {
            $s = living_new($cities, $today - MCC_LIVING_PAST, random_int(1, 2000000000));
        }
        if ($s['day'] >= $today) {
            if (array_keys($cities) !== array_keys($s['c'])) {              // staff have changed the map since this morning
                living_cities($s, $cities);
            }
            living_keep($s);                                                // and the settings had fallen behind, or this would not have been asked
            $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_living_day'", [(string)$s['day']]);
            return;
        }
        $s['day'] = max($s['day'], $today - MCC_LIVING_CATCH_UP);
        $in = ['cities' => $cities, 'n' => 0, 'op' => [], 'weight' => [0, 0]];
        if (!$new) {
            // the last few days' regulars, and what they make of each power between them. Anyone's word counts the same
            $avg = $db->row('SELECT COUNT(*) AS `n`, ' . implode(', ', array_map(fn (string $f): string => "AVG(`{$f}_`) / 100 AS `{$f}`", array_keys(MCC_POWERS))) . ' FROM `v4_standing` WHERE `last` >= ?', [($today - 3) * 86400]);
            $in['n'] = (int)$avg['n'];
            foreach (array_keys(MCC_POWERS) as $f) {
                $in['op'][$f] = $in['n'] > 0 ? round((float)$avg[$f], 2) : 0;
            }
            if ($s['arc'] !== null) {
                $in['weight'] = living_weights($s['arc']['month']);
            }
        }
        $GLOBALS['mcc_living_ended'] = [];
        $said = [];
        while ($s['day'] < $today) {
            [$s, $more] = living_step($s, $in);
            $said = array_merge($said, $more);
            $moved++;
        }
        foreach ($said as $l) {
            $db->insert('v4_living_log', $l);
        }
        foreach (array_slice(array_filter($said, fn (array $l): bool => $l['day'] === $today || (!$new && $l['big'])), -6) as $l) {
            wire_post('event', 0, $l['text'], $l['city']);
        }
        foreach ($GLOBALS['mcc_living_ended'] as $e) {
            living_remember($e, $s);
        }
        living_keep($s);
        $db->exec('DELETE FROM `v4_living_log` WHERE `big` = 0 AND `day` < ?', [$today - MCC_LIVING_LOG_DAYS]);
        $marks = implode(',', array_map(fn (int $c, array $m): string => $c . ':' . $m['is'], array_keys($s['marks']), $s['marks']));
        $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_living_marks'", [$marks]);
        $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_living_day'", [(string)$today]);
        $set['engine_living_marks'] = $marks;
    });
    $set['engine_living_day'] = (string)$today;
    if ($moved > 0) {
        living_state(true);
    }
    return $moved;
}

/** Write the state down, with the copy that travels with the settings. Only under the lock in living_settle(). */
function living_keep(array $s): void
{
    global $db, $set;
    $text = living_pack($s);
    $db->exec('UPDATE `v4_living` SET `day` = ?, `state` = ? WHERE `id` = 1', [$s['day'], $text]);
    $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_living_state'", [$text]);
    $set['engine_living_state'] = $text;
}

/** Whether the city touches players at all. The setting engine_living is 'off' when staff, or a test that counts exact sums, want listed prices and plain pay. */
function living_on(): bool
{
    global $set;
    return ($set['engine_living'] ?? '') !== 'off';
}

/** What players have put behind each side of a month's storyline. A square root, so that many people outweigh one busy one. */
function living_weights(string $month): array
{
    global $db;
    $w = $db->row('SELECT COALESCE(SUM(SQRT(`a`)), 0) AS `a`, COALESCE(SUM(SQRT(`b`)), 0) AS `b` FROM `v4_living_weight` WHERE `month` = ?', [$month]);
    return [(float)$w['a'], (float)$w['b']];
}

/** Write a finished storyline into the city's history with the players who mattered most, and send those who backed the winner a visitor. */
function living_remember(array $end, array $s): void
{
    global $db;
    $names = [];
    foreach (['a', 'b'] as $side) {
        foreach ($db->all("SELECT `w`.`userid`, `u`.`username`, ROUND(`w`.`{$side}`) AS `n` FROM `v4_living_weight` AS `w` INNER JOIN `users` AS `u` ON `u`.`userid` = `w`.`userid`
                           WHERE `w`.`month` = ? AND `w`.`{$side}` >= 1 AND `w`.`{$side}` > `w`.`" . ($side === 'a' ? 'b' : 'a') . "` ORDER BY `w`.`{$side}` DESC, `w`.`userid` LIMIT 3", [$end['month']]) as $u) {
            $names[$side][] = ['id' => (int)$u['userid'], 'name' => (string)$u['username'], 'n' => (int)$u['n']];
        }
    }
    $people = (int)$db->value('SELECT COUNT(*) FROM `v4_living_weight` WHERE `month` = ?', [$end['month']]);
    $db->run('INSERT IGNORE INTO `v4_living_history` (`month`, `arc`, `ending`, `a`, `b`, `city`, `share`, `people`, `names`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [$end['month'], $end['arc'], $end['ending'], $end['a'], $end['b'], $end['city'], $end['share'], $people, living_pack($names)]);
    if ($end['ending'] !== 'c' && function_exists('folk_thanks')) {
        folk_thanks($end, $s);
    }
}

// ---------------------------------------------------------------- where a player stands

/** A player's standing with everything about it worked out for this moment, or an empty one if they have none yet. */
function living_row(?array $row, int $now): array
{
    $out = ['s' => array_fill_keys(array_keys(MCC_POWERS), 0), 'at' => $now, 'deeds' => 0, 'seeded' => 0, 'today' => [], 'recent' => [], 'marks' => [], 'new' => $row === null];
    if ($row === null) {
        return $out;
    }
    // it fades in whole hundredths, and the clock is moved on only by what was used, so many small visits fade no slower than one long one
    $step = intdiv(86400, MCC_STANDING_FADE);
    $fade = intdiv(max(0, $now - (int)$row['at']), $step);
    foreach (array_keys(MCC_POWERS) as $f) {
        $v = (int)$row[$f . '_'];
        $out['s'][$f] = $v > 0 ? max(0, $v - $fade) : min(0, $v + $fade);
    }
    $out['at'] = (int)$row['at'] + $fade * $step;
    $out['deeds'] = (int)$row['deeds'];
    $out['seeded'] = (int)$row['seeded'];
    $today = living_unpack((string)$row['today']) ?? [];
    $out['today'] = ($today['d'] ?? 0) === living_day($now) ? $today : [];
    $out['recent'] = living_unpack((string)$row['recent']) ?? [];
    $out['marks'] = living_unpack((string)$row['marks']) ?? [];
    return $out;
}

/** Where a player stands, read once for a page. Anything they have just done is counted first. */
function living_me(int $userid, bool $fresh = false): array
{
    global $db;
    if (isset($GLOBALS['mcc_living_queue'][$userid])) {
        living_flush($userid);
        $fresh = true;
    }
    $kept = &$GLOBALS['mcc_living_me'];
    if ($fresh || !isset($kept[$userid])) {
        $kept[$userid] = living_row($db->row('SELECT * FROM `v4_standing` WHERE `userid` = ?', [$userid]), time());
    }
    return $kept[$userid];
}

/** Standing with one power, -100 to 100. */
function living_standing(int $userid, string $power): float
{
    return (living_me($userid)['s'][$power] ?? 0) / 100;
}

/** 0 close, 1 friend, 2 unwelcome, 3 marked; null for nobody in particular. $v in points. */
function living_band(float $v): ?int
{
    return match (true) { $v >= MCC_STANDING_CLOSE => 0, $v >= MCC_STANDING_FRIEND => 1, $v <= -MCC_STANDING_CLOSE => 3, $v <= -MCC_STANDING_FRIEND => 2, default => null };
}

function living_word(float $v): string
{
    return match (living_band($v)) { 0 => 'One of theirs', 1 => 'A friend', 2 => 'Unwelcome', 3 => 'Marked', default => $v >= 5 ? 'Known, kindly' : ($v <= -5 ? 'Known, not kindly' : 'A stranger') };
}

/** Lock a player's standing to change it. Call inside a transaction. */
function living_lock(int $userid, int $now): array
{
    global $db;
    $db->run("INSERT INTO `v4_standing` (`userid`, `at`, `last`, `today`, `recent`, `marks`) VALUES (?, ?, ?, '', '', '') ON DUPLICATE KEY UPDATE `userid` = `userid`", [$userid, $now, $now]);
    return living_row($db->row('SELECT * FROM `v4_standing` WHERE `userid` = ? FOR UPDATE', [$userid]), $now);
}

function living_save(int $userid, array $me, int $now): void
{
    global $db;
    $s = $me['s'];
    $me['today']['d'] = living_day($now);
    $db->exec('UPDATE `v4_standing` SET ' . implode(', ', array_map(fn (string $f): string => "`{$f}_` = ?", array_keys(MCC_POWERS))) . ', `at` = ?, `last` = ?, `deeds` = ?, `seeded` = ?, `today` = ?, `recent` = ?, `marks` = ? WHERE `userid` = ?',
        [...array_map(fn (string $f): int => max(-10000, min(10000, (int)$s[$f])), array_keys(MCC_POWERS)), $me['at'], $now, $me['deeds'], $me['seeded'], living_pack($me['today']), living_pack(array_slice($me['recent'], -14)), living_pack(array_slice($me['marks'], -40)), $userid]);
    unset($GLOBALS['mcc_living_me'][$userid]);
}

/**
 * What a deed comes to once the city's quarrels are counted: points in, points out. Pleasing a power annoys whoever is
 * at its throat by half as much and warms its partner by a quarter. This is why nobody can please everyone.
 */
function living_ripple(array $s, array $who): array
{
    $out = $who;
    foreach ($who as $f => $d) {
        if ($d <= 0) {
            continue;
        }
        $ally = living_ally($s, $f);
        foreach (living_moods($s, $f) as $o => $mood) {
            if ($mood <= -50) {
                $out[$o] = ($out[$o] ?? 0) - $d / 2;
            } elseif ($o === $ally) {
                $out[$o] = ($out[$o] ?? 0) + $d / 4;
            }
        }
    }
    return array_filter($out, fn (float|int $d): bool => abs($d) >= 0.005);
}

/** Move a player's standing, in points. Going further out takes more than coming back. Returns what it came to, in hundredths. */
function living_move(array &$me, array $who): array
{
    $out = [];
    foreach ($who as $f => $d) {
        $was = $me['s'][$f];
        if (($d > 0) === ($was > 0)) {
            $d *= 1 - ($was / 10000) ** 2;
        }
        $me['s'][$f] = max(-10000, min(10000, $was + (int)round($d * 100)));
        if ($me['s'][$f] !== $was) {
            $out[$f] = $me['s'][$f] - $was;
        }
    }
    return $out;
}

/** Keep the reason beside the change, adding to the last line when it is more of the same. */
function living_note(array &$me, string $why, array $moved, int $now): void
{
    if (!$moved) {
        return;
    }
    $i = array_key_last($me['recent']);
    if ($i !== null && $me['recent'][$i][1] === $why && $me['recent'][$i][0] > $now - 43200) {
        foreach ($moved as $f => $d) {
            $me['recent'][$i][2][$f] = ($me['recent'][$i][2][$f] ?? 0) + $d;
        }
        $me['recent'][$i][0] = $now;
    } else {
        $me['recent'][] = [$now, $why, $moved];
    }
}

/**
 * Report something a player did. It is noted here and written down after the page has been sent, so it adds nothing to
 * a page's work and holds no lock while a page is busy with its own. $deed is a line in MCC_DEEDS; $about is a name or
 * a place the person who may turn up later will mention.
 */
function living_deed(int $userid, string $deed, int $times = 1, string $about = '', string $whom = ''): void
{
    if (!isset(MCC_DEEDS[$deed]) || $times < 1 || $userid < 1) {
        return;
    }
    among_deed($userid, $deed, $times);                             // and what it does to their name in this city (engine/mods/Among.php)
    if (!isset($GLOBALS['mcc_living_queue'])) {
        $GLOBALS['mcc_living_queue'] = [];
        register_shutdown_function('living_flush');
    }
    $q = &$GLOBALS['mcc_living_queue'][$userid][$deed];
    $q = ['n' => ($q['n'] ?? 0) + (isset(MCC_DEEDS[$deed]['once']) ? 1 : $times), 'about' => $about !== '' ? $about : ($q['about'] ?? ''), 'whom' => $about . $whom !== '' ? $whom : ($q['whom'] ?? '')];
}

/** Write down what has been reported: each player's standing in one short transaction, then the prices it moved. */
function living_flush(?int $only = null): void
{
    global $db, $ir;
    $todo = $GLOBALS['mcc_living_queue'] ?? [];
    $todo = $only === null ? $todo : array_intersect_key($todo, [$only => 1]);
    ksort($todo);
    $now = time();
    foreach ($todo as $userid => $deeds) {
        unset($GLOBALS['mcc_living_queue'][$userid]);
        $s = living_state();
        $u = isset($ir['userid']) && (int)$ir['userid'] === $userid ? $ir : $db->row('SELECT `location`, `level` FROM `users` WHERE `userid` = ?', [$userid]);
        if ($u === null) {
            continue;
        }
        $city = (int)$u['location'];
        $holder = $s['c'][$city]['h'] ?? null;
        $db->transaction(function () use ($db, $userid, $deeds, $s, $u, $city, $holder, $now) {
            $me = living_lock($userid, $now);
            $weight = ['a' => 0.0, 'b' => 0.0];
            foreach ($deeds as $deed => $d) {
                $def = MCC_DEEDS[$deed];
                $before = $me['today'][$deed] ?? 0;
                $n = min($d['n'], max(0, $def['most'] - $before));
                $me['deeds'] += $d['n'];
                if (isset($def['push'])) {
                    market_push($def['push'][0], $city, $def['push'][1] * min(10, $d['n']));
                }
                if ($n < 1) {
                    continue;
                }
                $me['today'][$deed] = $before + $n;
                $who = $def['who'];
                if (isset($def['ground']) && $holder !== null && $holder !== 'old') {
                    $who[$holder] = ($who[$holder] ?? 0) - 0.3;
                }
                $moved = living_move($me, array_map(fn (float|int $p): float => $p * $n, living_ripple($s, $who)));
                living_note($me, $def['say'], $moved, $now);
                foreach (['a', 'b'] as $side) {
                    $weight[$side] += $s['arc'] !== null ? max(0, $moved[$s['arc'][$side]] ?? 0) / 100 : 0;
                }
                if (isset($def['seed'])) {
                    folk_seed($userid, $me, $def['seed'], $d['about'], $city, (int)$u['level'], $s, $now, $d['whom']);
                }
            }
            living_save($userid, $me, $now);
            living_weigh($userid, $s, $weight);
        });
    }
}

/** Count a player towards the month's storyline. */
function living_weigh(int $userid, array $s, array $weight): void
{
    global $db;
    if ($s['arc'] !== null && $weight['a'] + $weight['b'] > 0) {
        $db->run('INSERT INTO `v4_living_weight` (`month`, `userid`, `a`, `b`) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE `a` = `a` + VALUES(`a`), `b` = `b` + VALUES(`b`)', [$s['arc']['month'], $userid, round($weight['a'], 2), round($weight['b'], 2)]);
    }
}

// ---------------------------------------------------------------- what standing opens and closes

/** Where a player is. The page's own player is known already; wages ask about everybody in one go, so those are fetched together. */
function living_where(int $userid): int
{
    global $db, $ir;
    if (isset($ir['userid']) && (int)$ir['userid'] === $userid) {
        return (int)$ir['location'];
    }
    static $asked = 0;
    $kept = &$GLOBALS['mcc_living_at'];
    if (!isset($kept[$userid])) {
        if (++$asked > 4) {
            $now = time();
            foreach ($db->all('SELECT `s`.*, `u`.`location` FROM `v4_standing` AS `s` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` WHERE `u`.`job` > 0') as $r) {
                $GLOBALS['mcc_living_me'][(int)$r['userid']] ??= living_row($r, $now);
                $kept[(int)$r['userid']] = (int)$r['location'];
            }
            if (!isset($kept[$userid])) {                                    // never done anything the city would notice
                $GLOBALS['mcc_living_me'][$userid] ??= living_row(null, $now);
                $kept[$userid] = 0;
            }
            $asked = -1000000;
        }
        if (!isset($kept[$userid])) {                                        // where they are and where they stand, in one read
            beside_row('living', $userid);
        }
    }
    return $kept[$userid];
}
beside('living', '`ls`.*, `u`.`location`', 'LEFT JOIN `v4_standing` AS `ls` ON `ls`.`userid` = `w`.`who`', function (int $id, array $r): void {
    $GLOBALS['mcc_living_at'][$id] ??= (int)$r['location'];
    $GLOBALS['mcc_living_me'][$id] ??= living_row(isset($r['userid']) ? $r : null, time());
});

/** Everything the powers and the laws do for one player in one city: [kind => [[percent, why], ...]]. The page that explains it and the bonus itself both read this. */
function living_gives(array $s, array $me, int $city): array
{
    $out = [];
    $holder = $s['c'][$city]['h'] ?? null;
    foreach (MCC_STANDING_GIVES as $f => $kinds) {
        $band = living_band($me['s'][$f] / 100);
        if ($band === null) {
            continue;
        }
        foreach ($kinds as $kind => $by) {
            $out[$kind][] = [$by[$band] * ($holder === $f ? 2 : 1), MCC_POWERS[$f]['name'] . ': ' . strtolower(living_word($me['s'][$f] / 100)) . ($holder === $f ? ', doubled because they hold this city' : '')];
        }
        if ($holder === $f && MCC_STANDING_GUARD[$band] !== 0) {
            $out['fight_guard'][] = [MCC_STANDING_GUARD[$band], MCC_POWERS[$f]['name'] . ' holds this city'];
        }
    }
    foreach ($s['laws'] as $l) {
        foreach ($l['does'] as $kind => $by) {
            $out[$kind][] = [$by, $l['name']];
        }
    }
    return $out;
}

/** The provider for engine/Bonus.php. */
function living_bonus(int $userid, string $kind): int
{
    static $kinds = ['job_pay' => 1, 'crime_pay' => 1, 'jail_time' => 1, 'heist_pay' => 1, 'exp_gain' => 1, 'crime_success' => 1, 'fight_guard' => 1, 'gym_gain' => 1, 'mug_pay' => 1, 'hospital_time' => 1];
    if (!isset($kinds[$kind]) || !living_on()) {
        return 0;
    }
    $s = living_state();
    if (in_array($kind, ['gym_gain', 'mug_pay'], true) && !$s['laws']) {
        return 0;                                          // only a law can touch these
    }
    $city = living_where($userid);
    $sum = array_sum(array_column(living_gives($s, living_me($userid), $city)[$kind] ?? [], 0));
    if ($kind === 'job_pay') {
        $sum += (int)round((market_index('work', $city) - 1) * 25);          // hands are wanted, or they are not
    } elseif ($kind === 'hospital_time') {
        $sum -= (int)round((market_index('medicine', $city) - 1) * 25);      // dear medicine, slow mending
    }
    return (int)$sum;
}

/**
 * How closely the police are watching a city, from 0.7 (asleep) to 1.4 (everywhere), for anything that has to do with
 * heat, chases or patrols. It rises with the Department's strength, more where it holds the city, and with how it feels
 * about this player.
 */
function living_police(int $city, int $userid = 0): float
{
    if (!living_on()) {
        return 1.0;
    }
    $s = living_state();
    $v = 1 + ($s['f']['law']['s'] - 50) / 200 + (($s['c'][$city]['h'] ?? '') === 'law' ? 0.12 : 0) + (array_filter($s['x'], fn (array $x): bool => $x['g'] === 'favours' && $x['a'] >= 0.1 && $x['c'] === $city) ? 0.08 : 0);
    if ($userid > 0) {
        $v -= living_standing($userid, 'law') / 100 * 0.12;
    }
    return round(max(0.7, min(1.4, $v)), 2);
}

/** Runs as each page draws its skyline: one comparison, except on the first page of the day. */
function living_tick(array $ir): string
{
    global $set;
    if (($set['engine_living_day'] ?? '') !== (string)living_day()) {
        living_settle();
    }
    return '';
}

function living_progress(int $userid, string $stat, int $added, int $total): void
{
    if ($stat === 'shop_buy') {
        living_deed($userid, 'spend');
    } elseif (isset(MCC_DEEDS[$stat])) {
        living_deed($userid, $stat, $added);
    }
}

/** How a fight was ended says more than who won it. */
function living_fight(array $winner, array $loser, string $how, array $result): ?string
{
    living_deed((int)$winner['userid'], $how, 1, (string)$loser['username'], resident_named((string)$loser['username']) ? 'res:' . (int)$loser['userid'] : '');   // a resident may come round about it; a real player never does
    return null;
}

$GLOBALS['mcc_scene_notes'] ??= [];
array_unshift($GLOBALS['mcc_scene_notes'], 'living_tick');
bonus_provide('living_bonus', 'Who runs this town', 'residents.php');
progress_listen('living_progress');
fight_listen('living_fight');
